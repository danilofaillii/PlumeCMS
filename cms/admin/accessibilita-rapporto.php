<?php
/**
 * Impostazioni > Accessibilità > Rapporto per il cliente (3.16.0, manuale tecnico 107): una pagina da stampare (dal browser,
 * anche in PDF) con il nome e il logo del sito, il punteggio, l'andamento degli ultimi controlli, i problemi per tipo, quelli
 * sistemati dall'ultima volta e quelli da sistemare. I grafici sono SVG e CSS con il testo accanto (si leggono anche senza
 * vederli). È un documento per il cliente, non una pagina del pannello: colori suoi, chiari, uguali in ogni aspetto e in stampa.
 * Solo per l'amministratore.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/accessibilita.php';
require_admin();

$u = acc_ultimo();
if (!$u) { flash('error', 'Il rapporto arriva dopo il primo controllo: premi "Controlla adesso".'); header('Location: accessibilita.php', true, 303); exit; }
$prima = acc_ultimo(1);
$storico = array_reverse(acc_storico(12));
$voci = acc_pagine((int)$u['id']);
$conf = acc_confronto($u, $prima);
$sito = (string)cms_impostazione('sito_nome', '');
$url = cms_url_sito();
$logo = '';
if (is_file(dirname(__DIR__) . '/includes/design.php')) { require_once dirname(__DIR__) . '/includes/design.php'; try { $logo = (string)(design_valori()['sito']['logo'] ?? ''); } catch (Throwable $e) { $logo = ''; } }
if ($logo !== '' && !preg_match('~^(https?://|/)~', $logo)) $logo = '';
$quando = date('d/m/Y', strtotime((string)($u['fine'] ?: $u['quando'])));

// I problemi per tipo, dal più frequente.
$perTipo = [];
foreach ((array)$u['riassunto'] as $c => $n) if (isset(ACC_CODICI[$c])) $perTipo[$c] = (int)$n;
arsort($perTipo);
$massimo = max(1, ...array_values($perTipo ?: [1]));
// Da sistemare: per pagina, dal punteggio più basso.
$daFare = [];
foreach ($voci as $v) {
    $p = array_values(array_filter($v['problemi'], fn($x) => isset(ACC_PESI[$x['g']])));
    if ($p) $daFare[] = [$v, $p];
}
// 3.16.4: dove sta il problema, per chi lo passa a un'AI: il widget (tipo e codice) dentro la pagina.
if (!function_exists('editor_definizioni') && is_file(dirname(__DIR__) . '/includes/editor.php')) require_once dirname(__DIR__) . '/includes/editor.php';
$defW = [];
try { $defW = function_exists('editor_definizioni') ? editor_definizioni() : []; } catch (Throwable $e) { $defW = []; }
$nomeWidget = function (array $p) use ($defW): string {
    $t = (string)($p['t'] ?? ''); $w = (string)($p['w'] ?? '');
    if ($t === '' && $w === '') return '';
    $et = $t !== '' ? (string)($defW[$t]['etichetta'] ?? $t) : '';
    return ' <span class="piccolo">nel widget ' . h($et !== '' ? $et : 'senza nome') . ($w !== '' && preg_match('/^[a-z0-9]{1,20}$/', $w) ? ' (codice ' . h($w) . ')' : '') . '</span>';
};
$classe = fn(int $p) => $p >= 90 ? 'ok' : ($p >= 70 ? 'att' : 'no');

header('Cache-Control: no-store');
?><!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Rapporto di accessibilità<?= $sito !== '' ? ' di ' . h($sito) : '' ?></title>
<style>
:root{--t:#1b1f27;--t2:#4a5262;--b:#d5d9e1;--f:#f4f6f9;--ok:#1d6b3a;--att:#8a5300;--no:#a1262d;--blu:#1f4fbf}
*{box-sizing:border-box}
body{margin:0;background:#fff;color:var(--t);font:16px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}
.foglio{max-width:860px;margin:0 auto;padding:24px 16px 48px}
.testa{display:flex;flex-wrap:wrap;gap:16px;align-items:center;justify-content:space-between;border-bottom:2px solid var(--t);padding-bottom:12px}
.testa img{max-height:56px;max-width:220px;width:auto;height:auto}
.testa h1{font-size:1.5rem;margin:0}.testa p{margin:0;color:var(--t2)}
h2{font-size:1.15rem;margin:28px 0 8px;break-after:avoid}
.riassunto{display:flex;flex-wrap:wrap;gap:20px;align-items:center;margin-top:16px}
.voto{width:120px;height:120px;border-radius:50%;border:8px solid currentColor;display:flex;flex-direction:column;align-items:center;justify-content:center}
.voto b{font-size:2.4rem;line-height:1}.voto span{font-size:.8rem;color:var(--t2)}
.ok{color:var(--ok)}.att{color:var(--att)}.no{color:var(--no)}
.conti{list-style:none;margin:0;padding:0}.conti li{padding:2px 0}
.nota{background:var(--f);border-left:4px solid var(--blu);padding:10px 14px;margin:20px 0;color:var(--t2)}
.barre{list-style:none;margin:0;padding:0}
.barre li{display:grid;grid-template-columns:minmax(0,1fr);gap:2px;padding:6px 0;border-bottom:1px solid var(--b)}
.barre .r{display:flex;align-items:center;gap:8px}.barre .r span:first-child{flex:1;min-width:0;overflow-wrap:anywhere}
.barra{height:10px;background:var(--f);border-radius:5px;overflow:hidden}.barra i{display:block;height:100%;background:var(--blu)}
.barra i.s{background:var(--no)}.barra i.m{background:var(--att)}.barra i.l{background:var(--t2)}
svg{max-width:100%;height:auto;display:block}
.elenco{margin:0;padding-left:20px}.elenco li{margin:4px 0;overflow-wrap:anywhere}
.pagina{border:1px solid var(--b);border-radius:8px;padding:10px 14px;margin:10px 0;break-inside:avoid}
.pagina h3{font-size:1rem;margin:0 0 4px;display:flex;gap:8px;align-items:baseline;flex-wrap:wrap}
.pt{font-weight:700;border:1px solid currentColor;border-radius:6px;padding:0 6px}
.piccolo{color:var(--t2);font-size:.9rem}
.indirizzo{margin:0 0 4px;color:var(--t2);font-size:.9rem;overflow-wrap:anywhere}
.come dt{font-weight:700;margin-top:10px}.come dd{margin:2px 0 0 0;color:var(--t)}
.stampa{margin:16px 0}.stampa button{font:inherit;padding:10px 18px;min-height:44px;border:2px solid var(--blu);background:var(--blu);color:#fff;border-radius:8px;cursor:pointer}
.stampa a{color:var(--blu);margin-left:12px}
@media print{.stampa{display:none}.foglio{padding:0}body{font-size:12pt}a{color:inherit;text-decoration:none}}
</style>
<script src="<?= pannello_file('assets/pannello.js') ?>" defer></script>
</head>
<body>
<main class="foglio" id="rapporto">
  <div class="stampa"><button type="button" data-pn-stampa>Stampa o salva in PDF</button><a href="accessibilita.php">Torna al pannello</a></div>
  <header class="testa">
    <div><h1>Rapporto di accessibilità</h1><p><?= h($sito !== '' ? $sito : preg_replace('~^https?://~', '', $url)) ?><?= $url !== '' ? ', ' . h(preg_replace('~^https?://~', '', $url)) : '' ?></p><p>Controllo del <?= h($quando) ?></p></div>
    <?php if ($logo !== ''): ?><img src="<?= h($logo) ?>" alt="Logo di <?= h($sito) ?>"><?php endif; ?>
  </header>

  <section aria-labelledby="r-sintesi">
    <h2 id="r-sintesi">In sintesi</h2>
    <div class="riassunto">
      <div class="voto <?= $classe((int)$u['punteggio']) ?>" id="r-punteggio"><b><?= (int)$u['punteggio'] ?></b><span>su 100</span></div>
      <ul class="conti">
        <li><b><?= (int)$u['voci'] ?></b> pagine e parti del sito controllate</li>
        <li><b><?= (int)$u['seri'] ?></b> problemi seri, <b><?= (int)$u['medi'] ?></b> da sistemare, <b><?= (int)$u['lievi'] ?></b> da guardare</li>
        <?php if ($prima): ?><li>Al controllo prima (<?= h(date('d/m/Y', strtotime((string)$prima['quando']))) ?>) il punteggio era <b><?= (int)$prima['punteggio'] ?></b>: <?= (int)$u['punteggio'] > (int)$prima['punteggio'] ? 'è migliorato' : ((int)$u['punteggio'] < (int)$prima['punteggio'] ? 'è sceso' : 'è uguale') ?>.</li><?php endif; ?>
        <li><b><?= count($conf['sistemati']) ?></b> problemi sistemati dall'ultima volta, <b><?= count($conf['nuovi']) ?></b> nuovi</li>
      </ul>
    </div>
    <p class="nota">Il controllo è automatico e misura quello che una macchina può verificare (testi alternativi, etichette dei campi, titoli, link, contrasto dei colori, video, tabelle). Non copre tutti i criteri delle linee guida WCAG 2.1 livello AA: alcune cose si verificano solo a mano. Il punteggio non è un certificato e non attesta il rispetto della legge.</p>
  </section>

  <?php if (count($storico) > 1): $n = count($storico); $l = 640; $a = 180; $px = fn($i) => 40 + ($n > 1 ? $i * ($l - 60) / ($n - 1) : 0); $py = fn($v) => 20 + (100 - $v) * ($a - 50) / 100; ?>
  <section aria-labelledby="r-andamento">
    <h2 id="r-andamento">Come è andato nel tempo</h2>
    <svg viewBox="0 0 <?= $l ?> <?= $a ?>" role="img" aria-labelledby="r-andamento-desc">
      <desc id="r-andamento-desc">Punteggio degli ultimi <?= $n ?> controlli: <?= h(implode(', ', array_map(fn($s) => date('d/m', strtotime($s['quando'])) . ' ' . (int)$s['punteggio'], $storico))) ?>.</desc>
      <?php foreach ([0, 50, 100] as $g): ?><line x1="36" x2="<?= $l - 10 ?>" y1="<?= $py($g) ?>" y2="<?= $py($g) ?>" stroke="#d5d9e1"/><text x="30" y="<?= $py($g) + 4 ?>" font-size="11" text-anchor="end" fill="#4a5262"><?= $g ?></text><?php endforeach; ?>
      <polyline fill="none" stroke="#1f4fbf" stroke-width="3" points="<?= h(implode(' ', array_map(fn($i) => round($px($i), 1) . ',' . round($py((int)$storico[$i]['punteggio']), 1), array_keys($storico)))) ?>"/>
      <?php foreach ($storico as $i => $s): ?><circle cx="<?= round($px($i), 1) ?>" cy="<?= round($py((int)$s['punteggio']), 1) ?>" r="4" fill="#1f4fbf"/><text x="<?= round($px($i), 1) ?>" y="<?= $a - 12 ?>" font-size="11" text-anchor="middle" fill="#4a5262"><?= h(date('d/m', strtotime($s['quando']))) ?></text><text x="<?= round($px($i), 1) ?>" y="<?= round($py((int)$s['punteggio']) - 8, 1) ?>" font-size="11" text-anchor="middle" fill="#1b1f27"><?= (int)$s['punteggio'] ?></text><?php endforeach; ?>
    </svg>
  </section>
  <?php endif; ?>

  <?php if ($perTipo): ?>
  <section aria-labelledby="r-tipi">
    <h2 id="r-tipi">I problemi per tipo</h2>
    <ul class="barre">
    <?php foreach ($perTipo as $c => $num): $g = ACC_CODICI[$c][1]; ?>
      <li><div class="r"><span><?= h(ACC_CODICI[$c][0]) ?> <span class="piccolo">(<?= h(mb_strtolower(ACC_GRAVITA[$g] ?? '')) ?>)</span></span><b><?= $num ?></b></div><div class="barra" aria-hidden="true"><i class="<?= h($g) ?>" style="width:<?= max(2, (int)round($num * 100 / $massimo)) ?>%"></i></div></li>
    <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

  <?php if ($conf['sistemati']): ?>
  <section aria-labelledby="r-fatti">
    <h2 id="r-fatti">Sistemati dall'ultimo controllo</h2>
    <ul class="elenco" id="r-sistemati"><?php foreach ($conf['sistemati'] as [$t, $p]): ?><li><?= h(ACC_CODICI[$p['c']][0] ?? $p['c']) ?>: <?= h($t) ?></li><?php endforeach; ?></ul>
  </section>
  <?php endif; ?>

  <?php if ($perTipo): ?>
  <section aria-labelledby="r-come">
    <h2 id="r-come">Come si sistemano</h2>
    <dl class="come" id="r-come-elenco"><?php foreach (array_keys($perTipo) as $c): ?><dt><?= h(ACC_CODICI[$c][0]) ?></dt><dd><?= h(ACC_CODICI[$c][2]) ?> <b>Cosa fare:</b> <?= h(ACC_CODICI[$c][3]) ?></dd><?php endforeach; ?></dl>
  </section>
  <?php endif; ?>

  <section aria-labelledby="r-dafare">
    <h2 id="r-dafare">Da sistemare</h2>
    <?php if (!$daFare && !array_filter((array)$u['sito'], fn($p) => isset(ACC_PESI[$p['g'] ?? '']))): ?><p id="r-niente">Nessun problema trovato dai controlli automatici.</p><?php endif; ?>
    <?php foreach ((array)$u['sito'] as $p): if (!isset(ACC_PESI[$p['g'] ?? ''], ACC_CODICI[$p['c']])) continue; ?>
    <div class="pagina"><h3>Tutto il sito</h3><p><?= h(ACC_CODICI[$p['c']][0]) ?><?= $p['d'] !== '' ? ': ' . h($p['d']) : '' ?>. <?= h(ACC_CODICI[$p['c']][3]) ?></p></div>
    <?php endforeach; ?>
    <?php foreach ($daFare as [$v, $ps]): ?>
    <div class="pagina"><h3><span class="pt <?= $classe((int)$v['punteggio']) ?>"><?= (int)$v['punteggio'] ?></span> <?= h($v['titolo']) ?></h3>
      <?php if ($v['percorso'] !== ''): ?><p class="indirizzo"><?= h(rtrim($url, '/') . '/' . ltrim((string)$v['percorso'], '/')) ?></p><?php endif; ?>
      <ul class="elenco"><?php foreach ($ps as $p): ?><li><b><?= h(ACC_GRAVITA[$p['g']] ?? '') ?>:</b> <?= h(ACC_CODICI[$p['c']][0] ?? $p['c']) ?><?= $p['d'] !== '' ? ' <span class="piccolo">(' . h($p['d']) . ')</span>' : '' ?><?= $nomeWidget($p) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endforeach; ?>
  </section>
  <p class="piccolo">Rapporto preparato il <?= h(date('d/m/Y')) ?> con gli strumenti di controllo del sito.</p>
</main>
</body>
</html>
