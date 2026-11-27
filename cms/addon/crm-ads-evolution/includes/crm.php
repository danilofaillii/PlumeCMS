<?php
/**
 * Addon CRM Ads Evolution (2.41.0): ogni form mandato da un visitatore con la privacy accettata (evento 'modulo_inviato' del
 * nucleo, includes/moduli.php) va al CRM, all'indirizzo e con il segreto copiati dalla pagina Integrazioni > plumeCMS del CRM.
 * Il contratto è docs-sviluppo/addon/crm-ads-evolution-specifiche.md (punti 3, 5, 8, 10): JSON versione 1, intestazioni
 * X-Plume-Id (uguale a ogni tentativo), X-Plume-Tempo, X-Plume-Firma (HMAC-SHA256 di "tempo.corpo"), X-Plume-Prova.
 * Ogni invio entra prima nella coda (tabella crm_ads_coda), poi parte subito, alla fine della richiesta del visitatore (dopo che
 * la pagina è già andata, dove il server lo permette); se il CRM non risponde riparte dal cron frequente dopo 1, 5, 15, 60
 * minuti, 6 e 24 ore, poi resta "non consegnato" con l'avviso in dashboard. 400 e 401 non si ritentano.
 * L'indirizzo vale solo in https e mai verso una rete interna: lo stesso controllo dei webhook delle automazioni
 * (nl_aut_webhook_controlla(), includes/newsletter-automazioni.php), ripetuto a ogni invio con l'IP fissato.
 * Manuale tecnico, capitolo 56.
 */

require_once dirname(__DIR__, 3) . '/includes/moduli.php'; // moduli_segreto(), anche nelle pagine del pannello

const CRM_ATTESE = [60, 300, 900, 3600, 21600, 86400]; // dopo il 1°, 2°... tentativo fallito
const CRM_TENTATIVI_MAX = 7;                           // il primo più i sei nuovi tentativi
const CRM_CORPO_MAX = 65536;                            // 64 KB, il limite del CRM
const CRM_STATI = ['in_coda' => 'In coda', 'inviato' => 'Consegnato', 'errore' => 'Rifiutato dal CRM', 'spento' => 'Integrazione spenta nel CRM', 'non_consegnato' => 'Non consegnato'];

if (!defined('CRM_TEMPO_SUBITO')) define('CRM_TEMPO_SUBITO', 5);  // secondi: l'invio subito dopo il form
if (!defined('CRM_TEMPO_CRON')) define('CRM_TEMPO_CRON', 10);     // secondi: i nuovi tentativi dal cron

function crm_tabelle(): array {
    return ['coda' => 'CREATE TABLE IF NOT EXISTS ' . tbl('crm_ads_coda') . ' (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `invio_id` CHAR(32) NOT NULL,
        `prova` TINYINT(1) NOT NULL DEFAULT 0,
        `tipo` VARCHAR(30) NOT NULL DEFAULT \'\',
        `form` VARCHAR(190) NOT NULL DEFAULT \'\',
        `email` VARCHAR(190) NOT NULL DEFAULT \'\',
        `corpo` MEDIUMTEXT NULL,
        `stato` VARCHAR(20) NOT NULL DEFAULT \'in_coda\',
        `tentativi` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `prossimo` DATETIME NULL,
        `codice` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `risposta` VARCHAR(300) NOT NULL DEFAULT \'\',
        `visto` TINYINT(1) NOT NULL DEFAULT 0,
        `creato` DATETIME NOT NULL,
        `aggiornato` DATETIME NOT NULL,
        `consegnato` DATETIME NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `invio_id` (`invio_id`),
        KEY `stato` (`stato`, `prossimo`),
        KEY `creato` (`creato`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'];
}

function crm_installa(): string {
    foreach (crm_tabelle() as $sql) db()->exec($sql);
    save_setting('crm_ads_schema', md5(serialize(crm_tabelle()) . DB_NAME));
    return 'tabella della coda a posto';
}

function crm_schema(): void {
    static $fatto = false;
    if ($fatto) return;
    if (get_setting('crm_ads_schema', '') !== md5(serialize(crm_tabelle()) . DB_NAME)) crm_installa();
    $fatto = true;
}

// ------------------------------------------------------------
// Impostazioni e segreto cifrato
// ------------------------------------------------------------

/** La configurazione: url (con il token del CRM), segreto (cifrato), attivo, salvato (data). */
function crm_cfg(): array {
    $c = json_decode((string)get_setting('crm_ads', ''), true);
    $c = is_array($c) ? $c : [];
    return ['url' => (string)($c['url'] ?? ''), 'segreto' => (string)($c['segreto'] ?? ''), 'attivo' => !empty($c['attivo']), 'salvato' => (string)($c['salvato'] ?? '')];
}

/** Pronto a mandare: acceso, con indirizzo e segreto. */
function crm_pronto(?array $c = null): bool {
    $c ??= crm_cfg();
    return $c['attivo'] && $c['url'] !== '' && $c['segreto'] !== '';
}

/**
 * La chiave che cifra il segreto, mai salvata: dal segreto del sito (moduli_segreto(), nel database) e da CMS_SEGRETO
 * (config.local.php, fuori dal database e dalla copia del sito), come la password di Copia altrove. Con il solo database
 * (una copia, uno snapshot, un dump) il segreto non si decifra; una copia rimessa su un'altra installazione non manda al CRM
 * finché non si incolla di nuovo il segreto.
 */
function crm_chiave(): string {
    $extra = defined('CMS_SEGRETO') ? (string)CMS_SEGRETO : '';
    return hash_hmac('sha256', 'plumecms|crm-ads-evolution|segreto|' . $extra, moduli_segreto(), true);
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

/** '' se non si decifra (segreto del sito cambiato, dato rovinato). */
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

/** Il segreto da mostrare: solo le ultime quattro lettere ("salvato, finisce con ...a1b2"). */
function crm_segreto_coda(array $c): string {
    $s = $c['segreto'] !== '' ? crm_decifra($c['segreto']) : '';
    return $s === '' ? '' : substr($s, -4);
}

function crm_url_controlla(string $url): string {
    require_once cms_radice() . '/includes/newsletter-automazioni.php';
    return nl_aut_webhook_controlla($url, true)['errore'];
}

/** L'indirizzo da mostrare: senza il token (resta nascosto come il segreto). */
function crm_url_breve(string $url): string {
    if ($url === '') return '';
    $p = parse_url($url);
    return ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '') . (isset($p['port']) ? ':' . $p['port'] : '') . ($p['path'] ?? '/') . (isset($p['query']) ? '?token=…' : '');
}

/**
 * Salva dal pannello. Ritorna il messaggio, oppure lancia InvalidArgumentException con il motivo in parole semplici.
 * Indirizzo vuoto e segreto vuoto = restano quelli di prima; "togli" cancella tutto.
 */
function crm_salva(array $p): string {
    $c = crm_cfg();
    $url = trim((string)($p['url'] ?? ''));
    $seg = trim((string)($p['segreto'] ?? ''));
    if ($url !== '') {
        if (strlen($url) > 500 || preg_match('/[\x00-\x20\x7F]/', $url)) throw new InvalidArgumentException('l\'indirizzo non è valido: copialo di nuovo dal CRM, intero, senza spazi.');
        $e = crm_url_controlla($url);
        if ($e !== '') throw new InvalidArgumentException('indirizzo: ' . $e);
        $c['url'] = $url;
    }
    if ($seg !== '') {
        if (!preg_match('/^[A-Za-z0-9_-]{16,200}$/', $seg)) throw new InvalidArgumentException('il segreto non sembra quello del CRM: sono 64 lettere e numeri, senza spazi. Copialo di nuovo con il pulsante "Copia" del CRM.');
        $c['segreto'] = crm_cifra($seg);
    }
    $c['attivo'] = !empty($p['attivo']);
    if ($c['attivo'] && ($c['url'] === '' || $c['segreto'] === '')) throw new InvalidArgumentException('per accendere l\'invio servono tutti e due: l\'indirizzo e il segreto copiati dal CRM.');
    $c['salvato'] = date('Y-m-d H:i:s');
    save_setting('crm_ads', json_encode($c, JSON_UNESCAPED_SLASHES));
    return $c['attivo'] ? 'Salvato. Ogni form del sito adesso va anche al CRM. Premi "Manda un contatto di prova" per controllare il collegamento.' : 'Salvato. L\'invio al CRM è spento: i form non partono finché non lo accendi.';
}

// ------------------------------------------------------------
// Il corpo e la coda
// ------------------------------------------------------------

/** Il corpo JSON dei punti 3 e 5 della specifica, dai dati dell'evento. In ASCII (\uXXXX): si salva in qualsiasi colonna e si firma byte per byte. */
function crm_corpo(array $d): string {
    $sito = ['nome' => crm_testo((string)cms_impostazione('sito_nome', CMS_NOME), 190), 'url' => cms_url_sito()];
    $out = ['versione' => 1, 'inviato_il' => date('c'), 'sito' => $sito, 'form' => $d['form'], 'contatto' => $d['contatto'], 'campi' => array_values($d['campi']), 'privacy' => $d['privacy']];
    if (!empty($d['provenienza'])) $out['provenienza'] = $d['provenienza'];
    $j = (string)json_encode($out, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    // Oltre 64 KB (50 campi di 5000 caratteri; un carattere a 4 byte scritto \uXXXX\uXXXX pesa 12 byte): i valori più lunghi
    // si accorciano finché ci sta, fino a un carattere; se ancora non basta (etichette lunghe) si tolgono gli ultimi campi.
    for ($max = 2000; strlen($j) > CRM_CORPO_MAX && $max >= 1; $max = intdiv($max, 2)) {
        foreach ($out['campi'] as &$c) $c['valore'] = mb_substr($c['valore'], 0, $max);
        unset($c);
        $j = (string)json_encode($out, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }
    while (strlen($j) > CRM_CORPO_MAX && $out['campi']) {
        array_pop($out['campi']);
        $j = (string)json_encode($out, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }
    return $j;
}

/** Testo per le colonne del registro: senza caratteri a 4 byte né di controllo. */
function crm_testo(string $s, int $max): string {
    return mb_substr(trim((string)preg_replace(['/[\x{10000}-\x{10FFFF}]/u', '/[\x00-\x1F\x7F]/u'], ['', ' '], mb_convert_encoding($s, 'UTF-8', 'UTF-8'))), 0, $max);
}

/** Mette un invio nella coda. Ritorna l'id della riga. */
function crm_accoda(array $d, bool $prova = false): int {
    crm_schema();
    $ora = date('Y-m-d H:i:s');
    db()->prepare('INSERT INTO ' . tbl('crm_ads_coda') . ' (invio_id, prova, tipo, form, email, corpo, stato, tentativi, prossimo, creato, aggiornato) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([bin2hex(random_bytes(16)), $prova ? 1 : 0, crm_testo((string)$d['form']['tipo'], 30), crm_testo((string)$d['form']['nome'], 190),
            crm_testo((string)$d['contatto']['email'], 190), crm_corpo($d), 'in_coda', 0, $ora, $ora, $ora]);
    return (int)db()->lastInsertId();
}

/** L'evento del nucleo: un form del sito è stato mandato con la privacy accettata. */
function crm_ricevi_evento(array $d): void {
    if (empty($d['privacy']['accettata'])) return; // il CRM riceve solo invii con il consenso
    if (!crm_pronto()) return;
    $id = crm_accoda($d);
    // Parte subito, alla fine della richiesta: dove il server lo permette la pagina è già andata al visitatore.
    register_shutdown_function(function () use ($id) {
        try {
            if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
            elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
            crm_invia_riga($id, CRM_TEMPO_SUBITO);
        } catch (Throwable $e) { error_log('CRM Ads Evolution: ' . $e->getMessage()); }
    });
}

/** Prende la riga per sé (nessun altro giro la manda insieme) se è da mandare adesso. */
function crm_prendi(int $id): ?array {
    // Il segno "sta partendo": prossimo = aggiornato + 120 secondi (crm_esito() non scrive mai questa coppia; crm_riprova() la rispetta).
    $st = db()->prepare('UPDATE ' . tbl('crm_ads_coda') . " SET prossimo = DATE_ADD(NOW(), INTERVAL 120 SECOND), aggiornato = NOW() WHERE id = ? AND stato = 'in_coda' AND (prossimo IS NULL OR prossimo <= NOW())");
    $st->execute([$id]);
    if ($st->rowCount() !== 1) return null;
    $q = db()->prepare('SELECT * FROM ' . tbl('crm_ads_coda') . ' WHERE id = ?');
    $q->execute([$id]);
    return $q->fetch() ?: null;
}

/**
 * Manda una riga della coda e scrive l'esito. Ritorna la riga aggiornata (o null se non era da mandare).
 * L'invio non segue i rimandi, fissa l'IP controllato (niente DNS che cambia fra il controllo e la chiamata) e legge al
 * massimo 4 KB di risposta.
 */
function crm_invia_riga(int $id, int $timeout = CRM_TEMPO_CRON): ?array {
    crm_schema();
    $r = crm_prendi($id);
    if (!$r) return null;
    $c = crm_cfg();
    $segreto = $c['segreto'] !== '' ? crm_decifra($c['segreto']) : '';
    $n = (int)$r['tentativi'] + 1;
    if ($c['url'] === '' || $segreto === '') return crm_esito($r, $n, 0, '', 'manca l\'indirizzo o il segreto del CRM: incollali di nuovo nella pagina dell\'addon.', false);
    require_once cms_radice() . '/includes/newsletter-automazioni.php';
    $k = nl_aut_webhook_controlla($c['url'], true);
    if ($k['errore'] !== '') return crm_esito($r, $n, 0, '', 'indirizzo non accettato: ' . $k['errore'], false);
    if ($k['ip'] === '') return crm_esito($r, $n, 0, '', 'il nome ' . $k['host'] . ' non si trova.', true);
    if (!function_exists('curl_init')) return crm_esito($r, $n, 0, '', 'sul server manca l\'estensione curl di PHP.', false);
    $corpo = (string)$r['corpo'];
    $tempo = (string)time();
    $h = ['Content-Type: application/json; charset=utf-8', 'User-Agent: plumeCMS/' . cms_versione(), 'X-Plume-Id: ' . $r['invio_id'],
        'X-Plume-Tempo: ' . $tempo, 'X-Plume-Firma: sha256=' . hash_hmac('sha256', $tempo . '.' . $corpo, $segreto), 'Expect:'];
    if ((int)$r['prova']) $h[] = 'X-Plume-Prova: 1';
    $letto = '';
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $c['url'], CURLOPT_POST => true, CURLOPT_POSTFIELDS => $corpo, CURLOPT_HTTPHEADER => $h,
        CURLOPT_RESOLVE => [$k['host'] . ':' . $k['porta'] . ':' . (str_contains($k['ip'], ':') ? '[' . $k['ip'] . ']' : $k['ip'])],
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*', CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => min(3, $timeout), CURLOPT_TIMEOUT => $timeout,
        CURLOPT_WRITEFUNCTION => function ($x, $pezzo) use (&$letto) { $letto .= $pezzo; return strlen($letto) > 4096 ? -1 : strlen($pezzo); },
    ]);
    curl_exec($ch);
    $err = curl_errno($ch);
    $codice = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($codice === 0) {
        $motivo = match (true) {
            $err === CURLE_OPERATION_TIMEDOUT => 'il CRM non ha risposto entro ' . $timeout . ' secondi.',
            in_array($err, [35, 51, 53, 54, 58, 59, 60, 64, 66, 77, 80, 82, 83, 90, 91], true) => 'il certificato HTTPS del CRM non è valido.',
            default => 'il CRM non risponde.',
        };
        return crm_esito($r, $n, 0, '', $motivo, true);
    }
    return crm_esito($r, $n, $codice, substr($letto, 0, 4096), '', null);
}

/**
 * Scrive l'esito di un tentativo. $ritenta null = lo decide il codice (punto 8 della specifica): 2xx con un esito conosciuto
 * consegnato (o "spento"); 400 e 401 mai più; 429, 5xx e nessuna risposta dopo l'attesa; il resto (404, rimandi, una risposta
 * che non è del CRM) fermo, da guardare.
 */
function crm_esito(array $r, int $n, int $codice, string $letto, string $motivo, ?bool $ritenta): array {
    $j = $letto !== '' ? json_decode($letto, true) : null;
    $esito = is_array($j) && is_string($j['esito'] ?? null) ? $j['esito'] : '';
    $msg = is_array($j) && is_string($j['messaggio'] ?? null) ? $j['messaggio'] : '';
    $stato = 'in_coda';
    if ($ritenta === null) {
        if ($codice >= 200 && $codice < 300 && in_array($esito, ['creato', 'aggiornato', 'gia_ricevuto', 'prova_ok'], true)) {
            $stato = 'inviato';
            $motivo = ['creato' => 'contatto creato', 'aggiornato' => 'contatto aggiornato', 'gia_ricevuto' => 'già ricevuto prima', 'prova_ok' => 'collegamento riuscito'][$esito]
                . (isset($j['contact_id']) && is_scalar($j['contact_id']) ? ' (contatto n. ' . (int)$j['contact_id'] . ')' : '');
        } elseif ($codice >= 200 && $codice < 300 && $esito === 'spento') { $stato = 'spento'; $motivo = 'l\'integrazione con plumeCMS è spenta nel CRM: accendila lì e premi Riprova.'; }
        elseif ($codice === 400) { $stato = 'errore'; $motivo = 'il CRM ha rifiutato i dati' . ($msg !== '' ? ': ' . $msg : '.'); }
        elseif ($codice === 401) { $stato = 'errore'; $motivo = 'il CRM non riconosce l\'indirizzo o il segreto: copiali di nuovo dal CRM (Integrazioni > plumeCMS) e incollali qui.'; }
        elseif ($codice === 429 || $codice >= 500) { $ritenta = true; $motivo = $codice === 429 ? 'il CRM ha ricevuto troppe richieste in un minuto.' : 'il CRM ha avuto un problema (risposta ' . $codice . ').'; }
        elseif ($codice >= 300 && $codice < 400) { $stato = 'errore'; $motivo = 'l\'indirizzo rimanda a un altro indirizzo (risposta ' . $codice . '): per sicurezza non lo seguo. Controlla di averlo copiato intero.'; }
        elseif ($codice >= 200 && $codice < 300) { $stato = 'errore'; $motivo = 'la risposta non sembra del CRM: controlla l\'indirizzo.'; }
        else { $stato = 'errore'; $motivo = 'il CRM ha risposto ' . $codice . ($codice === 404 ? ' (indirizzo non trovato): controlla di averlo copiato intero.' : '.'); }
    } elseif ($ritenta === false) $stato = 'errore';
    $prossimo = null;
    if ($stato === 'in_coda') {
        if ($n >= CRM_TENTATIVI_MAX || (int)$r['prova']) { $stato = (int)$r['prova'] ? 'errore' : 'non_consegnato'; $motivo .= (int)$r['prova'] ? '' : ' Fatti ' . $n . ' tentativi: non consegnato.'; }
        else $prossimo = date('Y-m-d H:i:s', time() + CRM_ATTESE[$n - 1]);
    }
    // La frase per il registro: il motivo in parole, con il codice del CRM in fondo quando non è un 2xx (e se il motivo non lo dice già).
    $risposta = crm_testo($motivo . ($codice && ($codice < 200 || $codice >= 300) && !str_contains($motivo, (string)$codice) ? ' (risposta ' . $codice . ')' : ''), 300);
    db()->prepare('UPDATE ' . tbl('crm_ads_coda') . ' SET stato = ?, tentativi = ?, prossimo = ?, codice = ?, risposta = ?, visto = ?, aggiornato = NOW(), consegnato = ' . ($stato === 'inviato' ? 'NOW()' : 'consegnato') . ' WHERE id = ?')
        ->execute([$stato, $n, $prossimo, $codice, $risposta, in_array($stato, ['inviato', 'in_coda'], true) ? 1 : 0, (int)$r['id']]);
    $q = db()->prepare('SELECT * FROM ' . tbl('crm_ads_coda') . ' WHERE id = ?');
    $q->execute([(int)$r['id']]);
    return $q->fetch() ?: $r;
}

/** Il giro del cron frequente: i nuovi tentativi arrivati all'ora, fino a 20 a giro e 25 secondi. Ritorna la riga del log. */
function crm_giro(): string {
    crm_schema();
    $c = crm_cfg();
    if (!$c['attivo']) return '';
    $inizio = microtime(true);
    $ok = 0; $ko = 0;
    $ids = db()->query('SELECT id FROM ' . tbl('crm_ads_coda') . " WHERE stato = 'in_coda' AND (prossimo IS NULL OR prossimo <= NOW()) ORDER BY prossimo, id LIMIT 20")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ids as $id) {
        if (microtime(true) - $inizio > 25) break;
        $r = crm_invia_riga((int)$id, CRM_TEMPO_CRON);
        if ($r) ($r['stato'] === 'inviato' ? $ok++ : $ko++);
    }
    crm_pulisci();
    return $ok || $ko ? "$ok consegnati, $ko non ancora" : '';
}

/** Una volta al giorno: le righe oltre 180 giorni si tolgono, i dati degli invii consegnati da più di 30 giorni pure (resta la riga del registro). */
function crm_pulisci(): void {
    if ((string)get_setting('crm_ads_pulito', '') === date('Y-m-d')) return;
    save_setting('crm_ads_pulito', date('Y-m-d'));
    db()->exec('DELETE FROM ' . tbl('crm_ads_coda') . ' WHERE creato < DATE_SUB(NOW(), INTERVAL 180 DAY)');
    db()->exec('UPDATE ' . tbl('crm_ads_coda') . " SET corpo = NULL WHERE stato = 'inviato' AND corpo IS NOT NULL AND aggiornato < DATE_SUB(NOW(), INTERVAL 30 DAY)");
}

/**
 * "Riprova" dal registro: la stessa riga, con lo stesso X-Plume-Id, riparte adesso con i tempi da capo. Mai una riga che un altro
 * giro sta mandando in questo momento (crm_prendi()): partirebbe due volte.
 */
function crm_riprova(int $id): ?array {
    crm_schema();
    $st = db()->prepare('UPDATE ' . tbl('crm_ads_coda') . " SET stato = 'in_coda', tentativi = 0, prossimo = NOW(), aggiornato = NOW() WHERE id = ? AND prova = 0 AND corpo IS NOT NULL AND stato IN ('errore', 'spento', 'non_consegnato', 'in_coda')
        AND NOT (stato = 'in_coda' AND prossimo > NOW() AND prossimo = DATE_ADD(aggiornato, INTERVAL 120 SECOND))");
    $st->execute([$id]);
    if ($st->rowCount() !== 1) return null;
    return crm_invia_riga($id, CRM_TEMPO_CRON);
}

/** "Manda un contatto di prova": un contatto finto con X-Plume-Prova: 1. Il CRM controlla tutto e non crea niente. Ritorna la riga. */
function crm_prova(): array {
    $d = [
        'form' => ['tipo' => 'form', 'id' => 0, 'nome' => 'Prova del collegamento', 'pagina' => cms_url_sito() . '/'],
        'contatto' => ['nome' => 'Prova', 'cognome' => 'plumeCMS', 'email' => 'prova@example.com', 'telefono' => '', 'azienda' => ''],
        'campi' => [['chiave' => 'messaggio', 'etichetta' => 'Messaggio', 'tipo' => 'testo_lungo', 'valore' => 'Contatto di prova mandato dal pannello di plumeCMS.']],
        'privacy' => ['accettata' => true, 'quando' => date('c'), 'testo' => 'Prova del collegamento: nessun dato vero.'],
        'provenienza' => [],
    ];
    $id = crm_accoda($d, true);
    return crm_invia_riga($id, CRM_TEMPO_CRON) ?? [];
}

/** Gli invii da guardare per la dashboard: non consegnati, o rifiutati per indirizzo o segreto, non ancora visti nel registro. */
function crm_da_guardare(): array {
    crm_schema();
    $r = db()->query('SELECT SUM(stato = \'non_consegnato\') AS persi, SUM(stato = \'errore\' AND codice = 401) AS chiave, SUM(stato IN (\'errore\', \'spento\') AND codice <> 401) AS rifiutati FROM ' . tbl('crm_ads_coda') . ' WHERE visto = 0 AND prova = 0')->fetch();
    return ['persi' => (int)($r['persi'] ?? 0), 'chiave' => (int)($r['chiave'] ?? 0), 'rifiutati' => (int)($r['rifiutati'] ?? 0)];
}

/** Il filtro 'dashboard_avvisi' del nucleo. */
function crm_avvisi(array $avvisi): array {
    try {
        $g = crm_da_guardare();
        $url = 'addon-pagina.php?a=crm-ads-evolution&p=collegamento#registro';
        if ($g['chiave']) $avvisi[] = ['CRM Ads Evolution: il CRM non riconosce l\'indirizzo o il segreto (' . $g['chiave'] . ($g['chiave'] === 1 ? ' invio fermo' : ' invii fermi') . '). Copiali di nuovo dal CRM.', $url];
        if ($g['persi']) $avvisi[] = ['CRM Ads Evolution: ' . $g['persi'] . ($g['persi'] === 1 ? ' contatto non consegnato' : ' contatti non consegnati') . ' al CRM dopo tutti i tentativi. Guarda il registro e premi Riprova.', $url];
        if ($g['rifiutati']) $avvisi[] = ['CRM Ads Evolution: ' . $g['rifiutati'] . ($g['rifiutati'] === 1 ? ' invio rifiutato' : ' invii rifiutati') . ' dal CRM. Il motivo è nel registro.', $url];
    } catch (Throwable $e) { error_log('CRM Ads Evolution, dashboard: ' . $e->getMessage()); }
    return $avvisi;
}

/** Il registro letto nella pagina dell'addon segna "visti" gli avvisi. */
function crm_segna_visti(): void {
    db()->exec('UPDATE ' . tbl('crm_ads_coda') . ' SET visto = 1 WHERE visto = 0');
}

function crm_registro(int $quanti = 100, string $stato = ''): array {
    crm_schema();
    $w = $stato !== '' && isset(CRM_STATI[$stato]) ? 'WHERE stato = ?' : '';
    $st = db()->prepare('SELECT id, invio_id, prova, tipo, form, email, stato, tentativi, prossimo, codice, risposta, creato, aggiornato, consegnato, corpo IS NOT NULL AS ha_corpo FROM ' . tbl('crm_ads_coda') . " $w ORDER BY id DESC LIMIT " . max(1, min(500, $quanti)));
    $st->execute($w ? [$stato] : []);
    return $st->fetchAll();
}

function crm_conteggi(): array {
    crm_schema();
    $out = array_fill_keys(array_keys(CRM_STATI), 0);
    foreach (db()->query('SELECT stato, COUNT(*) n FROM ' . tbl('crm_ads_coda') . ' WHERE prova = 0 GROUP BY stato')->fetchAll() as $r) if (isset($out[$r['stato']])) $out[$r['stato']] = (int)$r['n'];
    return $out;
}
