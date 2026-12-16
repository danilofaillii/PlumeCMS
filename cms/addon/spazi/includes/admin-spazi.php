<?php
/**
 * Pannello, Spazi dei professionisti (addon spazi, 3.13.0): gli spazi con il loro stato, i contatti, le email del mese e l'ultimo
 * accesso; Chiudi e Riapri; i limiti (del sito e, dalla 3.14.0, di ogni spazio); il registro degli invii del mese (3.14.0); i
 * modelli e le automazioni del sito condivisi con gli spazi. Solo amministratore.
 * I contatti, le email e le automazioni di uno spazio non si aprono da qui: sono del professionista.
 */
require_once __DIR__ . '/spazi.php';
require_once cms_radice() . '/includes/newsletter.php';
require_once cms_radice() . '/includes/newsletter-design.php';
require_once cms_radice() . '/includes/newsletter-flussi.php';
spazi_schema_3140();
nl_prop_schema();
nd_schema();
newsletter_flussi_schema();
$qui = 'addon-pagina.php?a=spazi&p=spazi';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $az = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
    $id = (int)($_POST['id'] ?? 0);
    switch ($az) {
        case 'chiudi':
        case 'riapri':
            spazio_attivo($id, $az === 'riapri') ? flash('success', $az === 'riapri' ? 'Spazio riaperto: il professionista può entrare di nuovo e le sue email ripartono.' : 'Spazio chiuso: le sue sessioni sono chiuse e le sue email non partono più. I contatti restano.') : flash('error', 'Spazio non trovato.');
            $qui .= '#spazi';
            break;
        case 'limiti_spazio': // 3.14.0: i limiti di uno spazio (vuoto = quelli del sito)
            $e = spazi_limiti_spazio_salva($id, $_POST);
            $e === '' ? flash('success', 'Limiti dello spazio salvati.') : flash('error', $e);
            $qui .= '#spazi';
            break;
        case 'limiti':
            $e = spazi_limiti_salva($_POST);
            $e === '' ? flash('success', 'Limiti salvati.') : flash('error', $e);
            $qui .= '#limiti';
            break;
        case 'modello':
            $st = db()->prepare('UPDATE ' . tbl('newsletter_modelli') . " SET condiviso = ? WHERE id = ? AND proprietario_id = 0 AND editor = 'blocchi' AND tag <> 'optin'");
            $st->execute([empty($_POST['condiviso']) ? 0 : 1, $id]);
            $st->rowCount() ? flash('success', empty($_POST['condiviso']) ? 'Il modello non è più condiviso: gli spazi che l\'hanno già copiato tengono la loro copia.' : 'Modello condiviso: gli spazi lo vedono fra i «Modelli del sito» e lo copiano.') : flash('error', 'Questo modello non si può condividere (solo i modelli del sito fatti con l\'editor a blocchi).');
            $qui .= '#modelli';
            break;
        case 'flusso':
            $f = newsletter_flusso($id);
            $perche = $f && (int)($f['proprietario_id'] ?? 0) === 0 ? spazi_flusso_condivisibile($f) : 'non è un\'automazione del sito';
            if (!empty($_POST['condiviso']) && $perche !== '') { flash('error', 'Questa automazione non si può condividere: ' . $perche . '.'); $qui .= '#automazioni'; break; }
            db()->prepare('UPDATE ' . tbl('newsletter_flussi') . ' SET condiviso = ? WHERE id = ? AND proprietario_id = 0')->execute([empty($_POST['condiviso']) ? 0 : 1, $id]);
            flash('success', empty($_POST['condiviso']) ? 'L\'automazione non è più condivisa.' : 'Automazione condivisa: gli spazi la copiano fra le loro, in pausa.');
            $qui .= '#automazioni';
            break;
    }
    header('Location: ' . $qui);
    exit;
}

$spazi = spazi_tutti();
$lim = spazi_limiti();
$alLimite = spazi_al_limite(); // 3.14.0
$meseReg = is_string($_GET['mese'] ?? null) && preg_match('/^\d{4}-\d{2}$/', $_GET['mese']) ? $_GET['mese'] : date('Y-m');
$registro = spazi_registro($meseReg); // 3.14.0
$mesiScelta = [];
for ($i = 0; $i < 12; $i++) $mesiScelta[] = date('Y-m', strtotime(date('Y-m-01') . " -$i month"));
$nomiMesi = [1 => 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
$meseTesto = fn(string $m) => $nomiMesi[(int)substr($m, 5, 2)] . ' ' . substr($m, 0, 4);
$modelli = db()->query('SELECT id, nome, condiviso FROM ' . tbl('newsletter_modelli') . " WHERE proprietario_id = 0 AND editor = 'blocchi' AND tag <> 'optin' ORDER BY nome")->fetchAll();
$flussi = [];
foreach (db()->query('SELECT * FROM ' . tbl('newsletter_flussi') . ' WHERE proprietario_id = 0 ORDER BY nome')->fetchAll() as $f) $flussi[] = nl_flusso_riga($f);
$adminTitle = 'Spazi dei professionisti';
require CMS_ADMIN . '/includes/admin-header.php';
$bottone = function (string $azione, int $id, string $testo, string $extra = '', string $conferma = '') {
    return '<form method="post" style="display:inline">' . csrf_field() . '<input type="hidden" name="azione" value="' . h($azione) . '"><input type="hidden" name="id" value="' . $id . '">' . $extra
        . '<button type="submit" class="btn btn-secondary btn-sm"' . ($conferma !== '' ? ' data-conferma="' . h($conferma) . '"' : '') . '>' . h($testo) . '</button></form>';
};
?>
<p style="max-width:62rem">Ogni professionista collegato dal programma esterno ha uno spazio suo, all'indirizzo <code>/spazio/</code> del sito: ci entra dal link che il programma gli apre e scrive alle sue persone. Le email partono a suo nome dall'indirizzo confermato del sito, le risposte arrivano a lui. Qui vedi gli spazi, li chiudi e li riapri, e scegli quali modelli e automazioni del sito possono copiare.</p>

<?php if ($alLimite): /* 3.14.0: gli spazi arrivati a un limite */ ?>
<div class="alert alert-error" id="sp-al-limite" role="status"><b>Spazi arrivati a un limite.</b> Le email che non partono aspettano: nessuna si perde.
  <ul style="margin:.4rem 0 0"><?php foreach ($alLimite as $x): ?><li><?= h(spazio_nome($x['spazio'])) ?> <?= h($x['cosa']) ?>.</li><?php endforeach; ?></ul>
  Se serve, alza il limite dello spazio (Limiti di questo spazio, qui sotto) o quello di tutti gli spazi (Limiti).</div>
<?php endif; ?>
<div class="sc-scatola" id="spazi"><h3><?= count($spazi) ?> <?= count($spazi) === 1 ? 'spazio' : 'spazi' ?></h3><div class="sc-corpo" style="padding:0">
<?php if (!$spazi): ?><p style="padding:1rem;margin:0">Ancora nessuno spazio: nascono quando il programma esterno li crea con la chiave che ha il permesso «Spazi: scrivi» (Impostazioni, Collegamenti).</p>
<?php else: ?>
  <div class="ad-tabella"><table class="admin-table" id="sp-elenco" style="width:100%">
    <thead><tr><th scope="col">Spazio</th><th scope="col">Stato</th><th scope="col">Contatti</th><th scope="col">Email del mese</th><th scope="col">Ultimo accesso</th><th scope="col"><span class="sr-solo">Azioni</span></th></tr></thead>
    <tbody>
    <?php foreach ($spazi as $s): $ls = spazi_limiti_di($s); $usoMese = spazi_inviate_mese((int)$s['id']); ?>
      <tr data-spazio="<?= h($s['chiave']) ?>">
        <td data-etichetta="Spazio"><b><?= h(spazio_nome($s)) ?></b><br><small><?= h($s['chiave']) ?><?= $s['tipo'] !== '' ? ' &middot; ' . h(newsletter_4byte_fuori((string)$s['tipo'])) : '' ?><?= $s['email'] !== '' ? ' &middot; ' . h($s['email']) : '' ?></small></td>
        <td data-etichetta="Stato"><?= (int)$s['attivo'] ? 'Aperto' : '<b>Chiuso</b>' ?></td>
        <td data-etichetta="Contatti"><?= (int)$s['contatti'] ?> su <?= $ls['contatti'] ?></td>
        <td data-etichetta="Email del mese"><?= $usoMese ?><?= $ls['mese'] > 0 ? ' su ' . $ls['mese'] : '' ?><br><small><?= $ls['ora'] ?> all'ora al massimo</small></td>
        <td data-etichetta="Ultimo accesso"><?= $s['ultimo_accesso'] ? h(date('d/m/Y H:i', strtotime((string)$s['ultimo_accesso']))) : 'Mai' ?></td>
        <td><?= (int)$s['attivo'] ? $bottone('chiudi', (int)$s['id'], 'Chiudi', '', 'Chiudere lo spazio di ' . spazio_nome($s) . '? Le sue sessioni si chiudono e le sue email non partono più; i contatti restano.') : $bottone('riapri', (int)$s['id'], 'Riapri') ?>
          <details class="sp-limiti-spazio" style="margin-top:.4rem"><summary class="btn btn-secondary btn-sm">Limiti di questo spazio</summary>
            <form method="post" style="margin-top:.5rem;min-width:min(100%,15rem)"><?= csrf_field() ?><input type="hidden" name="azione" value="limiti_spazio"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
              <?php $cid = 'sp-ls-' . (int)$s['id']; foreach (['contatti' => 'Contatti', 'ora' => 'Email all\'ora', 'mese' => 'Email al mese (0 = senza limite)'] as $k => $t): ?>
              <div class="form-group" style="margin:0 0 .5rem"><label for="<?= $cid . '-' . $k ?>"><?= h($t) ?></label><input type="number" id="<?= $cid . '-' . $k ?>" name="<?= $k ?>" min="<?= $k === 'mese' ? 0 : 1 ?>" max="<?= SPAZI_LIMITI_SPAZIO[$k] ?>" value="<?= $s['lim_' . $k] !== null ? (int)$s['lim_' . $k] : '' ?>" placeholder="del sito: <?= $k === 'mese' && !$lim['mese'] ? 'senza limite' : $lim[$k] ?>"></div>
              <?php endforeach; ?>
              <small class="form-hint">Vuoto: vale il limite di tutti gli spazi.</small>
              <div><button type="submit" class="btn btn-primary btn-sm">Salva i limiti dello spazio</button></div>
            </form></details></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
<?php endif; ?>
</div></div>

<div class="sc-scatola" id="limiti"><h3>Limiti</h3><div class="sc-corpo">
  <form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="azione" value="limiti">
    <div class="form-group"><label for="sp-l-spazi">Spazi al massimo</label><input type="number" id="sp-l-spazi" name="spazi" min="1" max="10000" value="<?= $lim['spazi'] ?>"></div>
    <div class="form-group"><label for="sp-l-contatti">Contatti per spazio</label><input type="number" id="sp-l-contatti" name="contatti" min="1" max="1000000" value="<?= $lim['contatti'] ?>"></div>
    <div class="form-group"><label for="sp-l-ora">Email all'ora per spazio</label><input type="number" id="sp-l-ora" name="ora" min="1" max="100000" value="<?= $lim['ora'] ?>">
      <small class="form-hint">Oltre questo numero le sue email aspettano l'ora dopo. Vale anche il limite di tutto il sito (Consegna delle email).</small></div>
    <div class="form-group"><label for="sp-l-mese">Email al mese per spazio</label><input type="number" id="sp-l-mese" name="mese" min="0" max="<?= SPAZI_LIMITI_SPAZIO['mese'] ?>" value="<?= $lim['mese'] ?>">
      <small class="form-hint">0 vuol dire senza limite al mese. Oltre, le sue email aspettano il mese dopo.</small></div>
    <div><button type="submit" class="btn btn-primary">Salva i limiti</button></div>
  </form>
</div></div>

<div class="sc-scatola" id="registro"><h3>Registro degli invii</h3><div class="sc-corpo">
  <form method="get" class="nl-riga" style="gap:.5rem;align-items:flex-end;margin-bottom:.8rem"><input type="hidden" name="a" value="spazi"><input type="hidden" name="p" value="spazi">
    <div class="form-group" style="margin:0"><label for="sp-reg-mese">Mese</label><select id="sp-reg-mese" name="mese"><?php foreach ($mesiScelta as $m): ?><option value="<?= h($m) ?>"<?= $m === $registro['mese'] ? ' selected' : '' ?>><?= h($meseTesto($m)) ?></option><?php endforeach; ?></select></div>
    <button type="submit" class="btn btn-secondary btn-sm">Mostra</button></form>
  <?php $reg = $registro['spazi']; $tot = ['campagne' => 0, 'ricorrenti' => 0, 'automazioni' => 0, 'aperte' => 0, 'clic' => 0];
  foreach ($reg as $r) foreach ($tot as $k => $v) $tot[$k] += $r[$k]; ?>
  <div class="ad-tabella"><table class="admin-table" id="sp-registro" style="width:100%">
    <caption style="text-align:left;padding:.3rem 0">Email partite a <?= h($meseTesto($registro['mese'])) ?></caption>
    <thead><tr><th scope="col">Chi</th><th scope="col">Campagne</th><th scope="col">Ricorrenti</th><th scope="col">Automazioni</th><th scope="col">Totale</th><th scope="col">Aperte</th><th scope="col">Clic</th></tr></thead>
    <tbody>
    <?php foreach ($spazi as $s): $r = $reg[(int)$s['id']] ?? null; if (!$r) continue; ?>
      <tr data-registro="<?= h($s['chiave']) ?>"><td data-etichetta="Chi"><?= h(spazio_nome($s)) ?></td><td data-etichetta="Campagne"><?= $r['campagne'] ?></td><td data-etichetta="Ricorrenti"><?= $r['ricorrenti'] ?></td><td data-etichetta="Automazioni"><?= $r['automazioni'] ?></td><td data-etichetta="Totale"><b><?= $r['campagne'] + $r['ricorrenti'] + $r['automazioni'] ?></b></td><td data-etichetta="Aperte"><?= $r['aperte'] ?></td><td data-etichetta="Clic"><?= $r['clic'] ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$reg): ?><tr><td colspan="7">Nessuna email partita dagli spazi in questo mese.</td></tr><?php endif; ?>
      <tr data-registro="spazi-totale"><th scope="row">Tutti gli spazi</th><td data-etichetta="Campagne"><?= $tot['campagne'] ?></td><td data-etichetta="Ricorrenti"><?= $tot['ricorrenti'] ?></td><td data-etichetta="Automazioni"><?= $tot['automazioni'] ?></td><td data-etichetta="Totale"><b><?= $tot['campagne'] + $tot['ricorrenti'] + $tot['automazioni'] ?></b></td><td data-etichetta="Aperte"><?= $tot['aperte'] ?></td><td data-etichetta="Clic"><?= $tot['clic'] ?></td></tr>
      <?php $si = $registro['sito']; ?>
      <tr data-registro="sito"><th scope="row">Il sito</th><td data-etichetta="Campagne"><?= $si['campagne'] ?></td><td data-etichetta="Ricorrenti"><?= $si['ricorrenti'] ?></td><td data-etichetta="Automazioni"><?= $si['automazioni'] ?></td><td data-etichetta="Totale"><b><?= $si['campagne'] + $si['ricorrenti'] + $si['automazioni'] ?></b></td><td data-etichetta="Aperte"><?= $si['aperte'] ?></td><td data-etichetta="Clic"><?= $si['clic'] ?></td></tr>
      <tr data-registro="tutto"><th scope="row">In tutto</th><td colspan="3"></td><td data-etichetta="Totale"><b><?= $tot['campagne'] + $tot['ricorrenti'] + $tot['automazioni'] + $si['campagne'] + $si['ricorrenti'] + $si['automazioni'] ?></b></td><td colspan="2"></td></tr>
    </tbody></table></div>
  <p class="form-hint">Campagne e ricorrenti: le email partite in quel mese (ogni giro di una ricorrente conta nella colonna Ricorrenti). Aperte e clic: le persone che hanno aperto o cliccato in quel mese, una volta per email.</p>
</div></div>

<div class="sc-scatola" id="modelli"><h3>Modelli condivisi con gli spazi</h3><div class="sc-corpo">
  <p>Un modello condiviso compare negli spazi fra i «Modelli del sito»: il professionista lo usa o lo copia fra i suoi. Solo i modelli fatti con l'editor a blocchi.</p>
  <?php if (!$modelli): ?><p>Nessun modello fatto con l'editor a blocchi: crealo in Newsletter e form, Modelli.</p>
  <?php else: ?><ul class="sp-condivisi" style="list-style:none;padding:0">
    <?php foreach ($modelli as $m): ?><li style="margin:.4rem 0"><?= h(newsletter_4byte_fuori((string)$m['nome'])) ?> <?= (int)$m['condiviso'] ? '<b>(condiviso)</b>' : '' ?>
      <?= $bottone('modello', (int)$m['id'], (int)$m['condiviso'] ? 'Non condividere' : 'Condividi', (int)$m['condiviso'] ? '' : '<input type="hidden" name="condiviso" value="1">') ?></li>
    <?php endforeach; ?></ul>
  <?php endif; ?>
</div></div>

<div class="sc-scatola" id="automazioni"><h3>Automazioni condivise con gli spazi</h3><div class="sc-corpo">
  <p>Un'automazione condivisa si copia negli spazi, in pausa, con le sue email e i suoi tempi. Si condividono solo quelle che partono da un tag, a mano, dopo tanti giorni senza aprire, da un anniversario o da tanti giorni prima o dopo una data, e che non usano liste, segmenti, attributi o avvisi ad altri programmi del sito.</p>
  <?php if (!$flussi): ?><p>Nessuna automazione nel sito.</p>
  <?php else: ?><ul style="list-style:none;padding:0">
    <?php foreach ($flussi as $f): $perche = spazi_flusso_condivisibile($f); ?><li style="margin:.4rem 0"><?= h($f['nome']) ?> <?= !empty($f['condiviso']) ? '<b>(condivisa)</b>' : '' ?>
      <?= $perche !== '' && empty($f['condiviso']) ? '<small>Non si può condividere: ' . h($perche) . '.</small>' : $bottone('flusso', (int)$f['id'], !empty($f['condiviso']) ? 'Non condividere' : 'Condividi', !empty($f['condiviso']) ? '' : '<input type="hidden" name="condiviso" value="1">') ?></li>
    <?php endforeach; ?></ul>
  <?php endif; ?>
</div></div>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
