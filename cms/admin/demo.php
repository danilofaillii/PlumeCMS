<?php
/**
 * Impostazioni > Demo (3.16.0): la pagina della demo di plumeCMS, solo sul sito con define('CMS_DEMO', true) e solo per chi è
 * entrato con nome e password veri (mai per i visitatori entrati con "Entra nella demo": demo_pannello() li ferma).
 * Fissa lo stato (database e immagini di adesso: ogni ora il sito torna così), azzera adesso, rimanda l'azzeramento di due ore,
 * il registro. Ogni azione in POST con il token CSRF. Motore in includes/demo.php (manuale tecnico, capitolo 105).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_admin();

if (!function_exists('cms_demo') || !cms_demo() || !function_exists('demo_admin_vero')) {
    flash('info', 'Questa pagina serve solo sul sito della demo di ' . CMS_NOME . '.');
    header('Location: index.php');
    exit;
}

$adminTitle = 'Demo';

// 3.16.2: scarica un giorno del registro dettagliato (solo il nome di un file della cartella eventi/).
if (isset($_GET['scarica']) && is_string($_GET['scarica']) && preg_match('/^\d{4}-\d{2}-\d{2}(\.1)?\.log$/', $_GET['scarica'])) {
    $f = demo_dir() . '/eventi/' . $_GET['scarica'];
    if (is_file($f)) {
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="demo-registro-' . $_GET['scarica'] . '.txt"');
        header('Cache-Control: no-store');
        header('Content-Length: ' . filesize($f));
        readfile($f);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    try {
        if ($azione === 'fissa') {
            session_write_close();
            $s = demo_fissa((string)($_SESSION['admin_username'] ?? ''));
            @session_start();
            flash('success', 'Stato fissato: ' . count((array)$s['tabelle']) . ' tabelle e ' . (int)$s['file'] . ' file. Da adesso, ogni ora, la demo torna così.');
        } elseif ($azione === 'azzera') {
            if (!demo_stato()) throw new RuntimeException('Prima fissa lo stato della demo.');
            session_write_close();
            $r = demo_ripristina('pannello, a mano');
            @session_start();
            flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Demo azzerata: ' . $r['riga'] : 'Azzeramento non fatto: ' . $r['motivo']);
        } elseif ($azione === 'rimanda') {
            if (!demo_stato()) throw new RuntimeException('Prima fissa lo stato della demo.');
            $f = demo_rimanda();
            flash('success', 'Azzeramento rimandato: il prossimo non prima delle ' . date('H:i', $f) . '. Ricordati di fissare lo stato quando hai finito.');
        }
    } catch (Throwable $e) {
        flash('error', 'Non è andato: ' . $e->getMessage());
    }
    header('Location: demo.php');
    exit;
}

$stato = demo_stato();
$prossimo = demo_prossimo();
$giro = demo_giro();
$registro = demo_registro_righe(20);
// 3.16.2: il registro dettagliato, con il filtro per tipo, e le misure di adesso.
$tipiEventi = ['' => 'Tutto', 'errore' => 'Errori', 'lenta' => 'Richieste lente', 'piena' => 'Demo piena', 'limite' => 'Limiti superati',
    'rifiutato' => 'Caricamenti rifiutati', 'caricamento' => 'Caricamenti', 'importazione' => 'Importazioni', 'entrata' => 'Entrate',
    'spento' => 'Funzioni spente', 'azzeramento' => 'Azzeramenti', 'salute' => 'Salute', 'database' => 'Database', 'limiti_php' => 'Limiti di PHP'];
$tipoUno = ['errore' => 'Errore', 'lenta' => 'Lenta', 'piena' => 'Demo piena', 'limite' => 'Limite', 'rifiutato' => 'Rifiutato',
    'caricamento' => 'Caricamento', 'importazione' => 'Importazione', 'entrata' => 'Entrata', 'spento' => 'Funzione spenta',
    'azzeramento' => 'Azzeramento', 'salute' => 'Salute', 'database' => 'Database', 'limiti_php' => 'Limiti di PHP'];
$tipoScelto = is_string($_GET['tipo'] ?? null) && isset($tipiEventi[$_GET['tipo']]) ? $_GET['tipo'] : '';
$eventi = function_exists('demo_eventi_righe') ? demo_eventi_righe(200, $tipoScelto) : [];
$fileEventi = function_exists('demo_eventi_file') ? demo_eventi_file() : [];
$oggi = function_exists('demo_eventi_righe') ? demo_eventi_righe(5000) : [];
$contiOggi = [];
foreach ($oggi as $e) if (str_starts_with($e[0], date('Y-m-d'))) $contiOggi[$e[1]] = ($contiOggi[$e[1]] ?? 0) + 1;
$pesoFile = function_exists('demo_peso_uploads') ? demo_peso_uploads() : 0;
try { $pesoDb = function_exists('demo_peso_db') ? demo_peso_db() : 0; } catch (Throwable $e) { $pesoDb = 0; }
$mb = fn(int $b) => number_format($b / 1048576, 1, ',', '.') . ' MB';
$quando = fn(int $t) => $t ? date('d/m/Y \a\l\l\e H:i', $t) : 'mai';

require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.dm-griglia{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:1rem;margin-bottom:1rem}
.dm-griglia>.form-card{min-width:0;margin:0}
.dm-testo p,.dm-testo li{font-size:.88rem;line-height:1.5}
.dm-testo ul{margin:.3rem 0 .6rem 1.2rem}
.dm-registro{background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:.8rem 1rem;font:.8rem/1.5 ui-monospace,Menlo,Consolas,monospace;max-height:360px;overflow:auto;white-space:pre-wrap;overflow-wrap:anywhere;color:var(--text);margin:0}
.dm-azioni{display:flex;gap:.6rem;flex-wrap:wrap;align-items:center;margin-top:.6rem}
.dm-tabella{overflow-x:auto;max-height:520px;overflow-y:auto;border:1px solid var(--border);border-radius:8px;margin-top:.6rem}
.dm-tabella table{margin:0;font-size:.82rem}
.dm-tabella td{vertical-align:top}
.dm-tabella td:nth-child(-n+3){white-space:nowrap}
.dm-tabella td:nth-child(4){overflow-wrap:anywhere;min-width:12rem}
.dm-tabella td:nth-child(5){overflow-wrap:anywhere;min-width:16rem}
.dm-tabella tr.dm-errore td{font-weight:600}
</style>

<div class="dm-griglia">
  <section class="form-card dm-testo" id="demo-stato" aria-labelledby="dm-stato-t">
    <h3 id="dm-stato-t">Lo stato della demo</h3>
<?php if ($stato): ?>
    <p>Fissato il <b><?= h($quando((int)$stato['fissato'])) ?></b> con <?= h(CMS_NOME) ?> <?= h((string)($stato['versione'] ?? '')) ?>:
      <?= count((array)$stato['tabelle']) ?> tabelle, <?= (int)($stato['righe'] ?? 0) ?> righe, <?= (int)($stato['file'] ?? 0) ?> file in uploads.</p>
    <p>Prossimo azzeramento: <b><?= h($quando($prossimo)) ?></b><?= !empty($giro['pausa_fino']) && (int)$giro['pausa_fino'] >= $prossimo ? ' (rimandato da te)' : '' ?>.
      Azzeramenti fatti: <?= (int)($giro['n'] ?? 0) ?>.</p>
<?php if (!empty($giro['errore'])): ?><p class="flash flash-error" role="alert">L'ultimo azzeramento non è riuscito: <?= h((string)$giro['errore']) ?> Riprovo fra 5 minuti.</p><?php endif; ?>
<?php else: ?>
    <p><b>Lo stato non è ancora fissato</b>: la demo non si azzera finché non lo fissi. Prepara il sito come vuoi che lo trovino i visitatori, poi premi "Fissa lo stato".</p>
<?php endif; ?>
    <div class="dm-azioni">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="fissa">
        <button type="submit" class="btn btn-primary" data-conferma-ok="Fissa lo stato" data-conferma="Fissare lo stato di adesso? Da qui in poi, ogni ora, la demo torna esattamente com'è adesso (pagine, impostazioni, immagini, utenti).">Fissa lo stato</button></form>
<?php if ($stato): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="azzera">
        <button type="submit" class="btn btn-secondary" data-conferma-pericolo data-conferma-ok="Azzera adesso" data-conferma="Azzerare la demo adesso? Tutto quello che è cambiato dopo lo stato fissato si perde, e chi è dentro con il pulsante deve rientrare.">Azzera adesso</button></form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="rimanda">
        <button type="submit" class="btn btn-secondary">Rimanda di <?= DEMO_RIMANDA_ORE ?> ore</button></form>
<?php endif; ?>
    </div>
<?php if (function_exists('demo_in_pausa') && demo_in_pausa()): ?>
    <p class="flash flash-info" role="status">Pausa fino alle <b><?= date('H:i', (int)$giro['pausa_fino']) ?></b>: Aggiornamenti accetta lo zip di aggiornamento (fino a 64 MB, pronto qualche minuto dopo aver premuto Rimanda). <b>Fissa lo stato</b> chiude la pausa.</p>
<?php endif; ?>
  </section>

  <section class="form-card dm-testo" id="demo-adesso" aria-labelledby="dm-adesso-t">
    <h3 id="dm-adesso-t">Adesso</h3>
    <ul>
      <li>Immagini caricate: <b><?= h($mb($pesoFile)) ?></b> su <?= h($mb(DEMO_UPLOADS_MAX)) ?>.</li>
      <li>Database: <b><?= h($mb($pesoDb)) ?></b><?php if (!empty($giro['db_base'])): ?> (dopo l'ultimo azzeramento <?= h($mb((int)$giro['db_base'])) ?>; oltre <?= h($mb((int)$giro['db_base'] + DEMO_DB_CRESCITA)) ?> la demo si azzera subito)<?php endif; ?>.</li>
<?php if (function_exists('demo_posti_occupati')): ?>
      <li>Richieste al lavoro in questo istante: <b><?= demo_posti_occupati() ?></b> su <?= DEMO_POSTI ?> (oltre, chi arriva aspetta un attimo o legge "la demo è piena").</li>
<?php endif; ?>
<?php if (!empty($giro['fallite'])): ?>
      <li><b>Azzeramenti non riusciti di fila: <?= (int)$giro['fallite'] ?></b>. Riprova da sola ogni 5 minuti.</li>
<?php endif; ?>
      <li>Oggi: <?= (int)($contiOggi['entrata'] ?? 0) ?> entrate, <?= (int)($contiOggi['caricamento'] ?? 0) ?> caricamenti, <?= (int)($contiOggi['rifiutato'] ?? 0) ?> rifiutati,
        <?= (int)($contiOggi['limite'] ?? 0) ?> limiti superati, <?= (int)($contiOggi['piena'] ?? 0) ?> volte piena, <b><?= (int)($contiOggi['errore'] ?? 0) ?> errori</b>.</li>
    </ul>
  </section>

  <section class="form-card dm-testo" aria-labelledby="dm-come-t">
    <h3 id="dm-come-t">Come funziona</h3>
    <ul>
      <li>Chi apre il pannello trova il pulsante <b>Entra nella demo</b>: entra senza password, come amministratore con alcune funzioni spente.</li>
      <li>Spente per i visitatori: email vere, aggiornamenti, utenti e password, copia e ripristino, cambio del database, temi e file da caricare, collegamenti verso servizi esterni. Si caricano solo immagini fino a 2 MB.</li>
      <li>Ogni ora, allo scoccare dell'ora, il sito torna allo stato fissato e chi era dentro con il pulsante deve rientrare.</li>
      <li>Tu, entrato con la tua password, puoi fare tutto. Quello che cambi si perde all'azzeramento: quando hai finito, premi <b>Fissa lo stato</b>. Se ti serve tempo, <b>Rimanda</b>.</li>
      <li>Senza il cron dell'hosting l'azzeramento parte dalla prima visita dopo l'ora; con il cron ogni 5 minuti (cron-newsletter.php) parte da solo.</li>
      <li>Le difese: al massimo <?= DEMO_POSTI ?> richieste insieme, limiti per indirizzo, file fino a 2 MB (immagini vere, PDF solo nei form, CSV fino a <?= DEMO_IMPORT_RIGHE ?> contatti), database che si azzera da solo se cresce troppo. Valgono anche per te.</li>
      <li><b>Per aggiornare la demo</b>: premi <b>Rimanda</b>, aspetta 5 minuti, carica lo zip di aggiornamento in Impostazioni &gt; Aggiornamenti, poi torna qui e premi <b>Fissa lo stato</b>.</li>
    </ul>
  </section>
</div>

<section class="form-card dm-testo" aria-labelledby="dm-reg-t" style="margin-top:1rem">
  <h3 id="dm-reg-t">Registro</h3>
<?php if ($registro): ?>
  <pre class="dm-registro"><?php foreach ($registro as $r) echo h($r) . "\n"; ?></pre>
<?php else: ?>
  <p class="empty-state">Ancora niente: qui compaiono i fissaggi dello stato e gli azzeramenti.</p>
<?php endif; ?>
</section>

<section class="form-card dm-testo" aria-labelledby="dm-ev-t" style="margin-top:1rem" id="demo-eventi">
  <h3 id="dm-ev-t">Registro dettagliato</h3>
  <p>Ogni entrata, caricamento, limite superato, errore e azzeramento, con ora e indirizzo: serve a capire cosa è successo, anche dopo un blocco. Gli ultimi <?= DEMO_EVENTI_GIORNI ?> giorni.</p>
  <form method="get" class="dm-azioni" action="demo.php#demo-eventi">
    <label for="dm-tipo">Mostra</label>
    <select id="dm-tipo" name="tipo" data-invia-al-cambio><?php foreach ($tipiEventi as $k => $n): ?><option value="<?= h($k) ?>"<?= $k === $tipoScelto ? ' selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select>
    <noscript><button type="submit" class="btn btn-secondary btn-sm">Mostra</button></noscript>
  </form>
<?php if ($eventi): ?>
  <div class="dm-tabella" role="region" aria-label="Registro dettagliato" tabindex="0">
  <table class="table">
    <thead><tr><th scope="col">Quando</th><th scope="col">Cosa</th><th scope="col">Indirizzo</th><th scope="col">Pagina</th><th scope="col">Dettaglio</th></tr></thead>
    <tbody>
<?php foreach ($eventi as [$q, $t, $ip, $pag, $det]): ?>
      <tr<?= $t === 'errore' ? ' class="dm-errore"' : '' ?>><td><?= h($q) ?></td><td><?= h($tipoUno[$t] ?? $t) ?></td><td><?= h($ip) ?></td><td><?= h($pag) ?></td><td><?= h($det) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php else: ?>
  <p class="empty-state">Ancora niente<?= $tipoScelto !== '' ? ' di questo tipo' : '' ?>.</p>
<?php endif; ?>
<?php if ($fileEventi): ?>
  <p style="margin-top:.8rem">Scarica un giorno intero:
<?php foreach (array_slice($fileEventi, 0, DEMO_EVENTI_GIORNI + 2, true) as $nome => $peso): ?>
    <a href="demo.php?scarica=<?= h(rawurlencode($nome)) ?>"><?= h(str_replace('.log', '', $nome)) ?></a> (<?= h(number_format($peso / 1024, 0, ',', '.')) ?> KB)<?= $nome !== array_key_last(array_slice($fileEventi, 0, DEMO_EVENTI_GIORNI + 2, true)) ? ',' : '' ?>
<?php endforeach; ?>
  </p>
<?php endif; ?>
</section>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
