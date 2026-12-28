<?php
// Le aperture a tema astronomia (3.17.0) e l'Orbita con i pianeti: per ogni disposizione quattro pagine con contenuti veri.
//   /astro-<id>-lungo4/  titolo lungo, foto, 4 pianeti (o fasi)
//   /astro-<id>-corto1/  titolo corto, foto, 1 pianeta (1 fase), cometa sul titolo, stelle cadenti
//   /astro-<id>-lungo8/  titolo lungo, foto, 8 pianeti con nomi fino a 30 caratteri (8 fasi), stelle "tante"
//   /astro-<id>-nf4/     senza foto, 4 pianeti
// e /tutte-astro/ con le otto (lungo4) una sotto l'altra.
// Uso: php pagina-hero-astro.php <cartella CMS> <url della foto ritratto> [id,id,...]
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
require $argv[1] . '/includes/config.php';
require_once $argv[1] . '/includes/editor-controlli.php';
require_once $argv[1] . '/includes/editor.php';
editor_carica_widget_esterni();
$foto = $argv[2] ?? '';
$ids = isset($argv[3]) && $argv[3] !== '' ? explode(',', $argv[3]) : ['orbita', 'sistema', 'vialattea', 'cannocchiale', 'fasi', 'cometa', 'alba', 'eclissi'];
$nomi8 = ['Editor visuale', 'Temi pronti', 'SEO e risposte per le AI', 'Newsletter', 'Moduli e contatti', 'Copie di sicurezza', 'Aggiornamenti di notte da soli', 'CRM'];
$fasi8 = [['Idea', 'Scrivi cosa vuoi dire e a chi.'], ['Progetto', 'Scegli una disposizione e un tema.'], ['Prima bozza', 'Trascini i blocchi, cambi i testi.'], ['Revisione', 'Guardi la pagina al telefono e al computer.'],
    ['Lancio', 'Pubblichi con un clic.'], ['Prime visite', 'Le statistiche ti dicono chi arriva.'], ['Crescita', 'Newsletter e articoli portano gente nuova.'], ['Luna piena', 'Il sito lavora anche quando dormi.']];
$hero = function (string $d, string $var) use ($foto, $nomi8, $fasi8) {
    $lungo = $var !== 'corto1';
    $n = $var === 'lungo8' ? 8 : ($var === 'corto1' ? 1 : 4);
    $w = editor_widget('hero');
    $w['impostazioni'] = array_merge($w['impostazioni'], [
        'disposizione' => $d,
        'occhiello' => $lungo ? 'Studio Faro · fotografia e ritratti' : 'Studio Faro',
        'titolo' => $lungo ? 'Le foto che raccontano chi sei, *anche quando non parli.*' : 'Ritratti *veri.*',
        'testo' => $lungo ? 'Ritratti per professionisti, aziende e famiglie, in studio o dove ti senti a casa. Una sessione, un\'ora, nessuna posa rigida: parliamo e intanto scatto.' : 'Una sessione, un\'ora.',
        'pulsanti' => [['testo' => 'Prenota una sessione', 'link' => '/contatti/', 'stile' => 'viola'], ['testo' => 'Guarda i lavori', 'link' => '/lavori/', 'stile' => 'filo']],
        'immagine' => $var === 'nf4' ? '' : $foto, 'foto_trattamento' => 'naturale', 'etichetta_onda' => 'Leggero',
        'barre' => [['etichetta' => 'Meno peso', 'valore' => 80], ['etichetta' => 'Più tempo', 'valore' => 65]],
        'pianeti' => array_map(fn($i) => ['nome' => $nomi8[$i], 'colore' => '', 'link' => $i === 1 ? '/temi/' : ''], range(0, $n - 1)),
        'pianeti_etichetta' => 'Cosa trovi',
        'fasi' => array_map(fn($i) => ['nome' => $fasi8[$i][0], 'testo' => $fasi8[$i][1]], range(0, ($var === 'lungo8' ? 8 : ($var === 'corto1' ? 4 : 4)) - 1)),
        'stelle_densita' => $var === 'lungo8' ? 'tante' : 'normali', 'stelle_cadenti' => $var === 'corto1',
        'mirino_x' => 50, 'mirino_y' => 36, 'mirino_etichetta' => $lungo ? 'Obiettivo: il tuo volto' : '',
        'cometa_verso' => $var === 'corto1' ? 'titolo' : 'pulsante', 'sole_mostra' => true, 'diamante' => true,
    ]);
    return ['id' => editor_id(), 'tipo' => 'sezione', 'impostazioni' => [], 'figli' => [['id' => editor_id(), 'tipo' => 'colonna', 'impostazioni' => [], 'figli' => [$w]]]];
};
$testo = function () {
    $w = editor_widget('testo'); $w['impostazioni'] = ['contenuto' => '<p>Il resto della pagina comincia qui.</p>'] + $w['impostazioni'];
    return ['id' => editor_id(), 'tipo' => 'sezione', 'impostazioni' => [], 'figli' => [['id' => editor_id(), 'tipo' => 'colonna', 'impostazioni' => [], 'figli' => [$w]]]];
};
$pdo = db();
$salva = function (string $slug, string $titolo, array $sezioni) use ($pdo) {
    $st = $pdo->prepare('SELECT id FROM ' . tbl('pages') . ' WHERE slug = ?'); $st->execute([$slug]);
    $id = (int)$st->fetchColumn();
    if (!$id) { $pdo->prepare('INSERT INTO ' . tbl('pages') . " (title, slug, status) VALUES (?, ?, 'published')")->execute([$titolo, $slug]); $id = (int)$pdo->lastInsertId(); }
    editor_salva($id, editor_valida(['elementi' => $sezioni]), true, 'prova', 'pagina di prova');
    return $id;
};
$tutte = []; $fatte = [];
foreach ($ids as $d) {
    foreach (['lungo4', 'corto1', 'lungo8', 'nf4'] as $var) { $salva('astro-' . $d . '-' . $var, 'Astro ' . $d . ' ' . $var, [$hero($d, $var), $testo()]); $fatte[] = 'astro-' . $d . '-' . $var; }
    $tutte[] = $hero($d, 'lungo4');
}
$salva('tutte-astro', 'Tutte le aperture astronomia', $tutte);
echo implode(' ', $fatte) . "\n";
