<?php
// 2.63.0: PageSpeed Insights finto, per "SEO e AEO > Velocità" (dati di Google facoltativi, con la chiave della persona).
// uso: php -S 127.0.0.1:<porta> prove/pagespeed-finto.php ; nel config del sito CMS_PAGESPEED_URL = 'http://127.0.0.1:<porta>/'.
// La chiave "chiave-sbagliata-12345678901234" dà 400 con "API key not valid"; "chiave-origine-12345678901234" non ha i dati della
// pagina ma solo quelli del sito (originLoadingExperience); "chiave-cattiva-12345678901234" manda testi con codice dentro.
// Ogni richiesta (con la chiave) finisce in pagespeed-finto.log nella cartella temporanea: la prova controlla che la chiave arrivi.
parse_str((string)($_SERVER['QUERY_STRING'] ?? ''), $q);
$k = (string)($q['key'] ?? '');
@file_put_contents(sys_get_temp_dir() . '/pagespeed-finto.log', date('H:i:s') . ' ' . json_encode($q) . "\n", FILE_APPEND);
header('Content-Type: application/json');
if ($k === 'chiave-sbagliata-12345678901234') { http_response_code(400); echo json_encode(['error' => ['code' => 400, 'message' => 'API key not valid. Please pass a valid API key.']]); return true; }
$campo = ['LARGEST_CONTENTFUL_PAINT_MS' => ['percentile' => 1830, 'category' => 'FAST'], 'INTERACTION_TO_NEXT_PAINT' => ['percentile' => 240, 'category' => 'AVERAGE'], 'CUMULATIVE_LAYOUT_SHIFT_SCORE' => ['percentile' => 3, 'category' => 'FAST']];
if ($k === 'chiave-cattiva-12345678901234') $campo['LARGEST_CONTENTFUL_PAINT_MS'] = ['percentile' => '<img src=x onerror=alert(1)>', 'category' => '<script>alert(1)</script>'];
$d = ['id' => (string)($q['url'] ?? ''), 'lighthouseResult' => ['categories' => ['performance' => ['score' => 0.93]], 'audits' => [
    'largest-contentful-paint' => ['numericValue' => 2100.5], 'cumulative-layout-shift' => ['numericValue' => 0.02], 'total-blocking-time' => ['numericValue' => 40], 'first-contentful-paint' => ['numericValue' => 900]]]];
if ($k === 'chiave-origine-12345678901234') $d['originLoadingExperience'] = ['metrics' => $campo];
else $d['loadingExperience'] = ['metrics' => $campo];
echo json_encode($d);
return true;
