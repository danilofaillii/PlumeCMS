<?php
/**
 * Impostazioni > Il tuo marchio (2.70.0, white label): nome del prodotto, logo, colore del pannello, assistenza e frase in fondo
 * al sito dell'agenzia. Solo amministratore. La pagina si vede e si salva anche senza lo sblocco White label: i valori si applicano
 * solo con il blocco attivo (includes/marchio.php, marchio_attivo()). Anteprima nei quattro aspetti del pannello, con il colore
 * già regolato per il contrasto.
 * Questo file ha controlli delle licenze (marchio_sbloccato): va nell'elenco dei file riscritti a ogni aggiornamento.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_admin();
require_once dirname(__DIR__) . '/includes/marchio.php';
require_once dirname(__DIR__) . '/includes/firma.php';

$adminTitle = 'Il tuo marchio';
$errori = [];
$valori = marchio_valori(true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['action'] ?? '');
    $chi = [(string)($_SESSION['admin_username'] ?? ''), (int)($_SESSION['admin_user_id'] ?? 0)];
    if ($azione === 'salva') {
        [$nuovi, $errori] = marchio_pulisci($_POST, $valori);
        // Il logo, se ne arriva uno: un errore del logo non ferma il resto.
        $f = $_FILES['logo'] ?? null;
        if (is_array($f) && is_int($f['error'] ?? null) && $f['error'] !== UPLOAD_ERR_NO_FILE) {
            try { $nuovi['logo'] = marchio_logo_salva($f); } catch (Throwable $e) { $errori['logo'] = $e->getMessage(); }
        }
        if (!empty($_POST['logo_togli']) && !isset($errori['logo']) && (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)) { marchio_logo_togli(); $nuovi['logo'] = ''; }
        marchio_salva($nuovi);
        $valori = marchio_valori(true);
        if (function_exists('sicurezza_log')) sicurezza_log('impostazioni', $chi[0], $chi[1], 'il tuo marchio: ' . ($valori['nome'] !== '' ? $valori['nome'] : 'senza nome'));
        if ($errori) {
            flash('error', count($errori) === 1 ? 'Un campo da sistemare: lo trovi segnato in rosso qui sotto. Gli altri valori sono salvati.' : count($errori) . ' campi da sistemare: li trovi segnati in rosso qui sotto. Gli altri valori sono salvati.');
        } else {
            flash('success', marchio_sbloccato() ? ($valori['nome'] !== '' ? 'Marchio salvato: il pannello ora porta il nome ' . $valori['nome'] . '.' : 'Salvato. Scrivi il nome del prodotto per applicare il marchio.') : 'Salvato. I valori si applicano quando sblocchi il White label.');
            header('Location: marchio.php'); exit;
        }
    } elseif ($azione === 'azzera') {
        marchio_logo_togli();
        marchio_salva(marchio_vuoto());
        if (function_exists('sicurezza_log')) sicurezza_log('impostazioni', $chi[0], $chi[1], 'il tuo marchio: tolto');
        flash('success', 'Marchio tolto: il pannello torna come di partenza.');
        header('Location: marchio.php'); exit;
    }
}

$sbloccato = marchio_sbloccato();
$attivo = marchio_attivo();
$sblocca = marchio_sblocca_url();
$logo = marchio_logo_url_salvato();
$colore = $valori['colore'];
$aspetto = pannello_aspetto();
$campo = function (string $k) use ($errori): string {
    return isset($errori[$k]) ? ' aria-invalid="true" aria-describedby="mc-err-' . $k . '"' : '';
};
$errore = function (string $k) use ($errori): string {
    return isset($errori[$k]) ? '<p class="errore-campo" id="mc-err-' . $k . '" role="alert">' . h($errori[$k]) . '</p>' : '';
};
require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.mc-stato{display:flex;gap:.9rem;align-items:flex-start;flex-wrap:wrap;border:1px solid var(--border);border-left:4px solid var(--attenzione-bordo);background:var(--mustard-light);color:var(--attenzione-testo);border-radius:var(--radius);padding:.9rem 1.1rem;margin-bottom:1.2rem}
.mc-stato.si{border-left-color:var(--successo-bordo);background:var(--sage-light);color:var(--successo-testo)}
.mc-stato p{margin:0;flex:1 1 20rem}
.mc-stato b{display:block;margin-bottom:.2rem}
.mc-griglia{display:grid;grid-template-columns:minmax(0,3fr) minmax(0,2fr);gap:1.2rem;align-items:start}
@media (max-width:1000px){.mc-griglia{grid-template-columns:minmax(0,1fr)}}
.mc-colore{display:flex;gap:.6rem;align-items:center;flex-wrap:wrap}
.mc-colore input[type=color]{width:52px;height:44px;padding:2px;border:1px solid var(--bordo-campo);border-radius:8px;background:var(--campo);cursor:pointer}
.mc-colore input[type=text]{max-width:10rem}
.mc-logo-ora{display:flex;gap:.8rem;align-items:center;flex-wrap:wrap;margin:.2rem 0 .6rem}
.mc-logo-ora img{max-height:48px;max-width:220px;background:var(--fondo-2);border:1px solid var(--border);border-radius:8px;padding:4px}
.mc-spunta{display:flex;gap:.5rem;align-items:center}
.mc-spunta input{width:auto}
.mc-spunta label{margin:0;text-transform:none;letter-spacing:0}
.mc-anteprime{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.7rem}
@media (max-width:640px){.mc-anteprime{grid-template-columns:minmax(0,1fr)}}
.mc-ant{border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;background:var(--bg);color:var(--text)}
.mc-ant-barra{background:var(--sidebar);color:var(--sidebar-testo);padding:.6rem .7rem;display:flex;flex-direction:column;gap:.35rem;border-bottom:1px solid var(--sidebar-bordo)}
.mc-ant-barra img{max-height:28px;max-width:100%;width:auto;align-self:flex-start}
.mc-ant-barra .mc-ant-nome{font-weight:700;color:var(--logo)}
.mc-ant-barra .mc-ant-ver{font-size:.72rem;font-weight:600;color:var(--sidebar-testo);background:var(--sidebar-hover);border-radius:999px;padding:.1rem .5rem;align-self:flex-start}
.mc-ant-voce{background:var(--sidebar-attivo);color:var(--sidebar-su-attivo);border-radius:8px;padding:.3rem .55rem;font-size:.85rem;font-weight:600}
.mc-ant-corpo{padding:.7rem;background:var(--surface);display:flex;flex-direction:column;gap:.5rem;align-items:flex-start}
.mc-ant-corpo small{color:var(--text-muted);font-size:.78rem}
.mc-ant-btn{background:var(--coral);color:var(--su-accento);border-radius:8px;padding:.4rem .8rem;font-weight:600;font-size:.85rem}
.mc-ant-link{color:var(--link);font-weight:600;font-size:.88rem;text-decoration:underline}
.mc-ant-tenue{background:var(--coral-light);color:var(--accento-testo);border-radius:999px;padding:.1rem .55rem;font-size:.78rem;font-weight:700}
<?php if ($colore !== ''): ?><?= marchio_colori_css($colore, '.mc-ant') ?><?php endif; ?>
</style>

<?php if ($attivo): ?>
<div class="mc-stato si" id="mc-stato" role="status"><p><b>Il marchio è attivo.</b>Il pannello, la pagina di accesso, le email del pannello e la frase in fondo al sito portano il nome <?= h($valori['nome']) ?>.</p></div>
<?php elseif ($sbloccato): ?>
<div class="mc-stato" id="mc-stato" role="status"><p><b>Il White label è sbloccato, manca il nome del prodotto.</b>Scrivi il nome qui sotto e salva: da quel momento il pannello porta il tuo marchio.</p></div>
<?php else: ?>
<div class="mc-stato" id="mc-stato" role="status"><p><b>Si applica con lo sblocco White label.</b>Puoi compilare e salvare tutto adesso e guardare l'anteprima: il pannello, la pagina di accesso e le email cambiano quando il sito ha il blocco White label attivo. Se la licenza scade, il pannello torna come di partenza e i valori restano qui.</p>
<?php if ($sblocca !== ''): ?><a class="btn btn-primary btn-sm" id="mc-sblocca" href="<?= h($sblocca) ?>">Sblocca il White label</a><?php else: ?><span id="mc-sblocca-testo">Lo sblocco si attiva dalla pagina Licenze di Impostazioni.</span><?php endif; ?></div>
<?php endif; ?>

<div class="mc-griglia">
<form method="post" enctype="multipart/form-data" class="form-card" id="mc-modulo">
  <?= csrf_field() ?><input type="hidden" name="action" value="salva">
  <h3>Il prodotto</h3>
  <div class="form-group">
    <label for="mc-nome">Nome del prodotto</label>
    <input type="text" id="mc-nome" name="nome" maxlength="40" value="<?= h($valori['nome']) ?>" placeholder="per esempio: Studio Sito" aria-describedby="mc-aiuto-nome"<?= $campo('nome') ?>>
    <p class="hint" id="mc-aiuto-nome">Il nome del prodotto nel pannello, nel titolo delle pagine e nella pagina di accesso. Fino a 40 caratteri. Vuoto: il marchio non si applica.</p>
    <?= $errore('nome') ?>
  </div>
  <div class="form-group">
    <label for="mc-agenzia">Nome dell'agenzia</label>
    <input type="text" id="mc-agenzia" name="agenzia" maxlength="80" value="<?= h($valori['agenzia']) ?>" placeholder="per esempio: Agenzia Rossi" aria-describedby="mc-aiuto-agenzia"<?= $campo('agenzia') ?>>
    <p class="hint" id="mc-aiuto-agenzia">Si legge nell'assistenza e nel piede delle email del pannello. Vuoto: il nome del prodotto.</p>
  </div>
  <div class="form-group">
    <label for="mc-logo">Logo</label>
    <?php if ($logo !== ''): ?><div class="mc-logo-ora"><img src="<?= h($logo) ?>" alt="Il logo salvato" id="mc-logo-ora"><span class="mc-spunta"><input type="checkbox" id="mc-logo-togli" name="logo_togli" value="1"><label for="mc-logo-togli">Togli il logo</label></span></div><?php endif; ?>
    <input type="file" id="mc-logo" name="logo" accept="image/png,image/jpeg,image/webp,image/svg+xml,.svg" aria-describedby="mc-aiuto-logo"<?= $campo('logo') ?>>
    <p class="hint" id="mc-aiuto-logo">PNG, JPG, WebP o SVG, al massimo 1 MB. Sta in alto nella barra del pannello e nella pagina di accesso, alto 40 pixel: meglio largo che alto, con lo sfondo trasparente. Le immagini si ridisegnano sul server, gli SVG si ripuliscono.</p>
    <?= $errore('logo') ?>
  </div>
  <div class="form-group">
    <label for="mc-colore-testo">Colore principale del pannello</label>
    <div class="mc-colore">
      <input type="color" id="mc-colore-scelta" value="<?= h($colore !== '' ? $colore : '#2563eb') ?>" aria-label="Scegli il colore dalla tavolozza" data-mc-colore>
      <input type="text" id="mc-colore-testo" name="colore" maxlength="7" value="<?= h($colore) ?>" placeholder="per esempio: #0f766e" aria-describedby="mc-aiuto-colore"<?= $campo('colore') ?>>
    </div>
    <p class="hint" id="mc-aiuto-colore">Pulsanti, voce attiva del menu, link. Il pannello lo schiarisce o lo scurisce da solo quanto serve perché i testi si leggano in tutti e quattro gli aspetti (contrasto almeno 4,5 a 1): l'anteprima qui accanto mostra come viene. Vuoto: il colore di ogni aspetto.</p>
    <?= $errore('colore') ?>
  </div>

  <h3>L'assistenza</h3>
  <div class="form-group">
    <label for="mc-url">Sito dell'assistenza</label>
    <input type="url" id="mc-url" name="assistenza_url" maxlength="200" value="<?= h($valori['assistenza_url']) ?>" placeholder="per esempio: https://www.agenzia.it/assistenza"<?= $campo('assistenza_url') ?>>
    <?= $errore('assistenza_url') ?>
  </div>
  <div class="form-group">
    <label for="mc-email">Email dell'assistenza</label>
    <input type="email" id="mc-email" name="assistenza_email" maxlength="120" value="<?= h($valori['assistenza_email']) ?>" placeholder="per esempio: assistenza@agenzia.it" aria-describedby="mc-aiuto-email"<?= $campo('assistenza_email') ?>>
    <p class="hint" id="mc-aiuto-email">In Informazioni al posto dei manuali, e nelle email del pannello (password, avvisi, aggiornamenti, rapporto della settimana): chi risponde scrive a questo indirizzo.</p>
    <?= $errore('assistenza_email') ?>
  </div>

  <h3>La frase in fondo al sito</h3>
  <p class="hint" style="margin-top:0">Con il marchio attivo prende il posto della frase di Impostazioni &gt; Sito.</p>
  <div class="form-group mc-spunta">
    <input type="checkbox" id="mc-firma-mostra" name="firma_mostra" value="1"<?= $valori['firma_mostra'] ? ' checked' : '' ?>>
    <label for="mc-firma-mostra">Mostra una frase in fondo al sito</label>
  </div>
  <div class="form-group">
    <label for="mc-firma-testo">Testo della frase</label>
    <input type="text" id="mc-firma-testo" name="firma_testo" maxlength="120" value="<?= h($valori['firma_testo']) ?>" placeholder="per esempio: Sito realizzato da Agenzia Rossi" aria-describedby="mc-aiuto-firma">
    <p class="hint" id="mc-aiuto-firma">Vuoto o spenta: in fondo al sito non esce nessuna frase.</p>
  </div>
  <div class="form-group">
    <label for="mc-firma-url">Indirizzo del link della frase</label>
    <input type="url" id="mc-firma-url" name="firma_url" maxlength="200" value="<?= h($valori['firma_url']) ?>" placeholder="per esempio: https://www.agenzia.it"<?= $campo('firma_url') ?>>
    <?= $errore('firma_url') ?>
  </div>
  <button type="submit" class="btn btn-primary" id="mc-salva">Salva il marchio</button>
</form>

<div>
  <div class="form-card" id="mc-anteprima">
    <h3>Anteprima nei quattro aspetti</h3>
    <p class="hint" style="margin-top:0">Come vedono il pannello le persone che lo usano, in ognuno dei quattro aspetti (ognuno sceglie il suo in Il mio accesso). Si aggiorna quando salvi.</p>
    <div class="mc-anteprime">
<?php foreach (pannello_aspetti() as $_mcA => $_mcNome): ?>
      <div class="mc-ant" data-pannello="<?= h($_mcA) ?>" data-mc-aspetto="<?= h($_mcA) ?>">
        <div class="mc-ant-barra">
          <?php if ($logo !== ''): ?><img src="<?= h($logo) ?>" alt=""><?php endif; /* 2.71.1: il nome sempre, anche con il logo */ ?><span class="mc-ant-nome"><?= h($valori['nome'] !== '' ? $valori['nome'] : CMS_NOME) ?></span>
          <span class="mc-ant-ver">v. <?= h(cms_versione()) ?></span>
          <span class="mc-ant-voce">Bacheca</span>
        </div>
        <div class="mc-ant-corpo">
          <small><?= h(is_array($_mcNome) ? (string)($_mcNome['nome'] ?? $_mcA) : (string)$_mcNome) ?></small>
          <span class="mc-ant-btn">Salva</span>
          <span class="mc-ant-link">Un link del pannello</span>
          <span class="mc-ant-tenue">In evidenza</span>
        </div>
      </div>
<?php endforeach; unset($_mcA, $_mcNome); ?>
    </div>
  </div>
  <form method="post" class="form-card" id="mc-azzera-modulo" style="margin-top:1rem">
    <?= csrf_field() ?><input type="hidden" name="action" value="azzera">
    <h3>Togli il marchio</h3>
    <p class="hint" style="margin-top:0">Cancella nome, logo, colore, assistenza e frase: il pannello torna come di partenza.</p>
    <button type="submit" class="btn btn-danger" id="mc-azzera" data-conferma="Togliere il marchio? Nome, logo, colore, assistenza e frase in fondo al sito si cancellano e il pannello torna come di partenza." data-conferma-ok="Togli il marchio" data-conferma-pericolo>Togli il marchio</button>
  </form>
</div>
</div>
<script<?= nonce_attr() ?>>
(function () {
  var s = document.querySelector('[data-mc-colore]'), t = document.getElementById('mc-colore-testo');
  if (!s || !t) return;
  s.addEventListener('input', function () { t.value = s.value; });
  t.addEventListener('input', function () { if (/^#[0-9a-fA-F]{6}$/.test(t.value)) s.value = t.value.toLowerCase(); });
})();
</script>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
