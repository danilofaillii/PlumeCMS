<?php
/**
 * 3.0.0: l'arrivo delle richieste dei widget del gruppo "locali" (Calendario disponibilità, Piantina della sala, Lista
 * d'attesa) e i file .ics e .vcf (Calendario degli eventi, Biglietto da visita). Tutto il lavoro sta in includes/locali-api.php.
 */
require_once dirname(__DIR__) . '/includes/locali-api.php';
wl_api_avvia();
