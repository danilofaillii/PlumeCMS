<?php
/**
 * Hubble, la console: le pagine pubbliche (evento sito_percorso, sotto /hubble/), con il vestito del sito.
 *
 *   /hubble/                       senza accesso: la presentazione (2.45.0); con l'accesso (2.53.0) il Riepilogo con i grafici (includes/riepilogo.php)
 *   /hubble/siti/                  (2.53.0) i siti con i semafori, i filtri, l'aggiornamento in blocco, "Collega un sito" (fino alla 2.52.0 nella home)
 *   /hubble/siti/aggiorna/, /hubble/siti/lancio/<n>/, /hubble/siti/lancio/<n>/riprova/   (2.53.0) l'aggiornamento in blocco
 *   /hubble/siti/lancio/<n>/forza/   (2.53.1) "Aggiorna comunque" e "Forza i rifiutati", con la seconda conferma
 *   /hubble/siti/pulisci/          (2.59.0) "Pulisci i selezionati" e "Pulisci" del dettaglio: conferma del server, poi un lancio di pulizia
 *   /hubble/cos-e/                 (2.45.0) la presentazione anche per chi è entrato, con "Vai ai tuoi siti" in cima
 *   /hubble/piu-siti/              (2.45.0) "Chiedi più siti" del tecnico: quanti, tipo di lavoro, messaggio, telefono; una richiesta aperta per account
 *                                  (2.46.0) ?quanti=N precompila il numero; nei 30 giorni prima della scadenza dell'ampliamento è una richiesta di rinnovo
 * (2.46.0) In cima a ogni pagina dell'area del tecnico: la striscia della scadenza dell'ampliamento (hc_striscia_scadenza()) e, se ha più
 * siti collegati di quelli che può avere, l'avviso che restano collegati (completi solo i primi fino al limite) ma non se ne aggiungono altri. Il cliente non le vede.
 *   /hubble/registrati/            nome, email, password, condizioni (solo tecnici; i clienti arrivano da un invito)
 *   /hubble/conferma/?t=           conferma dell'email (un pulsante: i filtri antispam aprono i link da soli)
 *   /hubble/accedi/                email e password, poi /hubble/codice/ (sei cifre) o /hubble/attiva-2fa/ al primo accesso
 *   /hubble/password-dimenticata/, /hubble/nuova-password/?t=
 *   /hubble/esci/                  POST
 *   /hubble/aggiungi/              POST: un codice di collegamento nuovo; /hubble/codice-annulla/ POST
 *   /hubble/sito/<sito_id>/        dettaglio con i quattro fronti, online e certificato; POST: aggiorna, rapporto, invita, togli, scollega
 *   /hubble/invito/?t=             l'invito di un cliente (sola lettura su un sito)
 *   /hubble/account/               password, cancella l'account; (2.67.0) il riquadro "Il tuo tema"
 *   /hubble/tema/                  (2.67.0) il tema del tecnico: carte con l'anteprima dei temi di plumeCMS e "Quello di partenza";
 *                                  ?prova=<tema> lo mostra senza salvarlo (includes/tema.php)
 *   /hubble/azzera-2fa/?t=         (2.44.0) conferma dell'azzeramento del secondo fattore chiesto dall'amministratore del pannello
 *   /hubble/marchio/               (2.44.0) "Il tuo marchio" del tecnico: nome dello studio, email di risposta, logo
 *   /hubble/logo/<id>/             (2.44.0) il logo del tecnico: a lui, ai suoi clienti o con la firma k (email)
 *   /hubble/sito/<sito_id>/rapporto/?mese=AAAA-MM   (2.44.0) il rapporto del mese, stampabile; POST (solo proprietario): manda, auto
 *   /hubble/licenze/, /hubble/licenze/vai/   (2.71.0) la licenza dell'account e dei siti collegati (includes/licenza-pagine.php)
 *   ?come=cliente                  (2.71.0) su ogni pagina del tecnico: l'anteprima con il marchio dell'agenzia, come la vede il cliente
 *   /hubble/informativa/, /hubble/condizioni/   bozze dei testi legali
 *
 * Ogni POST: token _ht (hc_csrf_ok), Origin e Referer del sito. Ogni pagina: noindex e Cache-Control private, no-store.
 * Il cliente (accesso in sola lettura) non vede pulsanti, e le azioni mandate a mano in POST si rifiutano (hc_pagina_sito()).
 */
require_once __DIR__ . '/console.php';
require_once __DIR__ . '/testi.php';
require_once __DIR__ . '/mensile.php';
require_once __DIR__ . '/riepilogo.php'; // 2.53.0: il Riepilogo e la sezione Siti
require_once __DIR__ . '/insieme.php'; // 3.4.0: i due modi Insieme e Sito, i pallini, la scheda del sito, la barra dei comandi
require_once __DIR__ . '/organizza-pagine.php'; // 2.62.0: note, promemoria, etichette, finestra di manutenzione
require_once __DIR__ . '/tema.php'; // 2.67.0: il tema del tecnico (/hubble/tema/)
require_once __DIR__ . '/agenzia.php'; // 2.71.0: il marchio dell'agenzia per i clienti del tecnico
require_once __DIR__ . '/licenza-pagine.php'; // 2.71.0: /hubble/licenze/

const HC_MESSAGGI = [
    'uscito' => 'Sei uscito. A presto.',
    'password' => 'Password cambiata. Entra con quella nuova.',
    'attivo' => 'Il tuo account è attivo: entra con email e password. Al primo accesso attivi il secondo fattore.',
    'pw-account' => 'Password cambiata. Sugli altri dispositivi devi entrare di nuovo.',
    'eliminato' => 'Il tuo account è stato cancellato, con i tuoi siti e i loro dati.',
    'entra' => 'Per vedere questa pagina entra con la tua email e la tua password.',
    'scaduta' => 'Troppi codici sbagliati, oppure è passato troppo tempo: entra di nuovo con email e password.',
    'scollegato' => 'Il sito è stato scollegato: i suoi dati sono cancellati dalla console. Il sito se ne accorge alla prossima chiamata.',
    'invito-ok' => 'Fatto: adesso vedi anche questo sito, in sola lettura.',
    'annullato' => 'Codice annullato.',
    'richiesta' => 'Richiesta mandata. Ti abbiamo scritto una email di conferma e ti rispondiamo appena possibile.',
    'promemoria-fatto' => 'Promemoria segnato fatto: non te lo ricordiamo più.', // 2.62.0
    'fuso' => 'Fatto: il fuso orario e la finestra dei siti nuovi sono salvati.', // 2.62.0
];

// ------------------------------------------------------------ Vestito

function hc_html(string $titolo, string $corpo, int $codice = 200): never {
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex');
    header('Referrer-Policy: same-origin');
    $meta = ['titolo' => $titolo . ' - ' . hc_agenzia_nome(), // 2.71.0: il nome dell'agenzia per il suo cliente
         'descrizione' => '', 'robots' => 'noindex', 'canonical' => '', 'og' => []];
    $GLOBALS['sito_senza_popup'] = true;
    sito_html($codice, $meta, $corpo, hc_testa());
}

function hc_testa(): string {
    $dir = dirname(__DIR__) . '/assets/';
    $u = cms_modulo_url('hubble') . '/assets/';
    return '<link rel="stylesheet" href="' . h($u . 'hubble.css?v=' . (int)@filemtime($dir . 'hubble.css')) . '">'
        . '<script src="' . h($u . 'hubble.js?v=' . (int)@filemtime($dir . 'hubble.js')) . '" defer></script>'
        // 2.67.0: il tema scelto dal tecnico (includes/tema.php), dopo lo stile del sito; niente per quello di partenza.
        . hc_tema_testa()
        // 2.71.0: i colori dell'agenzia (misurati) e, per il suo cliente, la testata e il piede del sito nascosti (includes/agenzia.php).
        . hc_agenzia_testa();
}

/** Il riquadro: barra della console (se si è entrati), occhiello, titolo, messaggi, contenuto. */
function hc_riquadro(string $titolo, string $dentro, string $messaggio = '', string $errore = '', bool $largo = false): string {
    // 3.4.0: hc-console (pagine Insieme e Sito) allarga la pagina a 1280 px per le due colonne.
    return '<div class="wrap hc-pagina' . ($largo ? ' hc-larga' : '') . (!empty($GLOBALS['hc_console_larga']) ? ' hc-console' : '') . '">' . hc_barra() . '<article class="pagina-generica hc-art"><span class="occhiello">' . h(hc_agenzia_nome()) . '</span><h1>' . h($titolo) . '</h1>'
        . ($messaggio !== '' ? '<p class="hc-msg hc-ok" role="status">' . h($messaggio) . '</p>' : '')
        . ($errore !== '' ? '<p class="modulo-errore hc-msg" role="alert">' . h($errore) . '</p>' : '')
        . $dentro . hc_agenzia_piede() . '</article></div>';
}

/** La barra della console e la striscia della scadenza, per chi è entrato ('' per gli altri). 2.48.0: separata da hc_riquadro per la presentazione. */
function hc_barra(): string {
    $a = hc_corrente();
    if (!$a) return '';
    // 2.45.0: la versione sempre in vista nell'area personale (tecnico e cliente), anche al telefono: la barra va a capo, la versione resta.
    // 2.71.0: per il cliente di un'agenzia (o nell'anteprima del tecnico) logo e nome dell'agenzia al posto della parola Hubble.
    $ag = hc_agenzia_barra();
    $barra = '<nav class="hc-barra" aria-label="' . h($ag !== '' ? 'Console di ' . hc_agenzia_nome() : 'Console Hubble') . '"><span class="hc-barra-testa">' . ($ag !== '' ? $ag : '<a href="/hubble/" class="hc-marchio">Hubble</a>')
        . '<span class="hc-versione" id="hc-versione" title="La versione di plumeCMS su cui gira la console">' . ($ag !== '' ? 'Versione ' : 'Hubble su plumeCMS ') . h(cms_versione()) . '</span></span>'
        // 2.53.0: Riepilogo e Siti; 3.4.0: l'interruttore "Insieme | Sito" (tasto G) e la barra dei comandi (Ctrl+K), includes/insieme.php.
        . (function_exists('hc_modi_html') ? hc_modi_html() : '')
        . '<span class="hc-barra-voci">' . (function_exists('hc_modi_html') ? '' : hc_voce('/hubble/', 'Riepilogo') . hc_voce('/hubble/siti/', 'Siti'))
        . ($a['ruolo'] === 'tecnico' && empty($GLOBALS['hc_agenzia_prova']) ? hc_voce('/hubble/etichette/', 'Etichette') . hc_voce('/hubble/marchio/', 'Il tuo marchio') . hc_voce('/hubble/piu-siti/', 'Più siti') . hc_voce('/hubble/licenze/', 'Licenze') : '') . hc_voce('/hubble/account/', 'Account')
        . '<form method="post" action="/hubble/esci/" class="hc-esci">' . hc_csrf_campo() . '<button type="submit" class="hc-link">Esci</button></form></span></nav>';
    if (function_exists('hc_comandi_dati') && empty($GLOBALS['hc_agenzia_prova'])) $barra .= hc_comandi_dati($a);
    return $barra . hc_agenzia_striscia($a) . hc_striscia_scadenza($a);
}

/** 2.53.0: una voce della barra, con aria-current="page" se è la pagina aperta (la sezione Siti anche nelle sue pagine). */
function hc_voce(string $u, string $nome): string {
    $qui = rtrim((string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/') . '/';
    $b = cms_sito_base();
    if ($b !== '' && str_starts_with($qui, $b . '/')) $qui = substr($qui, strlen($b));
    $attivo = $u === '/hubble/' ? $qui === '/hubble/' : str_starts_with($qui, $u);
    return '<a href="' . h($u) . '"' . ($attivo ? ' aria-current="page"' : '') . '>' . h($nome) . '</a>';
}

/**
 * 2.46.0: la striscia della scadenza dell'ampliamento dei siti e l'avviso di chi ha più siti collegati del limite, per il tecnico.
 * Colore per fascia (normale sopra i 30 giorni, giallo da 30 a 8, rosso da 7 in giù) e sempre anche una parola e un segno.
 */
function hc_striscia_scadenza(array $a): string {
    if (($a['ruolo'] ?? '') !== 'tecnico') return '';
    $out = '';
    $sc = hc_scadenza_stato($a);
    if ($sc) {
        $ap = hc_richiesta_aperta((int)$a['id']);
        if ($ap) $azione = '<span class="hc-scad-nota">La tua richiesta ' . (!empty($ap['rinnovo']) ? 'di rinnovo' : 'di più siti') . ' è arrivata il ' . h(hc_data($ap['creata'], false)) . ': ti rispondiamo per email.</span>';
        elseif ($sc['rinnovabile']) $azione = '<a class="btn btn-viola" id="hc-rinnova" href="/hubble/piu-siti/?quanti=' . (int)$sc['limite'] . '">Chiedi il rinnovo</a>';
        else $azione = '<span class="hc-scad-nota">Il rinnovo si chiede dal ' . h(hc_data_it(date('Y-m-d', strtotime($sc['data'] . ' -' . HC_GIORNI_RINNOVO . ' days')))) . '. <a href="/hubble/piu-siti/">Ti servono più siti?</a></span>';
        $out .= '<div class="hc-scadenza hc-scad-' . h($sc['livello']) . '" id="hc-scadenza" data-giorni="' . (int)$sc['giorni'] . '"><span class="hc-scad-segno" aria-hidden="true">' . ($sc['livello'] === 'normale' ? 'i' : '!') . '</span>'
            . '<p class="hc-scad-testo"><b>' . h($sc['parola']) . ':</b> ' . h($sc['testo']) . '</p>' . $azione . '</div>';
    }
    $siti = hc_conta_siti((int)$a['id']);
    if ($siti > hc_limite($a)) {
        $out .= '<div class="hc-scadenza hc-scad-rosso" id="hc-oltre" role="status"><span class="hc-scad-segno" aria-hidden="true">!</span><p class="hc-scad-testo"><b>Siti oltre il limite:</b> ' . h(hc_messaggio_oltre($a, $siti)) . '</p>'
            . (hc_richiesta_aperta((int)$a['id']) ? '' : '<a class="btn btn-viola" href="/hubble/piu-siti/?quanti=' . max(HC_RICHIESTA_MIN, $siti) . '">Chiedi il rinnovo</a>') . '</div>';
    }
    return $out;
}

function hc_messaggio(array $q): string {
    return HC_MESSAGGI[(string)($q['m'] ?? '')] ?? '';
}

function hc_campo(string $nome, string $etichetta, string $tipo = 'text', string $valore = '', string $auto = '', string $extra = '', string $aiuto = ''): string {
    static $usati = [];
    $id = 'hc-' . $nome;
    $usati[$id] = ($usati[$id] ?? 0) + 1;
    if ($usati[$id] > 1) $id .= '-' . $usati[$id];
    return '<label for="' . $id . '"><span>' . h($etichetta) . '</span><input id="' . $id . '" name="' . h($nome) . '" type="' . h($tipo) . '" value="' . h($valore) . '"'
        . ($auto !== '' ? ' autocomplete="' . h($auto) . '"' : '') . ($aiuto !== '' ? ' aria-describedby="' . $id . '-aiuto"' : '') . ' ' . $extra . '>'
        . ($aiuto !== '' ? '<small class="hc-aiuto" id="' . $id . '-aiuto">' . h($aiuto) . '</small>' : '') . '</label>';
}

function hc_post(string $k, int $max = 200): string {
    $v = $_POST[$k] ?? '';
    return is_string($v) ? mb_substr($v, 0, $max) : '';
}

function hc_post_ok(): void {
    if (hc_csrf_ok()) return;
    hc_html('Richiesta scaduta', hc_riquadro('Richiesta scaduta', '<p>La pagina era aperta da troppo tempo, oppure il browser non accetta i cookie di questo sito. Torna indietro, ricarica la pagina e riprova.</p>'), 403);
}

/** Dove tornare dopo l'accesso: solo pagine della console. */
function hc_torna(string $t): string {
    return preg_match('~^/hubble/[A-Za-z0-9/_?=&.%-]{0,200}$~', $t) && !preg_match('~^/hubble/(accedi|codice|attiva-2fa|esci)/~', $t) && !str_contains($t, '//') ? $t : '/hubble/';
}

function hc_data(?string $d, bool $ora = true): string {
    if (!$d) return '';
    $t = strtotime($d);
    return $t ? date($ora ? 'd/m/Y H:i' : 'd/m/Y', $t) : '';
}

function hc_fa(?string $d): string {
    if (!$d) return 'mai';
    $s = time() - (int)strtotime($d);
    if ($s < 90) return 'adesso';
    if ($s < 3600) return 'circa ' . (int)round($s / 60) . ' minuti fa';
    if ($s < 86400 * 2) return 'circa ' . (int)round($s / 3600) . ' ore fa';
    return (int)round($s / 86400) . ' giorni fa';
}

/** Chi non è entrato del tutto va alla pagina giusta (accesso, codice o attivazione del 2FA). */
function hc_richiedi(string $torna): array {
    $a = hc_corrente();
    if ($a) return $a;
    $s = hc_sessione();
    if ($s && $s['fase'] === 'mezza') sito_vai(empty($s['account']['totp_attivo']) ? '/hubble/attiva-2fa/?torna=' . rawurlencode($torna) : '/hubble/codice/?torna=' . rawurlencode($torna), 303);
    sito_vai('/hubble/accedi/?m=entra&torna=' . rawurlencode($torna), 303);
}

// ------------------------------------------------------------ Smistamento

function hc_pagina(string $percorso, array $q): void {
    if (!str_ends_with($percorso, '/')) sito_vai($percorso . '/', 301);
    hc_schema();
    $post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    if ($post) hc_post_ok();
    // 2.71.0: l'anteprima del tecnico "così ti vede il cliente" (solo GET: nessuna azione si fa in anteprima).
    if (!$post && ($q['come'] ?? '') === 'cliente') $GLOBALS['hc_agenzia_prova'] = true;
    switch (true) {
        case $percorso === '/hubble/': hc_pagina_home($q);
        case $percorso === '/hubble/cos-e/': hc_pagina_presentazione($q); // 2.45.0: la presentazione anche per chi è entrato
        case $percorso === '/hubble/siti/': hc_pagina_siti($q); // 2.53.0: l'elenco dei siti con i filtri
        case $percorso === '/hubble/siti/aggiorna/': hc_pagina_lancia($post); // 2.53.0: l'aggiornamento in blocco
        case $percorso === '/hubble/siti/pulisci/': hc_pagina_pulisci($post); // 2.59.0: la pulizia sicura dei siti selezionati
        case $percorso === '/hubble/siti/copia/': hc_pagina_copia($post); // 2.60.0: la copia dei siti selezionati
        case (bool)preg_match('~^/hubble/siti/lancio/([1-9][0-9]{0,9})/$~', $percorso, $m): hc_pagina_lancio_stato((int)$m[1]);
        case (bool)preg_match('~^/hubble/siti/lancio/([1-9][0-9]{0,9})/riprova/$~', $percorso, $m): hc_pagina_lancio_riprova((int)$m[1], $post);
        case (bool)preg_match('~^/hubble/siti/lancio/([1-9][0-9]{0,9})/forza/$~', $percorso, $m): hc_pagina_lancio_forza((int)$m[1], $post); // 2.53.1
        case $percorso === '/hubble/piu-siti/': hc_pagina_piu_siti($q, $post); // 2.45.0: "Chiedi più siti"
        case $percorso === '/hubble/licenze/': hc_pagina_licenze($q, $post); // 2.71.0: la licenza dell'account e dei siti
        case $percorso === '/hubble/licenze/vai/': hc_pagina_licenze_vai($q); // 2.71.0: verso il sito ufficiale
        case $percorso === '/hubble/registrati/': hc_pagina_registrati($q, $post);
        case $percorso === '/hubble/conferma/': hc_pagina_conferma($q, $post);
        case $percorso === '/hubble/accedi/': hc_pagina_accedi($q, $post);
        case $percorso === '/hubble/codice/': hc_pagina_codice($q, $post);
        case $percorso === '/hubble/attiva-2fa/': hc_pagina_attiva($q, $post);
        case $percorso === '/hubble/password-dimenticata/': hc_pagina_dimenticata($q, $post);
        case $percorso === '/hubble/nuova-password/': hc_pagina_nuova_password($q, $post);
        case $percorso === '/hubble/esci/':
            if ($post) { hc_esci(); sito_vai('/hubble/accedi/?m=uscito', 303); }
            hc_html('Esci', hc_riquadro('Vuoi uscire?', hc_sessione() ? '<form method="post" action="/hubble/esci/">' . hc_csrf_campo() . '<button class="btn btn-viola" type="submit">Esci dalla console</button></form>' : '<p>Non sei entrato.</p><p><a class="btn btn-viola" href="/hubble/accedi/">Accedi</a></p>'));
        case $percorso === '/hubble/aggiungi/': hc_pagina_aggiungi($post);
        case $percorso === '/hubble/codice-annulla/':
            $a = hc_richiedi('/hubble/');
            if ($post) hc_codice_annulla((int)$a['id'], hc_post('id', 20));
            sito_vai('/hubble/siti/?m=annullato', 303);
        case (bool)preg_match('~^/hubble/sito/([a-f0-9]{32})/$~', $percorso, $m): hc_pagina_sito($m[1], $q, $post);
        case (bool)preg_match('~^/hubble/sito/([a-f0-9]{32})/rapporto/$~', $percorso, $m): hc_pagina_rapporto($m[1], $q, $post);
        case $percorso === '/hubble/azzera-2fa/': hc_pagina_azzera($q, $post);
        case $percorso === '/hubble/marchio/': hc_pagina_marchio($q, $post);
        case $percorso === '/hubble/etichette/': hc_pagina_etichette($q, $post); // 2.62.0
        case $percorso === '/hubble/tema/': hc_pagina_tema($q, $post); // 2.67.0
        case (bool)preg_match('~^/hubble/logo/([1-9][0-9]{0,9})/$~', $percorso, $m): hc_logo_servi((int)$m[1], $q);
        case $percorso === '/hubble/invito/': hc_pagina_invito($q, $post);
        case $percorso === '/hubble/account/': hc_pagina_account($q, $post);
        case $percorso === '/hubble/informativa/': hc_html('Informativa sui dati', hc_riquadro('Informativa sui dati della console', hc_testo_informativa()));
        case $percorso === '/hubble/condizioni/': hc_html('Condizioni d\'uso', hc_riquadro('Condizioni d\'uso della console', hc_testo_condizioni()));
    }
    sito_non_trovato();
}

// ------------------------------------------------------------ Home e elenco dei siti

function hc_pagina_home(array $q): never {
    $a = hc_corrente();
    if (!$a) {
        $s = hc_sessione();
        if ($s && $s['fase'] === 'mezza') hc_richiedi('/hubble/');
        hc_pagina_presentazione($q);
    }
    // 2.53.0: per chi è entrato la prima pagina è il Riepilogo (includes/riepilogo.php); l'elenco dei siti sta in /hubble/siti/.
    // I messaggi che riguardano l'elenco (sito scollegato, codice annullato) vanno lì.
    if (in_array((string)($q['m'] ?? ''), ['scollegato', 'annullato'], true)) sito_vai('/hubble/siti/?m=' . $q['m'], 303);
    hc_pagina_riepilogo($a, $q);
}

/**
 * I semafori di un sito: [nome, livello (ok, attenzione, errore, neutro), testo].
 * 2.45.0: i colori vengono da hc_problemi() (console.php): il livello di un semaforo è la voce più grave della sua categoria e il testo
 * è quello della voce, quindi un semaforo rosso o giallo ha sempre il suo motivo nell'elenco "Cosa c'è da sistemare". Sei semafori:
 * dalla 2.45.0 anche Motori di ricerca (prima i suoi problemi si vedevano solo nel dettaglio).
 */
function hc_semafori(array $s, ?array $problemi = null): array {
    $problemi = $problemi ?? hc_problemi($s);
    $r = hc_rapporto($s);
    // 2.60.0: le categorie nuove (dominio, email, copie, spazio) contano nel semaforo di HC_SEMAFORO_DI: i semafori restano sei.
    $peggiore = function (string $cat) use ($problemi): ?array {
        $p = array_values(array_filter($problemi, fn($x) => (HC_SEMAFORO_DI[$x['cat']] ?? $x['cat']) === $cat));
        if (!$p) return null;
        $n = count($p);
        return [$p[0]['liv'], $p[0]['breve'] . ($n > 1 ? ' (+' . ($n - 1) . ')' : '')];
    };
    $out = [];
    foreach (HC_SEMAFORI as $cat) {
        $nome = HC_CATEGORIE[$cat];
        if ($x = $peggiore($cat)) { $out[] = [$nome, $x[0], $x[1]]; continue; }
        switch ($cat) {
            case 'aggiornamenti': $out[] = $r ? [$nome, 'ok', 'Aggiornato' . ($r['versione'] !== '' ? ' (' . $r['versione'] . ')' : '')] : [$nome, 'neutro', 'In attesa del primo rapporto']; break;
            case 'sicurezza': $out[] = $r ? [$nome, 'ok', 'Nessun problema'] : [$nome, 'neutro', 'In attesa del primo rapporto']; break;
            case 'seo': $out[] = $r ? [$nome, 'ok', 'Visibile ai motori'] : [$nome, 'neutro', 'In attesa del primo rapporto']; break;
            case 'online': $out[] = $s['online'] === null ? [$nome, 'neutro', 'Non ancora controllato'] : [$nome, 'ok', 'Online (' . (int)$s['online_ms'] . ' ms)']; break;
            case 'certificato':
                if ($s['cert_controllato'] === null) $out[] = [$nome, 'neutro', 'Non ancora controllato'];
                elseif ($s['cert_scade'] === null) $out[] = [$nome, 'neutro', ucfirst((string)$s['cert_motivo'] ?: 'non letto')];
                else $out[] = [$nome, 'ok', 'Scade fra ' . (int)floor((strtotime((string)$s['cert_scade']) - time()) / 86400) . ' giorni'];
                break;
            case 'rapporto': $out[] = $s['ultimo_rapporto'] ? [$nome, 'ok', ucfirst(hc_fa($s['ultimo_rapporto']))] : [$nome, 'neutro', 'Ancora nessuno']; break;
        }
    }
    return $out;
}

function hc_segno(string $livello): string {
    $segni = ['ok' => ['&#10003;', 'tutto bene'], 'attenzione' => ['!', 'da guardare'], 'errore' => ['&#10005;', 'problema'], 'neutro' => ['?', 'non ancora noto']];
    [$s, $t] = $segni[$livello] ?? $segni['neutro'];
    return '<span class="hc-segno hc-' . $livello . '" aria-hidden="true">' . $s . '</span><span class="sr-solo">' . $t . ': </span>';
}

/** 2.45.0: l'etichetta dello stato di tutto il sito, con segno e parola (mai solo il colore del bordo). */
function hc_stato_sito(string $liv, int $n): string {
    $t = ['errore' => 'Da sistemare', 'attenzione' => 'Da migliorare', 'ok' => 'Tutto a posto'][$liv] ?? 'Tutto a posto';
    return '<span class="hc-stato hc-stato-' . $liv . '">' . hc_segno($liv) . h($t) . ($n > 0 ? ': ' . $n . ($n === 1 ? ' cosa' : ' cose') : '') . '</span>';
}

/** 2.45.0: una voce di "Cosa c'è da sistemare". $completa: con cosa fare e l'elenco dei file (dettaglio); senza, una riga (elenco dei siti). */
function hc_voce_problema(array $p, bool $completa): string {
    $cat = HC_CATEGORIE[$p['cat']] ?? $p['cat'];
    $grav = HC_GRAVITA[$p['liv']] ?? '';
    if (!$completa) return '<li class="hc-pb hc-pb-' . $p['liv'] . '">' . hc_segno($p['liv']) . '<span><b>' . h($cat) . '</b>: ' . h($p['titolo']) . '</span></li>';
    $h = '<li class="hc-pb hc-pb-' . $p['liv'] . '">' . hc_segno($p['liv']) . '<div class="hc-pb-testo"><p class="hc-pb-testa"><span class="hc-etichetta hc-cat">' . h($cat) . '</span> <span class="hc-grav hc-grav-' . $p['liv'] . '">' . h($grav) . '</span></p>'
        . '<p class="hc-pb-titolo">' . h($p['titolo']) . '</p>';
    if (count($p['file']) > 3) {
        $h .= '<details class="hc-pb-file"><summary>Tutti i ' . count($p['file']) . ' file</summary><ul class="hc-file">';
        foreach ($p['file'] as $f) $h .= '<li><code>' . h($f) . '</code></li>';
        $h .= '</ul></details>';
    }
    return $h . '<p class="hc-pb-cosa"><b>Cosa fare</b>: ' . h($p['cosa']) . '</p></div></li>';
}

/**
 * 2.46.0: la riga dei siti oltre i siti consentiti al tecnico, al posto di tutti i dati. Il tecnico ha "Chiedi il rinnovo" (o la
 * richiesta già arrivata); il cliente legge che i dati tornano quando il tecnico rinnova.
 */
function hc_riga_ridotto(array $s): string {
    $prop = ($s['ruolo_qui'] ?? '') === 'proprietario';
    if (!$prop) return '<p class="hc-ridotto-nota"><span class="hc-segno hc-neutro" aria-hidden="true">i</span> Oltre i siti consentiti al tecnico che lo segue: i dati tornano quando il tecnico rinnova.</p>';
    $ap = hc_richiesta_aperta((int)$s['tecnico_id']);
    $n = hc_conta_siti((int)$s['tecnico_id']);
    return '<p class="hc-ridotto-nota"><span class="hc-segno hc-neutro" aria-hidden="true">i</span> Oltre i siti consentiti: chiedi il rinnovo per vedere di nuovo i dati.</p>'
        . ($ap ? '<p class="hc-aiuto">La tua richiesta è arrivata il ' . h(hc_data($ap['creata'], false)) . ': ti rispondiamo per email.</p>'
            : '<p class="hc-azioni"><a class="btn btn-viola hc-rinnova-sito" href="/hubble/piu-siti/?quanti=' . max(HC_RICHIESTA_MIN, $n) . '">Chiedi il rinnovo</a></p>');
}

/** La scheda di un sito nell'elenco. $sel (2.53.0): la casella per l'aggiornamento in blocco, in testa (solo per il tecnico proprietario). */
function hc_scheda_sito(array $s, string $sel = '', string $dopo = ''): string {
    // 2.46.0: un sito oltre i siti consentiti mostra solo nome e indirizzo.
    if (hc_sito_ridotto($s)) {
        return '<li class="hc-sito hc-sito-ridotto"><div class="hc-sito-testa">' . $sel . '<h3><a href="/hubble/sito/' . h($s['sito_id']) . '/">' . h((string)$s['nome']) . '</a></h3>'
            . '<a class="hc-url" href="' . h((string)$s['sito_url']) . '" rel="noopener noreferrer" target="_blank">' . h((string)$s['sito_url']) . '</a>'
            . ($s['ruolo_qui'] === 'lettura' ? '<span class="hc-etichetta">Sola lettura</span>' : '') . '<span class="hc-etichetta">Solo nome e indirizzo</span></div>' . hc_riga_ridotto($s) . '</li>';
    }
    $pb = hc_problemi($s);
    $liv = hc_livello($pb);
    $sem = '';
    foreach (hc_semafori($s, $pb) as [$nome, $l, $testo]) $sem .= '<li class="hc-sem hc-sem-' . $l . '">' . hc_segno($l) . '<span><b>' . h($nome) . '</b><br>' . h($testo) . '</span></li>';
    $dett = '/hubble/sito/' . h($s['sito_id']) . '/';
    $voci = '';
    if ($pb) {
        $voci = '<ul class="hc-problemi-breve" aria-label="Cosa c\'è da sistemare">';
        foreach (array_slice($pb, 0, 3) as $p) $voci .= hc_voce_problema($p, false);
        $voci .= '</ul>' . (count($pb) > 3 ? '<p class="hc-altri"><a href="' . $dett . '#problemi">+' . (count($pb) - 3) . (count($pb) - 3 === 1 ? ' altro' : ' altri') . ': il dettaglio di ' . h((string)$s['nome']) . '</a></p>' : '');
    }
    return '<li class="hc-sito hc-sito-' . $liv . '"><div class="hc-sito-testa">' . $sel . '<h3><a href="' . $dett . '">' . h((string)$s['nome']) . '</a></h3>'
        . '<span class="hc-url">' . h((string)$s['sito_url']) . '</span>' . $dopo . ($s['ruolo_qui'] === 'lettura' ? '<span class="hc-etichetta">Sola lettura</span>' : '') . ($pb ? hc_stato_sito($liv, count($pb)) : '') . '</div>'
        . hc_riga_spazio($s) . hc_riga_copia($s) . $voci . '<ul class="hc-semafori">' . $sem . '</ul></li>';
}

/** 2.59.0: la riga dello spazio nella scheda di un sito: "Database X · File Y · Si può liberare Z" (niente se il rapporto non lo dice). */
function hc_riga_spazio(array $s): string {
    $sp = hc_spazio($s);
    if (!$sp) return '';
    $lib = hc_liberabile($s);
    return '<p class="hc-spazio-riga' . ($lib >= HC_SOGLIA_PULIRE ? ' hc-spazio-pulire' : '') . '"><span>Database ' . h(hc_peso((int)$sp['db_byte'])) . '</span> &middot; <span>File ' . h(hc_peso(array_sum(array_map('intval', (array)$sp['file'])))) . '</span>'
        . ' &middot; <span class="hc-spazio-lib">Si può liberare ' . h(hc_peso($lib)) . '</span></p>';
}

/** 2.60.0: la riga della copia nella scheda di un sito: "Ultima copia: ..." (con "copia settimanale accesa"), dopo il primo rapporto. */
function hc_riga_copia(array $s): string {
    if (!hc_rapporto($s)) return '';
    $g = hc_copia_giorni($s);
    return '<p class="hc-copia-riga' . ($g !== null && $g >= HC_GIORNI_COPIA ? ' hc-copia-vecchia' : '') . '">Ultima copia: ' . h(hc_copia_frase($s)) . ((int)($s['copia_auto'] ?? 0) === 1 ? ' &middot; copia settimanale accesa' : '') . '</p>';
}

/**
 * 2.59.0: la sezione "Spazio" del dettaglio, per tutti (anche il cliente, senza pulsante): peso del database e delle tabelle più pesanti,
 * peso dei file, quanto libera la pulizia sicura voce per voce, l'ultima pulizia fatta da qui. Il pulsante "Pulisci" solo al tecnico
 * proprietario e solo se il sito la sa fare (dalla 2.59.0): porta alla conferma di /hubble/siti/pulisci/.
 */
function hc_sezione_spazio(array $s, bool $proprietario): string {
    $sp = hc_spazio($s);
    $h = '<section class="hc-fronte" id="spazio" aria-labelledby="hc-f-sp"><h2 id="hc-f-sp">Spazio</h2>';
    if (!$sp) {
        $no = hc_pulisci_no($s);
        return $h . '<p class="hc-vuoto">Il sito non dice ancora quanto pesa: lo fa dalla versione ' . HC_PULISCI_DA . ' in su' . ($no !== '' && str_contains($no, 'vecchio') ? ' (aggiornalo per vederlo qui)' : '') . '.</p></section>';
    }
    $file = array_map('intval', (array)$sp['file']);
    $lib = hc_liberabile($s);
    $h .= hc_numeri([
        ['Database', hc_peso((int)$sp['db_byte']) . ' (' . (int)$sp['db_tabelle'] . ((int)$sp['db_tabelle'] === 1 ? ' tabella)' : ' tabelle)')],
        ['File caricati (uploads)', hc_peso($file['uploads'] ?? 0)],
        ['Aggiornamenti, snapshot e copie', hc_peso($file['aggiornamenti'] ?? 0)],
        ['Log', hc_peso($file['logs'] ?? 0)],
        ['Si può liberare con la pulizia sicura', hc_peso($lib), $lib >= HC_SOGLIA_PULIRE ? 'attenzione' : 'ok'],
    ]);
    if (!empty($sp['tabelle_top'])) {
        $h .= '<h3>Le tabelle più pesanti</h3><ul class="hc-elenco hc-spazio-tabelle">';
        foreach ($sp['tabelle_top'] as $t) $h .= '<li><code>' . h((string)$t['nome']) . '</code>: ' . h(hc_peso((int)$t['byte'])) . '</li>';
        $h .= '</ul>';
    }
    $voci = (array)($sp['liberabile']['voci'] ?? []);
    if ($voci) {
        $h .= '<h3>Cosa toglie la pulizia sicura</h3><ul class="hc-elenco hc-spazio-voci">';
        foreach ($voci as $v) $h .= '<li>' . h((string)$v['titolo']) . ': ' . h(hc_peso((int)$v['byte'])) . (!empty($v['stima']) ? ' (stima, non entra nel totale)' : '') . '</li>';
        $h .= '</ul>';
    } else $h .= '<p class="hc-aiuto">Niente da togliere con la pulizia sicura: il sito è già in ordine.</p>';
    if (($sp['liberabile']['bloccata'] ?? '') !== '') $h .= '<p class="hc-aiuto">Adesso il sito non pulirebbe: ' . h((string)$sp['liberabile']['bloccata']) . '</p>';
    if (empty($sp['file_finito'])) $h .= '<p class="hc-aiuto">Alcune cartelle sono molto grandi: il sito le ha misurate solo in parte, i numeri veri sono un po\' più alti.</p>';
    $u = $sp['ultima_pulizia'] ?? null;
    if (is_array($u) && (int)($u['quando'] ?? 0) > 0) $h .= '<p class="hc-sotto" id="hc-ultima-pulizia">Ultima pulizia da qui: il ' . h(date('d/m/Y \a\l\l\e H:i', (int)$u['quando'])) . ', liberati ' . h(hc_peso((int)$u['byte'])) . '.</p>';
    $h .= '<p class="hc-sotto">Misurato il ' . h(date('d/m/Y \a\l\l\e H:i', (int)$sp['quando'])) . ' (il sito rifà il conto una volta al giorno e dopo ogni pulizia).</p>';
    $h .= '<h3>Spazio nel tempo</h3>' . hc_grafico_pesi((int)$s['id']); // 2.60.0
    if ($proprietario) {
        $no = hc_pulisci_no($s);
        if ($no === '') {
            $h .= '<form method="post" action="/hubble/siti/pulisci/" class="hc-azioni" id="hc-pulisci-sito">' . hc_csrf_campo() . '<input type="hidden" name="modo" value="selezionati"><input type="hidden" name="sito[]" value="' . h($s['sito_id']) . '">'
                . '<button class="btn btn-filo" type="submit">Pulisci</button></form>'
                . '<p class="hc-aiuto">Prima ti mostriamo quanto si libera e ti chiediamo di confermare. Mai immagini, cestino, copie del sito o contenuti.</p>';
        } else $h .= '<p class="hc-aiuto">' . h(ucfirst($no)) . '.</p>';
    }
    return $h . '</section>';
}

// ------------------------------------------------------------ Aggiungi un sito

function hc_pagina_aggiungi(bool $post): never {
    $a = hc_richiedi('/hubble/siti/');
    if (!$post) sito_vai('/hubble/siti/', 303);
    try {
        $codice = hc_codice_crea($a);
    } catch (RuntimeException $e) {
        hc_html('Aggiungi un sito', hc_riquadro('Aggiungi un sito', '<p><a href="/hubble/siti/">&larr; Torna ai tuoi siti</a></p>', '', $e->getMessage()), 403);
    }
    $html = '<p>Ecco il codice per collegare un sito. Vale ' . HC_ORE_CODICE . ' ore e si usa una volta sola. Lo ritrovi anche in Siti, Collega un sito, finché non lo usi.</p>'
        . '<div class="hc-codice-box"><code class="hc-codice" id="hc-nuovo">' . h($codice) . '</code><button type="button" class="btn btn-viola hc-copia" data-hc-copia="hc-nuovo">Copia il codice</button></div>'
        . '<h2>Cosa fa chi gestisce il sito</h2><ol class="hc-passi">'
        . '<li>Entra nel pannello del sito (l\'indirizzo del sito con /admin/ in fondo).</li>'
        . '<li>Apre Impostazioni, Hubble.</li>'
        . '<li>Incolla il codice nel campo "Codice di collegamento" e preme "Collega a Hubble".</li>'
        . '<li>Deve comparire "Collegato a Hubble". Da quel momento il sito manda un rapporto al giorno.</li></ol>'
        . '<p class="hc-aiuto">Incollare il codice è il consenso di chi gestisce il sito: senza quel passo la console non vede niente. Il sito serve aggiornato almeno alla 2.43.0.</p>'
        . '<p><a class="btn btn-filo" href="/hubble/siti/">Torna ai tuoi siti</a></p>';
    hc_html('Aggiungi un sito', hc_riquadro('Il codice per il tuo sito', $html));
}

// ------------------------------------------------------------ Dettaglio di un sito

function hc_pagina_sito(string $sitoId, array $q, bool $post): never {
    $a = hc_richiedi('/hubble/sito/' . $sitoId . '/');
    $s = hc_sito_per_account($a, $sitoId);
    if (!$s) sito_non_trovato();
    $GLOBALS['hc_sito_tecnico'] = (int)$s['tecnico_id']; // 2.71.0: il marchio dell'agenzia è quello del tecnico di questo sito
    $proprietario = $s['ruolo_qui'] === 'proprietario';
    $msg = $post ? '' : hc_messaggio($q); $err = '';
    $ridotto = hc_sito_ridotto($s); // 2.46.0: oltre i siti consentiti, solo nome, indirizzo e Scollega
    if ($post) {
        // Il cliente (sola lettura) non ha azioni: qualsiasi POST è rifiutato, anche fatto a mano.
        if (!$proprietario) hc_html('Sola lettura', hc_riquadro('Sola lettura', '<p>Questo sito lo vedi in sola lettura: le azioni le fa il tecnico che lo segue.</p><p><a href="/hubble/sito/' . h($sitoId) . '/">&larr; Torna al sito</a></p>'), 403);
        $azione = hc_post('azione', 20);
        if ($ridotto && $azione !== 'scollega') hc_html('Oltre i siti consentiti', hc_riquadro('Oltre i siti consentiti', '<p>Questo sito è oltre i siti consentiti al tuo account: puoi solo scollegarlo. Chiedi il rinnovo per usarlo di nuovo.</p><p><a href="/hubble/sito/' . h($sitoId) . '/">&larr; Torna al sito</a></p>'), 403);
        try {
            switch ($azione) {
                case 'aggiorna':
                case 'rapporto':
                case 'copia': // 2.60.0: "Fai una copia adesso"
                    // 2.62.0: "Ignora la finestra" (solo se adesso è chiusa) chiede prima la seconda conferma.
                    $ign = hc_post('ignora_finestra', 1) === '1' && hc_finestra_aspetta($s, $azione);
                    if ($ign && hc_post('conferma_finestra', 1) !== '1') hc_finestra_conferma_sito($s, $azione);
                    $r = hc_comando($s, $azione, (int)$a['id'], false, $ign);
                    if ($r['motivo'] === 'scollegato') sito_vai('/hubble/siti/?m=scollegato', 303);
                    if ($r['motivo'] === 'finestra') { $msg = 'Adesso sei fuori dalla finestra di manutenzione del sito: il comando aspetta e parte da solo ' . ($r['apre'] !== '' ? $r['apre'] : 'quando si apre') . '. Lo vedi in Comandi, "in attesa della finestra".'; break; }
                    $msg = $r['diretto']
                        ? ['aggiorna' => 'Il sito ha ricevuto il comando: controlla la versione ufficiale e la installa se è più nuova. L\'esito arriva con il prossimo rapporto.',
                            'rapporto' => 'Il sito ha ricevuto la richiesta: il rapporto arriva fra pochi secondi. Ricarica la pagina.',
                            'copia' => 'Il sito ha ricevuto il comando: fa la copia e la tiene in Impostazioni, Copia del sito. L\'esito arriva con il rapporto che segue, di solito in pochi minuti.'][$azione]
                        : 'Il sito non ha risposto alla chiamata diretta (' . $r['motivo'] . '): riceve il comando con il prossimo rapporto, al più tardi domani.';
                    break;
                case 'copia-auto': // 2.60.0: la copia settimanale, accesa o spenta per sito
                    $acc = !empty($_POST['copia_auto']) ? 1 : 0;
                    if ($acc && ($m = hc_copia_no($s)) !== '') throw new RuntimeException('La copia settimanale non si può accendere: ' . $m . '.');
                    db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET copia_auto = ? WHERE id = ?')->execute([$acc, (int)$s['id']]);
                    $msg = $acc ? 'Copia settimanale accesa: la console chiede al sito una copia ogni 7 giorni (se ne ha già una più recente, aspetta).' : 'Copia settimanale spenta.';
                    break;
                // 2.62.0: note, promemoria, etichette e finestra (il sito è già del tecnico: hc_sito_per_account e $proprietario)
                case 'note':
                    hc_note_salva($s, hc_post('note', HC_NOTA_MAX * 2));
                    $msg = 'Note salvate.';
                    break;
                case 'promemoria-aggiungi':
                    hc_promemoria_aggiungi($s, $a, hc_post('giorno', 40), hc_post('testo', HC_PROMEMORIA_TESTO * 2));
                    $msg = 'Promemoria aggiunto.';
                    break;
                case 'promemoria-fatto':
                    if (!hc_promemoria_fatto((int)$s['id'], (int)hc_post('id', 12))) throw new RuntimeException('Questo promemoria non c\'è più, oppure è già fatto.');
                    if (hc_post('torna', 12) === 'riepilogo') sito_vai('/hubble/?m=promemoria-fatto#hc-df-t', 303);
                    $msg = 'Promemoria segnato fatto.';
                    break;
                case 'promemoria-elimina':
                    if (!hc_promemoria_elimina((int)$s['id'], (int)hc_post('id', 12))) throw new RuntimeException('Questo promemoria non c\'è più.');
                    $msg = 'Promemoria eliminato.';
                    break;
                case 'etichette':
                    $n = hc_sito_etichette_salva($s, (int)$a['id'], $_POST['etichette'] ?? []);
                    hc_etichette_mappa_azzera();
                    $msg = $n ? 'Etichette salvate.' : 'Fatto: il sito non ha più etichette.';
                    break;
                case 'finestra':
                    $f = hc_finestra_da_modulo(hc_post('finestra_modo', 10), $_POST['giorni'] ?? [], hc_post('da', 20), hc_post('a', 20));
                    hc_finestra_salva($s, $f);
                    $msg = $f ? 'Finestra salvata: ' . hc_finestra_testo($f) . '.' : 'Fatto: nessuna finestra, i comandi partono subito.';
                    break;
                case 'invita':
                    hc_invita($a, $s, hc_post('email', 190));
                    $msg = 'Invito mandato. Il link vale ' . HC_GIORNI_INVITO . ' giorni.';
                    break;
                case 'invito-annulla':
                    hc_invito_annulla((int)$s['id'], hc_post('id', 20));
                    $msg = 'Invito annullato.';
                    break;
                case 'togli':
                    hc_accesso_togli((int)$s['id'], (int)hc_post('account', 12));
                    $msg = 'Fatto: quel cliente non vede più il sito.';
                    break;
                case 'scollega':
                    if (empty($_POST['sicuro'])) throw new RuntimeException('Per scollegare il sito spunta la casella di conferma.');
                    hc_sito_togli((int)$s['id']);
                    sito_vai('/hubble/siti/?m=scollegato', 303);
                default:
                    throw new RuntimeException('Richiesta non valida.');
            }
        } catch (RuntimeException $e) { $err = $e->getMessage(); }
        $s = hc_sito_per_account($a, $sitoId) ?? $s;
    }
    // 3.4.0: il sito si apre nel modo Sito, con l'elenco a sinistra e la scheda a destra (includes/insieme.php). ?frammento=1: solo la scheda,
    // per il passaggio da un sito all'altro senza ricaricare (stessi controlli: un sito di altri è già un 404 qui sopra).
    $resto = http_build_query(array_filter(['f' => hc_filtro($q['f'] ?? 'tutti') !== 'tutti' ? hc_filtro($q['f'] ?? 'tutti') : '', 'c' => hc_controllo($q['c'] ?? ''), 'q' => hc_cerca($q['q'] ?? ''), 'e' => (int)($q['e'] ?? 0) ?: '']));
    $scheda = hc_scheda_html($s, $proprietario, $post ? '' : hc_controllo($q['apri'] ?? ''), '/hubble/siti/' . ($resto !== '' ? '?' . $resto : ''));
    if (!$post && ($q['frammento'] ?? '') === '1') {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: private, no-store');
        header('X-Robots-Tag: noindex');
        header('Vary: X-Requested-With');
        echo $scheda;
        exit;
    }
    hc_sito_pagina($a, $q, $scheda, (string)$s['sito_id'], (string)$s['nome'], $msg, $err);
}

/** 2.46.0: il dettaglio di un sito oltre i siti consentiti: nome, indirizzo, la riga del rinnovo e (per il tecnico) Scollega. Nessun dato. */
function hc_dettaglio_ridotto(array $s, bool $proprietario): string {
    $id = h($s['sito_id']);
    $h = '<p class="hc-sotto"><a href="/hubble/siti/">&larr; Tutti i siti</a> &middot; <a href="' . h((string)$s['sito_url']) . '" rel="noopener noreferrer" target="_blank">' . h((string)$s['sito_url']) . '</a>'
        . ($proprietario ? '' : ' &middot; <span class="hc-etichetta">Sola lettura</span>') . '</p>';
    $h .= '<section class="hc-ridotto" id="hc-ridotto">' . hc_riga_ridotto($s + ['ruolo_qui' => $proprietario ? 'proprietario' : 'lettura']) . '</section>';
    if ($proprietario) {
        $h .= '<section class="hc-fronte hc-pericolo" aria-labelledby="hc-f8"><h2 id="hc-f8">Scollega il sito</h2><p>La console cancella tutti i dati di questo sito. Il sito se ne accorge alla prossima chiamata e cancella il collegamento anche dalla sua parte. Se scolleghi uno dei siti completi, il primo dei siti ridotti torna completo.</p>'
            . '<form method="post" action="/hubble/sito/' . $id . '/">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="scollega"><label class="spunta"><input type="checkbox" name="sicuro" value="1" required> <span>Sì, scollega questo sito dalla console</span></label>'
            . '<p class="hc-azioni"><button class="btn hc-btn-pericolo" type="submit">Scollega il sito</button></p></form></section>';
    }
    return $h;
}

/** Una riga di numeri: [etichetta, valore, livello]. */
function hc_numeri(array $righe): string {
    $h = '<dl class="hc-numeri">';
    foreach ($righe as $r) {
        $liv = $r[2] ?? '';
        $h .= '<div' . ($liv !== '' ? ' class="hc-n-' . $liv . '"' : '') . '><dt>' . h((string)$r[0]) . '</dt><dd>' . ($liv !== '' ? hc_segno($liv) : '') . h((string)$r[1]) . '</dd></div>';
    }
    return $h . '</dl>';
}

function hc_sino(bool $v): string { return $v ? 'sì' : 'no'; }

function hc_dettaglio(array $s, bool $proprietario, bool $scheda = false): string {
    $r = hc_rapporto($s);
    $id = h($s['sito_id']);
    // 3.4.0: dentro la scheda del modo Sito (hc_scheda_html()) l'indirizzo, i semafori e il rapporto del mese stanno già in cima.
    $h = $scheda ? '' : '<p class="hc-sotto"><a href="/hubble/siti/">&larr; Tutti i siti</a> &middot; <a href="' . h((string)$s['sito_url']) . '" rel="noopener noreferrer" target="_blank">' . h((string)$s['sito_url']) . '</a>'
        . ($proprietario ? '' : ' &middot; <span class="hc-etichetta">Sola lettura</span>') . '</p>';
    // 2.62.0: le etichette (solo il tecnico) e, se la finestra di manutenzione adesso è chiusa, una riga che lo dice.
    if ($proprietario) {
        $h .= hc_etichette_sito_html($s, (int)$s['tecnico_id']);
        if (hc_finestra_di($s) && !hc_sito_in_finestra($s)) $h .= '<p class="hc-fin-chiusa" id="hc-fin-chiusa"><span class="hc-segno hc-neutro" aria-hidden="true">i</span> Fuori dalla finestra di manutenzione: aggiornamento, pulizia e copia aspettano e partono ' . h(hc_sito_finestra_apre($s)) . '. <a href="#finestra">La finestra</a></p>';
    }
    // 2.45.0: in cima, ogni motivo dei semafori rossi e gialli, con la categoria, la gravità e cosa fare.
    $pb = hc_problemi($s);
    if ($pb) {
        $liv = hc_livello($pb);
        $h .= '<section class="hc-problemi hc-problemi-' . $liv . '" id="problemi" aria-labelledby="hc-pb-t"><h2 id="hc-pb-t">' . hc_stato_sito($liv, count($pb)) . ' <span class="sr-solo">in questo sito</span></h2>'
            . ($proprietario ? '' : '<p class="hc-aiuto">Queste cose le sistema il tecnico che segue il sito: l\'elenco serve a capire cosa succede.</p>')
            . '<ul class="hc-problemi-elenco">';
        foreach ($pb as $p) $h .= hc_voce_problema($p, true);
        $h .= '</ul></section>';
    } elseif (!$scheda && hc_rapporto($s)) {
        $h .= '<p class="hc-tutto-ok" id="problemi">' . hc_segno('ok') . 'Tutto a posto: niente da sistemare in questo sito.</p>';
    }
    $sem = '';
    foreach (hc_semafori($s, $pb) as [$nome, $liv, $testo]) $sem .= '<li class="hc-sem hc-sem-' . $liv . '">' . hc_segno($liv) . '<span><b>' . h($nome) . '</b><br>' . h($testo) . '</span></li>';
    if (!$scheda) {
        $h .= '<ul class="hc-semafori hc-semafori-grandi">' . $sem . '</ul>';
        $h .= '<p class="hc-azioni hc-al-rapporto"><a class="btn btn-filo" href="/hubble/sito/' . $id . '/rapporto/">Rapporto del mese</a></p>';
    }
    if ($proprietario) {
        if ($scheda) $h .= '<h2 class="hc-lab" id="hc-diretti-t">Comandi diretti</h2>';
        $h .= '<div class="hc-comandi"><form method="post" action="/hubble/sito/' . $id . '/">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="aggiorna"><button class="btn btn-viola" type="submit">Aggiorna ora</button>' . hc_ignora_casella($s, 'aggiorna') . '</form>'
            . '<form method="post" action="/hubble/sito/' . $id . '/">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="rapporto"><button class="btn btn-filo" type="submit">Chiedi il rapporto adesso</button></form>'
            . (hc_copia_no($s) === '' ? '<form method="post" action="/hubble/sito/' . $id . '/" id="hc-copia-sito">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="copia"><button class="btn btn-filo" type="submit">Fai una copia adesso</button>' . hc_ignora_casella($s, 'copia') . '</form>' : '') . '</div>'
            . '<p class="hc-aiuto">"Aggiorna ora" chiede al sito di installare l\'ultima versione ufficiale: il sito la scarica da plumecms.it, controlla la firma, fa la copia, controlla dopo e torna indietro se qualcosa non va. Un sito con moduli suoi non si aggiorna da qui.</p>';
    }
    if (!$r) {
        $h .= '<p class="hc-vuoto">Il sito è collegato ma non ha ancora mandato il primo rapporto. Arriva di solito entro pochi minuti dal collegamento' . ($proprietario ? '; se tarda, premi "Chiedi il rapporto adesso".' : '.') . '</p>';
    } else {
        $h .= '<p class="hc-sotto">Rapporto del ' . h(hc_data($s['ultimo_rapporto'])) . ' &middot; plumeCMS ' . h($r['versione'] ?: '?') . ' &middot; PHP ' . h($r['php'] ?: '?') . '</p>';
        // Aggiornamenti
        $agg = $r['aggiornamenti']; $u = $agg['ultimo'];
        // 2.53.1: la versione di arrivo vera (hc_da_aggiornare()), non solo quella che il sito ricordava dal suo controllo quotidiano.
        $daAgg = hc_da_aggiornare($s);
        $righe = [['Versione installata', $r['versione'] ?: '?'], ['Versione disponibile', $daAgg !== '' ? $daAgg : 'nessuna più nuova', $daAgg !== '' ? 'attenzione' : ''],
            ['Aggiornamenti automatici', $agg['automatici'] ? 'accesi, dalle ' . $agg['ora'] : 'spenti', $agg['automatici'] ? '' : 'attenzione']];
        if (is_array($u)) $righe[] = ['Ultimo tentativo', ($u['versione'] ?: '?') . ', ' . ($u['esito'] === 'ok' ? 'riuscito' : 'non riuscito') . ($u['quando'] ? ' il ' . date('d/m/Y H:i', $u['quando']) : ''), $u['esito'] === 'ok' ? 'ok' : 'errore'];
        $h .= '<section class="hc-fronte" aria-labelledby="hc-f1"><h2 id="hc-f1">Aggiornamenti</h2>' . hc_numeri($righe) . (is_array($u) && $u['esito'] !== 'ok' && $u['motivo'] !== '' ? '<p class="hc-aiuto">Motivo: ' . h($u['motivo']) . '</p>' : '') . '</section>';
        // Sicurezza
        $sic = $r['sicurezza']; $fc = $sic['file_cms'];
        $nf = count($fc['cambiati']) + count($fc['mancanti']) + count($fc['in_piu']);
        $h .= '<section class="hc-fronte" aria-labelledby="hc-f2"><h2 id="hc-f2">Sicurezza</h2>' . hc_numeri([
            ['Accessi sbagliati nelle ultime 24 ore', $sic['accessi_falliti_24h'], $sic['accessi_falliti_24h'] >= HC_ACCESSI_TROPPI ? 'attenzione' : ''],
            ['Accessi sbagliati in 7 giorni', $sic['accessi_falliti_7g']],
            ['Indirizzi bloccati adesso', $sic['blocchi_attivi']],
            ['Amministratori', $sic['amministratori']],
            ['Amministratori senza secondo fattore', $sic['amministratori_senza_2fa'], $sic['amministratori_senza_2fa'] > 0 ? 'attenzione' : 'ok'],
            ['Amministratori nuovi in 7 giorni', $sic['amministratori_nuovi_7g'], $sic['amministratori_nuovi_7g'] > 0 ? 'attenzione' : ''],
            ['Cartella install sul server', hc_sino($sic['cartella_install']), $sic['cartella_install'] ? 'attenzione' : 'ok'],
            ['File del CMS controllati', $fc['controllati']],
            ['File diversi da quelli ufficiali', $nf, $nf > 0 ? 'errore' : 'ok'],
        ]);
        if ($nf > 0) {
            $h .= '<ul class="hc-file">';
            foreach ($fc['cambiati'] as $x) $h .= '<li><span class="hc-etichetta">cambiato</span> <code>' . h($x) . '</code></li>';
            foreach ($fc['mancanti'] as $x) $h .= '<li><span class="hc-etichetta">mancante</span> <code>' . h($x) . '</code></li>';
            foreach ($fc['in_piu'] as $x) $h .= '<li><span class="hc-etichetta">in più</span> <code>' . h($x) . '</code></li>';
            $h .= '</ul><p class="hc-aiuto">Se nessuno ha cambiato questi file a mano, nel pannello del sito apri Sicurezza, File del CMS: da lì si confrontano e si rimettono quelli ufficiali.</p>';
        }
        $h .= '</section>';
        // Statistiche
        $st = $r['statistiche'];
        $h .= '<section class="hc-fronte" aria-labelledby="hc-f3"><h2 id="hc-f3">Statistiche</h2>';
        if (!is_array($st)) $h .= '<p class="hc-vuoto">Il sito non raccoglie statistiche: nel pannello del sito si accendono in Impostazioni, Addon, Statistiche delle visite.</p>';
        else {
            $h .= hc_numeri([['Visite oggi', $st['visite_oggi']], ['Visite in 7 giorni', $st['visite_7g']], ['Visite in 30 giorni', $st['visite_30g']]]);
            $h .= hc_grafico_visite((int)$s['id']);
            $h .= '<div class="hc-due">' . hc_barre('Pagine più viste', $st['pagine_top'], 'percorso', 'visite') . hc_barre('Da dove arrivano', $st['sorgenti'], 'nome', 'visite') . '</div>';
        }
        $h .= '</section>';
        // SEO
        $seo = $r['seo'];
        $h .= '<section class="hc-fronte" aria-labelledby="hc-f4"><h2 id="hc-f4">Motori di ricerca</h2>' . hc_numeri([
            ['Tutto il sito nascosto ai motori (noindex)', hc_sino($seo['noindex_sito']), $seo['noindex_sito'] ? 'errore' : 'ok'],
            ['robots.txt blocca tutto', hc_sino($seo['robots_blocca_tutto']), $seo['robots_blocca_tutto'] ? 'errore' : 'ok'],
            ['Sitemap', $seo['sitemap_ok'] ? 'a posto' : 'non risponde', $seo['sitemap_ok'] ? 'ok' : 'attenzione'],
            ['Pagine pubblicate', $seo['pagine']],
            ['Senza descrizione', $seo['senza_descrizione'], $seo['senza_descrizione'] > 0 ? 'attenzione' : 'ok'],
            ['Titoli doppi', $seo['titoli_doppi'], $seo['titoli_doppi'] > 0 ? 'attenzione' : 'ok'],
            ['Immagini senza testo alternativo', $seo['immagini_senza_alt'], $seo['immagini_senza_alt'] > 0 ? 'attenzione' : 'ok'],
        ]) . ($seo['errori_404_top'] ? hc_barre('Indirizzi non trovati più chiesti', $seo['errori_404_top'], 'percorso', 'volte') : '') . '</section>';
        $h .= hc_sezione_spazio($s, $proprietario); // 2.59.0
        $h .= hc_sezione_copie($s, $proprietario) . hc_sezione_posta($s) . hc_sezione_accessi($s); // 2.60.0
    }
    // Online e certificato
    $righe = [];
    if ($s['online'] === null) $righe[] = ['Stato', 'non ancora controllato', 'neutro'];
    else {
        $righe[] = ['Stato', (int)$s['online'] ? 'online' : 'giù', (int)$s['online'] ? 'ok' : 'errore'];
        $righe[] = ['Risposta della home', ($s['online_codice'] ? 'codice ' . (int)$s['online_codice'] . ', ' : '') . (int)$s['online_ms'] . ' ms'];
        // 2.60.0: la velocità normale (mediana delle medie per ora dei 7 giorni prima) e lo stato.
        $righe[] = ['Velocità normale', (int)$s['tempo_normale'] > 0 ? (int)$s['tempo_normale'] . ' ms' : 'si calcola dopo un giorno di misure'];
        if (($s['lento'] ?? '') !== '') $righe[] = ['Adesso', $s['lento'] === 'molto' ? 'lento, oltre 2 secondi da mezz\'ora' : 'più lento del solito da mezz\'ora', 'attenzione'];
        if (!(int)$s['online']) $righe[] = ['Giù dalle', hc_data($s['giu_dal']) . ($s['online_motivo'] !== '' ? ' (' . $s['online_motivo'] . ')' : ''), 'errore'];
        $righe[] = ['Ultimo controllo', hc_fa($s['online_controllato'])];
    }
    if ($s['cert_controllato'] !== null) {
        if ($s['cert_scade'] !== null) {
            $g = (int)floor((strtotime((string)$s['cert_scade']) - time()) / 86400);
            $righe[] = ['Certificato HTTPS', ((int)$s['cert_valido'] ? 'valido' : 'non valido') . ', scade il ' . hc_data($s['cert_scade'], false) . ' (fra ' . $g . ' giorni)', !(int)$s['cert_valido'] || $g <= 7 ? 'errore' : ($g <= 30 ? 'attenzione' : 'ok')];
        } else $righe[] = ['Certificato HTTPS', (string)$s['cert_motivo'] ?: 'non letto', (string)$s['cert_motivo'] === 'il sito non usa https' ? 'neutro' : 'errore'];
    } else $righe[] = ['Certificato HTTPS', 'non ancora controllato (una volta al giorno)', 'neutro'];
    $righe[] = hc_riga_dominio($s); // 2.60.0
    $h .= '<section class="hc-fronte" aria-labelledby="hc-f5" id="online"><h2 id="hc-f5">Online e certificato, velocità e dominio</h2>' . hc_numeri($righe)
        . ($s['online'] !== null ? '<h3>Quanto ci mette la home</h3>' . hc_grafici_tempi($s) : '')
        . '<p class="hc-aiuto">La console apre la home ogni ' . HC_MINUTI_ONLINE . ' minuti, legge il certificato una volta al giorno e la scadenza del dominio una volta al giorno, dal registro dei domini (se il registro non la dà, si legge "non disponibile").' . ($proprietario ? ' Ti scriviamo se il sito resta giù più di ' . HC_MINUTI_GIU . ' minuti, quando torna, quando è lento per mezz\'ora, e quando il certificato o il dominio scadono fra 30 e fra 7 giorni.' : '') . '</p></section>';
    if ($proprietario) {
        $h .= hc_sezioni_organizza($s, hc_account((int)$s['tecnico_id']) ?? []); // 2.62.0
        // Comandi recenti
        $cmd = hc_comandi_recenti((int)$s['id'], 8);
        if ($cmd) {
            $stati = ['in_attesa' => 'in attesa del prossimo rapporto', 'consegnato' => 'arrivato al sito', 'eseguito' => 'eseguito', 'finestra' => 'in attesa della finestra di manutenzione'];
            $h .= '<section class="hc-fronte" aria-labelledby="hc-f6"><h2 id="hc-f6">Comandi</h2><ul class="hc-elenco">';
            foreach ($cmd as $c) {
                $h .= '<li><b>' . h(HC_TIPI_COMANDO[$c['tipo']] ?? $c['tipo']) . '</b> del ' . h(hc_data($c['creato'])) . ': ' . h($stati[$c['stato']] ?? $c['stato'])
                    . ($c['via'] === 'diretto' ? ' (subito)' : ($c['via'] === 'rapporto' ? ' (con il rapporto)' : '')) . (!empty($c['fuori_finestra']) ? ' (fuori dalla finestra, confermato)' : '') . ($c['stato'] === 'eseguito' && $c['testo'] !== '' ? ': ' . h($c['testo']) : '') . '</li>';
            }
            $h .= '</ul></section>';
        }
        // Clienti
        $h .= '<section class="hc-fronte" aria-labelledby="hc-f7"><h2 id="hc-f7">Il cliente vede il sito</h2><p>Chi inviti vede solo questo sito, in sola lettura: i semafori e i quattro fronti, senza pulsanti. Entra con il suo account e il secondo fattore.</p>';
        $acc = hc_accessi_di_sito((int)$s['id']);
        $inv = hc_inviti_di_sito((int)$s['id']);
        if ($acc || $inv) {
            $h .= '<ul class="hc-elenco">';
            foreach ($acc as $x) $h .= '<li>' . h((string)$x['nome']) . ' (' . h((string)$x['email']) . ') <form method="post" action="/hubble/sito/' . $id . '/" class="hc-in-riga">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="togli"><input type="hidden" name="account" value="' . (int)$x['id'] . '"><button class="hc-link" type="submit">Togli l\'accesso</button></form></li>';
            foreach ($inv as $x) $h .= '<li>' . h($x['email']) . ': invito mandato, scade il ' . h(hc_data($x['scade'])) . ' <form method="post" action="/hubble/sito/' . $id . '/" class="hc-in-riga">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="invito-annulla"><input type="hidden" name="id" value="' . h($x['id']) . '"><button class="hc-link" type="submit">Annulla l\'invito</button></form></li>';
            $h .= '</ul>';
        }
        $h .= '<form method="post" action="/hubble/sito/' . $id . '/" class="modulo hc-modulo">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="invita"><div class="modulo-campi hc-campi">'
            . hc_campo('email', 'Email del cliente', 'email', '', 'off', 'required maxlength="190"', 'Gli mandiamo un link che vale ' . HC_GIORNI_INVITO . ' giorni.') . '</div><button class="btn btn-viola" type="submit">Manda l\'invito</button></form></section>';
        // Scollega
        $h .= '<section class="hc-fronte hc-pericolo" aria-labelledby="hc-f8"><h2 id="hc-f8">Scollega il sito</h2><p>La console cancella tutti i dati di questo sito (rapporti, comandi, accessi dei clienti). Il sito se ne accorge alla prossima chiamata e cancella il collegamento anche dalla sua parte. Per ricollegarlo serve un codice nuovo.</p>'
            . '<form method="post" action="/hubble/sito/' . $id . '/">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="scollega"><label class="spunta"><input type="checkbox" name="sicuro" value="1" required> <span>Sì, scollega questo sito dalla console</span></label>'
            . '<p class="hc-azioni"><button class="btn hc-btn-pericolo" type="submit">Scollega il sito</button></p></form></section>';
    }
    return $h;
}

/**
 * 2.60.0: la sezione "Copie del sito": l'ultima copia, quante ce ne sono, l'ultima fatta da Hubble, e (solo per il tecnico) la copia
 * settimanale da accendere o spegnere. Le copie restano sul sito: la console vede solo le date e i pesi.
 */
function hc_sezione_copie(array $s, bool $proprietario): string {
    $id = h($s['sito_id']);
    $h = '<section class="hc-fronte" id="copie" aria-labelledby="hc-f-cp"><h2 id="hc-f-cp">Copie del sito</h2>';
    $c = hc_copie($s);
    if (!$c) {
        $no = hc_copia_no($s);
        return $h . '<p class="hc-vuoto">Copie: non disponibile. Il sito lo dice dalla versione ' . HC_COPIA_DA . ' in su' . ($no !== '' && str_contains($no, 'vecchio') ? ': troppo vecchio, aggiornalo prima' : '') . '.</p></section>';
    }
    $g = hc_copia_giorni($s);
    $h .= hc_numeri([
        ['Ultima copia', hc_copia_frase($s), $g !== null && $g >= HC_GIORNI_COPIA ? 'attenzione' : 'ok'],
        ['Copie sul sito', (int)$c['n'] . ' (il sito tiene le ultime 6)'],
        ['Ultima fatta da Hubble', (int)$c['ultima_hubble'] ? date('d/m/Y H:i', (int)$c['ultima_hubble']) : 'nessuna'],
        ['Copia settimanale', (int)$s['copia_auto'] ? 'accesa' . ($s['copia_auto_ultima'] ? ', ultima richiesta il ' . hc_data($s['copia_auto_ultima']) : '') : 'spenta'],
    ]);
    $h .= '<p class="hc-aiuto">La copia contiene il database, i file caricati, i temi e i moduli. Resta sul sito, in Impostazioni, Copia del sito, da dove si scarica o si rimette: qui non arriva mai.</p>';
    if ($proprietario) {
        $h .= '<form method="post" action="/hubble/sito/' . $id . '/" class="hc-azioni" id="hc-copia-auto">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="copia-auto">'
            . '<label class="spunta"><input type="checkbox" name="copia_auto" value="1"' . ((int)$s['copia_auto'] ? ' checked' : '') . '> <span>Copia settimanale: chiedi al sito una copia ogni 7 giorni</span></label>'
            . '<button class="btn btn-filo" type="submit">Salva</button></form>'
            . '<p class="hc-aiuto">Con la copia settimanale accesa, se il sito resta senza copia per ' . HC_GIORNI_COPIA . ' giorni lo trovi fra le cose da sistemare.</p>';
    }
    return $h . '</section>';
}

/** 2.60.0: la sezione "Email": inviate e non partite negli ultimi 7 giorni, i motivi più frequenti e i tipi. */
function hc_sezione_posta(array $s): string {
    $h = '<section class="hc-fronte" id="posta" aria-labelledby="hc-f-po"><h2 id="hc-f-po">Email</h2>';
    $p = hc_posta($s);
    if (!$p) return $h . '<p class="hc-vuoto">Email non partite: non disponibile. Il sito lo dice dalla versione ' . HC_COPIA_DA . ' in su.</p></section>';
    $f = (int)$p['fallite_7g'];
    $h .= hc_numeri([['Partite in 7 giorni', (int)$p['inviate_7g']], ['Non partite in 7 giorni', $f, $f > HC_POSTA_ROSSO ? 'errore' : ($f > 0 ? 'attenzione' : 'ok')]]);
    if ($p['motivi']) {
        $h .= '<h3>Perché non sono partite</h3><ul class="hc-elenco hc-posta-motivi">';
        foreach ($p['motivi'] as $m) $h .= '<li>' . h((string)$m['motivo']) . ' (' . (int)$m['volte'] . ((int)$m['volte'] === 1 ? ' volta' : ' volte') . ')</li>';
        $h .= '</ul>';
    }
    if ($p['tipi']) {
        $nomi = ['form' => 'avvisi dei form', 'newsletter' => 'newsletter', 'conferma' => 'conferme di iscrizione', 'social' => 'email del mattino', 'password' => 'password dimenticata'];
        $h .= '<p class="hc-aiuto">Quali email: ' . h(implode(', ', array_map(fn($t) => ($nomi[$t['tipo']] ?? str_replace('_', ' ', $t['tipo'])) . ' ' . (int)$t['volte'], $p['tipi']))) . '.</p>';
    }
    return $h . '<p class="hc-aiuto">Dal registro della posta del sito: niente indirizzi, solo quante e perché.</p></section>';
}

/** 2.60.0: la sezione "Accessi al pannello": gli accessi riusciti degli ultimi 7 giorni, con l'IP accorciato e gli indirizzi nuovi segnati. */
function hc_sezione_accessi(array $s): string {
    $h = '<section class="hc-fronte" id="accessi" aria-labelledby="hc-f-ac"><h2 id="hc-f-ac">Accessi al pannello</h2>';
    $acc = hc_accessi($s);
    if ($acc === null) return $h . '<p class="hc-vuoto">Accessi al pannello: non disponibile. Il sito li dice dalla versione ' . HC_COPIA_DA . ' in su.</p></section>';
    if (!$acc) return $h . '<p class="hc-vuoto">Nessun accesso al pannello negli ultimi 7 giorni.</p></section>';
    $nuovi = [];
    foreach (hc_json_col($s, 'ingressi_nuovi') as $x) if (is_array($x)) $nuovi[($x['utente'] ?? '') . '|' . ($x['ip'] ?? '') . '|' . (int)($x['quando'] ?? 0)] = true;
    $h .= '<ul class="hc-elenco hc-accessi">';
    foreach (array_slice($acc, 0, 15) as $x) {
        $nuovo = isset($nuovi[$x['utente'] . '|' . $x['ip'] . '|' . (int)$x['quando']]);
        $h .= '<li><b>' . h((string)$x['utente']) . '</b>, ' . h(date('d/m/Y H:i', (int)$x['quando'])) . ', da ' . h($x['ip'] !== '' ? $x['ip'] : 'indirizzo non noto') . ($nuovo ? ' <span class="hc-etichetta hc-et-nuovo">indirizzo nuovo</span>' : '') . '</li>';
    }
    $h .= '</ul>' . (count($acc) > 15 ? '<p class="hc-aiuto">E altri ' . (count($acc) - 15) . ' negli ultimi 7 giorni.</p>' : '');
    return $h . '<p class="hc-aiuto">L\'indirizzo è accorciato ai primi due gruppi e non dice da dove viene: la console non usa posizioni geografiche né banche dati esterne. Avvisa solo quando un utente entra da un indirizzo che per lui non aveva mai visto.</p></section>';
}

/** Le barre di un elenco (pagine, sorgenti, 404): CSS, la larghezza in proporzione al più grande. */
function hc_barre(string $titolo, array $voci, string $k, string $v): string {
    if (!$voci) return '<div class="hc-barre"><h3>' . h($titolo) . '</h3><p class="hc-vuoto">Ancora niente da mostrare.</p></div>';
    $max = max(1, ...array_map(fn($x) => (int)$x[$v], $voci));
    $h = '<div class="hc-barre"><h3>' . h($titolo) . '</h3><ol>';
    foreach ($voci as $x) {
        $p = (int)round((int)$x[$v] * 100 / $max);
        $h .= '<li><span class="hc-barra-nome">' . h((string)$x[$k]) . '</span><span class="hc-barra-n">' . (int)$x[$v] . '</span><span class="hc-barra-riga" aria-hidden="true"><span style="width:' . $p . '%"></span></span></li>';
    }
    return $h . '</ol></div>';
}

/** Le visite del giorno degli ultimi 30 rapporti (uno per giorno), in SVG. */
function hc_grafico_visite(int $sito): string {
    $st = db()->prepare('SELECT DATE(ricevuto) AS g, MAX(ricevuto) AS q FROM ' . tbl('hc_rapporti') . ' WHERE sito = ? AND ricevuto > DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY DATE(ricevuto) ORDER BY g');
    $st->execute([$sito]);
    $giorni = $st->fetchAll();
    if (count($giorni) < 2) return '';
    $leggi = db()->prepare('SELECT corpo FROM ' . tbl('hc_rapporti') . ' WHERE sito = ? AND ricevuto = ? LIMIT 1');
    $punti = [];
    foreach ($giorni as $g) {
        $leggi->execute([$sito, $g['q']]);
        $j = json_decode((string)$leggi->fetchColumn(), true);
        $punti[] = [(string)$g['g'], (int)($j['statistiche']['visite_oggi'] ?? 0)];
    }
    $max = max(1, ...array_map(fn($p) => $p[1], $punti));
    $n = count($punti); $L = 600; $A = 120; $w = $L / $n;
    $barre = '';
    foreach ($punti as $i => [$g, $v]) {
        $hh = (int)round($v * ($A - 8) / $max);
        $barre .= '<rect x="' . round($i * $w + 1, 1) . '" y="' . ($A - $hh) . '" width="' . round(max(1, $w - 2), 1) . '" height="' . $hh . '"><title>' . h(date('d/m', strtotime($g)) . ': ' . $v . ' visite') . '</title></rect>';
    }
    return '<figure class="hc-grafico"><svg viewBox="0 0 ' . $L . ' ' . $A . '" preserveAspectRatio="none" role="img" aria-label="Visite del giorno negli ultimi ' . $n . ' rapporti, massimo ' . $max . '">' . $barre . '</svg>'
        . '<figcaption>Visite del giorno, un rapporto al giorno (massimo ' . $max . ')</figcaption></figure>';
}

// ------------------------------------------------------------ Registrazione e conferma

function hc_modulo_registrati(array $v): string {
    return '<section class="modulo hc-modulo"><form method="post" action="/hubble/registrati/" id="hc-registrati">' . hc_csrf_campo()
        . '<div class="modulo-campi hc-campi">'
        . hc_campo('nome', 'Nome', 'text', (string)($v['nome'] ?? ''), 'name', 'required maxlength="120"')
        . hc_campo('email', 'Email', 'email', (string)($v['email'] ?? ''), 'email', 'required maxlength="190"', 'Ti mandiamo un link per confermarla.')
        . hc_campo('password', 'Password', 'password', '', 'new-password', 'required minlength="12" maxlength="200"', 'Almeno 12 caratteri, non fra le più comuni.')
        . hc_campo('password2', 'Ripeti la password', 'password', '', 'new-password', 'required minlength="12" maxlength="200"')
        . '</div>'
        . '<div class="hc-esca" aria-hidden="true"><label>Sito web <input name="sito_web" tabindex="-1" autocomplete="off"></label></div>'
        . '<label class="spunta"><input type="checkbox" name="condizioni" value="1" required> <span>Ho letto le <a href="/hubble/condizioni/" target="_blank">condizioni d\'uso</a> e l\'<a href="/hubble/informativa/" target="_blank">informativa sui dati</a>.</span></label>'
        . '<p class="hc-azioni"><button class="btn btn-viola" type="submit">Crea il mio account</button></p>'
        . '</form><p class="hc-sotto">Hai già un account? <a href="/hubble/accedi/">Accedi</a>.</p></section>';
}

function hc_pagina_registrati(array $q, bool $post): never {
    if (hc_corrente()) sito_vai('/hubble/', 303);
    $intro = '<p>Un account da tecnico: colleghi fino a ' . HC_SITI_GRATIS . ' siti gratis. Al primo accesso attivi il secondo fattore con un\'app di autenticazione sul telefono.</p>';
    if (!$post) hc_html('Registrati', hc_riquadro('Crea il tuo account', $intro . hc_modulo_registrati([])));
    $v = ['nome' => hc_testo(hc_post('nome', 200), 120), 'email' => mb_strtolower(trim(hc_post('email', 190)))];
    $pw = hc_post('password', 300); $pw2 = hc_post('password2', 300);
    $errore = '';
    if (hc_post('sito_web') !== '') $errore = 'Richiesta non valida.';
    elseif ($v['nome'] === '') $errore = 'Scrivi il tuo nome.';
    elseif (!hc_email_valida($v['email'])) $errore = 'Controlla l\'indirizzo email: sembra incompleto.';
    elseif (($e = hc_password_errore($pw, $pw2, $v['email'])) !== '') $errore = $e;
    elseif (empty($_POST['condizioni'])) $errore = 'Per creare l\'account serve la spunta sulle condizioni d\'uso e sull\'informativa.';
    elseif (!sicurezza_limite('hubble-registrazione:' . sicurezza_ip(), 5, 3600)) $errore = 'Da questo indirizzo sono arrivate molte registrazioni. Riprova fra un\'ora.';
    if ($errore !== '') hc_html('Registrati', hc_riquadro('Crea il tuo account', $intro . hc_modulo_registrati($v), '', $errore));
    $c = hc_account_per_email($v['email']);
    if (!$c) {
        $id = hc_account_crea($v['email'], $v['nome'], $pw, 'tecnico', 'da_confermare');
        $t = hc_token_crea('conferma', $id, HC_ORE_CONFERMA * 60);
        hc_manda($v['email'], 'Conferma il tuo account Hubble', 'Ci sei quasi', '<p>Ciao ' . h($v['nome']) . ', per attivare il tuo account sulla console Hubble premi il pulsante qui sotto. Il link vale ' . HC_ORE_CONFERMA . ' ore.</p><p>Se non sei stato tu, ignora questa email: senza conferma l\'account non esiste.</p>', 'Confermo il mio account', hc_url('/hubble/conferma/?t=' . $t));
    } elseif ($c['stato'] === 'da_confermare') {
        hc_password_imposta((int)$c['id'], $pw);
        $t = hc_token_crea('conferma', (int)$c['id'], HC_ORE_CONFERMA * 60);
        hc_manda($v['email'], 'Conferma il tuo account Hubble', 'Ci sei quasi', '<p>Per attivare il tuo account sulla console Hubble premi il pulsante qui sotto. Il link vale ' . HC_ORE_CONFERMA . ' ore.</p><p>Se non sei stato tu, ignora questa email.</p>', 'Confermo il mio account', hc_url('/hubble/conferma/?t=' . $t));
    } else {
        hc_manda($v['email'], 'Hai già un account Hubble', 'Hai già un account', '<p>Qualcuno, forse tu, ha provato a registrarsi alla console Hubble con questo indirizzo, che ha già un account. Se hai dimenticato la password, scegline una nuova dal pulsante qui sotto.</p><p>Se non sei stato tu, ignora questa email: non è cambiato niente.</p>', 'Scegli una password nuova', hc_url('/hubble/password-dimenticata/'));
    }
    hc_html('Controlla la tua email', hc_riquadro('Controlla la tua email', '<p>Ti abbiamo scritto all\'indirizzo che hai indicato. Apri l\'email e premi il pulsante per confermare l\'account.</p><p>Se entro qualche minuto la casella è vuota, guarda nella cartella spam.</p>'));
}

function hc_pagina_conferma(array $q, bool $post): never {
    $t = $post ? hc_post('t', 80) : (is_string($q['t'] ?? null) ? $q['t'] : '');
    $ok = hc_token_leggi('conferma', $t);
    $a = $ok ? hc_account($ok['account_id']) : null;
    if (!$a || $a['stato'] !== 'da_confermare') hc_html('Link non valido', hc_riquadro('Questo link non vale più', '<p>Il link è scaduto oppure è già stato usato. Se il tuo account è già attivo, <a href="/hubble/accedi/">accedi</a>; altrimenti <a href="/hubble/registrati/">registrati di nuovo</a> con la stessa email.</p>'), 410);
    if (!$post) hc_html('Conferma l\'account', hc_riquadro('Conferma l\'account', '<p>Un ultimo passo: premi il pulsante per attivare l\'account di <b>' . h((string)$a['email']) . '</b>.</p><form method="post" action="/hubble/conferma/">' . hc_csrf_campo() . '<input type="hidden" name="t" value="' . h($t) . '"><button class="btn btn-viola" type="submit">Confermo il mio account</button></form>'));
    if (!hc_token_leggi('conferma', $t, true)) hc_html('Link non valido', hc_riquadro('Questo link non vale più', '<p>Il link è già stato usato.</p>'), 410);
    hc_account_stato((int)$a['id'], 'attivo');
    sito_vai('/hubble/accedi/?m=attivo', 303);
}

// ------------------------------------------------------------ Accesso, codice, attivazione del 2FA

function hc_modulo_accedi(string $email, string $torna): string {
    return '<section class="modulo hc-modulo"><form method="post" action="/hubble/accedi/" id="hc-accedi">' . hc_csrf_campo()
        . '<input type="hidden" name="torna" value="' . h($torna) . '"><div class="modulo-campi hc-campi">'
        . hc_campo('email', 'Email', 'email', $email, 'email', 'required maxlength="190"')
        . hc_campo('password', 'Password', 'password', '', 'current-password', 'required maxlength="200"')
        . '</div><p class="hc-azioni"><button class="btn btn-viola" type="submit">Accedi</button> <a href="/hubble/password-dimenticata/">Password dimenticata?</a></p></form>'
        . '<p class="hc-sotto">Non hai ancora un account? <a href="/hubble/registrati/">Registrati</a>: è gratis fino a ' . HC_SITI_GRATIS . ' siti.</p></section>';
}

function hc_pagina_accedi(array $q, bool $post): never {
    $torna = hc_torna($post ? hc_post('torna', 250) : (is_string($q['torna'] ?? null) ? $q['torna'] : ''));
    if (!$post) {
        if (hc_corrente()) sito_vai($torna, 303);
        hc_html('Accedi', hc_riquadro('Accedi alla console', hc_modulo_accedi('', $torna), hc_messaggio($q)));
    }
    $email = mb_strtolower(trim(hc_post('email', 190)));
    $r = hc_verifica_accesso($email, hc_post('password', 200));
    if (isset($r['errore'])) hc_html('Accedi', hc_riquadro('Accedi alla console', hc_modulo_accedi($email, $torna), '', $r['errore']));
    hc_esci();
    hc_entra_mezza($r['account']);
    sito_vai((empty($r['account']['totp_attivo']) ? '/hubble/attiva-2fa/' : '/hubble/codice/') . '?torna=' . rawurlencode($torna), 303);
}

/** La sessione a metà, oppure alla pagina di accesso. */
function hc_mezza_o_accedi(): array {
    $s = hc_sessione();
    if ($s && $s['fase'] === 'piena' && !empty($s['account']['totp_attivo'])) sito_vai('/hubble/', 303);
    if (!$s || $s['fase'] !== 'mezza') sito_vai('/hubble/accedi/?m=scaduta', 303);
    return $s;
}

function hc_codice_sbagliato(array $s): string {
    db()->prepare('UPDATE ' . tbl('hc_sessioni') . ' SET errori = errori + 1 WHERE token = ?')->execute([$s['token']]);
    hc_tentativo_fallito((string)$s['account']['email']);
    if ($s['errori'] + 1 >= HC_TENTATIVI_CODICE) { hc_esci(); sito_vai('/hubble/accedi/?m=scaduta', 303); }
    return 'Codice sbagliato. Controlla l\'ora del telefono e scrivi il codice che vedi adesso nell\'app.';
}

function hc_pagina_codice(array $q, bool $post): never {
    $s = hc_mezza_o_accedi();
    $torna = hc_torna($post ? hc_post('torna', 250) : (is_string($q['torna'] ?? null) ? $q['torna'] : ''));
    if (empty($s['account']['totp_attivo'])) sito_vai('/hubble/attiva-2fa/?torna=' . rawurlencode($torna), 303);
    $errore = '';
    if ($post) {
        $a = hc_account((int)$s['account']['id']);
        if ($a && hc_totp_controlla($a, hc_post('codice', 20))) {
            hc_tentativo_riuscito((string)$a['email']);
            hc_entra_piena($s);
            sito_vai($torna, 303);
        }
        $errore = hc_codice_sbagliato($s);
    }
    $html = '<p>Scrivi il codice a sei cifre che vedi nell\'app di autenticazione del telefono (Google Authenticator, Microsoft Authenticator, Aegis o simili). Se hai perso il telefono, usa uno dei codici di recupero.</p>'
        . '<section class="modulo hc-modulo"><form method="post" action="/hubble/codice/" id="hc-form-codice">' . hc_csrf_campo() . '<input type="hidden" name="torna" value="' . h($torna) . '"><div class="modulo-campi hc-campi">'
        . hc_campo('codice', 'Codice', 'text', '', 'one-time-code', 'required inputmode="numeric" maxlength="20" autofocus', 'Sei cifre, oppure un codice di recupero come abcde-fghij.')
        . '</div><p class="hc-azioni"><button class="btn btn-viola" type="submit">Entra</button></p></form></section>';
    hc_html('Il codice', hc_riquadro('Il secondo passo', $html, '', $errore));
}

function hc_pagina_attiva(array $q, bool $post): never {
    $s = hc_mezza_o_accedi();
    $torna = hc_torna($post ? hc_post('torna', 250) : (is_string($q['torna'] ?? null) ? $q['torna'] : ''));
    $a = hc_account((int)$s['account']['id']);
    if (!$a) sito_vai('/hubble/accedi/?m=scaduta', 303);
    // Chi ha già il 2FA attivo non può rifarlo da una sessione a metà: passa dal codice.
    if (!empty($a['totp_attivo'])) sito_vai('/hubble/codice/?torna=' . rawurlencode($torna), 303);
    $errore = '';
    if ($post) {
        $segreto = hc_totp_segreto($a);
        $passo = $segreto !== '' ? sicurezza_totp_verifica($segreto, hc_post('codice', 20), (int)$a['totp_ultimo']) : 0;
        if ($passo > 0) {
            db()->prepare('UPDATE ' . tbl('hc_account') . ' SET totp_ultimo = ? WHERE id = ?')->execute([$passo, (int)$a['id']]);
            $codici = hc_totp_attiva($a);
            hc_tentativo_riuscito((string)$a['email']);
            hc_entra_piena($s);
            $lista = '';
            foreach ($codici as $c) $lista .= '<li><code>' . h($c) . '</code></li>';
            hc_html('Codici di recupero', hc_riquadro('Il secondo fattore è attivo', '<p>Questi sono i tuoi <b>codici di recupero</b>: ognuno vale una volta, al posto del codice dell\'app, se perdi il telefono. Scrivili o stampali e tienili in un posto sicuro. Non li mostriamo più.</p>'
                . '<ol class="hc-recupero" id="hc-recupero">' . $lista . '</ol><p class="hc-azioni"><button type="button" class="btn btn-filo hc-copia" data-hc-copia="hc-recupero">Copia i codici</button> <a class="btn btn-viola" href="' . h($torna) . '">Ho salvato i codici: continua</a></p>'));
        }
        $errore = hc_codice_sbagliato($s);
    }
    $segreto = hc_totp_prepara($a);
    $uri = hc_totp_uri($segreto, (string)$a['email']);
    require_once cms_radice() . '/includes/sicurezza-qr.php';
    $html = '<p>Per entrare nella console servono la password e un codice che cambia ogni 30 secondi, dal tuo telefono. È obbligatorio: protegge i siti dei tuoi clienti.</p>'
        . '<ol class="hc-passi"><li>Apri sul telefono un\'app di autenticazione (Google Authenticator, Microsoft Authenticator, Aegis o simili).</li><li>Aggiungi un account e inquadra il codice qui sotto, oppure scrivi la chiave a mano.</li><li>Scrivi nel campo il codice a sei cifre che l\'app mostra.</li></ol>'
        . '<div class="hc-qr">' . sicurezza_qr_svg($uri, 5, 4) . '<p>Chiave da scrivere a mano:<br><code class="hc-chiave">' . h(trim(chunk_split($segreto, 4, ' '))) . '</code></p></div>'
        . '<section class="modulo hc-modulo"><form method="post" action="/hubble/attiva-2fa/" id="hc-attiva">' . hc_csrf_campo() . '<input type="hidden" name="torna" value="' . h($torna) . '"><div class="modulo-campi hc-campi">'
        . hc_campo('codice', 'Codice dell\'app', 'text', '', 'one-time-code', 'required inputmode="numeric" maxlength="7" pattern="[0-9 ]*"', 'Sei cifre.')
        . '</div><p class="hc-azioni"><button class="btn btn-viola" type="submit">Attiva e continua</button></p></form></section>';
    hc_html('Attiva il secondo fattore', hc_riquadro('Attiva il secondo fattore', $html, '', $errore));
}

// ------------------------------------------------------------ Password dimenticata e nuova password

function hc_pagina_dimenticata(array $q, bool $post): never {
    $modulo = '<p>Scrivi l\'email del tuo account: ti mandiamo un link per scegliere una password nuova. Vale ' . HC_MINUTI_PASSWORD . ' minuti. Il secondo fattore resta quello di prima.</p>'
        . '<section class="modulo hc-modulo"><form method="post" action="/hubble/password-dimenticata/" id="hc-dimenticata">' . hc_csrf_campo()
        . '<div class="modulo-campi hc-campi">' . hc_campo('email', 'Email', 'email', '', 'email', 'required maxlength="190"') . '</div>'
        . '<p class="hc-azioni"><button class="btn btn-viola" type="submit">Mandami il link</button> <a href="/hubble/accedi/">Torna all\'accesso</a></p></form></section>';
    if (!$post) hc_html('Password dimenticata', hc_riquadro('Password dimenticata', $modulo));
    $email = mb_strtolower(trim(hc_post('email', 190)));
    if (!sicurezza_limite('hubble-reset-ip:' . sicurezza_ip(), 10, 3600)) hc_html('Password dimenticata', hc_riquadro('Password dimenticata', $modulo, '', 'Da questo indirizzo sono arrivate molte richieste. Riprova fra un\'ora.'));
    $a = sicurezza_limite('hubble-reset-email:' . hash('sha256', $email), 3, 3600) && hc_email_valida($email) ? hc_account_per_email($email) : null;
    if ($a && $a['stato'] === 'attivo') {
        $t = hc_token_crea('password', (int)$a['id'], HC_MINUTI_PASSWORD);
        hc_manda((string)$a['email'], 'Una password nuova per Hubble', 'Scegli una password nuova', '<p>Hai chiesto una password nuova per la console Hubble. Premi il pulsante: il link vale ' . HC_MINUTI_PASSWORD . ' minuti e si usa una volta sola.</p><p>Se non sei stato tu, ignora questa email: la password resta quella di prima.</p>', 'Scegli la password', hc_url('/hubble/nuova-password/?t=' . $t));
    }
    hc_html('Controlla la tua email', hc_riquadro('Controlla la tua email', '<p>Se l\'indirizzo che hai scritto ha un account, fra poco ti arriva un\'email con il link per scegliere una password nuova.</p><p><a class="btn btn-filo" href="/hubble/accedi/">Torna all\'accesso</a></p>'));
}

function hc_pagina_nuova_password(array $q, bool $post): never {
    $t = $post ? hc_post('t', 80) : (is_string($q['t'] ?? null) ? $q['t'] : '');
    $ok = hc_token_leggi('password', $t);
    $a = $ok ? hc_account($ok['account_id']) : null;
    if (!$a || $a['stato'] !== 'attivo') hc_html('Link non valido', hc_riquadro('Questo link non vale più', '<p>Il link è scaduto oppure è già stato usato. Chiedine uno nuovo da <a href="/hubble/password-dimenticata/">Password dimenticata</a>.</p>'), 410);
    $modulo = fn() => '<section class="modulo hc-modulo"><form method="post" action="/hubble/nuova-password/" id="hc-nuova-password">' . hc_csrf_campo() . '<input type="hidden" name="t" value="' . h($t) . '">'
        . '<p>Account: <b>' . h((string)$a['email']) . '</b></p><div class="modulo-campi hc-campi">'
        . hc_campo('password', 'Password nuova', 'password', '', 'new-password', 'required minlength="12" maxlength="200"', 'Almeno 12 caratteri, non fra le più comuni.')
        . hc_campo('password2', 'Ripeti la password', 'password', '', 'new-password', 'required minlength="12" maxlength="200"')
        . '</div><p class="hc-azioni"><button class="btn btn-viola" type="submit">Salva la password</button></p></form></section>';
    if (!$post) hc_html('Password nuova', hc_riquadro('Scegli una password nuova', $modulo()));
    $pw = hc_post('password', 300);
    if (($e = hc_password_errore($pw, hc_post('password2', 300), (string)$a['email'])) !== '') hc_html('Password nuova', hc_riquadro('Scegli una password nuova', $modulo(), '', $e));
    if (!hc_token_leggi('password', $t, true)) hc_html('Link non valido', hc_riquadro('Questo link non vale più', '<p>Il link è già stato usato.</p>'), 410);
    hc_password_imposta((int)$a['id'], $pw);
    hc_sessioni_chiudi((int)$a['id']);
    sito_vai('/hubble/accedi/?m=password', 303);
}

// ------------------------------------------------------------ Invito di un cliente

function hc_pagina_invito(array $q, bool $post): never {
    $t = $post ? hc_post('t', 80) : (is_string($q['t'] ?? null) ? $q['t'] : '');
    $ok = hc_token_leggi('invito', $t);
    $d = $ok ? json_decode($ok['dato'], true) : null;
    $s = is_array($d) ? hc_sito((int)($d['sito'] ?? 0)) : null;
    $email = is_array($d) ? (string)($d['email'] ?? '') : '';
    if ($s) { $GLOBALS['hc_sito_tecnico'] = (int)$s['tecnico_id']; $GLOBALS['hc_agenzia_pubblica'] = true; } // 2.71.0: l'invito con il marchio dell'agenzia
    if (!$s || !hc_email_valida($email)) hc_html('Invito non valido', hc_riquadro('Questo invito non vale più', '<p>L\'invito è scaduto, è già stato usato oppure il sito non è più nella console. Chiedi al tuo tecnico di mandartene uno nuovo.</p>'), 410);
    $qui = '/hubble/invito/?t=' . $t;
    $a = hc_corrente();
    $esiste = hc_account_per_email($email);
    $titolo = 'Invito a vedere ' . hc_testo((string)$s['nome'], 80);
    $intro = '<p>Sei stato invitato a vedere lo stato del sito <b>' . h((string)$s['nome']) . '</b> (' . h((string)$s['sito_url']) . ') in sola lettura. L\'invito è per <b>' . h($email) . '</b>.</p>';
    if ($a) {
        if (mb_strtolower((string)$a['email']) !== $email) hc_html('Invito', hc_riquadro($titolo, $intro . '<p>Adesso sei entrato come ' . h((string)$a['email']) . '. Esci e apri di nuovo il link dell\'email con l\'account giusto.</p>'));
        if (!$post) hc_html('Invito', hc_riquadro($titolo, $intro . '<form method="post" action="/hubble/invito/">' . hc_csrf_campo() . '<input type="hidden" name="t" value="' . h($t) . '"><button class="btn btn-viola" type="submit">Accetto l\'invito</button></form>'));
        if (!hc_token_leggi('invito', $t, true)) hc_html('Invito non valido', hc_riquadro('Questo invito non vale più', '<p>L\'invito è già stato usato.</p>'), 410);
        hc_accesso_dai((int)$a['id'], (int)$s['id']);
        sito_vai('/hubble/sito/' . $s['sito_id'] . '/?m=invito-ok', 303);
    }
    if ($esiste && $esiste['stato'] !== 'da_confermare') {
        hc_html('Invito', hc_riquadro($titolo, $intro . '<p>Hai già un account con questa email: entra, e dopo l\'accesso torni qui per accettare.</p><p><a class="btn btn-viola" href="/hubble/accedi/?torna=' . h(rawurlencode($qui)) . '">Accedi</a></p>'));
    }
    // Nessun account (o mai confermato): si crea l'account da cliente. L'email è confermata dal link stesso.
    $modulo = fn(string $nome) => '<section class="modulo hc-modulo"><form method="post" action="/hubble/invito/" id="hc-invito">' . hc_csrf_campo() . '<input type="hidden" name="t" value="' . h($t) . '"><div class="modulo-campi hc-campi">'
        . hc_campo('nome', 'Nome', 'text', $nome, 'name', 'required maxlength="120"')
        . hc_campo('password', 'Password', 'password', '', 'new-password', 'required minlength="12" maxlength="200"', 'Almeno 12 caratteri, non fra le più comuni.')
        . hc_campo('password2', 'Ripeti la password', 'password', '', 'new-password', 'required minlength="12" maxlength="200"')
        . '</div><label class="spunta"><input type="checkbox" name="condizioni" value="1" required> <span>Ho letto le <a href="/hubble/condizioni/" target="_blank">condizioni d\'uso</a> e l\'<a href="/hubble/informativa/" target="_blank">informativa sui dati</a>.</span></label>'
        . '<p class="hc-azioni"><button class="btn btn-viola" type="submit">Crea l\'account e accetta</button></p></form></section>';
    $intro2 = $intro . '<p>Per vederlo crea il tuo account: al primo accesso attivi anche il secondo fattore, con un\'app sul telefono.</p>';
    if (!$post) hc_html('Invito', hc_riquadro($titolo, $intro2 . $modulo('')));
    $nome = hc_testo(hc_post('nome', 200), 120);
    $pw = hc_post('password', 300);
    $errore = '';
    if ($nome === '') $errore = 'Scrivi il tuo nome.';
    elseif (($e = hc_password_errore($pw, hc_post('password2', 300), $email)) !== '') $errore = $e;
    elseif (empty($_POST['condizioni'])) $errore = 'Serve la spunta sulle condizioni d\'uso e sull\'informativa.';
    if ($errore !== '') hc_html('Invito', hc_riquadro($titolo, $intro2 . $modulo($nome), '', $errore));
    if (!hc_token_leggi('invito', $t, true)) hc_html('Invito non valido', hc_riquadro('Questo invito non vale più', '<p>L\'invito è già stato usato.</p>'), 410);
    if ($esiste) { hc_password_imposta((int)$esiste['id'], $pw); db()->prepare('UPDATE ' . tbl('hc_account') . ' SET nome = ?, ruolo = \'cliente\' WHERE id = ?')->execute([$nome, (int)$esiste['id']]); hc_account_stato((int)$esiste['id'], 'attivo'); $id = (int)$esiste['id']; }
    else $id = hc_account_crea($email, $nome, $pw, 'cliente', 'attivo');
    hc_accesso_dai($id, (int)$s['id']);
    sito_vai('/hubble/accedi/?m=attivo', 303);
}

// ------------------------------------------------------------ Account

function hc_pagina_account(array $q, bool $post): never {
    $a = hc_richiedi('/hubble/account/');
    $errore = '';
    if ($post && $a['ruolo'] === 'tecnico' && hc_post('azione', 20) === 'fuso') {
        // 2.62.0: il fuso orario del tecnico e la finestra di manutenzione per i siti nuovi (e, se spuntato, anche per quelli già collegati).
        try {
            $fuso = hc_post('fuso', 64);
            if (!in_array($fuso, timezone_identifiers_list(), true)) throw new RuntimeException('Scegli il fuso orario dall\'elenco.');
            $f = hc_finestra_da_modulo(hc_post('finestra_modo', 10), $_POST['giorni'] ?? [], hc_post('da', 20), hc_post('a', 20));
            db()->prepare('UPDATE ' . tbl('hc_account') . ' SET fuso = ?, finestra_nuovi = ? WHERE id = ?')->execute([$fuso, hc_finestra_json($f), (int)$a['id']]);
            if (!empty($_POST['a_tutti'])) db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET finestra = ? WHERE tecnico_id = ?')->execute([hc_finestra_json($f), (int)$a['id']]);
            sito_vai('/hubble/account/?m=fuso#hc-fuso', 303);
        } catch (RuntimeException $e) { $errore = $e->getMessage(); }
    } elseif ($post) {
        $azione = hc_post('azione', 20);
        $pwOk = function () use ($a): bool {
            $r = db()->prepare('SELECT password_hash FROM ' . tbl('hc_account') . ' WHERE id = ?'); $r->execute([(int)$a['id']]);
            $ok = password_verify(hc_post('attuale', 200), (string)$r->fetchColumn());
            if (!$ok) hc_tentativo_fallito((string)$a['email']);
            return $ok;
        };
        if (hc_bloccato((string)$a['email']) > 0) $errore = 'Troppe password sbagliate. Riprova fra qualche minuto.';
        elseif ($azione === 'password') {
            $pw = hc_post('password', 300);
            if (!$pwOk()) $errore = 'La password attuale non è giusta.';
            elseif (($e = hc_password_errore($pw, hc_post('password2', 300), (string)$a['email'])) !== '') $errore = $e;
            else { hc_password_imposta((int)$a['id'], $pw); hc_sessioni_chiudi((int)$a['id'], true); hc_tentativo_riuscito((string)$a['email']); sito_vai('/hubble/account/?m=pw-account', 303); }
        } elseif ($azione === 'elimina') {
            if (empty($_POST['sicuro'])) $errore = 'Per cancellare l\'account spunta la casella di conferma.';
            elseif (!$pwOk()) $errore = 'La password attuale non è giusta.';
            else { hc_esci(); hc_account_elimina((int)$a['id']); hc_html('Account cancellato', hc_riquadro('Account cancellato', '<p>' . h(HC_MESSAGGI['eliminato']) . '</p><p><a class="btn btn-filo" href="/hubble/">Torna alla console</a></p>')); }
        } else $errore = 'Richiesta non valida.';
    }
    $c = hc_csrf_campo();
    $tecnico = $a['ruolo'] === 'tecnico';
    $html = '<p><a href="/hubble/">&larr; Torna ai siti</a></p>'
        . hc_numeri([['Nome', (string)$a['nome']], ['Email', (string)$a['email']], ['Tipo di account', $tecnico ? 'tecnico (' . hc_conta_siti((int)$a['id']) . ' siti su ' . hc_limite($a) . (hc_limite($a) <= HC_SITI_GRATIS ? ' gratuiti' : ' consentiti' . (($sc = hc_scadenza_stato($a)) ? ', fino al ' . hc_data_it($sc['data']) : '')) . ')' : 'cliente, sola lettura'], ['Secondo fattore', 'attivo', 'ok']])
        . ($tecnico ? hc_sezione_fuso(hc_account((int)$a['id']) ?? $a) . hc_sezione_tema(hc_account((int)$a['id']) ?? $a) : '')
        . '<section class="modulo hc-modulo"><h2>La password</h2><form method="post" action="/hubble/account/" id="hc-form-password">' . $c . '<input type="hidden" name="azione" value="password"><div class="modulo-campi hc-campi">'
        . hc_campo('attuale', 'Password attuale', 'password', '', 'current-password', 'required maxlength="200"')
        . hc_campo('password', 'Password nuova', 'password', '', 'new-password', 'required minlength="12" maxlength="200"', 'Almeno 12 caratteri, non fra le più comuni.')
        . hc_campo('password2', 'Ripeti la password nuova', 'password', '', 'new-password', 'required minlength="12" maxlength="200"')
        . '</div><p class="hc-azioni"><button class="btn btn-viola" type="submit">Cambia la password</button></p></form></section>'
        . '<section class="modulo hc-modulo hc-pericolo"><h2>Cancella il mio account</h2><p>Cancelliamo il tuo account' . ($tecnico ? ', i tuoi siti con tutti i loro dati (i siti se ne accorgono alla prossima chiamata) e gli accessi dei tuoi clienti' : '') . '. Non si torna indietro.</p>'
        . '<form method="post" action="/hubble/account/" id="hc-elimina">' . $c . '<input type="hidden" name="azione" value="elimina"><div class="modulo-campi hc-campi">'
        . hc_campo('attuale', 'La tua password', 'password', '', 'current-password', 'required maxlength="200"') . '</div>'
        . '<label class="spunta"><input type="checkbox" name="sicuro" value="1" required> <span>Sì, voglio cancellare il mio account</span></label>'
        . '<p class="hc-azioni"><button class="btn hc-btn-pericolo" type="submit">Cancella il mio account</button></p></form></section>';
    hc_html('Account', hc_riquadro('Il tuo account', $html, hc_messaggio($q), $errore));
}

// ------------------------------------------------------------ 2.44.0: azzerare il secondo fattore (link dell'email)

/** Il link mandato dall'amministratore del pannello: GET mostra la conferma, POST azzera. Token sbagliato o scaduto: messaggio neutro. */
function hc_pagina_azzera(array $q, bool $post): never {
    $t = $post ? hc_post('t', 80) : (is_string($q['t'] ?? null) ? $q['t'] : '');
    $no = function (): never {
        hc_html('Link non valido', hc_riquadro('Questo link non vale più', '<p>Il link è scaduto, è già stato usato oppure non è completo. Se hai ancora bisogno di azzerare il secondo fattore, chiedi a chi gestisce la console di mandartene uno nuovo.</p><p><a class="btn btn-filo" href="/hubble/accedi/">Vai all\'accesso</a></p>'), 410);
    };
    $ok = hc_token_leggi('azzera2fa', $t);
    $a = $ok ? hc_account($ok['account_id']) : null;
    if (!$a || $a['stato'] !== 'attivo') $no();
    if (!$post) hc_html('Azzera il secondo fattore', hc_riquadro('Azzera il secondo fattore', '<p>Confermando, il secondo fattore del tuo account e i codici di recupero vengono cancellati e sei disconnesso da tutti i dispositivi.</p>'
        . '<p>Poi entri con email e password e la console ti chiede di attivare di nuovo il secondo fattore con un\'app sul telefono, come la prima volta.</p>'
        . '<form method="post" action="/hubble/azzera-2fa/" id="hc-azzera">' . hc_csrf_campo() . '<input type="hidden" name="t" value="' . h($t) . '"><p class="hc-azioni"><button class="btn btn-viola" type="submit">Confermo: azzera il mio secondo fattore</button> <a href="/hubble/">Non adesso</a></p></form>'));
    if (!hc_token_leggi('azzera2fa', $t, true)) $no();
    hc_azzera_2fa_esegui((int)$a['id']);
    hc_esci();
    hc_html('Secondo fattore azzerato', hc_riquadro('Secondo fattore azzerato', '<p>Fatto: il secondo fattore e i codici di recupero sono cancellati e sei uscito da tutti i dispositivi. Ti abbiamo mandato un\'email di conferma.</p>'
        . '<p>Adesso entra con email e password: la console ti chiede di attivare di nuovo il secondo fattore.</p><p><a class="btn btn-viola" href="/hubble/accedi/">Accedi</a></p>'));
}

// ------------------------------------------------------------ 2.44.0: il tuo marchio

function hc_pagina_marchio(array $q, bool $post): never {
    $a = hc_richiedi('/hubble/marchio/');
    if ($a['ruolo'] !== 'tecnico') hc_html('Il tuo marchio', hc_riquadro('Il tuo marchio', '<p>Il marchio dei rapporti lo sceglie il tecnico che segue il sito: il tuo account è da cliente, in sola lettura.</p><p><a href="/hubble/">&larr; Torna ai siti</a></p>'), 403);
    $msg = ''; $err = '';
    $id = (int)$a['id'];
    if ($post) {
        try {
            $az = hc_post('azione', 20);
            if ($az === 'salva') {
                // 2.71.0: colore e sito controllati prima di salvare il resto (un valore sbagliato non salva niente a metà).
                hc_agenzia_colore_pulito(hc_post('marchio_colore', 20)); hc_agenzia_sito_pulito(hc_post('marchio_sito', 300));
                hc_marchio_salva($id, hc_post('marchio_nome', 200), hc_post('marchio_email', 190));
                hc_agenzia_salva($id, hc_post('marchio_colore', 20), hc_post('marchio_sito', 300));
                $f = $_FILES['logo'] ?? null;
                if (is_array($f) && !(is_int($f['error'] ?? null) && $f['error'] === UPLOAD_ERR_NO_FILE)) hc_logo_salva($id, $f);
                $msg = 'Marchio salvato: lo vedi in cima ai rapporti del mese dei tuoi siti.' . (hc_marchio_sbloccato(hc_account($id) ?? $a) ? ' I tuoi clienti vedono la console con questo marchio.' : '');
            } elseif ($az === 'togli-logo') {
                hc_logo_togli($id);
                $msg = 'Logo tolto: nei rapporti resta il nome dello studio.';
            } else throw new RuntimeException('Richiesta non valida.');
        } catch (RuntimeException $e) { $err = $e->getMessage(); }
    }
    $acc = hc_account($id) ?? $a;
    $m = hc_marchio($acc);
    $logo = hc_logo_url($acc);
    $html = '<p><a href="/hubble/">&larr; Torna ai siti</a></p>'
        . '<p>Il tuo marchio va in cima al rapporto del mese che mandi ai clienti: il nome del tuo studio, il logo e l\'email a cui il cliente risponde. In fondo resta la riga "Rapporto preparato con Hubble" (con il marchio dell\'agenzia attivo: "preparato da" il tuo studio).</p>'
        . hc_agenzia_sezione($acc); // 2.71.0: il marchio dell'agenzia (blocco della licenza), con l'anteprima
    if ($logo !== '') $html .= '<div class="hc-logo-ora"><img src="' . h($logo) . '" alt="' . h('Il tuo logo') . '"><form method="post" action="/hubble/marchio/">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="togli-logo"><button type="submit" class="hc-link">Togli il logo</button></form></div>';
    $html .= '<section class="modulo hc-modulo"><h2>Nome, email e logo</h2><form method="post" action="/hubble/marchio/" enctype="multipart/form-data" id="hc-marchio">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="salva">'
        . '<div class="modulo-campi hc-campi">'
        . hc_campo('marchio_nome', 'Nome dello studio', 'text', $m['nome_scritto'], 'organization', 'maxlength="120" placeholder="per esempio: Studio Rossi"', 'Se lo lasci vuoto nei rapporti va il tuo nome (' . $acc['nome'] . ').')
        . hc_campo('marchio_email', 'Email di risposta', 'email', $m['email_scritta'], 'email', 'maxlength="190" placeholder="per esempio: assistenza@studiorossi.it"', 'Quando il cliente risponde al rapporto, scrive qui. Vuota: ' . $acc['email'] . '.')
        . hc_campo('marchio_colore', 'Colore dell\'agenzia (facoltativo)', 'text', (string)($acc['marchio_colore'] ?? ''), 'off', 'maxlength="7" pattern="#?[0-9a-fA-F]{3}([0-9a-fA-F]{3})?" placeholder="per esempio: #1d4ed8"', 'Per pulsanti e link della console che vede il tuo cliente. Lo schiariamo o scuriamo quanto serve perché si legga bene.')
        . hc_campo('marchio_sito', 'Sito dell\'assistenza (facoltativo)', 'text', (string)($acc['marchio_sito'] ?? ''), 'url', 'inputmode="url" maxlength="255" placeholder="per esempio: www.studiorossi.it"', 'In fondo alle pagine del tuo cliente, accanto all\'email.')
        . '<label for="hc-logo" class="hc-file-scelta"><span>' . ($logo !== '' ? 'Cambia il logo' : 'Logo') . '</span><input id="hc-logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" aria-describedby="hc-logo-aiuto"><small class="hc-aiuto" id="hc-logo-aiuto">PNG, JPG o WebP, fino a 1 MB. Niente SVG. Un logo largo si rimpicciolisce a 800 pixel.</small></label>'
        . '</div><p class="hc-azioni"><button class="btn btn-viola" type="submit">Salva il marchio</button></p></form></section>';
    hc_html('Il tuo marchio', hc_riquadro('Il tuo marchio', $html, $msg, $err));
}

// ------------------------------------------------------------ 2.44.0: il rapporto del mese

function hc_pagina_rapporto(string $sitoId, array $q, bool $post): never {
    $a = hc_richiedi('/hubble/sito/' . $sitoId . '/rapporto/');
    $s = hc_sito_per_account($a, $sitoId);
    if (!$s) sito_non_trovato();
    $GLOBALS['hc_sito_tecnico'] = (int)$s['tecnico_id']; // 2.71.0
    $prop = $s['ruolo_qui'] === 'proprietario';
    // 2.46.0: un sito oltre i siti consentiti non ha il rapporto del mese (niente dati nella pagina, POST rifiutati).
    if (hc_sito_ridotto($s)) hc_html((string)$s['nome'], hc_riquadro((string)$s['nome'], hc_dettaglio_ridotto($s, $prop), '', $post ? 'Questo sito è oltre i siti consentiti: il rapporto del mese torna quando rinnovi.' : '', true), $post ? 403 : 200);
    $mese = hc_mese_valido($post ? hc_post('mese', 7) : (is_string($q['mese'] ?? null) ? $q['mese'] : ''));
    $id = h($s['sito_id']);
    $qui = '/hubble/sito/' . $id . '/rapporto/';
    $msg = ''; $err = '';
    if ($post) {
        if (!$prop) hc_html('Sola lettura', hc_riquadro('Sola lettura', '<p>Questo rapporto lo vedi in sola lettura: lo manda il tecnico che segue il sito.</p><p><a href="' . $qui . '">&larr; Torna al rapporto</a></p>'), 403);
        try {
            $az = hc_post('azione', 20);
            if ($az === 'manda') {
                $altro = mb_strtolower(trim(hc_post('email', 190)));
                if ($altro !== '') {
                    if (!hc_email_valida($altro)) throw new RuntimeException('Controlla l\'indirizzo email: sembra incompleto.');
                    $chi = [$altro];
                } else {
                    $chi = hc_mensile_destinatari($s);
                    if (!$chi) throw new RuntimeException('Questo sito non ha ancora un cliente invitato: scrivi l\'indirizzo a cui mandare il rapporto, oppure invita il cliente dalla pagina del sito.');
                }
                if (!sicurezza_limite('hubble-mensile:' . (int)$s['id'], 20, 86400)) throw new RuntimeException('Oggi per questo sito sono già partiti molti rapporti. Riprova domani.');
                $n = hc_mensile_manda($s, $mese, $chi, hc_account((int)$a['id']) ?? $a);
                if ($n === 0) throw new RuntimeException('L\'email non è partita: controlla la Configurazione email del sito e riprova.');
                $msg = 'Rapporto di ' . hc_mese_nome($mese) . ' mandato a ' . implode(', ', $chi) . '.';
            } elseif ($az === 'auto') {
                $acceso = !empty($_POST['acceso']);
                hc_mensile_auto_salva((int)$s['id'], $acceso, hc_post('email_auto', 190));
                $msg = $acceso ? 'Invio automatico acceso: ogni giorno 1 il rapporto del mese prima parte da solo.' : 'Invio automatico spento.';
            } else throw new RuntimeException('Richiesta non valida.');
        } catch (RuntimeException $e) { $err = $e->getMessage(); }
        $s = hc_sito_per_account($a, $sitoId) ?? $s;
    }
    $tecnico = hc_account((int)$s['tecnico_id']) ?? $a;
    $d = hc_mensile_dati($s, $mese);
    $opz = '';
    foreach (hc_mesi_scelta() as $k => $nome) $opz .= '<option value="' . h($k) . '"' . ($k === $mese ? ' selected' : '') . '>' . h($nome) . '</option>';
    $html = '<div class="hc-non-stampa"><p class="hc-sotto"><a href="/hubble/sito/' . $id . '/">&larr; Torna al sito</a>' . ($prop ? '' : ' &middot; <span class="hc-etichetta">Sola lettura</span>') . '</p>'
        . '<div class="hc-rap-scelta"><form method="get" action="' . $qui . '" class="hc-mese"><label for="hc-mese">Mese</label><select id="hc-mese" name="mese">' . $opz . '</select><button class="btn btn-filo" type="submit">Mostra il mese</button></form>'
        . '<button type="button" class="btn btn-viola" data-hc-stampa>Stampa o salva in PDF</button></div>'
        . '<p class="hc-aiuto">Per il PDF scegli "Salva come PDF" nella finestra di stampa del browser. Lo storico dei rapporti dura ' . HC_GIORNI_STORICO . ' giorni: si possono vedere il mese in corso e i tre prima.</p></div>';
    $html .= hc_mensile_html($s, $d, $tecnico);
    if ($prop) {
        $clienti = hc_mensile_destinatari($s);
        $html .= '<div class="hc-non-stampa"><section class="modulo hc-modulo" aria-labelledby="hc-manda-t"><h2 id="hc-manda-t">Manda al cliente</h2>'
            . '<p>' . ($clienti ? 'Il rapporto di ' . h(hc_mese_nome($mese)) . ' va ai clienti invitati a vedere questo sito: <b>' . h(implode(', ', $clienti)) . '</b>.' : 'Questo sito non ha ancora clienti invitati: scrivi qui sotto l\'indirizzo a cui mandarlo.') . ' Il cliente risponde a ' . h(hc_marchio($tecnico)['email']) . '.</p>'
            . '<form method="post" action="' . $qui . '" id="hc-manda">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="manda"><input type="hidden" name="mese" value="' . h($mese) . '"><div class="modulo-campi hc-campi">'
            . hc_campo('email', $clienti ? 'Un altro indirizzo (facoltativo)' : 'Email del cliente', 'email', '', 'off', 'maxlength="190" placeholder="per esempio: titolare@bottega.it"' . ($clienti ? '' : ' required'), $clienti ? 'Se lo scrivi, il rapporto va solo a questo indirizzo.' : '')
            . '</div><p class="hc-azioni"><button class="btn btn-viola" type="submit">Manda al cliente</button></p></form></section>'
            . '<section class="modulo hc-modulo" aria-labelledby="hc-auto-t"><h2 id="hc-auto-t">Invio automatico</h2>'
            . '<p>Ogni giorno 1 la console manda da sola il rapporto del mese prima ai clienti invitati' . ((string)$s['mensile_email'] !== '' ? ' e a ' . h((string)$s['mensile_email']) : '') . '. Una volta al mese.' . ((string)$s['mensile_ultimo'] !== '' ? ' Ultimo invio automatico: il rapporto di ' . h(hc_mese_nome((string)$s['mensile_ultimo'])) . '.' : '') . '</p>'
            . '<form method="post" action="' . $qui . '" id="hc-auto">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="auto"><input type="hidden" name="mese" value="' . h($mese) . '">'
            . '<label class="spunta"><input type="checkbox" name="acceso" value="1"' . ((int)$s['mensile_auto'] ? ' checked' : '') . '> <span>Manda il rapporto del mese ogni giorno 1</span></label>'
            . '<div class="modulo-campi hc-campi">' . hc_campo('email_auto', 'Anche a questo indirizzo (facoltativo)', 'email', (string)$s['mensile_email'], 'off', 'maxlength="190" placeholder="per esempio: amministrazione@bottega.it"', 'Oltre ai clienti invitati. Senza clienti invitati e senza indirizzo non parte niente.') . '</div>'
            . '<p class="hc-azioni"><button class="btn btn-filo" type="submit">Salva l\'invio automatico</button></p></form></section></div>';
    }
    hc_html('Rapporto di ' . hc_mese_nome($mese) . ' - ' . (string)$s['nome'], hc_riquadro('Rapporto del mese', $html, $msg, $err, true));
}

// ------------------------------------------------------------ La presentazione (2.45.0)

/**
 * Una schermata vera della console, da assets/ dell'addon (servita come file statico: il .htaccess del CMS blocca solo il PHP e le
 * cartelle includes, sql e docs degli addon). Larghezza e altezza lette dal file, così la pagina non salta mentre carica. '' se manca.
 * 2.48.0: $classe in più sulla figura (hcp-vetro: la finestra di vetro; hcp-velo: in bianco e nero con il velo ciano-viola, come .finestra).
 */
function hc_foto(string $file, string $alt, string $didascalia = '', bool $prima = false, string $classe = ''): string {
    $f = dirname(__DIR__) . '/assets/' . $file;
    if (!preg_match('/^[a-z0-9-]+\.webp$/', $file) || !is_file($f)) return '';
    $d = @getimagesize($f);
    $wh = $d ? ' width="' . (int)$d[0] . '" height="' . (int)$d[1] . '"' : '';
    return '<figure class="hc-foto' . ($classe !== '' ? ' ' . h($classe) : '') . '"><span class="hcp-cornice"><img src="' . h(cms_modulo_url('hubble') . '/assets/' . $file . '?v=' . (int)@filemtime($f)) . '" alt="' . h($alt) . '"' . $wh
        . ($prima ? ' fetchpriority="high"' : ' loading="lazy"') . ' decoding="async"></span>' . ($didascalia !== '' ? '<figcaption>' . h($didascalia) . '</figcaption>' : '') . '</figure>';
}

/** 2.48.0: il titolo di una sezione della presentazione nella lingua delle aperture: occhiello ciano, titolo con la parte *in evidenza* sfumata. */
function hcp_titolo(string $id, string $occhiello, string $titolo, string $sotto = ''): string {
    $t = preg_replace('/\*(.+?)\*/', '<em>$1</em>', h($titolo));
    return '<header class="hcp-testa"><span class="occhiello">' . h($occhiello) . '</span><h2 id="' . h($id) . '">' . $t . '</h2>'
        . ($sotto !== '' ? '<p class="hcp-sotto-titolo">' . h($sotto) . '</p>' : '') . '</header>';
}

/**
 * /hubble/ per chi non è entrato e /hubble/cos-e/ per tutti: cosa fa Hubble, come si collega un sito, quanto costa (gratis fino a 3
 * siti, oltre si chiede: niente prezzi), domande frequenti. Chi è già entrato vede in cima la barra e "Vai ai tuoi siti".
 * 2.48.0 (Danilo: "lavoriamo anche all'home page di hubble"): rifatta nella lingua del sito di plumeCMS e delle aperture (tema Cosmo):
 * fondo blu notte con aloni, occhiello ciano, titoli Space Grotesk maiuscoli con la parte sfumata, la schermata dell'apertura in una
 * finestra di vetro in bianco e nero con il velo, numeri in evidenza, schermate grandi, meno testo. I colori sono fissati dentro .hcp
 * (hubble.css), così la pagina resta la stessa con qualunque tema del sito della console. Niente JavaScript.
 */
function hc_pagina_presentazione(array $q): never {
    $a = hc_corrente();
    $GLOBALS['hc_senza_tema'] = true; // 2.67.0: la presentazione resta com'è, anche per chi ha scelto un tema
    $g = HC_SITI_GRATIS;
    $pulsanti = $a
        ? '<p class="hc-azioni hc-cta"><a class="btn btn-viola" href="/hubble/">Vai ai tuoi siti</a></p>'
        : '<p class="hc-azioni hc-cta"><a class="btn btn-viola" href="/hubble/registrati/">Crea un account gratuito</a><a class="btn btn-filo" href="/hubble/accedi/">Accedi alla tua area</a></p>';
    // Cosa fa: dodici voci brevi, un titolo e una riga.
    $cose = [
        ['Aggiornamenti', 'La versione di ogni sito e quella nuova. Di notte si aggiornano da soli, con la copia prima e il ritorno indietro.'],
        ['Sicurezza', 'File del CMS cambiati, accessi sbagliati, indirizzi bloccati, amministratori senza secondo fattore.'],
        ['Ogni ' . HC_MINUTI_ONLINE . ' minuti', 'La console apre la home di ogni sito. Giù da più di ' . HC_MINUTI_GIU . ' minuti? Ti scriviamo, e di nuovo quando torna.'],
        ['Certificato HTTPS', 'La scadenza letta ogni giorno: un avviso 30 giorni prima e uno 7 giorni prima.'],
        ['Statistiche', 'Visite di oggi, della settimana e del mese, pagine più viste. Solo numeri sommati.'],
        ['Motori di ricerca', 'Sito nascosto per sbaglio, sitemap, pagine senza descrizione, immagini senza testo alternativo.'],
        ['Email quando serve', 'Un messaggio per ogni evento, non per ogni controllo: non devi guardare la console ogni giorno.'],
        ['Il rapporto del mese', 'Con il tuo logo, per il cliente: si stampa, si salva in PDF o parte da solo il giorno 1.'],
        ['Il cliente vede, non tocca', 'Inviti il cliente: semafori e numeri del suo sito, in sola lettura.'],
        ['Solo due comandi', 'Dalla console arrivano al sito solo "Aggiorna ora" e "Chiedi il rapporto". Niente altro.'],
        ['Pacchetti firmati', 'Il sito installa solo versioni ufficiali con la firma di plumeCMS.'],
        ['Nessun dato dei visitatori', 'Solo dati tecnici e numeri: mai nomi, email, indirizzi IP o messaggi.'],
    ];
    $griglia = '<ul class="hc-cosa">';
    foreach ($cose as $i => [$t, $d]) $griglia .= '<li><span class="hcp-num" aria-hidden="true">' . sprintf('%02d', $i + 1) . '</span><h3>' . h($t) . '</h3><p>' . h($d) . '</p></li>';
    $griglia .= '</ul>';
    $faq = [
        ['Quanto costa?', 'Fino a ' . $g . ' siti è gratis. Se ti servono più siti, dopo l\'accesso li chiedi dalla console con "Chiedi più siti": ci scrivi quanti ne servono e ti rispondiamo per email.'],
        ['Che cosa serve sul sito?', 'Un sito fatto con plumeCMS, aggiornato almeno alla versione 2.43.0, e l\'accesso al suo pannello per incollare il codice di collegamento.'],
        ['La console può cambiare il mio sito?', 'No. Può chiedere solo di installare l\'ultima versione ufficiale e di mandare il rapporto. Pagine, contenuti e impostazioni si cambiano solo dal pannello del sito.'],
        ['I siti possono stare su hosting diversi?', 'Sì: ogni sito parla con la console da solo, dovunque sia.'],
        ['Che dati arrivano alla console?', 'Solo dati tecnici e numeri: versioni, esito degli aggiornamenti, numeri della sicurezza, visite sommate, controlli per i motori di ricerca. Mai dati di visitatori o clienti.'],
        ['Come si scollega un sito?', 'Dalla console, nel dettaglio del sito, oppure dal pannello del sito in Impostazioni, Hubble. I dati di quel sito si cancellano dalla console.'],
        ['Perché serve il secondo fattore?', 'Perché dalla console si vedono più siti: oltre alla password serve un codice a sei cifre dall\'app di autenticazione del telefono. Lo attivi al primo accesso.'],
    ];
    $domande = '';
    foreach ($faq as [$d, $r]) $domande .= '<details class="hc-faq"><summary>' . h($d) . '</summary><p>' . h($r) . '</p></details>';
    $numeri = [
        [(string)HC_MINUTI_ONLINE, 'minuti', 'fra un controllo e l\'altro: sai subito se un sito è giù'],
        ['6', 'semafori', 'per ogni sito, con un segno e una parola, non solo un colore'],
        [(string)$g, 'siti gratis', 'per ogni account da tecnico; oltre li chiedi dalla console'],
        ['1', 'rapporto al mese', 'per ogni cliente, con il tuo logo in cima'],
    ];
    $num = '<ul class="hcp-numeri">';
    foreach ($numeri as [$n, $u, $t]) $num .= '<li><span class="hcp-n"><b>' . h($n) . '</b> ' . h($u) . '</span><span class="hcp-n-testo">' . h($t) . '</span></li>';
    $num .= '</ul>';
    $msg = hc_messaggio($q);

    $html = '<div class="hcp">'
        . ($a ? '<div class="wrap hc-pagina hcp-dentro">' . hc_barra() . '<p class="hc-gia-dentro" role="note">Sei già entrato come <b>' . h((string)$a['nome']) . '</b>. <a class="btn btn-viola" href="/hubble/">Vai ai tuoi siti</a></p></div>' : '')
        // L'apertura: testo a sinistra, la schermata nella finestra di vetro a destra, con due riquadri di vetro sopra.
        . '<section class="hcp-hero" aria-labelledby="hcp-titolo"><div class="wrap hcp-hero-griglia"><div class="hcp-hero-testo">'
        . ($msg !== '' ? '<p class="hc-msg hc-ok" role="status">' . h($msg) . '</p>' : '')
        . '<span class="occhiello">Hubble &middot; la console dei tuoi siti</span>'
        . '<h1 id="hcp-titolo">Tutti i tuoi siti, <em>in un solo posto.</em></h1>'
        . '<p class="hc-intro">La console gratuita per chi segue più siti fatti con plumeCMS, anche su hosting diversi. Aggiornamenti, sicurezza, visite e motori di ricerca di ogni sito in una pagina, e un\'email quando qualcosa non va.</p>'
        . (!$a ? $pulsanti . '<p class="hc-sotto">Gratis fino a ' . $g . ' siti. Ti servono più siti? Li chiedi dalla console, dopo l\'accesso.</p>' : '')
        . '</div><div class="hcp-scena">'
        . hc_foto('hubble-elenco.webp', 'La console Hubble con tre siti: per ognuno sei semafori (aggiornamenti, sicurezza, online, certificato, motori di ricerca, ultimo rapporto) con un segno e una parola, e sotto il nome le cose da sistemare.', '', true, 'hcp-vetro hcp-velo')
        . '<p class="hcp-chip hcp-chip-online" aria-hidden="true"><span class="hcp-punto"></span>Online &middot; ogni ' . HC_MINUTI_ONLINE . ' minuti</p>'
        . '<p class="hcp-chip hcp-chip-rosso" aria-hidden="true"><span class="hcp-bordino"></span>1 sito da sistemare</p>'
        . '</div></div></section>'
        // I numeri in evidenza.
        . '<section class="hcp-fascia hcp-fascia-numeri" aria-label="Hubble in quattro numeri"><div class="wrap">' . $num . '</div></section>'
        // Cosa fa.
        . '<section class="hcp-fascia hc-sez" aria-labelledby="hc-p-cosa"><div class="wrap">' . hcp_titolo('hc-p-cosa', 'La console', 'Cosa fa *Hubble*', 'Dodici cose che non controlli più a mano, sito per sito.') . $griglia . '</div></section>'
        // Il bordo rosso.
        . '<section class="hcp-fascia hcp-tinta hc-sez" aria-labelledby="hc-p-rosso"><div class="wrap hcp-due">'
        . '<div class="hcp-due-testo">' . hcp_titolo('hc-p-rosso', 'Il bordo rosso', 'Quando un sito *ha bisogno di te*')
        . '<p>Un sito con qualcosa da sistemare ha il bordo rosso, o giallo se è solo da migliorare, e l\'etichetta "Da sistemare". Sotto il nome leggi le cose più gravi; nel dettaglio, tutte.</p>'
        . '<ul class="hcp-pillole"><li><b>Categoria</b> cosa riguarda</li><li><b>Gravità</b> quanto è urgente</li><li><b>Cosa fare</b> in parole semplici</li></ul></div>'
        . hc_foto('hubble-problemi.webp', 'Il dettaglio di un sito con tre cose da sistemare: due file del CMS cambiati, un aggiornamento non riuscito, un amministratore senza secondo fattore, ognuna con la frase "Cosa fare".', 'Il dettaglio di un sito: ogni problema con cosa fare.', false, 'hcp-vetro')
        . '</div></section>'
        // Un lunedì di Marco: tre momenti su una linea.
        . '<section class="hcp-fascia hc-sez hc-storia" aria-labelledby="hc-p-storia"><div class="wrap">'
        . hcp_titolo('hc-p-storia', 'Un esempio', 'Un lunedì di Marco, *tecnico con tre siti*', 'Una pizzeria, uno studio dentistico, una ferramenta.')
        . '<ol class="hcp-linea">'
        . '<li><span class="hcp-ora">8:30</span><h3>Il caffè e la console</h3><p>Pizzeria e ferramenta sono verdi, aggiornate durante la notte. Lo studio dentistico ha il bordo rosso.</p></li>'
        . '<li><span class="hcp-ora">8:32</span><h3>Due righe e un clic</h3><p>"L\'aggiornamento non è riuscito" e "un amministratore entra senza secondo fattore". Il sito è tornato com\'era da solo. Marco preme "Aggiorna ora" e scrive allo studio come attivare il secondo fattore.</p></li>'
        . '<li><span class="hcp-ora">Giorno 1</span><h3>Il rapporto parte da solo</h3><p>Il rapporto con il logo di Marco arriva ai tre clienti. Nessuno lo ha chiamato per dire che il sito non andava.</p></li>'
        . '</ol></div></section>'
        // Tre passi.
        . '<section class="hcp-fascia hcp-tinta hc-sez" aria-labelledby="hc-p-passi"><div class="wrap">'
        . hcp_titolo('hc-p-passi', 'Collegare un sito', 'Collega un sito *in 3 passi*')
        . '<ol class="hc-tre">'
        . '<li><h3>Crea il tuo account</h3><p>E attiva il secondo fattore con un\'app di autenticazione sul telefono.</p></li>'
        . '<li><h3>Premi "Aggiungi un sito"</h3><p>La console ti dà un codice che comincia con HUBBLE1-.</p></li>'
        . '<li><h3>Incollalo nel pannello del sito</h3><p>In Impostazioni, Hubble, e premi "Collega a Hubble". Fra pochi minuti arriva il primo rapporto.</p></li></ol>'
        . '<p class="hc-aiuto hcp-nota">Incollare il codice è il consenso di chi gestisce il sito: senza quel passo la console non vede niente.</p></div></section>'
        // Il rapporto del mese: due schermate grandi.
        . '<section class="hcp-fascia hc-sez" aria-labelledby="hc-p-rap"><div class="wrap">'
        . hcp_titolo('hc-p-rap', 'Per il tuo cliente', 'Il rapporto del mese, *con il tuo logo*', 'Senza parole tecniche: il cliente vede che il sito è stato seguito, mese per mese.')
        . '<div class="hcp-foto-due">'
        . hc_foto('hubble-rapporto.webp', 'Il rapporto del mese di un sito con il logo dello studio del tecnico in cima: disponibilità del sito, aggiornamenti, sicurezza e visite.', 'Il rapporto del mese, con il logo del tecnico.', false, 'hcp-vetro')
        . hc_foto('hubble-sito.webp', 'Il dettaglio di un sito nella console: semafori, i pulsanti Aggiorna ora e Chiedi il rapporto adesso, e i numeri di aggiornamenti e sicurezza.', 'Il dettaglio di un sito, con i soli due comandi della console.', false, 'hcp-vetro')
        . '</div></div></section>'
        // Gratis fino a 3 siti.
        . '<section class="hcp-fascia hcp-tinta hc-sez" aria-labelledby="hc-p-costo"><div class="wrap"><div class="hcp-gratis">'
        . '<p class="hcp-gratis-n" aria-hidden="true">' . h((string)$g) . '</p><div>'
        . hcp_titolo('hc-p-costo', 'Quanto costa', 'Gratis fino a ' . $g . ' siti')
        . '<p>Ogni account da tecnico collega fino a ' . $g . ' siti senza costi. Ti servono più siti? Dopo l\'accesso apri "Più siti" nella console, scrivi quanti ne servono e per che lavoro: ti rispondiamo per email.</p>'
        . '</div></div></div></section>'
        // Domande.
        . '<section class="hcp-fascia hc-sez" aria-labelledby="hc-p-faq"><div class="wrap hcp-stretta">' . hcp_titolo('hc-p-faq', 'Domande', 'Domande frequenti') . $domande . '</div></section>'
        // Chiusura.
        . '<section class="hcp-fascia hcp-fine" aria-labelledby="hc-p-fine"><div class="wrap hcp-stretta">'
        . hcp_titolo('hc-p-fine', 'Si comincia da qui', 'Il primo sito si collega *in due minuti.*')
        . $pulsanti
        . '<p class="hc-sotto"><a href="/hubble/informativa/">Informativa sui dati</a> &middot; <a href="/hubble/condizioni/">Condizioni d\'uso</a></p>'
        . '</div></section>'
        . '</div>';
    hc_html('La console dei tuoi siti', $html);
}

// ------------------------------------------------------------ Chiedi più siti (2.45.0)

function hc_pagina_piu_siti(array $q, bool $post): never {
    $a = hc_richiedi('/hubble/piu-siti/');
    $titolo = 'Ti servono più siti?';
    if ($a['ruolo'] !== 'tecnico') hc_html($titolo, hc_riquadro($titolo, '<p>Più siti li chiede il tecnico che segue i tuoi siti: il tuo account è da cliente, in sola lettura.</p><p><a href="/hubble/">&larr; Torna ai siti</a></p>'), 403);
    $lim = hc_limite($a);
    // 2.46.0: nei 30 giorni prima della scadenza dell'ampliamento la richiesta è un rinnovo (anche con il numero di siti di adesso).
    $sc = hc_scadenza_stato($a);
    $rinnovo = $sc !== null && $sc['rinnovabile'];
    if ($rinnovo) $titolo = 'Chiedi il rinnovo dei tuoi siti';
    $intro = '<p>Il tuo account collega fino a <b>' . $lim . ' siti</b>' . ($lim <= HC_SITI_GRATIS ? ', gratis' : ($sc ? ' fino al ' . h(hc_data_it($sc['data'])) : '')) . '; adesso ne hai ' . hc_conta_siti((int)$a['id']) . '. Scrivici quanti ne servono: ti rispondiamo per email a <b>' . h((string)$a['email']) . '</b>.</p>'
        . ($rinnovo ? '<p class="hc-avviso" id="hc-rinnovo-info"><span class="hc-segno" aria-hidden="true">!</span> Il tuo ampliamento scade il ' . h(hc_data_it($sc['data'])) . ': questa è una richiesta di rinnovo. Puoi chiedere lo stesso numero di siti di adesso, oppure di più.</p>' : '');
    $intro .= hc_lic_azioni_piu_siti($a); // 2.71.0: "Acquista siti in più" e "Chiedi una prova" accanto alla richiesta
    $ap = hc_richiesta_aperta((int)$a['id']);
    if ($ap && !$post) {
        hc_html($titolo, hc_riquadro($titolo, $intro . '<p class="hc-avviso" role="status"><span class="hc-segno" aria-hidden="true">!</span> La tua richiesta di ' . (int)$ap['quanti'] . ' siti è arrivata il ' . h(hc_data($ap['creata'], false)) . ': ti rispondiamo per email.</p><p><a href="/hubble/">&larr; Torna ai tuoi siti</a></p>', hc_messaggio($q)));
    }
    $pre = (string)($q['quanti'] ?? '');
    $v = ['quanti' => preg_match('/^\d{1,3}$/', $pre) && (int)$pre >= HC_RICHIESTA_MIN && (int)$pre <= HC_RICHIESTA_MAX ? $pre : '', 'tipo' => '', 'messaggio' => '', 'telefono' => ''];
    $err = '';
    if ($post) {
        $v = ['quanti' => hc_post('quanti', 10), 'tipo' => hc_post('tipo', 20), 'messaggio' => hc_post('messaggio', 4000), 'telefono' => hc_post('telefono', 40)];
        try {
            hc_richiesta_crea($a, $v['quanti'], $v['tipo'], $v['messaggio'], $v['telefono']);
            sito_vai('/hubble/piu-siti/?m=richiesta', 303);
        } catch (RuntimeException $e) { $err = $e->getMessage(); }
        if (hc_richiesta_aperta((int)$a['id'])) hc_html($titolo, hc_riquadro($titolo, $intro . '<p><a href="/hubble/">&larr; Torna ai tuoi siti</a></p>', '', $err), 409);
    }
    $tipi = '';
    foreach (HC_TIPI_RICHIESTA as $k => $t) $tipi .= '<label class="hc-scelta"><input type="radio" name="tipo" value="' . h($k) . '"' . ($v['tipo'] === $k ? ' checked' : '') . ' required> <span>' . h($t) . '</span></label>';
    $html = $intro
        . '<form method="post" action="/hubble/piu-siti/" class="modulo hc-modulo" id="hc-piu">' . hc_csrf_campo() . '<div class="modulo-campi hc-campi">'
        . hc_campo('quanti', 'Quanti siti ti servono in tutto', 'number', $v['quanti'], 'off', 'required min="' . ($rinnovo ? max(HC_RICHIESTA_MIN, $lim) : HC_RICHIESTA_MIN) . '" max="' . HC_RICHIESTA_MAX . '" step="1" inputmode="numeric"', 'Un numero da ' . ($rinnovo ? max(HC_RICHIESTA_MIN, $lim) : HC_RICHIESTA_MIN) . ' a ' . HC_RICHIESTA_MAX . ', contando anche quelli che hai già.')
        . '<fieldset class="hc-tipi"><legend>Per che tipo di lavoro</legend>' . $tipi . '</fieldset>'
        . '<label for="hc-messaggio"><span>Messaggio (facoltativo)</span><textarea id="hc-messaggio" name="messaggio" rows="5" maxlength="' . HC_RICHIESTA_TESTO . '" aria-describedby="hc-messaggio-aiuto">' . h($v['messaggio']) . '</textarea>'
        . '<small class="hc-aiuto" id="hc-messaggio-aiuto">Al massimo ' . HC_RICHIESTA_TESTO . ' caratteri: per esempio che siti segui e da quando ti servono.</small></label>'
        . hc_campo('telefono', 'Telefono (facoltativo)', 'tel', $v['telefono'], 'tel', 'maxlength="30"', 'Se preferisci essere richiamato.')
        . '</div><p class="hc-aiuto">Nome ed email li prendiamo dal tuo account: ' . h((string)$a['nome']) . ', ' . h((string)$a['email']) . '.</p>'
        . '<p class="hc-azioni"><button class="btn btn-viola" type="submit">' . ($rinnovo ? 'Manda la richiesta di rinnovo' : 'Manda la richiesta') . '</button><a href="/hubble/">Torna ai tuoi siti</a></p></form>';
    hc_html($titolo, hc_riquadro($titolo, $html, $post ? '' : hc_messaggio($q), $err));
}
