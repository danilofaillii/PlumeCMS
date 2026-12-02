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
 * 2.52.0:
 *   addon <nome> accendi|spegni      un addon qualunque (statistiche, vetrina)
 *   riconosci si|no [pagine con |]   "Chi è sul sito adesso" e le pagine importanti
 *   link <contatto> <campagna> <url> [flusso]   il link tracciato di un'email della newsletter
 *   cookie <contatto> [scadenza]     il valore del cookie del CRM (per gli attacchi)
 *   prodotto <nome> <prezzo> <iva> [pubblicato]   un prodotto della Vetrina; negozio <nome> <piva> [indirizzo]
 *   scadenze                         crm_preventivi_scadenze(); visita <contatto> <pagina>   l'evento contatto_visita_pagina
 *   preventivo <contatto> <commerciale> bozza|inviato [titolo]   un preventivo di prova (inviato senza email)
 * 2.54.0:
 *   area si|no                 l'area dei commerciali fuori dal pannello (/crm/); senza argomento dice com'è
 *   totp <utente> [segreto]    il secondo fattore per un utente (segreto in base32; senza: lo spegne); codice <segreto> il codice di adesso
 * 2.55.0:
 *   persona <email> <nome> <cognome> <telefono> <commerciale> [azienda]   un contatto del CRM; l'id
 *   attivita <commerciale> <contatto> <tipo> <titolo> <giorno> <ora> [esito] [nota] [luogo]   un'attività (fatta se c'è l'esito)
 *   aspetto <id utente>|sito [valore]   l'aspetto dell'area di un utente (impostazione) o quello di partenza del sito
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
    // ---------- 2.52.0 ----------
    case 'addon':
        // addon <nome> accendi|spegni (statistiche, vetrina, ...)
        $out = addon_attiva((string)$arg[0], ($arg[1] ?? '') === 'accendi');
        break;
    case 'riconosci':
        // riconosci si|no [pagine separate da |]: "Chi è sul sito adesso" e le pagine importanti
        $crm();
        crm_imp_salva(['riconosci' => ($arg[0] ?? '') === 'si']);
        if (isset($arg[1])) crm_pagine_salva(explode('|', (string)$arg[1]));
        $out = crm_imp()['riconosci'] ? crm_imp()['pagine'] : false;
        break;
    case 'area':
        $crm();
        if (isset($arg[0])) crm_imp_salva(['area' => $arg[0] === 'si']);
        $out = crm_imp()['area'];
        break;
    case 'totp':
        sicurezza_schema();
        $seg = (string)($arg[1] ?? '');
        db()->prepare('UPDATE ' . tbl('users') . ' SET totp_segreto = ?, totp_attivo = ?, totp_ultimo = 0 WHERE username = ?')->execute([$seg, $seg !== '' ? 1 : 0, (string)$arg[0]]);
        $out = $seg !== '';
        break;
    case 'codice':
        $out = sicurezza_totp_codice((string)$arg[0], intdiv(time(), 30));
        break;
    case 'link':
        // link <contatto> <campagna> <url> [flusso]: il link tracciato di un'email della newsletter (api/nl.php, con le firme)
        $out = nl_url_evento('c', ['c' => (int)$arg[1], 'f' => (int)($arg[3] ?? 0), 'p' => (int)($arg[3] ?? 0) ? 1 : 0], (int)$arg[0], (string)$arg[2]);
        break;
    case 'cookie':
        // cookie <contatto> [scadenza]: il valore del cookie del CRM per quel contatto (per gli attacchi: un cookie valido di chi
        // non ha il consenso deve essere ignorato al server)
        $crm();
        $out = crm_cookie_valore((int)$arg[0], isset($arg[1]) ? (int)$arg[1] : time() + 86400);
        break;
    case 'prodotto':
        // prodotto <nome> <prezzo IVA compresa, es. 122,00> <aliquota> [pubblicato 1|0]: un prodotto della Vetrina; l'id
        require_once $dir . '/addon/vetrina/includes/vetrina.php';
        vt_schema();
        $out = vt_prodotto_salva(0, ['nome' => $arg[0], 'prezzo' => $arg[1], 'aliquota' => $arg[2], 'pubblicato' => ($arg[3] ?? '1') === '1' ? 1 : 0, 'breve' => '', 'descrizione' => '']);
        if (is_int($out) && ($arg[3] ?? '1') !== '1') db()->prepare('UPDATE ' . tbl('vetrina_prodotti') . ' SET pubblicato = 0 WHERE id = ?')->execute([$out]);
        break;
    case 'negozio':
        // negozio <nome> <piva>: i dati dell'attività nelle Impostazioni della Vetrina ("" per toglierli)
        require_once $dir . '/addon/vetrina/includes/vetrina.php';
        vt_impostazioni_salva(['attivita_nome' => (string)$arg[0], 'attivita_piva' => (string)($arg[1] ?? ''), 'attivita_indirizzo' => (string)($arg[2] ?? '')] + vt_impostazioni());
        $out = true;
        break;
    case 'preventivo':
        // preventivo <contatto> <commerciale> bozza|inviato [titolo]: una trattativa e un preventivo con due righe (1.000 + 2 x 50, IVA
        // 22); "inviato" lo segna mandato senza email (numero, impronta). Ritorna {id, trattativa, codice, numero}.
        $crm(); require_once $dir . '/addon/crm/includes/preventivi.php';
        $GLOBALS['crm_sistema'] = true;
        $fase = crm_fase_prima_aperta();
        db()->prepare('INSERT INTO ' . tbl('crm_trattative') . ' (titolo, contatto_id, azienda_id, commerciale_id, fase_id, creato, aggiornato) VALUES (?, ?, 0, ?, ?, NOW(), NOW())')->execute([($arg[3] ?? 'Trattativa di prova'), (int)$arg[0], (int)$arg[1], $fase]);
        $t = (int)db()->lastInsertId();
        $pid = crm_preventivo_crea($t);
        crm_preventivo_salva($pid, ['titolo' => $arg[3] ?? 'Preventivo di prova', 'desc' => ['Lavoro principale', 'Accessorio'], 'qta' => ['1', '2'], 'prezzo' => ['1000', '50'], 'iva' => ['22', '22'], 'sconto' => ['', ''], 'validita' => date('Y-m-d', strtotime('+10 day'))]);
        if (($arg[2] ?? '') === 'inviato') crm_prev_segna_inviato($pid);
        $st = db()->prepare('SELECT id, trattativa_id AS trattativa, codice, numero, stato FROM ' . tbl('crm_preventivi') . ' WHERE id = ?'); $st->execute([$pid]);
        $out = $st->fetch(PDO::FETCH_ASSOC);
        break;
    case 'segna-inviato':
        // segna-inviato <id>: la bozza diventa "inviato" (numero, impronta) senza email
        $crm(); require_once $dir . '/addon/crm/includes/preventivi.php';
        crm_prev_segna_inviato((int)$arg[0]);
        $out = db()->query('SELECT stato FROM ' . tbl('crm_preventivi') . ' WHERE id = ' . (int)$arg[0])->fetchColumn();
        break;
    case 'scadenze':
        $crm(); require_once $dir . '/addon/crm/includes/preventivi.php';
        $out = crm_preventivi_scadenze();
        break;
    case 'visita':
        // visita <contatto> <pagina>: l'evento contatto_visita_pagina come lo manda Statistiche (senza browser)
        $crm();
        cms_evento('contatto_visita_pagina', (int)$arg[0], (string)$arg[1], date('Y-m-d H:i:s'));
        $out = db()->query("SELECT COUNT(*) FROM " . tbl('crm_note') . " WHERE tipo = 'visita' AND contatto_id = " . (int)$arg[0])->fetchColumn();
        break;
    case 'persona':
        // 2.55.0: persona <email> <nome> <cognome> <telefono> <id commerciale> [azienda]: un contatto del CRM (solo_crm); l'id
        $crm();
        $ora = date('Y-m-d H:i:s');
        db()->prepare('INSERT IGNORE INTO ' . tbl('newsletter_iscritti') . " (email, nome, cognome, stato, fonte, creato, aggiornato) VALUES (?, ?, ?, 'solo_crm', 'prova', ?, ?)")->execute([(string)$arg[0], (string)$arg[1], (string)$arg[2], $ora, $ora]);
        $id = newsletter_id_da_email((string)$arg[0]);
        $az = 0;
        if (($arg[5] ?? '') !== '') { db()->prepare('INSERT INTO ' . tbl('crm_aziende') . ' (nome, commerciale_id, creato, aggiornato) VALUES (?, ?, ?, ?)')->execute([(string)$arg[5], (int)$arg[4], $ora, $ora]); $az = (int)db()->lastInsertId(); }
        db()->prepare('INSERT INTO ' . tbl('crm_persone') . ' (contatto_id, telefono, ruolo, azienda_id, commerciale_id, creato, aggiornato) VALUES (?, ?, \'\', ?, ?, ?, ?) ON DUPLICATE KEY UPDATE telefono = VALUES(telefono), commerciale_id = VALUES(commerciale_id), azienda_id = VALUES(azienda_id)')
            ->execute([$id, (string)$arg[3], $az, (int)$arg[4], $ora, $ora]);
        $out = $id;
        break;
    case 'attivita':
        // 2.55.0: attivita <commerciale> <contatto> <tipo> <titolo> <AAAA-MM-GG> <HH:MM> [esito se fatta] [nota] [luogo]: un'attività; l'id
        $crm();
        $ora = date('Y-m-d H:i:s');
        $fatta = ($arg[6] ?? '') !== '';
        $az = (int)db()->query('SELECT COALESCE(MAX(azienda_id), 0) FROM ' . tbl('crm_persone') . ' WHERE contatto_id = ' . (int)$arg[1])->fetchColumn();
        db()->prepare('INSERT INTO ' . tbl('crm_compiti') . ' (tipo, titolo, contatto_id, azienda_id, commerciale_id, scadenza, fatto_at, esito, note, luogo, durata, creato, aggiornato) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 60, ?, ?)')
            ->execute([(string)$arg[2], (string)$arg[3], (int)$arg[1], $az, (int)$arg[0], $arg[4] . ' ' . $arg[5] . ':00', $fatta ? $ora : null, $fatta ? (string)$arg[6] : '', (string)($arg[7] ?? ''), (string)($arg[8] ?? ''), $ora, $ora]);
        $out = (int)db()->lastInsertId();
        break;
    case 'aspetto':
        // 2.55.0: aspetto <id utente> [valore]: l'aspetto dell'area scelto da quell'utente (impostazione crm_area_aspetto_<id>);
        // aspetto sito [valore]: quello di partenza del sito (crm_imp)
        $crm();
        if (($arg[0] ?? '') === 'sito') { if (isset($arg[1])) crm_imp_salva(['aspetto' => (string)$arg[1]]); $out = crm_imp()['aspetto']; break; }
        if (isset($arg[1])) save_setting('crm_area_aspetto_' . (int)$arg[0], (string)$arg[1]);
        $out = get_setting('crm_area_aspetto_' . (int)$arg[0], '');
        break;
    default:
        fwrite(STDERR, "comando sconosciuto\n"); exit(2);

}
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
