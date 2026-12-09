<?php
/**
 * 3.5.0: i dati per prova-350-widget.js, attacchi-350-w.js e le schermate del capitolo 57 (Cerca negli articoli e Pulsanti
 * delle categorie). Nomi inventati, articoli credibili in quattro categorie.
 *
 * uso: php prove/cerca350-cli.php <cartella CMS> <comando>
 *   semina        quattro categorie, quattordici articoli pubblicati, più quelli che non devono uscire mai: una bozza, uno
 *                 programmato nel futuro, uno escluso da Google (noindex) e, con l'addon Area riservata, uno "solo per i membri"
 *                 (tutti con la parola "zucchine" nel titolo); "semina senza-membri" lascia spento l'addon e non mette l'articolo escluso da Google (per le schermate). Le pagine /cerca-prova/ (Cerca negli articoli),
 *                 /filtro-prova/ (Pulsanti delle categorie con conteggio e Griglia di articoli a numeri, 3 per pagina) e
 *                 /filtro-collegato/ (due griglie: i pulsanti collegati alla seconda con l'ID "seconda", "Carica altri").
 *   pagina-demo   per le schermate del manuale: /blog-cerca/ con il titolo, la ricerca, i pulsanti e la griglia
 *   cattiva       per gli attacchi: una categoria con il nome che prova a iniettare codice (slug p350x) e un articolo dentro
 *   pulisci       toglie articoli, categorie, tag e pagine della prova
 *   svuota        svuota le pagine pronte (dopo aver copiato file nuovi sul sito di prova)
 *   tentativi     svuota i tentativi (limiti di velocità) della tabella sicurezza_tentativi
 *   contenuto <slug>   stampa l'albero dell'editor di una pagina (per le prove)
 * 3.5.1 (prova-351.js, attacchi-351.js, schermate del capitolo 57):
 *   semina-351    dopo "semina": /filtro-ultimi/ (Pulsanti delle categorie con conteggio e Ultimi articoli, 12, senza "Solo i pillar"),
 *                 /ultimi-solo/ (Ultimi articoli senza i pulsanti), la pagina "Zucchine dell'orto: chi siamo" (una pagina che la
 *                 ricerca trova) e trentacinque articoli "Ricetta della settimana N" (per la paginazione dei risultati)
 *   blog-editor [aspetto] [colonne] [tipo]   la pagina Blog fatta con l'editor: titolo e Griglia di articoli (tipo griglia, di partenza:
 *                 aspetto compatto, 2 colonne, proporzioni 4/3) oppure Ultimi articoli (tipo articoli, 9 per pagina)
 *   blog-classico la pagina Blog torna com'era prima di blog-editor
 */
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = $argv[1] ?? '';
$cmd = $argv[2] ?? '';
if ($dir === '' || $cmd === '') { fwrite(STDERR, "uso: cerca350-cli.php <cartella CMS> semina|pagina-demo|pulisci|tentativi\n"); exit(2); }
require $dir . '/includes/config.php';
require_once $dir . '/includes/editor-controlli.php';
require_once $dir . '/includes/editor.php';
editor_carica_widget_esterni();
$esci = function ($x) { echo json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; exit; };
$pdo = db();
$art = tbl('articles'); $cat = tbl('categories'); $tag = tbl('tags'); $pag = tbl('pages');

const CATEGORIE = ['ricette' => 'Ricette', 'orto' => 'Orto e giardino', 'viaggi' => 'Viaggi in Italia', 'casa' => 'Casa e risparmio'];
// [titolo, categoria, tag, riassunto, giorni fa]
const ARTICOLI = [
    ['Pasta con le zucchine in quindici minuti', 'ricette', 'veloci', 'La ricetta della domenica sera: zucchine, menta e pecorino, pronta prima che bolla l\'acqua del secondo giro.', 2],
    ['Il pane fatto in casa senza impastatrice', 'ricette', 'forno', 'Farina, acqua, sale e lievito: i passi per una pagnotta croccante con le mani e un forno di casa.', 4],
    ['Torta di mele della nonna, la versione leggera', 'ricette', 'dolci', 'Meno zucchero e un cucchiaio di yogurt: la torta resta morbida per tre giorni sotto una campana di vetro.', 6],
    ['Risotto alla zucca: il segreto della mantecatura', 'ricette', 'autunno', 'Brodo caldo, burro freddo e due minuti di riposo: così il risotto diventa cremoso senza panna.', 9],
    ['Pomodori sul balcone: cosa piantare a maggio', 'orto', 'balcone', 'Vasi da trenta centimetri, terriccio buono e sole al mattino: le varietà che danno frutti anche in città.', 3],
    ['Basilico che non muore: cinque errori da evitare', 'orto', 'erbe', 'Troppa acqua, poca luce e fiori lasciati crescere: cosa fare perché il basilico arrivi fino a ottobre.', 8],
    ['Compost in cortile senza cattivi odori', 'orto', 'risparmio', 'Il giusto equilibrio fra scarti verdi e secchi trasforma la buccia delle zucchine in terra per l\'orto.', 12],
    ['Il potatore principiante: rose e ortensie', 'orto', 'fiori', 'Quando tagliare, dove tagliare e con quali forbici: la potatura spiegata a chi comincia oggi.', 15],
    ['Un weekend a Matera, fra sassi e forni a legna', 'viaggi', 'weekend', 'Due giorni a piedi fra i rioni, il pane di grano duro e un tramonto dal belvedere.', 5],
    ['Le colline del Prosecco in bicicletta', 'viaggi', 'bicicletta', 'Un anello di quaranta chilometri fra vigne e borghi, con le soste giuste per una merenda.', 10],
    ['Sardegna in autunno: spiagge vuote e sagre', 'viaggi', 'autunno', 'Ottobre è il mese migliore: acqua ancora calda, prezzi bassi e le feste dei paesi dell\'interno.', 14],
    ['Bollette più leggere con tre abitudini', 'casa', 'risparmio', 'Lavatrice piena, luci a basso consumo e termostato a venti gradi: quanto si risparmia davvero in un anno.', 7],
    ['Armadio in ordine con il metodo delle scatole', 'casa', 'ordine', 'Una scatola per stagione e un\'etichetta grande: in un pomeriggio l\'armadio torna a respirare.', 11],
    ['Detersivi fatti in casa: cosa funziona davvero', 'casa', 'risparmio', 'Aceto, bicarbonato e sapone di Marsiglia: le ricette provate e quelle da lasciare perdere.', 16],
];

function salva_pagina(PDO $pdo, string $pag, string $slug, string $titolo, array $sezioni): int {
    $st = $pdo->prepare("SELECT id FROM $pag WHERE slug = ?"); $st->execute([$slug]); $id = (int)$st->fetchColumn();
    if (!$id) { $pdo->prepare("INSERT INTO $pag (title, slug, status, publish_at) VALUES (?, ?, 'published', NOW())")->execute([$titolo, $slug]); $id = (int)$pdo->lastInsertId(); }
    editor_salva($id, editor_valida(['elementi' => $sezioni]), true, 'prova', 'pagina di prova 3.5.0');
    return $id;
}
$w = function (string $t, array $imp = []) { $x = editor_widget($t); $x['impostazioni'] = array_replace($x['impostazioni'], $imp); return $x; };
$sez = fn(array ...$ws) => ['id' => editor_id(), 'tipo' => 'sezione', 'impostazioni' => [], 'figli' => [['id' => editor_id(), 'tipo' => 'colonna', 'impostazioni' => [], 'figli' => $ws]]];

function pulisci(PDO $pdo, string $art, string $cat, string $tag, string $pag): void {
    $pdo->exec("DELETE FROM $art WHERE slug LIKE 'p350-%'");
    $pdo->exec("DELETE FROM $cat WHERE slug IN ('" . implode("','", array_keys(CATEGORIE)) . "', 'p350x')");
    $pdo->exec("DELETE FROM $tag WHERE slug LIKE 'p350-%'");
    $pdo->exec("DELETE FROM $pag WHERE slug IN ('cerca-prova', 'filtro-prova', 'filtro-collegato', 'blog-cerca', 'filtro-ultimi', 'ultimi-solo', 'p351-chi-siamo')");
}

switch ($cmd) {
    case 'pulisci':
        pulisci($pdo, $art, $cat, $tag, $pag);
        $esci(['pulito' => true]);
    case 'cattiva':
        $pdo->exec("DELETE FROM $cat WHERE slug = 'p350x'");
        $pdo->exec("DELETE FROM $art WHERE slug = 'p350-cattivo'");
        $pdo->prepare("INSERT INTO $cat (slug, name, description, sort_order) VALUES ('p350x', ?, '', 99)")->execute(['<img src=x onerror="window.__w350=1">Cattiva']);
        $pdo->prepare("INSERT INTO $art (title, slug, status, publish_date, publish_time, content, content_format, excerpt, category, categorie, tag_slugs, tags, robots)
            VALUES (?, 'p350-cattivo', 'published', CURDATE(), '07:00:00', '<p>x</p>', 'html', ?, 'p350x', 'p350x', '', '', '')")
            ->execute(['Fragole <script>window.__w350=2</script> cattive', 'Riassunto <img src=x onerror="window.__w350=3"> fragole']);
        $esci(['cattiva' => true]);
    case 'svuota':
        require_once $dir . '/includes/pagine-pronte.php';
        pp_svuota('prova 3.5.0');
        $esci(['svuotate' => true]);
    case 'tentativi':
        try { $pdo->exec('DELETE FROM ' . tbl('sicurezza_tentativi') . " WHERE chiave LIKE 'limite:articoli:%'"); } catch (Throwable $e) {}
        $esci(['tentativi' => 'svuotati']);
    case 'semina':
        pulisci($pdo, $art, $cat, $tag, $pag);
        $i = 10;
        foreach (CATEGORIE as $s => $n) $pdo->prepare("INSERT INTO $cat (slug, name, description, sort_order) VALUES (?, ?, '', ?)")->execute([$s, $n, $i++]);
        $tagFatti = [];
        $ins = $pdo->prepare("INSERT INTO $art (title, slug, status, publish_date, publish_time, content, content_format, excerpt, category, categorie, tag_slugs, tags, robots)
            VALUES (?, ?, ?, DATE_SUB(CURDATE(), INTERVAL ? DAY), '08:00:00', ?, 'html', ?, ?, ?, ?, ?, ?)");
        $slug = fn(string $t) => 'p350-' . trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $t) ?: $t)), '-');
        foreach (ARTICOLI as [$t, $c, $g, $r, $gg]) {
            $ts = 'p350-' . $g;
            if (!isset($tagFatti[$ts])) { $pdo->prepare("INSERT INTO $tag (slug, name) VALUES (?, ?)")->execute([$ts, ucfirst($g)]); $tagFatti[$ts] = true; }
            $ins->execute([$t, $slug($t), 'published', $gg, '<p>' . $r . '</p>', $r, $c, $c, $ts, ucfirst($g), '']);
        }
        // Quelli che non devono uscire mai.
        $ins->execute(['Bozza segreta con le zucchine ripiene', 'p350-bozza-zucchine', 'draft', 1, '<p>Bozza.</p>', 'Una bozza che nessuno deve vedere.', 'ricette', 'ricette', '', '', '']);
        $ins->execute(['Zucchine del futuro, articolo programmato', 'p350-futuro-zucchine', 'scheduled', -30, '<p>Futuro.</p>', 'Esce fra un mese.', 'ricette', 'ricette', '', '', '']);
        if (($argv[3] ?? '') !== 'senza-membri') $ins->execute(['Zucchine escluse da Google', 'p350-escluso-zucchine', 'published', 3, '<p>Escluso.</p>', 'Un articolo con noindex.', 'ricette', 'ricette', '', '', 'noindex']);
        $riservato = false;
        if (($argv[3] ?? '') === 'senza-membri') {
            // Per le schermate: niente addon Area riservata (la tavolozza resta come su un sito appena installato).
            require_once $dir . '/includes/addon.php';
            addon_scrivi(array_values(array_diff(cms_addon_attivi(), ['membri'])));
        } elseif (is_dir($dir . '/addon/membri')) {
            require_once $dir . '/includes/addon.php';
            addon_scrivi(array_values(array_unique(array_merge(cms_addon_attivi(), ['membri']))));
            $def = require $dir . '/addon/membri/modulo.php';
            if (isset($def['installa'])) ($def['installa'])();
            require_once $dir . '/addon/membri/includes/membri.php';
            $ins->execute(['Zucchine solo per i membri', 'p350-membri-zucchine', 'published', 2, '<p>Riservato.</p>', 'Solo per chi è entrato.', 'ricette', 'ricette', '', '', '']);
            membri_riservato_imposta('articles', (int)$pdo->lastInsertId(), true);
            $riservato = true;
        }
        $griglia = ['quanti' => 60, 'paginazione' => 'numeri', 'per_pagina' => 3, 'escludi_corrente' => false, 'meta_categoria' => true];
        salva_pagina($pdo, $pag, 'cerca-prova', 'Cerca prova', [
            $sez($w('titolo', ['testo' => 'Cerca negli articoli', 'livello' => 'h1'])),
            $sez($w('cerca_articoli', ['etichetta' => 'Cerca fra i consigli', 'quanti' => 5, 'lettere' => 2, 'mostra_riassunto' => true])),
        ]);
        salva_pagina($pdo, $pag, 'filtro-prova', 'Filtro prova', [
            $sez($w('titolo', ['testo' => 'Gli articoli per categoria', 'livello' => 'h1'])),
            $sez($w('filtro_categorie', ['conteggio' => true]), $w('griglia_contenuti', $griglia)),
        ]);
        $seconda = $w('griglia_contenuti', ['quanti' => 60, 'paginazione' => 'altri', 'per_pagina' => 2, 'escludi_corrente' => false]);
        $seconda['impostazioni']['ancora'] = 'seconda';
        salva_pagina($pdo, $pag, 'filtro-collegato', 'Filtro collegato', [
            $sez($w('titolo', ['testo' => 'Due griglie', 'livello' => 'h1'])),
            $sez($w('griglia_contenuti', ['quanti' => 3, 'escludi_corrente' => false, 'categoria' => 'viaggi'])),
            $sez($w('filtro_categorie', ['collega' => 'seconda', 'forma' => 'sottolineato', 'quali' => 'scelte', 'scelte' => [['categoria' => 'orto'], ['categoria' => 'casa']], 'tutte_testo' => 'Tutto']), $seconda),
        ]);
        $esci(['categorie' => count(CATEGORIE), 'articoli' => count(ARTICOLI), 'riservato' => $riservato]);
    case 'pagina-demo':
        $grigliaDemo = $w('griglia_contenuti', ['quanti' => 60, 'paginazione' => 'numeri', 'per_pagina' => 6, 'escludi_corrente' => false]);
        $grigliaDemo['impostazioni']['ancora'] = 'articoli';
        $idDemo = salva_pagina($pdo, $pag, 'blog-cerca', 'Il nostro blog', [
            $sez($w('titolo', ['testo' => 'Idee e consigli dalla Bottega Rossi', 'livello' => 'h1', 'sottotitolo' => 'Ricette, orto, viaggi e casa: cerca un argomento o scegli una categoria.'])),
            $sez($w('cerca_articoli', ['etichetta' => 'Cerca negli articoli', 'segnaposto' => 'Per esempio: zucchine', 'quanti' => 5, 'mostra_riassunto' => false])),
            $sez($w('filtro_categorie', ['conteggio' => true, 'collega' => 'articoli']), $grigliaDemo),
        ]);
        $esci(['pagina' => '/blog-cerca/', 'id' => $idDemo]);
    case 'semina-351':
        $pdo->exec("DELETE FROM $art WHERE slug LIKE 'p350-ricetta-settimana-%'");
        $ins = $pdo->prepare("INSERT INTO $art (title, slug, status, publish_date, publish_time, content, content_format, excerpt, category, categorie, tag_slugs, tags, robots)
            VALUES (?, ?, 'published', DATE_SUB(CURDATE(), INTERVAL ? DAY), '09:00:00', ?, 'html', ?, 'ricette', 'ricette', '', '', '')");
        for ($n = 1; $n <= 35; $n++) $ins->execute(['Ricetta della settimana ' . $n, 'p350-ricetta-settimana-' . $n, 20 + $n, '<p>Una ricetta facile.</p>', 'Una ricetta facile per la cena, numero ' . $n . '.']);
        salva_pagina($pdo, $pag, 'filtro-ultimi', 'Filtro ultimi', [
            $sez($w('titolo', ['testo' => 'Gli ultimi articoli per categoria', 'livello' => 'h1'])),
            $sez($w('filtro_categorie', ['conteggio' => true]), $w('articoli', ['numero' => 12, 'solo_pillar' => false])),
        ]);
        salva_pagina($pdo, $pag, 'ultimi-solo', 'Ultimi solo', [
            $sez($w('titolo', ['testo' => 'Ultimi articoli senza pulsanti', 'livello' => 'h1'])),
            $sez($w('articoli', ['numero' => 6, 'solo_pillar' => false])),
        ]);
        $st = $pdo->prepare("SELECT id FROM $pag WHERE slug = 'p351-chi-siamo'"); $st->execute();
        if (!$st->fetchColumn()) $pdo->prepare("INSERT INTO $pag (title, slug, status, publish_at, html, tldr) VALUES (?, 'p351-chi-siamo', 'published', NOW(), ?, ?)")
            ->execute(['Zucchine dell\'orto: chi siamo', '<p>La Bottega Rossi coltiva zucchine e pomodori.</p>', 'Chi coltiva le zucchine della Bottega Rossi e perché.']);
        $esci(['semina-351' => true]);
    case 'blog-editor':
        $aspetto = (string)($argv[3] ?? 'compatto'); $colonne = (int)($argv[4] ?? 2); $tipo = (string)($argv[5] ?? 'griglia');
        $st = $pdo->prepare("SELECT id, struttura, con_editor FROM $pag WHERE slug = 'blog'"); $st->execute(); $b = $st->fetch();
        if (!$b) $esci(['errore' => 'manca la pagina Blog']);
        if (get_setting('p351_blog_prima', null) === null) save_setting('p351_blog_prima', json_encode(['struttura' => (string)$b['struttura'], 'con_editor' => (int)$b['con_editor']]));
        $elenco = $tipo === 'articoli' ? $w('articoli', ['numero' => 9, 'solo_pillar' => false])
            : $w('griglia_contenuti', ['quanti' => 60, 'paginazione' => 'numeri', 'per_pagina' => 9, 'escludi_corrente' => false, 'aspetto' => $aspetto,
                'colonne' => ['d' => $colonne, 't' => min(2, $colonne), 'm' => 1], 'proporzioni' => '4/3', 'meta_categoria' => true]);
        editor_salva((int)$b['id'], editor_valida(['elementi' => [
            $sez($w('titolo', ['testo' => 'Il blog della Bottega Rossi', 'livello' => 'h1'])), $sez($elenco)]]), true, 'prova', 'blog 3.5.1');
        require_once $dir . '/includes/pagine-pronte.php'; pp_svuota('prova 3.5.1');
        $esci(['blog' => 'editor', 'tipo' => $tipo, 'aspetto' => $aspetto, 'colonne' => $colonne]);
    case 'blog-classico':
        $prima = json_decode((string)get_setting('p351_blog_prima', ''), true);
        if (is_array($prima)) {
            $pdo->prepare("UPDATE $pag SET struttura = ?, struttura_bozza = ?, con_editor = ? WHERE slug = 'blog'")->execute([$prima['struttura'], $prima['struttura'], (int)$prima['con_editor']]);
            $pdo->prepare('DELETE FROM ' . tbl('settings') . " WHERE setting_key = 'p351_blog_prima'")->execute();
        }
        require_once $dir . '/includes/pagine-pronte.php'; pp_svuota('prova 3.5.1');
        $esci(['blog' => 'classico']);
    case 'contenuto':
        $st = $pdo->prepare("SELECT struttura FROM $pag WHERE slug = ?"); $st->execute([(string)($argv[3] ?? '')]);
        echo (string)$st->fetchColumn(), "\n"; exit;
}
fwrite(STDERR, "comando sconosciuto\n"); exit(2);
