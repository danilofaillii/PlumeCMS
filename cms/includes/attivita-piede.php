<?php
/**
 * 3.1.0 (pacchetto B): la riga dei dati dell'attività in fondo a ogni pagina del sito, sotto il footer del Theme Builder e
 * indipendente da lui (come la firma, includes/firma.php). La chiama vista_pagina() (sito/viste.php) con il piede già pronto.
 *
 * Esce solo se l'attività ha almeno uno dei dati che la legge chiede in ogni pagina (ragione sociale, Partita IVA,
 * indirizzo): un sito senza questi dati resta identico. Accesa di partenza (Impostazioni > Dati dell'attività la spegne).
 * I campi vuoti non escono. Quello che il footer del sito mostra già (la stessa Partita IVA, lo stesso telefono come link,
 * la pagina della privacy...) non si ripete: se il footer ha già tutto, la riga non esce.
 */
require_once __DIR__ . '/attivita-dati.php';

/** Una voce della riga: [chiave, html, segno per riconoscerla nel footer]. */
function attivita_piede_voci(array $q): array {
    $h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $v = [];
    if ($q['ragione'] !== '') $v[] = ['ragione', '<li class="ap-ragione">' . $h($q['ragione']) . '</li>'];
    if ($q['piva'] !== '') $v[] = ['piva', '<li class="ap-piva"><abbr title="Partita IVA">P. IVA</abbr> ' . $h($q['piva']) . '</li>'];
    if ($q['cf'] !== '') $v[] = ['cf', '<li class="ap-cf"><abbr title="Codice fiscale">C.F.</abbr> ' . $h($q['cf']) . '</li>'];
    if ($q['rea'] !== '') $v[] = ['rea', '<li class="ap-rea"><abbr title="Repertorio economico amministrativo">REA</abbr> ' . $h($q['rea']) . '</li>'];
    if ($q['indirizzo'] !== '') $v[] = ['indirizzo', '<li class="ap-indirizzo">' . $h($q['indirizzo']) . '</li>'];
    if (($t = attivita_tel_href($q['telefono'])) !== '') $v[] = ['telefono', '<li class="ap-tel"><a href="tel:' . $h($t) . '"><span class="sr-solo">Telefono </span>' . $h($q['telefono']) . '</a></li>'];
    if ($q['email'] !== '') $v[] = ['email', '<li class="ap-email"><a href="mailto:' . $h($q['email']) . '"><span class="sr-solo">Email </span>' . $h($q['email']) . '</a></li>'];
    if ($q['pec'] !== '') $v[] = ['pec', '<li class="ap-pec"><a href="mailto:' . $h($q['pec']) . '">PEC ' . $h($q['pec']) . '</a></li>'];
    if ($q['mappa'] !== '') $v[] = ['mappa', '<li class="ap-mappa"><a href="' . $h($q['mappa']) . '" target="_blank" rel="noopener">Dove siamo<span class="sr-solo"> (sulla mappa, si apre in una scheda nuova)</span></a></li>'];
    if ($q['privacy'] !== '') $v[] = ['privacy', '<li class="ap-privacy"><a href="' . $h($q['privacy']) . '">Privacy</a></li>'];
    if ($q['cookie'] !== '') $v[] = ['cookie', '<li class="ap-cookie"><a href="' . $h($q['cookie']) . '">Cookie</a></li>'];
    return $v;
}

/** Le chiavi delle voci che il footer ($piede, l'HTML già pronto) mostra già. */
function attivita_piede_gia(array $q, string $piede): array {
    if ($piede === '') return [];
    $testo = mb_strtolower(html_entity_decode(strip_tags($piede), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $compatto = (string)preg_replace('/[\s.\-\/]+/u', '', $testo);
    preg_match_all('~\shref=(["\'])(.*?)\1~i', $piede, $m);
    $href = array_map(fn($x) => mb_strtolower(html_entity_decode($x, ENT_QUOTES | ENT_HTML5, 'UTF-8')), $m[2] ?? []);
    $c = fn(string $s) => $s !== '' && str_contains($compatto, (string)preg_replace('/[\s.\-\/]+/u', '', mb_strtolower($s)));
    $gia = [];
    if ($q['ragione'] !== '' && $c($q['ragione'])) $gia[] = 'ragione';
    if ($q['piva'] !== '' && $c($q['piva'])) $gia[] = 'piva';
    if ($q['cf'] !== '' && $c($q['cf'])) $gia[] = 'cf';
    if ($q['rea'] !== '' && $c(preg_replace('/^[A-Z]{2}-/', '', $q['rea']))) $gia[] = 'rea';
    if ($q['indirizzo'] !== '' && $c(explode(',', $q['indirizzo'])[0])) $gia[] = 'indirizzo';
    $cifre = fn($s) => substr((string)preg_replace('/\D/', '', (string)$s), -8);
    foreach ($href as $u) {
        if (str_starts_with($u, 'tel:') && $q['telefono'] !== '' && $cifre($u) !== '' && $cifre($u) === $cifre($q['telefono'])) $gia[] = 'telefono';
        if (str_starts_with($u, 'mailto:') && $q['email'] !== '' && str_starts_with(substr($u, 7), mb_strtolower($q['email']))) $gia[] = 'email';
        if (str_starts_with($u, 'mailto:') && $q['pec'] !== '' && str_starts_with(substr($u, 7), mb_strtolower($q['pec']))) $gia[] = 'pec';
        if (preg_match('~^https?://(?:[a-z0-9-]+\.)*(?:google\.[a-z.]+/maps|maps\.google\.|maps\.app\.goo\.gl|g\.page|openstreetmap\.org|maps\.apple\.com)~', $u)) $gia[] = 'mappa';
        foreach (['privacy', 'cookie'] as $k) {
            if ($q[$k] !== '' && rtrim((string)parse_url($u, PHP_URL_PATH), '/') !== '' && str_ends_with(rtrim((string)parse_url($u, PHP_URL_PATH), '/'), rtrim($q[$k], '/'))) $gia[] = $k;
        }
    }
    return array_values(array_unique($gia));
}

/**
 * L'HTML della riga, o '' (spenta, senza dati di legge, o tutto già nel footer). $piede è il footer della pagina già pronto,
 * per non ripetere quello che mostra già.
 */
function attivita_piede_html(string $piede = ''): string {
    try {
        $acc = attivita_piede_accessibilita($piede);
        $q = attivita_quadro();
        if (!$q['piede'] || ($q['ragione'] === '' && $q['piva'] === '' && $q['indirizzo'] === '')) return $acc !== '' ? attivita_piede_riga('', $acc) : '';
        $gia = attivita_piede_gia($q, $piede);
        $voci = array_filter(attivita_piede_voci($q), fn($v) => !in_array($v[0], $gia, true));
        if (!$voci && $acc === '') return '';
        $legali = ['ragione', 'piva', 'cf', 'rea'];
        $a = ''; $b = '';
        foreach ($voci as [$k, $html]) { if (in_array($k, $legali, true)) $a .= $html; else $b .= $html; }
        return attivita_piede_riga($a, $b . $acc);
    } catch (Throwable $e) { error_log('dati dell\'attività, piede: ' . $e->getMessage()); return ''; }
}

/** La riga con le due liste (legale e contatti). */
function attivita_piede_riga(string $a, string $b): string {
    return '<div class="attivita-piede" id="attivita-piede"><address class="ap-dentro" aria-label="Dati dell\'attività">'
        . ($a !== '' ? '<ul class="ap-riga ap-legale">' . $a . '</ul>' : '')
        . ($b !== '' ? '<ul class="ap-riga ap-contatti">' . $b . '</ul>' : '')
        . '</address></div>';
}

/**
 * 3.16.0: la voce "Accessibilità" verso la dichiarazione (includes/accessibilita.php), solo se la pagina è pubblicata e il footer
 * non la mostra già. Esce anche con la riga spenta o senza dati di legge: la dichiarazione si raggiunge da ogni pagina.
 */
function attivita_piede_accessibilita(string $piede): string {
    if (!function_exists('acc_dichiarazione_link') && is_file(__DIR__ . '/accessibilita.php')) require_once __DIR__ . '/accessibilita.php';
    if (!function_exists('acc_dichiarazione_link')) return '';
    $l = acc_dichiarazione_link();
    if (!$l) return '';
    [$percorso, $testo] = $l;
    if ($piede !== '' && preg_match('~\shref=(["\'])[^"\']*' . preg_quote(rtrim($percorso, '/'), '~') . '/?\1~i', $piede)) return '';
    // Come Privacy e Cookie: il percorso dalla radice, la cartella la mette cms_con_cartella() sulla pagina intera.
    return '<li class="ap-accessibilita"><a href="' . htmlspecialchars($percorso, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($testo, ENT_QUOTES, 'UTF-8') . '</a></li>';
}
