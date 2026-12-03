<?php
/**
 * Hubble, la console (2.62.0): l'organizzazione del lavoro del tecnico. Manuale tecnico 59.30-59.33.
 *
 * Richieste di Danilo (3 dicembre 2026, "Fai tutto"):
 *  - note e promemoria per sito: un testo libero del tecnico ("cliente pignolo, aggiornare di sera") e promemoria con una data e un testo;
 *    il giorno del promemoria esce in Riepilogo, "Da fare adesso", e nel dettaglio del sito, e parte una sola email al tecnico. Fatto ed
 *    Elimina. Il cliente in sola lettura non vede mai né le note né i promemoria (e nemmeno le etichette: sono il lavoro del tecnico);
 *  - etichette (gruppi): il tecnico crea etichette con un colore di una tavolozza fissa (testo bianco, contrasto almeno 5:1) e le mette ai
 *    suoi siti, anche più di una per sito; il filtro per etichetta nella sezione Siti e nel Riepilogo (che rifà i conti), "Seleziona tutto il
 *    gruppo" per lanciare aggiornamento, pulizia o copia su un gruppo intero, con i limiti e le conferme di sempre;
 *  - finestra di manutenzione per sito: giorni e ore permessi, nel fuso del tecnico (Europe/Rome di partenza). Aggiornamento, pulizia e
 *    copia (dal dettaglio, in blocco, la copia settimanale) partono solo dentro la finestra: fuori il comando resta nella console con lo
 *    stato 'finestra' ("in attesa della finestra") e parte quando si apre, sia con la chiamata diretta (hc_finestre_giro(), dal giro
 *    frequente) sia nella risposta al rapporto (hc_comandi_da_consegnare(), console.php). "Aggiorna comunque" e "Ignora la finestra" (con la
 *    seconda conferma) la saltano: il comando porta fuori_finestra = 1. Il rapporto e i controlli della console non hanno finestra. Una
 *    finestra facoltativa per i siti nuovi dell'account (hc_account.finestra_nuovi), copiata in hc_siti.finestra al collegamento.
 *    I controlli del sito (pacchetto ufficiale, firma, copia prima, controllo dopo) non cambiano: il protocollo non cambia sul filo,
 *    cambia solo quando la console consegna. Gli aggiornamenti automatici della notte li decide il sito con la sua ora: la console li
 *    mostra accanto alla finestra, ma non li sposta.
 *
 * Tabelle (in hc_tabelle()): hc_promemoria, hc_etichette, hc_sito_etichette. Colonne (in hc_colonne()): hc_siti.note, note_agg, finestra;
 * hc_account.fuso, finestra_nuovi; hc_comandi.fuori_finestra, provato; hc_lanci.fuori_finestra; hc_lancio_siti.fuori_finestra.
 * Tutto si legge e si scrive sempre con l'account: una nota, un promemoria o un'etichetta di un altro account non si vede e non si cambia.
 * Questo file lo carica console.php in fondo (dopo salute.php): usa le sue funzioni.
 */

const HC_NOTA_MAX = 2000;          // caratteri delle note di un sito
const HC_PROMEMORIA_TESTO = 200;   // caratteri di un promemoria
const HC_PROMEMORIA_MAX = 50;      // promemoria da fare per sito
const HC_PROMEMORIA_ANNI = 5;      // la data più lontana di un promemoria
const HC_ETICHETTE_MAX = 50;       // etichette per account
const HC_ETICHETTA_NOME = 40;      // caratteri del nome di un'etichetta
const HC_FUSO = 'Europe/Rome';     // il fuso di partenza del tecnico
const HC_FINESTRA_TIPI = ['aggiorna', 'pulisci', 'copia']; // i comandi che rispettano la finestra (il rapporto no)
const HC_FINESTRA_RIPROVA = 15;    // minuti fra due chiamate dirette a un sito non raggiungibile, a finestra aperta
/** La tavolozza fissa delle etichette: testo bianco su questi fondi, contrasto misurato da 5,4:1 (ciano) a 10,3:1 (grigio). */
const HC_COLORI = ['blu' => 'Blu', 'verde' => 'Verde', 'viola' => 'Viola', 'arancio' => 'Arancio', 'rosso' => 'Rosso', 'ciano' => 'Ciano', 'rosa' => 'Rosa', 'oro' => 'Oro', 'grigio' => 'Grigio'];
const HC_GIORNI_SETT = [1 => 'lunedì', 2 => 'martedì', 3 => 'mercoledì', 4 => 'giovedì', 5 => 'venerdì', 6 => 'sabato', 7 => 'domenica'];
const HC_MESI = [1 => 'gennaio', 2 => 'febbraio', 3 => 'marzo', 4 => 'aprile', 5 => 'maggio', 6 => 'giugno', 7 => 'luglio', 8 => 'agosto', 9 => 'settembre', 10 => 'ottobre', 11 => 'novembre', 12 => 'dicembre'];

// ------------------------------------------------------------ Testi su più righe

/** Un testo su più righe (le note): a capo tenuti, senza caratteri di controllo (anche quelli che girano il verso del testo) e senza caratteri a 4 byte, lungo al massimo $max. */
function hc_testo_righe(string $s, int $max): string {
    $s = mb_convert_encoding($s, 'UTF-8', 'UTF-8');
    $s = str_replace(["\r\n", "\r", "\t"], ["\n", "\n", ' '], $s);
    $s = (string)preg_replace('/[\x00-\x09\x0B-\x1F\x7F\x{200E}\x{200F}\x{202A}-\x{202E}\x{2028}\x{2029}\x{2066}-\x{2069}\x{10000}-\x{10FFFF}]/u', '', $s);
    $s = (string)preg_replace("/\n{3,}/", "\n\n", $s);
    return mb_substr(trim($s), 0, $max);
}

// ------------------------------------------------------------ Il fuso del tecnico

/** Il fuso di un account (Europe/Rome se manca o non è valido). */
function hc_fuso_nome(?array $a): string {
    $f = (string)($a['fuso'] ?? '');
    return $f !== '' && in_array($f, timezone_identifiers_list(), true) ? $f : HC_FUSO;
}

function hc_fuso(?array $a): DateTimeZone {
    return new DateTimeZone(hc_fuso_nome($a));
}

/** Il fuso del tecnico proprietario di un sito (una lettura per tecnico per richiesta). */
function hc_fuso_sito(array $s): DateTimeZone {
    $t = (int)($s['tecnico_id'] ?? 0);
    if (!isset($GLOBALS['hc_fusi'][$t])) $GLOBALS['hc_fusi'][$t] = hc_fuso_nome($t ? hc_account($t) : null);
    return new DateTimeZone($GLOBALS['hc_fusi'][$t]);
}

/** Oggi (AAAA-MM-GG) nel fuso dato. */
function hc_oggi_in(DateTimeZone $tz, ?int $ts = null): string {
    return (new DateTimeImmutable('@' . ($ts ?? time())))->setTimezone($tz)->format('Y-m-d');
}

/** "lunedì 7 dicembre alle 22:00" (nel fuso dato). */
function hc_quando_it(int $ts, DateTimeZone $tz, bool $ora = true): string {
    $d = (new DateTimeImmutable('@' . $ts))->setTimezone($tz);
    return HC_GIORNI_SETT[(int)$d->format('N')] . ' ' . (int)$d->format('j') . ' ' . HC_MESI[(int)$d->format('n')] . ($ora ? ' alle ' . $d->format('H:i') : '');
}

// ------------------------------------------------------------ La finestra di manutenzione

/** Un orario "HH:MM" in minuti dalla mezzanotte, oppure null se non è valido. */
function hc_minuti(string $hm): ?int {
    if (!preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9])$/', $hm, $m)) return null;
    return (int)$m[1] * 60 + (int)$m[2];
}

function hc_hm(int $min): string {
    return sprintf('%02d:%02d', intdiv($min, 60) % 24, $min % 60);
}

/** La finestra salvata (JSON {"g":[1..7],"da":min,"a":min}), oppure null = nessuna finestra (sempre). Dati rotti valgono "nessuna". */
function hc_finestra_leggi(?string $json): ?array {
    $j = json_decode((string)$json, true);
    if (!is_array($j) || !is_array($j['g'] ?? null)) return null;
    $g = array_values(array_unique(array_filter(array_map('intval', $j['g']), fn($x) => $x >= 1 && $x <= 7)));
    sort($g);
    $da = (int)($j['da'] ?? -1); $a = (int)($j['a'] ?? -1);
    if (!$g || $da < 0 || $da > 1439 || $a < 0 || $a > 1439) return null;
    return ['g' => $g, 'da' => $da, 'a' => $a];
}

function hc_finestra_json(?array $f): string {
    return $f ? json_encode(['g' => array_values($f['g']), 'da' => (int)$f['da'], 'a' => (int)$f['a']]) : '';
}

/**
 * La finestra scritta in un modulo: $modo 'sempre' (nessuna finestra) o 'finestra' con i giorni (1-7) e gli orari "HH:MM".
 * Ritorna la finestra (o null per "sempre"), oppure lancia il motivo in parole semplici.
 */
function hc_finestra_da_modulo(string $modo, mixed $giorni, string $da, string $a): ?array {
    if ($modo === 'sempre') return null;
    if ($modo !== 'finestra') throw new RuntimeException('Scegli "Sempre" oppure "Solo in questi giorni e orari".');
    $g = [];
    foreach (is_array($giorni) ? array_slice($giorni, 0, 7) : [] as $x) if (is_string($x) && preg_match('/^[1-7]$/', $x)) $g[] = (int)$x;
    $g = array_values(array_unique($g));
    sort($g);
    if (!$g) throw new RuntimeException('Scegli almeno un giorno della finestra di manutenzione.');
    $m1 = hc_minuti($da); $m2 = hc_minuti($a);
    if ($m1 === null || $m2 === null) throw new RuntimeException('Scrivi l\'ora di inizio e di fine della finestra come 22:00 (ore e minuti).');
    return ['g' => $g, 'da' => $m1, 'a' => $m2];
}

/** La finestra in parole: "dal lunedì al venerdì, dalle 22:00 alle 06:00 del giorno dopo"; "sempre" senza finestra. */
function hc_finestra_testo(?array $f): string {
    if (!$f) return 'sempre, a qualsiasi ora';
    $g = $f['g'];
    if (count($g) === 7) $giorni = 'tutti i giorni';
    elseif ($g === [1, 2, 3, 4, 5]) $giorni = 'dal lunedì al venerdì';
    elseif ($g === [6, 7]) $giorni = 'il sabato e la domenica';
    else {
        $n = array_map(fn($x) => HC_GIORNI_SETT[$x], $g);
        $giorni = count($n) === 1 ? 'il ' . $n[0] : implode(', ', array_slice($n, 0, -1)) . ' e ' . end($n);
    }
    if ($f['da'] === $f['a']) return $giorni . ', tutto il giorno';
    return $giorni . ', dalle ' . hc_hm($f['da']) . ' alle ' . hc_hm($f['a']) . ($f['a'] < $f['da'] ? ' del giorno dopo' : '');
}

/** La finestra è aperta adesso (o a $ts)? Senza finestra sempre. Una finestra che passa la mezzanotte appartiene al giorno in cui comincia. */
function hc_finestra_aperta(?array $f, DateTimeZone $tz, ?int $ts = null): bool {
    if (!$f) return true;
    $d = (new DateTimeImmutable('@' . ($ts ?? time())))->setTimezone($tz);
    $dow = (int)$d->format('N'); $m = (int)$d->format('G') * 60 + (int)$d->format('i');
    $ieri = $dow === 1 ? 7 : $dow - 1;
    if ($f['da'] === $f['a']) return in_array($dow, $f['g'], true);
    if ($f['da'] < $f['a']) return in_array($dow, $f['g'], true) && $m >= $f['da'] && $m < $f['a'];
    return (in_array($dow, $f['g'], true) && $m >= $f['da']) || (in_array($ieri, $f['g'], true) && $m < $f['a']);
}

/** Quando si apre la prossima volta (timestamp; adesso se è aperta; null senza finestra). */
function hc_finestra_prossima(?array $f, DateTimeZone $tz, ?int $ts = null): ?int {
    if (!$f) return null;
    $ts = $ts ?? time();
    if (hc_finestra_aperta($f, $tz, $ts)) return $ts;
    $oggi = (new DateTimeImmutable('@' . $ts))->setTimezone($tz)->setTime(0, 0);
    for ($i = 0; $i <= 8; $i++) {
        $g = $oggi->modify('+' . $i . ' days');
        if (!in_array((int)$g->format('N'), $f['g'], true)) continue;
        $inizio = $g->setTime(intdiv($f['da'], 60), $f['da'] % 60)->getTimestamp();
        if ($inizio > $ts) return $inizio;
    }
    return null;
}

/** La finestra di un sito (null = nessuna). */
function hc_finestra_di(array $s): ?array {
    return hc_finestra_leggi((string)($s['finestra'] ?? ''));
}

/** La finestra del sito è aperta adesso? (nel fuso del suo tecnico) */
function hc_sito_in_finestra(array $s, ?int $ts = null): bool {
    $f = hc_finestra_di($s);
    return !$f || hc_finestra_aperta($f, hc_fuso_sito($s), $ts);
}

/** "lunedì 7 dicembre alle 22:00": quando si apre la finestra del sito ('' se è aperta o non c'è). */
function hc_sito_finestra_apre(array $s): string {
    $f = hc_finestra_di($s);
    if (!$f) return '';
    $tz = hc_fuso_sito($s);
    if (hc_finestra_aperta($f, $tz)) return '';
    $p = hc_finestra_prossima($f, $tz);
    return $p ? hc_quando_it($p, $tz) : '';
}

/** Il comando di questo tipo deve aspettare la finestra di questo sito? */
function hc_finestra_aspetta(array $s, string $tipo): bool {
    return in_array($tipo, HC_FINESTRA_TIPI, true) && !hc_sito_in_finestra($s);
}

/** La frase dello stato della finestra di un sito: "dentro la finestra" o "fuori: si apre ...". */
function hc_finestra_stato(array $s): string {
    $f = hc_finestra_di($s);
    if (!$f) return 'nessuna finestra: i comandi partono subito';
    $apre = hc_sito_finestra_apre($s);
    return $apre === '' ? 'adesso è aperta: i comandi partono subito' : 'adesso è chiusa: i comandi aspettano e partono ' . $apre;
}

/** Salva la finestra di un sito del tecnico. */
function hc_finestra_salva(array $s, ?array $f): void {
    db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET finestra = ? WHERE id = ?')->execute([hc_finestra_json($f), (int)$s['id']]);
}

/**
 * Il giro frequente: i comandi fermi per la finestra dei siti la cui finestra adesso è aperta partono con la chiamata diretta. Un sito
 * che non risponde riceve il comando con il prossimo rapporto, come sempre (stato 'in_attesa'): se quel rapporto arriva a finestra di
 * nuovo chiusa, il comando torna 'finestra' (hc_comandi_da_consegnare) e si riprova alla prossima apertura, non prima di
 * HC_FINESTRA_RIPROVA minuti. Mai per i siti oltre il limite. Ritorna la riga per il registro del giro.
 */
function hc_finestre_giro(int $max = 30, float $secondi = 40): string {
    hc_schema();
    $inizio = microtime(true); $n = 0;
    $st = db()->query('SELECT c.id, c.tipo, c.forza, c.sito FROM ' . tbl('hc_comandi') . ' c WHERE c.stato = \'finestra\' AND (c.provato IS NULL OR c.provato < DATE_SUB(NOW(), INTERVAL ' . HC_FINESTRA_RIPROVA . ' MINUTE)) ORDER BY c.creato LIMIT 200');
    $prova = db()->prepare('UPDATE ' . tbl('hc_comandi') . ' SET provato = NOW() WHERE id = ? AND stato = \'finestra\'');
    $dato = db()->prepare('UPDATE ' . tbl('hc_comandi') . ' SET stato = \'consegnato\', consegnato = NOW(), via = \'diretto\' WHERE id = ? AND stato = \'finestra\'');
    $attesa = db()->prepare('UPDATE ' . tbl('hc_comandi') . ' SET stato = \'in_attesa\' WHERE id = ? AND stato = \'finestra\'');
    foreach ($st->fetchAll() as $c) {
        if ($n >= $max || microtime(true) - $inizio > $secondi) break;
        $s = hc_sito((int)$c['sito']);
        if (!$s || hc_sito_ridotto($s) || !hc_sito_in_finestra($s)) continue;
        $prova->execute([$c['id']]);
        if ($prova->rowCount() !== 1) continue;
        $n++;
        $r = hc_comando_diretto($s, (string)$c['id'], (string)$c['tipo'], (int)$c['forza'] === 1 && $c['tipo'] === 'aggiorna');
        if ($r['codice'] >= 200 && $r['codice'] < 300) $dato->execute([$c['id']]);
        elseif ($r['codice'] === 410) hc_sito_togli((int)$s['id']);
        else $attesa->execute([$c['id']]);
    }
    return $n ? "$n comandi partiti all'apertura della finestra" : '';
}

// ------------------------------------------------------------ Note e promemoria

/** Salva le note del tecnico su un suo sito. */
function hc_note_salva(array $s, string $note): void {
    db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET note = ?, note_agg = NOW() WHERE id = ?')->execute([hc_testo_righe($note, HC_NOTA_MAX), (int)$s['id']]);
}

/** I promemoria di un sito: da fare (per data) oppure fatti (gli ultimi $quanti). */
function hc_promemoria_di(int $sito, bool $fatti = false, int $quanti = 100): array {
    hc_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('hc_promemoria') . ' WHERE sito = ? AND fatto IS ' . ($fatti ? 'NOT NULL ORDER BY fatto DESC' : 'NULL ORDER BY giorno, id') . ' LIMIT ' . max(1, min(200, $quanti)));
    $st->execute([$sito]);
    return $st->fetchAll();
}

/** Un promemoria nuovo per un sito del tecnico: data AAAA-MM-GG da oggi (nel suo fuso) a HC_PROMEMORIA_ANNI anni, testo non vuoto. */
function hc_promemoria_aggiungi(array $s, array $a, string $giorno, string $testo): void {
    $testo = hc_testo($testo, HC_PROMEMORIA_TESTO);
    if ($testo === '') throw new RuntimeException('Scrivi il testo del promemoria (per esempio: "rinnovare il dominio").');
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $giorno);
    if (!$d || $d->format('Y-m-d') !== $giorno) throw new RuntimeException('Scegli il giorno del promemoria dal calendario.');
    $oggi = hc_oggi_in(hc_fuso($a));
    if ($giorno < $oggi) throw new RuntimeException('Il giorno del promemoria è già passato: scegli oggi o un giorno che viene.');
    if ($giorno > date('Y-m-d', strtotime($oggi . ' +' . HC_PROMEMORIA_ANNI . ' years'))) throw new RuntimeException('Il promemoria può stare al massimo fra ' . HC_PROMEMORIA_ANNI . ' anni.');
    $n = db()->prepare('SELECT COUNT(*) FROM ' . tbl('hc_promemoria') . ' WHERE sito = ? AND fatto IS NULL');
    $n->execute([(int)$s['id']]);
    if ((int)$n->fetchColumn() >= HC_PROMEMORIA_MAX) throw new RuntimeException('Per questo sito ci sono già ' . HC_PROMEMORIA_MAX . ' promemoria da fare: segna fatti o elimina quelli che non servono più.');
    db()->prepare('INSERT INTO ' . tbl('hc_promemoria') . ' (sito, account_id, giorno, testo, creato) VALUES (?, ?, ?, ?, NOW())')->execute([(int)$s['id'], (int)$a['id'], $giorno, $testo]);
}

/** Segna fatto un promemoria del sito (solo se è di quel sito). */
function hc_promemoria_fatto(int $sito, int $id): bool {
    $st = db()->prepare('UPDATE ' . tbl('hc_promemoria') . ' SET fatto = NOW() WHERE id = ? AND sito = ? AND fatto IS NULL');
    $st->execute([$id, $sito]);
    return $st->rowCount() > 0;
}

function hc_promemoria_elimina(int $sito, int $id): bool {
    $st = db()->prepare('DELETE FROM ' . tbl('hc_promemoria') . ' WHERE id = ? AND sito = ?');
    $st->execute([$id, $sito]);
    return $st->rowCount() > 0;
}

/**
 * I promemoria arrivati (il giorno è oggi o è passato, nel fuso del tecnico, e non sono fatti) dei siti completi di un tecnico, per
 * "Da fare adesso". $siti limita agli id dati (il filtro per etichetta del Riepilogo). Ogni riga ha anche sito_id e nome del sito.
 */
function hc_promemoria_arrivati(array $a, ?array $siti = null): array {
    hc_schema();
    if ($siti !== null && !$siti) return [];
    $oggi = hc_oggi_in(hc_fuso($a));
    $st = db()->prepare('SELECT p.*, s.sito_id, s.nome, s.tecnico_id FROM ' . tbl('hc_promemoria') . ' p JOIN ' . tbl('hc_siti') . ' s ON s.id = p.sito
        WHERE s.tecnico_id = ? AND p.fatto IS NULL AND p.giorno <= ? ORDER BY p.giorno, p.id LIMIT 200');
    $st->execute([(int)$a['id'], $oggi]);
    $out = [];
    foreach ($st->fetchAll() as $r) {
        if ($siti !== null && !in_array((int)$r['sito'], $siti, true)) continue;
        if (hc_sito_ridotto(['id' => $r['sito'], 'tecnico_id' => $r['tecnico_id']])) continue;
        $out[] = $r;
    }
    return $out;
}

/** "oggi", "da ieri", "dal 3 dicembre": da quando un promemoria è arrivato. */
function hc_promemoria_da(string $giorno, string $oggi): string {
    if ($giorno === $oggi) return 'oggi';
    if ($giorno === date('Y-m-d', strtotime($oggi . ' -1 day'))) return 'da ieri';
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $giorno);
    return $d ? 'dal ' . (int)$d->format('j') . ' ' . HC_MESI[(int)$d->format('n')] : '';
}

/**
 * Il giro frequente: un'email al tecnico per ogni promemoria arrivato e non ancora mandato (una volta sola: colonna mandato). Il giorno
 * si conta nel fuso del tecnico. Niente email per i siti oltre il limite (si mandano quando tornano completi). Ritorna la riga del registro.
 */
function hc_promemoria_giro(int $max = 30): string {
    hc_schema();
    require_once __DIR__ . '/controlli.php';
    $st = db()->query('SELECT p.*, s.tecnico_id FROM ' . tbl('hc_promemoria') . ' p JOIN ' . tbl('hc_siti') . ' s ON s.id = p.sito
        WHERE p.fatto IS NULL AND p.mandato IS NULL AND p.giorno <= DATE_ADD(CURDATE(), INTERVAL 1 DAY) ORDER BY p.giorno, p.id LIMIT 300');
    $segna = db()->prepare('UPDATE ' . tbl('hc_promemoria') . ' SET mandato = NOW() WHERE id = ? AND mandato IS NULL');
    $n = 0;
    foreach ($st->fetchAll() as $p) {
        if ($n >= $max) break;
        $a = hc_account((int)$p['tecnico_id']);
        if (!$a || (string)$p['giorno'] > hc_oggi_in(hc_fuso($a))) continue;
        $s = hc_sito((int)$p['sito']);
        if (!$s || hc_sito_ridotto($s)) continue;
        $segna->execute([(int)$p['id']]);
        if ($segna->rowCount() !== 1) continue;
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$p['giorno']);
        hc_avvisa($s, 'Promemoria', 'Un promemoria per oggi', '<p><b>' . h((string)$p['testo']) . '</b></p><p>Il promemoria che hai scritto nella console per ' . ($d ? h(HC_GIORNI_SETT[(int)$d->format('N')] . ' ' . (int)$d->format('j') . ' ' . HC_MESI[(int)$d->format('n')]) : 'oggi') . '. Quando l\'hai fatto, nella console premi "Fatto": non te lo ricordiamo più.</p>');
        $n++;
    }
    return $n ? "$n promemoria mandati" : '';
}

// ------------------------------------------------------------ Etichette

/** Le etichette di un account, con quanti siti le hanno, per nome. */
function hc_etichette_di(int $account): array {
    hc_schema();
    $st = db()->prepare('SELECT e.*, (SELECT COUNT(*) FROM ' . tbl('hc_sito_etichette') . ' x JOIN ' . tbl('hc_siti') . ' s ON s.id = x.sito WHERE x.etichetta = e.id AND s.tecnico_id = e.account_id) AS siti
        FROM ' . tbl('hc_etichette') . ' e WHERE e.account_id = ? ORDER BY e.nome, e.id');
    $st->execute([$account]);
    return $st->fetchAll();
}

/** Un'etichetta dell'account, oppure null (anche se è di un altro). */
function hc_etichetta(int $account, int $id): ?array {
    if ($id <= 0) return null;
    hc_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('hc_etichette') . ' WHERE id = ? AND account_id = ?');
    $st->execute([$id, $account]);
    return $st->fetch() ?: null;
}

/** Crea ($id 0) o cambia un'etichetta dell'account: nome (non vuoto, unico per l'account) e colore della tavolozza. Ritorna l'id. */
function hc_etichetta_salva(int $account, int $id, string $nome, string $colore): int {
    hc_schema();
    $nome = hc_testo($nome, HC_ETICHETTA_NOME);
    if ($nome === '') throw new RuntimeException('Scrivi il nome dell\'etichetta (per esempio: "negozi" o "clienti di Marco").');
    if (!isset(HC_COLORI[$colore])) throw new RuntimeException('Scegli uno dei colori della tavolozza.');
    $doppio = db()->prepare('SELECT id FROM ' . tbl('hc_etichette') . ' WHERE account_id = ? AND nome = ? AND id <> ?');
    $doppio->execute([$account, $nome, $id]);
    if ($doppio->fetchColumn()) throw new RuntimeException('Hai già un\'etichetta che si chiama «' . $nome . '»: scegli un altro nome.');
    if ($id > 0) {
        if (!hc_etichetta($account, $id)) throw new RuntimeException('Questa etichetta non c\'è più.');
        db()->prepare('UPDATE ' . tbl('hc_etichette') . ' SET nome = ?, colore = ? WHERE id = ? AND account_id = ?')->execute([$nome, $colore, $id, $account]);
        return $id;
    }
    $n = db()->prepare('SELECT COUNT(*) FROM ' . tbl('hc_etichette') . ' WHERE account_id = ?');
    $n->execute([$account]);
    if ((int)$n->fetchColumn() >= HC_ETICHETTE_MAX) throw new RuntimeException('Hai già ' . HC_ETICHETTE_MAX . ' etichette: elimina quelle che non usi più.');
    db()->prepare('INSERT INTO ' . tbl('hc_etichette') . ' (account_id, nome, colore, creato) VALUES (?, ?, ?, NOW())')->execute([$account, $nome, $colore]);
    return (int)db()->lastInsertId();
}

/** Elimina un'etichetta dell'account (e la toglie dai siti). I siti restano come sono. */
function hc_etichetta_elimina(int $account, int $id): bool {
    if (!hc_etichetta($account, $id)) return false;
    db()->prepare('DELETE FROM ' . tbl('hc_sito_etichette') . ' WHERE etichetta = ?')->execute([$id]);
    db()->prepare('DELETE FROM ' . tbl('hc_etichette') . ' WHERE id = ? AND account_id = ?')->execute([$id, $account]);
    return true;
}

/** Le etichette di un sito del tecnico: sostituisce tutte con quelle date (solo le etichette dell'account). Quante ne ha messe. */
function hc_sito_etichette_salva(array $s, int $account, mixed $ids): int {
    $mie = array_map(fn($e) => (int)$e['id'], hc_etichette_di($account));
    $vai = [];
    foreach (is_array($ids) ? array_slice($ids, 0, HC_ETICHETTE_MAX + 5) : [] as $x) if (is_string($x) && preg_match('/^[1-9][0-9]{0,9}$/', $x) && in_array((int)$x, $mie, true)) $vai[(int)$x] = 1;
    db()->prepare('DELETE FROM ' . tbl('hc_sito_etichette') . ' WHERE sito = ?')->execute([(int)$s['id']]);
    $ins = db()->prepare('INSERT IGNORE INTO ' . tbl('hc_sito_etichette') . ' (sito, etichetta) VALUES (?, ?)');
    foreach (array_keys($vai) as $e) $ins->execute([(int)$s['id'], $e]);
    return count($vai);
}

/** Le etichette dei siti di un tecnico: [id del sito => [etichetta, ...]] (una lettura per account per richiesta). */
function hc_etichette_mappa(int $account): array {
    if (isset($GLOBALS['hc_mappa_et'][$account])) return $GLOBALS['hc_mappa_et'][$account];
    hc_schema();
    $st = db()->prepare('SELECT x.sito, e.id, e.nome, e.colore FROM ' . tbl('hc_sito_etichette') . ' x JOIN ' . tbl('hc_etichette') . ' e ON e.id = x.etichetta JOIN ' . tbl('hc_siti') . ' s ON s.id = x.sito
        WHERE e.account_id = ? AND s.tecnico_id = ? ORDER BY e.nome, e.id');
    $st->execute([$account, $account]);
    $m = [];
    foreach ($st->fetchAll() as $r) $m[(int)$r['sito']][] = ['id' => (int)$r['id'], 'nome' => (string)$r['nome'], 'colore' => (string)$r['colore']];
    return $GLOBALS['hc_mappa_et'][$account] = $m;
}

function hc_etichette_mappa_azzera(): void {
    unset($GLOBALS['hc_mappa_et']);
}

/** Gli id dei siti del tecnico con un'etichetta. */
function hc_siti_con_etichetta(int $account, int $etichetta): array {
    $out = [];
    foreach (hc_etichette_mappa($account) as $sito => $ee) foreach ($ee as $e) if ($e['id'] === $etichetta) $out[] = (int)$sito;
    return $out;
}

/** Il nome di un'etichetta come pastiglia colorata (il nome è sempre scritto: il colore non è l'unico segnale). */
function hc_etichetta_html(array $e, string $tag = 'span', string $href = ''): string {
    $c = isset(HC_COLORI[$e['colore'] ?? '']) ? $e['colore'] : 'grigio';
    if ($href !== '') return '<a class="hc-tag hc-tag-' . $c . '" href="' . h($href) . '"><span class="sr-solo">Etichetta: </span>' . h((string)$e['nome']) . '</a>';
    return '<' . $tag . ' class="hc-tag hc-tag-' . $c . '"><span class="sr-solo">Etichetta: </span>' . h((string)$e['nome']) . '</' . $tag . '>';
}

/** L'etichetta scelta nell'indirizzo (?e=N): solo un'etichetta dell'account, altrimenti 0. */
function hc_etichetta_scelta(array $a, mixed $e): int {
    if (($a['ruolo'] ?? '') !== 'tecnico' || !is_string($e) || !preg_match('/^[1-9][0-9]{0,9}$/', $e)) return 0;
    return hc_etichetta((int)$a['id'], (int)$e) ? (int)$e : 0;
}

/** Quando si scollega un sito: le sue etichette e i suoi promemoria. */
function hc_organizza_togli_sito(int $sito): void {
    foreach (['hc_sito_etichette', 'hc_promemoria'] as $t) db()->prepare('DELETE FROM ' . tbl($t) . ' WHERE sito = ?')->execute([$sito]);
}

/** Quando si cancella un account: le sue etichette e i promemoria rimasti. */
function hc_organizza_togli_account(int $account): void {
    db()->prepare('DELETE x FROM ' . tbl('hc_sito_etichette') . ' x JOIN ' . tbl('hc_etichette') . ' e ON e.id = x.etichetta WHERE e.account_id = ?')->execute([$account]);
    db()->prepare('DELETE FROM ' . tbl('hc_etichette') . ' WHERE account_id = ?')->execute([$account]);
    db()->prepare('DELETE FROM ' . tbl('hc_promemoria') . ' WHERE account_id = ?')->execute([$account]);
}

// ------------------------------------------------------------ Pezzi di pagina comuni

/**
 * I campi della finestra di manutenzione: "Sempre" o "Solo in questi giorni e orari", i sette giorni e le due ore. $pre distingue gli
 * id quando ci sono due moduli nella stessa pagina.
 */
function hc_finestra_campi(?array $f, string $pre = 'f'): string {
    $g = $f ? $f['g'] : [1, 2, 3, 4, 5];
    $da = $f ? hc_hm($f['da']) : '22:00'; $a = $f ? hc_hm($f['a']) : '06:00';
    $h = '<fieldset class="hc-finestra-campi"><legend>Quando può lavorare la console</legend>'
        . '<label class="spunta"><input type="radio" name="finestra_modo" value="sempre"' . ($f ? '' : ' checked') . '> <span>Sempre, a qualsiasi ora</span></label>'
        . '<label class="spunta"><input type="radio" name="finestra_modo" value="finestra"' . ($f ? ' checked' : '') . '> <span>Solo in questi giorni e orari</span></label>'
        . '<fieldset class="hc-giorni"><legend>Giorni</legend>';
    foreach (HC_GIORNI_SETT as $n => $nome) $h .= '<label class="hc-giorno"><input type="checkbox" name="giorni[]" value="' . $n . '"' . (in_array($n, $g, true) ? ' checked' : '') . '> <span>' . h(ucfirst($nome)) . '</span></label>';
    $h .= '</fieldset><div class="hc-ore">'
        . '<label for="' . $pre . '-da"><span>Dalle</span><input id="' . $pre . '-da" name="da" type="time" value="' . h($da) . '" step="300" aria-describedby="' . $pre . '-ore-aiuto"></label>'
        . '<label for="' . $pre . '-a"><span>Alle</span><input id="' . $pre . '-a" name="a" type="time" value="' . h($a) . '" step="300" aria-describedby="' . $pre . '-ore-aiuto"></label></div>'
        . '<small class="hc-aiuto" id="' . $pre . '-ore-aiuto">Se l\'ora di fine viene prima di quella di inizio (per esempio dalle 22:00 alle 06:00) la finestra finisce il giorno dopo. Con le due ore uguali vale tutto il giorno.</small>'
        . '</fieldset>';
    return $h;
}
