<?php
/**
 * Un sito ufficiale finto per le licenze di Hubble (2.71.0, solo per le prove: prova-hubble-271.js e il gruppo 88 degli attacchi).
 * Router per php -S:   UFH_DIR=<cartella> php -S 127.0.0.1:<porta> prove/ufficiale-hubble-finto.php
 *
 *   POST /api/licenze.php?azione=hubble   JSON {console, account, installazione_id} come il vero (CONTRATTO 2.71.0). Risponde
 *                                         {"licenza": "<testo>"} con il file <UFH_DIR>/lic-<sha1(account|console)>.txt (la prova lo scrive già
 *                                         firmato con la chiave di prova: prove/licenze-cli.php - firma-con), altrimenti {"licenza": ""}.
 *                                         Con <UFH_DIR>/rotto: 500. Ogni richiesta finisce in <UFH_DIR>/richieste.log (una riga JSON).
 *   GET  /licenze/acquista/, /licenze/prova/   una pagina che ripete i parametri (id="ufh-<nome>"), così la prova vede dove porta la console.
 *   tutto il resto                        404 in JSON (anche /api/versione.php: la console non trova aggiornamenti).
 * Non firma niente: la chiave di prova sta solo nella prova e nella console di prova (licenze-pubblica.txt cambiato solo lì).
 */
$dir = rtrim((string)getenv('UFH_DIR'), '/');
$u = (string)parse_url((string)$_SERVER['REQUEST_URI'], PHP_URL_PATH);
$log = function (array $r) use ($dir) {
    if ($dir !== '') @file_put_contents($dir . '/richieste.log', json_encode($r + ['quando' => time()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);
};
if ($u === '/api/licenze.php' && ($_GET['azione'] ?? '') === 'hubble') {
    header('Content-Type: application/json');
    $j = json_decode((string)file_get_contents('php://input', false, null, 0, 70000), true);
    $acc = is_array($j) && is_string($j['account'] ?? null) ? $j['account'] : '';
    $con = is_array($j) && is_string($j['console'] ?? null) ? $j['console'] : '';
    $log(['azione' => 'hubble', 'metodo' => $_SERVER['REQUEST_METHOD'], 'account' => $acc, 'console' => $con, 'installazione' => is_array($j) ? (string)($j['installazione_id'] ?? '') : '',
        'campi' => is_array($j) ? array_keys($j) : []]);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo '{"errore":"solo POST"}'; exit; }
    if ($dir !== '' && is_file($dir . '/rotto')) { http_response_code(500); echo '{"errore":"guasto di prova"}'; exit; }
    $f = $dir . '/lic-' . sha1(mb_strtolower($acc) . '|' . mb_strtolower($con)) . '.txt';
    echo json_encode(['licenza' => $dir !== '' && is_file($f) ? trim((string)file_get_contents($f)) : ''], JSON_UNESCAPED_SLASHES);
    exit;
}
if ($u === '/licenze/acquista/' || $u === '/licenze/prova/') {
    $log(['azione' => trim(substr($u, 9), '/'), 'parametri' => $_GET]);
    header('Content-Type: text/html; charset=utf-8');
    $righe = '';
    foreach ($_GET as $k => $v) if (is_string($k) && is_string($v) && preg_match('/^[a-z_]{1,20}$/', $k)) $righe .= '<li id="ufh-' . $k . '">' . htmlspecialchars($v, ENT_QUOTES) . '</li>';
    echo '<!doctype html><html lang="it"><meta charset="utf-8"><title>Ufficiale finto</title><h1 id="ufh-pagina">' . ($u === '/licenze/prova/' ? 'prova' : 'acquista') . '</h1><ul>' . $righe . '</ul></html>';
    exit;
}
http_response_code(404);
header('Content-Type: application/json');
echo '{"errore":"non trovato"}';
