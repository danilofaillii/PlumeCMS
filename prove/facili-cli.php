<?php
/**
 * 2.72.0, per le prove (mai nel prodotto): le cose facili che mancano di un CMS installato (includes/avvisi-facili.php).
 * uso: php prove/facili-cli.php <cartella CMS> stato [https]     JSON {aperti:[chiavi], chiusi:[chiavi]}; con https calcola come
 *                                                                se sito_url fosse in https (e poi lo rimette com'era)
 *      php prove/facili-cli.php <cartella CMS> org <campo> <valore>   scrive un campo dell'Organizzazione di SEO e AEO
 *      php prove/facili-cli.php <cartella CMS> hsts 0|1               spegne o accende Strict-Transport-Security
 */
[$dir, $azione] = array_pad(array_slice($argv, 1, 2), 2, '');
if ($dir === '' || !in_array($azione, ['stato', 'org', 'hsts'], true)) { fwrite(STDERR, "uso: facili-cli.php <cartella CMS> stato|org|hsts ...\n"); exit(2); }
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
require_once $dir . '/includes/functions.php';
require_once $dir . '/includes/seo.php';
require_once $dir . '/includes/sicurezza.php';
require_once $dir . '/includes/avvisi-facili.php';
if ($azione === 'stato') {
    if (($argv[3] ?? '') === 'https') {
        // l'indirizzo del sito si legge una volta sola (config.php): il calcolo va in un altro processo
        $prima = (string)get_setting('sito_url', '');
        save_setting('sito_url', 'https://esempio.test');
        try { passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg($dir) . ' stato'); }
        finally { save_setting('sito_url', $prima); }
        exit;
    }
    $s = af_stato();
    echo json_encode(['aperti' => array_keys($s['aperti']), 'chiusi' => array_keys($s['chiusi'])]), "\n";
} elseif ($azione === 'org') {
    seo_salva('org', [(string)($argv[3] ?? '') => (string)($argv[4] ?? '')]);
} else {
    sicurezza_salva_cfg(['hsts' => (int)($argv[3] ?? 0)]);
}
