<?php
/**
 * 3.8.0: il conteggio delle installazioni (includes/installazioni.php e versione_conteggio_ammesso()). Da riga di comando su un
 * sito di prova (scrive nella sua tabella installazioni e poi la lascia vuota):
 *   php prove/prova-380-installazioni.php <cartella del CMS>
 */
$dir = $argv[1] ?? '';
if ($dir === '' || !is_file("$dir/includes/config.php")) { fwrite(STDERR, "uso: php prove/prova-380-installazioni.php <cartella del CMS>\n"); exit(2); }
chdir($dir);
require 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/versione-nuova.php';
require_once 'includes/installazioni.php';
$ok = 0; $ko = 0;
$s = function (string $n, bool $c, $info = null) use (&$ok, &$ko) { if ($c) { $ok++; echo "  ok $n\n"; } else { $ko++; echo "  KO $n " . substr(json_encode($info), 0, 300) . "\n"; } };
$t = tbl('installazioni');

// 1. l'azzeramento una volta sola
db()->exec("DELETE FROM " . tbl('settings') . " WHERE setting_key = 'installazioni_azzerate'");
db()->exec("CREATE TABLE IF NOT EXISTS $t (`id` CHAR(32) NOT NULL, `versione` VARCHAR(20) NOT NULL DEFAULT '', `php` VARCHAR(10) NOT NULL DEFAULT '', `primo` DATETIME NOT NULL, `ultimo` DATETIME NOT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$col = db()->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . trim($t, '`') . "' AND COLUMN_NAME = 'giorni'")->fetchColumn();
if ($col) db()->exec("ALTER TABLE $t DROP COLUMN giorni, DROP COLUMN ultimo_giorno");
for ($i = 0; $i < 5; $i++) db()->prepare("INSERT INTO $t (id, versione, php, primo, ultimo) VALUES (?, '3.7.0', '8.4', NOW(), NOW())")->execute([bin2hex(random_bytes(16))]);
$s('una tabella come quella della 3.7.0, con 5 righe', (int)db()->query("SELECT COUNT(*) FROM $t")->fetchColumn() === 5);
$id = bin2hex(random_bytes(16));
installazioni_registra(['i' => $id, 'cms' => '3.8.0', 'php' => '8.4']);
$s('alla prima richiesta dopo l\'aggiornamento la tabella si azzera e resta solo la riga nuova', (int)db()->query("SELECT COUNT(*) FROM $t")->fetchColumn() === 1);
$s('le colonne nuove ci sono', db()->query("SELECT CONCAT(giorni, '|', ultimo_giorno = CURDATE()) FROM $t")->fetchColumn() === '1|1');
$s('la data dell\'azzeramento è salvata', preg_match('/^\d{4}-\d\d-\d\d /', (string)get_setting('installazioni_azzerate', '')) === 1);
// una seconda istanza non azzera più (installazioni_installa ha un static: si prova la funzione dell'azzeramento)
installazioni_azzera_una_volta();
$s('una seconda volta non azzera', (int)db()->query("SELECT COUNT(*) FROM $t")->fetchColumn() === 1);

// 2. i giorni
installazioni_registra(['i' => $id, 'cms' => '3.8.0', 'php' => '8.4']);
$s('lo stesso giorno non conta un giorno in più', (int)db()->query("SELECT giorni FROM $t WHERE id = '$id'")->fetchColumn() === 1);
db()->exec("UPDATE $t SET ultimo_giorno = CURDATE() - INTERVAL 1 DAY, ultimo = NOW() - INTERVAL 1 DAY WHERE id = '$id'");
installazioni_registra(['i' => $id, 'cms' => '3.8.0', 'php' => '8.4']);
$s('il giorno dopo i giorni diventano 2', (int)db()->query("SELECT giorni FROM $t WHERE id = '$id'")->fetchColumn() === 2);

// 3. i numeri
$id2 = bin2hex(random_bytes(16)); installazioni_registra(['i' => $id2, 'cms' => '3.7.0', 'php' => '8.3']);
$id3 = bin2hex(random_bytes(16)); installazioni_registra(['i' => $id3, 'cms' => '3.6.1', 'php' => '8.2']);
db()->exec("UPDATE $t SET giorni = 5, primo = NOW() - INTERVAL 20 DAY, ultimo = NOW() - INTERVAL 10 DAY WHERE id = '$id3'");
$n = installazioni_numeri();
$s('online 1 (due giorni e vivo), attive in 30 giorni 2, una volta sola 1, in tutto 3', $n && $n['online'] === 1 && $n['attive'] === 2 && $n['una_volta'] === 1 && $n['totale'] === 3, $n);
$s('versioni e PHP solo dei siti online', $n && $n['versioni'] === ['3.8.0' => 1] && $n['php'] === ['8.4' => 1], $n);
$s('nuove in 7 giorni: solo quelle viste almeno due giorni', $n && $n['nuove'] === 1, $n);
$s('lo storico di oggi c\'è', $n && count($n['storico']) === 1 && $n['storico'][0]['online'] === 1, $n['storico'] ?? null);

// 4. quali siti mandano il conteggio (senza CMS_AGGIORNAMENTI_URL, la funzione legge l'indirizzo del sito)
$prova = function (string $u): bool {
    // la regola sugli host, con l'host preso come lo prende versione_conteggio_ammesso()
    $h = strtolower(trim((string)parse_url($u, PHP_URL_HOST), '[]'));
    return versione_host_contabile($h);
};
if (function_exists('versione_host_contabile')) {
    foreach (['https://bottegarossi.it' => true, 'https://www.studiofaro.com/sito' => true, 'http://localhost:8080' => false, 'http://127.0.0.1:9810' => false,
        'http://[::1]/' => false, 'http://bottega.local' => false, 'https://prova.test' => false, 'http://192.168.1.20' => false, 'http://10.0.0.5' => false,
        'http://sito.localhost' => false, 'http://intranet' => false, 'http://93.184.216.34' => true] as $u => $atteso)
        $s("$u " . ($atteso ? 'si conta' : 'non si conta'), $prova($u) === $atteso);
} else $s('versione_host_contabile() c\'è', false);

db()->exec("TRUNCATE TABLE $t"); db()->exec("TRUNCATE TABLE " . tbl('installazioni_storico'));
echo "$ok su " . ($ok + $ko) . " OK\n";
exit($ko ? 1 : 0);
