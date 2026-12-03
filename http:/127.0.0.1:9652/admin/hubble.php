<?php
/**
 * Impostazioni > Hubble (2.43.0): collega il sito alla console di chi lo segue (il codice HUBBLE1-... che dà il tecnico),
 * stato del collegamento, rapporto subito, scollega. Motore in includes/hubble.php (manuale tecnico, capitolo 58).
 * Solo per l'amministratore; ogni POST con il token CSRF.
 * 2.47.0: solo la console ufficiale (hubble.plumecms.it, HUBBLE_UFFICIALI in includes/hubble.php).
 */
require_once __DIR__ . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/hubble.php';
require_admin();

$adminTitle = 'Hubble';
$io = current_user();
$utente = (string)($_SESSION['admin_username'] ?? '');
$errCodice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    @set_time_limit(120);
    try {
        if ($azione === 'collega') {
            flash('success', hubble_collega((string)($_POST['codice'] ?? ''), $utente, (int)($io['id'] ?? 0)));
            header('Location: hubble.php'); exit;
        } elseif ($azione === 'rapporto') {
            $e = hubble_manda_rapporto('dal pannello', 0, false);
            if (hubble_collegato()) flash($e['ok'] ? 'success' : 'error', $e['ok'] ? 'Rapporto mandato: la console l\'ha ricevuto.' : 'Il rapporto non è partito: ' . $e['testo'] . '. Riprova fra qualche minuto; se continua, avvisa il tuo tecnico.');
            else flash('info', 'La console non segue più questo sito: il collegamento è stato tolto. Se vuoi, chiedi al tuo tecnico un codice nuovo.');
            header('Location: hubble.php'); exit;
        } elseif ($azione === 'scollega') {
            flash('success', hubble_scollega($utente, (int)($io['id'] ?? 0)));
            header('Location: hubble.php'); exit;
        }
    } catch (RuntimeException $e) {
        if ($azione === 'collega') $errCodice = $e->getMessage();
        else { flash('error', $e->getMessage()); header('Location: hubble.php'); exit; }
    }
}

$c = hubble_cfg();
$collegato = hubble_collegato($c);
if (!$collegato) $c = hubble_cfg(); // 2.47.0: un collegamento a una console non ufficiale si è appena tolto: si mostra lo stato nuovo
$anteprima = null;
// Il rapporto si calcola solo a richiesta (su un sito grande la parte SEO legge tutti i contenuti).
if (isset($_GET['anteprima'])) { try { $anteprima = hubble_rapporto_dati(); } catch (Throwable $e) { $anteprima = null; } }
$quando = fn($t) => $t ? date('d/m/Y \a\l\l\e H:i', (int)$t) : '';

require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.hb-largo{max-width:760px}
.hb-stato{margin:.2rem 0 1rem;padding:0;list-style:none;font-size:.92rem;line-height:1.7}
.hb-stato b{display:inline-block;min-width:10rem}
.hb-azioni{display:flex;gap:.6rem;flex-wrap:wrap;align-items:center;margin-top:.8rem}
.hb-nota{font-size:.85rem;color:var(--text-muted);line-height:1.5;margin:.4rem 0 0}
.hb-elenco{margin:.3rem 0 .8rem 1.2rem;font-size:.9rem;line-height:1.55}
.hb-json{background:var(--codice-fondo);color:var(--codice-testo);padding:.9rem 1rem;border-radius:8px;font-family:var(--font-codice,monospace);font-size:.78rem;white-space:pre-wrap;word-break:break-all;max-height:420px;overflow:auto}
.hb-esito{display:inline-block;padding:.05rem .5rem;border-radius:999px;font-size:.8rem;font-weight:600;border:1px solid}
.hb-esito.ok{background:var(--sage-light);color:var(--successo-testo);border-color:var(--successo-bordo)}
.hb-esito.ko{background:var(--errore-chiaro);color:var(--errore-testo);border-color:var(--errore-bordo)}
.hb-codice{width:100%;font-family:var(--font-codice,monospace);font-size:.85rem}
</style>
<div class="hb-largo">

<?php if (!$collegato): ?>
<form method="post" class="form-card" id="hb-collega">
  <h3>Collega il sito a Hubble</h3>
  <?= csrf_field() ?><input type="hidden" name="azione" value="collega">
  <p style="margin-top:0">Hubble è la console ufficiale di plumeCMS, su <strong><?= h(hubble_ufficiale_nome()) ?></strong>, con cui il tuo tecnico segue i siti dei suoi clienti: vede se il sito è aggiornato, se ci sono accessi sospetti o file cambiati, come va con i motori di ricerca, e può chiedere al sito di installare l'ultima versione ufficiale di plumeCMS o di fare la pulizia sicura. Non può cambiare pagine, contenuti o impostazioni.</p>
  <?php if (!empty($c['scollegato'])): ?><p class="hb-nota" role="status">Ultimo collegamento tolto il <?= h($quando($c['scollegato']['quando'] ?? 0)) ?> (<?= h((string)($c['scollegato']['console'] ?? '')) ?>): <?= h((string)($c['scollegato']['perche'] ?? '')) ?>.</p><?php endif; ?>
  <div class="form-group">
    <label for="hb-codice">Codice di collegamento</label>
    <textarea id="hb-codice" name="codice" rows="3" class="hb-codice" required spellcheck="false" autocomplete="off" placeholder="per esempio: HUBBLE1-eyJ1Ijoi..." aria-describedby="hb-codice-aiuto<?= $errCodice !== '' ? ' hb-codice-errore' : '' ?>"<?= $errCodice !== '' ? ' aria-invalid="true"' : '' ?>><?= h((string)($_POST['codice'] ?? '')) ?></textarea>
    <?php if ($errCodice !== ''): ?><p class="errore-campo" id="hb-codice-errore" role="alert"><?= h($errCodice) ?></p><?php endif; ?>
    <p class="hint" id="hb-codice-aiuto">Te lo dà il tuo tecnico dalla console su <?= h(hubble_ufficiale_nome()) ?>: comincia con HUBBLE1-, vale 48 ore e una volta sola. Il sito accetta solo i codici di quella console. Incollandolo dai il tuo consenso al collegamento; lo puoi togliere quando vuoi da questa pagina.</p>
  </div>
  <details class="pn-aiuto"><summary>Cosa riceve la console</summary>
    <p>Una volta al giorno, e subito dopo un problema grave, il sito manda un rapporto con soli numeri e dati tecnici:</p>
    <ul class="hb-elenco">
      <li>versione di plumeCMS e di PHP, aggiornamenti automatici e l'esito dell'ultimo;</li>
      <li>sicurezza: quanti accessi sbagliati, blocchi attivi, quanti amministratori e quanti senza il secondo codice, file del CMS cambiati, cartella di installazione ancora presente;</li>
      <li>se l'addon Statistiche è acceso, le visite sommate (oggi, 7 e 30 giorni) e le cinque pagine e provenienze più viste;</li>
      <li>motori di ricerca: pagine, descrizioni mancanti, titoli doppi, immagini senza testo alternativo, sitemap, robots, pagine non trovate;</li>
      <li>spazio: quanto pesano il database e i file, le cinque tabelle più pesanti e quanto si può liberare con la pulizia sicura (misurato una volta al giorno).</li>
    </ul>
    <p>Mai dati di visitatori, iscritti, clienti o contatti, mai indirizzi email o IP. <a href="hubble.php?anteprima=1#hb-anteprima">Guarda il rapporto com'è adesso</a>.</p>
  </details>
  <div class="hb-azioni"><button class="btn btn-primary" type="submit">Collega</button></div>
</form>

<?php else: $u = $c['ultimo'] ?? null; ?>
<div class="form-card" id="hb-stato">
  <h3>Collegato a Hubble</h3>
  <ul class="hb-stato">
    <li><b>Console</b> <?= h((string)($c['host'] ?? '')) ?></li>
    <li><b>Collegato</b> il <?= h($quando($c['collegato'] ?? 0)) ?><?= !empty($c['da']) ? ' da ' . h((string)$c['da']) : '' ?></li>
    <li><b>Ultimo rapporto</b> <?php if (is_array($u)): ?><?= h($quando($u['quando'])) ?> <span class="hb-esito <?= $u['esito'] === 'ok' ? 'ok' : 'ko' ?>"><?= $u['esito'] === 'ok' ? 'ricevuto' : 'non riuscito' ?></span><?php else: ?>nessuno ancora<?php endif; ?></li>
    <?php if (is_array($u) && $u['esito'] !== 'ok'): ?><li><b>Motivo</b> <?= h((string)$u['testo']) ?></li><?php endif; ?>
  </ul>
  <?php if (!empty($c['storia'])): ?>
  <p class="hb-nota" style="margin-top:0"><strong>Richieste della console</strong></p>
  <ul class="hb-elenco">
    <?php foreach ((array)$c['storia'] as $x): ?><li><?= h($quando($x['quando'] ?? 0)) ?>: <?= ['aggiorna' => 'installa l\'ultima versione', 'pulisci' => 'pulizia sicura', 'rapporto' => 'manda il rapporto'][$x['tipo'] ?? ''] ?? 'manda il rapporto' ?>, <?= h((string)($x['testo'] ?? '')) ?></li><?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <?php if (!empty($c['attesa'])): ?><p class="hb-nota" role="status">Richieste in attesa: <?= count($c['attesa']) ?> (le fa il giro quotidiano).</p><?php endif; ?>
  <form method="post" class="hb-azioni">
    <?= csrf_field() ?><input type="hidden" name="azione" value="rapporto">
    <button class="btn btn-primary" type="submit">Manda il rapporto adesso</button>
  </form>
  <p class="hb-nota"><a href="hubble.php?anteprima=1#hb-anteprima">Guarda il rapporto com'è adesso</a>: è quello che riceve la console, solo numeri e dati tecnici.</p>
  <p class="hb-nota">La console può chiedere solo tre cose: il rapporto, di installare l'ultima versione ufficiale di plumeCMS (con la copia di sicurezza prima e il ritorno indietro se il sito non risponde bene, come gli aggiornamenti automatici) e la pulizia sicura (pacchetti già applicati, snapshot oltre gli ultimi 3, log vecchi, avanzi di ripristini e cambi del database, righe vecchie dei registri, versioni vecchie dell'editor, Ottimizza: mai immagini, cestino, copie del sito o contenuti; ogni pulizia resta nel registro di Sicurezza). Non può cambiare pagine, contenuti o impostazioni.</p>
</div>

<form method="post" class="form-card" id="hb-scollega" data-conferma="Scollego il sito da Hubble? La console non riceverà più i rapporti e non potrà più chiedere aggiornamenti. Per collegarlo di nuovo servirà un codice nuovo." data-conferma-ok="Scollega" data-conferma-pericolo>
  <h3>Scollega</h3>
  <?= csrf_field() ?><input type="hidden" name="azione" value="scollega">
  <p style="margin-top:0">Il sito smette di mandare rapporti e la console non lo vede più. Pagine e impostazioni non cambiano.</p>
  <button class="btn btn-danger" type="submit">Scollega da Hubble</button>
</form>
<?php endif; ?>

<?php if ($anteprima): ?>
<details class="form-card pn-aiuto" id="hb-anteprima"<?= isset($_GET['anteprima']) ? ' open' : '' ?>>
  <summary>Il rapporto com'è adesso (quello che vede la console)</summary>
  <pre class="hb-json"><?= h(json_encode($anteprima, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
</details>
<?php endif; ?>

</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
