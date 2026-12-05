<?php
/**
 * 3.0.0 (gruppo nucleo): prepara i dati per prove/prova-300-nucleo.js e prove/attacchi-300-nucleo.js (mai nel prodotto).
 * uso: php prove/nucleo-cli.php <cartella CMS> <comando> [argomenti]
 *   pagina <slug> <titolo> <file json dell'albero>   crea o riscrive una pagina pubblicata con quell'albero (editor_valida)
 *   modello <tipo> <nome> <file json dell'albero>    crea un modello pubblicato (globale, scheda...) e stampa l'id
 *   albero <slug>                                    stampa l'albero pubblicato di una pagina
 *   modello-albero <id> <file json>                  cambia l'albero pubblicato di un modello e svuota le pagine pronte
 *   impostazione <nome> <valore>                     scrive un'impostazione (save_setting)
 *   sql <query>                                      esegue una query ({p} = prefisso delle tabelle)
 *   svuota                                           svuota le pagine pronte
 *   ab-contatto <tipo> <ua> <ip>                     un contatto per le prove A/B, come da quel visitatore
 *   ab-numeri <id>                                   i numeri di una prova A/B
 *   sede <json>                                      salva le sedi (sedi_salva) con quell'elenco
 *   config <costante> <valore>                       aggiunge o cambia una define nel config.local.php
 *   utente <nome> <password> <ruolo>                 crea un utente del pannello (o gli rimette password e ruolo)
 *   addon <nome> <1|0>                               accende o spegne un addon
 */
[$dir, $cmd] = array_pad(array_slice($argv, 1, 2), 2, '');
if ($dir === '' || $cmd === '') { fwrite(STDERR, "uso: nucleo-cli.php <cartella CMS> <comando> ...\n"); exit(2); }
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
require_once $dir . '/includes/functions.php';
require_once $dir . '/includes/editor-controlli.php';
require_once $dir . '/includes/editor.php';
require_once $dir . '/includes/modelli.php';
editor_carica_widget_esterni();
modelli_installa();

function leggi_albero(string $f): array {
    $a = json_decode((string)file_get_contents($f), true);
    if (!is_array($a)) { fwrite(STDERR, "albero non leggibile\n"); exit(1); }
    $v = editor_valida($a);
    if ($v === null) { fwrite(STDERR, "albero non valido\n"); exit(1); }
    return $v;
}

switch ($cmd) {
    case 'pagina':
        [$slug, $titolo, $file] = array_slice($argv, 3, 3);
        $albero = leggi_albero($file);
        $st = db()->prepare('SELECT id FROM ' . tbl('pages') . ' WHERE slug = ?');
        $st->execute([$slug]);
        $id = (int)$st->fetchColumn();
        if (!$id) { db()->prepare('INSERT INTO ' . tbl('pages') . " (title, slug, status) VALUES (?, ?, 'published')")->execute([$titolo, $slug]); $id = (int)db()->lastInsertId(); }
        editor_salva($id, $albero, true, 'prova', 'pagina di prova');
        db()->prepare('UPDATE ' . tbl('pages') . " SET status = 'published' WHERE id = ?")->execute([$id]);
        if (is_file($dir . '/includes/pagine-pronte.php')) { require_once $dir . '/includes/pagine-pronte.php'; if (function_exists('pp_svuota')) pp_svuota('prova'); }
        echo json_encode(['id' => $id]), "\n";
        break;
    case 'modello':
        [$tipo, $nome, $file] = array_slice($argv, 3, 3);
        $albero = leggi_albero($file);
        $id = modelli_crea($tipo, $nome, $albero);
        db()->prepare('UPDATE ' . tbl('modelli') . " SET struttura = ?, struttura_bozza = NULL, status = 'published' WHERE id = ?")->execute([modelli_json($albero), $id]);
        echo json_encode(['id' => $id]), "\n";
        break;
    case 'modello-albero':
        // modello-albero <id> <file json>: cambia l'albero pubblicato di un modello (come dopo una modifica nell'editor) e svuota le pagine pronte
        $albero = leggi_albero((string)($argv[4] ?? ''));
        db()->prepare('UPDATE ' . tbl('modelli') . ' SET struttura = ?, struttura_bozza = NULL WHERE id = ?')->execute([modelli_json($albero), (int)($argv[3] ?? 0)]);
        if (is_file($dir . '/includes/pagine-pronte.php')) { require_once $dir . '/includes/pagine-pronte.php'; if (function_exists('pp_svuota')) pp_svuota('prova'); }
        echo "ok\n";
        break;
    case 'albero':
        $st = db()->prepare('SELECT struttura FROM ' . tbl('pages') . ' WHERE slug = ?');
        $st->execute([$argv[3] ?? '']);
        echo (string)$st->fetchColumn(), "\n";
        break;
    case 'impostazione':
        save_setting((string)$argv[3], (string)($argv[4] ?? ''));
        echo "ok\n";
        break;
    case 'sql':
        $q = str_replace('{p}', DB_PREFIX, (string)($argv[3] ?? ''));
        $st = db()->query($q);
        echo json_encode($st->columnCount() ? $st->fetchAll() : ['righe' => $st->rowCount()], JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'svuota':
        require_once $dir . '/includes/pagine-pronte.php';
        pp_svuota('prova');
        echo "ok\n";
        break;
    case 'ab-contatto':
        // ab-contatto <tipo> <user agent> <ip>: un contatto come se arrivasse da quel visitatore (impronta del giorno uguale)
        $_SERVER['HTTP_USER_AGENT'] = (string)($argv[4] ?? ''); $_SERVER['REMOTE_ADDR'] = (string)($argv[5] ?? '127.0.0.1');
        require_once $dir . '/includes/nucleo-ab.php';
        nucleo_ab_contatto((string)$argv[3]);
        echo "ok\n";
        break;
    case 'ab-numeri':
        require_once $dir . '/includes/nucleo-ab.php';
        echo json_encode(nucleo_ab_numeri((int)$argv[3])), "\n";
        break;
    case 'sede':
        require_once $dir . '/includes/seo.php';
        require_once $dir . '/includes/sedi.php';
        $l = json_decode((string)($argv[3] ?? '[]'), true) ?: [];
        sedi_salva_elenco($l);
        echo "ok\n";
        break;
    case 'config':
        // config <costante> <valore>: aggiunge o cambia una define nel config.local.php (true/false diventano booleani)
        [$k, $val] = [(string)($argv[3] ?? ''), (string)($argv[4] ?? '')];
        if (!preg_match('/^[A-Z_][A-Z0-9_]*$/', $k)) { fwrite(STDERR, "costante non valida\n"); exit(1); }
        $f = $dir . '/includes/config.local.php';
        $s = (string)file_get_contents($f);
        $riga = "define('$k', " . var_export(in_array($val, ['true', 'false'], true) ? $val === 'true' : $val, true) . ");";
        $s = preg_match("~^define\('$k',.*$~m", $s) ? preg_replace("~^define\('$k',.*$~m", $riga, $s) : rtrim($s) . "\n" . $riga . "\n";
        file_put_contents($f, $s);
        echo "ok\n";
        break;
    case 'addon':
        // addon <nome> <1|0>: accende o spegne un addon (come Impostazioni > Addon)
        require_once $dir . '/includes/addon.php';
        addon_attiva((string)($argv[3] ?? ''), ($argv[4] ?? '1') === '1');
        echo "ok\n";
        break;
    case 'utente':
        // utente <nome> <password> <ruolo>: crea (o rimette la password e il ruolo a) un utente del pannello
        [$u, $pw, $ruolo] = [(string)($argv[3] ?? ''), (string)($argv[4] ?? ''), (string)($argv[5] ?? 'editor')];
        $h = password_hash($pw, PASSWORD_DEFAULT);
        $st = db()->prepare('SELECT id FROM ' . tbl('users') . ' WHERE username = ?');
        $st->execute([$u]);
        $id = (int)$st->fetchColumn();
        if ($id) db()->prepare('UPDATE ' . tbl('users') . ' SET password_hash = ?, role = ? WHERE id = ?')->execute([$h, $ruolo, $id]);
        else { db()->prepare('INSERT INTO ' . tbl('users') . ' (username, email, password_hash, display_name, role) VALUES (?, ?, ?, ?, ?)')->execute([$u, $u . '@esempio.it', $h, ucfirst($u), $ruolo]); $id = (int)db()->lastInsertId(); }
        echo json_encode(['id' => $id]), "\n";
        break;
    default:
        fwrite(STDERR, "comando sconosciuto\n"); exit(2);
}
