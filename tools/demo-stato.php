<?php
/**
 * 3.16.0: lo stato della demo di plumeCMS da riga di comando (lo stesso del pannello, Impostazioni > Demo).
 *
 *   php tools/demo-stato.php <cartella del CMS> fissa     fissa lo stato di adesso (database del prefisso e uploads/)
 *   php tools/demo-stato.php <cartella del CMS> azzera    rimette subito lo stato fissato
 *   php tools/demo-stato.php <cartella del CMS> dovuto    azzera solo se è l'ora (come il cron)
 *   php tools/demo-stato.php <cartella del CMS> stato     dice com'è
 *
 * La cartella del CMS deve avere define('CMS_DEMO', true); nel suo includes/config.local.php. Motore in includes/demo.php.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$dir = rtrim((string)($argv[1] ?? ''), '/');
$cosa = (string)($argv[2] ?? 'stato');
if ($dir === '' || !is_file($dir . '/includes/config.php')) { fwrite(STDERR, "Uso: php tools/demo-stato.php <cartella del CMS> fissa|azzera|dovuto|stato\n"); exit(2); }
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
if (!function_exists('cms_demo') || !cms_demo() || !function_exists('demo_fissa')) { fwrite(STDERR, "Questo sito non è la demo: manca define('CMS_DEMO', true); in includes/config.local.php.\n"); exit(1); }
try {
    if ($cosa === 'fissa') {
        $s = demo_fissa('riga di comando');
        echo 'Stato fissato: ' . count($s['tabelle']) . ' tabelle, ' . $s['righe'] . ' righe, ' . $s['file'] . " file.\n";
    } elseif ($cosa === 'azzera' || $cosa === 'dovuto') {
        $r = $cosa === 'azzera' ? demo_ripristina('riga di comando') : demo_se_dovuto('riga di comando');
        if ($r === null) { echo "Non è ancora l'ora (prossimo: " . date('Y-m-d H:i', demo_prossimo()) . ").\n"; exit(0); }
        echo ($r['ok'] ? $r['riga'] : 'Azzeramento NON fatto: ' . $r['motivo']) . "\n";
        exit($r['ok'] ? 0 : 1);
    } else {
        $s = demo_stato();
        echo $s ? 'Stato fissato il ' . date('Y-m-d H:i', (int)$s['fissato']) . ', prossimo azzeramento ' . date('Y-m-d H:i', demo_prossimo()) . ', giro ' . demo_giro_n() . ".\n" : "Stato non fissato.\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Errore: ' . $e->getMessage() . "\n");
    exit(1);
}
