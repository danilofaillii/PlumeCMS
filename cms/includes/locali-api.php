<?php
/**
 * 3.0.0, gruppo "locali": l'arrivo delle richieste dei widget (lo chiama api/locali.php).
 *
 * GET  azione=ics   il file .ics di un evento: evento=<id> (addon Eventi, solo pubblicato) oppure cfg+firma (evento scritto nel widget)
 * GET  azione=vcf   il biglietto da visita in .vcf: cfg+firma
 * POST azione=date  "Chiedi queste date" (Calendario disponibilità)
 * POST azione=tavolo la richiesta di un tavolo (Piantina della sala)
 * POST azione=attesa entrare in una lista d'attesa
 * POST azione=prendi prendere il posto offerto dal link dell'email
 *
 * Difese: configurazione firmata con HMAC (nessuno cambia indirizzi, massimi o tavoli dal browser), stessa origine, campo esca,
 * captcha (moduli.js), privacy, limite per impronta e per IP (wl_troppi), date vere e nel futuro, controlli sotto lucchetto.
 * Mai dati personali nei log. Dopo un POST si torna alla pagina con ?wl=<esito>&w=<widget>#wl-<widget>.
 */

require_once __DIR__ . '/moduli.php';
require_once __DIR__ . '/locali-motore.php';

/** Torna alla pagina del widget con l'esito (303: il browser rifà un GET). */
function wl_api_torna(string $pagina, string $w, string $esito, array $extra = []): never {
    $ancora = (string)($extra['ancora'] ?? 'wl-' . $w);
    unset($extra['ancora']);
    $dove = cms_sito_base() . wl_pagina($pagina) . '?' . http_build_query(['wl' => $esito, 'w' => $w] + $extra) . '#' . $ancora;
    header('Cache-Control: no-store');
    header('Location: ' . $dove, true, 303);
    exit;
}

/** Un file da scaricare (.ics, .vcf), senza cache e senza che il browser indovini il tipo. */
function wl_api_file(string $tipo, string $nome, string $corpo): never {
    header('Content-Type: ' . $tipo . '; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nome . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    echo $corpo;
    exit;
}

function wl_api_no(int $codice, string $msg): never {
    http_response_code($codice);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    echo $msg;
    exit;
}

/** I controlli comuni di un modulo: origine, esca, privacy, captcha, limite. Ritorna il codice d'errore o ''. */
function wl_api_controlli(array $p, string $azione, bool $captcha = true): string {
    if (!wl_stesso_sito()) return 'robot';
    if (trim((string)($p['sito_web'] ?? '')) !== '') return 'robot';
    if (empty($p['privacy'])) return 'privacy';
    if ($captcha && !moduli_captcha_valido(is_string($p['captcha'] ?? null) ? $p['captcha'] : '')) return 'captcha';
    if (wl_troppi($azione)) return 'troppi';
    return '';
}

/** Nome, email e telefono puliti; un errore se mancano o non vanno. */
function wl_api_persona(array $p, bool $telefonoObbligatorio): array|string {
    $nome = wl_testo($p['nome'] ?? '', 100);
    $email = mb_strtolower(trim(is_string($p['email'] ?? null) ? $p['email'] : ''));
    $tel = wl_testo($p['telefono'] ?? '', 30);
    if ($nome === '' || preg_match('~https?://|www\.|<|>~i', $nome)) return 'nome';
    if ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email)) return 'email';
    if ($tel !== '' && !preg_match('/^[+0-9 ().\/-]{5,30}$/', $tel)) return 'telefono';
    if ($telefonoObbligatorio && $tel === '') return 'telefono';
    return ['nome' => $nome, 'email' => $email, 'telefono' => $tel];
}

function wl_api_avvia(): void {
    $metodo = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $azione = is_string($_REQUEST['azione'] ?? null) ? (string)$_REQUEST['azione'] : '';
    if ($metodo === 'GET' && $azione === 'ics') wl_api_ics($_GET);
    if ($metodo === 'GET' && $azione === 'vcf') wl_api_vcf($_GET);
    if ($metodo !== 'POST') wl_api_no(405, 'Metodo non ammesso.');
    // Un'azione che nessun widget manda: 404, senza rimandare a una pagina del sito.
    if (!in_array($azione, ['date', 'tavolo', 'attesa', 'prendi'], true)) wl_api_no(404, 'Richiesta non valida.');
    $p = $_POST;
    $pagina = wl_pagina($p['pagina'] ?? '/');
    $w = wl_id_widget($p['w'] ?? '') ?: 'x';
    try {
        switch ($azione) {
            case 'date': wl_api_torna($pagina, $w, wl_api_date($p, $pagina) ?: 'ok');
            case 'tavolo':
                $e = wl_api_tavolo($p, $pagina);
                $extra = $e !== 'ok' && $e !== '' ? ['sala_data' => (string)($p['data'] ?? ''), 'sala_fascia' => (string)($p['fascia'] ?? '')] : [];
                foreach ($extra as $k => $x) if (!is_string($x) || strlen($x) > 40) unset($extra[$k]);
                wl_api_torna($pagina, $w, $e ?: 'ok', $extra);
            case 'attesa': wl_api_torna($pagina, $w, wl_api_attesa($p, $pagina) ?: 'ok', ['ancora' => 'wl-attesa']);
            case 'prendi': wl_api_torna($pagina, $w, wl_api_prendi($p), ['ancora' => 'wl-attesa']);
        }
    } catch (Throwable $x) {
        error_log('locali, ' . $azione . ': ' . $x->getMessage());
        wl_api_torna($pagina, $w, 'posta');
    }
    wl_api_torna($pagina, $w, 'robot');
}

// ---------------------------------------------------------------------------------------------------------------------
// File
// ---------------------------------------------------------------------------------------------------------------------

function wl_api_ics(array $q): never {
    if (is_string($q['evento'] ?? null)) {
        $e = wl_evento($q['evento']);
        if (!$e || $e['stato'] !== 'pubblicato') wl_api_no(404, 'Evento non trovato.');
        $url = rtrim(cms_url_sito(), '/') . evi_url_evento($e);
        $ics = wl_ics(['titolo' => (string)$e['titolo'], 'inizio' => (int)$e['inizio_ts'], 'fine' => (int)($e['fine_ts'] ?? 0), 'luogo' => trim((string)$e['luogo'] . ((string)($e['indirizzo'] ?? '') !== '' ? ', ' . $e['indirizzo'] : '')),
            'descrizione' => strip_tags((string)($e['descrizione'] ?? '')), 'url' => $url, 'uid' => 'evento-' . (int)$e['id']]);
        wl_api_file('text/calendar', wl_nome_file((string)$e['titolo'], 'ics'), $ics);
    }
    $c = wl_verifica('ics', $q['cfg'] ?? null, $q['firma'] ?? null);
    if (!$c || !is_numeric($c['inizio'] ?? null) || (int)$c['inizio'] < 1) wl_api_no(404, 'Link non valido.');
    $ics = wl_ics(['titolo' => wl_testo($c['titolo'] ?? '', 150) ?: 'Evento', 'inizio' => (int)$c['inizio'], 'fine' => (int)($c['fine'] ?? 0), 'luogo' => wl_testo($c['luogo'] ?? '', 150),
        'descrizione' => wl_testo($c['descrizione'] ?? '', 300), 'uid' => 'w-' . substr(md5((string)$q['cfg']), 0, 16)]);
    wl_api_file('text/calendar', wl_nome_file((string)($c['titolo'] ?? 'evento'), 'ics'), $ics);
}

function wl_api_vcf(array $q): never {
    $c = wl_verifica('vcf', $q['cfg'] ?? null, $q['firma'] ?? null);
    if (!$c || wl_testo($c['nome'] ?? '', 100) === '') wl_api_no(404, 'Link non valido.');
    $social = array_values(array_filter(array_map('strval', array_slice((array)($c['social'] ?? []), 0, 9)), fn($u) => preg_match('~^https://[^\s"<>]+$~i', $u)));
    $vcf = wl_vcf(['nome' => wl_testo($c['nome'], 100), 'ruolo' => wl_testo($c['ruolo'] ?? '', 100), 'azienda' => wl_testo($c['azienda'] ?? '', 100), 'telefono' => (string)($c['telefono'] ?? ''),
        'email' => (string)($c['email'] ?? ''), 'sito' => (string)($c['sito'] ?? ''), 'indirizzo' => wl_testo($c['indirizzo'] ?? '', 200), 'social' => $social]);
    wl_api_file('text/vcard', wl_nome_file((string)$c['nome'], 'vcf'), $vcf);
}

// ---------------------------------------------------------------------------------------------------------------------
// Chiedi queste date
// ---------------------------------------------------------------------------------------------------------------------

function wl_api_date(array $p, string $pagina): string {
    $c = wl_verifica('date', $p['cfg'] ?? null, $p['firma'] ?? null);
    if (!$c) return 'robot';
    if ($e = wl_api_controlli($p, 'date')) return $e;
    $dal = wl_data($p['dal'] ?? null); $al = wl_data($p['al'] ?? null);
    $notti = !empty($c['notti']);
    $oggi = new DateTimeImmutable('today');
    if (!$dal || !$al || $dal < $oggi || $al < $dal || ($notti && $al == $dal) || $dal->diff($al)->days > 365 || $dal > $oggi->modify('+2 years')) return 'date';
    $persone = is_string($p['persone'] ?? null) && ctype_digit($p['persone']) ? (int)$p['persone'] : 0;
    if ($persone < 1 || $persone > max(1, min(200, (int)($c['max'] ?? 6)))) return 'persone';
    $chi = wl_api_persona($p, !empty($c['tel']));
    if (is_string($chi)) return $chi;
    $note = wl_testo($p['note'] ?? '', 2000, true);
    // Le notti chieste (o i giorni) non devono avere giorni occupati; i giorni su richiesta vanno bene.
    $ultimo = $notti ? $al->modify('-1 day') : $al;
    $chiave = (string)($c['fonte'] ?? '') === 'prenotazioni' ? 'servizio-' . (int)($c['servizio'] ?? 0) : wl_nome_calendario($c['calendario'] ?? '');
    if (($c['fonte'] ?? '') === 'prenotazioni') {
        $giorni = [];
        for ($m = wl_mese($dal->format('Y-m')); $m <= $ultimo; $m = $m->modify('+1 month')) $giorni += wl_mese_disponibilita($c, $m);
    } else {
        $giorni = wl_giorni($chiave, $dal->format('Y-m-d'), $ultimo->format('Y-m-d'));
    }
    for ($d = $dal; $d <= $ultimo; $d = $d->modify('+1 day')) {
        $s = $giorni[$d->format('Y-m-d')][0] ?? (($c['fonte'] ?? '') === 'prenotazioni' ? 'occupato' : 'libero');
        if ($s === 'occupato' || $s === 'passato') return 'occupate';
    }
    wl_installa();
    $ora = date('Y-m-d H:i:s');
    db()->prepare('INSERT INTO ' . tbl('wl_richieste') . " (tipo, chiave, dal, al, fascia, tavolo, persone, nome, email, telefono, note, stato, pagina, impronta, creato, aggiornato) VALUES ('date', ?, ?, ?, '', '', ?, ?, ?, ?, ?, 'chiesta', ?, ?, ?, ?)")
        ->execute([$chiave, $dal->format('Y-m-d'), $al->format('Y-m-d'), $persone, $chi['nome'], $chi['email'], $chi['telefono'], $note, $pagina, wl_impronta(), $ora, $ora]);
    $n = $dal->diff($al)->days;
    $dati = [($notti ? 'Arrivo' : 'Dal') => wl_data_estesa($dal->format('Y-m-d')), ($notti ? 'Partenza' : 'Al') => wl_data_estesa($al->format('Y-m-d')) . ($notti ? ' (' . $n . ($n === 1 ? ' notte' : ' notti') . ')' : ''),
        'Calendario' => $chiave, 'Persone' => (string)$persone, 'Nome' => $chi['nome'], 'Email' => $chi['email']];
    if ($chi['telefono'] !== '') $dati['Telefono'] = $chi['telefono'];
    if ($note !== '') $dati['Note'] = $note;
    wl_registra_invio('Richiesta di date' . (trim((string)($c['titolo'] ?? '')) !== '' ? ': ' . wl_testo($c['titolo'], 80) : ''), $dati, $chi['nome'], $chi['email'], $chi['telefono'], $pagina, wl_indirizzi(implode(',', (array)($c['a'] ?? []))), '', 'locali_date');
    return '';
}

// ---------------------------------------------------------------------------------------------------------------------
// Tavolo
// ---------------------------------------------------------------------------------------------------------------------

function wl_api_tavolo(array $p, string $pagina): string {
    $c = wl_verifica('tavolo', $p['cfg'] ?? null, $p['firma'] ?? null);
    if (!$c) return 'robot';
    if ($e = wl_api_controlli($p, 'tavolo')) return $e;
    $pianta = wl_piantina((string)(int)($c['piantina'] ?? 0));
    if (!$pianta) return 'tavolo';
    $giorno = wl_data($p['data'] ?? null);
    $oggi = new DateTimeImmutable('today');
    if (!$giorno || $giorno < $oggi || $giorno > $oggi->modify('+' . max(1, min(365, (int)($c['avanti'] ?? 60))) . ' days')) return 'date';
    $fascia = is_string($p['fascia'] ?? null) ? $p['fascia'] : '';
    if (!in_array($fascia, array_map('strval', (array)($c['fasce'] ?? [])), true)) return 'fascia';
    $tid = is_string($p['tavolo'] ?? null) ? $p['tavolo'] : '';
    $tavolo = null;
    foreach ($pianta['tavoli'] as $t) if (hash_equals($t['id'], $tid)) $tavolo = $t;
    if (!$tavolo) return 'tavolo';
    $persone = is_string($p['persone'] ?? null) && ctype_digit($p['persone']) ? (int)$p['persone'] : 0;
    if ($persone < 1 || $persone > max(1, min(60, (int)($c['max'] ?? 12))) || $persone > $tavolo['posti']) return 'persone';
    $chi = wl_api_persona($p, !empty($c['tel']));
    if (is_string($chi)) return $chi;
    $note = wl_testo($p['note'] ?? '', 1000, true);
    wl_installa();
    // Sotto lucchetto: due persone che chiedono lo stesso tavolo nello stesso istante, una sola passa.
    $nomeLucchetto = 'wl_tavolo_' . substr(md5(DB_NAME . '|' . DB_PREFIX . '|' . $pianta['id'] . '|' . $giorno->format('Y-m-d') . '|' . $fascia), 0, 24);
    $preso = (int)db()->query("SELECT GET_LOCK('" . $nomeLucchetto . "', 5)")->fetchColumn();
    if ($preso !== 1) return 'troppi';
    try {
        if (isset(wl_tavoli_occupati((int)$pianta['id'], $giorno->format('Y-m-d'), $fascia)[$tavolo['id']])) return 'preso';
        $ora = date('Y-m-d H:i:s');
        db()->prepare('INSERT INTO ' . tbl('wl_richieste') . " (tipo, chiave, dal, al, fascia, tavolo, persone, nome, email, telefono, note, stato, pagina, impronta, creato, aggiornato) VALUES ('tavolo', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'chiesta', ?, ?, ?, ?)")
            ->execute([(string)$pianta['id'], $giorno->format('Y-m-d'), $giorno->format('Y-m-d'), $fascia, $tavolo['id'], $persone, $chi['nome'], $chi['email'], $chi['telefono'], $note, $pagina, wl_impronta(), $ora, $ora]);
    } finally {
        db()->query("SELECT RELEASE_LOCK('" . $nomeLucchetto . "')");
    }
    $dati = ['Giorno' => wl_data_estesa($giorno->format('Y-m-d')), 'Turno' => $fascia, 'Tavolo' => $tavolo['numero'] . ' (' . $tavolo['posti'] . ' posti' . ($tavolo['zona'] !== '' ? ', ' . $tavolo['zona'] : '') . ')',
        'Sala' => $pianta['nome'], 'Persone' => (string)$persone, 'Nome' => $chi['nome'], 'Email' => $chi['email']];
    if ($chi['telefono'] !== '') $dati['Telefono'] = $chi['telefono'];
    if ($note !== '') $dati['Note'] = $note;
    wl_registra_invio('Richiesta di un tavolo: ' . $dati['Giorno'] . ', ' . $fascia, $dati, $chi['nome'], $chi['email'], $chi['telefono'], $pagina, wl_indirizzi(implode(',', (array)($c['a'] ?? []))), '', 'prenotazione_richiesta');
    return '';
}

// ---------------------------------------------------------------------------------------------------------------------
// Lista d'attesa
// ---------------------------------------------------------------------------------------------------------------------

function wl_api_attesa(array $p, string $pagina): string {
    $c = wl_verifica('attesa', $p['cfg'] ?? null, $p['firma'] ?? null);
    if (!$c) return 'robot';
    $lista = is_string($c['lista'] ?? null) && preg_match('/^(evento:\d{1,9}|lista:[a-z0-9-]{1,60})$/', $c['lista']) ? $c['lista'] : '';
    if ($lista === '') return 'robot';
    if ($e = wl_api_controlli($p, 'attesa')) return $e;
    $chi = wl_api_persona($p, false);
    if (is_string($chi)) return $chi;
    $evento = str_starts_with($lista, 'evento:') ? (int)substr($lista, 7) : 0;
    if ($evento) {
        $ev = wl_evento((string)$evento);
        if (!$ev || !evi_aperte($ev)) return 'chiuse';
    }
    wl_installa();
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('wl_attesa') . " WHERE lista = ? AND email = ? AND stato IN ('attesa','offerto')");
    $st->execute([$lista, $chi['email']]);
    if ((int)$st->fetchColumn() > 0) return 'gia';
    // La lista intera non cresce senza fine (un robot con mille indirizzi): 500 persone in attesa per lista.
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('wl_attesa') . " WHERE lista = ? AND stato IN ('attesa','offerto')");
    $st->execute([$lista]);
    if ((int)$st->fetchColumn() >= 500) return 'troppi';
    $contatto = wl_contatto($chi['email'], $chi['nome']);
    $titolo = wl_testo($c['titolo'] ?? '', 200) ?: 'Lista d\'attesa';
    $consenso = 'Ho letto l\'informativa privacy e accetto che i miei dati servano per la lista d\'attesa di ' . $titolo . '.';
    if ($contatto) {
        if (!function_exists('nl_consenso_registra') && is_file(__DIR__ . '/newsletter-consenso.php')) require_once __DIR__ . '/newsletter-consenso.php';
        if (function_exists('nl_consenso_registra')) nl_consenso_registra($contatto, 'attesa', $consenso, 0);
        if (function_exists('newsletter_storia_scrivi')) newsletter_storia_scrivi($contatto, 'attesa', 'In lista d\'attesa: ' . mb_substr($titolo, 0, 200));
    }
    $ora = date('Y-m-d H:i:s');
    db()->prepare('INSERT INTO ' . tbl('wl_attesa') . " (lista, titolo, evento_id, nome, email, contatto_id, stato, token, offerta_scade, ore, pagina, impronta, creato, aggiornato) VALUES (?, ?, ?, ?, ?, ?, 'attesa', '', NULL, ?, ?, ?, ?, ?)")
        ->execute([$lista, $titolo, $evento, $chi['nome'], $chi['email'], $contatto, max(1, min(168, (int)($c['ore'] ?? WL_ORE_OFFERTA))), $pagina, wl_impronta(), $ora, $ora]);
    // La newsletter solo se la spunta l'ha messa la persona, con la doppia conferma di sempre.
    if (!empty($c['nl']) && !empty($p['newsletter']) && function_exists('newsletter_richiesta')) {
        try { newsletter_richiesta(['email' => $chi['email'], 'nome' => $chi['nome']], ['fonte' => 'attesa']); } catch (Throwable $x) { error_log('locali, newsletter: ' . $x->getMessage()); }
    }
    $corpo = '<p>Ciao ' . h(strtok($chi['nome'], ' ') ?: $chi['nome']) . ',</p><p>sei in lista d\'attesa per <b>' . h($titolo) . '</b>. Se si libera un posto ti scriviamo subito, con un link per prenderlo: il posto resta tuo per qualche ora, poi passa a chi viene dopo.</p><p>Se non ti interessa più, rispondi a questa email e ti togliamo dalla lista.</p>';
    if (function_exists('moduli_email_html') && !posta_invia($chi['email'], 'Sei in lista d\'attesa: ' . mb_substr($titolo, 0, 120), moduli_email_html('Sei in lista d\'attesa', $corpo), moduli_intestazioni(), 'avviso_form')) error_log('locali: email della lista d\'attesa non partita');
    if ($evento) wl_attesa_giro(true);
    return '';
}

/** Prendere il posto dal link: il codice è la prova. Con un evento dell'addon l'iscrizione la fa l'addon (con la sua email). */
function wl_api_prendi(array $p): string {
    if (!wl_stesso_sito()) return 'robot';
    if (wl_troppi('prendi')) return 'troppi';
    $r = wl_offerta(is_string($p['posto'] ?? null) ? $p['posto'] : '', $p['t'] ?? null);
    if (!$r) return 'scaduto';
    $ora = date('Y-m-d H:i:s');
    // Chi arriva per primo vince: l'offerta passa da "offerto" a "preso" con un UPDATE condizionato.
    $su = db()->prepare('UPDATE ' . tbl('wl_attesa') . " SET stato = 'preso', token = '', aggiornato = ? WHERE id = ? AND stato = 'offerto' AND token = ?");
    $su->execute([$ora, (int)$r['id'], (string)$r['token']]);
    if ($su->rowCount() !== 1) return 'scaduto';
    if ((int)$r['evento_id'] > 0) {
        $esito = 'chiuse';
        if (wl_eventi_acceso()) {
            try { $esito = evi_iscrivi((int)$r['evento_id'], ['nome' => (string)$r['nome'], 'email' => (string)$r['email'], 'telefono' => '', 'posti' => 1]); } catch (Throwable $x) { error_log('locali, iscrizione: ' . $x->getMessage()); }
        }
        if (!is_array($esito) && $esito !== 'gia') {
            // Il posto non c'è più (preso da un altro nel frattempo): la persona torna in lista al suo posto.
            db()->prepare('UPDATE ' . tbl('wl_attesa') . " SET stato = 'attesa', offerta_scade = NULL, aggiornato = ? WHERE id = ?")->execute([$ora, (int)$r['id']]);
            return 'esaurito';
        }
        return 'preso';
    }
    // Lista libera: si avvisa l'attività, che conferma.
    wl_registra_invio('Posto preso dalla lista d\'attesa: ' . mb_substr((string)$r['titolo'], 0, 120), ['Lista' => (string)$r['titolo'], 'Nome' => (string)$r['nome'], 'Email' => (string)$r['email']],
        (string)$r['nome'], (string)$r['email'], '', (string)$r['pagina'], wl_indirizzi(''), '', 'locali_attesa');
    return 'preso';
}
