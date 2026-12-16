<?php
/**
 * Addon CRM (2.49.0): il mini CRM dentro plumeCMS, "a doppia mandata" con la newsletter.
 *
 * Un solo archivio di persone: un contatto del CRM È una riga di <prefisso>newsletter_iscritti (stessi attributi, tag,
 * cronologia newsletter_storia). Le colonne in più del CRM (telefono, ruolo, azienda, commerciale, punteggio) stanno in
 * <prefisso>crm_persone, una riga per contatto, chiave contatto_id. Niente seconda anagrafica.
 *
 * Consenso: chi nasce nel CRM ha lo stato 'solo_crm' in newsletter_iscritti. Campagne, automazioni, segmenti "iscritto" e
 * coda leggono solo lo stato 'attivo': chi è solo nel CRM non riceve nessuna email di marketing finché non si iscrive da un
 * form (con o senza doppia conferma, il nucleo lo porta ad 'attivo') o finché un commerciale non registra a mano il suo
 * consenso con la fonte (crm_consenso_registra(): riga in newsletter_consensi, tipo 'crm_mano', con data, utente e fonte).
 * Chi è in lista nera (si è disiscritto, rimbalzo, spam) non si riscrive dal CRM: solo lui, dal modulo.
 *
 * Tabelle (crm_crea_tabelle(), idempotente, utf8 a tre byte come la newsletter): crm_fasi, crm_aziende, crm_persone,
 * crm_trattative, crm_compiti, crm_note, crm_promemoria. Impostazioni nella riga crm_imp di settings (JSON).
 * Manuale tecnico, capitolo 61.
 */

const CRM_TIPI_COMPITO = ['chiama' => 'Chiamata', 'scrivi' => 'Scrivere', 'appuntamento' => 'Appuntamento', 'altro' => 'Altro'];
/** Gli esiti di un compito chiuso. Il numero è l'id dell'innesco "Compito chiuso con esito" delle automazioni. */
const CRM_ESITI = [1 => ['fatto', 'Fatto'], 2 => ['interessato', 'Interessato'], 3 => ['non_risponde', 'Non risponde'], 4 => ['richiamare', 'Da richiamare'], 5 => ['non_interessato', 'Non interessato']];
const CRM_FASI_PARTENZA = [['Nuovo contatto', 'aperta'], ['Contattato', 'aperta'], ['Proposta inviata', 'aperta'], ['Trattativa', 'aperta'], ['Vinta', 'vinta'], ['Persa', 'persa']];
const CRM_FASI_TIPI = ['aperta' => 'In corso', 'vinta' => 'Vinta (chiude la trattativa)', 'persa' => 'Persa (chiede il motivo)'];
const CRM_PER_PAGINA = 50;
const CRM_FASI_MAX = 20;
/** Le regole di partenza del punteggio: punti per ogni apertura, clic, form, test, attività sul sito; e in quanti giorni un punto vale la metà. */
const CRM_PUNTEGGIO_PARTENZA = ['apertura' => 1, 'clic' => 3, 'form' => 10, 'test' => 5, 'sito' => 5, 'pagina' => 5, 'dimezza' => 30];
/** Le soglie del punteggio che si possono scegliere per l'innesco "Supera un punteggio". */
const CRM_SOGLIE = [10, 20, 30, 50, 75, 100];

// ------------------------------------------------------------
// Schema
// ------------------------------------------------------------

function crm_crea_tabelle(): string {
    crm_tabelle_ok(true);
    return 'tabelle del CRM a posto';
}

/** 2.69.0: i limiti del piano gratuito e i blocchi della licenza (includes/limiti.php del nucleo), caricati quando servono. */
function crm_limiti(): void {
    if (!function_exists('limiti_ha') && is_file(cms_radice() . '/includes/limiti.php')) require_once cms_radice() . '/includes/limiti.php';
}

/** 2.69.0: il messaggio (iniziale minuscola, dopo "Non fatto: ") quando una funzione di «Vendite» non è sbloccata. */
function crm_vendite_messaggio(): string {
    return 'questa funzione fa parte di «Vendite» (preventivi accettati online, "Sul sito adesso", casella di posta collegata): l\'amministratore la sblocca in Impostazioni, Licenze. I dati che ci sono restano.';
}

/** 2.69.0: il blocco è attivo? Senza il file dei limiti: no (mai sbloccato per sbaglio). */
function crm_sbloccato(string $blocco): bool {
    crm_limiti();
    return function_exists('limiti_ha') && limiti_ha($blocco);
}

function crm_tabelle_ok(bool $forza = false): void {
    static $fatto = false;
    if ($fatto && !$forza) return;
    $fatto = true;
    if (!function_exists('newsletter_schema')) require_once cms_radice() . '/includes/newsletter.php';
    newsletter_schema();
    $tabelle = [
        'crm_fasi' => 'CREATE TABLE IF NOT EXISTS ' . tbl('crm_fasi') . " (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `nome` VARCHAR(60) NOT NULL,
            `tipo` VARCHAR(10) NOT NULL DEFAULT 'aperta',
            `ordine` INT(11) NOT NULL DEFAULT 0,
            `creato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), KEY `ordine` (`ordine`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8",
        'crm_aziende' => 'CREATE TABLE IF NOT EXISTS ' . tbl('crm_aziende') . " (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `nome` VARCHAR(190) NOT NULL,
            `piva` VARCHAR(20) NOT NULL DEFAULT '',
            `sito` VARCHAR(255) NOT NULL DEFAULT '',
            `telefono` VARCHAR(40) NOT NULL DEFAULT '',
            `indirizzo` VARCHAR(255) NOT NULL DEFAULT '',
            `note` TEXT,
            `commerciale_id` INT(11) NOT NULL DEFAULT 0,
            `creato` DATETIME NOT NULL,
            `aggiornato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), KEY `nome` (`nome`), KEY `commerciale` (`commerciale_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8",
        'crm_persone' => 'CREATE TABLE IF NOT EXISTS ' . tbl('crm_persone') . " (
            `contatto_id` INT(11) NOT NULL,
            `telefono` VARCHAR(40) NOT NULL DEFAULT '',
            `ruolo` VARCHAR(100) NOT NULL DEFAULT '',
            `azienda_id` INT(11) NOT NULL DEFAULT 0,
            `commerciale_id` INT(11) NOT NULL DEFAULT 0,
            `punteggio` INT(11) NOT NULL DEFAULT 0,
            `punteggio_at` DATETIME DEFAULT NULL,
            `creato` DATETIME NOT NULL,
            `aggiornato` DATETIME NOT NULL,
            PRIMARY KEY (`contatto_id`), KEY `azienda` (`azienda_id`), KEY `commerciale` (`commerciale_id`), KEY `punteggio` (`punteggio`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8",
        'crm_trattative' => 'CREATE TABLE IF NOT EXISTS ' . tbl('crm_trattative') . " (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `titolo` VARCHAR(190) NOT NULL,
            `contatto_id` INT(11) NOT NULL DEFAULT 0,
            `azienda_id` INT(11) NOT NULL DEFAULT 0,
            `valore` DECIMAL(12,2) DEFAULT NULL,
            `chiusura` DATE DEFAULT NULL,
            `commerciale_id` INT(11) NOT NULL DEFAULT 0,
            `fase_id` INT(11) NOT NULL DEFAULT 0,
            `ordine` INT(11) NOT NULL DEFAULT 0,
            `motivo_persa` VARCHAR(255) NOT NULL DEFAULT '',
            `chiusa_at` DATETIME DEFAULT NULL,
            `creato` DATETIME NOT NULL,
            `aggiornato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), KEY `fase` (`fase_id`, `ordine`), KEY `contatto` (`contatto_id`), KEY `azienda` (`azienda_id`), KEY `commerciale` (`commerciale_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8",
        'crm_compiti' => 'CREATE TABLE IF NOT EXISTS ' . tbl('crm_compiti') . " (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `tipo` VARCHAR(12) NOT NULL DEFAULT 'chiama',
            `titolo` VARCHAR(190) NOT NULL,
            `contatto_id` INT(11) NOT NULL DEFAULT 0,
            `azienda_id` INT(11) NOT NULL DEFAULT 0,
            `trattativa_id` INT(11) NOT NULL DEFAULT 0,
            `commerciale_id` INT(11) NOT NULL DEFAULT 0,
            `scadenza` DATETIME DEFAULT NULL,
            `fatto_at` DATETIME DEFAULT NULL,
            `esito` VARCHAR(20) NOT NULL DEFAULT '',
            `note` TEXT,
            `origine` VARCHAR(190) NOT NULL DEFAULT '',
            `creato_da` INT(11) NOT NULL DEFAULT 0,
            `creato` DATETIME NOT NULL,
            `aggiornato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), KEY `aperti` (`commerciale_id`, `fatto_at`, `scadenza`), KEY `contatto` (`contatto_id`), KEY `origine` (`origine`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8",
        'crm_note' => 'CREATE TABLE IF NOT EXISTS ' . tbl('crm_note') . " (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `tipo` VARCHAR(10) NOT NULL DEFAULT 'nota',
            `contatto_id` INT(11) NOT NULL DEFAULT 0,
            `azienda_id` INT(11) NOT NULL DEFAULT 0,
            `trattativa_id` INT(11) NOT NULL DEFAULT 0,
            `testo` TEXT,
            `durata` INT(11) NOT NULL DEFAULT 0,
            `esito` VARCHAR(20) NOT NULL DEFAULT '',
            `utente_id` INT(11) NOT NULL DEFAULT 0,
            `creato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), KEY `contatto` (`contatto_id`, `creato`), KEY `azienda` (`azienda_id`), KEY `trattativa` (`trattativa_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8",
        'crm_promemoria' => 'CREATE TABLE IF NOT EXISTS ' . tbl('crm_promemoria') . " (
            `utente_id` INT(11) NOT NULL,
            `giorno` DATE NOT NULL,
            `inviato` DATETIME NOT NULL,
            `compiti` INT(11) NOT NULL DEFAULT 0,
            PRIMARY KEY (`utente_id`, `giorno`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8",
        // 2.50.0: le email 1:1 (mandate dal CRM, risposte lette dalla casella IMAP, registrate a mano). utf8mb4: il testo di
        // un'email ricevuta resta com'è arrivato (emoji comprese); si lega ai contatti per id, mai per email.
        'crm_email' => 'CREATE TABLE IF NOT EXISTS ' . tbl('crm_email') . " (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `contatto_id` INT(11) NOT NULL DEFAULT 0,
            `direzione` VARCHAR(8) NOT NULL DEFAULT 'uscita',
            `origine` VARCHAR(10) NOT NULL DEFAULT 'crm',
            `utente_id` INT(11) NOT NULL DEFAULT 0,
            `oggetto` VARCHAR(255) NOT NULL DEFAULT '',
            `testo` MEDIUMTEXT,
            `da_email` VARCHAR(190) NOT NULL DEFAULT '',
            `da_nome` VARCHAR(190) NOT NULL DEFAULT '',
            `a_email` VARCHAR(190) NOT NULL DEFAULT '',
            `message_id` VARCHAR(255) NOT NULL DEFAULT '',
            `impronta` CHAR(40) NOT NULL,
            `in_risposta` VARCHAR(255) NOT NULL DEFAULT '',
            `codice` VARCHAR(32) NOT NULL DEFAULT '',
            `esito` VARCHAR(10) NOT NULL DEFAULT '',
            `errore` VARCHAR(255) NOT NULL DEFAULT '',
            `quando` DATETIME NOT NULL,
            `letta_at` DATETIME DEFAULT NULL,
            `creato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `impronta` (`impronta`), KEY `contatto` (`contatto_id`, `quando`), KEY `codice` (`codice`), KEY `daleggere` (`direzione`, `letta_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        // 2.52.0: i preventivi (preventivi.php). Righe, dati di chi emette e del cliente in JSON (una copia: un prodotto cambiato
        // dopo non cambia il preventivo); importi in DECIMAL, calcoli in centesimi interi. Il numero si dà all'invio (crm_numeri).
        'crm_preventivi' => 'CREATE TABLE IF NOT EXISTS ' . tbl('crm_preventivi') . " (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `trattativa_id` INT(11) NOT NULL DEFAULT 0,
            `contatto_id` INT(11) NOT NULL DEFAULT 0,
            `commerciale_id` INT(11) NOT NULL DEFAULT 0,
            `base_id` INT(11) NOT NULL DEFAULT 0,
            `revisione` INT(11) NOT NULL DEFAULT 1,
            `numero` VARCHAR(20) NOT NULL DEFAULT '',
            `stato` VARCHAR(12) NOT NULL DEFAULT 'bozza',
            `titolo` VARCHAR(190) NOT NULL DEFAULT '',
            `righe` MEDIUMTEXT,
            `sconto_bp` INT(11) NOT NULL DEFAULT 0,
            `note` TEXT,
            `condizioni` TEXT,
            `validita` DATE DEFAULT NULL,
            `imponibile` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            `iva` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            `totale` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            `emittente` TEXT,
            `cliente` TEXT,
            `codice` CHAR(48) DEFAULT NULL,
            `impronta` CHAR(64) NOT NULL DEFAULT '',
            `inviato_at` DATETIME DEFAULT NULL,
            `visto_at` DATETIME DEFAULT NULL,
            `ultima_vista` DATETIME DEFAULT NULL,
            `viste` INT(11) NOT NULL DEFAULT 0,
            `deciso_at` DATETIME DEFAULT NULL,
            `deciso_nome` VARCHAR(190) NOT NULL DEFAULT '',
            `deciso_ip` VARCHAR(45) NOT NULL DEFAULT '',
            `deciso_ua` VARCHAR(255) NOT NULL DEFAULT '',
            `deciso_impronta` CHAR(64) NOT NULL DEFAULT '',
            `deciso_testo` MEDIUMTEXT,
            `motivo` VARCHAR(500) NOT NULL DEFAULT '',
            `rinnovo_at` DATETIME DEFAULT NULL,
            `creato_da` INT(11) NOT NULL DEFAULT 0,
            `creato` DATETIME NOT NULL,
            `aggiornato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `codice` (`codice`), KEY `trattativa` (`trattativa_id`), KEY `base` (`base_id`), KEY `stato` (`stato`, `validita`), KEY `commerciale` (`commerciale_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        // 2.52.0: il contatore dei numeri dei preventivi, uno per anno (si legge e si scrive in una transazione: niente buchi né doppioni).
        'crm_numeri' => 'CREATE TABLE IF NOT EXISTS ' . tbl('crm_numeri') . " (
            `serie` VARCHAR(20) NOT NULL,
            `anno` INT(11) NOT NULL,
            `ultimo` INT(11) NOT NULL DEFAULT 0,
            PRIMARY KEY (`serie`, `anno`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        // 2.50.0: il link del calendario personale (feed iCal): una riga per utente, con la parte variabile del codice segreto.
        'crm_calendari' => 'CREATE TABLE IF NOT EXISTS ' . tbl('crm_calendari') . " (
            `utente_id` INT(11) NOT NULL,
            `chiave` CHAR(32) NOT NULL DEFAULT '',
            `creato` DATETIME NOT NULL,
            `letto_at` DATETIME DEFAULT NULL,
            PRIMARY KEY (`utente_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];
    $impronta = md5(serialize($tabelle) . DB_NAME . 'crm-4');
    if (!$forza && get_setting('crm_impronta', '') === $impronta) return;
    foreach ($tabelle as $sql) db()->exec($sql);
    crm_pulizia_importa_250();
    // 2.50.0: colonne nuove sulle tabelle della 2.49.0 (un sito aggiornato le ha già create senza). Compiti: durata e luogo
    // dell'appuntamento, minuti del promemoria e quando è partito. Persone: "non vuole essere contattato".
    $colonne = [
        'crm_compiti' => ['durata' => "INT(11) NOT NULL DEFAULT 60", 'luogo' => "VARCHAR(255) NOT NULL DEFAULT ''", 'promemoria_min' => "INT(11) NOT NULL DEFAULT 0", 'promemoria_at' => "DATETIME DEFAULT NULL"],
        'crm_persone' => ['non_contattare' => "TINYINT(1) NOT NULL DEFAULT 0"],
    ];
    foreach ($colonne as $t => $cols) {
        $ci = array_column(db()->query('SHOW COLUMNS FROM ' . tbl($t))->fetchAll(), 'Field');
        foreach ($cols as $c => $def) if (!in_array($c, $ci, true)) db()->exec('ALTER TABLE ' . tbl($t) . " ADD `$c` $def");
    }
    // Il ruolo "Commerciale": la colonna role della tabella degli utenti era un ENUM('admin','editor'). Diventa un testo
    // (stessi valori, stesso predefinito): un ruolo nuovo in modalità stretta sarebbe rifiutato.
    try {
        $col = db()->query('SHOW COLUMNS FROM ' . tbl('users') . " LIKE 'role'")->fetch();
        if ($col && stripos((string)$col['Type'], 'enum') === 0) db()->exec('ALTER TABLE ' . tbl('users') . " MODIFY `role` VARCHAR(20) DEFAULT 'editor'");
    } catch (Throwable $e) { error_log('crm, colonna role: ' . $e->getMessage()); }
    if (!(int)db()->query('SELECT COUNT(*) FROM ' . tbl('crm_fasi'))->fetchColumn()) {
        $ins = db()->prepare('INSERT INTO ' . tbl('crm_fasi') . ' (nome, tipo, ordine, creato) VALUES (?, ?, ?, NOW())');
        foreach (CRM_FASI_PARTENZA as $i => [$n, $t]) $ins->execute([$n, $t, $i + 1]);
    }
    save_setting('crm_impronta', $impronta);
}

/**
 * 2.51.0: la pagina Importa del CRM della 2.50.0 non c'è più (si importa da Newsletter e form, Importa contatti, con le colonne
 * del CRM). Le sue tabelle servivano solo al suo resoconto e al suo annullamento, che non ci sono più: si tolgono, con i file
 * delle importazioni rimasti nella cartella privata dei contatti. I contatti, le aziende, le trattative e le note che quelle
 * importazioni avevano scritto restano dove sono (sono dati veri). Un'importazione lasciata a metà: le righe già fatte restano,
 * le altre non entrano (si rifà da Newsletter e form con lo stesso file: chi c'è già non diventa un doppione).
 */
function crm_pulizia_importa_250(): void {
    foreach (['crm_import_voci', 'crm_importazioni'] as $t) {
        try { db()->exec('DROP TABLE IF EXISTS ' . tbl($t)); } catch (Throwable $e) { error_log('crm, pulizia della 2.50.0: ' . $e->getMessage()); }
    }
    $d = cms_uploads_dir() . '/' . (string)get_setting('newsletter_cartella_file', '');
    if (preg_match('/^contatti-[a-f0-9]{16}$/', (string)get_setting('newsletter_cartella_file', '')) && is_dir($d)) {
        foreach (glob($d . '/crmimp-*.jsonl') ?: [] as $f) if (preg_match('/^crmimp-\d+-[a-f0-9]{12}\.jsonl$/', basename($f))) @unlink($f);
    }
}

// ------------------------------------------------------------
// Impostazioni, utente, permessi
// ------------------------------------------------------------


function crm_imp(): array {
    $c = json_decode((string)get_setting('crm_imp', ''), true);
    $c = is_array($c) ? $c : [];
    $p = is_array($c['punteggio'] ?? null) ? $c['punteggio'] : [];
    $punti = [];
    foreach (CRM_PUNTEGGIO_PARTENZA as $k => $v) $punti[$k] = max($k === 'dimezza' ? 1 : 0, min($k === 'dimezza' ? 3650 : 1000, (int)($p[$k] ?? $v)));
    // 2.52.0: "Chi è sul sito adesso" (spento di partenza: si accende dopo aver aggiornato l'informativa), le pagine importanti
    // ([id, url], al massimo CRM_PAGINE_MAX), i dati di chi emette i preventivi (se la Vetrina non li ha), condizioni e giorni di validità.
    $pagine = [];
    foreach ((array)($c['pagine'] ?? []) as $x) if (is_array($x) && (int)($x['id'] ?? 0) > 0 && is_string($x['url'] ?? null) && $x['url'] !== '') $pagine[] = ['id' => (int)$x['id'], 'url' => (string)$x['url']];
    $em = is_array($c['emittente'] ?? null) ? $c['emittente'] : [];
    $emittente = [];
    foreach (['nome', 'indirizzo', 'piva', 'email', 'telefono', 'logo'] as $k) $emittente[$k] = is_string($em[$k] ?? null) ? $em[$k] : '';
    return ['non_assegnati' => !empty($c['non_assegnati']), 'promemoria' => !array_key_exists('promemoria', $c) || !empty($c['promemoria']), 'punteggio' => $punti,
        'riconosci' => !empty($c['riconosci']), 'pagine' => array_slice($pagine, 0, 30), 'pagine_ultimo' => max(0, (int)($c['pagine_ultimo'] ?? 0)),
        'emittente' => $emittente, 'condizioni' => is_string($c['condizioni'] ?? null) ? $c['condizioni'] : CRM_PREVENTIVO_CONDIZIONI,
        'validita' => max(1, min(365, (int)($c['validita'] ?? 30))),
        // 2.54.0: l'area dei commerciali fuori dal pannello (/crm/), accesa di partenza (manuale tecnico 61.21).
        'area' => !array_key_exists('area', $c) || !empty($c['area']),
        // 2.55.0: l'aspetto di partenza dell'area (ogni utente sceglie il suo in "Il mio accesso"); Agenda a contrasto se manca.
        'aspetto' => in_array($c['aspetto'] ?? '', CRM_AREA_ASPETTI_ID, true) ? (string)$c['aspetto'] : 'agenda'];
}

/** 2.55.0: gli aspetti dell'area dei commerciali (descrizioni e colori in includes/area.php, CRM_AREA_ASPETTI). */
const CRM_AREA_ASPETTI_ID = ['chiaro', 'notte', 'cosmo', 'bottega', 'agenda'];
const CRM_AREA_ASPETTI_NOMI = ['chiaro' => 'Chiaro professionale', 'notte' => 'Notte', 'cosmo' => 'Cosmo', 'bottega' => 'Bottega calda', 'agenda' => 'Agenda a contrasto'];

/** Le condizioni di partenza dei preventivi (si cambiano in Impostazioni del CRM). */
const CRM_PREVENTIVO_CONDIZIONI = "Prezzi in euro, IVA esclusa salvo dove indicato.\nIl preventivo vale fino alla data di validità scritta sopra.\nPagamento: 50% all'accettazione, il resto alla consegna.";

function crm_imp_salva(array $nuovo): void {
    $c = crm_imp();
    foreach (['non_assegnati', 'promemoria', 'riconosci', 'area'] as $k) if (array_key_exists($k, $nuovo)) $c[$k] = (bool)$nuovo[$k];
    foreach (['pagine', 'emittente'] as $k) if (isset($nuovo[$k]) && is_array($nuovo[$k])) $c[$k] = $nuovo[$k];
    if (isset($nuovo['pagine_ultimo'])) $c['pagine_ultimo'] = max(0, (int)$nuovo['pagine_ultimo']);
    if (isset($nuovo['condizioni']) && is_string($nuovo['condizioni'])) $c['condizioni'] = $nuovo['condizioni'];
    if (isset($nuovo['validita'])) $c['validita'] = max(1, min(365, (int)$nuovo['validita']));
    if (isset($nuovo['aspetto']) && in_array($nuovo['aspetto'], CRM_AREA_ASPETTI_ID, true)) $c['aspetto'] = (string)$nuovo['aspetto'];
    if (isset($nuovo['punteggio']) && is_array($nuovo['punteggio'])) foreach (CRM_PUNTEGGIO_PARTENZA as $k => $v) if (isset($nuovo['punteggio'][$k])) $c['punteggio'][$k] = max($k === 'dimezza' ? 1 : 0, min($k === 'dimezza' ? 3650 : 1000, (int)$nuovo['punteggio'][$k]));
    save_setting('crm_imp', json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/** L'id dell'utente collegato (0 da riga di comando). */
function crm_uid(): int { return (int)($_SESSION['admin_user_id'] ?? 0); }

/** L'utente collegato è amministratore? Da riga di comando (cron, prove) sì. */
function crm_admin(): bool {
    if (!empty($GLOBALS['crm_sistema'])) return true; // le azioni delle automazioni: lavorano per il sito, non per chi è collegato
    // 2.54.0: nell'area dei commerciali fuori dal pannello (includes/area.php) l'utente l'ha già controllato l'area, con la sua sessione.
    if (isset($GLOBALS['crm_area'])) return ($GLOBALS['crm_area']['role'] ?? '') === 'admin';
    if (PHP_SAPI === 'cli' && !crm_uid()) return true;
    return function_exists('is_admin') && is_admin();
}

/**
 * La condizione SQL su quello che l'utente può vedere: l'amministratore tutto, il commerciale le righe sue (e quelle di
 * nessuno, se l'amministratore lo permette). $col: la colonna con il commerciale (già con l'alias).
 */
function crm_sql_miei(string $col): string {
    if (crm_admin()) return '1';
    $uid = crm_uid();
    return '(' . $col . ' = ' . $uid . (crm_imp()['non_assegnati'] ? ' OR ' . $col . ' = 0' : '') . ')';
}

/** Gli utenti a cui si assegna: commerciali e amministratori (id => nome). */
function crm_commerciali(): array {
    $out = [];
    foreach (db()->query('SELECT id, username, display_name, role FROM ' . tbl('users') . " WHERE role IN ('admin', 'commerciale') ORDER BY role = 'commerciale' DESC, display_name, username")->fetchAll() as $u) {
        $out[(int)$u['id']] = ($u['display_name'] ?: $u['username']) . ($u['role'] === 'admin' ? ' (amministratore)' : '');
    }
    return $out;
}

/** Il commerciale da scrivere su una riga nuova o cambiata: il commerciale mette sempre sé stesso; l'amministratore sceglie. */
function crm_commerciale_scelto($valore, int $prima = -1): int {
    if (!crm_admin()) return $prima >= 0 ? $prima : crm_uid();
    $v = is_scalar($valore) && preg_match('/^\d{1,9}$/', (string)$valore) ? (int)$valore : 0;
    return $v && isset(crm_commerciali()[$v]) ? $v : 0;
}

function crm_intero($v): int { return is_scalar($v) && preg_match('/^\d{1,9}$/', trim((string)$v)) ? (int)$v : 0; }

/**
 * Un testo dal modulo: senza caratteri di controllo, con le emoji come entità (colonne a tre byte). I campi corti (nomi,
 * titoli: possono finire nelle email) perdono i tag; i testi lunghi (note, chiamate, motivi) restano come scritti, anche
 * "prezzo < 100": all'uscita passano sempre da h().
 */
function crm_pulito($v, int $max): string {
    $s = is_scalar($v) ? (string)$v : '';
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
    $s = trim($max > 255 ? $s : strip_tags($s));
    return mb_substr(newsletter_4byte_dentro($s), 0, $max);
}

/** Un testo salvato, pronto per h(): le entità delle emoji tornano caratteri. */
function crm_vedi($s): string { return newsletter_4byte_fuori((string)$s); }

function crm_data_valida($v): ?string {
    $s = is_string($v) ? trim($v) : '';
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1]) || (int)$m[1] < 2000 || (int)$m[1] > 2100) return null;
    return $s;
}

function crm_ora_valida($v): string {
    $s = is_string($v) ? trim($v) : '';
    return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s) ? $s : '';
}

/** Un importo in euro: "1.250,50", "1250.5", "1250" -> 1250.5; vuoto -> null; storto -> false. */
function crm_euro($v) {
    $s = is_scalar($v) ? trim(str_replace(["\u{20AC}", ' '], '', (string)$v)) : '';
    if ($s === '') return null;
    if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $s)) $s = str_replace(['.', ','], ['', '.'], $s);
    else $s = str_replace(',', '.', $s);
    if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $s)) return false;
    return (float)$s;
}

function crm_euro_testo($v): string { return $v === null || $v === '' ? '' : number_format((float)$v, 2, ',', '.') . ' euro'; }

// ------------------------------------------------------------
// Fasi
// ------------------------------------------------------------

function crm_fasi(): array {
    crm_tabelle_ok();
    $out = [];
    foreach (db()->query('SELECT * FROM ' . tbl('crm_fasi') . ' ORDER BY ordine, id')->fetchAll() as $f) { $f['id'] = (int)$f['id']; $out[$f['id']] = $f; }
    return $out;
}

function crm_fase_nome(int $id): string { $f = crm_fasi()[$id] ?? null; return $f ? crm_vedi($f['nome']) : 'fase tolta'; }

function crm_fase_prima_aperta(): int {
    foreach (crm_fasi() as $f) if ($f['tipo'] === 'aperta') return $f['id'];
    return (int)array_key_first(crm_fasi());
}

function crm_fase_salva(int $id, string $nome, string $tipo): void {
    $nome = crm_pulito($nome, 60);
    if ($nome === '') throw new InvalidArgumentException('scrivi il nome della fase.');
    if (!isset(CRM_FASI_TIPI[$tipo])) $tipo = 'aperta';
    if ($id) {
        db()->prepare('UPDATE ' . tbl('crm_fasi') . ' SET nome = ?, tipo = ? WHERE id = ?')->execute([$nome, $tipo, $id]);
        return;
    }
    if (count(crm_fasi()) >= CRM_FASI_MAX) throw new InvalidArgumentException('al massimo ' . CRM_FASI_MAX . ' fasi.');
    $o = (int)db()->query('SELECT COALESCE(MAX(ordine), 0) + 1 FROM ' . tbl('crm_fasi'))->fetchColumn();
    db()->prepare('INSERT INTO ' . tbl('crm_fasi') . ' (nome, tipo, ordine, creato) VALUES (?, ?, ?, NOW())')->execute([$nome, $tipo, $o]);
}

function crm_fase_sposta(int $id, int $verso): void {
    $ids = array_keys(crm_fasi());
    $i = array_search($id, $ids, true);
    if ($i === false || !isset($ids[$i + $verso])) return;
    [$ids[$i], $ids[$i + $verso]] = [$ids[$i + $verso], $ids[$i]];
    $st = db()->prepare('UPDATE ' . tbl('crm_fasi') . ' SET ordine = ? WHERE id = ?');
    foreach ($ids as $k => $f) $st->execute([$k + 1, $f]);
}

function crm_fase_elimina(int $id): void {
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('crm_trattative') . ' WHERE fase_id = ?');
    $st->execute([$id]);
    if ((int)$st->fetchColumn()) throw new InvalidArgumentException('ci sono trattative in questa fase: spostale prima in un\'altra.');
    if (count(crm_fasi()) <= 2) throw new InvalidArgumentException('servono almeno due fasi.');
    db()->prepare('DELETE FROM ' . tbl('crm_fasi') . ' WHERE id = ?')->execute([$id]);
}

// ------------------------------------------------------------
// Persone (i contatti della newsletter, con le colonne del CRM)
// ------------------------------------------------------------

/** La riga del CRM di un contatto (creata vuota se manca). */
function crm_persona_riga(int $id): array {
    db()->prepare('INSERT IGNORE INTO ' . tbl('crm_persone') . ' (contatto_id, creato, aggiornato) VALUES (?, NOW(), NOW())')->execute([$id]);
    $st = db()->prepare('SELECT * FROM ' . tbl('crm_persone') . ' WHERE contatto_id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: [];
}

/** Un contatto con i dati del CRM, se l'utente può vederlo; altrimenti null. */
function crm_persona(int $id): ?array {
    if ($id <= 0) return null;
    crm_tabelle_ok();
    $st = db()->prepare('SELECT i.*, COALESCE(p.telefono, \'\') AS telefono, COALESCE(p.ruolo, \'\') AS ruolo, COALESCE(p.azienda_id, 0) AS azienda_id,
        COALESCE(p.commerciale_id, 0) AS commerciale_id, COALESCE(p.punteggio, 0) AS punteggio, p.punteggio_at, COALESCE(p.non_contattare, 0) AS non_contattare, a.nome AS azienda
        FROM ' . tbl('newsletter_iscritti') . ' i LEFT JOIN ' . tbl('crm_persone') . ' p ON p.contatto_id = i.id LEFT JOIN ' . tbl('crm_aziende') . ' a ON a.id = p.azienda_id
        WHERE i.id = ? AND ' . crm_sql_miei('COALESCE(p.commerciale_id, 0)'));
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/** Il consenso in parole, per la scheda: [vero se riceve le newsletter, testo]. */
function crm_consenso_testo(array $c): array {
    switch ($c['stato']) {
        case 'attivo': return [true, 'Iscritto alla newsletter: riceve le campagne e le automazioni' . ($c['consenso_at'] ? ' (consenso del ' . date('d/m/Y', strtotime((string)$c['consenso_at'])) . ')' : '') . '.'];
        case 'in_attesa': return [false, 'Ha chiesto di iscriversi ma non ha ancora confermato dal link dell\'email: per ora non riceve newsletter.'];
        case 'solo_crm': return [false, 'Nessun consenso alla newsletter: è solo nel CRM e non riceve campagne né automazioni.'];
    }
    return [false, 'In lista nera (' . (function_exists('newsletter_motivo_testo') ? newsletter_motivo_testo($c) : $c['stato']) . '): non riceve newsletter, e solo lui può iscriversi di nuovo dal modulo del sito.'];
}

/**
 * Crea un contatto dal CRM. $d: email (obbligatoria), nome, cognome, telefono, ruolo, azienda_id, commerciale_id,
 * consenso (vero se ha dato il consenso alla newsletter) e consenso_fonte. Senza consenso nasce con lo stato 'solo_crm'.
 * Ritorna ['id' => id] oppure ['esiste' => id] se l'email c'è già (l'id solo se l'utente può vederlo, 0 altrimenti).
 */
function crm_persona_crea(array $d): array {
    crm_tabelle_ok();
    $email = mb_strtolower(trim(is_string($d['email'] ?? null) ? $d['email'] : ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\x00-\x1F\x7F<>"]/', $email) || strlen($email) > 190) throw new InvalidArgumentException('scrivi un indirizzo email valido (per esempio: mario.rossi@esempio.it).');
    $ce = db()->prepare('SELECT id FROM ' . tbl('newsletter_iscritti') . ' WHERE email = ? AND proprietario_id = 0');
    $ce->execute([$email]);
    if ($gia = (int)$ce->fetchColumn()) return ['esiste' => crm_persona($gia) ? $gia : 0];
    $consenso = !empty($d['consenso']);
    $fonte = crm_pulito($d['consenso_fonte'] ?? '', 200);
    if ($consenso && $fonte === '') throw new InvalidArgumentException('hai segnato il consenso alla newsletter: scrivi anche come l\'ha dato (per esempio: al telefono il 30 novembre, modulo firmato in negozio).');
    $azienda = crm_intero($d['azienda_id'] ?? 0);
    if ($azienda && !crm_azienda($azienda)) $azienda = 0;
    $ora = date('Y-m-d H:i:s');
    // 2.69.0: un contatto del CRM conta per il limite del piano gratuito (includes/limiti.php del nucleo), con il lucchetto.
    $lim = function_exists('limiti_lucchetto_prendi');
    if ($lim && !limiti_lucchetto_prendi()) throw new InvalidArgumentException(limiti_contatti_messaggio());
    try {
        if ($lim && !limiti_contatti_ammessi(1)) throw new InvalidArgumentException(lcfirst(limiti_contatti_messaggio()));
        db()->prepare('INSERT INTO ' . tbl('newsletter_iscritti') . " (email, nome, cognome, stato, fonte, consenso_versione, creato, aggiornato) VALUES (?, ?, ?, 'solo_crm', 'crm', '', ?, ?)")
            ->execute([$email, crm_pulito($d['nome'] ?? '', 100), crm_pulito($d['cognome'] ?? '', 100), $ora, $ora]);
        $id = (int)db()->lastInsertId();
    } finally { if ($lim) limiti_lucchetto_lascia(); }
    newsletter_storia_scrivi($id, 'creato', 'Creato nel CRM, senza consenso alla newsletter');
    db()->prepare('INSERT INTO ' . tbl('crm_persone') . ' (contatto_id, telefono, ruolo, azienda_id, commerciale_id, creato, aggiornato) VALUES (?, ?, ?, ?, ?, NOW(), NOW())')
        ->execute([$id, crm_pulito($d['telefono'] ?? '', 40), crm_pulito($d['ruolo'] ?? '', 100), $azienda, crm_commerciale_scelto($d['commerciale_id'] ?? 0)]);
    if ($consenso) crm_consenso_registra($id, $fonte);
    return ['id' => $id];
}

/** Salva i dati della scheda (nome, cognome, telefono, ruolo, azienda; il commerciale solo l'amministratore). */
function crm_persona_salva(int $id, array $d): void {
    $p = crm_persona($id);
    if (!$p) throw new InvalidArgumentException('contatto non trovato.');
    db()->prepare('UPDATE ' . tbl('newsletter_iscritti') . ' SET nome = ?, cognome = ?, aggiornato = NOW() WHERE id = ?')->execute([crm_pulito($d['nome'] ?? '', 100), crm_pulito($d['cognome'] ?? '', 100), $id]);
    $azienda = crm_intero($d['azienda_id'] ?? 0);
    if ($azienda && !crm_azienda($azienda)) $azienda = (int)$p['azienda_id'];
    crm_persona_riga($id);
    db()->prepare('UPDATE ' . tbl('crm_persone') . ' SET telefono = ?, ruolo = ?, azienda_id = ?, commerciale_id = ?, non_contattare = ?, aggiornato = NOW() WHERE contatto_id = ?')
        ->execute([crm_pulito($d['telefono'] ?? '', 40), crm_pulito($d['ruolo'] ?? '', 100), $azienda, crm_commerciale_scelto($d['commerciale_id'] ?? 0, (int)$p['commerciale_id']), empty($d['non_contattare']) ? 0 : 1, $id]);
    // 2.50.0: "non vuole essere contattato" scritto nella cronologia quando cambia.
    if (empty($d['non_contattare']) !== empty($p['non_contattare'])) crm_nota_scrivi(['contatto_id' => $id], 'nota', empty($d['non_contattare']) ? 'Può di nuovo essere contattato dal CRM.' : 'Ha chiesto di non essere contattato: dal CRM non partono più email.');
}

/** Il commerciale prende in carico un contatto senza commerciale (se l'amministratore permette di vedere quelli di nessuno). */
function crm_persona_prendi(int $id): bool {
    if (!crm_persona($id)) return false;
    crm_persona_riga($id);
    $st = db()->prepare('UPDATE ' . tbl('crm_persone') . ' SET commerciale_id = ?, aggiornato = NOW() WHERE contatto_id = ? AND commerciale_id = 0');
    $st->execute([crm_uid(), $id]);
    return $st->rowCount() === 1;
}

/**
 * Registra a mano il consenso alla newsletter (dal CRM: telefonata, modulo di carta...). Solo per chi è solo nel CRM o
 * aspetta la conferma: chi si è disiscritto o è in lista nera non si riscrive da qui. Scrive il registro dei consensi
 * (tipo 'crm_mano', con l'utente e la fonte), la storia, la lista principale, e fa partire le automazioni "Si iscrive".
 */
function crm_consenso_registra(int $id, string $fonte): void {
    $fonte = crm_pulito($fonte, 200);
    if ($fonte === '') throw new InvalidArgumentException('scrivi come ha dato il consenso (per esempio: al telefono il 30 novembre).');
    $st = db()->prepare('SELECT * FROM ' . tbl('newsletter_iscritti') . ' WHERE id = ?');
    $st->execute([$id]);
    $c = $st->fetch();
    if (!$c) throw new InvalidArgumentException('contatto non trovato.');
    if ($c['stato'] === 'attivo') throw new InvalidArgumentException('è già iscritto alla newsletter.');
    if (!in_array($c['stato'], ['solo_crm', 'in_attesa'], true)) throw new InvalidArgumentException('questo contatto è in lista nera (si è disiscritto, o il suo indirizzo rifiuta le email): il consenso lo può dare di nuovo solo lui, iscrivendosi dal modulo del sito.');
    $chi = (string)($_SESSION['admin_username'] ?? 'cron');
    // 2.69.0: chi aspetta la conferma (in_attesa) non conta per il limite del piano gratuito; diventare iscritto sì.
    $lim = $c['stato'] === 'in_attesa' && function_exists('limiti_lucchetto_prendi');
    if ($lim) limiti_lucchetto_prendi();
    try {
        if ($lim && !limiti_contatti_ammessi(1)) throw new InvalidArgumentException(lcfirst(limiti_contatti_messaggio()));
        db()->prepare("UPDATE " . tbl('newsletter_iscritti') . " SET stato = 'attivo', opt_in = 1, consenso_at = NOW(), consenso_versione = 'crm', aggiornato = NOW() WHERE id = ? AND stato IN ('solo_crm', 'in_attesa')")->execute([$id]);
    } finally { if ($lim) limiti_lucchetto_lascia(); }
    db()->prepare('INSERT INTO ' . tbl('newsletter_consensi') . " (contatto_id, tipo, testo, form_id, ip, creato) VALUES (?, 'crm_mano', ?, 0, ?, NOW())")
        ->execute([$id, mb_substr('Consenso registrato a mano nel CRM da ' . $chi . '. Fonte: ' . $fonte, 0, 2000), function_exists('sicurezza_ip') ? sicurezza_ip() : '']);
    newsletter_storia_scrivi($id, 'iscrizione', mb_substr('Consenso alla newsletter registrato nel CRM da ' . $chi . ': ' . $fonte, 0, 255));
    crm_nota_scrivi(['contatto_id' => $id], 'consenso', 'Consenso alla newsletter registrato: ' . $fonte);
    newsletter_in_lista($id, newsletter_lista_principale());
    if (function_exists('newsletter_flussi_innesco')) newsletter_flussi_innesco('iscrizione', 0, $id);
}

/**
 * L'elenco dei contatti del CRM. $f: cerca, fase (ha una trattativa aperta in questa fase), commerciale (-1 = nessuno),
 * tag, punteggio (minimo), azienda, consenso (si | no), pagina. Ritorna ['righe', 'totale'].
 */
function crm_persone_elenco(array $f): array {
    crm_tabelle_ok();
    $w = [crm_sql_miei('COALESCE(p.commerciale_id, 0)')];
    $par = [];
    $cerca = trim(is_string($f['cerca'] ?? null) ? $f['cerca'] : '');
    if ($cerca !== '') {
        $l = '%' . addcslashes(mb_substr($cerca, 0, 100), '%_\\') . '%';
        $w[] = '(i.email LIKE ? OR i.nome LIKE ? OR i.cognome LIKE ? OR CONCAT(i.nome, \' \', i.cognome) LIKE ? OR a.nome LIKE ? OR p.telefono LIKE ?)';
        array_push($par, $l, $l, $l, $l, $l, $l);
    }
    if (($fase = crm_intero($f['fase'] ?? 0)) > 0) { $w[] = 'EXISTS (SELECT 1 FROM ' . tbl('crm_trattative') . ' t WHERE t.contatto_id = i.id AND t.fase_id = ?)'; $par[] = $fase; }
    $comm = is_scalar($f['commerciale'] ?? null) ? (string)$f['commerciale'] : '';
    if ($comm === '-1') $w[] = 'COALESCE(p.commerciale_id, 0) = 0';
    elseif (($cid = crm_intero($comm)) > 0) { $w[] = 'p.commerciale_id = ?'; $par[] = $cid; }
    if (($tag = crm_intero($f['tag'] ?? 0)) > 0) { $w[] = 'EXISTS (SELECT 1 FROM ' . tbl('newsletter_contatti_tag') . ' ct WHERE ct.contatto_id = i.id AND ct.tag_id = ?)'; $par[] = $tag; }
    if (($pu = crm_intero($f['punteggio'] ?? 0)) > 0) { $w[] = 'COALESCE(p.punteggio, 0) >= ?'; $par[] = $pu; }
    if (($az = crm_intero($f['azienda'] ?? 0)) > 0) { $w[] = 'p.azienda_id = ?'; $par[] = $az; }
    $cons = (string)($f['consenso'] ?? '');
    if ($cons === 'si') $w[] = "i.stato = 'attivo'"; elseif ($cons === 'no') $w[] = "i.stato <> 'attivo'";
    $where = implode(' AND ', $w);
    $da = ' FROM ' . tbl('newsletter_iscritti') . ' i LEFT JOIN ' . tbl('crm_persone') . ' p ON p.contatto_id = i.id LEFT JOIN ' . tbl('crm_aziende') . ' a ON a.id = p.azienda_id';
    $st = db()->prepare("SELECT COUNT(*) $da WHERE $where");
    $st->execute($par);
    $tot = (int)$st->fetchColumn();
    $pag = max(1, crm_intero($f['pagina'] ?? 1));
    $lim = max(1, min(50000, (int)($f['limite'] ?? CRM_PER_PAGINA))); // 2.50.0: l'esportazione in CSV li vuole tutti
    $ord = (string)($f['ordine'] ?? '') === 'punteggio' ? 'COALESCE(p.punteggio, 0) DESC, i.id DESC' : 'GREATEST(i.aggiornato, COALESCE(p.aggiornato, i.aggiornato)) DESC, i.id DESC';
    $st = db()->prepare("SELECT i.id, i.email, i.nome, i.cognome, i.stato, COALESCE(p.telefono, '') AS telefono, COALESCE(p.ruolo, '') AS ruolo, COALESCE(p.punteggio, 0) AS punteggio, COALESCE(p.commerciale_id, 0) AS commerciale_id, a.id AS azienda_id, a.nome AS azienda,
        (SELECT f.nome FROM " . tbl('crm_trattative') . ' t JOIN ' . tbl('crm_fasi') . " f ON f.id = t.fase_id WHERE t.contatto_id = i.id AND t.chiusa_at IS NULL ORDER BY t.aggiornato DESC LIMIT 1) AS fase
        $da WHERE $where ORDER BY $ord LIMIT " . $lim . ' OFFSET ' . (($pag - 1) * $lim));
    $st->execute($par);
    return ['righe' => $st->fetchAll(), 'totale' => $tot, 'pagina' => $pag];
}

// ------------------------------------------------------------
// Aziende
// ------------------------------------------------------------

function crm_azienda(int $id): ?array {
    if ($id <= 0) return null;
    crm_tabelle_ok();
    $st = db()->prepare('SELECT * FROM ' . tbl('crm_aziende') . ' a WHERE a.id = ? AND ' . crm_sql_miei('a.commerciale_id'));
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function crm_aziende_tutte(): array {
    crm_tabelle_ok();
    return db()->query('SELECT a.id, a.nome FROM ' . tbl('crm_aziende') . ' a WHERE ' . crm_sql_miei('a.commerciale_id') . ' ORDER BY a.nome LIMIT 2000')->fetchAll(PDO::FETCH_KEY_PAIR);
}

function crm_aziende_elenco(string $cerca, int $pagina = 1): array {
    crm_tabelle_ok();
    $w = crm_sql_miei('a.commerciale_id');
    $par = [];
    if (trim($cerca) !== '') { $l = '%' . addcslashes(mb_substr(trim($cerca), 0, 100), '%_\\') . '%'; $w .= ' AND (a.nome LIKE ? OR a.piva LIKE ? OR a.sito LIKE ?)'; array_push($par, $l, $l, $l); }
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('crm_aziende') . " a WHERE $w"); $st->execute($par); $tot = (int)$st->fetchColumn();
    $pagina = max(1, $pagina);
    $st = db()->prepare('SELECT a.*, (SELECT COUNT(*) FROM ' . tbl('crm_persone') . ' p WHERE p.azienda_id = a.id) AS persone, (SELECT COUNT(*) FROM ' . tbl('crm_trattative') . ' t WHERE t.azienda_id = a.id AND t.chiusa_at IS NULL) AS aperte FROM ' . tbl('crm_aziende') . " a WHERE $w ORDER BY a.nome LIMIT " . CRM_PER_PAGINA . ' OFFSET ' . (($pagina - 1) * CRM_PER_PAGINA));
    $st->execute($par);
    return ['righe' => $st->fetchAll(), 'totale' => $tot, 'pagina' => $pagina];
}

function crm_azienda_salva(int $id, array $d): int {
    $nome = crm_pulito($d['nome'] ?? '', 190);
    if ($nome === '') throw new InvalidArgumentException('scrivi il nome dell\'azienda.');
    $piva = preg_replace('/[^A-Za-z0-9]/', '', is_string($d['piva'] ?? null) ? $d['piva'] : '') ?? '';
    if (strlen($piva) > 20) throw new InvalidArgumentException('la partita IVA ha al massimo 20 caratteri.');
    $sito = trim(is_string($d['sito'] ?? null) ? $d['sito'] : '');
    if ($sito !== '' && !preg_match('~^https?://~i', $sito)) $sito = 'https://' . $sito;
    if ($sito !== '' && (!filter_var($sito, FILTER_VALIDATE_URL) || strlen($sito) > 255)) throw new InvalidArgumentException('il sito non sembra un indirizzo valido (per esempio: https://esempio.it).');
    $v = [$nome, strtoupper($piva), $sito, crm_pulito($d['telefono'] ?? '', 40), crm_pulito($d['indirizzo'] ?? '', 255), crm_pulito($d['note'] ?? '', 5000)];
    if ($id) {
        $a = crm_azienda($id);
        if (!$a) throw new InvalidArgumentException('azienda non trovata.');
        db()->prepare('UPDATE ' . tbl('crm_aziende') . ' SET nome = ?, piva = ?, sito = ?, telefono = ?, indirizzo = ?, note = ?, commerciale_id = ?, aggiornato = NOW() WHERE id = ?')
            ->execute(array_merge($v, [crm_commerciale_scelto($d['commerciale_id'] ?? 0, (int)$a['commerciale_id']), $id]));
        return $id;
    }
    db()->prepare('INSERT INTO ' . tbl('crm_aziende') . ' (nome, piva, sito, telefono, indirizzo, note, commerciale_id, creato, aggiornato) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())')
        ->execute(array_merge($v, [crm_commerciale_scelto($d['commerciale_id'] ?? 0)]));
    return (int)db()->lastInsertId();
}

function crm_azienda_persone(int $id): array {
    $st = db()->prepare('SELECT i.id, i.email, i.nome, i.cognome, i.stato, p.ruolo, p.telefono FROM ' . tbl('crm_persone') . ' p JOIN ' . tbl('newsletter_iscritti') . ' i ON i.id = p.contatto_id WHERE p.azienda_id = ? AND ' . crm_sql_miei('p.commerciale_id') . ' ORDER BY i.cognome, i.nome LIMIT 500');
    $st->execute([$id]);
    return $st->fetchAll();
}

// ------------------------------------------------------------
// Trattative
// ------------------------------------------------------------

function crm_trattativa(int $id): ?array {
    if ($id <= 0) return null;
    crm_tabelle_ok();
    $st = db()->prepare('SELECT t.*, i.email, i.nome, i.cognome, a.nome AS azienda FROM ' . tbl('crm_trattative') . ' t LEFT JOIN ' . tbl('newsletter_iscritti') . ' i ON i.id = t.contatto_id LEFT JOIN ' . tbl('crm_aziende') . ' a ON a.id = t.azienda_id WHERE t.id = ? AND ' . crm_sql_miei('t.commerciale_id'));
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/** Le trattative per la vista a colonne, raggruppate per fase. $f: commerciale, cerca. */
function crm_trattative_colonne(array $f = []): array {
    crm_tabelle_ok();
    $w = crm_sql_miei('t.commerciale_id');
    $par = [];
    if (($c = crm_intero($f['commerciale'] ?? 0)) > 0) { $w .= ' AND t.commerciale_id = ?'; $par[] = $c; }
    $cerca = trim(is_string($f['cerca'] ?? null) ? $f['cerca'] : '');
    if ($cerca !== '') { $l = '%' . addcslashes(mb_substr($cerca, 0, 100), '%_\\') . '%'; $w .= ' AND (t.titolo LIKE ? OR i.email LIKE ? OR a.nome LIKE ?)'; array_push($par, $l, $l, $l); }
    $st = db()->prepare('SELECT t.*, i.email, i.nome, i.cognome, a.nome AS azienda FROM ' . tbl('crm_trattative') . ' t LEFT JOIN ' . tbl('newsletter_iscritti') . ' i ON i.id = t.contatto_id LEFT JOIN ' . tbl('crm_aziende') . " a ON a.id = t.azienda_id WHERE $w AND (t.chiusa_at IS NULL OR t.chiusa_at > DATE_SUB(NOW(), INTERVAL 90 DAY)) ORDER BY t.ordine, t.id DESC LIMIT 1000");
    $st->execute($par);
    $col = [];
    foreach (crm_fasi() as $id => $fase) $col[$id] = ['fase' => $fase, 'voci' => [], 'valore' => 0.0];
    foreach ($st->fetchAll() as $t) {
        $fid = isset($col[(int)$t['fase_id']]) ? (int)$t['fase_id'] : crm_fase_prima_aperta();
        $col[$fid]['voci'][] = $t;
        $col[$fid]['valore'] += (float)$t['valore'];
    }
    return $col;
}

function crm_trattative_di(string $campo, int $id): array {
    if (!in_array($campo, ['contatto_id', 'azienda_id'], true)) return [];
    $st = db()->prepare('SELECT t.* FROM ' . tbl('crm_trattative') . " t WHERE t.$campo = ? AND " . crm_sql_miei('t.commerciale_id') . ' ORDER BY t.chiusa_at IS NULL DESC, t.aggiornato DESC LIMIT 200');
    $st->execute([$id]);
    return $st->fetchAll();
}

/** Crea o modifica una trattativa. Il cambio di fase passa da crm_trattativa_sposta() (motivo, innesco). */
function crm_trattativa_salva(int $id, array $d): int {
    $titolo = crm_pulito($d['titolo'] ?? '', 190);
    if ($titolo === '') throw new InvalidArgumentException('scrivi il titolo della trattativa (per esempio: Sito nuovo per il ristorante).');
    $contatto = crm_intero($d['contatto_id'] ?? 0);
    if ($contatto && !crm_persona($contatto)) throw new InvalidArgumentException('la persona scelta non c\'è (o non è tra i tuoi contatti).');
    $azienda = crm_intero($d['azienda_id'] ?? 0);
    if ($azienda && !crm_azienda($azienda)) throw new InvalidArgumentException('l\'azienda scelta non c\'è (o non è tra le tue).');
    if (!$contatto && !$azienda) throw new InvalidArgumentException('scegli la persona o l\'azienda della trattativa.');
    $valore = crm_euro($d['valore'] ?? '');
    if ($valore === false) throw new InvalidArgumentException('il valore va scritto in euro, solo numeri (per esempio: 1.250,00).');
    $chiusuraIn = is_string($d['chiusura'] ?? null) ? trim($d['chiusura']) : '';
    $chiusura = $chiusuraIn === '' ? null : crm_data_valida($chiusuraIn);
    if ($chiusuraIn !== '' && $chiusura === null) throw new InvalidArgumentException('la data prevista di chiusura non è valida.');
    if ($id) {
        $t = crm_trattativa($id);
        if (!$t) throw new InvalidArgumentException('trattativa non trovata.');
        db()->prepare('UPDATE ' . tbl('crm_trattative') . ' SET titolo = ?, contatto_id = ?, azienda_id = ?, valore = ?, chiusura = ?, commerciale_id = ?, aggiornato = NOW() WHERE id = ?')
            ->execute([$titolo, $contatto, $azienda, $valore, $chiusura, crm_commerciale_scelto($d['commerciale_id'] ?? 0, (int)$t['commerciale_id']), $id]);
        $fase = crm_intero($d['fase_id'] ?? 0);
        if ($fase && $fase !== (int)$t['fase_id']) crm_trattativa_sposta($id, $fase, is_string($d['motivo'] ?? null) ? $d['motivo'] : '');
        return $id;
    }
    $fase = crm_intero($d['fase_id'] ?? 0);
    if (!isset(crm_fasi()[$fase])) $fase = crm_fase_prima_aperta();
    if (crm_fasi()[$fase]['tipo'] !== 'aperta') $fase = crm_fase_prima_aperta(); // una trattativa nasce aperta: poi si sposta
    db()->prepare('INSERT INTO ' . tbl('crm_trattative') . ' (titolo, contatto_id, azienda_id, valore, chiusura, commerciale_id, fase_id, ordine, creato, aggiornato) VALUES (?, ?, ?, ?, ?, ?, ?, 0, NOW(), NOW())')
        ->execute([$titolo, $contatto, $azienda, $valore, $chiusura, crm_commerciale_scelto($d['commerciale_id'] ?? 0), $fase]);
    $nuovo = (int)db()->lastInsertId();
    crm_nota_scrivi(['contatto_id' => $contatto, 'azienda_id' => $azienda, 'trattativa_id' => $nuovo], 'fase', 'Trattativa «' . crm_vedi($titolo) . '» aperta nella fase «' . crm_fase_nome($fase) . '»');
    if ($contatto) crm_innesco('crm_fase', $fase, $contatto);
    return $nuovo;
}

/**
 * Sposta una trattativa in un'altra fase. Persa vuole il motivo; Vinta e Persa la chiudono (chiusa_at). Scrive la nota nella
 * cronologia e fa partire le automazioni "La trattativa entra nella fase" per la persona (solo se è iscritta: il consenso).
 */
function crm_trattativa_sposta(int $id, int $fase, string $motivo = '', ?int $posto = null): void {
    $t = crm_trattativa($id);
    if (!$t) throw new InvalidArgumentException('trattativa non trovata.');
    $fasi = crm_fasi();
    if (!isset($fasi[$fase])) throw new InvalidArgumentException('la fase scelta non c\'è.');
    $motivo = crm_pulito($motivo, 255);
    if ($fasi[$fase]['tipo'] === 'persa' && $motivo === '') throw new InvalidArgumentException('scrivi perché la trattativa è persa (per esempio: prezzo troppo alto, ha scelto un altro).');
    if ($fase === (int)$t['fase_id']) {
        if ($posto !== null) crm_trattativa_ordina($fase, $id, $posto);
        return;
    }
    $chiude = $fasi[$fase]['tipo'] !== 'aperta';
    db()->prepare('UPDATE ' . tbl('crm_trattative') . ' SET fase_id = ?, motivo_persa = ?, chiusa_at = ' . ($chiude ? 'NOW()' : 'NULL') . ', aggiornato = NOW() WHERE id = ?')
        ->execute([$fase, $fasi[$fase]['tipo'] === 'persa' ? $motivo : '', $id]);
    if ($posto !== null) crm_trattativa_ordina($fase, $id, $posto);
    crm_nota_scrivi(['contatto_id' => (int)$t['contatto_id'], 'azienda_id' => (int)$t['azienda_id'], 'trattativa_id' => $id], 'fase',
        'Trattativa «' . crm_vedi($t['titolo']) . '»: da «' . crm_fase_nome((int)$t['fase_id']) . '» a «' . crm_fase_nome($fase) . '»' . ($motivo !== '' && $fasi[$fase]['tipo'] === 'persa' ? '. Motivo: ' . crm_vedi($motivo) : ''));
    if ((int)$t['contatto_id']) crm_innesco('crm_fase', $fase, (int)$t['contatto_id']);
}

/** Mette la trattativa al posto $posto (da 0) nella sua colonna e rinumera la colonna. */
function crm_trattativa_ordina(int $fase, int $id, int $posto): void {
    $st = db()->prepare('SELECT id FROM ' . tbl('crm_trattative') . ' WHERE fase_id = ? AND id <> ? ORDER BY ordine, id DESC');
    $st->execute([$fase, $id]);
    $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    array_splice($ids, max(0, min(count($ids), $posto)), 0, [$id]);
    $up = db()->prepare('UPDATE ' . tbl('crm_trattative') . ' SET ordine = ? WHERE id = ?');
    foreach ($ids as $k => $t) $up->execute([$k, $t]);
}

function crm_trattativa_elimina(int $id): void {
    if (!crm_trattativa($id)) throw new InvalidArgumentException('trattativa non trovata.');
    db()->prepare('DELETE FROM ' . tbl('crm_trattative') . ' WHERE id = ?')->execute([$id]);
    db()->prepare('UPDATE ' . tbl('crm_compiti') . ' SET trattativa_id = 0 WHERE trattativa_id = ?')->execute([$id]);
}

// ------------------------------------------------------------
// Compiti
// ------------------------------------------------------------

function crm_compito(int $id): ?array {
    if ($id <= 0) return null;
    crm_tabelle_ok();
    $st = db()->prepare('SELECT c.*, i.email, i.nome, i.cognome, a.nome AS azienda FROM ' . tbl('crm_compiti') . ' c LEFT JOIN ' . tbl('newsletter_iscritti') . ' i ON i.id = c.contatto_id LEFT JOIN ' . tbl('crm_aziende') . ' a ON a.id = c.azienda_id WHERE c.id = ? AND ' . crm_sql_miei('c.commerciale_id'));
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/**
 * I compiti. $f: vista (oggi = scaduti e di oggi, aperti, fatti), commerciale (solo per l'amministratore; 0 tutti, -1 di
 * nessuno), contatto, azienda, trattativa, miei (vero: solo i miei anche per l'amministratore).
 */
function crm_compiti(array $f = []): array {
    crm_tabelle_ok();
    $w = [crm_sql_miei('c.commerciale_id')];
    $par = [];
    $vista = (string)($f['vista'] ?? 'aperti');
    if ($vista === 'oggi') { $w[] = 'c.fatto_at IS NULL AND c.scadenza IS NOT NULL AND c.scadenza <= ?'; $par[] = date('Y-m-d 23:59:59'); }
    elseif ($vista === 'fatti') $w[] = 'c.fatto_at IS NOT NULL';
    elseif ($vista !== 'tutti') $w[] = 'c.fatto_at IS NULL';
    if (!empty($f['miei'])) { $w[] = 'c.commerciale_id = ?'; $par[] = crm_uid(); }
    elseif (crm_admin()) {
        $cm = is_scalar($f['commerciale'] ?? null) ? (string)$f['commerciale'] : '';
        if ($cm === '-1') $w[] = 'c.commerciale_id = 0';
        elseif (($ci = crm_intero($cm)) > 0) { $w[] = 'c.commerciale_id = ?'; $par[] = $ci; }
    }
    foreach (['contatto' => 'contatto_id', 'azienda' => 'azienda_id', 'trattativa' => 'trattativa_id'] as $k => $col) if (($v = crm_intero($f[$k] ?? 0)) > 0) { $w[] = "c.$col = ?"; $par[] = $v; }
    $ord = $vista === 'fatti' ? 'c.fatto_at DESC' : 'c.scadenza IS NULL, c.scadenza, c.id';
    $st = db()->prepare('SELECT c.*, i.email, i.nome, i.cognome, a.nome AS azienda FROM ' . tbl('crm_compiti') . ' c LEFT JOIN ' . tbl('newsletter_iscritti') . ' i ON i.id = c.contatto_id LEFT JOIN ' . tbl('crm_aziende') . ' a ON a.id = c.azienda_id WHERE ' . implode(' AND ', $w) . " ORDER BY $ord LIMIT " . max(1, min(1000, (int)($f['quanti'] ?? 300))));
    $st->execute($par);
    return $st->fetchAll();
}

/**
 * Crea o modifica un compito. $d: tipo, titolo, contatto_id, azienda_id, trattativa_id, commerciale_id, scadenza (data),
 * ora, note. $origine: da dove nasce (per esempio "automazione «Benvenuto»"); $daCron: senza controllo dei permessi.
 */
function crm_compito_salva(int $id, array $d, string $origine = '', bool $daCron = false): int {
    $tipo = isset(CRM_TIPI_COMPITO[$d['tipo'] ?? '']) ? (string)$d['tipo'] : 'chiama';
    $titolo = crm_pulito($d['titolo'] ?? '', 190);
    if ($titolo === '') $titolo = CRM_TIPI_COMPITO[$tipo];
    $contatto = crm_intero($d['contatto_id'] ?? 0);
    $azienda = crm_intero($d['azienda_id'] ?? 0);
    $tratt = crm_intero($d['trattativa_id'] ?? 0);
    if (!$daCron) {
        if ($contatto && !crm_persona($contatto)) throw new InvalidArgumentException('la persona scelta non c\'è (o non è tra i tuoi contatti).');
        if ($azienda && !crm_azienda($azienda)) throw new InvalidArgumentException('l\'azienda scelta non c\'è (o non è tra le tue).');
        if ($tratt && !crm_trattativa($tratt)) throw new InvalidArgumentException('la trattativa scelta non c\'è (o non è tra le tue).');
    }
    $dataIn = is_string($d['scadenza'] ?? null) ? trim($d['scadenza']) : '';
    $data = $dataIn === '' ? null : crm_data_valida($dataIn);
    if ($dataIn !== '' && $data === null) throw new InvalidArgumentException('la data di scadenza non è valida.');
    $oraIn = is_string($d['ora'] ?? null) ? trim($d['ora']) : '';
    $ora = crm_ora_valida($oraIn);
    if ($oraIn !== '' && $ora === '') throw new InvalidArgumentException('l\'ora non è valida (per esempio: 09:30).');
    $scadenza = $data === null ? null : $data . ' ' . ($ora !== '' ? $ora : '09:00') . ':00';
    $note = crm_pulito($d['note'] ?? '', 5000);
    // 2.50.0: durata e luogo (per il calendario e il file .ics) e il promemoria per email (minuti prima, da una scelta fissa).
    $durata = crm_intero($d['durata'] ?? 60) ?: 60;
    $durata = max(5, min(1440, $durata));
    $luogo = crm_pulito($d['luogo'] ?? '', 255);
    $prom = crm_intero($d['promemoria_min'] ?? 0);
    if (!in_array($prom, [0, 10, 15, 30, 60, 120, 1440], true)) $prom = 0;
    if ($id) {
        $c = crm_compito($id);
        if (!$c) throw new InvalidArgumentException('attività non trovata.');
        $rifai = $scadenza !== $c['scadenza'] || $prom !== (int)($c['promemoria_min'] ?? 0); // promemoria da rimandare
        db()->prepare('UPDATE ' . tbl('crm_compiti') . ' SET tipo = ?, titolo = ?, contatto_id = ?, azienda_id = ?, trattativa_id = ?, commerciale_id = ?, scadenza = ?, note = ?, durata = ?, luogo = ?, promemoria_min = ?' . ($rifai ? ', promemoria_at = NULL' : '') . ', aggiornato = NOW() WHERE id = ?')
            ->execute([$tipo, $titolo, $contatto, $azienda, $tratt, crm_commerciale_scelto($d['commerciale_id'] ?? 0, (int)$c['commerciale_id']), $scadenza, $note, $durata, $luogo, $prom, $id]);
        return $id;
    }
    $comm = $daCron ? max(0, crm_intero($d['commerciale_id'] ?? 0)) : crm_commerciale_scelto($d['commerciale_id'] ?? 0);
    db()->prepare('INSERT INTO ' . tbl('crm_compiti') . ' (tipo, titolo, contatto_id, azienda_id, trattativa_id, commerciale_id, scadenza, note, origine, creato_da, durata, luogo, promemoria_min, creato, aggiornato) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())')
        ->execute([$tipo, $titolo, $contatto, $azienda, $tratt, $comm, $scadenza, $note, mb_substr(newsletter_4byte_dentro($origine), 0, 190), $daCron ? 0 : crm_uid(), $durata, $luogo, $prom]);
    return (int)db()->lastInsertId();
}

/** Chiude un compito con un esito (CRM_ESITI) e una nota facoltativa; fa partire l'innesco "Compito chiuso con esito". */
function crm_compito_chiudi(int $id, int $esito, string $nota = ''): void {
    $c = crm_compito($id);
    if (!$c) throw new InvalidArgumentException('attività non trovata.');
    if ($c['fatto_at']) throw new InvalidArgumentException('questa attività è già chiusa.');
    if (!isset(CRM_ESITI[$esito])) $esito = 1;
    $nota = crm_pulito($nota, 2000);
    $st = db()->prepare('UPDATE ' . tbl('crm_compiti') . ' SET fatto_at = NOW(), esito = ?, aggiornato = NOW() WHERE id = ? AND fatto_at IS NULL');
    $st->execute([CRM_ESITI[$esito][0], $id]);
    if ($st->rowCount() !== 1) return;
    crm_nota_scrivi(['contatto_id' => (int)$c['contatto_id'], 'azienda_id' => (int)$c['azienda_id'], 'trattativa_id' => (int)$c['trattativa_id']], 'compito',
        CRM_TIPI_COMPITO[$c['tipo']] . ' «' . crm_vedi($c['titolo']) . '» chiusa: ' . CRM_ESITI[$esito][1] . ($nota !== '' ? '. ' . crm_vedi($nota) : ''), CRM_ESITI[$esito][0]);
    if ((int)$c['contatto_id']) crm_innesco('crm_esito', $esito, (int)$c['contatto_id']);
}

function crm_compito_riapri(int $id): void {
    if (!crm_compito($id)) throw new InvalidArgumentException('attività non trovata.');
    db()->prepare("UPDATE " . tbl('crm_compiti') . " SET fatto_at = NULL, esito = '', aggiornato = NOW() WHERE id = ?")->execute([$id]);
}

function crm_compito_elimina(int $id): void {
    if (!crm_compito($id)) throw new InvalidArgumentException('attività non trovata.');
    db()->prepare('DELETE FROM ' . tbl('crm_compiti') . ' WHERE id = ?')->execute([$id]);
}

/** Il testo di un esito salvato. */
function crm_esito_testo(string $codice): string {
    foreach (CRM_ESITI as $e) if ($e[0] === $codice) return $e[1];
    return $codice;
}

// ------------------------------------------------------------
// Note, chiamate, cronologia
// ------------------------------------------------------------

/** Una riga di crm_note (nota, chiamata, fase, compito, consenso). $rif: contatto_id, azienda_id, trattativa_id. */
function crm_nota_scrivi(array $rif, string $tipo, string $testo, string $esito = '', int $durata = 0): int {
    db()->prepare('INSERT INTO ' . tbl('crm_note') . ' (tipo, contatto_id, azienda_id, trattativa_id, testo, durata, esito, utente_id, creato) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())')
        ->execute([mb_substr($tipo, 0, 10), (int)($rif['contatto_id'] ?? 0), (int)($rif['azienda_id'] ?? 0), (int)($rif['trattativa_id'] ?? 0), mb_substr(newsletter_4byte_dentro($testo), 0, 5000), max(0, min(10000, $durata)), mb_substr($esito, 0, 20), crm_uid()]);
    return (int)db()->lastInsertId();
}

/** Una nota o una chiamata scritta da una persona dalla scheda (il testo passa da crm_pulito). */
function crm_nota_aggiungi(array $rif, string $tipo, $testo, $durata = 0, $esito = ''): void {
    $tipo = $tipo === 'chiamata' ? 'chiamata' : 'nota';
    $t = crm_pulito($testo, 5000);
    if ($t === '' && $tipo === 'nota') throw new InvalidArgumentException('scrivi il testo della nota.');
    $es = '';
    foreach (CRM_ESITI as $e) if ($e[0] === $esito) $es = $e[0];
    crm_nota_scrivi($rif, $tipo, $t === '' ? 'Chiamata' : $t, $es, crm_intero($durata));
}

function crm_note_di(string $campo, int $id): array {
    if (!in_array($campo, ['contatto_id', 'azienda_id', 'trattativa_id'], true)) return [];
    $st = db()->prepare('SELECT n.*, u.username, u.display_name FROM ' . tbl('crm_note') . ' n LEFT JOIN ' . tbl('users') . " u ON u.id = n.utente_id WHERE n.$campo = ? ORDER BY n.creato DESC, n.id DESC LIMIT 300");
    $st->execute([$id]);
    return $st->fetchAll();
}

/** Le tabelle che esistono (per leggere i dati degli addon solo se ci sono). */
function crm_tabella_esiste(string $nome): bool {
    static $c = [];
    if (isset($c[$nome])) return $c[$nome];
    $st = db()->query('SHOW TABLES LIKE ' . db()->quote(str_replace(['_', '%'], ['\\_', '\\%'], trim(tbl($nome), '`'))));
    return $c[$nome] = (bool)$st->fetchColumn();
}

/**
 * La cronologia unica di una persona, dalla più recente: la newsletter (email ricevute, aperture, clic, form, iscrizione,
 * liste, tag, lista nera: newsletter_contatto_cronologia() del nucleo), il CRM (note, chiamate, compiti, fasi, consenso) e,
 * se ci sono le loro tabelle, prenotazioni, iscrizioni agli eventi e ordini della Vetrina (in sola lettura). $tipo: un filtro.
 */
const CRM_CRONOLOGIA_TIPI = ['newsletter' => 'Newsletter e form', 'email' => 'Email 1:1', 'crm' => 'Note, chiamate e attività', 'trattative' => 'Trattative e preventivi', 'sito' => 'Sito: visite, prenotazioni, eventi, ordini'];

function crm_cronologia(int $id, string $tipo = '', int $quante = 300): array {
    $c = crm_persona($id);
    if (!$c) return [];
    $vuole = fn(string $t) => $tipo === '' || $tipo === $t;
    $voci = [];
    if ($vuole('newsletter') && function_exists('newsletter_contatto_cronologia')) {
        foreach (newsletter_contatto_cronologia($id, [], $quante) as $v) $voci[] = ['quando' => $v['quando'], 'gruppo' => 'newsletter', 'tipo' => $v['tipo'], 'testo' => $v['testo']];
    }
    if ($vuole('crm') || $vuole('trattative')) {
        $nomi = ['nota' => 'Nota', 'chiamata' => 'Chiamata', 'compito' => 'Attività', 'fase' => 'Trattativa', 'consenso' => 'Consenso', 'preventivo' => 'Preventivo', 'visita' => 'Pagina importante'];
        foreach (crm_note_di('contatto_id', $id) as $n) {
            if ($n['tipo'] === 'visita') continue; // 2.52.0: le pagine importanti stanno nella voce della visita (gruppo sito)
            $g = in_array($n['tipo'], ['fase', 'preventivo'], true) ? 'trattative' : 'crm';
            if (!$vuole($g)) continue;
            $chi = $n['display_name'] ?: $n['username'];
            $testo = ($nomi[$n['tipo']] ?? 'Nota') . ($n['tipo'] === 'chiamata' && (int)$n['durata'] ? ' (' . (int)$n['durata'] . ' min)' : '') . ($n['tipo'] === 'chiamata' && $n['esito'] !== '' ? ', ' . crm_esito_testo((string)$n['esito']) : '') . ': ' . crm_vedi($n['testo']) . ($chi ? ' (' . $chi . ')' : '');
            $voci[] = ['quando' => $n['creato'], 'gruppo' => $g, 'tipo' => $n['tipo'], 'testo' => $testo];
        }
        if ($vuole('crm')) foreach (crm_compiti(['contatto' => $id, 'vista' => 'tutti']) as $k) {
            $voci[] = ['quando' => $k['creato'], 'gruppo' => 'crm', 'tipo' => 'compito', 'testo' => 'Attività creata: ' . CRM_TIPI_COMPITO[$k['tipo']] . ' «' . crm_vedi($k['titolo']) . '»' . ($k['scadenza'] ? ' per il ' . date('d/m/Y', strtotime((string)$k['scadenza'])) : '') . ($k['origine'] !== '' ? ' (da ' . crm_vedi($k['origine']) . ')' : '')];
        }
    }
    // 2.50.0: le email 1:1 (mandate dal CRM, risposte lette dalla casella, registrate a mano).
    if ($vuole('email')) {
        $st = db()->prepare('SELECT e.direzione, e.origine, e.oggetto, e.quando, e.esito, e.da_nome, u.display_name, u.username FROM ' . tbl('crm_email') . ' e LEFT JOIN ' . tbl('users') . ' u ON u.id = e.utente_id WHERE e.contatto_id = ? ORDER BY e.quando DESC LIMIT ' . (int)$quante);
        $st->execute([$id]);
        foreach ($st as $e) {
            $ogg = '«' . ((string)$e['oggetto'] !== '' ? (string)$e['oggetto'] : 'senza oggetto') . '»';
            if ($e['direzione'] === 'uscita') $t = ($e['origine'] === 'mano' ? 'Email mandata (registrata a mano) ' : ($e['esito'] === 'errore' ? 'Email NON partita ' : ($e['origine'] === 'flusso' ? 'Email personale mandata da un\'automazione ' : 'Email mandata dal CRM '))) . $ogg . (($e['display_name'] ?: $e['username']) ? ' da ' . ($e['display_name'] ?: $e['username']) : '');
            else $t = 'Email ricevuta ' . $ogg . ($e['origine'] === 'mano' ? ' (registrata a mano)' : ($e['origine'] === 'mittente' ? ' (trovata dal mittente)' : ' (risposta)'));
            $voci[] = ['quando' => $e['quando'], 'gruppo' => 'email', 'tipo' => $e['direzione'] === 'uscita' ? 'email_mandata' : 'email_ricevuta', 'testo' => $t];
        }
    }
    if ($vuole('sito')) {
        // 2.52.0: le visite al sito dei contatti riconosciuti (Statistiche accese): una voce per visita, non una per pagina.
        if (function_exists('crm_visite_raggruppa')) foreach (crm_visite_raggruppa(crm_visite_di($id, 365, 2000)) as $v) {
            $voci[] = ['quando' => $v['inizio'], 'gruppo' => 'sito', 'tipo' => 'visita', 'testo' => crm_visita_testo($v)];
        }
        $email = (string)$c['email'];
        try {
            if (crm_tabella_esiste('pren_prenotazioni')) {
                $st = db()->prepare('SELECT servizio, inizio, stato, creato FROM ' . tbl('pren_prenotazioni') . ' WHERE email = ? ORDER BY creato DESC LIMIT 100');
                $st->execute([$email]);
                foreach ($st as $r) $voci[] = ['quando' => $r['creato'], 'gruppo' => 'sito', 'tipo' => 'prenotazione', 'testo' => 'Prenotazione «' . crm_vedi($r['servizio']) . '» per il ' . date('d/m/Y H:i', strtotime((string)$r['inizio'])) . ' (' . str_replace('_', ' ', (string)$r['stato']) . ')'];
            }
            if (crm_tabella_esiste('evi_iscrizioni') && crm_tabella_esiste('evi_eventi')) {
                $st = db()->prepare('SELECT s.creato, s.stato, e.titolo FROM ' . tbl('evi_iscrizioni') . ' s LEFT JOIN ' . tbl('evi_eventi') . ' e ON e.id = s.evento_id WHERE s.email = ? ORDER BY s.creato DESC LIMIT 100');
                $st->execute([$email]);
                foreach ($st as $r) $voci[] = ['quando' => $r['creato'], 'gruppo' => 'sito', 'tipo' => 'evento', 'testo' => 'Iscrizione all\'evento «' . crm_vedi($r['titolo'] ?? 'tolto') . '» (' . (string)$r['stato'] . ')'];
            }
            if (crm_tabella_esiste('vetrina_ordini')) {
                $st = db()->prepare('SELECT numero, stato, totale_cent, creato FROM ' . tbl('vetrina_ordini') . ' WHERE email = ? ORDER BY creato DESC LIMIT 100');
                $st->execute([$email]);
                foreach ($st as $r) $voci[] = ['quando' => $r['creato'], 'gruppo' => 'sito', 'tipo' => 'ordine', 'testo' => 'Ordine ' . (string)$r['numero'] . ' della Vetrina: ' . number_format((int)$r['totale_cent'] / 100, 2, ',', '.') . ' euro (' . (string)$r['stato'] . ')'];
            }
        } catch (Throwable $e) { error_log('crm, cronologia degli addon: ' . $e->getMessage()); }
    }
    usort($voci, fn($a, $b) => strcmp((string)$b['quando'], (string)$a['quando']));
    return array_slice($voci, 0, $quante);
}

// ------------------------------------------------------------
// Punteggio di interesse
// ------------------------------------------------------------

/**
 * Ricalcola il punteggio. Ogni apertura, clic, form, test e attività sul sito (prenotazioni, iscrizioni agli eventi, ordini)
 * dell'ultimo anno vale i suoi punti, dimezzati ogni "dimezza" giorni (un clic di oggi vale 3, di un mese fa 1,5 con 30
 * giorni). Le visite anonime delle Statistiche non entrano; dalla 2.52.0 entrano le visite alle pagine importanti dei
 * contatti riconosciuti (crm_note tipo 'visita', una per contatto e pagina ogni 24 ore: sito.php). $soli: gli id da ricalcolare (vuoto = tutti). Fa partire l'innesco "Supera un punteggio" per chi supera
 * una soglia usata da un'automazione attiva. Ritorna quanti sono cambiati.
 */
function crm_punteggio_ricalcola(array $soli = []): int {
    crm_tabelle_ok();
    $r = crm_imp()['punteggio'];
    $h = max(1, (int)$r['dimezza']);
    $peso = fn(string $col) => "POW(0.5, TIMESTAMPDIFF(HOUR, $col, NOW()) / " . ($h * 24) . ')';
    $soli = array_values(array_filter(array_map('intval', $soli), fn($x) => $x > 0));
    $in = $soli ? ' AND %s IN (' . implode(',', $soli) . ')' : '';
    $somma = [];
    $aggiungi = function (string $sql) use (&$somma) {
        foreach (db()->query($sql)->fetchAll(PDO::FETCH_NUM) as [$id, $v]) $somma[(int)$id] = ($somma[(int)$id] ?? 0) + (float)$v;
    };
    $ev = tbl('newsletter_eventi');
    if ($r['apertura'] || $r['clic']) $aggiungi("SELECT iscritto_id, SUM(IF(tipo = 'clic', " . (int)$r['clic'] . ', ' . (int)$r['apertura'] . ') * ' . $peso('creato') . ") FROM $ev WHERE tipo IN ('apertura', 'clic') AND creato > DATE_SUB(NOW(), INTERVAL 365 DAY)" . sprintf($in, 'iscritto_id') . ' GROUP BY iscritto_id');
    if ($r['form']) {
        try { $aggiungi('SELECT i.id, SUM(' . (int)$r['form'] . ' * ' . $peso('m.creato') . ') FROM ' . tbl('moduli_invii') . ' m JOIN ' . tbl('newsletter_iscritti') . " i ON i.email = m.email AND i.proprietario_id = 0 WHERE m.creato > DATE_SUB(NOW(), INTERVAL 365 DAY)" . sprintf($in, 'i.id') . ' GROUP BY i.id'); } catch (Throwable $e) {}
    }
    if ($r['test']) $aggiungi('SELECT contatto_id, SUM(' . (int)$r['test'] . ' * ' . $peso('creato') . ') FROM ' . tbl('newsletter_storia') . " WHERE tipo = 'test' AND creato > DATE_SUB(NOW(), INTERVAL 365 DAY)" . sprintf($in, 'contatto_id') . ' GROUP BY contatto_id');
    if ($r['sito']) {
        foreach (['pren_prenotazioni', 'evi_iscrizioni', 'vetrina_ordini'] as $t) {
            if (!crm_tabella_esiste($t)) continue;
            try { $aggiungi('SELECT i.id, SUM(' . (int)$r['sito'] . ' * ' . $peso('x.creato') . ') FROM ' . tbl($t) . ' x JOIN ' . tbl('newsletter_iscritti') . " i ON i.email = x.email AND i.proprietario_id = 0 WHERE x.creato > DATE_SUB(NOW(), INTERVAL 365 DAY)" . sprintf($in, 'i.id') . ' GROUP BY i.id'); } catch (Throwable $e) {}
        }
    }
    // 2.52.0: le visite alle pagine importanti (una nota "visita" per contatto e pagina ogni 24 ore, sito.php).
    if ($r['pagina']) $aggiungi('SELECT contatto_id, SUM(' . (int)$r['pagina'] . ' * ' . $peso('creato') . ') FROM ' . tbl('crm_note') . " WHERE tipo = 'visita' AND contatto_id > 0 AND creato > DATE_SUB(NOW(), INTERVAL 365 DAY)" . sprintf($in, 'contatto_id') . ' GROUP BY contatto_id');
    // Il punteggio di prima, per sapere chi supera una soglia.
    $prima = [];
    $q = 'SELECT contatto_id, punteggio FROM ' . tbl('crm_persone') . ($soli ? ' WHERE contatto_id IN (' . implode(',', $soli) . ')' : '');
    foreach (db()->query($q)->fetchAll(PDO::FETCH_NUM) as [$id, $p]) $prima[(int)$id] = (int)$p;
    $nuovi = [];
    foreach ($somma as $id => $v) $nuovi[$id] = (int)round($v);
    foreach ($prima as $id => $p) if (!isset($nuovi[$id])) $nuovi[$id] = 0;
    $soglie = crm_soglie_attive();
    $up = db()->prepare('INSERT INTO ' . tbl('crm_persone') . ' (contatto_id, punteggio, punteggio_at, creato, aggiornato) VALUES (?, ?, NOW(), NOW(), NOW()) ON DUPLICATE KEY UPDATE punteggio = VALUES(punteggio), punteggio_at = NOW()');
    $cambiati = 0;
    foreach ($nuovi as $id => $p) {
        $vecchio = $prima[$id] ?? 0;
        if ($vecchio === $p && isset($prima[$id])) continue;
        if (!isset($prima[$id]) && $p === 0) continue;
        $up->execute([$id, $p]);
        $cambiati++;
        foreach ($soglie as $s) if ($vecchio < $s && $p >= $s) crm_innesco('crm_punteggio', $s, $id);
    }
    return $cambiati;
}

/** Le soglie del punteggio usate dalle automazioni attive (innesco "Supera un punteggio"). */
function crm_soglie_attive(): array {
    if (!function_exists('nl_flussi_attivi')) return [];
    $s = [];
    try { foreach (nl_flussi_attivi() as $f) foreach ($f['inneschi'] as $x) if ($x['tipo'] === 'crm_punteggio' && $x['id'] > 0) $s[(int)$x['id']] = true; } catch (Throwable $e) {}
    return array_keys($s);
}

/** Un innesco delle automazioni (il nucleo parte solo per chi è iscritto: il consenso lo decide newsletter_flussi_innesco()). */
function crm_innesco(string $tipo, int $id, int $contatto): void {
    if (!$contatto || !function_exists('newsletter_flussi_innesco')) return;
    try { newsletter_flussi_innesco($tipo, $id, $contatto); } catch (Throwable $e) { error_log('crm, innesco ' . $tipo . ': ' . $e->getMessage()); }
}

// ------------------------------------------------------------
// Email del mattino
// ------------------------------------------------------------

/**
 * Il promemoria del mattino (dal cron di ogni giorno): a ogni commerciale e amministratore con compiti di oggi o scaduti,
 * un'email con l'elenco. Una sola volta al giorno per persona (crm_promemoria, chiave utente e giorno).
 */
function crm_promemoria_giro(): string {
    crm_tabelle_ok();
    if (!crm_imp()['promemoria']) return 'promemoria spenti';
    $oggi = date('Y-m-d');
    $utenti = db()->query('SELECT id, username, display_name, email FROM ' . tbl('users') . " WHERE role IN ('admin', 'commerciale')")->fetchAll();
    $mandate = 0;
    foreach ($utenti as $u) {
        $st = db()->prepare('SELECT c.*, i.email AS cemail, i.nome, i.cognome, a.nome AS azienda FROM ' . tbl('crm_compiti') . ' c LEFT JOIN ' . tbl('newsletter_iscritti') . ' i ON i.id = c.contatto_id LEFT JOIN ' . tbl('crm_aziende') . ' a ON a.id = c.azienda_id WHERE c.commerciale_id = ? AND c.fatto_at IS NULL AND c.scadenza IS NOT NULL AND c.scadenza <= ? ORDER BY c.scadenza LIMIT 200');
        $st->execute([(int)$u['id'], $oggi . ' 23:59:59']);
        $compiti = $st->fetchAll();
        if (!$compiti || !filter_var((string)$u['email'], FILTER_VALIDATE_EMAIL)) continue;
        $ins = db()->prepare('INSERT IGNORE INTO ' . tbl('crm_promemoria') . ' (utente_id, giorno, inviato, compiti) VALUES (?, ?, NOW(), ?)');
        $ins->execute([(int)$u['id'], $oggi, count($compiti)]);
        if ($ins->rowCount() !== 1) continue; // già mandato oggi
        [$oggetto, $html] = crm_promemoria_email($u, $compiti);
        if (posta_invia((string)$u['email'], $oggetto, $html, moduli_intestazioni(), 'crm')) $mandate++;
        else db()->prepare('DELETE FROM ' . tbl('crm_promemoria') . ' WHERE utente_id = ? AND giorno = ?')->execute([(int)$u['id'], $oggi]); // riprova al prossimo giro
    }
    return $mandate ? "promemoria delle attività mandati: $mandate" : 'nessun promemoria da mandare';
}

function crm_promemoria_email(array $u, array $compiti): array {
    $oggi = date('Y-m-d');
    $scaduti = array_filter($compiti, fn($c) => substr((string)$c['scadenza'], 0, 10) < $oggi);
    $diOggi = array_filter($compiti, fn($c) => substr((string)$c['scadenza'], 0, 10) === $oggi);
    $url = rtrim((string)(function_exists('cms_url_sito') ? cms_url_sito() : ''), '/') . '/admin/addon-pagina.php?a=crm&p=oggi';
    $riga = function (array $c): string {
        $chi = trim(crm_vedi($c['nome'] . ' ' . $c['cognome'])) ?: (string)$c['cemail'];
        return '<li style="margin:0 0 8px">' . h(CRM_TIPI_COMPITO[$c['tipo']] ?? 'Attività') . ': <b>' . h(crm_vedi($c['titolo'])) . '</b>'
            . ($chi !== '' ? ' con ' . h($chi) : '') . ($c['azienda'] ? ' (' . h(crm_vedi($c['azienda'])) . ')' : '')
            . ' <span style="color:#555">alle ' . h(date('H:i', strtotime((string)$c['scadenza']))) . (substr((string)$c['scadenza'], 0, 10) !== date('Y-m-d') ? ' del ' . h(date('d/m', strtotime((string)$c['scadenza']))) : '') . '</span></li>';
    };
    $nome = (string)($u['display_name'] ?: $u['username']);
    $html = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.5;color:#1d2433;max-width:600px">'
        . '<p>Buongiorno ' . h($nome) . ',</p><p>ecco le tue attività nel CRM.</p>'
        . ($scaduti ? '<h3 style="font-size:16px;color:#a12a2a;margin:18px 0 6px">Scadute (' . count($scaduti) . ')</h3><ul style="padding-left:20px;margin:0">' . implode('', array_map($riga, $scaduti)) . '</ul>' : '')
        . ($diOggi ? '<h3 style="font-size:16px;margin:18px 0 6px">Di oggi (' . count($diOggi) . ')</h3><ul style="padding-left:20px;margin:0">' . implode('', array_map($riga, $diOggi)) . '</ul>' : '')
        . '<p style="margin-top:20px"><a href="' . h($url) . '" style="background:#2348c9;color:#fff;padding:10px 16px;border-radius:6px;text-decoration:none;display:inline-block">Apri le mie attività</a></p>'
        . '<p style="color:#555;font-size:13px">Ti arriva una volta al giorno, solo se hai attività di oggi o scadute. L\'amministratore può spegnere questo promemoria nelle impostazioni del CRM.</p></div>';
    $oggetto = 'Le tue attività di oggi: ' . count($compiti) . (count($scaduti) ? ' (' . count($scaduti) . ' scadute)' : '');
    return [$oggetto, $html];
}

// ------------------------------------------------------------
// Dalla campagna: compiti per chi ha cliccato
// ------------------------------------------------------------

/**
 * Crea un compito per ogni persona che ha cliccato (o aperto) una campagna. Il compito va al commerciale della persona
 * (assegnato = 'persona') o a un utente scelto. Chi ha già un compito aperto nato da questa campagna non ne riceve un altro.
 * Ritorna [creati, saltati].
 */
function crm_compiti_da_campagna(int $campagna, string $chi, array $d): array {
    crm_tabelle_ok();
    $st = db()->prepare('SELECT oggetto FROM ' . tbl('newsletter_campagne') . ' WHERE id = ?');
    $st->execute([$campagna]);
    $ogg = $st->fetchColumn();
    if ($ogg === false) throw new InvalidArgumentException('la campagna non c\'è.');
    $evento = $chi === 'apertura' ? 'apertura' : 'clic';
    $st = db()->prepare('SELECT DISTINCT e.iscritto_id FROM ' . tbl('newsletter_eventi') . ' e WHERE e.campagna_id = ? AND e.tipo = ? LIMIT 5000');
    $st->execute([$campagna, $evento]);
    $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    $origine = 'campagna «' . mb_substr(newsletter_4byte_fuori((string)$ogg), 0, 140) . '» (' . ($evento === 'clic' ? 'ha cliccato' : 'ha aperto') . ')';
    $assegna = (string)($d['assegna'] ?? 'persona');
    $utente = crm_intero($assegna);
    if ($assegna !== 'persona' && !isset(crm_commerciali()[$utente])) $utente = 0;
    $creati = 0; $saltati = 0;
    $gia = db()->prepare('SELECT COUNT(*) FROM ' . tbl('crm_compiti') . ' WHERE contatto_id = ? AND origine = ? AND fatto_at IS NULL');
    foreach ($ids as $id) {
        $gia->execute([$id, newsletter_4byte_dentro($origine)]);
        if ((int)$gia->fetchColumn()) { $saltati++; continue; }
        $comm = $assegna === 'persona' ? (int)(crm_persona_riga($id)['commerciale_id'] ?? 0) : $utente;
        $giorni = max(0, min(365, crm_intero($d['giorni'] ?? 1)));
        crm_compito_salva(0, ['tipo' => $d['tipo'] ?? 'chiama', 'titolo' => $d['titolo'] ?? '', 'contatto_id' => $id, 'commerciale_id' => $comm, 'scadenza' => date('Y-m-d', strtotime("+$giorni day")), 'ora' => '09:00'], $origine, true);
        $creati++;
    }
    return [$creati, $saltati];
}

// ------------------------------------------------------------
// Numeri per la pagina di partenza
// ------------------------------------------------------------

function crm_numeri(): array {
    crm_tabelle_ok();
    $n = function (string $sql, array $p = []) { $st = db()->prepare($sql); $st->execute($p); return (int)$st->fetchColumn(); };
    $uid = crm_uid();
    return [
        'oggi' => $n('SELECT COUNT(*) FROM ' . tbl('crm_compiti') . ' WHERE commerciale_id = ? AND fatto_at IS NULL AND scadenza BETWEEN ? AND ?', [$uid, date('Y-m-d 00:00:00'), date('Y-m-d 23:59:59')]),
        'scaduti' => $n('SELECT COUNT(*) FROM ' . tbl('crm_compiti') . ' WHERE commerciale_id = ? AND fatto_at IS NULL AND scadenza < ?', [$uid, date('Y-m-d 00:00:00')]),
        'aperte' => $n('SELECT COUNT(*) FROM ' . tbl('crm_trattative') . ' t WHERE t.chiusa_at IS NULL AND ' . crm_sql_miei('t.commerciale_id')),
        'valore' => (int)round((float)db()->query('SELECT COALESCE(SUM(valore), 0) FROM ' . tbl('crm_trattative') . ' t WHERE t.chiusa_at IS NULL AND ' . crm_sql_miei('t.commerciale_id'))->fetchColumn()),
    ];
}

// 2.52.0: "Chi è sul sito adesso" (le visite dei contatti riconosciuti, lette dalle Statistiche), usato anche dalla cronologia.
require_once __DIR__ . '/sito.php';
