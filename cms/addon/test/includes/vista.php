<?php
/**
 * L'HTML pubblico dell'addon Test e questionari: il modulo con tutte le domande (che il JavaScript mostra una per
 * schermata, e che senza JavaScript funziona in una pagina sola), la pagina del risultato con il grafico in SVG disegnato
 * qui, il riquadro per ricevere il risultato per email. Tutto il testo esce con h(); i testi ricchi (risultati) sono già
 * ripuliti al salvataggio con sicurezza_html_pulito() e si ripuliscono di nuovo qui prima di uscire.
 */
require_once __DIR__ . '/test.php';
require_once dirname(__DIR__, 3) . '/includes/sicurezza-html.php';
require_once dirname(__DIR__, 3) . '/includes/editor.php'; // la presentazione scritta con l'editor visuale, editor_link_sicuro()

function test_asset(string $f): string {
    $p = dirname(__DIR__) . '/assets/' . $f;
    return cms_base() . '/addon/test/assets/' . $f . (is_file($p) ? '?v=' . filemtime($p) : '');
}

/** Un testo ricco salvato, ripulito di nuovo prima di uscire (difesa in più). */
function test_ricco_html(string $html): string {
    return $html === '' ? '' : sicurezza_html_pulito($html, 'ricco');
}

const TEST_ERRORI = [
    'obbligatoria' => 'Manca la risposta a questa domanda.',
    'valore' => 'Questa risposta non va bene: sceglila di nuovo.',
    'captcha' => 'Spunta la casella "Sono una persona" e aspetta il segno verde.',
    'presto' => 'Hai mandato le risposte molto in fretta: controllale e rimandale fra qualche secondo.',
    'troppi' => 'Da questa connessione sono arrivati troppi test in poco tempo. Riprova fra un\'ora.',
    'scaduto' => 'La pagina era aperta da troppo tempo: le tue risposte sono qui sotto, rimandale.',
    'robot' => 'Richiesta non valida.',
    'email' => 'Controlla l\'indirizzo email: sembra incompleto.',
    'consenso' => 'Per ricevere il risultato serve la spunta sul consenso.',
    'posta' => 'L\'email non è partita. Riprova fra qualche minuto.',
];

/** La frase "Rispondi solo se..." di una domanda condizionale (per la pagina senza JavaScript). */
function test_condizione_testo(array $t, array $q): string {
    $c = $q['condizione'];
    if (!$c) return '';
    $num = 0; $padre = null;
    foreach ($t['dati']['domande'] as $i => $x) if ($x['k'] === $c['domanda']) { $num = $i + 1; $padre = $x; }
    if (!$padre) return '';
    $nomi = array_column(test_opzioni($padre, $t['dati']), 't', 'k');
    $val = array_map(fn($v) => '«' . ($nomi[$v] ?? $v) . '»', $c['valori']);
    $ult = array_pop($val);
    return 'Rispondi solo se alla domanda ' . $num . ' hai risposto ' . ($val ? implode(', ', $val) . ' o ' : '') . $ult . '.';
}

/**
 * Il modulo con tutte le domande. $o: risposte (per rimetterle dopo un errore), errori (domanda => codice), errore
 * (generale), anteprima (true: nella tela dell'editor, senza invio). 2.23.0: persona (le risposte sulla persona date) e
 * errori_persona (domanda => codice).
 */
function test_modulo_html(array $t, array $o = []): string {
    $o += ['risposte' => [], 'errori' => [], 'errore' => '', 'persona' => [], 'errori_persona' => []];
    $d = $t['dati'];
    $azione = cms_sito_base() . test_url($t) . 'invia/';
    // 2.24.0: a pagine o tutte in una pagina, ogni domanda dice la sua pagina (data-pagina) e i titoli delle pagine escono come
    // intestazioni (senza JavaScript restano nella pagina unica). Una per pagina (anche i test di prima): l'HTML di sempre.
    $modo = $d['modo'] ?? 'una';
    $paginaDi = []; $titoli = [];
    if ($modo !== 'una') foreach (test_pagine($d) as $n => $pg) { foreach ($pg['domande'] as $k) $paginaDi[$k] = $n + 1; if ($pg['titolo'] !== '' && $pg['domande']) $titoli[$pg['domande'][0]] = [$n + 1, $pg['titolo']]; }
    $out = '<form method="post" action="' . h($azione) . '" class="tq-modulo" id="tq-modulo" data-test="' . (int)$t['id'] . '"'
        . ($d['casuale'] ? ' data-casuale="1"' : '') . ($modo !== 'una' ? ' data-modo="' . h($modo) . '"' : '') . ' data-api="' . h(cms_sito_base() . '/test-api/passo/') . '">'
        . '<input type="hidden" name="gettone" value="' . h(test_gettone((int)$t['id'])) . '"><input type="hidden" name="tentativo" value="">';
    if ($o['errore'] !== '') $out .= '<p class="modulo-errore" role="alert" id="tq-errore">' . h(TEST_ERRORI[$o['errore']] ?? $o['errore']) . '</p>';
    elseif ($o['errori'] || $o['errori_persona']) { $ne = count($o['errori']) + count($o['errori_persona']); $out .= '<p class="modulo-errore" role="alert" id="tq-errore">' . ($ne === 1 ? 'Una domanda da sistemare: la trovi segnata qui sotto.' : $ne . ' domande da sistemare: le trovi segnate qui sotto.') . '</p>'; }
    $pers = $d['persona']['domande'];
    $tot = count($d['domande']) + count($pers);
    foreach ($d['domande'] as $i => $q) {
        $k = $q['k'];
        $err = $o['errori'][$k] ?? '';
        $idAiuto = 'ta-' . $k;
        $cond = $q['condizione'] ? ' data-cond="' . h(json_encode($q['condizione'])) . '"' : '';
        if (isset($titoli[$k])) $out .= '<h2 class="tq-pagina-titolo" id="tqp-' . $titoli[$k][0] . '" data-pagina-titolo="' . $titoli[$k][0] . '">' . h($titoli[$k][1]) . '</h2>';
        if ($modo !== 'una') $cond .= ' data-pagina="' . ($paginaDi[$k] ?? 1) . '"';
        $out .= '<fieldset class="tq-domanda' . ($err !== '' ? ' errato' : '') . '" id="td-' . h($k) . '" data-k="' . h($k) . '" data-tipo="' . h($q['tipo']) . '" data-obbl="' . ($q['obbligatoria'] ? '1' : '0') . '"' . $cond
            . ($q['aiuto'] !== '' || $q['condizione'] || $err !== '' ? ' aria-describedby="' . h(trim(($q['aiuto'] !== '' || $q['condizione'] ? $idAiuto : '') . ($err !== '' ? ' te-' . $k : ''))) . '"' : '') . '>'
            . '<legend><span class="tq-num">Domanda ' . ($i + 1) . ' di ' . $tot . ($q['obbligatoria'] && !$q['condizione'] ? '' : ' <small>(facoltativa)</small>') . '</span> <span class="tq-testo-domanda">' . h($q['testo']) . '</span></legend>';
        $note = [];
        if ($q['aiuto'] !== '') $note[] = h($q['aiuto']);
        if ($q['condizione']) $note[] = '<span class="tq-se">' . h(test_condizione_testo($t, $q)) . '</span>';
        if ($note) $out .= '<p class="tq-aiuto" id="' . h($idAiuto) . '">' . implode(' ', $note) . '</p>';
        $val = (string)($o['risposte'][$k] ?? '');
        $obbl = $q['obbligatoria'] && !$q['condizione'] ? ' required' : '';
        if ($q['tipo'] === 'cursore') {
            $v = $val !== '' && ctype_digit($val) ? (int)$val : 5;
            $out .= '<div class="tq-cursore"><span aria-hidden="true">0</span><input type="range" min="0" max="10" step="1" name="r[' . h($k) . ']" id="tr-' . h($k) . '" value="' . $v . '" aria-label="' . h($q['testo']) . ' (da 0 a 10)" data-cursore><span aria-hidden="true">10</span>'
                . '<output for="tr-' . h($k) . '" class="tq-valore" aria-hidden="true">' . $v . '</output></div>';
        } else {
            $out .= '<div class="tq-opzioni tq-opzioni-' . h($q['tipo']) . '">';
            foreach (test_opzioni($q, $d) as $j => $op) {
                $out .= '<label class="tq-opz"><input type="radio" name="r[' . h($k) . ']" value="' . h($op['k']) . '"' . ($val === $op['k'] ? ' checked' : '') . ($j === 0 ? $obbl : '') . '> <span>' . h($op['t']) . '</span></label>';
            }
            $out .= '</div>';
        }
        if ($err !== '') $out .= '<p class="errore-campo" id="te-' . h($k) . '" role="alert">' . h(TEST_ERRORI[$err] ?? '') . '</p>';
        $out .= '</fieldset>';
    }
    // 2.23.0: le domande sulla persona, alla fine e prima del risultato. Non danno punti; facoltative con "Preferisco non rispondere".
    $obblP = $d['persona']['obbligatorie'];
    foreach ($pers as $j => $q) {
        $k = $q['k'];
        $err = $o['errori_persona'][$k] ?? '';
        $val = (string)($o['persona'][$k] ?? '');
        $out .= '<fieldset class="tq-domanda tq-persona' . ($err !== '' ? ' errato' : '') . '" id="tp-' . h($k) . '" data-k="p-' . h($k) . '" data-persona="1"' . ($modo !== 'una' ? ' data-pagina="' . (count(test_pagine($d)) + 1) . '"' : '') . ' data-tipo="scelta" data-obbl="' . ($obblP ? '1' : '0') . '" aria-describedby="tpa-' . h($k) . ($err !== '' ? ' tpe-' . h($k) : '') . '">'
            . '<legend><span class="tq-num">Domanda ' . (count($d['domande']) + $j + 1) . ' di ' . $tot . ($obblP ? '' : ' <small>(facoltativa)</small>') . '</span> <span class="tq-testo-domanda">' . h($q['testo']) . '</span></legend>'
            . '<p class="tq-aiuto" id="tpa-' . h($k) . '"><span class="tq-se">Su di te:</span> non cambia il risultato e resta anonima.</p>'
            . '<div class="tq-opzioni tq-opzioni-persona' . (count($q['opzioni']) > 12 ? ' tq-opzioni-tante' : '') . '">';
        foreach ($q['opzioni'] as $i => $op) $out .= '<label class="tq-opz"><input type="radio" name="p[' . h($k) . ']" value="' . h($op['k']) . '"' . ($val === $op['k'] ? ' checked' : '') . ($i === 0 && $obblP ? ' required' : '') . '> <span>' . h($op['t']) . '</span></label>';
        if (!$obblP) $out .= '<label class="tq-opz tq-opz-nr"><input type="radio" name="p[' . h($k) . ']" value="' . TEST_PERSONA_NR . '"' . ($val === TEST_PERSONA_NR ? ' checked' : '') . '> <span>' . TEST_PERSONA_NR_TESTO . '</span></label>';
        $out .= '</div>';
        if ($err !== '') $out .= '<p class="errore-campo" id="tpe-' . h($k) . '" role="alert">' . h(TEST_ERRORI[$err] ?? '') . '</p>';
        $out .= '</fieldset>';
    }
    $out .= '<div class="tq-fine" id="tq-fine"><div class="esca" aria-hidden="true"><label>Sito web <input name="sito_web" tabindex="-1" autocomplete="off"></label></div>'
        . '<p class="tq-nota">Le risposte restano anonime: si conservano solo il risultato e i punteggi, senza il tuo nome né il tuo indirizzo IP.</p>'
        . '<button class="btn btn-viola" type="submit">Vedi il risultato</button></div>'
        . '</form>';
    return $out;
}

/** Le barre del grafico in SVG: [['nome', 'pct', 'fascia']]. Accessibile: role img, titolo e descrizione con i numeri. */
function test_grafico_svg(array $barre, string $titolo): string {
    if (!$barre) return '';
    $alto = 46; $h = count($barre) * $alto + 8; $w = 640; $x0 = 0; $lung = $w - 70;
    $id = 'tg-' . substr(md5($titolo . json_encode($barre)), 0, 8);
    $desc = implode('; ', array_map(fn($b) => $b['nome'] . ': ' . $b['pct'] . ' su 100' . ($b['fascia'] !== '' ? ' (' . $b['fascia'] . ')' : ''), $barre));
    $s = '<svg class="tq-grafico" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-labelledby="' . $id . '-t ' . $id . '-d" preserveAspectRatio="xMinYMin meet">'
        . '<title id="' . $id . '-t">' . h($titolo) . '</title><desc id="' . $id . '-d">' . h($desc) . '</desc>';
    foreach (array_values($barre) as $i => $b) {
        $y = $i * $alto + 4;
        $pct = max(0, min(100, (int)$b['pct']));
        $s .= '<text class="tq-g-nome" x="' . $x0 . '" y="' . ($y + 14) . '">' . h($b['nome']) . ($b['fascia'] !== '' ? ' &#183; ' . h($b['fascia']) : '') . '</text>'
            . '<rect class="tq-g-fondo" x="' . $x0 . '" y="' . ($y + 22) . '" width="' . $lung . '" height="14" rx="7"/>'
            . ($pct > 0 ? '<rect class="tq-g-barra" x="' . $x0 . '" y="' . ($y + 22) . '" width="' . max(14, round($lung * $pct / 100)) . '" height="14" rx="7"/>' : '')
            . '<text class="tq-g-pct" x="' . ($w - 2) . '" y="' . ($y + 34) . '" text-anchor="end">' . $pct . '</text>';
    }
    return $s . '</svg>';
}

/** Il pulsante finale di un risultato (testo e link), oppure niente. 3.16.0: con "Apri in una nuova scheda" (pulsante_nuova). */
function test_pulsante_html(array $x): string {
    $l = editor_link_sicuro_test((string)($x['pulsante_link'] ?? ''));
    return trim((string)($x['pulsante_testo'] ?? '')) !== '' && $l !== '' ? '<p class="tq-azione"><a class="btn btn-viola" href="' . h($l) . '"' . (!empty($x['pulsante_nuova']) ? ' target="_blank" rel="noopener"' : '') . '>' . h($x['pulsante_testo'])
        . (!empty($x['pulsante_nuova']) ? '<span class="pl-nascosto-vista"> (si apre in una nuova scheda)</span>' : '') . '</a></p>' : '';
}

/** Il link di un pulsante, con le regole del widget Riquadro (editor_link_sicuro). */
function editor_link_sicuro_test(string $u): string {
    return function_exists('editor_link_sicuro') ? editor_link_sicuro($u) : test_link($u);
}

/**
 * Le parti di un risultato da un esito corto (quello del link): titolo, percentuale, testo, pulsante, barre.
 * Se il test nel frattempo è cambiato e una fascia non c'è più, resta la percentuale.
 */
function test_risultato_parti(array $t, array $e): array {
    $d = $t['dati'];
    $per = fn(array $l, string $k) => array_values(array_filter($l, fn($x) => $x['k'] === $k))[0] ?? null;
    // 2.23.0: breve = la risposta breve (a schermo), testo = la risposta completa. Un risultato con il solo testo (i test
    // della 2.22.0) ha la breve vuota: a schermo esce la completa, come prima.
    $parti = ['titolo' => '', 'pct' => null, 'testo' => '', 'breve' => '', 'fascia_nome' => '', 'fascia_testo' => '', 'pulsante' => '', 'barre' => [], 'sotto' => ''];
    if ($t['tipo'] === 'profili') {
        $p = $per($d['profili'], (string)($e['p'] ?? ''));
        $parti['titolo'] = $p ? $p['nome'] : 'Il tuo profilo';
        $parti['testo'] = $p ? test_ricco_html($p['testo']) : '';
        $parti['breve'] = $p ? test_ricco_html($p['breve'] ?? '') : '';
        $parti['pulsante'] = $p ? test_pulsante_html($p) : '';
        foreach ($d['profili'] as $x) $parti['barre'][] = ['nome' => $x['nome'], 'pct' => (int)($e['q'][$x['k']] ?? 0), 'fascia' => ''];
        return $parti;
    }
    $parti['pct'] = isset($e['o']) && is_numeric($e['o']) ? max(0, min(100, (int)$e['o'])) : null;
    $f = $per($d['fasce'], (string)($e['f'] ?? ''));
    $r = isset($e['r']) ? $per($d['regole'], (string)$e['r']) : null;
    $parti['titolo'] = $r ? $r['nome'] : ($f ? $f['nome'] : 'Il tuo risultato');
    $parti['testo'] = test_ricco_html($r ? $r['testo'] : ($f['testo'] ?? ''));
    $parti['breve'] = test_ricco_html($r ? ($r['breve'] ?? '') : ($f['breve'] ?? ''));
    $parti['fascia_nome'] = $f['nome'] ?? '';
    $parti['fascia_testo'] = $r && $f ? test_ricco_html(($f['testo'] ?? '') !== '' ? $f['testo'] : ($f['breve'] ?? '')) : ''; // con una regola: anche la fascia del totale, nell'email
    $parti['pulsante'] = test_pulsante_html($r ?: ($f ?: []));
    foreach ($d['aree'] as $a) {
        $x = $e['a'][$a['k']] ?? null;
        if (!is_array($x) || !is_numeric($x[0] ?? null)) continue;
        $fa = $per($a['fasce'], (string)($x[1] ?? ''));
        $parti['barre'][] = ['nome' => $a['nome'], 'pct' => (int)$x[0], 'fascia' => $fa['nome'] ?? '', 'testo' => $fa ? test_ricco_html($fa['testo']) : '', 'breve' => $fa ? test_ricco_html($fa['breve'] ?? '') : ''];
    }
    return $parti;
}

/** Il risultato in HTML (pagina e email usano le stesse parti). */
function test_risultato_html(array $t, array $e, string $link, string $chiaveEmail = '', array $msg = []): string {
    $p = test_risultato_parti($t, $e);
    $d = $t['dati'];
    $out = '<div class="wrap tq-pagina tq-risultato" data-tq-fatto="' . (int)$t['id'] . '"><header class="tq-testa"><span class="occhiello">Il tuo risultato &middot; ' . h($t['nome']) . '</span><h1>' . h($p['titolo']) . '</h1>';
    if ($p['pct'] !== null) $out .= '<p class="tq-punteggio"><b>' . $p['pct'] . '</b> <span>su 100</span></p><div class="tq-barra" role="img" aria-label="' . $p['pct'] . ' su 100"><span style="width:' . $p['pct'] . '%"></span></div>';
    $out .= '</header>';
    if (($msg['ok'] ?? '') !== '') $out .= '<p class="tq-ok" role="status">' . h($msg['ok']) . '</p>';
    // 2.23.0: a schermo la risposta breve; la completa sotto, oppure solo per email ("Il risultato completo solo per email").
    // Senza breve (i test della 2.22.0) esce la completa, con lo stesso HTML di prima.
    $soloEmail = test_solo_email($t);
    if ($p['breve'] !== '') $out .= '<div class="corpo tq-testo tq-breve">' . $p['breve'] . '</div>';
    if ($p['testo'] !== '' && ($p['breve'] === '' || !$soloEmail)) $out .= '<div class="corpo tq-testo">' . $p['testo'] . '</div>';
    if ($p['barre']) {
        $titolo = $t['tipo'] === 'profili' ? 'Quanto somigli a ogni profilo' : 'Le aree';
        $out .= '<section class="tq-aree" aria-label="' . h($titolo) . '"><h2>' . h($titolo) . '</h2>' . test_grafico_svg($p['barre'], $titolo);
        if ($t['tipo'] === 'aree') {
            $out .= '<dl class="tq-aree-testi">';
            foreach ($p['barre'] as $b) $out .= '<dt>' . h($b['nome']) . ': ' . (int)$b['pct'] . ' su 100' . ($b['fascia'] !== '' ? ', ' . h($b['fascia']) : '') . '</dt><dd>' . (($b['breve'] ?? '') !== '' ? $b['breve'] . (!$soloEmail ? ($b['testo'] ?? '') : '') : ($b['testo'] ?? '')) . '</dd>';
            $out .= '</dl>';
        }
        $out .= '</section>';
    }
    $out .= $p['pulsante'];
    if (trim($d['avvertenza']) !== '') $out .= '<p class="tq-avvertenza" role="note">' . nl2br(h($d['avvertenza']), false) . '</p>';
    // Il link da condividere: solo l'esito, firmato.
    $out .= '<section class="tq-condividi"><h2>Condividi il risultato</h2><p class="tq-nota">Il link mostra solo l\'esito, non le tue risposte né chi sei.</p>'
        . '<div class="tq-link"><label for="tq-link" class="sr-solo">Link al risultato</label><input id="tq-link" type="text" readonly value="' . h($link) . '" data-copia><button type="button" class="btn btn-filo" data-copia-link hidden>Copia il link</button></div></section>';
    if (test_email_attiva($t) && $chiaveEmail !== '') $out .= test_email_html($t, $e, $link, $chiaveEmail, $msg);
    $out .= '<p class="tq-rifai"><a href="' . h(test_url($t)) . '">Rifai il test</a></p></div>'
        . '<script src="' . h(test_asset('test.js')) . '" defer></script>';
    return $out;
}

/** Il riquadro "Vuoi ricevere il risultato per email?": email, consenso separato, iscrizione alla lista (se c'è). */
function test_email_html(array $t, array $e, string $link, string $chiave, array $msg): string {
    $dp = $t['dati']['dopo'];
    $q = parse_url($link, PHP_URL_QUERY);
    parse_str((string)$q, $qq);
    $err = (string)($msg['errore'] ?? '');
    $lista = $dp['lista'] > 0 && function_exists('newsletter_nome_lista') && newsletter_nome_lista($dp['lista']) !== '';
    // 2.23.0: con "Il risultato completo solo per email" il riquadro lo dice; pz sono le risposte sulla persona firmate con k.
    $pz = (string)($msg['pz'] ?? '');
    $solo = test_solo_email($t);
    return '<section class="modulo tq-email' . ($solo ? ' tq-email-completo' : '') . '" id="tq-email" aria-labelledby="tq-email-t"><h2 id="tq-email-t">' . ($solo ? h(TEST_TITOLO_EMAIL) : 'Vuoi ricevere il risultato per email?') . '</h2>'
        . ($solo ? '<p class="tq-nota">Qui sopra c\'è la risposta breve. Per email ricevi il risultato completo: il testo intero' . ($t['tipo'] === 'aree' ? ', ogni area con il suo grafico' : '') . ' e cosa puoi fare adesso.</p>' : '')
        . ($err !== '' ? '<p class="modulo-errore" role="alert">' . h(TEST_ERRORI[$err] ?? $err) . '</p>' : '')
        . '<form method="post" action="' . h(cms_sito_base() . test_url($t) . 'email/') . '" data-captcha>'
        . '<input type="hidden" name="modulo" value="test-email:' . (int)$t['id'] . '"><input type="hidden" name="e" value="' . h((string)($qq['e'] ?? '')) . '"><input type="hidden" name="f" value="' . h((string)($qq['f'] ?? '')) . '"><input type="hidden" name="k" value="' . h($chiave) . '"><input type="hidden" name="captcha" value="">'
        . ($pz !== '' ? '<input type="hidden" name="pz" value="' . h($pz) . '">' : '')
        . '<div class="modulo-campi"><label><span>Email</span><input type="email" name="email" autocomplete="email" maxlength="190" required></label></div>'
        . '<div class="esca" aria-hidden="true"><label>Sito web <input name="sito_web" tabindex="-1" autocomplete="off"></label></div>'
        . '<label class="spunta"><input type="checkbox" name="consenso" value="1" required> <span>' . h($dp['consenso']) . '</span></label>'
        . ($lista ? '<label class="spunta"><input type="checkbox" name="iscrivi" value="1"> <span>' . h($dp['iscrizione']) . '</span></label>' : '')
        . '<label class="captcha"><input type="checkbox"> <span>Sono una persona</span> <span class="captcha-stato" aria-live="polite"></span></label>'
        . '<button class="btn btn-viola" type="submit">Mandami il risultato</button></form>'
        . '<script src="' . (function_exists('sito_versione_asset') ? sito_versione_asset('moduli.js') : cms_base() . '/sito/assets/moduli.js') . '" defer></script></section>';
}

/**
 * L'email con il risultato completo (2.23.0): il punteggio, la risposta completa (della regola, e quella della fascia del
 * totale; oppure del profilo), il grafico delle aree fatto di tabelle (la posta non mostra l'SVG) con la risposta completa di
 * ogni area, il pulsante del risultato e l'avvertenza. Dove la completa è vuota vale la breve.
 */
function test_email_corpo(array $t, array $e, string $link): array {
    $p = test_risultato_parti($t, $e);
    $testo = fn(string $completo, string $breve) => $completo !== '' ? $completo : $breve;
    $corpo = $p['pct'] !== null ? '<p style="font-size:28px;font-weight:700;margin:0 0 12px">' . $p['pct'] . ' su 100</p>' : '';
    $corpo .= $testo($p['testo'], $p['breve']);
    if ($p['fascia_testo'] !== '') $corpo .= '<h2 style="font-size:18px;margin:22px 0 8px">Il totale: ' . h($p['fascia_nome']) . '</h2>' . $p['fascia_testo'];
    if ($p['barre']) {
        $corpo .= '<h2 style="font-size:18px;margin:26px 0 10px">' . ($t['tipo'] === 'profili' ? 'Quanto somigli a ogni profilo' : 'Le aree') . '</h2>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">';
        foreach ($p['barre'] as $b) {
            $pct = max(0, min(100, (int)$b['pct']));
            $corpo .= '<tr><td style="padding:10px 0 4px;font-size:15px"><b>' . h($b['nome']) . '</b>' . ($b['fascia'] !== '' ? ' &middot; ' . h($b['fascia']) : '') . '</td><td align="right" style="padding:10px 0 4px;font-size:15px;font-weight:700;white-space:nowrap">' . $pct . ' su 100</td></tr>'
                . '<tr><td colspan="2" style="padding:0 0 6px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;background:#e7e7ee"><tr>'
                . ($pct > 0 ? '<td class="tq-barra-email" width="' . $pct . '%" style="background:#7c3aed;height:14px;line-height:14px;font-size:1px">&nbsp;</td>' : '')
                . ($pct < 100 ? '<td width="' . (100 - $pct) . '%" style="height:14px;line-height:14px;font-size:1px">&nbsp;</td>' : '') . '</tr></table></td></tr>';
            $tb = $testo((string)($b['testo'] ?? ''), (string)($b['breve'] ?? ''));
            if ($tb !== '') $corpo .= '<tr><td colspan="2" style="padding:0 0 8px;font-size:15px;line-height:1.55">' . $tb . '</td></tr>';
        }
        $corpo .= '</table>';
    }
    if ($p['pulsante'] !== '') $corpo .= str_replace(['class="tq-azione"', 'class="btn btn-viola"', '<span class="pl-nascosto-vista"> (si apre in una nuova scheda)</span>'], ['style="margin:22px 0"', 'style="display:inline-block;background:#7c3aed;color:#fff;padding:12px 22px;border-radius:10px;text-decoration:none;font-weight:700"', ''], $p['pulsante']); // 3.16.0: nell'email niente testo nascosto
    if (trim($t['dati']['avvertenza']) !== '') $corpo .= '<p style="font-size:13px;color:#555;margin-top:20px">' . nl2br(h($t['dati']['avvertenza']), false) . '</p>';
    return ['Il tuo risultato: ' . $t['nome'], moduli_email_html($t['nome'] . ': ' . $p['titolo'], $corpo, 'Rivedi il risultato', $link)];
}
