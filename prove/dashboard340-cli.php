<?php
/**
 * 3.4.0 D: i dati per prove/prova-340-dashboard.js e prove/attacchi-340-d.js (solo prove, mai nel prodotto). Stampa JSON.
 * uso: php prove/dashboard340-cli.php <cartella CMS> <comando> [argomenti]
 *   utente <nome> <ruolo> <password>   crea o aggiorna un utente (admin, editor)
 *   utente-via <nome>                  toglie un utente di prova e le sue scelte della dashboard
 *   id <nome>                          l'id di un utente
 *   scelte <nome>                      le scelte della dashboard dell'utente (impostazione dashboard_riquadri_<id>), o null
 *   scelte-scrivi <nome> <json|->      scrive (o con "-" toglie) le scelte di un utente
 *   tutte                              tutte le scelte della dashboard salvate: {id utente: scelte}
 *   scelte-id <id> <json|->            come scelte-scrivi, per id utente
 *   aspetto <nome> <aspetto>           l'aspetto del pannello dell'utente (aria, bottega, cosmo, lavagna)
 *   primi-passi <mostra|nascosto|->    l'impostazione primi_passi ("-" la toglie: come un sito aggiornato prima della 1.4.0)
 *   semina                             una bozza, un messaggio di un form, due iscritti, un link rotto: dati veri per i riquadri nuovi
 *   statistiche <1|0>                  accende o spegne l'addon Statistiche (con le tabelle) e mette tre visite di oggi
 */
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = rtrim($argv[1] ?? '', '/');
$cmd = $argv[2] ?? '';
$a1 = $argv[3] ?? ''; $a2 = $argv[4] ?? ''; $a3 = $argv[5] ?? '';
if ($dir === '' || $cmd === '') { fwrite(STDERR, "uso: dashboard340-cli.php <cartella CMS> <comando> ...\n"); exit(2); }
$esci = function ($x) { echo json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; exit; };
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
require_once $dir . '/includes/cms.php';
$pdo = db();
$idDi = function (string $nome) use ($pdo): int {
    $st = $pdo->prepare('SELECT id FROM ' . tbl('users') . ' WHERE username = ?'); $st->execute([$nome]);
    return (int)$st->fetchColumn();
};
switch ($cmd) {
    case 'utente':
        $h = password_hash($a3, PASSWORD_DEFAULT);
        if ($id = $idDi($a1)) $pdo->prepare('UPDATE ' . tbl('users') . ' SET role = ?, password_hash = ? WHERE id = ?')->execute([$a2, $h, $id]);
        else $pdo->prepare('INSERT INTO ' . tbl('users') . ' (username, email, password_hash, role, created_at) VALUES (?, ?, ?, ?, NOW())')->execute([$a1, $a1 . '@studio-faro.example', $h, $a2]);
        $esci(['ok' => true, 'id' => $idDi($a1)]);
    case 'utente-via':
        if ($id = $idDi($a1)) {
            $pdo->prepare('DELETE FROM ' . tbl('settings') . ' WHERE setting_key = ?')->execute(['dashboard_riquadri_' . $id]);
            $pdo->prepare('DELETE FROM ' . tbl('users') . ' WHERE id = ?')->execute([$id]);
        }
        $esci(['ok' => true]);
    case 'id':
        $esci(['id' => $idDi($a1)]);
    case 'scelte':
        $id = $idDi($a1);
        $v = get_setting('dashboard_riquadri_' . $id, '');
        $esci(['id' => $id, 'scelte' => $v === '' ? null : json_decode((string)$v, true)]);
    case 'scelte-scrivi':
        $id = $idDi($a1);
        if ($a2 === '-') $pdo->prepare('DELETE FROM ' . tbl('settings') . ' WHERE setting_key = ?')->execute(['dashboard_riquadri_' . $id]);
        else save_setting('dashboard_riquadri_' . $id, $a2);
        $esci(['ok' => true]);
    case 'tutte':
        $out = [];
        foreach ($pdo->query('SELECT setting_key, setting_value FROM ' . tbl('settings') . " WHERE setting_key LIKE 'dashboard\\_riquadri\\_%'") as $r)
            $out[substr($r['setting_key'], 19)] = json_decode((string)$r['setting_value'], true);
        $esci((object)$out);
    case 'scelte-id':
        if ($a2 === '-') $pdo->prepare('DELETE FROM ' . tbl('settings') . ' WHERE setting_key = ?')->execute(['dashboard_riquadri_' . (int)$a1]);
        else save_setting('dashboard_riquadri_' . (int)$a1, $a2);
        $esci(['ok' => true]);
    case 'aspetto':
        $pdo->prepare('UPDATE ' . tbl('users') . ' SET pannello_aspetto = ? WHERE username = ?')->execute([$a2, $a1]);
        $esci(['ok' => true]);
    case 'primi-passi':
        if ($a1 === '-') $pdo->prepare('DELETE FROM ' . tbl('settings') . ' WHERE setting_key = ?')->execute(['primi_passi']);
        else save_setting('primi_passi', $a1);
        $esci(['ok' => true]);
    case 'semina':
        $adesso = date('Y-m-d H:i:s');
        $pdo->prepare('INSERT INTO ' . tbl('articles') . " (title, slug, content, status, created_at, updated_at) VALUES (?, ?, ?, 'draft', ?, ?)")
            ->execute(['Bozza della Bottega Rossi', 'bozza-bottega-rossi-' . substr(md5((string)microtime(true)), 0, 6), '<p>Da finire.</p>', $adesso, $adesso]);
        require_once $dir . '/includes/form.php';
        if (function_exists('form_schema')) form_schema();
        $mod = (int)$pdo->query('SELECT id FROM ' . tbl('moduli') . ' ORDER BY id LIMIT 1')->fetchColumn();
        $pdo->prepare('INSERT INTO ' . tbl('moduli_invii') . ' (modulo_id, email, nome, dati, pagina, ip, letto, creato, aggiornato) VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?)')
            ->execute([$mod ?: null, 'mario@palestra-nord.example', 'Mario della Palestra Nord', '{}', '/contatti/', '127.0.0.1', $adesso, $adesso]);
        foreach (['luisa@studio-faro.example', 'paolo@bottega-rossi.example'] as $i => $e) {
            $pdo->prepare('INSERT IGNORE INTO ' . tbl('newsletter_iscritti') . " (email, nome, stato, fonte, creato) VALUES (?, ?, 'attivo', 'prova', ?)")
                ->execute([$e, 'Iscritto ' . ($i + 1), $adesso]);
        }
        save_setting('seo310_link_rotti', json_encode(['voci' => [['tipo' => 'pagine', 'titolo' => 'Chi siamo', 'percorso' => '/pagina-sparita/', 'motivo' => 'La pagina non esiste (404)', 'azione' => []]], 'quando' => time(), 'offset' => 0, 'parziale' => [], 'contenuti' => 1], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $esci(['ok' => true, 'modulo' => $mod]);
    case 'statistiche':
        require_once $dir . '/includes/addon.php';
        $log = addon_attiva('statistiche', $a1 === '1');
        if ($a1 === '1') {
            $g = date('Y-m-d');
            $pdo->prepare('INSERT INTO ' . tbl('stat_visite') . " (giorno, chiave, pagina, fonte, dispositivo, visite, visitatori) VALUES (?, ?, '/', '', 'computer', 3, 2) ON DUPLICATE KEY UPDATE visite = 3")->execute([$g, md5('prova-340', true)]);
            $pdo->prepare('INSERT IGNORE INTO ' . tbl('stat_impronte') . ' (giorno, impronta, viste) VALUES (?, ?, 2), (?, ?, 1)')->execute([$g, md5('a', true), $g, md5('b', true)]);
        }
        $esci(['ok' => true, 'log' => $log]);
}
$esci(['errore' => 'comando sconosciuto']);
