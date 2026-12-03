<?php
/**
 * CRM > dal report di una campagna: "Crea compiti nel CRM per chi ha cliccato" (o aperto). Solo amministratore. Un compito
 * per persona, al suo commerciale o a un utente scelto; chi ne ha già uno aperto nato da questa campagna non ne riceve un altro.
 */
require_once __DIR__ . '/admin-comune.php';
if (!crm_admin()) crm_non_trovato('Questa pagina');
$cid = crm_id_da('c');
$st = db()->prepare('SELECT id, oggetto, nome FROM ' . tbl('newsletter_campagne') . ' WHERE id = ?');
$st->execute([$cid]);
$camp = $st->fetch();
if (!$camp) crm_non_trovato('Questa campagna');
$url = crm_url('campagna', ['c' => $cid]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        [$fatti, $saltati] = crm_compiti_da_campagna($cid, ($_POST['chi'] ?? '') === 'apertura' ? 'apertura' : 'clic', $_POST);
        flash('success', "Attività create: $fatti." . ($saltati ? " Saltati $saltati: avevano già un'attività aperta da questa campagna." : ''));
        crm_torna(crm_url('attivita', ['vista' => 'aperti', 'tutti' => 1]));
    } catch (InvalidArgumentException $e) { flash('error', 'Non fatto: ' . $e->getMessage()); crm_torna($url); }
}

$conta = function (string $tipo) use ($cid) { $s = db()->prepare('SELECT COUNT(DISTINCT iscritto_id) FROM ' . tbl('newsletter_eventi') . ' WHERE campagna_id = ? AND tipo = ?'); $s->execute([$cid, $tipo]); return (int)$s->fetchColumn(); };
$clic = $conta('clic'); $aperture = $conta('apertura');
$nome = newsletter_4byte_fuori((string)($camp['nome'] ?: $camp['oggetto']));
$adminTitle = 'CRM, attività da una campagna';
require CMS_ADMIN . '/includes/admin-header.php';
crm_testa('attivita'); ?>
<p class="crm-briciole"><a href="newsletter-report.php?id=<?= $cid ?>">&larr; Il report della campagna</a></p>
<form method="post" class="form-card crm-modulo" id="crm-da-campagna"><h3>Attività per chi ha reagito a «<?= h($nome) ?>»</h3><?= csrf_field() ?>
  <p>Hanno cliccato <b><?= $clic ?></b> persone, hanno aperto <b><?= $aperture ?></b>.</p>
  <fieldset><legend>Per chi</legend>
    <label class="crm-spunta"><input type="radio" name="chi" value="clic" checked> Chi ha cliccato (<?= $clic ?>)</label>
    <label class="crm-spunta"><input type="radio" name="chi" value="apertura"> Chi ha aperto (<?= $aperture ?>)</label>
  </fieldset>
  <div class="crm-campi">
    <div class="form-group"><label for="crm-ct">Tipo</label><select id="crm-ct" name="tipo"><?php foreach (CRM_TIPI_COMPITO as $k => $v): ?><option value="<?= $k ?>"><?= h($v) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="crm-cti">Che cosa</label><input type="text" id="crm-cti" name="titolo" maxlength="190" placeholder="per esempio: chiamare per l'offerta di dicembre"></div>
    <div class="form-group"><label for="crm-cg">Scadenza fra quanti giorni</label><input type="number" id="crm-cg" name="giorni" min="0" max="365" value="1"></div>
    <div class="form-group"><label for="crm-ca">A chi</label><select id="crm-ca" name="assegna"><option value="persona">Il commerciale di ogni persona</option><?php foreach (crm_commerciali() as $k => $v): ?><option value="<?= $k ?>"><?= h($v) ?></option><?php endforeach; ?></select></div>
  </div>
  <p class="hint">Chi non ha un commerciale riceve un'attività senza commerciale: la trovi in CRM, Oggi, "Attività senza commerciale".</p>
  <button type="submit" class="btn btn-primary">Crea le attività</button>
</form>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
