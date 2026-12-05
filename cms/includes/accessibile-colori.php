<?php
/**
 * 3.1.0 (accessibilità): il correttore del contrasto dei colori globali.
 *
 * I colori che fanno da testo (Testo, Testo attenuato, Testo discreto e il Secondario, che colora occhielli e link attivi)
 * devono leggersi almeno 4,5 a 1 su ogni sfondo del sito: lo Sfondo del sito, lo Sfondo secondario, il colore della scheda
 * Sfondo del sito se c'è, e i "vetri" dei riquadri (lo sfondo con il 4,5% del colore d'inchiostro sopra, come --vetro di sito.css,
 * bianco su uno sfondo scuro, nero su uno chiaro). Quando un colore scelto in Stile del sito, o arrivato con un tema, non ci arriva, si
 * schiarisce (su uno sfondo scuro) o si scurisce (su uno chiaro) del minimo necessario. Il valore salvato non cambia:
 * cambia solo la variabile nel CSS generato (design_css), e Stile del sito dice quali coppie sono state corrette.
 * Un colore che ci arriva già esce identico.
 */

const ACCESSIBILE_CONTRASTO_MINIMO = 4.5;
/** Il margine sopra il minimo: le misure del browser arrotondano i colori dei vetri. */
const ACCESSIBILE_CONTRASTO_OBIETTIVO = 4.6;
/** I valori di sito.css per i colori che un tema può togliere dai personalizzati. */
const ACCESSIBILE_PREDEFINITI_CSS = ['testo-2' => '#a7b1c6', 'testo-3' => '#768197', 'sfondo-2' => '#0a1024'];

/** [r, g, b] da #rgb o #rrggbb; null per ogni altra forma (rgba, var, nomi). */
function accessibile_rgb(string $c): ?array {
    $c = trim($c);
    if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', $c, $m)) return [hexdec($m[1] . $m[1]), hexdec($m[2] . $m[2]), hexdec($m[3] . $m[3])];
    if (preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $c, $m)) return [hexdec($m[1]), hexdec($m[2]), hexdec($m[3])];
    return null;
}

function accessibile_esa(array $rgb): string {
    return sprintf('#%02x%02x%02x', ...array_map(fn($x) => max(0, min(255, (int)round($x))), $rgb));
}

/** Luminanza relativa WCAG 2. */
function accessibile_luminanza(array $rgb): float {
    $l = array_map(function ($x) { $x /= 255; return $x <= 0.03928 ? $x / 12.92 : (($x + 0.055) / 1.055) ** 2.4; }, $rgb);
    return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
}

function accessibile_contrasto(array $a, array $b): float {
    $la = accessibile_luminanza($a); $lb = accessibile_luminanza($b);
    return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
}

function accessibile_mescola(array $a, array $b, float $t): array {
    return [$a[0] + ($b[0] - $a[0]) * $t, $a[1] + ($b[1] - $a[1]) * $t, $a[2] + ($b[2] - $a[2]) * $t];
}

/** Il colore più vicino a $c che si legge su tutti gli sfondi: verso il bianco o verso il nero, a passi dell'1%. */
function accessibile_colore_leggibile(array $c, array $sfondi, float $obiettivo = ACCESSIBILE_CONTRASTO_OBIETTIVO): array {
    $peggio = fn(array $x) => min(array_map(fn($s) => accessibile_contrasto($x, $s), $sfondi));
    if ($peggio($c) >= ACCESSIBILE_CONTRASTO_MINIMO) return $c;
    $migliore = $c; $miglioreV = $peggio($c);
    foreach ([[255, 255, 255], [0, 0, 0]] as $verso) {
        for ($t = 0.01; $t <= 1.0001; $t += 0.01) {
            $x = array_map(fn($v) => (int)round($v), accessibile_mescola($c, $verso, $t));
            $p = $peggio($x);
            if ($p >= $obiettivo) {
                // Fra le due direzioni vince quella che cambia meno il colore.
                if (!isset($trovato) || $t < $trovato[0]) $trovato = [$t, $x];
                break;
            }
            if ($p > $miglioreV) { $miglioreV = $p; $migliore = $x; }
        }
    }
    return isset($trovato) ? $trovato[1] : $migliore;
}

/** Gli sfondi su cui stanno i testi: [nome => [r,g,b]]. */
function accessibile_sfondi(array $v): array {
    $sis = $v['colori']['sistema'] ?? [];
    $per = [];
    foreach ($v['colori']['personalizzati'] ?? [] as $c) $per[(string)($c['id'] ?? '')] = (string)($c['valore'] ?? '');
    $risolvi = function (string $x) use ($sis, $per): string {
        if (preg_match('~^var\(--g-colore-([a-z0-9-]+)\)$~', $x, $m) || preg_match('~^globale:([a-z0-9-]+)$~', $x, $m)) return (string)($sis[$m[1]] ?? $per[$m[1]] ?? '');
        return $x;
    };
    $out = [];
    $bg = accessibile_rgb((string)($sis['sfondo'] ?? ''));
    if ($bg) $out['Sfondo del sito'] = $bg;
    $altro = accessibile_rgb($risolvi((string)($v['sfondo']['colore'] ?? '')));
    if ($altro) $out['Sfondo del sito (scheda Sfondo)'] = $altro;
    $bg2 = accessibile_rgb($per['sfondo-2'] ?? '');
    if ($bg2) $out['Sfondo secondario'] = $bg2;
    // I vetri dei riquadri (--vetro): lo sfondo con il 4,5% di inchiostro (bianco su uno sfondo scuro, nero su uno chiaro).
    foreach (array_filter([$bg, $altro]) as $s) {
        $chiaro = 0.2126 * $s[0] + 0.7152 * $s[1] + 0.0722 * $s[2] > 140;
        $out['Riquadri sopra lo sfondo' . ($s === $altro && $altro !== $bg ? ' (scheda Sfondo)' : '')] = array_map(fn($x) => (int)round($x), accessibile_mescola($s, $chiaro ? [0, 0, 0] : [255, 255, 255], 0.045));
    }
    return $out;
}

/**
 * Le correzioni: [id => ['nome', 'da', 'a', 'prima' (rapporto peggiore), 'dopo', 'su' (lo sfondo peggiore), 'personalizzato']].
 * id fra testo, secondario, testo-2, testo-3. Senza correzioni: [].
 */
function accessibile_colori_corretti(array $v): array {
    $sfondi = accessibile_sfondi($v);
    if (!$sfondi) return [];
    $sis = $v['colori']['sistema'] ?? [];
    $per = [];
    foreach ($v['colori']['personalizzati'] ?? [] as $c) $per[(string)($c['id'] ?? '')] = (string)($c['valore'] ?? '');
    $testi = [
        'testo' => ['Testo', (string)($sis['testo'] ?? ''), false],
        'secondario' => ['Secondario', (string)($sis['secondario'] ?? ''), false],
        'testo-2' => ['Testo attenuato', $per['testo-2'] ?? ACCESSIBILE_PREDEFINITI_CSS['testo-2'], !isset($per['testo-2'])],
        'testo-3' => ['Testo discreto', $per['testo-3'] ?? ACCESSIBILE_PREDEFINITI_CSS['testo-3'], !isset($per['testo-3'])],
    ];
    $out = [];
    foreach ($testi as $id => [$nome, $valore, $soloCss]) {
        $c = accessibile_rgb($valore);
        if (!$c) continue;
        $prima = INF; $su = '';
        foreach ($sfondi as $n => $s) { $r = accessibile_contrasto($c, $s); if ($r < $prima) { $prima = $r; $su = $n; } }
        if ($prima >= ACCESSIBILE_CONTRASTO_MINIMO) continue;
        $nuovo = accessibile_colore_leggibile($c, array_values($sfondi));
        $dopo = min(array_map(fn($s) => accessibile_contrasto($nuovo, $s), $sfondi));
        if (accessibile_esa($nuovo) === accessibile_esa($c)) continue;
        $out[$id] = ['nome' => $nome, 'da' => accessibile_esa($c), 'a' => accessibile_esa($nuovo), 'prima' => round($prima, 2), 'dopo' => round($dopo, 2), 'su' => $su, 'solo_css' => $soloCss];
    }
    return $out;
}

/** Le dichiarazioni da aggiungere in :root di design_css() per le correzioni. */
function accessibile_colori_css(array $corr): array {
    $root = [];
    foreach ($corr as $id => $x) {
        if (!$x['solo_css']) $root[] = "--g-colore-$id:" . $x['a'];
        // Il ponte con sito.css: --ciano e le sue trasparenze, --testo-2 e --testo-3 anche quando il tema li ha tolti dai personalizzati.
        if ($id === 'secondario' && ($rgb = accessibile_rgb($x['a']))) $root[] = '--ciano-rgb:' . implode(',', $rgb);
        if (in_array($id, ['testo-2', 'testo-3'], true)) $root[] = "--$id:" . ($x['solo_css'] ? $x['a'] : "var(--g-colore-$id)");
    }
    return $root;
}
