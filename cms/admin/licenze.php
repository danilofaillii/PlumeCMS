<?php
/**
 * Impostazioni > Licenze (2.68.0): la licenza di questo sito (stato, blocchi, scadenza), "Acquista o rinnova" sul sito ufficiale
 * con il dominio già scritto, "Incolla una licenza" per chi l'ha ricevuta a mano, "Controlla adesso". Motore in includes/licenze.php
 * (manuale tecnico, capitolo 68). Solo per l'amministratore; ogni POST con il token CSRF.
 * 2.71.0 (capitolo 71): "Chiedi una prova" (link come "Acquista o rinnova", verso /licenze/prova/ con dominio e blocco), licenza di
 * prova ("Licenza di prova fino al ...") e licenza omaggio ("Licenza omaggio", senza data se senza scadenza).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/licenze.php';
require_admin();

$adminTitle = 'Licenze';
$errLicenza = '';

// "Acquista o rinnova" è un link (scheda nuova), non un form: la CSP del pannello (form-action 'self') bloccherebbe il rimando di un
// form verso il sito ufficiale. Con il token della sessione, da qui in poi e per 30 giorni il giro quotidiano chiede al sito
// ufficiale se la licenza è arrivata (licenze_attesa); senza token il link porta lo stesso alla pagina d'acquisto, senza segnare niente.
if (isset($_GET['acquista'])) {
    if (is_string($_GET['acquista']) && hash_equals(csrf_token(), $_GET['acquista'])) save_setting('licenze_attesa', (string)time());
    header('Cache-Control: no-store');
    header('Location: ' . licenze_url_acquisto(), true, 303);
    exit;
}

// 2.71.0: "Chiedi una prova", come "Acquista o rinnova": con il token il giro chiede la licenza per 30 giorni.
if (isset($_GET['prova'])) {
    if (is_string($_GET['prova']) && hash_equals(csrf_token(), $_GET['prova'])) save_setting('licenze_attesa', (string)time());
    header('Cache-Control: no-store');
    header('Location: ' . licenze_url_prova(is_string($_GET['blocco'] ?? null) ? $_GET['blocco'] : ''), true, 303);
    exit;
}
// Il blocco da sbloccare, se si arriva da un pulsante "Sblocca" (includes/limiti.php).
$bloccoChiesto = is_string($_GET['blocco'] ?? null) && in_array($_GET['blocco'], LICENZE_BLOCCHI, true) ? $_GET['blocco'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    @set_time_limit(60);
    if ($azione === 'controlla') {
        $t = licenze_chiedi('pannello');
        $u = licenze_ultimo_controllo();
        flash(($u['esito'] ?? '') === 'ok' ? 'success' : 'error', ucfirst($t) . (str_ends_with($t, '.') ? '' : '.'));
        header('Location: licenze.php'); exit;
    } elseif ($azione === 'incolla') {
        try {
            flash('success', licenze_salva((string)($_POST['licenza'] ?? ''), 'incollata nel pannello'));
            header('Location: licenze.php'); exit;
        } catch (RuntimeException $e) {
            $errLicenza = $e->getMessage();
        }
    }
}

$s = licenze_stato(true);
$u = licenze_ultimo_controllo();
$modificato = licenze_codice_modificato();
$quando = fn($t) => $t ? date('d/m/Y \a\l\l\e H:i', (int)$t) : '';
$classe = !empty($s['prova_tutta']) && $s['stato'] === 'attiva' ? 'neutro' : (['attiva' => 'ok', 'tolleranza' => 'attenzione', 'scaduta' => 'ko', 'revocata' => 'ko'][$s['stato']] ?? 'neutro');
$segno = ['ok' => '&#10003;', 'attenzione' => '!', 'ko' => '&#10007;', 'neutro' => 'i'][$classe];
$blocchiLic = (array)($s['blocchi_licenza'] ?? []);

require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.lc-largo{max-width:780px}
.lc-stato{margin:.2rem 0 1rem;padding:0;list-style:none;font-size:.92rem;line-height:1.75}
.lc-stato b{display:inline-block;min-width:11rem}
.lc-azioni{display:flex;gap:.6rem;flex-wrap:wrap;align-items:center;margin-top:.8rem}
.lc-azioni form{margin:0}
.lc-nota{font-size:.85rem;color:var(--text-muted);line-height:1.5;margin:.5rem 0 0}
.lc-esito{display:inline-flex;align-items:center;gap:.35rem;padding:.1rem .6rem;border-radius:999px;font-size:.85rem;font-weight:600;border:1px solid}
.lc-esito .lc-segno{font-weight:700}
.lc-esito.ok{background:var(--sage-light);color:var(--successo-testo);border-color:var(--successo-bordo)}
.lc-esito.attenzione{background:var(--mustard-light);color:var(--attenzione-testo);border-color:var(--attenzione-bordo)}
.lc-esito.ko{background:var(--errore-chiaro);color:var(--errore-testo);border-color:var(--errore-bordo)}
.lc-esito.neutro{background:var(--info-chiaro);color:var(--info-testo);border-color:var(--info-bordo)}
.lc-blocchi{margin:.2rem 0 .6rem 1.2rem;font-size:.92rem;line-height:1.6}
.lc-avviso{padding:.7rem .9rem;border-radius:8px;border:1px solid var(--attenzione-bordo);background:var(--mustard-light);color:var(--attenzione-testo);font-size:.9rem;line-height:1.5;margin:.6rem 0}
.lc-avviso.ko{border-color:var(--errore-bordo);background:var(--errore-chiaro);color:var(--errore-testo)}
.lc-testo{width:100%;font-family:var(--font-codice,monospace);font-size:.82rem}
</style>
<div class="lc-largo">

<div class="form-card" id="lc-stato">
  <h3>La licenza di questo sito</h3>
  <?php if (!licenze_sodium()): ?>
  <p class="lc-avviso ko" role="alert">Su questo server manca l'estensione PHP <strong>sodium</strong>, che serve a controllare le licenze: finché manca plumeCMS funziona gratis, senza blocchi in più. Chiedi al tuo hosting di accenderla (in cPanel: "Seleziona versione PHP", scheda Estensioni). Lo trovi anche in <a href="controlla-server.php">Controlla il server</a>.</p>
  <?php endif; ?>
  <ul class="lc-stato">
    <li><b>Stato</b> <span class="lc-esito <?= $classe ?>" id="lc-stato-valore"><span class="lc-segno" aria-hidden="true"><?= $segno ?></span><?= h(licenze_stato_testo($s)) ?></span></li>
    <li><b>Sito</b> <?= h($s['dominio']) ?></li>
    <?php if ($s['id'] !== ''): ?>
    <li><b>Codice della licenza</b> <?= h($s['id']) ?></li>
    <?php if (!empty($s['omaggio'])): ?>
    <li id="lc-omaggio"><b>Licenza omaggio</b> <?= !empty($s['senza_scadenza']) ? 'senza scadenza, regalata dal sito ufficiale di plumeCMS' : 'fino al ' . h(licenze_data($s['scade'])) . ', regalata dal sito ufficiale di plumeCMS' ?></li>
    <?php elseif (!empty($s['prova_tutta'])): ?>
    <li id="lc-prova"><b>Licenza di prova</b> fino al <?= h(licenze_data($s['scade'])) ?>: poi i blocchi si fermano da soli, senza cancellare niente</li>
    <?php else: ?>
    <li><b>Scadenza</b> <?= h(licenze_data($s['scade'])) ?><?= $s['stato'] === 'attiva' ? ' (si rinnova da sola se il rinnovo è acceso sul sito ufficiale)' : '' ?></li>
    <?php if (!empty($s['prova'])): ?><li id="lc-prova"><b>In prova</b> <?= h(implode(', ', array_map(fn($b) => LICENZE_NOMI[$b] ?? $b, (array)($s['prova_blocchi'] ?? [])))) ?> fino al <?= h(licenze_data($s['prova_fino'])) ?></li><?php endif; ?>
    <?php endif; ?>
    <?php endif; ?>
    <li><b>Commerciali nel CRM</b> fino a <?= (int)$s['commerciali_max'] ?></li>
  </ul>
  <?php if ($s['errore'] !== '' && $s['errore'] !== 'sodium'): ?><p class="lc-avviso" role="status">La licenza salvata non vale su questo sito: <?= h($s['errore'] === 'errore' ? 'non si riesce a leggerla.' : $s['errore']) ?></p><?php endif; ?>
  <p style="margin:.2rem 0 .2rem"><strong>Blocchi attivi</strong></p>
  <?php if ($s['blocchi']): ?>
  <ul class="lc-blocchi" id="lc-blocchi"><?php foreach ($s['blocchi'] as $b): ?><li><?= h(LICENZE_NOMI[$b] ?? $b) ?></li><?php endforeach; ?></ul>
  <?php else: ?>
  <p class="lc-nota" id="lc-blocchi" style="margin-top:0"><?= $blocchiLic && $s['stato'] !== 'attiva' && $s['stato'] !== 'tolleranza' ? 'Nessuno adesso (la licenza ne aveva: ' . h(implode(', ', array_map(fn($b) => LICENZE_NOMI[$b] ?? $b, $blocchiLic))) . ').' : 'Nessuno: plumeCMS funziona gratis.' ?> Gratis, sempre: newsletter fino a 1.000 contatti con campagne illimitate e 1 automazione attiva, CRM con 1 commerciale.</p>
  <?php endif; ?>
  <?php if ($s['stato'] === 'scaduta'): ?><p class="lc-avviso" role="status">La licenza è scaduta: niente si cancella e quello che c'è continua a funzionare, ma non si può aggiungere oltre i limiti gratuiti (contatti oltre 1.000, automazioni oltre la prima, commerciali oltre il primo). Per riattivarla premi "Acquista o rinnova".</p><?php endif; ?>
  <?php if ($modificato): ?><p class="lc-avviso ko" role="alert">Il controllo dei file ha trovato cambiati i file che controllano le licenze. Il prossimo aggiornamento ufficiale li rimette com'erano; il sito ufficiale lo vede nel suo registro. Modificarli o aggirarli è vietato dalla licenza di plumeCMS.</p><?php endif; ?>
  <div class="lc-azioni">
    <a class="btn btn-primary" id="lc-acquista" href="licenze.php?acquista=<?= h(csrf_token()) ?>" target="_blank" rel="noopener">Acquista o rinnova<span class="sr-solo"> (si apre il sito ufficiale in una scheda nuova)</span></a>
    <?php if (empty($s['omaggio']) || $s['stato'] === 'scaduta' || $s['stato'] === 'revocata'): ?>
    <a class="btn btn-secondary" id="lc-prova-chiedi" href="licenze.php?prova=<?= h(csrf_token()) ?><?= $bloccoChiesto !== '' ? '&amp;blocco=' . h($bloccoChiesto) : '' ?>" target="_blank" rel="noopener">Chiedi una prova<?= $bloccoChiesto !== '' ? ' di ' . h(LICENZE_NOMI[$bloccoChiesto]) : '' ?><span class="sr-solo"> (si apre il sito ufficiale in una scheda nuova)</span></a>
    <?php endif; ?>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="azione" value="controlla">
      <button class="btn btn-secondary" type="submit" id="lc-controlla">Controlla adesso</button>
    </form>
  </div>
  <p class="lc-nota">"Acquista o rinnova" apre la pagina d'acquisto di <?= h((string)parse_url(licenze_sito_ufficiale(), PHP_URL_HOST)) ?> con il dominio di questo sito già scritto. Dopo il pagamento la licenza arriva da sola entro un giorno; per averla subito premi "Controlla adesso" oppure incollala qui sotto. "Chiedi una prova" chiede qualche giorno gratis di uno o più blocchi: quando la richiesta è approvata ti arriva un'email e la licenza di prova arriva da sola.</p>
  <?php if ($u): ?><p class="lc-nota" id="lc-ultimo">Ultimo controllo con il sito ufficiale: <?= h($quando($u['quando'])) ?>, <?= h((string)$u['testo']) ?></p><?php endif; ?>
</div>

<form method="post" class="form-card" id="lc-incolla">
  <h3>Incolla una licenza</h3>
  <?= csrf_field() ?><input type="hidden" name="azione" value="incolla">
  <div class="form-group">
    <label for="lc-testo">Testo della licenza</label>
    <textarea id="lc-testo" name="licenza" rows="4" class="lc-testo" required spellcheck="false" autocomplete="off" placeholder="per esempio: PLUMELIC1.eyJ2IjoxLC..." aria-describedby="lc-testo-aiuto<?= $errLicenza !== '' ? ' lc-testo-errore' : '' ?>"<?= $errLicenza !== '' ? ' aria-invalid="true"' : '' ?>><?= h((string)($_POST['licenza'] ?? '')) ?></textarea>
    <?php if ($errLicenza !== ''): ?><p class="errore-campo" id="lc-testo-errore" role="alert"><?= h($errLicenza) ?></p><?php endif; ?>
    <p class="hint" id="lc-testo-aiuto">La trovi nella pagina di conferma dell'acquisto e nell'email del sito ufficiale: comincia con PLUMELIC1. Vale solo per il sito <?= h($s['dominio']) ?>.</p>
  </div>
  <button class="btn btn-primary" type="submit">Salva la licenza</button>
</form>

<details class="form-card pn-aiuto" id="lc-come">
  <summary>Come funzionano le licenze</summary>
  <p>plumeCMS è gratis. Alcune cose in più si sbloccano a blocchi, per sito, con un abbonamento mensile o annuale sul sito ufficiale: Pubblico più grande (contatti oltre 1.000, test A/B, report avanzati), Automazioni (oltre la prima), Squadra commerciale (fino a 5 commerciali, poi in più a richiesta), Vendite, White label, oppure Tutto insieme.</p>
  <p>La licenza è un testo firmato dal sito ufficiale: il sito la controlla da solo, anche senza rete. Una volta al giorno chiede se è stata rinnovata; se il sito ufficiale non risponde, la licenza resta valida fino alla scadenza e per altri <?= LICENZE_TOLLERANZA ?> giorni. Se scade non si cancella niente: si ferma solo quello che va oltre i limiti gratuiti.</p>
  <p>Un sito gratis non manda niente al sito ufficiale: il controllo parte solo se c'è una licenza, se hai premuto "Acquista o rinnova" da meno di 30 giorni, o se premi "Controlla adesso". Arrivano il dominio, la versione di plumeCMS, un numero casuale di questo sito e se i file delle licenze sono stati cambiati.</p>
</details>

</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
