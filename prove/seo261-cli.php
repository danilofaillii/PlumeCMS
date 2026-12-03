<?php
// Comandi da riga di comando per prova-seo-261.js e per il gruppo 2.61.0 degli attacchi (prove/attacchi-seo-261.js). Stampa JSON.
// uso: php prove/seo261-cli.php <cartella CMS> <comando> [argomenti]
//   foto <nome> <larghezza> <altezza>        una JPEG che sembra una foto (sfumature e grana), caricata con media_carica() come dal
//                                            pannello (quindi con le misure); stampa url, misure e file accanto
//   foto-vecchia <nome> <larghezza> <altezza> la stessa foto messa a mano in uploads/pagine/2026/11/, senza misure (una foto di prima)
//   file-strano <nome> <tipo>                un file cattivo in uploads/pagine/2026/11/: tipo php (codice con nome .jpg), enorme
//                                            (intestazione di 30000x30000), svg, link (collegamento simbolico a /etc/passwd)
//   misure <url>                             le misure create di una foto (null se non ne ha)
//   crea-misure <url>                        foto_misure_crea() su un file (anche cattivo): stampa l'esito
//   giro                                     accende il giro e lo fa girare fino in fondo; stampa le volte e lo stato
//   stato                                    foto_misure_stato()
//   pagina <slug> <caricamento> <url...>     pagina pubblicata: Titolo h1 poi un'Immagine per foto (la prima con quel Caricamento)
//   pagina-hero <slug> <url>                 pagina pubblicata con l'Apertura con quella foto e un'Immagine sotto
//   articolo <slug> <url>                    articolo pubblicato con l'immagine in evidenza
//   redirect <da> <a> <codice>               un redirect esatto (come dal pannello)
//   redirect-righe                           i redirect con usato e ultimo_uso
//   conta-404                                righe del monitor dei 404
//   seo-cfg <gruppo> <json>                  salva un gruppo di SEO e AEO
//   pulisci                                  toglie pagine e articoli "s261-*", i redirect di prova, i file "s261*" e le misure del giro
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = $argv[1];
require $dir . '/includes/config.php';
require_once $dir . '/includes/sito-seo.php';
require_once $dir . '/includes/contenuti.php';
require_once $dir . '/includes/editor-controlli.php';
require_once $dir . '/includes/editor.php';
require_once $dir . '/includes/media.php';
require_once $dir . '/includes/foto-misure.php';
require_once $dir . '/includes/seo.php';
editor_carica_widget_esterni();
$cmd = $argv[2] ?? '';
$esci = function ($x) { echo json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; exit; };
$fotoFinta = function (string $file, int $w, int $h): void {
    $im = imagecreatetruecolor($w, $h);
    mt_srand(crc32(basename($file)));
    $c1 = [mt_rand(20, 200), mt_rand(20, 200), mt_rand(20, 200)];
    for ($y = 0; $y < $h; $y += 2) {
        $t = $y / $h;
        $col = imagecolorallocate($im, (int)($c1[0] * (1 - $t) + 230 * $t), (int)($c1[1] * (1 - $t) + 160 * $t), (int)($c1[2] * (1 - $t) + 90 * $t));
        imagefilledrectangle($im, 0, $y, $w, $y + 1, $col);
    }
    for ($i = 0; $i < 60; $i++) imagefilledellipse($im, mt_rand(0, $w), mt_rand(0, $h), mt_rand(40, $w / 3), mt_rand(40, $h / 3), imagecolorallocatealpha($im, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255), 80));
    for ($i = 0; $i < $w * $h / 6; $i++) { $x = mt_rand(0, $w - 1); $y = mt_rand(0, $h - 1); $g = mt_rand(-30, 30); $rgb = imagecolorat($im, $x, $y);
        imagesetpixel($im, $x, $y, imagecolorallocate($im, max(0, min(255, ($rgb >> 16 & 255) + $g)), max(0, min(255, ($rgb >> 8 & 255) + $g)), max(0, min(255, ($rgb & 255) + $g)))); }
    imagejpeg($im, $file, 86);
    imagedestroy($im);
};
$fileDi = fn(string $url) => cms_uploads_dir() . substr($url, strlen(rtrim(cms_uploads_url(), '/')));
switch ($cmd) {
    case 'foto':
        $nome = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($argv[3] ?? 's261foto')));
        $tmp = sys_get_temp_dir() . '/' . $nome . '-' . bin2hex(random_bytes(3)) . '.jpg';
        $fotoFinta($tmp, max(10, (int)($argv[4] ?? 2400)), max(10, (int)($argv[5] ?? 1600)));
        $r = media_carica(['name' => $nome . '.jpg', 'tmp_name' => $tmp, 'size' => filesize($tmp), 'error' => UPLOAD_ERR_OK, 'da_server' => true], 'pagine', 20);
        @unlink($tmp);
        if (isset($r['errore'])) $esci($r);
        $f = $fileDi($r['url']);
        $r['peso'] = filesize($f);
        $r['accanto'] = array_map('basename', glob($f . '.*') ?: []);
        $esci($r);
    case 'foto-vecchia':
        $nome = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($argv[3] ?? 's261vecchia')));
        $d = cms_uploads_dir() . '/pagine/2026/11'; @mkdir($d, 0755, true);
        $fotoFinta("$d/$nome.jpg", max(10, (int)($argv[4] ?? 2400)), max(10, (int)($argv[5] ?? 1600)));
        @chmod("$d/$nome.jpg", 0644);
        $esci(['url' => cms_uploads_url() . '/pagine/2026/11/' . $nome . '.jpg', 'peso' => filesize("$d/$nome.jpg")]);
    case 'file-strano':
        $nome = preg_replace('/[^a-z0-9.-]/', '', strtolower((string)($argv[3] ?? 's261strano.jpg')));
        $d = cms_uploads_dir() . '/pagine/2026/11'; @mkdir($d, 0755, true);
        $f = "$d/$nome"; @unlink($f);
        switch ($argv[4] ?? 'php') {
            case 'php': file_put_contents($f, "\xFF\xD8\xFF\xE0<?php echo 'BUCATO'; ?>"); break;
            case 'enorme': // una PNG vera di 1x1 con l'intestazione che dice 30000x30000
                $im = imagecreatetruecolor(1, 1); ob_start(); imagepng($im); $png = ob_get_clean();
                $png = substr($png, 0, 16) . pack('NN', 30000, 30000) . substr($png, 24); file_put_contents($f, $png); break;
            case 'svg': file_put_contents($f, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'); break;
            case 'link': @symlink('/etc/passwd', $f); break;
            case 'troncata': $tmp = sys_get_temp_dir() . '/s261t.jpg'; $fotoFinta($tmp, 1600, 1000); file_put_contents($f, substr((string)file_get_contents($tmp), 0, 4000)); @unlink($tmp); break;
        }
        $esci(['url' => cms_uploads_url() . '/pagine/2026/11/' . $nome, 'c_e' => file_exists($f) || is_link($f)]);
    case 'misure':
        $esci(foto_misure_leggi($fileDi((string)($argv[3] ?? ''))));
    case 'crea-misure':
        $f = $fileDi((string)($argv[3] ?? ''));
        $r = foto_misure_crea($f);
        $r['accanto'] = array_map('basename', glob($f . '.*') ?: []);
        $esci($r);
    case 'giro':
        foto_misure_avvia();
        $volte = 0; $tot = ['fatte' => 0, 'errori' => 0];
        do { $g = foto_misure_giro(5.0); $volte++; $tot['fatte'] += $g['fatte']; $tot['errori'] += $g['errori']; } while (!$g['finito'] && $volte < 200);
        $esci(['volte' => $volte, 'fatte' => $tot['fatte'], 'errori' => $tot['errori'], 'stato' => foto_misure_stato()]);
    case 'stato':
        $esci(foto_misure_stato());
    case 'pagina':
        $slug = (string)$argv[3]; $car = (string)$argv[4]; $urls = array_slice($argv, 5);
        db()->prepare('DELETE FROM ' . tbl('pages') . ' WHERE slug = ?')->execute([$slug]);
        $id = contenuti_salva('pagine', 0, ['title' => 'Foto di prova', 'slug' => $slug, 'stato' => 'pubblicato', 'contenuto' => '']);
        $el = [editor_sezione([editor_widget('titolo', ['testo' => 'Foto di prova', 'livello' => 'h1'])])];
        foreach ($urls as $i => $u) $el[] = editor_sezione([editor_widget('immagine', ['immagine' => $u, 'alt' => 'Foto ' . ($i + 1)] + ($i === 0 ? ['caricamento' => $car] : []))]);
        editor_salva($id, editor_valida(['elementi' => $el]), true, 'prova');
        $esci(['id' => $id, 'percorso' => '/' . $slug . '/']);
    case 'pagina-hero':
        [$slug, $a] = array_slice($argv, 3, 2);
        db()->prepare('DELETE FROM ' . tbl('pages') . ' WHERE slug = ?')->execute([$slug]);
        $id = contenuti_salva('pagine', 0, ['title' => 'Apertura di prova', 'slug' => $slug, 'stato' => 'pubblicato', 'contenuto' => '']);
        editor_salva($id, editor_valida(['elementi' => [editor_sezione([editor_widget('hero', ['titolo' => 'Apertura di prova', 'immagine' => $a])]), editor_sezione([editor_widget('immagine', ['immagine' => $a, 'alt' => 'Sotto'])])]]), true, 'prova');
        $esci(['id' => $id, 'percorso' => '/' . $slug . '/']);
    case 'articolo':
        [$slug, $a] = array_slice($argv, 3, 2);
        db()->prepare('DELETE FROM ' . tbl('articles') . ' WHERE slug = ?')->execute([$slug]);
        $id = contenuti_salva('articoli', 0, ['title' => 'Articolo con la foto', 'slug' => $slug, 'stato' => 'pubblicato', 'contenuto' => '<p>Testo di prova dell\'articolo con la foto.</p>', 'immagine' => $a, 'immagine_alt' => 'Foto']);
        $r = contenuti_leggi('articoli', $id);
        $esci(['id' => $id, 'percorso' => contenuti_percorso('articoli', $r)]);
    case 'redirect':
        $esci(['ok' => sito_salva_redirect((string)$argv[3], (string)$argv[4], (int)($argv[5] ?? 301), 'exact', 'pannello')]);
    case 'redirect-righe':
        sito_schema_aggiorna();
        $esci(db()->query('SELECT id, da, a, codice, usato, ultimo_uso FROM ' . tbl('redirect') . ' ORDER BY id')->fetchAll());
    case 'conta-404':
        seo_installa();
        $esci(['righe' => (int)db()->query('SELECT COUNT(*) FROM ' . tbl('seo_404'))->fetchColumn(), 'lunga' => (int)db()->query('SELECT COALESCE(MAX(CHAR_LENGTH(percorso)), 0) FROM ' . tbl('seo_404'))->fetchColumn()]);
    case 'seo-cfg':
        seo_salva((string)$argv[3], array_replace((array)(seo_cfg()[(string)$argv[3]] ?? []), (array)json_decode((string)$argv[4], true)));
        $esci(['ok' => true, 'ora' => seo_cfg()[(string)$argv[3]] ?? null]);
    case 'get-setting':
        $esci(['valore' => (string)get_setting((string)$argv[3], '')]);
    case 'setting':
        save_setting((string)$argv[3], (string)$argv[4]);
        $esci(['ok' => true]);
    case 'analisi':
        // il controllo SEO di un contenuto finto con una descrizione lunga <n> caratteri e una parola chiave
        $n = (int)($argv[3] ?? 100);
        $a = seo_analisi(['title' => 'Vasi in terracotta fatti a mano', 'slug' => 'vasi-in-terracotta', 'meta_description' => substr(str_repeat('Vasi in terracotta fatti a mano per il giardino e il terrazzo. ', 6), 0, $n),
            'keyword_target' => 'vasi in terracotta', 'content' => '<p>' . str_repeat('I vasi in terracotta sono belli. ', 20) . '</p>']);
        $esci($a);
    case 'sql':
        $q = str_replace('{p}', CMS_PREFISSO, (string)$argv[3]);
        $st = db()->query($q);
        $esci(stripos(ltrim($q), 'select') === 0 ? $st->fetchAll() : ['ok' => true, 'righe' => $st->rowCount()]);
    case 'figlia':
        // una pagina figlia: /<padre>/<figlia>/ (lo slug con la barra, come le pagine per zona)
        [$padre, $figlia] = array_slice($argv, 3, 2);
        foreach ([$padre, "$padre/$figlia"] as $s) db()->prepare('DELETE FROM ' . tbl('pages') . ' WHERE slug = ?')->execute([$s]);
        $a = contenuti_salva('pagine', 0, ['title' => 'Pagina madre', 'slug' => $padre, 'stato' => 'pubblicato', 'contenuto' => '<p>La madre.</p>']);
        $b = contenuti_salva('pagine', 0, ['title' => 'Pagina figlia', 'slug' => $padre . '-' . $figlia, 'stato' => 'pubblicato', 'contenuto' => '<p>La figlia.</p>']);
        db()->prepare('UPDATE ' . tbl('pages') . ' SET slug = ? WHERE id = ?')->execute(["$padre/$figlia", $b]);
        $esci(['madre' => "/$padre/", 'figlia' => "/$padre/$figlia/"]);
    case 'pulisci':
        foreach (['pages', 'articles'] as $t) db()->exec('DELETE FROM ' . tbl($t) . " WHERE slug LIKE 's261-%'");
        sito_schema_aggiorna();
        db()->exec('DELETE FROM ' . tbl('redirect') . " WHERE da LIKE '/s261-%'");
        save_setting('foto_misure_giro', '');
        $n = 0;
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(cms_uploads_dir(), FilesystemIterator::SKIP_DOTS)) as $f) {
            if (preg_match('/^s261/i', $f->getFilename())) { @unlink($f->getPathname()); $n++; }
        }
        foreach (glob(cms_uploads_dir() . '/pagine/2026/11/s261*') ?: [] as $f) if (is_link($f)) { @unlink($f); $n++; }
        $esci(['ok' => true, 'file_tolti' => $n]);
}
$esci(['errore' => 'comando sconosciuto']);
