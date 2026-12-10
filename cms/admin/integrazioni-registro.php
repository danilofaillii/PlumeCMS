<?php
/**
 * Impostazioni > Registro delle integrazioni (3.6.0): le chiamate ricevute dalle API e i webhook inviati negli ultimi 90 giorni
 * (data, verso, canale, esito, motivo), con i filtri, e gli invii non ancora arrivati con "Riprova". Mai chiavi, segreti o
 * password: il registro non li contiene (includes/integrazioni.php, integrazioni_dati_puliti). Solo per l'amministratore.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/integrazioni.php';
require_admin();

$adminTitle = 'Registro delle integrazioni';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['azione'] ?? '') === 'riprova') {
        $e = integrazioni_webhook_riprova((int)($_POST['id'] ?? 0));
        flash($e['ok'] ? 'success' : 'error', $e['ok'] ? 'Inviato: ' . $e['motivo'] : 'Non è andato: ' . $e['motivo']);
    }
    header('Location: integrazioni-registro.php#coda', true, 303);
    exit;
}

$f = [];
foreach (['verso', 'esito', 'canale', 'giorni', 'pagina'] as $k) $f[$k] = is_string($_GET[$k] ?? null) ? (string)$_GET[$k] : '';
$reg = integrazioni_registro_elenco($f);
$coda = integrazioni_coda_aperta(50);
$data = fn($d) => $d ? date('d/m/Y H:i:s', strtotime((string)$d)) : '';
$esiti = ['ok' => 'Riuscito', 'errore' => 'Errore', 'rifiutato' => 'Rifiutato'];
$versi = ['entrata' => 'Ricevuta', 'uscita' => 'Inviato'];
$statiCoda = ['attesa' => 'In attesa del prossimo tentativo', 'invio' => 'Sta partendo', 'fallito' => 'Non riuscito: tentativi finiti'];
$qs = fn(array $piu) => 'integrazioni-registro.php?' . http_build_query(array_filter(array_merge($f, $piu), fn($x) => $x !== '' && $x !== null));

require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.ir-largo{max-width:1100px}
.ir-nota{font-size:.88rem;color:var(--text-muted);line-height:1.55;margin:.4rem 0 0}
.ir-tab{width:100%;border-collapse:collapse;font-size:.86rem;margin:.6rem 0}
.ir-tab th,.ir-tab td{text-align:left;padding:.42rem .5rem;border-bottom:1px solid var(--border);vertical-align:top;overflow-wrap:anywhere}
.ir-tab form{margin:0}
.ir-tab th{overflow-wrap:normal;white-space:nowrap}
.ir-tab td.ir-corto,.ir-tab .btn{overflow-wrap:normal;white-space:nowrap}
.ir-filtri{display:flex;flex-wrap:wrap;gap:.8rem;align-items:flex-end}
.ir-filtri .form-group{margin:0}
.ir-esito{font-weight:600}
.ir-esito-ok{color:var(--accento-testo)}
.ir-esito-errore{color:var(--errore-testo)}
.ir-esito-rifiutato{color:var(--attenzione-testo)}
.ir-pagine{display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-top:.6rem}
.ir-dati{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:.78rem;color:var(--text-muted)}
</style>
<div class="ir-largo">
<p class="ir-nota" style="margin:0 0 1rem">Tutto quello che passa fra il sito e gli altri programmi: le chiamate ricevute con una chiave API e i dati mandati ai webhook. Si tiene <?= INTEGRAZIONI_GIORNI ?> giorni, poi si cancella da solo. Le chiavi si gestiscono in <a href="integrazioni.php">Collegamenti</a>.</p>

<section class="form-card" id="coda">
  <h3>Invii non ancora arrivati</h3>
  <?php if (!$coda): ?>
  <p class="ir-nota" style="margin-top:0" id="ir-coda-vuota">Nessun invio in sospeso: tutti i webhook sono arrivati.</p>
  <?php else: ?>
  <p class="ir-nota" style="margin-top:0">Il sito riprova da solo dopo 1, 5, 15 e 60 minuti, poi dopo 6 e 24 ore. Con "Riprova" lo mandi adesso.</p>
  <table class="ir-tab" id="ir-coda"><thead><tr><th>Creato</th><th>Canale ed evento</th><th>Indirizzo</th><th>Tentativi</th><th>Stato</th><th>Azione</th></tr></thead><tbody>
  <?php foreach ($coda as $c): ?><tr data-coda="<?= (int)$c['id'] ?>">
    <td data-label="Creato"><?= h($data($c['creato'])) ?></td>
    <td data-label="Canale ed evento"><?= h((string)$c['canale']) ?><br><span class="hint"><?= h((string)$c['evento']) ?></span></td>
    <td data-label="Indirizzo"><?= h(integrazioni_url_pulito((string)$c['url'])) ?></td>
    <td data-label="Tentativi" class="ir-corto"><?= (int)$c['tentativi'] ?></td>
    <td data-label="Stato"><?= h($statiCoda[$c['stato']] ?? (string)$c['stato']) ?><?= $c['stato'] === 'attesa' && (int)$c['tentativi'] > 0 ? '<br><span class="hint">prossimo: ' . h($data($c['prossimo'])) . '</span>' : '' ?><?= $c['esito'] !== '' ? '<br><span class="hint">' . h((string)$c['esito']) . '</span>' : '' ?></td>
    <td data-label="Azione"><?php if ($c['stato'] !== 'invio'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="riprova"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button type="submit" class="btn btn-secondary btn-sm">Riprova</button></form><?php endif; ?></td>
  </tr><?php endforeach; ?>
  </tbody></table>
  <?php endif; ?>
</section>

<section class="form-card" id="registro">
  <h3>Registro</h3>
  <form method="get" class="ir-filtri" id="ir-filtri">
    <div class="form-group"><label for="ir-verso">Verso</label><select id="ir-verso" name="verso" data-invia-al-cambio>
      <option value="">Tutti</option><?php foreach ($versi as $k => $n): ?><option value="<?= $k ?>"<?= $f['verso'] === $k ? ' selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="ir-esito">Esito</label><select id="ir-esito" name="esito" data-invia-al-cambio>
      <option value="">Tutti</option><?php foreach ($esiti as $k => $n): ?><option value="<?= $k ?>"<?= $f['esito'] === $k ? ' selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="ir-canale">Canale</label><select id="ir-canale" name="canale" data-invia-al-cambio>
      <option value="">Tutti</option><?php foreach ($reg['canali'] as $c): ?><option value="<?= h($c) ?>"<?= $f['canale'] === $c ? ' selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="ir-giorni">Periodo</label><select id="ir-giorni" name="giorni" data-invia-al-cambio>
      <?php foreach (['' => 'Ultimi 90 giorni', '1' => 'Ultime 24 ore', '7' => 'Ultimi 7 giorni', '30' => 'Ultimi 30 giorni'] as $k => $n): ?><option value="<?= $k ?>"<?= $f['giorni'] === (string)$k ? ' selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></div>
    <noscript><button type="submit" class="btn btn-secondary btn-sm">Filtra</button></noscript>
  </form>
  <?php if (!$reg['righe']): ?>
  <p class="ir-nota" id="ir-vuoto">Nessuna riga<?= array_filter($f) ? ' con questi filtri' : ': il sito non ha ancora ricevuto chiamate né mandato webhook' ?>.</p>
  <?php else: ?>
  <p class="hint"><?= (int)$reg['totale'] ?> righe.</p>
  <table class="ir-tab" id="ir-righe"><thead><tr><th>Data</th><th>Verso</th><th>Canale</th><th>Esito</th><th>Motivo</th></tr></thead><tbody>
  <?php foreach ($reg['righe'] as $r): $d = json_decode((string)$r['dati'], true); ?><tr>
    <td data-label="Data"><?= h($data($r['creato'])) ?></td>
    <td data-label="Verso" class="ir-corto"><?= h($versi[$r['verso']] ?? (string)$r['verso']) ?></td>
    <td data-label="Canale"><?= h((string)$r['canale']) ?><?= !empty($r['chiave_nome']) ? '<br><span class="hint">chiave «' . h((string)$r['chiave_nome']) . '»</span>' : '' ?></td>
    <td data-label="Esito" class="ir-corto"><span class="ir-esito ir-esito-<?= h((string)$r['esito']) ?>"><?= h($esiti[$r['esito']] ?? (string)$r['esito']) ?></span></td>
    <td data-label="Motivo"><?= h((string)$r['motivo']) ?><?php if (is_array($d) && $d): ?><br><span class="ir-dati"><?= h(implode(' · ', array_map(fn($k, $v) => $k . ': ' . (is_array($v) ? implode(', ', array_map(fn($x) => is_scalar($x) ? (string)$x : '...', $v)) : (is_bool($v) ? ($v ? 'sì' : 'no') : (string)$v)), array_keys($d), $d))) ?></span><?php endif; ?>
      <?php if ((int)$r['coda_id'] && in_array($r['coda_stato'] ?? '', ['attesa', 'fallito'], true) && $r['esito'] !== 'ok'): ?><form method="post" style="margin-top:.3rem"><?= csrf_field() ?><input type="hidden" name="azione" value="riprova"><input type="hidden" name="id" value="<?= (int)$r['coda_id'] ?>"><button type="submit" class="btn btn-secondary btn-sm">Riprova</button></form><?php endif; ?></td>
  </tr><?php endforeach; ?>
  </tbody></table>
  <?php if ($reg['pagine'] > 1): ?><nav class="ir-pagine" aria-label="Pagine del registro">
    <?php if ($reg['pagina'] > 1): ?><a class="btn btn-secondary btn-sm" href="<?= h($qs(['pagina' => (string)($reg['pagina'] - 1)])) ?>">Più recenti</a><?php endif; ?>
    <span class="hint">Pagina <?= (int)$reg['pagina'] ?> di <?= (int)$reg['pagine'] ?></span>
    <?php if ($reg['pagina'] < $reg['pagine']): ?><a class="btn btn-secondary btn-sm" href="<?= h($qs(['pagina' => (string)($reg['pagina'] + 1)])) ?>">Più vecchie</a><?php endif; ?>
  </nav><?php endif; ?>
  <?php endif; ?>
</section>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
