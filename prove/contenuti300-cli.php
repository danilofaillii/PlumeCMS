<?php
/**
 * 3.0.0, gruppo contenuti: prepara un sito di prova per prove/prova-300-contenuti.js e prove/attacchi-300-contenuti.js (mai nel prodotto).
 * uso: php prove/contenuti300-cli.php <cartella CMS> <azione> [argomenti]
 *   prepara                         file finti (PDF, MP3, CSV nel Download; un audio in uploads/audio), termini del glossario, profilo
 *                                   pubblico dell'utente 1, domande frequenti su una pagina; stampa JSON con i nomi
 *   pagina <slug> <file.json>       pagina pubblicata con i widget del file ([[tipo, impostazioni], ...], uno per sezione); stampa il percorso
 *   articolo <slug> <file.json>     lo stesso per un articolo dell'utente 1
 *   modello-fine <file.json>        i widget nel riquadro "Aggiungi sempre alla fine" degli articoli (pubblicato)
 *   disegna <file.json>             l'HTML dei widget come sul sito (senza tela)
 *   domande                         le domande senza risposta (JSON)
 *   azzera-domande                  svuota le domande e il limite
 *   addon <nome> <on|off>           accende o spegne un addon
 *   numero <fonte>                  il valore di Numeri dal vivo per una voce (senza memoria)
 *   svuota                          svuota le pagine pronte e la memoria dei numeri
 *   robots <slug> <index|noindex> cambia il robots di una pagina
 *   bozza <slug>                    rimette in bozza una pagina
 *   struttura <slug>                l'albero salvato di una pagina (bozza o pubblicato)
 *   id <slug>                       l'id di una pagina
 *   glossario-cattivo <definizione|via> un termine "brodo" con la definizione data (o lo toglie)
 *   togli <slug>                    manda nel cestino la pagina o l'articolo
 *   file <percorso relativo> <base64> scrive un file nel sito (per gli attacchi: audio finti, CSV cattivi)
 */
[$dir, $azione] = array_pad(array_slice($argv, 1, 2), 2, '');
if ($dir === '' || $azione === '') { fwrite(STDERR, "uso: contenuti300-cli.php <cartella CMS> <azione> [argomenti]\n"); exit(2); }
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
require_once $dir . '/includes/functions.php';
require_once $dir . '/includes/contenuti.php';
require_once $dir . '/includes/modelli.php';
require_once $dir . '/includes/editor.php';
if (is_file($dir . '/includes/scaricabili.php')) require_once $dir . '/includes/scaricabili.php';
if (is_file($dir . '/includes/seo-contenuti.php')) require_once $dir . '/includes/seo-contenuti.php';
if (is_file($dir . '/includes/autori.php')) require_once $dir . '/includes/autori.php';
if (is_file($dir . '/includes/addon.php')) require_once $dir . '/includes/addon.php';
if (is_file($dir . '/includes/pagine-pronte.php')) require_once $dir . '/includes/pagine-pronte.php';
if (function_exists('editor_carica_widget_esterni')) editor_carica_widget_esterni();
$a3 = $argv[3] ?? ''; $a4 = $argv[4] ?? '';

/** L'albero dell'editor dai widget del file: una sezione per widget. */
function c300_albero(string $file): array {
    $w = json_decode((string)file_get_contents($file), true);
    if (!is_array($w)) { fwrite(STDERR, "file JSON non valido\n"); exit(2); }
    $sez = [];
    foreach ($w as $x) $sez[] = editor_sezione([editor_widget((string)$x[0], (array)($x[1] ?? []))]);
    return editor_valida(['elementi' => $sez]);
}

/** Crea o aggiorna un contenuto pubblicato con quell'albero. */
function c300_contenuto(string $tipo, string $slug, array $albero): string {
    $tab = $tipo === 'pagine' ? 'pages' : 'articles';
    $st = db()->prepare('SELECT id FROM ' . tbl($tab) . ' WHERE slug = ?');
    $st->execute([$slug]);
    $id = (int)$st->fetchColumn();
    if ($id) db()->prepare('UPDATE ' . tbl($tab) . ' SET cestino = NULL WHERE id = ?')->execute([$id]);
    $id = contenuti_salva($tipo, $id, ['title' => ucfirst(str_replace('-', ' ', $slug)), 'slug' => $slug, 'stato' => 'pubblicato', 'data' => date('Y-m-d', time() - 86400), 'ora' => '08:00'], 'prova');
    db()->prepare('UPDATE ' . tbl($tab) . ' SET struttura = ?, struttura_bozza = NULL WHERE id = ?')->execute([editor_json($albero), $id]);
    if ($tab === 'articles') {
        try { db()->prepare('UPDATE ' . tbl('articles') . ' SET autore_id = 1 WHERE id = ?')->execute([$id]); } catch (Throwable $e) {}
    }
    if (function_exists('sito_mappa_azzera')) sito_mappa_azzera();
    if (function_exists('pp_svuota')) { try { pp_svuota(); } catch (Throwable $e) {} }
    return '/' . $slug . '/';
}

/** Un MP3 vero di qualche secondo (ffmpeg, se c'è) oppure un'intestazione MPEG valida ripetuta. */
function c300_mp3(string $dest, int $secondi): void {
    if (is_file($dest)) return;
    @mkdir(dirname($dest), 0755, true);
    $ff = trim((string)shell_exec('command -v ffmpeg 2>/dev/null'));
    if ($ff !== '') {
        exec(escapeshellarg($ff) . ' -loglevel error -f lavfi -i ' . escapeshellarg('sine=frequency=440:duration=' . $secondi) . ' -ac 1 -ar 22050 -b:a 32k -y ' . escapeshellarg($dest) . ' 2>&1');
        if (is_file($dest) && filesize($dest) > 1000) return;
    }
    file_put_contents($dest, 'ID3' . "\x03\x00\x00\x00\x00\x00\x00" . str_repeat("\xFF\xFB\x90\x64" . str_repeat("\x00", 413), 40 * $secondi));
}

switch ($azione) {
    case 'prepara':
        $sc = function_exists('scaricabili_dir') ? scaricabili_dir() : cms_uploads_dir() . '/scaricabili';
        @mkdir($sc, 0755, true);
        // un PDF di due pagine, scritto a mano
        $pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R 5 0 R]/Count 2>>endobj\n"
            . "3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Contents 4 0 R/Resources<</Font<</F1 7 0 R>>>>>>endobj\n"
            . "4 0 obj<</Length 66>>stream\nBT /F1 28 Tf 72 760 Td (Listino della Trattoria da Anna) Tj ET\nendstream endobj\n"
            . "5 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Contents 6 0 R/Resources<</Font<</F1 7 0 R>>>>>>endobj\n"
            . "6 0 obj<</Length 52>>stream\nBT /F1 20 Tf 72 760 Td (Seconda pagina: i vini) Tj ET\nendstream endobj\n"
            . "7 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
        file_put_contents("$sc/listino-trattoria.pdf", $pdf);
        c300_mp3("$sc/puntata-uno.mp3", 20);
        c300_mp3(cms_uploads_dir() . '/audio/sigla-trattoria.mp3', 12);
        $csv = "Piatto;Categoria;Prezzo;Coperti\n";
        $cat = ['Primi', 'Secondi', 'Contorni', 'Dolci'];
        for ($i = 1; $i <= 120; $i++) $csv .= 'Piatto numero ' . $i . ';' . $cat[$i % 4] . ';' . number_format(6 + $i % 17 + 0.5, 2, ',', '') . ' €;' . (10 + $i * 7 % 90) . "\n";
        file_put_contents("$sc/piatti-trattoria.csv", $csv);
        file_put_contents("$sc/coperti-mesi.csv", "Mese,Coperti\nGennaio,320\nFebbraio,290\nMarzo,\"1.350\"\nAprile,410\n");
        if (function_exists('scaricabili_salva_info')) {
            scaricabili_salva_info('listino-trattoria', ['titolo' => 'Listino della Trattoria', '_file' => 'listino-trattoria.pdf']);
            scaricabili_salva_info('puntata-uno', ['titolo' => 'Puntata uno', '_file' => 'puntata-uno.mp3']);
            scaricabili_salva_info('piatti-trattoria', ['titolo' => 'Piatti', '_file' => 'piatti-trattoria.csv']);
            scaricabili_salva_info('coperti-mesi', ['titolo' => 'Coperti per mese', '_file' => 'coperti-mesi.csv']);
        }
        // glossario
        foreach ([['mantecatura', 'Mantecatura', 'Il momento in cui si mescola il risotto con burro e formaggio a fuoco spento.'],
                  ['soffritto', 'Soffritto', 'Cipolla, carota e sedano tritati e appassiti nell\'olio.']] as [$s, $t, $d]) {
            db()->prepare('DELETE FROM ' . tbl('glossario') . ' WHERE slug = ?')->execute([$s]);
            db()->prepare('INSERT INTO ' . tbl('glossario') . " (slug, title, definizione, status, publish_at) VALUES (?, ?, ?, 'published', NOW())")->execute([$s, $t, $d]);
        }
        // profilo pubblico dell'utente 1
        if (function_exists('autori_salva')) autori_salva(1, ['attivo' => 1, 'nome' => 'Anna Rossi', 'slug' => 'anna-rossi', 'ruolo' => 'Cuoca della Trattoria',
            'bio' => 'Cucina da trent\'anni e scrive le ricette di famiglia.', 'profili' => "https://www.instagram.com/trattoria.esempio\nhttps://www.linkedin.com/in/anna-esempio"]);
        echo json_encode(['pdf' => 'listino-trattoria', 'mp3' => 'puntata-uno', 'audio' => cms_uploads_url() . '/audio/sigla-trattoria.mp3', 'csv' => 'piatti-trattoria', 'csv2' => 'coperti-mesi']), "\n";
        break;
    case 'pagina':
        echo c300_contenuto('pagine', $a3, c300_albero($a4)), "\n";
        break;
    case 'articolo':
        echo c300_contenuto('articoli', $a3, c300_albero($a4)), "\n";
        break;
    case 'modello-fine':
        $fine = modelli_fine_crea();
        $alb = c300_albero($a3);
        db()->prepare('UPDATE ' . tbl('modelli') . ' SET struttura = ?, struttura_bozza = NULL, status = ?, updated_at = NOW() WHERE id = ?')->execute([modelli_json($alb), $alb['elementi'] ? 'published' : 'draft', $fine]);
        echo $fine, "\n";
        break;
    case 'modello-fine-prima': // com'è il riquadro di fine articolo prima della prova (null se non c'è)
        $m = modelli_fine();
        echo json_encode($m ? db()->query('SELECT id, struttura, struttura_bozza, status FROM ' . tbl('modelli') . ' WHERE id = ' . (int)$m['id'])->fetch(PDO::FETCH_ASSOC) : null), "\n";
        break;
    case 'modello-fine-rimetti': // lo rimette com'era (e lo toglie se la prova lo aveva creato)
        $prima = json_decode((string)file_get_contents($a3), true);
        $m = modelli_fine();
        if (!$prima && $m) db()->prepare('DELETE FROM ' . tbl('modelli') . ' WHERE id = ?')->execute([(int)$m['id']]);
        elseif ($prima) db()->prepare('UPDATE ' . tbl('modelli') . ' SET struttura = ?, struttura_bozza = ?, status = ?, updated_at = NOW() WHERE id = ?')->execute([$prima['struttura'], $prima['struttura_bozza'], $prima['status'], (int)$prima['id']]);
        if (function_exists('pp_svuota')) pp_svuota();
        echo "ok\n";
        break;
    case 'utente-togli': // il redattore creato dagli attacchi (solo redattori con il nome delle prove)
        if (preg_match('/^a300_[a-z]+$/', (string)$a3)) db()->prepare('DELETE FROM ' . tbl('users') . " WHERE username = ? AND role = 'editor'")->execute([$a3]);
        echo "ok\n";
        break;
    case 'disegna':
        [$html] = editor_disegna(c300_albero($a3), '/prova-cli/', false);
        echo $html, "\n";
        break;
    case 'domande':
        echo json_encode(wt_domande_senza_risposta(50)), "\n";
        break;
    case 'azzera-domande':
        wt_domande_installa();
        db()->exec('DELETE FROM ' . tbl('wt_domande'));
        db()->exec('DELETE FROM ' . tbl('wt_domande_limiti'));
        echo "ok\n";
        break;
    case 'addon':
        $r = addon_attiva($a3, $a4 === 'on');
        echo json_encode($r), "\n";
        break;
    case 'numero':
        $v = wt_numeri_calcola($a3);
        save_setting('wt_numeri_memoria', '');
        echo json_encode($v), "\n";
        break;
    case 'svuota':
        if (function_exists('pp_svuota')) pp_svuota('prova contenuti');
        save_setting('wt_numeri_memoria', '');
        echo "ok\n";
        break;
    case 'robots':
        db()->prepare('UPDATE ' . tbl('pages') . ' SET robots = ? WHERE slug = ?')->execute([$a4, $a3]);
        if (function_exists('pp_svuota')) pp_svuota('prova');
        echo "ok\n";
        break;
    case 'bozza':
        db()->prepare('UPDATE ' . tbl('pages') . " SET status = 'draft' WHERE slug = ?")->execute([$a3]);
        if (function_exists('pp_svuota')) pp_svuota('prova');
        echo "ok\n";
        break;
    case 'struttura':
        $st = db()->prepare('SELECT COALESCE(struttura_bozza, struttura) FROM ' . tbl('pages') . ' WHERE slug = ?');
        $st->execute([$a3]);
        echo (string)$st->fetchColumn(), "\n";
        break;
    case 'id':
        $st = db()->prepare('SELECT id FROM ' . tbl('pages') . ' WHERE slug = ?');
        $st->execute([$a3]);
        echo (int)$st->fetchColumn(), "\n";
        break;
    case 'glossario-cattivo':
        db()->prepare('DELETE FROM ' . tbl('glossario') . ' WHERE slug = ?')->execute(['cattivo']);
        if ($a3 !== 'via') db()->prepare('INSERT INTO ' . tbl('glossario') . " (slug, title, definizione, status, publish_at) VALUES ('cattivo', ?, ?, 'published', NOW())")->execute(['brodo', $a3]);
        echo "ok\n";
        break;
    case 'togli':
        foreach (['pages', 'articles'] as $t) db()->prepare('UPDATE ' . tbl($t) . ' SET cestino = NOW() WHERE slug = ?')->execute([$a3]);
        echo "ok\n";
        break;
    case 'file':
        $dest = $dir . '/' . ltrim($a3, '/');
        if (str_contains($a3, '..')) exit(2);
        @mkdir(dirname($dest), 0755, true);
        // "@<percorso>": il contenuto da un file (i file grandi non stanno in un argomento della riga di comando)
        file_put_contents($dest, str_starts_with((string)$a4, '@') ? (string)file_get_contents(substr($a4, 1)) : base64_decode($a4));
        echo "ok\n";
        break;
    default:
        fwrite(STDERR, "azione sconosciuta\n");
        exit(2);
}
