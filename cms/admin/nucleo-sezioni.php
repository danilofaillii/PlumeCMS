<?php
/**
 * 3.0.0 (nucleo): Editor > Sezioni globali e Editor > Disegni delle schede. Solo amministratore.
 *   nucleo-sezioni.php?tipo=globale   le sezioni globali: dove sono usate, Modifica, Stacca da tutte le pagine, Elimina
 *   nucleo-sezioni.php?tipo=scheda    i disegni delle schede per i widget elenco: Nuovo, Modifica, Elimina
 * I modelli sono quelli di includes/modelli.php (tipo "globale" e "scheda"); il disegno si fa nell'editor visuale.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/modelli.php';
require_once dirname(__DIR__) . '/includes/editor-controlli.php';
require_once dirname(__DIR__) . '/includes/editor.php';
require_admin();
modelli_installa();

$tipo = ($_GET['tipo'] ?? $_POST['tipo'] ?? 'globale') === 'scheda' ? 'scheda' : 'globale';
$adminTitle = $tipo === 'globale' ? 'Sezioni globali' : 'Disegni delle schede';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    try {
        $azione = (string)($_POST['azione'] ?? '');
        if ($azione === 'crea') {
            $nome = trim((string)($_POST['nome'] ?? ''));
            $albero = $tipo === 'scheda' ? nucleo_schede_albero_partenza() : null;
            $nuovo = modelli_crea($tipo, $nome !== '' ? $nome : ($tipo === 'scheda' ? 'Scheda nuova' : 'Sezione globale nuova'), $albero);
            header('Location: editor.php?tipo=modelli&id=' . $nuovo);
            exit;
        }
        // Da qui si toccano solo i modelli di questo tipo: un id di un header o di un popup si rifiuta, anche scritto a mano.
        $m = $id > 0 ? modelli_leggi($id) : null;
        if (!$m || ($m['tipo'] ?? '') !== $tipo || !empty($m['cestino'])) throw new RuntimeException('Non trovato.');
        if ($azione === 'rinomina') {
            modelli_rinomina($id, (string)($_POST['nome'] ?? ''));
            flash('success', 'Nome cambiato.');
        } elseif ($azione === 'stacca' && $tipo === 'globale') {
            $n = nucleo_globali_stacca_ovunque($id);
            flash('success', $n ? 'Staccata da ' . $n . ($n === 1 ? ' contenuto' : ' contenuti') . ': ora ognuno ha la sua copia, che si cambia dalla sua pagina.' : 'Non era usata da nessuna parte.');
        } elseif ($azione === 'elimina') {
            modelli_cestina($id);
            flash('success', $tipo === 'globale' ? 'Sezione globale eliminata: le pagine che la usavano non la mostrano più.' : 'Disegno eliminato: gli elenchi che lo usavano tornano alla scheda di sempre.');
        }
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    header('Location: nucleo-sezioni.php?tipo=' . $tipo);
    exit;
}

$tutti = array_values(array_filter(modelli_tutti(), fn($m) => $m['tipo'] === $tipo && !$m['cestino']));
$conteggi = ['globale' => 0, 'scheda' => 0];
foreach (modelli_tutti() as $m) if (isset($conteggi[$m['tipo']]) && !$m['cestino']) $conteggi[$m['tipo']]++;
$dove = [];
foreach ($tutti as $m) $dove[(int)$m['id']] = $tipo === 'globale' ? nucleo_globali_dove((int)$m['id']) : nucleo_schede_dove((int)$m['id']);
$etichetteTipo = ['pagine' => 'Pagina', 'articoli' => 'Articolo', 'modelli' => 'Modello'];
require_once __DIR__ . '/includes/admin-header.php';
?>
<link rel="stylesheet" href="<?= pannello_file('assets/css/contenuti.css') ?>">
<style>
.wn-schede{display:flex;gap:.25rem;border-bottom:1px solid var(--border);margin-bottom:1rem;flex-wrap:wrap}
.wn-schede a{padding:.6rem 1rem;text-decoration:none;color:var(--text-muted);border-bottom:2px solid transparent;font-weight:600}
.wn-schede a.attiva,.wn-schede a[aria-current]{color:var(--text);border-bottom-color:var(--coral)}
.wn-dove{margin:0;padding:0;list-style:none;font-size:.88rem}
.wn-dove li{margin:.1rem 0}
.wn-azioni{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center}
.wn-azioni form{display:inline}
.wn-input{padding:.5rem .75rem;border:1px solid var(--border);border-radius:8px;font:inherit;font-size:.9rem;min-height:2.3rem;max-width:100%}
</style>

<nav class="wn-schede" aria-label="Sezioni e schede">
  <a href="nucleo-sezioni.php?tipo=globale"<?= $tipo === 'globale' ? ' class="attiva" aria-current="page"' : '' ?>>Sezioni globali (<?= $conteggi['globale'] ?>)</a>
  <a href="nucleo-sezioni.php?tipo=scheda"<?= $tipo === 'scheda' ? ' class="attiva" aria-current="page"' : '' ?>>Disegni delle schede (<?= $conteggi['scheda'] ?>)</a>
</nav>

<div class="ct-testa">
  <p style="color:var(--text-muted);font-size:.88rem;margin:0;max-width:720px">
  <?php if ($tipo === 'globale'): ?>
    Una sezione globale è la stessa in tutte le pagine che la usano: la modifichi una volta e cambia dappertutto. Si crea dall'editor:
    seleziona una sezione, scheda <b>Avanzate</b>, <b>Salva come sezione globale</b>.
  <?php else: ?>
    Un disegno della scheda decide come esce ogni voce di un elenco (Ultimi articoli, Griglia di articoli, Prodotti della Vetrina, Eventi):
    lo costruisci con l'editor usando i campi della voce (titolo, immagine, riassunto, data...), poi lo scegli nel widget, campo <b>Disegno della scheda</b>.
  <?php endif; ?>
  </p>
  <form method="post" style="display:flex;gap:.4rem;align-items:center;flex-wrap:wrap">
    <?= csrf_field() ?><input type="hidden" name="azione" value="crea"><input type="hidden" name="tipo" value="<?= $tipo ?>">
    <label for="wn-nome-nuovo" class="sr-solo">Nome</label>
    <input type="text" id="wn-nome-nuovo" name="nome" class="wn-input" maxlength="150" placeholder="<?= $tipo === 'globale' ? 'Nome della sezione' : 'Nome del disegno' ?>" style="min-width:200px">
    <button type="submit" class="btn btn-primary">+ <?= $tipo === 'globale' ? 'Nuova sezione globale' : 'Nuovo disegno' ?></button>
  </form>
</div>

<div class="admin-table-wrap ct-tabella">
  <table data-schede>
    <thead><tr><th>Nome</th><th>Stato</th><th>Dove è usata</th><th>Azioni</th></tr></thead>
    <tbody>
    <?php if (!$tutti): ?><tr><td colspan="4"><div class="empty-state"><p><?= $tipo === 'globale' ? 'Nessuna sezione globale ancora. Creane una qui sopra, oppure dall\'editor: seleziona una sezione, scheda Avanzate, Salva come sezione globale.' : 'Nessun disegno della scheda ancora. Creane uno qui sopra, poi sceglilo in un elenco (Ultimi articoli, Griglia di articoli, i prodotti della Vetrina, gli eventi) nel campo Disegno della scheda.' ?></p></div></td></tr><?php endif; ?>
    <?php foreach ($tutti as $m): $u = $dove[(int)$m['id']] ?? []; ?>
      <tr class="ct-riga">
        <td data-etichetta="Nome"><strong><?= h($m['nome']) ?></strong></td>
        <td data-etichetta="Stato"><?= $m['status'] === 'published' ? 'Pubblicata' : 'Bozza' ?><?= !empty($m['con_bozza']) && $m['status'] === 'published' ? ' (con modifiche non pubblicate)' : '' ?></td>
        <td data-etichetta="Dove è usata">
          <?php if (!$u): ?><span style="color:var(--text-muted)">Da nessuna parte</span>
          <?php else: ?><ul class="wn-dove"><?php foreach (array_slice($u, 0, 12) as $x): ?><li><?= h($etichetteTipo[$x['tipo']] ?? $x['tipo']) ?>: <a href="editor.php?tipo=<?= h($x['tipo']) ?>&amp;id=<?= (int)$x['id'] ?>"><?= h($x['titolo']) ?></a></li><?php endforeach; ?><?php if (count($u) > 12): ?><li>e altre <?= count($u) - 12 ?></li><?php endif; ?></ul><?php endif; ?>
        </td>
        <td data-etichetta="Azioni"><div class="wn-azioni">
          <a class="btn btn-primary btn-sm" href="editor.php?tipo=modelli&amp;id=<?= (int)$m['id'] ?>">Modifica</a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="tipo" value="<?= $tipo ?>"><input type="hidden" name="azione" value="rinomina"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <label class="sr-solo" for="wn-n<?= (int)$m['id'] ?>">Nuovo nome</label><input id="wn-n<?= (int)$m['id'] ?>" type="text" name="nome" class="wn-input" value="<?= h($m['nome']) ?>" maxlength="150" style="width:11rem"> <button type="submit" class="btn btn-secondary btn-sm">Rinomina</button></form>
          <?php if ($tipo === 'globale' && $u): ?>
          <form method="post" data-conferma="Ogni pagina che la usa riceve una copia sua della sezione: da adesso cambiarla qui non cambia più quelle pagine. Continuo?"><?= csrf_field() ?><input type="hidden" name="tipo" value="globale"><input type="hidden" name="azione" value="stacca"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button type="submit" class="btn btn-secondary btn-sm">Stacca da tutte le pagine</button></form>
          <?php endif; ?>
          <form method="post" data-conferma="<?= h($u ? ($tipo === 'globale' ? 'Questa sezione è usata in ' . count($u) . (count($u) === 1 ? ' contenuto' : ' contenuti') . ': dopo l\'eliminazione lì non esce più niente al suo posto. Se vuoi tenerla in quelle pagine, prima usa Stacca. Elimino?' : 'Questo disegno è usato in ' . count($u) . (count($u) === 1 ? ' elenco' : ' elenchi') . ': torneranno alla scheda di sempre. Elimino?') : 'Eliminare? Non è usata da nessuna parte.') ?>"><?= csrf_field() ?><input type="hidden" name="tipo" value="<?= $tipo ?>"><input type="hidden" name="azione" value="elimina"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button type="submit" class="btn btn-sm btn-pericolo">Elimina</button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
