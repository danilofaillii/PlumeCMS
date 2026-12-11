<?php
/**
 * Hubble, la console (3.4.0): i due modi della console per chi è entrato, "Insieme" e "Sito", scelti da Danilo (variante A con la
 * visione d'insieme di tutti i siti). Manuale tecnico, capitolo 59.
 *
 *   Insieme   /hubble/                 i numeri del parco siti, i sei controlli contati su tutti i siti (una barra per controllo con rossi,
 *                                      gialli e verdi), una tessera per sito con i suoi sei pallini (prima i rossi, poi i gialli), "Da fare
 *                                      adesso" a destra e i grafici di prima piegati in "Andamento" (includes/riepilogo.php)
 *   Sito      /hubble/siti/            a sinistra l'elenco con i pallini, i filtri, la ricerca e le caselle delle azioni di gruppo; a destra
 *             /hubble/sito/<id>/       il lancio in corso, "Collega un sito" e il registro; con un sito scelto la sua scheda: la striscia dei
 *                                      sei semafori grandi, "Cosa fare" sotto il semaforo aperto, le azioni, la cronologia e i dettagli
 *             ?frammento=1             solo la scheda (il passaggio da un sito all'altro senza ricaricare la pagina, hubble.js)
 *             ?apri=<controllo>        il "Cosa fare" di quel semaforo già aperto (senza JavaScript i semafori sono link)
 *             ?c=<controllo>           l'elenco filtrato sui siti con quel controllo rosso o giallo (le barre di Insieme)
 *
 * I sei pallini hanno un ordine fisso (HC_PALLINI) e vengono da hc_problemi(), l'unica fonte dei colori: il livello di un pallino è la
 * voce più grave delle categorie che gli appartengono (HC_PALLINO_DI). hc_semafori() resta per il rapporto del mese e le email.
 * La barra dei comandi (Ctrl+K) legge i siti dell'account dal blocco JSON #hc-comandi-dati (solo i siti che hc_siti_di() dà a chi guarda).
 * Il cliente in sola lettura vede gli stessi due modi senza caselle né azioni; i siti oltre il limite restano nome e indirizzo.
 */

/** 3.4.0: i sei controlli dei pallini, nell'ordine in cui si leggono sempre. */
const HC_PALLINI = ['online' => 'Online', 'certificato' => 'Certificato', 'aggiornamenti' => 'Aggiornamenti', 'sicurezza' => 'Sicurezza', 'spazio' => 'Spazio', 'seo' => 'Motori'];
/** 3.4.0: il pallino di ogni categoria di hc_problemi() che non ne ha uno suo. */
const HC_PALLINO_DI = ['rapporto' => 'online', 'posta' => 'online', 'dominio' => 'certificato', 'copie' => 'sicurezza'];
/** 3.4.0: le parole dei livelli dei pallini, per chi non vede i colori (title e testo nascosto). */
const HC_PALLINO_PAROLA = ['errore' => 'da sistemare', 'attenzione' => 'da guardare', 'ok' => 'a posto', 'neutro' => 'non ancora noto'];

/** Il controllo dell'indirizzo (?c=, ?apri=): solo le chiavi di HC_PALLINI, altrimenti ''. */
function hc_controllo(mixed $c): string {
    return is_string($c) && isset(HC_PALLINI[$c]) ? $c : '';
}

/**
 * I sei pallini di un sito: [chiave => ['nome', 'liv' (errore, attenzione, ok, neutro), 'testo', 'pb' => le voci di hc_problemi()]].
 * Senza voci un pallino è verde se il sito ha dato il dato (rapporto, controllo online, certificato letto, spazio), altrimenti neutro.
 */
function hc_pallini(array $s, ?array $pb = null): array {
    $pb = $pb ?? hc_problemi($s);
    $r = hc_rapporto($s);
    $out = [];
    foreach (HC_PALLINI as $k => $nome) $out[$k] = ['nome' => $nome, 'liv' => '', 'testo' => '', 'pb' => []];
    foreach ($pb as $p) {
        $k = HC_PALLINO_DI[$p['cat']] ?? $p['cat'];
        if (!isset($out[$k])) continue;
        $out[$k]['pb'][] = $p;
    }
    foreach ($out as $k => &$x) {
        if ($x['pb']) {
            $x['liv'] = hc_livello($x['pb']);
            $prima = $x['pb'][0];
            $x['testo'] = $prima['breve'] . (count($x['pb']) > 1 ? ' (+' . (count($x['pb']) - 1) . ')' : '');
            continue;
        }
        switch ($k) {
            case 'online':
                if ($s['online'] === null) { $x['liv'] = 'neutro'; $x['testo'] = 'Non ancora controllato'; }
                else { $x['liv'] = 'ok'; $x['testo'] = 'Online, ' . (int)$s['online_ms'] . ' ms'; }
                break;
            case 'certificato':
                if ($s['cert_controllato'] === null) { $x['liv'] = 'neutro'; $x['testo'] = 'Non ancora controllato'; }
                elseif ($s['cert_scade'] === null) { $x['liv'] = 'neutro'; $x['testo'] = ucfirst((string)$s['cert_motivo'] ?: 'non letto'); }
                else { $x['liv'] = 'ok'; $x['testo'] = 'Scade fra ' . (int)floor((strtotime((string)$s['cert_scade']) - time()) / 86400) . ' giorni'; }
                break;
            case 'aggiornamenti':
                $x['liv'] = $r ? 'ok' : 'neutro';
                $x['testo'] = $r ? 'Aggiornato' . ((string)($r['versione'] ?? '') !== '' ? ' (' . $r['versione'] . ')' : '') : 'In attesa del primo rapporto';
                break;
            case 'sicurezza':
                $x['liv'] = $r ? 'ok' : 'neutro';
                $x['testo'] = $r ? ((int)($r['sicurezza']['accessi_falliti_24h'] ?? 0) . ' accessi sbagliati in 24 ore') : 'In attesa del primo rapporto';
                break;
            case 'spazio':
                $sp = hc_spazio($s);
                if ($sp) { $x['liv'] = 'ok'; $x['testo'] = hc_peso((int)$sp['db_byte'] + array_sum(array_map('intval', (array)$sp['file']))) . ', si libera ' . hc_peso(hc_liberabile($s)); }
                else { $x['liv'] = 'neutro'; $x['testo'] = $r ? 'Il sito non lo dice ancora' : 'In attesa del primo rapporto'; }
                break;
            case 'seo':
                $x['liv'] = $r ? 'ok' : 'neutro';
                $x['testo'] = $r ? 'Tutto leggibile' : 'In attesa del primo rapporto';
                break;
        }
    }
    unset($x);
    return $out;
}

/** La frase di un pallino per chi non vede il colore: "Online: da sistemare, Giù dalle ...". */
function hc_pallino_frase(array $x): string {
    return $x['nome'] . ': ' . (HC_PALLINO_PAROLA[$x['liv']] ?? '') . ($x['testo'] !== '' ? ', ' . $x['testo'] : '');
}

/** I sei pallini in miniatura, nell'ordine fisso: un quadratino colorato con title e la frase nascosta per il lettore di schermo. */
function hc_pallini_html(array $pl): string {
    $h = '<span class="hc-pallini">';
    foreach ($pl as $k => $x) {
        $f = hc_pallino_frase($x);
        $h .= '<i class="hc-pl hc-pl-' . h($x['liv']) . '" data-c="' . h($k) . '" title="' . h($f) . '"></i><span class="sr-solo">' . h($f) . '. </span>';
    }
    return $h . '</span>';
}

/** Il peso di un sito per l'ordine: prima i rossi, poi i gialli, poi i verdi, poi chi aspetta il primo rapporto, ultimi i ridotti. */
function hc_ordine_sito(array $s, ?array $b): array {
    if ($b === null) return [5, 0, 0, mb_strtolower((string)$s['nome'])]; // stessa lunghezza: PHP confronta prima il numero di voci
    $rossi = count(array_filter($b['pb'], fn($p) => $p['liv'] === 'errore'));
    return [['errore' => 0, 'attenzione' => 1, 'ok' => 2, 'attesa' => 3][$b['liv']] ?? 4, -$rossi, -count($b['pb']), mb_strtolower((string)$s['nome'])];
}

/** L'interruttore "Insieme | Sito" e la barra di ricerca dei comandi, nella barra della console. */
function hc_modi_html(): string {
    $qui = rtrim((string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/') . '/';
    $b = cms_sito_base();
    if ($b !== '' && str_starts_with($qui, $b . '/')) $qui = substr($qui, strlen($b));
    $insieme = $qui === '/hubble/';
    $sito = str_starts_with($qui, '/hubble/siti/') || str_starts_with($qui, '/hubble/sito/');
    return '<span class="hc-modi" role="group" aria-label="Modo della console"><a href="/hubble/" id="hc-modo-insieme" data-hc-modo="insieme"' . ($insieme ? ' aria-current="page"' : '') . '>Insieme</a>'
        . '<a href="/hubble/siti/" id="hc-modo-sito" data-hc-modo="sito"' . ($sito ? ' aria-current="page"' : '') . '>Sito</a></span>'
        . '<a class="hc-cerca-comandi" id="hc-apri-comandi" href="/hubble/siti/#hc-q" aria-keyshortcuts="Control+K Meta+K" aria-haspopup="dialog"><span>Cerca un sito o scrivi un comando...</span><kbd>Ctrl K</kbd></a>';
}

/**
 * Il blocco JSON per la barra dei comandi: i siti di chi guarda (mai di altri), con quello che serve alle azioni. Il JSON esce con i
 * caratteri pericolosi già sostituiti (JSON_HEX_*): dentro un <script type="application/json"> non chiude niente.
 */
function hc_comandi_dati(array $a): string {
    $siti = [];
    try {
        foreach (hc_siti_di($a) as $s) {
            $ridotto = hc_sito_ridotto($s);
            $agg = $ridotto ? '' : hc_da_aggiornare($s);
            $siti[] = ['id' => (string)$s['sito_id'], 'nome' => (string)$s['nome'], 'url' => preg_match('~^https?://~i', (string)$s['sito_url']) ? rtrim((string)$s['sito_url'], '/') : '',
                'mio' => $s['ruolo_qui'] === 'proprietario' && !$ridotto && $a['ruolo'] === 'tecnico', 'ridotto' => $ridotto, 'da' => $ridotto ? '' : (string)$s['versione'], 'a' => $agg,
                'fuori' => !$ridotto && hc_finestra_aspetta($s, 'aggiorna')];
        }
    } catch (Throwable $e) { error_log('hubble: comandi: ' . $e->getMessage()); }
    $j = json_encode(['siti' => $siti, 'tecnico' => $a['ruolo'] === 'tecnico'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    return '<script type="application/json" id="hc-comandi-dati">' . $j . '</script>';
}

// ------------------------------------------------------------ Insieme

/** I sei controlli contati su tutti i siti (non ridotti): [chiave => ['nome', 'errore', 'attenzione', 'ok', 'neutro']]. */
function hc_controlli_conta(array $siti): array {
    $c = [];
    foreach (HC_PALLINI as $k => $nome) $c[$k] = ['nome' => $nome, 'errore' => 0, 'attenzione' => 0, 'ok' => 0, 'neutro' => 0];
    foreach ($siti as $s) foreach ($s['pallini'] as $k => $x) $c[$k][$x['liv']]++;
    return $c;
}

/** Le barre dei sei controlli: una riga per controllo, la barra divisa in rossi, gialli, verdi e i numeri in parole; la riga porta al filtro. */
function hc_controlli_html(array $conti, callable $url): string {
    $h = '<ul class="hc-ctrl" id="hc-ctrl">';
    foreach ($conti as $k => $c) {
        $tot = max(1, $c['errore'] + $c['attenzione'] + $c['ok'] + $c['neutro']);
        $parole = $c['errore'] . ' da sistemare, ' . $c['attenzione'] . ' da guardare, ' . $c['ok'] . ' a posto' . ($c['neutro'] ? ', ' . $c['neutro'] . ' non ancora noti' : '');
        $barra = '';
        foreach (['errore', 'attenzione', 'ok', 'neutro'] as $l) if ($c[$l]) $barra .= '<span class="hc-ctrl-' . $l . '" style="width:' . round($c[$l] * 100 / $tot, 2) . '%"></span>';
        $h .= '<li id="hc-ctrl-' . h($k) . '" data-rossi="' . $c['errore'] . '" data-gialli="' . $c['attenzione'] . '" data-verdi="' . $c['ok'] . '"><a href="' . h($url('/hubble/siti/?c=' . $k)) . '">'
            . '<span class="hc-ctrl-nome">' . h($c['nome']) . '</span><span class="hc-ctrl-n" aria-hidden="true"><b class="hc-ctrl-t-errore">' . $c['errore'] . '</b> &middot; <b class="hc-ctrl-t-attenzione">' . $c['attenzione'] . '</b> &middot; <b class="hc-ctrl-t-ok">' . $c['ok'] . '</b>' . ($c['neutro'] ? ' &middot; ' . $c['neutro'] . ' non noti' : '') . '</span>'
            . '<span class="sr-solo">: ' . h($parole) . '. Mostra i siti con ' . h(mb_strtolower($c['nome'])) . ' da sistemare o da guardare.</span>'
            . '<span class="hc-ctrl-barra" aria-hidden="true">' . $barra . '</span></a></li>';
    }
    return $h . '</ul>';
}

/** Le tessere dei siti di Insieme: nome, sei pallini, versione; prima i rossi e i gialli. Il clic apre la scheda del sito. */
function hc_tessere_siti_html(array $siti, int $ridotti): string {
    $h = '<ul class="hc-ts" id="hc-ts">';
    foreach ($siti as $s) {
        $liv = $s['breve']['liv'];
        $h .= '<li class="hc-ts-sito hc-ts-' . h($liv) . '" data-sito="' . h($s['sito_id']) . '"><a href="/hubble/sito/' . h($s['sito_id']) . '/"><span class="hc-ts-nome">' . h((string)$s['nome']) . '</span>'
            . hc_moduli_etichetta((int)($s['breve']['moduli'] ?? 0))
            . hc_pallini_html($s['pallini']) . '<span class="hc-ts-ver">' . ((string)$s['versione'] !== '' ? h((string)$s['versione']) : 'versione non nota') . '</span></a></li>';
    }
    return $h . '</ul>' . ($ridotti ? '<p class="hc-aiuto">E ' . $ridotti . ($ridotti === 1 ? ' sito oltre il limite, che resta' : ' siti oltre il limite, che restano') . ' solo nome e indirizzo in <a href="/hubble/siti/">Sito</a>.</p>' : '');
}

// ------------------------------------------------------------ 3.11.0: i moduli personalizzati dei siti

/**
 * 3.11.0 (richiesta di Danilo: "anche in hubble sia evidenziata la presenza di moduli nel sito"): l'etichetta "Moduli suoi: N" per
 * l'elenco di Sito e le tessere di Insieme. '' senza moduli o per i siti che non lo dicono (sotto la 3.11.0).
 */
function hc_moduli_etichetta(int $n): string {
    if ($n <= 0) return '';
    $n = min($n, 10000);
    return '<span class="hc-etichetta hc-et-moduli" title="' . h($n === 1 ? 'Il sito ha un modulo personalizzato: non si aggiorna da solo, a meno che non lo permetta il suo pannello' : 'Il sito ha ' . $n . ' moduli personalizzati: non si aggiorna da solo, a meno che non lo permetta il suo pannello') . '">Moduli suoi: ' . $n . '</span>';
}

/**
 * 3.11.0: il riquadro "Moduli personalizzati" della scheda del sito: l'elenco (nome leggibile, nome della cartella, versione, acceso o
 * fermo), cosa significa per gli aggiornamenti e cosa fare. Tutto quello che si mostra arriva dal sito: passa da h(). '' senza moduli.
 */
function hc_moduli_riquadro(array $s, bool $prop): string {
    $m = function_exists('hc_moduli') ? hc_moduli($s) : null;
    if (!$m || $m['quanti'] <= 0) return '';
    $n = $m['quanti'];
    $h = '<section class="hc-moduli" id="hc-moduli" aria-labelledby="hc-moduli-t"><h3 class="hc-lab" id="hc-moduli-t">Moduli personalizzati <span class="hc-etichetta hc-et-moduli">' . $n . '</span></h3>'
        . '<p>Questo sito ha ' . ($n === 1 ? 'un modulo personalizzato' : $n . ' moduli personalizzati') . ': codice scritto apposta per lui, che non arriva con plumeCMS e che gli aggiornamenti non toccano.</p>';
    $h .= '<ul class="hc-moduli-elenco" id="hc-moduli-elenco">';
    foreach ($m['elenco'] as $x) {
        $et = (string)($x['etichetta'] ?? ''); $nome = (string)($x['nome'] ?? '');
        $h .= '<li class="hc-modulo' . (!empty($x['fermo']) ? ' hc-modulo-fermo' : '') . '"><b>' . h($et !== '' ? $et : $nome) . '</b>'
            . ($et !== '' && $et !== $nome ? ' <code>' . h($nome) . '</code>' : '')
            . ((string)($x['versione'] ?? '') !== '' ? ' <span class="hc-modulo-ver">versione ' . h((string)$x['versione']) . '</span>' : '')
            . ' <span class="hc-etichetta ' . (!empty($x['fermo']) ? 'hc-et-fermo">Fermo' : 'hc-et-acceso">Acceso') . '</span></li>';
    }
    if ($n > count($m['elenco'])) $h .= '<li class="hc-modulo-altri">E altri ' . ($n - count($m['elenco'])) . ': li vedi tutti nel pannello del sito, in Impostazioni, Moduli personalizzati.</li>';
    $h .= '</ul>';
    if ($m['aggiorna_da_solo']) {
        $h .= '<p class="hc-moduli-stato" id="hc-moduli-stato">Il sito <b>si aggiorna da solo</b> lo stesso: nel suo pannello è accesa la spunta "Aggiorna da solo anche se il sito ha moduli suoi". Dopo ogni aggiornamento conviene controllare che ' . ($n === 1 ? 'il modulo funzioni' : 'i moduli funzionino') . '.</p>';
    } else {
        $h .= '<p class="hc-moduli-stato hc-moduli-fermo" id="hc-moduli-stato">Per via ' . ($n === 1 ? 'del modulo' : 'dei moduli') . ' il sito <b>non si aggiorna da solo</b>: l\'aggiornamento automatico della notte e "Aggiorna ora" non installano le versioni nuove, per non rompere quello che ' . ($n === 1 ? 'il modulo fa' : 'i moduli fanno') . '.</p>'
            . '<p class="hc-moduli-cosa"><b>Cosa fare</b>: quando esce una versione nuova, controlla che ' . ($n === 1 ? 'il modulo la regga' : 'i moduli la reggano') . ' (chiedi a chi ' . ($n === 1 ? 'l\'ha scritto' : 'li ha scritti') . '), poi aggiorna il sito dal suo pannello, in Impostazioni, Aggiornamenti'
            . ($prop ? ', oppure da qui con "Aggiorna comunque"' : '') . '. Se ' . ($n === 1 ? 'il modulo è provato' : 'i moduli sono provati') . ', nel pannello del sito si può accendere "Aggiorna da solo anche se il sito ha moduli suoi".</p>';
    }
    if (!$prop && ($s['ruolo_qui'] ?? '') === 'lettura') $h .= '<p class="hc-aiuto">Gli aggiornamenti li decide il tecnico che segue il sito.</p>';
    return $h . '</section>';
}

// ------------------------------------------------------------ Sito: l'elenco con i pallini

/**
 * La colonna dell'elenco di Sito: etichette, filtri con i conti, ricerca, il modulo delle azioni di gruppo con le caselle, una voce per
 * sito con i pallini. $scelto: il sito_id della scheda aperta. Ritorna ['html', 'mostrati' (sito_id in ordine), 'daAgg'].
 */
function hc_elenco_siti(array $a, array $q, string $scelto = ''): array {
    $tecnico = $a['ruolo'] === 'tecnico';
    $f = hc_filtro($q['f'] ?? 'tutti');
    $c = hc_controllo($q['c'] ?? '');
    $cerca = hc_cerca($q['q'] ?? '');
    $siti = hc_siti_di($a);
    $e = hc_etichetta_scelta($a, $q['e'] ?? '');
    $gruppo = ($q['sel'] ?? '') === 'gruppo' && $e > 0;
    if ($e) { $ids = hc_siti_con_etichetta((int)$a['id'], $e); $siti = array_values(array_filter($siti, fn($s) => $s['ruolo_qui'] === 'proprietario' && in_array((int)$s['id'], $ids, true))); }
    $mappaEt = $tecnico ? hc_etichette_mappa((int)$a['id']) : [];
    $brevi = []; $pall = []; $conti = array_fill_keys(array_keys(HC_FILTRI), 0); $daAgg = [];
    foreach ($siti as $i => $s) {
        $b = hc_sito_ridotto($s) ? null : hc_breve($s);
        $brevi[$i] = $b;
        $pall[$i] = $b ? hc_pallini($s, $b['pb']) : null;
        if (!hc_cerca_passa($cerca, $s)) continue;
        foreach (array_keys(HC_FILTRI) as $k) if (hc_filtro_passa($k, $s, $b)) $conti[$k]++;
    }
    foreach ($siti as $i => $s) if ($tecnico && $s['ruolo_qui'] === 'proprietario' && $brevi[$i] && $brevi[$i]['agg'] !== '') $daAgg[] = $s + ['arrivo' => $brevi[$i]['agg']];
    $url = fn(string $k, string $cq, int $ee, bool $sel = false, string $cc = '') => '/hubble/siti/' . (($k !== 'tutti' || $cq !== '' || $ee || $cc !== '' || $sel) ? '?' . http_build_query(array_filter(['f' => $k !== 'tutti' ? $k : '', 'c' => $cc, 'q' => $cq, 'e' => $ee ?: '', 'sel' => $sel ? 'gruppo' : ''])) : '');
    $html = hc_barra_etichette($a, $e, fn(int $x) => $url($f, $cerca, $x, false, $c));
    if ($e && $tecnico) {
        $et = hc_etichetta((int)$a['id'], $e);
        $html .= '<p class="hc-gruppo" id="hc-gruppo">Il gruppo ' . hc_etichetta_html($et) . ' ha ' . count($siti) . (count($siti) === 1 ? ' sito' : ' siti') . '. '
            . ($siti ? '<a class="btn btn-filo" id="hc-sel-gruppo" href="' . h($url($f, $cerca, $e, true, $c)) . '#hc-lancia">Seleziona tutto il gruppo</a> ' : '')
            . '<a href="' . h($url($f, $cerca, 0, false, $c)) . '">Togli il filtro</a></p>';
    }
    $html .= '<nav class="hc-filtri" aria-label="Filtra i siti"><ul>';
    foreach (HC_FILTRI as $k => $nome) $html .= '<li><a href="' . h($url($k, $cerca, $e)) . '" id="hc-f-' . $k . '"' . ($k === $f && $c === '' ? ' aria-current="page" class="hc-f-attivo"' : '') . '>' . h($nome) . ' <span class="hc-f-n">' . (int)$conti[$k] . '</span></a></li>';
    $html .= '</ul></nav>';
    if ($c !== '') $html .= '<p class="hc-gruppo" id="hc-filtro-c">Solo i siti con <b>' . h(mb_strtolower(HC_PALLINI[$c])) . '</b> da sistemare o da guardare. <a href="' . h($url($f, $cerca, $e)) . '">Togli il filtro</a></p>';
    $html .= '<form method="get" action="/hubble/siti/" class="hc-cerca" role="search">' . ($f !== 'tutti' ? '<input type="hidden" name="f" value="' . h($f) . '">' : '') . ($c !== '' ? '<input type="hidden" name="c" value="' . h($c) . '">' : '') . ($e ? '<input type="hidden" name="e" value="' . $e . '">' : '')
        . '<label for="hc-q">Cerca per nome o indirizzo</label><span class="hc-cerca-riga"><input id="hc-q" name="q" type="search" value="' . h($cerca) . '" maxlength="80" placeholder="per esempio: studio" aria-keyshortcuts="/">'
        . '<button class="btn btn-filo" type="submit">Cerca</button>' . ($cerca !== '' ? '<a href="' . h($url($f, '', $e, false, $c)) . '">Togli la ricerca</a>' : '') . '</span></form>';
    // I siti mostrati, in ordine: prima i rossi, poi i gialli, poi i verdi.
    $mostrati = [];
    foreach ($siti as $i => $s) {
        if (!hc_cerca_passa($cerca, $s) || !hc_filtro_passa($f, $s, $brevi[$i])) continue;
        if ($c !== '' && (!$pall[$i] || !in_array($pall[$i][$c]['liv'], ['errore', 'attenzione'], true))) continue;
        $mostrati[$i] = $s;
    }
    uksort($mostrati, fn($x, $y) => hc_ordine_sito($siti[$x], $brevi[$x]) <=> hc_ordine_sito($siti[$y], $brevi[$y]));
    // Lo stato della lista (filtri) viaggia con i link alle schede: aprendo un sito l'elenco resta quello.
    $resto = http_build_query(array_filter(['f' => $f !== 'tutti' ? $f : '', 'c' => $c, 'q' => $cerca, 'e' => $e ?: '']));
    $selezionabili = 0; $pulibili = 0; $copiabili = 0; $lista = ''; $ordine = []; $rossi = 0; $gialli = 0;
    foreach ($mostrati as $i => $s) {
        $b = $brevi[$i];
        $ordine[] = (string)$s['sito_id'];
        $sel = ''; $dopo = '';
        if ($b) { if ($b['liv'] === 'errore') $rossi++; elseif ($b['liv'] === 'attenzione') $gialli++; }
        if ($tecnico && $s['ruolo_qui'] === 'proprietario' && $b !== null) {
            $selezionabili++;
            $agg = $b['agg'];
            $pul = hc_pulisci_no($s) === ''; if ($pul) $pulibili++;
            $cop = hc_copia_no($s) === ''; if ($cop) $copiabili++;
            $sel = '<label class="hc-sel"><input type="checkbox" name="sito[]" value="' . h($s['sito_id']) . '" data-hc-nome="' . h((string)$s['nome']) . '" data-hc-da="' . h((string)$s['versione']) . '" data-hc-a="' . h($agg) . '" data-hc-pulibile="' . ($pul ? '1' : '0') . '" data-hc-copiabile="' . ($cop ? '1' : '0') . '" data-hc-fuori="' . (hc_finestra_aspetta($s, 'aggiorna') ? '1' : '0') . '"' . ($gruppo ? ' checked' : '') . '>'
                . '<span class="sr-solo">Seleziona ' . h((string)$s['nome']) . '</span></label>';
            if ($agg !== '') $dopo .= '<span class="hc-etichetta hc-et-agg">Da aggiornare a ' . h($agg) . '</span>';
            if (hc_finestra_di($s) && !hc_sito_in_finestra($s)) $dopo .= '<span class="hc-etichetta hc-et-fin">Fuori dalla finestra</span>';
        }
        if ($tecnico && $s['ruolo_qui'] === 'proprietario' && !empty($mappaEt[(int)$s['id']])) {
            $dopo .= '<span class="hc-tags">';
            foreach ($mappaEt[(int)$s['id']] as $et) $dopo .= hc_etichetta_html($et, 'span', $url('tutti', '', (int)$et['id']));
            $dopo .= '</span>';
        }
        if ($b !== null) $dopo .= hc_moduli_etichetta((int)($b['moduli'] ?? 0)); // 3.11.0
        if ($s['ruolo_qui'] === 'lettura') $dopo .= '<span class="hc-etichetta">Sola lettura</span>';
        if ($b === null) $dopo .= '<span class="hc-etichetta">Solo nome e indirizzo</span>';
        $urlS = (string)$s['sito_url'];
        $urlV = h(preg_replace('~^https?://~i', '', $urlS));
        // Un sito oltre i siti consentiti: l'indirizzo si apre da qui (la sua scheda non ha altro) e la riga del rinnovo (2.46.0).
        $urlH = $b === null && preg_match('~^https?://~i', $urlS) ? '<a class="hc-url" href="' . h($urlS) . '" rel="noopener noreferrer" target="_blank">' . $urlV . '</a>' : '<span class="hc-url">' . $urlV . '</span>';
        $href = '/hubble/sito/' . h($s['sito_id']) . '/' . ($resto !== '' ? '?' . h($resto) : '');
        $liv = $b ? ($b['liv'] === 'attesa' ? 'ok' : $b['liv']) : 'ridotto';
        $qui = (string)$s['sito_id'] === $scelto;
        $lista .= '<li class="hc-voce hc-sito hc-sito-' . $liv . ($b === null ? ' hc-sito-ridotto' : '') . ($qui ? ' hc-voce-sel' : '') . '" data-sito="' . h($s['sito_id']) . '">' . $sel
            . '<div class="hc-voce-testo"><a class="hc-voce-nome" href="' . $href . '" data-hc-scheda' . ($qui ? ' aria-current="true"' : '') . '>' . h((string)$s['nome']) . '</a>'
            . ($pall[$i] ? hc_pallini_html($pall[$i]) : '')
            . '<span class="hc-voce-sotto">' . $urlH . ((string)$s['versione'] !== '' && $b ? ' &middot; ' . h((string)$s['versione']) : '') . '</span>'
            . ($dopo !== '' ? '<span class="hc-voce-et">' . $dopo . '</span>' : '') . ($b === null && function_exists('hc_riga_ridotto') ? hc_riga_ridotto($s) : '') . '</div></li>';
    }
    $tot = count($siti);
    if (!$siti) {
        $html .= $tecnico
            ? '<p class="hc-vuoto">Ancora nessun sito collegato: premi "Aggiungi un sito" in "Collega un sito" e incolla il codice nel pannello del sito, in Impostazioni, Hubble.</p>'
            : '<p class="hc-vuoto">Ancora nessun sito da vedere: chiedi al tuo tecnico di invitarti dal suo sito nella console.</p>';
        return ['html' => $html, 'mostrati' => [], 'daAgg' => $daAgg, 'selezionabili' => 0, 'pulibili' => 0, 'copiabili' => 0];
    }
    $html .= '<p class="hc-mostrati" id="hc-mostrati">' . count($mostrati) . ($tot === 1 ? ' sito' : ' siti') . ' su ' . $tot . ($f !== 'tutti' ? ': ' . h(mb_strtolower((HC_FILTRI[$f] ?? 'A posto'))) : '') . ($cerca !== '' ? ', con «' . h($cerca) . '»' : '') . '.'
        . ($rossi || $gialli ? ' <span class="hc-mostrati-conti"><span class="hc-pl hc-pl-errore" aria-hidden="true"></span> ' . $rossi . ($rossi === 1 ? ' rosso' : ' rossi') . ' <span class="hc-pl hc-pl-attenzione" aria-hidden="true"></span> ' . $gialli . ($gialli === 1 ? ' giallo' : ' gialli') . '</span>' : '') . '</p>';
    if ($tecnico) {
        $uff = hc_ultima_ufficiale()['versione'];
        $html .= '<form method="post" action="/hubble/siti/aggiorna/" id="hc-lancia" data-hc-lancia' . ($uff !== '' ? ' data-hc-ultima="' . h($uff) . '"' : '') . '>' . hc_csrf_campo() . ($e ? '<input type="hidden" name="e" value="' . $e . '">' : '')
            . '<div class="hc-lancia-barra">'
            . ($selezionabili ? '<label class="hc-sel-tutti" hidden><input type="checkbox" id="hc-sel-tutti"> <span>Seleziona tutti quelli mostrati</span></label>' : '')
            . '<button class="btn btn-viola" type="submit" name="modo" value="selezionati" id="hc-agg-sel"' . ($selezionabili ? '' : ' disabled') . '>Aggiorna i selezionati <span data-hc-n-sel>(0)</span></button>'
            . '<button class="btn btn-filo" type="submit" name="modo" value="tutti" id="hc-agg-tutti"' . ($daAgg ? '' : ' disabled') . '>Aggiorna tutti quelli da aggiornare' . ($e ? ' del gruppo' : '') . ' (' . count($daAgg) . ')</button>'
            . '<button class="btn btn-filo" type="submit" name="modo" value="selezionati" formaction="/hubble/siti/pulisci/" data-hc-server id="hc-pul-sel"' . ($pulibili ? '' : ' disabled') . '>Pulisci i selezionati <span data-hc-n-pul>(0)</span></button>'
            . '<button class="btn btn-filo" type="submit" name="modo" value="selezionati" formaction="/hubble/siti/copia/" data-hc-server id="hc-cop-sel"' . ($copiabili ? '' : ' disabled') . '>Fai una copia dei selezionati <span data-hc-n-cop>(0)</span></button>'
            . '</div>';
        $html .= '<ul class="hc-nascosto" id="hc-tutti-da-agg" hidden>';
        foreach ($daAgg as $s) $html .= '<li data-hc-nome="' . h((string)$s['nome']) . '" data-hc-da="' . h((string)$s['versione']) . '" data-hc-a="' . h($s['arrivo']) . '" data-hc-fuori="' . (hc_finestra_aspetta($s, 'aggiorna') ? '1' : '0') . '"></li>';
        $html .= '</ul>';
    }
    if ($mostrati) $html .= '<ul class="hc-siti hc-voci" id="hc-voci" aria-label="I siti">' . $lista . '</ul>';
    elseif ($cerca !== '') $html .= '<p class="hc-vuoto" id="hc-nessuno">Nessun sito con «' . h($cerca) . '»' . ($f !== 'tutti' ? ' fra quelli ' . h(mb_strtolower((HC_FILTRI[$f] ?? 'A posto'))) : '') . '. Prova una parola più corta, oppure <a href="/hubble/siti/">mostra tutti i siti</a>.</p>';
    else $html .= '<p class="hc-vuoto" id="hc-nessuno">' . h($c !== '' ? 'Nessun sito con ' . mb_strtolower(HC_PALLINI[$c]) . ' da sistemare o da guardare' : (['aggiornare' => 'Nessun sito con un aggiornamento da installare', 'problemi' => 'Nessun sito con problemi', 'rossi' => 'Nessun sito da sistemare', 'gialli' => 'Nessun sito da migliorare', 'verdi' => 'Nessun sito tutto a posto', 'giu' => 'Nessun sito non raggiungibile', 'pulire' => 'Nessun sito con più di ' . hc_peso(HC_SOGLIA_PULIRE) . ' da liberare', 'senza_copia' => 'Nessun sito senza una copia da ' . HC_GIORNI_COPIA . ' giorni', 'moduli' => 'Nessun sito con moduli suoi'][$f] ?? 'Nessun sito')) . ' in questo momento: bene così. <a href="/hubble/siti/">Mostra tutti i siti</a>.</p>';
    if ($tecnico) $html .= '<p class="hc-aiuto" id="hc-lancia-aiuto">' . ($daAgg ? 'Si chiede a ogni sito di installare l\'ultima versione ufficiale, pochi siti alla volta: puoi chiudere la pagina, la console continua da sola.' : 'Nessun sito con una versione più nuova disponibile: i pulsanti di aggiornamento si accendono quando un sito ne ha una.') . '</p></form>';
    return ['html' => $html, 'mostrati' => $ordine, 'daAgg' => $daAgg, 'selezionabili' => $selezionabili, 'pulibili' => $pulibili, 'copiabili' => $copiabili];
}

/** La pagina di Sito: l'elenco a sinistra e a destra la scheda (o, senza un sito scelto, il lancio, "Collega un sito" e il registro). */
function hc_sito_pagina(array $a, array $q, string $destra, string $scelto, string $titolo, string $msg = '', string $err = ''): never {
    $el = hc_elenco_siti($a, $q, $scelto);
    $h = hc_riga_ultima(hc_ultima_nota((int)$a['id']));
    $h .= '<div class="hc-modo-sito' . ($scelto !== '' ? ' hc-con-scheda' : '') . '" id="hc-modo-sito-corpo" data-ordine="' . h(implode(',', $el['mostrati'])) . '">'
        . '<section class="hc-lista" id="hc-lista" aria-labelledby="hc-lista-t"><h2 id="hc-lista-t" class="hc-lista-titolo">I siti</h2>' . $el['html'] . '</section>'
        . '<div class="hc-destra" id="hc-destra">' . $destra . '</div></div>';
    if ($a['ruolo'] === 'tecnico' && $scelto === '') {
        if ($el['selezionabili']) $h .= '<p class="hc-aiuto" id="hc-cop-aiuto">"Fai una copia dei selezionati" chiede a ogni sito la sua copia (database, file caricati, temi e moduli), con il motore di Copia del sito: la copia resta sul sito, in Impostazioni, Copia del sito, e non arriva mai qui. Serve un sito dalla ' . HC_COPIA_DA . ' in su. Il filtro "Senza copia da ' . HC_GIORNI_COPIA . ' giorni" conta solo i siti che lo dicono nel rapporto.</p>'
            . '<p class="hc-aiuto" id="hc-pul-aiuto">"Pulisci i selezionati" fa la pulizia sicura: pacchetti già applicati, snapshot oltre gli ultimi 3, log vecchi, avanzi di ripristini e cambi del database, righe vecchie dei registri, versioni vecchie dell\'editor, Ottimizza. Mai immagini, cestino, copie del sito o contenuti. Serve un sito dalla ' . HC_PULISCI_DA . ' in su.</p>';
    }
    $GLOBALS['hc_console_larga'] = true;
    hc_html($titolo, hc_riquadro($titolo, $h, $msg, $err, true));
}

// ------------------------------------------------------------ Sito: la scheda

/** Il "Cosa fare" di un pallino: le sue voci con la frase intera e cosa fare, e l'azione pronta (solo al tecnico proprietario). */
function hc_cosa_fare_html(array $s, string $k, array $x, bool $prop): string {
    $h = '<div class="hc-cosafare" id="hc-cf-' . h($k) . '" data-c="' . h($k) . '" role="region" aria-labelledby="hc-cf-t-' . h($k) . '"><h3 id="hc-cf-t-' . h($k) . '">Cosa fare: ' . h(mb_strtolower($x['nome'])) . '</h3><ul class="hc-problemi-elenco">';
    $azioni = [];
    foreach ($x['pb'] as $p) {
        $h .= hc_voce_problema($p, true);
        foreach (hc_azioni_problema($s, $p, $prop) as $nome => $html) $azioni[$nome] = $html;
    }
    $h .= '</ul>';
    if (!$prop && ($s['ruolo_qui'] ?? '') === 'lettura') $h .= '<p class="hc-aiuto">Queste cose le sistema il tecnico che segue il sito.</p>';
    if ($azioni) $h .= '<div class="hc-azioni hc-cf-azioni">' . implode('', $azioni) . '</div>';
    return $h . '</div>';
}

/** Il pulsante "Aggiorna" di un sito: il modulo dell'aggiornamento in blocco con un sito solo (la conferma come sempre). */
function hc_modulo_aggiorna(array $s, string $arrivo, string $testo, string $id = ''): string {
    return '<form method="post" action="/hubble/siti/aggiorna/" class="hc-in-riga" data-hc-lancia' . ($id !== '' ? ' id="' . h($id) . '"' : '') . '>' . hc_csrf_campo() . '<input type="hidden" name="modo" value="selezionati">'
        . '<input type="hidden" name="sito[]" value="' . h($s['sito_id']) . '" data-hc-nome="' . h((string)$s['nome']) . '" data-hc-da="' . h((string)$s['versione']) . '" data-hc-a="' . h($arrivo) . '" data-hc-fuori="' . (hc_finestra_aspetta($s, 'aggiorna') ? '1' : '0') . '">'
        . '<button class="btn btn-viola" type="submit">' . h($testo) . '</button></form>';
}

/** Un modulo con un sito solo verso una pagina di conferma del server (pulizia, copia, aggiornamento forzato). */
function hc_modulo_conferma(array $s, string $azione, string $testo, string $id, array $altri = []): string {
    $c = '';
    foreach ($altri as $k => $v) $c .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
    return '<form method="post" action="' . h($azione) . '" class="hc-in-riga" id="' . h($id) . '">' . hc_csrf_campo() . '<input type="hidden" name="modo" value="selezionati"><input type="hidden" name="sito[]" value="' . h($s['sito_id']) . '">' . $c
        . '<button class="btn btn-filo" type="submit">' . h($testo) . '</button></form>';
}

/** Le azioni pronte di una voce di "Cosa fare": [nome => html]. Al cliente solo i link (aprire il sito). */
function hc_azioni_problema(array $s, array $p, bool $prop): array {
    $url = preg_match('~^https?://~i', (string)$s['sito_url']) ? rtrim((string)$s['sito_url'], '/') : '';
    $apri = $url !== '' ? ['apri' => '<a class="btn btn-filo" href="' . h($url) . '/" rel="noopener noreferrer" target="_blank">Apri il sito</a>'] : [];
    $pannello = $url !== '' && $prop ? ['pannello' => '<a class="btn btn-filo" href="' . h($url) . '/admin/" rel="noopener noreferrer" target="_blank">Apri il pannello del sito</a>'] : [];
    if (!$prop) return in_array($p['cat'], ['online', 'certificato', 'dominio'], true) ? $apri : [];
    switch ($p['cat']) {
        case 'aggiornamenti':
            // 3.11.0: il sito con moduli suoi rifiuta "Aggiorna ora": il pannello del sito o "Aggiorna comunque" (con la seconda conferma).
            if (($p['tipo'] ?? '') === 'moduli') return $pannello + ['comunque' => hc_modulo_conferma($s, '/hubble/siti/aggiorna/', 'Aggiorna comunque', 'hc-cf-comunque-mod', ['forza' => '1'])];
            $arrivo = hc_da_aggiornare($s);
            if ($arrivo !== '') return ['aggiorna' => hc_modulo_aggiorna($s, $arrivo, 'Aggiorna a ' . $arrivo)];
            if ($p['liv'] === 'errore') return ['comunque' => hc_modulo_conferma($s, '/hubble/siti/aggiorna/', 'Aggiorna comunque', 'hc-cf-comunque', ['forza' => '1'])];
            return $pannello;
        case 'spazio': return hc_pulisci_no($s) === '' ? ['pulisci' => hc_modulo_conferma($s, '/hubble/siti/pulisci/', 'Pulisci', 'hc-cf-pulisci')] : $pannello;
        case 'copie': return hc_copia_no($s) === '' ? ['copia' => hc_modulo_conferma($s, '/hubble/siti/copia/', 'Fai la copia', 'hc-cf-copia')] : $pannello;
        case 'rapporto':
            return ['rapporto' => '<form method="post" action="/hubble/sito/' . h($s['sito_id']) . '/" class="hc-in-riga">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="rapporto"><button class="btn btn-filo" type="submit">Chiedi il rapporto adesso</button></form>'] + $apri;
        case 'online': case 'certificato': case 'dominio': return $apri;
        default: return $pannello;
    }
}

/**
 * La cronologia unica del sito, dalla più recente: aggiornamenti e comandi, copie, email non partite, accessi da indirizzi nuovi, note e
 * promemoria (questi ultimi due e i comandi solo al tecnico proprietario, come nel dettaglio). Solo quello che la console già salva.
 */
function hc_cronologia(array $s, bool $prop, int $quanti = 12): array {
    $v = [];
    $r = hc_rapporto($s);
    if ($r) {
        $u = $r['aggiornamenti']['ultimo'] ?? null;
        if (is_array($u) && (int)($u['quando'] ?? 0) > 0) $v[] = [(int)$u['quando'], 'Aggiornamento', 'alla ' . ($u['versione'] ?: '?') . ': ' . ($u['esito'] === 'ok' ? 'riuscito' : 'non riuscito' . ($u['motivo'] !== '' ? ' (' . $u['motivo'] . ')' : '')), $u['esito'] === 'ok' ? 'ok' : 'errore'];
        $c = hc_copie($s);
        if ($c && (int)($c['ultima'] ?? 0) > 0) $v[] = [(int)$c['ultima'], 'Copia', 'copia del sito fatta' . (isset($c['ultima_byte']) && (int)$c['ultima_byte'] > 0 ? ', ' . hc_peso((int)$c['ultima_byte']) : '') . ((int)($c['ultima_hubble'] ?? 0) === (int)$c['ultima'] ? ', chiesta da Hubble' : ''), 'ok'];
        $po = hc_posta($s);
        if ($po && (int)$po['fallite_7g'] > 0 && $s['ultimo_rapporto']) {
            $m = $po['motivi'][0]['motivo'] ?? '';
            $v[] = [(int)strtotime((string)$s['ultimo_rapporto']), 'Email', (int)$po['fallite_7g'] . ((int)$po['fallite_7g'] === 1 ? ' email non partita' : ' email non partite') . ' in 7 giorni' . ($m !== '' ? ': ' . $m : ''), (int)$po['fallite_7g'] > HC_POSTA_ROSSO ? 'errore' : 'attenzione'];
        }
    }
    foreach (hc_json_col($s, 'ingressi_nuovi') as $x) if (is_array($x) && (int)($x['quando'] ?? 0) > 0) $v[] = [(int)$x['quando'], 'Accesso', (string)($x['utente'] ?? '') . ' da un indirizzo nuovo (' . (string)($x['ip'] ?? '') . ')', 'attenzione'];
    if ($s['online'] !== null && (int)$s['online'] === 0 && $s['giu_dal']) $v[] = [(int)strtotime((string)$s['giu_dal']), 'Online', 'il sito non risponde' . ((string)$s['online_motivo'] !== '' ? ' (' . $s['online_motivo'] . ')' : ''), 'errore'];
    if ($prop) {
        $stati = ['in_attesa' => 'in attesa del prossimo rapporto', 'consegnato' => 'arrivato al sito', 'eseguito' => 'eseguito', 'finestra' => 'in attesa della finestra'];
        foreach (hc_comandi_recenti((int)$s['id'], 8) as $c) $v[] = [(int)strtotime((string)$c['creato']), 'Comando', (HC_TIPI_COMANDO[$c['tipo']] ?? $c['tipo']) . ': ' . ($stati[$c['stato']] ?? $c['stato']) . ($c['stato'] === 'eseguito' && $c['testo'] !== '' ? ', ' . $c['testo'] : ''), $c['esito'] === 'errore' ? 'errore' : 'neutro'];
        if (!empty($s['note_agg']) && trim((string)($s['note'] ?? '')) !== '') $v[] = [(int)strtotime((string)$s['note_agg']), 'Nota', '«' . mb_substr(trim(preg_replace('/\s+/u', ' ', (string)$s['note'])), 0, 120) . '»', 'neutro'];
        foreach (hc_promemoria_di((int)$s['id'], false, 5) as $p) $v[] = [(int)strtotime((string)$p['creato']), 'Promemoria', 'per il ' . hc_data((string)$p['giorno'], false) . ': ' . (string)$p['testo'], 'neutro'];
        foreach (hc_promemoria_di((int)$s['id'], true, 3) as $p) $v[] = [(int)strtotime((string)$p['fatto']), 'Promemoria', 'fatto: ' . (string)$p['testo'], 'ok'];
    }
    usort($v, fn($x, $y) => $y[0] <=> $x[0]);
    return array_slice($v, 0, $quanti);
}

function hc_cronologia_html(array $voci): string {
    if (!$voci) return '<p class="hc-vuoto" id="hc-crono-vuota">Ancora niente da raccontare: la cronologia si riempie con i rapporti, i comandi e le note.</p>';
    $oggi = date('Y-m-d');
    $ieri = date('Y-m-d', strtotime('-1 day'));
    $h = '<ol class="hc-crono" id="hc-crono">';
    foreach ($voci as [$ts, $tipo, $testo, $liv]) {
        $g = date('Y-m-d', $ts);
        $quando = ($g === $oggi ? 'oggi' : ($g === $ieri ? 'ieri' : date('d/m/Y', $ts))) . ' ' . date('H:i', $ts);
        $h .= '<li class="hc-crono-' . h($liv) . '"><time datetime="' . h(date('c', $ts)) . '">' . h($quando) . '</time><span><b>' . h($tipo) . '</b> ' . h($testo) . '</span></li>';
    }
    return $h . '</ol>';
}

/**
 * La scheda di un sito (la colonna destra di Sito): titolo con indirizzo, versione e cliente; la striscia dei sei semafori; il "Cosa fare"
 * del semaforo aperto ($apri, oppure nessuno); le azioni; la cronologia; poi i dettagli di sempre (hc_dettaglio()).
 */
function hc_scheda_html(array $s, bool $prop, string $apri = '', string $torna = '/hubble/siti/'): string {
    $id = h($s['sito_id']);
    $ridotto = hc_sito_ridotto($s);
    $url = preg_match('~^https?://~i', (string)$s['sito_url']) ? (string)$s['sito_url'] : '';
    $clienti = $prop ? array_map(fn($x) => (string)$x['nome'], hc_accessi_di_sito((int)$s['id'])) : [];
    $h = '<section class="hc-scheda" id="hc-scheda" data-sito="' . $id . '" data-nome="' . h((string)$s['nome']) . '" aria-labelledby="hc-scheda-t">'
        . '<p class="hc-torna"><a href="' . h($torna) . '" id="hc-torna">&larr; Torna ai siti</a></p>'
        . '<header class="hc-scheda-testa"><h2 id="hc-scheda-t" class="hc-scheda-nome">' . h((string)$s['nome']) . '</h2><p class="hc-scheda-sotto">'
        . ($url !== '' ? '<a href="' . h($url) . '" rel="noopener noreferrer" target="_blank">' . h(preg_replace('~^https?://~i', '', $url)) . '</a>' : h((string)$s['sito_url']))
        . (!$ridotto && (string)$s['versione'] !== '' ? ' &middot; plumeCMS ' . h((string)$s['versione']) : '')
        . ($clienti ? ' &middot; cliente: ' . h(implode(', ', $clienti)) : '') . ($prop ? '' : ' &middot; <span class="hc-etichetta">Sola lettura</span>') . '</p></header>';
    if ($ridotto) return $h . hc_dettaglio_ridotto($s, $prop) . '</section>';
    $pb = hc_problemi($s);
    $pl = hc_pallini($s, $pb);
    if ($apri !== '' && !in_array($pl[$apri]['liv'] ?? '', ['errore', 'attenzione'], true)) $apri = '';
    $h .= '<h3 class="sr-solo" id="hc-striscia-t">Semafori</h3><ul class="hc-striscia hc-semafori hc-semafori-grandi" id="hc-striscia" aria-labelledby="hc-striscia-t">';
    $n = 0;
    foreach ($pl as $k => $x) {
        $n++;
        $apribile = in_array($x['liv'], ['errore', 'attenzione'], true);
        $dentro = '<span class="hc-lamp-t">' . hc_segno($x['liv']) . '<b>' . h($x['nome']) . '</b><kbd class="hc-lamp-n" aria-hidden="true">' . $n . '</kbd></span><small>' . h($x['testo']) . '</small>';
        $h .= '<li class="hc-lamp hc-sem hc-sem-' . h($x['liv']) . ($apri === $k ? ' hc-lamp-aperta' : '') . '" data-c="' . h($k) . '">'
            . ($apribile ? '<a class="hc-lamp-a" href="?apri=' . h($k) . '#hc-cf-' . h($k) . '" data-hc-apri="' . h($k) . '" aria-controls="hc-cf-' . h($k) . '" aria-expanded="' . ($apri === $k ? 'true' : 'false') . '"><span class="sr-solo">' . h(HC_PALLINO_PAROLA[$x['liv']]) . ', apri cosa fare: </span>' . $dentro . '</a>'
                : '<div class="hc-lamp-a">' . $dentro . '</div>') . '</li>';
    }
    $h .= '</ul>';
    // I "Cosa fare" dei semafori rossi e gialli: tutti nella pagina, aperto solo quello scelto (con JavaScript si aprono senza ricaricare).
    $cf = '';
    foreach ($pl as $k => $x) if (in_array($x['liv'], ['errore', 'attenzione'], true)) $cf .= str_replace('<div class="hc-cosafare"', '<div class="hc-cosafare"' . ($apri === $k ? '' : ' hidden'), hc_cosa_fare_html($s, $k, $x, $prop));
    if ($cf !== '') $h .= '<div class="hc-cosafare-tutti" id="hc-cosafare">' . $cf . '</div>';
    elseif (hc_rapporto($s)) $h .= '<p class="hc-tutto-ok" id="hc-tutto-ok">' . hc_segno('ok') . 'Tutto a posto: niente da sistemare in questo sito.</p>';
    // 3.11.0: i moduli personalizzati del sito, se ne ha (niente per i siti che non lo dicono)
    $h .= hc_moduli_riquadro($s, $prop);
    // Le azioni
    $h .= '<h3 class="hc-lab" id="hc-azioni-t">Azioni</h3><div class="hc-azioni hc-scheda-azioni" id="hc-scheda-azioni" aria-labelledby="hc-azioni-t">';
    if ($prop) {
        $arrivo = hc_da_aggiornare($s);
        $h .= $arrivo !== '' ? hc_modulo_aggiorna($s, $arrivo, 'Aggiorna a ' . $arrivo, 'hc-az-aggiorna') : '<span class="hc-az-nota">Aggiornato all\'ultima versione nota</span>';
        if ($arrivo !== '' || hc_rapporto($s)) $h .= hc_modulo_conferma($s, '/hubble/siti/aggiorna/', 'Aggiorna comunque', 'hc-az-comunque', ['forza' => '1']);
        if (hc_copia_no($s) === '') $h .= hc_modulo_conferma($s, '/hubble/siti/copia/', 'Fai la copia', 'hc-az-copia');
        if (hc_pulisci_no($s) === '') $h .= hc_modulo_conferma($s, '/hubble/siti/pulisci/', 'Pulisci', 'hc-az-pulisci');
    }
    $h .= '<a class="btn btn-filo" id="hc-az-mese" href="/hubble/sito/' . $id . '/rapporto/">Rapporto del mese</a>';
    if ($prop) $h .= '<a class="btn btn-filo" id="hc-az-nota" href="/hubble/sito/' . $id . '/#note">Aggiungi una nota</a>';
    $h .= '</div>';
    if ($prop) $h .= '<p class="hc-aiuto">Aggiorna, Fai la copia e Pulisci chiedono sempre conferma. "Aggiorna comunque" vale anche per un sito che rifiuta (moduli suoi, un pacchetto in attesa): prima ti spieghiamo il rischio.</p>';
    $h .= '<h3 class="hc-lab" id="hc-crono-t">Cronologia</h3>' . hc_cronologia_html(hc_cronologia($s, $prop));
    $h .= '<details class="hc-dettagli" id="hc-dettagli" open><summary>Tutti i dettagli del sito</summary>' . hc_dettaglio($s, $prop, true) . '</details>';
    return $h . '</section>';
}
