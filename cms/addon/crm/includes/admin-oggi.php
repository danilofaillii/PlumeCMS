<?php
/**
 * CRM > Oggi: la pagina di partenza (anche del commerciale, che entra qui dalla dashboard). In cima "I miei compiti di
 * oggi" con gli scaduti, poi i numeri e le trattative che chiudono presto.
 */
require_once __DIR__ . '/admin-comune.php';
require_once __DIR__ . '/email.php';
// 2.52.0: il riquadro "Sul sito adesso" si aggiorna da solo (crm.js): questa pagina con ?adesso=1 e Accept JSON dà solo lui.
if (!empty($_GET['adesso'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['html' => crm_riquadro_adesso()], JSON_UNESCAPED_UNICODE);
    exit;
}
$n = crm_numeri();
$risposte = crm_email_da_leggere(20); // 2.50.0
$compiti = crm_compiti(['vista' => 'oggi', 'miei' => true, 'quanti' => 200]);
$senza = crm_admin() ? crm_compiti(['vista' => 'oggi', 'commerciale' => '-1', 'quanti' => 50]) : [];
$st = db()->prepare('SELECT t.*, i.email, i.nome, i.cognome FROM ' . tbl('crm_trattative') . ' t LEFT JOIN ' . tbl('newsletter_iscritti') . ' i ON i.id = t.contatto_id WHERE t.chiusa_at IS NULL AND t.chiusura IS NOT NULL AND t.chiusura <= ? AND ' . crm_sql_miei('t.commerciale_id') . ' ORDER BY t.chiusura LIMIT 10');
$st->execute([date('Y-m-d', strtotime('+14 day'))]);
$presto = $st->fetchAll();
$adminTitle = 'CRM';
require CMS_ADMIN . '/includes/admin-header.php';
crm_testa('oggi');
?>
<section class="form-card" id="crm-oggi">
  <h3>Le mie attività di oggi</h3>
  <p class="crm-numeri"><span><b><?= (int)$n['oggi'] ?></b> di oggi</span><span class="<?= $n['scaduti'] ? 'crm-rosso' : '' ?>"><b><?= (int)$n['scaduti'] ?></b> scadute</span><span><b><?= (int)$n['aperte'] ?></b> trattative aperte</span><span><b><?= h(number_format($n['valore'], 0, ',', '.')) ?></b> euro in trattativa</span></p>
  <?php if (!$compiti): ?>
  <p class="crm-vuoto">Niente da fare per oggi. Un'attività nuova la crei dalla scheda di un contatto, oppure qui: <a href="<?= h(crm_url('attivita', ['nuovo' => 1])) ?>">nuova attività</a>.</p>
  <?php else: ?>
  <ul class="crm-compiti"><?php foreach ($compiti as $c) echo crm_riga_compito($c, crm_url('oggi')); ?></ul>
  <?php endif; ?>
  <p class="crm-azioni-riga"><a class="btn btn-primary btn-sm" href="<?= h(crm_url('attivita', ['nuovo' => 1])) ?>">+ Nuova attività</a> <a class="btn btn-secondary btn-sm" href="<?= h(crm_url('contatti', ['nuovo' => 1])) ?>">+ Nuovo contatto</a> <a class="btn btn-secondary btn-sm" href="<?= h(crm_url('trattative')) ?>">Le trattative</a></p>
</section>

<section class="form-card" id="crm-adesso" aria-live="polite" data-crm-adesso="<?= h(crm_url('oggi', ['adesso' => 1])) ?>"><?= crm_riquadro_adesso() ?></section>

<?php if ($risposte): ?>
<section class="form-card" id="crm-risposte">
  <h3>Risposte da leggere <span class="crm-nuova"><?= count($risposte) ?></span></h3>
  <p class="hint">Email arrivate dai tuoi contatti<?= crm_admin() ? ' (e da quelli senza commerciale)' : '' ?>. Si apre la scheda del contatto, con l'email in evidenza.</p>
  <ul class="crm-lista-semplice"><?php foreach ($risposte as $e): ?>
    <li><a href="<?= h(crm_url('contatti', ['id' => (int)$e['contatto_id']])) ?>#crm-email-<?= (int)$e['id'] ?>"><b><?= h(crm_nome_persona($e)) ?></b>: <?= h($e['oggetto'] !== '' ? $e['oggetto'] : '(senza oggetto)') ?></a> <span class="crm-muto"><?= h(date('d/m H:i', strtotime((string)$e['quando']))) ?><?= $e['origine'] === 'mittente' ? ' &middot; trovata dal mittente' : '' ?></span></li>
  <?php endforeach; ?></ul>
</section>
<?php endif; ?>

<?php if ($senza): ?>
<section class="form-card" id="crm-senza">
  <h3>Attività senza commerciale</h3>
  <p class="hint">Nati da un'automazione o da una campagna per persone che non hanno un commerciale. Aprili e assegnali.</p>
  <ul class="crm-compiti"><?php foreach ($senza as $c) echo crm_riga_compito($c, crm_url('oggi')); ?></ul>
</section>
<?php endif; ?>

<section class="form-card" id="crm-presto">
  <h3>Trattative che chiudono nelle prossime due settimane</h3>
  <?php if (!$presto): ?><p class="crm-vuoto">Nessuna trattativa aperta con la chiusura prevista entro due settimane.</p>
  <?php else: ?><ul class="crm-lista-semplice">
    <?php foreach ($presto as $t): ?><li><a href="<?= h(crm_url('trattative', ['id' => (int)$t['id']])) ?>"><?= h(crm_vedi($t['titolo'])) ?></a> <span class="crm-muto"><?= h(crm_nome_persona($t)) ?> &middot; <?= h(crm_fase_nome((int)$t['fase_id'])) ?> &middot; <?= h(date('d/m/Y', strtotime((string)$t['chiusura']))) ?><?= $t['valore'] !== null ? ' &middot; ' . h(crm_euro_testo($t['valore'])) : '' ?></span></li><?php endforeach; ?>
  </ul><?php endif; ?>
</section>
<?php crm_script(); require CMS_ADMIN . '/includes/admin-footer.php';
