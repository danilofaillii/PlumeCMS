<?php
/**
 * 2.72.0: i clic sui contatti (addon Statistiche). Quante volte chi visita il sito tocca un link per telefonare (tel:), per
 * scrivere un'email (mailto:) o per aprire WhatsApp (wa.me, api.whatsapp.com), e da quale pagina. Manuale tecnico, capitolo 73.
 *
 * Come per le visite: niente cookie, niente servizi esterni, niente indirizzo IP salvato, e mai il numero o l'email del link:
 * solo il tipo (telefono, email, whatsapp), la pagina e il giorno. Lo script (assets/contatti.js, messo in fondo a ogni pagina
 * dal filtro sito_piede_script solo con l'addon acceso) manda con navigator.sendBeacon un POST a /statistiche-clic/ con
 * t=<tipo> e p=<percorso della pagina>. La risposta è sempre 204 senza corpo (anche quando il clic non si conta: chi prova
 * non impara niente).
 *
 * Si conta solo se: POST, corpo piccolo (al massimo 600 byte), tipo fra i tre, pagina come un percorso del sito, richiesta dal
 * sito stesso (Origin o Sec-Fetch-Site, quando il browser li manda), un browser e non un robot (stesso elenco delle visite),
 * Do Not Track rispettato se acceso, non chi è entrato nel pannello, al massimo ST_CLIC_ORA clic in un'ora per la stessa
 * impronta (sha256 del sale del giorno delle visite con IP e user agent, 16 byte, mai l'IP; il sale cambia ogni giorno).
 */
require_once __DIR__ . '/statistiche.php';

const ST_CLIC_PERCORSO = '/statistiche-clic/';
const ST_CLIC_TIPI = ['telefono' => 'Telefono', 'email' => 'Email', 'whatsapp' => 'WhatsApp'];
const ST_CLIC_ORA = 30;         // clic contati in un'ora per la stessa impronta: oltre, non si contano più
const ST_CLIC_CORPO_MAX = 600;  // byte

/** Lo script per il fondo della pagina (filtro sito_piede_script). Non nell'anteprima del pannello. */
function st_clic_script(): string {
    if (defined('SITO_ANTEPRIMA') && SITO_ANTEPRIMA) return '';
    $f = dirname(__DIR__) . '/assets/contatti.js';
    if (!is_file($f)) return '';
    $src = cms_base() . '/addon/statistiche/assets/contatti.js?v=' . (int)@filemtime($f);
    return '<script src="' . h($src) . '" data-api="' . h(cms_sito_base() . ST_CLIC_PERCORSO) . '" defer></script>';
}

/** La pagina del clic: un percorso del sito pulito (senza la cartella del sito, senza query), o '' se non va. */
function st_clic_pagina($p): string {
    if (!is_string($p) || $p === '' || strlen($p) > 600 || !mb_check_encoding($p, 'UTF-8')) return '';
    $p = rawurldecode((string)preg_replace('~[?#].*$~s', '', $p));
    if (!str_starts_with($p, '/') || str_starts_with($p, '//') || preg_match('~[\x00-\x1F\x7F<>"\'\\\\]~', $p) || str_contains($p, '..')) return '';
    $b = cms_sito_base();
    if ($b !== '' && ($p === $b || str_starts_with($p, $b . '/'))) $p = substr($p, strlen($b)) ?: '/';
    $p = (string)preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $p);
    return mb_strlen($p) > 191 ? '' : $p;
}

/** La richiesta viene dal sito stesso? Se il browser manda Origin o Sec-Fetch-Site, devono dirlo; se no, si accetta. */
function st_clic_stesso_sito(array $srv): bool {
    $sfs = strtolower((string)($srv['HTTP_SEC_FETCH_SITE'] ?? ''));
    if ($sfs !== '' && $sfs !== 'same-origin') return false;
    $o = (string)($srv['HTTP_ORIGIN'] ?? '');
    if ($o === '') return true;
    $host = strtolower((string)parse_url($o, PHP_URL_HOST));
    $porta = parse_url($o, PHP_URL_PORT);
    $qui = strtolower((string)($srv['HTTP_HOST'] ?? ''));
    $sito = strtolower((string)parse_url(cms_url_sito(), PHP_URL_HOST));
    return $host !== '' && (($host . ($porta ? ':' . $porta : '')) === $qui || $host === $sito);
}

/** Un robot per i clic: lo stesso elenco delle visite, ma senza chiedere Accept text/html (sendBeacon non manda Accept text/html). */
function st_clic_robot(array $srv): bool {
    $ua = (string)($srv['HTTP_USER_AGENT'] ?? '');
    if ($ua === '' || strlen($ua) > 600 || !str_starts_with($ua, 'Mozilla/') || preg_match(ST_ROBOT, $ua)) return true;
    if (in_array(trim((string)($srv['HTTP_ACCEPT_LANGUAGE'] ?? '')), ['', '*'], true)) return true;
    return false;
}

/**
 * La risposta a /statistiche-clic/ (dall'evento sito_percorso): conta il clic se va (vedi in testa) e risponde sempre 204,
 * tranne a chi non manda un POST (405). Chiude la richiesta.
 */
function st_clic_rispondi(): never {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        header('Cache-Control: no-store');
        exit;
    }
    $conta = false;
    try { $conta = st_clic_conta(); } catch (Throwable $e) { error_log('statistiche, clic: ' . $e->getMessage()); }
    http_response_code(204);
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    if (defined('CMS_STAT_CLIC_PROVA') && CMS_STAT_CLIC_PROVA) header('X-Clic: ' . ($conta ? 'contato' : 'no'));
    exit;
}

/** Il controllo e la scrittura. True se il clic è stato contato. */
function st_clic_conta(): bool {
    $lung = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($lung > ST_CLIC_CORPO_MAX) return false;
    $corpo = (string)file_get_contents('php://input', false, null, 0, ST_CLIC_CORPO_MAX + 1);
    if (strlen($corpo) > ST_CLIC_CORPO_MAX) return false;
    parse_str($corpo, $d);
    $tipo = is_string($d['t'] ?? null) ? $d['t'] : '';
    if (!isset(ST_CLIC_TIPI[$tipo])) return false;
    $pagina = st_clic_pagina($d['p'] ?? '');
    if ($pagina === '') return false;
    if (!st_clic_stesso_sito($_SERVER) || st_clic_robot($_SERVER)) return false;
    if (st_impostazioni()['dnt'] && (($_SERVER['HTTP_DNT'] ?? '') === '1' || ($_SERVER['HTTP_SEC_GPC'] ?? '') === '1')) return false;
    if (st_e_del_pannello()) return false;
    if (!function_exists('sicurezza_ip')) require_once dirname(__DIR__, 3) . '/includes/sicurezza.php';
    $giorno = date('Y-m-d');
    for ($giro = 0; $giro < 2; $giro++) {
        try {
            $impronta = substr(hash('sha256', st_sale($giorno) . '|clic|' . sicurezza_ip() . '|' . (string)$_SERVER['HTTP_USER_AGENT'], true), 0, 16);
            $ora = date('Y-m-d H:00:00');
            $st = db()->prepare('INSERT INTO ' . tbl('stat_clic_limiti') . ' (ora, impronta, clic) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE clic = LAST_INSERT_ID(clic + 1)');
            $st->execute([$ora, $impronta]);
            if ($st->rowCount() !== 1 && (int)db()->lastInsertId() > ST_CLIC_ORA) return false;
            $chiave = md5($pagina . "\x1f" . $tipo, true);
            db()->prepare('INSERT INTO ' . tbl('stat_clic') . ' (giorno, chiave, pagina, tipo, clic) VALUES (?, ?, ?, ?, 1) ON DUPLICATE KEY UPDATE clic = clic + 1')
                ->execute([$giorno, $chiave, $pagina, $tipo]);
            // 3.0.0 (nucleo): lo stesso clic conta per le prove A/B aperte (includes/nucleo-ab.php; senza prove, niente query).
            $ab = dirname(__DIR__, 3) . '/includes/nucleo-ab.php';
            if (is_file($ab)) { try { require_once $ab; nucleo_ab_contatto($tipo); } catch (Throwable $e) { error_log('nucleo ab: ' . $e->getMessage()); } }
            return true;
        } catch (PDOException $e) {
            if ($giro === 0 && (string)$e->getCode() === '42S02') { st_installa(); continue; }
            throw $e;
        }
    }
    return false;
}

/** I clic del periodo per tipo: [tipo => clic], con i tre tipi sempre presenti. */
function st_clic_per_tipo(string $dal, string $al): array {
    st_installa_una_volta();
    $st = db()->prepare('SELECT tipo, SUM(clic) c FROM ' . tbl('stat_clic') . ' WHERE giorno BETWEEN ? AND ? GROUP BY tipo');
    $st->execute([$dal, $al]);
    $out = array_fill_keys(array_keys(ST_CLIC_TIPI), 0);
    foreach ($st->fetchAll() as $r) if (isset($out[$r['tipo']])) $out[$r['tipo']] = (int)$r['c'];
    return $out;
}

/** I clic del periodo per pagina, con i tre tipi in colonna, dalla pagina con più clic. */
function st_clic_per_pagina(string $dal, string $al, int $limite = 20): array {
    st_installa_una_volta();
    $st = db()->prepare("SELECT pagina, SUM(clic) c, SUM(CASE WHEN tipo = 'telefono' THEN clic ELSE 0 END) telefono, SUM(CASE WHEN tipo = 'email' THEN clic ELSE 0 END) email,
        SUM(CASE WHEN tipo = 'whatsapp' THEN clic ELSE 0 END) whatsapp FROM " . tbl('stat_clic') . ' WHERE giorno BETWEEN ? AND ? GROUP BY pagina ORDER BY c DESC, pagina LIMIT ' . max(1, min(500, $limite)));
    $st->execute([$dal, $al]);
    return array_map(fn($r) => ['pagina' => (string)$r['pagina'], 'clic' => (int)$r['c'], 'telefono' => (int)$r['telefono'], 'email' => (int)$r['email'], 'whatsapp' => (int)$r['whatsapp']], $st->fetchAll());
}

/** I clic per giorno del periodo (anche i giorni a zero), per la tabella giorno per giorno. */
function st_clic_per_giorno(string $dal, string $al): array {
    st_installa_una_volta();
    $st = db()->prepare('SELECT giorno, SUM(clic) c FROM ' . tbl('stat_clic') . ' WHERE giorno BETWEEN ? AND ? GROUP BY giorno');
    $st->execute([$dal, $al]);
    $c = [];
    foreach ($st->fetchAll() as $r) $c[$r['giorno']] = (int)$r['c'];
    $out = [];
    for ($g = new DateTimeImmutable($dal); $g->format('Y-m-d') <= $al; $g = $g->modify('+1 day')) $out[$g->format('Y-m-d')] = $c[$g->format('Y-m-d')] ?? 0;
    return $out;
}
