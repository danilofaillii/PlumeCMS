<?php
/**
 * 3.0.0: i widget degli effetti (gruppo "Effetti" dell'editor). Capitolo del manuale tecnico: docs-sviluppo/3.0.0/effetti/tecnico.md.
 *
 *   immagine_punti     Immagine con punti: punti in percentuale sopra una foto, con titolo, testo, foto piccola e link
 *   testo_rivela       Testo che si rivela: le parole (o le righe) si accendono mentre la sezione scorre
 *   livelli_profondita Livelli in profondità: da 2 a 5 immagini che si muovono a velocità diverse, testo sopra con il velo
 *   foto_360           Foto a 360 gradi: panoramica equirettangolare girata con WebGL scritto qui (senza librerie)
 *   lente_prodotto     Lente sul prodotto: ingrandimento al passaggio e a tutto schermo con il pizzico
 *   mappa_cliccabile   Mappa cliccabile: un'immagine o un SVG con aree a poligono in percentuale (editor-widget-effetti-b.php)
 *
 * Regole comuni: tutto il contenuto è nell'HTML (senza JavaScript si legge, fermo); con "meno movimento" niente animazioni;
 * gli effetti usano solo transform e non spostano la pagina; foglio e script sito/assets/effetti.css ed effetti.js solo dove
 * c'è un widget (defer). Le immagini sono solo percorsi del sito (mai indirizzi esterni). Classi pubbliche wf-*.
 * Nella tela dell'editor (classe wf-tela) i punti e i vertici delle aree si trascinano: la tela manda al pannello il messaggio
 * {tipo:'campo'} descritto in docs-sviluppo/3.0.0/effetti/serve-al-nucleo.md; senza quell'aggancio X e Y si scrivono a mano.
 */

const WF_ASSET = ['css' => ['effetti.css'], 'js' => ['effetti.js']];
const WF_MAX_PUNTI = 30;
const WF_MAX_AREE = 30;
const WF_360_PESO_MAX = 8 * 1024 * 1024;   // oltre, al telefono la foto può non aprirsi
const WF_360_LATO_MAX = 8192;              // oltre, molte schede grafiche non la caricano intera (lo script la riduce)

/** L'indirizzo di un file d'esempio di sito/assets/. */
function wf_asset(string $f): string {
    return function_exists('sito_versione_asset') ? sito_versione_asset($f) : cms_base() . '/sito/assets/' . $f;
}

/** L'indirizzo di un'immagine del sito, oppure '' (niente indirizzi esterni né caratteri che escono dall'attributo). */
function wf_immagine($u): string {
    $u = trim(is_scalar($u) ? (string)$u : '');
    // anche %2e%2e: il browser lo legge come .. e uscirebbe dalla cartella
    if ($u === '' || strlen($u) > 500 || str_contains(rawurldecode($u), '..') || preg_match('~[\s"\'<>()\\\\`]~', $u)) return '';
    if (str_starts_with($u, '/') && !str_starts_with($u, '//')) return $u;
    foreach ([function_exists('cms_uploads_url') ? cms_uploads_url() : '', defined('SITO_URL') ? (string)SITO_URL : ''] as $base) {
        if (preg_match('~^https?://[^/]+~', $base) && str_starts_with($u, rtrim($base, '/') . '/')) return $u;
    }
    return '';
}

/** Un testo corto: stringa, senza a capo, al massimo $max caratteri. */
function wf_testo($x, int $max = 200): string {
    return mb_substr(trim(str_replace(["\r", "\n", "\t"], ' ', is_scalar($x) ? (string)$x : '')), 0, $max);
}

/** Un testo lungo (a capo tenuti), al massimo $max caratteri. */
function wf_lungo($x, int $max = 1500): string {
    return mb_substr(trim(str_replace("\r", '', is_scalar($x) ? (string)$x : '')), 0, $max);
}

/** Una coordinata in percentuale fra 0 e 100, con un decimale. */
function wf_perc($x, float $pred = 50): float {
    $n = is_numeric($x) ? (float)$x : $pred;
    if (!is_finite($n)) $n = $pred;
    return round(max(0, min(100, $n)), 1);
}

/** Un numero per il CSS (punto come separatore, niente esponenti). */
function wf_num(float $n): string {
    return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
}

/** L'id del widget, sicuro per gli attributi. */
function wf_id(array $ctx): string {
    return preg_match('/^[a-z0-9]{1,12}$/', (string)($ctx['id'] ?? '')) ? (string)$ctx['id'] : 'x' . substr(md5(serialize($ctx['sel'] ?? '')), 0, 6);
}

/** Il file sul disco di un'immagine caricata nei Media, oppure '' (per il peso della foto a 360 gradi). */
function wf_file_media(string $u): string {
    if (!function_exists('cms_uploads_url') || !function_exists('cms_uploads_dir')) return '';
    $base = cms_uploads_url();
    $p = (string)(parse_url($u, PHP_URL_PATH) ?? '');
    $bp = (string)(parse_url($base, PHP_URL_PATH) ?? $base);
    if ($bp === '' || !str_starts_with($p, rtrim($bp, '/') . '/')) return '';
    $rel = rawurldecode(substr($p, strlen(rtrim($bp, '/'))));
    if (str_contains($rel, '..')) return '';
    $f = cms_uploads_dir() . $rel;
    return is_file($f) ? $f : '';
}

/** Un link scritto a mano, passato da editor_link_sicuro(). */
function wf_link($x): string {
    return editor_link_sicuro(is_array($x) ? (string)($x['url'] ?? '') : (is_scalar($x) ? (string)$x : ''));
}

function wf_registra(string $tipo, string $etichetta, string $icona, array $controlli, callable $disegna): void {
    editor_registra_widget($tipo, ['etichetta' => $etichetta, 'icona' => (function_exists('icona_svg') ? icona_svg($icona) : '') ?: '*', 'gruppo' => 'Effetti', 'controlli' => array_values(array_filter($controlli))], $disegna);
    editor_registra_asset($tipo, WF_ASSET);
}

/** Lo stile della carta che si apre (punti e aree): sfondo, testo, titolo, bordo, ombra. */
function wf_stile_carta(string $sel): array {
    return [
        ewx_col('carta_sfondo', 'Sfondo della carta', '--wf-carta', 'Carta che si apre'),
        ewx_col('carta_testo', 'Colore del testo', '--wf-carta-t', 'Carta che si apre'),
        ewx_tip('carta_titolo_tip', 'Tipografia del titolo', $sel . ' .wf-c-titolo', 'Carta che si apre'),
        ewx_tip('carta_testo_tip', 'Tipografia del testo', $sel . ' .wf-c-testo', 'Carta che si apre'),
        ex('carta_bordo', 'bordo', 'Bordo e angoli', [], 'stile', ['selettore' => $sel, 'sezione' => 'Carta che si apre']),
        ex('carta_ombra', 'ombra', 'Ombra', [], 'stile', ['selettore' => $sel, 'sezione' => 'Carta che si apre']),
    ];
}

/** Il contenuto di una voce (punto o area): titolo, foto piccola, testo, link. Lo stesso HTML nell'elenco e nella carta. */
function wf_voce_html(array $x, string $livello = 'h3'): string {
    $foto = wf_immagine($x['foto'] ?? '');
    $link = wf_link($x['link'] ?? '');
    $lt = wf_testo($x['link_testo'] ?? '', 60) ?: 'Scopri di più';
    return ($foto !== '' ? '<img class="wf-c-foto" src="' . h($foto) . '" alt="' . h(wf_testo($x['foto_alt'] ?? '', 200)) . '" loading="lazy" decoding="async">' : '')
        . '<div class="wf-c-corpo">'
        . (wf_testo($x['titolo'] ?? '', 120) !== '' ? '<' . $livello . ' class="wf-c-titolo">' . h(wf_testo($x['titolo'], 120)) . '</' . $livello . '>' : '')
        . (wf_lungo($x['testo'] ?? '') !== '' ? '<div class="wf-c-testo">' . editor_paragrafi(wf_lungo($x['testo'])) . '</div>' : '')
        . ($link !== '' ? '<a class="wf-c-link" href="' . h($link) . '">' . h($lt) . ' <span aria-hidden="true">&rarr;</span></a>' : '')
        . '</div>';
}

// ======================================================================================================================
// 1. Immagine con punti
// ======================================================================================================================

const WF_ICONE_PUNTO = ['piu' => 'Più', 'info' => 'Informazione', 'pin' => 'Segnaposto', 'stella' => 'Stella', 'occhio' => 'Occhio', 'cerca' => 'Lente'];

$wfPuntiPred = [
    ['x' => 20.5, 'y' => 30, 'titolo' => 'La lampada', 'testo' => 'Luce calda e regolabile: la scrivania resta comoda anche la sera.', 'foto' => '', 'foto_alt' => '', 'link' => '', 'link_testo' => ''],
    ['x' => 47.5, 'y' => 42, 'titolo' => 'Lo schermo', 'testo' => 'Qui scrivi, trascini i blocchi e vedi subito il sito come lo vedrà chi visita.', 'foto' => '', 'foto_alt' => '', 'link' => '/funzionalita/', 'link_testo' => 'Guarda cosa sa fare'],
    ['x' => 77.5, 'y' => 47, 'titolo' => 'La pianta', 'testo' => 'Un tocco di verde. Ogni punto può avere un titolo, un testo, una foto piccola e un link.', 'foto' => '', 'foto_alt' => '', 'link' => '', 'link_testo' => ''],
];

wf_registra('immagine_punti', 'Immagine con punti', 'pin', [
    ec('immagine', 'immagine', 'Immagine', '', 'contenuto', ['aiuto' => 'Vuota: la foto d\'esempio, per provare i punti.']),
    ec('alt', 'testo', 'Testo alternativo dell\'immagine', 'Una scrivania con la lampada, lo schermo e una pianta', 'contenuto', ['aiuto' => 'Cosa si vede nella foto, per chi non vede e per Google.']),
    ec('punti', 'ripetitore', 'Punti', $wfPuntiPred, 'contenuto', ['max_voci' => WF_MAX_PUNTI, 'titolo_voce' => 'titolo',
        'aiuto' => 'Fino a ' . WF_MAX_PUNTI . ' punti. Nella tela trascina il punto dove vuoi; oppure scrivi X (da sinistra) e Y (dall\'alto) in percentuale.',
        'campi' => [
            ec('x', 'numero', 'X: da sinistra (%)', 50, 'contenuto', ['min' => 0, 'max' => 100, 'passo' => 0.1]),
            ec('y', 'numero', 'Y: dall\'alto (%)', 50, 'contenuto', ['min' => 0, 'max' => 100, 'passo' => 0.1]),
            ec('titolo', 'testo', 'Titolo', 'Punto'),
            ec('testo', 'testolungo', 'Testo', ''),
            ec('foto', 'immagine', 'Foto piccola (facoltativa)', ''),
            ec('foto_alt', 'testo', 'Testo alternativo della foto piccola', ''),
            ec('link', 'testo', 'Link (facoltativo)', ''),
            ec('link_testo', 'testo', 'Testo del link', '', 'contenuto', ['aiuto' => 'Vuoto: "Scopri di più".']),
        ]]),
    ec('apertura', 'scelta', 'La carta si apre', 'clic', 'contenuto', ['sezione' => 'Comportamento', 'opzioni' => ['clic' => 'Al clic (o con Invio)', 'passaggio' => 'Al passaggio del mouse (e con il fuoco della tastiera)']]),
    ec('segno', 'scelta', 'Segno dei punti', 'numero', 'contenuto', ['sezione' => 'Comportamento', 'opzioni' => ['numero' => 'Numeri', 'icona' => 'Un\'icona']]),
    ec('icona', 'scelta', 'Icona', 'piu', 'contenuto', ['sezione' => 'Comportamento', 'opzioni' => WF_ICONE_PUNTO, 'condizione' => ['segno' => 'icona']]),
    ec('pulsa', 'interruttore', 'I punti pulsano piano', true, 'contenuto', ['sezione' => 'Comportamento', 'aiuto' => 'Per chi chiede meno movimento restano fermi.']),
    ec('elenco_telefono', 'interruttore', 'Al telefono l\'elenco dei punti sotto la foto', true, 'contenuto', ['sezione' => 'Comportamento',
        'aiuto' => 'Sotto 640 px i punti sono piccoli: l\'elenco numerato li rende leggibili. Senza JavaScript l\'elenco c\'è sempre.']),
    ewx_col('punto_colore', 'Colore dei punti', '--wf-acc', 'Punti', true),
    ewx_col('punto_segno', 'Colore del numero o dell\'icona', '--wf-acc-t', 'Punti'),
    ewx_var('punto_misura', 'Misura dei punti', '--wf-pt', 'Punti', ['d' => ['v' => 34, 'u' => 'px']]),
    ...wf_stile_carta(' .wf-carta'),
    ex('foto_bordo', 'bordo', 'Bordo e angoli della foto', [], 'stile', ['selettore' => ' .wf-pt-scena', 'sezione' => 'Foto']),
], function (array $v, array $ctx): string {
    $id = wf_id($ctx);
    $tela = !empty($ctx['anteprima']);
    $img = wf_immagine($v['immagine'] ?? '');
    $esempio = $img === '';
    if ($esempio) $img = wf_asset('effetti-scrivania.jpg');
    $punti = [];
    foreach (array_slice(is_array($v['punti'] ?? null) ? array_values($v['punti']) : [], 0, WF_MAX_PUNTI) as $p) {
        if (!is_array($p)) continue;
        $p['x'] = wf_perc($p['x'] ?? 50); $p['y'] = wf_perc($p['y'] ?? 50);
        $p['titolo'] = wf_testo($p['titolo'] ?? '', 120);
        $punti[] = $p;
    }
    $apri = ($v['apertura'] ?? '') === 'passaggio' ? 'passaggio' : 'clic';
    $icona = ($v['segno'] ?? '') === 'icona' ? (isset(WF_ICONE_PUNTO[$v['icona'] ?? '']) ? (string)$v['icona'] : 'piu') : '';
    $segni = $elenco = '';
    foreach ($punti as $i => $p) {
        $n = $i + 1;
        $nome = $p['titolo'] !== '' ? $p['titolo'] : 'Punto ' . $n;
        $dentro = $icona !== '' ? icona_svg($icona) : '<span aria-hidden="true">' . $n . '</span>';
        $segni .= '<a class="wf-pt-segno" href="#wf-pt-' . $id . '-' . $n . '" data-i="' . $i . '" style="--x:' . wf_num($p['x']) . '%;--y:' . wf_num($p['y']) . '%">'
            . $dentro . '<span class="sr-solo">' . h($n . '. ' . $nome) . '</span></a>';
        $elenco .= '<li id="wf-pt-' . $id . '-' . $n . '" class="wf-voce" data-i="' . $i . '"><span class="wf-voce-n" aria-hidden="true">' . ($icona !== '' ? icona_svg($icona) : $n) . '</span>' . wf_voce_html($p) . '</li>';
    }
    return ($tela && $esempio ? '<p class="wf-nota-tela">Foto d\'esempio: scegli la tua in Contenuto, Immagine. Trascina i punti nella tela per spostarli.</p>' : ($tela && $punti ? '<p class="wf-nota-tela">Trascina i punti per spostarli, oppure scrivi X e Y nei campi del punto.</p>' : ''))
        . '<div class="wf wf-punti' . ($tela ? ' wf-tela' : '') . (!empty($v['pulsa']) ? ' wf-pulsa' : '') . (!empty($v['elenco_telefono']) ? ' wf-elenco-tel' : '') . '" data-wf="punti" data-apri="' . $apri . '" id="wf-' . $id . '">'
        . '<div class="wf-pt-scena"><img class="wf-pt-foto" src="' . h($img) . '" alt="' . h(wf_testo($v['alt'] ?? '', 200)) . '" loading="lazy" decoding="async" draggable="false">'
        . ($segni !== '' ? '<div class="wf-pt-segni">' . $segni . '</div>' : '') . '</div>'
        . ($elenco !== '' ? '<ol class="wf-pt-elenco wf-elenco" aria-label="I punti della foto">' . $elenco . '</ol>' : ($tela ? '<div class="ed-vuoto">Aggiungi il primo punto: Contenuto, Punti, + Aggiungi.</div>' : ''))
        . '</div>';
});

// ======================================================================================================================
// 2. Testo che si rivela
// ======================================================================================================================

/** Le parole del testo, ognuna in uno <span>: il testo resta intero nell'HTML. *parole* hanno la classe d'evidenza. */
function wf_rivela_parole(string $t): string {
    $out = [];
    foreach (preg_split('/\n\s*\n/', $t) as $par) {
        $pezzi = preg_split('/(\*[^*]+\*)/u', trim($par), -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $par_out = [];
        foreach ($pezzi as $pz) {
            $em = strlen($pz) > 2 && $pz[0] === '*' && substr($pz, -1) === '*';
            if ($em) $pz = substr($pz, 1, -1);
            foreach (preg_split('/\s+/u', trim($pz), -1, PREG_SPLIT_NO_EMPTY) as $p) $par_out[] = '<span class="wf-rv-p' . ($em ? ' wf-rv-em' : '') . '">' . h($p) . '</span>';
        }
        if ($par_out) $out[] = implode(' ', $par_out);
    }
    return implode('<br><br>', $out);
}

wf_registra('testo_rivela', 'Testo che si rivela', 'scintille', [
    ec('testo', 'testolungo', 'Testo', 'Un sito leggero si scrive in fretta, si apre subito e si legge bene anche dal telefono. *Il resto lo fa plumeCMS.*', 'contenuto',
        ['aiuto' => 'Una frase o un paragrafo. Tra *asterischi* la parte con il colore d\'evidenza. Una riga vuota fa un a capo.']),
    ec('livello', 'scelta', 'Tipo di testo', 'p', 'contenuto', ['opzioni' => ['p' => 'Paragrafo', 'h2' => 'Titolo H2', 'h3' => 'Titolo H3']]),
    ec('modo', 'scelta', 'Si accende', 'parola', 'contenuto', ['sezione' => 'Comportamento', 'opzioni' => ['parola' => 'Parola per parola', 'riga' => 'Riga per riga']]),
    ec('ritmo', 'scelta', 'Quanto scorrere', 'normale', 'contenuto', ['sezione' => 'Comportamento', 'opzioni' => ['breve' => 'Poco: si accende in fretta', 'normale' => 'Normale', 'lungo' => 'Tanto: si accende piano']]),
    ewx_allinea('allineamento', 'Comportamento'),
    ewx_col('colore_spento', 'Colore delle parole ancora spente', '--wf-spento', 'Colori'),
    ewx_col('colore_acceso', 'Colore delle parole accese', '--wf-acceso', 'Colori'),
    ewx_col('colore_evidenza', 'Colore della parte tra asterischi (vuoto: il gradiente del tema)', '--wf-evid', 'Colori'),
    ewx_tip('testo_tip', 'Tipografia', ' .wf-rv-testo', 'Testo'),
    ewx_var('larghezza_testo', 'Larghezza massima del testo', '--wf-rv-max', 'Testo'),
], function (array $v, array $ctx): string {
    $t = wf_lungo($v['testo'] ?? '', 2000);
    if ($t === '') return !empty($ctx['anteprima']) ? '<div class="ed-vuoto">Scrivi il testo da rivelare: Contenuto, Testo.</div>' : '';
    $tag = in_array($v['livello'] ?? '', ['p', 'h2', 'h3'], true) ? $v['livello'] : 'p';
    $ritmo = ['breve' => '0.6', 'normale' => '1', 'lungo' => '1.6'][(string)($v['ritmo'] ?? 'normale')] ?? '1';
    $tela = !empty($ctx['anteprima']);
    return ($tela ? '<p class="wf-nota-tela">Testo che si rivela: nella tela si vede acceso; l\'effetto si vede sul sito, scorrendo la pagina.</p>' : '')
        . '<div class="wf wf-rivela' . ($tela ? ' wf-tela' : '') . '" data-wf="rivela" data-modo="' . (($v['modo'] ?? '') === 'riga' ? 'riga' : 'parola') . '" data-ritmo="' . $ritmo . '">'
        . '<' . $tag . ' class="wf-rv-testo">' . wf_rivela_parole($t) . '</' . $tag . '></div>';
});

// ======================================================================================================================
// 3. Livelli in profondità
// ======================================================================================================================

$wfLivelliPred = [
    ['immagine' => '', 'alt' => '', 'velocita' => 10, 'adatta' => 'copri'],
    ['immagine' => '', 'alt' => '', 'velocita' => 35, 'adatta' => 'copri'],
    ['immagine' => '', 'alt' => '', 'velocita' => 70, 'adatta' => 'copri'],
];

wf_registra('livelli_profondita', 'Livelli in profondità', 'livelli', [
    ec('livelli', 'ripetitore', 'Livelli (dal più lontano al più vicino)', $wfLivelliPred, 'contenuto', ['max_voci' => 5, 'titolo_voce' => 'alt',
        'aiuto' => 'Da 2 a 5 immagini una sopra l\'altra: le PNG trasparenti lasciano vedere quelle dietro. Un livello senza immagine usa quella d\'esempio.',
        'campi' => [
            ec('immagine', 'immagine', 'Immagine', ''),
            ec('alt', 'testo', 'Testo alternativo (vuoto: immagine di sfondo)', ''),
            ec('velocita', 'numero', 'Velocità (0 fermo, 100 il più veloce)', 30, 'contenuto', ['min' => -100, 'max' => 100]),
            ec('adatta', 'scelta', 'Adatta', 'copri', 'contenuto', ['opzioni' => ['copri' => 'Copre tutto lo spazio', 'contieni' => 'Intera, senza tagli']]),
        ]]),
    ec('occhiello', 'testo', 'Occhiello', 'Effetto profondità', 'contenuto', ['sezione' => 'Testo sopra']),
    ec('titolo', 'testo', 'Titolo', 'Il tuo sito, *leggero* come una piuma.', 'contenuto', ['sezione' => 'Testo sopra', 'aiuto' => 'Tra *asterischi* la parte con il gradiente.']),
    ewx_livello('h2', 'Livello del titolo'),
    ec('testo', 'testolungo', 'Testo', 'Scorri la pagina: le montagne vicine corrono, quelle lontane restano quasi ferme.', 'contenuto', ['sezione' => 'Testo sopra']),
    ec('pulsante', 'testo', 'Pulsante', '', 'contenuto', ['sezione' => 'Testo sopra', 'aiuto' => 'Vuoto: niente pulsante.']),
    ec('pulsante_link', 'testo', 'Link del pulsante', '', 'contenuto', ['sezione' => 'Testo sopra']),
    ec('movimento', 'scelta', 'Si muovono', 'scorrimento', 'contenuto', ['sezione' => 'Movimento', 'opzioni' => ['scorrimento' => 'Quando la pagina scorre', 'mouse' => 'Seguendo il mouse', 'entrambi' => 'Tutti e due']]),
    ec('intensita', 'numero', 'Intensità del movimento', 50, 'contenuto', ['sezione' => 'Movimento', 'min' => 0, 'max' => 100]),
    ex('altezza', 'misura', 'Altezza', ['d' => ['v' => 70, 'u' => 'vh'], 'm' => ['v' => 460, 'u' => 'px']], 'stile', ['selettore' => ' .wf-livelli', 'proprieta' => 'height', 'sezione' => 'Riquadro', 'responsive' => true, 'unita' => ['px', 'vh'], 'intervalli' => ['px' => [200, 1400, 10], 'vh' => [20, 100, 1]]]),
    ewx_col('velo_colore', 'Colore del velo sopra le immagini', '--wf-velo', 'Velo'),
    ec('velo_forza', 'numero', 'Forza del velo (%)', 35, 'stile', ['min' => 0, 'max' => 90, 'sezione' => 'Velo']),
    ewx_allinea('allineamento', 'Testo sopra', 'center'),
    ewx_col('testo_colore', 'Colore del testo', '--wf-lv-t', 'Testo'),
    ewx_tip('occhiello_tip', 'Tipografia dell\'occhiello', ' .occhiello', 'Testo'),
    ewx_tip('titolo_tip', 'Tipografia del titolo', ' .wf-lv-titolo', 'Testo'),
    ewx_tip('testo_tip', 'Tipografia del testo', ' .wf-lv-lead', 'Testo'),
    ex('bordo', 'bordo', 'Bordo e angoli', [], 'stile', ['selettore' => ' .wf-livelli', 'sezione' => 'Riquadro']),
], function (array $v, array $ctx): string {
    $tela = !empty($ctx['anteprima']);
    $livelli = array_slice(is_array($v['livelli'] ?? null) ? array_values(array_filter($v['livelli'], 'is_array')) : [], 0, 5);
    if (!$livelli) return $tela ? '<div class="ed-vuoto">Aggiungi almeno due livelli: Contenuto, Livelli, + Aggiungi.</div>' : '';
    $intens = max(0, min(100, (int)($v['intensita'] ?? 50)));
    $strati = '';
    $esempi = ['effetti-livello-1.svg', 'effetti-livello-2.svg', 'effetti-livello-3.svg'];
    foreach ($livelli as $i => $l) {
        $img = wf_immagine($l['immagine'] ?? '');
        if ($img === '') $img = wf_asset($esempi[min($i, 2)]);
        $vel = max(-100, min(100, (int)($l['velocita'] ?? 30)));
        $alt = wf_testo($l['alt'] ?? '', 200);
        $strati .= '<img class="wf-lv-s' . (($l['adatta'] ?? '') === 'contieni' ? ' wf-lv-contieni' : '') . '" src="' . h($img) . '" alt="' . h($alt) . '" data-v="' . $vel . '" style="z-index:' . ($i + 1) . '" loading="lazy" decoding="async" draggable="false">';
    }
    $css = &$ctx['css'];
    if (is_array($css)) $css['d'][$ctx['sel']]['--wf-velo-a'] = wf_num(max(0, min(90, (float)($v['velo_forza'] ?? 35))) / 100);
    $moto = in_array($v['movimento'] ?? '', ['scorrimento', 'mouse', 'entrambi'], true) ? $v['movimento'] : 'scorrimento';
    $tag = ewx_tag($v, 'h2');
    $occ = wf_testo($v['occhiello'] ?? '', 120); $tit = wf_testo($v['titolo'] ?? '', 200); $tx = wf_lungo($v['testo'] ?? '', 1200);
    $pul = wf_testo($v['pulsante'] ?? '', 60); $pl = wf_link($v['pulsante_link'] ?? '');
    $testo = ($occ !== '' ? '<span class="occhiello">' . h($occ) . '</span>' : '')
        . ($tit !== '' ? "<$tag class=\"wf-lv-titolo\">" . editor_evidenza($tit) . "</$tag>" : '')
        . ($tx !== '' ? '<div class="wf-lv-lead">' . editor_paragrafi($tx) . '</div>' : '')
        . ($pul !== '' ? '<div class="azioni wf-lv-azioni"><a class="btn btn-viola" href="' . h($pl ?: '#') . '">' . h($pul) . '</a></div>' : '');
    return ($tela ? '<p class="wf-nota-tela">Livelli in profondità: nella tela le immagini restano ferme; il movimento si vede sul sito.</p>' : '')
        . '<div class="wf wf-livelli' . ($tela ? ' wf-tela' : '') . '" data-wf="livelli" data-moto="' . $moto . '" data-forza="' . $intens . '">'
        . '<div class="wf-lv-strati">' . $strati . '</div><div class="wf-lv-velo" aria-hidden="true"></div>'
        . ($testo !== '' ? '<div class="wf-lv-testo">' . $testo . '</div>' : '') . '</div>';
});

// ======================================================================================================================
// 4. Foto a 360 gradi
// ======================================================================================================================

wf_registra('foto_360', 'Foto a 360 gradi', 'globo', [
    ec('immagine', 'immagine', 'Panoramica a 360 gradi', '', 'contenuto', ['aiuto' => 'Una foto "equirettangolare", larga il doppio dell\'alta (per esempio 6000 x 3000), come la fanno le fotocamere a 360 gradi e i telefoni in modalità sfera. Vuota: la panoramica d\'esempio. Meglio sotto 8 MB.']),
    ec('alt', 'testo', 'Cosa si vede', 'Panorama notturno con le montagne e la luna, a 360 gradi', 'contenuto', ['aiuto' => 'Per chi non vede la foto e per Google.']),
    ec('direzione', 'numero', 'Da dove si comincia a guardare (gradi)', 0, 'contenuto', ['min' => 0, 'max' => 359, 'sezione' => 'Vista']),
    ec('zoom', 'numero', 'Ampiezza della vista all\'inizio (gradi)', 90, 'contenuto', ['min' => 40, 'max' => 110, 'sezione' => 'Vista', 'aiuto' => 'Più basso: più vicino.']),
    ec('gira_sola', 'interruttore', 'Gira piano da sola finché nessuno la tocca', false, 'contenuto', ['sezione' => 'Vista', 'aiuto' => 'Per chi chiede meno movimento resta ferma.']),
    ec('pulsanti', 'interruttore', 'Pulsanti per girare, ingrandire e a tutto schermo', true, 'contenuto', ['sezione' => 'Vista']),
    ex('altezza', 'misura', 'Altezza', ['d' => ['v' => 520, 'u' => 'px'], 'm' => ['v' => 360, 'u' => 'px']], 'stile', ['selettore' => ' .wf-360', 'proprieta' => 'height', 'sezione' => 'Riquadro', 'responsive' => true, 'unita' => ['px', 'vh'], 'intervalli' => ['px' => [200, 1200, 10], 'vh' => [20, 100, 1]]]),
    ewx_col('pulsanti_sfondo', 'Sfondo dei pulsanti', '--wf-btn', 'Pulsanti'),
    ewx_col('pulsanti_colore', 'Colore delle icone dei pulsanti', '--wf-btn-t', 'Pulsanti'),
    ex('bordo', 'bordo', 'Bordo e angoli', [], 'stile', ['selettore' => ' .wf-360', 'sezione' => 'Riquadro']),
], function (array $v, array $ctx): string {
    $tela = !empty($ctx['anteprima']);
    $img = wf_immagine($v['immagine'] ?? '');
    $avviso = '';
    if ($img === '') $img = wf_asset('effetti-panorama.jpg');
    elseif ($tela && ($f = wf_file_media($img)) !== '') {
        $peso = (int)@filesize($f);
        $dim = @getimagesize($f) ?: [0, 0];
        if ($peso > WF_360_PESO_MAX) $avviso = 'La foto pesa ' . number_format($peso / 1048576, 1, ',', '') . ' MB: al telefono può non aprirsi. Caricane una più leggera (una larghezza di 6000-8000 pixel basta).';
        elseif ($dim[0] > WF_360_LATO_MAX) $avviso = 'La foto è larga ' . $dim[0] . ' pixel: molti telefoni la ridurranno. Una larghezza di 6000-8000 pixel basta.';
        if ($dim[0] > 0 && $dim[1] > 0 && abs($dim[0] / $dim[1] - 2) > 0.15) $avviso .= ($avviso !== '' ? ' ' : '') . 'Non sembra una foto a 360 gradi: deve essere larga il doppio dell\'alta (ora ' . $dim[0] . ' x ' . $dim[1] . ').';
    }
    $alt = wf_testo($v['alt'] ?? '', 200) ?: 'Foto a 360 gradi';
    $dir = max(0, min(359, (int)($v['direzione'] ?? 0)));
    $zoom = max(40, min(110, (int)($v['zoom'] ?? 90)));
    $btn = !empty($v['pulsanti']) ? '<div class="wf-360-btn" hidden>'
        . '<button type="button" data-az="sinistra" aria-label="Gira a sinistra">' . icona_svg('freccia-sinistra') . '</button>'
        . '<button type="button" data-az="destra" aria-label="Gira a destra">' . icona_svg('freccia-destra') . '</button>'
        . '<button type="button" data-az="piu" aria-label="Avvicina">' . icona_svg('piu') . '</button>'
        . '<button type="button" data-az="meno" aria-label="Allontana">' . icona_svg('meno') . '</button>'
        . '<button type="button" data-az="schermo" aria-label="A tutto schermo" aria-pressed="false">' . icona_svg('espandi') . '</button></div>' : '';
    return ($avviso !== '' ? '<p class="wf-nota-tela wf-avviso" role="status">' . h($avviso) . '</p>' : '')
        . '<div class="wf wf-360' . ($tela ? ' wf-tela' : '') . (!empty($v['gira_sola']) ? ' wf-gira' : '') . '" data-wf="360" data-dir="' . $dir . '" data-zoom="' . $zoom . '">'
        . '<div class="wf-360-piatta" tabindex="0" role="region" aria-label="' . h($alt) . ': foto panoramica, scorri di lato per vederla tutta">'
        . '<img src="' . h($img) . '" alt="' . h($alt) . '" loading="lazy" decoding="async" draggable="false"></div>'
        . $btn . '<p class="wf-360-aiuto" hidden>Trascina per guardarti intorno. Con la tastiera: frecce per girare, + e - per avvicinare.</p></div>';
});

// ======================================================================================================================
// 5. Lente sul prodotto
// ======================================================================================================================

wf_registra('lente_prodotto', 'Lente sul prodotto', 'zoom-piu', [
    ec('immagine', 'immagine', 'Foto del prodotto', '', 'contenuto', ['aiuto' => 'Carica la foto più grande che hai: la lente usa quella. Vuota: la foto d\'esempio.']),
    ec('alt', 'testo', 'Testo alternativo', 'Una scrivania con lo schermo, la lampada e una pianta', 'contenuto'),
    ec('didascalia', 'testo', 'Didascalia (facoltativa)', '', 'contenuto'),
    ec('altre', 'ripetitore', 'Altre foto (miniature sotto)', [], 'contenuto', ['max_voci' => 8, 'titolo_voce' => 'alt',
        'aiuto' => 'Facoltative, fino a 8: un clic sulla miniatura cambia la foto grande.',
        'campi' => [ec('immagine', 'immagine', 'Foto', ''), ec('alt', 'testo', 'Testo alternativo', '')]]),
    ec('modo', 'scelta', 'Al passaggio del mouse', 'lente', 'contenuto', ['sezione' => 'Lente', 'opzioni' => ['lente' => 'Una lente rotonda sopra la foto', 'riquadro' => 'Un riquadro ingrandito accanto alla foto', 'nessuno' => 'Niente, solo a tutto schermo']]),
    ec('ingrandimento', 'numero', 'Ingrandimento', 2.5, 'contenuto', ['sezione' => 'Lente', 'min' => 1.5, 'max' => 5, 'passo' => 0.5]),
    ec('misura_lente', 'numero', 'Misura della lente (px)', 180, 'contenuto', ['sezione' => 'Lente', 'min' => 100, 'max' => 320, 'condizione' => ['modo' => 'lente']]),
    ec('schermo', 'interruttore', 'Al clic la foto a tutto schermo (con il pizzico al telefono)', true, 'contenuto', ['sezione' => 'Lente']),
    ewx_col('lente_bordo', 'Colore del bordo della lente', '--wf-acc', 'Lente'),
    ex('foto_bordo', 'bordo', 'Bordo e angoli della foto', [], 'stile', ['selettore' => ' .wf-ln-scena', 'sezione' => 'Foto']),
    ewx_tip('didascalia_tip', 'Tipografia della didascalia', ' .wf-ln-didascalia', 'Foto'),
], function (array $v, array $ctx): string {
    $tela = !empty($ctx['anteprima']);
    $img = wf_immagine($v['immagine'] ?? '');
    if ($img === '') $img = wf_asset('effetti-scrivania.jpg');
    $alt = wf_testo($v['alt'] ?? '', 200);
    $modo = in_array($v['modo'] ?? '', ['lente', 'riquadro', 'nessuno'], true) ? $v['modo'] : 'lente';
    $zoom = max(1.5, min(5, (float)($v['ingrandimento'] ?? 2.5)));
    $ml = max(100, min(320, (int)($v['misura_lente'] ?? 180)));
    $schermo = !empty($v['schermo']);
    $mini = '';
    $altre = array_values(array_filter(array_map(fn($x) => is_array($x) ? ['i' => wf_immagine($x['immagine'] ?? ''), 'a' => wf_testo($x['alt'] ?? '', 200)] : null, array_slice((array)($v['altre'] ?? []), 0, 8)), fn($x) => $x && $x['i'] !== ''));
    if ($altre) {
        array_unshift($altre, ['i' => $img, 'a' => $alt]);
        foreach ($altre as $k => $x) $mini .= '<li><a class="wf-ln-mini" href="' . h($x['i']) . '"' . ($k === 0 ? ' aria-current="true"' : '') . '><img src="' . h($x['i']) . '" alt="' . h($x['a'] !== '' ? $x['a'] : 'Foto ' . ($k + 1)) . '" loading="lazy" decoding="async"></a></li>';
        $mini = '<ul class="wf-ln-miniature" aria-label="Altre foto">' . $mini . '</ul>';
    }
    $did = wf_testo($v['didascalia'] ?? '', 200);
    // Senza JavaScript la foto è un link all'originale (la misura più grande); con lo script il clic apre il tutto schermo.
    return '<figure class="wf wf-lente' . ($tela ? ' wf-tela' : '') . '" data-wf="lente" data-wf-lente data-modo="' . $modo . '" data-zoom="' . wf_num($zoom) . '" style="--wf-ln:' . $ml . 'px"' . ($schermo ? ' data-schermo' : '') . '>'
        . '<div class="wf-ln-quadro">'
        . ($schermo ? '<a class="wf-ln-scena" href="' . h($img) . '" aria-label="Apri la foto a tutto schermo: ' . h($alt !== '' ? $alt : 'foto del prodotto') . '">' : '<div class="wf-ln-scena">')
        . '<img class="wf-ln-foto" src="' . h($img) . '" alt="' . h($alt) . '" loading="lazy" decoding="async" draggable="false">'
        . ($schermo ? '<span class="wf-ln-icona" aria-hidden="true">' . icona_svg('espandi') . '</span></a>' : '</div>')
        . ($modo === 'riquadro' ? '<div class="wf-ln-riquadro" aria-hidden="true" hidden></div>' : '') . '</div>'
        . $mini . ($did !== '' ? '<figcaption class="wf-ln-didascalia">' . h($did) . '</figcaption>' : '') . '</figure>';
});
// La lente a tutto schermo anche per altri widget che mettono data-wf-lente sul loro contenitore (Galleria, Vetrina: vedi
// docs-sviluppo/3.0.0/effetti/serve-al-nucleo.md). Il segno carica foglio e script anche senza un widget degli effetti.
editor_registra_asset('wf_lente_segno', WF_ASSET + ['segno' => 'data-wf-lente']);

require_once __DIR__ . '/editor-widget-effetti-b.php';
