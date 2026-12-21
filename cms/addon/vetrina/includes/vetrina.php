<?php
/**
 * Il motore della Vetrina (addon, 2.0.0): tabelle, prodotti, varianti, categorie, carrello firmato, prezzi, ordini, email.
 *
 * Regole che non si cambiano:
 *  - il prezzo e il totale si calcolano SEMPRE qui, dal database (vt_carrello_calcola): il browser manda solo quale
 *    prodotto, quale variante e quante unità; un prezzo scritto nel carrello o nel modulo non si legge mai;
 *  - il carrello è un cookie firmato con HMAC (vt_carrello_leggi/scrivi), si crea solo quando si aggiunge un prodotto;
 *  - le scorte scendono all'ordine dentro una transazione (UPDATE ... WHERE scorta >= qta): due ordini insieme non
 *    vendono l'ultimo pezzo due volte; un ordine annullato le rimette;
 *  - i soldi sono interi in centesimi; IVA inclusa nei prezzi.
 * Le tabelle sono utf8 come quelle del nucleo: i caratteri a 4 byte (emoji) si tolgono dai testi (vt_testo).
 */
require_once dirname(__DIR__, 3) . '/includes/cms.php';
require_once dirname(__DIR__, 3) . '/includes/db.php';
require_once dirname(__DIR__, 3) . '/includes/functions.php';

const VT_STATI = ['nuovo' => 'Nuovo', 'pagato' => 'Pagato', 'spedito' => 'Spedito', 'consegnato' => 'Consegnato', 'annullato' => 'Annullato'];
const VT_METODI = ['bonifico' => 'Bonifico bancario', 'consegna' => 'Pagamento alla consegna o al ritiro', 'link' => 'Pagamento online con il link', 'carta' => 'Carta di credito o debito'];
// 3.6.0: gli stati che possono mandare un webhook (Impostazioni del negozio), e quanti indirizzi al massimo.
const VT_WEBHOOK_MAX = 5;
// 3.6.0: le consegne di un ordine: 'nessuna' quando il carrello ha solo prodotti senza consegna (digitali o servizi).
const VT_CONSEGNE = ['spedizione' => 'Spedizione', 'ritiro' => 'Ritiro in negozio', 'nessuna' => 'Senza consegna'];
const VT_QTA_MAX = 99;          // unità di una riga del carrello
const VT_RIGHE_MAX = 30;        // righe del carrello
const VT_ORDINI_ORA = 5;        // richieste d'ordine per indirizzo IP in un'ora
const VT_COOKIE = 'vetrina_carrello';
const VT_RISERVATI = ['carrello', 'ordine', 'condizioni', 'categoria', 'stripe'];

// ------------------------------------------------------------
// Tabelle
// ------------------------------------------------------------

function vt_tabelle(): array {
    return [
        'vetrina_categorie' => 'CREATE TABLE IF NOT EXISTS ' . tbl('vetrina_categorie') . ' (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `nome` VARCHAR(120) NOT NULL,
            `slug` VARCHAR(140) NOT NULL,
            `descrizione` TEXT,
            `ordine` INT(11) NOT NULL DEFAULT 0,
            PRIMARY KEY (`id`), UNIQUE KEY `slug` (`slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8',
        'vetrina_prodotti' => 'CREATE TABLE IF NOT EXISTS ' . tbl('vetrina_prodotti') . ' (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `nome` VARCHAR(200) NOT NULL,
            `slug` VARCHAR(190) NOT NULL,
            `breve` VARCHAR(400) NOT NULL DEFAULT \'\',
            `descrizione` TEXT,
            `prezzo_cent` INT(11) NOT NULL DEFAULT 0,
            `scontato_cent` INT(11) DEFAULT NULL,
            `aliquota` DECIMAL(4,1) NOT NULL DEFAULT 22.0,
            `foto` TEXT,
            `opzione1` VARCHAR(40) NOT NULL DEFAULT \'\',
            `opzione2` VARCHAR(40) NOT NULL DEFAULT \'\',
            `scorta` INT(11) DEFAULT NULL,
            `esaurito` TINYINT(1) NOT NULL DEFAULT 0,
            `evidenza` TINYINT(1) NOT NULL DEFAULT 0,
            `pubblicato` TINYINT(1) NOT NULL DEFAULT 1,
            `codice` VARCHAR(60) NOT NULL DEFAULT \'\',
            `marca` VARCHAR(80) NOT NULL DEFAULT \'\',
            `gtin` VARCHAR(14) NOT NULL DEFAULT \'\',
            `senza_consegna` TINYINT(1) NOT NULL DEFAULT 0,
            `ordine` INT(11) NOT NULL DEFAULT 0,
            `creato` DATETIME NOT NULL,
            `aggiornato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `slug` (`slug`), KEY `pubblicato` (`pubblicato`, `ordine`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8',
        'vetrina_varianti' => 'CREATE TABLE IF NOT EXISTS ' . tbl('vetrina_varianti') . ' (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `prodotto_id` INT(11) NOT NULL,
            `valore1` VARCHAR(60) NOT NULL DEFAULT \'\',
            `valore2` VARCHAR(60) NOT NULL DEFAULT \'\',
            `prezzo_cent` INT(11) DEFAULT NULL,
            `scorta` INT(11) DEFAULT NULL,
            `codice` VARCHAR(60) NOT NULL DEFAULT \'\',
            `attiva` TINYINT(1) NOT NULL DEFAULT 1,
            `ordine` INT(11) NOT NULL DEFAULT 0,
            PRIMARY KEY (`id`), KEY `prodotto` (`prodotto_id`, `ordine`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8',
        'vetrina_prodotti_categorie' => 'CREATE TABLE IF NOT EXISTS ' . tbl('vetrina_prodotti_categorie') . ' (
            `prodotto_id` INT(11) NOT NULL,
            `categoria_id` INT(11) NOT NULL,
            PRIMARY KEY (`prodotto_id`, `categoria_id`), KEY `categoria` (`categoria_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8',
        'vetrina_ordini' => 'CREATE TABLE IF NOT EXISTS ' . tbl('vetrina_ordini') . ' (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `numero` VARCHAR(20) NOT NULL,
            `stato` VARCHAR(12) NOT NULL DEFAULT \'nuovo\',
            `nome` VARCHAR(120) NOT NULL,
            `email` VARCHAR(190) NOT NULL,
            `telefono` VARCHAR(40) NOT NULL DEFAULT \'\',
            `indirizzo` VARCHAR(200) NOT NULL DEFAULT \'\',
            `cap` VARCHAR(10) NOT NULL DEFAULT \'\',
            `citta` VARCHAR(100) NOT NULL DEFAULT \'\',
            `consegna` VARCHAR(12) NOT NULL,
            `metodo` VARCHAR(12) NOT NULL,
            `note` TEXT,
            `righe` MEDIUMTEXT NOT NULL,
            `subtotale_cent` INT(11) NOT NULL,
            `spedizione_cent` INT(11) NOT NULL DEFAULT 0,
            `totale_cent` INT(11) NOT NULL,
            `iva_cent` INT(11) NOT NULL DEFAULT 0,
            `consenso` VARCHAR(20) NOT NULL DEFAULT \'\',
            `storia` TEXT,
            `ip` VARCHAR(45) NOT NULL DEFAULT \'\',
            `fatturazione` TEXT,
            `pagato_at` DATETIME DEFAULT NULL,
            `stripe_sessione` VARCHAR(255) NOT NULL DEFAULT \'\',
            `stripe_pi` VARCHAR(255) NOT NULL DEFAULT \'\',
            `creato` DATETIME NOT NULL,
            `aggiornato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `numero` (`numero`), KEY `stato` (`stato`, `creato`), KEY `ip` (`ip`, `creato`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8',
    ];
}

/** Crea le tabelle (accensione dell'addon). Ritorna una riga per il log. */
function vt_installa(): string {
    foreach (vt_tabelle() as $sql) db()->exec($sql);
    // 2.66.0: marca e GTIN (codice a barre) per i dati per Google, anche sulle tabelle nate prima
    $col = array_column(db()->query('SHOW COLUMNS FROM ' . tbl('vetrina_prodotti'))->fetchAll(), 'Field');
    if (!in_array('marca', $col, true)) db()->exec('ALTER TABLE ' . tbl('vetrina_prodotti') . " ADD COLUMN `marca` VARCHAR(80) NOT NULL DEFAULT '' AFTER `codice`");
    if (!in_array('gtin', $col, true)) db()->exec('ALTER TABLE ' . tbl('vetrina_prodotti') . " ADD COLUMN `gtin` VARCHAR(14) NOT NULL DEFAULT '' AFTER `marca`");
    // 3.6.0: prodotti senza consegna, codice delle varianti, dati di fatturazione, pagamento con carta (anche sulle tabelle di prima)
    if (!in_array('senza_consegna', $col, true)) db()->exec('ALTER TABLE ' . tbl('vetrina_prodotti') . " ADD COLUMN `senza_consegna` TINYINT(1) NOT NULL DEFAULT 0 AFTER `gtin`");
    $col = array_column(db()->query('SHOW COLUMNS FROM ' . tbl('vetrina_varianti'))->fetchAll(), 'Field');
    if (!in_array('codice', $col, true)) db()->exec('ALTER TABLE ' . tbl('vetrina_varianti') . " ADD COLUMN `codice` VARCHAR(60) NOT NULL DEFAULT '' AFTER `scorta`");
    $col = array_column(db()->query('SHOW COLUMNS FROM ' . tbl('vetrina_ordini'))->fetchAll(), 'Field');
    $nuove = ['fatturazione' => 'TEXT', 'pagato_at' => 'DATETIME DEFAULT NULL', 'stripe_sessione' => "VARCHAR(255) NOT NULL DEFAULT ''", 'stripe_pi' => "VARCHAR(255) NOT NULL DEFAULT ''"];
    $dopo = 'ip';
    foreach ($nuove as $c => $tipo) { if (!in_array($c, $col, true)) db()->exec('ALTER TABLE ' . tbl('vetrina_ordini') . " ADD COLUMN `$c` $tipo AFTER `$dopo`"); $dopo = $c; }
    save_setting('vetrina_schema', md5(serialize(vt_tabelle())));
    return 'tabelle della vetrina a posto';
}

/** Le tabelle ci sono? Si controlla una volta per richiesta con l'impronta (come moduli_schema). */
function vt_schema(): void {
    static $fatto = false;
    if ($fatto) return;
    if (get_setting('vetrina_schema', '') !== md5(serialize(vt_tabelle()))) vt_installa();
    $fatto = true;
}

// ------------------------------------------------------------
// Testi, soldi, impostazioni
// ------------------------------------------------------------

/** Un testo semplice pulito: senza caratteri di controllo (tranne gli a capo se $righe), senza 4 byte, al massimo $max caratteri. */
function vt_testo($v, int $max = 200, bool $righe = false): string {
    $s = is_string($v) || is_numeric($v) ? (string)$v : '';
    if (!mb_check_encoding($s, 'UTF-8')) $s = mb_convert_encoding($s, 'UTF-8', 'UTF-8');
    $s = (string)preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $s);
    $s = $righe ? (string)preg_replace('/[^\P{C}\n]/u', '', str_replace("\r\n", "\n", $s)) : (string)preg_replace('/\p{C}/u', ' ', $s);
    return mb_substr(trim($s), 0, $max);
}

/** "12,50" o "12.50" o "12" in centesimi; null se non è un prezzo (negativo, testo, oltre 1 milione). */
function vt_cent($v): ?int {
    $s = str_replace([' ', '€', "\xc2\xa0"], '', trim((string)$v));
    if ($s === '') return null;
    if (str_contains($s, ',') && str_contains($s, '.')) $s = str_replace('.', '', $s);
    $s = str_replace(',', '.', $s);
    if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $s)) return null;
    $c = (int)round((float)$s * 100);
    return $c <= 100000000 ? $c : null;
}

/** I centesimi scritti come si leggono: "€ 1.234,50". */
function vt_euro(int $cent): string {
    return '€ ' . number_format($cent / 100, 2, ',', '.');
}

/** I centesimi per un campo del pannello: "12,50" (vuoto per null). */
function vt_cent_campo(?int $c): string {
    return $c === null ? '' : number_format($c / 100, 2, ',', '');
}

function vt_impostazioni_predefinite(): array {
    return [
        'percorso' => 'negozio',
        'nome_negozio' => 'Negozio',
        'intro' => '',
        'spedizione' => 1, 'spedizione_cent' => 700, 'gratis_oltre_cent' => 6000, 'spedizione_testo' => 'Spedizione con corriere in Italia, in 2-4 giorni lavorativi.',
        'ritiro' => 1, 'ritiro_testo' => 'Ritiro in negozio negli orari di apertura: ti scriviamo quando è pronto.',
        'bonifico' => 1, 'iban' => '', 'intestatario' => '', 'banca' => '',
        'consegna_pag' => 1,
        'link' => 0, 'link_url' => '',
        'condizioni' => "Prezzi in euro, IVA inclusa.\nL'ordine diventa definitivo quando lo confermiamo per email.\nPuoi recedere entro 14 giorni dalla consegna: scrivici e ti diciamo come rendere il prodotto.",
        'attivita_nome' => '', 'attivita_indirizzo' => '', 'attivita_piva' => '', 'attivita_email' => '', 'attivita_telefono' => '',
        'email_avvisi' => '',
        'aliquota' => 22,
        // 2.66.0: spedizione e resi nei dati per Google (shippingDetails, hasMerchantReturnPolicy). Spento di partenza.
        'dati_google' => 0, 'spedizione_giorni_min' => 2, 'spedizione_giorni_max' => 4, 'resi_giorni' => 14, 'resi_spese' => 'cliente',
        // 3.6.0: pagamento con carta da Stripe Checkout. Le due chiavi sono cifrate (vt_cifra) e non tornano mai nella pagina.
        'carta' => 0, 'stripe_chiave' => '', 'stripe_firma' => '',
        // 3.6.0: al checkout la scelta Privato / Azienda con i dati per la fattura elettronica. Spenta di partenza: chi non la
        // accende vede il modulo d'ordine come prima.
        'fattura' => 0,
    ];
}

function vt_impostazioni(): array {
    static $c = null;
    if ($c !== null) return $c;
    $s = json_decode((string)get_setting('vetrina_impostazioni', ''), true);
    return $c = (is_array($s) ? $s : []) + vt_impostazioni_predefinite();
}

/** Salva le impostazioni (già controllate dalla pagina del pannello). */
function vt_impostazioni_salva(array $s): void {
    save_setting('vetrina_impostazioni', json_encode(array_intersect_key($s, vt_impostazioni_predefinite()) + vt_impostazioni(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/** Il percorso del negozio, con le barre: "/negozio/". */
function vt_base(): string {
    $p = preg_replace('/[^a-z0-9-]/', '', (string)vt_impostazioni()['percorso']) ?: 'negozio';
    return '/' . $p . '/';
}

/** Questo indirizzo è della vetrina? */
function vt_mio_percorso(string $percorso): bool {
    $b = vt_base();
    return $percorso === $b || $percorso === rtrim($b, '/') || str_starts_with($percorso, $b);
}

/** L'indirizzo pubblico assoluto di un percorso del sito ("/negozio/x/" con la cartella e il dominio). */
function vt_url_assoluto(string $percorso): string {
    return rtrim(cms_url_sito(), '/') . $percorso;
}

/**
 * I metodi di pagamento accesi, chiave => etichetta. 3.6.0: con $senzaConsegna (carrello di soli prodotti senza consegna) il
 * pagamento alla consegna non c'è; la carta c'è quando è accesa e le due chiavi di Stripe sono salvate.
 */
function vt_metodi_attivi(bool $senzaConsegna = false): array {
    $s = vt_impostazioni();
    $out = [];
    if (vt_stripe_pronto()) $out['carta'] = VT_METODI['carta'];
    if ($s['bonifico'] && trim($s['iban']) !== '') $out['bonifico'] = VT_METODI['bonifico'];
    if ($s['consegna_pag'] && !$senzaConsegna) $out['consegna'] = VT_METODI['consegna'];
    if ($s['link'] && vt_link_valido((string)$s['link_url'])) $out['link'] = VT_METODI['link'];
    return $out;
}

// ------------------------------------------------------------
// 3.6.0: segreti cifrati (chiavi di Stripe, segreti dei webhook), come le altre chiavi del CMS
// ------------------------------------------------------------

function vt_chiave_cifra(): string {
    if (!function_exists('moduli_segreto')) require_once dirname(__DIR__, 3) . '/includes/moduli.php';
    $extra = defined('CMS_SEGRETO') ? (string)CMS_SEGRETO : '';
    return hash_hmac('sha256', 'plumecms|vetrina|segreti|' . $extra, moduli_segreto(), true);
}

function vt_cifra(string $s): string {
    if ($s === '') return '';
    if (function_exists('openssl_encrypt')) {
        $iv = random_bytes(12); $tag = '';
        $ct = openssl_encrypt($s, 'aes-256-gcm', vt_chiave_cifra(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($ct !== false) return 'v1:' . base64_encode($iv . $tag . $ct);
    }
    $n = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return 'v2:' . base64_encode($n . sodium_crypto_secretbox($s, $n, vt_chiave_cifra()));
}

/** '' se non si decifra (segreto del sito o CMS_SEGRETO cambiati, dato rovinato). */
function vt_decifra(string $s): string {
    if (strlen($s) < 4) return '';
    $d = base64_decode(substr($s, 3), true);
    if ($d === false) return '';
    if (str_starts_with($s, 'v1:') && strlen($d) > 28 && function_exists('openssl_decrypt')) {
        $r = openssl_decrypt(substr($d, 28), 'aes-256-gcm', vt_chiave_cifra(), OPENSSL_RAW_DATA, substr($d, 0, 12), substr($d, 12, 16));
        return $r === false ? '' : $r;
    }
    if (str_starts_with($s, 'v2:') && function_exists('sodium_crypto_secretbox_open') && strlen($d) > SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        $r = sodium_crypto_secretbox_open(substr($d, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($d, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), vt_chiave_cifra());
        return $r === false ? '' : $r;
    }
    return '';
}

/** Le consegne accese, chiave => etichetta. */
function vt_consegne_attive(): array {
    $s = vt_impostazioni();
    $out = [];
    if ($s['spedizione']) $out['spedizione'] = 'Spedizione';
    if ($s['ritiro']) $out['ritiro'] = 'Ritiro in negozio';
    return $out;
}

/**
 * Un link di pagamento si accetta solo se è https, con un dominio vero, senza credenziali e senza spazi o virgolette.
 * Così javascript:, data: e simili non entrano mai (né nel pannello né nelle email).
 */
function vt_link_valido(string $u): bool {
    $u = trim($u);
    if ($u === '' || strlen($u) > 300 || !preg_match('~^https://[a-z0-9.-]+\.[a-z]{2,}(/[^\s"\'<>\\\\]*)?$~i', $u)) return false;
    $p = parse_url($u);
    return is_array($p) && ($p['scheme'] ?? '') === 'https' && !isset($p['user']) && !isset($p['pass']) && filter_var($u, FILTER_VALIDATE_URL) !== false;
}

/**
 * Il link di pagamento per un ordine. PayPal.me: l'importo si aggiunge all'indirizzo (paypal.me/nome/25.50EUR).
 * Stripe Payment Link (buy.stripe.com): il numero d'ordine e l'email come client_reference_id e prefilled_email.
 * Un altro link resta com'è (l'importo lo scrive la persona).
 */
function vt_link_pagamento(array $ordine): string {
    $u = trim((string)vt_impostazioni()['link_url']);
    if (!vt_link_valido($u)) return '';
    $host = strtolower((string)parse_url($u, PHP_URL_HOST));
    $importo = number_format((int)$ordine['totale_cent'] / 100, 2, '.', '');
    if ($host === 'paypal.me' || $host === 'www.paypal.me' || ($host === 'www.paypal.com' && str_contains((string)parse_url($u, PHP_URL_PATH), '/paypalme/'))) {
        $u = preg_replace('~/\d+(\.\d{1,2})?(EUR)?/?$~i', '', rtrim(strtok($u, '?#'), '/'));
        return $u . '/' . $importo . 'EUR';
    }
    if ($host === 'buy.stripe.com') {
        return $u . (str_contains($u, '?') ? '&' : '?') . http_build_query(['client_reference_id' => preg_replace('/[^A-Za-z0-9_-]/', '-', (string)$ordine['numero']), 'prefilled_email' => (string)$ordine['email']]);
    }
    return $u;
}

// ------------------------------------------------------------
// Categorie
// ------------------------------------------------------------

function vt_slug(string $s): string {
    $s = mb_strtolower(trim($s));
    $s = strtr($s, ['à' => 'a', 'á' => 'a', 'è' => 'e', 'é' => 'e', 'ì' => 'i', 'í' => 'i', 'ò' => 'o', 'ó' => 'o', 'ù' => 'u', 'ú' => 'u', 'ç' => 'c', 'ñ' => 'n', 'ä' => 'a', 'ö' => 'o', 'ü' => 'u']);
    $s = trim((string)preg_replace('/[^a-z0-9]+/', '-', $s), '-');
    return substr($s, 0, 120) ?: 'prodotto';
}

function vt_categorie(): array {
    vt_schema();
    return db()->query('SELECT * FROM ' . tbl('vetrina_categorie') . ' ORDER BY ordine, nome')->fetchAll();
}

function vt_categoria_per_slug(string $slug): ?array {
    vt_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('vetrina_categorie') . ' WHERE slug = ?');
    $st->execute([$slug]);
    return $st->fetch() ?: null;
}

/** Crea o modifica una categoria. Ritorna l'id oppure un errore (testo). */
function vt_categoria_salva(int $id, string $nome, string $descrizione, int $ordine): int|string {
    vt_schema();
    $nome = vt_testo($nome, 120);
    if ($nome === '') return 'Scrivi il nome della categoria.';
    $slug = vt_slug($nome);
    $st = db()->prepare('SELECT id FROM ' . tbl('vetrina_categorie') . ' WHERE slug = ? AND id <> ?');
    $st->execute([$slug, $id]);
    if ($st->fetchColumn()) return 'C\'è già una categoria con questo nome.';
    $descrizione = vt_testo($descrizione, 1000, true);
    if ($id > 0) {
        db()->prepare('UPDATE ' . tbl('vetrina_categorie') . ' SET nome = ?, slug = ?, descrizione = ?, ordine = ? WHERE id = ?')->execute([$nome, $slug, $descrizione, $ordine, $id]);
        return $id;
    }
    db()->prepare('INSERT INTO ' . tbl('vetrina_categorie') . ' (nome, slug, descrizione, ordine) VALUES (?, ?, ?, ?)')->execute([$nome, $slug, $descrizione, $ordine]);
    return (int)db()->lastInsertId();
}

function vt_categoria_elimina(int $id): void {
    vt_schema();
    db()->prepare('DELETE FROM ' . tbl('vetrina_prodotti_categorie') . ' WHERE categoria_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM ' . tbl('vetrina_categorie') . ' WHERE id = ?')->execute([$id]);
}

// ------------------------------------------------------------
// Prodotti
// ------------------------------------------------------------

/** Un prodotto dal database, con foto (array), varianti (solo attive se $soloAttive) e id delle categorie. */
function vt_prodotto_completa(array $p, bool $soloAttive = true): array {
    $p['id'] = (int)$p['id'];
    $p['prezzo_cent'] = (int)$p['prezzo_cent'];
    $p['scontato_cent'] = $p['scontato_cent'] === null ? null : (int)$p['scontato_cent'];
    $p['scorta'] = $p['scorta'] === null ? null : (int)$p['scorta'];
    $p['senza_consegna'] = (int)($p['senza_consegna'] ?? 0); // 3.6.0
    $p['foto'] = array_values(array_filter((array)(json_decode((string)$p['foto'], true) ?: []), 'is_string'));
    $st = db()->prepare('SELECT * FROM ' . tbl('vetrina_varianti') . ' WHERE prodotto_id = ?' . ($soloAttive ? ' AND attiva = 1' : '') . ' ORDER BY ordine, id');
    $st->execute([$p['id']]);
    $p['varianti'] = array_map(function ($v) {
        $v['id'] = (int)$v['id'];
        $v['prezzo_cent'] = $v['prezzo_cent'] === null ? null : (int)$v['prezzo_cent'];
        $v['scorta'] = $v['scorta'] === null ? null : (int)$v['scorta'];
        $v['codice'] = (string)($v['codice'] ?? ''); // 3.6.0
        return $v;
    }, $st->fetchAll());
    $st = db()->prepare('SELECT categoria_id FROM ' . tbl('vetrina_prodotti_categorie') . ' WHERE prodotto_id = ?');
    $st->execute([$p['id']]);
    $p['categorie'] = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    return $p;
}

function vt_prodotto(int $id, bool $soloPubblicato = true): ?array {
    vt_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('vetrina_prodotti') . ' WHERE id = ?' . ($soloPubblicato ? ' AND pubblicato = 1' : ''));
    $st->execute([$id]);
    $p = $st->fetch();
    return $p ? vt_prodotto_completa($p, $soloPubblicato) : null;
}

function vt_prodotto_per_slug(string $slug): ?array {
    vt_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('vetrina_prodotti') . ' WHERE slug = ? AND pubblicato = 1');
    $st->execute([$slug]);
    $p = $st->fetch();
    return $p ? vt_prodotto_completa($p) : null;
}

/**
 * I prodotti per l'elenco del sito, del widget o del pannello. $f: categoria (id), evidenza (bool), tutti (anche non
 * pubblicati, per il pannello), cerca (testo), limite. Ogni parametro va nella query come segnaposto, mai nel testo.
 */
function vt_prodotti(array $f = []): array {
    vt_schema();
    $w = []; $par = [];
    if (empty($f['tutti'])) $w[] = 'p.pubblicato = 1';
    if (!empty($f['evidenza'])) $w[] = 'p.evidenza = 1';
    if (!empty($f['categoria'])) { $w[] = 'p.id IN (SELECT prodotto_id FROM ' . tbl('vetrina_prodotti_categorie') . ' WHERE categoria_id = ?)'; $par[] = (int)$f['categoria']; }
    if (($f['cerca'] ?? '') !== '') { $w[] = 'p.nome LIKE ?'; $par[] = '%' . addcslashes((string)$f['cerca'], '%_\\') . '%'; }
    $ordina = match ($f['ordina'] ?? '') { 'prezzo' => 'COALESCE(p.scontato_cent, p.prezzo_cent), p.id', 'prezzo-giu' => 'COALESCE(p.scontato_cent, p.prezzo_cent) DESC, p.id', 'nuovi' => 'p.id DESC', default => 'p.ordine, p.id DESC' };
    $sql = 'SELECT p.* FROM ' . tbl('vetrina_prodotti') . ' p' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY ' . $ordina;
    $lim = (int)($f['limite'] ?? 0);
    if ($lim > 0) $sql .= ' LIMIT ' . min(500, $lim);
    $st = db()->prepare($sql);
    $st->execute($par);
    return array_map('vt_prodotto_completa', $st->fetchAll());
}

/**
 * 2.52.0: i prodotti pubblicati per un documento di un altro addon (filtro catalogo_prodotti): il prezzo che si paga (scontato,
 * se c'è) senza IVA, calcolato in centesimi interi con l'aliquota in decimi, e l'aliquota. Le varianti non entrano: il prezzo è
 * quello del prodotto. Mai i prodotti non pubblicati.
 */
function vt_catalogo(string $cerca = '', int $quanti = 200): array {
    $out = [];
    foreach (vt_prodotti(['cerca' => mb_substr(trim($cerca), 0, 100), 'limite' => max(1, min(500, $quanti))]) as $p) {
        $al = preg_match('/^(\d{1,3})(?:\.(\d))?/', (string)$p['aliquota'], $m) ? (int)$m[1] * 10 + (int)($m[2] ?? 0) : 220; // "22.0" (DECIMAL) -> 220, senza float
        $al = max(0, min(500, $al));
        $lordo = vt_prezzo($p);
        $netto = intdiv(2 * $lordo * 1000 + (1000 + $al), 2 * (1000 + $al)); // arrotondato al centesimo, senza float
        $out[] = ['id' => 'vetrina:' . $p['id'], 'nome' => (string)$p['nome'], 'codice' => (string)$p['codice'], 'prezzo_cent' => $netto, 'aliquota10' => $al, 'fonte' => 'Vetrina'];
    }
    return $out;
}

/** Il prezzo che si paga per un prodotto (o una sua variante): quello della variante, se no lo scontato, se no il pieno. */
function vt_prezzo(array $p, ?array $v = null): int {
    if ($v && $v['prezzo_cent'] !== null) return (int)$v['prezzo_cent'];
    return $p['scontato_cent'] !== null && $p['scontato_cent'] < $p['prezzo_cent'] ? (int)$p['scontato_cent'] : (int)$p['prezzo_cent'];
}

/** Il prezzo pieno barrato da mostrare accanto (solo se c'è uno sconto e la variante non ha un prezzo suo). */
function vt_prezzo_pieno(array $p, ?array $v = null): ?int {
    if ($v && $v['prezzo_cent'] !== null) return null;
    return $p['scontato_cent'] !== null && $p['scontato_cent'] < $p['prezzo_cent'] ? (int)$p['prezzo_cent'] : null;
}

/** Si può comprare? Un prodotto con le varianti è disponibile se almeno una lo è. */
function vt_disponibile(array $p, ?array $v = null): bool {
    if (!empty($p['esaurito'])) return false;
    if ($v) return !empty($v['attiva']) && ($v['scorta'] === null || $v['scorta'] > 0);
    if ($p['varianti']) { foreach ($p['varianti'] as $x) if (vt_disponibile($p, $x)) return true; return false; }
    return $p['scorta'] === null || $p['scorta'] > 0;
}

/** Il nome di una variante: "M, Rosso". */
function vt_variante_nome(array $v): string {
    return implode(', ', array_filter([trim((string)$v['valore1']), trim((string)$v['valore2'])], fn($x) => $x !== ''));
}

/** Le foto ammesse: solo immagini della cartella delle immagini del sito (indirizzi che cominciano con quello degli uploads). */
function vt_foto_ammessa(string $u): bool {
    $base = rtrim(cms_uploads_url(), '/') . '/';
    return str_starts_with($u, $base) && !str_contains($u, '..') && preg_match('~^[A-Za-z0-9_./ %-]+\.(jpe?g|png|webp|gif|avif)$~i', $u) === 1;
}

/**
 * Salva un prodotto dal pannello. $d: i campi del form già letti. Ritorna l'id oppure un errore da mostrare.
 * Varianti: righe [id, valore1, valore2, prezzo, scorta, togli]; quelle vuote si ignorano.
 */
/** 2.66.0: un GTIN (EAN-8, UPC-A, EAN-13, GTIN-14) con la cifra di controllo giusta. */
function vt_gtin_valido(string $g): bool {
    if (!preg_match('/^(\d{8}|\d{12}|\d{13}|\d{14})$/', $g)) return false;
    $cifre = array_map('intval', str_split($g));
    $controllo = array_pop($cifre);
    $somma = 0;
    foreach (array_reverse($cifre) as $i => $c) $somma += $c * ($i % 2 === 0 ? 3 : 1);
    return (10 - $somma % 10) % 10 === $controllo;
}

/** 3.6.0: un codice prodotto pulito: testo semplice su una riga, al massimo 60 caratteri, senza spazi ai lati. */
function vt_codice_pulito($v): string {
    return vt_testo($v, 60);
}

/**
 * 3.6.0: i codici del prodotto e delle sue varianti sono diversi fra loro e da quelli degli altri prodotti e delle loro
 * varianti attive (una variante tolta resta solo nei vecchi ordini e non tiene occupato il codice). Maiuscole e minuscole
 * contano come la stessa lettera. Ritorna '' oppure l'errore da mostrare.
 */
function vt_codici_controlla(int $id, string $codice, array $varianti): string {
    $miei = [];
    if ($codice !== '') $miei[] = $codice;
    foreach ($varianti as $r) {
        if (!is_array($r) || !empty($r['togli'])) continue;
        if (vt_testo($r['valore1'] ?? '', 60) === '' && vt_testo($r['valore2'] ?? '', 60) === '') continue;
        $c = vt_codice_pulito($r['codice'] ?? '');
        if ($c !== '') $miei[] = $c;
    }
    $visti = [];
    foreach ($miei as $c) {
        $k = mb_strtolower($c);
        if (isset($visti[$k])) return 'Il codice prodotto «' . $c . '» è scritto due volte in questo prodotto: ogni codice vale per un solo prodotto o una sola variante.';
        $visti[$k] = true;
    }
    foreach ($miei as $c) {
        $st = db()->prepare('SELECT nome FROM ' . tbl('vetrina_prodotti') . ' WHERE codice = ? AND id <> ? LIMIT 1');
        $st->execute([$c, $id]);
        if (($n = $st->fetchColumn()) !== false) return 'Il codice prodotto «' . $c . '» è già usato dal prodotto «' . $n . '»: ogni codice vale per un solo prodotto o una sola variante. Scegline un altro.';
        $st = db()->prepare('SELECT p.nome FROM ' . tbl('vetrina_varianti') . ' v JOIN ' . tbl('vetrina_prodotti') . ' p ON p.id = v.prodotto_id WHERE v.codice = ? AND v.attiva = 1 AND v.prodotto_id <> ? LIMIT 1');
        $st->execute([$c, $id]);
        if (($n = $st->fetchColumn()) !== false) return 'Il codice prodotto «' . $c . '» è già usato da una variante del prodotto «' . $n . '»: ogni codice vale per un solo prodotto o una sola variante. Scegline un altro.';
    }
    return '';
}

function vt_prodotto_salva(int $id, array $d): int|string {
    vt_schema();
    $nome = vt_testo($d['nome'] ?? '', 200);
    if ($nome === '') return 'Scrivi il nome del prodotto.';
    $prezzo = vt_cent($d['prezzo'] ?? '');
    if ($prezzo === null) return 'Scrivi il prezzo in euro, per esempio 24,90.';
    $sc = trim((string)($d['scontato'] ?? '')) === '' ? null : vt_cent($d['scontato']);
    if (trim((string)($d['scontato'] ?? '')) !== '' && $sc === null) return 'Il prezzo scontato non si legge: scrivilo come 19,90 oppure lascialo vuoto.';
    if ($sc !== null && $sc >= $prezzo) return 'Il prezzo scontato deve essere più basso del prezzo pieno.';
    $scorta = trim((string)($d['scorta'] ?? '')) === '' ? null : (ctype_digit(trim((string)$d['scorta'])) ? min(1000000, (int)$d['scorta']) : -1);
    if ($scorta === -1) return 'Le scorte sono un numero intero (0 o più), oppure vuoto se non le conti.';
    $aliquota = (float)str_replace(',', '.', (string)($d['aliquota'] ?? vt_impostazioni()['aliquota']));
    if ($aliquota < 0 || $aliquota > 50) return 'L\'aliquota IVA va da 0 a 50.';
    $gtin = preg_replace('/[\s-]+/', '', (string)($d['gtin'] ?? ''));
    if ($gtin !== '' && !vt_gtin_valido($gtin)) return 'Il codice a barre (GTIN/EAN) non è giusto: sono 8, 12, 13 o 14 cifre e l\'ultima è di controllo. Copialo dalla confezione o lascialo vuoto.';
    $slug = vt_slug(trim((string)($d['slug'] ?? '')) !== '' ? (string)$d['slug'] : $nome);
    if (in_array($slug, VT_RISERVATI, true)) $slug .= '-1';
    $base = $slug; $k = 2;
    while (true) {
        $st = db()->prepare('SELECT id FROM ' . tbl('vetrina_prodotti') . ' WHERE slug = ? AND id <> ?');
        $st->execute([$slug, $id]);
        if (!$st->fetchColumn()) break;
        $slug = $base . '-' . $k++;
    }
    $foto = array_values(array_unique(array_filter(array_map('strval', (array)($d['foto'] ?? [])), 'vt_foto_ammessa')));
    // 3.6.0: il codice prodotto (SKU) è unico nel negozio, prodotti e varianti insieme.
    $codice = vt_codice_pulito($d['codice'] ?? '');
    $erroreCodice = vt_codici_controlla($id, $codice, (array)($d['varianti'] ?? []));
    if ($erroreCodice !== '') return $erroreCodice;
    $campi = [
        'nome' => $nome, 'slug' => $slug, 'breve' => vt_testo($d['breve'] ?? '', 400), 'descrizione' => vt_testo($d['descrizione'] ?? '', 20000, true),
        'prezzo_cent' => $prezzo, 'scontato_cent' => $sc, 'aliquota' => $aliquota, 'foto' => json_encode(array_slice($foto, 0, 12), JSON_UNESCAPED_SLASHES),
        'opzione1' => vt_testo($d['opzione1'] ?? '', 40), 'opzione2' => vt_testo($d['opzione2'] ?? '', 40), 'scorta' => $scorta,
        'esaurito' => empty($d['esaurito']) ? 0 : 1, 'evidenza' => empty($d['evidenza']) ? 0 : 1, 'pubblicato' => empty($d['pubblicato']) ? 0 : 1,
        'codice' => $codice, 'senza_consegna' => empty($d['senza_consegna']) ? 0 : 1, 'marca' => vt_testo($d['marca'] ?? '', 80), 'gtin' => $gtin, 'ordine' => max(-9999, min(9999, (int)($d['ordine'] ?? 0))),
    ];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($id > 0) {
            $set = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($campi)));
            $pdo->prepare('UPDATE ' . tbl('vetrina_prodotti') . " SET $set, aggiornato = NOW() WHERE id = ?")->execute([...array_values($campi), $id]);
        } else {
            $col = implode(', ', array_map(fn($k) => "`$k`", array_keys($campi)));
            $pdo->prepare('INSERT INTO ' . tbl('vetrina_prodotti') . " ($col, creato, aggiornato) VALUES (" . implode(', ', array_fill(0, count($campi), '?')) . ', NOW(), NOW())')->execute(array_values($campi));
            $id = (int)$pdo->lastInsertId();
        }
        // Categorie: solo quelle che esistono.
        $pdo->prepare('DELETE FROM ' . tbl('vetrina_prodotti_categorie') . ' WHERE prodotto_id = ?')->execute([$id]);
        $esistono = array_map('intval', $pdo->query('SELECT id FROM ' . tbl('vetrina_categorie'))->fetchAll(PDO::FETCH_COLUMN));
        foreach (array_unique(array_map('intval', (array)($d['categorie'] ?? []))) as $c) {
            if (in_array($c, $esistono, true)) $pdo->prepare('INSERT INTO ' . tbl('vetrina_prodotti_categorie') . ' (prodotto_id, categoria_id) VALUES (?, ?)')->execute([$id, $c]);
        }
        // Varianti: si aggiornano quelle di questo prodotto (un id di un altro prodotto non si tocca), si aggiungono le nuove.
        $st = $pdo->prepare('SELECT id FROM ' . tbl('vetrina_varianti') . ' WHERE prodotto_id = ?');
        $st->execute([$id]);
        $mie = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        $ordine = 0;
        foreach ((array)($d['varianti'] ?? []) as $r) {
            if (!is_array($r)) continue;
            $vid = (int)($r['id'] ?? 0);
            if ($vid && !in_array($vid, $mie, true)) continue;
            $v1 = vt_testo($r['valore1'] ?? '', 60); $v2 = vt_testo($r['valore2'] ?? '', 60);
            if (!empty($r['togli']) || ($v1 === '' && $v2 === '')) {
                if ($vid) $pdo->prepare('UPDATE ' . tbl('vetrina_varianti') . ' SET attiva = 0 WHERE id = ?')->execute([$vid]); // le varianti già ordinate restano nei vecchi ordini
                continue;
            }
            $vp = trim((string)($r['prezzo'] ?? '')) === '' ? null : vt_cent($r['prezzo']);
            if (trim((string)($r['prezzo'] ?? '')) !== '' && $vp === null) throw new RuntimeException('Il prezzo della variante «' . trim($v1 . ' ' . $v2) . '» non si legge.');
            $vs = trim((string)($r['scorta'] ?? '')) === '' ? null : (ctype_digit(trim((string)$r['scorta'])) ? min(1000000, (int)$r['scorta']) : -1);
            if ($vs === -1) throw new RuntimeException('Le scorte della variante «' . trim($v1 . ' ' . $v2) . '» sono un numero intero, oppure vuoto.');
            $vc = vt_codice_pulito($r['codice'] ?? '');
            if ($vid) $pdo->prepare('UPDATE ' . tbl('vetrina_varianti') . ' SET valore1 = ?, valore2 = ?, prezzo_cent = ?, scorta = ?, codice = ?, attiva = 1, ordine = ? WHERE id = ?')->execute([$v1, $v2, $vp, $vs, $vc, $ordine++, $vid]);
            else $pdo->prepare('INSERT INTO ' . tbl('vetrina_varianti') . ' (prodotto_id, valore1, valore2, prezzo_cent, scorta, codice, attiva, ordine) VALUES (?, ?, ?, ?, ?, ?, 1, ?)')->execute([$id, $v1, $v2, $vp, $vs, $vc, $ordine++]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        if ($e instanceof RuntimeException && !$e instanceof PDOException) return $e->getMessage();
        throw $e;
    }
    return $id;
}

function vt_prodotto_elimina(int $id): void {
    vt_schema();
    // Le righe degli ordini sono una copia: eliminare un prodotto non cambia gli ordini già arrivati.
    db()->prepare('DELETE FROM ' . tbl('vetrina_prodotti_categorie') . ' WHERE prodotto_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM ' . tbl('vetrina_varianti') . ' WHERE prodotto_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM ' . tbl('vetrina_prodotti') . ' WHERE id = ?')->execute([$id]);
}

/** Le schede dei prodotti per la sitemap (filtro sitemap_voci del nucleo). */
function vt_sitemap_voci(): array {
    $out = [['loc' => vt_url_assoluto(vt_base()), 'lastmod' => '', 'tipo' => 'pagine', 'immagine' => '']];
    foreach (vt_prodotti() as $p) {
        $out[] = ['loc' => vt_url_assoluto(vt_base() . $p['slug'] . '/'), 'lastmod' => (string)$p['aggiornato'], 'tipo' => 'pagine',
            'immagine' => $p['foto'] ? (preg_match('~^https?://~', $p['foto'][0]) ? $p['foto'][0] : vt_origine() . $p['foto'][0]) : ''];
    }
    // 2.40.0: anche le condizioni di vendita (pagina index con il canonical), se il testo c'è. Carrello e ordine restano fuori (noindex).
    if (trim((string)(vt_impostazioni()['condizioni'] ?? '')) !== '') $out[] = ['loc' => vt_url_assoluto(vt_base() . 'condizioni/'), 'lastmod' => '', 'tipo' => 'pagine', 'immagine' => ''];
    return $out;
}

/**
 * 2.2: le voci per "Scegli dal sito" (filtro collegamenti_sito): la pagina del negozio, le categorie (?categoria=) e i prodotti,
 * quelli nascosti come bozza (solo l'amministratore li vede nella finestra). $q: la ricerca, già pulita dal nucleo.
 */
function vt_collegamenti(string $q, bool $admin): array {
    $b = vt_base();
    $out = [['tipo' => 'negozio', 'tipo_nome' => 'Negozio', 'titolo' => (string)(vt_impostazioni()['nome_negozio'] ?: 'Negozio'), 'percorso' => $b, 'stato' => 'pubblicato']];
    foreach (vt_categorie() as $c) $out[] = ['tipo' => 'negozio', 'tipo_nome' => 'Negozio', 'titolo' => 'Negozio: ' . $c['nome'], 'percorso' => $b . '?categoria=' . rawurlencode((string)$c['slug']), 'stato' => 'pubblicato'];
    foreach (vt_prodotti(['tutti' => $admin, 'cerca' => $q, 'limite' => 200]) as $p) {
        $out[] = ['tipo' => 'prodotto', 'tipo_nome' => 'Prodotto', 'titolo' => (string)$p['nome'], 'percorso' => $b . $p['slug'] . '/', 'stato' => (int)$p['pubblicato'] ? 'pubblicato' : 'bozza'];
    }
    return $out;
}

/** Lo schema e l'host del sito ("https://esempio.it"), per gli indirizzi che cominciano con "/". */
function vt_origine(): string {
    return (string)preg_replace('~^(https?://[^/]+).*$~', '$1', cms_url_sito());
}

// ------------------------------------------------------------
// Carrello: cookie firmato con le righe [prodotto, variante, quantità]. Mai i prezzi.
// ------------------------------------------------------------

function vt_segreto(): string {
    $s = (string)get_setting('vetrina_segreto', '');
    if (strlen($s) < 32) { $s = bin2hex(random_bytes(32)); save_setting('vetrina_segreto', $s); }
    return $s;
}

/** Le righe del carrello dal cookie: [[p, v, q], ...]. Un cookie manomesso (firma sbagliata) vale come carrello vuoto. */
function vt_carrello_leggi(): array {
    $c = (string)($_COOKIE[VT_COOKIE] ?? '');
    if ($c === '' || strlen($c) > 3000 || !str_contains($c, '.')) return [];
    [$dati, $firma] = explode('.', $c, 2);
    if (!hash_equals(hash_hmac('sha256', $dati, vt_segreto()), $firma)) return [];
    $r = json_decode((string)base64_decode(strtr($dati, '-_', '+/'), true), true);
    if (!is_array($r)) return [];
    $out = [];
    foreach (array_slice($r, 0, VT_RIGHE_MAX) as $x) {
        if (!is_array($x) || count($x) !== 3) continue;
        [$p, $v, $q] = array_map('intval', $x);
        if ($p > 0 && $v >= 0 && $q >= 1) $out[] = [$p, $v, min(VT_QTA_MAX, $q)];
    }
    return $out;
}

/** Scrive il carrello nel cookie (vuoto: lo cancella). Il cookie dura 30 giorni, HttpOnly, SameSite=Lax. */
function vt_carrello_scrivi(array $righe): void {
    $righe = array_slice(array_values($righe), 0, VT_RIGHE_MAX);
    $opz = ['path' => (cms_sito_base() ?: '') . '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => function_exists('sicurezza_https') && sicurezza_https()];
    if (!$righe) { setcookie(VT_COOKIE, '', ['expires' => time() - 3600] + $opz); unset($_COOKIE[VT_COOKIE]); return; }
    $dati = rtrim(strtr(base64_encode(json_encode($righe)), '+/', '-_'), '=');
    $v = $dati . '.' . hash_hmac('sha256', $dati, vt_segreto());
    setcookie(VT_COOKIE, $v, ['expires' => time() + 30 * 86400] + $opz);
    $_COOKIE[VT_COOKIE] = $v;
}

/** Quante unità ci sono nel carrello (per il widget Carrello). Senza cookie: 0, senza toccare il database. */
function vt_carrello_unita(): int {
    return array_sum(array_map(fn($r) => $r[2], vt_carrello_leggi()));
}

/**
 * Aggiunge una riga. Il prodotto deve essere pubblicato e disponibile; la variante deve essere di quel prodotto (una
 * variante di un altro prodotto si rifiuta); un prodotto con varianti ne vuole una. Ritorna '' oppure un errore.
 */
function vt_carrello_aggiungi(int $pid, int $vid, int $q): string {
    $p = vt_prodotto($pid);
    if (!$p) return 'Il prodotto non c\'è più.';
    if ($q < 1 || $q > VT_QTA_MAX) return 'La quantità va da 1 a ' . VT_QTA_MAX . '.';
    $v = null;
    if ($p['varianti']) {
        foreach ($p['varianti'] as $x) if ($x['id'] === $vid) $v = $x;
        if (!$v) return 'Scegli ' . mb_strtolower(trim($p['opzione1'] . ($p['opzione2'] !== '' ? ' e ' . $p['opzione2'] : '')) ?: 'una variante') . '.';
    } elseif ($vid !== 0) return 'Questa variante non è di questo prodotto.';
    if (!vt_disponibile($p, $v)) return 'Questo prodotto è esaurito.';
    $righe = vt_carrello_leggi();
    $trovata = false;
    foreach ($righe as &$r) if ($r[0] === $pid && $r[1] === $vid) { $r[2] = min(VT_QTA_MAX, $r[2] + $q); $trovata = true; }
    unset($r);
    if (!$trovata) {
        if (count($righe) >= VT_RIGHE_MAX) return 'Il carrello è pieno: al massimo ' . VT_RIGHE_MAX . ' prodotti diversi.';
        $righe[] = [$pid, $vid, $q];
    }
    vt_carrello_scrivi($righe);
    return '';
}

/** Cambia le quantità (0 toglie la riga). $q: [indice => quantità]. */
function vt_carrello_aggiorna(array $q): void {
    $righe = vt_carrello_leggi();
    foreach ($righe as $i => &$r) {
        if (!array_key_exists($i, $q)) continue;
        $n = (int)$q[$i];
        $r[2] = max(0, min(VT_QTA_MAX, $n));
    }
    unset($r);
    vt_carrello_scrivi(array_values(array_filter($righe, fn($r) => $r[2] > 0)));
}

/**
 * Il carrello calcolato dal database: righe con nome, variante, prezzo unitario, totale, disponibilità e quanti pezzi
 * restano; subtotale, spedizione (secondo la consegna), totale e IVA compresa. Le righe che non esistono più si tolgono.
 * $righe vuoto: quelle del cookie.
 */
function vt_carrello_calcola(?array $righe = null, string $consegna = 'spedizione'): array {
    $righe ??= vt_carrello_leggi();
    $out = []; $sub = 0; $iva = 0; $problemi = [];
    foreach ($righe as $i => [$pid, $vid, $q]) {
        $p = vt_prodotto((int)$pid);
        if (!$p) { $problemi[] = 'Un prodotto del carrello non c\'è più ed è stato tolto.'; continue; }
        $v = null;
        if ($p['varianti']) { foreach ($p['varianti'] as $x) if ($x['id'] === (int)$vid) $v = $x; if (!$v) { $problemi[] = '«' . $p['nome'] . '»: la variante scelta non c\'è più.'; continue; } }
        elseif ((int)$vid !== 0) { $problemi[] = '«' . $p['nome'] . '»: variante non valida, tolta.'; continue; }
        $q = max(1, min(VT_QTA_MAX, (int)$q));
        $prezzo = vt_prezzo($p, $v);
        $scorta = $v ? $v['scorta'] : $p['scorta'];
        $disp = vt_disponibile($p, $v) && ($scorta === null || $scorta >= $q);
        $tot = $prezzo * $q;
        $sub += $tot;
        $al = (float)$p['aliquota'];
        $iva += (int)round($tot - $tot / (1 + $al / 100));
        $out[] = ['indice' => $i, 'prodotto_id' => $p['id'], 'variante_id' => $v ? $v['id'] : 0, 'nome' => $p['nome'], 'slug' => $p['slug'], 'variante' => $v ? vt_variante_nome($v) : '',
            'foto' => $p['foto'][0] ?? '', 'prezzo_cent' => $prezzo, 'qta' => $q, 'totale_cent' => $tot, 'disponibile' => $disp, 'scorta' => $scorta, 'aliquota' => $al,
            // 3.6.0: il codice prodotto (quello della variante, se no quello del prodotto) e se il prodotto si consegna
            'codice' => $v && ($v['codice'] ?? '') !== '' ? (string)$v['codice'] : (string)$p['codice'], 'senza_consegna' => !empty($p['senza_consegna'])];
    }
    $s = vt_impostazioni();
    $sped = 0;
    // 3.6.0: un carrello di soli prodotti senza consegna (digitali o servizi) non ha spese di consegna, qualunque consegna arrivi.
    $senzaConsegna = $out && !array_filter($out, fn($r) => !$r['senza_consegna']);
    if ($consegna === 'spedizione' && $out && !$senzaConsegna) {
        $sped = (int)$s['spedizione_cent'];
        if ((int)$s['gratis_oltre_cent'] > 0 && $sub >= (int)$s['gratis_oltre_cent']) $sped = 0;
        // L'IVA della spedizione con l'aliquota predefinita del negozio.
        $iva += (int)round($sped - $sped / (1 + (float)$s['aliquota'] / 100));
    }
    return ['righe' => $out, 'subtotale_cent' => $sub, 'spedizione_cent' => $sped, 'totale_cent' => $sub + $sped, 'iva_cent' => $iva, 'problemi' => $problemi, 'senza_consegna' => $senzaConsegna,
        'disponibile' => $out && !array_filter($out, fn($r) => !$r['disponibile'])];
}

// ------------------------------------------------------------
// Ordini
// ------------------------------------------------------------

function vt_ip(): string {
    if (!function_exists('sicurezza_ip')) require_once dirname(__DIR__, 3) . '/includes/sicurezza.php';
    return substr(sicurezza_ip(), 0, 45);
}

/** Troppe richieste d'ordine da questo indirizzo nell'ultima ora? */
function vt_troppi(): bool {
    vt_schema();
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('vetrina_ordini') . ' WHERE ip = ? AND creato > DATE_SUB(NOW(), INTERVAL 1 HOUR)');
    $st->execute([vt_ip()]);
    return (int)$st->fetchColumn() >= VT_ORDINI_ORA;
}

/**
 * Legge e controlla i dati della richiesta d'ordine. Ritorna [dati, errori (campo => messaggio)].
 * Il captcha si controlla a parte (vale una volta sola).
 */
function vt_ordine_leggi(array $p, bool $senzaConsegna = false): array {
    $d = [
        'nome' => vt_testo($p['nome'] ?? '', 120), 'email' => mb_strtolower(vt_testo($p['email'] ?? '', 190)), 'telefono' => vt_testo($p['telefono'] ?? '', 40),
        'indirizzo' => vt_testo($p['indirizzo'] ?? '', 200), 'cap' => vt_testo($p['cap'] ?? '', 10), 'citta' => vt_testo($p['citta'] ?? '', 100),
        'consegna' => (string)($p['consegna'] ?? ''), 'metodo' => (string)($p['metodo'] ?? ''), 'note' => vt_testo($p['note'] ?? '', 2000, true),
        'consenso' => !empty($p['consenso']),
    ];
    $e = [];
    if (($p['sito_web'] ?? '') !== '') $e['robot'] = 'Richiesta non valida.';
    if (mb_strlen($d['nome']) < 2) $e['nome'] = 'Scrivi nome e cognome.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n,;<>"]/', $d['email'])) $e['email'] = 'Controlla l\'indirizzo email: sembra incompleto.';
    $cifre = preg_replace('/\D/', '', $d['telefono']);
    if (!preg_match('/^\+?[0-9 .\/()-]{6,30}$/', $d['telefono']) || strlen($cifre) < 6 || strlen($cifre) > 15) $e['telefono'] = 'Scrivi un numero di telefono: ti chiamiamo solo se serve per l\'ordine.';
    // 3.6.0: un carrello di soli prodotti senza consegna non chiede né consegna né indirizzo.
    if ($senzaConsegna) $d['consegna'] = 'nessuna';
    elseif (!isset(vt_consegne_attive()[$d['consegna']])) $e['consegna'] = 'Scegli come vuoi ricevere l\'ordine.';
    if ($d['consegna'] === 'spedizione') {
        if (mb_strlen($d['indirizzo']) < 4) $e['indirizzo'] = 'Scrivi via e numero civico.';
        if (!preg_match('/^\d{5}$/', $d['cap'])) $e['cap'] = 'Il CAP ha cinque cifre.';
        if (mb_strlen($d['citta']) < 2) $e['citta'] = 'Scrivi la città.';
    } else { $d['indirizzo'] = $d['cap'] = $d['citta'] = ''; }
    if (!isset(vt_metodi_attivi($senzaConsegna)[$d['metodo']])) $e['metodo'] = 'Scegli come vuoi pagare.';
    // 3.6.0: privato o azienda, con i dati per la fattura
    [$d['fatturazione'], $ef] = vt_fatturazione_leggi($p);
    $d['cliente'] = $d['fatturazione'] ? 'azienda' : 'privato';
    $e += $ef;
    if (!$d['consenso']) $e['consenso'] = 'Per inviare la richiesta serve la spunta sulle condizioni di vendita e sull\'informativa privacy.';
    return [$d, $e];
}

/**
 * 3.6.0: la partita IVA italiana: 11 cifre con l'ultima di controllo (lo stesso calcolo dell'Agenzia delle Entrate).
 * Il prefisso IT, gli spazi e i punti si tolgono prima.
 */
function vt_piva_it_valida(string $p): bool {
    if (!preg_match('/^\d{11}$/', $p) || $p === '00000000000') return false;
    $somma = 0;
    for ($i = 0; $i < 10; $i++) {
        $c = (int)$p[$i];
        if ($i % 2 === 1) { $c *= 2; if ($c > 9) $c -= 9; }
        $somma += $c;
    }
    return (10 - $somma % 10) % 10 === (int)$p[10];
}

/**
 * 3.6.0: i dati di fatturazione dal modulo d'ordine. Privato: null. Azienda: ragione sociale, partita IVA (Italia: 11 cifre
 * con il controllo, il prefisso IT si toglie; un'altra nazione dell'Unione: due lettere e da 2 a 13 caratteri), codice fiscale
 * facoltativo (11 cifre o 16 caratteri), codice destinatario SDI (7 caratteri) oppure PEC (almeno uno dei due), sede.
 * Ritorna [dati o null, errori (campo => messaggio)].
 */
function vt_fatturazione_leggi(array $p): array {
    if (($p['cliente'] ?? '') !== 'azienda' || empty(vt_impostazioni()['fattura'])) return [null, []];
    $f = [
        'ragione_sociale' => vt_testo($p['f_ragione'] ?? '', 160),
        'piva' => strtoupper((string)preg_replace('/[\s.\-]+/', '', vt_testo($p['f_piva'] ?? '', 30))),
        'codice_fiscale' => strtoupper((string)preg_replace('/\s+/', '', vt_testo($p['f_cf'] ?? '', 30))),
        'sdi' => strtoupper((string)preg_replace('/\s+/', '', vt_testo($p['f_sdi'] ?? '', 20))),
        'pec' => mb_strtolower(vt_testo($p['f_pec'] ?? '', 190)),
        'indirizzo' => vt_testo($p['f_indirizzo'] ?? '', 200), 'cap' => vt_testo($p['f_cap'] ?? '', 10), 'citta' => vt_testo($p['f_citta'] ?? '', 100),
        'provincia' => strtoupper(vt_testo($p['f_provincia'] ?? '', 2)), 'nazione' => 'IT',
    ];
    $e = [];
    if (mb_strlen($f['ragione_sociale']) < 2) $e['f_ragione'] = 'Scrivi la ragione sociale dell\'azienda, come sta nella visura.';
    if (str_starts_with($f['piva'], 'IT')) $f['piva'] = substr($f['piva'], 2);
    if (preg_match('/^\d+$/', $f['piva'])) {
        if (!vt_piva_it_valida($f['piva'])) $e['f_piva'] = 'La partita IVA italiana ha 11 cifre e l\'ultima è di controllo: questa non torna. Copiala dalla visura o da una fattura.';
    } elseif (preg_match('/^([A-Z]{2})([A-Z0-9]{2,13})$/', $f['piva'], $m) && $m[1] !== 'IT') {
        $f['nazione'] = $m[1];
    } else $e['f_piva'] = 'Scrivi la partita IVA: per l\'Italia 11 cifre (il prefisso IT si può lasciare), per un\'altra nazione con le due lettere davanti.';
    if ($f['codice_fiscale'] !== '' && !preg_match('/^(\d{11}|[A-Z]{6}\d{2}[A-Z]\d{2}[A-Z]\d{3}[A-Z])$/', $f['codice_fiscale'])) $e['f_cf'] = 'Il codice fiscale dell\'azienda ha 11 cifre (o 16 caratteri per una ditta individuale). Lascialo vuoto se è uguale alla partita IVA.';
    if ($f['sdi'] !== '' && !preg_match('/^[A-Z0-9]{7}$/', $f['sdi'])) $e['f_sdi'] = 'Il codice destinatario ha 7 caratteri, lettere e numeri (per esempio M5UXCR1).';
    if ($f['pec'] !== '' && (!filter_var($f['pec'], FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n,;<>"]/', $f['pec']))) $e['f_pec'] = 'Controlla l\'indirizzo PEC: sembra incompleto.';
    if ($f['sdi'] === '' && $f['pec'] === '' && $f['nazione'] === 'IT') $e['f_sdi'] = 'Scrivi il codice destinatario oppure la PEC: serve almeno uno dei due per mandarti la fattura.';
    if (mb_strlen($f['indirizzo']) < 4) $e['f_indirizzo'] = 'Scrivi via e numero civico della sede.';
    if ($f['nazione'] === 'IT' && !preg_match('/^\d{5}$/', $f['cap'])) $e['f_cap'] = 'Il CAP della sede ha cinque cifre.';
    if (mb_strlen($f['citta']) < 2) $e['f_citta'] = 'Scrivi la città della sede.';
    if ($f['provincia'] !== '' && !preg_match('/^[A-Z]{2}$/', $f['provincia'])) $e['f_provincia'] = 'La provincia sono due lettere, per esempio BO.';
    return [$f, $e];
}

/** Il prossimo numero d'ordine dell'anno: 2026-0001. */
function vt_numero_nuovo(): string {
    $anno = date('Y');
    $st = db()->prepare('SELECT MAX(CAST(SUBSTRING(numero, 6) AS UNSIGNED)) FROM ' . tbl('vetrina_ordini') . ' WHERE numero LIKE ?');
    $st->execute([$anno . '-%']);
    return $anno . '-' . str_pad((string)((int)$st->fetchColumn() + 1), 4, '0', STR_PAD_LEFT);
}

/**
 * Crea l'ordine dal carrello. Ricalcola tutto, scala le scorte in una transazione (se un pezzo è finito nel frattempo
 * non crea niente). Ritorna ['ordine' => riga] oppure ['errore' => testo].
 */
function vt_ordine_crea(array $d, array $righeCarrello): array {
    vt_schema();
    $calc = vt_carrello_calcola($righeCarrello, $d['consegna']);
    if (!$calc['righe']) return ['errore' => 'Il carrello è vuoto.'];
    if (!$calc['disponibile']) return ['errore' => 'Uno dei prodotti non è più disponibile nella quantità scelta: controlla il carrello.'];
    $pdo = db();
    for ($giro = 0; $giro < 5; $giro++) {
        $pdo->beginTransaction();
        try {
            foreach ($calc['righe'] as $r) {
                if ($r['scorta'] === null) continue;
                $st = $r['variante_id']
                    ? $pdo->prepare('UPDATE ' . tbl('vetrina_varianti') . ' SET scorta = scorta - ? WHERE id = ? AND prodotto_id = ? AND scorta IS NOT NULL AND scorta >= ?')
                    : $pdo->prepare('UPDATE ' . tbl('vetrina_prodotti') . ' SET scorta = scorta - ? WHERE id = ? AND scorta IS NOT NULL AND scorta >= ?');
                $st->execute($r['variante_id'] ? [$r['qta'], $r['variante_id'], $r['prodotto_id'], $r['qta']] : [$r['qta'], $r['prodotto_id'], $r['qta']]);
                if ($st->rowCount() !== 1) { $pdo->rollBack(); return ['errore' => '«' . $r['nome'] . '» è appena finito: controlla il carrello.']; }
            }
            $numero = vt_numero_nuovo();
            $righe = array_map(fn($r) => array_intersect_key($r, array_flip(['prodotto_id', 'variante_id', 'codice', 'nome', 'variante', 'prezzo_cent', 'qta', 'totale_cent', 'aliquota'])) + ['scorta_scalata' => $r['scorta'] !== null], $calc['righe']);
            $storia = json_encode([['quando' => date('Y-m-d H:i:s'), 'stato' => 'nuovo']]);
            $pdo->prepare('INSERT INTO ' . tbl('vetrina_ordini') . ' (numero, stato, nome, email, telefono, indirizzo, cap, citta, consegna, metodo, note, righe, subtotale_cent, spedizione_cent, totale_cent, iva_cent, consenso, storia, ip, fatturazione, creato, aggiornato)
                VALUES (?, \'nuovo\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())')
                ->execute([$numero, $d['nome'], $d['email'], $d['telefono'], $d['indirizzo'], $d['cap'], $d['citta'], $d['consegna'], $d['metodo'], $d['note'],
                    json_encode($righe, JSON_UNESCAPED_UNICODE), $calc['subtotale_cent'], $calc['spedizione_cent'], $calc['totale_cent'], $calc['iva_cent'], date('Y-m-d'), $storia, vt_ip(),
                    !empty($d['fatturazione']) ? json_encode($d['fatturazione'], JSON_UNESCAPED_UNICODE) : null]);
            $id = (int)$pdo->lastInsertId();
            $pdo->commit();
            $o = vt_ordine($id);
            // 3.6.0: l'evento Nuovo per i webhook (se qualcuno lo ascolta). Un errore qui non ferma l'ordine.
            try { vt_ordine_eventi($o, 'nuovo'); } catch (Throwable $e) { error_log('vetrina eventi: ' . $e->getMessage()); }
            return ['ordine' => $o];
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ((string)$e->getCode() === '23000') continue; // due ordini con lo stesso numero nello stesso istante: si riprova
            throw $e;
        }
    }
    return ['errore' => 'Il negozio è molto occupato: riprova tra un momento.'];
}

function vt_ordine(int $id): ?array {
    vt_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('vetrina_ordini') . ' WHERE id = ?');
    $st->execute([$id]);
    $o = $st->fetch();
    return $o ? vt_ordine_completa($o) : null;
}

function vt_ordine_per_numero(string $numero): ?array {
    vt_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('vetrina_ordini') . ' WHERE numero = ?');
    $st->execute([$numero]);
    $o = $st->fetch();
    return $o ? vt_ordine_completa($o) : null;
}

function vt_ordine_completa(array $o): array {
    $o['id'] = (int)$o['id'];
    foreach (['subtotale_cent', 'spedizione_cent', 'totale_cent', 'iva_cent'] as $k) $o[$k] = (int)$o[$k];
    $o['righe'] = json_decode((string)$o['righe'], true) ?: [];
    $o['storia'] = json_decode((string)$o['storia'], true) ?: [];
    // 3.6.0: i dati di fatturazione (null per un privato e per gli ordini di prima)
    $f = json_decode((string)($o['fatturazione'] ?? ''), true);
    $o['fatturazione'] = is_array($f) ? $f : null;
    return $o;
}

/** La firma del link della pagina "ordine ricevuto" (solo chi ha fatto l'ordine la apre). */
function vt_ordine_firma(array $o): string {
    return substr(hash_hmac('sha256', 'ordine|' . $o['numero'] . '|' . $o['email'], vt_segreto()), 0, 32);
}

function vt_ordine_url(array $o): string {
    return vt_base() . 'ordine/fatto/?' . http_build_query(['n' => $o['numero'], 'k' => vt_ordine_firma($o)]);
}

/** Gli ordini per il pannello: filtro per stato e ricerca (nome, email o numero). */
function vt_ordini(string $stato = '', string $cerca = '', int $limite = 200): array {
    vt_schema();
    $w = []; $par = [];
    if (isset(VT_STATI[$stato])) { $w[] = 'stato = ?'; $par[] = $stato; }
    if ($cerca !== '') { $w[] = '(nome LIKE ? OR email LIKE ? OR numero LIKE ?)'; $l = '%' . addcslashes($cerca, '%_\\') . '%'; array_push($par, $l, $l, $l); }
    $st = db()->prepare('SELECT * FROM ' . tbl('vetrina_ordini') . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY id DESC LIMIT ' . max(1, min(1000, $limite)));
    $st->execute($par);
    return array_map('vt_ordine_completa', $st->fetchAll());
}

function vt_ordini_conta(string $stato): int {
    vt_schema();
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('vetrina_ordini') . ' WHERE stato = ?');
    $st->execute([$stato]);
    return (int)$st->fetchColumn();
}

/**
 * Cambia lo stato di un ordine, lo scrive nella storia e manda l'email al cliente (se $avvisa). Annullare rimette le
 * scorte scalate; togliere l'annullamento le riprende (se ci sono ancora: se no l'ordine resta annullato).
 * Ritorna '' oppure un errore.
 */
function vt_ordine_stato(int $id, string $stato, bool $avvisa = true, string $messaggio = '', string $da = '', ?string $soloDa = null): string {
    if (!isset(VT_STATI[$stato])) return 'Stato sconosciuto.';
    $o = vt_ordine($id);
    if (!$o) return 'Ordine non trovato.';
    if ($o['stato'] === $stato) return '';
    // 3.6.0: $soloDa (per Stripe): cambia solo se l'ordine è ancora in quello stato; se no non fa niente.
    if ($soloDa !== null && $o['stato'] !== $soloDa) return '';
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $verso = $stato === 'annullato' ? 1 : ($o['stato'] === 'annullato' ? -1 : 0);
        if ($verso) foreach ($o['righe'] as $r) {
            if (empty($r['scorta_scalata'])) continue;
            $q = (int)$r['qta'];
            $st = !empty($r['variante_id'])
                ? $pdo->prepare('UPDATE ' . tbl('vetrina_varianti') . ' SET scorta = scorta + ? WHERE id = ? AND scorta IS NOT NULL AND scorta + ? >= 0')
                : $pdo->prepare('UPDATE ' . tbl('vetrina_prodotti') . ' SET scorta = scorta + ? WHERE id = ? AND scorta IS NOT NULL AND scorta + ? >= 0');
            $st->execute([$verso * $q, !empty($r['variante_id']) ? (int)$r['variante_id'] : (int)$r['prodotto_id'], $verso * $q]);
            if ($verso < 0 && $st->rowCount() !== 1) { $pdo->rollBack(); return '«' . $r['nome'] . '» non ha più abbastanza pezzi: l\'ordine resta annullato.'; }
        }
        $storia = $o['storia'];
        $storia[] = ['quando' => date('Y-m-d H:i:s'), 'stato' => $stato] + ($da !== '' ? ['da' => vt_testo($da, 40)] : []);
        // 3.6.0: aggiornamento condizionato allo stato di prima: due cambi nello stesso istante (il pannello e Stripe, o Stripe
        // che rimanda lo stesso evento) non lo fanno due volte; il secondo trova lo stato già cambiato e non fa niente.
        $st = $pdo->prepare('UPDATE ' . tbl('vetrina_ordini') . ' SET stato = ?, storia = ?, aggiornato = NOW() WHERE id = ? AND stato = ?');
        $st->execute([$stato, json_encode(array_slice($storia, -50)), $id, $o['stato']]);
        if ($st->rowCount() !== 1) { $pdo->rollBack(); return ''; }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    $o = vt_ordine($id);
    // 3.6.0: webhook dello stato nuovo e, al primo Pagato, l'innesco delle automazioni. Un errore qui non ferma il cambio.
    try { vt_ordine_eventi($o, $stato); } catch (Throwable $e) { error_log('vetrina eventi: ' . $e->getMessage()); }
    if ($avvisa) vt_email_stato($o, vt_testo($messaggio, 1000, true));
    return '';
}

/** La pulizia del cron: gli indirizzi IP degli ordini servono solo per il limite di un'ora, si tolgono dopo 7 giorni. */
function vt_pulizia(): string {
    vt_schema();
    $st = db()->prepare('UPDATE ' . tbl('vetrina_ordini') . " SET ip = '' WHERE ip <> '' AND creato < DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $st->execute();
    return $st->rowCount() ? $st->rowCount() . ' indirizzi IP vecchi tolti dagli ordini' : '';
}

// ------------------------------------------------------------
// Email
// ------------------------------------------------------------

/** La tabella delle righe dell'ordine per le email (HTML con gli stili in linea). */
function vt_email_riepilogo(array $o, bool $conCodice = false): string {
    $t = '<table role="presentation" width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-size:15px;margin:12px 0">';
    foreach ($o['righe'] as $r) {
        // 3.6.0: nell'avviso al negozio anche il codice prodotto (le righe degli ordini di prima non l'hanno)
        $cod = $conCodice && (string)($r['codice'] ?? '') !== '' ? '<br><small style="color:#666">Codice: ' . h((string)$r['codice']) . '</small>' : '';
        $t .= '<tr style="border-bottom:1px solid #e5e5ea"><td>' . h((string)$r['nome']) . ($r['variante'] !== '' ? '<br><small style="color:#666">' . h((string)$r['variante']) . '</small>' : '') . $cod
            . '</td><td style="text-align:center;white-space:nowrap">' . (int)$r['qta'] . ' &times; ' . h(vt_euro((int)$r['prezzo_cent'])) . '</td><td style="text-align:right;white-space:nowrap">' . h(vt_euro((int)$r['totale_cent'])) . '</td></tr>';
    }
    $t .= '<tr><td colspan="2">Prodotti</td><td style="text-align:right">' . h(vt_euro($o['subtotale_cent'])) . '</td></tr>';
    if ($o['consegna'] !== 'nessuna') $t .= '<tr><td colspan="2">' . ($o['consegna'] === 'ritiro' ? 'Ritiro in negozio' : 'Spedizione') . '</td><td style="text-align:right">' . ($o['spedizione_cent'] ? h(vt_euro($o['spedizione_cent'])) : 'gratis') . '</td></tr>';
    $t .= '<tr><td colspan="2"><b>Totale</b> <small style="color:#666">(IVA inclusa, ' . h(vt_euro($o['iva_cent'])) . ')</small></td><td style="text-align:right"><b>' . h(vt_euro($o['totale_cent'])) . '</b></td></tr></table>';
    return $t;
}

/** Come si paga questo ordine: il testo per la pagina di conferma e per l'email (HTML). */
function vt_istruzioni_pagamento(array $o): string {
    $s = vt_impostazioni();
    switch ($o['metodo']) {
        case 'bonifico':
            return '<p><b>Paga con un bonifico</b> di <b>' . h(vt_euro($o['totale_cent'])) . '</b>:</p><p>IBAN: <b>' . h((string)$s['iban']) . '</b>'
                . ($s['intestatario'] !== '' ? '<br>Intestato a: ' . h((string)$s['intestatario']) : '') . ($s['banca'] !== '' ? '<br>Banca: ' . h((string)$s['banca']) : '')
                . '<br>Causale: <b>Ordine ' . h((string)$o['numero']) . '</b></p><p>Prepariamo l\'ordine quando il bonifico arriva: ti scriviamo noi.</p>';
        case 'link':
            $l = vt_link_pagamento($o);
            return '<p><b>Paga online</b> ' . h(vt_euro($o['totale_cent'])) . ' con il link qui sotto. Nella causale o nel messaggio scrivi <b>Ordine ' . h((string)$o['numero']) . '</b>.</p>'
                . ($l !== '' ? '<p><a href="' . h($l) . '" style="display:inline-block;background:#1f6f43;color:#fff;padding:12px 22px;border-radius:10px;text-decoration:none;font-weight:700" rel="noopener">Paga ' . h(vt_euro($o['totale_cent'])) . '</a></p>' : '');
        case 'carta':
            // 3.6.0: Stripe Checkout. Il pulsante per pagare sta nella pagina dell'ordine (vt_pagina_fatto), non nelle email.
            return $o['stato'] === 'nuovo' ? '<p><b>Pagamento con carta</b> di <b>' . h(vt_euro($o['totale_cent'])) . '</b>. Se il pagamento non è finito, apri il tuo ordine e premi «Paga con la carta»: l\'ordine resta in attesa finché il pagamento non arriva.</p>'
                : '<p><b>Pagato con carta:</b> ' . h(vt_euro($o['totale_cent'])) . '.</p>';
        default:
            return '<p><b>Paghi ' . ($o['consegna'] === 'ritiro' ? 'al ritiro' : 'alla consegna') . ':</b> ' . h(vt_euro($o['totale_cent'])) . '.</p>';
    }
}

function vt_email_dati_attivita(): string {
    $s = vt_impostazioni();
    $r = array_filter([(string)$s['attivita_nome'], (string)$s['attivita_indirizzo'], $s['attivita_piva'] !== '' ? 'P. IVA ' . $s['attivita_piva'] : '', (string)$s['attivita_telefono'], (string)$s['attivita_email']], fn($x) => trim($x) !== '');
    return $r ? '<p style="font-size:13px;color:#666;margin-top:24px">' . implode('<br>', array_map('h', $r)) . '</p>' : '';
}

/** L'indirizzo a cui arrivano gli avvisi degli ordini: quello del negozio, se no quello degli avvisi del sito. */
function vt_email_negozio(): string {
    $s = vt_impostazioni();
    foreach ([(string)$s['email_avvisi'], (string)$s['attivita_email']] as $e) if (filter_var(trim($e), FILTER_VALIDATE_EMAIL)) return trim($e);
    require_once dirname(__DIR__, 3) . '/includes/posta.php';
    return posta_notifica_email();
}

/** Un'intestazione sicura: niente a capo (header injection), solo un indirizzo valido. */
function vt_rispondi_a(string $email): string {
    $email = trim($email);
    return filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/[\r\n]/', $email) ? $email : '';
}

/** Le due email dell'ordine nuovo: al cliente (riepilogo e come pagare) e al negozio (avviso con i dati). */
function vt_email_ordine(array $o): array {
    require_once dirname(__DIR__, 3) . '/includes/moduli.php';
    $esito = ['cliente' => false, 'negozio' => false];
    $nomeSito = (string)cms_impostazione('sito_nome', CMS_NOME);
    $dove = $o['consegna'] === 'nessuna' ? '<p><b>Senza consegna:</b> prodotti digitali o servizi, niente da spedire.</p>'
        : ($o['consegna'] === 'ritiro' ? '<p><b>Ritiro in negozio.</b> ' . h((string)vt_impostazioni()['ritiro_testo']) . '</p>'
        : '<p><b>Spedizione a:</b><br>' . h($o['nome']) . '<br>' . h($o['indirizzo']) . '<br>' . h($o['cap'] . ' ' . $o['citta']) . '</p>');
    $link = vt_url_assoluto(vt_ordine_url($o));
    $corpo = '<p>Ciao ' . h($o['nome']) . ', abbiamo ricevuto la tua richiesta d\'ordine <b>' . h($o['numero']) . '</b>. Ecco il riepilogo.</p>'
        . vt_email_riepilogo($o) . vt_istruzioni_pagamento($o) . $dove
        . ($o['note'] !== '' ? '<p><b>Le tue note:</b><br>' . nl2br(h((string)$o['note'])) . '</p>' : '')
        . '<p>Ti scriviamo a ogni passo: pagamento ricevuto, spedizione, consegna.</p>' . vt_email_dati_attivita();
    $negozio = vt_email_negozio();
    $esito['cliente'] = posta_invia($o['email'], 'Ordine ' . $o['numero'] . ' ricevuto - ' . $nomeSito,
        moduli_email_html('Ordine ' . $o['numero'] . ' ricevuto', $corpo, 'Vedi il tuo ordine', $link), moduli_intestazioni(vt_rispondi_a($negozio)), 'vetrina');
    if ($negozio !== '') {
        $pannello = cms_url_pannello() . 'addon-pagina.php?a=vetrina&p=ordini&id=' . $o['id'];
        $c2 = '<p>Nuova richiesta d\'ordine <b>' . h($o['numero']) . '</b> da <b>' . h($o['nome']) . '</b>.</p>'
            . '<p>Email: ' . h($o['email']) . '<br>Telefono: ' . h($o['telefono']) . '<br>Pagamento: ' . h(VT_METODI[$o['metodo']] ?? $o['metodo']) . '</p>'
            . vt_email_riepilogo($o, true) . $dove . vt_fatturazione_html($o) . ($o['note'] !== '' ? '<p><b>Note:</b><br>' . nl2br(h((string)$o['note'])) . '</p>' : '');
        // 2.31.0: il Reply-To è il cliente: il pulsante del pannello solo se acceso in Configurazione email (moduli_email_avviso()).
        $esito['negozio'] = posta_invia($negozio, 'Nuovo ordine ' . $o['numero'] . ' (' . vt_euro($o['totale_cent']) . ')',
            (function_exists('moduli_email_avviso') ? moduli_email_avviso('Nuovo ordine ' . $o['numero'], $c2, 'Apri l\'ordine nel pannello', $pannello) : moduli_email_html('Nuovo ordine ' . $o['numero'], $c2)), moduli_intestazioni(vt_rispondi_a($o['email']), (string)$o['nome']), 'vetrina');
    }
    return $esito;
}

/** 3.6.0: le righe dei dati di fatturazione, nell'ordine in cui le chiede un programma di fatturazione. [etichetta => valore] */
function vt_fatturazione_righe(?array $f): array {
    if (!$f) return [];
    $sede = trim((string)$f['indirizzo'] . ', ' . trim((string)$f['cap'] . ' ' . (string)$f['citta']) . ((string)($f['provincia'] ?? '') !== '' ? ' (' . $f['provincia'] . ')' : ''), ', ');
    return array_filter(['Ragione sociale' => (string)$f['ragione_sociale'], 'Partita IVA' => ((string)($f['nazione'] ?? 'IT') === 'IT' ? 'IT' : '') . (string)$f['piva'],
        'Codice fiscale' => (string)$f['codice_fiscale'], 'Codice destinatario SDI' => (string)$f['sdi'], 'PEC' => (string)$f['pec'], 'Sede' => $sede], fn($v) => $v !== '');
}

/** 3.6.0: i dati di fatturazione per le email (HTML), '' per un privato. */
function vt_fatturazione_html(array $o): string {
    $r = vt_fatturazione_righe($o['fatturazione'] ?? null);
    if (!$r) return '';
    $t = '<p><b>Dati per la fattura (azienda):</b><br>';
    foreach ($r as $k => $v) $t .= h($k) . ': ' . h($v) . '<br>';
    return $t . '</p>';
}

/** L'email al cliente quando cambia lo stato dell'ordine. */
function vt_email_stato(array $o, string $messaggio = ''): bool {
    require_once dirname(__DIR__, 3) . '/includes/moduli.php';
    $frasi = [
        'nuovo' => 'Il tuo ordine è di nuovo in lavorazione.',
        'pagato' => 'Abbiamo ricevuto il pagamento. Grazie! Ora prepariamo il tuo ordine.',
        'spedito' => $o['consegna'] === 'ritiro' ? 'Il tuo ordine è pronto: puoi venire a ritirarlo.' : ($o['consegna'] === 'nessuna' ? 'Il tuo ordine è pronto.' : 'Il tuo ordine è partito: arriva nei prossimi giorni.'),
        'consegnato' => 'Il tuo ordine risulta consegnato. Speriamo che ti piaccia!',
        'annullato' => 'Il tuo ordine è stato annullato. Se non te lo aspettavi, rispondi a questa email.',
    ];
    $corpo = '<p>Ciao ' . h($o['nome']) . ', ' . h(lcfirst($frasi[$o['stato']] ?? '')) . '</p>'
        . ($messaggio !== '' ? '<p>' . nl2br(h($messaggio)) . '</p>' : '')
        . vt_email_riepilogo($o) . ($o['stato'] === 'nuovo' ? vt_istruzioni_pagamento($o) : '') . vt_email_dati_attivita();
    return posta_invia($o['email'], 'Ordine ' . $o['numero'] . ': ' . mb_strtolower(VT_STATI[$o['stato']]) . ' - ' . (string)cms_impostazione('sito_nome', CMS_NOME),
        moduli_email_html('Ordine ' . $o['numero'] . ': ' . mb_strtolower(VT_STATI[$o['stato']]), $corpo, 'Vedi il tuo ordine', vt_url_assoluto(vt_ordine_url($o))),
        moduli_intestazioni(vt_rispondi_a(vt_email_negozio())), 'vetrina');
}

// ------------------------------------------------------------
// 3.6.0: eventi degli ordini (webhook verso altri programmi, innesco delle automazioni)
// ------------------------------------------------------------

/**
 * Dopo la nascita di un ordine o un cambio di stato. Manda i webhook che ascoltano quello stato e, al primo Pagato (colonna
 * pagato_at, segnata con un aggiornamento condizionato), fa partire l'innesco "Paga un ordine del negozio". Un ordine segnato
 * Pagato due volte (dal pannello, da Stripe che rimanda l'evento, avanti e indietro) fa partire l'innesco una volta sola.
 */
function vt_ordine_eventi(?array $o, string $stato): void {
    if (!$o) return;
    vt_webhook_manda($o, $stato);
    if ($stato !== 'pagato') return;
    $st = db()->prepare('UPDATE ' . tbl('vetrina_ordini') . ' SET pagato_at = NOW() WHERE id = ? AND pagato_at IS NULL');
    $st->execute([(int)$o['id']]);
    if ($st->rowCount() === 1) vt_innesco_pagato($o);
}

/** I webhook salvati: [['id', 'url', 'segreto' (cifrato), 'eventi' => [stati], 'creato']]. */
function vt_webhook_tutti(): array {
    $w = json_decode((string)get_setting('vetrina_webhook', ''), true);
    $out = [];
    foreach (is_array($w) ? $w : [] as $x) {
        if (!is_array($x) || !is_string($x['id'] ?? null) || !preg_match('/^[a-f0-9]{8,16}$/', $x['id']) || !is_string($x['url'] ?? null)) continue;
        $out[] = ['id' => $x['id'], 'url' => $x['url'], 'segreto' => (string)($x['segreto'] ?? ''), 'eventi' => array_values(array_intersect(array_keys(VT_STATI), (array)($x['eventi'] ?? []))), 'creato' => (string)($x['creato'] ?? '')];
    }
    return array_slice($out, 0, VT_WEBHOOK_MAX);
}

function vt_webhook_salva_tutti(array $w): void {
    save_setting('vetrina_webhook', json_encode(array_values(array_slice($w, 0, VT_WEBHOOK_MAX)), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}

/** Un segreto nuovo per un webhook (da mostrare una volta sola): "plume_" e 48 caratteri esadecimali. */
function vt_webhook_segreto_nuovo(): string {
    return 'plume_' . bin2hex(random_bytes(24));
}

/** Il corpo JSON di un webhook dell'ordine: numero, stato, data, cliente, fatturazione, righe con il codice prodotto, totali (centesimi). */
function vt_webhook_corpo(array $o, string $evento): array {
    return [
        'evento' => 'ordine.' . $evento,
        'ordine' => [
            'numero' => (string)$o['numero'], 'stato' => (string)$o['stato'], 'data' => date('c', strtotime((string)$o['creato'])),
            'pagato_il' => !empty($o['pagato_at']) ? date('c', strtotime((string)$o['pagato_at'])) : null,
            'email' => (string)$o['email'], 'nome' => (string)$o['nome'], 'telefono' => (string)$o['telefono'],
            'cliente' => $o['fatturazione'] ? 'azienda' : 'privato', 'fatturazione' => $o['fatturazione'],
            'consegna' => (string)$o['consegna'], 'pagamento' => (string)$o['metodo'],
            'righe' => array_map(fn($r) => ['codice' => (string)($r['codice'] ?? ''), 'nome' => (string)$r['nome'], 'variante' => (string)($r['variante'] ?? ''),
                'quantita' => (int)$r['qta'], 'prezzo_cent' => (int)$r['prezzo_cent'], 'totale_cent' => (int)$r['totale_cent']], $o['righe']),
            'subtotale_cent' => (int)$o['subtotale_cent'], 'spedizione_cent' => (int)$o['spedizione_cent'], 'iva_cent' => (int)$o['iva_cent'], 'totale_cent' => (int)$o['totale_cent'], 'valuta' => 'EUR',
        ],
    ];
}

/**
 * Mette in coda i webhook che ascoltano questo stato (integrazioni_webhook_accoda del nucleo: firma, tentativi, registro).
 * L'id del messaggio è numero d'ordine ed evento: lo stesso evento rimandato ha lo stesso X-Plume-Id e chi riceve lo scarta.
 * Ritorna quanti ne ha messi in coda.
 */
function vt_webhook_manda(array $o, string $stato): int {
    $tutti = vt_webhook_tutti();
    if (!$tutti) return 0;
    if (!function_exists('integrazioni_webhook_accoda')) @include_once dirname(__DIR__, 3) . '/includes/integrazioni.php';
    if (!function_exists('integrazioni_webhook_accoda')) { error_log('vetrina webhook: manca integrazioni_webhook_accoda()'); return 0; }
    $n = 0;
    foreach ($tutti as $w) {
        if (!in_array($stato, $w['eventi'], true)) continue;
        $segreto = vt_decifra($w['segreto']);
        if ($segreto === '') { error_log('vetrina webhook ' . $w['id'] . ': segreto che non si decifra, rigeneralo'); continue; }
        integrazioni_webhook_accoda('webhook:ordini', $w['url'], $segreto, 'ordine.' . $stato, vt_webhook_corpo($o, $stato), $o['numero'] . '.' . $stato);
        $n++;
    }
    return $n;
}

/** Una prova verso un webhook: un ordine d'esempio (numero PROVA-...), evento ordine.prova. */
function vt_webhook_prova(string $wid): string {
    foreach (vt_webhook_tutti() as $w) {
        if ($w['id'] !== $wid) continue;
        if (!function_exists('integrazioni_webhook_accoda')) @include_once dirname(__DIR__, 3) . '/includes/integrazioni.php';
        if (!function_exists('integrazioni_webhook_accoda')) return 'Il sito non ha ancora il registro delle integrazioni: aggiorna plumeCMS.';
        $segreto = vt_decifra($w['segreto']);
        if ($segreto === '') return 'Il segreto di questo indirizzo non si legge più (il sito è stato copiato altrove?): premi «Rigenera il segreto».';
        $numero = 'PROVA-' . strtoupper(bin2hex(random_bytes(3)));
        $finto = ['numero' => $numero, 'stato' => 'pagato', 'creato' => date('Y-m-d H:i:s'), 'pagato_at' => date('Y-m-d H:i:s'), 'email' => 'cliente@esempio.it', 'nome' => 'Cliente di prova', 'telefono' => '',
            'fatturazione' => ['ragione_sociale' => 'Studio Faro Srl', 'piva' => '01234567897', 'codice_fiscale' => '', 'sdi' => 'M5UXCR1', 'pec' => '', 'indirizzo' => 'Via Roma 1', 'cap' => '40100', 'citta' => 'Bologna', 'provincia' => 'BO', 'nazione' => 'IT'],
            'consegna' => 'nessuna', 'metodo' => 'carta', 'righe' => [['codice' => 'PROVA-1', 'nome' => 'Prodotto di prova', 'variante' => '', 'qta' => 1, 'prezzo_cent' => 1000, 'totale_cent' => 1000]],
            'subtotale_cent' => 1000, 'spedizione_cent' => 0, 'iva_cent' => 180, 'totale_cent' => 1000];
        integrazioni_webhook_accoda('webhook:ordini', $w['url'], $segreto, 'ordine.prova', vt_webhook_corpo($finto, 'prova'), $numero . '.prova');
        return '';
    }
    return 'Indirizzo non trovato.';
}

/**
 * L'innesco "Paga un ordine del negozio" delle automazioni. Il contatto è l'email dell'ordine: se non c'è fra i contatti, o
 * non è iscritto (in attesa, solo nel CRM, in lista nera), non parte niente, come per ogni innesco (newsletter_flussi_innesco
 * guarda il consenso). Un acquisto non iscrive nessuno alla newsletter. L'id dell'innesco: il prodotto (positivo) e, per le
 * varianti, la variante col segno meno: così un'automazione filtra su un prodotto o sul codice di una variante.
 */
function vt_innesco_pagato(array $o): void {
    try {
        require_once dirname(__DIR__, 3) . '/includes/newsletter.php';
        if (!function_exists('newsletter_flussi_innesco')) require_once dirname(__DIR__, 3) . '/includes/newsletter-flussi.php';
        if (!function_exists('newsletter_id_da_email') || !function_exists('newsletter_flussi_innesco')) return;
        $iscritto = (int)newsletter_id_da_email((string)$o['email']);
        if (!$iscritto) return;
        $ids = [];
        foreach ($o['righe'] as $r) {
            if (!empty($r['prodotto_id'])) $ids[(int)$r['prodotto_id']] = true;
            if (!empty($r['variante_id'])) $ids[-(int)$r['variante_id']] = true;
        }
        foreach (array_keys($ids) as $id) newsletter_flussi_innesco('vetrina_pagato', (int)$id, $iscritto);
    } catch (Throwable $e) { error_log('vetrina innesco: ' . $e->getMessage()); }
}

/** Le scelte del filtro dell'innesco: i prodotti (con il codice, se c'è) e le varianti che hanno un codice. */
function vt_innesco_scelte(): array {
    $out = [];
    foreach (vt_prodotti(['tutti' => true, 'limite' => 500]) as $p) {
        $out[(string)$p['id']] = 'Prodotto: ' . $p['nome'] . ($p['codice'] !== '' ? ' (codice ' . $p['codice'] . ')' : '');
        foreach ($p['varianti'] as $v) if ((string)($v['codice'] ?? '') !== '') $out[(string)(-$v['id'])] = 'Codice ' . $v['codice'] . ': ' . $p['nome'] . ', ' . vt_variante_nome($v);
    }
    return $out;
}

// ------------------------------------------------------------
// 3.6.0: pagamento con carta (Stripe Checkout)
// ------------------------------------------------------------

/** La carta è accesa e le due chiavi ci sono. */
function vt_stripe_pronto(): bool {
    $s = vt_impostazioni();
    return !empty($s['carta']) && (string)$s['stripe_chiave'] !== '' && (string)$s['stripe_firma'] !== '';
}

/**
 * L'indirizzo dell'API di Stripe. Solo per le prove (rete chiusa): CMS_STRIPE_API_PROVA nel config, solo http://127.0.0.1:porta,
 * porta tutte le chiamate al finto Stripe (prove/stripe-finto.php). Senza la costante, sempre https://api.stripe.com.
 */
function vt_stripe_api_base(): string {
    if (defined('CMS_STRIPE_API_PROVA') && is_string(CMS_STRIPE_API_PROVA) && preg_match('~^http://127\.0\.0\.1:\d{2,5}$~', CMS_STRIPE_API_PROVA)) return CMS_STRIPE_API_PROVA;
    return 'https://api.stripe.com';
}

/**
 * 3.6.0: la pagina con un modulo che porta a Stripe (checkout con la carta, "Paga con la carta") ammette nella CSP form-action
 * l'origine della pagina di pagamento: il browser applica form-action anche al rimando 303 dopo l'invio, e senza questa riga
 * fermerebbe il cliente sul sito. Solo checkout.stripe.com (o il finto Stripe delle prove), mai un dato scritto da qualcuno.
 */
function vt_stripe_csp(): void {
    if (!function_exists('sicurezza_csp_pagina')) return;
    $base = vt_stripe_api_base();
    sicurezza_csp_pagina('form-action', $base === 'https://api.stripe.com' ? 'https://checkout.stripe.com' : $base);
}

/** Una chiamata all'API di Stripe (POST con i campi in forma di modulo). Ritorna ['codice', 'dati' (JSON letto), 'errore']. */
function vt_stripe_chiama(string $percorso, array $campi): array {
    if (function_exists('cms_demo') && cms_demo()) return ['codice' => 0, 'dati' => null, 'errore' => 'Nella demo il pagamento con carta è spento: nel tuo sito funziona.']; // 3.16.0
    $chiave = vt_decifra((string)vt_impostazioni()['stripe_chiave']);
    if ($chiave === '') return ['codice' => 0, 'dati' => null, 'errore' => 'La chiave segreta di Stripe non si legge: scrivila di nuovo in Impostazioni del negozio.'];
    if (!function_exists('curl_init')) return ['codice' => 0, 'dati' => null, 'errore' => 'Sul server manca l\'estensione curl di PHP.'];
    $base = vt_stripe_api_base();
    $h = curl_init($base . $percorso);
    curl_setopt_array($h, [
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($campi), CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $chiave, 'Content-Type: application/x-www-form-urlencoded', 'Stripe-Version: 2024-06-20'],
        CURLOPT_USERAGENT => CMS_NOME . ' (negozio)', CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 20, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_MAXFILESIZE => 1000000,
    ] + ($base === 'https://api.stripe.com' ? [CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2] : [CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*']));
    $r = curl_exec($h);
    $codice = (int)curl_getinfo($h, CURLINFO_RESPONSE_CODE);
    $err = $r === false ? curl_error($h) : '';
    curl_close($h);
    if ($r === false) return ['codice' => 0, 'dati' => null, 'errore' => 'Stripe non risponde: ' . $err];
    $j = json_decode((string)$r, true);
    if ($codice >= 300) return ['codice' => $codice, 'dati' => $j, 'errore' => 'Stripe ha risposto ' . $codice . (is_array($j) && isset($j['error']['message']) ? ': ' . vt_testo($j['error']['message'], 200) : '')];
    return ['codice' => $codice, 'dati' => is_array($j) ? $j : null, 'errore' => is_array($j) ? '' : 'Risposta di Stripe che non si legge.'];
}

/**
 * Crea una Checkout Session per un ordine nuovo con la carta e ne salva l'id. Le righe e i prezzi vengono dall'ordine (cioè dal
 * database), mai dal browser. Ritorna ['url' => indirizzo di Stripe] oppure ['errore' => testo].
 */
function vt_stripe_sessione(array $o): array {
    if ($o['stato'] !== 'nuovo' || $o['metodo'] !== 'carta') return ['errore' => 'Questo ordine non si paga con la carta.'];
    if (!vt_stripe_pronto()) return ['errore' => 'Il pagamento con carta adesso non è disponibile.'];
    $ritorno = vt_url_assoluto(vt_ordine_url($o));
    $campi = ['mode' => 'payment', 'client_reference_id' => (string)$o['numero'], 'customer_email' => (string)$o['email'],
        'success_url' => $ritorno . '&pagamento=fatto', 'cancel_url' => $ritorno . '&pagamento=annullato',
        'metadata[ordine]' => (string)$o['numero'], 'payment_intent_data[metadata][ordine]' => (string)$o['numero'], 'locale' => 'it'];
    $i = 0;
    foreach ($o['righe'] as $r) {
        $campi["line_items[$i][quantity]"] = (int)$r['qta'];
        $campi["line_items[$i][price_data][currency]"] = 'eur';
        $campi["line_items[$i][price_data][unit_amount]"] = (int)$r['prezzo_cent'];
        $campi["line_items[$i][price_data][product_data][name]"] = mb_substr((string)$r['nome'] . ((string)($r['variante'] ?? '') !== '' ? ' (' . $r['variante'] . ')' : ''), 0, 250);
        $i++;
    }
    if ((int)$o['spedizione_cent'] > 0) {
        $campi["line_items[$i][quantity]"] = 1;
        $campi["line_items[$i][price_data][currency]"] = 'eur';
        $campi["line_items[$i][price_data][unit_amount]"] = (int)$o['spedizione_cent'];
        $campi["line_items[$i][price_data][product_data][name]"] = 'Spedizione';
    }
    $r = vt_stripe_chiama('/v1/checkout/sessions', $campi);
    if ($r['errore'] !== '') { vt_integrazione_registra('uscita', 'stripe:checkout', 'errore', $r['errore'], ['ordine' => $o['numero']]); return ['errore' => 'Il pagamento con carta adesso non parte. Riprova tra poco, oppure scrivici.']; }
    $sid = (string)($r['dati']['id'] ?? ''); $url = (string)($r['dati']['url'] ?? '');
    $buono = preg_match('~^https://checkout\.stripe\.com/~', $url) || (vt_stripe_api_base() !== 'https://api.stripe.com' && str_starts_with($url, vt_stripe_api_base() . '/'));
    if (!preg_match('/^cs_[A-Za-z0-9_]{4,240}$/', $sid) || !$buono) { vt_integrazione_registra('uscita', 'stripe:checkout', 'errore', 'risposta senza sessione valida', ['ordine' => $o['numero']]); return ['errore' => 'Il pagamento con carta adesso non parte. Riprova tra poco, oppure scrivici.']; }
    db()->prepare('UPDATE ' . tbl('vetrina_ordini') . ' SET stripe_sessione = ? WHERE id = ?')->execute([$sid, (int)$o['id']]);
    vt_integrazione_registra('uscita', 'stripe:checkout', 'ok', '', ['ordine' => $o['numero'], 'sessione' => $sid]);
    return ['url' => $url];
}

/** Una riga del registro delle integrazioni (se il nucleo ce l'ha). */
function vt_integrazione_registra(string $verso, string $canale, string $esito, string $motivo = '', array $dati = []): void {
    if (!function_exists('integrazioni_registra')) @include_once dirname(__DIR__, 3) . '/includes/integrazioni.php';
    if (function_exists('integrazioni_registra')) { try { integrazioni_registra($verso, $canale, $esito, $motivo, $dati); } catch (Throwable $e) { error_log('vetrina registro: ' . $e->getMessage()); } }
}

/**
 * L'intestazione Stripe-Signature ("t=<tempo>,v1=<firma>[,v1=...]") è giusta: HMAC sha256 di "<tempo>.<corpo>" con il segreto
 * del webhook, confronto con hash_equals, al massimo 5 minuti di differenza dall'ora del server (una firma vecchia si rifiuta).
 */
function vt_stripe_firma_valida(string $corpo, string $intestazione, string $segreto, ?int $ora = null): bool {
    if ($segreto === '' || $intestazione === '' || strlen($intestazione) > 2000) return false;
    $t = null; $firme = [];
    foreach (explode(',', $intestazione) as $pezzo) {
        [$k, $v] = array_pad(explode('=', trim($pezzo), 2), 2, '');
        if ($k === 't' && ctype_digit($v)) $t = (int)$v;
        elseif ($k === 'v1' && preg_match('/^[a-f0-9]{64}$/', $v)) $firme[] = $v;
    }
    if ($t === null || !$firme || abs(($ora ?? time()) - $t) > 300) return false;
    $giusta = hash_hmac('sha256', $t . '.' . $corpo, $segreto);
    foreach ($firme as $f) if (hash_equals($giusta, $f)) return true;
    return false;
}

/**
 * L'indirizzo che Stripe chiama (/<negozio>/stripe/). Verifica la firma e poi: checkout.session.completed (e
 * async_payment_succeeded) con il pagamento fatto segna l'ordine Pagato, una volta sola; charge.refunded (rimborso intero)
 * lo porta ad Annullato. Gli altri eventi (pagamento fallito, sessione scaduta) lasciano l'ordine com'è.
 * Ritorna [codice HTTP, risposta].
 */
function vt_stripe_ricevi(string $corpo, string $firma): array {
    if (!vt_stripe_pronto()) { vt_integrazione_registra('entrata', 'stripe:webhook', 'rifiutato', 'carta spenta'); return [404, ['errore' => 'non attivo']]; }
    if (strlen($corpo) > 262144) { vt_integrazione_registra('entrata', 'stripe:webhook', 'rifiutato', 'corpo troppo grande'); return [413, ['errore' => 'troppo grande']]; }
    if (!vt_stripe_firma_valida($corpo, $firma, vt_decifra((string)vt_impostazioni()['stripe_firma']))) {
        // Le chiamate con la firma sbagliata dallo stesso indirizzo: oltre 30 in 10 minuti si rifiutano senza scriverle nel registro.
        if (function_exists('sicurezza_limite') && !sicurezza_limite('vetrina-stripe:' . substr(hash_hmac('sha256', 'stripe|ip|' . vt_ip(), vt_segreto()), 0, 32), 30, 600)) return [429, ['errore' => 'troppe richieste']];
        vt_integrazione_registra('entrata', 'stripe:webhook', 'rifiutato', 'firma non valida o vecchia');
        return [400, ['errore' => 'firma non valida']];
    }
    $e = json_decode($corpo, true);
    if (!is_array($e) || !is_string($e['type'] ?? null) || !is_array($e['data']['object'] ?? null)) { vt_integrazione_registra('entrata', 'stripe:webhook', 'rifiutato', 'evento che non si legge'); return [400, ['errore' => 'evento non valido']]; }
    $tipo = $e['type']; $x = $e['data']['object'];
    $dati = ['evento' => vt_testo($tipo, 60), 'id' => vt_testo($e['id'] ?? '', 80)];
    if ($tipo === 'checkout.session.completed' || $tipo === 'checkout.session.async_payment_succeeded') {
        $numero = (string)($x['client_reference_id'] ?? ($x['metadata']['ordine'] ?? ''));
        $o = preg_match('/^\d{4}-\d{4,6}$/', $numero) ? vt_ordine_per_numero($numero) : null;
        $dati['ordine'] = vt_testo($numero, 20);
        if (!$o || $o['metodo'] !== 'carta' || !hash_equals((string)$o['stripe_sessione'], (string)($x['id'] ?? ''))) { vt_integrazione_registra('entrata', 'stripe:webhook', 'rifiutato', 'ordine o sessione che non corrispondono', $dati); return [200, ['ricevuto' => true, 'nota' => 'ordine non trovato']]; }
        if (($x['payment_status'] ?? '') !== 'paid') { vt_integrazione_registra('entrata', 'stripe:webhook', 'ok', 'pagamento non ancora arrivato', $dati); return [200, ['ricevuto' => true]]; }
        if ((int)($x['amount_total'] ?? -1) !== (int)$o['totale_cent'] || strtolower((string)($x['currency'] ?? '')) !== 'eur') { vt_integrazione_registra('entrata', 'stripe:webhook', 'errore', 'importo diverso dal totale dell\'ordine', $dati); return [200, ['ricevuto' => true, 'nota' => 'importo diverso']]; }
        $pi = (string)($x['payment_intent'] ?? '');
        if (preg_match('/^pi_[A-Za-z0-9_]{4,240}$/', $pi)) db()->prepare('UPDATE ' . tbl('vetrina_ordini') . " SET stripe_pi = ? WHERE id = ? AND stripe_pi = ''")->execute([$pi, (int)$o['id']]);
        $err = vt_ordine_stato((int)$o['id'], 'pagato', true, '', 'Stripe', 'nuovo');
        vt_integrazione_registra('entrata', 'stripe:webhook', $err === '' ? 'ok' : 'errore', $err, $dati);
        return [200, ['ricevuto' => true]];
    }
    if ($tipo === 'charge.refunded') {
        $pi = (string)($x['payment_intent'] ?? '');
        $o = null;
        if (preg_match('/^pi_[A-Za-z0-9_]{4,240}$/', $pi)) {
            $st = db()->prepare('SELECT id FROM ' . tbl('vetrina_ordini') . ' WHERE stripe_pi = ? LIMIT 1');
            $st->execute([$pi]);
            $o = ($oid = (int)$st->fetchColumn()) ? vt_ordine($oid) : null;
        }
        if (!$o) { vt_integrazione_registra('entrata', 'stripe:webhook', 'rifiutato', 'rimborso di un pagamento che non è di un ordine', $dati); return [200, ['ricevuto' => true, 'nota' => 'ordine non trovato']]; }
        $dati['ordine'] = $o['numero'];
        if (empty($x['refunded'])) { vt_integrazione_registra('entrata', 'stripe:webhook', 'ok', 'rimborso parziale: l\'ordine resta com\'è', $dati); return [200, ['ricevuto' => true]]; }
        $err = $o['stato'] === 'annullato' ? '' : vt_ordine_stato((int)$o['id'], 'annullato', true, 'Il pagamento è stato rimborsato.', 'Stripe', $o['stato']);
        vt_integrazione_registra('entrata', 'stripe:webhook', $err === '' ? 'ok' : 'errore', $err, $dati);
        return [200, ['ricevuto' => true]];
    }
    vt_integrazione_registra('entrata', 'stripe:webhook', 'ok', 'evento ignorato', $dati);
    return [200, ['ricevuto' => true]];
}

/**
 * 3.6.0: gli ordini in CSV per un foglio di calcolo o un programma di fatturazione: una riga per prodotto ordinato, con i dati
 * dell'ordine ripetuti. Punto e virgola, importi con la virgola, celle che cominciano con = + - @ protette da un apostrofo.
 */
function vt_ordini_csv(array $ordini): string {
    $cella = function ($v): string {
        $v = (string)$v;
        if ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) $v = "'" . $v;
        return '"' . str_replace('"', '""', str_replace(["\r\n", "\r", "\n"], ' ', $v)) . '"';
    };
    $euro = fn(int $c) => number_format($c / 100, 2, ',', '');
    $testa = ['Numero', 'Data', 'Stato', 'Nome', 'Email', 'Telefono', 'Cliente', 'Ragione sociale', 'Partita IVA', 'Codice fiscale', 'Codice SDI', 'PEC', 'Sede',
        'Consegna', 'Indirizzo di consegna', 'Pagamento', 'Codice prodotto', 'Prodotto', 'Variante', 'Quantità', 'Prezzo', 'Totale riga', 'Spedizione', 'Totale ordine', 'IVA inclusa'];
    $out = implode(';', array_map($cella, $testa)) . "\r\n";
    foreach ($ordini as $o) {
        $f = vt_fatturazione_righe($o['fatturazione'] ?? null);
        foreach ($o['righe'] ?: [[]] as $r) {
            $out .= implode(';', array_map($cella, [$o['numero'], date('d/m/Y H:i', strtotime((string)$o['creato'])), VT_STATI[$o['stato']] ?? $o['stato'], $o['nome'], $o['email'], $o['telefono'],
                $o['fatturazione'] ? 'Azienda' : 'Privato', $f['Ragione sociale'] ?? '', $f['Partita IVA'] ?? '', $f['Codice fiscale'] ?? '', $f['Codice destinatario SDI'] ?? '', $f['PEC'] ?? '', $f['Sede'] ?? '',
                VT_CONSEGNE[$o['consegna']] ?? $o['consegna'], $o['consegna'] === 'spedizione' ? trim($o['indirizzo'] . ', ' . $o['cap'] . ' ' . $o['citta'], ', ') : '', VT_METODI[$o['metodo']] ?? $o['metodo'],
                $r['codice'] ?? '', $r['nome'] ?? '', $r['variante'] ?? '', (int)($r['qta'] ?? 0), $euro((int)($r['prezzo_cent'] ?? 0)), $euro((int)($r['totale_cent'] ?? 0)),
                $euro((int)$o['spedizione_cent']), $euro((int)$o['totale_cent']), $euro((int)$o['iva_cent'])])) . "\r\n";
        }
    }
    return $out;
}
