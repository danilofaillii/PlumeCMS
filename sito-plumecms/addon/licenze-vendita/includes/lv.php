<?php
/**
 * Addon licenze-vendita (2.68.0), il motore: tabelle, chiavi, listino, prezzi, emissione delle licenze firmate, stati del registro,
 * rinnovi, email. Vive SOLO sul sito ufficiale di plumeCMS (plumecms.it): arriva con il pacchetto del sito di plumeCMS, mai con
 * lo zip del prodotto. Manuale tecnico, capitolo 68.
 *
 * Tabelle (prefisso del sito):
 *   lv_licenze   una per dominio: blocchi, periodo, importo, scadenza, rinnovo acceso o annullato, stato salvato (attiva, sospesa,
 *                revocata), dati di fatturazione, cliente e carta di SumUp (il token cifrato), installazione legata, ultimo contatto,
 *                versione, codice modificato, l'ultima licenza firmata, la storia (ultimi 60 eventi, JSON).
 *   lv_ordini    un acquisto o un cambio di carta: riferimento casuale (32 esadecimali, nell'indirizzo del ritorno), dati del modulo,
 *                importi calcolati sul server, checkout di SumUp, stato (nuovo, pagato, fallito).
 *   lv_pagamenti ogni addebito riuscito o rifiutato, con i dati di fatturazione del momento (per il CSV di Danilo).
 * Impostazioni: lv_listino (JSON), lv_sumup (JSON con la chiave API cifrata e il merchant code), lv_chiave (la pubblica in base64
 * e la segreta cifrata con il segreto del sito e CMS_SEGRETO: mai in chiaro, mai nei log).
 */

const LV_BLOCCHI = ['pubblico', 'automazioni', 'squadra', 'vendite', 'white_label', 'tutto'];
const LV_TUTTO = ['pubblico', 'automazioni', 'squadra', 'vendite'];
const LV_NOMI = [
    'pubblico' => 'Pubblico più grande', 'automazioni' => 'Automazioni', 'squadra' => 'Squadra commerciale',
    'vendite' => 'Vendite', 'white_label' => 'White label di plumeCMS', 'tutto' => 'Tutto insieme',
];
const LV_DESCRIZIONI = [
    'pubblico' => 'Contatti della newsletter oltre 1.000, test A/B e report avanzati.',
    'automazioni' => 'Automazioni attive oltre la prima.',
    'squadra' => 'Fino a 5 commerciali nel CRM; oltre, a commerciale.',
    'vendite' => 'Le funzioni di vendita del CRM.',
    'white_label' => 'Il pannello senza il marchio di plumeCMS. Non è compreso in Tutto insieme.',
    'tutto' => 'Pubblico più grande, Automazioni, Squadra commerciale e Vendite insieme.',
];
const LV_PREZZI = ['pubblico' => 900, 'automazioni' => 1200, 'squadra' => 1500, 'vendite' => 1200, 'white_label' => 600, 'tutto' => 3900];
// 2.71.0: le licenze dell'account Hubble (tipo "hubble": account del tecnico + host della console, mai un dominio). Blocchi suoi.
const LV_BLOCCHI_HUBBLE = ['hubble_siti', 'hubble_marchio'];
const LV_NOMI_HUBBLE = ['hubble_siti' => 'Siti in più in Hubble', 'hubble_marchio' => 'Il marchio dell\'agenzia in Hubble'];
const LV_DESCRIZIONI_HUBBLE = [
    'hubble_siti' => 'Siti collegati oltre i 3 gratis, a pacchetti di 5.',
    'hubble_marchio' => 'Il tuo cliente vede il nome, il logo e i colori della tua agenzia al posto di Hubble.',
];
const LV_PREZZI_HUBBLE = ['hubble_siti' => 1000, 'hubble_marchio' => 1500]; // hubble_siti: un pacchetto di LV_PACCHETTO siti
const LV_PACCHETTO = 5;
const LV_CONSOLE = 'hubble.plumecms.it';   // l'unica console Hubble (regola di Danilo del 30 novembre 2026)
// 2.71.0: le licenze di prova
const LV_PROVA_MAX = 90;           // giorni al massimo di una prova
const LV_PROVA_GIORNI = [7, 14, 30];
const LV_RICHIESTE_ORA = 5;        // richieste di prova al massimo per indirizzo IP in un'ora
const LV_RICHIESTE_GIORNO = 10;    // e in un giorno
const LV_OMAGGIO_SEMPRE = '2099-12-31'; // la scadenza di una licenza omaggio "senza scadenza"
const LV_TOLLERANZA = 14;
const LV_TENTATIVI = [1, 3, 7];   // giorni dopo la scadenza in cui si riprova un addebito rifiutato
const LV_PROMEMORIA = 5;          // giorni prima della scadenza: l'email al cliente
const LV_IN_SCADENZA = 7;         // giorni: nel registro "in scadenza"
const LV_ORDINI_ORA = 10;         // acquisti al massimo per indirizzo IP in un'ora

function lv_schema(): void {
    static $fatto = false;
    if ($fatto) return;
    $l = tbl('lv_licenze');
    db()->exec("CREATE TABLE IF NOT EXISTS $l (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `codice` VARCHAR(24) NOT NULL,
        `dominio` VARCHAR(190) NOT NULL,
        `dominio_vecchio` VARCHAR(190) NULL,
        `licenza_vecchia` TEXT NULL,
        `blocchi` VARCHAR(200) NOT NULL DEFAULT '',
        `commerciali_extra` INT NOT NULL DEFAULT 0,
        `periodo` VARCHAR(10) NOT NULL DEFAULT 'mensile',
        `imponibile_cent` INT NOT NULL DEFAULT 0,
        `iva_cent` INT NOT NULL DEFAULT 0,
        `stato` VARCHAR(12) NOT NULL DEFAULT 'attiva',
        `rinnovo` TINYINT(1) NOT NULL DEFAULT 1,
        `scade` DATE NOT NULL,
        `tentativi` INT NOT NULL DEFAULT 0,
        `prossimo_tentativo` DATE NULL,
        `promemoria_per` DATE NULL,
        `scaduta_avvisata` DATE NULL,
        `ragione` VARCHAR(150) NOT NULL DEFAULT '',
        `piva_cf` VARCHAR(30) NOT NULL DEFAULT '',
        `indirizzo` VARCHAR(250) NOT NULL DEFAULT '',
        `sdi_pec` VARCHAR(190) NOT NULL DEFAULT '',
        `email` VARCHAR(190) NOT NULL DEFAULT '',
        `sumup_cliente` VARCHAR(64) NOT NULL DEFAULT '',
        `sumup_token` TEXT NULL,
        `carta` VARCHAR(40) NOT NULL DEFAULT '',
        `installazione_id` CHAR(32) NULL,
        `ultimo_contatto` DATETIME NULL,
        `versione` VARCHAR(20) NOT NULL DEFAULT '',
        `codice_modificato` TINYINT(1) NOT NULL DEFAULT 0,
        `emessa` DATETIME NULL,
        `licenza` TEXT NULL,
        `storia` MEDIUMTEXT NULL,
        `creata` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `codice` (`codice`),
        UNIQUE KEY `dominio` (`dominio`),
        KEY `dominio_vecchio` (`dominio_vecchio`),
        KEY `scade` (`scade`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $o = tbl('lv_ordini');
    db()->exec("CREATE TABLE IF NOT EXISTS $o (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `ref` CHAR(32) NOT NULL,
        `tipo` VARCHAR(10) NOT NULL DEFAULT 'acquisto',
        `licenza_id` INT UNSIGNED NULL,
        `dati` TEXT NOT NULL,
        `imponibile_cent` INT NOT NULL DEFAULT 0,
        `iva_cent` INT NOT NULL DEFAULT 0,
        `totale_cent` INT NOT NULL DEFAULT 0,
        `checkout_id` VARCHAR(64) NOT NULL DEFAULT '',
        `cliente` VARCHAR(64) NOT NULL DEFAULT '',
        `stato` VARCHAR(10) NOT NULL DEFAULT 'nuovo',
        `messaggio` VARCHAR(250) NOT NULL DEFAULT '',
        `ip` CHAR(16) NOT NULL DEFAULT '',
        `creato` DATETIME NOT NULL,
        `aggiornato` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `ref` (`ref`),
        KEY `creato` (`creato`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $p = tbl('lv_pagamenti');
    db()->exec("CREATE TABLE IF NOT EXISTS $p (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `licenza_id` INT UNSIGNED NOT NULL,
        `tipo` VARCHAR(10) NOT NULL,
        `esito` VARCHAR(10) NOT NULL,
        `imponibile_cent` INT NOT NULL DEFAULT 0,
        `iva_cent` INT NOT NULL DEFAULT 0,
        `totale_cent` INT NOT NULL DEFAULT 0,
        `periodo_dal` DATE NULL,
        `periodo_al` DATE NULL,
        `checkout_id` VARCHAR(64) NOT NULL DEFAULT '',
        `transazione` VARCHAR(64) NOT NULL DEFAULT '',
        `messaggio` VARCHAR(250) NOT NULL DEFAULT '',
        `dominio` VARCHAR(190) NOT NULL DEFAULT '',
        `blocchi` VARCHAR(200) NOT NULL DEFAULT '',
        `ragione` VARCHAR(150) NOT NULL DEFAULT '',
        `piva_cf` VARCHAR(30) NOT NULL DEFAULT '',
        `indirizzo` VARCHAR(250) NOT NULL DEFAULT '',
        `sdi_pec` VARCHAR(190) NOT NULL DEFAULT '',
        `email` VARCHAR(190) NOT NULL DEFAULT '',
        `quando` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        KEY `licenza_id` (`licenza_id`),
        KEY `quando` (`quando`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // 2.71.0: tipo hubble e prove. Colonne aggiunte alle tabelle nate con la 2.68.0.
    $col = [];
    foreach (db()->query("SHOW COLUMNS FROM $l")->fetchAll() as $c) $col[$c['Field']] = true;
    foreach ([
        'tipo' => "VARCHAR(10) NOT NULL DEFAULT 'sito'", 'account' => "VARCHAR(190) NOT NULL DEFAULT ''", 'console' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'siti_extra' => 'INT NOT NULL DEFAULT 0', 'prova_blocchi' => "VARCHAR(200) NOT NULL DEFAULT ''", 'prova_scade' => 'DATE NULL',
        'prova_siti_extra' => 'INT NOT NULL DEFAULT 0', 'prova_avvisata' => 'DATE NULL',
        'omaggio' => 'TINYINT(1) NOT NULL DEFAULT 0', 'nota' => "VARCHAR(200) NOT NULL DEFAULT ''",
    ] as $k => $def) if (!isset($col[$k])) db()->exec("ALTER TABLE $l ADD COLUMN `$k` $def");
    $pr = tbl('lv_prove');
    db()->exec("CREATE TABLE IF NOT EXISTS $pr (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `chiave` VARCHAR(190) NOT NULL,
        `blocco` VARCHAR(20) NOT NULL,
        `licenza_id` INT UNSIGNED NULL,
        `giorni` INT NOT NULL DEFAULT 0,
        `dal` DATE NOT NULL,
        `al` DATE NOT NULL,
        `origine` VARCHAR(20) NOT NULL DEFAULT 'pannello',
        `forzata` TINYINT(1) NOT NULL DEFAULT 0,
        `quando` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        KEY `chiave` (`chiave`, `blocco`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $rq = tbl('lv_richieste');
    db()->exec("CREATE TABLE IF NOT EXISTS $rq (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `tipo` VARCHAR(10) NOT NULL DEFAULT 'sito',
        `chiave` VARCHAR(190) NOT NULL,
        `dominio` VARCHAR(190) NOT NULL DEFAULT '',
        `account` VARCHAR(190) NOT NULL DEFAULT '',
        `console` VARCHAR(100) NOT NULL DEFAULT '',
        `email` VARCHAR(190) NOT NULL,
        `blocchi` VARCHAR(200) NOT NULL DEFAULT '',
        `perche` TEXT NULL,
        `stato` VARCHAR(12) NOT NULL DEFAULT 'nuova',
        `motivo` VARCHAR(300) NOT NULL DEFAULT '',
        `giorni` INT NOT NULL DEFAULT 0,
        `licenza_id` INT UNSIGNED NULL,
        `ip` CHAR(16) NOT NULL DEFAULT '',
        `creata` DATETIME NOT NULL,
        `decisa` DATETIME NULL,
        `deciso_da` VARCHAR(100) NOT NULL DEFAULT '',
        PRIMARY KEY (`id`),
        KEY `stato` (`stato`),
        KEY `ip` (`ip`, `creata`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $fatto = true;
}

/** All'accensione: tabelle e chiavi. */
function lv_installa(): string {
    lv_schema();
    $k = lv_chiavi();
    return $k ? 'tabelle e chiave delle licenze a posto' : 'tabelle a posto; manca sodium: la chiave delle licenze non si può creare';
}

// ------------------------------------------------------------
// Cifratura e chiavi
// ------------------------------------------------------------

function lv_chiave_cifra(): string {
    if (!function_exists('moduli_segreto')) require_once cms_radice() . '/includes/moduli.php';
    $extra = defined('CMS_SEGRETO') ? (string)CMS_SEGRETO : '';
    return hash_hmac('sha256', 'plumecms|licenze-vendita|' . $extra, moduli_segreto(), true);
}

function lv_cifra(string $s): string {
    if ($s === '') return '';
    if (function_exists('openssl_encrypt')) {
        $iv = random_bytes(12); $tag = '';
        $ct = openssl_encrypt($s, 'aes-256-gcm', lv_chiave_cifra(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($ct !== false) return 'v1:' . base64_encode($iv . $tag . $ct);
    }
    $n = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return 'v2:' . base64_encode($n . sodium_crypto_secretbox($s, $n, lv_chiave_cifra()));
}

/** '' se non si decifra (segreto del sito o CMS_SEGRETO cambiati). */
function lv_decifra(string $s): string {
    $d = base64_decode(substr($s, 3), true);
    if ($d === false) return '';
    if (str_starts_with($s, 'v1:') && strlen($d) > 28 && function_exists('openssl_decrypt')) {
        $r = openssl_decrypt(substr($d, 28), 'aes-256-gcm', lv_chiave_cifra(), OPENSSL_RAW_DATA, substr($d, 0, 12), substr($d, 12, 16));
        return $r === false ? '' : $r;
    }
    if (str_starts_with($s, 'v2:') && function_exists('sodium_crypto_secretbox_open') && strlen($d) > SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        $r = sodium_crypto_secretbox_open(substr($d, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($d, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), lv_chiave_cifra());
        return $r === false ? '' : $r;
    }
    return '';
}

/**
 * La coppia di chiavi Ed25519 delle licenze: ['pubblica' => base64, 'segreta' => 64 byte] oppure null (senza sodium o se la segreta
 * non si decifra più). Alla prima chiamata la crea. La segreta non esce mai da qui: nessun log, nessuna pagina.
 */
function lv_chiavi(): ?array {
    if (!function_exists('sodium_crypto_sign_keypair')) return null;
    $c = json_decode((string)get_setting('lv_chiave', ''), true);
    if (!is_array($c) || empty($c['pubblica']) || empty($c['segreta'])) {
        $kp = sodium_crypto_sign_keypair();
        $c = ['pubblica' => base64_encode(sodium_crypto_sign_publickey($kp)), 'segreta' => lv_cifra(sodium_crypto_sign_secretkey($kp)), 'creata' => date('Y-m-d H:i:s')];
        save_setting('lv_chiave', json_encode($c, JSON_UNESCAPED_SLASHES));
        if (function_exists('sicurezza_log')) { try { sicurezza_log('licenze', '', 0, 'creata la coppia di chiavi delle licenze (pubblica ' . substr($c['pubblica'], 0, 12) . '...)'); } catch (Throwable $e) {} }
    }
    $s = lv_decifra((string)$c['segreta']);
    if (strlen($s) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) return null;
    return ['pubblica' => (string)$c['pubblica'], 'segreta' => $s, 'creata' => (string)($c['creata'] ?? '')];
}

function lv_b64url(string $b): string {
    return rtrim(strtr(base64_encode($b), '+/', '-_'), '=');
}

/** Firma un JSON di licenza: PLUMELIC1.<json>.<firma>. */
function lv_firma(array $dati): string {
    $k = lv_chiavi();
    if (!$k) throw new RuntimeException('La chiave delle licenze non è disponibile (sodium mancante, o il segreto del sito è cambiato): non posso firmare.');
    $json = json_encode($dati, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return 'PLUMELIC1.' . lv_b64url($json) . '.' . lv_b64url(sodium_crypto_sign_detached($json, $k['segreta']));
}

// ------------------------------------------------------------
// Listino e prezzi
// ------------------------------------------------------------

/** Il listino: prezzi mensili in centesimi per blocco, commerciale extra, mesi dell'annuale, IVA, prova gratuita, email degli avvisi. */
function lv_listino(): array {
    $j = json_decode((string)get_setting('lv_listino', ''), true);
    $j = is_array($j) ? $j : [];
    $prezzi = [];
    foreach (LV_PREZZI as $b => $p) $prezzi[$b] = max(0, (int)($j['prezzi'][$b] ?? $p));
    return [
        'prezzi' => $prezzi,
        'extra' => max(0, (int)($j['extra'] ?? 300)),
        'mesi_annuale' => max(1, min(12, (int)($j['mesi_annuale'] ?? 10))),
        'iva' => max(0, min(40, (int)($j['iva'] ?? 22))),
        'prova_giorni' => max(0, min(90, (int)($j['prova_giorni'] ?? 0))),
        'email' => (string)($j['email'] ?? ''),
        'attivo' => (int)($j['attivo'] ?? 1) === 1,
        'prezzi_hubble' => array_map(fn($b) => max(0, (int)($j['prezzi_hubble'][$b] ?? LV_PREZZI_HUBBLE[$b])), array_combine(LV_BLOCCHI_HUBBLE, LV_BLOCCHI_HUBBLE)),
        'pacchetto' => LV_PACCHETTO,
    ];
}

function lv_euro(int $cent): string {
    return number_format($cent / 100, 2, ',', '.') . ' €';
}

/** I blocchi di un tipo di licenza (sito o hubble). */
function lv_blocchi_tipo(string $tipo): array {
    return $tipo === 'hubble' ? LV_BLOCCHI_HUBBLE : LV_BLOCCHI;
}

/** Il nome di un blocco, di qualunque tipo. */
function lv_nome_blocco(string $b): string {
    return LV_NOMI[$b] ?? LV_NOMI_HUBBLE[$b] ?? $b;
}

/** I blocchi scelti, puliti: solo quelli conosciuti per il tipo; con tutto, via i quattro che comprende. */
function lv_blocchi_puliti($b, string $tipo = 'sito'): array {
    $b = array_values(array_unique(array_filter((array)$b, fn($x) => is_string($x) && in_array($x, lv_blocchi_tipo($tipo), true))));
    if (in_array('tutto', $b, true)) $b = array_values(array_diff($b, LV_TUTTO));
    sort($b);
    return $b;
}

/**
 * Il prezzo, calcolato SOLO qui (sul server): ['imponibile', 'iva', 'totale', 'righe' => [[testo, cent]], 'extra'].
 * I commerciali extra contano solo con Squadra o Tutto insieme.
 */
function lv_prezzo(array $blocchi, int $extra, string $periodo, ?array $listino = null): array {
    $l = $listino ?? lv_listino();
    $blocchi = lv_blocchi_puliti($blocchi);
    $mesi = $periodo === 'annuale' ? $l['mesi_annuale'] : 1;
    $haSquadra = in_array('squadra', $blocchi, true) || in_array('tutto', $blocchi, true);
    $extra = $haSquadra ? max(0, min(100, $extra)) : 0;
    $righe = [];
    $tot = 0;
    foreach ($blocchi as $b) { $c = $l['prezzi'][$b] * $mesi; $righe[] = [LV_NOMI[$b], $c]; $tot += $c; }
    if ($extra > 0) { $c = $l['extra'] * $extra * $mesi; $righe[] = [$extra . ' commerciali in più', $c]; $tot += $c; }
    $iva = (int)round($tot * $l['iva'] / 100);
    return ['imponibile' => $tot, 'iva' => $iva, 'totale' => $tot + $iva, 'righe' => $righe, 'extra' => $extra, 'blocchi' => $blocchi, 'mesi' => $mesi];
}

/**
 * 2.71.0: il prezzo di una licenza dell'account Hubble, calcolato SOLO qui. Siti in più a pacchetti di LV_PACCHETTO siti
 * ($pacchetti da 1 a 40), marchio dell'agenzia. Stessa forma di lv_prezzo(); 'siti_extra' = pacchetti x LV_PACCHETTO.
 */
function lv_prezzo_hubble(array $blocchi, int $pacchetti, string $periodo, ?array $listino = null): array {
    $l = $listino ?? lv_listino();
    $blocchi = lv_blocchi_puliti($blocchi, 'hubble');
    $mesi = $periodo === 'annuale' ? $l['mesi_annuale'] : 1;
    $pacchetti = in_array('hubble_siti', $blocchi, true) ? max(1, min(40, $pacchetti)) : 0;
    $righe = [];
    $tot = 0;
    if ($pacchetti > 0) { $c = $l['prezzi_hubble']['hubble_siti'] * $pacchetti * $mesi; $righe[] = [($pacchetti * LV_PACCHETTO) . ' siti in più in Hubble', $c]; $tot += $c; }
    if (in_array('hubble_marchio', $blocchi, true)) { $c = $l['prezzi_hubble']['hubble_marchio'] * $mesi; $righe[] = [LV_NOMI_HUBBLE['hubble_marchio'], $c]; $tot += $c; }
    $iva = (int)round($tot * $l['iva'] / 100);
    return ['imponibile' => $tot, 'iva' => $iva, 'totale' => $tot + $iva, 'righe' => $righe, 'extra' => 0, 'siti_extra' => $pacchetti * LV_PACCHETTO, 'pacchetti' => $pacchetti, 'blocchi' => $blocchi, 'mesi' => $mesi];
}

/** La scadenza dopo un periodo, da una data. */
function lv_dopo(string $da, string $periodo): string {
    return date('Y-m-d', strtotime($da . ($periodo === 'annuale' ? ' +1 year' : ' +1 month')));
}

// ------------------------------------------------------------
// Licenze
// ------------------------------------------------------------

function lv_licenza(int $id): ?array {
    lv_schema();
    $s = db()->prepare('SELECT * FROM ' . tbl('lv_licenze') . ' WHERE id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

function lv_licenza_dominio(string $dominio): ?array {
    lv_schema();
    $s = db()->prepare('SELECT * FROM ' . tbl('lv_licenze') . ' WHERE dominio = ?');
    $s->execute([$dominio]);
    return $s->fetch() ?: null;
}

function lv_licenza_codice(string $codice): ?array {
    lv_schema();
    $s = db()->prepare('SELECT * FROM ' . tbl('lv_licenze') . ' WHERE codice = ?');
    $s->execute([$codice]);
    return $s->fetch() ?: null;
}

/** Un dominio scritto da una persona, pulito (minuscolo, senza schema, percorso, porta e www); '' se non è un dominio. */
function lv_dominio(string $d): string {
    $d = strtolower(trim($d));
    if (str_contains($d, '://')) $d = (string)parse_url($d, PHP_URL_HOST);
    $d = preg_replace('~[/?#:].*$~', '', $d);
    $d = rtrim((string)$d, '.');
    if (str_starts_with($d, 'www.')) $d = substr($d, 4);
    if (strlen($d) > 190) return '';
    if (preg_match('/^(?=.{3,190}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,30}$/', $d)) return $d;
    // Solo per le prove: siti in locale (127.0.0.1).
    if (defined('CMS_SITO_UFFICIALE_PROVA') && $d === '127.0.0.1') return $d;
    return '';
}

/** 2.71.0: l'host della console Hubble ammessa: hubble.plumecms.it (nelle prove CMS_LV_CONSOLE_PROVA, solo con CMS_SITO_UFFICIALE_PROVA). */
function lv_console_ammessa(): string {
    if (defined('CMS_SITO_UFFICIALE_PROVA') && defined('CMS_LV_CONSOLE_PROVA') && is_string(CMS_LV_CONSOLE_PROVA) && CMS_LV_CONSOLE_PROVA !== '') return strtolower(CMS_LV_CONSOLE_PROVA);
    return LV_CONSOLE;
}

/** La console scritta da una persona o da una richiesta: solo l'host ammesso, altrimenti ''. */
function lv_console(string $c): string {
    $c = strtolower(trim($c));
    if (strlen($c) > 200) return '';
    if (str_contains($c, '://')) { $h = (string)parse_url($c, PHP_URL_HOST); $po = (string)parse_url($c, PHP_URL_PORT); $c = $h . ($po !== '' ? ':' . $po : ''); }
    $c = rtrim((string)preg_replace('~[/?#].*$~', '', $c), '.');
    return $c !== '' && hash_equals(lv_console_ammessa(), $c) ? $c : '';
}

/** L'account Hubble (l'email del tecnico), minuscolo; '' se non è un'email valida di al massimo 120 caratteri. */
function lv_account(string $a): string {
    $a = strtolower(trim($a));
    return strlen($a) <= 120 && filter_var($a, FILTER_VALIDATE_EMAIL) && !preg_match('~[\s/]~', $a) ? $a : '';
}

/** La chiave di una licenza Hubble nella colonna dominio del registro (mai un dominio valido: comincia con hubble/). */
function lv_chiave_hubble(string $account, string $console): string {
    return 'hubble/' . $console . '/' . $account;
}

/** Come si chiama la licenza nelle pagine e nelle email: il dominio, o l'account Hubble. */
function lv_nome(array $l): string {
    return ($l['tipo'] ?? 'sito') === 'hubble' ? 'l\'account Hubble ' . $l['account'] : (string)$l['dominio'];
}

/** La pagina d'acquisto per rinnovare questa licenza. */
function lv_url_acquista(array $l): string {
    $b = rtrim(cms_url_sito(), '/') . '/licenze/acquista/?';
    if (($l['tipo'] ?? 'sito') === 'hubble') return $b . 'tipo=hubble&account=' . rawurlencode((string)$l['account']) . '&console=' . rawurlencode((string)$l['console']);
    return $b . 'dominio=' . rawurlencode((string)$l['dominio']);
}

/** Una voce nella storia della licenza (ultime 60). */
function lv_storia(int $id, string $testo): void {
    $l = lv_licenza($id);
    if (!$l) return;
    $s = json_decode((string)$l['storia'], true);
    $s = is_array($s) ? $s : [];
    array_unshift($s, ['quando' => date('Y-m-d H:i:s'), 'testo' => mb_substr($testo, 0, 300)]);
    db()->prepare('UPDATE ' . tbl('lv_licenze') . ' SET storia = ? WHERE id = ?')->execute([json_encode(array_slice($s, 0, 60), JSON_UNESCAPED_UNICODE), $id]);
}

/**
 * 2.71.0: i dati da firmare per una riga, oggi. La parte pagata (colonna blocchi, scade, tolleranza 14 giorni) più la prova
 * (prova_blocchi fino a prova_scade, tolleranza 0):
 *   - solo prova (niente di pagato, o la parte pagata finita da oltre la tolleranza): blocchi = quelli di prova, scade = fine della
 *     prova, tolleranza 0, prova:true e prova_fino (senza prova_blocchi: tutta la licenza è di prova);
 *   - pagata con una prova in corso: blocchi = pagati + prova, scade e tolleranza della pagata, prova:true, prova_fino e
 *     prova_blocchi (quelli che finiscono con la prova: il motore dei siti e la console li tolgono da soli dopo prova_fino; alla fine
 *     della prova il giro dei rinnovi emette di nuovo la pagata senza);
 *   - pagata senza prova (o prova finita): come prima della 2.71.0.
 * Tipo hubble: tipo, account, console e siti_extra al posto di dominio e commerciali_extra.
 */
function lv_dati_firma(array $l, ?string $oggi = null): array {
    $oggi = $oggi ?? date('Y-m-d');
    $hubble = ($l['tipo'] ?? 'sito') === 'hubble';
    $pagati = array_values(array_filter(explode(',', (string)$l['blocchi'])));
    $pagataViva = $pagati && $oggi <= date('Y-m-d', strtotime($l['scade'] . ' +' . LV_TOLLERANZA . ' days'));
    $provaB = array_values(array_filter(explode(',', (string)($l['prova_blocchi'] ?? ''))));
    $provaViva = $provaB && !empty($l['prova_scade']) && $oggi <= $l['prova_scade'];
    $d = ['v' => 1];
    if ($hubble) $d += ['tipo' => 'hubble', 'id' => (string)$l['codice'], 'account' => (string)$l['account'], 'console' => (string)$l['console']];
    else $d += ['id' => (string)$l['codice'], 'dominio' => (string)$l['dominio']];
    $prova = [];
    if ((int)($l['omaggio'] ?? 0) === 1) {
        // 2.71.0: la licenza omaggio (Danilo, "free all"): i blocchi della riga, fino a scade (2099-12-31 = senza scadenza),
        // tolleranza 0, niente prova (l'omaggio la sostituisce).
        $provaViva = false;
        $pagataViva = true;
        $prova = ['omaggio' => true];
    }
    // Una riga di sola prova (nessun blocco pagato) esce sempre come prova, anche finita: il sito dice "Prova finita".
    if ($provaB && !$pagataViva && ($provaViva || !$pagati)) {
        $blocchi = $provaB;
        $scade = (string)$l['prova_scade'];
        $toll = 0;
        $siti = in_array('hubble_siti', $provaB, true) ? (int)$l['prova_siti_extra'] : 0;
        $comm = 0;
        $prova = ['prova' => true, 'prova_fino' => (string)$l['prova_scade']];
    } else {
        $blocchi = $pagati;
        $scade = (string)$l['scade'];
        $toll = $pagati && (int)($l['omaggio'] ?? 0) !== 1 ? LV_TOLLERANZA : 0;
        $siti = in_array('hubble_siti', $pagati, true) ? (int)($l['siti_extra'] ?? 0) : 0;
        $comm = (int)$l['commerciali_extra'];
        $extra = $provaViva ? array_values(array_diff($provaB, $pagati)) : [];
        if ($extra) {
            $blocchi = array_values(array_unique(array_merge($pagati, $extra)));
            if (in_array('hubble_siti', $extra, true)) $siti = (int)$l['prova_siti_extra'];
            $prova = ['prova' => true, 'prova_fino' => (string)$l['prova_scade'], 'prova_blocchi' => $extra];
        }
    }
    $attiva = $l['stato'] === 'attiva';
    $d['blocchi'] = $attiva ? $blocchi : [];
    if ($hubble) $d['siti_extra'] = $attiva ? $siti : 0;
    else $d['commerciali_extra'] = $comm;
    $d['scade'] = $scade;
    $d['tolleranza_giorni'] = $toll;
    if ($attiva) $d += $prova;
    elseif (!empty($prova['prova'])) $d += ['prova' => true, 'prova_fino' => $prova['prova_fino']];
    if (!$attiva) $d['stato'] = $l['stato'] === 'sospesa' ? 'sospesa' : 'revocata';
    return $d;
}

/**
 * Emette (firma e salva) la licenza di una riga (lv_dati_firma). "emessa" cresce sempre (almeno un secondo dopo la precedente):
 * il sito (o la console) accetta solo licenze più nuove.
 */
function lv_emetti(int $id, string $motivo): string {
    $l = lv_licenza($id);
    if (!$l) throw new RuntimeException('Licenza non trovata.');
    $t = time();
    if ($l['emessa'] && strtotime((string)$l['emessa']) >= $t) $t = strtotime((string)$l['emessa']) + 1;
    $d = lv_dati_firma($l);
    $d['emessa'] = date('Y-m-d H:i:s', $t);
    $testo = lv_firma($d);
    db()->prepare('UPDATE ' . tbl('lv_licenze') . ' SET licenza = ?, emessa = ? WHERE id = ?')->execute([$testo, $d['emessa'], $id]);
    lv_storia($id, 'Licenza emessa: ' . $motivo . '.');
    return $testo;
}

/** 2.71.0: la riga è solo una prova (niente di pagato)? */
function lv_solo_prova(array $l): bool {
    return trim((string)$l['blocchi']) === '' && trim((string)($l['prova_blocchi'] ?? '')) !== '';
}

/** 2.71.0: la prova della riga è in corso (oggi)? */
function lv_prova_in_corso(array $l, ?string $oggi = null): bool {
    return trim((string)($l['prova_blocchi'] ?? '')) !== '' && !empty($l['prova_scade']) && ($oggi ?? date('Y-m-d')) <= $l['prova_scade'];
}

/** Lo stato per il registro: [chiave, parola]. 2.71.0: una riga di sola prova è "In prova fino al ..." oppure "Prova finita". */
function lv_stato(array $l, ?string $oggi = null): array {
    $oggi = $oggi ?? date('Y-m-d');
    if ($l['stato'] === 'revocata') return ['revocata', 'Revocata'];
    if ($l['stato'] === 'sospesa') return ['sospesa', 'Sospesa'];
    if ((int)$l['codice_modificato'] === 1) return ['modificato', 'Codice modificato'];
    if ((int)($l['omaggio'] ?? 0) === 1) return $oggi > $l['scade'] ? ['scaduta', 'Omaggio finito'] : ['omaggio', (string)$l['scade'] >= LV_OMAGGIO_SEMPRE ? 'Licenza omaggio' : 'Licenza omaggio fino al ' . date('d/m/Y', strtotime((string)$l['scade']))];
    $inProva = ['prova', 'In prova fino al ' . (!empty($l['prova_scade']) ? date('d/m/Y', strtotime((string)$l['prova_scade'])) : '')];
    if (lv_solo_prova($l)) return lv_prova_in_corso($l, $oggi) ? $inProva : ['scaduta', 'Prova finita'];
    $fino = date('Y-m-d', strtotime($l['scade'] . ' +' . LV_TOLLERANZA . ' days'));
    if ($oggi > $fino) return lv_prova_in_corso($l, $oggi) ? $inProva : ['scaduta', 'Scaduta'];
    if ($oggi > $l['scade']) return ['tolleranza', 'In tolleranza'];
    if ((strtotime($l['scade']) - strtotime($oggi)) / 86400 <= LV_IN_SCADENZA) return ['scadenza', 'In scadenza'];
    return ['attiva', 'Attiva'];
}

/** Il nome dei blocchi di una riga, in parole. $siti: i siti in più in Hubble. */
function lv_blocchi_testo(string $csv, int $extra = 0, int $siti = 0): string {
    $b = array_filter(explode(',', $csv));
    $n = array_map(fn($x) => $x === 'hubble_siti' && $siti > 0 ? $siti . ' siti in più in Hubble' : lv_nome_blocco($x), $b);
    return implode(', ', $n) . ($extra > 0 ? ' (+' . $extra . ' commerciali)' : '');
}

/** I blocchi di una riga in parole, con la prova se c'è (per registro e dettaglio). */
function lv_blocchi_riga(array $l): string {
    $p = lv_blocchi_testo((string)$l['blocchi'], (int)$l['commerciali_extra'], (int)($l['siti_extra'] ?? 0));
    if (trim((string)($l['prova_blocchi'] ?? '')) !== '') {
        $t = lv_blocchi_testo((string)$l['prova_blocchi'], 0, (int)($l['prova_siti_extra'] ?? 0));
        $p = ($p !== '' ? $p . '; ' : '') . 'in prova: ' . $t . (!empty($l['prova_scade']) ? ' fino al ' . date('d/m/Y', strtotime((string)$l['prova_scade'])) : '');
    }
    if ((int)($l['omaggio'] ?? 0) === 1) $p = 'omaggio: ' . $p;
    return $p !== '' ? $p : 'nessuno';
}

/** Il link firmato per cambiare carta o annullare il rinnovo (valido 30 giorni). $cosa: carta|annulla. */
function lv_link(array $l, string $cosa): string {
    $scad = time() + 30 * 86400;
    if (!function_exists('moduli_segreto')) require_once cms_radice() . '/includes/moduli.php';
    $f = substr(hash_hmac('sha256', 'lv|' . $cosa . '|' . $l['codice'] . '|' . $scad, moduli_segreto()), 0, 32);
    return rtrim(cms_url_sito(), '/') . '/licenze/' . $cosa . '/' . $l['codice'] . '/' . $scad . '/' . $f . '/';
}

/** Il link firmato è giusto e non scaduto? */
function lv_link_ok(string $cosa, string $codice, string $scad, string $firma): bool {
    if (!preg_match('/^\d{9,11}$/', $scad) || (int)$scad < time() || !preg_match('/^[a-f0-9]{32}$/', $firma)) return false;
    if (!function_exists('moduli_segreto')) require_once cms_radice() . '/includes/moduli.php';
    return hash_equals(substr(hash_hmac('sha256', 'lv|' . $cosa . '|' . $codice . '|' . $scad, moduli_segreto()), 0, 32), $firma);
}

// ------------------------------------------------------------
// Pagamenti
// ------------------------------------------------------------

function lv_pagamento(array $l, string $tipo, string $esito, array $prezzo, string $dal, string $al, string $checkout, string $trans, string $msg): void {
    db()->prepare('INSERT INTO ' . tbl('lv_pagamenti') . ' (licenza_id, tipo, esito, imponibile_cent, iva_cent, totale_cent, periodo_dal, periodo_al, checkout_id, transazione, messaggio,
        dominio, blocchi, ragione, piva_cf, indirizzo, sdi_pec, email, quando) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())')
        ->execute([(int)$l['id'], $tipo, $esito, (int)$prezzo['imponibile'], (int)$prezzo['iva'], (int)$prezzo['totale'], $dal ?: null, $al ?: null, mb_substr($checkout, 0, 64),
            mb_substr($trans, 0, 64), mb_substr($msg, 0, 250), (string)$l['dominio'], (string)$l['blocchi'], (string)$l['ragione'], (string)$l['piva_cf'], (string)$l['indirizzo'],
            (string)$l['sdi_pec'], (string)$l['email']]);
}

/** Il prezzo di un rinnovo della riga (dal listino salvato nella riga al momento dell'acquisto). */
function lv_prezzo_riga(array $l): array {
    return ['imponibile' => (int)$l['imponibile_cent'], 'iva' => (int)$l['iva_cent'], 'totale' => (int)$l['imponibile_cent'] + (int)$l['iva_cent']];
}

/** Addebita il rinnovo con la carta salvata. ['ok' => bool, 'checkout' => id, 'transazione' => id, 'messaggio' => testo]. */
function lv_addebita(array $l, int $totale, string $descrizione): array {
    require_once __DIR__ . '/sumup.php';
    $token = lv_decifra((string)$l['sumup_token']);
    if ($token === '' || (string)$l['sumup_cliente'] === '') return ['ok' => false, 'checkout' => '', 'transazione' => '', 'messaggio' => 'nessuna carta salvata'];
    try {
        $c = lv_sumup_checkout('rinnovo-' . $l['codice'] . '-' . bin2hex(random_bytes(4)), $totale, $descrizione, (string)$l['sumup_cliente'], '');
        $r = lv_sumup_paga_token((string)$c['id'], $token, (string)$l['sumup_cliente']);
        $e = lv_sumup_esito($r, $totale);
        return ['ok' => $e['pagato'], 'checkout' => (string)$c['id'], 'transazione' => $e['transazione'], 'messaggio' => $e['pagato'] ? 'pagamento riuscito' : ($e['motivo'] ?: 'pagamento rifiutato')];
    } catch (Throwable $e) {
        return ['ok' => false, 'checkout' => '', 'transazione' => '', 'messaggio' => mb_substr($e->getMessage(), 0, 200)];
    }
}

/**
 * Il rinnovo di una riga, adesso: addebito, poi scadenza più un periodo e licenza nuova (riuscito) oppure il prossimo tentativo
 * (rifiutato: giorni 1, 3 e 7 dopo la scadenza, poi basta). Ritorna una riga per il registro del cron.
 */
function lv_rinnova(array $l, string $oggi): string {
    $prezzo = lv_prezzo_riga($l);
    $dal = (string)$l['scade'];
    $al = lv_dopo($dal, (string)$l['periodo']);
    $r = lv_addebita($l, $prezzo['totale'], 'Licenza plumeCMS ' . $l['dominio'] . ', rinnovo ' . $l['periodo']);
    if ($r['ok']) {
        db()->prepare('UPDATE ' . tbl('lv_licenze') . ' SET scade = ?, tentativi = 0, prossimo_tentativo = NULL, promemoria_per = NULL, scaduta_avvisata = NULL WHERE id = ?')->execute([$al, (int)$l['id']]);
        lv_pagamento($l, 'rinnovo', 'riuscito', $prezzo, $dal, $al, $r['checkout'], $r['transazione'], $r['messaggio']);
        $testo = lv_emetti((int)$l['id'], 'rinnovo pagato, fino al ' . date('d/m/Y', strtotime($al)));
        lv_email_evento(lv_licenza((int)$l['id']), 'rinnovo', ['totale' => $prezzo['totale'], 'licenza' => $testo]);
        return $l['dominio'] . ': rinnovata fino al ' . $al;
    }
    $n = (int)$l['tentativi'] + 1;
    $prossimo = isset(LV_TENTATIVI[$n - 1]) ? date('Y-m-d', strtotime($l['scade'] . ' +' . LV_TENTATIVI[$n - 1] . ' days')) : null;
    db()->prepare('UPDATE ' . tbl('lv_licenze') . ' SET tentativi = ?, prossimo_tentativo = ? WHERE id = ?')->execute([$n, $prossimo, (int)$l['id']]);
    lv_pagamento($l, 'rinnovo', 'rifiutato', $prezzo, $dal, $al, $r['checkout'], $r['transazione'], $r['messaggio']);
    lv_storia((int)$l['id'], 'Rinnovo non riuscito (tentativo ' . $n . '): ' . $r['messaggio'] . ($prossimo ? '. Riprovo il ' . date('d/m/Y', strtotime($prossimo)) : '. Non riprovo più da solo'));
    lv_email_evento(lv_licenza((int)$l['id']), 'rifiuto', ['motivo' => $r['messaggio'], 'prossimo' => $prossimo]);
    return $l['dominio'] . ': rinnovo rifiutato (' . $r['messaggio'] . ')';
}

/** Il giro dei rinnovi (cron giornaliero e giro frequente del sito ufficiale). $oggi solo per le prove. */
function lv_rinnovi_giro(?string $oggi = null): string {
    lv_schema();
    $oggi = $oggi ?? date('Y-m-d');
    $fatti = [];
    $righe = db()->query('SELECT * FROM ' . tbl('lv_licenze') . " WHERE stato = 'attiva'")->fetchAll();
    foreach ($righe as $l) {
        try {
            $fino = date('Y-m-d', strtotime($l['scade'] . ' +' . LV_TOLLERANZA . ' days'));
            $giorni = (int)round((strtotime($l['scade']) - strtotime($oggi)) / 86400);
            // L'email 5 giorni prima (una volta per scadenza), solo con il rinnovo acceso.
            if ((int)$l['rinnovo'] === 1 && $giorni <= LV_PROMEMORIA && $giorni >= 0 && (string)$l['promemoria_per'] !== (string)$l['scade']) {
                db()->prepare('UPDATE ' . tbl('lv_licenze') . ' SET promemoria_per = ? WHERE id = ?')->execute([$l['scade'], (int)$l['id']]);
                lv_email_evento($l, 'promemoria', ['giorni' => $giorni]);
                $fatti[] = $l['dominio'] . ': promemoria';
            }
            // L'addebito: dal giorno della scadenza, poi ai tentativi; fino alla fine della tolleranza.
            if ((int)$l['rinnovo'] === 1 && trim((string)$l['sumup_token']) !== '' && $oggi >= $l['scade'] && $oggi <= $fino
                && ((int)$l['tentativi'] === 0 || ($l['prossimo_tentativo'] && $oggi >= $l['prossimo_tentativo']))) {
                $fatti[] = lv_rinnova($l, $oggi);
                $l = lv_licenza((int)$l['id']);
            }
            // 2.71.0: la prova finita. Una volta per prova: la licenza si emette di nuovo senza i blocchi di prova (la parte
            // pagata resta com'era) e parte l'email "la prova è finita".
            if ($l && trim((string)$l['prova_blocchi']) !== '' && !empty($l['prova_scade']) && $oggi > $l['prova_scade'] && (string)$l['prova_avvisata'] !== (string)$l['prova_scade']) {
                db()->prepare('UPDATE ' . tbl('lv_licenze') . ' SET prova_avvisata = ? WHERE id = ?')->execute([$l['prova_scade'], (int)$l['id']]);
                lv_storia((int)$l['id'], 'Prova finita il ' . date('d/m/Y', strtotime((string)$l['prova_scade'])) . '.');
                $testo = lv_emetti((int)$l['id'], 'fine della prova');
                lv_email_evento(lv_licenza((int)$l['id']), 'prova_fine', ['licenza' => $testo]);
                $fatti[] = $l['dominio'] . ': prova finita';
                $l = lv_licenza((int)$l['id']);
            }
            // Scaduta: una email, una volta per scadenza (non per una riga di sola prova: lì basta la fine della prova).
            if ($l && trim((string)$l['blocchi']) !== '' && (int)$l['omaggio'] !== 1 && $oggi > date('Y-m-d', strtotime($l['scade'] . ' +' . LV_TOLLERANZA . ' days')) && (string)$l['scaduta_avvisata'] !== (string)$l['scade']) {
                db()->prepare('UPDATE ' . tbl('lv_licenze') . ' SET scaduta_avvisata = ? WHERE id = ?')->execute([$l['scade'], (int)$l['id']]);
                lv_storia((int)$l['id'], 'Licenza scaduta (tolleranza finita il ' . date('d/m/Y', strtotime($l['scade'] . ' +' . LV_TOLLERANZA . ' days')) . ').');
                lv_email_evento($l, 'scadenza', []);
                $fatti[] = $l['dominio'] . ': scaduta';
            }
        } catch (Throwable $e) {
            error_log('licenze-vendita, rinnovo ' . $l['dominio'] . ': ' . $e->getMessage());
            $fatti[] = $l['dominio'] . ': errore';
        }
    }
    return $fatti ? implode('; ', $fatti) : 'niente da fare';
}

// ------------------------------------------------------------
// Email
// ------------------------------------------------------------

/** L'indirizzo del pannello, anche dal cron (giro_url_pannello del nucleo, se c'è). */
function lv_url_pannello(): string {
    if (!function_exists('giro_url_pannello') && is_file(cms_radice() . '/includes/giro.php')) require_once cms_radice() . '/includes/giro.php';
    return function_exists('giro_url_pannello') ? giro_url_pannello() : rtrim(cms_url_sito(), '/') . '/admin/';
}

/** L'indirizzo di Danilo per gli avvisi: quello del listino, altrimenti quello delle notifiche del sito. */
function lv_email_avvisi(): string {
    $e = lv_listino()['email'];
    if ($e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL)) return $e;
    require_once cms_radice() . '/includes/posta.php';
    return posta_notifica_email();
}

/** Le email di un evento: acquisto, rinnovo, rifiuto, scadenza, promemoria, carta, annullamento. Al cliente e a Danilo. */
function lv_email_evento(?array $l, string $evento, array $x): void {
    if (!$l) return;
    try {
        require_once cms_radice() . '/includes/posta.php';
        $dom = lv_nome($l);
        $hubble = ($l['tipo'] ?? 'sito') === 'hubble';
        $scade = date('d/m/Y', strtotime((string)$l['scade']));
        $carta = lv_link($l, 'carta');
        $annulla = lv_link($l, 'annulla');
        $pannello = $hubble
            ? "Nella console Hubble: pagina Licenze. La licenza arriva da sola entro un giorno; per averla subito premi \"Controlla adesso\".\n"
            : "Nel pannello del tuo sito: Impostazioni > Licenze. La licenza arriva da sola entro un giorno; per averla subito premi \"Controlla adesso\" oppure incolla il testo qui sotto in \"Incolla una licenza\".\n";
        $piede = "\nPer cambiare la carta: $carta\nPer annullare il rinnovo (la licenza resta valida fino alla scadenza): $annulla\n";
        $oCli = ''; $tCli = ''; $oDan = ''; $tDan = '';
        switch ($evento) {
            case 'acquisto':
                $oCli = 'La tua licenza plumeCMS per ' . $dom;
                $tCli = "Ciao,\n\ngrazie: la licenza plumeCMS per $dom è attiva fino al $scade.\nBlocchi: " . lv_blocchi_testo((string)$l['blocchi'], (int)$l['commerciali_extra'], (int)$l['siti_extra']) . ".\n"
                    . 'Importo pagato: ' . lv_euro((int)($x['totale'] ?? 0)) . " (IVA compresa).\n\n" . $pannello . "\n" . ($x['licenza'] ?? '') . "\n" . $piede;
                $oDan = 'Licenza venduta: ' . $dom; $tDan = "Licenza nuova per $dom (" . $l['ragione'] . ', ' . $l['email'] . ").\nBlocchi: " . lv_blocchi_testo((string)$l['blocchi'], (int)$l['commerciali_extra']) . "\nImporto: " . lv_euro((int)($x['totale'] ?? 0)) . "\nFino al $scade.\n";
                break;
            case 'rinnovo':
                $oCli = 'Licenza plumeCMS rinnovata: ' . $dom;
                $tCli = "Ciao,\n\nla licenza plumeCMS per $dom si è rinnovata: ora vale fino al $scade.\nImporto addebitato: " . lv_euro((int)($x['totale'] ?? 0)) . " (IVA compresa).\n\n" . $pannello . "\n" . ($x['licenza'] ?? '') . "\n" . $piede;
                $oDan = 'Rinnovo pagato: ' . $dom; $tDan = "Rinnovo di $dom pagato: " . lv_euro((int)($x['totale'] ?? 0)) . ", fino al $scade.\n";
                break;
            case 'rifiuto':
                $oCli = 'Rinnovo della licenza plumeCMS non riuscito: ' . $dom;
                $tCli = "Ciao,\n\nnon siamo riusciti ad addebitare il rinnovo della licenza plumeCMS per $dom (" . ($x['motivo'] ?? '') . ").\n"
                    . (!empty($x['prossimo']) ? 'Riproviamo da soli il ' . date('d/m/Y', strtotime($x['prossimo'])) . ".\n" : "Non riproviamo più da soli.\n")
                    . 'I blocchi restano attivi fino al ' . date('d/m/Y', strtotime($l['scade'] . ' +' . LV_TOLLERANZA . ' days')) . ". Per non perderli cambia la carta da qui: $carta\n";
                $oDan = 'Rinnovo rifiutato: ' . $dom; $tDan = "Il rinnovo di $dom è stato rifiutato: " . ($x['motivo'] ?? '') . ".\n";
                break;
            case 'scadenza':
                $oCli = 'Licenza plumeCMS scaduta: ' . $dom;
                $tCli = "Ciao,\n\nla licenza plumeCMS per $dom è scaduta. Niente si cancella e quello che c'è continua a funzionare, ma non si può più aggiungere oltre i limiti gratuiti.\nPer riattivarla: " . lv_url_acquista($l) . "\n";
                $oDan = 'Licenza scaduta: ' . $dom; $tDan = "La licenza di $dom è scaduta (" . $l['ragione'] . ").\n";
                break;
            case 'promemoria':
                $oCli = 'La licenza plumeCMS si rinnova il ' . $scade;
                $tCli = "Ciao,\n\nil $scade la licenza plumeCMS per $dom si rinnova da sola con la carta salvata" . ((string)$l['carta'] !== '' ? ' (' . $l['carta'] . ')' : '') . ': ' . lv_euro(lv_prezzo_riga($l)['totale']) . " IVA compresa.\nNon devi fare niente.\n" . $piede;
                break;
            case 'carta':
                $oCli = 'Carta cambiata per la licenza plumeCMS: ' . $dom;
                $tCli = "Ciao,\n\nla carta per i rinnovi della licenza plumeCMS per $dom è stata cambiata" . ((string)$l['carta'] !== '' ? ' (' . $l['carta'] . ')' : '') . ".\n";
                $oDan = 'Carta cambiata: ' . $dom; $tDan = "Il cliente di $dom ha cambiato la carta.\n";
                break;
            case 'annullamento':
                $oCli = 'Rinnovo annullato: licenza plumeCMS ' . $dom;
                $tCli = "Ciao,\n\nil rinnovo della licenza plumeCMS per $dom è annullato: la licenza resta valida fino al $scade, poi non si rinnova.\nSe cambi idea: " . lv_url_acquista($l) . "\n";
                $oDan = 'Rinnovo annullato: ' . $dom; $tDan = "Il rinnovo di $dom è stato annullato (resta valida fino al $scade).\n";
                break;
            case 'prova':
                // 2.71.0: la licenza di prova (data da Danilo o richiesta e approvata). $x: licenza, a (l'indirizzo a cui mandarla).
                $fine = date('d/m/Y', strtotime((string)$l['prova_scade']));
                $oCli = 'La tua licenza di prova plumeCMS per ' . $dom;
                $tCli = "Ciao,\n\necco la licenza di prova plumeCMS per $dom: vale fino al $fine.\nIn prova: " . lv_blocchi_testo((string)$l['prova_blocchi'], 0, (int)$l['prova_siti_extra']) . ".\n"
                    . "Non paghi niente e non si rinnova: alla fine della prova i blocchi di prova si fermano da soli e niente si cancella.\n\n" . $pannello . "\n" . ($x['licenza'] ?? '') . "\n"
                    . "\nPer continuare dopo la prova: " . lv_url_acquista($l) . "\n";
                $oDan = 'Licenza di prova data: ' . $dom; $tDan = "Licenza di prova per $dom fino al $fine: " . lv_blocchi_testo((string)$l['prova_blocchi'], 0, (int)$l['prova_siti_extra']) . ".\nMandata a " . ($x['a'] ?? '') . ".\n";
                break;
            case 'prova_fine':
                $oCli = 'La prova plumeCMS è finita: ' . $dom;
                $tCli = "Ciao,\n\nla prova plumeCMS per $dom è finita: i blocchi di prova si sono fermati. Niente si cancella e quello che c'è continua a funzionare entro i limiti gratuiti"
                    . (trim((string)$l['blocchi']) !== '' ? ' e della licenza che hai già' : '') . ".\nPer continuare: " . lv_url_acquista($l) . "\n";
                $oDan = 'Prova finita: ' . $dom; $tDan = "La prova di $dom è finita.\n";
                break;
        }
        $dest = $evento === 'prova' && filter_var((string)($x['a'] ?? ''), FILTER_VALIDATE_EMAIL) ? (string)$x['a'] : (string)$l['email'];
        if ($oCli !== '' && filter_var($dest, FILTER_VALIDATE_EMAIL)) posta_invia($dest, $oCli, $tCli, '', 'licenze');
        $dan = lv_email_avvisi();
        if ($oDan !== '' && $dan !== '' && filter_var($dan, FILTER_VALIDATE_EMAIL)) posta_invia($dan, '[plumeCMS] ' . $oDan, $tDan . "\nRegistro: " . lv_url_pannello() . "addon-pagina.php?a=licenze-vendita&p=registro\n", '', 'licenze');
    } catch (Throwable $e) {
        error_log('licenze-vendita, email ' . $evento . ': ' . $e->getMessage());
    }
}
