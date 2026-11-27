<?php
/**
 * Pannello, Newsletter e form > CRM Ads Evolution (addon crm-ads-evolution, 2.41.0): l'indirizzo e il segreto copiati dal CRM
 * (il segreto e il token dell'indirizzo non si rivedono mai), l'interruttore, "Manda un contatto di prova", il registro degli
 * invii con Riprova. addon-pagina.php ha già controllato l'accesso: solo amministratore.
 */
require_once __DIR__ . '/crm.php';
crm_schema();
$_crmUrl = 'addon-pagina.php?a=crm-ads-evolution&p=collegamento';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    $admin = (string)($_SESSION['admin_username'] ?? '');
    $uid = (int)($_SESSION['admin_user_id'] ?? 0);
    $ancora = '';
    try {
        if ($azione === 'salva') {
            flash('success', crm_salva($_POST));
            sicurezza_log('impostazioni', $admin, $uid, 'CRM Ads Evolution: collegamento salvato (' . (crm_cfg()['attivo'] ? 'acceso' : 'spento') . ')');
        } elseif ($azione === 'prova') {
            $c = crm_cfg();
            if ($c['url'] === '' || $c['segreto'] === '') throw new InvalidArgumentException('prima incolla l\'indirizzo e il segreto del CRM e premi "Salva il collegamento".');
            $r = crm_prova();
            if (($r['stato'] ?? '') === 'inviato') flash('success', 'Collegamento riuscito: il CRM ha ricevuto il contatto di prova (e non lo ha salvato fra i contatti).');
            else flash('error', 'Il collegamento non funziona: ' . preg_replace('/^risposta \d+: /', '', (string)($r['risposta'] ?? 'nessuna risposta.')) . (($r['codice'] ?? 0) ? ' (risposta ' . (int)$r['codice'] . ' del CRM)' : ''));
            $ancora = 'prova';
        } elseif ($azione === 'riprova') {
            $id = is_string($_POST['id'] ?? null) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : 0;
            if (!crm_cfg()['attivo']) throw new InvalidArgumentException('l\'invio al CRM è spento: accendilo qui sopra, poi premi Riprova.');
            $r = $id ? crm_riprova($id) : null;
            if (!$r) throw new InvalidArgumentException('questo invio non si può rimandare (è già consegnato, è una prova, o i suoi dati sono stati tolti dopo 30 giorni).');
            if ($r['stato'] === 'inviato') flash('success', 'Consegnato al CRM: ' . preg_replace('/^risposta \d+: /', '', (string)$r['risposta']) . '.');
            else flash('error', 'Non ancora consegnato: ' . preg_replace('/^risposta \d+: /', '', (string)$r['risposta']) . ($r['stato'] === 'in_coda' ? ' Riprovo da solo con il cron.' : ''));
            $ancora = 'registro';
        } else {
            throw new InvalidArgumentException('azione sconosciuta.');
        }
    } catch (InvalidArgumentException $e) {
        flash('error', ($azione === 'salva' ? 'Non salvato: ' : 'Non riuscito: ') . $e->getMessage());
        if ($azione !== 'salva') $ancora = $azione === 'riprova' ? 'registro' : 'prova';
    }
    header('Location: ' . $_crmUrl . ($ancora !== '' ? '#' . $ancora : ''));
    exit;
}

$c = crm_cfg();
$fine = crm_segreto_coda($c);
$fStato = array_key_exists((string)($_GET['stato'] ?? ''), CRM_STATI) ? (string)$_GET['stato'] : '';
$righe = crm_registro(100, $fStato);
$conti = crm_conteggi();
$ultimaProva = db()->query('SELECT stato, risposta, codice, creato FROM ' . tbl('crm_ads_coda') . ' WHERE prova = 1 ORDER BY id DESC LIMIT 1')->fetch();
crm_segna_visti();
$adminTitle = 'CRM Ads Evolution';
require CMS_ADMIN . '/includes/admin-header.php';
$segni = ['inviato' => '&#10003;', 'in_coda' => '&#8635;', 'errore' => '&#10007;', 'spento' => '!', 'non_consegnato' => '&#10007;'];
$nomiTipo = ['form' => 'Form', 'prenotazione_richiesta' => 'Richiesta di prenotazione', 'prenotazione' => 'Prenotazione', 'newsletter' => 'Newsletter', 'test' => 'Test', 'evento' => 'Evento', 'download' => 'Download'];
?>
<style>
.crm-griglia{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:1.25rem;align-items:start}.crm-griglia>*{min-width:0}
@media(max-width:1000px){.crm-griglia{grid-template-columns:1fr}}
#crm-form input[type=text],#crm-form input[type=password],#crm-form input[type=url]{width:100%;max-width:100%;box-sizing:border-box;font-family:monospace}
.crm-spunta{display:flex;gap:.5rem;align-items:center;font-weight:400;margin:.8rem 0}
.crm-stato{display:inline-flex;gap:.35rem;align-items:center;padding:.15rem .55rem;border-radius:999px;font-size:.82rem;font-weight:600;border:1px solid var(--border)}
.crm-stato-inviato{background:var(--sage-light);color:var(--successo-testo);border-color:var(--successo-bordo)}
.crm-stato-in_coda{background:var(--info-chiaro);color:var(--info-testo);border-color:var(--info-bordo)}
.crm-stato-errore,.crm-stato-non_consegnato{background:var(--errore-chiaro);color:var(--errore-testo);border-color:var(--errore-bordo)}
.crm-stato-spento{background:var(--mustard-light);color:var(--attenzione-testo);border-color:var(--attenzione-bordo)}
.crm-acceso{padding:.6rem .8rem;border-radius:8px;margin:0 0 .9rem;font-size:.9rem}
.crm-acceso.si{background:var(--sage-light);color:var(--successo-testo)}.crm-acceso.no{background:var(--mustard-light);color:var(--attenzione-testo)}
.crm-conti{display:flex;flex-wrap:wrap;gap:.5rem;margin:0 0 .9rem}
.crm-conti a{text-decoration:none}
.crm-filtro{display:flex;gap:.6rem;flex-wrap:wrap;align-items:flex-end;margin-bottom:.8rem}
.crm-risposta{font-size:.85rem;word-break:break-word}
[hidden]{display:none!important}
</style>
<p style="max-width:62rem">Ogni volta che un visitatore compila un form del sito e spunta la privacy (contatti, richiesta di prenotazione, iscrizione alla
newsletter, test, iscrizione a un evento, prenotazione, download), i suoi dati arrivano anche nel tuo CRM Ads Evolution. Il CRM crea il contatto o lo ritrova
dalla stessa email, mette i campi del form nei suoi campi e segna cosa ha compilato e su quale sito.</p>
<div class="crm-griglia">
  <form method="post" class="form-card" id="crm-form" autocomplete="off"><?= csrf_field() ?>
    <h3>Collegamento con il CRM</h3>
    <p class="crm-acceso <?= crm_pronto($c) ? 'si' : 'no' ?>" id="crm-stato-collegamento" role="status"><?= crm_pronto($c) ? '&#10003; Acceso: i form del sito vanno al CRM.' : ($c['url'] !== '' && $c['segreto'] !== '' ? '! Spento: i form non vanno al CRM finché non spunti la casella qui sotto.' : '! Non ancora collegato: incolla l\'indirizzo e il segreto copiati dal CRM.') ?></p>
    <details class="pn-aiuto"<?= $c['url'] === '' ? ' open' : '' ?>><summary>Dove trovo indirizzo e segreto</summary>
      <ol>
        <li>Entra nel CRM Ads Evolution con un utente amministratore.</li>
        <li>Apri <b>Integrazioni</b>, poi <b>plumeCMS</b>.</li>
        <li>Premi <b>Copia</b> accanto all'indirizzo e incollalo qui sotto in "Indirizzo del CRM".</li>
        <li>Premi <b>Copia</b> accanto al segreto e incollalo in "Segreto".</li>
        <li>Spunta "Manda i form al CRM" e premi <b>Salva il collegamento</b>. Poi premi "Manda un contatto di prova".</li>
      </ol>
    </details>
    <div class="form-group">
      <label for="crm-url">Indirizzo del CRM</label>
      <input type="url" id="crm-url" name="url" value="" maxlength="500" spellcheck="false" placeholder="<?= $c['url'] !== '' ? 'Salvato: lascialo vuoto per non cambiarlo' : 'per esempio https://crm.esempio.it/api/webhook_plumecms.php?token=...' ?>" aria-describedby="crm-url-aiuto">
      <p class="hint" id="crm-url-aiuto"><?= $c['url'] !== '' ? 'Salvato: <b>' . h(crm_url_breve($c['url'])) . '</b>. Il token nell\'indirizzo non si mostra più. Per cambiarlo incolla quello nuovo.' : 'Comincia con https://. Si incolla intero, con il pezzo "?token=" in fondo.' ?></p>
    </div>
    <div class="form-group">
      <label for="crm-segreto">Segreto</label>
      <input type="password" id="crm-segreto" name="segreto" value="" maxlength="200" autocomplete="new-password" spellcheck="false" placeholder="<?= $fine !== '' ? 'Salvato: lascialo vuoto per non cambiarlo' : 'le 64 lettere e cifre copiate dal CRM' ?>" aria-describedby="crm-segreto-aiuto">
      <p class="hint" id="crm-segreto-aiuto"><?= $fine !== '' ? 'Salvato cifrato, finisce con <b>…' . h($fine) . '</b>. Non si mostra più intero.' : 'Si salva cifrato e non si mostra più.' ?></p>
    </div>
    <label class="crm-spunta"><input type="checkbox" name="attivo" value="1" id="crm-attivo"<?= $c['attivo'] ? ' checked' : '' ?>> Manda i form al CRM</label>
    <button class="btn btn-primary" type="submit" name="azione" value="salva" id="crm-salva">Salva il collegamento</button>
  </form>
  <div>
    <form method="post" class="form-card" id="prova"><?= csrf_field() ?>
      <h3>Prova il collegamento</h3>
      <p>Manda al CRM un contatto finto ("Prova plumeCMS"). Il CRM controlla indirizzo e segreto e risponde, ma non lo salva fra i contatti.</p>
      <?php if ($ultimaProva): ?><p id="crm-ultima-prova">Ultima prova, il <?= h(date('d/m/Y H:i', strtotime((string)$ultimaProva['creato']))) ?>:
        <span class="crm-stato crm-stato-<?= h($ultimaProva['stato'] === 'inviato' ? 'inviato' : 'errore') ?>"><?= $ultimaProva['stato'] === 'inviato' ? '&#10003; riuscita' : '&#10007; non riuscita' ?></span>
        <span class="crm-risposta"><?= h((string)$ultimaProva['risposta']) ?></span></p><?php endif; ?>
      <button class="btn btn-secondary" type="submit" name="azione" value="prova" id="crm-prova"<?= $c['url'] === '' || $c['segreto'] === '' ? ' disabled aria-describedby="crm-prova-perche"' : '' ?>>Manda un contatto di prova</button>
      <?php if ($c['url'] === '' || $c['segreto'] === ''): ?><p class="hint" id="crm-prova-perche">Si accende quando indirizzo e segreto sono salvati.</p><?php endif; ?>
    </form>
    <div class="form-card">
      <h3>Cosa arriva al CRM</h3>
      <ul>
        <li><b>Il contatto</b>: nome, cognome, email, telefono e azienda.</li>
        <li><b>Gli altri campi</b> del form, con il nome che vede il visitatore (per esempio "Quanti coperti?"). Il CRM li mette nei suoi campi, o ne crea di nuovi con quel nome.</li>
        <li><b>La privacy</b>: il testo della casella e l'ora in cui è stata spuntata. Chi non spunta la privacy non può mandare il form, e al CRM non arriva niente.</li>
        <li><b>Il sito</b>: nome e indirizzo, così con più siti collegati allo stesso CRM sai da dove arriva.</li>
      </ul>
      <p class="hint">Se il CRM non risponde, il sito riprova da solo dopo 1, 5, 15 e 60 minuti, poi dopo 6 e 24 ore. Il visitatore non aspetta: vede subito il suo grazie.</p>
    </div>
  </div>
</div>
<div class="form-card" id="registro">
  <h3>Registro degli invii</h3>
  <div class="crm-conti" aria-label="Quanti invii per esito">
    <?php foreach (CRM_STATI as $k => $nomeS): ?><a href="<?= h($_crmUrl . '&stato=' . $k) ?>#registro" class="crm-stato crm-stato-<?= h($k) ?>"><span aria-hidden="true"><?= $segni[$k] ?></span> <?= h($nomeS) ?>: <?= (int)$conti[$k] ?></a><?php endforeach; ?>
  </div>
  <form method="get" class="crm-filtro">
    <input type="hidden" name="a" value="crm-ads-evolution"><input type="hidden" name="p" value="collegamento">
    <div class="form-group"><label for="crm-f-stato">Esito</label><select name="stato" id="crm-f-stato"><option value="">Tutti</option><?php foreach (CRM_STATI as $k => $nomeS): ?><option value="<?= h($k) ?>"<?= $k === $fStato ? ' selected' : '' ?>><?= h($nomeS) ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-secondary btn-sm" type="submit">Filtra</button>
  </form>
  <?php if (!$righe): ?>
  <div class="empty-state"><?= $fStato !== '' ? 'Nessun invio con questo esito: scegli "Tutti" nel filtro.' : 'Ancora nessun invio. Quando un visitatore compila un form del sito, qui compare l\'invio al CRM con il suo esito. Per provare subito premi "Manda un contatto di prova".' ?></div>
  <?php else: ?>
  <table class="table" id="crm-registro">
    <thead><tr><th>Quando</th><th>Form</th><th>Email</th><th>Esito</th><th>Tentativi</th><th>Risposta del CRM</th><th>Azione</th></tr></thead>
    <tbody>
    <?php foreach ($righe as $r): ?>
    <tr data-invio="<?= h((string)$r['invio_id']) ?>">
      <td><?= h(date('d/m/Y H:i', strtotime((string)$r['creato']))) ?></td>
      <td><?= (int)$r['prova'] ? '<i>Prova del collegamento</i>' : h((string)$r['form']) . '<br><span class="hint">' . h($nomiTipo[$r['tipo']] ?? (string)$r['tipo']) . '</span>' ?></td>
      <td><?= h((string)$r['email']) ?></td>
      <td><span class="crm-stato crm-stato-<?= h((string)$r['stato']) ?>"><span aria-hidden="true"><?= $segni[$r['stato']] ?? '' ?></span> <?= h(CRM_STATI[$r['stato']] ?? (string)$r['stato']) ?></span>
        <?php if ($r['stato'] === 'in_coda' && $r['prossimo']): ?><br><span class="hint">nuovo tentativo dalle <?= h(date('d/m H:i', strtotime((string)$r['prossimo']))) ?></span><?php endif; ?></td>
      <td><?= (int)$r['tentativi'] ?></td>
      <td class="crm-risposta"><?= h((string)$r['risposta']) ?></td>
      <td><?php if (!(int)$r['prova'] && (int)$r['ha_corpo'] && $r['stato'] !== 'inviato'): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-secondary btn-sm" type="submit" name="azione" value="riprova">Riprova adesso</button></form>
      <?php else: ?>&ndash;<?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="hint">Gli ultimi 100 invii. Il registro tiene sei mesi; i dati di un invio consegnato si tolgono dopo 30 giorni (resta la riga).</p>
  <?php endif; ?>
</div>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
