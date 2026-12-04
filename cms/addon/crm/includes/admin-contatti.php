<?php
/**
 * CRM > Contatti: l'elenco (ricerca e filtri), "Nuovo contatto" e la scheda della persona (?id=). La scheda: dati (della
 * newsletter più telefono, ruolo, azienda), consenso in chiaro, tag, trattative, compiti, nota o chiamata, cronologia unica;
 * "Aggiungi a lista" e "Fai entrare nell'automazione" (solo per chi è iscritto: chi non ha consenso non riceve email di
 * marketing). Il commerciale vede solo i suoi contatti: per un id di un altro la risposta è 404, come per uno che non c'è.
 * 2.50.0: la sezione Email (scrivi un'email 1:1, registra un'email a mano, le email mandate e ricevute con "da leggere"),
 * "non vuole essere contattato" fra i dati. 2.51.0: importazione ed esportazione stanno in Newsletter e form (Importa contatti,
 * Esporta i contatti), con le colonne del CRM (includes/importa.php): qui solo i rimandi, per l'amministratore.
 */
require_once __DIR__ . '/admin-comune.php';
require_once __DIR__ . '/email.php';
if (!function_exists('newsletter_tag_nomi')) require_once cms_radice() . '/includes/newsletter-tag.php';
$id = crm_id_da('id');
$base = crm_url('contatti');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
    $ancora = '';
    try {
        if ($azione === 'crea') {
            $r = crm_persona_crea($_POST);
            if (isset($r['esiste'])) {
                if ($r['esiste']) { flash('info', 'Questa email c\'è già: ecco la sua scheda.'); crm_torna(crm_url('contatti', ['id' => $r['esiste']])); }
                throw new InvalidArgumentException('questa email c\'è già fra i contatti, ma è seguita da un altro commerciale: chiedi all\'amministratore.');
            }
            flash('success', 'Contatto creato.' . (empty($_POST['consenso']) ? ' Non ha dato il consenso alla newsletter: non riceverà campagne né automazioni.' : ' Il consenso alla newsletter è nel registro dei consensi.'));
            crm_torna(crm_url('contatti', ['id' => $r['id']]));
        }
        if (!crm_persona($id)) crm_non_trovato('Questo contatto');
        $rif = ['contatto_id' => $id];
        switch ($azione) {
            case 'salva': crm_persona_salva($id, $_POST); flash('success', 'Dati salvati.'); $ancora = 'crm-dati'; break;
            case 'prendi': $ok = crm_persona_prendi($id); flash($ok ? 'success' : 'error', $ok ? 'Il contatto ora è tuo.' : 'Il contatto ha già un commerciale.'); break;
            case 'consenso': crm_consenso_registra($id, is_string($_POST['fonte'] ?? null) ? $_POST['fonte'] : ''); flash('success', 'Consenso registrato: ora è iscritto alla newsletter.'); $ancora = 'crm-consenso'; break;
            case 'nota': case 'chiamata':
                crm_nota_aggiungi($rif, $azione, $_POST['testo'] ?? '', $_POST['durata'] ?? 0, is_string($_POST['esito'] ?? null) ? $_POST['esito'] : '');
                flash('success', $azione === 'nota' ? 'Nota salvata.' : 'Chiamata registrata.'); $ancora = 'crm-cronologia'; break;
            case 'compito':
                crm_compito_salva(0, ['contatto_id' => $id, 'azienda_id' => (int)crm_persona($id)['azienda_id']] + $_POST);
                flash('success', 'Attività creata.'); $ancora = 'crm-compiti'; break;
            case 'trattativa':
                crm_trattativa_salva(0, ['contatto_id' => $id, 'azienda_id' => (int)crm_persona($id)['azienda_id']] + $_POST);
                flash('success', 'Trattativa creata.'); $ancora = 'crm-trattative'; break;
            case 'lista':
                $l = crm_intero($_POST['lista'] ?? 0);
                if (newsletter_nome_lista($l) === '') throw new InvalidArgumentException('scegli la lista.');
                newsletter_in_lista($id, $l);
                $c = crm_persona($id);
                flash('success', 'Aggiunto alla lista.' . ($c['stato'] === 'attivo' ? '' : ' Non ha dato il consenso: sta nella lista ma non riceve le campagne finché non si iscrive.'));
                $ancora = 'crm-newsletter'; break;
            case 'automazione':
                $f = newsletter_flusso(crm_intero($_POST['flusso'] ?? 0));
                if (!$f) throw new InvalidArgumentException('scegli l\'automazione.');
                if (!function_exists('nl_aut_aggiungi')) require_once cms_radice() . '/includes/newsletter-automazioni.php';
                [$ok, $msg] = nl_aut_aggiungi($f, (string)crm_persona($id)['email']);
                flash($ok ? 'success' : 'error', $msg); $ancora = 'crm-newsletter'; break;
            case 'tag':
                $t = crm_intero($_POST['tag'] ?? 0);
                if (!isset(newsletter_tag_nomi()[$t])) throw new InvalidArgumentException('scegli il tag.');
                newsletter_tag_aggiungi($id, [$t], 'CRM');
                flash('success', 'Tag aggiunto.'); $ancora = 'crm-dati'; break;
            case 'punteggio': crm_punteggio_ricalcola([$id]); flash('success', 'Punteggio ricalcolato.'); $ancora = 'crm-dati'; break;
            case 'email':
                $eid = crm_email_manda($id, $_POST);
                $st = db()->prepare('SELECT esito, errore FROM ' . tbl('crm_email') . ' WHERE id = ?'); $st->execute([$eid]); $es = $st->fetch();
                if ($es && $es['esito'] === 'ok') flash('success', 'Email mandata. La trovi qui sotto e nella cronologia; la risposta arriva nella sezione Email' . (crm_imap_cfg()['acceso'] ? ' da sola, al prossimo giro della casella.' : ' se colleghi la casella di posta nelle impostazioni del CRM (oppure la registri a mano).'));
                else flash('error', 'L\'email non è partita: ' . ($es['errore'] ?? 'errore sconosciuto') . '. È rimasta qui sotto con il segno "non partita": controlla Impostazioni, Configurazione email.');
                $ancora = 'crm-email'; break;
            case 'email_mano': crm_email_registra($id, $_POST); flash('success', 'Email registrata.'); $ancora = 'crm-email'; break;
            case 'letta': crm_email_segna_letta($id, crm_intero($_POST['email'] ?? 0)); flash('success', 'Segnata come letta.'); $ancora = 'crm-email'; break;
            case 'lette': $n = crm_email_segna_letta($id); flash('success', $n ? 'Tutte le risposte segnate come lette.' : 'Non c\'erano risposte da leggere.'); $ancora = 'crm-email'; break;
            default: throw new InvalidArgumentException('azione sconosciuta.');
        }
    } catch (InvalidArgumentException $e) {
        flash('error', 'Non fatto: ' . $e->getMessage());
        if ($azione === 'crea') crm_torna(crm_url('contatti', ['nuovo' => 1]));
    }
    crm_torna($id ? crm_url('contatti', ['id' => $id]) : $base, $ancora);
}

$adminTitle = 'CRM, contatti';
$fasi = crm_fasi();

// ---------- Nuovo contatto ----------
if (!empty($_GET['nuovo'])) {
    require CMS_ADMIN . '/includes/admin-header.php';
    crm_testa('contatti');
    $aziende = crm_aziende_tutte(); ?>
<form method="post" action="<?= h($base) ?>" class="form-card crm-modulo" id="crm-nuovo">
  <h3>Nuovo contatto</h3>
  <?= csrf_field() ?><input type="hidden" name="azione" value="crea">
  <p class="hint">Il contatto entra anche fra i contatti della newsletter: è la stessa persona. Senza il consenso qui sotto non riceve nessuna newsletter.</p>
  <div class="crm-campi">
    <div class="form-group"><label for="crm-email">Email</label><input type="email" id="crm-email" name="email" required maxlength="190" placeholder="per esempio: mario.rossi@esempio.it"></div>
    <div class="form-group"><label for="crm-nome">Nome</label><input type="text" id="crm-nome" name="nome" maxlength="100"></div>
    <div class="form-group"><label for="crm-cognome">Cognome</label><input type="text" id="crm-cognome" name="cognome" maxlength="100"></div>
    <div class="form-group"><label for="crm-tel">Telefono</label><input type="tel" id="crm-tel" name="telefono" maxlength="40" placeholder="per esempio: 333 1234567"></div>
    <div class="form-group"><label for="crm-ruolo">Ruolo</label><input type="text" id="crm-ruolo" name="ruolo" maxlength="100" placeholder="per esempio: titolare"></div>
    <div class="form-group"><label for="crm-az">Azienda</label><select id="crm-az" name="azienda_id"><option value="0">Nessuna</option><?php foreach ($aziende as $k => $v): ?><option value="<?= (int)$k ?>"><?= h(crm_vedi($v)) ?></option><?php endforeach; ?></select><p class="hint">Un'azienda nuova la crei in <a href="<?= h(crm_url('aziende', ['nuovo' => 1])) ?>">Aziende</a>.</p></div>
    <?= crm_campo_commerciale(0) ?>
  </div>
  <fieldset class="crm-consenso-campo"><legend>Consenso alla newsletter</legend>
    <label class="crm-spunta"><input type="checkbox" name="consenso" value="1" id="crm-consenso"> Ha dato il consenso a ricevere la newsletter</label>
    <div class="form-group"><label for="crm-fonte">Come l'ha dato</label><input type="text" id="crm-fonte" name="consenso_fonte" maxlength="200" placeholder="per esempio: al telefono il 30 novembre" aria-describedby="crm-fonte-aiuto"><p class="hint" id="crm-fonte-aiuto">Obbligatorio se spunti il consenso: resta nel registro dei consensi con la data e il tuo nome. Senza consenso il contatto resta solo nel CRM.</p></div>
  </fieldset>
  <p><button type="submit" class="btn btn-primary">Crea il contatto</button> <a class="btn btn-secondary" href="<?= h($base) ?>">Annulla</a></p>
</form>
<?php require CMS_ADMIN . '/includes/admin-footer.php'; return;
}

// ---------- Scheda ----------
if ($id) {
    $c = crm_persona($id);
    if (!$c) crm_non_trovato('Questo contatto');
    if (!$c['punteggio_at'] || strtotime((string)$c['punteggio_at']) < time() - 3600) { crm_punteggio_ricalcola([$id]); $c = crm_persona($id); }
    [$riceve, $consTesto] = crm_consenso_testo($c);
    $tagC = newsletter_tag_di($id);
    $tratt = crm_trattative_di('contatto_id', $id);
    $compiti = crm_compiti(['contatto' => $id, 'vista' => 'aperti']);
    $fCron = isset(CRM_CRONOLOGIA_TIPI[$_GET['cron'] ?? '']) ? (string)$_GET['cron'] : '';
    $cron = crm_cronologia($id, $fCron);
    $aziende = crm_aziende_tutte();
    $liste = newsletter_liste();
    $flussi = array_filter(newsletter_flussi(), fn($f) => $f['stato'] === 'attiva' && in_array('mano', array_column($f['inneschi'], 'tipo'), true));
    $nomiTag = newsletter_tag_nomi();
    // 2.50.0: le email 1:1.
    $emails = crm_email_di($id);
    [$puoScrivere, $perche] = crm_email_puo($c);
    $mittenti = crm_email_mittenti();
    $risp = null;
    if (($rq = crm_intero($_GET['risposta'] ?? 0)) > 0) foreach ($emails as $e) if ((int)$e['id'] === $rq && $e['direzione'] === 'entrata') $risp = $e;
    $daLeggere = count(array_filter($emails, fn($e) => $e['direzione'] === 'entrata' && !$e['letta_at']));
    $casella = crm_imap_cfg()['acceso'];
    $adminTitle = 'CRM, ' . crm_nome_persona($c);
    require CMS_ADMIN . '/includes/admin-header.php';
    crm_testa('contatti'); ?>
<p class="crm-briciole"><a href="<?= h($base) ?>">&larr; Tutti i contatti</a></p>
<div class="crm-scheda">
<section class="form-card" id="crm-dati">
  <h3><?= h(crm_nome_persona($c)) ?></h3>
  <p class="crm-testata"><a href="mailto:<?= h($c['email']) ?>"><?= h($c['email']) ?></a><?php if ($c['telefono'] !== ''): ?> &middot; <a href="tel:<?= h(preg_replace('/[^0-9+]/', '', crm_vedi($c['telefono']))) ?>" class="crm-chiama"><?= h(crm_vedi($c['telefono'])) ?></a><?php endif; ?>
    <?= $c['azienda'] ? ' &middot; <a href="' . h(crm_url('aziende', ['id' => (int)$c['azienda_id']])) . '">' . h(crm_vedi($c['azienda'])) . '</a>' : '' ?></p>
  <p class="crm-punteggio">Punteggio di interesse: <b id="crm-punti"><?= (int)$c['punteggio'] ?></b> <span class="crm-muto">(aperture, clic, form, pagine importanti e attività sul sito degli ultimi mesi; i più recenti valgono di più)</span></p>
  <p>Commerciale: <b><?= h(crm_nome_commerciale((int)$c['commerciale_id'])) ?></b>
  <?php if (!crm_admin() && !(int)$c['commerciale_id']): ?><form method="post" class="crm-in-linea"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-secondary btn-sm" name="azione" value="prendi">Prendilo in carico</button></form><?php endif; ?></p>
  <p>Tag: <?= $tagC ? implode(' ', array_map(fn($t) => '<span class="crm-tag">' . h((string)$t) . '</span>', $tagC)) : '<span class="crm-muto">nessuno</span>' ?></p>
  <?php if ($nomiTag): ?><form method="post" class="crm-riga-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><label for="crm-tag">Dai un tag</label><select id="crm-tag" name="tag"><?php foreach ($nomiTag as $k => $v): ?><option value="<?= (int)$k ?>"><?= h($v) ?></option><?php endforeach; ?></select><button class="btn btn-secondary btn-sm" name="azione" value="tag">Aggiungi il tag</button></form><?php endif; ?>
  <details class="crm-modifica"><summary>Modifica i dati</summary>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="azione" value="salva">
    <div class="crm-campi">
      <div class="form-group"><label for="crm-nome">Nome</label><input type="text" id="crm-nome" name="nome" maxlength="100" value="<?= h(crm_vedi($c['nome'])) ?>"></div>
      <div class="form-group"><label for="crm-cognome">Cognome</label><input type="text" id="crm-cognome" name="cognome" maxlength="100" value="<?= h(crm_vedi($c['cognome'])) ?>"></div>
      <div class="form-group"><label for="crm-tel">Telefono</label><input type="tel" id="crm-tel" name="telefono" maxlength="40" value="<?= h(crm_vedi($c['telefono'])) ?>"></div>
      <div class="form-group"><label for="crm-ruolo">Ruolo</label><input type="text" id="crm-ruolo" name="ruolo" maxlength="100" value="<?= h(crm_vedi($c['ruolo'])) ?>"></div>
      <div class="form-group"><label for="crm-az">Azienda</label><select id="crm-az" name="azienda_id"><option value="0">Nessuna</option><?php foreach ($aziende as $k => $v): ?><option value="<?= (int)$k ?>"<?= (int)$k === (int)$c['azienda_id'] ? ' selected' : '' ?>><?= h(crm_vedi($v)) ?></option><?php endforeach; ?></select></div>
      <?= crm_campo_commerciale((int)$c['commerciale_id']) ?>
    </div>
    <label class="crm-spunta"><input type="checkbox" name="non_contattare" value="1"<?= !empty($c['non_contattare']) ? ' checked' : '' ?>> Ha chiesto di non essere contattato (dal CRM non partono email verso di lui)</label>
    <p class="hint">L'email si cambia da Newsletter e form, Contatti (solo l'amministratore).</p>
    <button type="submit" class="btn btn-primary btn-sm">Salva i dati</button>
  </form></details>
</section>

<section class="form-card" id="crm-consenso">
  <h3>Newsletter e consenso</h3>
  <p class="crm-stato-consenso <?= $riceve ? 'crm-si' : 'crm-no' ?>" role="status"><span aria-hidden="true"><?= $riceve ? '&#10003;' : '&#10007;' ?></span> <?= h($consTesto) ?></p>
  <?php if (in_array($c['stato'], ['solo_crm', 'in_attesa'], true)): ?>
  <details><summary>Registra il consenso dato a voce o per iscritto</summary>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="azione" value="consenso">
    <div class="form-group"><label for="crm-fonte">Come l'ha dato</label><input type="text" id="crm-fonte" name="fonte" required maxlength="200" placeholder="per esempio: al telefono il 30 novembre" aria-describedby="crm-fonte-a"><p class="hint" id="crm-fonte-a">Resta nel registro dei consensi con la data e il tuo nome. Registralo solo se la persona te l'ha chiesto davvero.</p></div>
    <button type="submit" class="btn btn-primary btn-sm" data-conferma="Registrare il consenso alla newsletter? Da adesso riceverà campagne e automazioni." data-conferma-ok="Registra il consenso">Registra il consenso</button>
  </form></details>
  <?php endif; ?>
  <div id="crm-newsletter">
  <form method="post" class="crm-riga-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><label for="crm-lista">Aggiungi a una lista</label><select id="crm-lista" name="lista"><?php foreach ($liste as $l): ?><option value="<?= (int)$l['id'] ?>"><?= h(newsletter_4byte_fuori((string)$l['nome'])) ?></option><?php endforeach; ?></select><button class="btn btn-secondary btn-sm" name="azione" value="lista">Aggiungi</button></form>
  <?php if ($riceve && $flussi): ?>
  <form method="post" class="crm-riga-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><label for="crm-flusso">Fai entrare in un'automazione</label><select id="crm-flusso" name="flusso"><?php foreach ($flussi as $f): ?><option value="<?= (int)$f['id'] ?>"><?= h($f['nome']) ?></option><?php endforeach; ?></select><button class="btn btn-secondary btn-sm" name="azione" value="automazione">Fai entrare</button></form>
  <?php elseif ($riceve): ?><p class="hint">Nessuna automazione attiva con l'innesco "Aggiunto a mano dal pannello".</p>
  <?php else: ?><p class="hint">Le automazioni mandano email di marketing: senza consenso non si può far entrare questa persona.</p><?php endif; ?>
  </div>
</section>

<section class="form-card" id="crm-email">
  <h3>Email<?= $daLeggere ? ' <span class="crm-nuova">' . $daLeggere . ' da leggere</span>' : '' ?></h3>
  <?php if (!$puoScrivere): ?><p class="crm-avviso" role="status"><?= h($perche) ?></p>
  <?php elseif (!$mittenti): ?><p class="crm-avviso" role="status">Per scrivere dal CRM serve l'indirizzo del mittente del sito: lo trovi in Impostazioni, Configurazione email.</p>
  <?php else: ?>
  <details id="crm-scrivi"<?= $risp ? ' open' : '' ?>><summary><?= $risp ? 'Rispondi a «' . h($risp['oggetto'] !== '' ? $risp['oggetto'] : 'senza oggetto') . '»' : 'Scrivi un\'email' ?></summary>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="azione" value="email"><?php if ($risp): ?><input type="hidden" name="risposta" value="<?= (int)$risp['id'] ?>"><?php endif; ?>
    <p class="hint">Un'email solo per questa persona, dal tuo nome: non è una newsletter, quindi parte anche se non è iscritta. Parte in testo semplice, senza immagini né link tracciati.</p>
    <div class="crm-campi">
      <div class="form-group"><label for="crm-em-a">A</label><input type="text" id="crm-em-a" value="<?= h(crm_nome_persona($c) . ($c['email'] !== crm_nome_persona($c) ? ' <' . $c['email'] . '>' : '')) ?>" readonly></div>
      <div class="form-group"><label for="crm-em-da">Da</label><select id="crm-em-da" name="mittente" aria-describedby="crm-em-da-a"><?php foreach ($mittenti as $k => $m): ?><option value="<?= h($k) ?>"><?= h(crm_email_nome_utente(crm_uid()) . ' <' . $m[0] . '>') ?></option><?php endforeach; ?></select><p class="hint" id="crm-em-da-a">Il tuo nome con l'indirizzo del sito<?= count($mittenti) > 1 ? ', o un altro indirizzo confermato in Consegna delle email' : '' ?>.</p></div>
      <div class="form-group crm-largo"><label for="crm-em-ogg">Oggetto</label><input type="text" id="crm-em-ogg" name="oggetto" required maxlength="200" value="<?= $risp ? h(preg_match('/^(re|r|ris)\s*:/i', (string)$risp['oggetto']) ? (string)$risp['oggetto'] : 'Re: ' . $risp['oggetto']) : '' ?>" placeholder="per esempio: la proposta per il sito nuovo"></div>
      <div class="form-group crm-largo"><label for="crm-em-testo">Testo</label><textarea id="crm-em-testo" name="testo" required rows="9" maxlength="50000"><?= h('Buongiorno' . (trim(crm_vedi($c['nome'])) !== '' ? ' ' . trim(crm_vedi($c['nome'])) : '') . ",\n\n" . crm_email_firma(crm_uid())) ?></textarea></div>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Manda l'email</button>
    <p class="hint"><?= $casella ? 'Le risposte arrivano qui da sole: il CRM legge la casella di posta collegata.' : 'Le risposte arrivano qui da sole se l\'amministratore collega la casella di posta (Impostazioni del CRM); altrimenti registrale a mano.' ?></p>
  </form></details>
  <?php endif; ?>
  <details id="crm-email-mano"><summary>Registra un'email a mano</summary>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="azione" value="email_mano">
    <p class="hint">Per un'email scritta o ricevuta da un altro programma, se la casella non è collegata.</p>
    <div class="crm-campi">
      <div class="form-group"><label for="crm-mm-dir">Che email è</label><select id="crm-mm-dir" name="direzione"><option value="entrata">Ricevuta da questa persona</option><option value="uscita">Mandata a questa persona</option></select></div>
      <div class="form-group"><label for="crm-mm-g">Giorno</label><input type="date" id="crm-mm-g" name="giorno" value="<?= date('Y-m-d') ?>"></div>
      <div class="form-group"><label for="crm-mm-o">Ora</label><input type="time" id="crm-mm-o" name="ora" value="<?= date('H:i') ?>"></div>
      <div class="form-group crm-largo"><label for="crm-mm-ogg">Oggetto</label><input type="text" id="crm-mm-ogg" name="oggetto" maxlength="200"></div>
      <div class="form-group crm-largo"><label for="crm-mm-testo">Testo</label><textarea id="crm-mm-testo" name="testo" rows="4" maxlength="50000" placeholder="incolla qui il testo dell'email"></textarea></div>
    </div>
    <button type="submit" class="btn btn-secondary btn-sm">Registra l'email</button>
  </form></details>
  <?php if (!$emails): ?><p class="crm-vuoto">Ancora nessuna email con questa persona: scrivile con "Scrivi un'email".</p>
  <?php else: ?>
  <?php if ($daLeggere > 1): ?><form method="post" class="crm-in-linea"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-secondary btn-sm" name="azione" value="lette">Segna tutte come lette</button></form><?php endif; ?>
  <ul class="crm-email-lista">
  <?php foreach ($emails as $e):
      $entrata = $e['direzione'] === 'entrata';
      $nuova = $entrata && !$e['letta_at'];
      [$nuovo, $citato] = crm_email_dividi((string)$e['testo']);
      $verso = $entrata ? ($e['origine'] === 'mano' ? 'Ricevuta (registrata a mano)' : ($e['origine'] === 'mittente' ? 'Ricevuta, trovata dal mittente' : 'Risposta ricevuta')) : ($e['origine'] === 'mano' ? 'Mandata (registrata a mano)' : ($e['esito'] === 'errore' ? 'Non partita' : ($e['origine'] === 'flusso' ? 'Mandata da un\'automazione' : 'Mandata dal CRM'))); ?>
    <li class="crm-email crm-email-<?= $entrata ? 'entrata' : 'uscita' ?><?= $nuova ? ' crm-da-leggere' : '' ?><?= $e['esito'] === 'errore' ? ' crm-email-errore' : '' ?>" id="crm-email-<?= (int)$e['id'] ?>">
      <details<?= $nuova || ($risp && (int)$risp['id'] === (int)$e['id']) ? ' open' : '' ?>><summary><span class="crm-email-verso"><?= h($verso) ?></span> <?= $nuova ? '<span class="crm-nuova">da leggere</span> ' : '' ?><span class="crm-email-ogg"><?= h($e['oggetto'] !== '' ? $e['oggetto'] : '(senza oggetto)') ?></span> <time class="crm-muto" datetime="<?= h(str_replace(' ', 'T', (string)$e['quando'])) ?>"><?= h(date('d/m/Y H:i', strtotime((string)$e['quando']))) ?></time></summary>
      <div class="crm-email-corpo">
        <p class="crm-muto"><?= $entrata ? 'Da: ' . h(trim($e['da_nome'] . ' <' . $e['da_email'] . '>')) : 'Da: ' . h(trim($e['da_nome'] . ($e['da_email'] !== '' ? ' <' . $e['da_email'] . '>' : ''))) . ($e['a_email'] !== '' ? ' &middot; A: ' . h($e['a_email']) : '') ?><?= $e['esito'] === 'errore' ? ' &middot; <b>Non partita:</b> ' . h($e['errore']) : '' ?></p>
        <div class="crm-email-testo"><?= h($nuovo) ?></div>
        <?php if ($citato !== ''): ?><details class="crm-email-citato"><summary>Mostra il messaggio citato</summary><div class="crm-email-testo"><?= h($citato) ?></div></details><?php endif; ?>
        <?php if ($entrata): ?><div class="crm-email-azioni"><?php if ($puoScrivere && $mittenti): ?><a class="btn btn-primary btn-sm" href="<?= h(crm_url('contatti', ['id' => $id, 'risposta' => (int)$e['id']])) ?>#crm-scrivi">Rispondi</a><?php endif; ?>
          <?php if ($nuova): ?><form method="post" class="crm-in-linea"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="email" value="<?= (int)$e['id'] ?>"><button class="btn btn-secondary btn-sm" name="azione" value="letta">Segna come letta</button></form><?php endif; ?></div><?php endif; ?>
      </div></details>
    </li>
  <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>

<?php $visite = crm_visite_raggruppa(crm_visite_di($id, 90, 1000)); ?>
<section class="form-card" id="crm-visite">
  <h3>Pagine visitate</h3>
  <?php if (!crm_statistiche_accese()): ?><p class="crm-vuoto">Per vedere le pagine che legge sul sito serve l'addon <b>Statistiche delle visite</b>, che adesso è spento<?= crm_admin() ? ': si accende in <a href="' . h(crm_url('impostazioni')) . '#crm-sito">Impostazioni del CRM</a>' : '' ?>.</p>
  <?php elseif (!$visite): ?><p class="crm-vuoto"><?= crm_imp()['riconosci'] ? 'Nessuna visita riconosciuta negli ultimi 90 giorni. La persona si riconosce sul sito dopo aver cliccato un link di una campagna o di un\'automazione della newsletter, se è iscritta e ha dato il consenso al tracciamento.' : '"Chi è sul sito adesso" è spento' . (crm_admin() ? ': si accende in <a href="' . h(crm_url('impostazioni')) . '#crm-sito">Impostazioni del CRM</a>.' : '.') ?></p>
  <?php else: $giorno = ''; ?>
  <ol class="crm-visite">
  <?php foreach ($visite as $v): $g = substr($v['inizio'], 0, 10); if ($g !== $giorno): $giorno = $g; ?><li class="crm-visite-giorno"><b><?= h(date('d/m/Y', strtotime($g))) ?></b></li><?php endif; ?>
    <li><time datetime="<?= h(str_replace(' ', 'T', $v['inizio'])) ?>"><?= h(date('H:i', strtotime($v['inizio']))) ?></time> <?= h(count($v['pagine']) === 1 ? '1 pagina' : count($v['pagine']) . ' pagine') ?>:
      <?= implode(', ', array_map(fn($x) => '<code>' . h($x) . '</code>' . (crm_pagina_importante($x) ? ' <span class="crm-nuova">importante</span>' : ''), array_values(array_unique($v['pagine'])))) ?><?= $v['fonte'] !== '' ? ' <span class="crm-muto">da ' . h($v['fonte']) . '</span>' : '' ?></li>
  <?php endforeach; ?>
  </ol>
  <?php endif; ?>
</section>

<section class="form-card" id="crm-trattative">
  <h3>Trattative</h3>
  <?php if (!$tratt): ?><p class="crm-vuoto">Nessuna trattativa: aprila qui sotto.</p><?php else: ?>
  <ul class="crm-lista-semplice"><?php foreach ($tratt as $t): ?><li><a href="<?= h(crm_url('trattative', ['id' => (int)$t['id']])) ?>"><?= h(crm_vedi($t['titolo'])) ?></a> <span class="crm-fase-etichetta"><?= h(crm_fase_nome((int)$t['fase_id'])) ?></span><?= $t['valore'] !== null ? ' <span class="crm-muto">' . h(crm_euro_testo($t['valore'])) . '</span>' : '' ?></li><?php endforeach; ?></ul><?php endif; ?>
  <details><summary>Nuova trattativa</summary>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="azione" value="trattativa">
    <div class="crm-campi">
      <div class="form-group"><label for="crm-tt">Titolo</label><input type="text" id="crm-tt" name="titolo" required maxlength="190" placeholder="per esempio: Sito nuovo per il ristorante"></div>
      <div class="form-group"><label for="crm-tv">Valore in euro (facoltativo)</label><input type="text" id="crm-tv" name="valore" inputmode="decimal" placeholder="per esempio: 1.500"></div>
      <div class="form-group"><label for="crm-tc">Chiusura prevista</label><input type="date" id="crm-tc" name="chiusura"></div>
      <div class="form-group"><label for="crm-tf">Fase</label><select id="crm-tf" name="fase_id"><?php foreach ($fasi as $k => $f) if ($f['tipo'] === 'aperta'): ?><option value="<?= $k ?>"><?= h(crm_vedi($f['nome'])) ?></option><?php endif; ?></select></div>
      <?= crm_campo_commerciale((int)$c['commerciale_id'], 'crm-tcomm') ?>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Crea la trattativa</button>
  </form></details>
</section>

<section class="form-card" id="crm-compiti">
  <h3>Attività aperte</h3>
  <?php if (!$compiti): ?><p class="crm-vuoto">Nessuna attività aperta con questa persona.</p><?php else: ?>
  <ul class="crm-compiti"><?php foreach ($compiti as $k) echo crm_riga_compito($k, crm_url('contatti', ['id' => $id])); ?></ul><?php endif; ?>
  <details><summary>Nuova attività</summary>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="azione" value="compito">
    <div class="crm-campi">
      <div class="form-group"><label for="crm-kt">Tipo</label><select id="crm-kt" name="tipo"><?php foreach (CRM_TIPI_COMPITO as $k => $v): ?><option value="<?= $k ?>"><?= h($v) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label for="crm-kti">Che cosa</label><input type="text" id="crm-kti" name="titolo" maxlength="190" placeholder="per esempio: richiamare per il preventivo"></div>
      <div class="form-group"><label for="crm-kd">Giorno</label><input type="date" id="crm-kd" name="scadenza" value="<?= date('Y-m-d') ?>"></div>
      <div class="form-group"><label for="crm-ko">Ora</label><input type="time" id="crm-ko" name="ora" value="09:00"></div>
      <?= crm_campo_commerciale((int)$c['commerciale_id'] ?: crm_uid(), 'crm-kcomm') ?>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Crea l'attività</button>
  </form></details>
</section>

<section class="form-card" id="crm-cronologia">
  <h3>Cronologia</h3>
  <div class="crm-due">
    <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
      <div class="form-group"><label for="crm-nota">Nota</label><textarea id="crm-nota" name="testo" rows="2" maxlength="5000" placeholder="per esempio: vuole un preventivo entro venerdì"></textarea></div>
      <button type="submit" class="btn btn-secondary btn-sm" name="azione" value="nota">Salva la nota</button>
    </form>
    <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
      <div class="form-group"><label for="crm-chiam">Chiamata: com'è andata</label><input type="text" id="crm-chiam" name="testo" maxlength="5000" placeholder="per esempio: richiamare dopo le 17"></div>
      <div class="crm-campi crm-campi-stretti">
        <div class="form-group"><label for="crm-dur">Minuti</label><input type="number" id="crm-dur" name="durata" min="0" max="10000" value="0"></div>
        <div class="form-group"><label for="crm-ces">Esito</label><select id="crm-ces" name="esito"><option value="">Nessuno</option><?php foreach (CRM_ESITI as $e): ?><option value="<?= h($e[0]) ?>"><?= h($e[1]) ?></option><?php endforeach; ?></select></div>
      </div>
      <button type="submit" class="btn btn-secondary btn-sm" name="azione" value="chiamata">Registra la chiamata</button>
    </form>
  </div>
  <nav class="crm-filtro-cron" aria-label="Che cosa mostrare"><a href="<?= h(crm_url('contatti', ['id' => $id])) ?>#crm-cronologia"<?= $fCron === '' ? ' aria-current="true"' : '' ?>>Tutto</a><?php foreach (CRM_CRONOLOGIA_TIPI as $k => $v): ?> <a href="<?= h(crm_url('contatti', ['id' => $id, 'cron' => $k])) ?>#crm-cronologia"<?= $fCron === $k ? ' aria-current="true"' : '' ?>><?= h($v) ?></a><?php endforeach; ?></nav>
  <?php if (!$cron): ?><p class="crm-vuoto">Ancora niente da mostrare.</p><?php else: ?>
  <ol class="crm-cron"><?php foreach ($cron as $v): ?><li class="crm-cron-<?= h($v['gruppo']) ?>" data-tipo="<?= h($v['tipo']) ?>"><time datetime="<?= h(str_replace(' ', 'T', (string)$v['quando'])) ?>"><?= h(date('d/m/Y H:i', strtotime((string)$v['quando']))) ?></time> <span class="crm-cron-gruppo"><?= h(CRM_CRONOLOGIA_TIPI[$v['gruppo']] ?? '') ?></span> <span class="crm-cron-testo"><?= h($v['testo']) ?></span></li><?php endforeach; ?></ol><?php endif; ?>
</section>
</div>
<?php require CMS_ADMIN . '/includes/admin-footer.php'; return;
}

// ---------- Elenco ----------
$f = ['cerca' => is_string($_GET['cerca'] ?? null) ? $_GET['cerca'] : '', 'fase' => crm_intero($_GET['fase'] ?? 0), 'commerciale' => is_string($_GET['commerciale'] ?? null) ? $_GET['commerciale'] : '',
    'tag' => crm_intero($_GET['tag'] ?? 0), 'punteggio' => crm_intero($_GET['punteggio'] ?? 0), 'azienda' => crm_intero($_GET['azienda'] ?? 0),
    'consenso' => in_array($_GET['consenso'] ?? '', ['si', 'no'], true) ? $_GET['consenso'] : '', 'ordine' => ($_GET['ordine'] ?? '') === 'punteggio' ? 'punteggio' : '', 'pagina' => crm_intero($_GET['pagina'] ?? 1)];
if (!empty($_GET['esporta'])) { header('Cache-Control: no-store'); header('Location: ' . (crm_admin() ? 'newsletter-contatti.php?esporta=1' : crm_url('contatti')), true, 302); exit; } // 2.51.0: un vecchio link
$el = crm_persone_elenco($f);
$aziende = crm_aziende_tutte();
$nomiTag = newsletter_tag_nomi();
require CMS_ADMIN . '/includes/admin-header.php';
crm_testa('contatti');
$filtrato = array_filter(array_diff_key($f, ['pagina' => 1, 'ordine' => 1])) !== [];
?>
<div class="crm-testa-elenco"><p class="hint">Tutte le persone: quelle della newsletter e quelle entrate dal CRM sono le stesse.</p><div class="crm-azioni-riga"><a class="btn btn-primary" href="<?= h(crm_url('contatti', ['nuovo' => 1])) ?>">+ Nuovo contatto</a><?php if (crm_admin()): ?> <a class="btn btn-secondary" href="newsletter-importa.php" id="crm-importa">Importa da un file</a><?php endif; ?></div></div>
<form method="get" class="form-card crm-filtri" id="crm-filtri" role="search">
  <h3>Cerca e filtra</h3>
  <input type="hidden" name="a" value="crm"><input type="hidden" name="p" value="contatti">
  <div class="crm-campi">
    <div class="form-group"><label for="crm-cerca">Cerca</label><input type="search" id="crm-cerca" name="cerca" value="<?= h($f['cerca']) ?>" placeholder="nome, email, telefono, azienda"></div>
    <div class="form-group"><label for="crm-ffase">Fase</label><select id="crm-ffase" name="fase"><option value="0">Tutte</option><?php foreach ($fasi as $k => $x): ?><option value="<?= $k ?>"<?= $f['fase'] === $k ? ' selected' : '' ?>><?= h(crm_vedi($x['nome'])) ?></option><?php endforeach; ?></select></div>
    <?php if (crm_admin()): ?><div class="form-group"><label for="crm-fcomm">Commerciale</label><select id="crm-fcomm" name="commerciale"><option value="">Tutti</option><option value="-1"<?= $f['commerciale'] === '-1' ? ' selected' : '' ?>>Nessuno</option><?php foreach (crm_commerciali() as $k => $v): ?><option value="<?= $k ?>"<?= $f['commerciale'] === (string)$k ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select></div><?php endif; ?>
    <div class="form-group"><label for="crm-ftag">Tag</label><select id="crm-ftag" name="tag"><option value="0">Tutti</option><?php foreach ($nomiTag as $k => $v): ?><option value="<?= (int)$k ?>"<?= $f['tag'] === (int)$k ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="crm-fpu">Punteggio almeno</label><input type="number" id="crm-fpu" name="punteggio" min="0" max="100000" value="<?= $f['punteggio'] ?: '' ?>" placeholder="per esempio: 20"></div>
    <div class="form-group"><label for="crm-faz">Azienda</label><select id="crm-faz" name="azienda"><option value="0">Tutte</option><?php foreach ($aziende as $k => $v): ?><option value="<?= (int)$k ?>"<?= $f['azienda'] === (int)$k ? ' selected' : '' ?>><?= h(crm_vedi($v)) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="crm-fcons">Newsletter</label><select id="crm-fcons" name="consenso"><option value="">Tutti</option><option value="si"<?= $f['consenso'] === 'si' ? ' selected' : '' ?>>Iscritti</option><option value="no"<?= $f['consenso'] === 'no' ? ' selected' : '' ?>>Non iscritti</option></select></div>
    <div class="form-group"><label for="crm-ford">Ordine</label><select id="crm-ford" name="ordine"><option value="">I più recenti</option><option value="punteggio"<?= $f['ordine'] === 'punteggio' ? ' selected' : '' ?>>Punteggio più alto</option></select></div>
  </div>
  <button type="submit" class="btn btn-secondary btn-sm">Filtra</button><?php if ($filtrato): ?> <a href="<?= h($base) ?>">Togli i filtri</a><?php endif; ?>
</form>
<?php if (!$el['righe']): ?>
<p class="crm-vuoto"><?= $filtrato ? 'Nessun contatto con questi filtri: prova a toglierne qualcuno, o cerca una parola più corta.' : (crm_admin() ? 'Ancora nessun contatto: crea il primo con "Nuovo contatto".' : 'Ancora nessun contatto tuo: crea il primo con "Nuovo contatto", oppure chiedi all\'amministratore di assegnartene.') ?></p>
<?php else: ?>
<p class="hint"><?= (int)$el['totale'] ?> contatti<?php if (crm_admin()): ?> &middot; <a href="newsletter-contatti.php?esporta=1" id="crm-esporta">Esporta in CSV</a> (da Newsletter e form, con le colonne del CRM; per esportare solo una parte, un segmento con i campi del CRM)<?php endif; ?></p>

<div class="admin-table-wrap"><table class="crm-tabella" id="crm-elenco">
  <thead><tr><th>Persona</th><th>Azienda</th><th>Fase</th><th>Punteggio</th><th>Newsletter</th><?php if (crm_admin()): ?><th>Commerciale</th><?php endif; ?></tr></thead>
  <tbody><?php foreach ($el['righe'] as $r): ?>
  <tr><td><a href="<?= h(crm_url('contatti', ['id' => (int)$r['id']])) ?>"><b><?= h(crm_nome_persona($r)) ?></b></a><br><span class="crm-muto"><?= h($r['email']) ?></span></td>
    <td><?= $r['azienda'] ? h(crm_vedi($r['azienda'])) : '<span class="crm-muto">&ndash;</span>' ?></td>
    <td><?= $r['fase'] ? h(crm_vedi($r['fase'])) : '<span class="crm-muto">&ndash;</span>' ?></td>
    <td><?= (int)$r['punteggio'] ?></td>
    <td><?= $r['stato'] === 'attivo' ? '<span class="crm-si">&#10003; Iscritto</span>' : '<span class="crm-no">&#10007; No</span>' ?></td>
    <?php if (crm_admin()): ?><td><?= h(crm_nome_commerciale((int)$r['commerciale_id'])) ?></td><?php endif; ?></tr>
  <?php endforeach; ?></tbody></table></div>
<?php $pagine = (int)ceil($el['totale'] / CRM_PER_PAGINA); if ($pagine > 1): ?>
<nav class="crm-pagine" aria-label="Pagine"><?php for ($i = 1; $i <= $pagine && $i <= 200; $i++): ?><a href="<?= h(crm_url('contatti', array_filter($f) + ['pagina' => $i])) ?>"<?= $i === $el['pagina'] ? ' aria-current="page"' : '' ?>><?= $i ?></a> <?php endfor; ?></nav>
<?php endif; endif; ?>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
