<?php
/**
 * SumUp finto per le prove della vendita delle licenze (2.68.0, addon licenze-vendita). Si avvia come router di php -S:
 *   SUMUP_FINTO_STATO=/percorso/stato.json php -S 127.0.0.1:9931 prove/sumup-finto.php
 * e nel config.local.php del sito ufficiale di prova: define('CMS_SUMUP_URL', 'http://127.0.0.1:9931'); define('CMS_AGGIORNAMENTI_HTTP_PROVA', true);
 *
 * Imita la parte dell'API che usa l'addon (sito-plumecms/addon/licenze-vendita/includes/sumup.php):
 *   POST /v0.1/customers, POST /v0.1/checkouts, GET e PUT /v0.1/checkouts/{id}, GET /v0.1/customers/{id}/payment-instruments
 * (serve "Authorization: Bearer ...", altrimenti 401), e il widget della carta:
 *   GET  /gateway/ecom/card/v2/sdk.js   SumUpCard.mount({id, checkoutId, onResponse}) disegna un modulo finto con "Paga" e
 *                                       "Rifiuta la carta"; il clic chiama /_widget/paga e poi onResponse('success'|'error').
 *   POST /_widget/paga {checkoutId, esito: ok|rifiuta}   (CORS aperto, come il widget vero che parla con SumUp)
 * Comandi delle prove:
 *   GET /_prova/modo?addebiti=ok|rifiuta     i prossimi addebiti con la carta salvata (PUT) riescono o sono rifiutati
 *   GET /_prova/modo?cattura=1|0             0: il checkout di salvataggio salva la carta ma non prende l'importo (lo prende l'addon con il token)
 *   GET /_prova/stato                        tutto lo stato in JSON
 *   GET /_prova/azzera                       stato vuoto
 */
$file = getenv('SUMUP_FINTO_STATO') ?: sys_get_temp_dir() . '/sumup-finto.json';
$uri = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function sf_leggi(string $f): array {
    $j = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
    return is_array($j) ? $j : ['checkout' => [], 'clienti' => [], 'strumenti' => [], 'modo' => ['addebiti' => 'ok', 'cattura' => 1], 'chiamate' => []];
}
function sf_scrivi(string $f, array $s): void { file_put_contents($f, json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX); }
function sf_json($v, int $c = 200): never { http_response_code($c); header('Content-Type: application/json'); echo json_encode($v, JSON_UNESCAPED_SLASHES); exit; }
function sf_cors(): void { header('Access-Control-Allow-Origin: *'); header('Access-Control-Allow-Headers: Content-Type'); header('Access-Control-Allow-Methods: POST, GET, OPTIONS'); }

$fp = fopen($file . '.lock', 'c');
flock($fp, LOCK_EX);
$s = sf_leggi($file);
$corpo = json_decode((string)file_get_contents('php://input'), true);
$corpo = is_array($corpo) ? $corpo : [];

if (str_starts_with($uri, '/_prova/')) {
    if ($uri === '/_prova/azzera') { $s = sf_leggi('/nessuno'); sf_scrivi($file, $s); sf_json(['ok' => true]); }
    if ($uri === '/_prova/modo') {
        if (isset($_GET['addebiti'])) $s['modo']['addebiti'] = $_GET['addebiti'] === 'rifiuta' ? 'rifiuta' : 'ok';
        if (isset($_GET['cattura'])) $s['modo']['cattura'] = (int)$_GET['cattura'] ? 1 : 0;
        sf_scrivi($file, $s);
        sf_json(['ok' => true, 'modo' => $s['modo']]);
    }
    if ($uri === '/_prova/stato') sf_json($s);
    sf_json(['errore' => 'comando sconosciuto'], 404);
}

if ($uri === '/gateway/ecom/card/v2/sdk.js') {
    header('Content-Type: application/javascript');
    $base = 'http://' . ($_SERVER['HTTP_HOST'] ?? '127.0.0.1');
    echo "window.SumUpCard={mount:function(o){var box=document.getElementById(o.id);if(!box)return;"
        . "box.innerHTML='<p><label>Numero della carta (finto) <input id=\"sumup-finto-numero\" value=\"4242 4242 4242 4242\"></label></p>"
        . "<p><button type=\"button\" id=\"sumup-finto-paga\" class=\"btn btn-viola\">Paga</button> <button type=\"button\" id=\"sumup-finto-rifiuta\" class=\"btn btn-filo\">Rifiuta la carta</button></p>';"
        . "function va(esito){fetch(" . json_encode($base) . "+'/_widget/paga',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({checkoutId:o.checkoutId,esito:esito})})"
        . ".then(function(r){return r.json();}).then(function(j){o.onResponse(j.status==='PAID'?'success':'error',j);});}"
        . "document.getElementById('sumup-finto-paga').addEventListener('click',function(){va('ok');});"
        . "document.getElementById('sumup-finto-rifiuta').addEventListener('click',function(){va('rifiuta');});}};";
    exit;
}

if ($uri === '/_widget/paga') {
    sf_cors();
    if ($metodo === 'OPTIONS') { http_response_code(204); exit; }
    $id = (string)($corpo['checkoutId'] ?? '');
    if (!isset($s['checkout'][$id])) sf_json(['message' => 'checkout non trovato'], 404);
    $c = &$s['checkout'][$id];
    if (($corpo['esito'] ?? '') === 'rifiuta') {
        $c['status'] = 'FAILED';
        $c['transactions'][] = ['id' => 'tr-' . bin2hex(random_bytes(4)), 'status' => 'FAILED', 'amount' => $c['amount']];
    } else {
        if (($c['purpose'] ?? '') === 'SETUP_RECURRING_PAYMENT') {
            $tok = 'tok-' . bin2hex(random_bytes(8));
            $s['strumenti'][$c['customer_id']] = [['token' => $tok, 'active' => true, 'type' => 'card', 'card' => ['last_4_digits' => '4242', 'type' => 'VISA']]];
            $c['payment_instrument'] = ['token' => $tok, 'card' => ['last_4_digits' => '4242', 'type' => 'VISA']];
        }
        $c['status'] = 'PAID';
        if ((float)$c['amount'] > 0 && (int)$s['modo']['cattura'] === 1) $c['transactions'][] = ['id' => 'tr-' . bin2hex(random_bytes(4)), 'status' => 'SUCCESSFUL', 'amount' => $c['amount']];
    }
    $r = $c;
    unset($c);
    sf_scrivi($file, $s);
    sf_json($r);
}

// L'API vera e propria: serve la chiave.
if (!preg_match('/^Bearer \S{8,}$/', (string)($_SERVER['HTTP_AUTHORIZATION'] ?? ''))) sf_json(['message' => 'chiave mancante o sbagliata'], 401);
$s['chiamate'][] = $metodo . ' ' . $uri;
$s['chiamate'] = array_slice($s['chiamate'], -200);

if ($metodo === 'POST' && $uri === '/v0.1/customers') {
    $id = (string)($corpo['customer_id'] ?? '');
    if ($id === '') sf_json(['message' => 'customer_id mancante'], 400);
    if (isset($s['clienti'][$id])) { sf_scrivi($file, $s); sf_json(['message' => 'il cliente esiste già'], 409); }
    $s['clienti'][$id] = $corpo;
    sf_scrivi($file, $s);
    sf_json($corpo);
}
if ($metodo === 'POST' && $uri === '/v0.1/checkouts') {
    foreach (['checkout_reference', 'amount', 'currency', 'merchant_code'] as $k) if (!isset($corpo[$k])) sf_json(['message' => "manca $k"], 400);
    $id = bin2hex(random_bytes(4)) . '-' . bin2hex(random_bytes(2)) . '-' . bin2hex(random_bytes(6));
    $s['checkout'][$id] = ['id' => $id, 'status' => 'PENDING', 'transactions' => []] + $corpo;
    sf_scrivi($file, $s);
    sf_json($s['checkout'][$id], 201);
}
if (preg_match('~^/v0\.1/checkouts/([A-Za-z0-9-]+)$~', $uri, $m)) {
    if (!isset($s['checkout'][$m[1]])) sf_json(['message' => 'checkout non trovato'], 404);
    if ($metodo === 'GET') { sf_scrivi($file, $s); sf_json($s['checkout'][$m[1]]); }
    if ($metodo === 'PUT') {
        $c = &$s['checkout'][$m[1]];
        $tok = (string)($corpo['token'] ?? '');
        $ok = false;
        foreach ($s['strumenti'][$corpo['customer_id'] ?? ''] ?? [] as $pi) if ($pi['token'] === $tok && $pi['active']) $ok = true;
        if (!$ok || $s['modo']['addebiti'] === 'rifiuta') {
            $c['status'] = 'FAILED';
            $c['transactions'][] = ['id' => 'tr-' . bin2hex(random_bytes(4)), 'status' => 'FAILED', 'amount' => $c['amount']];
            $c['message'] = $ok ? 'carta rifiutata dalla banca' : 'token sconosciuto';
        } else {
            $c['status'] = 'PAID';
            $c['transactions'][] = ['id' => 'tr-' . bin2hex(random_bytes(4)), 'status' => 'SUCCESSFUL', 'amount' => $c['amount']];
        }
        $r = $c;
        unset($c);
        sf_scrivi($file, $s);
        sf_json($r);
    }
}
if ($metodo === 'GET' && preg_match('~^/v0\.1/customers/([A-Za-z0-9-]+)/payment-instruments$~', $uri, $m)) {
    sf_scrivi($file, $s);
    sf_json($s['strumenti'][$m[1]] ?? []);
}
sf_json(['message' => 'non trovato'], 404);
