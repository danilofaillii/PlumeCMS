<?php
/**
 * 3.6.0: l'API pubblica dei contatti, con le chiavi di Impostazioni > Collegamenti (Authorization: Bearer <chiave>).
 * POST crea o aggiorna un contatto per email (permesso contatti:scrivi), GET ?email= lo legge (contatti:leggi).
 * Tutto il lavoro sta in includes/integrazioni-api.php.
 */
require_once dirname(__DIR__) . '/includes/integrazioni-api.php';
integrazioni_api_contatti();
