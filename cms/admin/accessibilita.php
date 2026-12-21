<?php
/**
 * Impostazioni > Accessibilità (3.16.0, manuale tecnico 107): il controllo delle pagine pubblicate (punteggio, problemi per
 * pagina con il link all'editor sul widget, storico), "Controlla adesso" a pezzi (la pagina continua da sola, admin/assets/
 * contatti.js, data-nl-giro), il controllo da solo una volta a settimana, la scheda guidata della dichiarazione di
 * accessibilità e il rapporto per il cliente (accessibilita-rapporto.php). Motore in includes/accessibilita.php. Solo per
 * l'amministratore.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/accessibilita.php';
require_admin();
$adminTitle = 'Accessibilità';

// Un pezzo del controllo, chiesto dalla pagina (data-nl-giro): risposta JSON.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['azione'] ?? '') === 'passo') {
    // Senza JavaScript (il pulsante "Continua il controllo"): un pezzo e di nuovo la pagina.
    if (!str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
        verify_csrf();
        @set_time_limit(120);
        try { acc_giro_passo(ACC_SECONDI); } catch (Throwable $e) { error_log('accessibilità, passo: ' . $e->getMessage()); flash('error', 'Il pezzo del controllo non è andato a buon fine: riprova.'); }
        header('Location: accessibilita.php#acc-giro', true, 303); exit;
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if (!csrf_ok()) { http_response_code(403); echo json_encode(['errore' => 'La sessione è scaduta: ricarica la pagina.']); exit; }
    session_write_close();
    @ignore_user_abort(true);
    @set_time_limit(120);
    ob_start();
    try {
        $r = acc_giro_passo(ACC_SECONDI);
        $r = $r ? $r + ['testo' => $r['finito'] ? 'Controllo finito' : 'Controllate ' . $r['fatte'] . ' di ' . $r['totale']] : ['finito' => true, 'fatte' => 1, 'totale' => 1];
    } catch (Throwable $e) { error_log('accessibilità, passo: ' . $e->getMessage()); $r = ['errore' => 'Il pezzo del controllo non è andato a buon fine.']; }
    ob_end_clean();
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
    exit;
}

$errDich = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    $autore = (string)(current_user()['username'] ?? '');
    try {
        if ($azione === 'controlla') {
            if (!acc_permesso(true)) flash('error', 'Hai già fatto sei controlli negli ultimi dieci minuti: aspetta qualche minuto e riprova.');
            else { acc_giro_avvia('pannello'); header('Location: accessibilita.php?avvia=1#acc-giro', true, 303); exit; }
        } elseif ($azione === 'auto') {
            save_setting('accessibilita_auto', !empty($_POST['auto']) ? '1' : '0');
            flash('success', !empty($_POST['auto']) ? 'Il sito si controlla da solo una volta a settimana.' : 'Controllo settimanale spento: il sito si controlla solo quando premi "Controlla adesso".');
        } elseif ($azione === 'dich_salva' || $azione === 'dich_genera') {
            $errDich = acc_dich_salva(is_array($_POST['dc'] ?? null) ? array_map(fn($x) => is_scalar($x) ? (string)$x : '', $_POST['dc']) : []);
            if ($errDich === '') {
                if ($azione === 'dich_genera') {
                    $prima = acc_dich_pagina();
                    $id = acc_dich_genera($autore);
                    $pag = acc_dich_pagina($id);
                    flash('success', !$prima ? 'Dichiarazione creata in bozza: aprila, rileggila e pubblicala quando è pronta.'
                        : (($pag['status'] ?? '') === 'published' ? 'Dichiarazione aggiornata e pubblicata. La versione di prima resta fra le versioni dell\'editor.' : 'Dichiarazione aggiornata: è ancora in bozza.'));
                } else flash('success', 'Dati della dichiarazione salvati.');
                header('Location: accessibilita.php#acc-dich', true, 303); exit;
            }
        }
    } catch (Throwable $e) {
        error_log('accessibilità: ' . $e->getMessage());
        flash('error', 'L\'operazione non è riuscita: riprova fra qualche minuto.');
    }
    if ($errDich === '') { header('Location: accessibilita.php', true, 303); exit; }
}

$giro = acc_giro_stato();
$u = acc_ultimo();
$prima = acc_ultimo(1);
$storico = acc_storico(12);
$voci = $u ? acc_pagine((int)$u['id']) : [];
$conProblemi = array_values(array_filter($voci, fn($v) => count(array_filter($v['problemi'], fn($p) => isset(ACC_PESI[$p['g']]))) > 0));
$peggio = acc_peggiorato($u, $prima);
$dich = acc_dich_dati();
if ($errDich !== '' && is_array($_POST['dc'] ?? null)) foreach ($dich as $k => $v) if (isset($_POST['dc'][$k]) && is_scalar($_POST['dc'][$k])) $dich[$k] = (string)$_POST['dc'][$k];
$dichPag = acc_dich_pagina();
$suggerito = acc_stato_suggerito($u);
$forms = [];
if (is_file(dirname(__DIR__) . '/includes/form.php')) { require_once dirname(__DIR__) . '/includes/form.php'; try { $forms = form_tutti(); } catch (Throwable $e) { $forms = []; } }
$gravita = ['s' => 'acc-g-s', 'm' => 'acc-g-m', 'l' => 'acc-g-l'];
$data = fn($d) => $d ? date('d/m/Y \a\l\l\e H:i', strtotime((string)$d)) : '';

require_once __DIR__ . '/includes/admin-header.php';
?>
<div class="acc" style="max-width:1000px">
<p class="hint" style="margin-top:0">Il sito controlla le pagine pubblicate, header, footer e popup come le vede chi le visita, e ti dice cosa sistemare perché le possa usare chiunque: anche chi vede poco, chi non vede, chi non sente o chi usa solo la tastiera.
<b>I controlli automatici non coprono tutti i criteri delle WCAG 2.1 AA</b>: alcune cose (se un testo alternativo descrive davvero la foto, se il sito si usa bene con un lettore di schermo) si verificano solo a mano.</p>

<?php if ($giro): ?>
<section class="form-card" id="acc-giro" data-nl-giro="accessibilita.php" data-azione="passo" data-csrf="<?= h(csrf_token()) ?>">
  <h3>Controllo in corso</h3>
  <p data-nl-testo>Controllate <?= (int)$giro['i'] ?> di <?= count($giro['elenco']) ?>.</p>
  <div class="acc-barra" role="progressbar" aria-label="Avanzamento del controllo" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int)round($giro['i'] * 100 / max(1, count($giro['elenco']))) ?>" data-nl-barra><span style="width:<?= (int)round($giro['i'] * 100 / max(1, count($giro['elenco']))) ?>%"></span></div>
  <p class="hint">Il controllo va a pezzi, per non fermare il sito: la pagina continua da sola. Puoi anche chiuderla: lo finisce il sito nei giri successivi.</p>
  <p class="acc-errore" data-nl-errore hidden></p>
  <button type="button" class="btn btn-secondary btn-sm" data-nl-riprendi hidden>Riprendi</button>
  <noscript><form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="passo"><button class="btn btn-primary btn-sm" type="submit">Continua il controllo</button></form></noscript>
</section>
<?php endif; ?>

<?php if ($peggio !== ''): ?>
<div class="flash flash-error" id="acc-peggio" role="status"><b>L'accessibilità è peggiorata rispetto al controllo prima.</b> <?= h($peggio) ?> Guarda qui sotto le pagine con i problemi seri.</div>
<?php endif; ?>

<section class="form-card" id="acc-oggi">
  <h3>Il sito oggi</h3>
  <?php if (!$u): ?>
  <p class="hint" style="margin-top:0">Ancora nessun controllo finito. Premi "Controlla adesso": su un sito con molte pagine ci vuole qualche minuto.</p>
  <?php else: ?>
  <div class="acc-numeri">
    <div class="acc-voto <?= (int)$u['punteggio'] >= 90 ? 'acc-ok' : ((int)$u['punteggio'] >= 70 ? 'acc-att' : 'acc-no') ?>" id="acc-punteggio"><b><?= (int)$u['punteggio'] ?></b><span>su 100</span></div>
    <ul class="acc-conti">
      <li><b id="acc-seri"><?= (int)$u['seri'] ?></b> <span class="acc-g-s">problemi seri</span></li>
      <li><b id="acc-medi"><?= (int)$u['medi'] ?></b> <span class="acc-g-m">da sistemare</span></li>
      <li><b id="acc-lievi"><?= (int)$u['lievi'] ?></b> <span class="acc-g-l">da guardare</span></li>
      <li><b><?= (int)$u['voci'] ?></b> pagine e parti controllate</li>
    </ul>
  </div>
  <p class="hint">Ultimo controllo il <?= h($data($u['fine'] ?: $u['quando'])) ?>, <?= $u['da'] === 'pannello' ? 'fatto da qui' : 'fatto da solo' ?><?php if ($prima): ?>; quello prima dava <?= (int)$prima['punteggio'] ?> su 100<?php endif; ?>.
  Il punteggio è una misura dei problemi trovati dalla macchina, non un certificato.</p>
  <?php endif; ?>
  <div class="acc-azioni">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="controlla"><button class="btn btn-primary btn-sm" type="submit" id="acc-controlla"<?= $giro ? ' disabled' : '' ?>>Controlla adesso</button></form>
    <?php if ($u): ?><a class="btn btn-secondary btn-sm" href="accessibilita-rapporto.php" id="acc-rapporto">Rapporto per il cliente</a><?php endif; ?>
  </div>
</section>

<?php if ($u): ?>
<section class="form-card" id="acc-problemi">
  <h3>Cosa sistemare</h3>
  <?php $sitoProb = array_values(array_filter((array)$u['sito'], fn($p) => isset(ACC_PESI[$p['g'] ?? '']))); $sitoInfo = array_values(array_filter((array)$u['sito'], fn($p) => ($p['g'] ?? '') === 'info')); ?>
  <?php if (!$conProblemi && !$sitoProb): ?>
  <p class="acc-ok" id="acc-tutto-ok"><b>Nessun problema trovato dai controlli automatici.</b> Ricordati la verifica a mano: prova il sito con la sola tastiera e leggi i testi alternativi delle foto.</p>
  <?php endif; ?>
  <?php foreach ($sitoProb as $p): $c = ACC_CODICI[$p['c']] ?? null; if (!$c) continue; ?>
  <div class="acc-voce" data-codice="<?= h($p['c']) ?>"><p><b class="<?= $gravita[$p['g']] ?? '' ?>"><?= h(ACC_GRAVITA[$p['g']] ?? '') ?>:</b> <?= h($c[0]) ?> (tutto il sito)<?= $p['d'] !== '' ? ', ' . h($p['d']) : '' ?></p>
    <p class="hint"><?= h($c[2]) ?> <b>Come si sistema:</b> <?= h($c[3]) ?></p></div>
  <?php endforeach; ?>
  <?php if ($sitoInfo): ?><p class="hint" id="acc-corretti">Corretti da soli sul sito (Stile del sito, contrasto): <?= h(implode('; ', array_map(fn($p) => $p['d'], $sitoInfo))) ?>.</p><?php endif; ?>

  <?php foreach (array_slice($conProblemi, 0, 60) as $v): $prob = array_values(array_filter($v['problemi'], fn($p) => isset(ACC_PESI[$p['g']]))); ?>
  <details class="acc-pagina" data-chiave="<?= h($v['chiave']) ?>"<?= (int)$v['punteggio'] < 70 ? ' open' : '' ?>>
    <summary><span class="acc-pt <?= (int)$v['punteggio'] >= 90 ? 'acc-ok' : ((int)$v['punteggio'] >= 70 ? 'acc-att' : 'acc-no') ?>"><?= (int)$v['punteggio'] ?></span>
      <b><?= h($v['titolo']) ?></b> <span class="hint"><?= $v['percorso'] !== '' ? h($v['percorso']) . ', ' : '' ?><?= count($prob) === 1 ? '1 problema' : count($prob) . ' problemi' ?></span></summary>
    <ul class="acc-elenco">
    <?php foreach ($prob as $p): $c = ACC_CODICI[$p['c']] ?? null; if (!$c) continue; ?>
      <li data-codice="<?= h($p['c']) ?>" data-widget="<?= h($p['w']) ?>">
        <p><b class="<?= $gravita[$p['g']] ?? '' ?>"><?= h(ACC_GRAVITA[$p['g']] ?? '') ?>:</b> <?= h($c[0]) ?><?= $p['d'] !== '' ? ' <span class="acc-dett">(' . h($p['d']) . ')</span>' : '' ?><?= $p['t'] !== '' ? ' <span class="hint">nel widget ' . h($p['t']) . (!empty($p['fuori']) ? ', in una sezione globale' : '') . '</span>' : '' ?></p>
        <p class="hint"><?= h($c[2]) ?> <b>Come si sistema:</b> <?= h($c[3]) ?></p>
        <?php if (($p['l'] ?? '') !== ''): ?><a class="btn btn-secondary btn-sm" href="<?= h($p['l']) ?>"><?= str_starts_with((string)$p['l'], 'editor.php') ? ($p['w'] !== '' && empty($p['fuori']) ? 'Apri nell\'editor sul widget' : 'Apri nell\'editor') : 'Apri' ?><span class="sr-solo">: <?= h($v['titolo']) ?>, <?= h($c[0]) ?></span></a><?php endif; ?>
      </li>
    <?php endforeach; ?>
    </ul>
  </details>
  <?php endforeach; ?>
  <?php if (count($conProblemi) > 60): ?><p class="hint">E altre <?= count($conProblemi) - 60 ?> pagine con qualche problema: sistema prima queste, poi rifai il controllo.</p><?php endif; ?>
</section>
<?php endif; ?>

<section class="form-card" id="acc-dich">
  <h3>Dichiarazione di accessibilità</h3>
  <p class="hint" style="margin-top:0">Una pagina vera del sito, sul modello europeo: stato di conformità, contenuti non accessibili, come è stata preparata, come segnalare un problema e in quanti giorni rispondi.
  La crea il sito in bozza con i dati qui sotto e quelli dell'ultimo controllo: la rileggi nell'editor e la pubblichi tu. Quando è pubblicata, il link "Accessibilità" esce in fondo a ogni pagina.
  La dichiarazione racconta cosa hai fatto: non è un parere legale e non garantisce da sola il rispetto della legge.</p>
  <?php if ($errDich !== ''): ?><div class="flash flash-error" role="alert" id="acc-dich-errore"><?= h($errDich) ?></div><?php endif; ?>
  <p id="acc-dich-stato"><?php if (!$dichPag): ?>Non c'è ancora una dichiarazione.<?php else: ?>La pagina <a href="editor.php?tipo=pagine&amp;id=<?= (int)$dichPag['id'] ?>">/<?= h($dichPag['slug']) ?>/</a> è <b><?= $dichPag['status'] === 'published' ? 'pubblicata' : 'in bozza' ?></b><?= $dich['data'] !== '' ? ', aggiornata il ' . h(date('d/m/Y', strtotime($dich['data']))) : '' ?>.<?php endif; ?></p>
  <form method="post" class="acc-form">
    <?= csrf_field() ?>
    <div class="form-group"><label for="dc-ragione">Chi firma (nome dell'attività o ragione sociale)</label><input id="dc-ragione" name="dc[ragione]" value="<?= h($dich['ragione']) ?>" maxlength="160" required></div>
    <fieldset class="acc-stati"><legend>Stato di conformità</legend>
      <?php foreach (ACC_STATI as $k => $t): ?><label><input type="radio" name="dc[stato]" value="<?= h($k) ?>" <?= ($dich['stato'] !== '' ? $dich['stato'] === $k : $suggerito === $k) ? 'checked' : '' ?>> <?= h(ucfirst($t)) ?><?= $suggerito === $k ? ' <span class="hint">(suggerito dall\'ultimo controllo)</span>' : '' ?></label><?php endforeach; ?>
      <p class="hint">Il suggerimento viene dai controlli automatici: decidi tu, dopo una verifica a mano. "Conforme" solo se hai controllato anche quello che la macchina non vede.</p>
    </fieldset>
    <div class="form-group"><label for="dc-motivi">Contenuti non accessibili e perché (oltre a quelli trovati dal controllo)</label><textarea id="dc-motivi" name="dc[motivi]" rows="3" maxlength="2000" placeholder="Per esempio: i listini in PDF caricati prima del 2026 non sono leggibili da un lettore di schermo."><?= h($dich['motivi']) ?></textarea></div>
    <div class="form-group"><label for="dc-alternative">Alternative accessibili</label><textarea id="dc-alternative" name="dc[alternative]" rows="2" maxlength="2000" placeholder="Per esempio: su richiesta mandiamo il listino come testo semplice."><?= h($dich['alternative']) ?></textarea></div>
    <div class="acc-due">
      <div class="form-group"><label for="dc-email">Email per le segnalazioni</label><input id="dc-email" type="email" name="dc[email]" value="<?= h($dich['email']) ?>" maxlength="160" autocomplete="email"></div>
      <div class="form-group"><label for="dc-telefono">Telefono (facoltativo)</label><input id="dc-telefono" name="dc[telefono]" value="<?= h($dich['telefono']) ?>" maxlength="40" autocomplete="tel"></div>
      <div class="form-group"><label for="dc-form">Form per le segnalazioni (facoltativo)</label><select id="dc-form" name="dc[form]"><option value="0">Nessun form</option><?php foreach ($forms as $f): ?><option value="<?= (int)$f['id'] ?>" <?= (int)$dich['form'] === (int)$f['id'] ? 'selected' : '' ?>><?= h((string)($f['nome'] ?? $f['titolo'] ?? ('Form ' . $f['id']))) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label for="dc-giorni">Rispondi entro (giorni)</label><input id="dc-giorni" type="number" name="dc[giorni]" min="1" max="90" value="<?= (int)$dich['giorni'] ?>"></div>
    </div>
    <div class="acc-azioni">
      <button class="btn btn-primary btn-sm" type="submit" name="azione" value="dich_genera" id="acc-dich-genera"><?= !$dichPag ? 'Crea la dichiarazione in bozza' : 'Aggiorna la dichiarazione' ?></button>
      <button class="btn btn-secondary btn-sm" type="submit" name="azione" value="dich_salva">Salva solo i dati</button>
      <?php if ($dichPag): ?><a class="btn btn-secondary btn-sm" href="editor.php?tipo=pagine&amp;id=<?= (int)$dichPag['id'] ?>">Apri nell'editor</a><?php endif; ?>
    </div>
    <?php if ($dichPag && $dichPag['status'] === 'published'): ?><p class="hint">Aggiorna la dichiarazione pubblicata: la versione di prima resta fra le versioni dell'editor (Versioni) e si può rimettere.</p><?php endif; ?>
  </form>
</section>

<section class="form-card" id="acc-auto">
  <h3>Controllo della settimana</h3>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="auto">
    <label class="acc-spunta"><input type="checkbox" name="auto" value="1" <?= acc_auto() ? 'checked' : '' ?>> <span>Controlla il sito da solo una volta a settimana. Se l'accessibilità peggiora, lo dice la bacheca.</span></label>
    <button class="btn btn-secondary btn-sm" type="submit" style="margin-top:.5rem">Salva</button>
  </form>
</section>

<?php if ($storico): ?>
<section class="form-card" id="acc-storico">
  <h3>Storico</h3>
  <table class="sa-tab"><thead><tr><th scope="col">Quando</th><th scope="col">Punteggio</th><th scope="col">Seri</th><th scope="col">Da sistemare</th><th scope="col">Da guardare</th><th scope="col">Pagine</th></tr></thead><tbody>
  <?php foreach ($storico as $s): ?><tr><td><?= h(date('d/m/Y H:i', strtotime($s['quando']))) ?></td><td><?= (int)$s['punteggio'] ?></td><td><?= (int)$s['seri'] ?></td><td><?= (int)$s['medi'] ?></td><td><?= (int)$s['lievi'] ?></td><td><?= (int)$s['voci'] ?></td></tr><?php endforeach; ?>
  </tbody></table>
</section>
<?php endif; ?>
</div>
<script src="<?= pannello_file('assets/contatti.js') ?>" defer></script>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
