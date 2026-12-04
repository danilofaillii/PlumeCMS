<?php
// Comandi da riga di comando per prova-seo-263.js e per il gruppo 79 degli attacchi (prove/attacchi-seo-263.js). Stampa JSON.
// uso: php prove/seo263-cli.php <cartella CMS> <comando> [argomenti]
//   singole                     una pagina pubblicata per ogni widget (/w263-<tipo>/) e per ogni disposizione dell'Apertura
//                               (/h263-<id>/), con i valori di partenza; stampa l'elenco dei percorsi (per le foto)
//   pagina <slug> <tipo...>     una pagina pubblicata con quei widget, uno per sezione; stampa id e percorso
//   pp <0|1> [eta]              accende o spegne le pagine pronte (come dal pannello)
//   fogli <0|1>                 accende o spegne i fogli leggeri
//   svuota                      pp_svuota()
//   stato                       stato.json, numeri, file della generazione corrente
//   file-pronti                 i file .html della generazione corrente (percorsi sul disco)
//   titolo <slug> <titolo>      cambia il titolo di una pagina con contenuti_salva (come la scheda del pannello: NON passa da csrf_ok)
//   impostazione <chiave> [v]   legge (o scrive) un'impostazione
//   fonts [famiglia]            senza: il carattere dei testi di oggi; con: lo Stile del sito usa quel carattere di Google per i testi (design_salva)
//   orari <slug>                una pagina con il widget Orari aperto adesso fino a fra due minuti (per pp_scade)
//   apertura <slug> <disp>      una pagina pubblicata con l'Apertura in quella disposizione, un Testo, un Riquadro con icona e un Pulsante
//   testo <slug> <html>         una pagina pubblicata con un widget Testo con quel contenuto
//   ga4 <id|''>                 il codice di Google Analytics in SEO e AEO (ogni pagina ha uno script in linea con il nonce)
//   mappa                       controlla che SITO_CSS_APERTURE (includes/sito-css.php) copra tutte le disposizioni con il loro foglio
//   testa <percorso> [variante] la testa del file pronto di quell'indirizzo (percorso intero, con la cartella; variante w0a0)
//   pulisci [caratteri]         (con caratteri: anche i caratteri scaricati) toglie pagine "w263-*", "h263-*", "s263-*", impostazioni della prova
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = $argv[1];
require $dir . '/includes/config.php';
require_once $dir . '/includes/sito-seo.php';
require_once $dir . '/includes/contenuti.php';
require_once $dir . '/includes/editor-controlli.php';
require_once $dir . '/includes/editor.php';
require_once $dir . '/includes/pagine-pronte.php';
editor_carica_widget_esterni();
$cmd = $argv[2] ?? '';
$esci = function ($x) { echo json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; exit; };
$pagina = function (string $slug, string $titolo, array $sezioni): array {
    db()->prepare('DELETE FROM ' . tbl('pages') . ' WHERE slug = ?')->execute([$slug]);
    $id = contenuti_salva('pagine', 0, ['title' => $titolo, 'slug' => $slug, 'stato' => 'pubblicato', 'contenuto' => '']);
    editor_salva($id, editor_valida(['elementi' => $sezioni]), true, 'prova');
    return ['id' => $id, 'percorso' => '/' . $slug . '/'];
};
switch ($cmd) {
    case 'singole':
        $out = [];
        $tipi = array_values(array_diff(array_keys(editor_definizioni()), ['sezione', 'colonna']));
        foreach ($tipi as $t) {
            $slug = 'w263-' . str_replace('_', '-', $t);
            $out[] = $pagina($slug, 'Widget ' . $t, [editor_sezione([editor_widget('titolo', ['titolo' => 'Widget ' . $t])]), editor_sezione([editor_widget($t)])])['percorso'];
        }
        foreach (array_keys(EDITOR_HERO_DISPOSIZIONI) as $d) {
            $out[] = $pagina('h263-' . $d, 'Apertura ' . $d, [editor_sezione([editor_widget('hero', ['disposizione' => $d, 'titolo' => 'Il tuo sito, *leggero* come una piuma.'])]), editor_sezione([editor_widget('testo', ['contenuto' => '<p>Testo sotto l\'apertura.</p>'])])])['percorso'];
        }
        pp_svuota('prova: pagine singole');
        $esci($out);
    case 'pagina':
        $slug = $argv[3];
        $sez = array_map(fn($t) => editor_sezione([editor_widget($t)]), array_slice($argv, 4));
        $r = $pagina($slug, 'Pagina ' . $slug, $sez);
        pp_svuota('prova: pagina');
        $esci($r);
    case 'pp':
        pp_cfg_salva(($argv[3] ?? '1') === '1', (int)($argv[4] ?? PP_ETA_PARTENZA));
        $esci(pp_cfg());
    case 'fogli':
        save_setting('fogli_leggeri', ($argv[3] ?? '1') === '1' ? '1' : '0');
        pp_svuota('prova: fogli');
        $esci(['fogli_leggeri' => get_setting('fogli_leggeri')]);
    case 'svuota':
        pp_svuota('prova');
        $esci(pp_stato(true));
    case 'stato':
        $esci(['stato' => pp_stato(true), 'numeri' => pp_numeri(1)]);
    case 'file-pronti':
        $s = pp_stato(true);
        $f = $s ? (glob(pp_dir() . '/g-' . $s['g'] . '/*/*.html') ?: []) : [];
        $esci($f);
    case 'titolo':
        $st = db()->prepare('SELECT id FROM ' . tbl('pages') . ' WHERE slug = ?'); $st->execute([$argv[3]]);
        $id = (int)$st->fetchColumn();
        db()->prepare('UPDATE ' . tbl('pages') . ' SET title = ? WHERE id = ?')->execute([$argv[4], $id]);
        $esci(['id' => $id]);
    case 'impostazione':
        if (isset($argv[4])) save_setting($argv[3], $argv[4]);
        $esci([$argv[3] => get_setting($argv[3])]);
    case 'fonts':
        require_once $dir . '/includes/design.php';
        $v = design_valori();
        if (!isset($argv[3])) $esci(['famiglia' => $v['font']['sistema']['testo']['famiglia'] ?? '']);
        $v['font']['sistema']['testo']['famiglia'] = $argv[3];
        if (function_exists('design_salva')) design_salva($v); else save_setting('design_sito', json_encode($v));
        pp_svuota('prova: caratteri');
        require_once $dir . '/includes/design.php';
        $esci(['link' => design_google_link()]);
    case 'orari':
        $slug = $argv[3];
        $ora = new DateTimeImmutable('now');
        $chiude = $ora->modify('+2 minutes');
        $g = ['lun', 'mar', 'mer', 'gio', 'ven', 'sab', 'dom'][(int)$ora->format('N') - 1];
        $orari = [$g => $ora->format('H:i') === '23:59' ? '00:00-23:59' : '00:00-' . $chiude->format('H:i')];
        $r = $pagina($slug, 'Orari di prova', [editor_sezione([editor_widget('orari', $orari)])]);
        pp_svuota('prova: orari');
        $esci($r + ['chiude' => $chiude->format('H:i')]);
    case 'apertura':
        $r = $pagina($argv[3], 'Apertura ' . $argv[4], [editor_sezione([editor_widget('hero', ['disposizione' => $argv[4], 'titolo' => 'Il tuo sito, *leggero* come una piuma.'])]), editor_sezione([editor_widget('testo', ['contenuto' => '<p>Testo sotto l\'apertura.</p>'])]), editor_sezione([editor_widget('riquadro_icona')]), editor_sezione([editor_widget('pulsante')])]);
        pp_svuota('prova: apertura');
        $esci($r);
    case 'testo':
        $r = $pagina($argv[3], 'Testo ' . $argv[3], [editor_sezione([editor_widget('testo', ['contenuto' => $argv[4]])])]);
        pp_svuota('prova: testo');
        $esci($r);
    case 'ga4':
        require_once $dir . '/includes/seo.php';
        seo_salva('analisi', ['ga4' => (string)($argv[3] ?? '')]);
        pp_svuota('prova: ga4');
        $esci(['ga4' => seo_cfg(true)['analisi']['ga4']]);
    case 'mappa':
        require_once $dir . '/includes/sito-css.php';
        $mancano = []; $fuori = [];
        foreach (array_keys(EDITOR_HERO_DISPOSIZIONI) as $d) {
            if ($d === 'classica') continue;
            $f = null;
            foreach (SITO_CSS_APERTURE as $file => $ids) if (in_array($d, $ids, true)) $f = $file;
            if ($f === null) { $mancano[] = $d; continue; }
            if (!str_contains((string)@file_get_contents($dir . '/sito/assets/' . $f), '.ed-hero-' . $d)) $fuori[] = $d . ' in ' . $f;
        }
        $file = array_map('basename', glob($dir . '/sito/assets/hero-?.css') ?: []);
        $esci(['mancano' => $mancano, 'fuori' => $fuori, 'file' => $file, 'mappa' => array_keys(SITO_CSS_APERTURE)]);
    case 'testa':
        $s = pp_stato(true);
        if (!$s) $esci(null);
        $o = strtolower((string)preg_replace('~^(https?://[^/]+).*$~i', '$1', cms_url_sito()));
        $f = pp_file($s, $o, $argv[3], $argv[4] ?? 'w0a0');
        $g = @file_get_contents($f);
        if ($g === false) $esci(null);
        $esci(json_decode(substr($g, 0, (int)strpos($g, "\n")), true));
    case 'pulisci':
        db()->exec('DELETE FROM ' . tbl('pages') . " WHERE slug LIKE 'w263-%' OR slug LIKE 'h263-%' OR slug LIKE 's263-%'");
        if (($argv[3] ?? '') === 'caratteri') { require_once $dir . '/includes/caratteri.php'; caratteri_togli(); }
        pp_svuota('prova: pulizia');
        $esci(['ok' => true]);
}
$esci(['errore' => 'comando sconosciuto']);
