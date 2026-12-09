<?php
/**
 * Un finto Stripe per le prove della Vetrina (3.6.0): la rete delle prove non raggiunge Stripe. Si avvia con
 *   STRIPE_FINTO_SEGRETO=whsec_... STRIPE_FINTO_WEBHOOK=http://127.0.0.1:<porta>/negozio/stripe/ php -S 127.0.0.1:<porta> prove/stripe-finto.php
 * e il sito di prova ha nel config define('CMS_STRIPE_API_PROVA', 'http://127.0.0.1:<porta>').
 *   POST /v1/checkout/sessions   crea una sessione (vuole Authorization: Bearer sk_test_... o sk_live_...), come l'API vera
 *   GET  /paga/<id>               la pagina "di Stripe" con Paga e Annulla
 *   POST /paga/<id>/si            pagamento riuscito: manda checkout.session.completed firmato al sito, poi torna a success_url
 *   POST /paga/<id>/no            pagamento abbandonato: torna a cancel_url, nessun evento
 *   POST /rimborsa/<id>           rimborso intero: manda charge.refunded firmato; risponde con il codice del sito
 *   POST /rimanda/<id>            rimanda lo stesso checkout.session.completed (stesso id evento): Stripe lo fa davvero
 *   GET  /sessioni                tutte le sessioni (JSON), per le prove
 * Solo per le prove: non va mai nello zip (sta in prove/).
 */
$stato = sys_get_temp_dir() . '/stripe-finto-' . (int)($_SERVER['SERVER_PORT'] ?? 0) . '.json';
$leggi = fn() => is_file($stato) ? (json_decode((string)file_get_contents($stato), true) ?: []) : [];
$scrivi = function (array $d) use ($stato) { file_put_contents($stato, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX); };
$json = function (int $c, array $d) { http_response_code($c); header('Content-Type: application/json'); echo json_encode($d, JSON_UNESCAPED_SLASHES); exit; };
$base = 'http://127.0.0.1:' . (int)$_SERVER['SERVER_PORT'];
$percorso = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$metodo = $_SERVER['REQUEST_METHOD'];

// Manda un evento firmato come Stripe al sito. Ritorna [codice, risposta].
$manda = function (array $evento) {
    $url = (string)getenv('STRIPE_FINTO_WEBHOOK');
    $segreto = (string)getenv('STRIPE_FINTO_SEGRETO');
    $corpo = json_encode($evento, JSON_UNESCAPED_SLASHES);
    $t = time();
    $h = curl_init($url);
    curl_setopt_array($h, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $corpo, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*',
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Stripe-Signature: t=' . $t . ',v1=' . hash_hmac('sha256', $t . '.' . $corpo, $segreto)]]);
    $r = curl_exec($h);
    $c = (int)curl_getinfo($h, CURLINFO_RESPONSE_CODE);
    curl_close($h);
    return [$c, (string)$r];
};
$evento = fn(string $tipo, array $oggetto, string $id = '') => ['id' => $id !== '' ? $id : 'evt_' . bin2hex(random_bytes(8)), 'object' => 'event', 'type' => $tipo, 'created' => time(), 'data' => ['object' => $oggetto]];

if ($metodo === 'POST' && $percorso === '/v1/checkout/sessions') {
    $auth = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? '');
    if (!preg_match('/^Bearer (sk|rk)_(test|live)_[A-Za-z0-9]+$/', $auth)) $json(401, ['error' => ['message' => 'Invalid API Key provided']]);
    $totale = 0;
    foreach ((array)($_POST['line_items'] ?? []) as $r) $totale += (int)($r['quantity'] ?? 0) * (int)($r['price_data']['unit_amount'] ?? 0);
    $id = 'cs_test_' . bin2hex(random_bytes(10));
    $d = $leggi();
    $d[$id] = ['id' => $id, 'object' => 'checkout.session', 'client_reference_id' => (string)($_POST['client_reference_id'] ?? ''), 'customer_email' => (string)($_POST['customer_email'] ?? ''),
        'success_url' => (string)($_POST['success_url'] ?? ''), 'cancel_url' => (string)($_POST['cancel_url'] ?? ''), 'amount_total' => $totale, 'currency' => 'eur',
        'metadata' => (array)($_POST['metadata'] ?? []), 'line_items' => (array)($_POST['line_items'] ?? []), 'payment_intent' => null, 'payment_status' => 'unpaid', 'evento' => ''];
    $scrivi($d);
    $json(200, $d[$id] + ['url' => $base . '/paga/' . $id]);
}
if ($metodo === 'GET' && $percorso === '/sessioni') $json(200, $leggi());
if (preg_match('~^/paga/(cs_test_[a-f0-9]+)(?:/(si|no))?$~', $percorso, $m)) {
    $d = $leggi();
    $s = $d[$m[1]] ?? null;
    if (!$s) $json(404, ['error' => ['message' => 'No such session']]);
    if ($metodo === 'GET' && empty($m[2])) {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta charset="utf-8"><title>Stripe finto</title><h1>Pagamento di prova</h1><p id="importo">' . number_format($s['amount_total'] / 100, 2, ',', '.') . ' EUR</p><p id="ordine">' . htmlspecialchars($s['client_reference_id']) . '</p>'
            . '<form method="post" action="/paga/' . $s['id'] . '/si"><button id="paga">Paga</button></form><form method="post" action="/paga/' . $s['id'] . '/no"><button id="annulla">Annulla</button></form>';
        exit;
    }
    if ($metodo === 'POST' && ($m[2] ?? '') === 'si') {
        $s['payment_intent'] = 'pi_test_' . bin2hex(random_bytes(10));
        $s['payment_status'] = 'paid';
        $s['evento'] = 'evt_' . bin2hex(random_bytes(8));
        $d[$s['id']] = $s; $scrivi($d);
        $s['risposta_sito'] = $manda($evento('checkout.session.completed', array_diff_key($s, ['line_items' => 1, 'evento' => 1]), $s['evento']));
        $d[$s['id']] = $s; $scrivi($d);
        header('Location: ' . $s['success_url'], true, 303); exit;
    }
    if ($metodo === 'POST' && ($m[2] ?? '') === 'no') { header('Location: ' . $s['cancel_url'], true, 303); exit; }
}
if ($metodo === 'POST' && preg_match('~^/(rimborsa|rimanda)/(cs_test_[a-f0-9]+)$~', $percorso, $m)) {
    $d = $leggi();
    $s = $d[$m[2]] ?? null;
    if (!$s || !$s['payment_intent']) $json(404, ['error' => ['message' => 'nessun pagamento']]);
    if ($m[1] === 'rimborsa') {
        $parziale = !empty($_GET['parziale']);
        [$c, $r] = $manda($evento('charge.refunded', ['id' => 'ch_test_' . bin2hex(random_bytes(6)), 'object' => 'charge', 'payment_intent' => $s['payment_intent'], 'amount' => $s['amount_total'],
            'amount_refunded' => $parziale ? 100 : $s['amount_total'], 'refunded' => !$parziale, 'currency' => 'eur']));
    } else [$c, $r] = $manda($evento('checkout.session.completed', array_diff_key($s, ['line_items' => 1, 'evento' => 1, 'risposta_sito' => 1]), $s['evento']));
    $json(200, ['codice_sito' => $c, 'risposta_sito' => $r]);
}
$json(404, ['error' => ['message' => 'Unrecognized request URL']]);
