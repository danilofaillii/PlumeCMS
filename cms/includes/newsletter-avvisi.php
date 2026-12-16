<?php
/**
 * 3.14.0: gli avvisi della newsletter verso gli altri programmi, sul sistema della 3.7.0 (includes/integrazioni-avvisi.php: coda
 * firmata, X-Plume-Firma, tentativi, registro). Manuale tecnico, capitolo 102.
 *
 *   contatto.disiscritto  una persona è uscita dalle email di un proprietario (il sito o uno spazio);
 *   contatto.rimbalzato   il server di posta ha rifiutato l'indirizzo per sempre (vale per ogni proprietario: un avviso per ognuno);
 *   contatto.spam         la persona ha segnalato un'email come spam (come sopra);
 *   invio.completato      una campagna (anche un giro di una ricorrente) ha finito di partire, con i suoi numeri.
 *
 * Ogni avviso parla di UN proprietario: "proprietario" è la chiave dello spazio oppure "sito", e dentro ci sono solo i dati di
 * quella riga (email della persona, motivo, data): mai gli altri proprietari della stessa email. Senza indirizzi in
 * Impostazioni > Collegamenti > Avvisa altri programmi non si fa niente (nessuna query in più).
 */

/** Gli eventi della newsletter, con la descrizione che si legge nella pagina. */
const NL_AVVISI_EVENTI = [
    'contatto.disiscritto' => 'Una persona è uscita dalle email (del sito o di uno spazio)',
    'contatto.rimbalzato' => 'L\'indirizzo di una persona è stato rifiutato per sempre dal server di posta',
    'contatto.spam' => 'Una persona ha segnalato un\'email come spam',
    'invio.completato' => 'Una campagna, o un giro di una campagna che si ripete, ha finito di partire',
];

/** C'è almeno un indirizzo da avvisare? Senza, niente lavoro. */
function nl_avvisi_attivi(): bool {
    $v = (string)get_setting('integrazioni_avvisi', '');
    return $v !== '' && $v !== '[]';
}

/** "sito" oppure la chiave dello spazio (senza addon: "spazio-N", mai il nome). */
function nl_avviso_proprietario(int $p): string {
    if ($p <= 0) return 'sito';
    $i = function_exists('nl_prop_info') ? nl_prop_info($p) : null;
    return is_array($i) && is_string($i['chiave'] ?? null) && $i['chiave'] !== '' ? $i['chiave'] : 'spazio-' . $p;
}

/** Un contatto è uscito, rimbalzato o ha segnalato spam: l'avviso per il suo proprietario. $motivo: codice di NL_MOTIVI. */
function nl_avviso_contatto(int $id, string $motivo): void {
    if (!nl_avvisi_attivi()) return;
    $evento = $motivo === 'hardBounce' ? 'contatto.rimbalzato' : ($motivo === 'contactFlaggedAsSpam' ? 'contatto.spam' : ((NL_MOTIVI[$motivo][1] ?? '') === 'uscito' ? 'contatto.disiscritto' : ''));
    if ($evento === '') return;
    try {
        $st = db()->prepare('SELECT id, email, proprietario_id FROM ' . tbl('newsletter_iscritti') . ' WHERE id = ?');
        $st->execute([$id]);
        $c = $st->fetch();
        if (!$c) return;
        require_once __DIR__ . '/integrazioni-avvisi.php';
        $quando = date('c');
        integrazioni_avviso_manda($evento, [
            'proprietario' => nl_avviso_proprietario((int)$c['proprietario_id']),
            'contatto' => ['email' => (string)$c['email']],
            'motivo' => $motivo,
            'data' => $quando,
        ], 'nl-' . $evento . '-' . (int)$c['id'] . '-' . substr(hash('sha256', $quando . $motivo), 0, 12));
    } catch (Throwable $e) { error_log('avvisi newsletter, contatto: ' . $e->getMessage()); }
}

/** Il corpo di "invio.completato" per una campagna (i numeri a quel momento). */
function nl_avviso_invio_corpo(array $c): array {
    if (!function_exists('nl_rep_numeri')) require_once __DIR__ . '/newsletter-report.php';
    $n = nl_rep_numeri((int)$c['id']);
    $madre = (int)($c['ricorrenza_madre'] ?? 0);
    return [
        'proprietario' => nl_avviso_proprietario((int)($c['proprietario_id'] ?? 0)),
        'campagna' => ['id' => (int)$c['id'], 'nome' => newsletter_4byte_fuori((string)$c['nome']), 'oggetto' => newsletter_4byte_fuori((string)$c['oggetto'])],
        'giro' => $madre ? ['ricorrente_id' => $madre, 'data' => (string)$c['ricorrenza_giro']] : null,
        'numeri' => ['mandate' => (int)$n['inviate'], 'consegnate' => (int)$n['consegnate'], 'aperte' => (int)$n['apertura'], 'clic' => (int)$n['clic'],
            'rimbalzi' => (int)$n['rimbalzo'], 'uscite' => (int)$n['uscita']],
        'data' => date('c'),
    ];
}

/** Una campagna è passata a "inviata": l'avviso (una volta sola, lo garantisce chi chiama con l'UPDATE condizionato). */
function nl_avviso_invio(int $id): void {
    if (!nl_avvisi_attivi()) return;
    try {
        $c = newsletter_campagna($id);
        if (!$c) return;
        require_once __DIR__ . '/integrazioni-avvisi.php';
        integrazioni_avviso_manda('invio.completato', nl_avviso_invio_corpo($c), 'nl-invio-' . $id);
    } catch (Throwable $e) { error_log('avvisi newsletter, invio: ' . $e->getMessage()); }
}

/** Gli esempi per "Manda una prova" (filtro integrazioni_evento_esempio). */
function nl_avviso_esempio(string $evento): array {
    $c = ['proprietario' => 'studio-faro', 'contatto' => ['email' => 'giulia.rossi@example.com'], 'data' => date('c')];
    return match ($evento) {
        'contatto.disiscritto' => $c + ['motivo' => 'unsubscribedViaEmail'],
        'contatto.rimbalzato' => $c + ['motivo' => 'hardBounce'],
        'contatto.spam' => $c + ['motivo' => 'contactFlaggedAsSpam'],
        'invio.completato' => ['proprietario' => 'studio-faro', 'campagna' => ['id' => 12, 'nome' => 'Promemoria del mese, giro del 01/02/2027', 'oggetto' => 'Il promemoria di febbraio'],
            'giro' => ['ricorrente_id' => 9, 'data' => '2027-02-01'], 'numeri' => ['mandate' => 120, 'consegnate' => 118, 'aperte' => 64, 'clic' => 12, 'rimbalzi' => 2, 'uscite' => 1], 'data' => date('c')],
        default => [],
    };
}
