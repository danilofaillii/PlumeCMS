<?php
/**
 * 3.5.0: le richieste dei widget Cerca negli articoli e Pulsanti delle categorie (solo GET, risposta JSON).
 * Tutto il lavoro sta in includes/cerca-articoli.php (wq_api).
 */
require_once dirname(__DIR__) . '/includes/sito-seo.php';
require_once dirname(__DIR__) . '/includes/moduli.php';
require_once dirname(__DIR__) . '/includes/cerca-articoli.php';
wq_api();
