<?php
/**
 * Addon Spazi dei professionisti (3.13.0): il motore. Manuale tecnico, capitolo 101.
 *
 * Uno spazio è il posto di un professionista di una rete (un'app esterna lo crea con l'API, api/spazi.php): i suoi contatti sono
 * righe di newsletter_iscritti con proprietario_id = id dello spazio (includes/newsletter-proprietari.php del nucleo), e con
 * gli strumenti di sempre (editor a blocchi, modelli, sezioni, invii programmati, automazioni, statistiche) scrive alle sue
 * persone. Il professionista non vede il pannello: entra da un link firmato che l'app gli apre (monouso, 2 minuti) e lavora
 * nell'area /spazio/ (includes/area.php) con una sessione sua (cookie plume_spazio, 8 ore al massimo, 2 di inattività, solo per
 * quello spazio: il pannello non la accetta e lo spazio non accetta la sessione del pannello).
 *
 * Tabelle: spazi (chiave, tipo, nome, email, attivo), spazi_accessi (i link monouso, solo l'impronta), spazi_sessioni (le
 * sessioni, solo l'impronta del codice). Limiti nelle impostazioni dell'addon: spazi, contatti per spazio, email all'ora per
 * spazio (oltre il limite del sito).
 */

const SPAZI_COOKIE = 'plume_spazio';
const SPAZI_SESSIONE_MAX = 8 * 3600;
const SPAZI_SESSIONE_FERMA = 2 * 3600;
const SPAZI_ACCESSO_DURATA = 120;
const SPAZI_VAI = ['', 'nuova-email', 'modelli', 'periodiche', 'statistiche'];
const SPAZI_LIMITI = ['spazi' => 200, 'contatti' => 2000, 'ora' => 300];
/** 3.14.0: il limite di email al mese per spazio, per tutto il sito (0 = senza limite al mese, come prima). */
const SPAZI_MESE_PARTENZA = 0;
/** 3.14.0: i limiti che si scrivono per ogni spazio (vuoto = quello del sito), con il massimo. */
const SPAZI_LIMITI_SPAZIO = ['contatti' => 1000000, 'ora' => 100000, 'mese' => 10000000];
const SPAZI_DESTINATARI_MAX = 200;

function spazi_schema(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    if (get_setting('spazi_schema', '') === '1') return;
    db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('spazi') . " (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `chiave` VARCHAR(60) NOT NULL,
        `tipo` VARCHAR(60) NOT NULL DEFAULT '',
        `nome` VARCHAR(150) NOT NULL,
        `email` VARCHAR(190) NOT NULL DEFAULT '',
        `attivo` TINYINT(1) NOT NULL DEFAULT 1,
        `creato` DATETIME NOT NULL,
        `aggiornato` DATETIME NOT NULL,
        `ultimo_accesso` DATETIME DEFAULT NULL,
        PRIMARY KEY (`id`), UNIQUE KEY `chiave` (`chiave`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
    db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('spazi_accessi') . " (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `spazio_id` INT UNSIGNED NOT NULL,
        `impronta` CHAR(64) NOT NULL,
        `vai` VARCHAR(20) NOT NULL DEFAULT '',
        `destinatari` TEXT NULL,
        `creato` DATETIME NOT NULL,
        `scade` DATETIME NOT NULL,
        `usato` DATETIME DEFAULT NULL,
        PRIMARY KEY (`id`), UNIQUE KEY `impronta` (`impronta`), KEY `scade` (`scade`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
    db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('spazi_sessioni') . " (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `spazio_id` INT UNSIGNED NOT NULL,
        `impronta` CHAR(64) NOT NULL,
        `gettone` CHAR(64) NOT NULL,
        `creato` DATETIME NOT NULL,
        `ultimo` DATETIME NOT NULL,
        `chiusa` DATETIME DEFAULT NULL,
        `flash` TEXT NULL,
        PRIMARY KEY (`id`), UNIQUE KEY `impronta` (`impronta`), KEY `spazio` (`spazio_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
    save_setting('spazi_schema', '1');
}

/** 3.14.0: i limiti di ogni spazio (NULL = quello del sito). Si aggiungono una volta sola. */
function spazi_schema_3140(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    spazi_schema();
    if (get_setting('spazi_schema_3140', '') === '1') return;
    $t = tbl('spazi');
    $col = db()->query('SHOW COLUMNS FROM ' . $t)->fetchAll(PDO::FETCH_COLUMN);
    foreach (['lim_contatti', 'lim_ora', 'lim_mese'] as $c) if (!in_array($c, $col, true)) db()->exec("ALTER TABLE $t ADD COLUMN `$c` INT UNSIGNED DEFAULT NULL");
    save_setting('spazi_schema_3140', '1');
}

/** Accensione dell'addon: tabelle e colonne del nucleo. Ritorna [ok, messaggio]. */
function spazi_installa(): array {
    try {
        spazi_schema_3140();
        if (function_exists('nl_prop_schema')) nl_prop_schema();
        return [true, ''];
    } catch (Throwable $e) {
        error_log('spazi: installa: ' . $e->getMessage());
        return [false, 'Non sono riuscito a creare le tabelle degli spazi: ' . $e->getMessage()];
    }
}

/** I limiti (impostazioni dell'addon), con i valori di partenza. */
function spazi_limiti(): array {
    $l = SPAZI_LIMITI;
    foreach ($l as $k => $v) {
        $x = (int)get_setting('spazi_limite_' . $k, (string)$v);
        $l[$k] = $x > 0 ? $x : $v;
    }
    $l['mese'] = max(0, (int)get_setting('spazi_limite_mese', (string)SPAZI_MESE_PARTENZA)); // 3.14.0: 0 = senza limite al mese
    return $l;
}

function spazi_limiti_salva(array $p): string {
    $max = ['spazi' => 10000, 'contatti' => 1000000, 'ora' => 100000];
    $nuovi = [];
    foreach (SPAZI_LIMITI as $k => $v) {
        $x = is_scalar($p[$k] ?? null) && ctype_digit((string)$p[$k]) ? (int)$p[$k] : 0;
        if ($x < 1 || $x > $max[$k]) return 'Scrivi un numero intero fra 1 e ' . number_format($max[$k], 0, ',', '.') . ' per ogni limite.';
        $nuovi[$k] = $x;
    }
    // 3.14.0: al mese, 0 vuol dire senza limite.
    $m = is_scalar($p['mese'] ?? null) ? trim((string)$p['mese']) : '0';
    if ($m === '') $m = '0';
    if (!ctype_digit($m) || strlen($m) > 9 || (int)$m > SPAZI_LIMITI_SPAZIO['mese']) return 'Le email al mese per spazio sono un numero intero fra 0 (senza limite) e ' . number_format(SPAZI_LIMITI_SPAZIO['mese'], 0, ',', '.') . '.';
    $nuovi['mese'] = (int)$m;
    foreach ($nuovi as $k => $x) save_setting('spazi_limite_' . $k, (string)$x);
    return '';
}

/** 3.14.0: i limiti che valgono per uno spazio: i suoi, dove li ha scritti, altrimenti quelli del sito. ['contatti', 'ora', 'mese'] (mese 0 = senza). */
function spazi_limiti_di(array|int $s): array {
    spazi_schema_3140();
    if (is_int($s)) $s = spazio($s) ?? [];
    $sito = spazi_limiti();
    $out = [];
    foreach (['contatti', 'ora', 'mese'] as $k) $out[$k] = isset($s['lim_' . $k]) && $s['lim_' . $k] !== null ? (int)$s['lim_' . $k] : $sito[$k];
    return $out;
}

/** 3.14.0: salva i limiti di uno spazio dal pannello: campi vuoti = quelli del sito. Ritorna '' o il messaggio. */
function spazi_limiti_spazio_salva(int $id, array $p): string {
    spazi_schema_3140();
    if (!spazio($id)) return 'Spazio non trovato.';
    $val = [];
    foreach (SPAZI_LIMITI_SPAZIO as $k => $max) {
        $v = is_scalar($p[$k] ?? null) ? trim((string)$p[$k]) : '';
        if ($v === '') { $val[$k] = null; continue; }
        if (!ctype_digit($v) || strlen($v) > 9 || (int)$v > $max || ($k !== 'mese' && (int)$v < 1)) return 'Per ogni limite scrivi un numero intero (al mese anche 0, per nessun limite), oppure lascialo vuoto per usare quello del sito.';
        $val[$k] = (int)$v;
    }
    db()->prepare('UPDATE ' . tbl('spazi') . ' SET lim_contatti = ?, lim_ora = ?, lim_mese = ?, aggiornato = NOW() WHERE id = ?')->execute([$val['contatti'], $val['ora'], $val['mese'], $id]);
    if (function_exists('nl_prop_resto_azzera')) nl_prop_resto_azzera();
    return '';
}

// ------------------------------------------------------------ Gli spazi

function spazio(int $id): ?array {
    if ($id <= 0) return null;
    spazi_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('spazi') . ' WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function spazio_da_chiave(string $k): ?array {
    if (!preg_match('/^[a-z0-9._-]{1,60}$/', $k)) return null;
    spazi_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('spazi') . ' WHERE chiave = ?');
    $st->execute([$k]);
    return $st->fetch() ?: null;
}

/** Il nome dello spazio da mostrare (con le emoji di nuovo come caratteri veri: nel database sono entità). */
function spazio_nome(array $s): string {
    return newsletter_4byte_fuori((string)$s['nome']);
}

/** Tutti gli spazi con i loro numeri: contatti, email partite nel mese, ultimo accesso. */
function spazi_tutti(): array {
    spazi_schema_3140();
    $is = tbl('newsletter_iscritti'); $co = tbl('newsletter_coda'); $ca = tbl('newsletter_campagne');
    return db()->query('SELECT s.*, (SELECT COUNT(*) FROM ' . $is . ' i WHERE i.proprietario_id = s.id) AS contatti,
        (SELECT COUNT(*) FROM ' . $co . ' q JOIN ' . $ca . " c ON c.id = q.campagna_id WHERE c.proprietario_id = s.id AND q.stato = 'inviata' AND q.inviata_at >= DATE_FORMAT(NOW(), '%Y-%m-01')) AS mese
        FROM " . tbl('spazi') . ' s ORDER BY s.nome, s.id')->fetchAll();
}

/**
 * Crea o aggiorna uno spazio dall'API: {chiave, tipo, nome, email, attivo}. Ritorna [spazio, creato] o un messaggio d'errore.
 */
function spazio_salva(array $d): array|string {
    spazi_schema();
    $chiave = is_string($d['chiave'] ?? null) ? $d['chiave'] : '';
    if (!preg_match('/^[a-z0-9._-]{1,60}$/', $chiave)) return 'La "chiave" dello spazio va da 1 a 60 caratteri fra lettere minuscole, numeri, punto, trattino e trattino basso (per esempio "studio-faro").';
    $s = spazio_da_chiave($chiave);
    $testo = function ($v, int $max): string {
        if (!is_string($v)) return '';
        $v = trim((string)preg_replace('/[\x00-\x1F\x7F]+/u', ' ', strip_tags(mb_scrub($v, 'UTF-8'))));
        return newsletter_4byte_dentro(mb_substr(str_replace(['<', '>'], '', $v), 0, $max));
    };
    $nome = array_key_exists('nome', $d) ? $testo($d['nome'], 150) : ($s ? (string)$s['nome'] : '');
    if ($nome === '') return 'Scrivi il "nome" dello spazio: è quello che le persone vedono come mittente (per esempio "Studio Faro").';
    $tipo = array_key_exists('tipo', $d) ? $testo($d['tipo'], 60) : ($s ? (string)$s['tipo'] : '');
    $email = array_key_exists('email', $d) ? (is_string($d['email']) ? mb_strtolower(trim($d['email'])) : '') : ($s ? (string)$s['email'] : '');
    if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || preg_match('/[\r\n<>"]/', $email))) return 'L\'"email" del professionista non è valida: è quella a cui arrivano le risposte delle persone.';
    if (array_key_exists('attivo', $d) && !is_bool($d['attivo'])) return 'Il campo "attivo" è true o false.';
    $attivo = array_key_exists('attivo', $d) ? (bool)$d['attivo'] : ($s ? (bool)$s['attivo'] : true);
    $ora = date('Y-m-d H:i:s');
    if (!$s) {
        $n = (int)db()->query('SELECT COUNT(*) FROM ' . tbl('spazi'))->fetchColumn();
        if ($n >= spazi_limiti()['spazi']) return 'Il sito ha già ' . $n . ' spazi: è il massimo scelto nelle impostazioni dell\'addon (Spazi dei professionisti).';
        try {
            db()->prepare('INSERT INTO ' . tbl('spazi') . ' (chiave, tipo, nome, email, attivo, creato, aggiornato) VALUES (?,?,?,?,?,?,?)')
                ->execute([$chiave, $tipo, $nome, $email, $attivo ? 1 : 0, $ora, $ora]);
        } catch (PDOException $e) {
            if (!spazio_da_chiave($chiave)) throw $e; // due chiamate insieme: vale la prima
        }
        return [spazio_da_chiave($chiave), true];
    }
    db()->prepare('UPDATE ' . tbl('spazi') . ' SET tipo = ?, nome = ?, email = ?, attivo = ?, aggiornato = ? WHERE id = ?')->execute([$tipo, $nome, $email, $attivo ? 1 : 0, $ora, (int)$s['id']]);
    if (!$attivo) spazi_sessioni_chiudi((int)$s['id']);
    return [spazio((int)$s['id']), false];
}

/** Chiude o riapre uno spazio (pannello). Chiuso: sessioni chiuse, niente invii, i contatti restano. */
function spazio_attivo(int $id, bool $attivo): bool {
    spazi_schema();
    $st = db()->prepare('UPDATE ' . tbl('spazi') . ' SET attivo = ?, aggiornato = NOW() WHERE id = ?');
    $st->execute([$attivo ? 1 : 0, $id]);
    if (!$attivo) spazi_sessioni_chiudi($id);
    return $st->rowCount() > 0;
}

// ------------------------------------------------------------ Per il nucleo (filtri)

/** newsletter_proprietario: ['nome', 'email', 'attivo'] dello spazio $p, o null. */
function spazi_info(int $p): ?array {
    $s = spazio($p);
    return $s ? ['nome' => (string)$s['nome'], 'email' => (string)$s['email'], 'attivo' => (bool)$s['attivo'], 'chiave' => (string)$s['chiave']] : null;
}

/**
 * 3.14.0: le email partite di tutti gli spazi, in due query raggruppate: [spazio => ['ora' => ultima ora, 'mese' => dal primo del
 * mese]], campagne (coda) e automazioni (storia 'flusso_email'). $fresco: rifà il conto (altrimenti uno per richiesta).
 */
function spazi_conteggi(bool $fresco = false): array {
    static $c = null;
    if ($c !== null && !$fresco) return $c;
    $c = [];
    $da = "LEAST(DATE_FORMAT(NOW(), '%Y-%m-01'), DATE_SUB(NOW(), INTERVAL 1 HOUR))";
    $somma = function (string $sql) use (&$c) {
        foreach (db()->query($sql) as $r) {
            $p = (int)$r['p'];
            $c[$p] ??= ['ora' => 0, 'mese' => 0];
            $c[$p]['ora'] += (int)$r['ora']; $c[$p]['mese'] += (int)$r['mese'];
        }
    };
    $somma('SELECT c.proprietario_id AS p, SUM(q.inviata_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)) AS ora, SUM(q.inviata_at >= DATE_FORMAT(NOW(), \'%Y-%m-01\')) AS mese FROM '
        . tbl('newsletter_coda') . ' q JOIN ' . tbl('newsletter_campagne') . " c ON c.id = q.campagna_id WHERE c.proprietario_id > 0 AND q.stato = 'inviata' AND q.inviata_at >= $da GROUP BY c.proprietario_id");
    $somma('SELECT i.proprietario_id AS p, SUM(s.creato > DATE_SUB(NOW(), INTERVAL 1 HOUR)) AS ora, SUM(s.creato >= DATE_FORMAT(NOW(), \'%Y-%m-01\')) AS mese FROM '
        . tbl('newsletter_storia') . ' s JOIN ' . tbl('newsletter_iscritti') . " i ON i.id = s.contatto_id WHERE i.proprietario_id > 0 AND s.tipo = 'flusso_email' AND s.creato >= $da GROUP BY i.proprietario_id");
    return $c;
}

/** Quante email di uno spazio sono partite nell'ultima ora (campagne e automazioni). */
function spazi_inviate_ora(int $p): int {
    return (int)(spazi_conteggi(true)[$p]['ora'] ?? 0);
}

/** 3.14.0: quante email di uno spazio sono partite in questo mese (campagne e automazioni). */
function spazi_inviate_mese(int $p): int {
    return (int)(spazi_conteggi()[$p]['mese'] ?? 0);
}

/**
 * 3.14.0: newsletter_proprietario_resto: quante email lo spazio può mandare adesso (il minore fra quello che resta nell'ora e
 * quello che resta nel mese); 0 per uno spazio chiuso o che non c'è.
 */
function spazi_resto(int $p): int {
    $s = spazio($p);
    if (!$s || !(int)$s['attivo']) return 0;
    $l = spazi_limiti_di($s);
    $n = spazi_conteggi()[$p] ?? ['ora' => 0, 'mese' => 0];
    $r = $l['ora'] - $n['ora'];
    if ($l['mese'] > 0) $r = min($r, $l['mese'] - $n['mese']);
    return max(0, $r);
}

/** newsletter_proprietari_fermi: gli spazi che adesso non mandano (chiusi, oltre il limite all'ora o al mese). Una volta per richiesta. */
function spazi_fermi(): array {
    static $f = null;
    if ($f !== null) return $f;
    $f = [];
    try {
        spazi_schema_3140();
        foreach (db()->query('SELECT id FROM ' . tbl('spazi'))->fetchAll(PDO::FETCH_COLUMN) as $id) if (spazi_resto((int)$id) <= 0) $f[] = (int)$id;
    } catch (Throwable $e) { error_log('spazi: fermi: ' . $e->getMessage()); }
    return $f;
}

/** 3.14.0: newsletter_proprietari_chiusi: gli spazi chiusi (le loro ricorrenti aspettano la riapertura). */
function spazi_chiusi(): array {
    spazi_schema();
    return array_map('intval', db()->query('SELECT id FROM ' . tbl('spazi') . ' WHERE attivo = 0')->fetchAll(PDO::FETCH_COLUMN));
}

/** newsletter_proprietario_posti: true se lo spazio può avere un contatto in più, altrimenti il messaggio. */
function spazi_posti(int $p): bool|string {
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('newsletter_iscritti') . ' WHERE proprietario_id = ?');
    $st->execute([$p]);
    $lim = spazi_limiti_di($p)['contatti'];
    return (int)$st->fetchColumn() < $lim ? true : 'Questo spazio ha già ' . $lim . ' contatti: è il massimo scelto dal sito. Cancella quelli che non servono più, o chiedi al sito di alzare il limite.';
}

/**
 * 3.14.0: quello che lo spazio ha usato e quello che gli resta: ['contatti' => [usati, limite], 'ora' => [...], 'mese' => [...]]
 * (mese con limite 0 = senza limite).
 */
function spazi_uso(int $p): array {
    $l = spazi_limiti_di($p);
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('newsletter_iscritti') . ' WHERE proprietario_id = ?');
    $st->execute([$p]);
    $n = spazi_conteggi(true)[$p] ?? ['ora' => 0, 'mese' => 0];
    return ['contatti' => [(int)$st->fetchColumn(), $l['contatti']], 'ora' => [$n['ora'], $l['ora']], 'mese' => [$n['mese'], $l['mese']]];
}

/** 3.14.0: gli avvisi per il pannello: gli spazi arrivati a un limite. [['spazio' => riga, 'cosa' => frase]]. */
function spazi_al_limite(): array {
    $out = [];
    foreach (spazi_tutti() as $s) {
        if (!(int)$s['attivo']) continue;
        $u = spazi_uso((int)$s['id']);
        if ($u['contatti'][0] >= $u['contatti'][1]) $out[] = ['spazio' => $s, 'cosa' => 'ha raggiunto il limite dei contatti (' . $u['contatti'][1] . '): l\'altro programma riceve un rifiuto per i contatti nuovi'];
        if ($u['mese'][1] > 0 && $u['mese'][0] >= $u['mese'][1]) $out[] = ['spazio' => $s, 'cosa' => 'ha mandato le ' . $u['mese'][1] . ' email del mese: le altre aspettano il mese prossimo'];
        elseif ($u['ora'][0] >= $u['ora'][1]) $out[] = ['spazio' => $s, 'cosa' => 'ha mandato le ' . $u['ora'][1] . ' email di quest\'ora: le altre partono nell\'ora dopo'];
    }
    return $out;
}

/**
 * 3.14.0: il registro degli invii del mese ('AAAA-MM'): per ogni spazio le email partite dalle campagne, dai giri delle ricorrenti
 * e dalle automazioni, con aperture e clic delle campagne; e il totale del sito (le sue campagne e automazioni). Ritorna
 * ['spazi' => [id => [...]], 'sito' => [...], 'mese' => 'AAAA-MM'].
 */
function spazi_registro(string $mese): array {
    if (!preg_match('/^(\d{4})-(\d{2})$/', $mese, $m) || !checkdate((int)$m[2], 1, (int)$m[1])) $mese = date('Y-m');
    $da = $mese . '-01 00:00:00';
    $a = date('Y-m-d H:i:s', strtotime($da . ' +1 month'));
    $vuoto = ['campagne' => 0, 'ricorrenti' => 0, 'automazioni' => 0, 'aperte' => 0, 'clic' => 0, 'invii' => 0];
    $per = [];
    $co = tbl('newsletter_coda'); $ca = tbl('newsletter_campagne'); $ev = tbl('newsletter_eventi');
    $st = db()->prepare("SELECT c.proprietario_id AS p, (c.ricorrenza_madre > 0) AS ric, COUNT(*) AS n, COUNT(DISTINCT c.id) AS invii FROM $co q JOIN $ca c ON c.id = q.campagna_id WHERE q.stato = 'inviata' AND q.inviata_at >= ? AND q.inviata_at < ? GROUP BY c.proprietario_id, (c.ricorrenza_madre > 0)");
    $st->execute([$da, $a]);
    foreach ($st as $r) { $p = (int)$r['p']; $per[$p] ??= $vuoto; $per[$p][(int)$r['ric'] ? 'ricorrenti' : 'campagne'] += (int)$r['n']; $per[$p]['invii'] += (int)$r['invii']; }
    $st = db()->prepare("SELECT c.proprietario_id AS p, e.tipo, COUNT(DISTINCT e.campagna_id, e.iscritto_id) AS n FROM $ev e JOIN $ca c ON c.id = e.campagna_id WHERE e.tipo IN ('apertura', 'clic') AND e.campagna_id > 0 AND e.creato >= ? AND e.creato < ? GROUP BY c.proprietario_id, e.tipo");
    $st->execute([$da, $a]);
    foreach ($st as $r) { $p = (int)$r['p']; $per[$p] ??= $vuoto; $per[$p][$r['tipo'] === 'apertura' ? 'aperte' : 'clic'] += (int)$r['n']; }
    $st = db()->prepare('SELECT i.proprietario_id AS p, COUNT(*) AS n FROM ' . tbl('newsletter_storia') . ' s JOIN ' . tbl('newsletter_iscritti') . " i ON i.id = s.contatto_id WHERE s.tipo = 'flusso_email' AND s.creato >= ? AND s.creato < ? GROUP BY i.proprietario_id");
    $st->execute([$da, $a]);
    foreach ($st as $r) { $p = (int)$r['p']; $per[$p] ??= $vuoto; $per[$p]['automazioni'] += (int)$r['n']; }
    $sito = $per[0] ?? $vuoto;
    unset($per[0]);
    return ['spazi' => $per, 'sito' => $sito, 'mese' => $mese];
}

// ------------------------------------------------------------ Accesso firmato e sessione

function spazi_impronta(string $codice): string {
    return hash_hmac('sha256', $codice, defined('CMS_SEGRETO') ? (string)CMS_SEGRETO : (string)DB_NAME . '|spazi');
}

/**
 * Il link per entrare (monouso, 2 minuti). $destinatari: email già fra i contatti dello spazio (le altre si scartano). Ritorna
 * ['url' => ..., 'scartati' => [...]].
 */
function spazi_accesso_crea(array $s, string $vai, array $destinatari): array {
    spazi_schema();
    $buoni = []; $scartati = [];
    $st = db()->prepare('SELECT id FROM ' . tbl('newsletter_iscritti') . ' WHERE email = ? AND proprietario_id = ?');
    foreach (array_slice($destinatari, 0, SPAZI_DESTINATARI_MAX) as $e) {
        $e = is_string($e) ? mb_strtolower(trim($e)) : '';
        if ($e === '' || !filter_var($e, FILTER_VALIDATE_EMAIL) || strlen($e) > 190) { $scartati[] = is_string($e) ? mb_substr($e, 0, 190) : ''; continue; }
        $st->execute([$e, (int)$s['id']]);
        if ($id = (int)$st->fetchColumn()) $buoni[$id] = true; else $scartati[] = $e;
    }
    $codice = bin2hex(random_bytes(32));
    db()->prepare('INSERT INTO ' . tbl('spazi_accessi') . ' (spazio_id, impronta, vai, destinatari, creato, scade) VALUES (?, ?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ' . SPAZI_ACCESSO_DURATA . ' SECOND))')
        ->execute([(int)$s['id'], spazi_impronta($codice), $vai, json_encode(array_keys($buoni))]);
    // Pulizia: i link vecchi di un giorno.
    if (random_int(1, 20) === 1) db()->exec('DELETE FROM ' . tbl('spazi_accessi') . ' WHERE scade < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    return ['url' => spazi_origine() . spazi_url('entra/' . $codice . '/'), 'scartati' => array_values(array_filter($scartati, fn($x) => $x !== ''))];
}

/** Usa il link: una volta sola, entro la scadenza, spazio aperto. Ritorna [spazio, vai, ids dei destinatari] o null. */
function spazi_accesso_usa(string $codice): ?array {
    if (!preg_match('/^[a-f0-9]{64}$/', $codice)) return null;
    spazi_schema();
    $imp = spazi_impronta($codice);
    $st = db()->prepare('UPDATE ' . tbl('spazi_accessi') . ' SET usato = NOW() WHERE impronta = ? AND usato IS NULL AND scade > NOW()');
    $st->execute([$imp]);
    if ($st->rowCount() !== 1) return null;
    $r = db()->prepare('SELECT * FROM ' . tbl('spazi_accessi') . ' WHERE impronta = ?');
    $r->execute([$imp]);
    $a = $r->fetch();
    $s = $a ? spazio((int)$a['spazio_id']) : null;
    if (!$s || !(int)$s['attivo']) return null;
    $ids = array_values(array_filter(array_map('intval', (array)(json_decode((string)$a['destinatari'], true) ?: [])), fn($x) => $x > 0));
    return [$s, in_array($a['vai'], SPAZI_VAI, true) ? (string)$a['vai'] : '', $ids];
}

/** Apre la sessione dello spazio: il codice nel cookie, l'impronta nel database. */
function spazi_sessione_apri(array $s): void {
    $codice = bin2hex(random_bytes(32));
    db()->prepare('INSERT INTO ' . tbl('spazi_sessioni') . ' (spazio_id, impronta, gettone, creato, ultimo) VALUES (?, ?, ?, NOW(), NOW())')
        ->execute([(int)$s['id'], spazi_impronta($codice), bin2hex(random_bytes(32))]);
    db()->prepare('UPDATE ' . tbl('spazi') . ' SET ultimo_accesso = NOW() WHERE id = ?')->execute([(int)$s['id']]);
    if (random_int(1, 20) === 1) db()->exec('DELETE FROM ' . tbl('spazi_sessioni') . ' WHERE ultimo < DATE_SUB(NOW(), INTERVAL 2 DAY)');
    spazi_cookie($codice, 0);
}

function spazi_cookie(string $valore, int $scade): void {
    if (headers_sent()) return;
    setcookie(SPAZI_COOKIE, $valore, ['expires' => $scade, 'path' => spazi_url(), 'httponly' => true, 'samesite' => 'Lax', 'secure' => function_exists('sicurezza_https') && sicurezza_https()]);
}

/** La sessione di adesso: ['sessione' => riga, 'spazio' => riga] o null (con $motivo: scaduta, ferma, chiusa, spazio). */
function spazi_sessione(string &$motivo = ''): ?array {
    static $c = false;
    if ($c !== false) return $c;
    $c = null;
    $codice = is_string($_COOKIE[SPAZI_COOKIE] ?? null) ? $_COOKIE[SPAZI_COOKIE] : '';
    if (!preg_match('/^[a-f0-9]{64}$/', $codice)) return null;
    spazi_schema();
    $st = db()->prepare('SELECT *, TIMESTAMPDIFF(SECOND, creato, NOW()) AS eta, TIMESTAMPDIFF(SECOND, ultimo, NOW()) AS ferma FROM ' . tbl('spazi_sessioni') . ' WHERE impronta = ?');
    $st->execute([spazi_impronta($codice)]);
    $r = $st->fetch();
    if (!$r || $r['chiusa'] !== null) {
        // Una sessione chiusa perché lo spazio è stato chiuso lo dice (non "entra di nuovo": non si può).
        $sp = $r ? spazio((int)$r['spazio_id']) : null;
        $motivo = $r && (!$sp || !(int)$sp['attivo']) ? 'spazio' : 'chiusa';
        spazi_cookie('', 1);
        return null;
    }
    if ((int)$r['eta'] > SPAZI_SESSIONE_MAX) { $motivo = 'scaduta'; spazi_sessione_chiudi((int)$r['id']); return null; }
    if ((int)$r['ferma'] > SPAZI_SESSIONE_FERMA) { $motivo = 'ferma'; spazi_sessione_chiudi((int)$r['id']); return null; }
    $s = spazio((int)$r['spazio_id']);
    if (!$s || !(int)$s['attivo']) { $motivo = 'spazio'; spazi_sessione_chiudi((int)$r['id']); return null; }
    db()->prepare('UPDATE ' . tbl('spazi_sessioni') . ' SET ultimo = NOW() WHERE id = ?')->execute([(int)$r['id']]);
    return $c = ['sessione' => $r, 'spazio' => $s];
}

function spazi_sessione_chiudi(int $id): void {
    db()->prepare('UPDATE ' . tbl('spazi_sessioni') . ' SET chiusa = NOW() WHERE id = ? AND chiusa IS NULL')->execute([$id]);
    spazi_cookie('', 1);
}

/** Chiude tutte le sessioni di uno spazio (spazio chiuso). */
function spazi_sessioni_chiudi(int $spazio): void {
    db()->prepare('UPDATE ' . tbl('spazi_sessioni') . ' SET chiusa = NOW() WHERE spazio_id = ? AND chiusa IS NULL')->execute([$spazio]);
}

// ------------------------------------------------------------ Indirizzi

/** Il percorso dell'area (con la cartella del sito): "/spazio/", "/spazio/contatti/". */
function spazi_url(string $p = ''): string {
    return cms_sito_base() . '/spazio/' . ltrim($p, '/');
}

/** Lo schema e l'host del sito, per gli indirizzi interi (il link per entrare). */
function spazi_origine(): string {
    return (string)(preg_replace('~^(https?://[^/]+).*$~', '$1', cms_url_sito()) ?: cms_origine());
}

// ------------------------------------------------------------ Condivisi dal sito

/** Copia un modello condiviso dal sito fra i modelli dello spazio (nl_prop() già sullo spazio). Ritorna l'id o 0. */
function spazi_modello_copia(int $id): int {
    $m = nd_modello_mio($id, true);
    if (!$m || (int)($m['proprietario_id'] ?? 0) !== 0 || $m['editor'] !== 'blocchi' || !($d = nd_design((string)$m['design']))) return 0;
    $r = nd_modello_crea(newsletter_4byte_fuori((string)$m['nome']), $d, ['attivo' => 1, 'oggetto' => newsletter_4byte_fuori((string)$m['oggetto']), 'anteprima' => newsletter_4byte_fuori((string)($m['anteprima'] ?? ''))]);
    return is_int($r) ? $r : 0;
}

/** I tipi di blocco che un'automazione condivisa può avere (niente liste, attributi, webhook e azioni degli addon: sono del sito). */
const SPAZI_NODI_CONDIVISIBILI = ['innesco', 'email', 'attesa', 'evento', 'bivio', 'percento', 'tag_aggiungi', 'tag_togli', 'fine'];
/** Gli inneschi che valgono in uno spazio. */
const SPAZI_INNESCHI = ['tag', 'mano', 'inattivo', 'anniversario', 'data']; // 3.14.0: data

/** Un'automazione del sito si può condividere con gli spazi? '' se sì, altrimenti il perché. */
function spazi_flusso_condivisibile(array $f): string {
    foreach ($f['grafo']['nodi'] ?? [] as $n) {
        if (!in_array($n['tipo'], SPAZI_NODI_CONDIVISIBILI, true)) return 'ha un blocco che vale solo per il sito (liste, attributi, avvisi ad altri programmi o azioni degli addon)';
        if ($n['tipo'] === 'email' && !in_array($n['dati']['editor'] ?? 'semplice', ['semplice', 'blocchi', 'modello'], true)) return 'ha un\'email scritta in codice HTML o personale (negli spazi si usa l\'editor a blocchi)';
        if ($n['tipo'] === 'bivio' && in_array(NL_CONDIZIONI[$n['dati']['condizione'] ?? ''][1] ?? '', ['lista', 'segmento'], true)) return 'ha un bivio che guarda le liste o i segmenti del sito';
    }
    foreach ($f['inneschi'] as $x) if (!in_array($x['tipo'], SPAZI_INNESCHI, true)) return 'parte con un innesco che vale solo per il sito (iscrizione, liste, form, campagne)';
    return '';
}

/**
 * Copia un'automazione condivisa dal sito nello spazio (nl_prop() già sullo spazio): in pausa, i tag per nome (quelli che mancano
 * nascono nello spazio), le email che richiamano un modello diventano una copia del suo design. Ritorna l'id o un messaggio.
 */
function spazi_flusso_copia(int $id): int|string {
    $f = newsletter_flusso($id);
    if (!$f || (int)($f['proprietario_id'] ?? 0) !== 0 || empty($f['condiviso'])) return 'Questa automazione non è condivisa dal sito.';
    if (($perche = spazi_flusso_condivisibile($f)) !== '') return 'Questa automazione non si può usare in uno spazio: ' . $perche . '.';
    $p = nl_prop();
    $nomi = nl_prop_con(0, fn() => newsletter_tag_nomi());
    $mappa = function (array $ids) use ($nomi): array {
        $out = [];
        foreach ($ids as $t) if (isset($nomi[(int)$t]) && is_int($n = newsletter_tag_crea(html_entity_decode($nomi[(int)$t], ENT_QUOTES | ENT_HTML5, 'UTF-8')))) $out[] = $n;
        return $out;
    };
    $g = $f['grafo'];
    foreach ($g['nodi'] as &$n) {
        if (in_array($n['tipo'], ['tag_aggiungi', 'tag_togli'], true)) $n['dati']['tag'] = $mappa((array)($n['dati']['tag'] ?? []));
        if ($n['tipo'] === 'email' && ($n['dati']['editor'] ?? '') === 'modello') {
            $m = nl_prop_con(0, fn() => nd_modello_mio((int)($n['dati']['modello'] ?? 0)));
            $n['dati']['editor'] = 'blocchi';
            $n['dati']['design'] = $m && $m['editor'] === 'blocchi' ? (string)$m['design'] : nd_json(nd_senza_piede(nd_design_vuoto()));
            if (trim((string)($n['dati']['oggetto'] ?? '')) === '' && $m) $n['dati']['oggetto'] = (string)$m['oggetto'];
            unset($n['dati']['modello']);
        }
    }
    unset($n);
    $inn = [];
    foreach ($f['inneschi'] as $x) {
        if ($x['tipo'] === 'tag') $x['tag'] = $mappa((array)($x['tag'] ?? []));
        $inn[] = $x;
    }
    $ora = date('Y-m-d H:i:s');
    db()->prepare('INSERT INTO ' . tbl('newsletter_flussi') . " (nome, attivo, stato, innesco, innesco_id, inneschi, passi, tag, rientro, rientro_attesa, uscita, proprietario_id, condiviso, creato, aggiornato) VALUES (?, 0, 'in_pausa', ?, ?, ?, ?, '', ?, ?, ?, ?, 0, ?, ?)")
        ->execute([mb_substr((string)$f['nome'], 0, 100), $inn[0]['tipo'] ?? 'mano', (int)($inn[0]['id'] ?? 0), json_encode($inn), json_encode($g, JSON_UNESCAPED_UNICODE), (int)$f['rientro'], (int)$f['rientro_attesa'], json_encode(['disiscritto' => true, 'segmento' => 0, 'risponde' => false]), $p, $ora, $ora]);
    return (int)db()->lastInsertId();
}
