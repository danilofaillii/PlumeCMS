<?php
/**
 * Hubble, la console (2.53.0): il riepilogo dei siti e l'aggiornamento in blocco. Manuale tecnico 59.18-59.20.
 *
 * Richieste di Danilo (1 dicembre 2026): "una volta che il tecnico è entrato, voglio che ci sia una dashboard riepilogativa, con grafici,
 * non l'elenco dei siti" e "filtrare per aggiornamenti o problemi e poi selezionarli per lanciare l'aggiornamento ai selezionati o a tutti,
 * senza dover entrare in ognuno".
 *
 * Il riepilogo (hc_riepilogo()) legge solo quello che la console ha già: le righe di hc_siti, hc_problemi() (l'unica fonte dei semafori)
 * e hc_online_giorni. I siti oltre il limite (hc_sito_ridotto(), 2.46.0) restano fuori dai numeri e dai grafici: si contano a parte.
 *
 * L'aggiornamento in blocco (un "lancio") usa il comando "aggiorna" che esiste già (hc_comando(), protocollo HUBBLE1 punto 5): nessun
 * canale nuovo verso i siti. Il tecnico conferma, la console scrive il lancio e una riga per sito (stato 'coda'), poi i giri mandano i
 * comandi a pochi alla volta (al massimo HC_COMANDI_MINUTO al minuto per account): dalla pagina aperta (la richiesta dello stato) e dal
 * giro frequente della console (cron_spesso), quindi la coda va avanti anche con la pagina chiusa. L'esito lo dice il sito con il rapporto
 * che segue il comando (hc_comandi.esito), e il lancio lo legge da lì.
 *
 * Tabelle (in hc_tabelle()):
 *   hc_lanci        un lancio: chi (account), quando, modo ('selezionati' o 'tutti'), quanti siti, i siti esclusi con il motivo (JSON)
 *   hc_lancio_siti  una riga per sito: stato, comando mandato, versioni prima, di arrivo e dopo, motivo in parole, tentativi
 * Stati di una riga: coda (aspetta il giro), inviato (il sito ha ricevuto il comando), attesa (il sito non ha risposto alla chiamata
 * diretta: il comando resta in attesa e arriva con il prossimo rapporto), fatto, fallito, rifiutato (il sito o la console hanno detto di no,
 * per esempio "nessuna versione nuova" o "comando già in attesa").
 */
require_once __DIR__ . '/console.php';

const HC_COMANDI_MINUTO = 10;      // comandi "aggiorna" mandati al minuto per account, nei lanci
const HC_LANCI_ORA = 20;           // lanci in un'ora per account
const HC_LANCIO_MAX = 500;         // siti in un lancio (quanto i siti consentiti più alti)
const HC_TENTATIVI_LANCIO = 5;     // "Riprova i falliti" al massimo cinque volte per sito
const HC_STATI_LANCIO = [
    'coda' => ['In coda', 'neutro'], 'inviato' => ['In corso', 'neutro'], 'attesa' => ['Non raggiungibile adesso', 'attenzione'],
    'fatto' => ['Fatto', 'ok'], 'fallito' => ['Fallito', 'errore'], 'rifiutato' => ['Rifiutato', 'attenzione'],
    'finestra' => ['In attesa della finestra', 'neutro'], // 2.62.0: fuori dalla finestra di manutenzione del sito, parte quando si apre
];
const HC_FORZA_DA = '2.53.1';      // 2.53.1: i siti che conoscono "forza" (Aggiorna comunque); quelli prima rifiutano come sempre
const HC_FILTRI = ['tutti' => 'Tutti', 'aggiornare' => 'Con un aggiornamento', 'problemi' => 'Con problemi', 'rossi' => 'Da sistemare', 'gialli' => 'Da migliorare', 'giu' => 'Non raggiungibili',
    'pulire' => 'Da pulire', // 2.59.0: "Da pulire" = oltre HC_SOGLIA_PULIRE liberabili con la pulizia sicura
    'senza_copia' => 'Senza copia da 14 giorni', // 2.60.0: i siti che dicono di non avere una copia da HC_GIORNI_COPIA giorni (o nessuna)
    'moduli' => 'Con moduli suoi']; // 3.11.0: i siti che dicono di avere moduli personalizzati (rapporto dalla 3.11.0)

// ------------------------------------------------------------ Lo stato di un sito, in breve

// hc_da_aggiornare() (la versione da installare) sta in console.php dalla 2.53.1, accanto a hc_problemi().

/**
 * Il sito in breve, per il riepilogo e per i filtri: livello ('errore', 'attenzione', 'ok', 'attesa' = ancora nessun rapporto e nessun
 * problema), i problemi, la versione da installare, giù, i giorni del certificato (null se non letto).
 */
function hc_breve(array $s): array {
    // 3.4.0: un rapporto salvato a metà (campi mancanti) non deve fermare l'elenco e il Riepilogo, che dalla 3.4.0 stanno in ogni pagina
    // del modo Sito: il sito esce giallo con "Rapporto non leggibile" e l'errore va nel log.
    try { $pb = hc_problemi($s); }
    catch (Throwable $e) {
        error_log('hubble: rapporto non leggibile per il sito ' . (int)($s['id'] ?? 0) . ': ' . $e->getMessage());
        $pb = [['cat' => 'rapporto', 'liv' => 'attenzione', 'breve' => 'Rapporto non leggibile', 'titolo' => 'L\'ultimo rapporto del sito non si legge per intero.', 'cosa' => 'Premi "Chiedi il rapporto adesso" nella scheda del sito: il rapporto nuovo prende il suo posto.', 'file' => []]];
    }
    $liv = hc_livello($pb);
    if ($liv === 'ok' && !hc_rapporto($s)) $liv = 'attesa';
    $cert = null;
    if ($s['cert_controllato'] !== null && $s['cert_scade'] !== null) $cert = (int)floor(((int)strtotime((string)$s['cert_scade']) - time()) / 86400);
    return ['liv' => $liv, 'pb' => $pb, 'agg' => hc_da_aggiornare($s), 'giu' => $s['online'] !== null && (int)$s['online'] === 0, 'cert' => $cert,
        'spazio' => hc_spazio($s), 'libera' => hc_liberabile($s), // 2.59.0
        'copia' => hc_copia_giorni($s), // 2.60.0: null = il sito non lo dice
        'moduli' => function_exists('hc_moduli_quanti') ? hc_moduli_quanti($s) : 0, // 3.11.0: 0 anche per i siti che non lo dicono
        'dom' => !empty($s['dominio_scade']) ? (int)floor(((int)strtotime((string)$s['dominio_scade']) - time()) / 86400) : null,
        'cert_male' => $s['cert_controllato'] !== null && ($s['cert_scade'] === null ? (string)$s['cert_motivo'] !== 'il sito non usa https' : !(int)$s['cert_valido'])];
}

/** Il sito passa il filtro? I siti ridotti passano solo "tutti". */
function hc_filtro_passa(string $f, array $s, ?array $b): bool {
    if ($f === 'tutti') return true;
    if ($b === null) return false;
    return match ($f) {
        'aggiornare' => $b['agg'] !== '',
        'problemi' => in_array($b['liv'], ['errore', 'attenzione'], true),
        'rossi' => $b['liv'] === 'errore',
        'gialli' => $b['liv'] === 'attenzione',
        'verdi' => $b['liv'] === 'ok', // 3.4.0: la tessera "A posto" di Insieme (non fra i filtri in vista)
        'giu' => $b['giu'],
        'pulire' => $b['libera'] >= HC_SOGLIA_PULIRE,
        'senza_copia' => $b['copia'] !== null && $b['copia'] >= HC_GIORNI_COPIA,
        'moduli' => ($b['moduli'] ?? 0) > 0,
        default => false,
    };
}

/** Il filtro dell'indirizzo: solo i nomi conosciuti, altrimenti "tutti". */
function hc_filtro(mixed $f): string {
    return is_string($f) && (isset(HC_FILTRI[$f]) || $f === 'verdi') ? $f : 'tutti';
}

/** La parola cercata: testo pulito, al massimo 80 caratteri. */
function hc_cerca(mixed $q): string {
    return is_string($q) ? hc_testo($q, 80) : '';
}

function hc_cerca_passa(string $q, array $s): bool {
    if ($q === '') return true;
    $q = mb_strtolower($q);
    return str_contains(mb_strtolower((string)$s['nome']), $q) || str_contains(mb_strtolower((string)$s['sito_url']), $q);
}

// ------------------------------------------------------------ Il riepilogo

/**
 * I numeri del riepilogo per un account, sui siti che vede (i suoi e quelli in sola lettura) esclusi quelli oltre il limite.
 * Ritorna: siti (le righe complete con 'breve'), ridotti (quanti, e quanti suoi), numeri, versioni, categorie, certificati, online (30
 * giorni), dafare.
 */
function hc_riepilogo(array $a, int $e = 0): array {
    $tutti = hc_siti_di($a);
    // 2.62.0: con un'etichetta (?e=N, solo il tecnico e solo le sue) i numeri si contano sui siti di quel gruppo.
    $gruppo = null;
    if ($e > 0 && ($a['ruolo'] ?? '') === 'tecnico') {
        $gruppo = hc_siti_con_etichetta((int)$a['id'], $e);
        $tutti = array_values(array_filter($tutti, fn($s) => $s['ruolo_qui'] === 'proprietario' && in_array((int)$s['id'], $gruppo, true)));
    }
    $siti = []; $ridotti = 0; $ridottiMiei = 0;
    foreach ($tutti as $s) {
        if (hc_sito_ridotto($s)) { $ridotti++; if ($s['ruolo_qui'] === 'proprietario') $ridottiMiei++; continue; }
        $s['breve'] = hc_breve($s);
        $siti[] = $s;
    }
    $n = ['siti' => count($siti), 'errore' => 0, 'attenzione' => 0, 'ok' => 0, 'attesa' => 0, 'aggiornare' => 0, 'giu' => 0, 'cert30' => 0,
        'liberabile' => 0, 'pulire' => 0, 'con_spazio' => 0, 'db' => 0, 'file' => 0, // 2.59.0: lo spazio, sommato sui siti che lo dicono
        'con_copie' => 0, 'senza_copia' => 0, 'dom30' => 0]; // 2.60.0: le copie (sui siti che le dicono) e i domini entro 30 giorni
    $versioni = []; $cat = []; $cert = ['male' => 0, 'scaduti' => 0, 'g7' => 0, 'g30' => 0, 'g90' => 0, 'oltre' => 0, 'ignoto' => 0];
    foreach (HC_CATEGORIE as $k => $nome) $cat[$k] = ['nome' => $nome, 'errore' => 0, 'attenzione' => 0];
    foreach ($siti as $s) {
        $b = $s['breve'];
        $n[$b['liv']]++;
        if ($b['agg'] !== '') $n['aggiornare']++;
        if ($b['giu']) $n['giu']++;
        if ($b['cert'] !== null && $b['cert'] <= 30) $n['cert30']++;
        if ($b['spazio']) {
            $n['con_spazio']++;
            $n['liberabile'] += $b['libera'];
            $n['db'] += (int)$b['spazio']['db_byte'];
            $n['file'] += array_sum(array_map('intval', (array)$b['spazio']['file']));
            if ($b['libera'] >= HC_SOGLIA_PULIRE) $n['pulire']++;
        }
        if ($b['copia'] !== null) { $n['con_copie']++; if ($b['copia'] >= HC_GIORNI_COPIA) $n['senza_copia']++; }
        if ($b['dom'] !== null && $b['dom'] <= 30) $n['dom30']++;
        $v = (string)$s['versione'] !== '' ? (string)$s['versione'] : 'non nota';
        $versioni[$v] = ($versioni[$v] ?? 0) + 1;
        // Un sito conta una volta per categoria, al livello più grave delle sue voci in quella categoria.
        $visti = [];
        foreach ($b['pb'] as $p) {
            if (isset($visti[$p['cat']])) continue;
            $visti[$p['cat']] = 1;
            $cat[$p['cat']][$p['liv']]++;
        }
        if ($b['cert_male']) $cert['male']++;
        elseif ($b['cert'] === null) $cert['ignoto']++;
        elseif ($b['cert'] < 0) $cert['scaduti']++;
        elseif ($b['cert'] <= 7) $cert['g7']++;
        elseif ($b['cert'] <= 30) $cert['g30']++;
        elseif ($b['cert'] <= 90) $cert['g90']++;
        else $cert['oltre']++;
    }
    uksort($versioni, fn($x, $y) => $x === 'non nota' ? 1 : ($y === 'non nota' ? -1 : version_compare($y, $x)));
    // Da fare adesso: giù, poi da sistemare, poi certificato entro 30 giorni; dentro, prima chi ha più voci rosse.
    $peso = function (array $s): array {
        $b = $s['breve'];
        $rossi = count(array_filter($b['pb'], fn($p) => $p['liv'] === 'errore'));
        return [$b['giu'] ? 0 : ($b['liv'] === 'errore' ? 1 : 2), -$rossi, $b['cert'] ?? 9999, mb_strtolower((string)$s['nome'])];
    };
    $dafare = array_values(array_filter($siti, fn($s) => $s['breve']['giu'] || $s['breve']['liv'] === 'errore' || ($s['breve']['cert'] !== null && $s['breve']['cert'] <= 30)));
    usort($dafare, fn($x, $y) => $peso($x) <=> $peso($y));
    return ['siti' => $siti, 'ridotti' => $ridotti, 'ridotti_miei' => $ridottiMiei, 'numeri' => $n, 'versioni' => $versioni, 'categorie' => $cat,
        'certificati' => $cert, 'online' => hc_online_30(array_map(fn($s) => (int)$s['id'], $siti)), 'dafare' => $dafare,
        // 2.62.0: i promemoria arrivati dei siti del tecnico (del gruppo, se c'è il filtro); il cliente non li vede mai.
        'promemoria' => ($a['ruolo'] ?? '') === 'tecnico' ? hc_promemoria_arrivati($a, $gruppo) : []];
}

/** La disponibilità degli ultimi 30 giorni, sommando i controlli di tutti i siti: [giorno => [controlli, su]], dal più vecchio. */
function hc_online_30(array $ids): array {
    $giorni = [];
    for ($i = 29; $i >= 0; $i--) $giorni[date('Y-m-d', strtotime("-$i days"))] = [0, 0];
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) return $giorni;
    foreach (array_chunk($ids, 500) as $pezzo) {
        $st = db()->prepare('SELECT giorno, SUM(controlli) AS c, SUM(su) AS s FROM ' . tbl('hc_online_giorni') . ' WHERE sito IN (' . implode(',', array_fill(0, count($pezzo), '?')) . ') AND giorno >= ? GROUP BY giorno');
        $st->execute(array_merge($pezzo, [array_key_first($giorni)]));
        foreach ($st->fetchAll() as $r) {
            $g = (string)$r['giorno'];
            if (!isset($giorni[$g])) continue;
            $giorni[$g][0] += (int)$r['c'];
            $giorni[$g][1] += (int)$r['s'];
        }
    }
    return $giorni;
}

// ------------------------------------------------------------ I lanci: creare

/** Il lancio di un account, oppure null (anche se è di un altro). */
function hc_lancio(array $a, int $id): ?array {
    hc_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('hc_lanci') . ' WHERE id = ? AND account_id = ?');
    $st->execute([$id, (int)$a['id']]);
    return $st->fetch() ?: null;
}

/** Le righe di un lancio, nell'ordine in cui sono state accodate (2.59.0: con 'tipo_lancio', aggiorna o pulisci). */
function hc_lancio_righe(int $lancio): array {
    $st = db()->prepare('SELECT r.*, l.tipo AS tipo_lancio FROM ' . tbl('hc_lancio_siti') . ' r JOIN ' . tbl('hc_lanci') . ' l ON l.id = r.lancio WHERE r.lancio = ? ORDER BY r.id');
    $st->execute([$lancio]);
    return $st->fetchAll();
}

/**
 * Prepara un lancio senza scriverlo: i siti che si aggiornano e quelli esclusi, con il motivo. $modo 'selezionati' (con $scelti, gli
 * sito_id) o 'tutti' (i siti del tecnico con un aggiornamento). Solo i siti di cui il tecnico è proprietario e dentro il limite.
 * Ritorna ['siti' => [[riga hc_siti + 'arrivo']], 'esclusi' => [[nome, motivo]]].
 */
function hc_lancio_prepara(array $a, string $modo, array $scelti, bool $forza = false, string $tipo = 'aggiorna'): array {
    if (($a['ruolo'] ?? '') !== 'tecnico') throw new RuntimeException('Solo il tecnico che segue i siti li aggiorna: chi li vede in sola lettura non ha questo pulsante.');
    if ($tipo === 'pulisci') return hc_pulizia_prepara($a, $modo, $scelti);
    if ($tipo === 'copia') return hc_pulizia_prepara($a, $modo, $scelti, 'copia'); // 2.60.0: le copie, con le stesse regole della pulizia
    $miei = [];
    foreach (hc_siti_di($a) as $s) if ($s['ruolo_qui'] === 'proprietario') $miei[(string)$s['sito_id']] = $s;
    $vai = []; $esclusi = [];
    if ($modo === 'tutti') {
        foreach ($miei as $s) if (!hc_sito_ridotto($s) && hc_da_aggiornare($s) !== '') $vai[(string)$s['sito_id']] = $s;
    } elseif ($modo === 'selezionati') {
        $ignoti = 0;
        foreach (array_slice($scelti, 0, HC_LANCIO_MAX + 50) as $id) {
            $id = is_string($id) ? $id : '';
            if (!preg_match('/^[a-f0-9]{32}$/', $id) || !isset($miei[$id])) { $ignoti++; continue; }
            $s = $miei[$id];
            if (hc_sito_ridotto($s)) { $esclusi[] = [(string)$s['nome'], 'oltre i siti consentiti al tuo account: chiedi il rinnovo per aggiornarlo da qui']; continue; }
            // 2.53.1: con l'ultima versione ufficiale nota, un sito che ce l'ha già non si aggiorna (il sito rifiuterebbe).
            $u = hc_ultima_ufficiale()['versione'];
            $v = hc_versione_sito($s);
            if ($u !== '' && hc_rapporto($s) && hc_versione_valida($v) && hc_da_aggiornare($s) === '') { $esclusi[] = [(string)$s['nome'], 'già aggiornato alla ' . $v]; continue; }
            $vai[$id] = $s;
        }
        if ($ignoti) $esclusi[] = [$ignoti === 1 ? '1 sito' : $ignoti . ' siti', 'non fra i siti che segui (scollegati nel frattempo, oppure non tuoi)'];
    } else throw new RuntimeException('Richiesta non valida.');
    if (count($vai) > HC_LANCIO_MAX) throw new RuntimeException('Al massimo ' . HC_LANCIO_MAX . ' siti per volta.');
    // Niente doppioni: un sito già in coda o in corso in un altro lancio resta lì.
    if ($vai) {
        $ids = array_map(fn($s) => (int)$s['id'], $vai);
        $st = db()->prepare('SELECT DISTINCT sito FROM ' . tbl('hc_lancio_siti') . ' WHERE stato IN (\'coda\', \'inviato\', \'finestra\') AND sito IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
        $st->execute(array_values($ids));
        $gia = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        foreach ($vai as $k => $s) if (in_array((int)$s['id'], $gia, true)) { $esclusi[] = [(string)$s['nome'], 'è già in un aggiornamento in corso']; unset($vai[$k]); }
    }
    // 2.53.1: forzare chiede un sito che conosce "forza": quelli prima della 2.53.1 rifiuterebbero come prima.
    if ($forza) foreach ($vai as $k => $s) {
        $v = hc_versione_sito($s);
        if (hc_versione_valida($v) && version_compare($v, HC_FORZA_DA, '<')) { $esclusi[] = [(string)$s['nome'], hc_troppo_vecchio($v)]; unset($vai[$k]); }
    }
    $out = [];
    $u = hc_ultima_ufficiale()['versione'];
    foreach ($vai as $s) {
        $s['arrivo'] = hc_da_aggiornare($s);
        if ($s['arrivo'] === '' && $u !== '' && !hc_versione_valida(hc_versione_sito($s))) $s['arrivo'] = $u; // versione non nota: arriva all'ultima
        $out[] = $s;
    }
    usort($out, fn($x, $y) => strcasecmp((string)$x['nome'], (string)$y['nome']));
    return ['siti' => $out, 'esclusi' => $esclusi];
}

/** 2.59.0: prepara un lancio di pulizia (2.60.0: o di copie, $tipo 'copia'): solo i siti selezionati, del tecnico, dentro il limite, che la sanno fare. */
function hc_pulizia_prepara(array $a, string $modo, array $scelti, string $tipo = 'pulisci'): array {
    $copia = $tipo === 'copia';
    if ($modo !== 'selezionati') throw new RuntimeException('Richiesta non valida.');
    $miei = [];
    foreach (hc_siti_di($a) as $s) if ($s['ruolo_qui'] === 'proprietario') $miei[(string)$s['sito_id']] = $s;
    $vai = []; $esclusi = []; $ignoti = 0;
    foreach (array_slice($scelti, 0, HC_LANCIO_MAX + 50) as $id) {
        $id = is_string($id) ? $id : '';
        if (!preg_match('/^[a-f0-9]{32}$/', $id) || !isset($miei[$id])) { $ignoti++; continue; }
        $s = $miei[$id];
        if (hc_sito_ridotto($s)) { $esclusi[] = [(string)$s['nome'], 'oltre i siti consentiti al tuo account: chiedi il rinnovo per ' . ($copia ? 'fargli una copia' : 'pulirlo') . ' da qui']; continue; }
        $m = $copia ? hc_copia_no($s) : hc_pulisci_no($s);
        if ($m !== '') { $esclusi[] = [(string)$s['nome'], $m]; continue; }
        $vai[$id] = $s;
    }
    if ($ignoti) $esclusi[] = [$ignoti === 1 ? '1 sito' : $ignoti . ' siti', 'non fra i siti che segui (scollegati nel frattempo, oppure non tuoi)'];
    if (count($vai) > HC_LANCIO_MAX) throw new RuntimeException('Al massimo ' . HC_LANCIO_MAX . ' siti per volta.');
    if ($vai) {
        $ids = array_map(fn($s) => (int)$s['id'], $vai);
        $st = db()->prepare('SELECT DISTINCT sito FROM ' . tbl('hc_lancio_siti') . ' WHERE stato IN (\'coda\', \'inviato\', \'finestra\') AND sito IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
        $st->execute(array_values($ids));
        $gia = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        foreach ($vai as $k => $s) if (in_array((int)$s['id'], $gia, true)) { $esclusi[] = [(string)$s['nome'], 'ha già un aggiornamento, una pulizia o una copia in corso']; unset($vai[$k]); }
    }
    $out = [];
    foreach ($vai as $s) { $s['arrivo'] = ''; $s['stima'] = $copia ? 0 : hc_liberabile($s); $out[] = $s; }
    usort($out, fn($x, $y) => strcasecmp((string)$x['nome'], (string)$y['nome']));
    return ['siti' => $out, 'esclusi' => $esclusi];
}

/**
 * Scrive il lancio preparato e ne ritorna l'id (2.59.0: $tipo aggiorna o pulisci, 2.60.0 anche copia; il limite all'ora conta tutti).
 * 2.62.0: $ignora ("Ignora la finestra", dopo la seconda conferma): i comandi del lancio partono anche fuori dalla finestra di manutenzione.
 */
function hc_lancio_crea(array $a, string $modo, array $prep, bool $forza = false, string $tipo = 'aggiorna', bool $ignora = false): int {
    $tipo = in_array($tipo, ['pulisci', 'copia'], true) ? $tipo : 'aggiorna';
    $forza = $forza && $tipo === 'aggiorna';
    if (!$prep['siti']) throw new RuntimeException(['pulisci' => 'Nessun sito da pulire', 'copia' => 'Nessun sito a cui fare la copia', 'aggiorna' => 'Nessun sito da aggiornare'][$tipo] . ($prep['esclusi'] ? ': ' . hc_esclusi_testo($prep['esclusi']) : '.'));
    if (!sicurezza_limite('hubble-lancio:' . (int)$a['id'], HC_LANCI_ORA, 3600)) throw new RuntimeException('Troppi aggiornamenti lanciati nell\'ultima ora. Aspetta che finiscano quelli in corso e riprova più tardi.');
    $db = db();
    $db->beginTransaction();
    try {
        $db->prepare('INSERT INTO ' . tbl('hc_lanci') . ' (account_id, creato, modo, quanti, esclusi, forzato, tipo, fuori_finestra) VALUES (?, NOW(), ?, ?, ?, ?, ?, ?)')
            ->execute([(int)$a['id'], $modo, count($prep['siti']), json_encode(array_slice($prep['esclusi'], 0, 100), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $forza ? 1 : 0, $tipo, $ignora ? 1 : 0]);
        $id = (int)$db->lastInsertId();
        $ins = $db->prepare('INSERT INTO ' . tbl('hc_lancio_siti') . ' (lancio, sito, nome, stato, versione_prima, versione_arrivo, aggiornato, forza, byte_stima, fuori_finestra) VALUES (?, ?, ?, \'coda\', ?, ?, NOW(), ?, ?, ?)');
        foreach ($prep['siti'] as $s) $ins->execute([$id, (int)$s['id'], hc_testo((string)$s['nome'], 190), (string)$s['versione'], (string)$s['arrivo'], $forza ? 1 : 0, (int)($s['stima'] ?? 0), $ignora ? 1 : 0]);
        $db->commit();
    } catch (Throwable $e) { $db->rollBack(); throw $e; }
    return $id;
}

/** 2.53.1: la versione installata di un sito, dal rapporto o dalla riga della console ('' se non nota). */
function hc_versione_sito(array $s): string {
    $r = hc_rapporto($s);
    return (string)($r['versione'] ?? '') !== '' ? (string)$r['versione'] : (string)($s['versione'] ?? '');
}

function hc_troppo_vecchio(string $v): string {
    return 'il sito è troppo vecchio per l\'aggiornamento forzato (ha la ' . $v . ', serve almeno la ' . HC_FORZA_DA . '): aggiornalo dal pannello';
}

/**
 * 2.53.1: il motivo di un rifiuto, spiegato per la conferma di "Aggiorna comunque": cosa vuol dire forzare in quel caso. Il motivo è
 * quello scritto nella riga del lancio (le parole del sito).
 */
function hc_forza_spiega(string $motivo): string {
    if (str_contains($motivo, 'moduli suoi')) return 'il sito ha moduli suoi che l\'aggiornamento non contiene: se un modulo usa parti del CMS che cambiano, alcune pagine possono smettere di funzionare. La cartella dei moduli non si tocca; il sito fa la copia prima e torna indietro da solo se il controllo dopo l\'aggiornamento non passa.';
    if (str_contains($motivo, 'pacchetto caricato')) return 'nel sito c\'è un pacchetto caricato a mano e non ancora applicato: resta lì com\'è, non applicato e non cancellato. Si installa solo l\'ultima versione ufficiale; chi ha caricato quel pacchetto deve poi decidere se applicarlo ancora.';
    if (str_contains($motivo, 'non si è installata l\'ultima volta')) return 'l\'ultimo tentativo con questa versione non è riuscito: si riprova. Se non riesce di nuovo, il sito torna com\'era.';
    if (str_contains($motivo, 'troppo vecchio')) return $motivo . '.';
    return 'il sito ha detto di no' . ($motivo !== '' ? ' (' . $motivo . ')' : '') . '. Forzare salta solo i controlli del sito sui moduli, sui pacchetti in attesa e sui tentativi già falliti: se il motivo è un altro, il sito rifiuta di nuovo.';
}

function hc_esclusi_testo(array $esclusi): string {
    return implode('; ', array_map(fn($e) => $e[0] . ' (' . $e[1] . ')', array_slice($esclusi, 0, 5))) . (count($esclusi) > 5 ? ' e altri ' . (count($esclusi) - 5) : '') . '.';
}

/** "Riprova i falliti": le righe fallite o non raggiunte tornano in coda (il comando ancora in attesa, se c'è, si toglie). Quante. */
function hc_lancio_riprova(array $a, int $lancio): int {
    $l = hc_lancio($a, $lancio);
    if (!$l) return 0;
    if (!sicurezza_limite('hubble-riprova:' . (int)$a['id'], HC_LANCI_ORA, 3600)) throw new RuntimeException('Troppe richieste nell\'ultima ora: riprova più tardi.');
    $n = 0;
    $togli = db()->prepare('DELETE FROM ' . tbl('hc_comandi') . ' WHERE id = ? AND sito = ? AND stato = \'in_attesa\'');
    $up = db()->prepare('UPDATE ' . tbl('hc_lancio_siti') . ' SET stato = \'coda\', tentativi = tentativi + 1, motivo = \'\', aggiornato = NOW() WHERE id = ? AND stato IN (\'fallito\', \'attesa\')');
    foreach (hc_lancio_righe($lancio) as $r) {
        if (!in_array($r['stato'], ['fallito', 'attesa'], true) || (int)$r['tentativi'] >= HC_TENTATIVI_LANCIO) continue;
        if ($r['comando'] !== '') $togli->execute([$r['comando'], (int)$r['sito']]);
        $up->execute([(int)$r['id']]);
        $n += $up->rowCount();
    }
    return $n;
}

// ------------------------------------------------------------ I lanci: i giri

/**
 * Un giro della coda: manda i comandi delle righe in coda (le più vecchie prima), al massimo HC_COMANDI_MINUTO al minuto per account,
 * al massimo $max comandi e $secondi secondi in tutto. $account limita il giro a quell'account (dalla pagina aperta); null = tutti
 * (giro frequente della console). Prima legge gli esiti arrivati con i rapporti. Ritorna la riga per il registro del giro.
 */
function hc_lancio_giro(?int $account = null, int $max = 20, float $secondi = 40): string {
    hc_schema();
    $chiave = 'plume_hc_lanci_' . md5(DB_NAME . '|' . DB_PREFIX . '|' . ($account ?? 'tutti'));
    $preso = (int)db()->query('SELECT GET_LOCK(' . db()->quote($chiave) . ', 0)')->fetchColumn() === 1;
    if (!$preso) return '';
    try {
        $esiti = hc_lancio_esiti($account);
        $inizio = microtime(true); $mandati = 0;
        $sql = 'SELECT r.*, l.account_id, l.tipo AS tipo_lancio FROM ' . tbl('hc_lancio_siti') . ' r JOIN ' . tbl('hc_lanci') . ' l ON l.id = r.lancio WHERE r.stato = \'coda\'' . ($account !== null ? ' AND l.account_id = ' . (int)$account : '') . ' ORDER BY r.id LIMIT 200';
        $minuto = [];
        foreach (db()->query($sql)->fetchAll() as $r) {
            if ($mandati >= $max || microtime(true) - $inizio > $secondi) break;
            $acc = (int)$r['account_id'];
            if (!isset($minuto[$acc])) {
                $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('hc_lancio_siti') . ' r JOIN ' . tbl('hc_lanci') . ' l ON l.id = r.lancio WHERE l.account_id = ? AND r.inviato > DATE_SUB(NOW(), INTERVAL 60 SECOND)');
                $st->execute([$acc]);
                $minuto[$acc] = (int)$st->fetchColumn();
            }
            if ($minuto[$acc] >= HC_COMANDI_MINUTO) continue;
            hc_lancio_manda($r);
            $minuto[$acc]++;
            $mandati++;
        }
        return $mandati || $esiti ? "$mandati comandi mandati" . ($esiti ? ", $esiti esiti letti" : '') : '';
    } finally {
        db()->query('SELECT RELEASE_LOCK(' . db()->quote($chiave) . ')');
    }
}

/** Manda il comando di una riga in coda e scrive lo stato. La riga si prende con un UPDATE condizionato: mai due volte. */
function hc_lancio_manda(array $r): void {
    $prendi = db()->prepare('UPDATE ' . tbl('hc_lancio_siti') . ' SET stato = \'inviato\', inviato = NOW(), aggiornato = NOW() WHERE id = ? AND stato = \'coda\'');
    $prendi->execute([(int)$r['id']]);
    if ($prendi->rowCount() !== 1) return;
    $scrivi = function (string $stato, string $motivo, string $comando = '') use ($r) {
        db()->prepare('UPDATE ' . tbl('hc_lancio_siti') . ' SET stato = ?, motivo = ?, comando = IF(? = \'\', comando, ?), aggiornato = NOW() WHERE id = ?')
            ->execute([$stato, hc_testo($motivo, 250), $comando, $comando, (int)$r['id']]);
    };
    $s = hc_sito((int)$r['sito']);
    if (!$s) { $scrivi('fallito', 'il sito non è più collegato alla console'); return; }
    if ((int)$s['tecnico_id'] !== (int)$r['account_id']) { $scrivi('rifiutato', 'il sito non è più fra i tuoi'); return; }
    $tipoL = in_array($r['tipo_lancio'] ?? '', ['pulisci', 'copia'], true) ? (string)$r['tipo_lancio'] : 'aggiorna';
    if (hc_sito_ridotto($s)) { $scrivi('rifiutato', 'oltre i siti consentiti al tuo account: chiedi il rinnovo per ' . ['pulisci' => 'pulirlo', 'copia' => 'fargli una copia', 'aggiorna' => 'aggiornarlo'][$tipoL] . ' da qui'); return; }
    try {
        $e = hc_comando($s, $tipoL, (int)$r['account_id'], $tipoL === 'aggiorna' && !empty($r['forza']), !empty($r['fuori_finestra']));
    } catch (RuntimeException $x) {
        $scrivi('rifiutato', 'la console non l\'ha mandato: ' . lcfirst($x->getMessage()));
        return;
    } catch (Throwable $x) {
        error_log('hubble: lancio ' . (int)$r['lancio'] . ', sito ' . (int)$r['sito'] . ': ' . $x->getMessage());
        $scrivi('fallito', 'errore della console: riprova fra poco');
        return;
    }
    // 2.62.0: fuori dalla finestra di manutenzione il comando aspetta nella console e parte quando si apre.
    if ($e['motivo'] === 'finestra') { $scrivi('finestra', 'fuori dalla finestra di manutenzione del sito: parte da solo quando si apre' . (($e['apre'] ?? '') !== '' ? ', ' . $e['apre'] : ''), $e['id']); return; }
    if ($e['motivo'] === 'scollegato') { $scrivi('fallito', 'il sito ha detto di non essere più collegato a questa console: è stato tolto'); return; }
    if ($e['diretto']) { $scrivi('inviato', 'il sito ha ricevuto il comando: l\'esito arriva con il suo rapporto, di solito in pochi minuti', $e['id']); return; }
    $scrivi('attesa', 'il sito non ha risposto alla chiamata (' . $e['motivo'] . '): il comando arriva con il suo prossimo rapporto, al più tardi domani', $e['id']);
}

/**
 * Legge gli esiti dei comandi arrivati con i rapporti e chiude le righe inviate o in attesa: 'ok' = fatto (con la versione di adesso),
 * 'errore' = fallito, gli altri (per esempio 'saltato': nessuna versione nuova, moduli del sito) = rifiutato, con le parole del sito.
 * Ritorna quante righe ha chiuso.
 */
function hc_lancio_esiti(?int $account = null): int {
    $sql = 'SELECT r.id, r.sito, r.comando, r.inviato, r.forza, r.stato, l.tipo AS tipo_lancio, c.stato AS c_stato, c.consegnato AS c_consegnato, c.esito, c.testo, s.versione FROM ' . tbl('hc_lancio_siti') . ' r JOIN ' . tbl('hc_lanci') . ' l ON l.id = r.lancio
        LEFT JOIN ' . tbl('hc_comandi') . ' c ON c.id = r.comando AND c.sito = r.sito LEFT JOIN ' . tbl('hc_siti') . ' s ON s.id = r.sito
        WHERE r.stato IN (\'inviato\', \'attesa\', \'finestra\') AND r.comando <> \'\'' . ($account !== null ? ' AND l.account_id = ' . (int)$account : '') . ' LIMIT 500';
    $n = 0;
    $up = db()->prepare('UPDATE ' . tbl('hc_lancio_siti') . ' SET stato = ?, motivo = ?, versione_dopo = ?, aggiornato = NOW() WHERE id = ? AND stato IN (\'inviato\', \'attesa\', \'finestra\')');
    foreach (db()->query($sql)->fetchAll() as $r) {
        if ($r['versione'] === null) { $up->execute(['fallito', 'il sito non è più collegato alla console', '', (int)$r['id']]); $n += $up->rowCount(); continue; }
        if ($r['c_stato'] === null) { $up->execute(['fallito', 'il comando non c\'è più (tolto dalla pulizia della console): riprova', '', (int)$r['id']]); $n += $up->rowCount(); continue; }
        // 2.62.0: il comando fermo per la finestra di manutenzione: la riga lo dice e aspetta (niente scadenza di 24 ore finché è fermo);
        // quando parte (diretto all'apertura della finestra, o con un rapporto dentro la finestra) la riga torna "in corso".
        if ($r['c_stato'] === 'finestra') {
            if ($r['stato'] !== 'finestra') { $up->execute(['finestra', 'fuori dalla finestra di manutenzione del sito: parte da solo quando si apre', '', (int)$r['id']]); $n += $up->rowCount(); }
            continue;
        }
        if ($r['stato'] === 'finestra' && $r['c_stato'] !== 'eseguito') {
            $up->execute([$r['c_stato'] === 'consegnato' ? 'inviato' : 'attesa', $r['c_stato'] === 'consegnato' ? 'la finestra si è aperta e il sito ha ricevuto il comando: l\'esito arriva con il suo rapporto' : 'la finestra si è aperta: il comando arriva al sito con il suo prossimo rapporto', '', (int)$r['id']]);
            $n += $up->rowCount();
            continue;
        }
        if ($r['c_stato'] !== 'eseguito') {
            // Un comando arrivato al sito senza esito dopo 24 ore: la riga si chiude, così il sito si può rimettere in un altro lancio.
            // 2.62.0: le 24 ore contano da quando il sito l'ha ricevuto (un comando fermo per la finestra può partire giorni dopo).
            $base = $r['c_consegnato'] !== null ? (string)$r['c_consegnato'] : (string)$r['inviato'];
            if ($base !== '' && strtotime($base) < time() - 86400) { $up->execute(['fallito', 'il sito non ha mandato l\'esito entro 24 ore: guarda il suo dettaglio e riprova', '', (int)$r['id']]); $n += $up->rowCount(); }
            continue;
        }
        $testo = hc_testo((string)$r['testo'], 200);
        $tl = (string)($r['tipo_lancio'] ?? '');
        $pul = in_array($tl, ['pulisci', 'copia'], true); // 2.60.0: anche la copia non cambia la versione
        $parole = ['pulisci' => ['pulito', 'il sito non è riuscito a pulire', 'il sito non ha pulito'], 'copia' => ['copia fatta', 'il sito non è riuscito a fare la copia', 'il sito non ha fatto la copia']][$tl]
            ?? ['aggiornato', 'il sito non è riuscito ad aggiornarsi', 'il sito non si è aggiornato'];
        [$stato, $motivo] = match ((string)$r['esito']) {
            'ok' => ['fatto', $testo !== '' ? 'il sito dice: ' . $testo : $parole[0]],
            'errore' => ['fallito', $testo !== '' ? 'il sito dice: ' . $testo : $parole[1]],
            default => ['rifiutato', $testo !== '' ? 'il sito dice: ' . $testo : $parole[2]],
        };
        // 2.53.1: un sito prima della 2.53.1 non conosce "forza" e rifiuta come sempre: lo si dice.
        if ($stato === 'rifiutato' && (int)$r['forza'] && hc_versione_valida((string)$r['versione']) && version_compare((string)$r['versione'], HC_FORZA_DA, '<'))
            $motivo = hc_troppo_vecchio((string)$r['versione']) . '. ' . ucfirst($motivo);
        $up->execute([$stato, $motivo, $pul ? '' : (string)$r['versione'], (int)$r['id']]);
        $n += $up->rowCount();
    }
    return $n;
}

// ------------------------------------------------------------ I lanci: leggere

/** Lo stato di un lancio, per la pagina e per la richiesta dello stato: righe e conti. */
function hc_lancio_stato(int $lancio): array {
    $righe = hc_lancio_righe($lancio);
    $conti = array_fill_keys(array_keys(HC_STATI_LANCIO), 0);
    foreach ($righe as $r) if (isset($conti[$r['stato']])) $conti[$r['stato']]++;
    return ['righe' => $righe, 'conti' => $conti, 'finito' => $conti['coda'] + $conti['inviato'] + $conti['finestra'] === 0, 'riprovabili' => count(array_filter($righe, fn($r) => in_array($r['stato'], ['fallito', 'attesa'], true) && (int)$r['tentativi'] < HC_TENTATIVI_LANCIO)),
        'forzabili' => count(array_filter($righe, 'hc_riga_forzabile'))];
}

/** 2.53.1: una riga rifiutata dal sito si può forzare ("Aggiorna comunque"); non quelle rifiutate dalla console, né "nessuna versione nuova". */
function hc_riga_forzabile(array $r): bool {
    if (($r['tipo_lancio'] ?? 'aggiorna') !== 'aggiorna') return false; // 2.59.0: una pulizia non si forza
    $m = (string)$r['motivo'];
    return $r['stato'] === 'rifiutato' && str_starts_with($m, 'il sito dice:') && !str_contains($m, 'nessuna versione nuova');
}

/** La riga di riepilogo di un lancio in parole: "2 fatti, 1 in corso, 1 fallito". */
function hc_lancio_frase(array $conti): string {
    $parole = ['fatto' => ['fatto', 'fatti'], 'inviato' => ['in corso', 'in corso'], 'coda' => ['in coda', 'in coda'], 'finestra' => ['in attesa della finestra', 'in attesa della finestra'], 'attesa' => ['non raggiungibile adesso', 'non raggiungibili adesso'], 'fallito' => ['fallito', 'falliti'], 'rifiutato' => ['rifiutato', 'rifiutati']];
    $p = [];
    foreach ($parole as $k => [$uno, $piu]) if (!empty($conti[$k])) $p[] = $conti[$k] . ' ' . ($conti[$k] === 1 ? $uno : $piu);
    return $p ? implode(', ', $p) : 'nessun sito';
}

/** I lanci recenti di un account, per il registro (gli ultimi 20, con i conti). */
function hc_lanci_recenti(array $a, int $quanti = 20): array {
    hc_schema();
    $st = db()->prepare('SELECT l.*, x.nome AS chi FROM ' . tbl('hc_lanci') . ' l LEFT JOIN ' . tbl('hc_account') . ' x ON x.id = l.account_id WHERE l.account_id = ? ORDER BY l.id DESC LIMIT ' . max(1, min(100, $quanti)));
    $st->execute([(int)$a['id']]);
    $out = [];
    foreach ($st->fetchAll() as $l) { $l['stato'] = hc_lancio_stato((int)$l['id']); $out[] = $l; }
    return $out;
}

/** Pulizia del giro quotidiano: i lanci più vecchi di 90 giorni. */
function hc_lanci_pulisci(): int {
    hc_schema();
    db()->exec('DELETE r FROM ' . tbl('hc_lancio_siti') . ' r JOIN ' . tbl('hc_lanci') . ' l ON l.id = r.lancio WHERE l.creato < DATE_SUB(NOW(), INTERVAL ' . HC_GIORNI_STORICO . ' DAY)');
    return (int)db()->exec('DELETE FROM ' . tbl('hc_lanci') . ' WHERE creato < DATE_SUB(NOW(), INTERVAL ' . HC_GIORNI_STORICO . ' DAY)');
}

/** Quando si cancella un account: i suoi lanci. */
function hc_lanci_togli_account(int $id): void {
    hc_schema();
    db()->prepare('DELETE r FROM ' . tbl('hc_lancio_siti') . ' r JOIN ' . tbl('hc_lanci') . ' l ON l.id = r.lancio WHERE l.account_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM ' . tbl('hc_lanci') . ' WHERE account_id = ?')->execute([$id]);
}
