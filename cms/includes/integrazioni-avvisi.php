<?php
/**
 * 3.7.0: gli avvisi firmati verso altri programmi per gli eventi degli addon (Impostazioni > Collegamenti, riquadro
 * "Avvisa altri programmi"). Manuale tecnico, capitolo 93.
 *
 * Un addon dichiara i suoi eventi con il filtro integrazioni_eventi (['corso.completato' => 'Un corso è stato completato']) e,
 * quando succede, chiama integrazioni_avviso_manda($evento, $corpo, $id). Il sito manda il POST firmato a ogni indirizzo che
 * ascolta quell'evento, con la coda, i tentativi e il registro di includes/integrazioni.php (stesso protocollo dei webhook
 * degli ordini: X-Plume-Evento, X-Plume-Id, X-Plume-Tempo, X-Plume-Firma). Il filtro integrazioni_evento_esempio dà il corpo
 * d'esempio per "Manda una prova".
 *
 * Impostazione integrazioni_avvisi: elenco JSON di {id, url, segreto (cifrato), eventi, creato}, al massimo 5 indirizzi.
 * Senza indirizzi niente si mette in coda e niente tabella nasce.
 */

require_once __DIR__ . '/integrazioni.php';

/** Indirizzi al massimo. */
const INTEGRAZIONI_AVVISI_MAX = 5;

/** Gli eventi che gli addon accesi sanno mandare: [nome => etichetta]. Nome: lettere minuscole, cifre, punto e trattino basso. */
function integrazioni_avvisi_eventi(): array {
    // 3.14.0: gli eventi della newsletter sono del nucleo (includes/newsletter-avvisi.php), sempre presenti.
    if (!defined('NL_AVVISI_EVENTI')) require_once __DIR__ . '/newsletter-avvisi.php';
    $base = NL_AVVISI_EVENTI;
    $x = [];
    if (function_exists('cms_filtro')) {
        try { $x = cms_filtro('integrazioni_eventi', []); } catch (Throwable $e) { error_log('integrazioni_eventi: ' . $e->getMessage()); $x = []; }
    }
    $out = [];
    foreach (array_merge(is_array($x) ? $x : [], $base) as $k => $v) {
        if (is_string($k) && preg_match('/^[a-z][a-z0-9_]{0,30}\.[a-z][a-z0-9_]{0,30}$/', $k) && is_string($v)) $out[$k] = integrazioni_testo($v, 120);
    }
    return $out;
}

/** Gli indirizzi salvati: [['id', 'url', 'segreto' (cifrato), 'eventi', 'creato']]. Gli eventi di un addon spento restano salvati. */
function integrazioni_avvisi_tutti(): array {
    $w = json_decode((string)get_setting('integrazioni_avvisi', ''), true);
    $out = [];
    foreach (is_array($w) ? $w : [] as $x) {
        if (!is_array($x) || !is_string($x['id'] ?? null) || !preg_match('/^[a-f0-9]{12}$/', $x['id']) || !is_string($x['url'] ?? null)) continue;
        $ev = array_values(array_filter((array)($x['eventi'] ?? []), fn($e) => is_string($e) && preg_match('/^[a-z][a-z0-9_]{0,30}\.[a-z][a-z0-9_]{0,30}$/', $e)));
        $out[] = ['id' => $x['id'], 'url' => $x['url'], 'segreto' => (string)($x['segreto'] ?? ''), 'eventi' => $ev, 'creato' => (string)($x['creato'] ?? '')];
    }
    return array_slice($out, 0, INTEGRAZIONI_AVVISI_MAX);
}

function integrazioni_avvisi_salva(array $w): void {
    save_setting('integrazioni_avvisi', json_encode(array_values(array_slice($w, 0, INTEGRAZIONI_AVVISI_MAX)), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}

/** Un segreto nuovo (da mostrare una volta sola): "plume_" e 48 caratteri esadecimali, come quelli degli ordini. */
function integrazioni_avvisi_segreto_nuovo(): string {
    return 'plume_' . bin2hex(random_bytes(24));
}

/** Gli eventi scelti nel modulo, solo fra quelli che gli addon accesi conoscono. */
function integrazioni_avvisi_eventi_scelti($v): array {
    $noti = integrazioni_avvisi_eventi();
    return array_values(array_unique(array_filter(is_array($v) ? $v : [], fn($e) => is_string($e) && isset($noti[$e]))));
}

/**
 * Aggiunge un indirizzo. Ritorna ['segreto' => in chiaro, da mostrare una volta] oppure ['errore' => testo].
 */
function integrazioni_avvisi_aggiungi(string $url, array $eventi): array {
    $url = trim($url);
    if (count(integrazioni_avvisi_tutti()) >= INTEGRAZIONI_AVVISI_MAX) return ['errore' => 'Hai già ' . INTEGRAZIONI_AVVISI_MAX . ' indirizzi: togline uno prima di aggiungerne un altro.'];
    if ($url === '' || strlen($url) > 500) return ['errore' => 'Scrivi l\'indirizzo del programma da avvisare (comincia con https://).'];
    $c = integrazioni_url_controlla($url, true);
    if ((string)($c['errore'] ?? '') !== '') return ['errore' => 'Questo indirizzo non va bene: ' . rtrim((string)$c['errore'], '.') . '.'];
    if (!$eventi) return ['errore' => 'Scegli almeno un evento da mandare.'];
    $segreto = integrazioni_avvisi_segreto_nuovo();
    $tutti = integrazioni_avvisi_tutti();
    $tutti[] = ['id' => bin2hex(random_bytes(6)), 'url' => $url, 'segreto' => integrazioni_cifra($segreto), 'eventi' => $eventi, 'creato' => date('Y-m-d H:i:s')];
    integrazioni_avvisi_salva($tutti);
    return ['segreto' => $segreto];
}

/** Cambia un indirizzo: eventi, segreto nuovo o via. Ritorna ['ok' => true, 'segreto' => ...] oppure ['errore' => testo]. */
function integrazioni_avvisi_cambia(string $id, string $azione, array $eventi = []): array {
    $tutti = integrazioni_avvisi_tutti();
    foreach ($tutti as $i => $w) {
        if ($w['id'] !== $id) continue;
        if ($azione === 'togli') { array_splice($tutti, $i, 1); integrazioni_avvisi_salva($tutti); return ['ok' => true]; }
        if ($azione === 'eventi') {
            if (!$eventi) return ['errore' => 'Scegli almeno un evento, oppure togli l\'indirizzo.'];
            $tutti[$i]['eventi'] = $eventi; integrazioni_avvisi_salva($tutti); return ['ok' => true];
        }
        if ($azione === 'rigenera') {
            $s = integrazioni_avvisi_segreto_nuovo();
            $tutti[$i]['segreto'] = integrazioni_cifra($s); integrazioni_avvisi_salva($tutti); return ['ok' => true, 'segreto' => $s];
        }
        return ['errore' => 'Azione sconosciuta.'];
    }
    return ['errore' => 'Indirizzo non trovato.'];
}

/**
 * Un evento è successo: mette in coda l'avviso per ogni indirizzo che lo ascolta. $id_messaggio è lo stesso a ogni nuovo
 * tentativo (X-Plume-Id: chi riceve scarta i doppioni). Non ferma mai chi chiama: un errore va nel log. Ritorna quanti.
 */
function integrazioni_avviso_manda(string $evento, array $corpo, string $id_messaggio): int {
    $n = 0;
    try {
        $tutti = integrazioni_avvisi_tutti();
        if (!$tutti) return 0;
        $corpo = ['evento' => $evento] + $corpo;
        foreach ($tutti as $w) {
            if (!in_array($evento, $w['eventi'], true)) continue;
            $s = integrazioni_decifra($w['segreto']);
            if ($s === '') { error_log('integrazioni avvisi ' . $w['id'] . ': segreto che non si decifra, rigeneralo'); continue; }
            if (integrazioni_webhook_accoda('webhook:avvisi', $w['url'], $s, $evento, $corpo, $id_messaggio)) $n++;
        }
    } catch (Throwable $e) { error_log('integrazioni avvisi: ' . $e->getMessage()); }
    return $n;
}

/** "Manda una prova": l'esempio del primo evento scelto (dal filtro dell'addon), evento <nome>.prova e id che comincia con prova-. */
function integrazioni_avvisi_prova(string $id): string {
    foreach (integrazioni_avvisi_tutti() as $w) {
        if ($w['id'] !== $id) continue;
        $s = integrazioni_decifra($w['segreto']);
        if ($s === '') return 'Il segreto di questo indirizzo non si legge più (il sito è stato copiato altrove?): premi «Rigenera il segreto».';
        $evento = (string)($w['eventi'][0] ?? '');
        if ($evento === '') return 'Questo indirizzo non ascolta nessun evento.';
        $esempio = [];
        if (function_exists('cms_filtro')) {
            try { $esempio = cms_filtro('integrazioni_evento_esempio', [], $evento); } catch (Throwable $e) { $esempio = []; }
        }
        if (!is_array($esempio)) $esempio = [];
        if (!$esempio && function_exists('nl_avviso_esempio')) $esempio = nl_avviso_esempio($evento); // 3.14.0: gli eventi della newsletter
        $corpo = ['evento' => $evento . '.prova', 'prova' => true] + $esempio;
        $ok = integrazioni_webhook_accoda('webhook:avvisi', $w['url'], $s, $evento . '.prova', $corpo, 'prova-' . bin2hex(random_bytes(6)));
        return $ok ? '' : 'La prova non è partita: guarda il Registro delle integrazioni.';
    }
    return 'Indirizzo non trovato.';
}
