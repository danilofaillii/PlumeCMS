<?php
// 2.72.0, per prova-272.js (mai nel prodotto): pagine con foto di sfondo. Stampa JSON.
// uso: php prove/sfondi272-cli.php <cartella CMS> <comando> [argomenti]
//   pagina <slug> <url>      pagina pubblicata: prima sezione con la foto di sfondo (velo), una seconda sezione con lo sfondo
//                            della colonna e di un widget Titolo (gruppo Sfondo, cover), un Invito all'azione a copertina
//   contatti <slug> [bozza]   pagina pubblicata (o in bozza) con una Barra contatti sempre visibile: telefono, WhatsApp ed email
//   pulisci                  toglie le pagine "s272-*"
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = $argv[1];
require $dir . '/includes/config.php';
require_once $dir . '/includes/contenuti.php';
require_once $dir . '/includes/editor-controlli.php';
require_once $dir . '/includes/editor.php';
editor_carica_widget_esterni();
$esci = function ($x) { echo json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; exit; };
switch ($argv[2] ?? '') {
    case 'pagina':
        [$slug, $u] = array_slice($argv, 3, 2);
        db()->prepare('DELETE FROM ' . tbl('pages') . ' WHERE slug = ?')->execute([$slug]);
        $id = contenuti_salva('pagine', 0, ['title' => 'Sfondi di prova', 'slug' => $slug, 'stato' => 'pubblicato', 'contenuto' => '']);
        $sf = ['tipo' => 'classico', 'immagine' => $u, 'dimensione' => 'cover', 'posizione' => 'center center', 'ripetizione' => 'no-repeat'];
        $s1 = editor_sezione([editor_widget('titolo', ['testo' => 'Sfondi di prova', 'livello' => 'h1'])], ['sfondo' => 'immagine', 'immagine_sfondo' => $u, 'velo' => 40, 'altezza_minima' => 60]);
        $s2 = editor_sezione([editor_widget('titolo', ['testo' => 'Il titolo con lo sfondo', 'livello' => 'h2', 'sfondo_av' => $sf])]);
        $s2['figli'][0]['impostazioni']['sfondo_av'] = $sf;
        $s3 = editor_sezione([editor_widget('invito_libero', ['aspetto' => 'copertina', 'immagine' => $u, 'titolo' => 'Invito con la copertina', 'testo' => 'Una foto a tutta larghezza.', 'pulsante_testo' => 'Scrivici'])]);
        editor_salva($id, editor_valida(['elementi' => [$s1, $s2, $s3]]), true, 'prova');
        $esci(['id' => $id, 'percorso' => '/' . $slug . '/']);
    case 'contatti':
        $slug = (string)$argv[3]; $bozza = ($argv[4] ?? '') === 'bozza';
        db()->prepare('DELETE FROM ' . tbl('pages') . ' WHERE slug = ?')->execute([$slug]);
        $id = contenuti_salva('pagine', 0, ['title' => 'Contatti di prova', 'slug' => $slug, 'stato' => $bozza ? 'bozza' : 'pubblicato', 'contenuto' => '']);
        $el = [editor_sezione([editor_widget('titolo', ['testo' => 'Scrivici o chiamaci', 'livello' => 'h1'])]),
            editor_sezione([editor_widget('barra_contatti', ['telefono' => '+39 051 123456', 'whatsapp' => '39333123456', 'email' => 'ciao@esempio.test', 'dove' => 'sempre'])])];
        editor_salva($id, editor_valida(['elementi' => $el]), !$bozza, 'prova');
        $esci(['id' => $id, 'percorso' => '/' . $slug . '/']);
    case 'pulisci':
        $st = db()->query('DELETE FROM ' . tbl('pages') . " WHERE slug LIKE 's272-%'");
        $esci(['tolte' => $st->rowCount()]);
}
fwrite(STDERR, "comando sconosciuto\n"); exit(2);
