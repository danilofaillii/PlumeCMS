<?php
/**
 * Hubble, la console (2.60.0): copie, velocità, dominio, email non partite, accessi al pannello, spazio nel tempo. Manuale tecnico 59.24-59.29.
 *
 * Richieste di Danilo (3 dicembre 2026, "Fai tutto"):
 *  - copia del sito a distanza: "Fai una copia adesso" (comando "copia", protocollo HUBBLE1 punto 5, come "aggiorna" e "pulisci") e la copia
 *    settimanale che il tecnico accende per sito; la copia la fa il sito con il suo motore (includes/copia-sito.php) e resta sul sito;
 *  - sito lento: i tempi della home misurati ogni 5 minuti (hc_controlla_online()) si tengono per ora (hc_tempi), con l'andamento di 24 ore
 *    e di 7 giorni nel dettaglio e l'avviso quando il sito è più lento del suo solito, o sopra i 2 secondi, per mezz'ora di fila;
 *  - scadenza del dominio: dalla console con RDAP (https, senza librerie, l'elenco dei servizi di IANA tenuto una settimana), una volta al
 *    giorno, a pochi siti per giro; "non disponibile" quando il registro non risponde, mai un errore;
 *  - email non partite: il sito manda quante non sono partite negli ultimi 7 giorni e perché (giallo da 1, rosso oltre 10);
 *  - accessi al pannello: il sito manda gli accessi riusciti (utente, data, IP accorciato ai primi due gruppi); la console avvisa quando
 *    un utente entra da un indirizzo mai visto. Niente posizione geografica, niente banche dati esterne;
 *  - spazio nel tempo: database e file una volta al giorno (hc_pesi), il grafico di 12 mesi e l'avviso quando lo spazio raddoppia in 3 mesi.
 *
 * I dati nuovi del rapporto sono facoltativi: un sito fino alla 2.59.0 non li manda e la console scrive "non disponibile". Il lavoro pesante
 * (RDAP, copie settimanali) va nel giro frequente a pochi siti per volta (hc_giro_salute()), mai mentre si apre una pagina.
 * Le voci per "Cosa c'è da sistemare" stanno in hc_problemi_salute(), chiamata da hc_problemi() (console.php): categorie dominio, posta,
 * copie, spazio (HC_CATEGORIE) e, nei semafori di sempre, online (lento) e sicurezza (indirizzo nuovo).
 * Prove: CMS_HUBBLE_RDAP_BOOTSTRAP (l'elenco dei servizi RDAP da un server finto, prove/rdap-finto.php), CMS_HUBBLE_DOMINIO_PROVA (il dominio
 * da chiedere quando l'indirizzo del sito è un IP, come nelle prove). Questo file lo carica console.php in fondo: usa le sue funzioni.
 */

const HC_LENTO_MS = 2000;          // sopra i 2 secondi per HC_LENTO_FILA misure di fila: sito lento
const HC_LENTO_FILA = 6;           // misure di fila (una ogni 5 minuti: mezz'ora)
const HC_TEMPI_N = 12;             // misure recenti tenute nella riga del sito (un'ora)
const HC_TEMPI_GIORNI = 8;         // giorni dei tempi per ora (il grafico di 7 giorni e la velocità normale)
const HC_NORMALE_PUNTI = 24;       // ore con almeno una misura per calcolare la velocità normale
const HC_PESI_GIORNI = 400;        // giorni del peso tenuti (il grafico di 12 mesi)
const HC_SPAZIO_MIN = 20971520;    // 20 MB: sotto questa crescita niente avviso, anche se raddoppia
const HC_POSTA_ROSSO = 10;         // email non partite in 7 giorni oltre le quali il semaforo è rosso
const HC_GIORNI_COPIA = 14;        // il filtro "Senza copia da 14 giorni" e l'avviso della copia settimanale ferma
const HC_GIORNI_COPIA_AUTO = 7;    // la copia settimanale
const HC_ORE_DOMINIO = 20;         // il dominio si richiede dopo tante ore
const HC_GIORNI_INGRESSO = 7;      // un indirizzo nuovo resta fra le cose da guardare per 7 giorni
const HC_RDAP_BOOTSTRAP = 'https://data.iana.org/rdap/dns.json';
const HC_RDAP_MEMORIA = 604800;    // l'elenco dei servizi RDAP si tiene una settimana

// ------------------------------------------------------------ Le parti nuove del rapporto (protocollo, punto 4)

/** 2.60.0: le copie del sito nel rapporto: ['n', 'ultima' (timestamp, 0 = nessuna), 'peso_ultima', 'ultima_hubble'], o null (siti prima). */
function hc_copie_pulisci(mixed $v): ?array {
    if (!is_array($v) || array_is_list($v)) return null;
    $n = fn($x, $max) => is_numeric($x) ? (int)max(0, min($max, (float)$x)) : 0;
    $ts = function ($x) use ($n) { $t = $n($x, 4102444800); return $t >= 946684800 && $t <= time() + 86400 ? $t : 0; };
    return ['n' => $n($v['n'] ?? 0, 1000), 'ultima' => $ts($v['ultima'] ?? 0), 'peso_ultima' => $n($v['peso_ultima'] ?? 0, 1000000000000000), 'ultima_hubble' => $ts($v['ultima_hubble'] ?? 0)];
}

/** 2.60.0: le email non partite negli ultimi 7 giorni: ['inviate_7g', 'fallite_7g', 'motivi' => [[motivo, volte]], 'tipi' => [[tipo, volte]]], o null. */
function hc_posta_pulisci(mixed $v): ?array {
    if (!is_array($v) || array_is_list($v)) return null;
    $n = fn($x) => is_numeric($x) ? (int)max(0, min(10000000, (float)$x)) : 0;
    $motivi = []; $tipi = [];
    foreach (array_slice(is_array($v['motivi'] ?? null) ? array_values($v['motivi']) : [], 0, 5) as $x) {
        if (!is_array($x) || !is_scalar($x['motivo'] ?? null)) continue;
        $m = hc_testo((string)$x['motivo'], 160);
        if ($m !== '') $motivi[] = ['motivo' => $m, 'volte' => $n($x['volte'] ?? 0)];
    }
    foreach (array_slice(is_array($v['tipi'] ?? null) ? array_values($v['tipi']) : [], 0, 5) as $x) {
        if (!is_array($x) || !is_string($x['tipo'] ?? null) || !preg_match('/^[a-z0-9_]{1,30}$/', $x['tipo'])) continue;
        $tipi[] = ['tipo' => $x['tipo'], 'volte' => $n($x['volte'] ?? 0)];
    }
    return ['inviate_7g' => $n($v['inviate_7g'] ?? 0), 'fallite_7g' => $n($v['fallite_7g'] ?? 0), 'motivi' => $motivi, 'tipi' => $tipi];
}

/**
 * 2.60.0: gli accessi riusciti al pannello degli ultimi 7 giorni: [['utente', 'quando', 'ip']], al massimo 30, o null. L'IP solo nella forma
 * accorciata ("93.41.*.*", "2a01:4f8:*"): qualsiasi altra cosa diventa ''. Le date fuori dagli ultimi 30 giorni si scartano.
 */
function hc_accessi_pulisci(mixed $v): ?array {
    if (!is_array($v) || !array_is_list($v)) return null;
    $out = [];
    foreach (array_slice($v, 0, 30) as $x) {
        if (!is_array($x) || !is_scalar($x['utente'] ?? null)) continue;
        $u = hc_testo((string)$x['utente'], 100);
        $q = is_numeric($x['quando'] ?? null) ? (int)$x['quando'] : 0;
        if ($u === '' || $q < time() - 30 * 86400 || $q > time() + 86400) continue;
        $ip = is_string($x['ip'] ?? null) && preg_match('/^(\d{1,3}\.\d{1,3}\.\*\.\*|[0-9a-f]{1,4}:[0-9a-f]{1,4}:\*)$/D', $x['ip']) ? $x['ip'] : '';
        $out[] = ['utente' => $u, 'quando' => $q, 'ip' => $ip];
    }
    return $out;
}

function hc_copie(array $s): ?array { $r = hc_rapporto($s); return is_array($r['copie'] ?? null) ? $r['copie'] : null; }
function hc_posta(array $s): ?array { $r = hc_rapporto($s); return is_array($r['posta'] ?? null) ? $r['posta'] : null; }
function hc_accessi(array $s): ?array { $r = hc_rapporto($s); return is_array($r['accessi'] ?? null) ? $r['accessi'] : null; }

/** 2.60.0: una colonna JSON della riga del sito, come array ([] se vuota o rotta). */
function hc_json_col(array $s, string $k): array {
    $j = json_decode((string)($s[$k] ?? ''), true);
    return is_array($j) ? $j : [];
}

/** 2.60.0: i giorni dall'ultima copia del sito: null se il sito non lo dice (prima della 2.60.0), 99999 se non ne ha nessuna. */
function hc_copia_giorni(array $s, ?int $adesso = null): ?int {
    $c = hc_copie($s);
    if (!$c) return null;
    if ((int)$c['n'] === 0 || (int)$c['ultima'] === 0) return 99999;
    return max(0, (int)floor((($adesso ?? time()) - (int)$c['ultima']) / 86400));
}

/** 2.60.0: "Ultima copia: ..." in parole, per l'elenco e il dettaglio. */
function hc_copia_frase(array $s): string {
    $c = hc_copie($s);
    if (!$c) return hc_rapporto($s) ? 'non disponibile (il sito lo dice dalla ' . HC_COPIA_DA . ')' : 'non ancora nota';
    if ((int)$c['n'] === 0 || (int)$c['ultima'] === 0) return 'nessuna copia sul sito';
    $g = hc_copia_giorni($s);
    return date('d/m/Y \a\l\l\e H:i', (int)$c['ultima']) . ' (' . ($g === 0 ? 'oggi' : ($g === 1 ? 'ieri' : $g . ' giorni fa')) . ', ' . hc_peso((int)$c['peso_ultima']) . ')';
}

// ------------------------------------------------------------ Le voci di "Cosa c'è da sistemare"

/** 2.60.0: le voci nuove, con la funzione $add di hc_problemi(): (cat, liv, breve, titolo, cosa). Niente query: solo la riga e il rapporto. */
function hc_problemi_salute(array $s, ?array $r, callable $add, int $adesso): void {
    // Velocità (semaforo Online): solo se il sito è su; giù è già una voce rossa.
    if ($s['online'] !== null && (int)$s['online'] === 1) {
        $t = array_slice(array_map('intval', hc_json_col($s, 'tempi')), -HC_LENTO_FILA);
        $media = $t ? (int)round(array_sum($t) / count($t)) : 0;
        $norm = (int)($s['tempo_normale'] ?? 0);
        $cosa = 'Apri il sito da un browser e guarda se è lento anche per te. Le cause più comuni: l\'hosting sovraccarico, troppe immagini pesanti, un addon che lavora a ogni pagina. Nel pannello del sito, Impostazioni, Controlla il server, vedi se manca qualcosa; se resta lento, scrivi al fornitore dell\'hosting.';
        if (($s['lento'] ?? '') === 'molto') $add('online', 'attenzione', 'Lento: oltre 2 secondi', 'La home risponde in più di 2 secondi da almeno mezz\'ora (in media ' . $media . ' ms nelle ultime ' . HC_LENTO_FILA . ' misure).', $cosa);
        elseif (($s['lento'] ?? '') === 'lento') $add('online', 'attenzione', 'Più lento del solito', 'La home risponde in ' . $media . ' ms da almeno mezz\'ora: di solito ci mette ' . $norm . ' ms.', $cosa);
    }
    // Dominio
    if (!empty($s['dominio_scade'])) {
        $sc = (int)strtotime((string)$s['dominio_scade']);
        $g = (int)floor(($sc - $adesso) / 86400);
        $giorno = date('d/m/Y', $sc);
        $cosa = 'Rinnova il dominio da chi l\'ha registrato (il registrar, spesso lo stesso fornitore dell\'hosting) e, se puoi, accendi il rinnovo automatico. Un dominio scaduto spegne sito ed email.';
        $dom = (string)$s['dominio'];
        if ($g < 0) $add('dominio', 'errore', 'Dominio scaduto', 'Il dominio ' . $dom . ' risulta scaduto il ' . $giorno . '.', $cosa);
        elseif ($g <= 7) $add('dominio', 'errore', 'Dominio: scade fra ' . $g . ($g === 1 ? ' giorno' : ' giorni'), 'Il dominio ' . $dom . ' scade fra ' . $g . ($g === 1 ? ' giorno' : ' giorni') . ', il ' . $giorno . '.', $cosa);
        elseif ($g <= 30) $add('dominio', 'attenzione', 'Dominio: scade fra ' . $g . ' giorni', 'Il dominio ' . $dom . ' scade fra ' . $g . ' giorni, il ' . $giorno . '.', $cosa);
    }
    if ($r) {
        // Email non partite
        $p = is_array($r['posta'] ?? null) ? $r['posta'] : null;
        if ($p && (int)$p['fallite_7g'] > 0) {
            $f = (int)$p['fallite_7g'];
            $motivo = $p['motivi'][0]['motivo'] ?? '';
            $add('posta', $f > HC_POSTA_ROSSO ? 'errore' : 'attenzione', $f . ($f === 1 ? ' email non partita' : ' email non partite') . ' in 7 giorni',
                $f . ($f === 1 ? ' email non è partita' : ' email non sono partite') . ' negli ultimi 7 giorni' . ($motivo !== '' ? ' (il motivo più frequente: ' . $motivo . ')' : '') . '.',
                'Nel pannello del sito apri Impostazioni, Configurazione email e premi "Manda un\'email di prova": se non arriva, controlla server, utente e password della posta, oppure la Consegna delle email. Se il motivo è un indirizzo che rifiuta, il problema è dalla parte di chi riceve.');
        }
        // Copia settimanale ferma
        $c = is_array($r['copie'] ?? null) ? $r['copie'] : null;
        if ($c && (int)($s['copia_auto'] ?? 0) === 1) {
            $g = hc_copia_giorni($s, $adesso);
            if ($g !== null && $g >= HC_GIORNI_COPIA) {
                $add('copie', 'attenzione', $g === 99999 ? 'Nessuna copia sul sito' : 'Nessuna copia da ' . $g . ' giorni',
                    'La copia settimanale è accesa ma ' . ($g === 99999 ? 'sul sito non c\'è nessuna copia' : 'l\'ultima copia del sito è di ' . $g . ' giorni fa') . '.',
                    'Premi "Fai una copia adesso" e guarda la risposta nei Comandi: di solito manca spazio sul disco (allora prima Pulisci) oppure il sito era in un aggiornamento o in un ripristino.');
            }
        }
    }
    // Spazio che raddoppia
    $pe = hc_json_col($s, 'pesi');
    if (!empty($pe['cresce'])) {
        $add('spazio', 'attenzione', 'Lo spazio è raddoppiato', 'Database e file pesano ' . hc_peso((int)$pe['a']) . ': il ' . date('d/m/Y', (int)strtotime((string)$pe['giorno_da'])) . ' erano ' . hc_peso((int)$pe['da']) . ' (meno di 3 mesi fa).',
            'Guarda nella sezione Spazio quali tabelle e quali cartelle sono cresciute. Spesso sono log, snapshot o registri: in quel caso basta Pulisci. Se crescono le immagini, va bene così, ma controlla lo spazio dell\'hosting.');
    }
    // Accessi da un indirizzo nuovo (semaforo Sicurezza)
    $nuovi = array_values(array_filter(hc_json_col($s, 'ingressi_nuovi'), fn($x) => is_array($x) && (int)($x['quando'] ?? 0) >= $adesso - HC_GIORNI_INGRESSO * 86400));
    if ($nuovi) {
        $n = count($nuovi); $x = $nuovi[0];
        $add('sicurezza', 'attenzione', $n === 1 ? 'Accesso da un indirizzo nuovo' : $n . ' accessi da indirizzi nuovi',
            ($n === 1 ? (string)$x['utente'] . ' è entrato nel pannello da un indirizzo mai visto (' . (string)$x['ip'] . ') il ' . date('d/m/Y \a\l\l\e H:i', (int)$x['quando'])
                : $n . ' accessi al pannello da indirizzi mai visti negli ultimi ' . HC_GIORNI_INGRESSO . ' giorni, l\'ultimo di ' . (string)$x['utente'] . ' (' . (string)$x['ip'] . ')') . '.',
            'Chiedi alla persona se era lei (un telefono, un viaggio, una rete nuova cambiano indirizzo). Se non era lei, cambia subito la sua password nel pannello del sito, in Utenti, e accendi il secondo fattore.');
    }
}

// ------------------------------------------------------------ Velocità (dal controllo online, ogni 5 minuti)

/** 2.60.0: la mediana di un elenco di numeri (0 se vuoto). */
function hc_mediana(array $v): int {
    $v = array_values(array_map('floatval', $v));
    $n = count($v);
    if (!$n) return 0;
    sort($v);
    return (int)round($n % 2 ? $v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2);
}

/**
 * 2.60.0: dopo un controllo online riuscito: il tempo nell'ora (hc_tempi), le ultime misure nella riga, la velocità normale (la mediana
 * delle medie per ora dei 7 giorni prima, con almeno HC_NORMALE_PUNTI ore, ricalcolata una volta all'ora) e lo stato: 'molto' se le
 * ultime HC_LENTO_FILA misure sono tutte sopra HC_LENTO_MS, 'lento' se sono tutte sopra il doppio del normale (e almeno 300 ms in più).
 * Un'email quando il sito diventa lento, una per volta.
 */
function hc_tempi_registra(array $s, int $ms): void {
    $ms = max(0, min(600000, $ms));
    $id = (int)$s['id'];
    db()->prepare('INSERT INTO ' . tbl('hc_tempi') . " (sito, ora, n, somma, massimo) VALUES (?, DATE_FORMAT(NOW(), '%Y-%m-%d %H:00:00'), 1, ?, ?) ON DUPLICATE KEY UPDATE n = n + 1, somma = somma + ?, massimo = GREATEST(massimo, ?)")
        ->execute([$id, $ms, $ms, $ms, $ms]);
    $t = array_slice(array_merge(array_map('intval', hc_json_col($s, 'tempi')), [$ms]), -HC_TEMPI_N);
    $norm = (int)($s['tempo_normale'] ?? 0);
    $calc = (string)($s['tempo_normale_calc'] ?? '');
    $ricalcola = $calc === '' || strtotime($calc) <= time() - 3600;
    if ($ricalcola) {
        $st = db()->prepare('SELECT somma / n FROM ' . tbl('hc_tempi') . " WHERE sito = ? AND n > 0 AND ora >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND ora < DATE_FORMAT(NOW(), '%Y-%m-%d %H:00:00')");
        $st->execute([$id]);
        $medie = $st->fetchAll(PDO::FETCH_COLUMN);
        $norm = count($medie) >= HC_NORMALE_PUNTI ? hc_mediana($medie) : 0;
    }
    $fila = array_slice($t, -HC_LENTO_FILA);
    $lento = '';
    if (count($fila) >= HC_LENTO_FILA) {
        if (min($fila) > HC_LENTO_MS) $lento = 'molto';
        elseif ($norm > 0 && min($fila) > max(2 * $norm, $norm + 300)) $lento = 'lento';
    }
    db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET tempi = ?, tempo_normale = ?, tempo_normale_calc = IF(?, NOW(), tempo_normale_calc), lento = ? WHERE id = ?')
        ->execute([json_encode($t), $norm, $ricalcola ? 1 : 0, $lento, $id]);
    $s2 = hc_sito($id) ?? $s;
    $av = hc_avvisi($s2);
    if ($lento !== '' && empty($av['lento'])) {
        $av['lento'] = $lento;
        hc_avvisi_salva($id, $av);
        $media = (int)round(array_sum($fila) / count($fila));
        hc_avvisa($s2, 'Sito lento', 'Il sito è lento',
            '<p>Da mezz\'ora la home risponde in media in <b>' . $media . ' ms</b>' . ($lento === 'molto' ? ', sopra i 2 secondi' : ($norm > 0 ? ': di solito ci mette ' . $norm . ' ms' : '')) . '.</p>'
            . '<p>Apri il sito da un browser e guarda se è lento anche per te. Se resta lento, controlla l\'hosting. Non ti scriviamo di nuovo finché non torna veloce e poi rallenta ancora.</p>');
    } elseif ($lento === '' && !empty($av['lento'])) {
        unset($av['lento']);
        hc_avvisi_salva($id, $av);
    }
}

/** 2.60.0: le barre di un grafico SVG: [[etichetta, valore ms]], con le righe del normale e dei 2 secondi. */
function hc_grafico_ms(array $punti, string $titolo, string $id, int $norm): string {
    $n = count($punti);
    $valori = array_filter(array_map(fn($p) => $p[1], $punti), fn($x) => $x !== null);
    if (!$valori) return '<figure class="hc-grafico hc-g-tempi" id="' . h($id) . '"><figcaption>' . h($titolo) . ': ancora nessuna misura.</figcaption></figure>';
    $max = max(HC_LENTO_MS + 200, $norm * 2, ...$valori);
    $L = 600; $A = 120; $w = $L / max(1, $n);
    $y = fn(int $v) => $A - (int)round($v * ($A - 4) / $max);
    $barre = '';
    foreach ($punti as $i => [$et, $v]) {
        if ($v === null) continue;
        $hh = max(1, $A - $y((int)$v));
        $barre .= '<rect class="' . ($v > HC_LENTO_MS ? 'hc-t-lento' : '') . '" x="' . round($i * $w + 1, 1) . '" y="' . ($A - $hh) . '" width="' . round(max(1, $w - 2), 1) . '" height="' . $hh . '"><title>' . h($et . ': ' . (int)$v . ' ms') . '</title></rect>';
    }
    $linee = '<line class="hc-t-due" x1="0" x2="' . $L . '" y1="' . $y(HC_LENTO_MS) . '" y2="' . $y(HC_LENTO_MS) . '"><title>2 secondi</title></line>';
    if ($norm > 0) $linee .= '<line class="hc-t-norm" x1="0" x2="' . $L . '" y1="' . $y($norm) . '" y2="' . $y($norm) . '"><title>' . h('normale: ' . $norm . ' ms') . '</title></line>';
    $min = min($valori); $med = (int)round(array_sum($valori) / count($valori)); $mx = max($valori);
    $riass = 'minimo ' . (int)$min . ' ms, media ' . $med . ' ms, massimo ' . (int)$mx . ' ms' . ($norm > 0 ? ', normale ' . $norm . ' ms' : '');
    return '<figure class="hc-grafico hc-g-tempi" id="' . h($id) . '"><svg viewBox="0 0 ' . $L . ' ' . $A . '" preserveAspectRatio="none" role="img" aria-label="' . h($titolo . ': ' . $riass) . '">' . $barre . $linee . '</svg>'
        . '<figcaption>' . h($titolo) . ': ' . h($riass) . '. La riga tratteggiata è il normale del sito, quella rossa i 2 secondi.</figcaption></figure>';
}

/** 2.60.0: l'andamento dei tempi della home: le ultime 24 ore (media per ora) e gli ultimi 7 giorni (media per giorno). */
function hc_grafici_tempi(array $s): string {
    $id = (int)$s['id'];
    $st = db()->prepare('SELECT ora, somma / n AS m FROM ' . tbl('hc_tempi') . ' WHERE sito = ? AND n > 0 AND ora >= DATE_SUB(NOW(), INTERVAL 24 HOUR) ORDER BY ora');
    $st->execute([$id]);
    $ore = [];
    foreach ($st->fetchAll() as $x) $ore[date('Y-m-d H', strtotime((string)$x['ora']))] = (int)round((float)$x['m']);
    $p24 = [];
    for ($i = 23; $i >= 0; $i--) { $k = date('Y-m-d H', time() - $i * 3600); $p24[] = ['ore ' . substr($k, 11, 2), $ore[$k] ?? null]; }
    $st = db()->prepare('SELECT DATE(ora) AS g, SUM(somma) / SUM(n) AS m FROM ' . tbl('hc_tempi') . ' WHERE sito = ? AND n > 0 AND ora >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(ora)');
    $st->execute([$id]);
    $gg = [];
    foreach ($st->fetchAll() as $x) $gg[(string)$x['g']] = (int)round((float)$x['m']);
    $p7 = [];
    for ($i = 6; $i >= 0; $i--) { $k = date('Y-m-d', strtotime("-$i days")); $p7[] = [date('d/m', strtotime($k)), $gg[$k] ?? null]; }
    $norm = (int)($s['tempo_normale'] ?? 0);
    return '<div class="hc-due hc-tempi">' . hc_grafico_ms($p24, 'Ultime 24 ore', 'hc-g-24h', $norm) . hc_grafico_ms($p7, 'Ultimi 7 giorni', 'hc-g-7g', $norm) . '</div>';
}

// ------------------------------------------------------------ Dominio (RDAP, dal giro frequente, una volta al giorno per sito)

/** 2.60.0: il dominio da chiedere per un sito ('' se l'indirizzo è un IP o un nome senza punto, salvo CMS_HUBBLE_DOMINIO_PROVA nelle prove). */
function hc_dominio_di(array $s): string {
    $host = strtolower((string)(parse_url((string)$s['sito_url'], PHP_URL_HOST) ?? ''));
    $host = trim($host, '[].');
    if ($host === '' || filter_var($host, FILTER_VALIDATE_IP) || !str_contains($host, '.')) {
        return defined('CMS_HUBBLE_DOMINIO_PROVA') && preg_match('/^[a-z0-9.-]{3,190}$/', (string)CMS_HUBBLE_DOMINIO_PROVA) ? strtolower((string)CMS_HUBBLE_DOMINIO_PROVA) : '';
    }
    if (str_starts_with($host, 'www.')) $host = substr($host, 4);
    return preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/', $host) ? $host : '';
}

/**
 * 2.60.0: una richiesta GET verso un servizio RDAP (o l'elenco di IANA): solo https sulla porta 443 verso indirizzi pubblici (gli stessi
 * controlli dei webhook e dei siti, hc_url_controlla(); http e la macchina solo con CMS_HUBBLE_LOCALE nelle prove), IP fissato, niente proxy,
 * al massimo 2 rimandi, ognuno ricontrollato, risposta letta fino a $max byte. ['codice', 'corpo', 'errore'].
 */
function hc_rdap_get(string $url, int $max = 262144): array {
    for ($salti = 0; $salti <= 2; $salti++) {
        $p = parse_url($url);
        if (!is_array($p) || empty($p['host']) || isset($p['user']) || isset($p['pass'])) return ['codice' => 0, 'corpo' => '', 'errore' => 'indirizzo del servizio non valido'];
        $k = hc_url_controlla(strtolower((string)($p['scheme'] ?? '')) . '://' . $p['host'] . (isset($p['port']) ? ':' . (int)$p['port'] : ''));
        if ($k['errore'] !== '') return ['codice' => 0, 'corpo' => '', 'errore' => 'servizio non ammesso: ' . rtrim($k['errore'], '.')];
        if ($k['ip'] === '') return ['codice' => 0, 'corpo' => '', 'errore' => 'il nome ' . $k['host'] . ' non si trova'];
        if (!function_exists('curl_init')) return ['codice' => 0, 'corpo' => '', 'errore' => 'sul server della console manca curl'];
        $letto = ''; $dove = '';
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url, CURLOPT_HTTPGET => true, CURLOPT_HTTPHEADER => ['User-Agent: plumeCMS-Hubble/' . cms_versione(), 'Accept: application/rdap+json, application/json'],
            CURLOPT_RESOLVE => [$k['host'] . ':' . $k['porta'] . ':' . (str_contains($k['ip'], ':') ? '[' . $k['ip'] . ']' : $k['ip'])],
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*',
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 8,
            CURLOPT_HEADERFUNCTION => function ($x, $riga) use (&$dove) { if (stripos($riga, 'location:') === 0) $dove = trim(substr($riga, 9)); return strlen($riga); },
            CURLOPT_WRITEFUNCTION => function ($x, $pezzo) use (&$letto, $max) { $letto .= $pezzo; return strlen($letto) > $max ? -1 : strlen($pezzo); },
        ]);
        curl_exec($ch);
        $codice = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_errno($ch);
        curl_close($ch);
        if (in_array($codice, [301, 302, 303, 307, 308], true) && $dove !== '') {
            // Un rimando relativo resta sullo stesso servizio; uno assoluto si ricontrolla da capo.
            $url = preg_match('~^https?://~i', $dove) ? $dove : $k['url'] . '/' . ltrim($dove, '/');
            continue;
        }
        if (strlen($letto) > $max) return ['codice' => 0, 'corpo' => '', 'errore' => 'risposta troppo grande'];
        if ($codice === 0) return ['codice' => 0, 'corpo' => '', 'errore' => $err === CURLE_OPERATION_TIMEDOUT ? 'non ha risposto entro 8 secondi' : 'non risponde'];
        return ['codice' => $codice, 'corpo' => $letto, 'errore' => ''];
    }
    return ['codice' => 0, 'corpo' => '', 'errore' => 'troppi rimandi'];
}

/**
 * 2.60.0: i servizi RDAP per estensione ([tld => [indirizzi]]), dall'elenco di IANA (RFC 9224), tenuto una settimana nell'impostazione
 * hc_rdap. Se IANA non risponde si tiene quello che c'era; senza niente si riprova fra un'ora.
 */
function hc_rdap_servizi(): array {
    if (isset($GLOBALS['hc_rdap'])) return $GLOBALS['hc_rdap'];
    $fonte = defined('CMS_HUBBLE_RDAP_BOOTSTRAP') ? (string)CMS_HUBBLE_RDAP_BOOTSTRAP : HC_RDAP_BOOTSTRAP;
    $c = json_decode((string)get_setting('hc_rdap', ''), true);
    $ok = is_array($c) && ($c['fonte'] ?? '') === $fonte && is_array($c['servizi'] ?? null);
    if ($ok && (int)($c['quando'] ?? 0) > time() - HC_RDAP_MEMORIA) return $GLOBALS['hc_rdap'] = $c['servizi'];
    $r = hc_rdap_get($fonte, 1048576);
    $j = $r['codice'] === 200 ? json_decode($r['corpo'], true, 16) : null;
    $servizi = [];
    if (is_array($j) && is_array($j['services'] ?? null)) {
        foreach ($j['services'] as $x) {
            if (!is_array($x) || !is_array($x[0] ?? null) || !is_array($x[1] ?? null)) continue;
            $urls = array_values(array_filter($x[1], fn($u) => is_string($u) && strlen($u) <= 255 && preg_match('~^https?://[^\s]+$~i', $u)));
            usort($urls, fn($a, $b) => (int)str_starts_with(strtolower($b), 'https') <=> (int)str_starts_with(strtolower($a), 'https'));
            foreach ($x[0] as $tld) if (is_string($tld) && preg_match('/^[a-z0-9-]{1,63}$/', strtolower($tld)) && $urls) $servizi[strtolower($tld)] = array_slice($urls, 0, 3);
            if (count($servizi) > 3000) break;
        }
    }
    if ($servizi) $c = ['fonte' => $fonte, 'quando' => time(), 'servizi' => $servizi];
    elseif ($ok) $c['quando'] = time() - HC_RDAP_MEMORIA + 3600; // tengo il vecchio, riprovo fra un'ora
    else $c = ['fonte' => $fonte, 'quando' => time() - HC_RDAP_MEMORIA + 3600, 'servizi' => []];
    try { save_setting('hc_rdap', json_encode($c, JSON_UNESCAPED_SLASHES)); } catch (Throwable $e) { error_log('hubble: rdap: ' . $e->getMessage()); }
    return $GLOBALS['hc_rdap'] = $c['servizi'];
}

/**
 * 2.60.0: la scadenza di un dominio con RDAP: ['scade' => timestamp o 0, 'motivo' => perché non si sa]. Si prova il nome con le ultime due
 * parti (esempio.it), poi con le ultime tre (esempio.co.uk). Mai eccezioni.
 */
function hc_rdap_scadenza(string $dominio): array {
    if ($dominio === '') return ['scade' => 0, 'motivo' => 'l\'indirizzo del sito non ha un dominio da cercare'];
    $parti = explode('.', $dominio);
    $tld = end($parti);
    $serv = hc_rdap_servizi();
    if (!$serv) return ['scade' => 0, 'motivo' => 'l\'elenco dei registri non risponde adesso'];
    if (empty($serv[$tld])) return ['scade' => 0, 'motivo' => 'il registro dei domini .' . $tld . ' non offre la scadenza a chi la chiede'];
    $nomi = [];
    for ($n = 2; $n <= min(3, count($parti)); $n++) $nomi[] = implode('.', array_slice($parti, -$n));
    $ultimo = 'il registro non ha risposto';
    foreach ($nomi as $nome) {
        foreach ($serv[$tld] as $base) {
            $r = hc_rdap_get(rtrim($base, '/') . '/domain/' . rawurlencode($nome));
            if ($r['errore'] !== '') { $ultimo = 'il registro non ha risposto (' . $r['errore'] . ')'; continue; }
            if ($r['codice'] === 404) { $ultimo = 'il registro non conosce ' . $nome; break; }
            if ($r['codice'] !== 200) { $ultimo = 'il registro ha risposto con il codice ' . $r['codice']; continue; }
            $j = json_decode($r['corpo'], true, 32);
            if (!is_array($j)) { $ultimo = 'il registro ha risposto in un formato che non conosco'; continue; }
            foreach ((array)($j['events'] ?? []) as $e) {
                if (!is_array($e) || ($e['eventAction'] ?? '') !== 'expiration' || !is_string($e['eventDate'] ?? null)) continue;
                $t = strtotime($e['eventDate']);
                if ($t !== false && $t > 946684800 && $t < 4102444800) return ['scade' => $t, 'motivo' => '', 'nome' => $nome];
            }
            return ['scade' => 0, 'motivo' => 'il registro non dice la scadenza di ' . $nome];
        }
    }
    return ['scade' => 0, 'motivo' => $ultimo];
}

/** 2.60.0: controlla il dominio di un sito, scrive l'esito e manda gli avvisi a 30 e a 7 giorni (una volta per soglia e per scadenza). */
function hc_controlla_dominio(array $s): array {
    $dom = hc_dominio_di($s);
    $d = hc_rdap_scadenza($dom);
    $nome = (string)($d['nome'] ?? $dom);
    db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET dominio = ?, dominio_scade = ?, dominio_motivo = ?, dominio_controllato = NOW() WHERE id = ?')
        ->execute([hc_testo($nome, 190), $d['scade'] > 0 ? date('Y-m-d H:i:s', $d['scade']) : null, hc_testo($d['motivo'], 190), (int)$s['id']]);
    if ($d['scade'] > 0) {
        $giorni = (int)floor(($d['scade'] - time()) / 86400);
        $av = hc_avvisi(hc_sito((int)$s['id']) ?? $s);
        $giorno = date('Y-m-d', $d['scade']);
        foreach ([7, 30] as $soglia) {
            if ($giorni > $soglia) continue;
            if (($av['dom' . $soglia] ?? '') === $giorno) break;
            $av['dom' . $soglia] = $giorno;
            if ($soglia === 7) $av['dom30'] = $giorno;
            hc_avvisi_salva((int)$s['id'], $av);
            hc_avvisa($s, $giorni < 0 ? 'Dominio scaduto' : 'Dominio in scadenza', $giorni < 0 ? 'Il dominio è scaduto' : 'Il dominio sta per scadere',
                '<p>Il dominio <b>' . h($nome) . '</b> ' . ($giorni < 0 ? 'risulta scaduto il ' : 'scade il ') . h(date('d/m/Y', $d['scade'])) . ($giorni >= 0 ? ', fra ' . $giorni . ($giorni === 1 ? ' giorno' : ' giorni') : '') . '.</p>'
                . '<p>Un dominio scaduto spegne il sito e le email. Rinnovalo da chi l\'ha registrato e, se puoi, accendi il rinnovo automatico.</p>');
            break;
        }
    }
    return $d;
}

/** 2.60.0: la riga del dominio nel dettaglio, accanto al certificato: [etichetta, testo, livello]. */
function hc_riga_dominio(array $s): array {
    if ($s['dominio_controllato'] === null) return ['Dominio', 'non ancora controllato (una volta al giorno)', 'neutro'];
    if ($s['dominio_scade'] === null) return ['Dominio' . ((string)$s['dominio'] !== '' ? ' ' . $s['dominio'] : ''), 'scadenza non disponibile' . ((string)$s['dominio_motivo'] !== '' ? ' (' . $s['dominio_motivo'] . ')' : ''), 'neutro'];
    $g = (int)floor((strtotime((string)$s['dominio_scade']) - time()) / 86400);
    return ['Dominio ' . $s['dominio'], ($g < 0 ? 'scaduto il ' : 'scade il ') . hc_data($s['dominio_scade'], false) . ($g >= 0 ? ' (fra ' . $g . ($g === 1 ? ' giorno)' : ' giorni)') : ''), $g <= 7 ? 'errore' : ($g <= 30 ? 'attenzione' : 'ok')];
}

// ------------------------------------------------------------ Dal rapporto: spazio nel tempo e accessi

/** 2.60.0: dopo un rapporto: il peso del giorno e gli accessi al pannello. Ognuno da solo. */
function hc_salute_rapporto(array $s, array $r): void {
    try { hc_pesi_registra($s, $r); } catch (Throwable $e) { error_log('hubble: pesi ' . (int)$s['id'] . ': ' . $e->getMessage()); }
    try { hc_ingressi_registra(hc_sito((int)$s['id']) ?? $s, $r); } catch (Throwable $e) { error_log('hubble: accessi ' . (int)$s['id'] . ': ' . $e->getMessage()); }
}

/**
 * 2.60.0: il peso del giorno (database e file del rapporto, l'ultimo del giorno vince) e la crescita: lo spazio è raddoppiato se il peso di
 * oggi è almeno il doppio del più piccolo degli ultimi 92 giorni e la differenza supera HC_SPAZIO_MIN. Un'email per volta.
 */
function hc_pesi_registra(array $s, array $r): void {
    $sp = is_array($r['spazio'] ?? null) ? $r['spazio'] : null;
    if (!$sp) return;
    $id = (int)$s['id'];
    $db = (int)$sp['db_byte'];
    $file = array_sum(array_map('intval', (array)($sp['file'] ?? [])));
    db()->prepare('INSERT INTO ' . tbl('hc_pesi') . ' (sito, giorno, db_byte, file_byte) VALUES (?, CURDATE(), ?, ?) ON DUPLICATE KEY UPDATE db_byte = ?, file_byte = ?')->execute([$id, $db, $file, $db, $file]);
    $st = db()->prepare('SELECT giorno, db_byte + file_byte AS t FROM ' . tbl('hc_pesi') . ' WHERE sito = ? AND giorno >= DATE_SUB(CURDATE(), INTERVAL 92 DAY) AND giorno < CURDATE() ORDER BY t, giorno LIMIT 1');
    $st->execute([$id]);
    $min = $st->fetch();
    $oggi = $db + $file;
    $cresce = $min && (int)$min['t'] > 0 && $oggi >= 2 * (int)$min['t'] && $oggi - (int)$min['t'] >= HC_SPAZIO_MIN;
    $pe = $cresce ? ['cresce' => 1, 'da' => (int)$min['t'], 'a' => $oggi, 'giorno_da' => (string)$min['giorno']] : ['cresce' => 0];
    db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET pesi = ? WHERE id = ?')->execute([json_encode($pe), $id]);
    $s2 = hc_sito($id) ?? $s;
    $av = hc_avvisi($s2);
    if ($cresce && empty($av['spazio'])) {
        $av['spazio'] = date('Y-m-d');
        hc_avvisi_salva($id, $av);
        hc_avvisa($s2, 'Spazio raddoppiato', 'Lo spazio del sito è raddoppiato',
            '<p>Database e file pesano <b>' . h(hc_peso($oggi)) . '</b>: il ' . h(date('d/m/Y', strtotime((string)$min['giorno']))) . ' erano ' . h(hc_peso((int)$min['t'])) . ', meno di 3 mesi fa.</p>'
            . '<p>Nella console, sezione Spazio del sito, vedi cosa è cresciuto. Se sono log, snapshot o registri, basta Pulisci.</p>');
    } elseif (!$cresce && !empty($av['spazio'])) {
        unset($av['spazio']);
        hc_avvisi_salva($id, $av);
    }
}

/**
 * 2.60.0: gli accessi al pannello del rapporto. Ogni coppia utente e IP accorciato si ricorda (hc_ingressi); la prima volta che il sito
 * li manda sono la base, senza avvisi. Dopo, una coppia mai vista è un "indirizzo nuovo": finisce in hc_siti.ingressi_nuovi (gli ultimi 10
 * dei 7 giorni) e in un'email al tecnico. Gli accessi senza IP non contano.
 */
function hc_ingressi_registra(array $s, array $r): void {
    $acc = is_array($r['accessi'] ?? null) ? $r['accessi'] : null;
    if ($acc === null) return;
    $id = (int)$s['id'];
    $base = (int)($s['ingressi_base'] ?? 0) === 1;
    $nuovi = [];
    $ins = db()->prepare('INSERT IGNORE INTO ' . tbl('hc_ingressi') . ' (sito, utente, prefisso, primo, ultimo, nuovo) VALUES (?, ?, ?, FROM_UNIXTIME(?), FROM_UNIXTIME(?), ?)');
    $up = db()->prepare('UPDATE ' . tbl('hc_ingressi') . ' SET ultimo = GREATEST(ultimo, FROM_UNIXTIME(?)) WHERE sito = ? AND utente = ? AND prefisso = ?');
    usort($acc, fn($a, $b) => $a['quando'] <=> $b['quando']);
    foreach ($acc as $x) {
        if ($x['ip'] === '') continue;
        $ins->execute([$id, $x['utente'], $x['ip'], $x['quando'], $x['quando'], $base ? 1 : 0]);
        if ($ins->rowCount() === 1) { if ($base) $nuovi[] = ['utente' => $x['utente'], 'ip' => $x['ip'], 'quando' => (int)$x['quando']]; }
        else $up->execute([$x['quando'], $id, $x['utente'], $x['ip']]);
    }
    $elenco = array_values(array_filter(hc_json_col($s, 'ingressi_nuovi'), fn($x) => is_array($x) && (int)($x['quando'] ?? 0) >= time() - HC_GIORNI_INGRESSO * 86400));
    $elenco = array_slice(array_merge(array_reverse($nuovi), $elenco), 0, 10);
    db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET ingressi_base = 1, ingressi_nuovi = ? WHERE id = ?')->execute([json_encode($elenco, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $id]);
    if ($nuovi) {
        $righe = '';
        foreach (array_slice($nuovi, 0, 10) as $x) $righe .= '<li><b>' . h($x['utente']) . '</b> il ' . h(date('d/m/Y \a\l\l\e H:i', $x['quando'])) . ', da ' . h($x['ip']) . '</li>';
        hc_avvisa($s, 'Accesso da un indirizzo nuovo', count($nuovi) === 1 ? 'Un accesso al pannello da un indirizzo nuovo' : 'Accessi al pannello da indirizzi nuovi',
            '<p>Qualcuno è entrato nel pannello del sito da un indirizzo che la console non aveva mai visto per quell\'utente:</p><ul>' . $righe . '</ul>'
            . '<p>L\'indirizzo è accorciato ai primi due gruppi e non dice da dove viene. Di solito è un telefono, un viaggio o una rete nuova: chiedi alla persona se era lei. Se non era lei, cambia subito la password nel pannello del sito, in Utenti.</p>');
    }
}

/** 2.60.0: il peso del sito mese per mese, gli ultimi 12 mesi: [mese 'Y-m' => [db, file]] (l'ultimo giorno misurato del mese). */
function hc_pesi_mesi(int $sito): array {
    $st = db()->prepare('SELECT giorno, db_byte, file_byte FROM ' . tbl('hc_pesi') . ' WHERE sito = ? AND giorno >= DATE_SUB(CURDATE(), INTERVAL 365 DAY) ORDER BY giorno');
    $st->execute([$sito]);
    $m = [];
    foreach ($st->fetchAll() as $x) $m[substr((string)$x['giorno'], 0, 7)] = [(int)$x['db_byte'], (int)$x['file_byte']];
    return $m;
}

/** 2.60.0: il grafico di 12 mesi del peso (database e file uno sopra l'altro), in SVG, con il riassunto in parole. */
function hc_grafico_pesi(int $sito): string {
    $m = hc_pesi_mesi($sito);
    $mesi = [];
    for ($i = 11; $i >= 0; $i--) $mesi[] = date('Y-m', strtotime(date('Y-m-01') . " -$i months"));
    $valori = array_filter(array_map(fn($k) => isset($m[$k]) ? $m[$k][0] + $m[$k][1] : null, $mesi), fn($x) => $x !== null);
    if (!$valori) return '<p class="hc-aiuto" id="hc-g-pesi">Il grafico dei 12 mesi si riempie da solo: la console tiene il peso una volta al giorno, da quando il sito lo manda.</p>';
    $max = max(1, ...$valori);
    $L = 600; $A = 140; $w = $L / 12;
    $barre = '';
    $nomi = ['01' => 'gen', '02' => 'feb', '03' => 'mar', '04' => 'apr', '05' => 'mag', '06' => 'giu', '07' => 'lug', '08' => 'ago', '09' => 'set', '10' => 'ott', '11' => 'nov', '12' => 'dic'];
    foreach ($mesi as $i => $k) {
        if (!isset($m[$k])) continue;
        [$d, $f] = $m[$k];
        $hd = (int)round($d * ($A - 4) / $max); $hf = (int)round($f * ($A - 4) / $max);
        $x = round($i * $w + 3, 1); $lw = round($w - 6, 1);
        $et = $nomi[substr($k, 5, 2)] . ' ' . substr($k, 0, 4) . ': database ' . hc_peso($d) . ', file ' . hc_peso($f);
        $barre .= '<g><title>' . h($et) . '</title><rect class="hc-p-db" x="' . $x . '" y="' . ($A - $hd) . '" width="' . $lw . '" height="' . max(0, $hd) . '"></rect>'
            . '<rect class="hc-p-file" x="' . $x . '" y="' . ($A - $hd - $hf) . '" width="' . $lw . '" height="' . max(0, $hf) . '"></rect></g>';
    }
    $primo = array_key_first(array_filter($m, fn($k) => in_array($k, $mesi, true), ARRAY_FILTER_USE_KEY));
    $ult = $m[array_key_last($m)];
    $riass = 'adesso ' . hc_peso($ult[0] + $ult[1]) . ' (database ' . hc_peso($ult[0]) . ', file ' . hc_peso($ult[1]) . ')' . ($primo !== null ? ', a ' . $nomi[substr($primo, 5, 2)] . ' ' . substr($primo, 0, 4) . ' ' . hc_peso($m[$primo][0] + $m[$primo][1]) : '');
    return '<figure class="hc-grafico hc-g-pesi" id="hc-g-pesi"><svg viewBox="0 0 ' . $L . ' ' . $A . '" preserveAspectRatio="none" role="img" aria-label="' . h('Spazio negli ultimi 12 mesi: ' . $riass) . '">' . $barre . '</svg>'
        . '<figcaption>Spazio negli ultimi 12 mesi, un mese per barra: <span class="hc-leg hc-p-db">database</span> e <span class="hc-leg hc-p-file">file</span>. ' . h(ucfirst($riass)) . '.</figcaption></figure>';
}

// ------------------------------------------------------------ Il giro frequente: domini e copie settimanali, a pochi siti per volta

/**
 * 2.60.0: dal giro frequente della console (cron_spesso): i domini non controllati da HC_ORE_DOMINIO ore (al massimo 5 siti e 20 secondi)
 * e le copie settimanali dovute (al massimo 10 comandi). Mai per i siti oltre il limite. Ritorna la riga per il registro del giro.
 */
function hc_giro_salute(): string {
    hc_schema();
    $inizio = microtime(true); $dom = 0; $cop = 0;
    $st = db()->query('SELECT * FROM ' . tbl('hc_siti') . ' WHERE dominio_controllato IS NULL OR dominio_controllato <= DATE_SUB(NOW(), INTERVAL ' . HC_ORE_DOMINIO . ' HOUR) ORDER BY dominio_controllato IS NOT NULL, dominio_controllato LIMIT 5');
    foreach ($st->fetchAll() as $s) {
        if (microtime(true) - $inizio > 20) break;
        if (hc_sito_ridotto($s)) continue;
        try { hc_controlla_dominio($s); $dom++; } catch (Throwable $e) { error_log('hubble: dominio ' . $s['id'] . ': ' . $e->getMessage()); }
    }
    $st = db()->query('SELECT * FROM ' . tbl('hc_siti') . ' WHERE copia_auto = 1 AND (copia_auto_ultima IS NULL OR copia_auto_ultima <= DATE_SUB(NOW(), INTERVAL ' . HC_GIORNI_COPIA_AUTO . ' DAY)) ORDER BY copia_auto_ultima IS NOT NULL, copia_auto_ultima LIMIT 10');
    $segna = db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET copia_auto_ultima = ? WHERE id = ?');
    foreach ($st->fetchAll() as $s) {
        if (microtime(true) - $inizio > 40) break;
        if (hc_sito_ridotto($s)) continue;
        // Una copia fatta da meno di una settimana (anche a mano) vale come quella settimanale.
        $c = hc_copie($s);
        if ($c && (int)$c['ultima'] > time() - HC_GIORNI_COPIA_AUTO * 86400) { $segna->execute([date('Y-m-d H:i:s', (int)$c['ultima']), (int)$s['id']]); continue; }
        if (hc_copia_no($s) !== '') { $segna->execute([date('Y-m-d H:i:s', time() - (HC_GIORNI_COPIA_AUTO - 1) * 86400), (int)$s['id']]); continue; } // riprova domani
        try {
            $e = hc_comando($s, 'copia', (int)$s['tecnico_id']);
            $segna->execute([date('Y-m-d H:i:s'), (int)$s['id']]);
            if ($e['motivo'] !== 'scollegato') $cop++;
        } catch (RuntimeException $x) {
            $segna->execute([date('Y-m-d H:i:s', time() - (HC_GIORNI_COPIA_AUTO - 1) * 86400), (int)$s['id']]);
        } catch (Throwable $x) { error_log('hubble: copia settimanale ' . $s['id'] . ': ' . $x->getMessage()); }
    }
    return $dom || $cop ? trim(($dom ? "$dom domini controllati" : '') . ($dom && $cop ? ', ' : '') . ($cop ? "$cop copie settimanali chieste" : '')) : '';
}

/** 2.60.0: la pulizia del giro quotidiano: tempi oltre HC_TEMPI_GIORNI giorni, pesi oltre HC_PESI_GIORNI, accessi non visti da un anno. */
function hc_salute_pulisci(): void {
    db()->exec('DELETE FROM ' . tbl('hc_tempi') . ' WHERE ora < DATE_SUB(NOW(), INTERVAL ' . HC_TEMPI_GIORNI . ' DAY)');
    db()->exec('DELETE FROM ' . tbl('hc_pesi') . ' WHERE giorno < DATE_SUB(CURDATE(), INTERVAL ' . HC_PESI_GIORNI . ' DAY)');
    db()->exec('DELETE FROM ' . tbl('hc_ingressi') . ' WHERE ultimo < DATE_SUB(NOW(), INTERVAL 365 DAY)');
}

/** 2.60.0: quando si scollega un sito: i suoi tempi, pesi e accessi. */
function hc_salute_togli(int $sito): void {
    foreach (['hc_tempi', 'hc_pesi', 'hc_ingressi'] as $t) db()->prepare('DELETE FROM ' . tbl($t) . ' WHERE sito = ?')->execute([$sito]);
}
