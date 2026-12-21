<?php
/**
 * 3.6.0: i collegamenti con altri programmi, nel nucleo (funzionano anche con ogni addon spento). Manuale tecnico, capitolo 91.
 *
 *  - Chiavi API con i permessi (Impostazioni > Collegamenti, admin/integrazioni.php): una chiave si vede una volta sola alla
 *    creazione; nel database c'è solo la sua impronta (HMAC con il segreto del sito, come i token delle AI collegate). Revocata,
 *    smette subito. I permessi sono un elenco che gli addon allargano con il filtro integrazioni_permessi.
 *  - Il registro delle integrazioni (Impostazioni > Registro delle integrazioni): ogni chiamata ricevuta dalle API e ogni
 *    webhook inviato, con data, verso, canale, esito e motivo. Mai chiavi, segreti o password: i dati passano da
 *    integrazioni_dati_puliti(). Si tiene 90 giorni (pulizia nel giro quotidiano).
 *  - La coda dei webhook in uscita: POST JSON firmato (X-Plume-Firma: sha256=<hmac di "tempo.corpo">), il primo tentativo a
 *    fine richiesta, i successivi dopo 1, 5, 15, 60 minuti, 6 e 24 ore dal giro frequente del cron; poi "non riuscito", con
 *    Riprova a mano dal registro. Indirizzi solo https sulla porta 443 e mai verso reti interne (nl_aut_webhook_controlla delle
 *    automazioni, con CMS_WEBHOOK_LOCALE per le prove). Il segreto di ogni invio sta in coda cifrato.
 *
 * Il contratto con gli altri file (A li chiama sempre dietro function_exists):
 *   integrazioni_registra(verso, canale, esito, motivo = '', dati = []): int
 *   integrazioni_webhook_accoda(canale, url, segreto, evento, corpo, id_messaggio): int
 *   integrazioni_chiave_verifica(permesso): ?array   (senza una chiave valida risponde lei 401/403/429 in JSON ed esce)
 * Protocollo per chi riceve: docs-sviluppo/3.6.0/b/protocollo-webhook.md.
 */

if (!function_exists('get_setting')) require_once __DIR__ . '/functions.php';

/** I permessi del nucleo. Il nome è "cosa:azione"; l'etichetta è quella che vede l'amministratore. */
const INTEGRAZIONI_PERMESSI = [
    'contatti:scrivi' => 'Contatti: scrivi (crea e aggiorna contatti, liste, tag e consenso)',
    'contatti:leggi' => 'Contatti: leggi (un contatto cercato per email)',
    'ordini:leggi' => 'Ordini: leggi (gli ordini del negozio, per numero o da una data)',
];
/** Chiamate al minuto per chiave; tentativi con una chiave sbagliata per indirizzo IP in dieci minuti. */
const INTEGRAZIONI_LIMITE_MINUTO = 120;
const INTEGRAZIONI_LIMITE_SBAGLIATE = 30;
/** Quanto si tiene il registro (e le righe finite della coda), in giorni. */
const INTEGRAZIONI_GIORNI = 90;
/** I tentativi dopo il primo, in minuti: 1, 5, 15, 60 minuti, 6 e 24 ore. */
const INTEGRAZIONI_ATTESE = [1, 5, 15, 60, 360, 1440];
/** Tempo massimo di un invio (secondi) e byte massimi del corpo di un webhook. */
const INTEGRAZIONI_TEMPO = 5;
const INTEGRAZIONI_CORPO_MAX = 262144;
/** Byte massimi dei dati di una riga del registro (in JSON). */
const INTEGRAZIONI_DATI_MAX = 2048;

// ------------------------------------------------------------
// Tabelle (nate al primo uso, provate in modalità SQL stretta)
// ------------------------------------------------------------

function integrazioni_tabelle(): array {
    $e = 'ENGINE=InnoDB DEFAULT CHARSET=utf8';
    return [
        'integrazioni_chiavi' => 'CREATE TABLE IF NOT EXISTS ' . tbl('integrazioni_chiavi') . " (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `nome` VARCHAR(100) NOT NULL DEFAULT '',
            `inizio` VARCHAR(16) NOT NULL DEFAULT '',
            `hash` CHAR(64) NOT NULL,
            `permessi` VARCHAR(500) NOT NULL DEFAULT '',
            `creato` DATETIME NOT NULL,
            `creato_da` VARCHAR(100) NOT NULL DEFAULT '',
            `ultimo` DATETIME DEFAULT NULL,
            `usi` INT(11) NOT NULL DEFAULT 0,
            `revocato` DATETIME DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `hash` (`hash`)
        ) $e",
        'integrazioni_registro' => 'CREATE TABLE IF NOT EXISTS ' . tbl('integrazioni_registro') . " (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `creato` DATETIME NOT NULL,
            `verso` VARCHAR(8) NOT NULL DEFAULT 'entrata',
            `canale` VARCHAR(60) NOT NULL DEFAULT '',
            `esito` VARCHAR(10) NOT NULL DEFAULT 'ok',
            `motivo` VARCHAR(255) NOT NULL DEFAULT '',
            `dati` TEXT,
            `chiave_id` INT(11) NOT NULL DEFAULT 0,
            `coda_id` INT(11) NOT NULL DEFAULT 0,
            PRIMARY KEY (`id`), KEY `creato` (`creato`), KEY `canale` (`canale`), KEY `coda` (`coda_id`)
        ) $e",
        'integrazioni_coda' => 'CREATE TABLE IF NOT EXISTS ' . tbl('integrazioni_coda') . " (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `canale` VARCHAR(60) NOT NULL DEFAULT '',
            `url` VARCHAR(500) NOT NULL,
            `segreto` TEXT,
            `evento` VARCHAR(60) NOT NULL DEFAULT '',
            `corpo` MEDIUMTEXT,
            `id_messaggio` VARCHAR(100) NOT NULL DEFAULT '',
            `tentativi` INT(11) NOT NULL DEFAULT 0,
            `stato` VARCHAR(10) NOT NULL DEFAULT 'attesa',
            `prossimo` DATETIME NOT NULL,
            `esito` VARCHAR(255) NOT NULL DEFAULT '',
            `creato` DATETIME NOT NULL,
            `aggiornato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), KEY `stato` (`stato`, `prossimo`)
        ) $e",
    ];
}

function integrazioni_installa(): string {
    foreach (integrazioni_tabelle() as $sql) db()->exec($sql);
    save_setting('integrazioni_schema', md5(serialize(integrazioni_tabelle()) . DB_NAME));
    return 'tabelle delle integrazioni a posto';
}

function integrazioni_schema(): void {
    static $fatto = false;
    if ($fatto) return;
    if ((string)get_setting('integrazioni_schema', '') !== md5(serialize(integrazioni_tabelle()) . DB_NAME)) integrazioni_installa();
    $fatto = true;
}

/** Le tabelle ci sono già? (senza crearle: per il giro del cron e la pulizia, che non devono far nascere niente). */
function integrazioni_in_uso(): bool {
    return (string)get_setting('integrazioni_schema', '') !== '';
}

// ------------------------------------------------------------
// Testi e dati senza segreti
// ------------------------------------------------------------

/** Testo di una riga: niente caratteri di controllo né a 4 byte (tabelle a 3 byte), niente tag, al massimo $max caratteri. */
function integrazioni_testo($s, int $max = 255): string {
    $s = is_scalar($s) ? mb_scrub((string)$s, 'UTF-8') : '';
    $s = strip_tags($s);
    $s = (string)preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $s);
    $s = (string)preg_replace('/[\x00-\x1F\x7F]+/', ' ', $s);
    return mb_substr(trim($s), 0, $max);
}

/** Vero per i nomi di chiavi che possono portare un segreto: non entrano mai nel registro. */
function integrazioni_nome_segreto(string $k): bool {
    return (bool)preg_match('/(chiave|segreto|secret|password|passwd|pass\b|token|authorization|bearer|firma|signature|api[_-]?key|cookie|carta|iban|cvv)/i', $k);
}

/** Un indirizzo senza credenziali, query e frammento (nei query string spesso ci sono token). */
function integrazioni_url_pulito(string $u): string {
    $p = parse_url($u);
    if (!is_array($p) || empty($p['host'])) return '';
    return strtolower((string)($p['scheme'] ?? 'https')) . '://' . strtolower((string)$p['host']) . (isset($p['port']) ? ':' . (int)$p['port'] : '') . integrazioni_testo($p['path'] ?? '', 200);
}

/**
 * I dati di una riga del registro: via le chiavi che sanno di segreto (a ogni livello), via i valori che sembrano una chiave
 * API o un token, testi corti, al massimo INTEGRAZIONI_DATI_MAX byte di JSON (oltre: si tengono le prime chiavi).
 */
function integrazioni_dati_puliti(array $d, int $livello = 0): array {
    $out = [];
    $n = 0;
    foreach ($d as $k => $v) {
        if (++$n > 40) break;
        $k = is_int($k) ? $k : integrazioni_testo((string)$k, 40);
        if (is_string($k) && ($k === '' || integrazioni_nome_segreto($k))) continue;
        if (is_array($v)) { if ($livello < 3) $out[$k] = integrazioni_dati_puliti($v, $livello + 1); continue; }
        if (is_bool($v) || is_int($v) || is_float($v) || $v === null) { $out[$k] = $v; continue; }
        $s = integrazioni_testo((string)$v, 200);
        if (preg_match('/^(plk|pck|pca|pcr|sk|pk|rk|whsec)_[A-Za-z0-9_-]{8,}/', $s) || preg_match('/^Bearer\s/i', $s)) continue;
        $out[$k] = $s;
    }
    return $out;
}

// ------------------------------------------------------------
// Registro
// ------------------------------------------------------------

/**
 * Una riga del registro. $verso 'entrata' o 'uscita'; $canale per esempio 'api:contatti', 'webhook:ordini'; $esito 'ok',
 * 'errore' o 'rifiutato'; $motivo in parole; $dati senza segreti (si puliscono comunque qui). Ritorna l'id (0 se non riesce:
 * il registro non ferma mai chi lo chiama).
 */
function integrazioni_registra(string $verso, string $canale, string $esito, string $motivo = '', array $dati = []): int {
    try {
        integrazioni_schema();
        $verso = $verso === 'uscita' ? 'uscita' : 'entrata';
        $esito = in_array($esito, ['ok', 'errore', 'rifiutato'], true) ? $esito : 'errore';
        $chiave = (int)($dati['_chiave_id'] ?? 0);
        $coda = (int)($dati['_coda_id'] ?? 0);
        unset($dati['_chiave_id'], $dati['_coda_id']);
        $json = $dati ? integrazioni_dati_json($dati) : '';
        db()->prepare('INSERT INTO ' . tbl('integrazioni_registro') . ' (creato, verso, canale, esito, motivo, dati, chiave_id, coda_id) VALUES (NOW(), ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$verso, integrazioni_canale($canale), $esito, integrazioni_testo($motivo, 255), $json, $chiave, $coda]);
        return (int)db()->lastInsertId();
    } catch (Throwable $e) {
        error_log('integrazioni_registra: ' . $e->getMessage());
        return 0;
    }
}

/** Il JSON dei dati di una riga, pulito e dentro INTEGRAZIONI_DATI_MAX byte. */
function integrazioni_dati_json(array $dati): string {
    $d = integrazioni_dati_puliti($dati);
    $j = (string)json_encode($d, JSON_UNESCAPED_SLASHES);
    while (strlen($j) > INTEGRAZIONI_DATI_MAX && $d) { array_pop($d); $j = (string)json_encode($d + ['_tagliato' => true], JSON_UNESCAPED_SLASHES); }
    return strlen($j) > INTEGRAZIONI_DATI_MAX ? '{"_tagliato":true}' : $j;
}

/** Un canale: minuscole, numeri, due punti, trattini e trattini bassi; al massimo 60 caratteri. */
function integrazioni_canale(string $c): string {
    $c = strtolower(trim($c));
    $c = (string)preg_replace('/[^a-z0-9:_.-]+/', '-', $c);
    return mb_substr(trim($c, '-') ?: 'altro', 0, 60);
}

/** Cambia esito, motivo e dati di una riga già scritta (l'endpoint che, dopo la chiave accettata, sa com'è andata). */
function integrazioni_registro_aggiorna(int $id, string $esito, string $motivo, array $dati = []): void {
    if ($id <= 0) return;
    try {
        $esito = in_array($esito, ['ok', 'errore', 'rifiutato'], true) ? $esito : 'errore';
        $st = db()->prepare('SELECT dati FROM ' . tbl('integrazioni_registro') . ' WHERE id = ?');
        $st->execute([$id]);
        $prima = json_decode((string)$st->fetchColumn(), true);
        $d = (is_array($prima) ? $prima : []) + $dati;
        foreach ($dati as $k => $v) $d[$k] = $v;
        db()->prepare('UPDATE ' . tbl('integrazioni_registro') . ' SET esito = ?, motivo = ?, dati = ? WHERE id = ?')
            ->execute([$esito, integrazioni_testo($motivo, 255), $d ? integrazioni_dati_json($d) : '', $id]);
    } catch (Throwable $e) { error_log('integrazioni_registro_aggiorna: ' . $e->getMessage()); }
}

/** Le righe del registro per il pannello. $f: verso, esito, canale, giorni, pagina. Ritorna ['righe', 'totale', 'canali']. */
function integrazioni_registro_elenco(array $f, int $perPagina = 50): array {
    integrazioni_schema();
    $w = ['r.creato >= DATE_SUB(NOW(), INTERVAL ' . INTEGRAZIONI_GIORNI . ' DAY)'];
    $par = [];
    if (in_array($f['verso'] ?? '', ['entrata', 'uscita'], true)) { $w[] = 'r.verso = ?'; $par[] = $f['verso']; }
    if (in_array($f['esito'] ?? '', ['ok', 'errore', 'rifiutato'], true)) { $w[] = 'r.esito = ?'; $par[] = $f['esito']; }
    $canale = is_string($f['canale'] ?? null) ? integrazioni_canale($f['canale']) : '';
    if ($canale !== '' && $canale !== 'altro' && ($f['canale'] ?? '') !== '') { $w[] = 'r.canale = ?'; $par[] = $canale; }
    $giorni = (int)($f['giorni'] ?? 0);
    if ($giorni > 0 && $giorni < INTEGRAZIONI_GIORNI) { $w[] = 'r.creato >= DATE_SUB(NOW(), INTERVAL ' . $giorni . ' DAY)'; }
    $where = implode(' AND ', $w);
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('integrazioni_registro') . " r WHERE $where");
    $st->execute($par);
    $tot = (int)$st->fetchColumn();
    $pagina = max(1, min(10000, (int)($f['pagina'] ?? 1)));
    $st = db()->prepare('SELECT r.*, k.nome AS chiave_nome, c.stato AS coda_stato FROM ' . tbl('integrazioni_registro') . ' r LEFT JOIN ' . tbl('integrazioni_chiavi') . ' k ON k.id = r.chiave_id LEFT JOIN ' . tbl('integrazioni_coda') . " c ON c.id = r.coda_id
        WHERE $where ORDER BY r.id DESC LIMIT " . $perPagina . ' OFFSET ' . (($pagina - 1) * $perPagina));
    $st->execute($par);
    $canali = db()->query('SELECT DISTINCT canale FROM ' . tbl('integrazioni_registro') . ' WHERE creato >= DATE_SUB(NOW(), INTERVAL ' . INTEGRAZIONI_GIORNI . ' DAY) ORDER BY canale LIMIT 100')->fetchAll(PDO::FETCH_COLUMN);
    return ['righe' => $st->fetchAll(), 'totale' => $tot, 'canali' => array_map('strval', $canali), 'pagina' => $pagina, 'pagine' => max(1, (int)ceil($tot / $perPagina))];
}

/** Pulizia del giro quotidiano: registro e righe finite della coda oltre INTEGRAZIONI_GIORNI giorni. Ritorna la riga del log ('' se niente). */
function integrazioni_pulizia(): string {
    if (!integrazioni_in_uso()) return '';
    integrazioni_schema();
    $a = db()->exec('DELETE FROM ' . tbl('integrazioni_registro') . ' WHERE creato < DATE_SUB(NOW(), INTERVAL ' . INTEGRAZIONI_GIORNI . ' DAY)');
    $b = db()->exec('DELETE FROM ' . tbl('integrazioni_coda') . " WHERE stato IN ('inviato', 'fallito') AND aggiornato < DATE_SUB(NOW(), INTERVAL " . INTEGRAZIONI_GIORNI . ' DAY)');
    return ($a || $b) ? "tolte $a righe del registro e $b invii finiti, più vecchi di " . INTEGRAZIONI_GIORNI . ' giorni' : '';
}

// ------------------------------------------------------------
// Chiavi API
// ------------------------------------------------------------

/** Tutti i permessi: quelli del nucleo più quelli degli addon accesi (filtro integrazioni_permessi: [nome => etichetta]). */
function integrazioni_permessi(): array {
    $p = INTEGRAZIONI_PERMESSI;
    if (function_exists('cms_filtro')) {
        try { $x = cms_filtro('integrazioni_permessi', []); } catch (Throwable $e) { error_log('integrazioni_permessi: ' . $e->getMessage()); $x = []; }
        foreach (is_array($x) ? $x : [] as $k => $v) {
            $k = integrazioni_permesso_nome((string)$k);
            if ($k !== '' && !isset($p[$k]) && is_string($v)) $p[$k] = integrazioni_testo($v, 120);
        }
    }
    return $p;
}

/** Il nome di un permesso scritto in modi diversi (ordini_leggi, Ordini.Leggi, "ordini leggi") diventa "ordini:leggi". */
function integrazioni_permesso_nome(string $p): string {
    $p = strtolower(trim($p));
    $p = (string)preg_replace('/[\s._]+/', ':', $p);
    return preg_match('/^[a-z][a-z0-9-]{0,30}:[a-z][a-z0-9:-]{0,30}$/', $p) ? $p : '';
}

/** L'impronta di una chiave: HMAC con il segreto del sito. La stessa chiave su un altro sito ha un'altra impronta. */
function integrazioni_hash(string $chiave): string {
    if (!function_exists('moduli_segreto')) require_once __DIR__ . '/moduli.php';
    return hash_hmac('sha256', $chiave, 'integrazioni|' . moduli_segreto());
}

/** Una chiave nuova: "plk_" e 43 caratteri casuali. */
function integrazioni_chiave_nuova(): string {
    return 'plk_' . rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
}

/**
 * Crea una chiave. Ritorna ['id', 'chiave'] (la chiave in chiaro: l'unica volta che esiste) oppure ['errore' => messaggio].
 */
function integrazioni_chiave_crea(string $nome, array $permessi, string $autore = ''): array {
    integrazioni_schema();
    $nome = integrazioni_testo($nome, 100);
    if ($nome === '') return ['errore' => 'Scrivi un nome per la chiave: ti serve per riconoscerla, per esempio "App delle prenotazioni".'];
    $tutti = integrazioni_permessi();
    $scelti = [];
    foreach ($permessi as $p) { $p = integrazioni_permesso_nome(is_string($p) ? $p : ''); if ($p !== '' && isset($tutti[$p]) && !in_array($p, $scelti, true)) $scelti[] = $p; }
    if (!$scelti) return ['errore' => 'Spunta almeno un permesso: una chiave senza permessi non può fare niente.'];
    if ((int)db()->query('SELECT COUNT(*) FROM ' . tbl('integrazioni_chiavi') . ' WHERE revocato IS NULL')->fetchColumn() >= 100) return ['errore' => 'Hai già 100 chiavi attive: revoca quelle che non usi più.'];
    $chiave = integrazioni_chiave_nuova();
    db()->prepare('INSERT INTO ' . tbl('integrazioni_chiavi') . ' (nome, inizio, hash, permessi, creato, creato_da) VALUES (?, ?, ?, ?, NOW(), ?)')
        ->execute([$nome, substr($chiave, 0, 10), integrazioni_hash($chiave), implode(' ', $scelti), integrazioni_testo($autore, 100)]);
    $id = (int)db()->lastInsertId();
    integrazioni_registra('entrata', 'chiavi', 'ok', 'chiave «' . $nome . '» creata', ['permessi' => $scelti, 'da' => $autore, '_chiave_id' => $id]);
    return ['id' => $id, 'chiave' => $chiave];
}

/** Revoca una chiave (da subito non vale più). Vero se l'ha revocata adesso. */
function integrazioni_chiave_revoca(int $id, string $autore = ''): bool {
    integrazioni_schema();
    $st = db()->prepare('UPDATE ' . tbl('integrazioni_chiavi') . ' SET revocato = NOW() WHERE id = ? AND revocato IS NULL');
    $st->execute([$id]);
    if ($st->rowCount() !== 1) return false;
    integrazioni_registra('entrata', 'chiavi', 'ok', 'chiave revocata', ['da' => $autore, '_chiave_id' => $id]);
    return true;
}

/** Le chiavi, le attive prima, con i permessi come elenco. */
function integrazioni_chiavi(): array {
    integrazioni_schema();
    $out = [];
    foreach (db()->query('SELECT id, nome, inizio, permessi, creato, creato_da, ultimo, usi, revocato FROM ' . tbl('integrazioni_chiavi') . ' ORDER BY revocato IS NOT NULL, id DESC LIMIT 300')->fetchAll() as $r) {
        $r['permessi'] = array_values(array_filter(explode(' ', (string)$r['permessi'])));
        $out[] = $r;
    }
    return $out;
}

/** La chiave che arriva nell'intestazione Authorization: Bearer (anche quando Apache la passa come REDIRECT_HTTP_AUTHORIZATION). */
function integrazioni_bearer(): string {
    $h = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($h === '' && function_exists('getallheaders')) foreach ((array)getallheaders() as $k => $v) if (strtolower((string)$k) === 'authorization') $h = (string)$v;
    return preg_match('/^Bearer\s+([A-Za-z0-9._~+\/=-]{10,200})$/i', trim($h), $m) ? $m[1] : '';
}

/** Una risposta JSON e fine. */
function integrazioni_json(int $codice, array $dati, array $intestazioni = []): never {
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('X-Robots-Tag: noindex, nofollow');
        foreach ($intestazioni as $h) header($h);
        http_response_code($codice);
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') echo json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** L'impronta dell'indirizzo IP di chi chiama (per il limite delle chiavi sbagliate: l'IP in chiaro non si salva). */
function integrazioni_ip_hash(): string {
    if (!function_exists('moduli_segreto')) require_once __DIR__ . '/moduli.php';
    $ip = function_exists('sicurezza_ip') ? sicurezza_ip() : (string)($_SERVER['REMOTE_ADDR'] ?? '');
    return substr(hash_hmac('sha256', 'ip|' . $ip, moduli_segreto()), 0, 32);
}

/** Il limite di frequenza (la tabella dei tentativi del nucleo, come le altre API). */
function integrazioni_limite(string $chiave, int $max, int $secondi): bool {
    if (!function_exists('sicurezza_limite')) require_once __DIR__ . '/sicurezza.php';
    return sicurezza_limite('integ:' . $chiave, $max, $secondi);
}

/**
 * Per gli endpoint API: legge "Authorization: Bearer <chiave>", controlla che la chiave sia attiva e abbia il permesso,
 * applica il limite di frequenza e scrive il registro. Senza una chiave valida risponde lei (401 senza chiave o con una
 * chiave sconosciuta o revocata, 403 senza il permesso, 429 oltre il limite) in JSON ed esce.
 * Ritorna ['id', 'nome', 'permessi' => [...], 'registro_id' => la riga del registro di questa chiamata, da aggiornare con
 * integrazioni_registro_aggiorna() quando si sa com'è andata].
 */
function integrazioni_chiave_verifica(string $permesso): ?array {
    $perm = integrazioni_permesso_nome($permesso);
    $canale = 'api:' . ($perm !== '' ? explode(':', $perm)[0] : 'sconosciuto');
    $chiamata = ['metodo' => integrazioni_testo($_SERVER['REQUEST_METHOD'] ?? '', 10), 'permesso' => $perm];
    try { integrazioni_schema(); } catch (Throwable $e) {
        error_log('integrazioni: tabelle: ' . $e->getMessage());
        integrazioni_json(503, ['ok' => false, 'errore' => 'Il sito non riesce a leggere le chiavi in questo momento: riprova fra qualche minuto.']);
    }
    $ip = integrazioni_ip_hash();
    $no = function (int $codice, string $msg, string $motivo, int $chiave = 0, bool $contaSbagliata = false) use ($canale, $chiamata, $ip): never {
        if ($contaSbagliata) integrazioni_limite('sbagliate:' . $ip, INTEGRAZIONI_LIMITE_SBAGLIATE, 600);
        integrazioni_registra('entrata', $canale, 'rifiutato', $motivo, $chiamata + ['codice' => $codice, '_chiave_id' => $chiave]);
        $h = $codice === 401 ? ['WWW-Authenticate: Bearer realm="plumecms"'] : ($codice === 429 ? ['Retry-After: 60'] : []);
        integrazioni_json($codice, ['ok' => false, 'errore' => $msg], $h);
    };
    // Troppe chiavi sbagliate da questo indirizzo: fermo dieci minuti, prima di guardare la chiave.
    if (!function_exists('sicurezza_schema')) require_once __DIR__ . '/sicurezza.php';
    $st = db()->prepare('SELECT falliti FROM ' . tbl('sicurezza_tentativi') . ' WHERE chiave = ? AND ultimo >= DATE_SUB(NOW(), INTERVAL 600 SECOND)');
    $st->execute(['limite:integ:sbagliate:' . $ip]);
    if ((int)$st->fetchColumn() >= INTEGRAZIONI_LIMITE_SBAGLIATE) $no(429, 'Troppe chiamate con una chiave sbagliata da questo indirizzo: riprova fra dieci minuti.', 'troppe chiavi sbagliate dallo stesso indirizzo');
    if ($perm === '') $no(500, 'Il sito chiede un permesso che non esiste: avvisa chi gestisce il sito.', 'permesso non valido nel codice: ' . integrazioni_testo($permesso, 40));
    $token = integrazioni_bearer();
    if ($token === '') $no(401, 'Manca la chiave API: mandala nell\'intestazione "Authorization: Bearer <chiave>". La crei nel pannello, in Impostazioni > Collegamenti.', 'chiave mancante', 0, true);
    $st = db()->prepare('SELECT * FROM ' . tbl('integrazioni_chiavi') . ' WHERE hash = ?');
    $st->execute([integrazioni_hash($token)]);
    $k = $st->fetch();
    if (!$k || !hash_equals((string)$k['hash'], integrazioni_hash($token))) $no(401, 'La chiave API non è giusta: controlla di averla copiata per intero, o creane una nuova in Impostazioni > Collegamenti.', 'chiave sconosciuta', 0, true);
    if ($k['revocato'] !== null) $no(401, 'Questa chiave API è stata revocata dal pannello: non vale più. Creane una nuova in Impostazioni > Collegamenti.', 'chiave revocata', (int)$k['id'], true);
    $permessi = array_values(array_filter(explode(' ', (string)$k['permessi'])));
    if (!in_array($perm, $permessi, true)) {
        $nomi = integrazioni_permessi();
        $no(403, 'Questa chiave non ha il permesso «' . ($nomi[$perm] ?? $perm) . '». Aggiungilo creando una chiave nuova con quel permesso in Impostazioni > Collegamenti.', 'chiave senza il permesso ' . $perm, (int)$k['id']);
    }
    if (!integrazioni_limite('chiave:' . (int)$k['id'], INTEGRAZIONI_LIMITE_MINUTO, 60)) $no(429, 'Troppe chiamate con questa chiave: al massimo ' . INTEGRAZIONI_LIMITE_MINUTO . ' al minuto. Aspetta un minuto e riprova.', 'oltre il limite di ' . INTEGRAZIONI_LIMITE_MINUTO . ' chiamate al minuto', (int)$k['id']);
    db()->prepare('UPDATE ' . tbl('integrazioni_chiavi') . ' SET ultimo = NOW(), usi = usi + 1 WHERE id = ?')->execute([(int)$k['id']]);
    $rid = integrazioni_registra('entrata', $canale, 'ok', 'chiamata accettata', $chiamata + ['_chiave_id' => (int)$k['id']]);
    return ['id' => (int)$k['id'], 'nome' => (string)$k['nome'], 'permessi' => $permessi, 'registro_id' => $rid];
}

// ------------------------------------------------------------
// Coda dei webhook in uscita
// ------------------------------------------------------------

/** La chiave che cifra i segreti della coda, mai salvata: dal segreto del sito (database) e da CMS_SEGRETO (config). */
function integrazioni_cifra_chiave(): string {
    if (!function_exists('moduli_segreto')) require_once __DIR__ . '/moduli.php';
    $extra = defined('CMS_SEGRETO') ? (string)CMS_SEGRETO : '';
    return hash_hmac('sha256', 'plumecms|integrazioni|segreto|' . $extra, moduli_segreto(), true);
}

function integrazioni_cifra(string $s): string {
    if ($s === '') return '';
    if (function_exists('openssl_encrypt')) {
        $iv = random_bytes(12); $tag = '';
        $ct = openssl_encrypt($s, 'aes-256-gcm', integrazioni_cifra_chiave(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($ct !== false) return 'v1:' . base64_encode($iv . $tag . $ct);
    }
    $n = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return 'v2:' . base64_encode($n . sodium_crypto_secretbox($s, $n, integrazioni_cifra_chiave()));
}

/** '' se non si decifra (CMS_SEGRETO o il segreto del sito cambiati, per esempio in una copia rimessa altrove). */
function integrazioni_decifra(string $s): string {
    if ($s === '') return '';
    $d = base64_decode(substr($s, 3), true);
    if ($d === false) return '';
    if (str_starts_with($s, 'v1:') && strlen($d) > 28 && function_exists('openssl_decrypt')) {
        $r = openssl_decrypt(substr($d, 28), 'aes-256-gcm', integrazioni_cifra_chiave(), OPENSSL_RAW_DATA, substr($d, 0, 12), substr($d, 12, 16));
        return $r === false ? '' : $r;
    }
    if (str_starts_with($s, 'v2:') && function_exists('sodium_crypto_secretbox_open') && strlen($d) > SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        $r = sodium_crypto_secretbox_open(substr($d, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($d, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), integrazioni_cifra_chiave());
        return $r === false ? '' : $r;
    }
    return '';
}

/** Il controllo dell'indirizzo, lo stesso delle automazioni (https, porta 443, niente reti interne). */
function integrazioni_url_controlla(string $url, bool $risolvi): array {
    if (!function_exists('nl_aut_webhook_controlla')) require_once __DIR__ . '/newsletter-automazioni.php';
    return nl_aut_webhook_controlla($url, $risolvi);
}

/**
 * Mette in coda un invio firmato. POST JSON con X-Plume-Evento, X-Plume-Id (= $id_messaggio, uguale a ogni tentativo: chi
 * riceve scarta i doppioni), X-Plume-Tempo e X-Plume-Firma: sha256=<hmac di "tempo.corpo" con $segreto>. Il primo tentativo
 * parte a fine richiesta, i successivi dal giro frequente del cron. Ritorna l'id della coda (0 se l'indirizzo non va bene:
 * il motivo finisce nel registro).
 */
function integrazioni_webhook_accoda(string $canale, string $url, string $segreto, string $evento, array $corpo, string $id_messaggio): int {
    try {
        integrazioni_schema();
        $canale = integrazioni_canale($canale);
        $evento = integrazioni_testo($evento, 60);
        $id_messaggio = (string)preg_replace('/[^A-Za-z0-9._:-]/', '', $id_messaggio);
        if ($id_messaggio === '') $id_messaggio = bin2hex(random_bytes(16));
        $id_messaggio = substr($id_messaggio, 0, 100);
        $c = integrazioni_url_controlla(trim($url), false);
        if ($c['errore'] !== '' || strlen($url) > 500) {
            integrazioni_registra('uscita', $canale, 'rifiutato', 'webhook non messo in coda: ' . ($c['errore'] !== '' ? $c['errore'] : 'indirizzo troppo lungo.'), ['evento' => $evento, 'id' => $id_messaggio, 'indirizzo' => integrazioni_url_pulito($url)]);
            return 0;
        }
        // In coda il corpo come JSON con i caratteri non ASCII scritti \u (tabelle a 3 byte): è il testo esatto che parte e che si firma.
        $json = json_encode($corpo, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false || strlen($json) > INTEGRAZIONI_CORPO_MAX) {
            integrazioni_registra('uscita', $canale, 'rifiutato', 'webhook non messo in coda: dati troppo grandi o non validi.', ['evento' => $evento, 'id' => $id_messaggio]);
            return 0;
        }
        db()->prepare('INSERT INTO ' . tbl('integrazioni_coda') . ' (canale, url, segreto, evento, corpo, id_messaggio, tentativi, stato, prossimo, esito, creato, aggiornato) VALUES (?, ?, ?, ?, ?, ?, 0, \'attesa\', NOW(), \'\', NOW(), NOW())')
            ->execute([$canale, trim($url), integrazioni_cifra($segreto), $evento, $json, $id_messaggio]);
        $id = (int)db()->lastInsertId();
        save_setting('integrazioni_coda_attesa', '1');
        integrazioni_subito($id);
        return $id;
    } catch (Throwable $e) {
        error_log('integrazioni_webhook_accoda: ' . $e->getMessage());
        return 0;
    }
}

/** Il primo tentativo a fine richiesta, dopo aver mandato la risposta quando il server lo permette (PHP-FPM, LiteSpeed). */
function integrazioni_subito(int $id): void {
    static $ids = null;
    if ($ids === null) {
        $ids = [];
        register_shutdown_function(function () use (&$ids) {
            if (!$ids) return;
            if (function_exists('litespeed_finish_request')) @litespeed_finish_request();
            elseif (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
            @ignore_user_abort(true);
            foreach (array_slice($ids, 0, 10) as $x) { try { integrazioni_invia($x); } catch (Throwable $e) { error_log('integrazioni: invio: ' . $e->getMessage()); } }
        });
    }
    $ids[] = $id;
}

/**
 * Un tentativo di invio della riga $id della coda (se è in attesa, o se $aMano anche se è "non riuscito"). Prende la riga con
 * un UPDATE condizionato (due giri insieme non mandano due volte), manda, scrive il registro e fissa il prossimo tentativo.
 * Ritorna l'esito: ['ok' => bool, 'motivo' => testo].
 */
function integrazioni_invia(int $id, bool $aMano = false): array {
    integrazioni_schema();
    $stati = $aMano ? "('attesa', 'fallito')" : "('attesa')";
    $prendi = db()->prepare('UPDATE ' . tbl('integrazioni_coda') . " SET stato = 'invio', aggiornato = NOW() WHERE id = ? AND stato IN $stati" . ($aMano ? '' : ' AND prossimo <= NOW()'));
    $prendi->execute([$id]);
    if ($prendi->rowCount() !== 1) return ['ok' => false, 'motivo' => 'non è in attesa (forse è già partito)'];
    $st = db()->prepare('SELECT * FROM ' . tbl('integrazioni_coda') . ' WHERE id = ?');
    $st->execute([$id]);
    $r = $st->fetch();
    $tentativo = (int)$r['tentativi'] + 1;
    [$ok, $motivo, $codice] = integrazioni_manda((string)$r['url'], integrazioni_decifra((string)$r['segreto']), (string)$r['evento'], (string)$r['corpo'], (string)$r['id_messaggio']);
    if ($ok) {
        $stato = 'inviato'; $prossimo = date('Y-m-d H:i:s');
    } elseif (!$aMano && $tentativo <= count(INTEGRAZIONI_ATTESE)) {
        $stato = 'attesa'; $prossimo = date('Y-m-d H:i:s', time() + INTEGRAZIONI_ATTESE[$tentativo - 1] * 60);
    } elseif ($aMano && $tentativo <= count(INTEGRAZIONI_ATTESE) && $r['stato'] !== 'fallito') {
        $stato = 'attesa'; $prossimo = date('Y-m-d H:i:s', time() + INTEGRAZIONI_ATTESE[min($tentativo, count(INTEGRAZIONI_ATTESE)) - 1] * 60);
    } else {
        $stato = 'fallito'; $prossimo = date('Y-m-d H:i:s');
    }
    db()->prepare('UPDATE ' . tbl('integrazioni_coda') . ' SET stato = ?, tentativi = ?, prossimo = ?, esito = ?, aggiornato = NOW() WHERE id = ?')
        ->execute([$stato, $tentativo, $prossimo, integrazioni_testo($motivo, 255), $id]);
    $quando = $stato === 'attesa' ? ' Prossimo tentativo: ' . date('d/m/Y H:i', strtotime($prossimo)) . '.' : ($stato === 'fallito' ? ' Tentativi finiti: si riprova solo a mano dal registro.' : '');
    integrazioni_registra('uscita', (string)$r['canale'], $ok ? 'ok' : 'errore', ($aMano ? 'a mano, ' : '') . 'tentativo ' . $tentativo . ': ' . $motivo . $quando,
        ['evento' => $r['evento'], 'id' => $r['id_messaggio'], 'indirizzo' => integrazioni_url_pulito((string)$r['url']), 'codice' => $codice, 'tentativo' => $tentativo, '_coda_id' => $id]);
    return ['ok' => $ok, 'motivo' => $motivo];
}

/**
 * Manda un POST firmato. Ritorna [riuscito, motivo in parole, codice HTTP]. Riuscito vuol dire una risposta 2xx.
 * I rimandi non si seguono, tempo massimo INTEGRAZIONI_TEMPO secondi, nessun proxy, della risposta si tiene solo l'inizio.
 */
function integrazioni_manda(string $url, string $segreto, string $evento, string $corpo, string $idMessaggio): array {
    if (function_exists('cms_demo') && cms_demo()) return [false, 'non inviato: nella demo le chiamate verso servizi esterni sono spente: nel tuo sito funziona.', 0]; // 3.16.0
    $c = integrazioni_url_controlla($url, true);
    if ($c['errore'] !== '') return [false, 'non inviato: ' . $c['errore'], 0];
    if ($c['ip'] === '') return [false, 'non inviato: il nome ' . $c['host'] . ' non si trova.', 0];
    if (!function_exists('curl_init')) return [false, 'non inviato: sul server manca l\'estensione curl di PHP.', 0];
    if ($segreto === '') return [false, 'non inviato: il segreto per firmare non si legge più (il segreto del sito è cambiato, per esempio in una copia rimessa altrove).', 0];
    $tempo = (string)time();
    $letto = '';
    $h = curl_init();
    curl_setopt_array($h, [
        CURLOPT_URL => $url, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $corpo,
        CURLOPT_RESOLVE => [$c['host'] . ':' . $c['porta'] . ':' . (str_contains($c['ip'], ':') ? '[' . $c['ip'] . ']' : $c['ip'])],
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*', CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => INTEGRAZIONI_TEMPO,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json; charset=utf-8',
            'User-Agent: ' . CMS_NOME . '/' . (function_exists('cms_versione') ? cms_versione() : '') . ' (webhook)',
            'X-Plume-Evento: ' . $evento,
            'X-Plume-Id: ' . $idMessaggio,
            'X-Plume-Tempo: ' . $tempo,
            'X-Plume-Firma: sha256=' . hash_hmac('sha256', $tempo . '.' . $corpo, $segreto),
        ],
        CURLOPT_WRITEFUNCTION => function ($x, $pezzo) use (&$letto) { $letto .= $pezzo; return strlen($letto) > 2048 ? -1 : strlen($pezzo); },
    ]);
    curl_exec($h);
    $err = curl_errno($h);
    $codice = (int)curl_getinfo($h, CURLINFO_RESPONSE_CODE);
    curl_close($h);
    if ($codice >= 300 && $codice < 400) return [false, "il servizio rimanda a un altro indirizzo (risposta $codice): per sicurezza non lo seguo.", $codice];
    if ($codice === 0) return [false, match (true) {
        $err === CURLE_OPERATION_TIMEDOUT => 'il servizio non ha risposto entro ' . INTEGRAZIONI_TEMPO . ' secondi.',
        in_array($err, [35, 51, 53, 54, 58, 59, 60, 64, 66, 77, 80, 82, 83, 90, 91], true) => 'il certificato HTTPS del servizio non è valido.',
        default => 'il servizio non risponde.',
    }, 0];
    $testo = mb_substr(trim((string)preg_replace('/\s+/u', ' ', strip_tags(mb_convert_encoding(substr($letto, 0, 2048), 'UTF-8', 'UTF-8')))), 0, 120);
    $ok = $codice >= 200 && $codice < 300;
    return [$ok, 'risposta ' . $codice . ($ok ? ' (ricevuto)' : ' (errore del servizio)') . ($testo !== '' ? ': ' . integrazioni_testo($testo, 120) : ''), $codice];
}

/**
 * Il giro della coda (dal giro frequente del cron e, senza cron, dal giro quotidiano delle visite): manda i tentativi arrivati
 * alla loro ora, al massimo $max e per al massimo $secondi. Ritorna la riga del log ('' se non c'era niente).
 */
function integrazioni_coda_giro(int $max = 30, float $secondi = 20.0): string {
    if (!integrazioni_in_uso() || (string)get_setting('integrazioni_coda_attesa', '') !== '1') return '';
    integrazioni_schema();
    // Un invio rimasto a metà da più di dieci minuti (il processo è morto) torna in attesa.
    db()->exec('UPDATE ' . tbl('integrazioni_coda') . " SET stato = 'attesa' WHERE stato = 'invio' AND aggiornato < DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
    $inizio = microtime(true);
    $ids = db()->query('SELECT id FROM ' . tbl('integrazioni_coda') . " WHERE stato = 'attesa' AND prossimo <= NOW() ORDER BY prossimo, id LIMIT " . max(1, $max))->fetchAll(PDO::FETCH_COLUMN);
    $ok = 0; $ko = 0;
    foreach ($ids as $id) {
        if (microtime(true) - $inizio > $secondi) break;
        $e = integrazioni_invia((int)$id);
        if ($e['motivo'] === 'non è in attesa (forse è già partito)') continue;
        $e['ok'] ? $ok++ : $ko++;
    }
    if (!(int)db()->query('SELECT COUNT(*) FROM ' . tbl('integrazioni_coda') . " WHERE stato IN ('attesa', 'invio')")->fetchColumn()) save_setting('integrazioni_coda_attesa', '0');
    return ($ok || $ko) ? "$ok inviati, $ko non riusciti (si riprova più tardi)" : '';
}

/** Riprova a mano un invio "non riuscito" o in attesa (pulsante del registro). */
function integrazioni_webhook_riprova(int $id): array {
    integrazioni_schema();
    $st = db()->prepare('SELECT stato FROM ' . tbl('integrazioni_coda') . ' WHERE id = ?');
    $st->execute([$id]);
    $stato = (string)$st->fetchColumn();
    if ($stato === '') return ['ok' => false, 'motivo' => 'questo invio non c\'è più (gli invii si tengono ' . INTEGRAZIONI_GIORNI . ' giorni).'];
    if ($stato === 'inviato') return ['ok' => false, 'motivo' => 'questo invio è già arrivato: non serve rimandarlo.'];
    if ($stato === 'invio') return ['ok' => false, 'motivo' => 'questo invio sta partendo proprio adesso: guarda di nuovo fra qualche secondo.'];
    $e = integrazioni_invia($id, true);
    save_setting('integrazioni_coda_attesa', '1');
    return $e;
}

/** Gli invii non ancora arrivati (in attesa o non riusciti), per il pannello. */
function integrazioni_coda_aperta(int $quanti = 50): array {
    integrazioni_schema();
    return db()->query('SELECT id, canale, url, evento, id_messaggio, tentativi, stato, prossimo, esito, creato, aggiornato FROM ' . tbl('integrazioni_coda') . " WHERE stato IN ('attesa', 'invio', 'fallito') ORDER BY stato = 'fallito' DESC, id DESC LIMIT " . max(1, min(500, $quanti)))->fetchAll();
}
