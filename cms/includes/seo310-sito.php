<?php
/**
 * 3.1.0 (pacchetto D, SEO e AI): le correzioni del rapporto di analisi che toccano il sito pubblico. Manuale tecnico,
 * capitolo "SEO e AI della 3.1.0" (docs-sviluppo/3.1.0/seo/tecnico.md).
 *
 *  - pagine 2, 3... di blog, categorie, tag e archivi: "Pagina N di M" anche nel titolo principale (H1), il testo
 *    introduttivo solo nella prima, le pagine N indicizzabili nella sitemap, la paginazione con i numeri e "Precedenti"
 *    e "Successivi" (seo310_paginazione, chiamata da vista_paginazione in sito/viste.php);
 *  - le categorie con articoli fra i filtri del blog, quando il modulo del sito non ne dà (le categorie a due clic dalla home);
 *  - la meta description mai vuota (seo310_meta): la descrizione scritta, poi quella del sito, poi l'inizio del testo;
 *  - autore e data visibili sull'articolo e nel JSON-LD (author con il nome, date con il fuso);
 *  - robots.txt: le righe esplicite User-agent + Allow per i robot delle AI non fermati dal pannello;
 *  - l'alt uguale al nome del file nelle pagine prende quello scritto nella libreria dei Media, se c'è.
 * Tutte le funzioni si chiamano con function_exists: un file vecchio rimasto in opcache non rompe la pagina.
 */

/** Oltre quante pagine la paginazione smette di elencarle tutte (prima, ultima, le vicine e le decine). */
const SEO310_PAGINE_TUTTE = 15;
/** Quante pagine vicine a quella aperta si mostrano quando non si elencano tutte. */
const SEO310_PAGINE_VICINE = 3;

// ------------------------------------------------------------
// Pagine 2, 3... degli elenchi
// ------------------------------------------------------------

/**
 * La paginazione di un elenco (/base/, /base/page/2/...). Fino a SEO310_PAGINE_TUTTE pagine i numeri ci sono tutti (come prima),
 * oltre: la prima, l'ultima, le SEO310_PAGINE_VICINE prima e dopo quella aperta e le decine (10, 20...), così ogni pagina resta a
 * pochi clic. "Precedenti" e "Successivi" con il testo, la pagina aperta con aria-current, ogni numero con l'etichetta "Pagina N".
 */
function seo310_paginazione(string $base, int $pagina, int $totale, string $etichetta = 'Pagine'): string {
    if ($totale < 2) return '';
    $pagina = max(1, min($totale, $pagina));
    $link = fn(int $n) => function_exists('sito_paginato') ? sito_paginato($base, $n) : ($n === 1 ? $base : $base . 'page/' . $n . '/');
    $mostra = [];
    for ($n = 1; $n <= $totale; $n++) {
        if ($totale <= SEO310_PAGINE_TUTTE || $n === 1 || $n === $totale || abs($n - $pagina) <= SEO310_PAGINE_VICINE || $n % 10 === 0) $mostra[] = $n;
    }
    $out = '';
    if ($pagina > 1) $out .= '<a class="pag-prec" href="' . h($link($pagina - 1)) . '" rel="prev"><span class="pag-freccia" aria-hidden="true">&larr;</span> ' . h(function_exists('lt') ? lt('Precedenti') : 'Precedenti') . '</a>';
    $prima = 0;
    foreach ($mostra as $n) {
        if ($prima && $n > $prima + 1) $out .= '<span class="pag-salto" aria-hidden="true">&hellip;</span>';
        $out .= $n === $pagina ? '<span aria-current="page">' . $n . '</span>' : '<a href="' . h($link($n)) . '" aria-label="' . h(function_exists('lt') ? lt('Pagina {n}', ['n' => $n]) : 'Pagina ' . $n) . '">' . $n . '</a>';
        $prima = $n;
    }
    if ($pagina < $totale) $out .= '<a class="pag-succ" href="' . h($link($pagina + 1)) . '" rel="next">' . h(function_exists('lt') ? lt('Successivi') : 'Successivi') . ' <span class="pag-freccia" aria-hidden="true">&rarr;</span></a>';
    return '<nav class="paginazione" aria-label="' . h($etichetta) . '">' . $out . '</nav>';
}

/** Il pezzo che si aggiunge al titolo principale (H1) della pagina N >= 2 di un elenco: piccolo, su una riga sua, letto da tutti. */
function seo310_pagina_n_html(int $n, int $totale): string {
    return '<span class="pl-pagina-n"><span class="pl-nascosto-vista">, </span>' . h(function_exists('lt') ? ($totale >= $n ? lt('Pagina {n} di {m}', ['n' => $n, 'm' => $totale]) : lt('Pagina {n}', ['n' => $n])) : 'Pagina ' . $n . ($totale >= $n ? ' di ' . $totale : '')) . '</span>';
}

/**
 * La pagina N (N >= 2) di un elenco: "Pagina N di M" dentro il primo H1 del corpo (vista standard, vista di un tema o disegno
 * dell'editor della pagina Blog). Senza H1, o con un H1 che dice già "Pagina N", il corpo resta com'è. La pagina 1 non cambia.
 */
function seo310_h1_pagina(string $corpo, int $n, int $totale): string {
    if ($n < 2) return $corpo;
    if (!preg_match('~<h1\b[^>]*>(.*?)</h1>~is', $corpo, $m, PREG_OFFSET_CAPTURE)) return $corpo;
    if (preg_match('~\bpagina\s+' . $n . '\b~i', strip_tags($m[1][0]))) return $corpo;
    $fine = $m[1][1] + strlen($m[1][0]);
    return substr($corpo, 0, $fine) . seo310_pagina_n_html($n, $totale) . substr($corpo, $fine);
}

/**
 * Le categorie offerte come filtri in testa al blog: quelle del modulo del sito (filtro blog_filtri) se ce ne sono, altrimenti
 * tutte le categorie con almeno un articolo, nell'ordine del pannello. Prima della 3.1.0 senza modulo non ce n'era nessuna e
 * una categoria si raggiungeva solo da un articolo (quattro clic dalla home per la sua pagina 2).
 */
function seo310_filtri_blog(): array {
    $dal = function_exists('sito_filtri_blog') ? sito_filtri_blog() : [];
    if ($dal) return $dal;
    if (get_setting('seo310_filtri_blog', '1') === '0' || !function_exists('sito_categorie')) return [];
    $out = [];
    foreach (sito_categorie() as $slug => $c) if ((int)$c['count'] > 0) $out[] = (string)$slug;
    return array_slice($out, 0, 30);
}

/**
 * Le pagine N (N >= 2) di blog, categorie e tag che rispondono davvero, indicizzabili e con il canonical: entrano nella sitemap
 * (prima ne restavano fuori: "pagine indicizzabili fuori dalla mappa del sito"). Gli archivi per data restano fuori (noindex),
 * le categorie solo con "Categorie" acceso nella sitemap. lastmod = l'articolo più recente di quella pagina.
 */
function seo310_sitemap_pagine(array $voci): array {
    if (!function_exists('sito_mappa') || !function_exists('sito_meta') || get_setting('seo310_sitemap_pagine', '1') === '0') return $voci;
    try {
        $s = seo_cfg()['sitemap'];
        $redirectDa = function_exists('sito_redirect') ? array_flip(array_column(sito_redirect(), 'da')) : [];
        $gia = array_flip(array_column($voci, 'loc'));
        foreach (sito_mappa() as $k => $v) {
            if (!in_array($v['genere'] ?? '', ['blog', 'archivio'], true) || (int)($v['pagina'] ?? 1) < 2) continue;
            if (($v['genere'] === 'archivio') && (($v['tassonomia'] ?? '') === 'data' || (($v['tassonomia'] ?? '') === 'category' && empty($s['categorie'])))) continue;
            if (isset($redirectDa[$k]) || isset($gia[SITO_URL . $k])) continue;
            $m = sito_meta((string)$k, $v);
            if (($m['robots'] ?? '') !== 'index' || ($m['canonical'] ?? '') === '') continue;
            $ultimo = '';
            foreach ((array)($v['articoli'] ?? []) as $a) $ultimo = max($ultimo, (string)($a['modificato'] ?? ''));
            $voci[] = ['loc' => SITO_URL . $k, 'lastmod' => $ultimo, 'tipo' => $v['genere'] === 'blog' ? 'pagine' : 'categorie', 'immagine' => ''];
        }
    } catch (Throwable $e) {
        error_log('seo310_sitemap_pagine: ' . $e->getMessage());
    }
    return $voci;
}

// ------------------------------------------------------------
// Meta description mai vuota
// ------------------------------------------------------------

/** L'inizio del testo di un HTML pronto per la meta description: senza titoli H1, menu, script; '' se è troppo corto. */
function seo310_testo_inizio(string $html, int $max = 160): string {
    $t = (string)preg_replace('~<(script|style|nav|h1|template|noscript|svg|form|button)\b[^>]*>.*?</\1\s*>~is', ' ', $html);
    $t = (string)preg_replace('~<(br|/p|/h[2-6]|/li|/div)\b[^>]*>~i', ' ', $t);
    $t = trim((string)preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if (mb_strlen($t) < 40) return '';
    return function_exists('sito_descrizione_breve') ? sito_descrizione_breve($t, $max) : mb_substr($t, 0, $max);
}

/** La descrizione generale del sito: quella di SEO e AEO (Titoli e meta), altrimenti quella delle impostazioni del sito. */
function seo310_descrizione_sito(): string {
    $d = function_exists('seo_descrizione_predefinita') ? trim(seo_descrizione_predefinita()) : '';
    if ($d === '') $d = trim((string)cms_impostazione('sito_descrizione', ''));
    return function_exists('sito_descrizione_breve') ? sito_descrizione_breve($d) : $d;
}

/**
 * Una meta description per ogni pagina, mai vuota (prima: blog, glossario e molte pagine senza descrizione). Si usa solo se la
 * pagina non ne ha una: quella scritta vince sempre. $v per riferimento: l'HTML del contenuto calcolato qui resta per la pagina.
 *  - contenuti e home: l'estratto (com'era), poi l'inizio del testo, poi la descrizione del sito;
 *  - blog: l'introduzione del blog, poi la descrizione del sito, poi i titoli degli articoli della pagina;
 *  - categorie, tag, archivi: "Gli articoli di «Nome»" con i primi titoli;
 *  - glossario: quanti termini e di che sito.
 * Nelle pagine N la coda "Pagina N di M." come per le descrizioni scritte (2.39.2).
 */
function seo310_meta(array $meta, array &$v, string $percorso): array {
    if (trim((string)($meta['descrizione'] ?? '')) !== '' || get_setting('seo310_descrizione_auto', '1') === '0') return $meta;
    try {
        $g = (string)($v['genere'] ?? '');
        $titoli = fn(array $art) => implode(', ', array_map(fn($a) => (string)$a['titolo'], array_slice($art, 0, 4)));
        $d = '';
        if (in_array($g, ['home', 'contenuto'], true) && isset($v['c'])) {
            $d = seo310_testo_inizio(function_exists('sito_html_contenuto') ? sito_html_contenuto($v['c']) : '');
            if ($d === '') $d = seo310_descrizione_sito();
        } elseif ($g === 'blog') {
            $d = function_exists('sito_descrizione_breve') ? sito_descrizione_breve((string)cms_impostazione('blog_intro', ''), 140) : '';
            if ($d === '') $d = seo310_descrizione_sito();
            if ($d === '' && !empty($v['articoli'])) $d = sito_descrizione_breve('Gli articoli di ' . SITO_NOME . ': ' . $titoli($v['articoli']) . '.', 140);
        } elseif ($g === 'archivio') {
            $chi = ['category' => 'della categoria', 'tag' => 'con il tag'][$v['tassonomia'] ?? ''] ?? 'del';
            $d = sito_descrizione_breve('Gli articoli ' . $chi . ' «' . (string)$v['nome'] . '» di ' . SITO_NOME . (!empty($v['articoli']) ? ': ' . $titoli($v['articoli']) : '') . '.', 140);
        } elseif ($g === 'glossario') {
            $n = count((array)($v['termini'] ?? []));
            $d = $n . ' ' . ($n === 1 ? 'termine' : 'termini') . ' del glossario di ' . SITO_NOME . ', ognuno con la sua definizione.';
        } else {
            $d = seo310_descrizione_sito();
        }
        $d = trim($d);
        if ($d === '') return $meta;
        $n = (int)($v['pagina'] ?? 1);
        if ($n > 1 && in_array($g, ['blog', 'archivio'], true)) $d .= (preg_match('/[.!?\x{2026}]$/u', $d) ? '' : '.') . ' ' . (function_exists('lt') ? lt('Pagina {n} di {m}', ['n' => $n, 'm' => max($n, (int)($v['totale'] ?? $n))]) : 'Pagina ' . $n . ' di ' . max($n, (int)($v['totale'] ?? $n))) . '.';
        $meta['descrizione'] = $d;
        if (!empty($meta['og']['og:title']) && empty($meta['og']['og:description'])) $meta['og']['og:description'] = $d;
    } catch (Throwable $e) {
        error_log('seo310_meta: ' . $e->getMessage());
    }
    return $meta;
}

// ------------------------------------------------------------
// Autore e data degli articoli
// ------------------------------------------------------------

/**
 * Chi ha scritto un articolo: il profilo pubblico dell'autore (2.64.0, con la sua pagina), altrimenti il campo "Autore" della
 * scheda, altrimenti la persona di SEO e AEO, altrimenti l'autore predefinito, altrimenti il nome del sito. Un nome uguale a
 * quello del sito o dell'organizzazione è un'organizzazione. ['nome', 'url', 'tipo' => Person|Organization, 'profilo' => bool].
 */
function seo310_autore(array $c): array {
    $riga = (array)($c['riga'] ?? []);
    if (function_exists('autori_di') && ($a = autori_di((int)($riga['autore_id'] ?? 0)))) return ['nome' => (string)$a['nome'], 'url' => SITO_URL . autori_url($a), 'tipo' => 'Person', 'profilo' => true];
    $cfg = function_exists('seo_cfg') ? seo_cfg() : [];
    $nome = '';
    foreach ([(string)($riga['author'] ?? ''), (string)($cfg['persona']['nome'] ?? ''), (string)cms_impostazione('autore_predefinito', '')] as $x) if (($nome = trim($x)) !== '') break;
    $org = [mb_strtolower(trim(SITO_NOME)), mb_strtolower(trim((string)($cfg['org']['nome'] ?? ''))), mb_strtolower(trim((string)($cfg['org']['nome_sito'] ?? '')))];
    if ($nome === '') return ['nome' => SITO_NOME, 'url' => SITO_URL . '/', 'tipo' => 'Organization', 'profilo' => false];
    return ['nome' => $nome, 'url' => in_array(mb_strtolower($nome), $org, true) ? SITO_URL . '/' : '', 'tipo' => in_array(mb_strtolower($nome), $org, true) ? 'Organization' : 'Person', 'profilo' => false];
}

/** Autore e data sono da nascondere alla vista (Impostazioni di SEO e AEO)? I dati restano nella pagina e nel JSON-LD. */
function seo310_autore_nascosto(): bool {
    return get_setting('seo310_autore_nascosto', '') === '1';
}

/**
 * La riga dell'autore sotto il titolo dell'articolo, quando non c'è un profilo pubblico (quello lo scrive autori_meta_html):
 * "Scritto da Nome" (prima il nome dell'autore predefinito e basta, e il campo Autore della scheda non si vedeva).
 */
function seo310_autore_html(array $c): string {
    $a = seo310_autore($c);
    if (!empty($a['profilo'])) return '';
    return '<span class="art-autore">Scritto da <span class="art-autore-nome">' . h($a['nome']) . '</span></span>';
}

/** Una data del sito (2026-12-05T10:00:00) con il fuso del server, come la vogliono i motori (2026-12-05T10:00:00+01:00). */
function seo310_iso(string $d): string {
    if ($d === '' || preg_match('~(Z|[+-]\d\d:?\d\d)$~', $d)) return $d;
    try { return (new DateTimeImmutable($d))->format('c'); } catch (Throwable $e) { return $d; }
}

/**
 * I dati per Google dell'articolo: author sempre con il nome (prima un rimando a una persona che, senza il nome in SEO e AEO,
 * non c'era: autore vuoto per i motori), datePublished e dateModified con il fuso. Il profilo pubblico (2.64.0) resta com'è.
 */
function seo310_jsonld_articolo(array $nodi, array $c): array {
    try {
        $a = seo310_autore($c);
        foreach ($nodi as &$n) {
            if (!is_array($n) || !in_array($n['@type'] ?? '', ['BlogPosting', 'Article', 'NewsArticle'], true)) continue;
            if (empty($a['profilo'])) {
                $n['author'] = $a['tipo'] === 'Organization'
                    ? ['@type' => 'Organization', '@id' => seo_jsonld_id('servizio'), 'name' => $a['nome'], 'url' => SITO_URL . '/']
                    : array_filter(['@type' => 'Person', 'name' => $a['nome'], 'url' => $a['url'] ?: null]);
            }
            if (!empty($n['datePublished'])) $n['datePublished'] = seo310_iso((string)$n['datePublished']);
            if (!empty($n['dateModified'])) $n['dateModified'] = seo310_iso((string)$n['dateModified']);
            $GLOBALS['seo310_testa'][] = '<meta name="author" content="' . h($a['nome']) . '">';
        }
        unset($n);
    } catch (Throwable $e) {
        error_log('seo310_jsonld_articolo: ' . $e->getMessage());
    }
    return $nodi;
}

// ------------------------------------------------------------
// robots.txt: i robot delle AI
// ------------------------------------------------------------

/**
 * Le righe esplicite per i robot delle intelligenze artificiali che il pannello non ferma: un gruppo con un User-agent per
 * robot, Allow: / e le stesse esclusioni della regola generale (un robot con il suo gruppo non legge più quello di "*").
 * I robot fermati in SEO e AEO restano con il loro Disallow: /. Spento con l'impostazione seo310_robots_ai = '0'.
 */
function seo310_robots_ai(string $base, array $fermati): string {
    if (function_exists('cms_demo') && cms_demo()) return ''; // 3.16.0: la demo non si indicizza, nemmeno per le AI
    if (get_setting('seo310_robots_ai', '1') === '0' || !defined('SEO_CRAWLER_AI')) return '';
    $bot = array_values(array_filter(array_keys(SEO_CRAWLER_AI), fn($b) => empty($fermati[$b])));
    if (!$bot) return '';
    preg_match_all('/^Disallow:[^\r\n]*$/mi', $base, $m);
    return "# Robot delle intelligenze artificiali: possono leggere il sito (si cambia in SEO e AEO, Globale SEO, robots.txt)\n"
        . implode("\n", array_map(fn($b) => 'User-agent: ' . $b, $bot)) . "\nAllow: /\n" . implode("\n", array_unique($m[0])) . "\n\n";
}

// ------------------------------------------------------------
// La pagina finita
// ------------------------------------------------------------

/**
 * Sulla pagina HTML finita (sito_html, prima dell'alt della libreria): le righe della testa raccolte durante la pagina
 * ($GLOBALS['seo310_testa'], per esempio meta author) e l'alt uguale al nome del file tolto dove la libreria dei Media ha un
 * alt vero per quella foto (media_alt_applica lo mette subito dopo). Senza niente da fare la pagina torna identica.
 */
function seo310_html(string $html, int $codice): string {
    $righe = array_values(array_unique((array)($GLOBALS['seo310_testa'] ?? [])));
    unset($GLOBALS['seo310_testa']);
    if ($righe && $codice === 200 && ($p = stripos($html, '</head>')) !== false) $html = substr($html, 0, $p) . implode("\n", $righe) . "\n" . substr($html, $p);
    if (str_contains($html, '<img') && function_exists('seo310_alt_nome_file') && function_exists('media_alt_tutti') && function_exists('media_alt_chiave')) {
        $lib = media_alt_tutti();
        if ($lib) {
            $html = (string)preg_replace_callback('~<img\b[^>]*>~i', function ($m) use ($lib) {
                $tag = $m[0];
                if (!preg_match('/\ssrc\s*=\s*["\']([^"\']+)["\']/i', $tag, $s) || !preg_match('/\salt\s*=\s*(["\'])(.*?)\1/is', $tag, $a)) return $tag;
                $k = media_alt_chiave($s[1]);
                if ($k === '' || !isset($lib[$k]) || !seo310_alt_nome_file(html_entity_decode($a[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'), $s[1])) return $tag;
                return str_replace($a[0], ' alt=""', $tag);
            }, $html);
        }
    }
    return $html;
}

/**
 * Un testo alternativo che è solo il nome del file ("Nome-Foto" per nome-foto-3fa2b1.jpg, "IMG_2041.jpg", "dsc0001"): non dice
 * cosa c'è nella foto, quindi vale come alt da scrivere. Confronto senza estensione, maiuscole, trattini, trattini bassi e il
 * suffisso casuale che il pannello aggiunge ai nomi; vale anche un alt che finisce con un'estensione d'immagine.
 */
function seo310_alt_nome_file(string $alt, string $url): bool {
    $alt = trim($alt);
    if ($alt === '') return false;
    if (preg_match('/\.(jpe?g|png|webp|gif|svg|avif|heic|bmp)$/i', $alt)) return true;
    $norma = function (string $s): string {
        $s = mb_strtolower(rawurldecode($s));
        $s = (string)preg_replace('/\.(jpe?g|png|webp|gif|svg|avif|heic|bmp)$/i', '', $s);
        $s = (string)preg_replace('/[-_](?=[0-9a-f]*\d)[0-9a-f]{6}$/', '', $s); // il suffisso casuale del caricamento
        $s = (string)preg_replace('/(-scaled|-\d{2,4}x\d{2,4})$/', '', $s);
        return trim((string)preg_replace('/[\s._-]+/u', ' ', $s));
    };
    $file = $norma(basename((string)parse_url($url, PHP_URL_PATH)));
    $a = $norma($alt);
    if ($a === '') return false;
    // Uguale al nome solo se è scritto come un nome di file (senza spazi: "vetrina-bottega-rossi-a1b2c3"); le stesse parole scritte
    // come una frase ("Vetrina bottega rossi") sono un testo che qualcuno ha scelto e restano.
    if ($a === $file && !preg_match('/\s/u', $alt)) return true;
    // un nome da macchina fotografica o telefono scritto come alt
    return function_exists('media_dati_nome_da_fotocamera') && media_dati_nome_da_fotocamera(str_replace(' ', '_', $a) . '.jpg') && preg_match('/\d{3,}/', $a);
}

/**
 * Una proposta di testo alternativo per un'immagine con l'alt uguale al nome del file: il titolo della libreria, poi la prima
 * frase della descrizione, poi il nome del file ripulito (solo se non è un nome da macchina fotografica). '' = nessuna proposta.
 */
function seo310_alt_proposta(string $url, array $dati = []): string {
    foreach (['titolo', 'descrizione'] as $c) {
        $t = trim((string)($dati[$c] ?? ''));
        if ($c === 'descrizione' && $t !== '') $t = trim((string)preg_split('/(?<=[.!?])\s/u', $t)[0]);
        if ($t !== '' && !seo310_alt_nome_file($t, $url)) return mb_substr($t, 0, 150);
    }
    $nome = basename((string)parse_url($url, PHP_URL_PATH));
    if (function_exists('media_dati_nome_da_fotocamera') && media_dati_nome_da_fotocamera($nome)) return '';
    $n = mb_strtolower(rawurldecode($nome));
    $n = (string)preg_replace('/\.(jpe?g|png|webp|gif|svg|avif|heic|bmp)$/i', '', $n);
    $n = (string)preg_replace('/[-_](?=[0-9a-f]*\d)[0-9a-f]{6}$/', '', $n);
    $n = (string)preg_replace('/(-scaled|-\d{2,4}x\d{2,4})$/', '', $n);
    $n = trim((string)preg_replace('/[\s._-]+/u', ' ', $n));
    if (mb_strlen($n) < 3 || !preg_match('/\pL{3,}/u', $n)) return '';
    return mb_strtoupper(mb_substr($n, 0, 1)) . mb_substr($n, 1);
}
