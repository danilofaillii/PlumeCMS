<?php
/**
 * Pannello, Licenze vendute > Listino, SumUp e chiave (addon licenze-vendita). Il listino (prezzi mensili per blocco, commerciale
 * in più, mesi dell'annuale, IVA, prova gratuita), la vendita aperta o chiusa, l'email degli avvisi, il collegamento con SumUp
 * (chiave API cifrata, mai mostrata di nuovo, e merchant code) e la chiave pubblica delle licenze con "Copia".
 */
require_once __DIR__ . '/lv.php';
require_once __DIR__ . '/sumup.php';
lv_schema();
$qui = 'addon-pagina.php?a=licenze-vendita&p=impostazioni';
$admin = (string)($_SESSION['admin_username'] ?? '');
$adminId = (int)($_SESSION['admin_user_id'] ?? 0);
$err = [];
$euro = function (string $v): ?int {
    $v = str_replace([' ', '€'], '', trim($v));
    if (!preg_match('/^\d{1,5}([.,]\d{1,2})?$/', $v)) return null;
    return (int)round((float)str_replace(',', '.', $v) * 100);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $az = (string)($_POST['azione'] ?? '');
    if ($az === 'listino') {
        $l = lv_listino();
        $nuovo = ['prezzi' => [], 'extra' => 0, 'mesi_annuale' => 10, 'iva' => 22, 'prova_giorni' => 0, 'email' => '', 'attivo' => !empty($_POST['attivo']) ? 1 : 0];
        foreach (LV_BLOCCHI as $b) {
            $c = $euro((string)($_POST['prezzo_' . $b] ?? ''));
            if ($c === null) $err['prezzo_' . $b] = 'Scrivi un prezzo in euro, per esempio 9 oppure 9,50.';
            $nuovo['prezzi'][$b] = $c ?? $l['prezzi'][$b];
        }
        // 2.71.0: il listino dell'account Hubble (siti in più a pacchetti, marchio dell'agenzia).
        foreach (LV_BLOCCHI_HUBBLE as $b) {
            $c = $euro((string)($_POST['prezzo_' . $b] ?? ''));
            if ($c === null) $err['prezzo_' . $b] = 'Scrivi un prezzo in euro, per esempio 10 oppure 15,50.';
            $nuovo['prezzi_hubble'][$b] = $c ?? $l['prezzi_hubble'][$b];
        }
        $c = $euro((string)($_POST['extra'] ?? ''));
        if ($c === null) $err['extra'] = 'Scrivi un prezzo in euro, per esempio 3.';
        $nuovo['extra'] = $c ?? $l['extra'];
        foreach (['mesi_annuale' => [1, 12], 'iva' => [0, 40], 'prova_giorni' => [0, 90]] as $k => [$min, $max]) {
            $v = trim((string)($_POST[$k] ?? ''));
            if (!preg_match('/^\d{1,3}$/', $v) || (int)$v < $min || (int)$v > $max) $err[$k] = 'Scrivi un numero da ' . $min . ' a ' . $max . '.';
            $nuovo[$k] = (int)$v;
        }
        $em = trim((string)($_POST['email'] ?? ''));
        if ($em !== '' && !filter_var($em, FILTER_VALIDATE_EMAIL)) $err['email'] = 'Scrivi un indirizzo email valido, oppure lascia vuoto per usare quello delle notifiche del sito.';
        $nuovo['email'] = $em;
        if (!$err) {
            save_setting('lv_listino', json_encode($nuovo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            sicurezza_log('impostazioni', $admin, $adminId, 'licenze: listino salvato');
            flash('success', 'Listino salvato. Vale per gli acquisti nuovi; le licenze già vendute si rinnovano al prezzo con cui sono state comprate.');
            header('Location: ' . $qui);
            exit;
        }
    } elseif ($az === 'sumup') {
        $c = json_decode((string)get_setting('lv_sumup', ''), true);
        $c = is_array($c) ? $c : [];
        $chiave = trim((string)($_POST['chiave'] ?? ''));
        $merchant = strtoupper(trim((string)($_POST['merchant'] ?? '')));
        if ($merchant !== '' && !preg_match('/^[A-Z0-9]{4,20}$/', $merchant)) $err['merchant'] = 'Il merchant code è fatto di lettere e numeri, per esempio MH4H92C7.';
        if ($chiave !== '' && !preg_match('/^[A-Za-z0-9_.\-]{16,300}$/', $chiave)) $err['chiave'] = 'La chiave API sembra sbagliata: copiala di nuovo dal pannello di SumUp, senza spazi.';
        if (!$err) {
            if ($chiave !== '') $c['chiave'] = lv_cifra($chiave);
            if (!empty($_POST['togli'])) $c['chiave'] = '';
            $c['merchant'] = $merchant;
            save_setting('lv_sumup', json_encode($c, JSON_UNESCAPED_SLASHES));
            sicurezza_log('impostazioni', $admin, $adminId, 'licenze: collegamento con SumUp salvato' . ($chiave !== '' ? ' (chiave nuova)' : ''));
            flash('success', 'Collegamento con SumUp salvato.');
            header('Location: ' . $qui . '#lv-sumup');
            exit;
        }
    }
}

$l = lv_listino();
$cfg = lv_sumup_cfg();
$k = lv_chiavi();
$val = fn(string $n, $d) => isset($_POST[$n]) && $err ? (string)$_POST[$n] : (string)$d;
$cent = fn(int $c) => rtrim(rtrim(number_format($c / 100, 2, ',', ''), '0'), ',');
$e = fn(string $n) => isset($err[$n]) ? '<small class="lv-errore" id="lv-' . $n . '-err">' . h($err[$n]) . '</small>' : '';
$inv = fn(string $n) => isset($err[$n]) ? ' aria-invalid="true" aria-describedby="lv-' . $n . '-err"' : '';
$adminTitle = 'Listino, SumUp e chiave delle licenze';
require CMS_ADMIN . '/includes/admin-header.php';
?>
<link rel="stylesheet" href="<?= h(cms_modulo_url('licenze-vendita') . '/assets/lv-admin.css?v=' . (int)@filemtime(dirname(__DIR__) . '/assets/lv-admin.css')) ?>">
<script src="<?= h(cms_modulo_url('licenze-vendita') . '/assets/lv-admin.js?v=' . (int)@filemtime(dirname(__DIR__) . '/assets/lv-admin.js')) ?>" defer></script>
<p><a href="addon-pagina.php?a=licenze-vendita&amp;p=registro">&larr; Torna al registro</a></p>
<?php if ($err): ?><p class="lv-avviso lv-ko" role="alert"><span aria-hidden="true">&#10007;</span> Non ho salvato: controlla i campi segnati qui sotto.</p><?php endif; ?>

<div class="sc-scatola" id="lv-chiave"><h3>La chiave delle licenze</h3><div class="sc-corpo">
<?php if (!$k): ?>
  <p class="lv-avviso lv-ko" role="alert"><span aria-hidden="true">&#10007;</span> La chiave non c'è: sul server manca l'estensione PHP sodium (chiedila all'hosting), oppure il segreto del sito è cambiato e la chiave salvata non si legge più.</p>
<?php else: ?>
  <p>Questa è la <b>chiave pubblica</b> delle licenze, creata il <?= h($k['creata'] ? date('d/m/Y', strtotime($k['creata'])) : '-') ?>. Serve ai siti plumeCMS per riconoscere le licenze firmate da questo sito.</p>
  <ol class="lv-passi"><li>Premi <b>Copia</b>.</li><li>Mandala a chi costruisce plumeCMS: la mette nel file delle licenze del prodotto (<code>includes/licenze-pubblica.txt</code>) alla prossima versione.</li><li>Finché i siti non hanno quella versione, le licenze firmate qui non li sbloccano.</li></ol>
  <label for="lv-pubblica">Chiave pubblica</label><input id="lv-pubblica" type="text" readonly value="<?= h($k['pubblica']) ?>" class="lv-chiave-campo">
  <p><button type="button" class="btn btn-primary" data-lv-copia="lv-pubblica">Copia</button> <span class="hint" data-lv-copiato hidden role="status">Copiata.</span></p>
  <p class="hint">La chiave segreta resta salvata cifrata in questo sito e non si vede mai. Se il segreto del sito o <code>CMS_SEGRETO</code> cambiano, non si legge più e bisogna rifarla (e rimandare la pubblica).</p>
<?php endif; ?>
</div></div>

<div class="sc-scatola" id="lv-listino"><h3>Il listino</h3><div class="sc-corpo">
<form method="post" class="lv-form"><?= csrf_field() ?><input type="hidden" name="azione" value="listino">
  <p class="hint">Prezzi al mese, in euro, <b>IVA esclusa</b>. L'annuale costa i mesi scritti sotto invece di 12. I prezzi nuovi valgono per gli acquisti nuovi.</p>
  <div class="lv-griglia">
  <?php foreach (LV_BLOCCHI as $b): ?>
    <label for="lv-prezzo_<?= $b ?>"><span><?= h(LV_NOMI[$b]) ?></span><input id="lv-prezzo_<?= $b ?>" name="prezzo_<?= $b ?>" type="text" inputmode="decimal" value="<?= h($val('prezzo_' . $b, $cent($l['prezzi'][$b]))) ?>"<?= $inv('prezzo_' . $b) ?>><?= $e('prezzo_' . $b) ?></label>
  <?php endforeach; ?>
  <?php foreach (LV_BLOCCHI_HUBBLE as $b): ?>
    <label for="lv-prezzo_<?= $b ?>"><span><?= h($b === 'hubble_siti' ? 'Hubble: ogni ' . LV_PACCHETTO . ' siti in più' : 'Hubble: il marchio dell\'agenzia') ?></span><input id="lv-prezzo_<?= $b ?>" name="prezzo_<?= $b ?>" type="text" inputmode="decimal" value="<?= h($val('prezzo_' . $b, $cent($l['prezzi_hubble'][$b]))) ?>"<?= $inv('prezzo_' . $b) ?>><?= $e('prezzo_' . $b) ?></label>
  <?php endforeach; ?>
    <label for="lv-extra"><span>Ogni commerciale oltre i 5</span><input id="lv-extra" name="extra" type="text" inputmode="decimal" value="<?= h($val('extra', $cent($l['extra']))) ?>"<?= $inv('extra') ?>><?= $e('extra') ?></label>
    <label for="lv-mesi_annuale"><span>Mesi pagati con l'annuale</span><input id="lv-mesi_annuale" name="mesi_annuale" type="number" min="1" max="12" value="<?= h($val('mesi_annuale', $l['mesi_annuale'])) ?>"<?= $inv('mesi_annuale') ?>><?= $e('mesi_annuale') ?></label>
    <label for="lv-iva"><span>IVA (%)</span><input id="lv-iva" name="iva" type="number" min="0" max="40" value="<?= h($val('iva', $l['iva'])) ?>"<?= $inv('iva') ?>><?= $e('iva') ?></label>
    <label for="lv-prova_giorni"><span>Prova gratuita (giorni, 0 = niente)</span><input id="lv-prova_giorni" name="prova_giorni" type="number" min="0" max="90" value="<?= h($val('prova_giorni', $l['prova_giorni'])) ?>"<?= $inv('prova_giorni') ?>><?= $e('prova_giorni') ?></label>
    <label for="lv-email"><span>Email per gli avvisi delle vendite</span><input id="lv-email" name="email" type="email" value="<?= h($val('email', $l['email'])) ?>" placeholder="vuota: quella delle notifiche del sito"<?= $inv('email') ?>><?= $e('email') ?></label>
  </div>
  <label class="lv-spunta"><input type="checkbox" name="attivo" value="1"<?= $l['attivo'] ? ' checked' : '' ?>> <span>La vendita è aperta</span></label>
  <p class="hint">Spenta: la pagina d'acquisto dice che la vendita è chiusa. I rinnovi continuano.</p>
  <button class="btn btn-primary" type="submit">Salva il listino</button>
</form>
</div></div>

<div class="sc-scatola" id="lv-sumup"><h3>Il collegamento con SumUp</h3><div class="sc-corpo">
  <p><?= lv_sumup_pronto() ? '<span class="lv-stato lv-s-attiva">Collegato</span> merchant code ' . h($cfg['merchant']) : '<span class="lv-stato lv-s-scaduta">Non collegato</span>' ?></p>
  <ol class="lv-passi"><li>Entra nel pannello di SumUp, sezione per gli sviluppatori, e crea una <b>chiave API</b> con i permessi per i pagamenti e i clienti.</li><li>Copia la chiave e il tuo <b>merchant code</b> (lo trovi nel profilo).</li><li>Incollali qui sotto e salva.</li></ol>
  <form method="post" class="lv-form"><?= csrf_field() ?><input type="hidden" name="azione" value="sumup">
    <div class="lv-griglia">
      <label for="lv-chiave-api"><span>Chiave API<?= $cfg['chiave'] !== '' ? ' (salvata: scrivila solo per cambiarla)' : '' ?></span><input id="lv-chiave-api" name="chiave" type="password" autocomplete="off" value=""<?= $inv('chiave') ?>><?= $e('chiave') ?></label>
      <label for="lv-merchant"><span>Merchant code</span><input id="lv-merchant" name="merchant" type="text" autocomplete="off" value="<?= h($val('merchant', $cfg['merchant'])) ?>"<?= $inv('merchant') ?>><?= $e('merchant') ?></label>
    </div>
    <?php if ($cfg['chiave'] !== ''): ?><label class="lv-spunta"><input type="checkbox" name="togli" value="1"> <span>Togli la chiave salvata</span></label><?php endif; ?>
    <p class="hint">La chiave si salva cifrata e non si mostra più. Il primo pagamento salva la carta del cliente presso SumUp per i rinnovi; questo sito non vede mai i numeri delle carte.</p>
    <button class="btn btn-primary" type="submit">Salva il collegamento</button>
  </form>
</div></div>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
