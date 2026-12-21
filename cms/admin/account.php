<?php
/**
 * Il mio accesso: l'aspetto del pannello (1.4.0), secondo fattore (app di autenticazione, codici di recupero), i dispositivi
 * collegati, "esci da tutti i dispositivi". Nome utente e password restano in password.php.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/sicurezza-qr.php';
if (is_file(dirname(__DIR__) . '/includes/passkey.php')) require_once dirname(__DIR__) . '/includes/passkey.php'; // 3.16.0
require_login();

$adminTitle = 'Il mio accesso';
$io = current_user();
$obbligatorio = sicurezza_2fa_da_configurare($io);
$codiciNuovi = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    // 3.16.0: le chiamate di assets/passkey.js (risposte in JSON): sfida per un dispositivo nuovo (con la password), registrazione,
    // "no grazie" all'invito. Il dispositivo è sempre dell'utente collegato: l'id viene dalla sessione, mai dal modulo.
    if (in_array($azione, ['passkey_opzioni', 'passkey_registra', 'passkey_invito_no'], true) && function_exists('passkey_json')) {
        try {
            if ($azione === 'passkey_invito_no') { save_setting('passkey_invito_no_' . (int)$io['id'], date('Y-m-d H:i:s')); passkey_json(['ok' => true]); }
            if (($pkStato = passkey_stato()) !== '') passkey_json(['errore' => $pkStato], 400);
            if ($azione === 'passkey_opzioni') {
                $pkNome = passkey_nome_pulito($_POST['nome'] ?? '');
                if ($pkNome === '') passkey_json(['errore' => 'Scrivi un nome per il dispositivo, per esempio "Telefono di Marco".'], 400);
                if (!sicurezza_limite('passkey_pw:' . (int)$io['id'], 10, 900)) passkey_json(['errore' => 'Troppi tentativi: aspetta un quarto d\'ora e riprova.'], 429);
                if (!sicurezza_password_verifica($io, is_string($_POST['password'] ?? null) ? $_POST['password'] : '')) {
                    sicurezza_log('passkey_rifiutata', (string)$io['username'], (int)$io['id'], 'password sbagliata per aggiungere un dispositivo');
                    passkey_json(['errore' => 'La password non è giusta: scrivi quella con cui entri nel pannello.'], 403);
                }
                passkey_json(['opzioni' => passkey_opzioni_nuova($io, 'pannello', $pkNome)]);
            }
            try { passkey_registra($io, $_POST, 'pannello'); }
            catch (RuntimeException $e) {
                sicurezza_log('passkey_rifiutata', (string)$io['username'], (int)$io['id'], 'registrazione: ' . mb_substr($e->getMessage(), 0, 200));
                passkey_json(['errore' => $e->getMessage() === 'dispositivo già registrato' ? 'Questo dispositivo è già registrato per il tuo accesso.' : 'Il dispositivo non è stato registrato: la richiesta è scaduta o non torna. Ricarica la pagina e riprova.'], 400);
            }
            flash('success', 'Fatto: da adesso puoi entrare con l\'impronta, il volto o il PIN di questo dispositivo.');
            passkey_json(['ok' => true, 'vai' => 'account.php#passkey']);
        } catch (InvalidArgumentException $e) {
            passkey_json(['errore' => 'Non fatto: ' . $e->getMessage()], 400);
        } catch (Throwable $e) {
            error_log('account passkey: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            passkey_json(['errore' => 'Errore temporaneo del pannello: riprova fra poco.'], 500);
        }
    }
    try {
        if ($azione === 'aspetto') {
            // 1.4.0: l'aspetto del pannello, solo per chi e collegato (l'id viene dalla sessione, mai dal modulo).
            $scelto = (string)($_POST['aspetto'] ?? '');
            if (!pannello_aspetto_salva((int)$io['id'], $scelto)) throw new RuntimeException('Aspetto non riconosciuto: scegli uno dei quattro.');
            flash('success', 'Aspetto del pannello: ' . pannello_aspetti()[$scelto]['nome'] . '.');
        } elseif ($azione === 'totp_inizia') {
            // Un segreto nuovo, ancora non attivo: si attiva solo quando l'app risponde con un codice giusto.
            $_SESSION['totp_bozza'] = sicurezza_totp_segreto();
        } elseif ($azione === 'totp_conferma') {
            $segreto = (string)($_SESSION['totp_bozza'] ?? '');
            $passo = sicurezza_totp_verifica($segreto, (string)($_POST['codice'] ?? ''));
            if ($segreto === '' || $passo === 0) throw new RuntimeException('Il codice non corrisponde: controlla l\'ora del telefono e riprova.');
            [$chiaro, $hash] = sicurezza_recupero_genera();
            db()->prepare('UPDATE ' . tbl('users') . ' SET totp_segreto = ?, totp_attivo = 1, totp_recupero = ?, totp_ultimo = ? WHERE id = ?')->execute([$segreto, json_encode($hash), $passo, (int)$io['id']]);
            unset($_SESSION['totp_bozza']);
            $_SESSION['recupero_mostra'] = $chiaro;
            sicurezza_log('2fa_attivato', (string)$io['username'], (int)$io['id']);
            flash('success', 'Secondo fattore attivo. Salva adesso i codici di recupero: non si rivedono più.');
        } elseif ($azione === 'totp_spegni') {
            if ($obbligatorio || (sicurezza_cfg()['totp_admin'] && $io['role'] === 'admin')) throw new RuntimeException('Il secondo fattore è obbligatorio per gli amministratori: lo decide la pagina Sicurezza.');
            if (!sicurezza_password_verifica($io, (string)($_POST['password'] ?? ''))) throw new RuntimeException('Password sbagliata.');
            db()->prepare('UPDATE ' . tbl('users') . ' SET totp_segreto = \'\', totp_attivo = 0, totp_recupero = NULL WHERE id = ?')->execute([(int)$io['id']]);
            sicurezza_log('2fa_disattivato', (string)$io['username'], (int)$io['id']);
            flash('success', 'Secondo fattore spento.');
        } elseif ($azione === 'recupero_nuovi') {
            if (!sicurezza_password_verifica($io, (string)($_POST['password'] ?? ''))) throw new RuntimeException('Password sbagliata.');
            [$chiaro, $hash] = sicurezza_recupero_genera();
            db()->prepare('UPDATE ' . tbl('users') . ' SET totp_recupero = ? WHERE id = ?')->execute([json_encode($hash), (int)$io['id']]);
            $_SESSION['recupero_mostra'] = $chiaro;
            flash('success', 'Codici di recupero nuovi: quelli vecchi non valgono più.');
        } elseif ($azione === 'passkey_rinomina' && function_exists('passkey_rinomina')) {
            try { $pkOk = passkey_rinomina((int)$io['id'], (int)($_POST['id'] ?? 0), $_POST['nome'] ?? ''); }
            catch (InvalidArgumentException $e) { throw new RuntimeException('Nome non cambiato: ' . $e->getMessage()); }
            if (!$pkOk) throw new RuntimeException('Dispositivo non trovato fra i tuoi.');
            flash('success', 'Nome del dispositivo cambiato.');
            header('Location: account.php#passkey'); exit;
        } elseif ($azione === 'passkey_togli' && function_exists('passkey_togli')) {
            $pkNome = passkey_togli((int)$io['id'], (int)($_POST['id'] ?? 0));
            if ($pkNome === '') throw new RuntimeException('Dispositivo non trovato fra i tuoi.');
            sicurezza_log('passkey_tolta', (string)$io['username'], (int)$io['id'], 'dispositivo "' . $pkNome . '"');
            flash('success', 'Tolto "' . $pkNome . '": da quel dispositivo non si entra più con l\'impronta.');
            header('Location: account.php#passkey'); exit;
        } elseif ($azione === 'esci_tutti') {
            $n = sicurezza_sessioni_chiudi((int)$io['id'], true);
            flash('success', "Chiuse $n altre sessioni. Questa resta aperta.");
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
    header('Location: account.php');
    exit;
}
if (!empty($_SESSION['recupero_mostra'])) { $codiciNuovi = $_SESSION['recupero_mostra']; unset($_SESSION['recupero_mostra']); }
$bozza = (string)($_SESSION['totp_bozza'] ?? '');
$sessioni = sicurezza_sessioni_di((int)$io['id']);
$mia = hash('sha256', session_id());
$recuperoRimasti = count(json_decode((string)($io['totp_recupero'] ?? ''), true) ?: []);
$pkStato = function_exists('passkey_stato') ? passkey_stato() : 'Questa funzione arriva con l\'aggiornamento: completalo.';
$pkMie = function_exists('passkey_di') && ((int)get_setting('passkey_n', '0') > 0) ? passkey_di((int)$io['id']) : [];

require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.acc-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:1.2rem; align-items:start; max-width:1100px }
.acc-qr { display:flex; gap:1.2rem; align-items:flex-start; flex-wrap:wrap; margin:1rem 0 }
.acc-qr svg { width:180px; height:180px; border:1px solid var(--border); border-radius:8px; background:#fff /* fisso: il codice QR vuole il bianco */ }
.acc-codici { display:grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap:.4rem .9rem; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size:1rem; background:var(--mustard-light); color:var(--attenzione-testo); border:1px solid var(--attenzione-bordo); border-radius:8px; padding:1rem; margin:.8rem 0 }
.acc-ok { color:var(--successo-testo); font-weight:600 } .acc-no { color:var(--attenzione-testo); font-weight:600 }
.acc-segreto { font-family: ui-monospace, monospace; letter-spacing:.08em; word-break:break-all; background:var(--fondo-2); padding:.4rem .6rem; border-radius:6px; display:inline-block }
.acc-aspetti { grid-column:1/-1 }
.asp-scelta { display:grid; grid-template-columns:repeat(auto-fill, minmax(210px, 1fr)); gap:1rem; margin:.4rem 0 1rem; border:0 }
.asp-voce { position:relative; display:flex; flex-direction:column; gap:.55rem; cursor:pointer; border-radius:calc(var(--radius) + 2px); padding:.5rem; border:2px solid transparent }
.asp-voce:hover { border-color:var(--border) }
.asp-voce:has(input:checked) { border-color:var(--coral); background:var(--coral-light) }
.asp-voce:has(input:focus-visible) { outline:2px solid var(--coral); outline-offset:2px }
.asp-voce input { position:absolute; opacity:0; width:1px; height:1px }
.asp-testo { display:flex; flex-direction:column; gap:.1rem; padding:0 .2rem .2rem }
.asp-testo b { font-size:.95rem } .asp-testo small { font-size:.8rem; color:var(--text-muted) }
.asp-voce:has(input:checked) .asp-testo b::after { content:" \2713"; color:var(--accento-testo) }
/* La miniatura: un pannello vero in piccolo, con le variabili dell'aspetto (data-pannello sull'elemento) */
.asp-mini { display:grid; grid-template-columns:28% 1fr; height:118px; border-radius:var(--radius); overflow:hidden; border:1px solid var(--border); background:var(--bg); box-shadow:var(--ombra) }
.asp-mini-lato { background:var(--sidebar); border-right:1px solid var(--sidebar-bordo); padding:9px 7px; display:flex; flex-direction:column; gap:6px }
.asp-mini-lato i { display:block; height:5px; border-radius:3px; background:var(--sidebar-testo-2); opacity:.55 }
.asp-mini-lato i:first-child { width:70%; background:var(--logo); opacity:1; margin-bottom:3px }
.asp-mini-lato i.on { background:var(--sidebar-attivo); opacity:1; height:9px }
.asp-mini-corpo { padding:9px; display:flex; flex-direction:column; gap:7px }
.asp-mini-barra { height:12px; background:var(--surface); border:1px solid var(--border); border-radius:4px }
.asp-mini-scheda { flex:1; background:var(--surface); border:1px solid var(--border); border-radius:6px; padding:7px; display:flex; flex-direction:column; gap:5px }
.asp-mini-scheda span { display:block; height:5px; border-radius:3px; background:var(--text); width:62% }
.asp-mini-scheda span + span { background:var(--text-muted); width:85%; height:4px }
.asp-mini-scheda em { display:block; margin-top:auto; width:42%; height:11px; border-radius:4px; background:var(--coral) }
/* 3.16.0: entrare con l'impronta o il volto */
.pk-elenco { list-style:none; margin:0; padding:0; border:1px solid var(--border); border-radius:8px }
.pk-elenco li { padding:.75rem .85rem }
.pk-elenco li + li { border-top:1px solid var(--border) }
.pk-testa { display:flex; gap:.75rem; align-items:flex-start; justify-content:space-between; flex-wrap:wrap }
.pk-testa form { margin:0 }
.pk-nome { margin:0; min-width:0; flex:1 1 180px; overflow-wrap:anywhere }
.pk-rinomina { margin-top:.5rem }
.pk-rinomina summary { list-style:none; cursor:pointer; display:inline-flex }
.pk-rinomina summary::-webkit-details-marker { display:none }
.pk-rinomina[open] form { margin-top:.6rem; max-width:360px }
.pk-muto { color:var(--text-muted) }
.pk-vuoto { font-size:.88rem; color:var(--text-muted); border:1px dashed var(--border); border-radius:8px; padding:.7rem .85rem }
.pk-aggiungi { margin-top:1rem; border-top:1px solid var(--border); padding-top:1rem }
.pk-aggiungi h4 { font-size:.95rem; margin-bottom:.6rem }
.pk-msg { font-size:.85rem; margin-top:.7rem; padding:.6rem .75rem; border-radius:8px }
.pk-msg-errore { color:var(--errore-testo); background:var(--errore-chiaro); border:1px solid var(--errore-bordo) }
.pk-msg-ok { color:var(--info-testo); background:var(--info-chiaro); border:1px solid var(--info-bordo) }
</style>
<?php if ($obbligatorio): ?>
<div class="flash flash-error">Il secondo fattore è obbligatorio per gli amministratori di questo sito. Finché non lo attivi qui sotto, il resto del pannello resta chiuso.</div>
<?php endif; ?>
<?php if ($codiciNuovi): ?>
<div class="form-card" style="max-width:720px;border:2px solid var(--attenzione-bordo)">
  <h3>Codici di recupero: salvali adesso</h3>
  <p style="font-size:.9rem">Ognuno vale una volta sola e ti fa entrare se perdi il telefono. Stampali o mettili nel gestore di password. <strong>Questa e l'unica volta che li vedi.</strong></p>
  <div class="acc-codici"><?php foreach ($codiciNuovi as $c): ?><span><?= h($c) ?></span><?php endforeach; ?></div>
</div>
<?php endif; ?>
<div class="acc-grid">
  <?php $mioAspetto = pannello_aspetto($io); ?>
  <div class="form-card acc-aspetti" id="aspetto">
    <h3>Aspetto del pannello</h3>
    <p style="font-size:.88rem;color:var(--text-muted)">I colori del pannello, solo per te: ognuno sceglie il suo. Il sito non cambia.</p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="aspetto">
      <fieldset class="asp-scelta"><legend class="sr-solo">Scegli l'aspetto</legend>
        <?php foreach (pannello_aspetti() as $chiave => $a): ?>
        <label class="asp-voce">
          <input type="radio" name="aspetto" value="<?= h($chiave) ?>"<?= $chiave === $mioAspetto ? ' checked' : '' ?>>
          <span class="asp-mini" data-pannello="<?= h($chiave) ?>" aria-hidden="true">
            <span class="asp-mini-lato"><i></i><i class="on"></i><i></i><i></i><i></i></span>
            <span class="asp-mini-corpo"><span class="asp-mini-barra"></span><span class="asp-mini-scheda"><span></span><span></span><em></em></span></span>
          </span>
          <span class="asp-testo"><b><?= h($a['nome']) ?></b><small><?= h($a['descrizione']) ?></small></span>
        </label>
        <?php endforeach; ?>
      </fieldset>
      <button class="btn btn-primary">Usa questo aspetto</button>
    </form>
  </div>
  <div class="form-card">
    <h3>Secondo fattore (app di autenticazione)</h3>
    <?php if (!empty($io['totp_attivo'])): ?>
      <p class="acc-ok">Attivo.</p>
      <p style="font-size:.88rem;color:var(--text-muted)">Al login, dopo la password, il pannello chiede il codice a sei cifre dell'app. Codici di recupero rimasti: <strong><?= $recuperoRimasti ?></strong>.</p>
      <form method="post" style="margin-top:1rem"><?= csrf_field() ?><input type="hidden" name="azione" value="recupero_nuovi">
        <div class="form-group"><label>La tua password (per generare codici di recupero nuovi)</label><input type="password" name="password" autocomplete="current-password" required></div>
        <button class="btn btn-secondary btn-sm">Genera codici di recupero nuovi</button></form>
      <?php if (!(sicurezza_cfg()['totp_admin'] && $io['role'] === 'admin')): ?>
      <form method="post" style="margin-top:1rem" data-conferma="Spegnere il secondo fattore? Il pannello tornera a chiedere solo la password."><?= csrf_field() ?><input type="hidden" name="azione" value="totp_spegni">
        <div class="form-group"><label>La tua password (per spegnere)</label><input type="password" name="password" autocomplete="current-password" required></div>
        <button class="btn btn-danger btn-sm">Spegni il secondo fattore</button></form>
      <?php else: ?><p style="font-size:.85rem;color:var(--text-muted);margin-top:1rem">Obbligatorio per gli amministratori: non si può spegnere da qui.</p><?php endif; ?>
    <?php elseif ($bozza !== ''): ?>
      <p style="font-size:.9rem"><strong>Passo 1.</strong> Apri sul telefono un'app di autenticazione (Google Authenticator, Microsoft Authenticator, Aegis, 1Password, Bitwarden...) e scegli "aggiungi account" leggendo questo codice QR.</p>
      <div class="acc-qr">
        <?= sicurezza_qr_svg(sicurezza_totp_uri($bozza, (string)$io['username']), 4) ?>
        <div style="font-size:.85rem;max-width:320px">Se non puoi leggere il QR, scrivi la chiave a mano nell'app:<br><span class="acc-segreto"><?= h(trim(chunk_split($bozza, 4, ' '))) ?></span><br><small>Tipo: basato sul tempo (TOTP), 6 cifre, 30 secondi.</small></div>
      </div>
      <p style="font-size:.9rem"><strong>Passo 2.</strong> Scrivi qui il codice a sei cifre che l'app mostra adesso.</p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="totp_conferma">
        <div class="form-group"><input type="text" name="codice" inputmode="numeric" pattern="[0-9 ]{6,7}" required autofocus autocomplete="one-time-code" style="font-size:1.3rem;letter-spacing:.2em;max-width:200px"></div>
        <button class="btn btn-primary">Attiva il secondo fattore</button></form>
      <form method="post" style="margin-top:.6rem"><?= csrf_field() ?><input type="hidden" name="azione" value="totp_inizia"><button class="btn btn-secondary btn-sm">Genera una chiave nuova</button></form>
    <?php else: ?>
      <p class="acc-no">Spento.</p>
      <p style="font-size:.88rem;color:var(--text-muted)">Con il secondo fattore, chi ruba la tua password non entra: serve anche il codice che cambia ogni 30 secondi sul tuo telefono. Ti servono: un telefono con un'app di autenticazione gratuita, due minuti, e un posto dove salvare otto codici di recupero.</p>
      <form method="post" style="margin-top:1rem"><?= csrf_field() ?><input type="hidden" name="azione" value="totp_inizia"><button class="btn btn-primary">Attiva il secondo fattore</button></form>
    <?php endif; ?>
  </div>
  <div class="form-card" id="passkey">
    <h3>Entra con l'impronta o il volto</h3>
    <p style="font-size:.88rem;color:var(--text-muted)">Registra il telefono o il computer: la prossima volta entri con l'impronta, il volto o il PIN del dispositivo, senza scrivere nome utente e password. Il sistema si chiama <strong>passkey</strong>: con questo nome lo trovi nelle impostazioni del telefono. Vale anche come secondo fattore: il codice dell'app non serve.</p>
    <?php if ($pkMie): ?>
    <ul class="pk-elenco">
      <?php foreach ($pkMie as $pk): ?>
        <li>
          <div class="pk-testa">
            <p class="pk-nome"><strong><?= h($pk['nome']) ?></strong><?= $pk['contesto'] === 'crm' ? ' <small class="pk-muto">(dall\'area del CRM)</small>' : '' ?><br>
              <small class="pk-muto">Aggiunto <?= h(passkey_quando($pk['creata'])) ?> &middot; ultimo accesso <?= h(passkey_quando($pk['ultimo_uso'])) ?></small></p>
            <form method="post" action="account.php" data-conferma="Togliere &quot;<?= h($pk['nome']) ?>&quot;? Da quel dispositivo non entrerai più con l'impronta (con nome e password sì)." data-conferma-ok="Togli il dispositivo" data-conferma-pericolo><?= csrf_field() ?><input type="hidden" name="azione" value="passkey_togli"><input type="hidden" name="id" value="<?= (int)$pk['id'] ?>"><button class="btn btn-danger btn-sm">Togli</button></form>
          </div>
          <details class="pk-rinomina"><summary class="btn btn-secondary btn-sm">Rinomina</summary>
            <form method="post" action="account.php"><?= csrf_field() ?><input type="hidden" name="azione" value="passkey_rinomina"><input type="hidden" name="id" value="<?= (int)$pk['id'] ?>">
              <div class="form-group"><label for="pk-nome-<?= (int)$pk['id'] ?>">Nome nuovo</label><input type="text" id="pk-nome-<?= (int)$pk['id'] ?>" name="nome" value="<?= h($pk['nome']) ?>" maxlength="60" required></div>
              <button class="btn btn-primary btn-sm">Salva il nome</button></form></details>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php else: ?>
      <p class="pk-vuoto">Nessun dispositivo registrato. Aggiungi questo qui sotto: ti servono la tua password e il telefono o il computer con l'impronta, il volto o un PIN.</p>
    <?php endif; ?>
    <?php if ($pkStato !== ''): ?>
      <div class="flash flash-info" role="status"><strong>Da qui non si può aggiungere un dispositivo.</strong> <?= h($pkStato) ?></div>
    <?php else: ?>
    <form method="post" action="account.php" data-passkey-aggiungi id="pk-aggiungi" class="pk-aggiungi"><?= csrf_field() ?>
      <h4>Aggiungi questo dispositivo</h4>
      <div class="form-group"><label for="pk-nome">Come lo chiami</label><input type="text" id="pk-nome" name="nome" maxlength="60" required placeholder="per esempio: Telefono di Marco" autocomplete="off"><div class="hint">Un nome per riconoscerlo nell'elenco.</div></div>
      <div class="form-group"><label for="pk-password">La tua password (per conferma)</label><input type="password" id="pk-password" name="password" required autocomplete="current-password"></div>
      <button type="submit" class="btn btn-primary">Aggiungi questo dispositivo</button>
      <div class="pk-msg" data-passkey-msg hidden></div>
      <noscript><p class="pk-msg pk-msg-errore">Per aggiungere un dispositivo serve JavaScript acceso nel browser.</p></noscript>
    </form>
    <script src="<?= pannello_file('assets/passkey.js') ?>" defer></script>
    <?php endif; ?>
  </div>
  <div class="form-card">
    <h3>Dispositivi collegati</h3>
    <p style="font-size:.88rem;color:var(--text-muted)">Le sessioni aperte con il tuo accesso. Se ne vedi una che non riconosci, chiudile tutte e cambia la password.</p>
    <div class="admin-table-wrap"><table>
      <thead><tr><th>Dove</th><th>Browser</th><th>Aperta</th><th>Ultima attività</th></tr></thead>
      <tbody>
      <?php foreach ($sessioni as $s): ?>
        <tr><td><?= h($s['ip']) ?><?= $s['sid'] === $mia ? ' <span class="badge badge-published">questa</span>' : '' ?></td><td style="font-size:.8rem;max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= h($s['user_agent']) ?>"><?= h(mb_substr($s['user_agent'], 0, 60)) ?></td><td><?= h(date('d/m H:i', strtotime($s['creata']))) ?></td><td><?= h(date('d/m H:i', strtotime($s['ultimo']))) ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <form method="post" style="margin-top:1rem" data-conferma="Chiudere tutte le altre sessioni?"><?= csrf_field() ?><input type="hidden" name="azione" value="esci_tutti"><button class="btn btn-secondary">Esci da tutti gli altri dispositivi</button></form>
    <p style="font-size:.85rem;margin-top:1.2rem"><a href="password.php">Cambia nome utente, email o password</a></p>
  </div>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
