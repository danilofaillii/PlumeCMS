<?php
/**
 * Hubble, la console (addon hubble, 2.43.0): il motore. Per hubble.plumecms.it, un plumeCMS con questo addon acceso.
 * Il contratto con i siti: docs-sviluppo/hubble-protocollo.md (qui il lato console). Manuale tecnico, capitolo 59.
 *
 * Tabelle (prefisso del sito, hc_ = Hubble console, per non toccare le tabelle del lato sito del nucleo):
 *   hc_account    i tecnici e i clienti: account separati dagli utenti del pannello, con il secondo fattore (TOTP) obbligatorio
 *   hc_sessioni   le sessioni: hash del token del cookie, fase 'mezza' (password giusta, manca il codice) o 'piena'
 *   hc_token      link monouso per email: conferma, password, invito (hash del token, scadenza, dato)
 *   hc_codici     i codici di collegamento HUBBLE1- (hash del token, tecnico, 48 ore, monouso; il codice intero cifrato per ricopiarlo)
 *   hc_siti       i siti collegati: sito_id, segreto cifrato, ultimo rapporto, online, certificato, avvisi già mandati
 *   hc_rapporti   lo storico dei rapporti (90 giorni)
 *   hc_comandi    i comandi "aggiorna" e "rapporto": in attesa, consegnati (diretti o nella risposta al rapporto), eseguiti
 *   hc_visti      le chiamate firmate già passate (sito, tempo, impronta del corpo) negli ultimi 10 minuti: niente replay
 *   hc_accessi    i clienti invitati a vedere un sito, in sola lettura
 *   hc_online_giorni  (2.44.0) i controlli online di ogni giorno, per sito: quanti e quanti con il sito su (disponibilità del mese)
 *
 * Colonne aggiunte nella 2.44.0 (hc_colonne(), aggiunte da hc_installa() se mancano, anche su una console 2.43.0 già accesa):
 *   hc_account   marchio_nome, marchio_email, marchio_logo ("Il tuo marchio" del tecnico, per il rapporto mensile)
 *   hc_siti      mensile_auto, mensile_email, mensile_ultimo (invio automatico del rapporto del mese al cliente)
 *
 * Nomi delle funzioni hc_*: il lato sito del nucleo (includes/hubble.php) usa hubble_*. L'unica funzione con il nome hubble_ è
 * hubble_console_api() (includes/api.php), chiamata da api/hubble.php del nucleo.
 */

require_once dirname(__DIR__, 3) . '/includes/cms.php';
require_once dirname(__DIR__, 3) . '/includes/config.php';
require_once dirname(__DIR__, 3) . '/includes/db.php';
require_once dirname(__DIR__, 3) . '/includes/functions.php';
require_once dirname(__DIR__, 3) . '/includes/sicurezza.php';
require_once dirname(__DIR__, 3) . '/includes/moduli.php';

const HC_SITI_GRATIS = 3;          // siti gratuiti per tecnico
const HC_ORE_CODICE = 48;          // validità di un codice di collegamento
const HC_ORE_CONFERMA = 48;        // link di conferma dell'email
const HC_MINUTI_PASSWORD = 60;     // link per una password nuova
const HC_GIORNI_INVITO = 7;        // invito di un cliente
const HC_ORE_SESSIONE = 12;        // sessione piena
const HC_MINUTI_MEZZA = 10;        // dopo la password, per scrivere il codice
const HC_CORPO_MAX = 262144;       // 256 KB, il corpo massimo di una chiamata firmata
const HC_FINESTRA = 300;           // secondi di tolleranza sull'orologio
const HC_GIORNI_STORICO = 90;      // conservazione dei rapporti
const HC_MINUTI_ONLINE = 5;        // controllo online
const HC_MINUTI_GIU = 10;          // avviso dopo tanti minuti giù
const HC_TENTATIVI_IP = 10;
const HC_TENTATIVI_EMAIL = 10;
const HC_BLOCCO_MINUTI = 15;
const HC_TENTATIVI_CODICE = 5;     // codici a sei cifre sbagliati prima di tornare alla password
const HC_STATI = ['da_confermare' => 'Da confermare', 'attivo' => 'Attivo', 'sospeso' => 'Sospeso'];
const HC_TIPI_COMANDO = ['aggiorna' => 'Aggiorna ora', 'rapporto' => 'Chiedi il rapporto adesso'];

// ------------------------------------------------------------
// Tabelle
// ------------------------------------------------------------

function hc_tabelle(): array {
    $c = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    return [
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_account') . " (
            `id` INT NOT NULL AUTO_INCREMENT,
            `email` VARCHAR(190) NOT NULL,
            `nome` VARCHAR(120) NOT NULL DEFAULT '',
            `password_hash` VARCHAR(255) NOT NULL DEFAULT '',
            `ruolo` VARCHAR(10) NOT NULL DEFAULT 'tecnico',
            `stato` VARCHAR(20) NOT NULL DEFAULT 'da_confermare',
            `totp_segreto` VARCHAR(255) NOT NULL DEFAULT '',
            `totp_attivo` TINYINT NOT NULL DEFAULT 0,
            `totp_ultimo` INT NOT NULL DEFAULT 0,
            `recupero` TEXT NULL,
            `limite_siti` INT NOT NULL DEFAULT " . HC_SITI_GRATIS . ",
            `creato` DATETIME NOT NULL,
            `confermato` DATETIME DEFAULT NULL,
            `ultimo_accesso` DATETIME DEFAULT NULL,
            `epoca` INT NOT NULL DEFAULT 0,
            `ip` VARCHAR(45) NOT NULL DEFAULT '',
            PRIMARY KEY (`id`), UNIQUE KEY `email` (`email`), KEY `stato` (`stato`)
        ) $c",
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_sessioni') . " (
            `token` CHAR(64) NOT NULL,
            `account_id` INT NOT NULL,
            `fase` VARCHAR(10) NOT NULL DEFAULT 'mezza',
            `errori` INT NOT NULL DEFAULT 0,
            `creata` DATETIME NOT NULL,
            `ultimo` DATETIME NOT NULL,
            `scade` DATETIME NOT NULL,
            `ip` VARCHAR(45) NOT NULL DEFAULT '',
            `user_agent` VARCHAR(255) NOT NULL DEFAULT '',
            PRIMARY KEY (`token`), KEY `account` (`account_id`), KEY `scade` (`scade`)
        ) $c",
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_token') . " (
            `token` CHAR(64) NOT NULL,
            `scopo` VARCHAR(20) NOT NULL,
            `account_id` INT NOT NULL DEFAULT 0,
            `dato` VARCHAR(255) NOT NULL DEFAULT '',
            `scade` DATETIME NOT NULL,
            `creato` DATETIME NOT NULL,
            PRIMARY KEY (`token`), KEY `account` (`account_id`), KEY `scade` (`scade`)
        ) $c",
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_codici') . " (
            `token` CHAR(64) NOT NULL,
            `tecnico_id` INT NOT NULL,
            `codice` TEXT NULL,
            `creato` DATETIME NOT NULL,
            `scade` DATETIME NOT NULL,
            `usato` DATETIME DEFAULT NULL,
            `sito` INT DEFAULT NULL,
            PRIMARY KEY (`token`), KEY `tecnico` (`tecnico_id`)
        ) $c",
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_siti') . " (
            `id` INT NOT NULL AUTO_INCREMENT,
            `sito_id` CHAR(32) NOT NULL,
            `tecnico_id` INT NOT NULL,
            `nome` VARCHAR(190) NOT NULL DEFAULT '',
            `sito_url` VARCHAR(255) NOT NULL DEFAULT '',
            `versione` VARCHAR(20) NOT NULL DEFAULT '',
            `php` VARCHAR(20) NOT NULL DEFAULT '',
            `installazione_id` VARCHAR(64) NOT NULL DEFAULT '',
            `segreto` VARCHAR(255) NOT NULL DEFAULT '',
            `creato` DATETIME NOT NULL,
            `ultimo_rapporto` DATETIME DEFAULT NULL,
            `rapporto` MEDIUMTEXT NULL,
            `online` TINYINT DEFAULT NULL,
            `online_codice` INT NOT NULL DEFAULT 0,
            `online_ms` INT NOT NULL DEFAULT 0,
            `online_motivo` VARCHAR(190) NOT NULL DEFAULT '',
            `online_controllato` DATETIME DEFAULT NULL,
            `giu_dal` DATETIME DEFAULT NULL,
            `cert_scade` DATETIME DEFAULT NULL,
            `cert_valido` TINYINT DEFAULT NULL,
            `cert_motivo` VARCHAR(190) NOT NULL DEFAULT '',
            `cert_controllato` DATETIME DEFAULT NULL,
            `avvisi` TEXT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `sito_id` (`sito_id`), KEY `tecnico` (`tecnico_id`)
        ) $c",
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_rapporti') . " (
            `id` BIGINT NOT NULL AUTO_INCREMENT,
            `sito` INT NOT NULL,
            `ricevuto` DATETIME NOT NULL,
            `corpo` MEDIUMTEXT NOT NULL,
            PRIMARY KEY (`id`), KEY `sito` (`sito`, `ricevuto`), KEY `ricevuto` (`ricevuto`)
        ) $c",
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_comandi') . " (
            `id` CHAR(16) NOT NULL,
            `sito` INT NOT NULL,
            `tipo` VARCHAR(10) NOT NULL,
            `stato` VARCHAR(12) NOT NULL DEFAULT 'in_attesa',
            `chi` INT NOT NULL DEFAULT 0,
            `creato` DATETIME NOT NULL,
            `consegnato` DATETIME DEFAULT NULL,
            `via` VARCHAR(10) NOT NULL DEFAULT '',
            `esito` VARCHAR(20) NOT NULL DEFAULT '',
            `testo` VARCHAR(255) NOT NULL DEFAULT '',
            `eseguito` DATETIME DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `sito` (`sito`, `stato`)
        ) $c",
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_visti') . " (
            `sito_id` CHAR(32) NOT NULL,
            `tempo` INT NOT NULL,
            `impronta` CHAR(64) NOT NULL,
            `quando` DATETIME NOT NULL,
            PRIMARY KEY (`sito_id`, `tempo`, `impronta`), KEY `quando` (`quando`)
        ) $c",
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_accessi') . " (
            `account_id` INT NOT NULL,
            `sito` INT NOT NULL,
            `creato` DATETIME NOT NULL,
            PRIMARY KEY (`account_id`, `sito`), KEY `sito` (`sito`)
        ) $c",
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_online_giorni') . " (
            `sito` INT NOT NULL,
            `giorno` DATE NOT NULL,
            `controlli` INT NOT NULL DEFAULT 0,
            `su` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`sito`, `giorno`), KEY `giorno` (`giorno`)
        ) $c",
    ];
}

/** 2.44.0: le colonne nate dopo la 2.43.0, [tabella => [colonna => definizione]]. hc_installa() le aggiunge se mancano. */
function hc_colonne(): array {
    return [
        'hc_account' => [
            'marchio_nome' => "VARCHAR(120) NOT NULL DEFAULT ''",
            'marchio_email' => "VARCHAR(190) NOT NULL DEFAULT ''",
            'marchio_logo' => "VARCHAR(40) NOT NULL DEFAULT ''",
        ],
        'hc_siti' => [
            'mensile_auto' => 'TINYINT NOT NULL DEFAULT 0',
            'mensile_email' => "VARCHAR(190) NOT NULL DEFAULT ''",
            'mensile_ultimo' => "VARCHAR(7) NOT NULL DEFAULT ''",
        ],
    ];
}

function hc_impronta_schema(): string {
    return md5(implode('', hc_tabelle()) . json_encode(hc_colonne()));
}

function hc_installa(): string {
    $t = hc_tabelle();
    foreach ($t as $sql) db()->exec($sql);
    $aggiunte = 0;
    foreach (hc_colonne() as $tab => $colonne) {
        $ci = db()->query('SHOW COLUMNS FROM ' . tbl($tab))->fetchAll(PDO::FETCH_COLUMN);
        foreach ($colonne as $col => $def) {
            if (in_array($col, $ci, true)) continue;
            db()->exec('ALTER TABLE ' . tbl($tab) . ' ADD COLUMN `' . $col . '` ' . $def);
            $aggiunte++;
        }
    }
    save_setting('hc_schema', hc_impronta_schema());
    return 'tabelle della console Hubble a posto' . ($aggiunte ? " ($aggiunte colonne nuove)" : '');
}

/** Le tabelle ci sono? Una volta per richiesta (accendere l'addon le crea; dopo un ripristino o un aggiornamento si rifanno). */
function hc_schema(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    if ((string)get_setting('hc_schema', '') !== hc_impronta_schema()) hc_installa();
}

// ------------------------------------------------------------
// Testi, cifratura, indirizzi
// ------------------------------------------------------------

/** Un testo che arriva da fuori: senza caratteri di controllo e senza caratteri a 4 byte, lungo al massimo $max. */
function hc_testo(string $s, int $max = 190): string {
    $s = mb_convert_encoding($s, 'UTF-8', 'UTF-8');
    $s = (string)preg_replace('/[\x00-\x08\x0B-\x1F\x7F\x{2028}\x{2029}\x{10000}-\x{10FFFF}]/u', '', str_replace(["\r", "\n", "\t"], ' ', $s));
    return mb_substr(trim($s), 0, $max);
}

function hc_email_valida(string $email): bool {
    return strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false && !preg_match('/[\r\n]/', $email);
}

/** La chiave che cifra segreti e TOTP: dal segreto del sito e da CMS_SEGRETO (config), mai salvata. Come l'addon CRM. */
function hc_chiave(): string {
    $extra = defined('CMS_SEGRETO') ? (string)CMS_SEGRETO : '';
    return hash_hmac('sha256', 'plumecms|hubble-console|' . $extra, moduli_segreto(), true);
}

function hc_cifra(string $s): string {
    if ($s === '') return '';
    if (function_exists('openssl_encrypt')) {
        $iv = random_bytes(12); $tag = '';
        $ct = openssl_encrypt($s, 'aes-256-gcm', hc_chiave(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($ct !== false) return 'v1:' . base64_encode($iv . $tag . $ct);
    }
    $n = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return 'v2:' . base64_encode($n . sodium_crypto_secretbox($s, $n, hc_chiave()));
}

function hc_decifra(string $s): string {
    $d = base64_decode(substr($s, 3), true);
    if ($d === false) return '';
    if (str_starts_with($s, 'v1:') && strlen($d) > 28 && function_exists('openssl_decrypt')) {
        $r = openssl_decrypt(substr($d, 28), 'aes-256-gcm', hc_chiave(), OPENSSL_RAW_DATA, substr($d, 0, 12), substr($d, 12, 16));
        return $r === false ? '' : $r;
    }
    if (str_starts_with($s, 'v2:') && function_exists('sodium_crypto_secretbox_open') && strlen($d) > SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        $r = sodium_crypto_secretbox_open(substr($d, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($d, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), hc_chiave());
        return $r === false ? '' : $r;
    }
    return '';
}

/** L'indirizzo base della console per il codice (u): schema, host e cartella del CMS, dove sta api/hubble.php. */
function hc_url_console(): string {
    return rtrim(preg_replace('~/admin/$~', '', cms_url_pannello()), '/');
}

/** Le prove possono usare http e indirizzi della macchina: CMS_HUBBLE_LOCALE="127.0.0.1:9761,127.0.0.1:9762" nel config. */
function hc_locali(): array {
    return defined('CMS_HUBBLE_LOCALE') ? array_values(array_filter(array_map(fn($x) => strtolower(trim($x)), explode(',', (string)CMS_HUBBLE_LOCALE)))) : [];
}

/** http accettato (solo prove): CMS_HUBBLE_HTTP vero nel config. */
function hc_http_ammesso(): bool {
    return defined('CMS_HUBBLE_HTTP') && CMS_HUBBLE_HTTP;
}

/**
 * Controlla l'indirizzo di un sito prima di chiamarlo (o di registrarlo). Ritorna ['errore' => '' o il motivo, 'host', 'porta', 'ip', 'url'].
 * Solo https sulla porta 443, nomi pubblici che non portano a una rete interna (come i webhook del CMS, nl_aut_ip_interno).
 */
function hc_url_controlla(string $url, bool $risolvi = true): array {
    $no = fn($e) => ['errore' => $e, 'host' => '', 'porta' => 0, 'ip' => '', 'url' => ''];
    $url = trim($url);
    if ($url === '' || strlen($url) > 255 || preg_match('/[\s\x00-\x1F\\\\]/', $url)) return $no('l\'indirizzo del sito non è valido.');
    $p = parse_url($url);
    if (!is_array($p) || empty($p['host']) || !in_array(strtolower((string)($p['scheme'] ?? '')), ['http', 'https'], true)) return $no('l\'indirizzo del sito non è valido: serve l\'indirizzo intero, con https://.');
    if (isset($p['user']) || isset($p['pass']) || isset($p['query']) || isset($p['fragment'])) return $no('l\'indirizzo del sito non può contenere nome, password o parametri.');
    $schema = strtolower($p['scheme']);
    $host = strtolower(trim($p['host'], '[]'));
    $porta = (int)($p['port'] ?? ($schema === 'https' ? 443 : 80));
    $locale = in_array("$host:$porta", hc_locali(), true);
    if (!$locale && $schema !== 'https') return $no('serve un indirizzo https.');
    if (!$locale && $porta !== 443) return $no('si collegano solo siti sulla porta normale di https (443).');
    if (filter_var($host, FILTER_VALIDATE_IP)) $ips = [$host];
    else {
        if (!preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*$/', $host) || strlen($host) > 253) return $no('il nome del sito contiene caratteri non ammessi.');
        if (!$locale && ($host === 'localhost' || preg_match('/\.(localhost|local|internal|lan|home)$/', $host) || !preg_match('/\.[a-z][a-z0-9-]*[a-z0-9]$/', $host))) return $no('l\'indirizzo porta a una rete interna: si collegano solo siti pubblici su internet.');
        $ips = $risolvi ? (@gethostbynamel($host) ?: []) : [];
    }
    if (!$locale) {
        require_once cms_radice() . '/includes/newsletter-automazioni.php';
        foreach ($ips as $ip) if (nl_aut_ip_interno($ip)) return $no('l\'indirizzo porta a una rete interna (' . $ip . '): si collegano solo siti pubblici su internet.');
    }
    $path = rtrim((string)($p['path'] ?? ''), '/');
    return ['errore' => '', 'host' => $host, 'porta' => $porta, 'ip' => $ips[0] ?? '', 'url' => $schema . '://' . $host . (isset($p['port']) ? ':' . $porta : '') . $path];
}

/** Una chiamata http(s) verso un sito: IP fissato (niente DNS che cambia), niente rimandi, niente proxy, risposta letta fino a $max byte. */
function hc_http(string $metodo, string $url, string $corpo = '', array $intestazioni = [], int $timeout = 8, int $max = 65536): array {
    $k = hc_url_controlla(preg_replace('~^(https?://[^/]+).*$~i', '$1', $url));
    if ($k['errore'] !== '') return ['codice' => 0, 'corpo' => '', 'ms' => 0, 'errore' => $k['errore']];
    if ($k['ip'] === '') return ['codice' => 0, 'corpo' => '', 'ms' => 0, 'errore' => 'il nome ' . $k['host'] . ' non si trova'];
    if (!function_exists('curl_init')) return ['codice' => 0, 'corpo' => '', 'ms' => 0, 'errore' => 'sul server della console manca curl'];
    $letto = '';
    $ch = curl_init();
    $opz = [
        CURLOPT_URL => $url, CURLOPT_CUSTOMREQUEST => $metodo, CURLOPT_HTTPHEADER => array_merge(['User-Agent: plumeCMS-Hubble/' . cms_versione(), 'Expect:'], $intestazioni),
        CURLOPT_RESOLVE => [$k['host'] . ':' . $k['porta'] . ':' . (str_contains($k['ip'], ':') ? '[' . $k['ip'] . ']' : $k['ip'])],
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*', CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => min(5, $timeout), CURLOPT_TIMEOUT => $timeout,
        CURLOPT_WRITEFUNCTION => function ($x, $pezzo) use (&$letto, $max) { $letto .= $pezzo; return strlen($letto) > $max ? -1 : strlen($pezzo); },
    ];
    if ($metodo === 'POST') $opz[CURLOPT_POSTFIELDS] = $corpo;
    if ($metodo === 'GET') $opz[CURLOPT_HTTPGET] = true;
    curl_setopt_array($ch, $opz);
    $t0 = microtime(true);
    curl_exec($ch);
    $err = curl_errno($ch);
    $codice = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $ms = (int)round((microtime(true) - $t0) * 1000);
    curl_close($ch);
    $errore = '';
    if ($codice === 0) $errore = match (true) {
        $err === CURLE_OPERATION_TIMEDOUT => 'non ha risposto entro ' . $timeout . ' secondi',
        in_array($err, [35, 51, 53, 54, 58, 59, 60, 64, 66, 77, 80, 82, 83, 90, 91], true) => 'il certificato HTTPS non è valido',
        default => 'non risponde',
    };
    return ['codice' => $codice, 'corpo' => substr($letto, 0, $max), 'ms' => $ms, 'errore' => $errore];
}

// ------------------------------------------------------------
// Account
// ------------------------------------------------------------

function hc_account_per_email(string $email): ?array {
    hc_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('hc_account') . ' WHERE email = ?');
    $st->execute([mb_strtolower(trim($email))]);
    return $st->fetch() ?: null;
}

function hc_account(int $id): ?array {
    hc_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('hc_account') . ' WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function hc_account_crea(string $email, string $nome, string $password, string $ruolo, string $stato): int {
    hc_schema();
    db()->prepare('INSERT INTO ' . tbl('hc_account') . ' (email, nome, password_hash, ruolo, stato, creato, confermato, ip) VALUES (?, ?, ?, ?, ?, NOW(), ' . ($stato === 'attivo' ? 'NOW()' : 'NULL') . ', ?)')
        ->execute([mb_strtolower(trim($email)), hc_testo($nome, 120), $password !== '' ? sicurezza_password_hash($password) : '', $ruolo === 'cliente' ? 'cliente' : 'tecnico', $stato, substr(sicurezza_ip(), 0, 45)]);
    return (int)db()->lastInsertId();
}

function hc_account_stato(int $id, string $stato): void {
    if (!isset(HC_STATI[$stato])) throw new InvalidArgumentException('Stato non valido.');
    db()->prepare('UPDATE ' . tbl('hc_account') . ' SET stato = ?, confermato = IF(? = \'attivo\' AND confermato IS NULL, NOW(), confermato) WHERE id = ?')->execute([$stato, $stato, $id]);
    if ($stato !== 'attivo') hc_sessioni_chiudi($id);
}

function hc_password_imposta(int $id, string $pw): void {
    db()->prepare('UPDATE ' . tbl('hc_account') . ' SET password_hash = ?, epoca = epoca + 1 WHERE id = ?')->execute([sicurezza_password_hash($pw), $id]);
}

function hc_password_errore(string $pw, string $pw2, string $email): string {
    if ($pw !== $pw2) return 'Le due password non sono uguali.';
    require_once cms_radice() . '/includes/sicurezza-password.php';
    return sicurezza_password_errore($pw, '', $email);
}

/** Cancella un account: i suoi siti (scollegati: alla prossima chiamata ricevono 410), gli accessi, le sessioni, i link. */
function hc_account_elimina(int $id): void {
    hc_schema();
    foreach (db()->query('SELECT id FROM ' . tbl('hc_siti') . ' WHERE tecnico_id = ' . (int)$id)->fetchAll(PDO::FETCH_COLUMN) as $s) hc_sito_togli((int)$s);
    foreach (['hc_sessioni', 'hc_token', 'hc_accessi'] as $t) db()->prepare('DELETE FROM ' . tbl($t) . ' WHERE account_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM ' . tbl('hc_codici') . ' WHERE tecnico_id = ?')->execute([$id]);
    // 2.44.0: il logo del marchio (includes/mensile.php) se ne va con l'account.
    require_once __DIR__ . '/mensile.php';
    hc_logo_togli($id);
    db()->prepare('DELETE FROM ' . tbl('hc_account') . ' WHERE id = ?')->execute([$id]);
}

// ------------------------------------------------------------
// Secondo fattore (TOTP del nucleo) e codici di recupero
// ------------------------------------------------------------

/** Il segreto TOTP dell'account, in chiaro ('' se non c'è o non si decifra). */
function hc_totp_segreto(array $a): string {
    return (string)$a['totp_segreto'] !== '' ? hc_decifra((string)$a['totp_segreto']) : '';
}

/** Il segreto per attivare il 2FA: quello già preparato (non ancora attivo) o uno nuovo. */
function hc_totp_prepara(array $a): string {
    $s = hc_totp_segreto($a);
    if ($s === '' || !empty($a['totp_attivo'])) {
        $s = sicurezza_totp_segreto();
        db()->prepare('UPDATE ' . tbl('hc_account') . ' SET totp_segreto = ?, totp_attivo = 0 WHERE id = ?')->execute([hc_cifra($s), (int)$a['id']]);
    }
    return $s;
}

function hc_totp_uri(string $segreto, string $email): string {
    $email = preg_replace('/[^A-Za-z0-9._@+-]/', '', $email);
    return 'otpauth://totp/' . rawurlencode('Hubble') . ':' . rawurlencode($email) . '?secret=' . $segreto . '&issuer=Hubble&algorithm=SHA1&digits=6&period=30';
}

/** Controlla un codice a sei cifre o un codice di recupero. Ritorna true e segna l'uso (niente replay). */
function hc_totp_controlla(array $a, string $codice): bool {
    $codice = trim($codice);
    if (preg_match('/^\d{3}\s?\d{3}$/', $codice)) {
        $passo = sicurezza_totp_verifica(hc_totp_segreto($a), $codice, (int)$a['totp_ultimo']);
        if ($passo <= 0) return false;
        // Il passo si segna solo se è ancora più nuovo (due richieste insieme con lo stesso codice: passa una sola).
        $st = db()->prepare('UPDATE ' . tbl('hc_account') . ' SET totp_ultimo = ? WHERE id = ? AND totp_ultimo < ?');
        $st->execute([$passo, (int)$a['id'], $passo]);
        return $st->rowCount() === 1;
    }
    $c = strtolower(preg_replace('/[^a-z0-9-]/', '', strtolower($codice)));
    if (!preg_match('/^[a-z2-7]{5}-[a-z2-7]{5}$/', $c)) return false;
    $hash = json_decode((string)($a['recupero'] ?? ''), true) ?: [];
    $h = hash('sha256', $c);
    $resto = []; $trovato = false;
    foreach ($hash as $x) { if (!$trovato && is_string($x) && hash_equals($x, $h)) { $trovato = true; continue; } $resto[] = $x; }
    if (!$trovato) return false;
    $st = db()->prepare('UPDATE ' . tbl('hc_account') . ' SET recupero = ? WHERE id = ? AND recupero = ?');
    $st->execute([json_encode($resto), (int)$a['id'], (string)$a['recupero']]);
    return $st->rowCount() === 1;
}

/** Attiva il 2FA dopo il primo codice giusto. Ritorna gli otto codici di recupero in chiaro (si mostrano una volta sola). */
function hc_totp_attiva(array $a): array {
    [$chiaro, $hash] = sicurezza_recupero_genera();
    db()->prepare('UPDATE ' . tbl('hc_account') . ' SET totp_attivo = 1, recupero = ? WHERE id = ?')->execute([json_encode($hash), (int)$a['id']]);
    return $chiaro;
}

// ------------------------------------------------------------
// Azzerare il secondo fattore (2.44.0): chi ha perso telefono e codici di recupero
// ------------------------------------------------------------

const HC_ORE_AZZERA = 24;          // link per azzerare il secondo fattore

/**
 * L'amministratore del pannello chiede di azzerare il secondo fattore di un account: niente si azzera subito, parte all'email
 * dell'account un link monouso (hc_token, scopo 'azzera2fa', hash del token, 24 ore). Un link nuovo annulla quello di prima.
 * Lancia RuntimeException con il motivo in parole semplici.
 */
function hc_azzera_2fa_richiedi(int $id, string $chi = ''): void {
    $a = hc_account($id);
    if (!$a) throw new RuntimeException('Account non trovato.');
    if ($a['stato'] !== 'attivo') throw new RuntimeException('L\'account non è attivo: il secondo fattore si azzera solo per un account attivo.');
    if (empty($a['totp_attivo']) && (string)$a['totp_segreto'] === '') throw new RuntimeException('Questo account non ha ancora attivato il secondo fattore: al prossimo accesso lo attiva da solo.');
    if (!sicurezza_limite('hubble-azzera:' . $id, 5, 86400)) throw new RuntimeException('Per questo account sono già partite cinque richieste oggi. Riprova domani.');
    $t = hc_token_crea('azzera2fa', $id, HC_ORE_AZZERA * 60);
    $ok = hc_manda((string)$a['email'], 'Azzerare il secondo fattore del tuo account Hubble', 'Vuoi azzerare il secondo fattore?',
        '<p>Ciao ' . h((string)$a['nome']) . ', chi gestisce la console Hubble ha chiesto di azzerare il secondo fattore del tuo account, di solito perché hai perso il telefono e i codici di recupero.</p>'
        . '<p>Se sei d\'accordo premi il pulsante: alla pagina che si apre confermi. Dopo, al primo accesso con email e password attivi di nuovo il secondo fattore con il telefono, come la prima volta. Il link vale ' . HC_ORE_AZZERA . ' ore e si usa una volta sola.</p>'
        . '<p>Se non l\'hai chiesto tu, ignora questa email: non cambia niente.</p>', 'Confermo: azzera il mio secondo fattore', hc_url('/hubble/azzera-2fa/?t=' . $t));
    sicurezza_log('impostazioni', $chi !== '' ? $chi : 'hubble', 0, 'hubble: chiesto di azzerare il secondo fattore dell\'account ' . $id . ($ok ? '' : ' (email non partita)'));
    if (!$ok) throw new RuntimeException('Il link è pronto ma l\'email non è partita: controlla la Configurazione email del sito e riprova.');
}

/** Il clic sul link: secondo fattore e codici di recupero cancellati, tutte le sessioni chiuse, email di conferma. */
function hc_azzera_2fa_esegui(int $id): void {
    db()->prepare('UPDATE ' . tbl('hc_account') . ' SET totp_segreto = \'\', totp_attivo = 0, totp_ultimo = 0, recupero = NULL WHERE id = ?')->execute([$id]);
    hc_sessioni_chiudi($id);
    $a = hc_account($id);
    sicurezza_log('impostazioni', 'hubble', 0, 'hubble: azzerato il secondo fattore dell\'account ' . $id . ' (confermato dal link dell\'email)');
    if ($a) hc_manda((string)$a['email'], 'Il secondo fattore del tuo account Hubble è stato azzerato', 'Secondo fattore azzerato',
        '<p>Il secondo fattore del tuo account Hubble e i codici di recupero sono stati cancellati, e sei uscito da tutti i dispositivi.</p>'
        . '<p>Al prossimo accesso con email e password la console ti chiede di attivarlo di nuovo con un\'app di autenticazione sul telefono, come la prima volta.</p>'
        . '<p>Se non sei stato tu a confermare, scrivi subito a chi gestisce la console e cambia la password.</p>', 'Accedi alla console', hc_url('/hubble/accedi/'));
}

// ------------------------------------------------------------
// Link monouso per email
// ------------------------------------------------------------

function hc_token_crea(string $scopo, int $account, int $minuti, string $dato = ''): string {
    hc_schema();
    $t = bin2hex(random_bytes(32));
    db()->exec('DELETE FROM ' . tbl('hc_token') . ' WHERE scade < NOW()');
    if ($scopo !== 'invito') db()->prepare('DELETE FROM ' . tbl('hc_token') . ' WHERE scopo = ? AND account_id = ?')->execute([$scopo, $account]);
    db()->prepare('INSERT INTO ' . tbl('hc_token') . ' (token, scopo, account_id, dato, scade, creato) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), NOW())')
        ->execute([hash('sha256', $t), $scopo, $account, $dato, $minuti]);
    return $t;
}

function hc_token_leggi(string $scopo, string $token, bool $consuma = false): ?array {
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
    hc_schema();
    $h = hash('sha256', $token);
    $st = db()->prepare('SELECT account_id, dato FROM ' . tbl('hc_token') . ' WHERE token = ? AND scopo = ? AND scade > NOW()');
    $st->execute([$h, $scopo]);
    $r = $st->fetch();
    if (!$r) return null;
    if ($consuma) {
        $d = db()->prepare('DELETE FROM ' . tbl('hc_token') . ' WHERE token = ?');
        $d->execute([$h]);
        if ($d->rowCount() !== 1) return null; // usato nello stesso istante da un'altra richiesta
    }
    return ['account_id' => (int)$r['account_id'], 'dato' => (string)$r['dato']];
}

// ------------------------------------------------------------
// Cookie, sessioni, CSRF (come l'Area riservata, con cookie suoi)
// ------------------------------------------------------------

function hc_impronta(): string {
    return substr(hash('sha256', 'hubble|' . DB_PREFIX . '|' . cms_sito_base()), 0, 8);
}

function hc_cookie_nome(string $quale = 'sessione'): string {
    return ($quale === 'csrf' ? 'hc_csrf_' : 'hc_') . hc_impronta();
}

function hc_cookie(string $nome, string $valore, int $scade): void {
    if (headers_sent() || PHP_SAPI === 'cli') return;
    setcookie($nome, $valore, ['expires' => $scade, 'path' => cms_sito_base() . '/hubble/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => sicurezza_https()]);
}

function hc_csrf(): string {
    $n = hc_cookie_nome('csrf');
    $v = (string)($_COOKIE[$n] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $v)) {
        $v = bin2hex(random_bytes(16));
        hc_cookie($n, $v, 0);
        $_COOKIE[$n] = $v;
    }
    return substr(hash_hmac('sha256', 'hubble-csrf|' . $v, moduli_segreto()), 0, 40);
}

function hc_csrf_campo(): string {
    return '<input type="hidden" name="_ht" value="' . hc_csrf() . '">';
}

function hc_csrf_ok(): bool {
    $v = (string)($_COOKIE[hc_cookie_nome('csrf')] ?? '');
    $t = $_POST['_ht'] ?? '';
    if (!preg_match('/^[a-f0-9]{32}$/', $v) || !is_string($t) || strlen($t) !== 40) return false;
    return hash_equals(substr(hash_hmac('sha256', 'hubble-csrf|' . $v, moduli_segreto()), 0, 40), $t) && sicurezza_origine_ok();
}

/** La sessione di questo browser: ['account' => riga, 'fase', 'token', 'errori'] oppure null. Solo account attivi. */
function hc_sessione(): ?array {
    static $s = false;
    if ($s !== false) return $s;
    $s = null;
    $t = (string)($_COOKIE[hc_cookie_nome()] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/', $t)) return null;
    try {
        hc_schema();
        $st = db()->prepare('SELECT s.fase, s.errori, s.ultimo AS s_ultimo, s.token AS s_token, a.* FROM ' . tbl('hc_sessioni') . ' s JOIN ' . tbl('hc_account') . ' a ON a.id = s.account_id
            WHERE s.token = ? AND s.scade > NOW() AND a.stato = \'attivo\'');
        $st->execute([hash('sha256', $t)]);
        $r = $st->fetch();
    } catch (Throwable $e) { error_log('hubble: sessione: ' . $e->getMessage()); return null; }
    if (!$r) return null;
    if (strtotime((string)$r['s_ultimo']) < time() - 60) db()->prepare('UPDATE ' . tbl('hc_sessioni') . ' SET ultimo = NOW() WHERE token = ?')->execute([$r['s_token']]);
    $fase = (string)$r['fase']; $tok = (string)$r['s_token']; $err = (int)$r['errori'];
    unset($r['fase'], $r['errori'], $r['s_ultimo'], $r['s_token'], $r['password_hash']);
    return $s = ['account' => $r, 'fase' => $fase, 'token' => $tok, 'errori' => $err];
}

/** L'account entrato del tutto (password e codice), oppure null. */
function hc_corrente(): ?array {
    $s = hc_sessione();
    return $s && $s['fase'] === 'piena' && !empty($s['account']['totp_attivo']) ? $s['account'] : null;
}

/** Dopo la password giusta: una sessione a metà, che vale solo per scrivere il codice (o attivare il 2FA). */
function hc_entra_mezza(array $a): void {
    $t = bin2hex(random_bytes(32));
    db()->prepare('INSERT INTO ' . tbl('hc_sessioni') . ' (token, account_id, fase, creata, ultimo, scade, ip, user_agent) VALUES (?, ?, \'mezza\', NOW(), NOW(), DATE_ADD(NOW(), INTERVAL ? MINUTE), ?, ?)')
        ->execute([hash('sha256', $t), (int)$a['id'], HC_MINUTI_MEZZA, substr(sicurezza_ip(), 0, 45), sicurezza_user_agent()]);
    hc_cookie(hc_cookie_nome(), $t, 0);
    $_COOKIE[hc_cookie_nome()] = $t;
    hc_cookie(hc_cookie_nome('csrf'), '', time() - 3600);
    unset($_COOKIE[hc_cookie_nome('csrf')]);
}

/** Codice giusto: la sessione a metà diventa piena con un token nuovo (quello di prima muore). */
function hc_entra_piena(array $sess): void {
    $t = bin2hex(random_bytes(32));
    db()->prepare('DELETE FROM ' . tbl('hc_sessioni') . ' WHERE token = ?')->execute([$sess['token']]);
    db()->prepare('INSERT INTO ' . tbl('hc_sessioni') . ' (token, account_id, fase, creata, ultimo, scade, ip, user_agent) VALUES (?, ?, \'piena\', NOW(), NOW(), DATE_ADD(NOW(), INTERVAL ? HOUR), ?, ?)')
        ->execute([hash('sha256', $t), (int)$sess['account']['id'], HC_ORE_SESSIONE, substr(sicurezza_ip(), 0, 45), sicurezza_user_agent()]);
    db()->prepare('UPDATE ' . tbl('hc_account') . ' SET ultimo_accesso = NOW() WHERE id = ?')->execute([(int)$sess['account']['id']]);
    hc_cookie(hc_cookie_nome(), $t, 0);
    $_COOKIE[hc_cookie_nome()] = $t;
    hc_cookie(hc_cookie_nome('csrf'), '', time() - 3600);
    unset($_COOKIE[hc_cookie_nome('csrf')]);
}

function hc_esci(): void {
    $t = (string)($_COOKIE[hc_cookie_nome()] ?? '');
    if (preg_match('/^[a-f0-9]{64}$/', $t)) {
        try { db()->prepare('DELETE FROM ' . tbl('hc_sessioni') . ' WHERE token = ?')->execute([hash('sha256', $t)]); } catch (Throwable $e) {}
    }
    hc_cookie(hc_cookie_nome(), '', time() - 3600);
    unset($_COOKIE[hc_cookie_nome()]);
}

function hc_sessioni_chiudi(int $id, bool $tieniQuesta = false): void {
    hc_schema();
    $t = (string)($_COOKIE[hc_cookie_nome()] ?? '');
    if ($tieniQuesta && preg_match('/^[a-f0-9]{64}$/', $t)) db()->prepare('DELETE FROM ' . tbl('hc_sessioni') . ' WHERE account_id = ? AND token <> ?')->execute([$id, hash('sha256', $t)]);
    else db()->prepare('DELETE FROM ' . tbl('hc_sessioni') . ' WHERE account_id = ?')->execute([$id]);
}

// ------------------------------------------------------------
// Limite ai tentativi (tabella sicurezza_tentativi del nucleo, chiavi "hubble-...")
// ------------------------------------------------------------

function hc_chiavi_tentativi(string $email): array {
    return ['hubble-ip:' . sicurezza_ip() => HC_TENTATIVI_IP, 'hubble-email:' . hash('sha256', mb_strtolower(trim($email))) => HC_TENTATIVI_EMAIL];
}

function hc_bloccato(string $email): int {
    sicurezza_schema();
    $st = db()->prepare('SELECT TIMESTAMPDIFF(SECOND, NOW(), bloccato_fino) FROM ' . tbl('sicurezza_tentativi') . ' WHERE chiave = ? AND bloccato_fino > NOW()');
    $max = 0;
    foreach (array_keys(hc_chiavi_tentativi($email)) as $k) { $st->execute([$k]); $max = max($max, (int)$st->fetchColumn()); }
    return $max;
}

function hc_tentativo_fallito(string $email): void {
    sicurezza_schema();
    foreach (hc_chiavi_tentativi($email) as $k => $soglia) {
        db()->prepare('INSERT INTO ' . tbl('sicurezza_tentativi') . ' (chiave, falliti, ultimo) VALUES (?, 1, NOW())
            ON DUPLICATE KEY UPDATE falliti = IF(ultimo < DATE_SUB(NOW(), INTERVAL ? MINUTE) AND (bloccato_fino IS NULL OR bloccato_fino < NOW()), 1, falliti + 1), ultimo = NOW()')
            ->execute([$k, HC_BLOCCO_MINUTI]);
        $st = db()->prepare('SELECT falliti FROM ' . tbl('sicurezza_tentativi') . ' WHERE chiave = ?'); $st->execute([$k]);
        $n = (int)$st->fetchColumn();
        if ($n >= $soglia) {
            $minuti = min(1440, HC_BLOCCO_MINUTI * (2 ** min(7, $n - $soglia)));
            db()->prepare('UPDATE ' . tbl('sicurezza_tentativi') . ' SET bloccato_fino = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE chiave = ?')->execute([$minuti, $k]);
            if ($n === $soglia) sicurezza_log('blocco', 'hubble', 0, "$k bloccato per $minuti minuti dopo $n accessi sbagliati alla console Hubble");
        }
    }
}

function hc_tentativo_riuscito(string $email): void {
    $st = db()->prepare('DELETE FROM ' . tbl('sicurezza_tentativi') . ' WHERE chiave = ?');
    foreach (array_keys(hc_chiavi_tentativi($email)) as $k) $st->execute([$k]);
}

/** Email e password: ['account' => riga] oppure ['errore' => testo]. Stesso messaggio e stesso tempo per email assente e password sbagliata. */
function hc_verifica_accesso(string $email, string $pw): array {
    $email = mb_strtolower(trim($email));
    if (($att = hc_bloccato($email)) > 0) return ['errore' => 'Troppi tentativi sbagliati. Riprova fra ' . max(1, (int)ceil($att / 60)) . ' minuti, oppure usa "Password dimenticata".'];
    $a = hc_email_valida($email) ? hc_account_per_email($email) : null;
    $ok = password_verify($pw, $a && $a['password_hash'] !== '' ? (string)$a['password_hash'] : sicurezza_hash_finto());
    if (!$a || !$ok || $a['password_hash'] === '') {
        hc_tentativo_fallito($email);
        return ['errore' => 'Email o password non corrette.'];
    }
    hc_tentativo_riuscito($email);
    return match ($a['stato']) {
        'attivo' => ['account' => $a],
        'da_confermare' => ['errore' => 'Prima conferma la tua email: apri il messaggio che ti abbiamo mandato e premi il pulsante. Se non lo trovi, registrati di nuovo con la stessa email: te lo rimandiamo.'],
        default => ['errore' => 'Questo account è sospeso. Per informazioni scrivi a chi gestisce la console.'],
    };
}

// ------------------------------------------------------------
// Email
// ------------------------------------------------------------

function hc_manda(string $a, string $oggetto, string $titolo, string $corpoHtml, string $pulsante = '', string $link = ''): bool {
    try {
        return posta_invia($a, $oggetto, moduli_email_html($titolo, $corpoHtml, $pulsante, $link, ['intestazione' => 'HUBBLE']), moduli_intestazioni(), 'hubble');
    } catch (Throwable $e) {
        error_log('hubble: email non partita: ' . $e->getMessage());
        return false;
    }
}

/** L'indirizzo intero di una pagina della console (per le email). */
function hc_url(string $percorso): string {
    return rtrim(cms_url_sito(), '/') . $percorso;
}

// ------------------------------------------------------------
// Codici di collegamento (protocollo, punto 1)
// ------------------------------------------------------------

/** I siti collegati di un tecnico (non quelli che vede da cliente). */
function hc_conta_siti(int $tecnico): int {
    hc_schema();
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('hc_siti') . ' WHERE tecnico_id = ?');
    $st->execute([$tecnico]);
    return (int)$st->fetchColumn();
}

function hc_limite(array $a): int {
    return max(0, (int)($a['limite_siti'] ?? HC_SITI_GRATIS));
}

function hc_messaggio_limite(array $a): string {
    $n = hc_limite($a);
    return 'Hai raggiunto i ' . $n . ' siti gratuiti. Per collegarne un altro scollega prima uno dei tuoi siti.';
}

/** Un codice nuovo per il tecnico. Ritorna il codice HUBBLE1-... (lancia RuntimeException con il motivo in parole semplici). */
function hc_codice_crea(array $a): string {
    hc_schema();
    if (($a['ruolo'] ?? '') !== 'tecnico') throw new RuntimeException('Solo un account da tecnico collega i siti.');
    if (hc_conta_siti((int)$a['id']) >= hc_limite($a)) throw new RuntimeException(hc_messaggio_limite($a));
    $aperti = db()->prepare('SELECT COUNT(*) FROM ' . tbl('hc_codici') . ' WHERE tecnico_id = ? AND usato IS NULL AND scade > NOW()');
    $aperti->execute([(int)$a['id']]);
    if ((int)$aperti->fetchColumn() >= 10) throw new RuntimeException('Hai già dieci codici da usare: annulla quelli che non servono più.');
    $t = bin2hex(random_bytes(16));
    $codice = 'HUBBLE1-' . rtrim(strtr(base64_encode(json_encode(['u' => hc_url_console(), 't' => $t], JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
    db()->exec('DELETE FROM ' . tbl('hc_codici') . ' WHERE usato IS NULL AND scade < DATE_SUB(NOW(), INTERVAL 7 DAY)');
    db()->prepare('INSERT INTO ' . tbl('hc_codici') . ' (token, tecnico_id, codice, creato, scade) VALUES (?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? HOUR))')
        ->execute([hash('sha256', $t), (int)$a['id'], hc_cifra($codice), HC_ORE_CODICE]);
    return $codice;
}

/** I codici non ancora usati e non scaduti di un tecnico, con il codice da ricopiare. */
function hc_codici_aperti(int $tecnico): array {
    hc_schema();
    $st = db()->prepare('SELECT token, codice, creato, scade FROM ' . tbl('hc_codici') . ' WHERE tecnico_id = ? AND usato IS NULL AND scade > NOW() ORDER BY creato DESC');
    $st->execute([$tecnico]);
    $out = [];
    foreach ($st->fetchAll() as $r) $out[] = ['id' => substr((string)$r['token'], 0, 16), 'codice' => hc_decifra((string)$r['codice']), 'creato' => $r['creato'], 'scade' => $r['scade']];
    return $out;
}

function hc_codice_annulla(int $tecnico, string $id): bool {
    if (!preg_match('/^[a-f0-9]{16}$/', $id)) return false;
    $st = db()->prepare('DELETE FROM ' . tbl('hc_codici') . ' WHERE tecnico_id = ? AND usato IS NULL AND LEFT(token, 16) = ?');
    $st->execute([$tecnico, $id]);
    return $st->rowCount() > 0;
}

// ------------------------------------------------------------
// Siti
// ------------------------------------------------------------

function hc_sito(int $id): ?array {
    hc_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('hc_siti') . ' WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function hc_sito_per_id(string $sitoId): ?array {
    if (!preg_match('/^[a-f0-9]{32}$/', $sitoId)) return null;
    hc_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('hc_siti') . ' WHERE sito_id = ?');
    $st->execute([$sitoId]);
    return $st->fetch() ?: null;
}

/** I siti che un account vede: i suoi (proprietario) e quelli a cui è stato invitato (lettura). */
function hc_siti_di(array $a): array {
    hc_schema();
    $st = db()->prepare('SELECT s.*, \'proprietario\' AS ruolo_qui FROM ' . tbl('hc_siti') . ' s WHERE s.tecnico_id = ?
        UNION SELECT s.*, \'lettura\' AS ruolo_qui FROM ' . tbl('hc_siti') . ' s JOIN ' . tbl('hc_accessi') . ' x ON x.sito = s.id WHERE x.account_id = ? AND s.tecnico_id <> ?
        ORDER BY nome, id');
    $st->execute([(int)$a['id'], (int)$a['id'], (int)$a['id']]);
    return $st->fetchAll();
}

/** Il sito per questo account: la riga con ruolo_qui ('proprietario' o 'lettura'), oppure null se non è suo né condiviso con lui. */
function hc_sito_per_account(array $a, string $sitoId): ?array {
    $s = hc_sito_per_id($sitoId);
    if (!$s) return null;
    if ((int)$s['tecnico_id'] === (int)$a['id']) return $s + ['ruolo_qui' => 'proprietario'];
    $st = db()->prepare('SELECT 1 FROM ' . tbl('hc_accessi') . ' WHERE account_id = ? AND sito = ?');
    $st->execute([(int)$a['id'], (int)$s['id']]);
    return $st->fetchColumn() ? $s + ['ruolo_qui' => 'lettura'] : null;
}

/** Toglie un sito dalla console con tutti i suoi dati. Alla prossima chiamata il sito riceve 410 e cancella il collegamento. */
function hc_sito_togli(int $id): void {
    hc_schema();
    foreach (['hc_rapporti' => 'sito', 'hc_comandi' => 'sito', 'hc_accessi' => 'sito', 'hc_online_giorni' => 'sito'] as $t => $c) db()->prepare('DELETE FROM ' . tbl($t) . ' WHERE ' . $c . ' = ?')->execute([$id]);
    db()->prepare('DELETE FROM ' . tbl('hc_token') . ' WHERE scopo = \'invito\' AND dato LIKE ?')->execute(['{"sito":' . $id . ',%']);
    db()->prepare('DELETE FROM ' . tbl('hc_siti') . ' WHERE id = ?')->execute([$id]);
}

function hc_avvisi(array $s): array {
    $a = json_decode((string)($s['avvisi'] ?? ''), true);
    return is_array($a) ? $a : [];
}

function hc_avvisi_salva(int $id, array $a): void {
    db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET avvisi = ? WHERE id = ?')->execute([json_encode($a, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $id]);
}

/** Il rapporto salvato (già pulito), oppure null. */
function hc_rapporto(array $s): ?array {
    $r = json_decode((string)($s['rapporto'] ?? ''), true);
    return is_array($r) ? $r : null;
}

// ------------------------------------------------------------
// Firma delle chiamate (protocollo, punto 3)
// ------------------------------------------------------------

function hc_firma(string $segreto, string $tempo, string $corpo): string {
    return 'sha256=' . hash_hmac('sha256', $tempo . '.' . $corpo, $segreto);
}

/** Segna la coppia (sito, tempo, impronta del corpo): false se era già passata nei 10 minuti (replay). */
function hc_replay_segna(string $sitoId, int $tempo, string $corpo): bool {
    hc_schema();
    db()->exec('DELETE FROM ' . tbl('hc_visti') . ' WHERE quando < DATE_SUB(NOW(), INTERVAL 10 MINUTE)');
    $st = db()->prepare('INSERT IGNORE INTO ' . tbl('hc_visti') . ' (sito_id, tempo, impronta, quando) VALUES (?, ?, ?, NOW())');
    $st->execute([$sitoId, $tempo, hash('sha256', $corpo)]);
    return $st->rowCount() === 1;
}

// ------------------------------------------------------------
// Comandi (protocollo, punti 4 e 5)
// ------------------------------------------------------------

/**
 * Un comando nuovo per un sito, chiesto dal proprietario: prova subito la chiamata diretta firmata; se il sito non risponde con 2xx
 * il comando resta in attesa e parte nella risposta al prossimo rapporto. Ritorna ['id', 'diretto' => bool, 'motivo'].
 */
function hc_comando(array $s, string $tipo, int $chi): array {
    if (!isset(HC_TIPI_COMANDO[$tipo])) throw new RuntimeException('Comando non ammesso.');
    hc_schema();
    // Lo stesso comando già in attesa (o consegnato da meno di un'ora e non ancora eseguito): non se ne fa un altro.
    $st = db()->prepare('SELECT id, stato FROM ' . tbl('hc_comandi') . ' WHERE sito = ? AND tipo = ? AND (stato = \'in_attesa\' OR (stato = \'consegnato\' AND consegnato > DATE_SUB(NOW(), INTERVAL 1 HOUR))) LIMIT 1');
    $st->execute([(int)$s['id'], $tipo]);
    if ($c = $st->fetch()) throw new RuntimeException($c['stato'] === 'in_attesa' ? 'Questo comando è già in attesa: il sito lo riceve con il prossimo rapporto.' : 'Il sito ha già ricevuto questo comando da poco: aspetta il suo rapporto.');
    if (!sicurezza_limite('hubble-comando:' . (int)$s['id'], 12, 3600)) throw new RuntimeException('Troppi comandi per questo sito nell\'ultima ora. Riprova più tardi.');
    $id = bin2hex(random_bytes(8));
    db()->prepare('INSERT INTO ' . tbl('hc_comandi') . ' (id, sito, tipo, stato, chi, creato) VALUES (?, ?, ?, \'in_attesa\', ?, NOW())')->execute([$id, (int)$s['id'], $tipo, $chi]);
    $r = hc_comando_diretto($s, $id, $tipo);
    if ($r['codice'] >= 200 && $r['codice'] < 300) {
        db()->prepare('UPDATE ' . tbl('hc_comandi') . ' SET stato = \'consegnato\', consegnato = NOW(), via = \'diretto\' WHERE id = ? AND stato = \'in_attesa\'')->execute([$id]);
        return ['id' => $id, 'diretto' => true, 'motivo' => ''];
    }
    if ($r['codice'] === 410) {
        // Il sito dice che non è più collegato a questa console: lo togliamo anche qui.
        hc_sito_togli((int)$s['id']);
        return ['id' => $id, 'diretto' => false, 'motivo' => 'scollegato'];
    }
    return ['id' => $id, 'diretto' => false, 'motivo' => $r['errore'] !== '' ? $r['errore'] : 'risposta ' . $r['codice']];
}

/** La chiamata diretta firmata console -> sito (punto 5). */
function hc_comando_diretto(array $s, string $id, string $tipo): array {
    $segreto = hc_decifra((string)$s['segreto']);
    if ($segreto === '') return ['codice' => 0, 'corpo' => '', 'ms' => 0, 'errore' => 'il segreto del sito non si legge (console spostata?)'];
    $corpo = json_encode(['id' => $id, 'tipo' => $tipo], JSON_UNESCAPED_SLASHES);
    $tempo = (string)time();
    return hc_http('POST', rtrim((string)$s['sito_url'], '/') . '/api/hubble.php?azione=comando', $corpo, [
        'Content-Type: application/json; charset=utf-8', 'X-Hubble-Sito: ' . $s['sito_id'], 'X-Hubble-Tempo: ' . $tempo, 'X-Hubble-Firma: ' . hc_firma($segreto, $tempo, $corpo),
    ], 6, 4096);
}

/** I comandi in attesa per un sito, segnati consegnati "nel rapporto". */
function hc_comandi_da_consegnare(int $sito): array {
    $st = db()->prepare('SELECT id, tipo FROM ' . tbl('hc_comandi') . ' WHERE sito = ? AND stato = \'in_attesa\' ORDER BY creato LIMIT 10');
    $st->execute([$sito]);
    $out = [];
    $up = db()->prepare('UPDATE ' . tbl('hc_comandi') . ' SET stato = \'consegnato\', consegnato = NOW(), via = \'rapporto\' WHERE id = ? AND stato = \'in_attesa\'');
    foreach ($st->fetchAll() as $c) {
        $up->execute([$c['id']]);
        if ($up->rowCount() === 1) $out[] = ['id' => (string)$c['id'], 'tipo' => (string)$c['tipo']];
    }
    return $out;
}

function hc_comandi_recenti(int $sito, int $quanti = 10): array {
    $st = db()->prepare('SELECT * FROM ' . tbl('hc_comandi') . ' WHERE sito = ? ORDER BY creato DESC LIMIT ' . max(1, min(50, $quanti)));
    $st->execute([$sito]);
    return $st->fetchAll();
}

// ------------------------------------------------------------
// Clienti invitati (sola lettura)
// ------------------------------------------------------------

function hc_accessi_di_sito(int $sito): array {
    $st = db()->prepare('SELECT a.id, a.email, a.nome, x.creato FROM ' . tbl('hc_accessi') . ' x JOIN ' . tbl('hc_account') . ' a ON a.id = x.account_id WHERE x.sito = ? ORDER BY x.creato');
    $st->execute([$sito]);
    return $st->fetchAll();
}

function hc_inviti_di_sito(int $sito): array {
    $st = db()->prepare('SELECT LEFT(token, 16) AS id, dato, scade FROM ' . tbl('hc_token') . ' WHERE scopo = \'invito\' AND dato LIKE ? AND scade > NOW() ORDER BY creato');
    $st->execute(['{"sito":' . $sito . ',%']);
    $out = [];
    foreach ($st->fetchAll() as $r) { $d = json_decode((string)$r['dato'], true); if (is_array($d)) $out[] = ['id' => $r['id'], 'email' => (string)($d['email'] ?? ''), 'scade' => $r['scade']]; }
    return $out;
}

function hc_accesso_dai(int $account, int $sito): void {
    db()->prepare('INSERT IGNORE INTO ' . tbl('hc_accessi') . ' (account_id, sito, creato) VALUES (?, ?, NOW())')->execute([$account, $sito]);
}

/** Manda l'invito a un cliente per un sito (solo il proprietario lo chiama). */
function hc_invita(array $tecnico, array $s, string $email): void {
    $email = mb_strtolower(trim($email));
    if (!hc_email_valida($email)) throw new RuntimeException('Controlla l\'indirizzo email del cliente.');
    if ($email === mb_strtolower((string)$tecnico['email'])) throw new RuntimeException('È il tuo indirizzo: il sito lo vedi già.');
    if (count(hc_accessi_di_sito((int)$s['id'])) + count(hc_inviti_di_sito((int)$s['id'])) >= 10) throw new RuntimeException('Per questo sito ci sono già dieci clienti fra invitati e collegati.');
    if (!sicurezza_limite('hubble-invito:' . (int)$tecnico['id'], 20, 86400)) throw new RuntimeException('Troppi inviti oggi. Riprova domani.');
    $t = hc_token_crea('invito', 0, HC_GIORNI_INVITO * 1440, json_encode(['sito' => (int)$s['id'], 'email' => $email], JSON_UNESCAPED_SLASHES));
    $ok = hc_manda($email, 'Ti hanno invitato a vedere ' . hc_testo((string)$s['nome'], 80) . ' su Hubble', 'Un invito su Hubble',
        '<p>' . h((string)$tecnico['nome']) . ' segue il tuo sito <b>' . h((string)$s['nome']) . '</b> con Hubble e ti invita a vederne lo stato: aggiornamenti, sicurezza, statistiche e motori di ricerca. Vedrai solo questo sito, senza poter cambiare niente.</p>'
        . '<p>Il link vale ' . HC_GIORNI_INVITO . ' giorni. Se non conosci chi ti ha scritto, ignora questa email.</p>', 'Apri l\'invito', hc_url('/hubble/invito/?t=' . $t));
    if (!$ok) throw new RuntimeException('L\'invito è pronto ma l\'email non è partita: riprova fra poco.');
}

function hc_invito_annulla(int $sito, string $id): void {
    if (!preg_match('/^[a-f0-9]{16}$/', $id)) return;
    db()->prepare('DELETE FROM ' . tbl('hc_token') . ' WHERE scopo = \'invito\' AND LEFT(token, 16) = ? AND dato LIKE ?')->execute([$id, '{"sito":' . $sito . ',%']);
}

function hc_accesso_togli(int $sito, int $account): void {
    db()->prepare('DELETE FROM ' . tbl('hc_accessi') . ' WHERE sito = ? AND account_id = ?')->execute([$sito, $account]);
}

// ------------------------------------------------------------
// Numeri per l'amministratore della console
// ------------------------------------------------------------

function hc_totali(): array {
    hc_schema();
    $n = fn(string $sql) => (int)db()->query($sql)->fetchColumn();
    $versioni = db()->query('SELECT versione, COUNT(*) AS n FROM ' . tbl('hc_siti') . ' GROUP BY versione')->fetchAll();
    usort($versioni, fn($a, $b) => version_compare((string)$b['versione'], (string)$a['versione']));
    return [
        'tecnici' => $n('SELECT COUNT(*) FROM ' . tbl('hc_account') . " WHERE ruolo = 'tecnico' AND stato = 'attivo'"),
        'sospesi' => $n('SELECT COUNT(*) FROM ' . tbl('hc_account') . " WHERE stato = 'sospeso'"),
        'da_confermare' => $n('SELECT COUNT(*) FROM ' . tbl('hc_account') . " WHERE stato = 'da_confermare'"),
        'clienti' => $n('SELECT COUNT(*) FROM ' . tbl('hc_account') . " WHERE ruolo = 'cliente' AND stato = 'attivo'"),
        'siti' => $n('SELECT COUNT(*) FROM ' . tbl('hc_siti')),
        'giu' => $n('SELECT COUNT(*) FROM ' . tbl('hc_siti') . ' WHERE online = 0'),
        'versioni' => $versioni,
    ];
}

function hc_elenco_account(string $cerca = '', int $limite = 500): array {
    hc_schema();
    $w = ''; $p = [];
    if ($cerca !== '') { $w = ' WHERE (a.email LIKE ? OR a.nome LIKE ?)'; $p = ['%' . sicurezza_like($cerca) . '%', '%' . sicurezza_like($cerca) . '%']; }
    $st = db()->prepare('SELECT a.id, a.email, a.nome, a.ruolo, a.stato, a.totp_attivo, a.creato, a.ultimo_accesso, (SELECT COUNT(*) FROM ' . tbl('hc_siti') . ' s WHERE s.tecnico_id = a.id) AS siti
        FROM ' . tbl('hc_account') . ' a' . $w . ' ORDER BY a.id DESC LIMIT ' . max(1, min(5000, $limite)));
    $st->execute($p);
    return $st->fetchAll();
}
