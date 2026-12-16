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
 * 3.14.0 (prova-3140.js, attacchi-3140.js). L'orologio degli invii si sposta con la variabile INVII_ADESSO ("AAAA-MM-GG HH:MM:SS"),
 * che diventa CMS_INVII_ADESSO:
 *   campagna <sito|chiave spazio> <nome> [tutti|tag:<nome>|tagid:<id>]  una campagna pronta (oggetto e testo): stampa l'id
 *   ripeti <id> '<regola json>'      la fa ripetere (nl_per_imposta): '' o il messaggio
 *   ripeti-cambia <id> <pausa|riprendi|ferma>
 *   per-giro                         solo il giro delle ricorrenti (nl_per_giro)
 *   prossime '<regola json>' <dopo> <n>  le prossime n date della regola dopo "AAAA-MM-GG HH:MM:SS"
 *   attributo-data <NOME>            crea (se manca) un attributo di tipo data: stampa l'id
 *   valore <email> <prop> <NOME> <AAAA-MM-GG>  scrive la data al contatto
 *   flusso <sito|chiave spazio> <nome> '<inneschi json>'  un'automazione attiva con una email: stampa l'id
 *   inneschi '<json>'                gli inneschi come li tiene il salvataggio (nl_inneschi_validi)
 *   aut-date                         solo il giro delle date (nl_aut_date)
 *   tag-id <nome> <sito|chiave spazio>  l'id del tag di quel proprietario
 *   limite-spazio <chiave> <contatti> <ora> <mese>  i limiti dello spazio ('' = quelli del sito): '' o il messaggio
 *   uso <chiave> | resto <chiave> | registro [AAAA-MM]
 *   avvisi-aggiungi <url> <eventi,separati>  un indirizzo da avvisare: stampa il segreto
 *   avvisi-forza <url> <eventi>      scrive l'indirizzo senza controllarlo: stampa il segreto
 *   conta <id>                       quanti contatti riceverebbero la campagna adesso
 *   esci <email> <prop> | rimbalza <email> <prop> | spam <email> <prop>
 */
[$dir, $cmd] = array_pad(array_slice($argv, 1, 2), 2, '');
$arg = array_slice($argv, 3);
if ($dir === '' || $cmd === '') { fwrite(STDERR, "uso: spazi-cli.php <cartella CMS> <comando>\n"); exit(2); }
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
if (is_string(getenv('INVII_ADESSO')) && getenv('INVII_ADESSO') !== '') define('CMS_INVII_ADESSO', getenv('INVII_ADESSO'));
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
case 'campagna':
    $spazi();
    $p = ($arg[0] ?? 'sito') === 'sito' ? 0 : (int)(spazio_da_chiave($arg[0])['id'] ?? -1);
    if ($p < 0) $esci(0);
    $r = newsletter_campagna_crea($arg[1] ?? 'Prova');
    $d = (string)($arg[2] ?? 'tutti');
    $tag = 0;
    if (str_starts_with($d, 'tag:')) $tag = (int)nl_prop_con($p, fn() => newsletter_tag_trova(substr($d, 4)));
    if (str_starts_with($d, 'tagid:')) $tag = (int)substr($d, 6);
    db()->prepare('UPDATE ' . tbl('newsletter_campagne') . " SET oggetto = ?, corpo = ?, editor = 'semplice', proprietario_id = ?, prop_dest = ?, tag_dest = ?, link_web = 0, link_preferenze = 0, utm = 0 WHERE id = ?")
        ->execute(['Il promemoria di ' . ($arg[1] ?? 'prova'), "Ciao {nome},\n\nil promemoria del mese.", $p, $p ? json_encode($tag ? ['tipo' => 'tag', 'tag' => $tag] : ['tipo' => 'tutti']) : '', !$p && $tag ? (string)$tag : '', $r]);
    $esci($r);
case 'ripeti':
    $regola = nl_per_regola(json_decode($arg[1] ?? '', true) ?: []);
    $esci(is_array($regola) ? nl_per_imposta((int)$arg[0], $regola) : $regola);
case 'ripeti-cambia': $esci(nl_per_cambia((int)$arg[0], (string)($arg[1] ?? '')));
case 'per-giro': $spazi(); $esci(nl_per_giro());
case 'prossime':
    $regola = nl_per_regola(json_decode($arg[0] ?? '', true) ?: []);
    if (!is_array($regola)) $esci($regola);
    $t = strtotime($arg[1] ?? 'now'); $out = [];
    for ($i = 0; $i < (int)($arg[2] ?? 5) && ($t = nl_per_prossima($regola, $t)) !== null; $i++) $out[] = date('Y-m-d H:i', $t);
    $esci($out);
case 'attributo-data':
    $n = newsletter_attributo_nome($arg[0] ?? 'DATA_PROVA');
    if (!isset(newsletter_attributi(true)[$n])) newsletter_attributo_crea(['nome' => $n, 'tipo' => 'date', 'etichetta' => 'Data di prova']);
    $esci((int)(newsletter_attributi(true)[$n]['id'] ?? 0));
case 'valore':
    $st = db()->prepare('SELECT id FROM ' . tbl('newsletter_iscritti') . ' WHERE email = ? AND proprietario_id = ?');
    $st->execute([mb_strtolower($arg[0] ?? ''), (int)($arg[1] ?? 0)]);
    $esci(newsletter_valori_salva((int)$st->fetchColumn(), [($arg[2] ?? '') => ($arg[3] ?? '')], false));
case 'flusso':
    $spazi();
    $p = ($arg[0] ?? 'sito') === 'sito' ? 0 : (int)(spazio_da_chiave($arg[0])['id'] ?? -1);
    $g = ['nodi' => [['id' => 0, 'tipo' => 'innesco', 'x' => 40, 'y' => 40, 'dati' => []], ['id' => 1, 'tipo' => 'email', 'x' => 40, 'y' => 160, 'dati' => ['oggetto' => 'Dal flusso ' . ($arg[1] ?? ''), 'editor' => 'semplice', 'corpo' => 'Ciao {nome}, un saluto.']]],
        'archi' => [['da' => 0, 'uscita' => 'poi', 'a' => 1]]];
    $id = newsletter_flusso_salva(0, ['nome' => $arg[1] ?? 'Prova', 'stato' => 'inattiva', 'inneschi' => [['tipo' => 'mano', 'id' => 0]], 'grafo' => $g]);
    db()->prepare('UPDATE ' . tbl('newsletter_flussi') . " SET proprietario_id = ?, stato = 'attiva', attivo = 1, inneschi = ?, innesco = ?, innesco_id = ? WHERE id = ?")
        ->execute([$p, json_encode($inn = nl_inneschi_validi(json_decode($arg[2] ?? '[]', true) ?: [])), (string)($inn[0]['tipo'] ?? 'mano'), (int)($inn[0]['id'] ?? 0), $id]);
    $esci($id);
case 'inneschi': $esci(nl_inneschi_validi(json_decode($arg[0] ?? '[]', true) ?: []));
case 'aut-date': $spazi(); $esci(nl_aut_date());
case 'tag-id':
    $spazi();
    $p = ($arg[1] ?? 'sito') === 'sito' ? 0 : (int)(spazio_da_chiave($arg[1])['id'] ?? -1);
    $st = db()->prepare('SELECT id FROM ' . tbl('newsletter_tag') . ' WHERE nome = ? AND proprietario_id = ?');
    $st->execute([$arg[0] ?? '', $p]);
    $esci((int)$st->fetchColumn());
case 'limite-spazio':
    $spazi();
    $s = spazio_da_chiave($arg[0] ?? '');
    $esci($s ? spazi_limiti_spazio_salva((int)$s['id'], ['contatti' => $arg[1] ?? '', 'ora' => $arg[2] ?? '', 'mese' => $arg[3] ?? '']) : 'nessuno');
case 'uso': $spazi(); $s = spazio_da_chiave($arg[0] ?? ''); $esci($s ? spazi_uso((int)$s['id']) : null);
case 'resto': $spazi(); $s = spazio_da_chiave($arg[0] ?? ''); $esci($s ? spazi_resto((int)$s['id']) : null);
case 'registro': $spazi(); $esci(spazi_registro($arg[0] ?? date('Y-m')));
case 'avvisi-aggiungi':
    require_once $dir . '/includes/integrazioni-avvisi.php';
    $esci(integrazioni_avvisi_aggiungi($arg[0] ?? '', array_filter(explode(',', $arg[1] ?? ''))));
case 'avvisi-forza':
    // come avvisi-aggiungi ma senza il controllo dell'indirizzo (per gli attacchi: l'indirizzo non deve rispondere)
    require_once $dir . '/includes/integrazioni-avvisi.php';
    $seg = integrazioni_avvisi_segreto_nuovo();
    integrazioni_avvisi_salva([['id' => bin2hex(random_bytes(6)), 'url' => $arg[0] ?? 'https://ricevi.esempio.it/', 'segreto' => integrazioni_cifra($seg), 'eventi' => array_values(array_filter(explode(',', $arg[1] ?? ''))), 'creato' => date('Y-m-d H:i:s')]]);
    $esci(['segreto' => $seg]);
case 'conta':
    $c = newsletter_campagna((int)($arg[0] ?? 0));
    $esci($c ? newsletter_campagna_conta($c) : null);
case 'esci': case 'rimbalza': case 'spam':
    $st = db()->prepare('SELECT id FROM ' . tbl('newsletter_iscritti') . ' WHERE email = ? AND proprietario_id = ?');
    $st->execute([mb_strtolower($arg[0] ?? ''), (int)($arg[1] ?? 0)]);
    $id = (int)$st->fetchColumn();
    if ($cmd === 'esci') newsletter_esci($id); elseif ($cmd === 'rimbalza') newsletter_rimbalzato($id, '550 casella che non esiste'); else newsletter_segnala_spam($id);
    $esci($id);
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
