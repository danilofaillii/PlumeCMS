<?php
/**
 * Vetrina > Impostazioni del negozio (addon, 2.0.0): nome e indirizzo del negozio, spedizione (costo fisso, gratis
 * oltre una soglia) e ritiro, metodi di pagamento (bonifico con IBAN, alla consegna, link di pagamento PayPal.me o
 * Stripe), condizioni di vendita, dati dell'attività, indirizzo degli avvisi. Valuta: euro.
 * Il link di pagamento si accetta solo https (vt_link_valido): javascript:, data: e simili si rifiutano.
 */
require_once __DIR__ . '/admin-comune.php';
require_once dirname(__DIR__, 3) . '/includes/posta.php';

$errori = [];
$s = vt_impostazioni();
// 3.6.0: i webhook sugli ordini (azioni a parte dal salvataggio delle impostazioni). Il segreto si vede una volta sola, subito
// dopo averlo creato o rigenerato (in sessione, poi si cancella).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['azione'] ?? '', ['webhook_aggiungi', 'webhook_eventi', 'webhook_rigenera', 'webhook_togli', 'webhook_prova'], true)) {
    verify_csrf();
    if (!function_exists('nl_aut_webhook_controlla')) require_once dirname(__DIR__, 3) . '/includes/newsletter-automazioni.php';
    $az = (string)$_POST['azione'];
    $tutti = vt_webhook_tutti();
    $wid = (string)($_POST['webhook'] ?? '');
    $eventi = array_values(array_intersect(array_keys(VT_STATI), array_map('strval', (array)($_POST['eventi'] ?? []))));
    if ($az === 'webhook_aggiungi') {
        $url = trim((string)($_POST['url'] ?? ''));
        $c = strlen($url) > 500 ? ['errore' => 'l\'indirizzo è troppo lungo.'] : nl_aut_webhook_controlla($url, true);
        if (count($tutti) >= VT_WEBHOOK_MAX) flash('error', 'Puoi avere al massimo ' . VT_WEBHOOK_MAX . ' indirizzi: togline uno prima di aggiungerne un altro.');
        elseif ($c['errore'] !== '') flash('error', 'Indirizzo non aggiunto: ' . $c['errore']);
        elseif (!$eventi) flash('error', 'Scegli almeno un evento da mandare (per esempio Pagato).');
        elseif (in_array($url, array_column($tutti, 'url'), true)) flash('error', 'Questo indirizzo c\'è già.');
        else {
            $segreto = vt_webhook_segreto_nuovo();
            $tutti[] = ['id' => bin2hex(random_bytes(6)), 'url' => $url, 'segreto' => vt_cifra($segreto), 'eventi' => $eventi, 'creato' => date('Y-m-d H:i:s')];
            vt_webhook_salva_tutti($tutti);
            $_SESSION['vt_segreto_nuovo'] = ['url' => $url, 'segreto' => $segreto];
            flash('success', 'Indirizzo aggiunto. Copia il segreto qui sotto: si vede solo adesso.');
        }
    } else {
        $trovato = false;
        foreach ($tutti as $i => $w) {
            if ($w['id'] !== $wid) continue;
            $trovato = true;
            if ($az === 'webhook_togli') { unset($tutti[$i]); flash('success', 'Indirizzo tolto: non riceve più gli ordini.'); }
            elseif ($az === 'webhook_eventi') { if ($eventi) { $tutti[$i]['eventi'] = $eventi; flash('success', 'Eventi salvati.'); } else flash('error', 'Scegli almeno un evento, oppure togli l\'indirizzo.'); }
            elseif ($az === 'webhook_rigenera') {
                $segreto = vt_webhook_segreto_nuovo();
                $tutti[$i]['segreto'] = vt_cifra($segreto);
                $_SESSION['vt_segreto_nuovo'] = ['url' => $w['url'], 'segreto' => $segreto];
                flash('success', 'Segreto nuovo creato: quello di prima non vale più. Copialo qui sotto e mettilo nel programma che riceve.');
            } elseif ($az === 'webhook_prova') {
                $e = vt_webhook_prova($wid);
                flash($e === '' ? 'success' : 'error', $e === '' ? 'Prova messa in coda: parte entro un minuto con un ordine d\'esempio (numero PROVA-...). L\'esito lo vedi nel registro delle integrazioni.' : $e);
            }
        }
        if (!$trovato) flash('error', 'Indirizzo non trovato.');
        else vt_webhook_salva_tutti(array_values($tutti));
    }
    vt_admin_vai('impostazioni', [], 'vt-webhook');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $n = [];
    $n['percorso'] = trim((string)preg_replace('/[^a-z0-9-]+/', '-', mb_strtolower(trim((string)($_POST['percorso'] ?? 'negozio')))), '-') ?: 'negozio';
    if (in_array($n['percorso'], ['admin', 'api', 'install', 'uploads', 'addon', 'moduli', 'temi', 'sito', 'assets', 'includes', 'scarica', 'feed', 'grazie', 'blog', 'category', 'tag'], true)) $errori[] = 'L\'indirizzo «' . $n['percorso'] . '» è già usato dal sito: scegline un altro (per esempio negozio).';
    // Audit 2026-11: un indirizzo uguale a quello di una pagina o di un articolo (servizi, chi-siamo...) prendeva il suo posto
    // sul sito, e la pagina spariva senza un avviso. Ora si dice, come per i nomi riservati.
    elseif (in_array($n['percorso'], ['corsi', 'accedi', 'iscriviti', 'area-riservata', 'prenotazione', 'recensione', 'evento', 'evento-iscrizione', 'cerca'], true)) $errori[] = 'L\'indirizzo «' . $n['percorso'] . '» è già usato da un addon: scegline un altro (per esempio negozio).';
    else {
        foreach (['pages', 'articles'] as $tab) {
            $st = db()->prepare('SELECT title FROM ' . tbl($tab) . ' WHERE slug = ? AND cestino IS NULL LIMIT 1');
            $st->execute([$n['percorso']]);
            if (($t = $st->fetchColumn()) !== false) { $errori[] = 'L\'indirizzo «' . $n['percorso'] . '» è già quello ' . ($tab === 'pages' ? 'della pagina' : 'dell\'articolo') . ' «' . $t . '»: il negozio la coprirebbe sul sito. Scegline un altro (per esempio negozio).'; break; }
        }
    }
    $n['nome_negozio'] = vt_testo($_POST['nome_negozio'] ?? '', 80) ?: 'Negozio';
    $n['intro'] = vt_testo($_POST['intro'] ?? '', 1000, true);
    $n['spedizione'] = empty($_POST['spedizione']) ? 0 : 1;
    $n['ritiro'] = empty($_POST['ritiro']) ? 0 : 1;
    if (!$n['spedizione'] && !$n['ritiro']) $errori[] = 'Accendi almeno una consegna: spedizione o ritiro in negozio.';
    $c = vt_cent($_POST['spedizione_costo'] ?? '0');
    if ($c === null) $errori[] = 'Il costo della spedizione si scrive in euro, per esempio 7,00.'; else $n['spedizione_cent'] = $c;
    $g = trim((string)($_POST['gratis_oltre'] ?? '')) === '' ? 0 : vt_cent($_POST['gratis_oltre']);
    if ($g === null) $errori[] = 'La soglia della spedizione gratis si scrive in euro, per esempio 60,00 (vuoto: mai gratis).'; else $n['gratis_oltre_cent'] = $g;
    $n['spedizione_testo'] = vt_testo($_POST['spedizione_testo'] ?? '', 300);
    $n['ritiro_testo'] = vt_testo($_POST['ritiro_testo'] ?? '', 300);
    // 2.66.0: spedizione e resi nei dati per Google
    $n['dati_google'] = empty($_POST['dati_google']) ? 0 : 1;
    $n['spedizione_giorni_min'] = max(0, min(60, (int)($_POST['spedizione_giorni_min'] ?? 2)));
    $n['spedizione_giorni_max'] = max($n['spedizione_giorni_min'], min(90, (int)($_POST['spedizione_giorni_max'] ?? 4)));
    $n['resi_giorni'] = max(0, min(365, (int)($_POST['resi_giorni'] ?? 14)));
    $n['resi_spese'] = ($_POST['resi_spese'] ?? '') === 'negozio' ? 'negozio' : 'cliente';
    $n['bonifico'] = empty($_POST['bonifico']) ? 0 : 1;
    $iban = strtoupper(preg_replace('/\s+/', '', (string)($_POST['iban'] ?? '')));
    if ($iban !== '' && !preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $iban)) $errori[] = 'L\'IBAN non sembra giusto: controlla lettere e numeri (per esempio IT60X0542811101000000123456).';
    $n['iban'] = $iban;
    if ($n['bonifico'] && $iban === '') $errori[] = 'Per il bonifico serve l\'IBAN.';
    $n['intestatario'] = vt_testo($_POST['intestatario'] ?? '', 120);
    $n['banca'] = vt_testo($_POST['banca'] ?? '', 120);
    $n['consegna_pag'] = empty($_POST['consegna_pag']) ? 0 : 1;
    $n['link'] = empty($_POST['link']) ? 0 : 1;
    $link = trim((string)($_POST['link_url'] ?? ''));
    if ($link !== '' && !vt_link_valido($link)) $errori[] = 'Il link di pagamento deve cominciare con https:// ed essere un indirizzo vero (per esempio https://paypal.me/tuonome oppure https://buy.stripe.com/...).';
    else $n['link_url'] = $link;
    if ($n['link'] && $link === '') $errori[] = 'Per il pagamento con il link incolla il tuo link di PayPal.me o di Stripe.';
    // 3.6.0: carta con Stripe Checkout. Le chiavi si scrivono solo per cambiarle: vuote, restano quelle salvate (cifrate).
    $n['carta'] = empty($_POST['carta']) ? 0 : 1;
    $sk = trim((string)($_POST['stripe_chiave'] ?? '')); $wh = trim((string)($_POST['stripe_firma'] ?? ''));
    if ($sk !== '' && !preg_match('/^(sk|rk)_(test|live)_[A-Za-z0-9]{10,240}$/', $sk)) $errori[] = 'La chiave segreta di Stripe comincia con sk_live_ (o sk_test_ per le prove): copiala da Stripe, Sviluppatori, Chiavi API.';
    elseif ($sk !== '') $n['stripe_chiave'] = vt_cifra($sk);
    if ($wh !== '' && !preg_match('/^whsec_[A-Za-z0-9]{10,240}$/', $wh)) $errori[] = 'Il segreto del webhook di Stripe comincia con whsec_: lo trovi nella pagina dell\'endpoint, in Stripe, Sviluppatori, Webhook.';
    elseif ($wh !== '') $n['stripe_firma'] = vt_cifra($wh);
    if (!empty($_POST['stripe_togli'])) { $n['stripe_chiave'] = ''; $n['stripe_firma'] = ''; $n['carta'] = 0; }
    if ($n['carta'] && (($n['stripe_chiave'] ?? $s['stripe_chiave']) === '' || ($n['stripe_firma'] ?? $s['stripe_firma']) === '')) $errori[] = 'Per la carta servono la chiave segreta e il segreto del webhook di Stripe.';
    $n['fattura'] = empty($_POST['fattura']) ? 0 : 1;
    if (!$n['bonifico'] && !$n['consegna_pag'] && !$n['link'] && !$n['carta']) $errori[] = 'Accendi almeno un modo di pagare.';
    $n['condizioni'] = vt_testo($_POST['condizioni'] ?? '', 20000, true);
    foreach (['attivita_nome' => 120, 'attivita_indirizzo' => 200, 'attivita_piva' => 30, 'attivita_telefono' => 40] as $k => $max) $n[$k] = vt_testo($_POST[$k] ?? '', $max);
    foreach (['attivita_email', 'email_avvisi'] as $k) {
        $e = trim((string)($_POST[$k] ?? ''));
        if ($e !== '' && (!filter_var($e, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n,;]/', $e))) $errori[] = 'L\'indirizzo «' . $e . '» non è un\'email valida.';
        else $n[$k] = $e;
    }
    $al = (float)str_replace(',', '.', (string)($_POST['aliquota'] ?? '22'));
    if ($al < 0 || $al > 50) $errori[] = 'L\'aliquota IVA va da 0 a 50.'; else $n['aliquota'] = $al;
    if (!$errori) {
        vt_impostazioni_salva($n);
        flash('success', 'Impostazioni del negozio salvate.');
        vt_admin_vai('impostazioni');
    }
    unset($n['stripe_chiave'], $n['stripe_firma']); // nella pagina mai le chiavi, nemmeno cifrate
    $s = $n + $s;
}
$segretoNuovo = $_SESSION['vt_segreto_nuovo'] ?? null;
unset($_SESSION['vt_segreto_nuovo']);
$adminTitle = 'Impostazioni del negozio';
require CMS_ADMIN . '/includes/admin-header.php';
echo vt_admin_stile();
$campo = fn(string $k, string $et, string $ph = '', string $tipo = 'text', int $max = 200) => '<div class="form-group"><label for="vt-' . $k . '">' . h($et) . '</label><input type="' . $tipo . '" id="vt-' . $k . '" name="' . $k . '" maxlength="' . $max . '" value="' . h((string)$s[$k]) . '" placeholder="' . h($ph) . '"></div>';
$spunta = fn(string $k, string $et) => '<label class="vt-a-spunta"><input type="checkbox" name="' . $k . '" value="1"' . (!empty($s[$k]) ? ' checked' : '') . '> ' . h($et) . '</label>';
?>
<?php if ($errori): ?><div class="flash flash-error" role="alert" id="vt-errori"><?= implode('<br>', array_map('h', $errori)) ?></div><?php endif; ?>
<form method="post" id="vt-impostazioni"><?= csrf_field() ?>
<div class="vt-a-griglia">
<div>
  <div class="form-card"><h3>Il negozio sul sito</h3>
    <?= $campo('nome_negozio', 'Nome del negozio (titolo della pagina)', 'Negozio', 'text', 80) ?>
    <div class="form-group"><label for="vt-percorso">Indirizzo</label><input type="text" id="vt-percorso" name="percorso" maxlength="40" value="<?= h((string)$s['percorso']) ?>"><p class="hint">Il negozio si apre da <b><?= h(rtrim(cms_url_sito(), '/')) ?>/<?= h((string)$s['percorso']) ?>/</b>. Mettilo nel menu da Editor &gt; Menu di navigazione.</p></div>
    <div class="form-group"><label for="vt-intro">Frase sotto il titolo</label><textarea id="vt-intro" name="intro" class="vt-a-corto" maxlength="1000"><?= h((string)$s['intro']) ?></textarea></div>
  </div>
  <div class="form-card" style="margin-top:1rem"><h3>Consegna</h3>
    <?= $spunta('spedizione', 'Spedizione con costo fisso') ?>
    <div class="vt-a-campi">
      <div class="form-group"><label for="vt-spedizione_costo">Costo della spedizione (€)</label><input type="text" id="vt-spedizione_costo" name="spedizione_costo" inputmode="decimal" value="<?= h(vt_cent_campo((int)$s['spedizione_cent'])) ?>"></div>
      <div class="form-group"><label for="vt-gratis_oltre">Gratis da (€, vuoto: mai)</label><input type="text" id="vt-gratis_oltre" name="gratis_oltre" inputmode="decimal" value="<?= (int)$s['gratis_oltre_cent'] ? h(vt_cent_campo((int)$s['gratis_oltre_cent'])) : '' ?>"></div>
    </div>
    <?= $campo('spedizione_testo', 'Frase sulla spedizione', 'Corriere in 2-4 giorni lavorativi', 'text', 300) ?>
    <?= $spunta('ritiro', 'Ritiro in negozio (gratis)') ?>
    <?= $campo('ritiro_testo', 'Frase sul ritiro', 'Via Roma 1, dal martedì al sabato', 'text', 300) ?>
  </div>
  <div class="form-card" style="margin-top:1rem" id="vt-dati-google"><h3>Spedizione e resi per Google</h3>
    <p class="hint" style="margin-top:0">Con la spunta, i dati per Google di ogni prodotto dicono quanto costa la spedizione in Italia, in quanti giorni arriva e come funzionano i resi. Google li mostra nei risultati accanto al prezzo.</p>
    <?= $spunta('dati_google', 'Metti spedizione e resi nei dati per Google') ?>
    <div class="vt-a-campi">
      <div class="form-group"><label for="vt-sgmin">Arriva in almeno (giorni lavorativi)</label><input type="number" id="vt-sgmin" name="spedizione_giorni_min" min="0" max="60" value="<?= (int)$s['spedizione_giorni_min'] ?>"></div>
      <div class="form-group"><label for="vt-sgmax">Arriva al massimo in (giorni lavorativi)</label><input type="number" id="vt-sgmax" name="spedizione_giorni_max" min="0" max="90" value="<?= (int)$s['spedizione_giorni_max'] ?>"></div>
      <div class="form-group"><label for="vt-resig">Giorni per rendere (0 = niente resi)</label><input type="number" id="vt-resig" name="resi_giorni" min="0" max="365" value="<?= (int)$s['resi_giorni'] ?>"></div>
      <div class="form-group"><label for="vt-resis">La spedizione del reso la paga</label><select id="vt-resis" name="resi_spese"><option value="cliente"<?= $s['resi_spese'] === 'cliente' ? ' selected' : '' ?>>il cliente</option><option value="negozio"<?= $s['resi_spese'] === 'negozio' ? ' selected' : '' ?>>il negozio (reso gratis)</option></select></div>
    </div>
  </div>
  <div class="form-card" style="margin-top:1rem"><h3>Pagamento</h3>
    <p class="hint" style="margin-top:0">Nessun pagamento passa dal sito: il cliente paga con il metodo scelto e tu segni l'ordine come «Pagato» quando vedi i soldi.</p>
    <?= $spunta('bonifico', 'Bonifico bancario (IBAN e causale con il numero d\'ordine)') ?>
    <div class="vt-a-campi"><?= $campo('iban', 'IBAN', 'IT60X0542811101000000123456', 'text', 40) ?><?= $campo('intestatario', 'Intestato a', 'Bottega Rossi di Anna Rossi', 'text', 120) ?><?= $campo('banca', 'Banca (facoltativa)', '', 'text', 120) ?></div>
    <?= $spunta('consegna_pag', 'Pagamento alla consegna o al ritiro') ?>
    <?= $spunta('link', 'Link di pagamento (PayPal.me o Stripe Payment Link)') ?>
    <?= $campo('link_url', 'Il tuo link di pagamento', 'https://paypal.me/tuonome', 'url', 300) ?>
    <p class="hint">Con <b>PayPal.me</b> l'importo dell'ordine si aggiunge da solo al link. Con un <b>Payment Link di Stripe</b> crea il link con «Lascia che il cliente scelga l'importo»: il numero d'ordine arriva a Stripe come riferimento.</p>
  </div>
  <div class="form-card" style="margin-top:1rem" id="vt-carta"><h3>Carta con Stripe Checkout</h3>
    <p class="hint" style="margin-top:0">Il cliente paga con la carta in una pagina di Stripe e l'ordine diventa «Pagato» da solo, senza controllare a mano. Un rimborso fatto da Stripe porta l'ordine ad «Annullato». Le chiavi restano cifrate e non si vedono più dopo il salvataggio.</p>
    <?= $spunta('carta', 'Carta di credito o debito (Stripe Checkout)') ?>
    <?php $skSalvata = (string)vt_impostazioni()['stripe_chiave'] !== ''; $whSalvato = (string)vt_impostazioni()['stripe_firma'] !== ''; ?>
    <div class="form-group"><label for="vt-stripe-chiave">Chiave segreta di Stripe</label><input type="password" id="vt-stripe-chiave" name="stripe_chiave" maxlength="250" autocomplete="new-password" value="" placeholder="<?= $skSalvata ? 'salvata: scrivi solo per cambiarla' : 'sk_live_...' ?>"><p class="hint">In Stripe: Sviluppatori, Chiavi API, Chiave segreta.<?= $skSalvata ? ' <b id="vt-sk-salvata">Chiave salvata.</b>' : '' ?></p></div>
    <div class="form-group"><label for="vt-stripe-firma">Segreto del webhook di Stripe</label><input type="password" id="vt-stripe-firma" name="stripe_firma" maxlength="250" autocomplete="new-password" value="" placeholder="<?= $whSalvato ? 'salvato: scrivi solo per cambiarlo' : 'whsec_...' ?>"><p class="hint">In Stripe: Sviluppatori, Webhook, Aggiungi endpoint con l'indirizzo qui sotto e gli eventi <b>checkout.session.completed</b>, <b>checkout.session.async_payment_succeeded</b> e <b>charge.refunded</b>; poi copia il «Segreto di firma».<?= $whSalvato ? ' <b id="vt-wh-salvato">Segreto salvato.</b>' : '' ?></p></div>
    <div class="form-group"><label for="vt-stripe-url">Indirizzo da dare a Stripe</label><input type="text" id="vt-stripe-url" readonly data-copia-se-stesso value="<?= h(vt_url_assoluto(vt_base() . 'stripe/')) ?>"></div>
    <?php if ($skSalvata || $whSalvato): ?><label class="vt-a-spunta"><input type="checkbox" name="stripe_togli" value="1"> Cancella le chiavi di Stripe salvate (spegne la carta)</label><?php endif; ?>
  </div>
  <div class="form-card" style="margin-top:1rem" id="vt-fattura"><h3>Fattura alle aziende</h3>
    <p class="hint" style="margin-top:0">Con la spunta, nel modulo d'ordine il cliente sceglie Privato o Azienda. L'azienda scrive ragione sociale, partita IVA, codice destinatario o PEC e sede: li trovi nell'ordine, nell'email e nell'esportazione, pronti per la fattura elettronica.</p>
    <?= $spunta('fattura', 'Chiedi Privato o Azienda, con i dati per la fattura') ?>
  </div>
  <div class="form-card" style="margin-top:1rem"><h3>Condizioni di vendita</h3>
    <div class="form-group"><label for="vt-condizioni">Testo (pagina <?= h(vt_base()) ?>condizioni/)</label><textarea id="vt-condizioni" name="condizioni" class="vt-a-medio" maxlength="20000"><?= h((string)$s['condizioni']) ?></textarea>
      <p class="hint">Chi ordina spunta di averle lette. Scrivi chi vende, prezzi, tempi di consegna, diritto di recesso di 14 giorni, resi e garanzia. Una riga vuota fra i paragrafi.</p></div>
  </div>
</div>
<aside>
  <div class="form-card"><h3>I dati dell'attività</h3>
    <?= $campo('attivita_nome', 'Nome o ragione sociale', 'Bottega Rossi', 'text', 120) ?>
    <?= $campo('attivita_indirizzo', 'Indirizzo', 'Via Roma 1, 40100 Bologna', 'text', 200) ?>
    <?= $campo('attivita_piva', 'Partita IVA', '01234567890', 'text', 30) ?>
    <?= $campo('attivita_telefono', 'Telefono', '', 'text', 40) ?>
    <?= $campo('attivita_email', 'Email dell\'attività', '', 'email', 190) ?>
    <p class="hint">Escono in fondo alle email degli ordini e alle condizioni di vendita.</p>
  </div>
  <div class="form-card" style="margin-top:1rem"><h3>Avvisi e IVA</h3>
    <?= $campo('email_avvisi', 'Gli ordini nuovi arrivano a', posta_notifica_email() ?: 'ordini@esempio.it', 'email', 190) ?>
    <p class="hint">Vuoto: all'email dell'attività, se no all'indirizzo degli avvisi del sito (Impostazioni &gt; Configurazione email).</p>
    <div class="form-group"><label for="vt-aliquota">IVA predefinita (%)</label><input type="text" id="vt-aliquota" name="aliquota" value="<?= h((string)$s['aliquota']) ?>"><p class="hint">I prezzi si scrivono IVA inclusa. Valuta: euro.</p></div>
    <button type="submit" class="btn btn-primary" id="vt-salva">Salva le impostazioni</button>
  </div>
</aside>
</div>
</form>
<?php // 3.6.0: webhook sugli ordini, fuori dal modulo delle impostazioni (ogni pulsante ha il suo modulo) ?>
<div class="form-card" style="margin-top:1.5rem;max-width:62rem" id="vt-webhook"><h3>Avvisa altri programmi (webhook sugli ordini)</h3>
  <p class="hint" style="margin-top:0">Quando un ordine cambia stato, il sito manda i dati dell'ordine (numero, cliente, fatturazione, righe con il codice prodotto, totali) agli indirizzi https che scrivi qui. Ogni invio è firmato con il segreto dell'indirizzo; se l'altro programma non risponde si riprova più tardi, da solo. Lo stesso evento rimandato porta lo stesso identificativo, così chi riceve non lo conta due volte.</p>
  <?php if ($segretoNuovo): ?><div class="flash flash-info" role="status" id="vt-segreto-nuovo"><p style="margin-top:0">Segreto per <b><?= h((string)$segretoNuovo['url']) ?></b>. Copialo adesso nel programma che riceve: dopo non si vede più.</p>
    <div class="form-group"><label for="vt-segreto">Segreto</label><input type="text" id="vt-segreto" readonly data-copia-se-stesso value="<?= h((string)$segretoNuovo['segreto']) ?>"></div></div><?php endif; ?>
  <?php $webhook = vt_webhook_tutti(); ?>
  <?php if (!$webhook): ?><div class="empty-state"><p>Nessun indirizzo. Aggiungine uno qui sotto: per esempio quello che ti dà il programma di fatturazione o il gestionale che deve sapere degli ordini pagati.</p></div><?php endif; ?>
  <?php foreach ($webhook as $w): ?>
    <div class="vt-a-webhook" data-webhook="<?= h($w['id']) ?>" style="border:1px solid var(--border);border-radius:var(--radius);padding:.8rem 1rem;margin:.8rem 0">
      <p style="margin-top:0;overflow-wrap:anywhere"><b><?= h($w['url']) ?></b><br><small style="color:var(--text-muted)">Aggiunto il <?= h(date('d/m/Y', strtotime($w['creato'] ?: 'now'))) ?></small></p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="webhook_eventi"><input type="hidden" name="webhook" value="<?= h($w['id']) ?>">
        <fieldset style="border:0;padding:0;margin:0"><legend class="sr-solo">Eventi da mandare</legend><?php foreach (VT_STATI as $k => $et): ?><label class="vt-a-spunta" style="display:inline-flex!important;margin-right:1rem"><input type="checkbox" name="eventi[]" value="<?= h($k) ?>"<?= in_array($k, $w['eventi'], true) ? ' checked' : '' ?>> <?= h($et) ?></label><?php endforeach; ?></fieldset>
        <button type="submit" class="btn btn-secondary btn-sm">Salva gli eventi</button></form>
      <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.6rem">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="webhook_prova"><input type="hidden" name="webhook" value="<?= h($w['id']) ?>"><button type="submit" class="btn btn-secondary btn-sm">Manda una prova</button></form>
        <form method="post" data-conferma="Creo un segreto nuovo? Quello di prima smette subito di valere: il programma che riceve va aggiornato." data-conferma-ok="Rigenera il segreto"><?= csrf_field() ?><input type="hidden" name="azione" value="webhook_rigenera"><input type="hidden" name="webhook" value="<?= h($w['id']) ?>"><button type="submit" class="btn btn-secondary btn-sm">Rigenera il segreto</button></form>
        <form method="post" data-conferma="Tolgo questo indirizzo? Non riceve più gli ordini." data-conferma-ok="Togli l'indirizzo" data-conferma-pericolo><?= csrf_field() ?><input type="hidden" name="azione" value="webhook_togli"><input type="hidden" name="webhook" value="<?= h($w['id']) ?>"><button type="submit" class="btn btn-danger btn-sm">Togli</button></form>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (count($webhook) < VT_WEBHOOK_MAX): ?>
  <form method="post" id="vt-webhook-nuovo"><?= csrf_field() ?><input type="hidden" name="azione" value="webhook_aggiungi">
    <div class="form-group"><label for="vt-webhook-url">Indirizzo nuovo (https)</label><input type="url" id="vt-webhook-url" name="url" maxlength="500" placeholder="https://programma.esempio.it/ordini" required></div>
    <fieldset style="border:0;padding:0;margin:0 0 .8rem"><legend style="font-weight:600;font-size:.88rem">Eventi da mandare</legend><?php foreach (VT_STATI as $k => $et): ?><label class="vt-a-spunta" style="display:inline-flex!important;margin-right:1rem"><input type="checkbox" name="eventi[]" value="<?= h($k) ?>"<?= in_array($k, ['pagato', 'annullato'], true) ? ' checked' : '' ?>> <?= h($et) ?></label><?php endforeach; ?></fieldset>
    <button type="submit" class="btn btn-primary">Aggiungi l'indirizzo</button>
  </form>
  <?php endif; ?>
  <p class="hint">Come verificare la firma: l'intestazione X-Plume-Firma è «sha256=» e l'HMAC SHA-256, con il segreto, di X-Plume-Tempo, un punto e il corpo. X-Plume-Id è uguale a ogni nuovo tentativo dello stesso evento.</p>
</div>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
