<?php
/**
 * Prenotazioni > Agenda: la settimana (sette colonne, sul telefono una sotto l'altra) o il giorno, con le prenotazioni.
 * ?vista=settimana|giorno&d=AAAA-MM-GG. Un clic su una prenotazione apre la sua scheda in Prenotazioni.
 * 2.51.0: anche le voci degli altri addon accesi (filtro agenda_voci, per esempio le attività con data del CRM), con il loro
 * colore e il nome del gruppo, e i loro collegamenti sopra (filtro agenda_azioni). Un ruolo di un addon (il Commerciale)
 * apre l'Agenda e ci vede solo le voci che gli addon gli danno: le prenotazioni restano dell'amministratore.
 */
require_once __DIR__ . '/admin-comune.php';
$adminTitle = 'Agenda';
$tutto = pren_admin_tutto();
$tz = new DateTimeZone(date_default_timezone_get());
$vista = ($_GET['vista'] ?? '') === 'giorno' ? 'giorno' : 'settimana';
$d = is_string($_GET['d'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['d']) ? (DateTimeImmutable::createFromFormat('!Y-m-d', $_GET['d'], $tz) ?: new DateTimeImmutable('today', $tz)) : new DateTimeImmutable('today', $tz);
$inizio = $vista === 'settimana' ? $d->modify('-' . ((int)$d->format('N') - 1) . ' day') : $d;
$giorni = $vista === 'settimana' ? 7 : 1;
$fine = $inizio->modify("+$giorni day");
$perGiorno = [];
if ($tutto) {
    $st = db()->prepare('SELECT * FROM ' . tbl('pren_prenotazioni') . " WHERE inizio_ts >= ? AND inizio_ts < ? AND stato <> 'annullata' ORDER BY inizio_ts, risorsa");
    $st->execute([$inizio->getTimestamp(), $fine->getTimestamp()]);
    foreach ($st->fetchAll() as $p) $perGiorno[(new DateTimeImmutable('@' . $p['inizio_ts']))->setTimezone($tz)->format('Y-m-d')][] = $p;
}
// Le voci degli addon, mescolate alle prenotazioni in ordine di ora.
foreach (pren_agenda_voci_extra($inizio->getTimestamp(), $fine->getTimestamp(), $tz) as $g => $voci) {
    $perGiorno[$g] = array_merge($perGiorno[$g] ?? [], $voci);
    usort($perGiorno[$g], fn($x, $y) => (int)$x['inizio_ts'] <=> (int)$y['inizio_ts']);
}
$azioniExtra = pren_agenda_azioni_extra();
$daConfermare = $tutto ? (int)db()->query('SELECT COUNT(*) FROM ' . tbl('pren_prenotazioni') . " WHERE stato = 'da_confermare' AND inizio_ts > " . time())->fetchColumn() : 0;
$passo = $vista === 'settimana' ? 7 : 1;
$oggi = (new DateTimeImmutable('today', $tz))->format('Y-m-d');
$titolo = $vista === 'settimana' ? 'Settimana dal ' . pren_giorno_esteso($inizio->getTimestamp(), false) . ' al ' . pren_giorno_esteso($fine->modify('-1 day')->getTimestamp()) : ucfirst(pren_giorno_esteso($inizio->getTimestamp()));
$vuoto = $tutto && !$azioniExtra ? 'Nessuna prenotazione.' : 'Niente in questo giorno.';
/** Una voce di un addon nella settimana (link alla sua scheda) o nel giorno (una riga). */
$voceEsterna = function (array $v, bool $riga): string {
    $chiusa = $v['fatto'] ? ' &middot; fatta' : '';
    if (!$riga) return ($v['url'] !== '' ? '<a class="pa-voce pa-esterna' . ($v['fatto'] ? ' pa-fatta' : '') . '" href="' . h($v['url']) . '">' : '<span class="pa-voce pa-esterna">')
        . '<b>' . h(pren_ora((int)$v['inizio_ts'])) . ' ' . h($v['titolo']) . '</b><span class="pa-gruppo">' . h($v['gruppo']) . '</span>' . ($v['dettaglio'] !== '' ? ' ' . h($v['dettaglio']) : '') . $chiusa
        . ($v['url'] !== '' ? '</a>' : '</span>');
    return '<div class="pa-riga pa-riga-esterna"><span class="pa-ora">' . h(pren_ora((int)$v['inizio_ts'])) . ((int)$v['fine_ts'] > (int)$v['inizio_ts'] ? '&ndash;' . h(pren_ora((int)$v['fine_ts'])) : '') . '</span>'
        . '<span><span class="pa-gruppo">' . h($v['gruppo']) . '</span> <b>' . h($v['titolo']) . '</b>' . $chiusa . ($v['dettaglio'] !== '' ? '<br><span class="pa-muto">' . h($v['dettaglio']) . '</span>' : '') . '</span>'
        . '<span class="pa-azioni">' . ($v['url'] !== '' ? '<a class="btn btn-secondary btn-sm" href="' . h($v['url']) . '">Apri</a>' : '') . '</span></div>';
};
require CMS_ADMIN . '/includes/admin-header.php';
pren_admin_schede('agenda');
?>
<?php if ($daConfermare): ?><div class="pa-avviso"><a href="<?= h(pren_admin_url('elenco', ['filtro' => 'da_confermare'])) ?>"><b><?= $daConfermare ?> <?= $daConfermare === 1 ? 'prenotazione aspetta' : 'prenotazioni aspettano' ?> la tua conferma</b></a></div><?php endif; ?>
<?php if (!$tutto): ?><p class="hint pa-solo-extra">Qui vedi le tue attività con il giorno e l'ora. Le prenotazioni dei clienti le vede l'amministratore.</p><?php endif; ?>
<div class="pa-barra">
  <h2><?= h($titolo) ?></h2>
  <a class="btn btn-secondary btn-sm" href="<?= h(pren_admin_url('agenda', ['vista' => $vista, 'd' => $inizio->modify("-$passo day")->format('Y-m-d')])) ?>">&lsaquo; <?= $vista === 'settimana' ? 'Settimana prima' : 'Giorno prima' ?></a>
  <a class="btn btn-secondary btn-sm" href="<?= h(pren_admin_url('agenda', ['vista' => $vista])) ?>">Oggi</a>
  <a class="btn btn-secondary btn-sm" href="<?= h(pren_admin_url('agenda', ['vista' => $vista, 'd' => $inizio->modify("+$passo day")->format('Y-m-d')])) ?>"><?= $vista === 'settimana' ? 'Settimana dopo' : 'Giorno dopo' ?> &rsaquo;</a>
  <a class="btn btn-<?= $vista === 'giorno' ? 'primary' : 'secondary' ?> btn-sm" href="<?= h(pren_admin_url('agenda', ['vista' => 'giorno', 'd' => $vista === 'giorno' ? $inizio->format('Y-m-d') : $oggi])) ?>">Giorno</a>
  <a class="btn btn-<?= $vista === 'settimana' ? 'primary' : 'secondary' ?> btn-sm" href="<?= h(pren_admin_url('agenda', ['vista' => 'settimana', 'd' => $inizio->format('Y-m-d')])) ?>">Settimana</a>
  <?php foreach ($azioniExtra as [$testo, $url]): ?><a class="btn btn-secondary btn-sm pa-azione-extra" href="<?= h($url) ?>"><?= h($testo) ?></a><?php endforeach; ?>
</div>
<?php if ($vista === 'settimana'): ?>
<div class="pa-settimana">
  <?php for ($i = 0; $i < 7; $i++): $g = $inizio->modify("+$i day"); $k = $g->format('Y-m-d'); ?>
  <section class="pa-giorno<?= $k === $oggi ? ' oggi' : '' ?>" data-giorno="<?= h($k) ?>">
    <h3><a href="<?= h(pren_admin_url('agenda', ['vista' => 'giorno', 'd' => $k])) ?>"><?= h(pren_giorno_esteso($g->getTimestamp(), false)) ?></a></h3>
    <?php foreach ($perGiorno[$k] ?? [] as $p): ?>
      <?php if (!empty($p['esterna'])): echo $voceEsterna($p, false); continue; endif; ?>
      <a class="pa-voce <?= h($p['stato']) ?>" href="<?= h(pren_admin_url('elenco', ['id' => $p['id']])) ?>"><b><?= h(pren_ora((int)$p['inizio_ts'])) ?> <?= h((string)$p['nome']) ?></b><?= h((string)$p['servizio']) ?><?= $p['risorsa'] !== '' ? ' &middot; ' . h((string)$p['risorsa']) : '' ?><?= $p['stato'] === 'da_confermare' ? ' &middot; da confermare' : '' ?></a>
    <?php endforeach; ?>
    <?php if (empty($perGiorno[$k])): ?><p class="pa-vuoto"><?= h($vuoto) ?></p><?php endif; ?>
  </section>
  <?php endfor; ?>
</div>
<?php else: ?>
<?php if ($tutto): ?><p class="pa-azioni" style="margin:0 0 .8rem"><a class="btn btn-secondary btn-sm" id="pa-nuova-giorno" href="<?= h(pren_admin_url('nuova', ['d' => $inizio->format('Y-m-d')])) ?>">+ Nuova prenotazione in questo giorno</a></p><?php endif; ?>
<div class="pa-giornata">
  <?php foreach ($perGiorno[$inizio->format('Y-m-d')] ?? [] as $p): ?>
  <?php if (!empty($p['esterna'])): echo $voceEsterna($p, true); continue; endif; ?>
  <div class="pa-riga">
    <span class="pa-ora"><?= h(pren_ora((int)$p['inizio_ts'])) ?>&ndash;<?= h(pren_ora((int)$p['fine_ts'])) ?></span>
    <span><b><?= h((string)$p['nome']) ?></b> &middot; <?= h((string)$p['servizio']) ?><?= $p['risorsa'] !== '' ? ' con ' . h((string)$p['risorsa']) : '' ?><br><span class="pa-muto"><?= h((string)$p['telefono']) ?> <?= h((string)$p['email']) ?><?= $p['note'] !== '' ? ' &middot; ' . h((string)$p['note']) : '' ?></span></span>
    <span class="pa-azioni"><?= pren_stato_badge((string)$p['stato']) ?> <a class="btn btn-secondary btn-sm" href="<?= h(pren_admin_url('elenco', ['id' => $p['id']])) ?>">Apri</a></span>
  </div>
  <?php endforeach; ?>
  <?php if (empty($perGiorno[$inizio->format('Y-m-d')])): ?><p class="pa-vuoto"><?= $tutto && !$azioniExtra ? 'Nessuna prenotazione in questo giorno.' : 'Niente in questo giorno.' ?></p><?php endif; ?>
</div>
<?php endif; ?>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
