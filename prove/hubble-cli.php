<?php
/**
 * Aiuti da riga di comando per prove/prova-hubble-fase1.js (2.42.0, mai nel prodotto).
 * uso: php prove/hubble-cli.php <cartella CMS> uno "<query con {p} al posto del prefisso>"   la prima colonna della prima riga (vuoto se niente)
 *      php prove/hubble-cli.php <cartella CMS> esegui "<query>"                             una query che cambia i dati
 *      php prove/hubble-cli.php <cartella CMS> leggi <chiave>                               un'impostazione
 *      php prove/hubble-cli.php <cartella CMS> scrivi <chiave> <valore>                     scrive un'impostazione
 *      php prove/hubble-cli.php <cartella CMS> codice "<codice PHP>"                        esegue codice con il CMS caricato (stampa il risultato in JSON)
 *      php prove/hubble-cli.php <cartella CMS> pacchetto <zip di partenza> <versione> <zip da scrivere> [guasto]
 *          un pacchetto di aggiornamento finto: lo zip di partenza con VERSIONE e impronte.json cambiati; con "guasto" anche
 *          sito/viste.php sostituito da un file che ferma ogni pagina del sito (per il ritorno indietro).
 */
[$dir, $azione, $a1, $a2, $a3, $a4] = array_pad(array_slice($argv, 1, 6), 6, '');
if ($azione === 'pacchetto') {
    $da = new ZipArchive(); $a = new ZipArchive();
    if ($da->open($a1) !== true || $a->open($a3, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { fwrite(STDERR, "zip illeggibile\n"); exit(1); }
    $guasto = $a4 === 'guasto';
    $voci = [];
    $vistaGuasta = "<?php\nthrow new Error('guasto finto della prova');\n";
    for ($i = 0; $i < $da->numFiles; $i++) {
        $n = $da->getNameIndex($i); $d = $da->getFromIndex($i);
        if (str_ends_with($n, '/')) continue;
        if ($n === 'file/VERSIONE') $d = $a2 . "\n";
        if ($n === 'file/sito/viste.php' && $guasto) $d = $vistaGuasta;
        if ($n === 'manifest.json') { $m = json_decode($d, true); $m['nome'] = 'plumecms ' . $a2; $m['descrizione'] = 'Pacchetto di prova ' . $a2 . ($guasto ? ' (guasto)' : ''); $d = json_encode($m, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); }
        if ($n === 'file/includes/impronte.json') {
            $j = json_decode($d, true); $j['versione'] = $a2; $j['file']['VERSIONE'] = hash('sha256', $a2 . "\n");
            if ($guasto) $j['file']['sito/viste.php'] = hash('sha256', $vistaGuasta);
            $d = json_encode($j, JSON_UNESCAPED_SLASHES);
        }
        $voci[$n] = $d;
    }
    $da->close();
    // 2.43.0: il manifest è cambiato, quindi impronte e firma di plumeCMS si rifanno (con PLUME_FIRMA_CHIAVE nell'ambiente),
    // altrimenti la firma si toglie: lo stesso di tools/firma_plume.py.
    $m = json_decode($voci['manifest.json'], true);
    if (isset($m['impronte_voci']) || isset($m['firma_plume'])) {
        unset($m['firma_plume']);
        $m['impronte_voci'] = [];
        foreach ($voci as $n => $d) if ($n !== 'manifest.json') $m['impronte_voci'][$n] = hash('sha256', $d);
        ksort($m['impronte_voci'], SORT_STRING);
        $sk = base64_decode((string)getenv('PLUME_FIRMA_CHIAVE'), true);
        if ($sk !== false && strlen($sk) === 64) $m['firma_plume'] = base64_encode(sodium_crypto_sign_detached(hubble_cli_canonico(json_decode(json_encode($m))), $sk));
        $voci['manifest.json'] = json_encode($m, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    foreach ($voci as $n => $d) $a->addFromString($n, $d);
    $a->close();
    echo "ok\n"; exit;
}
/** Il JSON canonico della firma di plumeCMS (come agg_firma_plume_json() del motore e json.dumps(sort_keys) di Python). */
function hubble_cli_canonico($v): string {
    if ($v instanceof stdClass) { $c = []; foreach (get_object_vars($v) as $k => $x) $c[(string)$k] = $x; uksort($c, 'strcmp'); $p = []; foreach ($c as $k => $x) $p[] = hubble_cli_canonico((string)$k) . ':' . hubble_cli_canonico($x); return '{' . implode(',', $p) . '}'; }
    if (is_array($v)) return '[' . implode(',', array_map('hubble_cli_canonico', $v)) . ']';
    if (is_string($v)) return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_LINE_TERMINATORS);
    if (is_bool($v)) return $v ? 'true' : 'false';
    if ($v === null) return 'null';
    return (string)$v;
}
if ($dir === '' || !in_array($azione, ['uno', 'esegui', 'leggi', 'scrivi', 'codice'], true)) { fwrite(STDERR, "uso: hubble-cli.php <cartella CMS> uno|esegui|leggi|scrivi|codice|pacchetto ...\n"); exit(2); }
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
$q = str_replace('{p}', DB_PREFIX, $a1);
if ($azione === 'uno') { try { $r = db()->query($q)->fetchColumn(); } catch (Throwable $e) { $r = false; } echo $r === false || $r === null ? '' : $r, "\n"; exit; }
if ($azione === 'esegui') { echo db()->exec($q), "\n"; exit; }
if ($azione === 'leggi') { echo (string)get_setting($a1, ''), "\n"; exit; }
if ($azione === 'scrivi') { save_setting($a1, $a2); echo "ok\n"; exit; }
echo json_encode(eval($a1), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
