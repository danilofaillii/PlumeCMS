<?php
/**
 * Pagine > Palinsesto (3.2.0): le versioni programmate delle pagine. Motore in includes/palinsesto.php (manuale tecnico 84).
 * Solo amministratore.
 *   palinsesto.php                                il Gantt (vista Mesi), con le versioni di tutte le pagine
 *   palinsesto.php?vista=settimana&dal=2026-12-14 la settimana che contiene quel giorno (ore 0-24), ?vista=giorno il giorno
 *   palinsesto.php?pagina=5                       solo le versioni di una pagina
 *   palinsesto.php?nuova=1&pagina=5               il modulo "Nuova versione programmata"
 *   palinsesto.php?id=7                           la scheda di una versione (date, giorni e ore, avvisi, differenza)
 *   palinsesto.php?correzioni=1                   le versioni la cui pagina di sempre è cambiata dopo la copia
 *   palinsesto.php?guarda=1&giorno=..&ora=..&pagina=5  "Guarda il sito il giorno ... alle ore ...": 302 verso l'anteprima del sito
 * Il trascinamento del Gantt (admin/assets/palinsesto.js) manda POST azione=sposta con X-Csrf e riceve JSON.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/editor.php';
require_once dirname(__DIR__) . '/includes/versioni.php';
require_once dirname(__DIR__) . '/includes/palinsesto.php';
require_admin();
palinsesto_installa();
$adminTitle = 'Palinsesto delle pagine';
$autore = (string)(current_user()['username'] ?? '');
$num = fn($k) => isset($_GET[$k]) && is_scalar($_GET[$k]) && preg_match('/^\d{1,9}$/', (string)$_GET[$k]) ? (int)$_GET[$k] : 0;

/** Una risposta JSON per il trascinamento. */
function pal_json(array $d, int $codice = 200): never {
    http_response_code($codice);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// "Guarda il sito il giorno ... alle ore ...": solo lettura, verso l'anteprima del sito a quel momento.
if (isset($_GET['guarda'])) {
    $t = palinsesto_ts((is_string($_GET['giorno'] ?? null) ? $_GET['giorno'] : '') . ' ' . (is_string($_GET['ora'] ?? null) && $_GET['ora'] !== '' ? $_GET['ora'] : '12:00'));
    $p = $num('pagina') ? palinsesto_pagina($num('pagina')) : null;
    if ($t === null) { flash('error', 'Scegli un giorno e un\'ora validi per guardare il sito (per esempio 14/12/2026 alle 20:00).'); header('Location: palinsesto.php'); exit; }
    header('Cache-Control: no-store');
    header('Location: ' . cms_sito_base() . ($p ? palinsesto_percorso($p) : '/') . '?preview=1&palinsesto_al=' . date('Y-m-d\TH:i', $t), true, 302);
    exit;
}

$errori = [];
$valori = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
    $id = isset($_POST['id']) && is_scalar($_POST['id']) && preg_match('/^\d{1,9}$/', (string)$_POST['id']) ? (int)$_POST['id'] : 0;
    if ($azione === 'sposta') {
        if (!csrf_ok()) pal_json(['errore' => 'La sessione è scaduta: ricarica la pagina.'], 403);
        $v = $id ? palinsesto_leggi($id) : null;
        if (!$v || $v['cestino'] !== null) pal_json(['errore' => 'Versione non trovata.'], 404);
        $passi = isset($_POST['passi']) && is_scalar($_POST['passi']) && preg_match('/^-?\d{1,4}$/', (string)$_POST['passi']) ? (int)$_POST['passi'] : 0;
        $unita = $_POST['unita'] ?? ''; $cosa = $_POST['cosa'] ?? '';
        if (!in_array($unita, ['giorno', 'ora', 'quarto'], true) || !in_array($cosa, ['sposta', 'allunga'], true)) pal_json(['errore' => 'Richiesta non valida.'], 400);
        if ($passi === 0) pal_json(['ok' => true, 'messaggio' => 'Niente da spostare.']);
        $sposta = function (int $t) use ($passi, $unita): int {
            if ($unita === 'giorno') return (int)mktime((int)date('G', $t), (int)date('i', $t), 0, (int)date('n', $t), (int)date('j', $t) + $passi, (int)date('Y', $t));
            return $t + $passi * ($unita === 'ora' ? 3600 : 900);
        };
        $dal = $v['dal_ts']; $al = $v['al_ts'];
        if ($cosa === 'allunga') { if ($al === null) pal_json(['errore' => 'Questa versione non ha una fine: scrivila nella sua scheda.'], 400); $al = $sposta($al); }
        else { $dal = $sposta($dal); if ($al !== null) $al = $sposta($al); }
        try {
            palinsesto_sposta($id, $dal, $al);
        } catch (PalinsestoErrore $e) {
            pal_json(['errore' => $e->campi ? implode(' ', array_unique(array_values($e->campi))) : $e->getMessage(), 'conflitto' => true], 409);
        }
        pal_json(['ok' => true, 'messaggio' => '«' . $v['nome'] . '» ora vale dal ' . date('d/m/Y H:i', $dal) . ($al !== null ? ' al ' . date('d/m/Y H:i', $al) : ', senza fine') . '.']);
    }
    verify_csrf();
    try {
        switch ($azione) {
            case 'crea':
                $pid = isset($_POST['pagina']) && is_scalar($_POST['pagina']) && preg_match('/^\d{1,9}$/', (string)$_POST['pagina']) ? (int)$_POST['pagina'] : 0;
                $nuovo = palinsesto_crea($pid, is_string($_POST['parti'] ?? null) ? $_POST['parti'] : 'pagina', $_POST, $autore);
                flash('success', 'Versione «' . palinsesto_leggi($nuovo)['nome'] . '» preparata: è una copia della pagina. Aprila nell\'editor visuale e cambia quello che serve; la pagina di sempre non cambia.');
                header('Location: palinsesto.php?id=' . $nuovo);
                exit;
            case 'aggiorna':
                palinsesto_aggiorna($id, $_POST);
                flash('success', 'Date e ore della versione salvate.');
                header('Location: palinsesto.php?id=' . $id);
                exit;
            case 'elimina':
                $v = palinsesto_leggi($id);
                if ($v) { palinsesto_elimina($id); flash('success', 'Versione «' . $v['nome'] . '» eliminata. La pagina di sempre non è cambiata.'); }
                header('Location: palinsesto.php');
                exit;
            case 'porta':
                $r = palinsesto_porta_correzione($id, $autore);
                flash($r['ok'] ? 'success' : 'error', $r['messaggio']);
                header('Location: palinsesto.php?id=' . $id);
                exit;
            case 'allinea':
                palinsesto_base_allinea($id);
                flash('success', 'Fatto: la versione resta com\'è e l\'avviso sparisce.');
                header('Location: palinsesto.php?id=' . $id);
                exit;
        }
    } catch (PalinsestoErrore $e) {
        $errori = $e->campi;
        $valori = $_POST;
        flash('error', $e->campi && count($e->campi) === 1 && str_starts_with($e->getMessage(), 'Si sovrappone') ? reset($e->campi) : $e->getMessage());
    }
}

// ------------------------------------------------------------ che cosa si mostra
$scheda = $num('id') ? palinsesto_leggi($num('id')) : null;
if ($scheda && $scheda['cestino'] !== null) $scheda = null;
$nuova = isset($_GET['nuova']) || (($valori['azione'] ?? '') === 'crea');
$soloPagina = $num('pagina');
$correzioni = isset($_GET['correzioni']);
$vista = in_array($_GET['vista'] ?? '', ['mesi', 'settimana', 'giorno'], true) ? (string)$_GET['vista'] : 'mesi';
$adesso = palinsesto_adesso();
$ancora = is_string($_GET['dal'] ?? null) && ($t = palinsesto_ts($_GET['dal'] . ' 00:00')) !== null ? $t : $adesso;
$y = (int)date('Y', $ancora); $m = (int)date('n', $ancora); $d = (int)date('j', $ancora);
if ($vista === 'mesi') { $inizio = mktime(0, 0, 0, $m, 1, $y); $fine = mktime(0, 0, 0, $m + 4, 1, $y); $prima = date('Y-m-d', mktime(0, 0, 0, $m - 1, 1, $y)); $dopo = date('Y-m-d', mktime(0, 0, 0, $m + 1, 1, $y)); }
elseif ($vista === 'settimana') { $lun = $d - ((int)date('N', $ancora) - 1); $inizio = mktime(0, 0, 0, $m, $lun, $y); $fine = mktime(0, 0, 0, $m, $lun + 7, $y); $prima = date('Y-m-d', mktime(0, 0, 0, $m, $lun - 7, $y)); $dopo = date('Y-m-d', $fine); }
else { $inizio = mktime(0, 0, 0, $m, $d, $y); $fine = mktime(0, 0, 0, $m, $d + 1, $y); $prima = date('Y-m-d', mktime(0, 0, 0, $m, $d - 1, $y)); $dopo = date('Y-m-d', $fine); }
$durata = max(1, $fine - $inizio);
$pct = fn(int $t) => round(max(0, min(100, ($t - $inizio) * 100 / $durata)), 3);

$tutte = palinsesto_elenco();
$pagineScelta = palinsesto_pagine_scelta();
$titoli = [];
foreach ($tutte as $v) if (!isset($titoli[$v['contenuto_id']])) { $p = palinsesto_pagina($v['contenuto_id']); $titoli[$v['contenuto_id']] = $p ? ['titolo' => (string)$p['title'], 'percorso' => palinsesto_percorso($p)] : ['titolo' => '(pagina tolta)', 'percorso' => '']; }
$righe = [];
foreach ($tutte as $v) if (!$soloPagina || $v['contenuto_id'] === $soloPagina) $righe[$v['contenuto_id']][] = $v;
// Le sovrapposizioni fra versioni programmate (non dovrebbero esserci: il salvataggio le rifiuta; restano possibili da dati vecchi).
$inConflitto = []; $frasiConflitto = [];
foreach ($righe as $pid => $vv) foreach ($vv as $i => $a) foreach (array_slice($vv, $i + 1) as $b) {
    if ($a['stato'] !== 'programmata' || $b['stato'] !== 'programmata') continue;
    if ($p = palinsesto_sovrapposte($a, $b)) { $inConflitto[$a['id']] = $inConflitto[$b['id']] = true; $frasiConflitto[] = '«' . $a['nome'] . '». ' . palinsesto_frase_conflitto([$b, $p[0], $p[1]]); }
}
$da_allineare = $correzioni ? palinsesto_da_allineare() : [];
$link = fn(array $q) => 'palinsesto.php?' . http_build_query(array_filter($q + ['vista' => $vista !== 'mesi' ? $vista : '', 'pagina' => $soloPagina ?: '']));
$mesiNomi = [1 => 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
$unita = $vista === 'mesi' ? 'giorno' : ($vista === 'settimana' ? 'ora' : 'quarto');
$passoSec = $vista === 'mesi' ? 86400 : ($vista === 'settimana' ? 3600 : 900);

// I campi del modulo (nuova o scheda), dai valori inviati con errori o dalla versione.
$f = ['nome' => '', 'dal_giorno' => date('Y-m-d', $adesso + 86400), 'dal_ora' => '08:00', 'al_giorno' => '', 'al_ora' => '', 'stato' => 'programmata', 'solo_ore' => false, 'giorni' => [], 'fascia_da' => [], 'fascia_a' => [], 'pagina' => $soloPagina, 'parti' => 'pagina'];
if ($scheda) $f = ['nome' => $scheda['nome'], 'dal_giorno' => date('Y-m-d', $scheda['dal_ts']), 'dal_ora' => date('H:i', $scheda['dal_ts']), 'al_giorno' => $scheda['al_ts'] !== null ? date('Y-m-d', $scheda['al_ts']) : '', 'al_ora' => $scheda['al_ts'] !== null ? date('H:i', $scheda['al_ts']) : '',
    'stato' => $scheda['stato'], 'solo_ore' => (bool)$scheda['fasce'], 'giorni' => $scheda['fasce']['giorni'] ?? [], 'fascia_da' => array_column($scheda['fasce']['fasce'] ?? [], 'da'), 'fascia_a' => array_column($scheda['fasce']['fasce'] ?? [], 'a'), 'pagina' => $scheda['contenuto_id'], 'parti' => 'pagina'];
if (is_array($valori)) {
    foreach (['nome', 'dal_giorno', 'dal_ora', 'al_giorno', 'al_ora', 'stato', 'parti'] as $k) if (is_string($valori[$k] ?? null)) $f[$k] = $valori[$k];
    $f['solo_ore'] = !empty($valori['solo_ore']) && !is_array($valori['solo_ore']);
    foreach (['giorni', 'fascia_da', 'fascia_a'] as $k) $f[$k] = array_values(array_filter((array)($valori[$k] ?? []), 'is_scalar'));
    $f['giorni'] = array_map('intval', $f['giorni']);
    if (isset($valori['pagina']) && is_scalar($valori['pagina'])) $f['pagina'] = (int)$valori['pagina'];
}
$campo = fn(string $k) => isset($errori[$k]) ? ' pal-sbagliato' : '';
$err = fn(string $k) => isset($errori[$k]) ? '<div class="pal-errore" id="pal-err-' . $k . '">' . h($errori[$k]) . '</div>' : '';
$aria = fn(string $k) => isset($errori[$k]) ? ' aria-invalid="true" aria-describedby="pal-err-' . $k . '"' : '';

require_once __DIR__ . '/includes/admin-header.php';
?>
<link rel="stylesheet" href="<?= pannello_file('assets/css/palinsesto.css') ?>">

<p class="pal-sotto">Il <b>palinsesto</b> delle pagine: per una pagina prepari una <b>versione programmata</b>, una copia intera che cambi con l'editor visuale, e scegli quando esce (dal giorno, fino al giorno, e se vuoi solo in certi giorni e a certe ore). Fuori da quelle date esce la pagina di sempre. Indirizzo, titolo per Google, menu, header e footer restano quelli della pagina.</p>

<?php if ($correzioni): ?>
<div class="form-card" id="pal-correzioni">
  <h3>Pagine corrette dopo la copia</h3>
  <?php if (!$da_allineare): ?><div class="empty-state">Nessuna versione da controllare: le pagine di sempre non sono cambiate dopo le copie.</div>
  <?php else: ?><ul class="pal-elenco"><?php foreach ($da_allineare as $v): ?><li><a href="palinsesto.php?id=<?= (int)$v['id'] ?>"><?= h($v['nome']) ?></a> <span class="pal-tenue">(<?= h($v['pagina']) ?>)</span></li><?php endforeach; ?></ul><?php endif; ?>
</div>
<?php endif; ?>

<?php if ($scheda): $p = palinsesto_pagina($scheda['contenuto_id']); $cambiata = palinsesto_base_cambiata($scheda, $p); $avvisoH1 = palinsesto_avviso_h1($scheda, $p); ?>
<div class="form-card" id="pal-scheda">
  <h3>Versione programmata: <?= h($scheda['nome']) ?></h3>
  <p class="pal-sotto">Della pagina <b><?= h($p ? (string)$p['title'] : '(pagina tolta)') ?></b><?= $p ? ' (' . h(palinsesto_percorso($p)) . ')' : '' ?>. <?= h(palinsesto_etichetta($scheda)) ?>.<?= $scheda['stato'] === 'bozza' ? ' <b>In bozza: non esce sul sito finché non la programmi.</b>' : '' ?></p>
  <?php if ($cambiata): ?>
  <div class="pal-avviso pal-giallo" id="pal-avviso-base" role="status">
    <b>Hai corretto la pagina di sempre</b> dopo aver preparato questa versione: la correzione non c'è qui.
    <div class="pal-azioni">
      <a class="btn btn-secondary btn-sm" href="palinsesto.php?id=<?= (int)$scheda['id'] ?>&amp;differenza=1#pal-differenza">Guarda la differenza</a>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="porta"><input type="hidden" name="id" value="<?= (int)$scheda['id'] ?>"><button class="btn btn-primary btn-sm" type="submit">Porta la correzione anche qui</button></form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="allinea"><input type="hidden" name="id" value="<?= (int)$scheda['id'] ?>"><button class="btn btn-secondary btn-sm" type="submit">Lascia com'è</button></form>
    </div>
    <p class="hint">"Porta la correzione" rimette nella versione i widget che hai cambiato nella pagina di sempre, ma solo se è sicuro: se hai aggiunto, tolto o spostato pezzi, o se hai cambiato gli stessi widget anche qui, non tocca niente e te lo dice.</p>
  </div>
  <?php if (isset($_GET['differenza'])): $diff = palinsesto_differenza($scheda); ?>
  <div class="pal-differenza" id="pal-differenza"><style><?= versioni_confronto_css() ?></style><?= versioni_confronto_html($diff, 'La pagina di sempre quando hai copiato', 'La pagina di sempre adesso') ?></div>
  <?php endif; ?>
  <?php endif; ?>
  <?php if ($avvisoH1 !== ''): ?><div class="pal-avviso pal-giallo" id="pal-avviso-h1" role="status"><b>Parola chiave:</b> <?= h($avvisoH1) ?></div><?php endif; ?>
  <div class="pal-azioni pal-azioni-sopra">
    <a class="btn btn-primary" href="editor.php?tipo=palinsesto&amp;id=<?= (int)$scheda['id'] ?>" id="pal-apri-editor">Apri nell'editor visuale</a>
    <?php if ($p): ?><a class="btn btn-secondary" target="_blank" href="<?= h(cms_sito_base() . palinsesto_percorso($p) . '?preview=1&palinsesto_al=' . date('Y-m-d\TH:i', $scheda['dal_ts'] + 60)) ?>">Guarda il sito quando comincia</a><?php endif; ?>
    <a class="btn btn-secondary" href="versioni.php?ambito=palinsesto&amp;oggetto=<?= (int)$scheda['id'] ?>">Versioni salvate</a>
  </div>
  <?php $modulo = 'aggiorna'; require __DIR__ . '/includes/palinsesto-modulo.php'; ?>
  <form method="post" class="pal-elimina" data-conferma="Vuoi eliminare la versione «<?= h($scheda['nome']) ?>»? La pagina di sempre non cambia; la versione non si recupera (le sue righe in Editor, Versioni restano)." data-conferma-ok="Elimina la versione" data-conferma-pericolo><?= csrf_field() ?><input type="hidden" name="azione" value="elimina"><input type="hidden" name="id" value="<?= (int)$scheda['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Elimina la versione</button></form>
</div>
<?php elseif ($num('id')): ?>
<div class="empty-state">Versione non trovata. <a href="palinsesto.php">Torna al palinsesto</a></div>
<?php endif; ?>

<?php if ($nuova && !$scheda): ?>
<div class="form-card" id="pal-nuova">
  <h3>Nuova versione programmata</h3>
  <?php if (!$pagineScelta): ?><div class="empty-state">Nessuna pagina pubblicata fatta con l'editor visuale: il palinsesto lavora su quelle.</div>
  <?php else: $modulo = 'crea'; require __DIR__ . '/includes/palinsesto-modulo.php'; endif; ?>
</div>
<?php endif; ?>

<div class="form-card" id="pal-gantt-card">
  <div class="pal-testa">
    <h3>Il palinsesto</h3>
    <div class="pal-azioni">
      <?php if (!$nuova): ?><a class="btn btn-primary" href="<?= h('palinsesto.php?nuova=1' . ($soloPagina ? '&pagina=' . $soloPagina : '')) ?>#pal-nuova" id="pal-nuova-bottone">Nuova versione programmata</a><?php endif; ?>
    </div>
  </div>
  <div class="pal-barra">
    <nav class="pal-viste" aria-label="Vista del palinsesto">
      <?php foreach (['mesi' => 'Mesi', 'settimana' => 'Settimana', 'giorno' => 'Giorno'] as $k => $n): ?><a href="<?= h('palinsesto.php?' . http_build_query(array_filter(['vista' => $k !== 'mesi' ? $k : '', 'dal' => date('Y-m-d', $ancora), 'pagina' => $soloPagina ?: '']))) ?>" class="<?= $vista === $k ? 'attiva' : '' ?>"<?= $vista === $k ? ' aria-current="page"' : '' ?>><?= $n ?></a><?php endforeach; ?>
    </nav>
    <div class="pal-sposta">
      <a class="btn btn-secondary btn-sm" href="<?= h($link(['dal' => $prima])) ?>" rel="prev">&larr; Prima</a>
      <a class="btn btn-secondary btn-sm" href="<?= h($link(['dal' => date('Y-m-d', $adesso)])) ?>">Oggi</a>
      <a class="btn btn-secondary btn-sm" href="<?= h($link(['dal' => $dopo])) ?>" rel="next">Dopo &rarr;</a>
    </div>
    <?php if (count($titoli) > 1 || $soloPagina): ?>
    <form method="get" class="pal-filtro"><input type="hidden" name="vista" value="<?= h($vista) ?>"><input type="hidden" name="dal" value="<?= date('Y-m-d', $ancora) ?>">
      <label for="pal-filtro-pagina">Pagina</label><select name="pagina" id="pal-filtro-pagina" data-invia-al-cambio><option value="">Tutte</option><?php foreach ($titoli as $pid => $t): ?><option value="<?= (int)$pid ?>" <?= $soloPagina === $pid ? 'selected' : '' ?>><?= h($t['titolo']) ?></option><?php endforeach; ?></select>
    </form>
    <?php endif; ?>
  </div>
  <p class="pal-periodo" id="pal-periodo"><?= $vista === 'mesi' ? 'Da ' . $mesiNomi[(int)date('n', $inizio)] . ' ' . date('Y', $inizio) . ' a ' . $mesiNomi[(int)date('n', $fine - 1)] . ' ' . date('Y', $fine - 1) : ($vista === 'settimana' ? 'Settimana da ' . palinsesto_quando($inizio, false) . ' a ' . palinsesto_quando($fine - 1, false) : palinsesto_quando($inizio, false)) ?></p>
  <?php foreach ($frasiConflitto as $fr): ?><div class="pal-avviso pal-rosso" role="alert"><?= h($fr) ?></div><?php endforeach; ?>
  <div class="pal-messaggio" id="pal-messaggio" role="status" aria-live="polite" hidden></div>
  <?php if (!$righe): ?>
  <div class="empty-state" id="pal-vuoto">Ancora nessuna versione programmata<?= $soloPagina ? ' per questa pagina' : '' ?>. Premi <b>Nuova versione programmata</b>: scegli la pagina, il nome (per esempio "Serata del 14") e le date.</div>
  <?php else: ?>
  <div class="pal-scorri">
  <div class="pal-gantt" id="pal-gantt" data-inizio="<?= $inizio ?>" data-fine="<?= $fine ?>" data-unita="<?= $unita ?>" data-passo="<?= $passoSec ?>" data-csrf="<?= h(csrf_token()) ?>">
    <div class="pal-scala" aria-hidden="true"><span></span><div class="pal-tacche">
      <?php if ($vista === 'mesi'): for ($i = 0; $i < 4; $i++): $t = mktime(0, 0, 0, (int)date('n', $inizio) + $i, 1, (int)date('Y', $inizio)); ?><span style="left:<?= $pct($t) ?>%"><?= ucfirst($mesiNomi[(int)date('n', $t)]) ?></span><?php endfor;
      elseif ($vista === 'settimana'): for ($i = 0; $i < 7; $i++): $t = mktime(0, 0, 0, (int)date('n', $inizio), (int)date('j', $inizio) + $i, (int)date('Y', $inizio)); ?><span style="left:<?= $pct($t) ?>%"><?= PALINSESTO_GIORNI[(int)date('w', $t)] . ' ' . date('j', $t) ?></span><?php endfor;
      else: for ($i = 0; $i < 24; $i += 3): ?><span style="left:<?= $pct(mktime($i, 0, 0, (int)date('n', $inizio), (int)date('j', $inizio), (int)date('Y', $inizio))) ?>%"><?= sprintf('%02d:00', $i) ?></span><?php endfor; endif; ?>
    </div></div>
    <?php foreach ($righe as $pid => $vv): ?>
    <div class="pal-riga">
      <div class="pal-pagina"><a href="<?= h($link(['pagina' => $pid, 'dal' => date('Y-m-d', $ancora)])) ?>"><?= h($titoli[$pid]['titolo']) ?></a><small><?= h($titoli[$pid]['percorso']) ?></small></div>
      <?php
        // Ogni versione nella sua fila dentro la corsia quando nel periodo mostrato si toccherebbe con un'altra (una a fasce copre di solito tutto).
        $_corsie = []; $_fila = [];
        foreach ($vv as $v) {
            $s = max($v['dal_ts'], $inizio); $e = min($v['al_ts'] ?? $fine, $fine);
            if ($e <= $s) continue;
            $n = 0; while (isset($_corsie[$n]) && $_corsie[$n] > $s) $n++;
            $_corsie[$n] = $e; $_fila[$v['id']] = $n;
        }
        $_file = max(1, count($_corsie));
      ?>
      <div class="pal-corsia" data-pagina="<?= (int)$pid ?>"<?= $_file > 1 ? ' style="height:' . (8 + 36 * $_file) . 'px"' : '' ?>>
        <?php if ($adesso >= $inizio && $adesso < $fine): ?><span class="pal-adesso" style="left:<?= $pct($adesso) ?>%" title="Adesso: <?= date('d/m/Y H:i', $adesso) ?>"></span><?php endif; ?>
        <?php foreach ($vv as $v):
            $segmenti = [];
            if ($v['fasce'] && $vista !== 'mesi') {
                for ($g = $inizio; $g < $fine; $g = palinsesto_giorno_dopo($g)) foreach (palinsesto_finestre_giorno($v, $g) as $w) $segmenti[] = $w;
            } else {
                $s = max($v['dal_ts'], $inizio); $e = min($v['al_ts'] ?? $fine, $fine);
                if ($e > $s) $segmenti[] = [$s, $e];
            }
            $trascina = !$v['fasce'] || $vista === 'mesi';
            $quando = 'dal ' . date('d/m/Y H:i', $v['dal_ts']) . ($v['al_ts'] !== null ? ' al ' . date('d/m/Y H:i', $v['al_ts']) : ', senza fine');
            foreach ($segmenti as $k => [$s, $e]): $classi = 'pal-v pal-c' . ($v['id'] % 3) . ($v['fasce'] ? ' pal-ore' : '') . ($v['stato'] === 'bozza' ? ' pal-bozza' : '') . (isset($inConflitto[$v['id']]) ? ' pal-conflitto' : ''); ?>
        <a class="<?= $classi ?>" href="palinsesto.php?id=<?= (int)$v['id'] ?>" style="left:<?= $pct($s) ?>%;width:<?= max(0.6, $pct($e) - $pct($s)) ?>%<?= $_file > 1 ? ';top:' . (4 + 36 * ($_fila[$v['id']] ?? 0)) . 'px;bottom:auto;height:32px' : '' ?>" title="<?= h($v['nome'] . ', ' . $quando . ($v['fasce'] ? ', ' . palinsesto_etichetta($v) : '')) ?>" aria-label="<?= h('Versione ' . $v['nome'] . ' di ' . $titoli[$pid]['titolo'] . ', ' . $quando . ($v['stato'] === 'bozza' ? ', in bozza' : '') . '. Apri la scheda') ?>"
           data-id="<?= (int)$v['id'] ?>"<?= $trascina && $k === 0 ? ' data-trascina="1"' : '' ?> data-dal="<?= $v['dal_ts'] ?>" data-al="<?= $v['al_ts'] ?? '' ?>"><span class="pal-nome"><?= h($v['nome']) ?></span><?php if ($v['fasce']): ?><span class="pal-o">ore</span><?php endif; ?><?php if ($trascina && $k === 0 && $v['al_ts'] !== null && $v['al_ts'] <= $fine): ?><span class="pal-allunga" data-allunga="1" aria-hidden="true"></span><?php endif; ?></a>
        <?php endforeach; endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  </div>
  <p class="pal-legenda"><span><i class="pal-c0"></i>Versione a date piene</span><span><i class="pal-ore-i"></i>Solo in certi giorni e ore (a strisce)</span><span><i class="pal-bozza-i"></i>In bozza</span><span><i class="pal-conflitto-i"></i>Si sovrappone</span><span><i class="pal-adesso-i"></i>Adesso</span></p>
  <p class="hint">Trascina una barra per spostare la versione<?= $vista === 'mesi' ? ' di giorni' : ($vista === 'settimana' ? ' di ore' : ' di quarti d\'ora') ?>; tira il bordo destro per allungarla o accorciarla. Da tastiera: apri la versione (Invio) e scrivi le date nei campi. Le versioni a fasce si spostano dalla vista Mesi o dalla scheda.</p>
  <?php endif; ?>
</div>

<form method="get" class="form-card" id="pal-guarda" target="_blank">
  <h3>Guarda il sito il giorno...</h3>
  <input type="hidden" name="guarda" value="1">
  <div class="pal-campi">
    <div class="form-group"><label for="pal-guarda-giorno">Il giorno</label><input type="date" name="giorno" id="pal-guarda-giorno" value="<?= date('Y-m-d', $adesso) ?>" required></div>
    <div class="form-group"><label for="pal-guarda-ora">alle ore</label><input type="time" name="ora" id="pal-guarda-ora" value="<?= date('H:i', $adesso) ?>"></div>
    <div class="form-group"><label for="pal-guarda-pagina">Partendo dalla pagina</label><select name="pagina" id="pal-guarda-pagina"><option value="">La home</option><?php foreach ($pagineScelta as $pid => $t): ?><option value="<?= (int)$pid ?>" <?= $soloPagina === $pid ? 'selected' : '' ?>><?= h($t) ?></option><?php endforeach; ?></select></div>
  </div>
  <p class="hint">Si apre il sito come sarà in quel momento, con le versioni programmate che valgono allora; i link portano con sé lo stesso momento. Lo vedi solo tu.</p>
  <button class="btn btn-secondary" type="submit">Guarda il sito</button>
</form>

<script src="<?= pannello_file('assets/palinsesto.js') ?>" defer></script>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
