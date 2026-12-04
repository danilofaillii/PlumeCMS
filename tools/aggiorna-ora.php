<?php
/**
 * plumeCMS, "Aggiorna ora" (28 novembre 2026). Non fa parte del prodotto.
 * Per i siti dove il motore degli aggiornamenti installato non riesce più a scrivere (l'antivirus dell'hosting lo blocca).
 * Si carica a mano accanto a index.php, si apre con ?k=<chiave>. Prende l'ultimo pacchetto plumeCMS caricato in
 * Impostazioni > Aggiornamenti, ne estrae il motore nuovo, lo mette al posto di includes/aggiornamenti.php (nome provvisorio
 * e rinomina) e con il motore nuovo applica il pacchetto (snapshot prima, ripristino da solo se qualcosa va storto).
 * Dopo 3 ore dal caricamento non risponde più; in fondo c'è il pulsante per cancellarla.
 */
const CHIAVE = 'METTI_QUI_LA_CHIAVE';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
if (!preg_match('/^[0-9a-f]{24,}$/', CHIAVE) || !hash_equals(CHIAVE, (string)($_GET['k'] ?? $_POST['k'] ?? ''))) { http_response_code(404); exit('Pagina non trovata.'); }
if (filemtime(__FILE__) < time() - 3 * 3600) { http_response_code(410); exit('Pagina scaduta: cancellala dal File Manager.'); }
@set_time_limit(900);
@ignore_user_abort(true);
ini_set('display_errors', '0');
function ao_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
if (($_POST['azione'] ?? '') === 'cancella') {
    exit(@unlink(__FILE__) ? 'Pagina cancellata. Puoi chiudere questa finestra.' : 'Non sono riuscito a cancellarmi: cancellala dal File Manager.');
}
$base = __DIR__;
$righe = [];
$ok = false;
try {
    if (!class_exists('ZipArchive')) throw new RuntimeException('Manca la libreria zip di PHP.');
    // 1. L'ultimo pacchetto plumeCMS caricato (nome "plumecms X.Y.Z"), il più nuovo per versione.
    $scelto = null;
    foreach (glob($base . '/aggiornamenti/pacchetti/*.json') ?: [] as $j) {
        $st = json_decode((string)file_get_contents($j), true);
        if (!is_array($st) || !preg_match('/^plumecms\s+(\d+\.\d+\.\d+)/i', (string)($st['nome'] ?? ''), $m)) continue;
        $zip = $base . '/aggiornamenti/pacchetti/' . basename((string)$st['id']) . '.zip';
        if (!is_file($zip)) continue;
        if (!$scelto || version_compare($m[1], $scelto['v'], '>')) $scelto = ['v' => $m[1], 'st' => $st, 'zip' => $zip];
    }
    if (!$scelto) throw new RuntimeException('In Impostazioni > Aggiornamenti non trovo un pacchetto plumeCMS caricato. Caricalo (Scegli file, Carica) senza premere Applica ora, poi riapri questa pagina.');
    $righe[] = 'Pacchetto: ' . $scelto['st']['nome'] . ' (stato: ' . ($scelto['st']['stato'] ?? '?') . ')';
    $installata = is_file($base . '/VERSIONE') ? trim((string)file_get_contents($base . '/VERSIONE')) : '?';
    $righe[] = 'Versione installata: ' . $installata;
    if ($installata === $scelto['v']) { $righe[] = 'Il sito è già alla ' . $scelto['v'] . ': niente da fare.'; $ok = true; throw new RuntimeException(''); }

    // 2. Il motore nuovo dal pacchetto.
    $z = new ZipArchive();
    if ($z->open($scelto['zip']) !== true) throw new RuntimeException('Non riesco ad aprire lo zip del pacchetto.');
    $man = json_decode((string)$z->getFromName('manifest.json'), true);
    $motore = false;
    foreach (array_merge((array)($man['file'] ?? []), (array)($man['file_dopo_motore'] ?? [])) as $f) {
        if (($f['a'] ?? '') === 'new/includes/aggiornamenti.php') { $motore = $z->getFromName((string)$f['da']); break; }
    }
    if ($motore === false) $motore = $z->getFromName('file/ponte/motore.txt');
    $z->close();
    if (!is_string($motore) || !str_starts_with($motore, '<?php') || !str_contains($motore, 'function agg_secondo_tempo')) throw new RuntimeException('Nel pacchetto non trovo il motore nuovo degli aggiornamenti (serve un pacchetto dalla 2.40.4 in poi).');

    // 3. Il motore al suo posto: nome provvisorio e rinomina, altrimenti scrittura diretta.
    $dest = $base . '/includes/aggiornamenti.php';
    if (is_file($dest) && hash_equals(hash('sha256', $motore), (string)hash_file('sha256', $dest))) {
        $righe[] = 'Il motore nuovo era già al suo posto.';
    } else {
        $scritto = false;
        foreach ([0, 1, 2, 3, 5, 8] as $pausa) {
            if ($pausa) { sleep($pausa); clearstatcache(); }
            $tmp = $base . '/includes/.aggiornamenti.php.plume-' . bin2hex(random_bytes(4));
            if (@file_put_contents($tmp, $motore) === strlen($motore)) { @chmod($tmp, 0644); $scritto = @rename($tmp, $dest); }
            if (is_file($tmp)) @unlink($tmp);
            if (!$scritto) $scritto = @file_put_contents($dest, $motore) === strlen($motore);
            if ($scritto) break;
        }
        clearstatcache();
        if (!$scritto || !hash_equals(hash('sha256', $motore), (string)hash_file('sha256', $dest))) {
            $e = error_get_last();
            throw new RuntimeException('Non riesco a scrivere includes/aggiornamenti.php' . ($e ? ': ' . $e['message'] : '') . '.');
        }
        $righe[] = 'Motore nuovo degli aggiornamenti scritto (' . strlen($motore) . ' byte).';
    }
    if (function_exists('opcache_invalidate')) @opcache_invalidate($dest, true);

    // 4. Il pacchetto, applicato dal motore nuovo.
    $_SERVER['SCRIPT_NAME'] = '/aggiorna-ora.php';
    require $dest;
    $id = (string)$scelto['st']['id'];
    $st = agg_leggi_stato($id);
    if ($st && ($st['stato'] ?? '') !== 'in_attesa') { agg_rimetti_in_attesa($id); $righe[] = 'Pacchetto rimesso in attesa.'; }
    $righe[] = 'Applico il pacchetto: può volerci qualche minuto, non chiudere la pagina.';
    $res = agg_applica($id);
    foreach ((array)($res['log'] ?? []) as $l) $righe[] = '  ' . $l;
    clearstatcache();
    $dopo = is_file($base . '/VERSIONE') ? trim((string)file_get_contents($base . '/VERSIONE')) : '?';
    $righe[] = ($res['ok'] ? 'FATTO: ' : 'NON RIUSCITO: ') . ($res['riassunto'] ?? '') . '. Versione ora: ' . $dopo;
    $ok = !empty($res['ok']) && $dopo === $scelto['v'];
} catch (Throwable $e) {
    if ($e->getMessage() !== '') $righe[] = 'ERRORE: ' . $e->getMessage();
}
?><!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Aggiorna ora</title>
<style>body{font:15px/1.5 system-ui,sans-serif;max-width:900px;margin:24px auto;padding:0 16px;color:#1d2433}pre{background:#10151f;color:#e6eaf2;padding:14px;border-radius:8px;white-space:pre-wrap;font-size:13px}
.esito{font-size:20px;font-weight:700;color:<?= $ok ? '#0a7d32' : '#b3261e' ?>}button{font:inherit;padding:8px 14px;border-radius:6px;border:1px solid #b3261e;background:#fff;color:#b3261e;cursor:pointer}</style></head><body>
<h1>Aggiorna ora</h1>
<p class="esito"><?= $ok ? 'Aggiornamento riuscito.' : 'Aggiornamento non riuscito: copia il testo qui sotto e mandamelo.' ?></p>
<pre><?= ao_h(implode("\n", $righe)) ?></pre>
<form method="post"><input type="hidden" name="k" value="<?= ao_h(CHIAVE) ?>"><input type="hidden" name="azione" value="cancella"><button>Cancella questa pagina dal server</button></form>
</body></html>
