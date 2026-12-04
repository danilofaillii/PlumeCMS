<?php
/**
 * 2.65.0 (proposta 13 del piano SEO, versione D): i gruppi di argomenti. Manuale tecnico 66.6.
 *
 * Un gruppo è una guida completa (articolo di tipo "pillar") con gli articoli che approfondiscono una parte del tema (tipo
 * "cluster", campo "Fa parte di" = lo slug del pillar, colonna articles.pillar_ref di sempre). Qui:
 *  - la mappa dei gruppi per il pannello, con i collegamenti che mancano nel testo (pillar verso cluster e ritorno);
 *  - gli articoli che dicono di far parte di una guida che non c'è (o non è pubblicata);
 *  - il riquadro "Fa parte della guida" sul sito, acceso gruppo per gruppo (impostazione argomenti_riquadro, elenco di slug
 *    dei pillar): spento di partenza, i siti restano come sono. Gli articoli in Markdown hanno già "Leggi anche" con pillar e
 *    cluster (includes/corpo-articolo.php): lì il riquadro non esce.
 */

/** Gli articoli pubblicati del sito (tipo post), per slug. */
function arg_articoli(): array {
    static $a = null;
    if ($a !== null) return $a;
    $a = [];
    if (!function_exists('sito_contenuti_elenco')) return $a;
    foreach (sito_contenuti_elenco('elenco') as $c) if (($c['tipo'] ?? '') === 'post' && empty($c['rediretto'])) $a[(string)$c['slug']] = $c;
    return $a;
}

/** Gli slug dei pillar con il riquadro acceso. */
function arg_riquadro_accesi(): array {
    $v = json_decode((string)get_setting('argomenti_riquadro', ''), true);
    return is_array($v) ? array_values(array_filter($v, 'is_string')) : [];
}

function arg_riquadro_salva(array $slug): void {
    $slug = array_values(array_unique(array_filter(array_map(fn($s) => is_string($s) && preg_match('/^[a-z0-9-]{1,200}$/', $s) ? $s : '', $slug))));
    save_setting('argomenti_riquadro', json_encode($slug));
}

/** Un testo contiene un collegamento verso questo percorso? (href="/percorso/" anche assoluto, con o senza barra finale) */
function arg_collega(string $html, string $percorso): bool {
    if ($html === '' || $percorso === '' || $percorso === '/') return false;
    $p = preg_quote(rtrim($percorso, '/'), '~');
    return (bool)preg_match('~href\s*=\s*["\'](?:https?://[^/"\']+)?' . $p . '/?(?:[#?][^"\']*)?["\']~i', $html);
}

/**
 * La mappa dei gruppi: [pillar slug => [pillar, cluster => [[articolo, pillar_lo_linka, lui_linka_pillar]], acceso]], più
 * 'orfani' (articoli con "Fa parte di" verso una guida che non c'è) e 'soli' (pillar senza articoli).
 */
function arg_mappa(): array {
    $art = arg_articoli();
    $accesi = array_flip(arg_riquadro_accesi());
    $gruppi = []; $orfani = [];
    foreach ($art as $slug => $c) if (!empty($c['pillar'])) $gruppi[$slug] = ['pillar' => $c, 'cluster' => [], 'acceso' => isset($accesi[$slug])];
    foreach ($art as $slug => $c) {
        $ref = trim((string)($c['riga']['pillar_ref'] ?? ''));
        if ($ref === '' || !empty($c['pillar'])) continue;
        if (!isset($gruppi[$ref])) { $orfani[] = ['articolo' => $c, 'ref' => $ref]; continue; }
        $gruppi[$ref]['cluster'][] = $c;
    }
    foreach ($gruppi as $slug => &$g) {
        $hp = sito_html_contenuto($g['pillar']);
        $voci = [];
        foreach ($g['cluster'] as $c) {
            $hc = sito_html_contenuto($c);
            $voci[] = ['articolo' => $c, 'da_pillar' => arg_collega($hp, $c['percorso']), 'verso_pillar' => arg_collega($hc, $g['pillar']['percorso'])];
        }
        $g['cluster'] = $voci;
        $g['mancano'] = count(array_filter($voci, fn($v) => !$v['da_pillar'] || !$v['verso_pillar']));
    }
    unset($g);
    return ['gruppi' => $gruppi, 'orfani' => $orfani];
}

/**
 * Il riquadro del gruppo per un articolo, se il suo gruppo è acceso: nel pillar l'elenco degli approfondimenti, in un cluster
 * la guida e gli altri approfondimenti. '' se il gruppo è spento, se non ce n'è uno o se l'articolo è in Markdown.
 */
function arg_riquadro_html(array $c): string {
    if (($c['tipo'] ?? '') !== 'post' || ($c['riga']['content_format'] ?? '') === 'markdown') return '';
    $accesi = arg_riquadro_accesi();
    if (!$accesi) return '';
    $slug = (string)$c['slug'];
    $pil = !empty($c['pillar']) ? $slug : trim((string)($c['riga']['pillar_ref'] ?? ''));
    if ($pil === '' || !in_array($pil, $accesi, true)) return '';
    $art = arg_articoli();
    if (!isset($art[$pil]) || empty($art[$pil]['pillar'])) return '';
    $cluster = array_values(array_filter($art, fn($x) => empty($x['pillar']) && trim((string)($x['riga']['pillar_ref'] ?? '')) === $pil));
    if (!$cluster) return '';
    usort($cluster, fn($a, $b) => strcmp($a['titolo'], $b['titolo']));
    $voce = fn(array $x) => '<li>' . ($x['slug'] === $slug ? '<a href="' . h($x['percorso']) . '" aria-current="page">' . h($x['titolo']) . '</a>' : '<a href="' . h($x['percorso']) . '">' . h($x['titolo']) . '</a>') . '</li>';
    $out = '<nav class="gruppo-argomenti" aria-label="Gli articoli della guida">';
    if (!empty($c['pillar'])) {
        $out .= '<h2>Approfondimenti di questa guida</h2><ul>' . implode('', array_map($voce, $cluster)) . '</ul>';
    } else {
        $out .= '<h2>Fa parte della guida «' . h($art[$pil]['titolo']) . '»</h2><p><a href="' . h($art[$pil]['percorso']) . '">Leggi la guida completa</a></p>'
            . '<ul>' . implode('', array_map($voce, $cluster)) . '</ul>';
    }
    return $out . '</nav>';
}

/** Il riquadro dentro l'articolo (prima della chiusura di <article class="corpo">), oppure in fondo. */
function arg_riquadro_nel_corpo(string $corpo, array $c): string {
    $box = arg_riquadro_html($c);
    if ($box === '') return $corpo;
    $a = strpos($corpo, '<article class="corpo"');
    $i = ($a !== false && function_exists('vista_chiusura_article')) ? vista_chiusura_article($corpo, $a) : false;
    if ($i !== false) return substr($corpo, 0, $i) . $box . substr($corpo, $i);
    return $corpo . '<div class="wrap ed-stretta">' . $box . '</div>';
}
