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
 *   hc_richieste  (2.45.0) le richieste di più siti dei tecnici: quanti, tipo di lavoro, messaggio, telefono, stato (aperta, accolta, chiusa)
 *   hc_lanci, hc_lancio_siti  (2.53.0) l'aggiornamento in blocco dalla sezione Siti: il lancio e una riga per sito (includes/lanci.php)
 *
 * Colonne aggiunte nella 2.44.0 (hc_colonne(), aggiunte da hc_installa() se mancano, anche su una console 2.43.0 già accesa):
 *   hc_account   marchio_nome, marchio_email, marchio_logo ("Il tuo marchio" del tecnico, per il rapporto mensile)
 *   hc_siti      mensile_auto, mensile_email, mensile_ultimo (invio automatico del rapporto del mese al cliente)
 * Colonne aggiunte nella 2.46.0 (la scadenza dell'ampliamento dei siti):
 *   hc_account   limite_scade (DATE: ultimo giorno dei siti consentiti sopra i gratuiti; NULL = senza scadenza), limite_promemoria
 *                (l'ultimo promemoria mandato al tecnico: '', '30', '7', '1')
 *   hc_richieste rinnovo (1 = richiesta di rinnovo nei 30 giorni prima della scadenza), scade_dato (la scadenza data accogliendola)
 * 2.62.0 (includes/organizza.php): tabelle hc_promemoria, hc_etichette, hc_sito_etichette; colonne hc_siti.note e finestra,
 *   hc_account.fuso e finestra_nuovi, fuori_finestra in hc_comandi, hc_lanci, hc_lancio_siti, e hc_comandi.provato. I comandi aggiorna,
 *   pulisci e copia fuori dalla finestra di manutenzione del sito hanno lo stato 'finestra' e partono quando si apre.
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
const HC_TIPI_COMANDO = ['aggiorna' => 'Aggiorna ora', 'rapporto' => 'Chiedi il rapporto adesso', 'pulisci' => 'Pulisci', 'copia' => 'Fai una copia adesso'];
// 2.60.0: "Fai una copia adesso" (la copia del sito, che resta sul sito: includes/copia-sito.php del sito). Solo i siti che la conoscono.
const HC_COPIA_DA = '2.60.0';
// 2.59.0: "Pulisci" (la pulizia sicura del sito, includes/pulizia.php del sito). Solo i siti che la conoscono; il filtro "Da pulire" oltre
// questa soglia di spazio liberabile.
const HC_PULISCI_DA = '2.59.0';
const HC_SOGLIA_PULIRE = 52428800;  // 50 MB
/** 2.59.0: le voci della pulizia sicura dei siti (includes/pulizia.php, PULIZIA_SICURA), con il nome che la console mostra. */
const HC_VOCI_PULIZIA = ['pacchetti' => 'Pacchetti di aggiornamento già applicati', 'snapshot' => 'Snapshot oltre gli ultimi 3', 'log' => 'Log vecchi',
    'scarto' => 'File messi da parte dai ripristini', 'cambiadb' => 'Avanzi del cambio database', 'lavoro' => 'Tabelle rimaste da un ripristino o da un cambio',
    'registri' => 'Righe vecchie dei registri', 'versioni' => 'Versioni vecchie dell\'editor', 'ottimizza' => 'Ottimizza le tabelle (stima)'];
/**
 * 2.66.0: le voci del controllo settimanale dei siti (includes/seo-audit.php del sito, SEO_AUDIT_VOCI). Titoli e "cosa fare" stanno
 * qui, nella console: dal sito arrivano solo id, livello e numero. Il certificato lo controlla già la console da sola.
 */
const HC_AUDIT_VOCI = [
    'robot_bloccati' => ['Robot dei motori bloccati', 'I robot dei motori di ricerca non riescono a leggere il sito (controlli che falliscono: %n).', 'Nel pannello del sito apri SEO e AEO, Motori di ricerca, "I motori riescono a leggere il sito?" e segui il consiglio: di solito è la protezione dai robot dell\'hosting.'],
    'noindex_nuovo' => ['Pagine diventate invisibili', 'Pagine che erano visibili a Google e ora sono nascoste (noindex): %n.', 'Nel pannello del sito apri SEO e AEO, Controllo settimanale: l\'elenco dice quali. Se non è voluto, nella pagina rimetti Indicizzazione "Automatica".'],
    'certificato' => ['Certificato HTTPS', 'Giorni alla scadenza del certificato: %n.', 'Di solito si rinnova da solo: se non succede, dal pannello dell\'hosting (SSL o AutoSSL).'],
    'fuori_sitemap' => ['Pagine uscite dalla sitemap', 'Indirizzi usciti dalla sitemap rispetto al controllo prima: %n.', 'Va bene se le pagine sono state tolte apposta. Se no, controlla nel pannello del sito che siano pubblicate e visibili a Google.'],
    'link_rotti' => ['Link verso pagine che non ci sono', 'Link del sito verso pagine che non ci sono (404): %n.', 'Nel pannello del sito apri SEO e AEO, Salute dei link: correggi i link o crea un redirect.'],
    'clic_calo' => ['Clic da Google in calo', 'I clic da Google sono calati del %n% rispetto alla settimana prima.', 'Nel pannello del sito apri SEO e AEO, Prestazioni, Opportunità: dicono quali pagine perdono clic e cosa sistemare.'],
    'jsonld_errori' => ['Errori nei dati per Google', 'Errori nei dati strutturati delle pagine: %n.', 'Nel pannello del sito apri SEO e AEO, Controllo settimanale: l\'elenco dice quali pagine e quali dati mancano.'],
    'redirect_catene' => ['Catene di redirect', 'Redirect che passano per più di un salto: %n.', 'Nel pannello del sito apri SEO e AEO, Redirect e 404 e premi "Accorcia le catene".'],
];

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
        // 2.45.0: "Chiedi più siti". Una sola richiesta aperta per account (controllata in hc_richiesta_crea()).
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_richieste') . " (
            `id` INT NOT NULL AUTO_INCREMENT,
            `account_id` INT NOT NULL,
            `quanti` INT NOT NULL DEFAULT 0,
            `tipo` VARCHAR(20) NOT NULL DEFAULT '',
            `messaggio` TEXT NULL,
            `telefono` VARCHAR(40) NOT NULL DEFAULT '',
            `stato` VARCHAR(12) NOT NULL DEFAULT 'aperta',
            `creata` DATETIME NOT NULL,
            `chiusa` DATETIME DEFAULT NULL,
            `limite_dato` INT DEFAULT NULL,
            `chi` VARCHAR(120) NOT NULL DEFAULT '',
            PRIMARY KEY (`id`), KEY `account` (`account_id`, `stato`), KEY `stato` (`stato`, `creata`)
        ) $c",
        // 2.53.0: l'aggiornamento in blocco (includes/lanci.php). Un lancio del tecnico e una riga per sito.
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_lanci') . " (
            `id` INT NOT NULL AUTO_INCREMENT,
            `account_id` INT NOT NULL,
            `creato` DATETIME NOT NULL,
            `modo` VARCHAR(12) NOT NULL DEFAULT '',
            `quanti` INT NOT NULL DEFAULT 0,
            `esclusi` TEXT NULL,
            PRIMARY KEY (`id`), KEY `account` (`account_id`, `creato`)
        ) $c",
        // 2.60.0: i tempi della home per ora (media = somma / n), per il grafico di 24 ore e 7 giorni e la velocità normale del sito.
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_tempi') . " (
            `sito` INT NOT NULL,
            `ora` DATETIME NOT NULL,
            `n` INT NOT NULL DEFAULT 0,
            `somma` BIGINT NOT NULL DEFAULT 0,
            `massimo` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`sito`, `ora`), KEY `ora` (`ora`)
        ) $c",
        // 2.60.0: gli accessi al pannello dei siti: una riga per utente e IP accorciato (primi due gruppi), per riconoscere un indirizzo nuovo.
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_ingressi') . " (
            `sito` INT NOT NULL,
            `utente` VARCHAR(100) NOT NULL,
            `prefisso` VARCHAR(20) NOT NULL,
            `primo` DATETIME NOT NULL,
            `ultimo` DATETIME NOT NULL,
            `nuovo` TINYINT NOT NULL DEFAULT 0,
            PRIMARY KEY (`sito`, `utente`, `prefisso`), KEY `ultimo` (`ultimo`)
        ) $c",
        // 2.60.0: il peso del database e dei file, uno al giorno, per il grafico di 12 mesi e l'avviso quando raddoppia in 3 mesi.
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_pesi') . " (
            `sito` INT NOT NULL,
            `giorno` DATE NOT NULL,
            `db_byte` BIGINT NOT NULL DEFAULT 0,
            `file_byte` BIGINT NOT NULL DEFAULT 0,
            PRIMARY KEY (`sito`, `giorno`), KEY `giorno` (`giorno`)
        ) $c",
        // 2.62.0: i promemoria dei tecnici per sito (includes/organizza.php): giorno, testo, fatto, email mandata.
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_promemoria') . " (
            `id` INT NOT NULL AUTO_INCREMENT,
            `sito` INT NOT NULL,
            `account_id` INT NOT NULL,
            `giorno` DATE NOT NULL,
            `testo` VARCHAR(250) NOT NULL DEFAULT '',
            `creato` DATETIME NOT NULL,
            `fatto` DATETIME DEFAULT NULL,
            `mandato` DATETIME DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `sito` (`sito`, `fatto`), KEY `giorno` (`giorno`, `fatto`, `mandato`), KEY `account` (`account_id`)
        ) $c",
        // 2.62.0: le etichette (gruppi) dei tecnici e quelle messe ai siti.
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_etichette') . " (
            `id` INT NOT NULL AUTO_INCREMENT,
            `account_id` INT NOT NULL,
            `nome` VARCHAR(60) NOT NULL DEFAULT '',
            `colore` VARCHAR(12) NOT NULL DEFAULT 'grigio',
            `creato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `account_nome` (`account_id`, `nome`)
        ) $c",
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_sito_etichette') . " (
            `sito` INT NOT NULL,
            `etichetta` INT NOT NULL,
            PRIMARY KEY (`sito`, `etichetta`), KEY `etichetta` (`etichetta`)
        ) $c",
        'CREATE TABLE IF NOT EXISTS ' . tbl('hc_lancio_siti') . " (
            `id` INT NOT NULL AUTO_INCREMENT,
            `lancio` INT NOT NULL,
            `sito` INT NOT NULL,
            `nome` VARCHAR(190) NOT NULL DEFAULT '',
            `stato` VARCHAR(12) NOT NULL DEFAULT 'coda',
            `comando` CHAR(16) NOT NULL DEFAULT '',
            `versione_prima` VARCHAR(20) NOT NULL DEFAULT '',
            `versione_arrivo` VARCHAR(20) NOT NULL DEFAULT '',
            `versione_dopo` VARCHAR(20) NOT NULL DEFAULT '',
            `motivo` VARCHAR(255) NOT NULL DEFAULT '',
            `tentativi` INT NOT NULL DEFAULT 0,
            `inviato` DATETIME DEFAULT NULL,
            `aggiornato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), KEY `lancio` (`lancio`), KEY `stato` (`stato`, `id`), KEY `sito` (`sito`, `stato`)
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
            // 2.46.0: la scadenza dell'ampliamento dei siti (hc_scadenza_*()).
            'limite_scade' => 'DATE DEFAULT NULL',
            'limite_promemoria' => "VARCHAR(4) NOT NULL DEFAULT ''",
            // 2.62.0 (includes/organizza.php): il fuso del tecnico e la finestra di manutenzione per i siti nuovi.
            'fuso' => "VARCHAR(40) NOT NULL DEFAULT '" . 'Europe/Rome' . "'",
            'finestra_nuovi' => "VARCHAR(255) NOT NULL DEFAULT ''",
            // 2.67.0 (includes/tema.php): il tema della console scelto dal tecnico ('' = quello di partenza).
            'tema' => "VARCHAR(40) NOT NULL DEFAULT ''",
            // 2.71.0 (includes/licenza.php): la licenza dell'account (testo firmato), la data di emissione della più recente (niente
            // ritorno a una vecchia), l'esito dell'ultimo controllo (JSON), l'ultimo "Acquista o rinnova" o "Chiedi una prova".
            'licenza' => 'TEXT NULL',
            'licenza_emessa' => "VARCHAR(19) NOT NULL DEFAULT ''",
            'licenza_controllo' => 'TEXT NULL',
            'licenza_attesa' => 'DATETIME DEFAULT NULL',
            // 2.71.0: il marchio dell'agenzia per i clienti (con nome, email e logo di "Il tuo marchio"): colore e sito dell'assistenza.
            'marchio_colore' => "VARCHAR(7) NOT NULL DEFAULT ''",
            'marchio_sito' => "VARCHAR(255) NOT NULL DEFAULT ''",
        ],
        'hc_richieste' => [
            'rinnovo' => 'TINYINT NOT NULL DEFAULT 0',
            'scade_dato' => 'DATE DEFAULT NULL',
        ],
        // 2.53.1: "Aggiorna comunque" (il comando con forza, il lancio forzato e le sue righe).
        // 2.62.0: fuori_finestra = il comando salta la finestra di manutenzione ("Aggiorna comunque", "Ignora la finestra"); provato = l'ultima
        // chiamata diretta di un comando fermo per la finestra.
        'hc_comandi' => ['forza' => 'TINYINT NOT NULL DEFAULT 0', 'fuori_finestra' => 'TINYINT NOT NULL DEFAULT 0', 'provato' => 'DATETIME DEFAULT NULL'],
        'hc_lanci' => ['forzato' => 'TINYINT NOT NULL DEFAULT 0', 'tipo' => "VARCHAR(10) NOT NULL DEFAULT 'aggiorna'", 'fuori_finestra' => 'TINYINT NOT NULL DEFAULT 0'],
        'hc_lancio_siti' => ['forza' => 'TINYINT NOT NULL DEFAULT 0', 'byte_stima' => 'BIGINT NOT NULL DEFAULT 0', 'fuori_finestra' => 'TINYINT NOT NULL DEFAULT 0'],
        'hc_siti' => [
            'mensile_auto' => 'TINYINT NOT NULL DEFAULT 0',
            'mensile_email' => "VARCHAR(190) NOT NULL DEFAULT ''",
            'mensile_ultimo' => "VARCHAR(7) NOT NULL DEFAULT ''",
            // 2.60.0 (includes/salute.php): la copia settimanale, la scadenza del dominio, i tempi recenti e la velocità normale,
            // la crescita dello spazio, gli accessi da un indirizzo nuovo.
            'copia_auto' => 'TINYINT NOT NULL DEFAULT 0',
            'copia_auto_ultima' => 'DATETIME DEFAULT NULL',
            'dominio' => "VARCHAR(190) NOT NULL DEFAULT ''",
            'dominio_scade' => 'DATETIME DEFAULT NULL',
            'dominio_motivo' => "VARCHAR(190) NOT NULL DEFAULT ''",
            'dominio_controllato' => 'DATETIME DEFAULT NULL',
            'tempi' => 'TEXT NULL',
            'tempo_normale' => 'INT NOT NULL DEFAULT 0',
            'tempo_normale_calc' => 'DATETIME DEFAULT NULL',
            'lento' => "VARCHAR(10) NOT NULL DEFAULT ''",
            'pesi' => 'TEXT NULL',
            'ingressi_nuovi' => 'TEXT NULL',
            'ingressi_base' => 'TINYINT NOT NULL DEFAULT 0',
            // 2.62.0 (includes/organizza.php): le note del tecnico (mai al cliente) e la finestra di manutenzione (JSON, '' = sempre).
            'note' => 'TEXT NULL',
            'note_agg' => 'DATETIME DEFAULT NULL',
            'finestra' => "VARCHAR(255) NOT NULL DEFAULT ''",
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
    $s = (string)preg_replace('/[\x00-\x08\x0B-\x1F\x7F\x{200E}\x{200F}\x{202A}-\x{202E}\x{2028}\x{2029}\x{2066}-\x{2069}\x{10000}-\x{10FFFF}]/u', '', str_replace(["\r", "\n", "\t"], ' ', $s));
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
    db()->prepare('DELETE FROM ' . tbl('hc_richieste') . ' WHERE account_id = ?')->execute([$id]); // 2.45.0
    require_once __DIR__ . '/lanci.php'; // 2.53.0: i suoi aggiornamenti in blocco
    hc_lanci_togli_account($id);
    hc_organizza_togli_account($id); // 2.62.0: etichette e promemoria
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
    // 2.46.0: la scadenza dell'ampliamento dei siti si controlla anche qui, al volo (non dipende solo dal cron).
    $r = hc_scadenza_controlla($r);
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

function hc_manda(string $a, string $oggetto, string $titolo, string $corpoHtml, string $pulsante = '', string $link = '', string $rispondiA = '', string $rispondiNome = ''): bool {
    try {
        // 2.45.0: Reply-To facoltativo (la richiesta di più siti risponde al tecnico); moduli_intestazioni() scarta indirizzi non validi o con a capo.
        return posta_invia($a, $oggetto, moduli_email_html($titolo, $corpoHtml, $pulsante, $link, ['intestazione' => 'HUBBLE']), moduli_intestazioni($rispondiA, $rispondiNome), 'hubble');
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

/**
 * I siti che il tecnico può collegare. 2.71.0: il più alto fra il limite dato a mano dall'amministratore (hc_limite_mano(), con la
 * scadenza della 2.46.0) e quello della licenza dell'account (3 gratuiti + siti in più, solo con il blocco hubble_siti attivo:
 * hc_limite_licenza() in includes/licenza.php). Licenza scaduta: torna il limite a mano, e i siti oltre diventano ridotti.
 */
function hc_limite(array $a): int {
    $mano = hc_limite_mano($a);
    return function_exists('hc_limite_licenza') ? max($mano, hc_limite_licenza($a)) : $mano;
}

/** 2.71.0: il limite dato a mano dall'amministratore della console (hc_account.limite_siti, 3 di partenza). */
function hc_limite_mano(array $a): int {
    return max(0, (int)($a['limite_siti'] ?? HC_SITI_GRATIS));
}

function hc_messaggio_limite(array $a): string {
    $n = hc_limite($a);
    // 2.45.0: con il limite alzato dall'amministratore non sono più "gratuiti" ma i siti consentiti all'account.
    return 'Hai raggiunto i ' . $n . ($n <= HC_SITI_GRATIS ? ' siti gratuiti' : ' siti consentiti al tuo account') . '. Per collegarne un altro scollega prima uno dei tuoi siti, oppure chiedi più siti.';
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
    foreach (['hc_rapporti' => 'sito', 'hc_comandi' => 'sito', 'hc_accessi' => 'sito', 'hc_online_giorni' => 'sito', 'hc_tempi' => 'sito', 'hc_pesi' => 'sito', 'hc_ingressi' => 'sito'] as $t => $c) db()->prepare('DELETE FROM ' . tbl($t) . ' WHERE ' . $c . ' = ?')->execute([$id]);
    db()->prepare('DELETE FROM ' . tbl('hc_token') . ' WHERE scopo = \'invito\' AND dato LIKE ?')->execute(['{"sito":' . $id . ',%']);
    hc_organizza_togli_sito($id); // 2.62.0: etichette e promemoria del sito
    db()->prepare('DELETE FROM ' . tbl('hc_siti') . ' WHERE id = ?')->execute([$id]);
    hc_siti_completi_azzera(); // 2.46.0: il primo dei siti ridotti torna completo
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

/** 2.59.0: la parte "spazio" del rapporto (peso del database e dei file, quanto si può liberare), oppure null (siti prima della 2.59.0). */
function hc_spazio(array $s): ?array {
    $r = hc_rapporto($s);
    return is_array($r['spazio'] ?? null) ? $r['spazio'] : null;
}

/**
 * 3.11.0: la parte "moduli" del rapporto (i moduli personalizzati del sito, capitolo 97), oppure null: siti sotto la 3.11.0, che non la
 * mandano. {quanti, elenco: [{nome, etichetta, versione, fermo}], aggiorna_da_solo}. Già pulita da hc_moduli_pulisci() (includes/api.php).
 */
function hc_moduli(array $s): ?array {
    $r = hc_rapporto($s);
    $m = is_array($r['moduli'] ?? null) ? $r['moduli'] : null;
    if (!$m || !isset($m['quanti'])) return null;
    return ['quanti' => max(0, (int)$m['quanti']), 'elenco' => is_array($m['elenco'] ?? null) ? $m['elenco'] : [], 'aggiorna_da_solo' => !empty($m['aggiorna_da_solo'])];
}

/** 3.11.0: quanti moduli personalizzati ha il sito (0 anche per i siti che non lo dicono). */
function hc_moduli_quanti(array $s): int {
    $m = hc_moduli($s);
    return $m ? $m['quanti'] : 0;
}

/** 3.11.0: i moduli del sito tengono fermo l'aggiornamento automatico (e "Aggiorna ora")? Sì se ne ha e la spunta del sito è spenta. */
function hc_moduli_bloccano(array $s): bool {
    $m = hc_moduli($s);
    return $m !== null && $m['quanti'] > 0 && !$m['aggiorna_da_solo'];
}

/** 2.59.0: i byte che la pulizia sicura libera nel sito (0 se il sito non lo dice). */
function hc_liberabile(array $s): int {
    $sp = hc_spazio($s);
    return $sp ? (int)($sp['liberabile']['byte'] ?? 0) : 0;
}

/** 2.59.0: un peso in parole, come la pagina Pulizia dei siti: "12,3 MB", "640 KB", "512 byte". */
function hc_peso(int $b): string {
    if ($b >= 1073741824) return number_format($b / 1073741824, 1, ',', '.') . ' GB';
    if ($b >= 1048576) return number_format($b / 1048576, 1, ',', '.') . ' MB';
    if ($b >= 1024) return number_format($b / 1024, 0, ',', '.') . ' KB';
    return $b . ' byte';
}

/**
 * 2.60.0: perché "Fai una copia adesso" non si può mandare a questo sito ('' se si può): troppo vecchio (prima della 2.60.0) o versione
 * non nota. La stessa frase nel dettaglio, nella conferma delle copie in blocco e nel lancio.
 */
function hc_copia_no(array $s): string {
    $r = hc_rapporto($s);
    $v = (string)($r['versione'] ?? '') !== '' ? (string)$r['versione'] : (string)($s['versione'] ?? '');
    if (!hc_versione_valida($v)) return 'la versione del sito non è nota: aspetta il suo primo rapporto';
    if (version_compare($v, HC_COPIA_DA, '<')) return 'troppo vecchio: aggiornalo prima (ha la ' . $v . ', la copia da qui vuole almeno la ' . HC_COPIA_DA . ')';
    return '';
}

/**
 * 2.59.0: perché "Pulisci" non si può mandare a questo sito ('' se si può): troppo vecchio (prima della 2.59.0) o versione non nota.
 * La stessa frase nel dettaglio, nella conferma della pulizia in blocco e nel lancio.
 */
function hc_pulisci_no(array $s): string {
    $r = hc_rapporto($s);
    $v = (string)($r['versione'] ?? '') !== '' ? (string)$r['versione'] : (string)($s['versione'] ?? '');
    if (!hc_versione_valida($v)) return 'la versione del sito non è nota: aspetta il suo primo rapporto';
    if (version_compare($v, HC_PULISCI_DA, '<')) return 'il sito è troppo vecchio per la pulizia da qui (ha la ' . $v . ', serve almeno la ' . HC_PULISCI_DA . '): aggiornalo prima';
    return '';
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
 * 2.62.0: aggiorna, pulisci e copia fuori dalla finestra di manutenzione del sito (includes/organizza.php) non partono: il comando
 * resta con lo stato 'finestra' e motivo 'finestra' (con 'apre', quando si apre). $ignora ("Ignora la finestra", dopo la seconda
 * conferma) e $forza ("Aggiorna comunque") la saltano; un comando uguale già fermo per la finestra, con loro, parte adesso.
 */
function hc_comando(array $s, string $tipo, int $chi, bool $forza = false, bool $ignora = false): array {
    if (!isset(HC_TIPI_COMANDO[$tipo])) throw new RuntimeException('Comando non ammesso.');
    $forza = $forza && $tipo === 'aggiorna'; // 2.53.1: "Aggiorna comunque", solo per l'aggiornamento
    $salta = $forza || $ignora; // 2.62.0: salta la finestra
    hc_schema();
    // 2.59.0: "pulisci" solo ai siti che lo conoscono (un sito più vecchio risponderebbe "tipo non ammesso") e mai a un sito oltre il limite.
    if ($tipo === 'pulisci') {
        if (hc_sito_ridotto($s)) throw new RuntimeException('Il sito è oltre i siti consentiti al tuo account: chiedi il rinnovo per pulirlo da qui.');
        $m = hc_pulisci_no($s);
        if ($m !== '') throw new RuntimeException(ucfirst($m) . '.');
    }
    // 2.60.0: "copia" con le stesse regole: solo ai siti che la conoscono, mai a un sito oltre il limite.
    if ($tipo === 'copia') {
        if (hc_sito_ridotto($s)) throw new RuntimeException('Il sito è oltre i siti consentiti al tuo account: chiedi il rinnovo per fargli una copia da qui.');
        $m = hc_copia_no($s);
        if ($m !== '') throw new RuntimeException(ucfirst($m) . '.');
    }
    // Lo stesso comando già in attesa (o consegnato da meno di un'ora e non ancora eseguito): non se ne fa un altro.
    // 2.62.0: anche quello fermo per la finestra; ma con "Aggiorna comunque" o "Ignora la finestra" quello fermo parte adesso.
    $st = db()->prepare('SELECT id, stato FROM ' . tbl('hc_comandi') . ' WHERE sito = ? AND tipo = ? AND (stato IN (\'in_attesa\', \'finestra\') OR (stato = \'consegnato\' AND consegnato > DATE_SUB(NOW(), INTERVAL 1 HOUR))) LIMIT 1');
    $st->execute([(int)$s['id'], $tipo]);
    $riusa = '';
    if ($c = $st->fetch()) {
        if ($c['stato'] === 'finestra' && $salta) $riusa = (string)$c['id'];
        else throw new RuntimeException(match ($c['stato']) {
            'in_attesa' => 'Questo comando è già in attesa: il sito lo riceve con il prossimo rapporto.',
            'finestra' => 'Questo comando aspetta già la finestra di manutenzione del sito: parte da solo quando si apre' . (($ap = hc_sito_finestra_apre($s)) !== '' ? ', ' . $ap : '') . '.',
            default => 'Il sito ha già ricevuto questo comando da poco: aspetta il suo rapporto.',
        });
    }
    if ($riusa === '' && !sicurezza_limite('hubble-comando:' . (int)$s['id'], 12, 3600)) throw new RuntimeException('Troppi comandi per questo sito nell\'ultima ora. Riprova più tardi.');
    // 2.62.0: fuori dalla finestra di manutenzione il comando aspetta (nessuna chiamata adesso).
    if ($riusa === '' && !$salta && hc_finestra_aspetta($s, $tipo)) {
        $id = bin2hex(random_bytes(8));
        db()->prepare('INSERT INTO ' . tbl('hc_comandi') . ' (id, sito, tipo, stato, chi, creato, forza) VALUES (?, ?, ?, \'finestra\', ?, NOW(), 0)')->execute([$id, (int)$s['id'], $tipo, $chi]);
        return ['id' => $id, 'diretto' => false, 'motivo' => 'finestra', 'apre' => hc_sito_finestra_apre($s)];
    }
    if ($riusa !== '') {
        $id = $riusa;
        db()->prepare('UPDATE ' . tbl('hc_comandi') . ' SET stato = \'in_attesa\', fuori_finestra = 1, forza = ?, chi = ? WHERE id = ? AND stato = \'finestra\'')->execute([$forza ? 1 : 0, $chi, $id]);
    } else {
        $id = bin2hex(random_bytes(8));
        db()->prepare('INSERT INTO ' . tbl('hc_comandi') . ' (id, sito, tipo, stato, chi, creato, forza, fuori_finestra) VALUES (?, ?, ?, \'in_attesa\', ?, NOW(), ?, ?)')->execute([$id, (int)$s['id'], $tipo, $chi, $forza ? 1 : 0, $salta && in_array($tipo, HC_FINESTRA_TIPI, true) ? 1 : 0]);
    }
    $r = hc_comando_diretto($s, $id, $tipo, $forza);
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
function hc_comando_diretto(array $s, string $id, string $tipo, bool $forza = false): array {
    $segreto = hc_decifra((string)$s['segreto']);
    if ($segreto === '') return ['codice' => 0, 'corpo' => '', 'ms' => 0, 'errore' => 'il segreto del sito non si legge (console spostata?)'];
    // 2.53.1: "forza" dentro il corpo, quindi dentro la firma HMAC (mai in un'intestazione o nell'indirizzo).
    $corpo = json_encode(['id' => $id, 'tipo' => $tipo] + ($forza ? ['forza' => true] : []), JSON_UNESCAPED_SLASHES);
    $tempo = (string)time();
    return hc_http('POST', rtrim((string)$s['sito_url'], '/') . '/api/hubble.php?azione=comando', $corpo, [
        'Content-Type: application/json; charset=utf-8', 'X-Hubble-Sito: ' . $s['sito_id'], 'X-Hubble-Tempo: ' . $tempo, 'X-Hubble-Firma: ' . hc_firma($segreto, $tempo, $corpo),
    ], 6, 4096);
}

/**
 * I comandi in attesa per un sito, segnati consegnati "nel rapporto".
 * 2.53.1: un comando forzato porta "forza": true e la sua firma con il segreto del sito (HMAC-SHA256 di "forza.<id>.<tipo>",
 * protocollo HUBBLE1 punto 5): la risposta al rapporto non è firmata come le chiamate, e il sito accetta "forza" solo con questa firma.
 */
function hc_comandi_da_consegnare(int $sito): array {
    hc_schema();
    // 2.62.0: anche i comandi fermi per la finestra, ma aggiorna, pulisci e copia solo con la finestra del sito aperta (o fuori_finestra);
    // un comando in attesa che trova la finestra chiusa diventa 'finestra' e parte quando si apre (hc_finestre_giro()).
    $st = db()->prepare('SELECT id, tipo, forza, stato, fuori_finestra FROM ' . tbl('hc_comandi') . ' WHERE sito = ? AND stato IN (\'in_attesa\', \'finestra\') ORDER BY creato LIMIT 10');
    $st->execute([$sito]);
    $out = [];
    $segreto = null;
    $aperta = null;
    $up = db()->prepare('UPDATE ' . tbl('hc_comandi') . ' SET stato = \'consegnato\', consegnato = NOW(), via = \'rapporto\' WHERE id = ? AND stato IN (\'in_attesa\', \'finestra\')');
    $ferma = db()->prepare('UPDATE ' . tbl('hc_comandi') . ' SET stato = \'finestra\' WHERE id = ? AND stato = \'in_attesa\'');
    foreach ($st->fetchAll() as $c) {
        if (in_array($c['tipo'], HC_FINESTRA_TIPI, true) && !(int)$c['fuori_finestra']) {
            if ($aperta === null) { $x = hc_sito($sito); $aperta = $x ? hc_sito_in_finestra($x) : true; }
            if (!$aperta) { if ($c['stato'] === 'in_attesa') $ferma->execute([$c['id']]); continue; }
        }
        $up->execute([$c['id']]);
        if ($up->rowCount() !== 1) continue;
        $cmd = ['id' => (string)$c['id'], 'tipo' => (string)$c['tipo']];
        if ((int)$c['forza'] && $c['tipo'] === 'aggiorna') {
            if ($segreto === null) { $x = hc_sito($sito); $segreto = $x ? hc_decifra((string)$x['segreto']) : ''; }
            if ($segreto !== '') $cmd += ['forza' => true, 'firma' => 'sha256=' . hash_hmac('sha256', 'forza.' . $cmd['id'] . '.' . $cmd['tipo'], $segreto)];
        }
        $out[] = $cmd;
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
    // 2.71.0: con il marchio dell'agenzia attivo l'invito arriva dall'agenzia (nome, logo, colore, risposta all'assistenza), senza Hubble.
    $ag = function_exists('hc_agenzia_email') ? hc_agenzia_email($tecnico) : null;
    if ($ag) {
        $m = hc_marchio($tecnico);
        $ok = false;
        try {
            $ok = posta_invia($email, $ag['nome'] . ' ti invita a vedere ' . hc_testo((string)$s['nome'], 80), moduli_email_html('Un invito da ' . $ag['nome'],
                '<p>' . h($ag['nome']) . ' segue il tuo sito <b>' . h((string)$s['nome']) . '</b> e ti invita a vederne lo stato: aggiornamenti, sicurezza, statistiche e motori di ricerca. Vedrai solo questo sito, senza poter cambiare niente.</p>'
                . '<p>Il link vale ' . HC_GIORNI_INVITO . ' giorni. Se non conosci chi ti ha scritto, ignora questa email.</p>', 'Apri l\'invito', hc_url('/hubble/invito/?t=' . $t),
                ['intestazione' => $ag['intestazione'], 'firma' => $ag['firma']] + ($ag['colore'] !== '' ? ['colore' => $ag['colore']] : [])),
                hc_agenzia_from($ag['nome']) . moduli_intestazioni($ag['rispondi'], $ag['nome']), 'hubble');
        } catch (Throwable $e) { error_log('hubble: invito con il marchio: ' . $e->getMessage()); }
        if (!$ok) throw new RuntimeException('L\'invito è pronto ma l\'email non è partita: riprova fra poco.');
        return;
    }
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
    $st = db()->prepare('SELECT a.id, a.email, a.nome, a.ruolo, a.stato, a.totp_attivo, a.limite_siti, a.limite_scade, a.licenza, a.licenza_controllo, a.creato, a.ultimo_accesso, (SELECT COUNT(*) FROM ' . tbl('hc_siti') . ' s WHERE s.tecnico_id = a.id) AS siti
        FROM ' . tbl('hc_account') . ' a' . $w . ' ORDER BY a.id DESC LIMIT ' . max(1, min(5000, $limite)));
    $st->execute($p);
    return $st->fetchAll();
}

// ------------------------------------------------------------
// Più siti (2.45.0): la richiesta del tecnico e i siti consentiti dall'amministratore
// ------------------------------------------------------------

const HC_TIPI_RICHIESTA = ['agenzia' => 'Agenzia', 'freelance' => 'Freelance', 'azienda' => 'Azienda con più siti', 'altro' => 'Altro'];
const HC_STATI_RICHIESTA = ['aperta' => 'Aperta', 'accolta' => 'Accolta', 'chiusa' => 'Chiusa senza alzare'];
const HC_RICHIESTA_MIN = 4;
const HC_RICHIESTA_MAX = 500;
const HC_RICHIESTA_TESTO = 1000;
const HC_LIMITE_MAX = 500;         // i siti consentiti che l'amministratore può dare a un account

/** La richiesta aperta di un account, oppure null. */
function hc_richiesta_aperta(int $account): ?array {
    hc_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('hc_richieste') . ' WHERE account_id = ? AND stato = \'aperta\' ORDER BY id DESC LIMIT 1');
    $st->execute([$account]);
    return $st->fetch() ?: null;
}

/**
 * Un tecnico chiede più siti. Controlla i campi (lancia RuntimeException con il motivo in parole semplici), salva la richiesta, manda
 * l'avviso all'indirizzo di notifica del sito della console (Reply-To il tecnico) e la conferma al tecnico. Ritorna l'id.
 * Nome ed email si prendono dall'account, mai dal modulo.
 */
function hc_richiesta_crea(array $a, string $quanti, string $tipo, string $messaggio, string $telefono): int {
    hc_schema();
    if (($a['ruolo'] ?? '') !== 'tecnico') throw new RuntimeException('Più siti li chiede l\'account del tecnico: il tuo è un account da cliente, in sola lettura.');
    if ($ap = hc_richiesta_aperta((int)$a['id'])) throw new RuntimeException('La tua richiesta è arrivata il ' . date('d/m/Y', strtotime((string)$ap['creata'])) . ': ti rispondiamo per email.');
    // 2.46.0: nei 30 giorni prima della scadenza dell'ampliamento la richiesta è un rinnovo, anche con una richiesta già accolta,
    // e può chiedere lo stesso numero di siti di adesso.
    $scad = hc_scadenza_stato($a);
    $rinnovo = $scad !== null && $scad['rinnovabile'];
    $quanti = trim($quanti);
    if (!preg_match('/^\d{1,4}$/', $quanti) || (int)$quanti < HC_RICHIESTA_MIN || (int)$quanti > HC_RICHIESTA_MAX) throw new RuntimeException('Scrivi quanti siti ti servono in tutto: un numero da ' . HC_RICHIESTA_MIN . ' a ' . HC_RICHIESTA_MAX . '.');
    if ($rinnovo && (int)$quanti < hc_limite($a)) throw new RuntimeException('Per il rinnovo scrivi almeno i siti che puoi collegare adesso (' . hc_limite($a) . '), oppure di più.');
    if (!$rinnovo && (int)$quanti <= hc_limite($a)) throw new RuntimeException('Il tuo account collega già ' . hc_limite($a) . ' siti: scrivi un numero più alto.');
    if (!isset(HC_TIPI_RICHIESTA[$tipo])) throw new RuntimeException('Scegli per che tipo di lavoro ti servono i siti.');
    // Il messaggio: a capo ammessi (si mostrano come testo), niente caratteri di controllo né a 4 byte.
    $messaggio = mb_convert_encoding($messaggio, 'UTF-8', 'UTF-8');
    $messaggio = trim((string)preg_replace('/[\x00-\x09\x0B-\x1F\x7F\x{2028}\x{2029}\x{10000}-\x{10FFFF}]/u', '', str_replace("\r", '', $messaggio)));
    if (mb_strlen($messaggio) > HC_RICHIESTA_TESTO) throw new RuntimeException('Il messaggio è troppo lungo: al massimo ' . HC_RICHIESTA_TESTO . ' caratteri.');
    $telefono = trim($telefono);
    if ($telefono !== '' && !preg_match('/^\+?[0-9 .()\/-]{6,30}$/', $telefono)) throw new RuntimeException('Il telefono può contenere solo numeri, spazi e il + davanti. Se preferisci, lascialo vuoto.');
    if (!sicurezza_limite('hubble-richiesta:' . (int)$a['id'], 5, 86400) || !sicurezza_limite('hubble-richiesta-ip:' . sicurezza_ip(), 10, 86400)) throw new RuntimeException('Troppe richieste oggi. Riprova domani.');
    $db = db();
    $db->beginTransaction();
    try {
        // Due invii nello stesso istante: la riga dell'account fa da semaforo, ne passa uno.
        $db->prepare('SELECT id FROM ' . tbl('hc_account') . ' WHERE id = ? FOR UPDATE')->execute([(int)$a['id']]);
        $c = $db->prepare('SELECT COUNT(*) FROM ' . tbl('hc_richieste') . ' WHERE account_id = ? AND stato = \'aperta\'');
        $c->execute([(int)$a['id']]);
        if ((int)$c->fetchColumn() > 0) { $db->rollBack(); throw new RuntimeException('La tua richiesta è già arrivata: ti rispondiamo per email.'); }
        $db->prepare('INSERT INTO ' . tbl('hc_richieste') . ' (account_id, quanti, tipo, messaggio, telefono, stato, creata, rinnovo) VALUES (?, ?, ?, ?, ?, \'aperta\', NOW(), ?)')
            ->execute([(int)$a['id'], (int)$quanti, $tipo, $messaggio, $telefono, $rinnovo ? 1 : 0]);
        $id = (int)$db->lastInsertId();
        $db->commit();
    } catch (RuntimeException $e) {
        throw $e;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
    $nome = hc_testo((string)$a['nome'], 120); $email = (string)$a['email'];
    $righe = '<ul><li><b>Tecnico</b>: ' . h($nome) . ' (' . h($email) . ')</li><li><b>Siti che servono</b>: ' . (int)$quanti . ' (oggi ne può collegare ' . hc_limite($a) . ', ne ha ' . hc_conta_siti((int)$a['id']) . ')</li>'
        . ($rinnovo ? '<li><b>Rinnovo</b>: l\'ampliamento di oggi scade il ' . h(hc_data_it($scad['data'])) . '</li>' : '')
        . '<li><b>Tipo di lavoro</b>: ' . h(HC_TIPI_RICHIESTA[$tipo]) . '</li>' . ($telefono !== '' ? '<li><b>Telefono</b>: ' . h($telefono) . '</li>' : '') . '</ul>'
        . ($messaggio !== '' ? '<p><b>Messaggio</b>:</p><p>' . nl2br(h($messaggio)) . '</p>' : '');
    $notifica = function_exists('posta_notifica_email') ? posta_notifica_email() : '';
    if ($notifica !== '' && hc_email_valida($notifica)) {
        hc_manda($notifica, 'Hubble: ' . $nome . ($rinnovo ? ' chiede il rinnovo, ' : ' chiede ') . (int)$quanti . ' siti', $rinnovo ? 'Una richiesta di rinnovo' : 'Una richiesta di più siti',
            '<p>Un tecnico della console Hubble chiede di collegare più siti.</p>' . $righe
            . '<p>Per accoglierla, nel pannello del sito apri Hubble e alza i "Siti consentiti" sulla riga del tecnico: la richiesta passa ad Accolta e al tecnico scriviamo noi. Rispondendo a questa email scrivi direttamente al tecnico.</p>',
            'Apri il pannello', rtrim(cms_url_pannello(), '/') . '/addon-pagina.php?a=hubble&p=console#hc-richieste', $email, $nome);
    }
    hc_manda($email, 'Abbiamo ricevuto la tua richiesta di più siti', 'Richiesta ricevuta',
        '<p>Ciao ' . h($nome) . ', abbiamo ricevuto la tua richiesta di collegare più siti a Hubble. Ti rispondiamo per email; quando il tuo account potrà collegare più siti te lo scriviamo.</p>' . $righe,
        'Vai ai tuoi siti', hc_url('/hubble/'));
    sicurezza_log('impostazioni', 'hubble', 0, 'hubble: l\'account ' . (int)$a['id'] . ($rinnovo ? ' chiede il rinnovo, ' : ' chiede ') . (int)$quanti . ' siti');
    return $id;
}

/** Le richieste per il pannello: prima le aperte, poi le altre più recenti. */
function hc_richieste(int $limite = 200): array {
    hc_schema();
    return db()->query('SELECT r.*, a.nome, a.email, a.limite_siti, a.limite_scade, (SELECT COUNT(*) FROM ' . tbl('hc_siti') . ' s WHERE s.tecnico_id = r.account_id) AS siti
        FROM ' . tbl('hc_richieste') . ' r JOIN ' . tbl('hc_account') . ' a ON a.id = r.account_id
        ORDER BY (r.stato = \'aperta\') DESC, r.creata DESC, r.id DESC LIMIT ' . max(1, min(1000, $limite)))->fetchAll();
}

/**
 * L'amministratore cambia i siti consentiti di un account e, dalla 2.46.0, la scadenza dell'ampliamento ($scade: AAAA-MM-GG oppure
 * vuota = senza scadenza). La scadenza vale solo sopra i siti gratuiti: con il limite a HC_SITI_GRATIS (o meno) si svuota e
 * 'scade_ignorata' dice se ne era stata scritta una. Una data passata o non valida si rifiuta (RuntimeException).
 * Se il limite sale, o se una richiesta di rinnovo riceve una scadenza nuova, la richiesta aperta passa ad "accolta"; al tecnico
 * scriviamo quando il limite sale o quando cambia la scadenza di un ampliamento.
 * Ritorna ['prima', 'dopo', 'accolta', 'email', 'scade' (AAAA-MM-GG o null), 'scade_ignorata'].
 */
function hc_limite_imposta(int $id, int $n, string $chi = '', string $scade = ''): array {
    hc_schema();
    $a = hc_account($id);
    if (!$a) throw new RuntimeException('Account non trovato.');
    if ($a['ruolo'] !== 'tecnico') throw new RuntimeException('I siti consentiti valgono per gli account da tecnico.');
    if ($n < 1 || $n > HC_LIMITE_MAX) throw new RuntimeException('I siti consentiti vanno da 1 a ' . HC_LIMITE_MAX . '.');
    $a = hc_scadenza_controlla($a);
    $scade = trim($scade);
    $ignorata = false;
    if ($n <= HC_SITI_GRATIS) { $ignorata = $scade !== ''; $scade = null; }
    elseif ($scade === '') $scade = null;
    else $scade = hc_scadenza_valida($scade);
    $prima = hc_limite_mano($a); // 2.71.0: si confronta con il limite a mano (la licenza ha il suo)
    $primaScade = $a['limite_scade'] ? substr((string)$a['limite_scade'], 0, 10) : null;
    $cambiata = $primaScade !== $scade;
    db()->prepare('UPDATE ' . tbl('hc_account') . ' SET limite_siti = ?, limite_scade = ?, limite_promemoria = IF(?, \'\', limite_promemoria) WHERE id = ?')
        ->execute([$n, $scade, $cambiata ? 1 : 0, $id]);
    hc_siti_completi_azzera();
    $accolta = false; $email = false;
    $ap = hc_richiesta_aperta($id);
    if ($ap && ($n > $prima || (!empty($ap['rinnovo']) && $cambiata && $n >= $prima && $n > HC_SITI_GRATIS))) {
        $st = db()->prepare('UPDATE ' . tbl('hc_richieste') . ' SET stato = \'accolta\', chiusa = NOW(), limite_dato = ?, scade_dato = ?, chi = ? WHERE account_id = ? AND stato = \'aperta\'');
        $st->execute([$n, $scade, mb_substr($chi, 0, 120), $id]);
        $accolta = $st->rowCount() > 0;
    }
    if ($n > $prima || ($n > HC_SITI_GRATIS && $cambiata)) {
        $quando = $scade !== null ? ', fino al <b>' . h(hc_data_it($scade)) . '</b> compreso. Qualche giorno prima della scadenza ti scriviamo per ricordartelo, e dalla console puoi chiedere il rinnovo' : ', senza scadenza';
        $email = hc_manda((string)$a['email'], 'Ora puoi collegare fino a ' . $n . ' siti a Hubble' . ($scade !== null ? ', fino al ' . hc_data_it($scade) : ''), 'Più siti per te',
            '<p>Ciao ' . h((string)$a['nome']) . ', il tuo account Hubble ora può collegare fino a <b>' . $n . ' siti</b>' . $quando . '. Per collegarne uno nuovo apri la console e premi "Aggiungi un sito".</p>',
            'Collega un sito', hc_url('/hubble/siti/'));
    }
    sicurezza_log('impostazioni', $chi !== '' ? $chi : 'hubble', 0, 'hubble: siti consentiti dell\'account ' . $id . ' da ' . $prima . ' a ' . $n
        . ($cambiata ? ($scade !== null ? ', scadenza ' . $scade : ', senza scadenza') : '') . ($accolta ? ' (richiesta accolta)' : ''));
    return ['prima' => $prima, 'dopo' => $n, 'accolta' => $accolta, 'email' => $email, 'scade' => $scade, 'scade_ignorata' => $ignorata];
}

/** "Chiudi senza alzare": la richiesta aperta si chiude, il limite resta com'è. Niente email (la risposta, se serve, la scrive l'amministratore). */
function hc_richiesta_chiudi(int $id, string $chi = ''): bool {
    hc_schema();
    $st = db()->prepare('UPDATE ' . tbl('hc_richieste') . ' SET stato = \'chiusa\', chiusa = NOW(), chi = ? WHERE id = ? AND stato = \'aperta\'');
    $st->execute([mb_substr($chi, 0, 120), $id]);
    if ($st->rowCount()) sicurezza_log('impostazioni', $chi !== '' ? $chi : 'hubble', 0, 'hubble: richiesta di più siti ' . $id . ' chiusa senza alzare il limite');
    return $st->rowCount() > 0;
}

// ------------------------------------------------------------
// La scadenza dell'ampliamento (2.46.0): i siti consentiti sopra i gratuiti possono avere una data di scadenza.
// La data è l'ultimo giorno valido (compreso), nel fuso del sito (date_default_timezone_set in includes/config.php).
// Dal giorno dopo il limite torna a HC_SITI_GRATIS: i siti già collegati restano e sono controllati, ma non se ne aggiungono altri.
// La scadenza si applica al volo (hc_scadenza_controlla() quando si legge la sessione, nel pannello e nella registrazione via api)
// e dal cron quotidiano (hc_scadenze_giro()), con una UPDATE condizionata: l'evento e le email partono una volta sola.
// ------------------------------------------------------------

const HC_GIORNI_RINNOVO = 30;      // nei 30 giorni prima della scadenza il tecnico può chiedere il rinnovo
const HC_ANNI_SCADENZA = 10;       // la scadenza più lontana che si può scrivere
const HC_PROMEMORIA = ['' => 0, '30' => 1, '7' => 2, '1' => 3]; // i promemoria al tecnico, in ordine

function hc_oggi(): string {
    return date('Y-m-d');
}

/** I giorni da oggi a una data AAAA-MM-GG (negativi se è passata), nel fuso del sito. */
function hc_giorni_a(string $data): int {
    $d = (new DateTimeImmutable(hc_oggi()))->diff(new DateTimeImmutable(substr($data, 0, 10)));
    return $d->invert ? -(int)$d->days : (int)$d->days;
}

/** AAAA-MM-GG come gg/mm/aaaa. */
function hc_data_it(string $data): string {
    $p = explode('-', substr($data, 0, 10));
    return count($p) === 3 ? $p[2] . '/' . $p[1] . '/' . $p[0] : $data;
}

/** Una scadenza scritta dall'amministratore: AAAA-MM-GG vera, da oggi a HC_ANNI_SCADENZA anni. Ritorna la data, o lancia il motivo. */
function hc_scadenza_valida(string $s): string {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) throw new RuntimeException('La data di scadenza non è valida: sceglila dal calendario del campo "Scade il" (giorno, mese e anno), oppure lascia il campo vuoto per un ampliamento senza scadenza.');
    if ($s < hc_oggi()) throw new RuntimeException('La data di scadenza ' . hc_data_it($s) . ' è già passata: scegli oggi o un giorno dopo.');
    if ($s > date('Y-m-d', strtotime('+' . HC_ANNI_SCADENZA . ' years'))) throw new RuntimeException('La data di scadenza è troppo lontana: al massimo fra ' . HC_ANNI_SCADENZA . ' anni. Per un ampliamento senza scadenza lascia il campo vuoto.');
    return $s;
}

/**
 * La scadenza dell'ampliamento di un account da tecnico, per la striscia del portale e il pannello; null se non c'è.
 * ['data', 'giorni', 'livello' (normale, giallo, rosso), 'parola', 'testo', 'rinnovabile', 'limite'].
 */
function hc_scadenza_stato(array $a): ?array {
    if (($a['ruolo'] ?? '') !== 'tecnico' || empty($a['limite_scade']) || hc_limite_mano($a) <= HC_SITI_GRATIS) return null;
    $data = substr((string)$a['limite_scade'], 0, 10);
    $g = hc_giorni_a($data);
    if ($g < 0) return null;
    $lim = hc_limite_mano($a); // 2.71.0: la scadenza è quella dell'ampliamento dato a mano
    $dopo = max(HC_SITI_GRATIS, function_exists('hc_limite_licenza') ? hc_limite_licenza($a) : 0); // quanti dopo la scadenza (la licenza resta)
    $livello = $g > 30 ? 'normale' : ($g > 7 ? 'giallo' : 'rosso');
    $parola = $g === 0 ? 'Ultimo giorno' : ($livello === 'rosso' ? 'Scade fra pochissimo' : ($livello === 'giallo' ? 'Scade presto' : 'Ampliamento attivo'));
    $dentro = '(fino a ' . $lim . ' siti, scade il ' . hc_data_it($data) . ')';
    $testo = $g === 0 ? 'Scade oggi l\'ampliamento dei siti ' . $dentro . ': da domani puoi collegarne ' . $dopo . '.'
        : ($g === 1 ? 'Manca 1 giorno' : 'Mancano ' . $g . ' giorni') . ' alla scadenza dell\'ampliamento dei siti ' . $dentro . '.';
    return ['data' => $data, 'giorni' => $g, 'livello' => $livello, 'parola' => $parola, 'testo' => $testo, 'rinnovabile' => $g <= HC_GIORNI_RINNOVO, 'limite' => $lim];
}

/** Il messaggio di chi ha più siti collegati di quelli che può avere (dopo una scadenza, o un limite abbassato). */
function hc_messaggio_oltre(array $a, int $siti): string {
    $lim = hc_limite($a);
    return 'Hai ' . $siti . ' siti collegati e ne puoi avere ' . $lim . ': quelli già collegati restano collegati, per aggiungerne altri chiedi il rinnovo. Restano completi '
        . ($lim === 1 ? 'il sito collegato per primo' : 'i ' . $lim . ' siti collegati per primi') . '; degli altri vedi solo nome e indirizzo finché non rinnovi.';
}

/** Se la scadenza dell'account è passata la applica (una volta sola) e ritorna la riga aggiornata; altrimenti la riga com'è. */
function hc_scadenza_controlla(array $a): array {
    if (empty($a['limite_scade']) || empty($a['id'])) return $a;
    if (substr((string)$a['limite_scade'], 0, 10) >= hc_oggi()) return $a;
    try {
        hc_scadenza_applica($a);
    } catch (Throwable $e) { error_log('hubble: scadenza dell\'account ' . (int)$a['id'] . ': ' . $e->getMessage()); }
    $a['limite_siti'] = HC_SITI_GRATIS; $a['limite_scade'] = null; $a['limite_promemoria'] = '';
    return $a;
}

/**
 * Applica la scadenza passata: limite a HC_SITI_GRATIS, scadenza e promemoria vuoti. La UPDATE è condizionata alla stessa scadenza:
 * se due richieste arrivano insieme, una sola registra l'evento e manda le email ("È scaduto" al tecnico, avviso all'amministratore).
 */
function hc_scadenza_applica(array $a): bool {
    $data = substr((string)$a['limite_scade'], 0, 10);
    $st = db()->prepare('UPDATE ' . tbl('hc_account') . ' SET limite_siti = ?, limite_scade = NULL, limite_promemoria = \'\' WHERE id = ? AND limite_scade = ? AND limite_scade < ?');
    $st->execute([HC_SITI_GRATIS, (int)$a['id'], $data, hc_oggi()]);
    if ($st->rowCount() !== 1) return false;
    hc_siti_completi_azzera();
    $prima = (int)($a['limite_siti'] ?? 0);
    $siti = hc_conta_siti((int)$a['id']);
    sicurezza_log('impostazioni', 'hubble', 0, 'hubble: scaduto l\'ampliamento dell\'account ' . (int)$a['id'] . ' (' . $prima . ' siti fino al ' . $data . '): ora ' . HC_SITI_GRATIS . ', siti collegati ' . $siti);
    $nome = hc_testo((string)($a['nome'] ?? ''), 120);
    $oltre = $siti > HC_SITI_GRATIS ? '<p>Hai ' . $siti . ' siti collegati: restano tutti collegati. Restano completi i ' . HC_SITI_GRATIS . ' siti collegati per primi; degli altri nella console vedi solo nome e indirizzo, senza controlli né avvisi, finché non rinnovi. Per aggiungere siti devi tornare sotto i ' . HC_SITI_GRATIS . ' oppure chiedere il rinnovo.</p>' : '';
    if (($a['stato'] ?? '') === 'attivo') {
        hc_manda((string)$a['email'], 'È scaduto l\'ampliamento dei tuoi siti in Hubble', 'Ampliamento scaduto',
            '<p>Ciao ' . h($nome) . ', l\'ampliamento del tuo account Hubble (fino a ' . $prima . ' siti) è scaduto il ' . h(hc_data_it($data)) . '. Da oggi puoi collegare fino a ' . HC_SITI_GRATIS . ' siti gratuiti.</p>' . $oltre
            . '<p>Se ti servono ancora più siti, chiedi il rinnovo dalla console.</p>', 'Chiedi il rinnovo', hc_url('/hubble/piu-siti/?quanti=' . $prima));
    }
    hc_avvisa_admin_scadenza($a, 'Hubble: è scaduto l\'ampliamento di ' . $nome, 'Ampliamento scaduto',
        '<p>L\'ampliamento di <b>' . h($nome) . '</b> (' . h((string)$a['email']) . ') è scaduto il ' . h(hc_data_it($data)) . ': poteva collegare ' . $prima . ' siti, ora ' . HC_SITI_GRATIS . '. Siti collegati adesso: ' . $siti . ' (restano collegati; oltre i primi ' . HC_SITI_GRATIS . ' solo nome e indirizzo).</p>');
    return true;
}

/** L'avviso all'indirizzo di notifica del sito della console (come le richieste di più siti), con Reply-To il tecnico. */
function hc_avvisa_admin_scadenza(array $a, string $oggetto, string $titolo, string $corpo): bool {
    $notifica = function_exists('posta_notifica_email') ? posta_notifica_email() : '';
    if ($notifica === '' || !hc_email_valida($notifica)) return false;
    return hc_manda($notifica, $oggetto, $titolo, $corpo . '<p>Per cambiare la scadenza, nel pannello del sito apri Hubble: nella riga del tecnico ci sono "Siti consentiti" e "Scade il".</p>',
        'Apri il pannello', rtrim(cms_url_pannello(), '/') . '/addon-pagina.php?a=hubble&p=console#hc-account', (string)$a['email'], hc_testo((string)($a['nome'] ?? ''), 120));
}

/**
 * Il promemoria dovuto a un account con la scadenza fra 0 e 30 giorni: uno solo per volta, il più vicino alla scadenza (se il cron salta
 * il giorno dei 7, parte appena possibile; se salta dai 30 all'ultimo giorno, parte solo quello di 1). Il passo si segna prima di mandare,
 * con una UPDATE condizionata: anche due giri insieme ne mandano uno. All'amministratore la prima volta che si scende a 7 giorni o meno.
 */
function hc_promemoria_manda(array $a): string {
    $stato = hc_scadenza_stato($a);
    if (!$stato) return '';
    $g = $stato['giorni'];
    $dovuto = $g <= 1 ? '1' : ($g <= 7 ? '7' : ($g <= 30 ? '30' : ''));
    $fatto = (string)($a['limite_promemoria'] ?? '');
    if ($dovuto === '' || (HC_PROMEMORIA[$dovuto] ?? 0) <= (HC_PROMEMORIA[$fatto] ?? 0)) return '';
    $st = db()->prepare('UPDATE ' . tbl('hc_account') . ' SET limite_promemoria = ? WHERE id = ? AND limite_promemoria = ? AND limite_scade = ?');
    $st->execute([$dovuto, (int)$a['id'], $fatto, $stato['data']]);
    if ($st->rowCount() !== 1) return '';
    $nome = hc_testo((string)($a['nome'] ?? ''), 120);
    $fra = $g === 0 ? 'Oggi' : ($g === 1 ? 'Fra 1 giorno' : 'Fra ' . $g . ' giorni');
    if (($a['stato'] ?? '') === 'attivo') {
        hc_manda((string)$a['email'], $fra . ' scade l\'ampliamento dei tuoi siti in Hubble', $g === 0 ? 'Ultimo giorno dell\'ampliamento' : 'L\'ampliamento sta per scadere',
            '<p>Ciao ' . h($nome) . ', il tuo account Hubble può collegare fino a <b>' . $stato['limite'] . ' siti</b> fino al <b>' . h(hc_data_it($stato['data'])) . '</b> compreso'
            . ($g === 0 ? ': oggi è l\'ultimo giorno.' : '.') . ' Dopo la scadenza puoi collegarne ' . HC_SITI_GRATIS . ': i siti già collegati restano collegati, ma solo i ' . HC_SITI_GRATIS . ' collegati per primi restano completi; degli altri vedrai solo nome e indirizzo, e non potrai aggiungerne altri.</p>'
            . '<p>Per continuare con ' . $stato['limite'] . ' siti, o di più, chiedi il rinnovo dalla console.</p>', 'Chiedi il rinnovo', hc_url('/hubble/piu-siti/?quanti=' . $stato['limite']));
    }
    if (HC_PROMEMORIA[$dovuto] >= 2 && (HC_PROMEMORIA[$fatto] ?? 0) < 2) {
        hc_avvisa_admin_scadenza($a, 'Hubble: ' . mb_strtolower($fra) . ' scade l\'ampliamento di ' . $nome, 'Un ampliamento sta per scadere',
            '<p>L\'ampliamento di <b>' . h($nome) . '</b> (' . h((string)$a['email']) . ') scade il ' . h(hc_data_it($stato['data'])) . ': può collegare ' . $stato['limite'] . ' siti, ne ha ' . hc_conta_siti((int)$a['id']) . '. Dopo la scadenza torna a ' . HC_SITI_GRATIS . '.</p>');
    }
    sicurezza_log('impostazioni', 'hubble', 0, 'hubble: promemoria della scadenza (' . $dovuto . ') all\'account ' . (int)$a['id']);
    return $dovuto;
}

/** Applica tutte le scadenze passate (il cron e il pannello prima di mostrare gli account). Ritorna quante. */
function hc_scadenze_applica_scadute(): int {
    hc_schema();
    $n = 0;
    $st = db()->prepare('SELECT * FROM ' . tbl('hc_account') . ' WHERE limite_scade IS NOT NULL AND limite_scade < ?');
    $st->execute([hc_oggi()]);
    foreach ($st->fetchAll() as $a) {
        try { if (hc_scadenza_applica($a)) $n++; } catch (Throwable $e) { error_log('hubble: scadenza ' . (int)$a['id'] . ': ' . $e->getMessage()); }
    }
    return $n;
}

/** Il giro quotidiano delle scadenze: prima le scadute (si applicano), poi i promemoria. Ritorna il riassunto per il registro del cron. */
function hc_scadenze_giro(): string {
    hc_schema();
    $scadute = hc_scadenze_applica_scadute(); $promemoria = 0;
    $st = db()->prepare('SELECT * FROM ' . tbl('hc_account') . ' WHERE limite_scade IS NOT NULL AND limite_scade >= ? AND limite_scade <= ?');
    $st->execute([hc_oggi(), date('Y-m-d', strtotime(hc_oggi() . ' +' . HC_GIORNI_RINNOVO . ' days'))]);
    foreach ($st->fetchAll() as $a) {
        try { if (hc_promemoria_manda($a) !== '') $promemoria++; } catch (Throwable $e) { error_log('hubble: promemoria ' . (int)$a['id'] . ': ' . $e->getMessage()); }
    }
    return "$scadute ampliamenti scaduti, $promemoria promemoria";
}


// ------------------------------------------------------------
// I siti oltre il limite (2.46.0, richiesta di Danilo: "quando scade, i siti in più vengono solo visualizzati come link e nome, senza
// alcun tipo di info"). Restano completi i siti collegati per primi (creato più vecchio, poi id) fino al limite; gli altri sono
// "ridotti": collegati, i rapporti si salvano, ma nella console si vedono solo nome e indirizzo, e niente controlli, email, comandi
// né rapporto mensile. Vale alla scadenza e quando l'amministratore abbassa il limite; rialzandolo tutto torna da solo.
// ------------------------------------------------------------

/** Gli id dei siti completi di un tecnico (i primi collegati, fino al limite). Una lettura per tecnico per richiesta. */
function hc_siti_completi(int $tecnico): array {
    if (isset($GLOBALS['hc_completi'][$tecnico])) return $GLOBALS['hc_completi'][$tecnico];
    $a = hc_account($tecnico);
    $ids = [];
    if ($a) {
        $lim = hc_limite(hc_scadenza_controlla($a));
        $st = db()->prepare('SELECT id FROM ' . tbl('hc_siti') . ' WHERE tecnico_id = ? ORDER BY creato, id LIMIT ' . max(0, min(100000, $lim)));
        $st->execute([$tecnico]);
        $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }
    return $GLOBALS['hc_completi'][$tecnico] = $ids;
}

/** Dimentica i siti completi letti in questa richiesta (dopo un cambio di limite, una scadenza, un sito scollegato o collegato). */
function hc_siti_completi_azzera(): void {
    unset($GLOBALS['hc_completi']);
}

/** Il sito è oltre i siti consentiti al suo tecnico? */
function hc_sito_ridotto(array $s): bool {
    if (empty($s['id']) || empty($s['tecnico_id'])) return false;
    return !in_array((int)$s['id'], hc_siti_completi((int)$s['tecnico_id']), true);
}

// 2.71.0: la licenza dell'account (siti in più, marchio dell'agenzia) e la licenza dei siti dal rapporto.
require_once __DIR__ . '/licenza.php';

// ------------------------------------------------------------
// Cosa c'è da sistemare (2.45.0): ogni motivo di un semaforo rosso o giallo, con la categoria e cosa fare
// ------------------------------------------------------------

const HC_CATEGORIE = ['aggiornamenti' => 'Aggiornamenti', 'sicurezza' => 'Sicurezza', 'online' => 'Online', 'certificato' => 'Certificato', 'seo' => 'Motori di ricerca', 'rapporto' => 'Ultimo rapporto',
    // 2.60.0: le categorie nuove (includes/salute.php). Contano nel grafico dei problemi per categoria e nell'elenco "Cosa c'è da
    // sistemare"; nei semafori (sempre sei) stanno dentro quello a cui somigliano di più (HC_SEMAFORO_DI).
    'dominio' => 'Dominio', 'posta' => 'Email', 'copie' => 'Copie', 'spazio' => 'Spazio'];
/** 2.60.0: i sei semafori, sempre gli stessi. */
const HC_SEMAFORI = ['aggiornamenti', 'sicurezza', 'online', 'certificato', 'seo', 'rapporto'];
/** 2.60.0: il semaforo di ogni categoria nuova (le altre sono semafori loro). */
const HC_SEMAFORO_DI = ['dominio' => 'certificato', 'posta' => 'online', 'copie' => 'sicurezza', 'spazio' => 'online'];
const HC_GRAVITA = ['errore' => 'Da sistemare', 'attenzione' => 'Da migliorare'];
const HC_ACCESSI_TROPPI = 20;      // accessi sbagliati in 24 ore che fanno giallo il semaforo della sicurezza

/** Un elenco di nomi di file accorciato: i primi $n e "e altri N". */
function hc_file_breve(array $file, int $n = 3): string {
    $file = array_values($file);
    $out = implode(', ', array_slice($file, 0, $n));
    return count($file) > $n ? $out . ' e altri ' . (count($file) - $n) : $out;
}

// ------------------------------------------------------------
// La versione di arrivo (2.53.1). Segnalazione di Danilo del 1 dicembre 2026: con plumecms.it alla 2.53.0 la console diceva "Da
// aggiornare a 2.52.0" e "nessuna versione più nuova nota", perché leggeva la versione "disponibile" del rapporto di ogni sito, presa
// dalla memoria del controllo quotidiano del sito (versione_cache(), anche di un giorno prima). Il comando "aggiorna" installa invece
// l'ultima davvero (hubble_aggiorna() fa versione_controlla(true)): erano sbagliate le etichette, non l'azione. Ora la console chiede da
// sé a plumecms.it l'ultima versione del prodotto (serie VERSIONE_SERIE, la stessa dei siti normali, non quella della console), con la
// stessa funzione dei siti (versione_chiedi()) e una memoria di 15 minuti; la versione di arrivo di un sito è la più alta fra questa e
// quella del suo rapporto. Se plumecms.it non risponde: la più alta fra le versioni "disponibili" dei rapporti dei siti del tecnico
// ("ultima nota", come prima).
// ------------------------------------------------------------

const HC_ULTIMA_MEMORIA = 900;     // secondi: per 15 minuti la console usa quello che ha saputo (anche un errore) senza richiamare
const HC_ULTIMA_FRESCA = 60;       // la conferma di un lancio vuole un controllo fresco: richiama se quello che sa ha più di un minuto

/** Una versione a tre numeri, come quelle dei rapporti (VARCHAR(20) nelle tabelle dei lanci). */
function hc_versione_valida(mixed $v): bool {
    return is_string($v) && preg_match('/^\d{1,3}\.\d{1,3}\.\d{1,3}$/D', $v) === 1;
}

/**
 * L'ultima versione ufficiale di plumeCMS: ['versione' => '2.53.0' o '' se non si sa, 'quando' => quando si è chiesto (timestamp),
 * 'errore' => il motivo se plumecms.it non ha risposto]. Una domanda ogni HC_ULTIMA_MEMORIA secondi al massimo (impostazione
 * hc_ultima_ufficiale), una lettura per richiesta. $fresca: la conferma di un lancio, richiama se la memoria ha più di HC_ULTIMA_FRESCA
 * secondi. Non lancia mai eccezioni.
 */
function hc_ultima_ufficiale(bool $fresca = false): array {
    if (!$fresca && isset($GLOBALS['hc_ultima'])) return $GLOBALS['hc_ultima'];
    require_once cms_radice() . '/includes/versione-nuova.php';
    $c = json_decode((string)get_setting('hc_ultima_ufficiale', ''), true);
    $valida = is_array($c) && isset($c['quando']) && (string)($c['sito'] ?? '') === versione_sito();
    $eta = $valida ? time() - (int)$c['quando'] : -1;
    if (!$valida || $eta < 0 || $eta >= HC_ULTIMA_MEMORIA || ($fresca && $eta >= HC_ULTIMA_FRESCA)) {
        try {
            $d = versione_chiedi(VERSIONE_SERIE, false);
            $c = hc_versione_valida($d['versione']) ? ['versione' => $d['versione'], 'errore' => ''] : ['versione' => '', 'errore' => 'il sito ufficiale ha dato una versione non valida'];
        } catch (Throwable $e) {
            $c = ['versione' => '', 'errore' => $e->getMessage()];
        }
        $c += ['quando' => time(), 'sito' => versione_sito()];
        try { save_setting('hc_ultima_ufficiale', json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); }
        catch (Throwable $e) { error_log('hubble: ultima versione: ' . $e->getMessage()); }
    }
    return $GLOBALS['hc_ultima'] = ['versione' => hc_versione_valida($c['versione'] ?? '') ? (string)$c['versione'] : '', 'quando' => (int)$c['quando'], 'errore' => (string)($c['errore'] ?? '')];
}

/** La versione "disponibile" scritta nel rapporto del sito ('' se manca o non è valida). */
function hc_disponibile_rapporto(array $s): string {
    $r = hc_rapporto($s);
    $d = $r['aggiornamenti']['disponibile'] ?? '';
    return hc_versione_valida($d) ? (string)$d : '';
}

/** L'ultima versione nota dai rapporti dei siti di un tecnico, quando plumecms.it non risponde. Una lettura per tecnico per richiesta. */
function hc_ultima_nota(int $tecnico): string {
    if (isset($GLOBALS['hc_ultima_nota'][$tecnico])) return $GLOBALS['hc_ultima_nota'][$tecnico];
    $max = '';
    if ($tecnico > 0) {
        $st = db()->prepare('SELECT rapporto FROM ' . tbl('hc_siti') . ' WHERE tecnico_id = ? AND rapporto IS NOT NULL');
        $st->execute([$tecnico]);
        while (($j = $st->fetchColumn()) !== false) {
            $d = hc_disponibile_rapporto(['rapporto' => $j]);
            if ($d !== '' && ($max === '' || version_compare($d, $max, '>'))) $max = $d;
        }
    }
    return $GLOBALS['hc_ultima_nota'][$tecnico] = $max;
}

/** La versione a cui arriva un sito: la più alta fra l'ultima ufficiale (o, se non si sa, l'ultima nota) e quella del suo rapporto. */
function hc_versione_arrivo(array $s): string {
    $u = hc_ultima_ufficiale()['versione'];
    if ($u === '') $u = hc_ultima_nota((int)($s['tecnico_id'] ?? 0));
    $d = hc_disponibile_rapporto($s);
    return $d !== '' && ($u === '' || version_compare($d, $u, '>')) ? $d : $u;
}

/**
 * La versione da installare, se è più nuova di quella installata ('' se il sito è aggiornato o non ha ancora mandato un rapporto).
 * 2.53.0 in lanci.php con la sola versione del rapporto; dalla 2.53.1 qui, con hc_versione_arrivo(): la usano hc_problemi(), i filtri,
 * il riepilogo e i lanci.
 */
function hc_da_aggiornare(array $s): string {
    $r = hc_rapporto($s);
    if (!$r) return '';
    $v = (string)($r['versione'] ?? '') !== '' ? (string)$r['versione'] : (string)($s['versione'] ?? '');
    if (!hc_versione_valida($v)) { $d = hc_disponibile_rapporto($s); return $v === '' ? $d : ''; } // versione non nota: come prima
    $a = hc_versione_arrivo($s);
    return $a !== '' && version_compare($a, $v, '>') ? $a : '';
}

/** La riga "Ultima versione ufficiale" della sezione Siti e del Riepilogo. $ultimaNota: la più alta dei rapporti, per quando non si sa. */
function hc_riga_ultima(string $ultimaNota = ''): string {
    $u = hc_ultima_ufficiale();
    if ($u['versione'] !== '') {
        $ora = date('Y-m-d', $u['quando']) === date('Y-m-d') ? 'alle ' . date('H:i', $u['quando']) : 'il ' . date('d/m/Y', $u['quando']) . ' alle ' . date('H:i', $u['quando']);
        return '<p class="hc-aiuto hc-ultima" id="hc-ultima">Ultima versione ufficiale: <b>' . h($u['versione']) . '</b> (controllata ' . $ora . ').</p>';
    }
    return '<p class="hc-aiuto hc-ultima" id="hc-ultima">Adesso plumecms.it non risponde: si usa l\'ultima versione nota dai rapporti dei siti'
        . ($ultimaNota !== '' ? ' (<b>' . h($ultimaNota) . '</b>)' : ', e per ora nessun sito ne ha indicata una') . '. Riprovo fra qualche minuto.</p>';
}

/**
 * Tutti i motivi per cui un sito non è verde. Ogni voce: cat (chiave di HC_CATEGORIE), liv ('errore' o 'attenzione'), breve (il testo
 * del semaforo), titolo (la frase intera), cosa (cosa fare, in parole semplici), file (elenco di file, solo per i file del CMS).
 * È l'unica fonte dei colori: hc_semafori() e lo stato della scheda vengono da qui, quindi niente rosso senza una voce rossa.
 * I testi che arrivano dal sito (nomi di file, motivi) sono già puliti da hc_rapporto_pulisci(); chi li mostra li passa per h().
 * Ordine: prima le voci da sistemare, poi le altre, e dentro l'ordine delle categorie.
 */
function hc_problemi(array $s, ?int $adesso = null): array {
    $adesso = $adesso ?? time();
    $r = hc_rapporto($s);
    $v = [];
    $add = function (string $cat, string $liv, string $breve, string $titolo, string $cosa, array $file = []) use (&$v) {
        $v[] = ['cat' => $cat, 'liv' => $liv, 'breve' => $breve, 'titolo' => $titolo, 'cosa' => $cosa, 'file' => $file];
    };
    $quando = fn($ts) => $ts ? date('d/m/Y', (int)$ts) . ' alle ' . date('H:i', (int)$ts) : '';
    if ($r) {
        // Aggiornamenti
        $u = $r['aggiornamenti']['ultimo'] ?? null;
        $disp = hc_da_aggiornare($s); // 2.53.1: la versione di arrivo vera, non solo quella che il sito ricordava
        $ver = (string)$r['versione'];
        if (is_array($u) && $u['esito'] !== '' && $u['esito'] !== 'ok' && $u['versione'] !== '' && version_compare($u['versione'], $ver, '>')) {
            $add('aggiornamenti', 'errore', 'Aggiornamento a ' . $u['versione'] . ' non riuscito',
                'L\'aggiornamento alla ' . $u['versione'] . ' non è riuscito' . ($u['quando'] ? ' il ' . $quando($u['quando']) : '') . ($u['motivo'] !== '' ? ' (' . $u['motivo'] . ')' : '') . '.',
                'Il sito è tornato com\'era, quindi funziona. Riprova con "Aggiorna ora"; se non riesce di nuovo, nel pannello del sito apri Impostazioni, Aggiornamenti e guarda il registro.');
        } elseif ($disp !== '' && hc_moduli_bloccano($s)) {
            // 3.11.0: il sito ha moduli suoi e la spunta "Aggiorna da solo anche se il sito ha moduli suoi" è spenta: né l'aggiornamento
            // automatico né "Aggiorna ora" installano. Una voce sola, con il perché e le due strade (tipo "moduli": le azioni giuste).
            $nm = hc_moduli_quanti($s);
            $v[] = ['cat' => 'aggiornamenti', 'liv' => 'attenzione', 'tipo' => 'moduli', 'file' => [],
                'breve' => 'Da aggiornare a ' . $disp . ', ha moduli suoi',
                'titolo' => 'Versione ' . ($ver !== '' ? $ver : 'non nota') . ': c\'è la ' . $disp . ', ma il sito ha ' . ($nm === 1 ? 'un modulo personalizzato' : $nm . ' moduli personalizzati')
                    . ', quindi non si aggiorna da solo: l\'aggiornamento automatico della notte e "Aggiorna ora" non installano, per non rompere ' . ($nm === 1 ? 'il modulo' : 'i moduli') . '.',
                'cosa' => 'Controlla che ' . ($nm === 1 ? 'il modulo regga' : 'i moduli reggano') . ' la versione nuova (chiedi a chi ' . ($nm === 1 ? 'l\'ha scritto' : 'li ha scritti') . '), poi aggiorna il sito dal suo pannello, in Impostazioni, Aggiornamenti, oppure da qui con "Aggiorna comunque". Se ' . ($nm === 1 ? 'il modulo è provato' : 'i moduli sono provati') . ', nel pannello del sito puoi accendere "Aggiorna da solo anche se il sito ha moduli suoi".'];
        } elseif ($disp !== '') {
            $add('aggiornamenti', 'attenzione', 'Da aggiornare a ' . $disp, 'Versione ' . ($ver !== '' ? $ver : 'non nota') . ': c\'è la ' . $disp . '.',
                'Premi "Aggiorna ora", oppure aspetta l\'aggiornamento automatico della notte se è acceso.');
        }
        if (empty($r['aggiornamenti']['automatici'])) {
            $add('aggiornamenti', 'attenzione', 'Aggiornamenti automatici spenti', 'Gli aggiornamenti automatici della notte sono spenti.',
                'Nel pannello del sito apri Impostazioni, Aggiornamenti e accendi l\'aggiornamento automatico: le versioni nuove si installano da sole, di notte, con la copia di sicurezza.');
        }
        // Sicurezza
        $sic = $r['sicurezza']; $fc = $sic['file_cms'];
        $tutti = array_merge($fc['cambiati'], $fc['mancanti'], $fc['in_piu']);
        $nf = count($tutti);
        if ($nf > 0) {
            $pezzi = [];
            if ($fc['cambiati']) $pezzi[] = count($fc['cambiati']) . ' cambiati';
            if ($fc['mancanti']) $pezzi[] = count($fc['mancanti']) . ' mancanti';
            if ($fc['in_piu']) $pezzi[] = count($fc['in_piu']) . ' in più';
            $add('sicurezza', 'errore', $nf . ($nf === 1 ? ' file del CMS diverso' : ' file del CMS diversi'),
                $nf . ($nf === 1 ? ' file del CMS è diverso' : ' file del CMS sono diversi') . ' da quelli ufficiali (' . implode(', ', $pezzi) . '): ' . hc_file_breve($tutti) . '.',
                'Controlla chi li ha modificati. Se non sei stato tu, aggiorna il sito per rimettere quelli ufficiali; nel pannello del sito, Sicurezza, File del CMS, li confronti uno per uno.', $tutti);
        }
        if ($sic['amministratori_senza_2fa'] > 0) {
            $n = (int)$sic['amministratori_senza_2fa'];
            $add('sicurezza', 'attenzione', $n . ($n === 1 ? ' amministratore senza secondo fattore' : ' amministratori senza secondo fattore'),
                $n . ($n === 1 ? ' amministratore entra' : ' amministratori entrano') . ' nel pannello solo con la password, senza secondo fattore.',
                'Chiedi a ' . ($n === 1 ? 'quella persona' : 'quelle persone') . ' di attivarlo dal pannello del sito, nel proprio profilo: basta un\'app di autenticazione sul telefono.');
        }
        if ($sic['amministratori_nuovi_7g'] > 0) {
            $n = (int)$sic['amministratori_nuovi_7g'];
            $add('sicurezza', 'attenzione', $n . ($n === 1 ? ' amministratore nuovo' : ' amministratori nuovi'),
                $n . ($n === 1 ? ' amministratore nuovo' : ' amministratori nuovi') . ' negli ultimi 7 giorni.',
                'Nel pannello del sito apri Utenti e controlla di conoscerli tutti. Se uno non lo conosci, toglilo e cambia le password.');
        }
        if ($sic['cartella_install']) {
            $add('sicurezza', 'attenzione', 'Cartella install ancora sul server', 'La cartella install, che serve solo per installare, è ancora sul server.',
                'Cancellala dal pannello dell\'hosting (gestione dei file): il sito funziona lo stesso.');
        }
        if ($sic['accessi_falliti_24h'] >= HC_ACCESSI_TROPPI) {
            $n = (int)$sic['accessi_falliti_24h']; $b = (int)$sic['blocchi_attivi'];
            $add('sicurezza', 'attenzione', $n . ' accessi sbagliati in 24 ore',
                $n . ' accessi sbagliati al pannello nelle ultime 24 ore' . ($b > 0 ? ', ' . $b . ($b === 1 ? ' indirizzo bloccato' : ' indirizzi bloccati') . ' adesso' : '') . '.',
                'Di solito sono programmi che provano password a caso, e il sito li blocca da solo. Controlla che tutti gli amministratori abbiano una password lunga e il secondo fattore.');
        }
        // Motori di ricerca
        $seo = $r['seo'];
        if ($seo['noindex_sito']) {
            $add('seo', 'errore', 'Sito nascosto ai motori', 'Tutto il sito è nascosto ai motori di ricerca (noindex): nei risultati delle ricerche non compare.',
                'Se il sito è pronto, nel pannello del sito apri SEO e AEO, Motori di ricerca e togli l\'impostazione che lo nasconde.');
        }
        if ($seo['robots_blocca_tutto']) {
            $add('seo', 'errore', 'robots.txt blocca tutto', 'Il file robots.txt chiede ai motori di ricerca di non leggere nessuna pagina.',
                'Nel pannello del sito apri SEO e AEO e togli dal robots.txt la riga che blocca tutto (Disallow: /).');
        }
        if (!$seo['sitemap_ok']) {
            $add('seo', 'attenzione', 'Sitemap che non risponde', 'La sitemap, l\'elenco delle pagine per i motori di ricerca, non risponde.',
                'Apri l\'indirizzo del sito con /sitemap.xml in fondo: se dà errore, nel pannello del sito apri SEO e AEO e controlla la sitemap.');
        }
        // 2.66.0: il controllo settimanale del sito (solo id conosciuti, livello e numero; il certificato lo guarda già la console)
        foreach ((array)($r['audit']['voci'] ?? []) as $av) {
            if (!is_array($av) || !isset(HC_AUDIT_VOCI[$av['id'] ?? '']) || ($av['id'] ?? '') === 'certificato' || !in_array($av['liv'] ?? '', ['ko', 'att'], true)) continue;
            [$at, $atesto, $acosa] = HC_AUDIT_VOCI[$av['id']];
            $add('seo', $av['liv'] === 'ko' ? 'errore' : 'attenzione', $at, str_replace('%n', (string)(int)($av['n'] ?? 0), $atesto), $acosa);
        }
    }
    // Online
    if ($s['online'] !== null && (int)$s['online'] === 0) {
        $min = $s['giu_dal'] ? max(1, (int)round(($adesso - (int)strtotime((string)$s['giu_dal'])) / 60)) : 0;
        $da = $min >= 120 ? (int)round($min / 60) . ' ore' : $min . ($min === 1 ? ' minuto' : ' minuti');
        $perche = (string)$s['online_motivo'] !== '' ? ' (' . $s['online_motivo'] . ')' : ((int)$s['online_codice'] ? ' (risponde con il codice ' . (int)$s['online_codice'] . ')' : '');
        $add('online', 'errore', 'Giù dalle ' . ($s['giu_dal'] ? date('d/m/Y H:i', (int)strtotime((string)$s['giu_dal'])) : '?'),
            'Il sito non risponde' . ($min ? ' da ' . $da : '') . $perche . '.',
            'Apri il sito da un browser. Se non si apre, controlla nel pannello dell\'hosting che spazio e dominio siano pagati, oppure scrivi al fornitore dell\'hosting. Quando torna su ti scriviamo.');
    }
    // Certificato
    if ($s['cert_controllato'] !== null) {
        $cosa = 'Il certificato di solito si rinnova da solo: se non succede, rinnovalo dal pannello dell\'hosting (voce SSL o certificati) o chiedi al fornitore dell\'hosting.';
        if ($s['cert_scade'] === null) {
            if ((string)$s['cert_motivo'] !== 'il sito non usa https') $add('certificato', 'errore', ucfirst((string)$s['cert_motivo'] ?: 'non letto'), 'Il certificato HTTPS non si legge' . ((string)$s['cert_motivo'] !== '' ? ' (' . $s['cert_motivo'] . ')' : '') . '.', $cosa);
        } else {
            $g = (int)floor(((int)strtotime((string)$s['cert_scade']) - $adesso) / 86400);
            $giorno = date('d/m/Y', (int)strtotime((string)$s['cert_scade']));
            if (!(int)$s['cert_valido']) $add('certificato', 'errore', 'Non valido', 'Il certificato HTTPS non è valido: i browser mostrano un avviso a chi apre il sito.', $cosa);
            elseif ($g < 0) $add('certificato', 'errore', 'Scaduto', 'Il certificato HTTPS è scaduto il ' . $giorno . ': i browser mostrano un avviso a chi apre il sito.', $cosa);
            elseif ($g <= 7) $add('certificato', 'errore', 'Scade fra ' . $g . ' giorni', 'Il certificato HTTPS scade fra ' . $g . ($g === 1 ? ' giorno' : ' giorni') . ', il ' . $giorno . '.', $cosa);
            elseif ($g <= 30) $add('certificato', 'attenzione', 'Scade fra ' . $g . ' giorni', 'Il certificato HTTPS scade fra ' . $g . ' giorni, il ' . $giorno . '.', $cosa);
        }
    }
    // Ultimo rapporto
    if ($s['ultimo_rapporto']) {
        $ore = ($adesso - (int)strtotime((string)$s['ultimo_rapporto'])) / 3600;
        $cosa = 'Il sito manda un rapporto al giorno. Controlla che sia online e premi "Chiedi il rapporto adesso"; se non arriva, nel pannello del sito apri Impostazioni, Hubble e premi "Manda il rapporto adesso".';
        if ($ore > 72) $add('rapporto', 'errore', 'Nessun rapporto da ' . (int)floor($ore / 24) . ' giorni', 'Nessun rapporto dal sito da ' . (int)floor($ore / 24) . ' giorni: i numeri che vedi sono vecchi.', $cosa);
        elseif ($ore > 36) $add('rapporto', 'attenzione', 'Ultimo rapporto ' . (int)round($ore) . ' ore fa', 'L\'ultimo rapporto è di ' . (int)round($ore) . ' ore fa: ne arriva uno al giorno.', $cosa);
    }
    // 2.60.0: dominio, email non partite, copie, sito lento, spazio che raddoppia, accessi da un indirizzo nuovo (includes/salute.php).
    // Solo con i dati che il sito manda dalla 2.60.0 e quelli che la console misura: senza, niente voce.
    hc_problemi_salute($s, $r, $add, $adesso);
    $ordine = array_flip(array_keys(HC_CATEGORIE));
    usort($v, fn($x, $y) => [$x['liv'] === 'errore' ? 0 : 1, $ordine[$x['cat']]] <=> [$y['liv'] === 'errore' ? 0 : 1, $ordine[$y['cat']]]);
    return $v;
}

/** Il livello di tutto il sito: 'errore', 'attenzione' o 'ok' (dalle voci di hc_problemi()). */
function hc_livello(array $problemi): string {
    $l = 'ok';
    foreach ($problemi as $p) { if ($p['liv'] === 'errore') return 'errore'; $l = 'attenzione'; }
    return $l;
}

// 2.60.0: copie, velocità, dominio, email, accessi, spazio nel tempo.
require_once __DIR__ . '/salute.php';
// 2.62.0: note e promemoria, etichette, finestra di manutenzione.
require_once __DIR__ . '/organizza.php';
