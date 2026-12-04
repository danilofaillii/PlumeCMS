<?php
/**
 * plumeCMS 2.66.0 - il controllo settimanale (proposta 25 del controllo SEO, manuale tecnico 67.2).
 *
 * Una volta a settimana (dal giro quotidiano, includes/giro.php) il sito controlla da solo quello che di solito si scopre tardi:
 * pagine diventate noindex, pagine uscite dalla sitemap, 404 con link che ci portano, catene di redirect, robot dei motori
 * bloccati, errori nei dati per Google, clic da Google in calo, certificato HTTPS in scadenza. Il risultato sta nella tabella
 * seo_audit (ultimi 52 controlli), nella pagina SEO e AEO > Controllo settimanale, nel riquadro della dashboard "Il tuo sito
 * questa settimana" (le tre cose da fare) e, se acceso (spento di partenza), in un'email una volta a settimana.
 * Hubble riceve solo il conteggio per voce (hubble_rapporto_dati(), chiave audit): niente indirizzi né testi.
 */

require_once __DIR__ . '/seo.php';

const SEO_AUDIT_OGNI = 7 * 86400;
// Le voci, nell'ordine di gravità. Gli stessi id li conosce la console di Hubble (HC_AUDIT_VOCI in addon/hubble/includes/console.php).
const SEO_AUDIT_VOCI = [
    'robot_bloccati' => 'Robot dei motori bloccati',
    'noindex_nuovo' => 'Pagine diventate invisibili a Google (noindex)',
    'certificato' => 'Certificato HTTPS',
    'fuori_sitemap' => 'Pagine uscite dalla sitemap',
    'link_rotti' => 'Link interni verso pagine che non ci sono (404)',
    'clic_calo' => 'Clic da Google in calo',
    'jsonld_errori' => 'Errori nei dati per Google',
    'redirect_catene' => 'Catene di redirect',
];

function seo_audit_tabelle(): array {
    return ['seo_audit' => 'CREATE TABLE ' . tbl('seo_audit') . ' (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        quando DATETIME NOT NULL,
        da VARCHAR(20) NOT NULL DEFAULT \'\',
        voci MEDIUMTEXT NULL,
        istantanea MEDIUMTEXT NULL,
        email TINYINT(1) NOT NULL DEFAULT 0,
        KEY quando (quando)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'];
}

function seo_audit_installa(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    $impronta = md5(serialize([array_keys(seo_audit_tabelle()), 1, DB_NAME, DB_PREFIX]));
    if (get_setting('seo_audit_impronta', '') === $impronta) return;
    foreach (seo_audit_tabelle() as $nome => $sql) {
        if (!db()->query('SHOW TABLES LIKE ' . db()->quote(DB_PREFIX . $nome))->fetchColumn()) db()->exec($sql);
    }
    save_setting('seo_audit_impronta', $impronta);
}

/** I file che servono per leggere il sito come lo vedono i visitatori (anche dal cron). */
function seo_audit_carica(): void {
    $base = dirname(__DIR__);
    foreach (['/includes/sito-seo.php', '/sito/viste.php', '/sito/extra.php', '/includes/moduli.php', '/includes/seo-contenuti.php', '/includes/seo-link-salute.php', '/includes/seo-motori.php'] as $f) {
        if (is_file($base . $f)) require_once $base . $f;
    }
}

/** L'ultimo controllo: ['id','quando','da','voci' => [...], 'email'] o null. */
function seo_audit_ultimo(): ?array {
    try {
        seo_audit_installa();
        $r = db()->query('SELECT * FROM ' . tbl('seo_audit') . ' ORDER BY id DESC LIMIT 1')->fetch();
    } catch (Throwable $e) { return null; }
    if (!$r) return null;
    $r['voci'] = json_decode((string)$r['voci'], true) ?: [];
    $r['istantanea'] = json_decode((string)$r['istantanea'], true) ?: [];
    return $r;
}

/** Gli ultimi controlli per lo storico: [['id','quando','da','ko','att']]. */
function seo_audit_storico(int $n = 12): array {
    try {
        seo_audit_installa();
        $out = [];
        foreach (db()->query('SELECT id, quando, da, voci FROM ' . tbl('seo_audit') . ' ORDER BY id DESC LIMIT ' . max(1, min(52, $n)))->fetchAll() as $r) {
            $v = json_decode((string)$r['voci'], true) ?: [];
            $out[] = ['id' => (int)$r['id'], 'quando' => (string)$r['quando'], 'da' => (string)$r['da'],
                'ko' => count(array_filter($v, fn($x) => ($x['liv'] ?? '') === 'ko')), 'att' => count(array_filter($v, fn($x) => ($x['liv'] ?? '') === 'att'))];
        }
        return $out;
    } catch (Throwable $e) { return []; }
}

/** Le tre cose da fare dell'ultimo controllo (prima i problemi gravi). */
function seo_audit_da_fare(?array $u = null, int $n = 3): array {
    $u = $u ?? seo_audit_ultimo();
    if (!$u) return [];
    $voci = array_values(array_filter($u['voci'], fn($x) => in_array($x['liv'] ?? '', ['ko', 'att'], true)));
    usort($voci, fn($a, $b) => (($a['liv'] === 'ko') ? 0 : 1) <=> (($b['liv'] === 'ko') ? 0 : 1));
    return array_slice($voci, 0, $n);
}

/** Si può controllare adesso a mano? Al massimo 6 ogni 10 minuti. Con $segna conta questo. */
function seo_audit_permesso(bool $segna = false): bool {
    $t = array_values(array_filter((array)json_decode((string)get_setting('seo_audit_volte', '[]'), true), fn($x) => is_int($x) && $x > time() - 600));
    if (count($t) >= 6) return false;
    if ($segna) { $t[] = time(); save_setting('seo_audit_volte', json_encode($t)); }
    return true;
}

/** L'istantanea di oggi: robots effettivo dei contenuti pubblicati e indirizzi della sitemap. */
function seo_audit_istantanea(): array {
    $rob = []; $titoli = [];
    foreach (sito_contenuti_elenco('elenco') as $c) {
        if (!empty($c['rediretto']) || !in_array($c['tipo'] ?? '', ['post', 'page'], true)) continue;
        $rob[(string)$c['percorso']] = seo_robots_effettivo($c) === 'index' ? 'i' : 'n';
        $titoli[(string)$c['percorso']] = mb_substr((string)$c['titolo'], 0, 120);
    }
    $sm = [];
    foreach (seo_sitemap_voci() as $v) {
        $p = (string)parse_url((string)$v['loc'], PHP_URL_PATH);
        $base = rtrim((string)parse_url(SITO_URL, PHP_URL_PATH), '/');
        if ($base !== '' && str_starts_with($p, $base)) $p = substr($p, strlen($base));
        $sm[] = $p === '' ? '/' : $p;
    }
    return ['robots' => $rob, 'sitemap' => array_values(array_unique($sm)), 'titoli' => $titoli];
}

/** I giorni alla scadenza del certificato del sito: int, oppure null se non si può controllare (http, rete, indirizzo interno). */
function seo_audit_certificato(): ?int {
    if (defined('CMS_AUDIT_CERT_GIORNI') && is_int(CMS_AUDIT_CERT_GIORNI)) return CMS_AUDIT_CERT_GIORNI; // solo per le prove
    $p = parse_url((string)SITO_URL);
    if (strtolower((string)($p['scheme'] ?? '')) !== 'https' || empty($p['host'])) return null;
    $host = strtolower((string)$p['host']);
    require_once __DIR__ . '/sicurezza-html.php';
    $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (@gethostbynamel($host) ?: []);
    if (!$ips) return null;
    foreach ($ips as $ip) if (sicurezza_ip_privato($ip)) return null; // mai verso indirizzi interni
    $ctx = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => false, 'verify_peer_name' => false, 'SNI_enabled' => true, 'peer_name' => $host]]);
    $s = @stream_socket_client('ssl://' . $ips[0] . ':' . (int)($p['port'] ?? 443), $en, $es, 6, STREAM_CLIENT_CONNECT, $ctx);
    if (!$s) return null;
    $par = stream_context_get_params($s);
    fclose($s);
    $cert = $par['options']['ssl']['peer_certificate'] ?? null;
    $info = $cert ? openssl_x509_parse($cert) : null;
    if (!is_array($info) || empty($info['validTo_time_t'])) return null;
    return (int)floor(((int)$info['validTo_time_t'] - time()) / 86400);
}

/** Gli errori di forma del JSON-LD di una pagina: nodi senza @type, riferimenti senza nodo, campi che Google vuole. */
function seo_audit_jsonld_errori(array $g): array {
    $err = [];
    $nodi = (array)($g['@graph'] ?? []);
    $ids = array_filter(array_map(fn($n) => is_array($n) ? ($n['@id'] ?? null) : null, $nodi));
    foreach ($nodi as $n) {
        if (!is_array($n)) continue;
        $tipo = is_array($n['@type'] ?? null) ? implode(',', $n['@type']) : (string)($n['@type'] ?? '');
        if ($tipo === '') { $err[] = 'un nodo senza @type'; continue; }
        array_walk_recursive($n, function ($v, $k) use ($ids, &$err, $tipo) { if ($k === '@id' && is_string($v) && !in_array($v, $ids, true) && !str_contains($v, '#pagina') && !str_contains($v, '#logo') && !str_contains($v, '#')) $err[] = "$tipo cita $v che non c'è"; });
        if (str_contains($tipo, 'Product') && empty($n['offers']) && empty($n['review']) && empty($n['aggregateRating'])) $err[] = 'un Prodotto senza prezzo, recensioni o voto';
        if (str_contains($tipo, 'Event') && (empty($n['startDate']) || empty($n['location']))) $err[] = 'un Evento senza data o luogo';
        if ($tipo === 'Review' && empty($n['reviewRating'])) $err[] = 'una Recensione senza voto';
        if (str_contains($tipo, 'Course') && (empty($n['name']) || empty($n['description']))) $err[] = 'un Corso senza nome o descrizione';
    }
    return array_values(array_unique($err));
}

/**
 * Il controllo. $da: cron, visita, pannello. Salva la riga e ritorna le voci. Ogni voce: ['id','liv' (ok|att|ko|no),'n',
 * 'titolo','testo','cosa','link','elenco' => [[testo, link]]]. 'no' = non controllabile adesso (detto in parole).
 */
function seo_audit_esegui(string $da = 'pannello'): array {
    seo_audit_installa();
    seo_audit_carica();
    $prima = seo_audit_ultimo();
    $ora = seo_audit_istantanea();
    $voci = [];
    $voce = function (string $id, string $liv, int $n, string $testo, string $cosa = '', string $link = '', array $elenco = []) use (&$voci) {
        $voci[] = ['id' => $id, 'liv' => $liv, 'n' => $n, 'titolo' => SEO_AUDIT_VOCI[$id], 'testo' => $testo, 'cosa' => $cosa, 'link' => $link, 'elenco' => array_slice($elenco, 0, 10)];
    };
    $pr = $prima['istantanea'] ?? [];
    // robot bloccati: il controllo della 2.61.0, rifatto se l'ultimo ha più di 6 giorni
    try {
        $mo = function_exists('seo_motori_ultimo') ? seo_motori_ultimo() : null;
        if (function_exists('seo_motori_controlla') && (!$mo || strtotime((string)$mo['quando']) < time() - 6 * 86400) && seo_motori_permesso(true)) $mo = seo_motori_controlla();
        if (!$mo) $voce('robot_bloccati', 'no', 0, 'Non ancora controllato.', '', 'seo.php?scheda=motori#leggono');
        elseif ($mo['errore'] !== '') $voce('robot_bloccati', 'no', 0, (string)$mo['errore'], '', 'seo.php?scheda=motori#leggono');
        else {
            $ko = array_values(array_filter($mo['voci'], fn($x) => $x['esito'] === 'ko' && $x['robot'] !== 'Browser'));
            $voce('robot_bloccati', $ko ? 'ko' : 'ok', count($ko), $ko ? (count($ko) === 1 ? 'Un controllo dice' : count($ko) . ' controlli dicono') . ' che i motori non riescono a leggere il sito.' : 'I robot dei motori leggono il sito.',
                $ko ? 'Apri "I motori riescono a leggere il sito?" e segui il consiglio: di solito è la protezione dai robot dell\'hosting.' : '', 'seo.php?scheda=motori#leggono',
                array_map(fn($x) => [$x['cosa'] . ', ' . $x['robot'] . ': ' . $x['testo'], ''], $ko));
        }
    } catch (Throwable $e) { $voce('robot_bloccati', 'no', 0, 'Controllo non riuscito.'); }
    // noindex nuovi (rispetto al controllo prima)
    $nuoviNo = [];
    foreach ($ora['robots'] as $p => $r) if ($r === 'n' && (($pr['robots'][$p] ?? '') === 'i')) $nuoviNo[] = [($ora['titoli'][$p] ?? $p) . ' (' . $p . ')', ''];
    $voce('noindex_nuovo', $nuoviNo ? 'ko' : 'ok', count($nuoviNo), !$pr ? 'Primo controllo: da adesso il sito si accorge se una pagina diventa invisibile a Google.' : ($nuoviNo ? (count($nuoviNo) === 1 ? 'Una pagina era visibile a Google e ora è nascosta' : count($nuoviNo) . ' pagine erano visibili a Google e ora sono nascoste') . ' (noindex).' : 'Nessuna pagina è diventata invisibile a Google.'),
        $nuoviNo ? 'Se non l\'hai voluto tu, apri la pagina, riquadro SEO, Indicizzazione: "Automatica". Guarda anche SEO e AEO, Globale SEO, Indicizzazione.' : '', 'seo.php?scheda=globale', $nuoviNo);
    // certificato
    try {
        $gc = seo_audit_certificato();
        if ($gc === null) $voce('certificato', 'no', 0, 'Non controllabile da qui (sito in http, o il server non raggiunge il proprio indirizzo).');
        else $voce('certificato', $gc < 7 ? 'ko' : ($gc < 21 ? 'att' : 'ok'), max(0, $gc), $gc < 0 ? 'Il certificato HTTPS è scaduto: i visitatori vedono un avviso di pericolo.' : 'Il certificato HTTPS scade fra ' . $gc . ' giorni.',
            $gc < 21 ? 'Di solito l\'hosting lo rinnova da solo: in cPanel cerca SSL/TLS Status (o AutoSSL) e premi Run AutoSSL. Se non cambia, scrivi al supporto dell\'hosting.' : '');
    } catch (Throwable $e) { $voce('certificato', 'no', 0, 'Controllo non riuscito.'); }
    // pagine uscite dalla sitemap
    $usciti = $pr ? array_values(array_diff((array)($pr['sitemap'] ?? []), $ora['sitemap'])) : [];
    $voce('fuori_sitemap', $usciti ? 'att' : 'ok', count($usciti), $usciti ? (count($usciti) === 1 ? 'Un indirizzo era nella sitemap e ora non c\'è più.' : count($usciti) . ' indirizzi erano nella sitemap e ora non ci sono più.') : 'Nessuna pagina è uscita dalla sitemap.',
        $usciti ? 'Va bene se le hai tolte o nascoste tu. Se no: controlla che siano pubblicate e visibili a Google.' : '', 'seo.php?scheda=globale', array_map(fn($p) => [$p, ''], $usciti));
    // link interni rotti (salute dei link) e 404 nuove con un link da una pagina del sito
    try {
        $sl = function_exists('sl_analisi') ? sl_analisi() : ['rotti' => []];
        $el = array_map(fn($x) => ['«' . $x['titolo'] . '» punta a ' . $x['link'], ''], $sl['rotti']);
        $dopo = $prima ? (string)$prima['quando'] : date('Y-m-d H:i:s', time() - SEO_AUDIT_OGNI);
        $host = (string)parse_url((string)SITO_URL, PHP_URL_HOST);
        $q = db()->prepare('SELECT percorso, referer, conteggio FROM ' . tbl('seo_404') . ' WHERE primo >= ? ORDER BY conteggio DESC LIMIT 50');
        seo_installa();
        $q->execute([$dopo]);
        foreach ($q->fetchAll() as $r) if ($host !== '' && (string)parse_url((string)$r['referer'], PHP_URL_HOST) === $host) $el[] = [$r['percorso'] . ' (link da ' . (string)parse_url((string)$r['referer'], PHP_URL_PATH) . ', ' . (int)$r['conteggio'] . ' visite)', ''];
        $voce('link_rotti', $el ? 'att' : 'ok', count($el), $el ? (count($el) === 1 ? 'Un link porta a una pagina che non c\'è.' : count($el) . ' link portano a pagine che non ci sono.') : 'Nessun link interno verso pagine che non ci sono.',
            $el ? 'Correggi i link nella pagina, oppure crea un redirect dalla pagina mancante a quella giusta (SEO e AEO, Redirect e 404).' : '', 'seo-link.php', $el);
    } catch (Throwable $e) { $voce('link_rotti', 'no', 0, 'Controllo non riuscito.'); }
    // clic da Google: 7 giorni a confronto con i 7 prima (solo con Search Console)
    try {
        if (!seo_google_sa()) $voce('clic_calo', 'no', 0, 'Serve Search Console collegata (SEO e AEO, Motori di ricerca, riquadro Google).', '', 'seo.php?scheda=motori');
        else {
            require_once __DIR__ . '/seo-gsc.php';
            $cf = seo_gsc_confronto(7);
            if (isset($cf['errore'])) $voce('clic_calo', 'no', 0, 'Search Console non ha risposto: ' . $cf['errore'], '', 'seo.php?scheda=prestazioni');
            else {
                $p = (int)$cf['totali']['clic_prima']; $d = (int)$cf['totali']['clic'];
                $calo = $p >= 20 ? (int)round((1 - $d / max(1, $p)) * 100) : 0;
                $voce('clic_calo', $calo >= 30 ? 'att' : 'ok', max(0, $calo), $p < 20 ? 'Ancora pochi clic per un confronto (' . $d . ' questa settimana).' : 'Clic da Google: ' . $d . ' questa settimana, ' . $p . ' quella prima (' . seo_gsc_delta($p, $d) . ').',
                    $calo >= 30 ? 'Guarda le opportunità in SEO e AEO, Prestazioni: dicono quali pagine perdono clic e cosa sistemare.' : '', 'seo.php?scheda=prestazioni&periodo=7#opportunita');
            }
        }
    } catch (Throwable $e) { $voce('clic_calo', 'no', 0, 'Controllo non riuscito.'); }
    // dati per Google: le prime 40 pagine della sitemap
    try {
        $el = []; $viste = 0;
        foreach (array_slice($ora['sitemap'], 0, 40) as $p) {
            $g = seo_jsonld_di($p);
            if (isset($g['errore'])) continue;
            $viste++;
            foreach (seo_audit_jsonld_errori($g) as $e) $el[] = [$p . ': ' . $e, ''];
        }
        $voce('jsonld_errori', $el ? 'att' : 'ok', count($el), $el ? (count($el) === 1 ? 'Un errore' : count($el) . ' errori') . ' nei dati per Google (su ' . $viste . ' pagine controllate).' : 'Dati per Google a posto (' . $viste . ' pagine controllate).',
            $el ? 'Apri la pagina e controlla i dati che mancano (prezzo, data, luogo, voto); in SEO e AEO, Panoramica, il pulsante Dati per Google mostra il codice.' : '', 'seo.php?scheda=schema', $el);
    } catch (Throwable $e) { $voce('jsonld_errori', 'no', 0, 'Controllo non riuscito.'); }
    // catene di redirect
    try {
        $an = seo_redirect_analisi(seo_redirect_elenco());
        $el = [];
        foreach ($an as $a) if ($a['anello'] || count($a['catena']) > 2) $el[] = [implode(' > ', array_slice($a['catena'], 0, 6)) . ($a['anello'] ? ' (anello)' : ''), ''];
        $voce('redirect_catene', $el ? 'att' : 'ok', count($el), $el ? (count($el) === 1 ? 'Un redirect passa' : count($el) . ' redirect passano') . ' per più di un salto.' : 'Nessuna catena di redirect.',
            $el ? 'In SEO e AEO, Redirect e 404, il pulsante "Accorcia le catene" le sistema in un colpo.' : '', 'seo.php?scheda=redirect', $el);
    } catch (Throwable $e) { $voce('redirect_catene', 'no', 0, 'Controllo non riuscito.'); }
    // ordine fisso, quello di SEO_AUDIT_VOCI
    $ordine = array_flip(array_keys(SEO_AUDIT_VOCI));
    usort($voci, fn($a, $b) => $ordine[$a['id']] <=> $ordine[$b['id']]);
    db()->prepare('INSERT INTO ' . tbl('seo_audit') . ' (quando, da, voci, istantanea) VALUES (NOW(), ?, ?, ?)')
        ->execute([mb_substr($da, 0, 20), json_encode($voci, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), json_encode($ora, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    $id = (int)db()->lastInsertId();
    try { db()->exec('DELETE FROM ' . tbl('seo_audit') . ' WHERE id NOT IN (SELECT id FROM (SELECT id FROM ' . tbl('seo_audit') . ' ORDER BY id DESC LIMIT 52) x)'); } catch (Throwable $e) {}
    save_setting('seo_audit_ultimo_quando', (string)time());
    if ((int)(seo_cfg()['audit']['email'] ?? 0) === 1) seo_audit_email($id, $voci);
    return $voci;
}

/** L'email "Il tuo sito questa settimana": una a settimana al massimo, all'indirizzo degli avvisi, con la posta del sito. */
function seo_audit_email(int $id, array $voci): bool {
    $a = function_exists('posta_notifica_email') ? posta_notifica_email() : '';
    if ($a === '' || !function_exists('posta_invia')) return false;
    if ((int)get_setting('seo_audit_email_quando', '0') > time() - 6 * 86400) return false;
    $sito = function_exists('cms_impostazione') ? (string)cms_impostazione('sito_nome', CMS_NOME) : CMS_NOME;
    $righe = ['Ciao, questo è il controllo settimanale di ' . $sito . ' (' . SITO_URL . ').', ''];
    $fare = seo_audit_da_fare(['voci' => $voci], 3);
    if (!$fare) $righe[] = 'Tutto a posto: niente da fare questa settimana.';
    else {
        $righe[] = 'Le cose da fare:';
        foreach ($fare as $i => $v) { $righe[] = ($i + 1) . '. ' . $v['titolo'] . ': ' . $v['testo']; if ($v['cosa'] !== '') $righe[] = '   ' . $v['cosa']; }
    }
    $righe[] = '';
    $righe[] = 'Il controllo completo: ' . (function_exists('giro_url_pannello') ? giro_url_pannello() : rtrim(SITO_URL, '/') . '/admin/') . 'seo-audit.php';
    $righe[] = 'Per non ricevere più questa email: SEO e AEO, Controllo settimanale, togli la spunta "Mandami l\'email".';
    $ok = false;
    if (!function_exists('marchio_email_piede') && is_file(__DIR__ . '/marchio.php')) require_once __DIR__ . '/marchio.php'; // 2.70.0: il White label
    try { $ok = (bool)posta_invia($a, 'Il tuo sito questa settimana: ' . ($fare ? count($fare) . ' cose da fare' : 'tutto a posto'), implode("\n", $righe) . (function_exists('marchio_email_piede') ? marchio_email_piede() : ''), function_exists('marchio_email_intestazioni') ? marchio_email_intestazioni() : '', 'seo_audit'); } catch (Throwable $e) { error_log('seo_audit_email: ' . $e->getMessage()); }
    if ($ok) {
        save_setting('seo_audit_email_quando', (string)time());
        try { db()->prepare('UPDATE ' . tbl('seo_audit') . ' SET email = 1 WHERE id = ?')->execute([$id]); } catch (Throwable $e) {}
    }
    return $ok;
}

/**
 * Il passo del giro quotidiano (includes/giro.php): lo storico di Search Console ogni giorno, il controllo quando sono passati
 * 7 giorni dall'ultimo. Ritorna le righe per il registro.
 */
function seo_audit_giro(string $da): array {
    $righe = [];
    try {
        require_once __DIR__ . '/seo-gsc.php';
        $n = seo_gsc_storico_aggiorna();
        if ($n >= 0) $righe[] = 'storico di Search Console, ' . $n . ' righe';
    } catch (Throwable $e) { $righe[] = 'storico di Search Console: errore, ' . $e->getMessage(); }
    if ((int)get_setting('seo_audit_ultimo_quando', '0') <= time() - SEO_AUDIT_OGNI + 3600) {
        try {
            $v = seo_audit_esegui($da);
            $righe[] = 'controllo settimanale fatto, ' . count(array_filter($v, fn($x) => $x['liv'] === 'ko')) . ' problemi e ' . count(array_filter($v, fn($x) => $x['liv'] === 'att')) . ' cose da guardare';
        } catch (Throwable $e) { $righe[] = 'controllo settimanale: errore, ' . $e->getMessage(); }
    }
    return $righe;
}

/** Per Hubble: solo quando e il conteggio per voce (id conosciuti, livello, numero). Niente indirizzi né testi. */
function seo_audit_hubble(): ?array {
    $u = seo_audit_ultimo();
    if (!$u) return null;
    $voci = [];
    foreach ($u['voci'] as $v) if (isset(SEO_AUDIT_VOCI[$v['id'] ?? '']) && in_array($v['liv'] ?? '', ['ok', 'att', 'ko', 'no'], true)) $voci[] = ['id' => $v['id'], 'liv' => $v['liv'], 'n' => max(0, min(100000, (int)$v['n']))];
    return ['quando' => strtotime((string)$u['quando']) ?: 0, 'voci' => $voci];
}
