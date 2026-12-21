<?php
/**
 * I contenuti pubblici del sito, come li vede chi visita: articoli, pagine, glossario, i tipi dei moduli,
 * categorie, tag, redirect. Usati dal sito nuovo (sito/).
 *
 * Ogni contenuto è un array con la stessa forma per tutti i tipi. L'HTML si calcola solo quando
 * serve (sito_html_contenuto), perché l'elenco completo si costruisce a ogni richiesta.
 * "Uscito" vuol dire: stato pubblicato e data e ora già passate. Un articolo programmato
 * compare da solo al minuto giusto, senza cron.
 */

require_once __DIR__ . '/sito.php';
// 3.16.0: il sito in più lingue (includes/lingue.php). Spento di partenza: tutto resta com'era.
if (is_file(__DIR__ . '/lingue.php')) require_once __DIR__ . '/lingue.php';

// 2.5.0: copia di riserva per i pochi secondi dopo un aggiornamento in cui opcache può avere ancora il sito.php di prima
// (senza questa funzione): altrimenti la home va in 500. Con il sito.php nuovo questa non si definisce.
if (!function_exists('sito_4byte_veri')) {
    function sito_4byte_veri(string $s): string {
        if (!str_contains($s, '&#')) return $s;
        return (string)preg_replace_callback('/&#(?:x([0-9a-f]{5,6})|(\d{5,7}));/i', function ($m) {
            $n = $m[1] !== '' ? hexdec($m[1]) : (int)$m[2];
            return $n >= 0x10000 && $n <= 0x10FFFF ? mb_chr($n, 'UTF-8') : $m[0];
        }, $s);
    }
}

function sito_iso(string $d, string $t = '00:00:00'): string {
    return substr($d, 0, 10) . 'T' . substr($t ?: '00:00:00', 0, 8);
}

function sito_faq_da_json($j): array {
    $v = json_decode((string)$j, true);
    return is_array($v) ? array_values(array_filter($v, fn($f) => !empty($f['domanda']) && !empty($f['risposta']))) : [];
}

function sito_immagine(string $img): ?array {
    if ($img === '') return null;
    // 2.38.0: in un sito in una cartella l'indirizzo salvato dalla libreria ha già la cartella (/test/uploads/...): prima usciva
    // con la cartella tre volte (og:image e JSON-LD). Nella radice del dominio il risultato è quello di sempre.
    if (!preg_match('~^https?://~', $img)) {
        $origine = (string)preg_replace('~^(https?://[^/]+).*$~', '$1', SITO_URL);
        $base = cms_base();
        $img = $base !== '' && str_starts_with($img, $base . '/') ? $origine . $img : $origine . $base . '/' . ltrim($img, '/');
    }
    return ['url' => $img, 'alt' => ''];
}

/** Redirect attivi, una volta per richiesta. */
function sito_redirect(): array {
    static $r = null;
    if ($r !== null) return $r;
    $r = db()->query('SELECT da, a, codice, confronto, origine FROM ' . tbl('redirect') . ' WHERE attivo = 1 ORDER BY id')->fetchAll();
    foreach ($r as &$x) $x['codice'] = (int)$x['codice'];
    return $r;
}

function sito_uscito(array $riga, array $stati = ['published', 'scheduled']): bool {
    if (!empty($riga['cestino'])) return false;
    if (sito_anteprima()) return true;
    return in_array($riga['status'], $stati, true) && strtotime($riga['publish_date'] . ' ' . ($riga['publish_time'] ?? '00:00:00')) <= time();
}

/** Anteprima dal pannello (?preview=1 con la sessione dell'admin): bozze e programmati si vedono come fossero usciti. */
function sito_anteprima(): bool {
    return defined('SITO_ANTEPRIMA') && SITO_ANTEPRIMA;
}

/** Le colonne di una tabella tranne quelle pesanti: l'elenco completo si legge a ogni pagina. */
function sito_colonne_leggere(string $tab, array $pesanti): string {
    $c = array_diff(db()->query('SHOW COLUMNS FROM ' . tbl($tab))->fetchAll(PDO::FETCH_COLUMN), $pesanti);
    return implode(', ', array_map(fn($x) => "`$x`", $c));
}

/** Il campo pesante di una riga, letto solo per la pagina che lo mostra. */
function sito_campo(string $tab, string $campo, int $id): string {
    $st = db()->prepare("SELECT `$campo` FROM " . tbl($tab) . ' WHERE id = :id');
    $st->execute([':id' => $id]);
    return (string)$st->fetchColumn();
}

/**
 * Tutti i contenuti pubblici, senza HTML. Una volta per richiesta.
 * Comprende gli articoli assorbiti dai pillar (rediretto = true): servono agli archivi per data
 * e a /?p=ID, gli indirizzi di prima.
 */
function sito_contenuti(): array {
    static $tutti = null;
    if ($tutti !== null) return $tutti;
    sito_schema_aggiorna();
    $daRedirect = array_flip(array_column(sito_redirect(), 'da'));
    $tutti = [];

    $righe = db()->query('SELECT ' . sito_colonne_leggere('articles', ['content', 'struttura', 'struttura_bozza']) . ", ((struttura IS NOT NULL AND struttura <> '')" . (sito_anteprima() ? " OR (struttura_bozza IS NOT NULL AND struttura_bozza <> '')" : '') . ") AS con_editor FROM " . tbl('articles') . '
        WHERE cestino IS NULL AND (' . (sito_anteprima() ? '1' : "(status IN ('published','scheduled') AND TIMESTAMP(publish_date, publish_time) <= NOW()) OR wp_id IS NOT NULL") . ')')->fetchAll();
    foreach ($righe as $a) {
        $percorso = '/' . $a['slug'] . '/';
        // 3.16.0: un articolo in un'altra lingua ha il prefisso (/en/slug/); con la sua lingua spenta non esce.
        $lingueA = function_exists('lingue_attive') && lingue_attive();
        if ($lingueA && ($percorso = lingue_percorso('articles', $a, $percorso)) === null) continue;
        if (!$lingueA && (string)($a['lingua'] ?? '') !== '') continue; // tutte le lingue in più spente: le traduzioni non escono
        $rediretto = isset($daRedirect[$percorso]);
        if (!sito_uscito($a) && !$rediretto) continue;
        $tutti[] = ($lingueA ? ['lingua' => lingue_di_riga($a) ?: lingue_principale()] : []) + [
            'tipo' => 'post', 'fonte' => 'articles', 'riga' => $a,
            'id' => (int)($a['wp_id'] ?: 2000000 + $a['id']),
            'slug' => $a['slug'], 'percorso' => $percorso, 'titolo' => $a['title'],
            'data' => sito_iso($a['publish_date'], $a['publish_time']),
            // 2.64.0: la data di modifica vera (includes/seo-contenuti.php): cambia solo con la sostanza, mai prima dell'uscita.
            'modificato' => function_exists('seo_c_modificato') ? seo_c_modificato($a, sito_iso($a['publish_date'], $a['publish_time'])) : str_replace(' ', 'T', (string)$a['updated_at']),
            'estratto' => sito_4byte_veri(strip_tags((string)($a['excerpt'] ?? ''))), // audit 2026-11: le emoji salvate come entità
            'categorie' => array_values(sito_lista($a['categorie'] ?? '') ?: array_filter([$a['category']])),
            'tag' => array_values(sito_lista($a['tag_slugs'] ?? '') ?: array_map('sito_slug', sito_lista($a['tags'] ?? ''))),
            'immagine' => sito_immagine($a['immagine_url'] ?: (string)$a['featured_image']),
            'seo' => [
                'titolo' => (string)$a['seo_title'],
                'descrizione' => (string)($a['seo_description'] ?: $a['meta_description']),
                'keyword' => (string)$a['keyword_target'], 'canonical' => '',
                'robots' => sito_robots_articolo($a), 'immagine_social' => '',
            ],
            'tldr' => sito_4byte_veri((string)$a['tldr']), 'faq' => sito_faq_da_json($a['faq']),
            // Pillar: solo il tipo. La lunghezza da sola non basta: anche cluster vecchi superano le 3500 parole.
            'pillar' => $a['type'] === 'pillar',
            'servizio' => [], 'rediretto' => $rediretto, 'editor' => (bool)$a['con_editor'],
        ];
    }

    // I contenuti dei moduli (per esempio un catalogo), nello stesso formato.
    $tutti = cms_filtro('sito_contenuti', $tutti, $daRedirect);

    $home = (string)get_setting('pagina_home', '');
    // Una pagina esce con il testo della scheda oppure con la struttura dell'editor (che vince).
    foreach (db()->query('SELECT ' . sito_colonne_leggere('pages', ['html', 'content', 'struttura', 'struttura_bozza']) . ", ((struttura IS NOT NULL AND struttura <> '')" . (sito_anteprima() ? " OR (struttura_bozza IS NOT NULL AND struttura_bozza <> '')" : '') . ") AS con_editor FROM " . tbl('pages')
        . ' WHERE cestino IS NULL AND ' . (sito_anteprima() ? '1' : "status = 'published' AND (publish_at IS NULL OR publish_at <= NOW())")
        . " AND ((html IS NOT NULL AND html <> '') OR (struttura IS NOT NULL AND struttura <> '')" . (sito_anteprima() ? " OR (struttura_bozza IS NOT NULL AND struttura_bozza <> '')" : '') . ")")->fetchAll() as $p) { // 2.28.0: in anteprima anche una bozza mai pubblicata (le pagine per zona nascono così)
        $percorso = $p['slug'] === $home ? '/' : '/' . $p['slug'] . '/';
        // 3.16.0: una pagina in un'altra lingua: /en/slug/ (la traduzione della home: /en/); con la sua lingua spenta non esce.
        $lingueP = function_exists('lingue_attive') && lingue_attive();
        if ($lingueP) {
            if (lingue_di_riga($p) !== '') $percorso = '/' . $p['slug'] . '/';
            if (($percorso = lingue_percorso('pages', $p, $percorso)) === null) continue;
        } elseif ((string)($p['lingua'] ?? '') !== '') continue; // tutte le lingue in più spente: le traduzioni non escono
        $servizio = json_decode((string)$p['servizio'], true);
        $tutti[] = ($lingueP ? ['lingua' => lingue_di_riga($p) ?: lingue_principale()] : []) + [
            'tipo' => 'page', 'fonte' => 'pages', 'riga' => $p,
            'id' => (int)($p['wp_id'] ?: 3000000 + $p['id']),
            'slug' => $p['slug'], 'percorso' => $percorso, 'titolo' => $p['title'],
            'data' => str_replace(' ', 'T', (string)($p['publish_at'] ?: $p['created_at'])),
            'modificato' => function_exists('seo_c_modificato') ? seo_c_modificato($p, str_replace(' ', 'T', (string)($p['publish_at'] ?: $p['created_at']))) : str_replace(' ', 'T', (string)$p['updated_at']), // 2.64.0
            'estratto' => '', 'categorie' => [], 'tag' => [],
            'immagine' => sito_immagine((string)$p['immagine_url']),
            'seo' => [
                'titolo' => (string)$p['seo_title'], 'descrizione' => (string)($p['seo_description'] ?: $p['meta_description']),
                'keyword' => (string)($p['keyword_target'] ?? ''), 'canonical' => '', 'robots' => $p['robots'] === 'noindex' ? 'noindex' : 'index', 'immagine_social' => '', // 2.35.0: la parola chiave delle pagine
            ],
            'tldr' => sito_4byte_veri((string)$p['tldr']), 'faq' => sito_faq_da_json($p['faq']), 'pillar' => false,
            'servizio' => is_array($servizio) ? $servizio : [], 'rediretto' => isset($daRedirect[$percorso]),
            'editor' => (bool)$p['con_editor'],
        ];
    }

    foreach (db()->query('SELECT ' . sito_colonne_leggere('glossario', ['html']) . ' FROM ' . tbl('glossario') . " WHERE status = 'published'")->fetchAll() as $g) {
        $tutti[] = [
            'tipo' => 'glossario', 'fonte' => 'glossario', 'riga' => $g,
            'id' => (int)($g['wp_id'] ?: 4000000 + $g['id']),
            'slug' => $g['slug'], 'percorso' => '/glossario/' . $g['slug'] . '/', 'titolo' => $g['title'],
            'data' => str_replace(' ', 'T', (string)($g['publish_at'] ?: $g['updated_at'])),
            'modificato' => str_replace(' ', 'T', (string)$g['updated_at']),
            'estratto' => '', 'categorie' => [], 'tag' => [], 'immagine' => null,
            'seo' => ['titolo' => '', 'descrizione' => '', 'keyword' => '', 'canonical' => '', 'robots' => 'noindex', 'immagine_social' => ''],
            'tldr' => (string)$g['definizione'], 'faq' => [], 'pillar' => false, 'servizio' => [], 'rediretto' => false,
        ];
    }

    // Gli articoli più recenti prima.
    usort($tutti, fn($a, $b) => strcmp($b['data'], $a['data']));
    return $tutti;
}

/**
 * 2.1: i contenuti che possono uscire in un elenco pubblico, con titolo e riassunto: la ricerca del sito ($dove 'cerca'),
 * i feed ('feed'), la sitemap e la coda di IndexNow ('sitemap'), llms.txt e llms-full.txt ('llms'), blog, categorie, tag,
 * archivi per data, conteggi e widget con gli ultimi articoli ('elenco').
 * Filtro contenuti_elenco($tutti, $dove): un addon toglie i suoi (l'Area riservata toglie i contenuti "solo per i membri",
 * e li lascia nella ricerca a un membro collegato). Senza addon è sito_contenuti(), uguale.
 */
function sito_contenuti_elenco(string $dove): array {
    $tutti = array_values((array)cms_filtro('contenuti_elenco', sito_contenuti(), $dove));
    // 3.16.0: sul sito in più lingue gli elenchi (blog, archivi, widget, ricerca, feed) mostrano solo la lingua della pagina.
    return function_exists('lingue_filtra_elenco') ? lingue_filtra_elenco($tutti, $dove) : $tutti;
}

/** HTML del contenuto, calcolato una volta sola. */
function sito_html_contenuto(array &$c): string {
    if (isset($c['html'])) return $c['html'];
    // 2.0.0: un addon può dare al posto del testo un avviso (per esempio un contenuto "solo per i membri", visto da chi non
    // è entrato): vale per i feed, llms-full.txt, la ricerca e i widget che mostrano il testo. null = il testo vero.
    $chiuso = cms_filtro('contenuto_riservato', null, $c);
    if (is_string($chiuso)) return $c['html'] = $chiuso;
    $r = $c['riga'];
    if ($c['rediretto']) return $c['html'] = '';
    $id = (int)$r['id'];
    switch ($c['fonte']) {
        case 'articles':
            if (!empty($c['editor'])) return $c['html'] = sito_senza_segni_titoli(sito_pagina_editor($c)[0]);
            return $c['html'] = sito_html_articolo($r + ['content' => sito_campo('articles', 'content', $id)]);
        case 'pages':
            if (!empty($c['editor'])) return $c['html'] = sito_senza_segni_titoli(sito_pagina_editor($c)[0]);
            return $c['html'] = sito_campo('pages', 'html', $id);
        default:
            // Un tipo di un modulo (per esempio un catalogo) disegna il suo HTML; altrimenti la colonna html.
            $html = cms_filtro('sito_html_contenuto', null, $c);
            if (is_string($html)) return $c['html'] = $html;
            if (!empty($c['editor'])) return $c['html'] = sito_senza_segni_titoli(sito_pagina_editor($c)[0]);
            return $c['html'] = sito_campo($c['fonte'], 'html', $id);
    }
}

/** 3.1.0: l'HTML dell'editor senza i segni dei titoli a livello fisso (data-liv-fisso), per chi lo usa fuori dalla pagina. */
function sito_senza_segni_titoli(string $html): string {
    return str_contains($html, ' data-liv-fisso') ? str_replace(' data-liv-fisso', '', $html) : $html;
}

/** Una pagina fatta con l'editor: [html, css, faq]. Calcolata una volta per richiesta. */
function sito_pagina_editor(array &$c): array {
    if (isset($c['editor_disegno'])) return $c['editor_disegno'];
    require_once __DIR__ . '/editor.php';
    $albero = editor_decodifica(sito_campo($c['fonte'], 'struttura', (int)$c['riga']['id']));
    // In anteprima dal pannello, un contenuto non ancora pubblicato dall'editor mostra la sua bozza.
    if (!$albero && sito_anteprima()) $albero = editor_decodifica(sito_campo($c['fonte'], 'struttura_bozza', (int)$c['riga']['id']));
    $albero = $albero ?? ['elementi' => []];
    [$html, $css] = editor_disegna($albero, $c['percorso']);
    return $c['editor_disegno'] = [$html, $css, editor_faq($albero)];
}

/** Categorie con robots: quello salvato, oppure noindex se vuota o se un modulo la nasconde. */
function sito_categorie(): array {
    static $c = null;
    if ($c !== null) return $c;
    $conta = [];
    foreach (sito_contenuti_elenco('elenco') as $x) if ($x['tipo'] === 'post' && !$x['rediretto']) foreach ($x['categorie'] as $s) $conta[$s] = ($conta[$s] ?? 0) + 1;
    $c = [];
    foreach (db()->query('SELECT * FROM ' . tbl('categories') . ' ORDER BY sort_order, name')->fetchAll() as $r) {
        $n = $conta[$r['slug']] ?? 0;
        $robots = in_array($r['robots'], ['index', 'noindex'], true) ? $r['robots']
            : (($n === 0 || in_array($r['slug'], sito_categorie_noindex(), true)) ? 'noindex' : 'index');
        $c[$r['slug']] = ['id' => (int)$r['id'], 'slug' => $r['slug'], 'name' => $r['name'], 'description' => (string)$r['description'], 'count' => $n, 'robots' => $robots];
    }
    return $c;
}

function sito_tag(): array {
    static $t = null;
    if ($t !== null) return $t;
    $conta = [];
    foreach (sito_contenuti_elenco('elenco') as $x) if ($x['tipo'] === 'post' && !$x['rediretto']) foreach ($x['tag'] as $s) $conta[$s] = ($conta[$s] ?? 0) + 1;
    $t = [];
    foreach (db()->query('SELECT * FROM ' . tbl('tags') . ' ORDER BY name')->fetchAll() as $r) {
        $t[$r['slug']] = ['id' => (int)$r['id'], 'slug' => $r['slug'], 'name' => $r['name'], 'count' => $conta[$r['slug']] ?? 0, 'robots' => 'noindex'];
    }
    return $t;
}
