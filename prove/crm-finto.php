<?php
/**
 * CRM finto per le prove dell'addon CRM Ads Evolution (2.41.0). Fa il lato CRM della specifica
 * docs-sviluppo/addon/crm-ads-evolution-specifiche.md (punti 3, 4, 8): token, firma HMAC sul corpo grezzo, tempo entro 300 s,
 * corpo JSON di al massimo 64 KB con versione 1, privacy accettata, idempotenza su X-Plume-Id, prova, 429 oltre 120 al minuto.
 *
 * Si avvia come router di php -S:
 *   CRM_FINTO_DIR=/tmp/crm-finto php -S 127.0.0.1:9971 prove/crm-finto.php
 * Nella cartella:
 *   config.json   {"token": "...", "segreto": "...", "attivo": true, "modo": "normale"}   (lo scrive la prova)
 *                 modo: normale | cattivo (400 con HTML e caratteri di controllo nel messaggio) | 500 (risponde 500) | 401 | 400 | 429 | 302 (rimanda a un indirizzo interno) | lento (aspetta "lento_s" secondi, poi normale) | muto (chiude senza rispondere)
 *   ricevuti.json ogni richiesta arrivata: ora, intestazioni X-Plume-* (e i nomi di tutte le intestazioni), corpo decodificato, firma_ok, codice e risposta date
 * Il sito vuole CMS_WEBHOOK_LOCALE = '127.0.0.1:9971' nel config per chiamare un indirizzo http locale.
 */
$dir = getenv('CRM_FINTO_DIR') ?: sys_get_temp_dir() . '/crm-finto';
@mkdir($dir, 0700, true);
$percorso = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);

function finto_leggi(string $f, $vuoto) { $j = is_file($f) ? json_decode((string)file_get_contents($f), true) : null; return is_array($j) ? $j : $vuoto; }

if ($percorso === '/stato') { header('Content-Type: application/json'); echo json_encode(['ok' => true]); exit; }
if ($percorso !== '/api/webhook_plumecms.php') { http_response_code(404); header('Content-Type: application/json'); echo '{"esito":"errore","messaggio":"non trovato"}'; exit; }

$cfg = finto_leggi("$dir/config.json", []) + ['token' => '', 'segreto' => '', 'attivo' => true, 'modo' => 'normale', 'lento_s' => 8];
$grezzo = (string)file_get_contents('php://input');
$hdr = fn(string $n) => (string)($_SERVER['HTTP_' . strtoupper(str_replace('-', '_', $n))] ?? '');
$voce = ['ora' => date('c'), 'metodo' => $_SERVER['REQUEST_METHOD'] ?? '', 'token' => (string)($_GET['token'] ?? ''),
    'id' => $hdr('X-Plume-Id'), 'tempo' => $hdr('X-Plume-Tempo'), 'firma' => $hdr('X-Plume-Firma'), 'prova' => $hdr('X-Plume-Prova'),
    'agente' => $hdr('User-Agent'), 'tipo_contenuto' => (string)($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? ''), 'corpo_byte' => strlen($grezzo)];
$attesa = hash_hmac('sha256', $voce['tempo'] . '.' . $grezzo, (string)$cfg['segreto']);
$voce['firma_ok'] = $cfg['segreto'] !== '' && hash_equals('sha256=' . $attesa, $voce['firma']);
$voce['corpo'] = json_decode($grezzo, true);
$voce['intestazioni'] = array_keys(function_exists('getallheaders') ? (getallheaders() ?: []) : []);

$rispondi = function (int $codice, array $corpo) use (&$voce, $dir) {
    $voce['codice'] = $codice; $voce['risposta'] = $corpo;
    $f = "$dir/ricevuti.json";
    $h = fopen($f, 'c+'); flock($h, LOCK_EX);
    $tutti = json_decode((string)stream_get_contents($h), true); if (!is_array($tutti)) $tutti = [];
    $tutti[] = $voce;
    ftruncate($h, 0); rewind($h); fwrite($h, json_encode($tutti, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); fflush($h); flock($h, LOCK_UN); fclose($h);
    http_response_code($codice);
    header('Content-Type: application/json');
    echo json_encode($corpo, JSON_UNESCAPED_UNICODE);
    exit;
};

// Le modalità guasto prima di tutto (il CRM giù o lento).
if ($cfg['modo'] === 'muto') { $voce['codice'] = 0; $f = "$dir/ricevuti.json"; $t = finto_leggi($f, []); $t[] = $voce; file_put_contents($f, json_encode($t, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); sleep(30); exit; }
if ($cfg['modo'] === 'lento') sleep((int)$cfg['lento_s']);
if ($cfg['modo'] === '500') $rispondi(500, ['esito' => 'errore', 'messaggio' => 'guasto finto']);
if ($cfg['modo'] === '429') $rispondi(429, ['esito' => 'errore', 'messaggio' => 'troppe richieste']);
if ($cfg['modo'] === '401') $rispondi(401, ['esito' => 'errore', 'messaggio' => 'Token o firma non validi']);
if ($cfg['modo'] === '302') { $voce['codice'] = 302; header('Location: http://127.0.0.1:1/interno'); $rispondi(302, ['esito' => 'rimando']); }
if ($cfg['modo'] === '400') $rispondi(400, ['esito' => 'errore', 'messaggio' => 'Dati non validi (finto)']);
// Un CRM malevolo o rotto: messaggio con HTML, caratteri di controllo e un carattere a 4 byte (gli attacchi, gruppo 58).
if ($cfg['modo'] === 'cattivo') $rispondi(400, ['esito' => 'errore', 'messaggio' => "<script>alert(5801)</script><img src=x onerror=alert(5802)>\x00\x1b[31m \u{1F600} fine"]);

// 1. token
if ($voce['token'] === '' || $cfg['token'] === '' || !hash_equals((string)$cfg['token'], $voce['token'])) $rispondi(401, ['esito' => 'errore', 'messaggio' => 'Token o firma non validi']);
// 2. spento
if (empty($cfg['attivo'])) $rispondi(200, ['esito' => 'spento']);
// 3. firma e tempo
if (!$voce['firma_ok'] || !ctype_digit($voce['tempo']) || abs(time() - (int)$voce['tempo']) > 300) $rispondi(401, ['esito' => 'errore', 'messaggio' => 'Token o firma non validi']);
// 4. corpo
$d = $voce['corpo'];
if (!is_array($d) || strlen($grezzo) > 65536 || ($d['versione'] ?? null) !== 1) $rispondi(400, ['esito' => 'errore', 'messaggio' => 'Corpo non valido']);
$email = (string)($d['contatto']['email'] ?? ''); $tel = (string)($d['contatto']['telefono'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) && trim($tel) === '') $rispondi(400, ['esito' => 'errore', 'messaggio' => 'Né email né telefono']);
// 5. privacy
if (($d['privacy']['accettata'] ?? null) !== true) $rispondi(400, ['esito' => 'errore', 'messaggio' => 'Privacy non accettata']);
// 6. idempotenza
$visti = finto_leggi("$dir/idempotenza.json", []);
if ($voce['id'] !== '' && isset($visti[$voce['id']])) $rispondi(200, ['esito' => 'gia_ricevuto', 'contact_id' => $visti[$voce['id']]]);
// 7. prova
if ($voce['prova'] === '1') { $visti[$voce['id']] = 0; file_put_contents("$dir/idempotenza.json", json_encode($visti)); $rispondi(200, ['esito' => 'prova_ok']); }
// 8. limite al minuto
$min = array_filter(finto_leggi("$dir/ricevuti.json", []), fn($x) => strtotime((string)$x['ora']) > time() - 60);
if (count($min) >= 120) $rispondi(429, ['esito' => 'errore', 'messaggio' => 'troppe richieste']);
// Contatto: nuovo o già presente (stessa email).
$contatti = finto_leggi("$dir/contatti.json", []);
$cid = 0;
foreach ($contatti as $k => $c) if ($email !== '' && $c['email'] === strtolower($email)) $cid = (int)$k;
$esito = $cid ? 'aggiornato' : 'creato';
if (!$cid) { $cid = count($contatti) + 1; $contatti[$cid] = ['email' => strtolower($email), 'form' => []]; }
$contatti[$cid]['form'][] = (string)($d['form']['nome'] ?? '');
file_put_contents("$dir/contatti.json", json_encode($contatti, JSON_UNESCAPED_UNICODE));
$visti[$voce['id']] = $cid;
file_put_contents("$dir/idempotenza.json", json_encode($visti));
$rispondi(200, ['esito' => $esito, 'contact_id' => $cid]);
