<?php
/**
 * SEO e AEO > Gruppi di argomenti (2.65.0, proposta 13): le guide (articoli Pillar) con i loro approfondimenti, i collegamenti
 * che mancano nel testo e il riquadro del gruppo sul sito, acceso guida per guida. Motore in includes/seo-argomenti.php
 * (manuale tecnico 66.6). Solo per l'amministratore.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/seo.php';
require_once dirname(__DIR__) . '/includes/sito-seo.php';
require_once dirname(__DIR__) . '/sito/viste.php';
require_once dirname(__DIR__) . '/includes/seo-argomenti.php';
require_admin();

$adminTitle = 'Gruppi di argomenti';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    $slug = is_string($_POST['guida'] ?? null) ? $_POST['guida'] : '';
    $guide = arg_mappa()['gruppi'];
    if (in_array($azione, ['accendi', 'spegni'], true) && isset($guide[$slug])) {
        $accesi = arg_riquadro_accesi();
        $accesi = $azione === 'accendi' ? array_merge($accesi, [$slug]) : array_diff($accesi, [$slug]);
        arg_riquadro_salva($accesi);
        flash('success', $azione === 'accendi' ? 'Collegamenti del gruppo aggiunti: la guida e i suoi approfondimenti ora si rimandano a vicenda in un riquadro in fondo all\'articolo.' : 'Riquadro del gruppo tolto.');
    } else {
        flash('error', 'Guida non trovata: ricarica la pagina.');
    }
    header('Location: seo-argomenti.php#guida-' . rawurlencode($slug), true, 303);
    exit;
}

$m = arg_mappa();
require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.arg-largo{max-width:1000px}
.arg-nota{font-size:.85rem;color:var(--text-muted);line-height:1.5;margin:.4rem 0 0}
.arg-tab{width:100%;border-collapse:collapse;font-size:.88rem;margin:.6rem 0}
.arg-tab th,.arg-tab td{text-align:left;padding:.4rem .5rem;border-bottom:1px solid var(--border);vertical-align:top;overflow-wrap:anywhere}
.arg-si{color:var(--successo-testo);font-weight:600}.arg-no{color:var(--errore-testo);font-weight:600}
.arg-testa{display:flex;flex-wrap:wrap;gap:.6rem 1rem;align-items:center;justify-content:space-between}
.arg-testa h3{margin:0}
</style>
<div class="arg-largo">
<section class="form-card">
  <h3>Come funziona</h3>
  <p class="arg-nota" style="margin-top:0">Una <b>guida</b> è un articolo lungo su un tema (nella scheda, Tipo: <b>Pillar</b>). Gli <b>approfondimenti</b> sono articoli su una parte di quel tema: nella loro scheda scegli la guida in <b>Fa parte della guida</b>. Quando la guida linka gli approfondimenti e ognuno torna alla guida, motori e AI capiscono che sul tema hai detto tanto, e chi legge trova il resto.</p>
</section>

<?php if (!$m['gruppi']): ?>
<section class="form-card" id="arg-vuoto">
  <h3>Ancora nessuna guida</h3>
  <p class="arg-nota" style="margin-top:0">Apri l'articolo più completo che hai su un tema e, nella scheda, imposta Tipo: Pillar. Poi negli articoli collegati scegli quella guida in "Fa parte della guida".</p>
</section>
<?php endif; ?>

<?php foreach ($m['gruppi'] as $slug => $g): ?>
<section class="form-card" id="guida-<?= h($slug) ?>">
  <div class="arg-testa">
    <h3><?= h($g['pillar']['titolo']) ?></h3>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="guida" value="<?= h($slug) ?>">
      <?php if ($g['acceso']): ?><input type="hidden" name="azione" value="spegni"><button class="btn btn-secondary btn-sm" type="submit">Togli il riquadro del gruppo</button>
      <?php elseif ($g['cluster']): ?><input type="hidden" name="azione" value="accendi"><button class="btn btn-primary btn-sm" type="submit">Aggiungi i collegamenti del gruppo</button><?php endif; ?>
    </form>
  </div>
  <p class="arg-nota"><a href="<?= h(SITO_URL . $g['pillar']['percorso']) ?>" target="_blank"><?= h($g['pillar']['percorso']) ?></a> &middot; <?= count($g['cluster']) ?> approfondiment<?= count($g['cluster']) === 1 ? 'o' : 'i' ?><?= $g['acceso'] ? ' &middot; <b>riquadro del gruppo acceso</b>' : '' ?></p>
  <?php if (!$g['cluster']): ?>
    <p class="arg-nota">Nessun articolo dice di far parte di questa guida.</p>
  <?php else: ?>
  <table class="arg-tab">
    <thead><tr><th>Approfondimento</th><th>La guida lo linka</th><th>Torna alla guida</th></tr></thead>
    <tbody>
    <?php foreach ($g['cluster'] as $v): $a = $v['articolo']; ?>
      <tr><td><a href="contenuto.php?tipo=articoli&amp;id=<?= (int)$a['riga']['id'] ?>"><?= h($a['titolo']) ?></a></td>
        <td><?= $v['da_pillar'] ? '<span class="arg-si">&#10003; sì</span>' : '<span class="arg-no">&#10007; no</span>' ?></td>
        <td><?= $v['verso_pillar'] ? '<span class="arg-si">&#10003; sì</span>' : '<span class="arg-no">&#10007; no</span>' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ($g['mancano']): ?><p class="arg-nota">Mancano collegamenti nel testo per <?= (int)$g['mancano'] ?> approfondiment<?= $g['mancano'] === 1 ? 'o' : 'i' ?>. Scrivili tu dove hanno senso, oppure premi <b>Aggiungi i collegamenti del gruppo</b>: in fondo a ogni articolo del gruppo esce un riquadro con la guida e gli altri approfondimenti (non negli articoli scritti in Markdown, che hanno già "Leggi anche").</p><?php endif; ?>
  <?php endif; ?>
</section>
<?php endforeach; ?>

<?php if ($m['orfani']): ?>
<section class="form-card" id="arg-orfani">
  <h3>Articoli con una guida che non c'è</h3>
  <p class="arg-nota" style="margin-top:0">Dicono di far parte di una guida che non esiste o non è pubblicata. Apri l'articolo e scegli un'altra guida, o "Nessuna".</p>
  <ul class="arg-nota">
  <?php foreach ($m['orfani'] as $o): ?><li><a href="contenuto.php?tipo=articoli&amp;id=<?= (int)$o['articolo']['riga']['id'] ?>"><?= h($o['articolo']['titolo']) ?></a> (guida «<?= h($o['ref']) ?>»)</li><?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
