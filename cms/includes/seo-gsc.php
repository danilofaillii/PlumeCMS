<?php
/**
 * plumeCMS 2.66.0 - Search Console più a fondo (proposta 21 del controllo SEO, manuale tecnico 67.1).
 *
 * - periodi di 7, 28, 90 giorni e 16 mesi, ognuno messo a confronto con il periodo uguale subito prima;
 * - "Opportunità": ricerche in posizione 5-20 con molte impressioni, CTR basso per la posizione, pagine che perdono clic;
 * - storico giornaliero salvato nel sito (tabella seo_gsc_storico), così i dati restano anche oltre i 16 mesi di Google;
 * - il riquadro "Su Google" nella scheda di un contenuto (seo_gsc_contenuto()).
 *
 * Tutto passa da seo_google_chiama() con il service account già salvato in SEO e AEO > Motori di ricerca: niente account nuovi.
 * Senza service account le funzioni rispondono con un errore in parole e il pannello lo dice. Le risposte stanno in cache un'ora.
 */

require_once __DIR__ . '/seo.php';
if (is_file(__DIR__ . '/seo-contenuti.php')) require_once __DIR__ . '/seo-contenuti.php';

const SEO_GSC_PERIODI = ['7' => 'Ultimi 7 giorni', '28' => 'Ultimi 28 giorni', '90' => 'Ultimi 3 mesi', '480' => 'Ultimi 16 mesi'];
// CTR atteso per posizione (curva prudente da studi pubblici): sotto la metà la ricerca entra in "CTR basso".
const SEO_GSC_CTR_ATTESO = [1 => 28.0, 2 => 15.0, 3 => 10.0, 4 => 7.0, 5 => 5.0, 6 => 4.0, 7 => 3.0, 8 => 2.5, 9 => 2.0, 10 => 1.8];

function seo_gsc_tabelle(): array {
    return ['seo_gsc_storico' => 'CREATE TABLE ' . tbl('seo_gsc_storico') . ' (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        giorno DATE NOT NULL,
        tipo CHAR(1) NOT NULL DEFAULT \'t\',
        chiave VARCHAR(500) NOT NULL DEFAULT \'\',
        chiave_hash CHAR(32) NOT NULL DEFAULT \'\',
        clic INT UNSIGNED NOT NULL DEFAULT 0,
        impressioni INT UNSIGNED NOT NULL DEFAULT 0,
        posizione DECIMAL(6,2) NOT NULL DEFAULT 0,
        UNIQUE KEY giorno_tipo_chiave (giorno, tipo, chiave_hash),
        KEY tipo_giorno (tipo, giorno)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'];
}

function seo_gsc_installa(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    $impronta = md5(serialize([array_keys(seo_gsc_tabelle()), 1, DB_NAME, DB_PREFIX]));
    if (get_setting('seo_gsc_impronta', '') === $impronta) return;
    foreach (seo_gsc_tabelle() as $nome => $sql) {
        if (!db()->query('SHOW TABLES LIKE ' . db()->quote(DB_PREFIX . $nome))->fetchColumn()) db()->exec($sql);
    }
    save_setting('seo_gsc_impronta', $impronta);
}

/** I giorni di un periodo valido (7, 28, 90, 480); altro diventa 28. */
function seo_gsc_giorni($g): int {
    $g = (string)(int)$g;
    return isset(SEO_GSC_PERIODI[$g]) ? (int)$g : 28;
}

/** Date del periodo e del periodo uguale subito prima: ['inizio','fine','prima_inizio','prima_fine']. Google ha 2-3 giorni di ritardo. */
function seo_gsc_date(int $giorni): array {
    $fine = strtotime(date('Y-m-d', strtotime('-3 days')));
    $inizio = strtotime('-' . ($giorni - 1) . ' days', $fine);
    $pf = strtotime('-1 day', $inizio);
    $pi = strtotime('-' . ($giorni - 1) . ' days', $pf);
    return ['inizio' => date('Y-m-d', $inizio), 'fine' => date('Y-m-d', $fine), 'prima_inizio' => date('Y-m-d', $pi), 'prima_fine' => date('Y-m-d', $pf)];
}

/**
 * Una richiesta a searchAnalytics/query con la cache di un'ora (impostazione seo_gsc_q_<md5>). Ritorna ['righe' => [...]] con
 * chiavi, clic, impressioni, ctr (percento), posizione; oppure ['errore' => string].
 */
function seo_gsc_richiesta(array $corpo, bool $forza = false): array {
    $corpo += ['dataState' => 'all'];
    $chiave = 'seo_gsc_q_' . md5(json_encode($corpo) . seo_gsc_proprieta());
    $cache = json_decode((string)get_setting($chiave, ''), true);
    if (!$forza && is_array($cache) && ($cache['quando'] ?? 0) > time() - 3600 && is_array($cache['righe'] ?? null)) return ['righe' => $cache['righe'], 'quando' => (int)$cache['quando']];
    if (!seo_google_sa()) return ['errore' => 'Serve il service account Google: SEO e AEO, scheda Motori di ricerca, riquadro Google.'];
    $r = seo_google_chiama(SEO_GSC_API . rawurlencode(seo_gsc_proprieta()) . '/searchAnalytics/query', [SEO_AMBITO_GSC], 'POST', $corpo, 30);
    if (isset($r['errore'])) return ['errore' => $r['errore']];
    $righe = [];
    foreach ($r['dati']['rows'] ?? [] as $x) {
        if (!is_array($x)) continue;
        $righe[] = ['chiavi' => array_map('strval', (array)($x['keys'] ?? [])), 'clic' => (int)($x['clicks'] ?? 0), 'impressioni' => (int)($x['impressions'] ?? 0),
            'ctr' => round(((float)($x['ctr'] ?? 0)) * 100, 2), 'posizione' => round((float)($x['position'] ?? 0), 1)];
    }
    save_setting($chiave, json_encode(['quando' => time(), 'righe' => $righe], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    // le chiavi della cache si tengono in un elenco, per poterle togliere tutte con "Rileggi adesso" e non lasciarne a migliaia
    $el = json_decode((string)get_setting('seo_gsc_q_elenco', '[]'), true);
    $el = is_array($el) ? $el : [];
    $el[$chiave] = time();
    foreach ($el as $k => $t) if ($t < time() - 86400) { save_setting($k, ''); unset($el[$k]); }
    save_setting('seo_gsc_q_elenco', json_encode($el));
    return ['righe' => $righe, 'quando' => time()];
}

/** Toglie la cache delle richieste (pulsante "Rileggi adesso da Search Console"). */
function seo_gsc_svuota_cache(): void {
    $el = json_decode((string)get_setting('seo_gsc_q_elenco', '[]'), true);
    foreach (is_array($el) ? $el : [] as $k => $t) if (is_string($k) && str_starts_with($k, 'seo_gsc_q_')) save_setting($k, '');
    save_setting('seo_gsc_q_elenco', '[]');
}

/** Delta in percento fra prima e dopo ('' se prima è zero). */
function seo_gsc_delta(float $prima, float $dopo): string {
    if ($prima <= 0) return $dopo > 0 ? 'nuovo' : '';
    $d = (int)round(($dopo - $prima) / $prima * 100);
    return ($d > 0 ? '+' : '') . $d . '%';
}

/**
 * Il confronto di un periodo con quello prima: ['date', 'totali' => [clic, impressioni, ctr, posizione, *_prima],
 * 'pagine' => [...], 'ricerche' => [...]]; ogni riga ha clic, impressioni, ctr, posizione e gli stessi "_prima". Oppure ['errore'].
 */
function seo_gsc_confronto(int $giorni, bool $forza = false): array {
    $giorni = seo_gsc_giorni($giorni);
    $d = seo_gsc_date($giorni);
    $out = ['date' => $d, 'giorni' => $giorni, 'totali' => [], 'pagine' => [], 'ricerche' => [], 'quando' => 0];
    foreach (['dopo' => [$d['inizio'], $d['fine']], 'prima' => [$d['prima_inizio'], $d['prima_fine']]] as $quale => [$da, $a]) {
        $t = seo_gsc_richiesta(['startDate' => $da, 'endDate' => $a, 'dimensions' => [], 'rowLimit' => 1], $forza);
        if (isset($t['errore'])) return ['errore' => $t['errore']];
        $out['quando'] = max($out['quando'], (int)($t['quando'] ?? 0));
        $x = $t['righe'][0] ?? ['clic' => 0, 'impressioni' => 0, 'ctr' => 0, 'posizione' => 0];
        $suff = $quale === 'prima' ? '_prima' : '';
        foreach (['clic', 'impressioni', 'ctr', 'posizione'] as $k) $out['totali'][$k . $suff] = $x[$k];
        foreach (['page' => 'pagine', 'query' => 'ricerche'] as $dim => $dove) {
            $r = seo_gsc_richiesta(['startDate' => $da, 'endDate' => $a, 'dimensions' => [$dim], 'rowLimit' => 250], $forza);
            if (isset($r['errore'])) return ['errore' => $r['errore']];
            foreach ($r['righe'] as $y) {
                $k = (string)($y['chiavi'][0] ?? '');
                if ($k === '') continue;
                $out[$dove][$k] = ($out[$dove][$k] ?? ['chiave' => $k, 'clic' => 0, 'impressioni' => 0, 'ctr' => 0, 'posizione' => 0, 'clic_prima' => 0, 'impressioni_prima' => 0, 'ctr_prima' => 0, 'posizione_prima' => 0]);
                foreach (['clic', 'impressioni', 'ctr', 'posizione'] as $c) $out[$dove][$k][$c . $suff] = $y[$c];
            }
        }
    }
    foreach (['pagine', 'ricerche'] as $dove) {
        $out[$dove] = array_values($out[$dove]);
        usort($out[$dove], fn($a, $b) => $b['clic'] <=> $a['clic'] ?: $b['impressioni'] <=> $a['impressioni']);
    }
    return $out;
}

/** Una ricerca che è una domanda (chi, come, cosa, quanto, perché... o con il punto di domanda). */
function seo_gsc_e_domanda(string $q): bool {
    return (bool)preg_match('/(\?|^(chi|come|cosa|che cos|quando|quanto|quanti|quanta|quale|quali|perch|dove|si pu|posso|serve|conviene|meglio)\b)/iu', trim($q));
}

/** Il CTR atteso per una posizione (percento). */
function seo_gsc_ctr_atteso(float $pos): float {
    $p = max(1, (int)round($pos));
    return SEO_GSC_CTR_ATTESO[$p] ?? 1.0;
}

/** Il percorso del sito di un indirizzo di Search Console (senza la cartella del sito). */
function seo_gsc_percorso(string $url): string {
    $p = (string)parse_url($url, PHP_URL_PATH);
    $base = rtrim((string)parse_url(SITO_URL, PHP_URL_PATH), '/');
    if ($base !== '' && str_starts_with($p, $base)) $p = substr($p, strlen($base));
    return $p === '' ? '/' : $p;
}

/** Il contenuto del pannello per un percorso: ['tipo','id','titolo','modifica'] o null. */
function seo_gsc_contenuto_di(string $percorso): ?array {
    static $mappa = null;
    if ($mappa === null) {
        $mappa = [];
        foreach (function_exists('seo_c_righe_pubblicate') ? seo_c_righe_pubblicate() : [] as $r) {
            $mappa[$r['percorso']] = ['tipo' => $r['tipo'], 'id' => (int)$r['id'], 'titolo' => (string)$r['title'],
                'modifica' => 'contenuto.php?tipo=' . $r['tipo'] . '&id=' . (int)$r['id'] . '#seo-google'];
        }
    }
    $p = '/' . trim($percorso, '/') . '/';
    if ($percorso === '/') $p = '/';
    return $mappa[$p] ?? null;
}

/**
 * Le opportunità del periodo (28 giorni di partenza), le più promettenti prima. Ogni voce: ['tipo' (posizione|ctr|calo),
 * 'ricerca', 'pagina', 'percorso', 'contenuto', 'clic', 'impressioni', 'posizione', 'ctr', 'consiglio' (in parole)].
 */
function seo_gsc_opportunita(int $giorni = 28, bool $forza = false, int $max = 30): array {
    $giorni = seo_gsc_giorni($giorni);
    $d = seo_gsc_date($giorni);
    $r = seo_gsc_richiesta(['startDate' => $d['inizio'], 'endDate' => $d['fine'], 'dimensions' => ['query', 'page'], 'rowLimit' => 1000], $forza);
    if (isset($r['errore'])) return ['errore' => $r['errore']];
    $soglia = $giorni <= 7 ? 15 : ($giorni <= 28 ? 50 : 150);
    $voci = [];
    foreach ($r['righe'] as $x) {
        $q = (string)($x['chiavi'][0] ?? ''); $pag = (string)($x['chiavi'][1] ?? '');
        if ($q === '' || $pag === '') continue;
        $perc = seo_gsc_percorso($pag);
        $base = ['ricerca' => $q, 'pagina' => $pag, 'percorso' => $perc, 'contenuto' => seo_gsc_contenuto_di($perc), 'clic' => $x['clic'],
            'impressioni' => $x['impressioni'], 'posizione' => $x['posizione'], 'ctr' => $x['ctr']];
        if ($x['posizione'] >= 5 && $x['posizione'] <= 20 && $x['impressioni'] >= $soglia) {
            $consiglio = seo_gsc_e_domanda($q)
                ? 'Aggiungi una domanda frequente con «' . $q . '» e una risposta breve, e riprendi la ricerca nel titolo o nella descrizione.'
                : 'Riscrivi il titolo per Google e la descrizione usando «' . $q . '»: sei in posizione ' . $x['posizione'] . ', basta poco per salire in prima pagina.';
            $voci[] = $base + ['tipo' => 'posizione', 'consiglio' => $consiglio, 'peso' => $x['impressioni'] * (21 - $x['posizione'])];
        } elseif ($x['posizione'] < 10.5 && $x['impressioni'] >= max(30, (int)($soglia * 0.6)) && $x['ctr'] < seo_gsc_ctr_atteso($x['posizione']) / 2) {
            $voci[] = $base + ['tipo' => 'ctr', 'peso' => $x['impressioni'] * 5,
                'consiglio' => 'Ti vedono ma cliccano poco (' . $x['ctr'] . '% invece di circa ' . seo_gsc_ctr_atteso($x['posizione']) . '% per la posizione ' . $x['posizione'] . '): rendi titolo e descrizione più chiari e invitanti per chi cerca «' . $q . '».'];
        }
    }
    // pagine che perdono clic: dal confronto con il periodo prima (almeno 10 clic prima, calo del 30% o più)
    $c = seo_gsc_confronto($giorni, $forza);
    if (!isset($c['errore'])) {
        foreach ($c['pagine'] as $p) {
            if ($p['clic_prima'] < 10) continue;
            $calo = (int)round((1 - $p['clic'] / max(1, $p['clic_prima'])) * 100);
            if ($calo < 30) continue;
            $perc = seo_gsc_percorso($p['chiave']);
            $voci[] = ['tipo' => 'calo', 'ricerca' => '', 'pagina' => $p['chiave'], 'percorso' => $perc, 'contenuto' => seo_gsc_contenuto_di($perc),
                'clic' => $p['clic'], 'impressioni' => $p['impressioni'], 'posizione' => $p['posizione'], 'ctr' => $p['ctr'], 'peso' => $p['clic_prima'] * 10,
                'consiglio' => 'Clic in calo del ' . $calo . '% (da ' . $p['clic_prima'] . ' a ' . $p['clic'] . '): rileggi la pagina, aggiorna date e dati, controlla che il titolo risponda ancora a quello che si cerca.'];
        }
    }
    usort($voci, fn($a, $b) => $b['peso'] <=> $a['peso']);
    return ['voci' => array_slice($voci, 0, $max), 'date' => $d];
}

/**
 * I dati di Google per un contenuto (riquadro "Su Google" della scheda): ['totali', 'ricerche' (le prime 10), 'date'] oppure
 * ['errore']. Il percorso è quello del sito (/slug/), l'indirizzo per Google si fa con SITO_URL.
 */
function seo_gsc_contenuto(string $percorso, bool $forza = false): array {
    $percorso = '/' . trim($percorso, '/') . '/';
    if ($percorso === '//') $percorso = '/';
    $url = SITO_URL . $percorso;
    $d = seo_gsc_date(28);
    $filtro = ['dimensionFilterGroups' => [['filters' => [['dimension' => 'page', 'operator' => 'equals', 'expression' => $url]]]]];
    $out = ['url' => $url, 'date' => $d, 'totali' => [], 'ricerche' => []];
    foreach (['' => [$d['inizio'], $d['fine']], '_prima' => [$d['prima_inizio'], $d['prima_fine']]] as $suff => [$da, $a]) {
        $t = seo_gsc_richiesta(['startDate' => $da, 'endDate' => $a, 'dimensions' => [], 'rowLimit' => 1] + $filtro, $forza);
        if (isset($t['errore'])) return ['errore' => $t['errore']];
        $x = $t['righe'][0] ?? ['clic' => 0, 'impressioni' => 0, 'ctr' => 0, 'posizione' => 0];
        foreach (['clic', 'impressioni', 'ctr', 'posizione'] as $k) $out['totali'][$k . $suff] = $x[$k];
    }
    $q = seo_gsc_richiesta(['startDate' => $d['inizio'], 'endDate' => $d['fine'], 'dimensions' => ['query'], 'rowLimit' => 10] + $filtro, $forza);
    if (isset($q['errore'])) return ['errore' => $q['errore']];
    foreach ($q['righe'] as $x) $out['ricerche'][] = ['ricerca' => (string)($x['chiavi'][0] ?? ''), 'clic' => $x['clic'], 'impressioni' => $x['impressioni'], 'ctr' => $x['ctr'], 'posizione' => $x['posizione']];
    return $out;
}

/**
 * Lo storico giornaliero: una volta al giorno (dal cron e dal giro quotidiano) salva i totali per giorno degli ultimi 30 giorni
 * e pagine e ricerche per giorno degli ultimi 5 (i dati di Google si assestano in qualche giorno). Ritorna le righe scritte,
 * -1 senza service account, -2 se ha già girato oggi. $forza rifà anche se ha già girato.
 */
function seo_gsc_storico_aggiorna(bool $forza = false): int {
    if (!seo_google_sa()) return -1;
    if (!$forza && get_setting('seo_gsc_storico_giorno', '') === date('Y-m-d')) return -2;
    save_setting('seo_gsc_storico_giorno', date('Y-m-d'));
    seo_gsc_installa();
    $fine = date('Y-m-d', strtotime('-3 days'));
    $scritte = 0;
    $st = db()->prepare('INSERT INTO ' . tbl('seo_gsc_storico') . ' (giorno, tipo, chiave, chiave_hash, clic, impressioni, posizione) VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE clic = VALUES(clic), impressioni = VALUES(impressioni), posizione = VALUES(posizione)');
    foreach (['t' => [[ 'date'], 30], 'p' => [['date', 'page'], 5], 'q' => [['date', 'query'], 5]] as $tipo => [$dim, $giorni]) {
        $r = seo_gsc_richiesta(['startDate' => date('Y-m-d', strtotime('-' . ($giorni - 1) . ' days', strtotime($fine))), 'endDate' => $fine, 'dimensions' => $dim, 'rowLimit' => 5000], true);
        if (isset($r['errore'])) { seo_log('google', 'storico', 'errore', 0, $r['errore']); return $scritte; }
        foreach ($r['righe'] as $x) {
            $g = (string)($x['chiavi'][0] ?? '');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $g)) continue;
            $k = $tipo === 't' ? '' : mb_substr((string)preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', (string)($x['chiavi'][1] ?? '')), 0, 500);
            if ($tipo !== 't' && $k === '') continue;
            $st->execute([$g, $tipo, $k, md5($k), max(0, $x['clic']), max(0, $x['impressioni']), min(9999, max(0, $x['posizione']))]);
            $scritte++;
        }
    }
    seo_log('google', 'storico', 'ok', 200, $scritte . ' righe');
    return $scritte;
}

/** Lo storico per mese dei totali: [['mese' => 'AAAA-MM', 'clic', 'impressioni', 'giorni']], dal più recente. */
function seo_gsc_storico_mesi(int $max = 36): array {
    try {
        seo_gsc_installa();
        return db()->query('SELECT DATE_FORMAT(giorno, \'%Y-%m\') AS mese, SUM(clic) AS clic, SUM(impressioni) AS impressioni, COUNT(*) AS giorni FROM '
            . tbl('seo_gsc_storico') . " WHERE tipo = 't' GROUP BY mese ORDER BY mese DESC LIMIT " . max(1, min(120, $max)))->fetchAll();
    } catch (Throwable $e) { return []; }
}

/** L'HTML del riquadro "Su Google" (escape di tutto quello che arriva da Google). */
function seo_gsc_contenuto_html(array $g): string {
    $t = $g['totali'];
    $riga = fn(string $nome, $v, $p, bool $menoMeglio = false) => '<div class="sg-num"><b>' . h((string)$v) . '</b><span>' . h($nome) . '</span>'
        . (($d = seo_gsc_delta((float)$p, (float)$v)) !== '' ? '<em class="' . ((str_starts_with($d, '-') xor $menoMeglio) ? 'seo-no' : 'seo-ok') . '">' . h($d) . '</em>' : '') . '</div>';
    $out = '<p class="hint">Dal ' . h(date('d/m/Y', strtotime($g['date']['inizio']))) . ' al ' . h(date('d/m/Y', strtotime($g['date']['fine']))) . ', a confronto con i 28 giorni prima.</p>';
    $out .= '<div class="sg-nums">' . $riga('clic', $t['clic'], $t['clic_prima']) . $riga('impressioni', $t['impressioni'], $t['impressioni_prima'])
        . $riga('CTR %', $t['ctr'], $t['ctr_prima']) . $riga('posizione media', $t['posizione'], $t['posizione_prima'], true) . '</div>';
    if (!$g['ricerche']) return $out . '<p class="hint">Nessuna ricerca con questa pagina nel periodo: Google non l\'ha ancora mostrata o è nuova.</p>';
    $out .= '<table class="seo-tab"><thead><tr><th>Ricerca</th><th>Clic</th><th>Impr.</th><th>Pos.</th></tr></thead><tbody>';
    foreach ($g['ricerche'] as $q) $out .= '<tr><td>' . h($q['ricerca']) . '</td><td>' . (int)$q['clic'] . '</td><td>' . (int)$q['impressioni'] . '</td><td>' . h((string)$q['posizione']) . '</td></tr>';
    return $out . '</tbody></table><p class="hint">Le ricerche in posizione 5-20 sono le più facili da migliorare: riprendile nel titolo per Google, nella descrizione o in una domanda frequente.</p>';
}
