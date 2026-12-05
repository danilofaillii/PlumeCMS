<?php
/**
 * 3.0.0, gruppo contenuti: undici widget per contenuti e dati, nel gruppo "Contenuti e dati" della tavolozza.
 *
 *   ricetta           Ricetta: porzioni con il ricalcolo delle dosi, tempi, ingredienti in gruppi, passi, allergeni, stampa, dati Recipe
 *   chi_ha_scritto    Chi ha scritto: il riquadro dell'autore (dal profilo pubblico dell'utente, includes/autori.php, o scritto qui)
 *   sfoglia_pdf       Sfoglia il PDF: il visualizzatore del browser in un riquadro, copertina, Apri e Scarica
 *   lettore_audio     Lettore audio: velocità, salto di 15 secondi, capitoli, trascrizione, puntate, dati PodcastEpisode o AudioObject
 *   mappa_sito        Mappa del sito: le pagine secondo il menu, gli articoli per categoria
 *   grafico_dati      Grafico dai tuoi dati: SVG disegnato dal server da una tabella incollata o da un CSV
 *   tabella_cerca     Tabella che si cerca: ricerca, ordinamento, filtro, pagine; a schede al telefono
 *   numeri_vivo       Numeri dal vivo: contatori con i numeri veri del sito
 *   glossario_testi   Glossario nei testi: le parole del glossario con la definizione al passaggio o al tocco
 *   barra_lettura     Barra di lettura: avanzamento, tempo rimasto, torna all'inizio
 *   risposte_sito     Risposte dal sito: una domanda cercata fra le domande frequenti e le pagine, senza AI
 *
 * Il motore (tabelle, letture, conti) sta in includes/contenuti-motore.php; l'aspetto in sito/assets/contenuti.css, il
 * comportamento in sito/assets/contenuti.js, caricati solo nelle pagine che hanno uno di questi widget. Classi pubbliche wt-*.
 * Senza JavaScript ogni widget si legge: le parti che vivono solo con lo script nascono con l'attributo hidden.
 * Caricato da editor_carica_widget_esterni() dopo editor-widget-extra.php (le funzioni ewx_* ci sono già).
 * Niente variabili in cima al file: si carica dentro una funzione.
 */

require_once __DIR__ . '/contenuti-motore.php';
if (is_file(__DIR__ . '/scaricabili.php')) require_once __DIR__ . '/scaricabili.php';
if (is_file(__DIR__ . '/autori.php')) require_once __DIR__ . '/autori.php';

const WT_GRUPPO = 'Contenuti e dati';

/** Registra un widget del gruppo: definizione, disegno e i file del sito (contenuti.css e contenuti.js). */
function wt_registra(string $tipo, string $etichetta, string $icona, array $controlli, callable $disegna): void {
    editor_registra_widget($tipo, [
        'etichetta' => $etichetta, 'icona' => function_exists('icona_svg') ? (icona_svg($icona) ?: '*') : '*', 'gruppo' => WT_GRUPPO,
        'controlli' => array_values(array_filter($controlli)),
    ], function (array $v, array $ctx) use ($disegna, $tipo): string {
        try {
            return (string)$disegna($v, $ctx);
        } catch (Throwable $e) {
            error_log('widget ' . $tipo . ': ' . $e->getMessage());
            return !empty($ctx['anteprima']) ? ewx_vuoto('Questo widget non si è potuto disegnare: riprova o controlla i dati.') : '';
        }
    });
    editor_registra_asset($tipo, ['css' => ['contenuti.css'], 'js' => ['contenuti.js']]);
}

/** Le regole di stile comuni: titolo, testo, colore d'accento, riquadro. */
function wt_stile_comune(string $radice, bool $titolo = true): array {
    return array_merge(
        $titolo ? ewx_testo_stile('titolo', 'Titolo', $radice . ' .wt-titolo', '--wt-tc') : [],
        ewx_testo_stile('testo', 'Testo', $radice, '--wt-txt'),
        [ewx_col('accento', 'Colore d\'accento (pulsanti, segni)', '--wt-acc', 'Colori'),
         ewx_col('su_accento', 'Testo sopra l\'accento', '--wt-su-acc', 'Colori'),
         ewx_col('bordo_colore', 'Colore dei bordi e delle righe', '--wt-bordo', 'Colori')],
        ewx_riquadro_stile($radice)
    );
}

/** Un titolo del widget, se c'è: h2, h3 o h4. */
function wt_titolo(array $v, string $pred = 'h3'): string {
    $t = trim((string)($v['titolo'] ?? ''));
    if ($t === '') return '';
    $tag = in_array($v['livello'] ?? '', ['h2', 'h3', 'h4'], true) ? $v['livello'] : $pred;
    return "<$tag class=\"wt-titolo\">" . editor_evidenza($t) . "</$tag>";
}

function wt_livello(string $pred = 'h3'): array {
    return ec('livello', 'scelta', 'Livello del titolo', 'auto', 'contenuto', ['auto_tag' => $pred, 'opzioni' => ['auto' => 'Automatico (consigliato)', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4']]);
}

/** Una nota visibile solo nella tela dell'editor. */
function wt_nota_tela(array $ctx, string $testo): string {
    return !empty($ctx['anteprima']) ? '<p class="wt-nota-tela">' . h($testo) . '</p>' : '';
}

// =====================================================================================================================
// 1. Ricetta
// =====================================================================================================================

function wt_ricetta_predefinita(): array {
    $i = fn($g, $q, $u, $n) => ['gruppo' => $g, 'quantita' => $q, 'unita' => $u, 'nome' => $n];
    return [
        'ingredienti' => [
            $i('Per la pasta', '320', 'g', 'spaghetti'),
            $i('Per il sugo', '400', 'g', 'pomodori pelati'), $i('Per il sugo', '1', '', 'spicchio d\'aglio'), $i('Per il sugo', '3', 'cucchiai', 'olio extravergine d\'oliva'),
            $i('Per il sugo', '1/2', 'cucchiaino', 'sale'), $i('Per il sugo', 'q.b.', '', 'basilico fresco'),
        ],
        'passi' => [
            ['titolo' => 'Il sugo', 'testo' => 'In una padella scalda l\'olio con l\'aglio schiacciato. Quando l\'aglio è dorato toglilo e aggiungi i pelati schiacciati con una forchetta.', 'immagine' => ''],
            ['titolo' => 'La cottura', 'testo' => 'Sala e lascia cuocere a fuoco basso per 20 minuti, mescolando ogni tanto.', 'immagine' => ''],
            ['titolo' => 'La pasta', 'testo' => 'Cuoci gli spaghetti in acqua salata, scolali al dente e saltali nel sugo con qualche foglia di basilico.', 'immagine' => ''],
        ],
    ];
}

wt_registra('ricetta', 'Ricetta', 'libro-aperto', [
    ec('titolo', 'testo', 'Nome della ricetta', 'Spaghetti al pomodoro della Trattoria da Anna', 'contenuto', ['sezione' => 'Ricetta']),
    wt_livello('h2'),
    ec('immagine', 'immagine', 'Foto del piatto', '', 'contenuto', ['sezione' => 'Ricetta', 'aiuto' => 'Dai Media. Sul sito esce nella misura giusta per ogni schermo.']),
    ec('alt', 'testo', 'Testo alternativo della foto', '', 'contenuto', ['sezione' => 'Ricetta', 'aiuto' => 'Cosa si vede nella foto. Vuoto: il nome della ricetta.']),
    ec('descrizione', 'testolungo', 'Descrizione', 'Il piatto della domenica: pochi ingredienti, buoni, e venti minuti di pazienza.', 'contenuto', ['sezione' => 'Ricetta']),
    ec('porzioni', 'numero', 'Porzioni', 4, 'contenuto', ['min' => 1, 'max' => 100, 'sezione' => 'Porzioni e tempi', 'aiuto' => 'Le dosi degli ingredienti sono per queste porzioni. Sul sito chi legge può cambiarle con + e -.']),
    ec('porzioni_nome', 'testo', 'Come si chiamano le porzioni', 'porzioni', 'contenuto', ['sezione' => 'Porzioni e tempi', 'aiuto' => 'Per esempio porzioni, persone, pezzi, biscotti.']),
    ec('preparazione', 'numero', 'Preparazione (minuti)', 10, 'contenuto', ['min' => 0, 'max' => 10000, 'sezione' => 'Porzioni e tempi']),
    ec('cottura', 'numero', 'Cottura (minuti)', 25, 'contenuto', ['min' => 0, 'max' => 10000, 'sezione' => 'Porzioni e tempi']),
    ec('riposo', 'numero', 'Riposo o lievitazione (minuti)', 0, 'contenuto', ['min' => 0, 'max' => 10000, 'sezione' => 'Porzioni e tempi', 'aiuto' => 'Entra nel tempo totale, che si calcola da solo.']),
    ec('difficolta', 'scelta', 'Difficoltà', 'facile', 'contenuto', ['opzioni' => ['' => 'Non indicata', 'facile' => 'Facile', 'media' => 'Media', 'difficile' => 'Difficile'], 'sezione' => 'Porzioni e tempi']),
    ec('costo', 'scelta', 'Costo', 'basso', 'contenuto', ['opzioni' => ['' => 'Non indicato', 'basso' => 'Basso', 'medio' => 'Medio', 'alto' => 'Alto'], 'sezione' => 'Porzioni e tempi']),
    ec('ingredienti', 'ripetitore', 'Ingredienti', wt_ricetta_predefinita()['ingredienti'], 'contenuto', ['sezione' => 'Ingredienti', 'titolo_voce' => 'nome',
        'aiuto' => 'Gli ingredienti con lo stesso gruppo stanno insieme sotto il suo nome (per esempio "Per il sugo"). La quantità può essere 200, 1,5, 1/2 oppure q.b.',
        'campi' => [ec('gruppo', 'testo', 'Gruppo (facoltativo)', ''), ec('quantita', 'testo', 'Quantità', ''), ec('unita', 'testo', 'Unità (g, ml, cucchiai...)', ''), ec('nome', 'testo', 'Ingrediente', '')]]),
    ec('mostra_spunte', 'interruttore', 'Caselle da spuntare in cucina', true, 'contenuto', ['sezione' => 'Ingredienti']),
    ec('passi', 'ripetitore', 'Passi', wt_ricetta_predefinita()['passi'], 'contenuto', ['sezione' => 'Passi', 'titolo_voce' => 'titolo',
        'campi' => [ec('titolo', 'testo', 'Titolo del passo (facoltativo)', ''), ec('testo', 'testolungo', 'Cosa fare', ''), ec('immagine', 'immagine', 'Foto del passo (facoltativa)', '')]]),
    ec('consigli', 'testolungo', 'Consigli', 'Con i pomodorini freschi al posto dei pelati il sugo è pronto in 10 minuti.', 'contenuto', ['sezione' => 'Consigli e allergeni']),
    ec('allergeni', 'testo', 'Allergeni', 'glutine', 'contenuto', ['sezione' => 'Consigli e allergeni', 'aiuto' => 'Separati da virgole: i nomi (glutine, latte, uova...) o i numeri dell\'elenco europeo, come nel Menu del ristorante.']),
    ec('categoria', 'testo', 'Portata', 'Primo piatto', 'contenuto', ['sezione' => 'Per Google']),
    ec('cucina', 'testo', 'Cucina', 'Italiana', 'contenuto', ['sezione' => 'Per Google']),
    ec('parole', 'testo', 'Parole chiave', 'pasta, pomodoro, ricetta veloce', 'contenuto', ['sezione' => 'Per Google']),
    ec('calorie', 'testo', 'Calorie per porzione (facoltative)', '', 'contenuto', ['sezione' => 'Per Google', 'aiuto' => 'Solo il numero, per esempio 450.']),
    ec('autore', 'testo', 'Autore della ricetta', '', 'contenuto', ['sezione' => 'Per Google', 'aiuto' => 'Vuoto: l\'autore dell\'articolo se ha il profilo pubblico, altrimenti il sito.']),
    ec('dati_google', 'interruttore', 'Dati per Google (ricetta)', true, 'contenuto', ['sezione' => 'Per Google']),
    ec('mostra_stampa', 'interruttore', 'Pulsante "Stampa la ricetta"', true, 'contenuto', ['sezione' => 'Pulsanti']),
    ec('testo_stampa', 'testo', 'Testo del pulsante', 'Stampa la ricetta', 'contenuto', ['sezione' => 'Pulsanti', 'condizione' => ['mostra_stampa' => true]]),
    ...wt_stile_comune(' .wt-ricetta'),
    ...ewx_testo_stile('sottotitoli', 'Sottotitoli (Ingredienti, Procedimento)', ' .wt-ric-sotto', '--wt-st'),
], function (array $v, array $ctx): string {
    $titolo = wt_testo($v['titolo'] ?? '', 200);
    $porz = max(1, min(100, (int)($v['porzioni'] ?? 4)));
    $nomeP = wt_testo($v['porzioni_nome'] ?? '', 30) ?: 'porzioni';
    $prep = max(0, (int)($v['preparazione'] ?? 0)); $cott = max(0, (int)($v['cottura'] ?? 0)); $rip = max(0, (int)($v['riposo'] ?? 0));
    $tot = $prep + $cott + $rip;
    $ingredienti = array_values(array_filter((array)($v['ingredienti'] ?? []), fn($x) => is_array($x) && wt_testo($x['nome'] ?? '') !== ''));
    $passi = array_values(array_filter((array)($v['passi'] ?? []), fn($x) => is_array($x) && wt_testo($x['testo'] ?? '', 5000) !== ''));
    if ($titolo === '' && !$ingredienti) return !empty($ctx['anteprima']) ? ewx_vuoto('Scrivi il nome della ricetta e gli ingredienti nella scheda Contenuto') : '';
    $id = preg_replace('/[^a-z0-9]/', '', (string)($ctx['id'] ?? 'r')) ?: 'r';
    $foto = ewx_str($v['immagine'] ?? '');
    $foto = $foto !== '' && preg_match('~^(https?://|/)[^"\'<>\s]*$~', $foto) ? $foto : '';
    $alt = wt_testo($v['alt'] ?? '', 200) ?: $titolo;

    // Le informazioni in breve: tempi, difficoltà, costo.
    $info = '';
    foreach ([['Preparazione', $prep], ['Cottura', $cott], ['Riposo', $rip], ['Tempo totale', $tot]] as [$et, $m]) {
        if ($m > 0 && !($et === 'Tempo totale' && $m === $prep)) $info .= '<div class="wt-ric-dato"><dt>' . h($et) . '</dt><dd><time datetime="' . wt_durata_iso($m) . '">' . h(wt_durata_testo($m)) . '</time></dd></div>';
    }
    $diff = ['facile' => 'Facile', 'media' => 'Media', 'difficile' => 'Difficile'][$v['difficolta'] ?? ''] ?? '';
    $costo = ['basso' => 'Basso', 'medio' => 'Medio', 'alto' => 'Alto'][$v['costo'] ?? ''] ?? '';
    if ($diff !== '') $info .= '<div class="wt-ric-dato"><dt>Difficoltà</dt><dd>' . h($diff) . '</dd></div>';
    if ($costo !== '') $info .= '<div class="wt-ric-dato"><dt>Costo</dt><dd>' . h($costo) . '</dd></div>';

    // Ingredienti in gruppi, con le quantità che si ricalcolano.
    $lista = ''; $gruppo = null; $recipeIng = []; $k = 0;
    foreach ($ingredienti as $x) {
        $g = wt_testo($x['gruppo'] ?? '', 80);
        if ($gruppo === null || $g !== $gruppo) {
            if ($gruppo !== null) $lista .= '</ul>';
            $lista .= ($g !== '' ? '<h4 class="wt-ric-gruppo">' . h($g) . '</h4>' : '') . '<ul class="wt-ric-ingredienti">';
            $gruppo = $g;
        }
        [$num, $qTesto] = wt_quantita(wt_testo($x['quantita'] ?? '', 20));
        $unita = wt_testo($x['unita'] ?? '', 30); $nome = wt_testo($x['nome'] ?? '', 120);
        $qHtml = $qTesto !== '' ? ($num !== null ? '<span class="wt-q" data-q="' . h((string)$num) . '">' . h(wt_quantita_testo($num)) . '</span>' : '<span class="wt-q-fissa">' . h($qTesto) . '</span>') : '';
        $riga = trim(($qHtml !== '' ? $qHtml . ' ' : '') . ($unita !== '' ? h($unita) . ' ' : '') . h($nome));
        $recipeIng[] = trim(($num !== null ? wt_quantita_testo($num) . ' ' : ($qTesto !== '' ? $qTesto . ' ' : '')) . ($unita !== '' ? $unita . ' ' : '') . $nome);
        $k++;
        $lista .= !empty($v['mostra_spunte'])
            ? '<li><input type="checkbox" id="wt-ing-' . $id . '-' . $k . '" class="wt-ric-spunta"><label for="wt-ing-' . $id . '-' . $k . '">' . $riga . '</label></li>'
            : '<li>' . $riga . '</li>';
    }
    if ($lista !== '') $lista .= '</ul>';

    // Passi numerati.
    $ol = ''; $howto = [];
    $url = ewx_url_pagina($ctx);
    foreach ($passi as $n => $p) {
        $pt = wt_testo($p['titolo'] ?? '', 120); $tx = trim(str_replace("\r", '', (string)($p['testo'] ?? '')));
        $im = ewx_str($p['immagine'] ?? ''); $im = $im !== '' && preg_match('~^(https?://|/)[^"\'<>\s]*$~', $im) ? $im : '';
        $ol .= '<li id="wt-passo-' . $id . '-' . ($n + 1) . '">' . ($pt !== '' ? '<h4 class="wt-ric-passo-titolo">' . h($pt) . '</h4>' : '') . editor_paragrafi($tx)
            . ($im !== '' ? '<img class="wt-ric-passo-foto" src="' . h($im) . '" alt="' . h($pt !== '' ? $pt : 'Passo ' . ($n + 1)) . '" loading="lazy" decoding="async">' : '') . '</li>';
        $howto[] = array_filter(['@type' => 'HowToStep', 'name' => $pt ?: null, 'text' => wt_testo($tx, 2000), 'url' => $url . '#wt-passo-' . $id . '-' . ($n + 1), 'image' => $im !== '' ? wt_assoluto($im) : null]);
    }
    $allergeni = wt_allergeni((string)($v['allergeni'] ?? ''));
    $consigli = trim((string)($v['consigli'] ?? ''));
    $stampa = !empty($v['mostra_stampa']) ? '<button type="button" class="wt-btn wt-ric-stampa" data-wt-stampa hidden>' . (function_exists('icona_svg') ? icona_svg('stampante') : '') . '<span>' . h(wt_testo($v['testo_stampa'] ?? '', 60) ?: 'Stampa la ricetta') . '</span></button>' : '';
    $porzioni = '<div class="wt-ric-porzioni" data-wt-porzioni="' . $porz . '">'
        . '<span class="wt-ric-porz-et" id="wt-porz-' . $id . '">' . h(ucfirst($nomeP)) . '</span>'
        . '<button type="button" class="wt-ric-meno" data-wt-porz="-1" aria-label="Una porzione in meno" hidden>-</button>'
        . '<output class="wt-ric-porz-n" aria-live="polite" aria-labelledby="wt-porz-' . $id . '">' . $porz . '</output>'
        . '<button type="button" class="wt-ric-piu" data-wt-porz="1" aria-label="Una porzione in più" hidden>+</button></div>';

    $out = '<article class="wt-ricetta" id="wt-ricetta-' . $id . '" data-wt-ricetta>'
        . '<header class="wt-ric-testa">' . wt_titolo(['titolo' => $titolo] + $v, 'h2')
        . (trim((string)($v['descrizione'] ?? '')) !== '' ? '<div class="wt-ric-descr">' . editor_paragrafi((string)$v['descrizione']) . '</div>' : '')
        . ($info !== '' ? '<dl class="wt-ric-info">' . $info . '</dl>' : '') . '</header>'
        . ($foto !== '' ? '<figure class="wt-ric-foto"><img src="' . h($foto) . '" alt="' . h($alt) . '" loading="lazy" decoding="async"></figure>' : '')
        . '<div class="wt-ric-corpo"><section class="wt-ric-col-ing" aria-labelledby="wt-ing-t-' . $id . '"><h3 class="wt-ric-sotto" id="wt-ing-t-' . $id . '">Ingredienti</h3>' . $porzioni . $lista . '</section>'
        . '<section class="wt-ric-col-passi" aria-labelledby="wt-passi-t-' . $id . '"><h3 class="wt-ric-sotto" id="wt-passi-t-' . $id . '">Procedimento</h3><ol class="wt-ric-passi">' . $ol . '</ol></section></div>'
        . ($consigli !== '' ? '<aside class="wt-ric-consigli"><h3 class="wt-ric-sotto">Consigli</h3>' . editor_paragrafi($consigli) . '</aside>' : '')
        . ($allergeni ? '<p class="wt-ric-allergeni"><b>Allergeni:</b> ' . h(implode(', ', $allergeni)) . '</p>' : '')
        . ($stampa !== '' ? '<div class="wt-ric-azioni">' . $stampa . '</div>' : '')
        . '</article>';

    if (!empty($v['dati_google']) && empty($ctx['anteprima']) && $titolo !== '') {
        $autore = wt_testo($v['autore'] ?? '', 120);
        $ctxC = wt_contesto();
        $author = null;
        if ($autore !== '') $author = ['@type' => 'Person', 'name' => $autore];
        elseif (function_exists('autori_di') && ($a = autori_di((int)($ctxC['riga']['autore_id'] ?? 0)))) $author = ['@id' => autori_jsonld($a)['@id']];
        elseif (function_exists('seo_jsonld_id')) $author = ['@id' => seo_jsonld_id('servizio')];
        $cal = wt_numero((string)($v['calorie'] ?? ''));
        $out .= wt_jsonld(array_filter([
            '@type' => 'Recipe', '@id' => $url . '#ricetta-' . $id, 'name' => $titolo,
            'image' => $foto !== '' ? [wt_assoluto($foto)] : null,
            'description' => wt_testo((string)($v['descrizione'] ?? ''), 500) ?: null,
            'recipeYield' => $porz . ' ' . $nomeP,
            'prepTime' => wt_durata_iso($prep) ?: null, 'cookTime' => wt_durata_iso($cott) ?: null, 'totalTime' => wt_durata_iso($tot) ?: null,
            'recipeCategory' => wt_testo($v['categoria'] ?? '', 80) ?: null, 'recipeCuisine' => wt_testo($v['cucina'] ?? '', 80) ?: null,
            'keywords' => wt_testo($v['parole'] ?? '', 200) ?: null,
            'recipeIngredient' => $recipeIng ?: null, 'recipeInstructions' => $howto ?: null,
            'nutrition' => $cal !== null && $cal > 0 ? ['@type' => 'NutritionInformation', 'calories' => wt_num_it($cal, 0) . ' kcal'] : null,
            'author' => $author, 'inLanguage' => 'it-IT',
        ], fn($x) => $x !== null && $x !== ''));
    }
    return $out;
});

// =====================================================================================================================
// 2. Chi ha scritto
// =====================================================================================================================

/** Le scelte della tendina "Di chi": l'autore dell'articolo, un profilo, oppure scritto qui. */
function wt_autori_opzioni(): array {
    $o = ['articolo' => 'L\'autore dell\'articolo (dal suo profilo)'];
    if (function_exists('autori_scelte')) { try { foreach (autori_scelte() as $uid => $n) $o[(string)$uid] = 'Il profilo di ' . $n; } catch (Throwable $e) {} }
    $o['scritto'] = 'Scritto qui sotto';
    return $o;
}

/** L'icona di un profilo sul web dal suo indirizzo. */
function wt_icona_social(string $u): array {
    $h = strtolower((string)parse_url($u, PHP_URL_HOST));
    foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'pinterest' => 'Pinterest', 'github' => 'GitHub', 'spotify' => 'Spotify', 'telegram' => 'Telegram'] as $k => $n) {
        if (str_contains($h, $k)) return [$k, $n];
    }
    if (preg_match('/(^|\.)(x|twitter)\.com$/', $h)) return ['x-social', 'X'];
    return ['globo', preg_replace('/^www\./', '', $h) ?: 'Sito'];
}

wt_registra('chi_ha_scritto', 'Chi ha scritto', 'utente-cerchio', [
    ec('chi', 'scelta', 'Di chi', 'articolo', 'contenuto', ['opzioni' => wt_autori_opzioni(), 'accetta' => '/^\d{1,9}$/', 'sezione' => 'Autore',
        'aiuto' => 'I profili si scrivono in Utenti, Modifica, riquadro "Profilo pubblico dell\'autore". Nel riquadro "Aggiungi sempre alla fine" degli articoli usa "L\'autore dell\'articolo".']),
    ec('nome', 'testo', 'Nome', 'Anna Rossi', 'contenuto', ['sezione' => 'Autore', 'condizione' => ['chi' => 'scritto']]),
    ec('ruolo', 'testo', 'Ruolo', 'Cuoca e titolare della Trattoria da Anna', 'contenuto', ['sezione' => 'Autore', 'condizione' => ['chi' => 'scritto']]),
    ec('foto', 'immagine', 'Foto', '', 'contenuto', ['sezione' => 'Autore', 'condizione' => ['chi' => 'scritto']]),
    ec('bio', 'testolungo', 'Biografia', 'Cucina da trent\'anni e scrive le ricette come le racconterebbe a un\'amica.', 'contenuto', ['sezione' => 'Autore', 'condizione' => ['chi' => 'scritto']]),
    ec('link_pagina', 'testo', 'Link alla pagina dell\'autore (facoltativo)', '', 'contenuto', ['sezione' => 'Autore', 'condizione' => ['chi' => 'scritto']]),
    ec('profili', 'ripetitore', 'Profili sul web', [], 'contenuto', ['sezione' => 'Autore', 'condizione' => ['chi' => 'scritto'], 'max_voci' => 8, 'titolo_voce' => 'indirizzo',
        'campi' => [ec('indirizzo', 'testo', 'Indirizzo (https://...)', '')]]),
    ec('occhiello', 'testo', 'Occhiello', 'Chi ha scritto', 'contenuto', ['sezione' => 'Aspetto']),
    ec('disposizione', 'scelta', 'Disposizione', 'orizzontale', 'contenuto', ['opzioni' => ['orizzontale' => 'Foto a sinistra', 'verticale' => 'Foto sopra, al centro'], 'sezione' => 'Aspetto']),
    ec('mostra_tutti', 'interruttore', 'Link "Tutti gli articoli di..."', true, 'contenuto', ['sezione' => 'Aspetto']),
    ec('dati_google', 'interruttore', 'Dati per Google (la persona che ha scritto)', true, 'contenuto', ['sezione' => 'Aspetto', 'aiuto' => 'Con un profilo pubblico i dati ci sono già: il widget non li ripete.']),
    ...wt_stile_comune(' .wt-autore', false),
    ...ewx_testo_stile('nome', 'Nome', ' .wt-autore-nome', '--wt-tc'),
    ewx_var('foto_misura', 'Misura della foto', '--wt-foto', 'Foto', ['d' => ['v' => 96, 'u' => 'px']], ['intervalli' => ['px' => [40, 240, 1]]]),
], function (array $v, array $ctx): string {
    $chi = (string)($v['chi'] ?? 'articolo');
    $prof = null; $profiloArticolo = false;
    if ($chi === 'articolo') {
        $c = wt_contesto();
        if (function_exists('autori_di')) $prof = autori_di((int)($c['riga']['autore_id'] ?? 0));
        $profiloArticolo = $prof !== null;
        if (!$prof) {
            if (empty($ctx['anteprima'])) return '';
            // Nella tela: un esempio, con l'avviso.
            return wt_nota_tela($ctx, 'Esempio: sul sito qui esce l\'autore dell\'articolo, se ha il profilo pubblico acceso (Utenti, Modifica). Senza, il widget non mostra niente.')
                . wt_autore_html(['nome' => 'Anna Rossi', 'ruolo' => 'Autrice', 'foto' => '', 'bio' => 'Qui la biografia dal profilo pubblico.', 'url' => '', 'profili' => [], 'tutti' => ''], $v, false);
        }
    } elseif (ctype_digit($chi)) {
        $prof = function_exists('autori_di') ? autori_di((int)$chi) : null;
        if (!$prof) return !empty($ctx['anteprima']) ? ewx_vuoto('Questo profilo non è più pubblico: scegline un altro o scrivi i dati a mano') : '';
    }
    if ($prof) {
        $dati = ['nome' => (string)$prof['nome'], 'ruolo' => (string)$prof['ruolo'], 'foto' => (string)$prof['foto'], 'bio' => (string)$prof['bio'],
            'url' => autori_url($prof), 'profili' => autori_elenco((string)$prof['profili']), 'tutti' => autori_url($prof)];
        $out = wt_autore_html($dati, $v, $profiloArticolo);
        // Il profilo di un altro utente: la sua Person, unita al grafo (lo stesso @id non si ripete).
        if (!$profiloArticolo && !empty($v['dati_google']) && empty($ctx['anteprima'])) $out .= wt_jsonld(autori_jsonld($prof));
        return $out;
    }
    $nome = wt_testo($v['nome'] ?? '', 150);
    if ($nome === '') return !empty($ctx['anteprima']) ? ewx_vuoto('Scrivi il nome di chi ha scritto') : '';
    $profili = [];
    foreach ((array)($v['profili'] ?? []) as $p) { $u = trim((string)($p['indirizzo'] ?? '')); if (preg_match('~^https://[^\s"<>]{3,400}$~i', $u) && filter_var($u, FILTER_VALIDATE_URL)) $profili[] = $u; }
    $foto = ewx_str($v['foto'] ?? ''); $foto = $foto !== '' && preg_match('~^(https?://|/)[^"\'<>\s]*$~', $foto) ? $foto : '';
    $link = editor_link_sicuro((string)($v['link_pagina'] ?? ''));
    $out = wt_autore_html(['nome' => $nome, 'ruolo' => wt_testo($v['ruolo'] ?? '', 150), 'foto' => $foto, 'bio' => mb_substr(trim((string)($v['bio'] ?? '')), 0, 2000), 'url' => $link, 'profili' => $profili, 'tutti' => ''], $v, false);
    if (!empty($v['dati_google']) && empty($ctx['anteprima']) && function_exists('seo_jsonld_id')) {
        // Scritto a mano: la persona del sito (l'author degli articoli) riceve i dati che le mancano; se la persona del sito non
        // c'è nel grafo, questo nodo diventa lei. Un solo nodo, mai una seconda persona a parte.
        $out .= wt_jsonld(array_filter(['@type' => 'Person', '@id' => seo_jsonld_id('persona'), 'name' => $nome, 'jobTitle' => wt_testo($v['ruolo'] ?? '', 150) ?: null,
            'description' => wt_testo((string)($v['bio'] ?? ''), 500) ?: null, 'image' => $foto !== '' ? wt_assoluto($foto) : null, 'url' => $link !== '' ? wt_assoluto($link) : null, 'sameAs' => $profili ?: null]));
    }
    return $out;
});

/** Il riquadro dell'autore. $sostituisce: è lo stesso autore del riquadro automatico dell'articolo (che allora si nasconde). */
function wt_autore_html(array $d, array $v, bool $sostituisce): string {
    $disp = ($v['disposizione'] ?? '') === 'verticale' ? 'verticale' : 'orizzontale';
    $occ = wt_testo($v['occhiello'] ?? '', 60);
    $foto = $d['foto'] !== '' ? '<img class="wt-autore-foto" src="' . h($d['foto']) . '" alt="' . h($d['nome']) . '" width="96" height="96" loading="lazy" decoding="async">'
        : '<span class="wt-autore-foto wt-autore-iniziali" aria-hidden="true">' . h(mb_strtoupper(mb_substr($d['nome'], 0, 1))) . '</span>';
    $nome = $d['url'] !== '' ? '<a href="' . h($d['url']) . '" rel="author">' . h($d['nome']) . '</a>' : h($d['nome']);
    $soc = '';
    foreach (array_slice($d['profili'], 0, 8) as $u) {
        [$ic, $nm] = wt_icona_social($u);
        $soc .= '<li><a href="' . h($u) . '" rel="me noopener" target="_blank">' . (function_exists('icona_svg') ? icona_svg($ic) : '') . '<span class="wt-sr">' . h($nm) . ' (si apre in una nuova scheda)</span></a></li>';
    }
    return '<aside class="wt-autore wt-autore-' . $disp . ($sostituisce ? ' wt-autore-sostituisce' : '') . '" aria-label="' . h($occ !== '' ? $occ : 'Chi ha scritto') . '">' . $foto
        . '<div class="wt-autore-corpo">' . ($occ !== '' ? '<span class="wt-autore-occhiello">' . h($occ) . '</span>' : '')
        . '<p class="wt-autore-nome">' . $nome . '</p>' . ($d['ruolo'] !== '' ? '<p class="wt-autore-ruolo">' . h($d['ruolo']) . '</p>' : '')
        . ($d['bio'] !== '' ? '<div class="wt-autore-bio">' . editor_paragrafi($d['bio']) . '</div>' : '')
        . ($soc !== '' ? '<ul class="wt-autore-social">' . $soc . '</ul>' : '')
        . (!empty($v['mostra_tutti']) && $d['tutti'] !== '' ? '<a class="wt-autore-tutti" href="' . h($d['tutti']) . '">Tutti gli articoli di ' . h($d['nome']) . '</a>' : '')
        . '</div></aside>';
}

// =====================================================================================================================
// 3. Sfoglia il PDF
// =====================================================================================================================

wt_registra('sfoglia_pdf', 'Sfoglia il PDF', 'pdf', [
    ec('pdf', 'scelta', 'PDF dal Download', '', 'contenuto', ['opzioni' => wt_opzioni_scaricabili('pdf', 'Nessuno: scrivo l\'indirizzo qui sotto'), 'accetta' => '/^[a-z0-9][a-z0-9._-]{0,120}$/', 'sezione' => 'PDF',
        'aiuto' => 'I PDF caricati in Download. Il pulsante Scarica conta gli scaricamenti come il resto del Download.']),
    ec('indirizzo', 'testo', 'Oppure l\'indirizzo di un PDF del sito', '', 'contenuto', ['sezione' => 'PDF', 'condizione' => ['pdf' => ''], 'aiuto' => 'Un file nella cartella dei media del sito, per esempio /uploads/listino.pdf. Niente indirizzi di altri siti.']),
    ec('titolo', 'testo', 'Titolo', 'Il nostro listino', 'contenuto', ['sezione' => 'Testi']),
    wt_livello('h3'),
    ec('descrizione', 'testolungo', 'Descrizione', '', 'contenuto', ['sezione' => 'Testi']),
    ec('copertina', 'immagine', 'Copertina', '', 'contenuto', ['sezione' => 'Testi', 'aiuto' => 'Si vede al telefono e dove il browser non mostra i PDF. Vuota: una copertina con il titolo.']),
    ec('altezza', 'numero', 'Altezza del riquadro (px)', 640, 'contenuto', ['min' => 300, 'max' => 1400, 'sezione' => 'Riquadro']),
    ec('mostra_apri', 'interruttore', 'Pulsante "Apri a tutto schermo"', true, 'contenuto', ['sezione' => 'Pulsanti']),
    ec('testo_apri', 'testo', 'Testo del pulsante', 'Apri a tutto schermo', 'contenuto', ['sezione' => 'Pulsanti', 'condizione' => ['mostra_apri' => true]]),
    ec('mostra_scarica', 'interruttore', 'Pulsante "Scarica"', true, 'contenuto', ['sezione' => 'Pulsanti']),
    ec('testo_scarica', 'testo', 'Testo del pulsante', 'Scarica il PDF', 'contenuto', ['sezione' => 'Pulsanti', 'condizione' => ['mostra_scarica' => true]]),
    ...wt_stile_comune(' .wt-pdf'),
], function (array $v, array $ctx): string {
    $s = wt_pdf_sorgente((string)($v['pdf'] ?? ''), (string)($v['indirizzo'] ?? ''));
    $titolo = wt_testo($v['titolo'] ?? '', 200);
    if (!$s) {
        if (empty($ctx['anteprima'])) return '';
        if (!empty($GLOBALS['wt_pdf_attivo'])) { $GLOBALS['wt_pdf_attivo'] = false; return '<div class="wt-pdf wt-pdf-esempio">' . wt_titolo($v) . ewx_vuoto('Questo PDF contiene codice, allegati o moduli che mandano dati: sul sito non si mostra. Salvalo di nuovo come PDF semplice e caricalo.') . '</div>'; }
        return '<div class="wt-pdf wt-pdf-esempio">' . wt_titolo($v) . ewx_vuoto('Scegli un PDF caricato in Download, oppure scrivi l\'indirizzo di un PDF del sito: qui si vedrà sfogliabile, con i pulsanti Apri e Scarica.') . '</div>';
    }
    $nomeT = $titolo !== '' ? $titolo : ($s['titolo'] ?: 'Documento PDF');
    $alt = (int)($v['altezza'] ?? 640);
    $cop = ewx_str($v['copertina'] ?? ''); $cop = $cop !== '' && preg_match('~^(https?://|/)[^"\'<>\s]*$~', $cop) ? $cop : '';
    $nuova = '<span class="wt-sr"> (si apre in una nuova scheda)</span>';
    $btn = '';
    if (!empty($v['mostra_apri'])) $btn .= '<a class="wt-btn" href="' . h($s['url']) . '" target="_blank" rel="noopener">' . (function_exists('icona_svg') ? icona_svg('espandi') : '') . '<span>' . h(wt_testo($v['testo_apri'] ?? '', 60) ?: 'Apri a tutto schermo') . '</span>' . $nuova . '</a>';
    if (!empty($v['mostra_scarica'])) $btn .= '<a class="wt-btn wt-btn-filo" href="' . h($s['scarica']) . '" download>' . (function_exists('icona_svg') ? icona_svg('download') : '') . '<span>' . h(wt_testo($v['testo_scarica'] ?? '', 60) ?: 'Scarica il PDF') . '</span>' . ($s['peso'] !== '' ? ' <small>(PDF, ' . h($s['peso']) . ')</small>' : '') . '</a>';
    $copertina = '<a class="wt-pdf-copertina" href="' . h($s['url']) . '" target="_blank" rel="noopener">'
        . ($cop !== '' ? '<img src="' . h($cop) . '" alt="" loading="lazy" decoding="async">' : '<span class="wt-pdf-finta" aria-hidden="true">' . (function_exists('icona_svg') ? icona_svg('pdf') : '') . '<b>' . h($nomeT) . '</b></span>')
        . '<span class="wt-pdf-apri-tel">Apri il PDF: ' . h($nomeT) . '</span>' . $nuova . '</a>';
    return '<div class="wt-pdf" data-wt-pdf>' . wt_titolo($v)
        . (trim((string)($v['descrizione'] ?? '')) !== '' ? '<div class="wt-descr">' . editor_paragrafi((string)$v['descrizione']) . '</div>' : '')
        . '<div class="wt-pdf-vista" style="--wt-pdf-h:' . $alt . 'px">'
        . (!empty($ctx['anteprima']) ? '<div class="wt-pdf-tela">' . $copertina . '<p>Sul sito qui si sfoglia il PDF nel visualizzatore del browser.</p></div>'
            : '<iframe class="wt-pdf-riquadro" src="' . h($s['url']) . '#view=FitH" title="' . h($nomeT) . ' (documento PDF)" loading="lazy"></iframe>')
        . '<div class="wt-pdf-ripiego">' . $copertina . '</div></div>'
        . ($btn !== '' ? '<div class="wt-azioni">' . $btn . '</div>' : '') . '</div>';
});

// =====================================================================================================================
// 4. Lettore audio
// =====================================================================================================================

wt_registra('lettore_audio', 'Lettore audio', 'cuffie', [
    ec('audio', 'scelta', 'File audio', '', 'contenuto', ['opzioni' => wt_opzioni_audio(), 'accetta' => '~^(d:[a-z0-9][a-z0-9._-]{0,120}|/[^\s"\'<>]{1,400})$~', 'sezione' => 'Audio',
        'aiuto' => 'Gli MP3 caricati in Download e i file audio della cartella audio dei media (MP3, M4A, OGG, WAV).']),
    ec('indirizzo', 'testo', 'Oppure l\'indirizzo di un file audio del sito', '', 'contenuto', ['sezione' => 'Audio', 'condizione' => ['audio' => '']]),
    ec('titolo', 'testo', 'Titolo', 'Puntata 1: come nasce un sugo', 'contenuto', ['sezione' => 'Testi']),
    wt_livello('h3'),
    ec('serie', 'testo', 'Nome del podcast (facoltativo)', 'Le chiacchiere della Trattoria', 'contenuto', ['sezione' => 'Testi', 'aiuto' => 'Con il nome del podcast i dati per Google dicono che è una puntata.']),
    ec('descrizione', 'testolungo', 'Descrizione', 'Anna racconta il sugo della domenica, dalla spesa al piatto.', 'contenuto', ['sezione' => 'Testi']),
    ec('copertina', 'immagine', 'Copertina', '', 'contenuto', ['sezione' => 'Testi']),
    ec('data', 'testo', 'Data (AAAA-MM-GG)', '', 'contenuto', ['sezione' => 'Testi']),
    ec('durata', 'testo', 'Durata (mm:ss o h:mm:ss)', '', 'contenuto', ['sezione' => 'Testi', 'aiuto' => 'Per i dati per Google. Sul sito il lettore la legge dal file.']),
    ec('capitoli', 'ripetitore', 'Capitoli', [['ora' => '0:00', 'titolo' => 'Benvenuti'], ['ora' => '1:30', 'titolo' => 'La spesa'], ['ora' => '6:10', 'titolo' => 'In cucina']], 'contenuto', ['sezione' => 'Capitoli', 'titolo_voce' => 'titolo', 'max_voci' => 40,
        'campi' => [ec('ora', 'testo', 'Quando comincia (mm:ss)', ''), ec('titolo', 'testo', 'Titolo', '')]]),
    ec('trascrizione', 'testolungo', 'Trascrizione', '', 'contenuto', ['sezione' => 'Trascrizione', 'aiuto' => 'Il testo dell\'audio, per chi non sente e per chi preferisce leggere. Sul sito si apre con un clic.']),
    ec('puntate', 'ripetitore', 'Altre puntate', [], 'contenuto', ['sezione' => 'Puntate', 'titolo_voce' => 'titolo', 'max_voci' => 30,
        'aiuto' => 'Un elenco di puntate da ascoltare nello stesso lettore. L\'indirizzo è un file audio del sito, oppure d: e il nome di un MP3 del Download.',
        'campi' => [ec('titolo', 'testo', 'Titolo', ''), ec('indirizzo', 'testo', 'Indirizzo del file', ''), ec('data', 'testo', 'Data', ''), ec('durata', 'testo', 'Durata', '')]]),
    ec('mostra_velocita', 'interruttore', 'Scelta della velocità', true, 'contenuto', ['sezione' => 'Comandi']),
    ec('mostra_salto', 'interruttore', 'Pulsanti indietro e avanti di 15 secondi', true, 'contenuto', ['sezione' => 'Comandi']),
    ec('mostra_scarica', 'interruttore', 'Link "Scarica"', false, 'contenuto', ['sezione' => 'Comandi']),
    ec('dati_google', 'interruttore', 'Dati per Google', true, 'contenuto', ['sezione' => 'Comandi']),
    ...wt_stile_comune(' .wt-audio'),
], function (array $v, array $ctx): string {
    $s = wt_audio_sorgente((string)($v['audio'] ?? ''), (string)($v['indirizzo'] ?? ''));
    $titolo = wt_testo($v['titolo'] ?? '', 200);
    $tela = !empty($ctx['anteprima']);
    if (!$s && !$tela) return '';
    $id = preg_replace('/[^a-z0-9]/', '', (string)($ctx['id'] ?? 'a')) ?: 'a';
    $cop = ewx_str($v['copertina'] ?? ''); $cop = $cop !== '' && preg_match('~^(https?://|/)[^"\'<>\s]*$~', $cop) ? $cop : '';
    $ic = fn($n) => function_exists('icona_svg') ? icona_svg($n) : '';
    $cap = '';
    foreach ((array)($v['capitoli'] ?? []) as $c) {
        $sec = wt_secondi((string)($c['ora'] ?? '')); $t = wt_testo($c['titolo'] ?? '', 120);
        if ($sec === null || $t === '') continue;
        $cap .= '<li><button type="button" class="wt-au-cap" data-wt-t="' . $sec . '"><time>' . h(wt_testo($c['ora'], 10)) . '</time> <span>' . h($t) . '</span></button></li>';
    }
    $pun = '';
    $puntate = [];
    foreach ((array)($v['puntate'] ?? []) as $p) {
        $ind = trim((string)($p['indirizzo'] ?? ''));
        $sp = str_starts_with($ind, 'd:') ? wt_audio_sorgente($ind, '') : wt_audio_sorgente('', $ind);
        $t = wt_testo($p['titolo'] ?? '', 150);
        if (!$sp || $t === '') continue;
        $puntate[] = $sp;
        $pun .= '<li><a class="wt-au-puntata" href="' . h($sp['url']) . '" data-wt-tipo="' . h($sp['tipo']) . '"><span class="wt-au-p-tit">' . h($t) . '</span>'
            . (wt_testo($p['data'] ?? '', 20) !== '' || wt_testo($p['durata'] ?? '', 10) !== '' ? ' <small>' . h(trim(wt_testo($p['data'] ?? '', 20) . ' ' . wt_testo($p['durata'] ?? '', 10))) . '</small>' : '') . '</a></li>';
    }
    $trascr = trim((string)($v['trascrizione'] ?? ''));
    $audioHtml = $s
        ? '<audio class="wt-au-nativo" controls preload="metadata" src="' . h($s['url']) . '">Il tuo browser non riproduce l\'audio: <a href="' . h($s['scarica']) . '">scarica il file</a>.</audio>'
        : '<p class="wt-nota-tela">Scegli un file audio: sul sito qui c\'è il lettore con velocità, salti di 15 secondi e capitoli.</p>';
    $vel = '';
    if (!empty($v['mostra_velocita'])) {
        $vel = '<label class="wt-au-vel"><span class="wt-sr">Velocità</span><select data-wt-vel>';
        foreach (['0.75' => '0,75x', '1' => '1x', '1.25' => '1,25x', '1.5' => '1,5x', '1.75' => '1,75x', '2' => '2x'] as $k => $t) $vel .= '<option value="' . $k . '"' . ((string)$k === '1' ? ' selected' : '') . '>' . $t . '</option>';
        $vel .= '</select></label>';
    }
    $salto = !empty($v['mostra_salto']);
    $barra = '<div class="wt-au-barra" ' . ($tela ? '' : 'hidden') . ' role="group" aria-label="Comandi del lettore">'
        . ($salto ? '<button type="button" class="wt-au-b" data-wt-salta="-15" aria-label="Indietro di 15 secondi">' . $ic('freccia-indietro') . '<small>15</small></button>' : '')
        . '<button type="button" class="wt-au-b wt-au-play" data-wt-play aria-label="Ascolta">' . $ic('play') . '</button>'
        . ($salto ? '<button type="button" class="wt-au-b" data-wt-salta="15" aria-label="Avanti di 15 secondi">' . $ic('freccia-tonda-destra') . '<small>15</small></button>' : '')
        . '<span class="wt-au-tempo" aria-live="off"><span data-wt-ora>0:00</span> / <span data-wt-dur>' . h(wt_testo($v['durata'] ?? '', 10) ?: '0:00') . '</span></span>'
        . '<input type="range" class="wt-au-pos" min="0" max="1000" value="0" step="1" aria-label="Posizione nell\'audio" data-wt-pos>'
        . $vel . '</div>';
    $out = '<div class="wt-audio" data-wt-audio id="wt-audio-' . $id . '">'
        . '<div class="wt-au-testa">' . ($cop !== '' ? '<img class="wt-au-copertina" src="' . h($cop) . '" alt="" width="120" height="120" loading="lazy" decoding="async">' : '<span class="wt-au-copertina wt-au-finta" aria-hidden="true">' . $ic('podcast') . '</span>')
        . '<div>' . (wt_testo($v['serie'] ?? '', 120) !== '' ? '<span class="wt-au-serie">' . h(wt_testo($v['serie'], 120)) . '</span>' : '') . wt_titolo($v)
        . (trim((string)($v['descrizione'] ?? '')) !== '' ? '<div class="wt-descr">' . editor_paragrafi((string)$v['descrizione']) . '</div>' : '') . '</div></div>'
        . $audioHtml . $barra
        . ($cap !== '' ? '<details class="wt-au-capitoli" open><summary>Capitoli</summary><ol>' . $cap . '</ol></details>' : '')
        . ($trascr !== '' ? '<details class="wt-au-trascrizione"><summary>Leggi la trascrizione</summary><div>' . editor_paragrafi($trascr) . '</div></details>' : '')
        . ($pun !== '' ? '<div class="wt-au-puntate"><h4>Altre puntate</h4><ol>' . $pun . '</ol></div>' : '')
        . (!empty($v['mostra_scarica']) && $s ? '<p><a class="wt-au-scarica" href="' . h($s['scarica']) . '" download>' . $ic('download') . ' Scarica il file audio</a></p>' : '')
        . '</div>';
    if ($s && !empty($v['dati_google']) && !$tela && $titolo !== '') {
        $dur = wt_secondi((string)($v['durata'] ?? ''));
        $data = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($v['data'] ?? '')) ? (string)$v['data'] : null;
        $media = array_filter(['@type' => 'AudioObject', 'contentUrl' => wt_assoluto($s['url']), 'encodingFormat' => $s['tipo'], 'duration' => $dur ? wt_secondi_iso($dur) : null,
            'transcript' => $trascr !== '' ? mb_substr($trascr, 0, 5000) : null]);
        $serie = wt_testo($v['serie'] ?? '', 120);
        $url = ewx_url_pagina($ctx);
        $base = ['@id' => $url . '#audio-' . $id, 'name' => $titolo, 'description' => wt_testo((string)($v['descrizione'] ?? ''), 500) ?: null, 'url' => $url, 'datePublished' => $data, 'image' => $cop !== '' ? wt_assoluto($cop) : null];
        $nodo = $serie !== ''
            ? ['@type' => 'PodcastEpisode'] + $base + ['associatedMedia' => $media, 'partOfSeries' => ['@type' => 'PodcastSeries', 'name' => $serie], 'timeRequired' => $media['duration'] ?? null]
            : ['@type' => 'AudioObject'] + $base + array_diff_key($media, ['@type' => 1]) + ['uploadDate' => $data];
        $out .= wt_jsonld(array_filter($nodo, fn($x) => $x !== null && $x !== ''));
    }
    return $out;
});

// =====================================================================================================================
// 5. Mappa del sito
// =====================================================================================================================

/** Il contenuto si vede nella mappa: non rimandato, indicizzato (niente noindex). */
function wt_mappa_ammesso(array $c): bool {
    if (!empty($c['rediretto'])) return false;
    $r = function_exists('seo_robots_effettivo') ? seo_robots_effettivo($c) : (string)($c['seo']['robots'] ?? 'index');
    return $r === 'index' || ($c['tipo'] === 'post' && $r !== 'noindex');
}

wt_registra('mappa_sito', 'Mappa del sito', 'mappa', [
    ec('titolo', 'testo', 'Titolo', 'Mappa del sito', 'contenuto', ['sezione' => 'Mappa']),
    wt_livello('h2'),
    ec('mostra_pagine', 'interruttore', 'Le pagine, come nel menu principale', true, 'contenuto', ['sezione' => 'Cosa mostrare']),
    ec('mostra_altre', 'interruttore', 'Le altre pagine (fuori dal menu)', true, 'contenuto', ['sezione' => 'Cosa mostrare']),
    ec('mostra_articoli', 'interruttore', 'Gli articoli, per categoria', true, 'contenuto', ['sezione' => 'Cosa mostrare']),
    ec('per_categoria', 'numero', 'Articoli per categoria', 5, 'contenuto', ['min' => 1, 'max' => 50, 'sezione' => 'Cosa mostrare', 'condizione' => ['mostra_articoli' => true],
        'aiuto' => 'Oltre, il link "Vedi tutti" porta alla pagina della categoria.']),
    ec('colonne', 'numero', 'Colonne', ['d' => 3, 't' => 2, 'm' => 1], 'contenuto', ['min' => 1, 'max' => 4, 'responsive' => true, 'sezione' => 'Disposizione']),
    ...wt_stile_comune(' .wt-mappa'),
    ...ewx_testo_stile('sezioni', 'Nomi delle sezioni', ' .wt-mappa-sez', '--wt-st'),
    ...ewx_testo_stile('link', 'Link', ' .wt-mappa a', '--wt-link'),
], function (array $v, array $ctx): string {
    ewx_css_colonne($ctx, ' .wt-mappa-griglia', $v['colonne'] ?? 3, 4);
    $tutti = function_exists('sito_contenuti_elenco') ? sito_contenuti_elenco('elenco') : [];
    $pagine = []; $articoli = [];
    foreach ($tutti as $c) {
        if (!wt_mappa_ammesso($c)) continue;
        if ($c['tipo'] === 'page') $pagine[$c['percorso']] = $c;
        elseif ($c['tipo'] === 'post') $articoli[] = $c;
    }
    $blocchi = '';
    $nelMenu = [];
    if (!empty($v['mostra_pagine'])) {
        if (!function_exists('menu_per_posizione') && is_file(__DIR__ . '/menu-nav.php')) require_once __DIR__ . '/menu-nav.php';
        $albero = '';
        try {
            $m = function_exists('menu_per_posizione') ? menu_per_posizione('principale') : null;
            if ($m) {
                $voci = function (array $vv, int $liv) use (&$voci, $pagine, &$nelMenu): string {
                    $o = '';
                    foreach ($vv as $x) {
                        $u = (string)($x['url'] ?? '#');
                        $nome = wt_testo($x['etichetta'] ?? ($x['nome'] ?? ''), 120);
                        $figli = !empty($x['figli']) && $liv < 3 ? $voci($x['figli'], $liv + 1) : '';
                        $interno = str_starts_with($u, '/') && !str_starts_with($u, '//');
                        $ok = $interno && ($u === '/' || isset($pagine[$u]) || str_starts_with($u, '/category/') || $u === (defined('SITO_PAGINA_BLOG') ? SITO_PAGINA_BLOG : '/blog/'));
                        if ($interno) $nelMenu[$u] = true;
                        if (($ok && $nome !== '') || $figli !== '') $o .= '<li>' . ($ok && $nome !== '' ? '<a href="' . h($u) . '">' . h($nome) . '</a>' : '<span>' . h($nome) . '</span>') . ($figli !== '' ? '<ul>' . $figli . '</ul>' : '') . '</li>';
                    }
                    return $o;
                };
                $albero = $voci(menu_voci_risolte($m), 1);
            }
        } catch (Throwable $e) { $albero = ''; }
        if ($albero !== '') $blocchi .= '<section class="wt-mappa-blocco"><h3 class="wt-mappa-sez">Pagine</h3><ul class="wt-mappa-albero">' . $albero . '</ul></section>';
    }
    if (!empty($v['mostra_altre'])) {
        $altre = '';
        foreach ($pagine as $u => $c) if (!isset($nelMenu[$u])) $altre .= '<li><a href="' . h($u) . '">' . h($c['titolo']) . '</a></li>';
        if ($altre !== '') $blocchi .= '<section class="wt-mappa-blocco"><h3 class="wt-mappa-sez">' . (!empty($v['mostra_pagine']) && $blocchi !== '' ? 'Altre pagine' : 'Pagine') . '</h3><ul>' . $altre . '</ul></section>';
    }
    if (!empty($v['mostra_articoli']) && $articoli) {
        $cat = function_exists('sito_categorie') ? sito_categorie() : [];
        $per = max(1, min(50, (int)($v['per_categoria'] ?? 5)));
        $gruppi = [];
        foreach ($articoli as $a) $gruppi[$a['categorie'][0] ?? ''][] = $a;
        foreach ($gruppi as $slug => $elenco) {
            $info = $cat[$slug] ?? null;
            if ($slug !== '' && $info && $info['robots'] === 'noindex') continue;
            $nome = $info['name'] ?? ($slug !== '' ? $slug : 'Altri articoli');
            $li = '';
            foreach (array_slice($elenco, 0, $per) as $a) $li .= '<li><a href="' . h($a['percorso']) . '">' . h($a['titolo']) . '</a></li>';
            $piu = count($elenco) > $per && $slug !== '' ? '<a class="wt-mappa-tutti" href="/category/' . h(rawurlencode($slug)) . '/">Vedi tutti i ' . count($elenco) . ' articoli di ' . h($nome) . '</a>' : '';
            $blocchi .= '<section class="wt-mappa-blocco"><h3 class="wt-mappa-sez">' . h($nome) . '</h3><ul>' . $li . '</ul>' . $piu . '</section>';
        }
    }
    if ($blocchi === '') return !empty($ctx['anteprima']) ? ewx_vuoto('La mappa si riempie con le pagine e gli articoli pubblicati') : '';
    return '<nav class="wt-mappa" aria-label="' . h(wt_testo($v['titolo'] ?? '', 80) ?: 'Mappa del sito') . '">' . wt_titolo($v, 'h2') . '<div class="wt-mappa-griglia">' . $blocchi . '</div></nav>';
});

// =====================================================================================================================
// 6. Grafico dai tuoi dati
// =====================================================================================================================

const WT_GRAFICO_TIPI = ['barre' => 'Barre', 'orizzontali' => 'Barre orizzontali', 'linee' => 'Linee', 'area' => 'Area', 'torta' => 'Torta', 'ciambella' => 'Ciambella'];

/** I dati del grafico: [etichette, serie => [nome, valori]] dalla tabella (prima colonna le etichette, le altre i numeri). */
function wt_grafico_dati(array $testa, array $righe): array {
    $etichette = []; $serie = [];
    $nc = min(count($testa), WT_GRAFICO_SERIE + 1);
    for ($j = 1; $j < $nc; $j++) $serie[$j] = ['nome' => $testa[$j] !== '' ? $testa[$j] : 'Serie ' . $j, 'valori' => []];
    foreach (array_slice($righe, 0, WT_GRAFICO_RIGHE) as $r) {
        $etichette[] = $r[0] ?? '';
        for ($j = 1; $j < $nc; $j++) $serie[$j]['valori'][] = wt_numero($r[$j] ?? '');
    }
    // una serie senza nessun numero non si disegna
    $serie = array_values(array_filter($serie, fn($s) => count(array_filter($s['valori'], fn($x) => $x !== null)) > 0));
    return [$etichette, $serie];
}

/** Un passo "rotondo" per l'asse (1, 2, 2,5, 5 per una potenza di dieci). */
function wt_passo_asse(float $max, int $tacche = 5): float {
    if ($max <= 0) return 1;
    $grezzo = $max / $tacche;
    $p = 10 ** floor(log10($grezzo));
    foreach ([1, 2, 2.5, 5, 10] as $m) if ($grezzo <= $m * $p) return $m * $p;
    return 10 * $p;
}

/** Il testo dentro un SVG, accorciato se è lungo. */
function wt_svg_t(string $s, int $max = 18): string {
    return h(mb_strlen($s) > $max ? mb_substr($s, 0, $max - 1) . '…' : $s);
}

/** Il disegno SVG del grafico. */
function wt_grafico_svg(string $tipo, array $et, array $serie, array $o): string {
    $W = 720; $H = (int)$o['altezza'];
    $unita = $o['unita'];
    $fmt = fn(?float $x) => $x === null ? '' : wt_num_it($x, 2) . $unita;
    $trame = $o['trame'] ? ' wt-con-trame' : '';
    $defs = '<defs>'
        . '<pattern id="' . $o['id'] . '-t2" width="8" height="8" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><rect width="8" height="8" class="wt-tr-fondo wt-s2"/><line x1="0" y1="0" x2="0" y2="8" class="wt-tr-segno"/></pattern>'
        . '<pattern id="' . $o['id'] . '-t3" width="7" height="7" patternUnits="userSpaceOnUse"><rect width="7" height="7" class="wt-tr-fondo wt-s3"/><circle cx="3.5" cy="3.5" r="1.4" class="wt-tr-punto"/></pattern>'
        . '<pattern id="' . $o['id'] . '-t4" width="8" height="8" patternUnits="userSpaceOnUse"><rect width="8" height="8" class="wt-tr-fondo wt-s4"/><path d="M0 4H8M4 0V8" class="wt-tr-segno"/></pattern>'
        . '<pattern id="' . $o['id'] . '-t5" width="8" height="8" patternUnits="userSpaceOnUse" patternTransform="rotate(-45)"><rect width="8" height="8" class="wt-tr-fondo wt-s5"/><line x1="0" y1="0" x2="0" y2="8" class="wt-tr-segno"/></pattern>'
        . '<pattern id="' . $o['id'] . '-t6" width="6" height="6" patternUnits="userSpaceOnUse"><rect width="6" height="6" class="wt-tr-fondo wt-s6"/><rect width="2" height="2" class="wt-tr-punto"/></pattern>'
        . '</defs>';
    $riemp = function (int $i) use ($o): string {
        $k = ($i % WT_GRAFICO_SERIE) + 1;
        return $o['trame'] && $k > 1 ? ' style="fill:url(#' . $o['id'] . '-t' . $k . ')"' : '';
    };
    $svg = '';
    $n = count($et);
    if ($tipo === 'torta' || $tipo === 'ciambella') {
        $s = $serie[0];
        $vals = array_map(fn($x) => max(0.0, (float)$x), $s['valori']);
        $tot = array_sum($vals);
        if ($tot <= 0) return '';
        $cx = 200; $cy = $H / 2; $r = min(170, $H / 2 - 20); $ri = $tipo === 'ciambella' ? $r * 0.55 : 0;
        $a = -M_PI / 2; $legenda = ''; $ly = max(24, $cy - $n * 14);
        foreach ($vals as $i => $x) {
            if ($x <= 0) continue;
            $fr = $x / $tot; $b = $a + $fr * 2 * M_PI; $grande = $fr > 0.5 ? 1 : 0;
            $k = ($i % WT_GRAFICO_SERIE) + 1;
            $p = $fr >= 0.9999
                ? 'M' . ($cx - $r) . ' ' . $cy . 'a' . $r . ' ' . $r . ' 0 1 0 ' . (2 * $r) . ' 0a' . $r . ' ' . $r . ' 0 1 0 ' . (-2 * $r) . ' 0'
                : sprintf('M%.1f %.1fL%.1f %.1fA%.1f %.1f 0 %d 1 %.1f %.1fZ', $cx, $cy, $cx + $r * cos($a), $cy + $r * sin($a), $r, $r, $grande, $cx + $r * cos($b), $cy + $r * sin($b));
            $pct = wt_num_it($fr * 100, 1) . '%';
            $svg .= '<path class="wt-m wt-s' . $k . '"' . $riemp($i) . ' d="' . $p . '" tabindex="0" data-wt-v="' . h($et[$i] . ': ' . $fmt($x) . ' (' . $pct . ')') . '"><title>' . h($et[$i] . ': ' . $fmt($x) . ' (' . $pct . ')') . '</title></path>';
            if ($o['valori'] && $fr > 0.06) { $m = ($a + $b) / 2; $rr = $ri ? ($r + $ri) / 2 : $r * 0.62; $svg .= sprintf('<text x="%.1f" y="%.1f" class="wt-g-val-dentro" text-anchor="middle">%s</text>', $cx + $rr * cos($m), $cy + $rr * sin($m) + 4, h($pct)); }
            $legenda .= sprintf('<rect x="420" y="%.1f" width="14" height="14" rx="3" class="wt-s%d"%s/><text x="442" y="%.1f" class="wt-g-et">%s</text>', $ly, $k, $riemp($i), $ly + 12, wt_svg_t($et[$i] . '  ' . $pct, 34));
            $ly += 28;
            $a = $b;
        }
        if ($ri) $svg .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . round($ri, 1) . '" class="wt-g-buco"/>';
        return '<svg class="wt-g-svg' . $trame . '" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-labelledby="' . $o['id'] . '-tit ' . $o['id'] . '-des">' . '<title id="' . $o['id'] . '-tit">' . h($o['titolo']) . '</title><desc id="' . $o['id'] . '-des">' . h($o['desc']) . '</desc>' . $defs . $svg . $legenda . '</svg>';
    }
    // Assi: il massimo e il minimo di tutte le serie.
    $tuttiV = [];
    foreach ($serie as $s) foreach ($s['valori'] as $x) if ($x !== null) $tuttiV[] = $x;
    $max = max(0, max($tuttiV)); $min = min(0, min($tuttiV));
    $passo = wt_passo_asse(max($max - $min, 1e-9));
    $top = ceil($max / $passo) * $passo; $bot = floor($min / $passo) * $passo;
    if ($top == $bot) $top = $bot + $passo;
    $orizz = $tipo === 'orizzontali';
    $sx = $orizz ? 150 : 64; $dx = 24; $sy = 20; $gy = $orizz ? 30 : 56;
    $lw = $W - $sx - $dx; $lh = $H - $sy - $gy;
    $assi = '';
    for ($t = $bot; $t <= $top + $passo / 2; $t += $passo) {
        $f = ($t - $bot) / ($top - $bot);
        if ($orizz) { $x = $sx + $f * $lw; $assi .= sprintf('<line x1="%.1f" y1="%d" x2="%.1f" y2="%d" class="wt-g-griglia"/><text x="%.1f" y="%d" class="wt-g-asse" text-anchor="middle">%s</text>', $x, $sy, $x, $sy + $lh, $x, $sy + $lh + 18, h(wt_num_it($t, 2))); }
        else { $y = $sy + $lh - $f * $lh; $assi .= sprintf('<line x1="%d" y1="%.1f" x2="%d" y2="%.1f" class="wt-g-griglia"/><text x="%d" y="%.1f" class="wt-g-asse" text-anchor="end">%s</text>', $sx, $y, $sx + $lw, $y, $sx - 8, $y + 4, h(wt_num_it($t, 2))); }
    }
    $zero = fn(float $x) => ($x - $bot) / ($top - $bot);
    $ns = count($serie);
    if ($tipo === 'barre' || $orizz) {
        $banda = ($orizz ? $lh : $lw) / max(1, $n);
        $bar = min(48, $banda * 0.8 / $ns);
        foreach ($et as $i => $e) {
            $c0 = ($orizz ? $sy : $sx) + $i * $banda + ($banda - $bar * $ns) / 2;
            if ($orizz) $assi .= sprintf('<text x="%d" y="%.1f" class="wt-g-et" text-anchor="end">%s</text>', $sx - 8, $sy + $i * $banda + $banda / 2 + 4, wt_svg_t($e, 20));
            else $assi .= sprintf('<text x="%.1f" y="%d" class="wt-g-et" text-anchor="middle">%s</text>', $sx + $i * $banda + $banda / 2, $sy + $lh + 20, wt_svg_t($e, max(4, (int)($banda / 7))));
            foreach ($serie as $j => $s) {
                $x = $s['valori'][$i] ?? null;
                if ($x === null) continue;
                $a = $zero(0); $b = $zero($x);
                $k = ($j % WT_GRAFICO_SERIE) + 1;
                $lab = h(($ns > 1 ? $s['nome'] . ', ' : '') . $e . ': ' . $fmt($x));
                if ($orizz) {
                    $x1 = $sx + min($a, $b) * $lw; $w = abs($b - $a) * $lw; $y1 = $c0 + $j * $bar;
                    $svg .= sprintf('<rect class="wt-m wt-s%d"%s x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="3" tabindex="0" data-wt-v="%s"><title>%s</title></rect>', $k, $riemp($j), $x1, $y1, max(1, $w), $bar - 2, $lab, $lab);
                    if ($o['valori']) $svg .= sprintf('<text x="%.1f" y="%.1f" class="wt-g-val">%s</text>', $x1 + max(1, $w) + 6, $y1 + $bar / 2 + 3, h($fmt($x)));
                } else {
                    $y1 = $sy + $lh - max($a, $b) * $lh; $hh = abs($b - $a) * $lh; $x1 = $c0 + $j * $bar;
                    $svg .= sprintf('<rect class="wt-m wt-s%d"%s x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="3" tabindex="0" data-wt-v="%s"><title>%s</title></rect>', $k, $riemp($j), $x1, $y1, $bar - 2, max(1, $hh), $lab, $lab);
                    if ($o['valori'] && $bar >= 18) $svg .= sprintf('<text x="%.1f" y="%.1f" class="wt-g-val" text-anchor="middle">%s</text>', $x1 + ($bar - 2) / 2, $y1 - 5, h(wt_num_it($x, 1)));
                }
            }
        }
    } else {
        // Linee e area: un punto per categoria.
        $dxp = $n > 1 ? $lw / ($n - 1) : 0;
        foreach ($et as $i => $e) if ($n <= 14 || $i % (int)ceil($n / 14) === 0) $assi .= sprintf('<text x="%.1f" y="%d" class="wt-g-et" text-anchor="middle">%s</text>', $sx + $i * $dxp, $sy + $lh + 20, wt_svg_t($e, 10));
        $forme = ['circle', 'rect', 'diamond', 'triangle', 'circle', 'rect'];
        foreach ($serie as $j => $s) {
            $k = ($j % WT_GRAFICO_SERIE) + 1; $pt = []; $marchi = '';
            foreach ($s['valori'] as $i => $x) {
                if ($x === null) continue;
                $X = $sx + ($n > 1 ? $i * $dxp : $lw / 2); $Y = $sy + $lh - $zero($x) * $lh; $pt[] = [$X, $Y];
                $lab = h(($ns > 1 ? $s['nome'] . ', ' : '') . ($et[$i] ?? '') . ': ' . $fmt($x));
                $f = $forme[$j];
                $marchi .= match ($f) {
                    'rect' => sprintf('<rect class="wt-m wt-p wt-s%d" x="%.1f" y="%.1f" width="9" height="9" tabindex="0" data-wt-v="%s"><title>%s</title></rect>', $k, $X - 4.5, $Y - 4.5, $lab, $lab),
                    'diamond' => sprintf('<path class="wt-m wt-p wt-s%d" d="M%.1f %.1fl5.5 5.5-5.5 5.5-5.5-5.5Z" tabindex="0" data-wt-v="%s"><title>%s</title></path>', $k, $X, $Y - 5.5, $lab, $lab),
                    'triangle' => sprintf('<path class="wt-m wt-p wt-s%d" d="M%.1f %.1fl5.5 9.5h-11Z" tabindex="0" data-wt-v="%s"><title>%s</title></path>', $k, $X, $Y - 5.5, $lab, $lab),
                    default => sprintf('<circle class="wt-m wt-p wt-s%d" cx="%.1f" cy="%.1f" r="5" tabindex="0" data-wt-v="%s"><title>%s</title></circle>', $k, $X, $Y, $lab, $lab),
                };
                if ($o['valori'] && $n <= 12) $marchi .= sprintf('<text x="%.1f" y="%.1f" class="wt-g-val" text-anchor="middle">%s</text>', $X, $Y - 10, h(wt_num_it($x, 1)));
            }
            if (!$pt) continue;
            $d = 'M' . implode('L', array_map(fn($p) => sprintf('%.1f %.1f', $p[0], $p[1]), $pt));
            if ($tipo === 'area') $svg .= sprintf('<path class="wt-g-area wt-s%d"%s d="%sL%.1f %.1fL%.1f %.1fZ"/>', $k, $riemp($j), $d, end($pt)[0], $sy + $lh - $zero(0) * $lh, $pt[0][0], $sy + $lh - $zero(0) * $lh);
            $svg .= '<path class="wt-g-linea wt-l' . $k . '" d="' . $d . '"/>' . $marchi;
            // l'etichetta diretta della serie in fondo alla linea (non serve distinguere i colori)
            if ($ns > 1) $svg .= sprintf('<text x="%.1f" y="%.1f" class="wt-g-et wt-g-nome" text-anchor="end">%s</text>', min($W - 4, end($pt)[0]), end($pt)[1] - 12, wt_svg_t($s['nome'], 16));
        }
    }
    return '<svg class="wt-g-svg' . $trame . '" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-labelledby="' . $o['id'] . '-tit ' . $o['id'] . '-des"><title id="' . $o['id'] . '-tit">' . h($o['titolo']) . '</title><desc id="' . $o['id'] . '-des">' . h($o['desc']) . '</desc>' . $defs . $assi . $svg . '</svg>';
}

/** La tabella dei dati (sotto il grafico, per i lettori di schermo e per chi vuole i numeri). */
function wt_tabella_html(array $testa, array $righe, string $classe = '', string $didascalia = ''): string {
    $th = '';
    foreach ($testa as $t) $th .= '<th scope="col">' . h($t) . '</th>';
    $tb = '';
    foreach ($righe as $r) {
        $tb .= '<tr>';
        foreach ($r as $j => $c) $tb .= $j === 0 ? '<th scope="row" data-etichetta="' . h($testa[0] ?? '') . '">' . h($c) . '</th>' : '<td data-etichetta="' . h($testa[$j] ?? '') . '">' . h($c) . '</td>';
        $tb .= '</tr>';
    }
    return '<table class="' . $classe . '">' . ($didascalia !== '' ? '<caption class="wt-sr">' . h($didascalia) . '</caption>' : '') . '<thead><tr>' . $th . '</tr></thead><tbody>' . $tb . '</tbody></table>';
}

wt_registra('grafico_dati', 'Grafico dai tuoi dati', 'grafico-barre', [
    ec('titolo', 'testo', 'Titolo', 'Coperti per mese', 'contenuto', ['sezione' => 'Grafico']),
    wt_livello('h3'),
    ec('tipo', 'scelta', 'Tipo di grafico', 'barre', 'contenuto', ['opzioni' => WT_GRAFICO_TIPI, 'sezione' => 'Grafico', 'aiuto' => 'Torta e ciambella usano la prima colonna di numeri.']),
    ec('fonte', 'scelta', 'Da dove vengono i dati', 'incolla', 'contenuto', ['opzioni' => ['incolla' => 'Li incollo qui', 'csv' => 'Da un file CSV del Download'], 'sezione' => 'Dati']),
    ec('dati', 'testolungo', 'Dati', "Mese;Pranzo;Cena\nGennaio;320;410\nFebbraio;290;380\nMarzo;350;460\nAprile;410;520\nMaggio;460;610", 'contenuto', ['sezione' => 'Dati', 'condizione' => ['fonte' => 'incolla'],
        'aiuto' => 'Copia le celle dal foglio di calcolo e incollale qui. Prima riga: i nomi delle colonne. Prima colonna: le etichette. Le altre: i numeri (anche 1.234,5).']),
    ec('csv', 'scelta', 'File CSV', '', 'contenuto', ['opzioni' => wt_opzioni_scaricabili('csv', 'Scegli un file'), 'accetta' => '/^[a-z0-9][a-z0-9._-]{0,120}$/', 'sezione' => 'Dati', 'condizione' => ['fonte' => 'csv'],
        'aiuto' => 'I file CSV caricati in Download. Si usano le prime ' . WT_GRAFICO_RIGHE . ' righe.']),
    ec('unita', 'testo', 'Unità dopo i numeri', '', 'contenuto', ['sezione' => 'Dati', 'aiuto' => 'Per esempio " €", "%", " kg". Vuoto: niente.']),
    ec('descrizione', 'testolungo', 'Cosa dice il grafico, in una frase', 'A cena i coperti crescono più che a pranzo, soprattutto in primavera.', 'contenuto', ['sezione' => 'Testi', 'aiuto' => 'Si legge sotto il grafico e la legge il lettore di schermo.']),
    ec('mostra_valori', 'interruttore', 'I numeri scritti sul grafico', true, 'contenuto', ['sezione' => 'Aspetto']),
    ec('trame', 'interruttore', 'Trame diverse per ogni serie (per chi non distingue i colori)', true, 'contenuto', ['sezione' => 'Aspetto']),
    ec('mostra_tabella', 'interruttore', 'Pulsante "Mostra i dati in tabella"', true, 'contenuto', ['sezione' => 'Aspetto']),
    ec('altezza', 'numero', 'Altezza del disegno', 360, 'contenuto', ['min' => 220, 'max' => 800, 'sezione' => 'Aspetto']),
    ...wt_stile_comune(' .wt-grafico'),
    ewx_col('serie_1', 'Colore della prima serie', '--wt-c1', 'Serie'), ewx_col('serie_2', 'Colore della seconda serie', '--wt-c2', 'Serie'),
    ewx_col('serie_3', 'Colore della terza serie', '--wt-c3', 'Serie'), ewx_col('serie_4', 'Colore della quarta serie', '--wt-c4', 'Serie'),
    ewx_col('serie_5', 'Colore della quinta serie', '--wt-c5', 'Serie'), ewx_col('serie_6', 'Colore della sesta serie', '--wt-c6', 'Serie'),
    ewx_col('griglia_colore', 'Colore della griglia', '--wt-griglia', 'Serie'),
], function (array $v, array $ctx): string {
    $testo = ($v['fonte'] ?? 'incolla') === 'csv' ? wt_csv_scaricabile((string)($v['csv'] ?? '')) : (string)($v['dati'] ?? '');
    [$testa, $righe] = wt_tabella_da_testo($testo, WT_GRAFICO_RIGHE);
    [$et, $serie] = $testa ? wt_grafico_dati($testa, $righe) : [[], []];
    if (!$et || !$serie) return !empty($ctx['anteprima']) ? ewx_vuoto('Incolla una tabella: prima riga i nomi, prima colonna le etichette, poi i numeri') : '';
    $tipo = isset(WT_GRAFICO_TIPI[$v['tipo'] ?? '']) ? $v['tipo'] : 'barre';
    $id = 'wtg' . (preg_replace('/[^a-z0-9]/', '', (string)($ctx['id'] ?? '')) ?: bin2hex(random_bytes(3)));
    $titolo = wt_testo($v['titolo'] ?? '', 200);
    $desc = wt_testo((string)($v['descrizione'] ?? ''), 600);
    $leggi = $desc !== '' ? $desc : ($titolo !== '' ? $titolo : 'Grafico') . ': ' . count($et) . ' voci, ' . implode(', ', array_map(fn($s) => $s['nome'], $serie)) . '.';
    $svg = wt_grafico_svg($tipo, $et, $serie, ['id' => $id, 'altezza' => (int)($v['altezza'] ?? 360), 'unita' => wt_testo($v['unita'] ?? '', 8),
        'trame' => !empty($v['trame']), 'valori' => !empty($v['mostra_valori']), 'titolo' => $titolo !== '' ? $titolo : 'Grafico', 'desc' => $leggi]);
    if ($svg === '') return !empty($ctx['anteprima']) ? ewx_vuoto('La torta vuole numeri più grandi di zero') : '';
    $legenda = '';
    if (count($serie) > 1 && !in_array($tipo, ['torta', 'ciambella'], true)) {
        foreach ($serie as $j => $s) $legenda .= '<li><span class="wt-g-chiave wt-s' . (($j % WT_GRAFICO_SERIE) + 1) . (!empty($v['trame']) ? ' wt-tr' . (($j % WT_GRAFICO_SERIE) + 1) : '') . '" aria-hidden="true"></span>' . h($s['nome']) . '</li>';
        $legenda = '<ul class="wt-g-legenda" aria-label="Legenda">' . $legenda . '</ul>';
    }
    $nc = min(count($testa), WT_GRAFICO_SERIE + 1);
    $tab = !empty($v['mostra_tabella']) ? '<details class="wt-g-dati"><summary>Mostra i dati in tabella</summary><div class="wt-tab-scorre">'
        . wt_tabella_html(array_slice($testa, 0, $nc), array_map(fn($r) => array_slice($r, 0, $nc), array_slice($righe, 0, WT_GRAFICO_RIGHE)), 'wt-tabella', $titolo) . '</div></details>' : '';
    return '<figure class="wt-grafico wt-g-' . $tipo . '" data-wt-grafico>' . wt_titolo($v) . $legenda . '<div class="wt-g-disegno">' . $svg . '<div class="wt-g-fumetto" role="status" hidden></div></div>'
        . ($desc !== '' ? '<figcaption class="wt-descr">' . h($desc) . '</figcaption>' : '') . $tab . '</figure>';
});

require_once __DIR__ . '/editor-widget-contenuti-b.php';
