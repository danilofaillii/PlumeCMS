<?php
// Un sito esterno finto per il controllo dei link esterni di prova-seo-265.js: /sparito risponde 404, /errore 500, il resto 200.
// uso: php -S 127.0.0.1:<porta> prove/link-finto.php   (il sito di prova vuole define('CMS_LINK_PROVA', true) nel config)
$p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($p === '/sparito') { http_response_code(404); echo 'non trovato'; return true; }
if ($p === '/errore') { http_response_code(500); echo 'errore'; return true; }
header('Content-Type: text/html; charset=UTF-8');
echo '<!doctype html><title>Pagina esterna</title><p>Ci sono.</p>';
return true;
