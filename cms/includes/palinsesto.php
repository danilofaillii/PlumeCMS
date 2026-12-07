<?php
/**
 * 3.2.0: il Palinsesto delle pagine. Manuale tecnico, capitolo 84.
 *
 * Per una pagina si preparano versioni intere (un albero dell'editor completo) con una data di inizio, una data di fine
 * facoltativa e, facoltative, giorni della settimana e fasce orarie. Sul sito esce la versione che vale adesso; dove nessuna
 * vale, la pagina pubblicata di sempre. Restano sempre quelli della pagina: indirizzo, titolo nel menu, titolo e descrizione per
 * Google, robots, canonical, Open Graph, JSON-LD (anche le domande frequenti dei widget: si prendono dalla pagina di sempre),
 * briciole, header e footer. Cambia solo il disegno (HTML e CSS dell'editor).
 *
 * Tabella {prefisso}palinsesto (palinsesto_installa): una riga per versione. Ore sempre nel fuso del sito (config.php imposta il
 * fuso di PHP; le DATETIME sono scritte in quel fuso). Stato: 'bozza' (non esce) o 'programmata' (esce alle date scelte).
 * Fasce (JSON): {"giorni":[0..6] (0 = domenica, come date('w')), "fasce":[{"da":"11:00","a":"15:00"}, ...]} (fino a 4 fasce;
 * senza fasce: tutto il giorno nei giorni scelti); NULL = tutti i giorni a tutte le ore.
 *
 * Il sito non legge la tabella se l'impostazione palinsesto_n (versioni programmate, fuori dal cestino) è 0: una sola lettura
 * delle impostazioni, come media_alt_n. Con versioni programmate: una query per richiesta con tutte le righe leggere (senza
 * gli alberi) e una per l'albero della versione che vale adesso.
 *
 * Orologio: palinsesto_adesso(). Sul sito l'ora vera; con ?preview=1&palinsesto_al=AAAA-MM-GGTHH:MM e la sessione di un
 * amministratore il momento scelto (tutte le pagine, i link interni si portano dietro il momento); per le prove la costante
 * CMS_PALINSESTO_ADESSO del config ('AAAA-MM-GG HH:MM:SS'), che con CMS_PALINSESTO_DA (un timestamp) cammina: il momento
 * scelto più i secondi passati da CMS_PALINSESTO_DA.
 */

const PALINSESTO_SCHEMA = '3.2.0-1';
const PALINSESTO_MAX_FASCE = 4;
const PALINSESTO_COMPRIMI_OLTRE = 65536;
const PALINSESTO_GIORNI = [1 => 'lun', 2 => 'mar', 3 => 'mer', 4 => 'gio', 5 => 'ven', 6 => 'sab', 0 => 'dom'];
const PALINSESTO_GIORNI_LUNGHI = [0 => 'domenica', 1 => 'lunedì', 2 => 'martedì', 3 => 'mercoledì', 4 => 'giovedì', 5 => 'venerdì', 6 => 'sabato'];
const PALINSESTO_PULIZIA_GIORNI = 90;

// ------------------------------------------------------------
// Tabella e contatore
// ------------------------------------------------------------

/** Crea la tabella (primo uso, installatore). Idempotente; utf8mb4; provata con sql_mode stretto (nessun DEFAULT su testi lunghi). */
function palinsesto_installa(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    if (get_setting('palinsesto_schema', '') === PALINSESTO_SCHEMA) return;
    db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('palinsesto') . " (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `tipo` VARCHAR(20) NOT NULL DEFAULT 'pagine',
        `contenuto_id` INT(11) NOT NULL DEFAULT 0,
        `nome` VARCHAR(150) NOT NULL DEFAULT '',
        `struttura` LONGBLOB NULL,
        `compresso` TINYINT(1) NOT NULL DEFAULT 0,
        `dal` DATETIME NOT NULL,
        `al` DATETIME NULL,
        `fasce` TEXT NULL,
        `stato` VARCHAR(20) NOT NULL DEFAULT 'bozza',
        `autore` VARCHAR(100) NOT NULL DEFAULT '',
        `creato` DATETIME NOT NULL,
        `modificato` DATETIME NOT NULL,
        `base_impronta` CHAR(40) NOT NULL DEFAULT '',
        `base_struttura` LONGBLOB NULL,
        `base_compresso` TINYINT(1) NOT NULL DEFAULT 0,
        `cestino` DATETIME NULL,
        PRIMARY KEY (`id`), KEY `contenuto` (`tipo`, `contenuto_id`), KEY `dal` (`dal`), KEY `al` (`al`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    save_setting('palinsesto_schema', PALINSESTO_SCHEMA);
}

/** Ricalcola il contatore che tiene il sito senza query quando non ci sono versioni programmate. */
function palinsesto_ricalcola(): int {
    palinsesto_installa();
    $n = (int)db()->query('SELECT COUNT(*) FROM ' . tbl('palinsesto') . " WHERE stato = 'programmata' AND cestino IS NULL")->fetchColumn();
    save_setting('palinsesto_n', (string)$n);
    palinsesto_svuota_pronte('palinsesto');
    return $n;
}

/** Ogni cambio del palinsesto svuota le pagine pronte (includes/pagine-pronte.php): la pagina servita deve essere quella giusta. */
function palinsesto_svuota_pronte(string $motivo): void {
    if (!function_exists('pp_svuota') && is_file(__DIR__ . '/pagine-pronte.php')) require_once __DIR__ . '/pagine-pronte.php';
    if (function_exists('pp_svuota')) { try { pp_svuota($motivo); } catch (Throwable $e) { error_log('palinsesto, pagine pronte: ' . $e->getMessage()); } }
}

/** Quante versioni programmate ci sono (dall'impostazione, letta una volta per richiesta). */
function palinsesto_n(): int {
    static $n = null;
    if ($n === null) $n = (int)(function_exists('cms_impostazione') ? cms_impostazione('palinsesto_n', '0') : get_setting('palinsesto_n', '0'));
    return $n;
}

// ------------------------------------------------------------
// L'orologio
// ------------------------------------------------------------

/** Un momento scritto come 'AAAA-MM-GG HH:MM[:SS]' o 'AAAA-MM-GGTHH:MM' nel fuso del sito; null se non è una data vera. */
function palinsesto_ts(?string $s): ?int {
    $s = trim((string)$s);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})(?::(\d{2}))?$/', $s, $m)) return null;
    [$y, $mo, $d, $h, $mi, $se] = [(int)$m[1], (int)$m[2], (int)$m[3], (int)$m[4], (int)$m[5], (int)($m[6] ?? 0)];
    if ($y < 2000 || $y > 2100 || !checkdate($mo, $d, $y) || $h > 23 || $mi > 59 || $se > 59) return null;
    $t = mktime($h, $mi, $se, $mo, $d, $y);
    return $t === false ? null : $t;
}

/** Il momento dell'anteprima chiesto da un amministratore (?preview=1&palinsesto_al=...), oppure null. */
function palinsesto_anteprima_al(): ?int {
    static $al = false;
    if ($al !== false) return $al;
    $al = null;
    $v = $_GET['palinsesto_al'] ?? null;
    if (!is_string($v) || !defined('SITO_ANTEPRIMA') || !SITO_ANTEPRIMA) return $al;
    $t = palinsesto_ts($v);
    if ($t === null || !palinsesto_e_admin()) return $al;
    return $al = $t;
}

/** Chi guarda il sito è un amministratore collegato (non un redattore)? Solo per l'anteprima del palinsesto. */
function palinsesto_e_admin(): bool {
    if (function_exists('is_admin') && function_exists('is_logged_in') && is_logged_in()) return is_admin();
    $uid = (int)($_SESSION['admin_user_id'] ?? 0);
    if ($uid <= 0 || !empty($_SESSION['area'])) return false;
    try {
        $st = db()->prepare('SELECT role FROM ' . tbl('users') . ' WHERE id = ?');
        $st->execute([$uid]);
        $r = $st->fetchColumn();
        return $r !== false && (string)$r === 'admin';
    } catch (Throwable $e) { return false; }
}

/** L'ora del palinsesto: quella vera, quella dell'anteprima, o quella di prova del config. */
function palinsesto_adesso(): int {
    $al = palinsesto_anteprima_al();
    if ($al !== null) return $al;
    if (defined('CMS_PALINSESTO_ADESSO') && ($t = palinsesto_ts((string)CMS_PALINSESTO_ADESSO)) !== null) {
        return $t + (defined('CMS_PALINSESTO_DA') ? max(0, time() - (int)CMS_PALINSESTO_DA) : 0);
    }
    return time();
}

// ------------------------------------------------------------
// Lettura e scrittura delle righe
// ------------------------------------------------------------

/**
 * Un albero oltre 64 KB si comprime e si scrive in base64 (compresso = 1): resta testo semplice, così copia, snapshot e cambio di
 * database (che scrivono i valori come stringhe SQL) lo portano intatto anche su una connessione utf8mb4.
 */
function palinsesto_impacchetta(string $json): array {
    if (strlen($json) > PALINSESTO_COMPRIMI_OLTRE && function_exists('gzcompress')) return [base64_encode(gzcompress($json, 6)), 1];
    return [$json, 0];
}

function palinsesto_spacchetta($blob, $compresso): string {
    if ($blob === null || $blob === '') return '';
    if ((int)$compresso) { $z = base64_decode((string)$blob, true); $b = $z === false ? false : @gzuncompress($z); return $b === false ? '' : $b; }
    return (string)$blob;
}

/** Le fasce di una riga, ripulite: ['giorni' => [...], 'fasce' => [[da, a]...]] oppure null (sempre). */
function palinsesto_fasce($json): ?array {
    $d = is_array($json) ? $json : json_decode((string)$json, true);
    if (!is_array($d)) return null;
    $g = array_values(array_unique(array_filter(array_map('intval', (array)($d['giorni'] ?? [])), fn($x) => $x >= 0 && $x <= 6)));
    sort($g);
    $f = [];
    foreach ((array)($d['fasce'] ?? []) as $x) {
        if (!is_array($x)) continue;
        $da = palinsesto_minuti((string)($x['da'] ?? '')); $a = palinsesto_minuti((string)($x['a'] ?? ''));
        if ($da === null || $a === null || $a <= $da) continue;
        $f[] = ['da' => palinsesto_hhmm($da), 'a' => palinsesto_hhmm($a)];
        if (count($f) >= PALINSESTO_MAX_FASCE) break;
    }
    if (!$g) return null;
    return ['giorni' => $g, 'fasce' => $f];
}

/** "11:30" in minuti dalla mezzanotte (da 0 a 1440, "24:00" ammesso come fine); null se non è un'ora. */
function palinsesto_minuti(string $s): ?int {
    if (!preg_match('/^(\d{1,2}):(\d{2})$/', trim($s), $m)) return null;
    $h = (int)$m[1]; $mi = (int)$m[2];
    if ($mi > 59 || $h > 24 || ($h === 24 && $mi > 0)) return null;
    return $h * 60 + $mi;
}

function palinsesto_hhmm(int $min): string {
    return sprintf('%02d:%02d', intdiv($min, 60), $min % 60);
}

/** Una riga con i campi già pronti (timestamp, fasce decodificate). Senza gli alberi se $leggera. */
function palinsesto_prepara(array $r, bool $leggera = true): array {
    $o = [
        'id' => (int)$r['id'], 'tipo' => (string)$r['tipo'], 'contenuto_id' => (int)$r['contenuto_id'], 'nome' => (string)$r['nome'],
        'dal' => (string)$r['dal'], 'al' => $r['al'] !== null ? (string)$r['al'] : null,
        'dal_ts' => (int)strtotime((string)$r['dal']), 'al_ts' => $r['al'] !== null ? (int)strtotime((string)$r['al']) : null,
        'fasce' => palinsesto_fasce($r['fasce'] ?? null), 'stato' => (string)$r['stato'], 'autore' => (string)($r['autore'] ?? ''),
        'creato' => (string)($r['creato'] ?? ''), 'modificato' => (string)($r['modificato'] ?? ''), 'base_impronta' => (string)($r['base_impronta'] ?? ''),
        'cestino' => $r['cestino'] ?? null,
    ];
    if (!$leggera) {
        $o['struttura'] = palinsesto_spacchetta($r['struttura'] ?? null, $r['compresso'] ?? 0);
        $o['base_struttura'] = palinsesto_spacchetta($r['base_struttura'] ?? null, $r['base_compresso'] ?? 0);
    }
    return $o;
}

const PALINSESTO_COLONNE_LEGGERE = 'id, tipo, contenuto_id, nome, dal, al, fasce, stato, autore, creato, modificato, base_impronta, cestino';

/** Una versione intera (con gli alberi), oppure null. */
function palinsesto_leggi(int $id): ?array {
    palinsesto_installa();
    $st = db()->prepare('SELECT * FROM ' . tbl('palinsesto') . ' WHERE id = ?');
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ? palinsesto_prepara($r, false) : null;
}

/** Tutte le versioni fuori dal cestino (leggere), per il pannello. $contenutoId 0 = di tutte le pagine. */
function palinsesto_elenco(int $contenutoId = 0, string $tipo = 'pagine'): array {
    palinsesto_installa();
    $sql = 'SELECT ' . PALINSESTO_COLONNE_LEGGERE . ' FROM ' . tbl('palinsesto') . ' WHERE cestino IS NULL AND tipo = ?';
    $p = [$tipo];
    if ($contenutoId > 0) { $sql .= ' AND contenuto_id = ?'; $p[] = $contenutoId; }
    $st = db()->prepare($sql . ' ORDER BY contenuto_id, dal, id');
    $st->execute($p);
    return array_map('palinsesto_prepara', $st->fetchAll());
}

/** Le versioni programmate fuori dal cestino, leggere, una volta per richiesta. Nessuna query se il contatore è 0. */
function palinsesto_programmate(): array {
    static $tutte = null;
    if ($tutte !== null) return $tutte;
    $tutte = [];
    if (palinsesto_n() <= 0) return $tutte;
    try {
        foreach (db()->query('SELECT ' . PALINSESTO_COLONNE_LEGGERE . ' FROM ' . tbl('palinsesto') . " WHERE stato = 'programmata' AND cestino IS NULL ORDER BY dal, id")->fetchAll() as $r) {
            $tutte[] = palinsesto_prepara($r);
        }
    } catch (Throwable $e) {
        error_log('palinsesto: ' . $e->getMessage());
    }
    return $tutte;
}

/** Le versioni programmate di un contenuto. */
function palinsesto_programmate_di(string $tipo, int $id): array {
    return array_values(array_filter(palinsesto_programmate(), fn($v) => $v['tipo'] === $tipo && $v['contenuto_id'] === $id));
}

// ------------------------------------------------------------
// Quando vale una versione
// ------------------------------------------------------------

/** La versione vale nel momento $t? */
function palinsesto_vale(array $v, int $t): bool {
    if ($t < $v['dal_ts'] || ($v['al_ts'] !== null && $t >= $v['al_ts'])) return false;
    $f = $v['fasce'];
    if (!$f) return true;
    if (!in_array((int)date('w', $t), $f['giorni'], true)) return false;
    if (!$f['fasce']) return true;
    $min = (int)date('G', $t) * 60 + (int)date('i', $t);
    foreach ($f['fasce'] as $x) if ($min >= palinsesto_minuti($x['da']) && $min < palinsesto_minuti($x['a'])) return true;
    return false;
}

/** La mezzanotte del giorno di $t (nel fuso del sito). */
function palinsesto_mezzanotte(int $t): int {
    return (int)mktime(0, 0, 0, (int)date('n', $t), (int)date('j', $t), (int)date('Y', $t));
}

/** La mezzanotte del giorno dopo (anche con il cambio dell'ora). */
function palinsesto_giorno_dopo(int $mezzanotte): int {
    return (int)mktime(0, 0, 0, (int)date('n', $mezzanotte), (int)date('j', $mezzanotte) + 1, (int)date('Y', $mezzanotte));
}

/** Le finestre in cui la versione vale nel giorno che comincia a $mezzanotte: [[inizio, fine], ...] (timestamp), tagliate a dal e al. */
function palinsesto_finestre_giorno(array $v, int $mezzanotte): array {
    $fine = palinsesto_giorno_dopo($mezzanotte);
    $f = $v['fasce'];
    $out = [];
    if (!$f) $out[] = [$mezzanotte, $fine];
    elseif (in_array((int)date('w', $mezzanotte), $f['giorni'], true)) {
        if (!$f['fasce']) $out[] = [$mezzanotte, $fine];
        else foreach ($f['fasce'] as $x) {
            $a = palinsesto_minuti($x['da']); $b = palinsesto_minuti($x['a']);
            $y = (int)date('Y', $mezzanotte); $mo = (int)date('n', $mezzanotte); $d = (int)date('j', $mezzanotte);
            $out[] = [(int)mktime(intdiv($a, 60), $a % 60, 0, $mo, $d, $y), $b >= 1440 ? $fine : (int)mktime(intdiv($b, 60), $b % 60, 0, $mo, $d, $y)];
        }
    }
    $r = [];
    foreach ($out as [$s, $e]) {
        $s = max($s, $v['dal_ts']);
        if ($v['al_ts'] !== null) $e = min($e, $v['al_ts']);
        if ($e > $s) $r[] = [$s, $e];
    }
    return $r;
}

/** I giorni (mezzanotti) da controllare fra $s e $e: tutti fino a 16; oltre, i primi 8 e gli ultimi 8 (la settimana si ripete). */
function palinsesto_giorni_fra(int $s, int $e): array {
    $g = [];
    $d = palinsesto_mezzanotte($s);
    $n = 0;
    while ($d < $e && $n < 16) { $g[] = $d; $d = palinsesto_giorno_dopo($d); $n++; }
    if ($d < $e) {
        $coda = [];
        $u = palinsesto_mezzanotte($e - 1);
        for ($i = 0; $i < 8 && $u >= $d; $i++) { $coda[] = $u; $u = (int)mktime(0, 0, 0, (int)date('n', $u), (int)date('j', $u) - 1, (int)date('Y', $u)); }
        $g = array_merge(array_slice($g, 0, 8), array_reverse($coda));
    }
    return $g;
}

/** Due versioni valgono nello stesso momento? Il primo pezzo in comune [inizio, fine], oppure null. */
function palinsesto_sovrapposte(array $a, array $b): ?array {
    $s = max($a['dal_ts'], $b['dal_ts']);
    $fa = $a['al_ts'] ?? PHP_INT_MAX; $fb = $b['al_ts'] ?? PHP_INT_MAX;
    $e = min($fa, $fb);
    if ($e === PHP_INT_MAX) $e = $s + 15 * 86400; // tutte e due senza fine: la settimana si ripete
    if ($e <= $s) return null;
    foreach (palinsesto_giorni_fra($s, $e) as $d) {
        foreach (palinsesto_finestre_giorno($a, $d) as [$s1, $e1]) {
            foreach (palinsesto_finestre_giorno($b, $d) as [$s2, $e2]) {
                $x = max($s1, $s2, $s); $y = min($e1, $e2, $e);
                if ($y > $x) return [$x, $y];
            }
        }
    }
    return null;
}

/** La versione programmata che vale adesso per un contenuto (la più recente se, per un errore, ce ne fossero due), oppure null. */
function palinsesto_attiva(string $tipo, int $id, ?int $adesso = null): ?array {
    $adesso ??= palinsesto_adesso();
    $vale = null;
    foreach (palinsesto_programmate_di($tipo, $id) as $v) if (palinsesto_vale($v, $adesso) && (!$vale || $v['dal_ts'] >= $vale['dal_ts'])) $vale = $v;
    return $vale;
}

/** Il prossimo momento (dopo $adesso) in cui cambia quello che esce per questo contenuto; PHP_INT_MAX se nessuno. */
function palinsesto_prossimo_cambio(string $tipo, int $id, ?int $adesso = null): int {
    $adesso ??= palinsesto_adesso();
    $min = PHP_INT_MAX;
    foreach (palinsesto_programmate_di($tipo, $id) as $v) {
        foreach ([$v['dal_ts'], $v['al_ts']] as $t) if ($t !== null && $t > $adesso) $min = min($min, $t);
        if ($v['fasce'] && ($v['al_ts'] === null || $v['al_ts'] > $adesso)) {
            $d = palinsesto_mezzanotte(max($adesso, $v['dal_ts']));
            for ($i = 0; $i < 9; $i++) {
                foreach (palinsesto_finestre_giorno($v, $d) as [$s, $e]) {
                    if ($s > $adesso) $min = min($min, $s);
                    if ($e > $adesso) $min = min($min, $e);
                }
                if ($min < $d) break;
                $d = palinsesto_giorno_dopo($d);
            }
        }
    }
    return $min;
}

// ------------------------------------------------------------
// Sul sito
// ------------------------------------------------------------

/**
 * Il disegno di una pagina dell'editor quando vale una versione programmata: [html, css, faq] da mettere in $c['editor_disegno']
 * (sito/viste.php, vista_pagina_editor), con le domande frequenti della pagina di sempre (il JSON-LD non cambia). null se non
 * vale niente: la pagina esce come sempre. Dice alle pagine pronte quando scade la copia (pp_scade).
 */
function palinsesto_vista(array $c): ?array {
    if (palinsesto_n() <= 0 && palinsesto_anteprima_al() === null) return null;
    if (($c['fonte'] ?? '') !== 'pages' || empty($c['riga']['id'])) return null;
    $id = (int)$c['riga']['id'];
    $adesso = palinsesto_adesso();
    // Le pagine pronte scadono al prossimo cambio, in ora vera (con l'orologio di prova l'ora del palinsesto cammina con quella vera).
    $prossimo = palinsesto_prossimo_cambio('pagine', $id, $adesso);
    if ($prossimo !== PHP_INT_MAX && function_exists('pp_scade')) pp_scade(time() + max(1, $prossimo - $adesso));
    $v = palinsesto_attiva('pagine', $id, $adesso);
    if (!$v) return null;
    try {
        $intera = palinsesto_leggi($v['id']);
        require_once __DIR__ . '/editor.php';
        $albero = $intera ? editor_decodifica($intera['struttura']) : null;
        if (!$albero) return null;
        $faq = isset($c['editor_disegno'][2]) ? $c['editor_disegno'][2] : editor_faq(editor_decodifica(sito_campo('pages', 'struttura', $id)) ?? ['elementi' => []]);
        [$html, $css] = editor_disegna($albero, (string)$c['percorso']);
        $GLOBALS['palinsesto_uscita'] = $v['id'];
        return [$html, $css, $faq];
    } catch (Throwable $e) {
        error_log('palinsesto, vista: ' . $e->getMessage());
        return null;
    }
}

/**
 * Nell'anteprima a un momento (?preview=1&palinsesto_al=...): i link interni del sito si portano dietro il momento, così si gira
 * tutto il sito come sarà; e in cima una barra che lo dice. Senza anteprima l'HTML esce com'è.
 */
function palinsesto_html_anteprima(string $html): string {
    $al = palinsesto_anteprima_al();
    if ($al === null) return $html;
    $q = 'preview=1&amp;palinsesto_al=' . date('Y-m-d\TH:i', $al);
    $html = (string)preg_replace_callback('~(<a\b[^>]*?\bhref=")(/(?!/)[^"#]*)(#[^"]*)?"~i', function ($m) use ($q) {
        $u = $m[2];
        if (preg_match('~^/(?:admin|uploads|sito/assets|temi|api)/|\.(?:css|js|png|jpe?g|webp|avif|svg|pdf|zip|xml|txt|ico)(?:\?|$)~i', $u)) return $m[0];
        if (str_contains($u, 'palinsesto_al=')) return $m[0];
        return $m[1] . $u . (str_contains($u, '?') ? '&amp;' : '?') . $q . ($m[3] ?? '') . '"';
    }, $html);
    $barra = '<div class="pal-anteprima" role="status" style="position:fixed;left:0;right:0;bottom:0;z-index:9999;box-shadow:0 -2px 8px rgba(0,0,0,.25);background:#1d2b4f;color:#fff;font:14px/1.4 system-ui,sans-serif;padding:8px 16px;text-align:center">'
        . 'Anteprima del palinsesto: il sito come sarà ' . h(palinsesto_quando($al)) . '. Solo tu la vedi.</div>';
    return (string)preg_replace('~<body\b[^>]*>~i', '$0' . $barra, $html, 1);
}

/** "sabato 14 dicembre 2026 alle 20:00" */
function palinsesto_quando(int $t, bool $conOra = true): string {
    $mesi = [1 => 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
    return PALINSESTO_GIORNI_LUNGHI[(int)date('w', $t)] . ' ' . date('j', $t) . ' ' . $mesi[(int)date('n', $t)] . ' ' . date('Y', $t) . ($conOra ? ' alle ' . date('H:i', $t) : '');
}

/** La data per la sitemap: l'ultimo inizio o fine di una versione a date (senza fasce) già passato, se è dopo la data di sempre. */
function palinsesto_lastmod(array $c, string $lastmod): string {
    if (palinsesto_n() <= 0 || ($c['fonte'] ?? '') !== 'pages' || empty($c['riga']['id'])) return $lastmod;
    $adesso = palinsesto_adesso();
    $ultimo = 0;
    foreach (palinsesto_programmate_di('pagine', (int)$c['riga']['id']) as $v) {
        if ($v['fasce']) continue;
        foreach ([$v['dal_ts'], $v['al_ts']] as $t) if ($t !== null && $t <= $adesso) $ultimo = max($ultimo, $t);
    }
    if (!$ultimo) return $lastmod;
    $iso = date('Y-m-d\TH:i:s', $ultimo);
    return $iso > $lastmod ? $iso : $lastmod;
}

/**
 * Il giro (cron frequente, giro quotidiano): le versioni a date cominciate o finite dall'ultimo giro mettono la pagina nella coda
 * di IndexNow e la mandano, se IndexNow è acceso. Le fasce orarie no: Google legge la pagina quando passa, a qualunque ora.
 */
function palinsesto_giro(bool $invia = true): string {
    try {
        if (palinsesto_n() <= 0) { save_setting('palinsesto_giro', (string)palinsesto_adesso()); return ''; }
        $adesso = palinsesto_adesso();
        $ultimo = (int)get_setting('palinsesto_giro', '0');
        if ($ultimo <= 0 || $ultimo > $adesso) $ultimo = $adesso - 86400;
        $pagine = [];
        foreach (palinsesto_programmate() as $v) {
            if ($v['fasce'] || $v['tipo'] !== 'pagine') continue;
            foreach ([$v['dal_ts'], $v['al_ts']] as $t) if ($t !== null && $t > $ultimo && $t <= $adesso) $pagine[$v['contenuto_id']] = true;
        }
        save_setting('palinsesto_giro', (string)$adesso);
        if (!$pagine) return 'nessun cambio di versione';
        require_once __DIR__ . '/seo.php';
        $urls = [];
        foreach (array_keys($pagine) as $pid) { $p = palinsesto_pagina($pid); if ($p && $p['status'] === 'published' && ($p['robots'] ?? '') !== 'noindex') $urls[] = palinsesto_percorso($p); }
        if (!$urls) return 'cambi di versione su pagine non pubblicate';
        if (!function_exists('seo_indexnow_attivo') || !seo_indexnow_attivo()) return (count($urls) === 1 ? '1 pagina cambiata' : count($urls) . ' pagine cambiate') . ' (sitemap aggiornata; IndexNow spento)';
        $base = defined('SITO_URL') ? (string)SITO_URL : (function_exists('cms_url_sito') ? cms_url_sito() : '');
        foreach ($urls as $u) seo_coda_aggiungi($base . $u, 'palinsesto');
        return (count($urls) === 1 ? '1 pagina cambiata' : count($urls) . ' pagine cambiate') . ($invia ? ': ' . seo_coda_invia(1000, 10) : ', in coda per IndexNow');
    } catch (Throwable $e) {
        error_log('palinsesto, giro: ' . $e->getMessage());
        return 'errore, ' . $e->getMessage();
    }
}

// ------------------------------------------------------------
// Le pagine
// ------------------------------------------------------------

/** La riga di una pagina (fuori dal cestino), oppure null. */
function palinsesto_pagina(int $id): ?array {
    $st = db()->prepare('SELECT id, title, slug, status, robots, struttura, keyword_target, header_id, footer_id, cestino FROM ' . tbl('pages') . ' WHERE id = ?');
    try { $st->execute([$id]); $r = $st->fetch(); }
    catch (Throwable $e) {
        // Colonne facoltative di versioni vecchie (keyword_target dalla 2.35.0): si legge il minimo.
        $st = db()->prepare('SELECT id, title, slug, status, robots, struttura, header_id, footer_id, cestino FROM ' . tbl('pages') . ' WHERE id = ?');
        $st->execute([$id]); $r = $st->fetch();
    }
    return $r && $r['cestino'] === null ? $r : null;
}

/** L'indirizzo della pagina dalla radice del sito ("/" per la home). */
function palinsesto_percorso(array $p): string {
    return (string)$p['slug'] === (string)get_setting('pagina_home', '') ? '/' : '/' . $p['slug'] . '/';
}

/** Le pagine pubblicate fatte con l'editor visuale: id => titolo (per "Nuova versione programmata"). */
function palinsesto_pagine_scelta(): array {
    $o = [];
    foreach (db()->query('SELECT id, title FROM ' . tbl('pages') . " WHERE cestino IS NULL AND status = 'published' AND struttura IS NOT NULL AND struttura <> '' ORDER BY title")->fetchAll() as $r) $o[(int)$r['id']] = (string)$r['title'];
    return $o;
}

function palinsesto_impronta(string $struttura): string {
    return $struttura === '' ? '' : sha1(trim($struttura));
}

// ------------------------------------------------------------
// Validazione e salvataggio
// ------------------------------------------------------------

class PalinsestoErrore extends RuntimeException {
    public array $campi = [];
    public function __construct(string $msg, array $campi = []) { parent::__construct($msg); $this->campi = $campi; }
}

/**
 * I dati di una versione dal modulo del pannello (o dal trascinamento), controllati. Ritorna [dal, al, fasce|null, nome, stato].
 * Lancia PalinsestoErrore con gli errori per campo.
 */
function palinsesto_valida(array $in): array {
    $err = [];
    $nome = trim(preg_replace('/\s+/u', ' ', (string)(is_string($in['nome'] ?? null) ? $in['nome'] : '')));
    $nome = (string)preg_replace('/[\x00-\x1F\x7F]/u', '', $nome);
    $nome = preg_replace_callback('/[\x{10000}-\x{10FFFF}]/u', fn($m) => '', $nome); // niente caratteri a 4 byte nel nome
    if ($nome === '') $err['nome'] = 'Scrivi un nome per la versione, per esempio "Serata del 14".';
    elseif (mb_strlen($nome) > 120) $err['nome'] = 'Il nome è troppo lungo: al massimo 120 caratteri.';
    $dal = palinsesto_campo_data($in, 'dal');
    if ($dal === null) $err['dal'] = 'Scegli il giorno e l\'ora di inizio (per esempio 14/12/2026 alle 08:00).';
    $al = null;
    $alVuoto = trim((string)(is_string($in['al_giorno'] ?? null) ? $in['al_giorno'] : (is_string($in['al'] ?? null) ? $in['al'] : ''))) === '';
    if (!$alVuoto) {
        $al = palinsesto_campo_data($in, 'al');
        if ($al === null) $err['al'] = 'La fine non è una data valida. Lasciala vuota per una versione senza fine.';
        elseif ($dal !== null && $al <= $dal) $err['al'] = 'La fine deve venire dopo l\'inizio.';
    }
    $stato = ($in['stato'] ?? '') === 'bozza' ? 'bozza' : 'programmata';
    $fasce = null;
    if (!empty($in['solo_ore']) && !is_array($in['solo_ore'])) {
        $g = [];
        foreach ((array)($in['giorni'] ?? []) as $x) if (is_scalar($x) && preg_match('/^[0-6]$/', (string)$x)) $g[(int)$x] = true;
        if (!$g) $err['giorni'] = 'Scegli almeno un giorno della settimana, o spegni "Solo in certi giorni e ore".';
        $f = [];
        $da = (array)($in['fascia_da'] ?? []); $a = (array)($in['fascia_a'] ?? []);
        $righe = max(count($da), count($a));
        if ($righe > PALINSESTO_MAX_FASCE) $err['fasce'] = 'Al massimo ' . PALINSESTO_MAX_FASCE . ' fasce orarie.';
        for ($i = 0; $i < min($righe, PALINSESTO_MAX_FASCE); $i++) {
            $sda = is_scalar($da[$i] ?? null) ? trim((string)$da[$i]) : ''; $sa = is_scalar($a[$i] ?? null) ? trim((string)$a[$i]) : '';
            if ($sda === '' && $sa === '') continue;
            $mda = palinsesto_minuti($sda); $ma = palinsesto_minuti($sa === '00:00' ? '24:00' : $sa);
            if ($mda === null || $ma === null) { $err['fasce'] = 'Una fascia oraria non è un\'ora valida: scrivi le ore come 11:00.'; continue; }
            if ($ma <= $mda) { $err['fasce'] = 'In ogni fascia "alle" deve venire dopo "dalle". Per una fascia che passa la mezzanotte usa due fasce (fino alle 24:00 e dalle 00:00).'; continue; }
            foreach ($f as $x) if ($mda < palinsesto_minuti($x['a']) && $ma > palinsesto_minuti($x['da'])) $err['fasce'] = 'Due fasce orarie si accavallano: unisci le ore in una fascia sola.';
            $f[] = ['da' => palinsesto_hhmm($mda), 'a' => palinsesto_hhmm($ma)];
        }
        if ($g) $fasce = ['giorni' => array_keys($g), 'fasce' => $f];
        if ($fasce) sort($fasce['giorni']);
    }
    if ($err) throw new PalinsestoErrore(count($err) === 1 ? '1 campo da sistemare: lo trovi segnato in rosso qui sotto.' : count($err) . ' campi da sistemare: li trovi segnati in rosso qui sotto.', $err);
    return [$dal, $al, $fasce, $nome, $stato];
}

/** Una data del modulo: $in[$k] ('AAAA-MM-GGTHH:MM'), oppure $in[$k.'_giorno'] e $in[$k.'_ora']. Ritorna il timestamp o null. */
function palinsesto_campo_data(array $in, string $k): ?int {
    if (is_string($in[$k . '_giorno'] ?? null)) {
        $o = is_string($in[$k . '_ora'] ?? null) && trim($in[$k . '_ora']) !== '' ? trim($in[$k . '_ora']) : '00:00';
        return palinsesto_ts(trim($in[$k . '_giorno']) . ' ' . $o);
    }
    return is_string($in[$k] ?? null) ? palinsesto_ts($in[$k]) : null;
}

/** Le versioni programmate della stessa pagina che valgono insieme a questa: [[versione, inizio, fine], ...]. */
function palinsesto_conflitti(array $v, array $altre): array {
    $o = [];
    if ($v['stato'] !== 'programmata') return $o;
    foreach ($altre as $x) {
        if ($x['id'] === $v['id'] || $x['stato'] !== 'programmata' || $x['contenuto_id'] !== $v['contenuto_id'] || $x['tipo'] !== $v['tipo']) continue;
        if ($p = palinsesto_sovrapposte($v, $x)) $o[] = [$x, $p[0], $p[1]];
    }
    return $o;
}

/** La frase di un conflitto: "Si sovrappone a «Serata del 14» sabato 14 dicembre 2026 dalle 11:00 alle 15:00." */
function palinsesto_frase_conflitto(array $c): string {
    [$x, $s, $e] = $c;
    $stessoGiorno = palinsesto_mezzanotte($s) === palinsesto_mezzanotte($e - 1);
    return 'Si sovrappone a «' . $x['nome'] . '» ' . ($stessoGiorno ? palinsesto_quando($s, false) . ' dalle ' . date('H:i', $s) . ' alle ' . ($e === palinsesto_giorno_dopo(palinsesto_mezzanotte($s)) ? '24:00' : date('H:i', $e))
        : 'da ' . palinsesto_quando($s) . ' a ' . palinsesto_quando($e)) . ': scegli quale vince cambiando le date o le ore di una delle due.';
}

/** Una versione con i campi nuovi, nella forma di palinsesto_prepara (per i controlli prima di scrivere). */
function palinsesto_bozza_riga(array $base, int $dal, ?int $al, ?array $fasce, string $stato, string $nome): array {
    return array_merge($base, ['dal_ts' => $dal, 'al_ts' => $al, 'dal' => date('Y-m-d H:i:s', $dal), 'al' => $al !== null ? date('Y-m-d H:i:s', $al) : null, 'fasce' => $fasce, 'stato' => $stato, 'nome' => $nome]);
}

/**
 * Crea una versione: copia della pagina pubblicata di adesso o di un'altra versione della stessa pagina ($parti: 'pagina' o
 * 'v<id>'). Ritorna l'id. Lancia PalinsestoErrore (campi, conflitti).
 */
function palinsesto_crea(int $paginaId, string $parti, array $in, string $autore): int {
    palinsesto_installa();
    $p = palinsesto_pagina($paginaId);
    if (!$p || $p['status'] !== 'published' || trim((string)$p['struttura']) === '') throw new PalinsestoErrore('Scegli una pagina pubblicata fatta con l\'editor visuale.', ['pagina' => 'Scegli una pagina pubblicata fatta con l\'editor visuale.']);
    [$dal, $al, $fasce, $nome, $stato] = palinsesto_valida($in);
    $struttura = (string)$p['struttura'];
    if (preg_match('/^v(\d{1,9})$/', $parti, $m)) {
        $src = palinsesto_leggi((int)$m[1]);
        if (!$src || $src['contenuto_id'] !== $paginaId || $src['tipo'] !== 'pagine' || $src['cestino'] !== null) throw new PalinsestoErrore('La versione da cui partire non è di questa pagina.', ['parti' => 'La versione da cui partire non è di questa pagina.']);
        $struttura = $src['struttura'];
    }
    require_once __DIR__ . '/editor.php';
    $albero = editor_decodifica($struttura);
    if (!$albero) throw new PalinsestoErrore('La pagina di partenza non si legge: aprila e salvala una volta nell\'editor.');
    $nuova = palinsesto_bozza_riga(['id' => 0, 'tipo' => 'pagine', 'contenuto_id' => $paginaId], $dal, $al, $fasce, $stato, $nome);
    if ($c = palinsesto_conflitti($nuova, palinsesto_elenco($paginaId))) throw new PalinsestoErrore(palinsesto_frase_conflitto($c[0]), ['dal' => palinsesto_frase_conflitto($c[0])]);
    [$blob, $comp] = palinsesto_impacchetta(editor_json($albero));
    [$bblob, $bcomp] = palinsesto_impacchetta(trim((string)$p['struttura']));
    db()->prepare('INSERT INTO ' . tbl('palinsesto') . ' (tipo, contenuto_id, nome, struttura, compresso, dal, al, fasce, stato, autore, creato, modificato, base_impronta, base_struttura, base_compresso) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?)')
        ->execute(['pagine', $paginaId, $nome, $blob, $comp, date('Y-m-d H:i:s', $dal), $al !== null ? date('Y-m-d H:i:s', $al) : null, $fasce ? json_encode($fasce) : null, $stato, mb_substr($autore, 0, 100),
            palinsesto_impronta((string)$p['struttura']), $bblob, $bcomp]);
    $id = (int)db()->lastInsertId();
    palinsesto_ricalcola();
    // La prima riga delle versioni dell'editor (ambito palinsesto).
    try { require_once __DIR__ . '/versioni.php'; editor_versione_salva('palinsesto', $id, $nome, ['albero' => $albero, 'stato' => 'pubblicata'], 'creata dal palinsesto', ['pubblicata' => true, 'autore' => $autore]); } catch (Throwable $e) { error_log('palinsesto, versione: ' . $e->getMessage()); }
    return $id;
}

/** Cambia nome, date, fasce e stato di una versione. Lancia PalinsestoErrore. */
function palinsesto_aggiorna(int $id, array $in): void {
    $v = palinsesto_leggi($id);
    if (!$v || $v['cestino'] !== null) throw new PalinsestoErrore('Versione non trovata.');
    [$dal, $al, $fasce, $nome, $stato] = palinsesto_valida($in);
    $nuova = palinsesto_bozza_riga($v, $dal, $al, $fasce, $stato, $nome);
    if ($c = palinsesto_conflitti($nuova, palinsesto_elenco($v['contenuto_id'], $v['tipo']))) throw new PalinsestoErrore(palinsesto_frase_conflitto($c[0]), ['dal' => palinsesto_frase_conflitto($c[0])]);
    db()->prepare('UPDATE ' . tbl('palinsesto') . ' SET nome = ?, dal = ?, al = ?, fasce = ?, stato = ?, modificato = NOW() WHERE id = ?')
        ->execute([$nome, date('Y-m-d H:i:s', $dal), $al !== null ? date('Y-m-d H:i:s', $al) : null, $fasce ? json_encode($fasce) : null, $stato, $id]);
    palinsesto_ricalcola();
}

/** Sposta o allunga una versione (trascinamento nel Gantt): solo dal e al, stessi controlli. */
function palinsesto_sposta(int $id, int $dal, ?int $al): void {
    $v = palinsesto_leggi($id);
    if (!$v || $v['cestino'] !== null) throw new PalinsestoErrore('Versione non trovata.');
    $in = ['nome' => $v['nome'], 'dal' => date('Y-m-d\TH:i', $dal), 'al' => $al !== null ? date('Y-m-d\TH:i', $al) : '', 'stato' => $v['stato']];
    if ($v['fasce']) { $in['solo_ore'] = '1'; $in['giorni'] = $v['fasce']['giorni']; $in['fascia_da'] = array_column($v['fasce']['fasce'], 'da'); $in['fascia_a'] = array_column($v['fasce']['fasce'], 'a'); }
    palinsesto_aggiorna($id, $in);
}

/** Scrive l'albero di una versione (dall'editor visuale: il contenitore 'palinsesto' di includes/editor.php). Non tocca la pagina. */
function palinsesto_salva_struttura(int $id, string $json): void {
    [$blob, $comp] = palinsesto_impacchetta($json);
    db()->prepare('UPDATE ' . tbl('palinsesto') . ' SET struttura = ?, compresso = ?, modificato = NOW() WHERE id = ? AND cestino IS NULL')->execute([$blob, $comp, $id]);
    palinsesto_svuota_pronte('versione programmata salvata');
}

/** Elimina una versione (dal pannello, con la conferma): la riga va via, le sue versioni dell'editor restano finché la Pulizia non le toglie. */
function palinsesto_elimina(int $id): void {
    palinsesto_installa();
    db()->prepare('DELETE FROM ' . tbl('palinsesto') . ' WHERE id = ?')->execute([$id]);
    palinsesto_ricalcola();
}

/** Cestino delle pagine (includes/contenuti.php): le versioni seguono la loro pagina. $azione 'cestina', 'ripristina', 'elimina'. */
function palinsesto_segui_cestino(string $tipo, array $ids, string $azione): void {
    if ($tipo !== 'pagine' || !$ids || get_setting('palinsesto_schema', '') === '') return; // senza tabella non c'è niente da seguire
    try {
        $in = implode(',', array_map('intval', $ids));
        if ($azione === 'cestina') db()->exec('UPDATE ' . tbl('palinsesto') . " SET cestino = NOW() WHERE tipo = 'pagine' AND contenuto_id IN ($in) AND cestino IS NULL AND contenuto_id IN (SELECT id FROM " . tbl('pages') . ' WHERE cestino IS NOT NULL)');
        elseif ($azione === 'ripristina') db()->exec('UPDATE ' . tbl('palinsesto') . " SET cestino = NULL WHERE tipo = 'pagine' AND contenuto_id IN ($in) AND contenuto_id IN (SELECT id FROM " . tbl('pages') . ' WHERE cestino IS NULL)');
        elseif ($azione === 'elimina') db()->exec('DELETE FROM ' . tbl('palinsesto') . " WHERE tipo = 'pagine' AND contenuto_id IN ($in) AND contenuto_id NOT IN (SELECT id FROM " . tbl('pages') . ')');
        palinsesto_ricalcola();
    } catch (Throwable $e) {
        error_log('palinsesto, cestino: ' . $e->getMessage());
    }
}

// ------------------------------------------------------------
// Correzioni della pagina di sempre
// ------------------------------------------------------------

/** La pagina pubblicata è cambiata dopo la copia di questa versione? */
function palinsesto_base_cambiata(array $v, ?array $pagina = null): bool {
    $pagina ??= palinsesto_pagina($v['contenuto_id']);
    if (!$pagina || $v['base_impronta'] === '') return false;
    return palinsesto_impronta((string)$pagina['struttura']) !== $v['base_impronta'];
}

/** Le versioni (fuori dal cestino, non ancora finite) la cui pagina di sempre è cambiata dopo la copia: per la dashboard. */
function palinsesto_da_allineare(): array {
    try { palinsesto_installa(); } catch (Throwable $e) { return []; }
    $o = [];
    $pagine = [];
    foreach (palinsesto_elenco() as $v) {
        if ($v['al_ts'] !== null && $v['al_ts'] < time()) continue;
        $pagine[$v['contenuto_id']] ??= palinsesto_pagina($v['contenuto_id']);
        if ($pagine[$v['contenuto_id']] && palinsesto_base_cambiata($v, $pagine[$v['contenuto_id']])) $o[] = $v + ['pagina' => (string)$pagine[$v['contenuto_id']]['title']];
    }
    return $o;
}

/** Il confronto fra la pagina di sempre alla copia e quella di adesso (forma di editor_versioni_confronta). */
function palinsesto_differenza(array $v): array {
    require_once __DIR__ . '/versioni.php';
    require_once __DIR__ . '/editor.php';
    $p = palinsesto_pagina($v['contenuto_id']);
    $prima = editor_decodifica($v['base_struttura'] ?? '') ?? ['elementi' => []];
    $ora = $p ? (editor_decodifica((string)$p['struttura']) ?? ['elementi' => []]) : ['elementi' => []];
    return editor_versioni_confronta(['ambito' => 'contenuto:pagine', 'oggetto_id' => $v['contenuto_id'], 'dati' => ['albero' => $prima]], ['ambito' => 'contenuto:pagine', 'oggetto_id' => $v['contenuto_id'], 'dati' => ['albero' => $ora]]);
}

/**
 * "Porta la correzione anche qui": i widget cambiati nella pagina di sempre dopo la copia si rimettono nella versione, ma solo se
 * la struttura della pagina di sempre non è cambiata (niente aggiunti, tolti o spostati) e se nella versione quei widget sono
 * ancora come alla copia. Altrimenti non tocca niente e dice perché. Ritorna ['ok' => bool, 'messaggio' => string, 'n' => int].
 */
function palinsesto_porta_correzione(int $id, string $autore = ''): array {
    $v = palinsesto_leggi($id);
    if (!$v || $v['cestino'] !== null) return ['ok' => false, 'messaggio' => 'Versione non trovata.', 'n' => 0];
    $p = palinsesto_pagina($v['contenuto_id']);
    if (!$p) return ['ok' => false, 'messaggio' => 'La pagina di sempre non c\'è più.', 'n' => 0];
    if (!palinsesto_base_cambiata($v, $p)) return ['ok' => true, 'messaggio' => 'La pagina di sempre non è cambiata dopo la copia: niente da portare.', 'n' => 0];
    require_once __DIR__ . '/versioni.php';
    require_once __DIR__ . '/editor.php';
    $prima = editor_decodifica($v['base_struttura']);
    $ora = editor_decodifica((string)$p['struttura']);
    $mia = editor_decodifica($v['struttura']);
    if (!$prima || !$ora || !$mia) return ['ok' => false, 'messaggio' => 'Non riesco a leggere una delle pagine: non ho toccato niente. Porta la correzione a mano nell\'editor.', 'n' => 0];
    $C = versioni_appiattisci_albero($prima); $N = versioni_appiattisci_albero($ora); $V = versioni_appiattisci_albero($mia);
    $uguale = fn($a, $b) => versioni_json(versioni_canonico($a)) === versioni_json(versioni_canonico($b));
    if (array_keys($C) != array_keys($N) || array_diff_key($C, $N) || array_diff_key($N, $C)) {
        return ['ok' => false, 'messaggio' => 'Nella pagina di sempre hai aggiunto o tolto sezioni o widget: non lo porto da solo, per non rovinare la versione. Non ho toccato niente: rifai la correzione a mano nell\'editor (Guarda la differenza ti dice cosa è cambiato).', 'n' => 0];
    }
    $cambiati = [];
    foreach ($N as $k => $n) {
        $c = $C[$k];
        if ($c['genitore'] !== $n['genitore'] || $c['indice'] !== $n['indice'] || $c['tipo'] !== $n['tipo']) return ['ok' => false, 'messaggio' => 'Nella pagina di sempre hai spostato sezioni o widget: non lo porto da solo. Non ho toccato niente: rifai la correzione a mano nell\'editor.', 'n' => 0];
        if (!$uguale($c['impostazioni'], $n['impostazioni'])) $cambiati[$k] = $n['impostazioni'];
    }
    if (!$cambiati) return ['ok' => false, 'messaggio' => 'Non trovo widget cambiati da portare: non ho toccato niente.', 'n' => 0];
    $bloccati = [];
    foreach ($cambiati as $k => $_) {
        if (!isset($V[$k]) || $V[$k]['tipo'] !== $C[$k]['tipo'] || !$uguale($V[$k]['impostazioni'], $C[$k]['impostazioni'])) $bloccati[] = $C[$k]['nome_dove'] ?: $C[$k]['tipo'];
    }
    if ($bloccati) return ['ok' => false, 'messaggio' => 'Gli stessi widget li hai cambiati anche in questa versione (' . implode(', ', array_slice(array_unique($bloccati), 0, 4)) . '): non so quale testo tenere, quindi non ho toccato niente. Correggi a mano nell\'editor.', 'n' => 0];
    $giro = function (array $lista) use (&$giro, $cambiati) {
        foreach ($lista as $i => $x) {
            if (isset($x['id'], $cambiati[$x['id']])) $lista[$i]['impostazioni'] = $cambiati[$x['id']];
            if (!empty($x['figli']) && is_array($x['figli'])) $lista[$i]['figli'] = $giro($x['figli']);
        }
        return $lista;
    };
    $mia['elementi'] = $giro($mia['elementi']);
    $mia = editor_valida($mia);
    if (!$mia) return ['ok' => false, 'messaggio' => 'Qualcosa non torna nella versione: non ho toccato niente.', 'n' => 0];
    editor_salva($id, $mia, true, $autore, 'correzione portata dalla pagina di sempre', 'palinsesto');
    palinsesto_base_allinea($id, $p);
    return ['ok' => true, 'messaggio' => count($cambiati) === 1 ? '1 widget corretto anche in questa versione.' : count($cambiati) . ' widget corretti anche in questa versione.', 'n' => count($cambiati)];
}

/** "Lascia com'è": la versione prende come riferimento la pagina di sempre di adesso (l'avviso sparisce, la versione non cambia). */
function palinsesto_base_allinea(int $id, ?array $p = null): void {
    $v = palinsesto_leggi($id);
    if (!$v) return;
    $p ??= palinsesto_pagina($v['contenuto_id']);
    if (!$p) return;
    [$bblob, $bcomp] = palinsesto_impacchetta(trim((string)$p['struttura']));
    db()->prepare('UPDATE ' . tbl('palinsesto') . ' SET base_impronta = ?, base_struttura = ?, base_compresso = ? WHERE id = ?')->execute([palinsesto_impronta((string)$p['struttura']), $bblob, $bcomp, $id]);
}

/** Il primo titolo principale (h1) di un albero, in testo semplice. */
function palinsesto_h1(?array $albero, string $percorso): string {
    if (!$albero) return '';
    // Come editor-api.php: il disegno di alcuni widget (Modulo) vuole le viste del sito.
    require_once __DIR__ . '/sito-seo.php';
    require_once dirname(__DIR__) . '/sito/viste.php';
    require_once __DIR__ . '/moduli.php';
    require_once __DIR__ . '/editor.php';
    try { [$html] = editor_disegna($albero, $percorso); } catch (Throwable $e) { error_log('palinsesto, h1: ' . $e->getMessage()); return ''; }
    if (!preg_match('~<h1\b[^>]*>(.*?)</h1>~is', $html, $m)) return '';
    return trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

/**
 * L'avviso giallo: la versione cambia il titolo principale e lo allontana dalla parola chiave della pagina (keyword_target).
 * Ritorna la frase, o '' (non blocca niente).
 */
function palinsesto_avviso_h1(array $v, ?array $p = null): string {
    $p ??= palinsesto_pagina($v['contenuto_id']);
    $kw = trim((string)($p['keyword_target'] ?? ''));
    if (!$p || $kw === '') return '';
    require_once __DIR__ . '/editor.php';
    $perc = palinsesto_percorso($p);
    $h1v = palinsesto_h1(editor_decodifica($v['struttura'] ?? ''), $perc);
    $h1p = palinsesto_h1(editor_decodifica((string)$p['struttura']), $perc);
    if ($h1v === $h1p) return '';
    $dentro = fn(string $t) => $t !== '' && mb_stripos($t, $kw) !== false;
    if ($dentro($h1v) || !$dentro($h1p)) return '';
    return 'Il titolo principale di questa versione ("' . $h1v . '") non contiene più la parola chiave della pagina, "' . $kw . '", che c\'è nel titolo della pagina di sempre. Va bene per una versione breve; per una lunga rimetti la parola chiave nel titolo.';
}

// ------------------------------------------------------------
// L'editor visuale: il contenitore 'palinsesto' (includes/editor.php)
// ------------------------------------------------------------

/** Il contenitore dell'editor per una versione programmata: la stessa tela della pagina, salvare non pubblica la pagina di sempre. */
function palinsesto_contenitore(): array {
    return [
        'etichetta' => 'Palinsesto delle pagine', 'uno' => 'versione programmata', 'lettura' => false, 'tabella' => 'palinsesto',
        'riga' => fn(int $id) => palinsesto_riga_editor($id),
        'salva' => function (int $id, string $json, bool $pubblica, string $autore = '') { palinsesto_salva_struttura($id, $json); },
        'impostazioni' => function (int $id, array $d) {
            $v = palinsesto_leggi($id);
            if (!$v) throw new RuntimeException('Versione non trovata.');
            $nome = trim((string)($d['titolo'] ?? ''));
            if ($nome === '') throw new RuntimeException('Scrivi un nome per la versione.');
            $in = ['nome' => $nome, 'dal' => date('Y-m-d\TH:i', $v['dal_ts']), 'al' => $v['al_ts'] !== null ? date('Y-m-d\TH:i', $v['al_ts']) : '', 'stato' => $v['stato']];
            if ($v['fasce']) { $in['solo_ore'] = '1'; $in['giorni'] = $v['fasce']['giorni']; $in['fascia_da'] = array_column($v['fasce']['fasce'], 'da'); $in['fascia_a'] = array_column($v['fasce']['fasce'], 'a'); }
            try { palinsesto_aggiorna($id, $in); } catch (PalinsestoErrore $e) { throw new RuntimeException(implode(' ', $e->campi) ?: $e->getMessage()); }
        },
        'permesso' => fn() => function_exists('is_admin') && is_admin(),
    ];
}

/** La versione nella forma che l'editor si aspetta (le chiavi di una pagina), con header e footer della sua pagina. */
function palinsesto_riga_editor(int $id): ?array {
    $v = palinsesto_leggi($id);
    if (!$v || $v['cestino'] !== null || $v['tipo'] !== 'pagine') return null;
    $p = palinsesto_pagina($v['contenuto_id']);
    if (!$p) return null;
    $percorso = palinsesto_percorso($p);
    return ['id' => $v['id'], 'title' => $v['nome'], 'slug' => (string)$p['slug'], 'status' => 'published', 'struttura' => $v['struttura'], 'struttura_bozza' => null,
        'content' => '', 'html' => '', 'percorso' => $percorso, 'header_id' => (int)($p['header_id'] ?? 0), 'footer_id' => (int)($p['footer_id'] ?? 0),
        'vedi' => cms_sito_base() . $percorso . '?preview=1&palinsesto_al=' . date('Y-m-d\TH:i', max($v['dal_ts'], min(time(), $v['al_ts'] ? $v['al_ts'] - 60 : PHP_INT_MAX))),
        'scheda' => 'palinsesto.php?id=' . $v['id'], 'palinsesto' => $v + ['pagina' => (string)$p['title']]];
}

/** "Versione programmata: Serata del 14, dal 10/12/2026 08:00 al 14/12/2026 23:59" (l'etichetta della tela). */
function palinsesto_etichetta(array $v): string {
    $s = 'Versione programmata: ' . $v['nome'] . ', dal ' . date('d/m/Y H:i', $v['dal_ts']) . ($v['al_ts'] !== null ? ' al ' . date('d/m/Y H:i', $v['al_ts']) : ', senza fine');
    if ($v['fasce']) {
        $g = [];
        foreach (PALINSESTO_GIORNI as $n => $x) if (in_array($n, $v['fasce']['giorni'], true)) $g[] = $x;
        $s .= ', ' . implode(' ', $g) . ($v['fasce']['fasce'] ? ' ' . implode(' e ', array_map(fn($f) => $f['da'] . '-' . $f['a'], $v['fasce']['fasce'])) : '');
    }
    return $s;
}

// ------------------------------------------------------------
// Pulizia (includes/pulizia.php): le versioni finite da più di 90 giorni, proposte, mai tolte da sole
// ------------------------------------------------------------

/** Le versioni finite da più di $giorni giorni: [id => [nome, pagina, fine, peso]]. */
function palinsesto_finite(int $giorni = PALINSESTO_PULIZIA_GIORNI): array {
    palinsesto_installa();
    $st = db()->prepare('SELECT v.id, v.nome, v.al, v.contenuto_id, LENGTH(v.struttura) + COALESCE(LENGTH(v.base_struttura), 0) + 200 AS peso, p.title FROM ' . tbl('palinsesto') . ' v LEFT JOIN ' . tbl('pages')
        . ' p ON p.id = v.contenuto_id WHERE v.al IS NOT NULL AND v.al < ? ORDER BY v.al');
    $st->execute([date('Y-m-d H:i:s', time() - $giorni * 86400)]);
    $o = [];
    foreach ($st->fetchAll() as $r) $o[(int)$r['id']] = ['nome' => (string)$r['nome'], 'pagina' => (string)($r['title'] ?? ''), 'al' => (string)$r['al'], 'peso' => (int)$r['peso']];
    return $o;
}
