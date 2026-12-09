<?php
/**
 * 3.0.0 (nucleo): il disegno della scheda per i widget elenco (come il Loop Builder di Elementor).
 *
 * Un disegno è un modello di tipo "scheda" (includes/modelli.php) costruito con l'editor visuale; i testi, i link e le immagini
 * usano i campi della voce corrente con il segnaposto {{campo:titolo}}, {{campo:immagine}}... (includes/nucleo-dati.php). I widget
 * elenco ricevono il campo "Disegno della scheda" (wn_scheda): vuoto, il widget esce come oggi, identico al byte; con un disegno,
 * editor_disegna_elemento_widget() chiama nucleo_schede_disegna(), che prende le voci dall'adattatore del widget e disegna il
 * modello una volta per voce, con $GLOBALS['nucleo_campo'] = i campi della voce.
 *
 * Adattatori di partenza: Ultimi articoli (articoli), Griglia di articoli (griglia_contenuti), Prodotti della Vetrina
 * (vetrina_prodotti), Eventi con iscrizione (eventi_iscrizione). Un addon ne aggiunge uno suo con nucleo_schede_registra().
 */

/** Registra (o legge) l'adattatore di un widget: callable(array $v, array $ctx): ?array di voci [campo => valore]. */
function nucleo_schede_registra(?string $tipo = null, ?callable $voci = null): array {
    static $r = [];
    if ($tipo !== null && $voci !== null && preg_match('/^[a-z][a-z0-9_]{1,40}$/', $tipo)) $r[$tipo] = $voci;
    return $r;
}

/** I widget che hanno il campo "Disegno della scheda". */
function nucleo_schede_widget(): array {
    return array_values(array_unique(array_merge(['articoli', 'griglia_contenuti', 'vetrina_prodotti', 'eventi_iscrizione'], array_keys(nucleo_schede_registra()))));
}

/** I disegni pubblicati per la tendina: ['' => 'Quella di sempre', id => nome]. */
function nucleo_schede_opzioni(): array {
    $o = ['' => 'Quella di sempre del widget'];
    if (!function_exists('modelli_tutti') && is_file(__DIR__ . '/modelli.php')) { try { require_once __DIR__ . '/modelli.php'; } catch (Throwable $e) {} }
    if (!function_exists('modelli_tutti')) return $o;
    try { foreach (modelli_tutti() as $m) if (($m['tipo'] ?? '') === 'scheda' && empty($m['cestino'])) $o[(string)$m['id']] = (string)$m['nome'] . ($m['status'] === 'published' ? '' : ' (in bozza: sul sito non esce)'); } catch (Throwable $e) {}
    return $o;
}

/** Il controllo da aggiungere ai widget elenco (chiamata da editor_definizioni()). */
function nucleo_schede_controlli(string $tipo): array {
    if (!in_array($tipo, nucleo_schede_widget(), true)) return [];
    return [ec('wn_scheda', 'scelta', 'Disegno della scheda', '', 'contenuto', ['sezione' => 'Disegno della scheda', 'opzioni' => nucleo_schede_opzioni(), 'accetta' => '/^\d{1,9}$/',
        'aiuto' => 'Vuoto: le schede di sempre. Un disegno lo crei in Editor > Disegni delle schede, con i campi della voce (titolo, immagine, riassunto...).'])];
}

/** Il disegno di partenza di una scheda nuova: immagine, data e categoria, titolo, riassunto, link. */
function nucleo_schede_albero_partenza(): array {
    require_once __DIR__ . '/editor.php';
    return editor_valida(['elementi' => [editor_sezione([
        editor_widget('immagine', ['immagine' => '{{campo:immagine}}', 'alt' => '{{campo:titolo}}', 'link' => ['url' => '{{campo:link}}', 'nuova' => false]]),
        editor_widget('testo', ['contenuto' => '<p>{{campo:data}} &middot; {{campo:categoria}}</p>']),
        editor_widget('titolo', ['testo' => '{{campo:titolo}}', 'livello' => 'h3']),
        editor_widget('testo', ['contenuto' => '<p>{{campo:riassunto}}</p>']),
        editor_widget('pulsanti', ['voci' => [['testo' => 'Leggi', 'link' => '{{campo:link}}', 'stile' => 'filo', 'nuova' => false]]]),
    ], ['larghezza' => 'piena', 'spazio_sopra' => ['d' => 0, 'm' => 0], 'spazio_sotto' => ['d' => 0, 'm' => 0]])]]) ?? ['versione' => 1, 'elementi' => []];
}

/** Dove è usato un disegno: i contenuti con "wn_scheda":"<id>". */
function nucleo_schede_dove(int $id): array {
    $out = [];
    $ago = '%"wn_scheda":"' . $id . '"%';
    foreach (['pages' => ['pagine', 'title'], 'articles' => ['articoli', 'title'], 'modelli' => ['modelli', 'nome']] as $tab => [$tipo, $col]) {
        try {
            $st = db()->prepare('SELECT id, ' . $col . ' AS t FROM ' . tbl($tab) . ' WHERE struttura LIKE ? OR struttura_bozza LIKE ?');
            $st->execute([$ago, $ago]);
            foreach ($st->fetchAll() as $r) $out[] = ['tipo' => $tipo, 'id' => (int)$r['id'], 'titolo' => (string)$r['t']];
        } catch (Throwable $e) {}
    }
    return $out;
}

/** Testo semplice, accorciato a $parole parole. */
function nucleo_schede_breve(string $t, int $parole = 30): string {
    $t = trim((string)preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    $p = explode(' ', $t);
    return count($p) > $parole ? implode(' ', array_slice($p, 0, $parole)) . '...' : $t;
}

/** Un contenuto del sito (articolo, pagina, tipo di un modulo) come campi di una scheda. */
function nucleo_schede_da_contenuto(array $c): array {
    $cat = $c['categorie'][0] ?? '';
    $img = $c['immagine'] ?? '';
    if (is_array($img)) $img = (string)($img['url'] ?? $img['src'] ?? '');
    return ['titolo' => (string)$c['titolo'], 'link' => (string)$c['percorso'], 'immagine' => (string)$img,
        'riassunto' => nucleo_schede_breve((string)($c['estratto'] ?? '') ?: (string)($c['seo']['descrizione'] ?? '')),
        'data' => !empty($c['data']) && ($c['tipo'] ?? 'post') === 'post' && function_exists('sito_data_estesa') ? sito_data_estesa((string)$c['data']) : '', // 3.5.1: una pagina senza data
        'categoria' => $cat !== '' && function_exists('sito_categorie') ? (string)(sito_categorie()[$cat]['name'] ?? '') : ''];
}

/** Le voci di un widget elenco, con gli stessi filtri del widget; null se il widget non ha adattatore. */
function nucleo_schede_voci(string $tipo, array $v, array $ctx): ?array {
    // 3.5.1: nella pagina dei risultati della ricerca (vista_cerca_editor in sito/viste.php) il widget elenco del blog mostra i
    // contenuti trovati, con il suo disegno della scheda.
    if (in_array($tipo, ['articoli', 'griglia_contenuti'], true) && is_array($GLOBALS['sito_cerca_elenco'] ?? null) && empty($GLOBALS['sito_cerca_elenco']['preso'])) {
        $GLOBALS['sito_cerca_elenco']['preso'] = true;
        return array_map('nucleo_schede_da_contenuto', (array)$GLOBALS['sito_cerca_elenco']['articoli']);
    }
    $reg = nucleo_schede_registra();
    if (isset($reg[$tipo])) { try { return ($reg[$tipo])($v, $ctx); } catch (Throwable $e) { return []; } }
    switch ($tipo) {
        case 'articoli':
            if (!function_exists('sito_ultimi')) return [];
            $cat = trim((string)($v['categoria'] ?? ''));
            $art = sito_ultimi(max(1, min(12, (int)($v['numero'] ?? 3))), fn($a) => (empty($v['solo_pillar']) || $a['pillar']) && ($cat === '' || in_array($cat, $a['categorie'], true)));
            return array_map('nucleo_schede_da_contenuto', $art);
        case 'griglia_contenuti':
            if (!function_exists('sito_contenuti_elenco')) return [];
            $cat = trim((string)($v['categoria'] ?? '')); $tag = trim((string)($v['tag'] ?? ''));
            $tabella = function_exists('ewx_fonti_griglia') ? (ewx_fonti_griglia()[$v['fonte'] ?? 'articoli'][1] ?? 'articles') : 'articles';
            $tutti = [];
            foreach (sito_contenuti_elenco('elenco') as $c) {
                if ($c['tipo'] !== 'post' || $c['rediretto'] || $c['seo']['robots'] !== 'index') continue;
                if ($tabella !== '' && $c['fonte'] !== $tabella) continue;
                if (!empty($v['solo_pillar']) && !$c['pillar']) continue;
                if ($cat !== '' && !in_array($cat, $c['categorie'], true)) continue;
                if ($tag !== '' && !in_array($tag, $c['tag'], true)) continue;
                if (!empty($v['escludi_corrente']) && $c['percorso'] === ($ctx['percorso'] ?? '/')) continue;
                $tutti[] = $c;
            }
            switch ($v['ordine'] ?? 'recenti') {
                case 'vecchi': usort($tutti, fn($a, $b) => strcmp($a['data'], $b['data'])); break;
                case 'titolo': usort($tutti, fn($a, $b) => strcoll(mb_strtolower($a['titolo']), mb_strtolower($b['titolo']))); break;
                case 'casuale': shuffle($tutti); if (function_exists('pp_scade')) pp_scade(time() + 3600); break;
                default: usort($tutti, fn($a, $b) => strcmp($b['data'], $a['data']));
            }
            return array_map('nucleo_schede_da_contenuto', array_slice($tutti, max(0, (int)($v['salta'] ?? 0)), max(1, min(60, (int)($v['quanti'] ?? 6)))));
        case 'vetrina_prodotti':
            if (!function_exists('vt_prodotti')) return [];
            $f = ['limite' => 200];
            $quali = (string)($v['quali'] ?? 'evidenza');
            if ($quali === 'evidenza') $f['evidenza'] = true;
            if ($quali === 'categoria' && ctype_digit((string)($v['categoria'] ?? ''))) $f['categoria'] = (int)$v['categoria'];
            if ($quali === 'ultimi') $f['ordina'] = 'nuovi';
            $tutti = vt_prodotti($f);
            if ($quali === 'offerta' && function_exists('vt_prezzo_pieno')) $tutti = array_values(array_filter($tutti, fn($p) => vt_prezzo_pieno($p) !== null));
            $out = [];
            foreach (array_slice($tutti, 0, max(1, min(24, (int)($v['quanti'] ?? 6)))) as $p) {
                $out[] = ['titolo' => (string)$p['nome'], 'link' => (function_exists('vt_base') ? vt_base() : '/') . $p['slug'] . '/', 'immagine' => (string)($p['foto'][0] ?? ''),
                    'riassunto' => nucleo_schede_breve((string)($p['breve'] ?? '') ?: (string)($p['descrizione'] ?? '')),
                    'prezzo' => function_exists('vt_prezzo') && function_exists('nucleo_dati_euro') ? nucleo_dati_euro((int)vt_prezzo($p)) : '', 'data' => '', 'categoria' => ''];
            }
            return $out;
        case 'eventi_iscrizione':
            if (!function_exists('evi_eventi')) return [];
            $out = [];
            foreach (evi_eventi(true, true) as $e) {
                $d = (new DateTimeImmutable('@' . (int)$e['inizio_ts']))->setTimezone(new DateTimeZone(date_default_timezone_get()));
                $out[] = ['titolo' => (string)$e['titolo'], 'link' => function_exists('evi_url_evento') ? evi_url_evento($e) : '', 'immagine' => (string)($e['foto'] ?? ''),
                    'riassunto' => nucleo_schede_breve((string)$e['descrizione']), 'data_evento' => (function_exists('sito_data_estesa') ? sito_data_estesa($d->format('Y-m-d')) : $d->format('d/m/Y')) . ', ' . $d->format('H:i'),
                    'data' => function_exists('sito_data_estesa') ? sito_data_estesa($d->format('Y-m-d')) : $d->format('d/m/Y'),
                    'luogo' => trim($e['luogo'] . ($e['indirizzo'] !== '' ? ', ' . $e['indirizzo'] : ''), ', '), 'prezzo' => (string)($e['prezzo'] ?? ''),
                    'posti' => function_exists('evi_posti_testo') ? (string)evi_posti_testo($e) : '', 'categoria' => ''];
            }
            $q = (int)($v['quanti'] ?? 0);
            return $q > 0 ? array_slice($out, 0, $q) : $out;
    }
    return null;
}

/**
 * Il widget elenco con il disegno della scheda: HTML, oppure null per lasciare il widget com'è (disegno che non c'è più, in bozza sul
 * sito, widget senza adattatore). Il CSS del disegno entra una volta sola nel CSS della pagina.
 */
function nucleo_schede_disegna(string $tipo, array $v, array &$css, bool $anteprima): ?array {
    $id = (int)($v['wn_scheda'] ?? 0);
    if ($id <= 0 || !function_exists('modelli_leggi')) return null;
    try { $m = modelli_leggi($id); } catch (Throwable $e) { return null; }
    if (!$m || ($m['tipo'] ?? '') !== 'scheda' || !empty($m['cestino'])) return null;
    if (!$anteprima && ($m['status'] ?? '') !== 'published') return null;
    $albero = modelli_albero($m, $anteprima);
    if (empty($albero['elementi'])) return null;
    // Una scheda dentro una scheda non si apre: niente widget elenco con un disegno, dentro il disegno.
    foreach ($albero['elementi'] as &$s) foreach ($s['figli'] as &$c) foreach ($c['figli'] as &$w) unset($w['impostazioni']['wn_scheda']);
    unset($s, $c, $w);
    $ctx = $GLOBALS['editor_ctx'] ?? [];
    $voci = nucleo_schede_voci($tipo, $v, $ctx);
    if ($voci === null) return null;
    $sel = (string)($ctx['sel'] ?? '');
    if (!$voci) return ['html' => $anteprima ? '<div class="ed-vuoto">Nessuna voce da mostrare con questi filtri: quando ci sono, ognuna esce con il disegno «' . h((string)$m['nome']) . '».</div>' : ''];
    $salva = [$GLOBALS['editor_percorso'] ?? null, $GLOBALS['editor_ctx'] ?? null, $GLOBALS['nucleo_campo'] ?? null];
    $html = ''; $cssScheda = '';
    try {
        foreach ($voci as $i => $voce) {
            $GLOBALS['nucleo_campo'] = $voce;
            [$h, $cs] = editor_disegna($albero, (string)($salva[0] ?? '/'), false);
            $html .= '<div class="wn-scheda">' . $h . '</div>';
            if ($i === 0) $cssScheda = $cs;
        }
    } finally {
        [$GLOBALS['editor_percorso'], $GLOBALS['editor_ctx'], $GLOBALS['nucleo_campo']] = $salva;
    }
    $col = max(1, min(6, (int)(is_array($v['colonne'] ?? null) ? ($v['colonne']['d'] ?? 3) : ($v['colonne'] ?? 3))));
    if ($cssScheda !== '') $css['raw'][] = $cssScheda;
    if ($sel !== '') $css['raw'][] = $sel . ' .wn-schede{display:grid;grid-template-columns:repeat(' . $col . ',minmax(0,1fr));gap:24px}'
        . '@media (max-width:1024px){' . $sel . ' .wn-schede{grid-template-columns:repeat(' . min(2, $col) . ',minmax(0,1fr))}}'
        . '@media (max-width:640px){' . $sel . ' .wn-schede{grid-template-columns:minmax(0,1fr)}}'
        . $sel . ' .wn-scheda{min-width:0}' . $sel . ' .wn-scheda .ed-sezione{padding-left:0;padding-right:0}';
    return ['html' => '<div class="wn-schede">' . $html . '</div>'];
}
