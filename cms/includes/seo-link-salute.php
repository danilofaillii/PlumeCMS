<?php
/**
 * 2.65.0 (proposta 14 del piano SEO, versione D): la salute dei link. Manuale tecnico 66.7.
 *
 *  - link interni rotti (nessuna pagina risponde) o verso una bozza;
 *  - link che passano da un redirect, con "Correggi tutti" che scrive l'indirizzo d'arrivo nel testo e nei disegni dell'editor;
 *  - pagine orfane (nessun link dalle altre pagine e fuori dai menu) e link in entrata di ogni pagina;
 *  - testi dei link che non dicono niente ("clicca qui", "leggi di più");
 *  - link esterni controllati a richiesta (al massimo SL_ESTERNI_MAX per volta, mai verso indirizzi interni), con il motivo
 *    "link esterni rotti" fra i contenuti da aggiornare.
 * Si legge solo l'HTML disegnato dei contenuti pubblicati (sito_contenuti_elenco), come le AI collegate (2.33.0).
 */

const SL_ANCORE_VUOTE = ['clicca qui', 'clicca', 'qui', 'qua', 'leggi', 'leggi qui', 'leggi di più', 'leggi di piu', 'scopri di più', 'scopri di piu', 'scopri',
    'continua', 'continua a leggere', 'vai', 'link', 'questo link', 'questo', 'più info', 'piu info', 'info', 'click here', 'here', 'read more', 'altro', 'di più'];
const SL_ESTERNI_MAX = 60;
const SL_SPECIALI = ['/feed', '/sitemap', '/robots.txt', '/llms', '/newsletter', '/scarica/', '/modulo/', '/fai-il-test/', '/recensione/', '/negozio', '/eventi',
    '/area-riservata', '/corsi', '/prenota', '/uploads/', '/assets/', '/temi/', '/sito/', '/api/', '/admin/', '/grazie/', '/category/', '/tag/', '/crm', '/preventivo/', '/autore/', '/page/', '/?'];

/** Il percorso interno di un href ('' se è esterno, un'ancora, mailto...). */
function sl_percorso(string $href): string {
    $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($href === '' || $href[0] === '#' || preg_match('~^(mailto|tel|javascript|data|sms|whatsapp):~i', $href)) return '';
    $sitoHost = strtolower((string)parse_url(SITO_URL, PHP_URL_HOST));
    if (preg_match('~^https?://~i', $href)) { if (strtolower((string)parse_url($href, PHP_URL_HOST)) !== $sitoHost) return ''; $p = (string)parse_url($href, PHP_URL_PATH); }
    elseif ($href[0] === '/' && !str_starts_with($href, '//')) $p = (string)parse_url($href, PHP_URL_PATH);
    else return '';
    $base = function_exists('cms_sito_base') ? cms_sito_base() : '';
    if ($base !== '' && ($p === $base || str_starts_with($p, $base . '/'))) $p = substr($p, strlen($base)) ?: '/';
    return rawurldecode($p ?: '/');
}

/** I link di un HTML: [[href, testo]]. */
function sl_link(string $html): array {
    if (!preg_match_all('~<a\b([^>]*)>([\s\S]*?)</a>~i', $html, $m, PREG_SET_ORDER)) return [];
    $out = [];
    foreach ($m as $x) {
        if (!preg_match('~\bhref\s*=\s*(["\'])(.*?)\1~is', $x[1], $h)) continue;
        $testo = trim((string)preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($x[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if ($testo === '' && preg_match('~aria-label\s*=\s*(["\'])(.*?)\1~is', $x[1], $al)) $testo = trim($al[2]);
        $out[] = [$h[2], $testo];
    }
    return $out;
}

/**
 * L'analisi di tutto il sito. Ritorna ['contenuti', 'rotti', 'redirect', 'orfane', 'entrata' => percorso => n, 'ancore', 'esterni'
 * => url => [pagine]]. Ogni problema porta la pagina dove sta (titolo, percorso, fonte, id).
 */
function sl_analisi(): array {
    $mappa = function_exists('sito_mappa') ? sito_mappa() : [];
    $redirect = [];
    foreach (function_exists('sito_redirect') ? sito_redirect() : [] as $r) if (($r['confronto'] ?? 'exact') === 'exact' && (int)$r['codice'] !== 410) $redirect[(string)$r['da']] = (string)$r['a'];
    $bozze = [];
    foreach (['articles', 'pages'] as $t) {
        try { foreach (db()->query('SELECT slug, title, status FROM ' . tbl($t) . " WHERE cestino IS NULL AND status <> 'published'")->fetchAll() as $r) $bozze['/' . $r['slug'] . '/'] = (string)$r['title']; } catch (Throwable $e) {}
    }
    $nelMenu = [];
    if (function_exists('menu_tutti')) {
        $giro = function (array $voci) use (&$giro, &$nelMenu) { foreach ($voci as $x) { $p = sl_percorso((string)($x['url'] ?? '')); if ($p !== '') $nelMenu[rtrim($p, '/') . '/'] = true; $giro($x['figli'] ?? []); } };
        try { foreach (menu_tutti() as $mn) $giro(menu_voci_risolte($mn)); } catch (Throwable $e) {}
    }
    $out = ['contenuti' => 0, 'rotti' => [], 'redirect' => [], 'orfane' => [], 'entrata' => [], 'ancore' => [], 'esterni' => []];
    $contenuti = array_values(array_filter(sito_contenuti_elenco('elenco'), fn($c) => in_array($c['tipo'] ?? '', ['post', 'page'], true) && empty($c['rediretto'])));
    foreach ($contenuti as $c) $out['entrata'][$c['percorso']] = 0;
    foreach ($contenuti as $c) {
        $out['contenuti']++;
        $dove = ['titolo' => (string)$c['titolo'], 'percorso' => (string)$c['percorso'], 'fonte' => (string)$c['fonte'], 'id' => (int)($c['riga']['id'] ?? 0), 'tipo' => (string)$c['tipo']];
        $html = sito_html_contenuto($c);
        $visti = [];
        foreach (sl_link($html) as [$href, $testo]) {
            $t = mb_strtolower(trim($testo, " \t.:!?»«\"'"));
            if ($t !== '' && in_array($t, SL_ANCORE_VUOTE, true)) $out['ancore'][] = $dove + ['testo' => $testo, 'href' => $href];
            $p = sl_percorso($href);
            if ($p === '') {
                if (preg_match('~^https?://~i', trim($href))) { $u = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8')); $out['esterni'][$u][$c['percorso']] = $dove; }
                continue;
            }
            if (isset($visti[$p])) continue;
            $visti[$p] = true;
            $chiave = rtrim($p, '/') . '/';
            if (isset($redirect[$p]) || isset($redirect[$chiave])) { $out['redirect'][] = $dove + ['da' => $p, 'a' => $redirect[$p] ?? $redirect[$chiave]]; continue; }
            if (isset($mappa[$p]) || isset($mappa[$chiave])) {
                $dest = isset($mappa[$p]) ? $p : $chiave;
                if ($dest !== $c['percorso'] && isset($out['entrata'][$dest])) $out['entrata'][$dest]++;
                continue;
            }
            $speciale = false;
            foreach (SL_SPECIALI as $pre) if (str_starts_with($p, $pre)) { $speciale = true; break; }
            if ($speciale || preg_match('~^/\d{4}/~', $p) || $p === '/') continue;
            if (preg_match('~\.[a-z0-9]{2,5}$~i', $p) && function_exists('cms_radice') && is_file(cms_radice() . $p)) continue;
            $out['rotti'][] = $dove + ['link' => $p, 'bozza' => $bozze[$chiave] ?? ''];
        }
    }
    foreach ($contenuti as $c) {
        if ($c['percorso'] === '/' || isset($nelMenu[$c['percorso']]) || ($out['entrata'][$c['percorso']] ?? 0) > 0) continue;
        $out['orfane'][] = ['titolo' => (string)$c['titolo'], 'percorso' => (string)$c['percorso'], 'fonte' => (string)$c['fonte'], 'id' => (int)($c['riga']['id'] ?? 0), 'tipo' => (string)$c['tipo']];
    }
    arsort($out['entrata']);
    return $out;
}

/** Sostituisce l'indirizzo $da con $a nei link di un HTML (anche assoluto, con o senza barra finale). */
function sl_sostituisci_html(string $html, string $da, string $a): string {
    $pDa = preg_quote(rtrim($da, '/'), '~');
    $pSito = preg_quote(SITO_URL, '~');
    return (string)preg_replace_callback('~(href\s*=\s*\\\\?["\'])(?:' . $pSito . ')?' . $pDa . '/?((?:[#?][^"\'\\\\]*)?\\\\?["\'])~i', fn($m) => $m[1] . $a . $m[2], $html);
}

/** Sostituisce l'indirizzo in un disegno dell'editor (JSON): i valori uguali all'indirizzo e i link dentro i testi. */
function sl_sostituisci_json(string $json, string $da, string $a): string {
    if ($json === '') return $json;
    $nuovo = $json;
    foreach (array_unique([$da, rtrim($da, '/'), SITO_URL . $da]) as $v) {
        if ($v === '' || $v === '/') continue;
        $nuovo = str_replace('"' . $v . '"', '"' . str_replace('"', '\\"', $a) . '"', $nuovo);
    }
    return sl_sostituisci_html($nuovo, $da, $a);
}

/**
 * "Correggi tutti": per ogni link che passa da un redirect, scrive l'indirizzo d'arrivo nel testo (articles.content, html;
 * pages.html, content) e nei disegni dell'editor (struttura, struttura_bozza). Ritorna quanti contenuti ha cambiato.
 * Solo indirizzi d'arrivo del sito o https: un redirect verso javascript: o simili si salta.
 */
function sl_correggi_redirect(): int {
    $an = sl_analisi();
    $perContenuto = [];
    foreach ($an['redirect'] as $r) {
        $a = (string)$r['a'];
        if (!($a !== '' && ($a[0] === '/' && !str_starts_with($a, '//') || preg_match('~^https?://~i', $a))) || preg_match('/[\s"\'<>\\\\]/', $a)) continue;
        $perContenuto[$r['fonte'] . ':' . $r['id']][] = [$r['da'], $a];
    }
    $cambiati = 0;
    foreach ($perContenuto as $k => $coppie) {
        [$fonte, $id] = explode(':', $k);
        if (!in_array($fonte, ['articles', 'pages'], true)) continue;
        $colonne = array_values(array_intersect(['content', 'html', 'struttura', 'struttura_bozza'], db()->query('SHOW COLUMNS FROM ' . tbl($fonte))->fetchAll(PDO::FETCH_COLUMN)));
        $st = db()->prepare('SELECT ' . implode(', ', array_map(fn($c) => "`$c`", $colonne)) . ' FROM ' . tbl($fonte) . ' WHERE id = ?');
        $st->execute([(int)$id]);
        $riga = $st->fetch();
        if (!$riga) continue;
        $nuovi = [];
        foreach ($colonne as $col) {
            $v = (string)($riga[$col] ?? '');
            if ($v === '') continue;
            $n = $v;
            foreach ($coppie as [$da, $a]) $n = str_starts_with($col, 'struttura') ? sl_sostituisci_json($n, $da, $a) : sl_sostituisci_html($n, $da, $a);
            if ($n !== $v) $nuovi[$col] = $n;
        }
        if (!$nuovi) continue;
        $set = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($nuovi)));
        db()->prepare('UPDATE ' . tbl($fonte) . " SET $set WHERE id = ?")->execute([...array_values($nuovi), (int)$id]);
        $cambiati++;
    }
    return $cambiati;
}

// ------------------------------------------------------------
// Link esterni (a richiesta)
// ------------------------------------------------------------

/**
 * Controlla i link esterni del sito: al massimo SL_ESTERNI_MAX, prima quelli mai controllati o più vecchi. Solo http e https,
 * mai verso indirizzi interni (lo stesso controllo dei webhook), niente redirect seguiti (un 301 o 302 vale come "risponde").
 * Salva l'esito nell'impostazione seo_link_esterni: url => [codice, errore, quando, pagine].
 */
function sl_esterni_controlla(): array {
    if (function_exists('cms_demo') && cms_demo()) return sl_esterni_ultimo(); // 3.16.0: nella demo niente chiamate verso siti esterni
    $an = sl_analisi();
    $prima = sl_esterni_ultimo();
    $voci = $prima['voci'] ?? [];
    foreach ($voci as $u => $v) if (!isset($an['esterni'][$u])) unset($voci[$u]); // link tolti dal sito
    $da = array_keys($an['esterni']);
    usort($da, fn($a, $b) => (int)($voci[$a]['quando'] ?? 0) <=> (int)($voci[$b]['quando'] ?? 0));
    $da = array_slice($da, 0, SL_ESTERNI_MAX);
    require_once __DIR__ . '/sicurezza-html.php';
    $prova = defined('CMS_LINK_PROVA') && CMS_LINK_PROVA;
    $mh = function_exists('curl_multi_init') ? curl_multi_init() : null;
    $h = [];
    foreach ($da as $u) {
        $pagine = array_values($an['esterni'][$u]);
        $p = parse_url($u);
        $host = strtolower((string)($p['host'] ?? ''));
        $sch = strtolower((string)($p['scheme'] ?? ''));
        $porta = (int)($p['port'] ?? ($sch === 'https' ? 443 : 80));
        $base = ['codice' => 0, 'errore' => '', 'quando' => time(), 'pagine' => array_slice($pagine, 0, 10)];
        if (!$mh) { $voci[$u] = array_merge($base, ['errore' => 'Manca l\'estensione PHP curl.']); continue; }
        if (!in_array($sch, ['http', 'https'], true) || $host === '' || !empty($p['user']) || strlen($u) > 1000) { $voci[$u] = array_merge($base, ['errore' => 'Indirizzo non valido.']); continue; }
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (@gethostbynamel($host) ?: []);
        if (!$ips) { $voci[$u] = array_merge($base, ['errore' => 'Il nome non esiste più (dominio scaduto o scritto male).']); continue; }
        $interno = false;
        foreach ($ips as $ip) if (sicurezza_ip_privato($ip)) $interno = true;
        if ($interno && !$prova) { $voci[$u] = array_merge($base, ['errore' => 'Porta a un indirizzo interno: non controllato.']); continue; }
        $ch = curl_init($u);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_NOBODY => false, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_RANGE => '0-2047', CURLOPT_MAXFILESIZE => 2000000, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; ' . CMS_NOME . ' controllo dei link)', CURLOPT_RESOLVE => [$host . ':' . $porta . ':' . $ips[0]]]);
        curl_multi_add_handle($mh, $ch);
        $h[$u] = [$ch, $base];
    }
    if ($mh && $h) {
        $fine = microtime(true) + 25;
        do { $st = curl_multi_exec($mh, $attivi); if ($attivi) curl_multi_select($mh, 0.5); } while ($attivi && $st === CURLM_OK && microtime(true) < $fine);
        foreach ($h as $u => [$ch, $base]) {
            $codice = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $err = curl_error($ch);
            $voci[$u] = ['codice' => $codice] + $base + ['errore' => $codice === 0 ? ($err !== '' && function_exists('seo_errore_rete') ? seo_errore_rete($err) : 'Nessuna risposta in tempo.') : ''];
            $voci[$u]['errore'] = $codice === 0 ? ($err !== '' && function_exists('seo_errore_rete') ? seo_errore_rete($err) : 'Nessuna risposta in tempo.') : '';
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
    }
    if ($mh) curl_multi_close($mh);
    $esito = ['quando' => time(), 'voci' => $voci, 'totale' => count($an['esterni']), 'controllati' => count($da)];
    save_setting('seo_link_esterni', json_encode($esito, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return $esito;
}

function sl_esterni_ultimo(): array {
    $v = json_decode((string)get_setting('seo_link_esterni', ''), true);
    return is_array($v) ? $v : [];
}

/** Un esito è un link rotto? 0 (non risponde), 404, 410 e gli errori del server; 401, 403 e 429 no (il sito c'è, chiede altro). */
function sl_esterno_rotto(array $v): bool {
    $c = (int)($v['codice'] ?? 0);
    if (($v['errore'] ?? '') === 'Porta a un indirizzo interno: non controllato.') return false;
    return $c === 0 || $c === 404 || $c === 410 || $c >= 500;
}

/** Percorso => numero di link esterni rotti trovati dall'ultimo controllo (per "Da aggiornare"). */
function sl_esterni_rotti_per_pagina(): array {
    $out = [];
    foreach ((sl_esterni_ultimo()['voci'] ?? []) as $v) {
        if (!sl_esterno_rotto($v)) continue;
        foreach ((array)($v['pagine'] ?? []) as $p) if (isset($p['percorso'])) $out[(string)$p['percorso']] = ($out[(string)$p['percorso']] ?? 0) + 1;
    }
    return $out;
}
