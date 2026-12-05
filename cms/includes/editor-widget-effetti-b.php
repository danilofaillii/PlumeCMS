<?php
/**
 * 3.0.0: Mappa cliccabile (gruppo Effetti, incluso da editor-widget-effetti.php). Un'immagine o un SVG dei Media (sempre come
 * <img>: uno script dentro un SVG così non parte mai) con sopra un SVG nostro con le aree a poligono, in percentuale.
 * Ogni area è un link (verso il suo nome nell'elenco sotto la mappa): da tastiera ci si arriva con Tab, Invio apre la carta.
 * Senza JavaScript e al telefono l'elenco delle aree sotto la mappa è il contenuto.
 */

const WF_MAX_VERTICI = 40;

/** I vertici di un'area: "x,y x,y ..." in percentuale. Da 3 a WF_MAX_VERTICI coppie, ogni numero fra 0 e 100; altrimenti []. */
function wf_vertici($s): array {
    $s = is_scalar($s) ? (string)$s : '';
    if (strlen($s) > 600) return [];
    preg_match_all('/(-?\d+(?:[.,]\d+)?)\s*[,;]\s*(-?\d+(?:[.,]\d+)?)/', $s, $m, PREG_SET_ORDER);
    $out = [];
    foreach (array_slice($m, 0, WF_MAX_VERTICI) as $x) $out[] = [wf_perc(str_replace(',', '.', $x[1])), wf_perc(str_replace(',', '.', $x[2]))];
    return count($out) >= 3 ? $out : [];
}

/** Il centro (media dei vertici) di un'area, per l'etichetta del nome. */
function wf_centro(array $v): array {
    $n = count($v);
    return [array_sum(array_column($v, 0)) / $n, array_sum(array_column($v, 1)) / $n];
}

$wfAreePred = [
    ['nome' => 'Ingresso', 'testo' => 'Qui si accolgono i clienti e si ritirano gli ordini.', 'punti' => '4,6.7 42,6.7 42,55 4,55', 'colore' => '', 'link' => '', 'link_testo' => ''],
    ['nome' => 'Laboratorio', 'testo' => 'Il cuore della bottega: banchi, attrezzi e lavori in corso.', 'punti' => '4,55 64,55 64,93.3 4,93.3', 'colore' => '', 'link' => '/servizi/', 'link_testo' => 'Cosa facciamo'],
    ['nome' => 'Ufficio', 'testo' => 'Preventivi, appuntamenti e caffè.', 'punti' => '64,6.7 96,6.7 96,50 64,50', 'colore' => '', 'link' => '/contatti/', 'link_testo' => 'Prendi un appuntamento'],
    ['nome' => 'Magazzino', 'testo' => 'Materiali e scorte, in ordine.', 'punti' => '64,50 96,50 96,93.3 64,93.3', 'colore' => '', 'link' => '', 'link_testo' => ''],
];

wf_registra('mappa_cliccabile', 'Mappa cliccabile', 'mappa', [
    ec('immagine', 'immagine', 'Immagine o SVG della mappa', '', 'contenuto', ['aiuto' => 'La piantina di un edificio, una cartina delle zone, uno schema. Vuota: la piantina d\'esempio.']),
    ec('alt', 'testo', 'Cosa mostra la mappa', 'Piantina della bottega con cinque stanze', 'contenuto'),
    ec('aree', 'ripetitore', 'Aree', $wfAreePred, 'contenuto', ['max_voci' => WF_MAX_AREE, 'titolo_voce' => 'nome',
        'aiuto' => 'Fino a ' . WF_MAX_AREE . ' aree. Nella tela scegli l\'area e fai clic sui suoi angoli, oppure scrivi i punti a mano.',
        'campi' => [
            ec('nome', 'testo', 'Nome', 'Area'),
            ec('testo', 'testolungo', 'Testo', ''),
            ec('punti', 'testo', 'Angoli dell\'area', '', 'contenuto', ['aiuto' => 'Coppie X,Y in percentuale separate da uno spazio, almeno tre: per esempio "10,10 40,10 40,50 10,50".']),
            ec('colore', 'colore', 'Colore al passaggio (vuoto: quello del tema)', ''),
            ec('link', 'testo', 'Link (facoltativo)', ''),
            ec('link_testo', 'testo', 'Testo del link', '', 'contenuto', ['aiuto' => 'Vuoto: "Scopri di più".']),
        ]]),
    ec('contorni', 'interruttore', 'Contorni delle aree sempre visibili', true, 'contenuto', ['sezione' => 'Comportamento', 'aiuto' => 'Spento: le aree si vedono solo al passaggio e con il fuoco.']),
    ec('nomi', 'interruttore', 'Nomi delle aree sulla mappa', false, 'contenuto', ['sezione' => 'Comportamento']),
    ec('elenco_telefono', 'interruttore', 'Al telefono l\'elenco delle aree sotto la mappa', true, 'contenuto', ['sezione' => 'Comportamento']),
    ewx_col('area_colore', 'Colore delle aree', '--wf-acc', 'Aree'),
    ewx_col('area_nome', 'Colore dei nomi', '--wf-nome', 'Aree'),
    ...wf_stile_carta(' .wf-carta'),
    ex('foto_bordo', 'bordo', 'Bordo e angoli della mappa', [], 'stile', ['selettore' => ' .wf-mp-scena', 'sezione' => 'Mappa']),
], function (array $v, array $ctx): string {
    $id = wf_id($ctx);
    $tela = !empty($ctx['anteprima']);
    $img = wf_immagine($v['immagine'] ?? '');
    $esempio = $img === '';
    if ($esempio) $img = wf_asset('effetti-piantina.svg');
    $css = &$ctx['css'];
    $poli = $elenco = $nomi = $sbagliate = '';
    $voci = []; $tutti = [];
    foreach (array_slice(is_array($v['aree'] ?? null) ? array_values($v['aree']) : [], 0, WF_MAX_AREE) as $i => $a) {
        if (!is_array($a)) continue;
        $vert = wf_vertici($a['punti'] ?? '');
        $nome = wf_testo($a['nome'] ?? '', 120) ?: 'Area ' . ($i + 1);
        $tutti[$i] = $nome;
        if (!$vert) { $sbagliate .= ($sbagliate !== '' ? ', ' : '') . $nome; continue; }
        $n = count($voci) + 1;
        $col = trim((string)($a['colore'] ?? '')) !== '' && function_exists('editor_colore_css') ? editor_colore_css(editor_pulisci_colore($a['colore'])) : null;
        if ($col && is_array($css)) $css['d'][$ctx['sel'] . ' .wf-mp-a' . $n]['--wf-area'] = $col;
        $pts = implode(' ', array_map(fn($p) => wf_num($p[0]) . ',' . wf_num($p[1]), $vert));
        $poli .= '<a class="wf-mp-area wf-mp-a' . $n . '" href="#wf-mp-' . $id . '-' . $n . '" data-i="' . $i . '" aria-label="' . h($nome) . '"><polygon points="' . $pts . '"/></a>';
        [$cx, $cy] = wf_centro($vert);
        $nomi .= '<span class="wf-mp-nome" style="--x:' . wf_num($cx) . '%;--y:' . wf_num($cy) . '%" aria-hidden="true">' . h($nome) . '</span>';
        $elenco .= '<li id="wf-mp-' . $id . '-' . $n . '" class="wf-voce" data-i="' . $i . '"><span class="wf-voce-n" aria-hidden="true">' . $n . '</span>' . wf_voce_html(['titolo' => $nome] + $a) . '</li>';
        $voci[] = $i;
    }
    $nota = '';
    if ($tela) {
        $nota = '<p class="wf-nota-tela">' . ($esempio ? 'Piantina d\'esempio: scegli la tua in Contenuto, Immagine. ' : '') . 'Per disegnare un\'area sceglila qui sotto e fai clic sui suoi angoli; trascina gli angoli per spostarli.</p>';
        if ($sbagliate !== '') $nota .= '<p class="wf-nota-tela wf-avviso" role="status">Queste aree non escono perché gli angoli non si leggono (ne servono almeno tre, X,Y in percentuale): ' . h($sbagliate) . '.</p>';
    }
    return $nota . '<div class="wf wf-mappa' . ($tela ? ' wf-tela' : '') . (!empty($v['contorni']) ? ' wf-contorni' : '') . (!empty($v['elenco_telefono']) ? ' wf-elenco-tel' : '') . '" data-wf="mappa" id="wf-' . $id . '"' . ($tela ? ' data-nomi="' . h(json_encode($tutti, JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT)) . '"' : '') . '>'
        . '<div class="wf-mp-scena"><img class="wf-mp-foto" src="' . h($img) . '" alt="' . h(wf_testo($v['alt'] ?? '', 200)) . '" loading="lazy" decoding="async" draggable="false">'
        . ($poli !== '' ? '<svg class="wf-mp-aree" viewBox="0 0 100 100" preserveAspectRatio="none" role="group" aria-label="Aree della mappa">' . $poli . '</svg>' : '')
        . (!empty($v['nomi']) ? $nomi : '') . '</div>'
        . ($elenco !== '' ? '<ol class="wf-mp-elenco wf-elenco" aria-label="Le aree della mappa">' . $elenco . '</ol>' : ($tela ? '<div class="ed-vuoto">Aggiungi la prima area: Contenuto, Aree, + Aggiungi.</div>' : ''))
        . '</div>';
});
