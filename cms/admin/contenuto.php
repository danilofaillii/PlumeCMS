<?php
/**
 * La scheda di un articolo, di una pagina o di un contenuto di un modulo: titolo e permalink,
 * editor Visuale/Testo, estratto; a destra Pubblica (stato, data, ora, anteprima), Categorie, Tag,
 * Immagine in evidenza, Attributi; sotto SEO, risposte dirette, revisioni.
 *   contenuto.php?tipo=articoli&id=12      contenuto.php?tipo=pagine (nuova)
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/contenuti.php';
require_once dirname(__DIR__) . '/includes/editor.php';
require_once dirname(__DIR__) . '/includes/social.php'; // 1.5.0: il riquadro Social
require_once dirname(__DIR__) . '/includes/seo-schema.php'; // 2.29.0: i dati per Google in più (Prodotto, How-to, Video)
if (is_file(dirname(__DIR__) . '/includes/autori.php')) require_once dirname(__DIR__) . '/includes/autori.php'; // 2.64.0: autori, intenzione, data vera
require_login();
// Un contenuto nuovo nasce nell'editor visuale: la scheda classica serve solo ai contenuti che esistono già.
if (empty($_GET['id']) && $_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_GET['scheda'])) { header('Location: editor.php?nuova=1&tipo=' . (isset(contenuti_tipi()[$_GET['tipo'] ?? '']) && ($_GET['tipo'] ?? '') !== 'pagine' ? $_GET['tipo'] : 'pagine')); exit; }

sito_schema_aggiorna();
if (function_exists('seo_c_installa')) seo_c_installa(); // 2.64.0
$seoC = function_exists('seo_c_pronto') && seo_c_pronto();

$tipo = isset(contenuti_tipi()[$_GET['tipo'] ?? '']) ? $_GET['tipo'] : 'articoli';
$T = contenuti_tipo($tipo);
$id = (int)($_GET['id'] ?? 0);
$r = $id ? contenuti_leggi($tipo, $id) : null;
if ($id && !$r) { http_response_code(404); exit($T['Uno'] . ' non trovat' . contenuti_desinenza($T) . '. <a href="contenuti.php?tipo=' . $tipo . '">Torna all\'elenco</a>'); }
$nuovo = !$r;
$adminTitle = $nuovo ? 'Aggiungi ' . $T['uno'] : 'Modifica ' . $T['uno'];
$autore = (string)(current_user()['username'] ?? '');
$home = $tipo === 'pagine' && $r && $r['slug'] === (string)get_setting('pagina_home', '') && (string)($r['lingua'] ?? '') === ''; // 3.16.0: la traduzione della home non è la home

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $azioneSc = (string)($_POST['azione'] ?? 'salva');
        // 3.16.0: "Crea la versione in inglese" (azione traduci:en): una copia in bozza, collegata, da tradurre.
        if (preg_match('/^traduci:([a-z]{2})$/', $azioneSc, $mt)) {
            if (!function_exists('lingue_attive') || !lingue_attive() || !in_array($tipo, ['pagine', 'articoli'], true)) throw new RuntimeException('Il sito ha una lingua sola.');
            $nuovaT = lingue_crea_traduzione($tipo, $id, $mt[1], $autore);
            flash('success', 'Versione in ' . mb_strtolower(lingue_nome($mt[1], false)) . ' creata in bozza: traduci il titolo, l\'indirizzo e i testi, poi pubblicala.');
            header('Location: contenuto.php?tipo=' . $tipo . '&id=' . $nuovaT);
            exit;
        }
        switch ($azioneSc) {
            case 'cestina':
                if ($home) throw new RuntimeException('La home non va nel cestino.');
                contenuti_cestina($tipo, [$id]);
                flash('success', $T['Uno'] . ' spostat' . contenuti_desinenza($T) . ' nel cestino.');
                header('Location: contenuti.php?tipo=' . $tipo);
                exit;
            case 'lingua': // 3.16.0: la lingua di questo contenuto (includes/lingue.php)
                if (!function_exists('lingue_attive') || !lingue_attive() || !in_array($tipo, ['pagine', 'articoli'], true)) throw new RuntimeException('Il sito ha una lingua sola.');
                lingue_cambia_lingua($tipo, $id, (string)($_POST['lingua_contenuto'] ?? ''));
                flash('success', 'Lingua cambiata.');
                break;
            case 'scollega':
                if (!function_exists('lingue_attive') || !lingue_attive() || !in_array($tipo, ['pagine', 'articoli'], true)) throw new RuntimeException('Il sito ha una lingua sola.');
                lingue_scollega($tipo, $id);
                flash('success', 'Tolto dalle traduzioni: il contenuto resta com\'è, solo non è più collegato alle altre lingue.');
                break;
            case 'ripristina':
                contenuti_ripristina_revisione($tipo, $id, (int)$_POST['revisione'], $autore);
                flash('success', 'Revisione ripristinata.');
                break;
            default:
                $d = $_POST;
                $d['faq'] = admin_faq_da_testo((string)($_POST['faq_testo'] ?? ''));
                if (($d['invio'] ?? '') === 'bozza') $d['stato'] = 'bozza';
                elseif (($d['invio'] ?? '') === 'pubblica') $d['stato'] = 'pubblicato';
                if ($home && ($d['stato'] ?? '') === 'bozza') throw new RuntimeException('La home non può andare in bozza.');
                $eraBozza = !$id || contenuti_stato($tipo, contenuti_leggi($tipo, $id) ?: []) === 'bozza';
                $id = contenuti_salva($tipo, $id, $d, $autore);
                // 1.4.2: "Pubblica" su un contenuto in bozza pubblica anche quello che c'è nell'editor visuale. Prima la bozza
                // dell'editor restava indietro: l'articolo scritto nell'editor (Salva bozza) e pubblicato da qui usciva senza testo.
                // "Aggiorna" su un contenuto già online no: una bozza dell'editor in lavorazione resta bozza.
                if ($eraBozza && ($d['invio'] ?? '') === 'pubblica') {
                    $bozzaEditor = editor_decodifica(editor_pagina($id, $tipo)['struttura_bozza'] ?? null);
                    if ($bozzaEditor !== null) editor_salva($id, $bozzaEditor, true, $autore, 'pubblicato dalla scheda', $tipo);
                }
                // 1.5.0: i testi del riquadro Social, nella loro tabella (un salvataggio rapido dall'elenco non li tocca).
                if (array_key_exists('social_testo', $d)) social_contenuto_salva($tipo, $id, $d);
                // 2.29.0: i dati per Google in più (schema[...]), nella colonna seo_schema; con un campo sbagliato restano quelli di prima.
                $erroriSchema = seo_schema_salva($tipo, $id, $d);
                if ($erroriSchema) flash('error', seo_schema_errori_testo($erroriSchema));
                // 2.1: i riquadri dei moduli e degli addon nella scheda (filtro scheda_riquadri, sotto) salvano i loro campi qui.
                // Chi ascolta controlla da sé chi può farlo (per esempio solo l'amministratore) e che il suo campo sia arrivato.
                cms_evento('scheda_salvata', $tipo, $id, $d);
                $salvato = contenuti_leggi($tipo, $id);
                $stato = contenuti_stato($tipo, $salvato);
                $o = contenuti_desinenza($T); // audit 2026-11: prima "Pagina aggiornato"
                flash('success', $nuovo ? $T['Uno'] . ' creat' . $o . ($stato === 'bozza' ? ' in bozza.' : ($stato === 'programmato' ? ' e programmat' . $o . '.' : ' e pubblicat' . $o . '.')) : $T['Uno'] . ' aggiornat' . $o . '.');
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
        if (!$id) { $r = $_POST + ['id' => 0]; }
    }
    if ($id) { header('Location: contenuto.php?tipo=' . $tipo . '&id=' . $id); exit; }
}

// Valori del modulo: dalla riga oppure, dopo un errore su un contenuto nuovo, da quello che era stato scritto.
$sc = [
    'title' => $r['title'] ?? '', 'slug' => $r['slug'] ?? '', 'contenuto' => $r[$T['campo_contenuto']] ?? ($r['contenuto'] ?? ''),
    'excerpt' => sito_4byte_veri((string)($r['excerpt'] ?? '')), 'author' => $r['author'] ?? (string)cms_impostazione('autore_predefinito', ''),
    'seo_title' => $r['seo_title'] ?? '', 'seo_description' => $r['seo_description'] ?? '', 'meta_description' => $r['meta_description'] ?? '',
    'robots' => $r['robots'] ?? '', 'tldr' => sito_4byte_veri((string)($r['tldr'] ?? '')), 'faq_testo' => isset($r['faq_testo']) ? $r['faq_testo'] : admin_faq_a_testo($r['faq'] ?? ''),
    'immagine' => $r['immagine_url'] ?? ($r['immagine'] ?? ($r['featured_image'] ?? '')), 'immagine_alt' => $r['featured_image_alt'] ?? ($r['immagine_alt'] ?? ''),
    'type' => $r['type'] ?? 'cluster', 'keyword_target' => $r['keyword_target'] ?? '', 'keywords_secondarie' => $r['keywords_secondarie'] ?? '',
    'cta' => $r['cta'] ?? '', 'pillar_ref' => $r['pillar_ref'] ?? '', 'pillar_title' => $r['pillar_title'] ?? '', 'author_quote' => $r['author_quote'] ?? '',
    'content_format' => $r['content_format'] ?? 'html',
    'intenzione' => (string)($r['intenzione'] ?? ''), // 2.64.0
];
$quando = $r && !empty($r['id']) ? contenuti_quando($tipo, $r) : '';
$sc['data'] = $r['data'] ?? (substr($quando, 0, 10) ?: date('Y-m-d'));
// Un contenuto nuovo parte da adesso: "Pubblica" lo mette online subito (fino alla 1.2.7 partiva dalle 06:00 di oggi).
$sc['ora'] = $r['ora'] ?? (substr($quando, 11, 5) ?: date('H:i'));
$stato = $r && !empty($r['id']) ? contenuti_stato($tipo, $r) : 'bozza';
$sc['stato'] = $r['stato'] ?? ($stato === 'bozza' ? 'bozza' : 'pubblicato');
$cats = $T['tassonomie'] ? ($r && !empty($r['id']) ? contenuti_categorie_di($r) : (array)($r['categorie'] ?? [])) : [];
$tagNomi = $T['tassonomie'] ? ($r && !empty($r['id']) ? contenuti_tag_di($r) : sito_lista((string)($r['tags'] ?? ''))) : [];
$percorso = $r && !empty($r['id']) ? contenuti_percorso($tipo, $r) : '/' . ($sc['slug'] ?: 'nuovo') . '/';
$conEditor = $r && !empty($r['id']) && (trim((string)$r['struttura']) !== '' || trim((string)$r['struttura_bozza']) !== '');
$revisioni = $id ? contenuti_revisioni($tipo, $id) : [];
$parole = contenuti_parole((string)$sc['contenuto']);
$csrf = csrf_token();

require_once __DIR__ . '/includes/admin-header.php';
?>
<link rel="stylesheet" href="<?= pannello_file('assets/css/contenuti.css') ?>">

<form method="post" id="sc-form" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="azione" value="salva"><input type="hidden" name="invio" id="sc-invio" value="">
  <input type="hidden" name="content_format" value="<?= h($sc['content_format']) ?>">
  <div class="sc-griglia">
    <div>
      <input class="sc-titolo" type="text" name="title" id="sc-title" value="<?= h($sc['title']) ?>" placeholder="Aggiungi il titolo" required autocomplete="off">
      <div class="sc-permalink">
        <b>Permalink:</b> <span><?= h(cms_url_sito()) ?></span><?= $home ? '<span>/</span><input type="hidden" name="slug" value="' . h($sc['slug']) . '">' : '' ?>
        <?php if (!$home): ?><span>/</span><input type="text" name="slug" id="sc-slug" value="<?= h($sc['slug']) ?>" pattern="[a-z0-9\-]+" placeholder="indirizzo" <?= $nuovo ? 'data-auto="1"' : '' ?>><span>/</span><?php endif; ?>
        <?php if (!$nuovo): ?><a href="<?= h(cms_sito_base() . $percorso) ?><?= $stato === 'pubblicato' ? '' : '?preview=1' ?>" target="_blank"><?= $stato === 'pubblicato' ? 'Visualizza' : 'Anteprima' ?></a><?php endif; ?>
        <?php if (!$nuovo && $stato === 'pubblicato'): ?><small>Se lo cambi, dal vecchio indirizzo parte un redirect 301.</small><?php endif; ?>
      </div>

      <?php if ($conEditor): ?>
      <div class="sc-editor-visuale"><span><b>Composto con l'editor visuale.</b> Sul sito esce la struttura dell'editor; il testo qui sotto resta come riserva e per le ricerche.</span><a class="btn btn-primary btn-sm" href="editor.php?tipo=<?= $tipo ?>&amp;id=<?= $id ?>">Apri nell'editor visuale</a></div>
      <?php elseif (!$nuovo): ?>
      <div class="sc-editor-visuale"><span>Vuoi comporlo a sezioni e widget con l'editor visuale?</span><a class="btn btn-secondary btn-sm" href="editor.php?tipo=<?= $tipo ?>&amp;id=<?= $id ?>">Apri nell'editor visuale</a></div>
      <?php endif; ?>

      <div class="te" id="te">
        <div class="te-schede">
          <button type="button" class="btn btn-secondary btn-sm" style="margin-right:auto;background:var(--coral);color:var(--su-accento);border:0" data-al-clic="teInfografica()">+ Infografica</button>
          <button type="button" class="btn btn-secondary btn-sm" style="margin-right:.5rem" data-al-clic="scMediaPer('teInserisciImmagine')">+ Immagine</button>
          <button type="button" data-scheda="visuale" class="attivo">Visuale</button>
          <button type="button" data-scheda="testo">Testo</button>
        </div>
        <?php if ($sc['content_format'] === 'markdown'): ?>
        <div class="te-md">Questo testo è in <b>Markdown</b>. La scheda Visuale lo mostra convertito: appena salvi da Visuale diventa HTML per sempre. Da Testo resta Markdown.</div>
        <?php endif; ?>
        <div class="te-barra" id="te-barra">
          <select data-cmd="formatBlock" title="Formato"><option value="p">Paragrafo</option><option value="h2">Titolo 2</option><option value="h3">Titolo 3</option><option value="h4">Titolo 4</option><option value="blockquote">Citazione</option></select>
          <span class="te-sep"></span>
          <button type="button" data-cmd="bold" title="Grassetto (Ctrl+B)"><b>B</b></button>
          <button type="button" data-cmd="italic" title="Corsivo (Ctrl+I)"><i>I</i></button>
          <button type="button" data-cmd="underline" title="Sottolineato"><u>U</u></button>
          <button type="button" data-cmd="strikeThrough" title="Barrato"><s>S</s></button>
          <span class="te-sep"></span>
          <button type="button" data-cmd="insertUnorderedList" title="Elenco puntato">• ≡</button>
          <button type="button" data-cmd="insertOrderedList" title="Elenco numerato">1. ≡</button>
          <span class="te-sep"></span>
          <button type="button" data-az="link" title="Link (Ctrl+K)">&#128279;</button>
          <button type="button" data-cmd="unlink" title="Togli il link">⛓</button>
          <button type="button" data-cmd="insertHorizontalRule" title="Linea">&mdash;</button>
          <span class="te-sep"></span>
          <button type="button" data-cmd="removeFormat" title="Togli la formattazione">Tx</button>
          <button type="button" data-cmd="undo" title="Annulla">↶</button>
          <button type="button" data-cmd="redo" title="Ripeti">↷</button>
        </div>
        <div class="te-visuale" id="te-visuale" contenteditable="true" spellcheck="true"></div>
        <textarea class="te-testo" id="te-testo" name="contenuto" hidden><?= h($sc['contenuto']) ?></textarea>
        <div class="te-piede"><span id="te-parole"><?= $parole ?> parole</span><span>Ctrl+S salva</span></div>
      </div>

      <div class="sc-scatola">
        <h3>Estratto</h3>
        <div class="sc-corpo">
          <textarea name="excerpt" rows="3"><?= h($sc['excerpt']) ?></textarea>
          <div class="hint">Il riassunto breve per le schede e i social. Se resta vuoto, si usa la descrizione per Google.</div>
        </div>
      </div>

      <?php // 1.5.0: i testi per i social, usati dall'email del mattino e da Social > Testi dei contenuti.
      $soc = $id ? social_contenuto($tipo, $id) : ['testo' => '', 'linkedin' => '', 'facebook' => '', 'whatsapp' => ''];
      $socImg = $id && $r ? social_immagini($tipo, $r) : ['og' => '', 'ig' => '']; ?>
      <div class="sc-scatola" id="social">
        <h3>Social</h3>
        <div class="sc-corpo">
          <label for="social_testo">Testo per i social</label>
          <textarea name="social_testo" id="social_testo" rows="4" placeholder="Due o tre righe che fanno venire voglia di leggere. Il link e gli hashtag li aggiunge il CMS."><?= h(social_testo_vero($soc['testo'])) ?></textarea>
          <div class="hint">Lo stesso testo va su tutti i canali, con il link e gli hashtag di Social &gt; Impostazioni. Se resta vuoto si usa l'estratto. Le emoji vanno bene.</div>
          <details class="sc-social-canali"<?= $soc['linkedin'] . $soc['facebook'] . $soc['whatsapp'] !== '' ? ' open' : '' ?>>
            <summary>Un testo diverso per un canale</summary>
            <label for="social_linkedin">LinkedIn</label><textarea name="social_linkedin" id="social_linkedin" rows="3"><?= h(social_testo_vero($soc['linkedin'])) ?></textarea>
            <label for="social_facebook">Facebook e Instagram</label><textarea name="social_facebook" id="social_facebook" rows="3"><?= h(social_testo_vero($soc['facebook'])) ?></textarea>
            <label for="social_whatsapp">WhatsApp e Telegram</label><textarea name="social_whatsapp" id="social_whatsapp" rows="3"><?= h(social_testo_vero($soc['whatsapp'])) ?></textarea>
            <div class="hint">Vuoto = il testo per i social qui sopra.</div>
          </details>
          <?php if ($socImg['og'] !== ''): ?>
          <div class="sc-social-img"><a href="<?= h(social_relativo($socImg['og'])) ?>" target="_blank"><img src="<?= h(social_relativo($socImg['og'])) ?>" alt="Immagine per LinkedIn e Facebook"></a><a href="<?= h(social_relativo($socImg['ig'])) ?>" target="_blank"><img src="<?= h(social_relativo($socImg['ig'])) ?>" alt="Immagine per Instagram"></a></div>
          <div class="hint">Le due immagini per i social, fatte dall'immagine in evidenza: 1200x630 per LinkedIn e Facebook, 1080x1350 per Instagram.</div>
          <?php elseif ($id): ?><div class="hint">Con un'immagine in evidenza qui compaiono anche le due immagini per i social.</div><?php endif; ?>
        </div>
      </div>

      <div class="sc-scatola">
        <h3>SEO e Google</h3>
        <div class="sc-corpo">
          <label>Titolo per Google (vuoto = il titolo)</label><input type="text" name="seo_title" value="<?= h($sc['seo_title']) ?>" maxlength="255">
          <label>Descrizione per Google</label><textarea name="meta_description" rows="2" maxlength="500" id="sc-meta"><?= h($sc['meta_description']) ?></textarea>
          <div class="hint"><span id="sc-meta-conta"><?= mb_strlen($sc['meta_description']) ?></span>/160 caratteri. Vale per lo snippet nei risultati.</div>
          <label>Descrizione alternativa (se diversa dalla meta)</label><textarea name="seo_description" rows="2"><?= h($sc['seo_description']) ?></textarea>
          <?php if ($T['attributi']): ?>
          <div class="sc-riga">
            <div><label>Keyword principale</label><input type="text" name="keyword_target" value="<?= h($sc['keyword_target']) ?>"></div>
            <div><label>Keyword correlate (virgola)</label><input type="text" name="keywords_secondarie" value="<?= h($sc['keywords_secondarie']) ?>"></div>
          </div>
          <?php elseif ($tipo === 'pagine'): // 2.35.0: la parola chiave anche per le pagine ?>
          <label for="sc-keyword">Parola chiave principale</label><input type="text" name="keyword_target" id="sc-keyword" value="<?= h($sc['keyword_target']) ?>" maxlength="255" placeholder="per esempio: idraulico a Bologna">
          <?php endif; ?>
          <?php if ($seoC && in_array($tipo, ['articoli', 'pagine'], true)): // 2.64.0: l'intenzione di ricerca (includes/seo-contenuti.php) ?>
          <label for="sc-intenzione">Intenzione di ricerca</label>
          <select name="intenzione" id="sc-intenzione"><option value="">Non scelta</option><?php foreach (SEO_C_INTENZIONI as $k => $n): ?><option value="<?= h($k) ?>" <?= $sc['intenzione'] === $k ? 'selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select>
          <div class="hint">Cosa vuole chi cerca la parola chiave. Il Controllo SEO ti consiglia la forma del testo che gli serve.</div>
          <?php endif; ?>
          <label>Indicizzazione</label>
          <select name="robots"><option value="" <?= $sc['robots'] === '' ? 'selected' : '' ?>>Automatica (visibile a Google)</option><option value="index" <?= $sc['robots'] === 'index' ? 'selected' : '' ?>>Sempre visibile</option><option value="noindex" <?= $sc['robots'] === 'noindex' ? 'selected' : '' ?>>Nascosto a Google (noindex)</option></select>
          <?php if ($id && seo_schema_per_tipo($tipo)): // 2.29.0: Prodotto, How-to, Video (includes/seo-schema.php, admin/assets/seo-schema.js) ?>
          <?= seo_schema_form_html(seo_schema_leggi((string)($r['seo_schema'] ?? ''))) ?>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($id && seo_schema_per_tipo($tipo)): ?><script src="<?= pannello_file('assets/seo-schema.js') ?>" defer></script><?php endif; ?>

      <?php // seo: il controllo come Rank Math (includes/seo.php, seo_analisi). Il pulsante ricontrolla i campi del modulo senza salvare.
      require_once dirname(__DIR__) . '/includes/seo.php';
      $seoAnalisi = seo_analisi($sc + ['faq' => admin_faq_da_testo((string)$sc['faq_testo']), 'tipo_contenuto' => $tipo, 'id' => $id]); // 2.29.0: tipo e id per i link suggeriti ?>
      <div class="sc-scatola" id="seo-controllo">
        <h3>Controllo SEO: <?= $seoAnalisi['punteggio'] ?>/100</h3>
        <div class="sc-corpo">
          <div id="seo-controllo-corpo"><?= seo_analisi_html($seoAnalisi) ?></div>
          <div style="display:flex;justify-content:space-between;align-items:center;margin-top:.6rem;gap:.5rem;flex-wrap:wrap"><span class="hint"><?php if (($seoAnalisi['regole'] ?? '') === 'moderne'): ?>Leggibilità, parola chiave nel titolo e nell'apertura, lunghezza rispetto alle altre pagine del sito. Per le regole delle 1000 parole e dell'1,8%: <a href="seo.php?scheda=schema#controllo-testo">SEO e AEO</a>.<?php else: ?>Le soglie (densità 1,8% e 1,5%, parole del primo paragrafo, In breve) stanno in <a href="seo.php?scheda=schema">SEO e AEO</a>.<?php endif; ?></span><button type="button" class="btn btn-secondary btn-sm" id="seo-ricontrolla">Ricontrolla</button></div>
        </div>
      </div>
      <script src="<?= pannello_file('assets/seo-controllo.js') ?>" defer></script>
      <?php if ($id && is_admin() && seo_google_sa() && $stato === 'pubblicato'): // 2.66.0: i dati di Search Console della pagina (includes/seo-gsc.php, assets/seo-google.js) ?>
      <div class="sc-scatola" id="seo-google" data-tipo="<?= h($tipo) ?>" data-id="<?= (int)$id ?>">
        <h3>Su Google</h3>
        <div class="sc-corpo"><div id="seo-google-corpo"><p class="hint">Leggo i dati di Search Console...</p></div>
          <div style="margin-top:.5rem"><button type="button" class="btn btn-secondary btn-sm" id="seo-google-rileggi">Rileggi da Search Console</button> <a class="hint" href="seo.php?scheda=prestazioni#opportunita">Tutte le opportunità</a></div></div>
      </div>
      <script src="<?= pannello_file('assets/seo-google.js') ?>" defer></script>
      <?php endif; ?>

      <div class="sc-scatola">
        <h3>Risposte dirette (motori di ricerca e IA)</h3>
        <div class="sc-corpo">
          <label>In breve</label><textarea name="tldr" rows="3"><?= h($sc['tldr']) ?></textarea>
          <div class="hint">Da 40 a 60 parole. Risponde subito alla domanda principale, in cima al testo.</div>
          <label>Domande frequenti</label><textarea name="faq_testo" rows="6"><?= h($sc['faq_testo']) ?></textarea>
          <div class="hint">Un blocco per domanda: prima riga la domanda, sotto la risposta. Blocchi separati da una riga vuota. Entrano nei dati per Google (FAQPage).</div>
        </div>
      </div>

      <?php if ($revisioni): ?>
      <div class="sc-scatola chiusa">
        <h3>Revisioni (<?= count($revisioni) ?>)</h3>
        <div class="sc-corpo">
          <div class="hint" style="margin-bottom:.5rem">Ogni salvataggio tiene una copia di com'era prima. Ripristinare riporta titolo, testo, indirizzo e tutto il resto a quella versione; la versione di adesso finisce qui sotto.</div>
          <?php foreach ($revisioni as $rev): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;padding:.35rem 0;border-bottom:1px solid var(--border);font-size:.85rem">
            <span><?= h($rev['creato']) ?> <span class="hint" style="display:inline"><?= h($rev['autore']) ?><?= $rev['nota'] ? ' · ' . h($rev['nota']) : '' ?> · <?= round($rev['peso'] / 1024) ?> KB</span></span>
            <button type="submit" class="btn btn-secondary btn-sm" formaction="contenuto.php?tipo=<?= $tipo ?>&amp;id=<?= $id ?>" name="azione" value="ripristina" data-campo="revisione" data-valore="<?= $rev['id'] ?>" data-conferma="Ripristinare la versione del <?= h($rev['creato']) ?>?">Ripristina</button>
          </div>
          <?php endforeach; ?>
          <input type="hidden" name="revisione" value="">
        </div>
      </div>
      <?php endif; ?>
    </div>

    <aside>
      <div class="sc-scatola">
        <h3>Pubblica</h3>
        <div class="sc-corpo">
          <div class="sc-stato-riga">Stato: <b><?= $nuovo ? 'Nuovo' : CONTENUTI_STATI[$stato] ?></b></div>
          <label>Visibilità</label>
          <select name="stato" id="sc-stato"><option value="pubblicato" <?= $sc['stato'] === 'pubblicato' ? 'selected' : '' ?>>Pubblicato</option><option value="bozza" <?= $sc['stato'] === 'bozza' ? 'selected' : '' ?>>Bozza</option></select>
          <label>Data e ora di uscita</label>
          <div class="sc-riga"><input type="date" name="data" value="<?= h($sc['data']) ?>"><input type="time" name="ora" value="<?= h($sc['ora']) ?>" step="60"></div>
          <div class="hint">Pubblicato con una data futura = programmato: esce da solo a quell'ora, al minuto.</div>
          <label>Autore</label><input type="text" name="author" value="<?= h($sc['author']) ?>" maxlength="100">
          <?php // 2.64.0: i profili pubblici degli autori (includes/autori.php, Utenti > Profilo pubblico dell'autore)
          $scAutori = ($seoC && $tipo === 'articoli' && function_exists('autori_scelte')) ? autori_scelte() : [];
          if ($scAutori): ?>
          <label for="sc-autore-id">Profilo dell'autore</label>
          <select name="autore_id" id="sc-autore-id"><option value="0">Nessuno (si vede il nome scritto sopra)</option><?php foreach ($scAutori as $k => $n): ?><option value="<?= (int)$k ?>" <?= (int)($r['autore_id'] ?? 0) === (int)$k ? 'selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select>
          <label for="sc-revisore-id">Rivisto da</label>
          <select name="revisore_id" id="sc-revisore-id"><option value="0">Nessuno</option><?php foreach ($scAutori as $k => $n): ?><option value="<?= (int)$k ?>" <?= (int)($r['revisore_id'] ?? 0) === (int)$k ? 'selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select>
          <div class="hint">Con un profilo, sotto il titolo esce "Scritto da" con il link alla sua pagina e in fondo il riquadro dell'autore.</div>
          <?php endif; ?>
          <?php if ($seoC && !$nuovo && in_array($tipo, ['articoli', 'pagine'], true)): // 2.64.0: la data "Aggiornato il" solo quando lo dici tu ?>
          <label class="sc-check" style="display:flex;gap:.45rem;align-items:flex-start;margin-top:.6rem"><input type="checkbox" name="aggiornamento_importante" value="1" id="sc-aggiornamento"> <span>Aggiornamento importante<span class="hint" style="display:block">Spunta solo se hai cambiato davvero il contenuto: sul sito esce "Aggiornato il" con la data di oggi.<?php if (!empty($r['aggiornato_il'])): ?> Ultimo: <?= h(date('d/m/Y', strtotime((string)$r['aggiornato_il']))) ?>.<?php endif; ?></span></span></label>
          <?php endif; ?>
          <div class="sc-pubblica-azioni">
            <div style="display:flex;gap:.4rem;flex-wrap:wrap">
              <?php if (!$home): ?><button type="submit" class="btn btn-secondary btn-sm" data-campo-id="sc-invio" data-valore="bozza">Salva bozza</button><?php endif; ?>
              <?php if (!$nuovo): ?><a class="btn btn-secondary btn-sm" href="<?= h(cms_sito_base() . $percorso) ?>?preview=1" target="_blank" data-al-clic="scAnteprima(event)">Anteprima</a><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary" data-campo-id="sc-invio" data-valore="pubblica"><?= $nuovo || $stato === 'bozza' ? 'Pubblica' : 'Aggiorna' ?></button>
          </div>
          <?php if (!$nuovo && !$home): ?>
          <div style="margin-top:.6rem;text-align:right"><button type="submit" class="sc-cestina" name="azione" value="cestina" data-conferma="Spostare nel cestino?">Sposta nel cestino</button></div>
          <?php endif; ?>
        </div>
      </div>

      <?php // 3.16.0: la lingua e le traduzioni (includes/lingue.php), solo con il sito in più lingue
      if (!$nuovo && in_array($tipo, ['pagine', 'articoli'], true) && function_exists('lingue_attive') && lingue_attive()):
        $scLingua = lingue_di_riga($r) ?: lingue_principale();
        $scVersioni = lingue_traduzioni_di($tipo, $r); ?>
      <div class="sc-scatola" id="sc-lingua">
        <h3>Lingua e traduzioni</h3>
        <div class="sc-corpo">
          <label for="sc-lingua-scelta">Lingua di questo<?= contenuti_desinenza($T) === 'a' ? 'a' : '' ?> <?= h($T['uno']) ?></label>
          <div class="sc-riga"><select id="sc-lingua-scelta" name="lingua_contenuto"><?php foreach (lingue_tutte() as $l): ?><option value="<?= h($l) ?>"<?= $l === $scLingua ? ' selected' : '' ?>><?= h(lingue_nome($l, false)) ?></option><?php endforeach; ?></select>
            <button type="submit" class="btn btn-secondary btn-sm" name="azione" value="lingua">Cambia</button></div>
          <ul class="sc-traduzioni" style="list-style:none;padding:0;margin:.7rem 0 0">
            <?php foreach (lingue_tutte() as $l): if ($l === $scLingua) continue; $v = $scVersioni[$l] ?? null; ?>
            <li style="display:flex;justify-content:space-between;gap:.5rem;align-items:center;min-height:40px;border-top:1px solid var(--border)">
              <span><b><?= h(strtoupper($l)) ?></b> <?= h(lingue_nome($l, false)) ?></span>
              <?php if ($v): ?><a href="contenuto.php?tipo=<?= h($tipo) ?>&amp;id=<?= (int)$v['id'] ?>"><?= h(mb_strimwidth((string)$v['title'], 0, 28, '...')) ?><?= ($v['status'] ?? '') !== 'published' ? ' (bozza)' : '' ?></a>
              <?php else: ?><button type="submit" class="btn btn-secondary btn-sm" name="azione" value="traduci:<?= h($l) ?>">Crea la versione in <?= h(mb_strtolower(lingue_nome($l, false))) ?></button><?php endif; ?>
            </li>
            <?php endforeach; ?>
          </ul>
          <div class="hint">La versione nuova nasce in bozza, con lo stesso disegno: traduci titolo, indirizzo e testi, poi pubblicala. Finché non è pubblicata, quella lingua non mostra questa pagina.</div>
          <?php if (count($scVersioni) > 1): ?><div style="margin-top:.5rem;text-align:right"><button type="submit" class="sc-cestina" name="azione" value="scollega" data-conferma="Togliere questo contenuto dalle traduzioni? Resta com'è, solo non è più collegato alle altre lingue.">Togli dalle traduzioni</button></div><?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php // modelli: header e footer di questo contenuto (Theme Builder, includes/modelli.php)
      if (!$nuovo && is_file(dirname(__DIR__) . '/includes/modelli.php')): require_once dirname(__DIR__) . '/includes/modelli.php'; ?>
      <div class="sc-scatola">
        <h3>Header e footer</h3>
        <div class="sc-corpo">
          <label>Header</label>
          <select name="header_id"><?php foreach (modelli_opzioni_scelta('header') as $k => $n): ?><option value="<?= h($k) ?>" <?= (int)($r['header_id'] ?? 0) === (int)$k ? 'selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select>
          <label>Footer</label>
          <select name="footer_id"><?php foreach (modelli_opzioni_scelta('footer') as $k => $n): ?><option value="<?= h($k) ?>" <?= (int)($r['footer_id'] ?? 0) === (int)$k ? 'selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select>
          <div class="hint">Predefinito = quello con la stellina in <a href="modelli.php">Header e footer</a>. Nessuno = la pagina esce senza.</div>
        </div>
      </div>
      <?php endif; ?>

      <?php // 2.1: i riquadri dei moduli e degli addon (filtro scheda_riquadri: un elenco di HTML, ognuno un <div class="sc-scatola">).
      // Per esempio l'Area riservata: "Solo per i membri". I campi tornano all'evento scheda_salvata.
      if (!$nuovo) foreach ((array)cms_filtro('scheda_riquadri', [], $tipo, $id, $r) as $riquadro) if (is_string($riquadro)) echo $riquadro; ?>

      <?php if ($T['tassonomie']): ?>
      <div class="sc-scatola">
        <h3>Categorie</h3>
        <div class="sc-corpo">
          <div class="sc-cat-lista">
            <?php if (!contenuti_categorie()): ?><span class="hint">Ancora nessuna categoria: scrivine una qui sotto.</span><?php endif; ?>
            <?php foreach (contenuti_categorie() as $slug => $c): ?>
            <label><input type="checkbox" name="categorie[]" value="<?= h($slug) ?>" <?= in_array($slug, $cats, true) ? 'checked' : '' ?>> <?= h($c['name']) ?></label>
            <?php endforeach; ?>
          </div>
          <label>Aggiungi una categoria nuova</label><input type="text" name="categoria_nuova" placeholder="Nome">
          <div class="hint">La prima spuntata è quella principale (nelle briciole e nell'occhiello).</div>
        </div>
      </div>

      <div class="sc-scatola">
        <h3>Tag</h3>
        <div class="sc-corpo">
          <input type="hidden" name="tags" id="sc-tags" value="<?= h(implode(', ', $tagNomi)) ?>">
          <div id="sc-tag-chips"></div>
          <input type="text" id="sc-tag-nuovo" list="sc-tag-lista" placeholder="Scrivi e premi Invio" autocomplete="off" style="margin-top:.4rem">
          <datalist id="sc-tag-lista"><?php foreach (contenuti_tag_tutti() as $t): ?><option value="<?= h($t) ?>"><?php endforeach; ?></datalist>
          <div class="hint">Separa i tag con la virgola o con Invio.</div>
        </div>
      </div>
      <?php endif; ?>

      <div class="sc-scatola">
        <h3>Immagine in evidenza</h3>
        <div class="sc-corpo sc-immagine">
          <input type="hidden" name="immagine" id="sc-immagine" value="<?= h($sc['immagine']) ?>">
          <img id="sc-immagine-anteprima" src="<?= h($sc['immagine']) ?>" alt="" <?= $sc['immagine'] === '' ? 'hidden' : '' ?>>
          <div class="sc-img-azioni">
            <button type="button" class="btn btn-secondary btn-sm" id="sc-immagine-scegli" data-al-clic="scMediaPer('scImmagine')"><?= $sc['immagine'] === '' ? 'Scegli l\'immagine' : 'Cambia' ?></button>
            <button type="button" class="btn btn-secondary btn-sm" id="sc-immagine-togli" data-al-clic="scImmagine('')" <?= $sc['immagine'] === '' ? 'hidden' : '' ?>>Togli</button>
          </div>
          <?php if ($T['attributi']): ?><label>Testo alternativo</label><input type="text" name="immagine_alt" value="<?= h($sc['immagine_alt']) ?>"><?php endif; ?>
        </div>
      </div>

      <?php if ($T['citazione']): ?>
      <div class="sc-scatola">
        <h3>Citazione</h3>
        <div class="sc-corpo">
          <label>Autore della frase (facoltativo)</label><input type="text" name="author_quote" value="<?= h($sc['author_quote']) ?>" placeholder="Es: Oscar Wilde" maxlength="255">
        </div>
      </div>
      <?php endif; ?>

      <?php if ($T['attributi']): ?>
      <div class="sc-scatola">
        <h3>Attributi dell'articolo</h3>
        <div class="sc-corpo">
          <label>Tipo</label><select name="type"><option value="cluster" <?= $sc['type'] === 'cluster' ? 'selected' : '' ?>>Cluster</option><option value="pillar" <?= $sc['type'] === 'pillar' ? 'selected' : '' ?>>Pillar (guida completa)</option></select>
          <?php // 2.65.0: "Fa parte di" con le guide (pillar) del sito; il titolo si scrive da solo (includes/seo-argomenti.php)
          $_guide = [];
          try { foreach (db()->query("SELECT slug, title FROM " . tbl('articles') . " WHERE type = 'pillar' AND cestino IS NULL ORDER BY title")->fetchAll() as $_g) if ($_g['slug'] !== ($sc['slug'] ?? '')) $_guide[$_g['slug']] = $_g['title']; } catch (Throwable $e) {}
          $_rif = (string)$sc['pillar_ref']; ?>
          <label for="sc-pillar-ref">Fa parte della guida</label>
          <select name="pillar_ref" id="sc-pillar-ref">
            <option value="">Nessuna</option>
            <?php foreach ($_guide as $_s => $_t): ?><option value="<?= h($_s) ?>" <?= $_rif === $_s ? 'selected' : '' ?>><?= h($_t) ?></option><?php endforeach; ?>
            <?php if ($_rif !== '' && !isset($_guide[$_rif])): ?><option value="<?= h($_rif) ?>" selected><?= h($_rif) ?> (guida che non c'è più)</option><?php endif; ?>
          </select>
          <span class="hint">Solo per gli approfondimenti: la guida è un articolo di tipo Pillar. <a href="seo-argomenti.php">Gruppi di argomenti</a></span>
          <input type="hidden" name="pillar_title" value="<?= h($sc['pillar_title']) ?>">
        </div>
      </div>
      <?php endif; ?>
    </aside>
  </div>
</form>

<?php require __DIR__ . '/includes/infografica-modal.php'; ?>


<script<?= nonce_attr() ?>>window.SC = <?= json_encode(['csrf' => $csrf, 'tipo' => $tipo, 'id' => $id, 'formato' => $sc['content_format'], 'nuovo' => $nuovo], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= pannello_file('assets/infografica.js') ?>"></script>
<script src="<?= pannello_file('assets/contenuto.js') ?>"></script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
