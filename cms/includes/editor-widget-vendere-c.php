<?php
/**
 * 3.0.0: Pulsante di pagamento (paga_paypal), richiesta di Danilo nella stessa versione. Lo include editor-widget-vendere.php.
 *
 * Due modi, nessuno script di terzi (niente SDK, niente cookie: solo un link o un modulo che porta il visitatore su PayPal):
 *   paypalme  un link https://paypal.me/<nome>, con l'importo in coda (/25.50EUR) se è fisso;
 *   modulo    il modulo classico <form action="https://www.paypal.com/cgi-bin/webscr"> con cmd=_xclick.
 * Dove vanno i soldi (modo, link, conto, importo, valuta, pagine di ritorno) lo cambia solo l'amministratore: i controlli hanno
 * 'solo_admin' e editor_blinda_solo_admin() (includes/editor.php) rimette i valori salvati quando salva un redattore.
 * Il sito non riceve la conferma del pagamento: arriva l'email di PayPal a chi incassa.
 */

const WV_PP_VALUTE = ['EUR' => 'Euro (EUR)', 'USD' => 'Dollaro (USD)', 'GBP' => 'Sterlina (GBP)', 'CHF' => 'Franco svizzero (CHF)'];
const WV_PP_AZIONE = 'https://www.paypal.com/cgi-bin/webscr';

/** Il link PayPal.me ripulito: https://paypal.me/<nome> (anche da www.paypal.com/paypalme/<nome>), oppure '' se non va. */
function wv_pp_link(mixed $u): string {
    $u = trim(is_scalar($u) ? (string)$u : '');
    if ($u === '' || strlen($u) > 200) return '';
    if (!preg_match('~^https://(?:www\.)?(paypal\.me|paypal\.com/paypalme)/([A-Za-z0-9]{1,40})/?$~', $u, $m)) return '';
    $p = parse_url($u);
    if (!is_array($p) || isset($p['user']) || isset($p['pass']) || isset($p['port']) || isset($p['query']) || isset($p['fragment'])) return '';
    return 'https://paypal.me/' . $m[2];
}

/** Il conto PayPal: un'email valida oppure l'ID commerciante (13 lettere maiuscole e cifre). '' se non va. */
function wv_pp_conto(mixed $x): string {
    $x = trim(is_scalar($x) ? (string)$x : '');
    if (preg_match('/^[A-Z0-9]{13}$/', $x)) return $x;
    if (strlen($x) <= 190 && filter_var($x, FILTER_VALIDATE_EMAIL) && !preg_match('/[\s"<>\\\\]/', $x)) return mb_strtolower($x);
    return '';
}

/** Un importo: da 0,01 a 100.000, con due decimali; null se non va (vuoto, zero, negativo, testo, enorme). */
function wv_pp_importo(mixed $x): ?float {
    $s = is_scalar($x) ? str_replace(',', '.', trim((string)$x)) : '';
    if (!preg_match('/^\d{1,6}(?:\.\d{1,2})?$/', $s)) return null;
    $n = (float)$s;
    return $n >= 0.01 && $n <= 100000 ? $n : null;
}

/** Una pagina di ritorno del sito: dal percorso ("/grazie/") l'indirizzo intero con la cartella; '' per tutto il resto. */
function wv_pp_ritorno(mixed $x): string {
    $x = trim(is_scalar($x) ? (string)$x : '');
    $sito = rtrim(cms_url_sito(), '/');
    if ($x === '' || $sito === '') return '';
    if (preg_match('~^/(?!/)[A-Za-z0-9/._-]{0,190}$~', $x)) {
        $b = cms_sito_base();
        if ($b !== '' && str_starts_with($x, $b . '/')) $x = substr($x, strlen($b));
        return $sito . $x;
    }
    if (str_starts_with($x, $sito . '/') && preg_match('~^https?://[^\s"\'<>]+$~', $x) && !str_contains(substr($x, strlen($sito)), '//')) return $x;
    return '';
}

/** Il segno del marchio, disegnato in casa: una P stilizzata su due livelli. */
function wv_pp_segno(): string {
    return '<svg class="wv-pp-segno" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false">'
        . '<path d="M7.5 3h6.2c3.3 0 5.3 1.8 4.8 4.8-.5 3.3-2.9 5-6.2 5H10l-1 6.2H5.2z" fill="currentColor" opacity=".55"/>'
        . '<path d="M9.6 6h5.1c2.6 0 4.2 1.4 3.8 3.8-.4 2.7-2.3 4-5 4h-1.8l-.9 5.2H7z" fill="currentColor"/></svg>';
}

function wv_controlli_paypal(): array {
    $sa = ['solo_admin' => true];
    return [
        ec('titolo', 'testo', 'Titolo (facoltativo)', 'Paga la *caparra*', 'contenuto', ['sezione' => 'Pulsante']),
        ec('intro', 'testolungo', 'Descrizione breve (facoltativa)', 'Fermi la data con 50 euro. Il resto lo paghi il giorno del lavoro.', 'contenuto', ['sezione' => 'Pulsante']),
        ec('pulsante', 'testo', 'Testo del pulsante', 'Paga con PayPal', 'contenuto', ['sezione' => 'Pulsante']),
        ec('nota', 'testo', 'Riga sotto il pulsante', 'Paghi sul sito di PayPal, anche con la carta. Ti arriva la ricevuta per email.', 'contenuto', ['sezione' => 'Pulsante']),
        ec('modo', 'scelta', 'Come si paga', 'paypalme', 'contenuto', $sa + ['sezione' => 'Pagamento', 'opzioni' => ['paypalme' => 'Link PayPal.me', 'modulo' => 'Pagamento PayPal classico (con il conto)'],
            'aiuto' => 'Solo l\'amministratore cambia dove vanno i soldi. Il sito non riceve la conferma del pagamento: ti arriva l\'email di PayPal.']),
        ec('paypalme', 'testo', 'Il tuo link PayPal.me', '', 'contenuto', $sa + ['sezione' => 'Pagamento', 'condizione' => ['modo' => 'paypalme'], 'aiuto' => 'Per esempio https://paypal.me/bottegarossi. Lo crei nel tuo conto PayPal, alla voce PayPal.me.']),
        ec('conto', 'testo', 'Il tuo conto PayPal (email o ID commerciante)', '', 'contenuto', $sa + ['sezione' => 'Pagamento', 'condizione' => ['modo' => 'modulo'], 'aiuto' => 'L\'email con cui entri in PayPal, oppure l\'ID commerciante (Impostazioni del conto, Informazioni sull\'attività).']),
        ec('cosa', 'testo', 'Cosa si paga (lo vede su PayPal)', 'Caparra', 'contenuto', $sa + ['sezione' => 'Pagamento', 'condizione' => ['modo' => 'modulo']]),
        ec('importo', 'testo', 'Importo (vuoto: lo scrive chi paga)', '50', 'contenuto', $sa + ['sezione' => 'Pagamento', 'aiuto' => 'Un numero, per esempio 50 oppure 25,50.']),
        ec('minimo', 'testo', 'Importo libero: minimo', '5', 'contenuto', $sa + ['sezione' => 'Pagamento', 'condizione' => ['modo' => 'modulo']]),
        ec('valuta', 'scelta', 'Valuta', 'EUR', 'contenuto', $sa + ['sezione' => 'Pagamento', 'opzioni' => WV_PP_VALUTE]),
        ec('quantita', 'interruttore', 'Chi paga sceglie la quantità', false, 'contenuto', $sa + ['sezione' => 'Pagamento', 'condizione' => ['modo' => 'modulo']]),
        ec('spedizione', 'interruttore', 'Chiedi l\'indirizzo di spedizione', false, 'contenuto', $sa + ['sezione' => 'Pagamento', 'condizione' => ['modo' => 'modulo']]),
        ec('ritorno_link', 'testo', 'Pagina dopo il pagamento', '', 'contenuto', $sa + ['sezione' => 'Pagamento', 'condizione' => ['modo' => 'modulo']]),
        ec('annulla_link', 'testo', 'Pagina se chi paga annulla', '', 'contenuto', $sa + ['sezione' => 'Pagamento', 'condizione' => ['modo' => 'modulo']]),
        ec('aspetto', 'scelta', 'Aspetto del pulsante', 'paypal', 'contenuto', ['sezione' => 'Aspetto', 'opzioni' => ['paypal' => 'Giallo, come PayPal', 'tema' => 'Con i colori del sito']]),
        ec('segno', 'interruttore', 'Mostra il segno sul pulsante', true, 'contenuto', ['sezione' => 'Aspetto']),
        ec('larghezza', 'scelta', 'Larghezza del pulsante', 'auto', 'contenuto', ['sezione' => 'Aspetto', 'opzioni' => ['auto' => 'Quanto il testo', 'piena' => 'Tutta la larghezza']]),
        ewx_allinea('allineamento', 'Aspetto', 'left'),
        ewx_col('titolo_colore', 'Colore', '--wv-tc', 'Titolo'),
        ewx_tip('titolo_tipografia', 'Tipografia', ' .wv-titolo', 'Titolo'),
        ewx_tip('testo_tipografia', 'Tipografia', ' .wv-intro', 'Testo'),
        ewx_tip('pulsante_tipografia', 'Tipografia', ' .wv-pp-btn', 'Pulsante'),
        ewx_col('pulsante_colore', 'Colore del testo (aspetto del sito)', '--wv-btc', 'Pulsante'),
        ewx_col('pulsante_sfondo', 'Sfondo (aspetto del sito)', '--wv-bbg', 'Pulsante'),
        ex('pulsante_bordo', 'bordo', 'Bordo e angoli', [], 'stile', ['selettore' => ' .wv-pp-btn', 'sezione' => 'Pulsante']),
        ...ewx_riquadro_stile(' .wv-box'),
    ];
}

wv_registra('paga_paypal', 'Pulsante di pagamento', 'carta', wv_controlli_paypal(), function (array $v, array $ctx): string {
    $id = wv_id($ctx);
    $modo = ($v['modo'] ?? '') === 'modulo' ? 'modulo' : 'paypalme';
    $valuta = isset(WV_PP_VALUTE[$v['valuta'] ?? '']) ? (string)$v['valuta'] : 'EUR';
    $importo = wv_pp_importo($v['importo'] ?? '');
    $anteprima = !empty($ctx['anteprima']);
    $classi = 'wv-pp-btn wv-pp-' . (($v['aspetto'] ?? '') === 'tema' ? 'tema btn btn-viola' : 'giallo') . (($v['larghezza'] ?? '') === 'piena' ? ' wv-pp-piena' : '');
    $testo = trim((string)$v['pulsante']) ?: 'Paga con PayPal';
    $dentro = (!empty($v['segno']) ? wv_pp_segno() : '') . '<span>' . h($testo) . '</span>';
    $etichetta = $testo . ($importo !== null ? ', ' . vv_numero_it($importo, floor($importo) == $importo ? 0 : 2) . ' ' . $valuta : '') . ' (si apre il sito di PayPal)';
    $corpo = '';
    if ($modo === 'paypalme') {
        $link = wv_pp_link($v['paypalme'] ?? '');
        if ($link === '') return $anteprima ? ewx_vuoto('Scrivi il tuo conto PayPal: il link PayPal.me, per esempio https://paypal.me/bottegarossi (lo cambia solo l\'amministratore)') : '';
        if ($importo !== null) $link .= '/' . number_format($importo, 2, '.', '') . $valuta;
        $corpo = '<a class="' . $classi . '" href="' . h($link) . '" target="_blank" rel="noopener noreferrer" aria-label="' . h($etichetta) . '">' . $dentro . '</a>';
    } else {
        $conto = wv_pp_conto($v['conto'] ?? '');
        if ($conto === '') return $anteprima ? ewx_vuoto('Scrivi il tuo conto PayPal: l\'email del conto o l\'ID commerciante (lo cambia solo l\'amministratore)') : '';
        $min = wv_pp_importo($v['minimo'] ?? '') ?? 1.0;
        $campi = ['cmd' => '_xclick', 'business' => $conto, 'item_name' => vv_testo($v['cosa'] ?? '', 127) ?: 'Pagamento', 'currency_code' => $valuta,
            'no_shipping' => !empty($v['spedizione']) ? '2' : '1', 'charset' => 'utf-8', 'rm' => '1'];
        if ($importo !== null) $campi['amount'] = number_format($importo, 2, '.', '');
        if (($r = wv_pp_ritorno($v['ritorno_link'] ?? '')) !== '') $campi['return'] = $r;
        if (($r = wv_pp_ritorno($v['annulla_link'] ?? '')) !== '') $campi['cancel_return'] = $r;
        $corpo = '<form class="wv-pp-form" method="post" action="' . WV_PP_AZIONE . '" target="_blank" data-pp-no' . ($anteprima ? ' data-wv-anteprima' : '') . '>';
        // La CSP del sito ammette i moduli solo verso il sito stesso: per questa pagina si aggiunge PayPal (includes/sicurezza.php).
        if (!$anteprima && function_exists('sicurezza_csp_pagina')) sicurezza_csp_pagina('form-action', 'https://www.paypal.com');
        foreach ($campi as $k => $x) $corpo .= '<input type="hidden" name="' . $k . '" value="' . h($x) . '">';
        if ($importo === null || !empty($v['quantita'])) {
            $corpo .= '<div class="wv-campi wv-pp-campi">';
            if ($importo === null) $corpo .= wv_campo_html('Importo (' . h($valuta) . ')', '<input type="number" name="amount" min="' . number_format($min, 2, '.', '') . '" max="100000" step="0.01" inputmode="decimal" required>');
            if (!empty($v['quantita'])) $corpo .= wv_campo_html('Quantità', '<input type="number" name="quantity" min="1" max="99" value="1" inputmode="numeric" required>');
            $corpo .= '</div>';
        }
        $corpo .= '<button type="submit" class="' . $classi . '" aria-label="' . h($etichetta) . '">' . $dentro . '</button></form>';
    }
    $out = '<div class="wv wv-box wv-paypal" id="wv-' . $id . '">';
    if (trim((string)$v['titolo']) !== '') $out .= '<h3 class="wv-titolo">' . editor_evidenza(h((string)$v['titolo'])) . '</h3>';
    if (trim((string)$v['intro']) !== '') $out .= '<p class="wv-intro">' . nl2br(h((string)$v['intro']), false) . '</p>';
    $out .= '<div class="wv-pp-azione">' . $corpo . '</div>';
    if (trim((string)$v['nota']) !== '') $out .= '<p class="wv-nota">' . h((string)$v['nota']) . '</p>';
    ewx_css_allinea($ctx, $v['allineamento'] ?? '');
    return $out . '</div>';
});
