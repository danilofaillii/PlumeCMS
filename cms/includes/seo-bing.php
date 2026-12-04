<?php
/**
 * plumeCMS 2.66.0 - Bing Webmaster Tools con la chiave API (proposta 22 del controllo SEO, manuale tecnico 67.3).
 *
 * Chi usa il sito incolla la chiave API di Bing Webmaster Tools (Impostazioni, Accesso API): il sito la salva cifrata come le
 * chiavi dei servizi di posta (includes/consegna.php), la prova, manda la sitemap e legge clic, impressioni e ricerche.
 * Bing passa anche i dati ad altri motori e assistenti che usano il suo indice. Le chiamate vanno solo a ssl.bing.com, con
 * seo_http() (niente indirizzi interni, niente redirect); le risposte stanno in cache un'ora.
 */

require_once __DIR__ . '/seo.php';

const SEO_BING_API = 'https://ssl.bing.com/webmaster/api.svc/json/';

/** La chiave salvata (in chiaro solo qui), '' se non c'è. */
function seo_bing_chiave(): string {
    $c = (string)get_setting('seo_bing_chiave', '');
    if ($c === '') return '';
    require_once __DIR__ . '/consegna.php';
    return (string)consegna_decifra($c);
}

/** Salva la chiave (cifrata). Vuota la toglie. Ritorna un errore in parole o ''. */
function seo_bing_chiave_salva(string $k): string {
    $k = trim($k);
    if ($k === '') { save_setting('seo_bing_chiave', ''); save_setting('seo_bing_cache', ''); return ''; }
    if (!preg_match('/^[A-Za-z0-9]{16,64}$/', $k)) return 'La chiave non sembra giusta: è una sequenza di lettere e cifre, di solito di 32 caratteri. Copiala di nuovo da Bing Webmaster Tools, Impostazioni, Accesso API.';
    require_once __DIR__ . '/consegna.php';
    save_setting('seo_bing_chiave', consegna_cifra($k));
    save_setting('seo_bing_cache', '');
    return '';
}

/** L'indirizzo del sito come lo conosce Bing (con la barra finale). */
function seo_bing_sito(): string {
    return rtrim((string)SITO_URL, '/') . '/';
}

/** Una chiamata all'API di Bing. Ritorna ['dati' => mixed] oppure ['errore' => string]. */
function seo_bing_chiama(string $metodo, array $parametri = [], ?array $corpo = null): array {
    $k = seo_bing_chiave();
    if ($k === '') return ['errore' => 'Manca la chiave API di Bing: incollala qui sotto.'];
    if (!preg_match('/^[A-Za-z]{3,40}$/', $metodo)) return ['errore' => 'Richiesta non valida.'];
    $url = SEO_BING_API . $metodo . '?' . http_build_query($parametri + ['apikey' => $k]);
    $r = seo_http($url, $corpo === null ? 'GET' : 'POST', $corpo === null ? null : json_encode($corpo, JSON_UNESCAPED_SLASHES),
        ['Content-Type: application/json; charset=utf-8', 'Accept: application/json'], 20, '', ['ssl.bing.com']);
    if ($r['errore'] !== '') return ['errore' => $r['errore']];
    $j = json_decode($r['corpo'], true);
    if ($r['codice'] >= 400 || (is_array($j) && isset($j['ErrorCode']))) {
        $m = is_array($j) ? (string)($j['Message'] ?? '') : '';
        $spiega = stripos($m, 'apikey') !== false || stripos($m, 'api key') !== false || $r['codice'] === 401 ? ' La chiave non è valida: copiala di nuovo da Bing Webmaster Tools, Impostazioni, Accesso API.'
            : (stripos($m, 'notauthorized') !== false || stripos($m, 'not authorized') !== false || $r['codice'] === 403 ? ' Il sito non è verificato in Bing Webmaster Tools con questo account: aggiungilo e verificalo (il modo più semplice è importarlo da Search Console).' : '');
        seo_log('bing', $metodo, 'errore', $r['codice'], mb_substr($m, 0, 200));
        return ['errore' => 'Bing ha risposto ' . $r['codice'] . ($m !== '' ? ': ' . mb_substr(strip_tags($m), 0, 200) : '') . '.' . $spiega];
    }
    if (!is_array($j)) return ['errore' => 'Bing ha risposto in un modo che il sito non capisce (codice ' . $r['codice'] . ').'];
    return ['dati' => $j['d'] ?? null];
}

/** Prova la chiave: il sito è fra quelli dell'account e verificato? Ritorna ['ok' => bool, 'testo' => string]. */
function seo_bing_prova(): array {
    $r = seo_bing_chiama('GetUserSites');
    if (isset($r['errore'])) return ['ok' => false, 'testo' => $r['errore']];
    $sito = seo_bing_sito();
    foreach ((array)$r['dati'] as $s) {
        if (!is_array($s)) continue;
        if (rtrim(strtolower((string)($s['Url'] ?? '')), '/') === rtrim(strtolower($sito), '/')) {
            seo_log('bing', 'prova', 'ok', 200, $sito);
            return !empty($s['IsVerified']) ? ['ok' => true, 'testo' => 'La chiave funziona e il sito è verificato in Bing.']
                : ['ok' => false, 'testo' => 'La chiave funziona, ma il sito non è ancora verificato in Bing Webmaster Tools: completa la verifica (Impostazioni, Verifica il sito).'];
        }
    }
    return ['ok' => false, 'testo' => 'La chiave funziona, ma ' . $sito . ' non è fra i siti di questo account Bing: aggiungilo in Bing Webmaster Tools (o importalo da Search Console).'];
}

/** Manda la sitemap del sito a Bing. Ritorna ['ok', 'testo']. */
function seo_bing_sitemap(): array {
    $r = seo_bing_chiama('SubmitFeed', [], ['siteUrl' => seo_bing_sito(), 'feedUrl' => seo_bing_sito() . 'sitemap.xml']);
    if (isset($r['errore'])) return ['ok' => false, 'testo' => $r['errore']];
    seo_log('bing', 'sitemap', 'ok', 200, seo_bing_sito() . 'sitemap.xml');
    save_setting('seo_bing_sitemap_quando', (string)time());
    return ['ok' => true, 'testo' => 'Sitemap mandata a Bing: la leggerà nei prossimi giorni.'];
}

/** "/Date(1700000000000)/" o "2026-11-30T00:00:00" in timestamp. */
function seo_bing_data(mixed $v): int {
    if (is_string($v) && preg_match('~/Date\((-?\d+)~', $v, $m)) return (int)floor((int)$m[1] / 1000);
    return is_string($v) ? (int)strtotime($v) : 0;
}

/**
 * Le prestazioni su Bing degli ultimi 28 giorni: ['clic', 'impressioni', 'ricerche' => [['ricerca','clic','impressioni','posizione']],
 * 'quando'] oppure ['errore']. In cache un'ora (impostazione seo_bing_cache).
 */
function seo_bing_prestazioni(bool $forza = false): array {
    $cache = json_decode((string)get_setting('seo_bing_cache', ''), true);
    if (!$forza && is_array($cache) && ($cache['quando'] ?? 0) > time() - 3600) return $cache;
    $da = time() - 28 * 86400;
    $t = seo_bing_chiama('GetRankAndTrafficStats', ['siteUrl' => seo_bing_sito()]);
    if (isset($t['errore'])) return ['errore' => $t['errore']];
    $out = ['clic' => 0, 'impressioni' => 0, 'ricerche' => [], 'quando' => time()];
    foreach ((array)$t['dati'] as $x) {
        if (!is_array($x) || seo_bing_data($x['Date'] ?? '') < $da) continue;
        $out['clic'] += max(0, (int)($x['Clicks'] ?? 0)); $out['impressioni'] += max(0, (int)($x['Impressions'] ?? 0));
    }
    $q = seo_bing_chiama('GetQueryStats', ['siteUrl' => seo_bing_sito()]);
    if (isset($q['errore'])) return ['errore' => $q['errore']];
    $agg = [];
    foreach ((array)$q['dati'] as $x) {
        if (!is_array($x) || seo_bing_data($x['Date'] ?? '') < $da) continue;
        $k = mb_substr(trim((string)($x['Query'] ?? '')), 0, 200);
        if ($k === '') continue;
        $agg[$k] = $agg[$k] ?? ['ricerca' => $k, 'clic' => 0, 'impressioni' => 0, 'pos' => 0.0];
        $i = max(0, (int)($x['Impressions'] ?? 0));
        $agg[$k]['clic'] += max(0, (int)($x['Clicks'] ?? 0)); $agg[$k]['impressioni'] += $i; $agg[$k]['pos'] += $i * (float)($x['AvgImpressionPosition'] ?? 0);
    }
    foreach ($agg as $a) $out['ricerche'][] = ['ricerca' => $a['ricerca'], 'clic' => $a['clic'], 'impressioni' => $a['impressioni'], 'posizione' => $a['impressioni'] ? round($a['pos'] / $a['impressioni'], 1) : 0];
    usort($out['ricerche'], fn($a, $b) => $b['clic'] <=> $a['clic'] ?: $b['impressioni'] <=> $a['impressioni']);
    $out['ricerche'] = array_slice($out['ricerche'], 0, 20);
    save_setting('seo_bing_cache', json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    seo_log('bing', 'prestazioni', 'ok', 200, count($out['ricerche']) . ' ricerche');
    return $out;
}
