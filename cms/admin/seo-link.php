<?php
/**
 * SEO e AEO > Salute dei link (2.65.0, proposta 14): link rotti, link che passano da un redirect con "Correggi tutti", pagine
 * orfane, link in entrata, testi dei link che non dicono niente, link esterni controllati a richiesta. Motore in
 * includes/seo-link-salute.php (manuale tecnico 66.7). Solo per l'amministratore.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/seo.php';
require_once dirname(__DIR__) . '/includes/sito-seo.php';
require_once dirname(__DIR__) . '/includes/menu-nav.php';
require_once dirname(__DIR__) . '/sito/viste.php';
require_once dirname(__DIR__) . '/includes/seo-link-salute.php';
require_admin();

$adminTitle = 'Salute dei link';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    if ($azione === 'correggi') {
        $n = sl_correggi_redirect();
        flash('success', $n ? "Corretti i link in $n " . ($n === 1 ? 'contenuto' : 'contenuti') . ': ora puntano diritti all\'indirizzo d\'arrivo.' : 'Niente da correggere.');
        header('Location: seo-link.php#redirect', true, 303); exit;
    }
    if ($azione === 'esterni') {
        // al massimo sei controlli ogni dieci minuti (come il controllo dei motori)
        $t = array_values(array_filter((array)json_decode((string)get_setting('seo_link_volte', '[]'), true), fn($x) => is_int($x) && $x > time() - 600));
        if (count($t) >= 6) flash('error', 'Hai già fatto sei controlli negli ultimi dieci minuti: aspetta qualche minuto e riprova.');
        else {
            $t[] = time(); save_setting('seo_link_volte', json_encode($t));
            @set_time_limit(60);
            $e = sl_esterni_controlla();
            flash('success', 'Controllati ' . (int)$e['controllati'] . ' link esterni su ' . (int)$e['totale'] . '.' . ($e['totale'] > $e['controllati'] ? ' Premi di nuovo per i successivi.' : ''));
        }
        header('Location: seo-link.php#esterni', true, 303); exit;
    }
    // 3.1.0 seo: le correzioni con un clic dei link rotti e il controllo del giro quotidiano lanciato a mano (includes/seo310-pannello.php).
    if (in_array($azione, ['redirect310', 'sostituisci310', 'giro310'], true) && is_file(dirname(__DIR__) . '/includes/seo310-pannello.php')) {
        require_once dirname(__DIR__) . '/includes/seo310-pannello.php';
        try {
            if ($azione === 'redirect310') flash('success', seo310_link_redirect((string)($_POST['da'] ?? ''), (string)($_POST['a'] ?? '')));
            elseif ($azione === 'sostituisci310') flash('success', seo310_link_sostituisci((string)($_POST['fonte'] ?? ''), (int)($_POST['id'] ?? 0), (string)($_POST['da'] ?? ''), (string)($_POST['a'] ?? '')));
            else { @set_time_limit(60); flash('success', 'Controllo fatto: ' . seo310_link_giro(true) . '.'); }
        } catch (InvalidArgumentException $e) { flash('error', $e->getMessage()); }
        header('Location: seo-link.php#rotti', true, 303); exit;
    }
    header('Location: seo-link.php', true, 303); exit;
}

$an = sl_analisi();
// 3.1.0 seo: l'esito del controllo del giro quotidiano (quando e quanti), per la riga sopra la tabella.
$giro310 = is_file(dirname(__DIR__) . '/includes/seo310-pannello.php') ? (function () { require_once dirname(__DIR__) . '/includes/seo310-pannello.php'; return seo310_link_stato(); })() : null;
$est = sl_esterni_ultimo();
$rottiEst = array_filter($est['voci'] ?? [], 'sl_esterno_rotto');
$scheda = fn(array $d) => 'contenuto.php?tipo=' . ($d['tipo'] === 'post' ? 'articoli' : 'pagine') . '&amp;id=' . (int)$d['id'];
$titoli = [];
foreach (sito_contenuti_elenco('elenco') as $c) $titoli[$c['percorso']] = $c['titolo'];

require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.sl-largo{max-width:1000px}
.sl-nota{font-size:.85rem;color:var(--text-muted);line-height:1.5;margin:.4rem 0 0}
.sl-numeri{display:flex;flex-wrap:wrap;gap:1rem 2.2rem;margin:.3rem 0 .4rem}
.sl-numeri a{text-decoration:none;color:inherit}
.sl-numeri b{display:block;font-size:1.7rem;line-height:1.15;color:var(--text)}
.sl-numeri span{color:var(--text-muted);font-size:.88rem}
.sl-tab{width:100%;border-collapse:collapse;font-size:.88rem;margin:.6rem 0}
.sl-tab th,.sl-tab td{text-align:left;padding:.4rem .5rem;border-bottom:1px solid var(--border);vertical-align:top;overflow-wrap:anywhere}
.sl-tab td.sl-num,.sl-tab th.sl-num{text-align:right;white-space:nowrap}
.sl-no{color:var(--errore-testo);font-weight:600}
.sl-azioni{display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;margin-top:.8rem}
.sl310-correggi label{display:block;font-size:.8rem;color:var(--text-muted);margin-bottom:.15rem}.sl310-correggi input[type=text]{width:100%;max-width:22rem}
.sl310-correggi .sl-azioni{margin-top:.4rem}
</style>
<div class="sl-largo">
<section class="form-card">
  <h3>Riepilogo</h3>
  <p class="sl-nota" style="margin-top:0">Il pannello legge tutte le <?= (int)$an['contenuti'] ?> pagine e articoli pubblicati, come li vede chi visita, e guarda dove portano i loro link.</p>
  <div class="sl-numeri">
    <a href="#rotti"><b id="sl-n-rotti"><?= count($an['rotti']) ?></b><span>link rotti</span></a>
    <a href="#redirect"><b id="sl-n-redirect"><?= count($an['redirect']) ?></b><span>link che passano da un redirect</span></a>
    <a href="#orfane"><b id="sl-n-orfane"><?= count($an['orfane']) ?></b><span>pagine orfane</span></a>
    <a href="#ancore"><b id="sl-n-ancore"><?= count($an['ancore']) ?></b><span>testi che non dicono niente</span></a>
    <a href="#esterni"><b id="sl-n-esterni"><?= count($rottiEst) ?></b><span>link esterni rotti</span></a>
  </div>
</section>

<section class="form-card" id="rotti">
  <h3>Link rotti</h3>
  <?php if (!$an['rotti']): ?><p class="sl-nota" style="margin-top:0">Nessuno: ogni link interno porta a una pagina che c'è.</p><?php else: ?>
  <p class="sl-nota" style="margin-top:0">Chi clicca trova "pagina non trovata". Correggi il link nel contenuto, oppure crea un redirect dal vecchio indirizzo in <a href="seo.php?scheda=redirect">Redirect e 404</a>.</p>
  <table class="sl-tab" id="sl-tab-rotti"><thead><tr><th>Nella pagina</th><th>Link</th><th>Perché</th><?php if ($giro310 !== null): ?><th>Correggi con un clic</th><?php endif; ?></tr></thead><tbody>
  <?php foreach ($an['rotti'] as $_i => $r): ?><tr><td><a href="<?= $scheda($r) ?>"><?= h($r['titolo']) ?></a></td><td><code><?= h($r['link']) ?></code></td><td><?= $r['bozza'] !== '' ? 'porta a «' . h($r['bozza']) . '», che non è pubblicato' : 'nessuna pagina a questo indirizzo' ?></td>
    <?php if ($giro310 !== null): ?><td><form method="post" class="sl310-correggi"><?= csrf_field() ?><input type="hidden" name="da" value="<?= h($r['link']) ?>"><input type="hidden" name="fonte" value="<?= h($r['fonte']) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <label for="sl310-a-<?= (int)$_i ?>">Pagina giusta</label><input type="text" name="a" id="sl310-a-<?= (int)$_i ?>" required maxlength="500" placeholder="per esempio /servizi/" data-link-sito>
      <span class="sl-azioni"><button class="btn btn-secondary btn-sm" type="submit" name="azione" value="sostituisci310">Cambia il link in questa pagina</button><button class="btn btn-secondary btn-sm" type="submit" name="azione" value="redirect310" data-conferma="Creare un redirect 301 da <?= h($r['link']) ?> alla pagina scelta? Varrà per tutti i link e per chi arriva da fuori.">Redirect 301 da questo indirizzo</button></span>
    </form></td><?php endif; ?></tr><?php endforeach; ?>
  </tbody></table><?php endif; ?>
  <?php if ($giro310 !== null): ?>
  <form method="post" class="sl-azioni" id="sl310-giro"><?= csrf_field() ?><input type="hidden" name="azione" value="giro310">
    <span class="hint"><?= (int)$giro310['quando'] ? 'Il giro quotidiano li controlla da solo: l\'ultimo controllo, il ' . h(date('d/m/Y H:i', (int)$giro310['quando'])) . ', ha trovato ' . count((array)$giro310['voci']) . ' link rotti in ' . (int)$giro310['contenuti'] . ' contenuti.' : 'Il giro quotidiano li controlla da solo, a pezzi, senza rallentare il sito: il primo controllo non è ancora finito.' ?></span>
    <button class="btn btn-secondary btn-sm" type="submit">Controlla adesso</button></form>
  <?php endif; ?>
</section>

<section class="form-card" id="redirect">
  <h3>Link che passano da un redirect</h3>
  <?php if (!$an['redirect']): ?><p class="sl-nota" style="margin-top:0">Nessuno.</p><?php else: ?>
  <p class="sl-nota" style="margin-top:0">Funzionano, ma ogni clic fa un giro in più e i motori preferiscono il link diretto. <b>Correggi tutti</b> scrive l'indirizzo d'arrivo al posto di quello vecchio, nel testo e nei disegni dell'editor.</p>
  <table class="sl-tab" id="sl-tab-redirect"><thead><tr><th>Nella pagina</th><th>Link di adesso</th><th>Porta a</th></tr></thead><tbody>
  <?php foreach ($an['redirect'] as $r): ?><tr><td><a href="<?= $scheda($r) ?>"><?= h($r['titolo']) ?></a></td><td><code><?= h($r['da']) ?></code></td><td><code><?= h($r['a']) ?></code></td></tr><?php endforeach; ?>
  </tbody></table>
  <form method="post" class="sl-azioni"><?= csrf_field() ?><input type="hidden" name="azione" value="correggi"><button class="btn btn-primary btn-sm" type="submit" id="sl-correggi" data-conferma="Scrivere l'indirizzo d'arrivo al posto di quello vecchio in tutti i contenuti elencati?">Correggi tutti</button></form>
  <?php endif; ?>
</section>

<section class="form-card" id="orfane">
  <h3>Pagine orfane</h3>
  <?php if (!$an['orfane']): ?><p class="sl-nota" style="margin-top:0">Nessuna: ogni pagina è nel menu o collegata da un'altra.</p><?php else: ?>
  <p class="sl-nota" style="margin-top:0">Nessun'altra pagina le collega e non sono nei menu: chi visita non le trova e i motori le considerano poco importanti. Collegale da una pagina che parla dello stesso tema (nella scheda, il riquadro Collega suggerisce dove).</p>
  <ul class="sl-nota" id="sl-orfane"><?php foreach ($an['orfane'] as $o): ?><li><a href="<?= $scheda($o) ?>"><?= h($o['titolo']) ?></a> <span class="hint"><?= h($o['percorso']) ?></span></li><?php endforeach; ?></ul>
  <?php endif; ?>
</section>

<section class="form-card" id="entrata">
  <h3>Link in entrata</h3>
  <p class="sl-nota" style="margin-top:0">Quante altre pagine del sito collegano ognuna. Le pagine più importanti dovrebbero essere le più collegate.</p>
  <table class="sl-tab" id="sl-tab-entrata"><thead><tr><th>Pagina</th><th class="sl-num">Link da altre pagine</th></tr></thead><tbody>
  <?php foreach (array_slice($an['entrata'], 0, 40, true) as $p => $n): ?><tr><td><?= h($titoli[$p] ?? $p) ?> <span class="hint"><?= h($p) ?></span></td><td class="sl-num"><?= $n === 0 ? '<span class="sl-no">0</span>' : (int)$n ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <?php if (count($an['entrata']) > 40): ?><p class="sl-nota">Le prime 40 di <?= count($an['entrata']) ?>.</p><?php endif; ?>
</section>

<section class="form-card" id="ancore">
  <h3>Testi dei link che non dicono niente</h3>
  <?php if (!$an['ancore']): ?><p class="sl-nota" style="margin-top:0">Nessuno: i link dicono dove portano.</p><?php else: ?>
  <p class="sl-nota" style="margin-top:0">"Clicca qui" o "leggi di più" non dicono dove porta il link: né a chi usa un lettore di schermo, né ai motori. Scrivi il nome della pagina, per esempio "i prezzi dei servizi".</p>
  <table class="sl-tab" id="sl-tab-ancore"><thead><tr><th>Nella pagina</th><th>Testo del link</th><th>Porta a</th></tr></thead><tbody>
  <?php foreach (array_slice($an['ancore'], 0, 100) as $a): ?><tr><td><a href="<?= $scheda($a) ?>"><?= h($a['titolo']) ?></a></td><td>«<?= h($a['testo']) ?>»</td><td><code><?= h(mb_substr($a['href'], 0, 120)) ?></code></td></tr><?php endforeach; ?>
  </tbody></table><?php endif; ?>
</section>

<section class="form-card" id="esterni">
  <h3>Link esterni</h3>
  <p class="sl-nota" style="margin-top:0">Nel sito ci sono <b><?= count($an['esterni']) ?></b> link verso altri siti. Il controllo li apre dal tuo server, <?= SL_ESTERNI_MAX ?> per volta, e dice quali non rispondono più. Le pagine con link rotti finiscono anche fra i contenuti da aggiornare.</p>
  <form method="post" class="sl-azioni"><?= csrf_field() ?><input type="hidden" name="azione" value="esterni"><button class="btn btn-primary btn-sm" type="submit" id="sl-esterni-vai"<?= !$an['esterni'] ? ' disabled' : '' ?>>Controlla i link esterni</button>
    <?php if (!empty($est['quando'])): ?><span class="hint">Ultimo controllo: <?= h(date('d/m/Y H:i', (int)$est['quando'])) ?>.</span><?php endif; ?></form>
  <?php if ($rottiEst): ?>
  <table class="sl-tab" id="sl-tab-esterni"><thead><tr><th>Link</th><th>Risposta</th><th>Nelle pagine</th></tr></thead><tbody>
  <?php foreach ($rottiEst as $u => $v): ?><tr><td><code><?= h(mb_substr($u, 0, 140)) ?></code></td><td class="sl-no"><?= (int)$v['codice'] ? 'risponde ' . (int)$v['codice'] : h($v['errore'] ?: 'non risponde') ?></td>
    <td><?= implode(', ', array_map(fn($p) => '<a href="' . $scheda($p) . '">' . h($p['titolo']) . '</a>', (array)$v['pagine'])) ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <?php elseif (!empty($est['quando'])): ?><p class="sl-nota" id="sl-esterni-ok">Tutti i link controllati rispondono.</p><?php endif; ?>
</section>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
