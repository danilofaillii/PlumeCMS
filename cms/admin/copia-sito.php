<?php
/**
 * Copia del sito (1.3.0): scarica tutto il sito in uno zip e ripristinalo da uno zip (includes/copia-sito.php).
 * Solo per l'amministratore, ogni azione in POST con il token CSRF; il ripristino chiede anche la conferma esplicita.
 */
require_once __DIR__ . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/copia-sito.php';
require_admin();

$adminTitle = 'Copia del sito';
$esito = null;
$limite = copia_limite_caricamento();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Un file oltre post_max_size arriva senza nessun campo (nemmeno il token): si spiega invece di dire "token scaduto".
    if (!$_POST && !$_FILES && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('error', 'Il file supera il limite di caricamento del server (' . agg_fmt_bytes($limite) . '). Caricalo con il gestore dei file del tuo hosting (o via FTP) nella cartella aggiornamenti/copie/ del CMS, con un nome come copia-20261027-120000-mia.zip: comparirà qui sotto, fra le copie sul server, e la ripristini da lì.');
        header('Location: copia-sito.php'); exit;
    }
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    try {
        if ($azione === 'crea') {
            session_write_close();
            ob_start();
            $nome = copia_crea('manuale');
            ob_end_clean();
            @session_start();
            flash('success', 'Copia pronta: ' . $nome . ' (' . agg_fmt_bytes((int)filesize(copia_percorso($nome))) . '). Premi Scarica per salvarla sul tuo computer.');
            header('Location: copia-sito.php?pronta=' . rawurlencode($nome)); exit;
        } elseif ($azione === 'scarica') {
            $f = copia_percorso((string)($_POST['file'] ?? ''));
            if (function_exists('sicurezza_log')) sicurezza_log('copia', (string)($_SESSION['admin_username'] ?? ''), (int)($_SESSION['admin_user_id'] ?? 0), 'copia scaricata: ' . basename($f));
            while (ob_get_level()) ob_end_clean();
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . basename($f) . '"');
            header('Content-Length: ' . filesize($f));
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');
            readfile($f);
            exit;
        } elseif ($azione === 'elimina') {
            copia_elimina((string)($_POST['file'] ?? ''));
            flash('success', 'Copia eliminata dal server.');
            header('Location: copia-sito.php'); exit;
        } elseif ($azione === 'elimina_scarto') {
            // 2.1: una cartella di file messi da parte da un ripristino.
            copia_scarto_elimina((string)($_POST['scarto'] ?? ''));
            if (function_exists('sicurezza_log')) sicurezza_log('copia', (string)($_SESSION['admin_username'] ?? ''), (int)($_SESSION['admin_user_id'] ?? 0), 'file messi da parte eliminati: ' . basename((string)($_POST['scarto'] ?? '')));
            flash('success', 'File messi da parte eliminati dal server.');
            header('Location: copia-sito.php'); exit;
        } elseif ($azione === 'carica' || $azione === 'ripristina') {
            if (empty($_POST['conferma'])) throw new RuntimeException('Per ripristinare spunta la conferma: il database e i file del sito vengono sostituiti da quelli della copia.');
            if ($azione === 'carica') {
                $f = $_FILES['copia'] ?? null;
                if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
                    $err = (int)($f['error'] ?? -1);
                    throw new RuntimeException(in_array($err, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                        ? 'Il file supera il limite di caricamento del server (' . agg_fmt_bytes($limite) . '). Caricalo con il gestore dei file del tuo hosting nella cartella aggiornamenti/copie/ e ripristinalo dall\'elenco qui sotto.'
                        : 'Caricamento fallito (codice ' . $err . ').');
                }
                $file = copia_registra_caricata($f['tmp_name']);
            } else {
                $file = basename((string)($_POST['file'] ?? ''));
            }
            // Il lavoro gira con l'output in un buffer: qualcosa stampato durante il lavoro (un echo di un modulo; dalla 2.25.1
            // gli avvisi di PHP vanno solo nel log) manderebbe le intestazioni e romperebbe la sessione qui sotto.
            session_write_close();
            ob_start();
            $r = copia_ripristina($file, !empty($_POST['tieni'])); // 2.1: "tieni i file in più"
            $rumore = trim((string)ob_get_clean());
            @session_start();
            if ($rumore !== '') $r['log'][] = 'Testo stampato durante il lavoro, non bloccante: ' . mb_substr($rumore, 0, 1500);
            // 2.25.1: quattro esiti. Riuscito; non fatto (il database ha rifiutato la copia: niente è cambiato, fase "prima");
            // database rimesso ma file no (fase "database"); database e file rimessi, errore solo nelle operazioni finali (fase
            // "file": i file in più da mettere da parte, le protezioni dei temi). Il registro è già su file (copia_registro_scrivi).
            $fase = (string)($r['fase'] ?? 'fatto');
            $titolo = $r['ok'] ? 'Sito ripristinato dalla copia ' . $file
                : match ($fase) {
                    'prima' => 'Ripristino con errori dalla copia ' . $file . ': non si è fatto, il sito è come prima',
                    'file' => 'Ripristino fatto dalla copia ' . $file . ', con errori nelle operazioni finali (file in più o protezioni dei temi)',
                    default => 'Ripristino con errori dalla copia ' . $file . ': database rimesso, file no',
                };
            $esito = ['ok' => $r['ok'], 'titolo' => $titolo, 'log' => $r['log'], 'scarto' => $r['scarto'] ?? null, 'fase' => $fase];
            // Il database nuovo può avere altri utenti: se questo non c'è più, si rientra con quelli della copia, e dopo
            // l'accesso si torna qui, con il registro letto dal file (2.25.1).
            $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('users') . " WHERE id = ? AND username = ? AND role = 'admin'");
            $st->execute([(int)($_SESSION['admin_user_id'] ?? 0), (string)($_SESSION['admin_username'] ?? '')]);
            if (!(int)$st->fetchColumn()) {
                sicurezza_sessione_chiudi('logout');
                header('Location: login.php?motivo=ripristino&dopo=copia-sito');
                exit;
            }
        }
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
        if ($azione !== 'carica' && $azione !== 'ripristina') { header('Location: copia-sito.php'); exit; }
    }
}

// 2.25.1: le tabelle di lavoro lasciate da un ripristino interrotto (nominate dal marcatore) si tolgono anche qui, aprendo la
// pagina, se nessun ripristino è in corso (il blocco): così non aspettano il ripristino dopo.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && is_file(copia_marcatore_file()) && copia_blocco_prendi()) {
    try { $tolte = copia_pulisci_interrotto(); if ($tolte) flash('info', 'Tabelle di lavoro rimaste da un ripristino interrotto, tolte: ' . count($tolte) . ' (' . implode(', ', array_slice($tolte, 0, 6)) . (count($tolte) > 6 ? '...' : '') . ').'); }
    catch (Throwable $e) { error_log('copia: pulizia del ripristino interrotto: ' . $e->getMessage()); }
    finally { copia_blocco_lascia(); }
}
$copie = copia_elenco();
$scarti = copia_scarto_elenco();
$pronta = basename((string)($_GET['pronta'] ?? ''));
// 2.25.1: l'ultimo registro di ripristino, dal file: si vede sempre, anche dopo un nuovo accesso (?ultimo=1 dal login).
$ultimo = $esito ? null : copia_registro_ultimo();
if (!empty($_GET['ultimo']) && $ultimo) flash('info', 'Sei rientrato con gli utenti della copia. Qui sotto il registro del ripristino di ' . date('d/m/Y H:i', $ultimo['data']) . '.');
require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.cs-grid{display:grid;grid-template-columns:1fr 1fr;gap:1.2rem;margin-bottom:1.2rem}
@media(max-width:900px){.cs-grid{grid-template-columns:1fr}}
.cs-card{background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:1.2rem 1.4rem}
.cs-card h2{font-size:1.05rem;margin:0 0 .6rem}
.cs-note{font-size:.84rem;color:var(--text-muted);margin:.5rem 0 0;line-height:1.5}
.cs-avviso{display:flex;gap:.8rem;align-items:flex-start;border:1px solid var(--attenzione-bordo);background:var(--mustard-light);color:var(--attenzione-testo);border-radius:12px;padding:.9rem 1.2rem;margin-bottom:1.2rem;font-size:.9rem;line-height:1.5}
.cs-avviso b{display:block;margin-bottom:.15rem}
.cs-btn{display:inline-block;padding:.5rem 1rem;border-radius:8px;border:1px solid var(--border);background:var(--bg);font-family:var(--font);font-size:.84rem;font-weight:600;cursor:pointer;color:var(--text)}
.cs-btn.primary{background:var(--coral);color:var(--su-accento);border-color:var(--coral)}
.cs-btn.danger{color:var(--errore-testo);border-color:var(--errore-bordo)}
.cs-btn:disabled{opacity:.5;cursor:default}
.cs-spunta{display:flex;gap:.5rem;align-items:flex-start;font-size:.86rem;margin:.7rem 0}
.cs-spunta input{margin-top:.2rem}
.cs-table{width:100%;border-collapse:collapse;font-size:.86rem}
.cs-table th{text-align:left;font-size:.75rem;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);padding:.5rem .6rem;border-bottom:1px solid var(--border)}
.cs-table td{padding:.6rem;border-bottom:1px solid var(--border);vertical-align:top}
.cs-table tr.cs-nuova td{background:var(--sage-light)}
.cs-tag{display:inline-block;padding:.1rem .5rem;border-radius:999px;font-size:.72rem;font-weight:700}
.cs-tag.si{background:var(--sage-light);color:var(--successo-testo)}.cs-tag.no{background:var(--mustard-light);color:var(--attenzione-testo)}
.cs-azioni{display:flex;gap:.4rem;flex-wrap:wrap}
.cs-azioni details{width:100%}
.cs-azioni summary{cursor:pointer;color:var(--errore-testo);font-weight:600;font-size:.84rem;list-style:none}
.cs-esito{border-radius:12px;padding:1rem 1.4rem;margin-bottom:1.2rem;border:1px solid}
.cs-esito.ok{background:var(--sage-light);border-color:var(--successo-bordo)}.cs-esito.ko{background:var(--errore-chiaro);border-color:var(--errore-bordo)}
.cs-log{background:var(--codice-fondo);color:var(--codice-testo);padding:1rem;border-radius:8px;font-family:monospace;font-size:.8rem;white-space:pre-wrap;word-break:break-word;max-height:360px;overflow:auto;margin:.6rem 0 0}
.cs-lavoro{position:fixed;inset:0;background:var(--velo);z-index:9999;display:flex;align-items:center;justify-content:center;padding:1.5rem}
.cs-lavoro[hidden]{display:none}
.cs-lavoro div{background:var(--surface);border-radius:14px;padding:1.6rem 1.8rem;max-width:480px}
.cs-scarto{margin:.8rem 0 0;padding:.8rem 1rem;border-radius:8px;background:var(--surface);border:1px solid var(--border);font-size:.86rem}
.cs-scarto ul{margin:.4rem 0 0;padding-left:1.2rem;max-height:220px;overflow:auto;word-break:break-all}
.cs-tabella{overflow-x:auto}
@media(max-width:640px){.cs-card{padding:1rem}}
</style>

<?php if ($esito): ?>
<div class="cs-esito <?= $esito['ok'] ? 'ok' : 'ko' ?>"><strong><?= h($esito['titolo']) ?></strong>
<?php if (!empty($esito['scarto']['file'])): $sf = $esito['scarto']['file']; ?>
  <div class="cs-scarto" id="cs-scartati"><b><?= count($sf) ?> file c'erano nel sito ma non nella copia: li ho spostati da parte</b>, nella cartella <code>aggiornamenti/scarto/<?= h($esito['scarto']['cartella']) ?>/</code> del server. Non sono cancellati: restano <?= COPIA_SCARTO_GIORNI ?> giorni, poi si tolgono da soli. Per rimetterne uno, riportalo nella stessa cartella del sito con il gestore dei file del tuo hosting.
    <ul><?php foreach (array_slice($sf, 0, 200) as $f): ?><li><?= h($f) ?></li><?php endforeach; ?><?php if (count($sf) > 200): ?><li>... e altri <?= count($sf) - 200 ?></li><?php endif; ?></ul></div>
<?php endif; ?>
<pre class="cs-log"><?= h(implode("\n", $esito['log'])) ?></pre></div>
<?php elseif ($ultimo): ?>
<div class="cs-esito <?= $ultimo['ok'] ? 'ok' : 'ko' ?>" id="cs-ultimo"><strong>Ultimo ripristino: <?= h(date('d/m/Y H:i', $ultimo['data'])) ?>, dalla copia <?= h($ultimo['copia']) ?>, <?= $ultimo['ok'] ? 'riuscito' : 'con errori' ?></strong>
<p class="cs-note" style="margin:.3rem 0 0">Il registro resta sul server (<code>aggiornamenti/copie/</code>), così lo rivedi anche se dopo il ripristino sei dovuto rientrare con altri utenti.</p>
<pre class="cs-log"><?= h(implode("\n", $ultimo['righe'])) ?></pre></div>
<?php endif; ?>

<div class="cs-avviso" role="note"><span aria-hidden="true">&#9888;</span><div><b>Una copia contiene dati sensibili.</b>Dentro ci sono il database intero (utenti con le password cifrate, iscritti alla newsletter, messaggi dei form, impostazioni) e tutti i file caricati. Conservala in un posto sicuro e non mandarla per email. La password del database (il file <code>includes/config.local.php</code>) non è nella copia.</div></div>

<div class="cs-grid">
  <div class="cs-card">
    <h2>Scarica una copia del sito</h2>
    <p class="cs-note" style="margin-top:0">Database, immagini e file caricati, temi e moduli in un solo zip. Si prepara qui sul server e poi la scarichi: su un sito grande ci vuole qualche minuto.</p>
    <form method="post" data-lavoro="Preparo la copia del sito" style="margin-top:.8rem">
      <?= csrf_field() ?><input type="hidden" name="azione" value="crea">
      <button class="cs-btn primary" type="submit">Prepara la copia</button>
    </form>
    <p class="cs-note">Le copie restano sul server, nella cartella <code>aggiornamenti/copie/</code>, che da internet non si apre: si scaricano solo da questa pagina. Se ne tengono le ultime <?= COPIA_DA_TENERE ?>.</p>
  </div>
  <div class="cs-card">
    <h2>Ripristina da una copia</h2>
    <form method="post" enctype="multipart/form-data" data-lavoro="Ripristino il sito dalla copia" id="cs-carica">
      <?= csrf_field() ?><input type="hidden" name="azione" value="carica">
      <input type="file" name="copia" accept=".zip,application/zip" required style="font-size:.85rem;display:block" data-limite="<?= (int)$limite ?>">
      <p class="cs-note" id="cs-limite">Il server accetta file fino a <b><?= h(agg_fmt_bytes($limite)) ?></b>. Una copia più grande si mette con il gestore dei file del tuo hosting nella cartella <code>aggiornamenti/copie/</code>, e si ripristina dall'elenco qui sotto.</p>
      <label class="cs-spunta"><input type="checkbox" name="conferma" value="1" required> <span>Ho capito: il database e i file del sito vengono <b>sostituiti</b> da quelli della copia. Prima viene fatta da sola una copia del sito di adesso.</span></label>
      <label class="cs-spunta"><input type="checkbox" name="tieni" value="1"> <span>Tieni i file in più (quelli che ci sono nel sito ma non nella copia). Senza la spunta si spostano da parte e immagini, temi e moduli diventano esattamente come nella copia.</span></label>
      <button class="cs-btn danger" type="submit">Carica e ripristina</button>
    </form>
  </div>
</div>

<div class="cs-card">
  <h2>Copie sul server</h2>
  <?php if (!$copie): ?>
    <p class="cs-note">Ancora nessuna copia.</p>
  <?php else: ?>
  <div class="cs-tabella"><table class="cs-table">
    <tr><th>Copia</th><th>Contenuto</th><th>Origine</th><th></th></tr>
    <?php foreach ($copie as $c): $m = $c['manifest']; ?>
    <tr<?= $c['file'] === $pronta ? ' class="cs-nuova"' : '' ?>>
      <td><strong><?= h(date('d/m/Y H:i', $c['data'])) ?></strong><br><span class="cs-note"><?= h($c['file']) ?>, <?= h(agg_fmt_bytes($c['peso'])) ?></span></td>
      <td><?php if ($m): ?><?= (int)$m['tabelle'] ?> tabelle, <?= number_format((int)$m['righe'], 0, ',', '.') ?> righe, <?= (int)$m['file'] ?> file<br><span class="cs-note"><?= h(marchio_nome() . ' ' . ($m['cms_versione'] ?? '?')) ?></span><?php else: ?><span class="cs-note">Non si legge: non è una copia valida.</span><?php endif; ?></td>
      <td><?php if ($m): ?><?= $c['firmata'] ? '<span class="cs-tag si">questo sito</span>' : '<span class="cs-tag no">altro sito</span>' ?><br><span class="cs-note"><?= h((string)($m['sito'] ?? '')) ?></span><?php endif; ?></td>
      <td>
        <div class="cs-azioni">
          <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="scarica"><input type="hidden" name="file" value="<?= h($c['file']) ?>"><button class="cs-btn primary" type="submit">Scarica</button></form>
          <form method="post" data-conferma="Elimino questa copia dal server?"><?= csrf_field() ?><input type="hidden" name="azione" value="elimina"><input type="hidden" name="file" value="<?= h($c['file']) ?>"><button class="cs-btn" type="submit">Elimina</button></form>
          <?php if ($m): ?>
          <details><summary>Ripristina questa copia</summary>
            <form method="post" data-lavoro="Ripristino il sito dalla copia"><?= csrf_field() ?><input type="hidden" name="azione" value="ripristina"><input type="hidden" name="file" value="<?= h($c['file']) ?>">
              <label class="cs-spunta"><input type="checkbox" name="conferma" value="1" required> <span>Sostituisci database e file del sito con quelli di questa copia.</span></label>
              <label class="cs-spunta"><input type="checkbox" name="tieni" value="1"> <span>Tieni i file in più (senza la spunta si spostano da parte, per 30 giorni).</span></label>
              <?php if (!$c['firmata']): ?><p class="cs-note">Viene da un altro sito: i file con codice PHP (temi e moduli) non entrano.</p><?php endif; ?>
              <button class="cs-btn danger" type="submit">Ripristina adesso</button>
            </form>
          </details>
          <?php endif; ?>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</div>

<?php if ($scarti): // 2.1: i file messi da parte dai ripristini ?>
<div class="cs-card" id="cs-scarto-elenco" style="margin-top:1.2rem">
  <h2>File messi da parte dai ripristini</h2>
  <p class="cs-note" style="margin-top:0">Sono i file che c'erano nel sito ma non nella copia ripristinata. Stanno nella cartella <code>aggiornamenti/scarto/</code> del server (da internet non si apre) e si cancellano da soli dopo <?= COPIA_SCARTO_GIORNI ?> giorni.</p>
  <div class="cs-tabella"><table class="cs-table">
    <tr><th>Ripristino</th><th>File</th><th></th></tr>
    <?php foreach ($scarti as $x): ?>
    <tr><td><strong><?= h(date('d/m/Y H:i', $x['data'])) ?></strong><br><span class="cs-note"><?= h($x['nome']) ?></span></td><td><?= (int)$x['file'] ?> file, <?= h(agg_fmt_bytes($x['peso'])) ?></td>
      <td><form method="post" data-conferma="Elimino per sempre questi file messi da parte?"><?= csrf_field() ?><input type="hidden" name="azione" value="elimina_scarto"><input type="hidden" name="scarto" value="<?= h($x['nome']) ?>"><button class="cs-btn" type="submit">Elimina</button></form></td></tr>
    <?php endforeach; ?>
  </table></div>
</div>
<?php endif; ?>

<div class="cs-lavoro" id="cs-lavoro" hidden><div><h3 id="cs-lavoro-titolo" style="margin:0 0 .4rem">Sto lavorando</h3><p class="cs-note">Non chiudere questa pagina: su un sito grande ci vuole qualche minuto.</p></div></div>
<script<?= nonce_attr() ?>>
(function () {
  var lav = document.getElementById('cs-lavoro');
  document.querySelectorAll('form[data-lavoro]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      var file = f.querySelector('input[type=file]');
      var lim = file ? +file.dataset.limite : 0;
      // Prima di mandarlo: un file oltre il limite del server non arriverebbe mai.
      if (file && file.files[0] && lim && file.files[0].size > lim) {
        e.preventDefault();
        var p = document.getElementById('cs-limite'); p.style.color = 'var(--errore-testo)';
        p.innerHTML = '<b>Questo file pesa ' + (file.files[0].size / 1048576).toFixed(1) + ' MB, il server ne accetta al massimo ' + (lim / 1048576).toFixed(1) + '.</b> Mettilo con il gestore dei file del tuo hosting nella cartella <code>aggiornamenti/copie/</code> e ripristinalo dall\'elenco qui sotto.';
        return;
      }
      if (f.querySelector('input[name=azione]').value !== 'crea' && !confirm('Ripristino il sito dalla copia? Database e file vengono sostituiti. Prima faccio una copia del sito di adesso.')) { e.preventDefault(); return; }
      document.getElementById('cs-lavoro-titolo').textContent = f.dataset.lavoro;
      lav.hidden = false;
      // 2.25.1: un secondo clic non fa partire un secondo lavoro (il server comunque ne accetta uno alla volta).
      setTimeout(function () { document.querySelectorAll('form[data-lavoro] button[type=submit]').forEach(function (b) { b.disabled = true; }); }, 0);
    });
  });
})();
</script>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
