<?php
/**
 * CRM: le pagine che dalla 2.51.0 hanno cambiato posto. Il vecchio indirizzo porta a quello nuovo, con 302 senza memoria (un
 * 301 il browser lo ricorda per sempre).
 * - p=compiti: la pagina si chiama Attività (p=attivita), con la stessa query (segnalibri, email del mattino e promemoria
 *   mandati prima, link nei file .ics già scaricati). Un POST da una pagina aperta prima dell'aggiornamento va avanti con un
 *   307, che tiene il metodo e i dati (il token del modulo vale lo stesso).
 * - p=importa (solo amministratore): l'importazione è quella della newsletter, con le colonne del CRM.
 */
$p = is_string($_GET['p'] ?? null) ? $_GET['p'] : '';
header('Cache-Control: no-store');
if ($p === 'importa') {
    header('Location: ' . (function_exists('is_admin') && is_admin() ? 'newsletter-importa.php' : 'addon-pagina.php?a=crm&p=oggi'), true, 302);
    exit;
}
$q = $_GET;
unset($q['a'], $q['p']);
header('Location: addon-pagina.php?a=crm&p=attivita' . ($q ? '&' . http_build_query($q) : ''), true, ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? 307 : 302);
exit;
