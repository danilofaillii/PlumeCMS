<?php
/**
 * Pannello, Licenze vendute > Registro (addon licenze-vendita, solo sul sito ufficiale): un sito per riga con cliente, blocchi, stato,
 * scadenza, ultimo contatto e versione. Filtri per stato e ricerca; la riga apre il dettaglio. Solo amministratore (addon-pagina.php).
 */
require_once __DIR__ . '/lv.php';
require_once __DIR__ . '/sumup.php';
lv_schema();
$qui = 'addon-pagina.php?a=licenze-vendita&p=registro';
$stati = ['' => 'Tutte', 'attiva' => 'Attive', 'scadenza' => 'In scadenza (7 giorni)', 'tolleranza' => 'In tolleranza', 'scaduta' => 'Scadute', 'sospesa' => 'Sospese', 'revocata' => 'Revocate', 'modificato' => 'Codice modificato'];
$filtro = (string)($_GET['stato'] ?? '');
if (!isset($stati[$filtro])) $filtro = '';
$cerca = mb_substr(trim((string)($_GET['cerca'] ?? '')), 0, 100);
$sql = 'SELECT * FROM ' . tbl('lv_licenze');
$par = [];
if ($cerca !== '') { $sql .= ' WHERE dominio LIKE ? OR ragione LIKE ? OR email LIKE ? OR codice LIKE ?'; $like = '%' . addcslashes($cerca, '%_\\') . '%'; $par = [$like, $like, $like, $like]; }
$sql .= ' ORDER BY scade ASC LIMIT 2000';
$s = db()->prepare($sql);
$s->execute($par);
$tutte = $s->fetchAll();
$conta = array_fill_keys(array_keys($stati), 0);
$righe = [];
foreach ($tutte as $l) {
    $st = lv_stato($l);
    $conta[''] ++;
    $conta[$st[0]] = ($conta[$st[0]] ?? 0) + 1;
    if ($filtro === '' || $filtro === $st[0]) $righe[] = [$l, $st];
}
$k = lv_chiavi();
$pronto = lv_sumup_pronto();
$adminTitle = 'Licenze vendute';
require CMS_ADMIN . '/includes/admin-header.php';
?>
<link rel="stylesheet" href="<?= h(cms_modulo_url('licenze-vendita') . '/assets/lv-admin.css?v=' . (int)@filemtime(dirname(__DIR__) . '/assets/lv-admin.css')) ?>">
<p class="hint">I siti con una licenza comprata su <a href="<?= h(rtrim(cms_url_sito(), '/') . '/licenze/acquista/') ?>" target="_blank" rel="noopener"><?= h(rtrim(cms_url_sito(), '/') . '/licenze/acquista/') ?></a>. Le licenze si rinnovano da sole; qui le controlli, le sospendi, le regali o le sposti. <a href="addon-pagina.php?a=licenze-vendita&amp;p=pagamenti">Pagamenti e CSV per le fatture</a> &middot; <a href="addon-pagina.php?a=licenze-vendita&amp;p=impostazioni">Listino, SumUp e chiave</a></p>
<?php if (!$k): ?><p class="lv-avviso lv-ko" role="alert"><span aria-hidden="true">&#10007;</span> La chiave delle licenze non c'è: sul server manca l'estensione PHP sodium, oppure il segreto del sito è cambiato. Senza chiave non si vende e non si firma niente.</p><?php endif; ?>
<?php if (!$pronto): ?><p class="lv-avviso lv-attenzione" role="status"><span aria-hidden="true">!</span> SumUp non è ancora collegato: la pagina d'acquisto dice che il pagamento non è attivo. Collegalo in <a href="addon-pagina.php?a=licenze-vendita&amp;p=impostazioni#lv-sumup">Listino, SumUp e chiave</a>.</p><?php endif; ?>
<nav class="lv-filtri" aria-label="Filtra per stato">
<?php foreach ($stati as $kk => $nome): ?>
  <a href="<?= h($qui . ($kk !== '' ? '&stato=' . $kk : '') . ($cerca !== '' ? '&cerca=' . rawurlencode($cerca) : '')) ?>"<?= $filtro === $kk ? ' aria-current="page" class="attivo"' : '' ?>><?= h($nome) ?> <span>(<?= (int)($conta[$kk] ?? 0) ?>)</span></a>
<?php endforeach; ?>
</nav>
<form method="get" class="lv-cerca"><input type="hidden" name="a" value="licenze-vendita"><input type="hidden" name="p" value="registro"><?php if ($filtro !== ''): ?><input type="hidden" name="stato" value="<?= h($filtro) ?>"><?php endif; ?>
  <label for="lv-cerca">Cerca</label><input id="lv-cerca" type="search" name="cerca" value="<?= h($cerca) ?>" placeholder="dominio, cliente, email o codice"><button class="btn btn-secondary" type="submit">Cerca</button></form>
<?php if (!$righe): ?>
  <p class="empty-state"><?= $tutte ? 'Nessuna licenza in questo stato.' : 'Ancora nessuna licenza: le licenze compaiono qui quando qualcuno compra dalla pagina d\'acquisto.' ?></p>
<?php else: ?>
<div class="ad-tabella"><table class="table" id="lv-registro"><thead><tr><th>Sito</th><th>Cliente</th><th>Blocchi</th><th>Stato</th><th>Scade</th><th>Ultimo contatto</th><th>Versione</th></tr></thead><tbody>
<?php foreach ($righe as [$l, $st]): ?>
  <tr>
    <td data-label="Sito"><a href="addon-pagina.php?a=licenze-vendita&amp;p=licenza&amp;id=<?= (int)$l['id'] ?>"><?= h($l['dominio']) ?></a><br><small><?= h($l['codice']) ?></small></td>
    <td data-label="Cliente"><?= h($l['ragione']) ?><br><small><?= h($l['email']) ?></small></td>
    <td data-label="Blocchi"><?= h(lv_blocchi_testo((string)$l['blocchi'], (int)$l['commerciali_extra'])) ?><br><small><?= $l['periodo'] === 'annuale' ? 'annuale' : 'mensile' ?><?= (int)$l['rinnovo'] === 1 ? '' : ', rinnovo annullato' ?></small></td>
    <td data-label="Stato"><span class="lv-stato lv-s-<?= h($st[0]) ?>"><?= h($st[1]) ?></span></td>
    <td data-label="Scade"><?= h(date('d/m/Y', strtotime((string)$l['scade']))) ?></td>
    <td data-label="Ultimo contatto"><?= $l['ultimo_contatto'] ? h(date('d/m/Y H:i', strtotime((string)$l['ultimo_contatto']))) : 'mai' ?></td>
    <td data-label="Versione"><?= h($l['versione'] ?: '-') ?></td>
  </tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
