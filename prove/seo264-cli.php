<?php
// Comandi da riga di comando per prova-seo-264.js e per il gruppo 80 degli attacchi (prove/attacchi-seo-264.js). Stampa JSON.
// uso: php prove/seo264-cli.php <cartella CMS> <comando> [argomenti]
//   regole <0|1>                  spegne o accende "Usa le regole delle 1000 parole e dell'1,8%" (seo_salva, come dal pannello)
//   equivalenza [n]               con le regole accese confronta seo_analisi() con il controllo della 2.63.0 (seo264-classica-263.php)
//                                 su n contenuti inventati e su tutti quelli del sito: punteggio, voci, messaggi, numeri
//   moderna                       casi scelti del controllo moderno: le voci che contano e i numeri (Gulpease, lunghezza relativa)
//   articolo <slug> <titolo> [kw] [parole] un articolo pubblicato (oggi) con un testo di [parole] parole; stampa id
//   pagina <slug> <titolo> [kw] [completa] una pagina pubblicata dell'editor con un Titolo e un Testo (completa: con immagine e
//                                 descrizione per Google); stampa id
//   utente-nuovo <nome>           un redattore (password a caso, non serve entrare); stampa id
//   data <tipo> <id>              modificato_il, aggiornato_il, updated_at, sostanza_hash, parole, intenzione, autore_id, revisore_id
//   indietro <tipo> <id> [data]   porta modificato_il (e updated_at) a una data vecchia (predefinita: 400 giorni fa), uscita compresa
//   tecnico <tipo> <id>           riscrive titolo e testo uguali con un UPDATE (come un pacchetto) e fa il controllo della sostanza
//   controlla <tipo> <id>         seo_c_sostanza_controlla di quella riga
//   autore <uid> <json>           autori_salva (stampa l'errore se c'è)
//   profilo <uid>                 il profilo salvato (anche spento)
//   firma <id> <autore> <revisore> autori_articolo_salva
//   simili                        due articoli con quasi lo stesso testo e due con la stessa parola chiave; stampa la concorrenza
//   concorrenza                   seo_c_concorrenza()
//   da-aggiornare                 seo_c_da_aggiornare() con i clic in memoria (seo_c_gsc_clic)
//   gsc <json>                    scrive i clic in memoria (come se arrivassero da Search Console)
//   impostazione <chiave> [v]     legge (o scrive) un'impostazione
//   id <tipo> <slug>              l'id di un contenuto
//   utente <nome>                 l'id di un utente
//   pulisci                       toglie contenuti "s264-*", profili degli autori, impostazioni della prova
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = $argv[1];
require $dir . '/includes/config.php';
require_once $dir . '/includes/sito-seo.php';
require_once $dir . '/includes/contenuti.php';
require_once $dir . '/includes/editor-controlli.php';
require_once $dir . '/includes/editor.php';
require_once $dir . '/includes/seo.php';
require_once $dir . '/includes/seo-contenuti.php';
require_once $dir . '/includes/autori.php';
if (is_file($dir . '/includes/pagine-pronte.php')) require_once $dir . '/includes/pagine-pronte.php';
editor_carica_widget_esterni();
sito_schema_aggiorna();
seo_c_installa(true);
$cmd = $argv[2] ?? '';
$esci = function ($x) { echo json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; exit; };
$svuota = function () { if (function_exists('pp_svuota')) pp_svuota('prova 264'); };
$frasi = ['Il sito deve caricare in fretta anche dal telefono.', 'Un buon titolo dice subito di cosa parla la pagina.', 'Chi cerca un idraulico a Bologna vuole un numero da chiamare.',
    'Le foto leggere aiutano la pagina a comparire prima.', 'Scrivi frasi brevi: si leggono meglio.', 'La descrizione è la promessa che fai a chi cerca.',
    'Google premia i contenuti utili, non quelli lunghi per forza.', 'Una domanda frequente risponde a un dubbio vero del cliente.',
    'Collega le pagine che parlano dello stesso argomento.', 'Aggiorna i contenuti quando cambia qualcosa di importante.',
    'Considerando la complessità intrinseca delle infrastrutture digitali contemporanee, la valutazione preliminare delle prestazioni rappresenta un adempimento imprescindibile per qualsiasi organizzazione professionale.',
    'Il riscaldamento autonomo con caldaia a condensazione riduce i consumi.', 'Prenota un sopralluogo gratuito: veniamo noi da te.'];
$testo = function (int $n, int $seme = 0) use ($frasi): string {
    mt_srand($seme ?: 7); $p = []; $out = '';
    while (count(preg_split('/\s+/', trim(strip_tags($out)))) < $n) {
        $par = [];
        for ($i = 0; $i < mt_rand(2, 4); $i++) $par[] = $frasi[mt_rand(0, count($frasi) - 1)];
        $out .= (mt_rand(0, 4) === 0 ? '<h2>' . rtrim($frasi[mt_rand(0, 9)], '.') . '</h2>' : '') . '<p>' . implode(' ', $par) . '</p>';
    }
    return $out;
};
// Un testo con parole prese a caso da un vocabolario largo: due semi diversi danno testi davvero diversi.
$diverso = function (int $n, int $seme): string {
    $voc = explode(' ', 'casa tetto tubo acqua calda fredda bagno cucina rubinetto perdita guasto chiamata tecnico preventivo prezzo orario sabato domenica notte mattina cliente famiglia condominio palazzo scala cantina caldaia radiatore termosifone valvola pressione bolletta risparmio energia sole pannello pompa calore aria filtro pulizia controllo libretto impianto legge norma sicurezza gas fumo sonda termostato stanza finestra porta muro umidita muffa vernice pavimento piastrella doccia vasca scarico fogna tombino pioggia grondaia giardino irrigazione pozzo cisterna serbatoio misura metro lavoro squadra furgone attrezzi ricambio garanzia fattura bonifico sconto offerta anno mese settimana giorno');
    mt_srand($seme); $out = '';
    while (str_word_count($out) < $n) {
        $f = [];
        for ($i = 0; $i < mt_rand(7, 13); $i++) $f[] = $voc[mt_rand(0, count($voc) - 1)];
        $out .= '<p>' . ucfirst(implode(' ', $f)) . '.</p>';
    }
    return $out;
};
$articolo = function (string $slug, string $titolo, string $kw, string $html, string $tldr = '') {
    $st = db()->prepare('SELECT id FROM ' . tbl('articles') . ' WHERE slug = ?'); $st->execute([$slug]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $vecchio) db()->prepare('DELETE FROM ' . tbl('articles') . ' WHERE id = ?')->execute([$vecchio]);
    return contenuti_salva('articoli', 0, ['title' => $titolo, 'slug' => $slug, 'stato' => 'pubblicato', 'data' => date('Y-m-d', strtotime('-1 day')), 'ora' => '09:00',
        'contenuto' => $html, 'content_format' => 'html', 'keyword_target' => $kw, 'meta_description' => 'Descrizione di prova di ' . $titolo . ': cosa trovi in questo articolo e perché ti serve.', 'tldr' => $tldr], 'prova');
};
switch ($cmd) {
    case 'regole':
        seo_salva('aeo', ['regole_classiche' => ($argv[3] ?? '0') === '1' ? 1 : 0]);
        $esci(['regole_classiche' => (int)(seo_cfg()['aeo']['regole_classiche'] ?? -1), 'classiche' => seo_regole_classiche()]);
    case 'equivalenza':
        require_once __DIR__ . '/seo264-classica-263.php';
        $prima = (int)(seo_cfg()['aeo']['regole_classiche'] ?? 0);
        seo_salva('aeo', ['regole_classiche' => 1]);
        $n = (int)($argv[3] ?? 200);
        $casi = [];
        $kws = ['', 'idraulico a Bologna', 'sito leggero', 'caldaia', 'prenota un sopralluogo', 'foto leggere'];
        for ($i = 0; $i < $n; $i++) {
            mt_srand(1000 + $i);
            $kw = $kws[$i % count($kws)];
            $parole = [20, 80, 300, 700, 1000, 1500, 2300][$i % 7];
            $html = $testo($parole, 1000 + $i);
            if ($kw !== '' && $i % 3 === 0) $html = '<p>' . ucfirst($kw) . ' è il tema di questa pagina.</p>' . $html . '<h2>' . ucfirst($kw) . '</h2><p>Ancora ' . $kw . ' e <a href="/servizi/">i servizi</a> e <a href="https://esempio.it/">fuori</a>. <img src="/x.jpg" alt="' . ($i % 2 ? $kw : '') . '"></p>';
            $casi[] = [
                'title' => ($i % 4 === 0 && $kw !== '' ? ucfirst($kw) . ': ' : '') . 'Titolo di prova numero ' . $i . str_repeat(' lungo', $i % 12),
                'slug' => $kw !== '' && $i % 2 ? str_replace(' ', '-', $kw) : 'prova-' . $i,
                'seo_title' => $i % 5 === 0 ? 'Titolo per Google ' . $kw : '', 'meta_description' => $i % 3 ? str_repeat('Descrizione ' . $kw . ' ', 1 + $i % 15) : '',
                'seo_description' => $i % 7 === 0 ? 'Altra descrizione' : '', 'keyword_target' => $kw, 'keywords_secondarie' => $i % 2 ? 'caldaia, foto, sito' : '',
                'contenuto' => $i % 9 === 0 ? strip_tags(str_replace('</p>', "\n\n", $html)) : $html, 'content_format' => $i % 9 === 0 ? 'markdown' : 'html',
                'immagine' => $i % 2 ? '/uploads/x.jpg' : '', 'immagine_alt' => $i % 4 ? $kw : '', 'tldr' => $i % 3 === 0 ? $testo(50, $i) : '',
                'faq' => $i % 4 === 1 ? json_encode([['domanda' => 'Quanto costa ' . $kw . '?', 'risposta' => 'Dipende.'], ['domanda' => 'Dove?', 'risposta' => 'A Bologna.']]) : '',
                'type' => ['cluster', 'pillar', ''][$i % 3], 'tipo_contenuto' => $i % 2 ? 'articoli' : 'pagine', 'id' => 0, 'intenzione' => $i % 2 ? 'informativa' : '',
            ];
        }
        foreach (['articoli' => 'articles', 'pagine' => 'pages'] as $tipo => $tab) {
            foreach (db()->query('SELECT * FROM ' . tbl($tab) . ' WHERE cestino IS NULL')->fetchAll() as $r) {
                $r['contenuto'] = $tipo === 'pagine' ? (string)($r['html'] ?? '') : (string)($r['content'] ?? '');
                $r['tipo_contenuto'] = $tipo;
                $casi[] = $r;
            }
        }
        $uguali = 0; $diversi = [];
        foreach ($casi as $k => $c) {
            $a = seo_analisi($c); $b = seo_analisi_263($c);
            if (json_encode($a) === json_encode($b)) $uguali++;
            elseif (count($diversi) < 3) $diversi[] = ['caso' => $k, 'ora' => $a, '263' => $b];
        }
        $dispatch = seo_analisi($casi[0]);
        seo_salva('aeo', ['regole_classiche' => $prima]);
        $esci(['casi' => count($casi), 'uguali' => $uguali, 'diversi' => $diversi, 'dati_sito' => count($casi) - $n, 'regole_dopo' => $prima]);
    case 'moderna':
        $prima = (int)(seo_cfg()['aeo']['regole_classiche'] ?? 0);
        seo_salva('aeo', ['regole_classiche' => 0]);
        $semplice = '<p>Il tuo sito deve essere leggero. Le pagine si aprono in fretta. Chi legge trova subito quello che cerca. Scrivi frasi brevi e chiare.</p>';
        $difficile = '<p>' . str_repeat('Considerando la complessità intrinseca delle infrastrutture digitali contemporanee, la valutazione preliminare delle prestazioni rappresenta un adempimento imprescindibile per qualsiasi organizzazione professionale caratterizzata da elevata articolazione. ', 6) . '</p>';
        $base = ['slug' => 'idraulico-bologna', 'keyword_target' => 'idraulico a Bologna', 'meta_description' => 'Idraulico a Bologna: interventi rapidi, preventivo gratuito e assistenza anche nel fine settimana per guasti e caldaie.', 'tipo_contenuto' => 'articoli', 'id' => 0];
        $voci = fn($a) => array_combine(array_column($a['voci'], 'chiave'), array_column($a['voci'], 'stato'));
        $testi = fn($a) => implode(' | ', array_column($a['voci'], 'testo'));
        $kwSi = seo_analisi($base + ['title' => 'Idraulico a Bologna: pronto intervento', 'contenuto' => '<p>Cerchi un idraulico a Bologna? ' . strip_tags($semplice) . '</p>' . $testo(300, 3)]);
        $kwNo = seo_analisi($base + ['title' => 'Pronto intervento in città', 'contenuto' => $testo(300, 3)]);
        $fac = seo_analisi($base + ['title' => 'Idraulico a Bologna', 'contenuto' => $semplice . $testo(200, 5)]);
        $dif = seo_analisi($base + ['title' => 'Idraulico a Bologna', 'contenuto' => $difficile]);
        $corto = seo_analisi($base + ['title' => 'Idraulico a Bologna', 'contenuto' => '<p>Idraulico a Bologna. ' . $testo(40, 9) . '</p>']);
        $info = seo_analisi($base + ['title' => 'Idraulico a Bologna', 'contenuto' => $testo(300, 3), 'intenzione' => 'locale']);
        seo_salva('aeo', ['regole_classiche' => $prima]);
        $esci([
            'regole' => $kwSi['regole'] ?? '', 'kw_titolo_si' => $voci($kwSi)['kw_titolo'] ?? '', 'kw_titolo_no' => $voci($kwNo)['kw_titolo'] ?? '',
            'kw_apertura_si' => $voci($kwSi)['kw_apertura'] ?? '', 'kw_apertura_no' => $voci($kwNo)['kw_apertura'] ?? '',
            'gulpease_facile' => $fac['gulpease']['indice'] ?? null, 'gulpease_difficile' => $dif['gulpease']['indice'] ?? null,
            'leggibilita_facile' => $voci($fac)['leggibilita'] ?? '', 'leggibilita_difficile' => $voci($dif)['leggibilita'] ?? '',
            'lunghezza_corto' => $voci($corto)['lunghezza'] ?? '', 'lunghezza_testo_corto' => array_values(array_filter($corto['voci'], fn($v) => $v['chiave'] === 'lunghezza'))[0]['testo'] ?? '',
            'intenzione' => $voci($info)['intenzione'] ?? '', 'intenzione_testo' => array_values(array_filter($info['voci'], fn($v) => $v['chiave'] === 'intenzione'))[0]['testo'] ?? '',
            'testi_kwSi' => $testi($kwSi), 'punteggio_kwSi' => $kwSi['punteggio'], 'punteggio_kwNo' => $kwNo['punteggio'],
            'mille_o_densita' => (int)preg_match('/1000 parole|1\.000 parole|1,8\s?%|densità/u', $testi($kwSi) . $testi($kwNo) . $testi($fac) . $testi($corto)),
            'chiavi' => array_keys($voci($kwSi)),
        ]);
    case 'articolo':
        $id = $articolo($argv[3], $argv[4], $argv[5] ?? '', $testo((int)($argv[6] ?? 300), crc32($argv[3]) % 1000 + 1));
        $svuota();
        $esci(['id' => $id, 'percorso' => '/' . $argv[3] . '/']);
    case 'pagina':
        $slug = $argv[3];
        db()->prepare('DELETE FROM ' . tbl('pages') . ' WHERE slug = ?')->execute([$slug]);
        $id = contenuti_salva('pagine', 0, ['title' => $argv[4], 'slug' => $slug, 'stato' => 'pubblicato', 'contenuto' => '', 'keyword_target' => $argv[5] ?? ''], 'prova');
        editor_salva($id, editor_valida(['elementi' => [editor_sezione([editor_widget('titolo', ['titolo' => $argv[4]])]), editor_sezione([editor_widget('testo', ['contenuto' => $testo(250, $id)])])]]), true, 'prova', '', 'pagine');
        if (($argv[6] ?? '') === 'completa') db()->prepare('UPDATE ' . tbl('pages') . ' SET immagine_url = ?, seo_description = ? WHERE id = ?')->execute(['/uploads/prova-264.jpg', 'Una descrizione completa per Google: cosa trovi in questa pagina di prova e perché ti serve davvero.', $id]);
        $svuota();
        $esci(['id' => $id, 'percorso' => '/' . $slug . '/']);
    case 'data':
        $tab = seo_c_tab($argv[3]);
        $c = 'modificato_il, aggiornato_il, updated_at, sostanza_hash, parole, intenzione' . ($tab === 'articles' ? ', autore_id, revisore_id' : '');
        $st = db()->prepare("SELECT $c FROM " . tbl($tab) . ' WHERE id = ?'); $st->execute([(int)$argv[4]]);
        $esci($st->fetch() ?: ['errore' => 'non trovato']);
    case 'indietro':
        $tab = seo_c_tab($argv[3]); $d = $argv[5] ?? date('Y-m-d H:i:s', strtotime('-400 days'));
        $usc = $tab === 'pages' ? 'publish_at = ?, created_at = ?' : 'publish_date = DATE(?), publish_time = TIME(?), created_at = ?';
        $v = $tab === 'pages' ? [$d, $d] : [$d, $d, $d];
        db()->prepare('UPDATE ' . tbl($tab) . " SET modificato_il = ?, updated_at = ?, aggiornato_il = NULL, $usc WHERE id = ?")->execute(array_merge([$d, $d], $v, [(int)$argv[4]]));
        $svuota();
        $esci(['ok' => true, 'data' => $d]);
    case 'tecnico':
        $tab = seo_c_tab($argv[3]); $id = (int)$argv[4];
        $col = $tab === 'pages' ? 'html' : 'content';
        db()->prepare('UPDATE ' . tbl($tab) . " SET title = title, $col = CONCAT($col, ''), robots = IF(robots = 'noindex', '', 'noindex'), updated_at = NOW() WHERE id = ?")->execute([$id]);
        db()->prepare('UPDATE ' . tbl($tab) . " SET robots = IF(robots = 'noindex', '', 'noindex') WHERE id = ?")->execute([$id]); // torna com'era
        $n = seo_c_sostanza_controlla($tab, $id);
        $svuota();
        $esci(['controllate' => $n]);
    case 'controlla':
        $esci(['controllate' => seo_c_sostanza_controlla(seo_c_tab($argv[3]), (int)$argv[4])]);
    case 'autore':
        try { autori_salva((int)$argv[3], json_decode((string)$argv[4], true) ?: []); } catch (Throwable $e) { $esci(['errore' => $e->getMessage()]); }
        $svuota();
        $esci(['ok' => true, 'profilo' => autori_tutti(false, true)[(int)$argv[3]] ?? null]);
    case 'profilo':
        $esci(['profilo' => autori_tutti(false, true)[(int)$argv[3]] ?? null]);
    case 'firma':
        autori_articolo_salva((int)$argv[3], (int)$argv[4], (int)($argv[5] ?? 0));
        $svuota();
        $esci(['ok' => true]);
    case 'simili':
        $base = $testo(400, 77);
        $a = $articolo('s264-gemello-a', 'Come scegliere la caldaia giusta', 'scegliere la caldaia giusta', $base);
        $b = $articolo('s264-gemello-b', 'Scegliere la caldaia: la guida', 'guida alla scelta della caldaia', $base . '<p>Una riga in più alla fine.</p>');
        $c = $articolo('s264-kw-a', 'Idraulico a Bologna centro', 'Idraulico a Bologna', $diverso(300, 11));
        $d = $articolo('s264-kw-b', 'Pronto intervento idraulico', 'idraulico a bologna', $diverso(300, 12));
        $svuota();
        $esci(['ids' => [$a, $b, $c, $d], 'concorrenza' => seo_c_concorrenza()]);
    case 'concorrenza':
        $esci(seo_c_concorrenza());
    case 'da-aggiornare':
        $esci(seo_c_da_aggiornare(seo_c_gsc_clic()));
    case 'gsc':
        save_setting('seo_c_gsc_clic', json_encode(['quando' => time(), 'pagine' => json_decode((string)$argv[3], true) ?: []], JSON_UNESCAPED_SLASHES));
        $esci(['ok' => true]);
    case 'impostazione':
        if (isset($argv[4])) save_setting($argv[3], $argv[4]);
        $esci([$argv[3] => get_setting($argv[3])]);
    case 'utente-nuovo':
        db()->prepare('DELETE FROM ' . tbl('users') . ' WHERE username = ?')->execute([$argv[3]]);
        db()->prepare('INSERT INTO ' . tbl('users') . " (username, email, display_name, role, password_hash) VALUES (?, ?, ?, 'editor', ?)")->execute([$argv[3], $argv[3] . '@esempio.it', $argv[3], password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT)]);
        $esci(['id' => (int)db()->lastInsertId()]);
    case 'utente':
        $st = db()->prepare('SELECT id FROM ' . tbl('users') . ' WHERE username = ?'); $st->execute([$argv[3]]);
        $esci(['id' => (int)$st->fetchColumn()]);
    case 'id':
        $st = db()->prepare('SELECT id FROM ' . tbl(seo_c_tab($argv[3])) . ' WHERE slug = ? ORDER BY id DESC LIMIT 1'); $st->execute([$argv[4]]);
        $esci(['id' => (int)$st->fetchColumn()]);
    case 'pulisci':
        db()->exec('DELETE FROM ' . tbl('articles') . " WHERE slug LIKE 's264-%'");
        db()->exec('DELETE FROM ' . tbl('pages') . " WHERE slug LIKE 's264-%'");
        db()->exec('DELETE FROM ' . tbl('redirect') . " WHERE da LIKE '/s264-%'");
        db()->exec('DELETE FROM ' . tbl('autori'));
        db()->exec('DELETE FROM ' . tbl('users') . " WHERE username = 'revisore264' OR username LIKE 'autore264%'");
        db()->exec('DELETE FROM ' . tbl('settings') . " WHERE setting_key = 'seo_c_gsc_clic'");
        seo_salva('aeo', ['regole_classiche' => 0]);
        $svuota();
        $esci(['ok' => true]);
}
$esci(['errore' => 'comando sconosciuto']);
