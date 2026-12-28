<?php
// Aiuti per le prove dell'accessibilità controllata e dichiarata (3.16.0): prove/prova-3160-acc.js e prove/attacchi-3160-acc.js.
// Mai nel prodotto. Uso: php prove/acc3160-cli.php <cartella CMS> <comando> [argomenti]
//   semina                     la pagina pubblicata /problemi-accessibilita/ con i problemi noti (immagine senza alt, campo senza
//                              etichetta, H4 dopo H2, "clicca qui", testo grigio chiaro su bianco); stampa JSON {id, widget:{problema: id}}
//   molte <n>                  n pagine pubblicate /acc-molte-<i>/ con un'immagine senza alt l'una (per il giro a pezzi); stampa quante
//   togli-molte                cancella le pagine /acc-molte-*/
//   inviti                     3.16.4: la pagina /acc-inviti/ con tre Inviti su sezioni bianche (sfumatura di partenza, fondo scuro, bianco su bianco);
//                              stampa JSON {id, widget:{sfumatura, scuro, bianco}}
//   giro [secondi] [voci]      un controllo intero, a pezzi di [secondi] (di partenza 8) o di [voci] pagine; stampa JSON con id e pezzi
//   avvia                      comincia un controllo senza fare pezzi; stampa l'id
//   passo [secondi]            un pezzo del controllo in corso; stampa JSON
//   ultimo                     l'ultimo controllo finito, JSON (con le voci e i problemi)
//   peggiora                   il controllo prima dell'ultimo diventa perfetto (per l'avviso del peggioramento)
//   quotidiano                 chiama acc_giro_quotidiano(true) come il giro del giorno; stampa la riga
//   indietro <giorni>          sposta indietro la data dell'ultimo controllo finito
//   dich-stato                 l'impostazione della dichiarazione e lo stato della pagina, JSON
//   pubblica-dich              pubblica la pagina della dichiarazione (come Pubblica nell'editor)
//   sql <query>                una query ({p} = prefisso), JSON
//   titolo <id> <testo>        cambia il titolo di una pagina
//   impostazione <nome>        stampa un'impostazione
//   togli                      cancella tutto quello che la 3.16.0 scrive (tabelle, impostazioni, pagina della dichiarazione)
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = rtrim((string)($argv[1] ?? ''), '/');
chdir($dir);
require $dir . '/includes/config.php';
require_once $dir . '/includes/functions.php';
require_once $dir . '/includes/editor-controlli.php';
require_once $dir . '/includes/editor.php';
require_once $dir . '/includes/accessibilita.php';
$cmd = (string)($argv[2] ?? '');

function a16_svuota(): void {
    if (is_file(cms_radice() . '/includes/pagine-pronte.php')) { require_once cms_radice() . '/includes/pagine-pronte.php'; if (function_exists('pp_svuota')) pp_svuota('prova accessibilita 3.16.0'); }
}

function a16_pagina(string $slug, string $titolo, array $widget): int {
    editor_carica_widget_esterni();
    $sez = [];
    // _bianco: la sezione con lo sfondo bianco (per il testo grigio chiaro); la chiave non entra nell'albero

    foreach ($widget as $w) $sez[] = ['id' => editor_id(), 'tipo' => 'sezione', 'impostazioni' => !empty($w['_bianco']) ? ['sfondo' => 'colore', 'colore_sfondo' => '#ffffff'] : [], 'figli' => [['id' => editor_id(), 'tipo' => 'colonna', 'impostazioni' => [], 'figli' => [array_diff_key($w, ['_bianco' => 1])]]]];
    $pdo = db();
    $st = $pdo->prepare('SELECT id FROM ' . tbl('pages') . ' WHERE slug = ?'); $st->execute([$slug]);
    $id = (int)$st->fetchColumn();
    if (!$id) { $pdo->prepare('INSERT INTO ' . tbl('pages') . " (title, slug, status) VALUES (?, ?, 'published')")->execute([$titolo, $slug]); $id = (int)$pdo->lastInsertId(); }
    editor_salva($id, editor_valida(['elementi' => $sez]), true, 'prova', 'pagina di prova');
    return $id;
}

switch ($cmd) {
    case 'semina':
        editor_carica_widget_esterni();
        $w = [
            'h1' => editor_widget('titolo', ['testo' => 'Le offerte di dicembre', 'livello' => 'h1']),
            'alt' => editor_widget('html', ['codice' => '<p><img src="/uploads/bottega-vetrina.jpg" width="320" height="200"></p>']),
            'campo' => editor_widget('html', ['codice' => '<form action="#" method="post"><input type="text" name="cognome"><button type="submit">Invia la richiesta</button></form>']),
            'h2' => editor_widget('titolo', ['testo' => 'I nostri servizi', 'livello' => 'h2']),
            'salto' => editor_widget('titolo', ['testo' => 'Dettaglio dei prezzi', 'livello' => 'h4']),
            'ambiguo' => editor_widget('testo', ['contenuto' => '<p>Per le condizioni di vendita <a href="/contatti/">clicca qui</a>.</p>']),
            'contrasto' => editor_widget('testo', ['contenuto' => '<p>Testo grigio chiaro che non si legge bene.</p>', 'colore' => '#c8c8c8']) + ['_bianco' => 1],
        ];
        $id = a16_pagina('problemi-accessibilita', 'Problemi di accessibilità', array_values($w));
        a16_svuota();
        echo json_encode(['id' => $id, 'widget' => array_map(fn($x) => $x['id'], $w)]), "\n";
        break;
    case 'inviti':
        editor_carica_widget_esterni();
        $w = [
            'sfumatura' => editor_widget('cta', ['titolo' => 'Prenota una prova', 'testo' => 'Ti richiamiamo in giornata.']) + ['_bianco' => 1],
            'scuro' => editor_widget('cta', ['titolo' => 'Scrivici', 'testo' => 'Bottega Rossi risponde.', 'sfondo' => ['normale' => ['tipo' => 'classico', 'colore' => '#1b1f27']]]) + ['_bianco' => 1],
            'bianco' => editor_widget('cta', ['titolo' => 'Bianco su bianco', 'testo' => 'Questo non si legge.', 'sfondo' => ['normale' => ['tipo' => 'classico', 'colore' => '#ffffff']]]) + ['_bianco' => 1],
        ];
        $id = a16_pagina('acc-inviti', 'Inviti di Studio Faro', array_values($w));
        a16_svuota();
        echo json_encode(['id' => $id, 'widget' => array_map(fn($x) => $x['id'], $w)]), "\n";
        break;
    case 'molte':
        $n = max(1, min(1000, (int)($argv[3] ?? 300)));
        editor_carica_widget_esterni();
        $pdo = db();
        for ($i = 1; $i <= $n; $i++) {
            $alb = editor_valida(['elementi' => [editor_sezione([editor_widget('titolo', ['testo' => "Pagina $i di Studio Faro", 'livello' => 'h1']),
                editor_widget('html', ['codice' => '<img src="/uploads/faro-' . $i . '.jpg">'])])]]);
            $pdo->prepare('INSERT INTO ' . tbl('pages') . " (title, slug, status, struttura, struttura_bozza) VALUES (?, ?, 'published', ?, NULL)")
                ->execute(["Pagina $i di Studio Faro", "acc-molte-$i", json_encode($alb, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        }
        a16_svuota();
        echo $n, "\n";
        break;
    case 'togli-molte':
        $n = db()->exec('DELETE FROM ' . tbl('pages') . " WHERE slug LIKE 'acc-molte-%'");
        a16_svuota();
        echo $n, "\n";
        break;
    case 'giro':
        $s = (float)($argv[3] ?? ACC_SECONDI);
        $max = (int)($argv[4] ?? 0);
        $id = acc_giro_avvia('prova');
        $pezzi = 0;
        do { $r = acc_giro_passo($s, $max); $pezzi++; } while ($r && !$r['finito'] && $pezzi < 2000);
        echo json_encode(['id' => $id, 'pezzi' => $pezzi, 'finito' => (bool)($r['finito'] ?? false)]), "\n";
        break;
    case 'avvia':
        echo acc_giro_avvia('prova'), "\n";
        break;
    case 'passo':
        echo json_encode(acc_giro_passo((float)($argv[3] ?? ACC_SECONDI))), "\n";
        break;
    case 'ultimo':
        $u = acc_ultimo();
        if ($u) $u['voci_dettaglio'] = acc_pagine((int)$u['id']);
        echo json_encode($u, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        break;
    case 'peggiora':
        // Il controllo prima dell'ultimo diventa "perfetto": l'ultimo risulta peggiorato.
        $pr = acc_ultimo(1);
        if (!$pr) { echo "niente\n"; break; }
        db()->prepare('UPDATE ' . tbl('accessibilita_controlli') . ' SET punteggio = 100, seri = 0, medi = 0, lievi = 0 WHERE id = ?')->execute([(int)$pr['id']]);
        echo "ok\n";
        break;
    case 'quotidiano':
        echo acc_giro_quotidiano(true), "\n";
        break;
    case 'indietro':
        $g = max(0, (int)($argv[3] ?? 8));
        $u = acc_ultimo();
        if ($u) db()->prepare('UPDATE ' . tbl('accessibilita_controlli') . ' SET quando = ?, fine = ? WHERE id = ?')->execute([date('Y-m-d H:i:s', time() - $g * 86400), date('Y-m-d H:i:s', time() - $g * 86400), (int)$u['id']]);
        echo $u ? "ok\n" : "niente\n";
        break;
    case 'dich-stato':
        $d = acc_dich_dati();
        echo json_encode(['dati' => $d, 'pagina' => acc_dich_pagina($d['pagina_id']), 'link' => acc_dichiarazione_link()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        break;
    case 'pubblica-dich':
        $d = acc_dich_dati();
        $st = db()->prepare('SELECT struttura_bozza FROM ' . tbl('pages') . ' WHERE id = ?'); $st->execute([$d['pagina_id']]);
        $b = editor_decodifica((string)$st->fetchColumn());
        if ($b) editor_salva($d['pagina_id'], $b, true, 'prova', 'pubblicata dalla prova');
        db()->prepare('UPDATE ' . tbl('pages') . " SET status = 'published' WHERE id = ?")->execute([$d['pagina_id']]);
        a16_svuota();
        echo "ok\n";
        break;
    case 'sql':
        // solo per le prove: {p} diventa il prefisso delle tabelle
        $st = db()->query(str_replace('{p}', DB_PREFIX, (string)$argv[3]));
        echo json_encode($st->columnCount() ? $st->fetchAll(PDO::FETCH_ASSOC) : [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        break;
    case 'titolo':
        // il titolo di una pagina (per gli attacchi: un titolo con HTML)
        db()->prepare('UPDATE ' . tbl('pages') . ' SET title = ? WHERE id = ?')->execute([(string)$argv[4], (int)$argv[3]]);
        a16_svuota();
        echo "ok\n";
        break;
    case 'impostazione':
        echo (string)get_setting((string)$argv[3], ''), "\n";
        break;
    case 'togli':
        foreach (['accessibilita_controlli', 'accessibilita_pagine'] as $t) db()->exec('DROP TABLE IF EXISTS ' . tbl($t));
        db()->exec('DELETE FROM ' . tbl('settings') . " WHERE setting_key LIKE 'accessibilita\\_%'");
        db()->exec('DELETE FROM ' . tbl('pages') . " WHERE slug REGEXP '^accessibilita(-[0-9]+)?$'");
        a16_svuota();
        echo "ok\n";
        break;
    default:
        fwrite(STDERR, "comando sconosciuto\n");
        exit(2);
}
