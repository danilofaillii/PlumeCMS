<?php
/**
 * 3.0.0, gruppo contenuti, seconda parte: Tabella che si cerca, Numeri dal vivo, Glossario nei testi, Barra di lettura,
 * Risposte dal sito. Incluso in fondo a editor-widget-contenuti.php (wt_registra e le altre funzioni ci sono già).
 * Niente variabili in cima al file.
 */

// =====================================================================================================================
// 7. Tabella che si cerca
// =====================================================================================================================

wt_registra('tabella_cerca', 'Tabella che si cerca', 'tabella', [
    ec('titolo', 'testo', 'Titolo', 'Il listino dei vini', 'contenuto', ['sezione' => 'Tabella']),
    wt_livello('h3'),
    ec('fonte', 'scelta', 'Da dove vengono i dati', 'incolla', 'contenuto', ['opzioni' => ['incolla' => 'Li incollo qui', 'csv' => 'Da un file CSV del Download'], 'sezione' => 'Dati']),
    ec('dati', 'testolungo', 'Dati', "Vino;Zona;Annata;Prezzo\nRosso di casa;Toscana;2023;14,00 €\nBianco frizzante;Veneto;2024;12,50 €\nNero d'Avola;Sicilia;2022;18,00 €\nBarbera;Piemonte;2022;19,00 €\nVermentino;Sardegna;2024;16,00 €\nLambrusco;Emilia;2024;11,00 €\nMontepulciano;Abruzzo;2021;15,00 €\nFalanghina;Campania;2023;15,50 €\nPrimitivo;Puglia;2022;17,00 €\nRefosco;Friuli;2021;18,50 €\nCannonau;Sardegna;2021;19,50 €\nGreco;Campania;2023;16,50 €", 'contenuto', ['sezione' => 'Dati', 'condizione' => ['fonte' => 'incolla'],
        'aiuto' => 'Copia le celle dal foglio di calcolo e incollale qui; la prima riga sono i nomi delle colonne. Per tabelle lunghe carica un CSV in Download.']),
    ec('csv', 'scelta', 'File CSV', '', 'contenuto', ['opzioni' => wt_opzioni_scaricabili('csv', 'Scegli un file'), 'accetta' => '/^[a-z0-9][a-z0-9._-]{0,120}$/', 'sezione' => 'Dati', 'condizione' => ['fonte' => 'csv'],
        'aiuto' => 'I file CSV caricati in Download, fino a ' . WT_TABELLA_RIGHE . ' righe e ' . WT_TABELLA_COLONNE . ' colonne.']),
    ec('cerca', 'interruttore', 'Casella di ricerca', true, 'contenuto', ['sezione' => 'Comandi']),
    ec('ordina', 'interruttore', 'Ordina cliccando sul nome della colonna', true, 'contenuto', ['sezione' => 'Comandi']),
    ec('filtro', 'numero', 'Filtro sulla colonna numero (0 = niente filtro)', 2, 'contenuto', ['min' => 0, 'max' => WT_TABELLA_COLONNE, 'sezione' => 'Comandi',
        'aiuto' => 'Una tendina con i valori di quella colonna: per esempio 2 per la seconda colonna (Zona).']),
    ec('per_pagina', 'numero', 'Righe per pagina', 10, 'contenuto', ['min' => 5, 'max' => 200, 'sezione' => 'Comandi']),
    ec('schede_telefono', 'interruttore', 'Al telefono, una scheda per riga', true, 'contenuto', ['sezione' => 'Comandi']),
    ...wt_stile_comune(' .wt-tabcerca'),
    ewx_col('testata_fondo', 'Fondo della riga dei nomi', '--wt-th-bg', 'Tabella'),
    ewx_col('testata_testo', 'Testo della riga dei nomi', '--wt-th', 'Tabella'),
    ewx_col('riga_alterna', 'Fondo delle righe alterne', '--wt-alt', 'Tabella'),
], function (array $v, array $ctx): string {
    $testo = ($v['fonte'] ?? 'incolla') === 'csv' ? wt_csv_scaricabile((string)($v['csv'] ?? '')) : (string)($v['dati'] ?? '');
    [$testa, $righe] = wt_tabella_da_testo($testo, WT_TABELLA_RIGHE);
    if (!$testa) return !empty($ctx['anteprima']) ? ewx_vuoto('Incolla una tabella (la prima riga sono i nomi delle colonne) o scegli un CSV del Download') : '';
    $nc = count($testa);
    $righe = array_map(fn($r) => array_pad(array_slice($r, 0, $nc), $nc, ''), $righe);
    $id = 'wtt' . (preg_replace('/[^a-z0-9]/', '', (string)($ctx['id'] ?? '')) ?: bin2hex(random_bytes(3)));
    $titolo = wt_testo($v['titolo'] ?? '', 200);
    $f = (int)($v['filtro'] ?? 0);
    $filtro = '';
    if ($f >= 1 && $f <= $nc) {
        $valori = array_unique(array_filter(array_map(fn($r) => $r[$f - 1], $righe), fn($x) => $x !== ''));
        natcasesort($valori);
        if (count($valori) > 1 && count($valori) <= 200) {
            $filtro = '<label class="wt-tc-campo"><span>' . h($testa[$f - 1]) . '</span><select data-wt-filtro="' . ($f - 1) . '"><option value="">Tutti</option>';
            foreach ($valori as $x) $filtro .= '<option>' . h($x) . '</option>';
            $filtro .= '</select></label>';
        }
    }
    $barra = (!empty($v['cerca']) ? '<label class="wt-tc-campo wt-tc-cerca"><span>Cerca nella tabella</span><input type="search" data-wt-cerca autocomplete="off" placeholder="Scrivi una parola"></label>' : '') . $filtro;
    $per = max(5, min(200, (int)($v['per_pagina'] ?? 10)));
    $classi = 'wt-tabella' . (!empty($v['schede_telefono']) ? ' wt-schede' : '');
    return '<div class="wt-tabcerca" data-wt-tabella data-per="' . $per . '"' . (!empty($v['ordina']) ? ' data-ordina' : '') . ' id="' . $id . '">' . wt_titolo($v)
        . ($barra !== '' ? '<div class="wt-tc-barra" hidden>' . $barra . '</div>' : '')
        . '<p class="wt-tc-conto" aria-live="polite" hidden></p>'
        . '<div class="wt-tab-scorre">' . wt_tabella_html($testa, $righe, $classi, $titolo) . '</div>'
        . '<nav class="wt-tc-pagine" aria-label="Pagine della tabella" hidden></nav>'
        . (count($righe) >= WT_TABELLA_RIGHE ? wt_nota_tela($ctx, 'Si vedono le prime ' . WT_TABELLA_RIGHE . ' righe.') : '')
        . '</div>';
});

// =====================================================================================================================
// 8. Numeri dal vivo
// =====================================================================================================================

/** Le voci della tendina: tutte, con l'addon che serve scritto accanto. */
function wt_numeri_opzioni(): array {
    $o = [];
    foreach (wt_numeri_fonti() as $k => [$n, $addon, $priv]) $o[$k] = $n . ($priv ? ' (solo con "Numeri di contatti e clienti")' : '');
    return $o;
}

wt_registra('numeri_vivo', 'Numeri dal vivo', 'grafico-su', [
    ec('titolo', 'testo', 'Titolo', 'La Trattoria in numeri', 'contenuto', ['sezione' => 'Numeri']),
    wt_livello('h2'),
    ec('voci', 'ripetitore', 'Numeri', [
        ['fonte' => 'articoli', 'etichetta' => 'ricette pubblicate', 'prima' => '', 'dopo' => '', 'arrotonda' => true],
        ['fonte' => 'recensioni', 'etichetta' => 'recensioni dei clienti', 'prima' => '', 'dopo' => '', 'arrotonda' => true],
        ['fonte' => 'voto', 'etichetta' => 'voto medio', 'prima' => '', 'dopo' => ' su 5', 'arrotonda' => false],
    ], 'contenuto', ['sezione' => 'Numeri', 'titolo_voce' => 'etichetta', 'max_voci' => 8,
        'aiuto' => 'Sono i numeri veri del sito, ricontati ogni 10 minuti. Le voci di un addon spento non si vedono.',
        'campi' => [ec('fonte', 'scelta', 'Cosa contare', 'articoli', 'contenuto', ['opzioni' => wt_numeri_opzioni()]), ec('etichetta', 'testo', 'Testo sotto il numero', ''),
            ec('prima', 'testo', 'Prima del numero', ''), ec('dopo', 'testo', 'Dopo il numero', ''), ec('arrotonda', 'interruttore', 'Arrotonda (oltre 1.200)', true)]]),
    ec('privati', 'interruttore', 'Numeri di contatti e clienti', false, 'contenuto', ['sezione' => 'Numeri', 'solo_admin' => true,
        'aiuto' => 'Iscritti, partecipanti, studenti, visitatori e clienti: dicono quanto è grande l\'attività, per questo li accende solo l\'amministratore.']),
    ec('anima', 'interruttore', 'Il numero sale quando arriva sullo schermo', true, 'contenuto', ['sezione' => 'Aspetto', 'aiuto' => 'Mai per chi ha chiesto meno movimento al suo sistema.']),
    ec('colonne', 'numero', 'Colonne', ['d' => 3, 't' => 3, 'm' => 1], 'contenuto', ['min' => 1, 'max' => 4, 'responsive' => true, 'sezione' => 'Aspetto']),
    ...wt_stile_comune(' .wt-numeri'),
    ...ewx_testo_stile('numero', 'Numeri', ' .wt-num-n', '--wt-num'),
    ...ewx_testo_stile('etichetta', 'Testi sotto i numeri', ' .wt-num-et', '--wt-num-et'),
], function (array $v, array $ctx): string {
    ewx_css_colonne($ctx, ' .wt-num-griglia', $v['colonne'] ?? 3, 4);
    $fonti = wt_numeri_fonti();
    $tela = !empty($ctx['anteprima']);
    $li = ''; $note = [];
    foreach (array_slice((array)($v['voci'] ?? []), 0, 8) as $x) {
        $k = (string)($x['fonte'] ?? '');
        if (!isset($fonti[$k])) continue;
        [$nome, $addon, $priv] = $fonti[$k];
        if ($priv && empty($v['privati'])) { $note[] = '"' . $nome . '" si vede solo con "Numeri di contatti e clienti" acceso (lo accende l\'amministratore).'; continue; }
        if (!wt_addon_acceso($addon)) { $note[] = '"' . $nome . '": serve l\'addon ' . ucfirst(str_replace('-', ' ', $addon)) . ', che è spento. Sul sito questa voce non si vede.'; continue; }
        $n = wt_numeri_valore($k);
        if ($n === null) { $note[] = '"' . $nome . '": il numero non si può leggere adesso. Sul sito questa voce non si vede.'; continue; }
        $voto = $k === 'voto';
        if ($voto && $n <= 0) continue;
        $oltre = !$voto && !empty($x['arrotonda']) && $n >= 100 && wt_numeri_arrotonda($n) < $n;
        $mostra = $voto ? $n : (!empty($x['arrotonda']) ? wt_numeri_arrotonda($n) : $n);
        $dec = $voto ? 1 : 0;
        $testoN = wt_num_it($mostra, $dec);
        $prima = wt_testo($x['prima'] ?? '', 20); $dopo = wt_testo($x['dopo'] ?? '', 30);
        $et = wt_testo($x['etichetta'] ?? '', 80) ?: $nome;
        $li .= '<li class="wt-num"><span class="wt-num-n">' . ($oltre ? '<span class="wt-num-oltre">oltre </span>' : '') . h($prima)
            . '<span class="wt-num-v" data-wt-n="' . h((string)$mostra) . '" data-dec="' . $dec . '">' . h($testoN) . '</span>' . h($dopo) . '</span>'
            . '<span class="wt-num-et">' . h($et) . '</span></li>';
    }
    if ($li === '') return $tela ? wt_titolo($v, 'h2') . ewx_vuoto($note ? implode(' ', $note) : 'Aggiungi un numero da mostrare') : '';
    return '<div class="wt-numeri"' . (!empty($v['anima']) ? ' data-wt-anima' : '') . '>' . wt_titolo($v, 'h2') . '<ul class="wt-num-griglia">' . $li . '</ul>'
        . ($tela && $note ? '<p class="wt-nota-tela">' . h(implode(' ', $note)) . '</p>' : '') . '</div>';
});

// =====================================================================================================================
// 9. Glossario nei testi
// =====================================================================================================================

wt_registra('glossario_testi', 'Glossario nei testi', 'libro', [
    ec('dal_sito', 'interruttore', 'Le parole del glossario del sito', true, 'contenuto', ['sezione' => 'Parole',
        'aiuto' => 'I termini pubblicati del glossario. Si aggiungono a quelli scritti qui sotto.']),
    ec('parole', 'ripetitore', 'Parole scritte qui', [['termine' => 'al dente', 'definizione' => 'Pasta cotta ma ancora soda al morso: si scola un minuto prima.'], ['termine' => 'soffritto', 'definizione' => 'Cipolla, carota e sedano tritati e fatti appassire nell\'olio a fuoco basso.']], 'contenuto', ['sezione' => 'Parole', 'titolo_voce' => 'termine', 'max_voci' => 40,
        'campi' => [ec('termine', 'testo', 'Parola', ''), ec('definizione', 'testolungo', 'Cosa vuol dire', '')]]),
    ec('dove', 'scelta', 'Dove cercare le parole', 'pagina', 'contenuto', ['opzioni' => ['pagina' => 'In tutto il testo della pagina', 'sezione' => 'Solo nella sezione del widget'], 'sezione' => 'Dove',
        'aiuto' => 'Per averlo in tutto il sito metti questo widget nel piè di pagina (Editor, Header e footer) con "In tutto il testo della pagina".']),
    ec('nota', 'interruttore', 'Mostra una riga che spiega le parole segnate', false, 'contenuto', ['sezione' => 'Dove']),
    ewx_col('segno_colore', 'Colore della sottolineatura', '--wt-gl-segno', 'Aspetto'),
    ewx_col('fumetto_fondo', 'Fondo della definizione', '--wt-gl-bg', 'Aspetto'),
    ewx_col('fumetto_testo', 'Testo della definizione', '--wt-gl-txt', 'Aspetto'),
], function (array $v, array $ctx): string {
    $voci = [];
    foreach ((array)($v['parole'] ?? []) as $p) {
        $t = wt_testo($p['termine'] ?? '', 80); $d = wt_testo((string)($p['definizione'] ?? ''), 400);
        if (mb_strlen($t) >= 2 && $d !== '') $voci[mb_strtolower($t)] = ['t' => $t, 'd' => $d];
    }
    if (!empty($v['dal_sito'])) foreach (wt_glossario_sito(200) as [$t, $d, $u]) { $k = mb_strtolower($t); if (!isset($voci[$k])) $voci[$k] = ['t' => $t, 'd' => $d, 'u' => (function_exists('cms_sito_base') ? cms_sito_base() : '') . $u]; }
    $voci = array_values($voci);
    if (!empty($ctx['anteprima'])) {
        if (!$voci) return ewx_vuoto('Scrivi qualche parola con la sua definizione, o pubblica i termini del glossario del sito');
        $es = $voci[0];
        return '<div class="wt-glossario-tela"><p class="wt-nota-tela">Sul sito la prima volta che "' . h($es['t']) . '" compare nel testo è segnata: al passaggio o al tocco esce la definizione. Mai nei titoli, nei link e nei pulsanti. Parole: ' . count($voci) . '.</p>'
            . '<p>Esempio: scola la pasta <span class="wt-gl-termine wt-gl-esempio">' . h($es['t']) . '</span><span class="wt-gl-fumetto wt-gl-fisso" role="tooltip">' . h($es['d']) . '</span></p></div>';
    }
    if (!$voci) return '';
    // I dati viaggiano come JSON in un tag script inerte: lo script li mette nel testo con textContent, mai come HTML.
    $json = json_encode(array_map(fn($x) => array_filter(['t' => $x['t'], 'd' => $x['d'], 'u' => $x['u'] ?? null]), $voci), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    return '<div class="wt-glossario" data-wt-glossario data-dove="' . (($v['dove'] ?? '') === 'sezione' ? 'sezione' : 'pagina') . '">'
        . '<script type="application/json" class="wt-gl-dati">' . $json . '</script>'
        . (!empty($v['nota']) ? '<p class="wt-gl-nota" hidden>Le parole sottolineate a puntini hanno una spiegazione: passaci sopra o toccale.</p>' : '') . '</div>';
});

// =====================================================================================================================
// 10. Barra di lettura
// =====================================================================================================================

wt_registra('barra_lettura', 'Barra di lettura', 'segnalibro', [
    ec('dove', 'scelta', 'Cosa misurare', 'articolo', 'contenuto', ['opzioni' => ['articolo' => 'Il testo dell\'articolo (o il contenuto della pagina)', 'pagina' => 'Tutta la pagina'], 'sezione' => 'Barra',
        'aiuto' => 'Mettilo una volta nell\'articolo, o nel riquadro "Aggiungi sempre alla fine" per averlo in tutti gli articoli.']),
    ec('mostra_tempo', 'interruttore', 'Tempo di lettura rimasto', true, 'contenuto', ['sezione' => 'Barra']),
    ec('parole_minuto', 'numero', 'Parole lette in un minuto', 220, 'contenuto', ['min' => 100, 'max' => 400, 'sezione' => 'Barra', 'condizione' => ['mostra_tempo' => true]]),
    ec('mostra_su', 'interruttore', 'Pulsante "Torna all\'inizio"', true, 'contenuto', ['sezione' => 'Barra']),
    ewx_col('barra_colore', 'Colore della barra', '--wt-bl', 'Aspetto'),
    ewx_col('barra_fondo', 'Fondo della barra', '--wt-bl-bg', 'Aspetto'),
    ewx_var('spessore', 'Spessore', '--wt-bl-h', 'Aspetto', ['d' => ['v' => 4, 'u' => 'px']], ['intervalli' => ['px' => [2, 12, 1]]]),
    ewx_col('pulsante_fondo', 'Fondo del tempo e del pulsante', '--wt-bl-p-bg', 'Aspetto'),
    ewx_col('pulsante_testo', 'Testo del tempo e del pulsante', '--wt-bl-p', 'Aspetto'),
], function (array $v, array $ctx): string {
    if (!empty($ctx['anteprima'])) {
        return '<div class="wt-lettura-tela"><div class="wt-bl-barra wt-bl-esempio" aria-hidden="true"><span style="width:38%"></span></div>'
            . '<p class="wt-nota-tela">Sul sito questa barra sta in cima allo schermo, sotto l\'intestazione fissa, e si riempie mentre si legge.'
            . (!empty($v['mostra_tempo']) ? ' Accanto: "4 minuti alla fine".' : '') . (!empty($v['mostra_su']) ? ' In fondo a destra: Torna all\'inizio.' : '') . '</p></div>';
    }
    $ic = function_exists('icona_svg') ? icona_svg('torna-su') : '';
    return '<div class="wt-lettura" data-wt-lettura data-dove="' . (($v['dove'] ?? '') === 'pagina' ? 'pagina' : 'articolo') . '" data-ppm="' . max(100, min(400, (int)($v['parole_minuto'] ?? 220))) . '" hidden>'
        . '<div class="wt-bl-barra" role="progressbar" aria-label="Quanto hai letto" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span></span></div>'
        . (!empty($v['mostra_tempo']) ? '<p class="wt-bl-tempo" aria-live="off"></p>' : '')
        . (!empty($v['mostra_su']) ? '<button type="button" class="wt-bl-su" data-wt-su hidden>' . $ic . '<span>Torna all\'inizio</span></button>' : '')
        . '</div>';
});

// =====================================================================================================================
// 11. Risposte dal sito
// =====================================================================================================================

wt_registra('risposte_sito', 'Risposte dal sito', 'domanda', [
    ec('titolo', 'testo', 'Titolo', 'Hai una domanda?', 'contenuto', ['sezione' => 'Riquadro']),
    wt_livello('h2'),
    ec('testo', 'testolungo', 'Testo sotto il titolo', 'Scrivila qui: cerchiamo la risposta fra le domande frequenti e le pagine del sito.', 'contenuto', ['sezione' => 'Riquadro']),
    ec('segnaposto', 'testo', 'Testo d\'esempio nella casella', 'Per esempio: siete aperti la domenica?', 'contenuto', ['sezione' => 'Riquadro']),
    ec('pulsante', 'testo', 'Testo del pulsante', 'Cerca la risposta', 'contenuto', ['sezione' => 'Riquadro']),
    ec('domande', 'ripetitore', 'Domande e risposte in più', [['domanda' => 'Siete aperti la domenica?', 'risposta' => 'Sì, la domenica siamo aperti a pranzo, dalle 12 alle 15.']], 'contenuto', ['sezione' => 'Risposte', 'titolo_voce' => 'domanda', 'max_voci' => 40,
        'aiuto' => 'Oltre a queste il widget cerca nelle domande frequenti delle pagine e degli articoli (widget FAQ e schede) e nelle pagine del sito.',
        'campi' => [ec('domanda', 'testo', 'Domanda', ''), ec('risposta', 'testolungo', 'Risposta', ''), ec('link', 'testo', 'Link per saperne di più (facoltativo)', '')]]),
    ec('contatti_testo', 'testo', 'Testo del link quando la risposta non c\'è', 'Non era questo? Scrivici', 'contenuto', ['sezione' => 'Contatti']),
    ec('contatti_link', 'testo', 'Pagina dei contatti', '/contatti/', 'contenuto', ['sezione' => 'Contatti']),
    ...wt_stile_comune(' .wt-risposte'),
], function (array $v, array $ctx): string {
    $id = preg_replace('/[^a-z0-9]/', '', (string)($ctx['id'] ?? '')) ?: 'r';
    $tela = !empty($ctx['anteprima']);
    $proprie = [];
    foreach ((array)($v['domande'] ?? []) as $d) {
        $q = wt_testo($d['domanda'] ?? '', 300); $r = wt_testo((string)($d['risposta'] ?? ''), 2000);
        if ($q !== '' && $r !== '') $proprie[] = [$q, $r, editor_link_sicuro((string)($d['link'] ?? '')), ''];
    }
    $contatti = editor_link_sicuro((string)($v['contatti_link'] ?? ''));
    $risultato = '';
    $q = '';
    if (!$tela && ($_GET['wt_w'] ?? '') === $id && is_string($_GET['wt_d'] ?? null)) {
        $q = wt_testo($_GET['wt_d'], 200);
        $esca = (string)($_GET['wt_sito'] ?? '');
        if ($q !== '' && $esca === '') $risultato = wt_risposte_html($q, $proprie, $contatti, wt_testo($v['contatti_testo'] ?? '', 80) ?: 'Non era questo? Scrivici');
    }
    $admin = '';
    if ($tela && function_exists('is_admin') && is_admin()) {
        $senza = wt_domande_senza_risposta(8);
        $admin = '<div class="wt-ri-admin"><b>Domande rimaste senza risposta (lo vede solo l\'amministratore):</b>'
            . ($senza ? '<ol>' . implode('', array_map(fn($r) => '<li>' . h((string)$r[0]) . ' <small>(' . (int)$r[1] . ' volte)</small></li>', $senza)) . '</ol><p>Aggiungi la risposta qui sopra in "Domande e risposte in più" o nelle domande frequenti di una pagina.</p>' : ' nessuna, per ora.')
            . '</div>';
    }
    return '<section class="wt-risposte" data-wt-risposte aria-labelledby="wt-ri-t-' . $id . '">' . str_replace('class="wt-titolo"', 'class="wt-titolo" id="wt-ri-t-' . $id . '"', wt_titolo($v, 'h2') ?: '<h2 class="wt-titolo wt-sr">Fai una domanda</h2>')
        . (trim((string)($v['testo'] ?? '')) !== '' ? '<p class="wt-descr">' . h(wt_testo((string)$v['testo'], 400)) . '</p>' : '')
        . '<form class="wt-ri-form" method="get" role="search" data-wt-ri-form>'
        . '<input type="hidden" name="wt_w" value="' . h($id) . '">'
        . '<label class="wt-sr" for="wt-ri-q-' . $id . '">La tua domanda</label>'
        . '<input type="search" id="wt-ri-q-' . $id . '" name="wt_d" maxlength="200" required autocomplete="off" value="' . h($q) . '" placeholder="' . h(wt_testo($v['segnaposto'] ?? '', 120)) . '">'
        . '<span class="wt-esca" aria-hidden="true"><label>Lascia vuoto<input type="text" name="wt_sito" tabindex="-1" autocomplete="off"></label></span>'
        . '<button type="submit" class="wt-btn">' . (function_exists('icona_svg') ? icona_svg('cerca') : '') . '<span>' . h(wt_testo($v['pulsante'] ?? '', 60) ?: 'Cerca la risposta') . '</span></button></form>'
        . '<div class="wt-ri-esito" id="wt-ri-esito-' . $id . '" aria-live="polite">' . $risultato . '</div>' . $admin . '</section>';
});

/** La risposta a una domanda: la domanda frequente più vicina, le pagine che ne parlano, o "non ho trovato" (contata, anonima). */
function wt_risposte_html(string $q, array $proprie, string $contatti, string $contattiTesto): string {
    if (!wt_domande_permesso()) return '<p class="wt-ri-nulla" role="status">Hai fatto molte domande in poco tempo: riprova fra un po\'.</p>';
    $r = wt_risposte_cerca($q, $proprie);
    $scrivi = $contatti !== '' ? '<p class="wt-ri-scrivi"><a href="' . h($contatti) . '">' . h($contattiTesto) . '</a></p>' : '';
    if (!$r['faq'] && !$r['pagine']) {
        wt_domande_conta($q);
        return '<div class="wt-ri-nulla"><p>Non abbiamo trovato una risposta a "' . h($q) . '".</p>' . $scrivi . '</div>';
    }
    $o = '';
    if ($r['faq']) {
        [$dom, $risp, $link, $tit] = $r['faq'];
        $o .= '<div class="wt-ri-risposta"><p class="wt-ri-dom">' . h($dom) . '</p><div class="wt-ri-testo">' . editor_paragrafi($risp) . '</div>'
            . ($link !== '' ? '<a class="wt-ri-link" href="' . h($link) . '">' . h($tit !== '' ? 'Leggi la pagina: ' . $tit : 'Per saperne di più') . '</a>' : '') . '</div>';
    }
    if ($r['pagine']) {
        $o .= '<div class="wt-ri-pagine"><p>' . ($r['faq'] ? 'Ne parlano anche:' : 'Forse trovi la risposta qui:') . '</p><ul>';
        foreach ($r['pagine'] as [$t, $u, $e]) $o .= '<li><a href="' . h($u) . '">' . h($t) . '</a>' . ($e !== '' ? '<small>' . h($e) . '</small>' : '') . '</li>';
        $o .= '</ul></div>';
    }
    return $o . $scrivi;
}
