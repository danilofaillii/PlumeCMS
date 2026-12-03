<?php
/**
 * Addon CRM (2.50.0): il calendario degli appuntamenti e dei compiti con il giorno e l'ora.
 *
 * Gli appuntamenti sono i compiti del CRM (crm_compiti) con la scadenza: il tipo "Appuntamento" in evidenza, gli altri
 * accanto. Ogni compito ha un file .ics (crm_ics_compito()) e un promemoria per email al commerciale N minuti prima
 * (promemoria_min, dal giro frequente: crm_promemoria_appuntamenti()). Ogni utente ha un link di calendario personale
 * (feed iCal, /crm-calendario/<id>-<codice>.ics): solo i suoi compiti, codice segreto da HMAC con la chiave della riga di
 * crm_calendari (rigenerabile e revocabile: con la chiave vuota il link non vale). Manuale tecnico, capitolo 61.11.
 */
require_once __DIR__ . '/crm.php';

const CRM_PROMEMORIA_SCELTE = [0 => 'Nessun promemoria', 10 => '10 minuti prima', 15 => '15 minuti prima', 30 => '30 minuti prima', 60 => 'Un\'ora prima', 120 => 'Due ore prima', 1440 => 'Il giorno prima'];
const CRM_DURATE = [15 => '15 minuti', 30 => '30 minuti', 45 => '45 minuti', 60 => 'Un\'ora', 90 => 'Un\'ora e mezza', 120 => 'Due ore', 180 => 'Tre ore', 240 => 'Mezza giornata', 480 => 'Una giornata'];
const CRM_MESI = [1 => 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
const CRM_GIORNI = [1 => 'lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato', 'domenica'];
const CRM_FEED_PERCORSO = '/crm-calendario/';

/**
 * I compiti con la scadenza fra $da e $a (date AAAA-MM-GG comprese), che l'utente può vedere. $comm (solo l'amministratore):
 * 0 tutti, -1 di nessuno, un id. Ritorna [giorno AAAA-MM-GG => [compiti in ordine di ora]].
 */
function crm_calendario_eventi(string $da, string $a, int $comm = 0): array {
    crm_tabelle_ok();
    $w = [crm_sql_miei('c.commerciale_id'), 'c.scadenza BETWEEN ? AND ?'];
    $par = [$da . ' 00:00:00', $a . ' 23:59:59'];
    if (crm_admin() && $comm === -1) $w[] = 'c.commerciale_id = 0';
    elseif (crm_admin() && $comm > 0) { $w[] = 'c.commerciale_id = ?'; $par[] = $comm; }
    $st = db()->prepare('SELECT c.*, i.email, i.nome, i.cognome, a.nome AS azienda FROM ' . tbl('crm_compiti') . ' c LEFT JOIN ' . tbl('newsletter_iscritti') . ' i ON i.id = c.contatto_id LEFT JOIN ' . tbl('crm_aziende') . ' a ON a.id = c.azienda_id WHERE ' . implode(' AND ', $w) . ' ORDER BY c.scadenza, c.id LIMIT 3000');
    $st->execute($par);
    $out = [];
    foreach ($st->fetchAll() as $c) $out[substr((string)$c['scadenza'], 0, 10)][] = $c;
    return $out;
}

/** Il giorno in parole: "lunedì 7 dicembre 2026". */
function crm_giorno_testo(string $giorno, bool $anno = true): string {
    $ts = strtotime($giorno . ' 12:00:00');
    return CRM_GIORNI[(int)date('N', $ts)] . ' ' . (int)date('j', $ts) . ' ' . CRM_MESI[(int)date('n', $ts)] . ($anno ? ' ' . date('Y', $ts) : '');
}

// ------------------------------------------------------------
// File .ics
// ------------------------------------------------------------

/** Un testo per il file .ics (RFC 5545): barre, punti e virgola, virgole e a capo protetti. */
function crm_ics_testo(string $s): string {
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
    return str_replace(["\\", ';', ',', "\r\n", "\n", "\r"], ["\\\\", '\;', '\,', '\n', '\n', ''], $s);
}

/** Le righe lunghe si spezzano a 75 byte, senza tagliare una lettera accentata. */
function crm_ics_piega(string $riga): string {
    $out = ''; $pezzo = '';
    foreach (mb_str_split($riga) as $c) {
        if (strlen($pezzo . $c) > ($out === '' ? 75 : 74)) { $out .= ($out === '' ? '' : "\r\n ") . $pezzo; $pezzo = ''; }
        $pezzo .= $c;
    }
    return $out . ($out === '' ? '' : "\r\n ") . $pezzo;
}

/** Le righe VEVENT di un compito (con la scadenza). */
function crm_ics_evento(array $c): array {
    $host = (string)(parse_url(cms_url_sito(), PHP_URL_HOST) ?: 'localhost');
    $z = fn(int $ts) => gmdate('Ymd\THis\Z', $ts);
    $inizio = strtotime((string)$c['scadenza']);
    $durata = max(5, min(1440, (int)($c['durata'] ?? 60) ?: 60));
    $chi = trim(crm_vedi(($c['nome'] ?? '') . ' ' . ($c['cognome'] ?? ''))) ?: (string)($c['email'] ?? '');
    $titolo = (CRM_TIPI_COMPITO[$c['tipo']] ?? 'Attività') . ': ' . crm_vedi($c['titolo']) . ($chi !== '' && !str_contains(crm_vedi($c['titolo']), $chi) ? ' (' . $chi . ')' : '');
    $descr = [];
    if ($chi !== '') $descr[] = 'Con: ' . $chi . (!empty($c['email']) ? ' <' . $c['email'] . '>' : '');
    if (!empty($c['azienda'])) $descr[] = 'Azienda: ' . crm_vedi($c['azienda']);
    if (trim((string)($c['note'] ?? '')) !== '') $descr[] = crm_vedi((string)$c['note']);
    $descr[] = 'Nel CRM: ' . cms_url_pannello() . 'addon-pagina.php?a=crm&p=attivita&id=' . (int)$c['id'];
    $r = ['BEGIN:VEVENT', 'UID:crm-compito-' . (int)$c['id'] . '@' . $host, 'DTSTAMP:' . $z(time()), 'DTSTART:' . $z($inizio), 'DTEND:' . $z($inizio + $durata * 60),
        'SUMMARY:' . crm_ics_testo($titolo), 'DESCRIPTION:' . crm_ics_testo(implode("\n", $descr)), 'STATUS:CONFIRMED'];
    if (trim((string)($c['luogo'] ?? '')) !== '') $r[] = 'LOCATION:' . crm_ics_testo(crm_vedi((string)$c['luogo']));
    if (!$c['fatto_at'] && (int)($c['promemoria_min'] ?? 0) > 0) array_push($r, 'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:' . crm_ics_testo($titolo), 'TRIGGER:-PT' . (int)$c['promemoria_min'] . 'M', 'END:VALARM');
    $r[] = 'END:VEVENT';
    return $r;
}

function crm_ics_calendario(array $eventi, string $nome): string {
    $righe = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//plumeCMS//CRM//IT', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:' . crm_ics_testo($nome)];
    foreach ($eventi as $c) if ($c['scadenza']) array_push($righe, ...crm_ics_evento($c));
    $righe[] = 'END:VCALENDAR';
    return implode("\r\n", array_map('crm_ics_piega', $righe)) . "\r\n";
}

// ------------------------------------------------------------
// Il link del calendario personale (feed iCal)
// ------------------------------------------------------------

function crm_calendario_riga(int $uid): ?array {
    crm_tabelle_ok();
    $st = db()->prepare('SELECT * FROM ' . tbl('crm_calendari') . ' WHERE utente_id = ?');
    $st->execute([$uid]);
    return $st->fetch() ?: null;
}

/** Il codice segreto del link: HMAC del segreto del sito sull'utente e sulla chiave della sua riga (32 caratteri). */
function crm_calendario_codice(int $uid, string $chiave): string {
    if (!function_exists('moduli_segreto')) require_once cms_radice() . '/includes/moduli.php';
    return substr(hash_hmac('sha256', 'crm-calendario|' . $uid . '|' . $chiave . '|' . (defined('CMS_SEGRETO') ? (string)CMS_SEGRETO : ''), moduli_segreto()), 0, 32);
}

/** Il link del calendario dell'utente, '' se non c'è (mai creato o tolto). */
function crm_calendario_link(int $uid): string {
    $r = crm_calendario_riga($uid);
    if (!$r || !preg_match('/^[a-f0-9]{32}$/', (string)$r['chiave'])) return '';
    return cms_url_sito() . CRM_FEED_PERCORSO . $uid . '-' . crm_calendario_codice($uid, (string)$r['chiave']) . '.ics';
}

/** Crea il link o ne fa uno nuovo (quello di prima smette di valere). */
function crm_calendario_rigenera(int $uid): string {
    crm_tabelle_ok();
    db()->prepare('INSERT INTO ' . tbl('crm_calendari') . ' (utente_id, chiave, creato) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE chiave = VALUES(chiave), creato = NOW(), letto_at = NULL')->execute([$uid, bin2hex(random_bytes(16))]);
    return crm_calendario_link($uid);
}

/** Toglie il link: nessun programma può più leggere il calendario. */
function crm_calendario_revoca(int $uid): void {
    crm_tabelle_ok();
    db()->prepare("UPDATE " . tbl('crm_calendari') . " SET chiave = '' WHERE utente_id = ?")->execute([$uid]);
}

/**
 * Il feed iCal (indirizzo pubblico, senza accesso: vale il codice). Per un codice sbagliato, un utente che non c'è o non è
 * più commerciale o amministratore, o un link tolto: 404, sempre la stessa risposta. Solo i compiti dell'utente (non quelli
 * di nessuno), da 60 giorni fa a un anno avanti.
 */
function crm_calendario_feed(string $percorso): void {
    $no = function () { sito_rispondi(404, 'text/plain', "Calendario non trovato.\n", ['Cache-Control: no-store', 'X-Robots-Tag: noindex']); };
    if (!preg_match('~^' . preg_quote(CRM_FEED_PERCORSO, '~') . '([1-9]\d{0,8})-([a-f0-9]{32})\.ics$~', $percorso, $m)) $no();
    $uid = (int)$m[1];
    $r = crm_calendario_riga($uid);
    if (!$r || !preg_match('/^[a-f0-9]{32}$/', (string)$r['chiave']) || !hash_equals(crm_calendario_codice($uid, (string)$r['chiave']), $m[2])) $no();
    $st = db()->prepare('SELECT role, display_name, username FROM ' . tbl('users') . ' WHERE id = ?');
    $st->execute([$uid]);
    $u = $st->fetch();
    if (!$u || !in_array((string)$u['role'], ['admin', 'commerciale'], true)) $no();
    $st = db()->prepare('SELECT c.*, i.email, i.nome, i.cognome, a.nome AS azienda FROM ' . tbl('crm_compiti') . ' c LEFT JOIN ' . tbl('newsletter_iscritti') . ' i ON i.id = c.contatto_id LEFT JOIN ' . tbl('crm_aziende') . ' a ON a.id = c.azienda_id WHERE c.commerciale_id = ? AND c.scadenza BETWEEN ? AND ? ORDER BY c.scadenza LIMIT 2000');
    $st->execute([$uid, date('Y-m-d 00:00:00', strtotime('-60 day')), date('Y-m-d 23:59:59', strtotime('+365 day'))]);
    $eventi = $st->fetchAll();
    db()->prepare('UPDATE ' . tbl('crm_calendari') . ' SET letto_at = NOW() WHERE utente_id = ?')->execute([$uid]);
    $nome = 'CRM ' . posta_nome_pulito((string)cms_impostazione('sito_nome', CMS_NOME)) . ', ' . posta_nome_pulito((string)($u['display_name'] ?: $u['username']));
    sito_rispondi(200, 'text/calendar', crm_ics_calendario($eventi, $nome), ['Content-Disposition: inline; filename="crm.ics"', 'Cache-Control: no-store, private', 'X-Robots-Tag: noindex']);
}

// ------------------------------------------------------------
// Promemoria degli appuntamenti
// ------------------------------------------------------------

/**
 * Dal giro frequente del cron: a ogni compito aperto con il promemoria (promemoria_min), quando mancano quei minuti, un'email
 * al suo commerciale. Una volta sola (promemoria_at, scritto prima di mandare; se l'invio fallisce si toglie e si riprova al
 * giro dopo). Un compito già cominciato da più di 30 minuti non ha più il promemoria. Ritorna una riga per il registro.
 */
function crm_promemoria_appuntamenti(): string {
    crm_tabelle_ok();
    $st = db()->query('SELECT c.*, i.email AS cemail, i.nome, i.cognome, a.nome AS azienda, u.email AS uemail, u.display_name, u.username, p.telefono FROM ' . tbl('crm_compiti') . ' c JOIN ' . tbl('users') . ' u ON u.id = c.commerciale_id LEFT JOIN ' . tbl('newsletter_iscritti') . ' i ON i.id = c.contatto_id LEFT JOIN ' . tbl('crm_persone') . ' p ON p.contatto_id = c.contatto_id LEFT JOIN ' . tbl('crm_aziende') . ' a ON a.id = c.azienda_id'
        . " WHERE c.promemoria_min > 0 AND c.promemoria_at IS NULL AND c.fatto_at IS NULL AND c.scadenza IS NOT NULL AND c.scadenza > DATE_SUB(NOW(), INTERVAL 30 MINUTE) AND DATE_SUB(c.scadenza, INTERVAL c.promemoria_min MINUTE) <= NOW() ORDER BY c.scadenza LIMIT 50");
    $mandati = 0;
    foreach ($st->fetchAll() as $c) {
        if (!filter_var((string)$c['uemail'], FILTER_VALIDATE_EMAIL)) continue;
        $up = db()->prepare('UPDATE ' . tbl('crm_compiti') . ' SET promemoria_at = NOW() WHERE id = ? AND promemoria_at IS NULL');
        $up->execute([(int)$c['id']]);
        if ($up->rowCount() !== 1) continue;
        $chi = trim(crm_vedi($c['nome'] . ' ' . $c['cognome'])) ?: (string)$c['cemail'];
        $quando = date('H:i', strtotime((string)$c['scadenza'])) . (substr((string)$c['scadenza'], 0, 10) !== date('Y-m-d') ? ' di ' . crm_giorno_testo(substr((string)$c['scadenza'], 0, 10), false) : '');
        $url = cms_url_pannello() . 'addon-pagina.php?a=crm&p=attivita&id=' . (int)$c['id'];
        $corpo = '<p>Ciao ' . h(posta_nome_pulito((string)($c['display_name'] ?: $c['username']))) . ',</p><p>alle <b>' . h($quando) . '</b> hai: <b>' . h((CRM_TIPI_COMPITO[$c['tipo']] ?? 'Attività') . ', ' . crm_vedi($c['titolo'])) . '</b>'
            . ($chi !== '' ? ' con ' . h($chi) : '') . ($c['azienda'] ? ' (' . h(crm_vedi($c['azienda'])) . ')' : '') . '.</p>'
            . (trim((string)$c['luogo']) !== '' ? '<p>Dove: ' . h(crm_vedi((string)$c['luogo'])) . '</p>' : '')
            . (trim((string)$c['telefono']) !== '' ? '<p>Telefono: ' . h(crm_vedi((string)$c['telefono'])) . '</p>' : '');
        $html = moduli_email_html('Fra poco: ' . crm_vedi($c['titolo']), $corpo, 'Apri l\'attività', $url);
        $ok = posta_invia((string)$c['uemail'], 'Promemoria: ' . crm_vedi($c['titolo']) . ' alle ' . $quando, $html, moduli_intestazioni(), 'crm');
        if ($ok) $mandati++;
        else db()->prepare('UPDATE ' . tbl('crm_compiti') . ' SET promemoria_at = NULL WHERE id = ?')->execute([(int)$c['id']]);
    }
    return $mandati ? "promemoria degli appuntamenti mandati: $mandati" : 'nessun promemoria di appuntamento';
}

// ------------------------------------------------------------
// 2.51.0: il calendario unico con l'Agenda delle Prenotazioni
// ------------------------------------------------------------

/**
 * L'addon Prenotazioni è acceso (e ha l'Agenda)? Allora il calendario del CRM è quello: le attività con data ci entrano dal
 * filtro agenda_voci e la pagina Calendario del CRM porta lì. Spento: il CRM mostra il suo calendario, come nella 2.50.0.
 */
function crm_prenotazioni_accese(): bool {
    if (!function_exists('cms_modulo')) return false;
    $m = cms_modulo('prenotazioni');
    return $m && !empty($m['addon']) && !empty($m['pannello']['agenda']);
}

/** L'indirizzo del calendario per il menu e le schede del CRM (l'Agenda, se Prenotazioni è acceso). */
function crm_calendario_url(array $q = []): string {
    if (crm_prenotazioni_accese()) return 'addon-pagina.php?' . http_build_query(['a' => 'prenotazioni', 'p' => 'agenda'] + $q);
    return 'addon-pagina.php?a=crm&p=calendario' . ($q ? '&' . http_build_query($q) : '');
}

/** Solo l'amministratore e il Commerciale lavorano nel CRM: gli altri ruoli non ricevono voci. */
function crm_utente_del_crm(): bool {
    if (crm_admin()) return true;
    if (isset($GLOBALS['crm_area'])) return crm_uid() > 0; // 2.54.0: l'area dei commerciali (solo amministratori e commerciali entrano)
    return function_exists('auth_ruolo') && auth_ruolo() === 'commerciale' && crm_uid() > 0;
}

/**
 * Le voci per l'Agenda (filtro agenda_voci): le attività con il giorno e l'ora fra $da e $a (secondi), quelle che l'utente può
 * vedere (crm_calendario_eventi(): il Commerciale le sue). Un clic apre la scheda del contatto nel CRM (o l'attività, se non ha
 * un contatto). Prenotazioni non legge mai le tabelle del CRM: riceve queste voci e le mostra.
 */
function crm_agenda_voci(array $voci, int $da, int $a): array {
    if (!crm_utente_del_crm() || $a <= $da) return $voci;
    $eventi = crm_calendario_eventi(date('Y-m-d', $da), date('Y-m-d', $a - 1));
    foreach ($eventi as $giorno) foreach ($giorno as $c) {
        $ts = strtotime((string)$c['scadenza']);
        if ($ts === false || $ts < $da || $ts >= $a) continue;
        $chi = trim(crm_vedi($c['nome'] . ' ' . $c['cognome'])) ?: (string)$c['email'];
        $pezzi = [];
        if ($chi !== '' && (int)$c['contatto_id']) $pezzi[] = 'con ' . $chi;
        if (trim((string)$c['luogo']) !== '') $pezzi[] = crm_vedi($c['luogo']);
        if (crm_admin()) $pezzi[] = crm_commerciali()[(int)$c['commerciale_id']] ?? 'senza commerciale';
        $voci[] = ['inizio' => $ts, 'fine' => $ts + 60 * max(5, (int)$c['durata']), 'titolo' => (CRM_TIPI_COMPITO[$c['tipo']] ?? 'Attività') . ': ' . crm_vedi($c['titolo']),
            'dettaglio' => implode(' - ', $pezzi), 'gruppo' => 'CRM', 'fatto' => (bool)$c['fatto_at'],
            'url' => (int)$c['contatto_id'] ? 'addon-pagina.php?a=crm&p=contatti&id=' . (int)$c['contatto_id'] : 'addon-pagina.php?a=crm&p=attivita&id=' . (int)$c['id']];
    }
    return $voci;
}

/** I collegamenti del CRM sopra l'Agenda (filtro agenda_azioni). */
function crm_agenda_azioni(array $az): array {
    if (!crm_utente_del_crm()) return $az;
    $az[] = ['+ Nuova attività del CRM', 'addon-pagina.php?a=crm&p=attivita&nuovo=1&tipo=appuntamento'];
    $az[] = ['Il mio link del calendario', 'addon-pagina.php?a=crm&p=attivita#crm-link'];
    return $az;
}

/**
 * 2.51.0: il riquadro del link personale del calendario (crearlo, copiarlo, rifarlo, toglierlo). Sta nella pagina Calendario
 * del CRM, o in Attività quando il calendario è l'Agenda delle Prenotazioni. Le azioni vanno sempre alla pagina Calendario
 * (che con Prenotazioni acceso, dopo, torna in Attività).
 */
function crm_calendario_link_riquadro(string $link): string {
    $az = h(crm_calendario_url_crm());
    $h = '<section class="form-card" id="crm-link"><h3>Il tuo calendario su Google, Apple o Outlook</h3>'
        . '<p>Un link segreto, solo tuo: il programma del calendario del telefono o del computer lo legge da solo e ti mostra i tuoi appuntamenti e le tue attività del CRM (di 60 giorni fa e dell\'anno che viene). Non mostra quelli degli altri.</p>';
    if ($link === '') return $h . '<form method="post" action="' . $az . '">' . csrf_field() . '<button class="btn btn-primary btn-sm" name="azione" value="rigenera">Crea il mio link del calendario</button></form></section>';
    return $h . '<div class="form-group"><label for="crm-link-testo">Il tuo link</label><input type="text" id="crm-link-testo" readonly value="' . h($link) . '" class="crm-link-campo" aria-describedby="crm-link-a"><p class="hint" id="crm-link-a">Chi ha questo link vede i tuoi appuntamenti: non darlo a nessuno. Se pensi che l\'abbia qualcun altro, fanne uno nuovo.</p></div>'
        . '<p><button type="button" class="btn btn-primary btn-sm" data-crm-copia="crm-link-testo">Copia il link</button></p>'
        . '<details class="pn-aiuto"><summary>Come lo aggiungo al mio calendario</summary><ol>'
        . '<li><b>Google Calendar</b> (dal computer): a sinistra, accanto ad "Altri calendari", premi <b>+</b>, poi <b>Da URL</b>; incolla il link e premi <b>Aggiungi calendario</b>.</li>'
        . '<li><b>iPhone e iPad</b>: Impostazioni, <b>Calendario</b>, <b>Account</b>, <b>Aggiungi account</b>, <b>Altro</b>, <b>Aggiungi calendario sottoscritto</b>; incolla il link.</li>'
        . '<li><b>Outlook</b>: nel calendario, <b>Aggiungi calendario</b>, <b>Sottoscrivi dal Web</b> (o "Da Internet"); incolla il link.</li></ol>'
        . '<p>I programmi di calendario rileggono il link da soli, di solito ogni qualche ora: un appuntamento nuovo può comparire dopo un po\'.</p></details>'
        . '<form method="post" action="' . $az . '" class="crm-riga-form">' . csrf_field()
        . '<button class="btn btn-secondary btn-sm" name="azione" value="rigenera" data-conferma="Fare un link nuovo? Quello di adesso smette di valere e va aggiunto di nuovo nel tuo programma di calendario." data-conferma-ok="Fai un link nuovo">Fai un link nuovo</button> '
        . '<button class="btn btn-danger btn-sm" name="azione" value="revoca" data-conferma="Togliere il link? Il tuo programma di calendario non vedrà più gli appuntamenti del CRM." data-conferma-ok="Togli il link" data-conferma-pericolo>Togli il link</button></form></section>';
}

/** La pagina Calendario del CRM (anche con Prenotazioni acceso: serve il file .ics e le azioni del link). */
function crm_calendario_url_crm(array $q = []): string {
    return 'addon-pagina.php?a=crm&p=calendario' . ($q ? '&' . http_build_query($q) : '');
}
