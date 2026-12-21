<?php
/**
 * 2.42.0: il giro quotidiano e l'aggiornamento automatico.
 *
 * Il giro, al massimo una volta ogni 24 ore: controllo della versione (che porta anche il conteggio anonimo,
 * includes/versione-nuova.php), controllo dei file del CMS (includes/impronte.php) e, se è il momento, l'aggiornamento
 * automatico. Parte da tre posti:
 *  - dalle visite (giro_da_visite(), chiamata da sito/index.php alla fine di una pagina HTML): solo se il server ha
 *    litespeed_finish_request() o fastcgi_finish_request(), così la pagina arriva al visitore prima e lui non aspetta mai.
 *    È per i siti senza cron in cPanel. Senza quelle funzioni dalle visite non parte niente;
 *  - dal cron giornaliero (cron_giornaliero(), includes/cron.php): sempre, e lì l'aggiornamento non guarda l'ora;
 *  - dalla dashboard (giro_dal_pannello(), a fine pagina): con finish_request il giro intero; senza, solo versione e file
 *    (niente aggiornamento: l'amministratore aspetterebbe il minuto dell'installazione).
 * Lo stato sta in aggiornamenti/giro.json (quando l'ultimo giro, quando il prossimo): una visita legge solo questo file
 * piccolo e, se non è ora, non fa nient'altro. Un blocco su file non bloccante (aggiornamenti/.giro.lock) evita due giri
 * insieme. Nessun parametro dell'indirizzo lo fa partire: un visitatore non può forzarlo. Errori sempre nel log, mai a video.
 *
 * Aggiornamento automatico (Impostazioni > Aggiornamenti, riquadro "Aggiornamenti automatici"; acceso di partenza, anche sui
 * siti che si aggiornano): versione nuova disponibile e ora del sito >= "dalle ore" (o giro del cron) -> scarica e controlla
 * come Installa ora (versione_scarica_e_prepara) -> agg_applica (snapshot prima, ripristino se fallisce) -> controllo dopo:
 * una richiesta alla home e a admin/login.php del sito stesso. Un 5xx o la pagina "Torno subito" (o quella di errore del
 * pannello) = guasto -> agg_ripristina dello snapshot. Se il sito non si può chiamare da sé (connessione rifiutata, hosting
 * che blocca le richieste verso sé stesso) non è un guasto: si scrive "controllo dopo non possibile" e si tiene la versione.
 * Se il sito rispondeva già con un errore prima dell'aggiornamento, lo stesso errore dopo non fa tornare indietro.
 * Mai su un sito con moduli suoi (versione_installabile_qui), mai con un altro pacchetto caricato e non applicato, una volta
 * per versione: se fallisce non riprova la stessa versione da solo (nel pannello c'è "Riprova"). Email all'amministratore
 * con l'esito (posta_notifica_email) e registro nel pannello.
 *
 * Il motore dei pacchetti (includes/aggiornamenti.php) non cambia: qui si usano le sue funzioni.
 */

const GIRO_OGNI = 86400;
const GIRO_REGISTRO = 20;           // voci del registro degli aggiornamenti automatici
const GIRO_TIMEOUT_CONTROLLO = 15;  // secondi per la richiesta del sito a sé stesso
const GIRO_ATTESA_CONTROLLO = 3;   // secondi fra l'installazione e il controllo dopo

function giro_dir(): string {
    return cms_radice() . '/aggiornamenti';
}

/** Lo stato del giro (aggiornamenti/giro.json): ['ultimo' => ts, 'prossimo' => ts, 'quando' => ts, 'da' => ..., 'righe' => []]. */
function giro_stato(): array {
    $s = json_decode((string)@file_get_contents(giro_dir() . '/giro.json'), true);
    return is_array($s) ? $s : [];
}

function giro_salva(array $s): void {
    @mkdir(giro_dir(), 0755, true);
    @file_put_contents(giro_dir() . '/giro.json', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

/** È ora del giro? Legge solo il file piccolo dello stato. */
function giro_dovuto(): bool {
    return time() >= (int)(giro_stato()['prossimo'] ?? 0);
}

/** Il server sa mandare la pagina e poi continuare? (solo per le prove: CMS_GIRO_PROVA nel config fa finta di sì) */
function giro_finisce_prima(): bool {
    return function_exists('litespeed_finish_request') || function_exists('fastcgi_finish_request') || (defined('CMS_GIRO_PROVA') && CMS_GIRO_PROVA === true);
}

/** Manda al browser quello che c'è e chiude la connessione, se il server lo sa fare. */
function giro_manda_pagina(): void {
    if (session_status() === PHP_SESSION_ACTIVE) @session_write_close();
    while (ob_get_level() > 0) { if (!@ob_end_flush()) break; } // i buffer (quello del pannello mette le intestazioni di sicurezza)
    @flush();
    if (function_exists('litespeed_finish_request')) @litespeed_finish_request();
    elseif (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
}

/** Alla fine di una pagina del sito pubblico (sito/index.php, sito_rispondi). Non fa mai aspettare il visitatore. */
function giro_da_visite(): void {
    try {
        if (!giro_finisce_prima() || !giro_dovuto()) return;
        giro_manda_pagina();
        giro_esegui('visita', true);
    } catch (Throwable $e) {
        error_log('giro dalle visite: ' . $e->getMessage());
    }
}

/** Dalla dashboard, a fine pagina (register_shutdown_function). */
function giro_dal_pannello(): void {
    try {
        if (!giro_dovuto()) return;
        $prima = giro_finisce_prima();
        giro_manda_pagina(); // senza finish_request almeno la pagina esce intera prima del giro
        giro_esegui('pannello', $prima);
    } catch (Throwable $e) {
        error_log('giro dal pannello: ' . $e->getMessage());
    }
}

/**
 * Il giro. $da: 'visita', 'pannello', 'cron' (sempre, anche se fatto da poco). $conAggiornamento: si può installare una
 * versione nuova adesso. Ritorna le righe di quello che ha fatto, o null se un altro giro è in corso o non era ora.
 */
function giro_esegui(string $da, bool $conAggiornamento): ?array {
    @mkdir(giro_dir(), 0755, true);
    $blocco = @fopen(giro_dir() . '/.giro.lock', 'c');
    if (!$blocco || !flock($blocco, LOCK_EX | LOCK_NB)) { if ($blocco) fclose($blocco); return null; }
    $vecchio = ini_get('display_errors');
    @ini_set('display_errors', '0');
    try {
        if ($da !== 'cron' && !giro_dovuto()) return null;
        @set_time_limit(900);
        @ignore_user_abort(true);
        $s = giro_stato();
        // Subito il prossimo fra un'ora: un errore a metà non fa ripartire il giro a ogni visita.
        $s['prossimo'] = time() + 3600;
        giro_salva($s);
        $righe = [];
        $completo = $da === 'cron' || (int)($s['ultimo'] ?? 0) <= time() - GIRO_OGNI + 300;
        if ($completo) {
            try {
                require_once __DIR__ . '/versione-nuova.php';
                $c = versione_controlla(true); // porta anche il conteggio anonimo (i, cms, php)
                $righe[] = $c['errore'] !== '' ? 'Versione: controllo non riuscito (' . $c['errore'] . ')'
                    : 'Versione: l\'ultima è la ' . ($c['dati']['versione'] ?? '?') . ', qui c\'è la ' . cms_versione();
            } catch (Throwable $e) { $righe[] = 'Versione: errore, ' . $e->getMessage(); }
            try {
                require_once __DIR__ . '/impronte.php';
                $f = impronte_controlla();
                $righe[] = !empty($f['senza_impronte']) ? 'File del CMS: manca l\'elenco delle impronte (arriva con il prossimo aggiornamento)'
                    : 'File del CMS: ' . $f['controllati'] . ' controllati, ' . $f['n_cambiati'] . ' cambiati, ' . $f['n_mancanti'] . ' mancanti, ' . $f['n_in_piu'] . ' PHP in più';
            } catch (Throwable $e) { $righe[] = 'File del CMS: errore, ' . $e->getMessage(); }
            $s['ultimo'] = time();
        }
        // 3.2.0: il Palinsesto, anche senza cron: le versioni a date cominciate o finite avvisano IndexNow (includes/palinsesto.php).
        try {
            if (!function_exists('palinsesto_giro') && is_file(__DIR__ . '/palinsesto.php')) require_once __DIR__ . '/palinsesto.php';
            if (function_exists('palinsesto_giro') && palinsesto_n() > 0) $righe[] = 'Palinsesto: ' . palinsesto_giro(true);
        } catch (Throwable $e) { $righe[] = 'Palinsesto: errore, ' . $e->getMessage(); }
        if ($conAggiornamento) {
            try { $righe[] = 'Aggiornamento automatico: ' . agg_auto_giro($da); }
            catch (Throwable $e) { $righe[] = 'Aggiornamento automatico: errore, ' . $e->getMessage(); error_log('aggiornamento automatico: ' . $e->getMessage()); }
        }
        // 2.66.0: lo storico di Search Console ogni giorno e il controllo settimanale (includes/seo-audit.php), prima di Hubble che lo riporta.
        if ($completo && is_file(__DIR__ . '/seo-audit.php')) {
            try {
                require_once __DIR__ . '/seo-audit.php';
                if (function_exists('seo_audit_giro')) foreach (seo_audit_giro($da) as $x) $righe[] = 'SEO: ' . $x;
            } catch (Throwable $e) { $righe[] = 'SEO: errore, ' . $e->getMessage(); }
        }
        // 3.1.0 seo: i link interni rotti, a pezzi, dal database e dalla mappa del sito (includes/seo310-pannello.php). Il giro completo
        // riparte dall'inizio; gli altri giri riprendono un controllo lasciato a metà.
        if (is_file(__DIR__ . '/seo310-pannello.php') && is_file(__DIR__ . '/seo-audit.php')) {
            try {
                require_once __DIR__ . '/seo-audit.php';
                if (function_exists('seo_audit_carica')) seo_audit_carica();
                require_once __DIR__ . '/seo310-pannello.php';
                $_l310 = seo310_link_stato();
                if (function_exists('seo310_link_giro') && ($completo || (int)$_l310['offset'] > 0)) $righe[] = 'SEO: ' . seo310_link_giro($completo && (int)$_l310['offset'] <= 0);
            } catch (Throwable $e) { $righe[] = 'SEO, link interni: errore, ' . $e->getMessage(); }
        }
        // 3.16.0: l'accessibilità (includes/accessibilita.php): una volta a settimana un controllo nuovo, negli altri giri il
        // pezzo successivo di un controllo lasciato a metà. Senza controlli accesi e senza giro a metà non fa niente.
        if (is_file(__DIR__ . '/accessibilita.php')) {
            try {
                require_once __DIR__ . '/accessibilita.php';
                if (function_exists('acc_giro_quotidiano')) { $_acc = acc_giro_quotidiano($completo); if ($_acc !== '') $righe[] = 'Accessibilità: ' . $_acc; }
            } catch (Throwable $e) { $righe[] = 'Accessibilità: errore, ' . $e->getMessage(); }
        }
        // 2.68.0: la licenza (includes/licenze.php): il rinnovo e lo stato dal sito ufficiale, solo se il sito ne ha una o la sta comprando.
        if ($completo && is_file(__DIR__ . '/licenze.php')) {
            try {
                require_once __DIR__ . '/licenze.php';
                if (function_exists('licenze_giro')) { $l = licenze_giro($da); if ($l !== '') $righe[] = 'Licenza: ' . $l; }
            } catch (Throwable $e) { $righe[] = 'Licenza: errore, ' . $e->getMessage(); }
        }
        // 3.1.0 (velocità rifinita, includes/velocita.php): il .htaccess con il rimando in un salto e un pezzo di "Converti le foto vecchie".
        if (is_file(__DIR__ . '/velocita.php')) {
            try {
                if (!function_exists('velocita_giro')) require_once __DIR__ . '/velocita.php';
                if (function_exists('velocita_giro')) foreach (velocita_giro(5.0) as $x) $righe[] = 'Velocità: ' . $x;
            } catch (Throwable $e) { $righe[] = 'Velocità: errore, ' . $e->getMessage(); }
        }
        // 3.6.0: le integrazioni (includes/integrazioni.php), solo su un sito che le usa: i webhook rimasti in coda (senza cron
        // il giro frequente non c'è) e, nel giro completo, il registro e gli invii finiti oltre 90 giorni.
        if (is_file(__DIR__ . '/integrazioni.php') && (string)get_setting('integrazioni_schema', '') !== '') {
            try {
                if (!function_exists('integrazioni_coda_giro')) require_once __DIR__ . '/integrazioni.php';
                $_ig = integrazioni_coda_giro(30, 10.0);
                if ($_ig !== '') $righe[] = 'Integrazioni: ' . $_ig;
                if ($completo) { $_ig = integrazioni_pulizia(); if ($_ig !== '') $righe[] = 'Integrazioni: ' . $_ig; }
            } catch (Throwable $e) { $righe[] = 'Integrazioni: errore, ' . $e->getMessage(); }
        }
        // 2.43.0: Hubble, se il sito è collegato a una console: i comandi rimasti in attesa e il rapporto del giorno.
        if (is_file(__DIR__ . '/hubble.php')) {
            try {
                require_once __DIR__ . '/hubble.php';
                if (function_exists('hubble_giro')) { $h = hubble_giro($da, $conAggiornamento, $completo); if ($h !== '') $righe[] = 'Hubble: ' . $h; }
            } catch (Throwable $e) { $righe[] = 'Hubble: errore, ' . $e->getMessage(); }
        }
        $s['quando'] = time();
        $s['da'] = $da;
        $s['righe'] = $righe;
        $s['prossimo'] = giro_prossimo((int)($s['ultimo'] ?? time()), $conAggiornamento || $da === 'visita');
        giro_salva($s);
        foreach ($righe as $r) if (str_contains($r, 'errore')) error_log('plumeCMS, giro quotidiano (' . $da . '): ' . $r);
        return $righe;
    } catch (Throwable $e) {
        error_log('giro quotidiano: ' . $e->getMessage());
        return ['ERRORE: ' . $e->getMessage()];
    } finally {
        @ini_set('display_errors', (string)$vecchio);
        flock($blocco, LOCK_UN);
        fclose($blocco);
    }
}

/**
 * Quando il prossimo giro: 24 ore dopo l'ultimo; prima, se c'è una versione nuova che l'aggiornamento automatico aspetta di
 * installare all'ora scelta (altrimenti un giro sempre alle 2 di notte con "dalle ore 3" non la installerebbe mai).
 */
function giro_prossimo(int $ultimo, bool $guardaAggiornamento): int {
    $base = $ultimo + GIRO_OGNI;
    if (!$guardaAggiornamento) return $base;
    try {
        if (!agg_auto_in_attesa()) return $base;
        // 3.9.0: la finestra della notte (agg_auto_finestra()). Dentro, si riguarda fra un'ora; prima, all'inizio di stanotte;
        // dopo, all'inizio della notte dopo. Passate tre notti senza giro (agg_auto_recupero()), alla prossima visita.
        if (agg_auto_nella_finestra() || agg_auto_recupero()) return min($base, time() + 3600);
        $ora = mktime(agg_auto_ora(), 0, 0);
        if ($ora <= time()) $ora = mktime(agg_auto_ora(), 0, 0, (int)date('n'), (int)date('j') + 1);
        return min($base, $ora);
    } catch (Throwable $e) {
        return $base;
    }
}

// ------------------------------------------------------------
// Aggiornamento automatico
// ------------------------------------------------------------

/**
 * 3.10.0 (scelta di Danilo, 11 dicembre 2026: "sui siti che hanno moduli personalizzati, spenta di partenza"): la spunta
 * "Aggiorna da solo anche se il sito ha moduli suoi" (impostazione aggiornamento_auto_moduli). Spenta, un sito con moduli suoi non
 * si aggiorna da solo e la dashboard lo dice in grande (admin/index.php, #db-indietro).
 */
function agg_auto_con_moduli(): bool {
    return (string)get_setting('aggiornamento_auto_moduli', '0') === '1';
}

/** 3.10.0: l'aggiornamento automatico può installare su questo sito? (senza moduli suoi, o con la spunta accesa) */
function agg_auto_puo_qui(): bool {
    if (function_exists('cms_demo') && cms_demo()) return false; // 3.16.0: la demo non si aggiorna da sola
    require_once __DIR__ . '/versione-nuova.php';
    return versione_installabile_qui() || agg_auto_con_moduli();
}

/** 3.9.0: le ore della finestra della notte, a partire da "Dalle ore" (3 di partenza): 3:00-5:59. */
const AGG_AUTO_FINESTRA_ORE = 3;
/** 3.9.0: dopo quante notti senza un giro nella finestra la versione si installa al primo giro utile. */
const AGG_AUTO_RECUPERO_NOTTI = 3;

function agg_auto_attivo(): bool {
    agg_auto_notte_una_volta();
    return (string)get_setting('aggiornamento_auto', '1') !== '0';
}

/**
 * 3.9.0 (richiesta di Danilo, 11 dicembre 2026: "deve essere già attivo l'aggiornamento automatico alle 03:00 di notte"): una
 * volta sola, su ogni sito, gli aggiornamenti automatici si accendono con "Dalle ore 3", anche dove erano stati spenti o spostati.
 * Dopo, la scelta fatta in Impostazioni > Aggiornamenti resta. Il segno è l'impostazione aggiornamento_auto_notte.
 */
function agg_auto_notte_una_volta(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    try {
        if ((string)get_setting('aggiornamento_auto_notte', '') !== '') return;
        save_setting('aggiornamento_auto', '1');
        save_setting('aggiornamento_auto_ora', '3');
        save_setting('aggiornamento_auto_notte', date('Y-m-d H:i:s'));
    } catch (Throwable $e) { error_log('aggiornamento automatico, notte: ' . $e->getMessage()); }
}

/** 3.9.0: la finestra della notte, [ora di inizio, ora di fine esclusa], nell'ora del sito. */
function agg_auto_finestra(): array {
    $da = agg_auto_ora();
    return [$da, $da + AGG_AUTO_FINESTRA_ORE];
}

/** 3.9.0: adesso siamo nella finestra? (anche a cavallo della mezzanotte, con "Dalle ore 23") */
function agg_auto_nella_finestra(?int $adesso = null): bool {
    $o = (int)date('G', $adesso ?? time());
    [$da, $a] = agg_auto_finestra();
    return $a <= 24 ? ($o >= $da && $o < $a) : ($o >= $da || $o < $a - 24);
}

/**
 * 3.9.0: la versione nuova aspetta da almeno tre notti (nessun giro è caduto nella finestra: un sito con poche visite di notte, un
 * cron che parte di giorno)? Allora si installa al primo giro utile e il registro lo dice. Il giorno in cui la versione è stata vista
 * la prima volta sta nello stato ('attesa' => [versione, dal]).
 */
function agg_auto_recupero(): bool {
    $d = versione_cache()['dati'] ?? null;
    if (!is_array($d)) return false;
    $a = agg_auto_stato()['attesa'] ?? null;
    return is_array($a) && (string)($a['versione'] ?? '') === (string)$d['versione'] && time() - (int)($a['dal'] ?? time()) >= AGG_AUTO_RECUPERO_NOTTI * 86400;
}

/** 3.9.0: segna da quando la versione nuova aspetta (una volta per versione). */
function agg_auto_segna_attesa(string $versione): void {
    $s = agg_auto_stato();
    if ((string)($s['attesa']['versione'] ?? '') === $versione) return;
    $s['attesa'] = ['versione' => $versione, 'dal' => time()];
    agg_auto_stato_salva($s);
}

/** Dalle ore (0-23), predefinito 3. */
function agg_auto_ora(): int {
    $o = (int)get_setting('aggiornamento_auto_ora', '3');
    return $o >= 0 && $o <= 23 ? $o : 3;
}

/** Lo stato: ['fallita' => versione o '', 'registro' => [[quando, da, a, esito, motivo, controllo], ...]]. */
function agg_auto_stato(): array {
    $s = json_decode((string)get_setting('aggiornamento_auto_stato', ''), true);
    return is_array($s) ? $s + ['fallita' => '', 'registro' => []] : ['fallita' => '', 'registro' => []];
}

function agg_auto_stato_salva(array $s): void {
    $s['registro'] = array_slice(array_values((array)($s['registro'] ?? [])), 0, GIRO_REGISTRO);
    save_setting('aggiornamento_auto_stato', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/** C'è una versione nuova che l'aggiornamento automatico installerà (acceso, sito senza moduli, versione non già fallita)? */
function agg_auto_in_attesa(): bool {
    require_once __DIR__ . '/versione-nuova.php';
    if (!agg_auto_attivo() || !agg_auto_puo_qui()) return false;
    $d = versione_cache()['dati'] ?? null;
    if (!is_array($d) || !version_compare((string)$d['versione'], cms_versione(), '>')) return false;
    return (string)agg_auto_stato()['fallita'] !== (string)$d['versione'];
}

/** Il pezzo del giro: decide se installare adesso. Ritorna una riga che dice cosa ha fatto. */
function agg_auto_giro(string $da, bool $forza = false): string {
    require_once __DIR__ . '/versione-nuova.php';
    // 2.53.1: "Aggiorna comunque" di Hubble (richiesta di Danilo, 1 dicembre 2026: "voglio che mi permetti comunque di forzare
    // l'aggiornamento"). Solo con il comando firmato della console ($da 'hubble' e campo forza nel corpo firmato, hubble_accoda()):
    // si installa anche con i moduli del sito, con un pacchetto caricato e non applicato (che resta lì, non applicato e non cancellato)
    // e dopo un tentativo non riuscito della stessa versione. Restano tutti i controlli dell'installazione: firma di plumeCMS
    // obbligatoria, copia prima, controllo dopo, ritorno indietro da solo (agg_auto_installa()).
    $forza = $forza && $da === 'hubble';
    // 2.43.0: il comando "aggiorna" di Hubble ('hubble') segue lo stesso percorso, anche con gli automatici spenti e senza guardare
    // l'ora (lo chiede il tecnico a cui il proprietario ha dato il consenso collegando il sito); valgono sito con moduli suoi e
    // "una volta per versione".
    if (!agg_auto_attivo() && $da !== 'hubble') return 'spento.';
    if (!$forza && !agg_auto_puo_qui()) return 'questo sito ha moduli suoi: le versioni nuove si installano dal pannello (o con la spunta "Aggiorna da solo anche se il sito ha moduli suoi").';
    $d = versione_cache()['dati'] ?? null;
    if (!is_array($d) || !version_compare((string)$d['versione'], cms_versione(), '>')) return 'nessuna versione nuova.';
    if (!$forza && (string)agg_auto_stato()['fallita'] === (string)$d['versione'] && $da !== 'riprova')
        return 'la versione ' . $d['versione'] . ' non si è installata l\'ultima volta: non riprovo da solo (c\'è Riprova in Impostazioni > Aggiornamenti).';
    // 3.9.0: le visite, la dashboard e il cron installano solo nella finestra della notte (dalle 3 alle 6 di partenza); "Riprova"
    // e il comando di Hubble a ogni ora. Dopo tre notti senza un giro nella finestra, al primo giro utile (agg_auto_recupero()).
    $recupero = false;
    if ($da !== 'riprova' && $da !== 'hubble' && !agg_auto_nella_finestra()) {
        agg_auto_segna_attesa((string)$d['versione']);
        if (!agg_auto_recupero()) {
            [$fa, $fb] = agg_auto_finestra();
            return 'la versione ' . $d['versione'] . ' è disponibile: la installo stanotte, fra le ' . sprintf('%02d:00', $fa) . ' e le ' . sprintf('%02d:00', $fb % 24) . '.';
        }
        $recupero = true;
    }
    foreach ($forza ? [] : agg_lista_pacchetti() as $p) {
        if (($p['stato'] ?? '') === 'in_attesa' && ($p['file_zip'] ?? '') !== $d['nome'])
            return 'c\'è un pacchetto caricato e non ancora applicato (' . ($p['nome'] ?? $p['id']) . '): finché resta lì non installo niente da solo.';
    }
    $blocco = @fopen(giro_dir() . '/.auto.lock', 'c');
    if (!$blocco || !flock($blocco, LOCK_EX | LOCK_NB)) { if ($blocco) fclose($blocco); return 'un aggiornamento è già in corso.'; }
    try {
        return agg_auto_installa($recupero ? 'recupero' : $da, $forza);
    } finally {
        flock($blocco, LOCK_UN);
        fclose($blocco);
    }
}

/** Scarica, applica, controlla dopo; torna indietro se il sito è guasto. Scrive registro ed email. */
function agg_auto_installa(string $da, bool $forza = false): string {
    $prima = cms_versione();
    $nuova = (string)(versione_cache()['dati']['versione'] ?? '');
    $voce = ['quando' => time(), 'da' => $prima, 'a' => $nuova, 'esito' => 'fallito', 'motivo' => '', 'controllo' => '', 'origine' => $da];
    if ($forza) $voce['forzato'] = true; // 2.53.1: nel registro del sito resta "Forzato da Hubble" (admin/aggiornamenti.php)
    $tornato = true; // finché il pacchetto non è applicato il sito non cambia
    try {
        $primaDelControllo = agg_auto_controllo_dopo(); // come rispondeva il sito prima: un errore che c'era già non è colpa dell'aggiornamento
        $id = versione_scarica_e_prepara(true); // controlla di nuovo la versione, dimensione e sha256; 2.43.0: solo con la firma di plumeCMS
        $nuova = (string)(versione_cache()['dati']['versione'] ?? $nuova);
        $voce['a'] = $nuova;
        // 2.53.1: forzando su un sito con moduli suoi, il pacchetto non deve toccare la cartella dei moduli. Quello ufficiale non la
        // tocca (scrive solo moduli/.gitkeep e mai addon-attivi.json, tools/cms-pacchetto.py), ma lo si controlla qui, prima della copia.
        // 3.10.0: lo stesso controllo quando il sito ha moduli suoi e la spunta "anche con i moduli" è accesa.
        if (($forza || !versione_installabile_qui()) && ($tocca = agg_auto_tocca_moduli($id)) !== '') {
            agg_elimina_pacchetto($id);
            throw new RuntimeException('il pacchetto cambierebbe la cartella dei moduli del sito (' . $tocca . '): non lo installo, neanche forzando');
        }
        $livello = ob_get_level();
        ob_start();
        $res = agg_applica($id);
        ob_end_clean();
        // 2.63.0: dopo un pacchetto applicato le pagine pronte si rifanno (includes/pagine-pronte.php).
        if (!function_exists('pp_svuota') && is_file(__DIR__ . '/pagine-pronte.php')) require_once __DIR__ . '/pagine-pronte.php'; if (function_exists('pp_svuota')) pp_svuota('aggiornamento automatico');
        if (!$res['ok']) {
            $tornato = (bool)array_filter($res['log'], fn($r) => str_contains($r, 'tornato come prima'));
            throw new RuntimeException($res['riassunto']);
        }
        // Qualche secondo prima del controllo: l'opcache del server web rilegge un file cambiato dopo revalidate_freq (2 secondi di
        // partenza); senza l'attesa la home poteva rispondere ancora con i file di prima e il guasto non si vedeva.
        if (GIRO_ATTESA_CONTROLLO > 0) sleep(GIRO_ATTESA_CONTROLLO);
        $ctl = agg_auto_controllo_dopo();
        $voce['controllo'] = $ctl['testo'];
        if ($ctl['esito'] === 'guasto' && $primaDelControllo['esito'] === 'guasto') {
            $voce['controllo'] .= ' (rispondeva già così prima dell\'aggiornamento: la versione resta)';
        } elseif ($ctl['esito'] === 'guasto') {
            $st = agg_leggi_stato($id);
            $snap = (string)($st['snapshot'] ?? '');
            $log = $snap !== '' ? agg_ripristina($snap) : ['ERRORE: snapshot non trovato'];
            $tornato = $snap !== '' && !array_filter($log, fn($r) => str_starts_with($r, 'ERRORE') || str_starts_with($r, 'Database NON') || str_starts_with($r, 'ATTENZIONE'));
            if ($st) {
                $st['stato'] = 'fallito';
                $st['log'] = array_merge((array)($st['log'] ?? []), ['Controllo dopo l\'aggiornamento automatico: ' . $ctl['testo'] . '.'], array_map(fn($r) => 'Ripristino: ' . $r, $log),
                    [$tornato ? 'Il sito è tornato come prima dell\'aggiornamento.' : 'Il ripristino ha avuto problemi: usa Ripristina sullo snapshot ' . $snap . '.']);
                agg_salva_stato($st);
            }
            throw new RuntimeException('dopo l\'installazione il sito non rispondeva bene (' . $ctl['testo'] . ')');
        }
        $voce['esito'] = 'ok';
        $voce['motivo'] = '';
    } catch (Throwable $e) {
        if (isset($livello)) { while (ob_get_level() > $livello) @ob_end_clean(); }
        $voce['motivo'] = $e->getMessage();
        $voce['tornato'] = $tornato;
    }
    // Lo stato si scrive DOPO l'eventuale ripristino (che rimette anche le impostazioni com'erano nello snapshot).
    try {
        $s = agg_auto_stato();
        $s['fallita'] = $voce['esito'] === 'ok' ? '' : $voce['a'];
        array_unshift($s['registro'], $voce);
        agg_auto_stato_salva($s);
    } catch (Throwable $e) { error_log('aggiornamento automatico, stato: ' . $e->getMessage()); }
    if ($voce['esito'] === 'ok') {
        // I file sono cambiati insieme al loro elenco: il controllo dei file si rifà subito.
        try { require_once __DIR__ . '/impronte.php'; impronte_controlla(); } catch (Throwable $e) {}
    }
    agg_auto_email($voce);
    // 2.43.0: un aggiornamento non riuscito è un evento grave per Hubble: il rapporto parte subito, a fine richiesta.
    if ($voce['esito'] !== 'ok' && is_file(__DIR__ . '/hubble.php')) { require_once __DIR__ . '/hubble.php'; if (function_exists('hubble_evento_grave')) hubble_evento_grave('aggiornamento non riuscito: ' . $voce['motivo']); }
    error_log('plumeCMS, aggiornamento automatico ' . $voce['da'] . ' -> ' . $voce['a'] . ': ' . ($voce['esito'] === 'ok' ? 'fatto' : 'non riuscito, ' . $voce['motivo']));
    return $voce['esito'] === 'ok'
        ? 'installata la versione ' . $voce['a'] . ' (prima ' . $voce['da'] . '). ' . $voce['controllo'] . '.'
        : 'versione ' . $voce['a'] . ' non installata: ' . $voce['motivo'] . '. ' . (!empty($voce['tornato']) ? 'Il sito è com\'era.' : 'Controlla il registro in Impostazioni > Aggiornamenti.');
}

/** 2.53.1: il primo file della cartella dei moduli che il pacchetto in coda scriverebbe o toglierebbe ('' se nessuno). */
function agg_auto_tocca_moduli(string $id): string {
    $m = agg_leggi_manifest(agg_dir('pacchetti') . '/' . basename($id) . '.zip');
    $voci = array_merge(array_map(fn($f) => (string)$f['a'], (array)$m['file']), array_map('strval', (array)$m['elimina']));
    foreach ($voci as $a) if (str_starts_with($a, 'new/moduli/') && $a !== 'new/moduli/.gitkeep') return substr($a, 4);
    return '';
}

/**
 * Il sito chiama sé stesso: la home e la pagina di accesso del pannello. ['esito' => 'ok'|'guasto'|'non_possibile', 'testo' => ...].
 */
function agg_auto_controllo_dopo(): array {
    $sito = rtrim(cms_url_sito(), '/');
    if ($sito === '' || !preg_match('~^https?://~i', $sito)) return ['esito' => 'non_possibile', 'testo' => 'controllo dopo non possibile: l\'indirizzo del sito non è noto'];
    $pannello = giro_url_pannello();
    $pagine = ['la home' => $sito . '/', 'la pagina di accesso del pannello' => $pannello . 'login.php'];
    $fatte = [];
    foreach ($pagine as $nome => $u) {
        $r = agg_auto_prova_pagina($u);
        if ($r['esito'] === 'non_possibile') return ['esito' => 'non_possibile', 'testo' => 'controllo dopo non possibile: ' . $nome . ' ' . $r['testo']];
        if ($r['esito'] === 'guasto') return ['esito' => 'guasto', 'testo' => $nome . ' ' . $r['testo']];
        $fatte[] = $nome . ' ' . $r['testo'];
    }
    return ['esito' => 'ok', 'testo' => 'controllo dopo: ' . implode(', ', $fatte)];
}

/**
 * L'indirizzo del pannello anche da riga di comando. Dal cron cms_url_pannello() non lo sa (cms_base() legge il percorso del
 * file sul disco): si usa quello che il pannello ricorda quando lo apre l'amministratore (impostazione pannello_url, scritta
 * da giro_ricorda_pannello()), altrimenti l'indirizzo del sito più /admin/.
 */
function giro_url_pannello(): string {
    if (PHP_SAPI !== 'cli') return cms_url_pannello();
    $u = (string)get_setting('pannello_url', '');
    if (preg_match('~^https?://[^/]+(/.*)?/admin/$~D', $u)) return $u;
    return rtrim(cms_url_sito(), '/') . '/admin/';
}

/** Ricorda l'indirizzo del pannello (dashboard e Aggiornamenti), per il controllo dopo l'aggiornamento fatto dal cron. */
function giro_ricorda_pannello(): void {
    if (PHP_SAPI === 'cli') return;
    $u = cms_url_pannello();
    if (preg_match('~^https?://[^/]+(/.*)?/admin/$~D', $u) && (string)get_setting('pannello_url', '') !== $u) save_setting('pannello_url', $u);
}

/** Una pagina del sito stesso. */
function agg_auto_prova_pagina(string $u): array {
    if (defined('CMS_AGG_CONTROLLO_PROVA')) $u = (string)CMS_AGG_CONTROLLO_PROVA . (str_contains($u, '/admin/') ? 'admin/login.php' : ''); // solo per le prove
    $codice = 0; $corpo = ''; $errore = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($u);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_HEADER => false,
            CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => GIRO_TIMEOUT_CONTROLLO, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROXY => '', CURLOPT_HTTPHEADER => ['User-Agent: ' . CMS_NOME . '/controllo-dopo-aggiornamento', 'Cache-Control: no-cache'],
            CURLOPT_MAXFILESIZE => 4194304]);
        $corpo = (string)curl_exec($ch);
        $errno = curl_errno($ch);
        $codice = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($errno) $errore = curl_error($ch) . ' (' . $errno . ')';
        curl_close($ch);
    } elseif (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        $ctx = stream_context_create(['http' => ['method' => 'GET', 'timeout' => GIRO_TIMEOUT_CONTROLLO, 'follow_location' => 0, 'ignore_errors' => true,
            'header' => 'User-Agent: ' . CMS_NOME . "/controllo-dopo-aggiornamento\r\n"], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $h = @fopen($u, 'rb', false, $ctx);
        if ($h) {
            foreach ((array)(stream_get_meta_data($h)['wrapper_data'] ?? []) as $r) if (preg_match('~^HTTP/\S+\s+(\d{3})~', (string)$r, $m)) $codice = (int)$m[1];
            $corpo = (string)stream_get_contents($h, 4194304);
            fclose($h);
        } else {
            $errore = 'connessione non riuscita';
        }
    } else {
        return ['esito' => 'non_possibile', 'testo' => 'non si può chiamare: sul server mancano curl e allow_url_fopen'];
    }
    if ($codice === 0) return ['esito' => 'non_possibile', 'testo' => 'non risponde alle richieste del sito stesso (' . ($errore ?: 'nessuna risposta') . ')'];
    if ($codice >= 500) return ['esito' => 'guasto', 'testo' => 'risponde con l\'errore ' . $codice];
    if (str_contains($corpo, '<title>Torno subito</title>') || str_contains($corpo, '<title>Qualcosa non ha funzionato</title>'))
        return ['esito' => 'guasto', 'testo' => 'mostra la pagina di errore'];
    return ['esito' => 'ok', 'testo' => 'risponde ' . $codice];
}

/** L'email all'amministratore con l'esito. */
function agg_auto_email(array $v): void {
    try {
        require_once __DIR__ . '/posta.php';
        $a = posta_notifica_email();
        if ($a === '' || !filter_var($a, FILTER_VALIDATE_EMAIL)) return;
        $sito = (string)cms_impostazione('sito_nome', '') ?: (string)parse_url(cms_url_sito(), PHP_URL_HOST);
        $quando = date('d/m/Y \a\l\l\e H:i', (int)$v['quando']);
        // 2.70.0: con il White label il nome del prodotto dell'agenzia, il mittente e il piede con l'assistenza (includes/marchio.php).
        if (!function_exists('marchio_nome') && is_file(__DIR__ . '/marchio.php')) require_once __DIR__ . '/marchio.php';
        $prodotto = function_exists('marchio_nome') ? marchio_nome() : CMS_NOME;
        if ($v['esito'] === 'ok') {
            $oggetto = '[' . $sito . '] Aggiornato a ' . $prodotto . ' ' . $v['a'];
            $testo = "Ciao,\n\nil sito " . cms_url_sito() . ' si è aggiornato da solo alla versione ' . $v['a'] . ' di ' . $prodotto . ' (prima ' . $v['da'] . "), il $quando.\n"
                . ($v['controllo'] !== '' ? ucfirst($v['controllo']) . ".\n" : '')
                . "\nPrima di aggiornare il pannello ha fatto una copia di sicurezza (snapshot). Se qualcosa non ti torna, in Impostazioni > Aggiornamenti trovi lo snapshot e il pulsante Ripristina.\n"
                . "\nGli aggiornamenti automatici si spengono in Impostazioni > Aggiornamenti: " . giro_url_pannello() . "aggiornamenti.php#auto\n";
        } else {
            $oggetto = '[' . $sito . '] Aggiornamento automatico non riuscito';
            $testo = "Ciao,\n\nil sito " . cms_url_sito() . ' ha provato ad aggiornarsi da solo alla versione ' . $v['a'] . ' di ' . $prodotto . ", il $quando, ma non ci è riuscito.\n"
                . 'Motivo: ' . $v['motivo'] . ".\n\n"
                . (!empty($v['tornato']) ? "Il sito è tornato com'era: resta alla versione " . $v['da'] . ".\n" : "Il ripristino automatico ha avuto problemi: apri Impostazioni > Aggiornamenti e guarda il registro.\n")
                . "\nNon riprova da solo questa versione. Quando vuoi, in Impostazioni > Aggiornamenti premi Riprova: " . giro_url_pannello() . "aggiornamenti.php#auto\n";
        }
        if (!posta_invia($a, $oggetto, $testo . (function_exists('marchio_email_piede') ? marchio_email_piede() : ''), function_exists('marchio_email_intestazioni') ? marchio_email_intestazioni() : '', 'aggiornamento')) error_log('aggiornamento automatico: email non partita: ' . posta_errore());
    } catch (Throwable $e) {
        error_log('aggiornamento automatico, email: ' . $e->getMessage());
    }
}
