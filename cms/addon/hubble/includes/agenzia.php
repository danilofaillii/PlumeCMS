<?php
/**
 * Hubble, la console (2.71.0): il marchio dell'agenzia (blocco hubble_marchio della licenza dell'account, includes/licenza.php).
 *
 * Il tecnico scrive in "Il tuo marchio" (/hubble/marchio/) nome dell'agenzia, email dell'assistenza e logo (gli stessi della 2.44.0,
 * colonne marchio_nome, marchio_email, marchio_logo) più il colore e il sito dell'assistenza (marchio_colore, marchio_sito). Con il blocco
 * attivo quello che vede il suo CLIENTE porta l'agenzia al posto di Hubble: il portale in sola lettura (barra con logo e nome, occhiello,
 * titolo della scheda, colore dei pulsanti e dell'accento misurato a 4,5 a 1 come i temi della 2.67.0, testata e piede del sito della
 * console nascosti, in fondo i recapiti dell'assistenza), la pagina dell'invito, l'email dell'invito e il rapporto mensile (pagina ed
 * email). L'indirizzo hubble.plumecms.it resta. Il tecnico vede la console come sempre, con la striscia "Il tuo cliente vede: <agenzia>"
 * e l'anteprima (?come=cliente, anche senza blocco: per vedere com'è prima di acquistarlo).
 * Senza blocco i valori si salvano e non si applicano. Licenza scaduta: torna Hubble, i valori restano.
 * Manuale tecnico, capitolo 72.
 */
require_once __DIR__ . '/console.php';
require_once __DIR__ . '/tema.php';

const HC_AGENZIA_SITO_MAX = 255;

/** I valori dell'agenzia di un tecnico: nome (o il nome dell'account), email dell'assistenza, logo (indirizzo della pagina), colore, sito. */
function hc_agenzia_valori(array $t): array {
    $m = hc_marchio($t);
    $colore = (string)($t['marchio_colore'] ?? '');
    return ['nome' => $m['nome'], 'email' => $m['email'], 'logo' => (string)($t['marchio_logo'] ?? '') !== '' ? hc_logo_url($t) : '',
        'colore' => preg_match('/^#[0-9a-f]{6}$/', $colore) ? $colore : '', 'sito' => (string)($t['marchio_sito'] ?? '')];
}

/** Il colore scritto dal tecnico: #rgb o #rrggbb (diventa #rrggbb minuscolo), oppure vuoto. Lancia il motivo se non si legge. */
function hc_agenzia_colore_pulito(string $c): string {
    $c = strtolower(trim($c));
    if ($c === '') return '';
    if (preg_match('/^[0-9a-f]{3}([0-9a-f]{3})?$/D', $c)) $c = '#' . $c;
    if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $c, $m)) return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
    if (preg_match('/^#[0-9a-f]{6}$/', $c)) return $c;
    throw new RuntimeException('Il colore va scritto come #rrggbb (per esempio #1d4ed8), oppure scelto dal quadratino del colore.');
}

/** Il sito dell'assistenza: https:// aggiunto se manca, solo http e https, niente virgolette né spazi. Vuoto = nessuno. */
function hc_agenzia_sito_pulito(string $u): string {
    $u = trim($u);
    if ($u === '') return '';
    if (!preg_match('~^[a-z][a-z0-9+.-]*://~i', $u)) $u = 'https://' . $u;
    $p = parse_url($u);
    if (mb_strlen($u) > HC_AGENZIA_SITO_MAX || preg_match('/[\s"\'<>\\\\\x00-\x1F\x7F]/', $u) || !is_array($p) || !in_array(strtolower((string)($p['scheme'] ?? '')), ['http', 'https'], true)
        || empty($p['host']) || isset($p['user']) || isset($p['pass']) || filter_var($u, FILTER_VALIDATE_URL) === false) throw new RuntimeException('Controlla il sito dell\'assistenza: scrivilo come www.tuaagenzia.it (solo indirizzi web).');
    return $u;
}

function hc_agenzia_salva(int $id, string $colore, string $sito): void {
    $c = hc_agenzia_colore_pulito($colore);
    $s = hc_agenzia_sito_pulito($sito);
    db()->prepare('UPDATE ' . tbl('hc_account') . ' SET marchio_colore = ?, marchio_sito = ? WHERE id = ?')->execute([$c, $s, $id]);
}

/**
 * Il tecnico di cui vale il marchio per la pagina che si sta disegnando, oppure null (Hubble di sempre).
 *  - l'anteprima del tecnico (?come=cliente): lui stesso, anche senza il blocco;
 *  - il cliente: il tecnico del sito della pagina (dettaglio, rapporto) se ce n'è uno, altrimenti quello che lo ha invitato per primo
 *    (come il tema, hc_tema_di()); solo se quel tecnico ha il blocco hubble_marchio attivo;
 *  - la pagina dell'invito (nessuno entrato): il tecnico del sito dell'invito, con il blocco.
 */
function hc_agenzia_di(): ?array {
    if (array_key_exists('hc_agenzia', $GLOBALS)) return $GLOBALS['hc_agenzia'];
    $GLOBALS['hc_agenzia'] = null;
    try {
        if (!empty($GLOBALS['hc_agenzia_prova']) && ($a = hc_corrente()) && $a['ruolo'] === 'tecnico') return $GLOBALS['hc_agenzia'] = hc_account((int)$a['id']);
        $a = hc_corrente();
        $tid = (int)($GLOBALS['hc_sito_tecnico'] ?? 0);
        if ($a) {
            if ($a['ruolo'] !== 'cliente') return null;
            if (!$tid) {
                $st = db()->prepare('SELECT s.tecnico_id FROM ' . tbl('hc_accessi') . ' x JOIN ' . tbl('hc_siti') . ' s ON s.id = x.sito WHERE x.account_id = ? ORDER BY x.creato, x.sito LIMIT 1');
                $st->execute([(int)$a['id']]);
                $tid = (int)($st->fetchColumn() ?: 0);
            }
        } elseif (empty($GLOBALS['hc_agenzia_pubblica'])) return null;
        $t = $tid ? hc_account($tid) : null;
        if ($t && $t['stato'] === 'attivo' && hc_marchio_sbloccato($t)) $GLOBALS['hc_agenzia'] = $t;
    } catch (Throwable $e) { error_log('hubble: agenzia: ' . $e->getMessage()); }
    return $GLOBALS['hc_agenzia'];
}

/** Il nome da scrivere al posto di "Hubble" nella pagina ("Hubble" senza agenzia). */
function hc_agenzia_nome(): string {
    $t = hc_agenzia_di();
    return $t ? hc_agenzia_valori($t)['nome'] : 'Hubble';
}

/**
 * I colori dell'agenzia per la console, misurati come i temi della 2.67.0: l'accento (--ciano: testo, contorno del fuoco, pulsanti a filo)
 * almeno 4,5 a 1 su fondo e superfici; il pieno dei pulsanti (--primario-chiaro, --primario-scuro) con il testo che si legge meglio, almeno
 * 4,5 a 1 sui due capi; il colore nei grafici (--viola) almeno 3 a 1. Fondo e testi sono quelli del tema del tecnico, o quelli di partenza.
 */
function hc_agenzia_colori(string $esa, string $tema = ''): ?array {
    $col = hc_tema_rgb($esa);
    if (!$col) return null;
    $v = $tema !== '' ? hc_tema_valori($tema) : null;
    if (!$v) $v = design_valori();
    $sis = $v['colori']['sistema'];
    $pers = [];
    foreach ($v['colori']['personalizzati'] as $c) $pers[$c['id']] = (string)$c['valore'];
    $bg = hc_tema_rgb((string)$sis['sfondo']) ?? [6, 10, 23];
    if (($sc = hc_tema_rgb((string)($v['sfondo']['colore'] ?? ''))) !== null) $bg = $sc;
    $bg2 = hc_tema_rgb((string)($pers['sfondo-2'] ?? ''), $bg) ?? $bg;
    $prim = hc_tema_rgb((string)$sis['primario'], $bg) ?? [168, 85, 247];
    $sec = hc_tema_rgb((string)$sis['secondario'], $bg) ?? [34, 211, 238];
    $chiaro = 0.2126 * $bg[0] + 0.7152 * $bg[1] + 0.0722 * $bg[2] > 140;
    $ink = $chiaro ? [0, 0, 0] : [255, 255, 255];
    $base = [$bg, $bg2, hc_tema_mix($bg, $ink, 0.045), hc_tema_mix($bg, $ink, 0.08), hc_tema_mix($bg, $prim, 0.10), hc_tema_mix($bg, $sec, 0.05)];
    // I testi della pagina: quelli già corretti del tema, o quelli di partenza.
    $tc = $tema !== '' ? hc_tema_colori($tema) : null;
    $testi = [];
    foreach (['--testo' => $sis['testo'], '--testo-2' => $pers['testo-2'] ?? $sis['testo'], '--testo-3' => $pers['testo-3'] ?? ($pers['testo-2'] ?? $sis['testo'])] as $k => $c) {
        $x = $tc ? hc_tema_rgb((string)$tc['var'][$k]) : hc_tema_rgb((string)$c, $bg);
        if ($x) $testi[] = $x;
    }
    $va = fn(array $fondi, float $min) => fn($y) => hc_tema_minimo($y, $fondi) >= $min;
    $ciano = hc_tema_sposta($col, $base, $va($base, HC_TEMA_TESTO));
    $viola = hc_tema_sposta($col, $base, $va($base, HC_TEMA_GRAFICO));
    // Il pieno dei pulsanti: sfumatura dal chiaro allo scuro del colore, testo bianco o scuro; se non arriva a 4,5 i capi si spostano.
    $ch = hc_tema_mix($col, [255, 255, 255], 0.18);
    $scu = hc_tema_mix($col, [0, 0, 0], 0.22);
    $su = hc_tema_su([$ch, $scu], [[255, 255, 255], [17, 17, 17]]);
    if (hc_tema_minimo($su, [$ch, $scu]) < HC_TEMA_TESTO) {
        $verso = hc_tema_luce($su) > 0.5 ? [0, 0, 0] : [255, 255, 255];
        $ch = hc_tema_sposta($ch, [$su], fn($y) => hc_tema_contrasto($y, $su) >= HC_TEMA_TESTO, $verso);
        $scu = hc_tema_sposta($scu, [$su], fn($y) => hc_tema_contrasto($y, $su) >= HC_TEMA_TESTO, $verso);
    }
    $suCiano = hc_tema_su([$ciano], [[11, 15, 26], [255, 255, 255]]);
    // I fondi tinti del colore (messaggi verdi, "sei già dentro", striscia): se i testi ci scendono sotto 4,5 la tinta si alleggerisce.
    $tinta = 0.25;
    foreach ([1.0, 0.75, 0.5, 0.25] as $f) {
        $fondi = [hc_tema_mix($bg, $ciano, 0.14 * $f), hc_tema_mix($bg2, $ciano, 0.14 * $f)];
        if (!$testi || array_reduce($testi, fn($ok, $t) => $ok && hc_tema_minimo($t, $fondi) >= HC_TEMA_TESTO, true)) { $tinta = $f; break; }
    }
    $e = fn($c) => hc_tema_esa($c);
    return ['var' => ['--ciano' => $e($ciano), '--ciano-rgb' => hc_tema_tre($ciano), '--viola' => $e($viola), '--viola-rgb' => hc_tema_tre($viola),
        '--primario-chiaro' => $e($ch), '--primario-scuro' => $e($scu), '--hc-su-primario' => $e($su), '--hc-su-ciano' => $e($suCiano), '--hc-tinta' => (string)$tinta],
        'misure' => ['accento' => round(hc_tema_minimo($ciano, $base), 2), 'pulsante' => round(hc_tema_minimo($su, [$ch, $scu]), 2), 'grafico' => round(hc_tema_minimo($viola, $base), 2)]];
}

/**
 * Il <style id="hc-agenzia"> per la testa delle pagine ('' senza agenzia): i colori misurati (se c'è un colore) e, per il cliente,
 * testata e piede del sito della console nascosti (restano il contenuto, "Vai al contenuto" e le finestre della console).
 */
function hc_agenzia_testa(): string {
    $t = hc_agenzia_di();
    if (!$t) return '';
    $out = 'body>*:not(main):not(.salta):not(script):not(style):not(link):not(dialog):not(template){display:none!important}';
    $v = hc_agenzia_valori($t);
    if ($v['colore'] !== '') {
        try {
            $tema = function_exists('hc_tema_di') ? hc_tema_di($t) : '';
            $c = hc_agenzia_colori($v['colore'], $tema);
            if ($c) {
                $righe = [];
                foreach ($c['var'] as $k => $x) $righe[] = "$k:$x";
                $out .= ':root{' . implode(';', $righe) . '}.btn-viola{color:var(--hc-su-primario)}';
            }
        } catch (Throwable $e) { error_log('hubble: colore dell\'agenzia: ' . $e->getMessage()); }
    }
    return '<style id="hc-agenzia" data-agenzia="' . (int)$t['id'] . '">' . str_replace('</', '<\/', $out) . '</style>';
}

/** Il marchio nella barra (al posto della parola Hubble): logo e nome dell'agenzia, oppure ''. */
function hc_agenzia_barra(): string {
    $t = hc_agenzia_di();
    if (!$t) return '';
    $v = hc_agenzia_valori($t);
    return '<a href="/hubble/" class="hc-marchio hc-marchio-agenzia" id="hc-agenzia-marchio">' . ($v['logo'] !== '' ? '<img src="' . h($v['logo']) . '" alt="" class="hc-agenzia-logo">' : '') . '<span>' . h($v['nome']) . '</span></a>';
}

/** I recapiti dell'assistenza in fondo alle pagine del cliente ('' senza agenzia o senza recapiti). */
function hc_agenzia_piede(): string {
    $t = hc_agenzia_di();
    if (!$t) return '';
    $v = hc_agenzia_valori($t);
    $p = [];
    if ($v['email'] !== '') $p[] = '<a href="mailto:' . h($v['email']) . '">' . h($v['email']) . '</a>';
    if ($v['sito'] !== '') $p[] = '<a href="' . h($v['sito']) . '" rel="noopener noreferrer" target="_blank">' . h(preg_replace('~^https?://~', '', rtrim($v['sito'], '/'))) . '</a>';
    return '<p class="hc-agenzia-piede" id="hc-agenzia-piede">Assistenza di <b>' . h($v['nome']) . '</b>' . ($p ? ': ' . implode(' &middot; ', $p) : '') . '</p>';
}

/**
 * Per l'email al cliente (invito, rapporto mensile): [intestazione HTML, firma HTML, colore del pulsante o '', Reply-To, nome] del
 * tecnico se ha il marchio attivo, altrimenti null.
 */
function hc_agenzia_email(array $tecnico): ?array {
    if (!hc_marchio_sbloccato($tecnico) || ($tecnico['stato'] ?? '') !== 'attivo') return null;
    $v = hc_agenzia_valori($tecnico);
    $logo = (string)($tecnico['marchio_logo'] ?? '') !== '' ? hc_logo_url($tecnico, true) : '';
    $testa = ($logo !== '' ? '<img src="' . h($logo) . '" alt="' . h('Logo di ' . $v['nome']) . '" style="max-height:48px;max-width:220px;vertical-align:middle;margin-right:12px;background:#fff;border-radius:6px;padding:4px">' : '') . h($v['nome']);
    $firma = '<p style="margin:24px 0 0">' . h($v['nome']) . ($v['email'] !== '' ? '<br><a href="mailto:' . h($v['email']) . '">' . h($v['email']) . '</a>' : '')
        . ($v['sito'] !== '' ? '<br><a href="' . h($v['sito']) . '">' . h(preg_replace('~^https?://~', '', rtrim($v['sito'], '/'))) . '</a>' : '') . '</p>';
    // Il pulsante dell'email: il colore dell'agenzia, scurito finché il testo bianco ci sta sopra a 4,5 a 1.
    $btn = '';
    if ($v['colore'] !== '' && ($c = hc_tema_rgb($v['colore']))) $btn = hc_tema_esa(hc_tema_sposta($c, [[255, 255, 255]], fn($y) => hc_tema_contrasto($y, [255, 255, 255]) >= HC_TEMA_TESTO, [0, 0, 0]));
    return ['intestazione' => $testa, 'firma' => $firma, 'colore' => $btn, 'rispondi' => $v['email'], 'nome' => hc_testo($v['nome'], 80)];
}

/** L'intestazione From con il nome dell'agenzia e l'indirizzo del mittente del sito (per la consegna). '' se non si può. */
function hc_agenzia_from(string $nome): string {
    if (!function_exists('posta_mittente') || !function_exists('posta_nome_indirizzo')) return '';
    try { [$ind] = posta_mittente(); } catch (Throwable $e) { return ''; }
    return $ind !== '' ? 'From: ' . posta_nome_indirizzo($nome, $ind) . "\r\n" : '';
}

/**
 * Per il tecnico, sotto la barra: nell'anteprima la striscia che lo dice (e come uscirne); con il marchio attivo "Il tuo cliente vede:
 * <agenzia>" con il link all'anteprima della pagina aperta. Niente per il cliente e per chi non ha il marchio (fuori dall'anteprima).
 */
function hc_agenzia_striscia(array $a): string {
    if (($a['ruolo'] ?? '') !== 'tecnico') return '';
    $qui = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/hubble/'), PHP_URL_PATH);
    $b = cms_sito_base();
    if ($b !== '' && str_starts_with($qui, $b . '/')) $qui = substr($qui, strlen($b));
    if (!preg_match('~^/hubble/[a-z0-9/-]*$~', $qui)) $qui = '/hubble/';
    $acc = hc_account((int)$a['id']) ?? $a;
    $nome = hc_agenzia_valori($acc)['nome'];
    if (!empty($GLOBALS['hc_agenzia_prova'])) {
        return '<div class="hc-scadenza hc-scad-normale hc-agenzia-striscia" id="hc-anteprima-cliente" role="status"><span class="hc-scad-segno" aria-hidden="true">i</span>'
            . '<p class="hc-scad-testo"><b>Anteprima:</b> così il tuo cliente vede questa pagina con il marchio di ' . h($nome) . '.'
            . (hc_marchio_sbloccato($acc) ? '' : ' Il marchio dell\'agenzia non è attivo: oggi i tuoi clienti vedono ancora Hubble.') . '</p>'
            . '<a class="btn btn-filo" href="' . h($qui) . '">Esci dall\'anteprima</a>' . (hc_marchio_sbloccato($acc) ? '' : '<a class="btn btn-viola" href="/hubble/licenze/#hc-lic-hubble_marchio">Sblocca</a>') . '</div>';
    }
    if (!hc_marchio_sbloccato($acc)) return '';
    return '<p class="hc-agenzia-vede" id="hc-cliente-vede">Il tuo cliente vede: <b>' . h($nome) . '</b> &middot; <a href="' . h($qui) . '?come=cliente">Guarda l\'anteprima</a> &middot; <a href="/hubble/marchio/">Cambia il marchio</a></p>';
}

/**
 * La sezione "Il marchio dell'agenzia" di /hubble/marchio/: stato del blocco (con Sblocca e Chiedi una prova se non è attivo, niente
 * acquisto se è in omaggio), una scheda d'anteprima con logo, nome e colore misurati e il link all'anteprima della console.
 */
function hc_agenzia_sezione(array $t): string {
    $v = hc_agenzia_valori($t);
    $l = hc_licenza_stato($t);
    $attivo = hc_marchio_sbloccato($t);
    $omaggio = function_exists('hc_lic_blocco_omaggio') && hc_lic_blocco_omaggio($l, 'hubble_marchio');
    $h = '<section class="modulo hc-modulo hc-agenzia" id="hc-agenzia" aria-labelledby="hc-agenzia-t"><h2 id="hc-agenzia-t">Il marchio dell\'agenzia</h2>';
    if ($attivo) {
        $h .= '<p class="hc-lic-riga">' . hc_segno('ok') . ' <b>' . ($omaggio ? 'Omaggio' : ($l['prova'] ? 'In prova' : 'Attivo')) . '</b>: i tuoi clienti vedono la console, gli inviti e il rapporto del mese con il nome <b>' . h($v['nome']) . '</b> al posto di Hubble.'
            . ($l['scade'] !== '' && !hc_lic_senza_data($l['scade']) ? ' Fino al ' . h(hc_data_it($l['scade'])) . '.' : '') . '</p>';
    } else {
        $h .= '<p class="hc-lic-riga">' . hc_segno('neutro') . ' <b>Non attivo</b>: i tuoi clienti vedono la console con il nome Hubble. Con il marchio dell\'agenzia vedono il nome, il logo e il colore del tuo studio (puoi già scriverli qui sotto: li salviamo e partono appena lo sblocchi).</p>'
            . '<p class="hc-azioni">' . (function_exists('hc_lic_link') ? hc_lic_link('acquista', 'hubble_marchio', 'Sblocca', 'btn btn-viola', 'hc-sblocca') . hc_lic_link('prova', 'hubble_marchio', 'Chiedi una prova', 'btn btn-filo', 'hc-prova-marchio') : '') . '</p>';
    }
    // La scheda d'anteprima: i colori misurati come nella console.
    $stile = '';
    $misure = '';
    if ($v['colore'] !== '' && ($c = hc_agenzia_colori($v['colore'], function_exists('hc_tema_di') ? hc_tema_di($t) : ''))) {
        $stile = ' style="--ag-accento:' . h($c['var']['--ciano']) . ';--ag-p1:' . h($c['var']['--primario-chiaro']) . ';--ag-p2:' . h($c['var']['--primario-scuro']) . ';--ag-su:' . h($c['var']['--hc-su-primario']) . '"';
        $misure = '<p class="hc-aiuto" id="hc-agenzia-misure">Contrasto: testo e link ' . h(number_format($c['misure']['accento'], 1, ',', '')) . ' a 1, pulsanti ' . h(number_format($c['misure']['pulsante'], 1, ',', '')) . ' a 1 (serve almeno 4,5).'
            . (strtolower($c['var']['--ciano']) !== strtolower($v['colore']) ? ' Il tuo colore lo abbiamo ritoccato un poco perché si legga bene.' : '') . '</p>';
    }
    $h .= '<div class="hc-agenzia-scheda"' . $stile . ' id="hc-agenzia-scheda" aria-label="Anteprima del marchio dell\'agenzia"><div class="hc-agenzia-scheda-barra">' . ($v['logo'] !== '' ? '<img src="' . h($v['logo']) . '" alt="">' : '') . '<b>' . h($v['nome']) . '</b></div>'
        . '<p class="hc-agenzia-scheda-occhiello">' . h($v['nome']) . '</p><p class="hc-agenzia-scheda-titolo">I siti che segui</p><span class="hc-agenzia-scheda-btn">Apri il rapporto</span>'
        . '<p class="hc-agenzia-scheda-piede">Assistenza di ' . h($v['nome']) . ($v['email'] !== '' ? ': ' . h($v['email']) : '') . '</p></div>' . $misure
        . '<p><a class="btn btn-filo" href="/hubble/?come=cliente" id="hc-anteprima">Guarda l\'anteprima della console</a></p></section>';
    return $h;
}
