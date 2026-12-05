<?php
// Aiuti per le prove dell'accessibilità (3.1.0): prove/prova-310-accessibilita.js e prove/attacchi-310-accessibilita.js.
// Uso: php prove/accessibile310-cli.php <cartella CMS> <comando> [argomenti]
//   pagina <slug> <json|->      una pagina pubblicata /<slug>/ con questi widget: [[tipo, {impostazioni}], ...], una sezione
//                               per widget (salvati come l'amministratore; - = il JSON dallo standard input); stampa l'id
//   articolo <slug> <file>      un articolo pubblicato con il corpo HTML del file (come lo scrive il redattore); stampa l'id
//   colori <json>               salva in Stile del sito questi colori di sistema ({"testo":"#..."}, ...); stampa le correzioni
//                               del contrasto che il sito fa (JSON)
//   colori-torna                torna allo Stile del sito di prima (Torna indietro)
//   passo <file> <file uscita>  passa un documento HTML dal passo finale dell'accessibilità; stampa i millisecondi
//   togli <slug>                cancella la pagina o l'articolo con quello slug
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = rtrim((string)($argv[1] ?? ''), '/');
require $dir . '/includes/config.php';
require_once $dir . '/includes/editor-controlli.php';
require_once $dir . '/includes/editor.php';
$cmd = (string)($argv[2] ?? '');

function a310_svuota(): void {
    // da riga di comando le Pagine pronte non si svuotano da sole
    if (is_file(cms_radice() . '/includes/pagine-pronte.php')) { require_once cms_radice() . '/includes/pagine-pronte.php'; if (function_exists('pp_svuota')) pp_svuota('prova accessibilita'); }
}

switch ($cmd) {
    case 'pagina':
        editor_carica_widget_esterni();
        $lista = (array)json_decode(($argv[4] ?? '-') === '-' ? (string)stream_get_contents(STDIN) : (string)$argv[4], true);
        $sez = [];
        foreach ($lista as $x) {
            $w = editor_widget((string)$x[0], (array)($x[1] ?? []));
            $sez[] = ['id' => editor_id(), 'tipo' => 'sezione', 'impostazioni' => [], 'figli' => [['id' => editor_id(), 'tipo' => 'colonna', 'impostazioni' => [], 'figli' => [$w]]]];
        }
        $slug = (string)$argv[3];
        $pdo = db();
        $st = $pdo->prepare('SELECT id FROM ' . tbl('pages') . ' WHERE slug = ?'); $st->execute([$slug]);
        $id = (int)$st->fetchColumn();
        if (!$id) { $pdo->prepare('INSERT INTO ' . tbl('pages') . " (title, slug, status) VALUES (?, ?, 'published')")->execute(['Prova ' . $slug, $slug]); $id = (int)$pdo->lastInsertId(); }
        editor_salva($id, editor_valida(['elementi' => $sez]), true, 'prova', 'pagina di prova');
        a310_svuota();
        echo $id, "\n";
        break;
    case 'articolo':
        require_once $dir . '/includes/sicurezza-html.php';
        $slug = (string)$argv[3];
        // Il corpo passa dalla stessa pulizia del pannello (il redattore non scrive HTML libero).
        $corpo = sicurezza_html_pulito((string)file_get_contents((string)$argv[4]));
        $pdo = db();
        $st = $pdo->prepare('SELECT id FROM ' . tbl('articles') . ' WHERE slug = ?'); $st->execute([$slug]);
        $id = (int)$st->fetchColumn();
        if ($id) $pdo->prepare('UPDATE ' . tbl('articles') . " SET content = ?, status = 'published' WHERE id = ?")->execute([$corpo, $id]);
        else { $pdo->prepare('INSERT INTO ' . tbl('articles') . " (title, slug, content, status, publish_date) VALUES (?, ?, ?, 'published', CURDATE())")->execute(['Prova ' . $slug, $slug, $corpo]); $id = (int)$pdo->lastInsertId(); }
        a310_svuota();
        echo $id, "\n";
        break;
    case 'colori':
        require_once $dir . '/includes/design.php';
        require_once $dir . '/includes/accessibile-colori.php';
        $v = design_valori(true);
        foreach ((array)json_decode((string)($argv[3] ?? '{}'), true) as $k => $c) $v['colori']['sistema'][(string)$k] = (string)$c;
        design_salva($v, 'prova', 'prova accessibilita');
        a310_svuota();
        echo json_encode(accessibile_colori_corretti(design_valori(true)), JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'colori-torna':
        require_once $dir . '/includes/design.php';
        echo design_torna_indietro('prova') ? "ok\n" : "niente\n";
        a310_svuota();
        break;
    case 'passo':
        require_once $dir . '/includes/accessibile-html.php';
        $h = (string)file_get_contents((string)$argv[3]);
        $t = microtime(true);
        $o = accessibile_html($h);
        file_put_contents((string)$argv[4], $o);
        echo round((microtime(true) - $t) * 1000), "\n";
        break;
    case 'togli':
        foreach (['pages', 'articles'] as $t) db()->prepare('DELETE FROM ' . tbl($t) . ' WHERE slug = ?')->execute([(string)$argv[3]]);
        a310_svuota();
        echo "ok\n";
        break;
    default:
        fwrite(STDERR, "comando sconosciuto\n");
        exit(2);
}
