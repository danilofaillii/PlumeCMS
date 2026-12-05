<?php
/**
 * 3.0.0 (nucleo): Editor > Prove A/B. L'elenco delle prove e, con ?prova=N, i numeri delle due varianti, il verdetto in parole e
 * "Tieni la A" / "Tieni la B" (chiude la prova: nella pagina resta solo quella scelta). Solo amministratore. Motore: includes/nucleo-ab.php.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/editor-controlli.php';
require_once dirname(__DIR__) . '/includes/editor.php';
require_once dirname(__DIR__) . '/includes/nucleo-ab.php';
require_admin();
nucleo_ab_installa();
$adminTitle = 'Prove A/B';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    try {
        $tieni = (string)($_POST['tieni'] ?? '');
        $trovato = nucleo_ab_chiudi($id, $tieni);
        flash('success', 'Prova chiusa: da adesso tutti vedono la variante ' . strtoupper($tieni) . '.' . ($trovato ? ' La pagina è già a posto.' : ' Il contenuto della prova non c\'è più.'));
    } catch (Throwable $e) { flash('error', $e->getMessage()); }
    header('Location: nucleo-ab.php?prova=' . $id);
    exit;
}

$prove = db()->query('SELECT * FROM ' . tbl('wn_ab_prove') . ' ORDER BY stato = \'aperta\' DESC, id DESC LIMIT 200')->fetchAll();
$scelta = (int)($_GET['prova'] ?? 0);
$p = $scelta ? nucleo_ab_prova($scelta) : null;
$statistiche = nucleo_ab_statistiche();
$titoloContenuto = function (array $p): array {
    $tab = ['pagine' => 'pages', 'articoli' => 'articles'][$p['tipo']] ?? '';
    if ($tab === '') return ['', ''];
    try { $st = db()->prepare('SELECT title FROM ' . tbl($tab) . ' WHERE id = ?'); $st->execute([(int)$p['oggetto_id']]); $t = (string)$st->fetchColumn(); } catch (Throwable $e) { $t = ''; }
    return [$t, 'editor.php?tipo=' . $p['tipo'] . '&id=' . (int)$p['oggetto_id']];
};
require_once __DIR__ . '/includes/admin-header.php';
?>
<link rel="stylesheet" href="<?= pannello_file('assets/css/contenuti.css') ?>">
<style>
.wn-ab-griglia{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem;margin:1rem 0}
@media (max-width:640px){.wn-ab-griglia{grid-template-columns:minmax(0,1fr)}}
.wn-ab-var{border:1px solid var(--border);border-radius:12px;padding:1rem;background:var(--surface)}
.wn-ab-var.vince{border-color:var(--coral);box-shadow:0 0 0 2px var(--coral) inset}
.wn-ab-var h2{margin:0 0 .5rem;font-size:1.1rem}
.wn-ab-var dl{display:grid;grid-template-columns:1fr auto;gap:.3rem .8rem;margin:0}
.wn-ab-var dt{color:var(--text-muted)}
.wn-ab-var dd{margin:0;font-weight:600;text-align:right}
.wn-ab-verdetto{border-left:4px solid var(--coral);padding:.8rem 1rem;background:var(--surface);border-radius:8px;max-width:760px}
.wn-ab-azioni{display:flex;gap:.6rem;flex-wrap:wrap;margin-top:1rem}
</style>

<?php if ($p): [$tc, $link] = $titoloContenuto($p); $n = nucleo_ab_numeri((int)$p['id']); $v = nucleo_ab_verdetto($n); ?>
  <p><a href="nucleo-ab.php">&lsaquo; Tutte le prove</a></p>
  <h2 style="margin:.4rem 0"><?= h($p['nome']) ?></h2>
  <p style="color:var(--text-muted);margin:0 0 .8rem"><?= $p['stato'] === 'aperta' ? 'In corso dal ' . h(date('d/m/Y', strtotime((string)$p['creata']))) : 'Chiusa il ' . h(date('d/m/Y', strtotime((string)$p['chiusa']))) . ': tenuta la variante ' . h(strtoupper((string)$p['vincitore'])) ?>
    <?php if ($tc !== ''): ?> &middot; nella pagina <a href="<?= h($link) ?>"><?= h($tc) ?></a><?php endif; ?></p>
  <?php if (!$statistiche): ?><p class="flash flash-info" style="max-width:760px">Le Statistiche sono spente: si contano solo le visite e i moduli mandati, non le chiamate, le email e WhatsApp. Per contarli accendi l'addon Statistiche in Impostazioni &gt; Addon.</p><?php endif; ?>
  <div class="wn-ab-verdetto" role="status"><strong>Com'è andata:</strong> <?= h($v['testo']) ?></div>
  <div class="wn-ab-griglia">
  <?php foreach (['a', 'b'] as $k): ?>
    <section class="wn-ab-var<?= $v['vince'] === $k ? ' vince' : '' ?>" aria-label="Variante <?= strtoupper($k) ?>">
      <h2>Variante <?= strtoupper($k) ?><?= $v['vince'] === $k ? ' (va meglio)' : '' ?></h2>
      <dl>
        <?php foreach (NUCLEO_AB_TIPI as $t => $nome): if (!$statistiche && in_array($t, ['telefono', 'email', 'whatsapp'], true)) continue; ?>
          <dt><?= h($nome) ?></dt><dd><?= (int)$n[$k][$t] ?></dd>
        <?php endforeach; ?>
        <dt>Contatti ogni 100 visite</dt><dd><?= number_format(($k === 'a' ? $v['tassi'][0] : $v['tassi'][1]) * 100, 1, ',', '') ?></dd>
      </dl>
    </section>
  <?php endforeach; ?>
  </div>
  <p style="color:var(--text-muted);font-size:.88rem;max-width:760px">Ogni persona conta una volta al giorno per variante. Un contatto (un modulo, una chiamata, un'email, WhatsApp) vale per la variante che quella persona ha visto quel giorno. Non si salva niente che riconduca a una persona: dal giorno dopo restano solo i totali.</p>
  <?php if ($p['stato'] === 'aperta'): ?>
    <div class="wn-ab-azioni">
      <?php foreach (['a', 'b'] as $k): ?>
      <form method="post" data-conferma="Chiudo la prova e tengo la variante <?= strtoupper($k) ?>: l'altra sparisce dalla pagina e da adesso tutti vedono la <?= strtoupper($k) ?>. Continuo?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="tieni" value="<?= $k ?>"><button type="submit" class="btn <?= $v['vince'] === $k ? 'btn-primary' : 'btn-secondary' ?>">Tieni la <?= strtoupper($k) ?></button></form>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php else: ?>
  <p style="color:var(--text-muted);font-size:.9rem;max-width:760px">Una prova A/B mostra a metà dei visitatori una versione di una sezione (A) e all'altra metà un'altra (B), e conta chi poi chiama, scrive o manda un modulo. Si crea dall'editor: seleziona una sezione, scheda <b>Avanzate</b>, <b>Crea la variante B</b>.</p>
  <div class="admin-table-wrap ct-tabella">
    <table data-schede>
      <thead><tr><th>Prova</th><th>Stato</th><th>Visite A / B</th><th></th></tr></thead>
      <tbody>
      <?php if (!$prove): ?><tr><td colspan="4"><div class="empty-state"><p>Nessuna prova A/B ancora. Si crea dall'editor: seleziona una sezione, scheda Avanzate, Crea la variante B, poi pubblica la pagina.</p></div></td></tr><?php endif; ?>
      <?php foreach ($prove as $r): $n = nucleo_ab_numeri((int)$r['id']); ?>
        <tr class="ct-riga">
          <td data-etichetta="Prova"><strong><?= h($r['nome']) ?></strong></td>
          <td data-etichetta="Stato"><?= $r['stato'] === 'aperta' ? 'In corso' : 'Chiusa: tenuta la ' . h(strtoupper((string)$r['vincitore'])) ?></td>
          <td data-etichetta="Visite A / B"><?= (int)$n['a']['vista'] ?> / <?= (int)$n['b']['vista'] ?></td>
          <td><a class="btn btn-secondary btn-sm" href="nucleo-ab.php?prova=<?= (int)$r['id'] ?>">Vedi i risultati</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
