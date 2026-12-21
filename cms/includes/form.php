<?php
/**
 * Form costruiti dal pannello: campi a scelta, consenso, lista newsletter in cui finire, avviso via email,
 * messaggio di ringraziamento. Si mettono nelle pagine con il widget Modulo dell'editor visuale,
 * e arrivano dallo stesso ingresso dei moduli fissi (api/modulo.php, con "modulo=form:ID").
 *
 *   <prefisso>moduli         la definizione: nome, slug, campi (JSON), cosa succede dopo
 *   <prefisso>moduli_invii   ogni compilazione, con i dati in JSON
 */

require_once __DIR__ . '/moduli.php';
require_once __DIR__ . '/newsletter.php';
require_once __DIR__ . '/sicurezza-html.php'; // 2.2: sicurezza_url_pulito() per il link del pulsante Continua
require_once __DIR__ . '/form-brevo.php'; // 2.16.0: tipi, cinque passi, attributi, conferme, pagina ospitata, codici, QR

const FORM_PAGINA_GRAZIE = '/grazie/';
const FORM_TIPI_CAMPO = ['testo' => 'Testo breve', 'email' => 'Email', 'telefono' => 'Telefono', 'testolungo' => 'Testo lungo', 'scelta' => 'Scelta singola (menu)', 'multiscelta' => 'Scelta multipla (caselle)', 'spunta' => 'Casella da spuntare', 'data' => 'Data', 'numero' => 'Numero', 'ora' => 'Ora', 'file' => 'File da allegare',
    // 2.16.0 (includes/form-brevo.php): i blocchi dei form della newsletter
    'liste' => 'Iscrizione a più liste', 'gruppi' => 'Gruppi di consenso', 'tracciamento' => 'Consenso al tracciamento'];
/**
 * 2.1: i file che un campo File può accettare. Solo tipi che non si eseguono: etichetta, tipo MIME con cui si allega, tipi
 * MIME ammessi dal contenuto. Si controlla anche come comincia il file (form_file_controlla): un .php rinominato .pdf non passa.
 */
const FORM_FILE_TIPI = [
    'pdf' => ['PDF', 'application/pdf', ['application/pdf']],
    'jpg' => ['JPG', 'image/jpeg', ['image/jpeg']],
    'png' => ['PNG', 'image/png', ['image/png']],
    'webp' => ['WebP', 'image/webp', ['image/webp']],
    'docx' => ['Word (docx)', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream']],
    'xlsx' => ['Excel (xlsx)', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream']],
    'odt' => ['OpenDocument (odt)', 'application/vnd.oasis.opendocument.text', ['application/vnd.oasis.opendocument.text', 'application/zip', 'application/octet-stream']],
    'txt' => ['Testo (txt)', 'text/plain', ['text/plain']],
];
const FORM_FILE_PESO_MAX = 10;        // MB: il massimo che si può scegliere per un campo
const FORM_FILE_ALLEGA_MAX = 4194304; // fino a 4 MB in tutto, i file vanno anche allegati all'email di avviso
// Nomi che il modulo usa già per sé: un campo non può chiamarsi così.
const FORM_NOMI_RISERVATI = ['modulo', 'pagina', 'captcha', 'privacy', 'sito_web', '_csrf', 'popup', 'newsletter', 'f', 'ospitata', 'semplice', 'domanda', 'domanda_risposta', 'pi', 'pt'];

function form_schema(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    $tabelle = [
        'moduli' => 'CREATE TABLE IF NOT EXISTS ' . tbl('moduli') . " (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `nome` VARCHAR(100) NOT NULL,
            `slug` VARCHAR(100) NOT NULL,
            `titolo` VARCHAR(255) NOT NULL DEFAULT '',
            `intro` TEXT,
            `campi` MEDIUMTEXT,
            `pulsante` VARCHAR(100) NOT NULL DEFAULT 'Invia',
            `consenso` VARCHAR(500) NOT NULL DEFAULT '',
            `lista_id` INT(11) NOT NULL DEFAULT 0,
            `lista_conferma` TINYINT(1) NOT NULL DEFAULT 1,
            `avviso` TINYINT(1) NOT NULL DEFAULT 1,
            `avviso_a` VARCHAR(500) NOT NULL DEFAULT '',
            `omaggio` VARCHAR(130) NOT NULL DEFAULT '',
            `conferma_email` TEXT,
            `grazie_titolo` VARCHAR(255) NOT NULL DEFAULT 'Grazie, ricevuto.',
            `grazie_testo` TEXT,
            `grazie_link` VARCHAR(500) NOT NULL DEFAULT '',
            `attivo` TINYINT(1) NOT NULL DEFAULT 1,
            `creato` DATETIME NOT NULL,
            `aggiornato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `slug` (`slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8",
        'moduli_invii' => 'CREATE TABLE IF NOT EXISTS ' . tbl('moduli_invii') . " (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `modulo_id` INT(11) NOT NULL,
            `email` VARCHAR(190) NOT NULL DEFAULT '',
            `nome` VARCHAR(200) NOT NULL DEFAULT '',
            `dati` MEDIUMTEXT,
            `pagina` VARCHAR(190) NOT NULL DEFAULT '',
            `ip` VARCHAR(45) NOT NULL DEFAULT '',
            `letto` TINYINT(1) NOT NULL DEFAULT 0,
            `allegati` TEXT,
            `creato` DATETIME NOT NULL,
            `aggiornato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), KEY `modulo` (`modulo_id`, `id`), KEY `ip` (`ip`, `aggiornato`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8",
    ];
    $impronta = md5(serialize($tabelle) . DB_NAME);
    if (get_setting('form_schema_impronta', '') !== $impronta) {
        foreach ($tabelle as $sql) db()->exec($sql);
        // 1.9.0: a chi va l'avviso di ogni form. Le tabelle nate prima non hanno la colonna.
        $col = db()->query('SHOW COLUMNS FROM ' . tbl('moduli'))->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('avviso_a', $col, true)) db()->exec('ALTER TABLE ' . tbl('moduli') . " ADD COLUMN `avviso_a` VARCHAR(500) NOT NULL DEFAULT '' AFTER `avviso`");
        // 2.0.0: il file riservato che il form dà dopo la conferma dell'email.
        if (!in_array('omaggio', $col, true)) db()->exec('ALTER TABLE ' . tbl('moduli') . " ADD COLUMN `omaggio` VARCHAR(130) NOT NULL DEFAULT '' AFTER `avviso_a`");
        // 2.7.0: le parti dell'email di conferma scritte per questo form (JSON, includes/newsletter-email.php). NULL = nessuna.
        if (!in_array('conferma_email', $col, true)) db()->exec('ALTER TABLE ' . tbl('moduli') . ' ADD COLUMN `conferma_email` TEXT AFTER `omaggio`');
        // 2.1: i file arrivati con i campi File (campo, nome, file salvato, peso, tipo), in JSON.
        $colI = db()->query('SHOW COLUMNS FROM ' . tbl('moduli_invii'))->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('allegati', $colI, true)) db()->exec('ALTER TABLE ' . tbl('moduli_invii') . ' ADD COLUMN `allegati` TEXT AFTER `letto`');
        save_setting('form_schema_impronta', $impronta);
    }
    if (function_exists('fb_schema')) fb_schema(); // 2.16.0: tipo, conferma, liste, messaggi... (includes/form-brevo.php)
}

/** I form, attivi e no. */
function form_tutti(): array {
    form_schema();
    return array_map('form_4byte_fuori', db()->query('SELECT m.*, (SELECT COUNT(*) FROM ' . tbl('moduli_invii') . ' i WHERE i.modulo_id = m.id) AS invii, (SELECT COUNT(*) FROM ' . tbl('moduli_invii') . ' i WHERE i.modulo_id = m.id AND i.letto = 0) AS nuovi FROM ' . tbl('moduli') . ' m ORDER BY m.nome')->fetchAll());
}

/**
 * Audit 2026-11: le emoji (caratteri a 4 byte) nei testi del form. La tabella dei form è a 3 byte: salvate così com'erano,
 * MySQL rifiutava tutto il form ("SQLSTATE[HY000]: General error: 3988", e il form non si salvava). Si salvano come entità
 * (&#x1F389;) e tornano emoji quando si leggono; nei campi (JSON) diventano \uXXXX, che json_decode rimette a posto.
 */
const FORM_TESTI = ['nome', 'titolo', 'intro', 'pulsante', 'consenso', 'grazie_titolo', 'grazie_testo'];
function form_4byte_fuori(array $m): array {
    foreach (FORM_TESTI as $k) if (isset($m[$k]) && is_string($m[$k])) $m[$k] = newsletter_4byte_fuori($m[$k]);
    return $m;
}
function form_json_3byte(array $campi): string {
    return (string)preg_replace_callback('/[\x{10000}-\x{10FFFF}]/u', fn($x) => substr((string)json_encode($x[0]), 1, -1), (string)json_encode($campi, JSON_UNESCAPED_UNICODE));
}

function form_leggi(int $id): ?array {
    form_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('moduli') . ' WHERE id = ?');
    $st->execute([$id]);
    $m = $st->fetch() ?: null;
    if ($m) {
        $m['campi'] = form_campi_validi(json_decode((string)$m['campi'], true) ?: []);
        foreach (['intro', 'grazie_testo', 'titolo', 'consenso', 'grazie_titolo', 'grazie_link', 'pulsante', 'avviso_a', 'omaggio'] as $k) $m[$k] = (string)($m[$k] ?? '');
        $m['conferma_email'] = nl_email_da_json((string)($m['conferma_email'] ?? '')); // 2.7.0: le parti, con le emoji
        $m = form_4byte_fuori($m);
        $m = form_nuove_colonne($m); // 2.16.0
    }
    return $m;
}

/** 2.16.0: le colonne nuove di un form, con i valori di partenza se mancano (un form letto prima di fb_schema). */
function form_nuove_colonne(array $m): array {
    $m['tipo'] = isset(FORM_TIPI[$m['tipo'] ?? '']) ? $m['tipo'] : ((int)($m['lista_id'] ?? 0) > 0 ? 'iscrizione' : 'generico');
    $m['conferma'] = isset(FORM_CONFERME[$m['conferma'] ?? '']) ? $m['conferma'] : (!empty($m['lista_conferma']) ? 'doppia' : 'nessuna');
    $m['liste'] = array_values(array_filter(array_map('intval', is_array($m['liste'] ?? null) ? $m['liste'] : explode(',', (string)($m['liste'] ?? '')))));
    foreach (['doi_modello_id', 'aggiorna_esistenti', 'gdpr', 'popup_id', 'grazie_nuova'] as $k) $m[$k] = (int)($m[$k] ?? 0);
    foreach (['doi_url', 'dopo_url', 'messaggi'] as $k) $m[$k] = (string)($m[$k] ?? '');
    $m['gdpr_testo'] = newsletter_4byte_fuori((string)($m['gdpr_testo'] ?? ''));
    $m['dopo_invio'] = isset(FORM_DOPO[$m['dopo_invio'] ?? '']) ? $m['dopo_invio'] : 'pagina';
    return $m;
}

/** Le opzioni di una scelta: una per riga, oppure separate da virgola quando stanno su una riga sola. */
function form_opzioni(mixed $o): array {
    if (is_array($o)) $righe = array_map('strval', $o);
    else {
        $o = (string)$o;
        $righe = preg_match('/\R/', $o) ? preg_split('/\R/', $o) : explode(',', $o);
    }
    $out = [];
    foreach ($righe as $r) {
        $r = mb_substr(trim($r), 0, 150);
        if ($r !== '' && !in_array($r, $out, true)) $out[] = $r;
    }
    return array_slice($out, 0, 100);
}

/** I campi ripuliti: nome come chiave, tipo conosciuto, opzioni per le scelte. */
function form_campi_validi($campi): array {
    $out = []; $visti = []; $etichette = []; $attrUsati = [];
    // 2.16.0: gli attributi che i campi possono riempire, le liste e i gruppi che si possono offrire.
    $attrTutti = function_exists('fb_attributi_campi') ? fb_attributi_campi() : [];
    $listeOk = null; $gruppiOk = null;
    foreach ((array)$campi as $c) {
        if (!is_array($c)) continue;
        $etichetta = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($c['etichetta'] ?? ''))), 0, 150);
        if ($etichetta === '') continue;
        $tipo = is_string($c['tipo'] ?? null) && isset(FORM_TIPI_CAMPO[$c['tipo']]) ? $c['tipo'] : 'testo';
        // Il nome tecnico: quello che arriva, oppure dall'etichetta senza accenti. Mai due uguali.
        $nome = preg_replace('/[^a-z0-9_]+/', '_', strtolower(trim((string)($c['nome'] ?? ''))));
        if (trim((string)$nome, '_') === '') {
            $ascii = (function_exists('cms_ascii') ? cms_ascii($etichetta) : @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $etichetta));
            $nome = preg_replace('/[^a-z0-9]+/', '_', strtolower($ascii !== false ? $ascii : $etichetta));
        }
        $nome = mb_substr(trim((string)$nome, '_'), 0, 40) ?: 'campo';
        if (in_array($nome, FORM_NOMI_RISERVATI, true) || ctype_digit($nome)) $nome = 'campo_' . $nome;
        $base = $nome; $k = 2;
        while (isset($visti[$nome])) $nome = $base . '_' . $k++;
        $visti[$nome] = true;
        // Due campi con la stessa etichetta: la seconda si distingue, così nei dati non si coprono.
        $et = $etichetta; $k = 2;
        while (isset($etichette[mb_strtolower($et)])) $et = $etichetta . ' (' . $k++ . ')';
        $etichette[mb_strtolower($et)] = true;
        $riga = [
            'nome' => $nome, 'etichetta' => $et, 'tipo' => $tipo,
            'obbligatorio' => !empty($c['obbligatorio']) && $c['obbligatorio'] !== 'false',
            'segnaposto' => mb_substr(trim((string)($c['segnaposto'] ?? '')), 0, 150),
            'opzioni' => in_array($tipo, ['scelta', 'multiscelta'], true) ? form_opzioni($c['opzioni'] ?? '') : [],
            'meta' => in_array($tipo, ['testo', 'email', 'telefono'], true) && in_array($c['meta'] ?? '', ['nome', 'cognome', 'email', 'cellulare'], true) ? $c['meta'] : '',
        ] + ($tipo === 'file' ? form_file_regole($c) : []);
        // 2.16.0: l'attributo del contatto che il campo riempie. I campi di prima "è il nome / il cognome / l'email" puntano
        // a NOME, COGNOME, EMAIL; un attributo che non va con il tipo del campo (o già preso da un altro campo) si scarta.
        $at = strtoupper(trim((string)($c['attributo'] ?? '')));
        if ($at === '' && $riga['meta'] !== '') $at = ['nome' => 'NOME', 'cognome' => 'COGNOME', 'email' => 'EMAIL', 'cellulare' => ''][$riga['meta']];
        $a = $at !== '' && !isset($attrUsati[$at]) ? ($attrTutti[$at] ?? null) : null;
        if ($a && !fb_attributo_compatibile($a, $tipo)) $a = null;
        $riga['attributo'] = $a ? $at : '';
        if ($a) {
            $attrUsati[$at] = true;
            if (in_array($a['tipo'], ['category', 'multiple-choice'], true)) $riga['opzioni'] = fb_opzioni_attributo($a);
            if ($riga['meta'] === '' && in_array($at, ['NOME', 'COGNOME'], true) && $tipo === 'testo') $riga['meta'] = strtolower($at);
        }
        if ($tipo === 'liste') {
            $listeOk ??= array_map('intval', array_column(newsletter_liste(), 'id'));
            $riga['liste'] = array_values(array_unique(array_intersect(array_map('intval', (array)($c['liste'] ?? [])), $listeOk)));
        }
        if ($tipo === 'gruppi') {
            $gruppiOk ??= function_exists('nl_gruppi') ? array_keys(nl_gruppi()) : [];
            $riga['gruppi'] = array_values(array_unique(array_intersect(array_map('intval', (array)($c['gruppi'] ?? [])), $gruppiOk)));
        }
        if ($tipo === 'tracciamento') $riga['obbligatorio'] = false; // un consenso non si chiede per forza
        $out[] = $riga;
    }
    return $out;
}

/** 2.1: le regole di un campo File: le estensioni scelte (fra FORM_FILE_TIPI) e il peso massimo in MB. */
function form_file_regole(array $c): array {
    $est = array_values(array_intersect(array_keys(FORM_FILE_TIPI), array_map(fn($x) => strtolower(trim((string)$x)), (array)($c['estensioni'] ?? []))));
    return ['estensioni' => $est ?: ['pdf', 'jpg', 'png'], 'peso' => max(1, min(FORM_FILE_PESO_MAX, (int)($c['peso'] ?? 5) ?: 5))];
}

/** Il peso che il server accetta davvero (il minore fra upload_max_filesize e post_max_size), in byte. */
function form_file_limite_server(): int {
    $b = function (string $v): int { $v = trim($v); $n = (int)$v; return match (strtolower(substr($v, -1))) { 'g' => $n << 30, 'm' => $n << 20, 'k' => $n << 10, default => $n }; };
    $l = array_filter([$b((string)ini_get('upload_max_filesize')), $b((string)ini_get('post_max_size'))], fn($x) => $x > 0);
    return $l ? min($l) : PHP_INT_MAX;
}

/** Il peso massimo di un campo File, in byte: quello scelto, ma mai più di quello del server. */
function form_file_peso(array $c): int {
    return min(((int)($c['peso'] ?? 5) ?: 5) << 20, form_file_limite_server());
}

/** La cartella dei file arrivati con i form: dentro quella dei file riservati, mai pubblica (.htaccess che nega tutto). */
function form_file_dir(): string {
    require_once __DIR__ . '/scaricabili.php';
    $d = scaricabili_dir_riservati() . '/form';
    if (!is_dir($d)) @mkdir($d, 0755, true);
    if (!is_file($d . '/.htaccess')) @file_put_contents($d . '/.htaccess', "# File arrivati con i form di plumeCMS: si scaricano solo dal pannello.\nRequire all denied\n<IfModule !mod_authz_core.c>\n  Deny from all\n</IfModule>\nOptions -Indexes\n");
    if (!is_file($d . '/index.html')) @file_put_contents($d . '/index.html', '');
    return $d;
}

/**
 * Controlla un file caricato con il contenuto vero, non solo con il nome: estensione fra quelle del campo, inizio del file
 * come quello del suo tipo (PDF, JPEG, PNG, WebP, zip di Office con le sue parti, testo UTF-8), tipo MIME letto dal
 * contenuto, nessun codice dentro (&lt;?php, &lt;script). Ritorna [estensione, tipo MIME] oppure null.
 */
function form_file_controlla(string $percorso, string $nome, array $estensioni): ?array {
    $est = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
    if ($est === 'jpeg') $est = 'jpg';
    if (!in_array($est, $estensioni, true) || !isset(FORM_FILE_TIPI[$est]) || !is_file($percorso) || filesize($percorso) === 0) return null;
    $testa = (string)@file_get_contents($percorso, false, null, 0, 64);
    $ok = match ($est) {
        'pdf' => str_starts_with($testa, '%PDF-'),
        'jpg' => str_starts_with($testa, "\xFF\xD8\xFF") && @getimagesize($percorso) !== false,
        'png' => str_starts_with($testa, "\x89PNG\r\n\x1A\n") && @getimagesize($percorso) !== false,
        'webp' => str_starts_with($testa, 'RIFF') && substr($testa, 8, 4) === 'WEBP',
        'docx', 'xlsx', 'odt' => str_starts_with($testa, "PK\x03\x04") && form_file_office($percorso, $est),
        'txt' => form_file_testo($percorso),
        default => false,
    };
    if (!$ok) return null;
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $fi ? (string)finfo_file($fi, $percorso) : '';
        if ($mime !== '' && !in_array($mime, FORM_FILE_TIPI[$est][2], true)) return null;
    }
    // Niente codice dentro: un'immagine o un testo con <?php o <script non entra (come media_ha_codice per i Media).
    $h = @fopen($percorso, 'rb');
    if (!$h) return null;
    $coda = '';
    while (!feof($h)) {
        $pezzo = $coda . (string)fread($h, 1048576);
        if (preg_match('/<\?(php|=)|<script\b/i', $pezzo)) { fclose($h); return null; }
        $coda = substr($pezzo, -16);
    }
    fclose($h);
    return [$est, FORM_FILE_TIPI[$est][1]];
}

function form_file_testo(string $percorso): bool {
    $t = (string)@file_get_contents($percorso, false, null, 0, 2097152);
    return $t !== '' && mb_check_encoding($t, 'UTF-8') && !str_contains($t, "\0");
}

/** Un docx, xlsx o odt è uno zip con dentro le parti del suo tipo e nessun programma (senza ZipArchive basta l'inizio PK). */
function form_file_office(string $percorso, string $est): bool {
    if (!class_exists('ZipArchive')) return true;
    $z = new ZipArchive();
    if ($z->open($percorso) !== true) return false;
    $ok = match ($est) {
        'docx' => $z->locateName('word/document.xml') !== false,
        'xlsx' => $z->locateName('xl/workbook.xml') !== false,
        'odt' => $z->getFromName('mimetype') === 'application/vnd.oasis.opendocument.text',
        default => false,
    };
    for ($i = 0; $ok && $i < $z->numFiles; $i++) {
        if (preg_match('/\.(php\d?|phtml|phar|exe|js|sh|bat|cmd|vbs|jar)$/i', (string)$z->getNameIndex($i))) $ok = false;
    }
    $z->close();
    return $ok;
}

/** I file di un invio (colonna allegati), solo con nomi salvati validi. */
function form_allegati(array $invio): array {
    $a = json_decode((string)($invio['allegati'] ?? ''), true);
    return is_array($a) ? array_values(array_filter($a, fn($x) => is_array($x) && preg_match('/^[a-f0-9]{32}\.[a-z]{3,4}$/', (string)($x['file'] ?? '')))) : [];
}

/** Toglie dal disco i file degli invii con questi id (da chiamare prima di cancellare gli invii). */
function form_allegati_cancella(array $ids): void {
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) return;
    form_schema();
    $st = db()->prepare('SELECT allegati FROM ' . tbl('moduli_invii') . ' WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
    $st->execute($ids);
    $d = form_file_dir();
    foreach ($st->fetchAll() as $r) foreach (form_allegati($r) as $a) @unlink($d . '/' . $a['file']);
}

/**
 * Toglie i file che nessun invio cita più: un invio cancellato altrove, per esempio da "Cancella dati" della newsletter
 * (che cancella gli invii con l'email della persona). Un file di meno di un minuto si lascia: può essere di un invio in corso.
 */
function form_file_orfani(): int {
    form_schema();
    $usati = [];
    foreach (db()->query('SELECT allegati FROM ' . tbl('moduli_invii') . " WHERE allegati IS NOT NULL AND allegati <> ''")->fetchAll() as $r) foreach (form_allegati($r) as $a) $usati[$a['file']] = true;
    $n = 0;
    foreach (glob(form_file_dir() . '/*') ?: [] as $f) {
        $b = basename($f);
        if (!preg_match('/^[a-f0-9]{32}\.[a-z]{3,4}$/', $b) || isset($usati[$b]) || @filemtime($f) > time() - 60) continue;
        if (@unlink($f)) $n++;
    }
    return $n;
}

/**
 * Gli indirizzi a cui va l'avviso di un form (1.9.0): separati da virgole, punti e virgola, spazi o a capo, al massimo
 * FORM_AVVISO_MAX, senza doppioni. Un indirizzo sbagliato ferma il salvataggio e si dice quale.
 */
const FORM_AVVISO_MAX = 5;
function form_avviso_indirizzi(mixed $testo): array {
    $out = [];
    foreach (preg_split('/[\s,;]+/', is_scalar($testo) ? (string)$testo : '', -1, PREG_SPLIT_NO_EMPTY) as $e) {
        if (!filter_var($e, FILTER_VALIDATE_EMAIL) || mb_strlen($e) > 190) throw new RuntimeException("«{$e}» non è un indirizzo email valido (Dopo l'invio, Manda l'avviso a).");
        $out[strtolower($e)] = $e;
    }
    if (count($out) > FORM_AVVISO_MAX) throw new RuntimeException("L'avviso va al massimo a " . FORM_AVVISO_MAX . ' indirizzi.');
    return array_values($out);
}

/** A chi parte l'avviso di questo form: i suoi indirizzi, oppure quello degli avvisi del sito (Impostazioni). */
function form_avviso_destinatari(array $m): array {
    try { $a = form_avviso_indirizzi($m['avviso_a'] ?? ''); } catch (RuntimeException $e) { $a = []; }
    if (!$a && posta_notifica_email() !== '') $a = [posta_notifica_email()];
    return $a;
}

function form_salva(int $id, array $d): int {
    form_schema();
    $nome = mb_substr(trim((string)($d['nome'] ?? '')), 0, 100);
    if ($nome === '') throw new RuntimeException('Il form ha bisogno di un nome.');
    $slug = preg_replace('/[^a-z0-9-]+/', '-', strtolower((function_exists('cms_ascii') ? cms_ascii((string)(($d['slug'] ?? '') ?: $nome)) : iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string)(($d['slug'] ?? '') ?: $nome))) ?: $nome));
    $slug = mb_substr(trim($slug, '-'), 0, 100) ?: 'form';
    $c = db()->prepare('SELECT COUNT(*) FROM ' . tbl('moduli') . ' WHERE slug = ? AND id <> ?');
    $c->execute([$slug, $id]);
    if ($c->fetchColumn()) throw new RuntimeException("C'è già un form con il nome breve «{$slug}».");
    $campi = form_campi_validi(is_string($d['campi'] ?? null) ? json_decode($d['campi'], true) : ($d['campi'] ?? []));
    if (!$campi) throw new RuntimeException('Aggiungi almeno un campo, con la sua etichetta.');
    foreach ($campi as $c) if (in_array($c['tipo'], ['scelta', 'multiscelta'], true) && !$c['opzioni']) throw new RuntimeException('Il campo «' . $c['etichetta'] . '» è una scelta: scrivi le opzioni tra cui scegliere.');
    $emails = array_filter($campi, fn($x) => $x['tipo'] === 'email');
    $v = [
        'nome' => $nome, 'slug' => $slug, 'titolo' => mb_substr(trim((string)($d['titolo'] ?? '')), 0, 255), 'intro' => trim((string)($d['intro'] ?? '')),
        'campi' => form_json_3byte($campi), 'pulsante' => mb_substr(trim((string)($d['pulsante'] ?? '')), 0, 100) ?: 'Invia',
        'consenso' => mb_substr(trim((string)($d['consenso'] ?? '')), 0, 500), 'lista_id' => (int)($d['lista_id'] ?? 0),
        'lista_conferma' => !empty($d['lista_conferma']) ? 1 : 0, 'avviso' => !empty($d['avviso']) ? 1 : 0,
        'avviso_a' => implode(', ', form_avviso_indirizzi($d['avviso_a'] ?? '')),
        'omaggio' => trim((string)($d['omaggio'] ?? '')),
        'grazie_titolo' => mb_substr(trim((string)($d['grazie_titolo'] ?? '')), 0, 255) ?: 'Grazie, ricevuto.', 'grazie_testo' => trim((string)($d['grazie_testo'] ?? '')),
        'grazie_link' => mb_substr(trim((string)($d['grazie_link'] ?? '')), 0, 500), 'attivo' => !empty($d['attivo']) ? 1 : 0,
    ];
    foreach (FORM_TESTI as $k) $v[$k] = newsletter_4byte_dentro($v[$k]); // audit 2026-11: le emoji come entità (tabella a 3 byte)
    // 2.7.0: l'email di conferma di questo form (Email di conferma, admin/form.php): solo le parti diverse da quelle comuni
    // o di partenza, pulite, con le emoji come entità. Chi salva senza le parti (il kit di partenza) non le tocca.
    if (array_key_exists('ce', $d)) $v['conferma_email'] = nl_email_da_salvare($d['ce'], false, true) ?: null;
    // 2.16.0: le colonne nuove (includes/form-brevo.php). Chi salva senza (il kit di partenza, i form di prima) non le
    // tocca: il tipo e la conferma vengono dalla lista e dalla spunta di prima.
    $prima = $id ? form_leggi($id) : null;
    if (array_key_exists('tipo', $d)) $v['tipo'] = is_string($d['tipo']) && isset(FORM_TIPI[$d['tipo']]) ? $d['tipo'] : 'generico';
    elseif (!$id) $v['tipo'] = $v['lista_id'] ? 'iscrizione' : 'generico';
    $tipoF = $v['tipo'] ?? ($prima['tipo'] ?? 'generico');
    if (array_key_exists('conferma', $d)) {
        $v['conferma'] = is_string($d['conferma']) && isset(FORM_CONFERME[$d['conferma']]) ? $d['conferma'] : 'doppia';
        $v['lista_conferma'] = $v['conferma'] === 'doppia' ? 1 : 0;
    } else {
        // Chi salva con la spunta di prima (lista_conferma): doppia con la spunta, senza "nessuna" (o la semplice che c'era).
        $v['conferma'] = $v['lista_conferma'] ? 'doppia' : (($prima['conferma'] ?? '') === 'semplice' ? 'semplice' : 'nessuna');
    }
    if (array_key_exists('liste', $d)) {
        $listeOk = array_map('intval', array_column(newsletter_liste(), 'id'));
        $v['liste'] = implode(',', array_values(array_diff(array_unique(array_intersect(array_map('intval', is_array($d['liste']) ? $d['liste'] : explode(',', (string)$d['liste'])), $listeOk)), [$v['lista_id']])));
    }
    if (array_key_exists('doi_modello_id', $d)) {
        $mid = (int)$d['doi_modello_id'];
        $v['doi_modello_id'] = $mid > 0 && function_exists('nd_modelli_optin') && in_array($mid, array_map(fn($x) => (int)$x['id'], nd_modelli_optin()), true) ? $mid : 0;
    }
    foreach (['doi_url' => 'Dopo il clic di conferma, vai a', 'dopo_url' => 'Dopo l\'invio, vai a'] as $k => $et) {
        if (!array_key_exists($k, $d)) continue;
        $u = trim((string)$d[$k]);
        $pulito = $u === '' ? '' : sicurezza_url_pulito($u);
        if ($u !== '' && ($pulito === '' || !preg_match('~^(https?://[a-z0-9.-]+|/(?![/\\\\]))~i', $pulito) || preg_match('/[\s"<>]/', $pulito))) throw new RuntimeException("«{$et}»: scrivi un indirizzo del sito che comincia con / (per esempio /grazie-davvero/) oppure un indirizzo intero con https://.");
        $v[$k] = mb_substr($pulito, 0, 500);
    }
    if (array_key_exists('grazie_nuova', $d)) $v['grazie_nuova'] = is_scalar($d['grazie_nuova']) && (string)$d['grazie_nuova'] === '1' ? 1 : 0; // 3.16.0
    if (array_key_exists('aggiorna_esistenti', $d)) $v['aggiorna_esistenti'] = !empty($d['aggiorna_esistenti']) ? 1 : 0;
    if (array_key_exists('gdpr', $d)) $v['gdpr'] = !empty($d['gdpr']) ? 1 : 0;
    if (array_key_exists('gdpr_testo', $d)) $v['gdpr_testo'] = newsletter_4byte_dentro(mb_substr(trim(str_replace("\r", '', strip_tags(is_scalar($d['gdpr_testo']) ? (string)$d['gdpr_testo'] : ''))), 0, 2000)) ?: null;
    if (array_key_exists('messaggi', $d)) $v['messaggi'] = fb_messaggi_da_salvare($d['messaggi']);
    if (array_key_exists('dopo_invio', $d)) $v['dopo_invio'] = is_string($d['dopo_invio']) && isset(FORM_DOPO[$d['dopo_invio']]) ? $d['dopo_invio'] : 'pagina';
    if (($v['dopo_invio'] ?? '') === 'url' && ($v['dopo_url'] ?? ($prima['dopo_url'] ?? '')) === '') throw new RuntimeException('Hai scelto «Un altro indirizzo» dopo l\'invio: scrivi quale, oppure scegli la pagina di ringraziamento.');
    // Un form di iscrizione (o pop-up) iscrive sempre: serve la lista principale e un campo Email.
    if (in_array($tipoF, ['iscrizione', 'popup'], true) && !$v['lista_id']) throw new RuntimeException('Un form di iscrizione ha bisogno della lista principale: scegli in quale lista entra chi lo compila (passo Conferma).');
    if (in_array($tipoF, ['iscrizione', 'popup', 'profilo', 'disiscrizione'], true) && !$emails) throw new RuntimeException('Questo form ha bisogno di un campo di tipo Email: aggiungilo nei campi.');
    if (in_array($tipoF, ['profilo', 'disiscrizione'], true)) { $v['lista_id'] = 0; $v['omaggio'] = ''; }
    // La casella da spuntare di un form della newsletter va con un attributo Sì/No (come Brevo). Le caselle che c'erano già
    // in un form di prima, senza attributo, restano come sono.
    if ($tipoF !== 'generico') {
        $vecchie = array_column(array_filter($prima['campi'] ?? [], fn($x) => $x['tipo'] === 'spunta' && $x['attributo'] === ''), 'nome');
        foreach ($campi as $c) if ($c['tipo'] === 'spunta' && $c['attributo'] === '' && !in_array($c['nome'], $vecchie, true)) throw new RuntimeException('La casella «' . $c['etichetta'] . '» va legata a un attributo Sì/No del contatto (scegli l\'attributo accanto al campo, o crealo in Attributi dei contatti). Per un consenso usa i blocchi GDPR o Consenso al tracciamento.');
        foreach ($campi as $c) if ($c['tipo'] === 'liste' && !$c['liste']) throw new RuntimeException('Il blocco «' . $c['etichetta'] . '» non ha liste: scegli quali liste offrire.');
    }
    if ($v['lista_id'] && !$emails) throw new RuntimeException('Per iscrivere a una lista serve un campo di tipo Email.');
    // 2.0.0: il file da dare dopo la conferma è un file riservato di Download, e serve una lista (chi lo riceve è un iscritto).
    if ($v['omaggio'] !== '') {
        require_once __DIR__ . '/scaricabili.php';
        $x = scaricabili_elenco()[$v['omaggio']] ?? null;
        if (!$x || !$x['riservato']) throw new RuntimeException('Il file da dare dopo la conferma deve essere un file riservato di Download (Download, carica con «Riservato»).');
        if (!$v['lista_id']) throw new RuntimeException('Per dare un file serve una lista: scegli in quale lista iscrivere chi compila il form.');
    }
    if ($id) {
        $set = implode(', ', array_map(fn($k) => "`$k` = :$k", array_keys($v)));
        $p = []; foreach ($v as $k => $x) $p[":$k"] = $x; $p[':id'] = $id;
        db()->prepare('UPDATE ' . tbl('moduli') . " SET $set, aggiornato = NOW() WHERE id = :id")->execute($p);
        return $id;
    }
    $cols = implode(', ', array_map(fn($k) => "`$k`", array_keys($v)));
    $segna = implode(', ', array_map(fn($k) => ":$k", array_keys($v)));
    $p = []; foreach ($v as $k => $x) $p[":$k"] = $x;
    db()->prepare('INSERT INTO ' . tbl('moduli') . " ($cols, creato, aggiornato) VALUES ($segna, NOW(), NOW())")->execute($p);
    return (int)db()->lastInsertId();
}

function form_elimina(int $id): void {
    // 2.1: prima i file arrivati con le sue compilazioni.
    form_schema();
    $st = db()->prepare('SELECT id FROM ' . tbl('moduli_invii') . ' WHERE modulo_id = ?');
    $st->execute([$id]);
    form_allegati_cancella($st->fetchAll(PDO::FETCH_COLUMN));
    db()->prepare('DELETE FROM ' . tbl('moduli_invii') . ' WHERE modulo_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM ' . tbl('moduli') . ' WHERE id = ?')->execute([$id]);
}

// ------------------------------------------------------------
// Sul sito
// ------------------------------------------------------------

/** Il messaggio per un codice d'errore e, se c'è, il campo da segnare (etichetta oppure tipo). */
function form_errore(string $codice): array {
    // 2.1: i file, "file_peso:ETICHETTA" e "file_tipo:ETICHETTA".
    if (preg_match('/^(file_peso|file_tipo):(.+)$/s', $codice, $mf)) { $et = mb_substr($mf[2], 0, 150); return [MODULI_ERRORI[$mf[1]] . ' (' . $et . ')', $et]; }
    if (str_starts_with($codice, 'campo:')) { $et = mb_substr(substr($codice, 6), 0, 150); return ['Controlla il campo «' . $et . '».', $et]; }
    $msg = MODULI_ERRORI[$codice] ?? '';
    return [$msg, $msg !== '' && in_array($codice, ['email', 'cellulare'], true) ? ($codice === 'email' ? 'tipo:email' : 'tipo:telefono') : ''];
}

/**
 * Il form in HTML, con le stesse difese dei moduli fissi (captcha, campo esca, consenso). $campoErrato segna il campo sbagliato.
 * 2.16.0, $opz (includes/form-brevo.php), tutte facoltative; senza, il form esce come prima, al byte:
 *   ospitata  sulla pagina ospitata /modulo/<slug>/ (e nei codici da incorporare): dopo l'invio si torna lì
 *   esterno   nel codice HTML per un altro sito: indirizzi interi, script e captcha dal sito
 *   semplice  HTML semplice, senza JavaScript: niente captcha nel browser, la verifica è una domanda dopo l'invio
 *   verifica  la pagina "ultimo passo" dell'HTML semplice: la domanda di controllo al posto del captcha
 *   valori    [c_nome => valore] i campi già scritti; contatto: il contatto del link (form di profilo)
 *   riuscito  il messaggio di riuscita al posto del form (Messaggi: "Un messaggio al posto del form")
 */
function form_html(array $m, string $percorso, string $errore = '', string $campoErrato = '', array $opz = []): string {
    $campi = ''; $id = (int)$m['id'];
    $m += ['tipo' => 'generico', 'gdpr' => 0, 'gdpr_testo' => ''];
    $titoloId = "modulo-titolo-f$id";
    $apriSez = '<section class="modulo" id="modulo-f' . $id . '" data-form="' . $id . '"' . ($m['titolo'] !== '' ? ' aria-labelledby="' . $titoloId . '"' : ' aria-label="' . h($m['nome']) . '"') . '>' . ($m['titolo'] !== '' ? '<h2 id="' . $titoloId . '">' . h($m['titolo']) . '</h2>' : '');
    if (!empty($opz['riuscito'])) {
        return $apriSez . '<p class="modulo-riuscito" role="status">' . nl2br(h(fb_messaggi($m)['riuscita'])) . '</p>' . (string)($opz['dopo'] ?? '') . '</section>';
    }
    $contatto = $opz['contatto'] ?? null;
    $val = $opz['valori'] ?? ($contatto ? fb_valori_contatto($m, $contatto) : null);
    // Il valore già scritto di un campo: ' value="..."' (vuoto quando non c'è, e sempre vuoto nei form di prima).
    $va = function (string $n) use ($val): string { $x = $val[$n] ?? null; return is_string($x) && $x !== '' ? ' value="' . h($x) . '"' : ''; };
    $scelto = function (string $n, string $o) use ($val): bool { $x = $val[$n] ?? null; return is_array($x) ? in_array($o, array_map('strval', $x), true) : (is_string($x) && $x === $o); };
    foreach ($m['campi'] as $c) {
        $n = 'c_' . $c['nome'];
        $errato = $campoErrato !== '' && ($campoErrato === $c['etichetta'] || $campoErrato === 'tipo:' . $c['tipo']);
        $req = $c['obbligatorio'] ? ' required' : '';
        $inv = $errato ? ' aria-invalid="true"' : '';
        $ph = $c['segnaposto'] !== '' ? ' placeholder="' . h($c['segnaposto']) . '"' : '';
        $cl = ($errato ? ' errato' : '') . (in_array($c['tipo'], ['testolungo', 'multiscelta', 'spunta'], true) ? ' form-largo' : '');
        $et = '<span>' . h($c['etichetta']) . ($c['obbligatorio'] ? '' : ' <small>(facoltativo)</small>') . '</span>';
        $apri = trim($cl) !== '' ? '<label class="' . trim($cl) . '">' : '<label>';
        switch ($c['tipo']) {
            case 'testolungo': $campi .= "$apri$et<textarea name=\"$n\" rows=\"4\" maxlength=\"3000\"$req$ph$inv>" . (is_string($val[$n] ?? null) ? h($val[$n]) : '') . "</textarea></label>"; break;
            case 'scelta':
                $campi .= "$apri$et<select name=\"$n\"$req$inv><option value=\"\">Scegli…</option>" . implode('', array_map(fn($o) => '<option value="' . h($o) . '"' . ($scelto($n, $o) ? ' selected' : '') . '>' . h($o) . '</option>', $c['opzioni'])) . '</select></label>'; break;
            case 'multiscelta':
                $campi .= '<fieldset class="form-largo multiscelta' . ($errato ? ' errato' : '') . '"' . $inv . '><legend>' . h($c['etichetta']) . ($c['obbligatorio'] ? '' : ' <small>(facoltativo)</small>') . '</legend>'
                    . implode('', array_map(fn($o) => '<label class="spunta"><input type="checkbox" name="' . $n . '[]" value="' . h($o) . '"' . ($scelto($n, $o) ? ' checked' : '') . '> <span>' . h($o) . '</span></label>', $c['opzioni'])) . '</fieldset>'; break;
            case 'spunta': $campi .= '<label class="spunta' . trim($cl) . '"><input type="checkbox" name="' . $n . '" value="1"' . $req . $inv . ($scelto($n, '1') ? ' checked' : '') . '> <span>' . h($c['etichetta']) . ($c['obbligatorio'] ? '' : ' <small>(facoltativo)</small>') . '</span></label>'; break;
            case 'email': $campi .= "$apri$et<input type=\"email\" name=\"$n\" autocomplete=\"email\" maxlength=\"190\"$req$ph$inv" . $va($n) . ($contatto && $m['tipo'] === 'profilo' ? ' readonly' : '') . "></label>"; break;
            case 'telefono': $campi .= "$apri$et<input type=\"tel\" name=\"$n\" autocomplete=\"tel\" maxlength=\"30\"$req$ph$inv" . $va($n) . "></label>"; break;
            case 'data': $campi .= "$apri$et<input type=\"date\" name=\"$n\"$req$inv" . $va($n) . "></label>"; break;
            case 'ora': $campi .= "$apri$et<input type=\"time\" name=\"$n\" step=\"300\"$req$inv" . $va($n) . "></label>"; break;
            case 'file':
                // 2.1: un file; i tipi ammessi e il peso massimo scritti sotto il campo (e in accept, per la finestra del browser).
                $acc = implode(',', array_map(fn($e) => '.' . $e . ($e === 'jpg' ? ',.jpeg' : ''), $c['estensioni']));
                $aiuto = 'form-file-' . $id . '-' . $c['nome'];
                $campi .= '<label class="form-file' . $cl . '">' . $et . '<input type="file" name="' . $n . '" accept="' . h($acc) . '" aria-describedby="' . $aiuto . '"' . $req . $inv . '>'
                    . '<small id="' . $aiuto . '" class="form-file-aiuto">' . h(implode(', ', array_map(fn($e) => FORM_FILE_TIPI[$e][0], $c['estensioni']))) . ', fino a ' . str_replace('.', ',', (string)round(form_file_peso($c) / 1048576, 1)) . ' MB</small></label>';
                break;
            case 'numero': $campi .= "$apri$et<input type=\"number\" name=\"$n\" step=\"any\"$req$ph$inv" . $va($n) . "></label>"; break;
            case 'liste': case 'gruppi':
                // 2.16.0: Iscrizione a più liste e Gruppi di consenso: caselle, una per lista o gruppo offerto.
                $nomi = [];
                if ($c['tipo'] === 'liste') { foreach (newsletter_liste() as $l) if (in_array((int)$l['id'], $c['liste'], true)) $nomi[(int)$l['id']] = newsletter_4byte_fuori((string)$l['nome']); }
                elseif (nl_gruppi_attivi()) { foreach (nl_gruppi() as $gid => $g) if (!$c['gruppi'] || in_array($gid, $c['gruppi'], true)) $nomi[$gid] = $g['nome']; }
                if (!$nomi) break;
                $campi .= '<fieldset class="form-largo multiscelta form-' . $c['tipo'] . ($errato ? ' errato' : '') . '"' . $inv . '><legend>' . h($c['etichetta']) . ($c['obbligatorio'] ? '' : ' <small>(facoltativo)</small>') . '</legend>'
                    . implode('', array_map(fn($k, $o) => '<label class="spunta"><input type="checkbox" name="' . $n . '[]" value="' . (int)$k . '"' . ($scelto($n, (string)$k) ? ' checked' : '') . '> <span>' . h($o) . '</span></label>', array_keys($nomi), $nomi)) . '</fieldset>';
                break;
            case 'tracciamento':
                $campi .= '<label class="spunta form-largo form-tracciamento"><input type="checkbox" name="' . $n . '" value="1"' . ($scelto($n, '1') ? ' checked' : '') . '> <span>' . h($c['etichetta']) . ' <small>(facoltativo)</small></span></label>'; break;
            default: $campi .= "$apri$et<input type=\"text\" name=\"$n\" maxlength=\"300\"" . ($c['meta'] === 'nome' ? ' autocomplete="given-name"' : ($c['meta'] === 'cognome' ? ' autocomplete="family-name"' : '')) . "$req$ph$inv" . $va($n) . "></label>";
        }
    }
    $consenso = $m['consenso'] !== '' ? h($m['consenso']) : 'Ho letto l&#039;<a href="/privacy-policy/" target="_blank">informativa privacy</a> e accetto il trattamento dei miei dati per questa richiesta.';
    // 2.16.0: i form di profilo e di disiscrizione non chiedono il consenso (si aprono dal link o servono a uscire); con il
    // GDPR acceso la dichiarazione sta sopra la casella, che resta vuota finché la persona non la spunta.
    $senzaConsenso = in_array($m['tipo'], ['profilo', 'disiscrizione'], true);
    $gdpr = !$senzaConsenso && $m['gdpr'] ? '<div class="form-gdpr"><p class="form-gdpr-testo">' . nl2br(h($m['gdpr_testo'] !== '' ? $m['gdpr_testo'] : FORM_GDPR_PARTENZA)) . '</p></div>' : '';
    $esterno = !empty($opz['esterno']); $semplice = !empty($opz['semplice']); $verifica = !empty($opz['verifica']);
    $ospitata = !empty($opz['ospitata']) || $esterno;
    $base = $esterno ? fb_origine() . cms_base() : cms_base();
    $script = function_exists('sito_versione_asset') && !$esterno ? sito_versione_asset('moduli.js') : $base . '/sito/assets/moduli.js';
    $conCaptcha = !$semplice && !$verifica;
    $servizio = ($ospitata ? '<input type="hidden" name="ospitata" value="1">' : '') . ($semplice ? '<input type="hidden" name="semplice" value="1">' : '')
        . ($contatto ? '<input type="hidden" name="pi" value="' . (int)$contatto['id'] . '"><input type="hidden" name="pt" value="' . h(newsletter_token_preferenze((int)$contatto['id'])) . '">' : '');
    $privacy = $senzaConsenso ? '' : $gdpr . '<label class="spunta"><input type="checkbox" name="privacy" value="1" required' . (!empty($opz['privacy']) ? ' checked' : '') . '> <span>' . $consenso . '</span></label>';
    $verificaHtml = $conCaptcha ? '<label class="captcha"><input type="checkbox"> <span>Sono una persona</span> <span class="captcha-stato" aria-live="polite"></span></label>'
        . ($ospitata && !$esterno ? '<noscript><p class="form-senza-js">Senza JavaScript la casella qui sopra non funziona: rispondi alla domanda di controllo.</p>' . fb_domanda_html($id) . '</noscript>' : '')
        : ($verifica ? fb_domanda_html($id, $campoErrato === 'domanda') : '');
    return $apriSez . ($m['intro'] !== '' ? '<p>' . nl2br(h($m['intro'])) . '</p>' : '')
        . ($errore !== '' ? '<p class="modulo-errore" role="alert">' . h($errore) . '</p>' : '')
        . '<form method="post" action="' . $base . '/api/modulo.php"' . (array_filter($m['campi'], fn($c) => $c['tipo'] === 'file') ? ' enctype="multipart/form-data"' : '') . ($conCaptcha ? ' data-captcha' : '') . ($esterno && $conCaptcha ? ' data-base="' . h($base) . '"' : '') . '>'
        . '<input type="hidden" name="modulo" value="form:' . $id . '"><input type="hidden" name="pagina" value="' . h($percorso) . '"><input type="hidden" name="captcha" value="">' . $servizio
        . '<div class="modulo-campi">' . $campi . '</div>'
        . '<div class="esca" aria-hidden="true"><label>Sito web <input name="sito_web" tabindex="-1" autocomplete="off"></label></div>'
        . $privacy
        . $verificaHtml
        . '<button class="btn btn-viola" type="submit">' . h($m['pulsante']) . '</button>'
        . '</form>' . ($conCaptcha ? '<script src="' . $script . '" defer></script>' : '') . '</section>';
}

/**
 * Riceve una compilazione. Ritorna '' oppure il codice d'errore (MODULI_ERRORI o 'campo:NOME'; dalla 2.16.0 anche 'link'
 * per un form di profilo senza il link firmato).
 */
function form_ricevi(array $m, array $p, string $pagina, array $file = []): string {
    form_schema();
    if (empty($m['attivo'])) return 'robot';
    if (($p['sito_web'] ?? '') !== '') return 'robot';
    $m += ['tipo' => 'generico', 'conferma' => !empty($m['lista_conferma']) ? 'doppia' : 'nessuna', 'liste' => [], 'gdpr' => 0, 'gdpr_testo' => '', 'aggiorna_esistenti' => 0, 'doi_modello_id' => 0];
    // 2.16.0: un form di profilo vale solo con il link firmato del contatto (pi, pt); l'email è quella del contatto.
    $profilo = null;
    if ($m['tipo'] === 'profilo') {
        $profilo = fb_contatto_da_link(is_string($p['pi'] ?? null) ? $p['pi'] : '', is_string($p['pt'] ?? null) ? $p['pt'] : '');
        if (!$profilo) return 'link';
    }
    $dati = []; $email = ''; $nome = []; $daSalvare = [];
    // 2.16.0: quello che va nel contatto oltre a nome, cognome ed email (includes/form-brevo.php, fb_dopo_iscrizione).
    $x = ['attributi' => [], 'liste' => [], 'liste_offerte' => [], 'gruppi' => [], 'gruppi_offerti' => [], 'tracciamento' => null];
    foreach ($m['campi'] as $c) {
        if ($c['tipo'] === 'file') {
            // 2.1: il file si controlla qui (peso, tipo, contenuto vero); si salva solo quando tutto il resto è a posto.
            $u = $file['c_' . $c['nome']] ?? null;
            $err = is_array($u) && is_int($u['error'] ?? null) ? $u['error'] : UPLOAD_ERR_NO_FILE;
            if ($err === UPLOAD_ERR_NO_FILE) { if ($c['obbligatorio']) return 'campo:' . $c['etichetta']; $dati[$c['etichetta']] = ''; continue; }
            if (in_array($err, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || ($err === UPLOAD_ERR_OK && (int)$u['size'] > form_file_peso($c))) return 'file_peso:' . $c['etichetta'];
            if ($err !== UPLOAD_ERR_OK || !is_uploaded_file((string)$u['tmp_name'])) return 'campo:' . $c['etichetta'];
            $tipo = form_file_controlla((string)$u['tmp_name'], (string)$u['name'], $c['estensioni']);
            if (!$tipo) return 'file_tipo:' . $c['etichetta'];
            // Il nome com'era (solo per mostrarlo e per l'allegato); sul disco il file ha un nome a caso.
            $orig = (string)preg_replace('/[^\p{L}\p{N}._ -]+/u', '-', (string)preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', basename(str_replace('\\', '/', (string)$u['name']))));
            $orig = mb_substr(trim($orig, ' .-'), 0, 100);
            $orig = (pathinfo($orig, PATHINFO_FILENAME) !== '' ? pathinfo($orig, PATHINFO_FILENAME) : 'file') . '.' . $tipo[0];
            $daSalvare[] = ['campo' => $c['etichetta'], 'nome' => $orig, 'tmp' => (string)$u['tmp_name'], 'est' => $tipo[0], 'tipo' => $tipo[1], 'peso' => (int)$u['size']];
            $dati[$c['etichetta']] = $orig . ' (' . max(1, (int)round($u['size'] / 1024)) . ' KB)';
            continue;
        }
        $v = $p['c_' . $c['nome']] ?? '';
        if ($c['tipo'] === 'liste' || $c['tipo'] === 'gruppi') {
            // 2.16.0: solo le liste (o i gruppi) che il blocco offre: un id in più, scritto a mano nel POST, ferma l'invio.
            $offerti = $c['tipo'] === 'liste' ? $c['liste'] : (nl_gruppi_attivi() ? ($c['gruppi'] ?: array_keys(nl_gruppi())) : []);
            if (!$offerti) continue;
            $scelte = [];
            foreach (is_array($v) ? $v : ($v === '' ? [] : [$v]) as $k) {
                if (!is_scalar($k) || !ctype_digit((string)$k) || !in_array((int)$k, $offerti, true)) return 'campo:' . $c['etichetta'];
                $scelte[(int)$k] = (int)$k;
            }
            if ($c['obbligatorio'] && !$scelte) return 'campo:' . $c['etichetta'];
            $nomi = $c['tipo'] === 'liste' ? array_map('newsletter_nome_lista', $scelte) : array_map(fn($g) => (string)(nl_gruppo($g)['nome'] ?? ''), $scelte);
            $dati[$c['etichetta']] = implode(', ', array_map('newsletter_4byte_fuori', $nomi));
            $x[$c['tipo']] = array_merge($x[$c['tipo']], array_values($scelte));
            $chiave = $c['tipo'] === 'liste' ? 'liste_offerte' : 'gruppi_offerti';
            $x[$chiave] = array_merge($x[$chiave], $offerti);
            continue;
        }
        if ($c['tipo'] === 'tracciamento') {
            $x['tracciamento'] = !is_array($v) && (string)$v !== '';
            $dati[$c['etichetta']] = $x['tracciamento'] ? 'sì' : 'no';
            continue;
        }
        if ($c['tipo'] === 'multiscelta') {
            $scelte = array_values(array_unique(array_map(fn($x) => trim((string)$x), is_array($v) ? $v : ($v === '' ? [] : [$v]))));
            foreach ($scelte as $s) if (!in_array($s, $c['opzioni'], true)) return 'campo:' . $c['etichetta'];
            if (($c['attributo'] ?? '') !== '') $x['attributi'][$c['attributo']] = $scelte;
            $v = implode(', ', $scelte);
        }
        $v = is_array($v) ? '' : trim((string)$v);
        // Audit 2026-11: le emoji di chi scrive restano (prima si toglievano qui, e una scelta con un'emoji fra le opzioni non
        // passava mai il controllo): nel database i dati vanno con form_json_3byte(), il nome senza.
        if ($c['tipo'] === 'spunta') $v = $v !== '' ? 'sì' : '';
        if ($profilo && $c['tipo'] === 'email') $v = (string)$profilo['email']; // l'email del profilo non si cambia da qui
        if ($c['obbligatorio'] && $v === '') return 'campo:' . $c['etichetta'];
        if ($v !== '') {
            if ($c['tipo'] === 'email' && (!filter_var($v, FILTER_VALIDATE_EMAIL) || strlen($v) > 190)) return 'email';
            if ($c['tipo'] === 'telefono' && !preg_match('/^\+?[0-9 .\/()-]{6,30}$/', $v)) return 'cellulare';
            if ($c['tipo'] === 'scelta' && !in_array($v, $c['opzioni'], true)) return 'campo:' . $c['etichetta'];
            if ($c['tipo'] === 'data' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) return 'campo:' . $c['etichetta'];
            if ($c['tipo'] === 'numero' && !is_numeric(str_replace(',', '.', $v))) return 'campo:' . $c['etichetta'];
            if ($c['tipo'] === 'ora' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $v)) return 'campo:' . $c['etichetta'];
        }
        $dati[$c['etichetta']] = mb_substr($v, 0, $c['tipo'] === 'testolungo' ? 3000 : 300);
        if ($c['tipo'] === 'email' && $email === '') $email = mb_strtolower($v);
        if ($c['meta'] === 'nome' || $c['meta'] === 'cognome') $nome[$c['meta']] = $v;
        // 2.16.0: il valore per l'attributo del contatto (la casella Sì/No: 1 o 0).
        if (($c['attributo'] ?? '') !== '' && $c['tipo'] !== 'multiscelta') $x['attributi'][$c['attributo']] = $c['tipo'] === 'spunta' ? ($v !== '' ? '1' : '0') : $dati[$c['etichetta']];
    }
    $senzaConsenso = in_array($m['tipo'], ['profilo', 'disiscrizione'], true);
    if (!$senzaConsenso && empty($p['privacy'])) return 'privacy';
    // 2.16.0: senza JavaScript (HTML semplice, pagina ospitata) la verifica è la domanda di controllo.
    if (!moduli_captcha_valido((string)($p['captcha'] ?? ''))) {
        if (isset($p['domanda_risposta']) && is_string($p['domanda_risposta']) && trim($p['domanda_risposta']) !== '') { if (!fb_domanda_valida($p)) return 'domanda'; }
        else return 'captcha';
    }
    if (moduli_troppi('moduli_invii')) return 'troppi';
    // 2.0.0: con la doppia conferma, il limite delle richieste di iscrizione si controlla prima di salvare: la persona
    // vede l'errore di sempre, invece del grazie senza l'email di conferma.
    if ((int)$m['lista_id'] > 0 && $email !== '' && !empty($m['lista_conferma']) && newsletter_stato_email($email) !== 'attivo' && newsletter_troppe_richieste()) return 'troppi';
    $ora = moduli_adesso();
    $nomeIntero = trim(($nome['nome'] ?? '') . ' ' . ($nome['cognome'] ?? ''));
    if ($nomeIntero === '') foreach ($dati as $k => $v) { if ($v !== '' && preg_match('/nome/i', $k)) { $nomeIntero = $v; break; } }
    // 2.1: i file nella cartella riservata, con un nome a caso e l'estensione controllata (mai quella arrivata).
    $allegati = [];
    if ($daSalvare) {
        $dir = form_file_dir();
        foreach ($daSalvare as $s) {
            $nomeFile = bin2hex(random_bytes(16)) . '.' . $s['est'];
            if (!@move_uploaded_file($s['tmp'], $dir . '/' . $nomeFile)) { foreach ($allegati as $a) @unlink($dir . '/' . $a['file']); return 'campo:' . $s['campo']; }
            @chmod($dir . '/' . $nomeFile, 0640);
            $allegati[] = ['campo' => $s['campo'], 'nome' => $s['nome'], 'file' => $nomeFile, 'peso' => $s['peso'], 'tipo' => $s['tipo']];
        }
    }
    try {
        db()->prepare('INSERT INTO ' . tbl('moduli_invii') . ' (modulo_id, email, nome, dati, pagina, ip, allegati, creato, aggiornato) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([(int)$m['id'], $email, mb_substr((string)preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $nomeIntero), 0, 200), form_json_3byte($dati), mb_substr($pagina, 0, 190), moduli_ip(), $allegati ? json_encode($allegati, JSON_UNESCAPED_UNICODE) : null, $ora, $ora]);
    } catch (Throwable $e) {
        foreach ($allegati as $a) @unlink(form_file_dir() . '/' . $a['file']);
        throw $e;
    }
    $invioId = (int)db()->lastInsertId();
    if ($profilo) {
        // 2.16.0: Aggiornamento del profilo.
        try { fb_salva_profilo($m, $profilo, $x); } catch (Throwable $e) { error_log('form profilo: ' . $e->getMessage()); }
        try { form_tag_dai($m, (int)$profilo['id']); } catch (Throwable $e) { error_log('form tag: ' . $e->getMessage()); } // 2.23.0
    } elseif ($m['tipo'] === 'disiscrizione') {
        // 2.16.0: Disiscrizione: l'email con il link per uscire, solo a chi è iscritto.
        try { if ($email !== '') fb_disiscrizione($m, $email); } catch (Throwable $e) { error_log('form disiscrizione: ' . $e->getMessage()); }
    } elseif ((int)$m['lista_id'] > 0 && $email !== '') {
        // Nella lista della newsletter, con o senza doppia conferma.
        try {
            $attivoPrima = newsletter_stato_email($email) === 'attivo';
            $cera = newsletter_id_da_email($email) > 0;
            $r = form_iscrivi($email, $nome['nome'] ?? '', $nome['cognome'] ?? '', (int)$m['lista_id'], (bool)$m['lista_conferma'], $m, array_values(array_unique(array_merge($m['liste'], $x['liste']))));
            if ($r !== '') error_log("form: iscrizione con conferma non riuscita ($r)");
            // 2.16.0: attributi, gruppi, tracciamento e registro del consenso; con la conferma semplice l'email di benvenuto.
            if ($r === '') {
                try {
                    fb_dopo_iscrizione($m, newsletter_id_da_email($email), $cera, $x);
                    form_tag_dai($m, newsletter_id_da_email($email)); // 2.23.0: i tag del form, subito o alla conferma
                    if ($m['conferma'] === 'semplice' && !$attivoPrima) fb_benvenuto($m, $email, $nome['nome'] ?? '');
                } catch (Throwable $e) { error_log('form dopo iscrizione: ' . $e->getMessage()); }
            }
            // 2.0.0: il file del form. Con la conferma da fare arriva dopo la conferma; chi è già iscritto lo riceve
            // subito per email (non sulla pagina: da qui nessuno prende il file scrivendo l'email di un altro);
            // senza conferma, per email e anche sulla pagina di ringraziamento.
            if (($m['omaggio'] ?? '') !== '' && $r === '') {
                if (!empty($m['lista_conferma']) && !$attivoPrima) form_ultimo_omaggio(['stato' => 'conferma']);
                else {
                    $link = form_omaggio_consegna($m, newsletter_id_da_email($email), $email);
                    $k = $link !== '' ? (string)parse_url($link, PHP_URL_QUERY) : '';
                    form_ultimo_omaggio(empty($m['lista_conferma']) && $k !== '' ? ['stato' => 'link', 'k' => substr($k, 2)] : ['stato' => 'email']);
                }
            }
        } catch (Throwable $e) { error_log('form lista: ' . $e->getMessage()); }
    }
    if (!empty($m['avviso'])) {
        // 1.9.0: agli indirizzi scelti nel form, uno per uno; senza, a quello degli avvisi del sito.
        // 2.1: i file arrivati vanno allegati se in tutto stanno sotto FORM_FILE_ALLEGA_MAX; più grandi, si scaricano dal pannello.
        $daAllegare = [];
        if ($allegati && array_sum(array_column($allegati, 'peso')) <= FORM_FILE_ALLEGA_MAX) {
            foreach ($allegati as $a) $daAllegare[] = ['nome' => $a['nome'], 'tipo' => $a['tipo'], 'dati' => (string)@file_get_contents(form_file_dir() . '/' . $a['file'])];
        }
        $notaFile = $allegati ? '<p style="margin:0 0 10px">' . ($daAllegare ? 'I file sono allegati a questa email.' : 'I file sono troppo grandi per l&#039;email: li scarichi dal pannello, in Invii dei form.') . '</p>' : '';
        foreach (form_avviso_destinatari($m) as $a) {
            $righe = implode('', array_map(fn($k, $v) => '<p style="margin:0 0 10px"><b>' . h($k) . ':</b> ' . nl2br(h($v)) . '</p>', array_keys($dati), $dati));
            // 2.31.0: il pulsante del pannello solo se acceso in Configurazione email (il Reply-To è chi ha compilato).
            $testo = $righe . $notaFile . '<p style="color:#888;font-size:13px">Dalla pagina ' . h($pagina) . ', il ' . date('d/m/Y H:i') . '.</p>';
            [$oggetto, $corpo] = ['Nuova compilazione: ' . $m['nome'], function_exists('moduli_email_avviso') ? moduli_email_avviso('Form «' . $m['nome'] . '»', $testo, 'Apri nel pannello', cms_url_pannello() . 'form-submissions.php?modulo=' . (int)$m['id']) : moduli_email_html('Form «' . $m['nome'] . '»', $testo)];
            if (!posta_invia($a, $oggetto, $corpo, moduli_intestazioni($email, $nomeIntero), 'avviso_form', $daAllegare)) error_log('form: avviso non partito: ' . posta_errore());
        }
    }
    // 2.41.0: l'evento per gli addon (addon CRM). Profilo e disiscrizione no: non chiedono la privacy e non sono richieste.
    if (!$profilo && $m['tipo'] !== 'disiscrizione' && function_exists('moduli_inviato')) {
        try { form_evento_inviato($m, $dati, $email, $nome, $nomeIntero, $pagina, $invioId, $allegati); } catch (Throwable $e) { error_log('form evento: ' . $e->getMessage()); }
    }
    // L'innesco "Compila un form": subito per chi è attivo; per chi deve ancora confermare si ricorda e parte alla conferma.
    if ($m['tipo'] !== 'disiscrizione') newsletter_flussi_innesco('form', (int)$m['id'], $profilo ? (int)$profilo['id'] : ($email !== '' ? newsletter_id_da_email($email) : 0));
    return '';
}

/**
 * 2.41.0: i dati di una compilazione per l'evento 'modulo_inviato' (includes/moduli.php). Nome, cognome, email, telefono e azienda
 * vanno nel contatto (dal campo con quel significato o quell'attributo, oppure con quel nome tecnico); gli altri campi restano con
 * la loro etichetta. Un form con un file da dare dopo l'iscrizione (omaggio) è un "download". Il valore di un campo File è il nome
 * del file e l'indirizzo per scaricarlo dal pannello (solo l'amministratore lo apre).
 */
function form_evento_inviato(array $m, array $dati, string $email, array $nome, string $nomeIntero, string $pagina, int $invioId, array $allegati): void {
    $ct = ['nome' => $nome['nome'] ?? '', 'cognome' => $nome['cognome'] ?? '', 'email' => $email, 'telefono' => '', 'azienda' => ''];
    $usati = [];
    foreach ($m['campi'] as $c) {
        $v = (string)($dati[$c['etichetta']] ?? '');
        $at = (string)($c['attributo'] ?? '');
        if (in_array($c['meta'], ['nome', 'cognome', 'email'], true) || in_array($at, ['NOME', 'COGNOME', 'EMAIL'], true)) { $usati[$c['nome']] = true; continue; }
        if ($c['tipo'] === 'email' && $v === $email) { $usati[$c['nome']] = true; continue; }
        if (($c['tipo'] === 'telefono' || $c['meta'] === 'cellulare') && $ct['telefono'] === '' && $v !== '') { $ct['telefono'] = $v; $usati[$c['nome']] = true; continue; }
        if ($ct['azienda'] === '' && $v !== '' && in_array($c['tipo'], ['testo'], true) && (in_array($at, ['AZIENDA', 'SOCIETA', 'COMPANY'], true) || preg_match('/^(azienda|societa|ragione_sociale|nome_azienda|company)(_\d+)?$/', $c['nome']))) { $ct['azienda'] = $v; $usati[$c['nome']] = true; continue; }
        if ($ct['nome'] === '' && $ct['cognome'] === '' && $c['tipo'] === 'testo' && preg_match('/^(nome|nome_e_cognome|nome_cognome|nominativo)$/', $c['nome'])) { $ct['nome'] = $v; $usati[$c['nome']] = true; continue; }
        if ($ct['cognome'] === '' && $c['tipo'] === 'testo' && $c['nome'] === 'cognome') { $ct['cognome'] = $v; $usati[$c['nome']] = true; }
    }
    if ($ct['nome'] === '' && $ct['cognome'] === '' && $nomeIntero !== '') $ct['nome'] = $nomeIntero;
    $campi = []; $nf = 0;
    foreach ($m['campi'] as $c) {
        if (isset($usati[$c['nome']]) || in_array($c['tipo'], ['tracciamento'], true)) continue;
        $v = (string)($dati[$c['etichetta']] ?? '');
        if ($c['tipo'] === 'file') {
            if ($v === '') continue;
            $v .= ' - ' . cms_url_pannello() . 'form-submissions.php?file=' . $invioId . '&n=' . $nf++;
        }
        $campi[] = ['chiave' => $c['nome'], 'etichetta' => $c['etichetta'], 'tipo' => $c['tipo'], 'valore' => $v];
    }
    $consenso = (string)($m['consenso'] ?? '') !== '' ? (string)$m['consenso'] : "Ho letto l'informativa privacy e accetto il trattamento dei miei dati per questa richiesta.";
    moduli_inviato(['tipo' => (string)($m['omaggio'] ?? '') !== '' ? 'download' : 'form', 'id' => (int)$m['id'], 'nome' => (string)$m['nome'], 'pagina' => $pagina,
        'contatto' => $ct, 'campi' => $campi, 'privacy' => $consenso]);
}

/** 2.23.0: i tag del form (passo 1) a chi lo compila: subito se è iscritto, altrimenti alla conferma (includes/newsletter-tag.php). */
function form_tag_dai(array $m, int $iscritto): void {
    if (trim((string)($m['tag'] ?? '')) === '' || $iscritto <= 0) return;
    if (!function_exists('newsletter_tag_dal_form')) require_once __DIR__ . '/newsletter-tag.php';
    newsletter_tag_dal_form($m, $iscritto);
}

/**
 * Un iscritto in una lista, da un form: con conferma manda l'email di conferma (2.0.0: per la lista del form, non per
 * la newsletter principale, con il titolo del form nell'email; entra nella lista solo quando conferma), senza entra
 * subito attivo. Chi è già attivo entra subito nella lista. Ritorna '' oppure il codice d'errore di newsletter_richiesta().
 * 2.16.0: $altre, le liste in più (passo Conferma e blocco Iscrizione a più liste): entrano con la principale.
 */
function form_iscrivi(string $email, string $nome, string $cognome, int $lista, bool $conferma, array $m = [], array $altre = []): string {
    newsletter_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('newsletter_iscritti') . ' WHERE email = ? AND proprietario_id = 0');
    $st->execute([$email]);
    $i = $st->fetch();
    $ora = moduli_adesso();
    $altre = array_values(array_filter(array_map('intval', $altre), fn($l) => $l > 0 && $l !== $lista));
    if ($i && $i['stato'] === 'attivo') { newsletter_in_lista((int)$i['id'], $lista); foreach ($altre as $l) newsletter_in_lista((int)$i['id'], $l); return ''; }
    if ($conferma) {
        $cosa = trim((string)($m['titolo'] ?? '')) ?: trim((string)($m['nome'] ?? '')) ?: newsletter_nome_lista($lista);
        return newsletter_richiesta(['nome' => $nome, 'cognome' => $cognome, 'email' => $email], ['lista' => $lista, 'form' => (int)($m['id'] ?? 0), 'cosa' => $cosa, 'fonte' => 'form',
            'email' => is_array($m['conferma_email'] ?? null) ? $m['conferma_email'] : nl_email_da_json((string)($m['conferma_email'] ?? ''))]
            + ($altre ? ['altre_liste' => $altre] : []) + ((int)($m['doi_modello_id'] ?? 0) > 0 ? ['modello' => (int)$m['doi_modello_id']] : []));
    }
    // 2.69.0: un iscritto in più conta per il limite del piano gratuito (includes/limiti.php). Oltre il limite il visitatore non vede
    // niente di diverso: la persona resta in attesa, con il consenso, nella coda che entra da sola quando c'è posto.
    $limiti = function_exists('limiti_lucchetto_prendi') && (!$i || !limiti_conta_stato((string)$i['stato']));
    if ($limiti) limiti_lucchetto_prendi();
    try {
        if ($limiti && !limiti_contatti_ammessi(1)) {
            if (!$i) db()->prepare('INSERT INTO ' . tbl('newsletter_iscritti') . " (email, nome, cognome, stato, fonte, consenso_versione, consenso_at, ip, creato, aggiornato) VALUES (?,?,?,'in_attesa','form',?,?,?,?,?)")
                ->execute([$email, mb_substr($nome, 0, 100), mb_substr($cognome, 0, 100), MODULI_CONSENSO_VERSIONE, $ora, moduli_ip(), $ora, $ora]);
            else db()->prepare('UPDATE ' . tbl('newsletter_iscritti') . " SET stato = 'in_attesa', consenso_at = ?, aggiornato = ? WHERE id = ?")->execute([$ora, $ora, $i['id']]); // chi era uscito si è iscritto di nuovo
            $id = newsletter_id_da_email($email);
            limiti_coda_metti($id, 'form', $lista, (int)($m['id'] ?? 0), $altre);
            newsletter_storia_scrivi($id, 'form', 'Ha compilato un form: aspetta il posto (oltre il limite di contatti del piano gratuito), entra da solo quando c\'è', (int)($m['id'] ?? 0));
            return '';
        }
        if (!$i) {
            db()->prepare('INSERT INTO ' . tbl('newsletter_iscritti') . " (email, nome, cognome, stato, fonte, consenso_versione, consenso_at, ip, creato, aggiornato) VALUES (?,?,?,'attivo','form',?,?,?,?,?)")
                ->execute([$email, mb_substr($nome, 0, 100), mb_substr($cognome, 0, 100), MODULI_CONSENSO_VERSIONE, $ora, moduli_ip(), $ora, $ora]);
        } else {
            db()->prepare('UPDATE ' . tbl('newsletter_iscritti') . " SET stato = 'attivo', consenso_at = ?, uscito_at = NULL, rimbalzato_at = NULL, errori_di_fila = 0, aggiornato = ? WHERE id = ?")->execute([$ora, $ora, $i['id']]);
        }
    } finally { if ($limiti) limiti_lucchetto_lascia(); }
    form_iscrivi_attiva(newsletter_id_da_email($email), $lista, $altre);
    return '';
}

/**
 * 2.69.0: l'iscritto di un form senza conferma entra nelle liste (e partono le automazioni). Con $dalGiro arriva dalla coda
 * oltre il limite (limiti_coda_giro(), che ha il lucchetto e il posto): prima diventa attivo.
 */
function form_iscrivi_attiva(int $id, int $lista, array $altre = [], bool $dalGiro = false): void {
    if (!$id) return;
    if ($dalGiro) db()->prepare('UPDATE ' . tbl('newsletter_iscritti') . " SET stato = 'attivo', uscito_at = NULL, rimbalzato_at = NULL, errori_di_fila = 0, aggiornato = NOW() WHERE id = ?")->execute([$id]);
    if ($lista > 0) { newsletter_in_lista($id, $lista); newsletter_flussi_innesco('lista', $lista, $id); }
    foreach ($altre as $l) { newsletter_in_lista($id, $l); newsletter_flussi_innesco('lista', $l, $id); }
}

/** Pagina di ringraziamento di un form (dopo l'invio). $o e $k: come va il file del form (form_ultimo_omaggio, nell'indirizzo). */
function form_grazie_html(array $m, string $o = '', string $k = ''): string {
    $piu = '';
    if (($m['omaggio'] ?? '') !== '') {
        require_once __DIR__ . '/scaricabili.php';
        $x = scaricabili_elenco()[$m['omaggio']] ?? null;
        $titolo = $x ? h($x['titolo']) : 'il file';
        if ($o === 'conferma') $piu = '<p class="form-omaggio"><b>Ultimo passo:</b> ti abbiamo mandato un&#039;email. Apri il link per confermare il tuo indirizzo e ricevi subito «' . $titolo . '». Se non la vedi, guarda nello spam.</p>';
        elseif ($o === 'email') $piu = '<p class="form-omaggio">Sei già nella lista: ti abbiamo mandato per email il link per scaricare «' . $titolo . '».</p>';
        elseif ($o === 'link' && $x && scaricabili_verifica_chiave($m['omaggio'], $k)) {
            $piu = '<p class="form-omaggio">Ecco «' . $titolo . '». Ti abbiamo mandato il link anche per email.</p><p><a class="btn btn-viola" href="' . h(rtrim(cms_url_sito(), '/') . '/scarica/' . $m['omaggio'] . '/?k=' . $k) . '">Scarica</a></p>';
        }
    }
    return vista_cortesia('Ricevuto', h($m['grazie_titolo']), ($m['grazie_testo'] !== '' ? nl2br(h($m['grazie_testo'])) : 'Ti rispondo appena posso.') . $piu, ($l = sicurezza_url_pulito((string)$m['grazie_link'])) !== '' ? '<a class="btn btn-viola" href="' . h($l) . '"' . (!empty($m['grazie_nuova']) ? ' target="_blank" rel="noopener"' : '') . '>Continua' . (!empty($m['grazie_nuova']) ? '<span class="pl-nascosto-vista"> (si apre in una nuova scheda)</span>' : '') . '</a>' : ''); // 2.2: niente javascript: e simili
}

/** Come va il file del form nell'invio appena ricevuto (lo legge api/modulo.php per la pagina di ringraziamento). */
function form_ultimo_omaggio(?array $nuovo = null): ?array {
    static $e = null;
    if ($nuovo !== null) $e = $nuovo;
    return $e;
}

/**
 * Dà il file del form a un iscritto: il link personale (scaricabili_link_personale, registra la consegna) e l'email con il
 * pulsante Scarica. Ritorna il link ('' se il file non c'è più o non è riservato).
 */
function form_omaggio_consegna(array $m, int $iscritto, string $email): string {
    require_once __DIR__ . '/scaricabili.php';
    $nome = (string)($m['omaggio'] ?? '');
    $x = scaricabili_elenco()[$nome] ?? null;
    if ($nome === '' || !$x || !$x['riservato'] || $iscritto <= 0) return '';
    $link = scaricabili_link_personale($nome, $iscritto);
    if ($link === '') return '';
    $corpo = '<p>Ecco il file che hai chiesto: <b>' . h($x['titolo']) . '</b>.</p><p>Il link è personale e vale ' . scaricabili_giorni() . ' giorni.</p>';
    if (!posta_invia($email, 'Ecco il tuo file: ' . $x['titolo'], moduli_email_html($x['titolo'], $corpo, 'Scarica', $link), moduli_intestazioni(), 'omaggio')) error_log('form: email del file non partita: ' . posta_errore());
    return $link;
}

/** La pagina di conferma per chi ha confermato l'email da un form (non la newsletter): con il file del form, se c'è. */
function form_conferma_html(array $m, string $link): string {
    $lista = newsletter_nome_lista((int)$m['lista_id']);
    if ($link !== '') {
        require_once __DIR__ . '/scaricabili.php';
        $x = scaricabili_elenco()[$m['omaggio']] ?? null;
        return vista_cortesia('Email confermata', 'Ecco il tuo file.', '<p>Grazie: il tuo indirizzo è confermato. Scarica «' . h($x['titolo'] ?? 'il file') . '» qui sotto; ti abbiamo mandato il link anche per email (vale ' . scaricabili_giorni() . ' giorni).</p>',
            '<p><a class="btn btn-viola" href="' . h($link) . '">Scarica</a></p>');
    }
    return vista_cortesia('Email confermata', 'Fatto, sei dentro.', '<p>Grazie: il tuo indirizzo è confermato' . ($lista !== '' ? ' e sei nella lista «' . h($lista) . '»' : '') . '.</p>');
}
