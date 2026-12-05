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

// ------------------------------------------------------------ Infografiche

/** Carta: i colori di partenza delle infografiche (sito.css, :where(:root)), per risolvere i riferimenti di un tema. */
const ACCESSIBILE_IG_CARTA = ['rosso' => '#e8553e', 'rosso-2' => '#c0392b', 'rosso-scuro' => '#c0392b', 'rosso-scuro-2' => '#a93226', 'arancio' => '#e8853e',
    'arancio-2' => '#d35400', 'oro' => '#e8a830', 'oro-2' => '#c07a10', 'oro-scuro' => '#b8860b', 'oro-scuro-2' => '#8b6914', 'giallo' => '#e8c830',
    'giallo-2' => '#c8a810', 'verde' => '#6b8f71', 'verde-2' => '#4a6b50', 'verde-scuro' => '#3a7d44', 'verde-scuro-2' => '#2d5a2d', 'ciano' => '#4a7c82',
    'ciano-2' => '#2d5a5f', 'ciano-scuro' => '#2d5a5f', 'ciano-scuro-2' => '#1f3f43', 'viola' => '#7b5ea7', 'viola-2' => '#5a3d7a', 'scuro' => '#2d1b0e',
    'scuro-2' => '#4a3228', 'marrone' => '#6b4c35', 'marrone-2' => '#4a3228', 'bianco' => '#ffffff', 'sfondo' => '#fef9f0', 'situazione' => '#f5f0ec',
    'titolo' => '#2d1b0e', 'testo' => '#6b4c35', 'muto' => '#9c7b65'];
/** Le classi igx-c-* e la loro variabile della tavolozza. */
const ACCESSIBILE_IG_CLASSI = ['rosso' => 'rosso', 'rosso_scuro' => 'rosso-scuro', 'arancio' => 'arancio', 'oro' => 'oro', 'oro_scuro' => 'oro-scuro',
    'giallo' => 'giallo', 'verde' => 'verde', 'verde_scuro' => 'verde-scuro', 'ciano' => 'ciano', 'ciano_scuro' => 'ciano-scuro', 'viola' => 'viola',
    'scuro' => 'scuro', 'marrone' => 'marrone'];

/** Un colore libero di una voce (#rgb o #rrggbb): le stesse correzioni, da aggiungere al suo style ('' se non serve niente). */
function accessibile_ig_libero(string $hex): string {
    $c = accessibile_rgb($hex);
    if ($c === null) return '';
    $sup = [[255, 255, 255], accessibile_rgb(ACCESSIBILE_IG_CARTA['sfondo'])];
    $tinta = array_map(fn($x) => (int)round($x), accessibile_mescola([255, 255, 255], $c, 0.24));
    $t = accessibile_esa(accessibile_colore_leggibile($c, array_merge($sup, [$tinta])));
    $p = accessibile_esa(accessibile_colore_leggibile($c, [[255, 255, 255]]));
    $o = accessibile_esa($c);
    return ($t !== $o ? ";--c-testo:$t;--c2-testo:$t" : '') . ($p !== $o ? ";--c-pieno:$p" : '');
}

/** I valori della tavolozza (esadecimali, var(--ig-x), color-mix in srgb di due colori) risolti in [r,g,b]. */
function accessibile_ig_risolvi(array $v): array {
    $tutti = array_merge(ACCESSIBILE_IG_CARTA, $v);
    $out = [];
    $uno = function (string $x) use (&$out): ?array {
        $x = trim($x);
        if (($c = accessibile_rgb($x)) !== null) return $c;
        if (preg_match('~^var\(--ig-([a-z0-9-]+)\)$~', $x, $m)) return $out[$m[1]] ?? null;
        return null;
    };
    for ($giro = 0; $giro < 6; $giro++) {
        foreach ($tutti as $k => $x) {
            if (isset($out[$k])) continue;
            $x = (string)$x;
            if (($c = $uno($x)) !== null) { $out[$k] = $c; continue; }
            // color-mix(in srgb,A,B P%) o color-mix(in srgb,A,B): B pesa P% (50 senza numero)
            if (preg_match('~^color-mix\(in srgb,\s*([^,]+?)\s*,\s*([^,]+?)(?:\s+(\d+(?:\.\d+)?)%)?\s*\)$~', $x, $m)) {
                $a = $uno($m[1]); $b = $uno($m[2]);
                if ($a !== null && $b !== null) $out[$k] = accessibile_mescola($a, $b, (isset($m[3]) && $m[3] !== '' ? (float)$m[3] : 50) / 100);
            }
        }
    }
    return array_map(fn($c) => array_map(fn($x) => (int)round($x), $c), $out);
}

/**
 * Le dichiarazioni per :root con i colori delle infografiche che si leggono: --ig-<c>-t (il colore usato come testo sulle
 * superfici chiare e sulla sua tinta, presa al 24% per stare larghi: in sito.css è al 16% sul bianco della tavolozza), --ig-<c>-p (il pieno con il testo bianco sopra) e le superfici di testo (titolo, testo,
 * muto) corrette sul posto. $v: le variabili del tema senza "--ig-". Con $tutte anche i -t e -p che restano uguali al colore:
 * un tema li scrive tutti, perché quelli di Carta in sito.css non valgono per i suoi colori.
 */
function accessibile_ig_righe(array $v, bool $tutte = false): array {
    $c = accessibile_ig_risolvi($v);
    if (!isset($c['bianco'], $c['sfondo'])) return [];
    $sup = array_values(array_filter([$c['bianco'], $c['sfondo'], $c['situazione'] ?? null]));
    $righe = [];
    foreach (['titolo', 'testo', 'muto'] as $k) {
        if (!isset($c[$k])) continue;
        $n = accessibile_colore_leggibile($c[$k], $sup);
        if (accessibile_esa($n) !== accessibile_esa($c[$k])) $righe[] = "--ig-$k:" . accessibile_esa($n);
    }
    foreach (array_unique(array_values(ACCESSIBILE_IG_CLASSI)) as $k) {
        foreach ([$k, "$k-2"] as $kk) {
            if (!isset($c[$kk])) continue;
            $tinta = array_map(fn($x) => (int)round($x), accessibile_mescola($c['bianco'], $c[$kk], 0.24));
            $t = accessibile_colore_leggibile($c[$kk], array_merge($sup, [$tinta]));
            if ($tutte || accessibile_esa($t) !== accessibile_esa($c[$kk])) $righe[] = "--ig-$kk-t:" . accessibile_esa($t);
            if ($kk === $k) {
                $p = accessibile_colore_leggibile($c[$kk], [[255, 255, 255]]);
                if ($tutte || accessibile_esa($p) !== accessibile_esa($c[$kk])) $righe[] = "--ig-$kk-p:" . accessibile_esa($p);
            }
        }
    }
    return $righe;
}
