<?php
/**
 * Impostazioni > Moduli personalizzati (3.9.0, richiesta di Danilo): i moduli scritti apposta per questo sito (moduli/<nome>/),
 * con quello che fanno, dove entrano in gioco, le dipendenze e gli errori; Ferma e Riaccendi; Elimina con conferma, nome del
 * modulo e password, dopo una copia zip che si scarica e si rimette. Solo amministratore, ogni azione in POST con il token.
 * Motore in includes/moduli-sito.php.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/editor.php';
require_once dirname(__DIR__) . '/includes/moduli-sito.php';
require_admin();

$adminTitle = 'Moduli personalizzati';
$io = current_user();
$utente = (string)($_SESSION['admin_username'] ?? '');
$uid = (int)($io['id'] ?? 0);
$errElimina = '';

// Scaricare una copia di un modulo eliminato (solo i nomi che moduli_sito_copie() conosce)
if (isset($_GET['scarica'])) {
    $z = (string)$_GET['scarica'];
    foreach (moduli_sito_copie() as $c) {
        if ($c['file'] !== $z) continue;
        $f = moduli_sito_copie_dir() . '/' . $c['file'];
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $c['file'] . '"');
        header('Content-Length: ' . filesize($f));
        header('Cache-Control: no-store');
        readfile($f);
        exit;
    }
    http_response_code(404); exit('Copia non trovata.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    $nome = is_string($_POST['modulo'] ?? null) ? $_POST['modulo'] : '';
    $torna = 'moduli-personalizzati.php' . ($nome !== '' && moduli_sito_nome_ok($nome) ? '?m=' . rawurlencode($nome) : '');
    try {
        if ($azione === 'ferma' || $azione === 'riaccendi') {
            $r = moduli_sito_ferma($nome, $azione === 'ferma', $utente);
            sicurezza_log('moduli', $utente, $uid, ($azione === 'ferma' ? 'modulo fermato: ' : 'modulo riacceso: ') . $nome);
            flash('success', $r === 'fermo' ? 'Il modulo «' . $nome . '» è fermo: guarda il sito e controlla cosa cambia. I suoi dati restano; lo riaccendi quando vuoi.'
                : ($r === 'acceso' ? 'Il modulo «' . $nome . '» è di nuovo acceso.' : $r));
        } elseif ($azione === 'elimina') {
            $scritto = is_string($_POST['conferma_nome'] ?? null) ? trim($_POST['conferma_nome']) : '';
            if ($scritto !== $nome) {
                $errElimina = 'Scrivi esattamente il nome del modulo («' . $nome . '») per eliminarlo.';
            } elseif (!sicurezza_password_verifica($io, (string)($_POST['password_admin'] ?? ''))) {
                $errElimina = 'La password non è giusta: il modulo non è stato eliminato.';
                sicurezza_log('moduli', $utente, $uid, 'eliminazione del modulo ' . $nome . ' rifiutata: password sbagliata');
            } else {
                $copia = moduli_sito_elimina($nome);
                sicurezza_log('moduli', $utente, $uid, 'modulo eliminato: ' . $nome . ' (copia ' . $copia . ')');
                flash('success', 'Il modulo «' . $nome . '» è stato eliminato. La copia ' . $copia . ' resta qui sotto: puoi scaricarla o rimetterla. Le sue tabelle nel database non sono state toccate.');
                header('Location: moduli-personalizzati.php'); exit;
            }
        } elseif ($azione === 'rimetti') {
            $copia = is_string($_POST['copia'] ?? null) ? $_POST['copia'] : '';
            $n = moduli_sito_rimetti($copia);
            sicurezza_log('moduli', $utente, $uid, 'modulo rimesso da una copia: ' . $n . ' (' . $copia . ')');
            flash('success', 'Il modulo «' . $n . '» è di nuovo nella cartella, fermo. Guardalo qui e riaccendilo quando vuoi.');
            header('Location: moduli-personalizzati.php?m=' . rawurlencode($n)); exit;
        }
    } catch (InvalidArgumentException $e) {
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        error_log('moduli personalizzati: ' . $e->getMessage());
        flash('error', $e->getMessage());
    }
    if ($errElimina === '') { header('Location: ' . $torna); exit; }
}

$qui = is_string($_GET['m'] ?? null) ? $_GET['m'] : ($nome ?? '');
$scheda = ($qui !== '' && moduli_sito_nome_ok($qui)) ? moduli_sito_scheda($qui) : null;
if ($qui !== '' && !$scheda && $_SERVER['REQUEST_METHOD'] !== 'POST') { flash('error', 'Questo modulo non c\'è.'); header('Location: moduli-personalizzati.php'); exit; }
$nomi = moduli_sito_nomi();
$copie = moduli_sito_copie();
$data = fn(int $t) => $t ? date('d/m/Y H:i', $t) : '';
require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.mp-griglia{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:1rem}
.mp-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:1.1rem 1.25rem;display:flex;flex-direction:column;gap:.45rem}
.mp-card.fermo{box-shadow:inset 4px 0 0 var(--warning,#b45309)}
.mp-card.acceso{box-shadow:inset 4px 0 0 var(--accent,#2563eb)}
.mp-card h2{font-size:1.05rem;margin:0;display:flex;gap:.5rem;align-items:center;justify-content:space-between}
.mp-card p{margin:0;font-size:.9rem}
.mp-muto{color:var(--text-muted)}
.mp-azioni{display:flex;flex-wrap:wrap;gap:.5rem;margin-top:auto;padding-top:.4rem}
.mp-sez{margin-bottom:1.2rem}
.mp-sez h3 .badge{margin-left:.4rem;vertical-align:middle}
.mp-voci{margin:.2rem 0 0;padding-left:1.2rem}
.mp-voci li{margin:.15rem 0}
.mp-tab{width:100%}
.mp-errori{font-family:ui-monospace,monospace;font-size:.8rem;white-space:pre-wrap;word-break:break-all;background:var(--fondo-2,var(--surface));padding:.6rem .8rem;border-radius:var(--radius);margin:0}
.mp-pericolo{border-color:var(--errore-bordo,#b91c1c)}
.mp-pericolo form{margin-top:1rem}
</style>
<?php if (!$scheda): ?>
<p style="max-width:62rem;margin:0 0 1.25rem">Un <b>modulo personalizzato</b> è codice scritto apposta per questo sito: non arriva con <?= h(function_exists('marchio_nome') ? marchio_nome() : 'plumeCMS') ?> e gli aggiornamenti non lo toccano. Qui vedi cosa fa ogni modulo, in quali parti del sito entra in gioco e da cosa dipende. Se qualcosa non va, puoi <b>fermarlo</b> e guardare il sito senza di lui.</p>
<?php if (!$nomi): ?><section class="form-card"><p>Questo sito non ha moduli personalizzati: tutto quello che fa arriva da <?= h(function_exists('marchio_nome') ? marchio_nome() : 'plumeCMS') ?> e dagli addon.</p></section>
<?php else: ?>
<div class="mp-griglia">
<?php foreach ($nomi as $n): $s = moduli_sito_scheda($n); if (!$s) continue; ?>
  <div class="mp-card <?= $s['fermo'] ? 'fermo' : 'acceso' ?>" data-modulo="<?= h($n) ?>">
    <h2><a href="moduli-personalizzati.php?m=<?= h(rawurlencode($n)) ?>"><?= h($s['etichetta']) ?></a> <span class="badge <?= $s['fermo'] ? 'badge-draft' : 'badge-published' ?>"><?= $s['fermo'] ? 'Fermo' : 'Acceso' ?></span></h2>
    <p class="mp-muto">Cartella moduli/<?= h($n) ?><?= $s['versione'] !== '' ? ' &middot; versione ' . h($s['versione']) : '' ?></p>
    <p><?= $s['descrizione'] !== '' ? h(mb_strimwidth($s['descrizione'], 0, 220, '...')) : '<span class="mp-muto">Il modulo non ha una descrizione.</span>' ?></p>
    <p class="mp-muto"><?= h(moduli_sito_riassunto($s)) ?></p>
    <div class="mp-azioni">
      <a class="btn btn-primary" href="moduli-personalizzati.php?m=<?= h(rawurlencode($n)) ?>">Cosa fa</a>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="modulo" value="<?= h($n) ?>">
        <?php if ($s['fermo']): ?><button type="submit" name="azione" value="riaccendi" class="btn btn-secondary">Riaccendi</button>
        <?php else: ?><button type="submit" name="azione" value="ferma" class="btn btn-secondary" data-conferma="Fermare il modulo «<?= h($s['etichetta']) ?>»? Il sito si vedrà senza di lui finché non lo riaccendi. I suoi dati restano.">Ferma</button><?php endif; ?>
      </form>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php else: $s = $scheda; $an = $s['analisi']; ?>
<p><a href="moduli-personalizzati.php">&larr; Tutti i moduli personalizzati</a></p>
<section class="form-card mp-sez" id="mp-stato"><h3><?= h($s['etichetta']) ?> <span class="badge <?= $s['fermo'] ? 'badge-draft' : 'badge-published' ?>"><?= $s['fermo'] ? 'Fermo' : 'Acceso' ?></span></h3>
  <p><?= $s['descrizione'] !== '' ? nl2br(h($s['descrizione'])) : 'Il modulo non ha una descrizione: chi lo ha scritto può aggiungerla nel suo file modulo.php (la chiave <code>descrizione</code>). Intanto, qui sotto, quello che si capisce dai suoi file.' ?></p>
  <ul class="mp-voci">
    <li>Cartella: <code>moduli/<?= h($s['nome']) ?></code></li>
    <?php if ($s['versione'] !== ''): ?><li>Versione: <?= h($s['versione']) ?></li><?php endif; ?>
    <?php if ($s['autore'] !== ''): ?><li>Scritto da: <?= h($s['autore']) ?></li><?php endif; ?>
    <li>File: <?= (int)$s['file']['n'] ?> (<?= (int)$s['file']['php'] ?> di codice PHP), <?= h(moduli_sito_peso((int)$s['file']['byte'])) ?>, ultima modifica il <?= h($data((int)$s['file']['ultima'])) ?></li>
    <?php if ($s['fermo']): ?><li>Fermato<?= $s['fermo']['chi'] !== '' ? ' da ' . h((string)$s['fermo']['chi']) : '' ?><?= (int)$s['fermo']['quando'] ? ' il ' . h($data((int)$s['fermo']['quando'])) : '' ?>.</li><?php endif; ?>
  </ul>
  <?php if ($s['letto'] === 'file'): ?><p class="hint">Il modulo è fermo: le informazioni qui sotto sono lette dai suoi file, senza farlo girare. Quando lo riaccendi la pagina mostra anche i nomi esatti dei suoi agganci.</p><?php endif; ?>
  <form method="post" class="mp-azioni"><?= csrf_field() ?><input type="hidden" name="modulo" value="<?= h($s['nome']) ?>">
    <?php if ($s['fermo']): ?><button type="submit" name="azione" value="riaccendi" class="btn btn-primary">Riaccendi</button>
    <?php else: ?><button type="submit" name="azione" value="ferma" class="btn btn-secondary" data-conferma="Fermare il modulo «<?= h($s['etichetta']) ?>»? Il sito si vedrà senza di lui finché non lo riaccendi. I suoi dati restano.">Ferma</button><?php endif; ?>
  </form>
  <p class="hint">Ferma serve per capire se un problema viene da questo modulo: il sito si vede senza di lui, i suoi dati restano dove sono. Riaccendi lo rimette com'era.</p>
</section>

<section class="form-card mp-sez" id="mp-dove"><h3>Dove entra in gioco</h3>
<?php $vuoto = true; ?>
  <ul class="mp-voci">
  <?php if ($s['ganci']): $vuoto = false; foreach ($s['ganci'] as $g): ?>
    <li><?= $g['detto'] !== '' ? h($g['detto']) : 'Un aggancio interno del CMS' ?> <span class="mp-muto">(<?= h($g['tipo'] === 'evento' ? 'evento' : 'filtro') ?> <code><?= h($g['nome']) ?></code>)</span></li>
  <?php endforeach; endif; ?>
  <?php if ($s['widget']): $vuoto = false; ?><li>Widget dell'editor: <?= h(implode(', ', array_values($s['widget']))) ?></li><?php endif; ?>
  <?php if ($s['pannello']): $vuoto = false; ?><li>Pagine del pannello: <?= h(implode(', ', $s['pannello'])) ?></li><?php endif; ?>
  <?php if ($s['menu']): $vuoto = false; ?><li>Voci del menu del pannello: <?= h(implode(', ', $s['menu'])) ?></li><?php endif; ?>
  <?php if ($s['tipi']): $vuoto = false; ?><li>Tipi di contenuto suoi: <?= h(implode(', ', $s['tipi'])) ?></li><?php endif; ?>
  <?php if ($s['cron'] || $s['cron_spesso']): $vuoto = false; ?><li>Lavori programmati: <?= $s['cron'] ? (int)$s['cron'] . ' nel giro di ogni giorno' : '' ?><?= $s['cron'] && $s['cron_spesso'] ? ', ' : '' ?><?= $s['cron_spesso'] ? (int)$s['cron_spesso'] . ' nel giro frequente' : '' ?></li><?php endif; ?>
  <?php if ($s['azioni']): $vuoto = false; ?><li>Azioni dei pacchetti di aggiornamento: <?= h(implode(', ', $s['azioni'])) ?></li><?php endif; ?>
  <?php if ($s['impostazioni']): $vuoto = false; ?><li>Impostazioni sue: <?= h(implode(', ', $s['impostazioni'])) ?></li><?php endif; ?>
  <?php if ($s['installa']): $vuoto = false; ?><li>Crea tabelle sue nel database all'installazione</li><?php endif; ?>
  <?php if ($s['letto'] === 'file' && $s['chiavi_lette']): $vuoto = false; ?><li>Nel suo file dichiara: <?= h(implode(', ', $s['chiavi_lette'])) ?></li><?php endif; ?>
  </ul>
  <?php if ($vuoto): ?><p>Il modulo non dichiara parti del sito: lavora solo con il codice dei suoi file.</p><?php endif; ?>
  <h4 style="margin:1rem 0 .3rem">Dove sono usati i suoi widget</h4>
  <?php if (!$s['widget']): ?><p class="mp-muto">Il modulo non ha widget.</p>
  <?php elseif (!$s['uso']): ?><p>Nessuna pagina, articolo o modello li usa.</p>
  <?php else: ?><ul class="mp-voci"><?php foreach ($s['uso'] as $u): ?><li><?= h($u['tipo']) ?>: <?= $u['tabella'] === 'modelli' ? h($u['titolo']) : '<a href="editor.php?' . ($u['tabella'] === 'articles' ? 'tipo=articolo&amp;' : '') . 'id=' . (int)$u['id'] . '">' . h($u['titolo'] !== '' ? $u['titolo'] : '(senza titolo)') . '</a>' ?></li><?php endforeach; ?></ul>
  <?php if ($s['fermo']): ?><p class="hint">Con il modulo fermo, in queste pagine i suoi widget non si vedono.</p><?php endif; ?>
  <?php endif; ?>
</section>

<section class="form-card mp-sez" id="mp-dipende"><h3>Da cosa dipende</h3>
  <ul class="mp-voci">
    <?php if ($s['richiede']): ?><li>Il modulo dice di richiedere: <?= h(implode(', ', array_map(fn($k, $v) => is_int($k) ? (string)(is_array($v) ? implode(' ', $v) : $v) : $k . ' ' . (is_array($v) ? implode(', ', $v) : (string)$v), array_keys($s['richiede']), $s['richiede']))) ?></li><?php endif; ?>
    <li>Parti del CMS che usa: <?= $an['nucleo'] ? h(implode(', ', $an['nucleo'])) : 'nessun file del CMS caricato a mano' ?></li>
    <?php if ($an['nucleo_mancanti']): ?><li><b>File del CMS che usa e che non ci sono più:</b> <?= h(implode(', ', $an['nucleo_mancanti'])) ?>. Il modulo potrebbe non funzionare.</li><?php endif; ?>
    <li>Addon che usa: <?php if (!$an['addon']): ?>nessuno<?php else: $parti = []; foreach ($an['addon'] as $ad) { $acc = in_array($ad, cms_addon_attivi(), true); $parti[] = h($ad) . ($acc ? ' (acceso)' : ' <b>(spento)</b>'); } echo implode(', ', $parti); endif; ?></li>
    <li>Estensioni di PHP: <?= $an['estensioni'] ? h(implode(', ', $an['estensioni'])) : 'nessuna in particolare' ?></li>
    <li>Siti esterni che nomina: <?= $an['siti'] ? h(implode(', ', array_slice($an['siti'], 0, 15))) . (count($an['siti']) > 15 ? ' e altri ' . (count($an['siti']) - 15) : '') : 'nessuno' ?></li>
    <li>Impostazioni del sito che legge: <?= $an['impostazioni_lette'] ? h(implode(', ', array_slice($an['impostazioni_lette'], 0, 20))) . (count($an['impostazioni_lette']) > 20 ? '...' : '') : 'nessuna' ?></li>
  </ul>
  <?php if ($s['file']['troppi']): ?><p class="hint">Il modulo ha molti file: sono stati letti i primi <?= MODULI_SITO_FILE_MAX ?>.</p><?php endif; ?>
</section>

<section class="form-card mp-sez" id="mp-dati"><h3>I suoi dati</h3>
  <?php if (!$s['tabelle']): ?><p>Nessuna tabella sua nel database.</p>
  <?php else: ?><div class="admin-table-wrap"><table class="mp-tab"><thead><tr><th scope="col">Tabella</th><th scope="col">Righe</th></tr></thead><tbody>
    <?php foreach ($s['tabelle'] as $t): ?><tr><td><code><?= h(trim(tbl($t['nome']), '`')) ?></code></td><td><?= number_format((int)$t['righe'], 0, ',', '.') ?></td></tr><?php endforeach; ?>
  </tbody></table></div><p class="hint">Fermare o eliminare il modulo non tocca queste tabelle.</p><?php endif; ?>
</section>

<section class="form-card mp-sez" id="mp-errori"><h3>Ultimi errori</h3>
  <?php if (!$s['errori']): ?><p>Nel registro degli errori di PHP non ci sono errori che vengono da questo modulo.</p>
  <?php else: ?><p>Gli ultimi errori del registro di PHP che vengono dai file di questo modulo:</p><pre class="mp-errori"><?= h(implode("\n", $s['errori'])) ?></pre><?php endif; ?>
</section>

<section class="form-card mp-sez mp-pericolo" id="mp-elimina"><h3>Elimina il modulo</h3>
  <p>Il modulo si cancella dalla cartella <code>moduli/<?= h($s['nome']) ?></code>. Prima ne faccio una copia zip, che trovi in fondo alla pagina dei moduli: la puoi scaricare o rimettere. Le sue tabelle nel database restano. Se vuoi solo provare il sito senza il modulo, usa <b>Ferma</b>.</p>
  <form method="post" data-conferma="Eliminare il modulo «<?= h($s['etichetta']) ?>»? Prima faccio una copia zip; le tabelle restano." data-conferma-pericolo><?= csrf_field() ?>
    <input type="hidden" name="modulo" value="<?= h($s['nome']) ?>">
    <div class="form-group"><label for="mp-nome">Scrivi il nome del modulo: <b><?= h($s['nome']) ?></b></label>
      <input type="text" id="mp-nome" name="conferma_nome" required autocomplete="off" spellcheck="false"<?= $errElimina !== '' ? ' aria-invalid="true" aria-describedby="mp-errore"' : '' ?>></div>
    <div class="form-group"><label for="mp-password">La tua password</label>
      <input type="password" id="mp-password" name="password_admin" required autocomplete="current-password"></div>
    <?php if ($errElimina !== ''): ?><p class="errore-campo" id="mp-errore" role="alert"><?= h($errElimina) ?></p><?php endif; ?>
    <button type="submit" name="azione" value="elimina" class="btn btn-danger">Elimina il modulo</button>
  </form>
</section>
<?php endif; ?>

<?php if (!$scheda && $copie): ?>
<section class="form-card" id="mp-copie" style="margin-top:1.2rem"><h3>Moduli eliminati</h3>
  <p>Le copie fatte prima di eliminare un modulo. <b>Rimetti</b> lo riporta nella cartella, fermo: lo guardi e poi lo riaccendi.</p>
  <div class="admin-table-wrap"><table class="mp-tab"><thead><tr><th scope="col">Modulo</th><th scope="col">Eliminato il</th><th scope="col">Peso</th><th scope="col">Azioni</th></tr></thead><tbody>
  <?php foreach ($copie as $c): ?><tr><td><?= h($c['modulo']) ?></td><td><?= h($data($c['quando'])) ?></td><td><?= h(moduli_sito_peso($c['byte'])) ?></td>
    <td><a class="btn btn-secondary" href="moduli-personalizzati.php?scarica=<?= h(rawurlencode($c['file'])) ?>">Scarica</a>
      <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="copia" value="<?= h($c['file']) ?>"><button type="submit" name="azione" value="rimetti" class="btn btn-secondary"<?= in_array($c['modulo'], $nomi, true) ? ' disabled title="C\'è già un modulo con questo nome"' : '' ?>>Rimetti</button></form></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/admin-footer.php';
