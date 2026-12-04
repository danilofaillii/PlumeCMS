<?php
// Comandi da riga di comando per prova-seo-266.js e per il gruppo 82 degli attacchi (prove/attacchi-seo-266.js). Stampa JSON.
// uso: php prove/seo266-cli.php <cartella CMS> <comando> [argomenti]
//   define <NOME> <valore|->      scrive (o con - toglie) define('NOME', valore) in includes/config.local.php (numeri senza apici)
//   sa | sa-togli                 un service account finto (chiave RSA nuova) salvato come dal pannello, proprietà = SITO_URL/
//   addon <nome> <1|0>            accende o spegne un addon
//   sede <tel> <email> <via> <cap> <citta> [link recensione]   una sola sede, principale
//   sedi-togli                    nessuna sede
//   pagina <slug> <titolo> <widget json>   una pagina dell'editor con un widget per sezione [[tipo, imp]]
//   prodotto <nome> [marca] [gtin] un prodotto pubblicato della Vetrina; stampa id e slug
//   recensione <oggetto> <stelle> <nome> <testo>   una recensione approvata legata a "prodotto:ID" o "corso:ID"
//   corso <slug> <titolo>         un corso pubblicato
//   evento <slug> <titolo> <prezzo> <posti> [occupati] [inizio_prima: giorni prima dell'inizio]   un evento pubblicato fra 10 giorni
//   json-imp <chiave> <json>      unisce il json all'impostazione JSON (evi_impostazioni, rec_impostazioni, vetrina_impostazioni)
//   impostazione <chiave> [v]     legge (o scrive) un'impostazione
//   seo <gruppo> <json> | cfg <gruppo>
//   audit [da] | giro | audit-ultimo | audit-email-quando
//   hubble                        il campo audit del rapporto a Hubble
//   hc-pulisci <file api.php della console> <json>   hc_audit_pulisci della console su quel valore
//   storico | mesi | opportunita [giorni] | confronto [giorni] | contenuto <percorso>
//   nap                           seo_nap_controlla in breve
//   pulisci                       toglie quello che la prova ha messo
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = $argv[1];
$cmd = $argv[2] ?? '';
if ($cmd === 'define') {
    $f = $dir . '/includes/config.local.php';
    $c = (string)file_get_contents($f);
    $nome = preg_replace('/[^A-Z0-9_]/', '', $argv[3]);
    $c = (string)preg_replace("/\ndefine\('" . $nome . "',[^\n]*\);[^\n]*/", '', $c);
    if (($argv[4] ?? '-') !== '-') {
        $v = ctype_digit($argv[4]) ? $argv[4] : var_export($argv[4], true);
        $c = rtrim($c) . "\ndefine('" . $nome . "', " . $v . "); // prova 2.66.0\n";
    }
    file_put_contents($f, $c);
    if (function_exists('opcache_invalidate')) @opcache_invalidate($f, true);
    echo json_encode(['ok' => true]), "\n"; exit;
}
require $dir . '/includes/config.php';
require_once $dir . '/includes/sito-seo.php';
require_once $dir . '/includes/contenuti.php';
require_once $dir . '/includes/editor-controlli.php';
require_once $dir . '/includes/editor.php';
require_once $dir . '/includes/seo.php';
require_once $dir . '/includes/menu-nav.php';
require_once $dir . '/sito/viste.php';
require_once $dir . '/includes/addon.php';
if (is_file($dir . '/includes/pagine-pronte.php')) require_once $dir . '/includes/pagine-pronte.php';
if (is_file($dir . '/includes/seo-gsc.php')) require_once $dir . '/includes/seo-gsc.php';
if (is_file($dir . '/includes/seo-audit.php')) require_once $dir . '/includes/seo-audit.php';
if (is_file($dir . '/includes/seo-nap.php')) require_once $dir . '/includes/seo-nap.php';
if (is_file($dir . '/includes/seo-bing.php')) require_once $dir . '/includes/seo-bing.php';
editor_carica_widget_esterni();
$esci = function ($x) { echo json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; exit; };
$svuota = function () { if (function_exists('pp_svuota')) pp_svuota('prova 266'); };
$addon = function (string $n, string $f) use ($dir) { $p = $dir . '/addon/' . $n . '/includes/' . $f; if (is_file($p)) require_once $p; };
switch ($cmd) {
    case 'sa':
        $k = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($k, $pem);
        $email = seo_google_sa_salva(json_encode(['type' => 'service_account', 'client_email' => 'prova-266@progetto-finto.iam.gserviceaccount.com', 'private_key' => $pem, 'project_id' => 'progetto-finto']));
        seo_salva('google', ['proprieta' => SITO_URL . '/']);
        if (function_exists('seo_gsc_svuota_cache')) seo_gsc_svuota_cache();
        $esci(['email' => $email, 'proprieta' => SITO_URL . '/']);
    case 'sa-togli':
        seo_google_sa_togli();
        if (function_exists('seo_gsc_svuota_cache')) seo_gsc_svuota_cache();
        $esci(['ok' => true]);
    case 'addon':
        addon_attiva($argv[3], $argv[4] === '1');
        $svuota();
        $esci(['attivi' => cms_addon_attivi()]);
    case 'sede':
        require_once $dir . '/includes/sedi.php';
        sedi_salva_elenco([]);
        sedi_tutte(true);
        $s = sedi_salva(['nome' => 'Sede di prova', 'tipo' => 'negozio', 'telefono' => $argv[3], 'email' => $argv[4], 'via' => $argv[5], 'cap' => $argv[6], 'citta' => $argv[7],
            'google_recensione' => $argv[8] ?? '', 'prezzo' => '', 'principale' => true]);
        $svuota();
        $esci(['id' => $s['id']]);
    case 'sedi-togli':
        require_once $dir . '/includes/sedi.php';
        sedi_salva_elenco([]);
        $svuota();
        $esci(['ok' => true]);
    case 'pagina':
        $slug = $argv[3];
        db()->prepare('DELETE FROM ' . tbl('pages') . ' WHERE slug = ?')->execute([$slug]);
        $id = contenuti_salva('pagine', 0, ['title' => $argv[4], 'slug' => $slug, 'stato' => 'pubblicato', 'contenuto' => '',
            'seo_description' => 'Una descrizione completa per Google della pagina ' . $argv[4] . ', per la prova della versione 2.66.0.'], 'prova');
        $sez = [editor_sezione([editor_widget('titolo', ['titolo' => $argv[4], 'livello' => 'h1'])])];
        foreach ((array)json_decode($argv[5] ?? '[]', true) as [$tipo, $imp]) $sez[] = editor_sezione([editor_widget($tipo, (array)$imp)]);
        editor_salva($id, editor_valida(['elementi' => $sez]), true, 'prova', '', 'pagine');
        $svuota();
        $esci(['id' => $id, 'percorso' => '/' . $slug . '/']);
    case 'prodotto':
        $addon('vetrina', 'vetrina.php');
        $r = vt_prodotto_salva(0, ['nome' => $argv[3], 'prezzo' => '24,90', 'breve' => 'Un prodotto della prova 2.66.0.', 'descrizione' => 'Descrizione del prodotto di prova.',
            'marca' => $argv[4] ?? '', 'gtin' => $argv[5] ?? '', 'pubblicato' => 1, 'scorta' => '5']);
        if (is_string($r)) $esci(['errore' => $r]);
        $st = db()->prepare('SELECT slug FROM ' . tbl('vetrina_prodotti') . ' WHERE id = ?'); $st->execute([$r]);
        $slug = (string)$st->fetchColumn();
        $svuota();
        $esci(['id' => $r, 'slug' => $slug, 'percorso' => '/' . vt_impostazioni()['percorso'] . '/' . $slug . '/']);
    case 'recensione':
        $addon('recensioni', 'recensioni.php');
        rec_schema();
        $inv = -random_int(1000, 999999999);
        db()->prepare('INSERT INTO ' . tbl('rec_recensioni') . " (invito_id, nome, stelle, testo, stato, oggetto, creato, aggiornato) VALUES (?, ?, ?, ?, 'approvata', ?, NOW(), NOW())")
            ->execute([$inv, $argv[5], (int)$argv[4], $argv[6], $argv[3]]);
        $id = (int)db()->lastInsertId();
        $svuota();
        $esci(['id' => $id]);
    case 'corso':
        $addon('corsi', 'corsi.php');
        corsi_schema();
        db()->prepare('DELETE FROM ' . tbl('corsi') . ' WHERE slug = ?')->execute([$argv[3]]);
        db()->prepare('INSERT INTO ' . tbl('corsi') . " (slug, titolo, descrizione, accesso, stato, ordine, creato, aggiornato) VALUES (?, ?, ?, 'tutti', 'pubblicato', 0, NOW(), NOW())")
            ->execute([$argv[3], $argv[4], 'Il corso di prova della versione 2.66.0: impari le basi in quattro lezioni.']);
        $id = (int)db()->lastInsertId();
        $svuota();
        $esci(['id' => $id, 'percorso' => '/corsi/' . $argv[3] . '/']);
    case 'evento':
        $addon('eventi-iscrizione', 'eventi.php');
        evi_schema();
        db()->prepare('DELETE FROM ' . tbl('evi_eventi') . ' WHERE slug = ?')->execute([$argv[3]]);
        $ts = strtotime(date('Y-m-d 18:00:00', strtotime('+10 days')));
        $prima = isset($argv[8]) && (int)$argv[8] > 0 ? $ts - (int)$argv[8] * 86400 : 0;
        db()->prepare('INSERT INTO ' . tbl('evi_eventi') . " (slug, titolo, inizio, inizio_ts, fine_ts, luogo, indirizzo, descrizione, prezzo, posti, stato, inizio_prima, creato, aggiornato)
            VALUES (?, ?, ?, ?, ?, 'Sala grande', 'Via Roma 1, Bologna', 'La serata di prova della 2.66.0.', ?, ?, 'pubblicato', ?, NOW(), NOW())")
            ->execute([$argv[3], $argv[4], date('Y-m-d H:i:s', $ts), $ts, $ts + 7200, $argv[5], (int)$argv[6], $prima]);
        $id = (int)db()->lastInsertId();
        $occ = (int)($argv[7] ?? 0);
        if ($occ > 0) {
            $cols = array_column(db()->query('SHOW COLUMNS FROM ' . tbl('evi_iscrizioni'))->fetchAll(), 'Null', 'Field');
            $riga = ['evento_id' => $id, 'nome' => 'Iscritto di prova', 'email' => 'iscritto266@example.com', 'posti' => $occ, 'stato' => 'confermata'];
            foreach ($cols as $c => $null) if (!isset($riga[$c]) && $null === 'NO' && !in_array($c, ['id'], true)) $riga[$c] = str_ends_with($c, '_at') || in_array($c, ['creato', 'aggiornato'], true) ? date('Y-m-d H:i:s') : (str_ends_with($c, '_ts') ? time() : '');
            $riga = array_intersect_key($riga, $cols);
            db()->prepare('INSERT INTO ' . tbl('evi_iscrizioni') . ' (`' . implode('`, `', array_keys($riga)) . '`) VALUES (' . implode(', ', array_fill(0, count($riga), '?')) . ')')->execute(array_values($riga));
        }
        $svuota();
        $esci(['id' => $id, 'percorso' => '/evento/' . $argv[3] . '/']);
    case 'json-imp':
        $k = $argv[3];
        $s = json_decode((string)get_setting($k, ''), true);
        save_setting($k, json_encode((json_decode($argv[4], true) ?: []) + (is_array($s) ? $s : []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $svuota();
        $esci(['valore' => json_decode((string)get_setting($k, ''), true)]);
    case 'impostazione':
        if (isset($argv[4])) { save_setting($argv[3], $argv[4]); $svuota(); }
        $esci(['valore' => get_setting($argv[3], null)]);
    case 'seo':
        seo_salva($argv[3], (array)json_decode($argv[4], true));
        $svuota();
        $esci(['ok' => true, 'cfg' => seo_cfg()[$argv[3]]]);
    case 'cfg':
        $esci(seo_cfg()[$argv[3]] ?? null);
    case 'audit':
        $r = seo_audit_esegui($argv[3] ?? 'pannello');
        $esci(['voci' => array_map(fn($v) => [$v['id'], $v['liv'], $v['n']], $r)]);
    case 'giro':
        $esci(seo_audit_giro('cron'));
    case 'audit-ultimo':
        $u = seo_audit_ultimo();
        $esci($u ? ['quando' => $u['quando'], 'da' => $u['da'], 'email' => $u['email'] ?? null, 'voci' => array_map(fn($v) => [$v['id'], $v['liv'], $v['n']], $u['voci'])] : null);
    case 'audit-email-quando':
        $esci(['valore' => get_setting('seo_audit_email_quando', '')]);
    case 'hubble':
        require_once $dir . '/includes/hubble.php';
        $r = hubble_rapporto_dati();
        $esci(['audit' => $r['audit'] ?? 'manca']);
    case 'hc-pulisci':
        if (!function_exists('hc_audit_pulisci')) {
            $src = (string)file_get_contents($argv[3]);
            if (!preg_match('/function hc_audit_pulisci\(.*?\n}\n/s', $src, $m)) $esci(['errore' => 'funzione non trovata']);
            preg_match('/const HC_AUDIT_VOCI = .*?\];\n/s', (string)file_get_contents(dirname($argv[3]) . '/console.php'), $c);
            eval(($c[0] ?? '') . $m[0]);
        }
        $esci(['pulito' => hc_audit_pulisci(json_decode($argv[4], true))]);
    case 'storico':
        $n = seo_gsc_storico_aggiorna(true);
        $esci(['scritte' => $n, 'mesi' => seo_gsc_storico_mesi()]);
    case 'mesi':
        $esci(seo_gsc_storico_mesi());
    case 'opportunita':
        $r = seo_gsc_opportunita((int)($argv[3] ?? 28), true);
        $esci(isset($r['errore']) ? $r : array_map(fn($v) => [$v['tipo'], $v['ricerca'], $v['percorso']], $r['voci']));
    case 'confronto':
        $r = seo_gsc_confronto((int)($argv[3] ?? 28), true);
        $esci(isset($r['errore']) ? $r : ['totali' => $r['totali'], 'pagine' => count($r['pagine']), 'ricerche' => count($r['ricerche'])]);
    case 'contenuto':
        $esci(seo_gsc_contenuto($argv[3], true));
    case 'nap':
        $n = seo_nap_controlla();
        $esci(['sede' => (bool)$n['sede'], 'mano' => $n['widget_mano'], 'voci' => array_map(fn($v) => [$v['tipo'], $v['cosa'], $v['dove']], $n['voci'])]);
    case 'id-pagina':
        $st = db()->prepare('SELECT id FROM ' . tbl('pages') . ' WHERE slug = ? AND cestino IS NULL ORDER BY id DESC LIMIT 1'); $st->execute([$argv[3]]);
        $esci(['id' => (int)$st->fetchColumn()]);
    case 'robots':
        db()->prepare('UPDATE ' . tbl('pages') . ' SET robots = ? WHERE slug = ?')->execute([$argv[4], $argv[3]]);
        $svuota();
        $esci(['ok' => true]);
    case 'redirect':
        db()->prepare('INSERT INTO ' . tbl('redirect') . " (da, a, codice, confronto, attivo, origine) VALUES (?, ?, 301, 'exact', 1, 'manuale') ON DUPLICATE KEY UPDATE a = VALUES(a), attivo = 1")->execute([$argv[3], $argv[4]]);
        $svuota();
        $esci(['ok' => true]);
    case 'rec-google':
        $addon('recensioni', 'recensioni.php');
        $esci(['link' => rec_google_link()]);
    case 'pagina-classica':
        $slug = $argv[3];
        db()->prepare('DELETE FROM ' . tbl('pages') . ' WHERE slug = ?')->execute([$slug]);
        $id = contenuti_salva('pagine', 0, ['title' => $argv[4], 'slug' => $slug, 'stato' => 'pubblicato', 'contenuto' => '<p>Pagina di prova della versione 2.66.0, con un testo breve.</p>', 'robots' => $argv[5] ?? 'index',
            'seo_description' => 'Una descrizione completa per Google della pagina ' . $argv[4] . ', per la prova della versione 2.66.0.'], 'prova');
        $svuota();
        $esci(['id' => $id, 'percorso' => '/' . $slug . '/']);
    case 'istantanea':
        seo_audit_carica();
        $i = seo_audit_istantanea();
        $esci(['robots' => array_filter($i['robots'], fn($k) => str_contains($k, 's266'), ARRAY_FILTER_USE_KEY), 'sitemap' => array_values(array_filter($i['sitemap'], fn($k) => str_contains($k, 's266')))]);
    case 'pulisci':
        db()->exec('DELETE FROM ' . tbl('pages') . " WHERE slug LIKE 's266-%'");
        db()->exec('DELETE FROM ' . tbl('redirect') . " WHERE da LIKE '/s266-%'");
        foreach (['seo_bing_chiave', 'seo_bing_cache', 'seo_bing_sitemap_quando', 'seo_audit_volte', 'seo_audit_ultimo_quando', 'seo_audit_email_quando', 'seo_nap_prima', 'seo_gsc_storico_giorno', 'corsi_motori'] as $k) save_setting($k, '');
        seo_google_sa_togli();
        if (function_exists('seo_gsc_svuota_cache')) seo_gsc_svuota_cache();
        foreach (['seo_audit', 'seo_gsc_storico'] as $t) { try { db()->exec('DELETE FROM ' . tbl($t)); } catch (Throwable $e) {} }
        seo_salva('audit', ['email' => 0]);
        // le spunte degli addon toccate dalla prova tornano spente (solo se l'impostazione c'è già), e via i dati della prova
        foreach (['rec_impostazioni' => ['dati_google' => false, 'google_da_sede' => false, 'google_in_email' => false], 'evi_impostazioni' => ['dati_google' => false], 'vetrina_impostazioni' => ['dati_google' => 0, 'resi_giorni' => 14]] as $k => $spento) {
            $j = json_decode((string)get_setting($k, ''), true);
            if (is_array($j)) save_setting($k, json_encode($spento + $j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
        foreach (["rec_recensioni WHERE invito_id < 0", "vetrina_prodotti WHERE nome LIKE '%266'", "corsi WHERE slug LIKE 's266-%'", "evi_iscrizioni WHERE email = 'iscritto266@example.com'", "evi_eventi WHERE slug LIKE 's266-%'"] as $q) {
            [$t, $w] = explode(' WHERE ', $q);
            try { db()->exec('DELETE FROM ' . tbl($t) . ' WHERE ' . $w); } catch (Throwable $e) {}
        }

        require_once $dir . '/includes/sedi.php';
        sedi_salva_elenco([]);
        $svuota();
        $esci(['ok' => true]);
}
$esci(['errore' => 'comando sconosciuto']);
