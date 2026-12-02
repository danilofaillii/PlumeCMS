<?php
/**
 * Addon CRM (2.52.0): la pagina pubblica del preventivo, /preventivo/<codice>/ (evento sito_percorso). Vale il codice del link
 * (48 caratteri esadecimali casuali): niente accesso, niente indice dei motori (noindex, X-Robots-Tag), niente memoria nei
 * proxy. La grafica è quella del sito (vista_pagina del nucleo), con un foglio suo per la stampa (assets/preventivo.css).
 * I moduli Accetto e Rifiuto vanno senza JavaScript: POST alla stessa pagina, con l'origine controllata
 * (sicurezza_origine_ok) e un gettone legato al codice. Il percorso che arriva alle Statistiche è "/preventivo/", mai il
 * codice. Manuale tecnico, capitolo 61.19.
 */
require_once __DIR__ . '/preventivi.php';

/** Il gettone dei moduli della pagina (legato al codice: un modulo di un altro preventivo non vale qui). */
function crm_prev_gettone(string $codice): string {
    return substr(hash_hmac('sha256', 'crm-preventivo|' . $codice, moduli_segreto()), 0, 32);
}

/** C'è dentro una persona del pannello? Solo se il browser ha già il cookie della sessione (ai clienti non si apre niente). */
function crm_prev_pannello(): bool {
    if (session_status() === PHP_SESSION_ACTIVE) return !empty($_SESSION['admin_user_id']);
    // 2.54.0: anche la sessione dell'area dei commerciali fuori dal pannello (cookie plume_crm): il commerciale che apre il suo
    // preventivo dall'area non conta come cliente.
    $prima = session_name();
    foreach (array_unique([$prima, 'plume_crm']) as $nome) {
        $id = (string)($_COOKIE[$nome] ?? '');
        if ($id === '' || !preg_match('/^[A-Za-z0-9,-]{20,128}$/', $id) || headers_sent()) continue;
        $ok = @session_start(['name' => $nome, 'read_and_close' => true, 'use_strict_mode' => 0, 'cache_limiter' => '', 'use_cookies' => 1, 'use_only_cookies' => 1]);
        $si = $ok && !empty($_SESSION['admin_user_id']) && ($nome === 'plume_crm' ? ($_SESSION['area'] ?? '') === 'crm' : empty($_SESSION['area']));
        $_SESSION = [];
        if ($si) { session_name($prima); return true; }
    }
    session_name($prima);
    return false;
}

/** Risponde a /preventivo/<codice>/ (e chiude); per ogni altro percorso non fa niente. */
function crm_prev_sito(string $percorso): void {
    if (!preg_match('~^/preventivo/([a-f0-9]{48})(/?)$~', $percorso, $m)) return;
    $GLOBALS['sito_percorso_404'] = '/preventivo/'; // alle Statistiche e al registro dei 404 mai il codice
    header('Cache-Control: no-store, private');
    header('X-Robots-Tag: noindex, nofollow');
    $codice = $m[1];
    if ($m[2] === '') sito_vai('/preventivo/' . $codice . '/', 302);
    $p = crm_prev_da_codice($codice);
    if (!$p) sito_non_trovato();
    $msg = ''; $errore = false;
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $az = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
        $g = is_string($_POST['gettone'] ?? null) ? $_POST['gettone'] : '';
        if (!sicurezza_origine_ok() || !hash_equals(crm_prev_gettone($codice), $g)) { $ok = false; $msg = 'La richiesta non è valida: ricarica la pagina e riprova.'; }
        elseif ($az === 'accetta') [$ok, $msg] = crm_prev_accetta($codice, $_POST['nome'] ?? '', is_string($_POST['accetto'] ?? null) ? $_POST['accetto'] : '');
        elseif ($az === 'rifiuta') [$ok, $msg] = crm_prev_rifiuta($codice, $_POST['motivo'] ?? '');
        elseif ($az === 'rinnovo') [$ok, $msg] = crm_prev_rinnovo($codice);
        else { $ok = false; $msg = 'Azione sconosciuta.'; }
        if ($ok) sito_vai('/preventivo/' . $codice . '/?m=' . $az, 303);
        $errore = true;
        $p = crm_prev_da_codice($codice) ?? $p;
    } else {
        crm_prev_vista($p, crm_prev_pannello());
        $p = crm_prev_da_codice($codice) ?? $p;
        $esiti = ['accetta' => 'Grazie: il preventivo è accettato. Ti abbiamo mandato una conferma per email.', 'rifiuta' => 'Abbiamo registrato che non accetti il preventivo. Grazie per avercelo detto.', 'rinnovo' => 'Richiesta di rinnovo mandata: ti ricontattiamo con un preventivo aggiornato.'];
        if (is_string($_GET['m'] ?? null) && isset($esiti[$_GET['m']])) $msg = $esiti[$_GET['m']];
    }
    crm_prev_pagina($p, $msg, $errore);
}

/** La pagina finita. */
function crm_prev_pagina(array $p, string $msg, bool $errore): never {
    $c = crm_prev_calcola($p['righe_a'], (int)$p['sconto_bp']);
    $e = $p['emittente_a']; $cl = $p['cliente_a'];
    $num = crm_prev_numero($p);
    $g = crm_prev_gettone((string)$p['codice']);
    $azione = h('/preventivo/' . $p['codice'] . '/');
    $stato = $p['stato'];
    $h = '<article class="pv" id="pv">';
    if ($msg !== '') $h .= '<p class="pv-msg' . ($errore ? ' pv-errore' : '') . '" role="' . ($errore ? 'alert' : 'status') . '">' . h($msg) . '</p>';
    $h .= '<header class="pv-testa"><div class="pv-chi">';
    if (!empty($e['logo'])) $h .= '<img class="pv-logo" src="' . h((string)$e['logo']) . '" alt="' . h((string)($e['nome'] ?? '')) . '">';
    $h .= '<p><b>' . h((string)($e['nome'] ?? '')) . '</b>' . (!empty($e['indirizzo']) ? '<br>' . h((string)$e['indirizzo']) : '') . (!empty($e['piva']) ? '<br>P. IVA ' . h((string)$e['piva']) : '')
        . (!empty($e['telefono']) ? '<br>' . h((string)$e['telefono']) : '') . (!empty($e['email']) ? '<br>' . h((string)$e['email']) : '') . '</p></div>';
    $h .= '<div class="pv-dati"><h1>Preventivo ' . h($num) . '</h1><p>del ' . h(date('d/m/Y', strtotime((string)($p['inviato_at'] ?: $p['creato'])))) . '<br>valido fino al <b>' . h(date('d/m/Y', strtotime((string)$p['validita']))) . '</b></p>'
        . '<p class="pv-stato pv-stato-' . h($stato) . '">' . h(CRM_PREV_STATI[$stato] ?? $stato) . '</p></div></header>';
    $h .= '<section class="pv-per"><h2>Per</h2><p>' . h(implode(' · ', array_filter([(string)($cl['nome'] ?? ''), (string)($cl['azienda'] ?? ''), (string)($cl['email'] ?? '')]))) . (!empty($cl['indirizzo']) ? '<br>' . h((string)$cl['indirizzo']) : '') . (!empty($cl['piva']) ? '<br>P. IVA ' . h((string)$cl['piva']) : '') . '</p>'
        . '<p class="pv-titolo">' . h(crm_vedi((string)$p['titolo'])) . '</p></section>';
    $h .= '<div class="pv-tabella-avvolta"><table class="pv-righe"><caption class="sr-solo">Le voci del preventivo</caption><thead><tr><th scope="col">Descrizione</th><th scope="col" class="pv-num">Quantità</th><th scope="col" class="pv-num">Prezzo</th><th scope="col" class="pv-num">Sconto</th><th scope="col" class="pv-num">IVA</th><th scope="col" class="pv-num">Importo</th></tr></thead><tbody>';
    foreach ($c['righe'] as $r) {
        $h .= '<tr><td data-etichetta="Descrizione">' . nl2br(h(crm_vedi($r['desc']))) . '</td><td class="pv-num" data-etichetta="Quantità">' . h(crm_scalato_testo((int)$r['qta'], 3)) . '</td><td class="pv-num" data-etichetta="Prezzo">' . h(crm_cent_testo((int)$r['prezzo'])) . '</td>'
            . '<td class="pv-num" data-etichetta="Sconto">' . ((int)$r['sconto'] ? h(crm_scalato_testo((int)$r['sconto'], 2)) . '%' : '&ndash;') . '</td><td class="pv-num" data-etichetta="IVA">' . h(crm_scalato_testo((int)$r['iva'], 1)) . '%</td><td class="pv-num" data-etichetta="Importo"><b>' . h(crm_cent_testo((int)$r['netto'])) . '</b></td></tr>';
    }
    $h .= '</tbody></table></div><dl class="pv-totali">';
    if ((int)$p['sconto_bp']) $h .= '<dt>Somma delle voci</dt><dd>' . h(crm_cent_testo($c['somma'])) . '</dd><dt>Sconto sul totale ' . h(crm_scalato_testo((int)$p['sconto_bp'], 2)) . '%</dt><dd>-' . h(crm_cent_testo($c['sconto'])) . '</dd>';
    $h .= '<dt>Imponibile</dt><dd>' . h(crm_cent_testo($c['imponibile'])) . '</dd>';
    foreach ($c['aliquote'] as $al => $x) $h .= '<dt>IVA ' . h(crm_scalato_testo((int)$al, 1)) . '% su ' . h(crm_cent_testo($x['imponibile'])) . '</dt><dd>' . h(crm_cent_testo($x['iva'])) . '</dd>';
    $h .= '<dt class="pv-totale">Totale</dt><dd class="pv-totale">' . h(crm_cent_testo($c['totale'])) . '</dd></dl>';
    if (trim((string)$p['note']) !== '') $h .= '<section class="pv-note"><h2>Note</h2><p>' . nl2br(h(crm_vedi((string)$p['note']))) . '</p></section>';
    if (trim((string)$p['condizioni']) !== '') $h .= '<section class="pv-note"><h2>Condizioni</h2><p>' . nl2br(h(crm_vedi((string)$p['condizioni']))) . '</p></section>';
    // Che cosa si può fare adesso.
    $h .= '<section class="pv-azioni" aria-labelledby="pv-az-t"><h2 id="pv-az-t">' . ($stato === 'accettato' ? 'Preventivo accettato' : ($stato === 'rifiutato' ? 'Preventivo rifiutato' : ($stato === 'scaduto' ? 'Preventivo scaduto' : ($stato === 'sostituito' ? 'Preventivo sostituito' : 'La tua risposta')))) . '</h2>';
    if ($stato === 'accettato') {
        $h .= '<p>Accettato da <b>' . h(crm_vedi((string)$p['deciso_nome'])) . '</b> il ' . h(date('d/m/Y \a\l\l\e H:i', strtotime((string)$p['deciso_at']))) . '. Ti ricontattiamo per i prossimi passi.</p>';
    } elseif ($stato === 'rifiutato') {
        $h .= '<p>Il ' . h(date('d/m/Y', strtotime((string)$p['deciso_at']))) . ' hai detto che il preventivo non ti interessa. Se cambi idea, rispondi all\'email che ti abbiamo mandato.</p>';
    } elseif ($stato === 'sostituito') {
        $h .= '<p>Questo preventivo è stato sostituito da una versione più recente, che ti abbiamo mandato per email: accetta quella.</p>';
    } elseif ($stato === 'scaduto') {
        $h .= '<p>Il preventivo valeva fino al ' . h(date('d/m/Y', strtotime((string)$p['validita']))) . ' e non si può più accettare. Se ti interessa ancora, chiedi un preventivo aggiornato:</p>'
            . ($p['rinnovo_at'] ? '<p class="pv-msg" role="status">Hai già chiesto il rinnovo il ' . h(date('d/m/Y', strtotime((string)$p['rinnovo_at']))) . ': ti ricontattiamo.</p>' : '')
            . '<form method="post" action="' . $azione . '" class="pv-modulo"><input type="hidden" name="gettone" value="' . h($g) . '"><button type="submit" name="azione" value="rinnovo" class="pv-btn pv-primario">Chiedi il rinnovo del preventivo</button></form>';
    } else {
        $h .= '<form method="post" action="' . $azione . '" class="pv-modulo" id="pv-accetta"><input type="hidden" name="gettone" value="' . h($g) . '"><input type="hidden" name="azione" value="accetta">'
            . '<p><label for="pv-nome">Nome e cognome di chi accetta</label><input type="text" id="pv-nome" name="nome" required minlength="3" maxlength="190" autocomplete="name" placeholder="per esempio: Anna Verdi"></p>'
            . '<p class="pv-spunta"><input type="checkbox" id="pv-accetto" name="accetto" value="1" required> <label for="pv-accetto">' . h(CRM_PREV_ACCETTO) . '</label></p>'
            . '<p class="pv-piccolo">Con il clic registriamo il tuo nome, la data, l\'ora e l\'indirizzo da cui accetti, insieme al testo esatto di questo preventivo.</p>'
            . '<p><button type="submit" class="pv-btn pv-primario">Accetto il preventivo</button></p></form>'
            . '<details class="pv-rifiuto"><summary>Non mi interessa</summary><form method="post" action="' . $azione . '" class="pv-modulo" id="pv-rifiuta"><input type="hidden" name="gettone" value="' . h($g) . '"><input type="hidden" name="azione" value="rifiuta">'
            . '<p><label for="pv-motivo">Perché? (facoltativo)</label><textarea id="pv-motivo" name="motivo" rows="3" maxlength="500" placeholder="per esempio: costa più di quanto pensavo"></textarea></p>'
            . '<p><button type="submit" class="pv-btn pv-secondario">Rifiuto il preventivo</button></p></form></details>';
    }
    $h .= '<p class="pv-stampa-riga"><button type="button" class="pv-btn pv-secondario" data-pv-stampa hidden>Stampa il preventivo</button></p></section></article>';
    $css = cms_modulo_dir('crm') . '/assets/preventivo.css';
    $js = cms_modulo_dir('crm') . '/assets/preventivo.js';
    $testa = '<link rel="stylesheet" href="' . h(cms_modulo_url('crm') . '/assets/preventivo.css?v=' . (int)@filemtime($css)) . '">';
    $corpo = '<div class="wrap">' . $h . '</div><script src="' . h(cms_modulo_url('crm') . '/assets/preventivo.js?v=' . (int)@filemtime($js)) . '" defer></script>';
    sito_html($errore ? 422 : 200, ['titolo' => 'Preventivo ' . $num . ' - ' . (string)($e['nome'] ?? ''), 'descrizione' => '', 'robots' => 'noindex, nofollow', 'canonical' => '', 'og' => []], $corpo, $testa);
}
