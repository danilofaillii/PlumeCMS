<?php
/**
 * Una console Hubble finta per prove/prova-hubble-sito.js (2.43.0, mai nel prodotto). Router per php -S:
 *   HUBBLE_FINTA_DIR=<cartella> php -S 127.0.0.1:<porta> prove/hubble-finta.php
 * Segue il protocollo v1 (docs-sviluppo/hubble-protocollo.md) dal lato della console:
 *   POST /api/hubble.php?azione=registra   token monouso (token.json), risponde sito_id e segreto, salva il sito in siti.json
 *   POST /api/hubble.php?azione=rapporto   firma controllata (finestra 300 s, hmac, ripetizioni nei 10 minuti), rapporto in
 *                                          rapporti.jsonl, risponde i comandi di comandi-<sito_id>.json (poi li toglie);
 *                                          410 se il sito è in tolti.json
 *   POST /api/hubble.php?azione=scollega   firmata: toglie il sito
 *   GET  /_token?t=<32 hex>&scade=<unix>   aggiunge un token (solo la finta)
 * Ogni chiamata ricevuta, con l'esito del controllo della firma, va in richieste.jsonl.
 */
$dir = rtrim((string)getenv('HUBBLE_FINTA_DIR'), '/');
@mkdir($dir, 0755, true);
$leggi = fn(string $f, $p = []) => is_file("$dir/$f") ? (json_decode((string)file_get_contents("$dir/$f"), true) ?? $p) : $p;
$scrivi = fn(string $f, $v) => file_put_contents("$dir/$f", json_encode($v, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX);
$u = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$rispondi = function (int $c, array $d) { http_response_code($c); header('Content-Type: application/json'); echo json_encode($d, JSON_UNESCAPED_SLASHES); exit; };

if ($u === '/_token') {
    $t = $leggi('token.json');
    $t[(string)$_GET['t']] = ['scade' => (int)($_GET['scade'] ?? time() + 172800), 'usato' => false];
    $scrivi('token.json', $t);
    $rispondi(200, ['ok' => true]);
}
if (!str_ends_with($u, '/api/hubble.php')) $rispondi(404, ['ok' => false, 'errore' => 'non trovato']);
$azione = (string)($_GET['azione'] ?? '');
$corpo = (string)file_get_contents('php://input');
$intest = ['sito' => (string)($_SERVER['HTTP_X_HUBBLE_SITO'] ?? ''), 'tempo' => (string)($_SERVER['HTTP_X_HUBBLE_TEMPO'] ?? ''), 'firma' => (string)($_SERVER['HTTP_X_HUBBLE_FIRMA'] ?? '')];
$registra = function (string $esito) use ($dir, $azione, $corpo, $intest) {
    file_put_contents("$dir/richieste.jsonl", json_encode(['azione' => $azione, 'esito' => $esito, 'intestazioni' => $intest, 'corpo' => $corpo, 'quando' => time()], JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
};
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { $registra('405'); $rispondi(405, ['ok' => false, 'errore' => 'solo POST']); }
if (strlen($corpo) > 262144) { $registra('413'); $rispondi(413, ['ok' => false, 'errore' => 'troppo grande']); }

if ($azione === 'registra') {
    $j = json_decode($corpo, true);
    $t = $leggi('token.json');
    $tok = (string)($j['token'] ?? '');
    if (!isset($t[$tok]) || $t[$tok]['usato']) { $registra('token sconosciuto'); $rispondi(400, ['ok' => false, 'errore' => 'Questo codice non è valido o è già stato usato.']); }
    if ($t[$tok]['scade'] < time()) { $registra('token scaduto'); $rispondi(400, ['ok' => false, 'errore' => 'Questo codice è scaduto: ne serve uno nuovo.']); }
    $t[$tok]['usato'] = true;
    $scrivi('token.json', $t);
    $id = bin2hex(random_bytes(16)); $seg = bin2hex(random_bytes(32));
    $siti = $leggi('siti.json');
    $siti[$id] = ['segreto' => $seg, 'sito_url' => (string)($j['sito_url'] ?? ''), 'nome' => (string)($j['nome'] ?? ''), 'versione' => (string)($j['versione'] ?? ''), 'installazione_id' => (string)($j['installazione_id'] ?? ''), 'registrato' => time()];
    $scrivi('siti.json', $siti);
    $registra('registrato');
    $rispondi(200, ['ok' => true, 'sito_id' => $id, 'segreto' => $seg]);
}

// Le chiamate firmate
$siti = $leggi('siti.json');
$tolti = $leggi('tolti.json');
if (in_array($intest['sito'], $tolti, true)) { $registra('410'); $rispondi(410, ['ok' => false, 'errore' => 'sito scollegato']); }
$s = $siti[$intest['sito']] ?? null;
if (!$s) { $registra('sito sconosciuto'); $rispondi(403, ['ok' => false, 'errore' => 'sito sconosciuto']); }
if (!preg_match('/^\d+$/', $intest['tempo']) || abs(time() - (int)$intest['tempo']) > 300) { $registra('tempo'); $rispondi(401, ['ok' => false, 'errore' => 'orario']); }
if (!hash_equals('sha256=' . hash_hmac('sha256', $intest['tempo'] . '.' . $corpo, $s['segreto']), $intest['firma'])) { $registra('firma sbagliata'); $rispondi(401, ['ok' => false, 'errore' => 'firma']); }
$visti = array_filter($leggi('visti.json'), fn($q) => $q > time() - 600);
$k = $intest['sito'] . '|' . $intest['tempo'] . '|' . hash('sha256', $corpo);
if (isset($visti[$k])) { $registra('ripetuta'); $rispondi(409, ['ok' => false, 'errore' => 'ripetuta']); }
$visti[$k] = time();
$scrivi('visti.json', $visti);

if ($azione === 'rapporto') {
    file_put_contents("$dir/rapporti.jsonl", $corpo . "\n", FILE_APPEND | LOCK_EX);
    $f = "comandi-{$intest['sito']}.json";
    $cmd = $leggi($f);
    $scrivi($f, []);
    $registra('rapporto ok');
    $rispondi(200, ['ok' => true, 'comandi' => array_values($cmd)]);
}
if ($azione === 'scollega') {
    unset($siti[$intest['sito']]);
    $scrivi('siti.json', $siti);
    $registra('scollegato');
    $rispondi(200, ['ok' => true]);
}
$registra('azione sconosciuta');
$rispondi(400, ['ok' => false, 'errore' => 'azione sconosciuta']);
