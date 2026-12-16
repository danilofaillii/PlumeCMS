<?php
/**
 * 3.14.0: le campagne che si ripetono (ricorrenti), nel pannello e negli spazi dei professionisti. Manuale tecnico, capitolo 102.
 *
 * Una campagna ricorrente è una "madre" (stato 'periodica') con la sua regola in ricorrenza (JSON): ogni settimana (giorno e ora),
 * ogni mese (un giorno del mese, o il primo, secondo, terzo, quarto, ultimo giorno della settimana scelto), ogni N giorni; una
 * data di inizio e, se si vuole, una di fine. A ogni giro (ricorrenza_prossima arrivata) il giro del cron, dentro il lucchetto
 * dell'invio (newsletter_invia_giro), crea una "figlia": una campagna normale copiata dalla madre, con ricorrenza_madre e
 * ricorrenza_giro (la data del giro). La coppia (ricorrenza_madre, ricorrenza_giro) è unica nel database: anche con due giri del
 * cron insieme la figlia di un giorno nasce una volta sola. La figlia parte subito, ai destinatari di quel giorno (tag o
 * segmento valutati quando parte) e con le regole di sempre su chi riceve.
 *
 * Se il sito è stato fermo, al primo giro utile parte UN solo giro (quello più recente passato), mai tutti quelli persi: la
 * prossima data si calcola dopo "adesso".
 *
 * Stati della ripetizione (ricorrenza_stato): attiva, pausa (niente giri, la prossima data si ricalcola alla ripresa), ferma
 * (per sempre), finita (passata la data di fine).
 *
 * Orologio: nl_adesso(). Solo per le prove, CMS_INVII_ADESSO nel config ('AAAA-MM-GG HH:MM:SS') sposta il tempo dei giri
 * ricorrenti e dell'innesco "N giorni dopo una data" (come CMS_PALINSESTO_ADESSO del palinsesto).
 */

const NL_PER_GIORNI = [1 => 'lunedì', 2 => 'martedì', 3 => 'mercoledì', 4 => 'giovedì', 5 => 'venerdì', 6 => 'sabato', 7 => 'domenica'];
const NL_PER_ORDINALI = [1 => 'primo', 2 => 'secondo', 3 => 'terzo', 4 => 'quarto', 5 => 'ultimo'];
const NL_PER_STATI = ['attiva' => 'Attiva', 'pausa' => 'In pausa', 'ferma' => 'Fermata', 'finita' => 'Finita'];
/** Quanti giorni avanti si cerca la prossima data (ogni N giorni arriva al massimo a 365). */
const NL_PER_CERCA_GIORNI = 800;

function nl_per_schema(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    if (get_setting('newsletter_periodiche_schema', '') === '1') return;
    $t = tbl('newsletter_campagne');
    $col = db()->query('SHOW COLUMNS FROM ' . $t)->fetchAll(PDO::FETCH_COLUMN);
    $nuove = [
        'ricorrenza' => 'TEXT NULL',
        'ricorrenza_stato' => "VARCHAR(8) NOT NULL DEFAULT ''",
        'ricorrenza_prossima' => 'DATETIME DEFAULT NULL',
        'ricorrenza_madre' => 'INT(11) NOT NULL DEFAULT 0',
        'ricorrenza_giro' => 'DATE DEFAULT NULL',
        'tag_dest' => "VARCHAR(255) NOT NULL DEFAULT ''",
    ];
    foreach ($nuove as $c => $def) if (!in_array($c, $col, true)) db()->exec("ALTER TABLE $t ADD COLUMN `$c` $def");
    $chiavi = array_column(db()->query('SHOW INDEX FROM ' . $t)->fetchAll(), 'Key_name');
    if (!in_array('ricorrenza_giro_unico', $chiavi, true)) db()->exec("ALTER TABLE $t ADD UNIQUE KEY `ricorrenza_giro_unico` (`ricorrenza_madre`, `ricorrenza_giro`)");
    if (!in_array('ricorrenza_prossima', $chiavi, true)) db()->exec("ALTER TABLE $t ADD KEY `ricorrenza_prossima` (`ricorrenza_stato`, `ricorrenza_prossima`)");
    save_setting('newsletter_periodiche_schema', '1');
}

/** Adesso (timestamp). Nelle prove CMS_INVII_ADESSO sposta l'orologio; con CMS_INVII_DA (timestamp) il tempo poi scorre. */
function nl_adesso(): int {
    if (defined('CMS_INVII_ADESSO') && is_string(CMS_INVII_ADESSO) && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', CMS_INVII_ADESSO) && ($t = strtotime(CMS_INVII_ADESSO)) !== false) {
        return $t + (defined('CMS_INVII_DA') ? max(0, time() - (int)CMS_INVII_DA) : 0);
    }
    return time();
}

/** Una data AAAA-MM-GG vera (niente 31 febbraio). */
function nl_per_data_vera(string $d): bool {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m)) return false;
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]) && (int)$m[1] >= 2000 && (int)$m[1] <= 2100;
}

/**
 * La regola dal modulo (pannello o spazio). Ritorna la regola normalizzata o il messaggio d'errore per chi la scrive.
 * Campi: tipo (settimana, mese, giorni), ora (HH:MM), giorno (1-7 per la settimana, 1-31 per il mese), modo del mese
 * (giorno o ordinale), ordinale (1-5, 5 = ultimo), giorno_sett (1-7), ogni (1-365), inizio, fine.
 */
function nl_per_regola(array $p): array|string {
    $s = fn($k) => is_scalar($p[$k] ?? null) ? trim((string)$p[$k]) : '';
    $tipo = $s('tipo');
    if (!in_array($tipo, ['settimana', 'mese', 'giorni'], true)) return 'Scegli ogni quanto ripeterla: ogni settimana, ogni mese o ogni tanti giorni.';
    $ora = $s('ora');
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $ora)) return 'Scrivi l\'ora dell\'invio come 09:30.';
    $inizio = $s('inizio');
    if ($inizio === '') $inizio = date('Y-m-d', nl_adesso());
    if (!nl_per_data_vera($inizio)) return 'La data di inizio non è una data vera: scegline una dal calendario.';
    $fine = $s('fine');
    if ($fine !== '' && !nl_per_data_vera($fine)) return 'La data di fine non è una data vera: scegline una dal calendario, oppure lasciala vuota.';
    if ($fine !== '' && $fine < $inizio) return 'La data di fine viene prima di quella di inizio.';
    $r = ['tipo' => $tipo, 'ora' => $ora, 'inizio' => $inizio, 'fine' => $fine];
    $intero = function (string $k, int $min, int $max) use ($s): ?int {
        $v = $s($k);
        return preg_match('/^\d{1,3}$/', $v) && (int)$v >= $min && (int)$v <= $max ? (int)$v : null;
    };
    if ($tipo === 'settimana') {
        if (($g = $intero('giorno', 1, 7)) === null) return 'Scegli il giorno della settimana.';
        $r['giorno'] = $g;
    } elseif ($tipo === 'mese') {
        $modo = $s('modo') === 'ordinale' ? 'ordinale' : 'giorno';
        $r['modo'] = $modo;
        if ($modo === 'giorno') {
            if (($g = $intero('giorno', 1, 31)) === null) return 'Scegli il giorno del mese, da 1 a 31.';
            $r['giorno'] = $g;
        } else {
            if (($o = $intero('ordinale', 1, 5)) === null) return 'Scegli quale: il primo, il secondo, il terzo, il quarto o l\'ultimo.';
            if (($g = $intero('giorno_sett', 1, 7)) === null) return 'Scegli il giorno della settimana.';
            $r['ordinale'] = $o; $r['giorno_sett'] = $g;
        }
    } else {
        if (($n = $intero('ogni', 1, 365)) === null) return 'Scrivi ogni quanti giorni: un numero da 1 a 365.';
        $r['ogni'] = $n;
    }
    return $r;
}

/** La regola salvata (JSON) di una campagna, già controllata. null se non c'è o non vale. */
function nl_per_regola_di(array $c): ?array {
    $j = json_decode((string)($c['ricorrenza'] ?? ''), true);
    if (!is_array($j)) return null;
    $r = nl_per_regola($j);
    return is_array($r) ? $r : null;
}

/** Il giorno $d (AAAA-MM-GG) è un giorno della regola? */
function nl_per_giorno_ok(array $r, DateTimeImmutable $d): bool {
    $dow = (int)$d->format('N');
    if ($r['tipo'] === 'settimana') return $dow === $r['giorno'];
    if ($r['tipo'] === 'giorni') {
        $da = new DateTimeImmutable($r['inizio'] . ' 12:00:00');
        $n = (int)$da->diff($d->setTime(12, 0))->format('%r%a');
        return $n >= 0 && $n % $r['ogni'] === 0;
    }
    $gm = (int)$d->format('j'); $ultimo = (int)$d->format('t');
    if ($r['modo'] === 'giorno') return $gm === min($r['giorno'], $ultimo); // il 31 nei mesi corti è l'ultimo giorno
    if ($dow !== $r['giorno_sett']) return false;
    return $r['ordinale'] === 5 ? $gm + 7 > $ultimo : intdiv($gm - 1, 7) + 1 === $r['ordinale'];
}

/**
 * La prossima volta della regola DOPO $dopo (timestamp), nel fuso del sito; null se non ce n'è più (passata la fine). Un'ora
 * che non esiste (il cambio dell'ora legale) va all'ora dopo, come fa PHP.
 */
function nl_per_prossima(array $r, int $dopo): ?int {
    [$hh, $mm] = array_map('intval', explode(':', $r['ora']));
    $giorno = new DateTimeImmutable(max($r['inizio'], date('Y-m-d', $dopo)) . ' 00:00:00');
    for ($i = 0; $i < NL_PER_CERCA_GIORNI; $i++, $giorno = $giorno->modify('+1 day')) {
        $g = $giorno->format('Y-m-d');
        if ($r['fine'] !== '' && $g > $r['fine']) return null;
        if (!nl_per_giorno_ok($r, $giorno)) continue;
        $t = $giorno->setTime($hh, $mm)->getTimestamp();
        if ($t > $dopo) return $t;
    }
    return null;
}

/** La regola in parole ("ogni lunedì alle 09:00, dal 01/01/2027"). */
function nl_per_testo(array $r): string {
    $o = ' alle ' . $r['ora'];
    if ($r['tipo'] === 'settimana') $t = 'ogni ' . NL_PER_GIORNI[$r['giorno']] . $o;
    elseif ($r['tipo'] === 'giorni') $t = ($r['ogni'] === 1 ? 'ogni giorno' : 'ogni ' . $r['ogni'] . ' giorni') . $o;
    elseif ($r['modo'] === 'giorno') $t = 'ogni mese il giorno ' . $r['giorno'] . ($r['giorno'] > 28 ? ' (nei mesi più corti l\'ultimo giorno)' : '') . $o;
    else $t = 'ogni mese il' . ($r['ordinale'] === 5 ? 'l\'ultimo' : ' ' . NL_PER_ORDINALI[$r['ordinale']]) . ' ' . NL_PER_GIORNI[$r['giorno_sett']] . $o;
    $t = str_replace('il l\'ultimo', 'l\'ultimo', $t);
    $t .= ', dal ' . date('d/m/Y', strtotime($r['inizio']));
    if ($r['fine'] !== '') $t .= ' al ' . date('d/m/Y', strtotime($r['fine']));
    return $t;
}

/** Il modulo della regola (pannello e spazio usano lo stesso): nomi dei campi con il prefisso ric_. $classi: classi CSS. */
function nl_per_campi(?array $r, string $pre = 'ric', array $classi = []): string {
    $r ??= ['tipo' => 'settimana', 'ora' => '09:00', 'giorno' => 1, 'inizio' => date('Y-m-d', nl_adesso()), 'fine' => ''];
    $cl = fn($k) => isset($classi[$k]) ? ' class="' . h($classi[$k]) . '"' : '';
    $opz = function (array $v, $scelto) { $o = ''; foreach ($v as $k => $t) $o .= '<option value="' . h((string)$k) . '"' . ((string)$k === (string)$scelto ? ' selected' : '') . '>' . h($t) . '</option>'; return $o; };
    $mesi = []; for ($i = 1; $i <= 31; $i++) $mesi[$i] = (string)$i;
    $o = '<fieldset' . $cl('fieldset') . '><legend>Ogni quanto</legend>';
    foreach (['settimana' => 'Ogni settimana', 'mese' => 'Ogni mese', 'giorni' => 'Ogni tanti giorni'] as $k => $t)
        $o .= '<label' . $cl('spunta') . '><input type="radio" name="' . $pre . '_tipo" value="' . $k . '"' . ($r['tipo'] === $k ? ' checked' : '') . '> ' . h($t) . '</label>';
    $o .= '</fieldset>';
    $o .= '<div' . $cl('gruppo') . '><label for="' . $pre . '-giorno-s">Se ogni settimana: il giorno</label><select id="' . $pre . '-giorno-s" name="' . $pre . '_giorno_s">' . $opz(NL_PER_GIORNI, $r['tipo'] === 'settimana' ? $r['giorno'] : 1) . '</select></div>';
    $o .= '<fieldset' . $cl('fieldset') . '><legend>Se ogni mese</legend>'
        . '<label' . $cl('spunta') . '><input type="radio" name="' . $pre . '_modo" value="giorno"' . (($r['modo'] ?? 'giorno') === 'giorno' ? ' checked' : '') . '> Un giorno del mese</label>'
        . '<div' . $cl('gruppo') . '><label for="' . $pre . '-giorno-m">Il giorno</label><select id="' . $pre . '-giorno-m" name="' . $pre . '_giorno_m">' . $opz($mesi, $r['tipo'] === 'mese' && ($r['modo'] ?? '') === 'giorno' ? $r['giorno'] : 1) . '</select></div>'
        . '<label' . $cl('spunta') . '><input type="radio" name="' . $pre . '_modo" value="ordinale"' . (($r['modo'] ?? '') === 'ordinale' ? ' checked' : '') . '> Un giorno della settimana del mese</label>'
        . '<div' . $cl('gruppo') . '><label for="' . $pre . '-ord">Quale</label><select id="' . $pre . '-ord" name="' . $pre . '_ordinale">' . $opz(NL_PER_ORDINALI, $r['ordinale'] ?? 1) . '</select></div>'
        . '<div' . $cl('gruppo') . '><label for="' . $pre . '-gs">Giorno della settimana</label><select id="' . $pre . '-gs" name="' . $pre . '_giorno_sett">' . $opz(NL_PER_GIORNI, $r['giorno_sett'] ?? 1) . '</select></div>'
        . '<p' . $cl('aiuto') . '>Il 29, il 30 e il 31: nei mesi che non li hanno parte l\'ultimo giorno del mese.</p></fieldset>';
    $o .= '<div' . $cl('gruppo') . '><label for="' . $pre . '-ogni">Se ogni tanti giorni: ogni quanti</label><input type="number" id="' . $pre . '-ogni" name="' . $pre . '_ogni" min="1" max="365" value="' . (int)($r['ogni'] ?? 7) . '"></div>';
    $o .= '<div' . $cl('gruppo') . '><label for="' . $pre . '-ora">Ora (ora di ' . h(date_default_timezone_get()) . ')</label><input type="time" id="' . $pre . '-ora" name="' . $pre . '_ora" value="' . h($r['ora']) . '" required></div>';
    $o .= '<div' . $cl('gruppo') . '><label for="' . $pre . '-inizio">Dal giorno</label><input type="date" id="' . $pre . '-inizio" name="' . $pre . '_inizio" value="' . h($r['inizio']) . '" required></div>';
    $o .= '<div' . $cl('gruppo') . '><label for="' . $pre . '-fine">Fino al giorno (facoltativo)</label><input type="date" id="' . $pre . '-fine" name="' . $pre . '_fine" value="' . h($r['fine']) . '"></div>';
    return $o;
}

/** La regola dal POST del modulo di nl_per_campi(). */
function nl_per_regola_da_post(array $p, string $pre = 'ric'): array|string {
    $v = fn($k) => is_scalar($p[$pre . '_' . $k] ?? null) ? (string)$p[$pre . '_' . $k] : '';
    $tipo = $v('tipo');
    return nl_per_regola(['tipo' => $tipo, 'ora' => $v('ora'), 'inizio' => $v('inizio'), 'fine' => $v('fine'),
        'giorno' => $tipo === 'settimana' ? $v('giorno_s') : $v('giorno_m'), 'modo' => $v('modo'), 'ordinale' => $v('ordinale'),
        'giorno_sett' => $v('giorno_sett'), 'ogni' => $v('ogni')]);
}

/**
 * Fa diventare una campagna (bozza o programmata) ricorrente, o cambia la regola di una ricorrente. Ritorna '' o il messaggio.
 * Il test A/B, i rinvii e le copie per i nuovi contatti non si ripetono; negli spazi "Solo alcune persone" neanche.
 */
function nl_per_imposta(int $id, array $r): string {
    nl_per_schema();
    $c = newsletter_campagna($id);
    if (!$c) return 'Campagna non trovata.';
    if (($c['tipo'] ?? '') === 'ab' || (int)($c['rinvio_di'] ?? 0) || (int)($c['padre_id'] ?? 0) || (int)($c['ricorrenza_madre'] ?? 0)) return 'Questa campagna non si può ripetere (test A/B, rinvio, copia o giro di un\'altra ricorrente).';
    if (!in_array($c['stato'], ['bozza', 'programmata', 'periodica'], true) || (int)($c['archiviata'] ?? 0)) return 'Si ripete solo una bozza, una campagna programmata o una già ricorrente.';
    if ($c['stato'] === 'periodica' && in_array($c['ricorrenza_stato'], ['ferma', 'finita'], true)) return 'Questa ripetizione è chiusa: per ripartire duplica la campagna.';
    if ((int)($c['proprietario_id'] ?? 0) > 0 && nl_prop_dest($c)['tipo'] === 'persone') return 'Un\'email che si ripete va a tutti i tuoi contatti o a chi ha un tag: «Solo alcune persone» non si ripete.';
    $prossima = nl_per_prossima($r, nl_adesso());
    if ($prossima === null) return 'Con queste date non c\'è nessun giro nel futuro: cambia la data di fine.';
    $stato = $c['stato'] === 'periodica' && $c['ricorrenza_stato'] === 'pausa' ? 'pausa' : 'attiva';
    db()->prepare('UPDATE ' . tbl('newsletter_campagne') . " SET stato = 'periodica', invio_at = NULL, orario_migliore = 0, ricorrenza = ?, ricorrenza_stato = ?, ricorrenza_prossima = ?, aggiornato = NOW() WHERE id = ?")
        ->execute([json_encode($r), $stato, date('Y-m-d H:i:s', $prossima), $id]);
    return '';
}

/** Pausa, riprendi, ferma. Ritorna '' o il messaggio. */
function nl_per_cambia(int $id, string $azione): string {
    nl_per_schema();
    $c = newsletter_campagna($id);
    if (!$c || $c['stato'] !== 'periodica') return 'Questa campagna non si ripete.';
    $t = tbl('newsletter_campagne');
    if ($azione === 'pausa') {
        $st = db()->prepare("UPDATE $t SET ricorrenza_stato = 'pausa', aggiornato = NOW() WHERE id = ? AND ricorrenza_stato = 'attiva'");
        $st->execute([$id]);
        return $st->rowCount() ? '' : 'Si mette in pausa solo una ripetizione attiva.';
    }
    if ($azione === 'riprendi') {
        $r = nl_per_regola_di($c);
        $p = $r ? nl_per_prossima($r, nl_adesso()) : null;
        if ($p === null) { db()->prepare("UPDATE $t SET ricorrenza_stato = 'finita', ricorrenza_prossima = NULL WHERE id = ?")->execute([$id]); return 'Non ci sono più giri: la data di fine è passata. La ripetizione è finita.'; }
        $st = db()->prepare("UPDATE $t SET ricorrenza_stato = 'attiva', ricorrenza_prossima = ?, aggiornato = NOW() WHERE id = ? AND ricorrenza_stato = 'pausa'");
        $st->execute([date('Y-m-d H:i:s', $p), $id]);
        return $st->rowCount() ? '' : 'Si riprende solo una ripetizione in pausa.';
    }
    if ($azione === 'ferma') {
        $st = db()->prepare("UPDATE $t SET ricorrenza_stato = 'ferma', ricorrenza_prossima = NULL, aggiornato = NOW() WHERE id = ? AND ricorrenza_stato IN ('attiva', 'pausa')");
        $st->execute([$id]);
        return $st->rowCount() ? '' : 'Questa ripetizione è già chiusa.';
    }
    return 'Azione sconosciuta.';
}

/** I giri di una madre, dal più recente. */
function nl_per_giri(int $madre, int $quanti = 100): array {
    nl_per_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('newsletter_campagne') . ' WHERE ricorrenza_madre = ? ORDER BY ricorrenza_giro DESC, id DESC LIMIT ' . max(1, min(500, $quanti)));
    $st->execute([$madre]);
    return $st->fetchAll();
}

/** Le colonne della madre che passano alla figlia (tutto tranne quelle dello stato, dei numeri e della ripetizione). */
function nl_per_colonne_copia(): array {
    static $c = null;
    if ($c !== null) return $c;
    $fuori = ['id', 'stato', 'invio_at', 'inviate', 'errori', 'destinatari', 'creato', 'aggiornato', 'archiviata', 'padre_id', 'rinvio_di', 'rinvio_fatto',
        'ricorrenza', 'ricorrenza_stato', 'ricorrenza_prossima', 'ricorrenza_madre', 'ricorrenza_giro', 'nome', 'orario_migliore'];
    $c = array_values(array_filter(db()->query('SHOW COLUMNS FROM ' . tbl('newsletter_campagne'))->fetchAll(PDO::FETCH_COLUMN), fn($x) => !in_array($x, $fuori, true) && preg_match('/^[a-z0-9_]+$/', $x)));
    return $c;
}

/**
 * Il giro delle ricorrenti (dentro il lucchetto dell'invio): per ogni madre attiva arrivata alla sua ora nasce la figlia del
 * giorno e la madre passa alla prossima data dopo adesso (i giri persi mentre il sito era fermo non si recuperano: ne parte uno).
 * Le madri degli spazi chiusi aspettano (la prossima data resta: il giro parte quando lo spazio riapre). Ritorna le righe di log.
 */
function nl_per_giro(): array {
    nl_per_schema();
    $log = [];
    $adesso = nl_adesso();
    $t = tbl('newsletter_campagne');
    $st = db()->prepare("SELECT * FROM $t WHERE stato = 'periodica' AND ricorrenza_stato = 'attiva' AND ricorrenza_prossima IS NOT NULL AND ricorrenza_prossima <= ? ORDER BY ricorrenza_prossima, id LIMIT 50");
    $st->execute([date('Y-m-d H:i:s', $adesso)]);
    $fermi = function_exists('cms_filtro') ? cms_filtro('newsletter_proprietari_chiusi', null) : null;
    foreach ($st->fetchAll() as $m) {
        $id = (int)$m['id'];
        $p = (int)($m['proprietario_id'] ?? 0);
        if ($p > 0 && (!is_array($fermi) || in_array($p, $fermi, true))) continue; // addon spento o spazio chiuso: aspetta
        $r = nl_per_regola_di($m);
        if (!$r) { db()->prepare("UPDATE $t SET ricorrenza_stato = 'ferma', ricorrenza_prossima = NULL WHERE id = ?")->execute([$id]); $log[] = "ricorrente $id: regola non valida, fermata"; continue; }
        // Il giro è l'ultima data della regola già arrivata (dopo un sito fermo, la più recente: le altre non si recuperano).
        $x = strtotime((string)$m['ricorrenza_prossima']);
        for ($k = 0; $k < 400 && ($n = nl_per_prossima($r, $x)) !== null && $n <= $adesso; $k++) $x = $n;
        $giro = date('Y-m-d', $x);
        // La madre passa avanti PRIMA della figlia, con un UPDATE condizionato: un secondo giro insieme non la trova più arrivata.
        $prossima = nl_per_prossima($r, max($adesso, $x));
        $av = db()->prepare("UPDATE $t SET ricorrenza_prossima = ?, ricorrenza_stato = ? WHERE id = ? AND ricorrenza_stato = 'attiva' AND ricorrenza_prossima = ?");
        $av->execute([$prossima === null ? null : date('Y-m-d H:i:s', $prossima), $prossima === null ? 'finita' : 'attiva', $id, $m['ricorrenza_prossima']]);
        if ($av->rowCount() !== 1) continue;
        $col = nl_per_colonne_copia();
        $lista = implode(', ', array_map(fn($x) => "`$x`", $col));
        $nome = mb_substr(newsletter_4byte_fuori((string)($m['nome'] !== '' ? $m['nome'] : $m['oggetto'])), 0, 120) . ', giro del ' . date('d/m/Y', strtotime($giro));
        try {
            db()->prepare("INSERT INTO $t ($lista, nome, stato, invio_at, ricorrenza_madre, ricorrenza_giro, creato, aggiornato) SELECT $lista, ?, 'programmata', NOW(), id, ?, NOW(), NOW() FROM $t WHERE id = ?")
                ->execute([newsletter_4byte_dentro($nome), $giro, $id]);
            $log[] = "ricorrente $id: giro del $giro nato (campagna " . (int)db()->lastInsertId() . ')';
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { $log[] = "ricorrente $id: il giro del $giro c'era già"; continue; } // chiave unica: una figlia per giorno
            throw $e;
        }
    }
    return $log;
}

/** In parole, per l'elenco: lo stato della ripetizione e la prossima data. */
function nl_per_riassunto(array $c): string {
    $r = nl_per_regola_di($c);
    $t = $r ? ucfirst(nl_per_testo($r)) : 'Regola non valida';
    $s = NL_PER_STATI[$c['ricorrenza_stato']] ?? 'Attiva';
    if ($c['ricorrenza_stato'] === 'attiva' && $c['ricorrenza_prossima']) $t .= '. Prossimo giro: ' . date('d/m/Y \a\l\l\e H:i', strtotime((string)$c['ricorrenza_prossima']));
    return $s . '. ' . $t . '.';
}
