<?php
/**
 * 3.6.0: un programma finto che riceve i webhook delle integrazioni (prova-360-b.js, attacchi-360-b.js). Si accende con
 *   php -S 127.0.0.1:<porta> prove/integrazioni-finto.php        (cartella del registro: variabile FINTO_DIR, di partenza /tmp)
 * e il sito di prova ha CMS_WEBHOOK_LOCALE='127.0.0.1:<porta>' nel config (solo così il sito accetta http su una porta locale).
 *
 * L'ultima parte dell'indirizzo sceglie la risposta:
 *   /ok             200 "ricevuto"
 *   /errore         500
 *   /rimanda        302 verso un altro indirizzo (il sito non deve seguirlo)
 *   /lento          aspetta 8 secondi (il sito smette di aspettare dopo 5)
 *   /poi-ok/<n>     500 per le prime n chiamate con lo stesso X-Plume-Id, poi 200
 * Ogni chiamata finisce in <FINTO_DIR>/integrazioni-finto.jsonl con metodo, percorso, intestazioni X-Plume-*, corpo, e "firma_ok"
 * (la firma ricontrollata come la ricontrolla un ricevitore vero, con il segreto "segreto-di-prova-360" o quello scritto in
 * <FINTO_DIR>/integrazioni-finto-segreto.txt). GET /registro dà il registro in JSON; GET /svuota lo svuota.
 */
$dir = getenv('FINTO_DIR') ?: sys_get_temp_dir();
$reg = $dir . '/integrazioni-finto.jsonl';
$u = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
header('Content-Type: text/plain; charset=utf-8');
if ($u === '/registro') { header('Content-Type: application/json'); $r = is_file($reg) ? array_values(array_filter(array_map(fn($x) => json_decode($x, true), file($reg)))) : []; echo json_encode($r); exit; }
if ($u === '/svuota') { @unlink($reg); foreach (glob($dir . '/integrazioni-finto-conta-*') ?: [] as $f) @unlink($f); echo 'ok'; exit; }
$corpo = (string)file_get_contents('php://input');
$h = [];
foreach ($_SERVER as $k => $v) if (str_starts_with($k, 'HTTP_X_PLUME_') || in_array($k, ['CONTENT_TYPE', 'HTTP_USER_AGENT'], true)) $h[strtolower(str_replace('_', '-', preg_replace('/^HTTP_/', '', $k)))] = $v;
$segreto = is_file($dir . '/integrazioni-finto-segreto.txt') ? trim((string)file_get_contents($dir . '/integrazioni-finto-segreto.txt')) : 'segreto-di-prova-360';
// Come si controlla la firma (docs-sviluppo/3.6.0/b/protocollo-webhook.md): hmac sha256 di "tempo.corpo", confronto a tempo costante,
// tempo non più vecchio di 5 minuti.
$tempo = (string)($h['x-plume-tempo'] ?? '');
$attesa = 'sha256=' . hash_hmac('sha256', $tempo . '.' . $corpo, $segreto);
$firmaOk = $tempo !== '' && hash_equals($attesa, (string)($h['x-plume-firma'] ?? '')) && abs(time() - (int)$tempo) <= 300;
$modo = basename($u);
$risposta = 200;
if (preg_match('~/poi-ok/(\d+)$~', $u, $m)) {
    $f = $dir . '/integrazioni-finto-conta-' . md5((string)($h['x-plume-id'] ?? ''));
    $n = (int)@file_get_contents($f) + 1;
    file_put_contents($f, (string)$n);
    $risposta = $n <= (int)$m[1] ? 500 : 200;
} elseif ($modo === 'errore') $risposta = 500;
elseif ($modo === 'rimanda') $risposta = 302;
elseif ($modo === 'lento') sleep(8);
file_put_contents($reg, json_encode(['ora' => time(), 'metodo' => $_SERVER['REQUEST_METHOD'] ?? '', 'percorso' => $u, 'h' => $h, 'corpo' => $corpo, 'firma_ok' => $firmaOk, 'risposta' => $risposta], JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
if ($risposta === 302) { header('Location: https://altrove.esempio.it/'); http_response_code(302); exit; }
http_response_code($risposta);
echo $risposta === 200 ? 'ricevuto' : 'errore del programma finto';
