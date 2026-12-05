<?php
/**
 * Libreria Media: tutte le immagini del sito, da ogni cartella (archivio per anno, pillar, editor,
 * newsletter, copertine). Motore in includes/media.php, lo stesso della finestra "Scegli" dell'editor.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/media.php';
require_login();

$adminTitle = 'Libreria Media';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (in_array($_POST['azione'] ?? '', ['misure_avvia', 'misure_giro'], true)) {
        // 2.61.0: le misure delle foto già caricate. Solo l'amministratore. Avvia accende il giro; giro ne fa un pezzo breve
        // (la pagina lo chiede di continuo finché resta aperta, il cron continua da solo se la pagina si chiude).
        if (!is_admin()) { http_response_code(403); exit('Solo l\'amministratore prepara le misure delle foto.'); }
        if (!function_exists('foto_misure_giro')) require_once dirname(__DIR__) . '/includes/foto-misure.php';
        if ($_POST['azione'] === 'misure_avvia') {
            if (foto_motore() === '' || !foto_webp_possibile()) flash('error', 'Il server non sa scrivere le foto WebP: chiedi al fornitore dello spazio di attivare GD con WebP.');
            elseif (!foto_impostazioni()['attivo']) flash('error', 'Prima accendi Foto più leggere qui sopra.');
            else { foto_misure_avvia(); flash('success', 'Preparazione avviata. Puoi restare su questa pagina o chiuderla: il lavoro continua a giri brevi.'); }
            header('Location: media.php?foto=1#misure');
            exit;
        }
        $g = foto_misure_giro(4.0);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['giro' => $g, 'stato' => foto_misure_stato()]);
        exit;
    }
    if (in_array($_POST['azione'] ?? '', ['converti_avvia', 'converti_giro'], true) && is_file(dirname(__DIR__) . '/includes/velocita.php')) {
        // 3.1.0: "Converti le foto vecchie". Misure nuove e WebP accanto alle foto caricate prima e a quelle dei temi, a giri
        // brevi (includes/velocita-foto.php). Solo l'amministratore. L'originale non si tocca mai.
        if (!is_admin()) { http_response_code(403); exit('Solo l\'amministratore converte le foto.'); }
        require_once dirname(__DIR__) . '/includes/foto.php';
        require_once dirname(__DIR__) . '/includes/foto-misure.php';
        require_once dirname(__DIR__) . '/includes/velocita.php';
        if ($_POST['azione'] === 'converti_avvia') {
            if (foto_motore() === '' || !foto_webp_possibile()) flash('error', 'Il server non sa scrivere le foto WebP: chiedi al fornitore dello spazio di attivare GD con WebP. Le foto restano come sono.');
            elseif (!foto_impostazioni()['attivo']) flash('error', 'Prima accendi Foto più leggere qui sopra.');
            else { vel_converti_avvia(); flash('success', 'Conversione avviata. Puoi restare su questa pagina o chiuderla: il lavoro continua a giri brevi.'); }
            header('Location: media.php?foto=1#converti');
            exit;
        }
        $g = vel_converti_giro(4.0);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['giro' => $g, 'stato' => vel_converti_stato()]);
        exit;
    }
    if (($_POST['azione'] ?? '') === 'foto_impostazioni') {
        // 1.4.0: foto più leggere, acceso o spento e lato massimo. Solo l'amministratore.
        if (!is_admin()) { http_response_code(403); exit('Solo l\'amministratore cambia questa impostazione.'); }
        $lato = (int)($_POST['foto_lato_max'] ?? 0);
        if ($lato < 800 || $lato > 8000) flash('error', 'Il lato massimo va da 800 a 8000 pixel.');
        else {
            save_setting('foto_leggere', !empty($_POST['foto_leggere']) ? '1' : '0');
            save_setting('foto_lato_max', (string)$lato);
            flash('success', !empty($_POST['foto_leggere']) ? "Foto più leggere: acceso, lato massimo $lato px." : 'Foto più leggere: spento. Le foto nuove restano come arrivano.');
        }
    } elseif (($_POST['azione'] ?? '') === 'sostituisci') {
        // 1.7.0: una foto vera al posto di un'immagine finta del sito su misura, in tutte le pagine. Solo l'amministratore:
        // cambia anche header, footer e modelli.
        if (!is_admin()) { http_response_code(403); exit('Solo l\'amministratore sostituisce le immagini finte.'); }
        require_once dirname(__DIR__) . '/includes/sito-su-misura.php';
        $r = su_misura_sostituisci((string)($_POST['segnaposto'] ?? ''), $_FILES['file'] ?? null);
        if (isset($r['url'])) flash('success', 'Fatto: la foto nuova ha preso il posto di quella finta' . ($r['righe'] ? ' (' . $r['righe'] . ($r['righe'] === 1 ? ' punto del sito)' : ' punti del sito)') : ', che nessuna pagina mostrava più') . '.');
        else flash('error', $r['errore']);
    } elseif (($_POST['azione'] ?? '') === 'carica_video') {
        // 2.17.0: un video MP4 o WebM per l'Apertura "Video" (uploads/video/AAAA/MM/).
        $r = media_carica_video($_FILES['video'] ?? null);
        if (isset($r['url'])) flash('success', 'Video caricato: ' . $r['url'] . '. Sceglilo nell\'editor, Apertura con la disposizione Video, campo Video.');
        else flash('error', $r['errore']);
    } elseif (($_POST['azione'] ?? '') === 'dati_salva') {
        // 2.38.0: la scheda dell'immagine (admin/includes/media-scheda.php, includes/media-dati.php). Anche il redattore.
        require_once dirname(__DIR__) . '/includes/media-dati.php';
        $url = (string)($_POST['url'] ?? '');
        $campi = array_intersect_key($_POST, array_flip(['alt', 'titolo', 'didascalia', 'descrizione', 'autore', 'autore_tipo', 'licenza', 'licenza_nome', 'licenza_url', 'fonte_url']));
        $r = media_dati_salva($url, $campi);
        if (isset($r['ok'])) flash('success', 'Dati della foto salvati.');
        elseif ($r['errori']) { $_SESSION['media_scheda_errori'] = $r['errori']; $_SESSION['media_scheda_inviati'] = array_map(fn($v) => mb_substr(is_scalar($v) ? (string)$v : '', 0, 2000), $campi); }
        else flash('error', $r['errore']);
        if (media_dati_voce($url)) { header('Location: media.php?immagine=' . rawurlencode($url)); exit; }
    } elseif (($_POST['azione'] ?? '') === 'dati_rinomina') {
        // 2.38.0: rinomina il file di una foto che nessuno usa, dal titolo (media_dati_rinomina()).
        require_once dirname(__DIR__) . '/includes/media-dati.php';
        $url = (string)($_POST['url'] ?? '');
        $r = media_dati_rinomina($url, media_dati_di($url, true)['titolo']);
        if (isset($r['ok'])) { flash('success', 'File rinominato: ' . basename($r['url']) . '.'); header('Location: media.php?immagine=' . rawurlencode($r['url'])); exit; }
        flash('error', $r['errore']);
        if (media_dati_voce($url)) { header('Location: media.php?immagine=' . rawurlencode($url)); exit; }
    } elseif (isset($_POST['elimina'])) {
        $ok = media_elimina((string)$_POST['elimina']);
        flash($ok ? 'success' : 'error', ($ok ? 'Cancellata: ' : 'Non si è potuta cancellare: ') . (string)$_POST['elimina']);
    } else {
        // 2.38.0: con il titolo, un nome da macchina fotografica diventa leggibile e il titolo va nei dati della foto.
        $titolo = trim((string)($_POST['titolo'] ?? ''));
        $r = media_carica($_FILES['file'] ?? null, 'pagine', 8, $titolo);
        if (isset($r['url'])) {
            if ($titolo !== '') { require_once dirname(__DIR__) . '/includes/media-dati.php'; media_dati_salva($r['url'], ['titolo' => $titolo]); }
            flash('success', 'Caricata: ' . $r['url'] . ' (' . (!empty($r['webp']) ? 'con la versione WebP accanto; ' : '') . 'qui sotto scrivi alt, titolo e didascalia).');
            header('Location: media.php?immagine=' . rawurlencode($r['url']));
            exit;
        }
        else flash('error', $r['errore']);
    }
    header('Location: media.php?' . http_build_query(array_intersect_key($_GET, array_flip(['cartella', 'q', 'miniature']))));
    exit;
}

// 2.29.0: Media > Senza alt (media.php?scheda=alt), dalla 2.38.0 Media > Dati delle immagini (scheda=dati, con i filtri;
// scheda=alt resta e apre il filtro "Senza alt"): la correzione in posto (includes/media-alt.php, includes/media-dati.php).
if (in_array($_GET['scheda'] ?? '', ['alt', 'dati'], true)) { require __DIR__ . '/includes/media-alt-pagina.php'; exit; }
// 2.38.0: la scheda di un'immagine (media.php?immagine=<indirizzo>).
if (isset($_GET['immagine'])) { require __DIR__ . '/includes/media-scheda.php'; exit; }

$cartella = (string)($_GET['cartella'] ?? '');
$q = trim((string)($_GET['q'] ?? ''));
$miniature = !empty($_GET['miniature']);
$perPagina = 60;
$pagina = max(1, (int)($_GET['p'] ?? 1));
$tutti = media_filtra($cartella, $q, $miniature);
$totale = count($tutti);
$pagine = max(1, (int)ceil($totale / $perPagina));
$pagina = min($pagina, $pagine);
$voci = array_slice($tutti, ($pagina - 1) * $perPagina, $perPagina);
$conta = [];
foreach (media_elenco() as $m) if ($miniature || !$m['miniatura']) $conta[$m['cartella']] = ($conta[$m['cartella']] ?? 0) + 1;
$link = fn(array $extra) => 'media.php?' . http_build_query(array_filter($extra + ['cartella' => $cartella, 'q' => $q, 'miniature' => $miniature ? 1 : '', 'p' => 1], fn($v) => $v !== '' && $v !== null));

require_once __DIR__ . '/includes/admin-header.php';
?>
<nav class="imp-schede" aria-label="Schede dei Media"><?php /* 2.29.0: Libreria e Senza alt */ ?>
  <a href="media.php" class="attiva" aria-current="page">Libreria</a><a href="media.php?scheda=dati">Dati delle immagini</a>
</nav>

<div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:1rem">
  <p style="color:var(--text-muted);font-size:0.9rem;margin:0"><?= $totale ?> immagini<?= $q !== '' ? ' per «' . h($q) . '»' : '' ?><?= $miniature ? '' : ', senza le miniature' ?></p>
  <form method="post" enctype="multipart/form-data" style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap" class="md-carica">
    <?= csrf_field() ?>
    <input type="file" name="file" accept="image/jpeg,image/png,image/gif,image/webp,image/avif,image/svg+xml" required<?= pannello_limite_caricamento() > 0 ? ' data-peso-massimo="' . pannello_limite_caricamento() . '"' : '' ?> style="font-size:0.85rem" aria-label="Immagine da caricare">
    <label class="sr-solo" for="md-titolo-nuova">Titolo della foto (facoltativo)</label>
    <input type="text" id="md-titolo-nuova" name="titolo" maxlength="200" placeholder="Titolo (facoltativo), per esempio: Vetrina di sera" class="md-titolo-nuova" aria-describedby="md-titolo-aiuto">
    <button type="submit" class="btn btn-primary btn-sm">Carica in uploads/pagine</button>
  </form>
</div>

<p class="hint" id="md-titolo-aiuto" style="margin:-.4rem 0 1rem">Con un titolo, una foto con il nome della macchina fotografica (IMG_2026..., DSC0001...) prende un nome leggibile. Clicca una foto per aprire la sua scheda: alt, titolo, didascalia, descrizione, crediti e dove è usata.</p>
<style>.md-titolo-nuova{min-width:14rem;padding:.4rem .6rem;border:1px solid var(--bordo-campo);border-radius:8px;background:var(--campo);color:var(--text);font:inherit;font-size:.85rem}@media (max-width:640px){.md-carica,.md-titolo-nuova{width:100%;min-width:0}}</style>
<?php if (is_admin()): $fotoCfg = foto_impostazioni(); $motore = foto_motore(); ?>
<details class="form-card md-foto" id="foto-leggere"<?= isset($_GET['foto']) ? ' open' : '' ?>>
  <summary><b>Foto più leggere</b> <span class="badge <?= $fotoCfg['attivo'] && $motore ? 'badge-published' : 'badge-draft' ?>"><?= $fotoCfg['attivo'] && $motore ? 'acceso' : 'spento' ?></span></summary>
  <p class="hint" style="margin:.6rem 0 1rem">Quando carichi una foto (qui, nell'editor o nella newsletter) il CMS la raddrizza se il telefono l'ha scattata di lato, la rimpicciolisce se il lato lungo supera il limite, toglie i dati nascosti (anche la posizione GPS) e prepara accanto una versione WebP, più leggera, che il sito manda ai browser che la accettano. le foto già caricate non cambiano.</p>
  <?php if ($motore === ''): ?><div class="flash flash-info">Su questo server mancano GD e Imagick: le foto restano come arrivano. Chiedi al fornitore dello spazio di attivare l'estensione GD di PHP.</div><?php endif; ?>
  <form method="post" class="md-foto-campi"><?= csrf_field() ?><input type="hidden" name="azione" value="foto_impostazioni">
    <label class="md-spunta"><input type="checkbox" name="foto_leggere" value="1"<?= $fotoCfg['attivo'] ? ' checked' : '' ?>> Alleggerisci le foto nuove</label>
    <label>Lato massimo <input type="number" name="foto_lato_max" min="800" max="8000" step="10" value="<?= (int)$fotoCfg['lato'] ?>" style="width:7rem"> pixel</label>
    <button class="btn btn-primary btn-sm">Salva</button>
  </form>
  <p class="hint" style="margin-top:.7rem">Lavora con: <b><?= $motore === 'gd' ? 'GD' : ($motore === 'imagick' ? 'Imagick' : 'nessuno') ?></b><?= $motore !== '' ? (foto_webp_possibile() ? ', WebP disponibile' : ', WebP non disponibile su questo server (le foto si rimpiccioliscono lo stesso)') : '' ?>. 2560 pixel bastano per uno schermo grande.</p>
</details>
<?php if (!function_exists('foto_misure_stato')) require_once dirname(__DIR__) . '/includes/foto-misure.php'; $ms = foto_misure_stato(); ?>
<details class="form-card md-foto" id="misure"<?= isset($_GET['foto']) || $ms['in_corso'] ? ' open' : '' ?>>
  <summary><b>Misure create</b> <span class="badge <?= $ms['totale'] > 0 && $ms['senza'] === 0 ? 'badge-published' : 'badge-draft' ?>"><?= (int)$ms['con'] ?> su <?= (int)$ms['totale'] ?></span></summary>
  <p class="hint" style="margin:.6rem 0 1rem">Per ogni foto il CMS prepara copie più piccole (da 64 a 2560 pixel, in WebP<?= $ms['avif'] ? ' e AVIF' : '' ?>) e il browser scarica quella giusta per lo schermo: al telefono la pagina pesa molto meno. Le foto nuove le hanno da sole; per quelle caricate prima c'è il pulsante qui sotto. Una foto senza misure esce come sempre.</p>
  <div class="md-misure-stato" id="md-misure-stato" role="status" aria-live="polite">
    <span><b><?= (int)$ms['con'] ?></b> foto con le misure</span>
    <span><b><?= (int)$ms['senza'] ?></b> da preparare</span>
    <span>Spazio usato dalle misure: <b><?= h(number_format($ms['peso'] / 1048576, 1, ',', '.')) ?> MB</b></span>
    <?php if ($ms['in_corso']): ?><span class="badge badge-draft">Preparazione in corso: <?= (int)$ms['fatte'] ?> fatte<?= $ms['errori'] ? ', ' . (int)$ms['errori'] . ' non riuscite' : '' ?></span><?php endif; ?>
  </div>
  <?php if (!$ms['webp']): ?><div class="flash flash-info">Questo server non sa scrivere le foto WebP: le misure non si possono preparare. Chiedi al fornitore dello spazio di attivare GD con WebP.</div>
  <?php elseif ($ms['senza'] > 0 && !$ms['in_corso']): ?>
  <form method="post" style="margin-top:.8rem"><?= csrf_field() ?><input type="hidden" name="azione" value="misure_avvia"><button class="btn btn-primary btn-sm">Prepara le misure di tutte le foto</button></form>
  <?php endif; ?>
  <?php if ($ms['in_corso']): ?><div id="md-misure-giro" data-csrf="<?= h(csrf_token()) ?>" hidden></div><script src="<?= pannello_file('assets/media-misure.js') ?>" defer></script><?php endif; ?>
</details>
<?php if (is_file(dirname(__DIR__) . '/includes/velocita.php')): require_once dirname(__DIR__) . '/includes/velocita.php'; $cv = vel_converti_stato(); ?>
<details class="form-card md-foto" id="converti"<?= isset($_GET['foto']) || $cv['in_corso'] ? ' open' : '' ?>>
  <summary><b>Foto vecchie</b> <span id="md-converti-conta" class="badge <?= $cv['da_fare'] === 0 ? 'badge-published' : 'badge-draft' ?>"><?= $cv['da_fare'] === 0 ? 'tutte pronte' : (int)$cv['da_fare'] . ' da convertire' ?></span></summary>
  <p class="hint" style="margin:.6rem 0 1rem">Le foto caricate con le versioni di prima, e quelle del tema, non hanno tutte le copie piccole e la versione WebP. "Converti le foto vecchie" le prepara accanto all'originale, che resta com'è e non si cancella mai: il sito manda poi a ogni schermo la copia giusta. SVG e GIF restano come sono. Se chiudi la pagina il lavoro continua a giri brevi e riprende da dove era rimasto quando riapri Media; una foto non riuscita resta com'era e si riprova premendo di nuovo il pulsante.</p>
  <div class="md-misure-stato" id="md-converti-stato" role="status" aria-live="polite">
    <span><b><?= (int)$cv['totale'] ?></b> foto in tutto</span>
    <span><b><?= (int)$cv['da_fare'] ?></b> da convertire</span>
    <span><b><?= (int)$cv['con_webp'] ?></b> con la WebP</span>
    <span>Peso risparmiato: <b><?= h(number_format($cv['risparmio'] / 1048576, 1, ',', '.')) ?> MB</b></span>
    <?php if ($cv['in_corso']): ?><span class="badge badge-draft">Conversione in corso: <?= (int)$cv['fatte'] ?> fatte<?= $cv['errori'] ? ', ' . (int)$cv['errori'] . ' non riuscite' : '' ?></span><?php endif; ?>
  </div>
  <?php if (!$cv['webp']): ?><div class="flash flash-info">Questo server non sa scrivere le foto WebP<?= $cv['motore'] === '' ? ' (mancano GD e Imagick)' : '' ?>: le foto vecchie non si possono convertire e restano come sono. Chiedi al fornitore dello spazio di attivare GD con WebP.</div>
  <?php elseif ($cv['da_fare'] > 0 && !$cv['in_corso']): ?>
  <form method="post" style="margin-top:.8rem"><?= csrf_field() ?><input type="hidden" name="azione" value="converti_avvia"><button class="btn btn-primary btn-sm">Converti le foto vecchie</button></form>
  <?php endif; ?>
  <?php if ($cv['in_corso']): ?><div id="md-converti-giro" data-csrf="<?= h(csrf_token()) ?>" hidden></div><script src="<?= pannello_file('assets/media-converti.js') ?>" defer></script><?php endif; ?>
</details>
<?php endif; ?>
<style>.md-misure-stato{display:flex;flex-wrap:wrap;gap:.5rem 1.5rem;align-items:center;font-size:.9rem}</style>
<style>.md-foto{margin-bottom:1rem;padding:1rem 1.25rem}.md-foto summary{cursor:pointer;display:flex;gap:.6rem;align-items:center}.md-foto-campi{display:flex;flex-wrap:wrap;gap:1rem 1.5rem;align-items:center;font-size:.9rem}.md-foto-campi label{display:flex;gap:.5rem;align-items:center}.md-foto-campi input[type=number]{padding:.4rem .6rem;border:1px solid var(--border);border-radius:8px;font:inherit}</style>
<?php endif; ?>
<?php if (!empty($conta['segnaposto'])): ?>
<div class="flash flash-info" id="md-da-sostituire"><b><?= $conta['segnaposto'] === 1 ? 'Una foto finta da sostituire.' : $conta['segnaposto'] . ' foto finte da sostituire.' ?></b> Le ha messe il sito su misura per mostrare dove va una foto e cosa ritrarre.
  <?= is_admin() ? 'Apri <a href="' . h($link(['cartella' => 'segnaposto'])) . '">Da sostituire</a> e premi Sostituisci sotto ognuna: la foto nuova prende il suo posto in tutte le pagine.' : 'Le sostituisce l\'amministratore.' ?></div>
<style>.md-sostituisci{margin-top:.4rem}.md-sostituisci label{position:relative;overflow:hidden;font-size:.72rem;padding:.25rem .6rem;cursor:pointer}.md-sostituisci input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer}.md-sostituisci label:focus-within{outline:2px solid var(--coral);outline-offset:2px}</style>
<?php endif; ?>
<div style="display:flex;flex-wrap:wrap;gap:0.4rem;margin-bottom:0.8rem">
  <a href="<?= h($link(['cartella' => ''])) ?>" class="btn btn-sm <?= $cartella === '' ? 'btn-primary' : 'btn-secondary' ?>" style="font-size:0.78rem">Tutte (<?= array_sum($conta) ?>)</a>
  <?php foreach (media_cartelle() as $k => $nome): if (empty($conta[$k])) continue; ?>
  <a href="<?= h($link(['cartella' => $k])) ?>" class="btn btn-sm <?= $cartella === $k ? 'btn-primary' : 'btn-secondary' ?>" style="font-size:0.78rem"><?= h($nome) ?> (<?= $conta[$k] ?>)</a>
  <?php endforeach; ?>
</div>

<form method="get" style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;margin-bottom:1.2rem">
  <?php if ($cartella !== ''): ?><input type="hidden" name="cartella" value="<?= h($cartella) ?>"><?php endif; ?>
  <input type="text" name="q" class="search-input" placeholder="Cerca nel nome o nel percorso…" value="<?= h($q) ?>" style="min-width:260px">
  <label style="font-size:0.82rem;color:var(--text-muted);display:flex;gap:0.3rem;align-items:center"><input type="checkbox" name="miniature" value="1" <?= $miniature ? 'checked' : '' ?>> mostra anche le miniature (-300x300 e simili)</label>
  <button type="submit" class="btn btn-secondary btn-sm">Cerca</button>
</form>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:1rem">
  <?php foreach ($voci as $img): ?>
  <div style="background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden">
    <a href="media.php?immagine=<?= h(rawurlencode($img['url'])) ?>" aria-label="Apri la scheda di <?= h($img['nome']) ?>" style="aspect-ratio:16/9;overflow:hidden;background:var(--bg);display:flex;align-items:center;justify-content:center">
      <img src="<?= h($img['url']) ?>" alt="" loading="lazy" style="max-width:100%;max-height:100%;object-fit:contain">
    </a>
    <div style="padding:0.6rem 0.75rem">
      <div style="font-size:0.78rem;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= h($img['nome']) ?>"><?= h($img['nome']) ?></div>
      <div style="font-size:0.72rem;color:var(--text-muted);display:flex;justify-content:space-between;margin-top:0.2rem">
        <span><?= h(media_cartelle()[$img['cartella']] ?? $img['cartella']) ?><?= $img['sotto'] !== '' ? ' · ' . h($img['sotto']) : '' ?></span>
        <span><?= round($img['peso'] / 1024) ?> KB</span>
      </div>
      <input type="text" value="<?= h($img['url']) ?>" readonly title="Clic per copiare l'indirizzo"
             style="width:100%;font-size:0.7rem;padding:0.25rem 0.4rem;margin-top:0.4rem;border:1px solid var(--bordo-campo);border-radius:4px;background:var(--campo);color:var(--text)"
             data-copia-se-stesso>
      <a href="media.php?immagine=<?= h(rawurlencode($img['url'])) ?>" class="btn btn-secondary btn-sm md-scheda" style="font-size:0.7rem;padding:0.2rem 0.5rem;margin-top:0.4rem">Scheda e dati</a>
      <?php if ($img['cartella'] === 'segnaposto' && is_admin()): ?>
      <form method="post" enctype="multipart/form-data" class="md-sostituisci">
        <?= csrf_field() ?><input type="hidden" name="azione" value="sostituisci"><input type="hidden" name="segnaposto" value="<?= h($img['url']) ?>">
        <label class="btn btn-primary btn-sm">Sostituisci<input type="file" name="file" accept="image/jpeg,image/png,image/gif,image/webp,image/avif,image/svg+xml" required<?= pannello_limite_caricamento() > 0 ? ' data-peso-massimo="' . pannello_limite_caricamento() . '"' : '' ?> data-invia-al-cambio></label>
      </form>
      <?php endif; ?>
      <?php if (in_array($img['cartella'], ['pagine', 'pannello', 'newsletter'], true)): ?>
      <form method="post" style="margin-top:0.4rem" data-conferma="Cancellare <?= h($img['nome']) ?>? Se una pagina la usa, resterà un buco.">
        <?= csrf_field() ?><input type="hidden" name="elimina" value="<?= h($img['url']) ?>">
        <button type="submit" class="btn btn-secondary btn-sm" style="font-size:0.7rem;padding:0.2rem 0.5rem">Cancella</button>
      </form>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<?php if (!$voci): ?>
<div class="empty-state"><p>Nessuna immagine qui.</p></div>
<?php endif; ?>

<?php $video = media_video_elenco(); ?>
<section class="form-card md-video" id="video">
  <h3>Video</h3>
  <p class="hint">I video MP4 o WebM che il sito mostra da sé, senza servizi esterni: li usa l'Apertura con la disposizione Video, che li fa partire quando si preme play. Meglio corti e leggeri (pochi MB).</p>
  <form method="post" enctype="multipart/form-data" class="md-video-carica">
    <?= csrf_field() ?><input type="hidden" name="azione" value="carica_video">
    <label for="md-video-file">Video da caricare</label>
    <input type="file" id="md-video-file" name="video" accept="video/mp4,video/webm" required<?= pannello_limite_caricamento() > 0 ? ' data-peso-massimo="' . pannello_limite_caricamento() . '"' : '' ?>>
    <button type="submit" class="btn btn-primary btn-sm">Carica il video</button>
  </form>
  <?php if (!$video): ?>
  <div class="empty-state"><p>Ancora nessun video: caricane uno con il pulsante qui sopra.</p></div>
  <?php else: ?>
  <div class="md-video-griglia">
    <?php foreach ($video as $vd): ?>
    <div class="md-video-voce">
      <video src="<?= h($vd['url']) ?>" preload="metadata" controls muted></video>
      <div class="md-video-nome" title="<?= h($vd['nome']) ?>"><?= h($vd['nome']) ?> <span><?= round($vd['peso'] / 1048576, 1) ?> MB</span></div>
      <input type="text" value="<?= h($vd['url']) ?>" readonly title="Clic per copiare l'indirizzo" aria-label="Indirizzo del video <?= h($vd['nome']) ?>" data-copia-se-stesso>
      <form method="post" data-conferma="Cancellare <?= h($vd['nome']) ?>? Se un'Apertura lo usa, resterà la foto senza il play." data-conferma-ok="Cancella il video" data-conferma-pericolo>
        <?= csrf_field() ?><input type="hidden" name="elimina" value="<?= h($vd['url']) ?>">
        <button type="submit" class="btn btn-secondary btn-sm">Cancella</button>
      </form>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
<style>.md-video{margin-top:1.5rem}.md-video-carica{display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;margin:.8rem 0 1rem}.md-video-carica label{font-weight:600}
.md-video-griglia{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:1rem}.md-video-voce{min-width:0;display:grid;gap:.4rem}
.md-video-voce video{width:100%;aspect-ratio:16/10;border-radius:8px;background:var(--bg)}.md-video-nome{font-size:.8rem;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.md-video-nome span{font-weight:400;color:var(--text-muted)}.md-video-voce input{width:100%;font-size:.7rem;padding:.25rem .4rem;border:1px solid var(--bordo-campo);border-radius:4px;background:var(--campo);color:var(--text)}</style>

<?php if ($pagine > 1): ?>
<div style="display:flex;gap:0.4rem;justify-content:center;margin-top:1.5rem;flex-wrap:wrap">
  <?php for ($i = 1; $i <= $pagine; $i++): if ($pagine > 15 && abs($i - $pagina) > 4 && $i !== 1 && $i !== $pagine) { if (abs($i - $pagina) === 5) echo '<span style="color:var(--text-muted)">…</span>'; continue; } ?>
  <a href="<?= h($link(['p' => $i])) ?>" class="btn btn-sm <?= $i === $pagina ? 'btn-primary' : 'btn-secondary' ?>" style="font-size:0.78rem"><?= $i ?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
