<?php
/**
 * 3.4.0 (richiesta di Danilo, 8 dicembre 2026): i manuali di plumeCMS in PDF, scaricati dal sito ufficiale. Li usano il pulsante
 * Manuali della barra in alto del pannello (includes/admin-header.php) e la pagina Informazioni: un elenco solo, così restano uguali.
 * L'indirizzo del sito ufficiale non si scrive qui: è VERSIONE_SITO_UFFICIALE (includes/versione-nuova.php, via versione_sito() quando
 * è già caricato) o, nelle pagine che non caricano il motore degli aggiornamenti, FIRMA_URL (includes/firma.php), che lo ripete.
 */

/** I sei manuali: [serie del Download => [titolo, di cosa parla]]. */
function pannello_manuali(): array {
    return [
        'manuale-generale' => ['Manuale generale', 'le funzionalità generali'],
        'manuale-widget' => ['Widget', 'l\'editor e i widget'],
        'manuale-marketing' => ['Marketing', 'newsletter, marketing e addon'],
        'manuale-crm' => ['CRM', 'il CRM'],
        'manuale-sicurezza' => ['Sicurezza', 'sicurezza, aggiornamenti e Hubble'],
        'manuale-temi' => ['Manuale dei temi', 'per chi costruisce un tema'],
    ];
}

/** L'indirizzo del sito ufficiale, senza barra finale. */
function pannello_manuali_sito(): string {
    if (function_exists('versione_sito')) return versione_sito();
    if (defined('CMS_AGGIORNAMENTI_URL')) return rtrim(trim((string)CMS_AGGIORNAMENTI_URL), '/');
    if (defined('VERSIONE_SITO_UFFICIALE')) return rtrim((string)constant('VERSIONE_SITO_UFFICIALE'), '/');
    require_once dirname(__DIR__, 2) . '/includes/firma.php';
    return rtrim(FIRMA_URL, '/');
}

/** L'indirizzo di scaricamento di un manuale: <sito ufficiale>/scarica/<serie>/ (la serie segue sempre l'ultima versione). */
function pannello_manuale_url(string $serie): string {
    return pannello_manuali_sito() . '/scarica/' . rawurlencode($serie) . '/';
}
