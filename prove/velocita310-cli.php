<?php
// 3.1.0 velocità, per prova-310-velocita.js (mai nel prodotto). Stampa JSON. Funziona anche su un sito 3.0.0 (per il "prima").
// uso: php prove/velocita310-cli.php <cartella CMS> <comando> [argomenti]
//   semina        foto vere fatte con GD (caricate come dal pannello, con le misure di oggi) e due "vecchie" messe a mano in
//                 uploads/2025/03/ (senza misure né WebP, come quelle caricate prima della 2.61.0); la pagina v310-foto con
//                 apertura, tre colonne, due colonne con un'Immagine al 50%, galleria a 4 colonne, squadra con i ritratti tondi,
//                 tre colonne di foto vecchie; il logo del sito (PNG quadrato); la copertina dei tre articoli del kit
//   giro <sec>    un pezzo di "Converti le foto vecchie" (avviato se spento); stampa lo stato
//   stato         lo stato di "Converti le foto vecchie"
//   htaccess <url> le righe del rimando unico per un indirizzo e l'esito di vel_indirizzo_aggiorna() con quell'indirizzo
//   indirizzo     l'indirizzo del sito salvato
//   invecchia     le foto vecchie tornano senza misure né WebP, il giro si spegne
//   file <nome>   impronta dell'originale di una foto vecchia e i file accanto
//   pulisci       toglie la pagina e le foto della prova
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = $argv[1];
require $dir . '/includes/config.php';
require_once $dir . '/includes/contenuti.php';
require_once $dir . '/includes/editor-controlli.php';
require_once $dir . '/includes/editor.php';
require_once $dir . '/includes/media.php';
require_once $dir . '/includes/foto.php';
if (is_file($dir . '/includes/foto-misure.php')) require_once $dir . '/includes/foto-misure.php';
if (is_file($dir . '/includes/velocita.php')) require_once $dir . '/includes/velocita.php';
editor_carica_widget_esterni();
$esci = function ($x) { echo json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; exit; };

/** Una foto finta ma "fotografica": sfumatura, macchie e grana, così il JPEG pesa come una foto vera. */
function v310_foto(string $file, int $l, int $a, int $seme, string $tipo = 'jpg'): void {
    mt_srand($seme);
    $im = imagecreatetruecolor($l, $a);
    $c1 = [mt_rand(20, 200), mt_rand(20, 200), mt_rand(20, 200)]; $c2 = [mt_rand(40, 250), mt_rand(40, 250), mt_rand(40, 250)];
    for ($y = 0; $y < $a; $y++) {
        $t = $y / max(1, $a - 1);
        imageline($im, 0, $y, $l, $y, imagecolorallocate($im, (int)($c1[0] + ($c2[0] - $c1[0]) * $t), (int)($c1[1] + ($c2[1] - $c1[1]) * $t), (int)($c1[2] + ($c2[2] - $c1[2]) * $t)));
    }
    for ($i = 0; $i < 260; $i++) {
        $col = imagecolorallocatealpha($im, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255), mt_rand(60, 110));
        $r = mt_rand((int)($l / 40), (int)($l / 6));
        imagefilledellipse($im, mt_rand(0, $l), mt_rand(0, $a), $r, (int)($r * mt_rand(5, 15) / 10), $col);
    }
    for ($i = 0; $i < (int)($l * $a / 60); $i++) { $g = mt_rand(0, 255); imagesetpixel($im, mt_rand(0, $l - 1), mt_rand(0, $a - 1), imagecolorallocate($im, $g, $g, $g)); }
    imagefilter($im, IMG_FILTER_GAUSSIAN_BLUR);
    if ($tipo === 'png') imagepng($im, $file, 6); else imagejpeg($im, $file, 90);
    imagedestroy($im);
}

/** Carica una foto come il pannello (media_carica con da_server): nasce con le misure di questa versione. */
function v310_carica(string $nome, int $l, int $a, int $seme, string $tipo = 'jpg'): string {
    $tmp = sys_get_temp_dir() . '/' . $nome . '-' . bin2hex(random_bytes(3)) . '.' . $tipo;
    v310_foto($tmp, $l, $a, $seme, $tipo);
    $r = media_carica(['name' => $nome . '.' . $tipo, 'tmp_name' => $tmp, 'size' => filesize($tmp), 'error' => UPLOAD_ERR_OK, 'da_server' => true], 'pagine', 20);
    if (!empty($r['errore'])) { fwrite(STDERR, $r['errore'] . "\n"); exit(1); }
    return (string)$r['url'];
}

switch ($argv[2] ?? '') {
    case 'semina':
        $grande = v310_carica('v310-grande', 2400, 1600, 1);
        $tre = [v310_carica('v310-tre-a', 1440, 960, 2), v310_carica('v310-tre-b', 1440, 960, 3), v310_carica('v310-tre-c', 1440, 960, 4)];
        $mezza = v310_carica('v310-mezza', 1600, 1067, 5);
        $gal = [];
        for ($i = 0; $i < 8; $i++) $gal[] = ['immagine' => v310_carica('v310-galleria-' . $i, $i % 2 ? 1600 : 1440, 900, 10 + $i), 'alt' => 'Foto ' . ($i + 1), 'didascalia' => '', 'link' => ''];
        $ritr = [v310_carica('v310-ritratto-a', 1080, 1080, 20), v310_carica('v310-ritratto-b', 1080, 1080, 21), v310_carica('v310-ritratto-c', 1080, 1080, 22)];
        $logo = v310_carica('v310-logo', 600, 600, 30, 'png');
        // due foto "vecchie": nella cartella delle immagini a mano, senza misure né WebP
        $vdir = cms_uploads_dir() . '/2025/03';
        @mkdir($vdir, 0755, true);
        $vecchie = [];
        foreach ([['v310-vecchia-a.jpg', 1920, 1280, 40, 'jpg'], ['v310-vecchia-b.png', 1200, 800, 41, 'png'], ['v310-vecchia-c.jpg', 1920, 1280, 42, 'jpg']] as [$n, $l, $a, $s, $t]) {
            v310_foto("$vdir/$n", $l, $a, $s, $t); @chmod("$vdir/$n", 0644);
            $vecchie[] = rtrim(cms_uploads_url(), '/') . '/2025/03/' . $n;
        }
        $vecchie = array_map(fn($u) => preg_replace('~^' . preg_quote(cms_base(), '~') . '~', '', $u), $vecchie);
        db()->prepare('DELETE FROM ' . tbl('pages') . ' WHERE slug = ?')->execute(['v310-foto']);
        $id = contenuti_salva('pagine', 0, ['title' => 'Foto di prova', 'slug' => 'v310-foto', 'stato' => 'pubblicato', 'contenuto' => '']);
        $col = fn(array $w, $l = null) => ['id' => editor_id(), 'tipo' => 'colonna', 'impostazioni' => $l === null ? [] : ['larghezza' => $l], 'figli' => $w];
        $sez = fn(array $c, array $imp = []) => ['id' => editor_id(), 'tipo' => 'sezione', 'impostazioni' => $imp, 'figli' => $c];
        $img = fn(string $u, array $x = []) => editor_widget('immagine', ['immagine' => $u, 'alt' => 'Foto di prova'] + $x);
        $el = [
            editor_sezione([editor_widget('hero', ['titolo' => 'Il tuo sito, *leggero come una piuma.*', 'testo' => 'Foto nella misura giusta.', 'immagine' => $grande])]),
            $sez([$col([$img($tre[0])], ['d' => 33.33, 'm' => 100]), $col([$img($tre[1])], ['d' => 33.33, 'm' => 100]), $col([$img($tre[2])], ['d' => 33.33, 'm' => 100])]),
            $sez([$col([$img($mezza, ['larghezza' => ['d' => 50]])], ['d' => 50, 'm' => 100]), $col([editor_widget('testo', ['contenuto' => '<p>Una foto al cinquanta per cento della sua colonna.</p>'])], ['d' => 50, 'm' => 100])]),
            editor_sezione([editor_widget('galleria', ['immagini' => $gal])]),
            editor_sezione([editor_widget('squadra', ['voci' => [['immagine' => $ritr[0], 'nome' => 'Anna Rossi', 'ruolo' => 'Fondatrice'], ['immagine' => $ritr[1], 'nome' => 'Bruno Faro', 'ruolo' => 'Grafico'], ['immagine' => $ritr[2], 'nome' => 'Carla Neri', 'ruolo' => 'Fotografa']]])]),
            $sez([$col([$img($vecchie[0])], ['d' => 33.33, 'm' => 100]), $col([$img($vecchie[1])], ['d' => 33.33, 'm' => 100]), $col([$img($vecchie[2])], ['d' => 33.33, 'm' => 100])]),
        ];
        editor_salva($id, editor_valida(['elementi' => $el]), true, 'prova');
        require_once $dir . '/includes/design.php';
        design_salva(['sito' => ['logo' => $logo]], 'prova');
        $art = db()->query('SELECT id FROM ' . tbl('articles') . ' ORDER BY id LIMIT 3')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($art as $i => $a) db()->prepare('UPDATE ' . tbl('articles') . ' SET immagine_url = ? WHERE id = ?')->execute([[$grande, $tre[0], $mezza][$i] ?? $grande, $a]);
        $esci(['id' => $id, 'percorso' => '/v310-foto/', 'grande' => $grande, 'vecchie' => $vecchie, 'logo' => $logo, 'articoli' => count($art)]);
    case 'giro':
        if (!function_exists('vel_converti_giro')) $esci(['errore' => 'manca velocita-foto.php']);
        $st = vel_converti_stato();
        if (!$st['in_corso']) vel_converti_avvia();
        $esci(['giro' => vel_converti_giro((float)($argv[3] ?? 20)), 'stato' => vel_converti_stato()]);
    case 'stato':
        $esci(function_exists('vel_converti_stato') ? vel_converti_stato() : ['errore' => 'manca']);
    case 'htaccess':
        $u = (string)$argv[3];
        $esci(['righe' => vel_indirizzo_righe($u), 'esito' => vel_indirizzo_aggiorna($u)]);
    case 'indirizzo':
        $esci(['sito_url' => function_exists('cms_url_sito') ? cms_url_sito() : SITO_URL]);
    case 'invecchia':
        // le foto vecchie tornano come prima della conversione (senza misure né WebP) e il giro si spegne
        $vdir = cms_uploads_dir() . '/2025/03';
        $tolti = 0;
        foreach (glob($vdir . '/v310-vecchia-*') ?: [] as $f) if (!preg_match('/\.(jpg|png)$/', $f)) { @unlink($f); $tolti++; }
        if (function_exists('save_setting') && defined('VEL_GIRO_CHIAVE')) save_setting(VEL_GIRO_CHIAVE, '');
        $esci(['tolti' => $tolti, 'stato' => function_exists('vel_converti_stato') ? vel_converti_stato() : null]);
    case 'file':
        // i file accanto a una foto vecchia (per vedere che l'originale c'è ancora, uguale)
        $f = cms_uploads_dir() . '/2025/03/' . basename((string)($argv[3] ?? ''));
        $esci(['originale' => is_file($f) ? md5_file($f) : null, 'accanto' => array_map('basename', array_values(array_filter(glob($f . '.*') ?: [], 'is_file')))]);
    // per prove/attacchi-310-velocita.js: le funzioni chiamate con valori cattivi, senza toccare niente
    case 'righe':
        $esci(['righe' => vel_indirizzo_righe((string)$argv[3])]);
    case 'testo-htaccess':
        $esci(['testo' => vel_indirizzo_testo((string)file_get_contents($argv[3]), vel_indirizzo_righe((string)$argv[4]))]);
    case 'unisci':
        $_SERVER['HTTP_HOST'] = (string)($argv[4] ?? '127.0.0.1');
        $esci(['html' => vel_css_unisci((string)file_get_contents($argv[3]))]);
    case 'sizes-img':
        $esci(['sizes' => vel_sizes_img((string)$argv[3], 1600, false)]);
    case 'file-uploads':
        $esci(['file' => vel_file_uploads((string)$argv[3])]);
    case 'converti-uno':
        // una foto finta (file messo nella cartella delle immagini) passa dal giro: l'esito e i file accanto
        $f = cms_uploads_dir() . '/2025/03/' . basename((string)$argv[3]);
        $prima = is_file($f) ? md5_file($f) : null;
        vel_converti_avvia();
        $g = vel_converti_giro(10);
        $esci(['giro' => $g, 'uguale' => $prima !== null && is_file($f) && md5_file($f) === $prima, 'accanto' => array_map('basename', array_values(array_filter(glob($f . '.*') ?: [], 'is_file')))]);
    case 'articolo':
        $s = db()->query('SELECT slug FROM ' . tbl('articles') . " WHERE status <> 'draft' AND cestino IS NULL ORDER BY id LIMIT 1")->fetchColumn();
        $esci(['percorso' => $s ? '/' . $s . '/' : '']);
    case 'pulisci':
        db()->prepare('DELETE FROM ' . tbl('pages') . ' WHERE slug = ?')->execute(['v310-foto']);
        $esci(['ok' => true]);
}
fwrite(STDERR, "comando sconosciuto\n"); exit(2);
