<?php
/**
 * Le pagine del sito: ogni funzione restituisce l'HTML del suo pezzo.
 * Stessa grafica e stesse classi del CSS in assets/sito.css.
 */

define('SITO_ASSET', cms_base() . '/sito/assets/');   // gli asset del sito, dalla cartella del CMS
define('SITO_U', cms_uploads_url());                   // le immagini caricate
// 3.16.0: le parole fisse passano da lt() (includes/lingue.php); senza quel file restano in italiano.
if (!function_exists('lt') && is_file(dirname(__DIR__) . '/includes/lingue.php')) require_once dirname(__DIR__) . '/includes/lingue.php';
if (!function_exists('lt')) {
    function lt(string $s, array $sost = []): string { foreach ($sost as $k => $v) $s = str_replace('{' . $k . '}', (string)$v, $s); return $s; }
}
/** "newsletter Novità", oppure solo "newsletter": il nome con cui il sito chiama la sua newsletter. */
function sito_newsletter_nome(): string {
    $n = trim((string)cms_impostazione('newsletter_nome', ''));
    return $n !== '' ? "newsletter $n" : 'newsletter';
}

/** Le voci della testata fissa (quando non c'è un modello di header): dal modulo del sito, altrimenti Home e blog. */
function sito_menu_fisso(): array {
    if (function_exists('lingue_attive') && lingue_attive() && !lingue_qui_principale()) { // 3.16.0: la testata fissa nella lingua della pagina
        $bq = lingue_blog_qui();
        return (array)cms_filtro('sito_menu', array_filter([[lt('Home'), lingue_home_qui()], $bq ? [lt('Blog'), $bq] : null]));
    }
    return (array)cms_filtro('sito_menu', array_filter([['Home', '/'], SITO_PAGINA_BLOG !== '' ? ['Blog', SITO_PAGINA_BLOG] : null]));
}
/** Le categorie offerte come filtri in testa al blog: dal modulo del sito, altrimenti nessuna. */
function sito_filtri_blog(): array {
    return (array)cms_filtro('blog_filtri', []);
}
// design: lo Stile del sito (variabili globali, tipografia, pulsanti...) entra nel <head> dopo sito.css.
require_once dirname(__DIR__) . '/includes/design.php';
// temi: il tema attivo (CSS, viste). Il suo PHP gira solo se il sito pubblico lo avvia (temi_avvia_sito in sito/index.php).
require_once dirname(__DIR__) . '/includes/temi.php';

function sito_versione_asset(string $f): string {
    $p = __DIR__ . '/assets/' . $f;
    return SITO_ASSET . $f . (is_file($p) ? '?v=' . filemtime($p) : '');
}

/** I popup attivi per questa pagina (genere e percorso li mette il front controller). */
function vista_popup(): string {
    if (empty($GLOBALS['sito_percorso']) || !empty($GLOBALS['sito_senza_popup'])) return '';
    require_once dirname(__DIR__) . '/includes/popup.php';
    return popup_html(popup_per($GLOBALS['sito_percorso'], (string)($GLOBALS['sito_genere'] ?? 'altro')), $GLOBALS['sito_percorso']);
}

/**
 * 2.0.0: le righe che accompagnano og:image quando l'immagine sta nei Media del sito: misure, tipo e testo alternativo.
 * LinkedIn e Facebook le usano per mostrare l'anteprima già alla prima lettura. Un'immagine di un altro sito: niente righe.
 */
function vista_og_immagine_dati(string $url, string $alt): array {
    $base = (string)parse_url(cms_uploads_url(), PHP_URL_PATH);
    $percorso = (string)parse_url($url, PHP_URL_PATH);
    $host = (string)parse_url($url, PHP_URL_HOST);
    if ($host !== '' && $host !== (string)parse_url(cms_url_sito(), PHP_URL_HOST)) return [];
    if ($base === '' || !str_starts_with($percorso, rtrim($base, '/') . '/') || str_contains($percorso, '..')) return [];
    $f = cms_uploads_dir() . substr(rawurldecode($percorso), strlen(rtrim($base, '/')));
    $d = is_file($f) ? @getimagesize($f) : false;
    if (!$d || empty($d[0]) || empty($d['mime'])) return [];
    return ['og:image:width' => (string)$d[0], 'og:image:height' => (string)$d[1], 'og:image:type' => (string)$d['mime']] + ($alt !== '' ? ['og:image:alt' => $alt] : []);
}

/** La pagina intera: testa con i metadati, intestazione, contenuto, piede. */
function vista_pagina(array $meta, string $corpo, string $jsonld = '', string $attivo = ''): string {
    $righe = ['<title>' . h($meta['titolo']) . '</title>'];
    if ($meta['descrizione'] !== '') $righe[] = '<meta name="description" content="' . h($meta['descrizione']) . '">';
    $righe[] = '<meta name="robots" content="' . sito_robots_meta($meta['robots']) . '">';
    if ($meta['canonical'] !== '') $righe[] = '<link rel="canonical" href="' . h($meta['canonical']) . '">';
    // 3.16.0: hreflang di ogni traduzione, x-default e og:locale:alternate (sito in più lingue); con una lingua sola niente.
    if (function_exists('lingue_testa')) foreach (lingue_testa() as $rigaLingua) $righe[] = $rigaLingua;
    foreach ($meta['og'] as $k => $v) {
        // 2.0.0: Facebook, WhatsApp e LinkedIn vogliono l'indirizzo intero dell'immagine: uno relativo (/uploads/..., come
        // lo dà Scegli dai Media) prende l'origine del sito davanti.
        // L'origine viene dall'indirizzo del sito salvato, non dall'intestazione Host della richiesta.
        if ($k === 'og:image' && is_string($v) && str_starts_with($v, '/') && !str_starts_with($v, '//')) {
            $u = parse_url(cms_url_sito());
            if (!empty($u['host'])) $v = ($u['scheme'] ?? 'https') . '://' . $u['host'] . (!empty($u['port']) ? ':' . $u['port'] : '') . $v;
        }
        // 2.0.3: le barre doppie nel percorso (https://sito.it//uploads/..., un indirizzo incollato a pezzi) diventano una.
        if ($k === 'og:image' && is_string($v)) $v = (string)preg_replace('~(?<!:)/{2,}~', '/', $v);
        $righe[] = '<meta property="' . $k . '" content="' . h((string)$v) . '">';
        if ($k === 'og:image' && is_string($v) && $v !== '') {
            // 2.0.3: come fanno i siti che i social leggono bene (WordPress con Yoast): anche secure_url e l'immagine per X.
            if (str_starts_with($v, 'https://')) $righe[] = '<meta property="og:image:secure_url" content="' . h($v) . '">';
            foreach (vista_og_immagine_dati($v, (string)($meta['og']['og:title'] ?? '')) as $kk => $vv) $righe[] = '<meta property="' . $kk . '" content="' . h($vv) . '">';
            $ogImmagine = $v;
        }
    }
    if (!empty($meta['og']['og:title'])) {
        $righe[] = '<meta name="twitter:card" content="summary_large_image">';
        if (!empty($ogImmagine)) $righe[] = '<meta name="twitter:image" content="' . h($ogImmagine) . '">';
    }
    $menu = '';
    foreach (sito_menu_fisso() as [$nome, $href]) {
        $menu .= '<a href="' . $href . '"' . ($attivo === $href ? ' aria-current="page"' : '') . '>' . h($nome) . '</a>';
    }
    $menuMobile = '';
    foreach (sito_menu_fisso() as [$nome, $href]) $menuMobile .= '<a href="' . $href . '">' . h($nome) . '</a>';
    // modelli: header e footer dal Theme Builder (includes/modelli.php). Senza modelli, la testata e il piede scritti qui.
    $GLOBALS['sito_attivo'] = $attivo;
    [$testata, $piede, $cssModelli] = vista_header_footer($menu, $menuMobile);
    if (function_exists('lingue_testata')) $testata = lingue_testata($testata); // 3.16.0: il selettore delle lingue sopra la testata, se acceso
    // 1.8.0: la firma sotto il piede ("Un nuovo sito plumeCMS"), che si cambia o si spegne in Impostazioni.
    require_once dirname(__DIR__) . '/includes/firma.php';
    // 3.1.0 (pacchetto B): la riga dei dati dell'attività (P. IVA, indirizzo, telefono, privacy e cookie) prima della firma.
    if (!function_exists('attivita_piede_html') && is_file(dirname(__DIR__) . '/includes/attivita-piede.php')) require_once dirname(__DIR__) . '/includes/attivita-piede.php';
    if (function_exists('attivita_piede_html')) $piede .= attivita_piede_html($piede);
    $piede .= firma_html();

    $testa = '<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="cms-base" content="' . h(cms_base()) . '">
<meta name="theme-color" content="' . design_theme_color() . '">
' . implode("\n", $righe) . '
<link rel="preload" href="' . SITO_ASSET . 'font/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="' . sito_versione_asset('sito.css') . '">
<link rel="stylesheet" href="' . sito_versione_asset('tema.css') . '">
' . (function_exists('temi_css_link') && ($tl = temi_css_link()) !== '' ? $tl . "\n" : '') . design_head() . $cssModelli . '
' . vista_favicon() . '
<link rel="alternate" type="application/rss+xml" title="' . h(SITO_NOME) . '" href="' . SITO_URL . (function_exists('lingue_attive') && lingue_attive() ? lingue_prefisso() : '') . '/feed/">
' . $jsonld;
    $popup = vista_popup();
    // 2.38.1: i fogli e gli script dei widget dei modelli (header, footer, "Aggiungi sempre alla fine") e dei popup.
    // Prima li caricava solo la pagina per il suo contenuto: un Riquadro con immagine nel riquadro di fine articolo
    // usciva senza il suo stile (foto sopra e larga quanto tutto invece che a sinistra). Si aggiungono solo quelli
    // che la pagina non ha già; la pagina che non ne ha bisogno esce identica.
    [$testa, $piede] = vista_asset_modelli($testa, $testata . $corpo . $popup . $piede, $piede);
    // temi: un tema può ridisegnare la pagina intera (viste/documento.php) con i pezzi già pronti.
    $doc = vista_tema('documento', ['testa' => $testa, 'testata' => $testata, 'corpo' => $corpo, 'piede' => $piede, 'popup' => $popup, 'meta' => $meta]);
    if ($doc !== null) return $doc;

    // 2.0.3: il prefisso di Open Graph sul tag html, come lo scrivono i siti che i social leggono senza problemi.
    return '<!DOCTYPE html>
<html lang="' . (function_exists('lingue_html_lang') ? h(lingue_html_lang()) : 'it') . '" prefix="og: https://ogp.me/ns#">
<head>
' . $testa . '
</head>
<body>
<a class="salta" href="#contenuto">' . h(function_exists('lt') ? lt('Vai al contenuto') : 'Vai al contenuto') . '</a>
' . $testata . '
<main id="contenuto">' . $corpo . '</main>' . $popup . '
' . $piede . '
</body>
</html>';
}

/**
 * 2.38.1: i fogli e gli script dei widget presenti nella pagina intera ($tutto: testata, contenuto, popup, piede) che la
 * testa non carica ancora. I fogli vanno in fondo alla testa, dopo quelli del sito, del tema e del contenuto (come per
 * le pagine dell'editor: il CSS dei singoli elementi, scritto nei <style>, vince sempre per specificità); gli script e
 * editor-pagina.js (video, animazioni, sticky) in fondo al piede. Ritorna [testa, piede].
 */
function vista_asset_modelli(string $testa, string $tutto, string $piede): array {
    // 3.8.0: il pannello del telefono (menu del widget e menu classico) chiude dopo una scelta e scorre dentro lo schermo.
    if (str_contains($tutto, 'class="mn-h-pannello"') || str_contains($tutto, '<details class="menu">')) {
        $src = sito_versione_asset('menu-telefono.js');
        if (!str_contains($testa . $tutto . $piede, 'src="' . $src . '"')) $piede .= '<script src="' . $src . '" defer></script>';
    }
    if (!function_exists('editor_asset_pagina') || !str_contains($tutto, 'ed-w-') && !str_contains($tutto, 'data-ed-hero-js')) return [$testa, $piede];
    $asset = editor_asset_pagina($tutto);
    $gia = $testa . $tutto;
    foreach ((array)($asset['css'] ?? []) as $f) {
        $href = sito_versione_asset($f);
        if (!str_contains($gia, 'href="' . $href . '"')) $testa .= "\n" . '<link rel="stylesheet" href="' . $href . '">';
    }
    $js = (array)($asset['js'] ?? []);
    if (function_exists('editor_serve_script') && editor_serve_script($tutto)) $js[] = 'editor-pagina.js';
    foreach ($js as $f) {
        $src = sito_versione_asset($f);
        if (!str_contains($gia . $piede, 'src="' . $src . '"')) $piede .= '<script src="' . $src . '" defer></script>';
    }
    return [$testa, $piede];
}

/** temi: la vista del tema attivo, se ne ha una con questo nome (includes/temi.php), altrimenti null. */
function vista_tema(string $nome, array $variabili = []): ?string {
    return function_exists('temi_vista') ? temi_vista($nome, $variabili) : null;
}

/**
 * modelli: la testata e il piede della pagina. Dal Theme Builder (includes/modelli.php) se c'è un modello,
 * altrimenti quelli scritti qui, identici a prima. Ritorna [testata, piede, <style> con il CSS dei modelli].
 */
function vista_header_footer(string $menu, string $menuMobile): array {
    // La testata e il piede fissi: dal modulo del sito, altrimenti una versione essenziale con il nome del sito.
    $fissi = cms_filtro('testata_fissa', null, $menu, $menuMobile);
    if (is_array($fissi) && count($fissi) === 2) {
        [$testata, $piede] = $fissi;
    } else {
        $nome = h((string)cms_impostazione('sito_nome', CMS_NOME)); $sotto = h((string)cms_impostazione('sito_sottotitolo', ''));
        $testata = '<header class="top"><div class="wrap"><a class="marchio" href="' . (function_exists('lingue_attive') && lingue_attive() ? lingue_home_qui() : '/') . '"><b>' . mb_strtoupper($nome) . '</b>' . ($sotto !== '' ? '<small>' . mb_strtoupper($sotto) . '</small>' : '') . '</a>'
            . '<nav class="nav" aria-label="' . h(lt('Principale')) . '">' . $menu . '</nav><details class="menu"><summary>' . h(lt('Menu')) . '</summary><nav aria-label="' . h(lt('Principale')) . '">' . $menuMobile . '</nav></details></div></header>';
        $piede = '<footer class="piede"><div class="wrap"><div><a class="marchio" href="' . (function_exists('lingue_attive') && lingue_attive() ? lingue_home_qui() : '/') . '"><b>' . mb_strtoupper($nome) . '</b></a><p>' . h((string)cms_impostazione('sito_frase', '')) . '</p></div></div></footer>';
    }
    $css = '';
    if (is_file(dirname(__DIR__) . '/includes/modelli.php')) {
        require_once dirname(__DIR__) . '/includes/modelli.php';
        $h = modelli_header_per();
        $f = modelli_footer_per();
        if ($h !== null) { $testata = $h[0]; $css .= $h[1]; }
        if ($f !== null) { $piede = $f[0]; $css .= $f[1]; }
    }
    return [$testata, $piede, $css !== '' ? '<style id="ed-css-tema">' . str_replace('</', '<\\/', $css) . '</style>' : ''];
}

// ------------------------------------------------------------
// Schede e paginazione
// ------------------------------------------------------------

function vista_scheda(array $a): string {
    // 3.5.1: la ricerca del sito trova anche le pagine (e i termini del glossario): la stessa scheda, senza categoria e senza data.
    if (($a['tipo'] ?? 'post') !== 'post') {
        return '<a class="card" href="' . h($a['percorso']) . '"><span class="card-meta">' . ($a['tipo'] === 'glossario' ? 'Glossario' : h(lt('Pagina')))
            . '</span><span class="card-titolo">' . h($a['titolo']) . '</span></a>';
    }
    $cat = $a['categorie'][0] ?? '';
    $nome = $cat !== '' ? (sito_categorie()[$cat]['name'] ?? '') : '';
    $meta = ($a['pillar'] ? '<b>Pillar</b> · ' : '') . h($nome) . ($nome !== '' ? ' · ' : '') . sito_data_estesa($a['data']);
    return '<a class="card' . ($a['pillar'] ? ' card-pillar' : '') . '" href="' . h($a['percorso']) . '"><span class="card-meta">' . $meta
        . '</span><span class="card-titolo">' . h($a['titolo']) . '</span></a>';
}

function vista_griglia(array $articoli): string {
    if (!$articoli) return '<p class="vuoto">' . h(lt('Qui non ci sono ancora articoli.')) . '</p>';
    return '<div class="griglia">' . implode('', array_map('vista_scheda', $articoli)) . '</div>';
}

/** Paginazione: /base/, /base/page/2/, ... */
function vista_paginazione(string $base, int $pagina, int $totale): string {
    // 3.1.0 (pacchetto D): "Precedenti", "Successivi" e i numeri anche con tante pagine (includes/seo310-sito.php).
    if (function_exists('seo310_paginazione')) return seo310_paginazione($base, $pagina, $totale);
    if ($totale < 2) return '';
    $out = '';
    for ($n = 1; $n <= $totale; $n++) {
        $out .= $n === $pagina ? '<span aria-current="page">' . $n . '</span>' : '<a href="' . h(sito_paginato($base, $n)) . '">' . $n . '</a>';
    }
    return '<nav class="paginazione" aria-label="' . h(lt('Pagine')) . '">' . $out . '</nav>';
}

function vista_testa_sezione(string $occhiello, string $titolo, string $intro = ''): string {
    return '<span class="occhiello">' . $occhiello . '</span><h1 class="sez-titolo" style="font-size:clamp(34px,4.6vw,56px)">' . $titolo . '</h1>'
        . ($intro !== '' ? '<p class="sez-intro">' . $intro . '</p>' : '');
}

// ------------------------------------------------------------
// Contenuti
// ------------------------------------------------------------

/** Sommario dalle H2 con id, come lo scrive il publisher. */
function vista_voci_sommario(string $html): array {
    preg_match_all('~<h2[^>]*id="([^"]+)"[^>]*>([\s\S]*?)</h2>~', $html, $m, PREG_SET_ORDER);
    $out = [];
    foreach ($m as $x) {
        $t = trim(strip_tags($x[2]));
        if (!preg_match('/^sommario$/i', $t)) $out[] = ['id' => $x[1], 'titolo' => $t];
    }
    return $out;
}

function vista_in_breve(string $testo): string {
    return $testo === '' ? '' : '<aside class="in-breve" id="in-breve" aria-label="' . h(lt('In breve')) . '"><b>' . h(lt('In breve')) . '</b><p>' . h($testo) . '</p></aside>';
}

/** La testata dell'articolo: occhiello con la categoria, titolo, autore, data, minuti di lettura. */
function vista_articolo_testa(array $c, string $html): string {
    $cat = isset($c['categorie'][0]) ? (sito_categorie()[$c['categorie'][0]] ?? null) : null;
    $occhiello = ($c['pillar'] ? 'Pillar' : h(lt('Articolo')))
        . ($cat ? ' · <a href="' . (function_exists('lingue_attive') && lingue_attive() ? lingue_prefisso() : '') . '/category/' . h($cat['slug']) . '/" style="text-decoration:none">' . h($cat['name']) . '</a>' : '');
    // 2.64.0: con un profilo pubblico dell'autore (includes/autori.php) "Scritto da" e "Rivisto da" al posto del nome predefinito;
    // con "Aggiornamento importante" (includes/seo-contenuti.php) la data "Aggiornato il". Senza, la testata è quella di sempre.
    $chi = function_exists('autori_meta_html') ? autori_meta_html($c['riga'] ?? []) : '';
    $agg = function_exists('seo_c_aggiornato_visibile') ? seo_c_aggiornato_visibile($c['riga'] ?? [], (string)$c['data']) : '';
    return '<div class="wrap"><header class="art-testa"><span class="occhiello">' . $occhiello . '</span><h1>' . h($c['titolo']) . '</h1>'
        // 3.1.0 (pacchetto D): senza profilo, "Scritto da" con il campo Autore della scheda (seo310_autore_html); autore e data
        // nascosti alla vista ma presenti nella pagina con l'interruttore di SEO e AEO.
        . '<div class="art-meta' . (function_exists('seo310_autore_nascosto') && seo310_autore_nascosto() ? ' pl-nascosto-vista' : '') . '">' . ($chi !== '' ? $chi : (function_exists('seo310_autore_html') ? seo310_autore_html($c) : (cms_impostazione('autore_predefinito', '') !== '' ? '<span>' . h((string)cms_impostazione('autore_predefinito')) . '</span>' : ''))) . '<time datetime="' . h(function_exists('seo310_iso') ? seo310_iso((string)$c['data']) : $c['data']) . '">' . sito_data_estesa($c['data']) . '</time>'
        . ($agg !== '' ? '<span class="art-aggiornato">' . h(lt('Aggiornato il')) . ' <time datetime="' . h($agg) . '">' . sito_data_estesa($agg) . '</time></span>' : '')
        . ($html !== '' ? '<span>' . h((($m = sito_minuti_lettura($html)) === 1 ? lt('1 minuto di lettura') : lt('{n} minuti di lettura', ['n' => $m]))) . '</span>' : '') . '</div></header></div>';
}

/**
 * Articolo composto con l'editor. Se tutte le sezioni sono "Articolo" (quelle della conversione a blocchi),
 * la pagina ha la stessa cornice dell'articolo classico: testata, sommario laterale, colonna di lettura, FAQ.
 * Altrimenti le sezioni escono a tutta pagina sotto la testata. Ritorna [corpo, righe per la testa].
 */
function vista_articolo_editor(array &$c): array {
    [$html, $css] = sito_pagina_editor($c);
    $testa = $css !== '' ? '<style id="ed-css">' . str_replace('</', '<\\/', $css) . '</style>' : '';
    // controlli: editor-pagina.js serve per i video, le animazioni all'ingresso e gli elementi sticky (editor_serve_script).
    if (function_exists('editor_serve_script') ? editor_serve_script($html) : str_contains($html, 'class="ed-video"')) $html .= '<script src="' . sito_versione_asset('editor-pagina.js') . '" defer></script>';
    // widget-extra: foglio di stile e script dei widget registrati (icone, caroselli, schede...), solo se la pagina ne contiene uno.
    if (function_exists('editor_asset_pagina')) { $asset = editor_asset_pagina($html); foreach ($asset['css'] ?? [] as $f) $testa = '<link rel="stylesheet" href="' . sito_versione_asset($f) . '">' . $testa; foreach ($asset['js'] ?? [] as $f) $html .= '<script src="' . sito_versione_asset($f) . '" defer></script>'; }
    // L'autore della frase di un contenuto con la scheda Citazione si firma anche sotto le sezioni dell'editor.
    $autore = trim((string)($c['riga']['author_quote'] ?? ''));
    $firma = $autore !== '' ? '<p class="citazione-autore">' . h($autore) . '</p>' : '';
    $soloArticolo = $html !== '' && !preg_match('~<div class="ed-contenitore (?!ed-articolo)~', $html);
    if ($soloArticolo) {
        $voci = vista_voci_sommario($html);
        $toc = count($voci) >= 3 ? '<nav class="toc" aria-label="' . h(lt('Sommario')) . '"><b>' . h(lt('Sommario')) . '</b><ol>'
            . implode('', array_map(fn($v) => '<li><a href="#' . h($v['id']) . '">' . h($v['titolo']) . '</a></li>', $voci)) . '</ol></nav>' : '';
        $faq = '';
        if ($c['faq'] && !preg_match('~<h2[^>]*>[^<]*domande frequenti~i', $html) && !str_contains($html, 'ed-w-faq')) {
            $faq = '<section id="domande-frequenti" aria-label="' . h(lt('Domande frequenti')) . '"><h2>' . h(lt('Domande frequenti')) . '</h2>'
                . implode('', array_map(fn($f) => '<div><h3>' . h($f['domanda']) . '</h3><p>' . h($f['risposta']) . '</p></div>', $c['faq'])) . '</section>';
        }
        return [substr(vista_articolo_testa($c, $html), 0, -6)
            . '<div class="art"' . ($toc === '' ? ' style="grid-template-columns:minmax(0,1fr)"' : '') . '>' . $toc
            . '<article class="corpo"><div class="ed-pagina ed-articolo-pagina">' . vista_in_breve($c['tldr']) . $html . '</div>' . $faq . ($firma !== '' ? '<div>' . $firma . '</div>' : '') . '</article></div></div>', $testa];
    }
    $firma = $firma !== '' ? '<div class="wrap ed-stretta">' . $firma . '</div>' : '';
    return [vista_articolo_testa($c, $html) . '<div class="ed-pagina">' . ($c['tldr'] !== '' ? '<div class="wrap ed-stretta">' . vista_in_breve($c['tldr']) . '</div>' : '') . $html . $firma . '</div>', $testa];
}

function vista_articolo(array &$c): string {
    $html = sito_html_contenuto($c);
    // 3.1.0: i titoli scritti nel testo dell'articolo restano al livello scelto (includes/accessibile-html.php).
    if (!function_exists('accessibile_titoli_fissi') && is_file(dirname(__DIR__) . '/includes/accessibile-html.php')) require_once dirname(__DIR__) . '/includes/accessibile-html.php';
    if (empty($c['editor']) && function_exists('accessibile_titoli_fissi')) $html = accessibile_titoli_fissi($html);
    if (($t = vista_tema('articolo', ['c' => $c, 'html' => $html])) !== null) return $t;
    $voci = vista_voci_sommario($html);
    $toc = '';
    if (count($voci) >= 3) {
        // Il sommario dentro il testo diventa la colonna laterale: qui si toglie per non mostrarlo due volte.
        $html = preg_replace('~<h2[^>]*>\s*Sommario\s*</h2>\s*<(ul|ol)[\s\S]*?</\1>~i', '', $html, 1);
        $toc = '<nav class="toc" aria-label="' . h(lt('Sommario')) . '"><b>' . h(lt('Sommario')) . '</b><ol>'
            . implode('', array_map(fn($v) => '<li><a href="#' . h($v['id']) . '">' . h($v['titolo']) . '</a></li>', $voci)) . '</ol></nav>';
    }
    // Le FAQ marcate nel JSON-LD devono essere visibili: se il testo non le contiene già, si mostrano qui.
    $faq = '';
    if ($c['faq'] && !preg_match('~<h2[^>]*>[^<]*domande frequenti~i', $html)) {
        $faq = '<section id="domande-frequenti" aria-label="' . h(lt('Domande frequenti')) . '"><h2>' . h(lt('Domande frequenti')) . '</h2>'
            . implode('', array_map(fn($f) => '<div><h3>' . h($f['domanda']) . '</h3><p>' . h($f['risposta']) . '</p></div>', $c['faq'])) . '</section>';
    }
    return substr(vista_articolo_testa($c, $html), 0, -6)
        . '<div class="art"' . ($toc === '' ? ' style="grid-template-columns:minmax(0,1fr)"' : '') . '>' . $toc
        . '<article class="corpo">' . vista_in_breve($c['tldr']) . '<div>' . $html . '</div>' . $faq . '</article></div></div>';
}

/**
 * 1.6.0: il riquadro "Aggiungi sempre alla fine" (includes/modelli.php, modelli_fine_articolo) in fondo all'articolo.
 * Dentro la colonna di lettura, prima della chiusura di <article>; un articolo a tutta pagina (sezioni dell'editor non
 * "Articolo", o la vista di un tema senza <article>) lo riceve in fondo, largo quanto la lettura. Ritorna [corpo, css].
 */
function vista_fine_articolo(string $corpo): array {
    if (!is_file(dirname(__DIR__) . '/includes/modelli.php')) return [$corpo, ''];
    require_once dirname(__DIR__) . '/includes/modelli.php';
    $f = modelli_fine_articolo();
    if ($f === null) return [$corpo, ''];
    [$html, $css] = $f;
    $css = $css !== '' ? '<style id="ed-css-fine">' . str_replace('</', '<\\/', $css) . '</style>' : '';
    // Si cerca la chiusura dell'<article class="corpo"> (contando gli <article> dentro, come le schede di una Griglia di
    // articoli); senza la colonna di lettura, un articolo dell'editor a tutta pagina lo riceve fuori, mai dentro l'ultima
    // scheda di un widget. La vista di un tema (niente "corpo", niente ed-pagina) lo riceve prima dell'ultimo </article>.
    $a = strpos($corpo, '<article class="corpo"');
    if ($a !== false) $i = vista_chiusura_article($corpo, $a);
    elseif (!str_contains($corpo, 'class="ed-pagina')) $i = strrpos($corpo, '</article>');
    else $i = false;
    if ($i !== false) return [substr($corpo, 0, $i) . $html . substr($corpo, $i), $css];
    // Fuori dall'articolo resta dentro un div.corpo: titoli e testi escono come nella colonna di lettura (e nella tela dell'editor).
    return [$corpo . '<div class="wrap ed-stretta fine-articolo-fuori"><div class="corpo">' . $html . '</div></div>', $css];
}

/**
 * 2.64.0: il riquadro dell'autore (includes/autori.php) in fondo all'articolo, con la stessa regola del riquadro "Aggiungi sempre
 * alla fine": dentro la colonna di lettura, prima della chiusura di <article class="corpo">, altrimenti in fondo. Senza un autore
 * con il profilo acceso il corpo resta com'è.
 */
function vista_autore_articolo(string $corpo, array $c): string {
    if (!function_exists('autori_box_html')) return $corpo;
    $box = autori_box_html($c['riga'] ?? []);
    if ($box === '') return $corpo;
    $a = strpos($corpo, '<article class="corpo"');
    $i = $a !== false ? vista_chiusura_article($corpo, $a) : false;
    if ($i !== false) return substr($corpo, 0, $i) . $box . substr($corpo, $i);
    return $corpo . '<div class="wrap ed-stretta">' . $box . '</div>';
}

/** La posizione del </article> che chiude l'<article> che comincia in $da, contando quelli annidati; false se manca. */
function vista_chiusura_article(string $html, int $da): int|false {
    $livello = 0;
    $pos = $da;
    while (preg_match('~<(/?)article\b~i', $html, $m, PREG_OFFSET_CAPTURE, $pos)) {
        $livello += $m[1][0] === '/' ? -1 : 1;
        if ($livello === 0) return $m[0][1];
        $pos = $m[0][1] + strlen($m[0][0]);
    }
    return false;
}

/** Pagine fisse senza struttura dell'editor: il testo della scheda passa così com'è, dentro la grafica del sito. */
function vista_pagina_generica(array &$c): string {
    if (($t = vista_tema('pagina', ['c' => $c, 'html' => vista_moduli_in_pagina($c['percorso'], sito_html_contenuto($c))])) !== null) return $t;
    // 3.1.0: i titoli scritti nel testo della pagina restano al livello scelto (includes/accessibile-html.php).
    $corpoP = vista_moduli_in_pagina($c['percorso'], sito_html_contenuto($c));
    if (empty($c['editor']) && function_exists('accessibile_titoli_fissi')) $corpoP = accessibile_titoli_fissi($corpoP);
    return '<div class="wrap"><article class="pagina-generica"><h1>' . h($c['titolo']) . '</h1>' . vista_in_breve($c['tldr'])
        . '<div class="corpo">' . $corpoP . '</div></article></div>';
}

/**
 * Pagina fatta con l'editor: le sezioni a tutta larghezza, il loro CSS nella testa della pagina.
 * Ritorna [corpo, righe per la testa].
 */
function vista_pagina_editor(array &$c): array {
    // 3.2.0: la versione programmata che vale adesso, se ce n'è una (includes/palinsesto.php, manuale tecnico 84). Con il Palinsesto
    // vuoto palinsesto_vista() esce subito (una lettura delle impostazioni) e la pagina è quella di sempre, identica al byte.
    if (($c['fonte'] ?? '') === 'pages' && is_file(dirname(__DIR__) . '/includes/palinsesto.php')) {
        require_once dirname(__DIR__) . '/includes/palinsesto.php';
        if (function_exists('palinsesto_vista') && ($pv = palinsesto_vista($c)) !== null) $c['editor_disegno'] = $pv;
    }
    [$html, $css] = sito_pagina_editor($c);
    // 2.65.0: "In breve" anche nelle pagine fatte con l'editor, se acceso in SEO e AEO (includes/seo-aeo.php). Spento: com'era.
    if (function_exists('seo_aeo_in_breve_editor') && ($c['tldr'] ?? '') !== '') $html = seo_aeo_in_breve_editor($html, (string)$c['tldr']);
    $testa = $css !== '' ? '<style id="ed-css">' . str_replace('</', '<\\/', $css) . '</style>' : '';
    // controlli: editor-pagina.js serve per i video, le animazioni all'ingresso e gli elementi sticky (editor_serve_script).
    if (function_exists('editor_serve_script') ? editor_serve_script($html) : str_contains($html, 'class="ed-video"')) $html .= '<script src="' . sito_versione_asset('editor-pagina.js') . '" defer></script>';
    // widget-extra: foglio di stile e script dei widget registrati (icone, caroselli, schede...), solo se la pagina ne contiene uno.
    if (function_exists('editor_asset_pagina')) { $asset = editor_asset_pagina($html); foreach ($asset['css'] ?? [] as $f) $testa = '<link rel="stylesheet" href="' . sito_versione_asset($f) . '">' . $testa; foreach ($asset['js'] ?? [] as $f) $html .= '<script src="' . sito_versione_asset($f) . '" defer></script>'; }
    return ['<div class="ed-pagina">' . $html . '</div>', $testa];
}

// ------------------------------------------------------------
// Moduli nelle pagine: newsletter e form del costruttore (motore in includes/moduli.php e includes/form.php)
// ------------------------------------------------------------

/** Il testo di una pagina scritta nella scheda classica, con i moduli che un modulo del sito vuole aggiungervi (filtro pagina_moduli). */
function vista_moduli_in_pagina(string $percorso, string $html): string {
    return (string)cms_filtro('pagina_moduli', $html, $percorso);
}

/**
 * Un modulo da compilare: "newsletter" o "form:<id>" (i form del costruttore). Un altro tipo, rimasto in una pagina o in
 * un popup, lo disegna il modulo del sito che lo conosce (filtro modulo_html); se nessuno lo conosce non esce niente.
 */
function vista_modulo(string $tipo, string $percorso): string {
    $codice = (string)($_GET['modulo'] ?? '');
    if (preg_match('/^form:(\d+)$/', $tipo, $m)) {
        require_once dirname(__DIR__) . '/includes/form.php';
        $f = form_leggi((int)$m[1]);
        if (!$f || !$f['attivo']) return '';
        // L'errore vale solo per il form che l'ha prodotto (?f=ID), così in pagina non si segnano tutti.
        $questo = isset($_GET['f']) && (int)$_GET['f'] === (int)$f['id'];
        // 2.16.0: "Un messaggio al posto del form" (passo Messaggi), e i messaggi d'errore scritti nel form.
        if ($questo && $codice === 'ok' && function_exists('fb_omaggio_html')) {
            return form_html($f, $percorso, '', '', ['riuscito' => true, 'dopo' => fb_omaggio_html($f, is_string($_GET['o'] ?? null) ? $_GET['o'] : '', is_string($_GET['k'] ?? null) ? $_GET['k'] : '')]);
        }
        [$errore, $campo] = $questo ? (function_exists('fb_errore') ? fb_errore($f, $codice) : form_errore($codice)) : ['', ''];
        return form_html($f, $percorso, $errore, $campo);
    }
    if ($tipo !== 'newsletter') {
        $html = (string)cms_filtro('modulo_html', '', $tipo, $percorso);
        // Fino alla 1.2.7 la pagina Contatti dell'installatore usciva con il modulo "laser" al posto del suo form:
        // se nessun modulo del sito lo conosce, al suo posto va il form Contatti, quello che la pagina doveva avere.
        if ($html === '' && $tipo === 'laser') {
            require_once dirname(__DIR__) . '/includes/form.php';
            foreach (form_tutti() as $f) if ($f['attivo'] && mb_strtolower($f['nome']) === 'contatti') return vista_modulo('form:' . (int)$f['id'], $percorso);
        }
        return $html;
    }
    $errore = isset($_GET['f']) ? '' : (MODULI_ERRORI[$codice] ?? '');
    $campo = fn($nome, $etichetta, $tipoInput, $auto, $extra = '') => '<label><span>' . $etichetta . '</span><input name="' . $nome . '" type="' . $tipoInput
        . '" autocomplete="' . $auto . '" required ' . $extra . '></label>';
    return '<section class="modulo" id="modulo" aria-labelledby="modulo-titolo"><h2 id="modulo-titolo">Iscriviti alla ' . h(sito_newsletter_nome()) . '</h2>'
        . '<p>' . h((string)cms_impostazione('newsletter_descrizione', 'Ti scrivo quando esce qualcosa di nuovo.')) . ' Prima ti mando un&#039;email per confermare l&#039;indirizzo.</p>'
        . ($errore !== '' ? '<p class="modulo-errore" role="alert">' . h($errore) . '</p>' : '')
        . '<form method="post" action="' . cms_base() . '/api/modulo.php" data-captcha>'
        . '<input type="hidden" name="modulo" value="newsletter"><input type="hidden" name="pagina" value="' . h($percorso) . '"><input type="hidden" name="captcha" value="">'
        . '<div class="modulo-campi">'
        . $campo('nome', 'Nome', 'text', 'given-name', 'maxlength="100"')
        . $campo('cognome', 'Cognome', 'text', 'family-name', 'maxlength="100"')
        . $campo('email', 'Email', 'email', 'email', 'maxlength="190"')
        . '</div>'
        // Campo esca: invisibile alle persone, i programmi automatici lo riempiono.
        . '<div class="esca" aria-hidden="true"><label>Sito web <input name="sito_web" tabindex="-1" autocomplete="off"></label></div>'
        . '<label class="spunta"><input type="checkbox" name="privacy" value="1" required> <span>Ho letto l&#039;<a href="/privacy-policy/" target="_blank">informativa privacy</a> e accetto il trattamento dei miei dati per ricevere la newsletter.</span></label>'
        . '<label class="captcha"><input type="checkbox"> <span>Sono una persona</span> <span class="captcha-stato" aria-live="polite"></span></label>'
        . '<button class="btn btn-viola" type="submit">Iscrivimi</button>'
        . '</form><script src="' . sito_versione_asset('moduli.js') . '" defer></script></section>';
}

function vista_cortesia(string $occhiello, string $titolo, string $testo, string $azione = ''): string {
    return '<div class="wrap"><article class="pagina-generica cortesia"><span class="occhiello">' . $occhiello . '</span><h1>' . $titolo . '</h1>'
        . '<div class="corpo">' . $testo . '</div>' . $azione . '</article></div>';
}

function vista_newsletter_grazie(): string {
    return vista_cortesia('Newsletter', 'Ci sei quasi.',
        '<p>Ti ho appena scritto all&#039;indirizzo che hai indicato. Apri l&#039;email e premi <b>«Confermo l&#039;iscrizione»</b>: da lì sei dentro.</p>'
        . '<p>Se entro qualche minuto la casella è vuota, guarda nella cartella spam o in quella delle promozioni.</p>');
}

function vista_newsletter_confermata(bool $ok): string {
    return $ok
        ? vista_cortesia('Newsletter', 'Sei dentro.',
            '<p>Da adesso ricevi la ' . h(sito_newsletter_nome()) . '. In fondo a ogni email c&#039;è il link per uscire, in un clic.</p>',
            '<p><a class="btn btn-viola" href="' . h(SITO_PAGINA_BLOG) . '">Intanto, leggi il blog</a></p>')
        : vista_cortesia('Newsletter', 'Questo link è scaduto.',
            '<p>Il link è scaduto oppure è già stato usato. Iscriviti di nuovo: ti arriva un link nuovo in un minuto.</p>',
            '<p><a class="btn btn-viola" href="' . NEWSLETTER_PAGINA . '#modulo">Iscriviti</a></p>');
}

/** $resto (2.1.0): la campagna firmata del link (&c=..&k=..), che il pulsante rimanda per le statistiche. */
function vista_newsletter_esci(?array $iscritto, bool $fatto, string $i, string $t, string $resto = ''): string {
    if (!$iscritto) {
        return vista_cortesia('Newsletter', 'Link non valido.', '<p>Per uscire dalla newsletter usa il link in fondo a una delle email che hai ricevuto.</p>');
    }
    if ($fatto || $iscritto['stato'] === 'uscito' || $iscritto['stato'] === 'spam') {
        return vista_cortesia('Newsletter', 'Fatto. Sei fuori.',
            '<p>L&#039;indirizzo ' . h($iscritto['email']) . ' non riceverà più la newsletter.</p><p>Se cambi idea, ti iscrivi di nuovo dalla pagina della newsletter.</p>',
            '<p><a class="btn btn-filo" href="' . NEWSLETTER_PAGINA . '">Pagina della newsletter</a></p>');
    }
    // Un pulsante, e non l'uscita diretta: i filtri antispam aprono i link delle email e farebbero uscire chi non lo ha chiesto.
    return vista_cortesia('Newsletter', 'Vuoi uscire dalla newsletter?',
        '<p>L&#039;indirizzo ' . h($iscritto['email']) . ' smette di ricevere la ' . h(sito_newsletter_nome()) . '.</p>',
        '<form method="post" action="' . NEWSLETTER_ESCI . '?i=' . h($i) . '&amp;t=' . h($t) . h($resto) . '"><button class="btn btn-viola" type="submit">Sì, toglimi dall&#039;elenco</button></form>');
}

function vista_termine(array &$c): string {
    // Il primo paragrafo è la definizione: si mostra già nel riquadro, si toglie dal corpo.
    $corpo = preg_replace('~<h2[^>]*>[^<]*</h2>\s*<p>[\s\S]*?</p>~', '', sito_html_contenuto($c), 1);
    $t = mb_strtolower($c['titolo']);
    $collegato = sito_ultimi(1, fn($a) => str_contains(mb_strtolower($a['titolo']), $t))[0] ?? null;
    return '<div class="wrap"><article class="termine"><a href="/glossario/" class="occhiello" style="text-decoration:none">← ' . h((string)cms_impostazione('glossario_titolo', 'Glossario')) . '</a>'
        . '<h1>' . h($c['titolo']) . '</h1>' . ($c['tldr'] !== '' ? '<p class="definizione">' . h($c['tldr']) . '</p>' : '')
        . '<div class="corpo">' . $corpo . '</div>'
        . ($collegato ? '<h2>' . h(lt('Da leggere')) . '</h2><div class="collegati">' . vista_scheda($collegato) . '</div>' : '')
        . '</article></div>';
}

// ------------------------------------------------------------
// Elenchi
// ------------------------------------------------------------

function vista_blog(array $v): string {
    if (($t = vista_tema('blog', ['v' => $v])) !== null) return $t;
    $filtri = '<a href="' . (function_exists('lingue_blog_qui') ? (lingue_blog_qui() ?: SITO_PAGINA_BLOG) : SITO_PAGINA_BLOG) . '">' . h(lt('Tutti')) . '</a>';
    $cat = sito_categorie();
    // 3.1.0 (pacchetto D): senza filtri del modulo, le categorie con articoli; l'introduzione solo nella prima pagina.
    foreach ((function_exists('seo310_filtri_blog') ? seo310_filtri_blog() : sito_filtri_blog()) as $s) if (isset($cat[$s])) $filtri .= '<a href="' . (function_exists('lingue_attive') && lingue_attive() ? lingue_prefisso() : '') . '/category/' . $s . '/">' . h($cat[$s]['name']) . '</a>';
    return '<div class="wrap" style="padding-top:56px;padding-bottom:40px">'
        . vista_testa_sezione((string)cms_impostazione('blog_occhiello', 'Il blog'), (string)cms_impostazione('blog_titolo', 'Gli articoli'), (int)$v['pagina'] > 1 && function_exists('seo310_paginazione') ? '' : (string)cms_impostazione('blog_intro', ''))
        . '<nav class="filtri" aria-label="' . h(lt('Categorie')) . '">' . $filtri . '</nav>'
        . vista_griglia($v['articoli']) . vista_paginazione((function_exists('lingue_blog_qui') ? (lingue_blog_qui() ?: SITO_PAGINA_BLOG) : SITO_PAGINA_BLOG), $v['pagina'], $v['totale']) . '</div>';
}

/**
 * 2.40.0: l'elenco del blog sotto il disegno della pagina del blog fatta con l'editor, quando il disegno non ha un widget che
 * elenca tutti gli articoli. Con $conTitolo (il disegno non ha un H1) è la vista standard intera; altrimenti senza il suo titolo,
 * così la pagina resta con un solo H1: filtri, schede e paginazione.
 */
function vista_blog_sotto(array $v, bool $conTitolo): string {
    if ($conTitolo) return vista_blog($v);
    $filtri = '<a href="' . (function_exists('lingue_blog_qui') ? (lingue_blog_qui() ?: SITO_PAGINA_BLOG) : SITO_PAGINA_BLOG) . '">' . h(lt('Tutti')) . '</a>';
    $cat = sito_categorie();
    foreach ((function_exists('seo310_filtri_blog') ? seo310_filtri_blog() : sito_filtri_blog()) as $s) if (isset($cat[$s])) $filtri .= '<a href="' . (function_exists('lingue_attive') && lingue_attive() ? lingue_prefisso() : '') . '/category/' . $s . '/">' . h($cat[$s]['name']) . '</a>';
    return '<div class="wrap" style="padding-top:24px;padding-bottom:40px"><nav class="filtri" aria-label="' . h(lt('Categorie')) . '">' . $filtri . '</nav>'
        . vista_griglia($v['articoli']) . vista_paginazione((function_exists('lingue_blog_qui') ? (lingue_blog_qui() ?: SITO_PAGINA_BLOG) : SITO_PAGINA_BLOG), $v['pagina'], $v['totale']) . '</div>';
}

function vista_archivio(array $v): string {
    if (($t = vista_tema('archivio', ['v' => $v])) !== null) return $t;
    $etichetta = h(lt(['category' => 'Categoria', 'tag' => 'Tag'][$v['tassonomia']] ?? 'Archivio'));
    return '<div class="wrap" style="padding-top:56px;padding-bottom:40px">'
        . vista_testa_sezione($etichetta, h($v['nome']), (int)$v['pagina'] > 1 && function_exists('seo310_paginazione') ? '' : h($v['descrizione'])) // 3.1.0: la descrizione solo nella prima pagina
        . vista_griglia($v['articoli']) . vista_paginazione($v['base'], $v['pagina'], $v['totale']) . '</div>';
}

function vista_glossario(array $termini): string {
    $gruppi = [];
    foreach ($termini as $t) $gruppi[mb_strtoupper(mb_substr($t['titolo'], 0, 1))][] = $t;
    $lettere = '';
    $sezioni = '';
    foreach ($gruppi as $l => $voci) {
        $lettere .= '<a href="#g-' . h($l) . '">' . h($l) . '</a>';
        $sezioni .= '<section class="g-gruppo" id="g-' . h($l) . '"><h3>' . h($l) . '</h3><ul>'
            . implode('', array_map(fn($t) => '<li><a href="' . h($t['percorso']) . '">' . h($t['titolo']) . '</a></li>', $voci)) . '</ul></section>';
    }
    return '<div class="wrap" style="padding-top:56px;padding-bottom:40px">'
        . vista_testa_sezione((string)cms_impostazione('glossario_titolo', 'Glossario'), (string)cms_impostazione('glossario_sottotitolo', 'Le parole del sito, spiegate semplici.'),
            count($termini) . ' termini, ognuno con la sua definizione.')
        . '<input class="cerca" type="search" placeholder="Cerca un termine…" aria-label="Cerca nel glossario" id="cerca-glossario">'
        . '<nav class="lettere" aria-label="Lettere">' . $lettere . '</nav><div>' . $sezioni . '</div>'
        . '<script' . sicurezza_nonce_attr() . '>(function(){var c=document.getElementById("cerca-glossario");c&&c.addEventListener("input",function(){var q=c.value.trim().toLowerCase();document.querySelectorAll(".g-gruppo").forEach(function(g){var n=0;g.querySelectorAll("li").forEach(function(li){var ok=li.textContent.toLowerCase().indexOf(q)>-1;li.hidden=!ok;if(ok)n++});g.hidden=n===0})})})();</script>'
        . '</div>';
}

/** 3.5.1: i risultati della ricerca per pagina; oltre, la paginazione (/?s=parola&pagina=N, sempre noindex). */
const SITO_CERCA_PER_PAGINA = 30;

/**
 * Ricerca /?s=parola: si cerca nel database, nessun indice da scaricare. Trova articoli, pagine (non quelle escluse da Google) e
 * gli altri contenuti; un contenuto "solo per i membri" lo trova solo un membro collegato; mai i rediretti. Ritorna tutti i
 * trovati, nell'ordine del sito: [['c' => contenuto, 'e' => estratto di 180 caratteri], ...].
 */
function vista_cerca_trovati(string $q): array {
    $q = trim($q);
    $trovati = [];
    if (mb_strlen($q) < 2) return [];
    $t = mb_strtolower($q);
    // 2.1: sito_contenuti_elenco('cerca'): un contenuto "solo per i membri" lo trova solo un membro collegato.
    foreach (sito_contenuti_elenco('cerca') as $c) {
        if ($c['rediretto'] || ($c['tipo'] === 'page' && $c['seo']['robots'] !== 'index')) continue;
        $testo = $c['tldr'] ?: ($c['seo']['descrizione'] ?: $c['estratto']);
        if (str_contains(mb_strtolower($c['titolo'] . ' ' . $testo), $t)) $trovati[] = ['c' => $c, 'e' => mb_substr($testo, 0, 180)];
    }
    return $trovati;
}

/**
 * La pagina dei risultati della ricerca. 3.5.1: i risultati escono con le stesse schede della pagina del blog. Se la pagina Blog è
 * fatta con l'editor e ha il widget che elenca gli articoli (Ultimi articoli o Griglia di articoli, sito_blog_widget_elenco), con
 * quel widget e le sue impostazioni (vista_cerca_editor); altrimenti con le schede della vista standard del blog (vista_scheda).
 * Fino a SITO_CERCA_PER_PAGINA per pagina, poi la paginazione. Un tema con la sua vista "cerca" la disegna lui, come prima.
 * Ritorna [corpo, righe per la testa (il CSS del widget)].
 */
function vista_cerca_pagina(string $q, int $pagina = 1): array {
    $q = trim($q);
    $tutti = vista_cerca_trovati($q);
    $totale = max(1, (int)ceil(count($tutti) / SITO_CERCA_PER_PAGINA));
    $pagina = max(1, min($totale, $pagina));
    $trovati = array_slice($tutti, ($pagina - 1) * SITO_CERCA_PER_PAGINA, SITO_CERCA_PER_PAGINA);
    if (($t = vista_tema('cerca', ['q' => $q, 'trovati' => $trovati, 'pagina' => $pagina, 'pagine' => $totale, 'quanti' => count($tutti)])) !== null) return [$t, ''];
    $testa = '<div class="wrap" style="padding-top:56px;padding-bottom:40px"><span class="occhiello">' . h(lt('Cerca')) . '</span><h1 class="sez-titolo">' . h(lt('Cosa stai cercando?')) . '</h1>'
        . '<form action="' . (function_exists('lingue_attive') && lingue_attive() ? lingue_home_qui() : '/') . '" method="get" role="search"><input name="s" class="cerca" type="search" value="' . h($q) . '" placeholder="' . h(lt('Scrivi una parola…')) . '" aria-label="' . h(lt('Cerca nel sito')) . '"></form>';
    if (!$trovati) return [$testa . '<div class="griglia" style="margin-top:24px">' . (mb_strlen($q) >= 2 ? vista_cerca_niente($q) : '') . '</div></div>', ''];
    $contenuti = array_column($trovati, 'c');
    $pag = vista_cerca_paginazione($q, $pagina, $totale);
    $annuncio = '<p class="pl-nascosto-vista" role="status">' . h(count($tutti) === 1 ? lt('1 risultato') : lt('{n} risultati', ['n' => count($tutti)])) . ($totale > 1 ? h(lt(', pagina {n} di {m}', ['n' => $pagina, 'm' => $totale])) : '') . '</p>';
    if (($ed = vista_cerca_editor($contenuti)) !== null) {
        return [str_replace('<div class="wrap" style="padding-top:56px;padding-bottom:40px">', '<div class="wrap" style="padding-top:56px;padding-bottom:24px">', $testa) . $annuncio . '</div>'
            . '<div class="ed-pagina">' . $ed[0] . '</div>' . ($pag !== '' ? '<div class="wrap" style="padding-bottom:40px">' . $pag . '</div>' : '<div style="padding-bottom:40px"></div>'), $ed[1]];
    }
    return [$testa . $annuncio . '<div class="griglia" style="margin-top:24px">' . implode('', array_map('vista_scheda', $contenuti)) . '</div>' . $pag . '</div>', ''];
}

/** Compatibilità: il solo corpo della pagina dei risultati (la prima pagina). */
function vista_cerca(string $q): string {
    return vista_cerca_pagina($q)[0];
}

/**
 * 3.5.1: i risultati con il widget elenco della pagina del blog fatta con l'editor, con le sue impostazioni (aspetto delle schede,
 * colonne, immagine, proporzioni, meta, riassunto, stile, disegno della scheda) e lo stesso id: le stesse classi e lo stesso CSS
 * della pagina del blog. Il widget sta in una sezione con la stessa larghezza di quella del blog, senza spazi sopra e sotto. I
 * contenuti da mostrare arrivano al widget da $GLOBALS['sito_cerca_elenco'] (editor_articoli_disegna, ewx_griglia_disegna,
 * nucleo_schede_voci). Ritorna [html, righe per la testa] oppure null (il blog non ha un widget così: schede standard).
 */
function vista_cerca_editor(array $contenuti): ?array {
    $el = function_exists('sito_blog_widget_elenco') ? sito_blog_widget_elenco() : null;
    if ($el === null || !function_exists('editor_disegna')) return null;
    $sv = $el['sezione']['impostazioni'];
    $larg = in_array($sv['larghezza'] ?? 'contenuta', ['contenuta', 'stretta', 'piena', 'personalizzata'], true) ? (string)($sv['larghezza'] ?? 'contenuta') : 'contenuta';
    $imp = ['larghezza' => $larg, 'spazio_sopra' => ['d' => 0, 't' => 0, 'm' => 0], 'spazio_sotto' => ['d' => 0, 't' => 0, 'm' => 0]];
    if ($larg === 'personalizzata' && isset($sv['larghezza_px'])) $imp['larghezza_px'] = $sv['larghezza_px'];
    $albero = ['elementi' => [['id' => 'cercasez', 'tipo' => 'sezione', 'impostazioni' => $imp,
        'figli' => [['id' => 'cercacol', 'tipo' => 'colonna', 'impostazioni' => [], 'figli' => [$el['widget']]]]]]];
    $GLOBALS['sito_cerca_elenco'] = ['articoli' => $contenuti];
    try {
        [$html, $css] = editor_disegna($albero, '/');
        if (empty($GLOBALS['sito_cerca_elenco']['preso'])) return null; // il widget non ha preso i risultati: schede standard
    } catch (Throwable $e) {
        error_log('vista_cerca_editor: ' . $e->getMessage());
        return null;
    } finally {
        unset($GLOBALS['sito_cerca_elenco']);
    }
    return [$html, $css !== '' ? '<style id="ed-css">' . str_replace('</', '<\\/', $css) . '</style>' : ''];
}

/** 3.5.1: la paginazione dei risultati, con lo stesso aspetto di quella del blog: /?s=parola&pagina=N (noindex, nofollow). */
function vista_cerca_paginazione(string $q, int $pagina, int $totale): string {
    if ($totale < 2) return '';
    $homeQ = (function_exists('lingue_attive') && lingue_attive() ? lingue_home_qui() : '/');
    $link = fn(int $n) => $homeQ . '?s=' . rawurlencode($q) . ($n > 1 ? '&pagina=' . $n : '');
    $out = '';
    if ($pagina > 1) $out .= '<a class="pag-prec" href="' . h($link($pagina - 1)) . '" rel="prev nofollow"><span class="pag-freccia" aria-hidden="true">&larr;</span> ' . h(lt('Precedenti')) . '</a>';
    $prima = 0;
    for ($n = 1; $n <= $totale; $n++) {
        if (!($totale <= 9 || $n === 1 || $n === $totale || abs($n - $pagina) <= 2)) continue;
        if ($prima && $n > $prima + 1) $out .= '<span class="pag-salto" aria-hidden="true">&hellip;</span>';
        $out .= $n === $pagina ? '<span aria-current="page">' . $n . '</span>' : '<a href="' . h($link($n)) . '" rel="nofollow" aria-label="' . h(lt('Pagina {n}', ['n' => $n])) . '">' . $n . '</a>';
        $prima = $n;
    }
    if ($pagina < $totale) $out .= '<a class="pag-succ" href="' . h($link($pagina + 1)) . '" rel="next nofollow">' . h(lt('Successivi')) . ' <span class="pag-freccia" aria-hidden="true">&rarr;</span></a>';
    return '<nav class="paginazione" aria-label="' . h(lt('Pagine dei risultati')) . '">' . $out . '</nav>';
}

/**
 * 2.5.x (scelta di Danilo): la ricerca senza risultati dice cosa provare (una parola più corta o diversa) e mette le pagine
 * principali, prese dal menu della testata (al massimo sei; senza menu, la home e il blog).
 */
function vista_cerca_niente(string $q): string {
    $voci = [];
    try {
        if (!function_exists('menu_per_posizione') && is_file(dirname(__DIR__) . '/includes/menu-nav.php')) require_once dirname(__DIR__) . '/includes/menu-nav.php';
        $m = function_exists('menu_per_posizione') ? menu_per_posizione('principale') : null;
        if ($m) foreach (menu_voci_risolte($m) as $x) {
            if (($x['url'] ?? '#') === '#' || trim((string)($x['etichetta'] ?? $x['nome'] ?? '')) === '') continue;
            $voci[] = [(string)($x['etichetta'] ?? $x['nome']), (string)$x['url']];
            if (count($voci) >= 6) break;
        }
    } catch (Throwable $e) {
        $voci = [];
    }
    if (!$voci) $voci = [[lt('Home'), (function_exists('lingue_attive') && lingue_attive() ? lingue_home_qui() : '/')], [lt('Blog'), (function_exists('lingue_blog_qui') ? (lingue_blog_qui() ?: SITO_PAGINA_BLOG) : SITO_PAGINA_BLOG)]];
    $corta = mb_strlen($q) > 4 ? mb_substr($q, 0, max(3, (int)floor(mb_strlen($q) * 0.6))) : '';
    $link = '';
    foreach ($voci as [$t, $u]) $link .= '<li><a href="' . h($u) . '">' . h($t) . '</a></li>';
    return '<div class="cerca-niente"><p class="vuoto">' . h(lt('Nessun risultato per «{q}».', ['q' => $q])) . '</p>'
        . '<p>' . h(lt('Prova con una parola più corta o diversa')) . ($corta !== '' ? h(lt(', per esempio')) . ' <a href="' . (function_exists('lingue_attive') && lingue_attive() ? lingue_home_qui() : '/') . '?s=' . h(rawurlencode($corta)) . '">' . h($corta) . '</a>' : '') . h(lt(', oppure riparti da una di queste pagine:')) . '</p>'
        . '<ul>' . $link . '</ul></div>';
}

function vista_404(): string {
    if (($t = vista_tema('404')) !== null) return $t;
    return '<div class="wrap" style="padding:96px 0"><span class="occhiello">' . h(lt('Errore 404')) . '</span><h1 class="sez-titolo">' . htmlspecialchars(lt('Questa pagina non c\'è.'), ENT_QUOTES, 'UTF-8') . '</h1>'
        . '<p class="sez-intro">' . htmlspecialchars(lt('Può darsi che l\'indirizzo sia scritto male. Da qui riparti in un clic.'), ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p><a class="btn btn-viola" href="' . h(function_exists('lingue_attive') && lingue_attive() ? (lingue_blog_qui() ?: lingue_home_qui()) : SITO_PAGINA_BLOG) . '">' . h(lt('Vai al blog')) . '</a></p></div>';
}

// ------------------------------------------------------------
// Home
// ------------------------------------------------------------

function vista_home(): string {
    // La home scritta nel codice, quando la pagina iniziale non ha una struttura dell'editor: dal modulo del sito,
    // altrimenti un'apertura essenziale con il nome, la frase e gli ultimi articoli.
    $html = cms_filtro('vista_home', null);
    if (is_string($html)) return $html;
    if (($t = vista_tema('home')) !== null) return $t;
    $ultimi = sito_ultimi(3);
    return '<section class="hero"><div class="wrap"><div><span class="occhiello">' . h((string)cms_impostazione('sito_sottotitolo', '')) . '</span><h1>' . h((string)cms_impostazione('sito_nome', CMS_NOME)) . '</h1>'
        . '<p class="lead">' . h((string)cms_impostazione('sito_descrizione', '')) . '</p></div></div></section>'
        . ($ultimi ? '<section class="sez"><div class="wrap"><span class="occhiello">' . h((string)cms_impostazione('blog_nome', 'Blog')) . '</span><h2 class="sez-titolo">' . h(lt('Gli ultimi articoli')) . '</h2><div class="griglia" style="margin-top:28px">' . implode('', array_map('vista_scheda', $ultimi)) . '</div></div></section>' : '');
}

/**
 * L'icona del sito nella scheda del browser (1.4.0). Quella dello Stile del sito, se c'è; altrimenti l'icona di
 * partenza di plumeCMS (sito/assets/favicon.svg, e favicon.ico per i browser che non leggono l'SVG), servita anche a
 * /favicon.ico dal sito (sito/index.php). Con il CMS in una cartella gli indirizzi la portano (SITO_ASSET, cms_base).
 */
function vista_favicon(): string {
    $f = trim((string)design_sito()['favicon']);
    if ($f !== '') return '<link rel="icon" href="' . h($f) . '">';
    return '<link rel="icon" href="' . h(SITO_ASSET) . 'favicon.ico" sizes="48x48">' . "\n" . '<link rel="icon" href="' . h(SITO_ASSET) . 'favicon.svg" type="image/svg+xml">';
}

