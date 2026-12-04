<?php
/**
 * Le pagine del pannello degli addon accesi (2.0.0): addon-pagina.php?a=<addon>&p=<pagina>.
 * La pagina è quella dichiarata nel manifesto dell'addon, chiave 'pannello'. Solo amministratore; dalla 2.49.0 anche un ruolo
 * di un addon (Commerciale del CRM) per le pagine che il manifesto gli dà (chiave 'pannello_ruoli', auth_puo()).
 * Un addon spento, o una pagina che non c'è, danno 404.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_login();
$a = (string)($_GET['a'] ?? '');
if (!is_admin() && !auth_puo('addon-pagina.php', '', $_GET)) { http_response_code(404); exit('Pagina dell\'addon non trovata (l\'addon è spento?).'); }
$p = (string)($_GET['p'] ?? '');
$m = preg_match('/^[a-z][a-z0-9_-]{0,40}$/', $a) && preg_match('/^[a-z][a-z0-9_-]{0,40}$/', $p) ? cms_modulo($a) : null;
if (!$m || empty($m['addon']) || empty($m['pannello'][$p])) { http_response_code(404); exit('Pagina dell\'addon non trovata (l\'addon è spento?).'); }
cms_pagina_modulo($a, $p);
