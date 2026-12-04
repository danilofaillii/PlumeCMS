<?php
/**
 * CRM > Attività (fino alla 2.50.0 "Compiti"; tabella crm_compiti): le attività (di oggi e scadute, aperte, fatte), "Nuova attività",
 * la scheda dell'attività (?id=) per cambiarla,
 * riaprirla o eliminarla, e l'azione "chiudi" (Fatto con l'esito) usata da tutte le pagine del CRM e dalla dashboard.
 * Chiudere fa partire l'innesco "Attività chiusa con esito" delle automazioni (solo per chi è iscritto alla newsletter).
 */
require_once __DIR__ . '/admin-comune.php';
require_once __DIR__ . '/calendario.php';
$id = crm_id_da('id');
$base = crm_url('attivita');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
    $ritorno = crm_ritorno_sicuro($_POST['ritorno'] ?? '', $id ? crm_url('attivita', ['id' => $id]) : $base);
    try {
        if ($azione === 'salva') {
            if ($id && !crm_compito($id)) crm_non_trovato('Questa attività');
            $id = crm_compito_salva($id, $_POST);
            flash('success', 'Attività salvata.');
            crm_torna(crm_url('attivita', ['id' => $id]));
        }
        if (!crm_compito($id)) crm_non_trovato('Questa attività');
        if ($azione === 'chiudi') { crm_compito_chiudi($id, crm_intero($_POST['esito'] ?? 1), is_string($_POST['nota'] ?? null) ? $_POST['nota'] : ''); flash('success', 'Attività fatta.'); }
        elseif ($azione === 'riapri') { crm_compito_riapri($id); flash('success', 'Attività riaperta.'); }
        elseif ($azione === 'elimina') { crm_compito_elimina($id); flash('success', 'Attività eliminata.'); $ritorno = $base; }
        else throw new InvalidArgumentException('azione sconosciuta.');
    } catch (InvalidArgumentException $e) {
        flash('error', 'Non fatto: ' . $e->getMessage());
        if ($azione === 'salva') crm_torna($id ? crm_url('attivita', ['id' => $id]) : crm_url('attivita', ['nuovo' => 1]));
    }
    crm_torna($ritorno);
}

$adminTitle = 'CRM, attività';
$modulo = function (array $c): string {
    $v = fn($k) => h(crm_vedi($c[$k] ?? ''));
    $to = '';
    foreach (CRM_TIPI_COMPITO as $k => $n) $to .= '<option value="' . $k . '"' . (($c['tipo'] ?? 'chiama') === $k ? ' selected' : '') . '>' . h($n) . '</option>';
    $po = '<option value="0">Nessuna</option>'; $visto = false;
    foreach (crm_persone_elenco(['pagina' => 1])['righe'] as $p) { $sel = (int)$p['id'] === (int)($c['contatto_id'] ?? 0); $visto = $visto || $sel; $po .= '<option value="' . (int)$p['id'] . '"' . ($sel ? ' selected' : '') . '>' . h(crm_nome_persona($p)) . ' (' . h($p['email']) . ')</option>'; }
    if (!$visto && (int)($c['contatto_id'] ?? 0)) $po .= '<option value="' . (int)$c['contatto_id'] . '" selected>' . h(crm_nome_persona($c)) . '</option>';
    $ao = '<option value="0">Nessuna</option>';
    foreach (crm_aziende_tutte() as $k => $n) $ao .= '<option value="' . (int)$k . '"' . ((int)$k === (int)($c['azienda_id'] ?? 0) ? ' selected' : '') . '>' . h(crm_vedi($n)) . '</option>';
    $sc = (string)($c['scadenza'] ?? '');
    return '<div class="crm-campi">'
        . '<div class="form-group"><label for="crm-kt">Tipo</label><select id="crm-kt" name="tipo">' . $to . '</select></div>'
        . '<div class="form-group crm-largo"><label for="crm-kti">Che cosa</label><input type="text" id="crm-kti" name="titolo" maxlength="190" value="' . $v('titolo') . '" placeholder="per esempio: richiamare per il preventivo"></div>'
        . '<div class="form-group"><label for="crm-kp">Persona</label><select id="crm-kp" name="contatto_id">' . $po . '</select></div>'
        . '<div class="form-group"><label for="crm-ka">Azienda</label><select id="crm-ka" name="azienda_id">' . $ao . '</select></div>'
        . '<div class="form-group"><label for="crm-kd">Giorno</label><input type="date" id="crm-kd" name="scadenza" value="' . h($sc !== '' ? substr($sc, 0, 10) : (empty($c['id']) ? date('Y-m-d') : '')) . '"></div>'
        . '<div class="form-group"><label for="crm-ko">Ora</label><input type="time" id="crm-ko" name="ora" value="' . h($sc !== '' ? substr($sc, 11, 5) : '09:00') . '"></div>'
        . '<div class="form-group"><label for="crm-kdu">Durata</label><select id="crm-kdu" name="durata">' . implode('', array_map(fn($k, $n) => '<option value="' . $k . '"' . ((int)($c['durata'] ?? 60) === $k ? ' selected' : '') . '>' . h($n) . '</option>', array_keys(CRM_DURATE), CRM_DURATE)) . '</select></div>'
        . '<div class="form-group"><label for="crm-kpr">Promemoria per email</label><select id="crm-kpr" name="promemoria_min" aria-describedby="crm-kpr-a">' . implode('', array_map(fn($k, $n) => '<option value="' . $k . '"' . ((int)($c['promemoria_min'] ?? 0) === $k ? ' selected' : '') . '>' . h($n) . '</option>', array_keys(CRM_PROMEMORIA_SCELTE), CRM_PROMEMORIA_SCELTE)) . '</select><p class="hint" id="crm-kpr-a">Un\'email al commerciale dell\'attività, prima dell\'ora scelta.</p></div>'
        . '<div class="form-group crm-largo"><label for="crm-klu">Dove (facoltativo)</label><input type="text" id="crm-klu" name="luogo" maxlength="255" value="' . $v('luogo') . '" placeholder="per esempio: in negozio, via Roma 12, oppure in videochiamata"></div>'
        . '<input type="hidden" name="trattativa_id" value="' . (int)($c['trattativa_id'] ?? 0) . '">'
        . crm_campo_commerciale(empty($c['id']) ? crm_uid() : (int)($c['commerciale_id'] ?? 0), 'crm-kcomm')
        . '<div class="form-group crm-largo"><label for="crm-kn">Note</label><textarea id="crm-kn" name="note" rows="2" maxlength="5000">' . $v('note') . '</textarea></div></div>';
};

if (!empty($_GET['nuovo'])) {
    require CMS_ADMIN . '/includes/admin-header.php';
    crm_testa('attivita');
    $tr = crm_intero($_GET['trattativa'] ?? 0);
    $pre = $tr && ($t = crm_trattativa($tr)) ? ['trattativa_id' => $tr, 'contatto_id' => (int)$t['contatto_id'], 'azienda_id' => (int)$t['azienda_id'], 'nome' => $t['nome'], 'cognome' => $t['cognome'], 'email' => $t['email']] : [];
    // 2.50.0: dal calendario arrivano il giorno (e l'ora) e il tipo "Appuntamento"; da una scheda il contatto.
    $giorno = crm_data_valida($_GET['giorno'] ?? '');
    if ($giorno) $pre['scadenza'] = $giorno . ' ' . (crm_ora_valida($_GET['ora'] ?? '') ?: '09:00') . ':00';
    if (isset(CRM_TIPI_COMPITO[$_GET['tipo'] ?? ''])) $pre['tipo'] = (string)$_GET['tipo'];
    if (($pc = crm_intero($_GET['contatto'] ?? 0)) && ($pp = crm_persona($pc))) $pre += ['contatto_id' => $pc, 'azienda_id' => (int)$pp['azienda_id'], 'nome' => $pp['nome'], 'cognome' => $pp['cognome'], 'email' => $pp['email']];
    if (($pre['tipo'] ?? '') === 'appuntamento') $pre += ['promemoria_min' => 60]; ?>
<form method="post" action="<?= h($base) ?>" class="form-card crm-modulo" id="crm-nuovo-compito"><h3><?= ($pre['tipo'] ?? '') === 'appuntamento' ? 'Nuovo appuntamento' : 'Nuova attività' ?></h3><?= csrf_field() ?><input type="hidden" name="azione" value="salva">
<?= $modulo($pre) ?><p><button type="submit" class="btn btn-primary"><?= ($pre['tipo'] ?? '') === 'appuntamento' ? 'Crea l\'appuntamento' : 'Crea l\'attività' ?></button> <a class="btn btn-secondary" href="<?= h($base) ?>">Annulla</a></p></form>
<?php require CMS_ADMIN . '/includes/admin-footer.php'; return;
}

if ($id) {
    $c = crm_compito($id);
    if (!$c) crm_non_trovato('Questa attività');
    require CMS_ADMIN . '/includes/admin-header.php';
    crm_testa('attivita'); ?>
<p class="crm-briciole"><a href="<?= h($base) ?>">&larr; Tutte le attività</a></p>
<section class="form-card" id="crm-compito"><h3><?= h(CRM_TIPI_COMPITO[$c['tipo']] ?? '') ?>: <?= h(crm_vedi($c['titolo'])) ?></h3>
  <ul class="crm-compiti"><?= crm_riga_compito($c, crm_url('attivita', ['id' => $id])) ?></ul>
  <?php if ($c['origine'] !== ''): ?><p class="hint">Nato da: <?= h(crm_vedi($c['origine'])) ?></p><?php endif; ?>
  <?php if ($c['scadenza']): ?><p class="crm-dettagli-app"><?= h(crm_giorno_testo(substr((string)$c['scadenza'], 0, 10))) ?>, dalle <?= h(date('H:i', strtotime((string)$c['scadenza']))) ?> alle <?= h(date('H:i', strtotime((string)$c['scadenza']) + 60 * max(5, (int)$c['durata']))) ?><?= trim((string)$c['luogo']) !== '' ? ' &middot; ' . h(crm_vedi($c['luogo'])) : '' ?><?= (int)$c['promemoria_min'] ? ' &middot; promemoria ' . h(mb_strtolower(CRM_PROMEMORIA_SCELTE[(int)$c['promemoria_min']] ?? '')) . ($c['promemoria_at'] ? ' (mandato)' : '') : '' ?></p>
  <p><a class="btn btn-secondary btn-sm" href="<?= h(crm_url('calendario', ['ics' => $id])) ?>" id="crm-ics">Scarica per il calendario (.ics)</a> <a class="btn btn-secondary btn-sm" href="<?= h(crm_url('calendario', ['data' => substr((string)$c['scadenza'], 0, 10)])) ?>">Vedi nel calendario</a></p><?php endif; ?>
  <?php if ($c['fatto_at']): ?><form method="post" class="crm-in-linea"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-secondary btn-sm" name="azione" value="riapri">Riapri l'attività</button></form><?php endif; ?>
  <details class="crm-modifica"><summary>Modifica l'attività</summary><form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="azione" value="salva"><?= $modulo($c) ?><button type="submit" class="btn btn-primary btn-sm">Salva l'attività</button></form></details>
  <form method="post" class="crm-elimina"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button type="submit" class="btn btn-danger btn-sm" name="azione" value="elimina" data-conferma="Eliminare l'attività?" data-conferma-ok="Elimina l'attività" data-conferma-pericolo>Elimina l'attività</button></form>
</section>
<?php require CMS_ADMIN . '/includes/admin-footer.php'; return;
}

$vista = in_array($_GET['vista'] ?? '', ['oggi', 'aperti', 'fatti'], true) ? $_GET['vista'] : 'oggi';
$comm = crm_admin() && is_string($_GET['commerciale'] ?? null) ? $_GET['commerciale'] : '';
$compiti = crm_compiti(['vista' => $vista, 'commerciale' => $comm, 'miei' => !crm_admin() || $comm === '' && $vista === 'oggi' && empty($_GET['tutti'])]);
require CMS_ADMIN . '/includes/admin-header.php';
crm_testa('attivita'); ?>
<div class="crm-testa-elenco">
  <nav class="crm-viste" aria-label="Quali attività"><?php foreach (['oggi' => 'Oggi e scadute', 'aperti' => 'Tutte le aperte', 'fatti' => 'Fatte'] as $k => $v): ?><a href="<?= h(crm_url('attivita', ['vista' => $k])) ?>"<?= $vista === $k ? ' aria-current="page"' : '' ?>><?= h($v) ?></a> <?php endforeach; ?></nav>
  <a class="btn btn-primary" href="<?= h(crm_url('attivita', ['nuovo' => 1])) ?>">+ Nuova attività</a>
</div>
<?php if (crm_admin()): ?><form method="get" class="crm-riga-form"><input type="hidden" name="a" value="crm"><input type="hidden" name="p" value="attivita"><input type="hidden" name="vista" value="<?= h($vista) ?>"><input type="hidden" name="tutti" value="1">
  <label for="crm-kfc">Di chi</label><select id="crm-kfc" name="commerciale"><option value="">Di tutti</option><option value="-1"<?= $comm === '-1' ? ' selected' : '' ?>>Di nessuno</option><?php foreach (crm_commerciali() as $k => $v): ?><option value="<?= $k ?>"<?= $comm === (string)$k ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select><button class="btn btn-secondary btn-sm">Mostra</button></form>
<?php if ($vista === 'oggi' && empty($_GET['tutti'])): ?><p class="hint">Qui vedi le tue. Per quelle dei commerciali scegli "Di chi".</p><?php endif; endif; ?>
<?php if (!$compiti): ?><p class="crm-vuoto"><?= $vista === 'fatti' ? 'Ancora nessuna attività fatta.' : 'Nessuna attività qui. Creane una con "Nuova attività", oppure dalla scheda di un contatto.' ?></p>
<?php else: ?><ul class="crm-compiti" id="crm-elenco-compiti"><?php foreach ($compiti as $c) echo crm_riga_compito($c, crm_url('attivita', ['vista' => $vista])); ?></ul><?php endif; ?>
<?php if (crm_prenotazioni_accese()): /* 2.51.0: il calendario è l'Agenda delle Prenotazioni: il link personale sta qui */ ?>
<p class="hint">Le attività con il giorno e l'ora le vedi anche nell'<a href="<?= h(crm_calendario_url(['vista' => 'settimana'])) ?>">Agenda</a>, insieme alle prenotazioni.</p>
<?= crm_calendario_link_riquadro(crm_calendario_link(crm_uid())) ?>
<?php crm_script(); endif; ?>
<?php require CMS_ADMIN . '/includes/admin-footer.php';

