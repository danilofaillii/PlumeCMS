<?php
/**
 * CRM > Trattative: la vista a colonne (una colonna per fase) con il trascinamento (SortableJS del pannello, assets/crm.js)
 * e, su ogni scheda, "Sposta in" con una tendina e un pulsante: funziona da tastiera e senza JavaScript. Passare a una fase
 * "persa" chiede il motivo (anche trascinando: crm.js apre la finestra). La scheda della trattativa (?id=) modifica i dati.
 * Il trascinamento manda un POST con azione=sposta e risponde in JSON (con il CSRF nell'intestazione X-CSRF).
 */
require_once __DIR__ . '/admin-comune.php';
require_once __DIR__ . '/preventivi.php';
$id = crm_id_da('id');
$base = crm_url('trattative');
$json = str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        if (!csrf_ok()) { http_response_code(403); echo json_encode(['errore' => 'La pagina è scaduta: ricaricala.']); exit; }
    } else verify_csrf();
    $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
    try {
        if ($azione === 'salva') {
            if ($id && !crm_trattativa($id)) crm_non_trovato('Questa trattativa');
            $id = crm_trattativa_salva($id, $_POST);
            flash('success', 'Trattativa salvata.');
            crm_torna(crm_url('trattative', ['id' => $id]));
        }
        if (!crm_trattativa($id)) {
            if ($json) { http_response_code(404); echo json_encode(['errore' => 'Questa trattativa non c\'è, oppure non è fra le tue.']); exit; }
            crm_non_trovato('Questa trattativa');
        }
        if ($azione === 'sposta') {
            $posto = isset($_POST['posto']) && is_string($_POST['posto']) && ctype_digit($_POST['posto']) ? (int)$_POST['posto'] : null;
            crm_trattativa_sposta($id, crm_intero($_POST['fase'] ?? 0), is_string($_POST['motivo'] ?? null) ? $_POST['motivo'] : '', $posto);
            if ($json) { echo json_encode(['ok' => true, 'fase' => crm_fase_nome(crm_intero($_POST['fase'] ?? 0))]); exit; }
            flash('success', 'Trattativa spostata in «' . crm_fase_nome(crm_intero($_POST['fase'] ?? 0)) . '».');
            crm_torna(crm_ritorno_sicuro($_POST['ritorno'] ?? '', $base), 'crm-t-' . $id);
        }
        if ($azione === 'nota') { crm_nota_aggiungi(['trattativa_id' => $id, 'contatto_id' => (int)crm_trattativa($id)['contatto_id']], 'nota', $_POST['testo'] ?? ''); flash('success', 'Nota salvata.'); crm_torna(crm_url('trattative', ['id' => $id]), 'crm-tnote'); }
        if ($azione === 'elimina') { crm_trattativa_elimina($id); flash('success', 'Trattativa eliminata.'); crm_torna($base); }
        throw new InvalidArgumentException('azione sconosciuta.');
    } catch (InvalidArgumentException $e) {
        if ($json) { http_response_code(422); echo json_encode(['errore' => 'Non spostata: ' . $e->getMessage()]); exit; }
        flash('error', 'Non fatto: ' . $e->getMessage());
        crm_torna($id ? crm_url('trattative', ['id' => $id]) : crm_url('trattative', ['nuova' => 1]));
    }
}

$fasi = crm_fasi();
$adminTitle = 'CRM, trattative';
$moduloTratt = function (array $t) use ($fasi): string {
    $v = fn($k) => h(crm_vedi($t[$k] ?? ''));
    $persone = crm_persone_elenco(['pagina' => 1])['righe'];
    $po = '<option value="0">Nessuna</option>';
    $visto = false;
    foreach ($persone as $p) { $sel = (int)$p['id'] === (int)($t['contatto_id'] ?? 0); $visto = $visto || $sel; $po .= '<option value="' . (int)$p['id'] . '"' . ($sel ? ' selected' : '') . '>' . h(crm_nome_persona($p)) . ' (' . h($p['email']) . ')</option>'; }
    if (!$visto && (int)($t['contatto_id'] ?? 0)) $po .= '<option value="' . (int)$t['contatto_id'] . '" selected>' . h(crm_nome_persona($t)) . '</option>';
    $ao = '<option value="0">Nessuna</option>';
    foreach (crm_aziende_tutte() as $k => $n) $ao .= '<option value="' . (int)$k . '"' . ((int)$k === (int)($t['azienda_id'] ?? 0) ? ' selected' : '') . '>' . h(crm_vedi($n)) . '</option>';
    $fo = '';
    foreach ($fasi as $k => $f) if (!empty($t['id']) || $f['tipo'] === 'aperta') $fo .= '<option value="' . $k . '"' . ($k === (int)($t['fase_id'] ?? 0) ? ' selected' : '') . ' data-tipo="' . h($f['tipo']) . '">' . h(crm_vedi($f['nome'])) . '</option>';
    return '<div class="crm-campi">'
        . '<div class="form-group crm-largo"><label for="crm-tt">Titolo</label><input type="text" id="crm-tt" name="titolo" required maxlength="190" value="' . $v('titolo') . '" placeholder="per esempio: Sito nuovo per il ristorante"></div>'
        . '<div class="form-group"><label for="crm-tp">Persona</label><select id="crm-tp" name="contatto_id">' . $po . '</select></div>'
        . '<div class="form-group"><label for="crm-ta">Azienda</label><select id="crm-ta" name="azienda_id">' . $ao . '</select></div>'
        . '<div class="form-group"><label for="crm-tv">Valore in euro (facoltativo)</label><input type="text" id="crm-tv" name="valore" inputmode="decimal" value="' . (isset($t['valore']) && $t['valore'] !== null ? h(number_format((float)$t['valore'], 2, ',', '.')) : '') . '" placeholder="per esempio: 1.500"></div>'
        . '<div class="form-group"><label for="crm-tc">Chiusura prevista</label><input type="date" id="crm-tc" name="chiusura" value="' . $v('chiusura') . '"></div>'
        . '<div class="form-group"><label for="crm-tf">Fase</label><select id="crm-tf" name="fase_id" data-crm-fase>' . $fo . '</select></div>'
        . '<div class="form-group" data-crm-motivo' . (($fasi[(int)($t['fase_id'] ?? 0)]['tipo'] ?? '') === 'persa' ? '' : ' hidden') . '><label for="crm-tm">Perché è persa</label><input type="text" id="crm-tm" name="motivo" maxlength="255" value="' . $v('motivo_persa') . '" placeholder="per esempio: prezzo troppo alto"></div>'
        . crm_campo_commerciale((int)($t['commerciale_id'] ?? 0), 'crm-tcomm') . '</div>';
};

if (!empty($_GET['nuova'])) {
    require CMS_ADMIN . '/includes/admin-header.php';
    crm_testa('trattative'); ?>
<form method="post" action="<?= h($base) ?>" class="form-card crm-modulo" id="crm-nuova-tratt"><h3>Nuova trattativa</h3><?= csrf_field() ?><input type="hidden" name="azione" value="salva">
<?= $moduloTratt([]) ?><p class="hint">Serve almeno la persona o l'azienda. La persona la scegli fra gli ultimi contatti aggiornati; per un'altra, apri la sua scheda e crea la trattativa da lì.</p>
<p><button type="submit" class="btn btn-primary">Crea la trattativa</button> <a class="btn btn-secondary" href="<?= h($base) ?>">Annulla</a></p></form>
<?php crm_script(); require CMS_ADMIN . '/includes/admin-footer.php'; return;
}

if ($id) {
    $t = crm_trattativa($id);
    if (!$t) crm_non_trovato('Questa trattativa');
    $note = crm_note_di('trattativa_id', $id);
    $compiti = crm_compiti(['trattativa' => $id, 'vista' => 'tutti']);
    $adminTitle = 'CRM, ' . crm_vedi($t['titolo']);
    require CMS_ADMIN . '/includes/admin-header.php';
    crm_testa('trattative'); ?>
<p class="crm-briciole"><a href="<?= h($base) ?>">&larr; Tutte le trattative</a></p>
<section class="form-card" id="crm-tratt"><h3><?= h(crm_vedi($t['titolo'])) ?></h3>
  <p class="crm-testata"><span class="crm-fase-etichetta"><?= h(crm_fase_nome((int)$t['fase_id'])) ?></span><?= $t['valore'] !== null ? ' &middot; ' . h(crm_euro_testo($t['valore'])) : '' ?><?= $t['chiusura'] ? ' &middot; chiusura prevista ' . h(date('d/m/Y', strtotime((string)$t['chiusura']))) : '' ?>
  <?= (int)$t['contatto_id'] ? ' &middot; <a href="' . h(crm_url('contatti', ['id' => (int)$t['contatto_id']])) . '">' . h(crm_nome_persona($t)) . '</a>' : '' ?><?= $t['azienda'] ? ' &middot; <a href="' . h(crm_url('aziende', ['id' => (int)$t['azienda_id']])) . '">' . h(crm_vedi($t['azienda'])) . '</a>' : '' ?></p>
  <?php if ($t['motivo_persa'] !== ''): ?><p class="crm-rosso">Persa: <?= h(crm_vedi($t['motivo_persa'])) ?></p><?php endif; ?>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="azione" value="salva"><?= $moduloTratt($t) ?>
  <button type="submit" class="btn btn-primary btn-sm">Salva la trattativa</button></form>
  <form method="post" class="crm-elimina"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button type="submit" class="btn btn-danger btn-sm" name="azione" value="elimina" data-conferma="Eliminare la trattativa? Note e attività restano sulla persona." data-conferma-ok="Elimina la trattativa" data-conferma-pericolo>Elimina la trattativa</button></form>
</section>
<?php $prevs = crm_preventivi_di($id); ?>
<section class="form-card" id="crm-tpreventivi"><h3>Preventivi</h3>
  <?php if (!$prevs): ?><p class="crm-vuoto">Nessun preventivo per questa trattativa: crealo qui sotto. Il cliente lo riceve con un'email e lo accetta online.</p>
  <?php else: ?><ul class="crm-lista-semplice"><?php foreach ($prevs as $pv): ?><li><a href="<?= h(crm_url('preventivi', ['id' => (int)$pv['id']])) ?>"><b><?= h(crm_prev_numero($pv)) ?></b> <?= h(crm_vedi($pv['titolo'])) ?></a> <span class="crm-fase-etichetta crm-pv-stato-<?= h($pv['stato']) ?>"><?= h(CRM_PREV_STATI[$pv['stato']] ?? $pv['stato']) ?></span> <span class="crm-muto"><?= h(crm_cent_testo(crm_dec_cent($pv['totale']))) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
  <form method="post" action="<?= h(crm_url('preventivi')) ?>" class="crm-in-linea"><?= csrf_field() ?><input type="hidden" name="azione" value="crea"><input type="hidden" name="trattativa" value="<?= $id ?>"><button type="submit" class="btn btn-primary btn-sm">Crea un preventivo</button></form>
  <?php if (!(int)$t['contatto_id']): ?><p class="hint">La trattativa non ha una persona: il preventivo si prepara, ma per mandarlo serve la persona (scegline una qui sopra).</p><?php endif; ?>
</section>
<section class="form-card" id="crm-tcompiti"><h3>Attività</h3><?php if (!$compiti): ?><p class="crm-vuoto">Nessuna attività legata a questa trattativa: creala in <a href="<?= h(crm_url('attivita', ['nuovo' => 1, 'trattativa' => $id])) ?>">Attività</a>.</p><?php else: ?><ul class="crm-compiti"><?php foreach ($compiti as $k) echo crm_riga_compito($k, crm_url('trattative', ['id' => $id])); ?></ul><?php endif; ?></section>
<section class="form-card" id="crm-tnote"><h3>Note e passaggi</h3>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><div class="form-group"><label for="crm-nota">Nota</label><textarea id="crm-nota" name="testo" rows="2" maxlength="5000"></textarea></div><button type="submit" class="btn btn-secondary btn-sm" name="azione" value="nota">Salva la nota</button></form>
  <?php if ($note): ?><ol class="crm-cron"><?php foreach ($note as $n): ?><li><time><?= h(date('d/m/Y H:i', strtotime((string)$n['creato']))) ?></time> <span class="crm-cron-testo"><?= h(crm_vedi($n['testo'])) ?></span></li><?php endforeach; ?></ol><?php endif; ?>
</section>
<?php crm_script(); require CMS_ADMIN . '/includes/admin-footer.php'; return;
}

$filtro = ['commerciale' => crm_intero($_GET['commerciale'] ?? 0), 'cerca' => is_string($_GET['cerca'] ?? null) ? $_GET['cerca'] : ''];
$colonne = crm_trattative_colonne($filtro);
require CMS_ADMIN . '/includes/admin-header.php';
crm_testa('trattative');
$ritorno = crm_url('trattative', array_filter($filtro));
?>
<div class="crm-testa-elenco">
  <form method="get" class="crm-riga-form" role="search"><input type="hidden" name="a" value="crm"><input type="hidden" name="p" value="trattative">
    <label for="crm-tcerca">Cerca</label><input type="search" id="crm-tcerca" name="cerca" value="<?= h($filtro['cerca']) ?>" placeholder="titolo, email, azienda">
    <?php if (crm_admin()): ?><label for="crm-tfc">Commerciale</label><select id="crm-tfc" name="commerciale"><option value="0">Tutti</option><?php foreach (crm_commerciali() as $k => $v): ?><option value="<?= $k ?>"<?= $filtro['commerciale'] === $k ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select><?php endif; ?>
    <button class="btn btn-secondary btn-sm">Filtra</button></form>
  <a class="btn btn-primary" href="<?= h(crm_url('trattative', ['nuova' => 1])) ?>">+ Nuova trattativa</a>
</div>
<p class="hint">Trascina una scheda in un'altra colonna, oppure usa "Sposta in" sulla scheda (va anche da tastiera). Vinte e perse restano visibili per 90 giorni.</p>
<p class="crm-avviso-js" id="crm-avviso" role="alert" hidden></p>
<div class="crm-kanban" id="crm-kanban" data-url="<?= h($base) ?>">
<?php foreach ($colonne as $fid => $col): ?>
  <section class="crm-colonna crm-colonna-<?= h($col['fase']['tipo']) ?>" aria-labelledby="crm-col-<?= $fid ?>">
    <h3 id="crm-col-<?= $fid ?>"><?= h(crm_vedi($col['fase']['nome'])) ?> <span class="crm-conta"><?= count($col['voci']) ?></span><?php if ($col['valore'] > 0): ?><small><?= h(number_format($col['valore'], 0, ',', '.')) ?> euro</small><?php endif; ?></h3>
    <ol class="crm-carte" data-fase="<?= $fid ?>" data-tipo="<?= h($col['fase']['tipo']) ?>">
    <?php foreach ($col['voci'] as $t): ?>
      <li class="crm-carta" id="crm-t-<?= (int)$t['id'] ?>" data-id="<?= (int)$t['id'] ?>">
        <a href="<?= h(crm_url('trattative', ['id' => (int)$t['id']])) ?>" class="crm-carta-titolo"><?= h(crm_vedi($t['titolo'])) ?></a>
        <span class="crm-muto"><?= h(crm_nome_persona($t)) ?><?= $t['azienda'] ? ' &middot; ' . h(crm_vedi($t['azienda'])) : '' ?></span>
        <?php if ($t['valore'] !== null || $t['chiusura']): ?><span class="crm-carta-dati"><?= $t['valore'] !== null ? h(crm_euro_testo($t['valore'])) : '' ?><?= $t['chiusura'] ? ' &middot; ' . h(date('d/m', strtotime((string)$t['chiusura']))) : '' ?></span><?php endif; ?>
        <?php if (crm_admin()): ?><span class="crm-muto"><?= h(crm_nome_commerciale((int)$t['commerciale_id'])) ?></span><?php endif; ?>
        <form method="post" action="<?= h($base) ?>" class="crm-sposta"><?= csrf_field() ?><input type="hidden" name="azione" value="sposta"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><input type="hidden" name="ritorno" value="<?= h($ritorno) ?>">
          <label for="crm-sp-<?= (int)$t['id'] ?>">Sposta in</label><select id="crm-sp-<?= (int)$t['id'] ?>" name="fase" data-crm-fase><?php foreach ($fasi as $k => $f): ?><option value="<?= $k ?>" data-tipo="<?= h($f['tipo']) ?>"<?= $k === $fid ? ' selected' : '' ?>><?= h(crm_vedi($f['nome'])) ?></option><?php endforeach; ?></select>
          <span data-crm-motivo hidden><label for="crm-mo-<?= (int)$t['id'] ?>">Perché è persa</label><input type="text" id="crm-mo-<?= (int)$t['id'] ?>" name="motivo" maxlength="255" placeholder="per esempio: prezzo troppo alto"></span>
          <button type="submit" class="btn btn-secondary btn-sm">Sposta</button></form>
      </li>
    <?php endforeach; ?>
    </ol>
    <?php if (!$col['voci']): ?><p class="crm-vuota">Nessuna trattativa in questa fase.</p><?php endif; ?>
  </section>
<?php endforeach; ?>
</div>
<dialog class="crm-dialogo" id="crm-motivo-dialogo" aria-labelledby="crm-md-titolo">
  <form method="dialog" id="crm-motivo-form"><h3 id="crm-md-titolo">Perché è persa?</h3>
    <p class="hint">Scrivilo in poche parole: resta nella cronologia della trattativa e della persona.</p>
    <div class="form-group"><label for="crm-md-testo">Motivo</label><input type="text" id="crm-md-testo" maxlength="255" required placeholder="per esempio: ha scelto un altro"></div>
    <p><button type="submit" value="ok" class="btn btn-primary btn-sm">Segna come persa</button> <button type="submit" value="annulla" class="btn btn-secondary btn-sm" formnovalidate>Annulla</button></p>
  </form>
</dialog>
<script src="<?= pannello_file('assets/editor/Sortable.min.js') ?>"></script>
<?php crm_script(); require CMS_ADMIN . '/includes/admin-footer.php';
