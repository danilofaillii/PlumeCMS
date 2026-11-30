<?php
/**
 * CRM > Impostazioni (solo amministratore: non è fra le pagine del commerciale): le fasi delle trattative, le regole del
 * punteggio di interesse, cosa vede il commerciale, il promemoria del mattino.
 */
require_once __DIR__ . '/admin-comune.php';
if (!crm_admin()) crm_non_trovato('Questa pagina');
$base = crm_url('impostazioni');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
    $ancora = '';
    try {
        switch ($azione) {
            case 'fase': crm_fase_salva(crm_intero($_POST['fase'] ?? 0), is_string($_POST['nome'] ?? null) ? $_POST['nome'] : '', is_string($_POST['tipo'] ?? null) ? $_POST['tipo'] : 'aperta'); flash('success', 'Fase salvata.'); $ancora = 'crm-fasi'; break;
            case 'su': case 'giu': crm_fase_sposta(crm_intero($_POST['fase'] ?? 0), $azione === 'su' ? -1 : 1); $ancora = 'crm-fasi'; break;
            case 'elimina_fase': crm_fase_elimina(crm_intero($_POST['fase'] ?? 0)); flash('success', 'Fase tolta.'); $ancora = 'crm-fasi'; break;
            case 'punteggio':
                $p = [];
                foreach (array_keys(CRM_PUNTEGGIO_PARTENZA) as $k) $p[$k] = crm_intero($_POST['p_' . $k] ?? 0);
                crm_imp_salva(['punteggio' => $p]);
                $n = crm_punteggio_ricalcola();
                flash('success', 'Regole salvate e punteggi ricalcolati (' . $n . ' cambiati).'); $ancora = 'crm-punteggio'; break;
            case 'ricalcola': $n = crm_punteggio_ricalcola(); flash('success', 'Punteggi ricalcolati: ' . $n . ' cambiati.'); $ancora = 'crm-punteggio'; break;
            case 'accessi': crm_imp_salva(['non_assegnati' => !empty($_POST['non_assegnati']), 'promemoria' => !empty($_POST['promemoria'])]); flash('success', 'Impostazioni salvate.'); $ancora = 'crm-accessi'; break;
            default: throw new InvalidArgumentException('azione sconosciuta.');
        }
        sicurezza_log('impostazioni', (string)($_SESSION['admin_username'] ?? ''), crm_uid(), 'CRM: ' . $azione);
    } catch (InvalidArgumentException $e) { flash('error', 'Non fatto: ' . $e->getMessage()); }
    crm_torna($base, $ancora);
}

$cfg = crm_imp();
$fasi = crm_fasi();
$uso = db()->query('SELECT fase_id, COUNT(*) FROM ' . tbl('crm_trattative') . ' GROUP BY fase_id')->fetchAll(PDO::FETCH_KEY_PAIR);
$commerciali = (int)db()->query('SELECT COUNT(*) FROM ' . tbl('users') . " WHERE role = 'commerciale'")->fetchColumn();
$adminTitle = 'CRM, impostazioni';
require CMS_ADMIN . '/includes/admin-header.php';
crm_testa('impostazioni');
$etP = ['apertura' => 'Ogni apertura di un\'email', 'clic' => 'Ogni clic in un\'email', 'form' => 'Ogni form compilato', 'test' => 'Ogni test compilato', 'sito' => 'Ogni prenotazione, iscrizione a un evento o ordine'];
?>
<section class="form-card" id="crm-accessi"><h3>Chi vede cosa</h3>
  <p>Commerciali: <b><?= $commerciali ?></b>. Un commerciale si crea in <a href="utenti.php">Utenti</a> con il ruolo "Commerciale": vede solo il CRM, con i suoi contatti, aziende, trattative e compiti; non vede newsletter, impostazioni e utenti.</p>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="azione" value="accessi">
    <label class="crm-spunta"><input type="checkbox" name="non_assegnati" value="1"<?= $cfg['non_assegnati'] ? ' checked' : '' ?>> I commerciali vedono anche i contatti, le aziende, le trattative e i compiti senza commerciale (e possono prenderli in carico)</label>
    <label class="crm-spunta"><input type="checkbox" name="promemoria" value="1"<?= $cfg['promemoria'] ? ' checked' : '' ?>> Ogni mattina, un'email a chi ha compiti di oggi o scaduti</label>
    <p class="hint">L'email parte con il cron di ogni giorno (Impostazioni, Log cron), una volta sola al giorno per persona.</p>
    <button type="submit" class="btn btn-primary btn-sm">Salva</button>
  </form>
</section>

<section class="form-card" id="crm-fasi"><h3>Le fasi delle trattative</h3>
  <p class="hint">Le colonne della vista Trattative, in quest'ordine. "Vinta" e "Persa" chiudono la trattativa; passare a una fase "Persa" chiede il motivo.</p>
  <ol class="crm-fasi">
  <?php foreach ($fasi as $k => $f): ?>
    <li><form method="post" class="crm-riga-form"><?= csrf_field() ?><input type="hidden" name="fase" value="<?= $k ?>">
      <label class="sr-solo" for="crm-fn-<?= $k ?>">Nome della fase</label><input type="text" id="crm-fn-<?= $k ?>" name="nome" maxlength="60" value="<?= h(crm_vedi($f['nome'])) ?>">
      <label class="sr-solo" for="crm-ft-<?= $k ?>">Che fase è</label><select id="crm-ft-<?= $k ?>" name="tipo"><?php foreach (CRM_FASI_TIPI as $tk => $tn): ?><option value="<?= $tk ?>"<?= $f['tipo'] === $tk ? ' selected' : '' ?>><?= h($tn) ?></option><?php endforeach; ?></select>
      <button class="btn btn-secondary btn-sm" name="azione" value="fase">Salva</button>
      <button class="btn btn-secondary btn-sm" name="azione" value="su" aria-label="Sposta su la fase <?= h(crm_vedi($f['nome'])) ?>">Su</button>
      <button class="btn btn-secondary btn-sm" name="azione" value="giu" aria-label="Sposta giù la fase <?= h(crm_vedi($f['nome'])) ?>">Giù</button>
      <?php if (empty($uso[$k])): ?><button class="btn btn-danger btn-sm" name="azione" value="elimina_fase" data-conferma="Togliere la fase «<?= h(crm_vedi($f['nome'])) ?>»?" data-conferma-ok="Togli la fase" data-conferma-pericolo>Togli</button><?php else: ?><span class="crm-muto"><?= (int)$uso[$k] ?> trattative</span><?php endif; ?>
    </form></li>
  <?php endforeach; ?>
  </ol>
  <form method="post" class="crm-riga-form"><?= csrf_field() ?><input type="hidden" name="fase" value="0"><label for="crm-fnuova">Fase nuova</label><input type="text" id="crm-fnuova" name="nome" maxlength="60" placeholder="per esempio: Demo fatta"><select name="tipo" aria-label="Che fase è"><?php foreach (CRM_FASI_TIPI as $tk => $tn): ?><option value="<?= $tk ?>"><?= h($tn) ?></option><?php endforeach; ?></select><button class="btn btn-primary btn-sm" name="azione" value="fase">Aggiungi la fase</button></form>
</section>

<section class="form-card" id="crm-punteggio"><h3>Il punteggio di interesse</h3>
  <p class="hint">Quanto una persona si sta interessando: si sommano i punti delle sue azioni dell'ultimo anno, e ogni azione vale la metà dopo il numero di giorni scritto sotto (così conta di più quello che ha fatto di recente). Le visite contate dalle Statistiche non entrano: sono anonime per scelta, senza cookie, e non si legano a una persona.</p>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="azione" value="punteggio">
    <div class="crm-campi">
    <?php foreach ($etP as $k => $et): ?><div class="form-group"><label for="crm-p-<?= $k ?>"><?= h($et) ?>: punti</label><input type="number" id="crm-p-<?= $k ?>" name="p_<?= $k ?>" min="0" max="1000" value="<?= (int)$cfg['punteggio'][$k] ?>"></div><?php endforeach; ?>
    <div class="form-group"><label for="crm-p-dimezza">Un'azione vale la metà dopo (giorni)</label><input type="number" id="crm-p-dimezza" name="p_dimezza" min="1" max="3650" value="<?= (int)$cfg['punteggio']['dimezza'] ?>"></div>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Salva le regole e ricalcola</button>
  </form>
  <form method="post" class="crm-in-linea"><?= csrf_field() ?><button class="btn btn-secondary btn-sm" name="azione" value="ricalcola">Ricalcola adesso</button></form>
  <p class="hint">Il punteggio si ricalcola da solo ogni giorno e quando apri una scheda. Nelle automazioni c'è l'innesco "CRM: supera un punteggio di interesse", e nei segmenti il campo "Punteggio di interesse".</p>
</section>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
