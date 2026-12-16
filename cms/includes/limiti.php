<?php
/**
 * 2.69.0: i limiti del piano gratuito di newsletter e CRM e il riquadro "Sblocca" (manuale tecnico, capitolo 69).
 *
 * Il motore delle licenze (includes/licenze.php, 2.68.0) dice quali blocchi sono attivi: questo file non lo scrive, lo chiama
 * sempre con function_exists() e, se manca o risponde male, vale il piano gratuito (mai sbloccato per sbaglio). Chiavi dei
 * blocchi e limiti come nel contratto comune delle licenze:
 *   - pubblico     oltre 1.000 contatti (iscritti attivi + solo_crm; disiscritti, lista nera e in attesa non contano), test A/B,
 *                  report avanzati (orario migliore, statistiche per passo delle automazioni);
 *   - automazioni  più di un'automazione attiva (quelle già attive non si fermano mai);
 *   - squadra      più di un utente Commerciale (fino a 5 + commerciali extra) e l'area /crm/ fuori dal pannello;
 *   - vendite      preventivi accettati online, "Sul sito adesso", casella email collegata al CRM.
 * Scaduta oltre la tolleranza vale come gratis: si ferma solo il nuovo, niente si cancella.
 *
 * Il visitatore non vede mai un errore: un'iscrizione confermata oltre il limite entra nella coda newsletter_oltre_limite
 * (la persona resta "in attesa", il consenso è registrato) e diventa iscritta da sola, nell'ordine d'arrivo, quando c'è
 * posto (blocco attivo o contatti tolti): limiti_coda_giro(), dal cron, dalla dashboard e dalla pagina Contatti.
 * Le corse al confine dei 1.000 (iscrizioni parallele) le ferma un GET_LOCK per sito: conteggio e scrittura stanno dentro.
 */

/** I limiti del piano gratuito. */
const LIMITI_GRATIS = ['contatti' => 1000, 'automazioni' => 1, 'commerciali' => 1];
/** I nomi dei blocchi, come nel contratto e nella pagina Licenze. */
const LIMITI_BLOCCHI = [
    'pubblico' => 'Pubblico più grande',
    'automazioni' => 'Automazioni',
    'squadra' => 'Squadra commerciale',
    'vendite' => 'Vendite',
    'white_label' => 'White label di plumeCMS',
    'tutto' => 'Tutto insieme',
];
/** Cosa sblocca ogni blocco, in una riga (riquadro e finestra "Sblocca"). */
const LIMITI_COSA = [
    'pubblico' => 'Contatti oltre i 1.000 del piano gratuito, test A/B delle campagne e report avanzati (orario migliore, statistiche per passo delle automazioni).',
    'automazioni' => 'Tutte le automazioni attive che vuoi insieme: gratis ne è attiva una alla volta.',
    'squadra' => 'Fino a 5 commerciali (gratis uno), più quelli in più che aggiungi, e l\'area dei commerciali fuori dal pannello, all\'indirizzo /crm/ del sito.',
    'vendite' => 'Preventivi che il cliente accetta online, "Sul sito adesso" e la casella di posta collegata al CRM per le risposte.',
    'white_label' => 'Il pannello con il tuo marchio al posto di plumeCMS.',
    'tutto' => 'Pubblico più grande, Automazioni, Squadra commerciale e Vendite insieme.',
];

// Il motore delle licenze, se c'è (2.68.0): lo carica chi lo usa, senza obbligo di averlo.
if (!function_exists('licenze_ha') && is_file(__DIR__ . '/licenze.php')) require_once __DIR__ . '/licenze.php';

/** Il blocco è attivo (o in tolleranza)? Senza motore, o con un errore del motore: no. */
function limiti_ha(string $blocco): bool {
    if (!function_exists('licenze_ha')) return false;
    try { return (bool)licenze_ha($blocco); } catch (Throwable $e) { error_log('licenze_ha: ' . $e->getMessage()); return false; }
}

/** Il limite di contatti, automazioni o commerciali: un numero, o null = senza limite. Mai sotto il gratuito. */
function limiti_max(string $cosa): ?int {
    $gratis = LIMITI_GRATIS[$cosa] ?? 0;
    if (!function_exists('licenze_limite')) return $gratis;
    try { $v = licenze_limite($cosa); } catch (Throwable $e) { error_log('licenze_limite: ' . $e->getMessage()); return $gratis; }
    if ($v === null) return null;
    return max($gratis, (int)$v);
}

/** Lo stato della licenza in parole brevi (per la frase sotto i riquadri): '' se attiva o senza motore. */
function limiti_stato_testo(): string {
    if (!function_exists('licenze_stato')) return '';
    try { $s = (array)licenze_stato(); } catch (Throwable $e) { return ''; }
    switch ((string)($s['stato'] ?? '')) {
        case 'tolleranza': return 'La licenza è scaduta il ' . limiti_data((string)($s['scade'] ?? '')) . ': funziona ancora fino al ' . limiti_data((string)($s['tolleranza_fino'] ?? '')) . ', poi si ferma solo quello che è nuovo.';
        case 'scaduta': return 'La licenza è scaduta: quello che c\'è resta, ma non si aggiunge niente oltre il piano gratuito finché non la rinnovi.';
        case 'revocata': return 'La licenza non vale più su questo sito: vale il piano gratuito.';
    }
    return '';
}

function limiti_data(string $d): string {
    $t = strtotime($d);
    return $t ? date('d/m/Y', $t) : $d;
}

// ------------------------------------------------------------
// Il lucchetto: conteggio e scrittura insieme, anche con richieste parallele
// ------------------------------------------------------------

/** Prende il blocco dei limiti di questo sito (GET_LOCK, fino a 10 secondi). Rientrante nella stessa richiesta. */
function limiti_lucchetto_prendi(): bool {
    $n = &$GLOBALS['limiti_lucchetto_n'];
    $n = (int)($n ?? 0);
    if ($n > 0) { $n++; return true; }
    try {
        $nome = db()->quote('plume_limiti_' . md5(DB_NAME . '|' . DB_PREFIX));
        $ok = (int)db()->query("SELECT GET_LOCK($nome, 10)")->fetchColumn() === 1;
    } catch (Throwable $e) { error_log('limiti, lucchetto: ' . $e->getMessage()); $ok = false; }
    if ($ok) $n = 1;
    return $ok;
}

function limiti_lucchetto_lascia(): void {
    $n = &$GLOBALS['limiti_lucchetto_n'];
    if ((int)($n ?? 0) <= 0) return;
    if (--$n > 0) return;
    try { db()->query('SELECT RELEASE_LOCK(' . db()->quote('plume_limiti_' . md5(DB_NAME . '|' . DB_PREFIX)) . ')'); } catch (Throwable $e) {}
}

// ------------------------------------------------------------
// Contatti (blocco pubblico)
// ------------------------------------------------------------

/** Gli stati che contano per il limite: iscritti attivi e contatti solo del CRM. */
const LIMITI_STATI_CONTATI = ['attivo', 'solo_crm'];

function limiti_conta_stato(string $stato): bool { return in_array($stato, LIMITI_STATI_CONTATI, true); }

/** Quanti contatti contano adesso per il limite. */
function limiti_contatti_contati(): int {
    try { return (int)db()->query('SELECT COUNT(*) FROM ' . tbl('newsletter_iscritti') . " WHERE proprietario_id = 0 AND stato IN ('attivo', 'solo_crm')")->fetchColumn(); } // 3.13.0: gli spazi hanno il loro limite
    catch (Throwable $e) { return 0; }
}

/** I posti liberi per contatti nuovi: null = senza limite. */
function limiti_contatti_posti(): ?int {
    $max = limiti_max('contatti');
    if ($max === null) return null;
    return max(0, $max - limiti_contatti_contati());
}

/** C'è posto per $n contatti in più? (Chi scrive davvero tiene il lucchetto: limiti_lucchetto_prendi().) */
function limiti_contatti_ammessi(int $n = 1): bool {
    $p = limiti_contatti_posti();
    return $p === null || $p >= $n;
}

/** Il messaggio per chi lavora nel pannello quando un contatto nuovo non entra. */
function limiti_contatti_messaggio(): string {
    $max = limiti_max('contatti') ?? LIMITI_GRATIS['contatti'];
    $n = max($max, limiti_contatti_contati());
    return 'Hai già ' . number_format($n, 0, ',', '.') . ' contatti' . ($n > $max ? ', più dei ' . number_format($max, 0, ',', '.') . ' del piano gratuito' : ', il massimo del piano gratuito') . ': per aggiungerne altri sblocca «' . LIMITI_BLOCCHI['pubblico'] . '» in Impostazioni, Licenze. I contatti che hai restano tutti.';
}

/** La coda delle iscrizioni confermate oltre il limite (la tabella la crea newsletter_schema()). */
function limiti_coda_metti(int $iscritto, string $origine, int $lista, int $form, array $altre = []): void {
    db()->prepare('INSERT INTO ' . tbl('newsletter_oltre_limite') . ' (iscritto_id, origine, lista_id, form_id, altre_liste, creato) VALUES (?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE origine = VALUES(origine), lista_id = VALUES(lista_id), form_id = VALUES(form_id), altre_liste = VALUES(altre_liste)')
        ->execute([$iscritto, $origine === 'form' ? 'form' : 'conferma', $lista, $form, implode(',', array_map('intval', $altre))]);
}

/** Quante iscrizioni aspettano il posto. */
function limiti_coda_conta(): int {
    try { return (int)db()->query('SELECT COUNT(*) FROM ' . tbl('newsletter_oltre_limite'))->fetchColumn(); } catch (Throwable $e) { return 0; }
}

/**
 * Fa entrare le iscrizioni in coda finché c'è posto, nell'ordine d'arrivo. Ritorna quante sono entrate.
 * Chi nel frattempo è già iscritto o non c'è più esce dalla coda senza cambiare niente (chi si disiscrive o va in lista
 * nera esce dalla coda subito: newsletter_esci(), newsletter_contatto_blocca()).
 */
function limiti_coda_giro(int $max = 200): int {
    if (!function_exists('newsletter_schema')) return 0;
    try {
        newsletter_schema();
        if (!limiti_coda_conta()) return 0;
        if (!limiti_lucchetto_prendi()) return 0;
    } catch (Throwable $e) { error_log('limiti, coda: ' . $e->getMessage()); return 0; }
    $entrati = 0;
    try {
        $posti = limiti_contatti_posti();
        $quante = $posti === null ? $max : min($max, $posti);
        if ($quante <= 0) return 0;
        $righe = db()->query('SELECT * FROM ' . tbl('newsletter_oltre_limite') . ' ORDER BY id LIMIT ' . (int)$quante)->fetchAll();
        foreach ($righe as $r) {
            db()->prepare('DELETE FROM ' . tbl('newsletter_oltre_limite') . ' WHERE id = ?')->execute([(int)$r['id']]);
            $st = db()->prepare('SELECT stato FROM ' . tbl('newsletter_iscritti') . ' WHERE id = ?');
            $st->execute([(int)$r['iscritto_id']]);
            $stato = $st->fetchColumn();
            if ($stato === false || limiti_conta_stato((string)$stato)) continue; // chi è già iscritto, o non c'è più
            // Chi dopo l'iscrizione è uscito, è rimbalzato o è finito in lista nera (anche da strade che non toccano la coda) non entra.
            if (in_array((string)$stato, defined('NL_BLOCCATI') ? NL_BLOCCATI : ['uscito', 'rimbalzato', 'spam', 'bloccato'], true)) continue;
            $altre = array_values(array_filter(array_map('intval', explode(',', (string)$r['altre_liste']))));
            try {
                if ($r['origine'] === 'form') { require_once __DIR__ . '/form.php'; form_iscrivi_attiva((int)$r['iscritto_id'], (int)$r['lista_id'], $altre, true); }
                else newsletter_conferma_attiva((int)$r['iscritto_id'], (int)$r['lista_id'], (int)$r['form_id'], $altre, true);
                newsletter_storia_scrivi((int)$r['iscritto_id'], 'iscrizione', 'Entrato dalla coda delle iscrizioni oltre il limite del piano gratuito');
                $entrati++;
            } catch (Throwable $e) { error_log('limiti, coda, contatto ' . (int)$r['iscritto_id'] . ': ' . $e->getMessage()); }
        }
    } finally { limiti_lucchetto_lascia(); }
    return $entrati;
}

/** L'avviso della dashboard: [testo, indirizzo, etichetta del link] o null. Dal 90% del limite in su. */
function limiti_contatti_avviso(): ?array {
    $max = limiti_max('contatti');
    if ($max === null) return null;
    $n = limiti_contatti_contati();
    $coda = limiti_coda_conta();
    if ($n < $max * 0.9 && !$coda) return null;
    $f = fn(int $x) => number_format($x, 0, ',', '.');
    if ($n >= $max || $coda) {
        $t = 'Hai ' . $f($n) . ' contatti su ' . $f($max) . ' del piano gratuito: quelli nuovi non entrano.';
        if ($coda) $t .= ' ' . ($coda === 1 ? '1 iscrizione confermata aspetta' : $f($coda) . ' iscrizioni confermate aspettano') . ' il posto ed entrano da sole quando sblocchi.';
        return [$t, limiti_url_licenze('pubblico'), 'Sblocca'];
    }
    return ['Hai ' . $f($n) . ' contatti su ' . $f($max) . ' del piano gratuito: oltre, quelli nuovi non entrano.', limiti_url_licenze('pubblico'), 'Sblocca'];
}

// ------------------------------------------------------------
// Automazioni e commerciali
// ------------------------------------------------------------

/**
 * Si può tenere attiva l'automazione $esclusa (0 = nuova)? Una già attiva resta sempre attiva, anche con la licenza scaduta e
 * più automazioni attive del limite; una nuova o in pausa solo se le altre attive sono meno del limite.
 */
function limiti_automazioni_ammessa(int $esclusa = 0): bool {
    $max = limiti_max('automazioni');
    if ($max === null) return true;
    // 3.13.0: le automazioni degli spazi dei professionisti non contano per il piano del sito, e il piano non le ferma.
    if (function_exists('nl_prop') && nl_prop() > 0) return true;
    if ($esclusa > 0) {
        $g = db()->prepare('SELECT stato FROM ' . tbl('newsletter_flussi') . ' WHERE id = ?');
        $g->execute([$esclusa]);
        if ($g->fetchColumn() === 'attiva') return true;
    }
    try {
        $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('newsletter_flussi') . " WHERE stato = 'attiva' AND id <> ? AND proprietario_id = 0");
        $st->execute([$esclusa]);
    } catch (Throwable $e) { // un sito dove la colonna degli spazi non c'è ancora
        $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('newsletter_flussi') . " WHERE stato = 'attiva' AND id <> ?");
        $st->execute([$esclusa]);
    }
    return (int)$st->fetchColumn() < $max;
}

function limiti_automazioni_messaggio(): string {
    return 'Nel piano gratuito è attiva un\'automazione alla volta: l\'hai salvata in pausa. Per tenerne attive di più sblocca «' . LIMITI_BLOCCHI['automazioni'] . '» in Impostazioni, Licenze; quella già attiva continua.';
}

/** Quanti utenti hanno il ruolo Commerciale. */
function limiti_commerciali_contati(int $escluso = 0): int {
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('users') . " WHERE role = 'commerciale' AND id <> ?");
    $st->execute([$escluso]);
    return (int)$st->fetchColumn();
}

/** Si può dare il ruolo $ruolo all'utente $id (0 = nuovo)? Solo il Commerciale ha un limite. */
function limiti_ruolo_ammesso(string $ruolo, int $id = 0): bool {
    if ($ruolo !== 'commerciale') return true;
    $max = limiti_max('commerciali');
    return $max === null || limiti_commerciali_contati($id) < $max;
}

function limiti_commerciali_messaggio(): string {
    $max = limiti_max('commerciali') ?? 1;
    return $max <= 1
        ? 'Nel piano gratuito c\'è un commerciale: per aggiungerne altri sblocca «' . LIMITI_BLOCCHI['squadra'] . '» in Impostazioni, Licenze. L\'amministratore non conta.'
        : "Hai già $max commerciali, quanti ne permette la tua licenza: aggiungine altri dalla pagina Licenze (commerciali in più).";
}

// ------------------------------------------------------------
// Il riquadro e la finestra "Sblocca" (una funzione sola, stile del pannello, quattro aspetti)
// ------------------------------------------------------------

/** L'indirizzo della pagina Licenze del pannello (Impostazioni se la pagina non c'è ancora), con il blocco da mostrare. */
function limiti_url_licenze(string $blocco = ''): string {
    $base = function_exists('cms_url_pannello') ? cms_url_pannello() : '';
    $pagina = is_file(dirname(__DIR__) . '/admin/licenze.php') ? 'licenze.php' : 'impostazioni.php';
    return $base . $pagina . ($blocco !== '' && isset(LIMITI_BLOCCHI[$blocco]) ? '?blocco=' . $blocco : '');
}

/** Il prezzo del blocco in parole, se il motore lo sa (funzione licenze_prezzo): altrimenti ''. */
function limiti_prezzo(string $blocco): string {
    if (!function_exists('licenze_prezzo')) return '';
    try { $p = licenze_prezzo($blocco); } catch (Throwable $e) { return ''; }
    if (is_array($p)) $p = $p['mese'] ?? $p['mensile'] ?? null;
    if (!is_numeric($p) || (float)$p <= 0) return '';
    $v = (float)$p;
    return number_format($v, floor($v) == $v ? 0 : 2, ',', '.') . ' euro al mese per sito, IVA esclusa';
}

/**
 * Il riquadro (o la finestra) "Sblocca" di un blocco. $o, tutte facoltative:
 *   titolo     il titolo (predefinito: "Si sblocca con «Nome del blocco»")
 *   testo      cosa è bloccato qui, in una o due frasi (testo semplice)
 *   anteprima  HTML già pulito di un'anteprima della funzione, mostrata spenta (inert) sotto il testo
 *   finestra   true: un <dialog> del pannello invece del riquadro; aperta true: si apre da sola al caricamento
 *   dentro     true: dentro un riquadro che ha già la sua fascia (niente fascia sua, pulsante piccolo)
 *   id         l'id dell'elemento (predefinito: sblocca-<blocco>)
 * Il pulsante porta alla pagina Licenze con il blocco scelto. Il prezzo c'è solo se il motore lo dà.
 */
function limiti_sblocca(string $blocco, array $o = []): string {
    if (!isset(LIMITI_BLOCCHI[$blocco])) $blocco = 'tutto';
    $nome = LIMITI_BLOCCHI[$blocco];
    $id = preg_match('/^[a-z][a-z0-9-]{0,40}$/', (string)($o['id'] ?? '')) ? (string)$o['id'] : 'sblocca-' . str_replace('_', '-', $blocco);
    $titolo = (string)($o['titolo'] ?? '') !== '' ? (string)$o['titolo'] : 'Si sblocca con «' . $nome . '»';
    $testo = (string)($o['testo'] ?? '');
    $prezzo = limiti_prezzo($blocco);
    $stato = limiti_stato_testo();
    $corpo = ($testo !== '' ? '<p>' . h($testo) . '</p>' : '')
        . '<p class="pn-sblocca-cosa"><b>' . h($nome) . '</b>: ' . h(LIMITI_COSA[$blocco]) . ($prezzo !== '' ? ' <span class="pn-sblocca-prezzo">' . h($prezzo) . '.</span>' : '') . '</p>'
        . ($stato !== '' ? '<p class="hint">' . h($stato) . '</p>' : '');
    $url = h(limiti_url_licenze($blocco));
    if (!empty($o['dentro'])) {
        // Dentro un riquadro che ha già la sua fascia: senza titolo in fascia, con il lucchetto e il pulsante.
        return '<div class="pn-sblocca pn-sblocca-dentro" id="' . $id . '" data-blocco="' . h($blocco) . '" role="note"><p class="pn-sblocca-titolo"><span aria-hidden="true">&#128274;</span> <b>' . h($titolo) . '</b></p>'
            . $corpo . '<p class="pn-sblocca-azioni"><a class="btn btn-primary btn-sm" href="' . $url . '">Sblocca</a></p></div>';
    }
    if (!empty($o['finestra'])) {
        return '<dialog class="pn-conferma pn-sblocca-finestra" id="' . $id . '" aria-labelledby="' . $id . '-t"' . (!empty($o['aperta']) ? ' data-apri-subito' : '') . '>'
            . '<h2 id="' . $id . '-t"><span aria-hidden="true">&#128274;</span> ' . h($titolo) . '</h2>' . $corpo
            . '<div class="pn-conferma-azioni"><button type="button" class="btn btn-secondary" data-chiudi-dialogo="#' . $id . '">Non adesso</button>'
            . '<a class="btn btn-primary" href="' . $url . '">Sblocca</a></div></dialog>';
    }
    $ante = (string)($o['anteprima'] ?? '');
    return '<section class="form-card pn-sblocca" id="' . $id . '" data-blocco="' . h($blocco) . '"><h3><span aria-hidden="true">&#128274;</span> ' . h($titolo) . '</h3>'
        . $corpo . '<p class="pn-sblocca-azioni"><a class="btn btn-primary" href="' . $url . '">Sblocca</a></p>'
        . ($ante !== '' ? '<div class="pn-sblocca-anteprima" inert aria-hidden="true">' . $ante . '</div>' : '') . '</section>';
}
