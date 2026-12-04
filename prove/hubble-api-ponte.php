<?php
/**
 * Solo per le prove della console Hubble (2.43.0, mai nel prodotto): fa le veci di api/hubble.php del nucleo, che scrive il lato
 * sito, finché i due rami non sono uniti. prove/prova-hubble-console.js lo copia in <sito console>/api/hubble.php solo se quel
 * file non c'è. Fa esattamente quello che il file del nucleo deve fare per la console (manuale tecnico, capitolo 59):
 *     se l'addon hubble è acceso e l'azione è 'registra', 'rapporto' o 'scollega' -> hubble_console_api($azione)
 */
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/cms.php';
$azione = is_string($_GET['azione'] ?? null) ? $_GET['azione'] : '';
if (in_array($azione, ['registra', 'rapporto', 'scollega'], true) && cms_modulo('hubble')) {
    require_once cms_modulo_dir('hubble') . '/includes/api.php';
    hubble_console_api($azione);
}
http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo '{"ok":false,"errore":"azione non disponibile"}';
