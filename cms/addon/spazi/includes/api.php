<?php
/**
 * Addon Spazi dei professionisti (3.13.0): l'API, chiamata da api/spazi.php. Contratto completo in
 * docs-sviluppo/3.13.0/contratto-api.md e nel manuale tecnico, capitolo 101.
 */
require_once dirname(__DIR__, 3) . '/includes/newsletter.php';

const SPAZI_API_CORPO_MAX = 32768;

function spazi_api_no(array $k, int $codice, string $msg, string $motivo, array $dati = []): never {
    integrazioni_registro_aggiorna((int)$k['registro_id'], $codice >= 500 ? 'errore' : 'rifiutato', $motivo, $dati + ['codice' => $codice]);
    integrazioni_json($codice, ['ok' => false, 'errore' => $msg]);
}

/** Il corpo JSON (un oggetto) o la risposta d'errore. */
function spazi_api_corpo(array $k): array {
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > SPAZI_API_CORPO_MAX) spazi_api_no($k, 413, 'I dati sono troppo grandi: al massimo 32 KB per chiamata.', 'corpo troppo grande');
    $corpo = (string)file_get_contents('php://input', false, null, 0, SPAZI_API_CORPO_MAX + 1);
    if (strlen($corpo) > SPAZI_API_CORPO_MAX) spazi_api_no($k, 413, 'I dati sono troppo grandi: al massimo 32 KB per chiamata.', 'corpo troppo grande');
    $d = json_decode($corpo, true, 6);
    if (!is_array($d) || (array_is_list($d) && $d !== [])) spazi_api_no($k, 400, 'I dati non sono un JSON valido: manda un oggetto, per esempio {"proprietario": {"chiave": "studio-faro", "nome": "Studio Faro"}}, con l\'intestazione Content-Type: application/json.', 'JSON non valido');
    return $d;
}

function spazi_api(): never {
    $metodo = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($metodo === 'OPTIONS') { header('Allow: GET, POST'); http_response_code(204); exit; }
    if (!in_array($metodo, ['GET', 'HEAD', 'POST'], true)) integrazioni_json(405, ['ok' => false, 'errore' => 'Questo indirizzo accetta solo POST (per creare uno spazio o aprire il suo accesso) e GET con ?controllo=1.'], ['Allow: GET, POST']);
    $k = integrazioni_chiave_verifica('spazi:scrivi');
    try { spazi_schema(); nl_prop_schema(); } catch (Throwable $e) {
        error_log('spazi: api: ' . $e->getMessage());
        spazi_api_no($k, 503, 'Il sito non riesce a leggere gli spazi in questo momento: riprova fra qualche minuto.', 'tabelle non pronte');
    }
    if ($metodo !== 'POST') {
        if (($_GET['controllo'] ?? '') !== '1') spazi_api_no($k, 400, 'Con GET si chiama solo /api/spazi.php?controllo=1, per sapere se la chiave e gli spazi funzionano.', 'GET senza controllo');
        integrazioni_registro_aggiorna((int)$k['registro_id'], 'ok', 'controllo', ['codice' => 200]);
        integrazioni_json(200, ['ok' => true, 'versione' => trim((string)@file_get_contents(dirname(__DIR__, 3) . '/VERSIONE'))]);
    }
    $d = spazi_api_corpo($k);
    if (($_GET['accesso'] ?? '') === '1') {
        $ch = $d['proprietario'] ?? null;
        if (!is_string($ch) || !preg_match('/^[a-z0-9._-]{1,60}$/', $ch)) spazi_api_no($k, 422, 'Il campo "proprietario" è la chiave dello spazio (per esempio "studio-faro"): da 1 a 60 caratteri fra lettere minuscole, numeri, punto, trattino e trattino basso.', 'proprietario non valido');
        $s = spazio_da_chiave($ch);
        if (!$s) spazi_api_no($k, 404, 'Lo spazio «' . $ch . '» non esiste: crealo prima con POST /api/spazi.php.', 'spazio sconosciuto');
        if (!(int)$s['attivo']) spazi_api_no($k, 409, 'Lo spazio «' . $ch . '» è chiuso: si riapre con POST /api/spazi.php e "attivo": true, o dal pannello del sito.', 'spazio chiuso');
        $vai = $d['vai'] ?? '';
        if (!is_string($vai) || !in_array($vai, SPAZI_VAI, true)) spazi_api_no($k, 422, 'Il campo "vai" può essere "nuova-email", "modelli", "periodiche" o "statistiche" (o mancare: si apre la pagina iniziale dello spazio).', 'vai non valido');
        $dest = $d['destinatari'] ?? [];
        if (!is_array($dest) || !array_is_list($dest)) spazi_api_no($k, 422, 'Il campo "destinatari" è un elenco di email, per esempio ["anna@esempio.it"].', 'destinatari non validi');
        if (count($dest) > SPAZI_DESTINATARI_MAX) spazi_api_no($k, 422, 'Al massimo ' . SPAZI_DESTINATARI_MAX . ' destinatari per link: per scrivere a tutti si sceglie "Tutti" o un tag nello spazio.', 'troppi destinatari');
        $a = spazi_accesso_crea($s, $vai, $dest);
        integrazioni_registro_aggiorna((int)$k['registro_id'], 'ok', 'accesso aperto', ['spazio' => $ch, 'vai' => $vai, 'destinatari' => count($dest) - count($a['scartati']), 'codice' => 200]);
        $out = ['ok' => true, 'url' => $a['url'], 'scade_tra_secondi' => SPAZI_ACCESSO_DURATA];
        if ($a['scartati']) $out['scartati'] = $a['scartati'];
        integrazioni_json(200, $out);
    }
    $p = $d['proprietario'] ?? null;
    if (!is_array($p) || array_is_list($p)) spazi_api_no($k, 422, 'Manda lo spazio nel campo "proprietario": {"chiave": "studio-faro", "tipo": "commercialista", "nome": "Studio Faro", "email": "info@esempio.it", "attivo": true}.', 'proprietario mancante');
    $r = spazio_salva($p);
    if (is_string($r)) spazi_api_no($k, 422, $r, 'spazio non valido');
    [$s, $creato] = $r;
    integrazioni_registro_aggiorna((int)$k['registro_id'], 'ok', $creato ? 'spazio creato' : 'spazio aggiornato', ['spazio' => $s['chiave'], 'attivo' => (int)$s['attivo'], 'codice' => $creato ? 201 : 200]);
    integrazioni_json($creato ? 201 : 200, ['ok' => true, 'spazio_id' => (string)$s['chiave'], 'creato' => $creato, 'attivo' => (bool)$s['attivo']]);
}
