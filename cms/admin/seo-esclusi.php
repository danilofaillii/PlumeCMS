<?php
/**
 * SEO e AEO > Esclusi da Google (3.1.0 seo): i contenuti che chiedono ai motori di non indicizzarli (meta robots noindex),
 * per tipo e con il motivo, e il pulsante per tornare a "indicizza". La scelta resta della persona: "È voluto" fa tacere
 * l'avviso della dashboard finché l'elenco non cambia. Motore in includes/seo310-pannello.php. Solo per l'amministratore.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/seo.php';
require_once dirname(__DIR__) . '/includes/sito-seo.php';
require_once dirname(__DIR__) . '/includes/seo310-pannello.php';
require_admin();

$adminTitle = 'Esclusi da Google';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    try {
        if ($azione === 'indicizza') {
            flash('success', seo310_esclusi_indicizza((string)($_POST['cosa'] ?? ''), (string)($_POST['chiave'] ?? ''), (int)($_POST['id'] ?? 0)));
        } elseif ($azione === 'voluto') {
            seo310_esclusi_voluto(seo310_esclusi()['impronta']);
            flash('success', 'Va bene: la dashboard non ne parla più finché l\'elenco non cambia.');
        }
    } catch (InvalidArgumentException $e) { flash('error', $e->getMessage()); }
    header('Location: seo-esclusi.php', true, 303); exit;
}

$e = seo310_esclusi();
$perTipo = [];
foreach ($e['voci'] as $v) $perTipo[$v['tipo']][] = $v;
$voluto = !seo310_esclusi_da_avvisare($e) && $e['totale'] > 0;
$nomiRegola = ['auto' => 'automatica', 'index' => 'indicizza', 'noindex' => 'non indicizzare'];

require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.se-largo{max-width:1000px}
.se-nota{font-size:.85rem;color:var(--text-muted);line-height:1.5;margin:.4rem 0 0}
.se-numeri{display:flex;flex-wrap:wrap;gap:1rem 2.2rem;margin:.3rem 0 .4rem}
.se-numeri a{text-decoration:none;color:inherit}
.se-numeri b{display:block;font-size:1.7rem;line-height:1.15;color:var(--text)}
.se-numeri span{color:var(--text-muted);font-size:.88rem}
.se-tab{width:100%;border-collapse:collapse;font-size:.88rem;margin:.6rem 0}
.se-tab th,.se-tab td{text-align:left;padding:.4rem .5rem;border-bottom:1px solid var(--border);vertical-align:top;overflow-wrap:anywhere}
.se-azioni{display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;margin-top:.8rem}
.se-tab form{margin:0}
</style>
<div class="se-largo">
<section class="form-card" id="se-riepilogo">
  <h3>Riepilogo</h3>
  <?php if (!$e['totale']): ?>
  <p class="se-nota" style="margin-top:0" id="se-nessuno">Nessun contenuto chiede ai motori di non indicizzarlo: Google può mostrare tutte le pagine, gli articoli e le categorie con articoli.</p>
  <?php else: ?>
  <p class="se-nota" style="margin-top:0">Questi contenuti hanno "non indicizzare": Google non li mostra nei risultati. A volte è voluto (una pagina di ringraziamento, una prova), a volte è rimasto per sbaglio. Ogni riga dice perché e ha il pulsante per tornare a indicizzare.</p>
  <div class="se-numeri" id="se-numeri">
    <span><b id="se-totale"><?= (int)$e['totale'] ?></b><span>esclusi in tutto</span></span>
    <?php foreach ($e['per_tipo'] as $t => $n): ?><a href="#se-<?= h(sito_slug($t)) ?>"><b><?= (int)$n ?></b><span><?= h(mb_strtolower($t)) ?></span></a><?php endforeach; ?>
  </div>
  <form method="post" class="se-azioni"><?= csrf_field() ?><input type="hidden" name="azione" value="voluto">
    <button class="btn btn-secondary btn-sm" type="submit" id="se-voluto"<?= $voluto ? ' disabled' : '' ?>>È voluto: non avvisarmi più</button>
    <span class="hint"><?= $voluto ? 'Hai già detto che è voluto: la dashboard tace finché l\'elenco non cambia.' : 'La dashboard ne parla finché non lo dici, e di nuovo se l\'elenco cambia.' ?></span></form>
  <?php endif; ?>
</section>

<?php foreach ($perTipo as $t => $voci): ?>
<section class="form-card" id="se-<?= h(sito_slug($t)) ?>">
  <h3><?= h($t) ?> esclusi (<?= count($voci) ?>)</h3>
  <table class="se-tab"><thead><tr><th>Contenuto</th><th>Perché è escluso</th><th>Azione</th></tr></thead><tbody>
  <?php foreach ($voci as $v): [$cosa, $chiave, $id] = $v['azione']; ?><tr>
    <td><?= h($v['titolo']) ?> <span class="hint"><?= h($v['percorso']) ?></span></td>
    <td><?= h($v['motivo']) ?></td>
    <td><?php if ($cosa !== ''): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="indicizza"><input type="hidden" name="cosa" value="<?= h($cosa) ?>"><input type="hidden" name="chiave" value="<?= h($chiave) ?>"><input type="hidden" name="id" value="<?= (int)$id ?>">
      <button class="btn btn-secondary btn-sm" type="submit"<?= $cosa === 'regola' ? ' data-conferma="La regola vale per tutti i contenuti di questo tipo: tornano tutti indicizzabili. Va bene?"' : '' ?>><?= $cosa === 'regola' ? 'Indicizza tutto il tipo' : 'Torna a indicizzare' ?></button></form>
    <?php else: ?><span class="hint">Lo decide un modulo del sito.</span><?php endif; ?></td>
  </tr><?php endforeach; ?>
  </tbody></table>
</section>
<?php endforeach; ?>

<section class="form-card" id="se-regole">
  <h3>Esclusi di proposito</h3>
  <p class="se-nota" style="margin-top:0">Queste pagine sono fuori da Google di partenza perché ripetono contenuti che ci sono già. Non entrano nel conto qui sopra; le regole si cambiano in <a href="seo.php?scheda=globale">Globale SEO</a>.</p>
  <ul class="se-nota"><?php foreach ($e['regole'] as $r): ?><li><?= h($r['nome']) ?>: regola <?= h($nomiRegola[$r['valore']] ?? $r['valore']) ?></li><?php endforeach; ?></ul>
</section>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
