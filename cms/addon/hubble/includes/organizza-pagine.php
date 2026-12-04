<?php
/**
 * Hubble, la console (2.62.0): i pezzi di pagina dell'organizzazione. Il motore sta in includes/organizza.php.
 *
 *   Nel dettaglio di un sito (solo il tecnico proprietario, mai su un sito oltre il limite): "Note e promemoria", "Etichette",
 *   "Finestra di manutenzione". Il cliente in sola lettura non vede niente di tutto questo.
 *   /hubble/etichette/      (solo il tecnico) crea, rinomina, cambia colore ed elimina le etichette; per ognuna i siti che la hanno
 *   Nelle conferme di aggiornamento, pulizia e copia (un sito o tanti): i siti fuori dalla finestra e "Ignora la finestra", che chiede
 *   una seconda conferma. Nel Riepilogo e in Siti: il filtro per etichetta (?e=N) e "Seleziona tutto il gruppo".
 *
 * Ogni POST passa da hc_post_ok() (token e Origin) in hc_pagina(); ogni azione rilegge il sito o l'etichetta con l'account (niente id di
 * altri account). Ogni testo scritto dal tecnico passa da h().
 */

// ------------------------------------------------------------ Il dettaglio di un sito

/** Le pastiglie delle etichette di un sito del tecnico ('' se non ne ha), con il link al filtro dei siti. */
function hc_etichette_sito_html(array $s, int $account): string {
    $ee = hc_etichette_mappa($account)[(int)$s['id']] ?? [];
    if (!$ee) return '';
    $h = '<span class="hc-tags">';
    foreach ($ee as $e) $h .= hc_etichetta_html($e, 'span', '/hubble/siti/?e=' . (int)$e['id']);
    return $h . '</span>';
}

/** Le tre sezioni del dettaglio: note e promemoria, etichette, finestra di manutenzione. Solo per il tecnico proprietario. */
function hc_sezioni_organizza(array $s, array $a): string {
    return hc_sezione_note($s, $a) . hc_sezione_etichette_sito($s, $a) . hc_sezione_finestra($s, $a);
}

function hc_sezione_note(array $s, array $a): string {
    $id = h($s['sito_id']);
    $c = hc_csrf_campo();
    $tz = hc_fuso($a);
    $oggi = hc_oggi_in($tz);
    $h = '<section class="hc-fronte hc-note" id="note" aria-labelledby="hc-f-note"><h2 id="hc-f-note">Note e promemoria</h2>'
        . '<p class="hc-aiuto">Le vedi solo tu: il cliente che segue il sito in sola lettura non le vede.</p>';
    $h .= '<form method="post" action="/hubble/sito/' . $id . '/#note" class="hc-note-form">' . $c . '<input type="hidden" name="azione" value="note">'
        . '<label for="hc-note-testo">Note sul sito</label>'
        . '<textarea id="hc-note-testo" name="note" rows="5" maxlength="' . HC_NOTA_MAX . '" aria-describedby="hc-note-aiuto">' . h((string)($s['note'] ?? '')) . '</textarea>'
        . '<small class="hc-aiuto" id="hc-note-aiuto">Per esempio dove sta l\'hosting, chi è il referente, cosa si è concordato. Al massimo ' . HC_NOTA_MAX . ' caratteri.'
        . (!empty($s['note_agg']) ? ' Salvate il ' . h(hc_data((string)$s['note_agg'])) . '.' : '') . '</small>'
        . '<p class="hc-azioni"><button class="btn btn-filo" type="submit">Salva le note</button></p></form>';
    // I promemoria da fare
    $pp = hc_promemoria_di((int)$s['id']);
    $h .= '<h3 id="promemoria">Promemoria</h3>';
    if ($pp) {
        $h .= '<ul class="hc-promemoria">';
        foreach ($pp as $p) {
            $g = (string)$p['giorno'];
            $arrivato = $g <= $oggi;
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', $g);
            $quando = $d ? HC_GIORNI_SETT[(int)$d->format('N')] . ' ' . (int)$d->format('j') . ' ' . HC_MESI[(int)$d->format('n')] . ' ' . $d->format('Y') : $g;
            $h .= '<li class="hc-pm' . ($arrivato ? ' hc-pm-arrivato' : '') . '">' . ($arrivato ? hc_segno('attenzione') : '')
                . '<span class="hc-pm-testo"><b>' . h((string)$p['testo']) . '</b><span class="hc-pm-quando">' . h($arrivato ? 'Da fare: arrivato ' . hc_promemoria_da($g, $oggi) : $quando) . '</span></span>'
                . '<span class="hc-pm-azioni"><form method="post" action="/hubble/sito/' . $id . '/#promemoria">' . $c . '<input type="hidden" name="azione" value="promemoria-fatto"><input type="hidden" name="id" value="' . (int)$p['id'] . '"><button class="btn btn-filo" type="submit">Fatto<span class="sr-solo">: ' . h((string)$p['testo']) . '</span></button></form>'
                . '<form method="post" action="/hubble/sito/' . $id . '/#promemoria">' . $c . '<input type="hidden" name="azione" value="promemoria-elimina"><input type="hidden" name="id" value="' . (int)$p['id'] . '"><button class="hc-link" type="submit">Elimina<span class="sr-solo">: ' . h((string)$p['testo']) . '</span></button></form></span></li>';
        }
        $h .= '</ul>';
    } else $h .= '<p class="hc-vuoto" id="hc-pm-vuoto">Nessun promemoria da fare per questo sito.</p>';
    $fatti = hc_promemoria_di((int)$s['id'], true, 5);
    if ($fatti) {
        $h .= '<details class="hc-pm-fatti"><summary>Gli ultimi fatti</summary><ul class="hc-elenco">';
        foreach ($fatti as $p) $h .= '<li>' . h((string)$p['testo']) . ' <small>(fatto il ' . h(hc_data((string)$p['fatto'], false)) . ')</small></li>';
        $h .= '</ul></details>';
    }
    $max = date('Y-m-d', strtotime($oggi . ' +' . HC_PROMEMORIA_ANNI . ' years'));
    $h .= '<form method="post" action="/hubble/sito/' . $id . '/#promemoria" class="hc-pm-nuovo">' . $c . '<input type="hidden" name="azione" value="promemoria-aggiungi">'
        . '<div class="hc-pm-campi"><label for="hc-pm-giorno"><span>Il giorno</span><input id="hc-pm-giorno" name="giorno" type="date" min="' . h($oggi) . '" max="' . h($max) . '" value="' . h($oggi) . '" required></label>'
        . '<label for="hc-pm-cosa"><span>Cosa ricordare</span><input id="hc-pm-cosa" name="testo" type="text" maxlength="' . HC_PROMEMORIA_TESTO . '" required placeholder="per esempio: rinnovare il dominio"></label></div>'
        . '<p class="hc-azioni"><button class="btn btn-viola" type="submit">Aggiungi il promemoria</button></p>'
        . '<small class="hc-aiuto">Quel giorno il promemoria compare qui e nel Riepilogo, in "Da fare adesso", e ti mandiamo un\'email (una sola). Resta finché non premi "Fatto".</small></form>';
    return $h . '</section>';
}

function hc_sezione_etichette_sito(array $s, array $a): string {
    $id = h($s['sito_id']);
    $tutte = hc_etichette_di((int)$a['id']);
    $mie = array_map(fn($e) => $e['id'], hc_etichette_mappa((int)$a['id'])[(int)$s['id']] ?? []);
    $h = '<section class="hc-fronte" id="etichette" aria-labelledby="hc-f-et"><h2 id="hc-f-et">Etichette</h2>';
    if (!$tutte) return $h . '<p class="hc-vuoto">Non hai ancora etichette. Con le etichette raggruppi i siti (per esempio "negozi" o "da rinnovare") e li filtri nel Riepilogo e in Siti. <a href="/hubble/etichette/">Crea la prima etichetta</a>.</p></section>';
    $h .= '<form method="post" action="/hubble/sito/' . $id . '/#etichette">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="etichette">'
        . '<fieldset class="hc-tags-scelta"><legend>Le etichette di questo sito</legend>';
    foreach ($tutte as $e) {
        $h .= '<label class="hc-tag-spunta"><input type="checkbox" name="etichette[]" value="' . (int)$e['id'] . '"' . (in_array((int)$e['id'], $mie, true) ? ' checked' : '') . '> ' . hc_etichetta_html(['nome' => $e['nome'], 'colore' => $e['colore']]) . '</label>';
    }
    return $h . '</fieldset><p class="hc-azioni"><button class="btn btn-filo" type="submit">Salva le etichette</button> <a href="/hubble/etichette/">Gestisci le etichette</a></p></form></section>';
}

function hc_sezione_finestra(array $s, array $a): string {
    $id = h($s['sito_id']);
    $f = hc_finestra_di($s);
    $chiusa = $f && !hc_sito_in_finestra($s);
    $h = '<section class="hc-fronte" id="finestra" aria-labelledby="hc-f-fin"><h2 id="hc-f-fin">Finestra di manutenzione</h2>'
        . hc_numeri([['La console lavora', hc_finestra_testo($f)], ['Adesso', hc_finestra_stato($s), $chiusa ? 'attenzione' : ($f ? 'ok' : '')], ['Fuso orario', hc_fuso_nome($a)]])
        . '<p class="hc-aiuto">Dentro la finestra partono l\'aggiornamento, la pulizia e la copia, sia quelli chiesti da qui sia quelli automatici della console (la copia settimanale, i lanci in blocco). Fuori dalla finestra aspettano con "in attesa della finestra" e partono da soli quando si apre. "Chiedi il rapporto adesso" parte sempre. Gli orari sono nel tuo fuso orario, che cambi in Account.</p>';
    $r = hc_rapporto($s);
    if ($r) {
        $agg = $r['aggiornamenti'];
        $h .= '<p class="hc-aiuto" id="hc-fin-sito">Gli aggiornamenti automatici che il sito fa da solo li decide il sito, nel suo pannello (Impostazioni, Aggiornamenti): ' . ($agg['automatici'] ? 'adesso sono accesi, dalle ' . h((string)$agg['ora']) . ' nell\'ora del sito' : 'adesso sono spenti') . '. La finestra della console non li sposta.</p>';
    }
    $h .= '<form method="post" action="/hubble/sito/' . $id . '/#finestra" class="hc-fin-form">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="finestra">'
        . hc_finestra_campi($f, 'fs') . '<p class="hc-azioni"><button class="btn btn-filo" type="submit">Salva la finestra</button></p></form>';
    return $h . '</section>';
}

/** La casella "Ignora la finestra" dei pulsanti del dettaglio, solo quando la finestra adesso è chiusa. */
function hc_ignora_casella(array $s, string $tipo): string {
    if (!hc_finestra_aspetta($s, $tipo)) return '';
    return '<label class="hc-ignora"><input type="checkbox" name="ignora_finestra" value="1"> <span>Ignora la finestra (chiede di confermare di nuovo)</span></label>';
}

/** La seconda conferma di "Ignora la finestra" per un sito: rimanda lo stesso comando con conferma_finestra=1. */
function hc_finestra_conferma_sito(array $s, string $tipo): never {
    $id = h($s['sito_id']);
    $cosa = ['aggiorna' => 'l\'aggiornamento', 'copia' => 'la copia', 'pulisci' => 'la pulizia'][$tipo] ?? 'il comando';
    $h = '<div class="hc-avviso hc-fin-rischio" role="note"><span class="hc-segno" aria-hidden="true">!</span><p><b>Adesso sei fuori dalla finestra di manutenzione di questo sito</b> (' . h(hc_finestra_testo(hc_finestra_di($s))) . '). '
        . 'Se confermi, ' . h($cosa) . ' parte adesso, mentre il sito potrebbe essere usato dai suoi visitatori. Senza confermare, aspetta e parte ' . h(hc_sito_finestra_apre($s) ?: 'quando si apre la finestra') . '.</p></div>'
        . '<form method="post" action="/hubble/sito/' . $id . '/">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="' . h($tipo) . '"><input type="hidden" name="ignora_finestra" value="1"><input type="hidden" name="conferma_finestra" value="1">'
        . '<p class="hc-azioni"><button class="btn btn-viola" type="submit" id="hc-ignora-ok">Sì, fallo partire adesso</button><a href="/hubble/sito/' . $id . '/">Annulla</a></p></form>';
    hc_html('Ignora la finestra', hc_riquadro('Far partire ' . $cosa . ' fuori dalla finestra?', $h));
}

// ------------------------------------------------------------ I lanci (aggiornamento, pulizia e copia in blocco)

/** I siti di un lancio preparato che adesso sono fuori dalla loro finestra. */
function hc_lancio_fuori(array $prep, string $tipo): array {
    return array_values(array_filter($prep['siti'], fn($s) => hc_finestra_aspetta($s, $tipo)));
}

/** Nella conferma di un lancio: quali siti aspetteranno la finestra e la casella "Ignora la finestra". */
function hc_lancio_finestra_html(array $fuori): string {
    if (!$fuori) return '';
    $h = '<div class="hc-fin-lancio" id="hc-conferma-finestra"><p><b>' . (count($fuori) === 1 ? '1 sito è fuori' : count($fuori) . ' siti sono fuori') . ' dalla finestra di manutenzione</b>: il comando aspetta e parte da solo quando la finestra si apre.</p><ul class="hc-elenco">';
    foreach (array_slice($fuori, 0, 50) as $s) $h .= '<li><b>' . h((string)$s['nome']) . '</b>: parte ' . h(hc_sito_finestra_apre($s) ?: 'quando si apre la finestra') . '</li>';
    if (count($fuori) > 50) $h .= '<li>e altri ' . (count($fuori) - 50) . '</li>';
    return $h . '</ul><p class="hc-forza-scelta"><label><input type="checkbox" name="ignora_finestra" value="1" id="hc-ignora"> Ignora la finestra: falli partire adesso</label> <small class="hc-aiuto">Prima ti chiediamo di confermare di nuovo.</small></p></div>';
}

/** Ignorare la finestra in un lancio chiede questa seconda conferma ($azione: l'indirizzo del lancio; $campi: i campi nascosti da rimandare). */
function hc_lancio_finestra_seconda(string $azione, string $tipo, array $fuori, string $campi): never {
    $cosa = ['aggiorna' => 'l\'aggiornamento', 'copia' => 'la copia', 'pulisci' => 'la pulizia'][$tipo] ?? 'il comando';
    $h = '<div class="hc-avviso hc-fin-rischio" role="note"><span class="hc-segno" aria-hidden="true">!</span><p><b>Questi siti adesso sono fuori dalla loro finestra di manutenzione.</b> Se confermi, ' . h($cosa) . ' parte adesso anche per loro, mentre i siti potrebbero essere usati dai loro visitatori. Gli altri siti del lancio non cambiano.</p></div>'
        . '<ul class="hc-elenco" id="hc-ignora-siti">';
    foreach (array_slice($fuori, 0, 100) as $s) $h .= '<li><b>' . h((string)$s['nome']) . '</b>: la finestra è ' . h(hc_finestra_testo(hc_finestra_di($s))) . '</li>';
    $h .= '</ul><form method="post" action="' . h($azione) . '">' . hc_csrf_campo() . $campi . '<input type="hidden" name="conferma" value="1"><input type="hidden" name="ignora_finestra" value="1"><input type="hidden" name="conferma_ignora" value="1">'
        . '<p class="hc-azioni"><button class="btn btn-viola" type="submit" id="hc-ignora-ok">Sì, falli partire adesso</button><a href="/hubble/siti/">Annulla</a></p></form>';
    hc_html('Ignora la finestra', hc_riquadro('Far partire ' . $cosa . ' fuori dalla finestra?', $h));
}

/**
 * Le regole comuni dei tre lanci: ritorna [ignora, fuori]. Con "Ignora la finestra" spuntata e siti fuori dalla finestra, alla conferma
 * mostra la seconda conferma (finché non arriva conferma_ignora). $forza (l'aggiornamento forzato) salta già la finestra.
 */
function hc_lancio_finestra_regola(array $prep, string $tipo, string $azione, string $campi, bool $forza = false): array {
    $fuori = hc_lancio_fuori($prep, $tipo);
    $ignora = hc_post('ignora_finestra', 1) === '1' && $fuori && !$forza;
    if ($ignora && !empty($_POST['conferma']) && hc_post('conferma_ignora', 1) !== '1') hc_lancio_finestra_seconda($azione, $tipo, $fuori, $campi);
    return [$ignora, $fuori];
}

// ------------------------------------------------------------ Le etichette

function hc_pagina_etichette(array $q, bool $post): never {
    $a = hc_richiedi('/hubble/etichette/');
    hc_solo_tecnico($a);
    $msg = $post ? '' : hc_messaggio($q); $err = '';
    $acc = (int)$a['id'];
    if ($post) {
        try {
            switch (hc_post('azione', 20)) {
                case 'crea':
                    hc_etichetta_salva($acc, 0, hc_post('nome', 120), hc_post('colore', 10));
                    $msg = 'Etichetta creata. Adesso mettila ai siti dal loro dettaglio, nella sezione Etichette.';
                    break;
                case 'cambia':
                    $id = (int)hc_post('id', 12);
                    if (!hc_etichetta($acc, $id)) throw new RuntimeException('Questa etichetta non c\'è più.');
                    hc_etichetta_salva($acc, $id, hc_post('nome', 120), hc_post('colore', 10));
                    $msg = 'Etichetta salvata.';
                    break;
                case 'elimina':
                    if (!hc_etichetta_elimina($acc, (int)hc_post('id', 12))) throw new RuntimeException('Questa etichetta non c\'è più.');
                    $msg = 'Etichetta eliminata: i siti restano come sono, senza quell\'etichetta.';
                    break;
                default: throw new RuntimeException('Richiesta non valida.');
            }
            hc_etichette_mappa_azzera();
        } catch (RuntimeException $e) { $err = $e->getMessage(); }
    }
    $c = hc_csrf_campo();
    $colori = function (string $scelto, string $pre): string {
        $h = '<fieldset class="hc-colori"><legend>Colore</legend>';
        foreach (HC_COLORI as $k => $nome) $h .= '<label class="hc-colore"><input type="radio" name="colore" value="' . $k . '"' . ($k === $scelto ? ' checked' : '') . ' id="' . $pre . '-' . $k . '"> <span class="hc-tag hc-tag-' . $k . '">' . h($nome) . '</span></label>';
        return $h . '</fieldset>';
    };
    $tutte = hc_etichette_di($acc);
    $h = '<p><a href="/hubble/siti/">&larr; Torna ai siti</a></p>'
        . '<p>Con le etichette raggruppi i siti: per esempio "negozi", "clienti di Marco", "da rinnovare a gennaio". Un sito può averne più di una. Nel Riepilogo e in Siti filtri per etichetta, e da Siti selezioni tutto il gruppo per aggiornarlo, pulirlo o fargli la copia. Le etichette le vedi solo tu.</p>';
    if ($tutte) {
        $h .= '<ul class="hc-etichette-elenco">';
        foreach ($tutte as $e) {
            $eid = (int)$e['id'];
            $h .= '<li class="hc-et-riga" id="hc-et-' . $eid . '"><div class="hc-et-testa">' . hc_etichetta_html($e, 'span', '/hubble/siti/?e=' . $eid) . '<span class="hc-et-n">' . (int)$e['siti'] . ((int)$e['siti'] === 1 ? ' sito' : ' siti') . '</span></div>'
                . '<details><summary>Cambia nome o colore<span class="sr-solo"> di ' . h((string)$e['nome']) . '</span></summary>'
                . '<form method="post" action="/hubble/etichette/">' . $c . '<input type="hidden" name="azione" value="cambia"><input type="hidden" name="id" value="' . $eid . '">'
                . '<label for="hc-et-nome-' . $eid . '">Nome</label><input id="hc-et-nome-' . $eid . '" name="nome" type="text" maxlength="' . HC_ETICHETTA_NOME . '" required value="' . h((string)$e['nome']) . '">'
                . $colori((string)$e['colore'], 'hc-c' . $eid) . '<p class="hc-azioni"><button class="btn btn-filo" type="submit">Salva</button></p></form>'
                . '<form method="post" action="/hubble/etichette/" class="hc-et-elimina">' . $c . '<input type="hidden" name="azione" value="elimina"><input type="hidden" name="id" value="' . $eid . '">'
                . '<button class="hc-link" type="submit">Elimina l\'etichetta</button></form></details></li>';
        }
        $h .= '</ul>';
    } else $h .= '<p class="hc-vuoto" id="hc-et-vuoto">Non hai ancora etichette: crea la prima qui sotto.</p>';
    if (count($tutte) < HC_ETICHETTE_MAX) {
        $h .= '<section class="modulo hc-modulo" id="hc-et-nuova"><h2>Una etichetta nuova</h2><form method="post" action="/hubble/etichette/">' . $c . '<input type="hidden" name="azione" value="crea">'
            . '<label for="hc-et-nome">Nome</label><input id="hc-et-nome" name="nome" type="text" maxlength="' . HC_ETICHETTA_NOME . '" required placeholder="per esempio: negozi">'
            . $colori('blu', 'hc-cn') . '<p class="hc-azioni"><button class="btn btn-viola" type="submit">Crea l\'etichetta</button></p></form></section>';
    } else $h .= '<p class="hc-aiuto">Hai ' . HC_ETICHETTE_MAX . ' etichette, il massimo: elimina quelle che non usi più per crearne altre.</p>';
    hc_html('Etichette', hc_riquadro('Le tue etichette', $h, $msg, $err));
}

/** La barra delle etichette nel Riepilogo e in Siti: "Tutti i siti" e un'etichetta per gruppo; $url costruisce l'indirizzo con ?e=. */
function hc_barra_etichette(array $a, int $e, callable $url): string {
    if (($a['ruolo'] ?? '') !== 'tecnico') return '';
    $tutte = hc_etichette_di((int)$a['id']);
    if (!$tutte) return '';
    $h = '<nav class="hc-filtro-tag" aria-label="Filtra per etichetta"><span class="hc-ft-nome">Etichetta:</span><ul>'
        . '<li><a href="' . h($url(0)) . '"' . ($e === 0 ? ' aria-current="page" class="hc-ft-attivo"' : '') . '>Tutte</a></li>';
    foreach ($tutte as $t) {
        $id = (int)$t['id'];
        $c = isset(HC_COLORI[$t['colore']]) ? $t['colore'] : 'grigio';
        $h .= '<li><a class="hc-tag hc-tag-' . $c . ($id === $e ? ' hc-ft-attivo' : '') . '" href="' . h($url($id)) . '"' . ($id === $e ? ' aria-current="page"' : '') . '><span class="sr-solo">Etichetta: </span>' . h((string)$t['nome']) . ' <span class="hc-ft-n">' . (int)$t['siti'] . '</span></a></li>';
    }
    return $h . '</ul></nav>';
}

// ------------------------------------------------------------ Account: fuso orario e finestra dei siti nuovi

/** La sezione dell'account del tecnico: il fuso orario (per finestre e promemoria) e la finestra che prende ogni sito nuovo. */
function hc_sezione_fuso(array $a): string {
    $fuso = hc_fuso_nome($a);
    $opz = '';
    foreach (timezone_identifiers_list() as $z) $opz .= '<option value="' . h($z) . '"' . ($z === $fuso ? ' selected' : '') . '>' . h(str_replace('_', ' ', $z)) . '</option>';
    $f = hc_finestra_leggi((string)($a['finestra_nuovi'] ?? ''));
    return '<section class="modulo hc-modulo" id="hc-fuso"><h2>Fuso orario e finestra di manutenzione</h2>'
        . '<p>Gli orari delle finestre di manutenzione e il giorno dei promemoria si contano nel tuo fuso orario. La finestra qui sotto la prende da sola ogni sito che colleghi d\'ora in poi; per un sito solo la cambi nel suo dettaglio.</p>'
        . '<form method="post" action="/hubble/account/">' . hc_csrf_campo() . '<input type="hidden" name="azione" value="fuso">'
        . '<label for="hc-fuso-scelta">Fuso orario</label><select id="hc-fuso-scelta" name="fuso">' . $opz . '</select>'
        . hc_finestra_campi($f, 'fa')
        . '<label class="spunta"><input type="checkbox" name="a_tutti" value="1"> <span>Usa questa finestra anche per tutti i siti già collegati (sostituisce la loro)</span></label>'
        . '<p class="hc-azioni"><button class="btn btn-viola" type="submit">Salva</button></p></form></section>';
}
