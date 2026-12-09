<?php
/**
 * 3.6.0: il foglio pubblico dei colori del sito, /tema/colori.css (lo serve sito/index.php, passo 4). Manuale tecnico, capitolo 91.
 *
 * Colori, caratteri, raggi e larghezza del sito attivo (Stile del sito più il tema, che all'attivazione scrive i suoi valori in
 * Stile del sito) come variabili CSS con il prefisso --plume-, per un'app o un altro sito che vuole gli stessi colori:
 *   <link rel="stylesheet" href="https://esempio.it/tema/colori.css">  e poi  color: var(--plume-colore-primario);
 * Si legge da ogni sito (Access-Control-Allow-Origin: *), memoria breve (5 minuti): un colore cambiato si vede alla
 * richiesta dopo. Niente dati riservati: sono i colori che il sito mostra comunque. I nomi delle variabili non cambiano mai.
 */

/** Minuti di memoria per il browser e per chi sta in mezzo. */
const TEMA_COLORI_MEMORIA = 300;

/** Un colore come lo scrive Stile del sito (#rgb, #rrggbb, rgba(), hsl(), nomi), o '' se contiene altro. */
function tema_colori_colore(string $c): string {
    $c = trim($c);
    return preg_match('/^(#[0-9a-fA-F]{3,8}|(rgb|rgba|hsl|hsla)\([0-9.,%\s\/-]{1,60}\)|[a-zA-Z]{3,20})$/', $c) ? $c : '';
}

/** Fino a quattro misure (12px, 1em 2em, 50%), o '' se contiene altro. */
function tema_colori_misura(string $m): string {
    $m = trim($m);
    return preg_match('/^(\d{1,4}(\.\d{1,3})?(px|%|em|rem)?)(\s+\d{1,4}(\.\d{1,3})?(px|%|em|rem)?){0,3}$/', $m) ? $m : '';
}

/** Un nome di variabile da un id del pannello (sfondo-2, testo_2): minuscole, numeri e trattini. */
function tema_colori_nome(string $id): string {
    return trim((string)preg_replace('/[^a-z0-9-]+/', '-', strtolower($id)), '-');
}

/** Le variabili del foglio: [nome => valore] (per il pannello e per il foglio). */
function tema_colori_variabili(): array {
    if (!function_exists('design_valori')) require_once __DIR__ . '/design.php';
    $v = design_valori();
    $righe = [];
    $metti = function (string $nome, string $valore) use (&$righe) {
        if ($nome !== '' && $valore !== '' && !isset($righe[$nome])) $righe[$nome] = $valore;
    };
    foreach ((array)($v['colori']['sistema'] ?? []) as $k => $c) $metti('--plume-colore-' . tema_colori_nome((string)$k), tema_colori_colore((string)$c));
    foreach ((array)($v['colori']['personalizzati'] ?? []) as $c) {
        if (is_array($c)) $metti('--plume-colore-' . tema_colori_nome((string)($c['id'] ?? '')), tema_colori_colore((string)($c['valore'] ?? '')));
    }
    $font = function (string $id, $t) use ($metti) {
        if (!is_array($t)) return;
        $id = tema_colori_nome($id);
        $fam = function_exists('design_font_css_famiglia') ? design_font_css_famiglia((string)($t['famiglia'] ?? '')) : '';
        if ($fam !== '' && preg_match('/^[A-Za-z0-9 ",\'-]{1,200}$/', $fam)) $metti('--plume-font-' . $id, $fam);
        $peso = (string)($t['peso'] ?? '');
        if (preg_match('/^[1-9]00$/', $peso)) $metti('--plume-font-' . $id . '-peso', $peso);
    };
    foreach ((array)($v['font']['sistema'] ?? []) as $k => $t) $font((string)$k, $t);
    foreach ((array)($v['font']['personalizzati'] ?? []) as $t) if (is_array($t)) $font((string)($t['id'] ?? ''), $t);
    // Raggi: quello scelto in Stile del sito, altrimenti quello di sito.css (pulsanti 12px, riquadri 18px).
    $metti('--plume-raggio-pulsanti', tema_colori_misura((string)($v['pulsanti']['raggio'] ?? '')) ?: '12px');
    $metti('--plume-raggio-immagini', tema_colori_misura((string)($v['immagini']['raggio'] ?? '')) ?: '18px');
    $metti('--plume-raggio-campi', tema_colori_misura((string)($v['campi']['campo']['raggio'] ?? '')) ?: '12px');
    $l = (int)($v['layout']['larghezza'] ?? 0);
    if ($l >= 320 && $l <= 4000) $metti('--plume-larghezza', $l . 'px');
    return $righe;
}

/** Il testo del foglio. */
function tema_colori_css(): string {
    $righe = tema_colori_variabili();
    $tema = function_exists('temi_attivo') ? (string)temi_attivo() : '';
    $nome = defined('SITO_NOME') ? (string)SITO_NOME : (string)get_setting('sito_nome', CMS_NOME);
    $url = defined('SITO_URL') ? (string)SITO_URL : (function_exists('cms_url_sito') ? cms_url_sito() : '');
    $out = "/* " . CMS_NOME . ": i colori del sito " . str_replace(['*/', "\n", "\r"], '', $nome) . ($tema !== '' ? ' (tema ' . preg_replace('/[^a-z0-9-]/', '', $tema) . ')' : '') . ".\n"
        . "   Uso: <link rel=\"stylesheet\" href=\"" . str_replace(['*/', "\n", "\r"], '', $url) . "/tema/colori.css\"> e poi var(--plume-colore-primario). */\n:root{\n";
    foreach ($righe as $n => $x) $out .= "  $n:$x;\n";
    return $out . "}\n";
}

/** Risponde con il foglio (GET e HEAD) e finisce. */
function tema_colori_servi(): never {
    $metodo = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($metodo === 'OPTIONS') {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, HEAD');
        header('Access-Control-Max-Age: 86400');
        http_response_code(204);
        exit;
    }
    $corpo = tema_colori_css();
    $etag = '"' . substr(md5($corpo), 0, 16) . '"';
    $h = [
        'Cache-Control: public, max-age=' . TEMA_COLORI_MEMORIA,
        'Access-Control-Allow-Origin: *',
        'Cross-Origin-Resource-Policy: cross-origin',
        'ETag: ' . $etag,
        'X-Robots-Tag: noindex',
    ];
    if (trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
        foreach ($h as $x) header($x);
        http_response_code(304);
        exit;
    }
    sito_rispondi(200, 'text/css', $corpo, $h);
}
