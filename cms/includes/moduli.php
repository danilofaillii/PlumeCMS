<?php
/**
 * I pezzi comuni dei moduli da compilare del sito (newsletter e form del costruttore): lettura e controllo dei campi,
 * captcha fatto in casa (prova di lavoro: il browser risolve un piccolo calcolo, niente servizi esterni), limite di
 * invii per indirizzo IP, impaginazione delle email. Le email partono da posta_invia() (SMTP della scheda Posta).
 * I moduli con un percorso loro (un download dopo la conferma, una richiesta da richiamare) li porta il modulo del sito.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/posta.php';

define('MODULI_URL', cms_url_sito()); // l'indirizzo del sito nelle email
const MODULI_CONSENSO_VERSIONE = '2026-10-23';
const MODULI_CONFERMA_GIORNI = 7;     // validità del link di conferma
const MODULI_LIMITE_ORA = 5;          // invii per indirizzo IP e per modulo, in un'ora
const MODULI_CAPTCHA_MAX = 60000;     // difficoltà: in media mezzo secondo nel browser
const MODULI_CAPTCHA_DURATA = 1200;   // secondi di validità di una sfida


function moduli_schema(): void {
    static $fatto = false;
    if ($fatto) return;
    $tabelle = [
        'captcha_usati' => 'CREATE TABLE IF NOT EXISTS ' . tbl('captcha_usati') . ' (
            `sale` CHAR(24) NOT NULL,
            `scade` DATETIME NOT NULL,
            PRIMARY KEY (`sale`), KEY `scade` (`scade`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8',
    ];
    $impronta = md5(serialize($tabelle) . DB_NAME);
    if (get_setting('moduli_schema_impronta', '') !== $impronta) {
        foreach ($tabelle as $sql) db()->exec($sql);
        save_setting('moduli_schema_impronta', $impronta);
    }
    $fatto = true;
}

function moduli_adesso(): string {
    return date('Y-m-d H:i:s');
}

// ------------------------------------------------------------
// Captcha: prova di lavoro firmata
// ------------------------------------------------------------

function moduli_segreto(): string {
    $s = (string)get_setting('moduli_segreto', '');
    if (strlen($s) < 32) {
        $s = bin2hex(random_bytes(32));
        save_setting('moduli_segreto', $s);
    }
    return $s;
}

/** Una sfida: il browser cerca il numero n tale che sha256(sale . n) = sfida. */
function moduli_captcha_sfida(): array {
    $sale = bin2hex(random_bytes(12));
    $n = random_int(0, MODULI_CAPTCHA_MAX);
    $scade = time() + MODULI_CAPTCHA_DURATA;
    $sfida = hash('sha256', $sale . $n);
    $firma = hash_hmac('sha256', "$sale|$sfida|$scade|" . MODULI_CAPTCHA_MAX, moduli_segreto());
    return ['sale' => $sale, 'sfida' => $sfida, 'scade' => $scade, 'max' => MODULI_CAPTCHA_MAX, 'firma' => $firma];
}

/** Controlla la soluzione arrivata con il modulo. Ogni sfida vale una volta sola. */
function moduli_captcha_valido(string $risposta): bool {
    $r = json_decode(base64_decode($risposta, true) ?: '', true);
    if (!is_array($r)) return false;
    foreach (['sale', 'sfida', 'scade', 'max', 'firma', 'n'] as $k) if (!isset($r[$k])) return false;
    $sale = (string)$r['sale'];
    if (!preg_match('/^[a-f0-9]{24}$/', $sale) || (int)$r['scade'] < time()) return false;
    $attesa = hash_hmac('sha256', "$sale|{$r['sfida']}|{$r['scade']}|{$r['max']}", moduli_segreto());
    if (!hash_equals($attesa, (string)$r['firma'])) return false;
    if (!hash_equals((string)$r['sfida'], hash('sha256', $sale . (int)$r['n']))) return false;
    moduli_schema();
    db()->exec('DELETE FROM ' . tbl('captcha_usati') . ' WHERE scade < NOW()');
    try {
        db()->prepare('INSERT INTO ' . tbl('captcha_usati') . ' (sale, scade) VALUES (?, ?)')->execute([$sale, date('Y-m-d H:i:s', (int)$r['scade'])]);
    } catch (PDOException $e) {
        return false; // già usata
    }
    return true;
}

// ------------------------------------------------------------
// Dati del modulo
// ------------------------------------------------------------

/** Campi comuni ai moduli. Ritorna [dati, errore]. La newsletter chiede solo nome, cognome ed email. */
function moduli_leggi(array $p, bool $conCellulare = true): array {
    $d = [
        'nome' => trim((string)($p['nome'] ?? '')),
        'cognome' => trim((string)($p['cognome'] ?? '')),
        'email' => mb_strtolower(trim((string)($p['email'] ?? ''))),
        'cellulare' => trim((string)($p['cellulare'] ?? '')),
    ];
    if (($p['sito_web'] ?? '') !== '') return [$d, 'robot'];          // campo esca, invisibile alle persone
    if ($d['nome'] === '' || $d['cognome'] === '') return [$d, 'nome'];
    if (mb_strlen($d['nome']) > 100 || mb_strlen($d['cognome']) > 100) return [$d, 'nome'];
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 190) return [$d, 'email'];
    $cifre = preg_replace('/\D/', '', $d['cellulare']);
    if ($conCellulare && (!preg_match('/^\+?[0-9 .\/()-]{6,30}$/', $d['cellulare']) || strlen($cifre) < 8 || strlen($cifre) > 15)) return [$d, 'cellulare'];
    if (empty($p['privacy'])) return [$d, 'privacy'];
    if (!moduli_captcha_valido((string)($p['captcha'] ?? ''))) return [$d, 'captcha'];
    // Niente caratteri a 4 byte: la colonna è utf8 a 3 byte e li taglierebbe.
    foreach (['nome', 'cognome'] as $k) $d[$k] = preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $d[$k]);
    return [$d, ''];
}

function moduli_ip(): string {
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function moduli_troppi(string $tabella): bool {
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl($tabella) . ' WHERE ip = ? AND aggiornato > DATE_SUB(NOW(), INTERVAL 1 HOUR)');
    $st->execute([moduli_ip()]);
    return (int)$st->fetchColumn() >= MODULI_LIMITE_ORA;
}

const MODULI_ERRORI = [
    'nome' => 'Scrivi nome e cognome.',
    'email' => "Controlla l'indirizzo email: sembra incompleto.",
    'cellulare' => 'Controlla il numero di cellulare, con il prefisso se è di un altro paese.',
    'privacy' => "Per andare avanti serve la spunta sull'informativa privacy.",
    'captcha' => 'Spunta la casella "Sono una persona" e aspetta il segno verde.',
    'troppi' => 'Hai già inviato diverse richieste. Riprova tra un\'ora.',
    'posta' => "L'email non è partita. Riprova tra qualche minuto.",
    'robot' => 'Richiesta non valida.',
    // 2.1: i campi File dei form
    'file_peso' => 'Il file è troppo grande. Prova con un file più leggero.',
    'file_tipo' => 'Questo tipo di file non si può allegare.',
];

// ------------------------------------------------------------
// Email
// ------------------------------------------------------------

/**
 * Le intestazioni delle email HTML del sito. 2.40.1: $nome (facoltativo) è il nome di chi riceverà la risposta (il visitatore che ha
 * compilato il form, il cliente): il Reply-To esce "nome <indirizzo>" con posta_nome_indirizzo(), il nome com'è scritto. Un indirizzo
 * non valido o con a capo non diventa Reply-To.
 */
function moduli_intestazioni(string $rispondiA = '', string $nome = ''): string {
    $rispondiA = trim($rispondiA);
    if ($rispondiA !== '' && (preg_match('/[\x00-\x1F\x7F]/', $rispondiA) || !filter_var($rispondiA, FILTER_VALIDATE_EMAIL))) $rispondiA = '';
    $rispondi = $rispondiA === '' || trim($nome) === '' || !function_exists('posta_nome_indirizzo') ? $rispondiA : posta_nome_indirizzo($nome, $rispondiA);
    return "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n" . ($rispondi !== '' ? "Reply-To: $rispondi\r\n" : '');
}

/**
 * L'impaginazione delle email del sito. $parti (2.7.0, tutte facoltative, già in HTML): intestazione, firma, sotto (la frase
 * sotto il pulsante), colore (#rrggbb del pulsante), dopo_firma (aggiunto dopo la firma). Senza $parti esce come prima.
 */
function moduli_email_html(string $titolo, string $corpo, string $pulsante = '', string $link = '', array $parti = []): string {
    $colore = preg_match('/^#[0-9a-f]{6}$/i', (string)($parti['colore'] ?? '')) ? strtolower((string)$parti['colore']) : '#7c3aed';
    $su = $colore === '#7c3aed' || !function_exists('nl_email_su_colore') ? '#fff' : nl_email_su_colore($colore);
    $btn = $pulsante !== ''
        ? '<p style="margin:28px 0"><a href="' . h($link) . '" style="display:inline-block;background:' . $colore . ';color:' . $su . ';padding:14px 26px;border-radius:10px;text-decoration:none;font-weight:700">' . h($pulsante) . '</a></p>'
          . '<p style="font-size:12px;color:#888">' . (string)($parti['sotto'] ?? 'Se il pulsante non si apre, copia questo indirizzo nel browser:') . '<br><span style="word-break:break-all">' . h($link) . '</span></p>'
        : '';
    return '<!DOCTYPE html><html lang="it"><head><meta charset="UTF-8"></head><body style="margin:0;background:#f4f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2330">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fff;border-radius:12px">'
        . '<tr><td style="background:#060a17;color:#fff;padding:22px 30px;font-weight:700;letter-spacing:.06em">' . (string)($parti['intestazione'] ?? moduli_email_intestazione()) . '</td></tr>'
        . '<tr><td style="padding:30px;font-size:16px;line-height:1.6"><h1 style="font-size:22px;margin:0 0 16px">' . h($titolo) . '</h1>' . $corpo . $btn . (string)($parti['firma'] ?? moduli_firma_html()) . (string)($parti['dopo_firma'] ?? '') . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

/**
 * 2.31.0: il pulsante "Apri nel pannello" negli avvisi che hanno come Reply-To il visitatore (form, richiesta di prenotazione,
 * Prenotazioni, Vetrina, Iscrizioni agli eventi). Quando il negozio preme Rispondi, il programma di posta cita il messaggio intero
 * e il cliente riceveva il pulsante e l'indirizzo del pannello in chiaro. Impostazione avvisi_pulsante_pannello
 * (Impostazioni > Configurazione email, "Gli avvisi che ricevi"), spenta di partenza.
 */
function moduli_avviso_pannello(): bool {
    return (string)cms_impostazione('avvisi_pulsante_pannello', '0') === '1';
}

/**
 * 2.31.0: l'email di un avviso con il Reply-To del visitatore. Con l'impostazione spenta esce senza pulsante e senza indirizzo
 * del pannello (niente cms_url_pannello() nel corpo); accesa, come prima. $pulsanteAcceso forza la scelta (anteprima e prova).
 */
function moduli_email_avviso(string $titolo, string $corpo, string $pulsante, string $link, ?bool $pulsanteAcceso = null): string {
    return ($pulsanteAcceso ?? moduli_avviso_pannello()) ? moduli_email_html($titolo, $corpo, $pulsante, $link) : moduli_email_html($titolo, $corpo);
}

/** La riga in testa alle email del sito (HTML): il modulo del sito dà la sua, altrimenti il nome del sito in maiuscolo. */
function moduli_email_intestazione(): string {
    return (string)cms_impostazione('email_intestazione', mb_strtoupper(h((string)cms_impostazione('sito_nome', CMS_NOME))));
}

/** La firma in fondo alle email: l'impostazione email_firma, altrimenti il nome del sito. Sempre lo stesso HTML, così si può agganciare. */
function moduli_firma_html(): string {
    return '<p style="margin-top:28px">' . h((string)cms_impostazione('email_firma', cms_impostazione('sito_nome', CMS_NOME))) . '</p>';
}

/** Il nome del sito nelle frasi delle email ("su esempio.it"): l'host dell'indirizzo del sito. */
function moduli_host(): string {
    return (string)(parse_url(MODULI_URL, PHP_URL_HOST) ?: cms_impostazione('sito_nome', CMS_NOME));
}

// ------------------------------------------------------------
// 2.41.0: l'evento "modulo_inviato" (un visitatore ha mandato un form del sito)
// ------------------------------------------------------------

/**
 * 2.41.0: chiamata da ogni punto in cui arriva l'invio di un visitatore con la privacy accettata (form del pannello, richiesta
 * di prenotazione, newsletter, test, iscrizione a un evento, Prenotazioni, download). Passa ai moduli e agli addon l'evento
 * 'modulo_inviato' con i dati in una forma sola (moduli_inviato_dati()). Non lancia mai: un errore di un addon finisce nel log
 * e il visitatore vede il suo grazie come prima. Senza nessuno che ascolta non fa niente (nessuna query, nessun output).
 * Chi la chiama, da un altro file, controlla prima function_exists('moduli_inviato') (opcache, CLAUDE.md).
 * $d: tipo, id, nome (del form), pagina (percorso), contatto [nome, cognome, email, telefono, azienda],
 *     campi [[etichetta, valore, tipo?, chiave?], ...], privacy (testo della casella, anche HTML), privacy_quando (facoltativo).
 */
function moduli_inviato(array $d): void {
    // 3.0.0 (nucleo): un modulo mandato conta come contatto per le prove A/B aperte (includes/nucleo-ab.php; senza prove, niente query).
    if (is_file(__DIR__ . '/nucleo-ab.php')) { try { require_once __DIR__ . '/nucleo-ab.php'; nucleo_ab_contatto('form'); } catch (Throwable $e) { error_log('nucleo ab: ' . $e->getMessage()); } }
    try {
        if (!moduli_inviato_ascolta()) return;
        cms_evento('modulo_inviato', moduli_inviato_dati($d));
    } catch (Throwable $e) {
        error_log('modulo_inviato: ' . $e->getMessage());
    }
}

/** 2.41.0: c'è un modulo, un addon acceso o il tema che ascolta 'modulo_inviato'? Senza, i form restano identici al byte. */
function moduli_inviato_ascolta(): bool {
    try {
        foreach (cms_moduli() as $m) if (!empty($m['eventi']['modulo_inviato'])) return true;
        return !empty($GLOBALS['tema_ganci']['eventi']['modulo_inviato']);
    } catch (Throwable $e) { return false; }
}

/** 2.41.0: i tipi dei campi del form (FORM_TIPI_CAMPO) come li legge chi riceve: testo, testo_lungo, numero, data, email, telefono, scelta, caselle, file. */
function moduli_inviato_tipo(string $t): string {
    return [
        'testolungo' => 'testo_lungo', 'testo_lungo' => 'testo_lungo', 'numero' => 'numero', 'data' => 'data', 'email' => 'email',
        'telefono' => 'telefono', 'scelta' => 'scelta', 'multiscelta' => 'caselle', 'caselle' => 'caselle', 'liste' => 'caselle',
        'gruppi' => 'caselle', 'file' => 'file',
    ][$t] ?? 'testo';
}

/** 2.41.0: la chiave di un campo: minuscole, numeri e trattino basso, al massimo 60 caratteri (dall'etichetta se manca). */
function moduli_inviato_chiave(string $s): string {
    $a = function_exists('cms_ascii') ? cms_ascii($s) : (string)@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    $k = trim((string)preg_replace('/[^a-z0-9]+/', '_', strtolower($a !== '' ? $a : $s)), '_');
    return substr($k, 0, 60) ?: 'campo';
}

/** 2.41.0: un testo pulito: UTF-8 valido, senza caratteri di controllo (gli a capo restano dove servono), tagliato a $max caratteri. */
function moduli_inviato_testo(mixed $v, int $max, bool $righe = false): string {
    $s = is_scalar($v) ? (string)$v : '';
    $s = mb_convert_encoding($s, 'UTF-8', 'UTF-8');
    $s = (string)preg_replace($righe ? '/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', $righe ? '' : ' ', $s);
    return mb_substr(trim($s), 0, $max);
}

/**
 * 2.41.0: i dati dell'evento in una forma sola (nata nella 2.41.0 per il collegamento a un CRM esterno, tolto nella 2.49.0; oggi la usa l addon CRM),
 * senza versione e sito (li aggiunge chi manda): form, contatto, campi (al massimo 50, i vuoti fuori), privacy, provenienza
 * (utm_* dalla pagina da cui arriva il form, letti dal Referer: niente cambia nell'HTML dei form).
 */
function moduli_inviato_dati(array $d): array {
    $base = function_exists('cms_url_sito') ? cms_url_sito() : '';
    $pagina = (string)($d['pagina'] ?? '');
    $origine = preg_replace('~^(https?://[^/]+).*$~', '$1', $base);
    $sb = function_exists('cms_sito_base') ? cms_sito_base() : '';
    $paginaUrl = $pagina !== '' && str_starts_with($pagina, '/') ? $origine . ($sb !== '' && !str_starts_with($pagina, $sb . '/') ? $sb : '') . $pagina : $pagina;
    $ct = (array)($d['contatto'] ?? []);
    $contatto = [];
    foreach (['nome' => 100, 'cognome' => 100, 'email' => 190, 'telefono' => 40, 'azienda' => 190] as $k => $max) $contatto[$k] = moduli_inviato_testo($ct[$k] ?? '', $max);
    $contatto['email'] = mb_strtolower($contatto['email']);
    if ($contatto['email'] !== '' && !filter_var($contatto['email'], FILTER_VALIDATE_EMAIL)) $contatto['email'] = '';
    $campi = []; $viste = [];
    foreach ((array)($d['campi'] ?? []) as $c) {
        if (!is_array($c) || count($campi) >= 50) continue;
        $et = moduli_inviato_testo($c['etichetta'] ?? '', 120);
        $val = moduli_inviato_testo($c['valore'] ?? '', 5000, true);
        if ($et === '' || $val === '') continue;
        $k = moduli_inviato_chiave((string)($c['chiave'] ?? '') !== '' ? (string)$c['chiave'] : $et);
        $b = $k; $n = 2;
        while (isset($viste[$k])) $k = substr($b, 0, 56) . '_' . $n++;
        $viste[$k] = true;
        $campi[] = ['chiave' => $k, 'etichetta' => $et, 'tipo' => moduli_inviato_tipo((string)($c['tipo'] ?? 'testo')), 'valore' => $val];
    }
    $priv = moduli_inviato_testo(html_entity_decode(strip_tags((string)($d['privacy'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 1000);
    $prov = [];
    $ref = (string)($_SERVER['HTTP_REFERER'] ?? '');
    $q = (string)parse_url($ref, PHP_URL_QUERY);
    if ($q !== '' && strlen($q) < 2000) {
        parse_str($q, $qq);
        foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'] as $u) if (isset($qq[$u]) && is_string($qq[$u]) && trim($qq[$u]) !== '') $prov[$u] = moduli_inviato_testo($qq[$u], 100);
    }
    return [
        'form' => ['tipo' => (string)($d['tipo'] ?? 'form'), 'id' => (int)($d['id'] ?? 0), 'nome' => moduli_inviato_testo($d['nome'] ?? '', 190), 'pagina' => moduli_inviato_testo($paginaUrl, 500)],
        'contatto' => $contatto,
        'campi' => $campi,
        'privacy' => ['accettata' => true, 'quando' => (string)($d['privacy_quando'] ?? date('c')), 'testo' => $priv],
        'provenienza' => $prov,
    ];
}
