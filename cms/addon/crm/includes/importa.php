<?php
/**
 * Addon CRM (2.51.0): i dati del CRM nell'importazione e nell'esportazione della newsletter. Niente motore separato: la 2.50.0
 * aveva una pagina Importa del CRM con passi, anteprima e annullamento suoi; dalla 2.51.0 (regola di Danilo: "non voglio roba
 * ridondata") si importa solo da Newsletter e form, Importa contatti, e il CRM ci aggiunge attraverso i filtri del nucleo:
 *
 * - newsletter_importa_campi: le colonne del CRM da abbinare al passo 2 (azienda, ruolo, telefono, commerciale, fase e titolo
 *   della trattativa, note), con i nomi di colonna che si abbinano da soli;
 * - newsletter_importa_modi: al passo 3 la domanda sul consenso, con la scelta "No: entrano solo nel CRM" (stato solo_crm,
 *   nessuna newsletter, nessuna riga nel registro dei consensi);
 * - newsletter_importa_opzioni: al passo 4 il commerciale per chi non ce l'ha nel file;
 * - newsletter_importa_riga: per ogni contatto scritto dall'importazione, i dati del CRM (azienda trovata per nome o creata,
 *   telefono, ruolo, commerciale, trattativa se non ne ha una aperta, nota); gli avvisi (commerciale o fase che non ci sono)
 *   finiscono nel resoconto della newsletter;
 * - evento newsletter_importa_giro_prima: le tabelle del CRM, prima della transazione dei pezzi;
 * - newsletter_esporta_colonne e newsletter_esporta_valori: le colonne del CRM nell'esportazione dei contatti.
 *
 * Il consenso resta quello della newsletter: chi c'era già non cambia mai stato (disiscritti e lista nera li salta il nucleo,
 * anche per i dati del CRM). Manuale tecnico, capitolo 61.14.
 */
require_once __DIR__ . '/crm.php';

/** Le colonne del CRM per il passo 2 (chiave x:..., etichetta, sinonimi). */
const CRM_IMP_CAMPI = [
    'x:crm_azienda' => ['Azienda', ['azienda', 'società', 'societa', 'ditta', 'company', 'organizzazione', 'ragione sociale']],
    'x:crm_ruolo' => ['Ruolo', ['ruolo', 'posizione', 'mansione', 'job title', 'role', 'qualifica']],
    'x:crm_telefono' => ['Telefono', ['telefono', 'tel', 'cellulare', 'cell', 'phone', 'mobile', 'numero di telefono']],
    'x:crm_commerciale' => ['Commerciale (email, nome utente o nome)', ['commerciale', 'venditore', 'assegnato a', 'assegnato', 'owner']],
    'x:crm_fase' => ['Fase della trattativa', ['fase', 'stato trattativa', 'stage', 'fase trattativa']],
    'x:crm_trattativa' => ['Titolo della trattativa', ['trattativa', 'opportunità', 'opportunita', 'deal', 'titolo trattativa']],
    'x:crm_note' => ['Note (nella scheda del CRM)', ['note', 'nota', 'notes', 'commenti', 'commento']],
];
/** Le colonne del CRM nell'esportazione dei contatti della newsletter. */
const CRM_ESP_COLONNE = ['CRM_TELEFONO' => 'Telefono (CRM)', 'CRM_AZIENDA' => 'Azienda (CRM)', 'CRM_RUOLO' => 'Ruolo (CRM)', 'CRM_COMMERCIALE' => 'Commerciale (CRM)',
    'CRM_FASE' => 'Fase della trattativa aperta (CRM)', 'CRM_PUNTEGGIO' => 'Punteggio di interesse (CRM)'];

function crm_imp_campi(array $c): array {
    foreach (CRM_IMP_CAMPI as $k => [$et, $sin]) $c[$k] = ['etichetta' => $et, 'gruppo' => 'CRM', 'sinonimi' => $sin];
    return $c;
}

function crm_imp_modi(array $m): array {
    $m['solo_crm'] = ['etichetta' => 'No: entrano solo nel CRM, senza newsletter', 'stato' => 'solo_crm', 'fonte' => 'crm', 'nota' => 'senza consenso alla newsletter (solo nel CRM)',
        'aiuto' => 'I contatti nuovi entrano nel CRM e nei Contatti come "Non iscritti": non ricevono campagne né automazioni finché non si iscrivono da un form o un commerciale non registra il loro consenso nella scheda. Chi c\'è già non cambia: un iscritto resta iscritto, chi è in lista nera resta in lista nera.'];
    return $m;
}

function crm_imp_opzioni(array $o): array {
    $op = ['0' => 'Nessuno (li vede l\'amministratore)'];
    try { foreach (crm_commerciali() as $id => $n) $op[(string)$id] = $n; } catch (Throwable $e) {}
    $o['crm_commerciale'] = ['etichetta' => 'Commerciale per chi non ce l\'ha', 'tipo' => 'scelta', 'opzioni' => $op, 'gruppo' => 'CRM',
        'aiuto' => 'Vale per i contatti nuovi e per chi non ha ancora un commerciale, quando la colonna del commerciale manca o scrive un nome che non c\'è. I dati del CRM di chi c\'è già (azienda, ruolo, telefono, commerciale): con "Aggiorna gli attributi" spenta si scrivono solo dove sono vuoti, accesa si sostituiscono con quelli del file.'];
    return $o;
}

/** Il commerciale di una cella: email, nome utente o nome visualizzato di un amministratore o commerciale; 0 se non c'è. */
function crm_imp_commerciale(string $v): int {
    static $c = null;
    if ($c === null) {
        $c = [];
        foreach (db()->query('SELECT id, username, email, display_name FROM ' . tbl('users') . " WHERE role IN ('admin', 'commerciale')")->fetchAll() as $u) {
            foreach (['username', 'email', 'display_name'] as $k) if (trim((string)$u[$k]) !== '') $c[mb_strtolower(trim((string)$u[$k]))] ??= (int)$u['id'];
        }
    }
    return $c[mb_strtolower(trim($v))] ?? 0;
}

/** La fase di una cella, per nome (senza maiuscole); 0 se non c'è. */
function crm_imp_fase(string $v): int {
    foreach (crm_fasi() as $id => $f) if (mb_strtolower(crm_vedi($f['nome'])) === mb_strtolower(trim($v))) return $id;
    return 0;
}

/**
 * Una riga dell'importazione della newsletter: i dati del CRM del contatto $x['contatto_id'] (già scritto dal nucleo, dentro la
 * sua transazione). Contatto nuovo: si scrive tutto quello che c'è. Contatto che c'era: con "Aggiorna" i valori del file
 * sostituiscono, senza solo dove è vuoto. Ritorna $esito con gli avvisi e "cambiato".
 */
function crm_imp_riga(array $esito, array $x): array {
    $id = (int)($x['contatto_id'] ?? 0);
    if ($id <= 0) return $esito;
    $v = (array)($x['valori'] ?? []);
    $cella = fn(string $k) => trim((string)($v[$k] ?? ''));
    $nuovo = !empty($x['nuovo']);
    $tutto = !empty($x['aggiorna']);
    $soloCrm = ($x['modo'] ?? '') === 'solo_crm';
    $commTutti = crm_intero($x['extra']['crm_commerciale'] ?? 0);
    if ($commTutti && !isset(crm_commerciali()[$commTutti])) $commTutti = 0; // un commerciale tolto nel frattempo
    $tel = crm_pulito($cella('x:crm_telefono'), 40);
    $ruolo = crm_pulito($cella('x:crm_ruolo'), 100);
    $az = crm_pulito($cella('x:crm_azienda'), 190);
    $commTesto = $cella('x:crm_commerciale');
    $comm = $commTesto !== '' ? crm_imp_commerciale($commTesto) : 0;
    if ($commTesto !== '' && !$comm) $esito['avvisi'][] = 'il commerciale scritto nel file non c\'è (vale quello scelto per chi non ce l\'ha)';
    if (!$comm) $comm = $commTutti;
    $faseTesto = $cella('x:crm_fase');
    $titolo = crm_pulito($cella('x:crm_trattativa'), 190);
    $fase = $faseTesto !== '' ? crm_imp_fase($faseTesto) : ($titolo !== '' ? crm_fase_prima_aperta() : 0);
    if ($faseTesto !== '' && !$fase) $esito['avvisi'][] = 'la fase scritta nel file non c\'è fra quelle del CRM (niente trattativa)';
    $nota = crm_pulito($cella('x:crm_note'), 5000);
    // Niente da scrivere e il contatto non entra "solo nel CRM": la riga del CRM non serve (la scheda la crea quando si apre).
    if ($tel === '' && $ruolo === '' && $az === '' && !$comm && !$fase && $nota === '' && !$soloCrm) return $esito;
    $p = crm_persona_riga($id);
    $azienda = 0;
    if ($az !== '') {
        $st = db()->prepare('SELECT id FROM ' . tbl('crm_aziende') . ' WHERE nome = ? ORDER BY id LIMIT 1');
        $st->execute([$az]);
        $azienda = (int)$st->fetchColumn();
        if (!$azienda) {
            db()->prepare('INSERT INTO ' . tbl('crm_aziende') . ' (nome, commerciale_id, creato, aggiornato) VALUES (?, ?, NOW(), NOW())')->execute([$az, $comm]);
            $azienda = (int)db()->lastInsertId();
        }
    }
    $scegli = fn(string $nuovoV, string $vecchio) => $nuovoV !== '' && ($nuovo || $tutto || trim($vecchio) === '') ? $nuovoV : $vecchio;
    $commDopo = (int)($p['commerciale_id'] ?? 0);
    if ($comm && ($nuovo || $tutto || !$commDopo)) $commDopo = $comm;
    $aziendaDopo = $azienda && ($nuovo || $tutto || !(int)($p['azienda_id'] ?? 0)) ? $azienda : (int)($p['azienda_id'] ?? 0);
    $telDopo = $scegli($tel, (string)($p['telefono'] ?? ''));
    $ruoloDopo = $scegli($ruolo, (string)($p['ruolo'] ?? ''));
    if ($telDopo !== (string)($p['telefono'] ?? '') || $ruoloDopo !== (string)($p['ruolo'] ?? '') || $aziendaDopo !== (int)($p['azienda_id'] ?? 0) || $commDopo !== (int)($p['commerciale_id'] ?? 0)) {
        db()->prepare('UPDATE ' . tbl('crm_persone') . ' SET telefono = ?, ruolo = ?, azienda_id = ?, commerciale_id = ?, aggiornato = NOW() WHERE contatto_id = ?')
            ->execute([$telDopo, $ruoloDopo, $aziendaDopo, $commDopo, $id]);
        $esito['cambiato'] = true;
    }
    // La trattativa: con una fase che c'è (o solo il titolo: la prima fase aperta), se la persona non ne ha già una aperta.
    if ($fase) {
        $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('crm_trattative') . ' WHERE contatto_id = ? AND chiusa_at IS NULL');
        $st->execute([$id]);
        if (!(int)$st->fetchColumn()) {
            if ($titolo === '') {
                $c = db()->prepare('SELECT nome, cognome, email FROM ' . tbl('newsletter_iscritti') . ' WHERE id = ?');
                $c->execute([$id]);
                $c = $c->fetch() ?: [];
                $titolo = mb_substr('Trattativa con ' . (trim(crm_vedi(($c['nome'] ?? '') . ' ' . ($c['cognome'] ?? ''))) ?: (string)($c['email'] ?? '')), 0, 190);
            }
            $chiude = (crm_fasi()[$fase]['tipo'] ?? 'aperta') !== 'aperta';
            db()->prepare('INSERT INTO ' . tbl('crm_trattative') . ' (titolo, contatto_id, azienda_id, commerciale_id, fase_id, ordine, chiusa_at, creato, aggiornato) VALUES (?, ?, ?, ?, ?, 0, ' . ($chiude ? 'NOW()' : 'NULL') . ', NOW(), NOW())')
                ->execute([$titolo, $id, $aziendaDopo, $commDopo, $fase]);
            crm_nota_scrivi(['contatto_id' => $id, 'trattativa_id' => (int)db()->lastInsertId()], 'fase', 'Trattativa «' . crm_vedi($titolo) . '» nata dall\'importazione n. ' . (int)($x['importazione'] ?? 0) . ' nella fase «' . crm_fase_nome($fase) . '»');
            $esito['cambiato'] = true;
        }
    }
    if ($nota !== '') { crm_nota_scrivi(['contatto_id' => $id], 'nota', 'Dall\'importazione n. ' . (int)($x['importazione'] ?? 0) . ': ' . $nota); $esito['cambiato'] = true; }
    return $esito;
}

/** Le colonne del CRM nell'esportazione (solo per l'amministratore: l'esportazione della newsletter è sua). */
function crm_esp_colonne(array $c): array {
    return $c + CRM_ESP_COLONNE;
}

/** I valori delle colonne del CRM per un pezzo dell'esportazione: [id del contatto => [colonna => valore]]. */
function crm_esp_valori(array $v, array $ids, array $colonne): array {
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids || !array_intersect($colonne, array_keys(CRM_ESP_COLONNE))) return $v;
    crm_tabelle_ok();
    $in = implode(',', array_fill(0, count($ids), '?'));
    $comm = crm_commerciali();
    $st = db()->prepare('SELECT p.contatto_id, p.telefono, p.ruolo, p.commerciale_id, p.punteggio, a.nome AS azienda FROM ' . tbl('crm_persone') . ' p LEFT JOIN ' . tbl('crm_aziende') . " a ON a.id = p.azienda_id WHERE p.contatto_id IN ($in)");
    $st->execute($ids);
    foreach ($st as $r) {
        $v[(int)$r['contatto_id']] = ($v[(int)$r['contatto_id']] ?? []) + ['CRM_TELEFONO' => crm_vedi((string)$r['telefono']), 'CRM_AZIENDA' => crm_vedi((string)$r['azienda']), 'CRM_RUOLO' => crm_vedi((string)$r['ruolo']),
            'CRM_COMMERCIALE' => $comm[(int)$r['commerciale_id']] ?? '', 'CRM_PUNTEGGIO' => (string)(int)$r['punteggio']];
    }
    $st = db()->prepare('SELECT t.contatto_id, t.fase_id FROM ' . tbl('crm_trattative') . " t WHERE t.chiusa_at IS NULL AND t.contatto_id IN ($in) ORDER BY t.aggiornato");
    $st->execute($ids);
    foreach ($st as $r) $v[(int)$r['contatto_id']]['CRM_FASE'] = crm_fase_nome((int)$r['fase_id']);
    return $v;
}
