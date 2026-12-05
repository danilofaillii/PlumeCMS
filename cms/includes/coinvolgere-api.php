<?php
/**
 * 3.0.0: l'arrivo degli invii dei widget per coinvolgere (lo chiama api/coinvolgere.php, che ha solo questo include).
 *
 *   POST azione=voto        un voto al Sondaggio rapido
 *        azione=idea        un'idea nuova (Idee votate): entra "Da approvare", esce solo dopo l'amministratore
 *        azione=voto_idea   un voto a un'idea approvata
 *        azione=clic        un clic su un link della Raccolta link (navigator.sendBeacon): sempre 204
 *
 * Ogni azione porta la configurazione del widget firmata (wc_cfg, wc_firma): chi la cambia non passa. Senza JavaScript il
 * form fa un POST normale e torna alla pagina (303) con l'esito; con JavaScript (intestazione X-Wc: 1) risponde in JSON. Un
 * invio da un altro sito (Sec-Fetch-Site, Origin) si rifiuta prima di leggere qualunque cosa. Nei log mai dati personali.
 */

require_once __DIR__ . '/moduli.php';
require_once __DIR__ . '/coinvolgere-motore.php';

const WC_ESITI = [
    'ok' => 'Fatto, grazie!', 'gia' => 'Hai già votato da questo dispositivo.', 'chiuso' => 'Il sondaggio è chiuso.', 'scelta' => 'Scegli una delle risposte.',
    'troppi' => 'Troppi tentativi da questa connessione: riprova fra un po\'.', 'robot' => 'Invio non valido: ricarica la pagina e riprova.',
    'origine' => 'Invio non valido: ricarica la pagina e riprova.', 'titolo' => 'Scrivi un titolo di almeno tre lettere.',
    'email' => 'L\'indirizzo email non sembra giusto.', 'privacy' => 'Per lasciare l\'email serve la spunta sul trattamento dei dati.', 'errore' => 'Qualcosa non è andato: riprova fra un momento.',
];

/** La risposta: JSON per lo script, altrimenti 303 alla pagina del widget con l'esito. */
function wc_rispondi(string $esito, string $pagina, string $w, array $piu = []): never {
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    if (($_SERVER['HTTP_X_WC'] ?? '') === '1') {
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code($esito === 'origine' ? 403 : 200);
        echo json_encode(['esito' => $esito, 'messaggio' => WC_ESITI[$esito] ?? WC_ESITI['errore']] + $piu, JSON_UNESCAPED_UNICODE);
        exit;
    }
    $b = cms_sito_base();
    header('Location: ' . ($b !== '' ? $b : '') . $pagina . (str_contains($pagina, '?') ? '&' : '?') . 'wc=' . rawurlencode($esito) . '&w=' . $w . '#wc-' . $w, true, 303);
    exit;
}

$metodo = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
// Fuori dalle azioni l'indirizzo non risponde: 405 per i metodi, 404 per le azioni che non esistono.
if ($metodo !== 'POST') { header('Allow: POST'); http_response_code(405); exit; }
$azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
if (!in_array($azione, ['voto', 'idea', 'voto_idea', 'clic'], true)) { http_response_code(404); exit; }

$pagina = is_string($_POST['pagina'] ?? null) && preg_match('~^/(?!/)[a-z0-9/._-]{0,190}$~i', $_POST['pagina']) && !str_contains($_POST['pagina'], '..') ? $_POST['pagina'] : '/';
$w = wc_chiave($_POST['w'] ?? '') ?: 'x';

if ($azione === 'clic') {
    // Il conteggio anonimo: sempre 204 senza corpo (chi prova non impara niente).
    try {
        if (wc_stesso_sito() && !wc_robot() && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) <= WC_CFG_MAX + 400) {
            $cfg = wc_verifica('link', $_POST['wc_cfg'] ?? '', $_POST['wc_firma'] ?? '');
            if ($cfg) wc_clic_conta($cfg, $_POST['i'] ?? '', $pagina);
        }
    } catch (Throwable $e) { error_log('coinvolgere, clic: ' . $e->getMessage()); }
    header('Cache-Control: no-store');
    http_response_code(204);
    exit;
}

if (!wc_stesso_sito()) wc_rispondi('origine', $pagina, $w);
if (wc_robot()) wc_rispondi('robot', $pagina, $w);

try {
    switch ($azione) {
        case 'voto':
            $cfg = wc_verifica('sondaggio', $_POST['wc_cfg'] ?? '', $_POST['wc_firma'] ?? '');
            if (!$cfg || trim((string)($_POST['sito_web'] ?? '')) !== '') wc_rispondi('robot', $pagina, $w);
            $e = wc_sondaggio_vota($cfg, $_POST['scelta'] ?? '', $pagina);
            $piu = [];
            // I risultati solo se il widget li mostra subito, oppure a sondaggio chiuso.
            $chiuso = (int)($cfg['c'] ?? 0) > 0 && time() > (int)$cfg['c'];
            if (in_array($e, ['ok', 'gia', 'chiuso'], true) && (($cfg['m'] ?? 'subito') === 'subito' || $chiuso)) {
                $voti = wc_sondaggio_voti(wc_chiave($cfg['k'] ?? ''), count((array)($cfg['r'] ?? [])));
                $piu = ['voti' => $voti, 'totale' => array_sum($voti)];
            }
            wc_rispondi($e, $pagina, $w, $piu);
        case 'idea':
            $cfg = wc_verifica('idee', $_POST['wc_cfg'] ?? '', $_POST['wc_firma'] ?? '');
            if (!$cfg) wc_rispondi('robot', $pagina, $w);
            require_once __DIR__ . '/form.php';
            wc_rispondi(wc_idea_proponi($cfg, $_POST, $pagina), $pagina, $w);
        case 'voto_idea':
            $cfg = wc_verifica('idee', $_POST['wc_cfg'] ?? '', $_POST['wc_firma'] ?? '');
            if (!$cfg || trim((string)($_POST['sito_web'] ?? '')) !== '') wc_rispondi('robot', $pagina, $w);
            $e = wc_idea_vota($cfg, $_POST['idea'] ?? '');
            wc_rispondi($e, $pagina, $w, in_array($e, ['ok', 'gia'], true) ? ['voti' => wc_idea_voti((int)$_POST['idea'])] : []);
    }
} catch (Throwable $e) {
    error_log('coinvolgere, ' . $azione . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
    wc_rispondi('errore', $pagina, $w);
}
