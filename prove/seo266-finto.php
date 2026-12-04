<?php
/**
 * Server finto di Google (token, Search Console) e di Bing Webmaster per le prove della 2.66.0 (rete chiusa). Mai nel prodotto.
 * Il sito ci arriva con define('CMS_SEO_FINTO', 'http://127.0.0.1:<porta>') nel config: le chiamate diventano /<host>/<percorso>.
 * uso: php -S 127.0.0.1:<porta> prove/seo266-finto.php
 *
 * Comandi per la prova:
 *   POST /__scenario  il JSON dello scenario: {"righe": [{"p": "http://.../pagina/", "q": "ricerca", "c7": 2, "c28": 3, "cv": 3,
 *                     "i": 200, "pos": 8.2}], "bing_sito": "http://.../"}. Clic al giorno: c7 negli ultimi 7 giorni di dati, c28 nei
 *                     21 prima, cv prima ancora; impressioni al giorno i (iv prima dei 28 giorni, se c'è); posizione pos.
 *   GET  /__log       le richieste ricevute (una per riga: metodo percorso corpo)
 *   POST /__azzera    svuota il registro
 */
$porta = (int)($_SERVER['SERVER_PORT'] ?? 0);
$file = sys_get_temp_dir() . '/seo266-finto-' . $porta . '.json';
$log = sys_get_temp_dir() . '/seo266-finto-' . $porta . '.log';
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$percorso = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$corpo = (string)file_get_contents('php://input');
$json = function ($x, int $codice = 200) { http_response_code($codice); header('Content-Type: application/json'); echo json_encode($x, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); exit; };
if ($percorso === '/__scenario') { file_put_contents($file, $corpo); $json(['ok' => true]); }
if ($percorso === '/__log') { header('Content-Type: text/plain'); echo is_file($log) ? file_get_contents($log) : ''; exit; }
if ($percorso === '/__azzera') { @unlink($log); $json(['ok' => true]); }
file_put_contents($log, $metodo . ' ' . $_SERVER['REQUEST_URI'] . ' ' . str_replace("\n", ' ', $corpo) . "\n", FILE_APPEND);
$sc = json_decode((string)@file_get_contents($file), true) ?: ['righe' => []];

// ---------------------------------------------------------------- Google
if ($percorso === '/oauth2.googleapis.com/token') $json(['access_token' => 'finto-token', 'expires_in' => 3600, 'token_type' => 'Bearer']);
if (str_starts_with($percorso, '/www.googleapis.com/webmasters/v3/sites/')) {
    if (($_SERVER['HTTP_AUTHORIZATION'] ?? '') !== 'Bearer finto-token') $json(['error' => ['message' => 'Token mancante']], 401);
    if (!str_ends_with($percorso, '/searchAnalytics/query')) $json(['sitemap' => []]);
    $q = json_decode($corpo, true) ?: [];
    $dims = (array)($q['dimensions'] ?? []);
    $da = strtotime((string)$q['startDate']); $a = strtotime((string)$q['endDate']);
    $fine = strtotime(date('Y-m-d', strtotime('-3 days')));
    $filtroPagina = null;
    foreach ((array)($q['dimensionFilterGroups'] ?? []) as $g) foreach ((array)($g['filters'] ?? []) as $f) if (($f['dimension'] ?? '') === 'page') $filtroPagina = (string)$f['expression'];
    $agg = [];
    for ($t = $da; $t <= $a; $t += 86400) {
        $giorniFa = (int)round(($fine - $t) / 86400);
        foreach ((array)$sc['righe'] as $r) {
            if ($filtroPagina !== null && $r['p'] !== $filtroPagina) continue;
            $c = $giorniFa < 0 ? 0 : ($giorniFa < 7 ? $r['c7'] : ($giorniFa < 28 ? $r['c28'] : $r['cv']));
            $i = $giorniFa < 0 ? 0 : ($giorniFa < 28 ? $r['i'] : ($r['iv'] ?? $r['i']));
            if (!$i) continue;
            $chiavi = [];
            foreach ($dims as $d) $chiavi[] = match ($d) { 'date' => date('Y-m-d', $t), 'page' => $r['p'], 'query' => $r['q'], default => '' };
            $k = json_encode($chiavi);
            $agg[$k] = $agg[$k] ?? ['keys' => $chiavi, 'clicks' => 0, 'impressions' => 0, 'pos' => 0.0];
            $agg[$k]['clicks'] += $c; $agg[$k]['impressions'] += $i; $agg[$k]['pos'] += $i * $r['pos'];
        }
    }
    $rows = [];
    foreach ($agg as $x) $rows[] = ['keys' => $x['keys'], 'clicks' => $x['clicks'], 'impressions' => $x['impressions'], 'ctr' => $x['impressions'] ? $x['clicks'] / $x['impressions'] : 0, 'position' => $x['impressions'] ? $x['pos'] / $x['impressions'] : 0];
    usort($rows, fn($x, $y) => $y['clicks'] <=> $x['clicks'] ?: $y['impressions'] <=> $x['impressions']);
    $rows = array_slice($rows, 0, max(1, (int)($q['rowLimit'] ?? 1000)));
    $json($rows ? ['rows' => $rows, 'responseAggregationType' => 'byPage'] : ['responseAggregationType' => 'auto']);
}

// ---------------------------------------------------------------- Bing
if (str_starts_with($percorso, '/ssl.bing.com/webmaster/api.svc/json/')) {
    $m = substr($percorso, strlen('/ssl.bing.com/webmaster/api.svc/json/'));
    // la chiave "malvagia" (gruppo 82 degli attacchi): risposte con HTML, indirizzi javascript: e numeri strani
    if (($_GET['apikey'] ?? '') === 'malvagio0123456789malvagio012345') {
        $x = '<img src=x onerror=alert(82)>';
        if ($m === 'SubmitFeed') $json(['ErrorCode' => 9, 'Message' => 'Errore ' . $x], 400);
        if ($m === 'GetUserSites') $json(['d' => [['Url' => 'javascript:alert(82)', 'IsVerified' => true], ['Url' => $x, 'IsVerified' => true]]]);
        if ($m === 'GetRankAndTrafficStats') $json(['d' => [['Date' => '/Date(' . (time() * 1000) . ')/', 'Clicks' => -5, 'Impressions' => '9e99'], ['Date' => $x, 'Clicks' => 3, 'Impressions' => 3]]]);
        if ($m === 'GetQueryStats') $json(['d' => [['Query' => $x . '</script>', 'Clicks' => 1, 'Impressions' => 2, 'AvgImpressionPosition' => 'abc', 'Date' => '/Date(' . (time() * 1000) . ')/'], 'non un oggetto', ['Query' => str_repeat('q', 5000), 'Clicks' => 1, 'Impressions' => 1, 'Date' => '/Date(' . (time() * 1000) . ')/']]]);
    }
    if (($_GET['apikey'] ?? '') !== 'abcdef0123456789abcdef0123456789') $json(['ErrorCode' => 3, 'Message' => 'ERROR!!! InvalidApiKey'], 400);
    $sito = (string)($sc['bing_sito'] ?? '');
    $data = fn(int $giorni) => '/Date(' . ((time() - $giorni * 86400) * 1000) . ')/';
    switch ($m) {
        case 'GetUserSites': $json(['d' => [['__type' => 'Site', 'Url' => $sito, 'IsVerified' => true], ['__type' => 'Site', 'Url' => 'https://altro.example/', 'IsVerified' => false]]]);
        case 'SubmitFeed': $json(['d' => null]);
        case 'GetRankAndTrafficStats': $json(['d' => [['Date' => $data(3), 'Clicks' => 7, 'Impressions' => 140], ['Date' => $data(10), 'Clicks' => 5, 'Impressions' => 100], ['Date' => $data(60), 'Clicks' => 99, 'Impressions' => 999]]]);
        case 'GetQueryStats': $json(['d' => [['Query' => 'caldaia bologna', 'Clicks' => 6, 'Impressions' => 80, 'AvgImpressionPosition' => 3.5, 'Date' => $data(4)],
            ['Query' => 'manutenzione caldaia', 'Clicks' => 2, 'Impressions' => 40, 'AvgImpressionPosition' => 7.0, 'Date' => $data(9)],
            ['Query' => 'vecchia ricerca', 'Clicks' => 50, 'Impressions' => 500, 'AvgImpressionPosition' => 1.0, 'Date' => $data(80)]]]);
    }
    $json(['ErrorCode' => 1, 'Message' => 'Metodo sconosciuto'], 404);
}
$json(['error' => 'percorso sconosciuto'], 404);
