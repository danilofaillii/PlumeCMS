<?php
/**
 * Hubble, la console (2.53.0): le pagine del Riepilogo e della sezione Siti. Il motore sta in includes/lanci.php.
 *
 *   /hubble/                              (con l'accesso) il Riepilogo: numeri in evidenza, grafici fatti in casa (SVG e CSS, niente
 *                                         librerie), "Da fare adesso"; i siti oltre il limite fuori dai numeri, contati in una riga
 *   /hubble/siti/?f=&q=&lancio=           i siti con i filtri (tutti, con un aggiornamento, con problemi, da sistemare, da migliorare,
 *                                         non raggiungibili) e la ricerca, la selezione e l'aggiornamento in blocco; il lancio in corso
 *                                         in cima, il registro dei lanci in fondo, "Collega un sito" (prima nella home)
 *   /hubble/siti/aggiorna/                POST (solo il tecnico proprietario): senza "conferma" la pagina di conferma con i siti e la
 *                                         versione di arrivo; con "conferma" scrive il lancio e torna a /hubble/siti/?lancio=N
 *   /hubble/siti/pulisci/                 POST (2.59.0, solo il tecnico proprietario): "Pulisci i selezionati"; senza "conferma" la pagina
 *                                         di conferma con quanto si libera per sito e in totale, con "conferma" il lancio di pulizia
 *   /hubble/siti/lancio/<n>/              GET: lo stato del lancio in JSON (e un giro della coda di quell'account); solo il suo tecnico
 *   /hubble/siti/lancio/<n>/riprova/      POST: "Riprova i falliti"
 *
 * Il cliente (sola lettura) vede il Riepilogo e i Siti dei soli siti a cui è invitato, senza caselle né pulsanti; i POST e lo stato dei
 * lanci gli rispondono 403. Ogni testo che arriva dai siti passa da h() (nomi anche dentro i grafici: <title> e testi alternativi).
 */
require_once __DIR__ . '/lanci.php';

// ------------------------------------------------------------ Grafici fatti in casa

/** Una percentuale leggibile: "99,8%". */
function hc_pc(float $v, int $cifre = 1): string {
    return number_format($v, $v >= 99.95 || $v == floor($v) ? 0 : $cifre, ',', '.') . '%';
}

/**
 * La ciambella dello stato dei siti: SVG con un arco per stato (pathLength 100) e la legenda con segno, parola e numero, che dice anche
 * a chi non vede i colori quanti siti ci sono per stato. $voci: [[chiave, parola, n]].
 */
function hc_ciambella(array $voci, int $totale, string $titolo, string $id): string {
    $tot = max(1, array_sum(array_column($voci, 2)));
    $archi = ''; $da = 0.0; $alt = [];
    foreach ($voci as [$k, $parola, $n]) {
        if ($n <= 0) continue;
        $quota = $n * 100 / $tot;
        $archi .= '<circle class="hc-c-arco hc-c-' . h($k) . '" cx="60" cy="60" r="46" pathLength="100" stroke-dasharray="' . round($quota, 3) . ' ' . round(100 - $quota, 3) . '" stroke-dashoffset="' . round(-$da, 3) . '"><title>' . h($parola . ': ' . $n) . '</title></circle>';
        $da += $quota;
        $alt[] = $n . ' ' . mb_strtolower($parola);
    }
    $leg = '';
    foreach ($voci as [$k, $parola, $n]) {
        $liv = ['errore' => 'errore', 'attenzione' => 'attenzione', 'ok' => 'ok', 'attesa' => 'neutro'][$k] ?? 'neutro';
        $leg .= '<li class="hc-leg-' . h($k) . '">' . hc_segno($liv) . '<span class="hc-leg-nome">' . h($parola) . '</span><b>' . (int)$n . '</b><span class="hc-leg-pc">' . h($totale ? hc_pc($n * 100 / $totale, 0) : '0%') . '</span></li>';
    }
    $etichetta = $titolo . ': ' . $totale . ($totale === 1 ? ' sito' : ' siti') . ($alt ? ', ' . implode(', ', $alt) : '');
    return '<div class="hc-ciambella"><svg viewBox="0 0 120 120" role="img" aria-labelledby="' . h($id) . '-t"><title id="' . h($id) . '-t">' . h($etichetta) . '</title>'
        . '<circle class="hc-c-fondo" cx="60" cy="60" r="46"></circle><g transform="rotate(-90 60 60)">' . $archi . '</g>'
        . '<text x="60" y="58" class="hc-c-n" text-anchor="middle">' . $totale . '</text><text x="60" y="76" class="hc-c-sotto" text-anchor="middle">' . ($totale === 1 ? 'sito' : 'siti') . '</text></svg>'
        . '<ul class="hc-legenda">' . $leg . '</ul></div>';
}

/** Barre orizzontali con il numero scritto accanto (versioni, certificati). $voci: [[nome, n, classe del colore]]. */
function hc_barre_n(array $voci, string $etichetta, int $base = 0): string {
    $max = max(1, $base, ...array_map(fn($v) => (int)$v[1], $voci ?: [[0, 0]]));
    $h = '<ul class="hc-gbarre" aria-label="' . h($etichetta) . '">';
    foreach ($voci as $v) {
        $p = (int)round((int)$v[1] * 100 / $max);
        $h .= '<li><span class="hc-gb-nome">' . h((string)$v[0]) . '</span><span class="hc-gb-n">' . (int)$v[1] . '</span><span class="hc-gb-riga" aria-hidden="true"><span class="hc-gb-' . h($v[2] ?? 'base') . '" style="width:' . $p . '%"></span></span></li>';
    }
    return $h . '</ul>';
}

/** La disponibilità degli ultimi 30 giorni: una barra al giorno (SVG) e la tabella giorno per giorno, che si apre. */
function hc_grafico_online(array $giorni): string {
    $c = 0; $su = 0; $barre = ''; $righe = ''; $i = 0; $n = count($giorni); $L = 600; $A = 110; $w = $L / max(1, $n);
    foreach ($giorni as $g => [$ctrl, $ok]) {
        $c += $ctrl; $su += $ok;
        $pc = $ctrl ? $ok * 100 / $ctrl : null;
        $giorno = date('d/m', strtotime($g));
        $cl = $pc === null ? 'vuoto' : ($pc >= 99 ? 'ok' : ($pc >= 95 ? 'attenzione' : 'errore'));
        $hh = $pc === null ? 3 : max(3, (int)round($pc * ($A - 6) / 100));
        $testo = $pc === null ? $giorno . ': nessun controllo' : $giorno . ': online ' . hc_pc($pc) . ' dei controlli';
        $barre .= '<rect class="hc-o-' . $cl . '" x="' . round($i * $w + 1, 1) . '" y="' . ($A - $hh) . '" width="' . round(max(1, $w - 2), 1) . '" height="' . $hh . '"><title>' . h($testo) . '</title></rect>';
        $righe .= '<tr><td>' . h($giorno) . '</td><td>' . ($pc === null ? 'nessun controllo' : h(hc_pc($pc))) . '</td><td>' . (int)$ctrl . '</td></tr>';
        $i++;
    }
    if (!$c) return '<p class="hc-vuoto">Ancora nessun controllo online: la console apre la home dei siti ogni ' . HC_MINUTI_ONLINE . ' minuti, i primi numeri arrivano entro pochi minuti.</p>';
    $media = $su * 100 / $c;
    return '<p class="hc-g-grande"><b>' . h(hc_pc($media)) . '</b> <span>dei controlli con i siti online, negli ultimi 30 giorni</span></p>'
        . '<figure class="hc-grafico hc-g-online"><svg viewBox="0 0 ' . $L . ' ' . $A . '" preserveAspectRatio="none" role="img" aria-label="' . h('Disponibilità giorno per giorno negli ultimi 30 giorni, media ' . hc_pc($media)) . '">' . $barre . '</svg>'
        . '<figcaption>Una barra al giorno: piena = sempre online. <span class="hc-o-chiave">' . hc_segno('ok') . 'dal 99%</span> <span class="hc-o-chiave">' . hc_segno('attenzione') . 'dal 95%</span> <span class="hc-o-chiave">' . hc_segno('errore') . 'sotto il 95%</span></figcaption></figure>'
        . '<details class="hc-g-tabella"><summary>I numeri giorno per giorno</summary><table><thead><tr><th scope="col">Giorno</th><th scope="col">Online</th><th scope="col">Controlli</th></tr></thead><tbody>' . $righe . '</tbody></table></details>';
}

/** I problemi per categoria: per ogni categoria quanti siti hanno qualcosa da sistemare e quanti da migliorare (barra divisa e parole). */
function hc_grafico_categorie(array $cat, int $siti): string {
    $h = '<ul class="hc-gcat">';
    foreach ($cat as $k => $c) {
        $e = (int)$c['errore']; $at = (int)$c['attenzione'];
        $pe = $siti ? round($e * 100 / $siti, 1) : 0; $pa = $siti ? round($at * 100 / $siti, 1) : 0;
        $parole = $e || $at ? implode(', ', array_filter([$e ? $e . ' da sistemare' : '', $at ? $at . ' da migliorare' : ''])) : 'nessun problema';
        $h .= '<li id="hc-cat-' . h($k) . '"><span class="hc-gb-nome">' . h($c['nome']) . '</span><span class="hc-gcat-parole">' . h($parole) . '</span>'
            . '<span class="hc-gb-riga" aria-hidden="true">' . ($e ? '<span class="hc-gb-errore" style="width:' . $pe . '%"></span>' : '') . ($at ? '<span class="hc-gb-attenzione" style="width:' . $pa . '%"></span>' : '') . '</span></li>';
    }
    return $h . '</ul>';
}

// ------------------------------------------------------------ Il Riepilogo

function hc_pagina_riepilogo(array $a, array $q): never {
    $tecnico = $a['ruolo'] === 'tecnico';
    $e = hc_etichetta_scelta($a, $q['e'] ?? ''); // 2.62.0: il filtro per etichetta
    $r = hc_riepilogo($a, $e);
    $n = $r['numeri'];
    $titolo = $tecnico ? 'Il riepilogo dei tuoi siti' : 'Il riepilogo dei siti che segui';
    // 2.62.0: ogni link ai siti porta con sé l'etichetta scelta.
    $conE = fn(string $u) => $e && str_starts_with($u, '/hubble/siti/') ? $u . (str_contains($u, '?') ? '&' : '?') . 'e=' . $e : $u;
    $h = hc_barra_etichette($a, $e, fn(int $x) => $x ? '/hubble/?e=' . $x : '/hubble/');
    if ($e && !$r['siti'] && !$r['ridotti']) {
        $et = hc_etichetta((int)$a['id'], $e);
        $h .= '<p class="hc-vuoto" id="hc-riep-vuoto">Nessun sito con l\'etichetta «' . h((string)($et['nome'] ?? '')) . '». Le etichette si mettono ai siti dal loro dettaglio. <a href="/hubble/">Mostra tutti i siti</a>.</p>';
        hc_html('Riepilogo', hc_riquadro($titolo, $h, hc_messaggio($q), '', true));
    }
    if (!$r['siti'] && !$r['ridotti']) {
        $h .= $tecnico
            ? '<p class="hc-vuoto" id="hc-riep-vuoto">Ancora nessun sito collegato: qui vedrai i numeri e i grafici di tutti i tuoi siti. Collega il primo qui sotto (lo trovi sempre anche in Siti).</p>' . hc_sezione_aggiungi($a)
            : '<p class="hc-vuoto" id="hc-riep-vuoto">Ancora nessun sito da vedere: chiedi al tuo tecnico di invitarti dal suo sito nella console.</p>';
        hc_html('Riepilogo', hc_riquadro($titolo, $h, hc_messaggio($q), '', true));
    }
    // I numeri in evidenza: ognuno porta ai siti con quel filtro.
    $tessere = [
        ['tot', 'Siti collegati', $n['siti'], '', '/hubble/siti/', 'i siti che vedi' . ($r['ridotti'] ? ', senza quelli oltre il limite' : '')],
        ['rossi', 'Da sistemare', $n['errore'], 'errore', '/hubble/siti/?f=rossi', 'almeno un semaforo rosso'],
        ['gialli', 'Da migliorare', $n['attenzione'], 'attenzione', '/hubble/siti/?f=gialli', 'almeno un semaforo giallo'],
        ['verdi', 'Tutto a posto', $n['ok'], 'ok', '/hubble/siti/', 'niente da sistemare'],
        ['agg', 'Da aggiornare', $n['aggiornare'], $n['aggiornare'] ? 'attenzione' : 'ok', '/hubble/siti/?f=aggiornare', 'con una versione più nuova disponibile'],
        ['giu', 'Non raggiungibili ora', $n['giu'], $n['giu'] ? 'errore' : 'ok', '/hubble/siti/?f=giu', 'la home non risponde'],
        ['cert', 'Certificati entro 30 giorni', $n['cert30'], $n['cert30'] ? 'attenzione' : 'ok', '#hc-g-cert', 'scaduti o in scadenza'],
    ];
    $h .= hc_riga_ultima(hc_ultima_nota((int)$a['id'])); // 2.53.1
    $h .= '<section class="hc-riep-numeri" aria-labelledby="hc-rn-t"><h2 id="hc-rn-t" class="sr-solo">I numeri in evidenza</h2><ul class="hc-tessere">';
    foreach ($tessere as [$k, $nome, $val, $liv, $link, $spiega]) {
        $h .= '<li class="hc-tessera' . ($liv !== '' ? ' hc-t-' . $liv : '') . '" id="hc-n-' . $k . '"><a href="' . h($conE($link)) . '"><span class="hc-t-nome">' . ($liv !== '' ? hc_segno($liv) : '') . h($nome) . '</span>'
            . '<b class="hc-t-val">' . (int)$val . '</b><span class="hc-t-spiega">' . h($spiega) . '</span></a></li>';
    }
    // 2.59.0: lo spazio che la pulizia sicura libera, solo quando almeno un sito lo dice nel rapporto (dalla 2.59.0).
    if ($n['con_spazio']) {
        $h .= '<li class="hc-tessera hc-t-spazio' . ($n['pulire'] ? ' hc-t-attenzione' : ' hc-t-ok') . '" id="hc-n-spazio"><a href="' . h($conE('/hubble/siti/?f=pulire')) . '"><span class="hc-t-nome">' . hc_segno($n['pulire'] ? 'attenzione' : 'ok') . 'Spazio liberabile</span>'
            . '<b class="hc-t-val">' . h(hc_peso($n['liberabile'])) . '</b><span class="hc-t-spiega">' . h($n['pulire'] ? $n['pulire'] . ($n['pulire'] === 1 ? ' sito da pulire' : ' siti da pulire') . ' (oltre ' . hc_peso(HC_SOGLIA_PULIRE) . ')' : 'con la pulizia sicura, su ' . $n['con_spazio'] . ($n['con_spazio'] === 1 ? ' sito' : ' siti')) . '</span></a></li>';
    }
    // 2.60.0: le copie (solo se almeno un sito le dice) e i domini che scadono entro 30 giorni (solo se ce n'è almeno uno).
    if ($n['con_copie']) {
        $lv = $n['senza_copia'] ? 'attenzione' : 'ok';
        $h .= '<li class="hc-tessera hc-t-' . $lv . '" id="hc-n-copie"><a href="' . h($conE('/hubble/siti/?f=senza_copia')) . '"><span class="hc-t-nome">' . hc_segno($lv) . 'Senza copia da ' . HC_GIORNI_COPIA . ' giorni</span>'
            . '<b class="hc-t-val">' . (int)$n['senza_copia'] . '</b><span class="hc-t-spiega">su ' . $n['con_copie'] . ($n['con_copie'] === 1 ? ' sito che lo dice' : ' siti che lo dicono') . '</span></a></li>';
    }
    if ($n['dom30']) {
        $h .= '<li class="hc-tessera hc-t-attenzione" id="hc-n-dom"><a href="' . h($conE('/hubble/siti/?f=problemi')) . '"><span class="hc-t-nome">' . hc_segno('attenzione') . 'Domini entro 30 giorni</span>'
            . '<b class="hc-t-val">' . (int)$n['dom30'] . '</b><span class="hc-t-spiega">scaduti o in scadenza</span></a></li>';
    }
    $h .= '</ul>';
    if ($n['con_spazio']) $h .= '<p class="hc-aiuto" id="hc-riep-spazio">Peso totale: database ' . h(hc_peso($n['db'])) . ', file ' . h(hc_peso($n['file'])) . ' (' . $n['con_spazio'] . ($n['con_spazio'] === 1 ? ' sito lo dice' : ' siti lo dicono') . ' nel rapporto).</p>';
    if ($n['attesa']) $h .= '<p class="hc-aiuto">' . $n['attesa'] . ($n['attesa'] === 1 ? ' sito aspetta' : ' siti aspettano') . ' il primo rapporto: non ' . ($n['attesa'] === 1 ? 'è' : 'sono') . ' fra i rossi, i gialli o i verdi.</p>';
    // I siti oltre il limite: fuori dai numeri, contati qui.
    if ($r['ridotti']) {
        $sc = $tecnico ? hc_scadenza_stato($a) : null;
        $azione = !$tecnico ? 'I dati tornano quando il tecnico che li segue rinnova.'
            : (hc_richiesta_aperta((int)$a['id']) ? 'La tua richiesta è già arrivata: ti rispondiamo per email.'
                : '<a href="/hubble/piu-siti/?quanti=' . max(HC_RICHIESTA_MIN, hc_conta_siti((int)$a['id'])) . '">' . ($sc ? 'Chiedi il rinnovo' : 'Chiedi più siti') . '</a> per vederli di nuovo qui.');
        $h .= '<p class="hc-avviso hc-riep-oltre" id="hc-riep-oltre"><span class="hc-segno" aria-hidden="true">i</span><span>' . $r['ridotti'] . ($r['ridotti'] === 1 ? ' sito è oltre' : ' siti sono oltre') . ' i siti consentiti'
            . ($tecnico ? ' al tuo account' : ' al tecnico') . ' e non ' . ($r['ridotti'] === 1 ? 'entra' : 'entrano') . ' in questi numeri né nei grafici. ' . $azione . '</span></p>';
    }
    $h .= '</section>';
    // Da fare adesso
    $h .= '<section class="hc-dafare" aria-labelledby="hc-df-t"><h2 id="hc-df-t">Da fare adesso</h2>';
    // 2.62.0: i promemoria arrivati, prima dei siti; "Fatto" li toglie e torna qui.
    if ($r['promemoria']) {
        $oggi = hc_oggi_in(hc_fuso($a));
        $h .= '<ul class="hc-dafare-elenco hc-df-promemoria" id="hc-df-promemoria">';
        foreach (array_slice($r['promemoria'], 0, 10) as $p) {
            $h .= '<li class="hc-df hc-df-attenzione hc-df-pm">' . hc_segno('attenzione') . '<div class="hc-df-testo"><a class="hc-df-nome" href="/hubble/sito/' . h($p['sito_id']) . '/#promemoria">' . h((string)$p['nome']) . '</a>'
                . '<span class="hc-df-perche">Promemoria ' . h(hc_promemoria_da((string)$p['giorno'], $oggi)) . ': ' . h((string)$p['testo']) . '</span></div>'
                . '<form method="post" action="/hubble/sito/' . h($p['sito_id']) . '/" class="hc-df-form">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="promemoria-fatto"><input type="hidden" name="id" value="' . (int)$p['id'] . '"><input type="hidden" name="torna" value="riepilogo">'
                . '<button class="btn btn-filo" type="submit">Fatto<span class="sr-solo">: ' . h((string)$p['testo']) . '</span></button></form></li>';
        }
        $h .= '</ul>' . (count($r['promemoria']) > 10 ? '<p class="hc-altri">Altri ' . (count($r['promemoria']) - 10) . ' promemoria arrivati: li trovi nel dettaglio di ogni sito.</p>' : '');
    }
    if (!$r['dafare']) {
        $h .= '<p class="hc-tutto-ok" id="hc-dafare-vuoto">' . hc_segno('ok') . 'Niente di urgente nei siti: nessun sito giù, nessun semaforo rosso, nessun certificato in scadenza.' . ($n['attenzione'] ? ' <a href="' . h($conE('/hubble/siti/?f=gialli')) . '">Guarda i siti da migliorare</a>.' : '') . '</p>';
    } else {
        $h .= '<ul class="hc-dafare-elenco">';
        foreach (array_slice($r['dafare'], 0, 6) as $s) {
            $b = $s['breve'];
            if ($b['giu']) { $liv = 'errore'; $perche = 'Non raggiungibile: ' . (string)($s['online_motivo'] ?: 'la home non risponde'); }
            elseif ($b['liv'] === 'errore') { $p = array_values(array_filter($b['pb'], fn($x) => $x['liv'] === 'errore'))[0]; $liv = 'errore'; $perche = (HC_CATEGORIE[$p['cat']] ?? '') . ': ' . $p['titolo']; }
            else { $liv = 'attenzione'; $perche = $b['cert'] < 0 ? 'Certificato HTTPS scaduto' : 'Certificato HTTPS che scade fra ' . $b['cert'] . ($b['cert'] === 1 ? ' giorno' : ' giorni'); }
            $altri = count($b['pb']) - 1;
            $h .= '<li class="hc-df hc-df-' . $liv . '">' . hc_segno($liv) . '<div class="hc-df-testo"><a class="hc-df-nome" href="/hubble/sito/' . h($s['sito_id']) . '/">' . h((string)$s['nome']) . '</a>'
                . '<span class="hc-df-perche">' . h($perche) . ($altri > 0 ? ' (+' . $altri . ')' : '') . '</span></div>';
            if ($s['ruolo_qui'] === 'proprietario' && $b['agg'] !== '') {
                $h .= '<form method="post" action="/hubble/siti/aggiorna/" class="hc-df-form" data-hc-lancia>' . hc_csrf_campo() . '<input type="hidden" name="modo" value="selezionati">'
                    . '<input type="hidden" name="sito[]" value="' . h($s['sito_id']) . '" data-hc-nome="' . h((string)$s['nome']) . '" data-hc-da="' . h((string)$s['versione']) . '" data-hc-a="' . h($b['agg']) . '" data-hc-fuori="' . (hc_finestra_aspetta($s, 'aggiorna') ? '1' : '0') . '">'
                    . '<button class="btn btn-filo" type="submit">Aggiorna a ' . h($b['agg']) . '</button></form>';
            }
            $h .= '</li>';
        }
        $h .= '</ul>' . (count($r['dafare']) > 6 ? '<p class="hc-altri"><a href="' . h($conE('/hubble/siti/?f=problemi')) . '">Altri ' . (count($r['dafare']) - 6) . ' siti da guardare</a></p>' : '');
    }
    $h .= '</section>';
    // I grafici
    $statoVoci = [['errore', 'Da sistemare', $n['errore']], ['attenzione', 'Da migliorare', $n['attenzione']], ['ok', 'Tutto a posto', $n['ok']]];
    if ($n['attesa']) $statoVoci[] = ['attesa', 'In attesa del primo rapporto', $n['attesa']];
    // 2.53.1: con l'ultima versione ufficiale nota, "l'ultima" è quella (e verdi solo i siti che ce l'hanno); senza, come prima la più nuova fra i siti.
    $ver = []; $prima = true; $uff = hc_ultima_ufficiale()['versione'];
    foreach ($r['versioni'] as $v => $quanti) {
        $ultima = $uff !== '' ? $v !== 'non nota' && version_compare($v, $uff, '>=') : $prima;
        $ver[] = [$v === 'non nota' ? 'versione non nota' : 'plumeCMS ' . $v . ($ultima ? ($uff !== '' ? ' (l\'ultima)' : ' (la più nuova)') : ''), $quanti, $ultima ? 'ok' : 'base'];
        $prima = false;
    }
    $c = $r['certificati'];
    $cert = [['Scaduti o non validi', $c['scaduti'] + $c['male'], 'errore'], ['Entro 7 giorni', $c['g7'], 'errore'], ['Da 8 a 30 giorni', $c['g30'], 'attenzione'],
        ['Da 31 a 90 giorni', $c['g90'], 'ok'], ['Oltre 90 giorni', $c['oltre'], 'ok'], ['Non ancora letti', $c['ignoto'], 'base']];
    $h .= '<section class="hc-grafici" aria-labelledby="hc-gr-t"><h2 id="hc-gr-t">I grafici</h2><div class="hc-griglia-g">'
        . '<figure class="hc-g" id="hc-g-stato"><figcaption><h3>Lo stato dei siti</h3></figcaption>' . hc_ciambella($statoVoci, $n['siti'], 'Lo stato dei siti', 'hc-cia') . '</figure>'
        . '<figure class="hc-g" id="hc-g-versioni"><figcaption><h3>Le versioni di plumeCMS</h3></figcaption>' . hc_barre_n($ver, 'Siti per versione di plumeCMS') . '<p class="hc-aiuto">' . ($n['aggiornare'] ? '<a href="/hubble/siti/?f=aggiornare">' . $n['aggiornare'] . ($n['aggiornare'] === 1 ? ' sito da aggiornare' : ' siti da aggiornare') . '</a>' : 'Nessun sito con una versione più nuova disponibile.') . '</p></figure>'
        . '<figure class="hc-g hc-g-largo" id="hc-g-online"><figcaption><h3>Online negli ultimi 30 giorni</h3></figcaption>' . hc_grafico_online($r['online']) . '</figure>'
        . '<figure class="hc-g" id="hc-g-cat"><figcaption><h3>I problemi per categoria</h3></figcaption>' . hc_grafico_categorie($r['categorie'], $n['siti']) . '<p class="hc-aiuto">Ogni sito conta una volta per categoria, con la voce più grave. <a href="/hubble/siti/?f=problemi">I siti con problemi</a></p></figure>'
        . '<figure class="hc-g" id="hc-g-cert"><figcaption><h3>Le scadenze dei certificati</h3></figcaption>' . hc_barre_n($cert, 'Siti per scadenza del certificato HTTPS') . '<p class="hc-aiuto">La console legge il certificato una volta al giorno. Di solito si rinnova da solo.</p></figure>'
        . '</div></section>';
    hc_html('Riepilogo', hc_riquadro($titolo, $h, hc_messaggio($q), '', true));
}

// ------------------------------------------------------------ Siti

function hc_pagina_siti(array $q): never {
    $a = hc_richiedi('/hubble/siti/');
    $tecnico = $a['ruolo'] === 'tecnico';
    $f = hc_filtro($q['f'] ?? 'tutti');
    $cerca = hc_cerca($q['q'] ?? '');
    $siti = hc_siti_di($a);
    // 2.62.0: il filtro per etichetta (?e=N, solo il tecnico) e "Seleziona tutto il gruppo" (&sel=gruppo: caselle già spuntate).
    $e = hc_etichetta_scelta($a, $q['e'] ?? '');
    $gruppo = ($q['sel'] ?? '') === 'gruppo' && $e > 0;
    if ($e) { $ids = hc_siti_con_etichetta((int)$a['id'], $e); $siti = array_values(array_filter($siti, fn($s) => $s['ruolo_qui'] === 'proprietario' && in_array((int)$s['id'], $ids, true))); }
    $mappaEt = $tecnico ? hc_etichette_mappa((int)$a['id']) : [];
    $brevi = []; $conti = array_fill_keys(array_keys(HC_FILTRI), 0); $daAgg = [];
    foreach ($siti as $i => $s) {
        $b = hc_sito_ridotto($s) ? null : hc_breve($s);
        $brevi[$i] = $b;
        if (!hc_cerca_passa($cerca, $s)) continue;
        foreach (array_keys(HC_FILTRI) as $k) if (hc_filtro_passa($k, $s, $b)) $conti[$k]++;
    }
    foreach ($siti as $i => $s) if ($s['ruolo_qui'] === 'proprietario' && $brevi[$i] && $brevi[$i]['agg'] !== '') $daAgg[] = $s + ['arrivo' => $brevi[$i]['agg']];
    $html = hc_riga_ultima(hc_ultima_nota((int)$a['id'])); // 2.53.1
    // Il lancio in corso (o quello chiesto dall'indirizzo), in cima.
    $lid = isset($q['lancio']) && is_string($q['lancio']) && preg_match('/^[1-9][0-9]{0,9}$/', $q['lancio']) ? (int)$q['lancio'] : 0;
    if ($tecnico && $lid && ($l = hc_lancio($a, $lid))) {
        hc_lancio_giro((int)$a['id'], 3, 12);
        $html .= hc_lancio_html($l, hc_lancio_stato($lid));
    }
    // I filtri, con i conti, e la ricerca. Il filtro sta nell'indirizzo.
    $url = fn(string $k, string $cq, int $ee, bool $sel = false) => '/hubble/siti/' . (($k !== 'tutti' || $cq !== '' || $ee) ? '?' . http_build_query(array_filter(['f' => $k !== 'tutti' ? $k : '', 'q' => $cq, 'e' => $ee ?: '', 'sel' => $sel ? 'gruppo' : ''])) : '');
    $qs = fn(string $k) => $url($k, $cerca, $e);
    $html .= hc_barra_etichette($a, $e, fn(int $x) => $url($f, $cerca, $x));
    if ($e && $tecnico) {
        $et = hc_etichetta((int)$a['id'], $e);
        $html .= '<p class="hc-gruppo" id="hc-gruppo">Il gruppo ' . hc_etichetta_html($et) . ' ha ' . count($siti) . (count($siti) === 1 ? ' sito' : ' siti') . '. '
            . ($siti ? '<a class="btn btn-filo" id="hc-sel-gruppo" href="' . h($url($f, $cerca, $e, true)) . '#hc-lancia">Seleziona tutto il gruppo</a> ' : '')
            . '<a href="' . h($url($f, $cerca, 0)) . '">Togli il filtro</a></p>';
    }
    $html .= '<nav class="hc-filtri" aria-label="Filtra i siti"><ul>';
    foreach (HC_FILTRI as $k => $nome) {
        $html .= '<li><a href="' . h($qs($k)) . '" id="hc-f-' . $k . '"' . ($k === $f ? ' aria-current="page" class="hc-f-attivo"' : '') . '>' . h($nome) . ' <span class="hc-f-n">' . (int)$conti[$k] . '</span></a></li>';
    }
    $html .= '</ul></nav>';
    $html .= '<form method="get" action="/hubble/siti/" class="hc-cerca" role="search">' . ($f !== 'tutti' ? '<input type="hidden" name="f" value="' . h($f) . '">' : '') . ($e ? '<input type="hidden" name="e" value="' . $e . '">' : '')
        . '<label for="hc-q">Cerca per nome o indirizzo</label><span class="hc-cerca-riga"><input id="hc-q" name="q" type="search" value="' . h($cerca) . '" maxlength="80" placeholder="per esempio: studio">'
        . '<button class="btn btn-filo" type="submit">Cerca</button>' . ($cerca !== '' ? '<a href="' . h($url($f, '', $e)) . '">Togli la ricerca</a>' : '') . '</span></form>';
    // I siti mostrati
    $mostrati = [];
    foreach ($siti as $i => $s) if (hc_cerca_passa($cerca, $s) && hc_filtro_passa($f, $s, $brevi[$i])) $mostrati[$i] = $s;
    $selezionabili = 0; $pulibili = 0; $copiabili = 0;
    $lista = '';
    foreach ($mostrati as $i => $s) {
        $sel = ''; $dopo = '';
        if ($tecnico && $s['ruolo_qui'] === 'proprietario' && $brevi[$i] !== null) {
            $selezionabili++;
            $agg = $brevi[$i]['agg'];
            if (hc_pulisci_no($s) === '') $pulibili++;
            $cop = hc_copia_no($s) === ''; // 2.60.0
            if ($cop) $copiabili++;
            // 2.62.0: data-hc-fuori = adesso fuori dalla finestra di manutenzione (la finestra di conferma offre "Ignora la finestra").
            $sel = '<label class="hc-sel"><input type="checkbox" name="sito[]" value="' . h($s['sito_id']) . '" data-hc-nome="' . h((string)$s['nome']) . '" data-hc-da="' . h((string)$s['versione']) . '" data-hc-a="' . h($agg) . '" data-hc-pulibile="' . (hc_pulisci_no($s) === '' ? '1' : '0') . '" data-hc-copiabile="' . ($cop ? '1' : '0') . '" data-hc-fuori="' . (hc_finestra_aspetta($s, 'aggiorna') ? '1' : '0') . '"' . ($gruppo ? ' checked' : '') . '>'
                . '<span class="sr-solo">Seleziona ' . h((string)$s['nome']) . '</span></label>';
            $dopo = $agg !== '' ? '<span class="hc-etichetta hc-et-agg">Da aggiornare a ' . h($agg) . '</span>' : '';
            if (hc_finestra_di($s) && !hc_sito_in_finestra($s)) $dopo .= '<span class="hc-etichetta hc-et-fin">Fuori dalla finestra</span>';
        }
        if ($tecnico && $s['ruolo_qui'] === 'proprietario' && !empty($mappaEt[(int)$s['id']])) {
            $dopo .= '<span class="hc-tags">';
            foreach ($mappaEt[(int)$s['id']] as $et) $dopo .= hc_etichetta_html($et, 'span', $url('tutti', '', (int)$et['id']));
            $dopo .= '</span>';
        }
        $lista .= hc_scheda_sito($s, $sel, $dopo);
    }
    $tot = count($siti);
    if (!$siti) {
        $html .= $tecnico
            ? '<p class="hc-vuoto">Ancora nessun sito collegato: premi "Aggiungi un sito" qui sotto e incolla il codice nel pannello del sito, in Impostazioni, Hubble.</p>'
            : '<p class="hc-vuoto">Ancora nessun sito da vedere: chiedi al tuo tecnico di invitarti dal suo sito nella console.</p>';
    } else {
        $html .= '<p class="hc-mostrati" id="hc-mostrati">' . count($mostrati) . ($tot === 1 ? ' sito' : ' siti') . ' su ' . $tot . ($f !== 'tutti' ? ': ' . h(mb_strtolower(HC_FILTRI[$f])) : '') . ($cerca !== '' ? ', con «' . h($cerca) . '»' : '') . '.</p>';
        $inForm = $tecnico;
        if ($inForm) {
            $uff = hc_ultima_ufficiale()['versione'];
            $html .= '<form method="post" action="/hubble/siti/aggiorna/" id="hc-lancia" data-hc-lancia' . ($uff !== '' ? ' data-hc-ultima="' . h($uff) . '"' : '') . '>' . hc_csrf_campo() . ($e ? '<input type="hidden" name="e" value="' . $e . '">' : '')
                . '<div class="hc-lancia-barra">'
                . ($selezionabili ? '<label class="hc-sel-tutti" hidden><input type="checkbox" id="hc-sel-tutti"> <span>Seleziona tutti quelli mostrati</span></label>' : '')
                . '<button class="btn btn-viola" type="submit" name="modo" value="selezionati" id="hc-agg-sel"' . ($selezionabili ? '' : ' disabled') . '>Aggiorna i selezionati <span data-hc-n-sel>(0)</span></button>'
                . '<button class="btn btn-filo" type="submit" name="modo" value="tutti" id="hc-agg-tutti"' . ($daAgg ? '' : ' disabled') . '>Aggiorna tutti quelli da aggiornare' . ($e ? ' del gruppo' : '') . ' (' . count($daAgg) . ')</button>'
                // 2.59.0: "Pulisci i selezionati" va alla conferma del server (quanto si libera per sito e in totale), senza la finestra degli aggiornamenti.
                . '<button class="btn btn-filo" type="submit" name="modo" value="selezionati" formaction="/hubble/siti/pulisci/" data-hc-server id="hc-pul-sel"' . ($pulibili ? '' : ' disabled') . '>Pulisci i selezionati <span data-hc-n-pul>(0)</span></button>'
                // 2.60.0: "Fai una copia dei selezionati", come la pulizia: conferma del server, poi il lancio.
                . '<button class="btn btn-filo" type="submit" name="modo" value="selezionati" formaction="/hubble/siti/copia/" data-hc-server id="hc-cop-sel"' . ($copiabili ? '' : ' disabled') . '>Fai una copia dei selezionati <span data-hc-n-cop>(0)</span></button>'
                . '</div><p class="hc-aiuto" id="hc-lancia-aiuto">' . ($daAgg ? 'Si chiede a ogni sito di installare l\'ultima versione ufficiale, pochi siti alla volta: puoi chiudere la pagina, la console continua da sola.' : 'Nessun sito con una versione più nuova disponibile: i pulsanti si accendono quando un sito ne ha una.') . '</p>';
            $html .= '<ul class="hc-nascosto" id="hc-tutti-da-agg" hidden>';
            foreach ($daAgg as $s) $html .= '<li data-hc-nome="' . h((string)$s['nome']) . '" data-hc-da="' . h((string)$s['versione']) . '" data-hc-a="' . h($s['arrivo']) . '" data-hc-fuori="' . (hc_finestra_aspetta($s, 'aggiorna') ? '1' : '0') . '"></li>';
            $html .= '</ul>';
        }
        if ($mostrati) $html .= '<ul class="hc-siti">' . $lista . '</ul>';
        elseif ($cerca !== '') $html .= '<p class="hc-vuoto" id="hc-nessuno">Nessun sito con «' . h($cerca) . '»' . ($f !== 'tutti' ? ' fra quelli ' . h(mb_strtolower(HC_FILTRI[$f])) : '') . '. Prova una parola più corta, oppure <a href="/hubble/siti/">mostra tutti i siti</a>.</p>';
        else $html .= '<p class="hc-vuoto" id="hc-nessuno">' . h(['aggiornare' => 'Nessun sito con un aggiornamento da installare', 'problemi' => 'Nessun sito con problemi', 'rossi' => 'Nessun sito da sistemare', 'gialli' => 'Nessun sito da migliorare', 'giu' => 'Nessun sito non raggiungibile', 'pulire' => 'Nessun sito con più di ' . hc_peso(HC_SOGLIA_PULIRE) . ' da liberare', 'senza_copia' => 'Nessun sito senza una copia da ' . HC_GIORNI_COPIA . ' giorni'][$f] ?? 'Nessun sito') . ' in questo momento: bene così. <a href="/hubble/siti/">Mostra tutti i siti</a>.</p>';
        if ($inForm) $html .= '</form>';
    }
    if ($tecnico) {
        $html .= hc_sezione_aggiungi($a);
        $html .= hc_registro_html($a);
        if ($selezionabili) $html .= '<p class="hc-aiuto" id="hc-cop-aiuto">"Fai una copia dei selezionati" chiede a ogni sito la sua copia (database, file caricati, temi e moduli), con il motore di Copia del sito: la copia resta sul sito, in Impostazioni, Copia del sito, e non arriva mai qui. Serve un sito dalla ' . HC_COPIA_DA . ' in su. Il filtro "Senza copia da ' . HC_GIORNI_COPIA . ' giorni" conta solo i siti che lo dicono nel rapporto.</p>';
        if ($selezionabili) $html .= '<p class="hc-aiuto" id="hc-pul-aiuto">"Pulisci i selezionati" fa la pulizia sicura: pacchetti già applicati, snapshot oltre gli ultimi 3, log vecchi, avanzi di ripristini e cambi del database, righe vecchie dei registri, versioni vecchie dell\'editor, Ottimizza. Mai immagini, cestino, copie del sito o contenuti. Serve un sito dalla ' . HC_PULISCI_DA . ' in su.</p>';
    }
    hc_html('Siti', hc_riquadro($tecnico ? 'I tuoi siti' : 'I siti che segui', $html, hc_messaggio($q), '', true));
}

/** "Collega un sito" (2.43.0-2.52.0 nella home): quanti siti, il pulsante, i codici da usare. */
function hc_sezione_aggiungi(array $a): string {
    $miei = hc_conta_siti((int)$a['id']);
    $lim = hc_limite($a);
    $html = '<section class="hc-aggiungi" aria-labelledby="hc-agg-t" id="hc-collega"><h2 id="hc-agg-t">Collega un sito</h2><p>Siti collegati: <b>' . $miei . ' su ' . $lim . '</b>' . ($lim <= HC_SITI_GRATIS ? ' gratuiti' : ' consentiti') . '.</p>';
    $ap = hc_richiesta_aperta((int)$a['id']);
    $piu = $ap ? '<p class="hc-aiuto">La tua richiesta di più siti è arrivata il ' . h(hc_data($ap['creata'], false)) . ': ti rispondiamo per email.</p>'
        : '<p class="hc-azioni hc-piu-azioni"><a class="btn btn-filo" href="/hubble/piu-siti/">Chiedi più siti</a></p>';
    if ($miei > $lim) $html .= '<p class="hc-avviso"><span class="hc-segno" aria-hidden="true">!</span> Per ora non puoi aggiungere altri siti: i ' . $miei . ' siti collegati restano collegati.</p>';
    elseif ($miei >= $lim) $html .= '<p class="hc-avviso" role="status"><span class="hc-segno" aria-hidden="true">!</span> ' . h(hc_messaggio_limite($a)) . '</p>' . $piu;
    else $html .= '<form method="post" action="/hubble/aggiungi/">' . hc_csrf_campo() . '<button class="btn btn-viola" type="submit">Aggiungi un sito</button></form><p class="hc-aiuto">Ti diamo un codice da incollare nel pannello del sito, in Impostazioni, Hubble. Vale ' . HC_ORE_CODICE . ' ore e si usa una volta. <a href="/hubble/piu-siti/">Ti servono più di ' . $lim . ' siti?</a></p>';
    $aperti = hc_codici_aperti((int)$a['id']);
    if ($aperti) {
        $html .= '<h3>Codici da usare</h3><ul class="hc-codici">';
        foreach ($aperti as $c) {
            $html .= '<li><code class="hc-codice" id="hc-c-' . h($c['id']) . '">' . h($c['codice']) . '</code><span class="hc-codice-azioni"><button type="button" class="btn btn-filo hc-copia" data-hc-copia="hc-c-' . h($c['id']) . '">Copia il codice</button>'
                . '<form method="post" action="/hubble/codice-annulla/">' . hc_csrf_campo() . '<input type="hidden" name="id" value="' . h($c['id']) . '"><button type="submit" class="hc-link">Annulla</button></form></span>'
                . '<small>Scade il ' . h(hc_data($c['scade'])) . '</small></li>';
        }
        $html .= '</ul>';
    }
    return $html . '</section>';
}

/** Il lancio: la riga di riepilogo, una riga per sito con lo stato in segno e parola, "Riprova i falliti". La pagina lo aggiorna da sola. */
function hc_lancio_html(array $l, array $st): string {
    $id = (int)$l['id'];
    $h = '<section class="hc-lancio" id="hc-lancio" aria-labelledby="hc-lancio-t" data-src="/hubble/siti/lancio/' . $id . '/" data-finito="' . ($st['finito'] ? '1' : '0') . '">'
        . '<h2 id="hc-lancio-t">' . (($l['tipo'] ?? '') === 'pulisci' ? 'Pulizia' : (($l['tipo'] ?? '') === 'copia' ? 'Copia' : (!empty($l['forzato']) ? 'Aggiornamento forzato' : 'Aggiornamento'))) . ' del ' . h(hc_data($l['creato'])) . ': ' . (int)$l['quanti'] . ((int)$l['quanti'] === 1 ? ' sito' : ' siti') . '</h2>'
        . '<p class="hc-lancio-frase" id="hc-lancio-frase" role="status" aria-live="polite">' . h(ucfirst(hc_lancio_frase($st['conti']))) . '.</p>'
        . '<p class="hc-aiuto" id="hc-lancio-nota">' . ($st['finito'] ? 'Finito.' : 'La pagina si aggiorna da sola. Se la chiudi la console continua: lo stato lo ritrovi qui, o nell\'elenco in fondo.') . '</p><ul class="hc-lancio-righe">';
    foreach ($st['righe'] as $r) $h .= hc_lancio_riga_html($r, $id);
    $h .= '</ul>';
    $esclusi = json_decode((string)$l['esclusi'], true);
    if (is_array($esclusi) && $esclusi) {
        $h .= '<details class="hc-esclusi"><summary>' . count($esclusi) . (count($esclusi) === 1 ? ' esclusione' : ' esclusioni') . '</summary><ul class="hc-elenco">';
        foreach ($esclusi as $e) if (is_array($e)) $h .= '<li><b>' . h((string)($e[0] ?? '')) . '</b>: ' . h((string)($e[1] ?? '')) . '</li>';
        $h .= '</ul></details>';
    }
    $h .= '<form method="post" action="/hubble/siti/lancio/' . $id . '/riprova/" id="hc-riprova"' . ($st['riprovabili'] ? '' : ' hidden') . '>' . hc_csrf_campo() . '<button class="btn btn-viola" type="submit">Riprova i falliti</button></form>';
    // 2.53.1: "Forza i rifiutati": la conferma (una pagina del server) spiega il rischio sito per sito.
    $h .= '<form method="post" action="/hubble/siti/lancio/' . $id . '/forza/" id="hc-forza-tutti"' . ($st['forzabili'] ? '' : ' hidden') . '>' . hc_csrf_campo()
        . '<button class="btn btn-filo" type="submit">Forza i rifiutati</button> <span class="hc-aiuto">Prima ti spieghiamo cosa vuol dire per ogni sito e ti chiediamo di confermare.</span></form>';
    return $h . '</section>';
}

function hc_lancio_riga_html(array $r, int $lancio = 0): string {
    [$parola, $liv] = HC_STATI_LANCIO[$r['stato']] ?? ['?', 'neutro'];
    if (($r['tipo_lancio'] ?? '') === 'pulisci') $ver = 'si possono liberare circa ' . h(hc_peso((int)($r['byte_stima'] ?? 0))); // 2.59.0
    elseif (($r['tipo_lancio'] ?? '') === 'copia') $ver = 'copia del sito, che resta sul sito'; // 2.60.0
    else {
        $ver = (string)$r['versione_prima'] !== '' ? (string)$r['versione_prima'] : '?';
        $ver .= ' &rarr; ' . ((string)$r['versione_dopo'] !== '' && $r['stato'] === 'fatto' ? h((string)$r['versione_dopo']) : ((string)$r['versione_arrivo'] !== '' ? h((string)$r['versione_arrivo']) : 'ultima ufficiale'));
    }
    return '<li class="hc-lr hc-lr-' . h($r['stato']) . '" data-riga="' . (int)$r['id'] . '"><span class="hc-lr-nome">' . h((string)$r['nome']) . '</span><span class="hc-lr-ver">' . $ver . '</span>'
        . '<span class="hc-lr-stato">' . hc_segno($liv) . '<span class="hc-lr-parola">' . h($parola) . '</span>' . (!empty($r['forza']) ? ' <span class="hc-etichetta hc-et-forzato">forzato</span>' : '') . '</span><span class="hc-lr-motivo">' . h((string)$r['motivo']) . '</span>'
        // 2.53.1: "Aggiorna comunque" su una riga rifiutata dal sito (la pagina lo mostra o lo nasconde mentre lo stato cambia).
        . ($lancio ? '<form method="post" action="/hubble/siti/lancio/' . $lancio . '/forza/" class="hc-lr-forza"' . (hc_riga_forzabile($r) ? '' : ' hidden') . '>' . hc_csrf_campo()
            . '<input type="hidden" name="riga" value="' . (int)$r['id'] . '"><button class="btn btn-filo" type="submit">Aggiorna comunque<span class="sr-solo"> ' . h((string)$r['nome']) . '</span></button></form>' : '')
        . '</li>';
}

/** Il registro dei lanci: chi, quando, quanti siti, com'è andata. */
function hc_registro_html(array $a): string {
    $lanci = hc_lanci_recenti($a, 20);
    $h = '<section class="hc-registro" id="hc-registro" aria-labelledby="hc-reg-t"><h2 id="hc-reg-t">Aggiornamenti, pulizie e copie lanciati</h2>';
    if (!$lanci) return $h . '<p class="hc-vuoto">Ancora nessun aggiornamento lanciato da qui: seleziona i siti qui sopra e premi "Aggiorna i selezionati", oppure "Aggiorna tutti quelli da aggiornare".</p></section>';
    $h .= '<ul class="hc-elenco">';
    foreach ($lanci as $l) {
        $h .= '<li><a href="/hubble/siti/?lancio=' . (int)$l['id'] . '#hc-lancio">' . h(hc_data($l['creato'])) . '</a>: ' . (($l['tipo'] ?? '') === 'pulisci' ? '<b class="hc-pulizia">pulizia</b>, ' : (($l['tipo'] ?? '') === 'copia' ? '<b class="hc-copia-l">copia</b>, ' : '')) . h((string)($l['chi'] ?? '')) . ', ' . (int)$l['quanti'] . ((int)$l['quanti'] === 1 ? ' sito' : ' siti')
            . ($l['modo'] === 'tutti' ? ' (tutti quelli da aggiornare)' : '') . (!empty($l['forzato']) ? ', <b class="hc-forzato">forzato</b>' : '') . '. ' . h(ucfirst(hc_lancio_frase($l['stato']['conti']))) . '.</li>';
    }
    return $h . '</ul><p class="hc-aiuto">Gli ultimi 20 negli ultimi ' . HC_GIORNI_STORICO . ' giorni.</p></section>';
}

// ------------------------------------------------------------ Lanciare, lo stato, riprovare

function hc_solo_tecnico(array $a): void {
    if ($a['ruolo'] === 'tecnico') return;
    hc_html('Sola lettura', hc_riquadro('Sola lettura', '<p>Questi siti li vedi in sola lettura: gli aggiornamenti li lancia il tecnico che li segue.</p><p><a href="/hubble/siti/">&larr; Torna ai siti</a></p>'), 403);
}

function hc_pagina_lancia(bool $post): never {
    $a = hc_richiedi('/hubble/siti/');
    if (!$post) sito_vai('/hubble/siti/', 303);
    hc_solo_tecnico($a);
    $modo = hc_post('modo', 12);
    $scelti = isset($_POST['sito']) && is_array($_POST['sito']) ? array_values($_POST['sito']) : [];
    $forza = hc_post('forza', 1) === '1'; // 2.53.1: "Forza anche i siti che rifiutano", spenta di partenza
    hc_ultima_ufficiale(true); // 2.53.1: la conferma con l'ultima versione di adesso
    // 2.62.0: "Aggiorna tutti quelli da aggiornare" con il filtro per etichetta vale per i soli siti del gruppo.
    $et = hc_etichetta_scelta($a, $_POST['e'] ?? '');
    if ($modo === 'tutti' && $et) {
        $ids = hc_siti_con_etichetta((int)$a['id'], $et);
        $modo = 'selezionati'; $scelti = [];
        foreach (hc_siti_di($a) as $s) if ($s['ruolo_qui'] === 'proprietario' && in_array((int)$s['id'], $ids, true) && !hc_sito_ridotto($s) && hc_da_aggiornare($s) !== '') $scelti[] = (string)$s['sito_id'];
    }
    try {
        $prep = hc_lancio_prepara($a, $modo, $scelti, $forza);
        $campiF = '<input type="hidden" name="modo" value="' . h($modo) . '">';
        if ($modo === 'selezionati') foreach ($prep['siti'] as $s) $campiF .= '<input type="hidden" name="sito[]" value="' . h($s['sito_id']) . '">';
        // 2.62.0: "Ignora la finestra" chiede la sua seconda conferma (l'aggiornamento forzato salta già la finestra).
        [$ignora, $fuori] = hc_lancio_finestra_regola($prep, 'aggiorna', '/hubble/siti/aggiorna/', $campiF, $forza);
        // Forzare chiede una seconda conferma (conferma_forza), dopo la pagina che spiega il rischio.
        if (!empty($_POST['conferma']) && (!$forza || hc_post('conferma_forza', 1) === '1')) {
            $id = hc_lancio_crea($a, $modo, $prep, $forza, 'aggiorna', $ignora);
            sito_vai('/hubble/siti/?lancio=' . $id . '#hc-lancio', 303);
        }
    } catch (RuntimeException $e) {
        hc_html('Aggiorna i siti', hc_riquadro('Aggiorna i siti', '<p><a href="/hubble/siti/">&larr; Torna ai siti</a></p>', '', $e->getMessage()), 400);
    }
    if (!$prep['siti']) hc_html('Aggiorna i siti', hc_riquadro('Aggiorna i siti', '<p><a href="/hubble/siti/">&larr; Torna ai siti</a></p>', '', 'Nessun sito da aggiornare' . ($prep['esclusi'] ? ': ' . hc_esclusi_testo($prep['esclusi']) : ': seleziona almeno un sito.')), 400);
    $n = count($prep['siti']);
    $campi = '';
    foreach ($prep['siti'] as $s) $campi .= '<input type="hidden" name="sito[]" value="' . h($s['sito_id']) . '">';
    $esclusi = '';
    if ($prep['esclusi']) {
        $esclusi = '<p class="hc-aiuto">Esclusi:</p><ul class="hc-elenco" id="hc-conferma-esclusi">';
        foreach ($prep['esclusi'] as $e) $esclusi .= '<li><b>' . h($e[0]) . '</b>: ' . h($e[1]) . '</li>';
        $esclusi .= '</ul>';
    }
    $uff = hc_ultima_ufficiale()['versione'];
    $arrivo = fn(array $s) => $s['arrivo'] !== '' ? h($s['arrivo']) : ($uff !== '' ? h($uff) : 'nessuna versione più nuova nota, il sito controlla da solo');
    // La seconda conferma dell'aggiornamento forzato.
    if ($forza && !empty($_POST['conferma'])) {
        $h = hc_forza_rischio()
            . '<p>Se un sito rifiuta, lo fa per uno di questi motivi, e forzando succede questo:</p><ul class="hc-elenco">'
            . '<li>' . h(ucfirst(hc_forza_spiega('moduli suoi'))) . '</li><li>' . h(ucfirst(hc_forza_spiega('pacchetto caricato'))) . '</li></ul>'
            . '<ul class="hc-elenco" id="hc-conferma-siti">';
        foreach ($prep['siti'] as $s) $h .= '<li><b>' . h((string)$s['nome']) . '</b>: ' . h((string)$s['versione'] ?: '?') . ' &rarr; ' . $arrivo($s) . '</li>';
        $h .= '</ul>' . $esclusi
            . '<form method="post" action="/hubble/siti/aggiorna/">' . hc_csrf_campo() . '<input type="hidden" name="modo" value="' . h($modo) . '">' . ($modo === 'selezionati' ? $campi : '')
            . '<input type="hidden" name="conferma" value="1"><input type="hidden" name="forza" value="1"><input type="hidden" name="conferma_forza" value="1">'
            . '<p class="hc-azioni"><button class="btn btn-viola" type="submit" id="hc-forza-ok">Sì, forza ' . ($n === 1 ? '1 sito' : $n . ' siti') . '</button><a href="/hubble/siti/">Annulla</a></p></form>';
        hc_html('Aggiornamento forzato', hc_riquadro('Forzare l\'aggiornamento di ' . ($n === 1 ? '1 sito' : $n . ' siti') . '?', $h));
    }
    // La conferma (anche senza JavaScript): i siti, da quale versione a quale, e quelli esclusi.
    $h = '<p>Stai per chiedere a ' . ($n === 1 ? 'questo sito' : 'questi ' . $n . ' siti') . ' di installare l\'ultima versione ufficiale di plumeCMS. Ogni sito la scarica da plumecms.it, controlla la firma, fa la copia di sicurezza e torna indietro da solo se qualcosa non va.</p>'
        . '<ul class="hc-elenco" id="hc-conferma-siti">';
    foreach ($prep['siti'] as $s) $h .= '<li><b>' . h((string)$s['nome']) . '</b>: ' . h((string)$s['versione'] ?: '?') . ' &rarr; ' . $arrivo($s) . '</li>';
    $h .= '</ul>' . $esclusi;
    $h .= '<form method="post" action="/hubble/siti/aggiorna/">' . hc_csrf_campo() . '<input type="hidden" name="modo" value="' . h($modo) . '">' . ($modo === 'selezionati' ? $campi : '') . '<input type="hidden" name="conferma" value="1">'
        . hc_lancio_finestra_html($fuori)
        . '<p class="hc-forza-scelta"><label><input type="checkbox" name="forza" value="1" id="hc-forza"> Forza anche i siti che rifiutano</label> <small class="hc-aiuto">Per esempio un sito con moduli suoi o con un pacchetto caricato e non applicato. Prima ti chiediamo di confermare di nuovo.</small></p>'
        . '<p class="hc-azioni"><button class="btn btn-viola" type="submit" id="hc-conferma-ok">Sì, aggiorna ' . ($n === 1 ? '1 sito' : $n . ' siti') . '</button><a href="/hubble/siti/">Annulla</a></p></form>';
    hc_html('Aggiorna i siti', hc_riquadro('Aggiorna ' . ($n === 1 ? '1 sito' : $n . ' siti') . '?', $h));
}

/**
 * 2.59.0: "Pulisci i selezionati" (e "Pulisci" nel dettaglio di un sito). Senza "conferma" la pagina di conferma del server: i siti con
 * quanto si libera per ognuno (dal loro ultimo rapporto) e il totale, gli esclusi con il motivo; con "conferma" il lancio di pulizia, con
 * le stesse regole degli aggiornamenti (coda, 10 comandi al minuto, 20 lanci all'ora, registro, "Riprova i falliti").
 */
function hc_pagina_pulisci(bool $post): never {
    $a = hc_richiedi('/hubble/siti/');
    if (!$post) sito_vai('/hubble/siti/', 303);
    hc_solo_tecnico($a);
    $scelti = isset($_POST['sito']) && is_array($_POST['sito']) ? array_values($_POST['sito']) : [];
    $torna = '<p><a href="/hubble/siti/">&larr; Torna ai siti</a></p>';
    try {
        $prep = hc_lancio_prepara($a, 'selezionati', $scelti, false, 'pulisci');
        $campiF = '<input type="hidden" name="modo" value="selezionati">';
        foreach ($prep['siti'] as $s) $campiF .= '<input type="hidden" name="sito[]" value="' . h($s['sito_id']) . '">';
        [$ignora, $fuori] = hc_lancio_finestra_regola($prep, 'pulisci', '/hubble/siti/pulisci/', $campiF); // 2.62.0
        if (!empty($_POST['conferma']) && $prep['siti']) {
            $id = hc_lancio_crea($a, 'selezionati', $prep, false, 'pulisci', $ignora);
            sito_vai('/hubble/siti/?lancio=' . $id . '#hc-lancio', 303);
        }
    } catch (RuntimeException $e) {
        hc_html('Pulisci i siti', hc_riquadro('Pulisci i siti', $torna, '', $e->getMessage()), 400);
    }
    if (!$prep['siti']) hc_html('Pulisci i siti', hc_riquadro('Pulisci i siti', $torna, '', 'Nessun sito da pulire' . ($prep['esclusi'] ? ': ' . hc_esclusi_testo($prep['esclusi']) : ': seleziona almeno un sito.')), 400);
    $n = count($prep['siti']);
    $tot = array_sum(array_map(fn($s) => (int)$s['stima'], $prep['siti']));
    $h = '<p>Stai per chiedere a ' . ($n === 1 ? 'questo sito' : 'questi ' . $n . ' siti') . ' la <b>pulizia sicura</b>: pacchetti di aggiornamento già applicati, snapshot oltre gli ultimi 3, log fermi da più di 30 giorni, file messi da parte dai ripristini, avanzi del cambio database, righe dei registri più vecchie di 90 giorni (mai accessi e blocchi della sicurezza), versioni dell\'editor oltre le ultime 10 (mai quelle pubblicate o con una nota), poi Ottimizza le tabelle.</p>'
        . '<p><b>Non si toccano mai</b>: immagini (anche quelle non usate), cestino, copie del sito, contenuti. Se un sito sta aggiornandosi, ripristinando una copia o cambiando database, la pulizia non parte e lo dice.</p>'
        . '<ul class="hc-elenco" id="hc-conferma-siti">';
    foreach ($prep['siti'] as $s) {
        $sp = hc_spazio($s);
        $h .= '<li><b>' . h((string)$s['nome']) . '</b>: si possono liberare circa ' . h(hc_peso((int)$s['stima'])) . ($sp ? ' (database ' . h(hc_peso((int)$sp['db_byte'])) . ', file ' . h(hc_peso(array_sum(array_map('intval', (array)$sp['file'])))) . ')' : ', il sito lo misura alla pulizia') . '</li>';
    }
    $h .= '</ul><p id="hc-conferma-totale"><b>In totale circa ' . h(hc_peso($tot)) . '</b>, secondo l\'ultimo rapporto di ogni sito (più lo spazio che recupera Ottimizza). Il numero vero lo dice ogni sito alla fine.</p>';
    if ($prep['esclusi']) {
        $h .= '<p class="hc-aiuto">Esclusi:</p><ul class="hc-elenco" id="hc-conferma-esclusi">';
        foreach ($prep['esclusi'] as $e) $h .= '<li><b>' . h($e[0]) . '</b>: ' . h($e[1]) . '</li>';
        $h .= '</ul>';
    }
    $campi = '';
    foreach ($prep['siti'] as $s) $campi .= '<input type="hidden" name="sito[]" value="' . h($s['sito_id']) . '">';
    $h .= '<form method="post" action="/hubble/siti/pulisci/">' . hc_csrf_campo() . '<input type="hidden" name="modo" value="selezionati">' . $campi . '<input type="hidden" name="conferma" value="1">' . hc_lancio_finestra_html($fuori)
        . '<p class="hc-azioni"><button class="btn btn-viola" type="submit" id="hc-pulisci-ok">Sì, pulisci ' . ($n === 1 ? '1 sito' : $n . ' siti') . '</button><a href="/hubble/siti/">Annulla</a></p></form>';
    hc_html('Pulisci i siti', hc_riquadro('Pulire ' . ($n === 1 ? '1 sito' : $n . ' siti') . '?', $h));
}

/**
 * 2.60.0: "Fai una copia dei selezionati" (e "Fai una copia adesso" in blocco). Come la pulizia: senza "conferma" la pagina di conferma
 * del server (i siti, l'ultima copia di ognuno, gli esclusi con il motivo); con "conferma" il lancio, con le stesse regole (coda, 10 comandi
 * al minuto, 20 lanci all'ora, registro, "Riprova i falliti").
 */
function hc_pagina_copia(bool $post): never {
    $a = hc_richiedi('/hubble/siti/');
    if (!$post) sito_vai('/hubble/siti/', 303);
    hc_solo_tecnico($a);
    $scelti = isset($_POST['sito']) && is_array($_POST['sito']) ? array_values($_POST['sito']) : [];
    $torna = '<p><a href="/hubble/siti/">&larr; Torna ai siti</a></p>';
    try {
        $prep = hc_lancio_prepara($a, 'selezionati', $scelti, false, 'copia');
        $campiF = '<input type="hidden" name="modo" value="selezionati">';
        foreach ($prep['siti'] as $s) $campiF .= '<input type="hidden" name="sito[]" value="' . h($s['sito_id']) . '">';
        [$ignora, $fuori] = hc_lancio_finestra_regola($prep, 'copia', '/hubble/siti/copia/', $campiF); // 2.62.0
        if (!empty($_POST['conferma']) && $prep['siti']) {
            $id = hc_lancio_crea($a, 'selezionati', $prep, false, 'copia', $ignora);
            sito_vai('/hubble/siti/?lancio=' . $id . '#hc-lancio', 303);
        }
    } catch (RuntimeException $e) {
        hc_html('Copia dei siti', hc_riquadro('Copia dei siti', $torna, '', $e->getMessage()), 400);
    }
    if (!$prep['siti']) hc_html('Copia dei siti', hc_riquadro('Copia dei siti', $torna, '', 'Nessun sito a cui fare la copia' . ($prep['esclusi'] ? ': ' . hc_esclusi_testo($prep['esclusi']) : ': seleziona almeno un sito.')), 400);
    $n = count($prep['siti']);
    $h = '<p>Stai per chiedere a ' . ($n === 1 ? 'questo sito' : 'questi ' . $n . ' siti') . ' una <b>copia del sito</b>: il database, i file caricati, i temi e i moduli, in uno zip. La fa ogni sito con il suo motore di Copia del sito e la tiene <b>sul sito</b>, in Impostazioni, Copia del sito: qui non arriva mai.</p>'
        . '<p>Ogni sito tiene le ultime 6 copie: le più vecchie si cancellano da sole. Se un sito sta aggiornandosi, ripristinando una copia o cambiando database, o se sul suo disco non c\'è posto, la copia non parte e lo dice.</p>'
        . '<ul class="hc-elenco" id="hc-conferma-siti">';
    foreach ($prep['siti'] as $s) $h .= '<li><b>' . h((string)$s['nome']) . '</b>: ultima copia ' . h(hc_copia_frase($s)) . '</li>';
    $h .= '</ul>';
    if ($prep['esclusi']) {
        $h .= '<p class="hc-aiuto">Esclusi:</p><ul class="hc-elenco" id="hc-conferma-esclusi">';
        foreach ($prep['esclusi'] as $e) $h .= '<li><b>' . h($e[0]) . '</b>: ' . h($e[1]) . '</li>';
        $h .= '</ul>';
    }
    $campi = '';
    foreach ($prep['siti'] as $s) $campi .= '<input type="hidden" name="sito[]" value="' . h($s['sito_id']) . '">';
    $h .= '<form method="post" action="/hubble/siti/copia/">' . hc_csrf_campo() . '<input type="hidden" name="modo" value="selezionati">' . $campi . '<input type="hidden" name="conferma" value="1">' . hc_lancio_finestra_html($fuori)
        . '<p class="hc-azioni"><button class="btn btn-viola" type="submit" id="hc-copia-ok">Sì, fai la copia di ' . ($n === 1 ? '1 sito' : $n . ' siti') . '</button><a href="/hubble/siti/">Annulla</a></p></form>';
    hc_html('Copia dei siti', hc_riquadro('Fare la copia di ' . ($n === 1 ? '1 sito' : $n . ' siti') . '?', $h));
}

/** 2.53.1: il rischio dell'aggiornamento forzato, in parole semplici. */
function hc_forza_rischio(): string {
    return '<div class="hc-avviso hc-forza-rischio" role="note"><span class="hc-segno" aria-hidden="true">!</span><p><b>Forzare vuol dire installare anche quando il sito direbbe di no.</b> '
        . 'Il sito fa comunque tutto quello che fa sempre: installa solo il pacchetto ufficiale con la firma di plumeCMS, fa la copia di sicurezza prima, controlla le sue pagine dopo e, se il controllo non passa, torna com\'era da solo. '
        . 'Il rischio è un guasto che il controllo non vede, per esempio in una pagina interna: dopo, apri il sito e guarda le pagine importanti. Nel registro del sito resta scritto "forzato da Hubble". Forzare salta anche la finestra di manutenzione: i siti forzati partono subito.</p></div>';
}

/**
 * 2.53.1: "Aggiorna comunque" su una riga rifiutata ($_POST['riga']) o "Forza i rifiutati" su tutto il lancio. Prima la conferma, con il
 * motivo del rifiuto e cosa vuol dire forzare sito per sito; poi (conferma=1) un lancio nuovo, forzato, con quei siti. Solo il tecnico
 * proprietario (hc_solo_tecnico, hc_lancio, hc_lancio_prepara rifanno i controlli sui siti suoi e dentro il limite).
 */
function hc_pagina_lancio_forza(int $id, bool $post): never {
    $a = hc_richiedi('/hubble/siti/');
    if (!$post) sito_vai('/hubble/siti/?lancio=' . $id . '#hc-lancio', 303);
    hc_solo_tecnico($a);
    $l = hc_lancio($a, $id);
    if (!$l) sito_non_trovato();
    $riga = hc_post('riga', 12);
    $righe = array_values(array_filter(hc_lancio_righe($id), fn($r) => hc_riga_forzabile($r) && ($riga === '' || (string)$r['id'] === $riga)));
    $torna = '<p><a href="/hubble/siti/?lancio=' . $id . '#hc-lancio">&larr; Torna all\'aggiornamento</a></p>';
    if (!$righe) hc_html('Aggiorna comunque', hc_riquadro('Aggiorna comunque', $torna, '', 'Nessun sito da forzare in questo aggiornamento: si forzano solo i siti che hanno rifiutato.'), 400);
    $perSito = []; $motivi = [];
    foreach ($righe as $r) { $x = hc_sito((int)$r['sito']); if ($x) { $perSito[] = (string)$x['sito_id']; $motivi[(string)$x['sito_id']] = (string)$r['motivo']; } }
    try {
        $prep = hc_lancio_prepara($a, 'selezionati', $perSito, true);
        if (!empty($_POST['conferma']) && $prep['siti']) {
            $nuovo = hc_lancio_crea($a, 'selezionati', $prep, true);
            sito_vai('/hubble/siti/?lancio=' . $nuovo . '#hc-lancio', 303);
        }
    } catch (RuntimeException $e) {
        hc_html('Aggiorna comunque', hc_riquadro('Aggiorna comunque', $torna, '', $e->getMessage()), 400);
    }
    $n = count($prep['siti']);
    $h = hc_forza_rischio() . '<ul class="hc-elenco hc-forza-siti" id="hc-forza-siti">';
    foreach ($prep['siti'] as $s) {
        $m = $motivi[(string)$s['sito_id']] ?? '';
        $h .= '<li><b>' . h((string)$s['nome']) . '</b> (' . h((string)$s['versione'] ?: '?') . ' &rarr; ' . h($s['arrivo'] !== '' ? $s['arrivo'] : 'l\'ultima ufficiale') . ')'
            . '<br><span class="hc-forza-motivo">Ha rifiutato: ' . h(preg_replace('/^il sito dice: /', '', $m)) . '</span><br><span class="hc-forza-cosa">Forzando: ' . h(hc_forza_spiega($m)) . '</span></li>';
    }
    $h .= '</ul>';
    if ($prep['esclusi']) {
        $h .= '<p class="hc-aiuto">Non si possono forzare:</p><ul class="hc-elenco" id="hc-forza-esclusi">';
        foreach ($prep['esclusi'] as $e) $h .= '<li><b>' . h($e[0]) . '</b>: ' . h($e[1]) . '</li>';
        $h .= '</ul>';
    }
    if (!$n) hc_html('Aggiorna comunque', hc_riquadro('Aggiorna comunque', $h . $torna, '', 'Nessuno di questi siti si può forzare.'), 400);
    $h .= '<form method="post" action="/hubble/siti/lancio/' . $id . '/forza/">' . hc_csrf_campo() . ($riga !== '' ? '<input type="hidden" name="riga" value="' . h($riga) . '">' : '') . '<input type="hidden" name="conferma" value="1">'
        . '<p class="hc-azioni"><button class="btn btn-viola" type="submit" id="hc-forza-ok">Sì, forza ' . ($n === 1 ? '1 sito' : $n . ' siti') . '</button><a href="/hubble/siti/?lancio=' . $id . '#hc-lancio">Annulla</a></p></form>';
    hc_html('Aggiorna comunque', hc_riquadro('Forzare l\'aggiornamento di ' . ($n === 1 ? '1 sito' : $n . ' siti') . '?', $h));
}

/** Lo stato di un lancio in JSON, per la pagina aperta. Fa anche un giro della coda di questo account (pochi siti, pochi secondi). */
function hc_pagina_lancio_stato(int $id): never {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex');
    $a = hc_corrente();
    $no = function (int $c, string $e) { http_response_code($c); echo json_encode(['ok' => false, 'errore' => $e], JSON_UNESCAPED_UNICODE); exit; };
    if (!$a) $no(401, 'Entra di nuovo nella console.');
    if ($a['ruolo'] !== 'tecnico') $no(403, 'Sola lettura.');
    $l = hc_lancio($a, $id);
    if (!$l) $no(404, 'Aggiornamento non trovato.');
    if (sicurezza_limite('hubble-stato:' . (int)$a['id'], 120, 60)) hc_lancio_giro((int)$a['id'], 3, 12);
    $st = hc_lancio_stato($id);
    $righe = [];
    foreach ($st['righe'] as $r) {
        [$parola, $liv] = HC_STATI_LANCIO[$r['stato']] ?? ['?', 'neutro'];
        $righe[] = ['id' => (int)$r['id'], 'stato' => (string)$r['stato'], 'parola' => $parola, 'liv' => $liv, 'motivo' => (string)$r['motivo'],
            'dopo' => $r['stato'] === 'fatto' ? (string)$r['versione_dopo'] : '', 'forzabile' => hc_riga_forzabile($r)];
    }
    echo json_encode(['ok' => true, 'frase' => ucfirst(hc_lancio_frase($st['conti'])) . '.', 'finito' => $st['finito'], 'riprovabili' => $st['riprovabili'], 'forzabili' => $st['forzabili'], 'righe' => $righe], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function hc_pagina_lancio_riprova(int $id, bool $post): never {
    $a = hc_richiedi('/hubble/siti/');
    if (!$post) sito_vai('/hubble/siti/?lancio=' . $id . '#hc-lancio', 303);
    hc_solo_tecnico($a);
    if (!hc_lancio($a, $id)) sito_non_trovato();
    try { hc_lancio_riprova($a, $id); }
    catch (RuntimeException $e) { hc_html('Riprova', hc_riquadro('Riprova i falliti', '<p><a href="/hubble/siti/?lancio=' . $id . '#hc-lancio">&larr; Torna all\'aggiornamento</a></p>', '', $e->getMessage()), 429); }
    sito_vai('/hubble/siti/?lancio=' . $id . '#hc-lancio', 303);
}
