<?php
/**
 * Hubble, la console: le chiamate dei siti (protocollo v1, docs-sviluppo/hubble-protocollo.md, punti 2, 4 e 6).
 *
 * Interfaccia con il nucleo: api/hubble.php (scritto dal lato sito, che gestisce azione=comando) chiama, quando l'addon hubble è
 * acceso e l'azione è della console:
 *     require_once cms_modulo_dir('hubble') . '/includes/api.php';
 *     hubble_console_api($azione);   // 'registra', 'rapporto' o 'scollega'; risponde e chiude (never)
 * La funzione legge da sola metodo, intestazioni e corpo (php://input), risponde in JSON con il codice giusto e termina.
 * Non serve altro dal file del nucleo (né sessione né output prima).
 */
require_once __DIR__ . '/console.php';
require_once __DIR__ . '/controlli.php';

const HC_AZIONI_API = ['registra', 'rapporto', 'scollega'];

function hc_api_rispondi(int $codice, array $dati): never {
    while (ob_get_level() > 0) @ob_end_clean();
    http_response_code($codice);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex');
    echo json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function hc_api_no(int $codice, string $errore): never {
    hc_api_rispondi($codice, ['ok' => false, 'errore' => $errore]);
}

/** Il corpo della richiesta, al massimo 256 KB (413 oltre). */
function hc_api_corpo(): string {
    $dich = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($dich > HC_CORPO_MAX) hc_api_no(413, 'Il rapporto è troppo grande (massimo 256 KB).');
    $f = @fopen('php://input', 'rb');
    $corpo = $f ? (string)stream_get_contents($f, HC_CORPO_MAX + 1) : '';
    if ($f) fclose($f);
    if (strlen($corpo) > HC_CORPO_MAX) hc_api_no(413, 'Il rapporto è troppo grande (massimo 256 KB).');
    return $corpo;
}

function hc_api_json(string $corpo): array {
    $j = json_decode($corpo, true, 32);
    if (!is_array($j) || array_is_list($j)) hc_api_no(400, 'La richiesta non è un JSON valido.');
    return $j;
}

/** Controlla una chiamata firmata (punto 3). Ritorna [riga del sito, corpo]. 410 per un sito che la console non conosce più. */
function hc_api_firmata(): array {
    $corpo = hc_api_corpo();
    $sid = (string)($_SERVER['HTTP_X_HUBBLE_SITO'] ?? '');
    $tempo = (string)($_SERVER['HTTP_X_HUBBLE_TEMPO'] ?? '');
    $firma = (string)($_SERVER['HTTP_X_HUBBLE_FIRMA'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $sid) || !preg_match('/^\d{9,11}$/', $tempo) || !preg_match('/^sha256=[a-f0-9]{64}$/', $firma)) hc_api_no(401, 'Chiamata senza firma valida.');
    $s = hc_sito_per_id($sid);
    if (!$s) hc_api_no(410, 'Questo sito non è più collegato alla console.');
    if (abs(time() - (int)$tempo) > HC_FINESTRA) hc_api_no(401, 'L\'orologio del sito è sbagliato di più di cinque minuti, oppure la chiamata è vecchia.');
    $segreto = hc_decifra((string)$s['segreto']);
    if ($segreto === '' || !hash_equals(hc_firma($segreto, $tempo, $corpo), $firma)) {
        if (!sicurezza_limite('hubble-firma-ip:' . sicurezza_ip(), 30, 3600)) hc_api_no(429, 'Troppe chiamate con la firma sbagliata. Riprova più tardi.');
        hc_api_no(401, 'Firma sbagliata.');
    }
    if (!hc_replay_segna($sid, (int)$tempo, $corpo)) hc_api_no(409, 'Questa chiamata è già arrivata.');
    return [$s, $corpo];
}

function hubble_console_api(string $azione): never {
    try {
        if (!in_array($azione, HC_AZIONI_API, true)) hc_api_no(400, 'Azione sconosciuta.');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { header('Allow: POST'); hc_api_no(405, 'Solo POST.'); }
        if (!sicurezza_https() && !hc_http_ammesso()) hc_api_no(403, 'La console risponde solo in https.');
        hc_schema();
        match ($azione) {
            'registra' => hc_api_registra(),
            'rapporto' => hc_api_rapporto(),
            'scollega' => hc_api_scollega(),
        };
    } catch (Throwable $e) {
        error_log('hubble console api ' . $azione . ': ' . $e->getMessage());
        hc_api_no(500, 'La console ha avuto un problema. Riprova più tardi.');
    }
    hc_api_no(500, 'La console non ha risposto.');
}

// ------------------------------------------------------------ Registrazione (punto 2)

function hc_api_registra(): never {
    if (!sicurezza_limite('hubble-registra-ip:' . sicurezza_ip(), 20, 3600)) hc_api_no(429, 'Troppi tentativi di collegamento da questo indirizzo. Riprova fra un\'ora.');
    $j = hc_api_json(hc_api_corpo());
    $t = is_string($j['token'] ?? null) ? $j['token'] : '';
    if (!preg_match('/^[a-f0-9]{32}$/', $t)) hc_api_no(400, 'Il codice di collegamento non è valido: copialo di nuovo dalla console.');
    $h = hash('sha256', $t);
    $st = db()->prepare('SELECT c.*, a.stato AS a_stato, a.ruolo AS a_ruolo, a.limite_siti FROM ' . tbl('hc_codici') . ' c JOIN ' . tbl('hc_account') . ' a ON a.id = c.tecnico_id WHERE c.token = ?');
    $st->execute([$h]);
    $c = $st->fetch();
    if (!$c) hc_api_no(404, 'Il codice di collegamento non esiste: copialo di nuovo dalla console.');
    if ($c['usato'] !== null) hc_api_no(410, 'Questo codice è già stato usato. Dalla console crea un codice nuovo con "Aggiungi un sito".');
    if (strtotime((string)$c['scade']) < time()) hc_api_no(410, 'Il codice è scaduto (vale ' . HC_ORE_CODICE . ' ore). Dalla console crea un codice nuovo.');
    if ($c['a_stato'] !== 'attivo' || $c['a_ruolo'] !== 'tecnico') hc_api_no(403, 'L\'account del tecnico che ha creato il codice non è attivo.');
    // 2.46.0: la scadenza dell'ampliamento si controlla anche qui: un ampliamento scaduto non fa collegare un sito in più.
    if ($acc = hc_account((int)$c['tecnico_id'])) $c['limite_siti'] = hc_limite(hc_scadenza_controlla($acc));

    $url = hc_url_controlla(is_string($j['sito_url'] ?? null) ? $j['sito_url'] : '');
    if ($url['errore'] !== '') hc_api_no(400, 'Indirizzo del sito non accettato: ' . $url['errore']);
    if ($url['ip'] === '') hc_api_no(400, 'Il nome del sito non si trova su internet.');
    $nome = hc_testo(is_scalar($j['nome'] ?? null) ? (string)$j['nome'] : '', 120) ?: $url['host'];
    $versione = is_string($j['versione'] ?? null) && preg_match('/^\d{1,3}\.\d{1,3}\.\d{1,3}$/', $j['versione']) ? $j['versione'] : '';
    $inst = is_string($j['installazione_id'] ?? null) && preg_match('/^[a-f0-9]{16,64}$/', $j['installazione_id']) ? $j['installazione_id'] : '';

    $tecnico = (int)$c['tecnico_id'];
    $sitoId = bin2hex(random_bytes(16));
    $segreto = bin2hex(random_bytes(32));
    $db = db();
    $db->beginTransaction();
    try {
        // Il codice si segna usato una volta sola (due siti con lo stesso codice nello stesso istante: passa uno).
        $u = $db->prepare('UPDATE ' . tbl('hc_codici') . ' SET usato = NOW() WHERE token = ? AND usato IS NULL');
        $u->execute([$h]);
        if ($u->rowCount() !== 1) { $db->rollBack(); hc_api_no(410, 'Questo codice è già stato usato.'); }
        // Lo stesso sito già collegato a questo tecnico (sito reinstallato, collegamento perso): si rinnova, non conta come sito nuovo.
        $vec = $db->prepare('SELECT id FROM ' . tbl('hc_siti') . ' WHERE tecnico_id = ? AND (sito_url = ?' . ($inst !== '' ? ' OR installazione_id = ?' : '') . ') LIMIT 1 FOR UPDATE');
        $vec->execute($inst !== '' ? [$tecnico, $url['url'], $inst] : [$tecnico, $url['url']]);
        $vecchio = $vec->fetchColumn();
        if ($vecchio) {
            $db->prepare('UPDATE ' . tbl('hc_siti') . ' SET sito_id = ?, segreto = ?, nome = ?, sito_url = ?, versione = ?, installazione_id = ? WHERE id = ?')
                ->execute([$sitoId, hc_cifra($segreto), $nome, $url['url'], $versione, $inst, (int)$vecchio]);
            $id = (int)$vecchio;
        } else {
            $n = $db->prepare('SELECT COUNT(*) FROM ' . tbl('hc_siti') . ' WHERE tecnico_id = ? FOR UPDATE');
            $n->execute([$tecnico]);
            if ((int)$n->fetchColumn() >= max(0, (int)$c['limite_siti'])) {
                $db->rollBack();
                // 2.45.0: il limite è quello dell'account (hc_account.limite_siti), che l'amministratore della console può alzare.
                $lim = (int)$c['limite_siti'];
                hc_api_no(403, 'Il tecnico ha raggiunto i ' . $lim . ($lim <= HC_SITI_GRATIS ? ' siti gratuiti' : ' siti consentiti al suo account') . ': per collegare questo sito deve prima scollegarne un altro dalla console, oppure chiedere più siti.');
            }
            // 2.62.0: un sito nuovo prende la finestra di manutenzione per i siti nuovi del tecnico, se l'ha scelta.
            $fin = hc_finestra_json(hc_finestra_leggi((string)(hc_account($tecnico)['finestra_nuovi'] ?? '')));
            $db->prepare('INSERT INTO ' . tbl('hc_siti') . ' (sito_id, tecnico_id, nome, sito_url, versione, installazione_id, segreto, creato, finestra) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?)')
                ->execute([$sitoId, $tecnico, $nome, $url['url'], $versione, $inst, hc_cifra($segreto), $fin]);
            $id = (int)$db->lastInsertId();
        }
        hc_siti_completi_azzera();
        $db->prepare('UPDATE ' . tbl('hc_codici') . ' SET sito = ? WHERE token = ?')->execute([$id, $h]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
    hc_api_rispondi(200, ['ok' => true, 'sito_id' => $sitoId, 'segreto' => $segreto]);
}

// ------------------------------------------------------------ Rapporto (punto 4)

function hc_api_rapporto(): never {
    [$s, $corpo] = hc_api_firmata();
    if (!sicurezza_limite('hubble-rapporto:' . (int)$s['id'], 30, 3600)) hc_api_no(429, 'Troppi rapporti nell\'ultima ora: il prossimo arriva più tardi.');
    $j = hc_api_json($corpo);
    $r = hc_rapporto_pulisci($j);
    $json = json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $db = db();
    $db->prepare('UPDATE ' . tbl('hc_siti') . ' SET ultimo_rapporto = NOW(), rapporto = ?, nome = IF(? = \'\', nome, ?), versione = IF(? = \'\', versione, ?), php = ? WHERE id = ?')
        ->execute([$json, $r['nome'], $r['nome'], $r['versione'], $r['versione'], $r['php'], (int)$s['id']]);
    $db->prepare('INSERT INTO ' . tbl('hc_rapporti') . ' (sito, ricevuto, corpo) VALUES (?, NOW(), ?)')->execute([(int)$s['id'], $json]);
    // I comandi che il sito dice di aver eseguito.
    $up = $db->prepare('UPDATE ' . tbl('hc_comandi') . ' SET stato = \'eseguito\', esito = ?, testo = ?, eseguito = NOW() WHERE id = ? AND sito = ? AND stato <> \'eseguito\'');
    foreach ($r['comandi_eseguiti'] as $c) $up->execute([$c['esito'], $c['testo'], $c['id'], (int)$s['id']]);
    // 2.60.0: il peso del giorno e gli accessi al pannello (anche per i siti ridotti: i dati restano, le email no).
    hc_salute_rapporto(hc_sito((int)$s['id']) ?? $s, $r);
    // 2.46.0: un sito oltre i siti consentiti al tecnico manda i rapporti (si salvano, per quando torna completo), ma niente email di
    // eventi e niente comandi nella risposta.
    $ridotto = hc_sito_ridotto($s);
    if (!$ridotto) { try { hc_eventi_rapporto(hc_sito((int)$s['id']) ?? $s, $r); } catch (Throwable $e) { error_log('hubble: avvisi del rapporto: ' . $e->getMessage()); } }
    hc_api_rispondi(200, ['ok' => true, 'comandi' => $ridotto ? [] : hc_comandi_da_consegnare((int)$s['id'])]);
}

// ------------------------------------------------------------ Scollega dal sito (punto 6)

function hc_api_scollega(): never {
    [$s] = hc_api_firmata();
    hc_sito_togli((int)$s['id']);
    hc_api_rispondi(200, ['ok' => true]);
}

/**
 * Il rapporto ridotto ai soli campi del protocollo, con i tipi giusti e i limiti di lunghezza: quello che si salva e si mostra.
 * Testi senza caratteri di controllo e a 4 byte (si mostrano sempre con h()), numeri interi non negativi, elenchi corti.
 */
function hc_rapporto_pulisci(array $j): array {
    $t = fn($v, int $max = 190) => is_scalar($v) && !is_bool($v) ? hc_testo((string)$v, $max) : '';
    $n = fn($v) => is_numeric($v) ? (int)max(0, min(1000000000000, (float)$v)) : 0;
    $b = fn($v) => $v === true || $v === 1 || $v === '1';
    $obj = fn($v) => is_array($v) && !array_is_list($v) ? $v : [];
    $lista = function ($v, int $quanti, int $lung) use ($t): array {
        $out = [];
        if (!is_array($v)) return $out;
        foreach (array_slice(array_values($v), 0, $quanti) as $x) { $x = $t($x, $lung); if ($x !== '') $out[] = $x; }
        return $out;
    };
    $coppie = function ($v, string $a, string $bb) use ($t, $n): array {
        $out = [];
        if (!is_array($v)) return $out;
        foreach (array_slice(array_values($v), 0, 5) as $x) if (is_array($x)) $out[] = [$a => $t($x[$a] ?? '', 200), $bb => $n($x[$bb] ?? 0)];
        return $out;
    };
    $ver = fn($v) => is_string($v) && preg_match('/^\d{1,3}\.\d{1,3}\.\d{1,3}$/', $v) ? $v : '';

    $agg = $obj($j['aggiornamenti'] ?? null);
    $ult = $obj($agg['ultimo'] ?? null);
    $sic = $obj($j['sicurezza'] ?? null);
    $fc = $obj($sic['file_cms'] ?? null);
    $seo = $obj($j['seo'] ?? null);
    $st = $j['statistiche'] ?? null;
    $comandi = [];
    foreach (array_slice(is_array($j['comandi_eseguiti'] ?? null) ? array_values($j['comandi_eseguiti']) : [], 0, 20) as $c) {
        if (!is_array($c) || !is_string($c['id'] ?? null) || !preg_match('/^[a-f0-9]{16}$/', $c['id'])) continue;
        $comandi[] = ['id' => $c['id'], 'esito' => preg_replace('/[^a-z_]/', '', strtolower($t($c['esito'] ?? '', 20))), 'testo' => $t($c['testo'] ?? '', 250)];
    }
    return [
        'v' => 1,
        'quando' => $n($j['quando'] ?? 0),
        'sito_url' => $t($j['sito_url'] ?? '', 255),
        'nome' => $t($j['nome'] ?? '', 120),
        'versione' => $ver($j['versione'] ?? ''),
        'php' => preg_match('/^[0-9][0-9.a-zA-Z+~-]{0,19}$/', (string)$t($j['php'] ?? '', 20)) ? $t($j['php'] ?? '', 20) : '',
        'aggiornamenti' => [
            'automatici' => $b($agg['automatici'] ?? false),
            'ora' => min(23, $n($agg['ora'] ?? 0)),
            'ultimo' => $ult ? ['versione' => $ver($ult['versione'] ?? ''), 'esito' => preg_replace('/[^a-z_]/', '', strtolower($t($ult['esito'] ?? '', 20))), 'quando' => $n($ult['quando'] ?? 0), 'motivo' => $t($ult['motivo'] ?? '', 300)] : null,
            'disponibile' => $ver($agg['disponibile'] ?? '') ?: null,
        ],
        'sicurezza' => [
            'accessi_falliti_24h' => $n($sic['accessi_falliti_24h'] ?? 0),
            'accessi_falliti_7g' => $n($sic['accessi_falliti_7g'] ?? 0),
            'blocchi_attivi' => $n($sic['blocchi_attivi'] ?? 0),
            'amministratori' => $n($sic['amministratori'] ?? 0),
            'amministratori_senza_2fa' => $n($sic['amministratori_senza_2fa'] ?? 0),
            'amministratori_nuovi_7g' => $n($sic['amministratori_nuovi_7g'] ?? 0),
            'cartella_install' => $b($sic['cartella_install'] ?? false),
            'file_cms' => [
                'controllati' => $n($fc['controllati'] ?? 0),
                'cambiati' => $lista($fc['cambiati'] ?? [], 50, 200),
                'mancanti' => $lista($fc['mancanti'] ?? [], 50, 200),
                'in_piu' => $lista($fc['in_piu'] ?? [], 50, 200),
            ],
        ],
        'statistiche' => is_array($st) && !array_is_list($st) ? [
            'visite_oggi' => $n($st['visite_oggi'] ?? 0),
            'visite_7g' => $n($st['visite_7g'] ?? 0),
            'visite_30g' => $n($st['visite_30g'] ?? 0),
            'pagine_top' => $coppie($st['pagine_top'] ?? [], 'percorso', 'visite'),
            'sorgenti' => $coppie($st['sorgenti'] ?? [], 'nome', 'visite'),
        ] : null,
        'seo' => [
            'pagine' => $n($seo['pagine'] ?? 0),
            'senza_descrizione' => $n($seo['senza_descrizione'] ?? 0),
            'titoli_doppi' => $n($seo['titoli_doppi'] ?? 0),
            'immagini_senza_alt' => $n($seo['immagini_senza_alt'] ?? 0),
            'noindex_sito' => $b($seo['noindex_sito'] ?? false),
            'robots_blocca_tutto' => $b($seo['robots_blocca_tutto'] ?? false),
            'sitemap_ok' => $b($seo['sitemap_ok'] ?? false),
            'errori_404_top' => $coppie($seo['errori_404_top'] ?? [], 'percorso', 'volte'),
        ],
        // 2.59.0: lo spazio del sito (null per i siti prima della 2.59.0). Solo numeri e nomi corti: id delle voci della pulizia sicura
        // fra quelli noti, nomi delle tabelle in [a-z0-9_].
        'spazio' => hc_spazio_pulisci($j['spazio'] ?? null),
        // 2.71.0: la licenza del sito (stato, blocchi, scadenza, prova, omaggio; mai il testo firmato). null per i siti prima della 2.71.0.
        'licenza' => function_exists('hc_licenza_rapporto_pulisci') ? hc_licenza_rapporto_pulisci($j['licenza'] ?? null) : null,
        // 2.66.0: il controllo settimanale (null per i siti prima della 2.66.0): solo id conosciuti, livello e numero.
        'audit' => hc_audit_pulisci($j['audit'] ?? null),
        // 2.60.0: copie del sito, email non partite, accessi al pannello (null per i siti prima della 2.60.0; includes/salute.php).
        'copie' => hc_copie_pulisci($j['copie'] ?? null),
        'posta' => hc_posta_pulisci($j['posta'] ?? null),
        'accessi' => hc_accessi_pulisci($j['accessi'] ?? null),
        // 3.11.0: i moduli personalizzati del sito (null per i siti prima della 3.11.0).
        'moduli' => hc_moduli_pulisci($j['moduli'] ?? null),
        'comandi_eseguiti' => $comandi,
    ];
}

/** 3.11.0: i moduli descritti al massimo (il sito ne manda al massimo 20; "quanti" resta il numero vero, fino a 10.000). */
const HC_MODULI_ELENCO = 20;

/**
 * 3.11.0: la parte "moduli" del rapporto, o null. Nomi solo [a-z0-9_-] (come moduli_sito_nome_ok() del sito; il ponte plume-motore
 * scartato), nome leggibile 80 caratteri, versione solo [0-9A-Za-z.+-] fino a 20, fermo e aggiorna_da_solo come veri booleani.
 * "quanti" non è mai meno delle voci dell'elenco. Niente altro passa (percorsi o testi in più si perdono qui).
 */
function hc_moduli_pulisci(mixed $v): ?array {
    if (!is_array($v) || array_is_list($v) || !is_numeric($v['quanti'] ?? null)) return null;
    $elenco = [];
    $visti = [];
    foreach (array_slice(is_array($v['elenco'] ?? null) ? array_values($v['elenco']) : [], 0, HC_MODULI_ELENCO) as $x) {
        if (!is_array($x) || !is_string($x['nome'] ?? null) || !preg_match('/^[a-z][a-z0-9_-]{0,60}$/D', $x['nome']) || $x['nome'] === 'plume-motore' || isset($visti[$x['nome']])) continue;
        $visti[$x['nome']] = true;
        $et = is_scalar($x['etichetta'] ?? null) && !is_bool($x['etichetta']) ? hc_testo((string)$x['etichetta'], 80) : '';
        $ver = is_string($x['versione'] ?? null) && preg_match('/^[0-9A-Za-z][0-9A-Za-z.+-]{0,19}$/D', $x['versione']) ? $x['versione'] : '';
        $elenco[] = ['nome' => $x['nome'], 'etichetta' => $et !== '' ? $et : $x['nome'], 'versione' => $ver, 'fermo' => ($x['fermo'] ?? false) === true];
    }
    $quanti = (int)max(0, min(10000, (float)$v['quanti']));
    return ['quanti' => max($quanti, count($elenco)), 'elenco' => $elenco, 'aggiorna_da_solo' => ($v['aggiorna_da_solo'] ?? false) === true];
}

/** 2.66.0: la parte "audit" del rapporto (il controllo settimanale del sito), o null. */
function hc_audit_pulisci(mixed $v): ?array {
    if (!is_array($v) || array_is_list($v)) return null;
    $out = ['quando' => is_numeric($v['quando'] ?? null) ? (int)max(0, min(4102444800, (float)$v['quando'])) : 0, 'voci' => []];
    $visti = [];
    foreach (array_slice(is_array($v['voci'] ?? null) ? array_values($v['voci']) : [], 0, 12) as $x) {
        if (!is_array($x) || !is_string($x['id'] ?? null) || !isset(HC_AUDIT_VOCI[$x['id']]) || isset($visti[$x['id']])) continue;
        if (!in_array($x['liv'] ?? '', ['ok', 'att', 'ko', 'no'], true)) continue;
        $visti[$x['id']] = true;
        $out['voci'][] = ['id' => $x['id'], 'liv' => $x['liv'], 'n' => is_numeric($x['n'] ?? null) ? (int)max(0, min(100000, (float)$x['n'])) : 0];
    }
    return $out;
}

/** 2.59.0: la parte "spazio" del rapporto, ridotta ai campi del protocollo (punto 4), o null. */
function hc_spazio_pulisci(mixed $v): ?array {
    if (!is_array($v) || array_is_list($v)) return null;
    $n = fn($x) => is_numeric($x) ? (int)max(0, min(1000000000000000, (float)$x)) : 0;
    $voci = function (mixed $l, bool $conTitolo) use ($n): array {
        $out = [];
        if (!is_array($l)) return $out;
        foreach (array_slice(array_values($l), 0, 12) as $x) {
            if (!is_array($x) || !is_string($x['id'] ?? null) || !isset(HC_VOCI_PULIZIA[$x['id']])) continue;
            $out[] = ['id' => $x['id'], 'titolo' => HC_VOCI_PULIZIA[$x['id']], 'byte' => $n($x['byte'] ?? 0), 'n' => $n($x['n'] ?? 0)] + ($conTitolo ? ['stima' => ($x['stima'] ?? false) === true] : []);
        }
        return $out;
    };
    $top = [];
    foreach (array_slice(is_array($v['tabelle_top'] ?? null) ? array_values($v['tabelle_top']) : [], 0, 5) as $x) {
        if (!is_array($x) || !is_string($x['nome'] ?? null) || !preg_match('/^[A-Za-z0-9_]{1,64}$/', $x['nome'])) continue;
        $top[] = ['nome' => $x['nome'], 'byte' => $n($x['byte'] ?? 0)];
    }
    $f = is_array($v['file'] ?? null) ? $v['file'] : [];
    $lib = is_array($v['liberabile'] ?? null) ? $v['liberabile'] : [];
    $u = is_array($v['ultima_pulizia'] ?? null) && !array_is_list($v['ultima_pulizia']) ? $v['ultima_pulizia'] : null;
    return [
        'quando' => $n($v['quando'] ?? 0),
        'db_byte' => $n($v['db_byte'] ?? 0),
        'db_tabelle' => min(100000, $n($v['db_tabelle'] ?? 0)),
        'tabelle_top' => $top,
        'file' => ['uploads' => $n($f['uploads'] ?? 0), 'aggiornamenti' => $n($f['aggiornamenti'] ?? 0), 'logs' => $n($f['logs'] ?? 0)],
        'file_finito' => ($v['file_finito'] ?? true) !== false,
        'liberabile' => ['byte' => $n($lib['byte'] ?? 0), 'voci' => $voci($lib['voci'] ?? [], true), 'bloccata' => is_scalar($lib['bloccata'] ?? null) ? hc_testo((string)$lib['bloccata'], 250) : ''],
        'ultima_pulizia' => $u ? ['quando' => $n($u['quando'] ?? 0), 'byte' => $n($u['byte'] ?? 0), 'voci' => $voci($u['voci'] ?? [], false)] : null,
    ];
}

