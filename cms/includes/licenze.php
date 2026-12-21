<?php
/**
 * 2.68.0: le licenze di plumeCMS (decisione di Danilo, 4 dicembre 2026). Manuale tecnico, capitolo 68.
 *
 * Gratis, sempre: newsletter fino a 1.000 contatti e 1 automazione attiva, CRM con 1 commerciale. Il resto si sblocca a blocchi,
 * per sito, con una licenza firmata dal sito ufficiale (plumecms.it, addon licenze-vendita, venduta con SumUp):
 *   pubblico (contatti oltre 1.000, test A/B, report avanzati), automazioni (oltre la prima), squadra (fino a 5 commerciali più gli
 *   extra), vendite, white_label (NON compreso in tutto), tutto (pubblico + automazioni + squadra + vendite).
 *
 * La licenza è un testo: PLUMELIC1.<JSON in base64url>.<firma Ed25519 in base64url>. Il JSON:
 *   {v:1, id, dominio, blocchi:[...], commerciali_extra, emessa:'AAAA-MM-GG HH:MM:SS', scade:'AAAA-MM-GG', tolleranza_giorni:14}
 *   più, solo per una licenza sospesa o revocata dal registro del sito ufficiale, stato:'sospesa'|'revocata' (e blocchi vuoti).
 * Si salva nell'impostazione licenza_firmata. La chiave pubblica che la verifica sta in includes/licenze-pubblica.txt (diversa da
 * quella dei pacchetti): fino alla 2.70.0 un SEGNAPOSTO (niente si sblocca), dalla 2.70.1 la chiave pubblica vera mostrata
 * dall'addon licenze-vendita nel pannello di plumecms.it.
 *
 * Regole: firma giusta, dominio della licenza uguale all'host di sito_url senza www, blocchi tutti conosciuti (uno inventato fa
 * rifiutare la licenza intera), "emessa" non più vecchia di quella già accettata (una licenza vecchia rimessa non torna indietro).
 * Fino a "scade" compreso la licenza è attiva; per altri 14 giorni (tolleranza) i blocchi restano; poi scaduta: si ferma solo il
 * NUOVO (chi la usa guarda licenze_ha() e licenze_limite() prima di aggiungere), nulla si cancella. Senza sodium sul server: niente
 * sblocchi, e Controlla il server lo dice.
 *
 * Il giro quotidiano (includes/giro.php, licenze_giro) chiede al sito ufficiale la licenza aggiornata (rinnovi, sospensioni) con una
 * POST a <sito ufficiale>/api/licenze.php?azione=stato: {installazione_id, dominio, versione, licenza_id, licenza_codice_modificato}.
 * Solo se il sito ha una licenza, oppure se l'amministratore ha aperto "Acquista o rinnova" da meno di 30 giorni, oppure con
 * "Controlla adesso": un sito gratis non manda mai il suo dominio a nessuno. installazione_id qui è un numero casuale suo
 * (impostazione licenze_installazione), DIVERSO da quello del conteggio anonimo delle installazioni, che così resta anonimo.
 * Se il sito ufficiale non risponde, la licenza salvata resta valida fino alla scadenza più la tolleranza.
 *
 * I file delle licenze (questo, licenze-pubblica.txt e quelli che tools/cms-pacchetto.py elenca in LICENZE_FILE) li riscrive ogni
 * aggiornamento ufficiale se non sono identici all'originale (voce sempre_riscrivi del manifest), e il controllo dei file (includes/impronte.php) li
 * segnala se cambiano: il giro lo dice al sito ufficiale (licenza_codice_modificato), che lo mostra nel registro.
 *
 * 2.71.0 (capitolo 71): campi facoltativi prova, prova_fino, prova_blocchi (licenza di prova, tutta o solo alcuni blocchi sopra una
 * pagata: dopo prova_fino quei blocchi si tolgono da soli), omaggio (licenza regalata, scade 2099-12-31 = senza scadenza), tipo
 * (assente o "sito" per un sito; "hubble" per un account Hubble, che un sito rifiuta: la legge la console con licenze_leggi_hubble()).
 * Prova intera e omaggio non hanno tolleranza.
 *
 * API per chi la usa fuori da questo file (sempre con function_exists('licenze_ha') e la riserva "gratis"):
 *   licenze_ha(string $blocco): bool, licenze_blocchi(): array, licenze_stato(): array, licenze_limite(string $cosa): ?int.
 */

const LICENZE_BLOCCHI = ['pubblico', 'automazioni', 'squadra', 'vendite', 'white_label', 'tutto'];
const LICENZE_TUTTO = ['pubblico', 'automazioni', 'squadra', 'vendite']; // white_label NON è in tutto
const LICENZE_NOMI = [
    'pubblico' => 'Pubblico più grande', 'automazioni' => 'Automazioni', 'squadra' => 'Squadra commerciale',
    'vendite' => 'Vendite', 'white_label' => 'White label di plumeCMS', 'tutto' => 'Tutto insieme',
];
const LICENZE_PREFISSO = 'PLUMELIC1.';
const LICENZE_TOLLERANZA = 14;
const LICENZE_GRATIS_CONTATTI = 1000;
const LICENZE_GRATIS_AUTOMAZIONI = 1;
const LICENZE_GRATIS_COMMERCIALI = 1;
const LICENZE_SQUADRA_COMMERCIALI = 5;
const LICENZE_ATTESA = 2592000;      // 30 giorni: dopo "Acquista o rinnova" il giro chiede la licenza anche senza averne una
const LICENZE_MAX_TESTO = 8192;      // una licenza è molto più corta
const LICENZE_FILE_RISERVA = ['includes/licenze.php', 'includes/licenze-pubblica.txt'];
// 2.71.0: le licenze dell'account Hubble (lette solo dalla console con licenze_leggi_hubble), gli omaggi senza scadenza.
const LICENZE_BLOCCHI_HUBBLE = ['hubble_siti', 'hubble_marchio'];
const LICENZE_HUBBLE_GRATIS = 3;          // i siti gratis di un account Hubble
const LICENZE_OMAGGIO_SEMPRE = '2099-12-31'; // scadenza di un omaggio "senza scadenza"

/** La chiave pubblica (32 byte) da licenze-pubblica.txt, oppure null (segnaposto, file mancante, valore non valido). */
function licenze_chiave_pubblica(): ?string {
    static $k = false;
    if ($k !== false) return $k;
    $t = '';
    foreach (preg_split('/\r?\n/', (string)@file_get_contents(__DIR__ . '/licenze-pubblica.txt')) ?: [] as $r) {
        $r = trim($r);
        if ($r !== '' && $r[0] !== '#') { $t = $r; break; }
    }
    $b = base64_decode($t, true);
    return $k = ($b !== false && strlen($b) === 32 ? $b : null);
}

/** Il server sa verificare le firme? */
function licenze_sodium(): bool {
    return function_exists('sodium_crypto_sign_verify_detached');
}

function licenze_b64url_dec(string $s): ?string {
    if ($s === '' || !preg_match('/^[A-Za-z0-9_-]+$/', $s)) return null;
    $b = base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
    return $b === false ? null : $b;
}

/** Il dominio di questo sito come lo scrive una licenza: l'host di sito_url, minuscolo, senza www. */
function licenze_dominio_sito(): string {
    $u = function_exists('get_setting') ? (string)get_setting('sito_url', '') : '';
    if ($u === '' && function_exists('cms_url_sito')) $u = cms_url_sito();
    return licenze_dominio_pulito((string)parse_url($u, PHP_URL_HOST));
}

function licenze_dominio_pulito(string $h): string {
    $h = strtolower(trim($h));
    $h = rtrim($h, '.');
    return str_starts_with($h, 'www.') ? substr($h, 4) : $h;
}

/**
 * 2.71.0: la parte comune della lettura di una licenza (sito o account Hubble): forma, firma, formato, codice, date, stato, prova e
 * omaggio. ['ok' => bool, 'dati' => array|null, 'errore' => testo, 'testo' => licenza senza spazi]. Non guarda tipo, blocchi né
 * dominio o account: lo fanno licenze_leggi() e licenze_leggi_hubble().
 * Campi della 2.71.0 (facoltativi): prova (true: la licenza contiene blocchi di prova), prova_fino (AAAA-MM-GG, fine della prova),
 * prova_blocchi (i blocchi che finiscono con la prova; se manca e prova è true, tutta la licenza è di prova), omaggio (true: licenza
 * regalata da Danilo, scade 2099-12-31 = senza scadenza). Prova senza prova_blocchi e omaggio: tolleranza 0.
 */
function licenze_leggi_base(string $testo): array {
    $no = fn(string $e) => ['ok' => false, 'dati' => null, 'errore' => $e];
    $testo = (string)preg_replace('/\s+/', '', $testo);
    if ($testo === '') return $no('Il testo della licenza è vuoto.');
    if (strlen($testo) > LICENZE_MAX_TESTO || !str_starts_with($testo, LICENZE_PREFISSO)) return $no('Questo non è il testo di una licenza di plumeCMS: comincia con PLUMELIC1. Copialo di nuovo per intero dalla pagina dell\'acquisto o dall\'email.');
    $p = explode('.', substr($testo, strlen(LICENZE_PREFISSO)));
    if (count($p) !== 2) return $no('Il testo della licenza è incompleto: copialo di nuovo per intero, dal primo all\'ultimo carattere.');
    $json = licenze_b64url_dec($p[0]);
    $firma = licenze_b64url_dec($p[1]);
    if ($json === null || $firma === null || strlen($firma) !== 64) return $no('Il testo della licenza è rovinato: copialo di nuovo per intero, dal primo all\'ultimo carattere.');
    if (!licenze_sodium()) return $no('Su questo server manca l\'estensione PHP sodium, che serve a controllare le licenze: chiedi al tuo hosting di accenderla (in cPanel, "Seleziona versione PHP", scheda Estensioni).');
    $pk = licenze_chiave_pubblica();
    if ($pk === null) return $no('Questa copia di plumeCMS non ha ancora la chiave che controlla le licenze (file includes/licenze-pubblica.txt): arriva con un aggiornamento ufficiale.');
    $ok = false;
    try { $ok = sodium_crypto_sign_verify_detached($firma, $json, $pk); } catch (Throwable $e) { $ok = false; }
    if (!$ok) return $no('La firma della licenza non torna: il testo è stato cambiato, oppure non viene dal sito ufficiale di plumeCMS.');
    $d = json_decode($json, true);
    if (!is_array($d) || (int)($d['v'] ?? 0) !== 1) return $no('La licenza è di un formato che questa versione di plumeCMS non conosce: aggiorna plumeCMS e riprova.');
    if (!is_array($d['blocchi'] ?? null)) return $no('La licenza non dice quali blocchi sblocca.');
    foreach ($d['blocchi'] as $b) if (!is_string($b)) return $no('La licenza contiene un blocco che plumeCMS non conosce: non la accetto.');
    if (!is_string($d['id'] ?? null) || !preg_match('/^[A-Za-z0-9-]{4,40}$/', $d['id'])) return $no('Nella licenza mancano il dominio o il codice.');
    if (!is_string($d['scade'] ?? null) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $d['scade'])) return $no('Nella licenza manca la data di scadenza.');
    if (!is_string($d['emessa'] ?? null) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $d['emessa'])) return $no('Nella licenza manca la data di emissione.');
    if (isset($d['stato']) && !in_array($d['stato'], ['sospesa', 'revocata'], true)) return $no('La licenza ha uno stato che plumeCMS non conosce.');
    if (isset($d['tipo']) && !is_string($d['tipo'])) return $no('La licenza ha un tipo che plumeCMS non conosce.');
    $d['prova'] = !empty($d['prova']);
    $d['omaggio'] = !empty($d['omaggio']);
    if ($d['prova'] && (!is_string($d['prova_fino'] ?? null) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $d['prova_fino']))) return $no('Nella licenza di prova manca la data di fine della prova.');
    if (isset($d['prova_blocchi'])) {
        if (!is_array($d['prova_blocchi'])) return $no('La licenza contiene un blocco che plumeCMS non conosce: non la accetto.');
        foreach ($d['prova_blocchi'] as $b) if (!is_string($b) || !in_array($b, $d['blocchi'], true)) return $no('La licenza contiene un blocco che plumeCMS non conosce: non la accetto.');
        $d['prova_blocchi'] = array_values(array_unique($d['prova_blocchi']));
    } else {
        $d['prova_blocchi'] = [];
    }
    if (!$d['prova']) { $d['prova_blocchi'] = []; $d['prova_fino'] = ''; }
    $d['blocchi'] = array_values(array_unique($d['blocchi']));
    $d['tolleranza_giorni'] = max(0, min(60, (int)($d['tolleranza_giorni'] ?? LICENZE_TOLLERANZA)));
    if ($d['omaggio'] || ($d['prova'] && !$d['prova_blocchi'])) $d['tolleranza_giorni'] = 0;
    return ['ok' => true, 'dati' => $d, 'errore' => '', 'testo' => $testo];
}

/**
 * Legge e verifica la licenza di un sito (firma e forma, non il dominio). ['ok' => bool, 'dati' => array|null, 'errore' => testo].
 * Gli errori sono frasi per l'amministratore. 2.71.0: una licenza con un tipo diverso da "sito" (una licenza dell'account Hubble) si
 * rifiuta; quelle senza tipo (tutte quelle date fino alla 2.70.x) restano valide.
 */
function licenze_leggi(string $testo): array {
    $no = fn(string $e) => ['ok' => false, 'dati' => null, 'errore' => $e];
    $l = licenze_leggi_base($testo);
    if (!$l['ok']) return $l;
    $d = $l['dati'];
    if (isset($d['tipo']) && $d['tipo'] !== 'sito') return $no($d['tipo'] === 'hubble' ? 'Questa è la licenza di un account Hubble: vale nella console Hubble, non in un sito. Per questo sito serve una licenza del sito.' : 'La licenza ha un tipo che plumeCMS non conosce.');
    foreach ($d['blocchi'] as $b) if (!in_array($b, LICENZE_BLOCCHI, true)) return $no('La licenza contiene un blocco che plumeCMS non conosce: non la accetto.');
    if (!is_string($d['dominio'] ?? null) || $d['dominio'] === '') return $no('Nella licenza mancano il dominio o il codice.');
    $d['commerciali_extra'] = max(0, min(500, (int)($d['commerciali_extra'] ?? 0)));
    $d['dominio'] = licenze_dominio_pulito($d['dominio']);
    return ['ok' => true, 'dati' => $d, 'errore' => '', 'testo' => $l['testo']];
}

/** 2.71.0: i blocchi di una licenza ancora validi oggi, tolti quelli di prova dopo la fine della prova. */
function licenze_blocchi_validi(array $d, string $oggi): array {
    $b = $d['blocchi'];
    if (!empty($d['prova_blocchi']) && $oggi > (string)$d['prova_fino']) $b = array_values(array_diff($b, $d['prova_blocchi']));
    return $b;
}

/** Lo stato di una licenza già verificata, in una data (oggi se null). */
function licenze_valuta(?array $d, ?string $oggi = null, string $errore = ''): array {
    $oggi = $oggi ?? date('Y-m-d');
    $vuoto = ['stato' => 'nessuna', 'scade' => '', 'tolleranza_fino' => '', 'blocchi' => [], 'dominio' => licenze_dominio_sito(),
        'commerciali_max' => LICENZE_GRATIS_COMMERCIALI, 'commerciali_extra' => 0, 'id' => '', 'emessa' => '', 'sospesa' => false, 'errore' => $errore,
        'prova' => false, 'prova_fino' => '', 'omaggio' => false, 'senza_scadenza' => false];
    if (!$d) return $vuoto;
    $fino = date('Y-m-d', strtotime($d['scade'] . ' +' . (int)$d['tolleranza_giorni'] . ' days'));
    $r = ['stato' => 'attiva', 'scade' => $d['scade'], 'tolleranza_fino' => $fino, 'blocchi' => [], 'dominio' => $d['dominio'],
        'commerciali_max' => LICENZE_GRATIS_COMMERCIALI, 'commerciali_extra' => (int)$d['commerciali_extra'], 'id' => $d['id'], 'emessa' => $d['emessa'],
        'sospesa' => ($d['stato'] ?? '') === 'sospesa', 'errore' => $errore, 'blocchi_licenza' => $d['blocchi'],
        'prova' => !empty($d['prova']) && (empty($d['prova_blocchi']) || $oggi <= (string)$d['prova_fino']), 'prova_fino' => (string)($d['prova_fino'] ?? ''),
        'prova_tutta' => !empty($d['prova']) && empty($d['prova_blocchi']),
        'prova_blocchi' => (array)($d['prova_blocchi'] ?? []),
        'omaggio' => !empty($d['omaggio']), 'senza_scadenza' => !empty($d['omaggio']) && $d['scade'] >= LICENZE_OMAGGIO_SEMPRE];
    if (isset($d['stato'])) { $r['stato'] = 'revocata'; return $r; }
    if ($oggi > $fino) { $r['stato'] = 'scaduta'; $r['prova'] = false; return $r; }
    if ($oggi > $d['scade']) $r['stato'] = 'tolleranza';
    $b = licenze_blocchi_validi($d, $oggi);
    if (in_array('tutto', $b, true)) $b = array_merge($b, LICENZE_TUTTO);
    $r['blocchi'] = array_values(array_unique($b));
    if (in_array('squadra', $r['blocchi'], true)) $r['commerciali_max'] = LICENZE_SQUADRA_COMMERCIALI + (int)$d['commerciali_extra'];
    return $r;
}

/**
 * 2.71.0: legge e verifica una licenza dell'ACCOUNT HUBBLE, per la console (addon hubble). Manuale tecnico, capitolo 71.
 *   $testo   la licenza (PLUMELIC1...), come arriva da <sito ufficiale>/api/licenze.php?azione=hubble
 *   $account l'email dell'account del tecnico (si confronta minuscola, senza spazi intorno)
 *   $console l'host della console (per esempio hubble.plumecms.it; minuscolo, con la porta se c'è)
 * Ritorna ['ok' => bool, 'dati' => array|null, 'errore' => frase, 'testo' => licenza senza spazi, 'stato' => licenze_valuta_hubble()].
 * Rifiuta: forma o firma sbagliate, tipo diverso da "hubble", account o console diversi, blocchi diversi da hubble_siti e
 * hubble_marchio. Non fa query e non salva niente: il controllo anti replay (emessa non più vecchia di quella già salvata) e il
 * salvataggio li fa la console. Non lancia eccezioni.
 */
function licenze_leggi_hubble(string $testo, string $account, string $console): array {
    try {
        $l = licenze_leggi_base($testo);
        $no = fn(string $e) => ['ok' => false, 'dati' => null, 'errore' => $e, 'testo' => '', 'stato' => licenze_valuta_hubble(null, null, $e)];
        if (!$l['ok']) return $no($l['errore']);
        $d = $l['dati'];
        if (($d['tipo'] ?? '') !== 'hubble') return $no('Questa non è la licenza di un account Hubble: è quella di un sito.');
        if (!is_string($d['account'] ?? null) || !is_string($d['console'] ?? null)) return $no('Nella licenza mancano l\'account o la console.');
        $d['account'] = strtolower(trim($d['account']));
        $d['console'] = strtolower(trim($d['console']));
        if (!hash_equals(strtolower(trim($account)), $d['account'])) return $no('Questa licenza è per l\'account ' . $d['account'] . ', non per questo account.');
        if (!hash_equals(strtolower(trim($console)), $d['console'])) return $no('Questa licenza è per la console ' . $d['console'] . ', non per questa.');
        foreach ($d['blocchi'] as $b) if (!in_array($b, LICENZE_BLOCCHI_HUBBLE, true)) return $no('La licenza contiene un blocco che la console non conosce: non la accetto.');
        $d['siti_extra'] = max(0, min(100000, (int)($d['siti_extra'] ?? 0)));
        return ['ok' => true, 'dati' => $d, 'errore' => '', 'testo' => $l['testo'], 'stato' => licenze_valuta_hubble($d)];
    } catch (Throwable $e) {
        error_log('licenze, hubble: ' . $e->getMessage());
        return ['ok' => false, 'dati' => null, 'errore' => 'La licenza non si riesce a leggere.', 'testo' => '', 'stato' => licenze_valuta_hubble(null, null, 'errore')];
    }
}

/**
 * 2.71.0: lo stato di una licenza dell'account Hubble già verificata (licenze_leggi_hubble), in una data (oggi se null). Come
 * licenze_valuta(): attiva, tolleranza, scaduta, revocata (anche sospesa), nessuna. Più: siti_extra (solo con hubble_siti valido),
 * siti_consentiti (3 gratis + siti_extra; la console usa il massimo fra questo e il limite dato a mano), marchio (hubble_marchio
 * valido), prova, prova_fino, omaggio, senza_scadenza.
 */
function licenze_valuta_hubble(?array $d, ?string $oggi = null, string $errore = ''): array {
    $oggi = $oggi ?? date('Y-m-d');
    $r = ['stato' => 'nessuna', 'scade' => '', 'tolleranza_fino' => '', 'blocchi' => [], 'blocchi_licenza' => [], 'siti_extra' => 0,
        'siti_consentiti' => LICENZE_HUBBLE_GRATIS, 'marchio' => false, 'prova' => false, 'prova_fino' => '', 'omaggio' => false, 'senza_scadenza' => false,
        'sospesa' => false, 'id' => '', 'emessa' => '', 'account' => '', 'console' => '', 'errore' => $errore];
    if (!$d) return $r;
    $fino = date('Y-m-d', strtotime($d['scade'] . ' +' . (int)$d['tolleranza_giorni'] . ' days'));
    $r = array_merge($r, ['stato' => 'attiva', 'scade' => $d['scade'], 'tolleranza_fino' => $fino, 'blocchi_licenza' => $d['blocchi'],
        'prova' => !empty($d['prova']) && (empty($d['prova_blocchi']) || $oggi <= (string)$d['prova_fino']), 'prova_fino' => (string)($d['prova_fino'] ?? ''),
        'omaggio' => !empty($d['omaggio']), 'senza_scadenza' => !empty($d['omaggio']) && $d['scade'] >= LICENZE_OMAGGIO_SEMPRE,
        'sospesa' => ($d['stato'] ?? '') === 'sospesa', 'id' => $d['id'], 'emessa' => $d['emessa'], 'account' => (string)$d['account'], 'console' => (string)$d['console']]);
    if (isset($d['stato'])) { $r['stato'] = 'revocata'; return $r; }
    if ($oggi > $fino) { $r['stato'] = 'scaduta'; $r['prova'] = false; return $r; }
    if ($oggi > $d['scade']) $r['stato'] = 'tolleranza';
    $r['blocchi'] = licenze_blocchi_validi($d, $oggi);
    if (in_array('hubble_siti', $r['blocchi'], true)) $r['siti_extra'] = (int)$d['siti_extra'];
    $r['siti_consentiti'] = LICENZE_HUBBLE_GRATIS + $r['siti_extra'];
    $r['marchio'] = in_array('hubble_marchio', $r['blocchi'], true);
    return $r;
}

/**
 * Lo stato della licenza di questo sito: [stato => attiva|tolleranza|scaduta|nessuna|revocata, scade, tolleranza_fino, blocchi,
 * dominio, commerciali_max] più id, emessa, sospesa, errore. Calcolato una volta per richiesta. Non lancia eccezioni.
 */
function licenze_stato(bool $rifai = false): array {
    static $c = null;
    if ($c !== null && !$rifai) return $c;
    try {
        $t = function_exists('get_setting') ? (string)get_setting('licenza_firmata', '') : '';
        if ($t === '') return $c = licenze_valuta(null);
        if (!licenze_sodium()) return $c = licenze_valuta(null, null, 'sodium');
        $l = licenze_leggi($t);
        if (!$l['ok']) return $c = licenze_valuta(null, null, $l['errore']);
        if ($l['dati']['dominio'] !== licenze_dominio_sito()) return $c = licenze_valuta(null, null, 'La licenza è per ' . $l['dati']['dominio'] . ', ma questo sito è ' . licenze_dominio_sito() . '.');
        return $c = licenze_valuta($l['dati']);
    } catch (Throwable $e) {
        error_log('licenze: ' . $e->getMessage());
        return $c = licenze_valuta(null, null, 'errore');
    }
}

/** Le chiavi dei blocchi attivi (o in tolleranza); tutto comprende pubblico, automazioni, squadra e vendite. */
function licenze_blocchi(): array {
    return licenze_stato()['blocchi'];
}

/** Il blocco è attivo o in tolleranza? (white_label NON è in tutto) */
function licenze_ha(string $blocco): bool {
    return in_array($blocco, licenze_blocchi(), true);
}

/** Il limite di contatti, automazioni attive o commerciali; null = senza limite. */
function licenze_limite(string $cosa): ?int {
    switch ($cosa) {
        case 'contatti': return licenze_ha('pubblico') ? null : LICENZE_GRATIS_CONTATTI;
        case 'automazioni': return licenze_ha('automazioni') ? null : LICENZE_GRATIS_AUTOMAZIONI;
        case 'commerciali': return (int)licenze_stato()['commerciali_max'];
    }
    return null;
}

/** Lo stato detto in parole, per il pannello. */
function licenze_stato_testo(array $s): string {
    switch ($s['stato']) {
        case 'attiva':
            if (!empty($s['omaggio'])) return !empty($s['senza_scadenza']) ? 'Licenza omaggio' : 'Licenza omaggio fino al ' . licenze_data($s['scade']);
            if (!empty($s['prova_tutta'])) return 'Licenza di prova fino al ' . licenze_data($s['scade']);
            return 'Attiva' . (!empty($s['prova']) && $s['prova_fino'] !== '' ? ', con una prova fino al ' . licenze_data($s['prova_fino']) : '');
        case 'tolleranza': return 'In tolleranza: scaduta il ' . licenze_data($s['scade']) . ', i blocchi restano fino al ' . licenze_data($s['tolleranza_fino']);
        case 'scaduta': return !empty($s['prova_tutta']) ? 'Prova finita' : (!empty($s['omaggio']) ? 'Omaggio finito' : 'Scaduta');
        case 'revocata': return !empty($s['sospesa']) ? 'Sospesa' : 'Revocata';
    }
    return 'Nessuna licenza: plumeCMS gratis';
}

function licenze_data(string $d): string {
    $t = $d !== '' ? strtotime($d) : false;
    return $t ? date('d/m/Y', $t) : '';
}

/**
 * Salva una licenza (incollata o arrivata dal giro). Ritorna una frase; RuntimeException con il motivo se non va.
 * $daGiro: una licenza uguale o più vecchia di quella che c'è si ignora in silenzio invece di dare errore.
 */
function licenze_salva(string $testo, string $origine = 'pannello', bool $daGiro = false): string {
    if (!licenze_sodium()) throw new RuntimeException('Su questo server manca l\'estensione PHP sodium, che serve a controllare le licenze: chiedi al tuo hosting di accenderla (in cPanel, "Seleziona versione PHP", scheda Estensioni), poi riprova.');
    $l = licenze_leggi($testo);
    if (!$l['ok']) throw new RuntimeException($l['errore']);
    $d = $l['dati'];
    $mio = licenze_dominio_sito();
    if ($d['dominio'] !== $mio) throw new RuntimeException('Questa licenza è per il sito ' . $d['dominio'] . ', ma questo sito è ' . $mio . '. Ogni licenza vale per un sito solo: per spostarla su un altro dominio scrivi al sito ufficiale di plumeCMS.');
    // Niente ritorni indietro: una licenza emessa prima di quella già accettata non si rimette (anti replay).
    $max = (string)get_setting('licenza_emessa_max', '');
    $attuale = licenze_leggi((string)get_setting('licenza_firmata', ''));
    if ($attuale['ok'] && $attuale['dati']['emessa'] > $max) $max = $attuale['dati']['emessa'];
    if ($max !== '' && $d['emessa'] < $max) {
        if ($daGiro) return 'licenza più vecchia di quella che c\'è: lasciata com\'era';
        throw new RuntimeException('Questa licenza è più vecchia di quella già attiva su questo sito (emessa il ' . licenze_data(substr($d['emessa'], 0, 10)) . '): non la rimetto. Se pensi che sia un errore, premi "Controlla adesso".');
    }
    if ($attuale['ok'] && $attuale['testo'] === $l['testo']) return 'la licenza è già questa';
    save_setting('licenza_firmata', $l['testo']);
    save_setting('licenza_emessa_max', $d['emessa']);
    $s = licenze_stato(true);
    if (function_exists('sicurezza_log')) { try { sicurezza_log('licenza', '', 0, 'licenza ' . $d['id'] . ' salvata (' . $origine . '): ' . licenze_stato_testo($s)); } catch (Throwable $e) {} }
    $fino = $s['scade'] !== '' && $s['stato'] === 'attiva' && empty($s['omaggio']) && empty($s['prova_tutta']) ? ', fino al ' . licenze_data($s['scade']) : '';
    return 'Licenza salvata: ' . licenze_stato_testo($s) . $fino . '.';
}

/** Un numero casuale per le richieste delle licenze (diverso da installazione_id del conteggio anonimo). */
function licenze_installazione(): string {
    $i = (string)get_setting('licenze_installazione', '');
    if (!preg_match('/^[0-9a-f]{32}$/D', $i)) { $i = bin2hex(random_bytes(16)); save_setting('licenze_installazione', $i); }
    return $i;
}

/** I file delle licenze, come li elenca includes/impronte.json (scritto da tools/cms-pacchetto.py, LICENZE_FILE). */
function licenze_file(): array {
    $j = json_decode((string)@file_get_contents(__DIR__ . '/impronte.json'), true);
    $l = is_array($j) && is_array($j['licenze'] ?? null) ? array_values(array_filter($j['licenze'], 'is_string')) : [];
    return $l ?: LICENZE_FILE_RISERVA;
}

/** Il codice delle licenze è stato cambiato? (dall'ultimo controllo dei file, includes/impronte.php) */
function licenze_codice_modificato(?array $r = null): bool {
    if ($r === null) {
        if (!function_exists('impronte_ultimo')) { if (!is_file(__DIR__ . '/impronte.php')) return false; require_once __DIR__ . '/impronte.php'; }
        $r = impronte_ultimo();
    }
    if (!$r || !empty($r['senza_impronte'])) return false;
    $f = licenze_file();
    return (bool)array_intersect($f, array_merge((array)($r['cambiati'] ?? []), (array)($r['mancanti'] ?? [])));
}

/** L'indirizzo del sito ufficiale (senza barra finale): VERSIONE_SITO_UFFICIALE, o CMS_AGGIORNAMENTI_URL nelle prove. */
function licenze_sito_ufficiale(): string {
    require_once __DIR__ . '/versione-nuova.php';
    return versione_sito();
}

/** Dove si compra o si rinnova, con il dominio di questo sito già scritto. */
function licenze_url_acquisto(): string {
    return licenze_sito_ufficiale() . '/licenze/acquista/?dominio=' . rawurlencode(licenze_dominio_sito());
}

/** 2.71.0: dove si chiede una licenza di prova, con il dominio di questo sito (e il blocco, se c'è) già scritti. */
function licenze_url_prova(string $blocco = ''): string {
    $u = licenze_sito_ufficiale() . '/licenze/prova/?dominio=' . rawurlencode(licenze_dominio_sito());
    if (in_array($blocco, LICENZE_BLOCCHI, true)) $u .= '&blocco=' . rawurlencode($blocco);
    return $u;
}

/**
 * Una POST JSON verso il sito ufficiale: stessi vincoli di versione_http (https, o http con la costante delle prove; niente rimandi;
 * certificato verificato; risposta al massimo 64 KB). Ritorna il JSON decodificato; RuntimeException se va male.
 */
function licenze_post(string $url, array $corpo, int $timeout = 8): array {
    if (function_exists('cms_demo') && cms_demo()) throw new RuntimeException('nella demo le chiamate verso servizi esterni sono spente: nel tuo sito funziona.'); // 3.16.0
    require_once __DIR__ . '/versione-nuova.php';
    if (!versione_url_ok($url)) throw new RuntimeException('indirizzo non ammesso (serve https)');
    $json = json_encode($corpo, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $ua = 'User-Agent: ' . CMS_NOME . '/' . cms_versione();
    $testo = ''; $codice = 0;
    if (function_exists('curl_init') && !defined('CMS_VERSIONE_SENZA_CURL')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $json, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_PROXY => '', CURLOPT_CONNECTTIMEOUT => min($timeout, 6),
            CURLOPT_TIMEOUT => $timeout, CURLOPT_MAXFILESIZE => 65536,
            CURLOPT_HTTPHEADER => [$ua, 'Content-Type: application/json', 'Accept: application/json', 'Connection: close']]);
        $testo = (string)curl_exec($ch);
        $errno = curl_errno($ch);
        $err = curl_error($ch);
        $codice = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($errno) throw new RuntimeException('il sito ufficiale non risponde (' . $err . ')');
    } elseif (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'timeout' => $timeout, 'follow_location' => 0, 'max_redirects' => 0, 'ignore_errors' => true,
            'header' => $ua . "\r\nContent-Type: application/json\r\nAccept: application/json\r\nConnection: close\r\n", 'content' => $json],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $h = @fopen($url, 'rb', false, $ctx);
        if (!$h) throw new RuntimeException('il sito ufficiale non risponde');
        foreach ((array)(stream_get_meta_data($h)['wrapper_data'] ?? []) as $r) if (preg_match('~^HTTP/\S+\s+(\d{3})~', (string)$r, $m)) $codice = (int)$m[1];
        $testo = (string)stream_get_contents($h, 65537);
        fclose($h);
    } else {
        throw new RuntimeException('sul server mancano curl e allow_url_fopen');
    }
    if (strlen($testo) > 65536) throw new RuntimeException('risposta troppo grande');
    if ($codice >= 300 && $codice < 400) throw new RuntimeException('il sito ufficiale ha risposto con un rimando (' . $codice . '): per sicurezza non si segue');
    $j = json_decode($testo, true);
    if (!is_array($j)) throw new RuntimeException('il sito ufficiale ha risposto ' . $codice . ' senza una risposta valida');
    if ($codice !== 200) throw new RuntimeException('il sito ufficiale ha risposto ' . $codice . (is_string($j['errore'] ?? null) ? ' (' . mb_substr($j['errore'], 0, 200) . ')' : ''));
    return $j;
}

/**
 * Chiede al sito ufficiale la licenza aggiornata e la salva se è firmata bene. Ritorna una riga che dice cosa è successo e salva
 * l'esito nell'impostazione licenze_controllo (quando, esito ok|errore, testo, stato_remoto).
 */
function licenze_chiedi(string $da = 'pannello'): string {
    $esito = ['quando' => time(), 'da' => $da, 'esito' => 'errore', 'testo' => '', 'stato_remoto' => ''];
    try {
        $s = licenze_stato();
        $j = licenze_post(licenze_sito_ufficiale() . '/api/licenze.php?azione=stato', [
            'installazione_id' => licenze_installazione(),
            'dominio' => licenze_dominio_sito(),
            'versione' => cms_versione(),
            'licenza_id' => (string)$s['id'],
            'licenza_codice_modificato' => licenze_codice_modificato(),
        ]);
        $esito['stato_remoto'] = is_string($j['stato'] ?? null) ? mb_substr($j['stato'], 0, 20) : '';
        $lic = is_string($j['licenza'] ?? null) ? $j['licenza'] : '';
        if ($lic !== '') {
            try { $esito['testo'] = licenze_salva($lic, 'sito ufficiale', true); $esito['esito'] = 'ok'; }
            catch (RuntimeException $e) { $esito['testo'] = 'la licenza arrivata non è valida: ' . $e->getMessage(); }
        } else {
            $esito['esito'] = 'ok';
            $esito['testo'] = $s['stato'] === 'nessuna' ? 'nessuna licenza per ' . licenze_dominio_sito() . ' sul sito ufficiale' : 'nessuna novità dal sito ufficiale';
        }
    } catch (Throwable $e) {
        $esito['testo'] = 'controllo non riuscito: ' . $e->getMessage() . '. La licenza salvata resta valida fino alla scadenza più ' . LICENZE_TOLLERANZA . ' giorni.';
    }
    try { save_setting('licenze_controllo', json_encode($esito, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); } catch (Throwable $e) {}
    return $esito['testo'];
}

/** L'ultimo controllo con il sito ufficiale, o null. */
function licenze_ultimo_controllo(): ?array {
    $j = json_decode((string)get_setting('licenze_controllo', ''), true);
    return is_array($j) && isset($j['quando']) ? $j : null;
}

/** Il pezzo del giro quotidiano (includes/giro.php). '' se non c'era niente da chiedere. */
function licenze_giro(string $da): string {
    $s = licenze_stato();
    $attesa = (int)get_setting('licenze_attesa', '0') > time() - LICENZE_ATTESA;
    if ($s['id'] === '' && !$attesa && (string)get_setting('licenza_firmata', '') === '') return '';
    return licenze_chiedi('giro (' . $da . ')');
}
