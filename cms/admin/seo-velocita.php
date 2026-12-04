<?php
/**
 * SEO e AEO > Velocità (2.63.0): quanto sono veloci le 20 pagine più visitate, misurato dal server, e, con la chiave gratuita di
 * PageSpeed Insights, i dati veri degli utenti di Chrome. Motore in includes/seo-velocita.php (manuale tecnico, capitolo 64).
 * Solo per l'amministratore. Le azioni (controlla, google) sono POST con il gettone ma leggono e basta: non svuotano le pagine
 * pronte (pp_pannello_sola_lettura in includes/pagine-pronte.php). Salvare la chiave invece sì (azione chiave).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/seo.php';
require_once dirname(__DIR__) . '/includes/seo-velocita.php';
require_admin();

$adminTitle = 'Velocità delle pagine';
$errChiave = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    if ($azione === 'controlla') {
        if (!vel_permesso(true)) flash('error', 'Hai già fatto sei controlli negli ultimi dieci minuti: aspetta qualche minuto e riprova.');
        else { @set_time_limit(90); $r = vel_controlla(); flash($r['errore'] === '' ? 'success' : 'error', $r['errore'] === '' ? 'Controllo fatto: ' . count($r['pagine']) . ' pagine misurate.' : $r['errore']); }
        header('Location: seo-velocita.php#controllo', true, 303); exit;
    }
    if ($azione === 'chiave') {
        $errChiave = vel_chiave_salva(is_string($_POST['chiave'] ?? null) ? $_POST['chiave'] : '');
        if ($errChiave === '') {
            flash('success', trim((string)($_POST['chiave'] ?? '')) === '' ? 'Chiave di PageSpeed Insights tolta.' : 'Chiave di PageSpeed Insights salvata.');
            header('Location: seo-velocita.php#google', true, 303); exit;
        }
    }
    if ($azione === 'google') {
        if (!vel_permesso(true)) flash('error', 'Hai già fatto sei controlli negli ultimi dieci minuti: aspetta qualche minuto e riprova.');
        else { @set_time_limit(90); $g = vel_google(); flash($g['ok'] ? 'success' : 'error', $g['ok'] ? 'Google ha risposto: i dati sono qui sotto.' : $g['errore']); }
        header('Location: seo-velocita.php#google', true, 303); exit;
    }
}

$ultimo = vel_ultimo();
$google = vel_google_ultimo();
$haChiave = (string)get_setting('velocita_pagespeed', '') !== '';
$esitoParola = ['ok' => ['&#10003;', 'Bene'], 'att' => ['!', 'Da migliorare'], 'ko' => ['&#10007;', 'Lenta']];
$catParola = ['FAST' => ['&#10003;', 'buono', 'ok'], 'AVERAGE' => ['!', 'da migliorare', 'att'], 'SLOW' => ['&#10007;', 'lento', 'ko']];

require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.vel-largo{max-width:1000px}
.vel-numeri{display:flex;flex-wrap:wrap;gap:1rem 2.2rem;margin:.3rem 0 .8rem}
.vel-numeri div b{display:block;font-size:1.7rem;line-height:1.15;color:var(--text)}
.vel-numeri div span{color:var(--text-muted);font-size:.88rem}
.vel-tab{width:100%;border-collapse:collapse;font-size:.88rem;margin:.6rem 0}
.vel-tab th,.vel-tab td{text-align:left;padding:.4rem .5rem;border-bottom:1px solid var(--border);vertical-align:top;overflow-wrap:anywhere}
.vel-tab td.vel-num,.vel-tab th.vel-num{text-align:right;white-space:nowrap}
.vel-esito{display:inline-flex;gap:.35rem;align-items:center;font-weight:600;padding:.1rem .5rem;border-radius:999px;border:1px solid var(--border);white-space:nowrap}
.vel-esito.ok{background:var(--successo-chiaro);color:var(--successo-testo);border-color:var(--successo-bordo)}
.vel-esito.att{background:var(--attenzione-chiaro);color:var(--attenzione-testo);border-color:var(--attenzione-bordo)}
.vel-esito.ko{background:var(--errore-chiaro);color:var(--errore-testo);border-color:var(--errore-bordo)}
.vel-note{margin:.3rem 0 0 1rem;padding:0;font-size:.85rem;line-height:1.5;color:var(--text)}
.vel-nota{font-size:.85rem;color:var(--text-muted);line-height:1.5;margin:.5rem 0 0}
.vel-azioni{display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;margin-top:1rem}
.vel-metriche{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));gap:.8rem;margin:.8rem 0}
.vel-metrica{border:1px solid var(--border);border-radius:8px;padding:.7rem .8rem}
.vel-metrica b{display:block;font-size:1.5rem;line-height:1.2}
.vel-metrica small{display:block;color:var(--text-muted);font-size:.82rem}
</style>
<div class="vel-largo">

<section class="form-card" id="controllo">
  <h3>Quanto sono veloci le pagine</h3>
  <p class="vel-nota" style="margin-top:0">Il pannello apre dal server le 20 pagine più visitate (senza le Statistiche: la home, le pagine e gli ultimi articoli), due volte ciascuna, e misura quanto ci mettono a rispondere, quanto pesano con fogli, script e foto, quali foto non hanno le misure o sono troppo grandi e quanti fogli bloccano il disegno. Ci vogliono fino a 40 secondi.</p>
  <form method="post" class="vel-azioni"><?= csrf_field() ?><input type="hidden" name="azione" value="controlla">
    <button type="submit" class="btn btn-primary" id="vel-controlla">Controlla adesso</button>
    <span class="hint">Pagine pronte e fogli leggeri si accendono in <a href="velocita.php">Impostazioni &gt; Velocità</a>.</span></form>
  <?php if (!$ultimo): ?>
    <p class="vel-nota" id="vel-mai">Ancora nessun controllo: premi <b>Controlla adesso</b>.</p>
  <?php else: $ri = $ultimo['riassunto'] ?? []; ?>
    <p class="vel-nota">Ultimo controllo: <?= h(date('d/m/Y H:i', (int)$ultimo['quando'])) ?>.</p>
    <?php if (($ultimo['errore'] ?? '') !== ''): ?><p class="errore-campo" role="alert"><?= h($ultimo['errore']) ?></p><?php endif; ?>
    <?php if (!empty($ultimo['pagine'])): ?>
    <div class="vel-numeri" aria-label="Riassunto del controllo">
      <div><b id="vel-ok"><?= (int)($ri['ok'] ?? 0) ?></b><span>pagine a posto</span></div>
      <div><b><?= (int)($ri['att'] ?? 0) ?></b><span>da migliorare</span></div>
      <div><b><?= (int)($ri['ko'] ?? 0) ?></b><span>lente</span></div>
      <div><b id="vel-ttfb"><?= (int)($ri['ttfb_dopo'] ?? 0) ?> ms</b><span>risposta media dalla seconda visita (la prima: <?= (int)($ri['ttfb_prima'] ?? 0) ?> ms)</span></div>
    </div>
    <table class="vel-tab" id="vel-tabella">
      <thead><tr><th>Pagina</th><th>Esito</th><th class="vel-num">Risposta</th><th class="vel-num">Peso</th><th class="vel-num">Fogli che bloccano</th><th class="vel-num">Foto senza misure</th></tr></thead>
      <tbody>
      <?php foreach ($ultimo['pagine'] as $p): $e = $esitoParola[$p['esito']] ?? $esitoParola['att']; ?>
        <tr data-percorso="<?= h($p['percorso']) ?>">
          <td data-etichetta="Pagina"><a href="<?= h(rtrim(cms_url_sito(), '/') . $p['percorso']) ?>" target="_blank" rel="noopener"><?= h($p['percorso']) ?></a>
            <?php if (!empty($p['note'])): ?><ul class="vel-note"><?php foreach ($p['note'] as $n): ?><li><?= h($n) ?></li><?php endforeach; ?></ul><?php endif; ?></td>
          <td data-etichetta="Esito"><span class="vel-esito <?= h($p['esito']) ?>"><span aria-hidden="true"><?= $e[0] ?></span> <?= h($e[1]) ?></span></td>
          <td class="vel-num" data-etichetta="Risposta"><?= (int)$p['ttfb1'] ?> ms<?php if (!empty($p['ttfb2'])): ?><br><small><?= (int)$p['ttfb2'] ?> ms la seconda<?= ($p['pronta'] ?? '') === 'servita' ? ', già pronta' : '' ?></small><?php endif; ?></td>
          <td class="vel-num" data-etichetta="Peso"><?= isset($p['peso']) ? h(vel_peso((int)$p['peso'])) : '-' ?></td>
          <td class="vel-num" data-etichetta="Fogli che bloccano"><?= isset($p['fogli']) ? (int)$p['fogli'] : '-' ?></td>
          <td class="vel-num" data-etichetta="Foto senza misure"><?= isset($p['senza_misure']) ? (int)$p['senza_misure'] . ' su ' . (int)$p['foto'] : '-' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <p class="vel-nota">Misurato dal server stesso: la risposta vera per chi visita il sito da casa è un po' più lenta (la strada fino al server). I dati veri degli utenti li dà Google, qui sotto.</p>
    <?php endif; ?>
  <?php endif; ?>
</section>

<section class="form-card" id="google" style="margin-top:1.4rem">
  <h3>I dati veri degli utenti (PageSpeed Insights)</h3>
  <p class="vel-nota" style="margin-top:0">Facoltativo. Google misura i siti visitati con Chrome e dà tre numeri che contano per la ricerca: <b>LCP</b> (quando si vede la cosa più grande), <b>INP</b> (quanto risponde a un tocco), <b>CLS</b> (quanto salta la pagina). Serve una chiave gratuita.</p>
  <details class="pn-aiuto"><summary>Come avere la chiave (cinque minuti)</summary>
    <ol class="vel-note">
      <li>Apri console.cloud.google.com ed entra con un account Google.</li>
      <li>In alto scegli un progetto, o creane uno nuovo (per esempio "Sito").</li>
      <li>Nel menu: API e servizi, Libreria. Cerca "PageSpeed Insights API" e premi Abilita.</li>
      <li>API e servizi, Credenziali, Crea credenziali, Chiave API. Copia la chiave (comincia con AIza).</li>
      <li>Incollala qui sotto e premi Salva la chiave.</li>
    </ol></details>
  <form method="post" style="margin-top:1rem"><?= csrf_field() ?><input type="hidden" name="azione" value="chiave">
    <div class="form-group">
      <label for="vel-chiave">Chiave di PageSpeed Insights</label>
      <input type="password" id="vel-chiave" name="chiave" autocomplete="off" maxlength="100" placeholder="<?= $haChiave ? 'salvata: scrivine una nuova per cambiarla' : 'per esempio AIzaSy...' ?>" aria-describedby="vel-chiave-aiuto<?= $errChiave ? ' vel-chiave-errore' : '' ?>"<?= $errChiave ? ' aria-invalid="true"' : '' ?>>
      <?php if ($errChiave): ?><p class="errore-campo" id="vel-chiave-errore" role="alert"><?= h($errChiave) ?></p><?php endif; ?>
      <p class="hint" id="vel-chiave-aiuto"><?= $haChiave ? 'Una chiave è salvata (cifrata). Lascia il campo vuoto e salva per toglierla.' : 'Resta sul sito, cifrata: non si vede più dopo averla salvata.' ?></p>
    </div>
    <button type="submit" class="btn btn-secondary">Salva la chiave</button>
  </form>
  <?php if ($haChiave): ?>
  <form method="post" class="vel-azioni"><?= csrf_field() ?><input type="hidden" name="azione" value="google">
    <button type="submit" class="btn btn-primary" id="vel-google">Chiedi a Google i dati della home</button>
    <span class="hint">Fino a un minuto. Google misura la home vista dal telefono.</span></form>
  <?php endif; ?>
  <?php if ($google): ?>
    <p class="vel-nota">Ultima risposta: <?= h(date('d/m/Y H:i', (int)$google['quando'])) ?>.</p>
    <?php if (!$google['ok']): ?><p class="errore-campo" role="alert"><?= h($google['errore']) ?></p>
    <?php else: ?>
      <?php if (!$google['campo']): ?><p class="vel-nota" id="vel-senza-campo">Google non ha ancora abbastanza visite con Chrome per dare i dati veri di questo sito (succede ai siti nuovi o poco visitati): sotto c'è la misura di laboratorio.</p><?php elseif ($google['origine_campo']): ?><p class="vel-nota">Dati di tutto il sito (la home da sola non ha ancora abbastanza visite).</p><?php endif; ?>
      <div class="vel-metriche" id="vel-metriche">
        <?php foreach (['lcp' => ['LCP', fn($v) => number_format($v / 1000, 1, ',', '') . ' s', 'sotto 2,5 s è buono'], 'inp' => ['INP', fn($v) => (int)$v . ' ms', 'sotto 200 ms è buono'], 'cls' => ['CLS', fn($v) => number_format($v, 2, ',', ''), 'sotto 0,1 è buono']] as $k => [$nome, $fmt, $soglia]): if (!isset($google['campo'][$k])) continue; [$v, $cat] = $google['campo'][$k]; $c = $catParola[$cat] ?? null; ?>
          <div class="vel-metrica" data-metrica="<?= h($k) ?>"><small><?= h($nome) ?></small><b><?= h($fmt((float)$v)) ?></b><?php if ($c): ?><span class="vel-esito <?= $c[2] ?>"><span aria-hidden="true"><?= $c[0] ?></span> <?= h($c[1]) ?></span><?php endif; ?><small><?= h($soglia) ?></small></div>
        <?php endforeach; ?>
        <?php if ($google['punteggio'] !== null): ?><div class="vel-metrica" data-metrica="punteggio"><small>Punteggio del laboratorio</small><b><?= (int)$google['punteggio'] ?> su 100</b><small>Una prova sola fatta da Google adesso; i tre numeri prima contano di più.</small></div><?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
