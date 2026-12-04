<?php
// Comandi da riga di comando per prova-seo-265.js e per il gruppo 81 degli attacchi (prove/attacchi-seo-265.js). Stampa JSON.
// uso: php prove/seo265-cli.php <cartella CMS> <comando> [argomenti]
//   articolo <slug> <titolo> <html> [tipo] [pillar_ref] [tldr] [kw]   un articolo pubblicato (ieri), testo HTML; stampa id
//   pagina <slug> <titolo> <tldr> <widget json>   una pagina dell'editor: un'Apertura (h1) e poi una sezione per widget [[tipo, imp]]
//   pagina-classica <slug> <titolo> <html> [robots]   una pagina scritta nella scheda (html)
//   redirect <da> <a>              un redirect 301 esatto
//   citabilita <html> [kw]         seo_analisi_moderna su quel testo: le voci cit_* e il punteggio con e senza
//   impostazione <chiave> [v]      legge (o scrive) un'impostazione
//   seo <gruppo> <json>            seo_salva (come dal pannello)
//   cfg <gruppo>                   seo_cfg()[gruppo]
//   salute                         sl_analisi(): i numeri e gli elenchi in breve
//   campo <tab> <id> <colonna>     il valore di una colonna (per vedere "Correggi tutti")
//   ai                             le righe di seo_ai
//   ai-registra <ua> <referer> <percorso> [utm]   seo_ai_registra con quei valori (come una visita)
//   da-aggiornare                  seo_c_da_aggiornare()
//   pulisci                        toglie contenuti "s265-*", redirect, impostazioni e righe della prova
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = $argv[1];
require $dir . '/includes/config.php';
require_once $dir . '/includes/sito-seo.php';
require_once $dir . '/includes/contenuti.php';
require_once $dir . '/includes/editor-controlli.php';
require_once $dir . '/includes/editor.php';
require_once $dir . '/includes/seo.php';
require_once $dir . '/includes/seo-contenuti.php';
require_once $dir . '/includes/menu-nav.php';
require_once $dir . '/sito/viste.php';
if (is_file($dir . '/includes/pagine-pronte.php')) require_once $dir . '/includes/pagine-pronte.php';
if (is_file($dir . '/includes/seo-link-salute.php')) require_once $dir . '/includes/seo-link-salute.php';
if (is_file($dir . '/includes/seo-ai.php')) require_once $dir . '/includes/seo-ai.php';
editor_carica_widget_esterni();
sito_schema_aggiorna();
if (function_exists('seo_c_installa')) seo_c_installa(true);
$cmd = $argv[2] ?? '';
$esci = function ($x) { echo json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; exit; };
$svuota = function () { if (function_exists('pp_svuota')) pp_svuota('prova 265'); };
switch ($cmd) {
    case 'articolo':
        $slug = $argv[3];
        db()->prepare('DELETE FROM ' . tbl('articles') . ' WHERE slug = ?')->execute([$slug]);
        $id = contenuti_salva('articoli', 0, ['title' => $argv[4], 'slug' => $slug, 'stato' => 'pubblicato', 'data' => date('Y-m-d', strtotime('-1 day')), 'ora' => '09:00',
            'contenuto' => $argv[5], 'content_format' => 'html', 'type' => $argv[6] ?? 'cluster', 'pillar_ref' => $argv[7] ?? '', 'tldr' => $argv[8] ?? '', 'keyword_target' => $argv[9] ?? '',
            'meta_description' => 'Descrizione di prova di ' . $argv[4] . ': cosa trovi in questo articolo e perché ti serve davvero.'], 'prova');
        $svuota();
        $esci(['id' => $id, 'percorso' => '/' . $slug . '/']);
    case 'pagina':
        $slug = $argv[3];
        db()->prepare('DELETE FROM ' . tbl('pages') . ' WHERE slug = ?')->execute([$slug]);
        $id = contenuti_salva('pagine', 0, ['title' => $argv[4], 'slug' => $slug, 'stato' => 'pubblicato', 'contenuto' => '', 'tldr' => $argv[5],
            'seo_description' => 'Una descrizione completa per Google della pagina ' . $argv[4] . ', per la prova della versione 2.65.0.'], 'prova');
        $sez = [editor_sezione([editor_widget('titolo', ['titolo' => $argv[4], 'livello' => 'h1'])])];
        foreach ((array)json_decode($argv[6] ?? '[]', true) as [$tipo, $imp]) $sez[] = editor_sezione([editor_widget($tipo, (array)$imp)]);
        editor_salva($id, editor_valida(['elementi' => $sez]), true, 'prova', '', 'pagine');
        $svuota();
        $esci(['id' => $id, 'percorso' => '/' . $slug . '/']);
    case 'pagina-classica':
        $slug = $argv[3];
        db()->prepare('DELETE FROM ' . tbl('pages') . ' WHERE slug = ?')->execute([$slug]);
        $id = contenuti_salva('pagine', 0, ['title' => $argv[4], 'slug' => $slug, 'stato' => 'pubblicato', 'contenuto' => $argv[5], 'robots' => $argv[6] ?? 'index',
            'seo_description' => 'Una descrizione completa per Google della pagina ' . $argv[4] . ', per la prova della versione 2.65.0.'], 'prova');
        $svuota();
        $esci(['id' => $id, 'percorso' => '/' . $slug . '/']);
    case 'redirect':
        db()->prepare('INSERT INTO ' . tbl('redirect') . " (da, a, codice, confronto, attivo, origine) VALUES (?, ?, 301, 'exact', 1, 'manuale') ON DUPLICATE KEY UPDATE a = VALUES(a), attivo = 1")->execute([$argv[3], $argv[4]]);
        $svuota();
        $esci(['ok' => true]);
    case 'citabilita':
        $c = ['title' => 'Prova', 'seo_title' => 'Prova di citabilità', 'slug' => 'prova', 'contenuto' => $argv[3], 'content_format' => 'html', 'keyword_target' => $argv[4] ?? '', 'tipo_contenuto' => 'articoli'];
        $a = seo_analisi_moderna($c);
        $cit = []; $tot = 0; $preso = 0.0;
        foreach ($a['voci'] as $v) {
            if (str_starts_with($v['chiave'], 'cit_')) { $cit[$v['chiave']] = [$v['stato'], $v['testo'], $v['peso']]; continue; }
            $tot += $v['peso']; $preso += $v['stato'] === 'ok' ? $v['peso'] : ($v['stato'] === 'attenzione' ? $v['peso'] / 2 : 0);
        }
        $esci(['cit' => $cit, 'punteggio' => $a['punteggio'], 'senza_cit' => $tot ? (int)round($preso / $tot * 100) : 0, 'totale' => $a['totale']]);
    case 'impostazione':
        if (isset($argv[4])) save_setting($argv[3], $argv[4]);
        $esci(['valore' => get_setting($argv[3], null)]);
    case 'seo':
        seo_salva($argv[3], (array)json_decode($argv[4], true));
        $svuota();
        $esci(['ok' => true, 'cfg' => seo_cfg()[$argv[3]]]);
    case 'cfg':
        $esci(seo_cfg()[$argv[3]] ?? null);
    case 'salute':
        $an = sl_analisi();
        $esci(['contenuti' => $an['contenuti'], 'rotti' => array_map(fn($r) => [$r['percorso'], $r['link'], $r['bozza']], $an['rotti']),
            'redirect' => array_map(fn($r) => [$r['percorso'], $r['da'], $r['a']], $an['redirect']), 'orfane' => array_column($an['orfane'], 'percorso'),
            'ancore' => array_map(fn($r) => [$r['percorso'], $r['testo']], $an['ancore']), 'esterni' => array_map(fn($p) => array_keys($p), $an['esterni']), 'entrata' => $an['entrata']]);
    case 'campo':
        $st = db()->prepare('SELECT `' . preg_replace('/[^a-z_]/', '', $argv[5]) . '` FROM ' . tbl($argv[3] === 'pages' ? 'pages' : 'articles') . ' WHERE id = ?');
        $st->execute([(int)$argv[4]]);
        $esci(['valore' => (string)$st->fetchColumn()]);
    case 'ai':
        $esci(seo_ai_pronto() ? db()->query('SELECT giorno, tipo, nome, conteggio, pagina FROM ' . tbl('seo_ai') . ' ORDER BY tipo, nome')->fetchAll() : []);
    case 'ai-registra':
        $_SERVER['HTTP_USER_AGENT'] = $argv[3]; $_SERVER['HTTP_REFERER'] = $argv[4]; $_SERVER['REQUEST_METHOD'] = 'GET';
        $_GET = isset($argv[6]) ? ['utm_source' => $argv[6]] : [];
        seo_ai_registra($argv[5], 200);
        $esci(['ok' => true]);
    case 'da-aggiornare':
        $esci(seo_c_da_aggiornare());
    case 'pulisci':
        db()->exec('DELETE FROM ' . tbl('articles') . " WHERE slug LIKE 's265-%'");
        db()->exec('DELETE FROM ' . tbl('pages') . " WHERE slug LIKE 's265-%'");
        db()->exec('DELETE FROM ' . tbl('redirect') . " WHERE da LIKE '/s265-%'");
        db()->exec('DELETE FROM ' . tbl('settings') . " WHERE setting_key IN ('argomenti_riquadro', 'seo_link_esterni', 'seo_link_volte', 'seo_ai_spento')");
        if (function_exists('seo_ai_pronto') && seo_ai_pronto()) db()->exec('DELETE FROM ' . tbl('seo_ai'));
        seo_salva('aeo', ['in_breve_editor' => 0]);
        seo_salva('llms', ['markdown' => 1, 'full' => 1]);
        seo_salva('sitemap', ['video' => 1]);
        $vuoti = ['nome_legale' => '', 'piva' => ''];
        if (defined('SEO_AEO_PROFILI')) foreach (array_keys(SEO_AEO_PROFILI) as $k) $vuoti[$k] = '';
        seo_salva('org', $vuoti);
        $svuota();
        $esci(['ok' => true]);
}
$esci(['errore' => 'comando sconosciuto']);
