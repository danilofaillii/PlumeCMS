<?php
/**
 * Hubble, la console (2.71.0): la licenza dell'account del tecnico e lo stato delle licenze dei suoi siti.
 *
 * La licenza di tipo "hubble" la vende e la firma il sito ufficiale (plumecms.it, addon licenze-vendita): stesso formato PLUMELIC1.
 * delle licenze dei siti, stessa chiave pubblica (includes/licenze-pubblica.txt del nucleo), ma con tipo "hubble", account (l'email del
 * tecnico, minuscola) e console (l'host di questa console) al posto del dominio. Due blocchi, validi solo per questo tipo:
 *   hubble_siti     siti in più oltre i 3 gratuiti (campo siti_extra): siti consentiti = max(limite dato a mano, 3 + siti_extra);
 *   hubble_marchio  il marchio dell'agenzia: quello che vede il cliente del tecnico porta il nome, il logo e il colore dell'agenzia.
 * Una licenza di prova ha prova:true e tolleranza 0. Scaduta (o revocata, o sospesa): il limite torna (i siti oltre restano collegati
 * ma ridotti, come dalla 2.46.0), il marchio si spegne, i valori salvati restano.
 *
 * Arriva da sola: il giro quotidiano (hc_licenze_giro(), dal cron dell'addon) chiede al sito ufficiale
 *   POST <ufficiale>/api/licenze.php?azione=hubble  {console, account, installazione_id}  ->  {licenza: "PLUMELIC1..." | ""}
 * per gli account con una licenza o con un acquisto o una prova aperti da meno di 30 giorni; "Controlla adesso" della pagina Licenze fa
 * lo stesso subito. Si può anche incollare (arriva per email). La console non tocca carte né importi: si paga solo su plumecms.it.
 *
 * La verifica: licenze_leggi_hubble() del nucleo (includes/licenze.php, 2.71.0) se c'è; altrimenti hc_licenza_leggi() qui, nello stesso
 * formato. Il calcolo dello stato è sempre questo file (hc_licenza_valuta()), così le due strade danno lo stesso risultato.
 * Manuale tecnico, capitolo 72.
 */
require_once __DIR__ . '/console.php';
if (is_file(cms_radice() . '/includes/licenze.php')) require_once cms_radice() . '/includes/licenze.php';

const HC_LIC_BLOCCHI = ['hubble_siti', 'hubble_marchio'];
const HC_LIC_NOMI = ['hubble_siti' => 'Siti in più', 'hubble_marchio' => 'Il marchio dell\'agenzia'];
const HC_LIC_PREFISSO = 'PLUMELIC1.';
const HC_LIC_MAX_TESTO = 8192;
const HC_LIC_SITI_MAX = 500;        // siti in più al massimo in una licenza (come HC_LIMITE_MAX)
const HC_LIC_ATTESA = 2592000;      // 30 giorni: dopo "Acquista o rinnova" o "Chiedi una prova" il giro chiede la licenza anche senza averne una
const HC_LIC_OGNI = 72000;          // 20 ore: il giro non richiede un account controllato da meno
const HC_LIC_GIRO_MAX = 100;        // account per giro
const HC_LIC_STATI_SITO = ['attiva' => 'Attiva', 'tolleranza' => 'Scaduta da poco (ancora valida)', 'scaduta' => 'Scaduta', 'revocata' => 'Revocata', 'nessuna' => 'Gratis, senza licenza'];

// ------------------------------------------------------------ Chi sono: host della console, account

/** L'host di questa console come lo scrive una licenza: minuscolo, senza www. e senza porta. */
function hc_lic_console(): string {
    $h = strtolower(trim((string)parse_url(hc_url_console(), PHP_URL_HOST)));
    $h = rtrim($h, '.');
    return str_starts_with($h, 'www.') ? substr($h, 4) : $h;
}

function hc_lic_account(array $a): string {
    return mb_strtolower(trim((string)($a['email'] ?? '')));
}

// ------------------------------------------------------------ Verifica

function hc_lic_b64(string $s): ?string {
    if ($s === '' || !preg_match('/^[A-Za-z0-9_-]+$/', $s)) return null;
    $b = base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
    return $b === false ? null : $b;
}

/**
 * La verifica minima di una licenza di tipo hubble, nello stesso formato del contratto 2.71.0, per quando il nucleo non ha ancora
 * licenze_leggi_hubble(). ['ok' => bool, 'dati' => array|null, 'errore' => frase per il tecnico].
 * Controlla: forma, firma con la chiave pubblica del nucleo, v = 1, tipo hubble, account e console uguali ai nostri, blocchi solo fra
 * quelli di Hubble, date. Lo stato (attiva, scaduta...) lo calcola hc_licenza_valuta().
 */
function hc_licenza_leggi(string $testo, string $account, string $console): array {
    $no = fn(string $e) => ['ok' => false, 'dati' => null, 'errore' => $e];
    $testo = (string)preg_replace('/\s+/', '', $testo);
    if ($testo === '') return $no('Il testo della licenza è vuoto.');
    if (strlen($testo) > HC_LIC_MAX_TESTO || !str_starts_with($testo, HC_LIC_PREFISSO)) return $no('Questo non è il testo di una licenza: comincia con PLUMELIC1. Copialo di nuovo per intero dall\'email.');
    $p = explode('.', substr($testo, strlen(HC_LIC_PREFISSO)));
    if (count($p) !== 2) return $no('Il testo della licenza è incompleto: copialo di nuovo per intero, dal primo all\'ultimo carattere.');
    $json = hc_lic_b64($p[0]);
    $firma = hc_lic_b64($p[1]);
    if ($json === null || $firma === null || strlen($firma) !== 64) return $no('Il testo della licenza è rovinato: copialo di nuovo per intero, dal primo all\'ultimo carattere.');
    if (!function_exists('sodium_crypto_sign_verify_detached')) return $no('Sul server della console manca l\'estensione PHP sodium, che serve a controllare le licenze.');
    $pk = function_exists('licenze_chiave_pubblica') ? licenze_chiave_pubblica() : null;
    if ($pk === null) return $no('Questa console non ha ancora la chiave che controlla le licenze: arriva con un aggiornamento ufficiale.');
    $ok = false;
    try { $ok = sodium_crypto_sign_verify_detached($firma, $json, $pk); } catch (Throwable $e) { $ok = false; }
    if (!$ok) return $no('La firma della licenza non torna: il testo è stato cambiato, oppure non viene dal sito ufficiale di plumeCMS.');
    $d = json_decode($json, true);
    if (!is_array($d) || (int)($d['v'] ?? 0) !== 1) return $no('La licenza è di un formato che questa console non conosce.');
    if (($d['tipo'] ?? '') !== 'hubble') return $no('Questa è la licenza di un sito, non di un account di Hubble: incollala nel pannello del sito (Impostazioni > Licenze).');
    if (!is_string($d['account'] ?? null) || mb_strtolower(trim($d['account'])) !== mb_strtolower(trim($account)) || $account === '') return $no('La licenza è per un altro account di Hubble, non per ' . $account . '.');
    if (!is_string($d['console'] ?? null) || hc_lic_host_pulito($d['console']) !== hc_lic_host_pulito($console) || $console === '') return $no('La licenza è per un\'altra console, non per questa.');
    $blocchi = $d['blocchi'] ?? null;
    if (!is_array($blocchi)) return $no('La licenza non dice quali blocchi sblocca.');
    foreach ($blocchi as $b) if (!is_string($b) || !in_array($b, HC_LIC_BLOCCHI, true)) return $no('La licenza contiene un blocco che Hubble non conosce: non la accetto.');
    if (!is_string($d['id'] ?? null) || !preg_match('/^[A-Za-z0-9-]{4,40}$/', $d['id'])) return $no('Nella licenza manca il codice.');
    if (!is_string($d['scade'] ?? null) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $d['scade'])) return $no('Nella licenza manca la data di scadenza.');
    if (!is_string($d['emessa'] ?? null) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $d['emessa'])) return $no('Nella licenza manca la data di emissione.');
    if (isset($d['stato']) && !in_array($d['stato'], ['sospesa', 'revocata'], true)) return $no('La licenza ha uno stato che Hubble non conosce.');
    return ['ok' => true, 'dati' => $d, 'errore' => ''];
}

function hc_lic_host_pulito(string $h): string {
    $h = strtolower(trim($h));
    if (str_contains($h, '://')) $h = (string)parse_url($h, PHP_URL_HOST);
    $h = rtrim(preg_replace('/:\d+$/', '', $h), '.');
    return str_starts_with($h, 'www.') ? substr($h, 4) : $h;
}

/**
 * I dati della licenza resi sicuri (blocchi senza doppioni, siti_extra fra 0 e 500, prova, tolleranza: 0 per una prova). Valgono
 * per tutte e due le strade di verifica.
 */
function hc_lic_normalizza(array $d): array {
    $d['blocchi'] = array_values(array_unique(array_filter((array)($d['blocchi'] ?? []), fn($b) => is_string($b) && in_array($b, HC_LIC_BLOCCHI, true))));
    $d['siti_extra'] = max(0, min(HC_LIC_SITI_MAX, (int)($d['siti_extra'] ?? 0)));
    $d['prova'] = ($d['prova'] ?? false) === true;
    // Licenza omaggio (data da Danilo dal sito ufficiale): attiva come le altre, senza rinnovo; scade di solito il 2099-12-31.
    $d['omaggio'] = ($d['omaggio'] ?? false) === true;
    $d['tolleranza_giorni'] = $d['prova'] ? 0 : max(0, min(60, (int)($d['tolleranza_giorni'] ?? 14)));
    $d['account'] = mb_strtolower(trim((string)($d['account'] ?? '')));
    $d['console'] = hc_lic_host_pulito((string)($d['console'] ?? ''));
    return $d;
}

/**
 * Verifica una licenza per l'account $a: con licenze_leggi_hubble() del nucleo se c'è (2.71.0), altrimenti con hc_licenza_leggi().
 * ['ok', 'dati' (normalizzati), 'errore']. Non lancia mai.
 */
function hc_licenza_verifica(string $testo, array $a): array {
    $acc = hc_lic_account($a);
    $con = hc_lic_console();
    try {
        if (function_exists('licenze_leggi_hubble')) {
            $r = licenze_leggi_hubble($testo, $acc, $con);
            if (!is_array($r) || empty($r['ok']) || !is_array($r['dati'] ?? null)) return ['ok' => false, 'dati' => null, 'errore' => is_array($r) && is_string($r['errore'] ?? null) && $r['errore'] !== '' ? $r['errore'] : 'La licenza non è valida.'];
            $d = $r['dati'];
            // Gli stessi controlli di qui anche sopra la verifica del nucleo: tipo, account, console, blocchi di Hubble.
            if (($d['tipo'] ?? 'hubble') !== 'hubble' || mb_strtolower(trim((string)($d['account'] ?? $acc))) !== $acc || hc_lic_host_pulito((string)($d['console'] ?? $con)) !== hc_lic_host_pulito($con)) return ['ok' => false, 'dati' => null, 'errore' => 'La licenza è per un altro account o un\'altra console.'];
            foreach ((array)($d['blocchi'] ?? []) as $b) if (!in_array($b, HC_LIC_BLOCCHI, true)) return ['ok' => false, 'dati' => null, 'errore' => 'La licenza contiene un blocco che Hubble non conosce: non la accetto.'];
            if (!is_string($d['scade'] ?? null) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $d['scade']) || !is_string($d['emessa'] ?? null)) return ['ok' => false, 'dati' => null, 'errore' => 'Nella licenza mancano le date.'];
            $d += ['account' => $acc, 'console' => $con];
            return ['ok' => true, 'dati' => hc_lic_normalizza($d), 'errore' => ''];
        }
        $r = hc_licenza_leggi($testo, $acc, $con);
        return $r['ok'] ? ['ok' => true, 'dati' => hc_lic_normalizza($r['dati']), 'errore' => ''] : $r;
    } catch (Throwable $e) {
        error_log('hubble: licenza: ' . $e->getMessage());
        return ['ok' => false, 'dati' => null, 'errore' => 'La licenza non si è potuta controllare.'];
    }
}

/**
 * Lo stato di una licenza già verificata, in una data (oggi se null): ['stato' => attiva|tolleranza|scaduta|revocata|nessuna, 'scade',
 * 'tolleranza_fino', 'siti_extra' (0 se non attiva o senza hubble_siti), 'marchio' (bool, hubble_marchio attivo), 'blocchi' (attivi),
 * 'blocchi_licenza', 'prova', 'id', 'emessa', 'sospesa'].
 */
function hc_licenza_valuta(?array $d, ?string $oggi = null): array {
    $oggi = $oggi ?? hc_oggi();
    $r = ['stato' => 'nessuna', 'scade' => '', 'tolleranza_fino' => '', 'siti_extra' => 0, 'marchio' => false, 'blocchi' => [], 'blocchi_licenza' => [],
        'prova' => false, 'omaggio' => false, 'id' => '', 'emessa' => '', 'sospesa' => false, 'siti_extra_licenza' => 0];
    if (!$d) return $r;
    // 2.71.0 (unione): con il motore del nucleo lo stato lo calcola licenze_valuta_hubble(), che conosce anche la prova sopra una
    // licenza pagata (blocchi di prova validi fino a prova_fino) e le regole di omaggi e prove senza tolleranza.
    if (function_exists('licenze_valuta_hubble')) {
        try {
            $s = licenze_valuta_hubble($d + ['account' => '', 'console' => '', 'id' => '', 'emessa' => ''], $oggi);
            return array_merge($r, ['stato' => $s['stato'], 'scade' => $s['scade'], 'tolleranza_fino' => $s['tolleranza_fino'], 'siti_extra' => (int)$s['siti_extra'],
                'marchio' => (bool)$s['marchio'], 'blocchi' => $s['blocchi'], 'blocchi_licenza' => $s['blocchi_licenza'], 'prova' => (bool)$s['prova'],
                'omaggio' => (bool)$s['omaggio'], 'id' => (string)$s['id'], 'emessa' => (string)$s['emessa'], 'sospesa' => (bool)$s['sospesa'],
                'siti_extra_licenza' => (int)$d['siti_extra']]);
        } catch (Throwable $e) {
            error_log('hubble: stato della licenza: ' . $e->getMessage());
        }
    }
    $fino = date('Y-m-d', strtotime($d['scade'] . ' +' . (int)$d['tolleranza_giorni'] . ' days'));
    $r = array_merge($r, ['stato' => 'attiva', 'scade' => $d['scade'], 'tolleranza_fino' => $fino, 'blocchi_licenza' => $d['blocchi'], 'prova' => (bool)$d['prova'], 'omaggio' => (bool)($d['omaggio'] ?? false),
        'id' => (string)($d['id'] ?? ''), 'emessa' => (string)($d['emessa'] ?? ''), 'sospesa' => ($d['stato'] ?? '') === 'sospesa', 'siti_extra_licenza' => (int)$d['siti_extra']]);
    if (isset($d['stato'])) { $r['stato'] = 'revocata'; return $r; }
    if ($oggi > $fino) { $r['stato'] = 'scaduta'; return $r; }
    if ($oggi > $d['scade']) $r['stato'] = 'tolleranza';
    $r['blocchi'] = $d['blocchi'];
    $r['siti_extra'] = in_array('hubble_siti', $d['blocchi'], true) ? (int)$d['siti_extra'] : 0;
    $r['marchio'] = in_array('hubble_marchio', $d['blocchi'], true);
    return $r;
}

/** Lo stato della licenza di un account (la colonna hc_account.licenza), una volta per richiesta per account. Non lancia mai. */
function hc_licenza_stato(array $a): array {
    $t = (string)($a['licenza'] ?? '');
    $k = (int)($a['id'] ?? 0) . ':' . md5($t . '|' . hc_lic_account($a));
    if (isset($GLOBALS['hc_lic'][$k])) return $GLOBALS['hc_lic'][$k];
    if ($t === '' || ($a['ruolo'] ?? '') !== 'tecnico') return $GLOBALS['hc_lic'][$k] = hc_licenza_valuta(null) + ['errore' => ''];
    $v = hc_licenza_verifica($t, $a);
    return $GLOBALS['hc_lic'][$k] = ($v['ok'] ? hc_licenza_valuta($v['dati']) : hc_licenza_valuta(null)) + ['errore' => $v['ok'] ? '' : $v['errore']];
}

/** I siti consentiti dalla licenza (0 = la licenza non dà siti): 3 gratuiti + siti in più, solo con hubble_siti attivo. */
function hc_limite_licenza(array $a): int {
    if (($a['ruolo'] ?? '') !== 'tecnico' || (string)($a['licenza'] ?? '') === '') return 0;
    $l = hc_licenza_stato($a);
    return in_array('hubble_siti', $l['blocchi'], true) ? HC_SITI_GRATIS + (int)$l['siti_extra'] : 0;
}

/** Il marchio dell'agenzia è sbloccato per questo tecnico? */
function hc_marchio_sbloccato(array $a): bool {
    if (($a['ruolo'] ?? '') !== 'tecnico' || (string)($a['licenza'] ?? '') === '') return false;
    return hc_licenza_stato($a)['marchio'] === true;
}

// ------------------------------------------------------------ Salvare

/**
 * Salva una licenza per l'account (incollata o arrivata dal sito ufficiale). Rifiuta (RuntimeException con il motivo) una licenza
 * non valida o più vecchia di quella già salvata (emessa prima: niente ritorno a una licenza vecchia ancora firmata, come
 * licenze_salva() del nucleo; una sospensione o una revoca arrivano come licenza nuova). Ritorna lo stato calcolato.
 */
function hc_licenza_salva(array $a, string $testo, string $da = 'incollata'): array {
    if (($a['ruolo'] ?? '') !== 'tecnico') throw new RuntimeException('Solo un account da tecnico ha una licenza di Hubble.');
    $testo = (string)preg_replace('/\s+/', '', $testo);
    $v = hc_licenza_verifica($testo, $a);
    if (!$v['ok']) throw new RuntimeException($v['errore']);
    $acc = hc_account((int)$a['id']) ?? $a;
    $prima = (string)($acc['licenza_emessa'] ?? '');
    $emessa = (string)$v['dati']['emessa'];
    if ($prima !== '' && $emessa < $prima) throw new RuntimeException('Questa licenza è più vecchia di quella che la console ha già: non la uso.');
    if ($testo === (string)($acc['licenza'] ?? '')) return hc_licenza_valuta($v['dati']);
    db()->prepare('UPDATE ' . tbl('hc_account') . ' SET licenza = ?, licenza_emessa = ? WHERE id = ?')->execute([$testo, $emessa, (int)$a['id']]);
    unset($GLOBALS['hc_lic']);
    hc_siti_completi_azzera();
    $st = hc_licenza_valuta($v['dati']);
    sicurezza_log('impostazioni', 'hubble', 0, 'hubble: licenza ' . $da . ' per l\'account ' . (int)$a['id'] . ' (' . $st['stato'] . ', scade ' . $st['scade'] . ', siti in più ' . $st['siti_extra_licenza'] . ($st['prova'] ? ', di prova' : '') . ')');
    return $st;
}

/** L'esito dell'ultimo controllo con il sito ufficiale: ['quando', 'esito' ok|errore, 'testo', 'stato'] o []. */
function hc_licenza_controllo(array $a): array {
    $c = json_decode((string)($a['licenza_controllo'] ?? ''), true);
    return is_array($c) ? $c : [];
}

function hc_licenza_controllo_salva(int $id, array $c): void {
    db()->prepare('UPDATE ' . tbl('hc_account') . ' SET licenza_controllo = ? WHERE id = ?')
        ->execute([json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $id]);
}

// ------------------------------------------------------------ Il sito ufficiale

/** Il sito ufficiale: lo stesso indirizzo che la console usa per gli aggiornamenti (VERSIONE_SITO_UFFICIALE, o CMS_AGGIORNAMENTI_URL nelle prove). */
function hc_lic_ufficiale(): string {
    require_once cms_radice() . '/includes/versione-nuova.php';
    return versione_sito();
}

/** "Acquista o rinnova" sul sito ufficiale, con il tipo hubble, l'account e la console già scritti ($blocco facoltativo). */
function hc_lic_url_acquisto(array $a, string $blocco = ''): string {
    return hc_lic_ufficiale() . '/licenze/acquista/?' . http_build_query(['tipo' => 'hubble', 'account' => hc_lic_account($a), 'console' => hc_lic_console()]
        + (in_array($blocco, HC_LIC_BLOCCHI, true) ? ['blocco' => $blocco] : []), '', '&', PHP_QUERY_RFC3986);
}

/** "Chiedi una prova" sulla pagina pubblica del sito ufficiale, con account, console e blocco già scritti. */
function hc_lic_url_prova(array $a, string $blocco = ''): string {
    return hc_lic_ufficiale() . '/licenze/prova/?' . http_build_query(['tipo' => 'hubble', 'account' => hc_lic_account($a), 'console' => hc_lic_console()]
        + (in_array($blocco, HC_LIC_BLOCCHI, true) ? ['blocco' => $blocco] : []), '', '&', PHP_QUERY_RFC3986);
}

/** "Acquista per questo sito": la pagina d'acquisto con il dominio del sito collegato. */
function hc_lic_url_sito(array $s): string {
    $d = hc_lic_host_pulito((string)parse_url((string)$s['sito_url'], PHP_URL_HOST));
    return hc_lic_ufficiale() . '/licenze/acquista/?' . http_build_query(['dominio' => $d], '', '&', PHP_QUERY_RFC3986);
}

/** Dopo "Acquista o rinnova" o "Chiedi una prova": per 30 giorni il giro chiede la licenza anche senza averne una. */
function hc_licenza_attesa(int $id): void {
    db()->prepare('UPDATE ' . tbl('hc_account') . ' SET licenza_attesa = NOW() WHERE id = ?')->execute([$id]);
}

/**
 * Chiede al sito ufficiale la licenza dell'account e la salva se è firmata bene. Ritorna ['esito' ok|errore, 'testo' per il tecnico].
 * Una risposta senza licenza ("") non cancella quella salvata: vale fino alla scadenza (più la tolleranza).
 */
function hc_licenza_chiedi(array $a): array {
    if (($a['ruolo'] ?? '') !== 'tecnico') return ['esito' => 'errore', 'testo' => 'Solo un account da tecnico ha una licenza.'];
    $esito = 'ok'; $testo = '';
    try {
        if (!function_exists('licenze_post')) throw new RuntimeException('questa console non sa ancora parlare con il sito ufficiale');
        $j = licenze_post(hc_lic_ufficiale() . '/api/licenze.php?azione=hubble', ['console' => hc_lic_console(), 'account' => hc_lic_account($a),
            'installazione_id' => function_exists('licenze_installazione') ? licenze_installazione() : '']);
        $l = is_string($j['licenza'] ?? null) ? trim($j['licenza']) : '';
        if ($l === '') {
            $testo = (string)($a['licenza'] ?? '') !== '' ? 'Il sito ufficiale non ha una licenza più nuova: resta quella che hai.' : 'Il sito ufficiale non ha ancora una licenza per il tuo account. Se hai appena pagato o chiesto una prova, riprova fra qualche minuto.';
        } else {
            $st = hc_licenza_salva($a, $l, 'arrivata dal sito ufficiale');
            $testo = 'Licenza aggiornata: ' . hc_licenza_frase($st) . '.';
        }
    } catch (Throwable $e) {
        $esito = 'errore';
        $testo = 'Il controllo non è riuscito: ' . rtrim($e->getMessage(), '.') . '. La licenza che hai resta valida fino alla scadenza.';
    }
    try { hc_licenza_controllo_salva((int)$a['id'], ['quando' => time(), 'esito' => $esito, 'testo' => mb_substr($testo, 0, 300)] + hc_licenza_controllo($a)); }
    catch (Throwable $e) { error_log('hubble: controllo licenza: ' . $e->getMessage()); }
    return ['esito' => $esito, 'testo' => $testo];
}

/**
 * Il giro quotidiano (dal cron dell'addon): gli account con una licenza, o con un acquisto o una prova aperti da meno di 30 giorni,
 * non controllati da 20 ore. Avvisa il tecnico una volta quando la licenza passa da valida a scaduta o revocata. Ritorna il riassunto.
 */
function hc_licenze_giro(): string {
    hc_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('hc_account') . ' WHERE ruolo = \'tecnico\' AND stato = \'attivo\' AND (licenza IS NOT NULL AND licenza <> \'\' OR licenza_attesa > DATE_SUB(NOW(), INTERVAL 30 DAY)) ORDER BY id LIMIT 2000');
    $st->execute();
    $n = 0; $nuove = 0; $avvisi = 0;
    foreach ($st->fetchAll() as $a) {
        if ($n >= HC_LIC_GIRO_MAX) break;
        $c = hc_licenza_controllo($a);
        $primaStato = hc_licenza_stato($a)['stato'];
        if ((int)($c['quando'] ?? 0) > time() - HC_LIC_OGNI) { $avvisi += hc_licenza_avvisa_scaduta($a, $primaStato); continue; }
        $n++;
        $primaTesto = (string)($a['licenza'] ?? '');
        hc_licenza_chiedi($a);
        $dopo = hc_account((int)$a['id']) ?? $a;
        if ((string)($dopo['licenza'] ?? '') !== $primaTesto) $nuove++;
        $avvisi += hc_licenza_avvisa_scaduta($dopo, $primaStato);
    }
    return $n || $avvisi ? "$n licenze controllate ($nuove nuove" . ($avvisi ? ", $avvisi avvisi di scadenza" : '') . ')' : '';
}

/** Una volta per licenza: se ora è scaduta o revocata e prima no, email al tecnico e riga nel registro. Ritorna 1 se ha avvisato. */
function hc_licenza_avvisa_scaduta(array $a, string $prima): int {
    $l = hc_licenza_stato($a);
    if (!in_array($l['stato'], ['scaduta', 'revocata'], true)) return 0;
    $c = hc_licenza_controllo($a);
    if ((string)($c['avvisata'] ?? '') === $l['id'] . '|' . $l['stato']) return 0;
    hc_licenza_controllo_salva((int)$a['id'], ['avvisata' => $l['id'] . '|' . $l['stato']] + $c);
    hc_siti_completi_azzera();
    $lim = hc_limite($a);
    $siti = hc_conta_siti((int)$a['id']);
    sicurezza_log('impostazioni', 'hubble', 0, 'hubble: licenza ' . $l['stato'] . ' per l\'account ' . (int)$a['id'] . ': siti consentiti ' . $lim . ', collegati ' . $siti);
    if (($a['stato'] ?? '') === 'attivo') {
        $oltre = $siti > $lim ? '<p>Hai ' . $siti . ' siti collegati e ne puoi avere ' . $lim . ': restano tutti collegati, ma solo i primi ' . $lim . ' restano completi; degli altri vedi solo nome e indirizzo finché non rinnovi.</p>' : '';
        hc_manda((string)$a['email'], $l['prova'] ? 'È finita la prova della licenza di Hubble' : 'La licenza del tuo account Hubble non vale più', $l['prova'] ? 'Prova finita' : 'Licenza scaduta',
            '<p>Ciao ' . h(hc_testo((string)($a['nome'] ?? ''), 120)) . ', la licenza del tuo account Hubble' . ($l['prova'] ? ' di prova' : '') . ' non vale più. Da adesso puoi collegare fino a ' . $lim . ' siti'
            . ($l['blocchi_licenza'] && in_array('hubble_marchio', $l['blocchi_licenza'], true) ? ' e i tuoi clienti vedono di nuovo la console con il nome Hubble. Il tuo marchio resta salvato: torna appena rinnovi' : '') . '.</p>' . $oltre,
            'Acquista o rinnova', hc_url('/hubble/licenze/'));
    }
    return 1;
}

/** Una frase sullo stato della licenza: "attiva fino al 31/12/2026, 5 siti in più, marchio dell'agenzia". */
function hc_licenza_frase(array $l): string {
    if ($l['stato'] === 'nessuna') return 'nessuna licenza';
    $p = [($l['prova'] ? 'di prova, ' : '') . match ($l['stato']) {
        'attiva' => !empty($l['omaggio']) ? 'licenza omaggio' . (hc_lic_senza_data($l['scade']) ? '' : ' fino al ' . hc_data_it($l['scade'])) : 'attiva fino al ' . hc_data_it($l['scade']),
        'tolleranza' => 'scaduta il ' . hc_data_it($l['scade']) . ', valida ancora fino al ' . hc_data_it($l['tolleranza_fino']),
        'scaduta' => 'scaduta il ' . hc_data_it($l['scade']),
        default => $l['sospesa'] ? 'sospesa' : 'revocata',
    }];
    if (in_array('hubble_siti', $l['blocchi_licenza'], true)) $p[] = $l['siti_extra_licenza'] . ($l['siti_extra_licenza'] === 1 ? ' sito in più' : ' siti in più');
    if (in_array('hubble_marchio', $l['blocchi_licenza'], true)) $p[] = 'marchio dell\'agenzia';
    return implode(', ', $p);
}

/** Una scadenza "per sempre" (licenza omaggio fino al 2099): non si scrive la data. */
function hc_lic_senza_data(string $d): bool {
    return $d !== '' && $d >= '2099-01-01';
}

// ------------------------------------------------------------ La licenza dei siti collegati (dal rapporto)

/**
 * La parte "licenza" del rapporto di un sito, pulita (2.71.0): {stato, blocchi[], scade, tolleranza_fino, prova, omaggio}. null se il sito non la
 * manda (versioni prima della 2.71.0): nella console "non nota". Mai il testo firmato.
 */
function hc_licenza_rapporto_pulisci(mixed $v): ?array {
    if (!is_array($v) || array_is_list($v)) return null;
    $stato = is_string($v['stato'] ?? null) && isset(HC_LIC_STATI_SITO[$v['stato']]) ? $v['stato'] : '';
    if ($stato === '') return null;
    $noti = defined('LICENZE_BLOCCHI') ? LICENZE_BLOCCHI : ['pubblico', 'automazioni', 'squadra', 'vendite', 'white_label', 'tutto'];
    $blocchi = [];
    foreach (array_slice(is_array($v['blocchi'] ?? null) ? array_values($v['blocchi']) : [], 0, 12) as $b) if (is_string($b) && in_array($b, $noti, true)) $blocchi[] = $b;
    $data = fn($x) => is_string($x) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $x) ? $x : '';
    return ['stato' => $stato, 'blocchi' => array_values(array_unique($blocchi)), 'scade' => $data($v['scade'] ?? ''), 'tolleranza_fino' => $data($v['tolleranza_fino'] ?? ''),
        'prova' => ($v['prova'] ?? false) === true, 'omaggio' => ($v['omaggio'] ?? false) === true];
}

/** La licenza del sito dal suo ultimo rapporto (null = non nota). */
function hc_licenza_sito(array $s): ?array {
    $r = hc_rapporto($s);
    return is_array($r) && is_array($r['licenza'] ?? null) ? $r['licenza'] : null;
}

/** I nomi dei blocchi di un sito, in parole. */
function hc_lic_blocchi_sito(array $b): string {
    $nomi = defined('LICENZE_NOMI') ? LICENZE_NOMI : [];
    return implode(', ', array_map(fn($x) => (string)($nomi[$x] ?? $x), $b));
}

/** Per il pannello dell'amministratore della console (Account della console): lo stato della licenza in parole, in HTML. */
function hc_licenza_admin(array $r): string {
    if (($r['ruolo'] ?? '') !== 'tecnico') return '<span class="hint">solo per i tecnici</span>';
    $l = hc_licenza_stato($r);
    if ($l['stato'] === 'nessuna') return $l['errore'] !== '' ? 'Licenza non valida<br><small class="hint">' . h($l['errore']) . '</small>' : '<span class="hint">nessuna</span>';
    $parola = match (true) {
        $l['stato'] === 'attiva' && $l['omaggio'] => 'Licenza omaggio',
        $l['stato'] === 'attiva' && $l['prova'] => 'Licenza di prova',
        $l['stato'] === 'attiva' => 'Attiva',
        $l['stato'] === 'tolleranza' => 'Scaduta da poco',
        $l['stato'] === 'scaduta' => 'Scaduta',
        default => $l['sospesa'] ? 'Sospesa' : 'Revocata',
    };
    $data = $l['scade'] !== '' && !hc_lic_senza_data($l['scade']) ? ($l['stato'] === 'scaduta' ? ' il ' : ' fino al ') . hc_data_it($l['scade']) : '';
    $cosa = [];
    if (in_array('hubble_siti', $l['blocchi_licenza'], true)) $cosa[] = '+' . (int)$l['siti_extra_licenza'] . ' siti';
    if (in_array('hubble_marchio', $l['blocchi_licenza'], true)) $cosa[] = 'marchio';
    $lim = hc_limite_licenza($r);
    return '<b>' . h($parola) . '</b>' . h($data) . ($cosa ? '<br><small>' . h(implode(', ', $cosa)) . '</small>' : '')
        . ($lim > hc_limite_mano($r) ? '<br><small class="hint">La licenza consente ' . $lim . ' siti: vale questo numero.</small>' : '');
}
