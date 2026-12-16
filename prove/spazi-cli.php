<?php
/**
 * 3.13.0: aiuti da riga di comando per prova-3130.js, attacchi-3130.js e le schermate del capitolo 101. Mai nel prodotto.
 * uso: php prove/spazi-cli.php <cartella CMS> <comando> [argomenti]
 *   accendi | spegni                 accende o spegne l'addon Spazi dei professionisti
 *   chiave <nome> <permessi,separati> crea una chiave API: {id, chiave}
 *   smtp <porta>                     la posta verso il server finto (mittente sito@esempio.it), limite orario largo
 *   giro                             un giro della newsletter e delle automazioni (come il cron)
 *   anticipa                         le campagne programmate e le attese delle automazioni diventano dovute adesso
 *   sql "<query>"                    righe in JSON ({p} diventa il prefisso)
 *   contatto <email> [proprietario]  la riga del contatto (proprietario 0 = il sito)
 *   sito-contatto <email> [stato]    crea un contatto del sito (di partenza attivo)
 *   tag-sito <email> <tag>           dà un tag a un contatto del sito: {tag}
 *   segmento-tag <nome> <tag>        un segmento del sito "ha il tag": stampa l'id
 *   modello-condiviso <nome>         un modello del sito fatto con l'editor a blocchi, condiviso: stampa l'id
 *   flusso-condiviso <nome>          un'automazione del sito (innesco a mano, una email), condivisa: stampa l'id
 *   flusso-sito                      un'automazione del sito salvata attiva (piano gratuito): stampa lo stato, poi la toglie
 *   limite <nome> <valore>           un limite dell'addon (spazi, contatti, ora)
 *   accesso <chiave spazio> [vai]    il link per entrare, come l'API (senza chiave API): {url}
 *   blocca <email> [prop] [motivo]   lista nera (adminBlocked) o un altro motivo di NL_MOTIVI
 *   tentativi                        svuota sicurezza_tentativi
 *   pulisci                          toglie spazi, contatti degli spazi e campagne degli spazi
 */
[$dir, $cmd] = array_pad(array_slice($argv, 1, 2), 2, '');
$arg = array_slice($argv, 3);
if ($dir === '' || $cmd === '') { fwrite(STDERR, "uso: spazi-cli.php <cartella CMS> <comando>\n"); exit(2); }
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
require_once $dir . '/includes/addon.php';
require_once $dir . '/includes/integrazioni.php';
require_once $dir . '/includes/newsletter.php';
require_once $dir . '/includes/newsletter-contatti.php';
require_once $dir . '/includes/newsletter-tag.php';
require_once $dir . '/includes/newsletter-campagne.php';
require_once $dir . '/includes/newsletter-flussi.php';
require_once $dir . '/includes/newsletter-design.php';
newsletter_schema(); newsletter_flussi_schema(); nd_schema();
$esci = function ($x) { echo json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; exit; };
$spazi = function () use ($dir) { require_once $dir . '/addon/spazi/includes/spazi.php'; spazi_schema(); };
switch ($cmd) {
case 'accendi': $esci(addon_attiva('spazi', true));
case 'spegni': $esci(addon_attiva('spazi', false));
case 'chiave': $esci(integrazioni_chiave_crea($arg[0] ?? 'Prova', array_filter(explode(',', $arg[1] ?? '')), 'prova'));
case 'smtp':
    save_setting('posta_smtp', json_encode(['host' => '127.0.0.1', 'porta' => (int)$arg[0], 'sicurezza' => 'nessuna', 'utente' => '', 'password' => '', 'mittente' => 'sito@esempio.it', 'nome' => 'Sito di prova']));
    save_setting('newsletter_config', json_encode(['per_ora' => 2000, 'per_giorno' => 0, 'rispondi_a' => '']));
    $esci(true);
case 'giro':
    $l = newsletter_invia_giro();
    $f = function_exists('newsletter_flussi_giro') ? newsletter_flussi_giro(500) : [];
    $esci(['newsletter' => $l, 'flussi' => $f]);
case 'anticipa':
    $a = db()->exec('UPDATE ' . tbl('newsletter_campagne') . " SET invio_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE stato = 'programmata'");
    $b = db()->exec('UPDATE ' . tbl('newsletter_corsi') . " SET prossimo = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE stato = 'attivo'");
    $esci(['campagne' => $a, 'cammini' => $b]);
case 'sql':
    $st = db()->query(str_replace('{p}', DB_PREFIX, (string)($arg[0] ?? '')));
    $esci($st->columnCount() ? $st->fetchAll() : $st->rowCount());
case 'contatto':
    $st = db()->prepare('SELECT * FROM ' . tbl('newsletter_iscritti') . ' WHERE email = ? AND proprietario_id = ?');
    $st->execute([mb_strtolower($arg[0] ?? ''), (int)($arg[1] ?? 0)]);
    $esci($st->fetch() ?: null);
case 'sito-contatto':
    $e = mb_strtolower($arg[0] ?? '');
    db()->prepare('INSERT IGNORE INTO ' . tbl('newsletter_iscritti') . " (email, nome, stato, fonte, creato, aggiornato, proprietario_id) VALUES (?, 'Anna', ?, 'prova', NOW(), NOW(), 0)")->execute([$e, $arg[1] ?? 'attivo']);
    $esci(newsletter_id_da_email($e));
case 'tag-sito':
    $id = newsletter_id_da_email(mb_strtolower($arg[0] ?? ''));
    newsletter_tag_aggiungi($id, [$arg[1] ?? 'prova'], 'prova', false);
    $esci(['tag' => newsletter_tag_trova($arg[1] ?? 'prova')]);
case 'segmento-tag':
    require_once $dir . '/includes/newsletter-segmenti.php';
    newsletter_segmenti_schema();
    $tag = newsletter_tag_trova($arg[1] ?? '');
    $regole = ['op' => 'e', 'gruppi' => [['op' => 'e', 'condizioni' => [['campo' => 'tag', 'op' => 'qualsiasi', 'valore' => [(int)$tag]]]]]];
    db()->prepare('INSERT INTO ' . tbl('newsletter_segmenti') . ' (nome, condizioni, creato, aggiornato) VALUES (?, ?, NOW(), NOW())')->execute([$arg[0] ?? 'Prova', json_encode($regole)]);
    $esci((int)db()->lastInsertId());
case 'modello-condiviso':
    $id = nd_modello_crea($arg[0] ?? 'Modello condiviso', nd_design_vuoto(), ['attivo' => 1, 'oggetto' => 'Novità dallo studio']);
    db()->prepare('UPDATE ' . tbl('newsletter_modelli') . ' SET condiviso = 1 WHERE id = ?')->execute([$id]);
    $esci($id);
case 'flusso-condiviso':
    $g = ['nodi' => [['id' => 0, 'tipo' => 'innesco', 'x' => 40, 'y' => 40, 'dati' => []], ['id' => 1, 'tipo' => 'email', 'x' => 40, 'y' => 160, 'dati' => ['oggetto' => 'Benvenuto nello studio', 'editor' => 'blocchi', 'design' => nd_json(nd_design_vuoto())]]],
        'archi' => [['da' => 0, 'uscita' => 'poi', 'a' => 1]]];
    $id = newsletter_flusso_salva(0, ['nome' => $arg[0] ?? 'Benvenuto', 'stato' => 'inattiva', 'inneschi' => [['tipo' => 'mano', 'id' => 0]], 'grafo' => $g]);
    db()->prepare('UPDATE ' . tbl('newsletter_flussi') . ' SET condiviso = 1 WHERE id = ?')->execute([$id]);
    $esci($id);
case 'flusso-sito':
    // un'automazione del sito che si salva attiva con il piano gratuito: lo stato salvato, poi la toglie
    $g = ['nodi' => [['id' => 0, 'tipo' => 'innesco', 'x' => 40, 'y' => 40, 'dati' => []], ['id' => 1, 'tipo' => 'fine', 'x' => 40, 'y' => 160, 'dati' => []]],
        'archi' => [['da' => 0, 'uscita' => 'poi', 'a' => 1]]];
    db()->exec('UPDATE ' . tbl('newsletter_flussi') . " SET stato = 'in_pausa', attivo = 0 WHERE proprietario_id = 0 AND stato = 'attiva'");
    $id = newsletter_flusso_salva(0, ['nome' => 'P3130 sito', 'stato' => 'attiva', 'inneschi' => [['tipo' => 'mano', 'id' => 0]], 'grafo' => $g]);
    $st = db()->prepare('SELECT stato FROM ' . tbl('newsletter_flussi') . ' WHERE id = ?'); $st->execute([$id]); $stato = $st->fetchColumn();
    db()->prepare('DELETE FROM ' . tbl('newsletter_flussi') . ' WHERE id = ?')->execute([$id]);
    $esci($stato);
case 'limite':
    save_setting('spazi_limite_' . preg_replace('/[^a-z]/', '', $arg[0] ?? ''), (string)(int)($arg[1] ?? 0));
    $esci(true);
case 'accesso':
    $spazi();
    $s = spazio_da_chiave($arg[0] ?? '');
    $esci($s ? spazi_accesso_crea($s, $arg[1] ?? '', []) : null);
case 'blocca':
    $st = db()->prepare('SELECT id FROM ' . tbl('newsletter_iscritti') . ' WHERE email = ? AND proprietario_id = ?');
    $st->execute([mb_strtolower($arg[0] ?? ''), (int)($arg[1] ?? 0)]);
    $esci(newsletter_contatto_blocca((int)$st->fetchColumn(), $arg[2] ?? 'adminBlocked', 'prova'));
case 'tentativi':
    db()->exec('DELETE FROM ' . tbl('sicurezza_tentativi'));
    $esci(true);
case 'pulisci':
    $spazi();
    foreach (db()->query('SELECT id FROM ' . tbl('newsletter_campagne') . ' WHERE proprietario_id > 0')->fetchAll(PDO::FETCH_COLUMN) as $c) newsletter_campagna_elimina((int)$c);
    $ids = db()->query('SELECT id FROM ' . tbl('newsletter_iscritti') . ' WHERE proprietario_id > 0')->fetchAll(PDO::FETCH_COLUMN);
    if ($ids) newsletter_contatti_elimina(array_map('intval', $ids));
    foreach (['spazi', 'spazi_accessi', 'spazi_sessioni'] as $t) db()->exec('DELETE FROM ' . tbl($t));
    foreach (['newsletter_modelli', 'newsletter_flussi', 'newsletter_tag', 'newsletter_sezioni_salvate'] as $t) db()->exec('DELETE FROM ' . tbl($t) . ' WHERE proprietario_id > 0');
    $esci(true);
}
fwrite(STDERR, "comando sconosciuto\n");
exit(2);
