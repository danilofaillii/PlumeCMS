<?php
/**
 * Pannello, Licenze vendute > "Dai una licenza di prova" (p=prova) e "Dai una licenza omaggio" (p=omaggio), addon licenze-vendita,
 * 2.71.0. Lo stesso file per le due pagine (modulo.php le registra tutte e due): $lvDai vale 'prova' o 'omaggio'.
 * Per un sito (dominio) o per un account Hubble (?tipo=hubble). Motore in includes/prove.php (lv_prova_dai, lv_omaggio_dai).
 * Solo amministratore (addon-pagina.php); ogni POST con il token CSRF.
 */
require_once __DIR__ . '/prove.php';
lv_schema();
$lvDai = ($_GET['p'] ?? '') === 'omaggio' ? 'omaggio' : 'prova';
$hubble = (($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['tipo'] ?? '') : ($_GET['tipo'] ?? ''))) === 'hubble';
$tipo = $hubble ? 'hubble' : 'sito';
$qui = 'addon-pagina.php?a=licenze-vendita&p=' . $lvDai . ($hubble ? '&tipo=hubble' : '');
$admin = (string)($_SESSION['admin_username'] ?? '');
$adminId = (int)($_SESSION['admin_user_id'] ?? 0);
$errore = '';
$g = fn(string $k, string $d = '') => is_string($_GET[$k] ?? null) ? $_GET[$k] : $d;
$v = ['dominio' => lv_dominio($g('dominio')), 'account' => lv_account($g('account')), 'blocchi' => array_values(array_intersect((array)($_GET['blocchi'] ?? []), lv_blocchi_tipo($tipo))),
    'giorni' => '14', 'siti_extra' => (string)LV_PACCHETTO, 'commerciali_extra' => '0', 'email' => '', 'nota' => '', 'scade' => '', 'durata' => 'sempre'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $v = array_merge($v, array_map(fn($x) => is_string($x) ? $x : '', array_intersect_key($_POST, $v)));
    $v['blocchi'] = is_array($_POST['blocchi'] ?? null) ? array_values(array_filter($_POST['blocchi'], 'is_string')) : [];
    if (($_POST['giorni_scelta'] ?? '') !== '' && ($_POST['giorni_scelta'] ?? '') !== 'altro') $v['giorni'] = (string)$_POST['giorni_scelta'];
    $p = ['tipo' => $tipo, 'dominio' => $v['dominio'], 'account' => $v['account'], 'console' => lv_console_ammessa(), 'blocchi' => $v['blocchi'],
        'giorni' => $v['giorni'], 'siti_extra' => $v['siti_extra'], 'commerciali_extra' => $v['commerciali_extra'], 'email' => $v['email'], 'nota' => $v['nota'],
        'scade' => ($_POST['durata'] ?? 'sempre') === 'data' ? $v['scade'] : ''];
    try {
        $x = $lvDai === 'omaggio' ? lv_omaggio_dai($p, $admin) : lv_prova_dai($p, 'pannello', !empty($_POST['forza']), $admin);
        sicurezza_log('licenze', $admin, $adminId, ($lvDai === 'omaggio' ? 'licenza omaggio' : 'licenza di prova') . ' a ' . lv_nome($x['licenza']));
        flash('success', $x['messaggio']);
        header('Location: addon-pagina.php?a=licenze-vendita&p=licenza&id=' . (int)$x['licenza']['id']);
        exit;
    } catch (RuntimeException $e) {
        $errore = $e->getMessage();
    }
}

$omaggi = [];
if ($lvDai === 'omaggio') $omaggi = db()->query('SELECT * FROM ' . tbl('lv_licenze') . ' WHERE omaggio = 1 ORDER BY creata DESC LIMIT 500')->fetchAll();
$adminTitle = $lvDai === 'omaggio' ? 'Dai una licenza omaggio' : 'Dai una licenza di prova';
require CMS_ADMIN . '/includes/admin-header.php';
$nomi = $hubble ? LV_NOMI_HUBBLE : LV_NOMI;
$descr = $hubble ? LV_DESCRIZIONI_HUBBLE : LV_DESCRIZIONI;
?>
<link rel="stylesheet" href="<?= h(cms_modulo_url('licenze-vendita') . '/assets/lv-admin.css?v=' . (int)@filemtime(dirname(__DIR__) . '/assets/lv-admin.css')) ?>">
<p><a href="addon-pagina.php?a=licenze-vendita&amp;p=registro">&larr; Torna al registro</a></p>
<nav class="lv-filtri" aria-label="Per chi">
  <a href="addon-pagina.php?a=licenze-vendita&amp;p=<?= $lvDai ?>"<?= !$hubble ? ' aria-current="page" class="attivo"' : '' ?>>Per un sito</a>
  <a href="addon-pagina.php?a=licenze-vendita&amp;p=<?= $lvDai ?>&amp;tipo=hubble"<?= $hubble ? ' aria-current="page" class="attivo"' : '' ?>>Per un account Hubble</a>
</nav>
<form method="post" class="form-card lv-form" id="lv-dai" action="<?= h($qui) ?>">
  <h3><?= $lvDai === 'omaggio' ? 'Licenza omaggio' : 'Licenza di prova' ?> <?= $hubble ? 'per un account Hubble' : 'per un sito' ?></h3>
  <?= csrf_field() ?><input type="hidden" name="tipo" value="<?= $tipo ?>">
  <?php if ($errore !== ''): ?><p class="lv-avviso lv-ko" role="alert" id="lv-dai-errore"><span aria-hidden="true">&#10007;</span> <?= h($errore) ?></p><?php endif; ?>
  <p class="hint"><?= $lvDai === 'omaggio'
      ? 'Niente pagamento e niente rinnovo. Senza scadenza (di partenza) oppure fino a una data. Se c\'è una licenza pagata attiva, l\'omaggio la unisce e il rinnovo a pagamento si ferma. Si cambia o si revoca quando vuoi dal registro: la licenza nuova arriva da sola.'
      : 'Niente pagamento e niente rinnovo: alla fine dei giorni scelti i blocchi di prova si fermano da soli, senza tolleranza. Una prova per blocco sullo stesso ' . ($hubble ? 'account' : 'dominio') . '. Se c\'è una licenza pagata, la prova aggiunge solo i blocchi che mancano.' ?></p>
  <?php if ($hubble): ?>
  <div class="form-group"><label for="lv-account">Email dell'account Hubble</label><input id="lv-account" name="account" type="email" required value="<?= h($v['account']) ?>" placeholder="per esempio: tecnico@agenzia.it"><p class="hint">Quella con cui il tecnico entra in <?= h(lv_console_ammessa()) ?>.</p></div>
  <?php else: ?>
  <div class="form-group"><label for="lv-dominio">Dominio del sito</label><input id="lv-dominio" name="dominio" type="text" required value="<?= h($v['dominio']) ?>" placeholder="per esempio: esempio.it"><p class="hint">Senza https:// e senza www. Va bene anche plumecms.it.</p></div>
  <?php endif; ?>
  <fieldset class="lv-blocchi-admin"><legend><?= $lvDai === 'omaggio' ? 'Blocchi da regalare' : 'Blocchi da provare' ?></legend>
  <?php foreach ($nomi as $b => $n): ?>
    <label class="lv-spunta"><input type="checkbox" name="blocchi[]" value="<?= $b ?>"<?= in_array($b, $v['blocchi'], true) ? ' checked' : '' ?>> <span><b><?= h($n) ?></b> <small><?= h($descr[$b]) ?></small></span></label>
  <?php endforeach; ?>
  </fieldset>
  <?php if ($hubble): ?>
  <div class="form-group"><label for="lv-siti">Siti in più</label><input id="lv-siti" name="siti_extra" type="number" min="1" max="<?= $lvDai === 'omaggio' ? 10000 : 200 ?>" value="<?= h($v['siti_extra']) ?>"><p class="hint">Contano solo con "Siti in più in Hubble": oltre i 3 gratis.</p></div>
  <?php elseif ($lvDai === 'omaggio'): ?>
  <div class="form-group"><label for="lv-comm">Commerciali in più oltre i 5</label><input id="lv-comm" name="commerciali_extra" type="number" min="0" max="500" value="<?= h($v['commerciali_extra']) ?>"><p class="hint">Contano solo con Squadra commerciale o Tutto insieme. Per sbloccare tutto scegli Tutto insieme e White label.</p></div>
  <?php endif; ?>
  <?php if ($lvDai === 'omaggio'): ?>
  <fieldset class="lv-blocchi-admin"><legend>Durata</legend>
    <label class="lv-spunta"><input type="radio" name="durata" value="sempre"<?= $v['durata'] !== 'data' ? ' checked' : '' ?>> <span>Senza scadenza</span></label>
    <label class="lv-spunta"><input type="radio" name="durata" value="data"<?= $v['durata'] === 'data' ? ' checked' : '' ?>> <span>Fino a una data</span></label>
    <div class="form-group"><label for="lv-scade">Data di fine (con "Fino a una data")</label><input id="lv-scade" name="scade" type="date" value="<?= h($v['scade']) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>"></div>
  </fieldset>
  <div class="form-group"><label for="lv-nota">Nota</label><input id="lv-nota" name="nota" type="text" maxlength="200" value="<?= h($v['nota']) ?>" placeholder="per esempio: Danilo, socio, cliente Rossi"><p class="hint">Solo per te: la vedi nel registro e nell'elenco qui sotto.</p></div>
  <div class="form-group"><label for="lv-email">Email a cui mandare la licenza (facoltativa)</label><input id="lv-email" name="email" type="email" value="<?= h($v['email']) ?>" placeholder="per esempio: cliente@esempio.it"><p class="hint">Vuota: nessuna email. La licenza arriva lo stesso da sola con il giro, o con "Controlla adesso".</p></div>
  <?php else: ?>
  <div class="form-group"><label for="lv-giorni-scelta">Durata della prova</label>
    <select id="lv-giorni-scelta" name="giorni_scelta"><?php foreach (LV_PROVA_GIORNI as $gg): ?><option value="<?= $gg ?>"<?= $v['giorni'] === (string)$gg ? ' selected' : '' ?>><?= $gg ?> giorni</option><?php endforeach; ?><option value="altro"<?= !in_array((int)$v['giorni'], LV_PROVA_GIORNI, true) ? ' selected' : '' ?>>Un altro numero</option></select></div>
  <div class="form-group"><label for="lv-giorni">Giorni (con "Un altro numero")</label><input id="lv-giorni" name="giorni" type="number" min="1" max="<?= LV_PROVA_MAX ?>" value="<?= h($v['giorni']) ?>"><p class="hint">Da 1 a <?= LV_PROVA_MAX ?>.</p></div>
  <div class="form-group"><label for="lv-email">Email a cui mandare la licenza di prova</label><input id="lv-email" name="email" type="email" required value="<?= h($v['email']) ?>" placeholder="per esempio: cliente@esempio.it"></div>
  <div class="form-group"><label for="lv-nota">Nota (facoltativa)</label><input id="lv-nota" name="nota" type="text" maxlength="200" value="<?= h($v['nota']) ?>" placeholder="per esempio: chiesta al telefono"></div>
  <label class="lv-spunta"><input type="checkbox" name="forza" value="1"<?= !empty($_POST['forza']) ? ' checked' : '' ?>> <span>Dai la prova anche se l'ha già avuta</span></label>
  <?php endif; ?>
  <p><button class="btn btn-primary" type="submit"><?= $lvDai === 'omaggio' ? 'Dai la licenza omaggio' : 'Dai la licenza di prova' ?></button></p>
</form>
<?php if ($lvDai === 'omaggio'): ?>
<div class="sc-scatola" id="lv-omaggi"><h3>Chi ha una licenza omaggio</h3><div class="sc-corpo">
<?php if (!$omaggi): ?><p class="empty-state">Ancora nessuna licenza omaggio: la prima la dai con il modulo qui sopra.</p><?php else: ?>
  <div class="ad-tabella"><table class="table" id="lv-omaggi-tabella"><thead><tr><th>Chi</th><th>Nota</th><th>Blocchi</th><th>Stato</th></tr></thead><tbody>
  <?php foreach ($omaggi as $o): $st = lv_stato($o); ?>
    <tr><td data-label="Chi"><a href="addon-pagina.php?a=licenze-vendita&amp;p=licenza&amp;id=<?= (int)$o['id'] ?>"><?= h(($o['tipo'] ?? 'sito') === 'hubble' ? 'Hubble: ' . $o['account'] : $o['dominio']) ?></a></td>
    <td data-label="Nota"><?= h($o['nota'] ?: '-') ?></td><td data-label="Blocchi"><?= h(lv_blocchi_testo((string)$o['blocchi'], (int)$o['commerciali_extra'], (int)$o['siti_extra'])) ?></td>
    <td data-label="Stato"><span class="lv-stato lv-s-<?= h($st[0]) ?>"><?= h($st[1]) ?></span></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
</div></div>
<?php endif; ?>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
