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
  </section>

  <section class="form-card dm-testo" aria-labelledby="dm-come-t">
    <h3 id="dm-come-t">Come funziona</h3>
    <ul>
      <li>Chi apre il pannello trova il pulsante <b>Entra nella demo</b>: entra senza password, come amministratore con alcune funzioni spente.</li>
      <li>Spente per i visitatori: email vere, aggiornamenti, utenti e password, copia e ripristino, cambio del database, temi e file da caricare, collegamenti verso servizi esterni. Si caricano solo immagini fino a 2 MB.</li>
      <li>Ogni ora, allo scoccare dell'ora, il sito torna allo stato fissato e chi era dentro con il pulsante deve rientrare.</li>
      <li>Tu, entrato con la tua password, puoi fare tutto. Quello che cambi si perde all'azzeramento: quando hai finito, premi <b>Fissa lo stato</b>. Se ti serve tempo, <b>Rimanda</b>.</li>
      <li>Senza il cron dell'hosting l'azzeramento parte dalla prima visita dopo l'ora; con il cron ogni 5 minuti (cron-newsletter.php) parte da solo.</li>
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
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
