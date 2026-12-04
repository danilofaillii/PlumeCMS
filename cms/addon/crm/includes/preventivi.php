<?php
/**
 * Addon CRM (2.52.0): i preventivi che il cliente accetta online.
 *
 * Un preventivo nasce da una trattativa ("Crea un preventivo") ed è una riga di crm_preventivi: righe (descrizione, quantità,
 * prezzo, IVA, sconto), sconto sul totale, note, condizioni, validità. Soldi sempre in centesimi interi (mai float): le righe
 * in JSON con i centesimi, i totali in DECIMAL(14,2) scritti dai centesimi come testo. Quantità in millesimi, percentuali di
 * sconto in centesimi di punto (bp), aliquote IVA in decimi di punto (220 = 22%).
 *
 * Stati: bozza (si modifica, si cancella, nessun numero), inviato, visto, accettato, rifiutato, scaduto, sostituito (da una
 * revisione mandata dopo). Il numero (2026-0001) si dà solo all'invio, in una transazione sul contatore crm_numeri: una bozza
 * cancellata non lascia buchi. Una revisione tiene il numero con la barra (2026-0001/2). Dopo l'invio il preventivo non si
 * modifica più: si fa una revisione nuova.
 *
 * Si manda con l'email 1:1 del CRM (email.php, crm_email_manda) con il link pubblico /preventivo/<codice>/: 48 caratteri
 * esadecimali casuali (192 bit), non indovinabili. La pagina (preventivo-sito.php) conta le aperture (non quelle di chi è
 * entrato nel pannello né dei robot), si stampa, ha noindex. Accettare vuole nome e cognome e la spunta: si scrivono data,
 * ora, IP, user agent, il testo esatto accettato e la sua impronta (sha256). La trattativa diventa vinta con il valore del
 * preventivo (IVA esclusa), nasce un'attività per il commerciale, partono le email di conferma, l'evento preventivo_accettato
 * e l'innesco crm_preventivo delle automazioni. Rifiutare: trattativa persa con il motivo, evento preventivo_rifiutato.
 * Scaduto: non si accetta più, si chiede il rinnovo (avviso al commerciale).
 * Dati di chi emette: quelli della Vetrina (filtro dati_attivita) se ci sono, altrimenti quelli scritti nelle Impostazioni del
 * CRM. Righe dai prodotti della Vetrina (filtro catalogo_prodotti) se è accesa. Manuale tecnico, capitolo 61.19.
 */
require_once __DIR__ . '/crm.php';
require_once __DIR__ . '/email.php';
require_once __DIR__ . '/agganci.php'; // crm_trattativa_sposta_sistema()

const CRM_PREV_STATI = ['bozza' => 'Bozza', 'inviato' => 'Inviato', 'visto' => 'Visto dal cliente', 'accettato' => 'Accettato', 'rifiutato' => 'Rifiutato', 'scaduto' => 'Scaduto', 'sostituito' => 'Sostituito da una revisione'];
const CRM_PREV_RIGHE_MAX = 100;
const CRM_PREV_PREZZO_MAX = 100000000;   // 1.000.000,00 euro per una riga, in centesimi
const CRM_PREV_QTA_MAX = 100000000;      // 100.000 unità, in millesimi
const CRM_PREV_TOTALE_MAX = 9999999999;  // 99.999.999,99 euro, in centesimi (sta nel valore della trattativa)
const CRM_PREV_ALIQUOTE = [220, 100, 50, 40, 0];
const CRM_PREV_ACCETTO = 'Accetto il preventivo e le condizioni';

// ------------------------------------------------------------
// Numeri: centesimi, quantità, percentuali (mai float)
// ------------------------------------------------------------

/** a / b arrotondato al più vicino (metà in su), per a >= 0 e b > 0. */
function crm_div(int $a, int $b): int { return intdiv(2 * $a + $b, 2 * $b); }

/**
 * Un numero scritto da una persona con al massimo $dec decimali, come intero moltiplicato per 10^$dec. "1.250,50" e "1250.5"
 * con 2 decimali -> 125050. Vuoto -> null; storto, negativo o con troppi decimali -> false.
 */
function crm_numero_intero($v, int $dec) {
    $s = is_scalar($v) ? trim(str_replace(["\u{20AC}", ' ', "\u{00A0}", '%'], '', (string)$v)) : '';
    if ($s === '') return null;
    if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $s)) $s = str_replace(['.', ','], ['', '.'], $s);
    else $s = str_replace(',', '.', $s);
    if (!preg_match('/^(\d{1,12})(?:\.(\d{1,' . $dec . '}))?$/', $s, $m)) return false;
    return (int)$m[1] * (10 ** $dec) + (int)str_pad($m[2] ?? '', $dec, '0');
}

/** I centesimi come si leggono: "1.234,50 euro". */
function crm_cent_testo(int $c): string { return ($c < 0 ? '-' : '') . number_format(intdiv(abs($c), 100), 0, ',', '.') . ',' . str_pad((string)(abs($c) % 100), 2, '0', STR_PAD_LEFT) . ' euro'; }

/** I centesimi per un campo: "1234,50". */
function crm_cent_campo(int $c): string { return intdiv($c, 100) . ',' . str_pad((string)($c % 100), 2, '0', STR_PAD_LEFT); }

/** I centesimi per una colonna DECIMAL: "1234.50" (testo: niente float). */
function crm_cent_dec(int $c): string { return intdiv($c, 100) . '.' . str_pad((string)($c % 100), 2, '0', STR_PAD_LEFT); }

/** Una DECIMAL letta dal database ("1234.50") in centesimi, senza float. */
function crm_dec_cent($v): int { $r = crm_numero_intero(str_replace(',', '.', (string)$v), 2); return is_int($r) ? $r : 0; }

/** Un intero scalato in parole: 1500 con 3 decimali -> "1,5". */
function crm_scalato_testo(int $v, int $dec): string {
    $p = 10 ** $dec;
    $f = rtrim(str_pad((string)($v % $p), $dec, '0', STR_PAD_LEFT), '0');
    return number_format(intdiv($v, $p), 0, ',', '.') . ($f !== '' ? ',' . $f : '');
}

// ------------------------------------------------------------
// Righe e totali
// ------------------------------------------------------------

/**
 * Le righe dal modulo (desc[], qta[], prezzo[], iva[], sconto[], prodotto[]): validate, al massimo CRM_PREV_RIGHE_MAX. Le righe
 * del tutto vuote si saltano. Un errore dice la riga.
 */
function crm_prev_righe_leggi(array $d): array {
    $col = fn(string $k) => is_array($d[$k] ?? null) ? array_values($d[$k]) : [];
    $desc = $col('desc'); $qta = $col('qta'); $prezzo = $col('prezzo'); $iva = $col('iva'); $sconto = $col('sconto'); $prod = $col('prodotto');
    $out = [];
    $n = max(count($desc), count($qta), count($prezzo));
    if ($n > CRM_PREV_RIGHE_MAX + 20) throw new InvalidArgumentException('al massimo ' . CRM_PREV_RIGHE_MAX . ' righe.');
    for ($i = 0; $i < $n; $i++) {
        $de = crm_pulito($desc[$i] ?? '', 500);
        $qs = is_scalar($qta[$i] ?? null) ? trim((string)$qta[$i]) : '';
        $ps = is_scalar($prezzo[$i] ?? null) ? trim((string)$prezzo[$i]) : '';
        if ($de === '' && ($ps === '' || $ps === '0') && ($qs === '' || $qs === '1')) continue; // riga vuota
        $r = $i + 1;
        if ($de === '') throw new InvalidArgumentException("riga $r: scrivi la descrizione (per esempio: Sito di cinque pagine).");
        $q = crm_numero_intero($qs === '' ? '1' : $qs, 3);
        if (!is_int($q) || $q <= 0 || $q > CRM_PREV_QTA_MAX) throw new InvalidArgumentException("riga $r: la quantità va scritta con un numero più grande di zero (fino a 100.000, al massimo tre decimali: per esempio 2 oppure 1,5).");
        $p = crm_numero_intero($ps === '' ? '0' : $ps, 2);
        if (!is_int($p) || $p > CRM_PREV_PREZZO_MAX) throw new InvalidArgumentException("riga $r: il prezzo va scritto in euro, solo numeri, senza segno meno (fino a 1.000.000,00: per esempio 1.250,00).");
        $a = crm_numero_intero(is_scalar($iva[$i] ?? null) && trim((string)$iva[$i]) !== '' ? $iva[$i] : '22', 1);
        if (!is_int($a) || $a > 500) throw new InvalidArgumentException("riga $r: l'IVA va da 0 a 50 (per esempio 22).");
        $sc = crm_numero_intero(is_scalar($sconto[$i] ?? null) ? $sconto[$i] : '', 2);
        if ($sc === false || (is_int($sc) && $sc > 10000)) throw new InvalidArgumentException("riga $r: lo sconto va da 0 a 100 (per esempio 10).");
        $pr = is_scalar($prod[$i] ?? null) && preg_match('/^[a-z]{2,20}:\d{1,9}$/', (string)$prod[$i]) ? (string)$prod[$i] : '';
        $out[] = ['desc' => $de, 'qta' => $q, 'prezzo' => $p, 'iva' => $a, 'sconto' => (int)$sc, 'prodotto' => $pr];
        if (count($out) > CRM_PREV_RIGHE_MAX) throw new InvalidArgumentException('al massimo ' . CRM_PREV_RIGHE_MAX . ' righe.');
    }
    return $out;
}

/**
 * I conti: per ogni riga il lordo (prezzo per quantità), lo sconto della riga e il netto; poi per ogni aliquota l'imponibile,
 * lo sconto sul totale (in proporzione) e l'IVA. Tutto in centesimi interi.
 */
function crm_prev_calcola(array $righe, int $scontoBp): array {
    $gruppi = [];
    foreach ($righe as $k => $r) {
        $lordo = crm_div((int)$r['prezzo'] * (int)$r['qta'], 1000);
        $sc = crm_div($lordo * (int)$r['sconto'], 10000);
        $righe[$k]['lordo'] = $lordo;
        $righe[$k]['netto'] = $lordo - $sc;
        $gruppi[(int)$r['iva']] = ($gruppi[(int)$r['iva']] ?? 0) + $lordo - $sc;
    }
    krsort($gruppi);
    $somma = 0; $scTot = 0; $imp = 0; $iva = 0; $iv = [];
    foreach ($gruppi as $al => $g) {
        $s = crm_div($g * $scontoBp, 10000);
        $base = $g - $s;
        $i = crm_div($base * $al, 1000);
        $somma += $g; $scTot += $s; $imp += $base; $iva += $i;
        $iv[$al] = ['imponibile' => $base, 'iva' => $i];
    }
    return ['righe' => $righe, 'somma' => $somma, 'sconto' => $scTot, 'imponibile' => $imp, 'iva' => $iva, 'totale' => $imp + $iva, 'aliquote' => $iv];
}

// ------------------------------------------------------------
// Lettura con i permessi
// ------------------------------------------------------------

/** Un preventivo, se l'utente vede la sua trattativa (il commerciale le sue, l'amministratore tutte); altrimenti null. */
function crm_preventivo(int $id): ?array {
    if ($id <= 0) return null;
    crm_tabelle_ok();
    $st = db()->prepare('SELECT p.*, t.titolo AS trattativa, t.commerciale_id AS t_commerciale, i.email, i.nome, i.cognome FROM ' . tbl('crm_preventivi') . ' p JOIN ' . tbl('crm_trattative') . ' t ON t.id = p.trattativa_id LEFT JOIN ' . tbl('newsletter_iscritti') . ' i ON i.id = p.contatto_id WHERE p.id = ? AND ' . crm_sql_miei('t.commerciale_id'));
    $st->execute([$id]);
    $p = $st->fetch();
    return $p ? crm_prev_completa($p) : null;
}

/** Le colonne JSON lette, lo stato scaduto calcolato al volo (il cron lo scrive una volta al giorno). */
function crm_prev_completa(array $p): array {
    $p['id'] = (int)$p['id'];
    $p['righe_a'] = json_decode((string)$p['righe'], true) ?: [];
    $p['emittente_a'] = json_decode((string)$p['emittente'], true) ?: [];
    $p['cliente_a'] = json_decode((string)$p['cliente'], true) ?: [];
    if (in_array($p['stato'], ['inviato', 'visto'], true) && $p['validita'] && (string)$p['validita'] < date('Y-m-d')) $p['stato'] = 'scaduto';
    return $p;
}

/** I preventivi di una trattativa (che l'utente vede), dal più recente. */
function crm_preventivi_di(int $trattativa): array {
    if (!crm_trattativa($trattativa)) return [];
    $st = db()->prepare('SELECT * FROM ' . tbl('crm_preventivi') . ' WHERE trattativa_id = ? ORDER BY base_id = 0 DESC, id DESC LIMIT 200');
    $st->execute([$trattativa]);
    return array_map('crm_prev_completa', $st->fetchAll());
}

/** Tutti i preventivi che l'utente vede, con un filtro sullo stato. */
function crm_preventivi_elenco(string $stato = '', int $quanti = 300): array {
    crm_tabelle_ok();
    $w = crm_sql_miei('t.commerciale_id');
    $par = [];
    if (isset(CRM_PREV_STATI[$stato])) {
        if ($stato === 'scaduto') $w .= " AND (p.stato = 'scaduto' OR (p.stato IN ('inviato', 'visto') AND p.validita < CURDATE()))";
        elseif (in_array($stato, ['inviato', 'visto'], true)) { $w .= ' AND p.stato = ? AND (p.validita IS NULL OR p.validita >= CURDATE())'; $par[] = $stato; }
        else { $w .= ' AND p.stato = ?'; $par[] = $stato; }
    }
    $st = db()->prepare('SELECT p.*, t.titolo AS trattativa, i.email, i.nome, i.cognome FROM ' . tbl('crm_preventivi') . ' p JOIN ' . tbl('crm_trattative') . ' t ON t.id = p.trattativa_id LEFT JOIN ' . tbl('newsletter_iscritti') . " i ON i.id = p.contatto_id WHERE $w ORDER BY p.aggiornato DESC, p.id DESC LIMIT " . max(1, min(1000, $quanti)));
    $st->execute($par);
    return array_map('crm_prev_completa', $st->fetchAll());
}

/** Il numero in parole: il numero dato all'invio, o "Bozza". */
function crm_prev_numero(array $p): string { return (string)$p['numero'] !== '' ? (string)$p['numero'] : 'Bozza'; }

// ------------------------------------------------------------
// Chi emette
// ------------------------------------------------------------

/** I dati di chi emette: quelli della Vetrina (filtro dati_attivita) se ci sono, altrimenti quelli delle Impostazioni del CRM. */
function crm_emittente(): array {
    $imp = crm_imp()['emittente'];
    $d = [];
    try { $d = cms_filtro('dati_attivita', []); } catch (Throwable $e) { $d = []; }
    $d = is_array($d) ? $d : [];
    $fonte = trim((string)($d['nome'] ?? '')) !== '' ? (string)($d['fonte'] ?? 'addon') : 'crm';
    if ($fonte === 'crm') $d = $imp;
    $out = [];
    foreach (['nome', 'indirizzo', 'piva', 'email', 'telefono'] as $k) $out[$k] = mb_substr(trim((string)($d[$k] ?? '')), 0, 255);
    $logo = (string)($imp['logo'] ?? '');
    if ($logo === '' && function_exists('design_valori')) { try { $logo = (string)(design_valori()['sito']['logo'] ?? ''); } catch (Throwable $e) {} }
    $out['logo'] = preg_match('~^(/|https?://)[^\s"<>]{1,500}$~', $logo) && !preg_match('~^//~', $logo) ? $logo : '';
    if ($out['nome'] === '') $out['nome'] = posta_nome_pulito((string)cms_impostazione('sito_nome', CMS_NOME));
    $out['fonte'] = $fonte;
    return $out;
}

/** I prodotti per le righe (filtro catalogo_prodotti: la Vetrina, se è accesa). [] senza. */
function crm_catalogo(string $cerca = '', int $quanti = 300): array {
    try { $v = cms_filtro('catalogo_prodotti', [], $cerca, $quanti); } catch (Throwable $e) { return []; }
    $out = [];
    foreach (is_array($v) ? $v : [] as $x) {
        if (!is_array($x) || !preg_match('/^[a-z]{2,20}:\d{1,9}$/', (string)($x['id'] ?? ''))) continue;
        $out[(string)$x['id']] = ['id' => (string)$x['id'], 'nome' => mb_substr((string)($x['nome'] ?? ''), 0, 200), 'codice' => mb_substr((string)($x['codice'] ?? ''), 0, 60),
            'prezzo_cent' => max(0, min(CRM_PREV_PREZZO_MAX, (int)($x['prezzo_cent'] ?? 0))), 'aliquota10' => max(0, min(500, (int)($x['aliquota10'] ?? 220))), 'fonte' => (string)($x['fonte'] ?? '')];
    }
    return $out;
}

// ------------------------------------------------------------
// Bozze: crea, salva, revisione, elimina
// ------------------------------------------------------------

/** Un preventivo nuovo, in bozza, per una trattativa che l'utente vede. Ritorna l'id. */
function crm_preventivo_crea(int $trattativa): int {
    if (!crm_sbloccato('vendite')) throw new InvalidArgumentException(crm_vendite_messaggio()); // 2.69.0
    $t = crm_trattativa($trattativa);
    if (!$t) throw new InvalidArgumentException('la trattativa non c\'è (o non è fra le tue).');
    $imp = crm_imp();
    $righe = [];
    $v = $t['valore'] !== null ? crm_dec_cent($t['valore']) : 0;
    if ($v > 0 && $v <= CRM_PREV_PREZZO_MAX) $righe[] = ['desc' => crm_vedi($t['titolo']), 'qta' => 1000, 'prezzo' => $v, 'iva' => 220, 'sconto' => 0, 'prodotto' => ''];
    $c = crm_prev_calcola($righe, 0);
    db()->prepare('INSERT INTO ' . tbl('crm_preventivi') . " (trattativa_id, contatto_id, commerciale_id, base_id, revisione, stato, titolo, righe, condizioni, note, validita, imponibile, iva, totale, codice, creato_da, creato, aggiornato) VALUES (?, ?, ?, 0, 1, 'bozza', ?, ?, ?, '', ?, ?, ?, ?, ?, ?, NOW(), NOW())")
        ->execute([$trattativa, (int)$t['contatto_id'], (int)$t['commerciale_id'], crm_pulito(crm_vedi($t['titolo']), 190), json_encode($righe, JSON_UNESCAPED_UNICODE), crm_pulito($imp['condizioni'], 5000), date('Y-m-d', strtotime('+' . $imp['validita'] . ' day')), crm_cent_dec($c['imponibile']), crm_cent_dec($c['iva']), crm_cent_dec($c['totale']), bin2hex(random_bytes(24)), crm_uid()]);
    return (int)db()->lastInsertId();
}

/** Salva una bozza. Dopo l'invio non si modifica più: si fa una revisione. */
function crm_preventivo_salva(int $id, array $d): void {
    $p = crm_preventivo($id);
    if (!$p) throw new InvalidArgumentException('preventivo non trovato.');
    if ($p['stato'] !== 'bozza') throw new InvalidArgumentException('il preventivo è già stato mandato al cliente e non si modifica più: fai una revisione nuova (pulsante "Fai una revisione").');
    $titolo = crm_pulito($d['titolo'] ?? '', 190);
    if ($titolo === '') throw new InvalidArgumentException('scrivi il titolo del preventivo (per esempio: Sito nuovo per lo studio).');
    $righe = crm_prev_righe_leggi($d);
    $sc = crm_numero_intero($d['sconto_tot'] ?? '', 2);
    if ($sc === false || (is_int($sc) && $sc > 10000)) throw new InvalidArgumentException('lo sconto sul totale va da 0 a 100 (per esempio 5).');
    $vIn = is_string($d['validita'] ?? null) ? trim($d['validita']) : '';
    $val = crm_data_valida($vIn);
    if ($val === null) throw new InvalidArgumentException('scrivi fino a quando vale il preventivo (una data valida).');
    $c = crm_prev_calcola($righe, (int)$sc);
    if ($c['totale'] > CRM_PREV_TOTALE_MAX) throw new InvalidArgumentException('il totale supera 99.999.999,99 euro: dividi il preventivo.');
    db()->prepare('UPDATE ' . tbl('crm_preventivi') . " SET titolo = ?, righe = ?, sconto_bp = ?, note = ?, condizioni = ?, validita = ?, imponibile = ?, iva = ?, totale = ?, aggiornato = NOW() WHERE id = ? AND stato = 'bozza'")
        ->execute([$titolo, json_encode($righe, JSON_UNESCAPED_UNICODE), (int)$sc, crm_pulito($d['note'] ?? '', 5000), crm_pulito($d['condizioni'] ?? '', 5000), $val, crm_cent_dec($c['imponibile']), crm_cent_dec($c['iva']), crm_cent_dec($c['totale']), $id]);
}

/** Aggiunge in fondo a una bozza una riga presa da un prodotto del catalogo (la Vetrina). */
function crm_preventivo_prodotto(int $id, string $prodotto, $qta): void {
    $p = crm_preventivo($id);
    if (!$p) throw new InvalidArgumentException('preventivo non trovato.');
    if ($p['stato'] !== 'bozza') throw new InvalidArgumentException('il preventivo è già stato mandato e non si modifica più: fai una revisione nuova.');
    $cat = crm_catalogo('', 500);
    if (!isset($cat[$prodotto])) throw new InvalidArgumentException('scegli un prodotto dell\'elenco.');
    $q = crm_numero_intero(is_scalar($qta) && trim((string)$qta) !== '' ? $qta : '1', 3);
    if (!is_int($q) || $q <= 0 || $q > CRM_PREV_QTA_MAX) throw new InvalidArgumentException('la quantità va scritta con un numero più grande di zero.');
    $righe = $p['righe_a'];
    if (count($righe) >= CRM_PREV_RIGHE_MAX) throw new InvalidArgumentException('al massimo ' . CRM_PREV_RIGHE_MAX . ' righe.');
    $x = $cat[$prodotto];
    $righe[] = ['desc' => crm_pulito($x['nome'] . ($x['codice'] !== '' ? ' (' . $x['codice'] . ')' : ''), 500), 'qta' => $q, 'prezzo' => $x['prezzo_cent'], 'iva' => $x['aliquota10'], 'sconto' => 0, 'prodotto' => $x['id']];
    $c = crm_prev_calcola($righe, (int)$p['sconto_bp']);
    if ($c['totale'] > CRM_PREV_TOTALE_MAX) throw new InvalidArgumentException('il totale supera 99.999.999,99 euro.');
    db()->prepare('UPDATE ' . tbl('crm_preventivi') . " SET righe = ?, imponibile = ?, iva = ?, totale = ?, aggiornato = NOW() WHERE id = ? AND stato = 'bozza'")
        ->execute([json_encode($righe, JSON_UNESCAPED_UNICODE), crm_cent_dec($c['imponibile']), crm_cent_dec($c['iva']), crm_cent_dec($c['totale']), $id]);
}

/** Cancella una bozza (un preventivo mandato non si cancella: resta la prova di cosa è stato proposto). */
function crm_preventivo_elimina(int $id): void {
    $p = crm_preventivo($id);
    if (!$p) throw new InvalidArgumentException('preventivo non trovato.');
    if ($p['stato'] !== 'bozza') throw new InvalidArgumentException('un preventivo mandato al cliente non si cancella: resta come prova di quello che hai proposto.');
    db()->prepare("DELETE FROM " . tbl('crm_preventivi') . " WHERE id = ? AND stato = 'bozza'")->execute([$id]);
}

/** Una revisione nuova di un preventivo mandato: una bozza con gli stessi dati, numero con la barra all'invio. Ritorna l'id. */
function crm_preventivo_revisione(int $id): int {
    if (!crm_sbloccato('vendite')) throw new InvalidArgumentException(crm_vendite_messaggio()); // 2.69.0
    $p = crm_preventivo($id);
    if (!$p) throw new InvalidArgumentException('preventivo non trovato.');
    if ($p['stato'] === 'bozza') throw new InvalidArgumentException('è ancora una bozza: modificala direttamente.');
    if ($p['stato'] === 'accettato') throw new InvalidArgumentException('il cliente l\'ha già accettato: per un lavoro in più crea un preventivo nuovo.');
    $base = (int)$p['base_id'] ?: $id;
    $st = db()->prepare('SELECT id FROM ' . tbl('crm_preventivi') . " WHERE (id = ? OR base_id = ?) AND stato = 'bozza' LIMIT 1");
    $st->execute([$base, $base]);
    if ($gia = (int)$st->fetchColumn()) return $gia; // c'è già una revisione in bozza: si continua quella
    $st = db()->prepare('SELECT COALESCE(MAX(revisione), 1) FROM ' . tbl('crm_preventivi') . ' WHERE id = ? OR base_id = ?');
    $st->execute([$base, $base]);
    $rev = (int)$st->fetchColumn() + 1;
    db()->prepare('INSERT INTO ' . tbl('crm_preventivi') . " (trattativa_id, contatto_id, commerciale_id, base_id, revisione, stato, titolo, righe, sconto_bp, note, condizioni, validita, imponibile, iva, totale, codice, creato_da, creato, aggiornato) VALUES (?, ?, ?, ?, ?, 'bozza', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())")
        ->execute([(int)$p['trattativa_id'], (int)$p['contatto_id'], (int)$p['commerciale_id'], $base, $rev, $p['titolo'], $p['righe'], (int)$p['sconto_bp'], $p['note'], $p['condizioni'], date('Y-m-d', strtotime('+' . crm_imp()['validita'] . ' day')), $p['imponibile'], $p['iva'], $p['totale'], bin2hex(random_bytes(24)), crm_uid()]);
    return (int)db()->lastInsertId();
}

// ------------------------------------------------------------
// Invio
// ------------------------------------------------------------

/** Il link pubblico del preventivo. */
function crm_prev_link(string $codice): string {
    return rtrim((string)cms_url_sito(), '/') . '/preventivo/' . $codice . '/';
}

/** Il codice segreto del link (nasce con la bozza; per una bozza senza, si crea qui). */
function crm_prev_codice(int $id): string {
    $p = crm_preventivo($id);
    if (!$p) return '';
    if (preg_match('/^[a-f0-9]{48}$/', (string)$p['codice'])) return (string)$p['codice'];
    $c = bin2hex(random_bytes(24));
    db()->prepare("UPDATE " . tbl('crm_preventivi') . " SET codice = ? WHERE id = ? AND stato = 'bozza' AND codice IS NULL")->execute([$c, $id]);
    $st = db()->prepare('SELECT codice FROM ' . tbl('crm_preventivi') . ' WHERE id = ?');
    $st->execute([$id]);
    return (string)$st->fetchColumn();
}

/** Il testo dell'email proposto (il commerciale lo cambia come vuole; il link deve restare). */
function crm_prev_testo_email(array $p, string $link): string {
    $nome = trim(crm_vedi((string)($p['nome'] ?? '')));
    return 'Buongiorno' . ($nome !== '' ? ' ' . $nome : '') . ",\n\nle mando il preventivo «" . crm_vedi((string)$p['titolo']) . "»: lo trova a questo indirizzo, dove può leggerlo, stamparlo e accettarlo con un clic.\n\n"
        . $link . "\n\nIl preventivo vale fino al " . date('d/m/Y', strtotime((string)$p['validita'])) . '. Per qualsiasi domanda mi risponda pure a questa email.' . crm_email_firma(crm_uid());
}

/**
 * Manda il preventivo con l'email 1:1 del CRM. Prima l'email (con il link); solo se parte, in una transazione, il numero
 * dal contatore dell'anno e lo stato "inviato": se l'email non parte il preventivo resta in bozza, senza numero.
 * Ritorna l'id della riga di crm_email.
 */
function crm_preventivo_invia(int $id, array $d): int {
    // 2.69.0: mandarne uno nuovo vuole «Vendite»; quelli già mandati restano accettabili dal cliente (crm_prev_accetta non cambia).
    if (!crm_sbloccato('vendite')) throw new InvalidArgumentException(crm_vendite_messaggio());
    $p = crm_preventivo($id);
    if (!$p) throw new InvalidArgumentException('preventivo non trovato.');
    if ($p['stato'] !== 'bozza') throw new InvalidArgumentException('questo preventivo è già stato mandato.');
    if (!(int)$p['contatto_id'] || !crm_persona((int)$p['contatto_id'])) throw new InvalidArgumentException('la trattativa non ha una persona a cui mandarlo: aggiungila nella trattativa.');
    if (!$p['righe_a']) throw new InvalidArgumentException('il preventivo non ha righe: aggiungine almeno una.');
    if (!$p['validita'] || (string)$p['validita'] < date('Y-m-d')) throw new InvalidArgumentException('la data di validità è già passata: cambiala prima di mandarlo.');
    $codice = crm_prev_codice($id);
    if (!preg_match('/^[a-f0-9]{48}$/', $codice)) throw new InvalidArgumentException('non riesco a preparare il link: riprova.');
    $link = crm_prev_link($codice);
    $testo = is_string($d['testo'] ?? null) ? $d['testo'] : '';
    if (!str_contains($testo, $link)) $testo = rtrim($testo) . "\n\nIl preventivo: " . $link;
    $oggetto = is_string($d['oggetto'] ?? null) && trim($d['oggetto']) !== '' ? $d['oggetto'] : 'Preventivo: ' . crm_vedi((string)$p['titolo']);
    $eid = crm_email_manda((int)$p['contatto_id'], ['oggetto' => $oggetto, 'testo' => $testo, 'mittente' => $d['mittente'] ?? '']);
    $st = db()->prepare('SELECT esito FROM ' . tbl('crm_email') . ' WHERE id = ?');
    $st->execute([$eid]);
    if ($st->fetchColumn() !== 'ok') return $eid; // resta in bozza: la pagina dice perché
    crm_prev_segna_inviato($id);
    return $eid;
}

/** Il numero e lo stato "inviato" (transazione sul contatore: niente buchi, niente doppioni). */
function crm_prev_segna_inviato(int $id): void {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM ' . tbl('crm_preventivi') . ' WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $p = $st->fetch();
        if (!$p || $p['stato'] !== 'bozza') { $pdo->rollBack(); return; }
        $base = (int)$p['base_id'];
        if ($base) {
            $sb = $pdo->prepare('SELECT numero FROM ' . tbl('crm_preventivi') . ' WHERE id = ?');
            $sb->execute([$base]);
            $numero = preg_replace('~/\d+$~', '', (string)$sb->fetchColumn()) . '/' . (int)$p['revisione'];
        } else {
            $anno = (int)date('Y');
            $pdo->prepare('INSERT IGNORE INTO ' . tbl('crm_numeri') . " (serie, anno, ultimo) VALUES ('preventivi', ?, 0)")->execute([$anno]);
            $sn = $pdo->prepare('SELECT ultimo FROM ' . tbl('crm_numeri') . " WHERE serie = 'preventivi' AND anno = ? FOR UPDATE");
            $sn->execute([$anno]);
            $n = (int)$sn->fetchColumn() + 1;
            $pdo->prepare('UPDATE ' . tbl('crm_numeri') . " SET ultimo = ? WHERE serie = 'preventivi' AND anno = ?")->execute([$n, $anno]);
            $numero = $anno . '-' . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
        }
        $cl = db()->prepare('SELECT i.email, i.nome, i.cognome, a.nome AS azienda, a.indirizzo, a.piva FROM ' . tbl('newsletter_iscritti') . ' i LEFT JOIN ' . tbl('crm_persone') . ' cp ON cp.contatto_id = i.id LEFT JOIN ' . tbl('crm_aziende') . ' a ON a.id = cp.azienda_id WHERE i.id = ?');
        $cl->execute([(int)$p['contatto_id']]);
        $c = $cl->fetch() ?: [];
        $cliente = ['nome' => trim(crm_vedi(($c['nome'] ?? '') . ' ' . ($c['cognome'] ?? ''))), 'email' => (string)($c['email'] ?? ''), 'azienda' => crm_vedi((string)($c['azienda'] ?? '')), 'indirizzo' => crm_vedi((string)($c['indirizzo'] ?? '')), 'piva' => (string)($c['piva'] ?? '')];
        $p['numero'] = $numero; $p['emittente'] = json_encode(crm_emittente(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); $p['cliente'] = json_encode($cliente, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $impronta = crm_prev_impronta($p);
        $pdo->prepare("UPDATE " . tbl('crm_preventivi') . " SET numero = ?, stato = 'inviato', emittente = ?, cliente = ?, impronta = ?, inviato_at = NOW(), aggiornato = NOW() WHERE id = ? AND stato = 'bozza'")
            ->execute([$numero, $p['emittente'], $p['cliente'], $impronta, $id]);
        // Le revisioni di prima ancora aperte non si accettano più.
        if ($base) $pdo->prepare("UPDATE " . tbl('crm_preventivi') . " SET stato = 'sostituito', aggiornato = NOW() WHERE (id = ? OR base_id = ?) AND id <> ? AND stato IN ('inviato', 'visto', 'scaduto')")->execute([$base, $base, $id]);
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    crm_nota_scrivi(['contatto_id' => (int)$p['contatto_id'], 'trattativa_id' => (int)$p['trattativa_id']], 'preventivo', 'Preventivo ' . $numero . ' «' . crm_vedi((string)$p['titolo']) . '» mandato: ' . crm_cent_testo(crm_dec_cent($p['totale'])) . ' IVA compresa');
}

/**
 * L'impronta del contenuto (sha256 di un JSON in ordine fisso): numero, revisione, titolo, righe, sconto, note, condizioni,
 * validità, totali, chi emette e il cliente. Si scrive all'invio; all'accettazione si ricalcola e si salva con il testo.
 */
function crm_prev_impronta(array $p): string {
    $dati = ['numero' => (string)$p['numero'], 'revisione' => (int)$p['revisione'], 'titolo' => (string)$p['titolo'], 'righe' => json_decode((string)$p['righe'], true) ?: [],
        'sconto_bp' => (int)$p['sconto_bp'], 'note' => (string)$p['note'], 'condizioni' => (string)$p['condizioni'], 'validita' => (string)$p['validita'],
        'imponibile' => (string)$p['imponibile'], 'iva' => (string)$p['iva'], 'totale' => (string)$p['totale'], 'emittente' => json_decode((string)$p['emittente'], true) ?: [], 'cliente' => json_decode((string)$p['cliente'], true) ?: []];
    return hash('sha256', json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/** Il preventivo in testo semplice (quello che il cliente ha davanti quando accetta): resta salvato con l'accettazione. */
function crm_prev_testo(array $p): string {
    $p = isset($p['righe_a']) ? $p : crm_prev_completa($p);
    $c = crm_prev_calcola($p['righe_a'], (int)$p['sconto_bp']);
    $e = $p['emittente_a']; $cl = $p['cliente_a'];
    $t = 'Preventivo ' . crm_prev_numero($p) . ' del ' . ($p['inviato_at'] ? date('d/m/Y', strtotime((string)$p['inviato_at'])) : date('d/m/Y')) . "\n" . crm_vedi((string)$p['titolo']) . "\n\n";
    $t .= 'Da: ' . implode(', ', array_filter([$e['nome'] ?? '', $e['indirizzo'] ?? '', !empty($e['piva']) ? 'P. IVA ' . $e['piva'] : ''])) . "\n";
    $t .= 'Per: ' . implode(', ', array_filter([$cl['nome'] ?? '', $cl['azienda'] ?? '', $cl['email'] ?? ''])) . "\n\n";
    foreach ($c['righe'] as $r) $t .= '- ' . crm_vedi($r['desc']) . ': ' . crm_scalato_testo((int)$r['qta'], 3) . ' x ' . crm_cent_testo((int)$r['prezzo']) . ((int)$r['sconto'] ? ', sconto ' . crm_scalato_testo((int)$r['sconto'], 2) . '%' : '') . ', IVA ' . crm_scalato_testo((int)$r['iva'], 1) . '% = ' . crm_cent_testo((int)$r['netto']) . "\n";
    if ((int)$p['sconto_bp']) $t .= 'Sconto sul totale ' . crm_scalato_testo((int)$p['sconto_bp'], 2) . '%: -' . crm_cent_testo($c['sconto']) . "\n";
    $t .= 'Imponibile: ' . crm_cent_testo($c['imponibile']) . "\nIVA: " . crm_cent_testo($c['iva']) . "\nTotale: " . crm_cent_testo($c['totale']) . "\n";
    $t .= 'Valido fino al ' . ($p['validita'] ? date('d/m/Y', strtotime((string)$p['validita'])) : '') . "\n";
    if (trim((string)$p['note']) !== '') $t .= "\nNote:\n" . crm_vedi((string)$p['note']) . "\n";
    if (trim((string)$p['condizioni']) !== '') $t .= "\nCondizioni:\n" . crm_vedi((string)$p['condizioni']) . "\n";
    return $t;
}

// ------------------------------------------------------------
// La pagina pubblica: aperture, accetta, rifiuta, rinnovo
// ------------------------------------------------------------

/** Il preventivo dal codice del link (mai una bozza). null se non c'è. Senza permessi: vale il codice. */
function crm_prev_da_codice(string $codice): ?array {
    if (!preg_match('/^[a-f0-9]{48}$/', $codice)) return null;
    crm_tabelle_ok();
    $st = db()->prepare('SELECT * FROM ' . tbl('crm_preventivi') . " WHERE codice = ? AND stato <> 'bozza'");
    $st->execute([$codice]);
    $p = $st->fetch();
    return $p ? crm_prev_completa($p) : null;
}

/** Un'apertura della pagina: si conta (stato "visto" la prima volta), ma non per chi è nel pannello né per i robot. */
function crm_prev_vista(array $p, bool $pannello): void {
    if ($pannello) return;
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '' || preg_match('~bot|crawl|spider|slurp|preview|scan|headless|curl|wget|python|monitor|safelinks|proofpoint|mimecast|barracuda~i', $ua)) return;
    db()->prepare("UPDATE " . tbl('crm_preventivi') . " SET viste = viste + 1, ultima_vista = NOW(), visto_at = COALESCE(visto_at, NOW()), stato = IF(stato = 'inviato', 'visto', stato) WHERE id = ?")->execute([$p['id']]);
    if (!$p['visto_at']) {
        crm_nota_scrivi(['contatto_id' => (int)$p['contatto_id'], 'trattativa_id' => (int)$p['trattativa_id']], 'preventivo', 'Preventivo ' . crm_prev_numero($p) . ' aperto dal cliente per la prima volta');
    }
}

/** L'IP di chi accetta o rifiuta (quello che vede il sito, come per i consensi). */
function crm_prev_ip(): string { return mb_substr(function_exists('moduli_ip') ? moduli_ip() : (string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }

/** Il commerciale del preventivo: [id, nome, email]. */
function crm_prev_commerciale(array $p): array {
    $id = (int)$p['commerciale_id'];
    $st = db()->prepare('SELECT id, username, display_name, email FROM ' . tbl('users') . ' WHERE id = ?');
    $st->execute([$id]);
    $u = $st->fetch();
    return ['id' => $u ? (int)$u['id'] : 0, 'nome' => $u ? (string)($u['display_name'] ?: $u['username']) : '', 'email' => $u && filter_var((string)$u['email'], FILTER_VALIDATE_EMAIL) ? (string)$u['email'] : ''];
}

/**
 * Il cliente accetta. Solo se il preventivo è inviato o visto, non scaduto, e non è stato sostituito: un UPDATE condizionato
 * (due clic insieme: uno solo vince). Ritorna [vero, messaggio].
 */
function crm_prev_accetta(string $codice, $nome, $spunta): array {
    $p = crm_prev_da_codice($codice);
    if (!$p) return [false, 'Questo preventivo non c\'è.'];
    if ($p['stato'] === 'accettato') return [false, 'Questo preventivo è già stato accettato il ' . date('d/m/Y', strtotime((string)$p['deciso_at'])) . '.'];
    if ($p['stato'] === 'scaduto') return [false, 'Il preventivo è scaduto il ' . date('d/m/Y', strtotime((string)$p['validita'])) . ' e non si può più accettare: puoi chiedere un rinnovo qui sotto.'];
    if (!in_array($p['stato'], ['inviato', 'visto'], true)) return [false, 'Questo preventivo non si può più accettare (' . mb_strtolower(CRM_PREV_STATI[$p['stato']] ?? $p['stato']) . ').'];
    $n = crm_pulito($nome, 190);
    if (mb_strlen($n) < 3 || !preg_match('/\p{L}/u', $n)) return [false, 'Scrivi il tuo nome e cognome per accettare.'];
    if ((string)$spunta !== '1') return [false, 'Per accettare spunta la casella «' . CRM_PREV_ACCETTO . '».'];
    $testo = CRM_PREV_ACCETTO . "\n\n" . crm_prev_testo($p);
    $impronta = crm_prev_impronta($p);
    $st = db()->prepare("UPDATE " . tbl('crm_preventivi') . " SET stato = 'accettato', deciso_at = NOW(), deciso_nome = ?, deciso_ip = ?, deciso_ua = ?, deciso_impronta = ?, deciso_testo = ?, aggiornato = NOW() WHERE id = ? AND stato IN ('inviato', 'visto') AND validita >= CURDATE()");
    $st->execute([$n, crm_prev_ip(), mb_substr(preg_replace('/[\x00-\x1F\x7F]/', '', (string)($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 255), $impronta, $testo, $p['id']]);
    if ($st->rowCount() !== 1) return [false, 'Questo preventivo non si può più accettare: ricarica la pagina.'];
    $p['deciso_nome'] = $n;
    crm_prev_dopo($p, 'accettato');
    return [true, 'Grazie, ' . crm_vedi($n) . ': il preventivo è accettato. Ti abbiamo mandato una conferma per email.'];
}

/** Il cliente rifiuta, con un motivo facoltativo. */
function crm_prev_rifiuta(string $codice, $motivo): array {
    $p = crm_prev_da_codice($codice);
    if (!$p) return [false, 'Questo preventivo non c\'è.'];
    if (!in_array($p['stato'], ['inviato', 'visto'], true)) return [false, 'Questo preventivo non si può più rifiutare (' . mb_strtolower(CRM_PREV_STATI[$p['stato']] ?? $p['stato']) . ').'];
    $m = crm_pulito($motivo, 500);
    $st = db()->prepare("UPDATE " . tbl('crm_preventivi') . " SET stato = 'rifiutato', deciso_at = NOW(), deciso_ip = ?, deciso_ua = ?, motivo = ?, aggiornato = NOW() WHERE id = ? AND stato IN ('inviato', 'visto') AND validita >= CURDATE()");
    $st->execute([crm_prev_ip(), mb_substr(preg_replace('/[\x00-\x1F\x7F]/', '', (string)($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 255), $m, $p['id']]);
    if ($st->rowCount() !== 1) return [false, 'Questo preventivo non si può più rifiutare: ricarica la pagina.'];
    $p['motivo'] = $m;
    crm_prev_dopo($p, 'rifiutato');
    return [true, 'Abbiamo registrato che non accetti il preventivo. Grazie per avercelo detto.'];
}

/** Il cliente chiede il rinnovo di un preventivo scaduto (una volta al giorno): attività ed email al commerciale. */
function crm_prev_rinnovo(string $codice): array {
    $p = crm_prev_da_codice($codice);
    if (!$p || $p['stato'] !== 'scaduto') return [false, 'Il rinnovo si chiede solo per un preventivo scaduto.'];
    $st = db()->prepare("UPDATE " . tbl('crm_preventivi') . " SET rinnovo_at = NOW() WHERE id = ? AND (rinnovo_at IS NULL OR rinnovo_at < DATE_SUB(NOW(), INTERVAL 1 DAY))");
    $st->execute([$p['id']]);
    if ($st->rowCount() !== 1) return [true, 'La richiesta di rinnovo è già arrivata: ti ricontattiamo presto.'];
    $GLOBALS['crm_sistema'] = true;
    try {
        crm_nota_scrivi(['contatto_id' => (int)$p['contatto_id'], 'trattativa_id' => (int)$p['trattativa_id']], 'preventivo', 'Il cliente chiede il rinnovo del preventivo scaduto ' . crm_prev_numero($p));
        crm_compito_salva(0, ['tipo' => 'scrivi', 'titolo' => 'Rinnovo chiesto: preventivo ' . crm_prev_numero($p), 'contatto_id' => (int)$p['contatto_id'], 'trattativa_id' => (int)$p['trattativa_id'], 'commerciale_id' => (int)$p['commerciale_id'], 'scadenza' => date('Y-m-d'), 'ora' => date('H:i')], 'preventivo ' . crm_prev_numero($p), true);
    } finally { $GLOBALS['crm_sistema'] = false; }
    $u = crm_prev_commerciale($p);
    $a = $u['email'] ?: (function_exists('posta_notifica_email') ? posta_notifica_email() : '');
    if ($a !== '') posta_invia($a, 'Rinnovo chiesto: preventivo ' . crm_prev_numero($p), crm_prev_email_html('Il cliente chiede il rinnovo', 'Il preventivo ' . crm_prev_numero($p) . ' «' . crm_vedi((string)$p['titolo']) . '» è scaduto il ' . date('d/m/Y', strtotime((string)$p['validita'])) . ' e il cliente chiede di rinnovarlo. Nel CRM trovi l\'attività: fai una revisione con la data nuova e mandala.', crm_prev_url_pannello($p)), moduli_intestazioni(), 'crm');
    return [true, 'Richiesta mandata: ti ricontattiamo con un preventivo aggiornato.'];
}

/** L'indirizzo del preventivo nel pannello (per le email interne). */
function crm_prev_url_pannello(array $p): string {
    return rtrim((string)cms_url_sito(), '/') . '/admin/addon-pagina.php?a=crm&p=preventivi&id=' . (int)$p['id'];
}

/** Un'email semplice (titolo, testo, pulsante facoltativo). */
function crm_prev_email_html(string $titolo, string $testo, string $url = '', string $pulsante = 'Apri nel CRM'): string {
    return '<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.5;color:#1d2433;max-width:600px"><h2 style="font-size:18px">' . h($titolo) . '</h2><p>' . nl2br(h($testo)) . '</p>'
        . ($url !== '' ? '<p><a href="' . h($url) . '" style="background:#2348c9;color:#fff;padding:10px 16px;border-radius:6px;text-decoration:none;display:inline-block">' . h($pulsante) . '</a></p>' : '') . '</div>';
}

/** Dopo l'accettazione o il rifiuto: trattativa, nota, attività, email, evento, innesco. Senza utente collegato (crm_sistema). */
function crm_prev_dopo(array $p, string $esito): void {
    $GLOBALS['crm_sistema'] = true;
    try {
        $num = crm_prev_numero($p);
        $t = crm_trattativa((int)$p['trattativa_id']);
        $rif = ['contatto_id' => (int)$p['contatto_id'], 'trattativa_id' => (int)$p['trattativa_id']];
        $tipo = $esito === 'accettato' ? 'vinta' : 'persa';
        $fase = 0;
        foreach (crm_fasi() as $f) if ($f['tipo'] === $tipo) { $fase = $f['id']; break; }
        if ($esito === 'accettato') {
            crm_nota_scrivi($rif, 'preventivo', 'Preventivo ' . $num . ' accettato online da ' . crm_vedi((string)$p['deciso_nome']) . ': ' . crm_cent_testo(crm_dec_cent($p['totale'])) . ' IVA compresa');
            if ($t) {
                db()->prepare('UPDATE ' . tbl('crm_trattative') . ' SET valore = ?, aggiornato = NOW() WHERE id = ?')->execute([(string)$p['imponibile'], (int)$t['id']]);
                if ($fase && $fase !== (int)$t['fase_id']) {
                    crm_trattativa_sposta_sistema((int)$t['id'], $fase);
                    crm_nota_scrivi($rif + ['azienda_id' => (int)$t['azienda_id']], 'fase', 'Trattativa «' . crm_vedi($t['titolo']) . '»: da «' . crm_fase_nome((int)$t['fase_id']) . '» a «' . crm_fase_nome($fase) . '» (preventivo ' . $num . ' accettato)');
                    crm_innesco('crm_fase', $fase, (int)$p['contatto_id']);
                }
            }
            crm_compito_salva(0, ['tipo' => 'scrivi', 'titolo' => 'Preventivo ' . $num . ' accettato: avvia il lavoro', 'contatto_id' => (int)$p['contatto_id'], 'trattativa_id' => (int)$p['trattativa_id'], 'commerciale_id' => (int)$p['commerciale_id'], 'scadenza' => date('Y-m-d'), 'ora' => date('H:i')], 'preventivo ' . $num, true);
        } else {
            $motivo = trim((string)$p['motivo']) !== '' ? 'Preventivo rifiutato online: ' . crm_vedi((string)$p['motivo']) : 'Preventivo rifiutato online, senza un motivo';
            crm_nota_scrivi($rif, 'preventivo', 'Preventivo ' . $num . ' rifiutato online' . (trim((string)$p['motivo']) !== '' ? '. Motivo: ' . crm_vedi((string)$p['motivo']) : ''));
            if ($t && $fase && $fase !== (int)$t['fase_id']) {
                crm_trattativa_sposta_sistema((int)$t['id'], $fase);
                db()->prepare('UPDATE ' . tbl('crm_trattative') . ' SET motivo_persa = ? WHERE id = ?')->execute([mb_substr($motivo, 0, 255), (int)$t['id']]);
                crm_nota_scrivi($rif + ['azienda_id' => (int)$t['azienda_id']], 'fase', 'Trattativa «' . crm_vedi($t['titolo']) . '»: da «' . crm_fase_nome((int)$t['fase_id']) . '» a «' . crm_fase_nome($fase) . '». Motivo: ' . $motivo);
                crm_innesco('crm_fase', $fase, (int)$p['contatto_id']);
            }
            crm_compito_salva(0, ['tipo' => 'chiama', 'titolo' => 'Preventivo ' . $num . ' rifiutato: senti il cliente', 'contatto_id' => (int)$p['contatto_id'], 'trattativa_id' => (int)$p['trattativa_id'], 'commerciale_id' => (int)$p['commerciale_id'], 'scadenza' => date('Y-m-d'), 'ora' => date('H:i')], 'preventivo ' . $num, true);
        }
    } catch (Throwable $e) { error_log('crm, preventivo ' . $esito . ': ' . $e->getMessage());
    } finally { $GLOBALS['crm_sistema'] = false; }
    // Le email: al commerciale (o all'indirizzo degli avvisi) sempre; al cliente la conferma dell'accettazione.
    try {
        $u = crm_prev_commerciale($p);
        $a = $u['email'] ?: (function_exists('posta_notifica_email') ? posta_notifica_email() : '');
        $num = crm_prev_numero($p);
        if ($a !== '') {
            $txt = $esito === 'accettato' ? 'Il preventivo ' . $num . ' «' . crm_vedi((string)$p['titolo']) . '» (' . crm_cent_testo(crm_dec_cent($p['totale'])) . ' IVA compresa) è stato accettato online da ' . crm_vedi((string)$p['deciso_nome']) . ' il ' . date('d/m/Y \a\l\l\e H:i') . '. La trattativa è passata a vinta e nel CRM trovi l\'attività per avviare il lavoro.'
                : 'Il preventivo ' . $num . ' «' . crm_vedi((string)$p['titolo']) . '» è stato rifiutato online' . (trim((string)$p['motivo']) !== '' ? ', con questo motivo: ' . crm_vedi((string)$p['motivo']) : ', senza un motivo') . '. La trattativa è passata a persa e nel CRM trovi l\'attività per sentire il cliente.';
            posta_invia($a, 'Preventivo ' . $num . ' ' . $esito . ($esito === 'accettato' ? '!' : ''), crm_prev_email_html('Preventivo ' . $num . ' ' . $esito, $txt, crm_prev_url_pannello($p)), moduli_intestazioni(), 'crm');
        }
        $cl = json_decode((string)$p['cliente'], true) ?: [];
        if ($esito === 'accettato' && filter_var((string)($cl['email'] ?? ''), FILTER_VALIDATE_EMAIL)) {
            $em = crm_emittente();
            $txt = 'Grazie, ' . crm_vedi((string)$p['deciso_nome']) . ": abbiamo ricevuto l'accettazione del preventivo " . $num . ' «' . crm_vedi((string)$p['titolo']) . '», per ' . crm_cent_testo(crm_dec_cent($p['totale'])) . ' IVA compresa, il ' . date('d/m/Y \a\l\l\e H:i') . ".\n\nLa pagina del preventivo resta a questo indirizzo, anche per stamparlo. " . ($u['nome'] !== '' ? $u['nome'] . ' ti ricontatta' : 'Ti ricontattiamo') . ' a breve per i prossimi passi.' . "\n\n" . ($em['nome'] ?? '');
            posta_invia((string)$cl['email'], 'Preventivo ' . $num . ' accettato: grazie', crm_prev_email_html('Preventivo ' . $num . ' accettato', $txt, crm_prev_link((string)$p['codice']), 'Rivedi il preventivo'), moduli_intestazioni(), 'crm');
        }
    } catch (Throwable $e) { error_log('crm, email del preventivo: ' . $e->getMessage()); }
    // Per chi ascolta (altri addon) e per le automazioni (innesco crm_preventivo: 1 accettato, 2 rifiutato).
    $dati = ['id' => (int)$p['id'], 'numero' => crm_prev_numero($p), 'contatto_id' => (int)$p['contatto_id'], 'trattativa_id' => (int)$p['trattativa_id'], 'imponibile' => (string)$p['imponibile'], 'totale' => (string)$p['totale']];
    try { cms_evento($esito === 'accettato' ? 'preventivo_accettato' : 'preventivo_rifiutato', $dati); } catch (Throwable $e) { error_log('crm, evento del preventivo: ' . $e->getMessage()); }
    crm_innesco('crm_preventivo', $esito === 'accettato' ? 1 : 2, (int)$p['contatto_id']);
}

/** Il giro di ogni giorno: i preventivi oltre la validità diventano "scaduto" (con la nota nella cronologia). */
function crm_preventivi_scadenze(): string {
    crm_tabelle_ok();
    $st = db()->query("SELECT id, numero, contatto_id, trattativa_id FROM " . tbl('crm_preventivi') . " WHERE stato IN ('inviato', 'visto') AND validita < CURDATE() LIMIT 500");
    $n = 0;
    foreach ($st->fetchAll() as $p) {
        $u = db()->prepare("UPDATE " . tbl('crm_preventivi') . " SET stato = 'scaduto', aggiornato = NOW() WHERE id = ? AND stato IN ('inviato', 'visto')");
        $u->execute([(int)$p['id']]);
        if ($u->rowCount()) { $n++; crm_nota_scrivi(['contatto_id' => (int)$p['contatto_id'], 'trattativa_id' => (int)$p['trattativa_id']], 'preventivo', 'Preventivo ' . $p['numero'] . ' scaduto senza risposta'); }
    }
    return $n ? "preventivi scaduti: $n" : '';
}
