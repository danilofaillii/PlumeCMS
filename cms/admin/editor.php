<?php
/**
 * L'editor visuale: pannello a sinistra (widget, impostazioni, navigatore),
 * la pagina vera al centro dentro un iframe (editor-anteprima.php), trascinamento, tre misure di schermo,
 * annulla e ripeti, bozza e pubblicazione, revisioni.
 *
 *   editor.php?id=N            apre una pagina
 *   editor.php?nuova=1         crea una pagina in bozza e la apre
 *   editor.php?id=N&parti=...  prima volta: home (la grafica di oggi), html (il contenuto di oggi), vuota
 */
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once dirname(__DIR__) . '/includes/sito-seo.php';
require_once dirname(__DIR__) . '/sito/viste.php';
require_once dirname(__DIR__) . '/includes/moduli.php';
require_once dirname(__DIR__) . '/includes/editor.php';
require_once dirname(__DIR__) . '/includes/editor-temi.php';
require_once dirname(__DIR__) . '/includes/versioni.php'; // versioni
require_once dirname(__DIR__) . '/includes/sezioni-pronte.php'; // 1.3.0: il pannello Sezioni
if (is_file(dirname(__DIR__) . '/includes/seo.php')) require_once dirname(__DIR__) . '/includes/seo.php';
editor_schema();
require_once dirname(__DIR__) . '/includes/contenuti.php';

// "+ Aggiungi" dagli elenchi e dalla dashboard: il contenuto nasce in bozza e si apre subito nell'editor visuale.
if (isset($_GET['nuova'])) {
    require_once dirname(__DIR__) . '/includes/contenuti.php';
    $tipo = editor_tipo_valido((string)($_GET['tipo'] ?? ''));
    if ($tipo === 'modelli' || editor_contenitore($tipo)) $tipo = 'pagine'; // 2.1: un contenitore nasce dal suo modulo
    $def = contenuti_tipi()[$tipo];
    $nome = (string)($def['nuovo'] ?? (((($def['genere'] ?? (str_ends_with($def['uno'], 'a') ? 'f' : 'm')) === 'f') ? 'Nuova ' : 'Nuovo ') . $def['uno']));
    $base = contenuti_slug($nome); $n = 1;
    do { $slug = $base . ($n > 1 ? "-$n" : ''); $n++; } while (!contenuti_slug_libero($tipo, $slug, 0));
    $id = contenuti_salva($tipo, 0, ['title' => $nome, 'slug' => $slug, 'stato' => 'bozza', 'contenuto' => ''], $_SESSION['username'] ?? '');
    $albero = !editor_tipo_lettura($tipo)
        ? editor_valida(['elementi' => [editor_sezione([editor_widget('titolo', ['testo' => $nome, 'livello' => 'h1']), editor_widget('testo')])]])
        : editor_valida(['elementi' => [editor_sezione([editor_widget('testo', ['margine_sotto' => ['d' => 0]])], ['larghezza' => 'articolo', 'spazio_sopra' => ['d' => 0], 'spazio_sotto' => ['d' => 0]])]]);
    editor_salva($id, $albero, false, $_SESSION['username'] ?? '', 'creato dall\'editor', $tipo);
    header('Location: editor.php?tipo=' . $tipo . '&id=' . $id);
    exit;
}

$tipo = editor_tipo_valido($_GET['tipo'] ?? '');
$id = (int)($_GET['id'] ?? 0);
$pagina = $id ? editor_pagina($id, $tipo) : null;
if (!$pagina) {
    http_response_code(404);
    exit('Contenuto non trovato. <a href="' . ($tipo === 'modelli' ? 'modelli.php' : 'contenuti.php?tipo=' . $tipo) . '">Torna all\'elenco</a>');
}
// 2.1: un contenitore di un modulo (una lezione di un corso): lo apre chi ha il permesso (di solito solo l'amministratore).
$contenitore = editor_contenitore($tipo);
if ($contenitore && !editor_contenitore_permesso($tipo)) { http_response_code(403); exit('Questo contenuto lo modifica solo un amministratore. <a href="index.php">Torna al pannello</a>'); }
// modelli: header e footer del Theme Builder si aprono con lo stesso editor; la scheda di ritorno è l'elenco dei modelli.
$modello = $tipo === 'modelli';
$fine = $modello && ($pagina['tipo'] ?? '') === 'fine'; // 1.6.0: il riquadro di fine articolo torna alla sua pagina
// 2.39.0: il disegno di un popup torna alla scheda del suo popup.
$popupDi = null;
if ($modello && ($pagina['tipo'] ?? '') === 'popup') {
    require_once dirname(__DIR__) . '/includes/popup.php';
    $popupDi = popup_per_modello($id);
}
$popupModello = $modello && ($pagina['tipo'] ?? '') === 'popup';
$elenco = $fine ? 'fine-articolo.php' : ($popupModello ? 'popup.php' : ($modello ? 'modelli.php' : 'contenuti.php?tipo=' . $tipo));
// 3.0.0 (nucleo): una sezione globale torna a Editor > Sezioni globali, un disegno della scheda a Editor > Disegni delle schede.
$nucleoTipo = $modello && in_array($pagina['tipo'] ?? '', ['globale', 'scheda'], true) ? (string)$pagina['tipo'] : '';
if ($nucleoTipo !== '') $elenco = 'nucleo-sezioni.php?tipo=' . $nucleoTipo;
$scheda = $nucleoTipo !== '' ? $elenco : ($fine ? 'fine-articolo.php' : ($popupModello ? 'popup.php' . ($popupDi ? '?id=' . (int)$popupDi['id'] : '') : ($modello ? 'modelli.php' : 'contenuto.php?tipo=' . $tipo . '&id=' . $id)));
if ($contenitore) $elenco = $scheda = (string)$pagina['scheda'];
// 3.2.0: una versione programmata del Palinsesto (includes/palinsesto.php): l'etichetta con le date, "Torna al palinsesto", un solo salvataggio.
$palinsesto = $tipo === 'palinsesto' && function_exists('palinsesto_etichetta') ? (array)($pagina['palinsesto'] ?? []) : null;
$palEtichetta = $palinsesto ? palinsesto_etichetta($palinsesto) : '';
// Le tendine Header e Footer del contenuto (includes/modelli.php), se il Theme Builder c'è.
$opzioniModelli = null;
if (!$modello && !$contenitore && is_file(dirname(__DIR__) . '/includes/modelli.php')) {
    require_once dirname(__DIR__) . '/includes/modelli.php';
    if (function_exists('modelli_opzioni_scelta')) { try { $opzioniModelli = ['header' => modelli_opzioni_scelta('header'), 'footer' => modelli_opzioni_scelta('footer')]; } catch (Throwable $e) { $opzioniModelli = null; } }
}
$percorso = $modello ? '/?preview=1&' . h($pagina['tipo']) . '=' . $id : editor_percorso_pagina($pagina); // modelli: l'anteprima sul sito forza questo modello
if ($fine) $percorso = (modelli_fine_dove_vederlo() ?: '/') . '?preview=1&fine=' . $id; // sotto l'ultimo articolo pubblicato
if ($popupModello) $percorso = '/?preview=1&popup_prova=' . (int)($popupDi['id'] ?? 0); // 2.39.0: il popup aperto sulla home, con la bozza
$home = !$modello && editor_e_home($pagina);
// 2.40.0: la pagina scelta come pagina del blog (Impostazioni): un avviso nel pannello dei widget dice come si comportano lì
// Ultimi articoli e Griglia di articoli (sul sito mostrano tutti gli articoli, a pagine).
$paginaBlog = !$modello && !$contenitore && $tipo === 'pagine' && !$home && $percorso === (string)get_setting('pagina_blog', '/blog/');

// Prima apertura: da dove partire. Nessuna pagina cambia da sola.
if (isset($_GET['parti']) && trim((string)$pagina['struttura']) === '' && trim((string)$pagina['struttura_bozza']) === '') {
    $albero = match ($_GET['parti']) {
        'home' => $home ? editor_albero_home() : null,
        'html' => $tipo === 'modelli' ? null : ($tipo !== 'pagine' ? editor_albero_da_articolo($pagina) : editor_albero_da_html($pagina['title'], (string)$pagina['html'], $percorso, (string)$pagina['tldr'])),
        default => $tipo !== 'pagine' ? editor_valida(['elementi' => [editor_sezione([editor_widget('testo')], ['larghezza' => 'stretta'])]])
            : editor_valida(['elementi' => [editor_sezione([editor_widget('titolo', ['testo' => $pagina['title'], 'livello' => 'h1'])])]]),
    };
    if ($albero) editor_salva($id, $albero, false, '', '', $tipo);
    header('Location: editor.php?tipo=' . $tipo . '&id=' . $id);
    exit;
}

$bozza = editor_decodifica($pagina['struttura_bozza']);
$pubblica = editor_decodifica($pagina['struttura']);
$albero = $bozza ?? $pubblica;
$adminTitle = 'Editor: ' . $pagina['title'];

if ($albero === null): ?>
<!DOCTYPE html>
<html lang="it" data-pannello="<?= h(pannello_aspetto()) ?>"><head><meta charset="utf-8"><title>Editor: <?= h($pagina['title']) ?></title>
<link rel="stylesheet" href="<?= pannello_file('assets/css/aspetti.css') ?>"><link rel="stylesheet" href="<?= pannello_file('assets/css/admin.css') ?>"><link rel="stylesheet" href="<?= pannello_file('assets/editor/editor.css') ?>"><script src="<?= pannello_file('assets/campi-protetti.js') ?>"></script></head>
<body class="ed-scelta-pagina">
<div class="ed-scelta">
  <p class="ed-scelta-sopra"><a href="<?= h($scheda) ?>">← Torna alla scheda</a></p>
  <h1><?= h($pagina['title']) ?> <small><?= h($percorso) ?></small></h1>
  <p><?= $tipo !== 'pagine' ? "Questo contenuto è ancora quello scritto nella scheda. Con l'editor visuale lo componi a sezioni e widget: titolo, data e sommario restano quelli dell'articolo." : 'Questa pagina è ancora quella di prima.' ?> Scegli da dove partire: fino a quando non premi <b>Pubblica</b>, chi visita il sito continua a vedere la versione di oggi.</p>
  <div class="ed-scelta-carte">
    <?php if ($home): ?>
    <a class="ed-carta" href="editor.php?id=<?= $id ?>&amp;parti=home"><b>La grafica di oggi</b><span>La home com'è adesso, già divisa in sezioni e widget. Cambi quello che vuoi.</span></a>
    <?php endif; ?>
    <?php if (trim((string)($tipo !== 'pagine' ? $pagina['content'] : $pagina['html'])) !== ''): ?>
    <a class="ed-carta" href="editor.php?tipo=<?= $tipo ?>&amp;id=<?= $id ?>&amp;parti=html"><b>Il contenuto di oggi</b><span>Il testo entra intero in un widget HTML<?= $tipo === 'pagine' ? ', con i moduli al loro posto' : '' ?>. Da lì lo rifai un pezzo alla volta.</span></a>
    <?php endif; ?>
    <a class="ed-carta" href="editor.php?tipo=<?= $tipo ?>&amp;id=<?= $id ?>&amp;parti=vuota"><b><?= $tipo !== 'pagine' ? ucfirst((string)($contenitore['uno'] ?? contenuti_tipi()[$tipo]['uno'] ?? 'articolo')) . ' vuoto' : 'Pagina vuota' ?></b><span><?= $tipo !== 'pagine' ? 'Una sezione di lettura con un widget Testo.' : 'Solo il titolo.' ?> Costruisci tutto da zero con i widget.</span></a>
  </div>
</div>
</body></html>
<?php exit; endif;

// 2.64.0 (proposta 24): la linguetta SEO accanto alla tela, per articoli e pagine (includes/seo-contenuti.php per l'intenzione).
$seoPannello = null;
if (!$modello && !$contenitore && in_array($tipo, ['articoli', 'pagine'], true) && function_exists('seo_analisi')) {
    if (is_file(dirname(__DIR__) . '/includes/seo-contenuti.php')) { require_once dirname(__DIR__) . '/includes/seo-contenuti.php'; seo_c_installa(); }
    require_once __DIR__ . '/includes/admin-functions.php';
    $conInt = function_exists('seo_c_pronto') && seo_c_pronto();
    $seoPannello = [
        'keyword' => (string)($pagina['keyword_target'] ?? ''), 'tldr' => (string)($pagina['tldr'] ?? ''), 'faq' => admin_faq_a_testo((string)($pagina['faq'] ?? '')),
        'intenzione' => (string)($pagina['intenzione'] ?? ''), 'intenzioni' => $conInt ? SEO_C_INTENZIONI : null,
        'descrizione' => trim((string)$pagina['seo_description']) !== '' ? (string)$pagina['seo_description'] : (string)($pagina['meta_description'] ?? ''),
        'importante' => $conInt && $pagina['status'] === 'published', 'aggiornato' => !empty($pagina['aggiornato_il']) ? date('d/m/Y', strtotime((string)$pagina['aggiornato_il'])) : '',
    ];
}
$dati = [
    'id' => $id, 'tipo' => $tipo, 'titolo' => $pagina['title'], 'slug' => $pagina['slug'], 'percorso' => $percorso, 'home' => $home, 'pubblicato' => $pagina['status'] === 'published',
    'stato' => $pagina['status'], 'slugFisso' => $modello || $contenitore, 'modello' => $modello,
    // 2.1: un contenitore di un modulo: la finestra Impostazioni ha solo il titolo, "Torna al contenuto della scheda" torna alla sua pagina.
    'contenitore' => $contenitore ? ['uno' => (string)$contenitore['uno'], 'scheda' => (string)$pagina['scheda'], 'vedi' => (string)($pagina['vedi'] ?? ''), 'etichetta' => $palEtichetta] : null,
    'headerId' => (int)($pagina['header_id'] ?? 0), 'footerId' => (int)($pagina['footer_id'] ?? 0), 'opzioniModelli' => $opzioniModelli,
    'globali' => editor_globali(), 'icone' => editor_icone_set(), 'seo' => ['titolo' => (string)$pagina['seo_title'], 'descrizione' => (string)$pagina['seo_description'], 'robots' => $pagina['robots'] === 'noindex' ? 'noindex' : ''],
    'controlloSeo' => !$modello && !$contenitore && function_exists('seo_analisi'),
    'seoPannello' => $seoPannello, // 2.64.0
    'albero' => $albero, 'bozza' => $bozza !== null && $pubblica !== null, 'pubblicata' => $pubblica !== null,
    'haHtml' => trim((string)($tipo !== 'pagine' ? $pagina['content'] : $pagina['html'])) !== '' && (!$contenitore || is_callable($contenitore['togli'] ?? null)),
    'definizioni' => editor_definizioni(), 'csrf' => csrf_token(), 'temi' => editor_temi_infografica(), 'temiCampi' => editor_temi_campi(),
    'tablet' => editor_soglia('tablet'), 'telefono' => editor_soglia('telefono'),
    // menu: Impostazioni dell'editor (includes/editor-opzioni.php): widget spenti, colonne massime, chi pubblica.
    'widgetDisattivi' => editor_widget_disattivi(), 'colonneMax' => (int)editor_opzione('colonne_max'), 'puoPubblicare' => editor_puo_pubblicare(), 'admin' => is_admin(), // 2.2.0: i controlli solo_admin
    // 1.3.0: le sezioni pronte (includes/sezioni-pronte.php), non per header e footer.
    'sezioniPronte' => $modello ? [] : sezioni_pronte_per_editor(), 'categorieSezioni' => sezioni_pronte_categorie(),
    // 3.0.0 (nucleo): dati del sito, sezioni globali, prova A/B, Scrivi con l'AI (includes/nucleo.php). null se il nucleo manca.
    'nucleo' => function_exists('nucleo_editor_dati') ? nucleo_editor_dati($tipo, $pagina, $modello) : null,
    // 3.16.0: &widget=<id> (dai problemi di Impostazioni > Accessibilità): la tela si apre con quel widget scelto.
    'widget' => is_string($_GET['widget'] ?? null) && preg_match('/^[a-z0-9]{1,20}$/', $_GET['widget']) ? $_GET['widget'] : '',
];
// 3.0.0 (nucleo): le sezioni globali in cima al pannello Sezioni (un clic mette il riferimento nella pagina).
if (function_exists('nucleo_globali_per_editor') && ($_wn_g = nucleo_globali_per_editor((bool)$modello))) {
    $dati['sezioniPronte'] = array_merge($_wn_g, $dati['sezioniPronte']);
    $dati['categorieSezioni'] = ['wn_globali' => 'Sezioni globali'] + $dati['categorieSezioni'];
}
unset($_wn_g);
?>
<!DOCTYPE html>
<html lang="it" data-pannello="<?= h(pannello_aspetto()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Editor: <?= h($pagina['title']) ?></title>
<link rel="stylesheet" href="<?= pannello_file('assets/quill/quill.snow.css') ?>">
<link rel="stylesheet" href="<?= pannello_file('assets/css/aspetti.css') ?>">
<link rel="stylesheet" href="<?= pannello_file('assets/editor/editor.css') ?>">
<?php require_once dirname(__DIR__) . '/includes/marchio.php'; echo marchio_stile(); /* 2.70.0: i colori del marchio, '' senza White label */ ?>
<link rel="stylesheet" href="<?= pannello_file('assets/css/scegli-link.css') ?>"><?php /* 2.2: Scegli dal sito, per i link dei widget e dei testi */ ?>
<meta name="pn-csrf" content="<?= h(csrf_token()) ?>">
<style>.ed-tela[data-misura=t]{width:<?= (int)$dati['tablet'] ?>px}.ed-tela[data-misura=m]{width:<?= min(400, (int)$dati['telefono']) ?>px}
<?= versioni_confronto_css() /* versioni: il confronto nel pannello Revisioni */ ?></style>
<script src="<?= pannello_file('assets/campi-protetti.js') ?>"></script>
</head>
<body class="ed-app">
<header class="ed-barra">
  <a class="ed-indietro" href="<?= h($scheda) ?>" title="Torna alla scheda" aria-label="Torna alla scheda">←</a>
  <?php /* 2.5.x (controllo UX): per header, footer e riquadro di fine articolo sotto il nome c'era l'indirizzo tecnico dell'anteprima
     (/?preview=1&header=3); ora si dice che cosa è. E l'avviso del titolo H1 si legge, non solo nel colore del nome. */ ?>
  <div class="ed-nome"><b id="ed-titolo-pagina"><?= h($pagina['title']) ?></b><small id="ed-percorso"><?= h($modello ? ($nucleoTipo === 'globale' ? 'Sezione globale: la stessa in tutte le pagine che la usano' : ($nucleoTipo === 'scheda' ? 'Disegno della scheda: come esce ogni voce di un elenco' : ($fine ? 'Riquadro in fondo a ogni articolo' : ($popupModello ? 'Popup: la finestra che compare sopra le pagine' : (($pagina['tipo'] ?? '') === 'footer' ? 'Footer: il piede delle pagine' : 'Header: la testata delle pagine'))))) : ($palinsesto ? $palEtichetta : $percorso)) ?><?php if (!$modello && in_array($tipo, ['pagine', 'articoli'], true) && function_exists('lingue_attive') && lingue_attive()): /* 3.16.0 */ ?> &middot; <span id="ed-lingua" lang="<?= h(lingue_di_riga($pagina) ?: lingue_principale()) ?>"><?= h(lingue_nome(lingue_di_riga($pagina) ?: lingue_principale())) ?></span><?php endif; ?></small><small class="ed-avviso-h1" id="ed-avviso-h1" hidden>Manca il titolo principale (H1)</small></div>
  <p class="ed-solo-computer" role="note">L'editor visuale si usa da computer o tablet: su uno schermo così stretto la pagina non ci sta. Puoi cambiare i testi dalla <a href="<?= h($scheda) ?>">scheda</a>.</p>
  <div class="ed-misure" role="group" aria-label="Misura dello schermo">
    <button type="button" data-misura="d" class="attivo" title="Computer" aria-label="Guarda la pagina come su un computer" aria-pressed="true">&#128421;</button>
    <button type="button" data-misura="t" title="Tablet (fino a <?= EDITOR_TABLET ?> px)" aria-label="Guarda la pagina come su un tablet" aria-pressed="false">▭</button>
    <button type="button" data-misura="m" title="Telefono (fino a <?= EDITOR_TELEFONO ?> px)" aria-label="Guarda la pagina come su un telefono" aria-pressed="false">▯</button>
  </div>
  <div class="ed-storia">
    <button type="button" id="ed-annulla" title="Annulla (Ctrl+Z)" aria-label="Annulla l'ultima modifica" disabled>↶</button>
    <button type="button" id="ed-ripeti" title="Ripeti (Ctrl+Y)" aria-label="Ripeti la modifica annullata" disabled>↷</button>
  </div>
  <?php if ($popupModello): ?><a class="ed-b" id="ed-torna-popup" href="<?= h($scheda) ?>">Torna al popup</a><?php endif; ?>
  <?php if ($palinsesto): ?><a class="ed-b" id="ed-torna-palinsesto" href="<?= h($scheda) ?>">Torna al palinsesto</a><?php endif; ?>
  <span class="ed-stato" id="ed-stato" role="status"></span>
  <button type="button" class="ed-b" id="ed-apri-impostazioni">Impostazioni</button>
  <button type="button" class="ed-b" id="ed-apri-revisioni">Revisioni</button>
  <a class="ed-b" id="ed-vedi" href="<?= h($contenitore ? (string)($pagina['vedi'] ?? cms_sito_base() . $percorso) : ($modello ? '..' . $percorso : cms_sito_base() . $percorso . ($pagina['status'] === 'published' ? '' : '?preview=1'))) ?>" target="_blank"><?= $modello ? 'Vedi sul sito' : 'Vedi la pagina' ?></a>
  <?php if ($palinsesto): /* 3.2.0: una versione programmata non ha bozza: si salva e basta, la pagina di sempre non cambia */ ?>
  <button type="button" class="ed-b" id="ed-salva" hidden style="display:none">Salva bozza</button>
  <button type="button" class="ed-b ed-b-primo" id="ed-pubblica" title="Salva questa versione programmata: la pagina di sempre non cambia">Salva la versione</button>
  <?php else: ?>
  <button type="button" class="ed-b" id="ed-salva">Salva bozza</button>
  <button type="button" class="ed-b ed-b-primo" id="ed-pubblica"<?= $dati['puoPubblicare'] ? '' : ' disabled title="Solo un amministratore pubblica (Editor > Impostazioni dell\'editor)"' ?>>Pubblica</button>
  <?php endif; ?>
</header>
<div class="ed-corpo">
  <aside class="ed-pannello">
    <?php /* 2.5.x (scelta di Danilo): schede ARIA vere, frecce sinistra e destra, Inizio e Fine per passare dall'una all'altra */ ?>
    <nav class="ed-schede-pannello" role="tablist" aria-label="Pannello dell'editor">
      <button type="button" role="tab" id="ed-scheda-widget" aria-controls="ed-pannello-widget" data-pannello="widget" class="attivo" aria-selected="true" tabindex="0">Widget</button>
      <?php if ($dati['sezioniPronte']): ?><button type="button" role="tab" id="ed-scheda-sezioni" aria-controls="ed-pannello-sezioni" data-pannello="sezioni" aria-selected="false" tabindex="-1">Sezioni</button><?php endif; ?>
      <button type="button" role="tab" id="ed-scheda-modifica" aria-controls="ed-pannello-modifica" data-pannello="modifica" aria-selected="false" tabindex="-1">Modifica</button>
      <button type="button" role="tab" id="ed-scheda-navigatore" aria-controls="ed-pannello-navigatore" data-pannello="navigatore" aria-selected="false" tabindex="-1">Navigatore</button>
      <?php if ($seoPannello): ?><button type="button" role="tab" id="ed-scheda-seo" aria-controls="ed-pannello-seo" data-pannello="seo" aria-selected="false" tabindex="-1">SEO</button><?php endif; ?>
    </nav>
    <section class="ed-pannello-vista" id="ed-pannello-widget" role="tabpanel" aria-labelledby="ed-scheda-widget">
      <input type="search" id="ed-cerca-widget" placeholder="Cerca un widget…" aria-label="Cerca un widget">
      <?php /* 2.5.x (controllo UX): l'aiuto in cima, dove si legge; in fondo, dopo cento widget, non lo vedeva nessuno */ ?>
      <p class="ed-aiuto ed-aiuto-sopra">Trascina un widget nella pagina, oppure fai clic: entra sotto l'elemento selezionato.</p>
      <?php if ($paginaBlog): ?><p class="ed-aiuto ed-aiuto-blog" role="note"><b>Questa è la pagina del blog.</b> Sul sito il primo widget Ultimi articoli o Griglia di articoli che mostra tutti gli articoli (senza categoria, tag e "Solo i pillar") li divide in pagine: 1, 2, 3 e così via (in Ultimi articoli spegni "Solo i pillar"). Se non ce n'è nessuno, l'elenco del blog esce sotto il disegno. Finché la pagina ha solo il titolo, il blog esce com'è sempre stato.</p><?php endif; ?>
      <p class="ed-aiuto" id="ed-widget-nessuno" hidden>Nessun widget con questo nome. Prova con un'altra parola (per esempio: titolo, foto, pulsante, form).</p>
      <div id="ed-elenco-widget"></div>
    </section>
    <?php if ($dati['sezioniPronte']): ?>
    <section class="ed-pannello-vista" id="ed-pannello-sezioni" role="tabpanel" aria-labelledby="ed-scheda-sezioni" hidden>
      <input type="search" id="ed-cerca-sezioni" placeholder="Cerca una sezione…" aria-label="Cerca una sezione">
      <div id="ed-elenco-sezioni"></div>
      <p class="ed-aiuto">Fai clic su una sezione: entra sotto quella selezionata (o in fondo alla pagina). Oppure trascinala nel punto che vuoi. Una volta dentro è una sezione normale: cambi testi, colori e widget come sempre.</p>
    </section>
    <?php endif; ?>
    <section class="ed-pannello-vista" id="ed-pannello-modifica" role="tabpanel" aria-labelledby="ed-scheda-modifica" hidden>
      <div class="ed-modifica-testa"><b id="ed-modifica-nome">Niente selezionato</b><span id="ed-modifica-azioni"></span></div>
      <nav class="ed-schede-controlli" id="ed-schede-controlli"></nav>
      <div id="ed-controlli"><p class="ed-aiuto">Fai clic su un elemento della pagina per modificarlo.</p></div>
    </section>
    <section class="ed-pannello-vista" id="ed-pannello-navigatore" role="tabpanel" aria-labelledby="ed-scheda-navigatore" hidden>
      <div id="ed-navigatore"></div>
      <button type="button" class="ed-b" id="ed-aggiungi-sezione">+ Aggiungi una sezione</button>
    </section>
    <?php if ($seoPannello): // 2.64.0 (proposta 24): anteprima di Google, dati per Google, controllo e link suggeriti, mentre scrivi ?>
    <section class="ed-pannello-vista ed-pseo" id="ed-pannello-seo" role="tabpanel" aria-labelledby="ed-scheda-seo" hidden>
      <div class="ed-pseo-google" id="ed-pseo-google" data-misura="computer">
        <div class="ed-pseo-misure" role="group" aria-label="Anteprima di Google"><button type="button" class="ed-b ed-b-piccolo attivo" data-pseo-misura="computer" aria-pressed="true">Computer</button><button type="button" class="ed-b ed-b-piccolo" data-pseo-misura="telefono" aria-pressed="false">Telefono</button></div>
        <div class="ed-pseo-risultato"><span class="ed-pseo-sito" id="ed-pseo-sito"></span><span class="ed-pseo-titolo" id="ed-pseo-titolo"></span><span class="ed-pseo-desc" id="ed-pseo-desc"></span></div>
      </div>
      <label>Titolo per Google (vuoto = il titolo)<input type="text" id="ed-pseo-seo-titolo" maxlength="255"></label>
      <small class="ed-pseo-conta" id="ed-pseo-conta-titolo"></small>
      <label>Descrizione per Google<textarea id="ed-pseo-seo-descrizione" rows="3" maxlength="1000"></textarea></label>
      <small class="ed-pseo-conta" id="ed-pseo-conta-desc"></small>
      <label>Parola chiave principale<input type="text" id="ed-pseo-keyword" maxlength="255" placeholder="per esempio: idraulico a Bologna"></label>
      <?php if ($seoPannello['intenzioni']): ?><label>Intenzione di ricerca<select id="ed-pseo-intenzione"><option value="">Non scelta</option><?php foreach ($seoPannello['intenzioni'] as $k => $n): ?><option value="<?= h($k) ?>"><?= h($n) ?></option><?php endforeach; ?></select></label><?php endif; ?>
      <label>In breve (da 40 a 60 parole)<textarea id="ed-pseo-tldr" rows="3" maxlength="2000"></textarea></label>
      <label>Domande frequenti<textarea id="ed-pseo-faq" rows="4" placeholder="Prima riga la domanda, sotto la risposta. Una riga vuota fra una domanda e l'altra."></textarea></label>
      <div class="ed-pseo-azioni"><button type="button" class="ed-b ed-b-primo" id="ed-pseo-salva">Salva i dati per Google</button><span class="ed-aiuto" id="ed-pseo-esito" role="status"></span></div>
      <?php if ($seoPannello['importante']): ?><div class="ed-pseo-importante"><button type="button" class="ed-b" id="ed-pseo-importante">Segna come aggiornamento importante</button><small id="ed-pseo-aggiornato"><?= $seoPannello['aggiornato'] !== '' ? 'Ultimo: ' . h($seoPannello['aggiornato']) . '.' : 'Sul sito esce "Aggiornato il" con la data di oggi: usalo solo quando hai cambiato davvero il contenuto.' ?></small></div><?php endif; ?>
      <div class="ed-seo ed-pseo-controllo" id="ed-pseo-controllo"><p class="ed-aiuto">Il controllo parte quando apri questa linguetta.</p></div>
    </section>
    <?php endif; ?>
  </aside>
  <main class="ed-tela-cornice">
    <div class="ed-tela" id="ed-tela" data-misura="d">
      <iframe id="ed-iframe" src="editor-anteprima.php?tipo=<?= $tipo ?>&amp;id=<?= $id ?>" title="Anteprima della pagina"></iframe>
    </div>
  </main>
  <!-- versioni: il pannello Revisioni, a destra della tela. Stessa tabella e stesso confronto della pagina Versioni. -->
  <aside class="ed-revisioni" id="ed-revisioni" hidden>
    <div class="ed-revisioni-testa"><h2>Revisioni</h2><button type="button" class="ed-b ed-b-piccolo" id="ed-chiudi-revisioni" title="Chiudi" aria-label="Chiudi le revisioni">&#10005;</button></div>
    <p class="ed-aiuto">Ogni salvataggio e ogni pubblicazione lasciano una versione. <b>Cosa è cambiato</b> la confronta con la precedente; <b>Carica nella tela</b> la porta qui, e la pagina cambia solo quando pubblichi di nuovo.</p>
    <div id="ed-elenco-revisioni" class="ed-revisioni-elenco"></div>
    <div class="ed-revisioni-piede">
      <a class="ed-b" id="ed-tutte-versioni" href="versioni.php?ambito=<?= h(editor_ambito($tipo)) ?>&amp;oggetto=<?= $id ?>" target="_blank">Tutte le versioni, anteprima e ripristino</a>
      <?php if ($dati['haHtml']): ?><button type="button" class="ed-b ed-b-pericolo" id="ed-togli-editor">Torna al contenuto della scheda</button><?php endif; ?>
    </div>
  </aside>
</div>

<dialog id="ed-dialogo-impostazioni" class="ed-dialogo">
  <form method="dialog" id="ed-form-impostazioni">
    <h2>Impostazioni della pagina</h2>
    <label>Titolo<input name="titolo" required maxlength="500"></label>
    <label>Indirizzo<span class="ed-slug"><i>/</i><input name="slug" pattern="[a-z0-9\-]+" <?= $dati['slugFisso'] ? 'disabled' : '' ?>><i>/</i></span>
      <small>Se cambi l'indirizzo di un contenuto già pubblicato, dal vecchio parte da solo un redirect 301 al nuovo.</small></label>
    <label>Titolo per Google (vuoto = il titolo)<input name="seo_titolo" maxlength="255"></label>
    <label>Descrizione per Google<textarea name="seo_descrizione" rows="3" maxlength="1000"></textarea></label>
    <label>Indicizzazione<select name="robots"><option value="">Normale (index)</option><option value="noindex">Nascosta a Google (noindex)</option></select></label>
    <label>Stato<select name="stato"><option value="published">Pubblicata</option><option value="draft">Bozza (non visibile sul sito)</option></select></label>
    <?php if ($opzioniModelli): ?>
    <div class="ed-due">
      <label>Header di questa pagina<select name="header_id"><?php foreach ($opzioniModelli['header'] as $k => $n) echo '<option value="' . h($k) . '">' . h($n) . '</option>'; ?></select></label>
      <label>Footer di questa pagina<select name="footer_id"><?php foreach ($opzioniModelli['footer'] as $k => $n) echo '<option value="' . h($k) . '">' . h($n) . '</option>'; ?></select></label>
    </div>
    <?php endif; ?>
    <p class="ed-errore" id="ed-impostazioni-errore" hidden></p>
    <?php if ($dati['controlloSeo']): ?><div class="ed-seo" id="ed-seo"></div><?php endif; ?>
    <?php if ($seoPannello): ?><p class="ed-aiuto">Parola chiave, In breve e anteprima di Google stanno nella linguetta SEO accanto alla tela.</p><?php endif; ?>
    <div class="ed-dialogo-azioni"><button type="button" class="ed-b" value="chiudi" data-chiudi>Annulla</button><button type="submit" class="ed-b ed-b-primo">Salva impostazioni</button></div>
  </form>
</dialog>

<?php if ($seoPannello): // 2.64.0: "Ti mancano N cose" al clic su Pubblica ?>
<dialog id="ed-dialogo-mancano" class="ed-dialogo">
  <h2 id="ed-mancano-titolo">Ti mancano alcune cose</h2>
  <p class="ed-aiuto">Prima di pubblicare, per farti trovare meglio su Google e sui social:</p>
  <ul id="ed-mancano-elenco" class="ed-mancano-elenco"></ul>
  <div class="ed-dialogo-azioni"><button type="button" class="ed-b" id="ed-mancano-pubblica">Pubblica lo stesso</button><button type="button" class="ed-b ed-b-primo" id="ed-mancano-sistema">Sistema adesso</button></div>
</dialog>
<?php endif; ?>

<dialog id="ed-dialogo-media" class="ed-dialogo ed-dialogo-largo">
  <h2 id="ed-media-titolo">Immagini</h2>
  <div class="ed-media-testa">
    <label class="ed-b"><span id="ed-media-carica-testo">Carica un'immagine</span><input type="file" id="ed-media-file" accept="image/jpeg,image/png,image/gif,image/webp"></label>
    <label class="ed-media-url">oppure incolla un indirizzo<input type="url" id="ed-media-url" placeholder="https://…" aria-label="Indirizzo di un'immagine"><button type="button" class="ed-b" id="ed-media-usa-url">Usa</button></label>
  </div>
  <div class="ed-media-filtri">
    <select id="ed-media-cartella" aria-label="Cartella delle immagini"><option value="">Tutte le cartelle</option></select>
    <input type="search" id="ed-media-cerca" placeholder="Cerca nel nome…" aria-label="Cerca un'immagine per nome">
    <span class="ed-aiuto" id="ed-media-conta" role="status"></span>
  </div>
  <p class="ed-errore" id="ed-media-errore" hidden></p>
  <div class="ed-media-griglia" id="ed-media-griglia"></div>
  <div class="ed-media-pagine" id="ed-media-pagine"></div>
  <div class="ed-dialogo-azioni"><button type="button" class="ed-b" data-chiudi>Chiudi</button></div>
</dialog>

<script id="ed-dati" type="application/json"><?= str_replace('</', '<\/', json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></script>
<script src="<?= pannello_file('assets/quill/quill.js') ?>"></script>
<script src="<?= pannello_file('assets/editor/Sortable.min.js') ?>"></script>
<script src="<?= pannello_file('assets/scegli-link.js') ?>"></script>
<script src="<?= pannello_file('assets/editor/editor.js') ?>"></script>
<?php if (!empty($dati['nucleo'])): ?><link rel="stylesheet" href="<?= pannello_file('assets/editor/nucleo.css') ?>"><script src="<?= pannello_file('assets/editor/nucleo.js') ?>"></script><?php endif; /* 3.0.0 */ ?>
</body>
</html>
