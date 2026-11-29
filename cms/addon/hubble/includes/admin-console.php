<?php
/**
 * Pannello, Hubble > La console (addon hubble): per l'amministratore del sito della console (hubble.plumecms.it).
 * Totali (tecnici, clienti, siti collegati, versioni), elenco degli account, sospendi e riattiva.
 * 2.44.0: l'interruttore "La home del sito apre la console" (impostazione hc_home_console, acceso di partenza) e
 * "Azzera il secondo fattore" (manda all'account un link monouso di 24 ore: hc_azzera_2fa_richiedi() in console.php).
 * Si apre da admin/addon-pagina.php?a=hubble&p=console: auth e CSRF del pannello sono già caricati (solo amministratore).
 */
require_once __DIR__ . '/console.php';
hc_schema();
$qui = 'addon-pagina.php?a=hubble&p=console';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $acc = $id ? hc_account($id) : null;
    $admin = (string)($_SESSION['admin_username'] ?? '');
    try {
        if ($azione === 'home') {
            $acceso = !empty($_POST['acceso']);
            save_setting('hc_home_console', $acceso ? '1' : '0');
            sicurezza_log('impostazioni', $admin, (int)($_SESSION['admin_user_id'] ?? 0), 'hubble: la home del sito ' . ($acceso ? 'apre la console' : 'resta la home del sito'));
            flash('success', $acceso ? 'Fatto: chi apre la home del sito arriva alla console Hubble.' : 'Fatto: la home del sito resta la home del sito; la console è sempre in /hubble/.');
            header('Location: ' . $qui);
            exit;
        }
        if (!$acc) throw new RuntimeException('Account non trovato.');
        if ($azione === 'azzera2fa') {
            hc_azzera_2fa_richiedi($id, $admin);
            flash('success', 'Link mandato a «' . $acc['email'] . '»: il secondo fattore si azzera quando la persona preme il pulsante dell\'email (vale 24 ore). Fino ad allora non cambia niente.');
        } elseif ($azione === 'sospendi') {
            hc_account_stato($id, 'sospeso');
            sicurezza_log('impostazioni', $admin, (int)($_SESSION['admin_user_id'] ?? 0), 'hubble: sospeso l\'account ' . $id);
            flash('success', '«' . $acc['email'] . '» è sospeso: non entra più nella console e, se era dentro, è uscito. I suoi siti restano collegati e mandano i rapporti.');
        } elseif ($azione === 'riattiva') {
            hc_account_stato($id, 'attivo');
            sicurezza_log('impostazioni', $admin, (int)($_SESSION['admin_user_id'] ?? 0), 'hubble: riattivato l\'account ' . $id);
            flash('success', '«' . $acc['email'] . '» è di nuovo attivo.');
        } else throw new RuntimeException('Azione sconosciuta.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    header('Location: ' . $qui);
    exit;
}

$tot = hc_totali();
$cerca = mb_substr(trim((string)($_GET['cerca'] ?? '')), 0, 100);
$righe = hc_elenco_account($cerca);
$adminTitle = 'Hubble, la console';
require CMS_ADMIN . '/includes/admin-header.php';
?>
<style>.hc-num{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:.75rem;margin:0 0 1.25rem}.hc-num div{border:1px solid var(--border);border-radius:10px;padding:.75rem 1rem;background:var(--card,transparent)}.hc-num b{display:block;font-size:1.6rem;line-height:1.2;color:var(--text)}.hc-num span{color:var(--text-muted);font-size:.85rem}.hc-azioni form{display:inline-block;margin:2px 4px 2px 0}.hc-spunta{display:flex;gap:.5rem;align-items:center;margin:0 0 .5rem}.hc-spunta input{width:20px;height:20px}</style>
<p class="hint">La console Hubble per i tecnici sta sul sito pubblico, all'indirizzo <a href="<?= h(rtrim(cms_url_sito(), '/') . '/hubble/') ?>" target="_blank" rel="noopener"><?= h(rtrim(cms_url_sito(), '/') . '/hubble/') ?></a>. Qui vedi i numeri e gli account; i siti dei tecnici non si aprono da qui.</p>
<div class="hc-num">
  <div><b><?= (int)$tot['tecnici'] ?></b><span>tecnici attivi</span></div>
  <div><b><?= (int)$tot['clienti'] ?></b><span>clienti invitati</span></div>
  <div><b><?= (int)$tot['siti'] ?></b><span>siti collegati</span></div>
  <div><b><?= (int)$tot['giu'] ?></b><span>siti giù adesso</span></div>
  <div><b><?= (int)$tot['da_confermare'] ?></b><span>da confermare</span></div>
  <div><b><?= (int)$tot['sospesi'] ?></b><span>account sospesi</span></div>
</div>
<div class="sc-scatola"><h3>La home del sito</h3><div class="sc-corpo">
  <form method="post" id="hc-home"><?= csrf_field() ?><input type="hidden" name="azione" value="home">
    <label class="hc-spunta"><input type="checkbox" name="acceso" value="1"<?= (string)get_setting('hc_home_console', '1') === '1' ? ' checked' : '' ?>> <span>La home del sito apre la console</span></label>
    <p class="hint">Acceso: chi apre <?= h(rtrim(cms_url_sito(), '/') . '/') ?> arriva subito alla console Hubble. Spento: la home resta la pagina del sito. Il pannello e l'anteprima non cambiano.</p>
    <button class="btn btn-primary" type="submit">Salva</button></form>
</div></div>
<div class="sc-scatola"><h3>Versioni dei siti collegati</h3><div class="sc-corpo">
<?php if (!$tot['versioni']): ?>
  <p class="empty-state">Ancora nessun sito collegato: i siti arrivano quando un tecnico si registra nella console e incolla il codice nel pannello del sito.</p>
<?php else: ?>
  <div class="ad-tabella"><table class="table"><thead><tr><th>Versione</th><th>Siti</th><th>Parte del totale</th></tr></thead><tbody>
  <?php foreach ($tot['versioni'] as $v): ?>
    <tr><td><?= h($v['versione'] !== '' ? $v['versione'] : 'non ancora nota') ?></td><td><?= (int)$v['n'] ?></td><td><?= $tot['siti'] ? round((int)$v['n'] * 100 / $tot['siti']) : 0 ?>%</td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
</div></div>
<div class="sc-scatola"><h3>Account della console</h3><div class="sc-corpo">
  <form method="get" style="display:flex;gap:.5rem;flex-wrap:wrap;margin:0 0 1rem"><input type="hidden" name="a" value="hubble"><input type="hidden" name="p" value="console">
    <label for="hc-cerca" class="sr-solo">Cerca per nome o email</label><input type="search" id="hc-cerca" name="cerca" value="<?= h($cerca) ?>" placeholder="per esempio: rossi" style="max-width:280px">
    <button class="btn btn-secondary" type="submit">Cerca</button></form>
<?php if (!$righe): ?>
  <p class="empty-state"><?= $cerca !== '' ? 'Nessun account con «' . h($cerca) . '»: prova una parola più corta, o una parte dell\'email.' : 'Ancora nessun account: i tecnici si registrano dalla console pubblica, in /hubble/registrati/.' ?></p>
<?php else: ?>
  <div class="ad-tabella"><table class="table" id="hc-account"><thead><tr><th>Nome</th><th>Email</th><th>Tipo</th><th>Stato</th><th>Siti</th><th>Secondo fattore</th><th>Ultimo accesso</th><th>Azioni</th></tr></thead><tbody>
  <?php foreach ($righe as $r): ?>
    <tr>
      <td><?= h($r['nome']) ?></td><td><?= h($r['email']) ?></td><td><?= $r['ruolo'] === 'cliente' ? 'cliente' : 'tecnico' ?></td>
      <td><?= h(HC_STATI[$r['stato']] ?? $r['stato']) ?></td><td><?= (int)$r['siti'] ?></td><td><?= (int)$r['totp_attivo'] ? 'attivo' : 'non ancora' ?></td>
      <td><?= $r['ultimo_accesso'] ? h(date('d/m/Y H:i', strtotime((string)$r['ultimo_accesso']))) : 'mai' ?></td>
      <td class="hc-azioni">
        <?php if ($r['stato'] === 'attivo' && (int)$r['totp_attivo']): ?>
          <form method="post" data-conferma="Mandare a <?= h($r['email']) ?> il link per azzerare il secondo fattore? Si azzera solo quando la persona preme il pulsante dell'email." data-conferma-ok="Manda il link"><?= csrf_field() ?><input type="hidden" name="azione" value="azzera2fa"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-secondary btn-sm" type="submit">Azzera il secondo fattore</button></form>
        <?php endif; ?>
        <?php if ($r['stato'] === 'sospeso'): ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="riattiva"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-secondary btn-sm" type="submit">Riattiva</button></form>
        <?php elseif ($r['stato'] === 'attivo'): ?>
          <form method="post" data-conferma="Sospendere <?= h($r['email']) ?>? Non entra più nella console finché non lo riattivi." data-conferma-ok="Sospendi l'account" data-conferma-pericolo><?= csrf_field() ?><input type="hidden" name="azione" value="sospendi"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Sospendi</button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
</div></div>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
