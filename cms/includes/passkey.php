<?php
/**
 * 3.16.0: entrare con l'impronta, il volto o il PIN del dispositivo (passkey, lo standard dei browser per le credenziali
 * a chiave pubblica). PHP puro, senza librerie: un lettore CBOR minimo, la chiave COSE del dispositivo trasformata in PEM e
 * la firma controllata con openssl_verify. Niente attestazione (attestation "none"): il sito non chiede chi ha costruito il
 * dispositivo, solo che la firma sia della chiave registrata.
 *
 * Il dispositivo tiene la chiave privata; il sito tiene solo la chiave pubblica (colonna chiave, in PEM). Ogni accesso firma
 * una sfida monouso di 32 byte legata alla sessione (due minuti), con l'indirizzo del sito dentro: una pagina falsa con un
 * altro indirizzo non ottiene una firma che qui valga.
 *
 * Controlli di ogni firma (passkey_verifica_dati): tipo, sfida, origine uguale all'indirizzo del sito, impronta del dominio
 * (rpId: il nome del dominio, anche con il CMS in una cartella), presenza (UP) e verifica dell'utente (UV: impronta, volto o
 * PIN), contatore delle firme che non torna indietro, credenziale di un utente che c'è ancora.
 *
 * Funziona solo in https o su localhost (regola dei browser): altrove passkey_stato() spiega perché, e i pulsanti non compaiono.
 * Le funzioni stanno dentro un if: un file vecchio rimasto in memoria non si scontra con questo.
 */
if (!function_exists('passkey_stato')) {

define('PASSKEY_SFIDA_SECONDI', 120);   // la sfida vale due minuti
define('PASSKEY_MAX_PER_UTENTE', 20);   // dispositivi per utente

/** La tabella delle passkey (una riga per dispositivo), al primo uso. */
function passkey_installa(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    if (get_setting('passkey_schema', '') === '1') return;
    db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('passkey') . ' (
  `id` int NOT NULL AUTO_INCREMENT, `utente_id` int NOT NULL, `cred_hash` char(64) NOT NULL, `cred_id` varchar(1400) NOT NULL,
  `handle` char(64) NOT NULL, `chiave` text NOT NULL, `alg` smallint NOT NULL, `contatore` bigint unsigned NOT NULL DEFAULT 0,
  `nome` varchar(100) NOT NULL DEFAULT \'\', `contesto` varchar(10) NOT NULL DEFAULT \'pannello\', `creata` datetime NOT NULL,
  `ultimo_uso` datetime DEFAULT NULL, `ultimo_ip` varchar(45) NOT NULL DEFAULT \'\',
  PRIMARY KEY (`id`), UNIQUE KEY `cred_hash` (`cred_hash`), KEY `utente_id` (`utente_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    save_setting('passkey_schema', '1');
}

// ------------------------------------------------------------ Si può usare qui?

/** L'origine del sito (schema, host e porta, senza la porta di serie): quella che il browser scrive nella firma. */
function passkey_origine(): string {
    $u = function_exists('cms_url_sito') ? cms_url_sito() : '';
    return passkey_origine_di($u);
}

function passkey_origine_di(string $u): string {
    $p = parse_url($u);
    if (!$p || empty($p['scheme']) || empty($p['host'])) return '';
    $s = strtolower($p['scheme']);
    $porta = isset($p['port']) ? (int)$p['port'] : 0;
    if (($s === 'https' && $porta === 443) || ($s === 'http' && $porta === 80)) $porta = 0;
    return $s . '://' . strtolower($p['host']) . ($porta ? ':' . $porta : '');
}

/** Il dominio a cui il dispositivo lega la passkey (rpId): l'host del sito, senza porta e senza cartella. */
function passkey_rp_id(): string {
    return strtolower((string)parse_url(passkey_origine(), PHP_URL_HOST));
}

function passkey_localhost(string $host): bool {
    return $host === 'localhost' || str_ends_with($host, '.localhost');
}

/**
 * '' se l'accesso con l'impronta si può usare da questa richiesta; altrimenti il motivo in parole semplici (lo mostra il
 * pannello al posto del pulsante).
 */
function passkey_stato(): string {
    if (!function_exists('openssl_verify') || !function_exists('openssl_pkey_get_public') || !function_exists('hash')) {
        return 'Il server del sito non ha le funzioni di cifratura che servono (l\'estensione openssl di PHP). Chiedi al tuo hosting di accenderla: è gratuita e quasi sempre già presente.';
    }
    $o = passkey_origine();
    $host = passkey_rp_id();
    if ($o === '' || $host === '') return 'L\'indirizzo del sito non è impostato: scrivilo in Impostazioni, Indirizzo del sito.';
    if (filter_var(trim($host, '[]'), FILTER_VALIDATE_IP)) return 'Funziona solo con un nome di dominio (per esempio www.bottegarossi.it), non con un indirizzo fatto di numeri.';
    if (!str_starts_with($o, 'https://') && !passkey_localhost($host)) {
        return 'Funziona solo con l\'indirizzo sicuro (https://). Il sito adesso è su ' . $o . ': attiva il certificato dal pannello del tuo hosting (in cPanel, voce SSL/TLS Status) e poi scrivi l\'indirizzo con https in Impostazioni, Indirizzo del sito.';
    }
    $qui = function_exists('cms_origine') ? passkey_origine_di(cms_origine()) : '';
    if ($qui !== '' && $qui !== $o) return 'Hai aperto il pannello da ' . $qui . ', ma l\'indirizzo del sito è ' . $o . ': apri il pannello da ' . $o . ' e il pulsante compare.';
    return '';
}

/** Il pulsante "Entra con l'impronta o il volto" va mostrato nella pagina di accesso? Solo se si può e c'è almeno una passkey. */
function passkey_mostra_accesso(): bool {
    try {
        if ((int)get_setting('passkey_n', '0') <= 0) return false;
        return passkey_stato() === '';
    } catch (Throwable $e) { return false; }
}

/** Ricalcola il numero di passkey del sito (impostazione passkey_n: a 0 la pagina di accesso non cambia). */
function passkey_n_aggiorna(): void {
    passkey_installa();
    save_setting('passkey_n', (string)(int)db()->query('SELECT COUNT(*) FROM ' . tbl('passkey'))->fetchColumn());
}

// ------------------------------------------------------------ Base64url, CBOR, chiavi

function passkey_b64u(string $bin): string {
    return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

/** Da base64url a byte; null se il testo non è base64url o supera $max byte. */
function passkey_b64u_leggi($s, int $max = 4096): ?string {
    if (!is_string($s) || $s === '' || strlen($s) > (int)ceil($max * 4 / 3) + 4 || !preg_match('/^[A-Za-z0-9_-]+={0,2}$/', $s)) return null;
    $b = base64_decode(strtr(rtrim($s, '='), '-_', '+/'), true);
    return ($b === false || strlen($b) > $max) ? null : $b;
}

/**
 * Lettore CBOR minimo (RFC 8949): interi, byte, testo, elenchi, mappe, falso/vero/nullo. Niente numeri con la virgola, niente
 * lunghezze indefinite. $o: dove si è arrivati. Eccezione su dati rotti o troppo annidati.
 */
function passkey_cbor(string $s, int &$o, int $prof = 0) {
    if ($prof > 8) throw new RuntimeException('cbor: troppo annidato');
    if ($o >= strlen($s)) throw new RuntimeException('cbor: finito');
    $b = ord($s[$o++]);
    $tipo = $b >> 5; $info = $b & 31;
    if ($info < 24) $n = $info;
    elseif ($info <= 27) {
        $l = 1 << ($info - 24);
        if ($o + $l > strlen($s)) throw new RuntimeException('cbor: corto');
        $n = 0;
        for ($i = 0; $i < $l; $i++) {
            if ($n > (PHP_INT_MAX >> 8)) throw new RuntimeException('cbor: numero enorme');
            $n = ($n << 8) | ord($s[$o + $i]);
        }
        $o += $l;
    } else throw new RuntimeException('cbor: lunghezza non ammessa');
    switch ($tipo) {
        case 0: return $n;
        case 1: return -1 - $n;
        case 2: case 3:
            if ($n > strlen($s) - $o) throw new RuntimeException('cbor: corto');
            $v = substr($s, $o, $n); $o += $n; return $v;
        case 4:
            if ($n > 64) throw new RuntimeException('cbor: elenco troppo lungo');
            $a = [];
            for ($i = 0; $i < $n; $i++) $a[] = passkey_cbor($s, $o, $prof + 1);
            return $a;
        case 5:
            if ($n > 64) throw new RuntimeException('cbor: mappa troppo lunga');
            $m = [];
            for ($i = 0; $i < $n; $i++) {
                $k = passkey_cbor($s, $o, $prof + 1);
                if (!is_int($k) && !is_string($k)) throw new RuntimeException('cbor: chiave strana');
                $m[$k] = passkey_cbor($s, $o, $prof + 1);
            }
            return $m;
        case 7:
            if ($info === 20) return false;
            if ($info === 21) return true;
            if ($info === 22) return null;
            throw new RuntimeException('cbor: valore non ammesso');
    }
    throw new RuntimeException('cbor: tipo non ammesso');
}

/** Lunghezza DER. */
function passkey_der_l(int $n): string {
    if ($n < 128) return chr($n);
    $b = '';
    while ($n > 0) { $b = chr($n & 255) . $b; $n >>= 8; }
    return chr(0x80 | strlen($b)) . $b;
}

function passkey_der(int $tag, string $v): string {
    return chr($tag) . passkey_der_l(strlen($v)) . $v;
}

/** Intero DER senza segno (zero davanti se il primo bit è acceso). */
function passkey_der_int(string $b): string {
    $b = ltrim($b, "\0");
    if ($b === '' || (ord($b[0]) & 0x80)) $b = "\0" . $b;
    return passkey_der(0x02, $b);
}

/**
 * La chiave COSE del dispositivo in PEM, oppure eccezione. Ammesse: ES256 (EC2, curva P-256) e RS256 (RSA, almeno 2048 bit).
 * Ritorna [pem, alg].
 */
function passkey_cose_pem(array $k): array {
    $alg = $k[3] ?? null; $kty = $k[1] ?? null;
    if ($alg === -7 && $kty === 2) {
        $x = $k[-2] ?? null; $y = $k[-3] ?? null;
        if (($k[-1] ?? null) !== 1 || !is_string($x) || !is_string($y) || strlen($x) !== 32 || strlen($y) !== 32) throw new RuntimeException('chiave EC non valida');
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . "\x04" . $x . $y;
    } elseif ($alg === -257 && $kty === 3) {
        $n = $k[-1] ?? null; $e = $k[-2] ?? null;
        if (!is_string($n) || !is_string($e) || strlen(ltrim($n, "\0")) < 256 || strlen($n) > 1024 || $e === '' || strlen($e) > 8) throw new RuntimeException('chiave RSA non valida');
        $rsa = passkey_der(0x30, passkey_der_int($n) . passkey_der_int($e));
        $der = passkey_der(0x30, passkey_der(0x30, hex2bin('06092a864886f70d0101010500')) . passkey_der(0x03, "\0" . $rsa));
    } else {
        throw new RuntimeException('tipo di chiave non ammesso');
    }
    $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
    $chiave = openssl_pkey_get_public($pem);
    if ($chiave === false) throw new RuntimeException('chiave non leggibile');
    return [$pem, (int)$alg];
}

/**
 * I dati del dispositivo (authenticatorData): impronta del dominio, segni (UP, UV, AT), contatore e, alla registrazione,
 * la credenziale nuova con la sua chiave.
 */
function passkey_auth_data(string $d, bool $conCredenziale): array {
    if (strlen($d) < 37) throw new RuntimeException('dati del dispositivo corti');
    $r = ['rp' => substr($d, 0, 32), 'segni' => ord($d[32]), 'contatore' => unpack('N', substr($d, 33, 4))[1]];
    if ($conCredenziale) {
        if (!($r['segni'] & 0x40) || strlen($d) < 55) throw new RuntimeException('manca la credenziale');
        $l = unpack('n', substr($d, 53, 2))[1];
        if ($l < 16 || $l > 1023 || strlen($d) < 55 + $l) throw new RuntimeException('credenziale di lunghezza strana');
        $r['cred'] = substr($d, 55, $l);
        $o = 55 + $l;
        $cose = passkey_cbor($d, $o);
        if (!is_array($cose)) throw new RuntimeException('chiave assente');
        $r['cose'] = $cose;
    }
    return $r;
}

// ------------------------------------------------------------ Sfide

/** L'identificativo dell'utente dentro la passkey (32 byte che non dicono niente di lui): HMAC dell'id con un segreto del sito. */
function passkey_handle(int $uid): string {
    $seg = (string)get_setting('passkey_segreto', '');
    if (!preg_match('/^[a-f0-9]{64}$/', $seg)) { $seg = bin2hex(random_bytes(32)); save_setting('passkey_segreto', $seg); }
    return hash_hmac('sha256', 'utente|' . $uid, $seg, true);
}

/** Una sfida nuova (32 byte), tenuta nella sessione con lo scopo, il contesto e l'ora. Ne vale una sola per volta. */
function passkey_sfida_crea(string $scopo, string $contesto, int $uid = 0, string $nome = ''): string {
    $c = passkey_b64u(random_bytes(32));
    $_SESSION['pk_sfida'] = ['c' => $c, 'scopo' => $scopo, 'contesto' => $contesto, 'uid' => $uid, 'nome' => $nome, 'quando' => time()];
    return $c;
}

/** La sfida della sessione, se è quella scritta dal browser, dello scopo giusto e non scaduta. Muore comunque: è monouso. */
function passkey_sfida_prendi(string $scopo, string $contesto, string $dalBrowser): ?array {
    $s = $_SESSION['pk_sfida'] ?? null;
    unset($_SESSION['pk_sfida']);
    if (!is_array($s) || ($s['scopo'] ?? '') !== $scopo || ($s['contesto'] ?? '') !== $contesto) return null;
    if (time() - (int)($s['quando'] ?? 0) > PASSKEY_SFIDA_SECONDI) return null;
    if (!is_string($s['c'] ?? null) || !hash_equals((string)$s['c'], rtrim($dalBrowser, '='))) return null;
    return $s;
}

/** Legge e controlla clientDataJSON: tipo, sfida, origine. Ritorna [json grezzo, sfida della sessione]. */
function passkey_client_data($in, string $tipo, string $scopo, string $contesto): array {
    $grezzo = passkey_b64u_leggi($in, 4096);
    $cd = $grezzo !== null ? json_decode($grezzo, true) : null;
    if (!is_array($cd)) throw new RuntimeException('dati del browser non leggibili');
    $s = passkey_sfida_prendi($scopo, $contesto, is_string($cd['challenge'] ?? null) ? $cd['challenge'] : '');
    if (($cd['type'] ?? '') !== $tipo) throw new RuntimeException('tipo sbagliato');
    if (!$s) throw new RuntimeException('sfida sbagliata, già usata o scaduta');
    if (!is_string($cd['origin'] ?? null) || $cd['origin'] !== passkey_origine()) throw new RuntimeException('origine sbagliata: ' . mb_substr((string)($cd['origin'] ?? ''), 0, 100));
    if (($cd['crossOrigin'] ?? false) === true) throw new RuntimeException('richiesta da un riquadro di un altro sito');
    return [$grezzo, $s];
}

// ------------------------------------------------------------ Registrare un dispositivo

/** Le opzioni per navigator.credentials.create(): dopo la password giusta (la controlla chi chiama). */
function passkey_opzioni_nuova(array $u, string $contesto, string $nome): array {
    passkey_installa();
    $st = db()->prepare('SELECT cred_id FROM ' . tbl('passkey') . ' WHERE utente_id = ?');
    $st->execute([(int)$u['id']]);
    $gia = $st->fetchAll(PDO::FETCH_COLUMN);
    if (count($gia) >= PASSKEY_MAX_PER_UTENTE) throw new InvalidArgumentException('hai già ' . PASSKEY_MAX_PER_UTENTE . ' dispositivi: togline uno che non usi più.');
    $sito = (string)(function_exists('cms_impostazione') ? cms_impostazione('sito_nome', 'plumeCMS') : 'plumeCMS');
    return [
        'challenge' => passkey_sfida_crea('crea', $contesto, (int)$u['id'], $nome),
        'rp' => ['id' => passkey_rp_id(), 'name' => mb_substr($sito !== '' ? $sito : 'plumeCMS', 0, 60)],
        'user' => ['id' => passkey_b64u(passkey_handle((int)$u['id'])), 'name' => (string)$u['username'], 'displayName' => (string)(($u['display_name'] ?? '') ?: $u['username'])],
        'pubKeyCredParams' => [['type' => 'public-key', 'alg' => -7], ['type' => 'public-key', 'alg' => -257]],
        'authenticatorSelection' => ['residentKey' => 'required', 'requireResidentKey' => true, 'userVerification' => 'required'],
        'attestation' => 'none',
        'timeout' => PASSKEY_SFIDA_SECONDI * 1000,
        'excludeCredentials' => array_map(fn($c) => ['type' => 'public-key', 'id' => $c], $gia),
    ];
}

/** Un nome di dispositivo pulito (una riga, al massimo 60 caratteri, niente caratteri a 4 byte). */
function passkey_nome_pulito($n): string {
    $n = is_string($n) ? $n : '';
    $n = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $n) ?? '';
    $n = preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $n) ?? '';
    return trim(mb_substr(trim(preg_replace('/\s+/u', ' ', $n) ?? ''), 0, 60));
}

/**
 * Registra il dispositivo dalla risposta di navigator.credentials.create(). $in: clientDataJSON e attestationObject in
 * base64url. Eccezione RuntimeException con il motivo tecnico (per il registro) se qualcosa non torna.
 */
function passkey_registra(array $u, array $in, string $contesto): int {
    passkey_installa();
    [, $s] = passkey_client_data($in['clientDataJSON'] ?? null, 'webauthn.create', 'crea', $contesto);
    if ((int)$s['uid'] !== (int)$u['id']) throw new RuntimeException('sfida di un altro utente');
    $ao = passkey_b64u_leggi($in['attestationObject'] ?? null, 16384);
    if ($ao === null) throw new RuntimeException('attestationObject mancante');
    $o = 0;
    $att = passkey_cbor($ao, $o);
    if (!is_array($att) || !is_string($att['authData'] ?? null) || !is_string($att['fmt'] ?? null)) throw new RuntimeException('attestationObject strano');
    $ad = passkey_auth_data($att['authData'], true);
    if (!hash_equals(hash('sha256', passkey_rp_id(), true), $ad['rp'])) throw new RuntimeException('dominio sbagliato');
    if (!($ad['segni'] & 0x01)) throw new RuntimeException('presenza non confermata');
    if (!($ad['segni'] & 0x04)) throw new RuntimeException('impronta, volto o PIN non verificati');
    [$pem, $alg] = passkey_cose_pem($ad['cose']);
    $h = hash('sha256', $ad['cred']);
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('passkey') . ' WHERE cred_hash = ?');
    $st->execute([$h]);
    if ($st->fetchColumn()) throw new RuntimeException('dispositivo già registrato');
    $nome = passkey_nome_pulito((string)($s['nome'] ?? '')) ?: 'Dispositivo';
    db()->prepare('INSERT INTO ' . tbl('passkey') . ' (utente_id, cred_hash, cred_id, handle, chiave, alg, contatore, nome, contesto, creata) VALUES (?,?,?,?,?,?,?,?,?,NOW())')
        ->execute([(int)$u['id'], $h, passkey_b64u($ad['cred']), bin2hex(passkey_handle((int)$u['id'])), $pem, $alg, (int)$ad['contatore'], $nome, $contesto === 'crm' ? 'crm' : 'pannello']);
    $id = (int)db()->lastInsertId();
    passkey_n_aggiorna();
    sicurezza_log('passkey_aggiunta', (string)$u['username'], (int)$u['id'], 'dispositivo "' . $nome . '"' . ($contesto === 'crm' ? ', area CRM' : ''));
    return $id;
}

// ------------------------------------------------------------ Entrare

/** Le opzioni per navigator.credentials.get(): nessun elenco di credenziali, il dispositivo propone le sue (senza nome utente). */
function passkey_opzioni_entra(string $contesto): array {
    return ['challenge' => passkey_sfida_crea('entra', $contesto), 'rpId' => passkey_rp_id(), 'userVerification' => 'required', 'timeout' => PASSKEY_SFIDA_SECONDI * 1000, 'allowCredentials' => []];
}

/**
 * Controlla la firma di navigator.credentials.get(). Ritorna [utente, riga della passkey], oppure eccezione con il motivo.
 * Il contatore si aggiorna solo se tutto il resto va.
 */
function passkey_verifica_dati(array $in, string $contesto): array {
    passkey_installa();
    [$cdGrezzo] = passkey_client_data($in['clientDataJSON'] ?? null, 'webauthn.get', 'entra', $contesto);
    $cred = passkey_b64u_leggi($in['id'] ?? null, 1023);
    $ad = passkey_b64u_leggi($in['authenticatorData'] ?? null, 4096);
    $firma = passkey_b64u_leggi($in['signature'] ?? null, 1024);
    if ($cred === null || $ad === null || $firma === null) throw new RuntimeException('dati della firma mancanti');
    $st = db()->prepare('SELECT * FROM ' . tbl('passkey') . ' WHERE cred_hash = ?');
    $st->execute([hash('sha256', $cred)]);
    $pk = $st->fetch();
    if (!$pk) throw new RuntimeException('dispositivo sconosciuto (tolto o mai registrato qui)');
    $uh = $in['userHandle'] ?? '';
    if (is_string($uh) && $uh !== '') {
        $uhb = passkey_b64u_leggi($uh, 64);
        if ($uhb === null || !hash_equals((string)$pk['handle'], bin2hex($uhb))) throw new RuntimeException('utente della passkey diverso');
    }
    $us = db()->prepare('SELECT * FROM ' . tbl('users') . ' WHERE id = ?');
    $us->execute([(int)$pk['utente_id']]);
    $u = $us->fetch();
    if (!$u) throw new RuntimeException('utente che non c\'è più');
    if (!hash_equals((string)$pk['handle'], bin2hex(passkey_handle((int)$u['id'])))) throw new RuntimeException('utente della passkey diverso');
    $d = passkey_auth_data($ad, false);
    if (!hash_equals(hash('sha256', passkey_rp_id(), true), $d['rp'])) throw new RuntimeException('dominio sbagliato');
    if (!($d['segni'] & 0x01)) throw new RuntimeException('presenza non confermata');
    if (!($d['segni'] & 0x04)) throw new RuntimeException('impronta, volto o PIN non verificati');
    $k = openssl_pkey_get_public((string)$pk['chiave']);
    if ($k === false || openssl_verify($ad . hash('sha256', $cdGrezzo, true), $firma, $k, OPENSSL_ALGO_SHA256) !== 1) throw new RuntimeException('firma sbagliata');
    $prima = (int)$pk['contatore']; $ora = (int)$d['contatore'];
    if (($prima > 0 || $ora > 0) && $ora <= $prima) {
        sicurezza_log('passkey_contatore', (string)$u['username'], (int)$u['id'], 'dispositivo "' . $pk['nome'] . '": contatore ' . $ora . ' dopo ' . $prima);
        sicurezza_avvisa('Una passkey potrebbe essere stata copiata', 'Il dispositivo "' . $pk['nome'] . '" dell\'utente ' . $u['username'] . ' ha firmato un accesso con un contatore che torna indietro (' . $ora . ' dopo ' . $prima . '): succede quando qualcuno ha copiato la chiave del dispositivo. L\'accesso è stato rifiutato. Se non sai spiegarlo, togli quel dispositivo in Utenti (o nel suo Il mio accesso) e fallo registrare di nuovo.');
        throw new RuntimeException('contatore delle firme tornato indietro');
    }
    // UPDATE condizionato: due accessi con la stessa firma nello stesso istante non passano entrambi.
    $up = db()->prepare('UPDATE ' . tbl('passkey') . ' SET contatore = ?, ultimo_uso = NOW(), ultimo_ip = ? WHERE id = ? AND contatore = ?');
    $up->execute([$ora, sicurezza_ip(), (int)$pk['id'], $prima]);
    if ($up->rowCount() !== 1 && ($prima > 0 || $ora > 0)) throw new RuntimeException('contatore cambiato nel frattempo');
    return [$u, $pk];
}

/**
 * L'accesso intero con le regole di sempre (includes/accesso.php): blocchi per IP, IP consentiti, registro, avvisi. Una passkey
 * con la verifica dell'utente vale già come secondo fattore: niente codice dopo. Ritorna 'ok', 'bloccato' ($secondi) o 'no'
 * ($motivo: il dettaglio per il registro). La sessione la apre sicurezza_login_completa(), con il metodo nel registro.
 */
function passkey_entra(array $in, string $contesto, int &$secondi = 0, string &$motivo = ''): string {
    sicurezza_schema();
    $chiave = '(passkey)';
    $b = sicurezza_login_blocchi($chiave);
    if ($b['ip'] > 0) { $secondi = $b['ip']; unset($_SESSION['pk_sfida']); sicurezza_log('login_bloccato', $chiave); return 'bloccato'; }
    if (!sicurezza_spento() && sicurezza_cfg()['ip_attivo'] && !sicurezza_ip_consentito(sicurezza_ip(), (string)sicurezza_cfg()['ip_elenco'])) {
        unset($_SESSION['pk_sfida']);
        sicurezza_log('ip_rifiutato', $chiave);
        return 'no';
    }
    try {
        [$u, $pk] = passkey_verifica_dati($in, $contesto);
    } catch (Throwable $e) {
        $motivo = $e instanceof RuntimeException ? $e->getMessage() : 'errore';
        if (!($e instanceof RuntimeException)) error_log('passkey: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        sicurezza_log('passkey_rifiutata', '', 0, mb_substr($motivo, 0, 300) . ($contesto === 'crm' ? ' (area CRM)' : ''));
        sicurezza_login_fallito($chiave);
        return 'no';
    }
    // Il blocco del nome utente (20 password sbagliate in 15 minuti) ferma chi indovina le password: una passkey giusta prova
    // che il dispositivo è del proprietario, quindi passa, con una riga nel registro, e il blocco resta per le password.
    if (sicurezza_login_blocchi((string)$u['username'])['utente'] > 0) {
        sicurezza_log('login_durante_blocco', (string)$u['username'], (int)$u['id'], 'con impronta o volto (passkey)');
        $GLOBALS['sic_durante_blocco'] = true;
    }
    sicurezza_login_completa($u, 'con impronta o volto: "' . $pk['nome'] . '"' . ($contesto === 'crm' ? ', area CRM' : ''));
    sicurezza_login_riuscito($chiave, false);
    return 'ok';
}

// ------------------------------------------------------------ Gestire i dispositivi

/** I dispositivi di un utente, dal più recente. */
function passkey_di(int $uid): array {
    passkey_installa();
    $st = db()->prepare('SELECT id, nome, contesto, creata, ultimo_uso, ultimo_ip, alg FROM ' . tbl('passkey') . ' WHERE utente_id = ? ORDER BY id DESC');
    $st->execute([$uid]);
    return $st->fetchAll();
}

/** Quante passkey ha ciascun utente: [id => n]. */
function passkey_conta_utenti(): array {
    if ((int)get_setting('passkey_n', '0') <= 0) return [];
    passkey_installa();
    $o = [];
    foreach (db()->query('SELECT utente_id, COUNT(*) n FROM ' . tbl('passkey') . ' GROUP BY utente_id')->fetchAll() as $r) $o[(int)$r['utente_id']] = (int)$r['n'];
    return $o;
}

function passkey_rinomina(int $uid, int $id, $nome): bool {
    passkey_installa();
    $nome = passkey_nome_pulito($nome);
    if ($nome === '') throw new InvalidArgumentException('scrivi un nome, per esempio "Telefono di Marco".');
    $st = db()->prepare('UPDATE ' . tbl('passkey') . ' SET nome = ? WHERE id = ? AND utente_id = ?');
    $st->execute([$nome, $id, $uid]);
    $c = db()->prepare('SELECT COUNT(*) FROM ' . tbl('passkey') . ' WHERE id = ? AND utente_id = ?'); $c->execute([$id, $uid]);
    return (bool)$c->fetchColumn();
}

/** Toglie un dispositivo dell'utente (solo suo). Ritorna il nome, '' se non c'era. */
function passkey_togli(int $uid, int $id): string {
    passkey_installa();
    $st = db()->prepare('SELECT nome FROM ' . tbl('passkey') . ' WHERE id = ? AND utente_id = ?'); $st->execute([$id, $uid]);
    $nome = $st->fetchColumn();
    if ($nome === false) return '';
    db()->prepare('DELETE FROM ' . tbl('passkey') . ' WHERE id = ? AND utente_id = ?')->execute([$id, $uid]);
    passkey_n_aggiorna();
    return (string)$nome;
}

/** Toglie tutti i dispositivi di un utente (telefono perso, utente eliminato). Ritorna quanti. */
function passkey_togli_tutte(int $uid): int {
    if ((int)get_setting('passkey_n', '0') <= 0) return 0;
    passkey_installa();
    $st = db()->prepare('DELETE FROM ' . tbl('passkey') . ' WHERE utente_id = ?');
    $st->execute([$uid]);
    $n = $st->rowCount();
    passkey_n_aggiorna();
    return $n;
}

/** Una data in parole corte: "21/12/2026 alle 21:30", oppure "mai". */
function passkey_quando(?string $d): string {
    if (!$d) return 'mai';
    $t = strtotime($d);
    return $t ? date('d/m/Y', $t) . ' alle ' . date('G:i', $t) : 'mai';
}

/** L'invito dopo un accesso con la password: da mostrare a questo utente? (si può qui, non ha passkey, non ha detto di no) */
function passkey_invito_per(array $u): bool {
    try {
        if (passkey_stato() !== '') return false;
        if ((string)get_setting('passkey_invito_no_' . (int)$u['id'], '') !== '') return false;
        passkey_installa();
        $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('passkey') . ' WHERE utente_id = ?'); $st->execute([(int)$u['id']]);
        return (int)$st->fetchColumn() === 0;
    } catch (Throwable $e) { return false; }
}

/** Risposta JSON (le chiamate di admin/assets/passkey.js) e fine. */
function passkey_json(array $r, int $codice = 200): never {
    while (ob_get_level() > 1) ob_end_clean();
    http_response_code($codice);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Il messaggio per chi prova a entrare e non ci riesce (mai il dettaglio tecnico: quello va nel registro). */
function passkey_messaggio_no(string $esito, int $secondi): string {
    if ($esito === 'bloccato') return 'Troppi tentativi: riprova fra ' . max(1, (int)ceil($secondi / 60)) . ' minuti, oppure entra con nome e password.';
    return 'Non è andata: questo dispositivo non è registrato per questo sito, oppure è stato tolto. Entra con nome e password e aggiungilo di nuovo da Il mio accesso.';
}

}
