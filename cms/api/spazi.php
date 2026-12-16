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
    // Con l'addon spento il permesso non esiste: prima si guarda che la chiave sia una chiave vera del sito (401 come le altre API),
    // poi si dice che gli spazi sono spenti.
    $token = integrazioni_bearer();
    $vera = false;
    if ($token !== '') {
        try {
            $st = db()->prepare('SELECT revocato FROM ' . tbl('integrazioni_chiavi') . ' WHERE hash = ?');
            $st->execute([integrazioni_hash($token)]);
            $r = $st->fetch();
            $vera = $r && $r['revocato'] === null;
        } catch (Throwable $e) { $vera = false; }
    }
    if (!$vera) integrazioni_json(401, ['ok' => false, 'errore' => 'Manca la chiave API, o non è giusta: mandala nell\'intestazione "Authorization: Bearer <chiave>". La crei nel pannello, in Impostazioni > Collegamenti.'], ['WWW-Authenticate: Bearer realm="plumecms"']);
    integrazioni_json(409, ['ok' => false, 'errore' => 'Gli spazi dei professionisti sono spenti in questo sito: l\'amministratore li accende in Impostazioni > Addon (Spazi dei professionisti).']);
}
require_once dirname(__DIR__) . '/addon/spazi/includes/spazi.php';
require_once dirname(__DIR__) . '/addon/spazi/includes/api.php';
spazi_api();
