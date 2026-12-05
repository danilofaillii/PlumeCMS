<?php
/**
 * 3.0.0: il motore dei widget per coinvolgere (includes/editor-widget-coinvolgere*.php). Manuale tecnico, capitolo dei widget
 * per coinvolgere e navigare.
 *
 * Qui: le tabelle dei sondaggi, delle idee e dei clic della Raccolta link, la firma delle configurazioni dei widget, l'impronta
 * giornaliera di chi vota (come le Statistiche: sha256 di un sale che cambia ogni giorno con IP e user agent, 16 byte, mai l'IP),
 * i limiti per indirizzo, il controllo "stesso sito", i disegni dell'editor riusati da Menu grande e Pannello laterale (i popup
 * costruiti con l'editor della 2.39.0) e il numero vero dell'Obiettivo da raggiungere.
 *
 * Tabelle (utf8mb4, create al primo uso con wc_installa()):
 *   wc_sondaggi        un sondaggio per widget (chiave = id del widget): domanda, risposte, pagina, chiusura
 *   wc_sondaggi_voti   i voti per risposta (aggregati: niente righe per persona)
 *   wc_idee            le idee proposte: titolo, due righe, email facoltativa con il consenso, stato, voti
 *   wc_impronte        le impronte di oggi (chi ha già votato quel sondaggio o quell'idea); quelle dei giorni prima si cancellano
 *   wc_limiti          quante azioni per indirizzo nell'ultima ora (impronta dell'IP, mai l'IP)
 *   wc_raccolte        i link di una Raccolta link (per i nomi nel pannello)
 *   wc_clic            i clic per giorno e per link, anonimi
 */

require_once __DIR__ . '/moduli.php';

const WC_SCHEMA = '1';
const WC_STATI_IDEA = ['attesa' => 'Da approvare', 'valutazione' => 'In valutazione', 'lavorazione' => 'In lavorazione', 'fatto' => 'Fatto', 'scartata' => 'Scartata'];
const WC_STATI_PUBBLICI = ['valutazione', 'lavorazione', 'fatto'];
const WC_CFG_MAX = 6000;           // byte della configurazione firmata
const WC_VOTI_IP_GIORNO = 4;       // voti allo stesso sondaggio (o alla stessa idea) dallo stesso indirizzo in un giorno, anche con browser diversi
const WC_VOTI_ORA = 40;            // voti in un'ora dallo stesso indirizzo, su tutto il sito
const WC_IDEE_ORA = 5;             // idee proposte in un'ora dallo stesso indirizzo
const WC_CLIC_ORA = 60;            // clic contati in un'ora dallo stesso indirizzo
const WC_IDEA_SECONDI = 3;         // tempo minimo fra la pagina e l'invio di un'idea (i programmi sono più veloci)

function wc_tabelle(): array {
    $c = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    return [
        'wc_sondaggi' => 'CREATE TABLE IF NOT EXISTS ' . tbl('wc_sondaggi') . " (
            `chiave` VARCHAR(40) NOT NULL, `domanda` VARCHAR(300) NOT NULL DEFAULT '', `risposte` TEXT, `pagina` VARCHAR(191) NOT NULL DEFAULT '/',
            `chiude` DATETIME DEFAULT NULL, `creato` DATETIME NOT NULL, `aggiornato` DATETIME NOT NULL, PRIMARY KEY (`chiave`)
        )$c",
        'wc_sondaggi_voti' => 'CREATE TABLE IF NOT EXISTS ' . tbl('wc_sondaggi_voti') . " (
            `chiave` VARCHAR(40) NOT NULL, `scelta` TINYINT UNSIGNED NOT NULL, `voti` INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (`chiave`, `scelta`)
        )$c",
        'wc_idee' => 'CREATE TABLE IF NOT EXISTS ' . tbl('wc_idee') . " (
            `id` INT(11) NOT NULL AUTO_INCREMENT, `chiave` VARCHAR(40) NOT NULL, `titolo` VARCHAR(120) NOT NULL, `testo` VARCHAR(400) NOT NULL DEFAULT '',
            `email` VARCHAR(190) NOT NULL DEFAULT '', `consenso` TINYINT(1) NOT NULL DEFAULT 0, `stato` VARCHAR(20) NOT NULL DEFAULT 'attesa',
            `risposta` VARCHAR(400) NOT NULL DEFAULT '', `voti` INT UNSIGNED NOT NULL DEFAULT 0, `pagina` VARCHAR(191) NOT NULL DEFAULT '/',
            `creato` DATETIME NOT NULL, `aggiornato` DATETIME NOT NULL, PRIMARY KEY (`id`), KEY `chiave_stato` (`chiave`, `stato`)
        )$c",
        'wc_impronte' => 'CREATE TABLE IF NOT EXISTS ' . tbl('wc_impronte') . " (
            `giorno` DATE NOT NULL, `impronta` BINARY(16) NOT NULL, PRIMARY KEY (`giorno`, `impronta`)
        )$c",
        'wc_limiti' => 'CREATE TABLE IF NOT EXISTS ' . tbl('wc_limiti') . " (
            `id` INT(11) NOT NULL AUTO_INCREMENT, `impronta` BINARY(16) NOT NULL, `chiave` VARCHAR(60) NOT NULL, `creato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), KEY `impronta` (`impronta`, `chiave`, `creato`)
        )$c",
        'wc_raccolte' => 'CREATE TABLE IF NOT EXISTS ' . tbl('wc_raccolte') . " (
            `chiave` VARCHAR(40) NOT NULL, `nome` VARCHAR(150) NOT NULL DEFAULT '', `voci` TEXT, `pagina` VARCHAR(191) NOT NULL DEFAULT '/',
            `aggiornato` DATETIME NOT NULL, PRIMARY KEY (`chiave`)
        )$c",
        'wc_clic' => 'CREATE TABLE IF NOT EXISTS ' . tbl('wc_clic') . " (
            `giorno` DATE NOT NULL, `chiave` VARCHAR(40) NOT NULL, `voce` TINYINT UNSIGNED NOT NULL, `clic` INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (`giorno`, `chiave`, `voce`)
        )$c",
    ];
}

/** Crea le tabelle la prima volta (una lettura delle impostazioni per richiesta, poi niente). */
function wc_installa(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    if (get_setting('coinvolgere_schema', '') === WC_SCHEMA . '|' . DB_PREFIX) return;
    foreach (wc_tabelle() as $sql) db()->exec($sql);
    save_setting('coinvolgere_schema', WC_SCHEMA . '|' . DB_PREFIX);
}

// ------------------------------------------------------------
// Testi, firme, impronte, limiti
// ------------------------------------------------------------

/** Un testo scritto da un visitatore: stringa, senza caratteri di controllo né a 4 byte, al massimo $max caratteri. */
function wc_testo(mixed $x, int $max, bool $righe = false): string {
    if (!is_string($x) || !mb_check_encoding($x, 'UTF-8')) return '';
    $x = (string)preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $x);
    $x = (string)preg_replace($righe ? '/[\x00-\x09\x0B-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', $righe ? '' : ' ', $x);
    return mb_substr(trim($x), 0, $max);
}

/** La chiave di un widget (il suo id nell'albero dell'editor): solo lettere minuscole e numeri. */
function wc_chiave(mixed $x): string {
    return is_string($x) && preg_match('/^[a-z0-9]{1,40}$/', $x) ? $x : '';
}

/** La configurazione di un widget firmata: [base64, firma]. Chi la rimanda non può cambiarla. */
function wc_firma(string $tipo, array $cfg): array {
    $b = base64_encode((string)json_encode($cfg, JSON_UNESCAPED_UNICODE));
    return [$b, hash_hmac('sha256', 'coinvolgere|' . $tipo . '|' . $b, moduli_segreto())];
}

/** La configurazione arrivata, se la firma è giusta; altrimenti null. */
function wc_verifica(string $tipo, mixed $b, mixed $firma): ?array {
    if (!is_string($b) || !is_string($firma) || $b === '' || strlen($b) > WC_CFG_MAX || !preg_match('/^[a-f0-9]{64}$/', $firma)) return null;
    if (!hash_equals(hash_hmac('sha256', 'coinvolgere|' . $tipo . '|' . $b, moduli_segreto()), $firma)) return null;
    $c = json_decode((string)base64_decode($b, true), true);
    return is_array($c) ? $c : null;
}

/** Il sale di oggi (cambia ogni giorno; le impronte dei giorni prima si cancellano). */
function wc_sale(string $giorno): string {
    $s = json_decode((string)get_setting('coinvolgere_sale', ''), true);
    if (is_array($s) && ($s['giorno'] ?? '') === $giorno && is_string($s['sale'] ?? null) && strlen($s['sale']) === 64) return $s['sale'];
    $nuovo = bin2hex(random_bytes(32));
    $json = json_encode(['giorno' => $giorno, 'sale' => $nuovo]);
    // Due richieste insieme a mezzanotte: vince la prima, l'altra rilegge.
    db()->prepare('INSERT INTO ' . tbl('settings') . ' (setting_key, setting_value) VALUES (\'coinvolgere_sale\', ?) ON DUPLICATE KEY UPDATE setting_value = IF(setting_value LIKE ?, setting_value, ?)')
        ->execute([$json, '{"giorno":"' . $giorno . '"%', $json]);
    $st = db()->prepare('SELECT setting_value FROM ' . tbl('settings') . ' WHERE setting_key = \'coinvolgere_sale\'');
    $st->execute();
    $s = json_decode((string)$st->fetchColumn(), true) ?: [];
    try { db()->prepare('DELETE FROM ' . tbl('wc_impronte') . ' WHERE giorno < ?')->execute([$giorno]); } catch (Throwable $e) { /* la tabella nasce dopo */ }
    return (string)($s['sale'] ?? $nuovo);
}

/** L'impronta di oggi di chi fa la richiesta, per una cosa ($ambito): 16 byte. L'IP e lo user agent non escono da qui. */
function wc_impronta(string $ambito, bool $conBrowser = true): string {
    $g = date('Y-m-d');
    return substr(hash('sha256', wc_sale($g) . '|' . $ambito . '|' . moduli_ip() . ($conBrowser ? '|' . substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 600) : ''), true), 0, 16);
}

/** Segna l'impronta di oggi: vero se è nuova (prima volta), falso se c'era già. */
function wc_impronta_nuova(string $impronta): bool {
    $st = db()->prepare('INSERT IGNORE INTO ' . tbl('wc_impronte') . ' (giorno, impronta) VALUES (?, ?)');
    $st->execute([date('Y-m-d'), $impronta]);
    return $st->rowCount() === 1;
}

/** Troppe azioni di questo tipo nell'ultima ora (o nel giorno) dallo stesso indirizzo? Se no, conta questa. */
function wc_limite(string $chiave, int $massimo, int $secondi = 3600): bool {
    $imp = substr(hash('sha256', wc_sale(date('Y-m-d')) . '|limiti|' . moduli_ip(), true), 0, 16);
    if (random_int(1, 50) === 1) db()->exec('DELETE FROM ' . tbl('wc_limiti') . ' WHERE creato < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('wc_limiti') . ' WHERE impronta = ? AND chiave = ? AND creato > ?');
    $st->execute([$imp, mb_substr($chiave, 0, 60), date('Y-m-d H:i:s', time() - $secondi)]);
    if ((int)$st->fetchColumn() >= $massimo) return true;
    db()->prepare('INSERT INTO ' . tbl('wc_limiti') . ' (impronta, chiave, creato) VALUES (?, ?, NOW())')->execute([$imp, mb_substr($chiave, 0, 60)]);
    return false;
}

/** La richiesta viene dal sito stesso? Sec-Fetch-Site e Origin, quando il browser li manda, devono dirlo. */
function wc_stesso_sito(): bool {
    $sfs = strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
    if ($sfs !== '' && !in_array($sfs, ['same-origin', 'none'], true)) return false;
    $o = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($o === '') return true;
    if ($o === 'null') return false;
    $host = strtolower((string)parse_url($o, PHP_URL_HOST));
    $porta = parse_url($o, PHP_URL_PORT);
    $qui = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $sito = function_exists('cms_url_sito') ? strtolower((string)parse_url(cms_url_sito(), PHP_URL_HOST)) : '';
    return $host !== '' && (($host . ($porta ? ':' . $porta : '')) === $qui || ($sito !== '' && $host === $sito));
}

/** Un programma e non un browser? Niente user agent, troppo lungo o non da browser. */
function wc_robot(): bool {
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    return $ua === '' || strlen($ua) > 600 || !str_starts_with($ua, 'Mozilla/');
}

// ------------------------------------------------------------
// Sondaggio rapido
// ------------------------------------------------------------

/** Il sondaggio chiude a quell'ora? '' = mai. Formato del campo: AAAA-MM-GG oppure AAAA-MM-GG HH:MM. */
function wc_data(string $s, bool $fineGiorno = false): int {
    $s = trim($s);
    if ($s === '') return 0;
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) $s .= $fineGiorno ? ' 23:59:59' : ' 00:00:00';
    elseif (!preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(:\d{2})?$/', $s)) return 0;
    $t = strtotime(str_replace('T', ' ', $s));
    return $t ?: 0;
}

/** I voti di un sondaggio: [scelta => voti], con tutte le risposte (anche a zero). */
function wc_sondaggio_voti(string $chiave, int $risposte): array {
    wc_installa();
    $out = array_fill(0, max(0, $risposte), 0);
    $st = db()->prepare('SELECT scelta, voti FROM ' . tbl('wc_sondaggi_voti') . ' WHERE chiave = ?');
    $st->execute([$chiave]);
    foreach ($st->fetchAll() as $r) if ((int)$r['scelta'] < $risposte) $out[(int)$r['scelta']] = (int)$r['voti'];
    return $out;
}

/** Ricorda domanda e risposte del sondaggio (per il pannello), dalla configurazione firmata. */
function wc_sondaggio_ricorda(string $chiave, array $cfg, string $pagina): void {
    $chiude = (int)($cfg['c'] ?? 0);
    db()->prepare('INSERT INTO ' . tbl('wc_sondaggi') . ' (chiave, domanda, risposte, pagina, chiude, creato, aggiornato) VALUES (?, ?, ?, ?, ?, NOW(), NOW())
        ON DUPLICATE KEY UPDATE domanda = VALUES(domanda), risposte = VALUES(risposte), pagina = VALUES(pagina), chiude = VALUES(chiude), aggiornato = NOW()')
        ->execute([$chiave, mb_substr((string)($cfg['q'] ?? ''), 0, 300), json_encode(array_values((array)($cfg['r'] ?? [])), JSON_UNESCAPED_UNICODE), $pagina, $chiude ? date('Y-m-d H:i:s', $chiude) : null]);
}

/**
 * Un voto. Ritorna l'esito: 'ok', 'gia' (già votato oggi da qui), 'chiuso', 'scelta', 'troppi', 'robot'.
 * $cfg: la configurazione firmata del widget (k chiave, q domanda, r risposte, c chiusura, m quando si vedono i risultati).
 */
function wc_sondaggio_vota(array $cfg, mixed $scelta, string $pagina): string {
    wc_installa();
    $chiave = wc_chiave($cfg['k'] ?? '');
    $risposte = array_values(array_filter((array)($cfg['r'] ?? []), 'is_string'));
    if ($chiave === '' || count($risposte) < 2 || count($risposte) > 6) return 'robot';
    $c = (int)($cfg['c'] ?? 0);
    if ($c > 0 && time() > $c) return 'chiuso';
    if (!is_scalar($scelta) || !ctype_digit((string)$scelta) || (int)$scelta >= count($risposte)) return 'scelta';
    if (wc_limite('voti', WC_VOTI_ORA)) return 'troppi';
    // Una volta al giorno per persona (impronta con il browser) e al massimo WC_VOTI_IP_GIORNO dallo stesso indirizzo (browser
    // diversi, la stessa casa): cambiare user agent non basta per votare cento volte.
    if (!wc_impronta_nuova(wc_impronta('sondaggio|' . $chiave))) return 'gia';
    if (wc_limite('sondaggio|' . $chiave, WC_VOTI_IP_GIORNO, 86400)) return 'gia';
    db()->prepare('INSERT INTO ' . tbl('wc_sondaggi_voti') . ' (chiave, scelta, voti) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE voti = voti + 1')->execute([$chiave, (int)$scelta]);
    wc_sondaggio_ricorda($chiave, $cfg + ['r' => $risposte], $pagina);
    return 'ok';
}

/** I sondaggi per il pannello: chiave, domanda, risposte, voti, pagina, chiusura. */
function wc_sondaggi(): array {
    wc_installa();
    $out = [];
    foreach (db()->query('SELECT * FROM ' . tbl('wc_sondaggi') . ' ORDER BY aggiornato DESC')->fetchAll() as $s) {
        $r = json_decode((string)$s['risposte'], true) ?: [];
        $out[] = $s + ['elenco' => array_values(array_filter($r, 'is_string')), 'voti' => wc_sondaggio_voti((string)$s['chiave'], count($r))];
    }
    return $out;
}

// ------------------------------------------------------------
// Idee votate
// ------------------------------------------------------------

/** Le idee pubbliche di un widget (approvate), dalla più votata. */
function wc_idee_pubbliche(string $chiave, int $quante = 30): array {
    wc_installa();
    $st = db()->prepare('SELECT id, titolo, testo, stato, risposta, voti, creato FROM ' . tbl('wc_idee') . " WHERE chiave = ? AND stato IN ('valutazione','lavorazione','fatto') ORDER BY stato = 'fatto', voti DESC, id DESC LIMIT " . max(1, min(100, $quante)));
    $st->execute([$chiave]);
    return $st->fetchAll();
}

/** Una proposta. Ritorna l'esito: 'ok' oppure un codice d'errore. */
function wc_idea_proponi(array $cfg, array $p, string $pagina): string {
    wc_installa();
    $chiave = wc_chiave($cfg['k'] ?? '');
    if ($chiave === '') return 'robot';
    if (trim((string)($p['sito_web'] ?? '')) !== '') return 'robot';
    $t = (int)($cfg['t'] ?? 0); // l'ora in cui la pagina è stata disegnata, dentro la configurazione firmata
    if ($t <= 0 || time() - $t < WC_IDEA_SECONDI) return 'robot';
    $titolo = wc_testo($p['titolo'] ?? '', 120);
    $testo = wc_testo($p['testo'] ?? '', 400, true);
    if (mb_strlen($titolo) < 3) return 'titolo';
    $email = trim(is_string($p['email'] ?? null) ? $p['email'] : '');
    $consenso = 0;
    if ($email !== '') {
        if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n<>"]/', $email)) return 'email';
        if (empty($p['privacy'])) return 'privacy';
        $consenso = 1;
    }
    if (wc_limite('idee', WC_IDEE_ORA)) return 'troppi';
    db()->prepare('INSERT INTO ' . tbl('wc_idee') . " (chiave, titolo, testo, email, consenso, stato, pagina, creato, aggiornato) VALUES (?, ?, ?, ?, ?, 'attesa', ?, NOW(), NOW())")
        ->execute([$chiave, $titolo, $testo, $email, $consenso, $pagina]);
    // La newsletter, solo se il widget ne offre una e la persona lo ha chiesto: doppia conferma come tutti i form.
    $lista = (int)($cfg['l'] ?? 0);
    if ($email !== '' && $lista > 0 && !empty($p['newsletter']) && function_exists('form_iscrivi')) {
        try { form_iscrivi($email, '', '', $lista, true, ['nome' => 'Idee']); } catch (Throwable $e) { error_log('coinvolgere, idea: iscrizione non riuscita'); }
    }
    return 'ok';
}

/** Un voto a un'idea approvata del widget. Esiti come il sondaggio. */
function wc_idea_vota(array $cfg, mixed $id): string {
    wc_installa();
    $chiave = wc_chiave($cfg['k'] ?? '');
    if ($chiave === '' || !is_scalar($id) || !ctype_digit((string)$id)) return 'robot';
    $st = db()->prepare('SELECT stato FROM ' . tbl('wc_idee') . ' WHERE id = ? AND chiave = ?');
    $st->execute([(int)$id, $chiave]);
    $stato = (string)$st->fetchColumn();
    if (!in_array($stato, ['valutazione', 'lavorazione'], true)) return $stato === 'fatto' ? 'chiuso' : 'scelta';
    if (wc_limite('voti', WC_VOTI_ORA)) return 'troppi';
    if (!wc_impronta_nuova(wc_impronta('idea|' . (int)$id))) return 'gia';
    if (wc_limite('idea|' . (int)$id, WC_VOTI_IP_GIORNO, 86400)) return 'gia';
    db()->prepare('UPDATE ' . tbl('wc_idee') . ' SET voti = voti + 1 WHERE id = ?')->execute([(int)$id]);
    return 'ok';
}

function wc_idea_voti(int $id): int {
    $st = db()->prepare('SELECT voti FROM ' . tbl('wc_idee') . ' WHERE id = ?');
    $st->execute([$id]);
    return (int)$st->fetchColumn();
}

/** Tutte le idee per il pannello. */
function wc_idee_tutte(string $stato = ''): array {
    wc_installa();
    if ($stato !== '' && isset(WC_STATI_IDEA[$stato])) {
        $st = db()->prepare('SELECT * FROM ' . tbl('wc_idee') . ' WHERE stato = ? ORDER BY id DESC LIMIT 500');
        $st->execute([$stato]);
        return $st->fetchAll();
    }
    return db()->query('SELECT * FROM ' . tbl('wc_idee') . " ORDER BY stato = 'attesa' DESC, id DESC LIMIT 500")->fetchAll();
}

/** Cambia lo stato (e la risposta pubblica) di un'idea. Solo dal pannello, solo l'amministratore. */
function wc_idea_stato(int $id, string $stato, ?string $risposta = null): bool {
    wc_installa();
    if (!isset(WC_STATI_IDEA[$stato])) return false;
    if ($risposta === null) {
        $st = db()->prepare('UPDATE ' . tbl('wc_idee') . ' SET stato = ?, aggiornato = NOW() WHERE id = ?');
        $st->execute([$stato, $id]);
    } else {
        $st = db()->prepare('UPDATE ' . tbl('wc_idee') . ' SET stato = ?, risposta = ?, aggiornato = NOW() WHERE id = ?');
        $st->execute([$stato, wc_testo($risposta, 400, true), $id]);
    }
    return $st->rowCount() > 0;
}

function wc_idea_elimina(int $id): void {
    wc_installa();
    db()->prepare('DELETE FROM ' . tbl('wc_idee') . ' WHERE id = ?')->execute([$id]);
}

// ------------------------------------------------------------
// Raccolta link: i clic
// ------------------------------------------------------------

/** Conta un clic su un link di una Raccolta (configurazione firmata con i nomi dei link). Vero se contato. */
function wc_clic_conta(array $cfg, mixed $voce, string $pagina): bool {
    wc_installa();
    $chiave = wc_chiave($cfg['k'] ?? '');
    $voci = array_values(array_filter((array)($cfg['v'] ?? []), 'is_string'));
    if ($chiave === '' || !is_scalar($voce) || !ctype_digit((string)$voce) || (int)$voce >= count($voci) || (int)$voce > 40) return false;
    if (wc_limite('clic', WC_CLIC_ORA)) return false;
    db()->prepare('INSERT INTO ' . tbl('wc_clic') . ' (giorno, chiave, voce, clic) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE clic = clic + 1')->execute([date('Y-m-d'), $chiave, (int)$voce]);
    db()->prepare('INSERT INTO ' . tbl('wc_raccolte') . ' (chiave, nome, voci, pagina, aggiornato) VALUES (?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE nome = VALUES(nome), voci = VALUES(voci), pagina = VALUES(pagina), aggiornato = NOW()')
        ->execute([$chiave, mb_substr((string)($cfg['n'] ?? ''), 0, 150), json_encode($voci, JSON_UNESCAPED_UNICODE), $pagina]);
    return true;
}

/** Le raccolte con i clic per link negli ultimi $giorni giorni. */
function wc_raccolte(int $giorni = 30): array {
    wc_installa();
    $out = [];
    $dal = date('Y-m-d', time() - max(1, $giorni) * 86400);
    foreach (db()->query('SELECT * FROM ' . tbl('wc_raccolte') . ' ORDER BY aggiornato DESC')->fetchAll() as $r) {
        $voci = json_decode((string)$r['voci'], true) ?: [];
        $clic = array_fill(0, count($voci), 0);
        $st = db()->prepare('SELECT voce, SUM(clic) AS n FROM ' . tbl('wc_clic') . ' WHERE chiave = ? AND giorno >= ? GROUP BY voce');
        $st->execute([$r['chiave'], $dal]);
        foreach ($st->fetchAll() as $c) if ((int)$c['voce'] < count($voci)) $clic[(int)$c['voce']] = (int)$c['n'];
        $out[] = $r + ['elenco' => $voci, 'clic' => $clic];
    }
    return $out;
}

// ------------------------------------------------------------
// I disegni dell'editor (Menu grande, Pannello laterale): i popup costruiti con l'editor
// ------------------------------------------------------------

/** Le scelte della tendina: i popup con "Costruito con l'editor visuale". Fuori dal pannello basta l'elenco vuoto (vale 'accetta'). */
function wc_disegni_opzioni(): array {
    static $o = null;
    if ($o !== null) return $o;
    $o = ['' => 'Scegli un disegno'];
    if (!str_contains((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/') && PHP_SAPI !== 'cli') return $o;
    try {
        require_once __DIR__ . '/popup.php';
        foreach (popup_tutti() as $p) if ($p['contenuto'] === 'editor' && $p['modello_id'] > 0) $o[(string)$p['id']] = $p['nome'] . ($p['attivo'] ? ' (attenzione: il popup è acceso e esce anche da solo)' : '');
    } catch (Throwable $e) { /* senza database */ }
    return $o;
}

/**
 * [html, css] del disegno di un popup costruito con l'editor, per metterlo dentro un widget; null se non c'è o non è pubblicato.
 * Nella tela dell'editor ($bozza) si usa la bozza. Mai lo stesso disegno dentro sé stesso.
 */
function wc_disegno(mixed $popupId, string $percorso, bool $bozza = false): ?array {
    static $dentro = [];
    if (!is_scalar($popupId) || !ctype_digit((string)$popupId) || (int)$popupId <= 0) return null;
    $id = (int)$popupId;
    if (isset($dentro[$id]) || count($dentro) > 3) return null;
    try {
        require_once __DIR__ . '/popup.php';
        $p = popup_leggi($id);
        if (!$p || $p['contenuto'] !== 'editor') return null;
        $m = popup_modello($p);
        if ($m === null || (!$bozza && !popup_modello_pubblicato($m))) return null;
        require_once __DIR__ . '/editor.php';
        $salvaCtx = $GLOBALS['editor_ctx'] ?? null;
        $salvaPerc = $GLOBALS['editor_percorso'] ?? null;
        $dentro[$id] = true;
        try {
            [$html, $css] = editor_disegna(modelli_albero($m, $bozza), $percorso);
        } finally {
            unset($dentro[$id]);
            $GLOBALS['editor_ctx'] = $salvaCtx;
            if ($salvaPerc !== null) $GLOBALS['editor_percorso'] = $salvaPerc;
        }
        if (trim(strip_tags($html, '<img><iframe><video><svg><form><input><button><a>')) === '') return null;
        return [$html, $css, $p];
    } catch (Throwable $e) {
        error_log('coinvolgere, disegno ' . $id . ': ' . $e->getMessage());
        return null;
    }
}

// ------------------------------------------------------------
// Obiettivo da raggiungere: il numero vero
// ------------------------------------------------------------

const WC_OBIETTIVO_FONTI = [
    'mano' => 'Un numero scritto a mano',
    'lista' => 'Iscritti attivi a una lista della newsletter',
    'contatti' => 'Contatti attivi della newsletter (tutte le liste)',
    'evento' => 'Posti presi in un evento (addon Eventi con iscrizione)',
    'form' => 'Invii di un form',
];

/** Le liste della newsletter per la tendina. */
function wc_liste_opzioni(): array {
    static $o = null;
    if ($o !== null) return $o;
    $o = ['' => 'Nessuna'];
    if (!str_contains((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/') && PHP_SAPI !== 'cli') return $o;
    try { foreach (newsletter_liste() as $l) $o[(string)$l['id']] = (string)$l['nome']; } catch (Throwable $e) { /* senza database */ }
    return $o;
}

/** Gli eventi dell'addon per la tendina (vuota se l'addon è spento). */
function wc_eventi_opzioni(): array {
    static $o = null;
    if ($o !== null) return $o;
    $o = ['' => 'Scegli un evento'];
    if (!str_contains((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/') && PHP_SAPI !== 'cli') return $o;
    try { if (function_exists('evi_eventi')) foreach (evi_eventi() as $e) $o[(string)$e['id']] = (string)$e['titolo']; } catch (Throwable $e) { /* addon spento */ }
    return $o;
}

/** I form per la tendina. */
function wc_form_opzioni(): array {
    static $o = null;
    if ($o !== null) return $o;
    $o = ['' => 'Scegli un form'];
    if (!str_contains((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/') && PHP_SAPI !== 'cli') return $o;
    try { require_once __DIR__ . '/form.php'; foreach (form_tutti() as $f) $o[(string)$f['id']] = (string)$f['nome']; } catch (Throwable $e) { /* senza database */ }
    return $o;
}

/**
 * Il numero vero di un Obiettivo: ['n' => numero, 'errore' => '' oppure il motivo (per la tela)]. Ogni fonte legge le tabelle
 * del suo addon o della newsletter, senza copiarle.
 */
function wc_obiettivo_numero(string $fonte, array $v): array {
    try {
        switch ($fonte) {
            case 'lista':
                $l = (int)($v['lista'] ?? 0);
                if ($l <= 0) return ['n' => 0, 'errore' => 'Scegli la lista della newsletter.'];
                newsletter_schema();
                $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('newsletter_iscritti_liste') . ' il JOIN ' . tbl('newsletter_iscritti') . " i ON i.id = il.iscritto_id WHERE il.lista_id = ? AND i.stato = 'attivo'");
                $st->execute([$l]);
                return ['n' => (int)$st->fetchColumn(), 'errore' => ''];
            case 'contatti':
                newsletter_schema();
                return ['n' => (int)db()->query('SELECT COUNT(*) FROM ' . tbl('newsletter_iscritti') . " WHERE stato = 'attivo'")->fetchColumn(), 'errore' => ''];
            case 'evento':
                if (!function_exists('evi_evento')) return ['n' => 0, 'errore' => 'Serve l\'addon Eventi con iscrizione (Impostazioni > Addon).'];
                $e = evi_evento((int)($v['evento'] ?? 0));
                if (!$e) return ['n' => 0, 'errore' => 'Scegli l\'evento.'];
                return ['n' => (int)$e['occupati'], 'errore' => ''];
            case 'form':
                $f = (int)($v['form'] ?? 0);
                if ($f <= 0) return ['n' => 0, 'errore' => 'Scegli il form.'];
                require_once __DIR__ . '/form.php';
                form_schema();
                $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('moduli_invii') . ' WHERE modulo_id = ?');
                $st->execute([$f]);
                return ['n' => (int)$st->fetchColumn(), 'errore' => ''];
        }
    } catch (Throwable $e) {
        error_log('coinvolgere, obiettivo: ' . $e->getMessage());
        return ['n' => 0, 'errore' => 'Il numero non si legge adesso.'];
    }
    return ['n' => max(0, (int)round((float)($v['numero'] ?? 0))), 'errore' => ''];
}
