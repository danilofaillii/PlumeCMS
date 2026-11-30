<?php
/**
 * Aiuti da riga di comando per prova-crm.js e attacchi-crm.js (addon CRM, 2.49.0), su un CMS installato. Mai nel prodotto.
 * uso: php prove/crm-interno-cli.php <cartella CMS> <comando> [argomenti]
 *   sql "<query>"              righe in JSON ({p} diventa il prefisso delle tabelle)
 *   accendi | spegni           l'addon CRM (addon_attiva)
 *   smtp <porta>               la posta verso il server finto, limite orario largo
 *   utente <nome> <ruolo> <pw> crea (o aggiorna) un utente con quel ruolo; l'id
 *   semina                     dati veri per la cronologia: un iscritto con aperture, clic, form, tag; ritorna gli id in JSON
 *   eventi <id> <tipo> <n> [giorni fa]   n eventi apertura|clic (campagna 0, flusso 0) per il contatto
 *   punteggio [id]             crm_punteggio_ricalcola; il numero dei cambiati
 *   cron                       il giro di ogni giorno dell'addon (punteggio e promemoria del mattino)
 *   giro                       un giro della newsletter (campagne e automazioni)
 *   flusso <json>              newsletter_flusso_salva(0, json): l'id o {errore}
 *   conta <json regole>        newsletter_regole_conta: il numero dei contatti, o l'errore
 *   campagna <oggetto> <lista> crea una campagna in bozza verso la lista e la fa partire; l'id
 * 2.50.0:
 *   imap <porta> [utente] [password] [cartella]   la casella del CRM verso il server IMAP finto (sicurezza nessuna), accesa
 *   imap-giro                  un giro della casella (crm_imap_giro); la riga del registro
 *   imap-cfg                   le impostazioni della casella (senza la password)
 *   mime <file .eml>           il messaggio letto da crm_mime(): testo, oggetto, mittente, automatica
 *   spesso                     il giro frequente dell'addon (casella, promemoria, importazioni)
 *   promemoria                 crm_promemoria_appuntamenti()
 *   feed <id utente>           il link del calendario personale (creato se manca)
 *   imposta <chiave> [valore]  save_setting (senza valore: la toglie)
 * 2.51.0:
 *   prenotazioni accendi|spegni   l'addon Prenotazioni (per il calendario unico con l'Agenda)
 *   esporta                    l'esportazione dei contatti della newsletter con tutte le colonne (anche quelle del CRM): il CSV
 *   corsi <id contatto>        i cammini del contatto nelle automazioni (flusso, stato, passo) con l'ultima riga del registro
 */
[$dir, $cmd] = array_pad(array_slice($argv, 1, 2), 2, '');
$arg = array_slice($argv, 3);
if ($dir === '' || $cmd === '') { fwrite(STDERR, "uso: crm-interno-cli.php <cartella CMS> <comando>\n"); exit(2); }
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
require_once $dir . '/includes/sicurezza.php';
require_once $dir . '/includes/newsletter.php';
require_once $dir . '/includes/newsletter-tag.php';
require_once $dir . '/includes/newsletter-segmenti.php';
require_once $dir . '/includes/addon.php';
newsletter_schema();
newsletter_flussi_schema();
newsletter_tag_schema();
newsletter_segmenti_schema();
$crm = function () use ($dir) { require_once $dir . '/addon/crm/includes/agganci.php'; crm_tabelle_ok(); };
$out = null;
switch ($cmd) {
    case 'sql':
        $q = str_replace('{p}', DB_PREFIX, (string)$arg[0]);
        $st = db()->query($q);
        $out = $st->columnCount() ? $st->fetchAll(PDO::FETCH_ASSOC) : $st->rowCount();
        break;
    case 'accendi': case 'spegni':
        $out = addon_attiva('crm', $cmd === 'accendi');
        break;
    case 'smtp':
        save_setting('posta_smtp', json_encode(['host' => '127.0.0.1', 'porta' => (int)$arg[0], 'sicurezza' => 'nessuna', 'utente' => '', 'password' => '', 'mittente' => 'sito@esempio.it', 'nome' => 'Studio Prova']));
        save_setting('newsletter_config', json_encode(['per_ora' => 50000, 'per_giorno' => 0, 'rispondi_a' => '']));
        $out = true;
        break;
    case 'utente':
        [$nome, $ruolo, $pw] = $arg;
        $crm();
        sicurezza_schema();
        $st = db()->prepare('SELECT id FROM ' . tbl('users') . ' WHERE username = ?'); $st->execute([$nome]);
        if ($id = (int)$st->fetchColumn()) db()->prepare('UPDATE ' . tbl('users') . ' SET role = ?, password_hash = ? WHERE id = ?')->execute([$ruolo, sicurezza_password_hash($pw), $id]);
        else { db()->prepare('INSERT INTO ' . tbl('users') . ' (username, email, display_name, role, password_hash) VALUES (?,?,?,?,?)')->execute([$nome, $nome . '@crm-prova.it', ucfirst($nome), $ruolo, sicurezza_password_hash($pw)]); $id = (int)db()->lastInsertId(); }
        $out = $id;
        break;
    case 'semina':
        $crm();
        $ora = date('Y-m-d H:i:s');
        db()->prepare("INSERT IGNORE INTO " . tbl('newsletter_iscritti') . " (email, nome, cognome, stato, fonte, consenso_versione, consenso_at, creato, aggiornato) VALUES ('anna.verdi@crm-prova.it', 'Anna', 'Verdi', 'attivo', 'modulo', 'v1', ?, ?, ?)")->execute([$ora, $ora, $ora]);
        $id = newsletter_id_da_email('anna.verdi@crm-prova.it');
        newsletter_in_lista($id, newsletter_lista_principale(), false);
        db()->prepare("INSERT INTO " . tbl('newsletter_campagne') . " (oggetto, nome, stato, creato, aggiornato, invio_at) VALUES ('CRM Offerta di dicembre', 'CRM Offerta di dicembre', 'inviata', ?, ?, ?)")->execute([$ora, $ora, $ora]);
        $camp = (int)db()->lastInsertId();
        db()->prepare("INSERT INTO " . tbl('newsletter_coda') . " (campagna_id, iscritto_id, stato, inviata_at) VALUES (?, ?, 'inviata', ?)")->execute([$camp, $id, date('Y-m-d H:i:s', time() - 7200)]);
        db()->prepare("INSERT INTO " . tbl('newsletter_eventi') . " (campagna_id, flusso_id, passo, iscritto_id, tipo, url, creato) VALUES (?, 0, 0, ?, 'apertura', '', ?)")->execute([$camp, $id, date('Y-m-d H:i:s', time() - 3600)]);
        db()->prepare("INSERT INTO " . tbl('newsletter_eventi') . " (campagna_id, flusso_id, passo, iscritto_id, tipo, url, creato) VALUES (?, 0, 0, ?, 'clic', 'https://esempio.it/offerta', ?)")->execute([$camp, $id, date('Y-m-d H:i:s', time() - 3000)]);
        try {
            require_once $dir . '/includes/form.php'; form_schema();
            db()->prepare("INSERT INTO " . tbl('moduli') . " (nome, slug, campi, creato, aggiornato) VALUES ('CRM Richiesta preventivo', 'crm-preventivo', '[]', ?, ?)")->execute([$ora, $ora]);
            $form = (int)db()->lastInsertId();
            db()->prepare("INSERT INTO " . tbl('moduli_invii') . " (modulo_id, email, dati, pagina, creato, aggiornato) VALUES (?, 'anna.verdi@crm-prova.it', '{}', '/contatti/', ?, ?)")->execute([$form, date('Y-m-d H:i:s', time() - 1800), date('Y-m-d H:i:s', time() - 1800)]);
        } catch (Throwable $e) { $form = 'errore: ' . $e->getMessage(); }
        newsletter_tag_aggiungi($id, ['CRM Cliente caldo'], 'prova');
        $out = ['contatto' => $id, 'campagna' => $camp, 'form' => $form];
        break;
    case 'eventi':
        [$id, $tipo, $n] = $arg; $fa = (int)($arg[3] ?? 0);
        $st = db()->prepare("INSERT INTO " . tbl('newsletter_eventi') . " (campagna_id, flusso_id, passo, iscritto_id, tipo, url, creato) VALUES (0, 0, 0, ?, ?, '', ?)");
        for ($i = 0; $i < (int)$n; $i++) $st->execute([(int)$id, $tipo, date('Y-m-d H:i:s', time() - $fa * 86400 - $i)]);
        $out = (int)$n;
        break;
    case 'punteggio':
        $crm();
        $out = crm_punteggio_ricalcola(isset($arg[0]) ? [(int)$arg[0]] : []);
        break;
    case 'cron':
        $crm();
        $m = cms_modulo('crm');
        $out = $m && isset($m['cron']['CRM']) ? ($m['cron']['CRM'])() : 'addon spento';
        break;
    case 'giro':
        $out = newsletter_invia_giro();
        break;
    case 'flusso':
        try { $out = newsletter_flusso_salva(0, json_decode((string)$arg[0], true)); } catch (Throwable $e) { $out = ['errore' => $e->getMessage()]; }
        break;
    case 'conta':
        $r = newsletter_regole_valida((string)$arg[0]);
        $out = isset($r['errore']) ? $r : newsletter_regole_conta($r['regole'])['n'];
        break;
    case 'campagna':
        [$ogg, $lista] = $arg;
        $ora = date('Y-m-d H:i:s');
        db()->prepare("INSERT INTO " . tbl('newsletter_campagne') . " (oggetto, nome, corpo, liste, stato, creato, aggiornato) VALUES (?, ?, '<p>Ciao {nome}, novita.</p>', ?, 'programmata', ?, ?)")->execute([$ogg, $ogg, (string)(int)$lista, $ora, $ora]);
        $cid = (int)db()->lastInsertId();
        db()->prepare('UPDATE ' . tbl('newsletter_campagne') . ' SET invio_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s', time() - 60), $cid]);
        newsletter_avvia_programmate();
        $out = $cid;
        break;
    case 'innesco':
        [$tipo, $iid, $cid] = $arg;
        $crm();
        newsletter_flussi_innesco($tipo, (int)$iid, (int)$cid);
        $out = db()->query('SELECT COUNT(*) FROM ' . tbl('newsletter_corsi') . ' WHERE iscritto_id = ' . (int)$cid)->fetchColumn();
        break;
    case 'form':
        // L'evento modulo_inviato come lo manda un form del sito con la privacy accettata.
        [$email, $nome, $tel, $azienda] = array_pad($arg, 4, '');
        $crm();
        require_once $dir . '/includes/moduli.php';
        moduli_inviato(['tipo' => 'form', 'id' => 1, 'nome' => 'Contatti', 'pagina' => '/contatti/', 'contatto' => ['nome' => $nome, 'email' => $email, 'telefono' => $tel, 'azienda' => $azienda], 'campi' => [['etichetta' => 'Messaggio', 'valore' => 'Vorrei un preventivo']], 'privacy' => 'Accetto']);
        $out = db()->query('SELECT i.id, i.stato, p.telefono, a.nome AS azienda FROM ' . tbl('newsletter_iscritti') . ' i LEFT JOIN ' . tbl('crm_persone') . ' p ON p.contatto_id = i.id LEFT JOIN ' . tbl('crm_aziende') . ' a ON a.id = p.azienda_id WHERE i.email = ' . db()->quote(mb_strtolower($email)))->fetch(PDO::FETCH_ASSOC);
        break;
    case 'iscrivi':
        // La richiesta di iscrizione con doppia conferma dal modulo della newsletter (l'email con il link va al server finto).
        require_once $dir . '/includes/moduli.php';
        $out = newsletter_richiesta(['email' => $arg[0], 'nome' => $arg[1] ?? '']);
        break;
    case 'imap':
        $crm(); require_once $dir . '/addon/crm/includes/email.php';
        crm_imap_salva(['host' => '127.0.0.1', 'porta' => (int)$arg[0], 'sicurezza' => 'nessuna', 'utente' => $arg[1] ?? 'casella@crm-prova.it', 'password' => $arg[2] ?? 'Imap-Prova-2026', 'cartella' => $arg[3] ?? 'INBOX', 'acceso' => 1, 'indirizzo' => 'casella@crm-prova.it']);
        $out = crm_imap_cfg()['acceso'];
        break;
    case 'imap-giro':
        $crm(); require_once $dir . '/addon/crm/includes/email.php';
        $out = crm_imap_giro();
        break;
    case 'imap-cfg':
        $crm(); require_once $dir . '/addon/crm/includes/email.php';
        $out = crm_imap_cfg(); $out['password'] = $out['password'] !== '' ? 'cifrata:' . (str_starts_with($out['password'], 'v') ? 'si' : 'no') : '';
        break;
    case 'mime':
        $crm(); require_once $dir . '/addon/crm/includes/mime.php';
        $m = crm_mime((string)file_get_contents($arg[0]));
        $out = ['testo' => $m['testo'], 'oggetto' => crm_mime_testo_h(crm_mime_h($m['h'], 'subject')), 'da' => crm_mime_indirizzo(crm_mime_h($m['h'], 'from')), 'automatica' => crm_mime_automatica($m['h']), 'allegati' => $m['allegati'], 'citazione' => crm_mime_citazione($m['testo'])];
        break;
    case 'spesso':
        $crm();
        $m = cms_modulo('crm');
        $out = $m && isset($m['cron_spesso']['CRM']) ? ($m['cron_spesso']['CRM'])() : 'addon spento';
        break;
    case 'promemoria':
        $crm(); require_once $dir . '/addon/crm/includes/calendario.php';
        $out = crm_promemoria_appuntamenti();
        break;
    case 'imposta':
        if (isset($arg[1])) save_setting($arg[0], $arg[1]); else db()->prepare('DELETE FROM ' . tbl('settings') . ' WHERE setting_key = ?')->execute([$arg[0]]);
        $out = true;
        break;
    case 'feed':
        $crm(); require_once $dir . '/addon/crm/includes/calendario.php';
        $out = crm_calendario_link((int)$arg[0]) ?: crm_calendario_rigenera((int)$arg[0]);
        break;
    case 'prenotazioni':
        $out = addon_attiva('prenotazioni', ($arg[0] ?? '') === 'accendi');
        break;
    case 'esporta':
        require_once $dir . '/includes/newsletter-importa.php';
        newsletter_importa_schema();
        $e = newsletter_esporta_crea(['tipo' => 'contatti', 'q' => []], array_keys(newsletter_esporta_colonne()), ';', 1);
        while (!newsletter_esporta_giro((int)$e, microtime(true) + 20));
        $out = (string)file_get_contents(newsletter_dir_privata() . '/' . newsletter_esportazione((int)$e)['file']);
        break;
    case 'corsi':
        $st = db()->prepare('SELECT c.flusso_id, c.stato, c.passo, (SELECT r.dettaglio FROM ' . tbl('newsletter_flussi_registro') . ' r WHERE r.corso_id = c.id ORDER BY r.id DESC LIMIT 1) AS ultimo FROM ' . tbl('newsletter_corsi') . ' c WHERE c.iscritto_id = ? ORDER BY c.id');
        $st->execute([(int)$arg[0]]);
        $out = $st->fetchAll(PDO::FETCH_ASSOC);
        break;
    default:
        fwrite(STDERR, "comando sconosciuto\n"); exit(2);

}
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
