<?php
// Per le prove (3.16.0, il sito in più lingue). Mai nel prodotto.
// uso: php prove/lingue-cli.php <cartella CMS> <comando> [argomenti]
//   accendi <en,de>            accende le lingue in più (crea le colonne) e svuota le pagine pronte
//   spegni                     torna a una lingua sola (le traduzioni restano)
//   traduci <pagine|articoli> <slug> <lingua> <titolo> <slug nuovo> [pubblica]   crea la traduzione in bozza (e la pubblica)
//   menu <lingua> <traduce: nome del menu> <nome> <etichetta|slug-pagina;...>     un menu in quella lingua che traduce l'altro
//   header <0|1>               il selettore sopra la testata
//   stato                      stampa la configurazione e i conti
chdir($argv[1]);
require $argv[1] . '/includes/config.php';
require_once $argv[1] . '/includes/db.php';
require_once $argv[1] . '/includes/functions.php';
require_once $argv[1] . '/includes/contenuti.php';
require_once $argv[1] . '/includes/lingue.php';
require_once $argv[1] . '/includes/menu-nav.php';
$cmd = (string)($argv[2] ?? '');
$pp = function () use ($argv) {
    if (is_file($argv[1] . '/includes/pagine-pronte.php')) require_once $argv[1] . '/includes/pagine-pronte.php';
    if (function_exists('pp_svuota')) pp_svuota('prove delle lingue');
};
switch ($cmd) {
    case 'accendi':
        lingue_installa();
        $cfg = lingue_cfg(true);
        lingue_salva_cfg(['principale' => $cfg['principale'], 'extra' => array_values(array_filter(explode(',', (string)$argv[3]))), 'header' => $cfg['header']]);
        $pp();
        echo 'ok ' . implode(',', lingue_extra()), "\n";
        break;
    case 'spegni':
        lingue_salva_cfg(['extra' => []]);
        $pp();
        echo "ok\n";
        break;
    case 'header':
        lingue_salva_cfg(['header' => (bool)(int)$argv[3]]);
        $pp();
        echo "ok\n";
        break;
    case 'traduci':
        [$tipo, $slug, $lingua, $titolo, $slugNuovo] = array_slice($argv, 3, 5);
        $tab = $tipo === 'pagine' ? 'pages' : 'articles';
        $st = db()->prepare('SELECT id FROM ' . tbl($tab) . " WHERE slug = ? AND lingua = ''");
        $st->execute([$slug]);
        $id = (int)$st->fetchColumn();
        if (!$id) { fwrite(STDERR, "non trovato: $slug\n"); exit(2); }
        $nuovo = lingue_crea_traduzione($tipo, $id, $lingua, 'prove', ['title' => $titolo, 'slug' => $slugNuovo]);
        if (($argv[8] ?? '') === 'pubblica') {
            require_once $argv[1] . '/includes/editor.php';
            $p = editor_pagina($nuovo, $tipo);
            $albero = editor_decodifica($p['struttura_bozza'] ?? null) ?? editor_decodifica($p['struttura'] ?? null);
            if ($albero !== null) editor_salva($nuovo, $albero, true, 'prove', 'pubblicata dalle prove', $tipo);
            contenuti_stato_massa($tipo, [$nuovo], 'pubblicato');
        }
        $pp();
        echo $nuovo, "\n";
        break;
    case 'menu':
        [$lingua, $traduce, $nome, $voci] = array_slice($argv, 3, 4);
        $di = 0;
        foreach (menu_tutti() as $m) if ($m['nome'] === $traduce) $di = (int)$m['id'];
        $v = [];
        foreach (array_filter(explode(';', $voci)) as $x) {
            [$et, $rif] = explode('|', $x) + [1 => ''];
            $v[] = ['etichetta' => $et, 'tipo' => $rif === '' ? 'link' : 'pagina', 'rif' => $rif, 'url' => $rif === '' ? '/' . $lingua . '/' : '', 'figli' => []];
        }
        $id = menu_salva(0, $nome, '', $v);
        lingue_menu_imposta($id, $lingua, $di);
        $pp();
        echo $id, "\n";
        break;
    case 'stato':
        echo json_encode(['cfg' => lingue_cfg(true), 'pronto' => lingue_schema_pronto()], JSON_UNESCAPED_UNICODE), "\n";
        break;
    default:
        fwrite(STDERR, "comando sconosciuto\n");
        exit(2);
}
