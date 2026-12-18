<?php
/**
 * SEO e AEO > Le AI e il tuo sito (2.65.0, proposta 17): quali robot delle intelligenze artificiali leggono il sito, quante
 * persone arrivano dagli assistenti, e i collegamenti al controllo "I motori riescono a leggere il sito?" (2.61.0) e ai
 * robot fermati in robots.txt. Motore in includes/seo-ai.php (manuale tecnico 66.5). Solo per l'amministratore.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/seo.php';
require_once dirname(__DIR__) . '/includes/seo-ai.php';
require_admin();

$adminTitle = 'Le AI e il tuo sito';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    if ($azione === 'registro') {
        $spento = !empty($_POST['spento']);
        save_setting('seo_ai_spento', $spento ? '1' : '0');
        flash('success', $spento ? 'Registro delle AI spento: da adesso non si conta più niente (i numeri già raccolti restano).' : 'Registro delle AI acceso.');
    } elseif ($azione === 'svuota') {
        if (seo_ai_pronto()) db()->exec('DELETE FROM ' . tbl('seo_ai'));
        flash('success', 'Registro delle AI svuotato.');
    }
    header('Location: seo-ai.php', true, 303);
    exit;
}

$giorni = in_array((int)($_GET['giorni'] ?? 30), [7, 30, 90, 365], true) ? (int)($_GET['giorni'] ?? 30) : 30;
$r = seo_ai_riepilogo($giorni);
$spento = get_setting('seo_ai_spento', '') === '1';
$totBot = array_sum(array_column($r['bot'], 'n'));
$totVis = array_sum(array_column($r['visita'], 'n'));
$fermati = array_keys(array_filter((array)(seo_cfg()['robots_txt']['ai'] ?? [])));
$data = fn(string $t) => $t === '' ? '' : date('d/m/Y H:i', strtotime($t) ?: time());

// la serie per il grafico: un valore per giorno, anche i giorni vuoti
$serie = [];
for ($i = $giorni - 1; $i >= 0; $i--) { $g = date('Y-m-d', strtotime("-$i day")); $serie[$g] = $r['serie'][$g] ?? []; }
$massimo = max(1, ...array_values(array_map(fn($x) => (int)($x['bot'] ?? 0) + (int)($x['visita'] ?? 0), $serie ?: [[]])));

require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.ai-largo{max-width:1000px}
.ai-numeri{display:flex;flex-wrap:wrap;gap:1rem 2.2rem;margin:.3rem 0 .8rem}
.ai-numeri div b{display:block;font-size:1.7rem;line-height:1.15;color:var(--text)}
.ai-numeri div span{color:var(--text-muted);font-size:.88rem}
.ai-tab{width:100%;border-collapse:collapse;font-size:.88rem;margin:.6rem 0}
.ai-tab th,.ai-tab td{text-align:left;padding:.4rem .5rem;border-bottom:1px solid var(--border);vertical-align:top;overflow-wrap:anywhere}
.ai-tab td.ai-num,.ai-tab th.ai-num{text-align:right;white-space:nowrap}
.ai-nota{font-size:.85rem;color:var(--text-muted);line-height:1.5;margin:.5rem 0 0}
.ai-periodo{display:flex;flex-wrap:wrap;gap:.4rem;margin:.2rem 0 1rem}
.ai-periodo a{padding:.3rem .7rem;border:1px solid var(--border);border-radius:999px;text-decoration:none;color:var(--text);font-size:.85rem}
/* 3.15.1: --accent non esiste nel pannello (periodo scelto, barre e legenda erano invisibili): ora --coral e --su-accento degli aspetti */
.ai-periodo a[aria-current]{background:var(--coral);border-color:var(--coral);color:var(--su-accento)}
.ai-grafico{display:flex;align-items:flex-end;gap:2px;height:110px;margin:.6rem 0 .2rem;border-bottom:1px solid var(--border)}
.ai-grafico span{flex:1;min-width:2px;display:flex;flex-direction:column-reverse}
.ai-grafico i{display:block;background:var(--coral)}.ai-grafico i.v{background:var(--successo-testo)}
.ai-legenda{display:flex;gap:1rem;font-size:.82rem;color:var(--text-muted)}
.ai-legenda b{display:inline-block;width:.8rem;height:.8rem;border-radius:2px;background:var(--coral);vertical-align:-1px;margin-right:.3rem}
.ai-legenda b.v{background:var(--successo-testo)}
.ai-azioni{display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;margin-top:1rem}
</style>
<div class="ai-largo">
<nav class="ai-periodo" aria-label="Periodo">
  <?php foreach ([7 => 'Ultimi 7 giorni', 30 => 'Ultimi 30 giorni', 90 => 'Ultimi 3 mesi', 365 => 'Ultimo anno'] as $g => $et): ?>
    <a href="seo-ai.php?giorni=<?= $g ?>"<?= $g === $giorni ? ' aria-current="page"' : '' ?>><?= h($et) ?></a>
  <?php endforeach; ?>
</nav>

<section class="form-card" id="riepilogo">
  <h3>Chi legge il sito</h3>
  <p class="ai-nota" style="margin-top:0">Le intelligenze artificiali leggono le pagine con i loro robot (per imparare, per cercare, o quando una persona chiede di aprire una pagina) e mandano persone al sito quando lo citano nelle risposte. Qui li conti: niente indirizzi IP e niente dati delle persone, solo quante volte al giorno e l'ultima pagina aperta.</p>
  <?php if ($spento): ?><p class="flash flash-info" role="status">Il registro è spento: i numeri qui sotto sono quelli raccolti prima.</p><?php endif; ?>
  <div class="ai-numeri">
    <div><b id="ai-tot-bot"><?= number_format($totBot, 0, ',', '.') ?></b><span>pagine lette dai robot</span></div>
    <div><b id="ai-tot-visite"><?= number_format($totVis, 0, ',', '.') ?></b><span>visite arrivate dagli assistenti</span></div>
    <div><b><?= count($r['bot']) ?></b><span>robot diversi</span></div>
  </div>
  <?php if ($totBot + $totVis > 0): ?>
  <div class="ai-grafico" role="img" aria-label="Richieste giorno per giorno: <?= (int)$totBot ?> dei robot, <?= (int)$totVis ?> visite dagli assistenti">
    <?php foreach ($serie as $g => $x): $b = (int)($x['bot'] ?? 0); $v = (int)($x['visita'] ?? 0); ?>
      <span title="<?= h(date('d/m', strtotime($g))) ?>: <?= $b ?> robot, <?= $v ?> visite"><i style="height:<?= round($b / $massimo * 108) ?>px"></i><i class="v" style="height:<?= round($v / $massimo * 108) ?>px"></i></span>
    <?php endforeach; ?>
  </div>
  <div class="ai-legenda"><span><b></b>Robot</span><span><b class="v"></b>Visite dagli assistenti</span></div>
  <?php else: ?>
  <p class="ai-nota" id="ai-vuoto">Nel periodo scelto nessun robot delle AI e nessuna visita dagli assistenti. Se il sito è nuovo è normale; se dura, guarda il controllo qui sotto.</p>
  <?php endif; ?>
</section>

<section class="form-card" id="robot">
  <h3>I robot delle AI</h3>
  <?php if (!$r['bot']): ?>
    <p class="ai-nota">Ancora nessuno.</p>
  <?php else: ?>
  <table class="ai-tab" id="ai-tab-robot">
    <thead><tr><th>Robot</th><th>Di chi è, a cosa serve</th><th class="ai-num">Pagine lette</th><th class="ai-num">Giorni</th><th>Ultima volta</th></tr></thead>
    <tbody>
    <?php foreach ($r['bot'] as $b): $inf = SEO_AI_BOT[$b['nome']] ?? ['', '']; ?>
      <tr><td><b><?= h($b['nome']) ?></b><?= in_array($b['nome'], $fermati, true) ? ' <span class="hint">(fermato in robots.txt)</span>' : '' ?></td><td><?= h($inf[0]) ?><?= $inf[1] !== '' ? ', ' . h($inf[1]) : '' ?></td>
        <td class="ai-num"><?= number_format($b['n'], 0, ',', '.') ?></td><td class="ai-num"><?= (int)$b['giorni'] ?></td><td><?= h($data($b['ultima'])) ?><br><span class="hint"><?= h($b['pagina']) ?></span></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="ai-nota">Googlebot e Bingbot ci sono per confronto: sono i robot della ricerca classica (Bing serve anche a Copilot). Un robot può dire di essere un altro: i numeri sono indicativi.</p>
  <?php endif; ?>
</section>

<section class="form-card" id="visite">
  <h3>Le persone che arrivano dagli assistenti</h3>
  <?php if (!$r['visita']): ?>
    <p class="ai-nota">Ancora nessuna. Si contano quando una persona apre il sito da un link in ChatGPT, Perplexity, Gemini, Copilot, Claude e simili (alcuni assistenti non dicono da dove arriva la persona: quelle visite non si vedono).</p>
  <?php else: ?>
  <table class="ai-tab" id="ai-tab-visite">
    <thead><tr><th>Assistente</th><th class="ai-num">Visite</th><th class="ai-num">Giorni</th><th>Ultima visita e pagina</th></tr></thead>
    <tbody>
    <?php foreach ($r['visita'] as $v): ?>
      <tr><td><b><?= h($v['nome']) ?></b></td><td class="ai-num"><?= number_format($v['n'], 0, ',', '.') ?></td><td class="ai-num"><?= (int)$v['giorni'] ?></td><td><?= h($data($v['ultima'])) ?><br><span class="hint"><?= h($v['pagina']) ?></span></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>

<section class="form-card" id="leggono">
  <h3>Possono leggerlo davvero?</h3>
  <p class="ai-nota" style="margin-top:0">Se un robot non compare mai, il motivo può essere il firewall dell'hosting, che gli mostra una pagina di verifica invece del sito, o robots.txt che lo ferma.</p>
  <ul class="ai-nota">
    <li><a href="seo.php?scheda=motori#leggono">I motori riescono a leggere il sito?</a>: il controllo che apre il sito come i robot di Google, Bing e delle AI.</li>
    <li><a href="seo.php?scheda=globale#robots-txt">robots.txt</a>: <?= $fermati ? 'oggi fermi ' . h(implode(', ', $fermati)) . '.' : 'oggi non fermi nessun robot delle AI.' ?></li>
    <li><a href="seo.php?scheda=schema#chi-sei">llms.txt, testo semplice delle pagine e Chi sei sul web</a>: quello che le AI leggono per capire chi sei.</li>
  </ul>
  <form method="post" class="ai-azioni"><?= csrf_field() ?><input type="hidden" name="azione" value="registro">
    <?php if ($spento): ?><button class="btn btn-primary btn-sm" type="submit">Accendi il registro</button>
    <?php else: ?><input type="hidden" name="spento" value="1"><button class="btn btn-secondary btn-sm" type="submit">Spegni il registro</button><?php endif; ?>
  </form>
  <form method="post" class="ai-azioni"><?= csrf_field() ?><input type="hidden" name="azione" value="svuota"><button class="btn btn-secondary btn-sm" type="submit" data-conferma="Cancellare tutti i numeri raccolti sulle AI?">Svuota il registro</button></form>
</section>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
