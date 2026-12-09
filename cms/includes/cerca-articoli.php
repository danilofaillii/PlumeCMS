<?php
/**
 * 3.5.0: il motore dei due widget per cercare e filtrare gli articoli (includes/editor-widget-cerca.php) e della loro
 * richiesta pubblica (api/articoli.php). Manuale tecnico, capitolo 88.
 *
 *   Cerca negli articoli (cerca_articoli)      mentre si scrive, sotto la casella gli articoli che corrispondono
 *   Pulsanti delle categorie (filtro_categorie) filtrano una Griglia di articoli o un Ultimi articoli (3.5.1) della stessa pagina
 *                                               senza ricaricare
 *
 * La richiesta pubblica (solo GET, risposta JSON):
 *   azione=cerca    q (1-80 caratteri, al massimo 8 parole), n (1-20), fonte, cat
 *   azione=griglia  cfg + firma (le impostazioni della Griglia o di Ultimi articoli, firmate con HMAC quando la pagina si disegna), cat
 * Escono solo i contenuti che possono uscire in un elenco pubblico (sito_contenuti_elenco('elenco')): mai bozze, programmati
 * non ancora usciti, contenuti "solo per i membri" o assorbiti da un pillar (rediretti). 3.6.0: gli articoli esclusi da Google
 * (robots noindex) escono, come nella pagina dei risultati /?s= e nelle pagine delle categorie: l'esclusione vale per i motori
 * di ricerca (sitemap, feed, llms.txt), non per chi cerca nel sito.
 * Limite di richieste per indirizzo: WQ_LIMITE al minuto (CMS_ARTICOLI_LIMITE nel config per le prove), con la chiave fatta
 * dall'impronta HMAC dell'IP (l'IP non si salva). Cache breve e solo nel browser (private, 60 secondi).
 * Niente errori a video: un guasto risponde 500 con un messaggio in parole e va nel log.
 * Niente variabili in cima al file: si carica anche dentro una funzione (editor_carica_widget_esterni).
 */

const WQ_Q_MAX = 80;          // caratteri della ricerca
const WQ_PAROLE_MAX = 8;      // parole della ricerca
const WQ_RISULTATI_MAX = 20;  // risultati per risposta
const WQ_LIMITE = 120;        // richieste al minuto dallo stesso indirizzo
const WQ_CFG_MAX = 4000;      // byte della configurazione firmata della Griglia
const WQ_SLUG_RE = '/^[a-z0-9][a-z0-9-]{0,99}$/';

/** Le fonti, come quelle della Griglia di articoli: chiave => [nome, tabella] ('' = tutti i contenuti da leggere). */
function wq_fonti(): array {
    $f = ['articoli' => ['Articoli', 'articles']];
    try {
        if (!function_exists('seo_tipi_moduli') && is_file(__DIR__ . '/seo.php')) require_once __DIR__ . '/seo.php';
        if (function_exists('seo_tipi_moduli')) foreach (seo_tipi_moduli() as $k => $t) $f[$k] = [(string)$t['Tanti'], (string)$t['tabella']];
    } catch (Throwable $e) { /* senza database: solo gli articoli */ }
    if (count($f) > 1) $f['tutti'] = ['Tutti i contenuti da leggere', ''];
    return $f;
}

/** Testo senza accenti e in minuscolo, per confrontare "perché" con "perche". */
function wq_piano(string $s): string {
    $s = mb_strtolower($s, 'UTF-8');
    if (class_exists('Normalizer')) { $n = Normalizer::normalize($s, Normalizer::FORM_D); if (is_string($n)) return (string)preg_replace('/\p{Mn}+/u', '', $n); }
    return strtr($s, ['à' => 'a', 'á' => 'a', 'è' => 'e', 'é' => 'e', 'ì' => 'i', 'í' => 'i', 'ò' => 'o', 'ó' => 'o', 'ù' => 'u', 'ú' => 'u', 'ç' => 'c', 'ñ' => 'n']);
}

/** Le parole della ricerca: senza caratteri di controllo, al massimo WQ_PAROLE_MAX. */
function wq_parole(string $q): array {
    $q = trim((string)preg_replace('/[\p{C}]+/u', ' ', $q));
    $p = preg_split('/\s+/u', wq_piano($q), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    return array_slice(array_values(array_unique($p)), 0, WQ_PAROLE_MAX);
}

/** Un indirizzo del sito con la cartella davanti (il sito in una sottocartella). */
function wq_url(string $percorso): string {
    $b = function_exists('cms_sito_base') ? cms_sito_base() : '';
    if ($b === '' || !str_starts_with($percorso, '/') || str_starts_with($percorso, '//') || $percorso === $b || str_starts_with($percorso, $b . '/')) return $percorso;
    return $b . $percorso;
}

/** I nomi delle categorie e dei tag per slug (letti una volta). */
function wq_nomi(): array {
    static $n = null;
    if ($n !== null) return $n;
    $n = ['cat' => [], 'tag' => []];
    try { foreach (sito_categorie() as $s => $c) $n['cat'][$s] = (string)$c['name']; } catch (Throwable $e) {}
    try { foreach (sito_tag() as $s => $t) $n['tag'][$s] = (string)$t['name']; } catch (Throwable $e) {}
    return $n;
}

/** Gli articoli (o i contenuti della fonte) che possono uscire in un elenco pubblico, dal più recente. */
function wq_contenuti(string $fonte = 'articoli', string $cat = ''): array {
    $tab = wq_fonti()[$fonte][1] ?? 'articles';
    $out = [];
    $elenco = sito_contenuti_elenco('elenco');
    // I contenuti "solo per i membri" (addon Area riservata) non escono mai nella ricerca veloce, nemmeno a un membro collegato.
    $riservato = function_exists('membri_contenuto_riservato') && function_exists('membri_riservati') && membri_riservati() ? 'membri_contenuto_riservato' : null;
    foreach ($elenco as $c) {
        // 3.6.0: anche gli articoli esclusi da Google (prima: ($c['seo']['robots'] ?? '') !== 'index' li toglieva).
        if (($c['tipo'] ?? '') !== 'post' || !empty($c['rediretto'])) continue;
        if ($riservato !== null && $riservato($c)) continue;
        if ($tab !== '' && $c['fonte'] !== $tab) continue;
        if ($cat !== '' && !in_array($cat, (array)$c['categorie'], true)) continue;
        $out[] = $c;
    }
    return $out;
}

/** Il riassunto di un contenuto, come la Griglia: riassunto, poi descrizione per Google, poi "In breve". */
function wq_riassunto(array $c, int $parole = 22): string {
    $t = trim((string)($c['estratto'] ?: ($c['seo']['descrizione'] ?: $c['tldr'])));
    if ($t === '') return '';
    $p = preg_split('/\s+/u', $t);
    return implode(' ', array_slice($p, 0, $parole)) . (count($p) > $parole ? '...' : '');
}

/**
 * La ricerca: ogni parola deve stare nel titolo, nel riassunto, nei nomi delle categorie o dei tag (in qualunque ordine,
 * senza badare ad accenti e maiuscole). Prima i titoli che cominciano con la ricerca, poi i titoli che la contengono, poi il
 * resto; a parità, dal più recente. Ritorna [risultati (al massimo $n), totale trovati].
 */
function wq_cerca(string $q, int $n = 6, string $fonte = 'articoli', string $cat = ''): array {
    $parole = wq_parole($q);
    if (!$parole) return [[], 0];
    $intera = implode(' ', $parole);
    $nomi = wq_nomi();
    $trovati = [];
    foreach (wq_contenuti($fonte, $cat) as $i => $c) {
        $titolo = wq_piano((string)$c['titolo']);
        $resto = wq_piano(wq_riassunto($c, 60) . ' ' . (string)$c['tldr'] . ' '
            . implode(' ', array_map(fn($s) => $nomi['cat'][$s] ?? $s, (array)$c['categorie'])) . ' '
            . implode(' ', array_map(fn($s) => $nomi['tag'][$s] ?? $s, (array)$c['tag'])));
        $ok = true; $inTitolo = 0;
        foreach ($parole as $p) {
            $t = str_contains($titolo, $p);
            if (!$t && !str_contains($resto, $p)) { $ok = false; break; }
            if ($t) $inTitolo++;
        }
        if (!$ok) continue;
        $punti = (str_starts_with($titolo, $intera) ? 100 : (str_contains($titolo, $intera) ? 60 : 0)) + $inTitolo * 10;
        $trovati[] = [$punti, $i, $c];
    }
    usort($trovati, fn($a, $b) => $b[0] <=> $a[0] ?: $a[1] <=> $b[1]);
    $nomiCat = $nomi['cat'];
    $ris = [];
    foreach (array_slice($trovati, 0, max(1, min(WQ_RISULTATI_MAX, $n))) as [, , $c]) {
        $cs = (string)($c['categorie'][0] ?? '');
        $ris[] = [
            'titolo' => (string)$c['titolo'],
            'url' => wq_url((string)$c['percorso']),
            'riassunto' => wq_riassunto($c),
            'data' => substr((string)$c['data'], 0, 10),
            'data_testo' => function_exists('sito_data_estesa') && preg_match('/^\d{4}-\d{2}-\d{2}/', (string)$c['data']) ? sito_data_estesa((string)$c['data']) : '',
            'categoria' => $cs !== '' ? (string)($nomiCat[$cs] ?? '') : '',
            'immagine' => (string)($c['immagine']['url'] ?? ''),
        ];
    }
    return [$ris, count($trovati)];
}

/** Le categorie per i pulsanti: [slug => [nome, quanti]], solo quelle con almeno un articolo pubblico. */
function wq_categorie(): array {
    $out = [];
    if (function_exists('sito_categorie')) {
        try { foreach (sito_categorie() as $s => $c) if ((int)$c['count'] > 0) $out[(string)$s] = [(string)$c['name'], (int)$c['count']]; return $out; } catch (Throwable $e) { $out = []; }
    }
    // Nella tela dell'editor, senza i dati del sito: le categorie della tabella, senza conteggio.
    try { foreach (db()->query('SELECT slug, name FROM ' . tbl('categories') . ' ORDER BY sort_order, name')->fetchAll() as $r) $out[(string)$r['slug']] = [(string)$r['name'], -1]; } catch (Throwable $e) {}
    return $out;
}

/** Il segreto per le firme (lo stesso dei moduli del sito). */
function wq_segreto(): string {
    if (!function_exists('moduli_segreto')) require_once __DIR__ . '/moduli.php';
    return moduli_segreto();
}

/** Le impostazioni della Griglia che servono a ridisegnarla, firmate: [cfg in base64, firma]. */
function wq_firma(array $cfg): array {
    $b = base64_encode((string)json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return [$b, hash_hmac('sha256', 'articoli|griglia|' . $b, wq_segreto())];
}

function wq_verifica(mixed $b, mixed $firma): ?array {
    if (!is_string($b) || !is_string($firma) || $b === '' || strlen($b) > WQ_CFG_MAX || !preg_match('/^[a-f0-9]{64}$/', $firma)) return null;
    if (!hash_equals(hash_hmac('sha256', 'articoli|griglia|' . $b, wq_segreto()), $firma)) return null;
    $c = json_decode((string)base64_decode($b, true), true);
    return is_array($c) ? $c : null;
}

/** Le chiavi della Griglia che cambiano quello che si vede (le altre, di stile, stanno già nel CSS della pagina). */
const WQ_GRIGLIA_CHIAVI = ['fonte', 'categoria', 'tag', 'solo_pillar', 'escludi_corrente', 'ordine', 'quanti', 'salta', 'aspetto', 'colonne', 'paginazione', 'per_pagina',
    'mostra_immagine', 'livello', 'mostra_estratto', 'lunghezza_estratto', 'meta_data', 'meta_categoria', 'meta_autore', 'pulsante_testo', 'messaggio_vuoto'];

/** La categoria scelta nell'indirizzo (?cat=slug), se è una categoria vera con articoli; altrimenti ''. */
function wq_cat_indirizzo(): string {
    $c = $_GET['cat'] ?? '';
    if (!is_string($c) || !preg_match(WQ_SLUG_RE, $c)) return '';
    return isset(wq_categorie()[$c]) ? $c : '';
}

/**
 * La Griglia di articoli collegata ai pulsanti delle categorie (la pagina ha un widget filtro_categorie): gli attributi
 * da mettere sul suo contenitore. Lo chiama il disegno della Griglia (editor-widget-extra-c.php).
 */
function wq_griglia_attributi(array $v, array $ctx, string $cat): string {
    $cfg = array_intersect_key($v, array_flip(WQ_GRIGLIA_CHIAVI));
    $cfg['_p'] = (string)($ctx['percorso'] ?? '/');
    [$b, $f] = wq_firma($cfg);
    return ' data-wq-griglia data-cfg="' . h($b) . '" data-firma="' . h($f) . '" data-api="' . h(cms_base() . '/api/articoli.php') . '"' . ($cat !== '' ? ' data-wq-cat="' . h($cat) . '"' : '');
}

/** 3.5.1: le chiavi di Ultimi articoli che cambiano quello che si vede (colonne, spazi e colori stanno nel CSS della pagina). */
const WQ_ARTICOLI_CHIAVI = ['numero', 'solo_pillar', 'categoria'];

/**
 * 3.5.1: Ultimi articoli collegato ai pulsanti delle categorie, come la Griglia: gli attributi del suo contenitore. Le impostazioni
 * firmate portano '_t' => 'articoli' (senza '_t' sono di una Griglia, come nelle pagine fatte con la 3.5.0). Lo chiama il disegno
 * del widget (editor_disegna_widget, includes/editor-widget.php).
 */
function wq_articoli_attributi(array $v, array $ctx, string $cat): string {
    $cfg = array_intersect_key($v, array_flip(WQ_ARTICOLI_CHIAVI));
    $cfg['_t'] = 'articoli';
    $cfg['_p'] = (string)($ctx['percorso'] ?? '/');
    [$b, $f] = wq_firma($cfg);
    return ' data-wq-griglia data-wq-tipo="articoli" data-cfg="' . h($b) . '" data-firma="' . h($f) . '" data-api="' . h(cms_base() . '/api/articoli.php') . '"' . ($cat !== '' ? ' data-wq-cat="' . h($cat) . '"' : '');
}

// ------------------------------------------------------------
// La richiesta pubblica (api/articoli.php)
// ------------------------------------------------------------

/** Risponde in JSON e chiude. */
function wq_json(int $codice, array $dati, bool $cache = false): never {
    http_response_code($codice);
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex');
    header('Cache-Control: ' . ($cache ? 'private, max-age=60' : 'no-store'));
    echo json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    exit;
}

/** Il limite delle richieste: vero se chi chiede ha passato WQ_LIMITE in un minuto. */
function wq_troppi(): bool {
    $max = defined('CMS_ARTICOLI_LIMITE') ? max(1, (int)CMS_ARTICOLI_LIMITE) : WQ_LIMITE;
    $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $chiave = 'articoli:' . substr(hash_hmac('sha256', 'articoli|ip|' . $ip, wq_segreto()), 0, 32);
    return !sicurezza_limite($chiave, $max, 60);
}

/** La richiesta: GET azione=cerca o azione=griglia. */
function wq_api(): never {
    $metodo = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (!in_array($metodo, ['GET', 'HEAD'], true)) { header('Allow: GET'); wq_json(405, ['errore' => 'Si chiede solo in lettura.']); }
    $azione = is_string($_GET['azione'] ?? null) ? $_GET['azione'] : '';
    if (!in_array($azione, ['cerca', 'griglia'], true)) wq_json(404, ['errore' => 'Richiesta sconosciuta.']);
    try {
        if (wq_troppi()) { header('Retry-After: 60'); wq_json(429, ['errore' => 'Troppe ricerche in poco tempo: riprova fra un minuto.']); }
        $cat = $_GET['cat'] ?? '';
        if (!is_string($cat)) wq_json(400, ['errore' => 'Categoria non valida.']);
        if ($cat !== '' && (!preg_match(WQ_SLUG_RE, $cat) || !isset(wq_categorie()[$cat]))) wq_json(404, ['errore' => 'Questa categoria non c\'è.']);
        if ($azione === 'cerca') {
            $q = $_GET['q'] ?? '';
            if (!is_string($q)) wq_json(400, ['errore' => 'Ricerca non valida.']);
            $q = trim($q);
            if (mb_strlen($q, 'UTF-8') > WQ_Q_MAX || !mb_check_encoding($q, 'UTF-8')) wq_json(400, ['errore' => 'La ricerca è troppo lunga: usa al massimo ' . WQ_Q_MAX . ' caratteri.']);
            $n = $_GET['n'] ?? '6';
            $n = is_string($n) && ctype_digit($n) ? max(1, min(WQ_RISULTATI_MAX, (int)$n)) : 6;
            $fonte = $_GET['dove'] ?? 'articoli';
            $fonte = is_string($fonte) && isset(wq_fonti()[$fonte]) ? $fonte : 'articoli';
            [$ris, $tot] = $q === '' ? [[], 0] : wq_cerca($q, $n, $fonte, $cat);
            wq_json(200, ['q' => $q, 'totale' => $tot, 'risultati' => $ris, 'tutti' => wq_url('/') . '?s=' . rawurlencode($q)], true);
        }
        // azione=griglia: la Griglia ridisegnata con la categoria scelta ('' = come l'ha impostata il proprietario).
        $cfg = wq_verifica($_GET['cfg'] ?? null, $_GET['firma'] ?? null);
        if ($cfg === null) wq_json(403, ['errore' => 'Questa griglia non si può filtrare da qui: ricarica la pagina.']);
        wq_json(200, ['cat' => $cat, 'html' => wq_griglia_html($cfg, $cat)], true);
    } catch (Throwable $e) {
        error_log('articoli (cerca e filtra): ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
        wq_json(500, ['errore' => 'Qualcosa non è andato: riprova fra un momento.']);
    }
}

/** Il contenuto della Griglia di articoli con la categoria $cat, dalle impostazioni firmate (senza il contenitore). */
function wq_griglia_html(array $cfg, string $cat): string {
    require_once __DIR__ . '/editor.php';
    editor_carica_widget_esterni();
    if (!function_exists('vista_scheda') && is_file(dirname(__DIR__) . '/sito/viste.php')) require_once dirname(__DIR__) . '/sito/viste.php';
    if (!function_exists('ewx_griglia_disegna')) return '';
    $percorso = is_string($cfg['_p'] ?? null) && preg_match('~^/[a-z0-9/._-]{0,190}$~i', $cfg['_p']) ? $cfg['_p'] : '/';
    $tipo = ($cfg['_t'] ?? '') === 'articoli' ? 'articoli' : 'griglia_contenuti';
    unset($cfg['_p'], $cfg['_t']);
    // 3.5.1: Ultimi articoli (le sue schede del sito, con i suoi filtri e la categoria scelta).
    if ($tipo === 'articoli') {
        if (!function_exists('editor_articoli_disegna')) return '';
        $v = editor_valori('articoli', editor_pulisci_impostazioni('articoli', array_intersect_key($cfg, array_flip(WQ_ARTICOLI_CHIAVI))));
        $salva = $GLOBALS['editor_percorso'] ?? null;
        $GLOBALS['editor_percorso'] = $percorso;
        try { $html = editor_articoli_disegna($v, $cat); } finally { $GLOBALS['editor_percorso'] = $salva; }
        return function_exists('cms_con_cartella') ? cms_con_cartella($html) : $html;
    }
    $v = editor_valori('griglia_contenuti', $cfg);
    $css = [];
    $html = ewx_griglia_disegna($v, ['id' => 'wq', 'sel' => '.ed-wq', 'anteprima' => false, 'percorso' => $percorso, 'css' => &$css], $cat);
    return function_exists('cms_con_cartella') ? cms_con_cartella($html) : $html;
}
