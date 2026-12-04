<?php
/**
 * 2.43.0: Hubble (docs-sviluppo/hubble-protocollo.md, manuale tecnico capitolo 58).
 *
 * Lato sito, una sola azione: POST /api/hubble.php?azione=comando, firmata dalla console con il segreto di questo sito
 * (X-Hubble-Sito, X-Hubble-Tempo, X-Hubble-Firma), corpo {"id": 16 esadecimali, "tipo": "aggiorna" | "rapporto" | "pulisci" (2.59.0) | "copia" (2.60.0)}; dalla 2.53.1
 * "forza": true facoltativo per "aggiorna" ("Aggiorna comunque", dentro il corpo firmato).
 * Risposte: 202 {"ok":true} (il lavoro si fa dopo la risposta, se il server lo sa fare, altrimenti al giro quotidiano);
 * 400 corpo o tipo non ammesso; 401 firma o orario; 403 sito sconosciuto o http; 405 non POST; 409 chiamata ripetuta;
 * 410 sito non collegato; 413 corpo oltre 256 KB. Ogni altro tipo di comando: 400. La console non manda mai codice.
 *
 * Le altre azioni (registra, rapporto, scollega) sono della console, cioè di un plumeCMS con l'addon "hubble": qui si passa
 * all'evento "hubble_api" degli addon, e se nessuno risponde la risposta è 404.
 */
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/db.php';

@ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');
$azione = (string)($_GET['azione'] ?? '');
$rispondi = function (int $codice, array $dati): never {
    http_response_code($codice);
    echo json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

if ($azione !== 'comando') {
    // La console: l'addon "hubble" risponde da sé (ed esce) alle azioni sue.
    if (preg_match('/^[a-z]{1,20}$/', $azione) && function_exists('cms_evento')) {
        try { cms_evento('hubble_api', $azione); } catch (Throwable $e) { error_log('api/hubble.php, evento: ' . $e->getMessage()); $rispondi(500, ['ok' => false, 'errore' => 'errore della console']); }
    }
    $rispondi(404, ['ok' => false, 'errore' => 'azione sconosciuta']);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { header('Allow: POST'); $rispondi(405, ['ok' => false, 'errore' => 'solo POST']); }
require_once dirname(__DIR__) . '/includes/sicurezza.php';
require_once dirname(__DIR__) . '/includes/hubble.php';
// Solo https (le prove in locale con CMS_HUBBLE_LOCALE nel config).
if (!sicurezza_https() && !hubble_locali()) $rispondi(403, ['ok' => false, 'errore' => 'solo https']);
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > HUBBLE_MAX_CORPO) $rispondi(413, ['ok' => false, 'errore' => 'corpo troppo grande']);
$corpo = (string)file_get_contents('php://input', false, null, 0, HUBBLE_MAX_CORPO + 1);
if (strlen($corpo) > HUBBLE_MAX_CORPO) $rispondi(413, ['ok' => false, 'errore' => 'corpo troppo grande']);

try {
    [$codice, $errore] = hubble_controlla_arrivo((string)($_SERVER['HTTP_X_HUBBLE_SITO'] ?? ''), (string)($_SERVER['HTTP_X_HUBBLE_TEMPO'] ?? ''),
        (string)($_SERVER['HTTP_X_HUBBLE_FIRMA'] ?? ''), $corpo);
    if ($codice) $rispondi($codice, ['ok' => false, 'errore' => $errore]);
    $j = json_decode($corpo, true);
    if (!is_array($j)) $rispondi(400, ['ok' => false, 'errore' => 'corpo non valido']);
    if (!in_array($j['tipo'] ?? null, HUBBLE_TIPI, true)) $rispondi(400, ['ok' => false, 'errore' => 'tipo di comando non ammesso']);
    if (!is_string($j['id'] ?? null) || !preg_match('/^[0-9a-f]{16}$/D', $j['id'])) $rispondi(400, ['ok' => false, 'errore' => 'id del comando non valido']);
    $c = hubble_cfg();
    // 2.53.1: "forza" solo dentro il corpo firmato (controllato sopra da hubble_controlla_arrivo()), solo true.
    if (hubble_accoda($c, ['id' => $j['id'], 'tipo' => $j['tipo'], 'forza' => ($j['forza'] ?? false) === true], 'console')) hubble_salva($c);
} catch (Throwable $e) {
    error_log('api/hubble.php: ' . $e->getMessage());
    $rispondi(500, ['ok' => false, 'errore' => 'errore del sito']);
}

// 202 subito; il lavoro dopo la risposta, solo se il server sa chiudere prima la connessione (come il giro dalle visite).
// Altrimenti il comando resta in coda per il giro quotidiano, o arriva di nuovo nella risposta al rapporto.
http_response_code(202);
$testo = json_encode(['ok' => true]);
header('Content-Length: ' . strlen($testo));
header('Connection: close');
echo $testo;
require_once dirname(__DIR__) . '/includes/giro.php';
if (giro_finisce_prima()) {
    giro_manda_pagina();
    try { hubble_esegui_attesa(true); } catch (Throwable $e) { error_log('Hubble, comandi: ' . $e->getMessage()); }
}
exit;
