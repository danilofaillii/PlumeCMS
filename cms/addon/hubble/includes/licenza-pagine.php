<?php
/**
 * Hubble, la console (2.71.0): le pagine della licenza del tecnico.
 *
 *   /hubble/licenze/        la licenza dell'account (siti in più, marchio dell'agenzia) con "Acquista o rinnova", "Chiedi una prova",
 *                           "Controlla adesso" e "Incolla una licenza"; sotto, la licenza di ogni sito collegato dal suo rapporto
 *                           ("non nota" per i siti prima della 2.71.0) con "Acquista per questo sito". Il cliente: 403.
 *   /hubble/licenze/vai/    GET con il gettone della pagina (_ht): segna l'attesa (per 30 giorni il giro quotidiano chiede la licenza
 *                           anche senza averne una) e porta al sito ufficiale. Un link e non un modulo: la CSP del sito ha form-action 'self'
 *                           (trappola della 2.68.0). Senza gettone giusto: torna alla pagina, niente attesa.
 * Il pagamento sta solo sul sito ufficiale; qui nessun prezzo. Manuale tecnico, capitolo 72.
 */
require_once __DIR__ . '/licenza.php';
require_once __DIR__ . '/agenzia.php';

/** Il gettone dei link verso il sito ufficiale: lo stesso del modulo della pagina (hc_csrf), controllato senza Origin (è un GET). */
function hc_lic_gettone_ok(mixed $t): bool {
    return is_string($t) && strlen($t) === 40 && hash_equals(hc_csrf(), $t);
}

/** Il link interno che segna l'attesa e porta al sito ufficiale (dove = acquista|prova; blocco facoltativo). */
function hc_lic_link(string $dove, string $blocco, string $testo, string $classe, string $id = ''): string {
    $u = '/hubble/licenze/vai/?' . http_build_query(['dove' => $dove] + ($blocco !== '' ? ['blocco' => $blocco] : []) + ['_ht' => hc_csrf()], '', '&amp;');
    return '<a class="' . h($classe) . '" href="' . $u . '" target="_blank" rel="noopener"' . ($id !== '' ? ' id="' . h($id) . '"' : '') . '>' . h($testo) . '<span class="sr-solo"> (si apre il sito ufficiale in una scheda nuova)</span></a>';
}

/** Segno e parola dello stato (mai solo il colore). */
function hc_lic_segno(array $l): string {
    [$liv, $parola] = match (true) {
        $l['stato'] === 'attiva' && !empty($l['omaggio']) => ['ok', 'Licenza omaggio'],
        $l['stato'] === 'attiva' && $l['prova'] => ['ok', 'Licenza di prova'],
        $l['stato'] === 'attiva' => ['ok', 'Attiva'],
        $l['stato'] === 'tolleranza' => ['attenzione', 'Scaduta da poco'],
        $l['stato'] === 'scaduta' => ['errore', 'Scaduta'],
        $l['stato'] === 'revocata' => ['errore', $l['sospesa'] ? 'Sospesa' : 'Revocata'],
        default => ['neutro', 'Nessuna licenza'],
    };
    return '<span class="hc-lic-stato hc-lic-' . $liv . '">' . hc_segno($liv) . ' <b>' . h($parola) . '</b></span>';
}

/** Un blocco della licenza dell'account è in omaggio (e attivo): niente "Acquista o rinnova" per lui. */
function hc_lic_blocco_omaggio(array $l, string $b): bool {
    return !empty($l['omaggio']) && in_array($l['stato'], ['attiva', 'tolleranza'], true) && in_array($b, $l['blocchi'], true);
}

function hc_pagina_licenze(array $q, bool $post): never {
    $a = hc_richiedi('/hubble/licenze/');
    if ($a['ruolo'] !== 'tecnico') hc_html('Licenze', hc_riquadro('Licenze', '<p>Le licenze le gestisce il tecnico che segue i tuoi siti: il tuo account è da cliente, in sola lettura.</p><p><a href="/hubble/">&larr; Torna ai siti</a></p>'), 403);
    $id = (int)$a['id'];
    $msg = ''; $err = '';
    if ($post) {
        $az = hc_post('azione', 20);
        try {
            if ($az === 'controlla') {
                if (!sicurezza_limite('hubble-licenza:' . $id, 10, 3600)) throw new RuntimeException('Hai già controllato molte volte nell\'ultima ora. Riprova più tardi.');
                $r = hc_licenza_chiedi(hc_account($id) ?? $a);
                if ($r['esito'] === 'ok') $msg = $r['testo']; else $err = $r['testo'];
            } elseif ($az === 'incolla') {
                if (!sicurezza_limite('hubble-licenza-incolla:' . $id, 20, 3600)) throw new RuntimeException('Troppi tentativi nell\'ultima ora. Riprova più tardi.');
                $t = hc_post('licenza', HC_LIC_MAX_TESTO + 200);
                if (trim($t) === '') throw new RuntimeException('Incolla il testo della licenza: comincia con PLUMELIC1.');
                $st = hc_licenza_salva(hc_account($id) ?? $a, $t);
                $msg = 'Licenza salvata: ' . hc_licenza_frase($st) . '.';
            } else throw new RuntimeException('Richiesta non valida.');
        } catch (RuntimeException $e) { $err = $e->getMessage(); }
        unset($GLOBALS['hc_lic']);
    }
    $acc = hc_account($id) ?? $a;
    $l = hc_licenza_stato($acc);
    $c = hc_licenza_controllo($acc);
    $lim = hc_limite($acc);
    $siti = hc_conta_siti($id);
    $h = '<p><a href="/hubble/">&larr; Torna ai siti</a></p>'
        . '<p>Il tuo account collega <b>' . HC_SITI_GRATIS . ' siti gratis</b>. Con la licenza di Hubble ne colleghi di più e i tuoi clienti vedono la console con il nome e i colori della tua agenzia. Si acquista sul sito ufficiale di plumeCMS: la licenza arriva qui da sola.</p>';
    // La licenza dell'account
    $h .= '<section class="modulo hc-modulo hc-lic" id="hc-lic-account" aria-labelledby="hc-lic-t"><h2 id="hc-lic-t">La licenza del tuo account</h2>'
        . '<p class="hc-lic-riga">' . hc_lic_segno($l) . ($l['stato'] !== 'nessuna' ? ' <span id="hc-lic-frase">' . h(ucfirst(hc_licenza_frase($l))) . '</span>' : '') . '</p>';
    if ($l['errore'] !== '') $h .= '<p class="hc-avviso" role="status"><span class="hc-segno" aria-hidden="true">!</span> La licenza salvata non è valida per questo account: ' . h($l['errore']) . '</p>';
    if ($l['prova'] && in_array($l['stato'], ['attiva', 'tolleranza'], true)) $h .= '<p class="hc-aiuto" id="hc-lic-prova">È una licenza di prova: alla fine della prova i siti in più e il marchio si spengono subito, senza giorni di tolleranza.</p>';
    $h .= '<p>Siti che puoi collegare: <b id="hc-lic-limite">' . $lim . '</b>; collegati adesso: ' . $siti . '.' . '</p>'
        . '<div class="hc-lic-blocchi">';
    foreach (HC_LIC_BLOCCHI as $b) {
        $attivo = in_array($b, $l['blocchi'], true);
        $omaggio = hc_lic_blocco_omaggio($l, $b);
        $descr = $b === 'hubble_siti' ? 'Più dei ' . HC_SITI_GRATIS . ' siti gratis' . ($attivo ? ': ' . (int)$l['siti_extra'] . ' in più, ' . (HC_SITI_GRATIS + (int)$l['siti_extra']) . ' in tutto.' : '.')
            : 'I tuoi clienti vedono la console, gli inviti e il rapporto del mese con il nome, il logo e il colore della tua agenzia.';
        $stato = $omaggio ? 'Omaggio' : ($attivo ? ($l['prova'] ? 'In prova' : 'Attivo') : 'Non attivo');
        $h .= '<div class="hc-lic-blocco" id="hc-lic-' . h($b) . '"><h3>' . h(HC_LIC_NOMI[$b]) . '</h3><p>' . h($descr) . '</p><p class="hc-lic-bstato">' . hc_segno($attivo ? 'ok' : 'neutro') . ' <b>' . h($stato) . '</b></p>';
        if (!$omaggio) {
            $h .= '<p class="hc-azioni">' . hc_lic_link('acquista', $b, $attivo ? 'Rinnova' : 'Acquista', 'btn btn-viola', 'hc-acquista-' . $b);
            if (!$attivo) $h .= hc_lic_link('prova', $b, 'Chiedi una prova', 'btn btn-filo', 'hc-prova-' . $b);
            $h .= '</p>';
        }
        $h .= '</div>';
    }
    $h .= '</div>';
    if (!($l['omaggio'] && hc_lic_blocco_omaggio($l, 'hubble_siti') && hc_lic_blocco_omaggio($l, 'hubble_marchio'))) {
        $h .= '<p class="hc-azioni">' . hc_lic_link('acquista', '', 'Acquista o rinnova', 'btn btn-viola', 'hc-acquista') . hc_lic_link('prova', '', 'Chiedi una prova', 'btn btn-filo', 'hc-prova') . '</p>';
    }
    $h .= '<form method="post" action="/hubble/licenze/" class="hc-lic-controlla">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="controlla"><button class="btn btn-filo" type="submit" id="hc-controlla">Controlla adesso</button>'
        . '<span class="hc-aiuto">La console lo fa da sola ogni giorno.' . (!empty($c['quando']) ? ' Ultimo controllo: ' . h(hc_data(date('Y-m-d H:i:s', (int)$c['quando']))) . (($c['esito'] ?? '') === 'errore' ? ' (non riuscito)' : '') . '.' : '') . '</span></form>'
        . '<details class="hc-lic-incolla"><summary>Incolla una licenza</summary><form method="post" action="/hubble/licenze/" id="hc-incolla">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="incolla">'
        . '<label for="hc-licenza-testo"><span>Il testo della licenza</span><textarea id="hc-licenza-testo" name="licenza" rows="4" maxlength="' . HC_LIC_MAX_TESTO . '" spellcheck="false" autocomplete="off" aria-describedby="hc-licenza-aiuto"></textarea>'
        . '<small class="hc-aiuto" id="hc-licenza-aiuto">Serve solo se te l\'abbiamo mandata per email: di solito arriva da sola. Comincia con PLUMELIC1.</small></label>'
        . '<p class="hc-azioni"><button class="btn btn-filo" type="submit">Salva la licenza</button></p></form></details></section>';
    // I siti collegati
    $righe = '';
    foreach (hc_siti_di($acc) as $s) {
        if ($s['ruolo_qui'] !== 'proprietario') continue;
        $ls = hc_licenza_sito($s);
        if (!$ls) $stato = '<span class="hc-lic-stato hc-lic-grigio">' . hc_segno('neutro') . ' <b>Non nota</b></span> <small class="hc-aiuto">il sito non la manda ancora (si vede dalla 2.71.0)</small>';
        else {
            $p = match (true) {
                $ls['stato'] === 'attiva' && $ls['omaggio'] => ['ok', 'Omaggio'],
                $ls['stato'] === 'attiva' && $ls['prova'] => ['ok', 'Di prova' . ($ls['scade'] !== '' ? ' fino al ' . hc_data_it($ls['scade']) : '')],
                $ls['stato'] === 'attiva' => ['ok', 'Attiva' . ($ls['scade'] !== '' && !hc_lic_senza_data($ls['scade']) ? ' fino al ' . hc_data_it($ls['scade']) : '')],
                $ls['stato'] === 'tolleranza' => ['attenzione', 'Scaduta da poco' . ($ls['tolleranza_fino'] !== '' ? ', valida fino al ' . hc_data_it($ls['tolleranza_fino']) : '')],
                $ls['stato'] === 'scaduta' => ['errore', 'Scaduta' . ($ls['scade'] !== '' ? ' il ' . hc_data_it($ls['scade']) : '')],
                $ls['stato'] === 'revocata' => ['errore', 'Revocata'],
                default => ['neutro', 'Gratis, senza licenza'],
            };
            $stato = '<span class="hc-lic-stato hc-lic-' . $p[0] . '">' . hc_segno($p[0]) . ' <b>' . h($p[1]) . '</b></span>' . ($ls['blocchi'] ? ' <small>' . h(hc_lic_blocchi_sito($ls['blocchi'])) . '</small>' : '');
        }
        $compra = $ls && $ls['omaggio'] && $ls['stato'] === 'attiva' ? '' : '<a class="hc-link" href="' . h(hc_lic_url_sito($s)) . '" target="_blank" rel="noopener">Acquista per questo sito<span class="sr-solo"> ' . h((string)$s['nome']) . ' (si apre il sito ufficiale)</span></a>';
        $righe .= '<tr data-sito="' . h($s['sito_id']) . '"><td><a href="/hubble/sito/' . h($s['sito_id']) . '/">' . h((string)$s['nome']) . '</a><br><small>' . h((string)$s['sito_url']) . '</small></td><td>' . $stato . '</td><td>' . $compra . '</td></tr>';
    }
    $h .= '<section class="hc-lic-siti" id="hc-lic-siti" aria-labelledby="hc-lic-siti-t"><h2 id="hc-lic-siti-t">La licenza dei tuoi siti</h2>'
        . '<p>Ogni sito plumeCMS ha la sua licenza (le funzioni in più del sito): la vedi qui dall\'ultimo rapporto del sito.</p>'
        . ($righe !== '' ? '<div class="hc-tabella-scorre"><table class="hc-tabella"><thead><tr><th scope="col">Sito</th><th scope="col">Licenza</th><th scope="col"><span class="sr-solo">Azione</span></th></tr></thead><tbody>' . $righe . '</tbody></table></div>'
            : '<p>Non hai ancora siti collegati.</p>') . '</section>';
    hc_html('Licenze', hc_riquadro('Licenze', $h, $post ? $msg : hc_messaggio($q), $err, true));
}

/** /hubble/licenze/vai/: segna l'attesa e porta al sito ufficiale. Solo il tecnico, solo con il gettone giusto. */
function hc_pagina_licenze_vai(array $q): never {
    $a = hc_richiedi('/hubble/licenze/');
    if ($a['ruolo'] !== 'tecnico') sito_vai('/hubble/', 303);
    if (!hc_lic_gettone_ok($q['_ht'] ?? null)) sito_vai('/hubble/licenze/', 303);
    $blocco = is_string($q['blocco'] ?? null) && in_array($q['blocco'], HC_LIC_BLOCCHI, true) ? $q['blocco'] : '';
    $dove = ($q['dove'] ?? '') === 'prova' ? 'prova' : 'acquista';
    hc_licenza_attesa((int)$a['id']);
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    sito_vai($dove === 'prova' ? hc_lic_url_prova($a, $blocco) : hc_lic_url_acquisto($a, $blocco), 303);
}

/** Accanto a "Chiedi più siti": "Acquista siti in più" e "Chiedi una prova" (niente se i siti in più sono in omaggio). */
function hc_lic_azioni_piu_siti(array $a): string {
    $l = hc_licenza_stato($a);
    if (hc_lic_blocco_omaggio($l, 'hubble_siti')) return '<p class="hc-aiuto" id="hc-piu-omaggio">I siti in più del tuo account sono in omaggio: ' . h(hc_licenza_frase($l)) . '.</p>';
    return '<div class="hc-lic-piu" id="hc-lic-piu"><p>Puoi anche acquistare subito i siti in più sul sito ufficiale (la licenza arriva qui da sola), oppure provarli gratis per qualche giorno.</p><p class="hc-azioni">'
        . hc_lic_link('acquista', 'hubble_siti', 'Acquista siti in più', 'btn btn-viola', 'hc-acquista-piu') . hc_lic_link('prova', 'hubble_siti', 'Chiedi una prova', 'btn btn-filo', 'hc-prova-piu') . '</p></div>';
}
