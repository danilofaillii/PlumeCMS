<?php
/**
 * 3.6.0: aiuti da riga di comando per prova-360-b.js, attacchi-360-b.js e le schermate del capitolo 58. Mai nel prodotto.
 * uso: php prove/integrazioni-cli.php <cartella CMS> <comando> [argomenti]
 *   locale <host:porta>|via          scrive (o toglie) CMS_WEBHOOK_LOCALE nel config.local.php del sito di prova
 *   chiave <nome> <permessi,separati> crea una chiave come dal pannello e la stampa: {id, chiave}
 *   revoca <id>                      revoca una chiave
 *   accoda <url> <evento> <id> [segreto] [canale]   integrazioni_webhook_accoda(): stampa l'id della coda (0 = rifiutato)
 *   giro                             un giro della coda (come il cron frequente): la riga del log
 *   anticipa                         i tentativi in attesa diventano dovuti adesso (il tempo che passa)
 *   coda                             le righe della coda (il segreto com'è nel database, cifrato)
 *   registro [n]                     le ultime n righe del registro (di partenza 50)
 *   invecchia <giorni>               registro e invii finiti indietro di N giorni, poi la pulizia del giro: {tolte}
 *   pulizia                          integrazioni_pulizia()
 *   tentativi                        svuota sicurezza_tentativi (dopo gli attacchi e i limiti di frequenza)
 *   contatto <email>                 il contatto con stato, liste, tag, consensi e storia
 *   blocca <email>                   crea il contatto (se manca) e lo mette in lista nera (si è disiscritto)
 *   attributo <NOME>                 crea l'attributo di testo NOME se manca
 *   lista <nome>                     crea la lista se manca: stampa l'id
 *   tag-id <nome>                    l'id del tag (0 se non c'è)
 *   corso <titolo> <email membro> <password> [tag]   accende Area riservata e Corsi, un corso pubblicato con due lezioni e un membro attivo: {corso, membro, slug, lezioni}
 *   completa <email membro> <corso> <si|no> <n lezione>   segna una lezione come da browser (corsi_completa)
 *   pulisci                          toglie chiavi, registro, coda e i contatti @prova360.it
 *   registra-segreti                 una riga del registro con dati pieni di segreti: stampa la riga salvata
 *   sql "<query>"                    righe in JSON ({p} diventa il prefisso)
 */
[$dir, $cmd] = array_pad(array_slice($argv, 1, 2), 2, '');
$arg = array_slice($argv, 3);
if ($dir === '' || $cmd === '') { fwrite(STDERR, "uso: integrazioni-cli.php <cartella CMS> <comando>\n"); exit(2); }
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$cfg = $dir . '/includes/config.local.php';
if ($cmd === 'locale') {
    $t = (string)file_get_contents($cfg);
    $t = (string)preg_replace("~\ndefine\('CMS_WEBHOOK_LOCALE'[^\n]*~", '', $t);
    if (($arg[0] ?? 'via') !== 'via') $t = rtrim(preg_replace('/\?>\s*$/', '', $t)) . "\ndefine('CMS_WEBHOOK_LOCALE', '" . addslashes($arg[0]) . "');\n";
    file_put_contents($cfg, $t);
    echo json_encode(['ok' => true]), "\n";
    exit;
}
require $dir . '/includes/config.php';
require_once $dir . '/includes/integrazioni.php';
$esci = function ($x) { echo json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; exit; };
$nl = function () use ($dir) {
    require_once $dir . '/includes/newsletter.php';
    require_once $dir . '/includes/newsletter-contatti.php';
    require_once $dir . '/includes/newsletter-tag.php';
    if (is_file($dir . '/includes/newsletter-flussi.php')) require_once $dir . '/includes/newsletter-flussi.php';
    newsletter_schema();
};
switch ($cmd) {
case 'chiave': $esci(integrazioni_chiave_crea($arg[0] ?? 'Prova', array_filter(explode(',', $arg[1] ?? '')), 'prova'));
case 'revoca': $esci(['revocata' => integrazioni_chiave_revoca((int)($arg[0] ?? 0), 'prova')]);
case 'accoda':
    $esci(['id' => integrazioni_webhook_accoda($arg[4] ?? 'webhook:prova', $arg[0] ?? '', $arg[3] ?? 'segreto-di-prova-360', $arg[1] ?? 'prova', ['ciao' => 'Bottega Rossi', 'numero' => 7, 'accento' => 'perché è così'], $arg[2] ?? '')]);
case 'giro': $esci(['log' => integrazioni_coda_giro(50, 30.0)]);
case 'anticipa':
    integrazioni_schema();
    $esci(['righe' => db()->exec('UPDATE ' . tbl('integrazioni_coda') . " SET prossimo = DATE_SUB(NOW(), INTERVAL 1 SECOND) WHERE stato = 'attesa'")]);
case 'coda': integrazioni_schema(); $esci(db()->query('SELECT * FROM ' . tbl('integrazioni_coda') . ' ORDER BY id')->fetchAll());
case 'registro': integrazioni_schema(); $esci(db()->query('SELECT * FROM ' . tbl('integrazioni_registro') . ' ORDER BY id DESC LIMIT ' . max(1, (int)($arg[0] ?? 50)))->fetchAll());
case 'invecchia':
    integrazioni_schema();
    $g = max(1, (int)($arg[0] ?? 100));
    db()->exec('UPDATE ' . tbl('integrazioni_registro') . " SET creato = DATE_SUB(creato, INTERVAL $g DAY)");
    db()->exec('UPDATE ' . tbl('integrazioni_coda') . " SET aggiornato = DATE_SUB(aggiornato, INTERVAL $g DAY) WHERE stato IN ('inviato', 'fallito')");
    $esci(['log' => integrazioni_pulizia()]);
case 'pulizia': $esci(['log' => integrazioni_pulizia()]);
case 'tentativi':
    require_once $dir . '/includes/sicurezza.php'; sicurezza_schema();
    $esci(['tolte' => db()->exec('DELETE FROM ' . tbl('sicurezza_tentativi'))]);
case 'contatto':
    $nl();
    $id = newsletter_id_da_email(mb_strtolower($arg[0] ?? ''));
    if (!$id) $esci(null);
    $c = newsletter_contatto($id);
    $st = db()->prepare('SELECT tipo, testo FROM ' . tbl('newsletter_consensi') . ' WHERE contatto_id = ? ORDER BY id'); $st->execute([$id]);
    $so = db()->prepare('SELECT tipo, dettaglio FROM ' . tbl('newsletter_storia') . ' WHERE contatto_id = ? ORDER BY id'); $so->execute([$id]);
    $esci(['id' => $id, 'email' => $c['email'], 'nome' => $c['nome'], 'cognome' => $c['cognome'], 'stato' => $c['stato'], 'fonte' => $c['fonte'], 'consenso_at' => $c['consenso_at'],
        'liste' => newsletter_liste_di($id), 'tag' => array_values(newsletter_tag_di($id)), 'valori' => newsletter_valori_di([$id])[$id] ?? [], 'consensi' => $st->fetchAll(), 'storia' => $so->fetchAll()]);
case 'blocca':
    $nl();
    $e = mb_strtolower($arg[0] ?? '');
    $id = newsletter_id_da_email($e);
    if (!$id) { $r = newsletter_contatto_crea(['EMAIL' => $e, 'NOME' => 'Escluso']); $id = (int)($r['id'] ?? 0); }
    $esci(['id' => $id, 'bloccato' => newsletter_contatto_blocca($id, 'unsubscribedViaEmail', 'prova')]);
case 'attributo':
    $nl();
    $n = $arg[0] ?? 'CITTA';
    if (!isset(newsletter_attributi(true)[$n])) $e = newsletter_attributo_crea(['nome' => $n, 'tipo' => 'text', 'etichetta' => ucfirst(strtolower($n)), 'categoria' => 'normal']);
    $esci(['ok' => isset(newsletter_attributi(true)[$n]), 'errore' => $e ?? '']);
case 'lista':
    $nl();
    $n = $arg[0] ?? 'Clienti 360';
    $st = db()->prepare('SELECT id FROM ' . tbl('newsletter_liste') . ' WHERE nome = ?'); $st->execute([$n]);
    if ($id = (int)$st->fetchColumn()) $esci($id);
    db()->prepare('INSERT INTO ' . tbl('newsletter_liste') . ' (nome, creato) VALUES (?, NOW())')->execute([$n]);
    $esci((int)db()->lastInsertId());
case 'tag-id': $nl(); $esci((int)newsletter_tag_trova($arg[0] ?? ''));
case 'corso':
    require_once $dir . '/includes/addon.php';
    if (!in_array('corsi', cms_addon_attivi(), true)) addon_attiva('corsi', true);
    require_once $dir . '/addon/membri/includes/membri.php';
    require_once $dir . '/addon/corsi/includes/corsi.php';
    corsi_schema(); membri_schema();
    $email = mb_strtolower($arg[1] ?? 'membro@prova360.it');
    $m = membri_per_email($email);
    $mid = $m ? (int)$m['id'] : membri_crea($email, 'Giulia Faro', $arg[2] ?? 'Lampone-Verde-2026!', 'attivo');
    $cid = corsi_crea($arg[0] ?? 'Corso di prova 360');
    $mod = corsi_modulo_crea($cid, 'Le basi');
    $l1 = corsi_lezione_crea($cid, $mod, 'Prima lezione');
    $l2 = corsi_lezione_crea($cid, $mod, 'Seconda lezione');
    $c = corsi_leggi($cid);
    corsi_salva($cid, ['titolo' => $c['titolo'], 'slug' => $c['slug'], 'stato' => 'pubblicato', 'accesso' => 'tutti', 'tag' => $arg[3] ?? '']);
    $esci(['corso' => $cid, 'membro' => $mid, 'slug' => corsi_leggi($cid)['slug'], 'lezioni' => [$l1, $l2]]);
case 'completa':
    require_once $dir . '/addon/membri/includes/membri.php';
    require_once $dir . '/addon/corsi/includes/corsi.php';
    $m = membri_per_email(mb_strtolower($arg[0] ?? ''));
    $ls = corsi_lezioni((int)($arg[1] ?? 0));
    $l = $ls[max(0, (int)($arg[3] ?? 1) - 1)] ?? null;
    if (!$m || !$l) $esci(['errore' => 'membro o lezione non trovati']);
    corsi_completa($m, $l, ($arg[2] ?? 'si') === 'si');
    $esci(['ok' => true, 'certificato' => corsi_certificato_di((int)$m['id'], (int)$arg[1]) !== null]);
case 'pulisci':
    integrazioni_schema();
    foreach (['integrazioni_chiavi', 'integrazioni_registro', 'integrazioni_coda'] as $t) db()->exec('DELETE FROM ' . tbl($t));
    save_setting('integrazioni_coda_attesa', '0');
    $nl();
    $ids = db()->query('SELECT id FROM ' . tbl('newsletter_iscritti') . " WHERE email LIKE '%@prova360.it'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ids as $id) foreach (['newsletter_iscritti_liste' => 'iscritto_id', 'newsletter_contatti_tag' => 'contatto_id', 'newsletter_valori' => 'contatto_id', 'newsletter_consensi' => 'contatto_id', 'newsletter_storia' => 'contatto_id', 'newsletter_iscritti' => 'id'] as $t => $col) {
        try { db()->prepare('DELETE FROM ' . tbl($t) . " WHERE $col = ?")->execute([(int)$id]); } catch (Throwable $e) {}
    }
    $esci(['contatti' => count($ids)]);
case 'registra-segreti':
    $id = integrazioni_registra('entrata', 'api:prova', 'ok', 'prova dei segreti', ['chiave' => 'plk_SEGRETISSIMA123456789', 'password' => 'Pw-segreta-1', 'Authorization' => 'Bearer abcdefghijklmnop', 'annidato' => ['token' => 'tok-segreto', 'api_key' => 'k-segreta', 'ok' => 'resta'], 'valore' => 'plk_AltraChiaveSegreta12345', 'lungo' => str_repeat('x', 5000), 'molti' => array_fill(0, 300, 'y')]);
    $st = db()->prepare('SELECT * FROM ' . tbl('integrazioni_registro') . ' WHERE id = ?'); $st->execute([$id]);
    $esci($st->fetch());
case 'sql':
    $q = str_replace('{p}', DB_PREFIX, $arg[0] ?? '');
    $st = db()->query($q);
    $esci($st->columnCount() ? $st->fetchAll() : ['righe' => $st->rowCount()]);
}
fwrite(STDERR, "comando sconosciuto: $cmd\n"); exit(2);
