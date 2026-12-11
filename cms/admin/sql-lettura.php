<?php
/**
 * Impostazioni > Database (sola lettura) (3.11.0, richiesta di Danilo: "una pagina per eseguire SQL in sola lettura").
 * Solo amministratore (gli altri ruoli: 403), con la password chiesta di nuovo (vale 15 minuti). Ogni esecuzione, anche
 * rifiutata, va nel registro di Sicurezza. Il motore, con i controlli di sola lettura e le maschere, è includes/sql-lettura.php.
 * Funziona anche senza JavaScript: i moduli si inviano normalmente, le tabelle e le query recenti sono collegamenti.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/sicurezza-html.php';
require_once dirname(__DIR__) . '/includes/sql-lettura.php';

// Un utente entrato che non è amministratore (redattore, ruoli degli addon): 403 secco, per ogni metodo.
if (is_logged_in() && !is_admin()) {
    http_response_code(403);
    sicurezza_log('sql_lettura', (string)($_SESSION['admin_username'] ?? ''), (int)($_SESSION['admin_user_id'] ?? 0), 'rifiutata: la pagina è solo dell\'amministratore');
    echo '<!DOCTYPE html><html lang="it"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Riservato all\'amministratore</title></head><body style="font-family:sans-serif;padding:1.5rem;max-width:40rem"><h1>Questa pagina è riservata all\'amministratore</h1><p>Guardare il database è possibile solo all\'amministratore del sito.</p><p><a href="index.php">Torna alla dashboard</a></p></body></html>';
    exit;
}
require_admin();

$adminTitle = 'Database (sola lettura)';
$io = current_user();
$utente = (string)($_SESSION['admin_username'] ?? '');
$uid = (int)($io['id'] ?? 0);
$errPw = ''; $errQuery = ''; $esito = null; $righe = []; $q = '';

// Una tabella dell'elenco o una query recente nel riquadro (si scrive soltanto: non si esegue).
if (is_string($_GET['tabella'] ?? null)) $q = sqll_query_tabella($_GET['tabella']);
if (is_string($_GET['recente'] ?? null) && ctype_digit($_GET['recente'])) $q = sqll_recenti($uid)[(int)$_GET['recente']] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
    if ($azione === 'conferma') {
        $attesa = sqll_pw_attesa($uid);
        if ($attesa > 0) {
            $errPw = 'Troppe password sbagliate: la pagina resta chiusa ancora ' . max(1, (int)ceil($attesa / 60)) . ' minuti.';
            sqll_registra($utente, $uid, 'password rifiutata: pagina chiusa per troppi errori', '');
        } elseif (sicurezza_password_verifica($io, is_string($_POST['password_admin'] ?? null) ? $_POST['password_admin'] : '')) {
            sqll_pw_giusta($uid);
            sqll_conferma_segna($uid);
            sqll_registra($utente, $uid, 'password confermata: pagina aperta per 15 minuti', '');
            header('Location: sql-lettura.php'); exit;
        } else {
            sqll_pw_sbagliata($uid, $utente);
            sqll_registra($utente, $uid, 'password sbagliata', '');
            $resta = SQLL_PW_MAX - min(SQLL_PW_MAX, (int)(db()->query('SELECT falliti FROM ' . tbl('sicurezza_tentativi') . ' WHERE chiave = ' . db()->quote(sqll_chiave_pw($uid)))->fetchColumn() ?: 0));
            $errPw = $resta > 0 ? 'La password non è giusta. Riprova: dopo altri ' . $resta . ' errori la pagina si chiude per 15 minuti.' : 'La password non è giusta. La pagina resta chiusa per 15 minuti.';
        }
    } elseif ($azione === 'chiudi') {
        sqll_conferma_chiudi();
        sqll_registra($utente, $uid, 'pagina chiusa a mano', '');
        flash('success', 'La pagina del database è chiusa: per riaprirla serve di nuovo la password.');
        header('Location: sql-lettura.php'); exit;
    } elseif ($azione === 'esegui' || $azione === 'csv') {
        $q = is_string($_POST['query'] ?? null) ? $_POST['query'] : '';
        if (!sqll_confermata($uid)) {
            sqll_registra($utente, $uid, 'rifiutata: password non confermata', $q);
            $errPw = 'Per guardare il database conferma prima la tua password.';
        } elseif (!sicurezza_limite('sql-lettura:' . $uid, 60, 60)) {
            sqll_registra($utente, $uid, 'rifiutata: troppe query in un minuto', $q);
            $errQuery = 'Troppe query in un minuto: aspetta un momento e riprova.';
        } elseif (($ctrl = sqll_controlla($q)) !== '') {
            sqll_registra($utente, $uid, 'rifiutata: ' . $ctrl, $q);
            $errQuery = $ctrl;
        } elseif ($azione === 'csv') {
            $tmp = fopen('php://temp/maxmemory:2097152', 'w+');
            fwrite($tmp, "\xEF\xBB\xBF");
            $testata = false;
            $esito = sqll_esegui($q, SQLL_RIGHE_MAX, function (array $r, array $colonne) use ($tmp, &$testata) {
                if (!$testata) { fputcsv($tmp, sicurezza_csv_riga($colonne), ';', '"', ''); $testata = true; }
                fputcsv($tmp, sicurezza_csv_riga(array_map(fn($v) => $v === null ? '' : sqll_cella($v, SQLL_CELLA_CSV), $r)), ';', '"', '');
            });
            if ($esito['errore'] !== '') {
                sqll_registra($utente, $uid, 'CSV non scaricato: errore del database', $q);
                $errQuery = $esito['errore']; $esito = null;
            } else {
                if (!$testata) fputcsv($tmp, sicurezza_csv_riga($esito['colonne']), ';', '"', '');
                sqll_registra($utente, $uid, 'CSV scaricato', $q, $esito['righe']);
                sqll_recenti_aggiungi($uid, $q);
                rewind($tmp);
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="query-' . date('Ymd-His') . '.csv"');
                header('Cache-Control: no-store');
                header('X-Content-Type-Options: nosniff');
                fpassthru($tmp);
                exit;
            }
        } else {
            $esito = sqll_esegui($q, SQLL_RIGHE_MAX, function (array $r) use (&$righe) {
                $righe[] = array_map(fn($v) => $v === null ? null : sqll_cella($v, SQLL_CELLA_MAX), $r);
            });
            if ($esito['errore'] !== '') {
                sqll_registra($utente, $uid, 'errore del database', $q);
                $errQuery = $esito['errore'];
            } else {
                sqll_registra($utente, $uid, 'eseguita', $q, $esito['righe']);
                sqll_recenti_aggiungi($uid, $q);
            }
        }
    }
}

$aperta = sqll_confermata($uid);
$tabelle = $aperta ? sqll_tabelle() : [];
$recenti = $aperta ? sqll_recenti($uid) : [];
$num = fn($n) => number_format((float)$n, 0, ',', '.');
require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.sq-griglia{display:grid;grid-template-columns:minmax(0,1fr) 19rem;gap:1.2rem;align-items:start}
@media (max-width:980px){.sq-griglia{grid-template-columns:minmax(0,1fr)}}
.sq-griglia>*{min-width:0}
.sq-mono,.sq-tab td,.sq-tab th{font-family:var(--font-codice,ui-monospace,SFMono-Regular,Menlo,Consolas,monospace)}
textarea.sq-mono{width:100%;min-height:9rem;font-size:.92rem;line-height:1.45;resize:vertical;tab-size:4}
.sq-azioni{display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;margin-top:.4rem}
.sq-azioni .btn,#sq-conferma .btn,#sq-chiudi .btn{min-height:44px}
.sq-scorri{overflow-x:auto;max-width:100%;border:1px solid var(--border);border-radius:var(--radius);-webkit-overflow-scrolling:touch}
.sq-tab{border-collapse:collapse;font-size:.82rem;min-width:100%;display:table!important;width:auto!important;max-width:none!important}
.sq-tab th,.sq-tab td{padding:.35rem .6rem;border-bottom:1px solid var(--border);text-align:left;vertical-align:top;white-space:pre-wrap;word-break:normal;overflow-wrap:break-word;min-width:6ch}
.sq-tab th{background:var(--fondo-2,var(--surface));position:sticky;top:0;white-space:nowrap}
.sq-null{color:var(--text-muted);font-style:italic}
.sq-maschera{color:var(--text-muted)}
.sq-elenco{list-style:none;margin:0;padding:0;max-height:26rem;overflow-y:auto}
.sq-elenco li{border-bottom:1px solid var(--border)}
.sq-elenco a{display:flex;justify-content:space-between;gap:.5rem;padding:.45rem .2rem;min-height:44px;align-items:center;text-decoration:none;overflow-wrap:anywhere}
.sq-elenco a:hover,.sq-elenco a:focus-visible{background:var(--riga-hover,var(--fondo-2))}
.sq-elenco .sq-quante{color:var(--text-muted);font-size:.8rem;white-space:nowrap}
.sq-recente{font-family:var(--font-codice,ui-monospace,monospace);font-size:.8rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.sq-avviso{border-left:4px solid var(--attenzione-bordo,#b45309);background:var(--attenzione-chiaro,var(--surface));color:var(--text);padding:.8rem 1rem;border-radius:var(--radius);margin:0 0 1.2rem;max-width:62rem}
.sq-stato{margin:.2rem 0 .8rem;font-weight:600}
#sq-conferma>p,#sq-chiudi>p{margin:0 0 .9rem}
</style>

<p style="max-width:62rem;margin:0 0 1rem">Qui puoi <b>guardare</b> i dati del database del sito scrivendo una query SQL: <code>SELECT</code>, <code>SHOW</code>, <code>DESCRIBE</code>, <code>EXPLAIN</code> o <code>WITH</code>. La pagina non cambia niente: una query che scrive, cancella o blocca viene rifiutata prima di partire, e ogni query gira in una transazione di sola lettura, al massimo per <?= SQLL_TEMPO_MS / 1000 ?> secondi.</p>
<div class="sq-avviso" role="note"><b>Serve a guardare, non a cambiare.</b> I risultati possono contenere dati delle persone (nomi, email, telefoni): non condividerli e non lasciarli in giro. Le colonne con password, impronte, token, chiavi e codici segreti compaiono come <b><?= SQLL_MASCHERA ?></b>, anche nel CSV. Ogni query resta nel registro di Sicurezza con il tuo nome.</div>

<?php if (!$aperta): ?>
<form method="post" class="form-card" id="sq-conferma" style="max-width:34rem"><?= csrf_field() ?>
  <h3>Conferma la tua password</h3>
  <p>Prima di aprire il database ti chiedo di nuovo la password: così, se qualcuno trova il pannello aperto, non può leggere i dati. La conferma vale <?= SQLL_CONFERMA_SECONDI / 60 ?> minuti.</p>
  <div class="form-group"><label for="sq-password">La tua password</label>
    <input type="password" id="sq-password" name="password_admin" required autocomplete="current-password"<?= $errPw !== '' ? ' aria-invalid="true" aria-describedby="sq-errore-pw"' : '' ?>>
    <?php if ($errPw !== ''): ?><p class="errore-campo" id="sq-errore-pw" role="alert"><?= h($errPw) ?></p><?php endif; ?></div>
  <button type="submit" name="azione" value="conferma" class="btn btn-primary">Apri il database</button>
</form>
<?php else: ?>
<div class="sq-griglia">
  <div>
    <form method="post" class="form-card" id="sq-modulo"><?= csrf_field() ?>
      <h3>La query</h3>
      <div class="form-group"><label for="sq-query">Scrivi una query che legge (una sola istruzione)</label>
        <textarea id="sq-query" name="query" class="sq-mono" rows="8" spellcheck="false" autocomplete="off" autocapitalize="off" data-sempre-protetto aria-describedby="sq-aiuto<?= $errQuery !== '' ? ' sq-errore' : '' ?>"<?= $errQuery !== '' ? ' aria-invalid="true"' : '' ?> placeholder="per esempio: SELECT id, title FROM <?= h(DB_PREFIX) ?>pages LIMIT 20"><?= h($q) ?></textarea>
        <?php if ($errQuery !== ''): ?><p class="errore-campo" id="sq-errore" role="alert"><?= h($errQuery) ?></p><?php endif; ?>
        <p class="hint" id="sq-aiuto">Le tabelle del sito cominciano con <code><?= h(DB_PREFIX) ?></code>: le trovi nell'elenco qui accanto. Mostro al massimo <?= SQLL_RIGHE_MAX ?> righe e <?= SQLL_CELLA_MAX ?> caratteri per cella.</p></div>
      <div class="sq-azioni">
        <button type="submit" name="azione" value="esegui" class="btn btn-primary">Esegui la query</button>
        <button type="submit" name="azione" value="csv" class="btn btn-secondary">Scarica il risultato in CSV</button>
      </div>
    </form>

    <?php if ($esito && $esito['errore'] === ''): ?>
    <section class="form-card" id="sq-risultato" style="margin-top:1.2rem"><h3>Il risultato</h3>
      <p class="sq-stato" role="status" id="sq-conta"><?= $esito['righe'] === 1 ? '1 riga' : $num($esito['righe']) . ' righe' ?> in <?= h(number_format($esito['ms'], 1, ',', '.')) ?> millisecondi<?= $esito['altre'] ? ': ci sono altre righe, mostro le prime ' . SQLL_RIGHE_MAX . ' (filtra con WHERE o usa LIMIT)' : '' ?>.</p>
      <?php if ($esito['tutto'] !== ''): ?><p class="hint" id="sq-tutto"><?= h($esito['tutto']) ?></p>
      <?php elseif ($esito['nascoste'] > 0): ?><p class="hint" id="sq-nascoste"><?= $num($esito['nascoste']) ?> <?= $esito['nascoste'] === 1 ? 'valore è nascosto' : 'valori sono nascosti' ?> con <?= SQLL_MASCHERA ?>: contengono password, codici o chiavi.</p><?php endif; ?>
      <?php if (!$esito['colonne']): ?><p>La query non restituisce colonne.</p>
      <?php elseif (!$righe): ?><p>La query non ha trovato righe. Prova a togliere un filtro (WHERE) o a guardare la tabella intera dall'elenco.</p>
      <?php else: ?>
      <div class="sq-scorri" tabindex="0" role="region" aria-label="Il risultato della query (scorre di lato)">
        <table class="sq-tab" data-no-schede><thead><tr><?php foreach ($esito['colonne'] as $c): ?><th scope="col"><?= h($c) ?></th><?php endforeach; ?></tr></thead><tbody>
        <?php foreach ($righe as $r): ?><tr><?php foreach ($r as $v): ?><td><?php if ($v === null): ?><span class="sq-null">NULL</span><?php elseif ($v === SQLL_MASCHERA): ?><span class="sq-maschera" aria-label="nascosto"><?= SQLL_MASCHERA ?></span><?php else: ?><?= h((string)$v) ?><?php endif; ?></td><?php endforeach; ?></tr><?php endforeach; ?>
        </tbody></table>
      </div>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <details class="pn-aiuto" style="margin-top:1.2rem"><summary>Esempi di query</summary>
      <ul>
        <li>Le ultime 20 pagine: <code>SELECT id, title, status FROM <?= h(DB_PREFIX) ?>pages ORDER BY id DESC LIMIT 20</code></li>
        <li>Quanti articoli per stato: <code>SELECT status, COUNT(*) FROM <?= h(DB_PREFIX) ?>articles GROUP BY status</code></li>
        <li>Le colonne di una tabella: <code>DESCRIBE <?= h(DB_PREFIX) ?>users</code></li>
        <li>Le tabelle con il loro peso: <code>SHOW TABLE STATUS</code></li>
      </ul>
      <p>Non si possono usare INSERT, UPDATE, DELETE, DROP, ALTER, CREATE e le altre istruzioni che cambiano il database, né più istruzioni insieme, né funzioni che fanno aspettare il server o leggono i suoi file.</p>
    </details>
  </div>

  <aside>
    <section class="form-card" id="sq-tabelle"><h3>Le tabelle del sito</h3>
      <p class="hint">Un clic scrive nel riquadro la query per guardare le prime 50 righe.</p>
      <?php if (!$tabelle): ?><p>Non trovo tabelle con il prefisso <code><?= h(DB_PREFIX) ?></code>.</p>
      <?php else: ?><ul class="sq-elenco"><?php foreach ($tabelle as $t): ?>
        <li><a href="sql-lettura.php?tabella=<?= h(rawurlencode($t['nome'])) ?>"><span><?= h($t['nome']) ?></span><?php if ($t['vista']): ?><span class="sq-quante">vista</span><?php endif; ?></a></li>
      <?php endforeach; ?></ul><?php endif; ?>
    </section>
    <section class="form-card" id="sq-recenti" style="margin-top:1.2rem"><h3>Le tue query recenti</h3>
      <?php if (!$recenti): ?><p>Ancora nessuna: le query che esegui compaiono qui (le ultime <?= SQLL_RECENTI ?>), e un clic le rimette nel riquadro.</p>
      <?php else: ?><ul class="sq-elenco"><?php foreach ($recenti as $i => $r): ?>
        <li><a href="sql-lettura.php?recente=<?= (int)$i ?>" title="<?= h(mb_substr($r, 0, 300)) ?>"><span class="sq-recente"><?= h(mb_substr($r, 0, 200)) ?></span></a></li>
      <?php endforeach; ?></ul><?php endif; ?>
    </section>
    <form method="post" class="form-card" id="sq-chiudi" style="margin-top:1.2rem"><?= csrf_field() ?>
      <h3>Accesso al database</h3>
      <p>La password confermata vale ancora <?= sqll_conferma_minuti($uid) === 1 ? '1 minuto' : sqll_conferma_minuti($uid) . ' minuti' ?>.</p>
      <button type="submit" name="azione" value="chiudi" class="btn btn-secondary">Chiudi adesso</button>
    </form>
  </aside>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/admin-footer.php';
