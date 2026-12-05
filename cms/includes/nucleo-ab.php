<?php
/**
 * 3.0.0 (nucleo): la prova A/B di una sezione.
 *
 * Nella pagina la sezione A ha wn_ab_prova = id della prova, la variante B (una copia da cambiare, subito sotto nella tela) ha
 * wn_ab_di = id della A. Sul sito esce una sola delle due: nucleo_albero_prepara() chiede nucleo_ab_scegli(), che decide con
 * l'impronta del giorno (sale del giorno + IP + browser, mai salvati in chiaro): lo stesso visitatore, nello stesso giorno, vede
 * sempre la stessa variante, senza cookie. La pagina con una prova aperta non va nelle pagine pronte (pp_no).
 *
 * Cosa si conta (una volta per visitatore al giorno, per tipo):
 *   vista   chi ha visto la variante (al disegno della pagina, non i robot, non chi è entrato nel pannello)
 *   form    chi poi ha mandato un modulo del sito (moduli_inviato() in includes/moduli.php)
 *   telefono, email, whatsapp   chi poi ha toccato un numero, un'email o WhatsApp (il conteggio dei clic delle Statistiche, 2.72.0:
 *           con le Statistiche spente non si contano, e la pagina dei risultati lo dice)
 * Un contatto vale per la variante che il visitatore ha visto quel giorno. Le righe dei giorni passati diventano totali (wn_ab_totali)
 * e le impronte si cancellano: dopo un giorno non resta niente che riconduca a una persona.
 *
 * Tabelle: <prefisso>wn_ab_prove, <prefisso>wn_ab_conti, <prefisso>wn_ab_totali (nucleo_ab_installa).
 */

const NUCLEO_AB_TIPI = ['vista' => 'Visite', 'form' => 'Moduli mandati', 'telefono' => 'Chiamate', 'email' => 'Email', 'whatsapp' => 'WhatsApp'];
const NUCLEO_AB_SCHEMA = '1';
// Il verdetto: almeno tante visite per variante e tanti contatti in tutto, poi una differenza che non sia il caso (z >= 1,96).
const NUCLEO_AB_MIN_VISTE = 100;
const NUCLEO_AB_MIN_CONTATTI = 20;

function nucleo_ab_installa(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    if (get_setting('wn_ab_schema', '') === NUCLEO_AB_SCHEMA) return;
    db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('wn_ab_prove') . ' (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `nome` VARCHAR(150) NOT NULL,
        `tipo` VARCHAR(20) NOT NULL DEFAULT \'pagine\',
        `oggetto_id` INT(11) NOT NULL DEFAULT 0,
        `sezione` VARCHAR(12) NOT NULL DEFAULT \'\',
        `stato` VARCHAR(10) NOT NULL DEFAULT \'aperta\',
        `vincitore` CHAR(1) NOT NULL DEFAULT \'\',
        `creata` DATETIME DEFAULT NULL,
        `chiusa` DATETIME DEFAULT NULL,
        PRIMARY KEY (`id`), KEY `stato` (`stato`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('wn_ab_conti') . ' (
        `prova_id` INT(11) NOT NULL,
        `giorno` DATE NOT NULL,
        `tipo` VARCHAR(10) NOT NULL,
        `impronta` BINARY(16) NOT NULL,
        `variante` CHAR(1) NOT NULL,
        PRIMARY KEY (`prova_id`, `giorno`, `tipo`, `impronta`), KEY `giorno` (`giorno`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('wn_ab_totali') . ' (
        `prova_id` INT(11) NOT NULL,
        `variante` CHAR(1) NOT NULL,
        `tipo` VARCHAR(10) NOT NULL,
        `n` INT(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (`prova_id`, `variante`, `tipo`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    save_setting('wn_ab_schema', NUCLEO_AB_SCHEMA);
}

/** Una prova nuova, aperta (dall'editor, solo amministratore). */
function nucleo_ab_crea(string $nome, string $tipo, int $oggetto, string $sezione): int {
    nucleo_ab_installa();
    $nome = mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F]|[\x{10000}-\x{10FFFF}]/u', '', $nome)), 0, 150);
    if ($nome === '') throw new NucleoErrore('Scrivi un nome per la prova.');
    if (!preg_match('/^[a-z0-9]{4,12}$/', $sezione)) throw new NucleoErrore('Sezione non valida.');
    if (!preg_match('/^[a-z][a-z0-9_-]{1,19}$/', $tipo) || $oggetto <= 0) throw new NucleoErrore('Contenuto non valido.');
    db()->prepare('INSERT INTO ' . tbl('wn_ab_prove') . " (nome, tipo, oggetto_id, sezione, stato, creata) VALUES (?, ?, ?, ?, 'aperta', NOW())")->execute([$nome, $tipo, $oggetto, $sezione]);
    $id = (int)db()->lastInsertId();
    nucleo_ab_aperte(true);
    return $id;
}

/** Quante prove aperte ci sono (impostazione letta una volta): senza prove, form e clic non fanno nessuna query in più. */
function nucleo_ab_aperte(bool $ricalcola = false): int {
    if ($ricalcola) {
        try { nucleo_ab_installa(); $n = (int)db()->query('SELECT COUNT(*) FROM ' . tbl('wn_ab_prove') . " WHERE stato = 'aperta'")->fetchColumn(); } catch (Throwable $e) { $n = 0; }
        save_setting('wn_ab_aperte', (string)$n);
        return $n;
    }
    return (int)get_setting('wn_ab_aperte', '0');
}

function nucleo_ab_prova(int $id): ?array {
    static $c = [];
    if ($id <= 0) return null;
    if (!array_key_exists($id, $c)) {
        try {
            nucleo_ab_installa();
            $st = db()->prepare('SELECT * FROM ' . tbl('wn_ab_prove') . ' WHERE id = ?');
            $st->execute([$id]);
            $c[$id] = $st->fetch() ?: null;
        } catch (Throwable $e) { $c[$id] = null; }
    }
    return $c[$id];
}

/** L'impronta del giorno: 16 byte, dalla sale del giorno (casuale, cambia ogni giorno), dall'IP e dal browser. */
function nucleo_ab_impronta(): string {
    if (!function_exists('sicurezza_ip')) require_once __DIR__ . '/sicurezza.php';
    $giorno = date('Y-m-d');
    $sale = (string)get_setting('wn_ab_sale', '');
    if (!str_starts_with($sale, $giorno . ':')) { $sale = $giorno . ':' . bin2hex(random_bytes(16)); save_setting('wn_ab_sale', $sale); }
    return substr(hash('sha256', $sale . '|' . sicurezza_ip() . '|' . (string)($_SERVER['HTTP_USER_AGENT'] ?? ''), true), 0, 16);
}

/** Si conta questa visita? No ai robot, a chi è entrato nel pannello, alle anteprime. */
function nucleo_ab_da_contare(): bool {
    if (PHP_SAPI === 'cli' || !empty($_GET['preview'])) return false;
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '' || strlen($ua) > 600 || !str_starts_with($ua, 'Mozilla/') || preg_match('/bot|crawl|spider|slurp|preview|fetch|curl|wget|python|headless|lighthouse/i', $ua)) return false;
    if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['admin_user_id'])) return false;
    if (function_exists('st_e_del_pannello')) { try { if (st_e_del_pannello()) return false; } catch (Throwable $e) {} }
    return true;
}

/** Quale variante esce per questa prova: 'a' o 'b'. Chiusa: la vincitrice. Aperta: dall'impronta, e la visita si conta. */
function nucleo_ab_scegli(int $provaId, string $idA, bool $haB): string {
    $p = nucleo_ab_prova($provaId);
    if (!$p || !$haB) return 'a';
    if ($p['stato'] !== 'aperta') return $p['vincitore'] === 'b' ? 'b' : 'a';
    if (function_exists('pp_no')) pp_no('prova A/B');
    $imp = nucleo_ab_impronta();
    $variante = (ord(hash('sha256', $imp . '|' . $provaId, true)[0]) & 1) ? 'b' : 'a';
    if (nucleo_ab_da_contare()) nucleo_ab_conta($provaId, 'vista', $variante, $imp);
    return $variante;
}

function nucleo_ab_conta(int $provaId, string $tipo, string $variante, string $imp): void {
    if (!isset(NUCLEO_AB_TIPI[$tipo]) || !in_array($variante, ['a', 'b'], true)) return;
    try {
        db()->prepare('INSERT IGNORE INTO ' . tbl('wn_ab_conti') . ' (prova_id, giorno, tipo, impronta, variante) VALUES (?, CURDATE(), ?, ?, ?)')->execute([$provaId, $tipo, $imp, $variante]);
        nucleo_ab_riassumi();
    } catch (Throwable $e) { error_log('nucleo ab: ' . $e->getMessage()); }
}

/** Le righe dei giorni passati diventano totali e le impronte si cancellano (una volta al giorno). */
function nucleo_ab_riassumi(): void {
    $oggi = date('Y-m-d');
    if (get_setting('wn_ab_riassunto', '') === $oggi) return;
    save_setting('wn_ab_riassunto', $oggi);
    db()->exec('INSERT INTO ' . tbl('wn_ab_totali') . ' (prova_id, variante, tipo, n) SELECT prova_id, variante, tipo, COUNT(*) FROM ' . tbl('wn_ab_conti')
        . ' WHERE giorno < CURDATE() GROUP BY prova_id, variante, tipo ON DUPLICATE KEY UPDATE n = n + VALUES(n)');
    db()->exec('DELETE FROM ' . tbl('wn_ab_conti') . ' WHERE giorno < CURDATE()');
}

/**
 * Un contatto (form, tel, email, whatsapp): vale per ogni prova aperta di cui questo visitatore oggi ha visto una variante.
 * Chiamata da moduli_inviato() e dal conteggio dei clic delle Statistiche. Senza prove aperte: nessuna query.
 */
function nucleo_ab_contatto(string $tipo): void {
    if (!isset(NUCLEO_AB_TIPI[$tipo]) || $tipo === 'vista') return;
    if (nucleo_ab_aperte() <= 0) return;
    try {
        nucleo_ab_installa();
        $imp = nucleo_ab_impronta();
        $st = db()->prepare('SELECT c.prova_id, c.variante FROM ' . tbl('wn_ab_conti') . ' c JOIN ' . tbl('wn_ab_prove') . " p ON p.id = c.prova_id AND p.stato = 'aperta' WHERE c.giorno = CURDATE() AND c.tipo = 'vista' AND c.impronta = ? LIMIT 20");
        $st->execute([$imp]);
        foreach ($st->fetchAll() as $r) nucleo_ab_conta((int)$r['prova_id'], $tipo, (string)$r['variante'], $imp);
    } catch (Throwable $e) { error_log('nucleo ab: ' . $e->getMessage()); }
}

/** I numeri di una prova: ['a' => [tipo => n], 'b' => [...]]. */
function nucleo_ab_numeri(int $id): array {
    nucleo_ab_installa();
    $n = ['a' => array_fill_keys(array_keys(NUCLEO_AB_TIPI), 0), 'b' => array_fill_keys(array_keys(NUCLEO_AB_TIPI), 0)];
    $st = db()->prepare('SELECT variante, tipo, n FROM ' . tbl('wn_ab_totali') . ' WHERE prova_id = ?');
    $st->execute([$id]);
    foreach ($st->fetchAll() as $r) if (isset($n[$r['variante']][$r['tipo']])) $n[$r['variante']][$r['tipo']] += (int)$r['n'];
    $st = db()->prepare('SELECT variante, tipo, COUNT(*) n FROM ' . tbl('wn_ab_conti') . ' WHERE prova_id = ? GROUP BY variante, tipo');
    $st->execute([$id]);
    foreach ($st->fetchAll() as $r) if (isset($n[$r['variante']][$r['tipo']])) $n[$r['variante']][$r['tipo']] += (int)$r['n'];
    return $n;
}

/** Il verdetto in parole: ['testo' =>, 'vince' => '' | 'a' | 'b', 'tassi' => [a, b]]. Prudente: con pochi dati dice di aspettare. */
function nucleo_ab_verdetto(array $n): array {
    $contatti = fn($v) => array_sum(array_diff_key($n[$v], ['vista' => 1]));
    $va = $n['a']['vista']; $vb = $n['b']['vista']; $ca = $contatti('a'); $cb = $contatti('b');
    $ta = $va ? $ca / $va : 0.0; $tb = $vb ? $cb / $vb : 0.0;
    $out = ['vince' => '', 'tassi' => [$ta, $tb]];
    if ($va < NUCLEO_AB_MIN_VISTE || $vb < NUCLEO_AB_MIN_VISTE || $ca + $cb < NUCLEO_AB_MIN_CONTATTI) {
        $out['testo'] = 'È presto per dirlo: servono almeno ' . NUCLEO_AB_MIN_VISTE . ' visite per variante e ' . NUCLEO_AB_MIN_CONTATTI . ' contatti in tutto (ora: ' . $va . ' e ' . $vb . ' visite, ' . ($ca + $cb) . ' contatti). Lascia andare la prova ancora qualche giorno.';
        return $out;
    }
    $p = ($ca + $cb) / ($va + $vb);
    $se = sqrt($p * (1 - $p) * (1 / $va + 1 / $vb));
    $z = $se > 0 ? ($tb - $ta) / $se : 0.0;
    if (abs($z) < 1.96) {
        $out['testo'] = 'Per ora nessuna differenza chiara: le due varianti vanno più o meno uguali. Puoi aspettare ancora, oppure tenere quella che ti piace di più.';
        return $out;
    }
    $out['vince'] = $z > 0 ? 'b' : 'a';
    $meglio = max($ta, $tb); $peggio = min($ta, $tb);
    $out['testo'] = 'La variante ' . strtoupper($out['vince']) . ' porta più contatti: ' . number_format($meglio * 100, 1, ',', '') . ' su cento visite contro ' . number_format($peggio * 100, 1, ',', '') . '. La differenza è abbastanza grande da non sembrare un caso.';
    return $out;
}

/**
 * Chiude la prova tenendo una variante: nella struttura (pubblicata e bozza) del contenuto resta solo quella, senza i segni della
 * prova; la tenuta prende il posto della A. Ritorna true se ha trovato il contenuto.
 */
function nucleo_ab_chiudi(int $id, string $tieni): bool {
    $p = nucleo_ab_prova($id);
    if (!$p || $p['stato'] !== 'aperta' || !in_array($tieni, ['a', 'b'], true)) throw new NucleoErrore('Questa prova è già chiusa o non esiste.');
    require_once __DIR__ . '/editor.php';
    $tabelle = ['pagine' => 'pages', 'articoli' => 'articles'];
    $trovato = false;
    if (isset($tabelle[$p['tipo']])) {
        $tab = tbl($tabelle[$p['tipo']]);
        $st = db()->prepare('SELECT struttura, struttura_bozza FROM ' . $tab . ' WHERE id = ?');
        $st->execute([(int)$p['oggetto_id']]);
        if ($r = $st->fetch()) {
            $trovato = true;
            $nuove = [];
            foreach (['struttura', 'struttura_bozza'] as $c) {
                $a = editor_decodifica((string)($r[$c] ?? ''));
                if (!$a) { $nuove[$c] = $r[$c]; continue; }
                $idA = '';
                foreach ($a['elementi'] as $s) if ((int)($s['impostazioni']['wn_ab_prova'] ?? 0) === $id) $idA = (string)$s['id'];
                $b = null;
                foreach ($a['elementi'] as $s) if ($idA !== '' && ($s['impostazioni']['wn_ab_di'] ?? '') === $idA) $b = $s;
                $out = [];
                foreach ($a['elementi'] as $s) {
                    if ($idA !== '' && ($s['impostazioni']['wn_ab_di'] ?? '') === $idA) continue;
                    if ($idA !== '' && $s['id'] === $idA) {
                        if ($tieni === 'b' && $b) $s = $b;
                        unset($s['impostazioni']['wn_ab_prova'], $s['impostazioni']['wn_ab_di']);
                    }
                    $out[] = $s;
                }
                $a['elementi'] = $out;
                $nuove[$c] = editor_json($a);
            }
            db()->prepare('UPDATE ' . $tab . ' SET struttura = ?, struttura_bozza = ? WHERE id = ?')->execute([$nuove['struttura'], $nuove['struttura_bozza'], (int)$p['oggetto_id']]);
        }
    }
    db()->prepare('UPDATE ' . tbl('wn_ab_prove') . " SET stato = 'chiusa', vincitore = ?, chiusa = NOW() WHERE id = ?")->execute([$tieni, $id]);
    nucleo_ab_aperte(true);
    if (is_file(__DIR__ . '/pagine-pronte.php')) { require_once __DIR__ . '/pagine-pronte.php'; if (function_exists('pp_svuota')) pp_svuota('prova A/B chiusa'); }
    return $trovato;
}

/** Le Statistiche sono accese? (i clic su telefono, email e WhatsApp li contano loro) */
function nucleo_ab_statistiche(): bool {
    return function_exists('cms_addon_attivi') && in_array('statistiche', cms_addon_attivi(), true);
}
