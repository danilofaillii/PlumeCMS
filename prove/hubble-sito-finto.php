<?php
/**
 * Un sito finto che parla il protocollo Hubble dal lato sito (prove della console, 2.43.0, mai nel prodotto).
 *
 * Come server:  HUBBLE_FINTO_DIR=<cartella> php -S 127.0.0.1:<porta> prove/hubble-sito-finto.php
 *   GET  /                              la home (503 se nella cartella c'è il file "giu")
 *   POST /api/hubble.php?azione=comando il comando diretto della console: firma, tempo e replay controllati come il protocollo,
 *                                       tipi ammessi aggiorna e rapporto (altrimenti 400); risponde 202 e lo scrive in comandi.json
 * Da riga di comando:  php prove/hubble-sito-finto.php <cartella> <azione> [argomenti]
 *   registra <codice HUBBLE1-...> <sito_url> [nome]   si registra alla console; salva sito_id e segreto in stato.json
 *   rapporto [variante]   (2.53.0: versione.txt, disponibile.txt ed esito.json nella cartella cambiano versione, disponibile ed esito di "aggiorna";
 *                         2.53.1: esito-forza.json l'esito di un "aggiorna" con forza, che comandi.json segna)
 *                         manda un rapporto firmato. Varianti: normale, fallito, file, noindex, xss, enorme, grande, firma, tempo, rossi, gialli e dentista (2.45.0),
 *                         replay (due volte lo stesso), senza-stat, eseguiti (con i comandi ricevuti dal server segnati eseguiti)
 *   scollega              scollega dal lato sito
 *   grezzo <azione> <json> [firma]   una chiamata firmata qualsiasi (firma: "giusta", "sbagliata", "altro-sito:<id>")
 *   stato                 lo stato salvato e i comandi ricevuti
 * Stampa sempre una riga JSON: {"codice":..., "risposta":...}.
 */
if (PHP_SAPI === 'cli-server') {
    $dir = rtrim((string)getenv('HUBBLE_FINTO_DIR'), '/');
    $u = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($u === '/api/hubble.php') {
        header('Content-Type: application/json');
        $no = function (int $c, string $e) { http_response_code($c); echo json_encode(['ok' => false, 'errore' => $e]); exit; };
        if (($_GET['azione'] ?? '') !== 'comando' || $_SERVER['REQUEST_METHOD'] !== 'POST') $no(400, 'azione');
        if (is_file("$dir/muto")) { sleep(0); $no(503, 'muto'); }
        $st = json_decode((string)@file_get_contents("$dir/stato.json"), true);
        if (!is_array($st) || empty($st['segreto'])) $no(410, 'non collegato');
        $corpo = (string)file_get_contents('php://input');
        $sid = (string)($_SERVER['HTTP_X_HUBBLE_SITO'] ?? ''); $t = (string)($_SERVER['HTTP_X_HUBBLE_TEMPO'] ?? ''); $f = (string)($_SERVER['HTTP_X_HUBBLE_FIRMA'] ?? '');
        if ($sid !== $st['sito_id']) $no(401, 'sito');
        if (abs(time() - (int)$t) > 300) $no(401, 'tempo');
        if (!hash_equals('sha256=' . hash_hmac('sha256', $t . '.' . $corpo, $st['segreto']), $f)) $no(401, 'firma');
        $visti = json_decode((string)@file_get_contents("$dir/visti.json"), true) ?: [];
        $k = $t . ':' . hash('sha256', $corpo);
        if (in_array($k, $visti, true)) $no(409, 'replay');
        $visti[] = $k; file_put_contents("$dir/visti.json", json_encode($visti));
        $j = json_decode($corpo, true);
        if (!is_array($j) || !in_array($j['tipo'] ?? '', ['aggiorna', 'rapporto'], true) || !preg_match('/^[a-f0-9]{16}$/', (string)($j['id'] ?? ''))) $no(400, 'tipo');
        $c = json_decode((string)@file_get_contents("$dir/comandi.json"), true) ?: [];
        $c[] = ['id' => $j['id'], 'tipo' => $j['tipo'], 'via' => 'diretto', 'quando' => time(), 'forza' => ($j['forza'] ?? false) === true];
        file_put_contents("$dir/comandi.json", json_encode($c));
        http_response_code(202); echo '{"ok":true}'; exit;
    }
    if (is_file("$dir/giu")) { http_response_code(503); echo 'giu'; exit; }
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><title>Sito finto</title><p>Sito finto per Hubble</p>';
    exit;
}

[$dir, $azione] = array_pad(array_slice($argv, 1, 2), 2, '');
$arg = array_slice($argv, 3);
@mkdir($dir, 0755, true);
$stFile = "$dir/stato.json";
$st = json_decode((string)@file_get_contents($stFile), true) ?: [];
$esci = function (int $codice, $risposta, array $extra = []) { echo json_encode(['codice' => $codice, 'risposta' => $risposta] + $extra, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n"; exit; };

function finto_post(string $url, string $corpo, array $h = []): array {
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => implode("\r\n", array_merge(['Content-Type: application/json'], $h)), 'content' => $corpo, 'ignore_errors' => true, 'timeout' => 20]]);
    $r = @file_get_contents($url, false, $ctx);
    $codice = 0;
    foreach ($http_response_header ?? [] as $l) if (preg_match('~^HTTP/\S+\s+(\d{3})~', $l, $m)) $codice = (int)$m[1];
    $j = json_decode((string)$r, true);
    return [$codice, is_array($j) ? $j : (string)$r];
}

function finto_firmato(array $st, string $azione, string $corpo, string $modo = 'giusta', ?int $tempo = null): array {
    $t = (string)($tempo ?? time());
    $sid = $st['sito_id'];
    $segreto = $st['segreto'];
    if ($modo === 'sbagliata') $segreto = str_repeat('0', 64);
    if (str_starts_with($modo, 'altro-sito:')) $sid = substr($modo, 11);
    return finto_post(rtrim($st['console'], '/') . '/api/hubble.php?azione=' . $azione, $corpo, [
        'X-Hubble-Sito: ' . $sid, 'X-Hubble-Tempo: ' . $t, 'X-Hubble-Firma: sha256=' . hash_hmac('sha256', $t . '.' . $corpo, $segreto),
    ]);
}

function finto_rapporto(array $st, string $variante, string $dir): array {
    $r = [
        'v' => 1, 'quando' => time(), 'sito_url' => $st['sito_url'], 'nome' => $st['nome'], 'versione' => '2.43.0', 'php' => '8.4.27', 'installazione_id' => $st['installazione_id'],
        'aggiornamenti' => ['automatici' => true, 'ora' => 3, 'ultimo' => ['versione' => '2.43.0', 'esito' => 'ok', 'quando' => time() - 3600, 'motivo' => ''], 'disponibile' => null],
        'sicurezza' => ['accessi_falliti_24h' => 3, 'accessi_falliti_7g' => 12, 'blocchi_attivi' => 0, 'amministratori' => 2, 'amministratori_senza_2fa' => 0, 'amministratori_nuovi_7g' => 0, 'cartella_install' => false,
            'file_cms' => ['controllati' => 512, 'cambiati' => [], 'mancanti' => [], 'in_piu' => []]],
        'statistiche' => ['visite_oggi' => 41, 'visite_7g' => 280, 'visite_30g' => 1210, 'pagine_top' => [['percorso' => '/', 'visite' => 400], ['percorso' => '/contatti/', 'visite' => 120], ['percorso' => '/servizi/', 'visite' => 90]],
            'sorgenti' => [['nome' => 'Google', 'visite' => 600], ['nome' => 'Diretto', 'visite' => 300]]],
        'seo' => ['pagine' => 24, 'senza_descrizione' => 2, 'titoli_doppi' => 0, 'immagini_senza_alt' => 5, 'noindex_sito' => false, 'robots_blocca_tutto' => false, 'sitemap_ok' => true,
            'errori_404_top' => [['percorso' => '/vecchia-pagina/', 'volte' => 7]]],
        'comandi_eseguiti' => [],
        // Solo nella prova: due rapporti nello stesso secondo avrebbero lo stesso corpo e la console li prenderebbe per un replay.
        '_prova' => bin2hex(random_bytes(4)),
    ];
    // 2.44.0: l'ora del tentativo fallito è fissa nell'ora (prima time() - 600: due rapporti in due secondi diversi sembravano due tentativi).
    if ($variante === 'fallito') { $r['versione'] = '2.42.0'; $r['aggiornamenti']['ultimo'] = ['versione' => '2.43.0', 'esito' => 'fallito', 'quando' => intdiv(time(), 3600) * 3600 - 600, 'motivo' => 'dopo l\'installazione il sito non rispondeva bene: tornato come prima']; $r['aggiornamenti']['disponibile'] = '2.43.0'; }
    if ($variante === 'file') $r['sicurezza']['file_cms']['cambiati'] = ['includes/functions.php', 'sito/viste.php'];
    if ($variante === 'noindex') $r['seo']['noindex_sito'] = true;
    if ($variante === 'senza-stat') $r['statistiche'] = null;
    // 2.45.0: tutti i motivi di rosso e giallo che vengono dal rapporto, per il dettaglio dei semafori.
    if ($variante === 'rossi') {
        $r['versione'] = '2.43.0';
        $r['aggiornamenti'] = ['automatici' => false, 'ora' => 3, 'ultimo' => ['versione' => '2.44.0', 'esito' => 'fallito', 'quando' => intdiv(time(), 3600) * 3600 - 600, 'motivo' => 'spazio sul server finito'], 'disponibile' => '2.44.0'];
        $r['sicurezza'] = ['accessi_falliti_24h' => 45, 'accessi_falliti_7g' => 130, 'blocchi_attivi' => 3, 'amministratori' => 4, 'amministratori_senza_2fa' => 2, 'amministratori_nuovi_7g' => 1, 'cartella_install' => true,
            'file_cms' => ['controllati' => 512, 'cambiati' => ['includes/functions.php', 'sito/viste.php', 'admin/index.php', 'api/nl.php'], 'mancanti' => ['includes/seo.php'], 'in_piu' => []]];
        $r['seo']['noindex_sito'] = true; $r['seo']['robots_blocca_tutto'] = true; $r['seo']['sitemap_ok'] = false;
    }
    // 2.45.0: per le schermate (lo studio dentistico di sito-plumecms/schermate-hubble.js): aggiornamento non riuscito, due file cambiati,
    // un amministratore senza secondo fattore.
    if ($variante === 'dentista') {
        $r['versione'] = '2.44.0';
        $r['aggiornamenti']['ultimo'] = ['versione' => '2.45.0', 'esito' => 'fallito', 'quando' => intdiv(time(), 3600) * 3600 - 600, 'motivo' => 'dopo l\'installazione il sito non rispondeva bene: tornato come prima'];
        $r['aggiornamenti']['disponibile'] = '2.45.0';
        $r['sicurezza']['file_cms']['cambiati'] = ['includes/functions.php', 'sito/viste.php'];
        $r['sicurezza']['amministratori_senza_2fa'] = 1;
    }
    // 2.45.0: solo da migliorare (giallo): versione da aggiornare e un amministratore senza secondo fattore.
    if ($variante === 'gialli') {
        $r['versione'] = '2.43.0'; $r['aggiornamenti']['disponibile'] = '2.44.0';
        $r['sicurezza']['amministratori_senza_2fa'] = 1;
    }
    if ($variante === 'xss') {
        $x = '<script>window.__hcxss=1</script><img src=x onerror="window.__hcxss=2">';
        $r['nome'] = 'Sito ' . $x; $r['php'] = '8.4<b>'; $r['versione'] = '2.43.0"><script>';
        $r['aggiornamenti']['ultimo']['esito'] = 'fallito'; $r['aggiornamenti']['ultimo']['motivo'] = $x; $r['aggiornamenti']['ultimo']['versione'] = '9.9.9';
        $r['sicurezza']['file_cms']['cambiati'] = [$x, "a\r\nX-Finto: 1"];
        $r['statistiche']['pagine_top'] = [['percorso' => $x, 'visite' => 5], ['percorso' => 'javascript:alert(1)', 'visite' => 3]];
        $r['statistiche']['sorgenti'] = [['nome' => $x, 'visite' => 9]];
        $r['seo']['errori_404_top'] = [['percorso' => $x, 'volte' => 2]];
    }
    if ($variante === 'grande') { $r['sicurezza']['file_cms']['cambiati'] = array_map(fn($i) => 'cartella/file-' . $i . '-' . str_repeat('x', 900) . '.php', range(1, 200)); }
    // 2.53.0: versione e versione disponibile scelte dalla prova (file versione.txt e disponibile.txt nella cartella del sito finto).
    if (is_file("$dir/versione.txt")) { $r['versione'] = trim((string)file_get_contents("$dir/versione.txt")); $r['aggiornamenti']['ultimo']['versione'] = $r['versione']; }
    if (is_file("$dir/disponibile.txt")) $r['aggiornamenti']['disponibile'] = trim((string)file_get_contents("$dir/disponibile.txt")) ?: null;
    if ($variante === 'eseguiti') {
        // 2.53.0: esito.json ({"esito","testo","versione"}) decide com'è andato "aggiorna"; con esito ok e una versione, il sito ora è lì.
        $es0 = json_decode((string)@file_get_contents("$dir/esito.json"), true);
        // 2.53.1: esito-forza.json decide l'esito di un "aggiorna" forzato (se manca, vale esito.json).
        $esF = json_decode((string)@file_get_contents("$dir/esito-forza.json"), true);
        $c = json_decode((string)@file_get_contents("$dir/comandi.json"), true) ?: [];
        foreach ($c as $x) {
            $es = !empty($x['forza']) && is_array($esF) ? $esF : $es0;
            if ($x['tipo'] === 'aggiorna' && is_array($es)) {
                $r['comandi_eseguiti'][] = ['id' => $x['id'], 'esito' => $es['esito'], 'testo' => $es['testo']];
                if ($es['esito'] === 'ok' && !empty($es['versione'])) { $r['versione'] = $es['versione']; $r['aggiornamenti']['disponibile'] = null; file_put_contents("$dir/versione.txt", $es['versione']); @unlink("$dir/disponibile.txt"); }
            } else $r['comandi_eseguiti'][] = ['id' => $x['id'], 'esito' => 'ok', 'testo' => $x['tipo'] === 'aggiorna' ? 'già all\'ultima versione' : 'rapporto mandato'];
        }
    }
    $corpo = json_encode($r, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($variante === 'enorme') $corpo = json_encode($r + ['riempi' => str_repeat('a', 300000)]);
    if ($variante === 'firma') return finto_firmato($st, 'rapporto', $corpo, 'sbagliata');
    if ($variante === 'tempo') return finto_firmato($st, 'rapporto', $corpo, 'giusta', time() - 1000);
    if ($variante === 'replay') { $t = time(); $a = finto_firmato($st, 'rapporto', $corpo, 'giusta', $t); $b = finto_firmato($st, 'rapporto', $corpo, 'giusta', $t); return [$b[0], ['primo' => $a, 'secondo' => $b[1]]]; }
    return finto_firmato($st, 'rapporto', $corpo);
}

switch ($azione) {
    case 'registra':
        [$codice, $sitoUrl, $nome] = array_pad($arg, 3, '');
        $d = json_decode((string)base64_decode(strtr(substr($codice, 8), '-_', '+/')), true);
        if (!str_starts_with($codice, 'HUBBLE1-') || !is_array($d)) $esci(0, 'codice illeggibile');
        $inst = $st['installazione_id'] ?? bin2hex(random_bytes(16));
        [$c, $r] = finto_post(rtrim($d['u'], '/') . '/api/hubble.php?azione=registra', json_encode(['token' => $d['t'], 'sito_url' => $sitoUrl, 'nome' => $nome ?: 'Sito finto', 'versione' => '2.43.0', 'installazione_id' => $inst]));
        if ($c === 200 && is_array($r) && !empty($r['ok'])) {
            file_put_contents($stFile, json_encode(['console' => $d['u'], 'sito_id' => $r['sito_id'], 'segreto' => $r['segreto'], 'sito_url' => $sitoUrl, 'nome' => $nome ?: 'Sito finto', 'installazione_id' => $inst]));
        }
        $esci($c, $r, ['u' => $d['u']]);
    case 'rapporto':
        if (!$st) $esci(0, 'non collegato');
        [$c, $r] = finto_rapporto($st, $arg[0] ?? 'normale', $dir);
        if ($c === 410) @unlink($stFile);
        if ($c === 200 && is_array($r)) {
            $cmd = json_decode((string)@file_get_contents("$dir/comandi.json"), true) ?: [];
            // 2.53.1: "forza" nella risposta vale solo con la sua firma (HMAC di "forza.<id>.<tipo>" con il segreto), come sul sito vero.
            foreach ((array)($r['comandi'] ?? []) as $x) $cmd[] = ['id' => $x['id'], 'tipo' => $x['tipo'], 'via' => 'rapporto', 'quando' => time(),
                'forza' => ($x['forza'] ?? false) === true && hash_equals('sha256=' . hash_hmac('sha256', 'forza.' . $x['id'] . '.' . $x['tipo'], (string)$st['segreto']), (string)($x['firma'] ?? ''))];
            file_put_contents("$dir/comandi.json", json_encode($cmd));
        }
        $esci($c, $r);
    case 'scollega':
        if (!$st) $esci(0, 'non collegato');
        [$c, $r] = finto_firmato($st, 'scollega', '{}');
        if ($c === 200 || $c === 410) @unlink($stFile);
        $esci($c, $r);
    case 'grezzo':
        if (!$st) $esci(0, 'non collegato');
        [$c, $r] = finto_firmato($st, $arg[0] ?? 'rapporto', $arg[1] ?? '{}', $arg[2] ?? 'giusta');
        $esci($c, $r);
    case 'stato':
        $esci(200, ['stato' => $st, 'comandi' => json_decode((string)@file_get_contents("$dir/comandi.json"), true) ?: []]);
}
$esci(0, 'azione sconosciuta');
