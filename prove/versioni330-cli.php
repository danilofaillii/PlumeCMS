<?php
/**
 * 3.3.0: prepara due versioni di una pagina con una differenza (per prova-330-contrasto.js, mai nel prodotto).
 * uso: php prove/versioni330-cli.php <cartella CMS>
 * Prende la prima pagina con l'albero dell'editor, salva la versione di adesso e una seconda con un testo cambiato
 * in ogni widget che ha un campo di testo, e stampa l'id della seconda (per versioni.php?confronta=<id>&con=precedente).
 */
$dir = rtrim((string)($argv[1] ?? ''), '/');
if ($dir === '' || !is_file($dir . '/includes/config.php')) { fwrite(STDERR, "uso: versioni330-cli.php <cartella CMS>\n"); exit(2); }
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
require_once $dir . '/includes/versioni.php';
require_once $dir . '/includes/editor.php';
$righe = db()->query('SELECT id, title FROM ' . tbl('pages') . " WHERE struttura <> '' OR struttura_bozza <> '' ORDER BY id LIMIT 20")->fetchAll();
foreach ($righe as $r) {
    $dati = versioni_dati_attuali('contenuto:pagine', (int)$r['id']);
    if (!$dati || !is_array($dati['albero'])) continue;
    $cambiati = 0;
    $cambia = function (&$nodo) use (&$cambia, &$cambiati) {
        if (!is_array($nodo)) return;
        if (isset($nodo['impostazioni']) && is_array($nodo['impostazioni'])) {
            foreach ($nodo['impostazioni'] as $k => $v) {
                if (is_string($v) && $v !== '' && in_array($k, ['titolo', 'testo', 'contenuto', 'sottotitolo', 'occhiello', 'etichetta'], true) && $cambiati < 4) {
                    $nodo['impostazioni'][$k] = $v . ' (cambiato per la prova)';
                    $cambiati++;
                }
            }
        }
        foreach ($nodo as &$f) if (is_array($f)) $cambia($f);
    };
    $b = $dati;
    $cambia($b['albero']);
    if (!$cambiati) continue;
    editor_versione_salva('contenuto:pagine', (int)$r['id'], (string)$r['title'], $dati, 'Prova 3.3.0: prima', ['forza' => true, 'autore' => 'prova']);
    $id = editor_versione_salva('contenuto:pagine', (int)$r['id'], (string)$r['title'], $b, 'Prova 3.3.0: dopo', ['forza' => true, 'autore' => 'prova']);
    echo $id, "\n";
    exit(0);
}
fwrite(STDERR, "nessuna pagina con un albero da cambiare\n");
exit(1);
