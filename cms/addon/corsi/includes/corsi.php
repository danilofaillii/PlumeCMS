<?php
/**
 * Corsi online (addon corsi, 2.0.0): il motore. Richiede l'Area riservata (addon membri, includes/membri.php).
 *
 * Tabelle (prefisso del sito):
 *   corsi               id, slug, titolo, descrizione, immagine, accesso (tutti | assegnati), stato (bozza | pubblicato), ordine
 *   corsi_moduli        id, corso_id, titolo, ordine
 *   corsi_lezioni       id, corso_id, modulo_id, slug, titolo, testo (HTML pulito), video_url, video_file, materiali (JSON), durata, ordine
 *   corsi_iscritti      corso_id, membro_id, assegnato (dall'amministratore), iniziato, ultimo, ultima_lezione, completato
 *   corsi_progressi     membro_id, lezione_id, completata
 *   corsi_certificati   codice (pubblico), corso_id, membro_id, nome, titolo del corso, data
 *
 * Video caricati: in uploads/corsi-<16 caratteri a caso>/ (nome che non si indovina, .htaccess che chiude tutto): si vedono
 * solo da /corsi/<corso>/video/<lezione>/, con il controllo dell'accesso. Materiali: i file riservati di Download
 * (includes/scaricabili.php), mandati da /corsi/<corso>/materiale/<lezione>/<file>/ solo a chi può vedere la lezione.
 */

require_once dirname(__DIR__, 2) . '/membri/includes/membri.php';
require_once dirname(__DIR__, 3) . '/includes/scaricabili.php';

const CORSI_ACCESSI = ['tutti' => 'Tutti i membri', 'assegnati' => 'Solo i membri a cui lo assegno'];
const CORSI_STATI = ['bozza' => 'Bozza', 'pubblicato' => 'Pubblicato'];
const CORSI_VIDEO_TIPI = ['mp4' => 'video/mp4', 'webm' => 'video/webm'];
const CORSI_SLUG_RISERVATI = ['certificato', 'video', 'materiale'];
const CORSI_ALFABETO = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'; // per i codici dei certificati: niente 0, O, 1, I

function corsi_tabelle(): array {
    return [
        'CREATE TABLE IF NOT EXISTS ' . tbl('corsi') . " (
            `id` INT NOT NULL AUTO_INCREMENT, `slug` VARCHAR(120) NOT NULL, `titolo` VARCHAR(200) NOT NULL, `descrizione` TEXT,
            `immagine` VARCHAR(500) NOT NULL DEFAULT '', `accesso` VARCHAR(12) NOT NULL DEFAULT 'tutti', `stato` VARCHAR(12) NOT NULL DEFAULT 'bozza',
            `ordine` INT NOT NULL DEFAULT 0, `creato` DATETIME NOT NULL, `aggiornato` DATETIME NOT NULL,
            `tag` VARCHAR(60) NOT NULL DEFAULT '',
            PRIMARY KEY (`id`), UNIQUE KEY `slug` (`slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'CREATE TABLE IF NOT EXISTS ' . tbl('corsi_moduli') . " (
            `id` INT NOT NULL AUTO_INCREMENT, `corso_id` INT NOT NULL, `titolo` VARCHAR(200) NOT NULL, `ordine` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`id`), KEY `corso` (`corso_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'CREATE TABLE IF NOT EXISTS ' . tbl('corsi_lezioni') . " (
            `id` INT NOT NULL AUTO_INCREMENT, `corso_id` INT NOT NULL, `modulo_id` INT NOT NULL, `slug` VARCHAR(120) NOT NULL, `titolo` VARCHAR(200) NOT NULL,
            `testo` MEDIUMTEXT, `video_url` VARCHAR(500) NOT NULL DEFAULT '', `video_file` VARCHAR(120) NOT NULL DEFAULT '', `materiali` TEXT,
            `durata` VARCHAR(40) NOT NULL DEFAULT '', `ordine` INT NOT NULL DEFAULT 0, `creato` DATETIME NOT NULL, `aggiornato` DATETIME NOT NULL,
            `struttura` MEDIUMTEXT NULL, `struttura_bozza` MEDIUMTEXT NULL, `struttura_aggiornata` DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `corso_slug` (`corso_id`, `slug`), KEY `modulo` (`modulo_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'CREATE TABLE IF NOT EXISTS ' . tbl('corsi_iscritti') . " (
            `corso_id` INT NOT NULL, `membro_id` INT NOT NULL, `assegnato` TINYINT NOT NULL DEFAULT 0, `iniziato` DATETIME DEFAULT NULL,
            `ultimo` DATETIME DEFAULT NULL, `ultima_lezione` INT NOT NULL DEFAULT 0, `completato` DATETIME DEFAULT NULL,
            PRIMARY KEY (`corso_id`, `membro_id`), KEY `membro` (`membro_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'CREATE TABLE IF NOT EXISTS ' . tbl('corsi_progressi') . " (
            `membro_id` INT NOT NULL, `lezione_id` INT NOT NULL, `completata` DATETIME NOT NULL,
            PRIMARY KEY (`membro_id`, `lezione_id`), KEY `lezione` (`lezione_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'CREATE TABLE IF NOT EXISTS ' . tbl('corsi_certificati') . " (
            `codice` CHAR(14) NOT NULL, `corso_id` INT NOT NULL, `membro_id` INT NOT NULL, `nome` VARCHAR(120) NOT NULL, `corso_titolo` VARCHAR(200) NOT NULL,
            `data` DATETIME NOT NULL,
            PRIMARY KEY (`codice`), UNIQUE KEY `corso_membro` (`corso_id`, `membro_id`), KEY `membro` (`membro_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];
}

function corsi_installa(): string {
    $t = corsi_tabelle();
    foreach ($t as $sql) db()->exec($sql);
    corsi_colonne_nuove();
    save_setting('corsi_schema', md5(implode('', $t)));
    return 'tabelle dei corsi a posto';
}

/**
 * 2.1: le colonne dell'editor visuale sulle lezioni di un sito della 2.0.0 (CREATE TABLE IF NOT EXISTS non le aggiunge).
 * struttura: l'albero pubblicato (quello che vede il membro), struttura_bozza: quello in lavorazione. Il testo HTML di
 * prima (colonna testo) resta com'era: senza struttura la lezione lo mostra ancora, e niente si perde.
 */
function corsi_colonne_nuove(): void {
    $tab = tbl('corsi_lezioni');
    $ci = [];
    foreach (db()->query('SHOW COLUMNS FROM ' . $tab)->fetchAll() as $c) $ci[$c['Field']] = true;
    if (!isset($ci['struttura'])) db()->exec('ALTER TABLE ' . $tab . ' ADD COLUMN `struttura` MEDIUMTEXT NULL');
    if (!isset($ci['struttura_bozza'])) db()->exec('ALTER TABLE ' . $tab . ' ADD COLUMN `struttura_bozza` MEDIUMTEXT NULL');
    if (!isset($ci['struttura_aggiornata'])) db()->exec('ALTER TABLE ' . $tab . ' ADD COLUMN `struttura_aggiornata` DATETIME NULL DEFAULT NULL');
    // 3.6.0: il tag dato a chi finisce il corso (facoltativo, nella scheda del corso).
    $cc = [];
    foreach (db()->query('SHOW COLUMNS FROM ' . tbl('corsi'))->fetchAll() as $c) $cc[$c['Field']] = true;
    if (!isset($cc['tag'])) db()->exec('ALTER TABLE ' . tbl('corsi') . " ADD COLUMN `tag` VARCHAR(60) NOT NULL DEFAULT ''");
}

function corsi_schema(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    membri_schema();
    if ((string)get_setting('corsi_schema', '') !== md5(implode('', corsi_tabelle()))) corsi_installa();
}

function corsi_admin_url(string $p, array $q = []): string {
    return 'addon-pagina.php?' . http_build_query(['a' => 'corsi', 'p' => $p] + $q);
}

/** Uno slug da un titolo: minuscole, numeri e trattini. */
function corsi_slug(string $t): string {
    $t = mb_strtolower(trim($t));
    $t = strtr($t, ['à' => 'a', 'á' => 'a', 'è' => 'e', 'é' => 'e', 'ì' => 'i', 'í' => 'i', 'ò' => 'o', 'ó' => 'o', 'ù' => 'u', 'ú' => 'u', "'" => '-', '’' => '-']);
    $t = (string)preg_replace('/[^a-z0-9]+/', '-', $t);
    return substr(trim($t, '-'), 0, 100);
}

// ------------------------------------------------------------
// Corsi
// ------------------------------------------------------------

/** 2.66.0: le pagine dei corsi pubblicati sono visibili ai motori? (Corsi, riquadro "Motori di ricerca"; spento di partenza) */
function corsi_motori(): bool {
    return (string)get_setting('corsi_motori', '') === '1';
}

function corsi_tutti(bool $soloPubblicati = false): array {
    corsi_schema();
    return db()->query('SELECT * FROM ' . tbl('corsi') . ($soloPubblicati ? " WHERE stato = 'pubblicato'" : '') . ' ORDER BY ordine, id')->fetchAll();
}

function corsi_leggi(int $id): ?array {
    corsi_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('corsi') . ' WHERE id = ?'); $st->execute([$id]);
    return $st->fetch() ?: null;
}

function corsi_per_slug(string $slug): ?array {
    if (!preg_match('/^[a-z0-9][a-z0-9-]{0,119}$/', $slug)) return null;
    corsi_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('corsi') . ' WHERE slug = ?'); $st->execute([$slug]);
    return $st->fetch() ?: null;
}

/** Crea un corso dal titolo. Ritorna l'id. */
function corsi_crea(string $titolo): int {
    corsi_schema();
    $titolo = membri_testo($titolo, 200);
    if ($titolo === '') throw new RuntimeException('Scrivi il titolo del corso.');
    $slug = corsi_slug_libero('corsi', corsi_slug($titolo) ?: 'corso');
    db()->prepare('INSERT INTO ' . tbl('corsi') . ' (slug, titolo, descrizione, creato, aggiornato, ordine) VALUES (?, ?, \'\', NOW(), NOW(), ?)')
        ->execute([$slug, $titolo, (int)db()->query('SELECT COALESCE(MAX(ordine), 0) + 1 FROM ' . tbl('corsi'))->fetchColumn()]);
    $id = (int)db()->lastInsertId();
    db()->prepare('INSERT INTO ' . tbl('corsi_moduli') . ' (corso_id, titolo, ordine) VALUES (?, ?, 1)')->execute([$id, 'Modulo 1']);
    return $id;
}

/** Uno slug che non c'è ancora (nella tabella dei corsi, o fra le lezioni del corso $corso). */
function corsi_slug_libero(string $tabella, string $slug, int $corso = 0, int $tranne = 0): string {
    $base = $slug; $n = 1;
    while (true) {
        if ($tabella === 'corsi') { $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('corsi') . ' WHERE slug = ? AND id <> ?'); $st->execute([$slug, $tranne]); }
        else { $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('corsi_lezioni') . ' WHERE corso_id = ? AND slug = ? AND id <> ?'); $st->execute([$corso, $slug, $tranne]); }
        if (!(int)$st->fetchColumn() && !in_array($slug, CORSI_SLUG_RISERVATI, true)) return $slug;
        $slug = substr($base, 0, 95) . '-' . (++$n);
    }
}

function corsi_salva(int $id, array $d): void {
    $c = corsi_leggi($id);
    if (!$c) throw new RuntimeException('Corso non trovato.');
    $titolo = membri_testo((string)($d['titolo'] ?? $c['titolo']), 200);
    if ($titolo === '') throw new RuntimeException('Il titolo non può essere vuoto.');
    $slug = corsi_slug((string)($d['slug'] ?? $c['slug'])) ?: corsi_slug($titolo);
    $slug = corsi_slug_libero('corsi', $slug, 0, $id);
    $img = trim((string)($d['immagine'] ?? $c['immagine']));
    if ($img !== '' && sicurezza_url_pulito($img, true) === '') throw new RuntimeException('L\'indirizzo dell\'immagine non va bene: usa un\'immagine di Media (comincia con /uploads/) o un indirizzo https.');
    $accesso = isset(CORSI_ACCESSI[$d['accesso'] ?? '']) ? $d['accesso'] : $c['accesso'];
    $stato = isset(CORSI_STATI[$d['stato'] ?? '']) ? $d['stato'] : $c['stato'];
    // 3.6.0: il tag a chi finisce il corso, pulito come i tag dei contatti (newsletter_tag_nome: niente virgole, al massimo 60).
    $tag = array_key_exists('tag', $d) ? corsi_tag_pulito((string)$d['tag']) : (string)($c['tag'] ?? '');
    db()->prepare('UPDATE ' . tbl('corsi') . ' SET titolo = ?, slug = ?, descrizione = ?, immagine = ?, accesso = ?, stato = ?, tag = ?, aggiornato = NOW() WHERE id = ?')
        ->execute([$titolo, $slug, membri_testo((string)($d['descrizione'] ?? $c['descrizione']), 3000), mb_substr($img, 0, 500), $accesso, $stato, $tag, $id]);
}

function corsi_elimina(int $id): void {
    corsi_schema();
    foreach (corsi_lezioni($id) as $l) corsi_lezione_elimina((int)$l['id']);
    foreach (['corsi_moduli', 'corsi_iscritti', 'corsi_certificati'] as $t) db()->prepare('DELETE FROM ' . tbl($t) . ' WHERE corso_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM ' . tbl('corsi') . ' WHERE id = ?')->execute([$id]);
}

// ------------------------------------------------------------
// Moduli e lezioni
// ------------------------------------------------------------

function corsi_moduli(int $corso): array {
    corsi_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('corsi_moduli') . ' WHERE corso_id = ? ORDER BY ordine, id'); $st->execute([$corso]);
    return $st->fetchAll();
}

function corsi_modulo(int $id): ?array {
    $st = db()->prepare('SELECT * FROM ' . tbl('corsi_moduli') . ' WHERE id = ?'); $st->execute([$id]);
    return $st->fetch() ?: null;
}

function corsi_modulo_crea(int $corso, string $titolo): int {
    $titolo = membri_testo($titolo, 200) ?: 'Modulo nuovo';
    $st = db()->prepare('SELECT COALESCE(MAX(ordine), 0) + 1 FROM ' . tbl('corsi_moduli') . ' WHERE corso_id = ?'); $st->execute([$corso]);
    db()->prepare('INSERT INTO ' . tbl('corsi_moduli') . ' (corso_id, titolo, ordine) VALUES (?, ?, ?)')->execute([$corso, $titolo, (int)$st->fetchColumn()]);
    return (int)db()->lastInsertId();
}

/** Tutte le lezioni del corso nell'ordine in cui si seguono: ordine del modulo, poi ordine della lezione. */
function corsi_lezioni(int $corso): array {
    corsi_schema();
    $st = db()->prepare('SELECT l.* FROM ' . tbl('corsi_lezioni') . ' l JOIN ' . tbl('corsi_moduli') . ' m ON m.id = l.modulo_id WHERE l.corso_id = ? ORDER BY m.ordine, m.id, l.ordine, l.id');
    $st->execute([$corso]);
    return $st->fetchAll();
}

function corsi_lezione(int $id): ?array {
    corsi_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('corsi_lezioni') . ' WHERE id = ?'); $st->execute([$id]);
    return $st->fetch() ?: null;
}

function corsi_lezione_crea(int $corso, int $modulo, string $titolo): int {
    $m = corsi_modulo($modulo);
    if (!$m || (int)$m['corso_id'] !== $corso) throw new RuntimeException('Modulo non trovato.');
    $titolo = membri_testo($titolo, 200);
    if ($titolo === '') throw new RuntimeException('Scrivi il titolo della lezione.');
    $slug = corsi_slug_libero('lezioni', corsi_slug($titolo) ?: 'lezione', $corso);
    $st = db()->prepare('SELECT COALESCE(MAX(ordine), 0) + 1 FROM ' . tbl('corsi_lezioni') . ' WHERE modulo_id = ?'); $st->execute([$modulo]);
    db()->prepare('INSERT INTO ' . tbl('corsi_lezioni') . ' (corso_id, modulo_id, slug, titolo, testo, materiali, ordine, creato, aggiornato) VALUES (?, ?, ?, ?, \'\', \'[]\', ?, NOW(), NOW())')
        ->execute([$corso, $modulo, $slug, $titolo, (int)$st->fetchColumn()]);
    return (int)db()->lastInsertId();
}

/** I materiali di una lezione: i nomi dei file riservati di Download. */
function corsi_materiali(array $l): array {
    $m = json_decode((string)($l['materiali'] ?? '[]'), true);
    return array_values(array_filter(is_array($m) ? $m : [], fn($x) => is_string($x) && preg_match('/^[a-z0-9][a-z0-9._-]{0,120}$/', $x)));
}

function corsi_lezione_salva(int $id, array $d): void {
    $l = corsi_lezione($id);
    if (!$l) throw new RuntimeException('Lezione non trovata.');
    $titolo = membri_testo((string)($d['titolo'] ?? $l['titolo']), 200);
    if ($titolo === '') throw new RuntimeException('Il titolo non può essere vuoto.');
    $slug = corsi_slug((string)($d['slug'] ?? '')) ?: corsi_slug($titolo);
    $slug = corsi_slug_libero('lezioni', $slug ?: 'lezione', (int)$l['corso_id'], $id);
    $modulo = (int)($d['modulo_id'] ?? $l['modulo_id']);
    $m = corsi_modulo($modulo);
    if (!$m || (int)$m['corso_id'] !== (int)$l['corso_id']) throw new RuntimeException('Modulo non trovato.');
    $video = trim((string)($d['video_url'] ?? $l['video_url']));
    if ($video !== '' && corsi_video_embed($video) === null) throw new RuntimeException('L\'indirizzo del video non va bene: copia quello di un video di YouTube (youtube.com/watch?v=... oppure youtu.be/...) o di Vimeo (vimeo.com/123456).');
    $riservati = array_filter(scaricabili_elenco(), fn($x) => $x['riservato']);
    $materiali = array_values(array_filter((array)($d['materiali'] ?? corsi_materiali($l)), fn($x) => is_string($x) && isset($riservati[$x])));
    $testo = sicurezza_html_pulito(function_exists('sito_senza_4byte') ? sito_senza_4byte((string)($d['testo'] ?? $l['testo'])) : (string)($d['testo'] ?? $l['testo']), 'articolo');
    if ((int)$m['id'] !== (int)$l['modulo_id']) {
        $st = db()->prepare('SELECT COALESCE(MAX(ordine), 0) + 1 FROM ' . tbl('corsi_lezioni') . ' WHERE modulo_id = ?'); $st->execute([$modulo]);
        db()->prepare('UPDATE ' . tbl('corsi_lezioni') . ' SET modulo_id = ?, ordine = ? WHERE id = ?')->execute([$modulo, (int)$st->fetchColumn(), $id]);
    }
    db()->prepare('UPDATE ' . tbl('corsi_lezioni') . ' SET titolo = ?, slug = ?, testo = ?, video_url = ?, materiali = ?, durata = ?, aggiornato = NOW() WHERE id = ?')
        ->execute([$titolo, $slug, $testo, mb_substr($video, 0, 500), json_encode($materiali), membri_testo((string)($d['durata'] ?? $l['durata']), 40), $id]);
}

function corsi_lezione_elimina(int $id): void {
    $l = corsi_lezione($id);
    if (!$l) return;
    if ($l['video_file'] !== '') @unlink(corsi_video_dir() . '/' . basename((string)$l['video_file']));
    db()->prepare('DELETE FROM ' . tbl('corsi_progressi') . ' WHERE lezione_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM ' . tbl('corsi_lezioni') . ' WHERE id = ?')->execute([$id]);
}

// ------------------------------------------------------------
// 2.1: il testo della lezione con l'editor visuale (contenitore "corsi_lezione" dell'editor, includes/editor.php)
// ------------------------------------------------------------

/**
 * Il contenitore dell'editor per le lezioni (chiave 'editor_contenitori' del manifesto). Strada scelta: la lezione resta
 * una riga di corsi_lezioni (non diventa una pagina del sito: niente elenco Contenuti, sitemap, SEO, menu, nessun
 * indirizzo pubblico senza il controllo dell'accesso) e l'editor la apre con lo stesso motore delle pagine: stessi
 * widget, stessa validazione (editor_valida), stesse versioni (ambito contenitore:corsi_lezione), anteprima nella cornice
 * della lezione. Solo l'amministratore la apre (come tutte le pagine dei Corsi).
 */
function corsi_contenitore(): array {
    return [
        'etichetta' => 'Lezioni dei corsi', 'uno' => 'lezione', 'lettura' => true,
        'riga' => fn(int $id) => corsi_lezione_riga_editor($id),
        'salva' => function (int $id, string $json, bool $pubblica, string $autore = '') { corsi_lezione_salva_struttura($id, $json, $pubblica); },
        'impostazioni' => function (int $id, array $d) { corsi_lezione_salva($id, ['titolo' => (string)($d['titolo'] ?? '')]); },
        'togli' => fn(int $id) => corsi_lezione_togli_editor($id),
        'permesso' => fn() => function_exists('is_admin') && is_admin(),
        'anteprima' => fn(array $riga) => corsi_lezione_cornice((int)$riga['id']),
    ];
}

/** La lezione nella forma che l'editor si aspetta (le chiavi di una pagina). */
function corsi_lezione_riga_editor(int $id): ?array {
    $l = corsi_lezione($id);
    $c = $l ? corsi_leggi((int)$l['corso_id']) : null;
    if (!$l || !$c) return null;
    $percorso = '/corsi/' . $c['slug'] . '/' . $l['slug'] . '/';
    return ['id' => (int)$l['id'], 'title' => (string)$l['titolo'], 'slug' => (string)$l['slug'], 'status' => trim((string)$l['struttura']) !== '' ? 'published' : 'draft',
        'struttura' => $l['struttura'], 'struttura_bozza' => $l['struttura_bozza'], 'content' => (string)$l['testo'], 'html' => (string)$l['testo'],
        'percorso' => $percorso, 'vedi' => cms_sito_base() . $percorso . '?preview=1', 'scheda' => corsi_admin_url('lezione', ['id' => (int)$l['id']])];
}

/** Scrive l'albero della lezione: la bozza, oppure (pubblicando) la versione che vedono i membri, togliendo la bozza. */
function corsi_lezione_salva_struttura(int $id, string $json, bool $pubblica): void {
    if ($pubblica) db()->prepare('UPDATE ' . tbl('corsi_lezioni') . ' SET struttura = ?, struttura_bozza = NULL, struttura_aggiornata = NOW(), aggiornato = NOW() WHERE id = ?')->execute([$json, $id]);
    else db()->prepare('UPDATE ' . tbl('corsi_lezioni') . ' SET struttura_bozza = ?, struttura_aggiornata = NOW() WHERE id = ?')->execute([$json, $id]);
}

/** "Torna al contenuto della scheda" dell'editor: la lezione torna al testo HTML di prima (le versioni restano). */
function corsi_lezione_togli_editor(int $id): void {
    db()->prepare('UPDATE ' . tbl('corsi_lezioni') . ' SET struttura = NULL, struttura_bozza = NULL, struttura_aggiornata = NULL WHERE id = ?')->execute([$id]);
}

/** La lezione usa l'editor visuale? 'pubblicata', 'bozza' (solo bozza o bozza sopra la pubblicata), oppure '' (testo di prima). */
function corsi_lezione_editor_stato(array $l): string {
    if (trim((string)($l['struttura_bozza'] ?? '')) !== '') return 'bozza';
    return trim((string)($l['struttura'] ?? '')) !== '' ? 'pubblicata' : '';
}

/**
 * Prima di aprire l'editor: se la lezione non ha ancora un albero, lo crea dal testo di prima, in bozza (i membri vedono il
 * testo di prima finché non si preme Pubblica). Il testo entra in un widget Testo se il widget lo tiene tutto (lo stesso
 * HTML ripulito con le regole del widget e con quelle della lezione); altrimenti (tabelle, video incorporati, immagini con
 * attributi che il widget Testo toglie) in un widget HTML, intero: niente si perde.
 */
function corsi_lezione_prepara_editor(int $id): void {
    $l = corsi_lezione($id);
    if (!$l || corsi_lezione_editor_stato($l) !== '') return;
    require_once cms_radice() . '/includes/editor.php';
    require_once cms_radice() . '/includes/sicurezza-html.php';
    $html = trim((string)$l['testo']);
    if ($html === '') $w = editor_widget('testo', ['contenuto' => '<p>Scrivi qui il testo della lezione.</p>', 'margine_sotto' => ['d' => 0]]);
    elseif (corsi_html_uguale(editor_ricco_pulito($html), sicurezza_html_pulito($html, 'articolo'))) $w = editor_widget('testo', ['contenuto' => $html, 'margine_sotto' => ['d' => 0]]);
    else $w = editor_widget('html', ['codice' => $html, 'margine_sotto' => ['d' => 0]]);
    $albero = editor_valida(['elementi' => [editor_sezione([$w], ['larghezza' => 'stretta', 'spazio_sopra' => ['d' => 8], 'spazio_sotto' => ['d' => 24]])]]);
    // Con il salvataggio normale dell'editor: resta anche la prima versione.
    editor_salva($id, $albero, false, (string)(function_exists('current_user') ? (current_user()['username'] ?? '') : ''), $html === '' ? 'lezione nuova' : 'dal testo di prima', 'corsi_lezione');
}

/** Due HTML uguali a meno di spazi e del modo di chiudere i tag vuoti. */
function corsi_html_uguale(string $a, string $b): bool {
    $n = fn(string $x) => (string)preg_replace(['/\s+/', '~\s*/>~', '/>\s+</'], [' ', '>', '><'], trim($x));
    return $n($a) === $n($b);
}

/** L'albero della lezione da mostrare: quello pubblicato; nell'anteprima dell'amministratore, senza pubblicato, la bozza. */
function corsi_lezione_albero(array $l, bool $anteprima = false): ?array {
    if (corsi_lezione_editor_stato($l) === '') return null;
    require_once cms_radice() . '/includes/editor.php';
    $a = editor_decodifica((string)($l['struttura'] ?? ''));
    if (!$a && $anteprima) $a = editor_decodifica((string)($l['struttura_bozza'] ?? ''));
    return $a;
}

/** La testa della lezione (briciole, modulo e numero, titolo, durata): la stessa sul sito e nella tela dell'editor. */
function corsi_lezione_testa_html(array $corso, array $l): string {
    $lezioni = corsi_lezioni((int)$corso['id']);
    $i = (int)array_search((int)$l['id'], array_map(fn($x) => (int)$x['id'], $lezioni), true);
    $mod = corsi_modulo((int)$l['modulo_id']);
    return '<p class="corsi-briciole"><a href="/corsi/">Corsi</a> &rsaquo; <a href="/corsi/' . h($corso['slug']) . '/">' . h($corso['titolo']) . '</a></p>'
        . '<header class="corsi-testa"><span class="occhiello">' . h((string)($mod['titolo'] ?? '')) . ' &middot; lezione ' . ($i + 1) . ' di ' . count($lezioni) . '</span><h1>' . h($l['titolo']) . '</h1>'
        . ($l['durata'] !== '' ? '<p class="corsi-numeri">' . h($l['durata']) . '</p>' : '') . '</header>';
}

/** La cornice della tela dell'editor: la testa della lezione sopra, un segnaposto per video e materiali, e il foglio dei corsi. */
function corsi_lezione_cornice(int $id): array {
    $l = corsi_lezione($id);
    $c = $l ? corsi_leggi((int)$l['corso_id']) : null;
    if (!$l || !$c) return [];
    $video = $l['video_url'] !== '' || $l['video_file'] !== '';
    return ['prima' => '<div class="wrap corsi-pagina corsi-lezione">' . corsi_lezione_testa_html($c, $l) . ($video ? '<p class="corsi-numeri">&#9654; Qui il membro vede il video della lezione (lo cambi dalla pagina della lezione).</p>' : '') . '</div>',
        'dopo' => '<div class="wrap corsi-pagina corsi-lezione corsi-lezione-fondo"><p class="corsi-numeri">Sotto il testo: i materiali da scaricare, "Segna come completata" e le frecce per le lezioni.</p></div>',
        'testa' => '<link rel="stylesheet" href="' . h(cms_modulo_url('corsi') . '/assets/corsi.css?v=' . (int)@filemtime(dirname(__DIR__) . '/assets/corsi.css')) . '">'];
}

// ------------------------------------------------------------
// Ordine di moduli e lezioni
// ------------------------------------------------------------

/**
 * 2.1: l'ordine nuovo del programma dopo un trascinamento: [['modulo' => id, 'lezioni' => [id, ...]], ...] con tutti i
 * moduli e tutte le lezioni del corso, ognuno una volta. Una lezione può passare in un altro modulo dello stesso corso.
 * Tutto o niente: un id di un altro corso, un id che manca o ripetuto, e non cambia niente. Ritorna '' oppure l'errore.
 */
function corsi_riordina(int $corso, mixed $ordine): string {
    if (!is_array($ordine) || !$ordine || count($ordine) > 500) return 'L\'ordine non è leggibile.';
    $moduli = array_map(fn($m) => (int)$m['id'], corsi_moduli($corso));
    $st = db()->prepare('SELECT id FROM ' . tbl('corsi_lezioni') . ' WHERE corso_id = ?'); $st->execute([$corso]);
    $lezioni = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    $vistiM = []; $vistiL = []; $piano = [];
    foreach (array_values($ordine) as $x) {
        if (!is_array($x) || !is_int($x['modulo'] ?? null) || !is_array($x['lezioni'] ?? null)) return 'L\'ordine non è leggibile.';
        $m = $x['modulo'];
        if (!in_array($m, $moduli, true) || isset($vistiM[$m])) return 'Un modulo non è di questo corso.';
        $vistiM[$m] = true;
        $ls = [];
        foreach (array_values($x['lezioni']) as $id) {
            if (!is_int($id) || !in_array($id, $lezioni, true) || isset($vistiL[$id])) return 'Una lezione non è di questo corso.';
            $vistiL[$id] = true;
            $ls[] = $id;
        }
        $piano[] = [$m, $ls];
    }
    if (count($vistiM) !== count($moduli) || count($vistiL) !== count($lezioni)) return 'Mancano dei moduli o delle lezioni: ricarica la pagina e riprova.';
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $um = $pdo->prepare('UPDATE ' . tbl('corsi_moduli') . ' SET ordine = ? WHERE id = ? AND corso_id = ?');
        $ul = $pdo->prepare('UPDATE ' . tbl('corsi_lezioni') . ' SET modulo_id = ?, ordine = ? WHERE id = ? AND corso_id = ?');
        foreach ($piano as $k => [$m, $ls]) {
            $um->execute([$k + 1, $m, $corso]);
            foreach ($ls as $j => $id) $ul->execute([$m, $j + 1, $id, $corso]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    return '';
}

/** Sposta una lezione (o un modulo) di un posto in su o in giù, scambiando l'ordine con la vicina. */
function corsi_sposta(string $cosa, int $id, int $verso): void {
    if ($cosa === 'modulo') {
        $x = corsi_modulo($id); if (!$x) return;
        $fratelli = corsi_moduli((int)$x['corso_id']); $tab = 'corsi_moduli';
    } else {
        $x = corsi_lezione($id); if (!$x) return;
        $st = db()->prepare('SELECT * FROM ' . tbl('corsi_lezioni') . ' WHERE modulo_id = ? ORDER BY ordine, id'); $st->execute([(int)$x['modulo_id']]);
        $fratelli = $st->fetchAll(); $tab = 'corsi_lezioni';
    }
    $ids = array_map(fn($r) => (int)$r['id'], $fratelli);
    $i = array_search($id, $ids, true);
    $j = $i === false ? false : $i + ($verso < 0 ? -1 : 1);
    if ($i === false || $j < 0 || $j >= count($ids)) return;
    [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
    $up = db()->prepare('UPDATE ' . tbl($tab) . ' SET ordine = ? WHERE id = ?');
    foreach ($ids as $k => $v) $up->execute([$k + 1, $v]);
}

function corsi_modulo_elimina(int $id): void {
    $m = corsi_modulo($id);
    if (!$m) return;
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('corsi_lezioni') . ' WHERE modulo_id = ?'); $st->execute([$id]);
    if ((int)$st->fetchColumn() > 0) throw new RuntimeException('Il modulo ha ancora delle lezioni: spostale in un altro modulo o eliminale, poi elimina il modulo.');
    if (count(corsi_moduli((int)$m['corso_id'])) <= 1) throw new RuntimeException('Un corso ha almeno un modulo.');
    db()->prepare('DELETE FROM ' . tbl('corsi_moduli') . ' WHERE id = ?')->execute([$id]);
}

// ------------------------------------------------------------
// Video
// ------------------------------------------------------------

/** L'indirizzo da incorporare per un video di YouTube o di Vimeo, oppure null se l'indirizzo non è di uno dei due. */
function corsi_video_embed(string $url): ?string {
    $url = trim($url);
    if (strlen($url) > 500 || !preg_match('~^https?://~i', $url)) return null;
    $p = parse_url($url);
    if (!$p || empty($p['host']) || isset($p['user']) || isset($p['pass']) || isset($p['port'])) return null;
    $host = strtolower($p['host']);
    $path = (string)($p['path'] ?? '');
    parse_str((string)($p['query'] ?? ''), $q);
    $yt = null;
    if (in_array($host, ['www.youtube.com', 'youtube.com', 'm.youtube.com', 'www.youtube-nocookie.com', 'youtube-nocookie.com'], true)) {
        if ($path === '/watch' && is_string($q['v'] ?? null)) $yt = $q['v'];
        elseif (preg_match('~^/(?:embed|shorts|live)/([^/]+)/?$~', $path, $m)) $yt = $m[1];
    } elseif ($host === 'youtu.be' && preg_match('~^/([^/]+)/?$~', $path, $m)) $yt = $m[1];
    if ($yt !== null) return preg_match('/^[A-Za-z0-9_-]{11}$/', $yt) ? 'https://www.youtube-nocookie.com/embed/' . $yt : null;
    if (in_array($host, ['vimeo.com', 'www.vimeo.com'], true) && preg_match('~^/(\d{5,12})/?$~', $path, $m)) return 'https://player.vimeo.com/video/' . $m[1];
    if ($host === 'player.vimeo.com' && preg_match('~^/video/(\d{5,12})/?$~', $path, $m)) return 'https://player.vimeo.com/video/' . $m[1];
    return null;
}

/** La cartella dei video caricati: nome a caso, ricordato nelle impostazioni, chiusa al web. */
function corsi_video_dir(): string {
    $nome = (string)get_setting('corsi_video_cartella', '');
    if (!preg_match('/^corsi-[a-f0-9]{16}$/', $nome)) { $nome = 'corsi-' . bin2hex(random_bytes(8)); save_setting('corsi_video_cartella', $nome); }
    $d = cms_uploads_dir() . '/' . $nome;
    if (!is_dir($d)) @mkdir($d, 0755, true);
    if (!is_file($d . '/.htaccess')) @file_put_contents($d . '/.htaccess', "# Video dei corsi di plumeCMS: si vedono solo dal sito, a chi segue il corso.\nRequire all denied\n<IfModule !mod_authz_core.c>\n  Deny from all\n</IfModule>\nOptions -Indexes\n");
    if (!is_file($d . '/index.html')) @file_put_contents($d . '/index.html', '');
    return $d;
}

/** Il file caricato è davvero un video mp4 o webm? Si guarda l'inizio del file, non il nome. */
function corsi_video_ok(string $percorso, string $ext): bool {
    $t = (string)@file_get_contents($percorso, false, null, 0, 16);
    if ($ext === 'mp4') return strlen($t) >= 12 && substr($t, 4, 4) === 'ftyp';
    if ($ext === 'webm') return str_starts_with($t, "\x1A\x45\xDF\xA3");
    return false;
}

/** Un video caricato dal pannello ($_FILES['video']) per una lezione. Ritorna '' se va bene, altrimenti il motivo. */
function corsi_video_carica($f, int $lezione): string {
    $l = corsi_lezione($lezione);
    if (!$l) return 'Lezione non trovata.';
    if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return '';
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) return 'Il video supera il limite di caricamento del server (' . ini_get('upload_max_filesize') . '). Mettilo su YouTube o Vimeo e incolla qui l\'indirizzo, oppure chiedi all\'hosting di alzare il limite.';
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string)$f['tmp_name'])) return 'Caricamento del video non riuscito: riprova.';
    $ext = strtolower(pathinfo(basename((string)$f['name']), PATHINFO_EXTENSION));
    if (!isset(CORSI_VIDEO_TIPI[$ext])) return 'Si caricano video .mp4 o .webm.';
    if (!corsi_video_ok((string)$f['tmp_name'], $ext)) return 'Il file non è un video .' . $ext . ': non è stato caricato.';
    $nome = 'lezione-' . $lezione . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file((string)$f['tmp_name'], corsi_video_dir() . '/' . $nome)) return 'Non si è potuto scrivere il video sul server.';
    @chmod(corsi_video_dir() . '/' . $nome, 0644);
    if ($l['video_file'] !== '') @unlink(corsi_video_dir() . '/' . basename((string)$l['video_file']));
    db()->prepare('UPDATE ' . tbl('corsi_lezioni') . ' SET video_file = ?, aggiornato = NOW() WHERE id = ?')->execute([$nome, $lezione]);
    return '';
}

function corsi_video_togli(int $lezione): void {
    $l = corsi_lezione($lezione);
    if (!$l || $l['video_file'] === '') return;
    @unlink(corsi_video_dir() . '/' . basename((string)$l['video_file']));
    db()->prepare('UPDATE ' . tbl('corsi_lezioni') . " SET video_file = '' WHERE id = ?")->execute([$lezione]);
}

/** Manda un video caricato, anche a pezzi (Range): così si può andare avanti e indietro. */
function corsi_manda_video(string $percorso): never {
    $ext = strtolower(pathinfo($percorso, PATHINFO_EXTENSION));
    $peso = (int)filesize($percorso);
    $da = 0; $a = $peso - 1;
    header('Accept-Ranges: bytes');
    header('Content-Type: ' . (CORSI_VIDEO_TIPI[$ext] ?? 'application/octet-stream'));
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex');
    header('Content-Disposition: inline');
    sicurezza_intestazioni_base();
    $range = (string)($_SERVER['HTTP_RANGE'] ?? '');
    if ($range !== '') {
        if (!preg_match('/^bytes=(\d*)-(\d*)$/', $range, $m) || ($m[1] === '' && $m[2] === '')) { http_response_code(416); header("Content-Range: bytes */$peso"); exit; }
        if ($m[1] === '') { $da = max(0, $peso - (int)$m[2]); }
        else { $da = (int)$m[1]; if ($m[2] !== '') $a = min($a, (int)$m[2]); }
        if ($da > $a || $da >= $peso) { http_response_code(416); header("Content-Range: bytes */$peso"); exit; }
        http_response_code(206);
        header("Content-Range: bytes $da-$a/$peso");
    }
    header('Content-Length: ' . ($a - $da + 1));
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') exit;
    $fh = fopen($percorso, 'rb');
    fseek($fh, $da);
    $resto = $a - $da + 1;
    while ($resto > 0 && !feof($fh)) { $pezzo = fread($fh, (int)min(262144, $resto)); echo $pezzo; $resto -= strlen($pezzo); flush(); }
    fclose($fh);
    exit;
}

// ------------------------------------------------------------
// Accesso, iscritti, avanzamento
// ------------------------------------------------------------

/** Il membro può seguire il corso? Corso pubblicato, membro attivo, e (se il corso è "assegnati") assegnato. */
function corsi_puo(array $corso, ?array $membro): bool {
    if (!$membro || $corso['stato'] !== 'pubblicato' || ($membro['stato'] ?? '') !== 'attivo') return false;
    if ($corso['accesso'] === 'tutti') return true;
    $st = db()->prepare('SELECT assegnato FROM ' . tbl('corsi_iscritti') . ' WHERE corso_id = ? AND membro_id = ?');
    $st->execute([(int)$corso['id'], (int)$membro['id']]);
    return (int)$st->fetchColumn() === 1;
}

function corsi_assegna(int $corso, int $membro, bool $si): void {
    corsi_schema();
    if ($si) db()->prepare('INSERT INTO ' . tbl('corsi_iscritti') . ' (corso_id, membro_id, assegnato) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE assegnato = 1')->execute([$corso, $membro]);
    else db()->prepare('UPDATE ' . tbl('corsi_iscritti') . ' SET assegnato = 0 WHERE corso_id = ? AND membro_id = ?')->execute([$corso, $membro]);
}

/** Gli iscritti del corso (chi l'ha cominciato o a chi è assegnato), con nome, email e lezioni fatte. */
function corsi_iscritti(int $corso): array {
    corsi_schema();
    $st = db()->prepare('SELECT i.*, m.nome, m.email, m.stato AS membro_stato,
        (SELECT COUNT(*) FROM ' . tbl('corsi_progressi') . ' p JOIN ' . tbl('corsi_lezioni') . ' l ON l.id = p.lezione_id WHERE p.membro_id = i.membro_id AND l.corso_id = i.corso_id) AS fatte,
        (SELECT codice FROM ' . tbl('corsi_certificati') . ' c WHERE c.corso_id = i.corso_id AND c.membro_id = i.membro_id) AS certificato
        FROM ' . tbl('corsi_iscritti') . ' i JOIN ' . tbl('membri') . ' m ON m.id = i.membro_id WHERE i.corso_id = ? ORDER BY m.nome, m.email');
    $st->execute([$corso]);
    return $st->fetchAll();
}

/** Gli id delle lezioni del corso completate dal membro. */
function corsi_completate(int $membro, int $corso): array {
    $st = db()->prepare('SELECT p.lezione_id FROM ' . tbl('corsi_progressi') . ' p JOIN ' . tbl('corsi_lezioni') . ' l ON l.id = p.lezione_id WHERE p.membro_id = ? AND l.corso_id = ?');
    $st->execute([$membro, $corso]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/** Quanto ha fatto: ['fatte', 'totale', 'percento', 'prossima' (la prima lezione da fare, o l'ultima vista), 'completato']. */
function corsi_avanzamento(int $membro, array $corso): array {
    $lezioni = corsi_lezioni((int)$corso['id']);
    $fatte = array_flip(corsi_completate($membro, (int)$corso['id']));
    $n = count(array_filter($lezioni, fn($l) => isset($fatte[(int)$l['id']])));
    $st = db()->prepare('SELECT ultima_lezione FROM ' . tbl('corsi_iscritti') . ' WHERE corso_id = ? AND membro_id = ?');
    $st->execute([(int)$corso['id'], $membro]);
    $ultima = (int)$st->fetchColumn();
    $prossima = null;
    // Riprendi da dove eri: la prima lezione non fatta dopo l'ultima vista, altrimenti la prima non fatta del corso.
    $dopo = false;
    foreach ($lezioni as $l) { if ($dopo && !isset($fatte[(int)$l['id']])) { $prossima = $l; break; } if ((int)$l['id'] === $ultima) { $dopo = true; if (!isset($fatte[$ultima])) { $prossima = $l; break; } } }
    if (!$prossima) foreach ($lezioni as $l) if (!isset($fatte[(int)$l['id']])) { $prossima = $l; break; }
    $tot = count($lezioni);
    return ['fatte' => $n, 'totale' => $tot, 'percento' => $tot ? (int)floor($n * 100 / $tot) : 0, 'prossima' => $prossima, 'completato' => $tot > 0 && $n === $tot, 'iniziato' => $ultima > 0 || $n > 0];
}

/** Il membro apre una lezione: ricordiamo dove è arrivato (per "Riprendi da dove eri"). */
function corsi_segna_visita(int $membro, array $lezione): void {
    db()->prepare('INSERT INTO ' . tbl('corsi_iscritti') . ' (corso_id, membro_id, iniziato, ultimo, ultima_lezione) VALUES (?, ?, NOW(), NOW(), ?)
        ON DUPLICATE KEY UPDATE iniziato = COALESCE(iniziato, NOW()), ultimo = NOW(), ultima_lezione = VALUES(ultima_lezione)')
        ->execute([(int)$lezione['corso_id'], $membro, (int)$lezione['id']]);
}

/** Segna (o toglie) una lezione come completata. Se il corso è finito, nasce il certificato. */
function corsi_completa(array $membro, array $lezione, bool $si): void {
    if ($si) db()->prepare('INSERT IGNORE INTO ' . tbl('corsi_progressi') . ' (membro_id, lezione_id, completata) VALUES (?, ?, NOW())')->execute([(int)$membro['id'], (int)$lezione['id']]);
    else db()->prepare('DELETE FROM ' . tbl('corsi_progressi') . ' WHERE membro_id = ? AND lezione_id = ?')->execute([(int)$membro['id'], (int)$lezione['id']]);
    $corso = corsi_leggi((int)$lezione['corso_id']);
    if (!$corso) return;
    $av = corsi_avanzamento((int)$membro['id'], $corso);
    db()->prepare('UPDATE ' . tbl('corsi_iscritti') . ' SET completato = ' . ($av['completato'] ? 'COALESCE(completato, NOW())' : 'NULL') . ' WHERE corso_id = ? AND membro_id = ?')->execute([(int)$corso['id'], (int)$membro['id']]);
    if ($av['completato']) {
        $nuovo = false;
        $cert = corsi_certificato_crea($membro, $corso, $nuovo);
        // 3.6.0: solo quando il certificato nasce adesso (una volta per membro e corso): tag, automazioni "Completa un corso",
        // evento corso_completato. Togliere poi la spunta a una lezione non toglie il tag. 3.7.0: e l'avviso firmato corso.completato.
        if ($nuovo) corsi_completato($membro, $corso, $cert);
    }
}

/** Il nome di un tag scritto nella scheda del corso ('' se vuoto o non valido). */
function corsi_tag_pulito(string $t): string {
    $nucleo = dirname(__DIR__, 3) . '/includes/';
    if (!function_exists('newsletter_tag_nome') && is_file($nucleo . 'newsletter-tag.php')) { require_once $nucleo . 'newsletter.php'; require_once $nucleo . 'newsletter-tag.php'; }
    if (function_exists('newsletter_tag_nome')) return mb_substr(newsletter_tag_nome($t), 0, 60);
    return mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F<>,;]+/u', ' ', strip_tags($t))), 0, 60);
}

/**
 * 3.6.0: un membro ha appena finito un corso (il certificato è nato adesso). Il contatto con la sua email (trovato, o creato
 * "solo nel CRM" se non c'è: chi segue un corso non è per questo iscritto alla newsletter) riceve il tag del corso, partono le
 * automazioni "Completa un corso" (per chi è iscritto, come ogni innesco) e l'evento corso_completato per gli altri addon.
 * Non ferma mai il membro: un errore va nel log.
 */
function corsi_completato(array $membro, array $corso, array $cert = []): void {
    $email = mb_strtolower(trim((string)($membro['email'] ?? '')));
    $iscritto = 0;
    try {
        $nucleo = dirname(__DIR__, 3) . '/includes/';
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && is_file($nucleo . 'newsletter-tag.php')) {
            require_once $nucleo . 'newsletter.php';
            require_once $nucleo . 'newsletter-tag.php';
            require_once $nucleo . 'newsletter-contatti.php';
            if (is_file($nucleo . 'newsletter-flussi.php')) require_once $nucleo . 'newsletter-flussi.php';
            newsletter_schema();
            $iscritto = newsletter_id_da_email($email);
            $tag = (string)($corso['tag'] ?? '');
            if (!$iscritto && $tag !== '' && !newsletter_soppresso($email)) {
                if (function_exists('limiti_lucchetto_prendi') && !limiti_lucchetto_prendi()) throw new RuntimeException('limite dei contatti occupato');
                try {
                    if (!function_exists('limiti_contatti_ammessi') || limiti_contatti_ammessi(1)) {
                        $ora = date('Y-m-d H:i:s');
                        db()->prepare('INSERT INTO ' . tbl('newsletter_iscritti') . " (email, nome, stato, fonte, consenso_versione, creato, aggiornato) VALUES (?, ?, 'solo_crm', 'corsi', '', ?, ?)")
                            ->execute([$email, mb_substr(newsletter_testo_pulito((string)($membro['nome'] ?? ''), 100), 0, 100), $ora, $ora]);
                        $iscritto = (int)db()->lastInsertId();
                        newsletter_storia_scrivi($iscritto, 'creato', 'Ha finito un corso dell\'area riservata (non iscritto alla newsletter)');
                    }
                } finally { if (function_exists('limiti_lucchetto_lascia')) limiti_lucchetto_lascia(); }
            }
            if ($iscritto) {
                newsletter_storia_scrivi($iscritto, 'corso', mb_substr('Ha finito il corso «' . (string)$corso['titolo'] . '»', 0, 255), (int)$corso['id']);
                if ($tag !== '') newsletter_tag_aggiungi($iscritto, [$tag], 'corso «' . mb_substr((string)$corso['titolo'], 0, 80) . '» finito');
                if (function_exists('newsletter_flussi_innesco')) newsletter_flussi_innesco('corso', (int)$corso['id'], $iscritto);
            }
        }
    } catch (Throwable $e) { error_log('corsi: corso completato: ' . $e->getMessage()); }
    try {
        if (function_exists('cms_evento')) cms_evento('corso_completato', ['corso' => (int)$corso['id'], 'titolo' => (string)$corso['titolo'], 'membro' => (int)$membro['id'], 'email' => $email, 'contatto' => $iscritto]);
    } catch (Throwable $e) { error_log('corsi: evento corso_completato: ' . $e->getMessage()); }
    // 3.7.0: l'avviso firmato agli altri programmi (Impostazioni > Collegamenti > Avvisa altri programmi), stesso protocollo dei
    // webhook degli ordini. Id del messaggio fisso per membro e corso: chi riceve scarta i doppioni dei nuovi tentativi.
    try {
        $f = dirname(__DIR__, 3) . '/includes/integrazioni-avvisi.php';
        if (is_file($f)) {
            require_once $f;
            if (integrazioni_avvisi_tutti()) integrazioni_avviso_manda('corso.completato', corsi_avviso_corpo($membro, $corso, $cert, $iscritto), 'corso-' . (int)$corso['id'] . '-' . (int)$membro['id']);
        }
    } catch (Throwable $e) { error_log('corsi: avviso corso.completato: ' . $e->getMessage()); }
}

/** 3.7.0: il corpo dell'avviso corso.completato (senza "evento", che lo aggiunge integrazioni_avviso_manda). */
function corsi_avviso_corpo(array $membro, array $corso, array $cert, int $contatto = 0): array {
    $sito = function_exists('cms_url_sito') ? cms_url_sito() : rtrim((string)(defined('SITO_URL') ? SITO_URL : ''), '/');
    $codice = (string)($cert['codice'] ?? '');
    $quando = (string)($cert['data'] ?? '') !== '' ? strtotime((string)$cert['data']) : time();
    return [
        'corso' => ['id' => (int)$corso['id'], 'titolo' => (string)$corso['titolo'], 'slug' => (string)($corso['slug'] ?? ''), 'tag' => (string)($corso['tag'] ?? '')],
        'persona' => ['email' => mb_strtolower(trim((string)($membro['email'] ?? ''))), 'nome' => (string)($membro['nome'] ?? ''), 'membro_id' => (int)$membro['id'], 'contatto_id' => $contatto ?: null],
        'certificato' => $codice !== '' ? ['codice' => $codice, 'data' => date('c', $quando), 'verifica' => $sito . '/certificato/' . rawurlencode($codice) . '/'] : null,
        'completato_il' => date('c', $quando ?: time()),
    ];
}

/** 3.7.0: un esempio del corpo per "Manda una prova" di Collegamenti (dati inventati, nessun membro vero). */
function corsi_avviso_esempio(): array {
    $sito = function_exists('cms_url_sito') ? cms_url_sito() : '';
    return [
        'corso' => ['id' => 0, 'titolo' => 'Corso di prova', 'slug' => 'corso-di-prova', 'tag' => 'corso-prova'],
        'persona' => ['email' => 'anna@esempio.it', 'nome' => 'Anna Prova', 'membro_id' => 0, 'contatto_id' => null],
        'certificato' => ['codice' => 'PROVA-0000-0000', 'data' => date('c'), 'verifica' => $sito . '/certificato/PROVA-0000-0000/'],
        'completato_il' => date('c'),
    ];
}

// ------------------------------------------------------------
// Certificati
// ------------------------------------------------------------

function corsi_codice_nuovo(): string {
    $c = '';
    for ($i = 0; $i < 12; $i++) $c .= CORSI_ALFABETO[random_int(0, 31)];
    return substr($c, 0, 4) . '-' . substr($c, 4, 4) . '-' . substr($c, 8, 4);
}

/** Il certificato del membro per il corso: c'è già, oppure nasce adesso (con il nome di oggi e la data di oggi). */
function corsi_certificato_crea(array $membro, array $corso, bool &$nuovo = false): array {
    $nuovo = false;
    $c = corsi_certificato_di((int)$membro['id'], (int)$corso['id']);
    if ($c) return $c;
    for ($i = 0; $i < 5; $i++) {
        try {
            db()->prepare('INSERT INTO ' . tbl('corsi_certificati') . ' (codice, corso_id, membro_id, nome, corso_titolo, data) VALUES (?, ?, ?, ?, ?, NOW())')
                ->execute([corsi_codice_nuovo(), (int)$corso['id'], (int)$membro['id'], (string)($membro['nome'] ?: $membro['email']), (string)$corso['titolo']]);
            $nuovo = true; // 3.6.0: la riga è di questa richiesta (con due richieste insieme, la seconda trova il doppione: 23000)
            break;
        } catch (PDOException $e) {
            if ((string)$e->getCode() !== '23000') throw $e;
            if ($c = corsi_certificato_di((int)$membro['id'], (int)$corso['id'])) return $c;
        }
    }
    return corsi_certificato_di((int)$membro['id'], (int)$corso['id']) ?? [];
}

function corsi_certificato_di(int $membro, int $corso): ?array {
    $st = db()->prepare('SELECT * FROM ' . tbl('corsi_certificati') . ' WHERE membro_id = ? AND corso_id = ?'); $st->execute([$membro, $corso]);
    return $st->fetch() ?: null;
}

/** Un certificato dal suo codice pubblico (maiuscole o minuscole, con o senza trattini). */
function corsi_certificato_per_codice(string $codice): ?array {
    $c = strtoupper(preg_replace('/[\s-]+/', '', $codice) ?? '');
    if (!preg_match('/^[' . CORSI_ALFABETO . ']{12}$/', $c)) return null;
    corsi_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('corsi_certificati') . ' WHERE codice = ?');
    $st->execute([substr($c, 0, 4) . '-' . substr($c, 4, 4) . '-' . substr($c, 8, 4)]);
    return $st->fetch() ?: null;
}

/** Un membro cancellato: via avanzamento, assegnazioni e certificati. */
function corsi_dimentica_membro(int $id): void {
    corsi_schema();
    foreach (['corsi_progressi', 'corsi_iscritti', 'corsi_certificati'] as $t) db()->prepare('DELETE FROM ' . tbl($t) . ' WHERE membro_id = ?')->execute([$id]);
}
