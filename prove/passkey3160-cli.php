<?php
/**
 * SOLO PER LE PROVE (mai nello zip): aiuti per prove/prova-3160-pass.js e prove/attacchi-3160-pass.js.
 *   php passkey3160-cli.php <cartella CMS> sql "<query con {p}>"
 *   php passkey3160-cli.php <cartella CMS> stato <sito_url> <host della richiesta> <https 0|1>   passkey_stato() in quella situazione
 *   php passkey3160-cli.php <cartella CMS> licenza squadra|gratis   squadra salva lo stato di prima e mette una licenza di prova; gratis lo rimette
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
        // Prima di mettere la licenza di prova si salva com'era il sito (licenza, chiave pubblica, impronte); "gratis" lo rimette.
        $copia = sys_get_temp_dir() . '/plume-pk-licenza-' . md5((string)realpath($dir)) . '.json';
        $file = ['includes/licenze-pubblica.txt', 'includes/impronte.json'];
        if (($arg[0] ?? '') === 'gratis') {
            if (is_file($copia)) {
                $c = json_decode((string)file_get_contents($copia), true);
                foreach ($c['impostazioni'] as $k => $v) { if ($v === null) db()->prepare('DELETE FROM ' . tbl('settings') . ' WHERE setting_key = ?')->execute([$k]); else save_setting($k, $v); }
                foreach ($c['file'] as $f => $t) { if ($t !== null) file_put_contents($dir . '/' . $f, $t); }
                unlink($copia);
                if (function_exists('opcache_reset')) @opcache_reset();
                $out = ['rimessa' => true];
            } else { $out = lp_metti($dir, [], 'nessuna'); $out = $out['blocchi'] ?? $out; }
        } else {
            if (!is_file($copia)) {
                $c = ['impostazioni' => [], 'file' => []];
                foreach (['licenza_firmata', 'licenza_emessa_max'] as $k) { $st = db()->prepare('SELECT setting_value FROM ' . tbl('settings') . ' WHERE setting_key = ?'); $st->execute([$k]); $v = $st->fetchColumn(); $c['impostazioni'][$k] = $v === false ? null : (string)$v; }
                foreach ($file as $f) $c['file'][$f] = is_file($dir . '/' . $f) ? file_get_contents($dir . '/' . $f) : null;
                file_put_contents($copia, json_encode($c));
            }
            $out = lp_metti($dir, ['squadra'], 'attiva'); $out = $out['blocchi'] ?? $out;
        }
        break;
    default:
        fwrite(STDERR, "comando sconosciuto\n"); exit(2);
}
echo json_encode($out, JSON_UNESCAPED_UNICODE), "\n";
