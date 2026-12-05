<?php
// Aiuti per le prove dei widget degli effetti (3.0.0): prove/prova-300-effetti.js e prove/attacchi-300-effetti.js.
// Uso: php prove/effetti300-cli.php <cartella CMS> <comando> [argomenti]
//   pagine                     crea le pagine di prova /e-<widget>/ (un widget per pagina, esempio), /e-tutti/, /e-editor/; JSON slug => id
//   pagina-widget <slug> <tipo> <json|->  una pagina /<slug>/ con un solo widget e quelle impostazioni (salvate come l'amministratore; - = il JSON dallo standard input)
//   albero <slug>              l'albero pubblicato di una pagina e la bozza, in JSON (due righe)
//   media <file> [nome]        mette un file nei Media come il pannello (media_carica con da_server); stampa il JSON del risultato
//   foto <larghezza> <altezza> <file>  scrive un JPEG di quella misura (GD), per le prove del peso
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = rtrim((string)($argv[1] ?? ''), '/');
require $dir . '/includes/config.php';
require_once $dir . '/includes/editor-controlli.php';
require_once $dir . '/includes/editor.php';
$cmd = (string)($argv[2] ?? '');

function ef_salva(string $slug, string $titolo, array $widget): int {
    $pdo = db();
    $sez = fn(array $w) => ['id' => editor_id(), 'tipo' => 'sezione', 'impostazioni' => [], 'figli' => [['id' => editor_id(), 'tipo' => 'colonna', 'impostazioni' => [], 'figli' => [$w]]]];
    $st = $pdo->prepare('SELECT id FROM ' . tbl('pages') . ' WHERE slug = ?'); $st->execute([$slug]);
    $id = (int)$st->fetchColumn();
    if (!$id) { $pdo->prepare('INSERT INTO ' . tbl('pages') . " (title, slug, status) VALUES (?, ?, 'published')")->execute([$titolo, $slug]); $id = (int)$pdo->lastInsertId(); }
    editor_salva($id, editor_valida(['elementi' => array_map($sez, $widget)]), true, 'prova', 'pagina di prova');
    // da riga di comando le Pagine pronte (2.63.0) non si svuotano da sole: senza, il sito darebbe la pagina di prima
    if (is_file(cms_radice() . '/includes/pagine-pronte.php')) { require_once cms_radice() . '/includes/pagine-pronte.php'; if (function_exists('pp_svuota')) pp_svuota('prova effetti'); }
    return $id;
}

switch ($cmd) {
    case 'pagine':
        editor_carica_widget_esterni();
        $w = fn(string $t, array $v = []) => editor_widget($t, $v);
        $testo = $w('testo', ['contenuto' => '<p>' . str_repeat('Un paragrafo per dare spazio allo scorrimento della pagina di prova. ', 30) . '</p>']);
        $pag = [
            'e-punti' => ['Immagine con punti', [$w('immagine_punti')]],
            'e-punti-passaggio' => ['Punti al passaggio', [$w('immagine_punti', ['apertura' => 'passaggio', 'segno' => 'icona'])]],
            'e-rivela' => ['Testo che si rivela', [$testo, $w('testo_rivela'), $testo, $w('testo_rivela', ['modo' => 'riga']), $testo]],
            'e-livelli' => ['Livelli in profondità', [$testo, $w('livelli_profondita'), $testo]],
            'e-360' => ['Foto a 360 gradi', [$w('foto_360')]],
            'e-lente' => ['Lente sul prodotto', [$w('lente_prodotto'), $w('lente_prodotto', ['modo' => 'riquadro'])]],
            'e-mappa' => ['Mappa cliccabile', [$w('mappa_cliccabile')]],
            'e-editor' => ['Pagina vuota per l\'editor', [$w('testo', ['contenuto' => '<p>Pagina per la prova dell\'editor.</p>'])]],
        ];
        $out = [];
        foreach ($pag as $slug => [$t, $ws]) $out[$slug] = ef_salva($slug, $t, $ws);
        $out['e-tutti'] = ef_salva('e-tutti', 'Tutti gli effetti', [$w('immagine_punti'), $w('testo_rivela'), $w('livelli_profondita'), $w('foto_360'), $w('lente_prodotto'), $w('mappa_cliccabile')]);
        echo json_encode($out), "\n";
        break;
    case 'pagina-widget':
        editor_carica_widget_esterni();
        echo ef_salva((string)$argv[3], 'Prova ' . $argv[3], [editor_widget((string)$argv[4], (array)json_decode(($argv[5] ?? '-') === '-' ? (string)stream_get_contents(STDIN) : (string)$argv[5], true))]), "\n";
        break;
    case 'albero':
        $st = db()->prepare('SELECT struttura, struttura_bozza FROM ' . tbl('pages') . ' WHERE slug = ?'); $st->execute([(string)$argv[3]]);
        $r = $st->fetch() ?: ['struttura' => '', 'struttura_bozza' => ''];
        echo (string)$r['struttura'], "\n", (string)$r['struttura_bozza'], "\n";
        break;
    case 'media':
        require_once $dir . '/includes/media.php';
        $src = (string)$argv[3];
        $tmp = sys_get_temp_dir() . '/' . basename((string)($argv[4] ?? basename($src)));
        copy($src, $tmp);
        $f = ['name' => basename($tmp), 'tmp_name' => $tmp, 'size' => filesize($tmp), 'error' => 0, 'type' => (string)mime_content_type($tmp), 'da_server' => true];
        try { $r = media_carica($f); } catch (Throwable $e) { $r = ['errore' => $e->getMessage()]; }
        echo json_encode($r, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'foto':
        $im = imagecreatetruecolor((int)$argv[3], (int)$argv[4]);
        for ($i = 0; $i < 400; $i++) imagefilledellipse($im, random_int(0, (int)$argv[3]), random_int(0, (int)$argv[4]), random_int(5, 200), random_int(5, 200), random_int(0, 0xFFFFFF));
        imagejpeg($im, (string)$argv[5], 95);
        echo filesize((string)$argv[5]), "\n";
        break;
    default:
        fwrite(STDERR, "comando sconosciuto\n"); exit(1);
}
