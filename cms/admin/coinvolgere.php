<?php
/**
 * Sondaggi e idee (3.0.0): i risultati dei widget per coinvolgere. Motore in includes/coinvolgere-motore.php. Solo amministratore.
 *   Idee       le idee proposte dal widget Idee votate: le nuove escono sul sito solo dopo "Approva"; stato, risposta pubblica, elimina
 *   Sondaggi   i risultati del widget Sondaggio rapido, con il CSV e "Azzera i voti"
 *   Link       i clic sui pulsanti del widget Raccolta link (conteggio anonimo, per giorno)
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/coinvolgere-motore.php';
require_admin();
$adminTitle = 'Sondaggi e idee';
$scheda = in_array($_GET['scheda'] ?? '', ['idee', 'sondaggi', 'link'], true) ? (string)$_GET['scheda'] : 'idee';
$filtro = isset(WC_STATI_IDEA[$_GET['stato'] ?? '']) ? (string)$_GET['stato'] : '';
$giorni = in_array((int)($_GET['giorni'] ?? 30), [7, 30, 90, 365], true) ? (int)($_GET['giorni'] ?? 30) : 30;
$torna = 'coinvolgere.php?scheda=' . $scheda . ($filtro !== '' ? '&stato=' . $filtro : '');

// Il CSV di un sondaggio: risposta, voti, percentuale. Il ; come separatore (lo apre il foglio di calcolo in italiano).
if (($_GET['csv'] ?? '') !== '') {
    $k = wc_chiave($_GET['csv']);
    foreach (wc_sondaggi() as $s) {
        if ($s['chiave'] !== $k) continue;
        $tot = array_sum($s['voti']);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="sondaggio-' . $k . '.csv"');
        header('Cache-Control: no-store');
        $cella = function (string $x): string { $x = preg_match('/^[=+\-@\t\r]/', $x) ? "'" . $x : $x; return '"' . str_replace('"', '""', $x) . '"'; };
        echo "\xEF\xBB\xBF" . $cella('Domanda') . ';' . $cella((string)$s['domanda']) . "\r\n" . $cella('Risposta') . ';' . $cella('Voti') . ';' . $cella('Percentuale') . "\r\n";
        foreach ($s['elenco'] as $i => $r) echo $cella($r) . ';' . (int)($s['voti'][$i] ?? 0) . ';' . ($tot ? round(($s['voti'][$i] ?? 0) * 100 / $tot, 1) : 0) . "\r\n";
        echo $cella('Totale') . ';' . $tot . ";100\r\n";
        exit;
    }
    http_response_code(404); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    try {
        switch ($azione) {
            case 'approva':
                $ok = wc_idea_stato($id, 'valutazione');
                flash($ok ? 'success' : 'error', $ok ? 'Idea approvata: adesso si vede sul sito, "In valutazione".' : 'Idea non trovata.');
                break;
            case 'stato':
                $st = (string)($_POST['stato'] ?? '');
                $risp = is_string($_POST['risposta'] ?? null) ? $_POST['risposta'] : '';
                if (!isset(WC_STATI_IDEA[$st])) { flash('error', 'Stato non valido.'); break; }
                wc_idea_stato($id, $st, $risp);
                flash('success', 'Idea aggiornata: ' . WC_STATI_IDEA[$st] . '.');
                break;
            case 'elimina':
                wc_idea_elimina($id);
                flash('success', 'Idea eliminata.');
                break;
            case 'azzera':
                $k = wc_chiave($_POST['chiave'] ?? '');
                if ($k !== '') db()->prepare('DELETE FROM ' . tbl('wc_sondaggi_voti') . ' WHERE chiave = ?')->execute([$k]);
                flash('success', 'Voti azzerati. Chi aveva già votato oggi da quel dispositivo deve aspettare domani per votare di nuovo.');
                break;
            default:
                flash('error', 'Azione non riconosciuta.');
        }
    } catch (Throwable $e) {
        error_log('sondaggi e idee: ' . $e->getMessage());
        flash('error', 'Qualcosa non ha funzionato: riprova.');
    }
    header('Location: ' . $torna); exit;
}

$idee = $scheda === 'idee' ? wc_idee_tutte($filtro) : [];
$sondaggi = $scheda === 'sondaggi' ? wc_sondaggi() : [];
$raccolte = $scheda === 'link' ? wc_raccolte($giorni) : [];
$daApprovare = count(wc_idee_tutte('attesa'));
require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.wca-schede,.wca-filtri{display:flex;flex-wrap:wrap;gap:.4rem;margin:0 0 1rem}
.wca-schede a,.wca-filtri a{padding:.45rem .9rem;border:1px solid var(--border);border-radius:999px;text-decoration:none;color:var(--text);font-size:.9rem}
.wca-schede a[aria-current],.wca-filtri a[aria-current]{background:var(--text);color:var(--surface);border-color:var(--text)}
.wca-sotto{font-size:.84rem;color:var(--text-muted);margin:0 0 .9rem;line-height:1.5}
.wca-piccolo{display:block;font-size:.8rem;color:var(--text-muted)}
.wca-testo{max-width:46ch;overflow-wrap:anywhere}
.wca-azioni{display:flex;flex-wrap:wrap;gap:.35rem;align-items:flex-start}
.wca-azioni form{display:inline}
.wca-stato{display:grid;grid-template-columns:minmax(0,10rem) minmax(0,1fr) auto;gap:.5rem;align-items:end;margin-top:.5rem}
.wca-stato .form-group{margin:0}
.wca-stato textarea{min-height:40px}
.wca-barra{height:10px;border-radius:999px;background:var(--border);overflow:hidden;min-width:120px}
.wca-barra span{display:block;height:100%;background:var(--accent,var(--text))}
.wca-sond{border:1px solid var(--border);border-radius:12px;padding:1rem;margin:0 0 1rem}
.wca-sond h4{margin:0 0 .3rem}
.wca-risp{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,10rem) 6rem;gap:.4rem .8rem;align-items:center;margin:.6rem 0}
@media (max-width:760px){.wca-stato,.wca-risp{grid-template-columns:minmax(0,1fr)}}
</style>

<nav class="wca-schede" aria-label="Sezioni">
  <a href="coinvolgere.php?scheda=idee"<?= $scheda === 'idee' ? ' aria-current="page"' : '' ?>>Idee<?= $daApprovare ? ' (' . $daApprovare . ' da approvare)' : '' ?></a>
  <a href="coinvolgere.php?scheda=sondaggi"<?= $scheda === 'sondaggi' ? ' aria-current="page"' : '' ?>>Sondaggi</a>
  <a href="coinvolgere.php?scheda=link"<?= $scheda === 'link' ? ' aria-current="page"' : '' ?>>Raccolta link</a>
</nav>

<?php if ($scheda === 'idee'): ?>
<div class="form-card">
  <h3>Le idee proposte</h3>
  <p class="wca-sotto">Arrivano dal widget <b>Idee votate</b> (editor, gruppo Coinvolgere). Un'idea nuova non si vede sul sito finché non la approvi. La risposta che scrivi qui esce sotto l'idea, sul sito. L'email (quando c'è) serve solo a rispondere a chi l'ha proposta: non si vede sul sito.</p>
  <nav class="wca-filtri" aria-label="Filtra le idee">
    <a href="coinvolgere.php?scheda=idee"<?= $filtro === '' ? ' aria-current="page"' : '' ?>>Tutte</a>
    <?php foreach (WC_STATI_IDEA as $k => $et): ?><a href="coinvolgere.php?scheda=idee&amp;stato=<?= $k ?>"<?= $filtro === $k ? ' aria-current="page"' : '' ?>><?= h($et) ?></a><?php endforeach; ?>
  </nav>
  <?php if (!$idee): ?>
    <div class="empty-state">Nessuna idea qui. Metti il widget <b>Idee votate</b> in una pagina: le proposte arrivano in questo elenco.</div>
  <?php else: ?>
  <table class="table">
    <thead><tr><th>Idea</th><th>Voti</th><th>Stato</th><th>Azioni</th></tr></thead>
    <tbody>
    <?php foreach ($idee as $x): ?>
      <tr>
        <td class="wca-testo"><b><?= h($x['titolo']) ?></b><?= $x['testo'] !== '' ? '<span class="wca-piccolo">' . nl2br(h($x['testo']), false) . '</span>' : '' ?>
          <span class="wca-piccolo">proposta il <?= h(date('d/m/Y H:i', strtotime($x['creato']))) ?> nella pagina <?= h($x['pagina']) ?><?= $x['email'] !== '' ? ', email ' . h($x['email']) . ($x['consenso'] ? ' (consenso dato)' : '') : '' ?></span></td>
        <td><?= (int)$x['voti'] ?></td>
        <td><?= h(WC_STATI_IDEA[$x['stato']] ?? $x['stato']) ?></td>
        <td>
          <div class="wca-azioni">
            <?php if ($x['stato'] === 'attesa'): ?>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="approva"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="btn btn-primary btn-sm" type="submit">Approva</button></form>
            <?php endif; ?>
            <form method="post" data-conferma="Vuoi eliminare l'idea «<?= h($x['titolo']) ?>»? Non si può tornare indietro." data-conferma-ok="Elimina" data-conferma-pericolo><?= csrf_field() ?><input type="hidden" name="azione" value="elimina"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="btn btn-secondary btn-sm" type="submit">Elimina</button></form>
          </div>
          <form method="post" class="wca-stato"><?= csrf_field() ?><input type="hidden" name="azione" value="stato"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
            <div class="form-group"><label for="wca-s-<?= (int)$x['id'] ?>">Stato</label><select id="wca-s-<?= (int)$x['id'] ?>" name="stato"><?php foreach (WC_STATI_IDEA as $k => $et): ?><option value="<?= $k ?>"<?= $x['stato'] === $k ? ' selected' : '' ?>><?= h($et) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label for="wca-r-<?= (int)$x['id'] ?>">Risposta sul sito</label><textarea id="wca-r-<?= (int)$x['id'] ?>" name="risposta" rows="1" maxlength="400"><?= h($x['risposta']) ?></textarea></div>
            <button class="btn btn-secondary btn-sm" type="submit">Salva</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<?php elseif ($scheda === 'sondaggi'): ?>
<div class="form-card">
  <h3>I sondaggi</h3>
  <p class="wca-sotto">Ogni widget <b>Sondaggio rapido</b> compare qui dal primo voto. Un voto al giorno per dispositivo, riconosciuto con un'impronta che cambia ogni giorno (come le Statistiche): niente cookie, niente dati delle persone. Non è un sondaggio certificato: serve a farsi un'idea.</p>
  <?php if (!$sondaggi): ?>
    <div class="empty-state">Ancora nessun voto. Metti il widget <b>Sondaggio rapido</b> in una pagina (editor, gruppo Coinvolgere).</div>
  <?php endif; ?>
  <?php foreach ($sondaggi as $s): $tot = array_sum($s['voti']); ?>
    <section class="wca-sond">
      <h4><?= h($s['domanda']) ?></h4>
      <span class="wca-piccolo">Pagina <?= h($s['pagina']) ?>, <?= $tot ?> <?= $tot === 1 ? 'voto' : 'voti' ?><?= $s['chiude'] ? ', chiude il ' . h(date('d/m/Y H:i', strtotime($s['chiude']))) : '' ?></span>
      <?php foreach ($s['elenco'] as $i => $r): $n = (int)($s['voti'][$i] ?? 0); $pc = $tot ? round($n * 100 / $tot) : 0; ?>
        <div class="wca-risp"><span><?= h($r) ?></span><span class="wca-barra" aria-hidden="true"><span style="width:<?= (int)$pc ?>%"></span></span><span><?= $n ?> (<?= (int)$pc ?>%)</span></div>
      <?php endforeach; ?>
      <div class="wca-azioni">
        <a class="btn btn-secondary btn-sm" href="coinvolgere.php?scheda=sondaggi&amp;csv=<?= h($s['chiave']) ?>">Scarica il CSV</a>
        <form method="post" data-conferma="Vuoi azzerare i voti di «<?= h($s['domanda']) ?>»? Non si può tornare indietro." data-conferma-ok="Azzera i voti" data-conferma-pericolo><?= csrf_field() ?><input type="hidden" name="azione" value="azzera"><input type="hidden" name="chiave" value="<?= h($s['chiave']) ?>"><button class="btn btn-secondary btn-sm" type="submit">Azzera i voti</button></form>
      </div>
    </section>
  <?php endforeach; ?>
</div>

<?php else: ?>
<div class="form-card">
  <h3>I clic della Raccolta link</h3>
  <p class="wca-sotto">Quante volte è stato cliccato ogni pulsante del widget <b>Raccolta link</b> (con "Conta i clic" acceso). Solo il numero: niente cookie, niente indirizzi, niente dati di chi clicca.</p>
  <nav class="wca-filtri" aria-label="Periodo">
    <?php foreach ([7 => 'Ultimi 7 giorni', 30 => 'Ultimi 30 giorni', 90 => 'Ultimi 90 giorni', 365 => 'Ultimo anno'] as $g => $et): ?><a href="coinvolgere.php?scheda=link&amp;giorni=<?= $g ?>"<?= $giorni === $g ? ' aria-current="page"' : '' ?>><?= h($et) ?></a><?php endforeach; ?>
  </nav>
  <?php if (!$raccolte): ?>
    <div class="empty-state">Ancora nessun clic contato.</div>
  <?php endif; ?>
  <?php foreach ($raccolte as $r): $tot = array_sum($r['clic']); $max = max(1, max($r['clic'] ?: [0])); ?>
    <section class="wca-sond">
      <h4><?= h($r['nome'] !== '' ? $r['nome'] : 'Raccolta link') ?></h4>
      <span class="wca-piccolo">Pagina <?= h($r['pagina']) ?>, <?= $tot ?> clic nel periodo</span>
      <?php foreach ($r['elenco'] as $i => $nome): $n = (int)($r['clic'][$i] ?? 0); ?>
        <div class="wca-risp"><span><?= h(is_string($nome) ? $nome : '') ?></span><span class="wca-barra" aria-hidden="true"><span style="width:<?= (int)round($n * 100 / $max) ?>%"></span></span><span><?= $n ?> clic</span></div>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
