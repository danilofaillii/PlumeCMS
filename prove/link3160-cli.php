<?php
/**
 * 3.16.0: prepara un sito di prova per prove/prova-3160-link.js e prove/attacchi-3160-link.js (mai nel prodotto).
 * uso: php prove/link3160-cli.php <cartella CMS> <azione> [argomenti]
 *   pagina <slug> <file.json>   pagina pubblicata con i widget del file ([[tipo, impostazioni], ...], uno per sezione); stampa il percorso
 *   struttura <slug>            l'albero della pagina (la bozza se c'è, se no il pubblicato), in JSON
 *   disegna <file.json>         l'HTML dei widget come sul sito (senza tela)
 *   addon <nome> <on|off>       accende o spegne un addon
 *   test <slug>                 un test pubblicato (tipo punteggio) con il pulsante nelle fasce; stampa {id, url}
 *   test-dati <id>              i dati salvati del test (JSON)
 *   test-vista <id> <fascia>    l'HTML del risultato e dell'email per la fascia (basso, medio, alto)
 *   menu <json voci>            sostituisce le voci del menu principale (stampa l'id del menu); le voci passano da menu_salva
 *   menu-voci                   le voci del menu principale (JSON)
 *   popup <json>                crea un popup a campi acceso su tutte le pagine con i campi dati; stampa l'id
 *   popup-leggi <id>            la riga del popup (JSON)
 *   form-leggi <slug>           la riga del form (JSON)
 *   form-leggi-id <id>          la riga del form (JSON)
 *   popup-cancella <id>         elimina il popup
 *   cestina <slug>              mette la pagina nel cestino
 *   form-primo                  l'id del primo form (se non ce n'è nessuno lo crea)
 *   form-grazie <id>            l'HTML della pagina di ringraziamento del form
 *   pulisci                     toglie i popup e le voci di menu lasciati da un giro prima
 *   svuota                      svuota le pagine pronte
 */
[$dir, $azione] = array_pad(array_slice($argv, 1, 2), 2, '');
if ($dir === '' || $azione === '') { fwrite(STDERR, "uso: link3160-cli.php <cartella CMS> <azione> [argomenti]\n"); exit(2); }
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
require_once $dir . '/includes/functions.php';
require_once $dir . '/includes/contenuti.php';
require_once $dir . '/includes/modelli.php';
require_once $dir . '/includes/editor.php';
require_once $dir . '/includes/menu-nav.php';
if (is_file($dir . '/includes/addon.php')) require_once $dir . '/includes/addon.php';
if (is_file($dir . '/includes/pagine-pronte.php')) require_once $dir . '/includes/pagine-pronte.php';
if (function_exists('editor_carica_widget_esterni')) editor_carica_widget_esterni();
$a3 = $argv[3] ?? ''; $a4 = $argv[4] ?? '';

function l16_albero(string $file): array {
    $w = json_decode((string)file_get_contents($file), true);
    if (!is_array($w)) { fwrite(STDERR, "file JSON non valido\n"); exit(2); }
    $sez = [];
    foreach ($w as $x) $sez[] = editor_sezione([editor_widget((string)$x[0], (array)($x[1] ?? []))]);
    return editor_valida(['elementi' => $sez]);
}
function l16_svuota(): void {
    if (function_exists('pp_svuota')) { try { pp_svuota('prova link'); } catch (Throwable $e) {} }
}

switch ($azione) {
    case 'pagina':
        $albero = l16_albero($a4);
        $st = db()->prepare('SELECT id FROM ' . tbl('pages') . ' WHERE slug = ?');
        $st->execute([$a3]);
        $id = (int)$st->fetchColumn();
        if ($id) db()->prepare('UPDATE ' . tbl('pages') . ' SET cestino = NULL WHERE id = ?')->execute([$id]);
        $id = contenuti_salva('pagine', $id, ['title' => ucfirst(str_replace('-', ' ', $a3)), 'slug' => $a3, 'stato' => 'pubblicato', 'data' => date('Y-m-d', time() - 86400), 'ora' => '08:00'], 'prova');
        db()->prepare('UPDATE ' . tbl('pages') . ' SET struttura = ?, struttura_bozza = NULL WHERE id = ?')->execute([editor_json($albero), $id]);
        l16_svuota();
        echo '/' . $a3 . '/', "\n";
        break;
    case 'struttura':
        $st = db()->prepare('SELECT id, struttura, struttura_bozza FROM ' . tbl('pages') . ' WHERE slug = ?');
        $st->execute([$a3]);
        $r = $st->fetch();
        echo json_encode(['id' => (int)($r['id'] ?? 0), 'albero' => json_decode((string)(($r['struttura_bozza'] ?? '') ?: ($r['struttura'] ?? '')), true)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        break;
    case 'disegna':
        $r = editor_disegna(l16_albero($a3), '/prova/', false);
        echo is_array($r) ? ($r['html'] ?? '') : (string)$r;
        break;
    case 'addon':
        $r = addon_attiva($a3, $a4 === 'on');
        echo json_encode($r, JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'test':
        require_once $dir . '/addon/test/includes/test.php';
        test_schema();
        $st = db()->prepare('SELECT id FROM ' . tbl('test_test') . ' WHERE slug = ?');
        $st->execute([$a3]);
        if ($id = (int)$st->fetchColumn()) test_elimina($id);
        $id = test_crea('Prova link', 'punteggio');
        $t = test_leggi($id);
        $d = $t['dati'];
        foreach ($d['fasce'] as $i => $f) { $d['fasce'][$i]['testo'] = '<p>Risultato ' . $f['nome'] . '.</p>'; $d['fasce'][$i]['pulsante_testo'] = 'Scrivimi ' . $f['k']; $d['fasce'][$i]['pulsante_link'] = '/contatti/'; }
        $d['dopo'] = (array)($d['dopo'] ?? []);
        $d['dopo']['solo_email'] = false;
        test_salva($id, ['dati' => $d, 'stato' => 'pubblicato', 'slug' => $a3]);
        $t = test_leggi($id);
        echo json_encode(['id' => $id, 'url' => test_url($t)]), "\n";
        break;
    case 'test-dati':
        require_once $dir . '/addon/test/includes/test.php';
        echo json_encode(test_leggi((int)$a3)['dati'] ?? null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        break;
    case 'test-vista':
        require_once $dir . '/addon/test/includes/test.php';
        require_once $dir . '/addon/test/includes/vista.php';
        $t = test_leggi((int)$a3);
        $tot = ['basso' => 10, 'medio' => 50, 'alto' => 90][$a4] ?? 90;
        $f = null;
        foreach ($t['dati']['fasce'] as $x) if ($x['k'] === $a4) $f = $x;
        $e = ['t' => $tot, 'f' => $a4];
        $link = cms_url_sito() . test_url($t) . 'risultato/';
        $out = ['risultato' => '', 'email' => '', 'pulsante' => test_pulsante_html($f ?: [])];
        try { $out['risultato'] = test_risultato_html($t, $e, $link, ''); } catch (Throwable $x) { $out['risultato'] = 'ERRORE ' . $x->getMessage(); }
        try { $out['email'] = test_email_corpo($t, $e, $link); } catch (Throwable $x) { $out['email'] = 'ERRORE ' . $x->getMessage(); }
        echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        break;
    case 'menu':
        $m = null;
        foreach (menu_tutti() as $x) if (($x['posizione'] ?? '') === 'principale') { $m = $x; break; }
        if (!$m) { fwrite(STDERR, "niente menu principale\n"); exit(1); }
        $voci = json_decode($a3, true);
        $pulite = [];
        foreach ((array)$voci as $v) $pulite[] = (array)$v + ['tipo' => 'link', 'rif' => '', 'classi' => '', 'figli' => []];
        menu_salva((int)$m['id'], (string)$m['nome'], 'principale', $pulite); // menu_salva pulisce le voci come il pannello
        l16_svuota();
        echo (int)$m['id'], "\n";
        break;
    case 'menu-voci':
        echo json_encode(menu_per_posizione('principale')['voci'] ?? null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        break;
    case 'popup':
        require_once $dir . '/includes/popup.php';
        $d = json_decode($a3, true) + ['nome' => 'Prova link', 'attivo' => 1, 'titolo' => 'Popup di prova', 'dove' => 'tutte', 'innesco' => 'secondi', 'valore' => 0, 'frequenza_giorni' => 0];
        echo popup_salva(0, $d), "\n";
        l16_svuota();
        break;
    case 'popup-leggi':
        require_once $dir . '/includes/popup.php';
        echo json_encode(popup_leggi((int)$a3), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        break;
    case 'form-leggi':
        require_once $dir . '/includes/form.php';
        $st = db()->prepare('SELECT id FROM ' . tbl('moduli') . ' WHERE slug = ?');
        $st->execute([$a3]);
        echo json_encode(form_leggi((int)$st->fetchColumn()), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        break;
    case 'popup-cancella':
        require_once $dir . '/includes/popup.php';
        popup_elimina((int)$a3);
        l16_svuota();
        echo "ok\n";
        break;
    case 'form-leggi-id':
        require_once $dir . '/includes/form.php';
        echo json_encode(form_leggi((int)$a3), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        break;
    case 'cestina':
        db()->prepare('UPDATE ' . tbl('pages') . ' SET cestino = NOW() WHERE slug = ?')->execute([$a3]);
        l16_svuota();
        echo "ok\n";
        break;
    case 'form-primo':
        require_once $dir . '/includes/form.php';
        form_schema();
        $fid = (int)db()->query('SELECT id FROM ' . tbl('moduli') . ' ORDER BY id LIMIT 1')->fetchColumn();
        if (!$fid) $fid = form_salva(0, ['nome' => 'Scrivici', 'titolo' => 'Scrivici', 'tipo' => 'generico', 'campi' => [['nome' => 'email', 'etichetta' => 'Email', 'tipo' => 'email', 'obbligatorio' => true]]]); // sito senza form: ne crea uno
        echo $fid, "\n";
        break;
    case 'form-grazie':
        require_once $dir . '/includes/form.php';
        if (is_file($dir . '/sito/viste.php')) require_once $dir . '/sito/viste.php';
        echo form_grazie_html(form_leggi((int)$a3) ?? []), "\n";
        break;
    case 'pulisci':
        // quello che la prova lascia: i popup "Prova link" e le voci del menu verso /l3160 o /g120
        require_once $dir . '/includes/popup.php';
        popup_schema();
        foreach (db()->query("SELECT id FROM " . tbl('popup') . " WHERE nome IN ('Prova link', 'Gruppo 120')")->fetchAll() as $r) popup_elimina((int)$r['id']);
        foreach (menu_tutti() as $m) {
            $voci = array_values(array_filter($m['voci'], fn($x) => !preg_match('~^/(l3160|g120)~', (string)$x['url'])));
            if (count($voci) !== count($m['voci'])) menu_salva((int)$m['id'], (string)$m['nome'], (string)$m['posizione'], $voci);
        }
        l16_svuota();
        echo "ok\n";
        break;
    case 'svuota':
        l16_svuota();
        echo "ok\n";
        break;
    default:
        fwrite(STDERR, "azione sconosciuta\n");
        exit(2);
}
