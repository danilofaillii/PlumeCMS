<?php
/**
 * CRM > Preventivi (2.52.0): l'elenco con gli stati, la scheda di un preventivo (?id=): in bozza si modifica (righe, prodotti
 * della Vetrina, sconto, note, condizioni, validità) e si manda con l'email 1:1; mandato si legge soltanto (aperture,
 * accettazione con nome, data, IP e impronta) e si fa una revisione. Si crea dalla scheda di una trattativa (POST
 * azione=crea: aprire una pagina non crea mai niente). Il commerciale vede e crea solo i preventivi delle sue trattative:
 * per un id di un altro la risposta è 404, come per uno che non c'è. Motore in preventivi.php, capitolo 61.19.
 */
require_once __DIR__ . '/admin-comune.php';
require_once __DIR__ . '/preventivi.php';
$id = crm_id_da('id');
$base = crm_url('preventivi');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
    $ancora = '';
    try {
        if ($azione === 'crea') {
            $t = crm_intero($_POST['trattativa'] ?? 0);
            if (!crm_trattativa($t)) crm_non_trovato('Questa trattativa');
            $nuovo = crm_preventivo_crea($t);
            flash('success', 'Preventivo creato in bozza: scrivi le righe e salvalo.');
            crm_torna(crm_url('preventivi', ['id' => $nuovo]), 'crm-pv-righe');
        }
        if (!crm_preventivo($id)) crm_non_trovato('Questo preventivo');
        switch ($azione) {
            case 'salva': crm_preventivo_salva($id, $_POST); flash('success', 'Bozza salvata. I totali sono ricalcolati.'); $ancora = 'crm-pv-righe'; break;
            case 'prodotto': crm_preventivo_prodotto($id, is_string($_POST['prodotto'] ?? null) ? $_POST['prodotto'] : '', $_POST['qta_prodotto'] ?? '1'); flash('success', 'Riga aggiunta dal prodotto.'); $ancora = 'crm-pv-righe'; break;
            case 'elimina':
                $t = (int)crm_preventivo($id)['trattativa_id'];
                crm_preventivo_elimina($id); flash('success', 'Bozza cancellata. Non aveva ancora un numero: la numerazione non ha buchi.');
                crm_torna(crm_url('trattative', ['id' => $t]), 'crm-tpreventivi');
            case 'revisione': $r = crm_preventivo_revisione($id); flash('success', 'Revisione creata in bozza: cambiala e mandala. Quando parte, la versione di prima non si accetta più.'); crm_torna(crm_url('preventivi', ['id' => $r]), 'crm-pv-righe');
            case 'invia':
                $eid = crm_preventivo_invia($id, $_POST);
                $p = crm_preventivo($id);
                if ($p && $p['stato'] !== 'bozza') flash('success', 'Preventivo ' . crm_prev_numero($p) . ' mandato. Quando il cliente lo apre, lo accetta o lo rifiuta lo trovi qui e nella cronologia.');
                else {
                    $st = db()->prepare('SELECT errore FROM ' . tbl('crm_email') . ' WHERE id = ?'); $st->execute([$eid]);
                    flash('error', 'L\'email non è partita (' . ((string)$st->fetchColumn() ?: 'errore sconosciuto') . '): il preventivo resta in bozza, senza numero. Controlla Impostazioni, Configurazione email, e riprova.');
                }
                $ancora = 'crm-pv'; break;
            default: throw new InvalidArgumentException('azione sconosciuta.');
        }
    } catch (InvalidArgumentException $e) { flash('error', 'Non fatto: ' . $e->getMessage()); }
    crm_torna($id ? crm_url('preventivi', ['id' => $id]) : $base, $ancora);
}

$adminTitle = 'CRM, preventivi';

// ---------- La scheda di un preventivo ----------
if ($id) {
    $p = crm_preventivo($id);
    if (!$p) crm_non_trovato('Questo preventivo');
    $c = crm_prev_calcola($p['righe_a'], (int)$p['sconto_bp']);
    $bozza = $p['stato'] === 'bozza';
    $persona = (int)$p['contatto_id'] ? crm_persona((int)$p['contatto_id']) : null;
    $adminTitle = 'CRM, preventivo ' . crm_prev_numero($p);
    require CMS_ADMIN . '/includes/admin-header.php';
    crm_testa('preventivi');
    if ($bozza && !crm_sbloccato('vendite')) echo limiti_sblocca('vendite', ['id' => 'crm-pv-chiuso', 'titolo' => 'Per mandare il preventivo serve «Vendite»', 'testo' => 'La bozza resta qui e puoi modificarla; mandarla al cliente, che la accetta online, si sblocca con «Vendite».']); // 2.69.0
    $nome = crm_nome_persona($p); ?>
<p class="crm-briciole"><a href="<?= h(crm_url('trattative', ['id' => (int)$p['trattativa_id']])) ?>">&larr; La trattativa «<?= h(crm_vedi($p['trattativa'])) ?>»</a> &middot; <a href="<?= h($base) ?>">Tutti i preventivi</a></p>
<section class="form-card" id="crm-pv">
  <h3>Preventivo <?= h(crm_prev_numero($p)) ?><?= (int)$p['revisione'] > 1 ? ' <span class="crm-muto">(revisione ' . (int)$p['revisione'] . ')</span>' : '' ?></h3>
  <p class="crm-testata"><span class="crm-fase-etichetta crm-pv-stato-<?= h($p['stato']) ?>"><?= h(CRM_PREV_STATI[$p['stato']] ?? $p['stato']) ?></span>
    &middot; <?= h(crm_cent_testo($c['totale'])) ?> IVA compresa (<?= h(crm_cent_testo($c['imponibile'])) ?> + IVA)
    <?= $p['validita'] ? ' &middot; valido fino al ' . h(date('d/m/Y', strtotime((string)$p['validita']))) : '' ?>
    <?= (int)$p['contatto_id'] ? ' &middot; per <a href="' . h(crm_url('contatti', ['id' => (int)$p['contatto_id']])) . '">' . h($nome) . '</a>' : ' &middot; <b>senza persona</b>' ?></p>
  <?php if (!$bozza): ?>
  <ul class="crm-lista-semplice" id="crm-pv-storia">
    <li>Mandato il <?= h(date('d/m/Y H:i', strtotime((string)$p['inviato_at']))) ?></li>
    <li><?= (int)$p['viste'] ? 'Aperto dal cliente ' . (int)$p['viste'] . ' volt' . ((int)$p['viste'] === 1 ? 'a' : 'e') . ': la prima il ' . h(date('d/m/Y H:i', strtotime((string)$p['visto_at']))) . ', l\'ultima il ' . h(date('d/m/Y H:i', strtotime((string)$p['ultima_vista']))) : 'Il cliente non l\'ha ancora aperto' ?> <span class="crm-muto">(le tue aperture dal pannello non contano)</span></li>
    <?php if ($p['stato'] === 'accettato'): ?><li class="crm-si" id="crm-pv-accettato">&#10003; Accettato da <b><?= h(crm_vedi($p['deciso_nome'])) ?></b> il <?= h(date('d/m/Y H:i:s', strtotime((string)$p['deciso_at']))) ?>, dall'indirizzo <?= h($p['deciso_ip']) ?>
      <details><summary>La prova dell'accettazione</summary><p class="crm-muto">Programma usato: <?= h($p['deciso_ua']) ?><br>Impronta del testo accettato: <code><?= h($p['deciso_impronta']) ?></code><?= $p['deciso_impronta'] === $p['impronta'] ? ' (uguale a quella del preventivo mandato)' : ' (<b>diversa</b> da quella del preventivo mandato)' ?></p><pre class="crm-email-testo"><?= h(crm_vedi((string)$p['deciso_testo'])) ?></pre></details></li><?php endif; ?>
    <?php if ($p['stato'] === 'rifiutato'): ?><li class="crm-no">&#10007; Rifiutato il <?= h(date('d/m/Y H:i', strtotime((string)$p['deciso_at']))) ?><?= trim((string)$p['motivo']) !== '' ? ': «' . h(crm_vedi($p['motivo'])) . '»' : ', senza un motivo' ?></li><?php endif; ?>
    <?php if ($p['stato'] === 'scaduto'): ?><li class="crm-no">&#10007; Scaduto il <?= h(date('d/m/Y', strtotime((string)$p['validita']))) ?><?= $p['rinnovo_at'] ? '. Il cliente ha chiesto il rinnovo il ' . h(date('d/m/Y H:i', strtotime((string)$p['rinnovo_at']))) : '' ?></li><?php endif; ?>
  </ul>
  <p class="crm-azioni-riga"><a class="btn btn-secondary btn-sm" href="<?= h(crm_prev_link((string)$p['codice'])) ?>" target="_blank" rel="noopener" id="crm-pv-pagina">Apri la pagina del cliente</a>
    <label class="sr-solo" for="crm-pv-link">Il link del preventivo</label><input type="text" id="crm-pv-link" class="crm-pv-link" value="<?= h(crm_prev_link((string)$p['codice'])) ?>" readonly data-copia-se-stesso title="Clic per copiare">
  <?php if (!in_array($p['stato'], ['accettato', 'sostituito'], true)): ?>
    <form method="post" class="crm-in-linea"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-primary btn-sm" name="azione" value="revisione">Fai una revisione</button></form>
  <?php endif; ?></p>
  <p class="hint">Un preventivo mandato non si modifica più: il cliente deve poter accettare esattamente quello che ha letto. Per cambiare prezzi, righe o validità fai una revisione: quando la mandi, questa non si accetta più.</p>
  <?php endif; ?>
</section>

<?php if ($bozza): ?>
<form method="post" class="form-card crm-modulo" id="crm-pv-righe"><h3>Le righe</h3><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="azione" value="salva">
  <div class="crm-campi">
    <div class="form-group crm-largo"><label for="crm-pv-titolo">Titolo</label><input type="text" id="crm-pv-titolo" name="titolo" required maxlength="190" value="<?= h(crm_vedi($p['titolo'])) ?>" placeholder="per esempio: Sito nuovo per lo studio"></div>
  </div>
  <div class="admin-table-wrap"><table class="crm-tabella crm-pv-tabella" data-no-schede>
    <thead><tr><th scope="col">Descrizione</th><th scope="col">Quantità</th><th scope="col">Prezzo (euro, IVA esclusa)</th><th scope="col">IVA %</th><th scope="col">Sconto %</th><th scope="col">Importo</th></tr></thead>
    <tbody id="crm-pv-corpo">
    <?php $righe = $c['righe']; for ($k = 0; $k < 3; $k++) $righe[] = ['desc' => '', 'qta' => 1000, 'prezzo' => 0, 'iva' => 220, 'sconto' => 0, 'prodotto' => '', 'netto' => null, 'vuota' => true];
    foreach ($righe as $i => $r): $n = $i + 1; ?>
      <tr class="crm-pv-riga<?= !empty($r['vuota']) ? ' crm-pv-vuota' : '' ?>">
        <td><label class="sr-solo" for="crm-pv-d<?= $n ?>">Riga <?= $n ?>: descrizione</label><textarea id="crm-pv-d<?= $n ?>" name="desc[]" rows="2" maxlength="500" placeholder="per esempio: Sito di cinque pagine"><?= h(crm_vedi($r['desc'])) ?></textarea><input type="hidden" name="prodotto[]" value="<?= h($r['prodotto']) ?>"></td>
        <td><label class="sr-solo" for="crm-pv-q<?= $n ?>">Riga <?= $n ?>: quantità</label><input type="text" inputmode="decimal" id="crm-pv-q<?= $n ?>" name="qta[]" value="<?= h(crm_scalato_testo((int)$r['qta'], 3)) ?>" size="6"></td>
        <td><label class="sr-solo" for="crm-pv-p<?= $n ?>">Riga <?= $n ?>: prezzo in euro</label><input type="text" inputmode="decimal" id="crm-pv-p<?= $n ?>" name="prezzo[]" value="<?= !empty($r['vuota']) ? '' : h(crm_cent_campo((int)$r['prezzo'])) ?>" size="10" placeholder="per esempio: 1.250,00"></td>
        <td><label class="sr-solo" for="crm-pv-i<?= $n ?>">Riga <?= $n ?>: IVA</label><input type="text" inputmode="decimal" id="crm-pv-i<?= $n ?>" name="iva[]" value="<?= h(crm_scalato_testo((int)$r['iva'], 1)) ?>" size="4" list="crm-pv-aliquote"></td>
        <td><label class="sr-solo" for="crm-pv-s<?= $n ?>">Riga <?= $n ?>: sconto</label><input type="text" inputmode="decimal" id="crm-pv-s<?= $n ?>" name="sconto[]" value="<?= (int)$r['sconto'] ? h(crm_scalato_testo((int)$r['sconto'], 2)) : '' ?>" size="4" placeholder="0"></td>
        <td class="crm-pv-importo"><?= $r['netto'] !== null ? h(crm_cent_testo((int)$r['netto'])) : '<span class="crm-muto">&ndash;</span>' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <datalist id="crm-pv-aliquote"><?php foreach (CRM_PREV_ALIQUOTE as $a): ?><option value="<?= h(crm_scalato_testo($a, 1)) ?>"></option><?php endforeach; ?></datalist>
  <p><button type="button" class="btn btn-secondary btn-sm" data-crm-pv-riga hidden>+ Aggiungi una riga</button> <span class="hint">Le righe vuote non entrano. I totali si ricalcolano quando salvi.</span></p>
  <div class="crm-campi">
    <div class="form-group"><label for="crm-pv-sc">Sconto sul totale, in % (facoltativo)</label><input type="text" inputmode="decimal" id="crm-pv-sc" name="sconto_tot" value="<?= (int)$p['sconto_bp'] ? h(crm_scalato_testo((int)$p['sconto_bp'], 2)) : '' ?>" placeholder="per esempio: 5"></div>
    <div class="form-group"><label for="crm-pv-val">Valido fino al</label><input type="date" id="crm-pv-val" name="validita" required value="<?= h((string)$p['validita']) ?>"></div>
    <div class="form-group crm-largo"><label for="crm-pv-note">Note per il cliente (facoltative)</label><textarea id="crm-pv-note" name="note" rows="3" maxlength="5000" placeholder="per esempio: i testi delle pagine li forniamo noi"><?= h(crm_vedi($p['note'])) ?></textarea></div>
    <div class="form-group crm-largo"><label for="crm-pv-cond">Condizioni</label><textarea id="crm-pv-cond" name="condizioni" rows="4" maxlength="5000"><?= h(crm_vedi($p['condizioni'])) ?></textarea><p class="hint">Quelle di partenza si cambiano in Impostazioni del CRM. Il cliente le accetta insieme al preventivo.</p></div>
  </div>
  <dl class="crm-pv-totali" id="crm-pv-totali"><?php if ((int)$p['sconto_bp']): ?><dt>Sconto sul totale</dt><dd>-<?= h(crm_cent_testo($c['sconto'])) ?></dd><?php endif; ?><dt>Imponibile</dt><dd><?= h(crm_cent_testo($c['imponibile'])) ?></dd><dt>IVA</dt><dd><?= h(crm_cent_testo($c['iva'])) ?></dd><dt><b>Totale</b></dt><dd><b><?= h(crm_cent_testo($c['totale'])) ?></b></dd></dl>
  <p><button type="submit" class="btn btn-primary">Salva la bozza</button></p>
</form>

<?php $cat = crm_catalogo('', 300); ?>
<section class="form-card" id="crm-pv-prodotti"><h3>Righe dai prodotti</h3>
  <?php if (!$cat): ?><p class="crm-vuoto">Con l'addon <b>Vetrina prodotti</b> acceso puoi prendere le righe dai prodotti del negozio (nome, prezzo e IVA). Senza, scrivi le righe a mano qui sopra.</p>
  <?php else: ?>
  <form method="post" class="crm-riga-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <label for="crm-pv-prod">Prodotto</label><select id="crm-pv-prod" name="prodotto"><?php foreach ($cat as $x): ?><option value="<?= h($x['id']) ?>"><?= h($x['nome'] . ' (' . crm_cent_testo($x['prezzo_cent']) . ' + IVA ' . crm_scalato_testo($x['aliquota10'], 1) . '%)') ?></option><?php endforeach; ?></select>
    <label for="crm-pv-pq">Quantità</label><input type="text" inputmode="decimal" id="crm-pv-pq" name="qta_prodotto" value="1" size="5">
    <button class="btn btn-secondary btn-sm" name="azione" value="prodotto">Aggiungi la riga</button></form>
  <p class="hint">Il prezzo è quello del negozio senza IVA (il negozio lo mostra IVA compresa). Salva prima le righe che hai cambiato: la riga nuova va in fondo a quelle salvate.</p>
  <?php endif; ?>
</section>

<?php $mittenti = crm_email_mittenti(); [$puo, $perche] = $persona ? crm_email_puo($persona) : [false, 'La trattativa non ha una persona: aggiungila nella scheda della trattativa per poterle mandare il preventivo.'];
$link = crm_prev_link('CODICE'); ?>
<section class="form-card" id="crm-pv-manda"><h3>Manda al cliente</h3>
  <?php if (!$puo): ?><p class="crm-avviso" role="status"><?= h($perche) ?></p>
  <?php elseif (!$mittenti): ?><p class="crm-avviso" role="status">Per mandarlo serve l'indirizzo del mittente del sito: lo trovi in Impostazioni, Configurazione email.</p>
  <?php elseif (!$p['righe_a']): ?><p class="crm-vuoto">Prima scrivi almeno una riga e salva la bozza.</p>
  <?php else: $codice = crm_prev_codice($id); $link = crm_prev_link($codice); ?>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="azione" value="invia">
    <p class="hint">Parte con l'email 1:1 del CRM, dal tuo nome, con il link alla pagina del preventivo. Dopo l'invio il preventivo prende il suo numero e non si modifica più.</p>
    <div class="crm-campi">
      <div class="form-group"><label for="crm-pv-a">A</label><input type="text" id="crm-pv-a" value="<?= h(crm_nome_persona($persona) . ' <' . $persona['email'] . '>') ?>" readonly></div>
      <div class="form-group"><label for="crm-pv-da">Da</label><select id="crm-pv-da" name="mittente"><?php foreach ($mittenti as $k => $m): ?><option value="<?= h($k) ?>"><?= h(crm_email_nome_utente(crm_uid()) . ' <' . $m[0] . '>') ?></option><?php endforeach; ?></select></div>
      <div class="form-group crm-largo"><label for="crm-pv-ogg">Oggetto</label><input type="text" id="crm-pv-ogg" name="oggetto" required maxlength="200" value="<?= h('Preventivo: ' . crm_vedi($p['titolo'])) ?>"></div>
      <div class="form-group crm-largo"><label for="crm-pv-testo">Testo</label><textarea id="crm-pv-testo" name="testo" required rows="10" maxlength="50000" aria-describedby="crm-pv-testo-a"><?= h(crm_prev_testo_email($p + ['nome' => $persona['nome']], $link)) ?></textarea><p class="hint" id="crm-pv-testo-a">Cambia il testo come vuoi: se togli il link, lo rimettiamo in fondo.</p></div>
    </div>
    <button type="submit" class="btn btn-primary" data-conferma="Mandare il preventivo a <?= h($persona['email']) ?>? Dopo l'invio non si modifica più." data-conferma-ok="Manda il preventivo">Manda il preventivo</button>
  </form>
  <?php endif; ?>
</section>
<form method="post" class="crm-elimina"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button type="submit" class="btn btn-danger btn-sm" name="azione" value="elimina" data-conferma="Cancellare la bozza del preventivo? Non ha ancora un numero." data-conferma-ok="Cancella la bozza" data-conferma-pericolo>Cancella la bozza</button></form>

<?php else: ?>
<section class="form-card" id="crm-pv-voci"><h3>Le righe</h3>
  <div class="admin-table-wrap"><table class="crm-tabella"><thead><tr><th scope="col">Descrizione</th><th scope="col">Quantità</th><th scope="col">Prezzo</th><th scope="col">IVA</th><th scope="col">Sconto</th><th scope="col">Importo</th></tr></thead><tbody>
  <?php foreach ($c['righe'] as $r): ?><tr><td><?= nl2br(h(crm_vedi($r['desc']))) ?></td><td><?= h(crm_scalato_testo((int)$r['qta'], 3)) ?></td><td><?= h(crm_cent_testo((int)$r['prezzo'])) ?></td><td><?= h(crm_scalato_testo((int)$r['iva'], 1)) ?>%</td><td><?= (int)$r['sconto'] ? h(crm_scalato_testo((int)$r['sconto'], 2)) . '%' : '&ndash;' ?></td><td><?= h(crm_cent_testo((int)$r['netto'])) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <dl class="crm-pv-totali"><?php if ((int)$p['sconto_bp']): ?><dt>Sconto sul totale <?= h(crm_scalato_testo((int)$p['sconto_bp'], 2)) ?>%</dt><dd>-<?= h(crm_cent_testo($c['sconto'])) ?></dd><?php endif; ?><dt>Imponibile</dt><dd><?= h(crm_cent_testo($c['imponibile'])) ?></dd><dt>IVA</dt><dd><?= h(crm_cent_testo($c['iva'])) ?></dd><dt><b>Totale</b></dt><dd><b><?= h(crm_cent_testo($c['totale'])) ?></b></dd></dl>
  <?php if (trim((string)$p['note']) !== ''): ?><p><b>Note:</b> <?= nl2br(h(crm_vedi($p['note']))) ?></p><?php endif; ?>
  <?php if (trim((string)$p['condizioni']) !== ''): ?><p><b>Condizioni:</b> <?= nl2br(h(crm_vedi($p['condizioni']))) ?></p><?php endif; ?>
</section>
<?php endif; ?>
<?php crm_script(); require CMS_ADMIN . '/includes/admin-footer.php'; return;
}

// ---------- L'elenco ----------
$stato = is_string($_GET['stato'] ?? null) && isset(CRM_PREV_STATI[$_GET['stato']]) ? $_GET['stato'] : '';
$el = crm_preventivi_elenco($stato);
require CMS_ADMIN . '/includes/admin-header.php';
crm_testa('preventivi');
// 2.69.0: senza «Vendite» i preventivi già mandati si vedono e restano accettabili; i nuovi non partono (includes/limiti.php del nucleo).
if (!crm_sbloccato('vendite')) echo limiti_sblocca('vendite', ['id' => 'crm-pv-chiusi', 'titolo' => 'Preventivi che il cliente accetta online', 'testo' => 'Crei il preventivo dalla trattativa, lo mandi con un link e il cliente lo accetta dal telefono, con la prova dell\'accettazione. Si sblocca con «Vendite»: i preventivi già mandati restano accettabili anche senza.']); ?>
<div class="crm-testa-elenco"><p class="hint">I preventivi <?= crm_admin() ? 'di tutte le trattative' : 'delle tue trattative' ?>. Un preventivo nuovo si crea dalla scheda di una trattativa, con "Crea un preventivo".</p></div>
<nav class="crm-viste" aria-label="Stato dei preventivi"><a href="<?= h($base) ?>"<?= $stato === '' ? ' aria-current="page"' : '' ?>>Tutti</a><?php foreach (CRM_PREV_STATI as $k => $v): ?> <a href="<?= h(crm_url('preventivi', ['stato' => $k])) ?>"<?= $stato === $k ? ' aria-current="page"' : '' ?>><?= h($v) ?></a><?php endforeach; ?></nav>
<?php if (!$el): ?>
<p class="crm-vuoto"><?= $stato !== '' ? 'Nessun preventivo in questo stato: guarda in "Tutti".' : 'Ancora nessun preventivo. Apri una trattativa in Trattative e premi "Crea un preventivo".' ?></p>
<?php else: ?>
<div class="admin-table-wrap"><table class="crm-tabella" id="crm-pv-elenco">
  <thead><tr><th scope="col">Numero</th><th scope="col">Titolo</th><th scope="col">Per</th><th scope="col">Totale</th><th scope="col">Stato</th><th scope="col">Valido fino al</th></tr></thead>
  <tbody><?php foreach ($el as $r): ?>
    <tr><td><a href="<?= h(crm_url('preventivi', ['id' => (int)$r['id']])) ?>"><b><?= h(crm_prev_numero($r)) ?></b></a></td><td><?= h(crm_vedi($r['titolo'])) ?><br><span class="crm-muto"><?= h(crm_vedi($r['trattativa'])) ?></span></td><td><?= h(crm_nome_persona($r)) ?></td><td><?= h(crm_cent_testo(crm_dec_cent($r['totale']))) ?></td><td><span class="crm-fase-etichetta crm-pv-stato-<?= h($r['stato']) ?>"><?= h(CRM_PREV_STATI[$r['stato']] ?? $r['stato']) ?></span><?= (int)$r['viste'] ? '<br><span class="crm-muto">aperto ' . (int)$r['viste'] . ' volt' . ((int)$r['viste'] === 1 ? 'a' : 'e') . '</span>' : '' ?></td><td><?= $r['validita'] ? h(date('d/m/Y', strtotime((string)$r['validita']))) : '' ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
<?php endif; ?>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
