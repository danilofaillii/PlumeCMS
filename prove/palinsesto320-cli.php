<?php
/**
 * 3.2.0 Palinsesto: i dati per prove/prova-320-palinsesto.js e prove/attacchi-320-palinsesto.js (solo prove, mai nel prodotto). Stampa JSON.
 * uso: php prove/palinsesto320-cli.php <cartella CMS> <comando> [argomenti]
 *   config <NOME> <valore>            scrive una costante nel config.local.php (CMS_PALINSESTO_ADESSO, CMS_PALINSESTO_DA); "-" la toglie
 *   pagina <slug>                     id, titolo, impronta della struttura pubblicata, keyword_target, cestino
 *   versioni [slug]                   le versioni (leggere) con le date
 *   versione <id>                     una versione con l'impronta dell'albero e se contiene un testo (argomento 2)
 *   contiene <id> <testo>             la versione contiene il testo?
 *   segna <id> <testo>                mette <testo> nel primo widget Titolo della versione (dall'editor: editor_salva con il tipo palinsesto)
 *   segna-h1 <id> <testo>             il titolo dell'Apertura della versione (l'h1)
 *   segna-base <slug> <testo>         lo stesso nella pagina pubblicata (la "correzione della pagina di sempre")
 *   base-sezione <slug>               aggiunge una sezione alla pagina pubblicata (un cambio di struttura)
 *   keyword <slug> <parola>           scrive la parola chiave della pagina (keyword_target)
 *   utente-via <nome>                                toglie un utente di prova
 *   elimina <id>                                     toglie una versione
 *   crea <slug> <nome> <dal> <al|-> [fasce json] [stato]   una versione dal motore (per le prove che non passano dal pannello)
 *   elimina-tutte                     toglie tutte le versioni (e ricalcola il contatore)
 *   n                                 palinsesto_n e le righe della tabella
 *   attiva <slug>                     la versione che vale adesso per la pagina (o null), con l'ora del palinsesto
 *   lastmod <slug>                    la data della pagina nella sitemap
 *   giro [ultimo giro]                palinsesto_giro(false) e la coda di IndexNow; con l'ora dell'ultimo giro ('2027-12-14 19:00')
 *   cestina <slug> | ripristina <slug> | elimina-pagina <slug>
 *   finita <id> <giorni fa>           sposta la fine di una versione indietro di N giorni (e l'inizio prima)
 *   pulizia                           il piano della voce Palinsesto della Pulizia
 *   versioni-editor <id>              quante righe in editor_versioni con l'ambito palinsesto per la versione
 *   indexnow 1|0                      accende o spegne IndexNow (chiave di prova)
 *   svuota-pronte                     svuota le pagine pronte (l'orologio di prova salta: il tempo vero no)
 *   utente <nome> <ruolo> <password>  crea o aggiorna un utente (per gli attacchi: redattore)
 */
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = rtrim($argv[1] ?? '', '/');
$cmd = $argv[2] ?? '';
$a1 = $argv[3] ?? ''; $a2 = $argv[4] ?? ''; $a3 = $argv[5] ?? ''; $a4 = $argv[6] ?? ''; $a5 = $argv[7] ?? '';
if ($dir === '' || $cmd === '') { fwrite(STDERR, "uso: palinsesto320-cli.php <cartella CMS> <comando> ...\n"); exit(2); }
$esci = function ($x) { echo json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; exit; };
if ($cmd === 'config') {
    $f = "$dir/includes/config.local.php";
    $s = (string)file_get_contents($f);
    $s = (string)preg_replace("~^define\\('" . preg_quote($a1, '~') . "',.*\\n?~m", '', $s);
    if ($a2 !== '-') $s = rtrim($s) . "\ndefine('$a1', " . var_export($a2, true) . ");\n";
    file_put_contents($f, $s);
    if (function_exists('opcache_invalidate')) @opcache_invalidate($f, true);
    $esci(['ok' => true]);
}
require $dir . '/includes/config.php';
require_once $dir . '/includes/sito-seo.php';
require_once $dir . '/includes/editor.php';
require_once $dir . '/includes/versioni.php';
require_once $dir . '/includes/palinsesto.php';
$pdo = db();
$pagina = function (string $slug) use ($pdo) {
    $st = $pdo->prepare('SELECT * FROM ' . tbl('pages') . ' WHERE slug = ?');
    $st->execute([$slug]);
    return $st->fetch() ?: null;
};
/** Mette $testo nel primo widget "titolo" (o nel primo con un campo di testo) dell'albero. */
$segna = function (array $albero, string $testo): array {
    $fatto = false;
    $giro = function (array $l) use (&$giro, &$fatto, $testo) {
        foreach ($l as $i => $x) {
            if ($fatto) break;
            if (($x['tipo'] ?? '') === 'titolo' && isset($x['impostazioni']) && is_array($x['impostazioni'])) { $l[$i]['impostazioni']['testo'] = $testo; $fatto = true; break; }
            if (!empty($x['figli'])) $l[$i]['figli'] = $giro($x['figli']);
        }
        return $l;
    };
    $albero['elementi'] = $giro($albero['elementi']);
    if (!$fatto) { // nessun Titolo: una sezione nuova in cima con un Titolo
        $id = substr(md5($testo), 0, 8);
        array_unshift($albero['elementi'], ['id' => 's' . $id, 'tipo' => 'sezione', 'impostazioni' => [], 'figli' => [['id' => 'c' . $id, 'tipo' => 'colonna', 'impostazioni' => [], 'figli' => [['id' => 'w' . $id, 'tipo' => 'titolo', 'impostazioni' => ['testo' => $testo, 'livello' => 'h2']]]]]]);
    }
    return $albero;
};
switch ($cmd) {
    case 'pagina':
        $p = $pagina($a1);
        $esci($p ? ['id' => (int)$p['id'], 'titolo' => $p['title'], 'impronta' => sha1((string)$p['struttura']), 'keyword' => $p['keyword_target'] ?? '', 'cestino' => $p['cestino'], 'h1' => palinsesto_h1(editor_decodifica((string)$p['struttura']), '/' . $p['slug'] . '/')] : null);
    case 'versioni':
        $id = $a1 !== '' ? (int)($pagina($a1)['id'] ?? -1) : 0;
        $o = [];
        palinsesto_installa();
        foreach ($pdo->query('SELECT id, contenuto_id, nome, dal, al, fasce, stato, cestino FROM ' . tbl('palinsesto') . ' ORDER BY id')->fetchAll() as $r) if (!$id || (int)$r['contenuto_id'] === $id) $o[] = $r;
        $esci($o);
    case 'versione':
        $v = palinsesto_leggi((int)$a1);
        $esci($v ? ['id' => $v['id'], 'nome' => $v['nome'], 'dal' => $v['dal'], 'al' => $v['al'], 'fasce' => $v['fasce'], 'stato' => $v['stato'], 'impronta' => sha1($v['struttura']), 'base_impronta' => $v['base_impronta'], 'cestino' => $v['cestino']] : null);
    case 'contiene':
        $v = palinsesto_leggi((int)$a1);
        $esci(['si' => $v && str_contains($v['struttura'], $a2)]);
    case 'segna':
        $v = palinsesto_leggi((int)$a1);
        $al = $segna(editor_decodifica($v['struttura']), $a2);
        editor_salva((int)$a1, editor_valida($al), true, 'prova', 'dalla prova', 'palinsesto');
        $esci(['ok' => true]);
    case 'segna-h1': // il titolo dell'Apertura (hero), che è l'h1 della pagina
        $v = palinsesto_leggi((int)$a1);
        $al = editor_decodifica($v['struttura']);
        $giro = function (array $l) use (&$giro, $a2) { foreach ($l as $i => $x) { if (($x['tipo'] ?? '') === 'hero') { $l[$i]['impostazioni']['titolo'] = $a2; return $l; } if (!empty($x['figli'])) $l[$i]['figli'] = $giro($x['figli']); } return $l; };
        $al['elementi'] = $giro($al['elementi']);
        editor_salva((int)$a1, editor_valida($al), true, 'prova', 'h1 dalla prova', 'palinsesto');
        $esci(['ok' => true]);
    case 'segna-base':
        $p = $pagina($a1);
        $al = $segna(editor_decodifica((string)$p['struttura']), $a2);
        editor_salva((int)$p['id'], editor_valida($al), true, 'prova', 'correzione dalla prova', 'pagine');
        $esci(['ok' => true]);
    case 'base-sezione':
        $p = $pagina($a1);
        $al = editor_decodifica((string)$p['struttura']);
        $al['elementi'][] = ['id' => 'sx' . substr(md5((string)microtime(true)), 0, 6), 'tipo' => 'sezione', 'impostazioni' => [], 'figli' => [['id' => 'cx' . substr(md5('c' . microtime(true)), 0, 6), 'tipo' => 'colonna', 'impostazioni' => [], 'figli' => [['id' => 'wx' . substr(md5('w' . microtime(true)), 0, 6), 'tipo' => 'testo', 'impostazioni' => ['testo' => '<p>Sezione aggiunta dalla prova</p>']]]]]];
        editor_salva((int)$p['id'], editor_valida($al), true, 'prova', 'sezione dalla prova', 'pagine');
        $esci(['ok' => true]);
    case 'keyword':
        $pdo->prepare('UPDATE ' . tbl('pages') . ' SET keyword_target = ? WHERE slug = ?')->execute([$a2, $a1]);
        $esci(['ok' => true]);
    case 'crea':
        $p = $pagina($a1);
        $in = ['nome' => $a2, 'dal' => $a3, 'al' => $a4 === '-' ? '' : $a4, 'stato' => $argv[8] ?? 'programmata'];
        if ($a5 !== '' && $a5 !== '-') { $f = json_decode($a5, true); $in['solo_ore'] = '1'; $in['giorni'] = $f['giorni'] ?? []; $in['fascia_da'] = array_column($f['fasce'] ?? [], 'da'); $in['fascia_a'] = array_column($f['fasce'] ?? [], 'a'); }
        try { $esci(['id' => palinsesto_crea((int)$p['id'], 'pagina', $in, 'prova')]); }
        catch (PalinsestoErrore $e) { $esci(['errore' => $e->getMessage(), 'campi' => $e->campi]); }
    case 'elimina': // una versione, dal motore
        palinsesto_elimina((int)$a1);
        $esci(['ok' => true]);
    case 'elimina-tutte':
        palinsesto_installa();
        $pdo->exec('DELETE FROM ' . tbl('palinsesto'));
        $esci(['n' => palinsesto_ricalcola()]);
    case 'n':
        $righe = get_setting('palinsesto_schema', '') !== '' ? (int)$pdo->query('SELECT COUNT(*) FROM ' . tbl('palinsesto'))->fetchColumn() : null;
        $esci(['n' => (int)get_setting('palinsesto_n', '0'), 'righe' => $righe, 'schema' => get_setting('palinsesto_schema', '')]);
    case 'attiva':
        $p = $pagina($a1);
        $v = palinsesto_attiva('pagine', (int)$p['id']);
        $esci(['adesso' => date('Y-m-d H:i:s', palinsesto_adesso()), 'attiva' => $v ? $v['nome'] : null, 'prossimo' => ($x = palinsesto_prossimo_cambio('pagine', (int)$p['id'])) === PHP_INT_MAX ? null : date('Y-m-d H:i:s', $x)]);
    case 'lastmod':
        require_once $dir . '/includes/seo.php';
        foreach (seo_sitemap_voci() as $v) if (str_ends_with($v['loc'], $a1 === '' ? '/' : '/' . $a1 . '/')) $esci(['lastmod' => $v['lastmod']]);
        $esci(['lastmod' => null]);
    case 'giro':
        require_once $dir . '/includes/seo.php';
        if ($a1 !== '') save_setting('palinsesto_giro', (string)palinsesto_ts($a1)); // l'ultimo giro a quell'ora (il giro del sito può essere già passato)
        $r = palinsesto_giro(false);
        $esci(['esito' => $r, 'coda' => array_column(seo_coda_elenco(20), 'url')]);
    case 'cestina': case 'ripristina': case 'elimina-pagina':
        require_once $dir . '/includes/contenuti.php';
        $p = $pagina($a1);
        $n = $cmd === 'cestina' ? contenuti_cestina('pagine', [(int)$p['id']]) : ($cmd === 'ripristina' ? contenuti_ripristina('pagine', [(int)$p['id']]) : contenuti_elimina('pagine', [(int)$p['id']]));
        $esci(['n' => $n, 'palinsesto_n' => (int)get_setting('palinsesto_n', '0')]);
    case 'finita':
        $pdo->prepare('UPDATE ' . tbl('palinsesto') . ' SET dal = ?, al = ? WHERE id = ?')->execute([date('Y-m-d H:i:s', time() - ((int)$a2 + 10) * 86400), date('Y-m-d H:i:s', time() - (int)$a2 * 86400), (int)$a1]);
        $esci(['ok' => true]);
    case 'pulizia':
        require_once $dir . '/includes/pulizia.php';
        $d = pulizia_definizioni()['palinsesto'];
        $piano = pulizia_piano_palinsesto(['giorni' => 90], ['elementi' => [], 'riassunto' => '']);
        $esci(['titolo' => $d['titolo'], 'elementi' => $piano['elementi'], 'riassunto' => $piano['riassunto']]);
    case 'versioni-editor':
        $st = $pdo->prepare('SELECT COUNT(*) FROM ' . tbl('editor_versioni') . " WHERE ambito = 'palinsesto' AND oggetto_id = ?");
        $st->execute([(int)$a1]);
        $esci(['n' => (int)$st->fetchColumn()]);
    case 'indexnow': // accende (1) o spegne (0) IndexNow con una chiave di prova; il giro mette in coda (l'invio non parte: la rete delle prove è chiusa)
        $c = json_decode((string)get_setting('seo_config', ''), true) ?: [];
        $c['indexnow'] = array_merge((array)($c['indexnow'] ?? []), ['attivo' => $a1 === '1']);
        save_setting('seo_config', json_encode($c));
        if ($a1 === '1' && !preg_match('/^[a-f0-9]{32}$/', (string)get_setting('seo_indexnow_chiave', ''))) save_setting('seo_indexnow_chiave', str_repeat('ab', 16));
        if ($a1 !== '1') { require_once $dir . '/includes/seo.php'; db()->exec('DELETE FROM ' . tbl('seo_coda') . " WHERE motivo = 'palinsesto'"); }
        $esci(['ok' => true]);
    case 'svuota-pronte':
        require_once $dir . '/includes/pagine-pronte.php';
        pp_svuota('prova del palinsesto');
        $esci(['ok' => true]);
    case 'utente':
        $h = password_hash($a3, PASSWORD_DEFAULT);
        $st = $pdo->prepare('SELECT id FROM ' . tbl('users') . ' WHERE username = ?'); $st->execute([$a1]);
        if ($id = $st->fetchColumn()) $pdo->prepare('UPDATE ' . tbl('users') . ' SET role = ?, password_hash = ? WHERE id = ?')->execute([$a2, $h, $id]);
        else $pdo->prepare('INSERT INTO ' . tbl('users') . ' (username, email, password_hash, role, created_at) VALUES (?, ?, ?, ?, NOW())')->execute([$a1, $a1 . '@bottega-rossi.example', $h, $a2]);
        $esci(['ok' => true]);
    case 'utente-via':
        $pdo->prepare('DELETE FROM ' . tbl('users') . ' WHERE username = ?')->execute([$a1]);
        $esci(['ok' => true]);
}
$esci(['errore' => 'comando sconosciuto']);
