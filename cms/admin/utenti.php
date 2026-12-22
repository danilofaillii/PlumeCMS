<?php
/**
 * Utenti del pannello: chi entra, con quale ruolo. Admin fa tutto; redattore scrive e pubblica
 * contenuti ma non tocca utenti, impostazioni, aggiornamenti e SQL.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_admin();
require_once dirname(__DIR__) . '/includes/limiti.php'; // 2.69.0: i commerciali del piano gratuito
if (is_file(dirname(__DIR__) . '/includes/passkey.php')) require_once dirname(__DIR__) . '/includes/passkey.php'; // 3.16.0: impronta o volto
if (is_file(dirname(__DIR__) . '/includes/autori.php')) require_once dirname(__DIR__) . '/includes/autori.php'; // 2.64.0: profilo pubblico dell'autore
$adminTitle = 'Utenti';
$io = current_user();
$sonoAdmin = ($io['role'] ?? 'admin') === 'admin';
const UTENTI_RUOLI = ['admin' => 'Amministratore', 'editor' => 'Redattore'];
// 2.49.0: i ruoli degli addon accesi (filtro utenti_ruoli: il CRM aggiunge "Commerciale"). Un ruolo di un addon spento resta
// all'utente che lo ha (si vede, non si sceglie per gli altri): mai un salvataggio che lo cambi in Amministratore senza volerlo.
$ruoliUt = UTENTI_RUOLI;
try { foreach ((array)cms_filtro('utenti_ruoli', []) as $k => $v) if (is_string($k) && preg_match('/^[a-z][a-z0-9_]{1,18}$/', $k) && !isset($ruoliUt[$k]) && is_string($v)) $ruoliUt[$k] = $v; } catch (Throwable $e) { error_log('utenti_ruoli: ' . $e->getMessage()); }
$ruoliAiuto = '';
try { $ruoliAiuto = trim(implode(' ', array_filter((array)cms_filtro('utenti_ruoli_aiuto', []), 'is_string'))); } catch (Throwable $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    try {
        if (!$sonoAdmin) throw new RuntimeException('Solo un amministratore gestisce gli utenti.');
        if (($_POST['azione'] ?? '') === 'esci_tutti') {
            // sicurezza: chiude ogni sessione di quell'utente (anche la mia, se sono io).
            $n = sicurezza_sessioni_chiudi($id, $id === (int)$io['id']);
            flash('success', "Chiuse $n sessioni dell'utente.");
        } elseif (($_POST['azione'] ?? '') === 'azzera_2fa') {
            if ($id === (int)$io['id']) throw new RuntimeException('Il tuo secondo fattore lo gestisci da "Il mio accesso".');
            db()->prepare('UPDATE ' . tbl('users') . ' SET totp_segreto = \'\', totp_attivo = 0, totp_recupero = NULL WHERE id = ?')->execute([$id]);
            sicurezza_log('2fa_disattivato', (string)$io['username'], (int)$io['id'], "azzerato dall'amministratore per l'utente $id");
            flash('success', 'Secondo fattore azzerato: al prossimo accesso basta la password (e, se obbligatorio, dovra riattivarlo).');
        } elseif (($_POST['azione'] ?? '') === 'passkey_togli_tutte') {
            // 3.16.0: un telefono perso. Toglie tutti i dispositivi dell'utente (le sue passkey); nome e password restano.
            if (!function_exists('passkey_togli_tutte')) throw new RuntimeException('Questa funzione non c\'è ancora: completa l\'aggiornamento.');
            $n = passkey_togli_tutte($id);
            sicurezza_log('passkey_tolta', (string)$io['username'], (int)$io['id'], "tolti dall'amministratore $n dispositivi dell'utente $id");
            flash('success', $n ? "Tolti $n dispositivi: da quei telefoni o computer non si entra più con l'impronta. Nome utente e password restano." : 'Questo utente non aveva dispositivi registrati.');
        } elseif (($_POST['azione'] ?? '') === 'profilo') {
            // 2.64.0: il profilo pubblico dell'autore (includes/autori.php): pagina /autore/<nome>/, "Scritto da" negli articoli.
            if (!function_exists('autori_salva')) throw new RuntimeException('Questa funzione non c\'è ancora: completa l\'aggiornamento.');
            $ue = db()->prepare('SELECT COUNT(*) FROM ' . tbl('users') . ' WHERE id = ?'); $ue->execute([$id]);
            if (!$ue->fetchColumn()) throw new RuntimeException('Utente non trovato.');
            autori_salva($id, $_POST);
            sicurezza_log('utente', (string)$io['username'], (int)$io['id'], "profilo pubblico dell'autore salvato per l'utente $id");
            flash('success', 'Profilo dell\'autore salvato.');
            header('Location: utenti.php?modifica=' . $id . '#profilo-autore');
            exit;
        } elseif (($_POST['azione'] ?? '') === 'elimina') {
            if ($id === (int)$io['id']) throw new RuntimeException('Non puoi eliminare il tuo stesso accesso.');
            $admin = (int)db()->query('SELECT COUNT(*) FROM ' . tbl('users') . " WHERE role = 'admin' AND id <> " . $id)->fetchColumn();
            if ($admin === 0) throw new RuntimeException('Deve restare almeno un amministratore.');
            db()->prepare('DELETE FROM ' . tbl('users') . ' WHERE id = ?')->execute([$id]);
            sicurezza_sessioni_chiudi($id);
            if (function_exists('passkey_togli_tutte')) { try { passkey_togli_tutte($id); } catch (Throwable $e) { error_log('passkey utente eliminato: ' . $e->getMessage()); } } // 3.16.0
            try { db()->prepare('DELETE FROM ' . tbl('autori') . ' WHERE utente_id = ?')->execute([$id]); } catch (Throwable $e) {} // 2.64.0
            sicurezza_log('utente', (string)$io['username'], (int)$io['id'], "eliminato l'utente $id");
            flash('success', 'Utente eliminato.');
        } else {
            $nome = trim((string)($_POST['username'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $mostrato = mb_substr(trim((string)($_POST['display_name'] ?? '')), 0, 200) ?: $nome; // audit 2026-11: oltre 200 caratteri MySQL rispondeva "SQLSTATE[22001] Data too long"
            $ruoloPrima = '';
            if ($id) { $rp = db()->prepare('SELECT role FROM ' . tbl('users') . ' WHERE id = ?'); $rp->execute([$id]); $ruoloPrima = (string)$rp->fetchColumn(); }
            $ruoloIn = is_string($_POST['role'] ?? null) ? $_POST['role'] : '';
            $ruolo = isset($ruoliUt[$ruoloIn]) || ($ruoloIn !== '' && $ruoloIn === $ruoloPrima) ? $ruoloIn : 'editor';
            $p1 = (string)($_POST['password'] ?? ''); $p2 = (string)($_POST['password2'] ?? '');
            if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $nome)) throw new RuntimeException('Nome utente: da 3 a 50 caratteri, solo lettere, numeri, punto, trattino.');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Email non valida.');
            if ($p1 !== '' && ($errPw = sicurezza_password_errore($p1, $nome, $email)) !== '') throw new RuntimeException($errPw); // sicurezza
            if ($p1 !== $p2) throw new RuntimeException('Le due password sono diverse.');
            if (!$id && $p1 === '') throw new RuntimeException('Un utente nuovo ha bisogno di una password.');
            $c = db()->prepare('SELECT COUNT(*) FROM ' . tbl('users') . ' WHERE (username = ? OR email = ?) AND id <> ?');
            $c->execute([$nome, $email, $id]);
            if ($c->fetchColumn()) throw new RuntimeException('Nome utente o email già usati da un altro utente.');
            if ($id === (int)$io['id'] && $ruolo !== 'admin') throw new RuntimeException('Non puoi toglierti da solo il ruolo di amministratore.');
            // 2.69.0: i commerciali del piano gratuito (includes/limiti.php): uno; con «Squadra commerciale» fino a 5 più gli extra.
            // Chi è già Commerciale resta com'è (anche oltre il limite, con la licenza scaduta); il lucchetto ferma le corse.
            $limRuolo = $ruolo === 'commerciale' && $ruoloPrima !== 'commerciale' && function_exists('limiti_ruolo_ammesso');
            if ($limRuolo) { limiti_lucchetto_prendi(); register_shutdown_function('limiti_lucchetto_lascia'); }
            if ($limRuolo && !limiti_ruolo_ammesso('commerciale', $id)) { $_SESSION['utenti_sblocca'] = 1; throw new RuntimeException(limiti_commerciali_messaggio()); }
            if ($id) {
                db()->prepare('UPDATE ' . tbl('users') . ' SET username = ?, email = ?, display_name = ?, role = ?' . ($p1 !== '' ? ', password_hash = ?' : '') . ' WHERE id = ?')
                    ->execute(array_merge([$nome, $email, $mostrato, $ruolo], $p1 !== '' ? [sicurezza_password_hash($p1)] : [], [$id]));
                if ($p1 !== '') sicurezza_password_imposta($id, $p1, $id === (int)$io['id']); // sicurezza: password nuova, sessioni chiuse
                sicurezza_log('utente', (string)$io['username'], (int)$io['id'], "modificato $nome ($ruolo)" . ($p1 !== '' ? ', password nuova' : ''));
                flash('success', 'Utente aggiornato.');
            } else {
                db()->prepare('INSERT INTO ' . tbl('users') . ' (username, email, display_name, role, password_hash) VALUES (?,?,?,?,?)')->execute([$nome, $email, $mostrato, $ruolo, sicurezza_password_hash($p1)]);
                sicurezza_log('utente', (string)$io['username'], (int)$io['id'], "creato $nome ($ruolo)");
                flash('success', 'Utente creato: può entrare da ' . cms_base() . '/admin/login.php.');
            }
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
    header('Location: utenti.php' . (($_POST['azione'] ?? '') === 'profilo' && $id ? '?modifica=' . $id . '#profilo-autore' : ''));
    exit;
}

/**
 * UX 2026-11 (punto 10 deciso da Danilo): l'ultimo accesso in parole, come lo si dice: "oggi alle 12:17", "ieri alle 9:05",
 * "lunedi alle 18:40" nell'ultima settimana, poi "26/10/2026 alle 14:05". Prima: "2026-11-01 12:17", che andava a capo a meta.
 */
function utenti_quando(string $d): string {
    $t = strtotime($d);
    if (!$t) return $d;
    $ora = date('G:i', $t);
    $giorni = (int)floor((strtotime('today') - strtotime(date('Y-m-d', $t))) / 86400);
    if ($giorni <= 0) return 'oggi alle ' . $ora;
    if ($giorni === 1) return 'ieri alle ' . $ora;
    if ($giorni < 7) return ['domenica', 'lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato'][(int)date('w', $t)] . ' alle ' . $ora;
    return date('d/m/Y', $t) . ' alle ' . $ora;
}

sicurezza_schema();
$utenti = db()->query('SELECT id, username, email, display_name, role, last_login, created_at, totp_attivo FROM ' . tbl('users') . ' ORDER BY username')->fetchAll();
// 3.16.2: nella demo i visitatori non vedono il primo utente (chi ha installato la demo): né nell'elenco né in Modifica.
if (function_exists('demo_utenti_nascosti') && ($_nasc = demo_utenti_nascosti())) $utenti = array_values(array_filter($utenti, fn($u) => !in_array((int)$u['id'], $_nasc, true)));
$sessioniPer = [];
foreach (db()->query('SELECT utente_id, COUNT(*) n FROM ' . tbl('sicurezza_sessioni') . ' GROUP BY utente_id')->fetchAll() as $r) $sessioniPer[(int)$r['utente_id']] = (int)$r['n'];
$pkPer = function_exists('passkey_conta_utenti') ? passkey_conta_utenti() : []; // 3.16.0: quante passkey ha ciascuno
$modifica = isset($_GET['modifica']) ? array_values(array_filter($utenti, fn($u) => (int)$u['id'] === (int)$_GET['modifica']))[0] ?? null : null;
if ($modifica && !isset($ruoliUt[$modifica['role']])) $ruoliUt[$modifica['role']] = ucfirst((string)$modifica['role']) . ' (la sua funzione è spenta)';
require_once __DIR__ . '/includes/admin-header.php';
?>
<link rel="stylesheet" href="<?= pannello_file('assets/css/contenuti.css') ?>">
<?php
// 2.69.0: i commerciali del piano (solo se il ruolo Commerciale c'è, cioè con il CRM acceso) e la finestra "Sblocca" dopo un rifiuto.
if (isset($ruoliUt['commerciale']) && function_exists('limiti_max')):
    $limComm = limiti_max('commerciali'); $limCommN = limiti_commerciali_contati();
    if (!empty($_SESSION['utenti_sblocca'])) { unset($_SESSION['utenti_sblocca']); echo limiti_sblocca('squadra', ['finestra' => true, 'aperta' => true, 'titolo' => 'Più commerciali', 'testo' => limiti_commerciali_messaggio()]); } ?>
<p class="hint" id="ut-commerciali">Commerciali: <b><?= $limCommN ?></b><?= $limComm !== null ? ' di ' . $limComm . ($limComm <= 1 ? ' nel piano gratuito' : '') : '' ?> (l'amministratore non conta).<?php if ($limComm !== null && $limCommN >= $limComm): ?> <a href="<?= h(limiti_url_licenze('squadra')) ?>">Sblocca</a><?php endif; ?></p>
<?php endif; ?>
<div class="ut-griglia"><?php /* UX 2026-11: una colonna sotto 760 px (la tabella finiva in una striscia larga pochi pixel) */ ?>
  <div class="sc-scatola">
    <h3><?= $modifica ? 'Modifica utente' : 'Aggiungi utente' ?></h3>
    <form method="post" class="sc-corpo" autocomplete="off">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $modifica['id'] ?? 0 ?>">
      <label for="ut-username">Nome utente</label><input type="text" id="ut-username" name="username" value="<?= h($modifica['username'] ?? '') ?>" required autocomplete="off">
      <label for="ut-email">Email</label><input type="text" id="ut-email" name="email" value="<?= h($modifica['email'] ?? '') ?>" required>
      <label for="ut-nome">Nome mostrato</label><input type="text" id="ut-nome" name="display_name" maxlength="200" value="<?= h($modifica['display_name'] ?? '') ?>">
      <label for="ut-ruolo">Ruolo</label>
      <select id="ut-ruolo" name="role"><?php foreach ($ruoliUt as $k => $n): ?><option value="<?= h($k) ?>" <?= ($modifica['role'] ?? 'editor') === $k ? 'selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select>
      <div class="hint">Il redattore scrive e pubblica; non vede utenti, impostazioni, aggiornamenti e SQL.<?= $ruoliAiuto !== '' ? ' ' . h($ruoliAiuto) : '' ?></div>
      <label for="ut-password"><?= $modifica ? 'Nuova password (vuota = resta quella)' : 'Password (almeno 12 caratteri)' ?></label><input type="password" id="ut-password" name="password" autocomplete="new-password" <?= $modifica ? '' : 'required' ?>>
      <label for="ut-password2">Ripeti la password</label><input type="password" id="ut-password2" name="password2" autocomplete="new-password">
      <div style="display:flex;gap:.5rem;margin-top:.8rem"><button class="btn btn-primary btn-sm" <?= $sonoAdmin ? '' : 'disabled' ?>><?= $modifica ? 'Salva' : 'Aggiungi' ?></button><?php if ($modifica): ?><a class="btn btn-secondary btn-sm" href="utenti.php">Annulla</a><?php endif; ?></div>
    </form>
  </div>
  <?php if ($modifica && function_exists('autori_tutti')): // 2.64.0: il profilo pubblico dell'autore (includes/autori.php)
    $pa = autori_tutti()[(int)$modifica['id']] ?? [];
    $paSlug = (string)($pa['slug'] ?? '');
    if (preg_match('/^u\d+$/', $paSlug) && empty($pa['attivo'])) $paSlug = ''; ?>
  <div class="sc-scatola" id="profilo-autore">
    <h3>Profilo pubblico dell'autore</h3>
    <form method="post" class="sc-corpo">
      <?= csrf_field() ?>
      <input type="hidden" name="azione" value="profilo">
      <input type="hidden" name="id" value="<?= (int)$modifica['id'] ?>">
      <div class="hint">Chi scrive gli articoli, con nome, foto e competenze: Google lo usa per capire se chi scrive sa di cosa parla. Acceso, esce la pagina dell'autore e negli articoli scelti "Scritto da" con il riquadro in fondo.</div>
      <label style="display:flex;gap:.45rem;align-items:center;margin-top:.6rem"><input type="checkbox" name="attivo" value="1" <?= !empty($pa['attivo']) ? 'checked' : '' ?>> Mostra il profilo sul sito</label>
      <label for="pa-nome">Nome che i lettori vedono</label><input type="text" id="pa-nome" name="nome" maxlength="150" value="<?= h((string)($pa['nome'] ?? ($modifica['display_name'] ?: ''))) ?>">
      <label for="pa-slug">Indirizzo della pagina (vuoto = dal nome)</label><input type="text" id="pa-slug" name="slug" maxlength="100" value="<?= h($paSlug) ?>" placeholder="mario-rossi">
      <div class="hint">La pagina sarà <?= h(cms_sito_base()) ?>/autore/<?= h($paSlug !== '' ? $paSlug : 'nome-cognome') ?>/<?php if (!empty($pa['attivo']) && $paSlug !== ''): ?> · <a href="<?= h(cms_sito_base() . '/autore/' . $paSlug . '/') ?>" target="_blank">Apri la pagina</a><?php endif; ?></div>
      <label for="pa-ruolo">Ruolo o mestiere</label><input type="text" id="pa-ruolo" name="ruolo" maxlength="150" value="<?= h((string)($pa['ruolo'] ?? '')) ?>" placeholder="per esempio: idraulico da vent'anni">
      <label for="pa-foto">Foto</label><input type="text" id="pa-foto" name="foto" maxlength="500" data-immagine value="<?= h((string)($pa['foto'] ?? '')) ?>">
      <label for="pa-bio">Chi è (poche righe)</label><textarea id="pa-bio" name="bio" rows="4" maxlength="3000"><?= h((string)($pa['bio'] ?? '')) ?></textarea>
      <label for="pa-comp">Di cosa si occupa (separate da virgole)</label><input type="text" id="pa-comp" name="competenze" maxlength="1000" value="<?= h((string)($pa['competenze'] ?? '')) ?>" placeholder="impianti idraulici, caldaie, risparmio energetico">
      <label for="pa-cred">Titoli e attestati (uno per riga)</label><textarea id="pa-cred" name="credenziali" rows="3" maxlength="1000"><?= h((string)($pa['credenziali'] ?? '')) ?></textarea>
      <label for="pa-prof">Profili sul web (uno per riga, con https://)</label><textarea id="pa-prof" name="profili" rows="3" maxlength="6000" placeholder="https://www.linkedin.com/in/..."><?= h((string)($pa['profili'] ?? '')) ?></textarea>
      <div style="margin-top:.8rem"><button class="btn btn-primary btn-sm" <?= $sonoAdmin ? '' : 'disabled' ?>>Salva il profilo</button></div>
    </form>
  </div>
  <?php endif; ?>
  <div class="admin-table-wrap ct-tabella">
    <table>
      <thead><tr><th>Utente</th><th>Email</th><th>Ruolo</th><th>Ultimo accesso</th><th>2FA</th><th>Impronta o volto</th><th>Sessioni</th></tr></thead>
      <tbody>
      <?php foreach ($utenti as $u): ?>
        <tr class="ct-riga">
          <td class="ct-titolo"><a class="ct-nome" href="utenti.php?modifica=<?= $u['id'] ?>"><?= h($u['display_name'] ?: $u['username']) ?></a> <span class="ct-muto">(<?= h($u['username']) ?>)</span><?= (int)$u['id'] === (int)$io['id'] ? ' <span class="badge ct-badge-home">sei tu</span>' : '' ?>
            <div class="ct-azioni"><a href="utenti.php?modifica=<?= $u['id'] ?>">Modifica</a>
              <?php if ($sonoAdmin && (int)$u['id'] !== (int)$io['id']): ?><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="azione" value="elimina"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button type="submit" class="ct-rosso" data-conferma="Eliminare l'accesso di <?= h(($u['username'])) ?>?">Elimina</button></form><?php endif; ?>
            </div></td>
          <td class="ct-muto"><?= h($u['email']) ?></td>
          <td class="ct-muto"><?= h($ruoliUt[$u['role']] ?? ucfirst((string)$u['role'])) ?></td>
          <td class="ct-muto ct-quando"><?= $u['last_login'] ? h(utenti_quando((string)$u['last_login'])) : 'mai' ?></td>
          <td class="ct-muto"><?= !empty($u['totp_attivo']) ? '<span class="badge badge-published">attivo</span>' : 'no' ?>
            <?php if ($sonoAdmin && !empty($u['totp_attivo']) && (int)$u['id'] !== (int)$io['id']): ?><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="azione" value="azzera_2fa"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button type="submit" class="ct-rosso" data-conferma="Azzerare il secondo fattore di questo utente? Serve se ha perso il telefono.">azzera</button></form><?php endif; ?></td>
          <td class="ct-muto"><?php $pkN = (int)($pkPer[(int)$u['id']] ?? 0); echo $pkN ? '<span class="badge badge-published">' . $pkN . ($pkN === 1 ? ' dispositivo' : ' dispositivi') . '</span>' : 'no'; ?>
            <?php if ($sonoAdmin && $pkN > 0): ?><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="azione" value="passkey_togli_tutte"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button type="submit" class="ct-rosso" data-conferma="Togliere i dispositivi di <?= h($u['username']) ?>? Serve se ha perso il telefono: non entrerà più con l'impronta finché non ne aggiunge uno nuovo. Nome utente e password restano." data-conferma-ok="Togli i dispositivi" data-conferma-pericolo>togli</button></form><?php endif; ?></td>
          <td class="ct-muto"><?= (int)($sessioniPer[(int)$u['id']] ?? 0) ?>
            <?php if ($sonoAdmin): ?><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="azione" value="esci_tutti"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button type="submit" class="ct-rosso" data-conferma="Chiudere tutte le sessioni di questo utente?">esci da tutti</button></form><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
