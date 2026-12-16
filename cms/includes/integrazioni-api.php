<?php
/**
 * 3.6.0: l'API pubblica dei contatti (la chiama api/contatti.php, che ha solo questo include). Manuale tecnico, capitolo 91.
 *
 *   POST /api/contatti.php   permesso contatti:scrivi   crea o aggiorna un contatto per email (corpo JSON, sotto)
 *   GET  /api/contatti.php?email=...   permesso contatti:leggi   legge un contatto
 *
 * Usa i contatti di sempre (newsletter_iscritti con attributi, liste, tag e consenso): nessuna tabella nuova.
 * Regole: una chiamata ripetuta non fa doppioni (la chiave è l'email); un contatto in lista nera non si riiscrive mai (resta
 * com'è e la risposta lo dice); senza consenso un contatto nuovo entra "solo nel CRM" (solo_crm) e in nessuna lista; i tag
 * aggiunti fanno partire le automazioni "Riceve un tag" (per chi è iscritto, come sempre). Errori in JSON, in parole semplici.
 *
 * Il corpo del POST:
 *   { "email": "...", "nome": "...", "cognome": "...",
 *     "attributi": { "CITTA": "Bologna", ... },          gli attributi del pannello (Newsletter > Attributi), per nome
 *     "liste": [3, "Clienti"],                            id o nome; valgono solo per chi è iscritto
 *     "tag_aggiungi": ["cliente"], "tag_togli": ["prova"],
 *     "consenso": { "newsletter": true, "data": "2026-12-09 10:30", "fonte": "app delle prenotazioni" } }
 *
 * 3.13.0 (addon Spazi dei professionisti): con "proprietario" (la chiave dello spazio, nel corpo del POST o nell'indirizzo per GET
 * e DELETE) si lavora sui contatti di quello spazio, con i suoi tag e la stessa email che può esserci anche nel sito e negli altri
 * spazi (una riga per proprietario). Il campo "avviso": { "data": "AAAA-MM-GG", "fonte": "..." } registra l'avviso dato alla
 * persona (prova nella cronologia): basta per ricevere le email di quello spazio anche senza consenso alla newsletter.
 *   DELETE /api/contatti.php?email=...&proprietario=...   permesso contatti:scrivi   cancella il contatto di quello spazio con
 *   tutta la sua storia (resta l'impronta, come Elimina definitivamente). Senza "proprietario" tutto è come prima.
 */

require_once __DIR__ . '/moduli.php';
require_once __DIR__ . '/integrazioni.php';

/** Byte massimi del corpo di una chiamata. */
const INTEGRAZIONI_API_CORPO_MAX = 65536;
/** Gli attributi che l'API non scrive: l'email si cambia solo dal pannello (cambiarla toglierebbe la lista nera), il resto è del sistema. */
const INTEGRAZIONI_API_ATTR_NO = ['EMAIL', 'OPT_IN', 'DOUBLE_OPT-IN', 'DOUBLE_OPT_IN', 'CREATION_DATE', 'LAST_CHANGED', 'TRACCIAMENTO'];

/** Fine con errore: aggiorna la riga del registro della chiamata e risponde. */
function integrazioni_api_no(array $k, int $codice, string $msg, string $motivo, array $dati = []): never {
    integrazioni_registro_aggiorna((int)$k['registro_id'], $codice >= 500 ? 'errore' : 'rifiutato', $motivo, $dati + ['codice' => $codice]);
    integrazioni_json($codice, ['ok' => false, 'errore' => $msg]);
}

/** L'arrivo di una chiamata. */
function integrazioni_api_contatti(): never {
    $metodo = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
    // 3.13.0: DELETE solo con gli spazi dei professionisti accesi (cancella il contatto di uno spazio); senza, tutto come prima.
    $spazi = function_exists('cms_modulo') && cms_modulo('spazi');
    if ($metodo === 'OPTIONS') { header('Allow: GET, POST' . ($spazi ? ', DELETE' : '')); http_response_code(204); exit; }
    if (!$spazi && !in_array($metodo, ['GET', 'POST', 'HEAD'], true)) integrazioni_json(405, ['ok' => false, 'errore' => 'Questo indirizzo accetta solo GET (per leggere un contatto) e POST (per crearlo o aggiornarlo).'], ['Allow: GET, POST']);
    if (!in_array($metodo, ['GET', 'POST', 'HEAD', 'DELETE'], true)) integrazioni_json(405, ['ok' => false, 'errore' => 'Questo indirizzo accetta solo GET (per leggere un contatto), POST (per crearlo o aggiornarlo) e DELETE (per cancellare il contatto di uno spazio).'], ['Allow: GET, POST, DELETE']);
    if ($metodo === 'DELETE') {
        $k = integrazioni_chiave_verifica('contatti:scrivi');
        $email = is_string($_GET['email'] ?? null) ? mb_strtolower(trim($_GET['email'])) : '';
        if (!array_key_exists('proprietario', $_GET)) integrazioni_api_no($k, 422, 'Per cancellare scrivi anche lo spazio: /api/contatti.php?email=nome@esempio.it&proprietario=<chiave dello spazio>. I contatti del sito si cancellano dal pannello.', 'cancellazione senza proprietario');
        integrazioni_api_proprietario_imposta($k, $_GET['proprietario']);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) integrazioni_api_no($k, 422, 'Scrivi l\'email del contatto da cancellare: /api/contatti.php?email=nome@esempio.it&proprietario=...', 'email mancante o non valida');
        if (!function_exists('newsletter_contatti_elimina')) require_once __DIR__ . '/newsletter-contatti.php';
        newsletter_schema();
        $id = newsletter_id_da_email($email);
        if (!$id) integrazioni_api_no($k, 404, 'Nessun contatto con questa email in questo spazio.', 'contatto non trovato', ['email' => integrazioni_api_email_vedi($email)]);
        newsletter_contatti_elimina([$id]);
        integrazioni_registro_aggiorna((int)$k['registro_id'], 'ok', 'contatto dello spazio cancellato', ['email' => integrazioni_api_email_vedi($email), 'contatto' => $id, 'codice' => 200]);
        integrazioni_json(200, ['ok' => true, 'eliminato' => true]);
    }
    if ($metodo === 'POST') {
        // Il corpo si guarda prima della chiave solo per la misura (non si legge niente oltre il limite).
        $lung = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
        $k = integrazioni_chiave_verifica('contatti:scrivi');
        if ($lung > INTEGRAZIONI_API_CORPO_MAX) integrazioni_api_no($k, 413, 'I dati sono troppo grandi: al massimo ' . (INTEGRAZIONI_API_CORPO_MAX / 1024) . ' KB per chiamata, un contatto alla volta.', 'corpo troppo grande');
        $corpo = (string)file_get_contents('php://input', false, null, 0, INTEGRAZIONI_API_CORPO_MAX + 1);
        if (strlen($corpo) > INTEGRAZIONI_API_CORPO_MAX) integrazioni_api_no($k, 413, 'I dati sono troppo grandi: al massimo ' . (INTEGRAZIONI_API_CORPO_MAX / 1024) . ' KB per chiamata, un contatto alla volta.', 'corpo troppo grande');
        $d = json_decode($corpo, true, 8);
        if (!is_array($d) || array_is_list($d) && $d !== []) integrazioni_api_no($k, 400, 'I dati non sono un JSON valido: manda un oggetto, per esempio {"email": "nome@esempio.it", "nome": "Anna"}, con l\'intestazione Content-Type: application/json.', 'JSON non valido');
        if (array_key_exists('proprietario', $d)) integrazioni_api_proprietario_imposta($k, $d['proprietario']);
        $r = integrazioni_api_contatto_scrivi($d);
        if (isset($r['errore'])) integrazioni_api_no($k, (int)$r['codice'], $r['errore'], $r['motivo'] ?? $r['errore'], ['email' => integrazioni_api_email_vedi((string)($d['email'] ?? ''))]);
        integrazioni_registro_aggiorna((int)$k['registro_id'], 'ok', ($r['creato'] ? 'contatto creato' : 'contatto aggiornato') . ($r['avvisi'] ? ' (' . count($r['avvisi']) . ' avvisi)' : ''),
            ['email' => integrazioni_api_email_vedi((string)$d['email']), 'contatto' => $r['id'], 'stato' => $r['stato'], 'tag' => count($r['tag_aggiunti']), 'codice' => $r['creato'] ? 201 : 200]);
        integrazioni_json($r['creato'] ? 201 : 200, ['ok' => true] + $r);
    }
    $k = integrazioni_chiave_verifica('contatti:leggi');
    if (array_key_exists('proprietario', $_GET)) integrazioni_api_proprietario_imposta($k, $_GET['proprietario']);
    $email = is_string($_GET['email'] ?? null) ? mb_strtolower(trim($_GET['email'])) : '';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) integrazioni_api_no($k, 422, 'Scrivi l\'email del contatto da leggere: /api/contatti.php?email=nome@esempio.it', 'email mancante o non valida');
    $c = integrazioni_api_contatto_leggi($email);
    if (!$c) integrazioni_api_no($k, 404, 'Nessun contatto con questa email.', 'contatto non trovato', ['email' => integrazioni_api_email_vedi($email)]);
    integrazioni_registro_aggiorna((int)$k['registro_id'], 'ok', 'contatto letto', ['email' => integrazioni_api_email_vedi($email), 'contatto' => $c['id'], 'codice' => 200]);
    integrazioni_json(200, ['ok' => true, 'contatto' => $c]);
}

/**
 * 3.13.0: lo spazio di "proprietario" (la sua chiave). Lo trova l'addon Spazi dei professionisti (filtro
 * newsletter_proprietario_da_chiave: l'id, 0 se non c'è); con l'addon spento la risposta lo dice. Poi la richiesta lavora per lui.
 */
function integrazioni_api_proprietario_imposta(array $k, $valore): void {
    $ch = is_string($valore) ? $valore : '';
    if (!preg_match('/^[a-z0-9._-]{1,60}$/', $ch)) integrazioni_api_no($k, 422, 'Il campo "proprietario" è la chiave dello spazio: da 1 a 60 caratteri fra lettere minuscole, numeri, punto, trattino e trattino basso.', 'proprietario non valido');
    $id = function_exists('cms_filtro') ? cms_filtro('newsletter_proprietario_da_chiave', null, $ch) : null;
    if ($id === null) integrazioni_api_no($k, 409, 'Gli spazi dei professionisti sono spenti in questo sito: l\'amministratore li accende in Impostazioni > Addon (Spazi dei professionisti).', 'addon degli spazi spento');
    if ((int)$id <= 0) integrazioni_api_no($k, 404, 'Lo spazio «' . $ch . '» non esiste: crealo prima con POST /api/spazi.php.', 'spazio sconosciuto');
    if (!function_exists('nl_prop_imposta')) require_once __DIR__ . '/newsletter.php';
    nl_prop_imposta((int)$id);
}

/** 3.13.0: l'avviso dato alla persona (contatti di uno spazio): [data AAAA-MM-GG, fonte] o un messaggio d'errore. */
function integrazioni_api_avviso($a): array|string {
    if (!is_array($a)) return 'Il campo "avviso" va scritto come oggetto: {"data": "2026-12-01", "fonte": "contratto firmato in studio"}.';
    $data = is_string($a['data'] ?? null) ? trim($a['data']) : '';
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1]) || (int)$m[1] < 2000) return 'La data dell\'avviso va scritta come AAAA-MM-GG, per esempio 2026-12-01.';
    if ($data > date('Y-m-d', time() + 86400)) return 'La data dell\'avviso è nel futuro: scrivi quando la persona è stata avvisata.';
    $fonte = integrazioni_api_testo($a['fonte'] ?? '', 190);
    if ($fonte === '') return 'Con l\'avviso scrivi anche come è stata avvisata la persona (campo "avviso.fonte", per esempio "informativa firmata in studio"): serve per dimostrarlo.';
    return [$data, $fonte];
}

/** 3.13.0: per un contatto di uno spazio, l'avviso e se riceve le sue email (con il perché). */
function integrazioni_api_ricezione(array $c): array {
    [$si, $perche] = nl_prop_puo_ricevere($c);
    return ['avviso' => !empty($c['avviso_data']) ? ['data' => (string)$c['avviso_data'], 'fonte' => newsletter_4byte_fuori((string)$c['avviso_fonte'])] : null,
        'riceve' => $si, 'perche' => $perche];
}

/** L'email nel registro, coperta a metà (n***@esempio.it): basta per ritrovare la chiamata, non è un elenco di indirizzi. */
function integrazioni_api_email_vedi(string $e): string {
    $e = mb_strtolower(trim($e));
    if (!str_contains($e, '@')) return '';
    [$u, $d] = explode('@', $e, 2);
    return integrazioni_testo(mb_substr($u, 0, 1) . '***@' . $d, 120);
}

/** Un testo per un campo: niente controlli, emoji come entità (tabelle a 3 byte), niente tag, al massimo $max. */
function integrazioni_api_testo($v, int $max): string {
    if (!is_scalar($v) || is_bool($v)) return '';
    if (!function_exists('newsletter_testo_pulito')) require_once __DIR__ . '/newsletter-contatti.php';
    // Niente tag HTML né parentesi angolari: in un nome o in un attributo non servono mai.
    return newsletter_testo_pulito(str_replace(['<', '>'], '', strip_tags(mb_scrub((string)$v, 'UTF-8'))), $max);
}

/** Una data scritta da un altro programma (ISO 8601, "AAAA-MM-GG HH:MM", epoch): 'AAAA-MM-GG HH:MM:SS' nel fuso del sito, o ''. */
function integrazioni_api_data($v): string {
    if (is_int($v) || (is_string($v) && ctype_digit($v) && strlen($v) >= 9 && strlen($v) <= 13)) {
        $t = (int)$v; if ($t > 99999999999) $t = intdiv($t, 1000);
    } elseif (is_string($v) && trim($v) !== '' && strlen($v) <= 40) {
        $t = strtotime(trim($v));
        if ($t === false) return '';
    } else return '';
    if ($t < 946684800) return ''; // prima del 2000: non è una data vera
    return date('Y-m-d H:i:s', $t);
}

/** L'elenco di tag o liste da un valore: lista, o testo con virgole. Al massimo $max voci. */
function integrazioni_api_elenco($v, int $max = 50): array {
    if (is_string($v)) $v = explode(',', $v);
    if (!is_array($v)) return [];
    $out = [];
    foreach (array_slice(array_values($v), 0, $max) as $x) {
        if (is_int($x) && $x > 0) $out[] = $x;
        elseif (is_string($x) && trim($x) !== '') $out[] = trim($x);
    }
    return $out;
}

/**
 * Crea o aggiorna un contatto. Ritorna i dati della risposta (id, creato, stato, iscritto, liste, tag_aggiunti, tag_tolti,
 * attributi, avvisi) oppure ['errore', 'codice', 'motivo'].
 */
function integrazioni_api_contatto_scrivi(array $d): array {
    if (!function_exists('newsletter_schema')) require_once __DIR__ . '/newsletter.php';
    if (!function_exists('newsletter_contatto_crea')) require_once __DIR__ . '/newsletter-contatti.php';
    if (!function_exists('newsletter_tag_aggiungi')) require_once __DIR__ . '/newsletter-tag.php';
    if (!function_exists('nl_consenso_registra')) require_once __DIR__ . '/newsletter-consenso.php';
    newsletter_schema();
    $no = fn(int $c, string $m, string $motivo = '') => ['errore' => $m, 'codice' => $c, 'motivo' => $motivo !== '' ? $motivo : $m];
    $email = is_string($d['email'] ?? null) ? mb_strtolower(trim($d['email'])) : '';
    if ($email === '') return $no(422, 'Manca l\'email: è quella che identifica il contatto (campo "email").', 'email mancante');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) return $no(422, 'L\'email non è valida: scrivila per intero, per esempio nome@esempio.it.', 'email non valida');
    // Il consenso: se c'è, vuole la fonte (in parole) e una data che non sia nel futuro.
    $cons = $d['consenso'] ?? null;
    if ($cons !== null && !is_array($cons)) return $no(422, 'Il campo "consenso" va scritto come oggetto: {"newsletter": true, "data": "2026-12-09 10:30", "fonte": "app delle prenotazioni"}.', 'consenso non valido');
    $vuole = is_array($cons) && ($cons['newsletter'] ?? false) === true;
    $fonte = ''; $quando = '';
    if ($vuole) {
        $fonte = integrazioni_api_testo($cons['fonte'] ?? '', 200);
        if ($fonte === '') return $no(422, 'Con il consenso alla newsletter scrivi anche da dove arriva (campo "consenso.fonte", per esempio "modulo dell\'app delle prenotazioni"): serve per dimostrarlo.', 'consenso senza fonte');
        $quando = isset($cons['data']) ? integrazioni_api_data($cons['data']) : date('Y-m-d H:i:s');
        if ($quando === '') return $no(422, 'La data del consenso non si legge: scrivila come "2026-12-09 10:30" o "2026-12-09T10:30:00+01:00".', 'data del consenso non valida');
        if (strtotime($quando) > time() + 300) return $no(422, 'La data del consenso è nel futuro: scrivi quando la persona ha dato il consenso.', 'data del consenso nel futuro');
    }
    // 3.13.0: l'avviso (solo per i contatti di uno spazio).
    $prop = nl_prop();
    $avviso = null;
    if (array_key_exists('avviso', $d) && $d['avviso'] !== null) {
        if ($prop <= 0) return $no(422, 'Il campo "avviso" vale solo per i contatti di uno spazio: scrivi anche "proprietario".', 'avviso senza proprietario');
        $avviso = integrazioni_api_avviso($d['avviso']);
        if (is_string($avviso)) return $no(422, $avviso, 'avviso non valido');
    }
    $avvisi = [];
    $creato = false;
    $id = newsletter_id_da_email($email);
    if (!$id) {
        if (newsletter_soppresso($email)) return $no(409, 'Questo indirizzo è stato cancellato su richiesta della persona (diritto all\'oblio): il sito non lo può registrare di nuovo da qui.', 'indirizzo cancellato su richiesta');
        $ora = date('Y-m-d H:i:s');
        // Il limite: quello del piano per il sito, quello dello spazio (addon) per gli spazi.
        // 3.14.0: anche lo spazio ha il suo lucchetto, così cento chiamate insieme non passano il suo limite dei contatti.
        $lucchetto = $prop > 0 ? (function_exists('nl_prop_lucchetto') ? nl_prop_lucchetto($prop, true) : true) : limiti_lucchetto_prendi();
        if (!$lucchetto) return $no(409, $prop > 0 ? 'Lo spazio sta registrando altri contatti in questo momento: riprova fra qualche secondo.' : limiti_contatti_messaggio(), 'limite dei contatti');
        try {
            if ($prop <= 0 && !limiti_contatti_ammessi(1)) return $no(409, limiti_contatti_messaggio(), 'limite dei contatti');
            if ($prop > 0 && is_string($pieno = cms_filtro('newsletter_proprietario_posti', true, $prop))) return $no(409, $pieno, 'limite dei contatti dello spazio');
            $nome = integrazioni_api_testo($d['nome'] ?? '', 100);
            $cognome = integrazioni_api_testo($d['cognome'] ?? '', 100);
            if ($vuole) {
                db()->prepare('INSERT INTO ' . tbl('newsletter_iscritti') . " (email, proprietario_id, nome, cognome, stato, fonte, opt_in, consenso_at, consenso_versione, creato, aggiornato) VALUES (?, ?, ?, ?, 'attivo', 'api', 1, ?, 'api', ?, ?)")
                    ->execute([$email, $prop, $nome, $cognome, $quando, $ora, $ora]);
            } else {
                db()->prepare('INSERT INTO ' . tbl('newsletter_iscritti') . " (email, proprietario_id, nome, cognome, stato, fonte, consenso_versione, creato, aggiornato) VALUES (?, ?, ?, ?, 'solo_crm', 'api', '', ?, ?)")
                    ->execute([$email, $prop, $nome, $cognome, $ora, $ora]);
            }
            $id = (int)db()->lastInsertId();
            $creato = true;
        } catch (PDOException $e) {
            // Due chiamate insieme con la stessa email: la seconda trova la riga della prima (UNIQUE sull'email e il proprietario).
            $id = newsletter_id_da_email($email);
            if (!$id) throw $e;
        } finally { if ($prop <= 0) limiti_lucchetto_lascia(); elseif (function_exists('nl_prop_lucchetto')) nl_prop_lucchetto($prop, false); }
        // 3.13.0: lista nera, rimbalzi e spam dell'indirizzo valgono anche per il contatto nuovo di uno spazio.
        if ($creato && $prop > 0 && ($bg = nl_prop_blocco_globale($email))) {
            db()->prepare('UPDATE ' . tbl('newsletter_iscritti') . ' SET stato = ?, blocco_motivo = ?, blocco_at = NOW() WHERE id = ?')->execute([$bg[0], $bg[1], $id]);
            $avvisi[] = 'Questo indirizzo non riceve email (lista nera, rimbalzo o segnalazione di spam): il contatto è registrato ma non gli arriverà niente.';
        }
        if ($creato) {
            newsletter_storia_scrivi($id, 'creato', $vuole ? 'Creato da un altro programma (API) con il consenso alla newsletter' : 'Creato da un altro programma (API), senza consenso: solo nel CRM');
            if ($vuole) {
                nl_consenso_registra($id, 'api', 'Consenso alla newsletter arrivato da un altro programma il ' . date('d/m/Y H:i', strtotime($quando)) . '. Fonte: ' . $fonte, 0);
                newsletter_storia_scrivi($id, 'iscrizione', mb_substr('Iscritto da un altro programma (API): ' . $fonte, 0, 255));
            }
        }
    }
    $c = newsletter_contatto($id);
    $iscrittoOra = false;
    if (!$creato) {
        // Nome e cognome si aggiornano solo se sono scritti nella chiamata.
        $sist = [];
        if (array_key_exists('nome', $d)) $sist['NOME'] = integrazioni_api_testo($d['nome'], 100);
        if (array_key_exists('cognome', $d)) $sist['COGNOME'] = integrazioni_api_testo($d['cognome'], 100);
        if ($sist) newsletter_valori_salva($id, $sist);
        if ($vuole) {
            if (in_array($c['stato'], NL_BLOCCATI, true)) {
                $avvisi[] = 'Il contatto è in lista nera (si è disiscritto, o il suo indirizzo rifiuta le email): il consenso lo può ridare solo lui, iscrivendosi dal sito. Non è stato riiscritto.';
            } elseif (in_array($c['stato'], ['solo_crm', 'in_attesa'], true)) {
                $lim = $c['stato'] === 'in_attesa';
                if ($lim) limiti_lucchetto_prendi();
                try {
                    if ($lim && !limiti_contatti_ammessi(1)) { $avvisi[] = limiti_contatti_messaggio(); }
                    else {
                        $st = db()->prepare('UPDATE ' . tbl('newsletter_iscritti') . " SET stato = 'attivo', opt_in = 1, consenso_at = ?, consenso_versione = 'api', aggiornato = NOW() WHERE id = ? AND stato IN ('solo_crm', 'in_attesa')");
                        $st->execute([$quando, $id]);
                        $iscrittoOra = $st->rowCount() === 1;
                    }
                } finally { if ($lim) limiti_lucchetto_lascia(); }
                if ($iscrittoOra) {
                    nl_consenso_registra($id, 'api', 'Consenso alla newsletter arrivato da un altro programma il ' . date('d/m/Y H:i', strtotime($quando)) . '. Fonte: ' . $fonte, 0);
                    newsletter_storia_scrivi($id, 'iscrizione', mb_substr('Iscritto da un altro programma (API): ' . $fonte, 0, 255));
                }
            }
        }
        $c = newsletter_contatto($id);
    } elseif ($vuole) $iscrittoOra = true;
    // 3.13.0: l'avviso, con la prova nella cronologia.
    if ($avviso && ((string)($c['avviso_data'] ?? '') !== $avviso[0] || (string)($c['avviso_fonte'] ?? '') !== $avviso[1])) {
        db()->prepare('UPDATE ' . tbl('newsletter_iscritti') . ' SET avviso_data = ?, avviso_fonte = ?, aggiornato = NOW() WHERE id = ?')->execute([$avviso[0], $avviso[1], $id]);
        newsletter_storia_scrivi($id, 'avviso', mb_substr('Avviso registrato da un altro programma (API): avvisato il ' . date('d/m/Y', strtotime($avviso[0])) . '. Fonte: ' . $avviso[1], 0, 255));
        $c = newsletter_contatto($id);
    }
    // Liste: solo per chi è iscritto. Con il consenso e senza liste, la lista principale (come il modulo del sito).
    $liste = integrazioni_api_elenco($d['liste'] ?? [], 20);
    $messe = [];
    if ($prop > 0) {
        if ($liste) $avvisi[] = 'I contatti di uno spazio non hanno liste: si raggruppano con i tag.';
    } elseif ($c['stato'] === 'attivo') {
        if (!$liste && $iscrittoOra) $liste = [newsletter_lista_principale()];
        foreach ($liste as $l) {
            $lid = integrazioni_api_lista_id($l);
            if (!$lid) { $avvisi[] = 'La lista «' . integrazioni_testo((string)$l, 60) . '» non esiste: creala prima in Newsletter > Liste.'; continue; }
            newsletter_in_lista($id, $lid);
            $messe[] = $lid;
        }
    } elseif ($liste) {
        $avvisi[] = 'Le liste valgono solo per chi è iscritto alla newsletter: questo contatto non lo è, quindi non è entrato in nessuna lista.';
    }
    if ($iscrittoOra && function_exists('newsletter_flussi_innesco')) {
        try { newsletter_flussi_innesco('iscrizione', 0, $id); } catch (Throwable $e) { error_log('integrazioni: innesco iscrizione: ' . $e->getMessage()); }
    }
    // Attributi (per nome, quelli del pannello). L'email e quelli del sistema no.
    $cambiati = [];
    $attr = $d['attributi'] ?? [];
    if ($attr !== [] && !is_array($attr)) $avvisi[] = 'Il campo "attributi" va scritto come oggetto, per esempio {"CITTA": "Bologna"}: ignorato.';
    elseif (is_array($attr) && $attr) {
        $tutti = newsletter_attributi();
        $dati = [];
        foreach (array_slice($attr, 0, 100, true) as $n => $v) {
            $nome = newsletter_attributo_nome((string)$n);
            $nome = NL_ATTR_ALIAS[$nome] ?? $nome;
            if ($nome === '' || in_array($nome, INTEGRAZIONI_API_ATTR_NO, true)) { $avvisi[] = 'L\'attributo «' . integrazioni_testo((string)$n, 40) . '» non si scrive da qui.'; continue; }
            if (!isset($tutti[$nome])) { $avvisi[] = 'L\'attributo «' . integrazioni_testo((string)$n, 40) . '» non esiste: crealo prima in Newsletter > Attributi.'; continue; }
            if (is_string($v)) $v = integrazioni_api_testo($v, 1000);
            elseif (is_array($v)) $v = array_map(fn($x) => integrazioni_api_testo($x, 200), array_slice($v, 0, 50));
            elseif (!is_scalar($v)) continue;
            $dati[$nome] = $v;
        }
        if ($dati) {
            $e = newsletter_valori_salva($id, $dati);
            $cambiati = $e['cambiati'];
            foreach ($e['errori'] as $x) $avvisi[] = integrazioni_testo($x, 200);
        }
    }
    // Tag: prima si tolgono, poi si aggiungono (i nuovi fanno partire le automazioni "Riceve un tag").
    $tolti = 0; $aggiunti = [];
    $togli = array_values(array_filter(integrazioni_api_elenco($d['tag_togli'] ?? []), 'is_string'));
    if ($togli) $tolti = newsletter_tag_togli($id, array_map('integrazioni_api_tag', $togli), 'da un altro programma (API)');
    $agg = array_values(array_filter(integrazioni_api_elenco($d['tag_aggiungi'] ?? []), 'is_string'));
    if ($agg) {
        $prima = newsletter_tag_di($id);
        newsletter_tag_aggiungi($id, array_map('integrazioni_api_tag', $agg), 'da un altro programma (API)');
        foreach (newsletter_tag_di($id) as $tid => $tn) if (!isset($prima[$tid])) $aggiunti[] = (string)$tn;
    }
    $c = newsletter_contatto($id);
    return [
        'id' => $id, 'creato' => $creato, 'stato' => (string)$c['stato'], 'iscritto' => $c['stato'] === 'attivo',
        'liste' => $messe, 'tag_aggiunti' => $aggiunti, 'tag_tolti' => $tolti, 'attributi' => $cambiati, 'avvisi' => array_values(array_unique($avvisi)),
    ] + ($prop > 0 ? integrazioni_api_ricezione($c) : []);
}

/** Il nome di un tag come arriva (niente tag HTML né caratteri di controllo): lo normalizza newsletter_tag_crea. */
function integrazioni_api_tag(string $t): string {
    return mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F]+/', ' ', strip_tags(mb_scrub($t, 'UTF-8')))), 0, 60);
}

/** L'id di una lista scritta come numero o come nome (0 se non c'è). */
function integrazioni_api_lista_id($l): int {
    if (is_int($l) || (is_string($l) && ctype_digit($l))) {
        $st = db()->prepare('SELECT id FROM ' . tbl('newsletter_liste') . ' WHERE id = ?');
        $st->execute([(int)$l]);
        return (int)$st->fetchColumn();
    }
    $n = integrazioni_api_testo($l, 150);
    if ($n === '') return 0;
    $st = db()->prepare('SELECT id FROM ' . tbl('newsletter_liste') . ' WHERE nome = ? ORDER BY id LIMIT 1');
    $st->execute([$n]);
    return (int)$st->fetchColumn();
}

/** Un contatto per l'API di lettura: email, nome, stato, iscritto, liste, tag, attributi, date. null se non c'è. */
function integrazioni_api_contatto_leggi(string $email): ?array {
    if (!function_exists('newsletter_schema')) require_once __DIR__ . '/newsletter.php';
    if (!function_exists('newsletter_contatto')) require_once __DIR__ . '/newsletter-contatti.php';
    if (!function_exists('newsletter_tag_di')) require_once __DIR__ . '/newsletter-tag.php';
    newsletter_schema();
    $id = newsletter_id_da_email($email);
    if (!$id) return null;
    $c = newsletter_contatto($id);
    if (!$c) return null;
    $liste = [];
    foreach (newsletter_liste_di($id) as $l) $liste[] = ['id' => (int)$l, 'nome' => newsletter_4byte_fuori(newsletter_nome_lista((int)$l))];
    $valori = newsletter_valori_di([$id])[$id] ?? [];
    $attr = [];
    $def = newsletter_attributi();
    foreach ($valori as $n => $v) {
        if (in_array($n, ['EMAIL', 'NOME', 'COGNOME'], true) || in_array($n, INTEGRAZIONI_API_ATTR_NO, true)) continue;
        if (($def[$n]['categoria'] ?? '') === 'global') continue;
        if ($v === '' || $v === [] || $v === null) continue;
        $attr[$n] = is_string($v) ? html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $v;
    }
    return [
        'id' => $id, 'email' => (string)$c['email'],
        'nome' => newsletter_4byte_fuori((string)$c['nome']), 'cognome' => newsletter_4byte_fuori((string)$c['cognome']),
        'stato' => (string)$c['stato'], 'iscritto' => $c['stato'] === 'attivo', 'lista_nera' => in_array($c['stato'], NL_BLOCCATI, true),
        'consenso_il' => $c['consenso_at'] ?? null, 'creato' => (string)$c['creato'], 'aggiornato' => (string)$c['aggiornato'],
        'liste' => $liste, 'tag' => array_values(array_map('strval', newsletter_tag_di($id))), 'attributi' => $attr,
    ] + ((int)($c['proprietario_id'] ?? 0) > 0 ? integrazioni_api_ricezione($c) : []);
}
