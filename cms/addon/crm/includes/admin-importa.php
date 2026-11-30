<?php
/**
 * CRM > Importa contatti (2.50.0, solo amministratore: non è fra le pagine del commerciale). Passi: il file, le colonne e le
 * scelte, l'anteprima (obbligatoria), l'importazione (a giri, va avanti da sola), il resoconto con "Annulla l'importazione".
 * Motore in importa.php. In fondo all'elenco delle importazioni c'è anche l'esportazione dei contatti in CSV.
 */
require_once __DIR__ . '/admin-comune.php';
require_once __DIR__ . '/importa.php';
if (!crm_admin()) crm_non_trovato('Questa pagina');
$base = crm_url('importa');
$id = crm_id_da('id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
    try {
        if ($azione === 'carica') {
            $f = $_FILES['file'] ?? null;
            if (!is_array($f) || !isset($f['error']) || is_array($f['error'])) throw new InvalidArgumentException('scegli il file da importare.');
            if ((int)$f['error'] === UPLOAD_ERR_INI_SIZE || (int)$f['error'] === UPLOAD_ERR_FORM_SIZE) throw new InvalidArgumentException('il file supera il limite di caricamento del server: dividilo in più file.');
            if ((int)$f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string)$f['tmp_name'])) throw new InvalidArgumentException('scegli il file da importare.');
            $r = crm_importa_prepara((string)$f['tmp_name'], (string)$f['name'], crm_uid());
            if (isset($r['errore'])) throw new InvalidArgumentException($r['errore']);
            crm_torna(crm_url('importa', ['id' => $r['id']]));
        }
        $imp = crm_importazione($id);
        if (!$imp) crm_non_trovato('Questa importazione');
        switch ($azione) {
            case 'scelte':
                $err = crm_importa_scelte($id, $_POST);
                if ($err !== '') throw new InvalidArgumentException($err);
                crm_torna(crm_url('importa', ['id' => $id, 'passo' => 'anteprima']));
            case 'conferma':
                crm_importa_conferma($id);
                crm_importa_giro($id, microtime(true) + 8);
                crm_torna(crm_url('importa', ['id' => $id]));
            case 'continua':
                crm_importa_giro($id, microtime(true) + 8);
                crm_torna(crm_url('importa', ['id' => $id]));
            case 'annulla':
                [$t, $l, $a, $tr] = crm_importa_annulla($id);
                flash('success', "Importazione annullata: contatti tolti $t" . ($l ? ", lasciati $l perché toccati dopo l'importazione (o c'erano già)" : '') . ($a ? ", aziende tolte $a" : '') . ($tr ? ", trattative tolte $tr" : '') . '. I contatti che c\'erano già prima restano come sono.');
                crm_torna(crm_url('importa', ['id' => $id]));
            case 'elimina':
                crm_importa_elimina($id);
                flash('success', 'Importazione tolta: non è stato scritto niente.');
                crm_torna($base);
        }
        throw new InvalidArgumentException('azione sconosciuta.');
    } catch (InvalidArgumentException | RuntimeException $e) {
        flash('error', 'Non fatto: ' . $e->getMessage());
        crm_torna($id ? crm_url('importa', ['id' => $id]) : $base);
    }
}

$adminTitle = 'CRM, importa contatti';
$passi = ['Il file', 'Le colonne', 'L\'anteprima', 'Importazione', 'Resoconto'];
$passiHtml = function (int $qui) use ($passi): string {
    $h = '<ol class="crm-passi" aria-label="Passi dell\'importazione">';
    foreach ($passi as $i => $p) $h .= '<li' . ($i === $qui ? ' aria-current="step"' : '') . '>' . ($i + 1) . '. ' . h($p) . '</li>';
    return $h . '</ol>';
};

// ---------- Elenco e caricamento ----------
if (!$id) {
    $elenco = crm_importazioni();
    require CMS_ADMIN . '/includes/admin-header.php';
    crm_testa('importa'); ?>
<?= $passiHtml(0) ?>
<form method="post" enctype="multipart/form-data" class="form-card crm-modulo" id="crm-imp-carica"><h3>Importa contatti da un file</h3><?= csrf_field() ?><input type="hidden" name="azione" value="carica">
  <p>Un file CSV (anche esportato da Excel o da un altro CRM) o un file Excel (.xlsx): una riga con i nomi delle colonne (per esempio Email, Nome, Cognome, Telefono, Azienda) e un contatto per riga. Fino a <?= number_format(CRM_IMP_RIGHE_MAX, 0, ',', '.') ?> righe.</p>
  <div class="form-group"><label for="crm-imp-file">Il file</label><input type="file" id="crm-imp-file" name="file" accept=".csv,.txt,.xlsx" required></div>
  <p class="hint">Prima di scrivere qualcosa vedrai l'anteprima: cosa entra, cosa si aggiorna, cosa si scarta. Chi entra dal file è solo nel CRM e non riceve newsletter, a meno che il file dica che ha dato il consenso e tu scriva come l'ha dato.</p>
  <button type="submit" class="btn btn-primary">Carica e scegli le colonne</button>
</form>
<section class="form-card" id="crm-imp-elenco"><h3>Le importazioni</h3>
  <?php if (!$elenco): ?><p class="crm-vuoto">Ancora nessuna importazione: carica il primo file qui sopra.</p>
  <?php else: ?><div class="admin-table-wrap"><table class="crm-tabella"><thead><tr><th>File</th><th>Quando</th><th>Stato</th><th>Risultato</th></tr></thead><tbody>
    <?php foreach ($elenco as $r): $ct = json_decode((string)$r['conti'], true) ?: []; ?>
    <tr><td><a href="<?= h(crm_url('importa', ['id' => (int)$r['id']])) ?>"><?= h($r['nome_file']) ?></a></td><td><?= h(date('d/m/Y H:i', strtotime((string)$r['creato']))) ?><br><span class="crm-muto"><?= h((string)($r['display_name'] ?: $r['username'])) ?></span></td>
      <td><?= h(['bozza' => 'Da finire: scegli le colonne', 'scelte' => 'Da finire: guarda l\'anteprima', 'anteprima' => 'Da confermare', 'in_corso' => 'In corso', 'finita' => 'Finita', 'annullata' => 'Annullata'][$r['stato']] ?? $r['stato']) ?></td>
      <td><?= in_array($r['stato'], ['finita', 'annullata', 'in_corso'], true) ? h('nuovi ' . (int)($ct['nuovi'] ?? 0) . ', aggiornati ' . (int)($ct['aggiornati'] ?? 0) . ', scartati ' . (int)($ct['scartati'] ?? 0)) : '<span class="crm-muto">&ndash;</span>' ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
  <p class="hint">Per esportare i contatti: <a href="<?= h(crm_url('contatti', ['esporta' => 1])) ?>">Esporta tutti i contatti del CRM in CSV</a> (oppure da Contatti, con i filtri).</p>
</section>
<?php require CMS_ADMIN . '/includes/admin-footer.php'; return;
}

$imp = crm_importazione($id);
if (!$imp) crm_non_trovato('Questa importazione');
require CMS_ADMIN . '/includes/admin-header.php';
crm_testa('importa');
echo '<p class="crm-briciole"><a href="' . h($base) . '">&larr; Tutte le importazioni</a></p>';

// ---------- Colonne e scelte ----------
if (in_array($imp['stato'], ['bozza', 'scelte', 'anteprima'], true) && ($_GET['passo'] ?? '') !== 'anteprima') {
    echo $passiHtml(1);
    $op = $imp['opzioni']; ?>
<form method="post" class="form-card crm-modulo" id="crm-imp-colonne"><h3>Le colonne di «<?= h($imp['nome_file']) ?>»</h3><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="azione" value="scelte">
  <p><?= (int)$imp['righe'] ?> righe. Per ogni colonna del file scegli il campo del CRM in cui va (o "Non importare"). L'email è obbligatoria.</p>
  <div class="admin-table-wrap"><table class="crm-tabella crm-imp-tabella" data-no-schede><thead><tr><th>Colonna del file</th><th>Esempi</th><th>Va nel campo</th></tr></thead><tbody>
  <?php foreach ($imp['intestazione'] as $i => $n): $es = array_filter(array_map(fn($r) => (string)($r[$i] ?? ''), array_slice($imp['anteprima'], 0, 3)), fn($x) => $x !== ''); ?>
    <tr><td><b><?= h($n) ?></b></td><td class="crm-muto"><?= h(mb_strimwidth(implode(' · ', $es), 0, 90, '...')) ?></td>
      <td><label class="sr-solo" for="crm-col-<?= $i ?>">Campo per la colonna <?= h($n) ?></label><select id="crm-col-<?= $i ?>" name="col[<?= $i ?>]"><option value="">Non importare</option><?php foreach (CRM_IMP_CAMPI as $k => $v): ?><option value="<?= h($k) ?>"<?= ($imp['mappatura'][$i] ?? '') === $k ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <fieldset class="crm-consenso-campo"><legend>Le scelte</legend>
    <div class="crm-campi">
      <div class="form-group"><label for="crm-imp-dop">Chi è già nel CRM (stessa email)</label><select id="crm-imp-dop" name="doppioni"><option value="vuoti"<?= ($op['doppioni'] ?? 'vuoti') === 'vuoti' ? ' selected' : '' ?>>Completa solo i campi vuoti</option><option value="tutto"<?= ($op['doppioni'] ?? '') === 'tutto' ? ' selected' : '' ?>>Sovrascrivi i campi con quelli del file</option></select></div>
      <div class="form-group"><label for="crm-imp-comm">Commerciale, se il file non lo dice</label><select id="crm-imp-comm" name="commerciale"><option value="0">Nessuno</option><?php foreach (crm_commerciali() as $k => $v): ?><option value="<?= $k ?>"<?= (int)($op['commerciale'] ?? 0) === $k ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select></div>
      <div class="form-group crm-largo"><label for="crm-imp-fonte">Come hanno dato il consenso alla newsletter</label><input type="text" id="crm-imp-fonte" name="fonte" maxlength="200" value="<?= h((string)($op['fonte'] ?? '')) ?>" placeholder="per esempio: modulo di carta firmato alla fiera di ottobre" aria-describedby="crm-imp-fonte-a"><p class="hint" id="crm-imp-fonte-a">Obbligatorio solo se abbini la colonna del consenso. Diventano iscritti solo i contatti nuovi con un sì in quella colonna; resta nel registro dei consensi. Chi c'è già non cambia mai il suo stato: chi si è disiscritto resta disiscritto.</p></div>
    </div>
  </fieldset>
  <button type="submit" class="btn btn-primary">Avanti: guarda l'anteprima</button>
</form>
<form method="post" class="crm-elimina"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-danger btn-sm" name="azione" value="elimina" data-conferma="Togliere questa importazione? Non è stato scritto niente." data-conferma-ok="Togli l'importazione" data-conferma-pericolo>Togli l'importazione</button></form>
<?php require CMS_ADMIN . '/includes/admin-footer.php'; return;
}

// ---------- Anteprima ----------
if (in_array($imp['stato'], ['scelte', 'anteprima'], true)) {
    echo $passiHtml(2);
    try { $ant = crm_importa_anteprima($id); } catch (Throwable $e) { echo '<p class="crm-avviso" role="alert">' . h($e->getMessage()) . '</p>'; require CMS_ADMIN . '/includes/admin-footer.php'; return; }
    $k = $ant['conti']; ?>
<section class="form-card" id="crm-imp-anteprima"><h3>L'anteprima: ancora non è stato scritto niente</h3>
  <p class="crm-numeri"><span><b><?= (int)$k['nuovi'] ?></b> nuovi</span><span><b><?= (int)$k['aggiornati'] ?></b> già nel CRM, da aggiornare</span><span class="<?= $k['scartati'] ? 'crm-rosso' : '' ?>"><b><?= (int)$k['scartati'] ?></b> scartati</span><span><b><?= (int)$k['iscritti'] ?></b> entrano iscritti alla newsletter</span></p>
  <?php if ($k['stato_tenuto']): ?><p class="crm-avviso"><?= (int)$k['stato_tenuto'] === 1 ? '1 contatto ha un sì nel consenso ma c\'è già: il suo stato di iscrizione non cambia' : (int)$k['stato_tenuto'] . ' contatti hanno un sì nel consenso ma ci sono già: il loro stato di iscrizione non cambia' ?> (chi è in lista nera o si è disiscritto resta così).</p><?php endif; ?>
  <?php if ($k['avvisi']): ?><p class="crm-avviso"><?= (int)$k['avvisi'] === 1 ? 'Una riga entra' : (int)$k['avvisi'] . ' righe entrano' ?> con un avviso (un commerciale o una fase che non ci sono): lo vedi nella tabella.</p><?php endif; ?>
  <div class="admin-table-wrap"><table class="crm-tabella crm-imp-tabella" id="crm-imp-righe"><thead><tr><th>Riga</th><th>Contatto</th><th>Cosa succede</th><th>Perché</th></tr></thead><tbody>
  <?php foreach ($ant['righe'] as $r): ?><tr><td><?= (int)$r['riga'] ?></td><td><b><?= h($r['email']) ?></b><?= trim($r['nome']) !== '' ? '<br>' . h($r['nome']) : '' ?><?= $r['azienda'] !== '' ? '<br><span class="crm-muto">' . h($r['azienda']) . '</span>' : '' ?></td>
    <td class="crm-imp-cosa-<?= h($r['cosa']) ?>"><?= h(['nuovo' => 'Nuovo', 'aggiorna' => 'Aggiornato', 'scarto' => 'Scartato'][$r['cosa']]) ?></td><td><?= h($r['perche']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php if ((int)$imp['righe'] > count($ant['righe'])): ?><p class="hint">Qui sopra le prime <?= count($ant['righe']) ?> righe; i numeri in cima contano tutte le <?= (int)$imp['righe'] ?>.</p><?php endif; ?>
  <form method="post" class="crm-riga-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <button class="btn btn-primary" name="azione" value="conferma"<?= $k['nuovi'] + $k['aggiornati'] ? '' : ' disabled' ?> data-conferma="Importare adesso? Entrano <?= (int)$k['nuovi'] ?> contatti nuovi e se ne aggiornano <?= (int)$k['aggiornati'] ?>. Potrai annullare l'importazione dei contatti nuovi finché nessuno li tocca." data-conferma-ok="Importa">Conferma e importa</button>
    <a class="btn btn-secondary" href="<?= h(crm_url('importa', ['id' => $id])) ?>">Torna alle colonne</a>
  </form>
</section>
<?php require CMS_ADMIN . '/includes/admin-footer.php'; return;
}

// ---------- In corso ----------
if ($imp['stato'] === 'in_corso') {
    echo $passiHtml(3);
    $perc = $imp['righe'] ? min(100, (int)round(100 * (int)$imp['posizione'] / (int)$imp['righe'])) : 100; ?>
<section class="form-card" id="crm-imp-corso"><h3>Importazione in corso</h3>
  <p role="status"><?= (int)$imp['posizione'] ?> righe su <?= (int)$imp['righe'] ?> (<?= $perc ?>%).</p>
  <div class="crm-barra-avanzamento" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $perc ?>" aria-label="Avanzamento dell'importazione"><span style="width:<?= $perc ?>%"></span></div>
  <form method="post" data-crm-continua><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><p class="hint">La pagina va avanti da sola. Se la chiudi, l'importazione continua con il cron del sito.</p><button class="btn btn-secondary btn-sm" name="azione" value="continua">Continua</button><input type="hidden" name="azione" value="continua"></form>
</section>
<?php crm_script(); require CMS_ADMIN . '/includes/admin-footer.php'; return;
}

// ---------- Resoconto ----------
echo $passiHtml(4);
$k = $imp['conti']; ?>
<section class="form-card" id="crm-imp-resoconto"><h3><?= $imp['stato'] === 'annullata' ? 'Importazione annullata' : 'Importazione finita' ?>: «<?= h($imp['nome_file']) ?>»</h3>
  <p class="crm-numeri"><span><b><?= (int)($k['nuovi'] ?? 0) ?></b> nuovi</span><span><b><?= (int)($k['aggiornati'] ?? 0) ?></b> aggiornati</span><span class="<?= !empty($k['scartati']) ? 'crm-rosso' : '' ?>"><b><?= (int)($k['scartati'] ?? 0) ?></b> scartati</span><span><b><?= (int)($k['iscritti'] ?? 0) ?></b> iscritti alla newsletter</span><span><b><?= (int)($k['aziende'] ?? 0) ?></b> aziende nuove</span><span><b><?= (int)($k['trattative'] ?? 0) ?></b> trattative nuove</span></p>
  <?php if ($imp['finita_at']): ?><p class="hint">Finita il <?= h(date('d/m/Y \a\l\l\e H:i', strtotime((string)$imp['finita_at']))) ?>. Le automazioni "Si iscrive" non sono partite per l'importazione. I contatti li trovi in <a href="<?= h(crm_url('contatti')) ?>">Contatti</a>.</p><?php endif; ?>
  <?php if ($imp['stato'] === 'annullata' && isset($k['annullo'])): ?><p class="crm-avviso" role="status">Annullata il <?= h(date('d/m/Y H:i', strtotime((string)$imp['annullata_at']))) ?>: contatti tolti <?= (int)$k['annullo']['tolti'] ?>, lasciati <?= (int)$k['annullo']['lasciati'] ?> (toccati dopo l'importazione), aziende tolte <?= (int)$k['annullo']['aziende'] ?>, trattative tolte <?= (int)$k['annullo']['trattative'] ?>.</p><?php endif; ?>
  <?php if ($imp['scarti']): ?><h4>Righe scartate o con un avviso</h4><div class="admin-table-wrap"><table class="crm-tabella" id="crm-imp-scarti"><thead><tr><th>Riga</th><th>Email</th><th>Perché</th></tr></thead><tbody>
    <?php foreach ($imp['scarti'] as $sc): ?><tr><td><?= (int)$sc['riga'] ?></td><td><?= h((string)$sc['email']) ?></td><td><?= h((string)$sc['perche']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
  <?php if ($imp['stato'] === 'finita'): ?><form method="post" class="crm-elimina"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <button class="btn btn-danger btn-sm" name="azione" value="annulla" data-conferma="Annullare l'importazione? Si tolgono i contatti nuovi che nessuno ha toccato dopo (con le aziende e le trattative nate qui). I contatti che c'erano già restano come sono." data-conferma-ok="Annulla l'importazione" data-conferma-pericolo>Annulla l'importazione</button>
    <p class="hint">Toglie solo i contatti creati da questa importazione e non toccati dopo (nessuna nota, compito, email, trattativa spostata, apertura o clic).</p></form><?php endif; ?>
</section>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
