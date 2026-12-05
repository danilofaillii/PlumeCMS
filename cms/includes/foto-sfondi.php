<?php
/**
 * 2.72.0: le foto di sfondo nella misura giusta (Sfondo delle sezioni, delle colonne e dei widget dell'editor; copertina
 * dell'Invito all'azione e del Video). Prendono le misure WebP che le <img> hanno dalla 2.61.0 (includes/foto-misure.php).
 * Lo chiama sito_html() (sito/index.php) dopo foto_prima_nel_html() e prima dei fogli leggeri. Manuale tecnico, capitolo 73.
 *
 * Perché le media query e non solo image-set(): image-set() sceglie per densità (1x, 2x) e non per larghezza, quindi da solo
 * darebbe al telefono la stessa foto del computer. Per ogni misura N (dalla più grande alla più piccola) una regola
 * "@media (max-width: Npx)" con la misura N per gli schermi 1x e, in image-set(), la prima misura almeno doppia per i 2x
 * (l'originale se non c'è); prima la riga con url() da sola, così un browser che non conosce image-set() tiene quella. Oltre la
 * misura più grande resta l'originale. Mai una misura più stretta dello schermo: con background-size cover o contain la foto
 * copre lo stesso spazio nello stesso modo (stessa inquadratura, posizione, velo), solo con meno pixel inutili.
 *
 * Si tocca solo uno sfondo:
 *  - di una regola dei <style> della pagina (fuori dalle @media) con un solo url() di uploads/ che ha le misure, con
 *    background-size cover o contain (scritto nella regola o nella forma breve "center/cover"), e senza un'altra regola con lo
 *    stesso selettore che cambia lo sfondo (un'impostazione per il telefono o il tablet resta sua);
 *  - scritto nell'attributo style di .ew-cta-sfondo o .ed-video (cover nei fogli): le regole vanno in un <style data-pl-sfondi>
 *    con !important (vince sull'attributo style) per l'elemento segnato con data-pl-sf.
 * Se la prima sezione della pagina ha uno di questi sfondi (o uno dentro di lei) e la testa non precarica già una foto, un
 * <link rel="preload"> per ogni fascia di larghezze, con il suo media: le fasce non si sovrappongono, il browser ne chiede uno
 * solo ed è lo stesso file della regola. Mai due precaricamenti in concorrenza.
 * Senza WebP nel browser, con Foto più leggere spento o senza misure: la pagina esce com'era, al byte.
 */

function foto_sfondi_nel_html(string $html, bool $webp): string {
    if (!$webp || !function_exists('foto_impostazioni') || !foto_impostazioni()['attivo'] || stripos($html, 'url(') === false) return $html;
    if (!function_exists('foto_misure_leggi')) return $html;
    $url = cms_uploads_url();
    if (!str_contains($html, $url . '/')) return $html;
    if (!function_exists('sito_css_blocchi')) { if (!is_file(__DIR__ . '/sito-css.php')) return $html; require_once __DIR__ . '/sito-css.php'; }
    try {
        return foto_sfondi_applica($html, $url);
    } catch (Throwable $e) {
        error_log('foto di sfondo: ' . $e->getMessage());
        return $html;
    }
}

/** La foto di un url() di uploads/ con le misure (anche se è già la sua compagna .webp): [misure, originale, in uso] o null. */
function foto_sfondi_foto(string $u, string $url): ?array {
    $re = '~^(?:https?://[A-Za-z0-9.:-]+)?' . preg_quote($url, '~') . '(/[A-Za-z0-9_./%-]+\.(?:jpe?g|png|webp))$~i';
    if (!preg_match($re, $u, $p)) return null;
    $rel = rawurldecode($p[1]);
    if (str_contains($rel, '..')) return null;
    $orig = $u; $relO = $rel;
    if (preg_match('~\.(?:jpe?g|png)\.webp$~i', $rel)) { $relO = substr($rel, 0, -5); $orig = substr($u, 0, -5); }
    $mis = foto_misure_leggi(cms_uploads_dir() . $relO);
    if (!$mis || !$mis['webp']) return null;
    return ['mis' => $mis, 'orig' => $orig, 'usa' => $u];
}

/** Le fasce: per ogni misura N più piccola dell'originale (crescente) [N, foto per 1x, foto per 2x]. */
function foto_sfondi_fasce(array $f): array {
    // 3.1.0: le misure piccole (64, 128, 256) sono per le <img> piccole, non per gli sfondi: le fasce restano quelle di prima.
    $l = array_values(array_filter($f['mis']['webp'], fn($n) => $n >= 480)); sort($l);
    $out = [];
    foreach ($l as $n) {
        if ($n >= $f['mis']['w']) continue;
        $due = $f['usa'];
        foreach ($l as $k) if ($k >= 2 * $n && $k < $f['mis']['w']) { $due = $f['orig'] . ".{$k}w.webp"; break; }
        $out[] = [$n, $f['orig'] . ".{$n}w.webp", $due];
    }
    return $out;
}

/** Un indirizzo dentro url('...'), con gli stessi caratteri tolti dell'editor. */
function foto_sfondi_url(string $u): string {
    return "url('" . str_replace(["'", '"', ')', '(', ' ', '\\'], ['', '', '', '', '%20', ''], $u) . "')";
}

/** Le dichiarazioni dello sfondo per una fascia: url() da sola, poi -webkit-image-set() e image-set() con 1x e 2x. */
function foto_sfondi_dichiarazioni(string $strati, string $vecchio, array $fascia, string $imp): string {
    $uno = str_replace($vecchio, foto_sfondi_url($fascia[1]), $strati);
    if ($fascia[1] === $fascia[2]) return "background-image:$uno$imp";
    $set = foto_sfondi_url($fascia[1]) . ' 1x,' . foto_sfondi_url($fascia[2]) . ' 2x';
    return "background-image:$uno$imp;background-image:" . str_replace($vecchio, "-webkit-image-set($set)", $strati) . "$imp;background-image:" . str_replace($vecchio, "image-set($set)", $strati) . $imp;
}

/** Le regole @media di uno sfondo, dalla misura più grande alla più piccola: vince l'ultima che vale. */
function foto_sfondi_regole(string $sel, string $strati, string $vecchio, array $fasce, string $imp = ''): string {
    $out = '';
    foreach (array_reverse($fasce) as $fa) $out .= '@media (max-width:' . $fa[0] . 'px){' . $sel . '{' . foto_sfondi_dichiarazioni($strati, $vecchio, $fa, $imp) . '}}';
    return $out;
}

/** I preload di uno sfondo, uno per fascia con il suo media (le fasce non si sovrappongono: il browser ne chiede uno). */
function foto_sfondi_preload(array $f, array $fasce): string {
    $out = ''; $prima = 0;
    $e = fn(string $s) => htmlspecialchars($s, ENT_QUOTES);
    foreach ($fasce as [$n, $uno, $due]) {
        $media = ($prima ? '(min-width: ' . $prima . '.02px) and ' : '') . '(max-width: ' . $n . 'px)';
        $set = $uno === $due ? $e($uno) . ' 1x' : $e($uno) . ' 1x, ' . $e($due) . ' 2x';
        $out .= '<link rel="preload" as="image" href="' . $e($uno) . '" imagesrcset="' . $set . '" media="' . $media . '" fetchpriority="high">' . "\n";
        $prima = $n;
    }
    $out .= '<link rel="preload" as="image" href="' . $e($f['usa']) . '"' . ($prima ? ' media="(min-width: ' . $prima . '.02px)"' : '') . ' fetchpriority="high">' . "\n";
    return $out;
}

/** Gli strati di immagine di una forma breve "background:" (sfumature e url(); "none" per uno strato senza immagine). */
function foto_sfondi_strati_breve(string $v): string {
    $strati = [];
    foreach (sito_css_dividi_virgole($v) as $s) {
        $strati[] = preg_match('~((?:repeating-)?(?:linear|radial|conic)-gradient\((?:[^()]|\([^()]*\))*\)|url\([^)]*\))~i', $s, $m) ? $m[1] : 'none';
    }
    return implode(',', $strati);
}

/** Le regole di primo livello (fuori dalle @media) e quante regole, in tutta la pagina, cambiano lo sfondo di ogni selettore. */
function foto_sfondi_regole_sfondo(string $css, array &$contati, bool $primo = true): array {
    $out = [];
    foreach (sito_css_blocchi(sito_css_senza_commenti($css)) as [$prima, $dentro]) {
        $p = trim($prima);
        if ($p === '' || $dentro === null) continue;
        if ($p[0] === '@') { if (preg_match('~^@(?:media|supports|container|layer)\b~i', $p)) foto_sfondi_regole_sfondo($dentro, $contati, false); continue; }
        if (!preg_match('~(?:^|;)\s*background(?:-image)?\s*:~i', $dentro)) continue;
        $contati[$p] = ($contati[$p] ?? 0) + 1;
        if ($primo) $out[] = [$p, $dentro];
    }
    return $out;
}

function foto_sfondi_applica(string $html, string $url): string {
    $piani = [];     // selettore => [foto, fasce] (regole dei <style>)
    $contati = [];   // selettore => quante regole cambiano lo sfondo (in tutta la pagina)
    $aggiunte = [];  // indice del <style> => CSS da mettere in fondo
    preg_match_all('~(<style\b[^>]*>)(.*?)(</style>)~is', $html, $st, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
    $primi = [];
    foreach ($st as $i => $m) {
        if (str_contains($m[1][0], 'data-pl-')) continue;
        foreach (foto_sfondi_regole_sfondo($m[2][0], $contati) as $r) $primi[] = [$i, $r[0], $r[1]];
    }
    foreach ($primi as [$i, $sel, $dentro]) {
        if (($contati[$sel] ?? 0) !== 1) continue;
        $decl = [];
        foreach (explode(';', $dentro) as $d) if (preg_match('~^\s*([a-z-]+)\s*:\s*(.*?)\s*$~is', $d, $x)) $decl[strtolower($x[1])] = $x[2];
        if (isset($decl['background-image'])) { $strati = $decl['background-image']; $size = ''; }
        elseif (isset($decl['background'])) { $strati = foto_sfondi_strati_breve($decl['background']); $size = preg_match('~/\s*(cover|contain)\b~i', $decl['background'], $y) ? $y[1] : ''; }
        else continue;
        if (isset($decl['background-size'])) $size = $decl['background-size'];
        if (!preg_match('~^(cover|contain)$~i', trim($size))) continue;
        if (stripos($dentro, '!important') !== false || preg_match_all('~url\(~i', $strati) !== 1) continue;
        if (!preg_match('~url\(\s*([\'"]?)([^\'")]+)\1\s*\)~i', $strati, $u)) continue;
        $f = foto_sfondi_foto(trim($u[2]), $url);
        if (!$f || !($fasce = foto_sfondi_fasce($f))) continue;
        $aggiunte[$i] = ($aggiunte[$i] ?? '') . foto_sfondi_regole($sel, $strati, $u[0], $fasce);
        $piani[$sel] = [$f, $fasce];
    }
    // Gli sfondi nell'attributo style dell'Invito all'azione e del Video (cover in widget.css e in sito.css).
    $n = 0; $inline = ''; $segnati = [];
    $html = (string)preg_replace_callback('~<(div|a|span)\b([^>]*\bclass="(?:[^"]*\s)?(?:ew-cta-sfondo|ed-video)(?:\s[^"]*)?"[^>]*)>~i', function ($m) use (&$n, &$inline, &$segnati, $url) {
        if (str_contains($m[2], 'data-pl-sf')) return $m[0];
        if (!preg_match('~\sstyle="background-image:url\((?:&#0?39;|\')([^"&\'()]+)(?:&#0?39;|\')\)"~', $m[2], $s)) return $m[0];
        $f = foto_sfondi_foto(html_entity_decode($s[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), $url);
        if (!$f || !($fasce = foto_sfondi_fasce($f))) return $m[0];
        $k = ++$n;
        $q = foto_sfondi_url($f['usa']);
        $inline .= foto_sfondi_regole('[data-pl-sf="' . $k . '"]', $q, $q, $fasce, '!important');
        $segnati[$k] = [$f, $fasce];
        return '<' . $m[1] . $m[2] . ' data-pl-sf="' . $k . '">';
    }, $html);
    if (!$aggiunte && $inline === '') return $html;
    // In fondo a ogni <style> le sue regole (dalla fine, così le posizioni prima restano giuste). Le posizioni di $st valgono
    // ancora: preg_replace_callback sopra cambia solo tag fuori dai <style>, ma può spostarli, quindi si rileggono.
    if ($aggiunte) {
        preg_match_all('~(<style\b[^>]*>)(.*?)(</style>)~is', $html, $st2, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
        foreach (array_reverse($st2, true) as $i => $m) {
            if (!isset($aggiunte[$i])) continue;
            $html = substr($html, 0, $m[3][1]) . $aggiunte[$i] . substr($html, $m[3][1]);
        }
    }
    $testa = stripos($html, '</head>');
    if ($inline !== '' && $testa !== false) {
        $html = substr($html, 0, $testa) . '<style data-pl-sfondi>' . $inline . "</style>\n" . substr($html, $testa);
        $testa = stripos($html, '</head>');
    }
    // Il preload: lo sfondo della prima sezione (o il primo sfondo dentro di lei), se la testa non precarica già una foto.
    if ($testa !== false && !preg_match('~<link rel="preload" as="image"~i', substr($html, 0, $testa))) {
        $scelto = foto_sfondi_della_prima($html, $piani, $segnati);
        if ($scelto) $html = substr($html, 0, $testa) . foto_sfondi_preload($scelto[0], $scelto[1]) . substr($html, $testa);
    }
    return $html;
}

/** Lo sfondo da precaricare: quello della prima sezione dentro <main>, altrimenti il primo dentro di lei. Null se non c'è. */
function foto_sfondi_della_prima(string $html, array $piani, array $segnati): ?array {
    $main = stripos($html, '<main id="contenuto"');
    if ($main === false || !preg_match('~<[a-z]+\b[^>]*\bclass="ed-sezione ed-([a-z0-9]+)\b([^"]*)"[^>]*>~i', $html, $sz, PREG_OFFSET_CAPTURE, $main)) return null;
    if (str_contains($sz[2][0], 'ed-no-')) return null;
    if (isset($piani['.ed-' . $sz[1][0]])) return $piani['.ed-' . $sz[1][0]];
    $da = $sz[0][1] + strlen($sz[0][0]);
    $fino = preg_match('~class="ed-sezione ed-~i', $html, $x, PREG_OFFSET_CAPTURE, $da) ? $x[0][1] : strlen($html);
    $pezzo = substr($html, $da, $fino - $da);
    if (!preg_match_all('~class="([^"]*)"|data-pl-sf="(\d+)"~i', $pezzo, $cc, PREG_SET_ORDER)) return null;
    foreach ($cc as $c) {
        if (!empty($c[2])) { if (isset($segnati[(int)$c[2]])) return $segnati[(int)$c[2]]; continue; }
        if (str_contains($c[1], 'ed-no-')) continue;
        foreach (preg_split('~\s+~', $c[1]) as $cl) if (isset($piani['.' . $cl])) return $piani['.' . $cl];
    }
    return null;
}
