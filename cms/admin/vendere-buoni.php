<?php
/**
 * Newsletter e form > Buoni regalo (3.0.0): le richieste che arrivano dal widget Buono regalo. Motore in includes/vendere-motore.php
 * (tabella vendere_buoni). Solo amministratore.
 *   Da pagare  le richieste: "Segna pagato e genera" crea il codice, la scadenza e manda l'email con il link al buono; "Annulla"
 *   Attivi     i buoni generati con ancora del valore; "Usa il buono" scala tutto o una parte (il resto resta sul buono)
 *   Usati      i buoni finiti
 * Il pagamento avviene fuori dal sito (bonifico, in negozio): qui non entrano mai dati di carte.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/vendere-motore.php';
require_admin();
$adminTitle = 'Buoni regalo';
$filtro = in_array($_GET['filtro'] ?? '', ['da_pagare', 'attivi', 'usati', 'tutti'], true) ? (string)$_GET['filtro'] : 'da_pagare';
$cerca = is_string($_GET['cerca'] ?? null) ? mb_substr(trim($_GET['cerca']), 0, 100) : '';
$torna = 'vendere-buoni.php?filtro=' . rawurlencode($filtro) . ($cerca !== '' ? '&cerca=' . rawurlencode($cerca) : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    $chi = (string)(current_user()['username'] ?? 'amministratore');
    $id = (int)($_POST['id'] ?? 0);
    try {
        switch ($azione) {
            case 'genera':
                $e = vv_buono_genera($id, $chi);
                $b = vv_buono($id);
                flash($e === '' ? 'success' : 'error', $e === '' ? 'Buono generato: codice ' . $b['codice'] . '. L\'email con il link è partita verso ' . $b['email'] . '.' : $e);
                break;
            case 'annulla':
                $e = vv_buono_annulla($id, $chi);
                flash($e === '' ? 'success' : 'error', $e === '' ? 'Richiesta annullata.' : $e);
                break;
            case 'email':
                $b = vv_buono($id);
                if (!$b || !$b['codice']) { flash('error', 'Questo buono non è ancora stato generato.'); break; }
                $ok = vv_buono_email($b);
                flash($ok ? 'success' : 'error', $ok ? 'Email rimandata a ' . $b['email'] . '.' : 'L\'email non è partita: controlla Impostazioni, Configurazione email.');
                break;
            case 'usa':
                $codice = (string)($_POST['codice'] ?? '');
                $tutto = !empty($_POST['tutto']);
                $x = str_replace([',', '€', ' '], ['.', '', ''], (string)($_POST['importo'] ?? ''));
                $cent = $tutto ? 0 : (preg_match('/^\d{1,6}(\.\d{1,2})?$/', $x) ? (int)round((float)$x * 100) : -1);
                if ($cent < 0 || (!$tutto && $cent === 0)) { flash('error', 'Scrivi quanto scalare (per esempio 25 oppure 12,50), oppure spunta "Tutto quello che resta".'); break; }
                [$e, $b] = vv_buono_usa($codice, $cent, $chi);
                flash($e === '' ? 'success' : 'error', $e === '' ? 'Fatto: sul buono ' . $b['codice'] . ' restano ' . vv_euro((int)$b['residuo_cent'] / 100) . '.' : $e);
                break;
            default:
                flash('error', 'Azione non riconosciuta.');
        }
    } catch (Throwable $e) {
        error_log('buoni regalo: ' . $e->getMessage());
        flash('error', 'Qualcosa non ha funzionato: riprova.');
    }
    header('Location: ' . $torna); exit;
}

$buoni = vv_buoni($filtro, $cerca);
$conti = ['da_pagare' => vv_buoni_conta('da_pagare'), 'attivi' => vv_buoni_conta('attivi'), 'usati' => vv_buoni_conta('usati')];
require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.vb-schede{display:flex;flex-wrap:wrap;gap:.4rem;margin:0 0 1rem}
.vb-schede a{padding:.45rem .9rem;border:1px solid var(--border);border-radius:999px;text-decoration:none;color:var(--text);font-size:.9rem}
.vb-schede a[aria-current]{background:var(--text);color:var(--surface);border-color:var(--text)}
.vb-sotto{font-size:.84rem;color:var(--text-muted);margin:0 0 .9rem;line-height:1.5}
.vb-codice{font-family:ui-monospace,monospace;font-weight:700;letter-spacing:.06em}
.vb-piccolo{display:block;font-size:.8rem;color:var(--text-muted)}
.vb-msg{max-width:28ch;overflow-wrap:anywhere;font-size:.85rem}
.vb-azioni{display:flex;flex-wrap:wrap;gap:.35rem}
.vb-azioni form{display:inline}
.vb-usa{display:grid;grid-template-columns:minmax(0,14rem) minmax(0,9rem) auto auto;gap:.6rem;align-items:end}
.vb-usa .form-group{margin:0}
.vb-cerca{display:flex;gap:.4rem;margin:0 0 1rem;max-width:30rem}
.vb-cerca input{flex:1;min-width:0;padding:.5rem .7rem;border:1px solid var(--bordo-campo,var(--border));border-radius:8px;min-height:40px}
.vb-usa label.vb-tutto{display:flex;gap:.4rem;align-items:center;font-size:.9rem;min-height:44px}
@media (max-width:760px){.vb-usa{grid-template-columns:minmax(0,1fr)}}
</style>

<div class="form-card" id="vb-usa">
  <h3>Usa un buono</h3>
  <p class="vb-sotto">Quando un cliente ti dà un buono, scrivi il codice e quanto scalare. Un buono si può usare anche in più volte: il resto rimane sul buono. Il pagamento dei buoni avviene fuori dal sito (bonifico, contanti, in negozio): il sito non prende mai dati di carte.</p>
  <form method="post" class="vb-usa"><?= csrf_field() ?><input type="hidden" name="azione" value="usa">
    <div class="form-group"><label for="vb-codice">Codice del buono</label><input type="text" id="vb-codice" name="codice" maxlength="20" placeholder="BR-XXXX-XXXX" autocomplete="off" required></div>
    <div class="form-group"><label for="vb-importo">Quanto scalare</label><input type="text" id="vb-importo" name="importo" inputmode="decimal" maxlength="12" placeholder="25"></div>
    <label class="vb-tutto"><input type="checkbox" name="tutto" value="1"> Tutto quello che resta</label>
    <button class="btn btn-primary" type="submit">Usa il buono</button>
  </form>
</div>

<div class="form-card">
  <h3>Le richieste e i buoni</h3>
  <nav class="vb-schede" aria-label="Filtra i buoni">
    <?php foreach (['da_pagare' => 'Da pagare', 'attivi' => 'Attivi', 'usati' => 'Usati', 'tutti' => 'Tutti'] as $k => $et): ?>
      <a href="vendere-buoni.php?filtro=<?= $k ?>"<?= $filtro === $k ? ' aria-current="page"' : '' ?>><?= h($et) ?><?= isset($conti[$k]) ? ' (' . $conti[$k] . ')' : '' ?></a>
    <?php endforeach; ?>
  </nav>
  <form method="get" class="vb-cerca"><input type="hidden" name="filtro" value="<?= h($filtro) ?>"><input type="search" id="vb-cerca" name="cerca" value="<?= h($cerca) ?>" placeholder="Codice, nome o email" maxlength="100" aria-label="Cerca un buono per codice, nome o email"><button class="btn btn-secondary btn-sm" type="submit">Cerca</button></form>
  <?php if (!$buoni): ?>
    <div class="empty-state"><?= $filtro === 'da_pagare' ? 'Nessuna richiesta da pagare. Le richieste arrivano dal widget <b>Buono regalo</b> (editor, gruppo Vendere) e anche in Invii dei form, sotto il form «Buoni regalo».' : 'Nessun buono qui.' ?></div>
  <?php else: ?>
  <table class="table">
    <thead><tr><th>Buono</th><th>Chi regala</th><th>Per</th><th>Valore</th><th>Stato</th><th>Azioni</th></tr></thead>
    <tbody>
    <?php foreach ($buoni as $b): $stato = vv_buono_stato($b); ?>
      <tr>
        <td><?= $b['codice'] ? '<span class="vb-codice">' . h($b['codice']) . '</span>' : '<span class="vb-piccolo">ancora senza codice</span>' ?><span class="vb-piccolo">richiesto il <?= h(date('d/m/Y H:i', strtotime($b['creato']))) ?></span><?= $b['scade'] ? '<span class="vb-piccolo">vale fino al ' . h(date('d/m/Y', strtotime($b['scade']))) . '</span>' : '' ?></td>
        <td><?= h($b['da_nome']) ?><span class="vb-piccolo"><?= h($b['email']) ?></span></td>
        <td><?= h($b['a_nome']) ?><?= trim((string)$b['messaggio']) !== '' ? '<span class="vb-piccolo vb-msg">«' . h(mb_substr((string)$b['messaggio'], 0, 160)) . '»</span>' : '' ?></td>
        <td><?= h(vv_euro((int)$b['importo_cent'] / 100)) ?><?= (int)$b['residuo_cent'] !== (int)$b['importo_cent'] ? '<span class="vb-piccolo">restano ' . h(vv_euro((int)$b['residuo_cent'] / 100)) . '</span>' : '' ?></td>
        <td><?= h($stato) ?></td>
        <td><div class="vb-azioni">
          <?php if ($b['stato'] === 'richiesto'): ?>
            <form method="post" data-conferma="Hai ricevuto il pagamento di <?= h(vv_euro((int)$b['importo_cent'] / 100)) ?> da <?= h($b['da_nome']) ?>? Il sito crea il codice e manda subito l'email con il buono a <?= h($b['email']) ?>." data-conferma-ok="Sì, genera il buono"><?= csrf_field() ?><input type="hidden" name="azione" value="genera"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn btn-primary btn-sm" type="submit">Segna pagato e genera</button></form>
            <form method="post" data-conferma="Vuoi annullare la richiesta di <?= h($b['da_nome']) ?>? Il buono non verrà creato." data-conferma-ok="Annulla la richiesta" data-conferma-pericolo><?= csrf_field() ?><input type="hidden" name="azione" value="annulla"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn btn-secondary btn-sm" type="submit">Annulla</button></form>
          <?php elseif ($b['codice']): ?>
            <a class="btn btn-secondary btn-sm" href="<?= h(vv_buono_url($b)) ?>" target="_blank">Apri il buono</a>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="email"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn btn-secondary btn-sm" type="submit">Rimanda l'email</button></form>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
