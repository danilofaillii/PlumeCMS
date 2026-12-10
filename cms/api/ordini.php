<?php
/**
 * 3.7.0: l'API degli ordini del negozio, con le chiavi di Impostazioni > Collegamenti (Authorization: Bearer <chiave>, permesso
 * "Ordini: leggi"). Solo GET: gli ordini pagati da una data, quelli in uno stato, oppure un ordine per numero.
 * Il lavoro sta in addon/vetrina/includes/api-ordini.php (manuale tecnico, capitolo 93). Senza l'addon Vetrina acceso: 404.
 */
require_once dirname(__DIR__) . '/includes/moduli.php';
require_once dirname(__DIR__) . '/includes/integrazioni.php';
$metodo = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($metodo === 'OPTIONS') { header('Allow: GET'); http_response_code(204); exit; }
if (!in_array($metodo, ['GET', 'HEAD'], true)) integrazioni_json(405, ['ok' => false, 'errore' => 'Questo indirizzo accetta solo GET: legge gli ordini, non li cambia.'], ['Allow: GET']);
$k = integrazioni_chiave_verifica('ordini:leggi');
if (!function_exists('cms_modulo') || !cms_modulo('vetrina')) {
    integrazioni_registro_aggiorna((int)$k['registro_id'], 'rifiutato', 'negozio spento', ['codice' => 404]);
    integrazioni_json(404, ['ok' => false, 'errore' => 'Su questo sito il negozio non è acceso: accendi l\'addon Vetrina in Impostazioni > Addon.']);
}
require_once dirname(__DIR__) . '/addon/vetrina/includes/api-ordini.php';
vt_api_ordini($k);
