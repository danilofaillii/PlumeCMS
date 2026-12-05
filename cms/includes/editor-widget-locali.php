<?php
/**
 * 3.0.0, gruppo "locali": dieci widget per le attività del posto, le prenotazioni e i servizi.
 * Pulsante WhatsApp fisso, Orario settimanale dei corsi, Calendario degli eventi, Arriviamo da te?, Zona servita (in questo
 * file); Calendario disponibilità, Piantina della sala, Lista d'attesa, Posti rimasti, Biglietto da visita digitale
 * (in editor-widget-locali-b.php).
 *
 * Stesso contratto dei widget extra (ewx_registra di editor-widget-extra.php): HTML con classi wl-*, aspetto in
 * sito/assets/locali.css, comportamento in sito/assets/locali.js, caricati solo nelle pagine che hanno uno di questi widget.
 * Il motore (tabelle, firme, file .ics e .vcf, liste d'attesa, CAP) sta in includes/locali-motore.php; le richieste arrivano
 * a api/locali.php (includes/locali-api.php); la pagina del pannello è admin/locali.php (includes/locali-pannello.php).
 *
 * Niente doppioni (regola di Danilo del 30 novembre 2026): eventi e posti dall'addon Eventi, giorni liberi dalle
 * Prenotazioni, richieste nel motore dei form (Invii dei form, avviso con moduli_email_avviso), contatti nella base della
 * newsletter senza iscriverli, dati dell'attività dalle Sedi, conteggi solo con le Statistiche accese.
 *
 * Il file si carica dentro una funzione (editor_carica_widget_esterni): niente variabili in cima, solo funzioni e chiamate.
 */

require_once __DIR__ . '/locali-motore.php';

/** I fogli e lo script del gruppo: solo dove c'è uno dei widget (editor_asset_pagina cerca la classe ed-w-<tipo>). */
function wl_registra(string $tipo, string $etichetta, string $icona, array $controlli, callable $disegna, bool $conWidget = false): void {
    ewx_registra($tipo, $etichetta, $icona, 'Locali e prenotazioni', $controlli, $disegna);
    // widget.css prima (pulsanti, mappa), poi locali.css; la lista si dà al contrario (le viste capovolgono l'ordine).
    editor_registra_asset($tipo, $conWidget ? ['css' => ['widget.css', 'locali.css'], 'js' => ['widget.js', 'locali.js']] : ['css' => ['locali.css'], 'js' => ['locali.js']]);
}

/** L'id del widget per ancore ed esiti (come quelli dell'editor). */
function wl_wid(array $ctx): string {
    return wl_id_widget((string)($ctx['id'] ?? '')) ?: 'x';
}

/** Il percorso della pagina (per tornare dopo un invio): solo percorsi interni. */
function wl_percorso(array $ctx): string {
    return wl_pagina((string)($ctx['percorso'] ?? '/'));
}

/** L'esito di un invio arrivato su questa pagina per questo widget (?wl=...&w=id), oppure ''. */
function wl_esito_qui(array $ctx): string {
    if (!empty($ctx['anteprima']) || ($_GET['w'] ?? '') !== wl_wid($ctx)) return '';
    $e = $_GET['wl'] ?? '';
    return is_string($e) && preg_match('/^[a-z]{1,12}$/', $e) ? $e : '';
}

/** Un messaggio di esito: ok in verde con il testo del widget, altrimenti l'errore in parole. */
function wl_esito_html(string $esito, string $grazie): string {
    if ($esito === '') return '';
    if ($esito === 'ok') return '<div class="wl-ok" role="status">' . icona_svg('spunta-cerchio') . '<p>' . nl2br(h($grazie), false) . '</p></div>';
    return '<p class="wl-errore modulo-errore" role="alert">' . h(WL_ERRORI[$esito] ?? 'Qualcosa non ha funzionato: riprova fra poco.') . '</p>';
}

/** Un messaggio solo per l'editor: sul sito non esce niente. */
function wl_solo_editor(array $ctx, string $msg): string {
    return !empty($ctx['anteprima']) ? ewx_vuoto($msg) : '';
}

/** L'indirizzo dell'arrivo delle richieste del gruppo. */
function wl_api(): string {
    return cms_base() . '/api/locali.php';
}

/** L'apertura del modulo: azione, configurazione firmata, pagina, widget, captcha (moduli.js). */
function wl_form_apri(string $azione, array $cfg, array $ctx, string $classe = ''): string {
    [$b, $firma] = wl_firma($azione, $cfg);
    return '<form class="wl-modulo' . ($classe !== '' ? ' ' . $classe : '') . '" method="post" action="' . h(wl_api()) . '" data-captcha' . (!empty($ctx['anteprima']) ? ' data-ew-anteprima' : '') . '>'
        . '<input type="hidden" name="azione" value="' . h($azione) . '"><input type="hidden" name="pagina" value="' . h(wl_percorso($ctx)) . '"><input type="hidden" name="w" value="' . h(wl_wid($ctx)) . '">'
        . '<input type="hidden" name="cfg" value="' . h($b) . '"><input type="hidden" name="firma" value="' . h($firma) . '"><input type="hidden" name="captcha" value="">';
}

/** La chiusura del modulo: esca per i robot, privacy, "Sono una persona", pulsante e lo script del captcha. */
function wl_form_chiudi(string $consenso, string $pulsante, string $nota = ''): string {
    $consenso = trim($consenso) !== '' ? h($consenso) : 'Ho letto l&#039;<a href="/privacy-policy/" target="_blank" rel="noopener">informativa privacy</a> e accetto il trattamento dei miei dati per questa richiesta.';
    return '<div class="esca" aria-hidden="true"><label>Sito web <input name="sito_web" tabindex="-1" autocomplete="off"></label></div>'
        . '<label class="spunta"><input type="checkbox" name="privacy" value="1" required> <span>' . $consenso . '</span></label>'
        . '<label class="captcha"><input type="checkbox"> <span>Sono una persona</span> <span class="captcha-stato" aria-live="polite"></span></label>'
        . '<button class="btn btn-viola wl-invia" type="submit">' . h(trim($pulsante) ?: 'Invia la richiesta') . '</button>'
        . ($nota !== '' ? '<p class="wl-nota">' . h($nota) . '</p>' : '')
        . '</form><script src="' . h(function_exists('sito_versione_asset') ? sito_versione_asset('moduli.js') : cms_base() . '/sito/assets/moduli.js') . '" defer></script>';
}

/** Un campo con l'etichetta vera intorno. */
function wl_campo(string $etichetta, string $campo, bool $largo = false): string {
    return '<label' . ($largo ? ' class="form-largo"' : '') . '><span>' . $etichetta . '</span>' . $campo . '</label>';
}

/** Nome, email e telefono (facoltativo o no): i campi comuni dei moduli del gruppo. */
function wl_campi_persona(bool $telefono, bool $telObbligatorio = false): string {
    return wl_campo('Nome e cognome', '<input type="text" name="nome" maxlength="100" autocomplete="name" required>')
        . wl_campo('Email', '<input type="email" name="email" maxlength="190" autocomplete="email" required>')
        . ($telefono ? wl_campo('Telefono' . ($telObbligatorio ? '' : ' <small>(facoltativo)</small>'), '<input type="tel" name="telefono" maxlength="30" autocomplete="tel"' . ($telObbligatorio ? ' required' : '') . '>') : '');
}

/** Il campo per chi riceve gli avvisi: lo cambia solo un amministratore. */
function wl_ctl_email_a(string $sezione): array {
    return ec('email_a', 'testo', 'A chi arriva la richiesta (email)', '', 'contenuto', ['sezione' => $sezione, 'solo_admin' => true,
        'aiuto' => 'Fino a 3 indirizzi separati da una virgola. Vuoto: l\'indirizzo degli avvisi del sito. Le richieste restano anche nel pannello, in Locali e prenotazioni e in Invii dei form. Lo cambia solo un amministratore.']);
}

/** I sette giorni scritti nel widget (con la condizione data). */
function wl_ctl_giorni(string $sezione, array $condizione, array $pred): array {
    $out = [];
    foreach (WL_GIORNI as $k => $nome) $out[] = ec($k, 'testo', $nome, $pred[$k] ?? '', 'contenuto', ['sezione' => $sezione, 'condizione' => $condizione,
        'aiuto' => $k === 'lun' ? 'Per esempio 9:00-13:00, 15:00-19:00. Chiuso, oppure vuoto, per un giorno di chiusura; 24 ore per sempre.' : '']);
    return $out;
}

/** Il pulsante "Aggiungi al calendario": il file .ics dal server più i calendari online (link pubblici, senza chiavi). */
function wl_aggiungi_calendario(string $ics, array $e, string $id): string {
    $link = wl_link_calendari($e);
    return '<details class="wl-aggiungi"><summary>' . icona_svg('calendario') . '<span>Aggiungi al calendario</span></summary><ul>'
        . '<li><a href="' . h($ics) . '" download>File per il calendario (.ics)</a></li>'
        . '<li><a href="' . h($link['google']) . '" target="_blank" rel="noopener nofollow">Calendario di Google</a></li>'
        . '<li><a href="' . h($link['outlook']) . '" target="_blank" rel="noopener nofollow">Calendario di Outlook</a></li></ul></details>';
}

// =====================================================================================================================
// 1. Pulsante WhatsApp fisso
// =====================================================================================================================

function wl_ctl_whatsapp(): array {
    $sedi = function_exists('sedi_opzioni_widget') ? sedi_opzioni_widget() : ['' => 'Nessuna: uso i campi qui sotto'];
    $pred = ['lun' => '9:00-19:00', 'mar' => '9:00-19:00', 'mer' => '9:00-19:00', 'gio' => '9:00-19:00', 'ven' => '9:00-19:00', 'sab' => '9:00-13:00', 'dom' => 'Chiuso'];
    return array_merge([
        ec('sede', 'scelta', 'Numero dalla sede', '', 'contenuto', ['opzioni' => $sedi, 'accetta' => '/^[a-z0-9][a-z0-9-]{0,59}$/', 'sezione' => 'Numero',
            'aiuto' => 'Con una sede scelta il numero è il telefono della sede (SEO e AEO, Sedi): va bene se è un cellulare con WhatsApp. Con "Nessuna" scrivi il numero qui sotto.']),
        ec('numero', 'testo', 'Numero WhatsApp', '', 'contenuto', ['sezione' => 'Numero', 'condizione' => ['sede' => ''], 'aiuto' => 'Con il prefisso del paese, per esempio +39 333 1234567.']),
        ec('messaggio', 'testo', 'Messaggio già scritto', (string)cms_impostazione('whatsapp_messaggio', 'Ciao, ho una domanda:'), 'contenuto', ['sezione' => 'Numero', 'aiuto' => 'Il testo che la persona trova già scritto nella chat. Si può cambiare prima di mandarlo.']),
        ec('etichetta', 'testo', 'Etichetta accanto all\'icona (vuota: solo icona)', '', 'contenuto', ['sezione' => 'Pulsante']),
        ec('aria', 'testo', 'Descrizione per chi non vede', 'Scrivici su WhatsApp', 'contenuto', ['sezione' => 'Pulsante']),
        ec('angolo', 'scelta', 'Angolo', 'destra', 'contenuto', ['opzioni' => ['destra' => 'In basso a destra', 'sinistra' => 'In basso a sinistra'], 'sezione' => 'Pulsante']),
        ec('dove', 'scelta', 'Dove si vede', 'sempre', 'contenuto', ['opzioni' => ['sempre' => 'Sul telefono e sul computer', 'telefono' => 'Solo sul telefono', 'computer' => 'Solo sul computer'], 'sezione' => 'Pulsante']),
        ec('fumetto', 'interruttore', 'Fumetto con una frase', true, 'contenuto', ['sezione' => 'Fumetto', 'aiuto' => 'Compare accanto al pulsante dopo qualche secondo e si chiude con la crocetta. Con "riduci il movimento" acceso nel telefono o nel computer non compare mai.']),
        ec('fumetto_testo', 'testo', 'Frase del fumetto', 'Ciao! Hai una domanda? Scrivici qui.', 'contenuto', ['sezione' => 'Fumetto', 'condizione' => ['fumetto' => true]]),
        ec('fumetto_dopo', 'numero', 'Dopo quanti secondi', 6, 'contenuto', ['min' => 1, 'max' => 120, 'sezione' => 'Fumetto', 'condizione' => ['fumetto' => true]]),
        ec('orari_da', 'scelta', 'Quando rispondete', 'sempre', 'contenuto', ['opzioni' => ['sempre' => 'Sempre', 'sede' => 'Negli orari della sede', 'qui' => 'Negli orari scritti qui'], 'sezione' => 'Orari',
            'aiuto' => 'Fuori orario il pulsante dice quando rispondete (per esempio "Rispondiamo domani alle 9:00"), oppure sparisce. Il calcolo è quello del widget Orari di apertura.']),
        ec('orari_sede', 'scelta', 'Sede', 'principale', 'contenuto', ['opzioni' => function_exists('sedi_opzioni_widget') ? sedi_opzioni_widget(false) : ['principale' => 'La sede principale'], 'accetta' => '/^[a-z0-9][a-z0-9-]{0,59}$/', 'sezione' => 'Orari', 'condizione' => ['orari_da' => 'sede']]),
    ], wl_ctl_giorni('Orari', ['orari_da' => 'qui'], $pred), [
        ec('fuori', 'scelta', 'Fuori orario', 'frase', 'contenuto', ['opzioni' => ['frase' => 'Il pulsante resta e dice quando rispondete', 'nascondi' => 'Il pulsante sparisce'], 'sezione' => 'Orari']),
        ec('fuori_testo', 'testo', 'Inizio della frase fuori orario', 'Rispondiamo', 'contenuto', ['sezione' => 'Orari', 'aiuto' => 'Diventa "Rispondiamo domani alle 9:00".']),
        ewx_var('dimensione', 'Dimensione del pulsante', '--wl-dim', 'Pulsante', ['d' => ['v' => 56, 'u' => 'px']]),
        ewx_var('distanza_basso', 'Distanza dal basso', '--wl-b', 'Pulsante', ['d' => ['v' => 24, 'u' => 'px']]),
        ewx_var('distanza_lato', 'Distanza dal lato', '--wl-l', 'Pulsante', ['d' => ['v' => 24, 'u' => 'px']]),
        ewx_col('colore', 'Colore dell\'icona', '--wl-c1', 'Pulsante', true),
        ewx_col('sfondo', 'Sfondo', '--wl-c2', 'Pulsante', true),
        ex('ombra_pulsante', 'ombra', 'Ombra', [], 'stile', ['selettore' => ' .wl-wa-btn', 'sezione' => 'Pulsante']),
        ewx_col('fumetto_sfondo', 'Sfondo del fumetto', '--wl-fb', 'Fumetto'),
        ewx_col('fumetto_colore', 'Testo del fumetto', '--wl-ft', 'Fumetto'),
        ewx_tip('fumetto_tipografia', 'Tipografia del fumetto', ' .wl-wa-fumetto', 'Fumetto'),
    ]);
}

wl_registra('whatsapp_fisso', 'Pulsante WhatsApp fisso', 'whatsapp', wl_ctl_whatsapp(), function (array $v, array $ctx): string {
    $numero = (string)$v['numero'];
    if (($sede = function_exists('sedi_per_widget') ? sedi_per_widget($v['sede'] ?? '') : null) && $sede['telefono'] !== '') $numero = $sede['telefono'];
    $wa = preg_replace('/\D/', '', $numero);
    if (str_starts_with($wa, '00')) $wa = substr($wa, 2);
    if (strlen((string)$wa) < 6 || strlen((string)$wa) > 15) return wl_solo_editor($ctx, 'Scrivi il numero WhatsApp (con il prefisso del paese) o scegli una sede con il telefono.');
    // Gli orari: sempre, quelli della sede (con le sue chiusure) o quelli scritti qui.
    $aperto = true; $frase = '';
    if ($v['orari_da'] === 'sede' && function_exists('sedi_per_widget') && ($so = sedi_per_widget($v['orari_sede'] ?: 'principale'))) {
        [$aperto, $frase] = wl_wa_stato($so['orari'], $so['chiusure'], (string)$v['fuori_testo']);
    } elseif ($v['orari_da'] === 'qui') {
        $orari = [];
        foreach (array_keys(WL_GIORNI) as $g) $orari[$g] = (string)($v[$g] ?? '');
        [$aperto, $frase] = wl_wa_stato($orari, [], (string)$v['fuori_testo']);
    }
    if (!$aperto && $v['fuori'] === 'nascondi' && empty($ctx['anteprima'])) return '';
    $href = 'https://wa.me/' . $wa . (trim((string)$v['messaggio']) !== '' ? '?text=' . rawurlencode(trim((string)$v['messaggio'])) : '');
    $angolo = $v['angolo'] === 'sinistra' ? 'sinistra' : 'destra';
    $dove = in_array($v['dove'], ['telefono', 'computer'], true) ? $v['dove'] : 'sempre';
    $eti = trim((string)$v['etichetta']);
    $id = 'wlwa-' . wl_wid($ctx);
    $fumetto = '';
    if ($v['fumetto'] && trim((string)$v['fumetto_testo']) !== '' && $aperto) {
        $fumetto = '<div class="wl-wa-fumetto" id="' . $id . '-f"' . (!empty($ctx['anteprima']) ? '' : ' hidden') . '><p>' . h(trim((string)$v['fumetto_testo'])) . '</p>'
            . '<button type="button" class="wl-wa-chiudi" data-wl-wa-chiudi aria-label="Chiudi il messaggio">' . icona_svg('croce') . '</button></div>';
    }
    $orario = !$aperto && $frase !== '' ? '<span class="wl-wa-orario" id="' . $id . '-o">' . h($frase) . '</span>' : '';
    $aria = trim((string)$v['aria']) ?: 'Scrivici su WhatsApp';
    return '<div class="wl-wa wl-wa-' . $angolo . ' wl-wa-' . $dove . ($aperto ? '' : ' wl-wa-chiuso') . (!empty($ctx['anteprima']) ? ' wl-wa-anteprima' : '') . '" data-wl-wa data-dopo="' . max(1, min(120, (int)$v['fumetto_dopo'])) . '" data-chiave="' . h($id) . '">'
        . $fumetto
        . '<a class="wl-wa-btn' . ($eti !== '' ? ' wl-wa-con-eti' : '') . '" href="' . h($href) . '" target="_blank" rel="noopener" aria-label="' . h($aria . ($orario !== '' ? ' (' . $frase . ')' : '')) . '">' . icona_svg('whatsapp') . ($eti !== '' ? '<span>' . h($eti) . '</span>' : '') . '</a>'
        . $orario
        . (!empty($ctx['anteprima']) ? '<div class="wl-segnaposto">Pulsante WhatsApp: sul sito sta fisso nell\'angolo in basso ' . ($angolo === 'sinistra' ? 'a sinistra' : 'a destra') . ($dove === 'telefono' ? ', solo sul telefono' : ($dove === 'computer' ? ', solo sul computer' : '')) . ($aperto ? '' : '. Adesso è fuori orario') . '.</div>' : '')
        . '</div>';
});

// =====================================================================================================================
// 2. Orario settimanale dei corsi
// =====================================================================================================================

function wl_ctl_corsi(): array {
    $g = array_map(fn($n) => $n, WL_GIORNI);
    $ese = [
        ['giorno' => 'lun', 'inizio' => '18:00', 'fine' => '19:00', 'corso' => 'Yoga dolce', 'insegnante' => 'Marta', 'sala' => 'Sala grande', 'livello' => 'Principianti', 'colore' => '', 'link' => ''],
        ['giorno' => 'lun', 'inizio' => '19:15', 'fine' => '20:30', 'corso' => 'Pilates', 'insegnante' => 'Luca', 'sala' => 'Sala piccola', 'livello' => 'Tutti', 'colore' => '', 'link' => ''],
        ['giorno' => 'mer', 'inizio' => '18:00', 'fine' => '19:00', 'corso' => 'Yoga dolce', 'insegnante' => 'Marta', 'sala' => 'Sala grande', 'livello' => 'Principianti', 'colore' => '', 'link' => ''],
        ['giorno' => 'mer', 'inizio' => '18:30', 'fine' => '19:30', 'corso' => 'Ginnastica posturale', 'insegnante' => 'Anna', 'sala' => 'Sala piccola', 'livello' => 'Tutti', 'colore' => '', 'link' => ''],
        ['giorno' => 'gio', 'inizio' => '20:00', 'fine' => '21:00', 'corso' => 'Pilates', 'insegnante' => 'Luca', 'sala' => 'Sala grande', 'livello' => 'Avanzato', 'colore' => '', 'link' => ''],
        ['giorno' => 'sab', 'inizio' => '10:00', 'fine' => '11:30', 'corso' => 'Yoga dolce', 'insegnante' => 'Marta', 'sala' => 'Sala grande', 'livello' => 'Tutti', 'colore' => '', 'link' => ''],
    ];
    return [
        ec('titolo', 'testo', 'Titolo', 'Orario dei corsi', 'contenuto', ['sezione' => 'Orario']),
        ec('lezioni', 'ripetitore', 'Lezioni', $ese, 'contenuto', ['sezione' => 'Orario', 'max_voci' => 40, 'titolo_voce' => 'corso', 'campi' => [
            ec('giorno', 'scelta', 'Giorno', 'lun', 'contenuto', ['opzioni' => $g]),
            ec('inizio', 'testo', 'Inizio (HH:MM)', '18:00'), ec('fine', 'testo', 'Fine (HH:MM)', '19:00'),
            ec('corso', 'testo', 'Corso', ''), ec('insegnante', 'testo', 'Insegnante (facoltativo)', ''), ec('sala', 'testo', 'Sala (facoltativa)', ''),
            ec('livello', 'testo', 'Livello (facoltativo)', ''), ec('colore', 'colore', 'Colore (vuoto: uno per corso)', ''),
            ec('link', 'testo', 'Link del corso (facoltativo)', ''),
        ], 'aiuto' => 'Una riga per lezione, fino a 40. Due lezioni alla stessa ora stanno affiancate.']),
        ec('giorni_vuoti', 'interruttore', 'Mostra anche i giorni senza lezioni', false, 'contenuto', ['sezione' => 'Orario']),
        ec('filtri', 'interruttore', 'Filtri per corso, insegnante e livello', true, 'contenuto', ['sezione' => 'Filtri', 'aiuto' => 'Funzionano anche senza JavaScript (un modulo che ricarica la pagina).']),
        ec('prenota', 'scelta', 'Pulsante Prenota', 'link', 'contenuto', ['opzioni' => ['nessuno' => 'Nessuno', 'link' => 'A una pagina (il link della lezione, oppure quello qui sotto)'], 'sezione' => 'Prenota']),
        ewx_link('prenota_link', 'Pagina per prenotare'),
        ec('prenota_testo', 'testo', 'Testo del pulsante', 'Prenota', 'contenuto', ['sezione' => 'Prenota', 'condizione' => ['prenota' => 'link']]),
        ec('stampa', 'interruttore', 'Pulsante "Stampa l\'orario"', true, 'contenuto', ['sezione' => 'Orario', 'aiuto' => 'Stampa su un foglio A4 solo la tabella, in bianco e nero leggibile.']),
        ewx_livello('h2', 'Livello del titolo'),
        ...ewx_testo_stile('titolo', 'Titolo', ' .wl-oc-titolo', '--wl-tc'),
        ...ewx_testo_stile('corso', 'Lezioni', ' .wl-oc-lezione', '--wl-lc'),
        ewx_col('griglia_colore', 'Colore delle righe della griglia', '--wl-gc', 'Griglia'),
        ewx_var('altezza_ora', 'Altezza di un\'ora', '--wl-ora', 'Griglia', ['d' => ['v' => 64, 'u' => 'px']]),
        ...ewx_riquadro_stile(' .wl-oc', 'Riquadro'),
    ];
}

/** Le lezioni valide, in ordine di giorno e ora: [giorno, inizio (minuti), fine, corso, insegnante, sala, livello, colore, link]. */
function wl_oc_lezioni(array $v): array {
    $ordine = array_flip(array_keys(WL_GIORNI));
    $out = [];
    foreach ((array)($v['lezioni'] ?? []) as $l) {
        if (!is_array($l) || !isset($ordine[$l['giorno'] ?? ''])) continue;
        $i = wl_ora((string)($l['inizio'] ?? '')); $f = wl_ora((string)($l['fine'] ?? ''));
        $corso = wl_testo($l['corso'] ?? '', 80);
        if ($i === '' || $corso === '') continue;
        $mi = (int)substr($i, 0, 2) * 60 + (int)substr($i, 3, 2);
        $mf = $f !== '' ? (int)substr($f, 0, 2) * 60 + (int)substr($f, 3, 2) : $mi + 60;
        if ($mf <= $mi) $mf = $mi + 60;
        $out[] = ['g' => (string)$l['giorno'], 'i' => $mi, 'f' => min($mf, 24 * 60), 'corso' => $corso, 'insegnante' => wl_testo($l['insegnante'] ?? '', 60), 'sala' => wl_testo($l['sala'] ?? '', 60),
            'livello' => wl_testo($l['livello'] ?? '', 40), 'colore' => function_exists('ewx_colore') ? ewx_colore((string)($l['colore'] ?? '')) : '', 'link' => editor_link_sicuro(trim((string)($l['link'] ?? '')))];
    }
    usort($out, fn($a, $b) => [$ordine[$a['g']], $a['i'], $a['corso']] <=> [$ordine[$b['g']], $b['i'], $b['corso']]);
    return $out;
}

function wl_hhmm(int $m): string {
    return sprintf('%d:%02d', intdiv($m, 60), $m % 60);
}

wl_registra('orario_corsi', 'Orario settimanale dei corsi', 'calendario', wl_ctl_corsi(), function (array $v, array $ctx): string {
    $tutte = wl_oc_lezioni($v);
    if (!$tutte) return wl_solo_editor($ctx, 'Aggiungi almeno una lezione con il giorno, l\'ora di inizio e il nome del corso.');
    $id = wl_wid($ctx);
    // I filtri: valori presi solo fra quelli che esistono nelle lezioni.
    $valori = ['corso' => [], 'insegnante' => [], 'livello' => []];
    foreach ($tutte as $l) foreach ($valori as $k => $_) if ($l[$k] !== '') $valori[$k][$l[$k]] = true;
    $scelti = [];
    foreach ($valori as $k => $vv) {
        $q = $_GET['oc_' . $k] ?? '';
        $scelti[$k] = empty($ctx['anteprima']) && ($_GET['w'] ?? '') === $id && is_string($q) && isset($vv[$q]) ? $q : '';
    }
    // Un colore per corso (dal tema) se la lezione non ne ha uno suo.
    $corsi = array_keys($valori['corso']);
    $tinta = fn(array $l) => $l['colore'] !== '' ? $l['colore'] : 'var(--wl-tinta-' . (array_search($l['corso'], $corsi, true) % 6 + 1) . ')';
    $lezioni = array_values(array_filter($tutte, function ($l) use ($scelti) { foreach ($scelti as $k => $s) if ($s !== '' && $l[$k] !== $s) return false; return true; }));
    $giorni = [];
    foreach (WL_GIORNI as $g => $nome) {
        $del = array_values(array_filter($lezioni, fn($l) => $l['g'] === $g));
        if ($del || $v['giorni_vuoti']) $giorni[$g] = $del;
    }
    $min = 24 * 60; $max = 0;
    foreach ($tutte as $l) { $min = min($min, $l['i']); $max = max($max, $l['f']); }
    $min = intdiv($min, 60) * 60; $max = (int)ceil($max / 60) * 60;
    $prenota = function (array $l) use ($v): string {
        if ($v['prenota'] !== 'link') return '';
        $u = $l['link'] !== '' ? $l['link'] : editor_link_sicuro((string)($v['prenota_link']['url'] ?? ''));
        return $u !== '' ? '<a class="wl-oc-prenota" href="' . h($u) . '"' . (!empty($v['prenota_link']['nuova']) && $l['link'] === '' ? ' target="_blank" rel="noopener"' : '') . '>' . h(trim((string)$v['prenota_testo']) ?: 'Prenota') . '<span class="wl-nascosto"> ' . h($l['corso']) . '</span></a>' : '';
    };
    $dett = fn(array $l) => implode(' · ', array_filter([$l['insegnante'], $l['sala'], $l['livello']]));
    $attr = fn(array $l) => ' data-corso="' . h($l['corso']) . '" data-insegnante="' . h($l['insegnante']) . '" data-livello="' . h($l['livello']) . '"';
    $tag = ewx_tag($v, 'h2');
    $out = '<div class="wl-oc" id="wl-' . $id . '" data-wl-oc>';
    if (trim((string)$v['titolo']) !== '') $out .= '<' . $tag . ' class="wl-oc-titolo">' . h(trim((string)$v['titolo'])) . '</' . $tag . '>';
    // Filtri: un modulo GET (funziona senza JavaScript); con JavaScript filtrano subito.
    if ($v['filtri'] && (count($valori['corso']) > 1 || count($valori['insegnante']) > 1 || count($valori['livello']) > 1)) {
        $out .= '<form class="wl-oc-filtri" method="get" action="#wl-' . $id . '"><input type="hidden" name="w" value="' . $id . '">';
        foreach (['corso' => ['Corso', 'Tutti i corsi'], 'insegnante' => ['Insegnante', 'Tutti'], 'livello' => ['Livello', 'Tutti i livelli']] as $k => [$eti, $tutti]) {
            if (count($valori[$k]) < 2) continue;
            $o = '<option value="">' . h($tutti) . '</option>';
            foreach (array_keys($valori[$k]) as $x) $o .= '<option value="' . h($x) . '"' . ($scelti[$k] === $x ? ' selected' : '') . '>' . h($x) . '</option>';
            $out .= '<label><span>' . $eti . '</span><select name="oc_' . $k . '" data-wl-oc-filtro="' . $k . '">' . $o . '</select></label>';
        }
        $out .= '<button class="btn btn-filo wl-oc-applica" type="submit">Filtra</button>' . (array_filter($scelti) ? '<a class="wl-oc-togli" href="' . h(wl_percorso($ctx)) . '#wl-' . $id . '">Togli i filtri</a>' : '') . '</form>';
    }
    if (!$giorni) {
        $out .= '<p class="wl-oc-nessuna" role="status">Nessuna lezione con questi filtri.</p>';
    } else {
        // Griglia per il computer: una colonna per giorno, le lezioni in alto quanto la loro durata; le lezioni sovrapposte affiancate.
        $ore = '';
        for ($m = $min; $m < $max; $m += 60) $ore .= '<span style="--da:' . (($m - $min) / 60) . '">' . wl_hhmm($m) . '</span>';
        $out .= '<div class="wl-oc-griglia" style="--ore:' . (($max - $min) / 60) . ';--gg:' . count($giorni) . '" aria-hidden="true"><div class="wl-oc-ore">' . $ore . '</div>';
        foreach ($giorni as $g => $del) {
            // Corsie: ogni lezione nella prima corsia libera.
            $fine = []; $corsia = [];
            foreach ($del as $n => $l) { $c = 0; while (isset($fine[$c]) && $fine[$c] > $l['i']) $c++; $fine[$c] = $l['f']; $corsia[$n] = $c; }
            $out .= '<div class="wl-oc-giorno" style="--corsie:' . max(1, count($fine)) . '"><div class="wl-oc-nome">' . h(WL_GIORNI[$g]) . '</div><div class="wl-oc-colonna">';
            foreach ($del as $n => $l) {
                $out .= '<div class="wl-oc-lezione"' . $attr($l) . ' style="--da:' . round(($l['i'] - $min) / 60, 3) . ';--durata:' . round(($l['f'] - $l['i']) / 60, 3) . ';--corsia:' . $corsia[$n] . ';--tinta:' . h($tinta($l)) . '">'
                    . '<b>' . h($l['corso']) . '</b><span class="wl-oc-ora">' . wl_hhmm($l['i']) . ' - ' . wl_hhmm($l['f']) . '</span>' . ($dett($l) !== '' ? '<span>' . h($dett($l)) . '</span>' : '') . '</div>';
            }
            $out .= '</div></div>';
        }
        $out .= '</div>';
        // Elenco per giorno: è quello che leggono il telefono, i lettori di schermo e la stampa.
        $out .= '<div class="wl-oc-elenco">';
        foreach ($giorni as $g => $del) {
            $out .= '<section class="wl-oc-di"><h3>' . h(WL_GIORNI[$g]) . '</h3>' . ($del ? '<ul>' : '<p class="wl-oc-libero">Nessuna lezione</p>');
            foreach ($del as $l) {
                $out .= '<li class="wl-oc-voce"' . $attr($l) . ' style="--tinta:' . h($tinta($l)) . '"><span class="wl-oc-ora">' . wl_hhmm($l['i']) . ' - ' . wl_hhmm($l['f']) . '</span>'
                    . '<span class="wl-oc-cosa"><b>' . h($l['corso']) . '</b>' . ($dett($l) !== '' ? '<span>' . h($dett($l)) . '</span>' : '') . '</span>' . $prenota($l) . '</li>';
            }
            $out .= ($del ? '</ul>' : '') . '</section>';
        }
        $out .= '</div>';
    }
    if ($v['stampa']) $out .= '<p class="wl-oc-azioni"><button type="button" class="btn btn-filo" data-wl-stampa hidden>' . icona_svg('stampante') . 'Stampa l\'orario</button></p>';
    return $out . '<p class="wl-oc-conta" role="status" aria-live="polite"></p></div>';
});

// =====================================================================================================================
// 3. Calendario degli eventi
// =====================================================================================================================

function wl_ctl_calendario_eventi(): array {
    $tra = date('Y-m-d', strtotime('+7 days'));
    $tra2 = date('Y-m-d', strtotime('+18 days'));
    return [
        ec('titolo', 'testo', 'Titolo', 'Calendario degli eventi', 'contenuto', ['sezione' => 'Calendario']),
        ec('fonte', 'scelta', 'Eventi da', 'addon', 'contenuto', ['opzioni' => ['addon' => 'Addon Eventi con iscrizione (quelli pubblicati)', 'qui' => 'Scritti qui sotto'], 'sezione' => 'Calendario',
            'aiuto' => 'Con l\'addon Eventi spento il widget usa quelli scritti qui sotto.']),
        ec('eventi', 'ripetitore', 'Eventi scritti qui', [
            ['titolo' => 'Serata di degustazione', 'data' => $tra . ' 20:00', 'fine' => '', 'luogo' => 'Trattoria da Anna', 'descrizione' => 'Cinque assaggi con i vini della zona.', 'link' => ''],
            ['titolo' => 'Laboratorio per bambini', 'data' => $tra2 . ' 16:30', 'fine' => '', 'luogo' => 'Bottega Rossi', 'descrizione' => '', 'link' => ''],
        ], 'contenuto', ['sezione' => 'Calendario', 'condizione' => ['fonte' => 'qui'], 'max_voci' => 40, 'titolo_voce' => 'titolo', 'campi' => [
            ec('titolo', 'testo', 'Titolo', ''), ec('data', 'testo', 'Data e ora (AAAA-MM-GG HH:MM)', ''), ec('fine', 'testo', 'Fine (AAAA-MM-GG HH:MM, facoltativa)', ''),
            ec('luogo', 'testo', 'Luogo', ''), ec('descrizione', 'testolungo', 'Descrizione breve', ''), ec('link', 'testo', 'Link (facoltativo)', ''),
        ]]),
        ec('mostra_passati', 'interruttore', 'Mostra anche gli eventi passati del mese', true, 'contenuto', ['sezione' => 'Calendario']),
        ec('aggiungi', 'interruttore', 'Pulsante "Aggiungi al calendario"', true, 'contenuto', ['sezione' => 'Calendario']),
        ec('dati_google', 'interruttore', 'Dati per Google (eventi scritti qui)', true, 'contenuto', ['sezione' => 'Calendario', 'aiuto' => 'Gli eventi dell\'addon hanno già i loro dati nelle loro pagine: qui non si ripetono.']),
        ewx_livello('h2', 'Livello del titolo'),
        ...ewx_testo_stile('titolo', 'Titolo', ' .wl-ce-titolo', '--wl-tc'),
        ewx_col('segno', 'Colore dei giorni con eventi', '--wl-ac', 'Mese'),
        ewx_col('oggi', 'Colore di oggi', '--wl-oggi', 'Mese'),
        ...ewx_testo_stile('evento', 'Eventi', ' .wl-ce-evento', '--wl-lc'),
        ...ewx_riquadro_stile(' .wl-ce', 'Riquadro'),
    ];
}

/** Gli eventi da mostrare: [titolo, ini (ts), fine, luogo, descrizione, url, ics, uid, fonte]. */
function wl_ce_eventi(array $v): array {
    $out = [];
    if ($v['fonte'] === 'addon' && wl_eventi_acceso()) {
        try {
            foreach (evi_eventi(true, false) as $e) {
                if (($e['stato'] ?? '') !== 'pubblicato' && ($e['stato'] ?? '') !== 'annullato') continue;
                $out[] = ['titolo' => (string)$e['titolo'], 'ini' => (int)$e['inizio_ts'], 'fine' => (int)($e['fine_ts'] ?? 0), 'luogo' => trim((string)$e['luogo'] . ((string)($e['indirizzo'] ?? '') !== '' ? ', ' . $e['indirizzo'] : '')),
                    'descrizione' => wl_testo(strip_tags((string)($e['descrizione'] ?? '')), 300), 'url' => (string)evi_url_evento($e), 'ics' => wl_api() . '?azione=ics&evento=' . (int)$e['id'], 'annullato' => ($e['stato'] ?? '') === 'annullato', 'fonte' => 'addon'];
            }
        } catch (Throwable $x) { error_log('locali, calendario: ' . $x->getMessage()); }
        return $out;
    }
    foreach ((array)($v['eventi'] ?? []) as $e) {
        if (!is_array($e)) continue;
        $titolo = wl_testo($e['titolo'] ?? '', 150);
        $ts = strtotime((string)($e['data'] ?? ''));
        if ($titolo === '' || !$ts || !preg_match('/^\d{4}-\d{2}-\d{2}/', (string)($e['data'] ?? ''))) continue;
        $fine = strtotime((string)($e['fine'] ?? '')) ?: 0;
        $ev = ['titolo' => $titolo, 'ini' => $ts, 'fine' => $fine > $ts ? $fine : 0, 'luogo' => wl_testo($e['luogo'] ?? '', 150), 'descrizione' => wl_testo($e['descrizione'] ?? '', 300),
            'url' => editor_link_sicuro(trim((string)($e['link'] ?? ''))), 'annullato' => false, 'fonte' => 'qui', 'ora' => preg_match('/\d{1,2}:\d{2}/', (string)$e['data']) === 1];
        [$b, $f] = wl_firma('ics', ['titolo' => $ev['titolo'], 'inizio' => $ev['ini'], 'fine' => $ev['fine'], 'luogo' => $ev['luogo'], 'descrizione' => $ev['descrizione']]);
        $ev['ics'] = wl_api() . '?' . http_build_query(['azione' => 'ics', 'cfg' => $b, 'firma' => $f]);
        $out[] = $ev;
    }
    usort($out, fn($a, $b) => $a['ini'] <=> $b['ini']);
    return $out;
}

wl_registra('calendario_eventi', 'Calendario degli eventi', 'calendario', wl_ctl_calendario_eventi(), function (array $v, array $ctx): string {
    $id = wl_wid($ctx);
    $addon = $v['fonte'] === 'addon' && wl_eventi_acceso();
    if ($v['fonte'] === 'addon' && !$addon && !empty($ctx['anteprima']) && !(array)($v['eventi'] ?? [])) return ewx_vuoto('Serve l\'addon Eventi con iscrizione (Impostazioni, Addon), oppure scegli "Scritti qui sotto".');
    $eventi = wl_ce_eventi($addon ? $v : ['fonte' => 'qui'] + $v);
    $qui = empty($ctx['anteprima']) && ($_GET['w'] ?? '') === $id;
    // Il mese: ?mese=AAAA-MM (solo per questo widget), altrimenti il mese del prossimo evento, altrimenti questo.
    $oggi = date('Y-m-d');
    $mese = null;
    if ($qui && is_string($_GET['mese'] ?? null)) $mese = wl_mese($_GET['mese']);
    if (!$mese) {
        $prossimo = null;
        foreach ($eventi as $e) if (date('Y-m-d', $e['ini']) >= $oggi) { $prossimo = $e; break; }
        $mese = wl_mese($prossimo ? date('Y-m', $prossimo['ini']) : date('Y-m'));
    }
    $chiave = $mese->format('Y-m');
    $delMese = array_values(array_filter($eventi, fn($e) => date('Y-m', $e['ini']) === $chiave && ($v['mostra_passati'] || date('Y-m-d', $e['ini']) >= $oggi)));
    $perGiorno = [];
    foreach ($delMese as $e) $perGiorno[date('Y-m-d', $e['ini'])][] = $e;
    // Il giorno scelto: ?giorno=AAAA-MM-GG di questo mese, altrimenti tutto il mese.
    $giorno = $qui && is_string($_GET['giorno'] ?? null) && ($g = wl_data($_GET['giorno'])) && $g->format('Y-m') === $chiave ? $g->format('Y-m-d') : '';
    $url = fn(array $q) => h(wl_percorso($ctx) . '?' . http_build_query($q + ['w' => $id]) . '#wl-' . $id);
    $prima = $mese->modify('-1 month'); $dopo = $mese->modify('+1 month');
    $tag = ewx_tag($v, 'h2');
    $nomeMese = ucfirst(WL_MESI[(int)$mese->format('n') - 1]) . ' ' . $mese->format('Y');
    $out = '<div class="wl-ce" id="wl-' . $id . '"' . ($addon ? ' data-pp-no' : '') . '>' . (trim((string)$v['titolo']) !== '' ? '<' . $tag . ' class="wl-ce-titolo">' . h(trim((string)$v['titolo'])) . '</' . $tag . '>' : '')
        . '<nav class="wl-ce-mesi" aria-label="Mesi"><a class="wl-ce-freccia" href="' . $url(['mese' => $prima->format('Y-m')]) . '" rel="nofollow">' . icona_svg('freccia-sinistra') . '<span class="wl-nascosto">Mese prima: </span><span>' . h(ucfirst(WL_MESI[(int)$prima->format('n') - 1])) . '</span></a>'
        . '<h3 class="wl-ce-mese" aria-live="polite">' . h($nomeMese) . '</h3>'
        . '<a class="wl-ce-freccia" href="' . $url(['mese' => $dopo->format('Y-m')]) . '" rel="nofollow"><span class="wl-nascosto">Mese dopo: </span><span>' . h(ucfirst(WL_MESI[(int)$dopo->format('n') - 1])) . '</span>' . icona_svg('freccia-destra') . '</a></nav>';
    // La griglia del mese: i giorni con eventi sono link al loro elenco.
    $out .= '<table class="wl-ce-griglia"><caption class="wl-nascosto">' . h($nomeMese) . ': i giorni con un link hanno eventi</caption><thead><tr>';
    foreach (WL_GIORNI as $nome) $out .= '<th scope="col"><abbr title="' . h($nome) . '">' . h(mb_substr($nome, 0, 3)) . '</abbr></th>';
    $out .= '</tr></thead><tbody><tr>';
    $vuoti = (int)$mese->format('N') - 1;
    $out .= str_repeat('<td></td>', $vuoti);
    $fine = (int)$mese->format('t');
    for ($d = 1; $d <= $fine; $d++) {
        $k = $mese->format('Y-m-') . sprintf('%02d', $d);
        $n = count($perGiorno[$k] ?? []);
        $cl = trim(($k === $oggi ? 'wl-oggi ' : '') . ($k < $oggi ? 'wl-passato ' : '') . ($n ? 'wl-con ' : '') . ($k === $giorno ? 'wl-scelto' : ''));
        $out .= '<td' . ($cl !== '' ? ' class="' . $cl . '"' : '') . '>' . ($n ? '<a href="' . $url(['mese' => $chiave, 'giorno' => $k]) . '" rel="nofollow" data-wl-giorno="' . $k . '"' . ($k === $giorno ? ' aria-current="date"' : '') . '><span>' . $d . '</span><span class="wl-nascosto">: ' . $n . ($n === 1 ? ' evento' : ' eventi') . '</span><i aria-hidden="true"></i></a>' : '<span' . ($k === $oggi ? ' aria-current="date"' : '') . '>' . $d . '</span>') . '</td>';
        if (((int)$vuoti + $d) % 7 === 0 && $d < $fine) $out .= '</tr><tr>';
    }
    $resto = (7 - (($vuoti + $fine) % 7)) % 7;
    $out .= str_repeat('<td></td>', $resto) . '</tr></tbody></table>';
    // L'elenco: del giorno scelto o del mese.
    $mostra = $giorno !== '' ? ($perGiorno[$giorno] ?? []) : $delMese;
    $out .= '<div class="wl-ce-elenco" data-wl-ce-elenco><h3 class="wl-ce-sotto">' . ($giorno !== '' ? h(wl_data_estesa($giorno)) . ' <a class="wl-ce-tutti" href="' . $url(['mese' => $chiave]) . '" rel="nofollow">Tutto il mese</a>' : 'Eventi di ' . h(WL_MESI[(int)$mese->format('n') - 1])) . '</h3>';
    if (!$mostra) $out .= '<p class="wl-ce-nessuno">' . ($giorno !== '' ? 'Nessun evento in questo giorno.' : 'Nessun evento in questo mese.') . '</p>';
    $ld = [];
    foreach ($mostra as $n => $e) {
        $passato = date('Y-m-d', $e['ini']) < $oggi;
        $ora = ($e['ora'] ?? true) ? ', ' . date('G:i', $e['ini']) : '';
        $out .= '<article class="wl-ce-evento' . ($passato ? ' wl-passato' : '') . ($e['annullato'] ? ' wl-annullato' : '') . '" data-giorno="' . date('Y-m-d', $e['ini']) . '">'
            . '<p class="wl-ce-quando"><time datetime="' . date('c', $e['ini']) . '">' . h(wl_data_estesa(date('Y-m-d', $e['ini']), false) . $ora) . '</time>' . ($passato ? ' <span class="wl-etichetta">Passato</span>' : '') . ($e['annullato'] ? ' <span class="wl-etichetta wl-no">Annullato</span>' : '') . '</p>'
            . '<h4>' . ($e['url'] !== '' ? '<a href="' . h($e['url']) . '">' . h($e['titolo']) . '</a>' : h($e['titolo'])) . '</h4>'
            . ($e['luogo'] !== '' ? '<p class="wl-ce-luogo">' . icona_svg('pin') . h($e['luogo']) . '</p>' : '')
            . ($e['descrizione'] !== '' ? '<p>' . h($e['descrizione']) . '</p>' : '')
            . ($v['aggiungi'] && !$passato && !$e['annullato'] ? wl_aggiungi_calendario($e['ics'], ['titolo' => $e['titolo'], 'inizio' => $e['ini'], 'fine' => $e['fine'], 'luogo' => $e['luogo'], 'descrizione' => $e['descrizione']], $id . $n) : '')
            . '</article>';
        // Dati per Google: solo gli eventi scritti qui, nella stessa forma del widget Eventi (due nodi uguali si uniscono, mai doppi).
        if ($e['fonte'] === 'qui' && !$passato) {
            $luogo = $e['luogo'] !== '' ? $e['luogo'] : (string)cms_impostazione('sito_nome', CMS_NOME);
            $nodo = ['@type' => 'Event', 'name' => $e['titolo'], 'startDate' => ($e['ora'] ?? true) ? date('Y-m-d\TH:i', $e['ini']) : date('Y-m-d', $e['ini']), 'eventStatus' => 'https://schema.org/EventScheduled',
                'location' => ['@type' => 'Place', 'name' => $luogo, 'address' => $luogo]];
            if ($e['descrizione'] !== '') $nodo['description'] = $e['descrizione'];
            if (function_exists('seo_jsonld_id')) $nodo['organizer'] = ['@id' => seo_jsonld_id('servizio')];
            $ld[] = $nodo;
        }
    }
    $out .= '</div>';
    if ($v['dati_google'] && $ld && empty($ctx['anteprima']) && $giorno === '' && !$qui) {
        $out .= '<script type="application/ld+json"' . (function_exists('sito_jsonld_unisci') ? ' data-pl-grafo' : '') . '>' . json_encode(['@context' => 'https://schema.org', '@graph' => $ld], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
    }
    if ($addon && function_exists('pp_scade')) pp_scade(time() + 600);
    return $out . '</div>';
});

// =====================================================================================================================
// 4. Arriviamo da te?
// =====================================================================================================================

function wl_ctl_arriviamo(): array {
    return [
        ec('titolo', 'testo', 'Titolo', 'Arriviamo da te?', 'contenuto', ['sezione' => 'Domanda']),
        ec('intro', 'testo', 'Testo sopra', 'Scrivi il CAP o il comune: ti diciamo subito se ci arriviamo.', 'contenuto', ['sezione' => 'Domanda']),
        ec('etichetta', 'testo', 'Etichetta del campo', 'CAP o comune', 'contenuto', ['sezione' => 'Domanda']),
        ec('pulsante', 'testo', 'Testo del pulsante', 'Controlla', 'contenuto', ['sezione' => 'Domanda']),
        ec('zone', 'ripetitore', 'Zone servite', [
            ['nome' => 'In città', 'voci' => '40121, 40122, 40123, 40124, 40125, Bologna', 'esito' => 'si', 'testo' => 'Sì, arriviamo da te.', 'costo' => 'Consegna gratuita'],
            ['nome' => 'Prima cintura', 'voci' => 'Casalecchio di Reno, San Lazzaro di Savena, 40033, 40068', 'esito' => 'si', 'testo' => 'Sì, arriviamo da te.', 'costo' => 'Consegna 3 euro'],
            ['nome' => 'Su richiesta', 'voci' => '401*', 'esito' => 'forse', 'testo' => 'Forse: dipende dal giorno. Scrivici e ti diciamo.', 'costo' => ''],
        ], 'contenuto', ['sezione' => 'Zone', 'max_voci' => 30, 'titolo_voce' => 'nome', 'campi' => [
            ec('nome', 'testo', 'Nome della zona', ''),
            ec('voci', 'testolungo', 'CAP e comuni, separati da una virgola', '', 'contenuto', ['aiuto' => 'Un prefisso con l\'asterisco (401*) vale tutti i CAP che cominciano così.']),
            ec('esito', 'scelta', 'Risposta', 'si', 'contenuto', ['opzioni' => ['si' => 'Sì', 'forse' => 'Forse (su richiesta)']]),
            ec('testo', 'testo', 'Testo della risposta', ''),
            ec('costo', 'testo', 'Costo o nota (facoltativo)', ''),
        ]]),
        ec('dal_sito', 'interruttore', 'Aggiungi le zone delle sedi e delle pagine per zona', false, 'contenuto', ['sezione' => 'Zone', 'aiuto' => 'Le città e le zone servite scritte in SEO e AEO, Sedi e Zone rispondono "Sì".']),
        ec('testo_si', 'testo', 'Testo per un sì (zone del sito)', 'Sì, arriviamo da te.', 'contenuto', ['sezione' => 'Risposte']),
        ec('testo_no', 'testo', 'Testo per un no', 'Per ora non arriviamo lì. Scrivici lo stesso: se siamo in tanti, ci pensiamo.', 'contenuto', ['sezione' => 'Risposte']),
        ewx_link('passo_si', 'Prossimo passo dopo un sì (link)'),
        ec('passo_si_testo', 'testo', 'Testo del pulsante dopo un sì', 'Ordina adesso', 'contenuto', ['sezione' => 'Risposte']),
        ewx_link('passo_no', 'Prossimo passo dopo un forse o un no (link)'),
        ec('passo_no_testo', 'testo', 'Testo del pulsante dopo un forse o un no', 'Scrivici', 'contenuto', ['sezione' => 'Risposte']),
        ewx_livello('h3', 'Livello del titolo'),
        ...ewx_testo_stile('titolo', 'Titolo', ' .wl-cap-titolo', '--wl-tc'),
        ewx_col('si_colore', 'Colore del sì', '--wl-si', 'Risposte'),
        ewx_col('forse_colore', 'Colore del forse', '--wl-forse', 'Risposte'),
        ewx_col('no_colore', 'Colore del no', '--wl-no', 'Risposte'),
        ...ewx_riquadro_stile(' .wl-cap', 'Riquadro'),
    ];
}

wl_registra('arriviamo', 'Arriviamo da te?', 'pin', wl_ctl_arriviamo(), function (array $v, array $ctx): string {
    if (!empty($v['dal_sito']) && !function_exists('zone_tutte') && is_file(__DIR__ . '/zone.php')) require_once __DIR__ . '/zone.php';
    $id = wl_wid($ctx);
    if (!wl_cap_zone($v)) return wl_solo_editor($ctx, 'Scrivi almeno una zona con i suoi CAP o comuni.');
    $q = empty($ctx['anteprima']) && ($_GET['w'] ?? '') === $id && is_string($_GET['cap'] ?? null) ? wl_testo($_GET['cap'], 60) : '';
    [$esito, $zona] = $q !== '' ? wl_cap_cerca($v, $q) : ['vuoto', null];
    if ($q !== '' && in_array($esito, ['si', 'forse', 'no'], true)) wl_cap_conta($q, $esito);
    $tag = ewx_tag($v, 'h3');
    $out = '<div class="wl-cap" id="wl-' . $id . '"' . ($q !== '' ? ' data-pp-no' : '') . '>' . (trim((string)$v['titolo']) !== '' ? '<' . $tag . ' class="wl-cap-titolo">' . h(trim((string)$v['titolo'])) . '</' . $tag . '>' : '')
        . (trim((string)$v['intro']) !== '' ? '<p class="wl-cap-intro">' . h(trim((string)$v['intro'])) . '</p>' : '')
        . '<form class="wl-cap-modulo" method="get" action="#wl-' . $id . '" role="search"><input type="hidden" name="w" value="' . $id . '">'
        . '<label for="wl-cap-' . $id . '">' . h(trim((string)$v['etichetta']) ?: 'CAP o comune') . '</label>'
        . '<div class="wl-cap-riga"><input id="wl-cap-' . $id . '" type="text" name="cap" value="' . h($q) . '" maxlength="60" autocomplete="postal-code" inputmode="text" required>'
        . '<button class="btn btn-viola" type="submit">' . h(trim((string)$v['pulsante']) ?: 'Controlla') . '</button></div></form>';
    $out .= '<div class="wl-cap-risposta" aria-live="polite">';
    if ($esito === 'errore') {
        $out .= '<p class="wl-cap-esito wl-cap-errore" role="alert">Scrivi un CAP (cinque cifre) o il nome del comune.</p>';
    } elseif ($esito !== 'vuoto') {
        $testo = $esito === 'no' ? (string)$v['testo_no'] : ((string)($zona['testo'] ?? '') !== '' ? (string)$zona['testo'] : ($esito === 'si' ? (string)$v['testo_si'] : 'Forse: scrivici e ti diciamo.'));
        $ic = ['si' => 'spunta-cerchio', 'forse' => 'info', 'no' => 'croce-cerchio'][$esito];
        $link = $esito === 'si' ? $v['passo_si'] : $v['passo_no'];
        $url = editor_link_sicuro((string)($link['url'] ?? ''));
        $eti = $esito === 'si' ? (trim((string)$v['passo_si_testo']) ?: 'Ordina adesso') : (trim((string)$v['passo_no_testo']) ?: 'Scrivici');
        $out .= '<div class="wl-cap-esito wl-cap-' . $esito . '" role="status">' . icona_svg($ic)
            . '<div><p class="wl-cap-frase"><b>' . h(['si' => 'Sì', 'forse' => 'Forse', 'no' => 'No'][$esito]) . '</b> <span class="wl-cap-dove">(' . h($q) . ($zona && $zona['zona'] !== '' ? ', ' . h($zona['zona']) : '') . ')</span></p>'
            . '<p>' . h($testo) . '</p>' . ($zona && trim((string)$zona['costo']) !== '' ? '<p class="wl-cap-costo">' . h(trim((string)$zona['costo'])) . '</p>' : '')
            . ($url !== '' ? '<a class="btn ' . ($esito === 'si' ? 'btn-viola' : 'btn-filo') . '" href="' . h($url) . '"' . (!empty($link['nuova']) ? ' target="_blank" rel="noopener"' : '') . '>' . h($eti) . '</a>' : '') . '</div></div>';
    } elseif (!empty($ctx['anteprima'])) {
        $out .= '<p class="wl-segnaposto">La risposta (sì, forse o no) compare qui sotto, con il costo della zona e il pulsante del passo dopo.</p>';
    }
    return $out . '</div></div>';
});

// =====================================================================================================================
// 5. Zona servita
// =====================================================================================================================

function wl_ctl_zona(): array {
    return [
        ec('titolo', 'testo', 'Titolo', 'Dove lavoriamo', 'contenuto', ['sezione' => 'Zona']),
        ec('sede', 'scelta', 'Centro: la sede', 'principale', 'contenuto', ['opzioni' => (function_exists('sedi_opzioni_widget') ? ['' => 'Nessuna: scrivo il nome qui sotto'] + sedi_opzioni_widget(false) : ['' => 'Nessuna']), 'accetta' => '/^[a-z0-9][a-z0-9-]{0,59}$/', 'sezione' => 'Zona']),
        ec('centro', 'testo', 'Nome del centro', 'Bologna', 'contenuto', ['sezione' => 'Zona', 'condizione' => ['sede' => '']]),
        ec('raggio', 'numero', 'Raggio (km)', 25, 'contenuto', ['min' => 1, 'max' => 500, 'sezione' => 'Zona']),
        ec('comuni', 'testolungo', 'Comuni o quartieri serviti (uno per riga o separati da una virgola)', "Casalecchio di Reno\nSan Lazzaro di Savena\nCastel Maggiore\nZola Predosa\nCastenaso\nAnzola dell'Emilia", 'contenuto', ['sezione' => 'Zona',
            'aiuto' => 'Vuoto: le zone servite della sede. Fino a 24 nomi nel disegno, tutti nell\'elenco sotto.']),
        ec('testo', 'testolungo', 'Testo sotto', 'Arriviamo entro 25 km dal centro. Fuori zona? Chiedici lo stesso.', 'contenuto', ['sezione' => 'Zona']),
        ec('mappa_vera', 'interruttore', 'Pulsante per vedere la mappa vera', true, 'contenuto', ['sezione' => 'Mappa', 'aiuto' => 'La mappa di OpenStreetMap si carica solo quando la persona la chiede con il pulsante: prima nessun servizio esterno viene contattato. Serve una sede con le coordinate.']),
        ewx_livello('h3', 'Livello del titolo'),
        ...ewx_testo_stile('titolo', 'Titolo', ' .wl-zona-titolo', '--wl-tc'),
        ewx_col('cerchio', 'Colore del cerchio', '--wl-ac', 'Disegno'),
        ewx_col('nomi', 'Colore dei nomi', '--wl-lc', 'Disegno'),
        ewx_var('larghezza_disegno', 'Larghezza massima del disegno', '--wl-zl', 'Disegno', ['d' => ['v' => 460, 'u' => 'px']]),
        ...ewx_riquadro_stile(' .wl-zona', 'Riquadro'),
    ];
}

wl_registra('zona_servita', 'Zona servita', 'mappa', wl_ctl_zona(), function (array $v, array $ctx): string {
    $sede = function_exists('sedi_per_widget') ? sedi_per_widget($v['sede'] ?? '') : null;
    $centro = $sede ? ($sede['citta'] !== '' ? $sede['citta'] : $sede['nome']) : wl_testo($v['centro'] ?? '', 60);
    $nomi = [];
    foreach (preg_split('/\r\n|\r|\n|,/', (string)$v['comuni']) as $n) { $n = wl_testo($n, 40); if ($n !== '' && !in_array($n, $nomi, true)) $nomi[] = $n; }
    if (!$nomi && $sede) foreach ($sede['zona'] as $z) { $z = wl_testo($z, 40); if ($z !== '') $nomi[] = $z; }
    $nomi = array_slice($nomi, 0, 60);
    if ($centro === '' && !$nomi) return wl_solo_editor($ctx, 'Scegli la sede o scrivi il nome del centro, e i comuni serviti.');
    $km = max(1, min(500, (int)$v['raggio']));
    $id = wl_wid($ctx);
    // Il disegno: un cerchio con la sede al centro e i nomi intorno, a giro (schema, non una mappa: niente servizi esterni).
    $n = min(24, count($nomi));
    $svg = '<svg class="wl-zona-svg" viewBox="0 0 400 400" role="img" aria-labelledby="wl-zona-d-' . $id . '"><title id="wl-zona-d-' . $id . '">' . h('Zona servita: ' . $km . ' km intorno a ' . ($centro ?: 'la sede') . ($n ? ', con ' . implode(', ', array_slice($nomi, 0, $n)) : '')) . '</title>'
        . '<circle class="wl-zona-alone" cx="200" cy="200" r="170"/><circle class="wl-zona-cerchio" cx="200" cy="200" r="150"/><circle class="wl-zona-dentro" cx="200" cy="200" r="80"/>';
    for ($i = 0; $i < $n; $i++) {
        $ang = -M_PI / 2 + $i * 2 * M_PI / max(1, $n);
        $r = $i % 2 ? 112 : 140;
        $x = 200 + cos($ang) * $r; $y = 200 + sin($ang) * $r;
        $anc = abs(cos($ang)) < 0.3 ? 'middle' : (cos($ang) > 0 ? 'start' : 'end');
        $svg .= '<circle class="wl-zona-punto" cx="' . round($x, 1) . '" cy="' . round($y, 1) . '" r="3.5"/><text x="' . round($x + (cos($ang) > 0.3 ? 7 : (cos($ang) < -0.3 ? -7 : 0)), 1) . '" y="' . round($y + (abs(cos($ang)) < 0.3 ? ($y < 200 ? -8 : 16) : 4), 1) . '" text-anchor="' . $anc . '">' . h(mb_strimwidth($nomi[$i], 0, 22, '...')) . '</text>';
    }
    $svg .= '<g class="wl-zona-sede"><path d="M200 168c-11 0-20 9-20 20 0 15 20 32 20 32s20-17 20-32c0-11-9-20-20-20z"/><circle cx="200" cy="188" r="7"/></g>'
        . '<text class="wl-zona-centro" x="200" y="244" text-anchor="middle">' . h(mb_strimwidth($centro, 0, 28, '...')) . '</text>'
        . '<text class="wl-zona-km" x="200" y="392" text-anchor="middle">' . h($km . ' km') . '</text></svg>';
    $tag = ewx_tag($v, 'h3');
    $out = '<div class="wl-zona" id="wl-' . $id . '">' . (trim((string)$v['titolo']) !== '' ? '<' . $tag . ' class="wl-zona-titolo">' . h(trim((string)$v['titolo'])) . '</' . $tag . '>' : '')
        . '<div class="wl-zona-corpo"><div class="wl-zona-disegno">' . $svg . '</div><div class="wl-zona-testi">'
        . '<p class="wl-zona-raggio">' . icona_svg('pin') . '<span>' . h('Entro ' . $km . ' km da ' . ($centro ?: 'noi')) . '</span></p>'
        . ($nomi ? '<ul class="wl-zona-comuni">' . implode('', array_map(fn($x) => '<li>' . h($x) . '</li>', $nomi)) . '</ul>' : '')
        . (trim((string)$v['testo']) !== '' ? '<p class="wl-zona-testo">' . nl2br(h(trim((string)$v['testo'])), false) . '</p>' : '') . '</div></div>';
    // La mappa vera solo su richiesta, come il widget Mappa: prima del clic nessuna richiesta a server di altri.
    if ($v['mappa_vera'] && $sede && function_exists('sedi_ha_coordinate') && sedi_ha_coordinate($sede)) {
        $lat = (float)$sede['lat']; $lng = (float)$sede['lng'];
        $dlat = $km / 111; $dlng = $km / max(1, 111 * cos(deg2rad($lat)));
        $src = 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode(round($lng - $dlng, 5) . ',' . round($lat - $dlat, 5) . ',' . round($lng + $dlng, 5) . ',' . round($lat + $dlat, 5)) . '&layer=mapnik&marker=' . rawurlencode($lat . ',' . $lng);
        $out .= '<div class="ew-mappa wl-zona-mappa" data-src="' . h($src) . '" data-titolo="' . h('Mappa della zona intorno a ' . $centro) . '"><button type="button" class="ew-mappa-avvia" data-ew-mappa>' . icona_svg('mappa') . '<span>Mostra la mappa vera</span><small>Si carica da OpenStreetMap solo se la chiedi.</small></button></div>';
    }
    return $out . '</div>';
}, true);

require_once __DIR__ . '/editor-widget-locali-b.php';
