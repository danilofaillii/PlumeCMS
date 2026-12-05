<?php
/**
 * 3.0.0, gruppo "locali", seconda parte: Calendario disponibilità, Piantina della sala, Lista d'attesa, Posti rimasti,
 * Biglietto da visita digitale. Le funzioni comuni (wl_registra, wl_form_apri...) stanno in editor-widget-locali.php,
 * che include questo file in fondo. Niente variabili in cima: il file si carica dentro una funzione.
 */

// =====================================================================================================================
// 6. Calendario disponibilità
// =====================================================================================================================

function wl_ctl_disponibilita(): array {
    $servizi = ['' => 'Scegli un servizio'];
    try {
        if (wl_prenotazioni_acceso()) foreach (pren_servizi(false) as $s) $servizi[(string)$s['id']] = mb_substr((string)$s['nome'], 0, 60);
        else $servizi['0'] = '(serve l\'addon Prenotazioni)';
    } catch (Throwable $x) { error_log('locali, servizi: ' . $x->getMessage()); }
    return [
        ec('titolo', 'testo', 'Titolo', 'Quando è libero', 'contenuto', ['sezione' => 'Calendario']),
        ec('fonte', 'scelta', 'Giorni liberi da', 'pannello', 'contenuto', ['opzioni' => ['pannello' => 'I giorni segnati nel pannello (Locali e prenotazioni, Disponibilità)', 'prenotazioni' => 'Addon Prenotazioni (un servizio)'], 'sezione' => 'Calendario']),
        ec('calendario', 'testo', 'Nome del calendario', 'principale', 'contenuto', ['sezione' => 'Calendario', 'condizione' => ['fonte' => 'pannello'],
            'aiuto' => 'Lo stesso nome che scegli nel pannello quando segni i giorni (per esempio casa-al-mare). Un nome per ogni casa, camera o sala.']),
        ec('predefinito', 'scelta', 'I giorni non segnati sono', 'libero', 'contenuto', ['opzioni' => ['libero' => 'Liberi', 'richiesta' => 'Su richiesta'], 'sezione' => 'Calendario', 'condizione' => ['fonte' => 'pannello']]),
        ec('servizio', 'scelta', 'Servizio', '', 'contenuto', ['opzioni' => $servizi, 'accetta' => '/^\d{1,9}$/', 'sezione' => 'Calendario', 'condizione' => ['fonte' => 'prenotazioni'],
            'aiuto' => 'Un giorno con almeno un orario libero nell\'addon Prenotazioni è libero, uno senza è occupato.']),
        ec('mesi', 'scelta', 'Mesi da mostrare insieme', '2', 'contenuto', ['opzioni' => ['1' => 'Uno', '2' => 'Due', '3' => 'Tre'], 'sezione' => 'Calendario']),
        ec('prezzo', 'testo', 'Prezzo di partenza', 'da 90 euro a notte', 'contenuto', ['sezione' => 'Calendario', 'aiuto' => 'Esce sopra il calendario. Il prezzo di un giorno preciso si scrive nel pannello e compare dentro la casella del giorno.']),
        ec('richiesta', 'interruttore', 'Modulo "Chiedi queste date"', true, 'contenuto', ['sezione' => 'Richiesta']),
        ec('modo', 'scelta', 'Cosa si chiede', 'notti', 'contenuto', ['opzioni' => ['notti' => 'Notti (arrivo e partenza)', 'giorni' => 'Giorni (dal, al)'], 'sezione' => 'Richiesta', 'condizione' => ['richiesta' => true]]),
        ec('max_persone', 'numero', 'Persone al massimo', 6, 'contenuto', ['min' => 1, 'max' => 200, 'sezione' => 'Richiesta', 'condizione' => ['richiesta' => true]]),
        wl_ctl_email_a('Richiesta'),
        ec('tel_obbligatorio', 'interruttore', 'Telefono obbligatorio', false, 'contenuto', ['sezione' => 'Richiesta', 'condizione' => ['richiesta' => true]]),
        ec('pulsante', 'testo', 'Testo del pulsante', 'Chiedi queste date', 'contenuto', ['sezione' => 'Richiesta', 'condizione' => ['richiesta' => true]]),
        ec('consenso', 'testo', 'Testo della spunta privacy (vuoto: quello standard)', '', 'contenuto', ['sezione' => 'Richiesta', 'condizione' => ['richiesta' => true]]),
        ec('grazie', 'testolungo', 'Messaggio dopo l\'invio', 'Grazie, abbiamo ricevuto la richiesta. Le date non sono ancora tue: ti scriviamo noi per confermarle.', 'contenuto', ['sezione' => 'Richiesta', 'condizione' => ['richiesta' => true]]),
        ewx_livello('h2', 'Livello del titolo'),
        ...ewx_testo_stile('titolo', 'Titolo', ' .wl-disp-titolo', '--wl-tc'),
        ewx_col('libero', 'Colore dei giorni liberi', '--wl-si', 'Giorni'),
        ewx_col('occupato', 'Colore dei giorni occupati', '--wl-no', 'Giorni'),
        ewx_col('su_richiesta', 'Colore dei giorni su richiesta', '--wl-forse', 'Giorni'),
        ...ewx_riquadro_stile(' .wl-disp', 'Riquadro'),
    ];
}

wl_registra('calendario_disponibilita', 'Calendario disponibilità', 'calendario-giorno', wl_ctl_disponibilita(), function (array $v, array $ctx): string {
    $id = wl_wid($ctx);
    $pren = $v['fonte'] === 'prenotazioni';
    if ($pren && !wl_prenotazioni_acceso()) return wl_solo_editor($ctx, 'Serve l\'addon Prenotazioni (Impostazioni, Addon), oppure scegli "I giorni segnati nel pannello".');
    if ($pren && !ctype_digit((string)$v['servizio'])) return wl_solo_editor($ctx, 'Scegli il servizio dell\'addon Prenotazioni.');
    $cfg = ['fonte' => $pren ? 'prenotazioni' : 'pannello', 'calendario' => wl_nome_calendario($v['calendario']), 'predefinito' => $v['predefinito'] === 'richiesta' ? 'richiesta' : 'libero', 'servizio' => (int)$v['servizio']];
    $qui = empty($ctx['anteprima']) && ($_GET['w'] ?? '') === $id;
    $mese = $qui && is_string($_GET['mese'] ?? null) ? wl_mese($_GET['mese']) : wl_mese(date('Y-m'));
    if ($mese->format('Y-m') < date('Y-m')) $mese = wl_mese(date('Y-m'));
    $quanti = max(1, min(3, (int)$v['mesi']));
    $url = fn(string $m) => h(wl_percorso($ctx) . '?' . http_build_query(['w' => $id, 'mese' => $m]) . '#wl-' . $id);
    $tag = ewx_tag($v, 'h2');
    $out = '<div class="wl-disp" id="wl-' . $id . '" data-pp-no data-wl-disp>' . (trim((string)$v['titolo']) !== '' ? '<' . $tag . ' class="wl-disp-titolo">' . h(trim((string)$v['titolo'])) . '</' . $tag . '>' : '')
        . (trim((string)$v['prezzo']) !== '' ? '<p class="wl-disp-prezzo">' . h(trim((string)$v['prezzo'])) . '</p>' : '')
        . '<ul class="wl-legenda"><li><i class="wl-libero"></i>Libero</li><li><i class="wl-richiesta"></i>Su richiesta</li><li><i class="wl-occupato"></i>Occupato</li></ul>';
    $prima = $mese->modify('-1 month');
    $out .= '<nav class="wl-ce-mesi" aria-label="Mesi">' . ($mese->format('Y-m') > date('Y-m') ? '<a class="wl-ce-freccia" href="' . $url($prima->format('Y-m')) . '" rel="nofollow">' . icona_svg('freccia-sinistra') . '<span>Mesi prima</span></a>' : '<span></span>')
        . '<a class="wl-ce-freccia" href="' . $url($mese->modify('+' . $quanti . ' month')->format('Y-m')) . '" rel="nofollow"><span>Mesi dopo</span>' . icona_svg('freccia-destra') . '</a></nav><div class="wl-disp-mesi" style="--mesi:' . $quanti . '">';
    for ($i = 0; $i < $quanti; $i++) {
        $m = $mese->modify('+' . $i . ' month');
        $giorni = wl_mese_disponibilita($cfg, $m);
        $nome = ucfirst(WL_MESI[(int)$m->format('n') - 1]) . ' ' . $m->format('Y');
        $out .= '<table class="wl-ce-griglia wl-disp-griglia"><caption>' . h($nome) . '</caption><thead><tr>';
        foreach (WL_GIORNI as $n) $out .= '<th scope="col"><abbr title="' . h($n) . '">' . h(mb_substr($n, 0, 3)) . '</abbr></th>';
        $out .= '</tr></thead><tbody><tr>' . str_repeat('<td></td>', (int)$m->format('N') - 1);
        $col = (int)$m->format('N') - 1;
        foreach ($giorni as $k => [$stato, $prezzo, $nota]) {
            $parola = ['libero' => 'libero', 'occupato' => 'occupato', 'richiesta' => 'su richiesta', 'passato' => 'passato'][$stato] ?? 'libero';
            $out .= '<td class="wl-' . h($stato) . '"' . ($stato !== 'passato' && $stato !== 'occupato' ? ' data-wl-data="' . $k . '"' : '') . '><span class="wl-disp-n">' . (int)substr($k, 8) . '</span><span class="wl-nascosto">, ' . $parola . '</span>'
                . ($prezzo !== '' && $stato !== 'occupato' && $stato !== 'passato' ? '<span class="wl-disp-euro">' . h($prezzo) . '</span>' : '') . ($nota !== '' && $stato !== 'passato' ? '<span class="wl-nascosto">, ' . h($nota) . '</span>' : '') . '</td>';
            if (++$col % 7 === 0 && $k !== array_key_last($giorni)) $out .= '</tr><tr>';
        }
        $out .= str_repeat('<td></td>', (7 - $col % 7) % 7) . '</tr></tbody></table>';
    }
    $out .= '</div>';
    if ($v['richiesta']) {
        $esito = wl_esito_qui($ctx);
        $out .= '<div class="wl-disp-chiedi" id="wl-chiedi-' . $id . '">' . wl_esito_html($esito, (string)$v['grazie']);
        if ($esito !== 'ok') {
            $notti = $v['modo'] !== 'giorni';
            $max = max(1, min(200, (int)$v['max_persone']));
            $oggi = date('Y-m-d'); $fino = date('Y-m-d', strtotime('+2 years'));
            $out .= wl_form_apri('date', $cfg + ['a' => wl_indirizzi((string)$v['email_a']), 'notti' => $notti, 'max' => $max, 'tel' => (bool)$v['tel_obbligatorio'], 'titolo' => trim((string)$v['titolo'])], $ctx)
                . '<p class="wl-disp-aiuto">' . ($notti ? 'Tocca il giorno di arrivo e poi quello di partenza, oppure scrivi le date.' : 'Tocca il primo e l\'ultimo giorno, oppure scrivi le date.') . '</p><div class="modulo-campi">'
                . wl_campo($notti ? 'Arrivo' : 'Dal', '<input type="date" name="dal" min="' . $oggi . '" max="' . $fino . '" required data-wl-dal>')
                . wl_campo($notti ? 'Partenza' : 'Al', '<input type="date" name="al" min="' . $oggi . '" max="' . $fino . '" required data-wl-al>')
                . wl_campo('Persone', '<input type="number" name="persone" min="1" max="' . $max . '" value="2" inputmode="numeric" required>')
                . wl_campi_persona(true, (bool)$v['tel_obbligatorio'])
                . wl_campo('Note <small>(facoltativo)</small>', '<textarea name="note" rows="3" maxlength="2000"></textarea>', true) . '</div>'
                . wl_form_chiudi((string)$v['consenso'], (string)$v['pulsante'] ?: 'Chiedi queste date', 'È una richiesta: le date sono tue quando ti confermiamo.');
        }
        $out .= '</div>';
    }
    return $out . '</div>';
});

// =====================================================================================================================
// 7. Piantina della sala
// =====================================================================================================================

function wl_ctl_piantina(): array {
    $p = ['' => 'Scegli una piantina'];
    try { foreach (wl_piantine() as $x) $p[(string)$x['id']] = mb_substr($x['nome'], 0, 60) . ' (' . count($x['tavoli']) . ' tavoli)'; } catch (Throwable $e) { error_log('locali, piantine: ' . $e->getMessage()); }
    return [
        ec('titolo', 'testo', 'Titolo', 'Scegli il tuo tavolo', 'contenuto', ['sezione' => 'Sala']),
        ec('piantina', 'scelta', 'Piantina', '', 'contenuto', ['opzioni' => $p, 'accetta' => '/^\d{1,9}$/', 'sezione' => 'Sala',
            'aiuto' => 'La piantina si disegna nel pannello: Locali e prenotazioni, Piantine (solo un amministratore).']),
        ec('fasce', 'testolungo', 'Turni (uno per riga)', "Pranzo\nCena", 'contenuto', ['sezione' => 'Sala', 'aiuto' => 'Per esempio Pranzo, Cena, oppure Primo turno 19:30 e Secondo turno 21:30. Al massimo 8.']),
        ec('giorni_avanti', 'numero', 'Quanti giorni avanti si può chiedere', 60, 'contenuto', ['min' => 1, 'max' => 365, 'sezione' => 'Sala']),
        ec('max_persone', 'numero', 'Persone al massimo per richiesta', 12, 'contenuto', ['min' => 1, 'max' => 60, 'sezione' => 'Richiesta']),
        wl_ctl_email_a('Richiesta'),
        ec('tel_obbligatorio', 'interruttore', 'Telefono obbligatorio', true, 'contenuto', ['sezione' => 'Richiesta']),
        ec('pulsante', 'testo', 'Testo del pulsante', 'Chiedi questo tavolo', 'contenuto', ['sezione' => 'Richiesta']),
        ec('consenso', 'testo', 'Testo della spunta privacy (vuoto: quello standard)', '', 'contenuto', ['sezione' => 'Richiesta']),
        ec('grazie', 'testolungo', 'Messaggio dopo l\'invio', 'Grazie, abbiamo ricevuto la richiesta. Il tavolo è tuo quando ti confermiamo.', 'contenuto', ['sezione' => 'Richiesta']),
        ewx_livello('h2', 'Livello del titolo'),
        ...ewx_testo_stile('titolo', 'Titolo', ' .wl-sala-titolo', '--wl-tc'),
        ewx_col('tavolo_libero', 'Tavoli liberi', '--wl-si', 'Tavoli'),
        ewx_col('tavolo_occupato', 'Tavoli occupati', '--wl-no', 'Tavoli'),
        ewx_col('tavolo_scelto', 'Tavolo scelto', '--wl-ac', 'Tavoli'),
        ewx_col('pavimento', 'Pavimento della sala', '--wl-pav', 'Tavoli'),
        ...ewx_riquadro_stile(' .wl-sala', 'Riquadro'),
    ];
}

wl_registra('piantina_sala', 'Piantina della sala', 'griglia', wl_ctl_piantina(), function (array $v, array $ctx): string {
    $id = wl_wid($ctx);
    $p = wl_piantina((string)$v['piantina']);
    if (!$p || !$p['tavoli']) return wl_solo_editor($ctx, 'Disegna una piantina nel pannello (Locali e prenotazioni, Piantine) e sceglila qui.');
    $fasce = wl_fasce((string)$v['fasce']);
    $avanti = max(1, min(365, (int)$v['giorni_avanti']));
    $qui = empty($ctx['anteprima']) && ($_GET['w'] ?? '') === $id;
    $oggi = date('Y-m-d'); $fino = date('Y-m-d', strtotime('+' . $avanti . ' days'));
    $data = $qui && ($d = wl_data($_GET['sala_data'] ?? null)) && $d->format('Y-m-d') >= $oggi && $d->format('Y-m-d') <= $fino ? $d->format('Y-m-d') : '';
    $fascia = $qui && is_string($_GET['sala_fascia'] ?? null) && in_array($_GET['sala_fascia'], $fasce, true) ? $_GET['sala_fascia'] : '';
    $esito = wl_esito_qui($ctx);
    if ($esito !== '' && is_string($_GET['sala_data'] ?? null) && $data === '') $data = ''; // una data non valida non si mostra
    $scelta = $data !== '' && $fascia !== '';
    $occ = $scelta ? wl_tavoli_occupati((int)$p['id'], $data, $fascia) : [];
    $tag = ewx_tag($v, 'h2');
    $out = '<div class="wl-sala" id="wl-' . $id . '" data-pp-no>' . (trim((string)$v['titolo']) !== '' ? '<' . $tag . ' class="wl-sala-titolo">' . h(trim((string)$v['titolo'])) . '</' . $tag . '>' : '')
        . wl_esito_html($esito, (string)$v['grazie']);
    // Passo 1: giorno e turno (modulo GET: la pagina si ricarica con i tavoli liberi di quel turno).
    $o = '';
    foreach ($fasce as $f) $o .= '<option' . ($f === $fascia ? ' selected' : '') . '>' . h($f) . '</option>';
    $out .= '<form class="wl-sala-quando" method="get" action="#wl-' . $id . '"><input type="hidden" name="w" value="' . $id . '">'
        . '<label><span>Giorno</span><input type="date" name="sala_data" value="' . h($data) . '" min="' . $oggi . '" max="' . $fino . '" required></label>'
        . '<label><span>Turno</span><select name="sala_fascia" required>' . (count($fasce) > 1 && $fascia === '' ? '<option value="">Scegli</option>' : '') . $o . '</select></label>'
        . '<button class="btn btn-filo" type="submit">Vedi i tavoli liberi</button></form>';
    // La piantina: i tavoli sono caselle a scelta (radio) messe sulla griglia; da tastiera si scorrono con le frecce, e al telefono
    // o senza CSS diventano un elenco. I tavoli già chiesti o confermati per quel turno sono disattivati.
    $liberi = 0;
    $tavoli = '';
    foreach ($p['tavoli'] as $t) {
        $stato = $occ[$t['id']] ?? '';
        $libero = $scelta && $stato === '';
        if ($libero) $liberi++;
        $desc = 'Tavolo ' . $t['numero'] . ', ' . $t['posti'] . ($t['posti'] === 1 ? ' posto' : ' posti') . ($t['zona'] !== '' ? ', ' . $t['zona'] : '');
        $tavoli .= '<label class="wl-tavolo wl-tavolo-' . h($t['forma']) . ($scelta ? ($libero ? ' wl-t-libero' : ' wl-t-occupato') : '') . '" style="grid-column:' . ($t['x'] + 1) . '/span ' . $t['l'] . ';grid-row:' . ($t['y'] + 1) . '/span ' . $t['a'] . '">'
            . '<input type="radio" name="tavolo" value="' . h($t['id']) . '" required' . ($libero ? '' : ' disabled') . '>'
            . '<span class="wl-tavolo-n" aria-hidden="true">' . h($t['numero']) . '</span><span class="wl-tavolo-p" aria-hidden="true">' . $t['posti'] . '</span>'
            . '<span class="wl-nascosto">' . h($desc) . ($scelta ? ($libero ? ', libero' : ', occupato') : '') . '</span></label>';
    }
    $sala = '<fieldset class="wl-sala-pianta"><legend>' . ($scelta ? h('Tavoli per ' . wl_data_estesa($data, false) . ', ' . $fascia) . ': ' . $liberi . ($liberi === 1 ? ' libero' : ' liberi') : 'La sala') . '</legend>'
        . '<div class="wl-sala-griglia" style="--col:' . $p['larghezza'] . ';--righe:' . $p['altezza'] . '">' . $tavoli . '</div></fieldset>'
        . '<ul class="wl-legenda"><li><i class="wl-libero"></i>Libero</li><li><i class="wl-occupato"></i>Occupato</li><li><i class="wl-scelto"></i>Il tuo</li></ul>' . ($p['note'] !== '' ? '<p class="wl-sala-note">' . h($p['note']) . '</p>' : '');
    if (!$scelta) {
        return $out . '<div class="wl-sala-anteprima">' . $sala . '</div><p class="wl-sala-prima">Scegli il giorno e il turno: poi vedi quali tavoli sono liberi e chiedi il tuo.</p></div>';
    }
    if ($esito === 'ok') return $out . '</div>';
    if (!$liberi) return $out . $sala . '<p class="wl-sala-pieno" role="status">Per questo turno i tavoli sono tutti presi. Prova un altro turno o un altro giorno.</p></div>';
    $max = max(1, min(60, (int)$v['max_persone']));
    $out .= wl_form_apri('tavolo', ['piantina' => (int)$p['id'], 'fasce' => $fasce, 'avanti' => $avanti, 'max' => $max, 'a' => wl_indirizzi((string)$v['email_a']), 'tel' => (bool)$v['tel_obbligatorio'], 'titolo' => trim((string)$v['titolo'])], $ctx, 'wl-sala-modulo')
        . '<input type="hidden" name="data" value="' . h($data) . '"><input type="hidden" name="fascia" value="' . h($fascia) . '">'
        . $sala . '<div class="modulo-campi">'
        . wl_campo('Persone', '<input type="number" name="persone" min="1" max="' . $max . '" value="2" inputmode="numeric" required>')
        . wl_campi_persona(true, (bool)$v['tel_obbligatorio'])
        . wl_campo('Note <small>(facoltativo)</small>', '<textarea name="note" rows="2" maxlength="1000"></textarea>', true) . '</div>'
        . wl_form_chiudi((string)$v['consenso'], (string)$v['pulsante'] ?: 'Chiedi questo tavolo', 'È una richiesta: il tavolo è tuo quando ti confermiamo.');
    return $out . '</div>';
});

// =====================================================================================================================
// 8. Lista d'attesa
// =====================================================================================================================

function wl_ctl_attesa(): array {
    return [
        ec('titolo', 'testo', 'Titolo', 'Entra in lista d\'attesa', 'contenuto', ['sezione' => 'Lista']),
        ec('fonte', 'scelta', 'Lista per', 'evento', 'contenuto', ['opzioni' => ['evento' => 'Un evento dell\'addon Eventi con iscrizione', 'libera' => 'Qualunque cosa (scrivo il nome qui sotto)'], 'sezione' => 'Lista']),
        ec('evento', 'scelta', 'Evento', '', 'contenuto', ['opzioni' => wl_opzioni_eventi(), 'accetta' => '/^\d{1,9}$/', 'sezione' => 'Lista', 'condizione' => ['fonte' => 'evento']]),
        ec('quando', 'scelta', 'Quando si vede', 'pieno', 'contenuto', ['opzioni' => ['pieno' => 'Solo quando l\'evento è al completo', 'sempre' => 'Sempre'], 'sezione' => 'Lista', 'condizione' => ['fonte' => 'evento']]),
        ec('nome_lista', 'testo', 'Per cosa è la lista', 'Corso di ceramica di primavera', 'contenuto', ['sezione' => 'Lista', 'condizione' => ['fonte' => 'libera'],
            'aiuto' => 'Il nome della lista nel pannello e nelle email. Quando c\'è un posto, lo offri tu dal pannello con "Avvisa il primo".']),
        ec('ore', 'numero', 'Per quante ore vale il link del posto liberato', WL_ORE_OFFERTA, 'contenuto', ['min' => 1, 'max' => 168, 'sezione' => 'Lista',
            'aiuto' => 'Quando si libera un posto, il primo della lista riceve un link per prenderlo. Se non lo usa in tempo, il posto passa al secondo.']),
        ec('intro', 'testolungo', 'Testo sopra il modulo', 'I posti sono finiti. Lasciaci il nome e l\'email: se se ne libera uno, ti scriviamo e lo tieni per te.', 'contenuto', ['sezione' => 'Lista']),
        ec('newsletter', 'interruttore', 'Spunta facoltativa "Iscrivimi anche alla newsletter"', false, 'contenuto', ['sezione' => 'Lista',
            'aiuto' => 'Chi entra in lista finisce nei contatti senza essere iscritto alla newsletter. Con questa spunta può iscriversi (con la conferma per email), solo se la spunta lui.']),
        ec('pulsante', 'testo', 'Testo del pulsante', 'Mettimi in lista', 'contenuto', ['sezione' => 'Lista']),
        ec('consenso', 'testo', 'Testo della spunta privacy (vuoto: quello standard)', '', 'contenuto', ['sezione' => 'Lista']),
        ec('grazie', 'testolungo', 'Messaggio dopo l\'iscrizione', 'Fatto: sei in lista. Se si libera un posto ti scriviamo subito, con un link per prenderlo.', 'contenuto', ['sezione' => 'Lista']),
        ewx_livello('h3', 'Livello del titolo'),
        ...ewx_testo_stile('titolo', 'Titolo', ' .wl-attesa-titolo', '--wl-tc'),
        ...ewx_riquadro_stile(' .wl-attesa', 'Riquadro'),
    ];
}

/** La chiave della lista di un widget: "evento:<id>" oppure "lista:<nome>". */
function wl_attesa_chiave(array $v): string {
    if ($v['fonte'] === 'evento' && ctype_digit((string)$v['evento']) && (int)$v['evento'] > 0) return 'evento:' . (int)$v['evento'];
    $n = function_exists('cms_ascii') ? cms_ascii((string)$v['nome_lista']) : (string)$v['nome_lista'];
    $n = trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower($n)), '-');
    return 'lista:' . (substr($n, 0, 60) ?: 'attesa');
}

wl_registra('lista_attesa', 'Lista d\'attesa', 'clessidra', wl_ctl_attesa(), function (array $v, array $ctx): string {
    $id = wl_wid($ctx);
    $anteprima = !empty($ctx['anteprima']);
    $e = null;
    if ($v['fonte'] === 'evento') {
        if (!wl_eventi_acceso()) return wl_solo_editor($ctx, 'Serve l\'addon Eventi con iscrizione (Impostazioni, Addon), oppure scegli "Qualunque cosa".');
        $e = wl_evento((string)$v['evento']);
        if (!$e) return wl_solo_editor($ctx, 'Scegli l\'evento.');
        $titoloLista = (string)$e['titolo'];
    } else {
        $titoloLista = wl_testo($v['nome_lista'] ?? '', 150) ?: 'Lista d\'attesa';
    }
    $chiave = wl_attesa_chiave($v);
    if (!$anteprima) wl_attesa_giro();
    $tag = ewx_tag($v, 'h3');
    $testa = '<div class="wl-attesa" id="wl-attesa"' . ' data-pp-no><span id="wl-' . $id . '"></span>' . (trim((string)$v['titolo']) !== '' ? '<' . $tag . ' class="wl-attesa-titolo">' . h(trim((string)$v['titolo'])) . '</' . $tag . '>' : '');
    // Chi arriva dal link dell'email: il posto offerto, da prendere con un clic (il codice del link è la prova).
    if (!$anteprima && is_string($_GET['wl_posto'] ?? null)) {
        $r = wl_offerta($_GET['wl_posto'], $_GET['wl_t'] ?? null);
        if ($r && (string)$r['lista'] === $chiave) {
            return $testa . '<div class="wl-attesa-offerta" role="status"><p><b>' . h('Ciao ' . (strtok((string)$r['nome'], ' ') ?: (string)$r['nome']) . ', il posto è tuo') . '</b> fino al ' . h(date('d/m/Y \a\l\l\e H:i', strtotime((string)$r['offerta_scade']))) . '.</p>'
                . '<form method="post" action="' . h(wl_api()) . '"><input type="hidden" name="azione" value="prendi"><input type="hidden" name="pagina" value="' . h(wl_percorso($ctx)) . '"><input type="hidden" name="w" value="' . $id . '">'
                . '<input type="hidden" name="posto" value="' . (int)$r['id'] . '"><input type="hidden" name="t" value="' . h((string)$_GET['wl_t']) . '">'
                . '<button class="btn btn-viola" type="submit">Prendi il posto</button></form><p class="wl-nota">Se non ti serve più, non fare niente: dopo l\'ora scritta qui sopra passa alla persona che viene dopo di te.</p></div></div>';
        }
        $esitoLink = wl_esito_qui($ctx);
        if ($esitoLink === '') return $testa . '<p class="wl-errore modulo-errore" role="alert">' . h(WL_ERRORI['scaduto']) . '</p></div>';
    }
    $esito = wl_esito_qui($ctx);
    if ($esito === 'preso') return $testa . '<div class="wl-ok" role="status">' . icona_svg('spunta-cerchio') . '<p>Fatto: il posto è tuo. Ti abbiamo mandato la conferma per email.</p></div></div>';
    if ($e) {
        // Con l'addon: la lista serve solo quando i posti sono finiti (se scelto), e mai se l'evento ha la sua lista d'attesa.
        $liberi = evi_liberi($e);
        if (!evi_aperte($e) && empty($ctx['anteprima'])) return '';
        if (!empty($e['attesa'])) {
            return $anteprima ? ewx_vuoto('Questo evento ha già la sua lista d\'attesa nell\'addon Eventi: sul sito il widget rimanda alla pagina dell\'evento.')
                : $testa . '<p>L\'evento ha la sua lista d\'attesa: <a href="' . h(evi_url_evento($e)) . '">iscriviti dalla pagina dell\'evento</a> e, se i posti sono finiti, entri in lista lì.</p></div>';
        }
        if ($v['quando'] === 'pieno' && $liberi > 0 && !$anteprima) return '';
    }
    $out = $testa . wl_esito_html($esito, (string)$v['grazie']);
    if ($anteprima && $e && $v['quando'] === 'pieno' && evi_liberi($e) > 0) $out .= '<p class="wl-segnaposto">Adesso l\'evento ha ancora posti: sul sito il widget compare quando sono finiti.</p>';
    if ($esito === 'ok') return $out . '</div>';
    $out .= (trim((string)$v['intro']) !== '' ? '<p class="wl-attesa-intro">' . nl2br(h(trim((string)$v['intro'])), false) . '</p>' : '')
        . wl_form_apri('attesa', ['lista' => $chiave, 'titolo' => $titoloLista, 'evento' => $e ? (int)$e['id'] : 0, 'ore' => max(1, min(168, (int)$v['ore'])), 'nl' => (bool)$v['newsletter']], $ctx)
        . '<div class="modulo-campi">' . wl_campi_persona(false) . '</div>'
        . ($v['newsletter'] ? '<label class="spunta wl-spunta-nl"><input type="checkbox" name="newsletter" value="1"> <span>Iscrivimi anche alla newsletter (facoltativo: ti mandiamo un\'email per confermare)</span></label>' : '')
        . wl_form_chiudi((string)$v['consenso'], (string)$v['pulsante'] ?: 'Mettimi in lista', 'Ti scriviamo solo per questa lista. Ti togli quando vuoi rispondendo all\'email.');
    return $out . '</div>';
});

// =====================================================================================================================
// 9. Posti rimasti
// =====================================================================================================================

function wl_ctl_posti(): array {
    return [
        ec('evento', 'scelta', 'Evento', '', 'contenuto', ['opzioni' => wl_opzioni_eventi(), 'accetta' => '/^\d{1,9}$/', 'sezione' => 'Posti',
            'aiuto' => 'I posti veri dell\'evento (addon Eventi con iscrizione). Senza addon, o con un evento senza limite di posti, il widget non mostra niente: mai numeri finti.']),
        ec('soglia', 'numero', 'Mostra solo quando ne restano al massimo (0: sempre)', 0, 'contenuto', ['min' => 0, 'max' => 10000, 'sezione' => 'Posti']),
        ec('testo_molti', 'testo', 'Testo con più posti ({n} è il numero)', 'Restano {n} posti', 'contenuto', ['sezione' => 'Testi']),
        ec('testo_uno', 'testo', 'Testo con un posto', 'Ultimo posto', 'contenuto', ['sezione' => 'Testi']),
        ec('testo_finiti', 'testo', 'Testo a posti finiti', 'Tutto esaurito: entra in lista d\'attesa', 'contenuto', ['sezione' => 'Testi']),
        ewx_link('link_finiti', 'Link a posti finiti (vuoto: la pagina dell\'evento)'),
        ec('barra', 'interruttore', 'Barra dei posti occupati', true, 'contenuto', ['sezione' => 'Posti']),
        ec('allineamento_posti', 'scelta', 'Allineamento', 'left', 'contenuto', ['opzioni' => ['left' => 'A sinistra', 'center' => 'Al centro', 'right' => 'A destra'], 'sezione' => 'Posti']),
        ...ewx_testo_stile('testo', 'Testo', ' .wl-posti-frase', '--wl-tc'),
        ewx_col('barra_colore', 'Colore della barra', '--wl-ac', 'Barra'),
        ewx_col('pochi_colore', 'Colore quando sono pochi', '--wl-no', 'Barra'),
        ...ewx_riquadro_stile(' .wl-posti', 'Riquadro'),
    ];
}

wl_registra('posti_rimasti', 'Posti rimasti', 'utenti', wl_ctl_posti(), function (array $v, array $ctx): string {
    if (!wl_eventi_acceso()) return wl_solo_editor($ctx, 'Serve l\'addon Eventi con iscrizione (Impostazioni, Addon). Sul sito il widget non mostra niente.');
    $e = wl_evento((string)$v['evento']);
    if (!$e || $e['stato'] !== 'pubblicato') return wl_solo_editor($ctx, $e ? 'L\'evento non è pubblicato: sul sito il widget non mostra niente.' : 'Scegli l\'evento.');
    $posti = (int)$e['posti'];
    if ($posti <= 0) return wl_solo_editor($ctx, 'Questo evento non ha un limite di posti: il widget non mostra niente (mai numeri finti).');
    if (!evi_aperte($e)) return wl_solo_editor($ctx, 'Le iscrizioni a questo evento sono chiuse: sul sito il widget non mostra niente.');
    $liberi = evi_liberi($e);
    $soglia = max(0, (int)$v['soglia']);
    if ($soglia > 0 && $liberi > $soglia && empty($ctx['anteprima'])) return '';
    $al = in_array($v['allineamento_posti'], ['center', 'right'], true) ? $v['allineamento_posti'] : 'left';
    if ($liberi === 0) {
        $url = editor_link_sicuro((string)($v['link_finiti']['url'] ?? '')) ?: evi_url_evento($e);
        $frase = '<a href="' . h($url) . '">' . h(trim((string)$v['testo_finiti']) ?: 'Tutto esaurito') . '</a>';
    } else {
        $frase = h($liberi === 1 ? (trim((string)$v['testo_uno']) ?: 'Ultimo posto') : str_replace('{n}', (string)$liberi, trim((string)$v['testo_molti']) ?: 'Restano {n} posti'));
    }
    $pieni = max(0, min(100, (int)round(($posti - $liberi) * 100 / $posti)));
    $pochi = $liberi <= max(1, (int)ceil($posti / 10));
    return '<div class="wl-posti wl-posti-' . $al . ($pochi ? ' wl-posti-pochi' : '') . ($liberi === 0 ? ' wl-posti-finiti' : '') . '" data-pp-no>'
        . '<p class="wl-posti-frase" role="status">' . icona_svg('utenti') . '<span>' . $frase . '</span>' . (!empty($ctx['anteprima']) && $soglia > 0 && $liberi > $soglia ? ' <small class="wl-segnaposto">(sul sito compare quando ne restano ' . $soglia . ' o meno)</small>' : '') . '</p>'
        . ($v['barra'] ? '<div class="wl-posti-barra" aria-hidden="true"><span style="width:' . $pieni . '%"></span></div>' : '') . '</div>';
});

// =====================================================================================================================
// 10. Biglietto da visita digitale
// =====================================================================================================================

function wl_ctl_biglietto(): array {
    $reti = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'x-social' => 'X', 'tiktok' => 'TikTok', 'telegram' => 'Telegram', 'pinterest' => 'Pinterest', 'globo' => 'Altro sito'];
    return [
        ec('foto', 'immagine', 'Foto', '', 'contenuto', ['sezione' => 'Persona']),
        ec('nome', 'testo', 'Nome e cognome', 'Anna Rossi', 'contenuto', ['sezione' => 'Persona']),
        ec('ruolo', 'testo', 'Ruolo', 'Titolare', 'contenuto', ['sezione' => 'Persona']),
        ec('azienda', 'testo', 'Attività', 'Bottega Rossi', 'contenuto', ['sezione' => 'Persona']),
        ec('frase', 'testolungo', 'Frase breve (facoltativa)', 'Ceramiche fatte a mano, corsi per adulti e bambini.', 'contenuto', ['sezione' => 'Persona']),
        ec('sede', 'scelta', 'Contatti dalla sede', '', 'contenuto', ['opzioni' => function_exists('sedi_opzioni_widget') ? sedi_opzioni_widget() : ['' => 'Nessuna: uso i campi qui sotto'], 'accetta' => '/^[a-z0-9][a-z0-9-]{0,59}$/', 'sezione' => 'Contatti',
            'aiuto' => 'Con una sede scelta telefono, email e indirizzo vengono dalla sede. Con "Nessuna" i campi qui sotto.']),
        ec('telefono', 'testo', 'Telefono', '+39 051 123456', 'contenuto', ['sezione' => 'Contatti', 'condizione' => ['sede' => '']]),
        ec('email', 'testo', 'Email', '', 'contenuto', ['sezione' => 'Contatti', 'condizione' => ['sede' => '']]),
        ec('indirizzo', 'testo', 'Indirizzo', 'Via delle Fornaci 12, Bologna', 'contenuto', ['sezione' => 'Contatti', 'condizione' => ['sede' => '']]),
        ec('whatsapp', 'testo', 'WhatsApp (facoltativo, con il prefisso del paese)', '', 'contenuto', ['sezione' => 'Contatti']),
        ec('sito', 'testo', 'Sito (vuoto: questo sito)', '', 'contenuto', ['sezione' => 'Contatti']),
        ec('social', 'ripetitore', 'Social', [['rete' => 'instagram', 'url' => '']], 'contenuto', ['sezione' => 'Social', 'max_voci' => 9, 'titolo_voce' => 'rete', 'campi' => [
            ec('rete', 'scelta', 'Social', 'instagram', 'contenuto', ['opzioni' => $reti]), ec('url', 'testo', 'Indirizzo (https://...)', ''),
        ]]),
        ec('rubrica', 'interruttore', 'Pulsante "Salva nella rubrica"', true, 'contenuto', ['sezione' => 'Pulsanti', 'aiuto' => 'Scarica un file .vcf che il telefono apre nella rubrica, con nome, numero, email, indirizzo e social.']),
        ec('qr', 'interruttore', 'Codice QR di questa pagina', true, 'contenuto', ['sezione' => 'Pulsanti', 'aiuto' => 'Chi guarda il biglietto dal tuo telefono lo inquadra e si ritrova la pagina sul suo.']),
        ec('dati_google', 'interruttore', 'Dati per Google (persona)', true, 'contenuto', ['sezione' => 'Pulsanti']),
        ec('allineamento_biglietto', 'scelta', 'Disposizione', 'centro', 'contenuto', ['opzioni' => ['centro' => 'Tutto al centro', 'lato' => 'Foto di lato (dal computer)'], 'sezione' => 'Persona']),
        ...ewx_testo_stile('nome', 'Nome', ' .wl-bv-nome', '--wl-tc'),
        ...ewx_testo_stile('ruolo', 'Ruolo e attività', ' .wl-bv-ruolo', '--wl-lc'),
        ewx_var('foto_dimensione', 'Dimensione della foto', '--wl-foto', 'Foto', ['d' => ['v' => 128, 'u' => 'px']]),
        ewx_col('pulsanti_sfondo', 'Sfondo dei pulsanti', '--wl-bb', 'Pulsanti'),
        ewx_col('pulsanti_colore', 'Testo dei pulsanti', '--wl-bt', 'Pulsanti'),
        ...ewx_riquadro_stile(' .wl-bv', 'Riquadro'),
    ];
}

wl_registra('biglietto_visita', 'Biglietto da visita digitale', 'utente-cerchio', wl_ctl_biglietto(), function (array $v, array $ctx): string {
    $nome = wl_testo($v['nome'] ?? '', 100);
    if ($nome === '') return wl_solo_editor($ctx, 'Scrivi almeno il nome.');
    $tel = (string)$v['telefono']; $email = trim((string)$v['email']); $indirizzo = wl_testo($v['indirizzo'] ?? '', 200);
    if (($sede = function_exists('sedi_per_widget') ? sedi_per_widget($v['sede'] ?? '') : null)) {
        $tel = $sede['telefono']; $email = $sede['email']; $indirizzo = function_exists('sedi_indirizzo_testo') ? sedi_indirizzo_testo($sede) : $indirizzo;
    }
    $telPulito = preg_replace('/[^\d+]/', '', $tel);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $email = '';
    $wa = preg_replace('/\D/', '', (string)$v['whatsapp']);
    $sito = trim((string)$v['sito']) !== '' ? editor_link_sicuro(trim((string)$v['sito'])) : rtrim(cms_url_sito(), '/') . '/';
    $sitoAss = preg_match('~^https?://~', $sito) ? $sito : '';
    $social = [];
    foreach ((array)($v['social'] ?? []) as $s) {
        $u = trim((string)($s['url'] ?? ''));
        if (is_array($s) && preg_match('~^https://[^\s"<>]+$~i', $u)) $social[] = [(string)$s['rete'], $u];
    }
    $id = wl_wid($ctx);
    $ruolo = wl_testo($v['ruolo'] ?? '', 100); $azienda = wl_testo($v['azienda'] ?? '', 100);
    $foto = (string)$v['foto'];
    $pulsanti = '';
    if ($telPulito !== '') $pulsanti .= '<a class="wl-bv-btn" href="tel:' . h($telPulito) . '">' . icona_svg('telefono') . '<span>Chiama</span></a>';
    if ($wa !== '' && strlen($wa) >= 6) $pulsanti .= '<a class="wl-bv-btn" href="https://wa.me/' . h($wa) . '" target="_blank" rel="noopener">' . icona_svg('whatsapp') . '<span>WhatsApp</span></a>';
    if ($email !== '') $pulsanti .= '<a class="wl-bv-btn" href="mailto:' . h($email) . '">' . icona_svg('email') . '<span>Scrivi</span></a>';
    if ($indirizzo !== '') $pulsanti .= '<a class="wl-bv-btn" href="' . h($sede && function_exists('sedi_link_indicazioni') ? sedi_link_indicazioni($sede) : 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($indirizzo)) . '" target="_blank" rel="noopener">' . icona_svg('navigazione') . '<span>Indicazioni</span></a>';
    $out = '<div class="wl-bv wl-bv-' . ($v['allineamento_biglietto'] === 'lato' ? 'lato' : 'centro') . '" id="wl-' . $id . '">'
        . ($foto !== '' ? '<div class="wl-bv-foto">' . ewx_img($foto, 'Foto di ' . $nome, '', ' width="256" height="256"') . '</div>' : '<div class="wl-bv-foto wl-bv-iniziali" aria-hidden="true">' . h(mb_strtoupper(implode('', array_map(fn($p) => mb_substr($p, 0, 1), array_slice(preg_split('/\s+/', $nome), 0, 2))))) . '</div>')
        . '<div class="wl-bv-testo"><h2 class="wl-bv-nome">' . h($nome) . '</h2>'
        . ($ruolo !== '' || $azienda !== '' ? '<p class="wl-bv-ruolo">' . ($ruolo !== '' ? '<span>' . h($ruolo) . '</span>' : '') . ($ruolo !== '' && $azienda !== '' ? ' · ' : '') . ($azienda !== '' ? '<span>' . h($azienda) . '</span>' : '') . '</p>' : '')
        . (trim((string)$v['frase']) !== '' ? '<p class="wl-bv-frase">' . nl2br(h(trim((string)$v['frase'])), false) . '</p>' : '')
        . '<ul class="wl-bv-dati">'
        . ($telPulito !== '' ? '<li>' . icona_svg('telefono') . '<a href="tel:' . h($telPulito) . '">' . h($tel) . '</a></li>' : '')
        . ($email !== '' ? '<li>' . icona_svg('email') . '<a href="mailto:' . h($email) . '">' . h($email) . '</a></li>' : '')
        . ($sitoAss !== '' ? '<li>' . icona_svg('globo') . '<a href="' . h($sitoAss) . '">' . h(preg_replace('~^https?://(www\.)?|/$~', '', $sitoAss)) . '</a></li>' : '')
        . ($indirizzo !== '' ? '<li>' . icona_svg('pin') . '<span>' . h($indirizzo) . '</span></li>' : '') . '</ul>'
        . ($social ? '<ul class="wl-bv-social">' . implode('', array_map(fn($s) => '<li><a href="' . h($s[1]) . '" target="_blank" rel="noopener me" aria-label="' . h(ucfirst(str_replace('-social', '', $s[0]))) . '">' . icona_svg($s[0]) . '</a></li>', $social)) . '</ul>' : '')
        . '</div>' . ($pulsanti !== '' ? '<div class="wl-bv-pulsanti">' . $pulsanti . '</div>' : '');
    if ($v['rubrica']) {
        [$b, $f] = wl_firma('vcf', ['nome' => $nome, 'ruolo' => $ruolo, 'azienda' => $azienda, 'telefono' => $telPulito, 'email' => $email, 'sito' => $sitoAss, 'indirizzo' => $indirizzo, 'social' => array_column($social, 1)]);
        $out .= '<a class="btn btn-viola wl-bv-rubrica" href="' . h(wl_api() . '?' . http_build_query(['azione' => 'vcf', 'cfg' => $b, 'firma' => $f])) . '" download>' . icona_svg('utente-piu') . '<span>Salva nella rubrica</span></a>';
    }
    $pagina = rtrim(cms_url_sito(), '/') . wl_percorso($ctx);
    if ($v['qr'] && $pagina !== '' && preg_match('~^https?://~', $pagina)) {
        if (!function_exists('sicurezza_qr_svg') && is_file(__DIR__ . '/sicurezza-qr.php')) require_once __DIR__ . '/sicurezza-qr.php';
        $qr = function_exists('sicurezza_qr_svg') ? sicurezza_qr_svg($pagina, 4, 2) : '';
        if ($qr !== '') $out .= '<details class="wl-bv-qr"><summary>' . icona_svg('griglia') . '<span>Mostra il codice QR</span></summary><figure><div class="wl-bv-qr-img" role="img" aria-label="' . h('Codice QR di ' . $pagina) . '">' . $qr . '</div><figcaption>Inquadralo con la fotocamera per aprire questa pagina.</figcaption></figure></details>';
    }
    $out .= '</div>';
    if ($v['dati_google'] && empty($ctx['anteprima'])) {
        $ld = ['@context' => 'https://schema.org', '@type' => 'Person', 'name' => $nome];
        if ($pagina !== '') $ld['@id'] = $pagina . '#persona-' . $id;
        if ($ruolo !== '') $ld['jobTitle'] = $ruolo;
        if ($azienda !== '') $ld['worksFor'] = function_exists('seo_jsonld_id') && trim((string)$v['azienda']) === trim((string)cms_impostazione('sito_nome', '')) ? ['@id' => seo_jsonld_id('servizio')] : ['@type' => 'Organization', 'name' => $azienda];
        if ($telPulito !== '') $ld['telephone'] = $telPulito;
        if ($email !== '') $ld['email'] = $email;
        if ($sitoAss !== '') $ld['url'] = $sitoAss;
        if ($foto !== '') $ld['image'] = preg_match('~^https?://~', $foto) ? $foto : rtrim(cms_url_sito(), '/') . $foto;
        if ($social) $ld['sameAs'] = array_column($social, 1);
        if ($indirizzo !== '') $ld['address'] = $indirizzo;
        $out .= '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
    }
    return $out;
});
