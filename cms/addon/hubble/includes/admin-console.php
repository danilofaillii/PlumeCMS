<?php
/**
 * Pannello, Hubble > La console (addon hubble): per l'amministratore del sito della console (hubble.plumecms.it).
 * Totali (tecnici, clienti, siti collegati, versioni), elenco degli account, sospendi e riattiva.
 * 2.44.0: l'interruttore "La home del sito apre la console" (impostazione hc_home_console, acceso di partenza) e
 * "Azzera il secondo fattore" (manda all'account un link monouso di 24 ore: hc_azzera_2fa_richiedi() in console.php).
 * 2.45.0: il riquadro "Richieste di più siti" (Chiudi senza alzare) e, per ogni tecnico, i "Siti consentiti" (hc_limite_imposta():
 * alzarli accoglie la richiesta aperta e scrive al tecnico).
 * 2.46.0: accanto ai siti consentiti la data "Scade il" (facoltativa, solo sopra i siti gratuiti), con i giorni che mancano; le
 * richieste di rinnovo segnate così e, per le accolte, "fino al gg/mm/aaaa". Le scadenze passate si applicano aprendo la pagina.
 * Si apre da admin/addon-pagina.php?a=hubble&p=console: auth e CSRF del pannello sono già caricati (solo amministratore).
 */
require_once __DIR__ . '/console.php';
hc_schema();
hc_scadenze_applica_scadute(); // 2.46.0: al volo, anche se il cron non è ancora passato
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
        // 2.45.0: "Chiudi senza alzare" una richiesta di più siti.
        if ($azione === 'chiudi_richiesta') {
            if (!hc_richiesta_chiudi((int)($_POST['richiesta'] ?? 0), $admin)) throw new RuntimeException('La richiesta non c\'è più o è già chiusa.');
            flash('success', 'Richiesta chiusa: il limite di quel tecnico resta com\'era. Se vuoi spiegargli perché, scrivigli tu: gli abbiamo detto solo che la richiesta era arrivata.');
            header('Location: ' . $qui . '#hc-richieste');
            exit;
        }
        if (!$acc) throw new RuntimeException('Account non trovato.');
        // 2.45.0: i siti consentiti di un tecnico (di partenza 3, i gratuiti).
        if ($azione === 'limite') {
            $n = trim((string)($_POST['limite'] ?? ''));
            if (!preg_match('/^\d{1,4}$/', $n)) throw new RuntimeException('Scrivi i siti consentiti come numero, da 1 a ' . HC_LIMITE_MAX . '.');
            // 2.46.0: la scadenza dell'ampliamento, facoltativa (vuota = senza scadenza).
            $scade = is_string($_POST['scade'] ?? null) ? mb_substr(trim($_POST['scade']), 0, 20) : '';
            $r = hc_limite_imposta($id, (int)$n, $admin, $scade);
            $fino = $r['scade'] !== null ? ', fino al ' . hc_data_it($r['scade']) . ' compreso' : ($r['dopo'] > HC_SITI_GRATIS ? ', senza scadenza' : '');
            $msg = '«' . $acc['email'] . '» ora può collegare fino a ' . $r['dopo'] . ' siti' . $fino . ($r['accolta'] ? ': la sua richiesta è accolta' : '')
                . ($r['email'] ? ' e gli abbiamo scritto.' : (($r['dopo'] > $r['prima'] || $r['accolta']) ? ', ma l\'email non è partita: controlla la Configurazione email.' : '.'));
            if ($r['scade_ignorata']) $msg .= ' La data di scadenza non è stata salvata: vale solo per un ampliamento, cioè sopra i ' . HC_SITI_GRATIS . ' siti gratuiti.';
            flash('success', $msg);
            header('Location: ' . $qui . '#hc-account');
            exit;
        }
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
$richieste = hc_richieste();
$adminTitle = 'Hubble, la console';
require CMS_ADMIN . '/includes/admin-header.php';
?>
<style>.hc-num{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:.75rem;margin:0 0 1.25rem}.hc-num div{border:1px solid var(--border);border-radius:10px;padding:.75rem 1rem;background:var(--card,transparent)}.hc-num b{display:block;font-size:1.6rem;line-height:1.2;color:var(--text)}.hc-num span{color:var(--text-muted);font-size:.85rem}.hc-azioni form{display:inline-block;margin:2px 4px 2px 0}.hc-spunta{display:flex;gap:.5rem;align-items:center;margin:0 0 .5rem}.hc-spunta input{width:20px;height:20px}.hc-limite{display:flex;gap:.4rem;align-items:center;flex-wrap:wrap;min-width:17rem}.hc-limite input{width:5.5rem}.hc-limite input[type=date]{width:auto;min-width:9.5rem}.hc-scade-et{font-size:.85rem;margin-left:.25rem}.hc-scade-info{flex-basis:100%;margin:0}.hc-rinnovo{color:var(--text)}</style>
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
<div class="sc-scatola" id="hc-richieste"><h3>Richieste di più siti</h3><div class="sc-corpo">
  <p class="hint">I tecnici chiedono più siti dalla console, con "Chiedi più siti". Per accogliere una richiesta alza i <b>Siti consentiti</b> sulla riga del tecnico, qui sotto in Account della console: la richiesta passa ad Accolta e al tecnico scriviamo noi. Se l'ampliamento dura un periodo, scrivi anche <b>Scade il</b>. Una richiesta di <b>Rinnovo</b> arriva nei 30 giorni prima della scadenza: per accoglierla scrivi la scadenza nuova (e, se vuoi, più siti).</p>
<?php if (!$richieste): ?>
  <p class="empty-state">Ancora nessuna richiesta: arrivano qui, e per email all'indirizzo per gli avvisi del sito, quando un tecnico chiede più di <?= (int)HC_SITI_GRATIS ?> siti.</p>
<?php else: ?>
  <div class="ad-tabella"><table class="table" id="hc-tab-richieste"><thead><tr><th>Arrivata</th><th>Tecnico</th><th>Quanti</th><th>Tipo di lavoro</th><th>Messaggio</th><th>Stato</th><th>Azioni</th></tr></thead><tbody>
  <?php foreach ($richieste as $r): ?>
    <tr>
      <td><?= h(date('d/m/Y H:i', strtotime((string)$r['creata']))) ?></td>
      <td><?= h($r['nome']) ?><br><a href="mailto:<?= h($r['email']) ?>"><?= h($r['email']) ?></a><?= $r['telefono'] !== '' ? '<br>' . h($r['telefono']) : '' ?><br><small><?= (int)$r['siti'] ?> siti collegati su <?= (int)$r['limite_siti'] ?></small></td>
      <td><?= (int)$r['quanti'] ?></td><td><?= !empty($r['rinnovo']) ? '<b class="hc-rinnovo">Rinnovo</b><br>' : '' ?><?= h(HC_TIPI_RICHIESTA[$r['tipo']] ?? $r['tipo']) ?></td>
      <td style="white-space:pre-line;overflow-wrap:anywhere"><?= (string)$r['messaggio'] !== '' ? h((string)$r['messaggio']) : '<span class="hint">nessuno</span>' ?></td>
      <td><?= h(HC_STATI_RICHIESTA[$r['stato']] ?? $r['stato']) ?><?= $r['stato'] === 'accolta' && $r['limite_dato'] ? ' (' . (int)$r['limite_dato'] . ' siti' . (!empty($r['scade_dato']) ? ' fino al ' . h(hc_data_it((string)$r['scade_dato'])) : '') . ')' : '' ?></td>
      <td class="hc-azioni"><?php if ($r['stato'] === 'aperta'): ?>
        <form method="post" data-conferma="Chiudere la richiesta di <?= h($r['email']) ?> senza alzare i suoi siti consentiti?" data-conferma-ok="Chiudi senza alzare"><?= csrf_field() ?><input type="hidden" name="azione" value="chiudi_richiesta"><input type="hidden" name="richiesta" value="<?= (int)$r['id'] ?>"><button class="btn btn-secondary btn-sm" type="submit">Chiudi senza alzare</button></form>
      <?php else: ?><span class="hint"><?= $r['chiusa'] ? h(date('d/m/Y', strtotime((string)$r['chiusa']))) : '' ?></span><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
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
  <div class="ad-tabella"><table class="table" id="hc-account"><thead><tr><th>Nome</th><th>Email</th><th>Tipo</th><th>Stato</th><th>Siti</th><th>Siti consentiti</th><th>Licenza</th><th>Secondo fattore</th><th>Ultimo accesso</th><th>Azioni</th></tr></thead><tbody>
  <?php foreach ($righe as $r): ?>
    <tr>
      <td><?= h($r['nome']) ?></td><td><?= h($r['email']) ?></td><td><?= $r['ruolo'] === 'cliente' ? 'cliente' : 'tecnico' ?></td>
      <td><?= h(HC_STATI[$r['stato']] ?? $r['stato']) ?></td><td><?= (int)$r['siti'] ?></td>
      <td><?php if ($r['ruolo'] === 'tecnico'): ?><form method="post" class="hc-limite"><?= csrf_field() ?><input type="hidden" name="azione" value="limite"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><label class="sr-solo" for="hc-lim-<?= (int)$r['id'] ?>">Siti consentiti a <?= h($r['email']) ?></label><input type="number" id="hc-lim-<?= (int)$r['id'] ?>" name="limite" value="<?= (int)$r['limite_siti'] ?>" min="1" max="<?= (int)HC_LIMITE_MAX ?>" step="1" required>
        <label class="hc-scade-et" for="hc-scade-<?= (int)$r['id'] ?>">Scade il</label><input type="date" id="hc-scade-<?= (int)$r['id'] ?>" name="scade" value="<?= h($r['limite_scade'] ? substr((string)$r['limite_scade'], 0, 10) : '') ?>" min="<?= h(hc_oggi()) ?>" max="<?= h(date('Y-m-d', strtotime('+' . HC_ANNI_SCADENZA . ' years'))) ?>" aria-describedby="hc-scade-aiuto-<?= (int)$r['id'] ?>"><button class="btn btn-secondary btn-sm" type="submit">Salva</button>
        <small class="hint hc-scade-info" id="hc-scade-aiuto-<?= (int)$r['id'] ?>"><?php $sc = hc_scadenza_stato($r); if ($sc): ?><b>Scade il <?= h(hc_data_it($sc['data'])) ?></b>, <?= $sc['giorni'] === 0 ? 'oggi è l\'ultimo giorno' : ($sc['giorni'] === 1 ? 'manca 1 giorno' : 'mancano ' . (int)$sc['giorni'] . ' giorni') ?><?php elseif ((int)$r['limite_siti'] > HC_SITI_GRATIS): ?>Senza scadenza<?php else: ?>La data vale solo sopra i <?= (int)HC_SITI_GRATIS ?> siti gratuiti; vuota = senza scadenza<?php endif; ?></small></form><?php else: ?><span class="hint">solo per i tecnici</span><?php endif; ?></td>
      <td class="hc-licenza-admin"><?= hc_licenza_admin($r) /* 2.71.0 */ ?></td>
      <td><?= (int)$r['totp_attivo'] ? 'attivo' : 'non ancora' ?></td>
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
