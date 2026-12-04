<?php
/** Eventi > Impostazioni: a chi arrivano gli avvisi, promemoria, frase in più nelle email, pagina della privacy. */
require_once __DIR__ . '/admin-comune.php';
$adminTitle = 'Impostazioni degli eventi';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $avviso = evi_testo($_POST['avviso_a'] ?? '', 190);
    if ($avviso !== '' && !filter_var($avviso, FILTER_VALIDATE_EMAIL)) { flash('error', '«' . $avviso . '» non è un indirizzo email valido.'); evi_admin_vai('impostazioni'); }
    // Audit 2026-11: un indirizzo scritto a mano ("privacy-policy", "www.sito.it/privacy") tornava in silenzio quello di partenza.
    require_once cms_radice() . '/includes/editor-widget.php';
    $scritto = evi_testo($_POST['privacy'] ?? '', 190);
    $privacy = $scritto === '' ? EVI_PREDEFINITE['privacy'] : editor_link_sicuro($scritto);
    if (!preg_match('~^(/[^\s"<>]*|https?://[^\s"<>]+)$~', $privacy)) { flash('error', '«' . $scritto . '» non è l\'indirizzo di una pagina: scrivi /privacy-policy/ (una pagina del sito) oppure https://... (Pagina dell\'informativa privacy).'); evi_admin_vai('impostazioni'); }
    save_setting('evi_impostazioni', json_encode(['avviso_a' => $avviso, 'avvisa_iscrizioni' => !empty($_POST['avvisa_iscrizioni']), 'promemoria' => !empty($_POST['promemoria']),
        'nota_email' => evi_testo($_POST['nota_email'] ?? '', 600, true), 'privacy' => $privacy, 'dati_google' => !empty($_POST['dati_google'])], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    flash('success', 'Impostazioni salvate.');
    evi_admin_vai('impostazioni');
}
$imp = evi_impostazioni();
require CMS_ADMIN . '/includes/admin-header.php';
evi_admin_schede('impostazioni');
?>
<form method="post" class="pa-modulo" id="evi-impostazioni"><?= csrf_field() ?>
  <div class="pa-campi">
    <label>Avvisi delle iscrizioni a<input type="email" name="avviso_a" maxlength="190" value="<?= h((string)$imp['avviso_a']) ?>" placeholder="<?= h(posta_notifica_email()) ?>"><span class="pa-aiuto">Vuoto: all'indirizzo degli avvisi del sito.</span></label>
    <label>Pagina dell'informativa privacy<input name="privacy" id="evi-privacy" maxlength="190" value="<?= h((string)$imp['privacy']) ?>" data-link-sito></label>
    <label class="pa-spunta pa-largo"><input type="checkbox" name="avvisa_iscrizioni" value="1"<?= $imp['avvisa_iscrizioni'] ? ' checked' : '' ?>> Mandami un'email a ogni iscrizione e cancellazione</label>
    <label class="pa-spunta pa-largo"><input type="checkbox" name="promemoria" value="1"<?= $imp['promemoria'] ? ' checked' : '' ?>> Manda agli iscritti il promemoria il giorno prima</label>
    <label class="pa-spunta pa-largo" id="evi-dati-google"><input type="checkbox" name="dati_google" value="1"<?= !empty($imp['dati_google']) ? ' checked' : '' ?>> Metti prezzo e rinvii nei dati per Google <span class="pa-aiuto">Il prezzo scritto nell'evento ("15 € a persona", "Gratis") diventa l'offerta che Google mostra; un evento pubblicato e poi spostato a un altro giorno risulta rinviato, con la data di prima.</span></label>
    <label class="pa-largo">Una frase in più nelle email di conferma (facoltativa)<textarea name="nota_email" rows="2" maxlength="600" placeholder="Porta con te questa email: all'ingresso diciamo il tuo nome."><?= h((string)$imp['nota_email']) ?></textarea></label>
  </div>
  <p class="pa-azioni" style="margin-top:1rem"><button class="btn btn-primary">Salva</button></p>
</form>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
