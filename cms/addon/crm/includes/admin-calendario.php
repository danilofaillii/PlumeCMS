<?php
/**
 * CRM > Calendario (2.50.0): gli appuntamenti e i compiti con il giorno e l'ora, vista mese e settimana (al telefono una lista
 * per giorno). Un clic su un appuntamento apre la sua scheda; "+" su un giorno crea un appuntamento quel giorno. In fondo il
 * link del calendario personale (feed iCal) da aggiungere a Google, Apple o Outlook: crearlo, rifarlo, toglierlo.
 * ?ics=<id>: il file .ics di un compito (solo se l'utente lo vede: altrimenti 404). Il commerciale vede solo i suoi.
 */
require_once __DIR__ . '/admin-comune.php';
require_once __DIR__ . '/calendario.php';
$base = crm_url('calendario');
$uid = crm_uid();

if (($ics = crm_intero($_GET['ics'] ?? 0)) > 0) {
    $c = crm_compito($ics);
    if (!$c || !$c['scadenza']) crm_non_trovato('Questo appuntamento');
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/calendar; charset=UTF-8');
    header('Content-Disposition: attachment; filename="appuntamento-' . $ics . '.ics"');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo crm_ics_calendario([$c], 'CRM');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
    if ($azione === 'rigenera') { crm_calendario_rigenera($uid); flash('success', 'Link del calendario pronto. Se ne avevi uno, quello di prima non vale più: aggiungi questo nel tuo programma di calendario.'); }
    elseif ($azione === 'revoca') { crm_calendario_revoca($uid); flash('success', 'Link tolto: nessun programma può più leggere il tuo calendario del CRM.'); }
    else flash('error', 'Non fatto: azione sconosciuta.');
    crm_torna($base, 'crm-link');
}

$vista = ($_GET['vista'] ?? '') === 'settimana' ? 'settimana' : 'mese';
$data = crm_data_valida($_GET['data'] ?? '') ?? date('Y-m-d');
$comm = crm_admin() ? (int)(is_string($_GET['commerciale'] ?? null) && preg_match('/^-?\d{1,9}$/', $_GET['commerciale']) ? $_GET['commerciale'] : 0) : 0;
$ts = strtotime($data . ' 12:00:00');
if ($vista === 'mese') {
    $primo = date('Y-m-01', $ts);
    $da = date('Y-m-d', strtotime($primo . ' -' . ((int)date('N', strtotime($primo)) - 1) . ' day'));
    $ultimo = date('Y-m-t', $ts);
    $a = date('Y-m-d', strtotime($ultimo . ' +' . (7 - (int)date('N', strtotime($ultimo))) . ' day'));
    $prima = date('Y-m-d', strtotime($primo . ' -1 month')); $dopo = date('Y-m-d', strtotime($primo . ' +1 month'));
    $titolo = ucfirst(CRM_MESI[(int)date('n', $ts)]) . ' ' . date('Y', $ts);
} else {
    $da = date('Y-m-d', strtotime($data . ' -' . ((int)date('N', $ts) - 1) . ' day'));
    $a = date('Y-m-d', strtotime($da . ' +6 day'));
    $prima = date('Y-m-d', strtotime($da . ' -7 day')); $dopo = date('Y-m-d', strtotime($da . ' +7 day'));
    $titolo = 'Settimana dal ' . (int)date('j', strtotime($da)) . ' ' . CRM_MESI[(int)date('n', strtotime($da))] . ' al ' . (int)date('j', strtotime($a)) . ' ' . CRM_MESI[(int)date('n', strtotime($a))] . ' ' . date('Y', strtotime($a));
}
$eventi = crm_calendario_eventi($da, $a, $comm);
$link = crm_calendario_link($uid);
$q = fn(array $x) => crm_url('calendario', array_filter($x + ['vista' => $vista, 'data' => $data, 'commerciale' => $comm ?: null], fn($v) => $v !== null));
$adminTitle = 'CRM, calendario';
require CMS_ADMIN . '/includes/admin-header.php';
crm_testa('calendario');
$oggi = date('Y-m-d');
$n = 0;
foreach ($eventi as $g) $n += count($g);
?>
<section class="form-card crm-calendario" id="crm-calendario" aria-labelledby="crm-cal-titolo">
  <h3 id="crm-cal-titolo"><?= h($titolo) ?></h3>
  <div class="crm-cal-barra">
    <nav class="crm-viste" aria-label="Vista del calendario"><a href="<?= h($q(['vista' => 'mese'])) ?>"<?= $vista === 'mese' ? ' aria-current="page"' : '' ?>>Mese</a> <a href="<?= h($q(['vista' => 'settimana'])) ?>"<?= $vista === 'settimana' ? ' aria-current="page"' : '' ?>>Settimana</a></nav>
    <div class="crm-cal-vai">
      <a class="btn btn-secondary btn-sm" href="<?= h($q(['data' => $prima])) ?>"><?= $vista === 'mese' ? 'Mese prima' : 'Settimana prima' ?></a>
      <a class="btn btn-secondary btn-sm" href="<?= h($q(['data' => $oggi])) ?>">Oggi</a>
      <a class="btn btn-secondary btn-sm" href="<?= h($q(['data' => $dopo])) ?>"><?= $vista === 'mese' ? 'Mese dopo' : 'Settimana dopo' ?></a>
    </div>
    <a class="btn btn-primary btn-sm" href="<?= h(crm_url('compiti', ['nuovo' => 1, 'tipo' => 'appuntamento', 'giorno' => $oggi >= $da && $oggi <= $a ? $oggi : $da])) ?>">+ Nuovo appuntamento</a>
  </div>
  <?php if (crm_admin()): ?><form method="get" class="crm-riga-form"><input type="hidden" name="a" value="crm"><input type="hidden" name="p" value="calendario"><input type="hidden" name="vista" value="<?= h($vista) ?>"><input type="hidden" name="data" value="<?= h($data) ?>">
    <label for="crm-cal-comm">Di chi</label><select id="crm-cal-comm" name="commerciale"><option value="0">Di tutti</option><option value="-1"<?= $comm === -1 ? ' selected' : '' ?>>Di nessuno</option><?php foreach (crm_commerciali() as $k => $v): ?><option value="<?= $k ?>"<?= $comm === $k ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select><button class="btn btn-secondary btn-sm">Mostra</button></form><?php endif; ?>
  <p class="hint"><?= $n ? h($n . ' fra appuntamenti e compiti in questo periodo. ') : 'Nessun appuntamento in questo periodo: crealo con "+ Nuovo appuntamento" o con "+" su un giorno. ' ?>Gli appuntamenti hanno il bordo pieno; gli altri compiti con l'ora sono accanto.</p>
  <div class="crm-cal-griglia crm-cal-<?= $vista ?>">
    <div class="crm-cal-intestazione" aria-hidden="true"><?php foreach (CRM_GIORNI as $g): ?><span><?= h(ucfirst($g)) ?></span><?php endforeach; ?></div>
    <ol class="crm-cal-giorni">
    <?php for ($d = $da; $d <= $a; $d = date('Y-m-d', strtotime($d . ' +1 day'))):
        $voci = $eventi[$d] ?? [];
        $fuori = $vista === 'mese' && substr($d, 0, 7) !== substr($data, 0, 7);
        $cls = 'crm-giorno' . ($fuori ? ' crm-fuori' : '') . ($d === $oggi ? ' crm-oggi' : '') . (!$voci ? ' crm-giorno-vuoto' : ''); ?>
      <li class="<?= $cls ?>" data-giorno="<?= h($d) ?>">
        <div class="crm-giorno-testa"><span class="crm-giorno-nome"><?= h(crm_giorno_testo($d, false)) ?></span><b class="crm-giorno-num" aria-hidden="true"><?= (int)substr($d, 8, 2) ?></b><?= $d === $oggi ? ' <span class="crm-oggi-etichetta">oggi</span>' : '' ?>
          <a class="crm-aggiungi" href="<?= h(crm_url('compiti', ['nuovo' => 1, 'tipo' => 'appuntamento', 'giorno' => $d])) ?>" aria-label="Nuovo appuntamento <?= h(crm_giorno_testo($d)) ?>" title="Nuovo appuntamento">+</a></div>
        <?php if ($voci): ?><ul class="crm-eventi"><?php foreach ($voci as $c):
            $chi = crm_nome_persona($c);
            $ecls = 'crm-ev crm-ev-' . h($c['tipo']) . ($c['fatto_at'] ? ' crm-ev-fatto' : '') . (!$c['fatto_at'] && strtotime((string)$c['scadenza']) < time() ? ' crm-ev-passato' : ''); ?>
          <li class="<?= $ecls ?>"><a href="<?= h(crm_url('compiti', ['id' => (int)$c['id']])) ?>"><time datetime="<?= h(str_replace(' ', 'T', (string)$c['scadenza'])) ?>"><?= h(date('H:i', strtotime((string)$c['scadenza']))) ?></time> <span class="crm-ev-titolo"><?= h(crm_vedi($c['titolo'])) ?></span><?php if ($vista === 'settimana' && $chi !== '' && (int)$c['contatto_id']): ?> <span class="crm-ev-chi"><?= h($chi) ?></span><?php endif; ?><?php if ($vista === 'settimana' && trim((string)$c['luogo']) !== ''): ?> <span class="crm-ev-chi"><?= h(crm_vedi($c['luogo'])) ?></span><?php endif; ?>
            <span class="sr-solo">, <?= h(CRM_TIPI_COMPITO[$c['tipo']] ?? '') ?><?= $c['fatto_at'] ? ', fatto' : '' ?><?= $chi !== '' && (int)$c['contatto_id'] ? ', con ' . h($chi) : '' ?><?= crm_admin() ? ', di ' . h(crm_nome_commerciale((int)$c['commerciale_id'])) : '' ?></span></a></li>
        <?php endforeach; ?></ul><?php endif; ?>
      </li>
    <?php endfor; ?>
    </ol>
  </div>
</section>

<section class="form-card" id="crm-link">
  <h3>Il tuo calendario su Google, Apple o Outlook</h3>
  <p>Un link segreto, solo tuo: il programma del calendario del telefono o del computer lo legge da solo e ti mostra i tuoi appuntamenti e compiti del CRM (di 60 giorni fa e dell'anno che viene). Non mostra quelli degli altri.</p>
  <?php if ($link !== ''): ?>
  <div class="form-group"><label for="crm-link-testo">Il tuo link</label><input type="text" id="crm-link-testo" readonly value="<?= h($link) ?>" class="crm-link-campo" aria-describedby="crm-link-a"><p class="hint" id="crm-link-a">Chi ha questo link vede i tuoi appuntamenti: non darlo a nessuno. Se pensi che l'abbia qualcun altro, fanne uno nuovo.</p></div>
  <p><button type="button" class="btn btn-primary btn-sm" data-crm-copia="crm-link-testo">Copia il link</button></p>
  <details class="pn-aiuto"><summary>Come lo aggiungo al mio calendario</summary>
    <ol>
      <li><b>Google Calendar</b> (dal computer): a sinistra, accanto ad "Altri calendari", premi <b>+</b>, poi <b>Da URL</b>; incolla il link e premi <b>Aggiungi calendario</b>.</li>
      <li><b>iPhone e iPad</b>: Impostazioni, <b>Calendario</b>, <b>Account</b>, <b>Aggiungi account</b>, <b>Altro</b>, <b>Aggiungi calendario sottoscritto</b>; incolla il link.</li>
      <li><b>Outlook</b>: nel calendario, <b>Aggiungi calendario</b>, <b>Sottoscrivi dal Web</b> (o "Da Internet"); incolla il link.</li>
    </ol>
    <p>I programmi di calendario rileggono il link da soli, di solito ogni qualche ora: un appuntamento nuovo può comparire dopo un po'.</p>
  </details>
  <form method="post" class="crm-riga-form"><?= csrf_field() ?>
    <button class="btn btn-secondary btn-sm" name="azione" value="rigenera" data-conferma="Fare un link nuovo? Quello di adesso smette di valere e va aggiunto di nuovo nel tuo programma di calendario." data-conferma-ok="Fai un link nuovo">Fai un link nuovo</button>
    <button class="btn btn-danger btn-sm" name="azione" value="revoca" data-conferma="Togliere il link? Il tuo programma di calendario non vedrà più gli appuntamenti del CRM." data-conferma-ok="Togli il link" data-conferma-pericolo>Togli il link</button>
  </form>
  <?php else: ?>
  <form method="post"><?= csrf_field() ?><button class="btn btn-primary btn-sm" name="azione" value="rigenera">Crea il mio link del calendario</button></form>
  <?php endif; ?>
</section>
<?php crm_script(); require CMS_ADMIN . '/includes/admin-footer.php';
