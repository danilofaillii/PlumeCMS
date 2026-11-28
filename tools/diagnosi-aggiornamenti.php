<?php
/**
 * Diagnosi del pannello Aggiornamenti di plumeCMS (28 novembre 2026). Non fa parte del prodotto.
 * Si carica a mano accanto a index.php del sito, si apre con ?k=<chiave>, si legge il riquadro "Da copiare" e poi si
 * cancella (pulsante in fondo). Dopo 3 ore dal caricamento non risponde più.
 *
 * Prova, su file di prova suoi che cancella alla fine, ogni modo in cui un aggiornamento scrive un file:
 *   contenuti: PHP innocuo, il ponte della 2.41.2, il ponte della 2.41.1, il motore degli aggiornamenti installato;
 *   modi: scrittura diretta del .php, scrittura con un nome .txt, nome provvisorio e rinomina in .php, copia da un .txt;
 *   dopo 6 secondi guarda se i file scritti ci sono ancora (un antivirus può toglierli dopo).
 * Dice anche lo stato dei pacchetti, del ponte e le ultime righe del registro degli errori.
 */
const CHIAVE = 'METTI_QUI_LA_CHIAVE';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
if (!preg_match('/^[0-9a-f]{24,}$/', CHIAVE) || !hash_equals(CHIAVE, (string)($_GET['k'] ?? ''))) { http_response_code(404); exit('Pagina non trovata.'); }
if (filemtime(__FILE__) < time() - 3 * 3600) { http_response_code(410); exit('Pagina scaduta: cancellala dal File Manager.'); }
@set_time_limit(300);
@ignore_user_abort(true);
error_reporting(E_ALL);
ini_set('display_errors', '0');
if (($_POST['azione'] ?? '') === 'cancella' && hash_equals(CHIAVE, (string)($_POST['k'] ?? ''))) {
    exit(@unlink(__FILE__) ? 'File di diagnosi cancellato. Puoi chiudere questa pagina.' : 'Non sono riuscito a cancellarmi: cancellalo dal File Manager.');
}
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function errore_ultimo(): string { $e = error_get_last(); error_clear_last(); return $e ? preg_replace('/^[a-z_]+\([^)]*\): /i', '', $e['message']) : ''; }

$base = __DIR__;
$inc = $base . '/includes';
$righe = [];
$testo = [];
$testo[] = 'DIAGNOSI AGGIORNAMENTI ' . date('Y-m-d H:i:s');
$ver = is_file($base . '/VERSIONE') ? trim((string)file_get_contents($base . '/VERSIONE')) : '?';
$testo[] = 'plumeCMS ' . $ver . ' | PHP ' . PHP_VERSION . ' ' . PHP_SAPI . ' | ' . ($_SERVER['SERVER_SOFTWARE'] ?? '?');
$testo[] = 'disable_functions: ' . (ini_get('disable_functions') ?: '-') . ' | open_basedir: ' . (ini_get('open_basedir') ?: '-');
$testo[] = 'opcache: ' . (function_exists('opcache_get_status') && @opcache_get_status(false) ? 'acceso' : 'spento o non leggibile') . ' | fastcgi_finish_request: ' . (function_exists('fastcgi_finish_request') ? 'si' : 'no') . ' | litespeed_finish_request: ' . (function_exists('litespeed_finish_request') ? 'si' : 'no');

// I contenuti da provare
$contenuti = [];
$contenuti['innocuo'] = "<?php\nreturn ['prova' => 1];\n";
$contenuti['ponte 2.41.2'] = <<<'TXT'
<?php
if (!function_exists('plume_ponte_motore')) {
    function plume_ponte_motore(): void
    {
        $nuovo = __DIR__ . '/motore.txt';
        if (!is_file($nuovo) || filesize($nuovo) < 1000 || time() - filemtime($nuovo) < 8) {
            return;
        }
        $motore = dirname(__DIR__, 2) . '/includes/aggiornamenti.php';
        if (@rename($nuovo, $motore) && function_exists('opcache_invalidate')) {
            @opcache_invalidate($motore, true);
        }
    }
}
return ['etichetta' => 'Ponte degli aggiornamenti', 'versione' => '2'];
TXT;
$contenuti['ponte 2.41.1'] = <<<'TXT'
<?php
function plume_motore_ponte_prova(): void {
    $copia = __DIR__ . '/motore.txt';
    $motore = dirname(__DIR__, 2) . '/includes/aggiornamenti.php';
    $dati = (string)@file_get_contents($copia);
    $temporaneo = dirname($motore) . '/.aggiornamenti.php.plume-' . bin2hex(random_bytes(4));
    if (@file_put_contents($temporaneo, $dati) === strlen($dati)) { @chmod($temporaneo, 0644); @rename($temporaneo, $motore); }
}
return ['etichetta' => 'prova'];
TXT;
$motore = is_file($inc . '/aggiornamenti.php') ? (string)file_get_contents($inc . '/aggiornamenti.php') : '';
// Il motore nuovo, se c'è un pacchetto 2.41.x caricato
$motoreNuovo = '';
foreach (glob($base . '/aggiornamenti/pacchetti/*.zip') ?: [] as $z) {
    if (!class_exists('ZipArchive')) break;
    $za = new ZipArchive();
    if ($za->open($z) !== true) continue;
    foreach (['file/ponte/motore.txt', 'file/includes/aggiornamenti.php', 'cms/file/includes/aggiornamenti.php'] as $n) {
        $d = $za->getFromName($n);
        if ($d !== false && strlen($d) > strlen($motoreNuovo)) $motoreNuovo = $d;
    }
    $za->close();
}
if ($motore !== '') $contenuti['motore installato'] = $motore;
if ($motoreNuovo !== '' && $motoreNuovo !== $motore) $contenuti['motore nuovo (dal pacchetto)'] = $motoreNuovo;

// I modi di scrivere
$cartelle = ['includes' => $inc, 'moduli' => $base . '/moduli/zz-diagnosi', 'plume-motore' => $base . '/moduli/plume-motore'];
@mkdir($cartelle['moduli'], 0755, true);
$pm = $cartelle['plume-motore'];
$testo[] = 'moduli/: ' . (is_dir($base . '/moduli') ? 'perm ' . substr(sprintf('%o', fileperms($base . '/moduli')), -4) . ' proprietario ' . fileowner($base . '/moduli') . ' scrivibile ' . (is_writable($base . '/moduli') ? 'si' : 'NO') : 'assente');
$testo[] = 'moduli/plume-motore: ' . (is_dir($pm) ? 'c\'è, perm ' . substr(sprintf('%o', fileperms($pm)), -4) . ' proprietario ' . fileowner($pm) . ' (PHP gira come ' . (function_exists('posix_geteuid') ? posix_geteuid() : getmyuid()) . ') scrivibile ' . (is_writable($pm) ? 'si' : 'NO') . ', dentro: ' . implode(', ', array_map('basename', glob($pm . '/{,.}*', GLOB_BRACE) ?: [])) : 'non c\'è');
$pmCreata = false;
if (!is_dir($pm)) { $pmCreata = @mkdir($pm, 0755, true); $testo[] = 'moduli/plume-motore creata ora per la prova: ' . ($pmCreata ? 'si' : 'NO ' . errore_ultimo()); }
$testo[] = 'cartella di prova moduli/zz-diagnosi: ' . (is_dir($cartelle['moduli']) ? 'creata' : 'NON creata ' . errore_ultimo());
$scritti = [];
$n = 0;
foreach ($contenuti as $nome => $dati) {
    foreach ($cartelle as $cn => $dir) {
        if (!is_dir($dir)) continue;
        $modi = [
            'diretto .php' => function ($f) use ($dati) { return @file_put_contents($f . '.php', $dati) === strlen($dati) ? $f . '.php' : false; },
            'nome .txt' => function ($f) use ($dati) { return @file_put_contents($f . '.txt', $dati) === strlen($dati) ? $f . '.txt' : false; },
            'provvisorio + rinomina' => function ($f) use ($dati) { $t = dirname($f) . '/.' . basename($f) . '.plume-' . bin2hex(random_bytes(3)); if (@file_put_contents($t, $dati) !== strlen($dati)) return false; if (@rename($t, $f . '.php')) return $f . '.php'; @unlink($t); return false; },
            '.txt poi rinomina' => function ($f) use ($dati) { if (@file_put_contents($f . '.x.txt', $dati) !== strlen($dati)) return false; if (@rename($f . '.x.txt', $f . '.php')) return $f . '.php'; @unlink($f . '.x.txt'); return false; },
            'copia da .txt' => function ($f) use ($dati) { if (@file_put_contents($f . '.c.txt', $dati) !== strlen($dati)) return false; $ok = @copy($f . '.c.txt', $f . '.php'); @unlink($f . '.c.txt'); return $ok ? $f . '.php' : false; },
        ];
        foreach ($modi as $mn => $fun) {
            $n++;
            $f = $dir . '/zz-diagnosi-' . $n;
            error_clear_last();
            $r = $fun($f);
            $err = $r === false ? (errore_ultimo() ?: 'rifiutato senza messaggio') : '';
            if ($r !== false) $scritti[] = [$r, $dati, count($righe)];
            $righe[] = [$nome, $cn, $mn, $r !== false ? 'OK' : 'NO', $err];
            usleep(1000000);
        }
    }
}
sleep(6);
clearstatcache();
foreach ($scritti as [$f, $dati, $i]) {
    $c = is_file($f) ? (string)@file_get_contents($f) : null;
    if ($c === null) { $righe[$i][3] = 'SPARITO'; $righe[$i][4] = 'scritto, poi tolto da qualcuno dopo pochi secondi'; }
    elseif ($c !== $dati) { $righe[$i][3] = 'CAMBIATO'; $righe[$i][4] = 'il contenuto non è più quello scritto'; }
    @unlink($f);
}
foreach (glob($inc . '/.zz-diagnosi-*') ?: [] as $f) @unlink($f);
foreach (glob($cartelle['moduli'] . '/{,.}*', GLOB_BRACE) ?: [] as $f) if (is_file($f)) @unlink($f);
@rmdir($cartelle['moduli']);
foreach (glob($pm . '/zz-diagnosi-*') ?: [] as $f) @unlink($f);
foreach (glob($pm . '/.zz-diagnosi-*') ?: [] as $f) @unlink($f);
if ($pmCreata) @rmdir($pm);
$testo[] = '';
$testo[] = 'PROVE (contenuto | cartella | modo | esito | errore)';
foreach ($righe as $r) $testo[] = implode(' | ', $r);

// Stato dei pacchetti e del ponte
$testo[] = '';
$testo[] = 'PACCHETTI';
foreach (glob($base . '/aggiornamenti/pacchetti/*.json') ?: [] as $j) {
    $st = json_decode((string)file_get_contents($j), true);
    if (!is_array($st)) continue;
    $testo[] = ($st['nome'] ?? '?') . ' | ' . ($st['stato'] ?? '?') . ' | ' . ($st['caricato'] ?? '') . ' | ultime righe: ' . implode(' / ', array_slice((array)($st['log'] ?? []), -3));
}
$ponte = $base . '/moduli/plume-motore';
$testo[] = 'ponte moduli/plume-motore: ' . (is_dir($ponte) ? implode(', ', array_map('basename', glob($ponte . '/*') ?: [])) : 'assente');
$testo[] = 'motore installato: ' . strlen($motore) . ' byte, sha256 ' . substr(hash('sha256', $motore), 0, 16) . ($motoreNuovo !== '' ? ' | motore nel pacchetto: ' . strlen($motoreNuovo) . ' byte, sha256 ' . substr(hash('sha256', $motoreNuovo), 0, 16) : '');
$log = $base . '/logs/php-errori.log';
$testo[] = '';
$testo[] = 'REGISTRO ERRORI (ultime righe utili)';
if (is_file($log)) {
    $l = array_slice(file($log, FILE_IGNORE_NEW_LINES) ?: [], -400);
    $l = array_values(array_filter($l, fn($x) => preg_match('/aggiorn|ponte|Permission|denied|motore|secondo tempo|Fatal/i', $x)));
    foreach (array_slice($l, -15) as $x) $testo[] = substr($x, 0, 300);
} else $testo[] = 'nessun file logs/php-errori.log';
$tutto = implode("\n", $testo);
?><!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Diagnosi aggiornamenti</title>
<style>body{font:15px/1.5 system-ui,sans-serif;max-width:1000px;margin:24px auto;padding:0 16px;color:#1d2433}h1{font-size:22px}
table{border-collapse:collapse;width:100%;font-size:13px}td,th{border:1px solid #d5dae3;padding:5px 8px;text-align:left;vertical-align:top}
.OK{color:#0a7d32;font-weight:700}.NO,.SPARITO,.CAMBIATO{color:#b3261e;font-weight:700}textarea{width:100%;height:320px;font:12px/1.4 monospace}
.box{background:#f3f5f9;border:1px solid #d5dae3;border-radius:8px;padding:14px 16px;margin:18px 0}button{font:inherit;padding:8px 14px;border-radius:6px;border:1px solid #b3261e;background:#fff;color:#b3261e;cursor:pointer}</style></head><body>
<h1>Diagnosi del pannello Aggiornamenti</h1>
<div class="box"><b>Da copiare:</b> seleziona tutto il testo qui sotto (clic dentro, poi Cmd+A e Cmd+C) e incollalo nella chat.<br><textarea readonly><?= h($tutto) ?></textarea></div>
<table><tr><th>Contenuto</th><th>Cartella</th><th>Modo</th><th>Esito</th><th>Errore</th></tr>
<?php foreach ($righe as $r): ?><tr><td><?= h($r[0]) ?></td><td><?= h($r[1]) ?></td><td><?= h($r[2]) ?></td><td class="<?= h($r[3]) ?>"><?= h($r[3]) ?></td><td><?= h($r[4]) ?></td></tr><?php endforeach; ?></table>
<div class="box"><form method="post"><input type="hidden" name="k" value="<?= h(CHIAVE) ?>"><input type="hidden" name="azione" value="cancella">Quando hai copiato il testo: <button>Cancella questa pagina dal server</button></form></div>
</body></html>
