<?php
/**
 * 3.0.0: l'arrivo delle richieste dei widget per vendere (lo chiama api/vendere.php, che ha solo questo include).
 *
 *   POST azione=preventivo|configurazione|buono|scarica   la richiesta, nel motore dei form; poi 303 alla pagina del widget
 *        azione=insieme                                    i prodotti abbinati nel carrello della Vetrina; poi 303 al carrello
 *        azione=trova                                      un conteggio anonimo del Trova il servizio (solo Statistiche); 204
 *   GET  buono=<codice>&k=<firma>                          la pagina stampabile del buono (serve la firma: il codice da solo no)
 *
 * Funziona senza JavaScript (POST normale, poi redirect). Un invio da un altro sito (Origin diverso, Sec-Fetch-Site cross-site)
 * si rifiuta prima di leggere qualunque cosa. Nei log mai dati personali.
 */

require_once __DIR__ . '/moduli.php';
require_once __DIR__ . '/vendere-motore.php';

/** Torna alla pagina del widget con l'esito (percorsi del sito: la cartella la mette cms_sito_base). */
function vv_torna(string $pagina, string $w, string $esito, string $piu = ''): never {
    $b = cms_sito_base();
    $dove = $pagina . (str_contains($pagina, '?') ? '&' : '?') . 'wv=' . rawurlencode($esito) . '&w=' . $w . $piu . '#wv-' . $w;
    header('Cache-Control: no-store');
    header('Location: ' . ($b !== '' ? $b : '') . $dove, true, 303);
    exit;
}

/** La pagina stampabile di un buono. */
function vv_pagina_buono(string $codice, string $k): never {
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    $b = vv_buono_per_codice($codice);
    $ok = $b && $b['codice'] && hash_equals(vv_sigla('buono|' . $b['codice'], 24), $k);
    require_once __DIR__ . '/sito-seo.php';
    require_once dirname(__DIR__) . '/sito/viste.php';
    require_once __DIR__ . '/icone.php';
    $testa = '<link rel="stylesheet" href="' . h(function_exists('sito_versione_asset') ? sito_versione_asset('vendere.css') : cms_base() . '/sito/assets/vendere.css') . '">';
    if (!$ok) {
        http_response_code(404);
        $corpo = vista_cortesia('Buono regalo', 'Buono non trovato', '<p>Il link non è giusto o il buono non esiste. Controlla di aver copiato tutto il link dall&#039;email.</p>');
    } else {
        $stato = vv_buono_stato($b);
        $sito = (string)cms_impostazione('sito_nome', '');
        $msg = trim((string)$b['messaggio']);
        $corpo = '<div class="wrap"><article class="wv-stampa"><div class="wv-br-carta wv-br-vero">'
            . '<span class="wv-br-marchio">' . icona_svg('regalo') . ' Buono regalo' . ($sito !== '' ? ' &middot; ' . h($sito) : '') . '</span>'
            . '<span class="wv-br-importo">' . h(vv_euro((int)$b['importo_cent'] / 100)) . '</span>'
            . '<span class="wv-br-per">Per <b>' . h($b['a_nome']) . '</b>, da <b>' . h($b['da_nome']) . '</b></span>'
            . ($msg !== '' ? '<span class="wv-br-msg">' . nl2br(h($msg), false) . '</span>' : '')
            . '<span class="wv-br-codice">' . h($b['codice']) . '</span>'
            . ($b['scade'] ? '<span class="wv-br-scade">Vale fino al ' . h(date('d/m/Y', strtotime($b['scade']))) . '</span>' : '')
            . '</div>'
            . ($stato !== 'Attivo' ? '<p class="wv-stampa-stato">Stato del buono: <b>' . h($stato) . '</b>' . ($stato === 'Usato in parte' ? ', restano ' . h(vv_euro((int)$b['residuo_cent'] / 100)) : '') . '.</p>' : '')
            . '<p class="wv-stampa-come">Per usarlo, mostra questo buono o detta il codice. Si può usare anche in più volte, fino al suo valore.</p>'
            . '<p class="wv-stampa-azioni"><button type="button" class="btn btn-viola" data-wv-stampa>Stampa il buono</button></p>'
            . '</article></div><script src="' . h(function_exists('sito_versione_asset') ? sito_versione_asset('vendere.js') : cms_base() . '/sito/assets/vendere.js') . '" defer></script>';
    }
    header('Content-Type: text/html; charset=UTF-8');
    echo cms_con_cartella(vista_pagina(['titolo' => 'Buono regalo', 'descrizione' => '', 'robots' => 'noindex', 'canonical' => '', 'og' => []], $corpo, $testa, ''));
    exit;
}

/** Aggiungi tutti al carrello della Vetrina: solo i prodotti della configurazione firmata, senza varianti, disponibili. */
function vv_insieme(array $p): string {
    $cfg = vv_verifica('insieme', $p['vv_cfg'] ?? '', $p['vv_firma'] ?? '');
    if (!is_array($cfg)) return $cfg === 'scaduto' ? 'scaduto' : 'robot';
    if (!vv_vetrina()) return 'vetrina';
    $ammessi = array_map('intval', (array)($cfg['p'] ?? []));
    $scelti = array_unique(array_filter(array_map(fn($x) => is_scalar($x) && ctype_digit((string)$x) ? (int)$x : 0, is_array($p['p'] ?? null) ? array_slice($p['p'], 0, 4) : [])));
    if (!$scelti) return 'risposta';
    foreach ($scelti as $id) {
        if (!in_array($id, $ammessi, true)) return 'robot';
        $prod = vt_prodotto($id);
        if (!$prod || $prod['varianti']) return 'risposta';
        $e = vt_carrello_aggiungi($id, 0, 1);
        if ($e !== '') return 'esaurito';
    }
    return '';
}

// ------------------------------------------------------------

$metodo = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($metodo === 'GET' && isset($_GET['buono'])) vv_pagina_buono(is_string($_GET['buono']) ? $_GET['buono'] : '', is_string($_GET['k'] ?? null) ? $_GET['k'] : '');

$pagina = is_string($_POST['pagina'] ?? null) && preg_match('~^/(?!/)[a-z0-9/-]*$~', $_POST['pagina']) ? $_POST['pagina'] : '/';
$w = is_string($_POST['w'] ?? null) && preg_match('/^[a-z0-9]{1,12}$/', $_POST['w']) ? $_POST['w'] : 'x';
$azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';

// Fuori dalle azioni dei widget l'indirizzo non risponde: 405 per i metodi, 404 per le azioni che non esistono (come vuole
// anche la prova dei file .php aperti a chiunque, tools/sicurezza-prova.js punto 3b).
if ($metodo !== 'POST') { header('Allow: POST'); http_response_code(405); exit; }
if (!in_array($azione, ['preventivo', 'configurazione', 'buono', 'scarica', 'insieme', 'trova'], true)) { http_response_code(404); exit; }

if (!vv_stessa_origine()) {
    if ($azione === 'trova') { http_response_code(403); exit; }
    vv_torna($pagina, $w, 'origine');
}

if ($azione === 'trova') {
    // Il conteggio anonimo: la chiave e i titoli dei risultati firmati dal widget, nessun dato della persona.
    header('Cache-Control: no-store');
    $chiave = is_string($_POST['chiave'] ?? null) ? $_POST['chiave'] : '';
    $titoli = json_decode(is_string($_POST['titoli'] ?? null) ? $_POST['titoli'] : '', true);
    $r = filter_var($_POST['r'] ?? '', FILTER_VALIDATE_INT);
    $ok = is_array($titoli) && count($titoli) <= 8 && is_string($_POST['k'] ?? null) && hash_equals(vv_sigla('trova|' . $chiave . '|' . json_encode($titoli, JSON_UNESCAPED_UNICODE)), $_POST['k'])
        && $r !== false && isset($titoli[$r]) && is_string($titoli[$r]);
    try { if ($ok) vv_trova_conta($chiave, (int)$r, $titoli[$r]); } catch (Throwable $e) { error_log('vendere, trova: ' . $e->getMessage()); }
    http_response_code(204);
    exit;
}

try {
    switch ($azione) {
        case 'preventivo':
            $r = vv_ricevi_preventivo($_POST, $pagina);
            if ($r['errore'] === '') {
                $tot = rtrim(rtrim(number_format($r['min'], 2, '.', ''), '0'), '.') . '_' . rtrim(rtrim(number_format($r['max'], 2, '.', ''), '0'), '.');
                vv_torna($pagina, $w, 'ok', '&tot=' . $tot . '&k=' . vv_sigla('tot|' . $w . '|' . $tot));
            }
            vv_torna($pagina, $w, $r['errore']);
        case 'configurazione':
            $r = vv_ricevi_configurazione($_POST, $pagina);
            vv_torna($pagina, $w, $r['errore'] === '' ? 'ok' : $r['errore']);
        case 'buono':
            $r = vv_ricevi_buono($_POST, $pagina);
            vv_torna($pagina, $w, $r['errore'] === '' ? 'ok' : $r['errore']);
        case 'scarica':
            $r = vv_ricevi_scarica($_POST, $pagina);
            vv_torna($pagina, $w, $r['errore'] === '' ? ($r['stato'] === 'email' ? 'gia_iscritto' : 'conferma') : $r['errore']);
        case 'insieme':
            $e = vv_insieme($_POST);
            if ($e === '') {
                header('Cache-Control: no-store');
                header('Location: ' . (cms_sito_base() ?: '') . vt_base() . 'carrello/?msg=aggiunto', true, 303);
                exit;
            }
            vv_torna($pagina, $w, $e);
    }
} catch (Throwable $e) {
    error_log('vendere, ' . $azione . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
    vv_torna($pagina, $w, 'posta');
}
