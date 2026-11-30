<?php
/**
 * CRM > Impostazioni (solo amministratore: non è fra le pagine del commerciale): le fasi delle trattative, le regole del
 * punteggio di interesse, cosa vede il commerciale, il promemoria del mattino. 2.50.0: la casella di posta collegata (IMAP) per
 * le risposte alle email 1:1, con "Prova la connessione" e "Leggi adesso".
 */
require_once __DIR__ . '/admin-comune.php';
require_once __DIR__ . '/email.php';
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
            case 'casella':
                crm_imap_salva($_POST);
                $c = crm_imap_cfg();
                if ($c['host'] !== '' && $c['utente'] !== '' && $c['password'] !== '') {
                    [$ok, $msg] = crm_imap_prova();
                    flash($ok ? 'success' : 'error', ($ok ? 'Casella salvata. ' : 'Casella salvata, ma la prova non riesce: ') . $msg . (!$c['acceso'] && $ok ? ' Per leggerla davvero spunta "Leggi le risposte da questa casella".' : ''));
                } else flash('success', 'Casella salvata. Per collegarla servono server, utente e password.');
                $ancora = 'crm-casella'; break;
            case 'casella_prova': [$ok, $msg] = crm_imap_prova(); flash($ok ? 'success' : 'error', $msg); $ancora = 'crm-casella'; break;
            case 'casella_leggi': $r = crm_imap_giro(); flash(str_contains($r, 'ERRORE') ? 'error' : 'success', ucfirst($r) . '.'); $ancora = 'crm-casella'; break;
            case 'casella_togli': save_setting('crm_imap', ''); flash('success', 'Casella scollegata: il CRM non la legge più. Le email già arrivate restano nelle schede.'); $ancora = 'crm-casella'; break;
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
  <p>Commerciali: <b><?= $commerciali ?></b>. Un commerciale si crea in <a href="utenti.php">Utenti</a> con il ruolo "Commerciale": vede solo il CRM, con i suoi contatti, aziende, trattative e attività; non vede newsletter, impostazioni e utenti.</p>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="azione" value="accessi">
    <label class="crm-spunta"><input type="checkbox" name="non_assegnati" value="1"<?= $cfg['non_assegnati'] ? ' checked' : '' ?>> I commerciali vedono anche i contatti, le aziende, le trattative e le attività senza commerciale (e possono prenderli in carico)</label>
    <label class="crm-spunta"><input type="checkbox" name="promemoria" value="1"<?= $cfg['promemoria'] ? ' checked' : '' ?>> Ogni mattina, un'email a chi ha attività di oggi o scadute</label>
    <p class="hint">L'email parte con il cron di ogni giorno (Impostazioni, Log cron), una volta sola al giorno per persona.</p>
    <button type="submit" class="btn btn-primary btn-sm">Salva</button>
  </form>
</section>

<?php $cas = crm_imap_cfg(); ?>
<section class="form-card" id="crm-casella"><h3>La casella di posta per le risposte</h3>
  <p>Quando un commerciale manda un'email dalla scheda di un contatto, la risposta arriva nella casella di posta del mittente. Collega qui quella casella: il CRM la legge da solo (ogni pochi minuti, con il cron del sito) e mette le risposte nella scheda del contatto, da leggere. La legge <b>in sola lettura</b>: non cancella, non sposta e non segna niente.</p>
  <?php if ($cas['ultimo_giro'] !== ''): ?><p class="crm-stato-consenso <?= $cas['esito'] === 'ok' ? 'crm-si' : 'crm-no' ?>" role="status"><span aria-hidden="true"><?= $cas['esito'] === 'ok' ? '&#10003;' : '&#10007;' ?></span> Ultima lettura: <?= h(date('d/m/Y H:i', strtotime($cas['ultimo_giro']))) ?>, <?= $cas['esito'] === 'ok' ? 'riuscita' : 'non riuscita: ' . h($cas['errore']) ?>. Risposte trovate finora: <?= (int)$cas['trovate'] ?>.</p><?php endif; ?>
  <form method="post" class="crm-modulo" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="azione" value="casella">
    <div class="crm-campi">
      <div class="form-group"><label for="crm-im-host">Server della posta in arrivo (IMAP)</label><input type="text" id="crm-im-host" name="host" maxlength="190" value="<?= h($cas['host']) ?>" placeholder="per esempio: mail.esempio.it"></div>
      <div class="form-group"><label for="crm-im-porta">Porta</label><input type="number" id="crm-im-porta" name="porta" min="1" max="65535" value="<?= (int)$cas['porta'] ?>"></div>
      <div class="form-group"><label for="crm-im-sic">Sicurezza</label><select id="crm-im-sic" name="sicurezza"><?php foreach (CRM_IMAP_SICUREZZE as $k => $v): ?><option value="<?= h($k) ?>"<?= $cas['sicurezza'] === $k ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label for="crm-im-ut">Utente</label><input type="text" id="crm-im-ut" name="utente" maxlength="190" value="<?= h($cas['utente']) ?>" placeholder="di solito l'indirizzo email intero" autocomplete="off"></div>
      <div class="form-group"><label for="crm-im-pw">Password</label><input type="password" id="crm-im-pw" name="password" maxlength="500" value="" autocomplete="new-password" aria-describedby="crm-im-pw-a" placeholder="<?= $cas['password'] !== '' ? 'salvata: lascia vuoto per non cambiarla' : '' ?>"><p class="hint" id="crm-im-pw-a">Si salva cifrata: nessuno la rilegge in chiaro, nemmeno dal pannello.</p></div>
      <div class="form-group"><label for="crm-im-cart">Cartella</label><input type="text" id="crm-im-cart" name="cartella" maxlength="100" value="<?= h($cas['cartella']) ?>" placeholder="INBOX"></div>
      <div class="form-group crm-largo"><label for="crm-im-ind">Indirizzo per le risposte (facoltativo)</label><input type="email" id="crm-im-ind" name="indirizzo" maxlength="190" value="<?= h($cas['indirizzo']) ?>" placeholder="per esempio: commerciale@esempio.it" aria-describedby="crm-im-ind-a"><p class="hint" id="crm-im-ind-a">L'indirizzo di questa casella, se è diverso dal mittente delle email: va nel "Rispondi a" delle email del CRM, così le risposte arrivano qui.</p></div>
    </div>
    <label class="crm-spunta"><input type="checkbox" name="acceso" value="1"<?= $cas['acceso'] ? ' checked' : '' ?>> Leggi le risposte da questa casella</label>
    <p class="hint">Dove trovo questi dati: su cPanel in Account email, Connetti dispositivi (server della posta in arrivo, porta 993, SSL/TLS). Al primo collegamento il CRM legge i messaggi degli ultimi <?= CRM_IMAP_PRIMI_GIORNI ?> giorni, poi solo quelli nuovi.</p>
    <button type="submit" class="btn btn-primary btn-sm">Salva e prova la casella</button>
  </form>
  <?php if ($cas['host'] !== ''): ?><form method="post" class="crm-riga-form"><?= csrf_field() ?>
    <button class="btn btn-secondary btn-sm" name="azione" value="casella_prova">Prova la connessione</button>
    <?php if ($cas['acceso']): ?><button class="btn btn-secondary btn-sm" name="azione" value="casella_leggi">Leggi adesso</button><?php endif; ?>
    <button class="btn btn-danger btn-sm" name="azione" value="casella_togli" data-conferma="Scollegare la casella? Il CRM smette di leggere le risposte; quelle già arrivate restano." data-conferma-ok="Scollega la casella" data-conferma-pericolo>Scollega la casella</button>
  </form><?php endif; ?>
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
