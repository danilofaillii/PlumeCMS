<?php
/**
 * 3.0.0: i widget per vendere (gruppo "Vendere" dell'editor). Manuale tecnico, capitolo dei widget per vendere.
 *
 *   preventivo_veloce  Preventivo veloce: domande a passi, totale indicativo, richiesta nel motore dei form
 *   prezzi_periodo     Prezzi mensili e annuali: le carte della Tabella prezzi con l'interruttore Mensile/Annuale
 *   configuratore      Configuratore: gruppi di opzioni con foto e sovrapprezzo; richiesta o carrello della Vetrina
 *   calcolatore        Calcolatore: campi e una formula, con il valutatore di includes/vendere-formula.php (mai eval)
 *   trova_servizio     Trova il servizio giusto: tre o quattro domande che portano a un risultato
 *   buono_regalo       Buono regalo: la richiesta (motore dei form) e i buoni in Newsletter e form > Buoni regalo
 *   scelti_insieme     Spesso scelti insieme: prodotti della Vetrina abbinati, "Aggiungi tutti"
 *   scarica_email      Scarica in cambio dell'email: un Download riservato dopo la doppia conferma
 *   paga_paypal        Pulsante di pagamento: link PayPal.me o modulo PayPal classico, senza script di terzi (editor-widget-vendere-c.php)
 *
 * Il motore (firme, prezzi, buoni, form di appoggio) sta in includes/vendere-motore.php; le richieste arrivano a
 * api/vendere.php. Classi pubbliche wv-*; fogli e script sito/assets/vendere.css e vendere.js, solo dove c'è un widget.
 * Il secondo blocco di widget sta in editor-widget-vendere-b.php.
 */

require_once __DIR__ . '/vendere-motore.php';

const WV_ASSET = ['css' => ['widget.css', 'vendere.css'], 'js' => ['vendere.js']];

// ------------------------------------------------------------
// Pezzi comuni
// ------------------------------------------------------------

/** L'id del widget, sicuro per gli attributi. */
function wv_id(array $ctx): string {
    return preg_match('/^[a-z0-9]{1,12}$/', (string)($ctx['id'] ?? '')) ? (string)$ctx['id'] : 'x';
}

/** Il percorso della pagina (solo percorsi interni). */
function wv_percorso(array $ctx): string {
    $p = (string)($ctx['percorso'] ?? '/');
    return preg_match('~^/[a-z0-9/-]*$~', $p) ? $p : '/';
}

/** L'esito di un invio tornato a questa pagina per questo widget: '' se non c'è. */
function wv_esito(array $ctx): string {
    if (!empty($ctx['anteprima']) || ($_GET['w'] ?? '') !== wv_id($ctx)) return '';
    $e = (string)($_GET['wv'] ?? '');
    return preg_match('/^(?:[a-z_]{1,30}|campo:[\p{L}0-9 \'.]{1,60})$/u', $e) ? $e : '';
}

function wv_registra(string $tipo, string $etichetta, string $icona, array $controlli, callable $disegna): void {
    editor_registra_widget($tipo, ['etichetta' => $etichetta, 'icona' => icona_svg($icona) ?: $icona, 'gruppo' => 'Vendere', 'controlli' => array_values(array_filter($controlli))], $disegna);
    editor_registra_asset($tipo, WV_ASSET);
}

/** I controlli di stile che hanno tutti i widget: colori, titolo, testo, campi, pulsante, riquadro. */
function wv_stile(bool $campi = true): array {
    $c = [
        ewx_col('accento', 'Colore principale (totali, scelte, barra)', '--wv-acc', 'Colori'),
        ewx_col('testo_colore', 'Colore del testo', '--wv-txt', 'Colori'),
        ewx_col('tenue_colore', 'Colore dei testi secondari', '--wv-txt2', 'Colori'),
        ewx_col('titolo_colore', 'Colore', '--wv-tc', 'Titolo'),
        ewx_tip('titolo_tipografia', 'Tipografia', ' .wv-titolo', 'Titolo'),
        ewx_tip('testo_tipografia', 'Tipografia', ' .wv-intro', 'Testo'),
    ];
    if ($campi) {
        $c[] = ewx_tip('etichette_tipografia', 'Tipografia delle etichette', ' .wv-etichetta', 'Campi');
        $c[] = ewx_col('campi_sfondo', 'Sfondo dei campi', '--wv-in', 'Campi');
        $c[] = ewx_col('campi_bordo', 'Bordo dei campi', '--wv-inb', 'Campi');
        $c[] = ewx_col('scelta_sfondo', 'Sfondo della scelta fatta', '--wv-sel', 'Campi');
    }
    return array_merge($c, [
        ewx_tip('pulsante_tipografia', 'Tipografia', ' .wv-btn', 'Pulsante'),
        ewx_col('pulsante_colore', 'Colore del testo', '--wv-btc', 'Pulsante'),
        ewx_col('pulsante_sfondo', 'Sfondo', '--wv-bbg', 'Pulsante'),
        ex('pulsante_bordo', 'bordo', 'Bordo e angoli', [], 'stile', ['selettore' => ' .wv-btn', 'sezione' => 'Pulsante']),
        ...ewx_riquadro_stile(' .wv-box'),
    ]);
}

/** I controlli comuni di una richiesta: telefono, note, pulsante, privacy, grazie. */
function wv_controlli_richiesta(string $pulsante, string $grazie, bool $note = true): array {
    return [
        ec('tel_obbligatorio', 'interruttore', 'Telefono obbligatorio', false, 'contenuto', ['sezione' => 'Richiesta']),
        $note ? ec('mostra_note', 'interruttore', 'Campo per le note', true, 'contenuto', ['sezione' => 'Richiesta']) : null,
        ec('pulsante', 'testo', 'Testo del pulsante', $pulsante, 'contenuto', ['sezione' => 'Richiesta']),
        ec('consenso', 'testo', 'Testo della spunta privacy (vuoto: quello standard)', '', 'contenuto', ['sezione' => 'Richiesta']),
        ec('grazie', 'testolungo', 'Messaggio dopo l\'invio', $grazie, 'contenuto', ['sezione' => 'Richiesta',
            'aiuto' => 'La richiesta arriva nel pannello in Invii dei form e per email a chi dice il suo form (Form, «nome», Dopo l\'invio). Con l\'addon CRM acceso entra anche lì.']),
    ];
}

/** Titolo e testo sopra. */
function wv_testa(array $v, string $id, string $livello = 'h2'): string {
    $t = trim((string)($v['titolo'] ?? ''));
    $i = trim((string)($v['intro'] ?? ''));
    return ($t !== '' ? '<' . $livello . ' class="wv-titolo" id="wv-t-' . $id . '">' . editor_evidenza(h($t)) . '</' . $livello . '>' : '')
        . ($i !== '' ? '<p class="wv-intro">' . nl2br(h($i), false) . '</p>' : '');
}

/** Un campo con l'etichetta. */
function wv_campo_html(string $etichetta, string $campo, bool $largo = false, bool $facoltativo = false): string {
    return '<label class="wv-campo' . ($largo ? ' wv-largo' : '') . '"><span class="wv-etichetta">' . $etichetta . ($facoltativo ? ' <small>(facoltativo)</small>' : '') . '</span>' . $campo . '</label>';
}

/** I campi del contatto: nome, email, telefono, note. */
function wv_contatto_html(array $v, bool $note = true): string {
    $tel = !empty($v['tel_obbligatorio']);
    return '<div class="wv-campi">'
        . wv_campo_html('Nome e cognome', '<input type="text" name="nome" maxlength="100" autocomplete="name" required>')
        . wv_campo_html('Email', '<input type="email" name="email" maxlength="190" autocomplete="email" required>')
        . wv_campo_html('Telefono', '<input type="tel" name="telefono" maxlength="30" autocomplete="tel"' . ($tel ? ' required' : '') . '>', false, !$tel)
        . ($note && !empty($v['mostra_note']) ? wv_campo_html('Note', '<textarea name="note" rows="3" maxlength="2000"></textarea>', true, true) : '')
        . '</div>';
}

/** Apertura del modulo verso api/vendere.php, con la configurazione firmata. */
function wv_form_apri(string $azione, array $ctx, array $firmata, string $classe = '', string $extra = ''): string {
    return '<form class="wv-form ' . $classe . '" method="post" action="' . h(cms_base() . '/api/vendere.php') . '" data-captcha data-pp-no' . (!empty($ctx['anteprima']) ? ' data-wv-anteprima' : '') . $extra . '>'
        . '<input type="hidden" name="azione" value="' . h($azione) . '"><input type="hidden" name="pagina" value="' . h(wv_percorso($ctx)) . '"><input type="hidden" name="w" value="' . wv_id($ctx) . '">'
        . '<input type="hidden" name="vv_cfg" value="' . h($firmata[0]) . '"><input type="hidden" name="vv_firma" value="' . h($firmata[1]) . '"><input type="hidden" name="captcha" value="">';
}

/** Campo esca, privacy, "Sono una persona" e, senza JavaScript, la domanda di controllo. */
function wv_verifica_html(array $v, string $id, string $consensoPred = ''): string {
    $cons = trim((string)($v['consenso'] ?? ''));
    $cons = $cons !== '' ? h($cons) : ($consensoPred !== '' ? $consensoPred : 'Ho letto l&#039;<a href="/privacy-policy/" target="_blank">informativa privacy</a> e accetto il trattamento dei miei dati per questa richiesta.');
    $domanda = '';
    if (is_file(__DIR__ . '/form-brevo.php')) {
        require_once __DIR__ . '/form-brevo.php';
        if (function_exists('fb_domanda_html')) $domanda = '<noscript><p class="wv-nota">Senza JavaScript la casella qui sopra non funziona: rispondi alla domanda di controllo.</p>' . fb_domanda_html(abs(crc32($id)) % 100000) . '</noscript>';
    }
    return '<div class="esca" aria-hidden="true"><label>Sito web <input name="sito_web" tabindex="-1" autocomplete="off"></label></div>'
        . '<label class="spunta"><input type="checkbox" name="privacy" value="1" required> <span>' . $cons . '</span></label>'
        . '<label class="captcha"><input type="checkbox"> <span>Sono una persona</span> <span class="captcha-stato" aria-live="polite"></span></label>' . $domanda;
}

/** Lo script del captcha dei moduli. */
function wv_script_moduli(): string {
    return '<script src="' . h(function_exists('sito_versione_asset') ? sito_versione_asset('moduli.js') : cms_base() . '/sito/assets/moduli.js') . '" defer></script>';
}

/** Il messaggio d'errore di un invio, oppure ''. */
function wv_errore_html(string $esito): string {
    if ($esito === '' || $esito === 'ok' || $esito === 'conferma' || $esito === 'gia_iscritto') return ''; // 'email' è l'errore dell'indirizzo storto, non un esito buono
    return '<p class="modulo-errore" role="alert">' . h(vv_errore($esito)) . '</p>';
}

/** Il blocco "fatto" dopo un invio. */
function wv_ok_html(string $testo, string $piu = '', string $altro = ''): string {
    return '<div class="wv-ok" role="status" tabindex="-1">' . icona_svg('spunta-cerchio') . '<div><p>' . nl2br(h($testo), false) . '</p>' . $piu . '</div></div>' . $altro;
}

/** La valuta per Google: '€' e 'EUR' danno EUR, '$' USD, '£' GBP; altrimenti '' (niente dati per Google). */
function wv_valuta_iso(string $v): string {
    $v = trim($v);
    return ['€' => 'EUR', 'EUR' => 'EUR', 'eur' => 'EUR', '$' => 'USD', 'USD' => 'USD', '£' => 'GBP', 'GBP' => 'GBP', 'CHF' => 'CHF'][$v] ?? '';
}

/** Un nodo per i dati per Google, nel grafo della pagina (sito_jsonld_unisci). */
function wv_jsonld(array $nodo): string {
    $grafo = function_exists('sito_jsonld_unisci');
    return '<script type="application/ld+json"' . ($grafo ? ' data-pl-grafo' : '') . '>' . json_encode(['@context' => 'https://schema.org'] + $nodo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
}

/** Un prezzo per i dati per Google: "120.00". */
function wv_prezzo_ld(float $x): string {
    return number_format(vv_arrotonda($x, 2), 2, '.', '');
}

// ------------------------------------------------------------
// Preventivo veloce
// ------------------------------------------------------------

function wv_controlli_preventivo(): array {
    return array_merge([
        ec('titolo', 'testo', 'Titolo', 'Quanto costa *imbiancare* casa?', 'contenuto', ['sezione' => 'Preventivo', 'aiuto' => 'Le parole fra asterischi escono in evidenza.']),
        ec('intro', 'testolungo', 'Testo sopra', 'Rispondi a quattro domande: vedi subito un prezzo indicativo e ti mandiamo il preventivo vero.', 'contenuto', ['sezione' => 'Preventivo']),
        ec('domande', 'ripetitore', 'Domande', [
            ['domanda' => 'Che locale è?', 'tipo' => 'singola', 'opzioni' => "Appartamento | 0\nUfficio | x1,2\nNegozio | x1,3", 'minimo' => 1, 'massimo' => 10, 'unita' => '', 'prezzo' => '', 'aiuto' => '', 'obbligatoria' => true],
            ['domanda' => 'Quanti metri quadri?', 'tipo' => 'numero', 'opzioni' => '', 'minimo' => 20, 'massimo' => 400, 'unita' => 'm²', 'prezzo' => '6-8', 'aiuto' => 'Basta un numero a occhio.', 'obbligatoria' => true],
            ['domanda' => 'Cosa aggiungiamo?', 'tipo' => 'multipla', 'opzioni' => "Stucco e rasatura | 150-250\nPittura lavabile | 80\nSoffitti | 120-180", 'minimo' => 1, 'massimo' => 10, 'unita' => '', 'prezzo' => '', 'aiuto' => 'Puoi sceglierne più di una, o nessuna.', 'obbligatoria' => false],
            ['domanda' => 'Spostiamo noi i mobili?', 'tipo' => 'sino', 'opzioni' => '', 'minimo' => 1, 'massimo' => 10, 'unita' => '', 'prezzo' => '100', 'aiuto' => '', 'obbligatoria' => true],
        ], 'contenuto', ['sezione' => 'Domande', 'max_voci' => VV_DOMANDE_MAX, 'titolo_voce' => 'domanda', 'campi' => [
            ec('domanda', 'testo', 'Domanda', 'Nuova domanda'),
            ec('tipo', 'scelta', 'Tipo di risposta', 'singola', 'contenuto', ['opzioni' => ['singola' => 'Una scelta', 'multipla' => 'Più scelte', 'numero' => 'Un numero', 'sino' => 'Sì o no']]),
            ec('opzioni', 'testolungo', 'Risposte, una per riga: Testo | prezzo', "Prima | 100\nSeconda | 200", 'contenuto', ['aiuto' => 'Solo per "Una scelta" e "Più scelte". Il prezzo: 100 (si aggiunge), 100-150 (da... a...), x1,2 (moltiplica il totale), 0 o niente.']),
            ec('prezzo', 'testo', 'Prezzo per unità (numero) o per il sì', '', 'contenuto', ['aiuto' => 'Per "Un numero": il prezzo di ogni unità, per esempio 6-8. Per "Sì o no": quanto costa il sì.']),
            ec('minimo', 'numero', 'Numero più piccolo', 1, 'contenuto', ['min' => -1000000, 'max' => 1000000]),
            ec('massimo', 'numero', 'Numero più grande', 10, 'contenuto', ['min' => -1000000, 'max' => 1000000]),
            ec('unita', 'testo', 'Unità del numero (m², ore, persone...)', ''),
            ec('aiuto', 'testo', 'Riga d\'aiuto sotto la domanda', ''),
            ec('obbligatoria', 'interruttore', 'Obbligatoria', true),
        ]]),
        ec('base', 'testo', 'Prezzo di partenza (si aggiunge sempre)', '0', 'contenuto', ['sezione' => 'Prezzo', 'aiuto' => 'Un numero (150) o un intervallo (100-200).']),
        ec('valuta', 'testo', 'Valuta', '€', 'contenuto', ['sezione' => 'Prezzo']),
        ec('mostra_totale', 'interruttore', 'Mostra il totale mentre si risponde', true, 'contenuto', ['sezione' => 'Prezzo']),
        ec('nota_prezzo', 'testo', 'Riga sotto il totale', 'Prezzo indicativo: quello vero lo diamo dopo il sopralluogo.', 'contenuto', ['sezione' => 'Prezzo']),
        ec('passi', 'interruttore', 'Una domanda alla volta', true, 'contenuto', ['sezione' => 'Disposizione', 'aiuto' => 'Senza JavaScript le domande stanno comunque tutte in una pagina.']),
    ], wv_controlli_richiesta('Ricevi il preventivo', 'Grazie, abbiamo ricevuto le tue risposte. Ti mandiamo il preventivo entro due giorni lavorativi.'), wv_stile());
}

wv_registra('preventivo_veloce', 'Preventivo veloce', 'calcolatrice', wv_controlli_preventivo(), function (array $v, array $ctx): string {
    $id = wv_id($ctx);
    $domande = vv_preventivo_domande($v['domande']);
    if (!$domande) return !empty($ctx['anteprima']) ? ewx_vuoto('Aggiungi almeno una domanda con le sue risposte') : '';
    $val = vv_testo($v['valuta'], 5) ?: '€';
    $esito = wv_esito($ctx);
    $out = '<section class="wv wv-box wv-preventivo" id="wv-' . $id . '" aria-labelledby="wv-t-' . $id . '">' . wv_testa($v, $id);
    if ($esito === 'ok') {
        $tot = (string)($_GET['tot'] ?? '');
        $piu = '';
        if (preg_match('/^(\d{1,9}(?:\.\d{1,2})?)_(\d{1,9}(?:\.\d{1,2})?)$/', $tot, $m) && hash_equals(vv_sigla('tot|' . $id . '|' . $tot), (string)($_GET['k'] ?? ''))) {
            $piu = '<p class="wv-totale-fine">Prezzo indicativo: <b>' . h(vv_intervallo((float)$m[1], (float)$m[2], $val)) . '</b></p>';
        }
        return $out . wv_ok_html((string)$v['grazie'], $piu, '<p><a class="wv-link" href="' . h(wv_percorso($ctx)) . '#wv-' . $id . '">Fai un\'altra richiesta</a></p>') . '</section>';
    }
    $cfg = ['domande' => $domande, 'base' => vv_testo($v['base'], 40), 'valuta' => $val, 'tel' => !empty($v['tel_obbligatorio']), 'titolo' => vv_testo($v['titolo'], 200)];
    $firmata = vv_firma('preventivo', $cfg);
    // Per il browser: solo quello che serve al totale (le stesse regole di vv_preventivo_calcola, in vendere.js).
    $dati = ['base' => $cfg['base'], 'valuta' => $val, 'domande' => array_map(fn($q) => array_intersect_key($q, array_flip(['tipo', 'opzioni', 'prezzo'])), $domande)];
    $out .= wv_errore_html($esito)
        . wv_form_apri('preventivo', $ctx, $firmata, 'wv-pv' . (!empty($v['passi']) ? ' wv-a-passi' : ''), ' data-wv-preventivo="' . h((string)json_encode($dati, JSON_UNESCAPED_UNICODE)) . '"');
    $n = count($domande);
    $out .= '<p class="wv-avanzamento" aria-live="polite" hidden><span class="wv-barra"><span></span></span><span class="wv-passo-n"></span></p>';
    foreach ($domande as $i => $q) {
        $obbl = $q['obbligatoria'];
        $out .= '<fieldset class="wv-passo" data-passo="' . $i . '"><legend class="wv-etichetta wv-domanda">' . h($q['domanda']) . ($obbl ? '' : ' <small>(facoltativa)</small>') . '</legend>'
            . ($q['aiuto'] !== '' ? '<p class="wv-aiuto">' . h($q['aiuto']) . '</p>' : '');
        if ($q['tipo'] === 'singola' || $q['tipo'] === 'multipla') {
            $out .= '<div class="wv-scelte">';
            foreach ($q['opzioni'] as $j => $o) {
                $out .= '<label class="wv-scelta"><input type="' . ($q['tipo'] === 'singola' ? 'radio' : 'checkbox') . '" name="r[' . $i . ']' . ($q['tipo'] === 'multipla' ? '[]' : '') . '" value="' . $j . '"' . ($q['tipo'] === 'singola' && $obbl && $j === 0 ? ' required' : '') . '><span>' . h($o['etichetta']) . '</span></label>';
            }
            $out .= '</div>';
        } elseif ($q['tipo'] === 'numero') {
            $out .= '<label class="wv-numero"><input type="number" name="r[' . $i . ']" min="' . $q['minimo'] . '" max="' . $q['massimo'] . '" step="any" inputmode="decimal"' . ($obbl ? ' required' : '') . ' aria-label="' . h($q['domanda']) . '">'
                . ($q['unita'] !== '' ? '<span>' . h($q['unita']) . '</span>' : '') . '</label><p class="wv-aiuto">Da ' . $q['minimo'] . ' a ' . $q['massimo'] . '.</p>';
        } else {
            $out .= '<div class="wv-scelte wv-sino"><label class="wv-scelta"><input type="radio" name="r[' . $i . ']" value="si"' . ($obbl ? ' required' : '') . '><span>Sì</span></label>'
                . '<label class="wv-scelta"><input type="radio" name="r[' . $i . ']" value="no"><span>No</span></label></div>';
        }
        $out .= '</fieldset>';
    }
    $out .= '<fieldset class="wv-passo wv-passo-fine" data-passo="' . $n . '"><legend class="wv-etichetta wv-domanda">Dove ti mandiamo il preventivo?</legend>'
        . wv_contatto_html($v) . wv_verifica_html($v, $id) . '</fieldset>';
    if (!empty($v['mostra_totale'])) {
        $out .= '<div class="wv-totale" aria-live="polite"><span class="wv-totale-et">Prezzo indicativo</span><b class="wv-totale-num" data-wv-totale>-</b>'
            . '<span class="wv-totale-nota">' . h((string)$v['nota_prezzo']) . '</span><noscript><span class="wv-totale-nota">Il prezzo indicativo lo vedi dopo l&#039;invio.</span></noscript></div>';
    }
    $out .= '<div class="wv-azioni"><button type="button" class="wv-btn wv-btn-filo" data-wv-indietro hidden>Indietro</button>'
        . '<button type="button" class="wv-btn" data-wv-avanti hidden>Avanti</button>'
        . '<button class="wv-btn btn btn-viola" type="submit" data-wv-invia>' . h(trim((string)$v['pulsante']) ?: 'Ricevi il preventivo') . '</button></div>'
        . '</form>' . wv_script_moduli();
    return $out . '</section>';
});

// ------------------------------------------------------------
// Prezzi mensili e annuali
// ------------------------------------------------------------

function wv_controlli_prezzi(): array {
    return [
        ec('titolo', 'testo', 'Titolo (facoltativo)', '', 'contenuto', ['sezione' => 'Piani']),
        ec('piani', 'ripetitore', 'Piani', [
            ['nome' => 'Base', 'sottotitolo' => 'Per cominciare', 'mensile' => '19', 'annuale' => '15', 'voci' => "Un sito di 5 pagine\nModulo dei contatti\nAssistenza via email", 'pulsante' => 'Scegli Base', 'pulsante_link' => '/contatti/', 'evidenza' => false, 'nastro' => ''],
            ['nome' => 'Bottega', 'sottotitolo' => 'Il più scelto', 'mensile' => '39', 'annuale' => '31', 'voci' => "Pagine senza limite\nNewsletter e form\nAssistenza al telefono", 'pulsante' => 'Scegli Bottega', 'pulsante_link' => '/contatti/', 'evidenza' => true, 'nastro' => 'Consigliato'],
            ['nome' => 'Studio', 'sottotitolo' => 'Per chi cresce', 'mensile' => '69', 'annuale' => '55', 'voci' => "Tutto di Bottega\nNegozio online\nUn'ora di consulenza al mese", 'pulsante' => 'Scegli Studio', 'pulsante_link' => '/contatti/', 'evidenza' => false, 'nastro' => ''],
        ], 'contenuto', ['sezione' => 'Piani', 'max_voci' => 6, 'titolo_voce' => 'nome', 'campi' => [
            ec('nome', 'testo', 'Nome del piano', 'Piano'),
            ec('sottotitolo', 'testo', 'Sottotitolo', ''),
            ec('mensile', 'testo', 'Prezzo al mese, pagando ogni mese', '20'),
            ec('annuale', 'testo', 'Prezzo al mese, pagando l\'anno intero', '16'),
            ec('voci', 'testolungo', 'Cosa comprende, una voce per riga', ''),
            ec('pulsante', 'testo', 'Testo del pulsante', 'Scegli'),
            ec('pulsante_link', 'testo', 'Link del pulsante', ''),
            ec('evidenza', 'interruttore', 'In evidenza (bordo colorato)', false),
            ec('nastro', 'testo', 'Nastro (facoltativo)', ''),
        ]]),
        ec('valuta', 'testo', 'Valuta', '€', 'contenuto', ['sezione' => 'Periodo']),
        ec('etichetta_mensile', 'testo', 'Etichetta del mensile', 'Mensile', 'contenuto', ['sezione' => 'Periodo']),
        ec('etichetta_annuale', 'testo', 'Etichetta dell\'annuale', 'Annuale', 'contenuto', ['sezione' => 'Periodo']),
        ec('risparmio', 'testo', 'Frase del risparmio (vuoto: calcolata, per esempio "risparmi il 20%")', '', 'contenuto', ['sezione' => 'Periodo']),
        ec('partenza', 'scelta', 'Si apre su', 'mensile', 'contenuto', ['sezione' => 'Periodo', 'opzioni' => ['mensile' => 'Mensile', 'annuale' => 'Annuale']]),
        ec('periodo_testo', 'testo', 'Dopo il prezzo', '/ mese', 'contenuto', ['sezione' => 'Periodo']),
        ec('dati_google', 'interruttore', 'Dati per Google (prezzi dei piani)', true, 'contenuto', ['sezione' => 'Periodo']),
        ewx_colonne(3),
        ewx_col('interruttore_sfondo', 'Sfondo dell\'interruttore', '--wv-sw', 'Interruttore'),
        ewx_col('interruttore_attivo', 'Sfondo della scelta attiva', '--wv-acc', 'Interruttore'),
        ewx_col('testa_sfondo', 'Sfondo dell\'intestazione', '--ew-hbg', 'Carte'),
        ...ewx_testo_stile('nome', 'Nome del piano', ' .ew-prezzo-titolo', '--ew-tc'),
        ...ewx_testo_stile('prezzo', 'Prezzo', ' .ew-prezzo-num', '--ew-pc'),
        ...ewx_testo_stile('voci', 'Voci', ' .ew-prezzo-voci li', '--ew-lc'),
        ewx_col('voci_icona_colore', 'Colore delle icone', '--ew-c1', 'Voci'),
        ewx_col('nastro_sfondo', 'Sfondo del nastro', '--ew-rbg', 'Carte'),
        ewx_var('spazio', 'Spazio fra le carte', '--wv-gap', 'Carte', ['d' => ['v' => 24, 'u' => 'px']]),
        ewx_tip('titolo_tipografia', 'Tipografia del titolo', ' .wv-titolo', 'Titolo'),
        ewx_col('pulsante_sfondo', 'Sfondo del pulsante', '--ew-bbg', 'Pulsante'),
        ewx_col('pulsante_colore', 'Colore del testo del pulsante', '--ew-btc', 'Pulsante'),
        ...ewx_riquadro_stile(' .ew-prezzo', 'Carte'),
    ];
}

/** Un numero di prezzo scritto a mano ("19", "15,50"): float o null. */
function wv_num_prezzo(mixed $x): ?float {
    $s = str_replace([' ', '€'], '', vv_testo($x, 20));
    $s = str_replace(',', '.', $s);
    return is_numeric($s) && (float)$s >= 0 && (float)$s < 1e9 ? (float)$s : null;
}

wv_registra('prezzi_periodo', 'Prezzi mensili e annuali', 'euro', wv_controlli_prezzi(), function (array $v, array $ctx): string {
    $id = wv_id($ctx);
    $val = vv_testo($v['valuta'], 5) ?: '€';
    $piani = [];
    $max = 0;
    foreach ((array)$v['piani'] as $p) {
        $m = wv_num_prezzo($p['mensile'] ?? ''); $a = wv_num_prezzo($p['annuale'] ?? '');
        if (trim((string)($p['nome'] ?? '')) === '' || $m === null) continue;
        if ($a === null) $a = $m;
        if ($m > 0 && $a < $m) $max = max($max, (int)floor((1 - $a / $m) * 100 + 0.5));
        $piani[] = $p + ['m' => $m, 'a' => $a];
    }
    if (!$piani) return !empty($ctx['anteprima']) ? ewx_vuoto('Aggiungi almeno un piano con il prezzo al mese') : '';
    $ann = $v['partenza'] === 'annuale';
    $fmt = fn(float $x) => vv_numero_it($x, floor($x) == $x ? 0 : 2);
    $risp = trim((string)$v['risparmio']) !== '' ? trim((string)$v['risparmio']) : ($max > 0 ? (count(array_unique(array_map(fn($p) => $p['m'] > 0 ? (int)floor((1 - $p['a'] / $p['m']) * 100 + 0.5) : 0, $piani))) > 1 ? 'risparmi fino al ' : 'risparmi il ') . $max . '%' : '');
    $em = h(vv_testo($v['etichetta_mensile'], 30) ?: 'Mensile'); $ea = h(vv_testo($v['etichetta_annuale'], 30) ?: 'Annuale');
    $out = '<div class="wv wv-prezzi" id="wv-' . $id . '" data-wv-prezzi data-periodo="' . ($ann ? 'annuale' : 'mensile') . '">'
        . (trim((string)$v['titolo']) !== '' ? '<h2 class="wv-titolo">' . editor_evidenza(h((string)$v['titolo'])) . '</h2>' : '')
        . '<div class="wv-periodo" role="group" aria-label="Come paghi" hidden>'
        . '<button type="button" class="wv-periodo-btn" data-periodo="mensile" aria-pressed="' . ($ann ? 'false' : 'true') . '">' . $em . '</button>'
        . '<button type="button" class="wv-periodo-btn" data-periodo="annuale" aria-pressed="' . ($ann ? 'true' : 'false') . '">' . $ea . ($risp !== '' ? ' <span class="wv-risparmio">' . h($risp) . '</span>' : '') . '</button></div>'
        . '<div class="wv-piani">';
    $offerte = [];
    foreach ($piani as $p) {
        $mostra = $ann ? $p['a'] : $p['m'];
        $url = editor_link_sicuro((string)($p['pulsante_link'] ?? ''));
        $voci = array_filter(array_map('trim', preg_split('/\R/u', (string)($p['voci'] ?? ''))), fn($x) => $x !== '');
        $out .= '<div class="ew-prezzo' . (!empty($p['evidenza']) ? ' ew-prezzo-evidenza' : '') . '"><div class="ew-prezzo-testa"><h3 class="ew-prezzo-titolo">' . h((string)$p['nome']) . '</h3>'
            . (trim((string)($p['sottotitolo'] ?? '')) !== '' ? '<p class="ew-prezzo-sotto">' . h((string)$p['sottotitolo']) . '</p>' : '') . '</div>'
            . '<div class="ew-prezzo-importo"><span class="ew-prezzo-cifra"><b class="ew-prezzo-num" data-m="' . h($fmt($p['m'])) . '" data-a="' . h($fmt($p['a'])) . '">' . h($fmt($mostra)) . '</b> <span class="ew-prezzo-valuta">' . h($val) . '</span></span>'
            . (trim((string)$v['periodo_testo']) !== '' ? '<span class="ew-prezzo-periodo">' . h((string)$v['periodo_testo']) . '</span>' : '') . '</div>'
            . '<p class="wv-pp-alt" data-m="' . h('Con il piano annuale: ' . $fmt($p['a']) . ' ' . $val . ' al mese, ' . $fmt($p['a'] * 12) . ' ' . $val . ' l\'anno.') . '" data-a="' . h('Pagato una volta l\'anno: ' . $fmt($p['a'] * 12) . ' ' . $val . '. Ogni mese: ' . $fmt($p['m']) . ' ' . $val . '.') . '">'
            . h($ann ? 'Pagato una volta l\'anno: ' . $fmt($p['a'] * 12) . ' ' . $val . '. Ogni mese: ' . $fmt($p['m']) . ' ' . $val . '.' : 'Con il piano annuale: ' . $fmt($p['a']) . ' ' . $val . ' al mese, ' . $fmt($p['a'] * 12) . ' ' . $val . ' l\'anno.') . '</p>'
            . ($voci ? '<ul class="ew-prezzo-voci">' . implode('', array_map(fn($x) => '<li>' . icona_svg('spunta') . '<span>' . h(mb_substr($x, 0, 200)) . '</span></li>', array_slice($voci, 0, 20))) . '</ul>' : '')
            . (trim((string)($p['pulsante'] ?? '')) !== '' ? '<div class="ew-prezzo-azione"><a class="btn btn-viola ew-prezzo-pulsante" href="' . h($url ?: '#') . '">' . h((string)$p['pulsante']) . '</a></div>' : '')
            . (trim((string)($p['nastro'] ?? '')) !== '' ? '<span class="ew-prezzo-nastro ew-nastro-destra"><span>' . h((string)$p['nastro']) . '</span></span>' : '')
            . '</div>';
        $iso = wv_valuta_iso($val);
        if ($iso !== '') {
            $offerte[] = ['@type' => 'Offer', 'name' => vv_testo($p['nome'], 100) . ' (mensile)', 'price' => wv_prezzo_ld($p['m']), 'priceCurrency' => $iso,
                'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => wv_prezzo_ld($p['m']), 'priceCurrency' => $iso, 'unitCode' => 'MON']];
            $offerte[] = ['@type' => 'Offer', 'name' => vv_testo($p['nome'], 100) . ' (annuale)', 'price' => wv_prezzo_ld($p['a'] * 12), 'priceCurrency' => $iso,
                'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => wv_prezzo_ld($p['a'] * 12), 'priceCurrency' => $iso, 'unitCode' => 'ANN']];
        }
    }
    $out .= '</div></div>';
    if (!empty($v['dati_google']) && $offerte && empty($ctx['anteprima'])) {
        $nome = vv_testo($v['titolo'], 150) ?: (string)cms_impostazione('sito_nome', '');
        $out .= wv_jsonld(['@type' => 'Product', 'name' => $nome !== '' ? strip_tags(str_replace('*', '', $nome)) : 'Piani', 'offers' => $offerte]);
    }
    ewx_css_colonne($ctx, ' .wv-piani', $v['colonne']);
    return $out;
});

// ------------------------------------------------------------
// Configuratore
// ------------------------------------------------------------

function wv_controlli_configuratore(): array {
    $vetrina = vv_vetrina();
    // La condizione "solo se il prodotto è scritto qui" vale solo se la scelta c'è (Vetrina accesa).
    $man = fn(array $x) => $vetrina ? $x + ['condizione' => ['origine' => 'manuale']] : $x;
    return array_merge([
        $vetrina ? ec('origine', 'scelta', 'Il prodotto', 'manuale', 'contenuto', ['sezione' => 'Prodotto', 'opzioni' => ['manuale' => 'Lo scrivo qui (si chiede la configurazione)', 'vetrina' => 'Un prodotto della Vetrina con le varianti (si aggiunge al carrello)']])
            : ec('nota_vetrina', 'intestazione', 'Con l\'addon Vetrina acceso puoi usare un prodotto del negozio e il suo carrello', '', 'contenuto', ['sezione' => 'Prodotto']),
        $vetrina ? ec('prodotto_vetrina', 'scelta', 'Prodotto della Vetrina', '', 'contenuto', ['sezione' => 'Prodotto', 'opzioni' => vv_vetrina_opzioni(), 'accetta' => '/^\d{1,9}$/', 'condizione' => ['origine' => 'vetrina']]) : null,
        ec('prodotto', 'testo', 'Nome del prodotto', 'Tavolo su misura', 'contenuto', $man(['sezione' => 'Prodotto'])),
        ec('descrizione', 'testolungo', 'Descrizione', 'Lo costruiamo nella nostra bottega, con il legno e la misura che scegli tu.', 'contenuto', ['sezione' => 'Prodotto']),
        ec('immagine', 'immagine', 'Foto principale', '', 'contenuto', $man(['sezione' => 'Prodotto'])),
        ec('base', 'testo', 'Prezzo di partenza', '450', 'contenuto', $man(['sezione' => 'Prodotto'])),
        ec('valuta', 'testo', 'Valuta', '€', 'contenuto', $man(['sezione' => 'Prodotto'])),
        ec('opzioni', 'ripetitore', 'Opzioni', [
            ['gruppo' => 'Legno', 'etichetta' => 'Rovere', 'sovrapprezzo' => '0', 'immagine' => '', 'disponibile' => true],
            ['gruppo' => 'Legno', 'etichetta' => 'Noce', 'sovrapprezzo' => '120', 'immagine' => '', 'disponibile' => true],
            ['gruppo' => 'Legno', 'etichetta' => 'Ciliegio', 'sovrapprezzo' => '90', 'immagine' => '', 'disponibile' => false],
            ['gruppo' => 'Misura', 'etichetta' => '160 x 90 cm', 'sovrapprezzo' => '0', 'immagine' => '', 'disponibile' => true],
            ['gruppo' => 'Misura', 'etichetta' => '200 x 100 cm', 'sovrapprezzo' => '180', 'immagine' => '', 'disponibile' => true],
            ['gruppo' => 'Misura', 'etichetta' => '240 x 100 cm', 'sovrapprezzo' => '320', 'immagine' => '', 'disponibile' => true],
            ['gruppo' => 'Finitura', 'etichetta' => 'Olio naturale', 'sovrapprezzo' => '0', 'immagine' => '', 'disponibile' => true],
            ['gruppo' => 'Finitura', 'etichetta' => 'Laccato bianco', 'sovrapprezzo' => '90', 'immagine' => '', 'disponibile' => true],
        ], 'contenuto', ['sezione' => 'Opzioni', 'titolo_voce' => 'etichetta'] + ($vetrina ? ['condizione' => ['origine' => 'manuale']] : []) + [
            'aiuto' => 'Le opzioni con lo stesso gruppo diventano una scelta (Legno, Misura...). La prima disponibile di ogni gruppo è quella di partenza. Una foto cambia la foto principale quando si sceglie l\'opzione.',
            'campi' => [
                ec('gruppo', 'testo', 'Gruppo', 'Colore'),
                ec('etichetta', 'testo', 'Opzione', 'Nuova opzione'),
                ec('sovrapprezzo', 'testo', 'Sovrapprezzo (0, 50, -20)', '0'),
                ec('immagine', 'immagine', 'Foto dell\'opzione (facoltativa)', ''),
                ec('disponibile', 'interruttore', 'Disponibile', true),
            ]]),
        ec('indicativo', 'interruttore', 'Il prezzo è indicativo', false, 'contenuto', $man(['sezione' => 'Prezzo'])),
        ec('dati_google', 'interruttore', 'Dati per Google (prezzo da... a...)', true, 'contenuto', $man(['sezione' => 'Prezzo'])),
    ], wv_controlli_richiesta('Chiedi questa configurazione', 'Grazie, abbiamo ricevuto la tua configurazione. Ti scriviamo per i tempi e per confermare il prezzo.'), wv_stile());
}

wv_registra('configuratore', 'Configuratore', 'ingranaggi', wv_controlli_configuratore(), function (array $v, array $ctx): string {
    $id = wv_id($ctx);
    $vetrina = ($v['origine'] ?? 'manuale') === 'vetrina';
    if ($vetrina) return wv_configuratore_vetrina($v, $ctx);
    $gruppi = vv_config_gruppi($v['opzioni']);
    if (!$gruppi) return !empty($ctx['anteprima']) ? ewx_vuoto('Aggiungi le opzioni, con il loro gruppo') : '';
    $val = vv_testo($v['valuta'], 5) ?: '€';
    $base = vv_prezzo($v['base']);
    $base = $base['per'] ? 0.0 : $base['min'];
    $esito = wv_esito($ctx);
    $nome = vv_testo($v['prodotto'], 150) ?: 'Prodotto';
    $out = '<section class="wv wv-box wv-config" id="wv-' . $id . '" aria-labelledby="wv-t-' . $id . '">';
    if ($esito === 'ok') return $out . '<h2 class="wv-titolo" id="wv-t-' . $id . '">' . h($nome) . '</h2>' . wv_ok_html((string)$v['grazie'], '', '<p><a class="wv-link" href="' . h(wv_percorso($ctx)) . '#wv-' . $id . '">Prova un\'altra configurazione</a></p>') . '</section>';
    $cfg = ['prodotto' => $nome, 'base' => $base, 'valuta' => $val, 'indicativo' => !empty($v['indicativo']), 'tel' => !empty($v['tel_obbligatorio']), 'gruppi' => []];
    foreach ($gruppi as $g => $opz) $cfg['gruppi'][] = ['nome' => $g, 'opzioni' => array_map(fn($o) => ['etichetta' => $o['etichetta'], 'prezzo' => $o['prezzo'], 'disponibile' => $o['disponibile']], $opz)];
    $firmata = vv_firma('configurazione', $cfg);
    $img = (string)$v['immagine'];
    $foto = '<figure class="wv-cf-foto"' . ($img === '' ? ' data-vuota' : '') . '>' . ($img !== '' ? '<img src="' . h($img) . '" alt="' . h($nome) . '" data-wv-foto data-base="' . h($img) . '">' : '<img alt="" data-wv-foto data-base="" hidden><span class="wv-cf-segnaposto" aria-hidden="true">' . icona_svg('ingranaggi') . '</span>') . '</figure>';
    $scelte = '';
    $min = $base; $maxp = $base; $partenza = $base;
    foreach (array_values($cfg['gruppi']) as $gi => $g) {
        $opz = array_values($gruppi)[$gi];
        $prezzi = array_map(fn($o) => $o['prezzo'], array_filter($opz, fn($o) => $o['disponibile']));
        if ($prezzi) { $min += min($prezzi); $maxp += max($prezzi); }
        $primo = null;
        foreach ($opz as $j => $o) if ($o['disponibile']) { $primo = $j; break; }
        if ($primo !== null) $partenza += $opz[$primo]['prezzo'];
        $scelte .= '<fieldset class="wv-cf-gruppo"><legend class="wv-etichetta">' . h($g['nome']) . '</legend><div class="wv-scelte">';
        foreach ($opz as $j => $o) {
            $p = $o['prezzo'] != 0 ? '<small>' . ($o['prezzo'] > 0 ? '+' : '&minus;') . h(vv_euro(abs($o['prezzo']), $val)) . '</small>' : '';
            $scelte .= '<label class="wv-scelta' . ($o['disponibile'] ? '' : ' wv-esaurita') . '"><input type="radio" name="g[' . $gi . ']" value="' . $j . '" data-prezzo="' . h((string)$o['prezzo']) . '"' . ($o['immagine'] !== '' ? ' data-img="' . h($o['immagine']) . '"' : '')
                . ($j === $primo ? ' checked' : '') . ($o['disponibile'] ? '' : ' disabled') . ' required><span>' . h($o['etichetta']) . ' ' . $p . ($o['disponibile'] ? '' : ' <small>Non disponibile</small>') . '</span></label>';
        }
        $scelte .= '</div></fieldset>';
    }
    $desc = trim((string)$v['descrizione']);
    $out .= '<div class="wv-cf-griglia">' . $foto . '<div class="wv-cf-dati"><h2 class="wv-titolo" id="wv-t-' . $id . '">' . h($nome) . '</h2>'
        . ($desc !== '' ? '<p class="wv-intro">' . nl2br(h($desc), false) . '</p>' : '')
        . wv_errore_html($esito)
        . wv_form_apri('configurazione', $ctx, $firmata, 'wv-cf', ' data-wv-config data-wv-base="' . h((string)$base) . '" data-valuta="' . h($val) . '"')
        . $scelte
        . '<div class="wv-totale" aria-live="polite"><span class="wv-totale-et">' . (!empty($v['indicativo']) ? 'Prezzo indicativo' : 'Prezzo') . '</span><b class="wv-totale-num" data-wv-totale>' . h(vv_euro($partenza, $val)) . '</b>'
        . '<ul class="wv-riepilogo" data-wv-riepilogo hidden></ul><noscript><span class="wv-totale-nota">Con le opzioni di partenza. Il prezzo della tua scelta te lo confermiamo per email.</span></noscript></div>'
        . '<details class="wv-cf-chiedi"' . ($esito !== '' ? ' open' : '') . '><summary class="wv-btn btn btn-viola">' . h(trim((string)$v['pulsante']) ?: 'Chiedi questa configurazione') . '</summary>'
        . wv_contatto_html($v) . wv_verifica_html($v, $id) . '<button class="wv-btn btn btn-viola" type="submit">Manda la richiesta</button></details>'
        . '</form>' . wv_script_moduli() . '</div></div>';
    $iso = wv_valuta_iso($val);
    if (!empty($v['dati_google']) && $iso !== '' && empty($ctx['anteprima'])) {
        $ld = ['@type' => 'Product', 'name' => $nome, 'offers' => ['@type' => 'AggregateOffer', 'lowPrice' => wv_prezzo_ld($min), 'highPrice' => wv_prezzo_ld($maxp), 'priceCurrency' => $iso]];
        if ($desc !== '') $ld['description'] = mb_substr($desc, 0, 500);
        if ($img !== '') $ld['image'] = preg_match('~^https?://~', $img) ? $img : (string)preg_replace('~^(https?://[^/]+).*$~', '$1', cms_url_sito()) . $img;
        $out .= wv_jsonld($ld);
    }
    return $out . '</section>';
});

/** Il configuratore su un prodotto della Vetrina: le varianti come scelte e il modulo del carrello della Vetrina. */
function wv_configuratore_vetrina(array $v, array $ctx): string {
    $id = wv_id($ctx);
    if (!vv_vetrina()) return !empty($ctx['anteprima']) ? ewx_vuoto('L\'addon Vetrina è spento: accendilo da Impostazioni, Addon, oppure scrivi il prodotto qui') : '';
    $p = ctype_digit((string)($v['prodotto_vetrina'] ?? '')) ? vt_prodotto((int)$v['prodotto_vetrina']) : null;
    if (!$p) return !empty($ctx['anteprima']) ? ewx_vuoto('Scegli un prodotto pubblicato della Vetrina') : '';
    $foto = $p['foto'][0] ?? '';
    $disp = vt_disponibile($p);
    $out = '<section class="wv wv-box wv-config" id="wv-' . $id . '" aria-labelledby="wv-t-' . $id . '"><div class="wv-cf-griglia">'
        . '<figure class="wv-cf-foto">' . ($foto !== '' ? '<img src="' . h($foto) . '" alt="' . h($p['nome']) . '">' : '<span class="wv-cf-segnaposto" aria-hidden="true">' . icona_svg('carrello') . '</span>') . '</figure>'
        . '<div class="wv-cf-dati"><h2 class="wv-titolo" id="wv-t-' . $id . '">' . h($p['nome']) . '</h2>'
        . (trim((string)$v['descrizione']) !== '' ? '<p class="wv-intro">' . nl2br(h((string)$v['descrizione']), false) . '</p>' : ($p['breve'] !== '' ? '<p class="wv-intro">' . h($p['breve']) . '</p>' : ''))
        . '<form class="wv-form wv-cf" method="post" action="' . h(vt_base() . 'carrello/') . '" data-wv-config data-valuta="€"><input type="hidden" name="azione" value="aggiungi"><input type="hidden" name="prodotto" value="' . $p['id'] . '">';
    $prezzo = vt_prezzo($p);
    if ($p['varianti']) {
        $et = trim($p['opzione1'] . ($p['opzione2'] !== '' ? ' e ' . $p['opzione2'] : '')) ?: 'Variante';
        $out .= '<fieldset class="wv-cf-gruppo"><legend class="wv-etichetta">' . h($et) . '</legend><div class="wv-scelte">';
        $primo = true;
        foreach ($p['varianti'] as $x) {
            $ok = vt_disponibile($p, $x);
            $c = vt_prezzo($p, $x);
            $sel = $ok && $primo;
            if ($sel) { $primo = false; $prezzo = $c; }
            $out .= '<label class="wv-scelta' . ($ok ? '' : ' wv-esaurita') . '"><input type="radio" name="variante" value="' . $x['id'] . '" data-assoluto="' . h((string)($c / 100)) . '"' . ($sel ? ' checked' : '') . ($ok ? '' : ' disabled') . ' required><span>'
                . h(vt_variante_nome($x)) . ' <small>' . h(vt_euro($c)) . '</small>' . ($ok ? '' : ' <small>Non disponibile</small>') . '</span></label>';
        }
        $out .= '</div></fieldset>';
    } else $out .= '<input type="hidden" name="variante" value="0">';
    $out .= '<div class="wv-totale" aria-live="polite"><span class="wv-totale-et">Prezzo</span><b class="wv-totale-num" data-wv-totale>' . h(vt_euro($prezzo)) . '</b><span class="wv-totale-nota">IVA inclusa</span></div>'
        . '<label class="wv-campo wv-qta"><span class="wv-etichetta">Quantità</span><input type="number" name="qta" value="1" min="1" max="' . VT_QTA_MAX . '" inputmode="numeric" required></label>'
        . '<button class="wv-btn btn btn-viola" type="submit"' . ($disp ? '' : ' disabled') . '>' . ($disp ? 'Aggiungi al carrello' : 'Esaurito') . '</button>'
        . '<p class="wv-nota"><a href="' . h(vt_base() . $p['slug'] . '/') . '">Vedi la scheda del prodotto</a></p></form></div></div></section>';
    return $out;
}

// ------------------------------------------------------------
// Calcolatore
// ------------------------------------------------------------

/** Gli esempi pronti del calcolatore: campi, formula, unità, frase, decimali. */
function wv_calcolatore_esempi(): array {
    $c = fn($nome, $et, $tipo, $min, $max, $passo, $pred, $unita = '', $opz = '') => ['nome' => $nome, 'etichetta' => $et, 'tipo' => $tipo, 'minimo' => $min, 'massimo' => $max, 'passo' => $passo, 'predefinito' => $pred, 'unita' => $unita, 'opzioni' => $opz];
    return [
        'rata' => ['campi' => [$c('importo', 'Quanto chiedi', 'numero', 1000, 500000, 500, 20000, '€'), $c('anni', 'In quanti anni', 'cursore', 1, 30, 1, 10, 'anni'), $c('tasso', 'Tasso annuo', 'numero', 0, 20, 0.1, 4, '%')],
            'formula' => 'se(tasso == 0; importo / (anni * 12); importo * tasso / 1200 / (1 - (1 + tasso / 1200) ^ (-anni * 12)))', 'unita' => '€', 'frase' => 'La rata è di circa {risultato} al mese.', 'decimali' => 2],
        'metri' => ['campi' => [$c('lunghezza', 'Lunghezza della stanza', 'numero', 0.5, 100, 0.1, 5, 'm'), $c('larghezza', 'Larghezza della stanza', 'numero', 0.5, 100, 0.1, 4, 'm'), $c('scarto', 'Scarto per i tagli', 'cursore', 0, 20, 1, 10, '%')],
            'formula' => 'arrotonda(lunghezza * larghezza * (1 + scarto%); 1)', 'unita' => 'm²', 'frase' => 'Ti servono circa {risultato} di pavimento.', 'decimali' => 1],
        'risparmio' => ['campi' => [$c('bolletta', 'Quanto spendi al mese', 'numero', 0, 5000, 5, 120, '€'), $c('risparmio', 'Quanto risparmi', 'cursore', 5, 60, 5, 30, '%'), $c('anni', 'In quanto tempo', 'scelta', 1, 10, 1, 5, '', "1 anno | 1\n5 anni | 5\n10 anni | 10")],
            'formula' => 'bolletta * 12 * anni * risparmio%', 'unita' => '€', 'frase' => 'In {anni} anni risparmi circa {risultato}.', 'decimali' => 0],
        'dosi' => ['campi' => [$c('persone', 'Quante persone', 'cursore', 1, 40, 1, 6, 'persone'), $c('grammi', 'Grammi a persona', 'numero', 10, 500, 10, 90, 'g')],
            'formula' => 'persone * grammi / 1000', 'unita' => 'kg', 'frase' => 'Per {persone} persone ti servono {risultato} di pasta.', 'decimali' => 2],
    ];
}

function wv_controlli_calcolatore(): array {
    return array_merge([
        ec('titolo', 'testo', 'Titolo', 'Calcola la *rata*', 'contenuto', ['sezione' => 'Calcolatore']),
        ec('intro', 'testolungo', 'Testo sopra', 'Muovi i valori: il risultato cambia subito.', 'contenuto', ['sezione' => 'Calcolatore']),
        ec('esempio', 'scelta', 'Calcolo', 'rata', 'contenuto', ['sezione' => 'Calcolatore', 'opzioni' => ['rata' => 'Esempio: rata di un prestito', 'metri' => 'Esempio: metri quadri di pavimento', 'risparmio' => 'Esempio: risparmio sulla bolletta', 'dosi' => 'Esempio: dosi per persone', 'libero' => 'Lo scrivo io (campi e formula)']]),
        ec('campi', 'ripetitore', 'Campi', [
            ['nome' => 'prezzo', 'etichetta' => 'Prezzo', 'tipo' => 'numero', 'minimo' => 0, 'massimo' => 10000, 'passo' => 1, 'predefinito' => 100, 'unita' => '€', 'opzioni' => ''],
            ['nome' => 'quantita', 'etichetta' => 'Quantità', 'tipo' => 'cursore', 'minimo' => 1, 'massimo' => 50, 'passo' => 1, 'predefinito' => 3, 'unita' => '', 'opzioni' => ''],
        ], 'contenuto', ['sezione' => 'Campi e formula', 'max_voci' => 8, 'titolo_voce' => 'etichetta', 'condizione' => ['esempio' => 'libero'], 'campi' => [
            ec('nome', 'testo', 'Nome per la formula (minuscole, senza spazi)', 'valore'),
            ec('etichetta', 'testo', 'Etichetta', 'Valore'),
            ec('tipo', 'scelta', 'Tipo', 'numero', 'contenuto', ['opzioni' => ['numero' => 'Numero', 'cursore' => 'Cursore', 'scelta' => 'Scelta da un elenco']]),
            ec('minimo', 'numero', 'Minimo', 0, 'contenuto', ['min' => -1000000000, 'max' => 1000000000]),
            ec('massimo', 'numero', 'Massimo', 100, 'contenuto', ['min' => -1000000000, 'max' => 1000000000]),
            ec('passo', 'numero', 'Passo', 1, 'contenuto', ['min' => 0, 'max' => 1000000]),
            ec('predefinito', 'numero', 'Valore di partenza', 0, 'contenuto', ['min' => -1000000000, 'max' => 1000000000]),
            ec('unita', 'testo', 'Unità (€, m, kg...)', ''),
            ec('opzioni', 'testolungo', 'Per la scelta: una voce per riga, Testo | valore', ''),
        ]]),
        ec('formula', 'testo', 'Formula', 'prezzo * quantita', 'contenuto', ['sezione' => 'Campi e formula', 'condizione' => ['esempio' => 'libero'],
            'aiuto' => 'Con i nomi dei campi: + - * / ^ ( ), 20% (vale 0,2), confronti (< > <= >= == !=) e le funzioni se(condizione; sì; no), min, max, arrotonda(x; decimali), arrotonda_su, arrotonda_giu, abs, radice. Esempio: se(quantita >= 10; prezzo * quantita * 90%; prezzo * quantita)']),
        ec('unita', 'testo', 'Unità del risultato', '€', 'contenuto', ['sezione' => 'Campi e formula', 'condizione' => ['esempio' => 'libero']]),
        ec('decimali', 'numero', 'Decimali del risultato', 2, 'contenuto', ['sezione' => 'Campi e formula', 'min' => 0, 'max' => 6, 'condizione' => ['esempio' => 'libero']]),
        ec('frase', 'testo', 'Frase del risultato', 'Il totale è di {risultato}.', 'contenuto', ['sezione' => 'Campi e formula', 'condizione' => ['esempio' => 'libero'], 'aiuto' => '{risultato} è il risultato; {nome di un campo} il suo valore.']),
        ec('nota', 'testo', 'Riga sotto il risultato', 'È una stima: per un conto preciso scrivici.', 'contenuto', ['sezione' => 'Risultato']),
        ec('pulsante', 'testo', 'Pulsante sotto il risultato (facoltativo)', '', 'contenuto', ['sezione' => 'Risultato']),
        ec('pulsante_link', 'testo', 'Link del pulsante', '', 'contenuto', ['sezione' => 'Risultato']),
        ewx_tip('risultato_tipografia', 'Tipografia del risultato', ' .wv-calc-numero', 'Risultato'),
        ewx_col('risultato_colore', 'Colore del risultato', '--wv-acc', 'Risultato'),
    ], wv_stile());
}

/** I campi del calcolatore, ripuliti: nome, etichetta, tipo, minimo, massimo, passo, predefinito, unità, opzioni. */
function wv_calcolatore_campi(array $campi): array {
    $out = []; $nomi = [];
    foreach (array_slice($campi, 0, 8) as $c) {
        if (!is_array($c)) continue;
        $nome = strtolower((string)preg_replace('/[^A-Za-z0-9_]/', '', (string)($c['nome'] ?? '')));
        if ($nome === '' || !preg_match('/^[a-z_][a-z0-9_]{0,39}$/', $nome) || isset($nomi[$nome]) || isset(VV_FORMULA_FUNZIONI[$nome])) continue;
        $nomi[$nome] = true;
        $tipo = in_array($c['tipo'] ?? '', ['numero', 'cursore', 'scelta'], true) ? $c['tipo'] : 'numero';
        $min = (float)($c['minimo'] ?? 0); $max = (float)($c['massimo'] ?? 100);
        if ($max < $min) [$min, $max] = [$max, $min];
        $opz = [];
        if ($tipo === 'scelta') {
            foreach (vv_opzioni($c['opzioni'] ?? '') as $o) { $x = str_replace(',', '.', $o['prezzo']); if (is_numeric($x)) $opz[] = ['etichetta' => $o['etichetta'], 'valore' => (float)$x]; }
            if (!$opz) $tipo = 'numero';
        }
        $pred = max($min, min($max, (float)($c['predefinito'] ?? $min)));
        if ($tipo === 'scelta') { $pred = $opz[0]['valore']; foreach ($opz as $o) if ($o['valore'] == (float)($c['predefinito'] ?? 'x')) $pred = $o['valore']; }
        $out[] = ['nome' => $nome, 'etichetta' => vv_testo($c['etichetta'] ?? $nome, 120) ?: $nome, 'tipo' => $tipo, 'minimo' => $min, 'massimo' => $max,
            'passo' => (float)($c['passo'] ?? 1) > 0 ? (float)$c['passo'] : 'any', 'predefinito' => $pred, 'unita' => vv_testo($c['unita'] ?? '', 20), 'opzioni' => $opz];
    }
    return $out;
}

/** Un numero da un campo (con la virgola o il punto), dentro i limiti del campo. */
function wv_calcolatore_valore(array $c, mixed $x): float {
    $s = is_scalar($x) ? str_replace(',', '.', trim((string)$x)) : '';
    if (!is_numeric($s)) return (float)$c['predefinito'];
    $n = (float)$s;
    if ($c['tipo'] === 'scelta') { foreach ($c['opzioni'] as $o) if (abs($o['valore'] - $n) < 1e-9) return $o['valore']; return (float)$c['predefinito']; }
    return max($c['minimo'], min($c['massimo'], $n));
}

/** La frase del risultato: {risultato} e {nome di un campo}. Testo semplice, da passare a h(). */
function wv_calcolatore_frase(string $frase, ?float $r, int $dec, string $unita, array $campi, array $val): string {
    $s = $r === null ? '-' : vv_numero_it($r, $dec) . ($unita !== '' ? ' ' . $unita : '');
    $out = str_replace('{risultato}', $s, $frase);
    foreach ($campi as $c) {
        $x = $val[$c['nome']];
        $et = vv_numero_it($x, floor($x) == $x ? 0 : 2);
        if ($c['tipo'] === 'scelta') foreach ($c['opzioni'] as $o) if ($o['valore'] == $x) $et = vv_numero_it($x, floor($x) == $x ? 0 : 2);
        $out = str_replace('{' . $c['nome'] . '}', $et, $out);
    }
    return $out;
}

wv_registra('calcolatore', 'Calcolatore', 'calcolatrice', wv_controlli_calcolatore(), function (array $v, array $ctx): string {
    $id = wv_id($ctx);
    $es = wv_calcolatore_esempi()[$v['esempio'] ?? 'rata'] ?? null;
    $campi = wv_calcolatore_campi($es ? $es['campi'] : (array)$v['campi']);
    $formula = $es ? $es['formula'] : vv_testo($v['formula'], VV_FORMULA_MAX);
    $unita = $es ? $es['unita'] : vv_testo($v['unita'], 20);
    $frase = $es ? $es['frase'] : (vv_testo($v['frase'], 300) ?: '{risultato}');
    $dec = $es ? (int)$es['decimali'] : max(0, min(6, (int)$v['decimali']));
    if (!$campi) return !empty($ctx['anteprima']) ? ewx_vuoto('Aggiungi almeno un campo con il suo nome') : '';
    $an = vv_formula_analizza($formula, array_column($campi, 'nome'));
    if (isset($an['errore'])) return !empty($ctx['anteprima']) ? ewx_vuoto('La formula non va: ' . $an['errore']) : '';
    // Senza JavaScript il modulo torna a questa pagina con i valori nell'indirizzo: il risultato lo calcola il server.
    $daGet = empty($ctx['anteprima']) && ($_GET['w'] ?? '') === $id;
    $val = [];
    foreach ($campi as $c) $val[$c['nome']] = $daGet ? wv_calcolatore_valore($c, $_GET['c_' . $c['nome']] ?? null) : (float)$c['predefinito'];
    $r = vv_formula_valuta($an['ok'], $val);
    $out = '<section class="wv wv-box wv-calc" id="wv-' . $id . '" aria-labelledby="wv-t-' . $id . '">' . wv_testa($v, $id)
        . '<form class="wv-form wv-calc-form" method="get" action="' . h(wv_percorso($ctx)) . '#wv-' . $id . '" data-wv-calc="' . h((string)json_encode(['formula' => $formula, 'decimali' => $dec, 'unita' => $unita, 'frase' => $frase, 'campi' => array_map(fn($c) => ['nome' => $c['nome'], 'tipo' => $c['tipo'], 'opzioni' => $c['opzioni']], $campi)], JSON_UNESCAPED_UNICODE)) . '">'
        . '<input type="hidden" name="w" value="' . $id . '"><div class="wv-campi wv-calc-campi">';
    foreach ($campi as $c) {
        $nm = 'c_' . $c['nome']; $fid = 'wv-' . $id . '-' . $c['nome'];
        $x = $val[$c['nome']];
        $vs = rtrim(rtrim(number_format($x, 6, '.', ''), '0'), '.');
        $out .= '<div class="wv-campo"><label class="wv-etichetta" for="' . $fid . '">' . h($c['etichetta']) . '</label>';
        if ($c['tipo'] === 'scelta') {
            $out .= '<select id="' . $fid . '" name="' . $nm . '" data-nome="' . $c['nome'] . '">';
            foreach ($c['opzioni'] as $o) $out .= '<option value="' . h(rtrim(rtrim(number_format($o['valore'], 6, '.', ''), '0'), '.')) . '"' . ($o['valore'] == $x ? ' selected' : '') . '>' . h($o['etichetta']) . '</option>';
            $out .= '</select>';
        } elseif ($c['tipo'] === 'cursore') {
            $out .= '<div class="wv-cursore"><input type="range" id="' . $fid . '" name="' . $nm . '" data-nome="' . $c['nome'] . '" min="' . h((string)$c['minimo']) . '" max="' . h((string)$c['massimo']) . '" step="' . h((string)$c['passo']) . '" value="' . h($vs) . '">'
                . '<output for="' . $fid . '" class="wv-cursore-val" data-unita="' . h($c['unita']) . '">' . h(vv_numero_it($x, floor($x) == $x ? 0 : 2) . ($c['unita'] !== '' ? ' ' . $c['unita'] : '')) . '</output></div>';
        } else {
            $out .= '<span class="wv-numero"><input type="number" id="' . $fid . '" name="' . $nm . '" data-nome="' . $c['nome'] . '" min="' . h((string)$c['minimo']) . '" max="' . h((string)$c['massimo']) . '" step="' . h((string)$c['passo']) . '" value="' . h($vs) . '" inputmode="decimal">'
                . ($c['unita'] !== '' ? '<span>' . h($c['unita']) . '</span>' : '') . '</span>';
        }
        $out .= '</div>';
    }
    $url = editor_link_sicuro((string)$v['pulsante_link']);
    $out .= '</div><noscript><button class="wv-btn btn btn-viola" type="submit">Calcola</button></noscript>'
        . '<div class="wv-calc-risultato" aria-live="polite"><p class="wv-calc-frase" data-wv-frase>' . h(wv_calcolatore_frase($frase, $r, $dec, $unita, $campi, $val)) . '</p>'
        . '<p class="wv-calc-numero" data-wv-risultato>' . h($r === null ? '-' : vv_numero_it($r, $dec) . ($unita !== '' ? ' ' . $unita : '')) . '</p>'
        . (trim((string)$v['nota']) !== '' ? '<p class="wv-nota">' . h((string)$v['nota']) . '</p>' : '')
        . (trim((string)$v['pulsante']) !== '' && $url !== '' ? '<p><a class="wv-btn btn btn-viola" href="' . h($url) . '">' . h((string)$v['pulsante']) . '</a></p>' : '')
        . '</div></form></section>';
    return $out;
});

require_once __DIR__ . '/editor-widget-vendere-b.php';
require_once __DIR__ . '/editor-widget-vendere-c.php';
