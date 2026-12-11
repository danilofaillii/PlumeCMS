<?php
/**
 * Hubble, la console (2.44.0): "Il tuo marchio" del tecnico e il rapporto mensile per il cliente (fase 4).
 *
 *  - Il marchio: nome dello studio, email di risposta e logo (PNG, JPEG o WebP fino a 1 MB, niente SVG) nelle colonne marchio_* di
 *    hc_account. Il logo sta in uploads/hubble-marchi-<16 esadecimali>/ (cartella chiusa al web, nome a caso, file .bin senza
 *    estensione eseguibile), ridisegnato con GD quando c'è (il PHP nascosto in un'immagine non sopravvive), e si serve solo da
 *    /hubble/logo/<id>/: al tecnico, ai suoi clienti, oppure con la firma k (per le email al cliente).
 *  - Il rapporto del mese: costruito dallo storico hc_rapporti (dura HC_GIORNI_STORICO giorni, per questo si sceglie fra il mese in
 *    corso e i tre prima) e da hc_online_giorni (i controlli online di ogni giorno, scritti da hc_controlla_online()). Solo numeri,
 *    come il protocollo: niente dati dei visitatori.
 *  - L'invio: "Manda al cliente" dalla pagina del rapporto e, se il tecnico lo accende per quel sito, il giro quotidiano dal giorno 1
 *    del mese (hc_mensile_giro(), una volta per mese per sito: hc_siti.mensile_ultimo).
 * Manuale tecnico, capitolo 59 (59.11, 59.12; le prove in 59.17).
 */
require_once __DIR__ . '/console.php';

const HC_LOGO_MAX = 1048576;       // 1 MB
const HC_LOGO_LATO_MAX = 4000;     // pixel, per lato, del file caricato
const HC_LOGO_LARGO = 800;         // pixel: un logo più largo si rimpicciolisce (con GD)
if (!defined('HC_MESI')) define('HC_MESI', ['', 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre']);
const HC_MENSILE_FINO_AL = 5;      // l'invio automatico parte dal giorno 1; se il giro quel giorno non passa, recupera fino al 5

// ------------------------------------------------------------ Il marchio

/** Nome, email di risposta e logo del tecnico, con i valori dell'account quando il marchio è vuoto. */
function hc_marchio(array $a): array {
    $nome = trim((string)($a['marchio_nome'] ?? ''));
    $email = trim((string)($a['marchio_email'] ?? ''));
    return ['nome' => $nome !== '' ? $nome : (string)$a['nome'], 'email' => $email !== '' && hc_email_valida($email) ? $email : (string)$a['email'],
        'logo' => (string)($a['marchio_logo'] ?? ''), 'nome_scritto' => $nome, 'email_scritta' => $email];
}

function hc_marchio_salva(int $id, string $nome, string $email): void {
    $nome = hc_testo($nome, 120);
    $email = mb_strtolower(trim($email));
    if ($email !== '' && !hc_email_valida($email)) throw new RuntimeException('Controlla l\'email di risposta: sembra incompleta.');
    db()->prepare('UPDATE ' . tbl('hc_account') . ' SET marchio_nome = ?, marchio_email = ? WHERE id = ?')->execute([$nome, $email, $id]);
}

/** La cartella dei loghi: nome a caso, chiusa al web (come i file dei contatti). */
function hc_logo_dir(): string {
    $nome = (string)get_setting('hc_cartella_marchi', '');
    if (!preg_match('/^hubble-marchi-[a-f0-9]{16}$/', $nome)) {
        $nome = 'hubble-marchi-' . bin2hex(random_bytes(8));
        save_setting('hc_cartella_marchi', $nome);
    }
    $d = cms_uploads_dir() . '/' . $nome;
    if (!is_dir($d)) @mkdir($d, 0755, true);
    if (!is_file($d . '/.htaccess')) @file_put_contents($d . '/.htaccess', "# Loghi dei tecnici di Hubble: si vedono solo da /hubble/logo/.\nRequire all denied\n<IfModule !mod_authz_core.c>\n  Deny from all\n</IfModule>\nOptions -Indexes\n");
    if (!is_file($d . '/index.html')) @file_put_contents($d . '/index.html', '');
    return $d;
}

/** Il file del logo di un account ('' se non c'è). Il nome salvato è "<16 esadecimali>.<png|jpg|webp>": niente percorsi. */
function hc_logo_file(array $a): string {
    $l = (string)($a['marchio_logo'] ?? '');
    if (!preg_match('/^([a-f0-9]{16})\.(png|jpg|webp)$/', $l, $m)) return '';
    $f = hc_logo_dir() . '/' . (int)$a['id'] . '-' . $m[1] . '.bin';
    return is_file($f) ? $f : '';
}

/** C'è codice in un file (PHP o script)? Come media_ha_codice() del nucleo. */
function hc_ha_codice(string $dati): bool {
    return (bool)preg_match('/<\?(php|=)|<script\b|<svg\b|<html\b/i', $dati);
}

/**
 * Salva il logo caricato ($f = $_FILES[...]). Controlli: caricamento vero, peso, tipo vero letto dal contenuto (getimagesize e
 * finfo, non dal nome né dal tipo dichiarato dal browser), niente codice dentro, misure. Con GD l'immagine si ridisegna.
 */
function hc_logo_salva(int $id, array $f): void {
    if (!is_int($f['error'] ?? null) || !is_string($f['tmp_name'] ?? null)) throw new RuntimeException('Il logo non è arrivato: scegli un file solo e riprova.');
    $err = (int)$f['error'];
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) throw new RuntimeException('Il logo pesa troppo: al massimo 1 MB.');
    if ($err !== UPLOAD_ERR_OK) throw new RuntimeException('Il logo non è arrivato: scegli di nuovo il file e riprova.');
    $tmp = (string)($f['tmp_name'] ?? '');
    if ($tmp === '' || (!is_uploaded_file($tmp) && !(PHP_SAPI === 'cli' && is_file($tmp)))) throw new RuntimeException('Il logo non è arrivato: scegli di nuovo il file e riprova.');
    $peso = (int)@filesize($tmp);
    if ($peso <= 0) throw new RuntimeException('Il file del logo è vuoto.');
    if ($peso > HC_LOGO_MAX) throw new RuntimeException('Il logo pesa troppo: al massimo 1 MB.');
    $dati = (string)file_get_contents($tmp);
    $info = @getimagesizefromstring($dati);
    $tipi = [IMAGETYPE_PNG => ['png', 'image/png'], IMAGETYPE_JPEG => ['jpg', 'image/jpeg'], IMAGETYPE_WEBP => ['webp', 'image/webp']];
    if (!is_array($info) || !isset($tipi[$info[2]])) throw new RuntimeException('Il logo deve essere un\'immagine PNG, JPG o WebP (gli SVG non sono ammessi).');
    [$est, $mime] = $tipi[$info[2]];
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $vero = $fi ? (string)finfo_buffer($fi, $dati) : '';
        if ($vero !== '' && $vero !== $mime) throw new RuntimeException('Il file non è davvero un\'immagine ' . strtoupper($est) . ': salvalo di nuovo da un programma di grafica.');
    }
    if (hc_ha_codice($dati)) throw new RuntimeException('Il file contiene del codice e non solo un\'immagine: non lo salviamo. Esporta di nuovo il logo da un programma di grafica.');
    [$w, $hh] = [(int)$info[0], (int)$info[1]];
    if ($w < 1 || $hh < 1 || $w > HC_LOGO_LATO_MAX || $hh > HC_LOGO_LATO_MAX) throw new RuntimeException('Il logo è troppo grande: al massimo ' . HC_LOGO_LATO_MAX . ' pixel per lato.');
    // Con GD si ridisegna (PNG per PNG e WebP, così la trasparenza resta; JPG per JPG) e si rimpicciolisce se è largo.
    if (function_exists('imagecreatefromstring') && function_exists('imagepng')) {
        $img = @imagecreatefromstring($dati);
        if (!$img) throw new RuntimeException('Il logo non si legge come immagine: salvalo di nuovo da un programma di grafica.');
        if ($w > HC_LOGO_LARGO) {
            $nw = HC_LOGO_LARGO; $nh = max(1, (int)round($hh * $nw / $w));
            $nuova = imagecreatetruecolor($nw, $nh);
            imagealphablending($nuova, false); imagesavealpha($nuova, true);
            imagefill($nuova, 0, 0, imagecolorallocatealpha($nuova, 0, 0, 0, 127));
            imagecopyresampled($nuova, $img, 0, 0, 0, 0, $nw, $nh, $w, $hh);
            imagedestroy($img);
            $img = $nuova;
        } else { imagealphablending($img, false); imagesavealpha($img, true); }
        ob_start();
        if ($est === 'jpg') imagejpeg($img, null, 88); else { imagepng($img, null, 9); $est = 'png'; }
        $dati = (string)ob_get_clean();
        imagedestroy($img);
        if ($dati === '') throw new RuntimeException('Il logo non si è potuto salvare: riprova con un altro file.');
    }
    $nome = bin2hex(random_bytes(8));
    $dir = hc_logo_dir();
    $dest = $dir . '/' . $id . '-' . $nome . '.bin';
    $tmpDest = $dir . '/.' . $id . '-' . $nome . '.tmp';
    if (@file_put_contents($tmpDest, $dati) === false || !@rename($tmpDest, $dest)) { @unlink($tmpDest); throw new RuntimeException('Il logo non si è potuto salvare sul server (cartella uploads non scrivibile?).'); }
    @chmod($dest, 0644);
    hc_logo_togli($id, false);
    db()->prepare('UPDATE ' . tbl('hc_account') . ' SET marchio_logo = ? WHERE id = ?')->execute([$nome . '.' . $est, $id]);
}

/** Toglie il logo di un account (file e colonna). */
function hc_logo_togli(int $id, bool $colonna = true): void {
    try {
        $a = hc_account($id);
        if ($a && ($f = hc_logo_file($a)) !== '') @unlink($f);
        if ($colonna) db()->prepare('UPDATE ' . tbl('hc_account') . ' SET marchio_logo = \'\' WHERE id = ?')->execute([$id]);
    } catch (Throwable $e) { error_log('hubble: logo: ' . $e->getMessage()); }
}

function hc_logo_firma(int $id, string $logo): string {
    return substr(hash_hmac('sha256', 'hubble-logo|' . $id . '|' . $logo, moduli_segreto()), 0, 32);
}

/** L'indirizzo del logo: per le pagine (si vede solo con l'accesso) o firmato e intero per le email. '' se non c'è. */
function hc_logo_url(array $a, bool $email = false): string {
    if (hc_logo_file($a) === '') return '';
    $l = (string)$a['marchio_logo'];
    $p = '/hubble/logo/' . (int)$a['id'] . '/?v=' . rawurlencode(substr($l, 0, 16));
    return $email ? hc_url($p . '&k=' . hc_logo_firma((int)$a['id'], $l)) : $p;
}

/** Chi può vedere il logo del tecnico $id: lui stesso e i clienti invitati a uno dei suoi siti. */
function hc_logo_visibile_a(array $chi, int $id): bool {
    if ((int)$chi['id'] === $id) return true;
    $st = db()->prepare('SELECT 1 FROM ' . tbl('hc_accessi') . ' x JOIN ' . tbl('hc_siti') . ' s ON s.id = x.sito WHERE x.account_id = ? AND s.tecnico_id = ? LIMIT 1');
    $st->execute([(int)$chi['id'], $id]);
    return (bool)$st->fetchColumn();
}

/** /hubble/logo/<id>/: il file, oppure 404 (stesso 404 per "non c'è" e "non è tuo"). */
function hc_logo_servi(int $id, array $q): never {
    $a = hc_account($id);
    $f = $a ? hc_logo_file($a) : '';
    $ok = false;
    if ($f !== '') {
        $k = is_string($q['k'] ?? null) ? $q['k'] : '';
        if ($k !== '' && preg_match('/^[a-f0-9]{32}$/', $k) && hash_equals(hc_logo_firma($id, (string)$a['marchio_logo']), $k)) $ok = true;
        elseif (($c = hc_corrente()) && hc_logo_visibile_a($c, $id)) $ok = true;
    }
    if (!$ok) sito_non_trovato();
    $tipo = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'][substr((string)$a['marchio_logo'], 17)] ?? 'application/octet-stream';
    while (ob_get_level() > 0) @ob_end_clean();
    header('Content-Type: ' . $tipo);
    header('Content-Length: ' . filesize($f));
    header('Content-Disposition: inline; filename="logo.' . substr((string)$a['marchio_logo'], 17) . '"');
    header('Cache-Control: private, max-age=300');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    header('X-Robots-Tag: noindex');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') readfile($f);
    exit;
}

// ------------------------------------------------------------ I mesi

function hc_mese_nome(string $mese): string {
    [$y, $m] = array_map('intval', explode('-', $mese));
    return (HC_MESI[$m] ?? '') . ' ' . $y;
}

/** I mesi che si possono scegliere: quello in corso e i tre prima (lo storico dura HC_GIORNI_STORICO giorni). [AAAA-MM => nome] */
function hc_mesi_scelta(?int $adesso = null): array {
    $t = $adesso ?? time();
    $out = [];
    $y = (int)date('Y', $t); $m = (int)date('n', $t);
    for ($i = 0; $i < 4; $i++) {
        $k = sprintf('%04d-%02d', $y, $m);
        $out[$k] = hc_mese_nome($k) . ($i === 0 ? ' (in corso)' : '');
        if (--$m === 0) { $m = 12; $y--; }
    }
    return $out;
}

/** Il mese scorso, AAAA-MM. */
function hc_mese_scorso(?int $adesso = null): string {
    $t = $adesso ?? time();
    $y = (int)date('Y', $t); $m = (int)date('n', $t) - 1;
    if ($m === 0) { $m = 12; $y--; }
    return sprintf('%04d-%02d', $y, $m);
}

function hc_mese_valido(string $mese, ?int $adesso = null): string {
    return isset(hc_mesi_scelta($adesso)[$mese]) ? $mese : hc_mese_scorso($adesso);
}

// ------------------------------------------------------------ I dati del mese

/** Il rapporto del mese per un sito: i numeri, dallo storico e dai controlli online. Niente dati dei visitatori. */
function hc_mensile_dati(array $s, string $mese): array {
    $inizio = $mese . '-01 00:00:00';
    $fine = date('Y-m-d H:i:s', strtotime($inizio . ' +1 month'));
    $st = db()->prepare('SELECT ricevuto, corpo FROM ' . tbl('hc_rapporti') . ' WHERE sito = ? AND ricevuto >= ? AND ricevuto < ? ORDER BY ricevuto, id LIMIT 3000');
    $st->execute([(int)$s['id'], $inizio, $fine]);
    $d = ['mese' => $mese, 'nome_mese' => hc_mese_nome($mese), 'rapporti' => 0, 'versione_inizio' => '', 'versione_fine' => '', 'aggiornamenti' => [], 'non_riusciti' => [],
        'file' => ['cambiati' => [], 'mancanti' => [], 'in_piu' => []], 'accessi_falliti' => 0, 'blocchi_max' => 0, 'amministratori' => null, 'senza_2fa' => null, 'cartella_install' => false,
        'visite' => null, 'visite_fonte' => '', 'pagine_top' => [], 'seo' => null, 'controlli' => 0, 'su' => 0, 'disponibilita' => null];
    $perGiorno = []; $ultimo = null; $prec = '';
    $tIni = strtotime($inizio); $tFin = strtotime($fine);
    foreach ($st->fetchAll() as $riga) {
        $r = json_decode((string)$riga['corpo'], true);
        if (!is_array($r)) continue;
        $d['rapporti']++;
        $v = (string)($r['versione'] ?? '');
        if ($v !== '') {
            if ($d['versione_inizio'] === '') $d['versione_inizio'] = $v;
            if ($prec !== '' && $v !== $prec && version_compare($v, $prec, '>')) $d['aggiornamenti'][$v] = ['da' => $prec, 'a' => $v, 'quando' => (string)$riga['ricevuto']];
            $prec = $v;
            $d['versione_fine'] = $v;
        }
        $u = $r['aggiornamenti']['ultimo'] ?? null;
        if (is_array($u) && (int)($u['quando'] ?? 0) >= $tIni && (int)$u['quando'] < $tFin && (string)($u['versione'] ?? '') !== '') {
            if (($u['esito'] ?? '') === 'ok') {
                if (!isset($d['aggiornamenti'][$u['versione']])) $d['aggiornamenti'][$u['versione']] = ['da' => '', 'a' => (string)$u['versione'], 'quando' => date('Y-m-d H:i:s', (int)$u['quando'])];
            } elseif (($u['esito'] ?? '') !== '') {
                $d['non_riusciti'][$u['versione'] . '|' . $u['quando']] = ['versione' => (string)$u['versione'], 'quando' => date('Y-m-d H:i:s', (int)$u['quando']), 'motivo' => (string)($u['motivo'] ?? '')];
            }
        }
        $fc = $r['sicurezza']['file_cms'] ?? [];
        foreach (['cambiati', 'mancanti', 'in_piu'] as $k) foreach ((array)($fc[$k] ?? []) as $x) if (is_string($x) && count($d['file'][$k]) < 50) $d['file'][$k][$x] = $x;
        $perGiorno[substr((string)$riga['ricevuto'], 0, 10)] = $r;
        $d['blocchi_max'] = max($d['blocchi_max'], (int)($r['sicurezza']['blocchi_attivi'] ?? 0));
        $ultimo = $r;
    }
    foreach ($perGiorno as $r) $d['accessi_falliti'] += (int)($r['sicurezza']['accessi_falliti_24h'] ?? 0);
    foreach (['cambiati', 'mancanti', 'in_piu'] as $k) $d['file'][$k] = array_values($d['file'][$k]);
    $d['aggiornamenti'] = array_values($d['aggiornamenti']);
    $d['non_riusciti'] = array_values($d['non_riusciti']);
    if ($ultimo) {
        $d['amministratori'] = (int)($ultimo['sicurezza']['amministratori'] ?? 0);
        $d['senza_2fa'] = (int)($ultimo['sicurezza']['amministratori_senza_2fa'] ?? 0);
        $d['cartella_install'] = !empty($ultimo['sicurezza']['cartella_install']);
        $d['seo'] = is_array($ultimo['seo'] ?? null) ? $ultimo['seo'] : null;
        // 3.11.0: i moduli personalizzati, dall'ultimo rapporto del mese (null per i siti prima della 3.11.0)
        $mo = is_array($ultimo['moduli'] ?? null) ? $ultimo['moduli'] : null;
        $d['moduli'] = $mo && is_numeric($mo['quanti'] ?? null) ? ['quanti' => max(0, min(10000, (int)$mo['quanti'])), 'aggiorna_da_solo' => !empty($mo['aggiorna_da_solo'])] : null;
    }
    // Le visite: dal primo rapporto dei primi giorni del mese dopo (i suoi "ultimi 30 giorni" sono il mese), altrimenti dall'ultimo del mese.
    $vis = null;
    $dopo = db()->prepare('SELECT corpo FROM ' . tbl('hc_rapporti') . ' WHERE sito = ? AND ricevuto >= ? AND ricevuto < ? ORDER BY ricevuto, id LIMIT 1');
    $dopo->execute([(int)$s['id'], $fine, date('Y-m-d H:i:s', $tFin + 36 * 3600)]);
    $j = json_decode((string)$dopo->fetchColumn(), true);
    if (is_array($j) && is_array($j['statistiche'] ?? null)) { $vis = $j['statistiche']; $d['visite_fonte'] = 'dopo'; }
    elseif ($ultimo && is_array($ultimo['statistiche'] ?? null)) { $vis = $ultimo['statistiche']; $d['visite_fonte'] = 'ultimo'; }
    if ($vis) {
        $d['visite'] = (int)($vis['visite_30g'] ?? 0);
        foreach ((array)($vis['pagine_top'] ?? []) as $p) if (is_array($p)) $d['pagine_top'][] = ['percorso' => (string)($p['percorso'] ?? ''), 'visite' => (int)($p['visite'] ?? 0)];
    }
    // La disponibilità, dai controlli online di ogni giorno.
    $og = db()->prepare('SELECT COALESCE(SUM(controlli), 0), COALESCE(SUM(su), 0) FROM ' . tbl('hc_online_giorni') . ' WHERE sito = ? AND giorno >= ? AND giorno < ?');
    $og->execute([(int)$s['id'], substr($inizio, 0, 10), substr($fine, 0, 10)]);
    [$c, $su] = array_map('intval', $og->fetch(PDO::FETCH_NUM) ?: [0, 0]);
    $d['controlli'] = $c; $d['su'] = $su;
    if ($c > 0) $d['disponibilita'] = round($su * 100 / $c, 2);
    return $d;
}

/** Il testo di una percentuale all'italiana: 99,95%. */
function hc_percento(float $p): string {
    $t = rtrim(rtrim(number_format($p, 2, ',', '.'), '0'), ',');
    return $t . '%';
}

/**
 * Le sezioni del rapporto, uguali per la pagina e per l'email: [['titolo', 'righe' => [[etichetta, valore, livello]], 'elenco' => [testi], 'nota' => testo]].
 * Livelli come i semafori della console: ok, attenzione, errore, neutro ('' senza segno).
 */
function hc_mensile_sezioni(array $s, array $d): array {
    $sez = [];
    // Online e certificato
    $righe = [];
    if ($d['disponibilita'] === null) $righe[] = ['Disponibilità del mese', 'non misurata', 'neutro'];
    else {
        $giu = ($d['controlli'] - $d['su']) * HC_MINUTI_ONLINE;
        $righe[] = ['Disponibilità del mese', hc_percento($d['disponibilita']), $d['disponibilita'] >= 99.5 ? 'ok' : ($d['disponibilita'] >= 98 ? 'attenzione' : 'errore')];
        $righe[] = ['Tempo giù, circa', $giu > 0 ? ($giu >= 120 ? round($giu / 60, 1) . ' ore' : $giu . ' minuti') : 'nessuno', $giu > 0 ? '' : 'ok'];
        $righe[] = ['Controlli fatti', number_format($d['controlli'], 0, ',', '.') . ' (uno ogni ' . HC_MINUTI_ONLINE . ' minuti)'];
    }
    if ($s['cert_controllato'] !== null && $s['cert_scade'] !== null) {
        $g = (int)floor((strtotime((string)$s['cert_scade']) - time()) / 86400);
        $righe[] = ['Certificato HTTPS', ((int)$s['cert_valido'] ? 'valido' : 'non valido') . ', scade il ' . date('d/m/Y', strtotime((string)$s['cert_scade'])), !(int)$s['cert_valido'] || $g <= 7 ? 'errore' : ($g <= 30 ? 'attenzione' : 'ok')];
    } elseif ($s['cert_controllato'] !== null) $righe[] = ['Certificato HTTPS', (string)$s['cert_motivo'] ?: 'non letto', (string)$s['cert_motivo'] === 'il sito non usa https' ? 'neutro' : 'errore'];
    else $righe[] = ['Certificato HTTPS', 'non ancora controllato', 'neutro'];
    $sez[] = ['titolo' => 'Online e certificato', 'righe' => $righe, 'elenco' => [], 'nota' => $d['disponibilita'] === null ? 'In questo mese la console non ha ancora registrato i controlli online di questo sito (si contano dalla 2.44.0).' : ''];
    // Aggiornamenti
    $righe = [['Versione di plumeCMS', $d['versione_fine'] !== '' ? ($d['versione_inizio'] !== '' && $d['versione_inizio'] !== $d['versione_fine'] ? 'da ' . $d['versione_inizio'] . ' a ' . $d['versione_fine'] : $d['versione_fine']) : 'non nota']];
    $righe[] = ['Aggiornamenti fatti', (string)count($d['aggiornamenti']), count($d['aggiornamenti']) ? 'ok' : ''];
    if ($d['non_riusciti']) $righe[] = ['Aggiornamenti non riusciti', (string)count($d['non_riusciti']), 'errore'];
    // 3.11.0: una riga se il sito ha moduli personalizzati (che tengono fermo l'aggiornamento automatico, se la spunta del sito è spenta)
    $mo = $d['moduli'] ?? null;
    if (is_array($mo) && $mo['quanti'] > 0) $righe[] = ['Moduli personalizzati', $mo['quanti'] . ', ' . ($mo['aggiorna_da_solo'] ? 'si aggiorna da solo lo stesso' : 'non si aggiorna da solo: lo aggiorna il tecnico'), $mo['aggiorna_da_solo'] ? '' : 'attenzione'];
    $el = [];
    foreach ($d['aggiornamenti'] as $u) $el[] = date('d/m/Y', strtotime($u['quando'])) . ': aggiornato ' . ($u['da'] !== '' ? 'da ' . $u['da'] . ' ' : '') . 'a ' . $u['a'];
    foreach ($d['non_riusciti'] as $u) $el[] = date('d/m/Y', strtotime($u['quando'])) . ': aggiornamento a ' . $u['versione'] . ' non riuscito, il sito è tornato com\'era' . ($u['motivo'] !== '' ? ' (' . $u['motivo'] . ')' : '');
    $sez[] = ['titolo' => 'Aggiornamenti', 'righe' => $righe, 'elenco' => $el, 'nota' => ''];
    // Sicurezza
    $nf = count($d['file']['cambiati']) + count($d['file']['mancanti']) + count($d['file']['in_piu']);
    $righe = [['Accessi sbagliati al pannello nel mese, circa', number_format($d['accessi_falliti'], 0, ',', '.'), $d['accessi_falliti'] >= 1500 ? 'attenzione' : '']];
    $righe[] = ['Indirizzi bloccati, al massimo in un giorno', (string)$d['blocchi_max']];
    if ($d['senza_2fa'] !== null) $righe[] = ['Amministratori senza secondo fattore', $d['senza_2fa'] . ' su ' . $d['amministratori'], $d['senza_2fa'] > 0 ? 'attenzione' : 'ok'];
    $righe[] = ['File del CMS diversi da quelli ufficiali', (string)$nf, $nf > 0 ? 'errore' : ($d['rapporti'] ? 'ok' : 'neutro')];
    if ($d['cartella_install']) $righe[] = ['Cartella install sul server', 'sì', 'attenzione'];
    $el = [];
    foreach ($d['file']['cambiati'] as $x) $el[] = 'cambiato: ' . $x;
    foreach ($d['file']['mancanti'] as $x) $el[] = 'mancante: ' . $x;
    foreach ($d['file']['in_piu'] as $x) $el[] = 'in più: ' . $x;
    $sez[] = ['titolo' => 'Sicurezza', 'righe' => $righe, 'elenco' => array_slice($el, 0, 30), 'nota' => $nf > 0 ? 'Il tecnico controlla i file diversi: se nessuno li ha cambiati a mano, si rimettono quelli ufficiali.' : ''];
    // Visite
    if ($d['visite'] === null) $sez[] = ['titolo' => 'Visite', 'righe' => [['Visite', 'il sito non raccoglie le statistiche', 'neutro']], 'elenco' => [], 'nota' => ''];
    else {
        $el = [];
        foreach (array_slice($d['pagine_top'], 0, 5) as $p) $el[] = $p['percorso'] . ': ' . number_format($p['visite'], 0, ',', '.') . ' visite';
        $sez[] = ['titolo' => 'Visite', 'righe' => [['Visite del mese, circa', number_format($d['visite'], 0, ',', '.')]], 'elenco' => $el, 'nota' => 'Le visite contano gli ultimi 30 giorni ' . ($d['visite_fonte'] === 'dopo' ? 'alla fine del mese' : 'dell\'ultimo rapporto del mese') . '. Le pagine sopra sono le più viste.'];
    }
    // Motori di ricerca
    $seo = $d['seo'];
    if (!$seo) $sez[] = ['titolo' => 'Motori di ricerca', 'righe' => [['Stato', 'nessun rapporto nel mese', 'neutro']], 'elenco' => [], 'nota' => ''];
    else $sez[] = ['titolo' => 'Motori di ricerca', 'righe' => [
        ['Pagine pubblicate', (string)(int)($seo['pagine'] ?? 0)],
        ['Pagine senza descrizione', (string)(int)($seo['senza_descrizione'] ?? 0), (int)($seo['senza_descrizione'] ?? 0) > 0 ? 'attenzione' : 'ok'],
        ['Tutto il sito nascosto ai motori (noindex)', !empty($seo['noindex_sito']) ? 'sì' : 'no', !empty($seo['noindex_sito']) ? 'errore' : 'ok'],
        ['Sitemap', !empty($seo['sitemap_ok']) ? 'a posto' : 'non risponde', !empty($seo['sitemap_ok']) ? 'ok' : 'attenzione'],
    ], 'elenco' => [], 'nota' => ''];
    return $sez;
}

// ------------------------------------------------------------ Il rapporto in pagina e per email

/** Il rapporto del mese per la pagina (stampabile). */
function hc_mensile_html(array $s, array $d, array $tecnico): string {
    $m = hc_marchio($tecnico);
    $logo = hc_logo_url($tecnico);
    $h = '<div class="hc-rapporto" id="hc-rapporto"><div class="hc-rap-testa">'
        . ($logo !== '' ? '<img class="hc-rap-logo" src="' . h($logo) . '" alt="' . h('Logo di ' . $m['nome']) . '">' : '')
        . '<div><p class="hc-rap-studio">' . h($m['nome']) . '</p><h2 class="hc-rap-titolo">Rapporto di ' . h($d['nome_mese']) . '</h2>'
        . '<p class="hc-rap-sito">' . h((string)$s['nome']) . ' &middot; ' . h((string)$s['sito_url']) . '</p></div></div>';
    if (!$d['rapporti'] && $d['controlli'] === 0) $h .= '<p class="hc-vuoto">In questo mese la console non ha dati di questo sito: niente rapporti e niente controlli online. Lo storico dura ' . HC_GIORNI_STORICO . ' giorni; scegli un altro mese.</p>';
    foreach (hc_mensile_sezioni($s, $d) as $i => $x) {
        $h .= '<section class="hc-fronte hc-rap-sez" aria-labelledby="hc-rap-' . $i . '"><h3 id="hc-rap-' . $i . '">' . h($x['titolo']) . '</h3>' . hc_numeri($x['righe']);
        if ($x['elenco']) { $h .= '<ul class="hc-elenco">'; foreach ($x['elenco'] as $e) $h .= '<li>' . h($e) . '</li>'; $h .= '</ul>'; }
        if ($x['nota'] !== '') $h .= '<p class="hc-aiuto">' . h($x['nota']) . '</p>';
        $h .= '</section>';
    }
    // 2.71.0: con il marchio dell'agenzia attivo il rapporto è "preparato da" l'agenzia, senza Hubble.
    $ag = function_exists('hc_marchio_sbloccato') && hc_marchio_sbloccato($tecnico);
    return $h . '<p class="hc-rap-piede">Rapporto preparato ' . ($ag ? 'da ' . h($m['nome']) : 'con Hubble') . ' &middot; ' . h(date('d/m/Y')) . ($m['email'] !== '' ? ' &middot; per domande: ' . h($m['email']) : '') . '</p></div>';
}

/** Lo stesso rapporto per email: tabelle e stili in linea, logo con l'indirizzo firmato. */
function hc_mensile_email(array $s, array $d, array $tecnico): string {
    $m = hc_marchio($tecnico);
    $logo = hc_logo_url($tecnico, true);
    $segni = ['ok' => ['&#10003;', '#15803d', 'tutto bene'], 'attenzione' => ['!', '#b45309', 'da guardare'], 'errore' => ['&#10005;', '#b91c1c', 'problema'], 'neutro' => ['?', '#6b7280', 'non noto']];
    $corpo = '<p style="margin:0 0 6px;color:#555">Sito: <b>' . h((string)$s['nome']) . '</b> (' . h((string)$s['sito_url']) . ')</p>';
    foreach (hc_mensile_sezioni($s, $d) as $x) {
        $corpo .= '<h2 style="font-size:18px;margin:24px 0 8px;border-bottom:1px solid #e5e7eb;padding-bottom:6px">' . h($x['titolo']) . '</h2><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:15px">';
        foreach ($x['righe'] as $r) {
            $liv = $r[2] ?? '';
            $sg = $liv !== '' && isset($segni[$liv]) ? '<span style="display:inline-block;min-width:18px;font-weight:700;color:' . $segni[$liv][1] . '" title="' . $segni[$liv][2] . '">' . $segni[$liv][0] . '</span> ' : '';
            $corpo .= '<tr><td style="padding:6px 8px 6px 0;color:#444;vertical-align:top">' . h((string)$r[0]) . '</td><td style="padding:6px 0;font-weight:700;text-align:right;vertical-align:top">' . $sg . h((string)$r[1]) . '</td></tr>';
        }
        $corpo .= '</table>';
        if ($x['elenco']) { $corpo .= '<ul style="margin:8px 0 0;padding-left:20px;font-size:14px;color:#333">'; foreach ($x['elenco'] as $e) $corpo .= '<li style="margin:3px 0">' . h($e) . '</li>'; $corpo .= '</ul>'; }
        if ($x['nota'] !== '') $corpo .= '<p style="font-size:13px;color:#666;margin:8px 0 0">' . h($x['nota']) . '</p>';
    }
    $testa = ($logo !== '' ? '<img src="' . h($logo) . '" alt="' . h('Logo di ' . $m['nome']) . '" style="max-height:48px;max-width:220px;vertical-align:middle;margin-right:12px;background:#fff;border-radius:6px;padding:4px">' : '') . h($m['nome']);
    // 2.71.0: con il marchio dell'agenzia attivo, firma con il sito dell'assistenza e niente Hubble in fondo.
    $ag = function_exists('hc_agenzia_email') ? hc_agenzia_email($tecnico) : null;
    if ($ag) return moduli_email_html('Rapporto di ' . $d['nome_mese'], $corpo, '', '', ['intestazione' => $ag['intestazione'], 'firma' => $ag['firma'],
        'dopo_firma' => '<p style="font-size:12px;color:#888;margin:20px 0 0">Rapporto preparato da ' . h($m['nome']) . '. Contiene solo numeri tecnici del sito, mai dati dei visitatori.</p>']);
    return moduli_email_html('Rapporto di ' . $d['nome_mese'], $corpo, '', '', ['intestazione' => $testa, 'firma' => '<p style="margin:24px 0 0">' . h($m['nome']) . ($m['email'] !== '' ? '<br><a href="mailto:' . h($m['email']) . '">' . h($m['email']) . '</a>' : '') . '</p>',
        'dopo_firma' => '<p style="font-size:12px;color:#888;margin:20px 0 0">Rapporto preparato con Hubble. Contiene solo numeri tecnici del sito, mai dati dei visitatori.</p>']);
}

/** I clienti invitati a vedere il sito, attivi (le loro email). */
function hc_mensile_destinatari(array $s): array {
    $st = db()->prepare('SELECT a.email FROM ' . tbl('hc_accessi') . ' x JOIN ' . tbl('hc_account') . ' a ON a.id = x.account_id WHERE x.sito = ? AND a.stato = \'attivo\' ORDER BY a.email');
    $st->execute([(int)$s['id']]);
    return array_values(array_filter($st->fetchAll(PDO::FETCH_COLUMN), fn($e) => hc_email_valida((string)$e)));
}

/** Manda il rapporto del mese agli indirizzi (già controllati). Ritorna quante email sono partite. Reply-To: l'email del marchio. */
function hc_mensile_manda(array $s, string $mese, array $a_chi, array $tecnico): int {
    $d = hc_mensile_dati($s, $mese);
    $html = hc_mensile_email($s, $d, $tecnico);
    $m = hc_marchio($tecnico);
    $oggetto = 'Il rapporto di ' . $d['nome_mese'] . ' del sito ' . hc_testo((string)$s['nome'], 80);
    $n = 0;
    foreach (array_unique(array_map(fn($e) => mb_strtolower(trim((string)$e)), $a_chi)) as $e) {
        if (!hc_email_valida($e)) continue;
        // 2.71.0: con il marchio dell'agenzia anche il nome del mittente è quello dell'agenzia (l'indirizzo resta quello del sito).
        $int = moduli_intestazioni($m['email'], hc_testo($m['nome'], 80));
        if (function_exists('hc_agenzia_email') && hc_agenzia_email($tecnico)) $int = hc_agenzia_from(hc_testo($m['nome'], 80)) . $int;
        try { if (posta_invia($e, $oggetto, $html, $int, 'hubble')) $n++; }
        catch (Throwable $x) { error_log('hubble: rapporto mensile: ' . $x->getMessage()); }
    }
    return $n;
}

/** Accende o spegne l'invio automatico per un sito, con l'indirizzo in più (facoltativo, controllato). */
function hc_mensile_auto_salva(int $sito, bool $acceso, string $email): void {
    $email = mb_strtolower(trim($email));
    if ($email !== '' && !hc_email_valida($email)) throw new RuntimeException('Controlla l\'indirizzo email in più: sembra incompleto.');
    db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET mensile_auto = ?, mensile_email = ? WHERE id = ?')->execute([$acceso ? 1 : 0, $email, $sito]);
}

/**
 * Il giro del giorno 1 (dal cron quotidiano; recupera fino al giorno HC_MENSILE_FINO_AL): per ogni sito con l'invio automatico acceso
 * e un tecnico attivo, il rapporto del mese scorso ai clienti invitati e all'indirizzo in più. Una volta per mese per sito: la riga si
 * segna (mensile_ultimo) con un UPDATE condizionato prima di mandare, così due giri insieme non mandano due volte.
 */
function hc_mensile_giro(?int $adesso = null): string {
    hc_schema();
    $t = $adesso ?? time();
    if ((int)date('j', $t) > HC_MENSILE_FINO_AL) return '';
    $mese = hc_mese_scorso($t);
    $n = 0; $email = 0;
    $st = db()->prepare('SELECT s.* FROM ' . tbl('hc_siti') . ' s JOIN ' . tbl('hc_account') . ' a ON a.id = s.tecnico_id WHERE s.mensile_auto = 1 AND s.mensile_ultimo <> ? AND a.stato = \'attivo\' AND a.ruolo = \'tecnico\' LIMIT 200');
    $st->execute([$mese]);
    $segna = db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET mensile_ultimo = ? WHERE id = ? AND mensile_ultimo <> ?');
    foreach ($st->fetchAll() as $s) {
        if (hc_sito_ridotto($s)) continue; // 2.46.0: niente rapporto mensile automatico per i siti oltre i siti consentiti
        try {
            $a_chi = hc_mensile_destinatari($s);
            if ((string)$s['mensile_email'] !== '') $a_chi[] = (string)$s['mensile_email'];
            if (!$a_chi) continue;
            $segna->execute([$mese, (int)$s['id'], $mese]);
            if ($segna->rowCount() !== 1) continue;
            $tec = hc_account((int)$s['tecnico_id']);
            if (!$tec) continue;
            $email += hc_mensile_manda($s, $mese, $a_chi, $tec);
            $n++;
        } catch (Throwable $e) { error_log('hubble: rapporto mensile ' . $s['id'] . ': ' . $e->getMessage()); }
    }
    return $n ? "$n rapporti mensili ($email email)" : '';
}

require_once __DIR__ . '/agenzia.php'; // 2.71.0: il marchio dell'agenzia anche nel giro del giorno 1 (dal cron)
