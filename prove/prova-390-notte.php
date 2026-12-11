<?php
/**
 * 3.9.0: l'aggiornamento automatico di notte (includes/giro.php) e il ponte del motore che non ferma gli aggiornamenti
 * (versione_installabile_qui()). Da riga di comando su un sito di prova; vuole CMS_AGGIORNAMENTI_URL verso una porta chiusa
 * nel config (lo scaricamento del recupero deve fallire subito):
 *   php prove/prova-390-notte.php <cartella del CMS>
 */
$dir = $argv[1] ?? '';
if ($dir === '' || !is_file("$dir/includes/config.php")) { fwrite(STDERR, "uso: php prove/prova-390-notte.php <cartella del CMS>\n"); exit(2); }
chdir($dir);
require 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/versione-nuova.php';
require_once 'includes/aggiornamenti.php';
require_once 'includes/giro.php';
$ok = 0; $ko = 0;
$s = function (string $n, bool $c, $info = null) use (&$ok, &$ko) { if ($c) { $ok++; echo "  ok $n\n"; } else { $ko++; echo "  KO $n " . substr(json_encode($info, JSON_UNESCAPED_UNICODE), 0, 300) . "\n"; } };
$set = fn(string $k) => db()->query("SELECT setting_value FROM " . tbl('settings') . " WHERE setting_key = " . db()->quote($k))->fetchColumn();
$togli = fn(string $k) => db()->exec("DELETE FROM " . tbl('settings') . " WHERE setting_key = " . db()->quote($k));

// 1. una volta sola: acceso e dalle 3, anche se era spento o spostato
save_setting('aggiornamento_auto', '0');
save_setting('aggiornamento_auto_ora', '14');
$togli('aggiornamento_auto_notte');
$s('il segno non c\'è prima', $set('aggiornamento_auto_notte') === false);
// agg_auto_notte_una_volta() ha uno static: si chiama in un processo nuovo
$fa = fn() => shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg('chdir(' . var_export(getcwd(), true) . '); require "includes/config.php"; require_once "includes/db.php"; require_once "includes/giro.php"; echo agg_auto_attivo() ? "1" : "0", agg_auto_ora();'));
$r = $fa();
$s('alla prima lettura gli automatici si accendono dalle 3', $r === '13', $r);
$s('il segno è scritto', preg_match('/^\d{4}-\d\d-\d\d /', (string)$set('aggiornamento_auto_notte')) === 1);
save_setting('aggiornamento_auto', '0');
save_setting('aggiornamento_auto_ora', '4');
$r = $fa();
$s('dopo, la scelta fatta nel pannello resta (spento, dalle 4)', $r === '04', $r);
save_setting('aggiornamento_auto', '1');
save_setting('aggiornamento_auto_ora', '3');

// 2. la finestra
$alle = fn(int $o, int $m = 0) => mktime($o, $m, 0, 6, 10, 2027);
$s('alle 2:59 no', !agg_auto_nella_finestra($alle(2, 59)));
$s('alle 3:00 sì', agg_auto_nella_finestra($alle(3)));
$s('alle 5:59 sì', agg_auto_nella_finestra($alle(5, 59)));
$s('alle 6:00 no', !agg_auto_nella_finestra($alle(6)));
$s('alle 14:00 no', !agg_auto_nella_finestra($alle(14)));
save_setting('aggiornamento_auto_ora', '23');
$s('dalle 23: alle 23:30 sì', agg_auto_nella_finestra($alle(23, 30)));
$s('dalle 23: all\'1:30 sì', agg_auto_nella_finestra($alle(1, 30)));
$s('dalle 23: alle 2:00 no', !agg_auto_nella_finestra($alle(2)));
$s('dalle 23: alle 22:00 no', !agg_auto_nella_finestra($alle(22)));
save_setting('aggiornamento_auto_ora', '3');

// 3. una versione nuova fuori dalla finestra aspetta la notte (si prova solo se adesso non siamo nella finestra)
$nuova = '99.0.0';
save_setting('versione_controllo_cache', json_encode(['quando' => time(), 'sito' => versione_sito(), 'serie' => versione_serie(), 'dati' => ['versione' => $nuova, 'nome' => 'plumecms-99.0.0-aggiornamento.zip']]));
$st = agg_auto_stato(); $st['fallita'] = ''; unset($st['attesa']); agg_auto_stato_salva($st);
$fuori = !agg_auto_nella_finestra();
if ($fuori) {
    $r = agg_auto_giro('visita');
    $s('da una visita fuori dalla notte: aspetta stanotte', str_contains($r, 'la installo stanotte, fra le 03:00 e le 06:00'), $r);
    $r = agg_auto_giro('cron');
    $s('anche dal cron fuori dalla notte: aspetta', str_contains($r, 'stanotte'), $r);
    $a = agg_auto_stato()['attesa'] ?? [];
    $s('è segnato da quando aspetta', ($a['versione'] ?? '') === $nuova && abs((int)($a['dal'] ?? 0) - time()) < 60, $a);
    $p = giro_prossimo(time(), true);
    $s('il prossimo giro è alle 3 (di stanotte)', (int)date('G', $p) === 3 && (int)date('i', $p) === 0 && $p > time() && $p - time() <= 86400, date('c', $p));
    // 4. dopo tre notti: al primo giro utile, e il registro lo dice
    $st = agg_auto_stato(); $st['attesa']['dal'] = time() - 3 * 86400 - 60; agg_auto_stato_salva($st);
    $s('dopo tre notti il recupero è pronto', agg_auto_recupero());
    $p = giro_prossimo(time(), true);
    $s('il prossimo giro è fra un\'ora', $p <= time() + 3600 && $p > time(), date('c', $p));
    $r = agg_auto_giro('visita');
    $voce = agg_auto_stato()['registro'][0] ?? [];
    $s('il giro prova a installare e il registro dice "recupero"', ($voce['origine'] ?? '') === 'recupero' && ($voce['a'] ?? '') === $nuova, [$r, $voce]);
} else {
    echo "  (adesso siamo nella finestra della notte: le prove 3 e 4 si fanno di giorno)\n";
}

// 5. il ponte del motore non ferma gli aggiornamenti; un modulo vero sì
$m = cms_radice() . '/moduli';
@mkdir("$m/plume-motore", 0755, true);
file_put_contents("$m/plume-motore/modulo.php", "<?php return [];\n");
$s('con il solo ponte del motore il sito si aggiorna da solo', versione_installabile_qui());
@mkdir("$m/studio-faro", 0755, true);
file_put_contents("$m/studio-faro/modulo.php", "<?php return ['etichetta' => 'Studio Faro'];\n");
$s('con un modulo del sito no', !versione_installabile_qui());
unlink("$m/studio-faro/modulo.php"); rmdir("$m/studio-faro");
unlink("$m/plume-motore/modulo.php"); rmdir("$m/plume-motore");

// pulizia
$togli('versione_controllo_cache');
$st = agg_auto_stato(); $st['fallita'] = ''; unset($st['attesa']); $st['registro'] = array_values(array_filter($st['registro'], fn($v) => ($v['a'] ?? '') !== $nuova)); agg_auto_stato_salva($st);
echo "\n$ok su " . ($ok + $ko) . " OK\n";
exit($ko ? 1 : 0);
