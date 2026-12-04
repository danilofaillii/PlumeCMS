<?php
/**
 * Pannello, Licenze vendute > Richieste di prova (addon licenze-vendita, 2.71.0): le richieste arrivate da /licenze/prova/ (dai siti,
 * dalla console Hubble o dalla pagina pubblica). Approva (con i giorni) o Rifiuta (con un motivo facoltativo): email al richiedente in
 * tutti e due i casi. Motore in includes/prove.php. Solo amministratore; ogni POST con il token CSRF.
 */
require_once __DIR__ . '/prove.php';
lv_schema();
$qui = 'addon-pagina.php?a=licenze-vendita&p=richieste';
$admin = (string)($_SESSION['admin_username'] ?? '');
$adminId = (int)($_SESSION['admin_user_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $cosa = (string)($_POST['cosa'] ?? '');
    $giorni = ($_POST['giorni_scelta'] ?? '') !== '' && ($_POST['giorni_scelta'] ?? '') !== 'altro' ? (string)$_POST['giorni_scelta'] : (string)($_POST['giorni'] ?? '');
    try {
        $m = lv_richiesta_decidi($id, $cosa, $giorni, is_string($_POST['motivo'] ?? null) ? $_POST['motivo'] : '', !empty($_POST['forza']), $admin);
        sicurezza_log('licenze', $admin, $adminId, 'richiesta di prova ' . $id . ': ' . $cosa);
        flash('success', $m);
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
    header('Location: ' . $qui);
    exit;
}
$filtro = in_array($_GET['stato'] ?? '', ['nuova', 'approvata', 'rifiutata'], true) ? (string)$_GET['stato'] : 'nuova';
$s = db()->prepare('SELECT * FROM ' . tbl('lv_richieste') . ' WHERE stato = ? ORDER BY creata DESC LIMIT 500');
$s->execute([$filtro]);
$righe = $s->fetchAll();
$conta = [];
foreach (db()->query('SELECT stato, COUNT(*) n FROM ' . tbl('lv_richieste') . ' GROUP BY stato')->fetchAll() as $r) $conta[$r['stato']] = (int)$r['n'];
$adminTitle = 'Richieste di prova';
require CMS_ADMIN . '/includes/admin-header.php';
?>
<link rel="stylesheet" href="<?= h(cms_modulo_url('licenze-vendita') . '/assets/lv-admin.css?v=' . (int)@filemtime(dirname(__DIR__) . '/assets/lv-admin.css')) ?>">
<p><a href="addon-pagina.php?a=licenze-vendita&amp;p=registro">&larr; Torna al registro</a> &middot; <a href="addon-pagina.php?a=licenze-vendita&amp;p=prova">Dai una licenza di prova</a></p>
<p class="hint">Le richieste arrivano dalla pagina pubblica <a href="<?= h(rtrim(cms_url_sito(), '/') . '/licenze/prova/') ?>" target="_blank" rel="noopener"><?= h(rtrim(cms_url_sito(), '/') . '/licenze/prova/') ?></a>, dal pulsante "Chiedi una prova" dei siti e della console Hubble. Approvando, la licenza di prova parte per email e arriva da sola al sito o alla console.</p>
<nav class="lv-filtri" aria-label="Filtra per stato">
<?php foreach (['nuova' => 'Da decidere', 'approvata' => 'Approvate', 'rifiutata' => 'Rifiutate'] as $k => $n): ?>
  <a href="<?= h($qui . '&stato=' . $k) ?>"<?= $filtro === $k ? ' aria-current="page" class="attivo"' : '' ?>><?= h($n) ?> <span>(<?= (int)($conta[$k] ?? 0) ?>)</span></a>
<?php endforeach; ?>
</nav>
<?php if (!$righe): ?>
  <p class="empty-state"><?= $filtro === 'nuova' ? 'Nessuna richiesta da decidere. Quando qualcuno chiede una prova, arriva qui e ti scriviamo un\'email.' : 'Nessuna richiesta qui.' ?></p>
<?php else: foreach ($righe as $r): $chi = $r['tipo'] === 'hubble' ? 'Account Hubble ' . $r['account'] : $r['dominio']; ?>
<div class="sc-scatola lv-richiesta" id="lv-richiesta-<?= (int)$r['id'] ?>"><h3><?= h($chi) ?></h3><div class="sc-corpo">
  <dl class="lv-dati">
    <dt>Tipo</dt><dd><?= $r['tipo'] === 'hubble' ? 'Account Hubble' : 'Sito' ?></dd>
    <dt>Email</dt><dd><?= h($r['email']) ?></dd>
    <dt>Vuole provare</dt><dd><?= h(lv_blocchi_testo((string)$r['blocchi'])) ?></dd>
    <dt>Perché</dt><dd class="lv-perche"><?= nl2br(h((string)$r['perche'])) ?></dd>
    <dt>Arrivata</dt><dd><?= h(date('d/m/Y H:i', strtotime((string)$r['creata']))) ?></dd>
    <?php if ($r['stato'] !== 'nuova'): ?><dt>Decisa</dt><dd><?= h($r['decisa'] ? date('d/m/Y H:i', strtotime((string)$r['decisa'])) : '-') ?><?= $r['deciso_da'] !== '' ? ' da ' . h($r['deciso_da']) : '' ?><?= $r['stato'] === 'approvata' ? ', ' . (int)$r['giorni'] . ' giorni' : '' ?><?= $r['motivo'] !== '' ? '. Motivo: ' . h($r['motivo']) : '' ?></dd><?php endif; ?>
    <?php $gia = lv_prove_gia((string)$r['chiave'], array_filter(explode(',', (string)$r['blocchi']))); if ($gia && $r['stato'] === 'nuova'): ?><dt>Attenzione</dt><dd>ha già avuto una prova di: <?= h(implode(', ', array_map('lv_nome_blocco', $gia))) ?></dd><?php endif; ?>
  </dl>
  <?php if ($r['stato'] === 'nuova'): ?>
  <div class="lv-azioni">
    <form method="post" class="lv-decidi"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="cosa" value="approva">
      <label for="lv-g-<?= (int)$r['id'] ?>">Giorni di prova</label>
      <select id="lv-g-<?= (int)$r['id'] ?>" name="giorni_scelta"><?php foreach (LV_PROVA_GIORNI as $gg): ?><option value="<?= $gg ?>"<?= $gg === 14 ? ' selected' : '' ?>><?= $gg ?> giorni</option><?php endforeach; ?><option value="altro">Un altro numero</option></select>
      <label for="lv-gn-<?= (int)$r['id'] ?>" class="sr-solo">Giorni (con "Un altro numero")</label><input id="lv-gn-<?= (int)$r['id'] ?>" name="giorni" type="number" min="1" max="<?= LV_PROVA_MAX ?>" placeholder="giorni" class="lv-giorni">
      <?php if ($gia): ?><label class="lv-spunta"><input type="checkbox" name="forza" value="1"> <span>Dalla lo stesso</span></label><?php endif; ?>
      <button class="btn btn-primary" type="submit">Approva</button></form>
    <form method="post" class="lv-decidi" data-conferma="Rifiutare la richiesta di <?= h($chi) ?>? Gli scriviamo un'email con il motivo, se lo hai scritto." data-conferma-ok="Rifiuta"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="cosa" value="rifiuta">
      <label for="lv-m-<?= (int)$r['id'] ?>">Motivo (facoltativo)</label><input id="lv-m-<?= (int)$r['id'] ?>" name="motivo" type="text" maxlength="300" placeholder="per esempio: dominio non raggiungibile">
      <button class="btn btn-secondary" type="submit">Rifiuta</button></form>
  </div>
  <?php elseif ($r['licenza_id']): ?><p><a href="addon-pagina.php?a=licenze-vendita&amp;p=licenza&amp;id=<?= (int)$r['licenza_id'] ?>">Apri la licenza nel registro</a></p><?php endif; ?>
</div></div>
<?php endforeach; endif; ?>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
