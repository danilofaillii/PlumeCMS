<?php
/**
 * 3.1.0 seo: i dati per prove/prova-310-seo.js e prove/attacchi-310-seo.js (solo prove, mai nel prodotto). Stampa JSON.
 * Va anche su un sito 3.0.0 (per misurare "prima"): usa solo tabelle e impostazioni che c'erano già.
 * uso: php prove/seo310-cli.php <cartella CMS> semina      45 articoli "Bottega Rossi, nota NN" in due categorie (35 + 10),
 *                                                          tre termini del glossario, un articolo escluso dalla scheda, uno con il
 *                                                          noindex vecchio ereditato, due link rotti, una foto con l'alt uguale al
 *                                                          nome del file (con e senza alt nella libreria), l'introduzione del blog
 *      php prove/seo310-cli.php <cartella CMS> riga <slug>  robots, noindex, autore e id di un articolo
 *      php prove/seo310-cli.php <cartella CMS> giro-link    il controllo dei link interni del giro (solo 3.1.0)
 *      php prove/seo310-cli.php <cartella CMS> motori       le righe 3.1.0 di "I motori riescono a leggere il sito?" (solo 3.1.0)
 *      php prove/seo310-cli.php <cartella CMS> imposta <chiave> <valore>   un'impostazione (per esempio seo310_autore_nascosto 1)
 *      php prove/seo310-cli.php <cartella CMS> ai <bot> 1|0  blocca o lascia passare un robot delle AI nel robots.txt
 *      php prove/seo310-cli.php <cartella CMS> redirect <da>  il redirect salvato per un indirizzo (o null)
 *      php prove/seo310-cli.php <cartella CMS> alt <url>    l'alt della libreria per un'immagine
 *      php prove/seo310-cli.php <cartella CMS> contenuto <slug>  il testo dell'articolo
 *      php prove/seo310-cli.php <cartella CMS> pulisci      toglie tutto quello che "semina" ha messo
 */
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = $argv[1] ?? '';
$cmd = $argv[2] ?? '';
if ($dir === '' || $cmd === '') { fwrite(STDERR, "uso: seo310-cli.php <cartella CMS> semina|riga|giro-link|motori|imposta|ai|redirect|alt|contenuto|pulisci ...\n"); exit(2); }
require $dir . '/includes/config.php';
require_once $dir . '/includes/sito-seo.php';
$esci = function ($x) { echo json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; exit; };
$pdo = db();
$art = tbl('articles'); $cat = tbl('categories'); $glo = tbl('glossario');
$FOTO = '/uploads/2026/12/vetrina-bottega-rossi-a1b2c3.png';
$FOTO2 = '/uploads/2026/12/banco-studio-faro-d4e5f6.png';
$PNG = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

$pulisci = function () use ($pdo, $art, $cat, $glo, $dir, $FOTO, $FOTO2) {
    $pdo->exec("DELETE FROM $art WHERE slug LIKE 'bottega-rossi-nota-%' OR slug IN ('articolo-escluso-voluto', 'articolo-noindex-ereditato', 'articolo-senza-descrizione')");
    $pdo->exec("DELETE FROM $cat WHERE slug IN ('consigli-bottega', 'storie-studio')");
    try { $pdo->exec("DELETE FROM $glo WHERE slug LIKE 'termine-prova-%'"); } catch (Throwable $e) {}
    try { $pdo->exec('DELETE FROM ' . tbl('redirect') . " WHERE da IN ('/pagina-che-non-c-e/', '/servizio-vecchio/')"); } catch (Throwable $e) {}
    try { $pdo->prepare('DELETE FROM ' . tbl('media_alt') . ' WHERE percorso IN (?, ?)')->execute([$FOTO, $FOTO2]); } catch (Throwable $e) {}
    foreach ([$FOTO, $FOTO2] as $f) @unlink($dir . $f);
    // le impostazioni che la prova tocca (in una 3.0.0 non ci sono e restano vuote)
    foreach (['seo310_esclusi_ok', 'seo310_link_rotti', 'seo310_autore_nascosto'] as $k) save_setting($k, '');
    seo_salva('robots', ['glossario' => 'auto']);
};

switch ($cmd) {
    case 'semina':
        $pulisci();
        $pdo->exec("INSERT INTO $cat (slug, name, description, sort_order) VALUES ('consigli-bottega', 'Consigli di bottega', '', 91), ('storie-studio', 'Storie dello studio', '', 92)");
        $ins = $pdo->prepare("INSERT INTO $art (title, slug, status, publish_date, publish_time, content, content_format, meta_description, excerpt, category, categorie, robots, noindex)
            VALUES (?, ?, 'published', DATE_SUB(CURDATE(), INTERVAL ? DAY), '08:00:00', ?, 'html', ?, '', ?, ?, ?, ?)");
        for ($i = 1; $i <= 45; $i++) {
            $nn = str_pad((string)$i, 2, '0', STR_PAD_LEFT);
            $c = $i <= 35 ? 'consigli-bottega' : 'storie-studio';
            $testo = '<p>Bottega Rossi racconta la nota numero ' . $nn . ': come si sceglie un vaso, come si cura una pianta in vetrina, come si accoglie chi entra.</p>';
            if ($i === 3) $testo .= '<p>Leggi anche <a href="/pagina-che-non-c-e/">la pagina che non c\'è</a>.</p>';
            if ($i === 4) $testo .= '<p>Guarda il <a href="/servizio-vecchio/">servizio di una volta</a>.</p>';
            if ($i === 5) $testo .= '<p><img src="' . $FOTO . '" alt="vetrina-bottega-rossi-a1b2c3" width="1" height="1"> <img src="' . $FOTO2 . '" alt="banco-studio-faro-d4e5f6.png" width="1" height="1"></p>';
            $ins->execute(["Bottega Rossi, nota $nn", "bottega-rossi-nota-$nn", $i + 1, $testo, "La nota $nn di Bottega Rossi: un consiglio pratico per chi ha una bottega.", $c, $c, '', 0]);
        }
        $ins->execute(['Articolo escluso voluto', 'articolo-escluso-voluto', 60, '<p>Un articolo che la persona ha voluto fuori da Google.</p>', 'Un articolo fuori da Google.', 'storie-studio', 'storie-studio', 'noindex', 1]);
        $ins->execute(['Articolo con il noindex ereditato', 'articolo-noindex-ereditato', 61, '<p>Un articolo escluso dalla scheda e poi rimesso a Normale dall\'editor.</p>', 'Un articolo da rimettere su Google.', 'storie-studio', 'storie-studio', 'noindex', 1]);
        $ins->execute(['Articolo senza descrizione', 'articolo-senza-descrizione', 62, '<p>Studio Faro accoglie chi entra con un caffè e una domanda: di che cosa hai bisogno oggi? Poi ascolta, prende appunti e propone due strade.</p>', '', 'storie-studio', 'storie-studio', '', 0]);
        foreach (['uno' => 'Vetrina', 'due' => 'Banco', 'tre' => 'Bottega'] as $s => $t) {
            $pdo->prepare("INSERT INTO $glo (slug, title, definizione, html, status, publish_at) VALUES (?, ?, ?, ?, 'published', NOW())")
                ->execute(['termine-prova-' . $s, $t, "La parola $t come la usa Bottega Rossi.", "<p>La parola $t come la usa Bottega Rossi.</p>"]);
        }
        @mkdir($dir . '/uploads/2026/12', 0755, true);
        file_put_contents($dir . $FOTO, $PNG);
        file_put_contents($dir . $FOTO2, $PNG);
        // La seconda foto ha un alt vero nella libreria: sul sito deve uscire quello, non il nome del file.
        if (function_exists('media_alt_schema') || is_file($dir . '/includes/media-alt.php')) {
            require_once $dir . '/includes/media-alt.php';
            media_alt_schema();
            $pdo->prepare('INSERT INTO ' . tbl('media_alt') . ' (percorso, alt, aggiornato) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE alt = VALUES(alt)')->execute([$FOTO2, 'Il banco di Studio Faro con i quaderni aperti']);
            // La prima ha nella libreria un alt vecchio uguale al nome del file (scritto prima della 3.1.0): "alt da scrivere".
            $pdo->prepare('INSERT INTO ' . tbl('media_alt') . ' (percorso, alt, aggiornato) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE alt = VALUES(alt)')->execute([$FOTO, 'vetrina-bottega-rossi-a1b2c3']);
            save_setting('media_alt_n', (string)(int)$pdo->query('SELECT COUNT(*) FROM ' . tbl('media_alt') . " WHERE alt <> ''")->fetchColumn());
        }
        save_setting('blog_intro', 'Le note di Bottega Rossi, una a settimana.');
        $esci(['articoli' => 48, 'glossario' => 3, 'foto' => [$FOTO, $FOTO2]]);
    case 'riga':
        $st = $pdo->prepare("SELECT id, robots, noindex, author FROM $art WHERE slug = ?");
        $st->execute([(string)($argv[3] ?? '')]);
        $esci($st->fetch() ?: null);
    case 'giro-link':
        require_once $dir . '/includes/seo-audit.php';
        seo_audit_carica();
        if (!is_file($dir . '/includes/seo310-pannello.php')) $esci(['errore' => 'manca seo310-pannello.php']);
        require_once $dir . '/includes/seo310-pannello.php';
        $riga = seo310_link_giro(true);
        $esci(['riga' => $riga, 'voci' => seo310_link_rotti()]);
    case 'motori':
        if (!is_file($dir . '/includes/seo310-pannello.php')) $esci(['errore' => 'manca seo310-pannello.php']);
        require_once $dir . '/includes/seo310-pannello.php';
        $righe = [];
        seo310_motori_righe(function (string $cosa, string $robot, string $e, string $testo, string $consiglio = '') use (&$righe) { $righe[] = compact('cosa', 'robot', 'e', 'testo'); });
        $esci($righe);
    case 'imposta':
        save_setting((string)$argv[3], (string)($argv[4] ?? ''));
        $esci(['ok' => true]);
    case 'ai':
        $ai = seo_cfg()['robots_txt']['ai'] ?? [];
        $ai[(string)$argv[3]] = (int)($argv[4] ?? 0);
        seo_salva('robots_txt', ['ai' => $ai]);
        $esci(['ai' => $ai]);
    case 'redirect':
        $st = $pdo->prepare('SELECT da, a, codice FROM ' . tbl('redirect') . ' WHERE da = ?');
        $st->execute([(string)$argv[3]]);
        $esci($st->fetch() ?: null);
    case 'alt':
        require_once $dir . '/includes/media-alt.php';
        $esci(['alt' => media_alt_di((string)$argv[3])]);
    case 'contenuto':
        $st = $pdo->prepare("SELECT content FROM $art WHERE slug = ?");
        $st->execute([(string)($argv[3] ?? '')]);
        $esci(['content' => (string)$st->fetchColumn()]);
    case 'cattivo':
        // per gli attacchi: un articolo escluso con il titolo che prova a scrivere HTML e un link rotto con l'HTML nell'indirizzo
        $pdo->exec("DELETE FROM $art WHERE slug = 'bottega-rossi-nota-cattiva'");
        $pdo->prepare("INSERT INTO $art (title, slug, status, publish_date, publish_time, content, content_format, meta_description, excerpt, category, categorie, robots, noindex)
            VALUES (?, 'bottega-rossi-nota-cattiva', 'published', CURDATE(), '07:00:00', ?, 'html', '', '', 'storie-studio', 'storie-studio', 'noindex', 1)")
            ->execute(['<script>window.__x310=1</script>Nota cattiva', '<p>Un <a href="/rotto/%3Csvg%20onload%3Dwindow.__x310%3D2%3E/">link</a>.</p>']);
        $esci(['id' => (int)$pdo->lastInsertId()]);
    case 'leggi':
        $esci(['valore' => get_setting((string)$argv[3], null)]);
    case 'seo-cfg':
        $esci(seo_cfg()[(string)($argv[3] ?? 'robots')] ?? null);
    case 'conta-redirect':
        $esci(['n' => (int)$pdo->query('SELECT COUNT(*) FROM ' . tbl('redirect'))->fetchColumn()]);
    case 'pulisci':
        $pulisci();
        save_setting('blog_intro', '');
        $esci(['ok' => true]);
}
$esci(['errore' => 'comando sconosciuto']);
