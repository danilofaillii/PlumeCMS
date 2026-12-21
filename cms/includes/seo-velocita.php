<?php
/**
 * 2.63.0: SEO e AEO > Velocità, quanto sono veloci le pagine (manuale tecnico, capitolo 64).
 *
 * vel_controlla() apre dal server le 20 pagine più visitate (le Statistiche, se l'addon è acceso; altrimenti la home, le pagine e
 * gli ultimi articoli della mappa del sito), due volte ciascuna, e per ognuna misura: il tempo alla prima risposta (TTFB) della
 * prima visita e di quella dopo (con le pagine pronte la seconda arriva dalla memoria), il peso dell'HTML, dei fogli, degli
 * script e delle foto (letti dal disco), i fogli e gli script che bloccano il disegno, le foto senza misure (width e height) e
 * quelle troppo grandi per il posto in cui stanno (più di 1600 pixel senza srcset, o più di 400 KB). La richiesta va sempre
 * all'indirizzo del sito, fissato all'IP risolto una volta (come il controllo dei motori: includes/seo-motori.php), mai verso
 * indirizzi interni (le prove: CMS_MOTORI_PROVA o CMS_VELOCITA_PROVA). Al massimo 6 controlli ogni 10 minuti.
 *
 * Facoltativo: con la chiave gratuita di PageSpeed Insights (cifrata come le chiavi dei servizi di posta, includes/consegna.php)
 * vel_google() chiede a Google i dati veri degli utenti di Chrome (CrUX): LCP, INP, CLS al 75esimo percentile, e il punteggio del
 * laboratorio, per la home al telefono. Solo per le prove: CMS_PAGESPEED_URL (un server finto, prove/pagespeed-finto.php).
 */

const VEL_MAX_PAGINE = 20;
const VEL_SOGLIE = ['ttfb_att' => 200, 'ttfb_ko' => 600, 'peso_att' => 1048576, 'peso_ko' => 2621440, 'foto_kb' => 409600, 'foto_px' => 1600, 'fogli_att' => 4];
const VEL_PAGESPEED = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed';

/** Le prove possono controllare un sito su 127.0.0.1. */
function vel_prova(): bool {
    return (defined('CMS_VELOCITA_PROVA') && CMS_VELOCITA_PROVA) || (defined('CMS_MOTORI_PROVA') && CMS_MOTORI_PROVA);
}

/** Si può fare un controllo adesso? Al massimo 6 ogni 10 minuti; con $segna conta questo. */
function vel_permesso(bool $segna = false): bool {
    $t = array_values(array_filter((array)json_decode((string)get_setting('velocita_volte', '[]'), true), fn($x) => is_int($x) && $x > time() - 600));
    if (count($t) >= 6) return false;
    if ($segna) { $t[] = time(); save_setting('velocita_volte', json_encode($t)); }
    return true;
}

/** Le pagine da controllare: le più visitate negli ultimi 30 giorni (Statistiche), poi home, pagine e articoli. Percorsi dalla radice del sito. */
function vel_pagine(): array {
    require_once __DIR__ . '/seo.php';
    $mappa = seo_percorsi_sito();
    $out = [];
    $aggiungi = function (string $p) use (&$out, $mappa) {
        if (count($out) < VEL_MAX_PAGINE && isset($mappa[$p]) && !in_array($p, $out, true)) $out[] = $p;
    };
    try {
        if (function_exists('cms_addon_attivi') && in_array('statistiche', cms_addon_attivi(), true)) {
            $f = cms_radice() . '/addon/statistiche/includes/statistiche.php';
            if (is_file($f)) { require_once $f; }
            if (function_exists('st_classifica')) foreach (st_classifica('pagina', date('Y-m-d', strtotime('-30 days')), date('Y-m-d'), 60) as $r) $aggiungi((string)$r['pagina']);
        }
    } catch (Throwable $e) { error_log('velocità, statistiche: ' . $e->getMessage()); }
    $aggiungi('/');
    foreach (['contenuto', 'blog', 'archivio', 'glossario'] as $g) foreach ($mappa as $p => $gen) if ($gen === $g && !preg_match('~/page/\d+/$~', (string)$p)) $aggiungi((string)$p);
    return $out;
}

/**
 * Una pagina, due volte: ['codice', 'ttfb1', 'ttfb2', 'totale1', 'html', 'corpo', 'pronta1', 'pronta2', 'errore'].
 * Le richieste sono una dopo l'altra (il tempo di una non si mescola con quello delle altre).
 */
function vel_chiedi(string $base, array $r, string $percorso): array {
    $out = ['codice' => 0, 'ttfb1' => 0, 'ttfb2' => 0, 'totale1' => 0, 'html' => 0, 'corpo' => '', 'pronta1' => '', 'pronta2' => '', 'errore' => ''];
    if (!function_exists('curl_init')) { $out['errore'] = 'Manca l\'estensione PHP curl.'; return $out; }
    foreach ([1, 2] as $giro) {
        $pronta = '';
        $ch = curl_init($base . $percorso);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_USERAGENT => (defined('SEO_MOTORI_BROWSER') ? SEO_MOTORI_BROWSER : 'Mozilla/5.0') . ' plumeCMS-velocita', CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_MAXFILESIZE => 3000000, CURLOPT_RESOLVE => [$r['host'] . ':' . $r['porta'] . ':' . $r['ip']], CURLOPT_ENCODING => '',
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml,image/avif,image/webp,*/*;q=0.8', 'Accept-Language: it-IT,it;q=0.9'],
            CURLOPT_HEADERFUNCTION => function ($ch, $riga) use (&$pronta) { if (stripos($riga, 'X-Pagine-Pronte:') === 0) $pronta = strtolower(trim(substr($riga, 16))); return strlen($riga); },
        ]);
        $corpo = curl_exec($ch);
        $codice = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($corpo === false || $codice === 0) {
            $out['errore'] = function_exists('seo_errore_rete') ? seo_errore_rete(curl_error($ch)) : curl_error($ch);
            curl_close($ch);
            return $out;
        }
        $out['ttfb' . $giro] = (int)round(curl_getinfo($ch, CURLINFO_STARTTRANSFER_TIME) * 1000);
        $out['pronta' . $giro] = $pronta;
        if ($giro === 1) { $out['codice'] = $codice; $out['totale1'] = (int)round(curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000); $out['html'] = strlen((string)$corpo); $out['corpo'] = (string)$corpo; }
        curl_close($ch);
        if ($codice !== 200) break;
    }
    return $out;
}

/** Il file sul disco di un indirizzo del sito (fogli, script, foto), o '' se non è un file del sito. */
function vel_file_locale(string $url, string $origine): string {
    $u = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (str_starts_with($u, $origine)) $u = substr($u, strlen($origine));
    if (!str_starts_with($u, '/') || str_starts_with($u, '//')) return '';
    $p = rawurldecode((string)parse_url($u, PHP_URL_PATH));
    if ($p === '' || str_contains($p, '..') || str_contains($p, "\0")) return '';
    $b = cms_base();
    if ($b !== '' && str_starts_with($p, $b . '/')) $p = substr($p, strlen($b));
    $f = cms_radice() . $p;
    $vero = realpath($f);
    return $vero !== false && is_file($vero) && str_starts_with($vero, realpath(cms_radice()) . DIRECTORY_SEPARATOR) ? $vero : '';
}

/** Le misure di una pagina dall'HTML: pesi, fogli e script che bloccano, foto. */
function vel_analizza(string $html, string $origine): array {
    $testa = (string)strstr($html, '</head>', true);
    $out = ['fogli' => 0, 'fogli_byte' => 0, 'in_linea_byte' => 0, 'script_bloccanti' => 0, 'script_byte' => 0, 'esterni' => [], 'foto' => 0, 'foto_byte' => 0, 'senza_misure' => 0, 'troppo_grandi' => [], 'peso' => strlen($html)];
    // Fogli che bloccano: <link rel="stylesheet"> nella testa senza media="print".
    preg_match_all('~<link\b[^>]*\brel=["\']?stylesheet["\']?[^>]*>~i', $testa, $m);
    foreach ($m[0] as $tag) {
        if (preg_match('~\bmedia=["\']?print~i', $tag)) continue;
        $out['fogli']++;
        if (preg_match('~\bhref=["\']([^"\']+)~i', $tag, $h)) {
            $f = vel_file_locale($h[1], $origine);
            if ($f !== '') $out['fogli_byte'] += (int)filesize($f); else $out['esterni'][] = (string)parse_url(html_entity_decode($h[1]), PHP_URL_HOST);
        }
    }
    preg_match_all('~<style\b[^>]*>(.*?)</style>~is', $html, $m);
    foreach ($m[1] as $s) $out['in_linea_byte'] += strlen($s);
    preg_match_all('~<script\b[^>]*\bsrc=["\']([^"\']+)["\'][^>]*>~i', $html, $m, PREG_SET_ORDER);
    foreach ($m as [$tag, $src]) {
        $f = vel_file_locale($src, $origine);
        if ($f !== '') $out['script_byte'] += (int)filesize($f); else $out['esterni'][] = (string)parse_url(html_entity_decode($src), PHP_URL_HOST);
        if (str_contains($testa, $tag) && !preg_match('~\b(defer|async)\b|type=["\']?module~i', $tag)) $out['script_bloccanti']++;
    }
    // Le foto: peso dal disco del file che il browser scarica (src), misure, foto troppo grandi.
    preg_match_all('~<img\b[^>]*>~i', $html, $m);
    foreach ($m[0] as $tag) {
        if (!preg_match('~\bsrc=["\']([^"\']+)~i', $tag, $s) || str_starts_with($s[1], 'data:')) continue;
        $out['foto']++;
        if (!preg_match('~\bwidth=~i', $tag) || !preg_match('~\bheight=~i', $tag)) $out['senza_misure']++;
        $f = vel_file_locale($s[1], $origine);
        if ($f === '') continue;
        $b = (int)filesize($f);
        $out['foto_byte'] += $b;
        $dim = @getimagesize($f);
        $larga = $dim ? (int)$dim[0] : 0;
        if ($b > VEL_SOGLIE['foto_kb'] || ($larga > VEL_SOGLIE['foto_px'] && !preg_match('~\bsrcset=~i', $tag))) $out['troppo_grandi'][] = ['file' => basename($f), 'byte' => $b, 'larga' => $larga];
    }
    $out['esterni'] = array_values(array_unique(array_filter($out['esterni'])));
    $out['peso'] += $out['fogli_byte'] + $out['script_byte'] + $out['foto_byte'];
    usort($out['troppo_grandi'], fn($a, $b) => $b['byte'] <=> $a['byte']);
    $out['troppo_grandi'] = array_slice($out['troppo_grandi'], 0, 5);
    return $out;
}

/** Il giudizio di una pagina: 'ok', 'att' o 'ko', con le frasi di cosa fare. */
function vel_giudica(array $p): array {
    $esito = 'ok'; $note = [];
    $peggio = function (string $e) use (&$esito) { if ($e === 'ko' || ($e === 'att' && $esito === 'ok')) $esito = $e; };
    $t = $p['ttfb2'] ?: $p['ttfb1'];
    if ($t > VEL_SOGLIE['ttfb_ko']) { $peggio('ko'); $note[] = 'Risponde in ' . $t . ' ms: ' . (!(function_exists('pp_cfg') && pp_cfg()['acceso']) ? 'accendi le pagine pronte (Impostazioni > Velocità) o chiedi' : 'questa pagina non si può preparare prima o il server è lento: chiedi') . ' all\'hosting un server più veloce.'; }
    elseif ($t > VEL_SOGLIE['ttfb_att']) { $peggio('att'); $note[] = 'Risponde in ' . $t . ' ms: sotto i 200 è meglio (pagine pronte accese).'; }
    if ($p['peso'] > VEL_SOGLIE['peso_ko']) { $peggio('ko'); $note[] = 'Pesa ' . vel_peso($p['peso']) . ': troppo per un telefono. Guarda le foto qui sotto.'; }
    elseif ($p['peso'] > VEL_SOGLIE['peso_att']) { $peggio('att'); $note[] = 'Pesa ' . vel_peso($p['peso']) . ': sotto 1 MB è meglio.'; }
    if ($p['senza_misure'] > 0) { $peggio('att'); $note[] = $p['senza_misure'] . ' ' . ($p['senza_misure'] === 1 ? 'foto senza misure' : 'foto senza misure') . ': la pagina salta mentre carica. In Media premi "Prepara le misure di tutte le foto".'; }
    if ($p['troppo_grandi']) { $peggio('att'); $note[] = count($p['troppo_grandi']) . ' ' . (count($p['troppo_grandi']) === 1 ? 'foto troppo grande' : 'foto troppo grandi') . ' per il posto in cui stanno: ' . implode(', ', array_map(fn($x) => $x['file'] . ' (' . vel_peso($x['byte']) . ($x['larga'] ? ', ' . $x['larga'] . ' px' : '') . ')', $p['troppo_grandi'])) . '.'; }
    if ($p['fogli'] > VEL_SOGLIE['fogli_att']) {
        $peggio('att');
        $leggeri = function_exists('sito_css_acceso') ? sito_css_acceso() : (string)get_setting('fogli_leggeri', '1') !== '0';
        $note[] = $p['fogli'] . ' fogli di stile bloccano il disegno: ' . ($leggeri ? 'i fogli leggeri sono accesi, gli altri li aggiungono il tema o i widget della pagina (ognuno in meno aiuta).' : 'accendi i fogli leggeri (Impostazioni > Velocità).');
    }
    if ($p['esterni']) { $peggio('att'); $note[] = 'Chiede file ad altri server (' . implode(', ', $p['esterni']) . '): ogni server in più rallenta la prima visita.'; }
    return [$esito, $note];
}

/** Un peso leggibile. */
function vel_peso(int $b): string {
    if ($b >= 1048576) return number_format($b / 1048576, 1, ',', '.') . ' MB';
    return number_format(max(0, $b) / 1024, $b >= 10240 ? 0 : 1, ',', '.') . ' KB';
}

/**
 * Il controllo. Ritorna ['quando', 'errore', 'pagine' => [...], 'riassunto' => ['ok','att','ko','ttfb_medio','ttfb_pronte']].
 * L'esito si salva nell'impostazione velocita_ultimo.
 */
function vel_controlla(): array {
    require_once __DIR__ . '/seo-motori.php';
    $esito = ['quando' => time(), 'errore' => '', 'pagine' => [], 'riassunto' => []];
    $base = rtrim(cms_url_sito(), '/');
    if (defined('CMS_VELOCITA_URL') && is_string(CMS_VELOCITA_URL) && CMS_VELOCITA_URL !== '') $base = rtrim(CMS_VELOCITA_URL, '/');
    $origine = (string)preg_replace('~^(https?://[^/]+).*$~', '$1', $base);
    $cartella = (string)parse_url($base, PHP_URL_PATH);
    $r = vel_risolvi($base);
    if (!$r['ok']) { $esito['errore'] = $r['errore']; save_setting('velocita_ultimo', json_encode($esito)); return $esito; }
    $fine = microtime(true) + 40;
    foreach (vel_pagine() as $percorso) {
        if (microtime(true) > $fine) { $esito['errore'] = 'Il controllo si è fermato dopo 40 secondi: alcune pagine non sono state misurate.'; break; }
        $x = vel_chiedi($origine, $r, rtrim($cartella, '/') . $percorso);
        $riga = ['percorso' => $percorso, 'codice' => $x['codice'], 'ttfb1' => $x['ttfb1'], 'ttfb2' => $x['ttfb2'], 'pronta' => $x['pronta2'] ?: $x['pronta1'], 'html' => $x['html'], 'errore' => $x['errore']];
        if ($x['codice'] === 200) {
            $riga += vel_analizza($x['corpo'], $origine);
            [$riga['esito'], $riga['note']] = vel_giudica($riga);
        } else {
            $riga['esito'] = 'ko';
            $riga['note'] = [$x['errore'] !== '' ? $x['errore'] : 'La pagina risponde ' . $x['codice'] . ' invece di 200.'];
        }
        $esito['pagine'][] = $riga;
    }
    $ok = array_count_values(array_column($esito['pagine'], 'esito'));
    $t2 = array_filter(array_map(fn($p) => (int)($p['ttfb2'] ?: $p['ttfb1']), $esito['pagine']));
    $t1 = array_filter(array_map(fn($p) => (int)$p['ttfb1'], $esito['pagine']));
    $esito['riassunto'] = ['ok' => $ok['ok'] ?? 0, 'att' => $ok['att'] ?? 0, 'ko' => $ok['ko'] ?? 0, 'ttfb_prima' => $t1 ? (int)round(array_sum($t1) / count($t1)) : 0, 'ttfb_dopo' => $t2 ? (int)round(array_sum($t2) / count($t2)) : 0];
    $salva = $esito;
    save_setting('velocita_ultimo', json_encode($salva, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    return $esito;
}

/** Dove porta il nome del sito (mai un indirizzo interno, salvo nelle prove). */
function vel_risolvi(string $base): array {
    $p = parse_url($base);
    $sch = strtolower((string)($p['scheme'] ?? ''));
    if (!$p || !in_array($sch, ['http', 'https'], true) || empty($p['host']) || !empty($p['user']) || !empty($p['pass'])) return ['ok' => false, 'errore' => 'L\'indirizzo del sito non è valido (Impostazioni, Sito, Indirizzo del sito).'];
    $host = strtolower((string)$p['host']);
    $porta = (int)($p['port'] ?? ($sch === 'https' ? 443 : 80));
    require_once __DIR__ . '/sicurezza-html.php';
    $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (@gethostbynamel($host) ?: []);
    if (!$ips) return ['ok' => false, 'errore' => "Il nome $host non si risolve dal server: il controllo non si può fare adesso."];
    foreach ($ips as $ip) if (!vel_prova() && sicurezza_ip_privato($ip)) return ['ok' => false, 'errore' => "Il nome del sito porta a un indirizzo interno ($ip): da qui il controllo non vede il sito come lo vedono i visitatori. Usa PageSpeed Insights qui sotto."];
    return ['ok' => true, 'ip' => $ips[0], 'host' => $host, 'porta' => $porta];
}

/** L'ultimo controllo salvato, o null. */
function vel_ultimo(): ?array {
    $d = json_decode((string)get_setting('velocita_ultimo', ''), true);
    return is_array($d) && isset($d['quando']) ? $d : null;
}

// ------------------------------------------------------------
// PageSpeed Insights (facoltativo, con la chiave di chi usa il sito)
// ------------------------------------------------------------

/** La chiave salvata (in chiaro solo qui), '' se non c'è. */
function vel_chiave(): string {
    $c = (string)get_setting('velocita_pagespeed', '');
    if ($c === '') return '';
    require_once __DIR__ . '/consegna.php';
    return consegna_decifra($c);
}

/** Salva la chiave (cifrata). Una chiave vuota la toglie. Ritorna un errore o ''. */
function vel_chiave_salva(string $k): string {
    $k = trim($k);
    if ($k === '') { save_setting('velocita_pagespeed', ''); return ''; }
    if (!preg_match('/^[A-Za-z0-9_-]{20,80}$/', $k)) return 'La chiave non sembra giusta: è una sequenza di lettere, cifre, trattini bassi e trattini, di solito di 39 caratteri, che comincia con AIza. Copiala di nuovo dalla console di Google.';
    require_once __DIR__ . '/consegna.php';
    save_setting('velocita_pagespeed', consegna_cifra($k));
    return '';
}

/**
 * Chiede a PageSpeed Insights i dati della home al telefono. Ritorna ['ok', 'errore', 'quando', 'url', 'punteggio', 'campo' =>
 * ['lcp' => [ms, categoria], 'inp' => [...], 'cls' => [...]], 'laboratorio' => [...]]. Salva in velocita_google.
 */
function vel_google(): array {
    if (function_exists('cms_demo') && cms_demo()) return ['ok' => false, 'errore' => 'Nella demo le chiamate verso servizi esterni sono spente: nel tuo sito funziona.', 'quando' => time(), 'url' => '', 'punteggio' => null, 'campo' => [], 'laboratorio' => [], 'origine_campo' => false]; // 3.16.0
    $out = ['ok' => false, 'errore' => '', 'quando' => time(), 'url' => rtrim(cms_url_sito(), '/') . '/', 'punteggio' => null, 'campo' => [], 'laboratorio' => [], 'origine_campo' => false];
    $k = vel_chiave();
    if ($k === '') { $out['errore'] = 'Manca la chiave di PageSpeed Insights: incollala qui sopra e salvala.'; return $out; }
    $q = '?url=' . rawurlencode($out['url']) . '&strategy=mobile&category=performance&locale=it&key=' . rawurlencode($k);
    if (defined('CMS_PAGESPEED_URL') && is_string(CMS_PAGESPEED_URL) && CMS_PAGESPEED_URL !== '') {
        $ch = curl_init(rtrim(CMS_PAGESPEED_URL, '?') . $q);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_FOLLOWLOCATION => false]);
        $c = curl_exec($ch);
        $r = ['codice' => (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'corpo' => $c === false ? '' : (string)$c, 'errore' => $c === false ? curl_error($ch) : ''];
        curl_close($ch);
    } else {
        require_once __DIR__ . '/seo.php';
        $r = seo_http(VEL_PAGESPEED . $q, 'GET', null, ['Accept: application/json'], 60, '', ['www.googleapis.com']);
    }
    $d = json_decode($r['corpo'], true);
    if ($r['codice'] !== 200 || !is_array($d)) {
        $msg = is_array($d) ? (string)($d['error']['message'] ?? '') : '';
        $out['errore'] = $r['codice'] === 0 ? 'PageSpeed Insights non risponde: ' . ($r['errore'] ?: 'la rete del server non lo raggiunge') . '.'
            : (in_array($r['codice'], [400, 403], true) && stripos($msg, 'key') !== false ? 'Google dice che la chiave non va bene: controlla di averla copiata intera e che l\'API PageSpeed Insights sia attiva nel progetto.' : 'PageSpeed Insights ha risposto ' . $r['codice'] . ($msg !== '' ? ': ' . mb_substr(strip_tags($msg), 0, 200) : '') . '.');
        save_setting('velocita_google', json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        return $out;
    }
    $metriche = ['lcp' => 'LARGEST_CONTENTFUL_PAINT_MS', 'inp' => 'INTERACTION_TO_NEXT_PAINT', 'cls' => 'CUMULATIVE_LAYOUT_SHIFT_SCORE'];
    $fonte = $d['loadingExperience']['metrics'] ?? null;
    if (!is_array($fonte) || !$fonte) { $fonte = $d['originLoadingExperience']['metrics'] ?? []; $out['origine_campo'] = (bool)$fonte; }
    foreach ($metriche as $nome => $chiave) {
        if (!isset($fonte[$chiave]['percentile']) || !is_numeric($fonte[$chiave]['percentile'])) continue;
        $v = (float)$fonte[$chiave]['percentile'];
        if ($nome === 'cls') $v = $v / 100;
        $cat = strtoupper((string)($fonte[$chiave]['category'] ?? ''));
        $out['campo'][$nome] = [$v, in_array($cat, ['FAST', 'AVERAGE', 'SLOW'], true) ? $cat : ''];
    }
    $s = $d['lighthouseResult']['categories']['performance']['score'] ?? null;
    $out['punteggio'] = is_numeric($s) ? (int)round((float)$s * 100) : null;
    foreach (['lcp' => 'largest-contentful-paint', 'cls' => 'cumulative-layout-shift', 'tbt' => 'total-blocking-time', 'fcp' => 'first-contentful-paint'] as $nome => $a) {
        $v = $d['lighthouseResult']['audits'][$a]['numericValue'] ?? null;
        if (is_numeric($v)) $out['laboratorio'][$nome] = (float)$v;
    }
    $out['ok'] = true;
    save_setting('velocita_google', json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    return $out;
}

/** L'ultima risposta di PageSpeed salvata, o null. */
function vel_google_ultimo(): ?array {
    $d = json_decode((string)get_setting('velocita_google', ''), true);
    return is_array($d) && isset($d['quando']) ? $d : null;
}
