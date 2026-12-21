<?php
/**
 * Addon CRM (2.54.0): le pagine dell'area dei commerciali fuori dal pannello (includes/area.php fa l'accesso, la sessione, il
 * vestito e lo smistamento). Ogni pagina usa le funzioni del CRM di sempre (crm_compiti, crm_compito_salva, crm_persona,
 * crm_email_manda, crm_trattativa_sposta, crm_preventivo_*...): i permessi sono i loro (crm_sql_miei: il commerciale vede e
 * tocca solo i suoi, e quelli di nessuno se l'amministratore lo permette; un id di un altro è 404). Ogni POST torna con un
 * 303 a una pagina dell'area. Tutto quello che si mostra passa da h(). Manuale tecnico, capitolo 61.21.
 */

// ------------------------------------------------------------ Pezzi comuni

/** Il nome di una persona (nome e cognome, o l'email). */
function crm_area_nome(array $r): string {
    $n = trim(crm_vedi(($r['nome'] ?? '') . ' ' . ($r['cognome'] ?? '')));
    return $n !== '' ? $n : (string)($r['email'] ?? '');
}

/** Un momento in parole brevi: "oggi alle 09:30", "domani alle 10:00", "lunedì 7 dicembre alle 09:00". */
function crm_area_quando(?string $d): string {
    if (!$d) return 'senza data';
    $ts = strtotime($d);
    if (!$ts) return '';
    $g = date('Y-m-d', $ts);
    $ora = ' alle ' . date('H:i', $ts);
    if ($g === date('Y-m-d')) return 'oggi' . $ora;
    if ($g === date('Y-m-d', strtotime('+1 day'))) return 'domani' . $ora;
    if ($g === date('Y-m-d', strtotime('-1 day'))) return 'ieri' . $ora;
    return crm_giorno_testo($g, date('Y', $ts) !== date('Y')) . $ora;
}

/** Un indirizzo di ritorno dopo un POST: solo pagine dell'area. */
function crm_area_ritorno($v, string $altrimenti): string {
    $s = is_string($v) ? $v : '';
    $b = crm_area_url();
    return str_starts_with($s, $b) && !str_contains($s, '//') && !str_contains($s, '..') && preg_match('~^[A-Za-z0-9/_?=&.%#-]{1,300}$~', $s) ? $s : $altrimenti;
}

/** Il numero per WhatsApp (solo cifre, con il prefisso dell'Italia se manca): '' se non sembra un numero. */
function crm_area_whatsapp(string $tel): string {
    $t = trim($tel);
    $c = preg_replace('/\D/', '', $t) ?? '';
    if (strlen($c) < 6) return '';
    if (str_starts_with($t, '+')) return $c;
    if (str_starts_with($c, '00')) return substr($c, 2);
    if (str_starts_with($c, '39') && strlen($c) >= 11) return $c;
    return '39' . $c;
}

/** Il numero per il link tel: (cifre e il + davanti). */
function crm_area_tel(string $tel): string {
    return preg_replace('/[^0-9+]/', '', $tel) ?? '';
}

/** Una tendina da un array [valore => testo]. */
function crm_area_tendina(string $nome, string $etichetta, array $voci, $scelto, string $id = '', string $aiuto = ''): string {
    $id = $id !== '' ? $id : 'ca-' . $nome;
    $o = '';
    foreach ($voci as $k => $v) $o .= '<option value="' . h((string)$k) . '"' . ((string)$k === (string)$scelto ? ' selected' : '') . '>' . h((string)$v) . '</option>';
    return '<div class="ca-campo"><label for="' . h($id) . '">' . h($etichetta) . '</label><select id="' . h($id) . '" name="' . h($nome) . '"' . ($aiuto !== '' ? ' aria-describedby="' . h($id) . '-aiuto"' : '') . '>' . $o . '</select>'
        . ($aiuto !== '' ? '<p class="ca-aiuto" id="' . h($id) . '-aiuto">' . h($aiuto) . '</p>' : '') . '</div>';
}

function crm_area_testo_lungo(string $nome, string $etichetta, string $valore = '', string $extra = '', string $id = '', string $aiuto = ''): string {
    $id = $id !== '' ? $id : 'ca-' . $nome;
    return '<div class="ca-campo"><label for="' . h($id) . '">' . h($etichetta) . '</label><textarea id="' . h($id) . '" name="' . h($nome) . '"' . ($aiuto !== '' ? ' aria-describedby="' . h($id) . '-aiuto"' : '') . ($extra !== '' ? ' ' . $extra : '') . '>' . h($valore) . '</textarea>'
        . ($aiuto !== '' ? '<p class="ca-aiuto" id="' . h($id) . '-aiuto">' . h($aiuto) . '</p>' : '') . '</div>';
}

/** Un modulo con solo un pulsante (azione POST). */
function crm_area_pulsante(string $azione, string $testo, array $campi = [], string $classe = 'ca-btn', string $dove = '', string $extra = ''): string {
    $h = '<form method="post" action="' . h($dove !== '' ? $dove : (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH)) . '" class="ca-in-linea">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="' . h($azione) . '">';
    foreach ($campi as $k => $v) $h .= '<input type="hidden" name="' . h((string)$k) . '" value="' . h((string)$v) . '">';
    return $h . '<button type="submit" class="' . h($classe) . '"' . ($extra !== '' ? ' ' . $extra : '') . '>' . h($testo) . '</button></form>';
}

/** Il riquadro vuoto con la mossa successiva. */
function crm_area_vuoto(string $testo): string {
    return '<p class="ca-vuoto">' . $testo . '</p>';
}

/** La riga di un'attività: tipo, cosa, con chi, quando, e i pulsanti (Fatto con un tocco, A domani, Scegli la data). */
function crm_area_riga_attivita(array $c, string $ritorno): string {
    $id = (int)$c['id'];
    $scaduta = !$c['fatto_at'] && $c['scadenza'] && substr((string)$c['scadenza'], 0, 10) < date('Y-m-d');
    $chi = crm_area_nome($c);
    $h = '<li class="ca-att' . ($scaduta ? ' ca-scaduta' : '') . ($c['fatto_at'] ? ' ca-fatta' : '') . '" id="ca-att-' . $id . '" data-attivita="' . $id . '">'
        . '<div class="ca-att-testa"><span class="ca-tipo ca-tipo-' . h((string)$c['tipo']) . '">' . h(CRM_TIPI_COMPITO[$c['tipo']] ?? 'Attività') . '</span>'
        . '<a class="ca-att-titolo" href="' . h(crm_area_url('attivita/' . $id . '/')) . '">' . h(crm_vedi($c['titolo'])) . '</a></div>'
        . '<p class="ca-att-dati">';
    if ($chi !== '' && (int)$c['contatto_id']) $h .= '<a href="' . h(crm_area_url('contatti/' . (int)$c['contatto_id'] . '/')) . '">' . h($chi) . '</a>' . (!empty($c['azienda']) ? ' <span class="ca-muto">(' . h(crm_vedi($c['azienda'])) . ')</span>' : '') . ' &middot; ';
    $h .= '<span class="ca-quando">' . ($scaduta ? '<b>Scaduta:</b> ' : '') . h(crm_area_quando($c['scadenza'])) . '</span>';
    if ($c['fatto_at']) $h .= ' &middot; <span class="ca-esito"><span aria-hidden="true">&#10003;</span> ' . h(crm_esito_testo((string)$c['esito'])) . '</span>';
    $h .= '</p>';
    if (!$c['fatto_at']) {
        $dove = crm_area_url('attivita/');
        $base = ['id' => $id, 'ritorno' => $ritorno];
        $o = '';
        foreach (CRM_ESITI as $k => $e) $o .= '<option value="' . $k . '">' . h($e[1]) . '</option>';
        $h .= '<div class="ca-att-azioni">' . crm_area_pulsante('fatto', 'Fatto', $base + ['esito' => 1], 'ca-btn ca-btn-fatto', $dove, 'aria-label="Fatto: ' . h(crm_vedi($c['titolo'])) . '"')
            . crm_area_pulsante('domani', 'A domani', $base, 'ca-btn ca-btn-secondario', $dove, 'aria-label="Sposta a domani: ' . h(crm_vedi($c['titolo'])) . '"')
            . '<details class="ca-altro"><summary>Altro</summary>'
            . '<form method="post" action="' . h($dove) . '" class="ca-modulo ca-modulo-stretto">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="fatto"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="ritorno" value="' . h($ritorno) . '">'
            . '<div class="ca-campo"><label for="ca-es-' . $id . '">Com\'è andata</label><select id="ca-es-' . $id . '" name="esito">' . $o . '</select></div>'
            . crm_area_campo('nota', 'Nota (facoltativa)', 'text', '', 'off', 'maxlength="2000"', '', 'ca-nt-' . $id)
            . '<button type="submit" class="ca-btn">Fatto, con questo esito</button></form>'
            . '<form method="post" action="' . h($dove) . '" class="ca-modulo ca-modulo-stretto">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="data"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="ritorno" value="' . h($ritorno) . '">'
            . '<div class="ca-due">' . crm_area_campo('giorno', 'Nuovo giorno', 'date', $c['scadenza'] ? substr((string)$c['scadenza'], 0, 10) : date('Y-m-d'), 'off', 'required', '', 'ca-gg-' . $id)
            . crm_area_campo('ora', 'Ora', 'time', $c['scadenza'] ? substr((string)$c['scadenza'], 11, 5) : '09:00', 'off', '', '', 'ca-or-' . $id) . '</div>'
            . '<button type="submit" class="ca-btn ca-btn-secondario">Sposta</button></form></details></div>';
    }
    return $h . '</li>';
}

/** Le attività che l'utente può spostare o chiudere: le azioni dei pulsanti delle righe (POST a /crm/attivita/). */
function crm_area_attivita_azione(string $azione, int $id): string {
    $c = crm_compito($id);
    if (!$c) return '404';
    switch ($azione) {
        case 'fatto': crm_compito_chiudi($id, crm_intero($_POST['esito'] ?? 1), is_string($_POST['nota'] ?? null) ? $_POST['nota'] : ''); return 'Fatto: «' . crm_vedi($c['titolo']) . '».';
        case 'domani':
            $parte = $c['scadenza'] && substr((string)$c['scadenza'], 0, 10) >= date('Y-m-d') ? strtotime(substr((string)$c['scadenza'], 0, 10) . ' 12:00:00') : time();
            crm_area_attivita_data($c, date('Y-m-d', strtotime('+1 day', $parte)), '');
            return 'Spostata a ' . crm_area_quando(crm_compito($id)['scadenza']) . '.';
        case 'data':
            $g = crm_data_valida($_POST['giorno'] ?? '');
            if (!$g) throw new InvalidArgumentException('scegli un giorno valido.');
            crm_area_attivita_data($c, $g, is_string($_POST['ora'] ?? null) ? $_POST['ora'] : '');
            return 'Spostata a ' . crm_area_quando(crm_compito($id)['scadenza']) . '.';
        case 'riapri': crm_compito_riapri($id); return 'Attività riaperta.';
        case 'elimina': crm_compito_elimina($id); return 'Attività eliminata.';
    }
    throw new InvalidArgumentException('azione sconosciuta.');
}

/** Sposta un'attività a un altro giorno (e ora): crm_compito_salva() con gli altri dati come sono. */
function crm_area_attivita_data(array $c, string $giorno, string $ora): void {
    $ora = crm_ora_valida($ora) ?: ($c['scadenza'] ? substr((string)$c['scadenza'], 11, 5) : '09:00');
    crm_compito_salva((int)$c['id'], ['tipo' => $c['tipo'], 'titolo' => crm_vedi($c['titolo']), 'contatto_id' => (int)$c['contatto_id'], 'azienda_id' => (int)$c['azienda_id'],
        'trattativa_id' => (int)$c['trattativa_id'], 'commerciale_id' => (int)$c['commerciale_id'], 'note' => crm_vedi((string)$c['note']), 'durata' => (int)$c['durata'],
        'luogo' => crm_vedi((string)$c['luogo']), 'promemoria_min' => (int)$c['promemoria_min'], 'scadenza' => $giorno, 'ora' => $ora]);
}

/** Le voci di una persona scelte fra i miei contatti (gli ultimi aggiornati) più quella già scelta. */
function crm_area_persone_voci(int $scelta, array $pre = []): array {
    $v = [0 => 'Nessuna'];
    foreach (crm_persone_elenco(['pagina' => 1])['righe'] as $p) $v[(int)$p['id']] = crm_area_nome($p) . ' (' . $p['email'] . ')';
    if ($scelta && !isset($v[$scelta]) && $pre) $v[$scelta] = crm_area_nome($pre);
    return $v;
}

// ------------------------------------------------------------ Oggi

function crm_area_oggi(array $u): never {
    $n = crm_numeri();
    $att = crm_compiti(['vista' => 'oggi', 'miei' => true, 'quanti' => 200]);
    $risp = crm_email_da_leggere(20);
    $st = db()->prepare('SELECT t.*, i.email, i.nome, i.cognome FROM ' . tbl('crm_trattative') . ' t LEFT JOIN ' . tbl('newsletter_iscritti') . ' i ON i.id = t.contatto_id WHERE t.chiusa_at IS NULL AND ' . crm_sql_miei('t.commerciale_id') . ' ORDER BY t.chiusura IS NULL, t.chiusura, t.aggiornato DESC LIMIT 8');
    $st->execute();
    $tratt = $st->fetchAll();
    $nome = trim((string)($u['display_name'] ?: $u['username']));
    $ora = (int)date('G');
    // 2.55.0: il giorno in alto (l'occhiello) e la parte in evidenza del titolo in <em> (in Cosmo sfumata, come le aperture).
    $quante = (int)$n['oggi'];
    $c = '<div class="ca-oggi-testa"><p class="ca-occhiello">' . h(ucfirst(crm_giorno_testo(date('Y-m-d')))) . '</p>'
        . '<h1 class="ca-titolo ca-titolo-grande">' . h(($ora < 13 ? 'Buongiorno' : ($ora < 18 ? 'Buon pomeriggio' : 'Buonasera')) . ', ' . $nome)
        . '<span class="ca-titolo-coda">, oggi ' . ($quante ? 'hai <em>' . $quante . ' attività</em>' : '<em>niente in agenda</em>') . '</span></h1></div>'
        . '<ul class="ca-numeri" aria-label="I tuoi numeri"><li><b>' . (int)$n['oggi'] . '</b> di oggi</li><li class="' . ($n['scaduti'] ? 'ca-rosso' : '') . '"><b>' . (int)$n['scaduti'] . '</b> scadute</li><li><b>' . (int)$n['aperte'] . '</b> trattative aperte</li><li><b>' . h(number_format($n['valore'], 0, ',', '.')) . '</b> euro in trattativa</li></ul>';
    $c .= '<section class="ca-riquadro" id="ca-oggi"><h2>Da fare oggi</h2>';
    $c .= $att ? '<ul class="ca-lista-att">' . implode('', array_map(fn($x) => crm_area_riga_attivita($x, crm_area_url()), $att)) . '</ul>'
        : crm_area_vuoto('Niente da fare per oggi. Un\'attività nuova la crei con il pulsante qui sotto, oppure dalla scheda di un contatto.');
    $c .= '<p class="ca-azioni"><a class="ca-btn" href="' . h(crm_area_url('attivita/nuova/')) . '">+ Nuova attività</a> <a class="ca-btn ca-btn-secondario" href="' . h(crm_area_url('contatti/nuovo/')) . '">+ Nuovo contatto</a></p></section>';
    if ($risp) {
        $c .= '<section class="ca-riquadro" id="ca-risposte"><h2>Risposte da leggere <span class="ca-conta">' . count($risp) . '</span></h2><ul class="ca-lista">';
        foreach ($risp as $e) $c .= '<li><a href="' . h(crm_area_url('contatti/' . (int)$e['contatto_id'] . '/')) . '#ca-email-' . (int)$e['id'] . '"><b>' . h(crm_area_nome($e)) . '</b>: ' . h($e['oggetto'] !== '' ? (string)$e['oggetto'] : '(senza oggetto)') . '</a> <span class="ca-muto">' . h(crm_area_quando((string)$e['quando'])) . '</span></li>';
        $c .= '</ul></section>';
    }
    if (crm_statistiche_accese() && crm_imp()['riconosci']) $c .= '<section class="ca-riquadro" id="ca-adesso" aria-live="polite" data-ca-adesso="' . h(crm_area_url('adesso/')) . '">' . crm_area_adesso_html() . '</section>';
    $c .= '<section class="ca-riquadro" id="ca-trattative-oggi"><h2>Trattative da seguire</h2>';
    if (!$tratt) $c .= crm_area_vuoto('Nessuna trattativa aperta. Una trattativa nuova si apre dalla scheda di un contatto.');
    else {
        $c .= '<ul class="ca-lista">';
        foreach ($tratt as $t) {
            $presto = $t['chiusura'] && (string)$t['chiusura'] <= date('Y-m-d', strtotime('+14 day'));
            $c .= '<li><a href="' . h(crm_area_url('trattative/' . (int)$t['id'] . '/')) . '"><b>' . h(crm_vedi($t['titolo'])) . '</b></a> <span class="ca-muto">' . h(crm_area_nome($t)) . ' &middot; ' . h(crm_fase_nome((int)$t['fase_id']))
                . ($t['valore'] !== null ? ' &middot; ' . h(crm_euro_testo($t['valore'])) : '') . '</span>' . ($t['chiusura'] ? ' <span class="' . ($presto ? 'ca-etichetta ca-etichetta-presto' : 'ca-muto') . '">chiusura ' . h(date('d/m', strtotime((string)$t['chiusura']))) . '</span>' : '') . '</li>';
        }
        $c .= '</ul>';
    }
    $c .= '</section><p class="ca-sotto"><a href="' . h(crm_area_url('guida/')) . '">La guida: come si fa ogni cosa</a> &middot; <a href="' . h(crm_area_url('benvenuto/')) . '">Come metterla sul telefono, come un\'app</a></p>';
    crm_area_html('Oggi', $c, 200, 'oggi', $u);
}

/** "Sul sito adesso": i miei contatti sul sito negli ultimi minuti e le pagine importanti delle ultime 24 ore. */
function crm_area_adesso_html(): string {
    $h = '<h2>Sul sito adesso</h2>';
    $chi = crm_sul_sito_adesso();
    $avvisi = crm_avvisi_pagine(10);
    if (!$chi) $h .= crm_area_vuoto('Nessuno dei tuoi contatti è sul sito in questo momento. Si aggiorna da solo.');
    else {
        $h .= '<ul class="ca-lista">';
        foreach ($chi as $c) $h .= '<li data-contatto="' . (int)$c['id'] . '"><a href="' . h(crm_area_url('contatti/' . (int)$c['id'] . '/')) . '"><b>' . h(crm_area_nome($c)) . '</b></a> sta guardando <code>' . h((string)$c['pagina']) . '</code>'
            . (crm_pagina_importante((string)$c['pagina']) ? ' <span class="ca-etichetta ca-etichetta-presto">pagina importante</span>' : '') . ' <span class="ca-muto">' . h(crm_da_quanto((string)$c['quando'])) . '</span></li>';
        $h .= '</ul>';
    }
    if ($avvisi) {
        $h .= '<h3 class="ca-sottotitolo">Pagine importanti, ultime 24 ore</h3><ul class="ca-lista">';
        foreach ($avvisi as $v) $h .= '<li><a href="' . h(crm_area_url('contatti/' . (int)$v['contatto_id'] . '/')) . '">' . h(crm_area_nome($v)) . '</a>: ' . h(crm_vedi((string)$v['testo'])) . ' <span class="ca-muto">' . h(date('d/m H:i', strtotime((string)$v['creato']))) . '</span></li>';
        $h .= '</ul>';
    }
    return $h;
}

function crm_area_adesso_json(): never {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    header('X-Robots-Tag: noindex, nofollow');
    sicurezza_intestazioni_base();
    echo json_encode(['html' => crm_statistiche_accese() && crm_imp()['riconosci'] ? crm_area_adesso_html() : ''], JSON_UNESCAPED_UNICODE);
    exit;
}

// ------------------------------------------------------------ Benvenuto

function crm_area_benvenuto(array $u): never {
    $ind = crm_area_indirizzo();
    $c = '<h1 class="ca-titolo">Benvenuto nel CRM</h1>'
        . '<p class="ca-intro">Qui gestisci le tue attività, i tuoi contatti, le tue trattative e i tuoi preventivi, dal telefono o dal computer, senza entrare nel pannello del sito.</p>'
        . '<section class="ca-riquadro" id="ca-installa"><h2>Mettila sulla schermata Home del telefono</h2>'
        . '<p>Così si apre con un tocco, come un\'app. L\'indirizzo è <code class="ca-indirizzo">' . h($ind) . '</code>.</p>'
        . '<p><button type="button" class="ca-btn" id="ca-installa-ora" hidden>Installa sul telefono</button></p>'
        . '<h3 class="ca-sottotitolo">Con un iPhone (Safari)</h3><ol class="ca-passi"><li>Apri questo indirizzo con <b>Safari</b>.</li><li>Tocca il pulsante <b>Condividi</b> (il quadrato con la freccia verso l\'alto), in basso.</li><li>Scorri e tocca <b>Aggiungi alla schermata Home</b>.</li><li>Tocca <b>Aggiungi</b>, in alto a destra: sulla schermata compare l\'icona del CRM.</li></ol>'
        . '<h3 class="ca-sottotitolo">Con un telefono Android (Chrome)</h3><ol class="ca-passi"><li>Apri questo indirizzo con <b>Chrome</b>.</li><li>Tocca i <b>tre puntini</b> in alto a destra.</li><li>Tocca <b>Installa app</b> (o <b>Aggiungi a schermata Home</b>).</li><li>Conferma con <b>Installa</b>: l\'icona compare fra le app.</li></ol>'
        . '<p class="ca-aiuto">Il telefono tiene in memoria solo la grafica, mai i dati dei clienti: senza rete il CRM ti dice che manca la connessione.</p></section>'
        . '<section class="ca-riquadro"><h2>La giornata tipo</h2><ol class="ca-passi"><li>Apri <b>Oggi</b>: le attività di oggi e quelle scadute, le risposte arrivate e le trattative da seguire.</li><li>Da un\'attività tocca il nome del contatto: chiami, scrivi su WhatsApp o mandi un\'email.</li><li>Finito, tocca <b>Fatto</b> (o <b>A domani</b> se va rimandata).</li><li>In <b>Trattative</b> sposti la trattativa nella fase giusta; da lì prepari e mandi il <b>preventivo</b>.</li></ol>'
        . '<p>Per ogni cosa da fare c\'è una scheda con i passi e le schermate: la apri con il pulsante <b>?</b> in alto, in ogni pagina.</p>'
        . '<p class="ca-azioni"><a class="ca-btn" href="' . h(crm_area_url()) . '">Vai a Oggi</a> <a class="ca-btn ca-btn-secondario" href="' . h(crm_area_url('guida/')) . '">Apri la guida</a></p></section>';
    crm_area_html('Benvenuto', $c, 200, '', $u);
}

// ------------------------------------------------------------ Attività

function crm_area_attivita(array $u, array $q, bool $post): never {
    if ($post) {
        $id = crm_intero($_POST['id'] ?? 0);
        $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
        $ritorno = crm_area_ritorno($_POST['ritorno'] ?? '', crm_area_url('attivita/'));
        try {
            $r = crm_area_attivita_azione($azione, $id);
            if ($r === '404') crm_area_non_trovato($u, 'Questa attività');
            crm_area_flash('success', $r);
            if ($azione === 'elimina') $ritorno = crm_area_url('attivita/');
        } catch (InvalidArgumentException $e) { crm_area_flash('error', 'Non fatto: ' . $e->getMessage()); }
        crm_area_vai($ritorno);
    }
    $vista = in_array($q['vista'] ?? '', ['oggi', 'prossime', 'fatte'], true) ? (string)$q['vista'] : 'oggi';
    $qui = crm_area_url('attivita/' . ($vista !== 'oggi' ? '?vista=' . $vista : ''));
    $c = '<div class="ca-testa-pagina"><h1 class="ca-titolo">Attività</h1><a class="ca-btn" href="' . h(crm_area_url('attivita/nuova/')) . '">+ Nuova</a></div>'
        . '<nav class="ca-schede" aria-label="Quali attività">';
    foreach (['oggi' => 'Oggi e scadute', 'prossime' => 'Prossimi giorni', 'fatte' => 'Fatte'] as $k => $v) $c .= '<a href="' . h(crm_area_url('attivita/' . ($k !== 'oggi' ? '?vista=' . $k : ''))) . '"' . ($vista === $k ? ' aria-current="page"' : '') . '>' . h($v) . '</a>';
    $c .= '<a href="' . h(crm_area_url('calendario/?vista=settimana')) . '">Settimana</a><a href="' . h(crm_area_url('calendario/')) . '">Mese</a></nav>';
    if ($vista === 'oggi') $el = crm_compiti(['vista' => 'oggi', 'miei' => true, 'quanti' => 300]);
    elseif ($vista === 'fatte') $el = crm_compiti(['vista' => 'fatti', 'miei' => true, 'quanti' => 100]);
    else $el = array_values(array_filter(crm_compiti(['vista' => 'aperti', 'miei' => true, 'quanti' => 500]), fn($x) => !$x['scadenza'] || substr((string)$x['scadenza'], 0, 10) > date('Y-m-d')));
    if (!$el) $c .= crm_area_vuoto($vista === 'fatte' ? 'Ancora nessuna attività fatta.' : ($vista === 'oggi' ? 'Niente da fare per oggi: guarda i prossimi giorni, o crea un\'attività con "+ Nuova".' : 'Nessuna attività nei prossimi giorni: creane una con "+ Nuova", oppure dalla scheda di un contatto.'));
    else {
        $giorno = null;
        $c .= '<div class="ca-giorni">';
        foreach ($el as $x) {
            $g = $vista === 'fatte' ? substr((string)$x['fatto_at'], 0, 10) : ($x['scadenza'] ? max(substr((string)$x['scadenza'], 0, 10), $vista === 'oggi' ? date('Y-m-d') : '') : '');
            if ($g !== $giorno) {
                if ($giorno !== null) $c .= '</ul></section>';
                $giorno = $g;
                $tit = $g === '' ? 'Senza data' : ($g === date('Y-m-d') ? 'Oggi, ' . crm_giorno_testo($g, false) : ($g === date('Y-m-d', strtotime('+1 day')) ? 'Domani, ' . crm_giorno_testo($g, false) : ucfirst(crm_giorno_testo($g, false))));
                $c .= '<section class="ca-giorno"><h2 class="ca-giorno-titolo">' . h($tit) . '</h2><ul class="ca-lista-att">';
            }
            $c .= crm_area_riga_attivita($x, $qui);
        }
        $c .= '</ul></section></div>';
    }
    crm_area_html('Attività', $c, 200, 'attivita', $u);
}

/** Il modulo di un'attività (nuova o da cambiare). */
function crm_area_modulo_attivita(array $c): string {
    $sc = (string)($c['scadenza'] ?? '');
    $h = crm_area_tendina('tipo', 'Tipo', CRM_TIPI_COMPITO, $c['tipo'] ?? 'chiama', 'ca-kt')
        . crm_area_campo('titolo', 'Che cosa', 'text', crm_vedi($c['titolo'] ?? ''), 'off', 'maxlength="190" placeholder="per esempio: richiamare per il preventivo"', '', 'ca-kti')
        . crm_area_tendina('contatto_id', 'Persona', crm_area_persone_voci((int)($c['contatto_id'] ?? 0), $c), (int)($c['contatto_id'] ?? 0), 'ca-kp', 'Fra i tuoi ultimi contatti. Per un altro, crea l\'attività dalla sua scheda.')
        . '<div class="ca-due">' . crm_area_campo('scadenza', 'Giorno', 'date', $sc !== '' ? substr($sc, 0, 10) : (empty($c['id']) ? date('Y-m-d') : ''), 'off', '', '', 'ca-kd')
        . crm_area_campo('ora', 'Ora', 'time', $sc !== '' ? substr($sc, 11, 5) : '09:00', 'off', '', '', 'ca-ko') . '</div>'
        . crm_area_tendina('durata', 'Durata', CRM_DURATE, (int)($c['durata'] ?? 60), 'ca-kdu')
        . crm_area_tendina('promemoria_min', 'Promemoria per email', CRM_PROMEMORIA_SCELTE, (int)($c['promemoria_min'] ?? 0), 'ca-kpr', 'Un\'email a te, prima dell\'ora scelta.')
        . crm_area_campo('luogo', 'Dove (facoltativo)', 'text', crm_vedi($c['luogo'] ?? ''), 'off', 'maxlength="255" placeholder="per esempio: in negozio, via Roma 12"', '', 'ca-klu')
        . crm_area_testo_lungo('note', 'Note', crm_vedi($c['note'] ?? ''), 'rows="3" maxlength="5000"', 'ca-kn')
        . '<input type="hidden" name="trattativa_id" value="' . (int)($c['trattativa_id'] ?? 0) . '"><input type="hidden" name="azienda_id" value="' . (int)($c['azienda_id'] ?? 0) . '">';
    return $h;
}

function crm_area_attivita_nuova(array $u, array $q, bool $post): never {
    if ($post) {
        try {
            $d = $_POST;
            $d['commerciale_id'] = crm_uid(); // il commerciale mette sempre sé stesso; l'amministratore, dall'area, sé stesso
            if (($pc = crm_intero($d['contatto_id'] ?? 0)) && ($p = crm_persona($pc)) && !crm_intero($d['azienda_id'] ?? 0)) $d['azienda_id'] = (int)$p['azienda_id'];
            $id = crm_compito_salva(0, $d);
            crm_area_flash('success', 'Attività creata.');
            crm_area_vai(crm_area_ritorno($_POST['ritorno'] ?? '', crm_area_url('attivita/' . $id . '/')));
        } catch (InvalidArgumentException $e) {
            crm_area_flash('error', 'Non fatto: ' . $e->getMessage());
            crm_area_vai(crm_area_url('attivita/nuova/'));
        }
    }
    $pre = [];
    if (($tr = crm_intero($q['trattativa'] ?? 0)) && ($t = crm_trattativa($tr))) $pre = ['trattativa_id' => $tr, 'contatto_id' => (int)$t['contatto_id'], 'azienda_id' => (int)$t['azienda_id'], 'nome' => $t['nome'], 'cognome' => $t['cognome'], 'email' => $t['email'], 'titolo' => 'Sentire per «' . crm_vedi($t['titolo']) . '»'];
    if (($pc = crm_intero($q['contatto'] ?? 0)) && ($pp = crm_persona($pc))) $pre = ['contatto_id' => $pc, 'azienda_id' => (int)$pp['azienda_id'], 'nome' => $pp['nome'], 'cognome' => $pp['cognome'], 'email' => $pp['email']] + $pre;
    if (isset(CRM_TIPI_COMPITO[$q['tipo'] ?? ''])) $pre['tipo'] = (string)$q['tipo'];
    if ($g = crm_data_valida($q['giorno'] ?? '')) $pre['scadenza'] = $g . ' 09:00:00';
    if (($pre['tipo'] ?? '') === 'appuntamento') $pre += ['promemoria_min' => 60];
    $torna = $pc ? crm_area_url('contatti/' . $pc . '/') : ($tr ? crm_area_url('trattative/' . $tr . '/') : '');
    $c = '<p class="ca-briciole"><a href="' . h($torna !== '' ? $torna : crm_area_url('attivita/')) . '">&larr; Indietro</a></p><h1 class="ca-titolo">Nuova attività</h1>'
        . '<form method="post" action="' . h(crm_area_url('attivita/nuova/')) . '" class="ca-riquadro ca-modulo" id="ca-nuova-attivita">' . crm_area_campo_gettone() . '<input type="hidden" name="ritorno" value="' . h($torna) . '">'
        . crm_area_modulo_attivita($pre) . '<button type="submit" class="ca-btn ca-btn-largo">Crea l\'attività</button></form>';
    crm_area_html('Nuova attività', $c, 200, 'attivita', $u);
}

function crm_area_attivita_scheda(array $u, int $id, bool $post): never {
    $c = crm_compito($id);
    if (!$c) crm_area_non_trovato($u, 'Questa attività');
    if (!$post && !empty($_GET['ics']) && $c['scadenza']) {
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="appuntamento-' . $id . '.ics"');
        header('Cache-Control: no-store, private');
        sicurezza_intestazioni_base();
        echo crm_ics_calendario([$c], 'CRM');
        exit;
    }
    if ($post) {
        $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
        try {
            if ($azione === 'salva') {
                $d = $_POST;
                $d['commerciale_id'] = (int)$c['commerciale_id'];
                crm_compito_salva($id, $d);
                crm_area_flash('success', 'Attività salvata.');
            } else {
                crm_area_flash('success', crm_area_attivita_azione($azione, $id));
                if ($azione === 'elimina') crm_area_vai(crm_area_url('attivita/'));
            }
        } catch (InvalidArgumentException $e) { crm_area_flash('error', 'Non fatto: ' . $e->getMessage()); }
        crm_area_vai(crm_area_url('attivita/' . $id . '/'));
    }
    $qui = crm_area_url('attivita/' . $id . '/');
    $h = '<p class="ca-briciole"><a href="' . h(crm_area_url('attivita/')) . '">&larr; Tutte le attività</a></p>'
        . '<h1 class="ca-titolo">' . h((CRM_TIPI_COMPITO[$c['tipo']] ?? 'Attività') . ': ' . crm_vedi($c['titolo'])) . '</h1>'
        . '<ul class="ca-lista-att">' . crm_area_riga_attivita($c, $qui) . '</ul>';
    $dett = [];
    if ($c['scadenza']) $dett[] = ucfirst(crm_giorno_testo(substr((string)$c['scadenza'], 0, 10))) . ', dalle ' . date('H:i', strtotime((string)$c['scadenza'])) . ' alle ' . date('H:i', strtotime((string)$c['scadenza']) + 60 * max(5, (int)$c['durata']));
    if (trim((string)$c['luogo']) !== '') $dett[] = crm_vedi($c['luogo']);
    if ((int)$c['promemoria_min']) $dett[] = 'promemoria ' . mb_strtolower(CRM_PROMEMORIA_SCELTE[(int)$c['promemoria_min']] ?? '');
    $h .= '<section class="ca-riquadro"><h2>Dettagli</h2>' . ($dett ? '<p>' . h(implode(' · ', $dett)) . '</p>' : '') . (trim((string)$c['note']) !== '' ? '<p class="ca-testo-lungo">' . nl2br(h(crm_vedi($c['note']))) . '</p>' : '')
        . ($c['origine'] !== '' ? '<p class="ca-aiuto">Nata da: ' . h(crm_vedi($c['origine'])) . '</p>' : '')
        . '<p class="ca-azioni">' . ($c['scadenza'] ? '<a class="ca-btn ca-btn-secondario" href="' . h($qui . '?ics=1') . '">Aggiungi al calendario del telefono</a> ' : '')
        . ($c['fatto_at'] ? crm_area_pulsante('riapri', 'Riapri l\'attività', ['id' => $id], 'ca-btn ca-btn-secondario', $qui) : '') . '</p></section>'
        . '<details class="ca-riquadro ca-apri"><summary>Cambia l\'attività</summary><form method="post" action="' . h($qui) . '" class="ca-modulo">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="salva">'
        . crm_area_modulo_attivita($c) . '<button type="submit" class="ca-btn ca-btn-largo">Salva l\'attività</button></form></details>'
        . '<form method="post" action="' . h($qui) . '" class="ca-pericolo">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="elimina"><button type="submit" class="ca-btn ca-btn-pericolo" data-ca-conferma="Eliminare l\'attività? Non si torna indietro.">Elimina l\'attività</button></form>';
    crm_area_html('Attività', $h, 200, 'attivita', $u);
}

// ------------------------------------------------------------ Calendario della settimana

function crm_area_calendario(array $u, array $q, bool $post): never {
    if ($post) {
        $az = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
        if ($az === 'rigenera') { crm_calendario_rigenera(crm_uid()); crm_area_flash('success', 'Link del calendario pronto: copialo e aggiungilo al calendario del telefono.'); }
        elseif ($az === 'revoca') { crm_calendario_revoca(crm_uid()); crm_area_flash('success', 'Link tolto: nessun programma vede più i tuoi appuntamenti.'); }
        crm_area_vai(crm_area_url('calendario/') . '#ca-link');
    }
    // 2.55.0: senza ?d= (la settimana della 2.54.0, link e prove di prima) e senza ?vista=settimana, il mese con il giorno.
    if (!isset($q['d']) && ($q['vista'] ?? '') !== 'settimana') crm_area_mese($u, $q);
    $d = crm_data_valida($q['d'] ?? '') ?? date('Y-m-d');
    $lun = date('Y-m-d', strtotime($d . ' 12:00:00 -' . ((int)date('N', strtotime($d . ' 12:00:00')) - 1) . ' day'));
    $dom = date('Y-m-d', strtotime($lun . ' 12:00:00 +6 day'));
    $voci = [];
    $agenda = crm_prenotazioni_accese();
    if ($agenda) {
        // Con le Prenotazioni accese il calendario è l'Agenda: le stesse voci che lei mostra (filtro agenda_voci), per questo utente.
        foreach ((array)cms_filtro('agenda_voci', [], strtotime($lun . ' 00:00:00'), strtotime($dom . ' 00:00:00 +1 day')) as $v) {
            if (!is_array($v) || !isset($v['inizio'])) continue;
            $url = '';
            if (preg_match('~p=contatti&id=(\d+)~', (string)($v['url'] ?? ''), $m)) $url = crm_area_url('contatti/' . (int)$m[1] . '/');
            elseif (preg_match('~p=attivita&id=(\d+)~', (string)($v['url'] ?? ''), $m)) $url = crm_area_url('attivita/' . (int)$m[1] . '/');
            $voci[date('Y-m-d', (int)$v['inizio'])][] = ['ora' => date('H:i', (int)$v['inizio']), 'titolo' => (string)($v['titolo'] ?? ''), 'dettaglio' => (string)($v['dettaglio'] ?? ''), 'url' => $url, 'fatto' => !empty($v['fatto'])];
        }
        foreach ($voci as &$l) usort($l, fn($a, $b) => strcmp($a['ora'], $b['ora']));
        unset($l);
    } else {
        foreach (crm_calendario_eventi($lun, $dom) as $g => $l) foreach ($l as $x) {
            if (!crm_admin() || (int)$x['commerciale_id'] === crm_uid()) $voci[$g][] = ['ora' => date('H:i', strtotime((string)$x['scadenza'])), 'titolo' => (CRM_TIPI_COMPITO[$x['tipo']] ?? 'Attività') . ': ' . crm_vedi($x['titolo']),
                'dettaglio' => trim(crm_area_nome($x) . (trim((string)$x['luogo']) !== '' ? ' - ' . crm_vedi($x['luogo']) : ''), ' -'), 'url' => crm_area_url('attivita/' . (int)$x['id'] . '/'), 'fatto' => (bool)$x['fatto_at']];
        }
    }
    $prima = date('Y-m-d', strtotime($lun . ' 12:00:00 -7 day')); $dopo = date('Y-m-d', strtotime($lun . ' 12:00:00 +7 day'));
    $c = '<div class="ca-testa-pagina"><h1 class="ca-titolo">La settimana</h1><a class="ca-btn" href="' . h(crm_area_url('attivita/nuova/?tipo=appuntamento')) . '">+ Appuntamento</a></div>'
        . crm_area_schede_calendario('settimana', $d)
        . '<nav class="ca-settimana-nav" aria-label="Settimane"><a class="ca-btn ca-btn-secondario" href="' . h(crm_area_url('calendario/?d=' . $prima)) . '">Settimana prima</a>'
        . '<span class="ca-settimana-date">' . h((int)date('j', strtotime($lun)) . ' ' . CRM_MESI[(int)date('n', strtotime($lun))] . ' - ' . (int)date('j', strtotime($dom)) . ' ' . CRM_MESI[(int)date('n', strtotime($dom))]) . '</span>'
        . '<a class="ca-btn ca-btn-secondario" href="' . h(crm_area_url('calendario/?d=' . $dopo)) . '">Settimana dopo</a></nav>'
        . ($agenda ? '<p class="ca-aiuto">Le voci dell\'Agenda delle Prenotazioni che sono tue: le tue attività del CRM con il giorno e l\'ora.</p>' : '')
        . '<div class="ca-settimana">';
    for ($i = 0; $i < 7; $i++) {
        $g = date('Y-m-d', strtotime($lun . ' 12:00:00 +' . $i . ' day'));
        $c .= '<section class="ca-giorno-sett' . ($g === date('Y-m-d') ? ' ca-oggi' : '') . '"><h2>' . h(ucfirst(crm_giorno_testo($g, false))) . ($g === date('Y-m-d') ? ' <span class="ca-etichetta">oggi</span>' : '') . '</h2>';
        if (empty($voci[$g])) $c .= '<p class="ca-muto">Niente in programma.</p>';
        else {
            $c .= '<ul class="ca-lista">';
            foreach ($voci[$g] as $v) $c .= '<li class="' . ($v['fatto'] ? 'ca-fatta' : '') . '"><span class="ca-ora">' . h($v['ora']) . '</span> ' . ($v['url'] !== '' ? '<a href="' . h($v['url']) . '">' . h($v['titolo']) . '</a>' : h($v['titolo'])) . ($v['dettaglio'] !== '' ? ' <span class="ca-muto">' . h($v['dettaglio']) . '</span>' : '') . ($v['fatto'] ? ' <span class="ca-esito"><span aria-hidden="true">&#10003;</span> fatta</span>' : '') . '</li>';
            $c .= '</ul>';
        }
        $c .= '<p class="ca-sotto-giorno"><a href="' . h(crm_area_url('attivita/nuova/?tipo=appuntamento&giorno=' . $g)) . '" aria-label="Nuovo appuntamento ' . h(crm_giorno_testo($g, false)) . '">+ Appuntamento</a></p></section>';
    }
    $c .= '</div>' . crm_area_link_calendario();
    crm_area_html('Settimana', $c, 200, 'calendario', $u);
}

/** Il link personale del calendario (feed .ics): crearlo, copiarlo, rifarlo, toglierlo. */
function crm_area_link_calendario(): string {
    $link = crm_calendario_link(crm_uid());
    $dove = crm_area_url('calendario/');
    $h = '<section class="ca-riquadro" id="ca-link"><h2>Il tuo calendario sul telefono</h2><p>Un link segreto, solo tuo: il calendario del telefono (o di Google, Apple, Outlook) lo legge da solo e ti mostra le tue attività del CRM.</p>';
    if ($link === '') return $h . crm_area_pulsante('rigenera', 'Crea il mio link del calendario', [], 'ca-btn', $dove) . '</section>';
    return $h . '<div class="ca-campo"><label for="ca-link-testo">Il tuo link</label><input type="text" id="ca-link-testo" readonly value="' . h($link) . '" aria-describedby="ca-link-a"><p class="ca-aiuto" id="ca-link-a">Chi ha questo link vede i tuoi appuntamenti: non darlo a nessuno.</p></div>'
        . '<p class="ca-azioni"><button type="button" class="ca-btn" data-ca-copia="ca-link-testo">Copia il link</button> <a class="ca-btn ca-btn-secondario" href="' . h(preg_replace('~^https?://~', 'webcal://', $link)) . '">Apri nel calendario</a></p>'
        . '<details class="ca-altro"><summary>Come lo aggiungo</summary><ol class="ca-passi"><li><b>iPhone</b>: tocca "Apri nel calendario" e poi Iscriviti; oppure Impostazioni, Calendario, Account, Aggiungi account, Altro, Aggiungi calendario sottoscritto, e incolla il link.</li><li><b>Google Calendar</b> (dal computer): accanto ad "Altri calendari" premi +, poi Da URL, e incolla il link.</li><li><b>Outlook</b>: Aggiungi calendario, Sottoscrivi dal Web, e incolla il link.</li></ol></details>'
        . '<div class="ca-azioni">' . crm_area_pulsante('rigenera', 'Fai un link nuovo', [], 'ca-btn ca-btn-secondario', $dove, 'data-ca-conferma="Fare un link nuovo? Quello di adesso smette di valere."') . ' '
        . crm_area_pulsante('revoca', 'Togli il link', [], 'ca-btn ca-btn-pericolo', $dove, 'data-ca-conferma="Togliere il link? Il calendario del telefono non vedrà più le tue attività."') . '</div></section>';
}

// ------------------------------------------------------------ Contatti

function crm_area_contatti(array $u, array $q): never {
    $cerca = is_string($q['cerca'] ?? null) ? mb_substr(trim($q['cerca']), 0, 100) : '';
    $pag = max(1, crm_intero($q['pagina'] ?? 1));
    $el = crm_persone_elenco(['cerca' => $cerca, 'pagina' => $pag]);
    $c = '<div class="ca-testa-pagina"><h1 class="ca-titolo">Contatti</h1><a class="ca-btn" href="' . h(crm_area_url('contatti/nuovo/')) . '">+ Nuovo</a></div>'
        . '<form method="get" action="' . h(crm_area_url('contatti/')) . '" class="ca-cerca" role="search"><label for="ca-cerca" class="sr-solo">Cerca fra i tuoi contatti</label><input type="search" id="ca-cerca" name="cerca" value="' . h($cerca) . '" placeholder="nome, email, telefono, azienda" maxlength="100"><button type="submit" class="ca-btn">Cerca</button></form>';
    if (!$el['righe']) {
        $c .= crm_area_vuoto($cerca !== '' ? 'Nessun contatto per «' . h($cerca) . '»: prova con una parola più corta, il cognome o il nome dell\'azienda. <a href="' . h(crm_area_url('contatti/')) . '">Tutti i contatti</a>.' : (crm_admin() ? 'Ancora nessun contatto: crea il primo con "+ Nuovo".' : 'Ancora nessun contatto tuo: crea il primo con "+ Nuovo", oppure chiedi all\'amministratore di assegnartene.'));
    } else {
        $c .= '<p class="ca-aiuto">' . (int)$el['totale'] . ' contatti' . ($cerca !== '' ? ' per «' . h($cerca) . '»' : '') . '.</p><ul class="ca-contatti">';
        foreach ($el['righe'] as $r) {
            $tel = crm_vedi((string)$r['telefono']);
            $c .= '<li><a class="ca-contatto" href="' . h(crm_area_url('contatti/' . (int)$r['id'] . '/')) . '"><b>' . h(crm_area_nome($r)) . '</b><span class="ca-muto">' . h(trim(($r['azienda'] ? crm_vedi($r['azienda']) . ' · ' : '') . ($r['fase'] ? crm_vedi($r['fase']) : (string)$r['email']))) . '</span></a>'
                . ($tel !== '' && crm_area_tel($tel) !== '' ? '<a class="ca-btn ca-btn-tondo" href="tel:' . h(crm_area_tel($tel)) . '" aria-label="Chiama ' . h(crm_area_nome($r)) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg></a>' : '') . '</li>';
        }
        $c .= '</ul>';
        $pagine = (int)ceil($el['totale'] / CRM_PER_PAGINA);
        if ($pagine > 1) {
            $c .= '<nav class="ca-pagine" aria-label="Pagine">';
            if ($pag > 1) $c .= '<a class="ca-btn ca-btn-secondario" href="' . h(crm_area_url('contatti/?' . http_build_query(array_filter(['cerca' => $cerca, 'pagina' => $pag - 1])))) . '">Pagina prima</a>';
            $c .= '<span>Pagina ' . $pag . ' di ' . $pagine . '</span>';
            if ($pag < $pagine) $c .= '<a class="ca-btn ca-btn-secondario" href="' . h(crm_area_url('contatti/?' . http_build_query(array_filter(['cerca' => $cerca, 'pagina' => $pag + 1])))) . '">Pagina dopo</a>';
            $c .= '</nav>';
        }
    }
    crm_area_html('Contatti', $c, 200, 'contatti', $u);
}

function crm_area_contatto_nuovo(array $u, bool $post): never {
    if ($post) {
        try {
            $d = $_POST;
            $d['commerciale_id'] = crm_uid();
            $r = crm_persona_crea($d);
            if (isset($r['esiste'])) {
                if ($r['esiste']) { crm_area_flash('info', 'Questa email c\'è già: ecco la sua scheda.'); crm_area_vai(crm_area_url('contatti/' . (int)$r['esiste'] . '/')); }
                throw new InvalidArgumentException('questa email c\'è già fra i contatti, ma è seguita da un altro commerciale: chiedi all\'amministratore.');
            }
            crm_area_flash('success', 'Contatto creato.' . (empty($_POST['consenso']) ? ' Non ha dato il consenso alla newsletter: non riceverà campagne né automazioni.' : ' Il consenso alla newsletter è nel registro dei consensi.'));
            crm_area_vai(crm_area_url('contatti/' . (int)$r['id'] . '/'));
        } catch (InvalidArgumentException $e) {
            crm_area_flash('error', 'Non fatto: ' . $e->getMessage());
            crm_area_vai(crm_area_url('contatti/nuovo/'));
        }
    }
    $az = [0 => 'Nessuna'] + array_map('crm_vedi', crm_aziende_tutte());
    $c = '<p class="ca-briciole"><a href="' . h(crm_area_url('contatti/')) . '">&larr; Tutti i contatti</a></p><h1 class="ca-titolo">Nuovo contatto</h1>'
        . '<form method="post" action="' . h(crm_area_url('contatti/nuovo/')) . '" class="ca-riquadro ca-modulo" id="ca-nuovo-contatto">' . crm_area_campo_gettone()
        . '<p class="ca-aiuto">Entra anche fra i contatti della newsletter: è la stessa persona. Senza il consenso qui sotto non riceve nessuna newsletter.</p>'
        . crm_area_campo('email', 'Email', 'email', '', 'off', 'required maxlength="190" placeholder="per esempio: mario.rossi@esempio.it"', '', 'ca-n-email')
        . '<div class="ca-due">' . crm_area_campo('nome', 'Nome', 'text', '', 'off', 'maxlength="100"', '', 'ca-n-nome') . crm_area_campo('cognome', 'Cognome', 'text', '', 'off', 'maxlength="100"', '', 'ca-n-cognome') . '</div>'
        . crm_area_campo('telefono', 'Telefono', 'tel', '', 'off', 'maxlength="40" placeholder="per esempio: 333 1234567"', '', 'ca-n-tel')
        . crm_area_campo('ruolo', 'Ruolo', 'text', '', 'off', 'maxlength="100" placeholder="per esempio: titolare"', '', 'ca-n-ruolo')
        . crm_area_tendina('azienda_id', 'Azienda', $az, 0, 'ca-n-az', 'Un\'azienda nuova la crea l\'amministratore nel pannello, in CRM, Aziende.')
        . '<fieldset class="ca-gruppo"><legend>Consenso alla newsletter</legend><label class="ca-spunta"><input type="checkbox" name="consenso" value="1" id="ca-n-consenso"> Ha dato il consenso a ricevere la newsletter</label>'
        . crm_area_campo('consenso_fonte', 'Come l\'ha dato', 'text', '', 'off', 'maxlength="200" placeholder="per esempio: al telefono il 2 dicembre"', 'Obbligatorio se spunti il consenso: resta nel registro dei consensi con la data e il tuo nome.', 'ca-n-fonte') . '</fieldset>'
        . '<button type="submit" class="ca-btn ca-btn-largo">Crea il contatto</button></form>';
    crm_area_html('Nuovo contatto', $c, 200, 'contatti', $u);
}

function crm_area_contatto(array $u, int $id, array $q, bool $post): never {
    $p = crm_persona($id);
    if (!$p) crm_area_non_trovato($u, 'Questo contatto');
    $qui = crm_area_url('contatti/' . $id . '/');
    if ($post) {
        $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
        $ancora = '';
        $rif = ['contatto_id' => $id, 'azienda_id' => (int)$p['azienda_id']];
        try {
            switch ($azione) {
                case 'prendi': $ok = crm_persona_prendi($id); crm_area_flash($ok ? 'success' : 'error', $ok ? 'Il contatto adesso è tuo.' : 'Il contatto ha già un commerciale.'); break;
                case 'consenso': crm_consenso_registra($id, is_string($_POST['fonte'] ?? null) ? $_POST['fonte'] : ''); crm_area_flash('success', 'Consenso registrato: adesso è iscritto alla newsletter.'); $ancora = 'ca-consenso'; break;
                case 'nota': case 'chiamata':
                    crm_nota_aggiungi($rif, $azione, $_POST['testo'] ?? '', $_POST['durata'] ?? 0, is_string($_POST['esito'] ?? null) ? $_POST['esito'] : '');
                    crm_area_flash('success', $azione === 'nota' ? 'Nota salvata.' : 'Chiamata registrata.'); $ancora = 'ca-cronologia'; break;
                case 'trattativa':
                    $t = crm_trattativa_salva(0, $rif + ['commerciale_id' => crm_uid()] + $_POST);
                    crm_area_flash('success', 'Trattativa aperta.'); crm_area_vai(crm_area_url('trattative/' . $t . '/'));
                case 'salva':
                    $d = $_POST + ['azienda_id' => (int)$p['azienda_id']];
                    $d['commerciale_id'] = (int)$p['commerciale_id'];
                    if (!isset($_POST['non_contattare_c'])) $d['non_contattare'] = $p['non_contattare'];
                    crm_persona_salva($id, $d); crm_area_flash('success', 'Dati salvati.'); $ancora = 'ca-dati'; break;
                case 'email':
                    $eid = crm_email_manda($id, $_POST);
                    $st = db()->prepare('SELECT esito, errore FROM ' . tbl('crm_email') . ' WHERE id = ?'); $st->execute([$eid]); $es = $st->fetch();
                    if ($es && $es['esito'] === 'ok') crm_area_flash('success', 'Email mandata. La trovi qui sotto e nella cronologia.');
                    else crm_area_flash('error', 'L\'email non è partita: ' . ($es['errore'] ?? 'errore sconosciuto') . '. Avvisa l\'amministratore (Impostazioni, Configurazione email).');
                    $ancora = 'ca-email'; break;
                case 'letta': crm_email_segna_letta($id, crm_intero($_POST['email'] ?? 0)); crm_area_flash('success', 'Segnata come letta.'); $ancora = 'ca-email'; break;
                default: throw new InvalidArgumentException('azione sconosciuta.');
            }
        } catch (InvalidArgumentException $e) { crm_area_flash('error', 'Non fatto: ' . $e->getMessage()); }
        crm_area_vai($qui . ($ancora !== '' ? '#' . $ancora : ''));
    }
    if (!$p['punteggio_at'] || strtotime((string)$p['punteggio_at']) < time() - 3600) { crm_punteggio_ricalcola([$id]); $p = crm_persona($id); }
    [$riceve, $consTesto] = crm_consenso_testo($p);
    $nome = crm_area_nome($p);
    $tel = crm_vedi((string)$p['telefono']);
    $wa = $tel !== '' ? crm_area_whatsapp($tel) : '';
    [$puoScrivere, $perche] = crm_email_puo($p);
    $mittenti = crm_email_mittenti();
    $emails = crm_email_di($id, 30);
    $risp = null;
    if (($rq = crm_intero($q['risposta'] ?? 0)) > 0) foreach ($emails as $e) if ((int)$e['id'] === $rq && $e['direzione'] === 'entrata') $risp = $e;
    $c = '<p class="ca-briciole"><a href="' . h(crm_area_url('contatti/')) . '">&larr; Tutti i contatti</a></p>'
        . '<section class="ca-riquadro ca-scheda-testa" id="ca-dati"><h1 class="ca-titolo">' . h($nome) . '</h1>'
        . '<p class="ca-muto">' . h(trim(crm_vedi((string)$p['ruolo']) . ($p['azienda'] ? (trim((string)$p['ruolo']) !== '' ? ', ' : '') . crm_vedi($p['azienda']) : ''))) . '</p>'
        . '<p class="ca-contatti-rapidi">'
        . ($tel !== '' && crm_area_tel($tel) !== '' ? '<a class="ca-btn" href="tel:' . h(crm_area_tel($tel)) . '" id="ca-chiama">Chiama ' . h($tel) . '</a>' : '')
        . ($wa !== '' ? '<a class="ca-btn ca-btn-whatsapp" href="https://wa.me/' . h($wa) . '" target="_blank" rel="noopener" id="ca-whatsapp">WhatsApp</a>' : '')
        . ($puoScrivere && $mittenti ? '<a class="ca-btn ca-btn-secondario" href="#ca-scrivi" id="ca-scrivi-link">Email</a>' : '') . '</p>'
        . '<p><a href="mailto:' . h((string)$p['email']) . '">' . h((string)$p['email']) . '</a></p>'
        . '<p>Punteggio di interesse: <b>' . (int)$p['punteggio'] . '</b> &middot; Commerciale: <b>' . h((int)$p['commerciale_id'] ? ((int)$p['commerciale_id'] === crm_uid() ? 'tu' : (crm_commerciali()[(int)$p['commerciale_id']] ?? 'un altro')) : 'nessuno') . '</b></p>'
        . (!(int)$p['commerciale_id'] && !crm_admin() ? '<p>' . crm_area_pulsante('prendi', 'Prendilo in carico', [], 'ca-btn', $qui) . '</p>' : '')
        . '<details class="ca-altro"><summary>Cambia i dati</summary><form method="post" action="' . h($qui) . '" class="ca-modulo">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="salva"><input type="hidden" name="non_contattare_c" value="1">'
        . '<div class="ca-due">' . crm_area_campo('nome', 'Nome', 'text', crm_vedi((string)$p['nome']), 'off', 'maxlength="100"', '', 'ca-d-nome') . crm_area_campo('cognome', 'Cognome', 'text', crm_vedi((string)$p['cognome']), 'off', 'maxlength="100"', '', 'ca-d-cognome') . '</div>'
        . crm_area_campo('telefono', 'Telefono', 'tel', $tel, 'off', 'maxlength="40"', '', 'ca-d-tel') . crm_area_campo('ruolo', 'Ruolo', 'text', crm_vedi((string)$p['ruolo']), 'off', 'maxlength="100"', '', 'ca-d-ruolo')
        . crm_area_tendina('azienda_id', 'Azienda', [0 => 'Nessuna'] + array_map('crm_vedi', crm_aziende_tutte()), (int)$p['azienda_id'], 'ca-d-az')
        . '<label class="ca-spunta"><input type="checkbox" name="non_contattare" value="1"' . (!empty($p['non_contattare']) ? ' checked' : '') . '> Ha chiesto di non essere contattato (dal CRM non partono email verso di lui)</label>'
        . '<button type="submit" class="ca-btn">Salva i dati</button></form></details></section>';
    // Attività aperte
    $att = crm_compiti(['contatto' => $id, 'vista' => 'aperti']);
    $c .= '<section class="ca-riquadro" id="ca-attivita-contatto"><h2>Attività aperte</h2>' . ($att ? '<ul class="ca-lista-att">' . implode('', array_map(fn($x) => crm_area_riga_attivita($x, $qui), $att)) . '</ul>' : crm_area_vuoto('Nessuna attività aperta con questa persona.'))
        . '<p class="ca-azioni"><a class="ca-btn" href="' . h(crm_area_url('attivita/nuova/?contatto=' . $id)) . '">+ Nuova attività</a> <a class="ca-btn ca-btn-secondario" href="' . h(crm_area_url('attivita/nuova/?contatto=' . $id . '&tipo=appuntamento')) . '">+ Appuntamento</a></p></section>';
    // Trattative
    $tratt = crm_trattative_di('contatto_id', $id);
    $fasiAperte = [];
    foreach (crm_fasi() as $k => $f) if ($f['tipo'] === 'aperta') $fasiAperte[$k] = crm_vedi($f['nome']);
    $c .= '<section class="ca-riquadro" id="ca-trattative-contatto"><h2>Trattative</h2>';
    if ($tratt) {
        $c .= '<ul class="ca-lista">';
        foreach ($tratt as $t) $c .= '<li><a href="' . h(crm_area_url('trattative/' . (int)$t['id'] . '/')) . '"><b>' . h(crm_vedi($t['titolo'])) . '</b></a> <span class="ca-etichetta">' . h(crm_fase_nome((int)$t['fase_id'])) . '</span>' . ($t['valore'] !== null ? ' <span class="ca-muto">' . h(crm_euro_testo($t['valore'])) . '</span>' : '') . '</li>';
        $c .= '</ul>';
    } else $c .= crm_area_vuoto('Nessuna trattativa: aprila qui sotto.');
    $c .= '<details class="ca-altro"><summary>Apri una trattativa</summary><form method="post" action="' . h($qui) . '" class="ca-modulo">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="trattativa">'
        . crm_area_campo('titolo', 'Titolo', 'text', '', 'off', 'required maxlength="190" placeholder="per esempio: Sito nuovo per il ristorante"', '', 'ca-t-titolo')
        . '<div class="ca-due">' . crm_area_campo('valore', 'Valore in euro (facoltativo)', 'text', '', 'off', 'inputmode="decimal" placeholder="per esempio: 1.500"', '', 'ca-t-valore') . crm_area_campo('chiusura', 'Chiusura prevista', 'date', '', 'off', '', '', 'ca-t-chiusura') . '</div>'
        . crm_area_tendina('fase_id', 'Fase', $fasiAperte, (int)array_key_first($fasiAperte), 'ca-t-fase')
        . '<button type="submit" class="ca-btn">Apri la trattativa</button></form></details></section>';
    // Consenso
    $c .= '<section class="ca-riquadro" id="ca-consenso"><h2>Newsletter e consenso</h2><p class="ca-stato ' . ($riceve ? 'ca-si' : 'ca-no') . '" role="status"><span aria-hidden="true">' . ($riceve ? '&#10003;' : '&#10007;') . '</span> ' . h($consTesto) . '</p>';
    if (in_array($p['stato'], ['solo_crm', 'in_attesa'], true)) $c .= '<details class="ca-altro"><summary>Registra il consenso dato a voce o per iscritto</summary><form method="post" action="' . h($qui) . '" class="ca-modulo">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="consenso">'
        . crm_area_campo('fonte', 'Come l\'ha dato', 'text', '', 'off', 'required maxlength="200" placeholder="per esempio: al telefono il 2 dicembre"', 'Resta nel registro dei consensi con la data e il tuo nome. Registralo solo se la persona te l\'ha chiesto davvero.', 'ca-c-fonte')
        . '<button type="submit" class="ca-btn" data-ca-conferma="Registrare il consenso alla newsletter? Da adesso riceverà campagne e automazioni.">Registra il consenso</button></form></details>';
    $c .= '</section>';
    // Email
    $c .= '<section class="ca-riquadro" id="ca-email"><h2>Email</h2>';
    if (!$puoScrivere) $c .= '<p class="ca-msg ca-msg-info" role="status">' . h($perche) . '</p>';
    elseif (!$mittenti) $c .= '<p class="ca-msg ca-msg-info" role="status">Per scrivere dal CRM serve l\'indirizzo del mittente del sito: chiedi all\'amministratore (Impostazioni, Configurazione email).</p>';
    else {
        $ogg = $risp ? (preg_match('/^(re|r|ris)\s*:/i', (string)$risp['oggetto']) ? (string)$risp['oggetto'] : 'Re: ' . $risp['oggetto']) : '';
        $mv = [];
        foreach ($mittenti as $k => $m) $mv[$k] = crm_email_nome_utente(crm_uid()) . ' <' . $m[0] . '>';
        $c .= '<details class="ca-altro" id="ca-scrivi"' . ($risp ? ' open' : '') . '><summary>' . ($risp ? 'Rispondi a «' . h($risp['oggetto'] !== '' ? (string)$risp['oggetto'] : 'senza oggetto') . '»' : 'Scrivi un\'email') . '</summary>'
            . '<form method="post" action="' . h($qui) . '" class="ca-modulo">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="email">' . ($risp ? '<input type="hidden" name="risposta" value="' . (int)$risp['id'] . '">' : '')
            . '<p class="ca-aiuto">Un\'email solo per questa persona, dal tuo nome, in testo semplice: non è una newsletter, quindi parte anche se non è iscritta.</p>'
            . (count($mv) > 1 ? crm_area_tendina('mittente', 'Da', $mv, array_key_first($mv), 'ca-e-da') : '<input type="hidden" name="mittente" value="' . h((string)array_key_first($mv)) . '"><p class="ca-aiuto">Da: ' . h((string)reset($mv)) . '</p>')
            . crm_area_campo('oggetto', 'Oggetto', 'text', $ogg, 'off', 'required maxlength="200" placeholder="per esempio: la proposta per il sito nuovo"', '', 'ca-e-ogg')
            . crm_area_testo_lungo('testo', 'Testo', 'Buongiorno' . (trim(crm_vedi((string)$p['nome'])) !== '' ? ' ' . trim(crm_vedi((string)$p['nome'])) : '') . ",\n\n" . crm_email_firma(crm_uid()), 'required rows="8" maxlength="50000"', 'ca-e-testo')
            . '<button type="submit" class="ca-btn">Manda l\'email</button></form></details>';
    }
    if ($emails) {
        $c .= '<ul class="ca-email-lista">';
        foreach ($emails as $e) {
            $entrata = $e['direzione'] === 'entrata';
            $nuova = $entrata && !$e['letta_at'];
            [$nuovo] = crm_email_dividi((string)$e['testo']);
            $verso = $entrata ? 'Ricevuta' : ($e['esito'] === 'errore' ? 'Non partita' : 'Mandata');
            $c .= '<li class="ca-email' . ($nuova ? ' ca-da-leggere' : '') . '" id="ca-email-' . (int)$e['id'] . '"><details' . ($nuova ? ' open' : '') . '><summary><span class="ca-etichetta">' . h($verso) . '</span>' . ($nuova ? ' <span class="ca-etichetta ca-etichetta-presto">da leggere</span>' : '') . ' ' . h($e['oggetto'] !== '' ? (string)$e['oggetto'] : '(senza oggetto)') . ' <span class="ca-muto">' . h(crm_area_quando((string)$e['quando'])) . '</span></summary>'
                . '<div class="ca-testo-lungo">' . nl2br(h(mb_substr($nuovo, 0, 4000))) . '</div>';
            if ($entrata) $c .= '<p class="ca-azioni">' . ($puoScrivere && $mittenti ? '<a class="ca-btn" href="' . h($qui . '?risposta=' . (int)$e['id']) . '#ca-scrivi">Rispondi</a> ' : '') . ($nuova ? crm_area_pulsante('letta', 'Segna come letta', ['email' => (int)$e['id']], 'ca-btn ca-btn-secondario', $qui) : '') . '</p>';
            $c .= '</details></li>';
        }
        $c .= '</ul>';
    } else $c .= crm_area_vuoto('Ancora nessuna email con questa persona.');
    $c .= '</section>';
    // Nota, chiamata, cronologia
    $esiti = ['' => 'Nessuno'];
    foreach (CRM_ESITI as $e) $esiti[$e[0]] = $e[1];
    $cron = crm_cronologia($id, '', 60);
    $c .= '<section class="ca-riquadro" id="ca-cronologia"><h2>Note, chiamate e cronologia</h2>'
        . '<details class="ca-altro"><summary>Scrivi una nota</summary><form method="post" action="' . h($qui) . '" class="ca-modulo">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="nota">'
        . crm_area_testo_lungo('testo', 'Nota', '', 'required rows="3" maxlength="5000" placeholder="per esempio: vuole un preventivo entro venerdì"', 'ca-nota') . '<button type="submit" class="ca-btn">Salva la nota</button></form></details>'
        . '<details class="ca-altro"><summary>Registra una chiamata</summary><form method="post" action="' . h($qui) . '" class="ca-modulo">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="chiamata">'
        . crm_area_campo('testo', 'Com\'è andata', 'text', '', 'off', 'maxlength="5000" placeholder="per esempio: richiamare dopo le 17"', '', 'ca-chiam')
        . '<div class="ca-due">' . crm_area_campo('durata', 'Minuti', 'number', '0', 'off', 'min="0" max="10000" inputmode="numeric"', '', 'ca-dur') . crm_area_tendina('esito', 'Esito', $esiti, '', 'ca-ces') . '</div>'
        . '<button type="submit" class="ca-btn">Registra la chiamata</button></form></details>';
    if (!$cron) $c .= crm_area_vuoto('Ancora niente da mostrare.');
    else {
        $c .= '<ol class="ca-cronologia">';
        foreach ($cron as $v) $c .= '<li data-gruppo="' . h((string)$v['gruppo']) . '"><time datetime="' . h(str_replace(' ', 'T', (string)$v['quando'])) . '">' . h(date('d/m/Y H:i', strtotime((string)$v['quando']))) . '</time> <span>' . h((string)$v['testo']) . '</span></li>';
        $c .= '</ol>';
    }
    $c .= '</section>';
    crm_area_html($nome, $c, 200, 'contatti', $u);
}

// ------------------------------------------------------------ Trattative

/** "Sposta in" una trattativa: tendina delle fasi e, per una fase persa, il motivo (area.js lo mostra solo quando serve). */
function crm_area_modulo_sposta(array $t, string $ritorno, string $suff = ''): string {
    $id = (int)$t['id'];
    $o = '';
    foreach (crm_fasi() as $k => $f) $o .= '<option value="' . $k . '" data-tipo="' . h($f['tipo']) . '"' . ($k === (int)$t['fase_id'] ? ' selected' : '') . '>' . h(crm_vedi($f['nome'])) . '</option>';
    return '<form method="post" action="' . h(crm_area_url('trattative/')) . '" class="ca-sposta">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="sposta"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="ritorno" value="' . h($ritorno) . '">'
        . '<div class="ca-campo"><label for="ca-sp-' . $id . $suff . '">Sposta in</label><select id="ca-sp-' . $id . $suff . '" name="fase" data-ca-fase>' . $o . '</select></div>'
        . '<div class="ca-campo" data-ca-motivo><label for="ca-mo-' . $id . $suff . '">Perché è persa</label><input type="text" id="ca-mo-' . $id . $suff . '" name="motivo" maxlength="255" placeholder="per esempio: prezzo troppo alto"></div>'
        . '<button type="submit" class="ca-btn ca-btn-secondario">Sposta</button></form>';
}

/** Le azioni sulle trattative (POST a /crm/trattative/): sposta di fase. */
function crm_area_trattative(array $u, array $q, bool $post): never {
    if ($post) {
        $id = crm_intero($_POST['id'] ?? 0);
        if (!crm_trattativa($id)) crm_area_non_trovato($u, 'Questa trattativa');
        $ritorno = crm_area_ritorno($_POST['ritorno'] ?? '', crm_area_url('trattative/'));
        try {
            $fase = crm_intero($_POST['fase'] ?? 0);
            crm_trattativa_sposta($id, $fase, is_string($_POST['motivo'] ?? null) ? $_POST['motivo'] : '');
            crm_area_flash('success', 'Trattativa spostata in «' . crm_fase_nome($fase) . '».');
        } catch (InvalidArgumentException $e) { crm_area_flash('error', 'Non spostata: ' . $e->getMessage()); }
        crm_area_vai($ritorno);
    }
    $colonne = crm_trattative_colonne([]);
    $scelta = crm_intero($q['fase'] ?? 0);
    if (!isset($colonne[$scelta])) { $scelta = 0; foreach ($colonne as $k => $col) if ($col['fase']['tipo'] === 'aperta' && $col['voci']) { $scelta = $k; break; } }
    if (!isset($colonne[$scelta])) $scelta = (int)array_key_first($colonne);
    $c = '<h1 class="ca-titolo">Trattative</h1><p class="ca-aiuto">Al telefono una fase alla volta: scegli la fase qui sotto. Vinte e perse restano per 90 giorni. Una trattativa nuova si apre dalla scheda di un contatto.</p>'
        . '<nav class="ca-schede ca-fasi" aria-label="Le fasi">';
    foreach ($colonne as $k => $col) $c .= '<a href="' . h(crm_area_url('trattative/?fase=' . $k)) . '"' . ($k === $scelta ? ' aria-current="page"' : '') . '>' . h(crm_vedi($col['fase']['nome'])) . ' <span class="ca-conta">' . count($col['voci']) . '</span></a>';
    $c .= '</nav><div class="ca-colonne">';
    foreach ($colonne as $k => $col) {
        $rit = crm_area_url('trattative/?fase=' . $k);
        $c .= '<section class="ca-colonna ca-colonna-' . h($col['fase']['tipo']) . ($k === $scelta ? ' ca-scelta' : '') . '" aria-labelledby="ca-col-' . $k . '"><h2 id="ca-col-' . $k . '">' . h(crm_vedi($col['fase']['nome'])) . ' <span class="ca-conta">' . count($col['voci']) . '</span>' . ($col['valore'] > 0 ? ' <small>' . h(number_format($col['valore'], 0, ',', '.')) . ' euro</small>' : '') . '</h2>';
        if (!$col['voci']) $c .= '<p class="ca-muto">Nessuna trattativa in questa fase.</p>';
        foreach ($col['voci'] as $t) {
            $c .= '<article class="ca-carta" id="ca-t-' . (int)$t['id'] . '"><a class="ca-carta-titolo" href="' . h(crm_area_url('trattative/' . (int)$t['id'] . '/')) . '">' . h(crm_vedi($t['titolo'])) . '</a>'
                . '<p class="ca-muto">' . h(trim(crm_area_nome($t) . ($t['azienda'] ? ' · ' . crm_vedi($t['azienda']) : ''), ' ·')) . '</p>'
                . ($t['valore'] !== null || $t['chiusura'] ? '<p class="ca-carta-dati">' . ($t['valore'] !== null ? h(crm_euro_testo($t['valore'])) : '') . ($t['chiusura'] ? ($t['valore'] !== null ? ' · ' : '') . 'chiusura ' . h(date('d/m', strtotime((string)$t['chiusura']))) : '') . '</p>' : '')
                . crm_area_modulo_sposta($t, $rit) . '</article>';
        }
        $c .= '</section>';
    }
    $c .= '</div>';
    crm_area_html('Trattative', $c, 200, 'trattative', $u);
}

function crm_area_trattativa(array $u, int $id, bool $post): never {
    $t = crm_trattativa($id);
    if (!$t) crm_area_non_trovato($u, 'Questa trattativa');
    $qui = crm_area_url('trattative/' . $id . '/');
    $fasi = crm_fasi();
    if ($post) {
        $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
        try {
            switch ($azione) {
                case 'vinta': case 'persa':
                    $f = 0;
                    foreach ($fasi as $k => $x) if ($x['tipo'] === $azione) { $f = $k; break; }
                    if (!$f) throw new InvalidArgumentException('non c\'è una fase ' . ($azione === 'vinta' ? 'vinta' : 'persa') . ': chiedi all\'amministratore.');
                    crm_trattativa_sposta($id, $f, is_string($_POST['motivo'] ?? null) ? $_POST['motivo'] : '');
                    crm_area_flash('success', $azione === 'vinta' ? 'Trattativa vinta. Complimenti!' : 'Trattativa segnata come persa.');
                    break;
                case 'salva':
                    crm_trattativa_salva($id, ['titolo' => $_POST['titolo'] ?? '', 'valore' => $_POST['valore'] ?? '', 'chiusura' => $_POST['chiusura'] ?? '', 'contatto_id' => (int)$t['contatto_id'], 'azienda_id' => (int)$t['azienda_id'], 'commerciale_id' => (int)$t['commerciale_id'], 'fase_id' => (int)$t['fase_id']]);
                    crm_area_flash('success', 'Trattativa salvata.');
                    break;
                case 'nota': crm_nota_aggiungi(['trattativa_id' => $id, 'contatto_id' => (int)$t['contatto_id']], 'nota', $_POST['testo'] ?? ''); crm_area_flash('success', 'Nota salvata.'); break;
                case 'preventivo':
                    $nuovo = crm_preventivo_crea($id);
                    crm_area_flash('success', 'Preventivo creato in bozza: scrivi le righe e salvalo.');
                    crm_area_vai(crm_area_url('preventivi/' . $nuovo . '/'));
                default: throw new InvalidArgumentException('azione sconosciuta.');
            }
        } catch (InvalidArgumentException $e) { crm_area_flash('error', 'Non fatto: ' . $e->getMessage()); }
        crm_area_vai($qui);
    }
    $aperta = !$t['chiusa_at'];
    $c = '<p class="ca-briciole"><a href="' . h(crm_area_url('trattative/?fase=' . (int)$t['fase_id'])) . '">&larr; Le trattative</a></p>'
        . '<section class="ca-riquadro"><h1 class="ca-titolo">' . h(crm_vedi($t['titolo'])) . '</h1>'
        . '<p><span class="ca-etichetta">' . h(crm_fase_nome((int)$t['fase_id'])) . '</span>' . ($t['valore'] !== null ? ' &middot; <b>' . h(crm_euro_testo($t['valore'])) . '</b>' : '') . ($t['chiusura'] ? ' &middot; chiusura prevista ' . h(date('d/m/Y', strtotime((string)$t['chiusura']))) : '') . '</p>'
        . ((int)$t['contatto_id'] ? '<p>Con <a href="' . h(crm_area_url('contatti/' . (int)$t['contatto_id'] . '/')) . '">' . h(crm_area_nome($t)) . '</a>' . ($t['azienda'] ? ' (' . h(crm_vedi($t['azienda'])) . ')' : '') . '</p>' : ($t['azienda'] ? '<p>' . h(crm_vedi($t['azienda'])) . '</p>' : ''))
        . ($t['motivo_persa'] !== '' ? '<p class="ca-no">Persa: ' . h(crm_vedi($t['motivo_persa'])) . '</p>' : '');
    if ($aperta) $c .= '<div class="ca-azioni">' . crm_area_pulsante('vinta', 'Segna vinta', [], 'ca-btn ca-btn-fatto', $qui, 'data-ca-conferma="Segnare la trattativa come vinta?"') . '</div>'
        . '<details class="ca-altro"><summary>Segna persa</summary><form method="post" action="' . h($qui) . '" class="ca-modulo">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="persa">'
        . crm_area_campo('motivo', 'Perché è persa', 'text', '', 'off', 'required maxlength="255" placeholder="per esempio: ha scelto un altro"', 'Resta nella cronologia della trattativa e della persona.', 'ca-p-motivo') . '<button type="submit" class="ca-btn ca-btn-pericolo">Segna persa</button></form></details>';
    $c .= crm_area_modulo_sposta($t, $qui, '-s')
        . '<details class="ca-altro"><summary>Cambia titolo, valore e chiusura</summary><form method="post" action="' . h($qui) . '" class="ca-modulo">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="salva">'
        . crm_area_campo('titolo', 'Titolo', 'text', crm_vedi($t['titolo']), 'off', 'required maxlength="190"', '', 'ca-ts-titolo')
        . '<div class="ca-due">' . crm_area_campo('valore', 'Valore in euro', 'text', $t['valore'] !== null ? number_format((float)$t['valore'], 2, ',', '.') : '', 'off', 'inputmode="decimal" placeholder="per esempio: 1.500"', '', 'ca-ts-valore')
        . crm_area_campo('chiusura', 'Chiusura prevista', 'date', (string)($t['chiusura'] ?? ''), 'off', '', '', 'ca-ts-chiusura') . '</div><button type="submit" class="ca-btn">Salva</button></form></details></section>';
    $prevs = crm_preventivi_di($id);
    $c .= '<section class="ca-riquadro" id="ca-t-preventivi"><h2>Preventivi</h2>';
    if ($prevs) {
        $c .= '<ul class="ca-lista">';
        foreach ($prevs as $pv) $c .= '<li><a href="' . h(crm_area_url('preventivi/' . (int)$pv['id'] . '/')) . '"><b>' . h(crm_prev_numero($pv)) . '</b> ' . h(crm_vedi($pv['titolo'])) . '</a> <span class="ca-etichetta ca-pv-' . h($pv['stato']) . '">' . h(CRM_PREV_STATI[$pv['stato']] ?? $pv['stato']) . '</span> <span class="ca-muto">' . h(crm_cent_testo(crm_dec_cent($pv['totale']))) . '</span></li>';
        $c .= '</ul>';
    } else $c .= crm_area_vuoto('Nessun preventivo: crealo qui sotto. Il cliente lo riceve con un\'email e lo accetta online.');
    $c .= '<p>' . crm_area_pulsante('preventivo', 'Crea un preventivo', [], 'ca-btn', $qui) . '</p>' . (!(int)$t['contatto_id'] ? '<p class="ca-aiuto">La trattativa non ha una persona: il preventivo si prepara, ma per mandarlo serve la persona.</p>' : '') . '</section>';
    $att = crm_compiti(['trattativa' => $id, 'vista' => 'aperti']);
    $c .= '<section class="ca-riquadro"><h2>Attività</h2>' . ($att ? '<ul class="ca-lista-att">' . implode('', array_map(fn($x) => crm_area_riga_attivita($x, $qui), $att)) . '</ul>' : crm_area_vuoto('Nessuna attività aperta per questa trattativa.'))
        . '<p class="ca-azioni"><a class="ca-btn ca-btn-secondario" href="' . h(crm_area_url('attivita/nuova/?trattativa=' . $id)) . '">+ Nuova attività</a></p></section>';
    $note = crm_note_di('trattativa_id', $id);
    $c .= '<section class="ca-riquadro"><h2>Note e passaggi</h2><form method="post" action="' . h($qui) . '" class="ca-modulo">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="nota">'
        . crm_area_testo_lungo('testo', 'Nota', '', 'required rows="2" maxlength="5000"', 'ca-tn') . '<button type="submit" class="ca-btn ca-btn-secondario">Salva la nota</button></form>';
    if ($note) {
        $c .= '<ol class="ca-cronologia">';
        foreach ($note as $n) $c .= '<li><time datetime="' . h(str_replace(' ', 'T', (string)$n['creato'])) . '">' . h(date('d/m/Y H:i', strtotime((string)$n['creato']))) . '</time> <span>' . h(crm_vedi($n['testo'])) . '</span></li>';
        $c .= '</ol>';
    }
    $c .= '</section>';
    crm_area_html(crm_vedi($t['titolo']), $c, 200, 'trattative', $u);
}

// ------------------------------------------------------------ Preventivi

function crm_area_preventivi(array $u, array $q, bool $post): never {
    if ($post) crm_area_vai(crm_area_url('preventivi/'));
    $stato = is_string($q['stato'] ?? null) && isset(CRM_PREV_STATI[$q['stato']]) ? (string)$q['stato'] : '';
    $el = crm_preventivi_elenco($stato, 200);
    $c = '<h1 class="ca-titolo">Preventivi</h1><p class="ca-aiuto">Un preventivo nuovo si crea dalla scheda di una trattativa, con "Crea un preventivo".</p><nav class="ca-schede" aria-label="Stato dei preventivi"><a href="' . h(crm_area_url('preventivi/')) . '"' . ($stato === '' ? ' aria-current="page"' : '') . '>Tutti</a>';
    foreach (['bozza', 'inviato', 'visto', 'accettato', 'rifiutato', 'scaduto'] as $k) $c .= '<a href="' . h(crm_area_url('preventivi/?stato=' . $k)) . '"' . ($stato === $k ? ' aria-current="page"' : '') . '>' . h(CRM_PREV_STATI[$k]) . '</a>';
    $c .= '</nav>';
    if (!$el) $c .= crm_area_vuoto($stato !== '' ? 'Nessun preventivo in questo stato: guarda in "Tutti".' : 'Ancora nessun preventivo. Apri una trattativa e tocca "Crea un preventivo".');
    else {
        $c .= '<ul class="ca-preventivi">';
        foreach ($el as $r) $c .= '<li><a href="' . h(crm_area_url('preventivi/' . (int)$r['id'] . '/')) . '"><b>' . h(crm_prev_numero($r)) . '</b> ' . h(crm_vedi($r['titolo'])) . '</a><span class="ca-muto">' . h(crm_area_nome($r)) . ' &middot; ' . h(crm_cent_testo(crm_dec_cent($r['totale']))) . '</span><span class="ca-etichetta ca-pv-' . h($r['stato']) . '">' . h(CRM_PREV_STATI[$r['stato']] ?? $r['stato']) . '</span>' . ((int)$r['viste'] ? '<span class="ca-muto">aperto ' . (int)$r['viste'] . ' volt' . ((int)$r['viste'] === 1 ? 'a' : 'e') . '</span>' : '') . '</li>';
        $c .= '</ul>';
    }
    crm_area_html('Preventivi', $c, 200, 'preventivi', $u);
}

function crm_area_preventivo(array $u, int $id, bool $post): never {
    $p = crm_preventivo($id);
    if (!$p) crm_area_non_trovato($u, 'Questo preventivo');
    $qui = crm_area_url('preventivi/' . $id . '/');
    if ($post) {
        $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
        try {
            switch ($azione) {
                case 'salva': crm_preventivo_salva($id, $_POST); crm_area_flash('success', 'Bozza salvata. I totali sono ricalcolati.'); break;
                case 'elimina':
                    crm_preventivo_elimina($id); crm_area_flash('success', 'Bozza cancellata. Non aveva ancora un numero.');
                    crm_area_vai(crm_area_url('trattative/' . (int)$p['trattativa_id'] . '/'));
                case 'revisione': $r = crm_preventivo_revisione($id); crm_area_flash('success', 'Revisione creata in bozza: cambiala e mandala.'); crm_area_vai(crm_area_url('preventivi/' . $r . '/'));
                case 'invia':
                    $eid = crm_preventivo_invia($id, $_POST);
                    $p2 = crm_preventivo($id);
                    if ($p2 && $p2['stato'] !== 'bozza') crm_area_flash('success', 'Preventivo ' . crm_prev_numero($p2) . ' mandato. Quando il cliente lo apre, lo accetta o lo rifiuta lo trovi qui.');
                    else { $st = db()->prepare('SELECT errore FROM ' . tbl('crm_email') . ' WHERE id = ?'); $st->execute([$eid]); crm_area_flash('error', 'L\'email non è partita (' . ((string)$st->fetchColumn() ?: 'errore sconosciuto') . '): il preventivo resta in bozza, senza numero.'); }
                    break;
                default: throw new InvalidArgumentException('azione sconosciuta.');
            }
        } catch (InvalidArgumentException $e) { crm_area_flash('error', 'Non fatto: ' . $e->getMessage()); }
        crm_area_vai($qui);
    }
    $calc = crm_prev_calcola($p['righe_a'], (int)$p['sconto_bp']);
    $bozza = $p['stato'] === 'bozza';
    $persona = (int)$p['contatto_id'] ? crm_persona((int)$p['contatto_id']) : null;
    $c = '<p class="ca-briciole"><a href="' . h(crm_area_url('trattative/' . (int)$p['trattativa_id'] . '/')) . '">&larr; La trattativa «' . h(crm_vedi($p['trattativa'])) . '»</a></p>'
        . '<section class="ca-riquadro" id="ca-pv"><h1 class="ca-titolo">Preventivo ' . h(crm_prev_numero($p)) . ((int)$p['revisione'] > 1 ? ' <small>(revisione ' . (int)$p['revisione'] . ')</small>' : '') . '</h1>'
        . '<p><span class="ca-etichetta ca-pv-' . h($p['stato']) . '">' . h(CRM_PREV_STATI[$p['stato']] ?? $p['stato']) . '</span> &middot; <b>' . h(crm_cent_testo($calc['totale'])) . '</b> IVA compresa' . ($p['validita'] ? ' &middot; valido fino al ' . h(date('d/m/Y', strtotime((string)$p['validita']))) : '') . '</p>'
        . ($persona ? '<p>Per <a href="' . h(crm_area_url('contatti/' . (int)$p['contatto_id'] . '/')) . '">' . h(crm_area_nome($persona)) . '</a></p>' : '<p class="ca-no">Senza persona: aggiungila alla trattativa nel pannello per poterlo mandare.</p>');
    if (!$bozza) {
        $c .= '<ul class="ca-lista" id="ca-pv-storia"><li>Mandato ' . h(crm_area_quando((string)$p['inviato_at'])) . '</li><li>' . ((int)$p['viste'] ? 'Aperto dal cliente ' . (int)$p['viste'] . ' volt' . ((int)$p['viste'] === 1 ? 'a' : 'e') . ', l\'ultima ' . h(crm_area_quando((string)$p['ultima_vista'])) : 'Il cliente non l\'ha ancora aperto') . '</li>';
        if ($p['stato'] === 'accettato') $c .= '<li class="ca-si"><span aria-hidden="true">&#10003;</span> Accettato da <b>' . h(crm_vedi($p['deciso_nome'])) . '</b> ' . h(crm_area_quando((string)$p['deciso_at'])) . '</li>';
        if ($p['stato'] === 'rifiutato') $c .= '<li class="ca-no"><span aria-hidden="true">&#10007;</span> Rifiutato ' . h(crm_area_quando((string)$p['deciso_at'])) . (trim((string)$p['motivo']) !== '' ? ': «' . h(crm_vedi($p['motivo'])) . '»' : '') . '</li>';
        if ($p['stato'] === 'scaduto') $c .= '<li class="ca-no"><span aria-hidden="true">&#10007;</span> Scaduto il ' . h(date('d/m/Y', strtotime((string)$p['validita']))) . ($p['rinnovo_at'] ? '. Il cliente ha chiesto il rinnovo.' : '') . '</li>';
        $c .= '</ul><p class="ca-azioni"><a class="ca-btn ca-btn-secondario" href="' . h(crm_prev_link((string)$p['codice'])) . '" target="_blank" rel="noopener">Apri la pagina del cliente</a> '
            . (!in_array($p['stato'], ['accettato', 'sostituito'], true) ? crm_area_pulsante('revisione', 'Fai una revisione', [], 'ca-btn', $qui) : '') . '</p>'
            . '<p class="ca-aiuto">Un preventivo mandato non si modifica più: per cambiarlo fai una revisione.</p>';
    }
    $c .= '</section>';
    if ($bozza) {
        $righe = $calc['righe'];
        for ($k = 0; $k < 2; $k++) $righe[] = ['desc' => '', 'qta' => 1000, 'prezzo' => 0, 'iva' => 220, 'sconto' => 0, 'prodotto' => '', 'netto' => null, 'vuota' => true];
        $c .= '<form method="post" action="' . h($qui) . '" class="ca-riquadro ca-modulo" id="ca-pv-righe"><h2>Le righe</h2>' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="salva">'
            . crm_area_campo('titolo', 'Titolo', 'text', crm_vedi($p['titolo']), 'off', 'required maxlength="190"', '', 'ca-pv-titolo');
        foreach ($righe as $i => $r) {
            $n = $i + 1;
            $c .= '<fieldset class="ca-gruppo ca-pv-riga' . (!empty($r['vuota']) ? ' ca-pv-vuota' : '') . '"><legend>Riga ' . $n . (!empty($r['vuota']) ? ' (vuota: si scrive se serve)' : '') . '</legend>'
                . '<input type="hidden" name="prodotto[]" value="' . h((string)$r['prodotto']) . '">'
                . crm_area_testo_lungo('desc[]', 'Descrizione', crm_vedi((string)$r['desc']), 'rows="2" maxlength="500"', 'ca-pv-d' . $n)
                . '<div class="ca-quattro">' . crm_area_campo('qta[]', 'Quantità', 'text', crm_scalato_testo((int)$r['qta'], 3), 'off', 'inputmode="decimal"', '', 'ca-pv-q' . $n)
                . crm_area_campo('prezzo[]', 'Prezzo (euro, IVA esclusa)', 'text', !empty($r['vuota']) ? '' : crm_cent_campo((int)$r['prezzo']), 'off', 'inputmode="decimal" placeholder="per esempio: 1.250,00"', '', 'ca-pv-p' . $n)
                . crm_area_campo('iva[]', 'IVA %', 'text', crm_scalato_testo((int)$r['iva'], 1), 'off', 'inputmode="decimal"', '', 'ca-pv-i' . $n)
                . crm_area_campo('sconto[]', 'Sconto %', 'text', (int)$r['sconto'] ? crm_scalato_testo((int)$r['sconto'], 2) : '', 'off', 'inputmode="decimal" placeholder="0"', '', 'ca-pv-s' . $n) . '</div>'
                . ($r['netto'] !== null ? '<p class="ca-muto">Importo: ' . h(crm_cent_testo((int)$r['netto'])) . '</p>' : '') . '</fieldset>';
        }
        $c .= '<p class="ca-aiuto">Le righe vuote non entrano. Per altre righe salva: ne compaiono due nuove.</p>'
            . '<div class="ca-due">' . crm_area_campo('sconto_tot', 'Sconto sul totale, in % (facoltativo)', 'text', (int)$p['sconto_bp'] ? crm_scalato_testo((int)$p['sconto_bp'], 2) : '', 'off', 'inputmode="decimal" placeholder="per esempio: 5"', '', 'ca-pv-sc')
            . crm_area_campo('validita', 'Valido fino al', 'date', (string)$p['validita'], 'off', 'required', '', 'ca-pv-val') . '</div>'
            . crm_area_testo_lungo('note', 'Note per il cliente (facoltative)', crm_vedi((string)$p['note']), 'rows="3" maxlength="5000"', 'ca-pv-note')
            . crm_area_testo_lungo('condizioni', 'Condizioni', crm_vedi((string)$p['condizioni']), 'rows="4" maxlength="5000"', 'ca-pv-cond')
            . '<dl class="ca-totali">' . ((int)$p['sconto_bp'] ? '<dt>Sconto sul totale</dt><dd>-' . h(crm_cent_testo($calc['sconto'])) . '</dd>' : '') . '<dt>Imponibile</dt><dd>' . h(crm_cent_testo($calc['imponibile'])) . '</dd><dt>IVA</dt><dd>' . h(crm_cent_testo($calc['iva'])) . '</dd><dt>Totale</dt><dd><b>' . h(crm_cent_testo($calc['totale'])) . '</b></dd></dl>'
            . '<button type="submit" class="ca-btn ca-btn-largo">Salva la bozza</button></form>';
        $mittenti = crm_email_mittenti();
        [$puo, $perche] = $persona ? crm_email_puo($persona) : [false, 'La trattativa non ha una persona: per mandare il preventivo serve la persona.'];
        $c .= '<section class="ca-riquadro" id="ca-pv-manda"><h2>Manda al cliente</h2>';
        if (!$puo) $c .= '<p class="ca-msg ca-msg-info" role="status">' . h($perche) . '</p>';
        elseif (!$mittenti) $c .= '<p class="ca-msg ca-msg-info" role="status">Per mandarlo serve l\'indirizzo del mittente del sito: chiedi all\'amministratore.</p>';
        elseif (!$p['righe_a']) $c .= crm_area_vuoto('Prima scrivi almeno una riga e salva la bozza.');
        else {
            $link = crm_prev_link(crm_prev_codice($id));
            $c .= '<form method="post" action="' . h($qui) . '" class="ca-modulo">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="invia"><input type="hidden" name="mittente" value="' . h((string)array_key_first($mittenti)) . '">'
                . '<p class="ca-aiuto">Parte con l\'email del CRM, dal tuo nome, a ' . h((string)$persona['email']) . ', con il link alla pagina del preventivo. Dopo l\'invio prende il numero e non si modifica più.</p>'
                . crm_area_campo('oggetto', 'Oggetto', 'text', 'Preventivo: ' . crm_vedi($p['titolo']), 'off', 'required maxlength="200"', '', 'ca-pv-ogg')
                . crm_area_testo_lungo('testo', 'Testo', crm_prev_testo_email($p + ['nome' => $persona['nome']], $link), 'required rows="9" maxlength="50000"', 'ca-pv-testo', 'Se togli il link, lo rimettiamo in fondo.')
                . '<button type="submit" class="ca-btn ca-btn-largo" data-ca-conferma="Mandare il preventivo a ' . h((string)$persona['email']) . '? Dopo l\'invio non si modifica più.">Manda il preventivo</button></form>';
        }
        $c .= '</section><form method="post" action="' . h($qui) . '" class="ca-pericolo">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="elimina"><button type="submit" class="ca-btn ca-btn-pericolo" data-ca-conferma="Cancellare la bozza del preventivo?">Cancella la bozza</button></form>';
    } else {
        $c .= '<section class="ca-riquadro"><h2>Le righe</h2><ul class="ca-righe">';
        foreach ($calc['righe'] as $r) $c .= '<li><span>' . nl2br(h(crm_vedi((string)$r['desc']))) . '</span><span class="ca-muto">' . h(crm_scalato_testo((int)$r['qta'], 3)) . ' x ' . h(crm_cent_testo((int)$r['prezzo'])) . ', IVA ' . h(crm_scalato_testo((int)$r['iva'], 1)) . '%' . ((int)$r['sconto'] ? ', sconto ' . h(crm_scalato_testo((int)$r['sconto'], 2)) . '%' : '') . '</span><b>' . h(crm_cent_testo((int)$r['netto'])) . '</b></li>';
        $c .= '</ul><dl class="ca-totali"><dt>Imponibile</dt><dd>' . h(crm_cent_testo($calc['imponibile'])) . '</dd><dt>IVA</dt><dd>' . h(crm_cent_testo($calc['iva'])) . '</dd><dt>Totale</dt><dd><b>' . h(crm_cent_testo($calc['totale'])) . '</b></dd></dl></section>';
    }
    crm_area_html('Preventivo ' . crm_prev_numero($p), $c, 200, 'preventivi', $u);
}

// ------------------------------------------------------------ Il mio accesso

function crm_area_accesso(array $u, bool $post): never {
    if (!function_exists('sicurezza_qr_svg')) require_once cms_radice() . '/includes/sicurezza-qr.php';
    if (!function_exists('sicurezza_password_errore')) require_once cms_radice() . '/includes/sicurezza-password.php';
    $qui = crm_area_url('accesso/');
    $obbligo = sicurezza_cfg()['totp_admin'] && $u['role'] === 'admin';
    if ($post) {
        $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
        $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $ancora = '';
        // 3.16.0: le chiamate di passkey.js (risposte in JSON): sfida per un dispositivo nuovo con la password, registrazione, "no grazie".
        if (in_array($azione, ['passkey_opzioni', 'passkey_registra', 'passkey_invito_no'], true) && function_exists('passkey_json')) {
            try {
                if ($azione === 'passkey_invito_no') { save_setting('passkey_invito_no_' . (int)$u['id'], date('Y-m-d H:i:s')); passkey_json(['ok' => true]); }
                if (($pkStato = passkey_stato()) !== '') passkey_json(['errore' => $pkStato], 400);
                if ($azione === 'passkey_opzioni') {
                    $pkNome = passkey_nome_pulito($_POST['nome'] ?? '');
                    if ($pkNome === '') passkey_json(['errore' => 'Scrivi un nome per il dispositivo, per esempio "Telefono di Marco".'], 400);
                    if (!sicurezza_limite('passkey_pw:' . (int)$u['id'], 10, 900)) passkey_json(['errore' => 'Troppi tentativi: aspetta un quarto d\'ora e riprova.'], 429);
                    if (!sicurezza_password_verifica($u, $pw)) {
                        sicurezza_log('passkey_rifiutata', (string)$u['username'], (int)$u['id'], 'password sbagliata per aggiungere un dispositivo (area CRM)');
                        passkey_json(['errore' => 'La password non è giusta: scrivi quella con cui entri nel CRM.'], 403);
                    }
                    passkey_json(['opzioni' => passkey_opzioni_nuova($u, 'crm', $pkNome)]);
                }
                try { passkey_registra($u, $_POST, 'crm'); }
                catch (RuntimeException $e) {
                    sicurezza_log('passkey_rifiutata', (string)$u['username'], (int)$u['id'], 'registrazione (area CRM): ' . mb_substr($e->getMessage(), 0, 200));
                    passkey_json(['errore' => $e->getMessage() === 'dispositivo già registrato' ? 'Questo dispositivo è già registrato per il tuo accesso.' : 'Il dispositivo non è stato registrato: la richiesta è scaduta o non torna. Ricarica la pagina e riprova.'], 400);
                }
                crm_area_flash('success', 'Fatto: da adesso puoi entrare con l\'impronta, il volto o il PIN di questo dispositivo.');
                passkey_json(['ok' => true, 'vai' => $qui . '#ca-pk']);
            } catch (InvalidArgumentException $e) { passkey_json(['errore' => 'Non fatto: ' . $e->getMessage()], 400); }
            catch (Throwable $e) { error_log('area CRM, passkey: ' . $e->getMessage()); passkey_json(['errore' => 'Errore temporaneo: riprova fra poco.'], 500); }
        }
        try {
            switch ($azione) {
                case 'aspetto': // 2.55.0: l'aspetto dell'area, per sé (impostazione crm_area_aspetto_<id>)
                    $ancora = '#ca-aspetto';
                    $scelto = $_POST['aspetto'] ?? null;
                    if (!crm_area_aspetto_salva((int)$u['id'], $scelto)) throw new InvalidArgumentException('scegli uno dei cinque aspetti.');
                    crm_area_flash('success', 'Aspetto cambiato: ' . CRM_AREA_ASPETTI[$scelto]['nome'] . '. Vale solo per te, su ogni dispositivo da cui entri.');
                    break;
                case 'password':
                    if (!sicurezza_password_verifica($u, $pw)) throw new InvalidArgumentException('la password di adesso è sbagliata.');
                    $p1 = is_string($_POST['nuova'] ?? null) ? $_POST['nuova'] : ''; $p2 = is_string($_POST['nuova2'] ?? null) ? $_POST['nuova2'] : '';
                    if (($e = sicurezza_password_errore($p1, (string)$u['username'], (string)$u['email'])) !== '') throw new InvalidArgumentException($e);
                    if ($p1 !== $p2) throw new InvalidArgumentException('le due password nuove sono diverse.');
                    sicurezza_password_imposta((int)$u['id'], $p1, true);
                    sicurezza_log('password_cambiata', (string)$u['username'], (int)$u['id'], 'area CRM');
                    crm_area_flash('success', 'Password cambiata. Sugli altri dispositivi devi entrare di nuovo.');
                    break;
                case 'totp_inizia': $_SESSION['totp_bozza'] = sicurezza_totp_segreto(); break;
                case 'totp_conferma':
                    $segreto = (string)($_SESSION['totp_bozza'] ?? '');
                    $passo = $segreto !== '' ? sicurezza_totp_verifica($segreto, is_string($_POST['codice'] ?? null) ? $_POST['codice'] : '') : 0;
                    if ($passo === 0) throw new InvalidArgumentException('il codice non corrisponde: controlla l\'ora del telefono e riprova.');
                    [$chiaro, $hash] = sicurezza_recupero_genera();
                    db()->prepare('UPDATE ' . tbl('users') . ' SET totp_segreto = ?, totp_attivo = 1, totp_recupero = ?, totp_ultimo = ? WHERE id = ?')->execute([$segreto, json_encode($hash), $passo, (int)$u['id']]);
                    unset($_SESSION['totp_bozza']);
                    $_SESSION['recupero_mostra'] = $chiaro;
                    sicurezza_log('2fa_attivato', (string)$u['username'], (int)$u['id'], 'area CRM');
                    crm_area_flash('success', 'Secondo fattore attivo. Salva adesso i codici di recupero: non si rivedono più.');
                    break;
                case 'totp_spegni':
                    if ($obbligo) throw new InvalidArgumentException('il secondo fattore è obbligatorio per gli amministratori di questo sito.');
                    if (!sicurezza_password_verifica($u, $pw)) throw new InvalidArgumentException('password sbagliata.');
                    db()->prepare('UPDATE ' . tbl('users') . ' SET totp_segreto = \'\', totp_attivo = 0, totp_recupero = NULL WHERE id = ?')->execute([(int)$u['id']]);
                    sicurezza_log('2fa_disattivato', (string)$u['username'], (int)$u['id'], 'area CRM');
                    crm_area_flash('success', 'Secondo fattore spento.');
                    break;
                case 'passkey_rinomina': // 3.16.0
                    $ancora = '#ca-pk';
                    if (!function_exists('passkey_rinomina') || !passkey_rinomina((int)$u['id'], (int)($_POST['id'] ?? 0), $_POST['nome'] ?? '')) throw new InvalidArgumentException('dispositivo non trovato fra i tuoi.');
                    crm_area_flash('success', 'Nome del dispositivo cambiato.');
                    break;
                case 'passkey_togli': // 3.16.0
                    $ancora = '#ca-pk';
                    $pkNome = function_exists('passkey_togli') ? passkey_togli((int)$u['id'], (int)($_POST['id'] ?? 0)) : '';
                    if ($pkNome === '') throw new InvalidArgumentException('dispositivo non trovato fra i tuoi.');
                    sicurezza_log('passkey_tolta', (string)$u['username'], (int)$u['id'], 'dispositivo "' . $pkNome . '", area CRM');
                    crm_area_flash('success', 'Tolto "' . $pkNome . '": da quel dispositivo non si entra più con l\'impronta.');
                    break;
                case 'esci_tutti':
                    $n = sicurezza_sessioni_chiudi((int)$u['id'], true);
                    crm_area_flash('success', 'Chiuse ' . $n . ' altre sessioni. Questa resta aperta.');
                    break;
                default: throw new InvalidArgumentException('azione sconosciuta.');
            }
        } catch (InvalidArgumentException $e) { crm_area_flash('error', 'Non fatto: ' . $e->getMessage()); }
        crm_area_vai($qui . $ancora);
    }
    $codici = $_SESSION['recupero_mostra'] ?? null;
    unset($_SESSION['recupero_mostra']);
    $bozza = (string)($_SESSION['totp_bozza'] ?? '');
    $c = '<h1 class="ca-titolo">Il mio accesso</h1>';
    if (is_array($codici) && $codici) $c .= '<section class="ca-riquadro ca-attenzione"><h2>Codici di recupero: salvali adesso</h2><p>Ognuno vale una volta sola e ti fa entrare se perdi il telefono. Questa è l\'unica volta che li vedi.</p><ul class="ca-codici">' . implode('', array_map(fn($x) => '<li>' . h((string)$x) . '</li>', $codici)) . '</ul></section>';
    $c .= '<section class="ca-riquadro"><h2>Chi sei</h2><p><b>' . h((string)($u['display_name'] ?: $u['username'])) . '</b> &middot; ' . h($u['role'] === 'admin' ? 'amministratore' : 'commerciale') . '<br><span class="ca-muto">Nome utente ' . h((string)$u['username']) . ' &middot; ' . h((string)$u['email']) . '</span></p></section>';
    $c .= crm_area_scelta_aspetto($u, $qui);
    $c .= '<form method="post" action="' . h($qui) . '" class="ca-riquadro ca-modulo" id="ca-password"><h2>Cambia la password</h2>' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="password">'
        . crm_area_campo('password', 'La password di adesso', 'password', '', 'current-password', 'required maxlength="300"', '', 'ca-pw-ora')
        . crm_area_campo('nuova', 'La password nuova', 'password', '', 'new-password', 'required maxlength="200" minlength="12"', 'Almeno 12 caratteri, non fra le più comuni.', 'ca-pw-nuova')
        . crm_area_campo('nuova2', 'Ripeti la password nuova', 'password', '', 'new-password', 'required maxlength="200"', '', 'ca-pw-nuova2')
        . '<button type="submit" class="ca-btn">Cambia la password</button></form>';
    $c .= '<section class="ca-riquadro" id="ca-2fa"><h2>Secondo fattore (app di autenticazione)</h2>';
    if (!empty($u['totp_attivo'])) {
        $c .= '<p class="ca-si"><span aria-hidden="true">&#10003;</span> Attivo: all\'accesso, dopo la password, il CRM chiede il codice a sei cifre dell\'app.</p>';
        if (!$obbligo) $c .= '<form method="post" action="' . h($qui) . '" class="ca-modulo">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="totp_spegni">'
            . crm_area_campo('password', 'La tua password (per spegnerlo)', 'password', '', 'current-password', 'required maxlength="300"', '', 'ca-2fa-pw') . '<button type="submit" class="ca-btn ca-btn-pericolo" data-ca-conferma="Spegnere il secondo fattore?">Spegni il secondo fattore</button></form>';
    } elseif ($bozza !== '') {
        $uri = sicurezza_totp_uri($bozza, (string)$u['username']);
        $c .= '<ol class="ca-passi"><li>Apri l\'app di autenticazione del telefono (per esempio Google Authenticator o Microsoft Authenticator) e aggiungi un account.</li><li>Inquadra questo codice, oppure scrivi la chiave: <code class="ca-indirizzo">' . h(chunk_split($bozza, 4, ' ')) . '</code></li><li>Scrivi qui sotto il codice a sei cifre che ti mostra l\'app.</li></ol>'
            . '<div class="ca-qr">' . sicurezza_qr_svg($uri, 4, 4) . '</div>'
            . '<form method="post" action="' . h($qui) . '" class="ca-modulo">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="totp_conferma">'
            . crm_area_campo('codice', 'Il codice a sei cifre', 'text', '', 'one-time-code', 'required inputmode="numeric" pattern="[0-9]{6}" maxlength="6"', '', 'ca-2fa-codice') . '<button type="submit" class="ca-btn">Attiva il secondo fattore</button></form>';
    } else {
        $c .= '<p>Spento. Con il secondo fattore, per entrare serve anche il codice dell\'app del telefono: chi scopre la tua password non entra lo stesso.</p>' . crm_area_pulsante('totp_inizia', 'Attiva il secondo fattore', [], 'ca-btn', $qui);
    }
    $c .= '</section>' . crm_area_passkey_riquadro($u, $qui);
    $c .= '<section class="ca-riquadro"><h2>Gli altri dispositivi</h2><p>Hai perso il telefono, o sei entrato da un computer non tuo? Chiudi tutte le altre sessioni (questa resta aperta).</p>'
        . crm_area_pulsante('esci_tutti', 'Esci da tutti gli altri dispositivi', [], 'ca-btn ca-btn-secondario', $qui, 'data-ca-conferma="Chiudere tutte le altre sessioni?"') . '</section>'
        . '<section class="ca-riquadro" id="ca-guida-link"><h2>La guida</h2><p>Una scheda per ogni cosa da fare nel CRM, con i passi e le schermate. In ogni pagina la apri anche con il pulsante <b>?</b> in alto.</p><p><a class="ca-btn ca-btn-secondario" href="' . h(crm_area_url('guida/')) . '">Apri la guida</a></p></section>'
        . '<p class="ca-sotto"><a href="' . h(crm_area_url('benvenuto/')) . '">Come metterla sul telefono</a></p>';
    crm_area_html('Il mio accesso', $c, 200, 'accesso', $u);
}

/**
 * 3.16.0: "Entra con l'impronta o il volto" in Il mio accesso dell'area: elenco dei dispositivi (Rinomina, Togli) e "Aggiungi questo
 * dispositivo" (nome e password, poi passkey.js). Dove non si può, il motivo in parole semplici.
 */
function crm_area_passkey_riquadro(array $u, string $qui): string {
    if (!function_exists('passkey_stato')) return '';
    $stato = passkey_stato();
    $mie = (int)get_setting('passkey_n', '0') > 0 ? passkey_di((int)$u['id']) : [];
    $h = '<section class="ca-riquadro" id="ca-pk"><h2>Entra con l\'impronta o il volto</h2><p>Registra il telefono o il computer: la prossima volta entri con l\'impronta, il volto o il PIN del dispositivo, senza nome utente e password. Il sistema si chiama <b>passkey</b>: con questo nome lo trovi nelle impostazioni del telefono. Vale anche come secondo fattore.</p>';
    if ($mie) {
        $h .= '<ul class="ca-pk-elenco">';
        foreach ($mie as $pk) {
            $h .= '<li><p><b>' . h((string)$pk['nome']) . '</b><br><span class="ca-muto">Aggiunto ' . h(passkey_quando($pk['creata'])) . ' &middot; ultimo accesso ' . h(passkey_quando($pk['ultimo_uso'])) . '</span></p>'
                . '<details class="ca-pk-rinomina"><summary class="ca-btn ca-btn-secondario">Rinomina</summary><form method="post" action="' . h($qui) . '" class="ca-modulo">' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="passkey_rinomina"><input type="hidden" name="id" value="' . (int)$pk['id'] . '">'
                . crm_area_campo('nome', 'Nome nuovo', 'text', (string)$pk['nome'], 'off', 'required maxlength="60"', '', 'ca-pk-nome-' . (int)$pk['id']) . '<button type="submit" class="ca-btn">Salva il nome</button></form></details>'
                . crm_area_pulsante('passkey_togli', 'Togli', ['id' => (int)$pk['id']], 'ca-btn ca-btn-pericolo', $qui, 'data-ca-conferma="Togliere questo dispositivo? Da lì non entrerai più con l\'impronta (con nome e password sì)."') . '</li>';
        }
        $h .= '</ul>';
    } else {
        $h .= '<p class="ca-vuoto">Nessun dispositivo registrato. Aggiungi questo qui sotto: ti servono la tua password e il telefono o il computer con l\'impronta, il volto o un PIN.</p>';
    }
    if ($stato !== '') return $h . '<p class="ca-msg ca-msg-info" role="status"><b>Da qui non si può aggiungere un dispositivo.</b> ' . h($stato) . '</p></section>';
    return $h . '<form method="post" action="' . h($qui) . '" class="ca-modulo" data-passkey-aggiungi id="ca-pk-aggiungi"><h3>Aggiungi questo dispositivo</h3>' . crm_area_campo_gettone()
        . crm_area_campo('nome', 'Come lo chiami', 'text', '', 'off', 'required maxlength="60" placeholder="per esempio: Telefono di Marco"', 'Un nome per riconoscerlo nell\'elenco.', 'ca-pk-nome')
        . crm_area_campo('password', 'La tua password (per conferma)', 'password', '', 'current-password', 'required maxlength="300"', '', 'ca-pk-pw')
        . '<button type="submit" class="ca-btn">Aggiungi questo dispositivo</button><p class="ca-msg pk-msg" data-passkey-msg hidden></p></form>' . crm_area_passkey_js() . '</section>';
}

/** 3.16.0: dopo un accesso con la password, l'invito a usare l'impronta (una volta; passkey.js lo mostra solo se il dispositivo può). */
function crm_area_passkey_invito(array $u): string {
    if (empty($_SESSION['pk_invito'])) return '';
    unset($_SESSION['pk_invito']);
    if (!function_exists('passkey_invito_per') || !passkey_invito_per($u)) return '';
    return '<section class="ca-msg ca-msg-info ca-pk-invito" data-passkey-invito hidden aria-label="Entra con l\'impronta"><p><b>Vuoi entrare con l\'impronta la prossima volta?</b> Con il volto, l\'impronta o il PIN di questo dispositivo, senza scrivere la password.</p>'
        . '<p class="ca-pk-invito-azioni"><a class="ca-btn" href="' . h(crm_area_url('accesso/') . '#ca-pk') . '">Sì, configurala</a> '
        . '<button type="button" class="ca-btn ca-btn-secondario" data-passkey-no data-url="' . h(crm_area_url('accesso/')) . '" data-campo="_crm" data-valore="' . h(crm_area_gettone()) . '">No, grazie</button> '
        . '<button type="button" class="ca-link" data-passkey-chiudi>Chiudi</button></p></section>' . crm_area_passkey_js();
}

// ------------------------------------------------------------ L'aspetto (2.55.0)

/**
 * La scelta dell'aspetto in "Il mio accesso": cinque carte con l'anteprima disegnata (colori fissi di ogni aspetto, senza testo)
 * e il nome. Con JavaScript la scelta si salva al tocco (area.js, data-ca-aspetti); senza, con il pulsante.
 */
function crm_area_scelta_aspetto(array $u, string $qui): string {
    $mio = crm_area_aspetto($u);
    $h = '<form method="post" action="' . h($qui) . '" class="ca-riquadro ca-modulo" id="ca-aspetto" data-ca-aspetti><h2>L\'aspetto dell\'area</h2>' . crm_area_campo_gettone() . '<input type="hidden" name="azione" value="aspetto">'
        . '<p class="ca-aiuto" id="ca-aspetto-aiuto">Scegli i colori e la disposizione che preferisci: valgono solo per te, su ogni dispositivo da cui entri. Gli altri commerciali non vedono la tua scelta.</p>'
        . '<fieldset class="ca-aspetti" aria-describedby="ca-aspetto-aiuto"><legend class="sr-solo">Scegli l\'aspetto</legend>';
    foreach (CRM_AREA_ASPETTI as $k => $a) {
        $h .= '<label class="ca-aspetto-carta' . ($k === $mio ? ' ca-in-uso' : '') . '" for="ca-asp-' . $k . '"><input type="radio" id="ca-asp-' . $k . '" name="aspetto" value="' . $k . '"' . ($k === $mio ? ' checked' : '') . '>'
            . '<span class="ca-anteprima ca-anteprima-' . $k . '" aria-hidden="true"><span class="ca-ap-menu"></span><span class="ca-ap-titolo"></span><span class="ca-ap-riga"></span><span class="ca-ap-riga ca-ap-corta"></span><span class="ca-ap-btn"></span></span>'
            . '<span class="ca-aspetto-testo"><b class="ca-aspetto-nome">' . h($a['nome']) . '</b>' . ($k === $mio ? ' <span class="ca-etichetta">In uso</span>' : '') . ($k === CRM_AREA_ASPETTO_PREDEFINITO ? ' <span class="ca-muto">(di partenza)</span>' : '')
            . '<span class="ca-aspetto-desc">' . h($a['descrizione']) . '</span></span></label>';
    }
    return $h . '</fieldset><button type="submit" class="ca-btn" data-ca-aspetto-salva>Usa l\'aspetto scelto</button></form>';
}

// ------------------------------------------------------------ Il calendario del mese (2.55.0)

/** Le schede del calendario: Mese e Settimana. */
function crm_area_schede_calendario(string $vista, string $giorno): string {
    return '<nav class="ca-schede" aria-label="Vista del calendario"><a href="' . h(crm_area_url('calendario/?giorno=' . $giorno)) . '"' . ($vista === 'mese' ? ' aria-current="page"' : '') . '>Mese</a>'
        . '<a href="' . h(crm_area_url('calendario/?d=' . $giorno)) . '"' . ($vista === 'settimana' ? ' aria-current="page"' : '') . '>Settimana</a></nav>';
}

/**
 * Le voci del calendario fra due giorni (AAAA-MM-GG compresi), per giorno e in ordine di ora. Niente doppioni: le attività del
 * CRM sono quelle di crm_calendario_eventi() (solo le proprie: anche l'amministratore, dall'area, vede le sue, come nella
 * settimana); con l'addon Prenotazioni acceso si aggiungono le voci che gli altri addon danno all'Agenda (filtro agenda_voci),
 * senza quelle del CRM, che ci sono già. Ogni voce: ts, fine, ora, titolo, stato (futura, passata, fatta) e, per il CRM, la riga.
 */
function crm_area_voci_calendario(string $da, string $a): array {
    $out = [];
    $adesso = time();
    foreach (crm_calendario_eventi($da, $a) as $g => $l) foreach ($l as $x) {
        if (crm_admin() && (int)$x['commerciale_id'] !== crm_uid()) continue;
        $ts = (int)strtotime((string)$x['scadenza']);
        $out[$g][] = ['ts' => $ts, 'fine' => $ts + 60 * max(5, (int)$x['durata']), 'ora' => date('H:i', $ts), 'titolo' => crm_vedi($x['titolo']), 'tipo' => CRM_TIPI_COMPITO[$x['tipo']] ?? 'Attività',
            'stato' => $x['fatto_at'] ? 'fatta' : ($ts < $adesso ? 'passata' : 'futura'), 'dettaglio' => '', 'riga' => $x];
    }
    if (crm_prenotazioni_accese()) {
        $voci = [];
        try { $voci = (array)cms_filtro('agenda_voci', [], strtotime($da . ' 00:00:00'), strtotime($a . ' 00:00:00 +1 day')); } catch (Throwable $e) { error_log('area CRM, agenda_voci: ' . $e->getMessage()); }
        foreach ($voci as $v) {
            if (!is_array($v) || !isset($v['inizio']) || ($v['gruppo'] ?? '') === 'CRM') continue;
            $ts = (int)$v['inizio'];
            $out[date('Y-m-d', $ts)][] = ['ts' => $ts, 'fine' => (int)($v['fine'] ?? $ts), 'ora' => date('H:i', $ts), 'titolo' => (string)($v['titolo'] ?? ''), 'tipo' => (string)($v['gruppo'] ?? 'Agenda'),
                'stato' => !empty($v['fatto']) ? 'fatta' : ($ts < $adesso ? 'passata' : 'futura'), 'dettaglio' => (string)($v['dettaglio'] ?? ''), 'riga' => null];
        }
    }
    foreach ($out as &$l) usort($l, fn($x, $y) => $x['ts'] <=> $y['ts']);
    unset($l);
    return $out;
}

/** Lo stato di una voce in parole (anche per chi non distingue i colori: c'è sempre il segno e la parola). */
const CRM_AREA_STATI = ['futura' => 'In programma', 'passata' => 'Passato', 'fatta' => 'Fatto'];

/**
 * Il calendario del mese: la griglia (lunedì-domenica) con le voci di ogni giorno, i passati e i futuri distinti dal segno
 * (pieno in programma, vuoto passato, spunta fatto) oltre che dal colore, oggi segnato; sotto (al telefono) o accanto (al
 * computer) i dettagli del giorno scelto (?giorno=AAAA-MM-GG), oggi se il mese è quello di oggi. Ogni giorno è un link vero:
 * senza JavaScript la pagina si ricarica, con JavaScript (area.js) cambia solo il riquadro del giorno.
 */
function crm_area_mese(array $u, array $q): never {
    $oggi = date('Y-m-d');
    $scelto = crm_data_valida($q['giorno'] ?? null);
    $mese = is_string($q['mese'] ?? null) && preg_match('~^(\d{4})-(0[1-9]|1[0-2])$~', $q['mese'], $mm) && (int)$mm[1] >= 2000 && (int)$mm[1] <= 2100 ? $q['mese'] : '';
    if ($scelto) $mese = substr($scelto, 0, 7);
    if ($mese === '') $mese = substr($oggi, 0, 7);
    if (!$scelto && $mese === substr($oggi, 0, 7)) $scelto = $oggi;
    $primo = $mese . '-01';
    $tsPrimo = strtotime($primo . ' 12:00:00');
    $ultimo = date('Y-m-t', $tsPrimo);
    $inizio = date('Y-m-d', strtotime($primo . ' 12:00:00 -' . ((int)date('N', $tsPrimo) - 1) . ' day'));
    $fine = date('Y-m-d', strtotime($ultimo . ' 12:00:00 +' . (7 - (int)date('N', strtotime($ultimo . ' 12:00:00'))) . ' day'));
    $voci = crm_area_voci_calendario($inizio, $fine);
    $prima = date('Y-m', strtotime($primo . ' 12:00:00 -1 month'));
    $dopo = date('Y-m', strtotime($primo . ' 12:00:00 +1 month'));
    $nomeMese = CRM_MESI[(int)date('n', $tsPrimo)] . ' ' . date('Y', $tsPrimo);
    $link = fn(string $g) => crm_area_url('calendario/?giorno=' . $g);

    $c = '<div class="ca-testa-pagina"><h1 class="ca-titolo">Calendario</h1><a class="ca-btn" href="' . h(crm_area_url('attivita/nuova/?tipo=appuntamento&giorno=' . ($scelto && $scelto >= $oggi ? $scelto : $oggi))) . '">+ Appuntamento</a></div>'
        . crm_area_schede_calendario('mese', $scelto ?: $primo)
        . '<div class="ca-cal-disposizione" data-ca-calendario>'
        . '<section class="ca-cal-mese" aria-labelledby="ca-mese-titolo"><div class="ca-cal-nav">'
        . '<a class="ca-btn ca-btn-secondario" href="' . h(crm_area_url('calendario/?mese=' . $prima)) . '"><span aria-hidden="true">&larr;</span> Mese prima</a>'
        . '<h2 id="ca-mese-titolo" class="ca-cal-mese-nome">' . h(ucfirst($nomeMese)) . '</h2>'
        . '<a class="ca-btn ca-btn-secondario" href="' . h(crm_area_url('calendario/?mese=' . $dopo)) . '">Mese dopo <span aria-hidden="true">&rarr;</span></a></div>'
        . '<p class="ca-cal-legenda"><span><span class="ca-segno ca-segno-futura" aria-hidden="true"></span> in programma</span> <span><span class="ca-segno ca-segno-passata" aria-hidden="true"></span> passato</span> <span><span class="ca-segno ca-segno-fatta" aria-hidden="true"></span> fatto</span>'
        . ($mese !== substr($oggi, 0, 7) ? ' <a class="ca-cal-oggi-link" href="' . h($link($oggi)) . '">Torna a oggi</a>' : '') . '</p>'
        . '<table class="ca-cal"><caption class="sr-solo">' . h(ucfirst($nomeMese)) . ': tocca un giorno per vederne i dettagli</caption><thead><tr>';
    foreach (CRM_GIORNI as $gn) $c .= '<th scope="col"><abbr title="' . h($gn) . '">' . h(ucfirst(mb_substr($gn, 0, 3))) . '</abbr></th>';
    $c .= '</tr></thead><tbody>';
    for ($t = strtotime($inizio . ' 12:00:00'), $i = 0; date('Y-m-d', $t) <= $fine; $t = strtotime('+1 day', $t), $i++) {
        $g = date('Y-m-d', $t);
        if ($i % 7 === 0) $c .= '<tr>';
        $l = $voci[$g] ?? [];
        $conta = ['futura' => 0, 'passata' => 0, 'fatta' => 0];
        foreach ($l as $v) $conta[$v['stato']]++;
        $parole = [];
        if ($conta['futura']) $parole[] = $conta['futura'] . ' in programma';
        if ($conta['passata']) $parole[] = $conta['passata'] . ($conta['passata'] === 1 ? ' passata non fatta' : ' passate non fatte');
        if ($conta['fatta']) $parole[] = $conta['fatta'] . ($conta['fatta'] === 1 ? ' fatta' : ' fatte');
        $etichetta = crm_giorno_testo($g, substr($g, 0, 4) !== date('Y')) . ($g === $oggi ? ', oggi' : '') . ': ' . ($parole ? implode(', ', $parole) : 'niente') . ($g === $scelto ? ' (giorno scelto)' : '');
        $cl = 'ca-cal-g' . (substr($g, 0, 7) !== $mese ? ' ca-fuori-mese' : '') . ($g === $oggi ? ' ca-oggi-g' : '') . ($g === $scelto ? ' ca-scelto' : '') . ($g < $oggi ? ' ca-giorno-passato' : '') . ($l ? ' ca-con-voci' : '');
        $c .= '<td class="' . $cl . '"><a href="' . h($link($g)) . '" data-ca-giorno="' . $g . '" aria-label="' . h($etichetta) . '"' . ($g === $oggi ? ' aria-current="date"' : '') . '>'
            . '<span class="ca-cal-num">' . (int)date('j', $t) . '</span>';
        if ($l) {
            $c .= '<span class="ca-cal-segni" aria-hidden="true">';
            foreach (array_slice($l, 0, 4) as $v) $c .= '<span class="ca-segno ca-segno-' . $v['stato'] . '"></span>';
            $c .= (count($l) > 4 ? '<span class="ca-cal-piu">+' . (count($l) - 4) . '</span>' : '') . '</span><span class="ca-cal-titoli" aria-hidden="true">';
            foreach (array_slice($l, 0, 3) as $v) $c .= '<span class="ca-cal-mini ca-mini-' . $v['stato'] . '"><span class="ca-segno ca-segno-' . $v['stato'] . '"></span><span class="ca-cal-mini-t">' . h($v['ora'] . ' ' . $v['titolo']) . '</span></span>';
            $c .= (count($l) > 3 ? '<span class="ca-cal-altre">e altre ' . (count($l) - 3) . '</span>' : '') . '</span>';
        }
        $c .= '</a></td>';
        if ($i % 7 === 6) $c .= '</tr>';
    }
    $c .= '</tbody></table></section>' . crm_area_dettaglio_giorno($scelto, $scelto ? ($voci[$scelto] ?? []) : null) . '</div>' . crm_area_link_calendario();
    crm_area_html('Calendario', $c, 200, 'calendario', $u);
}

/** I dettagli di un giorno: ogni voce con ora, stato, tipo, chi, azienda, luogo, nota, esito e le azioni (Fatto, A domani, Chiama). */
function crm_area_dettaglio_giorno(?string $g, ?array $l): string {
    $h = '<section class="ca-riquadro ca-cal-dettaglio" id="ca-giorno" aria-labelledby="ca-giorno-titolo">';
    if ($g === null) return $h . '<h2 id="ca-giorno-titolo" tabindex="-1">I dettagli del giorno</h2>' . crm_area_vuoto('Tocca un giorno del calendario per vedere i suoi appuntamenti e le sue attività.') . '</section>';
    $oggi = date('Y-m-d');
    $h .= '<h2 id="ca-giorno-titolo" tabindex="-1">' . h(ucfirst(crm_giorno_testo($g, substr($g, 0, 4) !== date('Y')))) . ($g === $oggi ? ' <span class="ca-etichetta">oggi</span>' : '') . '</h2>';
    $ritorno = crm_area_url('calendario/?giorno=' . $g) . '#ca-giorno';
    if (!$l) {
        $h .= crm_area_vuoto($g < $oggi ? 'In questo giorno non c\'era niente in programma.' : 'Niente in programma in questo giorno. Un appuntamento nuovo lo crei con il pulsante qui sotto.');
    } else {
        $persone = [];
        $h .= '<ol class="ca-cal-voci">';
        foreach ($l as $v) {
            $x = $v['riga'];
            $h .= '<li class="ca-cal-voce ca-voce-' . $v['stato'] . '"' . ($x ? ' id="ca-cal-att-' . (int)$x['id'] . '"' : '') . '>'
                . '<p class="ca-cal-ora"><b>' . h($v['ora']) . '</b><span class="ca-muto"> - ' . h(date('H:i', $v['fine'])) . '</span></p><div class="ca-cal-corpo">'
                . '<p class="ca-cal-stato"><span class="ca-segno ca-segno-' . $v['stato'] . '" aria-hidden="true"></span> ' . h(CRM_AREA_STATI[$v['stato']])
                . ($x && $v['stato'] === 'fatta' ? ': ' . h(crm_esito_testo((string)$x['esito'])) : '') . ($v['stato'] === 'passata' && $x ? ', non segnata come fatta' : '') . '</p>';
            if (!$x) {
                $h .= '<p class="ca-cal-cosa"><span class="ca-tipo">' . h($v['tipo']) . '</span> <b>' . h($v['titolo']) . '</b></p>' . ($v['dettaglio'] !== '' ? '<p class="ca-att-dati">' . h($v['dettaglio']) . '</p>' : '') . '</div></li>';
                continue;
            }
            $id = (int)$x['id'];
            $chi = crm_area_nome($x);
            $h .= '<p class="ca-cal-cosa"><span class="ca-tipo ca-tipo-' . h((string)$x['tipo']) . '">' . h($v['tipo']) . '</span> <a href="' . h(crm_area_url('attivita/' . $id . '/')) . '">' . h($v['titolo']) . '</a></p>';
            $dati = [];
            if ($chi !== '' && (int)$x['contatto_id']) $dati[] = 'con <a href="' . h(crm_area_url('contatti/' . (int)$x['contatto_id'] . '/')) . '">' . h($chi) . '</a>';
            if (!empty($x['azienda'])) $dati[] = h(crm_vedi($x['azienda']));
            if (trim((string)$x['luogo']) !== '') $dati[] = h(crm_vedi($x['luogo']));
            if ($dati) $h .= '<p class="ca-att-dati">' . implode(' &middot; ', $dati) . '</p>';
            if (trim((string)$x['note']) !== '') $h .= '<p class="ca-cal-nota">' . nl2br(h(crm_vedi($x['note']))) . '</p>';
            $azioni = '';
            if (!$x['fatto_at']) {
                $base = ['id' => $id, 'ritorno' => $ritorno];
                $azioni .= crm_area_pulsante('fatto', 'Fatto', $base + ['esito' => 1], 'ca-btn ca-btn-fatto', crm_area_url('attivita/'), 'aria-label="Fatto: ' . h($v['titolo']) . '"')
                    . crm_area_pulsante('domani', 'A domani', $base, 'ca-btn ca-btn-secondario', crm_area_url('attivita/'), 'aria-label="Sposta a domani: ' . h($v['titolo']) . '"');
            }
            if ((int)$x['contatto_id']) {
                $cid = (int)$x['contatto_id'];
                if (!array_key_exists($cid, $persone)) $persone[$cid] = crm_persona($cid);
                $tel = $persone[$cid] ? crm_area_tel(crm_vedi((string)$persone[$cid]['telefono'])) : '';
                if ($tel !== '') $azioni .= '<a class="ca-btn ca-btn-secondario" href="tel:' . h($tel) . '" aria-label="Chiama ' . h($chi) . '">Chiama</a>';
            }
            if ($azioni !== '') $h .= '<div class="ca-att-azioni">' . $azioni . '</div>';
            $h .= '</div></li>';
        }
        $h .= '</ol>';
    }
    if ($g >= $oggi) $h .= '<p class="ca-azioni"><a class="ca-btn ca-btn-secondario" href="' . h(crm_area_url('attivita/nuova/?tipo=appuntamento&giorno=' . $g)) . '">+ Appuntamento in questo giorno</a></p>';
    return $h . '</section>';
}
