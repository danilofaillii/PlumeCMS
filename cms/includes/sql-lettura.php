<?php
/**
 * 3.11.0 (richiesta di Danilo: "una pagina per eseguire SQL in sola lettura"): il motore della pagina Impostazioni > Database
 * (sola lettura), admin/sql-lettura.php.
 *
 * La sola lettura è a più livelli, e ognuno basta da solo a fermare le scritture più comuni:
 *  1. il testo della query: una istruzione sola, prima parola SELECT, SHOW, DESCRIBE/DESC, EXPLAIN o WITH, niente parole che
 *     scrivono, bloccano o aspettano (sqll_controlla); stringhe e commenti si tolgono prima di guardare, i commenti che MySQL
 *     esegue (barra-asterisco-esclamativo, barra-asterisco-più) si rifiutano;
 *  2. la connessione: niente istruzioni impilate (db(), dalla 2.25.1);
 *  3. il database: la query gira dentro START TRANSACTION READ ONLY e finisce sempre con ROLLBACK, con un tempo massimo di
 *     5 secondi (MAX_EXECUTION_TIME su MySQL, max_statement_time su MariaDB), ripristinato dopo.
 * Le righe si leggono una per volta senza tenerle tutte in memoria (query non bufferizzata) fino a SQLL_RIGHE_MAX.
 * Le colonne con nomi da segreti (password, hash, token, chiave...) escono come pallini, a schermo e nel CSV (sqll_sensibile).
 */

const SQLL_RIGHE_MAX = 500;       // righe mostrate (e scritte nel CSV)
const SQLL_CELLA_MAX = 300;       // caratteri per cella a schermo
const SQLL_CELLA_CSV = 32000;     // caratteri per cella nel CSV (il massimo di una cella di un foglio di calcolo)
const SQLL_QUERY_MAX = 20000;     // caratteri della query
const SQLL_TEMPO_MS = 5000;       // tempo massimo di una query
const SQLL_CONFERMA_SECONDI = 900; // la password vale 15 minuti
const SQLL_PW_MAX = 5;            // password sbagliate prima del blocco
const SQLL_PW_FINESTRA = 900;     // ... in 15 minuti, e il blocco dura 15 minuti
const SQLL_RECENTI = 10;
const SQLL_MASCHERA = "\u{2022}\u{2022}\u{2022}\u{2022}";

/** Le prime parole ammesse. */
const SQLL_PRIME = ['SELECT', 'SHOW', 'DESCRIBE', 'DESC', 'EXPLAIN', 'WITH'];

/**
 * Le parole e le forme vietate ovunque nella query (fuori dalle stringhe e dai commenti), con il motivo in parole.
 * Le parole che sono anche funzioni di testo (INSERT, REPLACE) sono vietate solo quando non sono seguite da una parentesi.
 */
function sqll_vietate(): array {
    return [
        '/\b(DELETE|UPDATE|DROP|ALTER|CREATE|TRUNCATE|RENAME|GRANT|REVOKE|CALL|HANDLER|LOAD|PREPARE|EXECUTE|DEALLOCATE|KILL|FLUSH|RESET|PURGE|INSTALL|UNINSTALL|SHUTDOWN|OPTIMIZE|REPAIR|ANALYZE|PROCEDURE|CACHE|BINLOG|IMPORT|CLONE|RESTART)\b/' => 'contiene «%s», che cambia il database o il server',
        '/\b(INSERT|REPLACE)\b(?!\s*\()/' => 'contiene «%s», che scrive dei dati',
        '/\b(COMMIT|ROLLBACK|BEGIN|START|SAVEPOINT|RELEASE|XA|SET\s+TRANSACTION)\b/' => 'contiene «%s»: le transazioni le apre e le chiude la pagina',
        '/\bINTO\b/' => 'contiene «%s»: qui non si scrive in un file né in una variabile',
        '/\b(OUTFILE|DUMPFILE)\b/' => 'contiene «%s», che scrive un file sul server',
        '/\bFOR\s+(UPDATE|SHARE)\b/' => 'contiene «%s», che blocca delle righe',
        '/\bLOCK\b|\bUNLOCK\b/' => 'contiene «%s», che blocca delle tabelle o delle righe',
        '/\b(SLEEP|BENCHMARK)\b/' => 'contiene «%s», che fa solo aspettare il server',
        '/\b(GET_LOCK|RELEASE_LOCK|RELEASE_ALL_LOCKS|IS_FREE_LOCK|IS_USED_LOCK)\b/' => 'contiene «%s», che prende o guarda dei blocchi',
        '/\b(LOAD_FILE)\b/' => 'contiene «%s», che legge un file del server',
        '/\b(MASTER_POS_WAIT|SOURCE_POS_WAIT|WAIT_FOR_EXECUTED_GTID_SET|WAIT_UNTIL_SQL_THREAD_AFTER_GTIDS)\b/' => 'contiene «%s», che fa aspettare il server',
        '/\b(NEXTVAL|SETVAL|LASTVAL|NEXT\s+VALUE\s+FOR|PREVIOUS\s+VALUE\s+FOR)\b/' => 'contiene «%s», che fa avanzare un contatore del database',
        '/:=/' => 'contiene «:=», che scrive in una variabile',
    ];
}

/**
 * Lo scheletro della query: stringhe vuotate (''), identificatori fra apici inversi al posto di un segno (`), commenti tolti.
 * In $id gli identificatori fra apici inversi. Ritorna null e il motivo in $errore se la query non si legge con sicurezza.
 */
function sqll_scheletro(string $q, ?string &$errore, ?array &$id = null): ?string {
    $errore = ''; $id = [];
    if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $q)) { $errore = 'contiene caratteri invisibili di controllo'; return null; }
    $len = strlen($q); $out = '';
    for ($i = 0; $i < $len; $i++) {
        $c = $q[$i];
        $d = $i + 1 < $len ? $q[$i + 1] : '';
        if ($c === "'" || $c === '"') {
            $j = $i + 1; $chiusa = false;
            while ($j < $len) {
                $x = $q[$j];
                if ($x === '\\') { $j += 2; continue; }
                if ($x === $c) { if ($j + 1 < $len && $q[$j + 1] === $c) { $j += 2; continue; } $chiusa = true; break; }
                $j++;
            }
            if (!$chiusa) { $errore = 'una stringa fra virgolette non si chiude'; return null; }
            $out .= " '' "; $i = $j; continue;
        }
        if ($c === '`') {
            $j = $i + 1; $nome = ''; $chiusa = false;
            while ($j < $len) {
                if ($q[$j] === '`') { if ($j + 1 < $len && $q[$j + 1] === '`') { $nome .= '`'; $j += 2; continue; } $chiusa = true; break; }
                $nome .= $q[$j]; $j++;
            }
            if (!$chiusa) { $errore = 'un nome fra apici inversi non si chiude'; return null; }
            $id[] = $nome; $out .= ' ` '; $i = $j; continue;
        }
        if ($c === '#' || ($c === '-' && $d === '-' && ($i + 2 >= $len || ctype_space($q[$i + 2]) || ord($q[$i + 2]) < 32))) {
            while ($i < $len && $q[$i] !== "\n") $i++;
            $out .= ' '; continue;
        }
        if ($c === '/' && $d === '*') {
            $e = $i + 2 < $len ? $q[$i + 2] : '';
            if ($e === '!' || $e === '+' || (($e === 'M' || $e === 'm') && ($q[$i + 3] ?? '') === '!')) { $errore = 'contiene un commento che MySQL esegue (/*! o /*+)'; return null; }
            $fine = strpos($q, '*/', $i + 2);
            if ($fine === false) { $errore = 'un commento /* non si chiude'; return null; }
            $out .= ' '; $i = $fine + 1; continue;
        }
        if ($c === '\\') { $errore = 'contiene una barra rovesciata fuori dalle virgolette (comandi come \\g o \\G non valgono qui)'; return null; }
        $out .= $c;
    }
    return $out;
}

/**
 * La query si può eseguire in sola lettura? Ritorna '' se sì, altrimenti il motivo in parole ("La query ..."), da mostrare.
 */
function sqll_controlla(string $q): string {
    if (trim($q) === '') return 'Scrivi una query nel riquadro.';
    if (mb_strlen($q) > SQLL_QUERY_MAX) return 'La query è troppo lunga: al massimo ' . number_format(SQLL_QUERY_MAX, 0, ',', '.') . ' caratteri.';
    if (!mb_check_encoding($q, 'UTF-8')) return 'La query contiene caratteri non validi.';
    $errore = '';
    $s = sqll_scheletro($q, $errore);
    if ($s === null) return 'La query non si può eseguire: ' . $errore . '.';
    $s = strtoupper($s);
    $s = rtrim($s);
    if (str_ends_with($s, ';')) $s = rtrim(substr($s, 0, -1));
    if (str_contains($s, ';')) return 'La query non si può eseguire: qui si scrive una istruzione sola, senza punto e virgola nel mezzo.';
    if (trim($s) === '') return 'Scrivi una query nel riquadro.';
    if (!preg_match('/^\s*(\(\s*)*([A-Z_]+)/', $s, $m)) return 'La query deve cominciare con SELECT, SHOW, DESCRIBE, EXPLAIN o WITH.';
    $prima = $m[2];
    if (!in_array($prima, SQLL_PRIME, true)) return 'La query comincia con «' . $prima . '»: qui si possono usare solo SELECT, SHOW, DESCRIBE, EXPLAIN e WITH, che leggono e basta.';
    if (trim((string)$m[1]) !== '' && !in_array($prima, ['SELECT', 'WITH'], true)) return 'La query deve cominciare con SELECT, SHOW, DESCRIBE, EXPLAIN o WITH.';
    foreach (sqll_vietate() as $re => $motivo) {
        if (preg_match($re, $s, $mm)) return 'La query non si può eseguire: ' . sprintf($motivo, preg_replace('/\s+/', ' ', $mm[0])) . '. Qui si può solo guardare.';
    }
    if (preg_match('/`\s*\(/', $s)) return 'La query non si può eseguire: chiama una funzione scritta nel database (un nome fra apici inversi seguito da una parentesi).';
    return '';
}

/**
 * Il nome di una colonna fa pensare a un segreto? Per le parole lunghe basta che il nome le contenga (password, secret, segreto,
 * token, chiave, totp, apikey); le parole corte (pass, pwd, hash, key, salt, api) devono essere un pezzo intero del nome
 * ("api_key", "password_hash", "salt"), così "passi" o "capienza" restano visibili. setting_key, il nome delle impostazioni,
 * resta visibile: è il valore di quelle segrete a essere nascosto (sqll_maschera_riga).
 */
function sqll_sensibile(string $nome): bool {
    $n = strtolower($nome);
    if ($n === 'setting_key') return false;
    foreach (['password', 'passwd', 'secret', 'segret', 'token', 'chiave', 'chiavi', 'totp', 'apikey'] as $p) if (str_contains($n, $p)) return true;
    $parti = preg_split('/[^a-z0-9]+|(?<=[a-z])(?=[0-9])|(?<=[0-9])(?=[a-z])/', strtolower(preg_replace('/([a-z])([A-Z])/', '$1_$2', $nome)));
    foreach ($parti as $p) if (in_array($p, ['pass', 'pwd', 'hash', 'key', 'keys', 'salt', 'api'], true)) return true;
    return false;
}

/** Un valore che è un segreto a vista (impronta di una password, chiave privata)? */
function sqll_valore_segreto($v): bool {
    if (!is_string($v)) return false;
    return (bool)preg_match('/^\$(2[abxy]|argon2(id|i|d)|5|6)\$/', $v) || str_contains($v, '-----BEGIN');
}

/**
 * Le maschere della query intera: se la query nomina una colonna o una tabella con un nome da segreti (fuori dalle stringhe),
 * o legge i valori delle impostazioni senza il loro nome, tutte le colonne si nascondono. Così un alias ("password_hash AS x")
 * non scopre quello che il nome nascondeva. Ritorna il motivo ('' = niente da nascondere in blocco).
 */
function sqll_maschera_query(string $q, array $colonne): string {
    $errore = ''; $id = [];
    $s = sqll_scheletro($q, $errore, $id);
    if ($s === null) return '';
    preg_match_all('/[A-Za-z_][A-Za-z0-9_$]*/', $s, $m);
    $parole = array_merge($m[0], $id);
    foreach ($parole as $p) if (sqll_sensibile($p)) return 'La query nomina «' . $p . '», che contiene dati riservati: per questo tutte le colonne sono nascoste.';
    $min = array_map('strtolower', $parole);
    if (in_array('setting_value', $min, true) && !in_array('setting_key', array_map('strtolower', $colonne), true))
        return 'La query legge i valori delle impostazioni senza il loro nome (setting_key): per questo tutte le colonne sono nascoste.';
    return '';
}

/**
 * Le maschere di una riga: colonne con nomi da segreti, valori che sono impronte di password, e nelle impostazioni (setting_key)
 * il valore di quelle con un nome da segreto. $riga ha gli indici delle colonne. Ritorna la riga e quante celle ha nascosto.
 */
function sqll_maschera_riga(array $riga, array $colonne, bool $tutto): array {
    $nascoste = 0;
    $kChiave = array_search('setting_key', array_map('strtolower', $colonne), true);
    $rigaSegreta = $kChiave !== false && is_string($riga[$kChiave] ?? null) && sqll_sensibile((string)$riga[$kChiave]);
    foreach ($riga as $i => $v) {
        if ($v === null) continue;
        $nasc = $tutto || sqll_sensibile((string)($colonne[$i] ?? '')) || sqll_valore_segreto($v) || ($rigaSegreta && $i !== $kChiave);
        if ($nasc) { $riga[$i] = SQLL_MASCHERA; $nascoste++; }
    }
    return [$riga, $nascoste];
}

/** Un valore per lo schermo o per il CSV: testo, "(dati binari)" per quello che non è testo, tagliato a $max caratteri. */
function sqll_cella($v, int $max): string {
    if ($v === null) return '';
    $v = (string)$v;
    if ($v === SQLL_MASCHERA) return $v;
    if (!mb_check_encoding($v, 'UTF-8')) return '(dati binari, ' . number_format(strlen($v), 0, ',', '.') . ' byte)';
    return mb_strlen($v) > $max ? mb_substr($v, 0, $max) . '...' : $v;
}

/** L'attributo PDO delle query non bufferizzate (Pdo\Mysql su PHP 8.4, PDO::MYSQL_* prima). */
function sqll_attr_bufferizzata(): ?int {
    if (class_exists('Pdo\\Mysql') && defined('Pdo\\Mysql::ATTR_USE_BUFFERED_QUERY')) return constant('Pdo\\Mysql::ATTR_USE_BUFFERED_QUERY');
    if (defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) return constant('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY');
    return null;
}

/**
 * Esegue una query già controllata da sqll_controlla. Per ogni riga (al massimo $max) chiama $riga(array $valori, array $colonne)
 * con le maschere già messe. Ritorna ['colonne', 'righe', 'altre' (c'erano più righe), 'ms', 'errore' ('' o il motivo in
 * parole), 'nascoste' (celle nascoste), 'tutto' (il motivo delle maschere in blocco)].
 */
function sqll_esegui(string $q, int $max, callable $riga): array {
    $esito = ['colonne' => [], 'righe' => 0, 'altre' => false, 'ms' => 0.0, 'errore' => '', 'nascoste' => 0, 'tutto' => ''];
    $controllo = sqll_controlla($q);
    if ($controllo !== '') { $esito['errore'] = $controllo; return $esito; }
    $pdo = db();
    $maria = stripos((string)$pdo->query('SELECT VERSION()')->fetchColumn(), 'mariadb') !== false;
    $tempoPrima = null;
    try {
        if ($maria) { $tempoPrima = $pdo->query('SELECT @@SESSION.max_statement_time')->fetchColumn(); $pdo->exec('SET SESSION max_statement_time = ' . (SQLL_TEMPO_MS / 1000)); }
        else { $tempoPrima = $pdo->query('SELECT @@SESSION.max_execution_time')->fetchColumn(); $pdo->exec('SET SESSION MAX_EXECUTION_TIME = ' . SQLL_TEMPO_MS); }
    } catch (Throwable $e) { $tempoPrima = null; } // un server senza il limite: resta solo il limite delle righe
    $attr = sqll_attr_bufferizzata();
    $bufPrima = null;
    if ($attr !== null) { try { $bufPrima = $pdo->getAttribute($attr); $pdo->setAttribute($attr, false); } catch (Throwable $e) { $bufPrima = null; } }
    $inizio = microtime(true);
    $st = null;
    try {
        $pdo->exec('START TRANSACTION READ ONLY');
        $st = $pdo->query($q);
        $n = $st->columnCount();
        for ($i = 0; $i < $n; $i++) { $m = $st->getColumnMeta($i); $esito['colonne'][] = (string)($m['name'] ?? ('colonna ' . ($i + 1))); }
        $esito['tutto'] = sqll_maschera_query($q, $esito['colonne']);
        if ($n > 0) {
            while (($r = $st->fetch(PDO::FETCH_NUM)) !== false) {
                if ($esito['righe'] >= $max) { $esito['altre'] = true; break; }
                [$r, $nasc] = sqll_maschera_riga($r, $esito['colonne'], $esito['tutto'] !== '');
                $esito['nascoste'] += $nasc;
                $esito['righe']++;
                $riga($r, $esito['colonne']);
            }
        }
    } catch (PDOException $e) {
        $esito['errore'] = sqll_errore_chiaro($e);
    } finally {
        $esito['ms'] = round((microtime(true) - $inizio) * 1000, 1);
        if ($st) { try { $st->closeCursor(); } catch (Throwable $e) {} $st = null; }
        try { $pdo->exec('ROLLBACK'); } catch (Throwable $e) { error_log('sql in sola lettura, rollback: ' . $e->getMessage()); }
        if ($attr !== null && $bufPrima !== null) { try { $pdo->setAttribute($attr, $bufPrima); } catch (Throwable $e) {} }
        if ($tempoPrima !== null) {
            try {
                if ($maria) $pdo->exec('SET SESSION max_statement_time = ' . (float)$tempoPrima);
                else $pdo->exec('SET SESSION MAX_EXECUTION_TIME = ' . (int)$tempoPrima);
            } catch (Throwable $e) {}
        }
    }
    return $esito;
}

/** L'errore di MySQL in parole, senza percorsi del server e senza il nome del database. */
function sqll_errore_chiaro(PDOException $e): string {
    $codice = (int)($e->errorInfo[1] ?? 0);
    $msg = (string)($e->errorInfo[2] ?? $e->getMessage());
    $msg = preg_replace('~(?:[A-Za-z]:)?[\\\\/](?:[\w.\-@]+[\\\\/])+[\w.\-@]*~', '...', $msg); // percorsi
    if (defined('DB_NAME') && DB_NAME !== '') $msg = str_replace([DB_NAME . '.', '`' . DB_NAME . '`.'], '', $msg);
    $msg = mb_substr($msg, 0, 300);
    $vicino = preg_match("/near '(.{0,80})/s", $msg, $m) ? rtrim($m[1], "'") : '';
    $nome = preg_match("/'([^']{1,120})'/", $msg, $m) ? $m[1] : '';
    switch ($codice) {
        case 1064: $t = 'La query ha un errore di scrittura' . ($vicino !== '' ? ' vicino a «' . $vicino . '»' : '') . ': controlla virgole, parentesi e nomi.'; break;
        case 1146: $t = 'La tabella «' . $nome . '» non c\'è. Le tabelle del sito sono nell\'elenco qui accanto: un clic scrive la query giusta.'; break;
        case 1054: $t = 'La colonna «' . $nome . '» non c\'è in questa tabella. Per vedere le colonne: DESCRIBE seguito dal nome della tabella.'; break;
        case 1052: $t = 'La colonna «' . $nome . '» c\'è in più di una tabella: scrivi davanti il nome della tabella (per esempio u.id).'; break;
        case 3024: case 1969: case 1317: $t = 'La query ci ha messo più di ' . (SQLL_TEMPO_MS / 1000) . ' secondi ed è stata fermata. Prova a leggere meno righe (LIMIT) o a filtrare con WHERE.'; break;
        case 1792: case 1207: case 1290: case 1036: $t = 'La query vuole cambiare qualcosa: qui si può solo guardare.'; break;
        case 1044: case 1045: case 1142: case 1143: case 1227: $t = 'L\'utente del database del sito non ha il permesso di leggere questa cosa.'; break;
        case 1305: $t = 'La funzione «' . $nome . '» non c\'è.'; break;
        case 1582: case 1583: $t = 'Una funzione ha il numero sbagliato di valori fra parentesi.'; break;
        default: $t = 'Il database non ha potuto eseguire la query.';
    }
    return $t . ' (Messaggio del database' . ($codice ? ', codice ' . $codice : '') . ': ' . $msg . ')';
}

/** Le tabelle (e le viste) del sito, quelle con il prefisso: nome, righe circa, vista sì o no. */
function sqll_tabelle(): array {
    try {
        $like = str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], DB_PREFIX) . '%';
        $st = db()->prepare('SELECT TABLE_NAME AS nome, TABLE_ROWS AS righe, TABLE_TYPE AS tipo FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE ? ORDER BY TABLE_NAME');
        $st->execute([$like]);
        return array_map(fn($r) => ['nome' => (string)$r['nome'], 'righe' => $r['righe'] === null ? null : (int)$r['righe'], 'vista' => stripos((string)$r['tipo'], 'VIEW') !== false], $st->fetchAll());
    } catch (Throwable $e) {
        error_log('sql in sola lettura, tabelle: ' . $e->getMessage());
        return [];
    }
}

/** La query di partenza per una tabella dell'elenco (solo nomi dell'elenco, mai un nome scritto a mano). */
function sqll_query_tabella(string $nome): string {
    foreach (sqll_tabelle() as $t) if ($t['nome'] === $nome) return 'SELECT * FROM `' . str_replace('`', '``', $nome) . '` LIMIT 50';
    return '';
}

// ------------------------------------------------------------
// Conferma della password, limite ai tentativi, query recenti, registro
// ------------------------------------------------------------

/** La password è stata confermata da questo utente da meno di 15 minuti? */
function sqll_confermata(int $uid): bool {
    $c = $_SESSION['sql_lettura'] ?? null;
    return is_array($c) && (int)($c['utente'] ?? 0) === $uid && $uid > 0 && (int)($c['fino'] ?? 0) > time();
}

/** Minuti che restano alla conferma (0 = da rifare). */
function sqll_conferma_minuti(int $uid): int {
    return sqll_confermata($uid) ? (int)ceil(((int)$_SESSION['sql_lettura']['fino'] - time()) / 60) : 0;
}

function sqll_conferma_segna(int $uid): void { $_SESSION['sql_lettura'] = ['utente' => $uid, 'fino' => time() + SQLL_CONFERMA_SECONDI]; }
function sqll_conferma_chiudi(): void { unset($_SESSION['sql_lettura']); }

/** La chiave dei tentativi sbagliati di questo utente (tabella sicurezza_tentativi, come gli altri limiti del pannello). */
function sqll_chiave_pw(int $uid): string { return 'limite:sql-lettura-pw:' . $uid; }

/** Secondi d'attesa per le password sbagliate (0 = si può provare). Non conta: legge e basta. */
function sqll_pw_attesa(int $uid): int {
    sicurezza_schema();
    $st = db()->prepare('SELECT falliti, TIMESTAMPDIFF(SECOND, ultimo, NOW()) AS eta FROM ' . tbl('sicurezza_tentativi') . ' WHERE chiave = ?');
    $st->execute([sqll_chiave_pw($uid)]);
    $r = $st->fetch();
    if (!$r || (int)$r['falliti'] < SQLL_PW_MAX || (int)$r['eta'] >= SQLL_PW_FINESTRA) return 0;
    return max(1, SQLL_PW_FINESTRA - (int)$r['eta']);
}

/** Una password sbagliata: conta (sicurezza_limite) e, al quinto errore, manda l'avviso dei blocchi. */
function sqll_pw_sbagliata(int $uid, string $utente): void {
    if (!sicurezza_limite('sql-lettura-pw:' . $uid, SQLL_PW_MAX - 1, SQLL_PW_FINESTRA)) {
        sicurezza_log('blocco', $utente, $uid, 'database in sola lettura: ' . SQLL_PW_MAX . ' password sbagliate, pagina chiusa per ' . (SQLL_PW_FINESTRA / 60) . ' minuti');
        sicurezza_avvisa('Password sbagliata più volte nella pagina del database', 'Nella pagina Impostazioni > Database (sola lettura) la password dell\'utente "' . $utente . '" è stata sbagliata ' . SQLL_PW_MAX . ' volte: la pagina resta chiusa per ' . (SQLL_PW_FINESTRA / 60) . ' minuti. Se non eri tu, cambia la password e chiudi le sessioni aperte nella pagina Sicurezza.');
    }
}

function sqll_pw_giusta(int $uid): void { try { sicurezza_sblocca(sqll_chiave_pw($uid)); } catch (Throwable $e) {} }

/** Le ultime query di questo utente (le più nuove prima). */
function sqll_recenti(int $uid): array {
    $v = json_decode((string)get_setting('sql_lettura_recenti_' . $uid, '[]'), true);
    return is_array($v) ? array_values(array_filter($v, 'is_string')) : [];
}

/** Aggiunge una query alle recenti (in cima, senza doppioni, al massimo 10; le più lunghe di 5000 caratteri no). */
function sqll_recenti_aggiungi(int $uid, string $q): void {
    $q = trim($q);
    if ($q === '' || mb_strlen($q) > 5000 || $uid <= 0) return;
    $v = array_values(array_filter(sqll_recenti($uid), fn($x) => $x !== $q));
    array_unshift($v, $q);
    try { save_setting('sql_lettura_recenti_' . $uid, json_encode(array_slice($v, 0, SQLL_RECENTI))); } catch (Throwable $e) { error_log('sql in sola lettura, recenti: ' . $e->getMessage()); }
}

/** Una riga nel registro di Sicurezza: esito, righe, la query tagliata a 1000 caratteri (niente caratteri a 4 byte). */
function sqll_registra(string $utente, int $uid, string $esito, string $q, int $righe = -1): void {
    $q = preg_replace('/[\x{10000}-\x{10FFFF}]/u', '?', mb_substr(trim($q), 0, 1000)) ?? '';
    sicurezza_log('sql_lettura', $utente, $uid, $esito . ($righe >= 0 ? ' (' . ($righe === 1 ? '1 riga' : $righe . ' righe') . ')' : '') . ($q !== '' ? ' | ' . $q : ''));
}
