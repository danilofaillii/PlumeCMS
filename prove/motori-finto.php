<?php
// 2.61.0: un sito finto davanti al quale c'è un "firewall", per il controllo "I motori riescono a leggere il sito?".
// uso: php -S 127.0.0.1:<porta> prove/motori-finto.php   (con MOTORI_MODO=ok|firewall nell'ambiente, predefinito firewall)
// firewall: il browser e Googlebot vedono il sito; ClaudeBot riceve "One moment, please" con 200; GPTBot 403; PerplexityBot un
// rimando altrove; la sitemap a Googlebot risponde 503. ok: tutti vedono il sito. Ogni richiesta finisce in motori-finto.log.
$ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
$p = parse_url((string)$_SERVER['REQUEST_URI'], PHP_URL_PATH);
$modo = getenv('MOTORI_MODO') ?: (is_file(__DIR__ . '/motori-finto.modo') ? trim((string)file_get_contents(__DIR__ . '/motori-finto.modo')) : 'firewall');
@file_put_contents(sys_get_temp_dir() . '/motori-finto.log', date('H:i:s') . " $p $ua\n", FILE_APPEND);
$sito = '<!doctype html><html><head><title>Sito</title><link rel="canonical" href="http://esempio.test/"><script type="application/ld+json">{}</script></head><body><main id="contenuto"><h1>Il sito</h1><form><label>captcha</label></form></main></body></html>';
if ($modo === 'firewall') {
    if (stripos($ua, 'ClaudeBot') !== false && $p === '/') { echo '<!doctype html><html><head><title>One moment, please...</title></head><body><h1>One moment, please...</h1><p>Please wait while your request is being verified...</p></body></html>'; return true; }
    if (stripos($ua, 'GPTBot') !== false) { http_response_code(403); echo 'Forbidden'; return true; }
    if (stripos($ua, 'PerplexityBot') !== false) { http_response_code(302); header('Location: https://altrove.test/verifica'); return true; }
    if ($p === '/sitemap.xml') { http_response_code(503); echo 'Service Unavailable'; return true; }
}
if ($p === '/robots.txt') { header('Content-Type: text/plain'); echo "User-agent: Google-Extended\nDisallow: /\n\nUser-agent: *\nAllow: /\n\nSitemap: http://esempio.test/sitemap.xml\n"; return true; }
if ($p === '/sitemap.xml') { header('Content-Type: application/xml'); echo '<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>http://esempio.test/</loc></url></urlset>'; return true; }
if ($p === '/') { echo $sito; return true; }
http_response_code(404); echo 'non c\'è';
return true;
