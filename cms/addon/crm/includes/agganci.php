<?php
/**
 * Addon CRM (2.49.0): la doppia mandata con la newsletter, attraverso i filtri del nucleo.
 *
 * Newsletter verso CRM: le azioni "Crea un compito" (crm_compito) e "Crea o sposta una trattativa" (crm_trattativa) sulla tela
 * delle automazioni (filtro automazioni_azioni); l'innesco "Supera un punteggio" (crm_punteggio); "Crea compiti per chi ha
 * cliccato" dal report di una campagna (filtro campagna_azioni); ogni form del sito fa nascere o ritrova la persona
 * (evento modulo_inviato).
 * CRM verso newsletter: gli inneschi "La trattativa entra nella fase" (crm_fase) e "Compito chiuso con esito" (crm_esito);
 * i campi dei segmenti sul CRM (filtro segmenti_campi). Le automazioni partono solo per chi è iscritto alla newsletter:
 * lo decide il nucleo (newsletter_flussi_innesco()), così chi è solo nel CRM non riceve email di marketing.
 */
require_once __DIR__ . '/crm.php';

function crm_inneschi_nomi(array $n): array {
    $n['crm_fase'] = 'CRM: la trattativa entra in una fase';
    $n['crm_esito'] = 'CRM: un\'attività si chiude con un esito';
    $n['crm_punteggio'] = 'CRM: supera un punteggio di interesse';
    $n['crm_visita'] = 'CRM: visita una pagina importante del sito';
    $n['crm_preventivo'] = 'CRM: un preventivo viene accettato o rifiutato';
    return $n;
}

function crm_inneschi_cosa(array $cosa): array {
    try {
        foreach (crm_fasi() as $id => $f) $cosa['crm_fase'][(string)$id] = crm_vedi($f['nome']);
        foreach (CRM_ESITI as $k => $e) $cosa['crm_esito'][(string)$k] = $e[1];
        foreach (CRM_SOGLIE as $s) $cosa['crm_punteggio'][(string)$s] = $s . ' punti';
        foreach (crm_imp()['pagine'] as $x) $cosa['crm_visita'][(string)$x['id']] = $x['url'];
        $cosa['crm_preventivo'] = ['1' => 'Accettato', '2' => 'Rifiutato'];
    } catch (Throwable $e) { error_log('crm, scelte degli inneschi: ' . $e->getMessage()); }
    return $cosa;
}

function crm_azioni(array $a): array {
    $comm = ['persona' => 'Il commerciale della persona'];
    try { foreach (crm_commerciali() as $id => $n) $comm[(string)$id] = $n; } catch (Throwable $e) {}
    $fasi = [];
    try { foreach (crm_fasi() as $id => $f) if ($f['tipo'] !== 'persa') $fasi[(string)$id] = crm_vedi($f['nome']); } catch (Throwable $e) {}
    $a['crm_compito'] = [
        'nome' => 'CRM: crea un\'attività', 'icona' => "\u{2611}", 'descrizione' => 'Crea un\'attività nel CRM per un commerciale (per esempio: chiamare chi ha cliccato). Vale anche per chi non riceve più email.',
        'campi' => [
            'tipo' => ['etichetta' => 'Tipo di attività', 'tipo' => 'scelta', 'opzioni' => CRM_TIPI_COMPITO],
            'titolo' => ['etichetta' => 'Titolo dell\'attività', 'tipo' => 'testo', 'aiuto' => 'Per esempio: Chiamare per la proposta. Vuoto: il tipo di attività.'],
            'giorni' => ['etichetta' => 'Scadenza fra quanti giorni', 'tipo' => 'numero', 'min' => 0, 'max' => 365, 'predefinito' => 1, 'aiuto' => '0 = oggi. L\'attività scade alle 9 di quel giorno.'],
            'assegna' => ['etichetta' => 'A chi', 'tipo' => 'scelta', 'opzioni' => $comm, 'aiuto' => 'Se la persona non ha un commerciale, l\'attività resta senza: la vede l\'amministratore.'],
        ],
        'valida' => function (array $d): string {
            if (!isset(CRM_TIPI_COMPITO[$d['tipo'] ?? ''])) return 'scegli il tipo di attività.';
            $as = (string)($d['assegna'] ?? 'persona');
            if ($as !== 'persona' && !isset(crm_commerciali()[crm_intero($as)])) return 'scegli a chi va l\'attività.';
            return '';
        },
        'esegui' => 'crm_azione_compito',
    ];
    $a['crm_trattativa'] = [
        'nome' => 'CRM: crea o sposta una trattativa', 'icona' => "\u{21C4}", 'descrizione' => 'Se la persona ha una trattativa aperta la sposta nella fase scelta; se non ne ha, ne crea una nuova in quella fase.',
        'campi' => [
            'fase' => ['etichetta' => 'Fase', 'tipo' => 'scelta', 'opzioni' => $fasi],
            'titolo' => ['etichetta' => 'Titolo di una trattativa nuova', 'tipo' => 'testo', 'aiuto' => 'Per esempio: Interessato alla consulenza. Vuoto: "Trattativa di" e il nome.'],
        ],
        'valida' => function (array $d): string { return isset(crm_fasi()[crm_intero($d['fase'] ?? 0)]) ? '' : 'scegli la fase.'; },
        'esegui' => 'crm_azione_trattativa',
    ];
    return $a;
}

/** L'azione "Crea un compito" nel giro delle automazioni. */
function crm_azione_compito(array $f, array $nodo, int $iscritto): string {
    $GLOBALS['crm_sistema'] = true;
    try { return crm_azione_compito_fai($f, $nodo, $iscritto); } finally { $GLOBALS['crm_sistema'] = false; }
}
function crm_azione_compito_fai(array $f, array $nodo, int $iscritto): string {
    $d = $nodo['dati'];
    $as = (string)($d['assegna'] ?? 'persona');
    $comm = $as === 'persona' ? (int)(crm_persona_riga($iscritto)['commerciale_id'] ?? 0) : crm_intero($as);
    $giorni = max(0, min(365, crm_intero($d['giorni'] ?? 1)));
    $id = crm_compito_salva(0, ['tipo' => $d['tipo'] ?? 'chiama', 'titolo' => $d['titolo'] ?? '', 'contatto_id' => $iscritto, 'commerciale_id' => $comm, 'scadenza' => date('Y-m-d', strtotime("+$giorni day")), 'ora' => '09:00'], 'automazione «' . (string)$f['nome'] . '»', true);
    return 'attività #' . $id . ' creata nel CRM' . ($comm ? '' : ' (senza commerciale)');
}

/** L'azione "Crea o sposta una trattativa" nel giro delle automazioni. */
function crm_azione_trattativa(array $f, array $nodo, int $iscritto): string {
    $GLOBALS['crm_sistema'] = true;
    try { return crm_azione_trattativa_fai($f, $nodo, $iscritto); } finally { $GLOBALS['crm_sistema'] = false; }
}
function crm_azione_trattativa_fai(array $f, array $nodo, int $iscritto): string {
    $fase = crm_intero($nodo['dati']['fase'] ?? 0);
    if (!isset(crm_fasi()[$fase])) return 'la fase non c\'è più: niente da fare';
    $st = db()->prepare('SELECT id FROM ' . tbl('crm_trattative') . ' WHERE contatto_id = ? AND chiusa_at IS NULL ORDER BY aggiornato DESC LIMIT 1');
    $st->execute([$iscritto]);
    if ($t = (int)$st->fetchColumn()) {
        if (crm_fasi()[$fase]['tipo'] === 'persa') return 'una trattativa persa vuole il motivo: non spostata';
        crm_trattativa_sposta($t, $fase);
        return 'trattativa #' . $t . ' spostata in «' . crm_fase_nome($fase) . '»';
    }
    $p = crm_persona_riga($iscritto);
    $c = db()->prepare('SELECT nome, cognome, email FROM ' . tbl('newsletter_iscritti') . ' WHERE id = ?');
    $c->execute([$iscritto]);
    $c = $c->fetch() ?: [];
    $titolo = trim((string)($nodo['dati']['titolo'] ?? '')) ?: 'Trattativa di ' . (trim(crm_vedi(($c['nome'] ?? '') . ' ' . ($c['cognome'] ?? ''))) ?: (string)($c['email'] ?? ''));
    $ordinaria = crm_fasi()[$fase]['tipo'] === 'aperta' ? $fase : crm_fase_prima_aperta();
    db()->prepare('INSERT INTO ' . tbl('crm_trattative') . ' (titolo, contatto_id, azienda_id, commerciale_id, fase_id, creato, aggiornato) VALUES (?, ?, ?, ?, ?, NOW(), NOW())')
        ->execute([crm_pulito($titolo, 190), $iscritto, (int)($p['azienda_id'] ?? 0), (int)($p['commerciale_id'] ?? 0), $ordinaria]);
    $nuova = (int)db()->lastInsertId();
    crm_nota_scrivi(['contatto_id' => $iscritto, 'trattativa_id' => $nuova], 'fase', 'Trattativa «' . crm_vedi($titolo) . '» aperta dall\'automazione «' . $f['nome'] . '» nella fase «' . crm_fase_nome($ordinaria) . '»');
    if ($ordinaria !== $fase) crm_trattativa_sposta_sistema($nuova, $fase);
    return 'trattativa #' . $nuova . ' creata in «' . crm_fase_nome($fase) . '»';
}

/** Lo spostamento fatto dal giro (senza utente collegato: crm_trattativa() vede tutto da riga di comando, non dal web). */
function crm_trattativa_sposta_sistema(int $id, int $fase): void {
    $chiude = (crm_fasi()[$fase]['tipo'] ?? 'aperta') !== 'aperta';
    db()->prepare('UPDATE ' . tbl('crm_trattative') . ' SET fase_id = ?, chiusa_at = ' . ($chiude ? 'NOW()' : 'NULL') . ', aggiornato = NOW() WHERE id = ?')->execute([$fase, $id]);
}

/** I campi dei segmenti sul CRM. L'SQL usa solo colonne scritte qui e i valori come parametri. */
function crm_segmenti_campi(array $c): array {
    $p = tbl('crm_persone'); $t = tbl('crm_trattative'); $az = tbl('crm_aziende');
    $fasi = []; $comm = [];
    try { foreach (crm_fasi() as $id => $f) $fasi[$id] = crm_vedi($f['nome']); $comm = crm_commerciali(); } catch (Throwable $e) {}
    $in = function (array $v, array &$par): string { foreach ($v as $x) $par[] = (int)$x; return implode(', ', array_fill(0, count($v), '?')); };
    $num = function (string $e, array $c, array &$par): string {
        switch ($c['op']) {
            case 'uguale': $par[] = $c['valore']; return "$e = ?";
            case 'diverso': $par[] = $c['valore']; return "$e <> ?";
            case 'maggiore': $par[] = $c['valore']; return "$e > ?";
            case 'minore': $par[] = $c['valore']; return "$e < ?";
            case 'fra': $par[] = $c['valore']; $par[] = $c['valore2']; return "$e BETWEEN ? AND ?";
        }
        return '0';
    };
    $c['crm_fase'] = ['gruppo' => 'CRM', 'etichetta' => 'Fase di una trattativa aperta', 'tipo' => 'category', 'opzioni' => $fasi,
        'sql' => function (array $x, array &$par) use ($t, $in) {
            if ($x['op'] === 'vuoto' || $x['op'] === 'pieno') { $s = "EXISTS (SELECT 1 FROM $t t WHERE t.contatto_id = i.id AND t.chiusa_at IS NULL)"; return $x['op'] === 'pieno' ? $s : "NOT $s"; }
            $s = "EXISTS (SELECT 1 FROM $t t WHERE t.contatto_id = i.id AND t.fase_id IN (" . $in($x['valore'], $par) . '))';
            return $x['op'] === 'uno_di' ? $s : "NOT $s";
        }];
    $c['crm_commerciale'] = ['gruppo' => 'CRM', 'etichetta' => 'Commerciale', 'tipo' => 'category', 'opzioni' => $comm,
        'sql' => function (array $x, array &$par) use ($p, $in) {
            $e = "COALESCE((SELECT p.commerciale_id FROM $p p WHERE p.contatto_id = i.id), 0)";
            if ($x['op'] === 'vuoto') return "$e = 0";
            if ($x['op'] === 'pieno') return "$e > 0";
            return "$e " . ($x['op'] === 'uno_di' ? '' : 'NOT ') . 'IN (' . $in($x['valore'], $par) . ')';
        }];
    $c['crm_azienda'] = ['gruppo' => 'CRM', 'etichetta' => 'Azienda (nome)', 'tipo' => 'text',
        'sql' => function (array $x, array &$par) use ($p, $az) {
            $e = "COALESCE((SELECT a.nome FROM $p p JOIN $az a ON a.id = p.azienda_id WHERE p.contatto_id = i.id), '')";
            $like = fn($s) => addcslashes((string)$s, '%_\\');
            switch ($x['op']) {
                case 'vuoto': return "$e = ''";
                case 'pieno': return "$e <> ''";
                case 'uguale': $par[] = $x['valore']; return "$e = ?";
                case 'diverso': $par[] = $x['valore']; return "$e <> ?";
                case 'contiene': $par[] = '%' . $like($x['valore']) . '%'; return "$e LIKE ?";
                case 'non_contiene': $par[] = '%' . $like($x['valore']) . '%'; return "$e NOT LIKE ?";
                case 'comincia': $par[] = $like($x['valore']) . '%'; return "$e LIKE ?";
                case 'finisce': $par[] = '%' . $like($x['valore']); return "$e LIKE ?";
            }
            return '0';
        }];
    $c['crm_punteggio'] = ['gruppo' => 'CRM', 'etichetta' => 'Punteggio di interesse', 'tipo' => 'float',
        'sql' => function (array $x, array &$par) use ($p, $num) {
            $e = "COALESCE((SELECT p.punteggio FROM $p p WHERE p.contatto_id = i.id), 0)";
            if ($x['op'] === 'vuoto') return "$e = 0";
            if ($x['op'] === 'pieno') return "$e > 0";
            return $num($e, $x, $par);
        }];
    $c['crm_aperta'] = ['gruppo' => 'CRM', 'etichetta' => 'Ha una trattativa aperta', 'tipo' => 'boolean',
        'sql' => function (array $x, array &$par) use ($t) { $s = "EXISTS (SELECT 1 FROM $t t WHERE t.contatto_id = i.id AND t.chiusa_at IS NULL)"; return $x['op'] === 'si' ? $s : "NOT $s"; }];
    $c['crm_valore'] = ['gruppo' => 'CRM', 'etichetta' => 'Valore delle trattative aperte (euro)', 'tipo' => 'float',
        'sql' => function (array $x, array &$par) use ($t, $num) {
            $e = "COALESCE((SELECT SUM(t.valore) FROM $t t WHERE t.contatto_id = i.id AND t.chiusa_at IS NULL), 0)";
            if ($x['op'] === 'vuoto') return "$e = 0";
            if ($x['op'] === 'pieno') return "$e > 0";
            return $num($e, $x, $par);
        }];
    return $c;
}

/** Il riquadro della dashboard: i miei compiti di oggi (e quelli scaduti), con il link al CRM. */
function crm_riquadro_dashboard(array $r): array {
    try {
        $compiti = crm_compiti(['vista' => 'oggi', 'miei' => true, 'quanti' => 8]);
        $n = crm_numeri();
        $url = 'addon-pagina.php?a=crm&p=oggi';
        $h = '<section class="db-scatola crm-riquadro" id="crm-oggi-dashboard" style="margin-top:1rem"><h3>Le mie attività di oggi <a href="' . h($url) . '">apri il CRM</a></h3>';
        if (!$compiti) $h .= '<p class="hint" style="margin:0">Niente da fare per oggi. Le attività nuove le crei dalla scheda di un contatto o in CRM, Attività.</p>';
        else {
            $h .= '<p class="hint" style="margin:0 0 .5rem">' . $n['oggi'] . ' di oggi' . ($n['scaduti'] ? ', <b>' . $n['scaduti'] . ' scadute</b>' : '') . '</p><ul class="db-lista">';
            foreach ($compiti as $c) {
                $scad = substr((string)$c['scadenza'], 0, 10) < date('Y-m-d');
                $chi = trim(crm_vedi($c['nome'] . ' ' . $c['cognome'])) ?: (string)$c['email'];
                $h .= '<li><span>' . h(CRM_TIPI_COMPITO[$c['tipo']] ?? '') . ': <a href="addon-pagina.php?a=crm&amp;p=attivita&amp;id=' . (int)$c['id'] . '">' . h(crm_vedi($c['titolo'])) . '</a>' . ($chi !== '' ? ' (' . h($chi) . ')' : '') . '</span><span>' . ($scad ? '<b>scaduta</b> ' : '') . h(date($scad ? 'd/m H:i' : 'H:i', strtotime((string)$c['scadenza']))) . '</span></li>';
            }
            $h .= '</ul>';
        }
        $r[] = $h . '</section>';
    } catch (Throwable $e) { error_log('crm, riquadro della dashboard: ' . $e->getMessage()); }
    return $r;
}

/**
 * Un form del sito con la privacy accettata (evento modulo_inviato): la persona entra nel CRM, nuova (solo nel CRM, senza
 * consenso alla newsletter: il form non è un'iscrizione) o ritrovata con l'email; telefono e azienda se il form li ha e
 * la scheda non li aveva. Il form compilato si vede nella cronologia (lo legge il nucleo da moduli_invii). Poi il punteggio.
 */
function crm_da_form(array $d): void {
    $ct = (array)($d['contatto'] ?? []);
    $email = mb_strtolower(trim((string)($ct['email'] ?? '')));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) return;
    crm_tabelle_ok();
    $ce = db()->prepare('SELECT id FROM ' . tbl('newsletter_iscritti') . ' WHERE email = ? AND proprietario_id = 0');
    $ce->execute([$email]);
    $id = (int)$ce->fetchColumn();
    if (!$id) {
        $ora = date('Y-m-d H:i:s');
        // 2.69.0: oltre il limite di contatti del piano gratuito (includes/limiti.php) il form non crea il contatto del CRM: il
        // visitatore non vede niente di diverso e la compilazione resta in Invii dei form; l'avviso è nella dashboard.
        $lim = function_exists('limiti_lucchetto_prendi');
        if ($lim && !limiti_lucchetto_prendi()) return;
        try {
            if ($lim && !limiti_contatti_ammessi(1)) return;
            db()->prepare('INSERT IGNORE INTO ' . tbl('newsletter_iscritti') . " (email, nome, cognome, stato, fonte, consenso_versione, creato, aggiornato) VALUES (?, ?, ?, 'solo_crm', 'crm', '', ?, ?)")
                ->execute([$email, crm_pulito($ct['nome'] ?? '', 100), crm_pulito($ct['cognome'] ?? '', 100), $ora, $ora]);
        } finally { if ($lim) limiti_lucchetto_lascia(); }
        $ce->execute([$email]);
        $id = (int)$ce->fetchColumn();
        if (!$id) return;
        newsletter_storia_scrivi($id, 'creato', mb_substr('Entrato nel CRM dal form «' . (string)($d['form']['nome'] ?? '') . '», senza consenso alla newsletter', 0, 255));
    }
    $p = crm_persona_riga($id);
    $tel = crm_pulito($ct['telefono'] ?? '', 40);
    if ($tel !== '' && (string)($p['telefono'] ?? '') === '') db()->prepare('UPDATE ' . tbl('crm_persone') . ' SET telefono = ?, aggiornato = NOW() WHERE contatto_id = ?')->execute([$tel, $id]);
    $az = crm_pulito($ct['azienda'] ?? '', 190);
    if ($az !== '' && !(int)($p['azienda_id'] ?? 0)) {
        $sa = db()->prepare('SELECT id FROM ' . tbl('crm_aziende') . ' WHERE nome = ? LIMIT 1');
        $sa->execute([$az]);
        $aid = (int)$sa->fetchColumn();
        if (!$aid) { db()->prepare('INSERT INTO ' . tbl('crm_aziende') . ' (nome, creato, aggiornato) VALUES (?, NOW(), NOW())')->execute([$az]); $aid = (int)db()->lastInsertId(); }
        db()->prepare('UPDATE ' . tbl('crm_persone') . ' SET azienda_id = ?, aggiornato = NOW() WHERE contatto_id = ?')->execute([$aid, $id]);
    }
    // Il form è nel database solo dopo la risposta in alcuni punti: il punteggio si rifà anche dal cron di ogni giorno.
    $GLOBALS['crm_sistema'] = true;
    try { crm_punteggio_ricalcola([$id]); } finally { $GLOBALS['crm_sistema'] = false; }
}
