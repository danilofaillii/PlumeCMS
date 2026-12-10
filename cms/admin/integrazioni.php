<?php
/**
 * Impostazioni > Collegamenti (3.6.0): le chiavi API per gli altri programmi (crea, con i permessi; revoca), gli indirizzi
 * delle API e il foglio pubblico dei colori del sito. Motore in includes/integrazioni.php; manuale tecnico, capitolo 91.
 * 3.7.0: l'indirizzo dell'API degli ordini (con la Vetrina accesa) e il riquadro "Avvisa altri programmi" (#avvisi, motore in
 * includes/integrazioni-avvisi.php, manuale tecnico capitolo 93): indirizzi che ricevono gli eventi degli addon, firmati.
 * Solo per l'amministratore. Una chiave si vede una volta sola, subito dopo averla creata: nel database c'è solo l'impronta.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/integrazioni.php';
require_once dirname(__DIR__) . '/includes/tema-colori.php';
require_once dirname(__DIR__) . '/includes/integrazioni-avvisi.php';
require_admin();

$adminTitle = 'Collegamenti';
$chi = (string)(current_user()['username'] ?? $_SESSION['admin_username'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    if ($azione === 'crea') {
        $perm = is_array($_POST['permessi'] ?? null) ? array_values(array_filter($_POST['permessi'], 'is_string')) : [];
        $r = integrazioni_chiave_crea(is_string($_POST['nome'] ?? null) ? $_POST['nome'] : '', $perm, $chi);
        if (isset($r['errore'])) flash('error', $r['errore']);
        else {
            $_SESSION['integrazioni_chiave_nuova'] = ['id' => $r['id'], 'chiave' => $r['chiave']];
            if (function_exists('sicurezza_log')) sicurezza_log('integrazioni_chiave', $chi, (int)(current_user()['id'] ?? 0), 'chiave API ' . $r['id'] . ' creata');
            flash('success', 'Chiave creata. Copiala adesso: dopo non si vede più.');
        }
    } elseif ($azione === 'revoca') {
        $id = (int)($_POST['id'] ?? 0);
        if (integrazioni_chiave_revoca($id, $chi)) {
            if (function_exists('sicurezza_log')) sicurezza_log('integrazioni_chiave', $chi, (int)(current_user()['id'] ?? 0), 'chiave API ' . $id . ' revocata');
            flash('success', 'Chiave revocata: da adesso chi la usa riceve "chiave revocata".');
        } else flash('error', 'Questa chiave non c\'è o è già revocata.');
    } elseif (str_starts_with($azione, 'avviso_')) {
        $idA = is_string($_POST['id'] ?? null) ? $_POST['id'] : '';
        $ev = integrazioni_avvisi_eventi_scelti($_POST['eventi'] ?? []);
        $log = function (string $t) use ($chi) { if (function_exists('sicurezza_log')) sicurezza_log('integrazioni_avvisi', $chi, (int)(current_user()['id'] ?? 0), $t); };
        if ($azione === 'avviso_aggiungi') {
            $r = integrazioni_avvisi_aggiungi(is_string($_POST['url'] ?? null) ? $_POST['url'] : '', $ev);
            if (isset($r['errore'])) flash('error', $r['errore']);
            else { $_SESSION['integrazioni_avviso_segreto'] = $r['segreto']; $log('indirizzo degli avvisi aggiunto'); flash('success', 'Indirizzo aggiunto. Copia il segreto adesso: dopo non si vede più.'); }
        } elseif ($azione === 'avviso_eventi') {
            $r = integrazioni_avvisi_cambia($idA, 'eventi', $ev);
            isset($r['errore']) ? flash('error', $r['errore']) : flash('success', 'Eventi salvati.');
        } elseif ($azione === 'avviso_rigenera') {
            $r = integrazioni_avvisi_cambia($idA, 'rigenera');
            if (isset($r['errore'])) flash('error', $r['errore']);
            else { $_SESSION['integrazioni_avviso_segreto'] = $r['segreto']; $log('segreto degli avvisi rigenerato'); flash('success', 'Segreto nuovo creato: il vecchio non vale più. Copialo adesso nel programma che riceve.'); }
        } elseif ($azione === 'avviso_togli') {
            $r = integrazioni_avvisi_cambia($idA, 'togli');
            if (isset($r['errore'])) flash('error', $r['errore']); else { $log('indirizzo degli avvisi tolto'); flash('success', 'Indirizzo tolto: non riceve più avvisi.'); }
        } elseif ($azione === 'avviso_prova') {
            $e = integrazioni_avvisi_prova($idA);
            $e === '' ? flash('success', 'Prova mandata. Com\'è andata lo vedi nel Registro delle integrazioni (canale webhook:avvisi).') : flash('error', $e);
        }
        header('Location: integrazioni.php#avvisi', true, 303);
        exit;
    }
    header('Location: integrazioni.php#chiavi', true, 303);
    exit;
}

$nuova = $_SESSION['integrazioni_chiave_nuova'] ?? null;
unset($_SESSION['integrazioni_chiave_nuova']);
$chiavi = integrazioni_chiavi();
$permessi = integrazioni_permessi();
$attive = count(array_filter($chiavi, fn($k) => $k['revocato'] === null));
$sito = function_exists('cms_url_sito') ? cms_url_sito() : '';
$api = $sito . '/api/contatti.php';
$colori = $sito . '/tema/colori.css';
$apiOrdini = function_exists('cms_modulo') && cms_modulo('vetrina') ? $sito . '/api/ordini.php' : '';
$avvisi = integrazioni_avvisi_tutti();
$eventiNoti = integrazioni_avvisi_eventi();
$segretoNuovo = $_SESSION['integrazioni_avviso_segreto'] ?? null;
unset($_SESSION['integrazioni_avviso_segreto']);
$variabili = tema_colori_variabili();
$data = fn($d) => $d ? date('d/m/Y H:i', strtotime((string)$d)) : '';

require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.ig-largo{max-width:1000px}
.ig-nota{font-size:.88rem;color:var(--text-muted);line-height:1.55;margin:.4rem 0 0}
.ig-tab{width:100%;border-collapse:collapse;font-size:.88rem;margin:.6rem 0}
.ig-tab th,.ig-tab td{text-align:left;padding:.45rem .5rem;border-bottom:1px solid var(--border);vertical-align:top;overflow-wrap:anywhere}
.ig-tab form{margin:0}
.ig-permessi{display:grid;gap:.45rem;margin:.3rem 0 .2rem}
.ig-permessi label{display:flex;gap:.55rem;align-items:flex-start;font-weight:400}
.ig-permessi input{margin-top:.2rem}
.ig-nuova{border:2px solid var(--coral);border-radius:10px;padding:1rem;margin:0 0 1rem;background:var(--fondo-2)}
.ig-nuova input{width:100%;font-family:ui-monospace,Menlo,Consolas,monospace;font-size:.92rem}
.ig-codice{display:block;white-space:pre-wrap;overflow-wrap:anywhere;font-family:ui-monospace,Menlo,Consolas,monospace;font-size:.82rem;background:var(--fondo-2);border:1px solid var(--border);border-radius:8px;padding:.7rem;margin:.5rem 0}
.ig-stato-no{color:var(--text-muted)}
.ig-campione{display:inline-block;width:1.1rem;height:1.1rem;border-radius:4px;border:1px solid var(--border);vertical-align:-3px;margin-right:.4rem}
.ig-indirizzo{display:flex;gap:.5rem;align-items:center;flex-wrap:wrap}
.ig-indirizzo input{flex:1 1 320px;font-family:ui-monospace,Menlo,Consolas,monospace;font-size:.85rem}
</style>
<div class="ig-largo">
<p class="ig-nota" style="margin:0 0 1rem">Qui colleghi il sito ad altri programmi: un'app delle prenotazioni, un gestionale, un altro sito. Ogni programma riceve una <b>chiave API</b> con solo i permessi che gli servono; tutto quello che entra ed esce si vede nel <a href="integrazioni-registro.php">Registro delle integrazioni</a>.</p>

<section class="form-card" id="chiavi">
  <h3>Le chiavi API</h3>
  <?php if ($nuova): ?>
  <div class="ig-nuova" role="status" id="ig-nuova">
    <p style="margin:0 0 .5rem"><b>La chiave nuova.</b> Copiala adesso e incollala nel programma da collegare: dopo aver lasciato questa pagina non si vede più (il sito ne tiene solo un'impronta). Se la perdi, revocala e creane un'altra.</p>
    <label for="ig-chiave-nuova">Chiave</label>
    <input type="text" id="ig-chiave-nuova" value="<?= h((string)$nuova['chiave']) ?>" readonly data-copia-se-stesso aria-describedby="ig-copia-nota">
    <p class="hint" id="ig-copia-nota">Fai clic nel campo per copiarla. Il programma la manda nell'intestazione <code>Authorization: Bearer &lt;chiave&gt;</code>.</p>
  </div>
  <?php endif; ?>
  <?php if (!$chiavi): ?>
  <p class="ig-nota" style="margin-top:0" id="ig-nessuna">Non hai ancora nessuna chiave. Creane una qui sotto per il primo programma da collegare.</p>
  <?php else: ?>
  <table class="ig-tab" id="ig-chiavi"><thead><tr><th>Nome</th><th>Permessi</th><th>Creata</th><th>Ultima volta usata</th><th>Stato</th><th>Azione</th></tr></thead><tbody>
  <?php foreach ($chiavi as $k): $rev = $k['revocato'] !== null; ?><tr<?= $rev ? ' class="ig-stato-no"' : '' ?> data-chiave="<?= (int)$k['id'] ?>">
    <td data-label="Nome"><b><?= h((string)$k['nome']) ?></b><br><span class="hint"><?= h((string)$k['inizio']) ?>&hellip;</span></td>
    <td data-label="Permessi"><?= h(implode(', ', array_map(fn($p) => explode(' (', $permessi[$p] ?? $p)[0], $k['permessi']))) ?></td>
    <td data-label="Creata"><?= h($data($k['creato'])) ?><?= $k['creato_da'] !== '' ? '<br><span class="hint">da ' . h((string)$k['creato_da']) . '</span>' : '' ?></td>
    <td data-label="Ultima volta usata"><?= $k['ultimo'] ? h($data($k['ultimo'])) . '<br><span class="hint">' . (int)$k['usi'] . ' chiamate in tutto</span>' : '<span class="hint">mai</span>' ?></td>
    <td data-label="Stato"><?= $rev ? 'Revocata il ' . h($data($k['revocato'])) : 'Attiva' ?></td>
    <td data-label="Azione"><?php if (!$rev): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="revoca"><input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
      <button type="submit" class="btn btn-danger btn-sm" data-conferma="Revocare la chiave «<?= h((string)$k['nome']) ?>»? Il programma che la usa smette subito di funzionare con il sito.">Revoca</button></form><?php endif; ?></td>
  </tr><?php endforeach; ?>
  </tbody></table>
  <p class="hint"><?= (int)$attive ?> chiavi attive.</p>
  <?php endif; ?>

  <h4 style="margin:1.2rem 0 .4rem">Crea una chiave</h4>
  <form method="post" id="ig-crea"><?= csrf_field() ?><input type="hidden" name="azione" value="crea">
    <div class="form-group"><label for="ig-nome">Nome della chiave</label>
      <input type="text" id="ig-nome" name="nome" maxlength="100" required placeholder="Per esempio: App delle prenotazioni" aria-describedby="ig-nome-nota">
      <p class="hint" id="ig-nome-nota">Un nome per riconoscerla: di solito il programma che la userà.</p></div>
    <fieldset class="form-group"><legend>Che cosa può fare</legend>
      <div class="ig-permessi">
      <?php foreach ($permessi as $p => $et): ?><label><input type="checkbox" name="permessi[]" value="<?= h($p) ?>"> <span><?= h($et) ?></span></label><?php endforeach; ?>
      </div>
      <p class="hint">Dai solo i permessi che servono: una chiave che legge i contatti non deve poterli scrivere.</p></fieldset>
    <button type="submit" class="btn btn-primary">Crea la chiave</button>
  </form>
</section>

<section class="form-card" id="indirizzi">
  <h3>Gli indirizzi per chi collega un programma</h3>
  <p class="ig-nota" style="margin-top:0">Dai questi indirizzi, con la chiave, a chi costruisce il collegamento. Le istruzioni complete sono nel manuale della sicurezza, capitolo 58.</p>
  <div class="form-group"><label for="ig-api">Contatti: crea o aggiorna (POST) e leggi (GET con ?email=)</label>
    <div class="ig-indirizzo"><input type="text" id="ig-api" value="<?= h($api) ?>" readonly data-copia-se-stesso></div></div>
  <span class="ig-codice" id="ig-esempio">curl -X POST <?= h($api) ?> \
  -H "Authorization: Bearer LA_TUA_CHIAVE" -H "Content-Type: application/json" \
  -d '{"email":"anna@esempio.it","nome":"Anna","tag_aggiungi":["cliente"],
       "consenso":{"newsletter":true,"data":"2026-12-09 10:30","fonte":"app delle prenotazioni"}}'</span>
  <p class="hint">Senza consenso il contatto entra solo nel CRM e non riceve newsletter. Un contatto in lista nera non si riiscrive mai da qui. Al massimo <?= INTEGRAZIONI_LIMITE_MINUTO ?> chiamate al minuto per chiave.</p>
  <?php if ($apiOrdini !== ''): ?>
  <div class="form-group" style="margin-top:1rem"><label for="ig-api-ordini">Ordini del negozio: leggi (GET, permesso «Ordini: leggi»)</label>
    <div class="ig-indirizzo"><input type="text" id="ig-api-ordini" value="<?= h($apiOrdini) ?>" readonly data-copia-se-stesso></div></div>
  <span class="ig-codice" id="ig-esempio-ordini">curl "<?= h($apiOrdini) ?>?dal=2026-12-01" \
  -H "Authorization: Bearer LA_TUA_CHIAVE"</span>
  <p class="hint">Di partenza dà gli ordini pagati, dal più vecchio, 50 per pagina. Altri modi: <code>?numero=2026-0123</code> per un ordine solo, <code>?stato=spedito</code> per uno stato, <code>&amp;pagina=2</code> per la pagina dopo.</p>
  <?php else: ?>
  <p class="hint" id="ig-ordini-spento">L'API degli ordini c'è quando l'addon Vetrina è acceso (Impostazioni &gt; Addon).</p>
  <?php endif; ?>
</section>

<section class="form-card" id="avvisi">
  <h3>Avvisa altri programmi</h3>
  <p class="ig-nota" style="margin-top:0">Quando succede qualcosa sul sito (per esempio una persona completa un corso), il sito lo dice subito a un altro programma: manda i dati all'indirizzo che scrivi qui, firmati con un segreto, e se il programma non risponde riprova da solo per un giorno. Gli avvisi degli ordini del negozio si scelgono nelle Impostazioni del negozio.</p>
  <?php if ($segretoNuovo): ?>
  <div class="ig-nuova" role="status" id="ig-avviso-segreto">
    <p style="margin:0 0 .5rem"><b>Il segreto per firmare gli avvisi.</b> Copialo adesso e dallo al programma che riceve: dopo non si vede più.</p>
    <label for="ig-segreto-nuovo" class="hint">Segreto</label>
    <input type="text" id="ig-segreto-nuovo" value="<?= h((string)$segretoNuovo) ?>" readonly data-copia-se-stesso>
    <p class="hint">Il programma lo usa per controllare l'intestazione <code>X-Plume-Firma</code>: sha256= e l'HMAC di «tempo.corpo».</p>
  </div>
  <?php endif; ?>
  <?php if (!$eventiNoti && !$avvisi): ?>
  <p class="hint" id="ig-avvisi-niente">Nessun addon acceso manda avvisi. Oggi li manda l'addon Corsi online (quando una persona completa un corso).</p>
  <?php else: ?>
  <?php if ($avvisi): ?>
  <table class="ig-tab" id="ig-avvisi"><thead><tr><th>Indirizzo</th><th>Eventi</th><th>Aggiunto</th><th>Azioni</th></tr></thead><tbody>
  <?php foreach ($avvisi as $a): ?><tr data-avviso="<?= h($a['id']) ?>">
    <td data-label="Indirizzo"><code><?= h($a['url']) ?></code></td>
    <td data-label="Eventi"><form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="avviso_eventi"><input type="hidden" name="id" value="<?= h($a['id']) ?>">
      <div class="ig-permessi">
      <?php foreach ($eventiNoti as $e => $et): ?><label><input type="checkbox" name="eventi[]" value="<?= h($e) ?>"<?= in_array($e, $a['eventi'], true) ? ' checked' : '' ?>> <span><?= h($et) ?> <code><?= h($e) ?></code></span></label><?php endforeach; ?>
      <?php foreach (array_diff($a['eventi'], array_keys($eventiNoti)) as $e): ?><span class="hint"><code><?= h($e) ?></code>: l'addon che lo manda è spento</span><?php endforeach; ?>
      </div>
      <?php if ($eventiNoti): ?><button type="submit" class="btn btn-secondary btn-sm">Salva gli eventi</button><?php endif; ?></form></td>
    <td data-label="Aggiunto"><?= h($data($a['creato'])) ?></td>
    <td data-label="Azioni">
      <form method="post" style="margin-bottom:.35rem"><?= csrf_field() ?><input type="hidden" name="azione" value="avviso_prova"><input type="hidden" name="id" value="<?= h($a['id']) ?>"><button type="submit" class="btn btn-secondary btn-sm">Manda una prova</button></form>
      <form method="post" style="margin-bottom:.35rem"><?= csrf_field() ?><input type="hidden" name="azione" value="avviso_rigenera"><input type="hidden" name="id" value="<?= h($a['id']) ?>"><button type="submit" class="btn btn-secondary btn-sm" data-conferma="Creare un segreto nuovo? Il vecchio smette subito di valere: va cambiato anche nel programma che riceve.">Rigenera il segreto</button></form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="avviso_togli"><input type="hidden" name="id" value="<?= h($a['id']) ?>"><button type="submit" class="btn btn-danger btn-sm" data-conferma="Togliere questo indirizzo? Non riceverà più avvisi.">Togli</button></form>
    </td>
  </tr><?php endforeach; ?>
  </tbody></table>
  <?php endif; ?>
  <?php if (count($avvisi) < INTEGRAZIONI_AVVISI_MAX && $eventiNoti): ?>
  <h4 style="margin:1.2rem 0 .4rem">Aggiungi un indirizzo</h4>
  <form method="post" id="ig-avviso-nuovo"><?= csrf_field() ?><input type="hidden" name="azione" value="avviso_aggiungi">
    <div class="form-group"><label for="ig-avviso-url">Indirizzo del programma che riceve</label>
      <input type="url" id="ig-avviso-url" name="url" maxlength="500" required placeholder="https://programma.esempio.it/ricevi" aria-describedby="ig-avviso-url-nota">
      <p class="hint" id="ig-avviso-url-nota">Solo indirizzi https pubblici, mai della rete interna. Al massimo <?= INTEGRAZIONI_AVVISI_MAX ?> indirizzi.</p></div>
    <fieldset class="form-group"><legend>Quali avvisi mandare</legend>
      <div class="ig-permessi">
      <?php foreach ($eventiNoti as $e => $et): ?><label><input type="checkbox" name="eventi[]" value="<?= h($e) ?>" checked> <span><?= h($et) ?> <code><?= h($e) ?></code></span></label><?php endforeach; ?>
      </div></fieldset>
    <button type="submit" class="btn btn-primary">Aggiungi l'indirizzo</button>
  </form>
  <?php endif; ?>
  <?php endif; ?>
</section>

<section class="form-card" id="colori">
  <h3>Il foglio dei colori del sito</h3>
  <p class="ig-nota" style="margin-top:0">Un altro sito o un'app può usare gli stessi colori, caratteri e raggi di questo sito, sempre aggiornati: basta collegare questo foglio. Non serve una chiave: sono i colori che il sito mostra a tutti. Se cambi un colore in Stile del sito o cambi tema, il foglio cambia subito (chi lo usa lo vede entro qualche minuto).</p>
  <div class="form-group"><label for="ig-colori">Indirizzo del foglio</label>
    <div class="ig-indirizzo"><input type="text" id="ig-colori" value="<?= h($colori) ?>" readonly data-copia-se-stesso>
    <a class="btn btn-secondary btn-sm" href="<?= h($colori) ?>" target="_blank" rel="noopener">Apri il foglio</a></div></div>
  <span class="ig-codice">&lt;link rel="stylesheet" href="<?= h($colori) ?>"&gt;
.pulsante { background: var(--plume-colore-primario); border-radius: var(--plume-raggio-pulsanti); }</span>
  <table class="ig-tab" id="ig-variabili"><thead><tr><th>Variabile</th><th>Valore adesso</th></tr></thead><tbody>
  <?php foreach ($variabili as $n => $x): ?><tr><td data-label="Variabile"><code><?= h($n) ?></code></td><td data-label="Valore adesso"><?php if (str_starts_with($n, '--plume-colore-')): ?><span class="ig-campione" style="background:<?= h($x) ?>" aria-hidden="true"></span><?php endif; ?><?= h($x) ?></td></tr><?php endforeach; ?>
  </tbody></table>
</section>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
