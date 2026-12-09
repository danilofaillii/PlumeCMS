<?php
/**
 * 3.5.0: due widget per cercare e filtrare gli articoli, nel gruppo "Dal sito" della tavolozza. Manuale tecnico, capitolo 88.
 *
 *   cerca_articoli    Cerca negli articoli: mentre si scrive, sotto la casella gli articoli che corrispondono (titolo, riassunto,
 *                     categorie, tag), con la parte trovata evidenziata, frecce, Invio, Esc e "Vedi tutti i risultati".
 *                     Senza JavaScript è un modulo di ricerca normale verso la ricerca del sito (/?s=parola).
 *   filtro_categorie  Pulsanti delle categorie: Tutte + una per categoria (o solo quelle scelte), che filtrano una Griglia di
 *                     articoli o un Ultimi articoli (3.5.1) della stessa pagina senza ricaricare; la scelta resta nell'indirizzo (?cat=slug). Senza
 *                     JavaScript sono link alle pagine delle categorie.
 *
 * I dati arrivano da api/articoli.php (motore in includes/cerca-articoli.php). Aspetto in sito/assets/cerca-articoli.css,
 * comportamento in sito/assets/cerca-articoli.js, caricati solo dove c'è uno dei due widget. Classi pubbliche wq-*.
 * Caricato da editor_carica_widget_esterni() dopo editor-widget-extra.php (le funzioni ewx_* ci sono già).
 * Niente variabili in cima al file: si carica dentro una funzione.
 */

require_once __DIR__ . '/cerca-articoli.php';

/** Registra un widget del gruppo "Dal sito" con i file cerca-articoli.css e cerca-articoli.js. */
function wq_registra(string $tipo, string $etichetta, string $icona, array $controlli, callable $disegna): void {
    editor_registra_widget($tipo, [
        'etichetta' => $etichetta, 'icona' => function_exists('icona_svg') ? (icona_svg($icona) ?: '*') : '*', 'gruppo' => 'Dal sito',
        'controlli' => array_values(array_filter($controlli)),
    ], function (array $v, array $ctx) use ($disegna, $tipo): string {
        try {
            return (string)$disegna($v, $ctx);
        } catch (Throwable $e) {
            error_log('widget ' . $tipo . ': ' . $e->getMessage());
            return !empty($ctx['anteprima']) ? ewx_vuoto('Questo widget non si è potuto disegnare: riprova fra un momento.') : '';
        }
    });
    editor_registra_asset($tipo, ['css' => 'cerca-articoli.css', 'js' => 'cerca-articoli.js']);
}

/** Un id per gli elementi del widget (label, listbox): dal suo id nell'albero. */
function wq_id(array $ctx): string {
    $id = preg_replace('/[^a-z0-9_-]/i', '', (string)($ctx['id'] ?? '')) ?: substr(bin2hex(random_bytes(4)), 0, 8);
    return 'wq-' . $id;
}

// ------------------------------------------------------------
// Cerca negli articoli
// ------------------------------------------------------------

wq_registra('cerca_articoli', 'Cerca negli articoli', 'cerca', [
    ec('etichetta', 'testo', 'Titolo sopra la casella (vuoto: solo per i lettori di schermo)', '', 'contenuto', ['sezione' => 'Casella']),
    ec('segnaposto', 'testo', 'Testo d\'esempio nella casella', 'Per esempio: ricette veloci', 'contenuto', ['sezione' => 'Casella']),
    ec('pulsante', 'scelta', 'Pulsante', 'icona', 'contenuto', ['sezione' => 'Casella', 'opzioni' => ['icona' => 'Icona della lente', 'testo' => 'Testo', 'nessuno' => 'Nessuno (si cerca con Invio)']]),
    ec('pulsante_testo', 'testo', 'Testo del pulsante', 'Cerca', 'contenuto', ['sezione' => 'Casella', 'condizione' => ['pulsante' => 'testo']]),
    ec('quanti', 'numero', 'Quanti risultati mostrare', 6, 'contenuto', ['min' => 1, 'max' => 20, 'sezione' => 'Risultati']),
    ec('lettere', 'numero', 'Comincia a cercare dopo quante lettere', 2, 'contenuto', ['min' => 1, 'max' => 4, 'sezione' => 'Risultati',
        'aiuto' => 'Con 1 i risultati compaiono alla prima lettera; con 3 servono tre lettere, e i risultati sono meno ma più precisi.']),
    ec('fonte', 'scelta', 'Dove cercare', 'articoli', 'contenuto', ['opzioni' => array_map(fn($x) => $x[0], wq_fonti()), 'sezione' => 'Risultati']),
    ec('categoria', 'scelta', 'Solo una categoria', '', 'contenuto', ['opzioni' => editor_opzioni_tassonomia(), 'accetta' => EDITOR_SLUG_RE, 'sezione' => 'Risultati']),
    ec('mostra_immagine', 'interruttore', 'Immagine', true, 'contenuto', ['sezione' => 'Cosa mostrare']),
    ec('mostra_data', 'interruttore', 'Data', true, 'contenuto', ['sezione' => 'Cosa mostrare']),
    ec('mostra_categoria', 'interruttore', 'Categoria', true, 'contenuto', ['sezione' => 'Cosa mostrare']),
    ec('mostra_riassunto', 'interruttore', 'Riassunto', false, 'contenuto', ['sezione' => 'Cosa mostrare']),
    ec('tutti_testo', 'testo', 'Testo del link verso tutti i risultati (vuoto: niente link)', 'Vedi tutti i risultati', 'contenuto', ['sezione' => 'Cosa mostrare']),
    ec('vuoto_testo', 'testo', 'Se non trova niente', 'Nessun articolo trovato. Prova con una parola più corta o diversa.', 'contenuto', ['sezione' => 'Cosa mostrare']),
    ewx_var('larghezza', 'Larghezza massima', '--wq-larg', 'Casella', ['d' => ['v' => 640, 'u' => 'px']], ['intervalli' => ['px' => [200, 1400, 10], '%' => [20, 100, 1]]]),
    ewx_col('casella_colore', 'Colore del testo', '--wq-c', 'Casella'),
    ewx_col('casella_sfondo', 'Sfondo', '--wq-bg', 'Casella'),
    ewx_col('casella_bordo', 'Colore del bordo', '--wq-bd', 'Casella', true),
    ewx_var('casella_raggio', 'Angoli arrotondati', '--wq-r', 'Casella', ['d' => ['v' => 12, 'u' => 'px']]),
    ewx_tip('casella_tipografia', 'Tipografia', ' .wq-input', 'Casella'),
    ewx_col('bottone_colore', 'Colore del pulsante', '--wq-pc', 'Pulsante', true),
    ewx_col('bottone_sfondo', 'Sfondo del pulsante', '--wq-pbg', 'Pulsante', true),
    ewx_col('risultati_sfondo', 'Sfondo dei risultati', '--wq-rbg', 'Risultati'),
    ewx_col('risultati_bordo', 'Colore del bordo', '--wq-rbd', 'Risultati'),
    ex('risultati_ombra', 'ombra', 'Ombra', [], 'stile', ['selettore' => ' .wq-pannello', 'sezione' => 'Risultati']),
    ewx_col('titolo_colore', 'Colore dei titoli', '--wq-tc', 'Risultati'),
    ewx_tip('titolo_tipografia', 'Tipografia dei titoli', ' .wq-titolo', 'Risultati'),
    ewx_col('meta_colore', 'Colore di data, categoria e riassunto', '--wq-mc', 'Risultati'),
    ewx_col('attivo_sfondo', 'Sfondo della voce scelta con le frecce', '--wq-abg', 'Risultati'),
    ewx_col('segno_colore', 'Colore della parte trovata', '--wq-hc', 'Parte trovata'),
    ewx_col('segno_sfondo', 'Sfondo della parte trovata', '--wq-hbg', 'Parte trovata'),
], function (array $v, array $ctx): string {
    $id = wq_id($ctx);
    $min = max(1, min(4, (int)$v['lettere']));
    $mostra = implode(' ', array_keys(array_filter(['immagine' => $v['mostra_immagine'], 'data' => $v['mostra_data'], 'categoria' => $v['mostra_categoria'], 'riassunto' => $v['mostra_riassunto']])));
    $fonte = isset(wq_fonti()[$v['fonte']]) ? $v['fonte'] : 'articoli';
    $cat = preg_match(WQ_SLUG_RE, (string)$v['categoria']) ? (string)$v['categoria'] : '';
    $b = '';
    if ($v['pulsante'] === 'icona') $b = '<button type="submit" class="wq-invia" aria-label="Cerca">' . (function_exists('icona_svg') ? icona_svg('cerca') : 'Cerca') . '</button>';
    elseif ($v['pulsante'] === 'testo') $b = '<button type="submit" class="wq-invia wq-invia-testo">' . h(trim($v['pulsante_testo']) !== '' ? $v['pulsante_testo'] : 'Cerca') . '</button>';
    $eti = trim((string)$v['etichetta']);
    $lettere = $min === 1 ? 'una lettera' : $min . ' lettere';
    return '<div class="wq-cerca" data-wq-cerca data-api="' . h(cms_base() . '/api/articoli.php') . '" data-n="' . max(1, min(20, (int)$v['quanti'])) . '" data-min="' . $min . '"'
        . ' data-dove="' . h($fonte) . '" data-cat="' . h($cat) . '" data-mostra="' . h($mostra) . '" data-vuoto="' . h((string)$v['vuoto_testo']) . '">'
        . '<form class="wq-form" role="search" action="/" method="get">'
        . '<label class="wq-etichetta' . ($eti === '' ? ' salta' : '') . '" for="' . $id . '-q">' . h($eti !== '' ? $eti : 'Cerca negli articoli') . '</label>'
        . '<div class="wq-campo' . ($b === '' ? ' wq-senza-pulsante' : '') . '"><input id="' . $id . '-q" class="wq-input" type="search" name="s" placeholder="' . h((string)$v['segnaposto']) . '"'
        . ' autocomplete="off" spellcheck="false" enterkeyhint="search" maxlength="' . WQ_Q_MAX . '" aria-describedby="' . $id . '-aiuto">' . $b . '</div>'
        . '<p id="' . $id . '-aiuto" class="salta">Scrivi almeno ' . $lettere . ': sotto compaiono gli articoli. Con le frecce scegli, con Invio apri, con Esc chiudi.</p>'
        . '</form>'
        . '<div class="wq-pannello" id="' . $id . '-pannello" hidden><ul class="wq-lista" id="' . $id . '-lista" role="listbox" aria-label="Articoli trovati"></ul>'
        . '<p class="wq-vuoto" hidden></p>'
        . (trim((string)$v['tutti_testo']) !== '' ? '<a class="wq-tutti" href="/?s=">' . h((string)$v['tutti_testo']) . '</a>' : '') . '</div>'
        . '<p class="wq-annuncio salta" role="status" aria-live="polite"></p></div>';
});

// ------------------------------------------------------------
// Pulsanti delle categorie
// ------------------------------------------------------------

wq_registra('filtro_categorie', 'Pulsanti delle categorie', 'filtro', [
    ec('collega', 'testo', 'Collega all\'elenco con questo ID (vuoto: la prima Griglia di articoli o il primo Ultimi articoli della pagina)', '', 'contenuto', ['sezione' => 'Collegamento',
        'aiuto' => 'Di solito si lascia vuoto. Se nella pagina ci sono più elenchi di articoli, nell\'elenco da filtrare apri Avanzate, scrivi un nome nel campo "ID CSS" (per esempio: articoli) e scrivi lo stesso nome qui.']),
    ec('quali', 'scelta', 'Quali categorie', 'tutte', 'contenuto', ['sezione' => 'Pulsanti', 'opzioni' => ['tutte' => 'Tutte quelle con almeno un articolo', 'scelte' => 'Solo quelle che scelgo']]),
    ec('scelte', 'ripetitore', 'Le categorie, in quest\'ordine', [], 'contenuto', ['campi' => [
        ec('categoria', 'scelta', 'Categoria', '', 'contenuto', ['opzioni' => editor_opzioni_tassonomia('categories', 'Scegli una categoria'), 'accetta' => EDITOR_SLUG_RE]),
    ], 'titolo_voce' => 'categoria', 'max_voci' => 30, 'sezione' => 'Pulsanti', 'condizione' => ['quali' => 'scelte']]),
    ec('mostra_tutte', 'interruttore', 'Pulsante per vedere tutto', true, 'contenuto', ['sezione' => 'Pulsanti']),
    ec('tutte_testo', 'testo', 'Testo del pulsante per vedere tutto', 'Tutte', 'contenuto', ['sezione' => 'Pulsanti', 'condizione' => ['mostra_tutte' => true]]),
    ec('conteggio', 'interruttore', 'Mostra quanti articoli ha ogni categoria', false, 'contenuto', ['sezione' => 'Pulsanti']),
    ec('forma', 'scelta', 'Forma dei pulsanti', 'pillola', 'contenuto', ['sezione' => 'Aspetto', 'opzioni' => ['pillola' => 'Pillola', 'rettangolo' => 'Rettangolo', 'sottolineato' => 'Testo sottolineato']]),
    ec('scorre', 'interruttore', 'Al telefono su una riga che scorre di lato', true, 'contenuto', ['sezione' => 'Aspetto',
        'aiuto' => 'Spento, al telefono i pulsanti vanno a capo su più righe.']),
    ec('allineamento', 'allineamento', 'Allineamento', ['d' => ''], 'stile', ['sezione' => 'Disposizione', 'responsive' => true, 'flex' => true, 'selettore' => ' .wq-filtro-lista', 'proprieta' => 'justify-content']),
    ewx_var('spazio', 'Spazio fra i pulsanti', '--wq-gap', 'Disposizione', ['d' => ['v' => 10, 'u' => 'px']]),
    ewx_col('colore', 'Colore del testo', '--wq-c', 'Pulsanti', true),
    ewx_col('sfondo', 'Sfondo', '--wq-bg', 'Pulsanti', true),
    ewx_col('bordo', 'Colore del bordo', '--wq-bd', 'Pulsanti'),
    ewx_tip('tipografia', 'Tipografia', ' .wq-bottone', 'Pulsanti'),
    ex('spazio_interno', 'dimensioni', 'Spazio interno', [], 'stile', ['selettore' => ' .wq-bottone', 'sezione' => 'Pulsanti', 'proprieta' => 'padding', 'responsive' => true]),
    ewx_col('attivo_colore', 'Colore del testo', '--wq-ac', 'Pulsante attivo'),
    ewx_col('attivo_sfondo', 'Sfondo', '--wq-abg', 'Pulsante attivo'),
], function (array $v, array $ctx): string {
    $tutte = wq_categorie();
    $elenco = [];
    if ($v['quali'] === 'scelte') {
        foreach ((array)$v['scelte'] as $s) { $slug = (string)($s['categoria'] ?? ''); if ($slug !== '' && isset($tutte[$slug]) && !isset($elenco[$slug])) $elenco[$slug] = $tutte[$slug]; }
    } else $elenco = $tutte;
    if (!$elenco) return !empty($ctx['anteprima']) ? ewx_vuoto('Ancora nessuna categoria con articoli pubblicati: crea le categorie in Articoli > Categorie e assegnale agli articoli.') : '';
    $attiva = function_exists('sito_contenuti') ? wq_cat_indirizzo() : '';
    if ($attiva !== '' && !isset($elenco[$attiva])) $attiva = '';
    $forma = in_array($v['forma'], ['rettangolo', 'sottolineato'], true) ? $v['forma'] : 'pillola';
    $percorso = (string)($ctx['percorso'] ?? '/');
    $conta = fn(int $n) => $v['conteggio'] && $n >= 0 ? ' <span class="wq-conta">' . $n . '</span>' : '';
    $li = '';
    if ($v['mostra_tutte']) {
        $tot = 0; foreach ($elenco as [, $n]) $tot += max(0, $n);
        $li .= '<li><a class="wq-bottone" href="' . h($percorso) . '" data-cat=""' . ($attiva === '' ? ' aria-current="true"' : '') . '>' . h(trim((string)$v['tutte_testo']) !== '' ? (string)$v['tutte_testo'] : 'Tutte') . ($v['conteggio'] && $tot > 0 ? ' <span class="wq-conta">' . $tot . '</span>' : '') . '</a></li>';
    }
    foreach ($elenco as $slug => [$nome, $n]) {
        $li .= '<li><a class="wq-bottone" href="/category/' . h($slug) . '/" data-cat="' . h($slug) . '"' . ($attiva === $slug ? ' aria-current="true"' : '') . '>' . h($nome) . $conta($n) . '</a></li>';
    }
    $collega = preg_replace('/[^a-z0-9-]/', '', strtolower((string)$v['collega']));
    return '<nav class="wq-filtro wq-forma-' . $forma . ($v['scorre'] ? ' wq-scorre' : '') . '" data-wq-filtro data-collega="' . h($collega) . '" aria-label="Filtra gli articoli per categoria">'
        . '<ul class="wq-filtro-lista">' . $li . '</ul><p class="wq-annuncio salta" role="status" aria-live="polite"></p></nav>';
});
