<?php
/**
 * Addon licenze-vendita (2.68.0): la risposta del sito ufficiale ai siti plumeCMS (api/licenze.php del nucleo, evento licenze_api).
 *
 * Azione "stato", POST JSON (al massimo 8 KB): {installazione_id, dominio, versione, licenza_id, licenza_codice_modificato}.
 * Risposta: {ok, stato, licenza}. stato: nessuna | attiva | tolleranza | scaduta | sospesa | revocata | spostata.
 *   - licenza per il dominio: la licenza firmata più recente (il sito tiene solo quelle più nuove della sua) e, sulla riga del
 *     registro, ultimo contatto, versione, installazione e "codice modificato";
 *   - il dominio era di una licenza spostata altrove: la revoca firmata per il dominio vecchio (blocchi vuoti), così il sito vecchio
 *     smette di usare i blocchi anche se la sua licenza non è ancora scaduta;
 *   - altrimenti nessuna (licenza null).
 * Nessun dato di fatturazione esce di qui. Al massimo 60 richieste all'ora per indirizzo IP (impronta, mai l'IP).
 *
 * 2.71.0, azione "hubble" (la console Hubble, giro quotidiano e "Controlla adesso" del portale del tecnico), POST JSON fino a 8 KB:
 *   {console, account, installazione_id} -> {ok, stato, licenza: "PLUMELIC1..." | ""}.
 *   console deve essere l'host della console Hubble (hubble.plumecms.it; nelle prove CMS_LV_CONSOLE_PROVA): un'altra console riceve
 *   400 e niente licenza (Hubble è solo di plumeCMS). account è l'email del tecnico (minuscola). stato: nessuna | attiva | prova |
 *   omaggio | tolleranza | scaduta | sospesa | revocata. Stesso limite di richieste di "stato". Ultimo contatto e installazione
 *   si scrivono nel registro (un cambio di installazione va nella storia, non blocca).
 */
require_once __DIR__ . '/lv.php';

function lv_api(string $azione): never {
    if ($azione === 'hubble') lv_api_hubble();
    if ($azione !== 'stato') { http_response_code(404); echo json_encode(['ok' => false, 'errore' => 'azione sconosciuta']); exit; }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); header('Allow: POST'); echo json_encode(['ok' => false, 'errore' => 'serve POST']); exit; }
    $lim = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($lim > 8192) { http_response_code(413); echo json_encode(['ok' => false, 'errore' => 'richiesta troppo grande']); exit; }
    $j = json_decode((string)file_get_contents('php://input', false, null, 0, 8192), true);
    if (!is_array($j)) { http_response_code(400); echo json_encode(['ok' => false, 'errore' => 'richiesta non valida']); exit; }
    lv_schema();
    if (!lv_api_limite()) { http_response_code(429); header('Retry-After: 3600'); echo json_encode(['ok' => false, 'errore' => 'troppe richieste: riprova fra un\'ora']); exit; }
    $dom = lv_dominio(is_string($j['dominio'] ?? null) ? $j['dominio'] : '');
    $inst = is_string($j['installazione_id'] ?? null) && preg_match('/^[0-9a-f]{32}$/D', $j['installazione_id']) ? $j['installazione_id'] : null;
    $ver = is_string($j['versione'] ?? null) && preg_match('/^\d{1,3}\.\d{1,3}\.\d{1,3}$/', $j['versione']) ? $j['versione'] : '';
    $mod = !empty($j['licenza_codice_modificato']) ? 1 : 0;
    if ($dom === '') { http_response_code(400); echo json_encode(['ok' => false, 'errore' => 'dominio non valido']); exit; }
    $l = lv_licenza_dominio($dom);
    if (!$l) {
        $s = db()->prepare('SELECT * FROM ' . tbl('lv_licenze') . ' WHERE dominio_vecchio = ? ORDER BY id DESC LIMIT 1');
        $s->execute([$dom]);
        $v = $s->fetch();
        if ($v && (string)$v['licenza_vecchia'] !== '') { echo json_encode(['ok' => true, 'stato' => 'spostata', 'licenza' => (string)$v['licenza_vecchia']], JSON_UNESCAPED_SLASHES); exit; }
        echo json_encode(['ok' => true, 'stato' => 'nessuna', 'licenza' => null]);
        exit;
    }
    // Il registro: ultimo contatto, versione, installazione, codice modificato (con una voce nella storia quando cambia).
    if ($mod !== (int)$l['codice_modificato']) lv_storia((int)$l['id'], $mod ? 'Il sito dice che il codice delle licenze è stato modificato.' : 'Il codice delle licenze del sito è tornato quello originale.');
    if ($inst !== null && (string)$l['installazione_id'] !== '' && (string)$l['installazione_id'] !== $inst) lv_storia((int)$l['id'], 'Il sito si presenta con un\'altra installazione (reinstallato o copiato).');
    db()->prepare('UPDATE ' . tbl('lv_licenze') . ' SET ultimo_contatto = NOW(), versione = ?, codice_modificato = ?, installazione_id = COALESCE(?, installazione_id) WHERE id = ?')
        ->execute([$ver, $mod, $inst, (int)$l['id']]);
    $l = lv_licenza((int)$l['id']);
    $testo = (string)$l['licenza'];
    if ($testo === '') { try { $testo = lv_emetti((int)$l['id'], 'chiesta dal sito'); } catch (Throwable $e) { $testo = ''; } }
    $st = lv_stato($l);
    $stato = in_array($st[0], ['scadenza', 'modificato'], true) ? 'attiva' : $st[0];
    echo json_encode(['ok' => true, 'stato' => $stato, 'licenza' => $testo !== '' ? $testo : null], JSON_UNESCAPED_SLASHES);
    exit;
}

/** 60 richieste all'ora per impronta dell'IP (impostazione con le finestre, ripulita da sola). */
function lv_api_limite(): bool {
    if (!function_exists('moduli_segreto')) require_once cms_radice() . '/includes/moduli.php';
    $ip = function_exists('sicurezza_ip') ? sicurezza_ip() : (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $k = substr(hash_hmac('sha256', 'lv-api|' . $ip, moduli_segreto()), 0, 12);
    $ora = (int)floor(time() / 3600);
    $n = db()->prepare('SELECT GET_LOCK(?, 3)');
    $nome = 'lv_api_' . substr(hash('sha256', DB_NAME . '|' . DB_PREFIX), 0, 20);
    $n->execute([$nome]);
    try {
        $c = json_decode((string)get_setting('lv_api_conta', ''), true);
        $c = is_array($c) && (int)($c['ora'] ?? 0) === $ora ? $c : ['ora' => $ora, 'n' => []];
        $c['n'][$k] = (int)($c['n'][$k] ?? 0) + 1;
        if (count($c['n']) > 5000) $c['n'] = array_slice($c['n'], -5000, null, true);
        save_setting('lv_api_conta', json_encode($c));
        return $c['n'][$k] <= (defined('CMS_LV_API_LIMITE') ? max(1, (int)CMS_LV_API_LIMITE) : 60); // la costante solo per le prove
    } finally {
        db()->prepare('SELECT RELEASE_LOCK(?)')->execute([$nome]);
    }
}

/** 2.71.0: l'azione "hubble" (vedi in cima). */
function lv_api_hubble(): never {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); header('Allow: POST'); echo json_encode(['ok' => false, 'errore' => 'serve POST']); exit; }
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 8192) { http_response_code(413); echo json_encode(['ok' => false, 'errore' => 'richiesta troppo grande']); exit; }
    $j = json_decode((string)file_get_contents('php://input', false, null, 0, 8192), true);
    if (!is_array($j)) { http_response_code(400); echo json_encode(['ok' => false, 'errore' => 'richiesta non valida']); exit; }
    lv_schema();
    if (!lv_api_limite()) { http_response_code(429); header('Retry-After: 3600'); echo json_encode(['ok' => false, 'errore' => 'troppe richieste: riprova fra un\'ora']); exit; }
    $console = lv_console(is_string($j['console'] ?? null) ? $j['console'] : '');
    $account = lv_account(is_string($j['account'] ?? null) ? $j['account'] : '');
    $inst = is_string($j['installazione_id'] ?? null) && preg_match('/^[0-9a-f]{32}$/D', $j['installazione_id']) ? $j['installazione_id'] : null;
    if ($console === '') { http_response_code(400); echo json_encode(['ok' => false, 'errore' => 'console non ammessa']); exit; }
    if ($account === '') { http_response_code(400); echo json_encode(['ok' => false, 'errore' => 'account non valido']); exit; }
    $l = lv_licenza_dominio(lv_chiave_hubble($account, $console));
    if (!$l || ($l['tipo'] ?? '') !== 'hubble') { echo json_encode(['ok' => true, 'stato' => 'nessuna', 'licenza' => '']); exit; }
    if ($inst !== null && (string)$l['installazione_id'] !== '' && (string)$l['installazione_id'] !== $inst) lv_storia((int)$l['id'], 'La console si presenta con un\'altra installazione (reinstallata o copiata).');
    db()->prepare('UPDATE ' . tbl('lv_licenze') . ' SET ultimo_contatto = NOW(), installazione_id = COALESCE(?, installazione_id) WHERE id = ?')->execute([$inst, (int)$l['id']]);
    $l = lv_licenza((int)$l['id']);
    $testo = (string)$l['licenza'];
    if ($testo === '') { try { $testo = lv_emetti((int)$l['id'], 'chiesta dalla console'); } catch (Throwable $e) { $testo = ''; } }
    $st = lv_stato($l)[0];
    $stato = in_array($st, ['scadenza', 'modificato'], true) ? 'attiva' : $st;
    echo json_encode(['ok' => true, 'stato' => $stato, 'licenza' => $testo], JSON_UNESCAPED_SLASHES);
    exit;
}
