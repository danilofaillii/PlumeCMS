<?php
/**
 * CRM > Impostazioni (solo amministratore: non è fra le pagine del commerciale): le fasi delle trattative, le regole del
 * punteggio di interesse, cosa vede il commerciale, il promemoria del mattino. 2.50.0: la casella di posta collegata (IMAP) per
 * le risposte alle email 1:1, con "Prova la connessione" e "Leggi adesso".
 */
require_once __DIR__ . '/admin-comune.php';
require_once __DIR__ . '/email.php';
require_once __DIR__ . '/preventivi.php';
if (!crm_admin()) crm_non_trovato('Questa pagina');
$base = crm_url('impostazioni');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
    $ancora = '';
    try {
        switch ($azione) {
            case 'fase': crm_fase_salva(crm_intero($_POST['fase'] ?? 0), is_string($_POST['nome'] ?? null) ? $_POST['nome'] : '', is_string($_POST['tipo'] ?? null) ? $_POST['tipo'] : 'aperta'); flash('success', 'Fase salvata.'); $ancora = 'crm-fasi'; break;
            case 'su': case 'giu': crm_fase_sposta(crm_intero($_POST['fase'] ?? 0), $azione === 'su' ? -1 : 1); $ancora = 'crm-fasi'; break;
            case 'elimina_fase': crm_fase_elimina(crm_intero($_POST['fase'] ?? 0)); flash('success', 'Fase tolta.'); $ancora = 'crm-fasi'; break;
            case 'punteggio':
                $p = [];
                foreach (array_keys(CRM_PUNTEGGIO_PARTENZA) as $k) $p[$k] = crm_intero($_POST['p_' . $k] ?? 0);
                crm_imp_salva(['punteggio' => $p]);
                $n = crm_punteggio_ricalcola();
                flash('success', 'Regole salvate e punteggi ricalcolati (' . $n . ' cambiati).'); $ancora = 'crm-punteggio'; break;
            case 'ricalcola': $n = crm_punteggio_ricalcola(); flash('success', 'Punteggi ricalcolati: ' . $n . ' cambiati.'); $ancora = 'crm-punteggio'; break;
            case 'casella':
                crm_imap_salva($_POST);
                $c = crm_imap_cfg();
                if ($c['host'] !== '' && $c['utente'] !== '' && $c['password'] !== '') {
                    [$ok, $msg] = crm_imap_prova();
                    flash($ok ? 'success' : 'error', ($ok ? 'Casella salvata. ' : 'Casella salvata, ma la prova non riesce: ') . $msg . (!$c['acceso'] && $ok ? ' Per leggerla davvero spunta "Leggi le risposte da questa casella".' : ''));
                } else flash('success', 'Casella salvata. Per collegarla servono server, utente e password.');
                $ancora = 'crm-casella'; break;
            case 'casella_prova': if (!crm_sbloccato('vendite')) throw new InvalidArgumentException(crm_vendite_messaggio()); [$ok, $msg] = crm_imap_prova(); flash($ok ? 'success' : 'error', $msg); $ancora = 'crm-casella'; break;
            case 'casella_leggi': $r = crm_imap_giro(); flash(str_contains($r, 'ERRORE') ? 'error' : 'success', ucfirst($r) . '.'); $ancora = 'crm-casella'; break;
            case 'casella_togli': save_setting('crm_imap', ''); flash('success', 'Casella scollegata: il CRM non la legge più. Le email già arrivate restano nelle schede.'); $ancora = 'crm-casella'; break;
            // 2.52.0: "Chi è sul sito adesso" e le pagine importanti; le Statistiche accese da qui; i dati dei preventivi.
            case 'sito':
                $acceso = !empty($_POST['riconosci']);
                if ($acceso && !crm_sbloccato('vendite')) throw new InvalidArgumentException(crm_vendite_messaggio()); // 2.69.0
                crm_imp_salva(['riconosci' => $acceso]);
                [$n, $scartate] = crm_pagine_salva($_POST['pagine'] ?? '');
                flash($scartate ? 'error' : 'success', 'Salvato: "Chi è sul sito adesso" ' . ($acceso ? 'acceso' : 'spento') . ', ' . ($n === 1 ? '1 pagina importante' : $n . ' pagine importanti') . '.' . ($scartate ? ' Non sono indirizzi di questo sito, e non li ho tenuti: ' . implode(', ', array_slice($scartate, 0, 5)) . '.' : '') . ($acceso && !crm_statistiche_accese() ? ' Accendi anche le Statistiche, qui sotto: senza, non si riconosce nessuno.' : ''));
                $ancora = 'crm-sito'; break;
            case 'statistiche_accendi':
                require_once cms_radice() . '/includes/addon.php';
                addon_attiva('statistiche', true);
                flash('success', 'Statistiche delle visite accese.');
                $ancora = 'crm-sito'; break;
            case 'preventivi':
                $em = [];
                foreach (['nome' => 190, 'indirizzo' => 255, 'piva' => 30, 'email' => 190, 'telefono' => 40] as $k => $max) $em[$k] = crm_pulito($_POST['em_' . $k] ?? '', $max);
                if ($em['email'] !== '' && !filter_var($em['email'], FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('l\'email di chi emette non è valida (per esempio: info@studiorossi.it).');
                $logo = trim(is_string($_POST['em_logo'] ?? null) ? $_POST['em_logo'] : '');
                if ($logo !== '' && (!preg_match('~^(/|https?://)[^\s"<>]{1,500}$~', $logo) || str_starts_with($logo, '//'))) throw new InvalidArgumentException('il logo va scelto dai Media (un indirizzo che comincia con / o https://).');
                $em['logo'] = $logo;
                $val = crm_intero($_POST['validita'] ?? 30);
                if ($val < 1 || $val > 365) throw new InvalidArgumentException('la validità va da 1 a 365 giorni.');
                crm_imp_salva(['emittente' => $em, 'condizioni' => crm_pulito($_POST['condizioni'] ?? '', 5000), 'validita' => $val]);
                flash('success', 'Dati dei preventivi salvati. Valgono per i preventivi che mandi da adesso: quelli già mandati restano come sono.');
                $ancora = 'crm-preventivi'; break;
            // 2.54.0: l'area dei commerciali fuori dal pannello (/crm/).
            case 'area':
                // 2.55.0: l'aspetto di partenza dell'area, per chi non ne ha scelto uno suo in "Il mio accesso".
                if (isset($_POST['aspetto']) && !in_array($_POST['aspetto'], CRM_AREA_ASPETTI_ID, true)) throw new InvalidArgumentException('scegli uno dei cinque aspetti.');
                crm_imp_salva(['area' => !empty($_POST['area'])] + (isset($_POST['aspetto']) ? ['aspetto' => (string)$_POST['aspetto']] : []));
                flash('success', !empty($_POST['area']) ? 'Area dei commerciali accesa: i commerciali lavorano da ' . crm_area_indirizzo_pannello() . ' e non entrano più nel pannello.' : 'Area dei commerciali spenta: i commerciali lavorano nel pannello come prima.'); $ancora = 'crm-area'; break;
            case 'accessi': crm_imp_salva(['non_assegnati' => !empty($_POST['non_assegnati']), 'promemoria' => !empty($_POST['promemoria'])]); flash('success', 'Impostazioni salvate.'); $ancora = 'crm-accessi'; break;
            default: throw new InvalidArgumentException('azione sconosciuta.');
        }
        sicurezza_log('impostazioni', (string)($_SESSION['admin_username'] ?? ''), crm_uid(), 'CRM: ' . $azione);
    } catch (InvalidArgumentException $e) { flash('error', 'Non fatto: ' . $e->getMessage()); }
    crm_torna($base, $ancora);
}

$cfg = crm_imp();
$fasi = crm_fasi();
$uso = db()->query('SELECT fase_id, COUNT(*) FROM ' . tbl('crm_trattative') . ' GROUP BY fase_id')->fetchAll(PDO::FETCH_KEY_PAIR);
$commerciali = (int)db()->query('SELECT COUNT(*) FROM ' . tbl('users') . " WHERE role = 'commerciale'")->fetchColumn();
$adminTitle = 'CRM, impostazioni';
require CMS_ADMIN . '/includes/admin-header.php';
crm_testa('impostazioni');
$etP = ['apertura' => 'Ogni apertura di un\'email', 'clic' => 'Ogni clic in un\'email', 'form' => 'Ogni form compilato', 'test' => 'Ogni test compilato', 'sito' => 'Ogni prenotazione, iscrizione a un evento o ordine', 'pagina' => 'Ogni visita a una pagina importante'];
?>
<section class="form-card" id="crm-accessi"><h3>Chi vede cosa</h3>
  <p>Commerciali: <b><?= $commerciali ?></b>. Un commerciale si crea in <a href="utenti.php">Utenti</a> con il ruolo "Commerciale": vede solo il CRM, con i suoi contatti, aziende, trattative e attività; non vede newsletter, impostazioni e utenti.</p>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="azione" value="accessi">
    <label class="crm-spunta"><input type="checkbox" name="non_assegnati" value="1"<?= $cfg['non_assegnati'] ? ' checked' : '' ?>> I commerciali vedono anche i contatti, le aziende, le trattative e le attività senza commerciale (e possono prenderli in carico)</label>
    <label class="crm-spunta"><input type="checkbox" name="promemoria" value="1"<?= $cfg['promemoria'] ? ' checked' : '' ?>> Ogni mattina, un'email a chi ha attività di oggi o scadute</label>
    <p class="hint">L'email parte con il cron di ogni giorno (Impostazioni, Log cron), una volta sola al giorno per persona.</p>
    <button type="submit" class="btn btn-primary btn-sm">Salva</button>
  </form>
</section>

<?php $areaInd = crm_area_indirizzo_pannello(); if (!function_exists('sicurezza_qr_svg')) require_once cms_radice() . '/includes/sicurezza-qr.php'; ?>
<section class="form-card" id="crm-area"><h3>Area dei commerciali fuori dal pannello</h3>
  <?php if (!crm_sbloccato('squadra')) echo limiti_sblocca('squadra', ['dentro' => true, 'id' => 'crm-area-chiusa', 'titolo' => 'L\'area dei commerciali si sblocca con «Squadra commerciale»', 'testo' => 'Puoi accenderla e prepararla: finché il blocco non è attivo, a /crm/ i commerciali trovano una pagina gentile che li manda al pannello, dove lavorano come sempre.']); // 2.69.0 ?>
  <p>I commerciali gestiscono le loro attività, i contatti, le trattative e i preventivi da un'area loro, all'indirizzo qui sotto: pensata per il telefono, si installa sulla schermata Home come un'app. Entrano con lo stesso nome utente e la stessa password del sito (e il secondo fattore, se ce l'hanno). Con l'area accesa un commerciale che apre il pannello viene portato lì.</p>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="azione" value="area">
    <label class="crm-spunta"><input type="checkbox" name="area" value="1"<?= $cfg['area'] ? ' checked' : '' ?>> Area dei commerciali fuori dal pannello</label>
    <p class="hint">Spenta, l'indirizzo non risponde e i commerciali lavorano nel pannello come prima. L'amministratore usa il CRM nel pannello in tutti e due i casi, e può entrare anche nell'area.</p>
    <div class="form-group"><label for="crm-area-aspetto">L'aspetto di partenza dell'area</label>
      <select id="crm-area-aspetto" name="aspetto" aria-describedby="crm-area-aspetto-aiuto"><?php foreach (CRM_AREA_ASPETTI_NOMI as $k => $n): ?><option value="<?= h($k) ?>"<?= $cfg['aspetto'] === $k ? ' selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select>
      <p class="hint" id="crm-area-aspetto-aiuto">Lo vede chi non ne ha scelto uno suo: ogni commerciale cambia il suo nell'area, in "Il mio accesso". Di partenza è Agenda a contrasto.</p></div>
    <button type="submit" class="btn btn-primary btn-sm">Salva</button>
  </form>
  <?php if ($cfg['area']): ?>
  <div class="crm-area-dati">
    <div class="form-group"><label for="crm-area-link">L'indirizzo da dare ai commerciali</label><input type="text" id="crm-area-link" readonly value="<?= h($areaInd) ?>" class="crm-link-campo"></div>
    <p><button type="button" class="btn btn-secondary btn-sm" data-crm-copia="crm-area-link">Copia l'indirizzo</button> <a class="btn btn-secondary btn-sm" href="<?= h($areaInd) ?>" target="_blank" rel="noopener" id="crm-area-apri">Apri l'area</a></p>
    <figure class="crm-area-qr"><?= sicurezza_qr_svg($areaInd, 4, 4) ?><figcaption class="hint">Il commerciale inquadra il codice con la fotocamera del telefono e apre l'area. Lì trova come metterla sulla schermata Home.</figcaption></figure>
  </div>
  <?php endif; ?>
</section>

<?php $stAccese = crm_statistiche_accese(); ?>
<section class="form-card" id="crm-sito"><h3>Chi è sul sito adesso</h3>
  <?php $vendChiusa = !crm_sbloccato('vendite'); if ($vendChiusa) echo limiti_sblocca('vendite', ['dentro' => true, 'id' => 'crm-sito-chiuso', 'titolo' => '"Sul sito adesso" si sblocca con «Vendite»']); // 2.69.0 ?>
  <?= $vendChiusa ? '<div class="pn-sblocca-anteprima" inert aria-hidden="true">' : '' ?>
  <p>Quando un contatto clicca un link di una campagna o di un'automazione della newsletter, il sito può riconoscerlo sulle pagine che legge dopo: in <b>Oggi</b> vedi chi dei tuoi contatti è sul sito, nella scheda del contatto le <b>Pagine visitate</b>. Le email scritte dalla scheda di un contatto non riconoscono nessuno (non hanno link tracciati).</p>
  <ul class="crm-lista-semplice">
    <li>Si riconosce solo chi è <b>iscritto alla newsletter</b> e ha il <b>consenso al tracciamento</b> (l'attributo "Consenso al tracciamento" del contatto: di partenza è sì, e il contatto lo toglie dal centro preferenze). Chi si disiscrive o toglie il consenso smette subito di essere riconosciuto.</li>
    <li>Il sito salva nel browser un cookie con un codice firmato, mai l'email. Chi rifiuta dal banner dei cookie del sito non viene riconosciuto. Nessun dato va a terzi.</li>
    <li><b>Prima di accenderlo aggiorna l'informativa privacy</b>: il paragrafo pronto è in Statistiche, Impostazioni e privacy, e compare quando questa funzione è accesa.</li>
  </ul>
  <?php if (!$stAccese): ?>
  <p class="crm-avviso" role="status">Le visite le registra l'addon <b>Statistiche delle visite</b>, che adesso è spento: senza, questa funzione non c'è.</p>
  <form method="post" class="crm-in-linea"><?= csrf_field() ?><button class="btn btn-secondary btn-sm" name="azione" value="statistiche_accendi">Accendi le Statistiche</button></form>
  <?php else: ?><p class="crm-stato-consenso crm-si" role="status"><span aria-hidden="true">&#10003;</span> Le Statistiche delle visite sono accese.</p><?php endif; ?>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="azione" value="sito">
    <label class="crm-spunta"><input type="checkbox" name="riconosci" value="1"<?= $cfg['riconosci'] ? ' checked' : '' ?>> Riconosci sul sito i contatti che cliccano le email della newsletter</label>
    <p class="hint">Spento di partenza: non riconosce nessuno finché non lo accendi.</p>
    <div class="form-group crm-largo"><label for="crm-pagine">Pagine importanti (una per riga)</label><textarea id="crm-pagine" name="pagine" rows="5" maxlength="10000" placeholder="per esempio: /prezzi/" data-link-sito="riga" aria-describedby="crm-pagine-a"><?= h(implode("\n", array_column($cfg['pagine'], 'url'))) ?></textarea>
      <p class="hint" id="crm-pagine-a">Quando un contatto riconosciuto ne visita una, nasce un'attività per il suo commerciale (una sola per contatto e pagina in 24 ore), il suo punteggio cresce e parte l'innesco delle automazioni "CRM: visita una pagina importante del sito". Al massimo <?= CRM_PAGINE_MAX ?> pagine.</p></div>
    <button type="submit" class="btn btn-primary btn-sm">Salva</button>
  </form>
  <?= $vendChiusa ? '</div>' : '' ?>
</section>

<?php $em = crm_emittente(); $emImp = $cfg['emittente']; ?>
<section class="form-card" id="crm-preventivi"><h3>I preventivi</h3>
  <?php if ($vendChiusa) echo limiti_sblocca('vendite', ['dentro' => true, 'id' => 'crm-prev-chiuso', 'titolo' => 'I preventivi online si sbloccano con «Vendite»', 'testo' => 'Puoi preparare qui i dati di chi emette i preventivi; per mandarli al cliente, che li accetta online, serve il blocco. I preventivi già mandati restano accettabili.']); // 2.69.0 ?>
  <?php if ($em['fonte'] === 'vetrina'): ?><p class="crm-stato-consenso crm-si" role="status"><span aria-hidden="true">&#10003;</span> I dati di chi emette i preventivi vengono dalla Vetrina (Impostazioni del negozio): <b><?= h($em['nome']) ?></b><?= $em['piva'] !== '' ? ', P. IVA ' . h($em['piva']) : '' ?>. I campi qui sotto valgono solo se la Vetrina è spenta o non ha il nome dell'attività.</p>
  <?php else: ?><p class="hint">Il nome, l'indirizzo e la partita IVA in testa ai preventivi. Con l'addon Vetrina acceso e il nome dell'attività scritto nelle Impostazioni del negozio, valgono quelli del negozio.</p><?php endif; ?>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="azione" value="preventivi">
    <div class="crm-campi">
      <div class="form-group"><label for="crm-em-nome">Ragione sociale</label><input type="text" id="crm-em-nome" name="em_nome" maxlength="190" value="<?= h($emImp['nome']) ?>" placeholder="per esempio: Studio Rossi srl"></div>
      <div class="form-group"><label for="crm-em-piva">Partita IVA</label><input type="text" id="crm-em-piva" name="em_piva" maxlength="30" value="<?= h($emImp['piva']) ?>" placeholder="per esempio: 01234567890"></div>
      <div class="form-group crm-largo"><label for="crm-em-ind">Indirizzo</label><input type="text" id="crm-em-ind" name="em_indirizzo" maxlength="255" value="<?= h($emImp['indirizzo']) ?>" placeholder="per esempio: Via Roma 12, 40121 Bologna"></div>
      <div class="form-group"><label for="crm-em-email">Email</label><input type="email" id="crm-em-email" name="em_email" maxlength="190" value="<?= h($emImp['email']) ?>" placeholder="per esempio: info@studiorossi.it"></div>
      <div class="form-group"><label for="crm-em-tel">Telefono</label><input type="text" id="crm-em-tel" name="em_telefono" maxlength="40" value="<?= h($emImp['telefono']) ?>" placeholder="per esempio: 051 123456"></div>
      <div class="form-group crm-largo"><label for="crm-em-logo">Logo (facoltativo)</label><input type="text" id="crm-em-logo" name="em_logo" maxlength="500" value="<?= h($emImp['logo']) ?>" placeholder="vuoto: il logo del sito" data-immagine></div>
      <div class="form-group"><label for="crm-pv-giorni">Validità di partenza (giorni)</label><input type="number" id="crm-pv-giorni" name="validita" min="1" max="365" value="<?= (int)$cfg['validita'] ?>"></div>
      <div class="form-group crm-largo"><label for="crm-pv-condizioni">Condizioni di partenza</label><textarea id="crm-pv-condizioni" name="condizioni" rows="4" maxlength="5000"><?= h(crm_vedi($cfg['condizioni'])) ?></textarea><p class="hint">Entrano in ogni preventivo nuovo; nel singolo preventivo si possono cambiare prima di mandarlo.</p></div>
    </div>
    <p class="hint">I numeri dei preventivi sono progressivi per anno (per esempio 2026-0001) e si danno quando il preventivo parte: una bozza cancellata non lascia buchi. Una revisione tiene il numero con la barra (2026-0001/2).</p>
    <button type="submit" class="btn btn-primary btn-sm">Salva i dati dei preventivi</button>
  </form>
</section>

<?php $cas = crm_imap_cfg(); ?>
<section class="form-card" id="crm-casella"><h3>La casella di posta per le risposte</h3>
  <?php if ($vendChiusa) echo limiti_sblocca('vendite', ['dentro' => true, 'id' => 'crm-casella-chiusa', 'titolo' => 'La casella collegata si sblocca con «Vendite»', 'testo' => 'Senza il blocco il CRM non legge la casella: le risposte arrivano comunque nella tua posta di sempre, e quelle già lette restano nelle schede.']); // 2.69.0 ?>
  <?= $vendChiusa ? '<div class="pn-sblocca-anteprima" inert aria-hidden="true">' : '' ?>
  <p>Quando un commerciale manda un'email dalla scheda di un contatto, la risposta arriva nella casella di posta del mittente. Collega qui quella casella: il CRM la legge da solo (ogni pochi minuti, con il cron del sito) e mette le risposte nella scheda del contatto, da leggere. La legge <b>in sola lettura</b>: non cancella, non sposta e non segna niente.</p>
  <?php if ($cas['ultimo_giro'] !== ''): ?><p class="crm-stato-consenso <?= $cas['esito'] === 'ok' ? 'crm-si' : 'crm-no' ?>" role="status"><span aria-hidden="true"><?= $cas['esito'] === 'ok' ? '&#10003;' : '&#10007;' ?></span> Ultima lettura: <?= h(date('d/m/Y H:i', strtotime($cas['ultimo_giro']))) ?>, <?= $cas['esito'] === 'ok' ? 'riuscita' : 'non riuscita: ' . h($cas['errore']) ?>. Risposte trovate finora: <?= (int)$cas['trovate'] ?>.</p><?php endif; ?>
  <form method="post" class="crm-modulo" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="azione" value="casella">
    <div class="crm-campi">
      <div class="form-group"><label for="crm-im-host">Server della posta in arrivo (IMAP)</label><input type="text" id="crm-im-host" name="host" maxlength="190" value="<?= h($cas['host']) ?>" placeholder="per esempio: mail.esempio.it"></div>
      <div class="form-group"><label for="crm-im-porta">Porta</label><input type="number" id="crm-im-porta" name="porta" min="1" max="65535" value="<?= (int)$cas['porta'] ?>"></div>
      <div class="form-group"><label for="crm-im-sic">Sicurezza</label><select id="crm-im-sic" name="sicurezza"><?php foreach (CRM_IMAP_SICUREZZE as $k => $v): ?><option value="<?= h($k) ?>"<?= $cas['sicurezza'] === $k ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label for="crm-im-ut">Utente</label><input type="text" id="crm-im-ut" name="utente" maxlength="190" value="<?= h($cas['utente']) ?>" placeholder="di solito l'indirizzo email intero" autocomplete="off"></div>
      <div class="form-group"><label for="crm-im-pw">Password</label><input type="password" id="crm-im-pw" name="password" maxlength="500" value="" autocomplete="new-password" aria-describedby="crm-im-pw-a" placeholder="<?= $cas['password'] !== '' ? 'salvata: lascia vuoto per non cambiarla' : '' ?>"><p class="hint" id="crm-im-pw-a">Si salva cifrata: nessuno la rilegge in chiaro, nemmeno dal pannello.</p></div>
      <div class="form-group"><label for="crm-im-cart">Cartella</label><input type="text" id="crm-im-cart" name="cartella" maxlength="100" value="<?= h($cas['cartella']) ?>" placeholder="INBOX"></div>
      <div class="form-group crm-largo"><label for="crm-im-ind">Indirizzo per le risposte (facoltativo)</label><input type="email" id="crm-im-ind" name="indirizzo" maxlength="190" value="<?= h($cas['indirizzo']) ?>" placeholder="per esempio: commerciale@esempio.it" aria-describedby="crm-im-ind-a"><p class="hint" id="crm-im-ind-a">L'indirizzo di questa casella, se è diverso dal mittente delle email: va nel "Rispondi a" delle email del CRM, così le risposte arrivano qui.</p></div>
    </div>
    <label class="crm-spunta"><input type="checkbox" name="acceso" value="1"<?= $cas['acceso'] ? ' checked' : '' ?>> Leggi le risposte da questa casella</label>
    <p class="hint">Dove trovo questi dati: su cPanel in Account email, Connetti dispositivi (server della posta in arrivo, porta 993, SSL/TLS). Al primo collegamento il CRM legge i messaggi degli ultimi <?= CRM_IMAP_PRIMI_GIORNI ?> giorni, poi solo quelli nuovi.</p>
    <button type="submit" class="btn btn-primary btn-sm">Salva e prova la casella</button>
  </form>
  <?php if ($cas['host'] !== ''): ?><form method="post" class="crm-riga-form"><?= csrf_field() ?>
    <button class="btn btn-secondary btn-sm" name="azione" value="casella_prova">Prova la connessione</button>
    <?php if ($cas['acceso']): ?><button class="btn btn-secondary btn-sm" name="azione" value="casella_leggi">Leggi adesso</button><?php endif; ?>
    <button class="btn btn-danger btn-sm" name="azione" value="casella_togli" data-conferma="Scollegare la casella? Il CRM smette di leggere le risposte; quelle già arrivate restano." data-conferma-ok="Scollega la casella" data-conferma-pericolo>Scollega la casella</button>
  </form><?php endif; ?>
  <?= $vendChiusa ? '</div>' : '' ?>
</section>

<section class="form-card" id="crm-fasi"><h3>Le fasi delle trattative</h3>
  <p class="hint">Le colonne della vista Trattative, in quest'ordine. "Vinta" e "Persa" chiudono la trattativa; passare a una fase "Persa" chiede il motivo.</p>
  <ol class="crm-fasi">
  <?php foreach ($fasi as $k => $f): ?>
    <li><form method="post" class="crm-riga-form"><?= csrf_field() ?><input type="hidden" name="fase" value="<?= $k ?>">
      <label class="sr-solo" for="crm-fn-<?= $k ?>">Nome della fase</label><input type="text" id="crm-fn-<?= $k ?>" name="nome" maxlength="60" value="<?= h(crm_vedi($f['nome'])) ?>">
      <label class="sr-solo" for="crm-ft-<?= $k ?>">Che fase è</label><select id="crm-ft-<?= $k ?>" name="tipo"><?php foreach (CRM_FASI_TIPI as $tk => $tn): ?><option value="<?= $tk ?>"<?= $f['tipo'] === $tk ? ' selected' : '' ?>><?= h($tn) ?></option><?php endforeach; ?></select>
      <button class="btn btn-secondary btn-sm" name="azione" value="fase">Salva</button>
      <button class="btn btn-secondary btn-sm" name="azione" value="su" aria-label="Sposta su la fase <?= h(crm_vedi($f['nome'])) ?>">Su</button>
      <button class="btn btn-secondary btn-sm" name="azione" value="giu" aria-label="Sposta giù la fase <?= h(crm_vedi($f['nome'])) ?>">Giù</button>
      <?php if (empty($uso[$k])): ?><button class="btn btn-danger btn-sm" name="azione" value="elimina_fase" data-conferma="Togliere la fase «<?= h(crm_vedi($f['nome'])) ?>»?" data-conferma-ok="Togli la fase" data-conferma-pericolo>Togli</button><?php else: ?><span class="crm-muto"><?= (int)$uso[$k] ?> trattative</span><?php endif; ?>
    </form></li>
  <?php endforeach; ?>
  </ol>
  <form method="post" class="crm-riga-form"><?= csrf_field() ?><input type="hidden" name="fase" value="0"><label for="crm-fnuova">Fase nuova</label><input type="text" id="crm-fnuova" name="nome" maxlength="60" placeholder="per esempio: Demo fatta"><select name="tipo" aria-label="Che fase è"><?php foreach (CRM_FASI_TIPI as $tk => $tn): ?><option value="<?= $tk ?>"><?= h($tn) ?></option><?php endforeach; ?></select><button class="btn btn-primary btn-sm" name="azione" value="fase">Aggiungi la fase</button></form>
</section>

<section class="form-card" id="crm-punteggio"><h3>Il punteggio di interesse</h3>
  <p class="hint">Quanto una persona si sta interessando: si sommano i punti delle sue azioni dell'ultimo anno, e ogni azione vale la metà dopo il numero di giorni scritto sotto (così conta di più quello che ha fatto di recente). Le visite anonime delle Statistiche non entrano; entrano le visite alle pagine importanti dei contatti riconosciuti (vedi "Chi è sul sito adesso").</p>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="azione" value="punteggio">
    <div class="crm-campi">
    <?php foreach ($etP as $k => $et): ?><div class="form-group"><label for="crm-p-<?= $k ?>"><?= h($et) ?>: punti</label><input type="number" id="crm-p-<?= $k ?>" name="p_<?= $k ?>" min="0" max="1000" value="<?= (int)$cfg['punteggio'][$k] ?>"></div><?php endforeach; ?>
    <div class="form-group"><label for="crm-p-dimezza">Un'azione vale la metà dopo (giorni)</label><input type="number" id="crm-p-dimezza" name="p_dimezza" min="1" max="3650" value="<?= (int)$cfg['punteggio']['dimezza'] ?>"></div>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Salva le regole e ricalcola</button>
  </form>
  <form method="post" class="crm-in-linea"><?= csrf_field() ?><button class="btn btn-secondary btn-sm" name="azione" value="ricalcola">Ricalcola adesso</button></form>
  <p class="hint">Il punteggio si ricalcola da solo ogni giorno e quando apri una scheda. Nelle automazioni c'è l'innesco "CRM: supera un punteggio di interesse", e nei segmenti il campo "Punteggio di interesse".</p>
</section>
<?php crm_script(); require CMS_ADMIN . '/includes/admin-footer.php';
