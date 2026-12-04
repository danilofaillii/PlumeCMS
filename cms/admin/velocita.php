<?php
/**
 * Impostazioni > Velocità (2.63.0): le pagine pronte (includes/pagine-pronte.php), i fogli leggeri (includes/sito-css.php) e i
 * caratteri di Google serviti dal sito (includes/caratteri.php). Manuale tecnico, capitolo 64. Solo per l'amministratore; ogni
 * azione è un POST con il gettone (che già da solo svuota le pagine pronte: admin/includes/auth.php, csrf_ok).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/pagine-pronte.php';
require_once dirname(__DIR__) . '/includes/caratteri.php';
require_once dirname(__DIR__) . '/includes/seo-velocita.php'; // vel_peso()
require_admin();

$adminTitle = 'Velocità';
$utente = (string)($_SESSION['admin_username'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    $vai = 'velocita.php';
    if ($azione === 'salva_pagine') {
        $acceso = !empty($_POST['acceso']);
        $eta = (int)($_POST['eta'] ?? PP_ETA_PARTENZA);
        if (!isset(PP_ETA_SCELTE[$eta])) $eta = PP_ETA_PARTENZA;
        pp_cfg_salva($acceso, $eta);
        sicurezza_log('impostazioni', $utente, (int)($_SESSION['admin_user_id'] ?? 0), 'pagine pronte ' . ($acceso ? 'accese, durata ' . PP_ETA_SCELTE[$eta] : 'spente'));
        flash('success', $acceso ? 'Pagine pronte accese: ogni pagina si prepara alla prima visita e vale al massimo ' . PP_ETA_SCELTE[$eta] . '.' : 'Pagine pronte spente: ogni pagina si costruisce a ogni visita, come prima.');
        $vai .= '#pagine-pronte';
    } elseif ($azione === 'svuota') {
        pp_svuota('Svuota adesso, dal pannello');
        pp_pulisci_vecchie(5.0);
        flash('success', 'Pagine pronte svuotate: le pagine si preparano di nuovo alla prossima visita.');
        $vai .= '#pagine-pronte';
    } elseif ($azione === 'salva_fogli') {
        $acceso = !empty($_POST['fogli']);
        save_setting('fogli_leggeri', $acceso ? '1' : '0');
        pp_svuota('fogli leggeri');
        sicurezza_log('impostazioni', $utente, (int)($_SESSION['admin_user_id'] ?? 0), 'fogli leggeri ' . ($acceso ? 'accesi' : 'spenti'));
        flash('success', $acceso ? 'Fogli leggeri accesi: ogni pagina carica solo il CSS che usa.' : 'Fogli leggeri spenti: ogni pagina carica tutti i fogli, come prima.');
        $vai .= '#fogli-leggeri';
    } elseif ($azione === 'caratteri_scarica') {
        $r = caratteri_scarica();
        flash($r['ok'] ? 'success' : 'error', $r['messaggio']);
        if ($r['ok']) sicurezza_log('impostazioni', $utente, (int)($_SESSION['admin_user_id'] ?? 0), 'caratteri di Google scaricati sul sito: ' . $r['facce'] . ' facce, ' . round($r['byte'] / 1024) . ' KB');
        $vai .= '#caratteri';
    } elseif ($azione === 'caratteri_togli') {
        caratteri_togli();
        flash('success', 'Fatto: i caratteri tornano da Google e i file scaricati sono stati tolti.');
        $vai .= '#caratteri';
    }
    header('Location: ' . $vai, true, 303);
    exit;
}

$cfg = pp_cfg();
$num = pp_numeri(7);
$fogli = function_exists('get_setting') ? (string)get_setting('fogli_leggeri', '1') : '1';
$fogliAcceso = $fogli === '' || $fogli === '1';
$car = caratteri_stato();


require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.vel-largo{max-width:860px}
.vel-numeri{display:flex;flex-wrap:wrap;gap:1rem 2.2rem;margin:.3rem 0 .8rem}
.vel-numeri div b{display:block;font-size:1.7rem;line-height:1.15;color:var(--text)}
.vel-numeri div span{color:var(--text-muted);font-size:.88rem}
.vel-spunta{display:flex;gap:.6rem;align-items:flex-start;min-height:44px;margin:.3rem 0 .2rem;cursor:pointer}
.vel-spunta input{flex:0 0 auto;width:1.15rem;height:1.15rem;margin-top:.2rem}
.vel-spunta span{font-weight:600}
.vel-azioni{display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;margin-top:1rem}
.vel-stato{display:inline-flex;gap:.4rem;align-items:center;font-weight:600;padding:.15rem .6rem;border-radius:999px;border:1px solid var(--border);font-size:.88rem}
.vel-stato.si{background:var(--successo-chiaro);color:var(--successo-testo);border-color:var(--successo-bordo)}
.vel-stato.no{background:var(--attenzione-chiaro);color:var(--attenzione-testo);border-color:var(--attenzione-bordo)}
.vel-nota{font-size:.85rem;color:var(--text-muted);line-height:1.5;margin:.5rem 0 0}
.vel-elenco{margin:.4rem 0 0 1.1rem;line-height:1.6;font-size:.92rem}
.vel-largo select{max-width:16rem}
.vel-largo > .form-card{margin-bottom:1.4rem}
.vel-spunta + .hint{margin-top:0}
</style>
<div class="vel-largo">

<form method="post" class="form-card" id="pagine-pronte">
  <h3>Pagine pronte</h3>
  <?= csrf_field() ?><input type="hidden" name="azione" value="salva_pagine">
  <p class="vel-nota" style="margin-top:0">La prima visita a una pagina la costruisce e la mette da parte; le visite dopo ricevono la pagina già pronta, in pochi millesimi di secondo invece di ricostruirla ogni volta. Vale solo per chi visita il sito senza essere entrato: tu, chi è nell'area riservata, chi ha qualcosa nel carrello o compila un form con un controllo nella pagina vedete sempre la pagina costruita al momento. Ogni volta che salvi qualcosa nel pannello le pagine pronte si svuotano da sole.</p>
  <p style="margin:.8rem 0 .2rem"><span class="vel-stato <?= $cfg['acceso'] ? 'si' : 'no' ?>" id="pp-stato"><?= $cfg['acceso'] ? '&#10003; Accese' : '! Spente' ?></span></p>
  <div class="vel-numeri" aria-label="Le pagine pronte in numeri">
    <div><b id="pp-file"><?= (int)$num['file'] ?></b><span>pagine pronte adesso (<?= h(vel_peso((int)$num['byte'])) ?>)</span></div>
    <div><b><?= (int)$num['servite'] ?></b><span>visite servite già pronte, ultimi 7 giorni</span></div>
    <div><b><?= (int)$num['costruite'] ?></b><span>pagine costruite e messe da parte, ultimi 7 giorni</span></div>
    <div><b><?= $num['percentuale'] === null ? '-' : (int)$num['percentuale'] . '%' ?></b><span>delle visite servite già pronte</span></div>
  </div>
  <?php if ($num['quando']): ?><p class="vel-nota">Ultimo svuotamento: <?= h(date('d/m/Y H:i', $num['quando'])) ?><?= $num['motivo'] !== '' ? ' (' . h($num['motivo']) . ')' : '' ?>.</p><?php endif; ?>
  <label class="vel-spunta" style="margin-top:1rem"><input type="checkbox" name="acceso" value="1" id="pp-acceso"<?= $cfg['acceso'] ? ' checked' : '' ?> aria-describedby="pp-acceso-aiuto"> <span>Prepara le pagine per i visitatori</span></label>
  <p class="hint" id="pp-acceso-aiuto">Spenta: ogni pagina si costruisce a ogni visita, come prima della versione 2.63.0.</p>
  <div class="form-group" style="margin-top:.8rem">
    <label for="pp-eta">Una pagina pronta vale al massimo</label>
    <select id="pp-eta" name="eta" aria-describedby="pp-eta-aiuto">
      <?php foreach (PP_ETA_SCELTE as $s => $nome): ?><option value="<?= (int)$s ?>"<?= $cfg['eta'] === $s ? ' selected' : '' ?>><?= h($nome) ?></option><?php endforeach; ?>
    </select>
    <p class="hint" id="pp-eta-aiuto">Poi si rifà alla prima visita. In ogni caso si rifà a mezzanotte, all'uscita di un articolo programmato e quando cambia un orario di apertura scritto nella pagina.</p>
  </div>
  <div class="vel-azioni">
    <button type="submit" class="btn btn-primary">Salva le pagine pronte</button>
    <button type="submit" class="btn btn-secondary" id="pp-svuota" form="pp-svuota-modulo" aria-describedby="pp-svuota-aiuto">Svuota adesso le pagine pronte</button>
  </div>
  <p class="hint" id="pp-svuota-aiuto">Svuota adesso serve solo se hai cambiato un file a mano sul server: dal pannello si svuotano da sole.</p>
</form>
<form method="post" id="pp-svuota-modulo" hidden><?= csrf_field() ?><input type="hidden" name="azione" value="svuota"></form>

<form method="post" class="form-card" id="fogli-leggeri">
  <h3>Fogli leggeri</h3>
  <?= csrf_field() ?><input type="hidden" name="azione" value="salva_fogli">
  <p class="vel-nota" style="margin-top:0">Ogni pagina carica solo i fogli di stile che usa: il foglio dell'apertura scelta e non gli altri tre, dei widget solo le regole dei widget che ci sono, e del foglio generale del sito solo le regole che la pagina può usare, scritte dentro la pagina quando sono poche. Il browser comincia a disegnare prima. L'aspetto del sito non cambia.</p>
  <label class="vel-spunta" style="margin-top:1rem"><input type="checkbox" name="fogli" value="1" id="fogli-acceso"<?= $fogliAcceso ? ' checked' : '' ?> aria-describedby="fogli-aiuto"> <span>Carica solo il CSS che la pagina usa</span></label>
  <p class="hint" id="fogli-aiuto">Spenta: ogni pagina carica tutti i fogli, come prima. Spegnila solo se un tema fatto a mano mostra qualcosa di diverso.</p>
  <div class="vel-azioni"><button type="submit" class="btn btn-primary">Salva i fogli leggeri</button></div>
</form>

<section class="form-card" id="caratteri">
  <h3>Caratteri dal sito</h3>
  <?php if (!$car['famiglie']): ?>
    <p class="vel-nota" style="margin-top:0" id="car-nessuno">Lo Stile del sito usa solo caratteri che il sito ha già (Inter, Space Grotesk o quelli del sistema): nessuna pagina chiede niente a Google. Se in Editor &gt; Stile del sito scegli un carattere di Google, qui potrai scaricarlo sul sito.</p>
  <?php else: ?>
    <p class="vel-nota" style="margin-top:0">Lo Stile del sito usa <?= count($car['famiglie']) === 1 ? 'un carattere' : count($car['famiglie']) . ' caratteri' ?> di Google: <b><?= h(implode(', ', $car['famiglie'])) ?></b>.
      <?= $car['validi'] ? '' : 'Oggi ogni pagina li chiede ai server di Google: un collegamento in più prima di mostrare il testo e, in Europa, l\'indirizzo del visitatore che arriva a Google.' ?></p>
    <?php if ($car['validi']): $s = $car['salvati']; ?>
      <p style="margin:.8rem 0 .2rem"><span class="vel-stato si" id="car-stato">&#10003; Serviti dal sito</span></p>
      <p class="vel-nota"><?= count(array_unique(array_column((array)$s['facce'], 'file'))) ?> file, <?= h(vel_peso((int)$s['byte'])) ?>, scaricati il <?= h(date('d/m/Y H:i', (int)$s['quando'])) ?>. Le pagine non chiedono più niente a Google.</p>
      <form method="post" class="vel-azioni"><?= csrf_field() ?><input type="hidden" name="azione" value="caratteri_togli">
        <button type="submit" class="btn btn-secondary" data-conferma="Tornare ai caratteri presi da Google? I file scaricati si tolgono.">Torna ai caratteri di Google</button></form>
    <?php else: ?>
      <p style="margin:.8rem 0 .2rem"><span class="vel-stato no" id="car-stato">! Presi da Google</span></p>
      <?php if (!empty($car['salvati']['link'])): ?><p class="vel-nota">Avevi scaricato i caratteri, ma lo Stile del sito ne usa altri: scaricali di nuovo.</p><?php endif; ?>
      <form method="post" class="vel-azioni"><?= csrf_field() ?><input type="hidden" name="azione" value="caratteri_scarica">
        <button type="submit" class="btn btn-primary" id="car-scarica">Scarica i caratteri e servili dal sito</button>
        <span class="hint">Pochi secondi: solo le lettere dell'italiano e delle lingue europee.</span></form>
    <?php endif; ?>
  <?php endif; ?>
</section>

<p class="vel-nota" style="margin:1.4rem 0">Quanto sono veloci le pagine lo vedi in <a href="seo-velocita.php">SEO e AEO &gt; Velocità</a>.</p>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
