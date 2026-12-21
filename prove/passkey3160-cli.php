<?php
/**
 * SOLO PER LE PROVE (mai nello zip): aiuti per prove/prova-3160-pass.js e prove/attacchi-3160-pass.js.
 *   php passkey3160-cli.php <cartella CMS> sql "<query con {p}>"
 *   php passkey3160-cli.php <cartella CMS> stato <sito_url> <host della richiesta> <https 0|1>   passkey_stato() in quella situazione
 *   php passkey3160-cli.php <cartella CMS> licenza squadra|gratis                                     (usa prove/licenza-prova.php)
 */
[$dir, $cmd] = array_pad(array_slice($argv, 1, 2), 2, '');
$arg = array_slice($argv, 3);
if ($dir === '' || $cmd === '') { fwrite(STDERR, "uso: passkey3160-cli.php <cartella CMS> <comando>\n"); exit(2); }
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
require_once $dir . '/includes/sicurezza.php';
$out = null;
switch ($cmd) {
    case 'sql':
        $st = db()->query(str_replace('{p}', DB_PREFIX, (string)$arg[0]));
        $out = $st->columnCount() ? $st->fetchAll(PDO::FETCH_ASSOC) : $st->rowCount();
        break;
    case 'stato':
        // La situazione si finge prima della prima lettura di sito_url (cms_url_sito() la tiene in memoria): si scrive, si legge, si rimette.
        $prima = get_setting('sito_url', '');
        save_setting('sito_url', (string)$arg[0]);
        $_SERVER['HTTP_HOST'] = (string)$arg[1];
        if (($arg[2] ?? '0') === '1') $_SERVER['HTTPS'] = 'on'; else unset($_SERVER['HTTPS']);
        $_SERVER['SERVER_PORT'] = ($arg[2] ?? '0') === '1' ? 443 : 80;
        require_once $dir . '/includes/passkey.php';
        $out = ['stato' => passkey_stato(), 'rp' => passkey_rp_id(), 'origine' => passkey_origine()];
        save_setting('sito_url', (string)$prima);
        break;
    case 'licenza':
        require_once __DIR__ . '/licenza-prova.php';
        require_once $dir . '/includes/licenze.php';
        $out = ($arg[0] ?? '') === 'gratis' ? lp_metti($dir, [], 'nessuna') : lp_metti($dir, ['squadra'], 'attiva');
        $out = $out['blocchi'] ?? $out;
        break;
    default:
        fwrite(STDERR, "comando sconosciuto\n"); exit(2);
}
echo json_encode($out, JSON_UNESCAPED_UNICODE), "\n";
