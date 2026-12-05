<?php
/**
 * 3.0.0 (nucleo): Editor > Scrivi con l'AI. Il servizio di intelligenza artificiale che scrive e riscrive i testi nell'editor:
 * formato, indirizzo, modello, chiave (cifrata, mai mostrata) e il limite di richieste all'ora per persona. Solo amministratore.
 * Motore: includes/nucleo-ai.php.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/editor-controlli.php';
require_once dirname(__DIR__) . '/includes/editor.php';
require_admin();
$adminTitle = 'Scrivi con l\'AI';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        nucleo_ai_salva($_POST);
        flash('success', nucleo_ai_pronta() ? 'Salvato: nell\'editor accanto ai testi c\'è il pulsante Scrivi con l\'AI.' : 'Salvato. Per usarla servono interruttore acceso, indirizzo, modello e chiave.');
    } catch (Throwable $e) { flash('error', $e->getMessage()); }
    header('Location: nucleo-ai.php');
    exit;
}
$c = nucleo_ai_cfg();
require_once __DIR__ . '/includes/admin-header.php';
?>
<form method="post" class="form-card" style="max-width:760px">
  <?= csrf_field() ?>
  <h2>Il servizio che scrive</h2>
  <p style="color:var(--text-muted)">Nell'editor, accanto ai campi di testo, il pulsante <b>Scrivi con l'AI</b> scrive un testo nuovo o riscrive la parte che hai scelto (più breve, più chiara, nel tono del sito). La proposta la usi o la scarti tu: niente si salva da solo. Se hai l'addon AI collegate con il profilo di stile, il tono è quello.</p>
  <div class="form-group"><label class="ed-interruttore"><input type="checkbox" name="acceso" value="1"<?= $c['acceso'] ? ' checked' : '' ?>> Accesa</label></div>
  <div class="form-group"><label for="wn-ai-formato">Formato del servizio</label>
    <select id="wn-ai-formato" name="formato"><?php foreach (NUCLEO_AI_FORMATI as $k => $n): ?><option value="<?= $k ?>"<?= $c['formato'] === $k ? ' selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select>
    <small>Lo dice la documentazione del servizio: quasi tutti accettano il formato chat/completions.</small></div>
  <div class="form-group"><label for="wn-ai-indirizzo">Indirizzo del servizio</label>
    <input id="wn-ai-indirizzo" type="url" name="indirizzo" value="<?= h($c['indirizzo']) ?>" placeholder="https://servizio.example/v1" maxlength="300">
    <small>Solo https. Senza la parte finale (/chat/completions o /messages): la aggiunge il CMS.</small></div>
  <div class="form-group"><label for="wn-ai-modello">Modello</label>
    <input id="wn-ai-modello" type="text" name="modello" value="<?= h($c['modello']) ?>" maxlength="100"><small>Il nome del modello come lo scrive il servizio.</small></div>
  <div class="form-group"><label for="wn-ai-chiave">Chiave</label>
    <input id="wn-ai-chiave" type="password" name="chiave" value="" autocomplete="off" placeholder="<?= $c['chiave'] !== '' ? 'Salvata: lascia vuoto per tenerla' : 'Incolla la chiave del servizio' ?>" maxlength="400">
    <small>Si salva cifrata e non si vede più, nemmeno qui.<?php if ($c['chiave'] !== ''): ?> <label style="display:inline"><input type="checkbox" name="togli_chiave" value="1"> Togli la chiave salvata</label><?php endif; ?></small></div>
  <div class="form-group"><label for="wn-ai-ora">Richieste all'ora per persona</label>
    <input id="wn-ai-ora" type="number" name="ora" min="1" max="200" value="<?= (int)$c['ora'] ?>"><small>Ogni richiesta costa qualcosa sul conto del servizio: il limite evita sorprese.</small></div>
  <p><button type="submit" class="btn btn-primary">Salva</button></p>
  <p style="color:var(--text-muted);font-size:.85rem">Il testo che scegli viene mandato al servizio per essere riscritto: non mandare dati personali dei clienti.</p>
</form>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
