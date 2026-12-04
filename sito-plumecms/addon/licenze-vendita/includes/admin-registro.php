<?php
/**
 * Pannello, Licenze vendute > Registro (addon licenze-vendita, solo sul sito ufficiale): un sito per riga con cliente, blocchi, stato,
 * scadenza, ultimo contatto e versione. Filtri per stato e ricerca; la riga apre il dettaglio. Solo amministratore (addon-pagina.php).
 */
require_once __DIR__ . '/lv.php';
require_once __DIR__ . '/sumup.php';
lv_schema();
$qui = 'addon-pagina.php?a=licenze-vendita&p=registro';
$stati = ['' => 'Tutte', 'attiva' => 'Attive', 'prova' => 'In prova', 'omaggio' => 'Omaggio', 'scadenza' => 'In scadenza (7 giorni)', 'tolleranza' => 'In tolleranza', 'scaduta' => 'Scadute', 'sospesa' => 'Sospese', 'revocata' => 'Revocate', 'modificato' => 'Codice modificato'];
$filtro = (string)($_GET['stato'] ?? '');
if (!isset($stati[$filtro])) $filtro = '';
$cerca = mb_substr(trim((string)($_GET['cerca'] ?? '')), 0, 100);
// 2.71.0: il tipo (sito o account Hubble); "prova" e "omaggio" sono filtri di stato.
$tipi = ['' => 'Siti e Hubble', 'sito' => 'Siti', 'hubble' => 'Account Hubble'];
$tipo = (string)($_GET['tipo'] ?? '');
if (!isset($tipi[$tipo])) $tipo = '';
$nuove = (int)db()->query('SELECT COUNT(*) FROM ' . tbl('lv_richieste') . " WHERE stato = 'nuova'")->fetchColumn();
$sql = 'SELECT * FROM ' . tbl('lv_licenze');
$par = [];
$dove = [];
if ($cerca !== '') { $dove[] = '(dominio LIKE ? OR ragione LIKE ? OR email LIKE ? OR codice LIKE ? OR account LIKE ? OR nota LIKE ?)'; $like = '%' . addcslashes($cerca, '%_\\') . '%'; $par = [$like, $like, $like, $like, $like, $like]; }
if ($tipo !== '') { $dove[] = 'tipo = ?'; $par[] = $tipo; }
if ($dove) $sql .= ' WHERE ' . implode(' AND ', $dove);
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
    // Una prova sopra una licenza pagata conta anche fra "In prova".
    $inProva = $st[0] !== 'prova' && lv_prova_in_corso($l) && !in_array($st[0], ['sospesa', 'revocata'], true);
    if ($inProva) $conta['prova']++;
    if ($filtro === '' || $filtro === $st[0] || ($filtro === 'prova' && $inProva)) $righe[] = [$l, $st];
}
$k = lv_chiavi();
$pronto = lv_sumup_pronto();
$adminTitle = 'Licenze vendute';
require CMS_ADMIN . '/includes/admin-header.php';
?>
<link rel="stylesheet" href="<?= h(cms_modulo_url('licenze-vendita') . '/assets/lv-admin.css?v=' . (int)@filemtime(dirname(__DIR__) . '/assets/lv-admin.css')) ?>">
<p class="lv-azioni-registro"><a class="btn btn-primary" href="addon-pagina.php?a=licenze-vendita&amp;p=prova">Dai una licenza di prova</a> <a class="btn btn-secondary" href="addon-pagina.php?a=licenze-vendita&amp;p=omaggio">Dai una licenza omaggio</a> <a class="btn btn-secondary" id="lv-link-richieste" href="addon-pagina.php?a=licenze-vendita&amp;p=richieste">Richieste di prova<?= $nuove ? ' (' . $nuove . ' da decidere)' : '' ?></a></p>
<p class="hint">I siti e gli account Hubble con una licenza comprata su <a href="<?= h(rtrim(cms_url_sito(), '/') . '/licenze/acquista/') ?>" target="_blank" rel="noopener"><?= h(rtrim(cms_url_sito(), '/') . '/licenze/acquista/') ?></a>. Le licenze si rinnovano da sole; qui le controlli, le sospendi, le regali o le sposti. <a href="addon-pagina.php?a=licenze-vendita&amp;p=pagamenti">Pagamenti e CSV per le fatture</a> &middot; <a href="addon-pagina.php?a=licenze-vendita&amp;p=impostazioni">Listino, SumUp e chiave</a></p>
<?php if (!$k): ?><p class="lv-avviso lv-ko" role="alert"><span aria-hidden="true">&#10007;</span> La chiave delle licenze non c'è: sul server manca l'estensione PHP sodium, oppure il segreto del sito è cambiato. Senza chiave non si vende e non si firma niente.</p><?php endif; ?>
<?php if (!$pronto): ?><p class="lv-avviso lv-attenzione" role="status"><span aria-hidden="true">!</span> SumUp non è ancora collegato: la pagina d'acquisto dice che il pagamento non è attivo. Collegalo in <a href="addon-pagina.php?a=licenze-vendita&amp;p=impostazioni#lv-sumup">Listino, SumUp e chiave</a>.</p><?php endif; ?>
<nav class="lv-filtri" aria-label="Filtra per stato">
<?php foreach ($stati as $kk => $nome): ?>
  <a href="<?= h($qui . ($kk !== '' ? '&stato=' . $kk : '') . ($tipo !== '' ? '&tipo=' . $tipo : '') . ($cerca !== '' ? '&cerca=' . rawurlencode($cerca) : '')) ?>"<?= $filtro === $kk ? ' aria-current="page" class="attivo"' : '' ?>><?= h($nome) ?> <span>(<?= (int)($conta[$kk] ?? 0) ?>)</span></a>
<?php endforeach; ?>
</nav>
<nav class="lv-filtri" aria-label="Filtra per tipo" id="lv-tipi">
<?php foreach ($tipi as $kk => $nome): ?>
  <a href="<?= h($qui . ($filtro !== '' ? '&stato=' . $filtro : '') . ($kk !== '' ? '&tipo=' . $kk : '') . ($cerca !== '' ? '&cerca=' . rawurlencode($cerca) : '')) ?>"<?= $tipo === $kk ? ' aria-current="page" class="attivo"' : '' ?>><?= h($nome) ?></a>
<?php endforeach; ?>
</nav>
<form method="get" class="lv-cerca"><input type="hidden" name="a" value="licenze-vendita"><input type="hidden" name="p" value="registro"><?php if ($filtro !== ''): ?><input type="hidden" name="stato" value="<?= h($filtro) ?>"><?php endif; ?><?php if ($tipo !== ''): ?><input type="hidden" name="tipo" value="<?= h($tipo) ?>"><?php endif; ?>
  <label for="lv-cerca">Cerca</label><input id="lv-cerca" type="search" name="cerca" value="<?= h($cerca) ?>" placeholder="dominio, account, cliente, email, codice o nota"><button class="btn btn-secondary" type="submit">Cerca</button></form>
<?php if (!$righe): ?>
  <p class="empty-state"><?= $tutte ? 'Nessuna licenza in questo stato.' : 'Ancora nessuna licenza: le licenze compaiono qui quando qualcuno compra dalla pagina d\'acquisto.' ?></p>
<?php else: ?>
<div class="ad-tabella"><table class="table" id="lv-registro"><thead><tr><th>Sito o account</th><th>Cliente</th><th>Blocchi</th><th>Stato</th><th>Scade</th><th>Ultimo contatto</th><th>Versione</th></tr></thead><tbody>
<?php foreach ($righe as [$l, $st]): ?>
  <tr>
    <td data-label="Sito o account"><span class="lv-tipo"><?= ($l['tipo'] ?? 'sito') === 'hubble' ? 'Hubble' : 'Sito' ?></span> <a href="addon-pagina.php?a=licenze-vendita&amp;p=licenza&amp;id=<?= (int)$l['id'] ?>"><?= h(($l['tipo'] ?? 'sito') === 'hubble' ? $l['account'] : $l['dominio']) ?></a><br><small><?= h($l['codice']) ?><?= (string)$l['nota'] !== '' ? ' &middot; ' . h($l['nota']) : '' ?></small></td>
    <td data-label="Cliente"><?= h($l['ragione'] ?: '-') ?><br><small><?= h($l['email']) ?></small></td>
    <td data-label="Blocchi"><?= h(lv_blocchi_riga($l)) ?><br><small><?= (int)$l['omaggio'] === 1 ? 'omaggio' : (lv_solo_prova($l) ? 'prova' : ($l['periodo'] === 'annuale' ? 'annuale' : 'mensile') . ((int)$l['rinnovo'] === 1 ? '' : ', rinnovo annullato')) ?></small></td>
    <td data-label="Stato"><span class="lv-stato lv-s-<?= h($st[0]) ?>"><?= h($st[1]) ?></span></td>
    <td data-label="Scade"><?= (int)$l['omaggio'] === 1 && $l['scade'] >= LV_OMAGGIO_SEMPRE ? 'mai' : h(date('d/m/Y', strtotime((string)$l['scade']))) ?></td>
    <td data-label="Ultimo contatto"><?= $l['ultimo_contatto'] ? h(date('d/m/Y H:i', strtotime((string)$l['ultimo_contatto']))) : 'mai' ?></td>
    <td data-label="Versione"><?= h($l['versione'] ?: '-') ?></td>
  </tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
