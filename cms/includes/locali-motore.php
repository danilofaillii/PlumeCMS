<?php
/**
 * 3.0.0: il motore dei widget per le attività locali (gruppo "locali": editor-widget-locali.php). Tabelle, firme, limiti per
 * impronta, date, file .ics e .vcf, CAP e comuni, lista d'attesa, richieste di date e di tavoli. Manuale tecnico, capitolo
 * "Widget per prenotare e i servizi locali".
 *
 * Cosa si appoggia a cosa (regola di Danilo sui doppioni):
 *  - richieste (date di un calendario, tavoli di una piantina): una riga in Invii dei form (moduli_invii, sotto un form spento
 *    che nasce da solo, come la Richiesta di prenotazione), l'avviso con moduli_email_avviso(), l'evento modulo_inviato per gli
 *    addon; in più una riga in wl_richieste per sapere quali date e tavoli sono già chiesti;
 *  - contatti della lista d'attesa: la base della newsletter (newsletter_iscritti), creati "non iscritti" (stato solo_crm, come il
 *    CRM) e con il consenso registrato (newsletter_consensi, tipo "attesa"); iscritti alla newsletter solo se lo chiedono, con la
 *    doppia conferma di sempre (newsletter_richiesta);
 *  - eventi e posti: l'addon Eventi con iscrizione (evi_eventi, evi_evento, evi_liberi, evi_iscrivi);
 *  - orari: il calcolo degli Orari di apertura (ewx_orari_stato, ewx_orari_intervalli); sedi e zone: includes/sedi.php e zone.php;
 *  - conteggi: i CAP chiesti si contano solo con le Statistiche accese, senza dati personali (giorno, CAP o comune, esito, numero).
 *
 * Niente variabili in cima al file: si carica dentro una funzione (editor_carica_widget_esterni) e anche da api/locali.php.
 */

const WL_LIMITE_ORA = 8;          // invii pubblici (richieste, liste d'attesa) all'ora per impronta
const WL_ORE_OFFERTA = 24;        // quante ore vale di partenza il link del posto liberato
const WL_STATI_RICHIESTA = ['chiesta' => 'Da confermare', 'confermata' => 'Confermata', 'rifiutata' => 'Rifiutata'];
const WL_STATI_ATTESA = ['attesa' => 'In lista', 'offerto' => 'Posto offerto', 'preso' => 'Posto preso', 'scaduto' => 'Offerta scaduta', 'tolto' => 'Tolto'];
const WL_STATI_GIORNO = ['libero' => 'Libero', 'occupato' => 'Occupato', 'richiesta' => 'Su richiesta'];
const WL_FORM_SLUG = 'richieste-locali';
const WL_GIORNI = ['lun' => 'Lunedì', 'mar' => 'Martedì', 'mer' => 'Mercoledì', 'gio' => 'Giovedì', 'ven' => 'Venerdì', 'sab' => 'Sabato', 'dom' => 'Domenica'];
const WL_MESI = ['gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
const WL_PIANTINA_MAX_TAVOLI = 80;
const WL_PIANTINA_LATO_MAX = 40;  // celle della griglia per lato
const WL_ERRORI = [
    'date' => 'Controlla le date: scegli l\'arrivo e la partenza, da oggi in avanti.',
    'occupate' => 'Alcuni giorni che hai scelto sono già occupati: scegli altre date.',
    'tavolo' => 'Scegli un tavolo libero dalla piantina.',
    'preso' => 'Questo tavolo nel frattempo è stato chiesto da un\'altra persona: scegline un altro.',
    'persone' => 'Controlla quante persone: sono più di quelle ammesse (o di quelle che il tavolo tiene).',
    'chiuse' => 'Le iscrizioni sono chiuse: la lista d\'attesa non serve più.',
    'fascia' => 'Scegli la fascia oraria.',
    'nome' => 'Scrivi il tuo nome.',
    'email' => 'Controlla l\'indirizzo email: sembra incompleto.',
    'telefono' => 'Controlla il numero di telefono.',
    'privacy' => 'Per andare avanti serve la spunta sull\'informativa privacy.',
    'captcha' => 'Spunta la casella "Sono una persona" e aspetta il segno verde.',
    'troppi' => 'Hai già inviato diverse richieste. Riprova tra un\'ora.',
    'gia' => 'Questa email è già nella lista d\'attesa.',
    'robot' => 'Richiesta non valida.',
    'posta' => 'Qualcosa non è andato: riprova tra qualche minuto.',
    'scaduto' => 'Il link non vale più: l\'offerta è scaduta o il posto è già stato preso.',
    'esaurito' => 'Il posto nel frattempo è stato preso da un\'altra persona: resti in lista, al tuo posto.',
];

// ------------------------------------------------------------
// Tabelle
// ------------------------------------------------------------

function wl_tabelle(): array {
    return [
        'wl_disponibilita' => 'CREATE TABLE IF NOT EXISTS ' . tbl('wl_disponibilita') . " (
            `id` INT NOT NULL AUTO_INCREMENT,
            `calendario` VARCHAR(60) NOT NULL,
            `giorno` DATE NOT NULL,
            `stato` VARCHAR(12) NOT NULL DEFAULT 'libero',
            `prezzo` VARCHAR(40) NOT NULL DEFAULT '',
            `nota` VARCHAR(120) NOT NULL DEFAULT '',
            `aggiornato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `giorno` (`calendario`, `giorno`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'wl_piantine' => 'CREATE TABLE IF NOT EXISTS ' . tbl('wl_piantine') . " (
            `id` INT NOT NULL AUTO_INCREMENT,
            `nome` VARCHAR(100) NOT NULL,
            `dati` MEDIUMTEXT NOT NULL,
            `creato` DATETIME NOT NULL,
            `aggiornato` DATETIME NOT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'wl_richieste' => 'CREATE TABLE IF NOT EXISTS ' . tbl('wl_richieste') . " (
            `id` INT NOT NULL AUTO_INCREMENT,
            `tipo` VARCHAR(10) NOT NULL,
            `chiave` VARCHAR(60) NOT NULL,
            `dal` DATE NOT NULL,
            `al` DATE NOT NULL,
            `fascia` VARCHAR(40) NOT NULL DEFAULT '',
            `tavolo` VARCHAR(20) NOT NULL DEFAULT '',
            `persone` INT NOT NULL DEFAULT 0,
            `nome` VARCHAR(100) NOT NULL,
            `email` VARCHAR(190) NOT NULL,
            `telefono` VARCHAR(40) NOT NULL DEFAULT '',
            `note` TEXT NOT NULL,
            `stato` VARCHAR(12) NOT NULL DEFAULT 'chiesta',
            `pagina` VARCHAR(190) NOT NULL DEFAULT '/',
            `impronta` CHAR(32) NOT NULL DEFAULT '',
            `creato` DATETIME NOT NULL,
            `aggiornato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), KEY `chiave` (`tipo`, `chiave`, `dal`), KEY `stato` (`stato`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'wl_attesa' => 'CREATE TABLE IF NOT EXISTS ' . tbl('wl_attesa') . " (
            `id` INT NOT NULL AUTO_INCREMENT,
            `lista` VARCHAR(80) NOT NULL,
            `titolo` VARCHAR(200) NOT NULL DEFAULT '',
            `evento_id` INT NOT NULL DEFAULT 0,
            `nome` VARCHAR(100) NOT NULL,
            `email` VARCHAR(190) NOT NULL,
            `contatto_id` INT NOT NULL DEFAULT 0,
            `stato` VARCHAR(12) NOT NULL DEFAULT 'attesa',
            `token` CHAR(64) NOT NULL DEFAULT '',
            `offerta_scade` DATETIME NULL DEFAULT NULL,
            `ore` INT NOT NULL DEFAULT 24,
            `pagina` VARCHAR(190) NOT NULL DEFAULT '/',
            `impronta` CHAR(32) NOT NULL DEFAULT '',
            `creato` DATETIME NOT NULL,
            `aggiornato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), KEY `lista` (`lista`, `stato`, `id`), KEY `email` (`lista`, `email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'wl_cap' => 'CREATE TABLE IF NOT EXISTS ' . tbl('wl_cap') . " (
            `giorno` DATE NOT NULL,
            `chiave` VARCHAR(40) NOT NULL,
            `esito` VARCHAR(6) NOT NULL,
            `n` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`giorno`, `chiave`, `esito`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'wl_limiti' => 'CREATE TABLE IF NOT EXISTS ' . tbl('wl_limiti') . " (
            `id` INT NOT NULL AUTO_INCREMENT,
            `impronta` CHAR(32) NOT NULL,
            `azione` VARCHAR(12) NOT NULL,
            `creato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), KEY `impronta` (`impronta`, `creato`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];
}

/** Crea le tabelle che mancano (una volta: l'impronta delle definizioni sta nelle impostazioni). */
function wl_installa(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    $impronta = md5(serialize(wl_tabelle()) . DB_NAME . DB_PREFIX);
    if ((string)get_setting('wl_schema_impronta', '') === $impronta) return;
    foreach (wl_tabelle() as $sql) db()->exec($sql);
    save_setting('wl_schema_impronta', $impronta);
}

// ------------------------------------------------------------
// Testi, firme, impronte
// ------------------------------------------------------------

/** Un testo che arriva dal web: UTF-8 valido, senza caratteri a 4 byte né di controllo (a capo solo se $righe), tagliato. */
function wl_testo(mixed $s, int $max, bool $righe = false): string {
    $s = is_scalar($s) ? mb_scrub((string)$s, 'UTF-8') : '';
    $s = (string)preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $s);
    $s = $righe ? str_replace("\r", '', $s) : $s;
    $s = (string)preg_replace($righe ? '/[\x00-\x09\x0B-\x1F\x7F\x{2028}\x{2029}\x{85}]/u' : '/[\x00-\x1F\x7F\x{2028}\x{2029}\x{85}]/u', $righe ? '' : ' ', $s);
    return mb_substr(trim($s), 0, $max);
}

function wl_segreto(): string {
    return function_exists('moduli_segreto') ? moduli_segreto() : hash('sha256', DB_NAME . DB_PREFIX . 'locali');
}

/** Una configurazione firmata (la decide chi fa la pagina, il browser non la può cambiare): [base64, firma]. */
function wl_firma(string $scopo, array $cfg): array {
    $b = base64_encode((string)json_encode($cfg, JSON_UNESCAPED_UNICODE));
    return [$b, hash_hmac('sha256', 'locali|' . $scopo . '|' . $b, wl_segreto())];
}

/** La configurazione arrivata con un modulo o un link, se la firma torna; altrimenti null. */
function wl_verifica(string $scopo, mixed $b, mixed $firma): ?array {
    if (!is_string($b) || !is_string($firma) || $b === '' || strlen($b) > 6000 || !preg_match('/^[a-f0-9]{64}$/', $firma)) return null;
    if (!hash_equals(hash_hmac('sha256', 'locali|' . $scopo . '|' . $b, wl_segreto()), $firma)) return null;
    $c = json_decode((string)base64_decode($b, true), true);
    return is_array($c) ? $c : null;
}

/** L'impronta di chi scrive: sha256 del segreto con IP e user agent, 32 caratteri. Mai l'IP in chiaro. */
function wl_impronta(): string {
    return substr(hash('sha256', wl_segreto() . '|' . (string)($_SERVER['REMOTE_ADDR'] ?? '') . '|' . substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300)), 0, 32);
}

/** Troppi invii in un'ora da questa impronta (e da questo IP, anche cambiando il browser)? Se no, conta questo. */
function wl_troppi(string $azione): bool {
    wl_installa();
    $imp = wl_impronta();
    $ip = substr(hash('sha256', wl_segreto() . '|ip|' . (string)($_SERVER['REMOTE_ADDR'] ?? '')), 0, 32);
    $ora = date('Y-m-d H:i:s', time() - 3600);
    // Il conto è per tipo di richiesta: chi ha appena chiesto un tavolo e poi entra in una lista non si ferma per quello.
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('wl_limiti') . ' WHERE impronta IN (?, ?) AND azione = ? AND creato > ?');
    $st->execute([$imp, $ip, substr($azione, 0, 12), $ora]);
    if ((int)$st->fetchColumn() >= WL_LIMITE_ORA * 2) return true;
    $ins = db()->prepare('INSERT INTO ' . tbl('wl_limiti') . ' (impronta, azione, creato) VALUES (?, ?, ?)');
    $ins->execute([$imp, substr($azione, 0, 12), date('Y-m-d H:i:s')]);
    $ins->execute([$ip, substr($azione, 0, 12), date('Y-m-d H:i:s')]);
    if (random_int(1, 50) === 1) db()->prepare('DELETE FROM ' . tbl('wl_limiti') . ' WHERE creato < ?')->execute([date('Y-m-d H:i:s', time() - 86400)]);
    return false;
}

/** La richiesta viene dal sito stesso? Con Origin o Sec-Fetch-Site devono dirlo; senza, si guarda il Referer se c'è. */
function wl_stesso_sito(): bool {
    $sfs = strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
    if ($sfs !== '' && !in_array($sfs, ['same-origin', 'none'], true)) return false;
    $o = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($o === '' || $o === 'null') {
        if ($o === 'null') return false;
        $r = (string)($_SERVER['HTTP_REFERER'] ?? '');
        if ($r === '') return true;
        $o = $r;
    }
    $host = strtolower((string)parse_url($o, PHP_URL_HOST));
    $porta = parse_url($o, PHP_URL_PORT);
    $qui = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $sito = strtolower((string)parse_url(cms_url_sito(), PHP_URL_HOST));
    return $host !== '' && (($host . ($porta ? ':' . $porta : '')) === $qui || $host === $sito);
}

/** Un percorso del sito per tornare indietro: solo percorsi interni semplici. */
function wl_pagina(mixed $p): string {
    $p = is_string($p) ? $p : '/';
    return preg_match('~^/[a-z0-9/_-]{0,180}$~', $p) && !str_contains($p, '//') ? $p : '/';
}

/** Un id di widget (per le ancore e per riconoscere l'esito): come gli id dell'editor. */
function wl_id_widget(mixed $w): string {
    return is_string($w) && preg_match('/^[a-z0-9]{1,12}$/', $w) ? $w : '';
}

/** Gli indirizzi a cui va un avviso: validi, al massimo 3; vuoti, quello degli avvisi del sito. */
function wl_indirizzi(mixed $testo): array {
    $out = [];
    foreach (preg_split('/[\s,;]+/', is_string($testo) ? $testo : '', -1, PREG_SPLIT_NO_EMPTY) as $e) {
        if (filter_var($e, FILTER_VALIDATE_EMAIL) && strlen($e) <= 190 && !preg_match('/[\r\n]/', $e)) $out[strtolower($e)] = $e;
    }
    $out = array_slice(array_values($out), 0, 3);
    if (!$out && function_exists('posta_notifica_email') && posta_notifica_email() !== '') $out = [posta_notifica_email()];
    return $out;
}

// ------------------------------------------------------------
// Date
// ------------------------------------------------------------

/** Una data AAAA-MM-GG vera (niente 2026-02-30), oppure null. */
function wl_data(mixed $d): ?DateTimeImmutable {
    if (!is_string($d) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return null;
    $x = DateTimeImmutable::createFromFormat('!Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d ? $x : null;
}

/** "venerdì 4 dicembre 2026". */
function wl_data_estesa(string $d, bool $anno = true): string {
    $x = wl_data($d);
    if (!$x) return $d;
    $g = ['lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato', 'domenica'][(int)$x->format('N') - 1];
    return $g . ' ' . (int)$x->format('j') . ' ' . WL_MESI[(int)$x->format('n') - 1] . ($anno ? ' ' . $x->format('Y') : '');
}

/** Il mese chiesto (AAAA-MM), dentro due anni prima e tre dopo; altrimenti quello di oggi. */
function wl_mese(mixed $m): DateTimeImmutable {
    $oggi = new DateTimeImmutable('first day of this month midnight');
    if (!is_string($m) || !preg_match('/^(\d{4})-(\d{2})$/', $m, $x) || (int)$x[2] < 1 || (int)$x[2] > 12) return $oggi;
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $m . '-01');
    if (!$d || $d < $oggi->modify('-24 months') || $d > $oggi->modify('+36 months')) return $oggi;
    return $d;
}

/** Un'ora HH:MM valida, oppure ''. */
function wl_ora(mixed $o): string {
    $o = is_string($o) ? trim($o) : '';
    if (!preg_match('/^(\d{1,2})[:.](\d{2})$/', $o, $m) || (int)$m[1] > 23 || (int)$m[2] > 59) return '';
    return sprintf('%02d:%02d', (int)$m[1], (int)$m[2]);
}

// ------------------------------------------------------------
// File per il calendario (.ics) e per la rubrica (.vcf)
// ------------------------------------------------------------

/** Testo per i file .ics e .vcf: via a capo e caratteri di controllo, virgole e punti e virgola protetti. */
function wl_ics_testo(string $s): string {
    $s = (string)preg_replace('/[\x00-\x1F\x7F\x{2028}\x{2029}\x{85}]+/u', ' ', $s);
    return str_replace(['\\', ';', ','], ['\\\\', '\\;', '\\,'], trim($s));
}

/** Una riga lunga piegata a 75 byte, senza spezzare un carattere. */
function wl_ics_piega(string $riga): string {
    $out = '';
    while (strlen($riga) > 75) {
        $n = 75;
        while ($n > 1 && (ord($riga[$n]) & 0xC0) === 0x80) $n--;
        $out .= substr($riga, 0, $n) . "\r\n ";
        $riga = substr($riga, $n);
    }
    return $out . $riga;
}

/**
 * Il file .ics di un evento. $e: titolo, inizio (timestamp), fine (timestamp, 0: due ore dopo), luogo, descrizione, url, uid.
 * Ore in UTC con la Z: valgono in ogni fuso.
 */
function wl_ics(array $e): string {
    $ini = (int)$e['inizio'];
    $fine = (int)($e['fine'] ?? 0) > $ini ? (int)$e['fine'] : $ini + 7200;
    $z = fn(int $t) => gmdate('Ymd\THis\Z', $t);
    $host = (string)parse_url(cms_url_sito(), PHP_URL_HOST) ?: 'sito';
    $righe = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//plumeCMS//Calendario//IT', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'BEGIN:VEVENT',
        'UID:' . preg_replace('/[^a-z0-9.-]/i', '', (string)($e['uid'] ?? md5((string)$e['titolo'] . $ini))) . '@' . $host,
        'DTSTAMP:' . $z(time()), 'DTSTART:' . $z($ini), 'DTEND:' . $z($fine), 'SUMMARY:' . wl_ics_testo((string)$e['titolo'])];
    if (trim((string)($e['luogo'] ?? '')) !== '') $righe[] = 'LOCATION:' . wl_ics_testo((string)$e['luogo']);
    if (trim((string)($e['descrizione'] ?? '')) !== '') $righe[] = 'DESCRIPTION:' . wl_ics_testo(mb_substr((string)$e['descrizione'], 0, 1000));
    if (preg_match('~^https?://~', (string)($e['url'] ?? ''))) $righe[] = 'URL:' . wl_ics_testo((string)$e['url']);
    array_push($righe, 'END:VEVENT', 'END:VCALENDAR');
    return implode("\r\n", array_map('wl_ics_piega', $righe)) . "\r\n";
}

/** I link per i calendari online più diffusi (niente chiavi: sono indirizzi pubblici con l'evento dentro). */
function wl_link_calendari(array $e): array {
    $ini = (int)$e['inizio'];
    $fine = (int)($e['fine'] ?? 0) > $ini ? (int)$e['fine'] : $ini + 7200;
    $titolo = mb_substr((string)$e['titolo'], 0, 200);
    $luogo = mb_substr((string)($e['luogo'] ?? ''), 0, 200);
    $descr = mb_substr((string)($e['descrizione'] ?? ''), 0, 500);
    return [
        'google' => 'https://calendar.google.com/calendar/render?' . http_build_query(['action' => 'TEMPLATE', 'text' => $titolo, 'dates' => gmdate('Ymd\THis\Z', $ini) . '/' . gmdate('Ymd\THis\Z', $fine), 'location' => $luogo, 'details' => $descr]),
        'outlook' => 'https://outlook.live.com/calendar/0/deeplink/compose?' . http_build_query(['path' => '/calendar/action/compose', 'rru' => 'addevent', 'subject' => $titolo, 'startdt' => gmdate('Y-m-d\TH:i:s\Z', $ini), 'enddt' => gmdate('Y-m-d\TH:i:s\Z', $fine), 'location' => $luogo, 'body' => $descr]),
    ];
}

/** Il file .vcf (vCard 3.0) di un biglietto da visita. $c: nome, ruolo, azienda, telefono, email, sito, indirizzo, social[], nota. */
function wl_vcf(array $c): string {
    $nome = wl_ics_testo((string)($c['nome'] ?? ''));
    $parti = preg_split('/\s+/', trim((string)($c['nome'] ?? '')));
    $cognome = count($parti) > 1 ? array_pop($parti) : '';
    $righe = ['BEGIN:VCARD', 'VERSION:3.0', 'FN:' . $nome, 'N:' . wl_ics_testo($cognome) . ';' . wl_ics_testo(implode(' ', $parti)) . ';;;'];
    if (trim((string)($c['azienda'] ?? '')) !== '') $righe[] = 'ORG:' . wl_ics_testo((string)$c['azienda']);
    if (trim((string)($c['ruolo'] ?? '')) !== '') $righe[] = 'TITLE:' . wl_ics_testo((string)$c['ruolo']);
    $tel = preg_replace('/[^\d+]/', '', (string)($c['telefono'] ?? ''));
    if ($tel !== '') $righe[] = 'TEL;TYPE=CELL,VOICE:' . $tel;
    $em = trim((string)($c['email'] ?? ''));
    if ($em !== '' && filter_var($em, FILTER_VALIDATE_EMAIL) && !preg_match('/[\r\n]/', $em)) $righe[] = 'EMAIL;TYPE=INTERNET:' . $em;
    foreach (array_merge([(string)($c['sito'] ?? '')], (array)($c['social'] ?? [])) as $u) {
        if (preg_match('~^https?://[^\s"<>]+$~i', (string)$u)) $righe[] = 'URL:' . wl_ics_testo((string)$u);
    }
    if (trim((string)($c['indirizzo'] ?? '')) !== '') $righe[] = 'ADR;TYPE=WORK:;;' . wl_ics_testo((string)$c['indirizzo']) . ';;;;';
    if (trim((string)($c['nota'] ?? '')) !== '') $righe[] = 'NOTE:' . wl_ics_testo(mb_substr((string)$c['nota'], 0, 500));
    $righe[] = 'END:VCARD';
    return implode("\r\n", array_map('wl_ics_piega', $righe)) . "\r\n";
}

/** Il nome di un file scaricato: solo lettere, cifre e trattini. */
function wl_nome_file(string $s, string $ext): string {
    $a = function_exists('cms_ascii') ? cms_ascii($s) : $s;
    $a = trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower((string)$a)), '-');
    return (substr($a, 0, 60) ?: 'file') . '.' . $ext;
}

// ------------------------------------------------------------
// Addon
// ------------------------------------------------------------

/** L'addon Eventi con iscrizione è acceso e il suo motore è caricato? */
function wl_eventi_acceso(): bool {
    if (!function_exists('cms_modulo') || !cms_modulo('eventi-iscrizione')) return false;
    if (!function_exists('evi_eventi')) {
        $f = cms_modulo_dir('eventi-iscrizione') . '/includes/eventi.php';
        if (!is_file($f)) return false;
        require_once $f;
    }
    return function_exists('evi_eventi');
}

/** Le opzioni della tendina degli eventi (pubblicati, futuri prima). Con l'addon spento, una voce che lo dice. */
function wl_opzioni_eventi(): array {
    $o = ['' => 'Scegli un evento'];
    try {
        if (!wl_eventi_acceso()) return $o + ['0' => '(serve l\'addon Eventi con iscrizione)'];
        foreach (evi_eventi(false) as $e) $o[(string)$e['id']] = mb_substr((string)$e['titolo'], 0, 60) . ' (' . date('d/m/Y', (int)$e['inizio_ts']) . ($e['stato'] !== 'pubblicato' ? ', ' . $e['stato'] : '') . ')';
    } catch (Throwable $x) { error_log('locali, eventi: ' . $x->getMessage()); }
    return $o;
}

/** Un evento dell'addon (pubblicato o annullato), con i posti occupati; null se l'addon è spento o l'evento non c'è. */
function wl_evento(mixed $id): ?array {
    if (!is_scalar($id) || !ctype_digit((string)$id) || (int)$id < 1 || !wl_eventi_acceso()) return null;
    try { $e = evi_evento((int)$id); } catch (Throwable $x) { error_log('locali, evento: ' . $x->getMessage()); return null; }
    return $e ?: null;
}

/** L'addon Prenotazioni è acceso e il suo motore è caricato? */
function wl_prenotazioni_acceso(): bool {
    if (!function_exists('cms_modulo') || !cms_modulo('prenotazioni')) return false;
    if (!function_exists('pren_giorni')) {
        $f = cms_modulo_dir('prenotazioni') . '/includes/prenotazioni.php';
        if (!is_file($f)) return false;
        require_once $f;
    }
    return function_exists('pren_giorni');
}

function wl_statistiche_accese(): bool {
    return function_exists('cms_modulo') && (bool)cms_modulo('statistiche');
}

// ------------------------------------------------------------
// Form sotto cui finiscono le richieste (Invii dei form)
// ------------------------------------------------------------

function wl_form_id(): int {
    if (!function_exists('form_schema')) require_once __DIR__ . '/form.php';
    form_schema();
    $st = db()->prepare('SELECT id FROM ' . tbl('moduli') . ' WHERE slug = ?');
    $st->execute([WL_FORM_SLUG]);
    $id = (int)$st->fetchColumn();
    if ($id) return $id;
    $campi = json_encode([['nome' => 'richiesta', 'etichetta' => 'Richiesta', 'tipo' => 'testolungo', 'obbligatorio' => false, 'segnaposto' => '', 'opzioni' => [], 'meta' => '']], JSON_UNESCAPED_UNICODE);
    db()->prepare('INSERT INTO ' . tbl('moduli') . " (nome, slug, titolo, intro, campi, pulsante, consenso, lista_id, lista_conferma, avviso, avviso_a, omaggio, grazie_titolo, grazie_testo, grazie_link, attivo, creato, aggiornato)
        VALUES ('Richieste di date, tavoli e liste d''attesa', ?, '', 'Le richieste che arrivano dai widget Calendario disponibilità, Piantina della sala e Lista d''attesa.', ?, 'Invia', '', 0, 0, 0, '', '', '', '', '', 0, NOW(), NOW())")->execute([WL_FORM_SLUG, $campi]);
    return (int)db()->lastInsertId();
}

/** Una richiesta nei registri del motore dei form, l'avviso all'attività e l'evento per gli addon (CRM). */
function wl_registra_invio(string $titolo, array $dati, string $nome, string $email, string $tel, string $pagina, array $a, string $consenso, string $tipoEvento): void {
    $fid = wl_form_id();
    $ora = date('Y-m-d H:i:s');
    db()->prepare('INSERT INTO ' . tbl('moduli_invii') . ' (modulo_id, email, nome, dati, pagina, ip, creato, aggiornato) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$fid, $email, $nome, json_encode($dati, JSON_UNESCAPED_UNICODE), mb_substr($pagina, 0, 190), function_exists('moduli_ip') ? moduli_ip() : '', $ora, $ora]);
    $righe = implode('', array_map(fn($k, $v) => '<p style="margin:0 0 10px"><b>' . h((string)$k) . ':</b> ' . nl2br(h((string)$v)) . '</p>', array_keys($dati), $dati));
    $testo = $righe . '<p>Rispondi a questa email per scrivere a ' . h($nome) . ': la richiesta non è ancora confermata.</p><p style="color:#888;font-size:13px">Dalla pagina ' . h($pagina) . ', il ' . date('d/m/Y H:i') . '.</p>';
    $corpo = function_exists('moduli_email_avviso') ? moduli_email_avviso($titolo, $testo, 'Apri nel pannello', cms_url_pannello() . 'locali.php') : moduli_email_html($titolo, $testo);
    foreach ($a as $x) {
        if (!posta_invia($x, $titolo, $corpo, moduli_intestazioni($email, $nome), 'avviso_form')) error_log('locali: avviso non partito: ' . (function_exists('posta_errore') ? posta_errore() : ''));
    }
    if (function_exists('moduli_inviato')) {
        $campi = [];
        foreach ($dati as $k => $v) if (!in_array($k, ['Nome', 'Email', 'Telefono'], true)) $campi[] = ['etichetta' => (string)$k, 'valore' => (string)$v, 'tipo' => $k === 'Note' ? 'testolungo' : 'testo'];
        try {
            moduli_inviato(['tipo' => $tipoEvento, 'id' => $fid, 'nome' => $titolo, 'pagina' => $pagina, 'contatto' => ['nome' => $nome, 'email' => $email, 'telefono' => $tel], 'campi' => $campi,
                'privacy' => $consenso !== '' ? $consenso : "Ho letto l'informativa privacy e accetto il trattamento dei miei dati per questa richiesta."]);
        } catch (Throwable $x) { error_log('locali, modulo_inviato: ' . $x->getMessage()); }
    }
}

// ------------------------------------------------------------
// Calendario disponibilità
// ------------------------------------------------------------

/** Il nome di un calendario: minuscole, cifre e trattini (lo scrive chi fa la pagina, per esempio "casa-al-mare"). */
function wl_nome_calendario(mixed $n): string {
    $n = is_string($n) ? strtolower(trim($n)) : '';
    $n = (string)preg_replace('/[^a-z0-9-]+/', '-', $n);
    return substr(trim($n, '-'), 0, 60) ?: 'principale';
}

/** I giorni segnati di un calendario fra due date: [AAAA-MM-GG => [stato, prezzo, nota]]. */
function wl_giorni(string $cal, string $da, string $a): array {
    wl_installa();
    $st = db()->prepare('SELECT giorno, stato, prezzo, nota FROM ' . tbl('wl_disponibilita') . ' WHERE calendario = ? AND giorno BETWEEN ? AND ?');
    $st->execute([$cal, $da, $a]);
    $out = [];
    foreach ($st->fetchAll() as $r) $out[(string)$r['giorno']] = [isset(WL_STATI_GIORNO[$r['stato']]) ? (string)$r['stato'] : 'libero', (string)$r['prezzo'], (string)$r['nota']];
    // Le richieste già confermate dal pannello occupano i loro giorni (la notte della partenza no).
    $st = db()->prepare('SELECT dal, al FROM ' . tbl('wl_richieste') . " WHERE tipo = 'date' AND chiave = ? AND stato = 'confermata' AND al >= ? AND dal <= ?");
    $st->execute([$cal, $da, $a]);
    foreach ($st->fetchAll() as $r) {
        for ($d = new DateTimeImmutable((string)$r['dal']); $d->format('Y-m-d') < (string)$r['al'] || ((string)$r['al'] === (string)$r['dal'] && $d->format('Y-m-d') === (string)$r['dal']); $d = $d->modify('+1 day')) {
            $k = $d->format('Y-m-d');
            $out[$k] = ['occupato', $out[$k][1] ?? '', $out[$k][2] ?? ''];
            if ((string)$r['al'] === (string)$r['dal']) break;
        }
    }
    return $out;
}

/** Segna i giorni da $da a $a (compresi) di un calendario. Stato 'libero' senza prezzo né nota toglie la riga. */
function wl_segna_giorni(string $cal, string $da, string $a, string $stato, string $prezzo = '', string $nota = ''): int {
    wl_installa();
    $x = wl_data($da); $y = wl_data($a);
    if (!$x || !$y || $y < $x || !isset(WL_STATI_GIORNO[$stato])) return 0;
    if ($x->diff($y)->days > 731) return 0;
    $n = 0;
    $ora = date('Y-m-d H:i:s');
    for ($d = $x; $d <= $y; $d = $d->modify('+1 day')) {
        if ($stato === 'libero' && $prezzo === '' && $nota === '') {
            db()->prepare('DELETE FROM ' . tbl('wl_disponibilita') . ' WHERE calendario = ? AND giorno = ?')->execute([$cal, $d->format('Y-m-d')]);
        } else {
            db()->prepare('INSERT INTO ' . tbl('wl_disponibilita') . ' (calendario, giorno, stato, prezzo, nota, aggiornato) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE stato = VALUES(stato), prezzo = VALUES(prezzo), nota = VALUES(nota), aggiornato = VALUES(aggiornato)')
                ->execute([$cal, $d->format('Y-m-d'), $stato, mb_substr($prezzo, 0, 40), mb_substr($nota, 0, 120), $ora]);
        }
        $n++;
    }
    return $n;
}

/** I calendari che hanno almeno un giorno segnato (per il pannello). */
function wl_calendari(): array {
    wl_installa();
    return array_map('strval', db()->query('SELECT DISTINCT calendario FROM ' . tbl('wl_disponibilita') . ' ORDER BY calendario')->fetchAll(PDO::FETCH_COLUMN) ?: []);
}

/**
 * Lo stato dei giorni di un mese per il widget: [AAAA-MM-GG => [stato, prezzo, nota]] per ogni giorno del mese, dal calendario
 * del pannello oppure dalle Prenotazioni (un giorno con almeno un orario libero è libero, uno senza è occupato).
 * $pred: lo stato dei giorni non segnati ("libero" o "richiesta"). I giorni passati sono 'passato'.
 */
function wl_mese_disponibilita(array $cfg, DateTimeImmutable $mese): array {
    $fine = $mese->modify('last day of this month');
    $oggi = date('Y-m-d');
    $out = [];
    if (($cfg['fonte'] ?? '') === 'prenotazioni' && wl_prenotazioni_acceso()) {
        try {
            $s = pren_servizio((int)($cfg['servizio'] ?? 0));
            if ($s && !empty($s['attivo'])) {
                $da = max($oggi, $mese->format('Y-m-d'));
                $giorni = pren_giorni($s, 0, $da, (int)$fine->format('j'));
                foreach ($giorni as $g) if (is_array($g) && isset($g['d'])) $out[(string)$g['d']] = [(int)$g['n'] > 0 ? 'libero' : 'occupato', '', ''];
            }
        } catch (Throwable $x) { error_log('locali, prenotazioni: ' . $x->getMessage()); }
        $pred = 'occupato';
    } else {
        $out = wl_giorni(wl_nome_calendario($cfg['calendario'] ?? ''), $mese->format('Y-m-d'), $fine->format('Y-m-d'));
        $pred = ($cfg['predefinito'] ?? 'libero') === 'richiesta' ? 'richiesta' : 'libero';
    }
    $tutti = [];
    for ($d = $mese; $d <= $fine; $d = $d->modify('+1 day')) {
        $k = $d->format('Y-m-d');
        $tutti[$k] = $k < $oggi ? ['passato', '', ''] : ($out[$k] ?? [$pred, '', '']);
    }
    return $tutti;
}

// ------------------------------------------------------------
// Piantina della sala
// ------------------------------------------------------------

/** Una piantina pulita: larghezza e altezza in celle, tavoli [id, numero, posti, forma, x, y, l, a]. */
function wl_piantina_pulisci(mixed $d): array {
    $d = is_array($d) ? $d : [];
    $out = ['larghezza' => max(4, min(WL_PIANTINA_LATO_MAX, (int)($d['larghezza'] ?? 16))), 'altezza' => max(4, min(WL_PIANTINA_LATO_MAX, (int)($d['altezza'] ?? 10))), 'tavoli' => [], 'note' => wl_testo($d['note'] ?? '', 200)];
    $visti = [];
    foreach (array_slice(is_array($d['tavoli'] ?? null) ? array_values($d['tavoli']) : [], 0, WL_PIANTINA_MAX_TAVOLI) as $t) {
        if (!is_array($t)) continue;
        $num = wl_testo($t['numero'] ?? '', 12);
        $num = (string)preg_replace('/[^\p{L}\p{N} ._-]/u', '', $num);
        if ($num === '' || isset($visti[mb_strtolower($num)])) continue;
        $visti[mb_strtolower($num)] = true;
        $l = max(1, min(8, (int)($t['l'] ?? 2))); $a = max(1, min(8, (int)($t['a'] ?? 2)));
        $out['tavoli'][] = [
            'id' => substr(md5(mb_strtolower($num)), 0, 8), 'numero' => $num, 'posti' => max(1, min(40, (int)($t['posti'] ?? 4))),
            'forma' => in_array($t['forma'] ?? '', ['tondo', 'quadrato', 'lungo'], true) ? (string)$t['forma'] : 'quadrato',
            'x' => max(0, min($out['larghezza'] - $l, (int)($t['x'] ?? 0))), 'y' => max(0, min($out['altezza'] - $a, (int)($t['y'] ?? 0))), 'l' => $l, 'a' => $a,
            'zona' => wl_testo($t['zona'] ?? '', 40),
        ];
    }
    return $out;
}

function wl_piantine(): array {
    wl_installa();
    $out = [];
    foreach (db()->query('SELECT * FROM ' . tbl('wl_piantine') . ' ORDER BY nome, id')->fetchAll() as $r) $out[(int)$r['id']] = ['id' => (int)$r['id'], 'nome' => (string)$r['nome']] + wl_piantina_pulisci(json_decode((string)$r['dati'], true));
    return $out;
}

function wl_piantina(mixed $id): ?array {
    if (!is_scalar($id) || !ctype_digit((string)$id)) return null;
    return wl_piantine()[(int)$id] ?? null;
}

function wl_piantina_salva(int $id, string $nome, array $dati): int {
    wl_installa();
    $nome = wl_testo($nome, 100) ?: 'Sala';
    $json = json_encode(wl_piantina_pulisci($dati), JSON_UNESCAPED_UNICODE);
    $ora = date('Y-m-d H:i:s');
    if ($id > 0) {
        db()->prepare('UPDATE ' . tbl('wl_piantine') . ' SET nome = ?, dati = ?, aggiornato = ? WHERE id = ?')->execute([$nome, $json, $ora, $id]);
        return $id;
    }
    db()->prepare('INSERT INTO ' . tbl('wl_piantine') . ' (nome, dati, creato, aggiornato) VALUES (?,?,?,?)')->execute([$nome, $json, $ora, $ora]);
    return (int)db()->lastInsertId();
}

/** I tavoli già chiesti o confermati per una data e una fascia: [id del tavolo => stato]. */
function wl_tavoli_occupati(int $piantina, string $giorno, string $fascia): array {
    wl_installa();
    $st = db()->prepare('SELECT tavolo, stato FROM ' . tbl('wl_richieste') . " WHERE tipo = 'tavolo' AND chiave = ? AND dal = ? AND fascia = ? AND stato IN ('chiesta','confermata')");
    $st->execute([(string)$piantina, $giorno, $fascia]);
    $out = [];
    foreach ($st->fetchAll() as $r) $out[(string)$r['tavolo']] = ($out[(string)$r['tavolo']] ?? '') === 'confermata' ? 'confermata' : (string)$r['stato'];
    return $out;
}

/** Le fasce orarie scritte nel widget ("Pranzo 12:30-14:30"): nomi puliti, al massimo 8. */
function wl_fasce(mixed $testo): array {
    $out = [];
    foreach (preg_split('/\r\n|\r|\n|,/', is_string($testo) ? $testo : '') as $f) {
        $f = wl_testo($f, 40);
        if ($f !== '' && !in_array($f, $out, true)) $out[] = $f;
        if (count($out) >= 8) break;
    }
    return $out ?: ['Cena'];
}

// ------------------------------------------------------------
// Lista d'attesa
// ------------------------------------------------------------

/** Il contatto nella base della newsletter (senza iscriverlo): l'id che c'è, oppure uno nuovo "non iscritto". 0 se non si può. */
function wl_contatto(string $email, string $nome): int {
    try {
        if (!function_exists('newsletter_id_da_email')) require_once __DIR__ . '/newsletter.php';
        newsletter_schema();
        if ($id = newsletter_id_da_email($email)) return $id;
        if (function_exists('limiti_lucchetto_prendi') && !limiti_lucchetto_prendi()) return 0;
        try {
            if (function_exists('limiti_contatti_ammessi') && !limiti_contatti_ammessi(1)) return 0;
            $ora = date('Y-m-d H:i:s');
            db()->prepare('INSERT INTO ' . tbl('newsletter_iscritti') . " (email, nome, stato, fonte, consenso_versione, creato, aggiornato) VALUES (?, ?, 'solo_crm', 'attesa', '', ?, ?)")->execute([$email, mb_substr($nome, 0, 100), $ora, $ora]);
            $id = (int)db()->lastInsertId();
        } finally { if (function_exists('limiti_lucchetto_lascia')) limiti_lucchetto_lascia(); }
        if (function_exists('newsletter_storia_scrivi')) newsletter_storia_scrivi($id, 'creato', 'Entrato in una lista d\'attesa dal sito (non iscritto alla newsletter)');
        return $id;
    } catch (Throwable $x) {
        error_log('locali, contatto: ' . $x->getMessage());
        return 0;
    }
}

/** Chi è in una lista: in ordine di arrivo, con lo stato. */
function wl_lista(string $lista): array {
    wl_installa();
    $st = db()->prepare('SELECT * FROM ' . tbl('wl_attesa') . ' WHERE lista = ? ORDER BY id');
    $st->execute([$lista]);
    return $st->fetchAll();
}

/** Le liste che hanno almeno una persona: [lista => [titolo, quanti in attesa, evento]]. */
function wl_liste(): array {
    wl_installa();
    $out = [];
    foreach (db()->query('SELECT lista, MAX(titolo) t, MAX(evento_id) e, SUM(stato = \'attesa\') n, SUM(stato = \'offerto\') o, COUNT(*) tot FROM ' . tbl('wl_attesa') . ' GROUP BY lista ORDER BY MAX(id) DESC')->fetchAll() as $r) {
        $out[(string)$r['lista']] = ['titolo' => (string)$r['t'], 'evento' => (int)$r['e'], 'attesa' => (int)$r['n'], 'offerti' => (int)$r['o'], 'tutti' => (int)$r['tot']];
    }
    return $out;
}

/** La riga dell'offerta di un link, se il codice torna, l'offerta è aperta e non è scaduta. */
function wl_offerta(mixed $id, mixed $t): ?array {
    if (!is_string($id) || !ctype_digit($id) || !is_string($t) || !preg_match('/^[a-f0-9]{48}$/', $t)) return null;
    wl_installa();
    $st = db()->prepare('SELECT * FROM ' . tbl('wl_attesa') . ' WHERE id = ?');
    $st->execute([(int)$id]);
    $r = $st->fetch();
    if (!$r || $r['stato'] !== 'offerto' || (string)$r['token'] === '' || !hash_equals((string)$r['token'], hash('sha256', $t))) return null;
    if ($r['offerta_scade'] === null || strtotime((string)$r['offerta_scade']) < time()) return null;
    return $r;
}

/** Offre il posto al primo in lista: link con un codice che vale $r['ore'] ore, email. Ritorna l'id o 0. */
function wl_offri_al_primo(string $lista): int {
    $id = (int)wl_transazione(function (PDO $pdo) use ($lista) {
        $st = $pdo->prepare('SELECT * FROM ' . tbl('wl_attesa') . " WHERE lista = ? AND stato IN ('attesa','offerto') ORDER BY id FOR UPDATE");
        $st->execute([$lista]);
        $righe = $st->fetchAll();
        foreach ($righe as $r) if ($r['stato'] === 'offerto') return 0; // c'è già un'offerta aperta
        foreach ($righe as $r) {
            if ($r['stato'] !== 'attesa') continue;
            $codice = bin2hex(random_bytes(24));
            $scade = date('Y-m-d H:i:s', time() + max(1, min(168, (int)$r['ore'])) * 3600);
            $pdo->prepare('UPDATE ' . tbl('wl_attesa') . " SET stato = 'offerto', token = ?, offerta_scade = ?, aggiornato = ? WHERE id = ? AND stato = 'attesa'")->execute([hash('sha256', $codice), $scade, date('Y-m-d H:i:s'), (int)$r['id']]);
            $GLOBALS['wl_ultimo_codice'] = $codice;
            return (int)$r['id'];
        }
        return 0;
    });
    if ($id) wl_email_offerta($id, (string)($GLOBALS['wl_ultimo_codice'] ?? ''));
    unset($GLOBALS['wl_ultimo_codice']);
    return $id;
}

/** Una transazione come quelle degli addon: READ COMMITTED, rollback all'errore. */
function wl_transazione(callable $f) {
    $pdo = db();
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $pdo->beginTransaction();
    try {
        $r = $f($pdo);
        $pdo->commit();
        return $r;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function wl_email_offerta(int $id, string $codice): void {
    $st = db()->prepare('SELECT * FROM ' . tbl('wl_attesa') . ' WHERE id = ?');
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r || $codice === '') return;
    $link = rtrim(cms_url_sito(), '/') . wl_pagina((string)$r['pagina']) . '?' . http_build_query(['wl_posto' => (int)$r['id'], 'wl_t' => $codice]) . '#wl-attesa';
    $scade = date('d/m/Y \a\l\l\e H:i', strtotime((string)$r['offerta_scade']));
    $corpo = '<p>Ciao ' . h((string)$r['nome']) . ',</p><p>si è liberato un posto per <b>' . h((string)$r['titolo']) . '</b> e sei il primo della lista d\'attesa.</p>'
        . '<p>Il posto resta tuo fino al ' . h($scade) . ': per prenderlo apri il link e conferma. Dopo quell\'ora passa alla persona che viene dopo di te.</p>';
    $html = moduli_email_html('Si è liberato un posto', $corpo, 'Prendi il posto', $link);
    if (!posta_invia((string)$r['email'], 'Si è liberato un posto: ' . mb_substr((string)$r['titolo'], 0, 120), $html, moduli_intestazioni(), 'avviso_form')) error_log('locali: email del posto liberato non partita');
}

/**
 * Il giro della lista d'attesa: le offerte scadute passano al seguente; per le liste legate a un evento dell'addon Eventi
 * (senza la sua lista d'attesa), quando ci sono posti liberi e nessuna offerta aperta, il posto si offre al primo.
 * Si fa al più una volta ogni 2 minuti (impostazione wl_giro), quando si apre una pagina con un widget della lista o dei posti,
 * una pagina del pannello dei locali o arriva una richiesta.
 */
function wl_attesa_giro(bool $forza = false): void {
    try {
        wl_installa();
        $ultimo = (int)get_setting('wl_giro', '0');
        if (!$forza && $ultimo > time() - 120) return;
        save_setting('wl_giro', (string)time());
        $scadute = db()->prepare('SELECT id, lista FROM ' . tbl('wl_attesa') . " WHERE stato = 'offerto' AND offerta_scade < ?");
        $scadute->execute([date('Y-m-d H:i:s')]);
        $liste = [];
        foreach ($scadute->fetchAll() as $r) {
            db()->prepare('UPDATE ' . tbl('wl_attesa') . " SET stato = 'scaduto', token = '', aggiornato = ? WHERE id = ? AND stato = 'offerto'")->execute([date('Y-m-d H:i:s'), (int)$r['id']]);
            $liste[(string)$r['lista']] = true;
        }
        if (wl_eventi_acceso()) {
            foreach (db()->query('SELECT DISTINCT lista, evento_id FROM ' . tbl('wl_attesa') . " WHERE evento_id > 0 AND stato = 'attesa'")->fetchAll() as $r) {
                $e = wl_evento((int)$r['evento_id']);
                if ($e && empty($e['attesa']) && evi_aperte($e) && evi_liberi($e) > 0) $liste[(string)$r['lista']] = true;
                elseif ($e && !evi_aperte($e)) unset($liste[(string)$r['lista']]);
            }
        }
        foreach (array_keys($liste) as $l) {
            if (str_starts_with($l, 'evento:')) {
                $e = wl_evento(substr($l, 7));
                if (!$e || !evi_aperte($e) || evi_liberi($e) < 1) continue;
            }
            wl_offri_al_primo($l);
        }
    } catch (Throwable $x) {
        error_log('locali, giro della lista d\'attesa: ' . $x->getMessage());
    }
}

// ------------------------------------------------------------
// Arriviamo da te: CAP e comuni
// ------------------------------------------------------------

/** Una parola da cercare: minuscole senza accenti, senza "di", "comune di", spazi doppi. */
function wl_cap_chiave(string $s): string {
    $a = function_exists('cms_ascii') ? cms_ascii($s) : $s;
    $a = strtolower((string)$a);
    $a = (string)preg_replace('/^(comune di|citta di)\s+/', '', trim($a));
    $a = (string)preg_replace('/[^a-z0-9]+/', ' ', $a);
    return mb_substr(trim($a), 0, 40);
}

/**
 * Le zone del widget più quelle del sito: [chiave => [nome, esito, testo, costo]]. Una zona del widget: nome, elenco di CAP e
 * comuni (separati da virgole), esito (si, forse), testo, costo. Dal sito (se chiesto): le zone servite delle sedi e le
 * pagine per zona, esito "si" con il testo della prima zona del widget o quello di partenza.
 */
function wl_cap_zone(array $v): array {
    $out = [];
    foreach ((array)($v['zone'] ?? []) as $z) {
        if (!is_array($z)) continue;
        $esito = in_array($z['esito'] ?? '', ['si', 'forse'], true) ? (string)$z['esito'] : 'si';
        foreach (preg_split('/[,;\n]+/', (string)($z['voci'] ?? '')) as $voce) {
            $k = wl_cap_chiave((string)$voce);
            if ($k === '' || isset($out[$k])) continue;
            $out[$k] = ['nome' => trim((string)$voce), 'zona' => trim((string)($z['nome'] ?? '')), 'esito' => $esito, 'testo' => (string)($z['testo'] ?? ''), 'costo' => (string)($z['costo'] ?? '')];
        }
    }
    if (!empty($v['dal_sito'])) {
        $nomi = [];
        try {
            if (function_exists('sedi_tutte')) foreach (sedi_tutte() as $s) { $nomi[] = (string)$s['citta']; if ($s['cap'] !== '') $nomi[] = (string)$s['cap']; foreach ($s['zona'] as $z) $nomi[] = (string)$z; }
            if (function_exists('zone_tutte') && function_exists('zone_attive') && zone_attive()) foreach (zone_tutte() as $z) $nomi[] = (string)($z['zona'] ?? '');
        } catch (Throwable $x) { error_log('locali, zone del sito: ' . $x->getMessage()); }
        foreach ($nomi as $n) {
            $n = (string)preg_replace('/^(provincia di|prov\.|regione)\s+/iu', '', trim($n));
            $k = wl_cap_chiave($n);
            if ($k === '' || isset($out[$k])) continue;
            $out[$k] = ['nome' => $n, 'zona' => '', 'esito' => 'si', 'testo' => (string)($v['testo_si'] ?? ''), 'costo' => ''];
        }
    }
    return $out;
}

/** La risposta per quello che ha scritto la persona: [esito (si, forse, no, vuoto, errore), zona trovata o null]. */
function wl_cap_cerca(array $v, string $q): array {
    $q = wl_testo($q, 60);
    if ($q === '') return ['vuoto', null];
    if (!preg_match('/^[\p{L}\p{N} \'.-]{2,60}$/u', $q)) return ['errore', null];
    $k = wl_cap_chiave($q);
    if ($k === '') return ['errore', null];
    $zone = wl_cap_zone($v);
    if (isset($zone[$k])) return [$zone[$k]['esito'], $zone[$k]];
    // Un CAP di cinque cifre che comincia come uno dei prefissi scritti con l'asterisco (401*): tutta la zona.
    if (preg_match('/^\d{5}$/', $k)) foreach ($zone as $z) if (preg_match('/^(\d{2,4})\*$/', trim((string)$z['nome']), $m) && str_starts_with($k, $m[1])) return [$z['esito'], $z];
    return ['no', null];
}

/** Conta una domanda (solo con le Statistiche accese): giorno, CAP o comune normalizzato, esito. Niente altro. */
function wl_cap_conta(string $q, string $esito): void {
    if (!wl_statistiche_accese() || !in_array($esito, ['si', 'forse', 'no'], true)) return;
    if (!empty($_COOKIE) && function_exists('current_user') && @current_user()) return;
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '' || preg_match('/bot|crawl|spider|slurp|curl|wget|python|headless/i', $ua)) return;
    try {
        wl_installa();
        db()->prepare('INSERT INTO ' . tbl('wl_cap') . ' (giorno, chiave, esito, n) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE n = n + 1')->execute([date('Y-m-d'), wl_cap_chiave($q), $esito]);
    } catch (Throwable $x) { error_log('locali, conteggio dei CAP: ' . $x->getMessage()); }
}

/** I CAP e i comuni chiesti negli ultimi $giorni: [chiave, esito, n], i non serviti per primi. */
function wl_cap_chiesti(int $giorni = 90): array {
    wl_installa();
    $st = db()->prepare('SELECT chiave, esito, SUM(n) n FROM ' . tbl('wl_cap') . ' WHERE giorno >= ? GROUP BY chiave, esito ORDER BY (esito = \'no\') DESC, n DESC LIMIT 200');
    $st->execute([date('Y-m-d', time() - $giorni * 86400)]);
    return $st->fetchAll();
}

// ------------------------------------------------------------
// Orari del pulsante WhatsApp
// ------------------------------------------------------------

/**
 * Il pulsante WhatsApp adesso: [aperto, frase per fuori orario]. $orari: [lun..dom => testo], $chiusure. Usa il calcolo degli
 * Orari di apertura (che dice anche alla cache delle pagine quando rifare la pagina). Senza orari: sempre aperto.
 */
function wl_wa_stato(array $orari, array $chiusure, string $prefisso): array {
    if (!function_exists('ewx_orari_stato')) return [true, ''];
    $vuoti = true;
    foreach (array_keys(WL_GIORNI) as $g) if (trim((string)($orari[$g] ?? '')) !== '') $vuoti = false;
    if ($vuoti) return [true, ''];
    $v = $orari + ['chiusure' => $chiusure, 'testo_aperto' => 'Aperto', 'testo_chiuso' => 'Chiuso'];
    [$aperto, $frase] = ewx_orari_stato($v, new DateTimeImmutable('now'));
    if ($aperto) return [true, ''];
    // "Chiuso, apre domani alle 9:00" diventa "Rispondiamo domani alle 9:00".
    $quando = preg_match('/apre (.+)$/u', $frase, $m) ? $m[1] : '';
    return [false, trim($prefisso) . ($quando !== '' ? ' ' . $quando : '')];
}
