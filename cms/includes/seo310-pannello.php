<?php
/**
 * 3.1.0 seo (pannello): i contenuti esclusi da Google e i link interni rotti trovati dal giro quotidiano.
 * Manuale tecnico 3.1.0, docs-sviluppo/3.1.0/seo/tecnico.md.
 *
 *  - seo310_esclusi(): i contenuti con noindex, per tipo e con il motivo (regola del tipo, scheda, categoria, glossario).
 *    La scelta resta della persona: si avvisa ("è voluto?") e si offre il ritorno a "indicizza", mai lo si fa da soli.
 *  - seo310_link_giro(): il controllo dei link interni a pezzi dal giro quotidiano (includes/giro.php), solo dal database e
 *    dalla mappa del sito, mai richieste HTTP: niente peso sulle pagine visitate (il giro gira dopo la risposta o dal cron).
 *  - seo310_link_redirect() e seo310_link_sostituisci(): le correzioni con un clic (redirect 301 o link riscritto nel contenuto).
 *  - seo310_avvisi(): le righe della dashboard; seo310_motori_righe(): la riga di "I motori riescono a leggere il sito?".
 */

const SEO310_LINK_SECONDI = 12;   // tempo di un giro del controllo dei link (poi riprende dal punto in cui è arrivato)
const SEO310_LINK_MAX_VOCI = 500; // link rotti tenuti al massimo

// ------------------------------------------------------------
// Contenuti esclusi da Google
// ------------------------------------------------------------

/** Il nome di un tipo per gli elenchi. */
function seo310_esclusi_nome_tipo(array $c): string {
    $f = (string)($c['fonte'] ?? '');
    if ($f === 'articles') return 'Articoli';
    if ($f === 'pages') return 'Pagine';
    if ($f === 'glossario') return 'Termini del glossario';
    if (function_exists('seo_tipi_moduli')) foreach (seo_tipi_moduli() as $t) if (($t['tabella'] ?? '') === $f) return (string)($t['Tanti'] ?? $t['tanti'] ?? $f);
    return ucfirst($f);
}

/**
 * I contenuti che i motori non indicizzano (meta robots noindex), con il motivo e il modo di tornare a "indicizza".
 * ['voci' => [[tipo, titolo, percorso, motivo, azione => [cosa, chiave, id]]], 'per_tipo' => [tipo => n], 'totale',
 *  'impronta' (cambia quando cambia l'elenco), 'regole' (tag, archivi per data, pagine seguenti: solo informazione)].
 * Contati: articoli, pagine, tipi dei moduli, termini del glossario, categorie con articoli. Tag, archivi per data e pagine
 * seguenti sono esclusi di proposito di partenza e non entrano nel conto (si dicono a parte).
 */
function seo310_esclusi(): array {
    $cfg = seo_cfg()['robots'];
    $voci = [];
    foreach (function_exists('sito_contenuti_elenco') ? sito_contenuti_elenco('elenco') : [] as $c) {
        if (!empty($c['rediretto'])) continue;
        if (seo_robots_effettivo($c) !== 'noindex') continue;
        $fonte = (string)$c['fonte'];
        $blog = defined('SITO_PAGINA_BLOG') && $c['percorso'] === SITO_PAGINA_BLOG;
        $chiave = $blog ? '' : sito_robots_chiave(sito_tipo_seo($c));
        $regola = $chiave !== '' ? (string)($cfg[$chiave] ?? 'auto') : 'auto';
        $id = (int)($c['riga']['id'] ?? 0);
        if ($regola === 'noindex') { $motivo = 'la regola per tutti i ' . mb_strtolower(seo310_esclusi_nome_tipo($c)) . ' in SEO e AEO dice "non indicizzare"'; $azione = ['regola', $chiave, 0]; }
        elseif ($fonte === 'glossario') { $motivo = 'i termini del glossario sono esclusi di partenza'; $azione = ['regola', 'glossario', 0]; }
        elseif (in_array($fonte, ['articles', 'pages'], true) && (($c['riga']['robots'] ?? '') === 'noindex' || ($fonte === 'articles' && !empty($c['riga']['noindex']) && ($c['riga']['robots'] ?? '') !== 'index'))) { $motivo = 'scelto nella scheda del contenuto'; $azione = ['scheda', $fonte, $id]; }
        elseif ($fonte === 'articles') { $motivo = 'la sua categoria è esclusa da un modulo del sito'; $azione = ['', '', 0]; }
        else { $motivo = 'scelto nel contenuto'; $azione = ['', '', 0]; }
        $voci[] = ['tipo' => seo310_esclusi_nome_tipo($c), 'titolo' => (string)$c['titolo'], 'percorso' => (string)$c['percorso'], 'motivo' => $motivo, 'azione' => $azione, 'fonte' => $fonte, 'id' => $id];
    }
    if (function_exists('sito_categorie')) {
        foreach (sito_categorie() as $cat) {
            if ((int)$cat['count'] === 0) continue; // vuota: noindex voluto dalla 2.61.0
            if (seo_robots_tipo('categorie', (string)$cat['robots']) !== 'noindex') continue;
            if (($cfg['categorie'] ?? 'auto') === 'noindex') { $motivo = 'la regola per tutte le categorie in SEO e AEO dice "non indicizzare"'; $azione = ['regola', 'categorie', 0]; }
            elseif ($cat['robots'] === 'noindex' && !in_array($cat['slug'], function_exists('sito_categorie_noindex') ? sito_categorie_noindex() : [], true)) { $motivo = 'scelto in Articoli, Categorie'; $azione = ['categoria', '', (int)$cat['id']]; }
            else { $motivo = 'esclusa da un modulo del sito'; $azione = ['', '', 0]; }
            $voci[] = ['tipo' => 'Categorie', 'titolo' => (string)$cat['name'], 'percorso' => '/category/' . $cat['slug'] . '/', 'motivo' => $motivo, 'azione' => $azione, 'fonte' => 'categories', 'id' => (int)$cat['id']];
        }
    }
    $perTipo = [];
    foreach ($voci as $v) $perTipo[$v['tipo']] = ($perTipo[$v['tipo']] ?? 0) + 1;
    $percorsi = array_column($voci, 'percorso');
    sort($percorsi);
    $regole = [];
    foreach (['tag' => 'Tag', 'data' => 'Archivi per data', 'paginazione' => 'Pagine seguenti (pagina 2, 3...)'] as $k => $n) $regole[$k] = ['nome' => $n, 'valore' => (string)($cfg[$k] ?? 'auto')];
    return ['voci' => $voci, 'per_tipo' => $perTipo, 'totale' => count($voci), 'impronta' => md5(implode('|', $percorsi)), 'regole' => $regole];
}

/** "È voluto": la dashboard tace finché l'elenco degli esclusi non cambia. */
function seo310_esclusi_voluto(string $impronta): void {
    save_setting('seo310_esclusi_ok', $impronta);
}

function seo310_esclusi_da_avvisare(array $e): bool {
    return $e['totale'] > 0 && (string)get_setting('seo310_esclusi_ok', '') !== $e['impronta'];
}

/**
 * Torna a "indicizza". $cosa: 'regola' (la regola del tipo in SEO e AEO torna automatica, il glossario passa a "indicizza"),
 * 'scheda' (il contenuto torna "Normale": robots vuoto, e negli articoli anche la colonna vecchia noindex), 'categoria'
 * (la categoria torna automatica: indicizzata se ha articoli). Ritorna una frase per il messaggio.
 */
function seo310_esclusi_indicizza(string $cosa, string $chiave, int $id): string {
    if ($cosa === 'regola') {
        $permesse = array_keys(seo_predefiniti()['robots']);
        if (!in_array($chiave, $permesse, true)) throw new InvalidArgumentException('Regola sconosciuta.');
        seo_salva('robots', [$chiave => $chiave === 'glossario' ? 'index' : 'auto']);
        return 'La regola torna a indicizzare.';
    }
    if ($cosa === 'scheda') {
        if (!in_array($chiave, ['articles', 'pages'], true) || $id <= 0) throw new InvalidArgumentException('Contenuto sconosciuto.');
        db()->prepare('UPDATE ' . tbl($chiave) . " SET robots = '' WHERE id = ?")->execute([$id]);
        if ($chiave === 'articles') { try { db()->prepare('UPDATE ' . tbl('articles') . ' SET noindex = 0 WHERE id = ?')->execute([$id]); } catch (Throwable $e) {} }
        return 'Il contenuto torna a "Normale": i motori lo possono indicizzare.';
    }
    if ($cosa === 'categoria') {
        if ($id <= 0) throw new InvalidArgumentException('Categoria sconosciuta.');
        db()->prepare('UPDATE ' . tbl('categories') . " SET robots = '' WHERE id = ?")->execute([$id]);
        return 'La categoria torna automatica: con articoli si indicizza.';
    }
    throw new InvalidArgumentException('Azione sconosciuta.');
}

// ------------------------------------------------------------
// Link interni rotti (dal giro quotidiano)
// ------------------------------------------------------------

function seo310_link_stato(): array {
    $s = json_decode((string)get_setting('seo310_link_rotti', ''), true);
    return is_array($s) ? $s + ['voci' => [], 'quando' => 0, 'offset' => 0, 'parziale' => [], 'contenuti' => 0] : ['voci' => [], 'quando' => 0, 'offset' => 0, 'parziale' => [], 'contenuti' => 0];
}

function seo310_link_stato_salva(array $s): void {
    save_setting('seo310_link_rotti', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/** I link rotti dell'ultimo controllo finito. */
function seo310_link_rotti(): array {
    return (array)(seo310_link_stato()['voci'] ?? []);
}

/**
 * Un pezzo del controllo: riprende dal punto salvato e va avanti per SEO310_LINK_SECONDI (o $max contenuti); a fine elenco
 * l'esito diventa l'ultimo controllo finito. $nuovo fa ripartire dall'inizio (il giro completo del giorno, o "Controlla adesso").
 * Stessa regola di sl_analisi() (includes/seo-link-salute.php) per i soli link rotti: mappa del sito, redirect, bozze, file.
 * Ritorna una riga per il registro del giro.
 */
function seo310_link_giro(bool $nuovo, int $max = 0): string {
    if (!function_exists('sito_mappa') || !function_exists('sito_contenuti_elenco')) return 'controllo dei link non disponibile';
    require_once __DIR__ . '/seo-link-salute.php';
    $s = seo310_link_stato();
    if ($nuovo || (int)$s['offset'] <= 0) { $s['offset'] = 0; $s['parziale'] = []; $s['inizio'] = time(); }
    $mappa = sito_mappa();
    $redirect = [];
    foreach (function_exists('sito_redirect') ? sito_redirect() : [] as $r) if (($r['confronto'] ?? 'exact') === 'exact' && (int)$r['codice'] !== 410) $redirect[(string)$r['da']] = true;
    $bozze = [];
    foreach (['articles', 'pages'] as $t) {
        try { foreach (db()->query('SELECT slug, title FROM ' . tbl($t) . " WHERE cestino IS NULL AND status <> 'published'")->fetchAll() as $r) $bozze['/' . $r['slug'] . '/'] = (string)$r['title']; } catch (Throwable $e) {}
    }
    $contenuti = array_values(array_filter(sito_contenuti_elenco('elenco'), fn($c) => in_array($c['tipo'] ?? '', ['post', 'page'], true) && empty($c['rediretto'])));
    usort($contenuti, fn($a, $b) => strcmp($a['fonte'] . ':' . str_pad((string)(int)($a['riga']['id'] ?? 0), 10, '0', STR_PAD_LEFT), $b['fonte'] . ':' . str_pad((string)(int)($b['riga']['id'] ?? 0), 10, '0', STR_PAD_LEFT)));
    $fine = microtime(true) + SEO310_LINK_SECONDI;
    $i = (int)$s['offset'];
    $fatti = 0;
    $n = count($contenuti);
    while ($i < $n) {
        $c = $contenuti[$i];
        $dove = ['titolo' => (string)$c['titolo'], 'percorso' => (string)$c['percorso'], 'fonte' => (string)$c['fonte'], 'id' => (int)($c['riga']['id'] ?? 0), 'tipo' => (string)$c['tipo']];
        $visti = [];
        try { $html = sito_html_contenuto($c); } catch (Throwable $e) { $html = ''; }
        foreach (sl_link($html) as [$href, $testo]) {
            $p = sl_percorso($href);
            if ($p === '' || isset($visti[$p])) continue;
            $visti[$p] = true;
            $chiave = rtrim($p, '/') . '/';
            if (isset($redirect[$p]) || isset($redirect[$chiave]) || isset($mappa[$p]) || isset($mappa[$chiave])) continue;
            $speciale = false;
            foreach (SL_SPECIALI as $pre) if (str_starts_with($p, $pre)) { $speciale = true; break; }
            if ($speciale || preg_match('~^/\d{4}/~', $p) || $p === '/') continue;
            if (preg_match('~\.[a-z0-9]{2,5}$~i', $p) && function_exists('cms_radice') && is_file(cms_radice() . $p)) continue;
            if (count($s['parziale']) < SEO310_LINK_MAX_VOCI) $s['parziale'][] = $dove + ['link' => $p, 'testo' => mb_substr($testo, 0, 80), 'bozza' => $bozze[$chiave] ?? ''];
        }
        $i++;
        $fatti++;
        if (($max > 0 && $fatti >= $max) || microtime(true) > $fine) break;
    }
    if ($i >= $n) {
        $s['voci'] = $s['parziale'];
        $s['parziale'] = [];
        $s['offset'] = 0;
        $s['quando'] = time();
        $s['contenuti'] = $n;
        seo310_link_stato_salva($s);
        return 'link interni: ' . $n . ' contenuti letti, ' . count($s['voci']) . ' link rotti';
    }
    $s['offset'] = $i;
    seo310_link_stato_salva($s);
    return 'link interni: letti ' . $i . ' contenuti su ' . $n . ', il resto al prossimo giro';
}

/** Un indirizzo d'arrivo accettabile: del sito (/...) o https/http, senza spazi né virgolette. */
function seo310_link_arrivo_valido(string $a): bool {
    if ($a === '' || preg_match('/[\s"\'<>\\\\]/', $a)) return false;
    return ($a[0] === '/' && !str_starts_with($a, '//')) || (bool)preg_match('~^https?://[^/\s]+~i', $a);
}

/** Toglie dall'ultimo controllo le voci corrette (tutte con quel link, o solo quella del contenuto). */
function seo310_link_togli(string $link, string $fonte = '', int $id = 0): void {
    $s = seo310_link_stato();
    $s['voci'] = array_values(array_filter((array)$s['voci'], fn($v) => !(rtrim((string)$v['link'], '/') === rtrim($link, '/') && ($fonte === '' || ($v['fonte'] === $fonte && (int)$v['id'] === $id)))));
    seo310_link_stato_salva($s);
}

/** Correzione 1: un redirect 301 dall'indirizzo rotto alla pagina scelta. */
function seo310_link_redirect(string $da, string $a): string {
    $da = trim($da);
    $a = trim($a);
    if ($da === '' || $da[0] !== '/' || str_starts_with($da, '//') || $da === '/' || preg_match('/[\s"\'<>\\\\]/', $da)) throw new InvalidArgumentException('Indirizzo rotto non valido.');
    if (!seo310_link_arrivo_valido($a)) throw new InvalidArgumentException('Scegli la pagina d\'arrivo dal sito o scrivi un indirizzo che comincia con / o https://.');
    if (rtrim($da, '/') === rtrim(preg_replace('~^https?://[^/]+~i', '', $a), '/')) throw new InvalidArgumentException('L\'arrivo è uguale all\'indirizzo rotto.');
    sito_salva_redirect($da, $a, 301, 'exact', 'pannello');
    seo310_link_togli($da);
    return 'Redirect 301 salvato: chi apre ' . $da . ' arriva a ' . $a . '.';
}

/** Correzione 2: il link riscritto nel testo e nel disegno dell'editor di un contenuto. */
function seo310_link_sostituisci(string $fonte, int $id, string $da, string $a): string {
    if (!in_array($fonte, ['articles', 'pages'], true) || $id <= 0) throw new InvalidArgumentException('Contenuto sconosciuto.');
    $da = trim($da);
    $a = trim($a);
    if ($da === '' || $da[0] !== '/' || str_starts_with($da, '//') || $da === '/') throw new InvalidArgumentException('Indirizzo rotto non valido.');
    if (!seo310_link_arrivo_valido($a)) throw new InvalidArgumentException('Scegli la pagina d\'arrivo dal sito o scrivi un indirizzo che comincia con / o https://.');
    require_once __DIR__ . '/seo-link-salute.php';
    $colonne = array_values(array_intersect(['content', 'html', 'struttura', 'struttura_bozza'], db()->query('SHOW COLUMNS FROM ' . tbl($fonte))->fetchAll(PDO::FETCH_COLUMN)));
    $st = db()->prepare('SELECT ' . implode(', ', array_map(fn($c) => "`$c`", $colonne)) . ' FROM ' . tbl($fonte) . ' WHERE id = ?');
    $st->execute([$id]);
    $riga = $st->fetch();
    if (!$riga) throw new InvalidArgumentException('Contenuto sconosciuto.');
    $nuovi = [];
    foreach ($colonne as $col) {
        $v = (string)($riga[$col] ?? '');
        if ($v === '') continue;
        $nv = str_starts_with($col, 'struttura') ? sl_sostituisci_json($v, $da, $a) : sl_sostituisci_html($v, $da, $a);
        if ($nv !== $v) $nuovi[$col] = $nv;
    }
    if (!$nuovi) return 'Nel contenuto il link non c\'è più: niente da cambiare.';
    $set = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($nuovi)));
    db()->prepare('UPDATE ' . tbl($fonte) . " SET $set WHERE id = ?")->execute([...array_values($nuovi), $id]);
    seo310_link_togli($da, $fonte, $id);
    return 'Link riscritto nel contenuto: ora porta a ' . $a . '.';
}

// ------------------------------------------------------------
// Dashboard e "I motori riescono a leggere il sito?"
// ------------------------------------------------------------

/** Le righe della dashboard: [[testo, link]]. Leggono solo ciò che è già salvato o calcolato in memoria (niente HTTP). */
function seo310_avvisi(): array {
    $out = [];
    try {
        $e = seo310_esclusi();
        if (seo310_esclusi_da_avvisare($e)) {
            $parti = [];
            foreach ($e['per_tipo'] as $t => $n) $parti[] = mb_strtolower($t) . ' ' . $n;
            $out[] = [$e['totale'] . ' ' . ($e['totale'] === 1 ? 'contenuto è escluso' : 'contenuti sono esclusi') . ' da Google (' . implode(', ', $parti) . '): è voluto?', 'seo-esclusi.php'];
        }
    } catch (Throwable $x) { error_log('3.1.0 seo, esclusi: ' . $x->getMessage()); }
    $rotti = seo310_link_rotti();
    if ($rotti) {
        $n = count($rotti);
        $out[] = ['Il controllo del giro quotidiano ha trovato ' . $n . ($n === 1 ? ' link interno rotto' : ' link interni rotti') . ' (per esempio in «' . mb_substr((string)$rotti[0]['titolo'], 0, 60) . '»): correggili con un clic.', 'seo-link.php#rotti'];
    }
    return $out;
}

/** Le righe per seo_motori_controlla(): $aggiungi(cosa, robot, esito, testo, consiglio). */
function seo310_motori_righe(callable $aggiungi): void {
    try {
        $e = seo310_esclusi();
        if ($e['totale'] === 0) { $aggiungi('Contenuti esclusi', 'Tutti', 'ok', 'Nessun contenuto con "non indicizzare" (tag, archivi per data e pagine seguenti a parte).'); return; }
        $parti = [];
        foreach ($e['per_tipo'] as $t => $n) $parti[] = mb_strtolower($t) . ' ' . $n;
        $aggiungi('Contenuti esclusi', 'Tutti', 'att', $e['totale'] . ' ' . ($e['totale'] === 1 ? 'contenuto chiede' : 'contenuti chiedono') . ' ai motori di non indicizzarli (' . implode(', ', $parti) . ').',
            'Se non è voluto, apri SEO e AEO, Contenuti esclusi da Google: ogni riga ha il pulsante per tornare a indicizzare.');
    } catch (Throwable $x) { error_log('3.1.0 seo, motori: ' . $x->getMessage()); }
}
