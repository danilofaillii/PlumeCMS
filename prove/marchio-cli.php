<?php
/**
 * Aiuti da riga di comando per prove/prova-white-label-270.js e prove/attacchi-white-label-270.js (mai nel prodotto).
 * uso: php prove/marchio-cli.php <cartella CMS> licenza <attiva|tolleranza|scaduta|nessuna|via> [blocchi,separati]   la licenza finta (prove/licenze-finte; di partenza white_label)
 *      php prove/marchio-cli.php <cartella CMS> leggi                  l'impostazione marchio (JSON) com'è nel database
 *      php prove/marchio-cli.php <cartella CMS> azzera                 toglie impostazione e logo
 *      php prove/marchio-cli.php <cartella CMS> scrivi '<json>'        scrive l'impostazione così com'è (per gli attacchi)
 *      php prove/marchio-cli.php <cartella CMS> email-sicurezza        un avviso di sicurezza (sicurezza_avvisa)
 *      php prove/marchio-cli.php <cartella CMS> email-aggiornamento    l'email dell'aggiornamento automatico (agg_auto_email)
 *      php prove/marchio-cli.php <cartella CMS> colori '#rrggbb'       le variabili calcolate per i quattro aspetti (JSON)
 */
[$dir, $az, $a1] = array_pad(array_slice($argv, 1, 3), 3, '');
if ($dir === '' || $az === '') { fwrite(STDERR, "uso: marchio-cli.php <cartella CMS> licenza|leggi|azzera|scrivi|email-sicurezza|email-aggiornamento|colori ...\n"); exit(2); }
$mod = $dir . '/moduli/licenze-finte';
if ($az === 'licenza') {
    if ($a1 === 'via') { @unlink($mod . '/stato.json'); @unlink($mod . '/modulo.php'); @rmdir($mod); echo "ok\n"; exit; }
    if (!is_dir($mod)) mkdir($mod, 0755, true);
    copy(__DIR__ . '/licenze-finte/modulo.php', $mod . '/modulo.php');
    $blocchi = isset($argv[4]) && $argv[4] !== '' ? explode(',', $argv[4]) : ['white_label'];
    file_put_contents($mod . '/stato.json', json_encode(['stato' => $a1, 'blocchi' => $blocchi, 'scade' => date('Y-m-d', strtotime($a1 === 'scaduta' ? '-30 days' : '+30 days'))]));
}
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
if ($az === 'licenza') {
    // le pagine pronte del sito si svuotano: la licenza cambia la frase in fondo al sito
    if (is_file($dir . '/includes/pagine-pronte.php')) { require_once $dir . '/includes/pagine-pronte.php'; if (function_exists('pp_svuota')) pp_svuota('prova del marchio'); }
    echo "ok\n"; exit;
}
require_once $dir . '/includes/marchio.php';
if ($az === 'leggi') { echo (string)get_setting('marchio', ''), "\n"; exit; }
if ($az === 'scrivi') { save_setting('marchio', $a1); echo "ok\n"; exit; }
if ($az === 'azzera') {
    $v = marchio_valori(true);
    if (($f = marchio_logo_file($v)) !== '') @unlink($f);
    db()->prepare('DELETE FROM ' . DB_PREFIX . 'settings WHERE setting_key = ?')->execute(['marchio']);
    echo "ok\n"; exit;
}
if ($az === 'colori') { $o = []; foreach (array_keys(MARCHIO_ASPETTI) as $n) $o[$n] = marchio_colori($a1, $n); echo json_encode($o), "\n"; exit; }
if ($az === 'email-sicurezza') {
    require_once $dir . '/includes/sicurezza.php';
    $c = json_decode((string)get_setting('sicurezza_config', ''), true) ?: [];
    sicurezza_avvisa('Prova del marchio', 'Un avviso di prova.');
    echo "ok\n"; exit;
}
if ($az === 'email-aggiornamento') {
    require_once $dir . '/includes/giro.php';
    agg_auto_email(['esito' => 'ok', 'quando' => time(), 'da' => '2.69.0', 'a' => '2.70.0', 'controllo' => 'la home e l\'accesso rispondono']);
    echo "ok\n"; exit;
}
fwrite(STDERR, "azione sconosciuta\n"); exit(2);
