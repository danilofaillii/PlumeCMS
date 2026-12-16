<?php
/**
 * Addon CRM (2.50.0): le email 1:1 dalla scheda del contatto e le risposte nella cronologia.
 *
 * Un'email 1:1 è corrispondenza commerciale, non marketing: parte anche verso chi è solo nel CRM (stato 'solo_crm'), ma mai
 * verso chi è in lista nera (NL_BLOCCATI: si è disiscritto, il suo indirizzo rimbalza, ha segnalato spam, bloccato) né verso
 * chi ha chiesto di non essere contattato (crm_persone.non_contattare). Niente pixel né link tracciati: parte in testo
 * semplice, come la scrive il commerciale. Passa da posta_invia() del nucleo, quindi rispetta la Consegna delle email.
 * Il Message-ID porta un codice del CRM (<crm-CODICE.casuale@dominio>): la risposta lo ripete in In-Reply-To o References.
 *
 * Le risposte: dalla casella collegata via IMAP (impostazione crm_imap, password cifrata con il segreto del sito e
 * CMS_SEGRETO), a ogni giro frequente del cron, a pezzi (CRM_IMAP_GIRO_MAX messaggi, CRM_IMAP_GIRO_SECONDI secondi), in sola
 * lettura (imap.php). Una risposta si riconosce dal codice, oppure dal mittente uguale a un contatto del CRM ("trovata dal
 * mittente"). Doppioni fuori per Message-ID; risposte automatiche e rimbalzi saltati. Chi non collega la casella le registra
 * a mano. Tabella crm_email. Manuale tecnico, capitolo 61.10.
 */
require_once __DIR__ . '/crm.php';

const CRM_EMAIL_ORA_MAX = 300;          // email 1:1 per ora, in tutto il sito (un freno contro un accesso rubato)
const CRM_IMAP_GIRO_MAX = 40;           // messaggi letti a ogni giro
const CRM_IMAP_GIRO_SECONDI = 20;
const CRM_IMAP_MESSAGGIO_MAX = 1048576; // di ogni messaggio si leggono al massimo 1 MB (testo e intestazioni stanno all'inizio)
const CRM_IMAP_PRIMI_GIORNI = 7;        // al primo collegamento si leggono i messaggi degli ultimi 7 giorni
const CRM_IMAP_SICUREZZE = ['ssl' => 'SSL/TLS (porta 993, la più comune)', 'starttls' => 'STARTTLS (porta 143)', 'nessuna' => 'Nessuna (solo per un server nella stessa rete)'];

// ------------------------------------------------------------
// Chi può ricevere un'email 1:1
// ------------------------------------------------------------

/** [vero se si può scrivere, perché no]. */
function crm_email_puo(array $p): array {
    if (in_array((string)$p['stato'], NL_BLOCCATI, true)) return [false, 'Questa persona è in lista nera (' . (function_exists('newsletter_motivo_testo') ? newsletter_motivo_testo($p) : (string)$p['stato']) . '): dal CRM non le parte nessuna email.'];
    if (!empty($p['non_contattare'])) return [false, 'Questa persona ha chiesto di non essere contattata: dal CRM non le parte nessuna email.'];
    return [true, ''];
}

/** I mittenti fra cui scegliere: [chiave => [email, descrizione]]. "sito" è il mittente del sito; poi i mittenti confermati di Consegna delle email. */
function crm_email_mittenti(): array {
    $out = [];
    [$ind] = posta_mittente();
    if ($ind !== '') $out['sito'] = [$ind, $ind . ' (il mittente del sito)'];
    if (function_exists('consegna_mittenti')) {
        try {
            foreach (consegna_mittenti() as $m) if ($m['verificato_at'] && filter_var($m['email'], FILTER_VALIDATE_EMAIL) && !in_array($m['email'], array_column($out, 0), true)) $out['m' . (int)$m['id']] = [(string)$m['email'], (string)$m['email']];
        } catch (Throwable $e) {}
    }
    return $out;
}

/** Il nome di chi scrive: il nome visualizzato dell'utente del pannello, altrimenti il nome del sito. */
function crm_email_nome_utente(int $uid): string {
    if ($uid) {
        $st = db()->prepare('SELECT display_name, username FROM ' . tbl('users') . ' WHERE id = ?');
        $st->execute([$uid]);
        if ($u = $st->fetch()) return posta_nome_pulito((string)($u['display_name'] ?: $u['username']));
    }
    return posta_nome_pulito((string)cms_impostazione('sito_nome', CMS_NOME));
}

/** La firma proposta nel testo: il nome di chi scrive e il nome del sito. */
function crm_email_firma(int $uid): string {
    $sito = posta_nome_pulito((string)cms_impostazione('sito_nome', CMS_NOME));
    $nome = crm_email_nome_utente($uid);
    return "\n\n--\n" . $nome . ($sito !== '' && $sito !== $nome ? "\n" . $sito : '');
}

// ------------------------------------------------------------
// Mandare un'email
// ------------------------------------------------------------

/**
 * Manda un'email 1:1 dalla scheda. $d: oggetto, testo, mittente (chiave di crm_email_mittenti()), risposta (id di un'email
 * ricevuta dello stesso contatto, per In-Reply-To e References). Ritorna l'id della riga di crm_email; l'esito è nella riga.
 */
function crm_email_manda(int $contatto, array $d): int {
    $p = crm_persona($contatto);
    if (!$p) throw new InvalidArgumentException('contatto non trovato.');
    [$puo, $perche] = crm_email_puo($p);
    if (!$puo) throw new InvalidArgumentException($perche);
    $oggetto = is_string($d['oggetto'] ?? null) ? posta_nome_pulito($d['oggetto']) : '';
    $oggetto = mb_substr(trim($oggetto), 0, 200);
    if ($oggetto === '') throw new InvalidArgumentException('scrivi l\'oggetto dell\'email.');
    $testo = is_string($d['testo'] ?? null) ? str_replace(["\r\n", "\r"], "\n", $d['testo']) : '';
    $testo = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $testo) ?? '';
    if (!mb_check_encoding($testo, 'UTF-8')) $testo = mb_scrub($testo, 'UTF-8');
    if (trim($testo) === '') throw new InvalidArgumentException('scrivi il testo dell\'email.');
    if (mb_strlen($testo) > 50000) throw new InvalidArgumentException('il testo è troppo lungo (al massimo 50.000 caratteri).');
    $mittenti = crm_email_mittenti();
    $chiave = is_string($d['mittente'] ?? null) && isset($mittenti[$d['mittente']]) ? $d['mittente'] : (string)array_key_first($mittenti);
    if ($chiave === '') throw new InvalidArgumentException('manca l\'indirizzo del mittente: scrivilo in Impostazioni, Configurazione email.');
    $da = $mittenti[$chiave][0];
    if (posta_inviate(3600, ['crm_email']) >= CRM_EMAIL_ORA_MAX) throw new InvalidArgumentException('sono già partite ' . CRM_EMAIL_ORA_MAX . ' email dal CRM nell\'ultima ora: riprova più tardi.');
    $uid = crm_uid();
    $nome = crm_email_nome_utente($uid);
    $dominio = substr((string)strrchr($da, '@'), 1) ?: (string)(parse_url(cms_url_sito(), PHP_URL_HOST) ?: 'localhost');
    $codice = bin2hex(random_bytes(12));
    $mid = '<crm-' . $codice . '.' . bin2hex(random_bytes(6)) . '@' . preg_replace('/[^A-Za-z0-9.-]/', '', $dominio) . '>';
    $int = 'From: ' . posta_nome_indirizzo($nome, $da) . "\r\n";
    $imap = crm_imap_cfg();
    if (filter_var($imap['indirizzo'], FILTER_VALIDATE_EMAIL) && $imap['indirizzo'] !== $da) $int .= 'Reply-To: ' . posta_nome_indirizzo($nome, $imap['indirizzo']) . "\r\n";
    $int .= 'Message-ID: ' . $mid . "\r\n";
    $inRisposta = '';
    if (($rid = crm_intero($d['risposta'] ?? 0)) > 0) {
        $st = db()->prepare('SELECT message_id FROM ' . tbl('crm_email') . " WHERE id = ? AND contatto_id = ? AND direzione = 'entrata'");
        $st->execute([$rid, $contatto]);
        $orig = (string)$st->fetchColumn();
        if (preg_match('/^<[A-Za-z0-9!#$%&\'*+\/=?^_`{|}~.@-]{3,240}>$/', $orig)) { $inRisposta = $orig; $int .= 'In-Reply-To: ' . $orig . "\r\nReferences: " . $orig . "\r\n"; }
    }
    $int .= "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    $ora = date('Y-m-d H:i:s');
    db()->prepare('INSERT INTO ' . tbl('crm_email') . " (contatto_id, direzione, origine, utente_id, oggetto, testo, da_email, da_nome, a_email, message_id, impronta, in_risposta, codice, esito, quando, letta_at, creato) VALUES (?, 'uscita', 'crm', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'invio', ?, ?, ?)")
        ->execute([$contatto, $uid, $oggetto, $testo, $da, $nome, (string)$p['email'], $mid, sha1('mid|' . $mid), $inRisposta, $codice, $ora, $ora, $ora]);
    $id = (int)db()->lastInsertId();
    $ok = posta_invia((string)$p['email'], $oggetto, $testo, $int, 'crm_email');
    db()->prepare('UPDATE ' . tbl('crm_email') . ' SET esito = ?, errore = ? WHERE id = ?')->execute([$ok ? 'ok' : 'errore', $ok ? '' : mb_substr(posta_errore(), 0, 255), $id]);
    if ($ok && $rid) db()->prepare('UPDATE ' . tbl('crm_email') . ' SET letta_at = COALESCE(letta_at, NOW()) WHERE id = ? AND contatto_id = ?')->execute([$rid, $contatto]);
    return $id;
}

/**
 * Registra a mano un'email (per chi non collega la casella, o per una scritta da un altro programma). $d: direzione
 * (entrata | uscita), oggetto, testo, giorno, ora. Ritorna l'id.
 */
function crm_email_registra(int $contatto, array $d): int {
    $p = crm_persona($contatto);
    if (!$p) throw new InvalidArgumentException('contatto non trovato.');
    $dir = ($d['direzione'] ?? '') === 'uscita' ? 'uscita' : 'entrata';
    $oggetto = mb_substr(trim(posta_nome_pulito(is_string($d['oggetto'] ?? null) ? $d['oggetto'] : '')), 0, 200);
    $testo = is_string($d['testo'] ?? null) ? str_replace(["\r\n", "\r"], "\n", $d['testo']) : '';
    $testo = mb_substr(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $testo) ?? '', 0, 50000);
    if (trim($testo) === '' && $oggetto === '') throw new InvalidArgumentException('scrivi almeno l\'oggetto o il testo dell\'email.');
    $giorno = crm_data_valida($d['giorno'] ?? '') ?? date('Y-m-d');
    $ora = crm_ora_valida($d['ora'] ?? '') ?: date('H:i');
    $quando = $giorno . ' ' . $ora . ':00';
    if (strtotime($quando) > time() + 300) throw new InvalidArgumentException('la data dell\'email è nel futuro.');
    $uid = crm_uid();
    $io = crm_email_nome_utente($uid);
    db()->prepare('INSERT INTO ' . tbl('crm_email') . " (contatto_id, direzione, origine, utente_id, oggetto, testo, da_email, da_nome, a_email, impronta, esito, quando, letta_at, creato) VALUES (?, ?, 'mano', ?, ?, ?, ?, ?, ?, ?, 'ok', ?, NOW(), NOW())")
        ->execute([$contatto, $dir, $uid, $oggetto, $testo, $dir === 'entrata' ? (string)$p['email'] : '', $dir === 'entrata' ? trim(crm_vedi($p['nome'] . ' ' . $p['cognome'])) : $io, $dir === 'entrata' ? '' : (string)$p['email'], sha1('mano|' . bin2hex(random_bytes(16))), $quando]);
    return (int)db()->lastInsertId();
}

/** Il testo di un'email per la scheda: [la parte nuova, la parte citata] (crm_mime_citazione()). */
function crm_email_dividi(string $t): array {
    require_once __DIR__ . '/mime.php';
    return crm_mime_citazione($t);
}

/** Le email di un contatto (il contatto è già controllato da chi chiama), dalla più recente. */
function crm_email_di(int $contatto, int $quante = 100): array {
    $st = db()->prepare('SELECT e.*, u.display_name, u.username FROM ' . tbl('crm_email') . ' e LEFT JOIN ' . tbl('users') . ' u ON u.id = e.utente_id WHERE e.contatto_id = ? ORDER BY e.quando DESC, e.id DESC LIMIT ' . max(1, min(500, $quante)));
    $st->execute([$contatto]);
    return $st->fetchAll();
}

/** Segna come lette le email ricevute di un contatto (una, o tutte con $id 0). Il contatto lo controlla chi chiama. */
function crm_email_segna_letta(int $contatto, int $id = 0): int {
    $st = db()->prepare('UPDATE ' . tbl('crm_email') . " SET letta_at = NOW() WHERE contatto_id = ? AND direzione = 'entrata' AND letta_at IS NULL" . ($id ? ' AND id = ?' : ''));
    $st->execute($id ? [$contatto, $id] : [$contatto]);
    return $st->rowCount();
}

/**
 * Le risposte da leggere dell'utente collegato: le email ricevute non lette dei contatti di cui è il commerciale (per
 * l'amministratore anche quelle dei contatti senza commerciale).
 */
function crm_email_da_leggere(int $quante = 20): array {
    crm_tabelle_ok();
    $uid = crm_uid();
    $w = crm_admin() ? '(COALESCE(p.commerciale_id, 0) = ' . $uid . ' OR COALESCE(p.commerciale_id, 0) = 0)' : 'p.commerciale_id = ' . $uid;
    $st = db()->query('SELECT e.id, e.contatto_id, e.oggetto, e.quando, e.origine, e.da_nome, i.email, i.nome, i.cognome FROM ' . tbl('crm_email') . ' e JOIN ' . tbl('newsletter_iscritti') . ' i ON i.id = e.contatto_id LEFT JOIN ' . tbl('crm_persone') . " p ON p.contatto_id = e.contatto_id WHERE e.direzione = 'entrata' AND e.letta_at IS NULL AND $w ORDER BY e.quando DESC LIMIT " . max(1, min(200, $quante)));
    return $st->fetchAll();
}

// ------------------------------------------------------------
// La casella collegata (IMAP)
// ------------------------------------------------------------

/** La chiave che cifra la password della casella, mai salvata: dal segreto del sito (database) e da CMS_SEGRETO (config). */
function crm_chiave(): string {
    if (!function_exists('moduli_segreto')) require_once cms_radice() . '/includes/moduli.php';
    $extra = defined('CMS_SEGRETO') ? (string)CMS_SEGRETO : '';
    return hash_hmac('sha256', 'plumecms|crm|casella|' . $extra, moduli_segreto(), true);
}

function crm_cifra(string $s): string {
    if ($s === '') return '';
    if (function_exists('openssl_encrypt')) {
        $iv = random_bytes(12); $tag = '';
        $ct = openssl_encrypt($s, 'aes-256-gcm', crm_chiave(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($ct !== false) return 'v1:' . base64_encode($iv . $tag . $ct);
    }
    $n = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return 'v2:' . base64_encode($n . sodium_crypto_secretbox($s, $n, crm_chiave()));
}

/** '' se non si decifra (segreto del sito o CMS_SEGRETO cambiati, per esempio in una copia rimessa altrove). */
function crm_decifra(string $s): string {
    $d = base64_decode(substr($s, 3), true);
    if ($d === false) return '';
    if (str_starts_with($s, 'v1:') && strlen($d) > 28 && function_exists('openssl_decrypt')) {
        $r = openssl_decrypt(substr($d, 28), 'aes-256-gcm', crm_chiave(), OPENSSL_RAW_DATA, substr($d, 0, 12), substr($d, 12, 16));
        return $r === false ? '' : $r;
    }
    if (str_starts_with($s, 'v2:') && function_exists('sodium_crypto_secretbox_open') && strlen($d) > SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        $r = sodium_crypto_secretbox_open(substr($d, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($d, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), crm_chiave());
        return $r === false ? '' : $r;
    }
    return '';
}

/** Le impostazioni della casella (la password resta cifrata: 'password' è il testo cifrato). */
function crm_imap_cfg(): array {
    $c = json_decode((string)get_setting('crm_imap', ''), true);
    $c = is_array($c) ? $c : [];
    return [
        'acceso' => !empty($c['acceso']), 'host' => (string)($c['host'] ?? ''), 'porta' => (int)($c['porta'] ?? 993),
        'sicurezza' => isset(CRM_IMAP_SICUREZZE[$c['sicurezza'] ?? '']) ? (string)$c['sicurezza'] : 'ssl',
        'utente' => (string)($c['utente'] ?? ''), 'password' => (string)($c['password'] ?? ''), 'cartella' => (string)($c['cartella'] ?? 'INBOX'),
        'indirizzo' => (string)($c['indirizzo'] ?? ''), 'uid' => (int)($c['uid'] ?? 0), 'uidvalidity' => (int)($c['uidvalidity'] ?? 0),
        'ultimo_giro' => (string)($c['ultimo_giro'] ?? ''), 'esito' => (string)($c['esito'] ?? ''), 'errore' => (string)($c['errore'] ?? ''), 'trovate' => (int)($c['trovate'] ?? 0),
    ];
}

function crm_imap_scrivi(array $c): void { save_setting('crm_imap', json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); }

/** Controlla e salva le impostazioni dal modulo (password vuota: resta quella di prima). Ritorna la configurazione nuova. */
function crm_imap_salva(array $d): array {
    if (!crm_sbloccato('vendite')) throw new InvalidArgumentException(crm_vendite_messaggio()); // 2.69.0
    $c = crm_imap_cfg();
    $host = strtolower(trim(is_string($d['host'] ?? null) ? $d['host'] : ''));
    if ($host !== '' && !preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*$/', $host)) throw new InvalidArgumentException('il nome del server non è valido (per esempio: mail.esempio.it).');
    $porta = crm_intero($d['porta'] ?? 0) ?: 993;
    if ($porta < 1 || $porta > 65535) throw new InvalidArgumentException('la porta non è valida (di solito 993).');
    $utente = trim(posta_nome_pulito(is_string($d['utente'] ?? null) ? $d['utente'] : ''));
    $cartella = trim(posta_nome_pulito(is_string($d['cartella'] ?? null) ? $d['cartella'] : '')) ?: 'INBOX';
    $ind = mb_strtolower(trim(is_string($d['indirizzo'] ?? null) ? $d['indirizzo'] : ''));
    if ($ind !== '' && (!filter_var($ind, FILTER_VALIDATE_EMAIL) || preg_match('/[\x00-\x1F]/', $ind))) throw new InvalidArgumentException('l\'indirizzo per le risposte non è un\'email valida.');
    $pw = is_string($d['password'] ?? null) ? $d['password'] : '';
    if (preg_match('/[\r\n\x00]/', $pw)) throw new InvalidArgumentException('la password contiene caratteri non ammessi.');
    $cambiaCasella = $host !== $c['host'] || $utente !== $c['utente'] || $cartella !== $c['cartella'];
    $c['host'] = $host; $c['porta'] = $porta; $c['sicurezza'] = isset(CRM_IMAP_SICUREZZE[$d['sicurezza'] ?? '']) ? (string)$d['sicurezza'] : 'ssl';
    $c['utente'] = mb_substr($utente, 0, 190); $c['cartella'] = mb_substr($cartella, 0, 100); $c['indirizzo'] = $ind;
    if ($pw !== '') $c['password'] = crm_cifra($pw);
    $c['acceso'] = !empty($d['acceso']) && $host !== '' && $utente !== '' && $c['password'] !== '';
    if ($cambiaCasella) { $c['uid'] = 0; $c['uidvalidity'] = 0; }
    crm_imap_scrivi($c);
    return $c;
}

/** Si collega con le impostazioni salvate (o $prova) e apre la cartella. Ritorna [client, info della cartella]. */
function crm_imap_apri(?array $c = null): array {
    require_once __DIR__ . '/imap.php';
    $c ??= crm_imap_cfg();
    if ($c['host'] === '' || $c['utente'] === '') throw new CrmImapErrore('Scrivi il server, l\'utente e la password della casella.');
    $pw = $c['password'] !== '' ? crm_decifra($c['password']) : '';
    if ($pw === '') throw new CrmImapErrore('La password della casella non si legge più (il segreto del sito è cambiato, per esempio dopo una copia rimessa altrove): scrivila di nuovo.');
    $i = new CrmImap($c['host'], $c['porta'], $c['sicurezza'], defined('CMS_CRM_IMAP_ATTESA') ? (int)CMS_CRM_IMAP_ATTESA : 15);
    $i->collega();
    $i->accedi($c['utente'], $pw);
    return [$i, $i->apri($c['cartella'])];
}

/** "Prova la connessione": [vero o falso, messaggio in parole]. */
function crm_imap_prova(): array {
    try {
        [$i, $info] = crm_imap_apri();
        $i->esci();
        return [true, 'Collegata: la cartella «' . crm_imap_cfg()['cartella'] . '» ha ' . $info['esistono'] . ' messaggi. Il CRM la legge in sola lettura: non cancella, non sposta e non segna niente.'];
    } catch (Throwable $e) {
        return [false, $e instanceof CrmImapErrore || $e instanceof InvalidArgumentException ? $e->getMessage() : 'La prova non è riuscita: ' . mb_substr($e->getMessage(), 0, 200)];
    }
}

/**
 * Il giro della casella (dal cron frequente, o da "Leggi adesso"): i messaggi nuovi (UID più alti dell'ultimo letto; al
 * primo giro, o se la casella è cambiata, quelli degli ultimi CRM_IMAP_PRIMI_GIORNI giorni), al massimo $max e per al
 * massimo $secondi. Ritorna una riga per il registro del cron.
 */
function crm_imap_giro(int $secondi = CRM_IMAP_GIRO_SECONDI, int $max = CRM_IMAP_GIRO_MAX): string {
    crm_tabelle_ok();
    $c = crm_imap_cfg();
    if (!$c['acceso']) return 'casella non collegata';
    if (!crm_sbloccato('vendite')) return 'casella in pausa: la lettura delle risposte fa parte di «Vendite», che non è sbloccato'; // 2.69.0
    $blocco = 'plume_crm_imap_' . md5(DB_NAME . '|' . DB_PREFIX);
    if ((int)db()->query('SELECT GET_LOCK(' . db()->quote($blocco) . ', 0)')->fetchColumn() !== 1) return 'casella: un altro giro è in corso';
    $fine = microtime(true) + max(1, $secondi);
    $letti = 0; $trovate = 0;
    try {
        [$i, $info] = crm_imap_apri($c);
        if ($info['uidvalidity'] && $info['uidvalidity'] !== $c['uidvalidity']) { $c['uid'] = 0; $c['uidvalidity'] = $info['uidvalidity']; }
        $uids = $c['uid'] > 0 ? array_values(array_filter($i->cerca('UID ' . ($c['uid'] + 1) . ':*'), fn($u) => $u > $c['uid']))
            : $i->cerca('SINCE ' . date('j-M-Y', strtotime('-' . CRM_IMAP_PRIMI_GIORNI . ' day')));
        foreach (array_slice($uids, 0, max(1, $max)) as $uid) {
            if (microtime(true) > $fine) break;
            $raw = $i->messaggio($uid, CRM_IMAP_MESSAGGIO_MAX);
            if ($raw !== null && crm_email_ricevuta($raw)) $trovate++;
            $c['uid'] = max($c['uid'], $uid);
            $letti++;
        }
        $i->esci();
        $c['esito'] = 'ok'; $c['errore'] = '';
    } catch (Throwable $e) {
        $c['esito'] = 'errore';
        $c['errore'] = mb_substr($e instanceof CrmImapErrore ? $e->getMessage() : 'errore inatteso: ' . $e->getMessage(), 0, 300);
        if (!$e instanceof CrmImapErrore) error_log('crm, casella: ' . $e->getMessage());
    } finally {
        db()->query('SELECT RELEASE_LOCK(' . db()->quote($blocco) . ')');
    }
    $c['ultimo_giro'] = date('Y-m-d H:i:s');
    $c['trovate'] += $trovate;
    // La password e il resto possono essere cambiati nel frattempo dal pannello: si riscrivono solo i campi del giro.
    $ora = crm_imap_cfg();
    foreach (['uid', 'uidvalidity', 'ultimo_giro', 'esito', 'errore', 'trovate'] as $k) $ora[$k] = $c[$k];
    if ($ora['host'] !== $c['host'] || $ora['utente'] !== $c['utente'] || $ora['cartella'] !== $c['cartella']) { $ora['uid'] = 0; $ora['uidvalidity'] = 0; }
    crm_imap_scrivi($ora);
    return $c['esito'] === 'ok' ? "casella: $letti messaggi letti, $trovate risposte nel CRM" : 'casella: ERRORE ' . $c['errore'];
}

/**
 * Un messaggio della casella: se è la risposta a un'email del CRM (codice in In-Reply-To o References) o viene da un
 * contatto del CRM, entra nella cronologia del contatto, da leggere. Ritorna vero se è entrato (falso: saltato o doppio).
 */
function crm_email_ricevuta(string $raw): bool {
    require_once __DIR__ . '/mime.php';
    $m = crm_mime($raw);
    $h = $m['h'];
    if (crm_mime_automatica($h)) return false;
    [$nome, $da] = crm_mime_indirizzo(crm_mime_h($h, 'from'));
    if ($da === '') return false;
    $mids = crm_mime_ids(crm_mime_h($h, 'message-id'));
    $mid = $mids ? '<' . $mids[0] . '>' : '';
    $impronta = $mid !== '' ? sha1('mid|' . $mid) : sha1('raw|' . $da . '|' . crm_mime_h($h, 'date') . '|' . crm_mime_h($h, 'subject') . '|' . md5($m['testo']));
    $gia = db()->prepare('SELECT COUNT(*) FROM ' . tbl('crm_email') . ' WHERE impronta = ?');
    $gia->execute([$impronta]);
    if ((int)$gia->fetchColumn()) return false;
    // 1. Il codice del CRM nei riferimenti.
    $contatto = 0; $origine = '';
    $rif = array_merge(crm_mime_ids(crm_mime_h($h, 'in-reply-to')), crm_mime_ids(implode(' ', (array)($h['references'] ?? []))));
    foreach ($rif as $r) {
        if (!preg_match('/^crm-([a-f0-9]{24})\./', $r, $x)) continue;
        $st = db()->prepare('SELECT contatto_id FROM ' . tbl('crm_email') . " WHERE codice = ? AND direzione = 'uscita' LIMIT 1");
        $st->execute([$x[1]]);
        if ($contatto = (int)$st->fetchColumn()) { $origine = 'codice'; break; }
    }
    // 2. Il mittente: un contatto che è nel CRM (ha la sua riga del CRM o ha già ricevuto un'email 1:1).
    if (!$contatto) {
        $st = db()->prepare('SELECT i.id FROM ' . tbl('newsletter_iscritti') . ' i WHERE i.email = ? AND i.proprietario_id = 0 AND (EXISTS (SELECT 1 FROM ' . tbl('crm_persone') . ' p WHERE p.contatto_id = i.id) OR EXISTS (SELECT 1 FROM ' . tbl('crm_email') . ' e WHERE e.contatto_id = i.id)) LIMIT 1');
        $st->execute([$da]);
        if ($contatto = (int)$st->fetchColumn()) $origine = 'mittente';
    }
    if (!$contatto) return false;
    $oggetto = mb_substr(crm_mime_testo_h(crm_mime_h($h, 'subject')), 0, 200);
    $ts = strtotime(crm_mime_h($h, 'date'));
    $quando = date('Y-m-d H:i:s', $ts && $ts > 946684800 && $ts < time() + 86400 ? $ts : time());
    $testo = $m['testo'] . ($m['allegati'] ? "\n\n[" . $m['allegati'] . ($m['allegati'] === 1 ? ' allegato non salvato nel CRM: è nella casella di posta]' : ' allegati non salvati nel CRM: sono nella casella di posta]') : '');
    $ins = db()->prepare('INSERT IGNORE INTO ' . tbl('crm_email') . " (contatto_id, direzione, origine, utente_id, oggetto, testo, da_email, da_nome, a_email, message_id, impronta, in_risposta, codice, esito, quando, creato) VALUES (?, 'entrata', ?, 0, ?, ?, ?, ?, '', ?, ?, ?, '', 'ok', ?, NOW())");
    $ins->execute([$contatto, $origine, $oggetto, $testo, $da, $nome, mb_substr($mid, 0, 255), $impronta, mb_substr($rif[0] ?? '', 0, 255), $quando]);
    if ($ins->rowCount() !== 1) return false;
    // 2.51.0: "Esce se risponde" delle automazioni e l'attività per il commerciale.
    try { crm_risposta_esce($contatto, $oggetto); } catch (Throwable $e) { error_log('crm, esce se risponde: ' . $e->getMessage()); }
    return true;
}

// ------------------------------------------------------------
// 2.51.0: le sequenze con le automazioni della newsletter
// ------------------------------------------------------------

/**
 * Una risposta del contatto è arrivata nella casella collegata: le automazioni con "Esce se risponde" lo fanno uscire
 * (newsletter_flussi_risposta() del nucleo, generica) e, se è uscito da almeno una, nasce un'attività per il suo commerciale
 * ("Ha risposto: ..."), da fare oggi. Poi l'evento contatto_risponde, per chi altro lo ascolta. Ritorna le automazioni lasciate.
 */
function crm_risposta_esce(int $contatto, string $oggetto): array {
    if (!function_exists('newsletter_flussi_risposta')) @include_once cms_radice() . '/includes/newsletter-flussi.php';
    $usciti = function_exists('newsletter_flussi_risposta') ? newsletter_flussi_risposta($contatto, 'ha risposto a un\'email') : [];
    if ($usciti) {
        $GLOBALS['crm_sistema'] = true;
        try {
            $comm = (int)(crm_persona_riga($contatto)['commerciale_id'] ?? 0);
            crm_compito_salva(0, ['tipo' => 'scrivi', 'titolo' => mb_substr('Ha risposto: ' . ($oggetto !== '' ? $oggetto : 'senza oggetto'), 0, 190), 'contatto_id' => $contatto,
                'commerciale_id' => $comm, 'scadenza' => date('Y-m-d'), 'ora' => date('H:i'), 'note' => 'È uscito dall\'automazione ' . implode(', ', array_map(fn($n) => '«' . $n . '»', $usciti)) . ' perché ha risposto. La risposta è nella scheda, sezione Email.'],
                'risposta a un\'email (esce dalle automazioni)', true);
        } finally { $GLOBALS['crm_sistema'] = false; }
    }
    if (function_exists('cms_evento')) { try { cms_evento('contatto_risponde', $contatto, ['oggetto' => $oggetto, 'automazioni_lasciate' => $usciti]); } catch (Throwable $e) { error_log('contatto_risponde: ' . $e->getMessage()); } }
    return $usciti;
}

/** Il fornitore dell'email personale per il passo Email delle automazioni (filtro automazioni_email_personale). */
function crm_email_personale_fornitore($p): array {
    return ['etichetta' => 'Manda come email personale del commerciale assegnato',
        'aiuto' => 'Parte in testo semplice, con il nome del commerciale del contatto come mittente e le risposte verso la casella collegata al CRM: sembra scritta a mano, senza grafica né link tracciati (aperture e clic non si contano), e finisce nella scheda del contatto fra le email 1:1. Chi non ha un commerciale la riceve con il nome del sito. Valgono le regole delle automazioni: parte solo per chi è iscritto.',
        'manda' => 'crm_email_personale_automazione'];
}

/**
 * Il mittente dell'email personale: il commerciale assegnato (nome visualizzato) con il suo indirizzo se è un mittente confermato
 * in Consegna delle email, altrimenti l'indirizzo del sito. Senza commerciale (o se non è più amministratore o commerciale): il
 * nome e l'indirizzo del sito. Ritorna [id del commerciale o 0, nome, indirizzo].
 */
function crm_email_personale_mittente(int $comm): array {
    [$sito] = posta_mittente();
    $u = null;
    if ($comm) {
        $st = db()->prepare('SELECT id, email, display_name, username FROM ' . tbl('users') . " WHERE id = ? AND role IN ('admin', 'commerciale')");
        $st->execute([$comm]);
        $u = $st->fetch() ?: null;
    }
    if (!$u) return [0, posta_nome_pulito((string)cms_impostazione('sito_nome', CMS_NOME)), (string)$sito];
    $ind = (string)$sito;
    $sua = mb_strtolower(trim((string)$u['email']));
    if ($sua !== '' && function_exists('consegna_mittenti')) {
        try { foreach (consegna_mittenti() as $m) if ($m['verificato_at'] && mb_strtolower((string)$m['email']) === $sua && filter_var($sua, FILTER_VALIDATE_EMAIL)) { $ind = (string)$m['email']; break; } } catch (Throwable $e) {}
    }
    return [(int)$u['id'], posta_nome_pulito((string)($u['display_name'] ?: $u['username'])), $ind];
}

/**
 * Manda l'email personale di un passo delle automazioni. $x (dal nucleo): flusso (id e nome), nodo, iscritto, email, oggetto,
 * testo (già personalizzati, in testo semplice), uscita (l'indirizzo per uscire dalla newsletter, solo nell'intestazione
 * List-Unsubscribe: niente link nel testo). Testo semplice, Message-ID con il codice del CRM (come le email 1:1: la risposta si
 * ritrova), Reply-To la casella collegata, niente pixel né link tracciati. La riga va in crm_email (origine 'flusso').
 * Ritorna ['esito' => ok | saltato | rimbalzo | errore, 'testo' => per il registro dell'automazione].
 */
function crm_email_personale_automazione(array $x): array {
    crm_tabelle_ok();
    $id = (int)($x['iscritto'] ?? 0);
    $st = db()->prepare('SELECT i.*, COALESCE(p.non_contattare, 0) AS non_contattare, COALESCE(p.commerciale_id, 0) AS commerciale_id FROM ' . tbl('newsletter_iscritti') . ' i LEFT JOIN ' . tbl('crm_persone') . ' p ON p.contatto_id = i.id WHERE i.id = ?');
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) return ['esito' => 'saltato', 'testo' => 'email personale non mandata: il contatto non c\'è più'];
    // Le regole delle automazioni (solo chi è iscritto) le ha già guardate il nucleo; qui quelle del CRM in più.
    if ((string)$p['stato'] !== 'attivo') return ['esito' => 'saltato', 'testo' => 'email personale non mandata: non è iscritto'];
    [$puo, $perche] = crm_email_puo($p);
    if (!$puo) return ['esito' => 'saltato', 'testo' => 'email personale non mandata: ' . mb_strtolower(mb_substr($perche, 0, 1)) . mb_substr($perche, 1)];
    $oggetto = mb_substr(trim(posta_nome_pulito((string)($x['oggetto'] ?? ''))), 0, 200);
    $testo = str_replace(["\r\n", "\r"], "\n", (string)($x['testo'] ?? ''));
    $testo = mb_substr(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $testo) ?? '', 0, 50000);
    if ($oggetto === '' || trim($testo) === '') return ['esito' => 'saltato', 'testo' => 'email personale non mandata: oggetto o testo vuoto'];
    [$comm, $nome, $da] = crm_email_personale_mittente((int)$p['commerciale_id']);
    if (!filter_var($da, FILTER_VALIDATE_EMAIL)) return ['esito' => 'errore', 'testo' => 'manca l\'indirizzo del mittente del sito (Impostazioni, Configurazione email)'];
    $dominio = substr((string)strrchr($da, '@'), 1) ?: (string)(parse_url(cms_url_sito(), PHP_URL_HOST) ?: 'localhost');
    $codice = bin2hex(random_bytes(12));
    $mid = '<crm-' . $codice . '.' . bin2hex(random_bytes(6)) . '@' . preg_replace('/[^A-Za-z0-9.-]/', '', $dominio) . '>';
    $int = 'From: ' . posta_nome_indirizzo($nome, $da) . "\r\n";
    $imap = crm_imap_cfg();
    if (filter_var($imap['indirizzo'], FILTER_VALIDATE_EMAIL) && $imap['indirizzo'] !== $da) $int .= 'Reply-To: ' . posta_nome_indirizzo($nome, $imap['indirizzo']) . "\r\n";
    $int .= 'Message-ID: ' . $mid . "\r\n";
    $usc = (string)($x['uscita'] ?? '');
    if (preg_match('~^https?://[^\s<>"]{1,1000}$~', $usc)) $int .= 'List-Unsubscribe: <' . $usc . ">\r\nList-Unsubscribe-Post: List-Unsubscribe=One-Click\r\n";
    $int .= "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    $ora = date('Y-m-d H:i:s');
    db()->prepare('INSERT INTO ' . tbl('crm_email') . " (contatto_id, direzione, origine, utente_id, oggetto, testo, da_email, da_nome, a_email, message_id, impronta, in_risposta, codice, esito, quando, letta_at, creato) VALUES (?, 'uscita', 'flusso', ?, ?, ?, ?, ?, ?, ?, ?, '', ?, 'invio', ?, ?, ?)")
        ->execute([$id, $comm, $oggetto, $testo, $da, $nome, (string)$p['email'], $mid, sha1('mid|' . $mid), $codice, $ora, $ora, $ora]);
    $riga = (int)db()->lastInsertId();
    $ok = posta_invia((string)$p['email'], $oggetto, $testo, $int, 'flusso');
    db()->prepare('UPDATE ' . tbl('crm_email') . ' SET esito = ?, errore = ? WHERE id = ?')->execute([$ok ? 'ok' : 'errore', $ok ? '' : mb_substr(posta_errore(), 0, 255), $riga]);
    if (!$ok) return ['esito' => posta_esito() === 'rimbalzo' ? 'rimbalzo' : 'errore', 'testo' => 'email personale non partita (' . mb_substr(posta_errore(), 0, 150) . ')'];
    return ['esito' => 'ok', 'testo' => 'email personale «' . $oggetto . '» da ' . $nome . ($comm ? '' : ' (senza commerciale: dal mittente del sito)')];
}

