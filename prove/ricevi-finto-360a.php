<?php
/**
 * Un programma finto che riceve i webhook degli ordini (prove della 3.6.0, Vetrina). Si avvia con
 *   php -S 127.0.0.1:<porta> prove/ricevi-finto-360a.php
 * I segreti per verificare la firma: uno per riga in sys_get_temp_dir()/ricevi-finto-<porta>.segreti (la prova ce li scrive dopo
 * averli copiati dalla pagina, dove si vedono una volta sola), oppure nella variabile RICEVI_SEGRETI separati da virgole.
 * Ogni POST si scrive in sys_get_temp_dir()/ricevi-finto-<porta>.json con le intestazioni, il corpo e l'esito della verifica
 * della firma (X-Plume-Firma = sha256= HMAC di "<X-Plume-Tempo>.<corpo>"). I doppioni (stesso X-Plume-Id) si segnano e non
 * si contano due volte. Con il file .giu accanto (GET /giu) risponde 503: chi manda deve riprovare. GET /elenco: le ricevute.
 * Solo per le prove: non va mai nello zip.
 */
$porta = (int)$_SERVER['SERVER_PORT'];
$file = sys_get_temp_dir() . "/ricevi-finto-$porta.json";
$giu = sys_get_temp_dir() . "/ricevi-finto-$porta.giu";
$p = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($p === '/giu') { touch($giu); exit('{"giu":true}'); }
    if ($p === '/su') { @unlink($giu); exit('{"giu":false}'); }
    if ($p === '/svuota') { @unlink($file); @unlink(sys_get_temp_dir() . "/ricevi-finto-$porta.segreti"); @unlink($giu); exit('{"svuotato":true}'); }
    echo is_file($file) ? file_get_contents($file) : '[]'; exit;
}
$corpo = (string)file_get_contents('php://input');
$tempo = (string)($_SERVER['HTTP_X_PLUME_TEMPO'] ?? '');
$firma = (string)($_SERVER['HTTP_X_PLUME_FIRMA'] ?? '');
$id = (string)($_SERVER['HTTP_X_PLUME_ID'] ?? '');
$buona = false;
$segreti = array_merge(explode(',', (string)getenv('RICEVI_SEGRETI')), is_file(sys_get_temp_dir() . "/ricevi-finto-$porta.segreti") ? file(sys_get_temp_dir() . "/ricevi-finto-$porta.segreti", FILE_IGNORE_NEW_LINES) : []);
foreach (array_filter(array_map('trim', $segreti)) as $s) if (hash_equals('sha256=' . hash_hmac('sha256', $tempo . '.' . $corpo, $s), $firma)) $buona = true;
$tutte = is_file($file) ? (json_decode((string)file_get_contents($file), true) ?: []) : [];
$doppione = $buona && in_array($id, array_column(array_filter($tutte, fn($x) => $x['firma_buona'] && !$x['giu']), 'id'), true);
$tutte[] = ['quando' => date('c'), 'percorso' => $p, 'id' => $id, 'evento' => (string)($_SERVER['HTTP_X_PLUME_EVENTO'] ?? ''), 'firma_buona' => $buona, 'doppione' => $doppione, 'giu' => is_file($giu), 'corpo' => json_decode($corpo, true)];
file_put_contents($file, json_encode($tutte, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
if (is_file($giu)) { http_response_code(503); exit('{"errore":"giu"}'); }
if (!$buona) { http_response_code(401); exit('{"errore":"firma"}'); }
echo json_encode(['ricevuto' => true, 'doppione' => $doppione]);
