<?php
/**
 * Addon licenze-vendita (2.68.0): il collegamento con SumUp (pagamenti online e carta salvata per i rinnovi).
 *
 * Costruito sulla struttura documentata dell'API di SumUp (la rete delle prove non raggiunge developer.sumup.com: cosa verificare
 * con il conto vero è nel manuale tecnico, capitolo 70.9):
 *   POST /v0.1/customers                       {customer_id, personal_details}            il cliente (per salvare la carta)
 *   POST /v0.1/checkouts                       {checkout_reference, amount, currency, merchant_code, description, customer_id,
 *                                               purpose: "SETUP_RECURRING_PAYMENT" (primo acquisto e cambio carta), redirect_url}
 *   GET  /v0.1/checkouts/{id}                  stato (PAID, FAILED, PENDING), transactions[], payment_instrument {token}
 *   PUT  /v0.1/checkouts/{id}                  {payment_type: "card", token, customer_id}  l'addebito con la carta salvata
 *   GET  /v0.1/customers/{id}/payment-instruments  le carte salvate (token, card.last_4_digits)
 * Il modulo della carta è il widget di SumUp (https://gateway.sumup.com/gateway/ecom/card/v2/sdk.js, SumUpCard.mount), che fa da
 * sé il 3D Secure: il sito non vede mai i numeri della carta.
 * Autenticazione: Authorization: Bearer <chiave API>. Chiave e merchant code nelle impostazioni dell'addon, la chiave cifrata.
 * CMS_SUMUP_URL nel config.local.php cambia l'indirizzo base (API e widget) per le prove con prove/sumup-finto.php.
 * L'esito di un pagamento si legge SEMPRE dall'API sul server: quello che dice il browser non conta.
 */

function lv_sumup_base(): string {
    return defined('CMS_SUMUP_URL') ? rtrim((string)CMS_SUMUP_URL, '/') : 'https://api.sumup.com';
}

/** Lo script del widget della carta. */
function lv_sumup_widget(): string {
    return defined('CMS_SUMUP_URL') ? rtrim((string)CMS_SUMUP_URL, '/') . '/gateway/ecom/card/v2/sdk.js' : 'https://gateway.sumup.com/gateway/ecom/card/v2/sdk.js';
}

/** Le origini da aprire nella CSP della pagina di pagamento (solo quella). */
function lv_sumup_origini(): array {
    if (defined('CMS_SUMUP_URL')) {
        $p = parse_url((string)CMS_SUMUP_URL);
        $o = ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '') . (isset($p['port']) ? ':' . $p['port'] : '');
        return ['script-src' => [$o], 'connect-src' => [$o], 'frame-src' => [$o]];
    }
    return ['script-src' => ['https://gateway.sumup.com'], 'connect-src' => ['https://gateway.sumup.com', 'https://api.sumup.com'], 'frame-src' => ['https://gateway.sumup.com']];
}

/** ['chiave' => in chiaro, 'merchant' => codice] dalle impostazioni. */
function lv_sumup_cfg(): array {
    $j = json_decode((string)get_setting('lv_sumup', ''), true);
    $j = is_array($j) ? $j : [];
    return ['chiave' => isset($j['chiave']) && $j['chiave'] !== '' ? lv_decifra((string)$j['chiave']) : '', 'merchant' => (string)($j['merchant'] ?? '')];
}

function lv_sumup_pronto(): bool {
    $c = lv_sumup_cfg();
    return $c['chiave'] !== '' && $c['merchant'] !== '';
}

/** Una chiamata all'API. Ritorna [codice HTTP, JSON]; RuntimeException se la rete non va. */
function lv_sumup_req(string $metodo, string $percorso, ?array $corpo = null): array {
    $c = lv_sumup_cfg();
    if ($c['chiave'] === '') throw new RuntimeException('SumUp non è collegato: manca la chiave API nelle impostazioni delle licenze.');
    $url = lv_sumup_base() . $percorso;
    $schema = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    if ($schema !== 'https' && !($schema === 'http' && defined('CMS_SUMUP_URL') && preg_match('~^http://127\.0\.0\.1:\d+~', (string)CMS_SUMUP_URL))) throw new RuntimeException('Indirizzo di SumUp non ammesso (serve https).');
    if (!function_exists('curl_init')) throw new RuntimeException('Sul server manca l\'estensione curl, che serve per parlare con SumUp.');
    $ch = curl_init($url);
    $h = ['Authorization: Bearer ' . $c['chiave'], 'Accept: application/json', 'User-Agent: plumeCMS-licenze'];
    $op = [CURLOPT_CUSTOMREQUEST => $metodo, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 25,
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_PROXY => '', CURLOPT_MAXFILESIZE => 1048576];
    if ($corpo !== null) { $op[CURLOPT_POSTFIELDS] = json_encode($corpo, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); $h[] = 'Content-Type: application/json'; }
    $op[CURLOPT_HTTPHEADER] = $h;
    curl_setopt_array($ch, $op);
    $testo = (string)curl_exec($ch);
    $errno = curl_errno($ch);
    $err = curl_error($ch);
    $codice = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($errno) throw new RuntimeException('SumUp non risponde (' . $err . ').');
    $j = json_decode($testo, true);
    return [$codice, is_array($j) ? $j : []];
}

/** Il messaggio d'errore di SumUp in una risposta, corto. */
function lv_sumup_errore(array $j, int $codice): string {
    $m = $j['message'] ?? $j['error_message'] ?? ($j[0]['message'] ?? '') ?? '';
    return 'SumUp ha risposto ' . $codice . ($m !== '' ? ' (' . mb_substr((string)$m, 0, 150) . ')' : '');
}

/** Crea il cliente su SumUp (se c'è già, va bene lo stesso). */
function lv_sumup_cliente(string $id, array $dati): void {
    [$c, $j] = lv_sumup_req('POST', '/v0.1/customers', ['customer_id' => $id, 'personal_details' => array_filter([
        'first_name' => mb_substr((string)($dati['ragione'] ?? ''), 0, 100), 'email' => (string)($dati['email'] ?? ''),
    ])]);
    if ($c >= 200 && $c < 300) return;
    if ($c === 409) return; // già esiste
    throw new RuntimeException(lv_sumup_errore($j, $c));
}

/** Crea un checkout. $scopo: '' (addebito) o 'SETUP_RECURRING_PAYMENT' (salva la carta). Ritorna il JSON del checkout (con id). */
function lv_sumup_checkout(string $ref, int $cent, string $descrizione, string $cliente, string $scopo, string $ritorno = ''): array {
    $cfg = lv_sumup_cfg();
    $b = ['checkout_reference' => mb_substr($ref, 0, 90), 'amount' => round($cent / 100, 2), 'currency' => 'EUR', 'merchant_code' => $cfg['merchant'],
        'description' => mb_substr($descrizione, 0, 250), 'customer_id' => $cliente];
    if ($scopo !== '') $b['purpose'] = $scopo;
    if ($ritorno !== '') $b['redirect_url'] = $ritorno;
    [$c, $j] = lv_sumup_req('POST', '/v0.1/checkouts', $b);
    if ($c < 200 || $c >= 300 || !is_string($j['id'] ?? null) || $j['id'] === '') throw new RuntimeException(lv_sumup_errore($j, $c));
    return $j;
}

function lv_sumup_leggi(string $id): array {
    if (!preg_match('/^[A-Za-z0-9-]{1,64}$/', $id)) throw new RuntimeException('Checkout non valido.');
    [$c, $j] = lv_sumup_req('GET', '/v0.1/checkouts/' . rawurlencode($id));
    if ($c !== 200) throw new RuntimeException(lv_sumup_errore($j, $c));
    return $j;
}

/** Paga un checkout con la carta salvata (token). Ritorna il checkout dopo il tentativo. */
function lv_sumup_paga_token(string $id, string $token, string $cliente): array {
    [$c, $j] = lv_sumup_req('PUT', '/v0.1/checkouts/' . rawurlencode($id), ['payment_type' => 'card', 'token' => $token, 'customer_id' => $cliente]);
    if (($c < 200 || $c >= 300) && !isset($j['status'])) return ['status' => 'FAILED', 'message' => lv_sumup_errore($j, $c)];
    return $j;
}

/** Le carte salvate del cliente. */
function lv_sumup_strumenti(string $cliente): array {
    [$c, $j] = lv_sumup_req('GET', '/v0.1/customers/' . rawurlencode($cliente) . '/payment-instruments');
    return $c === 200 && array_is_list($j) ? $j : [];
}

/**
 * L'esito di un checkout letto dall'API: ['pagato' => una transazione riuscita dell'importo atteso, 'token', 'carta' (tipo e ultime
 * quattro cifre), 'transazione', 'motivo'].
 */
function lv_sumup_esito(array $co, int $atteso): array {
    $r = ['pagato' => false, 'token' => '', 'carta' => '', 'transazione' => '', 'motivo' => ''];
    $tr = null;
    foreach ((array)($co['transactions'] ?? []) as $t) {
        if (!is_array($t)) continue;
        if (strtoupper((string)($t['status'] ?? '')) === 'SUCCESSFUL' && (int)round(((float)($t['amount'] ?? 0)) * 100) === $atteso) { $tr = $t; break; }
    }
    if ($atteso > 0 && strtoupper((string)($co['status'] ?? '')) === 'PAID' && $tr) { $r['pagato'] = true; $r['transazione'] = (string)($tr['id'] ?? $tr['transaction_code'] ?? ''); }
    $pi = $co['payment_instrument'] ?? null;
    if (is_array($pi) && is_string($pi['token'] ?? null)) $r['token'] = $pi['token'];
    $card = is_array($pi['card'] ?? null) ? $pi['card'] : (is_array($co['card'] ?? null) ? $co['card'] : []);
    if ($card) $r['carta'] = trim(mb_substr((string)($card['type'] ?? 'carta'), 0, 20) . ' **** ' . mb_substr((string)($card['last_4_digits'] ?? ''), 0, 4));
    if (!$r['pagato']) $r['motivo'] = strtoupper((string)($co['status'] ?? '')) === 'FAILED' ? 'pagamento rifiutato' : (string)($co['message'] ?? '');
    return $r;
}
