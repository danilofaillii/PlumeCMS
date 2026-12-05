<?php
// 3.1.0 velocità (solo prove): la pagina v310-hero con tutte le disposizioni dell'Apertura, ognuna in una sezione con la classe hz-<disposizione>.
// uso: php prove/aperture310-cli.php <cartella CMS> <indirizzo di una foto 2400x1600 dei Media>
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = $argv[1]; $u = $argv[2];
require $dir . '/includes/config.php';
require_once $dir . '/includes/contenuti.php'; require_once $dir . '/includes/editor-controlli.php'; require_once $dir . '/includes/editor.php';
editor_carica_widget_esterni();
db()->prepare('DELETE FROM ' . tbl('pages') . ' WHERE slug = ?')->execute(['v310-hero']);
$id = contenuti_salva('pagine', 0, ['title' => 'Aperture', 'slug' => 'v310-hero', 'stato' => 'pubblicato', 'contenuto' => '']);
$el = [];
foreach (array_keys(EDITOR_HERO_DISPOSIZIONI) as $d) $el[] = editor_sezione([editor_widget('hero', ['disposizione' => $d, 'titolo' => 'Prova *' . $d . '*', 'immagine' => $u, 'testo' => 'Testo'])], ['classe' => 'hz-' . $d]);
editor_salva($id, editor_valida(['elementi' => $el]), true, 'prova');
echo implode(',', array_keys(EDITOR_HERO_DISPOSIZIONI)), "\n";
