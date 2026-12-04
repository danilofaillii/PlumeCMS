<?php
/**
 * SEO e AEO > Controllo settimanale (2.66.0, proposta 25): l'ultimo controllo con le voci, le tre cose da fare, lo storico, il
 * pulsante "Controlla adesso" (sei volte ogni dieci minuti) e la spunta per l'email della settimana (spenta di partenza).
 * Motore in includes/seo-audit.php (manuale tecnico 67.2). Solo per l'amministratore.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/seo.php';
require_once dirname(__DIR__) . '/includes/sito-seo.php';
require_once dirname(__DIR__) . '/includes/menu-nav.php';
require_once dirname(__DIR__) . '/sito/viste.php';
require_once dirname(__DIR__) . '/includes/seo-audit.php';
require_once dirname(__DIR__) . '/includes/posta.php';
require_admin();

$adminTitle = 'Controllo settimanale';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    if ($azione === 'controlla') {
        if (!seo_audit_permesso(true)) flash('error', 'Hai già fatto sei controlli negli ultimi dieci minuti: aspetta qualche minuto e riprova.');
        else {
            @set_time_limit(120);
            try { seo_audit_esegui('pannello'); flash('success', 'Controllo fatto.'); }
            catch (Throwable $e) { error_log('seo-audit: ' . $e->getMessage()); flash('error', 'Il controllo non è riuscito: riprova fra qualche minuto.'); }
        }
    } elseif ($azione === 'email') {
        seo_salva('audit', ['email' => !empty($_POST['email']) ? 1 : 0]);
        flash('success', !empty($_POST['email']) ? 'Ti mandiamo l\'email una volta a settimana, all\'indirizzo degli avvisi.' : 'Email della settimana spenta.');
    }
    header('Location: seo-audit.php', true, 303); exit;
}

$u = seo_audit_ultimo();
$fare = seo_audit_da_fare($u);
$storico = seo_audit_storico(12);
$emailOn = (int)(seo_cfg()['audit']['email'] ?? 0) === 1;
$livNome = ['ok' => 'A posto', 'att' => 'Da guardare', 'ko' => 'Da sistemare', 'no' => 'Non controllato'];
$livClasse = ['ok' => 'sa-ok', 'att' => 'sa-att', 'ko' => 'sa-no', 'no' => ''];

require_once __DIR__ . '/includes/admin-header.php';
?>
<div style="max-width:1000px">
<section class="form-card" id="sa-fare">
  <h3>Il tuo sito questa settimana</h3>
  <?php if (!$u): ?>
  <p class="hint" style="margin-top:0">Ancora nessun controllo. Il sito lo fa da solo una volta a settimana; per vederlo subito premi "Controlla adesso".</p>
  <?php else: ?>
  <p class="hint" style="margin-top:0">Ultimo controllo il <?= h(date('d/m/Y \a\l\l\e H:i', strtotime((string)$u['quando']))) ?><?= $u['da'] === 'pannello' ? ', fatto da qui' : ', fatto da solo' ?>. Il prossimo da solo fra circa <?= max(0, (int)ceil((strtotime((string)$u['quando']) + SEO_AUDIT_OGNI - time()) / 86400)) ?> giorni.</p>
  <?php if (!$fare): ?><p class="sa-ok" id="sa-tutto-ok"><b>Tutto a posto: niente da fare questa settimana.</b></p>
  <?php else: ?><ol class="sa-voci" id="sa-elenco-fare"><?php foreach ($fare as $v): ?><li><b class="<?= $livClasse[$v['liv']] ?>"><?= h($v['titolo']) ?></b><?= h($v['testo']) ?><?php if ($v['cosa'] !== ''): ?><br><span class="hint"><?= h($v['cosa']) ?></span><?php endif; ?><?php if ($v['link'] !== ''): ?> <a href="<?= h($v['link']) ?>">Apri</a><?php endif; ?></li><?php endforeach; ?></ol><?php endif; ?>
  <?php endif; ?>
  <form method="post" style="margin-top:.8rem"><?= csrf_field() ?><input type="hidden" name="azione" value="controlla"><button class="btn btn-primary btn-sm" type="submit">Controlla adesso</button> <span class="hint">Ci vuole circa un minuto.</span></form>
</section>

<?php if ($u): ?>
<section class="form-card" id="sa-voci">
  <h3>Tutti i controlli</h3>
  <table class="sa-tab"><thead><tr><th>Controllo</th><th>Esito</th><th>Dettaglio</th></tr></thead><tbody>
  <?php foreach ($u['voci'] as $v): ?>
  <tr data-voce="<?= h($v['id']) ?>" data-liv="<?= h($v['liv']) ?>"><td><?= h($v['titolo']) ?></td><td class="<?= $livClasse[$v['liv']] ?? '' ?>"><?= h($livNome[$v['liv']] ?? '') ?></td>
    <td><?= h($v['testo']) ?><?php if ($v['cosa'] !== ''): ?><br><span class="hint"><?= h($v['cosa']) ?></span><?php endif; ?>
    <?php if (!empty($v['elenco'])): ?><details><summary>Quali</summary><ul style="margin:.3rem 0 0 1rem;font-size:.84rem"><?php foreach ($v['elenco'] as [$t]): ?><li><?= h((string)$t) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
    <?php if ($v['link'] !== ''): ?> <a href="<?= h($v['link']) ?>">Apri</a><?php endif; ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
</section>
<?php endif; ?>

<section class="form-card" id="sa-email">
  <h3>Email della settimana</h3>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="email">
    <label style="display:flex;gap:.5rem;align-items:flex-start"><input type="checkbox" name="email" value="1" <?= $emailOn ? 'checked' : '' ?>> <span>Mandami l'email "Il tuo sito questa settimana", una volta a settimana, all'indirizzo degli avvisi<?= posta_notifica_email() !== '' ? ' (' . h(posta_notifica_email()) . ')' : '' ?>.</span></label>
    <?php if (posta_notifica_email() === ''): ?><p class="hint">Manca l'indirizzo degli avvisi: si scrive in <a href="impostazioni.php">Impostazioni, Configurazione email</a>.</p><?php endif; ?>
    <button class="btn btn-secondary btn-sm" type="submit" style="margin-top:.5rem">Salva</button>
  </form>
</section>

<?php if ($storico): ?>
<section class="form-card" id="sa-storico">
  <h3>Storico</h3>
  <table class="sa-tab"><thead><tr><th>Quando</th><th>Da sistemare</th><th>Da guardare</th></tr></thead><tbody>
  <?php foreach ($storico as $s): ?><tr><td><?= h(date('d/m/Y H:i', strtotime($s['quando']))) ?></td><td><?= (int)$s['ko'] ?></td><td><?= (int)$s['att'] ?></td></tr><?php endforeach; ?>
  </tbody></table>
</section>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
