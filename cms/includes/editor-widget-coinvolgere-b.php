<?php
/**
 * 3.0.0: il secondo blocco dei widget per coinvolgere (lo carica editor-widget-coinvolgere.php): Idee votate, Storie, Video con
 * capitoli, Raccolta link, Obiettivo da raggiungere. Pezzi comuni (wc_registra, wc_stile, wc_form_apri...) nel file principale.
 */

// ------------------------------------------------------------
// 6. Idee votate
// ------------------------------------------------------------

wc_registra('idee_votate', 'Idee votate', 'lampadina', [
    ec('titolo', 'testo', 'Titolo', 'Cosa ti piacerebbe *trovare* da noi?', 'contenuto', ['sezione' => 'Testi', 'aiuto' => 'Le parole fra asterischi escono in evidenza.']),
    ec('intro', 'testolungo', 'Testo sopra', 'Proponi un\'idea o vota quelle degli altri: le più votate le mettiamo in lavorazione.', 'contenuto', ['sezione' => 'Testi']),
    ec('vuoto', 'testo', 'Testo quando non ci sono ancora idee', 'Ancora nessuna idea pubblicata: proponi la prima!', 'contenuto', ['sezione' => 'Testi']),
    ec('quante', 'numero', 'Quante idee mostrare', 20, 'contenuto', ['sezione' => 'Idee', 'min' => 1, 'max' => 100]),
    ec('proponi', 'interruttore', 'Chi visita può proporre idee', true, 'contenuto', ['sezione' => 'Proposte',
        'aiuto' => 'Le idee nuove escono solo dopo che le hai approvate, nel pannello in Sondaggi e idee.']),
    ec('pulsante', 'testo', 'Testo del pulsante per proporre', 'Proponi un\'idea', 'contenuto', ['sezione' => 'Proposte', 'condizione' => ['proponi' => true]]),
    ec('lista', 'scelta', 'Offri l\'iscrizione alla newsletter (lista)', '', 'contenuto', ['sezione' => 'Proposte', 'opzioni' => wc_liste_opzioni(), 'accetta' => '/^\d{1,9}$/', 'condizione' => ['proponi' => true],
        'aiuto' => 'Facoltativo: chi lascia l\'email può spuntare anche l\'iscrizione, con la doppia conferma di sempre.']),
    ec('consenso', 'testo', 'Testo della spunta privacy (vuoto: quello standard)', '', 'contenuto', ['sezione' => 'Proposte', 'condizione' => ['proponi' => true]]),
    ec('grazie', 'testo', 'Messaggio dopo la proposta', 'Grazie! La tua idea esce qui appena l\'abbiamo letta.', 'contenuto', ['sezione' => 'Proposte', 'condizione' => ['proponi' => true]]),
    wc_livello('h2'),
    ...wc_stile(),
], function (array $v, array $ctx): string {
    $id = wc_id($ctx);
    $ant = !empty($ctx['anteprima']);
    $lista = (int)$v['lista'];
    $f = wc_firma('idee', ['k' => $id, 'l' => $lista, 't' => time()]);
    if (function_exists('pp_scade')) pp_scade(time() + 300);
    $idee = [];
    try { $idee = wc_idee_pubbliche($id, max(1, min(100, (int)$v['quante']))); } catch (Throwable $e) { $idee = []; }
    if (!$idee && $ant) $idee = [
        ['id' => 0, 'titolo' => 'Corsi anche il sabato mattina', 'testo' => 'Durante la settimana lavoro: il sabato sarebbe perfetto.', 'stato' => 'lavorazione', 'risposta' => 'Partiamo a gennaio con due orari.', 'voti' => 18],
        ['id' => 0, 'titolo' => 'Prenotazione dal telefono', 'testo' => 'Un modo veloce per prenotare senza chiamare.', 'stato' => 'valutazione', 'risposta' => '', 'voti' => 11],
        ['id' => 0, 'titolo' => 'Parcheggio per le biciclette', 'testo' => '', 'stato' => 'fatto', 'risposta' => 'Fatto: tre posti davanti all\'ingresso.', 'voti' => 7],
    ];
    $esito = wc_esito($ctx);
    $voci = '';
    foreach ($idee as $x) {
        $stato = (string)$x['stato'];
        $votabile = in_array($stato, ['valutazione', 'lavorazione'], true);
        $iid = (int)$x['id'];
        $voto = $votabile
            ? wc_form_apri('voto_idea', $ctx, $f, 'wc-idea-vota', ' data-wc-voto-idea="' . $iid . '"' . ($ant ? ' data-wc-anteprima' : '')) . '<input type="hidden" name="idea" value="' . $iid . '">' . wc_esca()
              . '<button type="submit" class="wc-voti-btn" aria-label="Vota l\'idea: ' . h($x['titolo']) . '">' . icona_svg('freccia-su') . '<b class="wc-voti-n">' . (int)$x['voti'] . '</b><span class="wc-sr"> voti</span></button></form>'
            : '<span class="wc-voti-btn wc-voti-fermo">' . icona_svg('spunta') . '<b class="wc-voti-n">' . (int)$x['voti'] . '</b><span class="wc-sr"> voti</span></span>';
        $voci .= '<li class="wc-idea wc-st-' . h($stato) . '">' . $voto . '<div class="wc-idea-testo"><h3 class="wc-idea-titolo">' . h($x['titolo']) . '</h3>'
            . ($x['testo'] !== '' ? '<p>' . nl2br(h($x['testo']), false) . '</p>' : '')
            . '<span class="wc-stato">' . h(WC_STATI_IDEA[$stato] ?? '') . '</span>'
            . ($x['risposta'] !== '' ? '<p class="wc-idea-risposta"><b>La risposta:</b> ' . nl2br(h($x['risposta']), false) . '</p>' : '') . '</div></li>';
    }
    $elenco = $voci !== '' ? '<ul class="wc-idee">' . $voci . '</ul>' : '<p class="wc-nota">' . h(trim((string)$v['vuoto']) ?: 'Ancora nessuna idea.') . '</p>';
    $form = '';
    if (!empty($v['proponi'])) {
        $cons = trim((string)$v['consenso']);
        $cons = $cons !== '' ? h($cons) : 'Ho letto l&#039;<a href="/privacy-policy/" target="_blank">informativa privacy</a> e accetto che usiate la mia email per rispondermi su questa idea.';
        $ok = $esito === 'ok';
        $form = '<details class="wc-idea-nuova"' . ($esito !== '' && !$ok ? ' open' : '') . '><summary class="wc-btn">' . icona_svg('piu') . '<span>' . h(trim((string)$v['pulsante']) ?: 'Proponi un\'idea') . '</span></summary>'
            . wc_form_apri('idea', $ctx, $f, 'wc-idea-form', ' data-wc-idea data-grazie="' . h(trim((string)$v['grazie']) ?: 'Grazie!') . '"' . ($ant ? ' data-wc-anteprima' : ''))
            . '<label class="wc-campo"><span class="wc-etichetta">Titolo dell\'idea</span><input type="text" name="titolo" maxlength="120" minlength="3" required></label>'
            . '<label class="wc-campo"><span class="wc-etichetta">In due righe <small>(facoltativo)</small></span><textarea name="testo" rows="3" maxlength="400"></textarea></label>'
            . '<label class="wc-campo"><span class="wc-etichetta">La tua email <small>(facoltativa: per risponderti)</small></span><input type="email" name="email" maxlength="190" autocomplete="email" data-wc-email></label>'
            . '<label class="spunta wc-solo-email"><input type="checkbox" name="privacy" value="1"> <span>' . $cons . '</span></label>'
            . ($lista > 0 ? '<label class="spunta wc-solo-email"><input type="checkbox" name="newsletter" value="1"> <span>Iscrivimi anche alla newsletter (ti mandiamo un\'email per confermare).</span></label>' : '')
            . wc_esca() . '<button type="submit" class="wc-btn">Invia l\'idea</button><p class="wc-msg" role="status" aria-live="polite"></p></form></details>'
            . ($ok ? '<p class="wc-ok" role="status">' . h(trim((string)$v['grazie']) ?: 'Grazie!') . '</p>' : '');
    }
    return '<div class="wc-box wc-idee-box" id="wc-' . $id . '">' . wc_testa($v, $id) . (!in_array($esito, ['', 'ok'], true) ? wc_esito_html($esito) : '') . $elenco . $form
        . ($ant ? '<p class="ed-vuoto">Nella tela, se non ci sono ancora idee approvate, escono tre idee d\'esempio.</p>' : '') . '</div>';
});

// ------------------------------------------------------------
// 7. Storie
// ------------------------------------------------------------

wc_registra('storie', 'Storie', 'cerchio', [
    ec('storie', 'ripetitore', 'Storie', [
        ['titolo' => 'Novità', 'immagine' => '', 'video' => '', 'alt' => '', 'testo' => 'Il nuovo menu d\'autunno è arrivato.', 'pulsante' => 'Guarda il menu', 'link' => '/servizi/', 'secondi' => 5],
        ['titolo' => 'Dietro le quinte', 'immagine' => '', 'video' => '', 'alt' => '', 'testo' => 'Ogni mattina alle sei si comincia dalla pasta fresca.', 'pulsante' => '', 'link' => '', 'secondi' => 5],
        ['titolo' => 'Eventi', 'immagine' => '', 'video' => '', 'alt' => '', 'testo' => 'Venerdì sera musica dal vivo.', 'pulsante' => 'Prenota', 'link' => '/contatti/', 'secondi' => 5],
    ], 'contenuto', ['sezione' => 'Storie', 'max_voci' => 12, 'titolo_voce' => 'titolo', 'campi' => [
        ec('titolo', 'testo', 'Nome sotto il cerchio', 'Storia'),
        ec('immagine', 'immagine', 'Foto (verticale, dai Media)', ''),
        ec('video', 'video', 'Oppure un video breve (dai Media, MP4 o WebM)', ''),
        ec('alt', 'testo', 'Testo alternativo della foto', ''),
        ec('testo', 'testolungo', 'Testo sulla storia', ''),
        ec('pulsante', 'testo', 'Testo del pulsante (facoltativo)', ''),
        ec('link', 'testo', 'Link del pulsante', ''),
        ec('secondi', 'numero', 'Secondi sullo schermo (le foto)', 5, 'contenuto', ['min' => 2, 'max' => 30]),
    ]]),
    ec('mostra_titoli', 'interruttore', 'Nome sotto i cerchi', true, 'contenuto', ['sezione' => 'Cerchi']),
    ewx_var('cerchio', 'Grandezza dei cerchi', '--wc-st-d', 'Cerchi', ['d' => ['v' => 76, 'u' => 'px']]),
    ewx_col('anello', 'Colore dell\'anello', '--wc-acc', 'Cerchi'),
    ewx_col('anello_2', 'Secondo colore dell\'anello', '--wc-acc2', 'Cerchi'),
    ewx_tip('titoli_tipografia', 'Tipografia dei nomi', ' .wc-st-nome', 'Cerchi'),
    ewx_tip('storia_tipografia', 'Tipografia del testo sulla storia', ' .wc-st-testo', 'Storia'),
    ewx_tip('pulsante_tipografia', 'Tipografia', ' .wc-btn', 'Pulsante'),
    ewx_col('pulsante_colore', 'Colore del testo', '--wc-btc', 'Pulsante'),
    ewx_col('pulsante_sfondo', 'Sfondo', '--wc-bbg', 'Pulsante'),
], function (array $v, array $ctx): string {
    $id = wc_id($ctx);
    $ant = !empty($ctx['anteprima']);
    $st = [];
    foreach (array_slice((array)$v['storie'], 0, 12) as $s) {
        $img = trim((string)($s['immagine'] ?? ''));
        $vid = function_exists('editor_video_locale') ? editor_video_locale((string)($s['video'] ?? '')) : '';
        $t = trim((string)($s['testo'] ?? ''));
        if ($img === '' && $vid === '' && $t === '') continue;
        $st[] = ['titolo' => mb_substr(trim((string)($s['titolo'] ?? '')), 0, 40), 'img' => $img, 'vid' => $vid, 'alt' => trim((string)($s['alt'] ?? '')), 'testo' => $t,
            'pulsante' => trim((string)($s['pulsante'] ?? '')), 'link' => editor_link_sicuro((string)($s['link'] ?? '')), 'secondi' => max(2, min(30, (int)($s['secondi'] ?? 5)))];
    }
    if (!$st) return $ant ? ewx_vuoto('Aggiungi almeno una storia con una foto, un video o un testo') : '';
    $cerchi = ''; $storie = '';
    foreach ($st as $i => $s) {
        $sid = 'wc-st-' . $id . '-' . $i;
        $nome = $s['titolo'] !== '' ? $s['titolo'] : 'Storia ' . ($i + 1);
        $mini = $s['img'] !== '' ? '<img src="' . h($s['img']) . '" alt="" loading="lazy" width="76" height="76">' : '<span class="wc-st-lettera" aria-hidden="true">' . h(mb_strtoupper(mb_substr($nome, 0, 1))) . '</span>';
        $cerchi .= '<li><a class="wc-st-cerchio" href="#' . $sid . '" data-wc-st-i="' . $i . '"><span class="wc-st-anello">' . $mini . '</span>'
            . (!empty($v['mostra_titoli']) ? '<span class="wc-st-nome">' . h($nome) . '</span>' : '<span class="wc-sr">' . h($nome) . '</span>') . '</a></li>';
        $media = $s['vid'] !== ''
            ? '<video src="' . h($s['vid']) . '"' . ($s['img'] !== '' ? ' poster="' . h($s['img']) . '"' : '') . ' muted playsinline preload="none" controls></video>'
            : ($s['img'] !== '' ? '<img src="' . h($s['img']) . '" alt="' . h($s['alt']) . '" loading="lazy">' : '<span class="wc-st-tinta" aria-hidden="true"></span>');
        $btn = $s['pulsante'] !== '' && $s['link'] !== '' ? '<a class="wc-btn wc-st-btn" href="' . h($s['link']) . '">' . h($s['pulsante']) . '</a>' : '';
        $storie .= '<figure class="wc-st-storia" id="' . $sid . '" data-secondi="' . $s['secondi'] . '"' . ($s['vid'] !== '' ? ' data-video="1"' : '') . '>' . '<div class="wc-st-media">' . $media . '</div>'
            . '<figcaption><b class="wc-st-titolo">' . h($nome) . '</b>' . ($s['testo'] !== '' ? '<span class="wc-st-testo">' . nl2br(h($s['testo']), false) . '</span>' : '') . $btn . '</figcaption></figure>';
    }
    // Senza JavaScript: i cerchi portano alla storia nella galleria qui sotto. Con lo script la galleria si nasconde e le storie
    // si aprono a tutto schermo.
    return '<div class="wc-st" id="wc-' . $id . '" data-wc-storie><ul class="wc-st-cerchi" aria-label="Storie">' . $cerchi . '</ul><div class="wc-st-galleria">' . $storie . '</div></div>';
});

// ------------------------------------------------------------
// 8. Video con capitoli
// ------------------------------------------------------------

/** I sottotitoli WebVTT scritti nel widget, ripuliti: niente tag, niente codice. '' se non sono WebVTT. */
function wc_vtt(string $s): string {
    $s = str_replace(["\r\n", "\r"], "\n", $s);
    if (!preg_match('/^\x{FEFF}?WEBVTT(?:[ \t][^\n]*)?\n/u', $s . "\n")) return '';
    // Le righe dei tempi tengono solo la freccia --> (ogni altro < > " ' & va via); dal resto si toglie ogni < e >, quindi anche i tag.
    $righe = [];
    foreach (explode("\n", $s) as $r) $righe[] = preg_match('/^\s*[\d:.]+\s+-->\s+[\d:.]+/', $r) ? (string)preg_replace('/[<"\'&]|(?<!--)>/', '', $r) : str_replace(['<', '>'], '', (string)preg_replace('/<[^<>\n]*>/', '', $r));
    return mb_substr(implode("\n", $righe), 0, 5000);
}

/** Le righe dei sottotitoli in testo (per la trascrizione sotto il video). */
function wc_vtt_testo(string $vtt): array {
    $out = [];
    foreach (preg_split('/\n\s*\n/', $vtt) as $blocco) {
        $l = array_values(array_filter(explode("\n", trim($blocco)), fn($r) => trim($r) !== ''));
        $i = array_search(true, array_map(fn($r) => (bool)preg_match('/-->/', $r), $l), true);
        if ($i === false) continue;
        $t = trim(implode(' ', array_slice($l, $i + 1)));
        if ($t !== '') $out[] = [trim(explode('-->', $l[$i])[0]), $t];
    }
    return $out;
}

wc_registra('video_capitoli', 'Video con capitoli', 'video', [
    ec('fonte', 'scelta', 'Da dove viene il video', 'media', 'contenuto', ['sezione' => 'Video', 'opzioni' => ['media' => 'Caricato nei Media del sito', 'esterno' => 'YouTube o Vimeo (si carica solo al clic)']]),
    ec('video', 'video', 'Video (dai Media, MP4 o WebM)', '', 'contenuto', ['sezione' => 'Video', 'condizione' => ['fonte' => 'media']]),
    ec('url', 'testo', 'Indirizzo del video su YouTube o Vimeo', '', 'contenuto', ['sezione' => 'Video', 'condizione' => ['fonte' => 'esterno'],
        'aiuto' => 'Prima del clic nessuna richiesta a YouTube o Vimeo (niente cookie di terzi). I pulsanti a tempo funzionano solo con i video dei Media.']),
    ec('copertina', 'immagine', 'Copertina', '', 'contenuto', ['sezione' => 'Video']),
    ec('titolo', 'testo', 'Titolo del video', 'Come prepariamo la pasta fresca', 'contenuto', ['sezione' => 'Video']),
    ec('descrizione', 'testolungo', 'Descrizione breve', 'Dalla farina al piatto, in cinque minuti.', 'contenuto', ['sezione' => 'Video']),
    ec('capitoli', 'ripetitore', 'Capitoli', [['ora' => '0:00', 'titolo' => 'La farina'], ['ora' => '1:20', 'titolo' => 'L\'impasto'], ['ora' => '3:05', 'titolo' => 'Il taglio']], 'contenuto',
        ['sezione' => 'Capitoli', 'max_voci' => 30, 'titolo_voce' => 'titolo', 'campi' => [
            ec('ora', 'testo', 'Quando comincia (minuti:secondi)', '0:00'), ec('titolo', 'testo', 'Titolo del capitolo', 'Capitolo'),
        ]]),
    ec('pulsanti', 'ripetitore', 'Pulsanti che compaiono durante il video', [], 'contenuto', ['sezione' => 'Pulsanti a tempo', 'max_voci' => 10, 'titolo_voce' => 'testo', 'campi' => [
        ec('da', 'testo', 'Compare a (minuti:secondi)', '0:30'), ec('a', 'testo', 'Sparisce a (vuoto: fino alla fine)', ''),
        ec('testo', 'testo', 'Testo del pulsante', 'Prenota un corso'), ec('link', 'testo', 'Link', '/contatti/'),
    ], 'aiuto' => 'Solo con i video dei Media. Senza JavaScript i pulsanti stanno sotto il video.']),
    ec('sottotitoli', 'testolungo', 'Sottotitoli (testo WebVTT)', '', 'contenuto', ['sezione' => 'Sottotitoli',
        'aiuto' => 'Incolla il contenuto del file .vtt: comincia con WEBVTT. Si vedono anche come trascrizione sotto il video. Fino a 5000 caratteri.']),
    ec('lingua', 'testo', 'Lingua dei sottotitoli (due lettere)', 'it', 'contenuto', ['sezione' => 'Sottotitoli']),
    ec('google', 'interruttore', 'Fai conoscere il video ai motori di ricerca, con i capitoli', true, 'contenuto', ['sezione' => 'Motori di ricerca',
        'aiuto' => 'Servono titolo, descrizione, copertina e data di pubblicazione.']),
    ec('data', 'testo', 'Data di pubblicazione del video', '', 'contenuto', ['sezione' => 'Motori di ricerca', 'aiuto' => 'Formato: 2026-12-05.', 'condizione' => ['google' => true]]),
    ewx_col('accento', 'Colore del capitolo attuale e dei pulsanti', '--wc-acc', 'Colori'),
    ewx_col('testo_colore', 'Colore del testo', '--wc-txt', 'Colori'),
    ewx_tip('capitoli_tipografia', 'Tipografia dei capitoli', ' .wc-vc-capitoli button', 'Capitoli'),
    ewx_tip('titolo_tipografia', 'Tipografia del titolo', ' .wc-titolo', 'Titolo'),
    ewx_tip('pulsante_tipografia', 'Tipografia', ' .wc-btn', 'Pulsante'),
    ewx_col('pulsante_colore', 'Colore del testo', '--wc-btc', 'Pulsante'),
    ewx_col('pulsante_sfondo', 'Sfondo', '--wc-bbg', 'Pulsante'),
], function (array $v, array $ctx): string {
    $id = wc_id($ctx);
    $ant = !empty($ctx['anteprima']);
    $esterno = ($v['fonte'] ?? '') === 'esterno';
    $locale = !$esterno && function_exists('editor_video_locale') ? editor_video_locale((string)$v['video']) : '';
    $emb = $esterno && function_exists('editor_video_incorporato') ? editor_video_incorporato((string)$v['url']) : null;
    if ($locale === '' && !$emb) return $ant ? ewx_vuoto($esterno ? 'Incolla l\'indirizzo di un video YouTube o Vimeo' : 'Scegli un video dai Media (MP4 o WebM)') : '';
    $cop = trim((string)$v['copertina']);
    $titolo = trim((string)$v['titolo']);
    $cap = [];
    foreach (array_slice((array)$v['capitoli'], 0, 30) as $c) {
        $s = wc_secondi((string)($c['ora'] ?? ''));
        $t = trim((string)($c['titolo'] ?? ''));
        if ($s >= 0 && $t !== '') $cap[] = [$s, mb_substr($t, 0, 120)];
    }
    usort($cap, fn($a, $b) => $a[0] <=> $b[0]);
    $btn = [];
    foreach (array_slice((array)$v['pulsanti'], 0, 10) as $p) {
        $da = wc_secondi((string)($p['da'] ?? '')); $a = wc_secondi((string)($p['a'] ?? ''));
        $u = editor_link_sicuro((string)($p['link'] ?? '')); $t = trim((string)($p['testo'] ?? ''));
        if ($da >= 0 && $u !== '' && $t !== '') $btn[] = [$da, $a, $u, mb_substr($t, 0, 60)];
    }
    $vtt = wc_vtt((string)$v['sottotitoli']);
    $lingua = preg_match('/^[a-z]{2}$/', (string)$v['lingua']) ? (string)$v['lingua'] : 'it';
    $schermo = $esterno
        ? '<div class="wc-vc-facciata" data-src="' . h($emb) . '"' . ($cop !== '' ? ' style="background-image:url(\'' . h($cop) . '\')"' : '') . '><button type="button" class="wc-vc-play">' . icona_svg('play') . '<span>Guarda il video' . ($titolo !== '' ? ': ' . h($titolo) : '') . '</span><small>Il video si apre da ' . (str_contains((string)$emb, 'vimeo') ? 'Vimeo' : 'YouTube') . '</small></button></div>'
        : '<video controls preload="metadata" playsinline src="' . h($locale) . '"' . ($cop !== '' ? ' poster="' . h($cop) . '"' : '') . ($titolo !== '' ? ' aria-label="' . h($titolo) . '"' : '') . '></video>'
            . '<div class="wc-vc-sopra" aria-live="polite"></div>';
    $capitoli = '';
    foreach ($cap as $i => [$s, $t]) {
        $fine = $cap[$i + 1][0] ?? 0;
        $capitoli .= '<li><button type="button" data-t="' . $s . '"' . ($fine ? ' data-fine="' . $fine . '"' : '') . '><span class="wc-vc-ora">' . wc_ora_testo($s) . '</span><span>' . h($t) . '</span></button></li>';
    }
    $pulsanti = '';
    foreach ($btn as [$da, $a, $u, $t]) $pulsanti .= '<li><a class="wc-btn" href="' . h($u) . '" data-da="' . $da . '"' . ($a > $da ? ' data-a="' . $a . '"' : '') . '>' . h($t) . '</a></li>';
    $trascr = '';
    if ($vtt !== '') {
        $righe = wc_vtt_testo($vtt);
        if ($righe) $trascr = '<details class="wc-vc-trascr"><summary>Leggi la trascrizione</summary><ol>' . implode('', array_map(fn($r) => '<li><span class="wc-vc-ora">' . h($r[0]) . '</span> ' . h($r[1]) . '</li>', $righe)) . '</ol></details>';
    }
    // I dati per Google: VideoObject con i capitoli come Clip. Solo con tutto quello che serve, mai nella tela.
    $ld = '';
    $data = trim((string)$v['data']);
    if (!empty($v['google']) && !$ant && $titolo !== '' && trim((string)$v['descrizione']) !== '' && $cop !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
        $assoluto = fn(string $u) => str_starts_with($u, '/') ? rtrim(cms_url_sito(), '/') . (str_starts_with($u, cms_sito_base() . '/') ? substr($u, strlen(cms_sito_base())) : $u) : $u;
        $pag = rtrim(cms_url_sito(), '/') . wc_percorso($ctx);
        $nodo = ['@type' => 'VideoObject', 'name' => $titolo, 'description' => trim((string)$v['descrizione']), 'thumbnailUrl' => $assoluto($cop), 'uploadDate' => $data];
        if ($locale !== '') $nodo['contentUrl'] = $assoluto($locale); else $nodo['embedUrl'] = str_replace(['autoplay=1&', '?autoplay=1', '&autoplay=1'], '', (string)$emb);
        if ($cap) $nodo['hasPart'] = array_map(fn($c, $i) => ['@type' => 'Clip', 'name' => $c[1], 'startOffset' => $c[0]] + (isset($cap[$i + 1]) ? ['endOffset' => $cap[$i + 1][0]] : []) + ['url' => $pag . '#t=' . $c[0]], $cap, array_keys($cap));
        $ld = wc_jsonld($nodo);
    }
    return '<div class="wc-vc" id="wc-' . $id . '" data-wc-video data-lingua="' . $lingua . '">'
        . ($titolo !== '' ? '<h3 class="wc-titolo">' . h($titolo) . '</h3>' : '')
        . '<div class="wc-vc-schermo">' . $schermo . '</div>'
        . ($capitoli !== '' ? '<nav class="wc-vc-nav" aria-label="Capitoli del video"><ol class="wc-vc-capitoli">' . $capitoli . '</ol></nav>' : '')
        . ($pulsanti !== '' ? '<ul class="wc-vc-link" aria-label="Link del video">' . $pulsanti . '</ul>' : '')
        . ($vtt !== '' && !$esterno ? '<pre class="wc-vc-vtt" hidden>' . h($vtt) . '</pre>' : '')
        . $trascr . $ld
        . ($ant && !empty($v['google']) && ($cop === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) ? '<p class="ed-vuoto">Per i motori di ricerca servono anche la copertina e la data di pubblicazione.</p>' : '')
        . '</div>';
});

// ------------------------------------------------------------
// 9. Raccolta link
// ------------------------------------------------------------

wc_registra('raccolta_link', 'Raccolta link', 'link', [
    ec('foto', 'immagine', 'Foto o logo', '', 'contenuto', ['sezione' => 'Chi sei']),
    ec('nome', 'testo', 'Nome', 'Bottega Rossi', 'contenuto', ['sezione' => 'Chi sei']),
    ec('frase', 'testolungo', 'Frase', 'Pane, dolci e caffè dal 1987. Ci trovi in via Roma 12.', 'contenuto', ['sezione' => 'Chi sei']),
    ec('link', 'ripetitore', 'Pulsanti', [
        ['testo' => 'Prenota un tavolo', 'url' => '/contatti/', 'icona' => 'calendario', 'evidenza' => true],
        ['testo' => 'Il menu della settimana', 'url' => '/servizi/', 'icona' => 'documento-testo', 'evidenza' => false],
        ['testo' => 'Scrivici su WhatsApp', 'url' => 'https://wa.me/390000000000', 'icona' => 'whatsapp', 'evidenza' => false],
    ], 'contenuto', ['sezione' => 'Pulsanti', 'max_voci' => 20, 'titolo_voce' => 'testo', 'campi' => [
        ec('testo', 'testo', 'Testo', 'Un link'), ec('url', 'testo', 'Indirizzo', ''),
        ex('icona', 'icona', 'Icona', ''), ec('evidenza', 'interruttore', 'In evidenza', false),
    ]]),
    ec('social', 'ripetitore', 'Social', [['rete' => 'instagram', 'url' => ''], ['rete' => 'facebook', 'url' => '']], 'contenuto', ['sezione' => 'Social', 'max_voci' => 10, 'titolo_voce' => 'rete', 'campi' => [
        ec('rete', 'scelta', 'Social', 'instagram', 'contenuto', ['opzioni' => EWX_SOCIAL]), ec('url', 'testo', 'Indirizzo del profilo', ''),
    ]]),
    ec('conta', 'interruttore', 'Conta i clic su ogni pulsante (anonimi)', true, 'contenuto', ['sezione' => 'Clic',
        'aiuto' => 'Solo quante volte, senza cookie e senza dati di chi clicca: li vedi in Sondaggi e idee > Raccolta link.']),
    ec('tutta_pagina', 'interruttore', 'A tutta pagina (per la pagina della bio dei social)', false, 'contenuto', ['sezione' => 'Disposizione',
        'aiuto' => 'Il riquadro riempie lo schermo al centro. Per una pagina senza header e footer, nella scheda della pagina scegli Header: Nessuno e Footer: Nessuno.']),
    ec('livello', 'scelta', 'Livello del nome', 'auto', 'contenuto', ['auto_tag' => 'h2', 'sezione' => 'Disposizione', 'opzioni' => ['auto' => 'Automatico (consigliato)', 'h1' => 'H1 (la pagina della bio)', 'h2' => 'H2', 'h3' => 'H3', 'p' => 'Nessun livello']]),
    ewx_var('larghezza', 'Larghezza massima', '--wc-rl-w', 'Disposizione', ['d' => ['v' => 520, 'u' => 'px']]),
    ewx_col('accento', 'Colore dei pulsanti in evidenza', '--wc-acc', 'Colori'),
    ewx_col('testo_colore', 'Colore del testo', '--wc-txt', 'Colori'),
    ewx_col('tenue_colore', 'Colore della frase', '--wc-txt2', 'Colori'),
    ewx_tip('titolo_tipografia', 'Tipografia del nome', ' .wc-titolo', 'Testi'),
    ewx_tip('testo_tipografia', 'Tipografia della frase', ' .wc-intro', 'Testi'),
    ewx_tip('pulsante_tipografia', 'Tipografia', ' .wc-rl-btn', 'Pulsanti'),
    ewx_col('pulsante_colore', 'Colore del testo', '--wc-rl-c', 'Pulsanti'),
    ewx_col('pulsante_sfondo', 'Sfondo', '--wc-rl-bg', 'Pulsanti'),
    ex('pulsante_bordo', 'bordo', 'Bordo e angoli', [], 'stile', ['selettore' => ' .wc-rl-btn', 'sezione' => 'Pulsanti']),
    ...ewx_riquadro_stile(' .wc-rl'),
], function (array $v, array $ctx): string {
    $id = wc_id($ctx);
    $ant = !empty($ctx['anteprima']);
    $voci = []; $nomi = [];
    foreach (array_slice((array)$v['link'], 0, 20) as $x) {
        $u = editor_link_sicuro((string)($x['url'] ?? ''));
        $t = trim((string)($x['testo'] ?? ''));
        if ($u === '' || $t === '') continue;
        $voci[] = [$t, $u, (string)($x['icona'] ?? ''), !empty($x['evidenza'])];
        $nomi[] = mb_substr($t, 0, 80);
    }
    $nome = trim((string)$v['nome']);
    if (!$voci && $nome === '') return $ant ? ewx_vuoto('Scrivi il nome e almeno un pulsante con il suo indirizzo') : '';
    $conta = !empty($v['conta']) && !$ant && $voci;
    $f = $conta ? wc_firma('link', ['k' => $id, 'n' => mb_substr($nome, 0, 150), 'v' => $nomi]) : ['', ''];
    $lista = '';
    foreach ($voci as $i => [$t, $u, $ic, $ev]) {
        $esterno = (bool)preg_match('~^https?://~i', $u) && !str_starts_with($u, rtrim((string)cms_url_sito(), '/'));
        $lista .= '<li><a class="wc-rl-btn' . ($ev ? ' wc-rl-ev' : '') . '" href="' . h($u) . '" data-wc-i="' . $i . '"' . ($esterno ? ' rel="noopener"' : '') . '>'
            . ($ic !== '' ? icona_svg($ic) : '') . '<span>' . h($t) . '</span></a></li>';
    }
    $social = '';
    foreach (array_slice((array)$v['social'], 0, 10) as $s) {
        $u = editor_link_sicuro((string)($s['url'] ?? ''));
        $r = (string)($s['rete'] ?? '');
        if ($u === '' || !isset(EWX_SOCIAL[$r])) continue;
        $social .= '<li><a href="' . h($u) . '" rel="noopener" aria-label="' . h(EWX_SOCIAL[$r]) . '">' . icona_svg($r) . '</a></li>';
    }
    $l = in_array($v['livello'], ['h1', 'h2', 'h3', 'p'], true) ? $v['livello'] : 'h2';
    $foto = trim((string)$v['foto']);
    return '<div class="wc-rl-fuori' . (!empty($v['tutta_pagina']) ? ' wc-rl-tutta' : '') . '"><div class="wc-rl" id="wc-' . $id . '"' . ($conta ? ' data-wc-link data-cfg="' . h($f[0]) . '" data-firma="' . h($f[1]) . '" data-pagina="' . h(wc_percorso($ctx)) . '" data-api="' . h(cms_base() . '/api/coinvolgere.php') . '"' : '') . '>'
        . ($foto !== '' ? '<img class="wc-rl-foto" src="' . h($foto) . '" alt="' . h($nome) . '" width="112" height="112">' : '')
        . ($nome !== '' ? '<' . $l . ' class="wc-titolo">' . h($nome) . '</' . $l . '>' : '')
        . (trim((string)$v['frase']) !== '' ? '<p class="wc-intro">' . nl2br(h(trim((string)$v['frase'])), false) . '</p>' : '')
        . ($lista !== '' ? '<ul class="wc-rl-link">' . $lista . '</ul>' : '')
        . ($social !== '' ? '<ul class="wc-rl-social" aria-label="Social">' . $social . '</ul>' : '')
        . '</div></div>';
});

// ------------------------------------------------------------
// 10. Obiettivo da raggiungere
// ------------------------------------------------------------

wc_registra('obiettivo', 'Obiettivo da raggiungere', 'bandiera-traguardo', [
    ec('titolo', 'testo', 'Titolo', 'Arriviamo a *500 iscritti*', 'contenuto', ['sezione' => 'Obiettivo', 'aiuto' => 'Le parole fra asterischi escono in evidenza.']),
    ec('fonte', 'scelta', 'Da dove viene il numero', 'mano', 'contenuto', ['sezione' => 'Numero', 'opzioni' => WC_OBIETTIVO_FONTI]),
    ec('numero', 'numero', 'Il numero di adesso', 120, 'contenuto', ['sezione' => 'Numero', 'min' => 0, 'max' => 100000000, 'condizione' => ['fonte' => 'mano']]),
    ec('lista', 'scelta', 'Lista della newsletter', '', 'contenuto', ['sezione' => 'Numero', 'opzioni' => wc_liste_opzioni(), 'accetta' => '/^\d{1,9}$/', 'condizione' => ['fonte' => 'lista']]),
    ec('evento', 'scelta', 'Evento', '', 'contenuto', ['sezione' => 'Numero', 'opzioni' => wc_eventi_opzioni(), 'accetta' => '/^\d{1,9}$/', 'condizione' => ['fonte' => 'evento'],
        'aiuto' => 'Serve l\'addon Eventi con iscrizione acceso.']),
    ec('form', 'scelta', 'Form', '', 'contenuto', ['sezione' => 'Numero', 'opzioni' => wc_form_opzioni(), 'accetta' => '/^\d{1,9}$/', 'condizione' => ['fonte' => 'form']]),
    ec('partenza', 'numero', 'Aggiungi sempre (per esempio gli iscritti raccolti a mano)', 0, 'contenuto', ['sezione' => 'Numero', 'min' => 0, 'max' => 100000000]),
    ec('obiettivo', 'numero', 'Obiettivo', 500, 'contenuto', ['sezione' => 'Obiettivo', 'min' => 1, 'max' => 100000000]),
    ec('unita', 'testo', 'Che cosa si conta (al plurale)', 'iscritti', 'contenuto', ['sezione' => 'Obiettivo']),
    ec('frase', 'testo', 'Frase sotto la barra', 'Mancano {mancano} {unita}', 'contenuto', ['sezione' => 'Obiettivo', 'aiuto' => 'Puoi usare {mancano}, {numero}, {obiettivo}, {unita}, {percento}.']),
    ec('frase_fatto', 'testo', 'Frase a obiettivo raggiunto', 'Ce l\'abbiamo fatta: {numero} {unita}! Grazie a tutti.', 'contenuto', ['sezione' => 'Obiettivo']),
    ec('data', 'testo', 'Entro il (facoltativo)', '', 'contenuto', ['sezione' => 'Obiettivo', 'aiuto' => 'Formato: 2026-12-31.']),
    ec('festa', 'interruttore', 'Festa a obiettivo raggiunto (coriandoli)', true, 'contenuto', ['sezione' => 'Obiettivo', 'aiuto' => 'Con "meno movimento" attivo nel dispositivo la festa resta ferma.']),
    ec('mostra_numeri', 'interruttore', 'Mostra "120 su 500"', true, 'contenuto', ['sezione' => 'Obiettivo']),
    ewx_col('accento', 'Colore della barra', '--wc-acc', 'Barra'),
    ewx_col('barra_sfondo', 'Sfondo della barra', '--wc-ob-bg', 'Barra'),
    ewx_var('barra_altezza', 'Altezza della barra', '--wc-ob-h', 'Barra', ['d' => ['v' => 18, 'u' => 'px']]),
    ewx_col('testo_colore', 'Colore del testo', '--wc-txt', 'Colori'),
    ewx_col('tenue_colore', 'Colore dei testi secondari', '--wc-txt2', 'Colori'),
    ewx_col('titolo_colore', 'Colore', '--wc-tc', 'Titolo'),
    ewx_tip('titolo_tipografia', 'Tipografia', ' .wc-titolo', 'Titolo'),
    ewx_tip('frase_tipografia', 'Tipografia della frase', ' .wc-ob-frase', 'Testo'),
    ...ewx_riquadro_stile(' .wc-box'),
], function (array $v, array $ctx): string {
    $id = wc_id($ctx);
    $ant = !empty($ctx['anteprima']);
    $fonte = isset(WC_OBIETTIVO_FONTI[$v['fonte'] ?? '']) ? (string)$v['fonte'] : 'mano';
    $r = wc_obiettivo_numero($fonte, $v);
    if (function_exists('pp_scade')) pp_scade(time() + 600);
    $n = $r['n'] + max(0, (int)$v['partenza']);
    $ob = max(1, (int)$v['obiettivo']);
    $pc = (int)min(100, floor($n * 100 / $ob));
    $fatto = $n >= $ob;
    $unita = trim((string)$v['unita']);
    $fmt = fn(int $x) => number_format($x, 0, ',', '.');
    $sost = ['{mancano}' => $fmt(max(0, $ob - $n)), '{numero}' => $fmt($n), '{obiettivo}' => $fmt($ob), '{unita}' => $unita, '{percento}' => $pc . '%'];
    $frase = strtr(trim((string)($fatto ? $v['frase_fatto'] : $v['frase'])), array_map('strval', $sost));
    $data = trim((string)$v['data']);
    $quando = preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) ? '<p class="wc-nota wc-ob-data">' . icona_svg('calendario') . ' Entro il ' . h(date('d/m/Y', strtotime($data))) . '</p>' : '';
    $testo = $fmt($n) . ' su ' . $fmt($ob) . ($unita !== '' ? ' ' . $unita : '');
    return '<div class="wc-box wc-ob' . ($fatto ? ' wc-ob-fatto' : '') . '" id="wc-' . $id . '"' . ($fatto && !empty($v['festa']) ? ' data-wc-festa' : '') . '>'
        . (trim((string)$v['titolo']) !== '' ? '<h3 class="wc-titolo" id="wc-t-' . $id . '">' . editor_evidenza(trim((string)$v['titolo'])) . '</h3>' : '')
        . '<div class="wc-ob-barra" role="progressbar" aria-valuemin="0" aria-valuemax="' . $ob . '" aria-valuenow="' . min($n, $ob) . '" aria-valuetext="' . h($testo) . '"' . (trim((string)$v['titolo']) !== '' ? ' aria-labelledby="wc-t-' . $id . '"' : ' aria-label="Obiettivo"') . '>'
        . '<span class="wc-ob-pieno" style="width:' . $pc . '%"></span></div>'
        . '<div class="wc-ob-righe">' . ($frase !== '' ? '<p class="wc-ob-frase">' . ($fatto ? icona_svg('trofeo') . ' ' : '') . h($frase) . '</p>' : '')
        . (!empty($v['mostra_numeri']) ? '<p class="wc-ob-numeri"><b>' . $fmt($n) . '</b> su ' . $fmt($ob) . ($unita !== '' ? ' ' . h($unita) : '') . ' <span>(' . $pc . '%)</span></p>' : '') . '</div>'
        . $quando . ($ant && $r['errore'] !== '' ? '<p class="ed-vuoto">' . h($r['errore']) . '</p>' : '') . '</div>';
});
