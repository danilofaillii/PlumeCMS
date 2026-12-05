<?php
/**
 * 3.0.0 (nucleo): un servizio di AI finto per le prove di "Scrivi con l'AI" (mai nel prodotto).
 * Avvio: php -S 127.0.0.1:<porta> prove/ai-finto.php, con AI_FINTO_DIR=<cartella> (scrive lì ultima.json, senza la chiave).
 * Risponde a POST /v1/chat/completions (Authorization: Bearer chiave-di-prova) e a POST /v1/messages (x-api-key: chiave-di-prova).
 * Testi speciali: "ERRORE500" risponde 500, "LENTO" aspetta 35 secondi. La proposta è "PROPOSTA: " + le prime parole ricevute.
 */
$dir = getenv('AI_FINTO_DIR') ?: sys_get_temp_dir();
$percorso = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$corpo = (string)file_get_contents('php://input');
$j = json_decode($corpo, true) ?: [];
$chiave = '';
if (preg_match('/^Bearer (.+)$/', (string)($_SERVER['HTTP_AUTHORIZATION'] ?? ''), $m)) $chiave = $m[1];
if (isset($_SERVER['HTTP_X_API_KEY'])) $chiave = (string)$_SERVER['HTTP_X_API_KEY'];
@file_put_contents($dir . '/ultima.json', json_encode(['percorso' => $percorso, 'chiave_giusta' => $chiave === 'chiave-di-prova', 'corpo' => $j], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
header('Content-Type: application/json');
if ($chiave !== 'chiave-di-prova') { http_response_code(401); echo '{"error":"chiave"}'; return; }
$testo = '';
foreach ((array)($j['messages'] ?? []) as $msg) if (($msg['role'] ?? '') === 'user') $testo = (string)$msg['content'];
if (str_contains($testo, 'ERRORE500')) { http_response_code(500); echo '{"error":"guasto"}'; return; }
if (str_contains($testo, 'LENTO')) sleep(35);
preg_match('/<<<(.*?)>>>/s', $testo, $m);
$proposta = 'PROPOSTA: ' . mb_substr(trim($m[1] ?? $testo), 0, 80) . ' <script>alert(1)</script>';
if ($percorso === '/v1/messages') echo json_encode(['content' => [['type' => 'text', 'text' => $proposta]]], JSON_UNESCAPED_UNICODE);
elseif ($percorso === '/v1/chat/completions') echo json_encode(['choices' => [['message' => ['role' => 'assistant', 'content' => $proposta]]]], JSON_UNESCAPED_UNICODE);
else { http_response_code(404); echo '{}'; }
