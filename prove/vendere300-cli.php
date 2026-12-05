<?php
// Aiuti per le prove dei widget per vendere (3.0.0): prove/prova-300-vendere.js e prove/attacchi-300-vendere.js.
// Uso: php prove/vendere300-cli.php <cartella CMS> <comando> [argomenti]
//   pagine                crea le pagine di prova /v-<widget>/ (un widget per pagina, testo d'esempio), /v-tutti/, /v-editor/
//   vetrina               accende la Vetrina con tre prodotti (due semplici, uno con varianti); stampa gli id in JSON
//   statistiche <0|1>     spegne o accende l'addon Statistiche
//   file                  mette un file riservato "guida-prova" in Download; stampa il nome
//   formule <file.json>   valuta un elenco di [formula, valori] con includes/vendere-formula.php; JSON dei risultati
//   invii [slug]          gli ultimi invii dei form di appoggio (o di uno), in JSON
//   buoni                 i buoni regalo in JSON
//   genera <id>           segna pagato e genera un buono
//   pulisci               toglie i limiti dei moduli e dei widget (invii per IP dell'ultima ora) per una prova nuova
//   trova                 i conteggi del Trova il servizio in JSON
//   paypal <id-pagina> <json>  cambia le impostazioni del widget paga_paypal della pagina /v-paypal/ (come l'amministratore)
//   conta                 quanti invii nei form dei widget e quanti buoni, in JSON
//   firma <tipo> <json> [secondi fa]  una configurazione firmata come la firma il widget (per le prove della scadenza)
//   pagina-widget <slug> <tipo> <json>  una pagina /<slug>/ con un solo widget e quelle impostazioni (salvate come l'amministratore)
//   albero <slug>         l'albero pubblicato di una pagina e la bozza, in JSON (due righe)
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = rtrim((string)($argv[1] ?? ''), '/');
require $dir . '/includes/config.php';
require_once $dir . '/includes/editor-controlli.php';
require_once $dir . '/includes/editor.php';
require_once $dir . '/includes/addon.php';
$cmd = (string)($argv[2] ?? '');

function vp_salva(string $slug, string $titolo, array $widget): int {
    $pdo = db();
    $sez = fn(array $w) => ['id' => editor_id(), 'tipo' => 'sezione', 'impostazioni' => [], 'figli' => [['id' => editor_id(), 'tipo' => 'colonna', 'impostazioni' => [], 'figli' => [$w]]]];
    $st = $pdo->prepare('SELECT id FROM ' . tbl('pages') . ' WHERE slug = ?'); $st->execute([$slug]);
    $id = (int)$st->fetchColumn();
    if (!$id) { $pdo->prepare('INSERT INTO ' . tbl('pages') . " (title, slug, status) VALUES (?, ?, 'published')")->execute([$titolo, $slug]); $id = (int)$pdo->lastInsertId(); }
    editor_salva($id, editor_valida(['elementi' => array_map($sez, $widget)]), true, 'prova', 'pagina di prova');
    return $id;
}

function vp_pagine(): array {
    editor_carica_widget_esterni();
    $w = fn(string $t, array $v = []) => editor_widget($t, $v);
    $out = [];
    $vetrina = vv_vetrina();
    $ids = [];
    if ($vetrina) foreach (vt_prodotti(['limite' => 10]) as $p) $ids[] = (string)$p['id'];
    $file = '';
    require_once cms_radice() . '/includes/scaricabili.php';
    foreach (scaricabili_elenco() as $n => $x) if (!empty($x['riservato'])) { $file = $n; break; }
    $sing = array_values(array_filter($ids, fn($i) => !vt_prodotto((int)$i)['varianti']));
    $var = array_values(array_filter($ids, fn($i) => (bool)vt_prodotto((int)$i)['varianti']));
    $pag = [
        'v-preventivo' => ['Preventivo veloce', [$w('preventivo_veloce')]],
        'v-prezzi' => ['Prezzi mensili e annuali', [$w('prezzi_periodo', ['titolo' => 'Scegli il *piano*'])]],
        'v-config' => ['Configuratore', [$w('configuratore')]],
        'v-calc' => ['Calcolatore', [$w('calcolatore'), $w('calcolatore', ['esempio' => 'libero', 'titolo' => 'Calcolo libero', 'formula' => 'se(quantita >= 10; prezzo * quantita * 90%; prezzo * quantita)'])]],
        'v-calc-esempi' => ['Calcolatori d\'esempio', [$w('calcolatore', ['esempio' => 'metri', 'titolo' => 'Quanto pavimento?']), $w('calcolatore', ['esempio' => 'risparmio', 'titolo' => 'Quanto risparmi?']), $w('calcolatore', ['esempio' => 'dosi', 'titolo' => 'Quanta pasta?'])]],
        'v-trova' => ['Trova il servizio', [$w('trova_servizio')]],
        'v-buono' => ['Buono regalo', [$w('buono_regalo')]],
        'v-insieme' => ['Spesso scelti insieme', [$w('scelti_insieme', ['prodotto_1' => $sing[0] ?? '', 'prodotto_2' => $sing[1] ?? '', 'prodotto_3' => $var[0] ?? ''])]],
        'v-config-vetrina' => ['Configuratore della Vetrina', [$w('configuratore', $vetrina ? ['origine' => 'vetrina', 'prodotto_vetrina' => $var[0] ?? ''] : [])]],
        'v-scarica' => ['Scarica la guida', [$w('scarica_email', ['file' => $file])]],
        'v-paypal' => ['Paga', [$w('paga_paypal', ['paypalme' => 'https://paypal.me/bottegarossi']), $w('paga_paypal', ['modo' => 'modulo', 'conto' => 'cassa@bottegarossi.it', 'importo' => '', 'minimo' => '10', 'quantita' => true, 'ritorno_link' => '/grazie/', 'annulla_link' => '/contatti/', 'aspetto' => 'tema', 'titolo' => 'Paga un importo a scelta'])]],
        'v-editor' => ['Pagina vuota per l\'editor', [$w('testo', ['contenuto' => '<p>Pagina per la prova dell\'editor.</p>'])]],
    ];
    foreach ($pag as $slug => [$t, $ws]) $out[$slug] = vp_salva($slug, $t, $ws);
    $tutti = [];
    foreach (['preventivo_veloce', 'prezzi_periodo', 'configuratore', 'calcolatore', 'trova_servizio', 'buono_regalo', 'scelti_insieme', 'scarica_email', 'paga_paypal'] as $t) $tutti[] = $t === 'scelti_insieme' ? $w($t, ['prodotto_1' => $sing[0] ?? '', 'prodotto_2' => $sing[1] ?? '']) : ($t === 'scarica_email' ? $w($t, ['file' => $file]) : ($t === 'paga_paypal' ? $w($t, ['paypalme' => 'https://paypal.me/bottegarossi']) : $w($t)));
    $out['v-tutti'] = vp_salva('v-tutti', 'Tutti i widget per vendere', $tutti);
    return $out;
}

switch ($cmd) {
    case 'pagine':
        require_once $dir . '/includes/vendere-motore.php';
        echo json_encode(vp_pagine()), "\n";
        break;
    case 'vetrina':
        addon_attiva('vetrina', true);
        require_once $dir . '/addon/vetrina/includes/vetrina.php';
        $ids = [];
        foreach ([['nome' => 'Tagliere in rovere', 'prezzo' => '39,00', 'pubblicato' => 1, 'breve' => 'Fatto a mano nella nostra bottega.'],
                  ['nome' => 'Olio per legno', 'prezzo' => '12,50', 'pubblicato' => 1],
                  ['nome' => 'Grembiule da bottega', 'prezzo' => '28,00', 'pubblicato' => 1, 'opzione1' => 'Taglia', 'varianti' => [['valore1' => 'S'], ['valore1' => 'M', 'prezzo' => '30,00'], ['valore1' => 'L', 'scorta' => '0']]]] as $d) {
            $st = db()->prepare('SELECT id FROM ' . tbl('vetrina_prodotti') . ' WHERE nome = ?'); $st->execute([$d['nome']]);
            $id = (int)$st->fetchColumn();
            if ($id) { $ids[] = $id; continue; } // già creato: salvarlo di nuovo aggiungerebbe le varianti un'altra volta
            $ids[] = vt_prodotto_salva(0, $d);
        }
        echo json_encode($ids), "\n";
        break;
    case 'statistiche':
        addon_attiva('statistiche', !empty($argv[3]));
        echo "statistiche ", !empty($argv[3]) ? 'accese' : 'spente', "\n";
        break;
    case 'file':
        require_once $dir . '/includes/scaricabili.php';
        $d = scaricabili_dir_riservati();
        @mkdir($d, 0755, true);
        file_put_contents($d . '/guida-prova.pdf', "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[]/Count 0>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n");
        echo "guida-prova\n";
        break;
    case 'formule':
        require_once $dir . '/includes/vendere-formula.php';
        $out = [];
        foreach (json_decode((string)file_get_contents($argv[3]), true) as [$f, $v]) {
            $r = vv_formula((string)$f, (array)$v);
            $out[] = $r['valore'];
        }
        echo json_encode($out), "\n";
        break;
    case 'invii':
        $slug = (string)($argv[3] ?? '');
        $q = 'SELECT i.*, m.slug FROM ' . tbl('moduli_invii') . ' i JOIN ' . tbl('moduli') . ' m ON m.id = i.modulo_id WHERE m.slug LIKE ? ORDER BY i.id DESC LIMIT 20';
        $st = db()->prepare($q); $st->execute([$slug !== '' ? $slug : 'vendere-%']);
        echo json_encode($st->fetchAll(), JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'buoni':
        require_once $dir . '/includes/vendere-motore.php';
        vv_installa();
        echo json_encode(db()->query('SELECT * FROM ' . tbl('vendere_buoni') . ' ORDER BY id')->fetchAll(), JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'genera':
        require_once $dir . '/includes/vendere-motore.php';
        $e = vv_buono_genera((int)$argv[3], 'prova');
        $b = vv_buono((int)$argv[3]);
        echo json_encode(['errore' => $e, 'codice' => $b['codice'] ?? '', 'url' => $b ? vv_buono_url($b) : ''], JSON_UNESCAPED_SLASHES), "\n";
        break;
    case 'pulisci':
        db()->exec('UPDATE ' . tbl('moduli_invii') . ' SET ip = \'\'');
        try { db()->exec('DELETE FROM ' . tbl('vendere_limiti')); } catch (Throwable $e) {}
        echo "pulito\n";
        break;
    case 'trova':
        require_once $dir . '/includes/vendere-motore.php';
        vv_installa();
        echo json_encode(db()->query('SELECT * FROM ' . tbl('vendere_trova'))->fetchAll(), JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'conta':
        require_once $dir . '/includes/vendere-motore.php';
        vv_installa();
        $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('moduli_invii') . ' i JOIN ' . tbl('moduli') . ' m ON m.id = i.modulo_id WHERE m.slug LIKE ?'); $st->execute(['vendere-%']);
        echo json_encode(['invii' => (int)$st->fetchColumn(), 'buoni' => (int)db()->query('SELECT COUNT(*) FROM ' . tbl('vendere_buoni'))->fetchColumn()]), "\n";
        break;
    case 'firma':
        require_once $dir . '/includes/vendere-motore.php';
        [$b, $f] = vv_firma((string)$argv[3], (array)json_decode((string)$argv[4], true));
        $fa = (int)($argv[5] ?? 0);
        if ($fa) { $c = json_decode(base64_decode($b), true); $c['t'] = time() - $fa; $b = base64_encode((string)json_encode($c, JSON_UNESCAPED_UNICODE)); $f = hash_hmac('sha256', 'vendere|' . $argv[3] . '|' . $b, moduli_segreto()); }
        echo json_encode(['cfg' => $b, 'firma' => $f]), "\n";
        break;
    case 'pagina-widget':
        editor_carica_widget_esterni();
        echo vp_salva((string)$argv[3], 'Prova ' . $argv[3], [editor_widget((string)$argv[4], (array)json_decode((string)$argv[5], true))]), "\n";
        break;
    case 'albero':
        // la struttura pubblicata e la bozza (quella che salva l'editor), una per riga
        $st = db()->prepare('SELECT struttura, struttura_bozza FROM ' . tbl('pages') . ' WHERE slug = ?'); $st->execute([(string)$argv[3]]);
        $r = $st->fetch() ?: ['struttura' => '', 'struttura_bozza' => ''];
        echo (string)$r['struttura'], "\n", (string)$r['struttura_bozza'], "\n";
        break;
    default:
        fwrite(STDERR, "comando sconosciuto\n"); exit(1);
}
