<?php
/**
 * 3.13.0: l'API degli spazi dei professionisti (addon Spazi dei professionisti), con le chiavi di Impostazioni > Collegamenti e
 * il permesso "Spazi: scrivi". Tutto il lavoro sta in addon/spazi/includes/api.php; con l'addon spento la risposta lo dice.
 *   POST /api/spazi.php                 crea o aggiorna uno spazio: {"proprietario": {chiave, tipo, nome, email, attivo}}
 *   POST /api/spazi.php?accesso=1       il link per entrare: {"proprietario": "chiave", "vai": "...", "destinatari": [...]}
 *   GET  /api/spazi.php?controllo=1     la chiave e l'addon funzionano: {"ok": true, "versione": "..."}
 */
require_once dirname(__DIR__) . '/includes/moduli.php';
require_once dirname(__DIR__) . '/includes/integrazioni.php';
if (!function_exists('cms_modulo') || !cms_modulo('spazi') || !is_file(dirname(__DIR__) . '/addon/spazi/includes/api.php')) {
    integrazioni_json(409, ['ok' => false, 'errore' => 'Gli spazi dei professionisti sono spenti in questo sito: l\'amministratore li accende in Impostazioni > Addon (Spazi dei professionisti).']);
}
require_once dirname(__DIR__) . '/addon/spazi/includes/spazi.php';
require_once dirname(__DIR__) . '/addon/spazi/includes/api.php';
spazi_api();
