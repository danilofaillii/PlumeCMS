<?php
/**
 * Addon CRM (2.52.0): "Chi è sul sito adesso". Niente motore nuovo: le visite le registra l'addon Statistiche, il CRM gli dice
 * solo chi è il visitatore e legge le visite con i filtri delle Statistiche (visite_persona, visite_adesso), senza toccare le
 * sue tabelle.
 *
 * Il riconoscimento:
 *  - un contatto clicca un link tracciato di una campagna o di un'automazione della newsletter che porta dentro il sito
 *    (api/nl.php, evento newsletter_clic_sito: firma giusta e consenso al tracciamento già controllati dal nucleo). Le email
 *    1:1 e quelle personali delle automazioni non hanno link tracciati: non riconoscono nessuno;
 *  - se "Chi è sul sito adesso" è acceso (Impostazioni del CRM, spento di partenza), le Statistiche sono accese, il contatto è
 *    iscritto (stato attivo) con il consenso al tracciamento (attributo TRACCIAMENTO) e il browser non ha rifiutato i cookie dal
 *    banner del sito (cookie plume_rifiuta), il sito manda il cookie di prima parte CRM_COOKIE: "v1.<id>.<scadenza>.<firma>",
 *    HttpOnly, SameSite=Lax, Secure su https, 90 giorni. La firma è un HMAC con il segreto del sito: un id cambiato a mano non
 *    vale. Dentro c'è solo il numero del contatto, mai l'email;
 *  - a ogni pagina contata dalle Statistiche (filtro statistiche_visitatore) il CRM rilegge il cookie e ricontrolla tutto al
 *    server (una query sola, e solo per chi ha il cookie): chi si è disiscritto, ha tolto il consenso, è stato cancellato, o ha
 *    rifiutato dal banner smette subito di essere riconosciuto e il cookie si toglie. Le visite anonime restano anonime.
 *
 * Le pagine importanti (Impostazioni del CRM): quando un contatto riconosciuto ne visita una (evento contatto_visita_pagina delle
 * Statistiche) nasce una nota "visita" (una sola per contatto e pagina ogni 24 ore) con un'attività per il suo commerciale, il
 * punteggio cresce (regola "pagina") e parte l'innesco crm_visita delle automazioni (solo per chi è iscritto, come sempre).
 * Manuale tecnico, capitolo 61.18.
 */
require_once __DIR__ . '/crm.php';

const CRM_COOKIE = 'plume_contatto';
const CRM_COOKIE_GIORNI = 90;
const CRM_PAGINE_MAX = 30;
const CRM_ADESSO_MINUTI = 5;
const CRM_VISITA_PAUSA = 1800; // 30 minuti senza pagine: la visita dopo è un'altra

// ------------------------------------------------------------
// Le Statistiche
// ------------------------------------------------------------

/** L'addon Statistiche è acceso? (La lista degli addon accesi è un file: niente query.) */
function crm_statistiche_accese(): bool {
    return function_exists('cms_addon_attivi') && in_array('statistiche', cms_addon_attivi(), true);
}

/** La funzione lavora davvero: acceso nelle Impostazioni del CRM e Statistiche accese. */
function crm_riconosci_attivo(): bool {
    return crm_statistiche_accese() && crm_imp()['riconosci'] && crm_sbloccato('vendite'); // 2.69.0: «Vendite»
}

/** Le visite di un contatto (dalle Statistiche, filtro visite_persona); [] con le Statistiche spente. */
function crm_visite_di(int $id, int $giorni = 90, int $quante = 300): array {
    if (!crm_statistiche_accese() || $id <= 0) return [];
    $v = cms_filtro('visite_persona', null, $id, $giorni, $quante);
    return is_array($v) ? $v : [];
}

/**
 * Le visite raggruppate: pagine dello stesso contatto con meno di 30 minuti fra l'una e l'altra sono una visita.
 * $righe dalla più recente; ritorna [inizio, fine, pagine (in ordine), fonte] dalla più recente.
 */
function crm_visite_raggruppa(array $righe): array {
    $out = [];
    $cur = null;
    foreach (array_reverse($righe) as $r) { // dalla più vecchia
        $t = strtotime((string)$r['quando']);
        if ($cur && $t - $cur['t'] <= CRM_VISITA_PAUSA) { $cur['pagine'][] = (string)$r['pagina']; $cur['fine'] = (string)$r['quando']; $cur['t'] = $t; continue; }
        if ($cur) $out[] = $cur;
        $cur = ['inizio' => (string)$r['quando'], 'fine' => (string)$r['quando'], 't' => $t, 'pagine' => [(string)$r['pagina']], 'fonte' => (string)($r['fonte'] ?? '')];
    }
    if ($cur) $out[] = $cur;
    return array_reverse($out);
}

/** Una visita in parole, per la cronologia: "Visita al sito: 3 pagine in 6 minuti (/, /servizi/, /prezzi/)". */
function crm_visita_testo(array $v): string {
    $n = count($v['pagine']);
    $min = (int)round((strtotime($v['fine']) - strtotime($v['inizio'])) / 60);
    $uniche = array_values(array_unique($v['pagine']));
    $elenco = implode(', ', array_slice($uniche, 0, 6)) . (count($uniche) > 6 ? ' e altre ' . (count($uniche) - 6) : '');
    $imp = array_values(array_filter($uniche, 'crm_pagina_importante'));
    return 'Visita al sito: ' . ($n === 1 ? '1 pagina' : $n . ' pagine') . ($min > 0 ? ' in ' . $min . ' minut' . ($min === 1 ? 'o' : 'i') : '') . ' (' . $elenco . ')'
        . ($imp ? '. Pagine importanti: ' . implode(', ', $imp) : '') . ($v['fonte'] !== '' ? '. Arrivato da ' . $v['fonte'] : '');
}

// ------------------------------------------------------------
// Il cookie
// ------------------------------------------------------------

function crm_cookie_firma(int $id, int $scade): string {
    return substr(hash_hmac('sha256', 'crm-contatto|' . $id . '|' . $scade, moduli_segreto() . (defined('CMS_SEGRETO') ? '|' . CMS_SEGRETO : '')), 0, 32);
}

/** Il valore del cookie per un contatto. */
function crm_cookie_valore(int $id, int $scade): string {
    return 'v1.' . $id . '.' . $scade . '.' . crm_cookie_firma($id, $scade);
}

/** L'id nel cookie, se la firma regge e non è scaduto; 0 altrimenti. Non guarda il database. */
function crm_cookie_id(string $v): int {
    if (strlen($v) > 100 || !preg_match('/^v1\.(\d{1,9})\.(\d{10})\.([a-f0-9]{32})$/', $v, $m)) return 0;
    $id = (int)$m[1]; $scade = (int)$m[2];
    if ($id <= 0 || $scade < time() || $scade > time() + (CRM_COOKIE_GIORNI + 1) * 86400) return 0;
    return hash_equals(crm_cookie_firma($id, $scade), $m[3]) ? $id : 0;
}

function crm_cookie_opzioni(int $scade): array {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || str_starts_with(strtolower((string)(defined('MODULI_URL') ? MODULI_URL : '')), 'https://');
    return ['expires' => $scade, 'path' => (cms_base() !== '' ? cms_base() : '') . '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax'];
}

/** Toglie il cookie (se le intestazioni non sono già partite). */
function crm_cookie_togli(): void {
    if (headers_sent() || !isset($_COOKIE[CRM_COOKIE])) return;
    setcookie(CRM_COOKIE, '', crm_cookie_opzioni(time() - 3600));
    unset($_COOKIE[CRM_COOKIE]);
}

/** Il browser ha rifiutato i cookie dal banner del sito (cookie plume_rifiuta scritto da seo.php). */
function crm_ha_rifiutato(): bool {
    return ($_COOKIE['plume_rifiuta'] ?? '') === '1';
}

/** Il contatto si può riconoscere adesso? Iscritto (attivo), con il consenso al tracciamento. Una query. */
function crm_contatto_riconoscibile(int $id): bool {
    if ($id <= 0) return false;
    try {
        $st = db()->prepare('SELECT stato, tracciamento FROM ' . tbl('newsletter_iscritti') . ' WHERE id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
    } catch (Throwable $e) { return false; }
    return $r && $r['stato'] === 'attivo' && (int)$r['tracciamento'] === 1;
}

/** L'evento newsletter_clic_sito (api/nl.php, prima del rimando): manda il cookie, se si può. */
function crm_clic_sito(int $iscritto): void {
    if (!crm_riconosci_attivo() || crm_ha_rifiutato() || headers_sent()) return;
    if (!crm_contatto_riconoscibile($iscritto)) return;
    $scade = time() + CRM_COOKIE_GIORNI * 86400;
    setcookie(CRM_COOKIE, crm_cookie_valore($iscritto, $scade), crm_cookie_opzioni($scade));
}

/**
 * Il filtro statistiche_visitatore (a ogni pagina contata dalle Statistiche): l'id del contatto se il cookie è giusto e il
 * contatto si può ancora riconoscere; 0 altrimenti (e il cookie si toglie). Senza cookie nessuna query.
 */
function crm_visitatore(int $id): int {
    if ($id > 0 || !isset($_COOKIE[CRM_COOKIE]) || !is_string($_COOKIE[CRM_COOKIE])) return $id;
    if (crm_ha_rifiutato() || !crm_imp()['riconosci']) { crm_cookie_togli(); return 0; }
    $c = crm_cookie_id($_COOKIE[CRM_COOKIE]);
    if (!$c || !crm_contatto_riconoscibile($c)) { crm_cookie_togli(); return 0; }
    return $c;
}

// ------------------------------------------------------------
// Pagine importanti
// ------------------------------------------------------------

/**
 * Un indirizzo del sito come lo scrive l'amministratore ("/prezzi/", "prezzi", "https://sito.it/prezzi/?a=1"): solo il
 * percorso, con la barra davanti e dietro, senza query; '' se non è un percorso del sito.
 */
function crm_pagina_norma(string $u): string {
    $u = trim($u);
    if ($u === '' || strlen($u) > 300 || preg_match('/[\x00-\x1F\x7F<>"\'\\\\]/', $u)) return '';
    if (preg_match('~^https?://~i', $u)) {
        $h = strtolower((string)parse_url($u, PHP_URL_HOST));
        $mio = strtolower((string)parse_url((string)(defined('MODULI_URL') ? MODULI_URL : ''), PHP_URL_HOST));
        if ($h === '' || ($mio !== '' && $h !== $mio && preg_replace('/^www\./', '', $h) !== preg_replace('/^www\./', '', $mio))) return '';
        $u = (string)parse_url($u, PHP_URL_PATH);
        $b = cms_base();
        if ($b !== '' && str_starts_with($u, $b . '/')) $u = substr($u, strlen($b));
    }
    $u = (string)preg_replace('~[?#].*$~', '', $u);
    if (!preg_match('#^/?[\p{L}\p{N}/._~%-]*$#u', $u) || str_contains($u, '..')) return '';
    $u = '/' . trim($u, '/');
    return $u === '/' ? '/' : $u . '/';
}

/** L'id della pagina importante per questo percorso; 0 se non lo è. */
function crm_pagina_importante(string $percorso): int {
    $p = crm_pagina_norma($percorso);
    if ($p === '') return 0;
    foreach (crm_imp()['pagine'] as $x) if ($x['url'] === $p) return (int)$x['id'];
    return 0;
}

/** Salva l'elenco delle pagine importanti (una per riga, o un elenco). Ritorna [salvate, scartate]. */
function crm_pagine_salva($righe): array {
    $righe = is_array($righe) ? $righe : preg_split('/\r\n|\r|\n/', is_string($righe) ? $righe : '');
    $imp = crm_imp();
    $prima = [];
    foreach ($imp['pagine'] as $x) $prima[$x['url']] = $x['id'];
    $ultimo = max($imp['pagine_ultimo'], $prima ? max($prima) : 0);
    $nuove = []; $scartate = [];
    foreach ($righe as $r) {
        if (!is_string($r) || trim($r) === '') continue;
        $u = crm_pagina_norma($r);
        if ($u === '') { $scartate[] = mb_substr(trim($r), 0, 60); continue; }
        if (isset($nuove[$u])) continue;
        if (count($nuove) >= CRM_PAGINE_MAX) { $scartate[] = $u; continue; }
        $nuove[$u] = $prima[$u] ?? ++$ultimo; // una pagina che c'era tiene il suo numero (le automazioni lo usano)
    }
    $el = [];
    foreach ($nuove as $u => $id) $el[] = ['id' => $id, 'url' => $u];
    crm_imp_salva(['pagine' => $el, 'pagine_ultimo' => $ultimo]);
    return [count($el), $scartate];
}

/**
 * L'evento contatto_visita_pagina delle Statistiche (dopo la risposta al visitatore). Su una pagina importante: una nota
 * "visita" e un'attività per il commerciale, una sola volta per contatto e pagina in 24 ore; poi punteggio e innesco.
 */
function crm_visita_pagina(int $contatto, string $pagina, string $quando = ''): void {
    if ($contatto <= 0 || !crm_imp()['riconosci']) return;
    $pid = crm_pagina_importante($pagina);
    if (!$pid) return;
    crm_tabelle_ok();
    $url = crm_pagina_norma($pagina);
    // Una sola volta in 24 ore: si guarda e si scrive sotto un blocco per contatto (due pagine insieme non fanno due attività).
    $blocco = 'crm_visita_' . md5(DB_NAME . '|' . DB_PREFIX . '|' . $contatto);
    $preso = (int)db()->query('SELECT GET_LOCK(' . db()->quote($blocco) . ', 5)')->fetchColumn() === 1;
    try {
        $st = db()->prepare("SELECT COUNT(*) FROM " . tbl('crm_note') . " WHERE contatto_id = ? AND tipo = 'visita' AND testo = ? AND creato > DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        $st->execute([$contatto, 'Ha visitato la pagina importante ' . $url]);
        if ((int)$st->fetchColumn()) return;
        $GLOBALS['crm_sistema'] = true;
        try {
            $p = crm_persona_riga($contatto);
            crm_nota_scrivi(['contatto_id' => $contatto], 'visita', 'Ha visitato la pagina importante ' . $url);
            crm_compito_salva(0, ['tipo' => 'chiama', 'titolo' => 'Ha visitato ' . $url . ': sentilo adesso', 'contatto_id' => $contatto, 'azienda_id' => (int)($p['azienda_id'] ?? 0), 'commerciale_id' => (int)($p['commerciale_id'] ?? 0), 'scadenza' => date('Y-m-d'), 'ora' => date('H:i')], 'pagina importante ' . $url, true);
            crm_punteggio_ricalcola([$contatto]);
        } finally { $GLOBALS['crm_sistema'] = false; }
    } finally {
        if ($preso) db()->query('SELECT RELEASE_LOCK(' . db()->quote($blocco) . ')');
    }
    crm_innesco('crm_visita', $pid, $contatto);
}

/** Le visite alle pagine importanti delle ultime 24 ore dei contatti che l'utente vede (per Oggi). */
function crm_avvisi_pagine(int $quanti = 20): array {
    $st = db()->prepare('SELECT n.contatto_id, n.testo, n.creato, i.email, i.nome, i.cognome FROM ' . tbl('crm_note') . ' n JOIN ' . tbl('newsletter_iscritti') . ' i ON i.id = n.contatto_id LEFT JOIN ' . tbl('crm_persone') . " p ON p.contatto_id = n.contatto_id
        WHERE n.tipo = 'visita' AND n.creato > DATE_SUB(NOW(), INTERVAL 24 HOUR) AND " . crm_sql_miei('COALESCE(p.commerciale_id, 0)') . ' ORDER BY n.creato DESC LIMIT ' . max(1, min(100, $quanti)));
    $st->execute();
    return $st->fetchAll();
}

// ------------------------------------------------------------
// Sul sito adesso
// ------------------------------------------------------------

/** I contatti dell'utente sul sito negli ultimi 5 minuti: [contatto, nome, email, pagina, quando, dal, pagine]. */
function crm_sul_sito_adesso(): array {
    if (!crm_statistiche_accese()) return [];
    $a = cms_filtro('visite_adesso', null, CRM_ADESSO_MINUTI);
    if (!is_array($a) || !$a) return [];
    $ids = array_slice(array_map('intval', array_keys($a)), 0, 500);
    $st = db()->prepare('SELECT i.id, i.email, i.nome, i.cognome, COALESCE(p.commerciale_id, 0) AS commerciale_id FROM ' . tbl('newsletter_iscritti') . ' i LEFT JOIN ' . tbl('crm_persone') . ' p ON p.contatto_id = i.id WHERE i.id IN (' . implode(',', $ids) . ') AND ' . crm_sql_miei('COALESCE(p.commerciale_id, 0)'));
    $st->execute();
    $out = [];
    foreach ($st->fetchAll() as $r) $out[] = $r + $a[(int)$r['id']];
    usort($out, fn($x, $y) => strcmp((string)$y['quando'], (string)$x['quando']));
    return $out;
}

/** "da 3 minuti", "adesso". */
function crm_da_quanto(string $quando): string {
    $s = max(0, time() - strtotime($quando));
    if ($s < 60) return 'adesso';
    $m = intdiv($s, 60);
    return 'da ' . $m . ' minut' . ($m === 1 ? 'o' : 'i');
}

/** Il riquadro "Sul sito adesso" di Oggi (anche la risposta del fetch che lo aggiorna). */
function crm_riquadro_adesso(): string {
    $h = '<h3>Sul sito adesso</h3>';
    // 2.69.0: senza «Vendite» l'anteprima spenta con "Sblocca" (includes/limiti.php del nucleo).
    if (!crm_sbloccato('vendite')) return $h . limiti_sblocca('vendite', ['dentro' => true, 'id' => 'crm-adesso-chiuso', 'titolo' => 'Chi dei tuoi contatti è sul sito adesso',
        'testo' => 'Quando un contatto clicca una tua email e legge il sito, qui vedi chi è e quali pagine guarda, per chiamarlo al momento giusto.']);
    if (!crm_statistiche_accese()) {
        $h .= '<p class="crm-vuoto">Per vedere chi dei tuoi contatti è sul sito serve l\'addon <b>Statistiche delle visite</b>, che adesso è spento.'
            . (crm_admin() ? ' Accendilo da <a href="' . h('addon-pagina.php?a=crm&p=impostazioni') . '#crm-sito">Impostazioni del CRM</a>.' : ' Chiedi all\'amministratore di accenderlo.') . '</p>';
        return $h;
    }
    if (!crm_imp()['riconosci']) {
        $h .= '<p class="crm-vuoto">"Chi è sul sito adesso" è spento.' . (crm_admin() ? ' Si accende in <a href="' . h('addon-pagina.php?a=crm&p=impostazioni') . '#crm-sito">Impostazioni del CRM</a>, dopo aver aggiornato l\'informativa privacy.' : ' Lo accende l\'amministratore.') . '</p>';
        return $h;
    }
    $chi = crm_sul_sito_adesso();
    $avvisi = crm_avvisi_pagine(10);
    $h .= '<p class="hint">I tuoi contatti che hanno cliccato un\'email della newsletter e sono sul sito negli ultimi ' . CRM_ADESSO_MINUTI . ' minuti. Si aggiorna da solo.</p>';
    if (!$chi) $h .= '<p class="crm-vuoto" id="crm-adesso-vuoto">Nessuno dei tuoi contatti è sul sito in questo momento.</p>';
    else {
        $h .= '<ul class="crm-lista-semplice crm-adesso-lista">';
        foreach ($chi as $c) {
            $imp = crm_pagina_importante((string)$c['pagina']) ? ' <span class="crm-nuova">pagina importante</span>' : '';
            $h .= '<li data-contatto="' . (int)$c['id'] . '"><a href="' . h(crm_url_adesso('contatti', ['id' => (int)$c['id']])) . '#crm-visite"><b>' . h(crm_nome_persona_adesso($c)) . '</b></a> sta guardando <code>' . h((string)$c['pagina']) . '</code>' . $imp
                . ' <span class="crm-muto">' . h(crm_da_quanto((string)$c['quando'])) . ($c['pagine'] > 1 ? ', ' . (int)$c['pagine'] . ' pagine in questa visita' : '') . '</span></li>';
        }
        $h .= '</ul>';
    }
    if ($avvisi) {
        $h .= '<h4 class="crm-sotto">Pagine importanti, ultime 24 ore</h4><ul class="crm-lista-semplice">';
        foreach ($avvisi as $v) $h .= '<li><a href="' . h(crm_url_adesso('contatti', ['id' => (int)$v['contatto_id']])) . '">' . h(crm_nome_persona_adesso($v)) . '</a>: ' . h(crm_vedi((string)$v['testo'])) . ' <span class="crm-muto">' . h(date('d/m H:i', strtotime((string)$v['creato']))) . '</span></li>';
        $h .= '</ul>';
    }
    return $h;
}

function crm_url_adesso(string $p, array $q = []): string { return 'addon-pagina.php?a=crm&p=' . $p . ($q ? '&' . http_build_query($q) : ''); }
function crm_nome_persona_adesso(array $r): string { $n = trim(crm_vedi(($r['nome'] ?? '') . ' ' . ($r['cognome'] ?? ''))); return $n !== '' ? $n : (string)($r['email'] ?? ''); }

/** Il paragrafo per l'informativa (filtro statistiche_privacy_extra), solo con la funzione accesa. */
function crm_privacy_extra(array $p): array {
    if (!crm_imp()['riconosci']) return $p;
    $p[] = "Riconoscimento dei contatti della newsletter. Se sei iscritto alla nostra newsletter, hai dato il consenso al tracciamento e clicchi un link di una nostra email che porta a questo sito, il sito salva nel tuo browser un cookie tecnico di prima parte (\"" . CRM_COOKIE . "\", " . CRM_COOKIE_GIORNI . " giorni) con un codice firmato che non contiene il tuo indirizzo email. Finché c'è, le pagine che visiti su questo sito si collegano al tuo contatto, per sapere che cosa ti interessa e risponderti meglio. Nessun dato va a terzi. Puoi smettere quando vuoi: togli il consenso al tracciamento dal centro preferenze della newsletter, disiscriviti, rifiuta i cookie dal banner del sito o cancella il cookie dal browser.";
    return $p;
}
