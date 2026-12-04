<?php
/**
 * Addon licenze-vendita (2.71.0): le licenze di prova e le richieste di prova. Manuale tecnico, capitolo 71.
 *
 * Una prova si dà in due modi: dal pannello ("Dai una licenza di prova", lv_prova_dai con origine "pannello") o approvando una
 * richiesta arrivata dalla pagina pubblica /licenze/prova/ (lv_richiesta_crea, lv_richiesta_decidi). Regole:
 *   - giorni da 1 a LV_PROVA_MAX (90); niente pagamento, niente rinnovo, tolleranza 0;
 *   - una sola prova per lo stesso blocco sullo stesso dominio o account Hubble (tabella lv_prove), salvo "forza" di Danilo;
 *   - una prova non sostituisce né accorcia una licenza pagata viva: i blocchi già pagati si tolgono dalla prova, gli altri si
 *     aggiungono fino alla fine della prova (lv_dati_firma in lv.php li firma con prova_blocchi e prova_fino);
 *   - una licenza sospesa o revocata non riceve prove.
 * Tabelle: lv_prove (ogni blocco provato: chiave, blocco, dal, al, origine, forzata), lv_richieste (le richieste pubbliche).
 */
require_once __DIR__ . '/lv.php';

/**
 * Il bersaglio di una prova o di una richiesta. Ritorna ['tipo', 'chiave', 'dominio', 'account', 'console'];
 * RuntimeException con una frase se non va.
 */
function lv_bersaglio(string $tipo, string $dominio, string $account, string $console): array {
    if ($tipo === 'hubble') {
        $a = lv_account($account);
        if ($a === '') throw new RuntimeException('Scrivi l\'email dell\'account Hubble, quella con cui il tecnico entra nella console.');
        $c = lv_console($console !== '' ? $console : lv_console_ammessa());
        if ($c === '') throw new RuntimeException('La console Hubble è solo ' . lv_console_ammessa() . '.');
        return ['tipo' => 'hubble', 'chiave' => lv_chiave_hubble($a, $c), 'dominio' => '', 'account' => $a, 'console' => $c];
    }
    $d = lv_dominio($dominio);
    if ($d === '') throw new RuntimeException('Scrivi il dominio del sito, per esempio esempio.it (senza https:// e senza www).');
    return ['tipo' => 'sito', 'chiave' => $d, 'dominio' => $d, 'account' => '', 'console' => ''];
}

/** Il numero di giorni di una prova, controllato: da 1 a LV_PROVA_MAX; RuntimeException altrimenti. */
function lv_prova_giorni($g): int {
    $g = is_int($g) ? (string)$g : trim((string)$g);
    if (!preg_match('/^\d{1,3}$/', $g) || (int)$g < 1 || (int)$g > LV_PROVA_MAX) throw new RuntimeException('I giorni di prova vanno da 1 a ' . LV_PROVA_MAX . '.');
    return (int)$g;
}

/** I blocchi già provati per un bersaglio (fra quelli dati). */
function lv_prove_gia(string $chiave, array $blocchi): array {
    if (!$blocchi) return [];
    lv_schema();
    $s = db()->prepare('SELECT DISTINCT blocco FROM ' . tbl('lv_prove') . ' WHERE chiave = ? AND blocco IN (' . implode(',', array_fill(0, count($blocchi), '?')) . ')');
    $s->execute(array_merge([$chiave], $blocchi));
    return array_map('strval', $s->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Dà una licenza di prova. $p: tipo (sito|hubble), dominio, account, console, blocchi[], giorni, siti_extra (con hubble_siti, da 1 a
 * 200, 5 se manca), email (dove mandarla), nota. $origine: pannello|richiesta. $forza: anche se quel blocco è già stato provato.
 * Ritorna ['licenza' => riga, 'testo' => licenza firmata, 'messaggio' => frase]. RuntimeException con una frase se non va.
 */
function lv_prova_dai(array $p, string $origine = 'pannello', bool $forza = false, string $chi = ''): array {
    lv_schema();
    if (!lv_chiavi()) throw new RuntimeException('La chiave delle licenze non è disponibile (sodium mancante, o il segreto del sito è cambiato): non posso firmare.');
    $tipo = ($p['tipo'] ?? '') === 'hubble' ? 'hubble' : 'sito';
    $b = lv_bersaglio($tipo, (string)($p['dominio'] ?? ''), (string)($p['account'] ?? ''), (string)($p['console'] ?? ''));
    $giorni = lv_prova_giorni($p['giorni'] ?? '');
    $blocchi = lv_blocchi_scelti($p['blocchi'] ?? [], $tipo);
    if (!$blocchi) throw new RuntimeException('Scegli almeno un blocco da provare.');
    $email = strtolower(trim((string)($p['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) throw new RuntimeException('Scrivi l\'email a cui mandare la licenza di prova.');
    $siti = 0;
    if (in_array('hubble_siti', $blocchi, true)) {
        $sx = trim((string)($p['siti_extra'] ?? LV_PACCHETTO));
        if (!preg_match('/^\d{1,3}$/', $sx) || (int)$sx < 1 || (int)$sx > 200) throw new RuntimeException('I siti in più da provare vanno da 1 a 200.');
        $siti = (int)$sx;
    }
    $nota = mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string)($p['nota'] ?? ''))), 0, 200);
    $nome = 'lv_prova_' . substr(hash('sha256', DB_NAME . '|' . DB_PREFIX . '|' . $b['chiave']), 0, 32);
    $lk = db()->prepare('SELECT GET_LOCK(?, 10)');
    $lk->execute([$nome]);
    if ((int)$lk->fetchColumn() !== 1) throw new RuntimeException('Un\'altra operazione su questa licenza è in corso: riprova fra qualche secondo.');
    try {
        $oggi = date('Y-m-d');
        $es = lv_licenza_dominio($b['chiave']);
        if ($es && in_array($es['stato'], ['sospesa', 'revocata'], true)) throw new RuntimeException('La licenza di ' . lv_nome($es) . ' è ' . $es['stato'] . ': prima riattivala dal registro.');
        if ($es && (int)$es['omaggio'] === 1 && $es['scade'] >= $oggi) throw new RuntimeException(lv_nome($es) . ' ha già una licenza omaggio: cambiala dal registro invece di dare una prova.');
        // Una prova non sostituisce né accorcia la licenza pagata: i blocchi già pagati (e vivi) non si provano.
        if ($es && trim((string)$es['blocchi']) !== '' && $oggi <= date('Y-m-d', strtotime($es['scade'] . ' +' . LV_TOLLERANZA . ' days'))) {
            $pagati = array_filter(explode(',', (string)$es['blocchi']));
            if (in_array('tutto', $pagati, true)) $pagati = array_merge($pagati, LV_TUTTO);
            $blocchi = array_values(array_diff($blocchi, $pagati));
            if (!$blocchi) throw new RuntimeException('Questi blocchi sono già nella licenza pagata di ' . lv_nome($es) . ': non serve una prova.');
            if (!in_array('hubble_siti', $blocchi, true)) $siti = 0;
        }
        $gia = lv_prove_gia($b['chiave'], $blocchi);
        if ($gia && !$forza) throw new RuntimeException(($tipo === 'hubble' ? 'Questo account Hubble' : 'Il sito ' . $b['dominio']) . ' ha già avuto una prova di: ' . implode(', ', array_map('lv_nome_blocco', $gia)) . '. Una prova per blocco; per darla lo stesso spunta "Dai la prova anche se l\'ha già avuta".');
        $al = date('Y-m-d', strtotime($oggi . ' +' . $giorni . ' days'));
        $nuovi = $blocchi; // in lv_prove solo i blocchi dati adesso, non quelli della prova già in corso
        if ($es && lv_prova_in_corso($es, $oggi)) {
            // Una prova già in corso: i blocchi si sommano, la fine è la più lontana.
            $blocchi = array_values(array_unique(array_merge(array_filter(explode(',', (string)$es['prova_blocchi'])), $blocchi)));
            sort($blocchi);
            if ((string)$es['prova_scade'] > $al) $al = (string)$es['prova_scade'];
            if (!$siti) $siti = (int)$es['prova_siti_extra'];
        }
        if (!$es) {
            $campi = ['codice' => 'PL-' . strtoupper(bin2hex(random_bytes(5))), 'dominio' => $b['chiave'], 'tipo' => $tipo, 'account' => $b['account'], 'console' => $b['console'],
                'blocchi' => '', 'periodo' => 'mensile', 'stato' => 'attiva', 'rinnovo' => 0, 'scade' => $al, 'email' => $email,
                'prova_blocchi' => implode(',', $blocchi), 'prova_scade' => $al, 'prova_siti_extra' => $siti, 'creata' => date('Y-m-d H:i:s')];
            $col = implode(', ', array_map(fn($k) => "`$k`", array_keys($campi)));
            db()->prepare('INSERT INTO ' . tbl('lv_licenze') . " ($col) VALUES (" . implode(', ', array_fill(0, count($campi), '?')) . ')')->execute(array_values($campi));
            $id = (int)db()->lastInsertId();
        } else {
            $id = (int)$es['id'];
            $agg = ['prova_blocchi' => implode(',', $blocchi), 'prova_scade' => $al, 'prova_siti_extra' => $siti, 'prova_avvisata' => null];
            if (trim((string)$es['blocchi']) === '') { $agg['scade'] = $al; $agg['rinnovo'] = 0; }
            if (!filter_var((string)$es['email'], FILTER_VALIDATE_EMAIL)) $agg['email'] = $email;
            $set = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($agg)));
            db()->prepare('UPDATE ' . tbl('lv_licenze') . " SET $set WHERE id = ?")->execute(array_merge(array_values($agg), [$id]));
        }
        $ins = db()->prepare('INSERT INTO ' . tbl('lv_prove') . ' (chiave, blocco, licenza_id, giorni, dal, al, origine, forzata, quando) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
        foreach ($nuovi as $bl) $ins->execute([$b['chiave'], $bl, $id, $giorni, $oggi, $al, $origine === 'richiesta' ? 'richiesta' : 'pannello', $gia && in_array($bl, $gia, true) ? 1 : 0]);
        lv_storia($id, 'Prova di ' . $giorni . ' giorni (fino al ' . date('d/m/Y', strtotime($al)) . '): ' . lv_blocchi_testo(implode(',', $nuovi), 0, $siti)
            . ($origine === 'richiesta' ? ', da una richiesta' : '') . ($chi !== '' ? ', data da ' . $chi : '') . ($gia ? ', forzata' : '') . ($nota !== '' ? '. Nota: ' . $nota : '') . '.');
        $testo = lv_emetti($id, 'prova fino al ' . date('d/m/Y', strtotime($al)));
        $l = lv_licenza($id);
        lv_email_evento($l, 'prova', ['licenza' => $testo, 'a' => $email]);
        return ['licenza' => $l, 'testo' => $testo, 'messaggio' => 'Licenza di prova data a ' . lv_nome($l) . ' fino al ' . date('d/m/Y', strtotime($al)) . ' e mandata a ' . $email . '.'];
    } finally {
        db()->prepare('SELECT RELEASE_LOCK(?)')->execute([$nome]);
    }
}

// ------------------------------------------------------------ Richieste di prova

/** Il segno del modulo pubblico: quando è stato aperto, firmato (niente invii in meno di 3 secondi, niente moduli vecchi di ore). */
function lv_richiesta_segno(): string {
    if (!function_exists('moduli_segreto')) require_once cms_radice() . '/includes/moduli.php';
    $t = (string)time();
    return $t . '.' . substr(hash_hmac('sha256', 'lv-prova|' . $t, moduli_segreto()), 0, 32);
}

function lv_richiesta_segno_ok(string $s): bool {
    if (!function_exists('moduli_segreto')) require_once cms_radice() . '/includes/moduli.php';
    if (!preg_match('/^(\d{9,11})\.([a-f0-9]{32})$/', $s, $m)) return false;
    $eta = time() - (int)$m[1];
    if ($eta < (defined('CMS_LV_PROVA_ATTESA') ? (int)CMS_LV_PROVA_ATTESA : 3) || $eta > 7200) return false; // la costante solo per le prove
    return hash_equals(substr(hash_hmac('sha256', 'lv-prova|' . $m[1], moduli_segreto()), 0, 32), $m[2]);
}

/** Un testo scritto dal pubblico, ripulito: niente caratteri di controllo (tranne gli a capo), niente caratteri a 4 byte, lunghezza massima. */
function lv_testo_pubblico($v, int $max, bool $righe = false): string {
    $v = is_string($v) ? $v : '';
    $v = (string)mb_convert_encoding($v, 'UTF-8', 'UTF-8');
    $v = (string)preg_replace($righe ? '/[\x00-\x09\x0B-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', ' ', $v);
    $v = (string)preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $v);
    return mb_substr(trim($v), 0, $max);
}

/**
 * Una richiesta di prova dalla pagina pubblica. Ritorna [dati puliti, errori per campo, errore generale]. Se va, salva la
 * richiesta e manda l'email agli avvisi; non dà niente da sola.
 */
function lv_richiesta_crea(array $p): array {
    lv_schema();
    $e = [];
    $tipo = ($p['tipo'] ?? '') === 'hubble' ? 'hubble' : 'sito';
    $d = ['tipo' => $tipo, 'dominio' => lv_testo_pubblico($p['dominio'] ?? '', 200), 'account' => lv_testo_pubblico($p['account'] ?? '', 190),
        'console' => lv_testo_pubblico($p['console'] ?? '', 200), 'email' => strtolower(lv_testo_pubblico($p['email'] ?? '', 190)),
        'blocchi' => lv_blocchi_puliti(is_array($p['blocchi'] ?? null) ? $p['blocchi'] : [], $tipo), 'perche' => lv_testo_pubblico($p['perche'] ?? '', 1000, true)];
    // Le difese dei form: campo esca, tempo minimo e massimo, limite per indirizzo IP (impronta).
    if (($p['sito_web'] ?? '') !== '' || !lv_richiesta_segno_ok(is_string($p['_s'] ?? null) ? $p['_s'] : '')) return [$d, [], 'La richiesta non è valida: ricarica la pagina, compila il modulo e invialo di nuovo.'];
    try { $b = lv_bersaglio($tipo, $d['dominio'], $d['account'], $d['console']); } catch (RuntimeException $x) { $e[$tipo === 'hubble' ? 'account' : 'dominio'] = $x->getMessage(); $b = null; }
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $e['email'] = 'Scrivi un indirizzo email valido: lì arriva la risposta.';
    if (!$d['blocchi']) $e['blocchi'] = 'Scegli almeno una cosa da provare.';
    if (mb_strlen($d['perche']) < 10) $e['perche'] = 'Scrivi in poche parole perché vuoi provarlo (almeno 10 caratteri).';
    elseif (preg_match_all('~https?://|www\.~i', $d['perche']) > 2) $e['perche'] = 'Togli i link dal testo: ne bastano al massimo due.';
    if (empty($p['consenso'])) $e['consenso'] = 'Per mandare la richiesta serve il consenso al trattamento dei dati.';
    if ($e) return [$d, $e, 'Controlla i campi segnati qui sotto.'];
    if (!function_exists('lv_ip_impronta')) require_once __DIR__ . '/ordini.php';
    $ip = lv_ip_impronta();
    $n = db()->prepare('SELECT SUM(creata > (NOW() - INTERVAL 1 HOUR)), COUNT(*) FROM ' . tbl('lv_richieste') . ' WHERE ip = ? AND creata > (NOW() - INTERVAL 1 DAY)');
    $n->execute([$ip]);
    [$ora, $giorno] = array_map('intval', $n->fetch(PDO::FETCH_NUM) ?: [0, 0]);
    if ($ora >= LV_RICHIESTE_ORA || $giorno >= LV_RICHIESTE_GIORNO) return [$d, [], 'Hai già mandato diverse richieste da questa connessione. Riprova più tardi.'];
    $ap = db()->prepare('SELECT COUNT(*) FROM ' . tbl('lv_richieste') . " WHERE chiave = ? AND stato = 'nuova'");
    $ap->execute([$b['chiave']]);
    if ((int)$ap->fetchColumn() > 0) return [$d, [], 'C\'è già una richiesta di prova aperta per ' . ($tipo === 'hubble' ? 'questo account Hubble' : $b['dominio']) . ': ti rispondiamo presto per email.'];
    db()->prepare('INSERT INTO ' . tbl('lv_richieste') . ' (tipo, chiave, dominio, account, console, email, blocchi, perche, stato, ip, creata) VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'nuova\', ?, NOW())')
        ->execute([$tipo, $b['chiave'], $b['dominio'], $b['account'], $b['console'], $d['email'], implode(',', $d['blocchi']), $d['perche'], $ip]);
    $id = (int)db()->lastInsertId();
    try {
        require_once cms_radice() . '/includes/posta.php';
        $dan = lv_email_avvisi();
        $chi = $tipo === 'hubble' ? 'l\'account Hubble ' . $b['account'] : $b['dominio'];
        if ($dan !== '' && filter_var($dan, FILTER_VALIDATE_EMAIL)) posta_invia($dan, '[plumeCMS] Richiesta di prova: ' . $chi,
            "Richiesta di prova per $chi da " . $d['email'] . ".\nVuole provare: " . lv_blocchi_testo(implode(',', $d['blocchi'])) . "\nPerché: " . $d['perche']
            . "\n\nApprova o rifiuta qui: " . lv_url_pannello() . "addon-pagina.php?a=licenze-vendita&p=richieste\n", '', 'licenze');
    } catch (Throwable $x) { error_log('licenze-vendita, avviso richiesta: ' . $x->getMessage()); }
    return [$d + ['id' => $id], [], ''];
}

function lv_richiesta(int $id): ?array {
    lv_schema();
    $s = db()->prepare('SELECT * FROM ' . tbl('lv_richieste') . ' WHERE id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

/**
 * Approva (con i giorni scelti) o rifiuta (con un motivo facoltativo) una richiesta. Email al richiedente in tutti e due i casi.
 * Ritorna una frase; RuntimeException se non va (la richiesta resta aperta).
 */
function lv_richiesta_decidi(int $id, string $cosa, $giorni, string $motivo, bool $forza, string $chi): string {
    $r = lv_richiesta($id);
    if (!$r) throw new RuntimeException('Richiesta non trovata.');
    if ($r['stato'] !== 'nuova') throw new RuntimeException('Questa richiesta è già stata ' . ($r['stato'] === 'approvata' ? 'approvata' : 'rifiutata') . '.');
    $motivo = mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F]/u', ' ', $motivo)), 0, 300);
    $up = db()->prepare('UPDATE ' . tbl('lv_richieste') . " SET stato = ?, motivo = ?, giorni = ?, licenza_id = ?, decisa = NOW(), deciso_da = ? WHERE id = ? AND stato = 'nuova'");
    if ($cosa === 'approva') {
        $g = lv_prova_giorni($giorni);
        $x = lv_prova_dai(['tipo' => $r['tipo'], 'dominio' => $r['dominio'], 'account' => $r['account'], 'console' => $r['console'],
            'blocchi' => array_filter(explode(',', (string)$r['blocchi'])), 'giorni' => $g, 'email' => $r['email']], 'richiesta', $forza, $chi);
        $up->execute(['approvata', $motivo, $g, (int)$x['licenza']['id'], mb_substr($chi, 0, 100), $id]);
        return 'Richiesta approvata: ' . $x['messaggio'];
    }
    if ($cosa !== 'rifiuta') throw new RuntimeException('Azione sconosciuta.');
    $up->execute(['rifiutata', $motivo, 0, null, mb_substr($chi, 0, 100), $id]);
    try {
        require_once cms_radice() . '/includes/posta.php';
        $nome = $r['tipo'] === 'hubble' ? 'l\'account Hubble ' . $r['account'] : $r['dominio'];
        posta_invia((string)$r['email'], 'La tua richiesta di prova plumeCMS per ' . $nome,
            "Ciao,\n\ngrazie per l'interesse. Questa volta non possiamo darti la prova che hai chiesto per $nome."
            . ($motivo !== '' ? "\nIl motivo: $motivo" : '') . "\n\nPuoi sempre comprare la licenza: " . rtrim(cms_url_sito(), '/') . '/licenze/acquista/'
            . ($r['tipo'] === 'hubble' ? '?tipo=hubble&account=' . rawurlencode((string)$r['account']) . '&console=' . rawurlencode((string)$r['console']) : '?dominio=' . rawurlencode((string)$r['dominio'])) . "\n", '', 'licenze');
    } catch (Throwable $x) { error_log('licenze-vendita, rifiuto richiesta: ' . $x->getMessage()); }
    return 'Richiesta rifiutata: abbiamo scritto a ' . $r['email'] . '.';
}

// ------------------------------------------------------------ Licenze omaggio

/** I blocchi scelti nel pannello: uno sconosciuto per il tipo fa rifiutare tutto (niente blocchi inventati in silenzio). */
function lv_blocchi_scelti($b, string $tipo): array {
    $b = is_array($b) ? $b : [];
    foreach ($b as $x) if (!is_string($x) || !in_array($x, lv_blocchi_tipo($tipo), true)) throw new RuntimeException('Fra i blocchi scelti ce n\'è uno che non esiste per questo tipo di licenza.');
    return lv_blocchi_puliti($b, $tipo);
}

/**
 * 2.71.0: dà o cambia una licenza omaggio ("free all", richiesta di Danilo). $p: tipo, dominio, account, console, blocchi[],
 * siti_extra (hubble, 1-10000 con hubble_siti), commerciali_extra (sito, 0-500), scade ('' = senza scadenza, cioè LV_OMAGGIO_SEMPRE,
 * oppure una data futura AAAA-MM-GG), nota (per esempio "Danilo", "socio"), email (facoltativa: lì parte la licenza).
 *   - nessuna riga: nasce una riga omaggio;
 *   - una licenza pagata viva: l'omaggio la unisce (blocchi di entrambe, extra il più alto) e il rinnovo a pagamento si ferma, con
 *     un avviso a Danilo;
 *   - un omaggio che c'è già: blocchi, extra e scadenza diventano quelli scelti adesso (modifica);
 *   - una prova: l'omaggio la sostituisce; una licenza sospesa o revocata torna attiva.
 * Ritorna ['licenza', 'testo', 'messaggio']; RuntimeException con una frase se non va.
 */
function lv_omaggio_dai(array $p, string $chi = ''): array {
    lv_schema();
    if (!lv_chiavi()) throw new RuntimeException('La chiave delle licenze non è disponibile (sodium mancante, o il segreto del sito è cambiato): non posso firmare.');
    $tipo = ($p['tipo'] ?? '') === 'hubble' ? 'hubble' : 'sito';
    $b = lv_bersaglio($tipo, (string)($p['dominio'] ?? ''), (string)($p['account'] ?? ''), (string)($p['console'] ?? ''));
    $blocchi = lv_blocchi_scelti($p['blocchi'] ?? [], $tipo);
    if (!$blocchi) throw new RuntimeException('Scegli almeno un blocco da regalare.');
    $num = function (string $k, int $max) use ($p): int {
        $v = trim((string)($p[$k] ?? '0'));
        if ($v === '') return 0;
        if (!preg_match('/^\d{1,5}$/', $v) || (int)$v > $max) throw new RuntimeException('Il numero di ' . ($k === 'siti_extra' ? 'siti in più' : 'commerciali in più') . ' va da 0 a ' . $max . '.');
        return (int)$v;
    };
    $siti = in_array('hubble_siti', $blocchi, true) ? $num('siti_extra', 10000) : 0;
    if (in_array('hubble_siti', $blocchi, true) && $siti < 1) throw new RuntimeException('Scrivi quanti siti in più regalare (almeno 1).');
    $comm = $tipo === 'sito' && (in_array('squadra', $blocchi, true) || in_array('tutto', $blocchi, true)) ? $num('commerciali_extra', 500) : 0;
    $scade = trim((string)($p['scade'] ?? ''));
    if ($scade === '' || $scade === LV_OMAGGIO_SEMPRE) $scade = LV_OMAGGIO_SEMPRE;
    elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $scade) || !checkdate((int)substr($scade, 5, 2), (int)substr($scade, 8, 2), (int)substr($scade, 0, 4)) || $scade <= date('Y-m-d') || $scade > LV_OMAGGIO_SEMPRE)
        throw new RuntimeException('La data di fine dell\'omaggio deve essere dopo oggi (oppure scegli "Senza scadenza").');
    $nota = mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string)preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', (string)($p['nota'] ?? '')))), 0, 200);
    $email = strtolower(trim((string)($p['email'] ?? '')));
    if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190)) throw new RuntimeException('L\'email non è valida: scrivila giusta oppure lasciala vuota.');
    $nome = 'lv_prova_' . substr(hash('sha256', DB_NAME . '|' . DB_PREFIX . '|' . $b['chiave']), 0, 32);
    $lk = db()->prepare('SELECT GET_LOCK(?, 10)');
    $lk->execute([$nome]);
    if ((int)$lk->fetchColumn() !== 1) throw new RuntimeException('Un\'altra operazione su questa licenza è in corso: riprova fra qualche secondo.');
    try {
        $oggi = date('Y-m-d');
        $es = lv_licenza_dominio($b['chiave']);
        $unita = false; $fermato = false;
        if ($es && (int)$es['omaggio'] !== 1 && $es['stato'] === 'attiva' && trim((string)$es['blocchi']) !== '' && $oggi <= date('Y-m-d', strtotime($es['scade'] . ' +' . LV_TOLLERANZA . ' days'))) {
            $blocchi = lv_blocchi_puliti(array_merge($blocchi, array_filter(explode(',', (string)$es['blocchi']))), $tipo);
            $siti = max($siti, in_array('hubble_siti', explode(',', (string)$es['blocchi']), true) ? (int)$es['siti_extra'] : 0);
            $comm = max($comm, (int)$es['commerciali_extra']);
            $unita = true;
            $fermato = (int)$es['rinnovo'] === 1;
        }
        $campi = ['tipo' => $tipo, 'account' => $b['account'], 'console' => $b['console'], 'blocchi' => implode(',', $blocchi), 'siti_extra' => $siti, 'commerciali_extra' => $comm,
            'stato' => 'attiva', 'rinnovo' => 0, 'scade' => $scade, 'omaggio' => 1, 'nota' => $nota, 'prova_blocchi' => '', 'prova_scade' => null, 'prova_siti_extra' => 0,
            'tentativi' => 0, 'prossimo_tentativo' => null, 'promemoria_per' => null, 'scaduta_avvisata' => null];
        if ($email !== '' && (!$es || !filter_var((string)$es['email'], FILTER_VALIDATE_EMAIL))) $campi['email'] = $email;
        if (!$es) {
            $campi = ['codice' => 'PL-' . strtoupper(bin2hex(random_bytes(5))), 'dominio' => $b['chiave'], 'periodo' => 'mensile', 'creata' => date('Y-m-d H:i:s')] + $campi;
            $col = implode(', ', array_map(fn($k) => "`$k`", array_keys($campi)));
            db()->prepare('INSERT INTO ' . tbl('lv_licenze') . " ($col) VALUES (" . implode(', ', array_fill(0, count($campi), '?')) . ')')->execute(array_values($campi));
            $id = (int)db()->lastInsertId();
        } else {
            $id = (int)$es['id'];
            $set = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($campi)));
            db()->prepare('UPDATE ' . tbl('lv_licenze') . " SET $set WHERE id = ?")->execute(array_merge(array_values($campi), [$id]));
        }
        $quando = $scade >= LV_OMAGGIO_SEMPRE ? 'senza scadenza' : 'fino al ' . date('d/m/Y', strtotime($scade));
        lv_storia($id, ($es && (int)$es['omaggio'] === 1 ? 'Omaggio cambiato' : 'Licenza omaggio') . ($chi !== '' ? ' da ' . $chi : '') . ', ' . $quando . ': '
            . lv_blocchi_testo(implode(',', $blocchi), $comm, $siti) . ($unita ? ' (unita alla licenza pagata)' : '') . ($nota !== '' ? '. Nota: ' . $nota : '') . '.');
        if ($fermato) lv_storia($id, 'Rinnovo a pagamento fermato: c\'è la licenza omaggio.');
        $testo = lv_emetti($id, 'omaggio ' . $quando);
        $l = lv_licenza($id);
        try {
            require_once cms_radice() . '/includes/posta.php';
            if ($fermato) {
                $dan = lv_email_avvisi();
                if ($dan !== '' && filter_var($dan, FILTER_VALIDATE_EMAIL)) posta_invia($dan, '[plumeCMS] Rinnovo fermato per l\'omaggio: ' . lv_nome($l),
                    'La licenza pagata di ' . lv_nome($l) . ' aveva il rinnovo automatico acceso: con la licenza omaggio il rinnovo a pagamento si è fermato. La carta resta salvata presso SumUp; il cliente non riceve più addebiti.' . "\n", '', 'licenze');
            }
            if ($email !== '') posta_invia($email, 'La tua licenza omaggio plumeCMS per ' . lv_nome($l),
                "Ciao,\n\necco la licenza omaggio plumeCMS per " . lv_nome($l) . ", $quando.\nBlocchi: " . lv_blocchi_testo(implode(',', $blocchi), $comm, $siti) . ".\nNon paghi niente e non si rinnova.\n\n"
                . ($tipo === 'hubble' ? 'Nella console Hubble: pagina Licenze, "Controlla adesso".' : 'Nel pannello del sito: Impostazioni > Licenze, "Controlla adesso" oppure "Incolla una licenza" con il testo qui sotto.') . "\n\n" . $testo . "\n", '', 'licenze');
        } catch (Throwable $x) { error_log('licenze-vendita, email omaggio: ' . $x->getMessage()); }
        return ['licenza' => $l, 'testo' => $testo, 'messaggio' => 'Licenza omaggio per ' . lv_nome($l) . ', ' . $quando . ($unita ? ', unita alla licenza pagata' : '') . ($fermato ? '; il rinnovo a pagamento si è fermato' : '') . '.'];
    } finally {
        db()->prepare('SELECT RELEASE_LOCK(?)')->execute([$nome]);
    }
}
