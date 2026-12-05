<?php
/**
 * 3.0.0: il motore dei widget per vendere (editor-widget-vendere.php). Manuale tecnico, capitolo dei widget per vendere.
 *
 * Regole che non si cambiano:
 *  - un prezzo non arriva mai dal browser. Il widget mette nel modulo la sua configurazione (domande, prezzi, opzioni) firmata
 *    con HMAC (vv_firma, come la Richiesta di prenotazione), con l'ora in cui è stata scritta: il server legge solo una
 *    configurazione con la firma giusta e più giovane di VV_CFG_DURATA, e ricalcola il totale dalle risposte;
 *  - ogni richiesta passa dal motore dei form (form_ricevi() di includes/form.php) sotto un form di appoggio spento, che nasce
 *    da solo alla prima richiesta: Invii dei form, avviso via email (a chi dice il form, Form > «nome» > Dopo l'invio), evento
 *    modulo_inviato per il CRM, flussi della newsletter, captcha o domanda di controllo, limite di 5 invii l'ora per IP;
 *  - i file "in cambio dell'email" sono i Download riservati e arrivano dopo la doppia conferma, come il campo "Dopo la conferma,
 *    dai questo file" dei form (omaggio): niente consensi, liste o link nuovi;
 *  - il carrello è quello della Vetrina (vt_carrello_aggiungi): niente carrelli nuovi; con la Vetrina spenta i widget lo dicono
 *    nell'editor e sul sito non escono;
 *  - i buoni regalo si pagano fuori dal sito: il CMS non tocca mai dati di carte.
 * Tabelle (utf8mb4, nate al primo uso): vendere_buoni, vendere_limiti, vendere_trova.
 */

require_once __DIR__ . '/moduli.php';
require_once __DIR__ . '/vendere-formula.php';

const VV_CFG_DURATA = 172800;        // due giorni: una pagina rimasta aperta più a lungo va ricaricata
const VV_CFG_MAX = 24000;            // byte della configurazione firmata (in base64)
const VV_DOMANDE_MAX = 15;
const VV_OPZIONI_MAX = 12;
const VV_TROVA_ORA = 30;             // conteggi del Trova il servizio per connessione in un'ora
const VV_BUONO_ALFABETO = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // senza 0, O, 1, I: si leggono al telefono
const VV_FORM = [
    'preventivo' => ['vendere-preventivi', 'Preventivi veloci', 'Le richieste che arrivano dal widget Preventivo veloce, con le risposte e il prezzo indicativo calcolato dal sito.'],
    'configurazione' => ['vendere-configurazioni', 'Richieste di configurazione', 'Le richieste che arrivano dal widget Configuratore, con le opzioni scelte e il prezzo.'],
    'buono' => ['vendere-buoni-regalo', 'Buoni regalo', 'Le richieste di buoni regalo. Li segni pagati e li generi in Newsletter e form > Buoni regalo.'],
];
const VV_ERRORI = [
    'scaduto' => 'La pagina è rimasta aperta troppo a lungo: ricaricala e riprova.',
    'risposta' => 'Controlla le risposte: ne manca una o una non è fra quelle possibili.',
    'importo' => 'Scegli un importo fra quelli possibili.',
    'nome' => 'Scrivi il tuo nome.',
    'destinatario' => 'Scrivi a chi è il regalo.',
    'telefono' => 'Controlla il numero di telefono.',
    'origine' => 'Richiesta non valida: arriva da un altro sito.',
    'domanda' => 'La risposta alla domanda di controllo non è giusta: riprova.',
    'vetrina' => 'Il negozio non è disponibile in questo momento.',
    'esaurito' => 'Una delle opzioni scelte non è disponibile.',
];

// ------------------------------------------------------------
// Firma, origine, errori
// ------------------------------------------------------------

/** La configurazione firmata: [testo base64, firma]. $tipo separa le firme dei widget (una del preventivo non vale per il buono). */
function vv_firma(string $tipo, array $cfg): array {
    $cfg['t'] = time();
    $b = base64_encode((string)json_encode($cfg, JSON_UNESCAPED_UNICODE));
    return [$b, hash_hmac('sha256', 'vendere|' . $tipo . '|' . $b, moduli_segreto())];
}

/** La configurazione arrivata, se la firma è giusta e non è scaduta: altrimenti null (o 'scaduto'). */
function vv_verifica(string $tipo, mixed $b, mixed $firma): array|string|null {
    if (!is_string($b) || !is_string($firma) || $b === '' || strlen($b) > VV_CFG_MAX || !preg_match('/^[a-f0-9]{64}$/', $firma)) return null;
    if (!hash_equals(hash_hmac('sha256', 'vendere|' . $tipo . '|' . $b, moduli_segreto()), $firma)) return null;
    $c = json_decode((string)base64_decode($b, true), true);
    if (!is_array($c)) return null;
    $t = (int)($c['t'] ?? 0);
    if ($t < time() - VV_CFG_DURATA || $t > time() + 300) return 'scaduto';
    return $c;
}

/** Una firma corta per un valore (il totale nel ritorno, il link del buono). */
function vv_sigla(string $cosa, int $lung = 20): string {
    return substr(hash_hmac('sha256', 'vendere-sigla|' . $cosa, moduli_segreto()), 0, $lung);
}

/** La richiesta arriva da questo sito? Origin uguale (o assente, nei moduli senza JavaScript); Sec-Fetch-Site mai cross-site. */
function vv_stessa_origine(): bool {
    $sfs = strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
    if ($sfs !== '' && !in_array($sfs, ['same-origin', 'none'], true)) return false;
    $o = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($o === '') return true;
    $porta = fn($u) => isset($u['port']) ? ':' . $u['port'] : '';
    $u = parse_url($o) ?: [];
    $sito = parse_url(cms_url_sito()) ?: [];
    $chi = strtolower(($u['host'] ?? '') . $porta($u));
    return $chi !== '' && in_array($chi, [strtolower((string)($_SERVER['HTTP_HOST'] ?? '')), strtolower(($sito['host'] ?? '') . $porta($sito))], true);
}

/** Il messaggio di un codice d'errore (dei widget, dei form, dei moduli). */
function vv_errore(string $codice): string {
    if (str_starts_with($codice, 'campo:')) return 'Controlla il campo «' . mb_substr(substr($codice, 6), 0, 80) . '».';
    return VV_ERRORI[$codice] ?? (MODULI_ERRORI[$codice] ?? 'Qualcosa non ha funzionato: riprova.');
}

/** Un testo corto pulito: stringa, senza a capo né caratteri di controllo, al massimo $max caratteri. */
function vv_testo(mixed $x, int $max = 200, bool $righe = false): string {
    $s = is_scalar($x) ? (string)$x : '';
    $s = mb_convert_encoding($s, 'UTF-8', 'UTF-8');
    $s = (string)preg_replace($righe ? '/[\x00-\x09\x0B-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', $righe ? '' : ' ', $s);
    return mb_substr(trim($s), 0, $max);
}

/** Un importo in euro all'italiana: 1.250 € oppure 12,50 €. */
function vv_euro(float $x, string $valuta = '€'): string {
    $x = vv_arrotonda($x, 2);
    return vv_numero_it($x, floor($x) == $x ? 0 : 2) . ' ' . $valuta;
}

// ------------------------------------------------------------
// Prezzi: "120", "100-150", "x1,2"
// ------------------------------------------------------------

/** Un prezzo scritto a mano: ['min', 'max', 'per' => false] da aggiungere, oppure ['per' => true, 'min' = 'max' = fattore]. */
function vv_prezzo(mixed $s): array {
    $s = str_replace(['€', ' ', "\u{00A0}"], '', vv_testo($s, 40));
    $s = str_replace(',', '.', $s);
    if (preg_match('/^[x×*](\d+(?:\.\d+)?)$/iu', $s, $m)) { $f = min(100.0, (float)$m[1]); return ['min' => $f, 'max' => $f, 'per' => true]; }
    if (preg_match('/^(\d+(?:\.\d+)?)(?:-|\x{2013}|a)(\d+(?:\.\d+)?)$/u', $s, $m)) { $a = min(1e9, (float)$m[1]); $b = min(1e9, (float)$m[2]); return ['min' => min($a, $b), 'max' => max($a, $b), 'per' => false]; }
    if (preg_match('/^([+-]?\d+(?:\.\d+)?)$/', $s, $m)) { $a = max(-1e9, min(1e9, (float)$m[1])); return ['min' => $a, 'max' => $a, 'per' => false]; }
    return ['min' => 0.0, 'max' => 0.0, 'per' => false];
}

/** Le opzioni di una domanda da un testo, una per riga: "Etichetta | prezzo". Al massimo VV_OPZIONI_MAX, etichette diverse. */
function vv_opzioni(mixed $testo): array {
    $out = []; $viste = [];
    foreach (preg_split('/\R/u', is_scalar($testo) ? (string)$testo : '') as $r) {
        $r = trim($r);
        if ($r === '') continue;
        $p = strrpos($r, '|');
        $et = vv_testo($p === false ? $r : substr($r, 0, $p), 120);
        if ($et === '' || isset($viste[mb_strtolower($et)])) continue;
        $viste[mb_strtolower($et)] = true;
        $out[] = ['etichetta' => $et, 'prezzo' => $p === false ? '' : vv_testo(substr($r, $p + 1), 40)];
        if (count($out) >= VV_OPZIONI_MAX) break;
    }
    return $out;
}

/** Le domande del preventivo, ripulite: tipo, opzioni, minimo e massimo. */
function vv_preventivo_domande(mixed $domande): array {
    $out = [];
    foreach (array_slice(is_array($domande) ? array_values($domande) : [], 0, VV_DOMANDE_MAX) as $d) {
        if (!is_array($d) || vv_testo($d['domanda'] ?? '') === '') continue;
        $tipo = in_array($d['tipo'] ?? '', ['singola', 'multipla', 'numero', 'sino'], true) ? $d['tipo'] : 'singola';
        $q = ['domanda' => vv_testo($d['domanda'], 200), 'aiuto' => vv_testo($d['aiuto'] ?? '', 300), 'tipo' => $tipo, 'obbligatoria' => !array_key_exists('obbligatoria', $d) || !empty($d['obbligatoria'])];
        if (in_array($tipo, ['singola', 'multipla'], true)) {
            $q['opzioni'] = vv_opzioni($d['opzioni'] ?? '');
            if (!$q['opzioni']) continue;
        } elseif ($tipo === 'numero') {
            $min = is_numeric($d['minimo'] ?? null) ? (float)$d['minimo'] : 1; $max = is_numeric($d['massimo'] ?? null) ? (float)$d['massimo'] : 10;
            $q['minimo'] = (int)max(-1e6, min(1e6, min($min, $max))); $q['massimo'] = (int)max(-1e6, min(1e6, max($min, $max)));
            $q['unita'] = vv_testo($d['unita'] ?? '', 30);
            $q['prezzo'] = vv_testo($d['prezzo'] ?? '', 40);
        } else {
            $q['prezzo'] = vv_testo($d['prezzo'] ?? '', 40);
        }
        $out[] = $q;
    }
    return $out;
}

/**
 * Il totale indicativo dalle risposte: ['min', 'max', 'righe' => [[domanda, risposta]], 'errore' => '' | 'risposta'].
 * Risposte: per indice di domanda; singola = indice dell'opzione, multipla = elenco di indici, numero = numero, sino = 'si'|'no'.
 * Totale = (base + somma dei prezzi) per il prodotto dei fattori, mai sotto zero.
 */
function vv_preventivo_calcola(array $cfg, array $risposte): array {
    $base = vv_prezzo($cfg['base'] ?? '');
    $min = $base['per'] ? 0.0 : $base['min']; $max = $base['per'] ? 0.0 : $base['max'];
    $fmin = 1.0; $fmax = 1.0; $righe = [];
    $aggiungi = function (array $p, float $volte = 1.0) use (&$min, &$max, &$fmin, &$fmax) {
        if ($p['per']) { $fmin *= $p['min']; $fmax *= $p['max']; } else { $min += $p['min'] * $volte; $max += $p['max'] * $volte; }
    };
    foreach ((array)($cfg['domande'] ?? []) as $i => $q) {
        $r = $risposte[$i] ?? null;
        switch ($q['tipo']) {
            case 'singola':
                if ($r === null || $r === '') { if ($q['obbligatoria']) return ['errore' => 'risposta']; break; }
                if (!is_scalar($r) || !ctype_digit((string)$r) || !isset($q['opzioni'][(int)$r])) return ['errore' => 'risposta'];
                $o = $q['opzioni'][(int)$r]; $aggiungi(vv_prezzo($o['prezzo']));
                $righe[] = [$q['domanda'], $o['etichetta']];
                break;
            case 'multipla':
                $sc = is_array($r) ? $r : ($r === null || $r === '' ? [] : [$r]);
                if (count($sc) > VV_OPZIONI_MAX) return ['errore' => 'risposta'];
                $et = [];
                foreach (array_unique(array_map(fn($x) => is_scalar($x) ? (string)$x : '-', $sc)) as $x) {
                    if (!ctype_digit($x) || !isset($q['opzioni'][(int)$x])) return ['errore' => 'risposta'];
                    $aggiungi(vv_prezzo($q['opzioni'][(int)$x]['prezzo'])); $et[] = $q['opzioni'][(int)$x]['etichetta'];
                }
                if (!$et && $q['obbligatoria']) return ['errore' => 'risposta'];
                $righe[] = [$q['domanda'], $et ? implode(', ', $et) : 'nessuna'];
                break;
            case 'numero':
                $x = is_scalar($r) ? str_replace(',', '.', trim((string)$r)) : '';
                if ($x === '') { if ($q['obbligatoria']) return ['errore' => 'risposta']; break; }
                if (!is_numeric($x) || (float)$x < $q['minimo'] || (float)$x > $q['massimo']) return ['errore' => 'risposta'];
                $aggiungi(vv_prezzo($q['prezzo']), (float)$x);
                $righe[] = [$q['domanda'], vv_numero_it((float)$x, floor((float)$x) == (float)$x ? 0 : 2) . ($q['unita'] !== '' ? ' ' . $q['unita'] : '')];
                break;
            case 'sino':
                if (!in_array($r, ['si', 'no'], true)) { if ($q['obbligatoria'] || ($r !== null && $r !== '')) return ['errore' => 'risposta']; break; }
                if ($r === 'si') $aggiungi(vv_prezzo($q['prezzo']));
                $righe[] = [$q['domanda'], $r === 'si' ? 'Sì' : 'No'];
                break;
        }
    }
    $a = max(0.0, vv_arrotonda($min * $fmin, 2)); $b = max(0.0, vv_arrotonda($max * $fmax, 2));
    return ['min' => min($a, $b), 'max' => max($a, $b), 'righe' => $righe, 'errore' => ''];
}

/** "da 120 a 150 €" oppure "150 €". */
function vv_intervallo(float $a, float $b, string $valuta = '€'): string {
    return abs($a - $b) < 0.005 ? vv_euro($a, $valuta) : 'da ' . vv_numero_it($a, floor($a) == $a ? 0 : 2) . ' a ' . vv_euro($b, $valuta);
}

// ------------------------------------------------------------
// Configuratore: gruppi di opzioni
// ------------------------------------------------------------

/** I gruppi dalle opzioni del widget (in ordine di comparsa): [nome => [opzioni]]. Ogni opzione: etichetta, prezzo, immagine, disponibile. */
function vv_config_gruppi(mixed $opzioni): array {
    $g = [];
    foreach (array_slice(is_array($opzioni) ? array_values($opzioni) : [], 0, 40) as $o) {
        if (!is_array($o)) continue;
        $gr = vv_testo($o['gruppo'] ?? '', 60); $et = vv_testo($o['etichetta'] ?? '', 120);
        if ($gr === '' || $et === '') continue;
        if (!isset($g[$gr]) && count($g) >= 8) continue;
        $g[$gr] ??= [];
        if (count($g[$gr]) >= VV_OPZIONI_MAX) continue;
        $p = vv_prezzo($o['sovrapprezzo'] ?? '');
        $g[$gr][] = ['etichetta' => $et, 'prezzo' => $p['per'] ? 0.0 : $p['min'], 'immagine' => is_string($o['immagine'] ?? null) && preg_match('~^(https?://|/)[^"\'<>\s]*$~', $o['immagine']) ? mb_substr($o['immagine'], 0, 500) : '', 'disponibile' => !array_key_exists('disponibile', $o) || !empty($o['disponibile'])];
    }
    return $g;
}

/** Il prezzo e il riepilogo di una configurazione: ['totale', 'righe', 'errore']. $scelte: [indice del gruppo => indice dell'opzione]. */
function vv_config_calcola(array $cfg, array $scelte): array {
    $tot = (float)($cfg['base'] ?? 0); $righe = [];
    foreach (array_values((array)($cfg['gruppi'] ?? [])) as $i => $gr) {
        $x = $scelte[$i] ?? null;
        if (!is_scalar($x) || !ctype_digit((string)$x) || !isset($gr['opzioni'][(int)$x])) return ['errore' => 'risposta'];
        $o = $gr['opzioni'][(int)$x];
        if (empty($o['disponibile'])) return ['errore' => 'esaurito'];
        $tot += (float)$o['prezzo'];
        $righe[] = [$gr['nome'], $o['etichetta'] . ($o['prezzo'] != 0 ? ' (' . ($o['prezzo'] > 0 ? '+' : '') . vv_euro((float)$o['prezzo'], (string)($cfg['valuta'] ?? '€')) . ')' : '')];
    }
    return ['totale' => max(0.0, vv_arrotonda($tot, 2)), 'righe' => $righe, 'errore' => ''];
}

// ------------------------------------------------------------
// Vetrina e Statistiche (addon): si usano, non si copiano
// ------------------------------------------------------------

/** La Vetrina è accesa? Carica il suo motore (vt_*) se serve. */
function vv_vetrina(): bool {
    static $si = null;
    if ($si !== null) return $si;
    $si = false;
    try {
        if (function_exists('cms_addon_attivi') && in_array('vetrina', cms_addon_attivi(), true) && function_exists('cms_modulo') && cms_modulo('vetrina') !== null) {
            if (!function_exists('vt_prodotto')) require_once cms_modulo_dir('vetrina') . '/includes/vetrina.php';
            $si = function_exists('vt_prodotto');
        }
    } catch (Throwable $e) { error_log('vendere, vetrina: ' . $e->getMessage()); }
    return $si;
}

/** I prodotti pubblicati della Vetrina per le tendine dei widget: [id => nome · prezzo]. */
function vv_vetrina_opzioni(): array {
    $o = ['' => 'Scegli un prodotto'];
    if (!vv_vetrina()) return $o;
    try { foreach (vt_prodotti(['limite' => 300]) as $p) $o[(string)$p['id']] = $p['nome'] . ' · ' . vt_euro(vt_prezzo($p)) . ($p['varianti'] ? ' (con varianti)' : ''); } catch (Throwable $e) {}
    return $o;
}

/** Le Statistiche sono accese? (I conteggi anonimi del Trova il servizio si fanno solo con loro.) */
function vv_statistiche(): bool {
    return function_exists('cms_addon_attivi') && in_array('statistiche', cms_addon_attivi(), true);
}

// ------------------------------------------------------------
// Tabelle
// ------------------------------------------------------------

function vv_tabelle(): array {
    return [
        'vendere_buoni' => 'CREATE TABLE IF NOT EXISTS ' . tbl('vendere_buoni') . " (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `stato` VARCHAR(12) NOT NULL DEFAULT 'richiesto',
            `codice` VARCHAR(20) DEFAULT NULL,
            `importo_cent` INT(11) NOT NULL,
            `residuo_cent` INT(11) NOT NULL,
            `da_nome` VARCHAR(120) NOT NULL DEFAULT '',
            `a_nome` VARCHAR(120) NOT NULL DEFAULT '',
            `messaggio` TEXT,
            `email` VARCHAR(190) NOT NULL DEFAULT '',
            `mesi` INT(11) NOT NULL DEFAULT 12,
            `scade` DATE DEFAULT NULL,
            `storia` TEXT,
            `creato` DATETIME NOT NULL,
            `pagato` DATETIME DEFAULT NULL,
            `aggiornato` DATETIME NOT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `codice` (`codice`), KEY `stato` (`stato`, `id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'vendere_limiti' => 'CREATE TABLE IF NOT EXISTS ' . tbl('vendere_limiti') . ' (
            `impronta` CHAR(64) NOT NULL,
            `chiave` VARCHAR(20) NOT NULL,
            `creato` DATETIME NOT NULL,
            KEY `chi` (`impronta`, `chiave`, `creato`), KEY `creato` (`creato`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'vendere_trova' => 'CREATE TABLE IF NOT EXISTS ' . tbl('vendere_trova') . ' (
            `giorno` DATE NOT NULL,
            `chiave` CHAR(16) NOT NULL,
            `risultato` INT(11) NOT NULL,
            `titolo` VARCHAR(190) NOT NULL DEFAULT \'\',
            `volte` INT(11) NOT NULL DEFAULT 0,
            PRIMARY KEY (`giorno`, `chiave`, `risultato`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    ];
}

function vv_installa(): void {
    static $fatto = false;
    if ($fatto) return;
    $imp = md5(serialize(vv_tabelle()) . DB_NAME);
    if (get_setting('vendere_schema_impronta', '') !== $imp) {
        foreach (vv_tabelle() as $sql) db()->exec($sql);
        save_setting('vendere_schema_impronta', $imp);
    }
    $fatto = true;
}

/** Questa connessione ha superato il limite per questa cosa nell'ultima ora? Se no, conta anche questa volta. Mai l'IP in chiaro. */
function vv_limite(string $chiave, int $massimo): bool {
    vv_installa();
    $imp = hash_hmac('sha256', moduli_ip() . '|' . date('Y-m-d'), moduli_segreto() . 'vendere-limiti');
    if (random_int(1, 50) === 1) db()->exec('DELETE FROM ' . tbl('vendere_limiti') . ' WHERE creato < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('vendere_limiti') . ' WHERE impronta = ? AND chiave = ? AND creato > ?');
    $st->execute([$imp, $chiave, date('Y-m-d H:i:s', time() - 3600)]);
    if ((int)$st->fetchColumn() >= $massimo) return true;
    db()->prepare('INSERT INTO ' . tbl('vendere_limiti') . ' (impronta, chiave, creato) VALUES (?, ?, NOW())')->execute([$imp, $chiave]);
    return false;
}

// ------------------------------------------------------------
// I form di appoggio e l'invio dal motore dei form
// ------------------------------------------------------------

/** Il form (spento) sotto cui finiscono le richieste di un widget. Nasce alla prima richiesta, con l'avviso acceso. */
function vv_form_id(string $tipo, string $slug = '', string $nome = '', string $intro = '', array $extra = []): int {
    require_once __DIR__ . '/form.php';
    form_schema();
    [$s, $n, $i] = VV_FORM[$tipo] ?? [$slug, $nome, $intro];
    $st = db()->prepare('SELECT id FROM ' . tbl('moduli') . ' WHERE slug = ?');
    $st->execute([$s]);
    $id = (int)$st->fetchColumn();
    if ($id) return $id;
    $campi = json_encode([['nome' => 'richiesta', 'etichetta' => 'Richiesta', 'tipo' => 'testolungo', 'obbligatorio' => false, 'segnaposto' => '', 'opzioni' => [], 'meta' => '']], JSON_UNESCAPED_UNICODE);
    db()->prepare('INSERT INTO ' . tbl('moduli') . " (nome, slug, titolo, intro, campi, pulsante, consenso, lista_id, lista_conferma, avviso, avviso_a, omaggio, grazie_titolo, grazie_testo, grazie_link, attivo, creato, aggiornato)
        VALUES (?, ?, '', ?, ?, 'Invia', '', ?, ?, ?, '', ?, '', '', '', 0, NOW(), NOW())")
        ->execute([mb_substr($n, 0, 100), $s, $i, $campi, (int)($extra['lista_id'] ?? 0), (int)($extra['lista_conferma'] ?? 0), (int)($extra['avviso'] ?? 1), (string)($extra['omaggio'] ?? '')]);
    return (int)db()->lastInsertId();
}

/** Un campo di un form di appoggio (la forma di form_campi_validi). */
function vv_campo(string $nome, string $etichetta, string $tipo, bool $obbl, string $meta = ''): array {
    return ['nome' => $nome, 'etichetta' => $etichetta, 'tipo' => $tipo, 'obbligatorio' => $obbl, 'segnaposto' => '', 'opzioni' => [], 'meta' => $meta];
}

/**
 * Passa una richiesta al motore dei form: il form di appoggio letto dal database (avviso, a chi va, lista, file) con i campi di
 * questo widget, acceso solo in memoria. $valori: [nome del campo => valore già calcolato dal server]. $p: il POST (privacy,
 * captcha o domanda di controllo, campo esca). Ritorna '' oppure il codice d'errore di form_ricevi().
 */
function vv_manda_al_form(int $formId, array $campi, array $valori, array $p, string $pagina): string {
    require_once __DIR__ . '/form.php';
    $m = form_leggi($formId);
    if (!$m) return 'robot';
    $m['campi'] = $campi;
    $m['attivo'] = 1;
    $post = [];
    foreach ($campi as $c) $post['c_' . $c['nome']] = (string)($valori[$c['nome']] ?? '');
    foreach (['privacy', 'captcha', 'domanda', 'domanda_risposta', 'sito_web'] as $k) if (isset($p[$k]) && is_string($p[$k])) $post[$k] = $p[$k];
    return form_ricevi($m, $post, $pagina);
}

/** Il contatto dal POST: [nome, email, telefono, errore]. */
function vv_contatto(array $p, bool $telObbligatorio): array {
    $nome = vv_testo($p['nome'] ?? '', 100);
    $email = mb_strtolower(vv_testo($p['email'] ?? '', 190));
    $tel = vv_testo($p['telefono'] ?? '', 30);
    if ($nome === '') return [$nome, $email, $tel, 'nome'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return [$nome, $email, $tel, 'email'];
    if ($tel !== '' && !preg_match('/^\+?[0-9 .\/()-]{6,30}$/', $tel)) return [$nome, $email, $tel, 'telefono'];
    if ($telObbligatorio && $tel === '') return [$nome, $email, $tel, 'telefono'];
    return [$nome, $email, $tel, ''];
}

/** I campi comuni dei form di appoggio (nome, email, telefono) e quelli in più. */
function vv_campi_contatto(array $altri): array {
    return array_merge([vv_campo('nome', 'Nome', 'testo', true, 'nome'), vv_campo('email', 'Email', 'email', true, 'email'), vv_campo('telefono', 'Telefono', 'telefono', false, 'cellulare')], $altri);
}

/** Riceve un preventivo. Ritorna ['errore' => '' | codice, 'min', 'max']. */
function vv_ricevi_preventivo(array $p, string $pagina): array {
    if (($p['sito_web'] ?? '') !== '') return ['errore' => 'robot'];
    $cfg = vv_verifica('preventivo', $p['vv_cfg'] ?? '', $p['vv_firma'] ?? '');
    if (!is_array($cfg)) return ['errore' => $cfg === 'scaduto' ? 'scaduto' : 'robot'];
    $r = vv_preventivo_calcola($cfg, is_array($p['r'] ?? null) ? $p['r'] : []);
    if ($r['errore'] !== '') return ['errore' => $r['errore']];
    [$nome, $email, $tel, $err] = vv_contatto($p, !empty($cfg['tel']));
    if ($err !== '') return ['errore' => $err];
    $note = vv_testo($p['note'] ?? '', 2000, true);
    $val = $cfg['valuta'] ?? '€';
    $totale = vv_intervallo($r['min'], $r['max'], $val) . ' (prezzo indicativo)';
    $riep = ($cfg['titolo'] ?? '') !== '' ? str_replace('*', '', (string)$cfg['titolo']) . "\n" : ''; // senza gli asterischi dell'evidenza
    foreach ($r['righe'] as [$d, $x]) $riep .= $d . ': ' . $x . "\n";
    $campi = vv_campi_contatto([vv_campo('risposte', 'Risposte', 'testolungo', false), vv_campo('totale', 'Totale indicativo', 'testo', false), vv_campo('note', 'Note', 'testolungo', false)]);
    $e = vv_manda_al_form(vv_form_id('preventivo'), $campi, ['nome' => $nome, 'email' => $email, 'telefono' => $tel, 'risposte' => trim($riep), 'totale' => $totale, 'note' => $note], $p, $pagina);
    return ['errore' => $e, 'min' => $r['min'], 'max' => $r['max']];
}

/** Riceve la richiesta di una configurazione. */
function vv_ricevi_configurazione(array $p, string $pagina): array {
    if (($p['sito_web'] ?? '') !== '') return ['errore' => 'robot'];
    $cfg = vv_verifica('configurazione', $p['vv_cfg'] ?? '', $p['vv_firma'] ?? '');
    if (!is_array($cfg)) return ['errore' => $cfg === 'scaduto' ? 'scaduto' : 'robot'];
    $r = vv_config_calcola($cfg, is_array($p['g'] ?? null) ? $p['g'] : []);
    if ($r['errore'] !== '') return ['errore' => $r['errore']];
    [$nome, $email, $tel, $err] = vv_contatto($p, !empty($cfg['tel']));
    if ($err !== '') return ['errore' => $err];
    $riep = vv_testo($cfg['prodotto'] ?? '', 200) . "\n";
    foreach ($r['righe'] as [$g, $x]) $riep .= $g . ': ' . $x . "\n";
    $campi = vv_campi_contatto([vv_campo('configurazione', 'Configurazione', 'testolungo', false), vv_campo('totale', 'Prezzo', 'testo', false), vv_campo('note', 'Note', 'testolungo', false)]);
    $e = vv_manda_al_form(vv_form_id('configurazione'), $campi, ['nome' => $nome, 'email' => $email, 'telefono' => $tel, 'configurazione' => trim($riep),
        'totale' => vv_euro($r['totale'], (string)($cfg['valuta'] ?? '€')) . (!empty($cfg['indicativo']) ? ' (prezzo indicativo)' : ''), 'note' => vv_testo($p['note'] ?? '', 2000, true)], $p, $pagina);
    return ['errore' => $e, 'totale' => $r['totale']];
}

// ------------------------------------------------------------
// Buoni regalo
// ------------------------------------------------------------

/** Gli importi possibili di un buono: dal testo "25, 50, 100" (al massimo 8, da 1 a 10.000 euro). */
function vv_buono_importi(mixed $t): array {
    $out = [];
    foreach (preg_split('/[\s;]+|,(?!\d{1,2}\b)/u', is_scalar($t) ? (string)$t : '', -1, PREG_SPLIT_NO_EMPTY) as $x) {
        $x = str_replace(['€', ','], ['', '.'], trim($x));
        if (is_numeric($x) && (float)$x >= 1 && (float)$x <= 10000) $out[(string)vv_arrotonda((float)$x, 2)] = vv_arrotonda((float)$x, 2);
        if (count($out) >= 8) break;
    }
    $out = array_values($out); sort($out);
    return $out;
}

/** Riceve la richiesta di un buono: form di appoggio "Buoni regalo" più la riga del buono (da pagare). */
function vv_ricevi_buono(array $p, string $pagina): array {
    if (($p['sito_web'] ?? '') !== '') return ['errore' => 'robot'];
    $cfg = vv_verifica('buono', $p['vv_cfg'] ?? '', $p['vv_firma'] ?? '');
    if (!is_array($cfg)) return ['errore' => $cfg === 'scaduto' ? 'scaduto' : 'robot'];
    $x = is_scalar($p['importo'] ?? null) ? str_replace([',', '€', ' '], ['.', '', ''], (string)$p['importo']) : '';
    if ($x === 'libero' || $x === '') $x = is_scalar($p['importo_libero'] ?? null) ? str_replace([',', '€', ' '], ['.', '', ''], (string)$p['importo_libero']) : '';
    if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $x)) return ['errore' => 'importo']; // niente segni, esponenti o più di due decimali
    $imp = vv_arrotonda((float)$x, 2);
    $ok = in_array($imp, array_map('floatval', (array)($cfg['importi'] ?? [])), false);
    if (!$ok && !empty($cfg['libero']) && $imp >= (float)$cfg['min'] && $imp <= (float)$cfg['max']) $ok = true;
    if (!$ok) return ['errore' => 'importo'];
    $da = vv_testo($p['nome'] ?? '', 100);
    $a = vv_testo($p['destinatario'] ?? '', 100);
    $msg = vv_testo($p['messaggio'] ?? '', 600, true);
    $email = mb_strtolower(vv_testo($p['email'] ?? '', 190));
    if ($da === '') return ['errore' => 'nome'];
    if ($a === '') return ['errore' => 'destinatario'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ['errore' => 'email'];
    $val = (string)($cfg['valuta'] ?? '€');
    $campi = [vv_campo('nome', 'Chi regala', 'testo', true, 'nome'), vv_campo('email', 'Email', 'email', true, 'email'), vv_campo('destinatario', 'A chi è il regalo', 'testo', true),
        vv_campo('importo', 'Importo', 'testo', true), vv_campo('messaggio', 'Messaggio', 'testolungo', false)];
    $e = vv_manda_al_form(vv_form_id('buono'), $campi, ['nome' => $da, 'email' => $email, 'destinatario' => $a, 'importo' => vv_euro($imp, $val), 'messaggio' => $msg], $p, $pagina);
    if ($e !== '') return ['errore' => $e];
    vv_installa();
    $cent = (int)round($imp * 100);
    $ora = date('Y-m-d H:i:s');
    db()->prepare('INSERT INTO ' . tbl('vendere_buoni') . " (stato, importo_cent, residuo_cent, da_nome, a_nome, messaggio, email, mesi, storia, creato, aggiornato) VALUES ('richiesto', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$cent, $cent, $da, $a, $msg, $email, max(1, min(60, (int)($cfg['mesi'] ?? 12))), json_encode([[$ora, 'Richiesto dal sito (' . vv_euro($imp, $val) . ').']], JSON_UNESCAPED_UNICODE), $ora, $ora]);
    return ['errore' => ''];
}

/** Un codice nuovo, mai usato: BR-XXXX-XXXX con lettere e cifre che non si confondono. */
function vv_buono_codice_nuovo(): string {
    $a = VV_BUONO_ALFABETO;
    for ($giro = 0; $giro < 20; $giro++) {
        $s = '';
        for ($i = 0; $i < 8; $i++) $s .= $a[random_int(0, strlen($a) - 1)];
        $c = 'BR-' . substr($s, 0, 4) . '-' . substr($s, 4);
        $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('vendere_buoni') . ' WHERE codice = ?');
        $st->execute([$c]);
        if (!(int)$st->fetchColumn()) return $c;
    }
    throw new RuntimeException('Non riesco a creare un codice nuovo: riprova.');
}

/** Un codice scritto a mano, ripulito: maiuscole, trattini al loro posto. '' se non ha la forma giusta. */
function vv_buono_codice_pulito(mixed $c): string {
    $s = strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', is_scalar($c) ? (string)$c : ''));
    if (str_starts_with($s, 'BR')) $s = substr($s, 2);
    if (strlen($s) !== 8 || strspn($s, VV_BUONO_ALFABETO) !== 8) return '';
    return 'BR-' . substr($s, 0, 4) . '-' . substr($s, 4);
}

function vv_buono(int $id): ?array {
    vv_installa();
    $st = db()->prepare('SELECT * FROM ' . tbl('vendere_buoni') . ' WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function vv_buono_per_codice(string $codice): ?array {
    $c = vv_buono_codice_pulito($codice);
    if ($c === '') return null;
    vv_installa();
    $st = db()->prepare('SELECT * FROM ' . tbl('vendere_buoni') . ' WHERE codice = ?');
    $st->execute([$c]);
    return $st->fetch() ?: null;
}

/** Lo stato in parole: Da pagare, Attivo, Usato in parte, Usato, Scaduto, Annullato. */
function vv_buono_stato(array $b): string {
    if ($b['stato'] === 'annullato') return 'Annullato';
    if ($b['stato'] === 'richiesto') return 'Da pagare';
    if ((int)$b['residuo_cent'] <= 0) return 'Usato';
    if ($b['scade'] && $b['scade'] < date('Y-m-d')) return 'Scaduto';
    return (int)$b['residuo_cent'] < (int)$b['importo_cent'] ? 'Usato in parte' : 'Attivo';
}

/** L'indirizzo della pagina stampabile del buono (con la firma: il solo codice non basta per aprirla). */
function vv_buono_url(array $b): string {
    return rtrim(cms_url_sito(), '/') . '/api/vendere.php?buono=' . rawurlencode((string)$b['codice']) . '&k=' . vv_sigla('buono|' . $b['codice'], 24);
}

function vv_buono_storia(array $b, string $testo): string {
    $s = json_decode((string)$b['storia'], true);
    $s = is_array($s) ? array_slice($s, -40) : [];
    $s[] = [date('Y-m-d H:i:s'), $testo];
    return (string)json_encode($s, JSON_UNESCAPED_UNICODE);
}

/** Segna pagato e genera il buono: codice, scadenza, email a chi l'ha chiesto. Ritorna '' oppure un errore in parole. */
function vv_buono_genera(int $id, string $chi): string {
    $b = vv_buono($id);
    if (!$b) return 'Buono non trovato.';
    if ($b['stato'] !== 'richiesto') return 'Questo buono è già stato generato (o annullato).';
    $codice = vv_buono_codice_nuovo();
    $scade = date('Y-m-d', strtotime('+' . max(1, (int)$b['mesi']) . ' months'));
    $st = db()->prepare('UPDATE ' . tbl('vendere_buoni') . " SET stato = 'pagato', codice = ?, scade = ?, pagato = NOW(), aggiornato = NOW(), storia = ? WHERE id = ? AND stato = 'richiesto'");
    $st->execute([$codice, $scade, vv_buono_storia($b, 'Segnato pagato e generato da ' . $chi . '.'), $id]);
    if ($st->rowCount() !== 1) return 'Questo buono è già stato generato da qualcun altro.';
    vv_buono_email(vv_buono($id));
    return '';
}

/** L'email con il link al buono, a chi l'ha chiesto. */
function vv_buono_email(array $b): bool {
    $imp = vv_euro((int)$b['importo_cent'] / 100);
    $corpo = '<p>Ciao ' . h($b['da_nome']) . ', il tuo buono regalo per <b>' . h($b['a_nome']) . '</b> è pronto.</p>'
        . '<p><b>Valore:</b> ' . h($imp) . '<br><b>Codice:</b> ' . h($b['codice']) . ($b['scade'] ? '<br><b>Vale fino al:</b> ' . h(date('d/m/Y', strtotime($b['scade']))) : '') . '</p>'
        . '<p>Apri il buono e stampalo, oppure inoltra questa email a chi lo riceve.</p>';
    $ok = posta_invia($b['email'], 'Il tuo buono regalo: ' . $imp, moduli_email_html('Il tuo buono regalo', $corpo, 'Apri il buono', vv_buono_url($b)), moduli_intestazioni(), 'buono_regalo');
    if (!$ok) error_log('buono regalo: email non partita: ' . posta_errore());
    return $ok;
}

/** Usa il buono (tutto o una parte). $cent: quanto si scala; 0 = tutto il resto. Ritorna [errore, buono dopo]. */
function vv_buono_usa(string $codice, int $cent, string $chi): array {
    $b = vv_buono_per_codice($codice);
    if (!$b) return ['Nessun buono con questo codice. Controlla le lettere e le cifre.', null];
    $stato = vv_buono_stato($b);
    if (!in_array($stato, ['Attivo', 'Usato in parte'], true)) return ['Questo buono non si può usare: è «' . $stato . '».', $b];
    $res = (int)$b['residuo_cent'];
    if ($cent <= 0) $cent = $res;
    if ($cent > $res) return ['Sul buono restano ' . vv_euro($res / 100) . ': non si può scalare di più.', $b];
    $st = db()->prepare('UPDATE ' . tbl('vendere_buoni') . ' SET residuo_cent = residuo_cent - ?, aggiornato = NOW(), storia = ? WHERE id = ? AND residuo_cent >= ?');
    $st->execute([$cent, vv_buono_storia($b, 'Usati ' . vv_euro($cent / 100) . ' da ' . $chi . ', restano ' . vv_euro(($res - $cent) / 100) . '.'), $b['id'], $cent]);
    if ($st->rowCount() !== 1) return ['Il buono è cambiato nel frattempo: ricarica la pagina.', $b];
    return ['', vv_buono((int)$b['id'])];
}

/** Annulla una richiesta non pagata. */
function vv_buono_annulla(int $id, string $chi): string {
    $b = vv_buono($id);
    if (!$b) return 'Buono non trovato.';
    $st = db()->prepare('UPDATE ' . tbl('vendere_buoni') . " SET stato = 'annullato', aggiornato = NOW(), storia = ? WHERE id = ? AND stato = 'richiesto'");
    $st->execute([vv_buono_storia($b, 'Annullato da ' . $chi . '.'), $id]);
    return $st->rowCount() === 1 ? '' : 'Si annulla solo un buono non ancora pagato.';
}

/** I buoni per il pannello: filtro da_pagare | attivi | usati | tutti, ricerca su codice, nomi ed email. */
function vv_buoni(string $filtro = 'da_pagare', string $cerca = ''): array {
    vv_installa();
    $w = []; $par = [];
    if ($filtro === 'da_pagare') $w[] = "stato = 'richiesto'";
    elseif ($filtro === 'attivi') $w[] = "stato = 'pagato' AND residuo_cent > 0";
    elseif ($filtro === 'usati') $w[] = "stato = 'pagato' AND residuo_cent <= 0";
    $cerca = mb_substr(trim($cerca), 0, 100);
    if ($cerca !== '') { $w[] = '(codice LIKE ? OR da_nome LIKE ? OR a_nome LIKE ? OR email LIKE ?)'; $l = '%' . addcslashes($cerca, '%_\\') . '%'; array_push($par, $l, $l, $l, $l); }
    $st = db()->prepare('SELECT * FROM ' . tbl('vendere_buoni') . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY id DESC LIMIT 300');
    $st->execute($par);
    return $st->fetchAll();
}

function vv_buoni_conta(string $filtro): int {
    vv_installa();
    $w = ['da_pagare' => "stato = 'richiesto'", 'attivi' => "stato = 'pagato' AND residuo_cent > 0", 'usati' => "stato = 'pagato' AND residuo_cent <= 0"][$filtro] ?? '1=1';
    return (int)db()->query('SELECT COUNT(*) FROM ' . tbl('vendere_buoni') . ' WHERE ' . $w)->fetchColumn();
}

// ------------------------------------------------------------
// Scarica in cambio dell'email (i Download riservati, il campo "file" dei form)
// ------------------------------------------------------------

/** I file riservati di Download, per la tendina del widget: [nome => titolo]. */
function vv_file_riservati(): array {
    $o = ['' => 'Scegli il file'];
    try {
        require_once __DIR__ . '/scaricabili.php';
        foreach (scaricabili_elenco() as $nome => $x) if (!empty($x['riservato'])) $o[(string)$nome] = (string)$x['titolo'];
    } catch (Throwable $e) {}
    return $o;
}

/** Il form di appoggio di un file e di una lista: nasce alla prima richiesta, con il file e la doppia conferma. */
function vv_scarica_form(string $file, int $lista, string $titolo): int {
    return vv_form_id('', 'vendere-scarica-' . substr(md5($file . '|' . $lista), 0, 12), mb_substr('Scarica: ' . ($titolo !== '' ? $titolo : $file), 0, 100),
        'Le richieste del widget Scarica in cambio dell\'email: il file arriva dopo la conferma dell\'indirizzo.', ['lista_id' => $lista, 'lista_conferma' => 1, 'avviso' => 0, 'omaggio' => $file]);
}

/** Riceve una richiesta del file. Ritorna ['errore', 'stato' => conferma|email|link, 'k']. */
function vv_ricevi_scarica(array $p, string $pagina): array {
    if (($p['sito_web'] ?? '') !== '') return ['errore' => 'robot'];
    $cfg = vv_verifica('scarica', $p['vv_cfg'] ?? '', $p['vv_firma'] ?? '');
    if (!is_array($cfg)) return ['errore' => $cfg === 'scaduto' ? 'scaduto' : 'robot'];
    $file = (string)($cfg['file'] ?? ''); $lista = (int)($cfg['lista'] ?? 0);
    require_once __DIR__ . '/scaricabili.php';
    $x = scaricabili_elenco()[$file] ?? null;
    if (!$x || empty($x['riservato']) || $lista <= 0) return ['errore' => 'robot'];
    $email = mb_strtolower(vv_testo($p['email'] ?? '', 190));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ['errore' => 'email'];
    $nome = vv_testo($p['nome'] ?? '', 100);
    if (!empty($cfg['nome']) && $nome === '') return ['errore' => 'nome'];
    $id = vv_scarica_form($file, $lista, str_replace('*', '', (string)($cfg['titolo'] ?? '')));
    $campi = [vv_campo('nome', 'Nome', 'testo', !empty($cfg['nome']), 'nome'), vv_campo('email', 'Email', 'email', true, 'email')];
    if (function_exists('form_ultimo_omaggio')) form_ultimo_omaggio(['stato' => '']);
    $e = vv_manda_al_form($id, $campi, ['nome' => $nome, 'email' => $email], $p, $pagina);
    if ($e !== '') return ['errore' => $e];
    $om = function_exists('form_ultimo_omaggio') ? (array)form_ultimo_omaggio() : [];
    return ['errore' => '', 'stato' => (string)($om['stato'] ?? 'conferma'), 'k' => (string)($om['k'] ?? '')];
}

// ------------------------------------------------------------
// Trova il servizio giusto: risposte che votano un risultato
// ------------------------------------------------------------

/** Le domande del Trova il servizio: risposte "Testo | 1, 3" (i numeri dei risultati che la risposta vota). */
function vv_trova_domande(mixed $domande, int $risultati): array {
    $out = [];
    foreach (array_slice(is_array($domande) ? array_values($domande) : [], 0, 6) as $d) {
        if (!is_array($d) || vv_testo($d['domanda'] ?? '') === '') continue;
        $r = [];
        foreach (vv_opzioni($d['risposte'] ?? '') as $o) {
            $voti = [];
            foreach (preg_split('/[\s,;]+/', $o['prezzo'], -1, PREG_SPLIT_NO_EMPTY) as $n) if (ctype_digit($n) && (int)$n >= 1 && (int)$n <= $risultati) $voti[(int)$n - 1] = true;
            $r[] = ['testo' => $o['etichetta'], 'voti' => array_keys($voti)];
        }
        if ($r) $out[] = ['domanda' => vv_testo($d['domanda'], 200), 'risposte' => $r];
    }
    return $out;
}

/** Il risultato dalle risposte: l'indice con più voti (a pari voti il primo); null se una risposta non va. */
function vv_trova_risultato(array $domande, int $risultati, array $risposte): ?int {
    if ($risultati < 1) return null;
    $punti = array_fill(0, $risultati, 0);
    foreach ($domande as $i => $d) {
        $x = $risposte[$i] ?? null;
        if (!is_scalar($x) || !ctype_digit((string)$x) || !isset($d['risposte'][(int)$x])) return null;
        foreach ($d['risposte'][(int)$x]['voti'] as $v) $punti[$v]++;
    }
    $max = max($punti);
    return (int)array_search($max, $punti, true);
}

/** Conta una volta un risultato (solo con le Statistiche accese, senza IP, con il limite per connessione). */
function vv_trova_conta(string $chiave, int $risultato, string $titolo): bool {
    if (!vv_statistiche() || !preg_match('/^[a-f0-9]{16}$/', $chiave) || $risultato < 0 || $risultato > 20) return false;
    if (vv_limite('trova', VV_TROVA_ORA)) return false;
    db()->prepare('INSERT INTO ' . tbl('vendere_trova') . ' (giorno, chiave, risultato, titolo, volte) VALUES (?, ?, ?, ?, 1) ON DUPLICATE KEY UPDATE volte = volte + 1, titolo = VALUES(titolo)')
        ->execute([date('Y-m-d'), $chiave, $risultato, mb_substr($titolo, 0, 190)]);
    return true;
}

/** I conteggi degli ultimi 30 giorni per un widget: [indice del risultato => volte]. */
function vv_trova_conti(string $chiave): array {
    if (!preg_match('/^[a-f0-9]{16}$/', $chiave)) return [];
    try {
        vv_installa();
        $st = db()->prepare('SELECT risultato, SUM(volte) v FROM ' . tbl('vendere_trova') . ' WHERE chiave = ? AND giorno >= ? GROUP BY risultato');
        $st->execute([$chiave, date('Y-m-d', strtotime('-30 days'))]);
        $out = [];
        foreach ($st->fetchAll() as $r) $out[(int)$r['risultato']] = (int)$r['v'];
        return $out;
    } catch (Throwable $e) { return []; }
}
