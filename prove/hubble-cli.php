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
        $a->addFromString($n, $d);
    }
    $da->close(); $a->close();
    echo "ok\n"; exit;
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
