<?php
/**
 * 3.0.0: i widget per coinvolgere e navigare (gruppo "Coinvolgere" dell'editor). Manuale tecnico, capitolo dei widget per
 * coinvolgere e navigare.
 *
 *   barra_alto         Barra in alto: striscia sopra l'header con messaggi a rotazione, link, pulsante, chiusura per N giorni, date
 *   menu_grande        Menu grande: le voci del menu di navigazione aprono un pannello largo costruito con l'editor
 *   pannello_laterale  Pannello laterale: un riquadro che entra di lato, contenuto costruito con l'editor, #pannello-<nome>
 *   modulo_passi       Modulo a passi: un form del motore dei form diviso in passi, con la barra e il riepilogo
 *   sondaggio          Sondaggio rapido: una domanda, da 2 a 6 risposte, un voto al giorno per persona, risultati a barre
 *   idee_votate        Idee votate (editor-widget-coinvolgere-b.php)
 *   storie             Storie (editor-widget-coinvolgere-b.php)
 *   video_capitoli     Video con capitoli (editor-widget-coinvolgere-b.php)
 *   raccolta_link      Raccolta link (editor-widget-coinvolgere-b.php)
 *   obiettivo          Obiettivo da raggiungere (editor-widget-coinvolgere-b.php)
 *
 * Il motore (tabelle, firme, impronte, limiti, disegni dell'editor, numeri dell'obiettivo) sta in includes/coinvolgere-motore.php;
 * gli invii arrivano ad api/coinvolgere.php. Classi pubbliche wc-*; fogli e script sito/assets/coinvolgere.css e coinvolgere.js,
 * solo dove c'è un widget. I disegni del Menu grande e del Pannello laterale sono i popup costruiti con l'editor (2.39.0): un
 * popup lasciato spento è un disegno che si usa solo qui.
 */

require_once __DIR__ . '/coinvolgere-motore.php';

const WC_ASSET = ['css' => ['widget.css', 'coinvolgere.css'], 'js' => ['coinvolgere.js']];

// ------------------------------------------------------------
// Pezzi comuni
// ------------------------------------------------------------

function wc_registra(string $tipo, string $etichetta, string $icona, array $controlli, callable $disegna): void {
    editor_registra_widget($tipo, ['etichetta' => $etichetta, 'icona' => icona_svg($icona) ?: $icona, 'gruppo' => 'Coinvolgere', 'controlli' => array_values(array_filter($controlli))], $disegna);
    editor_registra_asset($tipo, WC_ASSET);
}

/** L'id del widget, sicuro per gli attributi. */
function wc_id(array $ctx): string {
    return preg_match('/^[a-z0-9]{1,40}$/', (string)($ctx['id'] ?? '')) ? (string)$ctx['id'] : 'x';
}

/** Il percorso della pagina (solo percorsi interni). */
function wc_percorso(array $ctx): string {
    $p = (string)($ctx['percorso'] ?? '/');
    return preg_match('~^/[a-z0-9/._-]*$~i', $p) && !str_contains($p, '..') ? $p : '/';
}

/** L'esito di un invio senza JavaScript tornato a questa pagina per questo widget: '' se non c'è. */
function wc_esito(array $ctx): string {
    if (!empty($ctx['anteprima']) || ($_GET['w'] ?? '') !== wc_id($ctx)) return '';
    $e = (string)($_GET['wc'] ?? '');
    return preg_match('/^[a-z_]{1,20}$/', $e) ? $e : '';
}

/** Il messaggio di un esito (dopo un invio senza JavaScript). */
function wc_esito_html(string $e): string {
    if ($e === '') return '';
    $testi = ['ok' => 'Fatto, grazie!', 'gia' => 'Hai già votato da questo dispositivo.', 'chiuso' => 'Il sondaggio è chiuso.', 'scelta' => 'Scegli una delle risposte.',
        'troppi' => 'Troppi tentativi da questa connessione: riprova fra un po\'.', 'titolo' => 'Scrivi un titolo di almeno tre lettere.', 'email' => 'L\'indirizzo email non sembra giusto.',
        'privacy' => 'Per lasciare l\'email serve la spunta sul trattamento dei dati.'];
    $ok = in_array($e, ['ok', 'gia'], true);
    return '<p class="' . ($ok ? 'wc-ok' : 'modulo-errore') . '" role="' . ($ok ? 'status' : 'alert') . '">' . h($testi[$e] ?? 'Invio non valido: ricarica la pagina e riprova.') . '</p>';
}

/** Un nodo per i dati per Google, nel grafo della pagina (sito_jsonld_unisci). */
function wc_jsonld(array $nodo): string {
    return '<script type="application/ld+json" data-pl-grafo>' . json_encode(['@context' => 'https://schema.org'] + $nodo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
}

/** Lo script in linea (con il nonce della CSP). */
function wc_script_linea(string $js): string {
    return '<script' . (function_exists('sicurezza_nonce_attr') ? sicurezza_nonce_attr() : '') . '>' . str_replace('</', '<\\/', $js) . '</script>';
}

/** I controlli di stile comuni: colori, titolo, testo, pulsante, riquadro. */
function wc_stile(string $box = ' .wc-box', bool $titolo = true): array {
    return array_merge([
        ewx_col('accento', 'Colore principale (barre, scelte, pulsante)', '--wc-acc', 'Colori'),
        ewx_col('testo_colore', 'Colore del testo', '--wc-txt', 'Colori'),
        ewx_col('tenue_colore', 'Colore dei testi secondari', '--wc-txt2', 'Colori'),
    ], $titolo ? [
        ewx_col('titolo_colore', 'Colore', '--wc-tc', 'Titolo'),
        ewx_tip('titolo_tipografia', 'Tipografia', ' .wc-titolo', 'Titolo'),
        ewx_tip('testo_tipografia', 'Tipografia', ' .wc-intro', 'Testo'),
    ] : [], [
        ewx_tip('pulsante_tipografia', 'Tipografia', ' .wc-btn', 'Pulsante'),
        ewx_col('pulsante_colore', 'Colore del testo', '--wc-btc', 'Pulsante'),
        ewx_col('pulsante_sfondo', 'Sfondo', '--wc-bbg', 'Pulsante'),
        ex('pulsante_bordo', 'bordo', 'Bordo e angoli', [], 'stile', ['selettore' => ' .wc-btn', 'sezione' => 'Pulsante']),
    ], ewx_riquadro_stile($box));
}

/** Titolo e testo sopra. */
function wc_testa(array $v, string $id, string $livello = 'h2'): string {
    $t = trim((string)($v['titolo'] ?? ''));
    $i = trim((string)($v['intro'] ?? ''));
    $l = in_array($v['livello'] ?? $livello, ['h2', 'h3', 'h4', 'p'], true) ? ($v['livello'] ?? $livello) : $livello;
    return ($t !== '' ? '<' . $l . ' class="wc-titolo" id="wc-t-' . $id . '">' . editor_evidenza($t) . '</' . $l . '>' : '')
        . ($i !== '' ? '<p class="wc-intro">' . nl2br(h($i), false) . '</p>' : '');
}

function wc_livello(string $pred = 'h2'): array {
    return ec('livello', 'scelta', 'Livello del titolo', 'auto', 'contenuto', ['auto_tag' => $pred, 'opzioni' => ['auto' => 'Automatico (consigliato)', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => 'Nessun livello'], 'sezione' => 'Testi']);
}

/** Apertura di un form verso api/coinvolgere.php con la configurazione firmata. */
function wc_form_apri(string $azione, array $ctx, array $firmata, string $classe = '', string $extra = ''): string {
    return '<form class="wc-form ' . $classe . '" method="post" action="' . h(cms_base() . '/api/coinvolgere.php') . '"' . $extra . '>'
        . '<input type="hidden" name="azione" value="' . h($azione) . '"><input type="hidden" name="pagina" value="' . h(wc_percorso($ctx)) . '"><input type="hidden" name="w" value="' . wc_id($ctx) . '">'
        . '<input type="hidden" name="wc_cfg" value="' . h($firmata[0]) . '"><input type="hidden" name="wc_firma" value="' . h($firmata[1]) . '">';
}

function wc_esca(): string {
    return '<div class="esca" aria-hidden="true"><label>Sito web <input name="sito_web" tabindex="-1" autocomplete="off"></label></div>';
}

/** Un'ora scritta a mano in secondi: "90", "1:30", "1:02:03". -1 se non va. */
function wc_secondi(string $s): int {
    $s = trim($s);
    if ($s === '') return -1;
    if (ctype_digit($s)) return min(86400, (int)$s);
    if (!preg_match('/^(?:(\d{1,2}):)?(\d{1,3}):(\d{2})$/', $s, $m)) return -1;
    return min(86400, (int)$m[1] * 3600 + (int)$m[2] * 60 + (int)$m[3]);
}

function wc_ora_testo(int $s): string {
    return $s >= 3600 ? sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60) : sprintf('%d:%02d', intdiv($s, 60), $s % 60);
}

const WC_DATA_AIUTO = 'Formato: 2026-12-31 oppure 2026-12-31 18:00. Vuoto: nessun limite.';

// ------------------------------------------------------------
// 1. Barra in alto
// ------------------------------------------------------------

wc_registra('barra_alto', 'Barra in alto', 'megafono', [
    ec('messaggi', 'ripetitore', 'Messaggi', [
        ['testo' => 'Spedizione gratuita sopra i 50 euro', 'link_testo' => 'Scopri come', 'link' => '/contatti/'],
        ['testo' => 'Nuovi orari: aperti anche la domenica mattina', 'link_testo' => '', 'link' => ''],
    ], 'contenuto', ['sezione' => 'Messaggi', 'max_voci' => 6, 'titolo_voce' => 'testo', 'campi' => [
        ec('testo', 'testo', 'Testo', 'Un messaggio breve'),
        ec('link_testo', 'testo', 'Testo del link (facoltativo)', ''),
        ec('link', 'testo', 'Indirizzo del link', '', 'contenuto', ['aiuto' => 'Una pagina del sito (/contatti/) o un indirizzo intero (https://...).']),
    ], 'aiuto' => 'Con più messaggi la barra li fa girare. Con "meno movimento" attivo nel dispositivo restano fermi.']),
    ec('secondi', 'numero', 'Secondi per ogni messaggio (0 = fermi)', 6, 'contenuto', ['sezione' => 'Messaggi', 'min' => 0, 'max' => 60]),
    ex('icona', 'icona', 'Icona davanti al testo', '', 'contenuto', ['sezione' => 'Messaggi']),
    ec('pulsante', 'testo', 'Testo del pulsante (facoltativo)', '', 'contenuto', ['sezione' => 'Pulsante']),
    ec('pulsante_link', 'link', 'Link del pulsante', ['url' => '', 'nuova' => false], 'contenuto', ['sezione' => 'Pulsante']),
    ec('chiudibile', 'interruttore', 'Si può chiudere', true, 'contenuto', ['sezione' => 'Chiusura']),
    ec('giorni', 'numero', 'Dopo la chiusura resta nascosta per (giorni)', 7, 'contenuto', ['sezione' => 'Chiusura', 'min' => 0, 'max' => 365, 'condizione' => ['chiudibile' => true],
        'aiuto' => 'Lo ricorda il browser di chi visita. 0: torna alla prossima visita. Se cambi i messaggi, la barra torna a tutti.']),
    ec('inizio', 'testo', 'Si vede dal', '', 'contenuto', ['sezione' => 'Date', 'aiuto' => WC_DATA_AIUTO]),
    ec('fine', 'testo', 'Si vede fino al', '', 'contenuto', ['sezione' => 'Date', 'aiuto' => WC_DATA_AIUTO]),
    ec('fissa', 'interruttore', 'Resta in cima mentre si scorre', false, 'contenuto', ['sezione' => 'Disposizione']),
    ec('allineamento', 'scelta', 'Allineamento', 'center', 'contenuto', ['sezione' => 'Disposizione', 'opzioni' => ['left' => 'Sinistra', 'center' => 'Centro', 'right' => 'Destra']]),
    ec('etichetta', 'testo', 'Nome per i lettori di schermo', 'Avviso', 'contenuto', ['sezione' => 'Disposizione']),
    ewx_col('sfondo', 'Sfondo della barra', '--wc-bar-bg', 'Barra'),
    ewx_col('colore', 'Colore del testo', '--wc-bar-fg', 'Barra'),
    ewx_col('link_colore', 'Colore dei link', '--wc-bar-a', 'Barra'),
    ewx_tip('barra_tipografia', 'Tipografia', ' .wc-bm', 'Barra'),
    ex('barra_padding', 'dimensioni', 'Spazio interno', [], 'stile', ['selettore' => ' .wc-barra-dentro', 'sezione' => 'Barra', 'proprieta' => 'padding', 'responsive' => true]),
    ewx_tip('pulsante_tipografia', 'Tipografia', ' .wc-btn', 'Pulsante'),
    ewx_col('pulsante_colore', 'Colore del testo', '--wc-btc', 'Pulsante'),
    ewx_col('pulsante_sfondo', 'Sfondo', '--wc-bbg', 'Pulsante'),
], function (array $v, array $ctx): string {
    $id = wc_id($ctx);
    $ant = !empty($ctx['anteprima']);
    $msg = [];
    foreach (array_slice((array)$v['messaggi'], 0, 6) as $m) {
        $t = trim((string)($m['testo'] ?? ''));
        if ($t === '') continue;
        $u = editor_link_sicuro((string)($m['link'] ?? ''));
        $lt = trim((string)($m['link_testo'] ?? ''));
        $msg[] = [$t, $u, $lt];
    }
    if (!$msg) return $ant ? ewx_vuoto('Scrivi almeno un messaggio nella scheda Contenuto') : '';
    // Le date: fuori dalla finestra sul sito non esce niente (e la pagina in memoria scade al prossimo cambio).
    $da = wc_data((string)$v['inizio']); $a = wc_data((string)$v['fine'], true);
    $ora = time();
    $fuori = ($da > 0 && $ora < $da) || ($a > 0 && $ora > $a);
    if (function_exists('pp_scade')) { if ($da > $ora) pp_scade($da); if ($a > $ora) pp_scade($a + 1); }
    if ($fuori && !$ant) return '';
    $icona = trim((string)$v['icona']) !== '' ? icona_svg((string)$v['icona'], 'wc-bm-ic') : '';
    $righe = '';
    foreach ($msg as $i => [$t, $u, $lt]) {
        $link = $u !== '' ? ' <a href="' . h($u) . '">' . h($lt !== '' ? $lt : 'Scopri di più') . '</a>' : '';
        $righe .= '<p class="wc-bm' . ($i === 0 ? ' wc-bm-su' : '') . '"' . ($i > 0 ? ' aria-hidden="true"' : '') . '>' . $icona . '<span>' . h($t) . $link . '</span></p>';
    }
    $giro = count($msg) > 1 && (int)$v['secondi'] > 0;
    $pl = editor_link_sicuro((string)($v['pulsante_link']['url'] ?? ''));
    $btn = trim((string)$v['pulsante']) !== '' && $pl !== '' ? '<a class="wc-btn wc-barra-btn" href="' . h($pl) . '"' . editor_attr_link($v['pulsante_link']) . '>' . h($v['pulsante']) . '</a>' : '';
    // La chiave della memoria cambia con i messaggi: messaggi nuovi, la barra torna a chi l'aveva chiusa.
    $chiave = substr(md5($id . '|' . json_encode($msg)), 0, 12);
    $giorni = max(0, min(365, (int)$v['giorni']));
    $al = in_array($v['allineamento'], ['left', 'center', 'right'], true) ? $v['allineamento'] : 'center';
    $html = '<div class="wc-barra wc-al-' . $al . (!empty($v['fissa']) && !$ant ? ' wc-barra-fissa' : '') . '" id="wc-' . $id . '" role="region" aria-label="' . h(trim((string)$v['etichetta']) ?: 'Avviso') . '"'
        . ' data-wc-barra="' . $chiave . '" data-giorni="' . $giorni . '" data-secondi="' . ($giro ? max(2, (int)$v['secondi']) : 0) . '">'
        . '<div class="wc-barra-dentro"><div class="wc-bm-elenco">' . $righe . '</div>'
        . ($giro ? '<button type="button" class="wc-barra-ctl" data-wc-pausa aria-pressed="false" hidden><span class="wc-sr">Ferma i messaggi</span><svg class="ico" viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg></button>' : '')
        . $btn
        . (!empty($v['chiudibile']) ? '<button type="button" class="wc-barra-chiudi" data-wc-chiudi aria-label="Chiudi l\'avviso">' . icona_svg('croce') . '</button>' : '')
        . '</div></div>';
    if ($fuori) $html .= '<p class="ed-vuoto">Fuori dalle date scelte: adesso sul sito la barra non si vede.</p>';
    // Niente spostamenti dopo il caricamento: chi l'ha chiusa non la vede neanche per un attimo (lo script gira subito, prima
    // che la pagina si disegni). Senza memoria del browser la barra resta.
    if (!empty($v['chiudibile']) && !$ant) {
        $html .= wc_script_linea('(function(){try{var e=document.getElementById("wc-' . $id . '"),k="wc-barra-' . $chiave . '",v=localStorage.getItem(k)||sessionStorage.getItem(k);if(e&&v&&(v==="s"||+v>Date.now())){var w=e.closest(".ed-widget")||e;w.style.display="none";w.setAttribute("data-wc-chiusa","1")}}catch(x){}})();');
    }
    return $html;
});

// ------------------------------------------------------------
// 2. Menu grande
// ------------------------------------------------------------

/** Le scelte della tendina Menu: quelle del widget Menu di navigazione, se c'è. */
function wc_menu_opzioni(): array {
    if (function_exists('tema_menu_opzioni')) return tema_menu_opzioni();
    $o = ['' => 'Scegli un menu'];
    try { if (function_exists('menu_opzioni')) foreach (menu_opzioni() as $id => $nome) $o[$id] = $nome; } catch (Throwable $e) { /* senza database */ }
    return $o;
}

wc_registra('menu_grande', 'Menu grande', 'griglia', [
    ec('menu', 'scelta', 'Menu', '', 'contenuto', ['sezione' => 'Menu', 'opzioni' => wc_menu_opzioni(), 'accetta' => '/^(\d{1,9}|posizione:[a-z0-9_-]{1,40})$/',
        'aiuto' => 'I menu si creano nel pannello, Editor > Menu di navigazione. Le sottovoci normali escono in una tendina come sempre.']),
    ec('pannelli', 'ripetitore', 'Voci con il pannello grande', [
        ['voce' => 'Servizi', 'disegno' => '', 'larghezza' => 'contenuta'],
    ], 'contenuto', ['sezione' => 'Pannelli', 'max_voci' => 8, 'titolo_voce' => 'voce', 'campi' => [
        ec('voce', 'testo', 'Nome della voce del menu (come è scritto nel menu)', 'Servizi'),
        ec('disegno', 'scelta', 'Contenuto del pannello', '', 'contenuto', ['opzioni' => wc_disegni_opzioni(), 'accetta' => '/^\d{1,9}$/',
            'aiuto' => 'Il contenuto si costruisce con l\'editor in Popup: crea un popup, scegli "Costruito con l\'editor visuale", lascialo spento e pubblica il disegno.']),
        ec('larghezza', 'scelta', 'Larghezza del pannello', 'contenuta', 'contenuto', ['opzioni' => ['contenuta' => 'Come il contenuto del sito', 'piena' => 'Tutta la larghezza dello schermo']]),
    ]]),
    ec('passaggio', 'interruttore', 'Si apre anche al passaggio del mouse', true, 'contenuto', ['sezione' => 'Comportamento', 'aiuto' => 'Si apre sempre anche al clic e da tastiera (Invio, frecce, Esc).']),
    ec('collasso', 'numero', 'Sotto questa larghezza (px) diventa il menu del telefono', 960, 'contenuto', ['sezione' => 'Comportamento', 'min' => 0, 'max' => 2000]),
    ec('hamburger_testo', 'testo', 'Testo del pulsante del telefono', 'Menu', 'contenuto', ['sezione' => 'Comportamento']),
    ec('etichetta', 'testo', 'Nome per i lettori di schermo', 'Principale', 'contenuto', ['sezione' => 'Comportamento']),
    ewx_tip('voce_tipografia', 'Tipografia', ' .wc-mm-lista>li>a,.wc-mm-lista>li>.wc-mm-apri', 'Voci'),
    ewx_col('voce_colore', 'Colore', '--wc-mm-c', 'Voci'),
    ewx_col('voce_attiva', 'Colore al passaggio e della voce aperta', '--wc-mm-a', 'Voci'),
    ewx_var('voci_spazio', 'Spazio tra le voci', '--wc-mm-gap', 'Voci'),
    ewx_col('pannello_sfondo', 'Sfondo', '--wc-mm-bg', 'Pannello'),
    ex('pannello_bordo', 'bordo', 'Bordo', [], 'stile', ['selettore' => ' .wc-mm-pannello', 'sezione' => 'Pannello']),
    ex('pannello_ombra', 'ombra', 'Ombra', [], 'stile', ['selettore' => ' .wc-mm-pannello', 'sezione' => 'Pannello']),
    ex('pannello_padding', 'dimensioni', 'Spazio interno', [], 'stile', ['selettore' => ' .wc-mm-pannello', 'sezione' => 'Pannello', 'proprieta' => 'padding', 'responsive' => true]),
], function (array $v, array $ctx): string {
    $id = wc_id($ctx);
    $ant = !empty($ctx['anteprima']);
    $menu = null;
    try {
        if (str_starts_with((string)$v['menu'], 'posizione:') && function_exists('menu_per_posizione')) $menu = menu_per_posizione(substr((string)$v['menu'], 10));
        elseif ($v['menu'] !== '' && function_exists('menu_leggi')) $menu = menu_leggi((int)$v['menu']);
    } catch (Throwable $e) { $menu = null; }
    if (!$menu) return $ant ? ewx_vuoto('Scegli un menu nella scheda Contenuto (i menu si creano in Editor > Menu di navigazione)') : '';
    $voci = menu_voci_risolte($menu);
    $pannelli = [];
    foreach ((array)$v['pannelli'] as $p) {
        $n = mb_strtolower(trim((string)($p['voce'] ?? '')));
        if ($n !== '') $pannelli[$n] = $p;
    }
    $attivo = function_exists('tema_attivo') ? tema_attivo() : '';
    $stili = ''; $avvisi = '';
    $lista = '';
    foreach ($voci as $i => $x) {
        $url = $x['url'] !== '' ? $x['url'] : '#';
        $qui = $attivo !== '' && $url === $attivo;
        $et = (string)$x['etichetta'];
        $p = $pannelli[mb_strtolower(trim($et))] ?? null;
        $d = $p ? wc_disegno($p['disegno'] ?? '', wc_percorso($ctx), $ant) : null;
        if ($p && !$d && $ant) $avvisi .= '<p class="ed-vuoto">La voce «' . h($et) . '» non ha ancora un contenuto pubblicato: scegli un disegno (Popup costruito con l\'editor) e pubblicalo.</p>';
        $figli = $x['figli'] ?? [];
        $pid = 'wc-mm-' . $id . '-' . $i;
        $link = '<a href="' . h($url) . '"' . ($qui ? ' aria-current="page"' : '') . ($x['nuova'] ? ' target="_blank" rel="noopener"' : '') . '>' . h($et) . ($x['nuova'] ? '<span class="pl-nascosto-vista"> (si apre in una nuova scheda)</span>' : '') . '</a>';
        if ($d) {
            [$html, $css] = $d;
            if ($css !== '') $stili .= $css;
            $lista .= '<li class="wc-mm-voce wc-mm-con' . ($qui ? ' wc-mm-qui' : '') . '">' . $link
                . '<button type="button" class="wc-mm-apri" aria-expanded="false" aria-controls="' . $pid . '"><span class="wc-sr">Apri il pannello ' . h($et) . '</span>' . icona_svg('chevron-giu') . '</button>'
                . '<div class="wc-mm-pannello wc-mm-l-' . (($p['larghezza'] ?? '') === 'piena' ? 'piena' : 'contenuta') . '" id="' . $pid . '" role="region" aria-label="' . h($et) . '"><div class="wc-mm-disegno ed-modello">' . $html . '</div></div></li>';
        } elseif ($figli) {
            $lista .= '<li class="wc-mm-voce wc-mm-con wc-mm-tendina' . ($qui ? ' wc-mm-qui' : '') . '">' . $link
                . '<button type="button" class="wc-mm-apri" aria-expanded="false" aria-controls="' . $pid . '"><span class="wc-sr">Apri le voci di ' . h($et) . '</span>' . icona_svg('chevron-giu') . '</button>'
                . '<div class="wc-mm-pannello wc-mm-sotto" id="' . $pid . '"><ul>' . implode('', array_map(fn($f) => '<li><a href="' . h($f['url'] !== '' ? $f['url'] : '#') . '"' . ($f['nuova'] ? ' target="_blank" rel="noopener"' : '') . '>' . h($f['etichetta']) . ($f['nuova'] ? '<span class="pl-nascosto-vista"> (si apre in una nuova scheda)</span>' : '') . '</a></li>', $figli)) . '</ul></div></li>';
        } else {
            $lista .= '<li class="wc-mm-voce' . ($qui ? ' wc-mm-qui' : '') . '">' . $link . '</li>';
        }
    }
    $px = max(0, min(2000, (int)$v['collasso']));
    $aria = trim((string)$v['etichetta']) !== '' ? $v['etichetta'] : $menu['nome'];
    // Una regola per il telefono con la soglia scelta (come il widget Menu di navigazione): sotto, la lista diventa una colonna.
    $sel = '.ed-' . $id;
    $media = $px > 0 ? '<style>@media (max-width:' . $px . 'px){' . $sel . ' .wc-mm{--wc-mm-tel:1}' . $sel . ' .wc-mm-tel{display:inline-flex}' . $sel . ' .wc-mm.wc-vivo:not(.wc-mm-aperto) .wc-mm-lista{display:none}'
        . $sel . ' .wc-mm-lista{flex-direction:column;align-items:stretch}' . $sel . ' .wc-mm-pannello{position:static;transform:none;width:auto;max-width:none;box-shadow:none;margin:4px 0 8px}'
        . $sel . ' .wc-mm:not(.wc-vivo) .wc-mm-pannello{display:block}}</style>' : '';
    return ($stili !== '' ? '<style>' . str_replace('</', '<\\/', $stili) . '</style>' : '') . $media
        . '<nav class="wc-mm' . (!empty($v['passaggio']) ? ' wc-mm-passa' : '') . '" aria-label="' . h($aria) . '" data-wc-mm data-soglia="' . $px . '">'
        . '<button type="button" class="wc-mm-tel" aria-expanded="false" aria-controls="wc-mm-l-' . $id . '">' . icona_svg('menu') . '<span>' . h(trim((string)$v['hamburger_testo']) ?: 'Menu') . '</span></button>'
        . '<ul class="wc-mm-lista" id="wc-mm-l-' . $id . '">' . $lista . '</ul></nav>' . $avvisi;
});

// ------------------------------------------------------------
// 3. Pannello laterale
// ------------------------------------------------------------

/** Il nome del pannello per l'indirizzo #pannello-<nome>: minuscole, numeri e trattini. */
function wc_nome_pannello(string $s): string {
    $s = function_exists('cms_ascii') ? cms_ascii($s) : $s;
    $s = trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-');
    return substr($s, 0, 40) ?: 'info';
}

wc_registra('pannello_laterale', 'Pannello laterale', 'livelli', [
    ec('nome', 'testo', 'Nome del pannello', 'contatti', 'contenuto', ['sezione' => 'Pannello',
        'aiuto' => 'Ogni link a #pannello-<nome> (per esempio #pannello-contatti in un pulsante o nel menu) apre questo pannello.']),
    ec('disegno', 'scelta', 'Contenuto', '', 'contenuto', ['sezione' => 'Pannello', 'opzioni' => wc_disegni_opzioni(), 'accetta' => '/^\d{1,9}$/',
        'aiuto' => 'Il contenuto si costruisce con l\'editor in Popup: crea un popup, scegli "Costruito con l\'editor visuale", lascialo spento e pubblica il disegno.']),
    ec('titolo', 'testo', 'Nome della finestra (per i lettori di schermo)', 'Informazioni', 'contenuto', ['sezione' => 'Pannello', 'aiuto' => 'Si usa se il disegno non ha un titolo suo.']),
    ec('lato', 'scelta', 'Entra da', 'destra', 'contenuto', ['sezione' => 'Pannello', 'opzioni' => ['destra' => 'Destra', 'sinistra' => 'Sinistra']]),
    ec('velo', 'interruttore', 'Vela la pagina dietro', true, 'contenuto', ['sezione' => 'Pannello']),
    ec('mostra_pulsante', 'interruttore', 'Mostra un pulsante qui', true, 'contenuto', ['sezione' => 'Pulsante', 'aiuto' => 'Spento: il pannello si apre solo dai link #pannello-<nome>.']),
    ec('pulsante', 'testo', 'Testo del pulsante', 'Scrivici', 'contenuto', ['sezione' => 'Pulsante', 'condizione' => ['mostra_pulsante' => true]]),
    ex('icona', 'icona', 'Icona del pulsante', 'messaggio', 'contenuto', ['sezione' => 'Pulsante', 'condizione' => ['mostra_pulsante' => true]]),
    ewx_var('larghezza', 'Larghezza del pannello', '--wc-pl-w', 'Finestra', ['d' => ['v' => 420, 'u' => 'px']]),
    ewx_col('finestra_sfondo', 'Sfondo', '--wc-pl-bg', 'Finestra'),
    ewx_col('velo_colore', 'Colore del velo', '--wc-pl-velo', 'Finestra'),
    ewx_tip('pulsante_tipografia', 'Tipografia', ' .wc-btn', 'Pulsante'),
    ewx_col('pulsante_colore', 'Colore del testo', '--wc-btc', 'Pulsante'),
    ewx_col('pulsante_sfondo', 'Sfondo', '--wc-bbg', 'Pulsante'),
    ex('pulsante_bordo', 'bordo', 'Bordo e angoli', [], 'stile', ['selettore' => ' .wc-btn', 'sezione' => 'Pulsante']),
], function (array $v, array $ctx): string {
    $id = wc_id($ctx);
    $ant = !empty($ctx['anteprima']);
    $nome = wc_nome_pannello((string)$v['nome']);
    $pid = 'pannello-' . $nome;
    $d = wc_disegno($v['disegno'], wc_percorso($ctx), $ant);
    $btn = !empty($v['mostra_pulsante']) ? '<a class="wc-btn wc-pl-apri" href="#' . $pid . '" aria-haspopup="dialog" aria-controls="' . $pid . '">' . (trim((string)$v['icona']) !== '' ? icona_svg((string)$v['icona']) : '') . '<span>' . h(trim((string)$v['pulsante']) ?: 'Apri') . '</span></a>' : '';
    if (!$d) return $ant ? $btn . ewx_vuoto('Scegli il contenuto del pannello: un popup costruito con l\'editor, con il disegno pubblicato (Popup > Nuovo popup > Costruito con l\'editor visuale)') : $btn;
    [$html, $css] = $d;
    // Il nome della finestra dal primo titolo del disegno (con il suo id, o con uno nuovo), altrimenti dal campo.
    $etichetta = ' aria-label="' . h(trim((string)$v['titolo']) ?: 'Informazioni') . '"';
    if (preg_match('~<h([1-6])\b([^>]*)>~i', $html, $t, PREG_OFFSET_CAPTURE)) {
        if (preg_match('~\sid="([^"]+)"~', $t[2][0], $m)) $tid = $m[1];
        else { $tid = 'wc-pl-t-' . $id; $html = substr_replace($html, '<h' . $t[1][0] . ' id="' . $tid . '"' . $t[2][0] . '>', $t[0][1], strlen($t[0][0])); }
        $etichetta = ' aria-labelledby="' . h($tid) . '"';
    }
    $lato = ($v['lato'] ?? '') === 'sinistra' ? 'sinistra' : 'destra';
    $stile = $css !== '' ? '<style>' . str_replace('</', '<\\/', $css) . '</style>' : '';
    // Senza JavaScript il pannello si apre con :target (il link #pannello-<nome>) e si chiude con il link "Chiudi" (#).
    return $stile . $btn
        . '<div class="wc-pl wc-pl-' . $lato . (empty($v['velo']) ? ' wc-pl-senza-velo' : '') . ($ant ? ' wc-pl-tela' : '') . '" id="' . $pid . '" data-wc-pl>'
        . ($ant ? '<p class="wc-pl-nota">Anteprima del pannello: sul sito entra da ' . $lato . ' quando si clicca il pulsante o un link a #' . h($pid) . '.</p>' : '')
        . '<a class="wc-pl-velo" href="#" tabindex="-1" aria-hidden="true"></a>'
        . '<div class="wc-pl-finestra" role="dialog" aria-modal="true"' . $etichetta . ' tabindex="-1">'
        . '<a class="wc-pl-chiudi" href="#" role="button" aria-label="Chiudi il pannello">' . icona_svg('croce') . '</a>'
        . '<div class="wc-pl-disegno ed-modello">' . $html . '</div></div></div>';
});

// ------------------------------------------------------------
// 4. Modulo a passi
// ------------------------------------------------------------

wc_registra('modulo_passi', 'Modulo a passi', 'scalini', [
    ec('form', 'scelta', 'Form', '', 'contenuto', ['sezione' => 'Form', 'opzioni' => wc_form_opzioni(), 'accetta' => '/^\d{1,9}$/',
        'aiuto' => 'I form si creano nel pannello, Newsletter e form > Form. Gli invii arrivano dove arrivano sempre (Invii dei form, email di avviso).']),
    ec('passi', 'ripetitore', 'Passi', [
        ['titolo' => 'Chi sei', 'campi' => 2],
        ['titolo' => 'Cosa ti serve', 'campi' => 2],
    ], 'contenuto', ['sezione' => 'Passi', 'max_voci' => 8, 'titolo_voce' => 'titolo', 'campi' => [
        ec('titolo', 'testo', 'Titolo del passo', 'Passo'),
        ec('campi', 'numero', 'Quanti campi del form in questo passo', 2, 'contenuto', ['min' => 1, 'max' => 30]),
    ], 'aiuto' => 'I campi si prendono in ordine: il primo passo prende i primi, il secondo i successivi. I campi che avanzano vanno nell\'ultimo passo. Alla fine c\'è sempre il passo con il riepilogo, la privacy e l\'invio.']),
    ec('riepilogo', 'interruttore', 'Mostra il riepilogo prima dell\'invio', true, 'contenuto', ['sezione' => 'Passi']),
    ec('titolo_fine', 'testo', 'Titolo dell\'ultimo passo', 'Controlla e invia', 'contenuto', ['sezione' => 'Passi']),
    ec('avanti', 'testo', 'Testo del pulsante Avanti', 'Avanti', 'contenuto', ['sezione' => 'Pulsanti']),
    ec('indietro', 'testo', 'Testo del pulsante Indietro', 'Indietro', 'contenuto', ['sezione' => 'Pulsanti']),
    ewx_col('accento', 'Colore della barra e del passo attuale', '--wc-acc', 'Barra'),
    ewx_col('barra_sfondo', 'Sfondo della barra', '--wc-mp-bg', 'Barra'),
    ewx_tip('passi_tipografia', 'Tipografia dei nomi dei passi', ' .wc-mp-nomi', 'Barra'),
    ewx_tip('pulsante_tipografia', 'Tipografia', ' .wc-mp-nav .btn', 'Pulsanti'),
], function (array $v, array $ctx): string {
    $ant = !empty($ctx['anteprima']);
    $fid = (int)$v['form'];
    if ($fid <= 0) return $ant ? ewx_vuoto('Scegli un form nella scheda Contenuto (i form si creano in Newsletter e form > Form)') : '';
    $html = function_exists('vista_modulo') ? vista_modulo('form:' . $fid, wc_percorso($ctx)) : '';
    if ($html === '') return $ant ? ewx_vuoto('Questo form è spento o non esiste più: scegline un altro.') : '';
    $passi = [];
    foreach (array_slice((array)$v['passi'], 0, 8) as $p) $passi[] = ['t' => mb_substr(trim((string)($p['titolo'] ?? '')), 0, 60) ?: 'Passo', 'n' => max(1, min(30, (int)($p['campi'] ?? 1)))];
    if (!$passi) $passi = [['t' => 'Dati', 'n' => 30]];
    $dati = ['passi' => $passi, 'fine' => mb_substr(trim((string)$v['titolo_fine']), 0, 60) ?: 'Controlla e invia', 'riepilogo' => !empty($v['riepilogo']),
        'avanti' => mb_substr(trim((string)$v['avanti']), 0, 30) ?: 'Avanti', 'indietro' => mb_substr(trim((string)$v['indietro']), 0, 30) ?: 'Indietro'];
    // Il form è quello di sempre (stesso HTML, stesso indirizzo, stessi invii): lo script lo divide in passi. Senza JavaScript i campi stanno in una pagina.
    return '<div class="wc-mp" data-wc-passi="' . h((string)json_encode($dati, JSON_UNESCAPED_UNICODE)) . '">' . $html . '</div>';
});

// ------------------------------------------------------------
// 5. Sondaggio rapido
// ------------------------------------------------------------

wc_registra('sondaggio', 'Sondaggio rapido', 'grafico-barre', [
    ec('domanda', 'testo', 'Domanda', 'Quale orario preferisci per i corsi serali?', 'contenuto', ['sezione' => 'Sondaggio']),
    ec('risposte', 'ripetitore', 'Risposte', [['testo' => 'Dalle 18 alle 19'], ['testo' => 'Dalle 19 alle 20'], ['testo' => 'Dalle 20 alle 21']], 'contenuto',
        ['sezione' => 'Sondaggio', 'max_voci' => 6, 'titolo_voce' => 'testo', 'campi' => [ec('testo', 'testo', 'Risposta', 'Una risposta')], 'aiuto' => 'Da due a sei risposte.']),
    ec('mostra', 'scelta', 'I risultati si vedono', 'subito', 'contenuto', ['sezione' => 'Risultati', 'opzioni' => ['subito' => 'Subito dopo il voto', 'chiusura' => 'Solo a sondaggio chiuso']]),
    ec('chiude', 'testo', 'Chiude il', '', 'contenuto', ['sezione' => 'Risultati', 'aiuto' => WC_DATA_AIUTO]),
    ec('pulsante', 'testo', 'Testo del pulsante', 'Vota', 'contenuto', ['sezione' => 'Testi']),
    ec('grazie', 'testo', 'Messaggio dopo il voto (risultati a fine sondaggio)', 'Grazie del voto! I risultati escono quando il sondaggio chiude.', 'contenuto', ['sezione' => 'Testi', 'condizione' => ['mostra' => 'chiusura']]),
    wc_livello('h3'),
    ...wc_stile(),
], function (array $v, array $ctx): string {
    $id = wc_id($ctx);
    $ant = !empty($ctx['anteprima']);
    $domanda = trim((string)$v['domanda']);
    $risposte = [];
    foreach (array_slice((array)$v['risposte'], 0, 6) as $r) { $t = trim((string)($r['testo'] ?? '')); if ($t !== '') $risposte[] = mb_substr($t, 0, 150); }
    if ($domanda === '' || count($risposte) < 2) return $ant ? ewx_vuoto('Scrivi la domanda e almeno due risposte') : '';
    $chiude = wc_data((string)$v['chiude'], true);
    $chiuso = $chiude > 0 && time() > $chiude;
    if (function_exists('pp_scade')) { pp_scade(time() + 300); if ($chiude > time()) pp_scade($chiude + 1); }
    $mostra = ($v['mostra'] ?? '') === 'chiusura' ? 'chiusura' : 'subito';
    $cfg = ['k' => $id, 'q' => mb_substr($domanda, 0, 300), 'r' => $risposte, 'c' => $chiude, 'm' => $mostra];
    $f = wc_firma('sondaggio', $cfg);
    $esito = wc_esito($ctx);
    $voti = $ant ? array_map(fn($i) => [12, 7, 4, 3, 2, 1][$i] ?? 1, array_keys($risposte)) : (function () use ($id, $risposte) { try { return wc_sondaggio_voti($id, count($risposte)); } catch (Throwable $e) { return array_fill(0, count($risposte), 0); } })();
    $tot = array_sum($voti);
    $l = in_array($v['livello'], ['h2', 'h3', 'h4', 'p'], true) ? $v['livello'] : 'h3';
    // I risultati: nella pagina solo se si possono vedere (subito, oppure a sondaggio chiuso). Lo script li mostra dopo il voto.
    $vede = $mostra === 'subito' || $chiuso;
    $barre = '';
    if ($vede) {
        foreach ($risposte as $i => $r) {
            $pc = $tot > 0 ? (int)round($voti[$i] * 100 / $tot) : 0;
            $barre .= '<li class="wc-ris"><span class="wc-ris-testo">' . h($r) . '</span><span class="wc-ris-num"><b>' . $pc . '%</b> <small>(' . $voti[$i] . ($voti[$i] === 1 ? ' voto' : ' voti') . ')</small></span>'
                . '<span class="wc-ris-barra" aria-hidden="true"><span style="width:' . $pc . '%"></span></span></li>';
        }
        $barre = '<div class="wc-risultati"' . ($chiuso || $esito === 'ok' || $esito === 'gia' ? '' : ' hidden') . ' aria-live="polite"><ul class="wc-ris-elenco">' . $barre . '</ul><p class="wc-nota wc-ris-tot">' . $tot . ($tot === 1 ? ' voto' : ' voti') . ($chiuso ? ', sondaggio chiuso' : '') . '</p></div>';
    }
    $quando = $chiude > 0 ? '<p class="wc-nota">' . ($chiuso ? 'Il sondaggio è chiuso.' : 'Si vota fino al ' . h(date('d/m/Y', $chiude)) . ($mostra === 'chiusura' ? ': poi escono i risultati.' : '.')) . '</p>' : '';
    $scelte = '';
    foreach ($risposte as $i => $r) $scelte .= '<label class="wc-scelta"><input type="radio" name="scelta" value="' . $i . '" required><span>' . h($r) . '</span></label>';
    $form = '';
    if (!$chiuso && !in_array($esito, ['ok', 'gia'], true)) {
        $form = wc_form_apri('voto', $ctx, $f, 'wc-sond-form', ' data-wc-sond="' . h($id) . '" data-mostra="' . $mostra . '"' . ($ant ? ' data-wc-anteprima' : ''))
            . '<fieldset><legend class="wc-sr">' . h($domanda) . '</legend><div class="wc-scelte">' . $scelte . '</div></fieldset>' . wc_esca()
            . '<button type="submit" class="wc-btn">' . h(trim((string)$v['pulsante']) ?: 'Vota') . '</button>'
            . '<p class="wc-msg" role="status" aria-live="polite"></p></form>';
    }
    $grazie = $mostra === 'chiusura' && !$chiuso ? '<p class="wc-ok wc-sond-grazie"' . (in_array($esito, ['ok', 'gia'], true) ? '' : ' hidden') . ' role="status">' . h(trim((string)$v['grazie']) ?: 'Grazie del voto!') . '</p>' : '';
    return '<div class="wc-box wc-sond" id="wc-' . $id . '" data-wc-chiave="' . h($id) . '">'
        . '<' . $l . ' class="wc-titolo wc-domanda" id="wc-t-' . $id . '">' . h($domanda) . '</' . $l . '>'
        . ($esito !== '' && !in_array($esito, ['ok', 'gia'], true) ? wc_esito_html($esito) : '')
        . $form . $barre . $grazie . $quando
        . ($ant ? '<p class="ed-vuoto">Nella tela i voti sono d\'esempio: sul sito si vedono quelli veri.</p>' : '') . '</div>';
});

require_once __DIR__ . '/editor-widget-coinvolgere-b.php';
