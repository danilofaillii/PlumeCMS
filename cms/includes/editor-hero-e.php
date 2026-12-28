<?php
/**
 * Disposizioni dell'Apertura, gruppo E (3.17.0, 28 dicembre 2026): sette aperture a tema astronomia, nella lingua delle
 * altre (occhiello, titolo con l'evidenza sfumata, finestra di vetro con il velo), e i pianeti con il nome dell'Orbita.
 *   sistema       parole in alto, sotto un sistema solare in prospettiva: la foto è la stella, i pianeti con il nome girano
 *   vialattea     tutto il riquadro è un cielo di notte con le stelle e la Via Lattea; parallasse leggera col mouse
 *   cannocchiale  parole a sinistra, a destra un oculare con la foto: il cerchio di luce segue il mouse
 *   fasi          da 4 a 8 lune in fila con la loro fase, che si accendono una dopo l'altra
 *   cometa        una cometa attraversa il riquadro e si posa sul pulsante (o sul titolo), la scia resta
 *   alba          l'arco di un pianeta enorme sale dal bordo in basso, con l'atmosfera e il sole che spunta
 *   eclissi       la foto al centro con la corona del sole dietro; un disco scuro passa dietro, una volta
 * Il CSS sta in sito/assets/hero-e.css (ogni regola dentro .ed-hero-<id>); lo script, solo per la parallasse della Via
 * Lattea e per il mirino del cannocchiale, in sito/assets/hero-e.js, caricato solo dove c'è l'attributo data-ed-hero-e.
 * Le stelle sono un solo SVG di cerchi, scritti qui da un seme fisso: la pagina è uguale a ogni visita.
 */

/** I pianeti con il nome (Orbita e Sistema): al massimo 8, quelli senza nome non si mostrano, il nome fino a 30 caratteri. */
function editor_hero_e_pianeti(array $v): array {
    $out = [];
    foreach ((array)($v['pianeti'] ?? []) as $p) {
        if (!is_array($p)) continue;
        $nome = trim(mb_substr(trim((string)($p['nome'] ?? '')), 0, 30));
        if ($nome === '') continue;
        $out[] = ['nome' => $nome, 'colore' => function_exists('editor_pulisci_colore') ? editor_pulisci_colore($p['colore'] ?? '') : '', 'link' => trim((string)($p['link'] ?? ''))];
        if (count($out) === 8) break;
    }
    return $out;
}

/** Il colore di un pianeta: quello scelto, oppure viola, ciano, oro, verde a rotazione (dalle variabili del sito). */
function editor_hero_e_colore_pianeta(array $p, int $i): string {
    if ($p['colore'] !== '') return function_exists('editor_colore_css') ? editor_colore_css($p['colore']) : $p['colore'];
    return ['var(--viola)', 'var(--ciano)', 'var(--hero-oro,#f5c451)', 'var(--accento,#4ade80)'][$i % 4];
}

/** La pillola di un pianeta: il pallino colorato e il nome; con il link diventa un collegamento. */
function editor_hero_e_pillola(array $p, string $classe): string {
    $dentro = '<i aria-hidden="true"></i>' . h($p['nome']);
    $link = $p['link'] !== '' ? editor_link_sicuro($p['link']) : '';
    return $link !== '' ? '<a class="' . $classe . '" href="' . h($link) . '">' . $dentro . '</a>' : '<span class="' . $classe . '">' . $dentro . '</span>';
}

/** L'etichetta dell'elenco dei pianeti (per chi usa un lettore di schermo). */
function editor_hero_e_etichetta(array $v): string {
    $e = trim(mb_substr((string)($v['pianeti_etichetta'] ?? ''), 0, 60));
    return $e !== '' ? $e : 'In breve';
}

/**
 * Le stelle: un SVG solo, con i cerchi divisi in tre gruppi che brillano in tempi diversi. Il seme fisso le mette sempre
 * negli stessi punti. $n stelle in un riquadro 1000 x 600, che copre il contenitore (slice).
 */
function editor_hero_e_stelle(int $seme, int $n, string $classe = 'ed-hero-stelle'): string {
    $s = $seme & 0x7fffffff;
    $caso = function () use (&$s): float { $s = ($s * 1103515245 + 12345) & 0x7fffffff; return $s / 0x7fffffff; };
    $g = ['', '', ''];
    for ($i = 0; $i < $n; $i++) {
        $x = round($caso() * 1000, 1); $y = round($caso() * 600, 1);
        $r = $caso() < .12 ? 1.6 : ($caso() < .45 ? 1.1 : .7);
        $g[$i % 3] .= '<circle cx="' . $x . '" cy="' . $y . '" r="' . $r . '"/>';
    }
    return '<svg class="' . $classe . '" viewBox="0 0 1000 600" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">'
        . '<g class="ed-hero-st1">' . $g[0] . '</g><g class="ed-hero-st2">' . $g[1] . '</g><g class="ed-hero-st3">' . $g[2] . '</g></svg>';
}

/**
 * Il cielo scuro di Via Lattea, Cannocchiale, Alba ed Eclissi: di partenza blu notte (la variabile --hcielo scritta dal
 * campo "Colore del cielo" lo scavalca). Con un cielo chiaro scelto a mano le parole diventano scure: la classe dice quale.
 */
function editor_hero_e_cielo(array $v): string {
    $c = (string)($v['cielo_colore'] ?? '');
    if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $c)) {
        $x = strlen($c) === 4 ? $c[1] . $c[1] . $c[2] . $c[2] . $c[3] . $c[3] : substr($c, 1);
        $f = function ($k) { $k /= 255; return $k <= .03928 ? $k / 12.92 : (($k + .055) / 1.055) ** 2.4; };
        $l = .2126 * $f(hexdec(substr($x, 0, 2))) + .7152 * $f(hexdec(substr($x, 2, 2))) + .0722 * $f(hexdec(substr($x, 4, 2)));
        if ($l > .18) return ' ed-hero-cielo-chiaro';
    }
    return ' ed-hero-cielo-scuro';
}

/** La foto delle aperture nuove: quella di sempre, con loading="eager" (è l'elemento più grande della prima schermata). */
function editor_hero_e_foto(array $v, string $classe): string {
    return str_replace(' fetchpriority="high">', ' fetchpriority="high" loading="eager">', editor_hero_foto($v, $classe));
}

/**
 * Orbita con i pianeti: l'elenco dentro la scena. Ogni voce è un anello intero che gira (esterno e interno a turno), con
 * la pillola sul bordo; la pillola gira al contrario e il nome resta dritto. Tutti nello stesso verso e alla stessa
 * velocità: le distanze fra i pianeti non cambiano mai, quindi non si toccano. Si parte in alto a sinistra.
 */
function editor_hero_e_orbita_pianeti(array $v, array $pianeti): string {
    // I pari sull'anello esterno, i dispari su quello interno; l'elenco resta nell'ordine scritto (anche per chi ascolta).
    $kEst = (int)ceil(count($pianeti) / 2); $kInt = (int)floor(count($pianeti) / 2);
    $li = '';
    foreach ($pianeti as $i => $p) {
        $esterno = $i % 2 === 0; $j = intdiv($i, 2);
        // L'anello interno parte a metà fra due pianeti di quello esterno.
        $gradi = $esterno ? -45.0 + $j * 360.0 / max(1, $kEst) : -45.0 + 180.0 / max(1, $kEst) + $j * 360.0 / max(1, $kInt);
        $a = deg2rad($gradi);
        $x = number_format(50 + 50 * sin($a), 2, '.', ''); $y = number_format(50 - 50 * cos($a), 2, '.', '');
        $li .= '<li class="ed-hor-p ' . ($esterno ? 'ed-hor-pe' : 'ed-hor-pi') . '" style="--x:' . $x . '%;--y:' . $y . '%;--c:' . h(editor_hero_e_colore_pianeta($p, $i)) . '">'
            . editor_hero_e_pillola($p, 'ed-hor-pill') . '</li>';
    }
    return '<ul class="ed-hor-pianeti" aria-label="' . h(editor_hero_e_etichetta($v)) . '">' . $li . '</ul>';
}

/**
 * Sistema: parole al centro in alto, sotto il sistema solare in prospettiva. La foto rotonda è la stella con l'alone
 * caldo; da 3 a 4 orbite schiacciate; i pianeti con il nome corrono sulle ellissi, più piccoli e tenui dietro la stella.
 * Al telefono le orbite restano disegnate e i nomi si fermano in fila sotto la stella.
 */
function editor_hero_sistema(array $v): string {
    $pianeti = editor_hero_e_pianeti($v);
    $n = count($pianeti);
    $orbite = $n > 6 ? 4 : 3;
    $foto = editor_hero_e_foto($v, 'ed-hss-foto');
    $anelli = '';
    for ($k = 1; $k <= $orbite; $k++) $anelli .= '<span class="ed-hss-orbita ed-hss-o' . $k . '" aria-hidden="true"></span>';
    $li = '';
    $perOrbita = array_fill(1, $orbite, []);
    foreach ($pianeti as $i => $p) $perOrbita[$i % $orbite + 1][] = $i;
    foreach ($perOrbita as $k => $elenco) {
        $m = count($elenco);
        foreach ($elenco as $j => $i) {
            // La fase: i pianeti della stessa orbita sono distribuiti; ogni orbita parte da un punto diverso.
            $fase = number_format(fmod(($j / max(1, $m)) + $k * .17 + .08, 1), 3, '.', '');
            $li .= '<li class="ed-hss-p ed-hss-po' . $k . '" style="--f:' . $fase . ';--c:' . h(editor_hero_e_colore_pianeta($pianeti[$i], $i)) . '"><span class="ed-hss-x"><span class="ed-hss-y">'
                . editor_hero_e_pillola($pianeti[$i], 'ed-hss-pill') . '</span></span></li>';
        }
    }
    // Senza pianeti con il nome ogni orbita ha un pianetino senza nome, solo decorazione (ed-hss-vuoto).
    $scena = '<div class="ed-hss-scena ed-hss-n' . $orbite . ($foto === '' ? ' ed-hss-senza-foto' : '') . ($n === 0 ? ' ed-hss-vuoto' : '') . '">' . $anelli
        . '<div class="ed-hss-stella">' . ($foto !== '' ? $foto : '<span class="ed-hss-sole" aria-hidden="true"></span>') . '</div>'
        . ($li !== '' ? '<ul class="ed-hss-pianeti" aria-label="' . h(editor_hero_e_etichetta($v)) . '">' . $li . '</ul>' : '') . '</div>';
    return editor_hero_apri('sistema')
        . '<div class="ed-hss-parole">' . editor_hero_parole($v) . '</div>' . $scena
        . '</div>';
}

/**
 * Via Lattea: tutto il riquadro è un cielo di notte, con le stelle che brillano in tempi diversi e la fascia lattea in
 * diagonale; parole al centro su un velo scuro; la foto (se c'è) in un cerchio piccolo sopra l'occhiello. La parallasse
 * col mouse (pochi pixel, due livelli) è in hero-e.js; al telefono e con meno movimento è spenta.
 */
function editor_hero_vialattea(array $v): string {
    $quante = ['poche' => 45, 'normali' => 80, 'tante' => 130][(string)($v['stelle_densita'] ?? 'normali')] ?? 80;
    $foto = editor_hero_e_foto($v, 'ed-hvl-foto');
    $cadenti = !empty($v['stelle_cadenti']) ? '<span class="ed-hvl-cadente" aria-hidden="true"></span>' : '';
    return '<div class="hero ed-hero ed-hero-v ed-hero-vialattea' . editor_hero_e_cielo($v) . '" data-ed-hero-e="vialattea">'
        . '<div class="ed-hvl-cielo" aria-hidden="true"><div class="ed-hvl-l1">' . editor_hero_e_stelle(1717, $quante) . '</div>'
        . '<div class="ed-hvl-l2"><span class="ed-hvl-fascia"></span>' . editor_hero_e_stelle(4242, (int)round($quante / 3), 'ed-hero-stelle ed-hvl-vicine') . '</div>' . $cadenti . '</div>'
        . '<div class="ed-hvl-parole">' . $foto . editor_hero_parole($v) . '</div>'
        . '</div>';
}

/**
 * Cannocchiale: fondo scuro, parole a sinistra; a destra l'oculare con il bordo di metallo e le tacche del mirino, la foto
 * dentro. Un cerchio di luce scopre la foto, fuori resta in ombra: al primo caricamento fa un giro e si ferma sul volto,
 * poi segue il mouse (hero-e.js). Al telefono, al tocco e con meno movimento resta fermo sul volto.
 */
function editor_hero_cannocchiale(array $v): string {
    $x = max(0, min(100, (int)($v['mirino_x'] ?? 50))); $y = max(0, min(100, (int)($v['mirino_y'] ?? 40)));
    $foto = editor_hero_e_foto($v, 'ed-hcn-foto');
    $etichetta = trim(mb_substr((string)($v['mirino_etichetta'] ?? ''), 0, 40));
    $tacche = '<svg class="ed-hcn-tacche" viewBox="0 0 200 200" aria-hidden="true" focusable="false"><circle cx="100" cy="100" r="96" class="ed-hcn-giro"/>';
    for ($g = 0; $g < 360; $g += 15) {
        $lungo = $g % 90 === 0; $a = deg2rad($g);
        $r1 = $lungo ? 84 : 91;
        $tacche .= '<line x1="' . round(100 + 96 * sin($a), 2) . '" y1="' . round(100 - 96 * cos($a), 2) . '" x2="' . round(100 + $r1 * sin($a), 2) . '" y2="' . round(100 - $r1 * cos($a), 2) . '"' . ($lungo ? ' class="ed-hcn-lunga"' : '') . '/>';
    }
    $tacche .= '</svg>';
    $oculare = '<div class="ed-hcn-oculare" style="--hcn-fx:' . $x . '%;--hcn-fy:' . $y . '%;--hcn-x:' . $x . '%;--hcn-y:' . $y . '%">'
        . '<div class="ed-hcn-vetro">' . ($foto !== '' ? $foto : editor_hero_e_stelle(909, 70)) . '<span class="ed-hcn-ombra" aria-hidden="true"></span></div>'
        . $tacche . '<span class="ed-hcn-croce" aria-hidden="true"></span>'
        . ($etichetta !== '' ? '<span class="ed-hcn-etichetta" aria-hidden="true">' . h($etichetta) . '</span>' : '') . '</div>';
    return '<div class="hero ed-hero ed-hero-v ed-hero-cannocchiale' . editor_hero_e_cielo($v) . '" data-ed-hero-e="cannocchiale">'
        . editor_hero_e_stelle(3131, 40) . '<div class="ed-hcn-griglia"><div class="ed-hcn-parole">' . editor_hero_parole($v) . '</div>' . $oculare . '</div>'
        . '</div>';
}

/** Il disegno di una luna con la sua fase: $k è la parte illuminata, da 0 (nuova) a 1 (piena), crescente da destra. */
function editor_hero_e_luna(float $k): string {
    $k = max(0.0, min(1.0, $k)); $r = 40;
    $rx = round($r * abs(1 - 2 * $k), 2);
    $luce = $k >= .999 ? '<circle cx="0" cy="0" r="40" class="ed-hfs-luce"/>'
        : ($k <= .001 ? '' : '<path class="ed-hfs-luce" d="M0,-40 A40,40 0 0 1 0,40 A' . $rx . ',40 0 0 ' . ($k < .5 ? 0 : 1) . ' 0,-40 Z"/>');
    return '<svg class="ed-hfs-luna" viewBox="-46 -46 92 92" aria-hidden="true" focusable="false"><circle cx="0" cy="0" r="40" class="ed-hfs-ombra"/>' . $luce . '</svg>';
}

/**
 * Fasi: da 4 a 8 lune in fila, ognuna con l'ombra della sua fase (dalla falce alla luna piena) e il nome sotto; si
 * accendono una dopo l'altra. Parole e pulsanti al centro sotto. Il testo di una fase compare al passaggio e col fuoco,
 * al telefono sempre sotto il nome. Le fasi sono un elenco numerato.
 */
function editor_hero_fasi(array $v): string {
    $fasi = [];
    foreach ((array)($v['fasi'] ?? []) as $f) {
        if (!is_array($f)) continue;
        $nome = trim(mb_substr(trim((string)($f['nome'] ?? '')), 0, 20));
        if ($nome === '') continue;
        $fasi[] = ['nome' => $nome, 'testo' => trim(mb_substr(trim((string)($f['testo'] ?? '')), 0, 160))];
        if (count($fasi) === 8) break;
    }
    $n = count($fasi); $li = '';
    foreach ($fasi as $i => $f) {
        $testo = $f['testo'] !== '';
        $li .= '<li class="ed-hfs-f" style="--i:' . $i . '"' . ($testo ? ' tabindex="0"' : '') . '>' . editor_hero_e_luna(($i + 1) / $n)
            . '<span class="ed-hfs-nome">' . h($f['nome']) . '</span>' . ($testo ? '<span class="ed-hfs-testo">' . h($f['testo']) . '</span>' : '') . '</li>';
    }
    return editor_hero_apri('fasi')
        . ($li !== '' ? '<ol class="ed-hfs-fila ed-hfs-n' . $n . '">' . $li . '</ol>' : '')
        . '<div class="ed-hfs-parole">' . editor_hero_parole($v) . '</div>'
        . '</div>';
}

/**
 * Cometa: parole a sinistra, la foto (se c'è) a destra con gli angoli arrotondati. Una cometa entra in diagonale dall'alto
 * a destra e si posa sul pulsante principale (o sul titolo), lasciando una scia morbida che resta; passa una volta, al
 * caricamento, dietro la foto. La cometa sta subito prima dei pulsanti (o del titolo): la sua posizione "statica" è la loro.
 */
function editor_hero_cometa(array $v): string {
    $parole = editor_hero_parole($v);
    $cometa = '<span class="ed-hcm-cometa" aria-hidden="true"><span class="ed-hcm-scia"></span><span class="ed-hcm-alone"></span><span class="ed-hcm-testa"></span></span>';
    $verso = (string)($v['cometa_verso'] ?? 'pulsante');
    if ($verso !== 'titolo' && str_contains($parole, '<div class="azioni">')) $parole = preg_replace('~<div class="azioni">~', $cometa . '<div class="azioni">', $parole, 1);
    else $parole = preg_replace('~<h1>~', str_replace('ed-hcm-cometa"', 'ed-hcm-cometa ed-hcm-sul-titolo"', $cometa) . '<h1>', $parole, 1);
    $foto = editor_hero_e_foto($v, 'ed-hcm-foto');
    return editor_hero_apri('cometa')
        . '<div class="ed-hcm-griglia' . ($foto === '' ? ' ed-hcm-solo' : '') . '"><div class="ed-hcm-parole">' . $parole . '</div>' . $foto . '</div>'
        . '</div>';
}

/**
 * Alba: l'arco di un pianeta enorme sale dal bordo in basso, con un'atmosfera sottile che brilla e, se acceso, un sole che
 * spunta dal bordo con un lampo. Parole nel cielo sopra, al centro; la foto (se c'è) in un oblò rotondo appoggiato
 * sull'arco. Al caricamento l'arco sale di pochi pixel e la luce si accende. Niente griglia: non è l'Orizzonte.
 */
function editor_hero_alba(array $v): string {
    $foto = editor_hero_e_foto($v, 'ed-hal-foto');
    $sole = ($v['sole_mostra'] ?? true) ? '<span class="ed-hal-sole" aria-hidden="true"><span class="ed-hal-lampo"></span></span>' : '';
    return '<div class="hero ed-hero ed-hero-v ed-hero-alba' . editor_hero_e_cielo($v) . ($foto === '' ? ' ed-hal-senza-foto' : '') . '">'
        . editor_hero_e_stelle(2027, 60) . $sole . '<span class="ed-hal-pianeta" aria-hidden="true"></span>'
        . '<div class="ed-hal-parole">' . editor_hero_parole($v) . '</div>' . ($foto !== '' ? '<div class="ed-hal-oblo">' . $foto . '</div>' : '')
        . '</div>';
}

/** I raggi della corona dell'Eclissi: sottili e di lunghezze diverse, da un seme fisso (un SVG solo, 72 linee). */
function editor_hero_e_corona(): string {
    $s = 777; $caso = function () use (&$s): float { $s = ($s * 1103515245 + 12345) & 0x7fffffff; return $s / 0x7fffffff; };
    $r = '';
    for ($i = 0; $i < 72; $i++) {
        $a = deg2rad($i * 5 + $caso() * 4); $l = 54 + $caso() * ($i % 3 === 0 ? 30 : 16);
        $r .= '<line x1="' . round(100 + 50 * sin($a), 2) . '" y1="' . round(100 - 50 * cos($a), 2) . '" x2="' . round(100 + $l * sin($a), 2) . '" y2="' . round(100 - $l * cos($a), 2) . '"/>';
    }
    return '<svg class="ed-hec-raggi" viewBox="0 0 200 200" aria-hidden="true" focusable="false">' . $r . '</svg>';
}

/**
 * Eclissi: la foto rotonda al centro con la corona del sole dietro (raggi sottili e irregolari, un anello chiaro) che
 * respira piano. Un disco scuro passa una volta dietro la foto, mai davanti, e lascia la corona accesa; con "Anello di
 * diamante" alla fine compare per poco un punto di luce sul bordo. Parole sotto la foto, al centro.
 */
function editor_hero_eclissi(array $v): string {
    $foto = editor_hero_e_foto($v, 'ed-hec-foto');
    $scena = '<div class="ed-hec-scena' . ($foto === '' ? ' ed-hec-senza-foto' : '') . '"><span class="ed-hec-corona" aria-hidden="true">' . editor_hero_e_corona() . '</span>'
        . '<span class="ed-hec-anello" aria-hidden="true"></span><span class="ed-hec-disco" aria-hidden="true"></span>'
        . ($foto !== '' ? $foto : '<span class="ed-hec-luna" aria-hidden="true"></span>')
        . (($v['diamante'] ?? true) ? '<span class="ed-hec-diamante" aria-hidden="true"></span>' : '') . '</div>';
    return '<div class="hero ed-hero ed-hero-v ed-hero-eclissi' . editor_hero_e_cielo($v) . '">'
        . editor_hero_e_stelle(5150, 50) . $scena . '<div class="ed-hec-parole">' . editor_hero_parole($v) . '</div>'
        . '</div>';
}
