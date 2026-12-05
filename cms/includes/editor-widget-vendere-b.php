<?php
/**
 * 3.0.0: i widget per vendere, secondo blocco (lo include editor-widget-vendere.php, che ha i pezzi comuni wv_*).
 *   trova_servizio, buono_regalo, scelti_insieme, scarica_email.
 */

// ------------------------------------------------------------
// Trova il servizio giusto
// ------------------------------------------------------------

function wv_controlli_trova(): array {
    return array_merge([
        ec('titolo', 'testo', 'Titolo', 'Quale *corso* fa per te?', 'contenuto', ['sezione' => 'Domande']),
        ec('intro', 'testolungo', 'Testo sopra', 'Tre domande, trenta secondi: ti diciamo da dove cominciare.', 'contenuto', ['sezione' => 'Domande']),
        ec('domande', 'ripetitore', 'Domande', [
            ['domanda' => 'Cosa cerchi soprattutto?', 'risposte' => "Più forza e tono | 1, 2\nMeno stress | 3\nPerdere qualche chilo | 1, 2"],
            ['domanda' => 'Come ti piace allenarti?', 'risposte' => "Con un istruttore tutto per me | 1\nIn compagnia | 2, 3"],
            ['domanda' => 'Quanto tempo hai alla settimana?', 'risposte' => "Meno di due ore | 1, 3\nDue ore o più | 2"],
        ], 'contenuto', ['sezione' => 'Domande', 'max_voci' => 6, 'titolo_voce' => 'domanda', 'campi' => [
            ec('domanda', 'testo', 'Domanda', 'Nuova domanda'),
            ec('risposte', 'testolungo', 'Risposte, una per riga: Testo | numeri dei risultati', "Prima risposta | 1\nSeconda risposta | 2", 'contenuto', ['aiuto' => 'Dopo la barra i numeri dei risultati a cui la risposta porta (1 è il primo risultato). Vince il risultato con più risposte; a pari merito, quello che viene prima.']),
        ]]),
        ec('risultati', 'ripetitore', 'Risultati', [
            ['titolo' => 'Personal training', 'testo' => 'Un istruttore solo per te, un programma su misura e risultati che si vedono in poche settimane.', 'immagine' => '', 'pulsante' => 'Scopri il personal training', 'pulsante_link' => '/servizi/'],
            ['titolo' => 'Corsi di gruppo', 'testo' => 'Allenamenti in compagnia, con orari fissi e tanta energia. Il modo più facile per non mollare.', 'immagine' => '', 'pulsante' => 'Vedi gli orari dei corsi', 'pulsante_link' => '/servizi/'],
            ['titolo' => 'Yoga e postura', 'testo' => 'Respiro, equilibrio e una schiena che ringrazia. Lezioni piccole, ritmo tranquillo.', 'immagine' => '', 'pulsante' => 'Prova una lezione', 'pulsante_link' => '/contatti/'],
        ], 'contenuto', ['sezione' => 'Risultati', 'max_voci' => 8, 'titolo_voce' => 'titolo', 'campi' => [
            ec('titolo', 'testo', 'Titolo', 'Risultato'),
            ec('testo', 'testolungo', 'Testo', ''),
            ec('immagine', 'immagine', 'Immagine (facoltativa)', ''),
            ec('pulsante', 'testo', 'Testo del pulsante', 'Scopri di più'),
            ec('pulsante_link', 'testo', 'Link del pulsante', ''),
        ]]),
        ec('pulsante', 'testo', 'Testo del pulsante per vedere il risultato', 'Vedi il risultato', 'contenuto', ['sezione' => 'Risultati']),
        ec('occhiello', 'testo', 'Sopra il risultato', 'Fa per te', 'contenuto', ['sezione' => 'Risultati']),
    ], wv_stile());
}

/** La chiave anonima del widget (pagina e id): per i conteggi delle Statistiche. */
function wv_trova_chiave(array $ctx): string {
    return substr(hash('sha256', 'trova|' . wv_percorso($ctx) . '|' . wv_id($ctx)), 0, 16);
}

wv_registra('trova_servizio', 'Trova il servizio giusto', 'bussola', wv_controlli_trova(), function (array $v, array $ctx): string {
    $id = wv_id($ctx);
    $ris = [];
    foreach (array_slice((array)$v['risultati'], 0, 8) as $r) if (trim((string)($r['titolo'] ?? '')) !== '') $ris[] = $r;
    $dom = vv_trova_domande($v['domande'], count($ris));
    if (!$ris || !$dom) return !empty($ctx['anteprima']) ? ewx_vuoto('Aggiungi almeno una domanda e un risultato') : '';
    $chiave = wv_trova_chiave($ctx);
    $stat = vv_statistiche();
    // Senza JavaScript il modulo torna qui con le risposte nell'indirizzo e il risultato lo sceglie il server.
    $scelto = null;
    if (empty($ctx['anteprima']) && ($_GET['w'] ?? '') === $id && is_array($_GET['r'] ?? null)) $scelto = vv_trova_risultato($dom, count($ris), $_GET['r']);
    $conti = !empty($ctx['anteprima']) && $stat ? vv_trova_conti($chiave) : [];
    $titoli = array_map(fn($r) => vv_testo($r['titolo'], 190), $ris);
    $dati = ['domande' => array_map(fn($d) => array_map(fn($r) => $r['voti'], $d['risposte']), $dom)];
    $out = '<section class="wv wv-box wv-trova" id="wv-' . $id . '" aria-labelledby="wv-t-' . $id . '" data-wv-trova="' . h((string)json_encode($dati)) . '"'
        . ($stat && empty($ctx['anteprima']) ? ' data-stat="' . h(cms_base() . '/api/vendere.php') . '" data-chiave="' . $chiave . '" data-k="' . vv_sigla('trova|' . $chiave . '|' . json_encode($titoli, JSON_UNESCAPED_UNICODE)) . '" data-titoli="' . h((string)json_encode($titoli, JSON_UNESCAPED_UNICODE)) . '"' : '') . '>'
        . wv_testa($v, $id)
        . '<form class="wv-form wv-trova-form" method="get" action="' . h(wv_percorso($ctx)) . '#wv-' . $id . '"' . ($scelto !== null ? ' hidden' : '') . '><input type="hidden" name="w" value="' . $id . '">'
        . '<p class="wv-avanzamento" aria-live="polite" hidden><span class="wv-barra"><span></span></span><span class="wv-passo-n"></span></p>';
    foreach ($dom as $i => $d) {
        $out .= '<fieldset class="wv-passo" data-passo="' . $i . '"><legend class="wv-etichetta wv-domanda">' . h($d['domanda']) . '</legend><div class="wv-scelte">';
        foreach ($d['risposte'] as $j => $r) $out .= '<label class="wv-scelta"><input type="radio" name="r[' . $i . ']" value="' . $j . '"' . ($j === 0 ? ' required' : '') . '><span>' . h($r['testo']) . '</span></label>';
        $out .= '</div></fieldset>';
    }
    $out .= '<div class="wv-azioni"><button type="button" class="wv-btn wv-btn-filo" data-wv-indietro hidden>Indietro</button><button type="button" class="wv-btn" data-wv-avanti hidden>Avanti</button><button class="wv-btn btn btn-viola" type="submit" data-wv-invia>' . h(trim((string)$v['pulsante']) ?: 'Vedi il risultato') . '</button></div></form>'
        . '<div class="wv-trova-risultati">';
    foreach ($ris as $i => $r) {
        $url = editor_link_sicuro((string)($r['pulsante_link'] ?? ''));
        $img = (string)($r['immagine'] ?? '');
        $out .= '<div class="wv-risultato" data-risultato="' . $i . '" tabindex="-1"' . ($scelto === $i || (!empty($ctx['anteprima']) && $i === 0) ? '' : ' hidden') . '>'
            . ($img !== '' ? '<img class="wv-risultato-img" src="' . h($img) . '" alt="" loading="lazy">' : '')
            . '<div><p class="occhiello">' . h(trim((string)$v['occhiello'])) . '</p><h3 class="wv-risultato-titolo">' . h((string)$r['titolo']) . '</h3>'
            . (trim((string)($r['testo'] ?? '')) !== '' ? '<p class="wv-intro">' . nl2br(h((string)$r['testo']), false) . '</p>' : '')
            . (trim((string)($r['pulsante'] ?? '')) !== '' && $url !== '' ? '<p><a class="wv-btn btn btn-viola" href="' . h($url) . '">' . h((string)$r['pulsante']) . '</a></p>' : '')
            . '<p><a class="wv-link" href="' . h(wv_percorso($ctx)) . '#wv-' . $id . '" data-wv-rifai>Rifai le domande</a></p>'
            . (!empty($ctx['anteprima']) ? '<p class="wv-nota">' . ($stat ? 'Ultimi 30 giorni: ' . (int)($conti[$i] ?? 0) . ' volte (dalle Statistiche, senza dati personali).' : 'Con l\'addon Statistiche acceso qui vedi quante volte esce ogni risultato.') . ' Nell\'editor si vede il primo risultato.</p>' : '')
            . '</div></div>';
    }
    return $out . '</div></section>';
});

// ------------------------------------------------------------
// Buono regalo
// ------------------------------------------------------------

function wv_controlli_buono(): array {
    return array_merge([
        ec('titolo', 'testo', 'Titolo', 'Regala una *cena*', 'contenuto', ['sezione' => 'Buono']),
        ec('intro', 'testolungo', 'Testo sopra', 'Scegli l\'importo e scrivi il tuo messaggio: prepariamo un buono da stampare o da mandare per email.', 'contenuto', ['sezione' => 'Buono']),
        ec('immagine', 'immagine', 'Immagine del buono (facoltativa)', '', 'contenuto', ['sezione' => 'Buono']),
        ec('importi', 'testo', 'Importi da scegliere', '30, 50, 80, 120', 'contenuto', ['sezione' => 'Importo', 'aiuto' => 'Separati da una virgola o da uno spazio. Da 1 a 10.000.']),
        ec('libero', 'interruttore', 'Si può scrivere un altro importo', true, 'contenuto', ['sezione' => 'Importo']),
        ec('minimo', 'numero', 'Importo libero: minimo', 20, 'contenuto', ['sezione' => 'Importo', 'min' => 1, 'max' => 10000, 'condizione' => ['libero' => true]]),
        ec('massimo', 'numero', 'Importo libero: massimo', 500, 'contenuto', ['sezione' => 'Importo', 'min' => 1, 'max' => 10000, 'condizione' => ['libero' => true]]),
        ec('valuta', 'testo', 'Valuta', '€', 'contenuto', ['sezione' => 'Importo']),
        ec('mesi', 'numero', 'Il buono vale (mesi dalla generazione)', 12, 'contenuto', ['sezione' => 'Importo', 'min' => 1, 'max' => 60]),
        ec('pagamento', 'testolungo', 'Come si paga', 'Dopo la richiesta ti scriviamo come pagare (bonifico o in negozio). Il buono arriva per email appena riceviamo il pagamento.', 'contenuto', ['sezione' => 'Richiesta',
            'aiuto' => 'Il sito non prende pagamenti con la carta: il buono lo segni pagato tu in Newsletter e form, Buoni regalo, e il codice parte per email.']),
        ec('pulsante', 'testo', 'Testo del pulsante', 'Richiedi il buono', 'contenuto', ['sezione' => 'Richiesta']),
        ec('consenso', 'testo', 'Testo della spunta privacy (vuoto: quello standard)', '', 'contenuto', ['sezione' => 'Richiesta']),
        ec('grazie', 'testolungo', 'Messaggio dopo l\'invio', 'Grazie! Abbiamo ricevuto la richiesta del buono: ti scriviamo entro un giorno lavorativo per il pagamento.', 'contenuto', ['sezione' => 'Richiesta']),
        ec('dati_google', 'interruttore', 'Dati per Google (buono da... a...)', true, 'contenuto', ['sezione' => 'Richiesta']),
        ewx_col('buono_sfondo', 'Sfondo del buono', '--wv-buono', 'Buono'),
        ewx_col('buono_testo', 'Colore del testo del buono', '--wv-buono-txt', 'Buono'),
        ewx_tip('buono_importo_tipografia', 'Tipografia dell\'importo', ' .wv-br-importo', 'Buono'),
    ], wv_stile());
}

wv_registra('buono_regalo', 'Buono regalo', 'regalo', wv_controlli_buono(), function (array $v, array $ctx): string {
    $id = wv_id($ctx);
    $importi = vv_buono_importi($v['importi']);
    $libero = !empty($v['libero']);
    $min = (float)min($v['minimo'], $v['massimo']); $max = (float)max($v['minimo'], $v['massimo']);
    if (!$importi && !$libero) return !empty($ctx['anteprima']) ? ewx_vuoto('Scrivi gli importi o accendi l\'importo libero') : '';
    $val = vv_testo($v['valuta'], 5) ?: '€';
    $esito = wv_esito($ctx);
    $out = '<section class="wv wv-box wv-buono" id="wv-' . $id . '" aria-labelledby="wv-t-' . $id . '">' . wv_testa($v, $id);
    if ($esito === 'ok') return $out . wv_ok_html((string)$v['grazie'], '', '<p><a class="wv-link" href="' . h(wv_percorso($ctx)) . '#wv-' . $id . '">Richiedi un altro buono</a></p>') . '</section>';
    $firmata = vv_firma('buono', ['importi' => $importi, 'libero' => $libero, 'min' => $min, 'max' => $max, 'valuta' => $val, 'mesi' => max(1, min(60, (int)$v['mesi']))]);
    $primo = $importi[(int)floor((count($importi) - 1) / 2)] ?? $min;
    $sito = (string)cms_impostazione('sito_nome', '');
    $img = (string)$v['immagine'];
    $anteprima = '<div class="wv-br-carta" aria-hidden="true"' . ($img !== '' ? ' style="--wv-br-img:url(\'' . h(str_replace(["'", '(', ')', '\\'], '', $img)) . '\')"' : '') . '><span class="wv-br-marchio">' . icona_svg('regalo') . ' Buono regalo' . ($sito !== '' ? ' &middot; ' . h($sito) : '') . '</span>'
        . '<span class="wv-br-importo" data-wv-br-importo>' . h(vv_euro($primo, $val)) . '</span><span class="wv-br-per">Per <b data-wv-br-a>chi lo riceve</b>, da <b data-wv-br-da>te</b></span>'
        . '<span class="wv-br-msg" data-wv-br-msg></span><span class="wv-br-codice">BR-XXXX-XXXX</span></div>';
    $scelte = '';
    foreach ($importi as $x) $scelte .= '<label class="wv-scelta wv-br-pillola"><input type="radio" name="importo" value="' . h((string)$x) . '"' . ($x == $primo ? ' checked' : '') . ' required><span>' . h(vv_euro($x, $val)) . '</span></label>';
    if ($libero) {
        $scelte .= '<label class="wv-scelta wv-br-pillola"><input type="radio" name="importo" value="libero"' . (!$importi ? ' checked' : '') . ' required><span>Un altro importo</span></label>';
    }
    $out .= wv_errore_html($esito) . '<div class="wv-br-griglia">' . $anteprima
        . wv_form_apri('buono', $ctx, $firmata, 'wv-br', ' data-wv-buono data-valuta="' . h($val) . '"')
        . '<fieldset class="wv-cf-gruppo"><legend class="wv-etichetta">Importo</legend><div class="wv-scelte">' . $scelte . '</div>'
        . ($libero ? wv_campo_html('Altro importo (da ' . h(vv_euro($min, $val)) . ' a ' . h(vv_euro($max, $val)) . ')', '<input type="number" name="importo_libero" min="' . h((string)$min) . '" max="' . h((string)$max) . '" step="1" inputmode="decimal" data-wv-br-libero>', false, true) : '')
        . '</fieldset><div class="wv-campi">'
        . wv_campo_html('Il tuo nome', '<input type="text" name="nome" maxlength="100" autocomplete="name" required data-wv-br-campo="da">')
        . wv_campo_html('A chi lo regali', '<input type="text" name="destinatario" maxlength="100" required data-wv-br-campo="a">')
        . wv_campo_html('La tua email (il buono arriva qui)', '<input type="email" name="email" maxlength="190" autocomplete="email" required>', true)
        . wv_campo_html('Messaggio sul buono', '<textarea name="messaggio" rows="3" maxlength="600" data-wv-br-campo="msg"></textarea>', true, true)
        . '</div>' . (trim((string)$v['pagamento']) !== '' ? '<p class="wv-nota wv-br-pagamento">' . icona_svg('info') . ' ' . nl2br(h((string)$v['pagamento']), false) . '</p>' : '')
        . wv_verifica_html($v, $id)
        . '<button class="wv-btn btn btn-viola" type="submit">' . h(trim((string)$v['pulsante']) ?: 'Richiedi il buono') . '</button></form>' . wv_script_moduli() . '</div>';
    $iso = wv_valuta_iso($val);
    if (!empty($v['dati_google']) && $iso !== '' && empty($ctx['anteprima'])) {
        $tutti = $importi; if ($libero) { $tutti[] = $min; $tutti[] = $max; }
        $out .= wv_jsonld(['@type' => 'Product', 'name' => 'Buono regalo' . ($sito !== '' ? ' ' . $sito : ''), 'category' => 'Buono regalo',
            'offers' => ['@type' => 'AggregateOffer', 'lowPrice' => wv_prezzo_ld(min($tutti)), 'highPrice' => wv_prezzo_ld(max($tutti)), 'priceCurrency' => $iso, 'offerCount' => count($importi) + ($libero ? 1 : 0)]]);
    }
    return $out . '</section>';
});

// ------------------------------------------------------------
// Spesso scelti insieme
// ------------------------------------------------------------

function wv_controlli_insieme(): array {
    $vetrina = vv_vetrina();
    $opz = $vetrina ? vv_vetrina_opzioni() : ['' => 'Accendi l\'addon Vetrina'];
    $c = [];
    if (!$vetrina) $c[] = ec('nota_vetrina', 'intestazione', 'Questo widget usa i prodotti dell\'addon Vetrina: accendilo da Impostazioni, Addon', '', 'contenuto', ['sezione' => 'Prodotti']);
    $c[] = ec('titolo', 'testo', 'Titolo', 'Spesso scelti insieme', 'contenuto', ['sezione' => 'Prodotti']);
    foreach ([1 => 'Il prodotto principale', 2 => 'Abbinato', 3 => 'Abbinato (facoltativo)', 4 => 'Abbinato (facoltativo)'] as $i => $et) {
        $c[] = ec('prodotto_' . $i, 'scelta', $et, '', 'contenuto', ['sezione' => 'Prodotti', 'opzioni' => $opz, 'accetta' => '/^\d{1,9}$/']);
    }
    return array_merge($c, [
        ec('pulsante', 'testo', 'Testo del pulsante', 'Aggiungi tutti al carrello', 'contenuto', ['sezione' => 'Prodotti']),
        ec('nota', 'testo', 'Riga sotto il totale', 'Puoi togliere quelli che non ti servono.', 'contenuto', ['sezione' => 'Prodotti']),
        ewx_tip('nome_tipografia', 'Tipografia del nome', ' .wv-ins-nome', 'Prodotti'),
        ewx_tip('prezzo_tipografia', 'Tipografia del prezzo', ' .wv-ins-prezzo', 'Prodotti'),
    ], wv_stile(false));
}

wv_registra('scelti_insieme', 'Spesso scelti insieme', 'carrello', wv_controlli_insieme(), function (array $v, array $ctx): string {
    $id = wv_id($ctx);
    if (!vv_vetrina()) return !empty($ctx['anteprima']) ? ewx_vuoto('Spesso scelti insieme usa i prodotti della Vetrina: accendi l\'addon Vetrina da Impostazioni, Addon. Sul sito, finché è spento, il widget non si vede.') : '';
    $prod = []; $visti = [];
    for ($i = 1; $i <= 4; $i++) {
        $x = (string)($v['prodotto_' . $i] ?? '');
        if (!ctype_digit($x) || isset($visti[$x])) continue;
        $p = vt_prodotto((int)$x);
        if ($p) { $prod[] = $p; $visti[$x] = true; }
    }
    if (count($prod) < 2) return !empty($ctx['anteprima']) ? ewx_vuoto('Scegli almeno due prodotti pubblicati della Vetrina') : '';
    $firmata = vv_firma('insieme', ['p' => array_map(fn($p) => $p['id'], $prod)]);
    $esito = wv_esito($ctx);
    $out = '<section class="wv wv-box wv-insieme" id="wv-' . $id . '"' . (trim((string)$v['titolo']) !== '' ? ' aria-labelledby="wv-t-' . $id . '"' : ' aria-label="Spesso scelti insieme"') . '>'
        . (trim((string)$v['titolo']) !== '' ? '<h2 class="wv-titolo" id="wv-t-' . $id . '">' . editor_evidenza(h((string)$v['titolo'])) . '</h2>' : '')
        . wv_errore_html($esito)
        . '<form class="wv-form" method="post" action="' . h(cms_base() . '/api/vendere.php') . '" data-wv-insieme data-pp-no' . (!empty($ctx['anteprima']) ? ' data-wv-anteprima' : '') . '>'
        . '<input type="hidden" name="azione" value="insieme"><input type="hidden" name="pagina" value="' . h(wv_percorso($ctx)) . '"><input type="hidden" name="w" value="' . $id . '">'
        . '<input type="hidden" name="vv_cfg" value="' . h($firmata[0]) . '"><input type="hidden" name="vv_firma" value="' . h($firmata[1]) . '"><ul class="wv-ins-elenco">';
    $tot = 0; $quanti = 0;
    foreach ($prod as $i => $p) {
        $ok = !$p['varianti'] && vt_disponibile($p);
        $c = vt_prezzo($p);
        if ($ok) { $tot += $c; $quanti++; }
        $foto = $p['foto'][0] ?? '';
        $out .= '<li class="wv-ins-voce">' . ($i > 0 ? '<span class="wv-ins-piu" aria-hidden="true">+</span>' : '')
            . '<label class="wv-ins-carta' . ($ok ? '' : ' wv-esaurita') . '">'
            . ($foto !== '' ? '<img src="' . h($foto) . '" alt="" loading="lazy">' : '<span class="wv-ins-senza" aria-hidden="true">' . icona_svg('borsa') . '</span>')
            . '<span class="wv-ins-testo">' . ($ok ? '<input type="checkbox" name="p[]" value="' . $p['id'] . '" data-cent="' . $c . '" checked> ' : '')
            . '<span class="wv-ins-nome">' . h($p['nome']) . '</span>'
            . '<span class="wv-ins-prezzo">' . h(vt_euro($c)) . '</span>'
            . ($p['varianti'] ? '<a class="wv-link" href="' . h(vt_base() . $p['slug'] . '/') . '">Scegli la variante</a>' : ($ok ? '' : '<small>Esaurito</small>')) . '</span></label></li>';
    }
    $out .= '</ul><div class="wv-totale" aria-live="polite"><span class="wv-totale-et">Totale</span><b class="wv-totale-num" data-wv-totale>' . h(vt_euro($tot)) . '</b>'
        . (trim((string)$v['nota']) !== '' ? '<span class="wv-totale-nota">' . h((string)$v['nota']) . '</span>' : '') . '</div>'
        . ($quanti ? '<button class="wv-btn btn btn-viola" type="submit">' . h(trim((string)$v['pulsante']) ?: 'Aggiungi tutti al carrello') . '</button>' : '<p class="wv-nota">Questi prodotti si scelgono dalla loro scheda.</p>')
        . '</form></section>';
    return $out;
});

// ------------------------------------------------------------
// Scarica in cambio dell'email
// ------------------------------------------------------------

function wv_controlli_scarica(): array {
    $liste = ['' => 'La lista principale'];
    try {
        require_once __DIR__ . '/newsletter.php';
        foreach (newsletter_liste() as $l) $liste[(string)$l['id']] = (string)$l['nome'];
    } catch (Throwable $e) {}
    return array_merge([
        ec('titolo', 'testo', 'Titolo', 'Scarica la *guida gratuita*', 'contenuto', ['sezione' => 'File']),
        ec('intro', 'testolungo', 'Testo', 'Dieci consigli pratici, in un PDF da leggere in un quarto d\'ora. Lasciaci la tua email: te lo mandiamo subito dopo la conferma.', 'contenuto', ['sezione' => 'File']),
        ec('copertina', 'immagine', 'Copertina', '', 'contenuto', ['sezione' => 'File']),
        ec('file', 'scelta', 'Il file (un Download riservato)', '', 'contenuto', ['sezione' => 'File', 'opzioni' => vv_file_riservati(), 'accetta' => '/^[a-z0-9][a-z0-9._-]{0,120}$/',
            'aiuto' => 'I file riservati li carichi in Download, nella parte "Riservati": non si scaricano dal sito, arrivano solo con il link personale dopo la conferma dell\'email.']),
        ec('lista', 'scelta', 'Lista della newsletter', '', 'contenuto', ['sezione' => 'Iscrizione', 'opzioni' => $liste, 'accetta' => '/^\d{1,9}$/']),
        ec('chiedi_nome', 'interruttore', 'Chiedi anche il nome', true, 'contenuto', ['sezione' => 'Iscrizione']),
        ec('pulsante', 'testo', 'Testo del pulsante', 'Mandami la guida', 'contenuto', ['sezione' => 'Iscrizione']),
        ec('consenso', 'testo', 'Testo della spunta (vuoto: quello standard)', '', 'contenuto', ['sezione' => 'Iscrizione']),
        ec('grazie', 'testolungo', 'Messaggio dopo l\'invio', 'Controlla la posta: ti abbiamo mandato un\'email per confermare l\'indirizzo. Il file arriva subito dopo la conferma.', 'contenuto', ['sezione' => 'Iscrizione']),
        ewx_var('copertina_larghezza', 'Larghezza della copertina', '--wv-cop', 'Copertina', ['d' => ['v' => 220, 'u' => 'px']]),
        ex('copertina_bordo', 'bordo', 'Bordo e angoli', [], 'stile', ['selettore' => ' .wv-sc-copertina img', 'sezione' => 'Copertina']),
        ex('copertina_ombra', 'ombra', 'Ombra', [], 'stile', ['selettore' => ' .wv-sc-copertina img', 'sezione' => 'Copertina']),
    ], wv_stile());
}

wv_registra('scarica_email', 'Scarica in cambio dell\'email', 'download', wv_controlli_scarica(), function (array $v, array $ctx): string {
    $id = wv_id($ctx);
    $file = (string)$v['file'];
    require_once __DIR__ . '/scaricabili.php';
    $x = $file !== '' ? (scaricabili_elenco()[$file] ?? null) : null;
    if (!$x || empty($x['riservato'])) return !empty($ctx['anteprima']) ? ewx_vuoto('Scegli il file: un Download riservato (Download, parte Riservati)') : '';
    require_once __DIR__ . '/newsletter.php';
    $lista = ctype_digit((string)$v['lista']) && (int)$v['lista'] > 0 ? (int)$v['lista'] : newsletter_lista_principale();
    $esito = wv_esito($ctx);
    $cop = (string)$v['copertina'];
    $out = '<section class="wv wv-box wv-scarica" id="wv-' . $id . '" aria-labelledby="wv-t-' . $id . '"><div class="wv-sc-griglia">'
        . '<figure class="wv-sc-copertina">' . ($cop !== '' ? '<img src="' . h($cop) . '" alt="' . h('Copertina: ' . $x['titolo']) . '">' : '<span class="wv-sc-segnaposto" aria-hidden="true">' . icona_svg('documento-testo') . '<b>' . h(strtoupper((string)$x['ext'])) . '</b></span>') . '</figure><div>'
        . wv_testa($v, $id);
    if ($esito === 'conferma' || $esito === 'gia_iscritto' || $esito === 'ok') {
        $t = $esito === 'gia_iscritto' ? 'Sei già iscritto: ti abbiamo mandato per email il link per scaricare «' . $x['titolo'] . '».' : (string)$v['grazie'];
        return $out . wv_ok_html($t) . '</div></div></section>';
    }
    $firmata = vv_firma('scarica', ['file' => $file, 'lista' => $lista, 'nome' => !empty($v['chiedi_nome']), 'titolo' => vv_testo($x['titolo'], 100)]);
    $sito = (string)cms_impostazione('sito_nome', '');
    $cons = 'Voglio ricevere «' . h($x['titolo']) . '» e le email' . ($sito !== '' ? ' di ' . h($sito) : '') . '. Posso cancellarmi quando voglio. Ho letto l&#039;<a href="/privacy-policy/" target="_blank">informativa privacy</a>.';
    $out .= wv_errore_html($esito) . wv_form_apri('scarica', $ctx, $firmata, 'wv-sc')
        . '<div class="wv-campi">' . (!empty($v['chiedi_nome']) ? wv_campo_html('Nome', '<input type="text" name="nome" maxlength="100" autocomplete="given-name" required>') : '')
        . wv_campo_html('Email', '<input type="email" name="email" maxlength="190" autocomplete="email" required>') . '</div>'
        . wv_verifica_html($v, $id, $cons)
        . '<button class="wv-btn btn btn-viola" type="submit">' . icona_svg('download') . ' ' . h(trim((string)$v['pulsante']) ?: 'Mandami il file') . '</button>'
        . '<p class="wv-nota">' . h(strtoupper((string)$x['ext'])) . ($x['peso'] > 0 ? ', ' . ($x['peso'] < 1048576 ? max(1, (int)round($x['peso'] / 1024)) . ' KB' : h(number_format($x['peso'] / 1048576, 1, ',', '.')) . ' MB') : '') . '. Ti chiediamo di confermare l&#039;email: il link al file arriva subito dopo.</p>'
        . '</form>' . wv_script_moduli() . '</div></div></section>';
    return $out;
});
