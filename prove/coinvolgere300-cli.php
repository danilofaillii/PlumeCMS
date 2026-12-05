<?php
// Aiuti per le prove dei widget per coinvolgere (3.0.0): prove/prova-300-coinvolgere.js e prove/attacchi-300-coinvolgere.js.
// Uso: php prove/coinvolgere300-cli.php <cartella CMS> <comando> [argomenti]
//   prepara               foto e video di prova in uploads/wc-prova/, il form "Richiesta prova", la lista "Amici della bottega",
//                         il menu "Menu grande prova", due popup costruiti con l'editor (spenti, pubblicati); JSON con gli id
//   pagine                le pagine di prova /c-<widget>/ (un widget per pagina, impostazioni d'esempio) e /c-tutti/; JSON slug => id
//   pagina-widget <slug> <tipo> <json> [senza-testata]  una pagina con un solo widget (salvata come l'amministratore)
//   idee                  le idee in JSON
//   approva <id> [stato]  cambia lo stato di un'idea (di partenza "valutazione")
//   sondaggi              i sondaggi con i voti in JSON
//   clic                  i clic delle Raccolte link (30 giorni) in JSON
//   pulisci               toglie limiti e impronte dei widget (per una prova nuova)
//   firma <tipo> <json>   una configurazione firmata come la firma il widget: JSON [cfg, firma]
//   iscritti <n>          mette n iscritti attivi nella lista "Amici della bottega" (email wc-prova-N@esempio.it)
//   invii <form>          quanti invii ha il form
//   tabelle               quante righe in ogni tabella dei widget, in JSON
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
$dir = rtrim((string)($argv[1] ?? ''), '/');
require $dir . '/includes/config.php';
require_once $dir . '/includes/editor-controlli.php';
require_once $dir . '/includes/editor.php';
require_once $dir . '/includes/addon.php';
require_once $dir . '/includes/popup.php';
require_once $dir . '/includes/modelli.php';
require_once $dir . '/includes/form.php';
require_once $dir . '/includes/menu-nav.php';
require_once $dir . '/includes/newsletter.php';
require_once $dir . '/includes/newsletter-contatti.php';
require_once $dir . '/includes/coinvolgere-motore.php';
$cmd = (string)($argv[2] ?? '');

function cp_salva(string $slug, string $titolo, array $widget, bool $senzaTestata = false): int {
    $pdo = db();
    $sez = fn(array $w) => ['id' => editor_id(), 'tipo' => 'sezione', 'impostazioni' => [], 'figli' => [['id' => editor_id(), 'tipo' => 'colonna', 'impostazioni' => [], 'figli' => [$w]]]];
    $st = $pdo->prepare('SELECT id FROM ' . tbl('pages') . ' WHERE slug = ?'); $st->execute([$slug]);
    $id = (int)$st->fetchColumn();
    if (!$id) { $pdo->prepare('INSERT INTO ' . tbl('pages') . " (title, slug, status) VALUES (?, ?, 'published')")->execute([$titolo, $slug]); $id = (int)$pdo->lastInsertId(); }
    editor_salva($id, editor_valida(['elementi' => array_map($sez, $widget)]), true, 'prova', 'pagina di prova');
    if ($senzaTestata) $pdo->prepare('UPDATE ' . tbl('pages') . ' SET header_id = -1, footer_id = -1 WHERE id = ?')->execute([$id]);
    // Come il pannello: dopo un salvataggio le pagine pronte (la cache del sito) si svuotano.
    if (!function_exists('pp_svuota') && is_file(cms_radice() . '/includes/pagine-pronte.php')) require_once cms_radice() . '/includes/pagine-pronte.php';
    if (function_exists('pp_svuota')) pp_svuota('prove dei widget per coinvolgere');
    return $id;
}

function cp_dati(): array {
    $v = get_setting('wc_prova_dati', '');
    return is_string($v) && $v !== '' ? (json_decode($v, true) ?: []) : [];
}

/** Una foto JPEG di prova con GD (colori pieni e una scritta), nella cartella uploads/wc-prova/. */
function cp_foto(string $nome, int $w, int $h, array $rgb, string $scritta): string {
    $d = cms_uploads_dir() . '/wc-prova';
    if (!is_dir($d)) mkdir($d, 0755, true);
    $f = $d . '/' . $nome . '.jpg';
    if (!is_file($f)) {
        $im = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            $k = $y / $h;
            $c = imagecolorallocate($im, (int)($rgb[0] * (1 - $k * .6)), (int)($rgb[1] * (1 - $k * .6)), (int)($rgb[2] * (1 - $k * .4)));
            imageline($im, 0, $y, $w, $y, $c);
        }
        $bianco = imagecolorallocate($im, 255, 255, 255);
        imagefilledellipse($im, (int)($w * .7), (int)($h * .3), (int)($w * .5), (int)($w * .5), imagecolorallocatealpha($im, 255, 255, 255, 90));
        imagestring($im, 5, 24, $h - 40, $scritta, $bianco);
        imagejpeg($im, $f, 80);
        imagedestroy($im);
    }
    return cms_uploads_url() . '/wc-prova/' . $nome . '.jpg';
}

function cp_prepara(): array {
    $dati = cp_dati();
    // Foto e video
    $dati['foto'] = [
        'ritratto' => cp_foto('ritratto', 400, 400, [196, 120, 80], 'Bottega Rossi'),
        'copertina' => cp_foto('copertina', 1280, 720, [40, 60, 120], 'Video di prova'),
        's1' => cp_foto('storia-1', 720, 1280, [180, 90, 60], 'Storia 1'),
        's2' => cp_foto('storia-2', 720, 1280, [60, 120, 90], 'Storia 2'),
        's3' => cp_foto('storia-3', 720, 1280, [90, 70, 150], 'Storia 3'),
    ];
    // WebM (VP8): il Chromium delle prove non legge l'H.264. Piccolo, così il browser lo tiene tutto e può saltare ai capitoli anche
    // con php -S, che non risponde alle richieste a pezzi (Range).
    $video = cms_uploads_dir() . '/wc-prova/pasta.webm';
    if (!is_file($video)) exec('ffmpeg -loglevel error -y -f lavfi -i testsrc=size=320x180:rate=10 -t 12 -c:v libvpx -b:v 120k ' . escapeshellarg($video));
    $dati['video'] = is_file($video) ? cms_uploads_url() . '/wc-prova/pasta.webm' : '';
    // La lista della newsletter
    if (empty($dati['lista'])) {
        foreach (newsletter_liste() as $l) if ($l['nome'] === 'Amici della bottega') $dati['lista'] = (int)$l['id'];
        if (empty($dati['lista'])) { $r = newsletter_lista_crea('Amici della bottega', 0); $dati['lista'] = is_int($r) ? $r : 0; }
    }
    // Il form per il Modulo a passi e l'Obiettivo
    if (empty($dati['form']) || !form_leggi((int)$dati['form'])) {
        $dati['form'] = form_salva(0, ['nome' => 'Richiesta prova', 'titolo' => 'Chiedi un preventivo', 'pulsante' => 'Invia la richiesta', 'attivo' => 1, 'avviso' => 0, 'campi' => [
            ['etichetta' => 'Nome', 'tipo' => 'testo', 'obbligatorio' => true, 'meta' => 'nome'],
            ['etichetta' => 'Email', 'tipo' => 'email', 'obbligatorio' => true],
            ['etichetta' => 'Che cosa ti serve', 'tipo' => 'scelta', 'obbligatorio' => true, 'opzioni' => ['Un tavolo', 'Una festa', 'Un corso']],
            ['etichetta' => 'Quante persone', 'tipo' => 'numero', 'obbligatorio' => false],
            ['etichetta' => 'Messaggio', 'tipo' => 'testolungo', 'obbligatorio' => false],
        ]]);
    }
    // I due disegni: popup costruiti con l'editor, spenti, pubblicati
    foreach (['pannello' => ['Pannello contatti', 'Scrivici', 'Rispondiamo entro un giorno. Oppure chiamaci al 051 000 000.'],
              'servizi' => ['Pannello servizi', 'I nostri servizi', 'Pranzi di lavoro, feste private e corsi di cucina per piccoli gruppi.']] as $k => [$nome, $tit, $testo]) {
        $pid = (int)($dati['popup'][$k] ?? 0);
        if (!$pid || !popup_leggi($pid)) {
            $pid = popup_salva(0, ['nome' => $nome, 'attivo' => 0, 'contenuto' => 'editor', 'titolo' => $tit, 'testo' => '<p>' . $testo . '</p>']);
            $mid = popup_modello_crea($pid);
            $albero = editor_valida(['elementi' => [editor_sezione([
                editor_widget('titolo', ['testo' => $tit, 'livello' => 'h2']),
                editor_widget('testo', ['contenuto' => '<p>' . $testo . '</p>']),
                editor_widget('pulsanti', ['voci' => [['testo' => 'Vai ai contatti', 'link' => '/contatti/', 'stile' => 'viola', 'nuova' => false]]]),
            ])]]);
            db()->prepare('UPDATE ' . tbl('modelli') . " SET status = 'published', struttura = ?, struttura_bozza = NULL WHERE id = ?")->execute([modelli_json($albero), $mid]);
            $dati['popup'][$k] = $pid;
        }
    }
    // Il menu del Menu grande
    if (empty($dati['menu']) || !isset(menu_tutti()[(int)$dati['menu']])) {
        $v = fn(string $e, string $u, array $f = []) => ['id' => menu_id_voce(), 'etichetta' => $e, 'tipo' => 'link', 'rif' => '', 'url' => $u, 'nuova' => false, 'classi' => '', 'figli' => $f];
        $dati['menu'] = menu_salva(0, 'Menu grande prova', '', [$v('Home', '/'), $v('Servizi', '/servizi/'), $v('Chi siamo', '/chi-siamo/', [$v('La storia', '/la-storia/'), $v('La squadra', '/la-squadra/')]), $v('Contatti', '/contatti/')]);
    }
    save_setting('wc_prova_dati', json_encode($dati));
    return $dati;
}

function cp_pagine(): array {
    editor_carica_widget_esterni();
    $d = cp_dati();
    if (empty($d['form'])) $d = cp_prepara();
    $w = fn(string $t, array $v = []) => editor_widget($t, $v);
    $f = $d['foto'];
    $pag = [
        'c-barra' => ['Barra in alto', [$w('barra_alto', ['pulsante' => 'Prenota', 'pulsante_link' => ['url' => '/contatti/', 'nuova' => false], 'secondi' => 3, 'icona' => 'megafono']), $w('testo', ['contenuto' => '<p>Sotto la barra, la pagina.</p>'])]],
        'c-menu' => ['Menu grande', [$w('menu_grande', ['menu' => (string)$d['menu'], 'pannelli' => [['voce' => 'Servizi', 'disegno' => (string)$d['popup']['servizi'], 'larghezza' => 'contenuta']]]), $w('testo', ['contenuto' => '<p>Il contenuto della pagina, sotto il menu.</p>'])]],
        'c-pannello' => ['Pannello laterale', [$w('pannello_laterale', ['nome' => 'contatti', 'disegno' => (string)$d['popup']['pannello']]), $w('testo', ['contenuto' => '<p>Oppure apri il pannello da questo <a href="#pannello-contatti">link nel testo</a>.</p>'])]],
        'c-passi' => ['Modulo a passi', [$w('modulo_passi', ['form' => (string)$d['form'], 'passi' => [['titolo' => 'Chi sei', 'campi' => 2], ['titolo' => 'Cosa ti serve', 'campi' => 3]]])]],
        'c-sondaggio' => ['Sondaggio rapido', [$w('sondaggio'), $w('sondaggio', ['domanda' => 'Ti piacerebbe un corso di pasta fresca?', 'risposte' => [['testo' => 'Sì, molto'], ['testo' => 'Forse'], ['testo' => 'No']], 'mostra' => 'chiusura'])]],
        'c-idee' => ['Idee votate', [$w('idee_votate', ['lista' => (string)$d['lista']])]],
        'c-storie' => ['Storie', [$w('storie', ['storie' => [
            ['titolo' => 'Novità', 'immagine' => $f['s1'], 'video' => '', 'alt' => 'Il nuovo menu sul bancone', 'testo' => 'Il nuovo menu d\'autunno è arrivato.', 'pulsante' => 'Guarda il menu', 'link' => '/servizi/', 'secondi' => 4],
            ['titolo' => 'Cucina', 'immagine' => $f['s2'], 'video' => $d['video'], 'alt' => '', 'testo' => 'Ogni mattina si comincia dalla pasta fresca.', 'pulsante' => '', 'link' => '', 'secondi' => 4],
            ['titolo' => 'Eventi', 'immagine' => $f['s3'], 'video' => '', 'alt' => 'La sala pronta per la musica', 'testo' => 'Venerdì sera musica dal vivo.', 'pulsante' => 'Prenota', 'link' => '/contatti/', 'secondi' => 4],
        ]])]],
        'c-video' => ['Video con capitoli', [$w('video_capitoli', ['video' => $d['video'], 'copertina' => $f['copertina'], 'data' => '2026-12-01',
            'capitoli' => [['ora' => '0:00', 'titolo' => 'La farina'], ['ora' => '0:04', 'titolo' => 'L\'impasto'], ['ora' => '0:08', 'titolo' => 'Il taglio']],
            'pulsanti' => [['da' => '0:02', 'a' => '0:07', 'testo' => 'Prenota un corso', 'link' => '/contatti/']],
            'sottotitoli' => "WEBVTT\n\n00:00.000 --> 00:03.500\nPrima la farina, a fontana.\n\n00:04.000 --> 00:07.500\nPoi le uova, una alla volta.\n\n00:08.000 --> 00:11.500\nInfine il taglio, sottile.\n"]),
            $w('video_capitoli', ['fonte' => 'esterno', 'url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'titolo' => 'Lo stesso video da YouTube', 'copertina' => $f['copertina'], 'google' => false])]],
        'c-link' => ['Raccolta link', [$w('raccolta_link', ['foto' => $f['ritratto'], 'tutta_pagina' => true, 'livello' => 'h1', 'social' => [['rete' => 'instagram', 'url' => 'https://instagram.com/bottegarossi'], ['rete' => 'facebook', 'url' => 'https://facebook.com/bottegarossi']]])], true],
        'c-obiettivo' => ['Obiettivo da raggiungere', [$w('obiettivo'), $w('obiettivo', ['titolo' => 'Iscritti alla newsletter', 'fonte' => 'lista', 'lista' => (string)$d['lista'], 'obiettivo' => 5, 'unita' => 'iscritti']),
            $w('obiettivo', ['titolo' => 'Richieste di preventivo', 'fonte' => 'form', 'form' => (string)$d['form'], 'obiettivo' => 1, 'unita' => 'richieste'])]],
        'c-editor' => ['Pagina vuota per l\'editor', [$w('testo', ['contenuto' => '<p>Pagina per la prova dell\'editor.</p>'])]],
    ];
    $out = [];
    foreach ($pag as $slug => $x) $out[$slug] = cp_salva($slug, $x[0], $x[1], !empty($x[2]));
    $tutti = [];
    foreach (['barra_alto', 'sondaggio', 'idee_votate', 'storie', 'raccolta_link', 'obiettivo'] as $t) $tutti[] = $w($t);
    $tutti[] = $w('modulo_passi', ['form' => (string)$d['form']]);
    $tutti[] = $w('pannello_laterale', ['nome' => 'tutti', 'disegno' => (string)$d['popup']['pannello']]);
    $tutti[] = $w('video_capitoli', ['video' => $d['video'], 'copertina' => $f['copertina'], 'google' => false]);
    $tutti[] = $w('menu_grande', ['menu' => (string)$d['menu'], 'pannelli' => [['voce' => 'Servizi', 'disegno' => (string)$d['popup']['servizi'], 'larghezza' => 'piena']]]);
    $out['c-tutti'] = cp_salva('c-tutti', 'Tutti i widget per coinvolgere', $tutti);
    return $out;
}

switch ($cmd) {
    case 'prepara':
        echo json_encode(cp_prepara(), JSON_UNESCAPED_SLASHES), "\n";
        break;
    case 'pagine':
        echo json_encode(cp_pagine()), "\n";
        break;
    case 'pagina-widget':
        editor_carica_widget_esterni();
        $v = json_decode((string)($argv[5] ?? '{}'), true) ?: [];
        echo cp_salva((string)$argv[3], 'Prova ' . $argv[4], [editor_widget((string)$argv[4], $v)], !empty($argv[6])), "\n";
        break;
    case 'idee':
        echo json_encode(wc_idee_tutte(), JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'approva':
        $fatto = wc_idea_stato((int)$argv[3], (string)($argv[4] ?? 'valutazione'));
        // Dal pannello le pagine pronte si svuotano da sole (richiesta con CSRF); da qui no.
        if (!function_exists('pp_svuota') && is_file(cms_radice() . '/includes/pagine-pronte.php')) require_once cms_radice() . '/includes/pagine-pronte.php';
        if (function_exists('pp_svuota')) pp_svuota('prove dei widget per coinvolgere');
        echo $fatto ? "ok\n" : "no\n";
        break;
    case 'sondaggi':
        echo json_encode(wc_sondaggi(), JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'clic':
        echo json_encode(wc_raccolte(30), JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'pulisci':
        wc_installa();
        db()->exec('DELETE FROM ' . tbl('wc_limiti'));
        db()->exec('DELETE FROM ' . tbl('wc_impronte'));
        if (function_exists('moduli_schema')) { try { db()->exec('DELETE FROM ' . tbl('moduli_limiti')); } catch (Throwable $e) { } }
        echo "ok\n";
        break;
    case 'firma':
        echo json_encode(wc_firma((string)$argv[3], json_decode((string)$argv[4], true) ?: [])), "\n";
        break;
    case 'iscritti':
        $d = cp_dati();
        for ($i = 1; $i <= (int)$argv[3]; $i++) form_iscrivi('wc-prova-' . $i . '@esempio.it', 'Prova', '', (int)$d['lista'], false, ['id' => 0, 'nome' => 'Prova']);
        echo "ok\n";
        break;
    case 'invii':
        form_schema();
        $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('moduli_invii') . ' WHERE modulo_id = ?'); $st->execute([(int)$argv[3]]);
        echo (int)$st->fetchColumn(), "\n";
        break;
    case 'tabelle':
        wc_installa();
        $o = [];
        foreach (array_keys(wc_tabelle()) as $t) $o[$t] = (int)db()->query('SELECT COUNT(*) FROM ' . tbl($t))->fetchColumn();
        echo json_encode($o), "\n";
        break;
    default:
        fwrite(STDERR, "Comando sconosciuto\n"); exit(1);
}
