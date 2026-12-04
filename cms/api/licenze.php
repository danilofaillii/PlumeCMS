<?php
/**
 * 2.68.0: le licenze (manuale tecnico, capitolo 70). Questo indirizzo risponde solo sul sito ufficiale di plumeCMS, dove l'addon
 * licenze-vendita ascolta l'evento "licenze_api" e risponde da sé (ed esce). Su ogni altro sito: 404.
 *
 * Azione "stato" (POST JSON dai siti, giro quotidiano e "Controlla adesso" di Impostazioni > Licenze, includes/licenze.php):
 *   {installazione_id, dominio, versione, licenza_id, licenza_codice_modificato} -> {ok, stato, licenza (testo firmato o null)}.
 */
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/db.php';

@ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');
$azione = (string)($_GET['azione'] ?? '');
if (preg_match('/^[a-z]{1,20}$/', $azione) && function_exists('cms_evento')) {
    try { cms_evento('licenze_api', $azione); }
    catch (Throwable $e) { error_log('api/licenze.php: ' . $e->getMessage()); http_response_code(500); echo json_encode(['ok' => false, 'errore' => 'errore del sito ufficiale']); exit; }
}
http_response_code(404);
echo json_encode(['ok' => false, 'errore' => 'azione sconosciuta']);
