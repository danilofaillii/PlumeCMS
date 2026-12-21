<?php
$user = current_user();
$adminTitle = $adminTitle ?? 'Admin';
$qui = basename($_SERVER['SCRIPT_NAME']);
// 2.0.0: le pagine degli addon passano tutte da addon-pagina.php; per il menu ognuna è "addon-pagina.php?a=<addon>&p=<pagina>".
if ($qui === 'addon-pagina.php') $qui = 'addon-pagina.php?a=' . (string)($_GET['a'] ?? '') . '&p=' . (string)($_GET['p'] ?? '');
$ctTipo = $_GET['tipo'] ?? '';
$ctQui = in_array($qui, ['contenuti.php', 'contenuto.php', 'editor.php'], true);
$sonoAdminMenu = is_admin();
// Le pagine del gruppo Editor: con una di queste aperta il gruppo si apre da solo.
const EDITOR_MENU_PAGINE = ['temi.php', 'design.php', 'modelli.php', 'menu.php', 'editor-temi.php', 'editor-widget.php', 'versioni.php', 'editor-impostazioni.php', 'informazioni.php', 'nucleo-sezioni.php', 'nucleo-ai.php', 'nucleo-ab.php'];
$homeId = (int)db()->query('SELECT id FROM ' . tbl('pages') . ' WHERE slug = ' . db()->quote((string)get_setting('pagina_home', '')))->fetchColumn();

/**
 * Il menu: voci semplici e gruppi con le sottovoci. 'qui' dice quando la voce è quella aperta.
 */
$menu = [
    ['Dashboard', 'index.php', 'grafico-barre', $qui === 'index.php'],
    ['Articoli', 'contenuti.php?tipo=articoli', 'documento-testo', ($ctQui && ($ctTipo === '' || $ctTipo === 'articoli')) || $qui === 'fine-articolo.php'],
    ['Pagine', 'contenuti.php?tipo=pagine', 'documento', ($ctQui && $ctTipo === 'pagine') || $qui === 'palinsesto.php', array_values(array_filter([['Home nell\'editor', $homeId ? 'editor.php?id=' . $homeId : 'contenuti.php?tipo=pagine', false],
        $sonoAdminMenu && is_file(dirname(__DIR__, 2) . '/includes/palinsesto.php') ? ['Palinsesto', 'palinsesto.php', $qui === 'palinsesto.php'] : null]))], // 3.2.0: le versioni programmate delle pagine
    ['Popup', 'popup.php', 'finestra', $qui === 'popup.php'],
    $sonoAdminMenu ? ['Sondaggi e idee', 'coinvolgere.php', 'lampadina', $qui === 'coinvolgere.php'] : null, // 3.0.0: widget Sondaggio rapido, Idee votate, Raccolta link
    ['Categorie', 'categories.php', 'cartella', $qui === 'categories.php' && ($_GET['tipo'] ?? '') !== 'tag'],
    ['Tag', 'categories.php?tipo=tag', 'etichetta', $qui === 'categories.php' && ($_GET['tipo'] ?? '') === 'tag'],
    ['Media', 'media.php', 'immagine', $qui === 'media.php'],
    $sonoAdminMenu ? ['Download', 'scaricabili.php', 'download', $qui === 'scaricabili.php'] : null, // download manager (1.2.4)
    $sonoAdminMenu ? ['Utenti', 'utenti.php', 'utenti', $qui === 'utenti.php'] : null,
    // 2.8.0: il menu come Brevo (docs-sviluppo/brevo-confronto.md, capitolo 2): Contatti (con Liste), poi Campagne email,
    // Form, Invii dei form, Flussi automatici, Statistiche, Impostazioni (con Attributi dei contatti). Le voci delle fasi
    // dopo (Segmenti, Modelli, Automazioni) arrivano con le loro pagine.
    ['Newsletter e form', 'newsletter-contatti.php', 'email', in_array($qui, ['newsletter.php', 'newsletter-campagna.php', 'newsletter-flussi.php', 'newsletter-statistiche.php', 'newsletter-report.php', 'form-submissions.php', 'form.php', 'newsletter-contatti.php', 'newsletter-contatto.php', 'newsletter-attributi.php', 'newsletter-importa.php', 'newsletter-segmenti.php', 'newsletter-modelli.php', 'newsletter-consenso.php', 'newsletter-tag.php', 'vendere-buoni.php', 'locali.php'], true), array_values(array_filter([
        ['Contatti', 'newsletter-contatti.php', in_array($qui, ['newsletter-contatti.php', 'newsletter-contatto.php', 'newsletter-importa.php', 'newsletter-segmenti.php'], true)],
        $sonoAdminMenu ? ['Tag', 'newsletter-tag.php', $qui === 'newsletter-tag.php'] : null, // 2.23.0: i tag dei contatti
        ['Campagne email', 'newsletter.php', in_array($qui, ['newsletter.php', 'newsletter-campagna.php', 'newsletter-report.php'], true) && ($_GET['scheda'] ?? '') !== 'impostazioni'],
        ['Modelli', 'newsletter-modelli.php', $qui === 'newsletter-modelli.php'], // 2.12.0
        // 1.9.1, richiesta di Danilo: Form sta qui, accanto ai suoi invii (prima era una voce a sé). Solo amministratore.
        $sonoAdminMenu ? ['Form', 'form.php', $qui === 'form.php'] : null,
        ['Invii dei form', 'form-submissions.php', $qui === 'form-submissions.php'],
        $sonoAdminMenu ? ['Locali e prenotazioni', 'locali.php', $qui === 'locali.php'] : null, // 3.0.0: widget del gruppo locali
        $sonoAdminMenu ? ['Buoni regalo', 'vendere-buoni.php', $qui === 'vendere-buoni.php'] : null, // 3.0.0: widget Buono regalo
        ['Automazioni', 'newsletter-flussi.php', $qui === 'newsletter-flussi.php'],
        ['Statistiche', 'newsletter-statistiche.php', $qui === 'newsletter-statistiche.php'],
        ['Impostazioni', 'newsletter.php?scheda=impostazioni', $qui === 'newsletter.php' && ($_GET['scheda'] ?? '') === 'impostazioni'],
        ['Attributi dei contatti', 'newsletter-attributi.php', $qui === 'newsletter-attributi.php'],
        $sonoAdminMenu ? ['Pagine e consenso', 'newsletter-consenso.php', $qui === 'newsletter-consenso.php'] : null, // 2.16.0
    ]))],
    // 1.5.0: email del mattino, calendario e testi dei social (includes/social.php). Solo amministratore.
    $sonoAdminMenu ? ['Social', 'social.php', 'megafono', $qui === 'social.php', [
        ['Email del mattino', 'social.php?scheda=mattino', $qui === 'social.php' && in_array($_GET['scheda'] ?? 'mattino', ['mattino'], true)],
        ['Calendario', 'social.php?scheda=calendario', $qui === 'social.php' && ($_GET['scheda'] ?? '') === 'calendario'],
        ['Testi dei contenuti', 'social.php?scheda=testi', $qui === 'social.php' && ($_GET['scheda'] ?? '') === 'testi'],
        ['Impostazioni', 'social.php?scheda=impostazioni', $qui === 'social.php' && ($_GET['scheda'] ?? '') === 'impostazioni'],
    ]] : null,
    // menu (26 ottobre): tutto quello che è dell'editor in un gruppo solo. Le pagine nuove: Temi, Widget, Versioni (agente versioni), Impostazioni dell'editor.
    ['Editor', 'design.php', 'matita', in_array($qui, EDITOR_MENU_PAGINE, true), array_values(array_filter([
        $sonoAdminMenu ? ['Temi', 'temi.php', $qui === 'temi.php'] : null,
        ['Stile del sito', 'design.php', $qui === 'design.php'],
        ['Header e footer', 'modelli.php', $qui === 'modelli.php'],
        ['Menu di navigazione', 'menu.php', $qui === 'menu.php'],
        $sonoAdminMenu ? ['Sezioni globali', 'nucleo-sezioni.php?tipo=globale', $qui === 'nucleo-sezioni.php' && ($_GET['tipo'] ?? 'globale') !== 'scheda'] : null, // 3.0.0 (nucleo)
        $sonoAdminMenu ? ['Prove A/B', 'nucleo-ab.php', $qui === 'nucleo-ab.php'] : null, // 3.0.0 (nucleo)
        $sonoAdminMenu ? ['Scrivi con l\'AI', 'nucleo-ai.php', $qui === 'nucleo-ai.php'] : null, // 3.0.0 (nucleo)
        $sonoAdminMenu ? ['Disegni delle schede', 'nucleo-sezioni.php?tipo=scheda', $qui === 'nucleo-sezioni.php' && ($_GET['tipo'] ?? '') === 'scheda'] : null, // 3.0.0 (nucleo)
        ['Colori delle infografiche', 'editor-temi.php', $qui === 'editor-temi.php'],
        $sonoAdminMenu ? ['Widget', 'editor-widget.php', $qui === 'editor-widget.php'] : null,
        ['Versioni', 'versioni.php', $qui === 'versioni.php'],
        $sonoAdminMenu ? ['Impostazioni dell\'editor', 'editor-impostazioni.php', $qui === 'editor-impostazioni.php'] : null,
        ['Informazioni', 'informazioni.php', $qui === 'informazioni.php'],
    ]))],
    // seo: Search Console, Bing, IndexNow, statistiche, robots, sitemap, redirect e 404, dati strutturati, llms.txt. Solo amministratore.
    // 2.29.0: il gruppo esiste anche per il redattore: il filtro dei ruoli (sotto) gli lascia solo la Tabella SEO, che può aprire.
    ['SEO e AEO', 'seo.php', 'cerca', in_array($qui, ['seo.php', 'sedi.php', 'zone.php', 'seo-tabella.php', 'seo-velocita.php', 'seo-ai.php', 'seo-argomenti.php', 'seo-link.php', 'seo-audit.php', 'seo-esclusi.php'], true), array_values(array_filter([
        ['Panoramica', 'seo.php?scheda=panoramica', $qui === 'seo.php' && in_array($_GET['scheda'] ?? 'panoramica', ['panoramica'], true)],
        is_file(__DIR__ . '/../seo-audit.php') ? ['Controllo settimanale', 'seo-audit.php', $qui === 'seo-audit.php'] : null, // 2.66.0: il controllo di ogni settimana (includes/seo-audit.php)
        ['Tabella SEO', 'seo-tabella.php', $qui === 'seo-tabella.php'], // 2.29.0: titoli, descrizioni e semafori di tutto il sito (admin/seo-tabella.php)
        ['Motori di ricerca', 'seo.php?scheda=motori', $qui === 'seo.php' && ($_GET['scheda'] ?? '') === 'motori'],
        ['Velocità', 'seo-velocita.php', $qui === 'seo-velocita.php'], // 2.63.0: quanto sono veloci le pagine (includes/seo-velocita.php)
        ['Copertura e prestazioni', 'seo.php?scheda=copertura', $qui === 'seo.php' && in_array($_GET['scheda'] ?? '', ['copertura', 'prestazioni'], true)],
        ['Analisi e tag', 'seo.php?scheda=analisi', $qui === 'seo.php' && ($_GET['scheda'] ?? '') === 'analisi'],
        ['Globale SEO', 'seo.php?scheda=globale', $qui === 'seo.php' && ($_GET['scheda'] ?? '') === 'globale'],
        ['Schema e AEO', 'seo.php?scheda=schema', $qui === 'seo.php' && ($_GET['scheda'] ?? '') === 'schema'],
        // 2.65.0 (versione D del piano SEO): robot e visite delle AI, gruppi di argomenti, salute dei link (manuale tecnico 66)
        is_file(__DIR__ . '/../seo-ai.php') ? ['Le AI e il tuo sito', 'seo-ai.php', $qui === 'seo-ai.php'] : null,
        is_file(__DIR__ . '/../seo-argomenti.php') ? ['Gruppi di argomenti', 'seo-argomenti.php', $qui === 'seo-argomenti.php'] : null,
        is_file(__DIR__ . '/../seo-link.php') ? ['Salute dei link', 'seo-link.php', $qui === 'seo-link.php'] : null,
        is_file(__DIR__ . '/../seo-esclusi.php') ? ['Esclusi da Google', 'seo-esclusi.php', $qui === 'seo-esclusi.php'] : null, // 3.1.0 seo
        ['Redirect e 404', 'seo.php?scheda=redirect', $qui === 'seo.php' && ($_GET['scheda'] ?? '') === 'redirect'],
        ['Sedi', 'sedi.php', $qui === 'sedi.php'], // 2.27.0: le sedi e la SEO geografica (admin/sedi.php)
        ['Zone', 'zone.php', $qui === 'zone.php'], // 2.28.0: le pagine per zona (admin/zone.php)
    ]))],
    // Il gruppo Impostazioni è dell'amministratore: per il redattore il filtro dei ruoli qui sotto lo toglie tutto (anche Log cron, cron-log.php è solo admin).
    ['Impostazioni', $sonoAdminMenu ? 'impostazioni.php' : 'cron-log.php', 'impostazioni', in_array($qui, ['impostazioni.php', 'attivita.php', 'accessibilita.php', 'accessibilita-rapporto.php', 'marchio.php', 'consegna.php', 'addon.php', 'aggiornamenti.php', 'copia-sito.php', 'cambia-db.php', 'pulizia.php', 'velocita.php', 'cron-log.php', 'sicurezza.php', 'controlla-server.php', 'hubble.php', 'licenze.php', 'integrazioni.php', 'integrazioni-registro.php', 'moduli-personalizzati.php', 'sql-lettura.php', 'lingue.php', 'demo.php'], true), array_values(array_filter([
        $sonoAdminMenu ? ['Configurazione email', 'impostazioni.php', $qui === 'impostazioni.php' && ($_GET['scheda'] ?? '') !== 'sito'] : null,
        $sonoAdminMenu ? ['Sito', 'impostazioni.php?scheda=sito', $qui === 'impostazioni.php' && ($_GET['scheda'] ?? '') === 'sito'] : null, // UX 2026-11: indirizzo e frase in fondo al sito
        $sonoAdminMenu ? ['Lingue', 'lingue.php', $qui === 'lingue.php'] : null, // 3.16.0: il sito in più lingue (includes/lingue.php)
        $sonoAdminMenu ? ['Dati dell\'attività', 'attivita.php', $qui === 'attivita.php'] : null, // 3.1.0 (pacchetto B): dati legali e riga in fondo al sito (includes/attivita-dati.php)
        $sonoAdminMenu ? ['Accessibilità', 'accessibilita.php', in_array($qui, ['accessibilita.php', 'accessibilita-rapporto.php'], true)] : null, // 3.16.0: controllo, dichiarazione e rapporto (includes/accessibilita.php)
        $sonoAdminMenu ? ['Il tuo marchio', 'marchio.php', $qui === 'marchio.php'] : null, // 2.70.0: il white label (includes/marchio.php)
        $sonoAdminMenu ? ['Consegna delle email', 'consegna.php', $qui === 'consegna.php'] : null, // 2.1.0: dominio, servizi, mittenti, rimbalzi, riscaldamento
        $sonoAdminMenu ? ['Velocità', 'velocita.php', $qui === 'velocita.php'] : null, // 2.63.0: pagine pronte, fogli leggeri, caratteri dal sito
        $sonoAdminMenu ? ['Sicurezza', 'sicurezza.php', $qui === 'sicurezza.php'] : null, // sicurezza: checklist, 2FA, blocchi, CSP, registro
        $sonoAdminMenu ? ['Addon', 'addon.php', $qui === 'addon.php'] : null, // 2.0.0: le funzioni in più, da accendere
        ($sonoAdminMenu && is_file(dirname(__DIR__, 2) . '/includes/moduli-sito.php') && (require_once dirname(__DIR__, 2) . '/includes/moduli-sito.php') && moduli_sito_conta() > 0) ? ['Moduli personalizzati', 'moduli-personalizzati.php', $qui === 'moduli-personalizzati.php'] : null, // 3.9.0: solo se il sito ne ha
        $sonoAdminMenu ? ['Aggiornamenti', 'aggiornamenti.php', $qui === 'aggiornamenti.php'] : null,
        $sonoAdminMenu ? ['Licenze', 'licenze.php', $qui === 'licenze.php'] : null, // 2.68.0: la licenza del sito (includes/licenze.php)
        $sonoAdminMenu ? ['Hubble', 'hubble.php', $qui === 'hubble.php'] : null, // 2.43.0: il collegamento alla console di chi segue il sito (includes/hubble.php)
        $sonoAdminMenu ? ['Collegamenti', 'integrazioni.php', $qui === 'integrazioni.php'] : null, // 3.6.0: chiavi API e colori per altri programmi (includes/integrazioni.php)
        $sonoAdminMenu ? ['Registro delle integrazioni', 'integrazioni-registro.php', $qui === 'integrazioni-registro.php'] : null, // 3.6.0: chiamate ricevute e webhook inviati
        $sonoAdminMenu ? ['Copia del sito', 'copia-sito.php', $qui === 'copia-sito.php'] : null, // 1.3.0: scarica e ripristina tutto il sito
        $sonoAdminMenu ? ['Cambia database', 'cambia-db.php', $qui === 'cambia-db.php'] : null, // 2.37.0: sposta il sito su un altro database
        $sonoAdminMenu ? ['Pulizia', 'pulizia.php', $qui === 'pulizia.php'] : null, // 2.38.0: cosa si può togliere, con il peso (includes/pulizia.php)
        $sonoAdminMenu ? ['Database (sola lettura)', 'sql-lettura.php', $qui === 'sql-lettura.php'] : null, // 3.11.0: guardare il database con una query che legge (includes/sql-lettura.php)
        ['Log cron', 'cron-log.php', $qui === 'cron-log.php'],
        $sonoAdminMenu ? ['Controlla il server', 'controlla-server.php', $qui === 'controlla-server.php'] : null, // 1.4.0: prove vere dal server
        (function_exists('demo_admin_vero') && demo_admin_vero()) ? ['Demo', 'demo.php', $qui === 'demo.php'] : null, // 3.16.0: solo nella demo, solo con la password vera
    ]))],
];
$menu = array_values(array_filter($menu));
// 1.4.0: le icone del menu sono quelle disegnate del set (includes/icone.php), del colore del testo: seguono l'aspetto.
// Una voce di un modulo può ancora dare un'icona sua (un'entita HTML): passa com'è.
require_once dirname(__DIR__, 2) . '/includes/icone.php';
require_once dirname(__DIR__, 2) . '/includes/marchio.php'; // 2.70.0: il white label (Il tuo marchio)
$iconaMenu = fn(string $i): string => preg_match('/^[a-z-]+$/', $i) && icona_esiste($i) ? icona_svg($i, 'nav-svg') : $i;
// Le voci dei moduli del sito: ogni modulo aggiunge le sue pagine al menu (chiave menu del manifest).
$menu = cms_menu_integra($menu, $qui, (string)$ctTipo, $sonoAdminMenu);
// Ruoli: il redattore vede solo le voci che può aprire (le stesse regole di require_login, auth_redattore_puo).
if (!$sonoAdminMenu) {
    // 2.3.2: nomi propri del menu (_menu...): questo file si include dentro le pagine, e i nomi comuni ($v, $x...) le sovrascrivevano.
    $_menuPuo = function (string $url): bool {
        $pag = basename((string)parse_url($url, PHP_URL_PATH));
        parse_str((string)parse_url($url, PHP_URL_QUERY), $q);
        if ($pag === 'index.php' && auth_ruolo() !== 'editor') return false; // 2.49.0: un ruolo di un addon non ha la dashboard
        return auth_puo($pag, (string)($q['tipo'] ?? ''), $q); // 2.49.0: anche i ruoli degli addon (Commerciale del CRM)
    };
    $_menuFiltrato = [];
    foreach ($menu as $_menuVoce) {
        $_menuSotto = array_values(array_filter($_menuVoce[4] ?? [], fn($x) => $_menuPuo((string)$x[1])));
        if (!$_menuPuo((string)$_menuVoce[1])) {
            if (!$_menuSotto) continue;
            $_menuVoce[1] = $_menuSotto[0][1];
        }
        if (isset($_menuVoce[4])) $_menuVoce[4] = $_menuSotto;
        $_menuFiltrato[] = $_menuVoce;
    }
    $menu = $_menuFiltrato;
    unset($_menuPuo, $_menuFiltrato, $_menuVoce, $_menuSotto);
}
?>
<!DOCTYPE html>
<html lang="it" data-pannello="<?= h(pannello_aspetto($user)) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="pn-csrf" content="<?= h(csrf_token()) ?>"><?php /* 2.1.0: il token per le chiamate di pannello.js (Scegli dai Media) anche nelle pagine senza form */ ?>
  <title><?= htmlspecialchars($adminTitle) ?> &middot; <?= marchio_attivo() ? h(marchio_nome()) : 'Pannello' ?></title>
  <link rel="stylesheet" href="<?= pannello_file('assets/css/aspetti.css') ?>"><link rel="stylesheet" href="<?= pannello_file('assets/css/admin.css') ?>"><?php if (str_starts_with($qui, 'addon-pagina.php')): /* 2.0.0: i riquadri delle pagine degli addon (.sc-scatola) */ ?><link rel="stylesheet" href="<?= pannello_file('assets/css/contenuti.css') ?>"><?php endif; ?>
  <script src="<?= pannello_file('assets/campi-protetti.js') ?>"></script>
  <script src="<?= pannello_file('assets/pannello.js') ?>" defer></script>
  <link rel="stylesheet" href="<?= pannello_file('assets/css/scegli-link.css') ?>"><script src="<?= pannello_file('assets/scegli-link.js') ?>" defer></script><?php /* 2.2: Scegli dal sito (data-link-sito, window.pnLink) */ ?>
<?= marchio_stile() /* 2.70.0: colori e logo del marchio, '' senza White label */ ?>
</head>
<body class="admin-body">
<a class="admin-salta" href="#contenuto">Vai al contenuto</a><?php /* UX 2026-11: chi usa la tastiera salta il menu (WCAG 2.4.1) */ ?>
<div class="admin-sidebar-overlay" data-menu-mobile></div>
<div class="admin-layout">
  <aside class="admin-sidebar">
    <div class="admin-logo">
<?php if (($_marchioBarra = marchio_barra_html()) !== null): /* 2.70.0: il logo o il nome del prodotto dell'agenzia, con la versione */ ?>
      <?= $_marchioBarra ?>
<?php else: ?>
      <strong>plume</strong>CMS <span class="admin-versione" id="admin-versione" title="La versione di <?= h(CMS_NOME) ?> installata">v. <?= h(cms_versione()) ?></span>
<?php endif; unset($_marchioBarra); ?>
    </div>
    <nav class="admin-nav">
      <?php /* 2.3.2: nomi _m... e unset alla fine: prima $sa, $v, $nome... sovrascrivevano le variabili della pagina (il service account di Google spariva dal riquadro SEO). */ ?>
      <?php foreach ($menu as $_mVoce): [$_mNome, $_mHref, $_mIcona, $_mAttivo] = $_mVoce; $_mSotto = $_mVoce[4] ?? []; ?>
      <?php if (!$_mSotto): ?>
      <a href="<?= h($_mHref) ?>" class="<?= $_mAttivo ? 'active' : '' ?>"><span class="nav-icon"><?= $iconaMenu((string)$_mIcona) ?></span> <?= h($_mNome) ?></a>
      <?php else: ?>
      <?php /* 3.15.1: il nome del gruppo è un collegamento fuori dal summary e la freccia è il summary da sola. Prima il
               collegamento stava dentro il summary: due comandi uno dentro l'altro (axe nested-interactive) e un bersaglio
               alto 19 px. */ ?>
      <div class="nav-blocco">
        <a href="<?= h($_mHref) ?>" class="nav-testa<?= $_mAttivo ? ' nav-testa-attiva' : '' ?>"><span class="nav-icon"><?= $iconaMenu((string)$_mIcona) ?></span> <?= h($_mNome) ?></a>
        <details class="nav-gruppo" <?= $_mAttivo ? 'open' : '' ?>>
          <summary class="nav-apri" aria-label="Apri o chiudi il gruppo <?= h($_mNome) ?>" title="Apri o chiudi il gruppo"><span class="nav-freccia" aria-hidden="true">&#9656;</span></summary>
          <div class="nav-sotto">
            <?php foreach ($_mSotto as [$_mSn, $_mSh, $_mSa]): ?>
            <a href="<?= h($_mSh) ?>" class="<?= $_mSa ? 'active' : '' ?>"><?= h($_mSn) ?></a>
            <?php endforeach; ?>
          </div>
        </details>
      </div>
      <?php endif; ?>
      <?php endforeach; unset($_mVoce, $_mNome, $_mHref, $_mIcona, $_mAttivo, $_mSotto, $_mSn, $_mSh, $_mSa); ?>
    </nav>
    <div class="admin-sidebar-footer">
      <a href="<?= h(cms_url_sito()) ?>/" target="_blank"><?= icona_svg('occhio', 'nav-svg') ?> Vedi sito</a>
      <a href="password.php"><?= icona_svg('chiave', 'nav-svg') ?> Password</a>
      <a href="account.php" class="<?= $qui === 'account.php' ? 'active' : '' ?>"><?= icona_svg('lucchetto', 'nav-svg') ?> Il mio accesso</a>
      <a href="logout.php"><?= icona_svg('esci', 'nav-svg') ?> Esci</a>
    </div>
  </aside>
  <main class="admin-main">
<?php if (function_exists('demo_barra_pannello')) echo '    ' . demo_barra_pannello($qui) . "\n"; /* 3.16.0: la barra della demo */ ?>
    <header class="admin-topbar">
      <div style="display:flex;align-items:center;gap:0.75rem">
        <button type="button" class="admin-menu-toggle" data-menu-mobile aria-label="Menu del pannello" aria-expanded="false">&#9776;</button><?php /* UX 2026-11: il pulsante dice cosa fa a chi non lo vede */ ?>
        <span class="admin-versione admin-versione-tel">v. <?= h(cms_versione()) ?></span><?php /* 2.3.0: al telefono il menu è chiuso, la versione sta qui */ ?>
        <h1 class="admin-page-title"><?= htmlspecialchars($adminTitle) ?></h1>
      </div>
      <div class="admin-topbar-destra">
<?php /* 3.4.0 (richiesta di Danilo): i manuali in PDF dal sito ufficiale, in ogni pagina. Con il marchio dell'agenzia (White label) no:
   come in Informazioni, al posto dei manuali c'è l'assistenza dell'agenzia. Nomi _man... e unset (questo file sta dentro le pagine). */
if (!marchio_assistenza()): require_once __DIR__ . '/manuali.php'; ?>
        <div class="admin-manuali">
          <button type="button" class="admin-manuali-btn" id="admin-manuali-btn" data-tendina aria-controls="admin-manuali-menu" aria-expanded="false" aria-haspopup="true"><?= icona_svg('libro', 'nav-svg') ?><span class="admin-manuali-testo">Manuali</span></button>
          <div class="admin-manuali-menu" id="admin-manuali-menu" data-tendina-menu hidden>
            <p class="admin-manuali-titolo">I manuali in PDF</p>
            <ul>
<?php foreach (pannello_manuali() as $_manSerie => [$_manTitolo, $_manDetto]): ?>
              <li><a href="<?= h(pannello_manuale_url($_manSerie)) ?>" target="_blank" rel="noopener" data-manuale="<?= h($_manSerie) ?>"><b><?= h($_manTitolo) ?></b><small><?= h($_manDetto) ?></small><span class="sr-solo"> (PDF, si apre in una scheda nuova)</span></a></li>
<?php endforeach; unset($_manSerie, $_manTitolo, $_manDetto); ?>
            </ul>
          </div>
        </div>
<?php endif; ?>
        <div class="admin-user">
          <?= htmlspecialchars($user['display_name'] ?: $user['username']) ?>
        </div>
      </div>
    </header>
    <div class="admin-content" id="contenuto" tabindex="-1">
      <?= render_flash() ?>
<?php
// 3.16.0: dopo un accesso con la password, un invito discreto a usare l'impronta la prossima volta (includes/passkey.php). Solo se
// si può da qui, se l'utente non ha dispositivi e non ha detto di no; assets/passkey.js lo mostra solo se il dispositivo ha
// impronta, volto o PIN. Una volta sola per accesso.
if (!empty($_SESSION['pk_invito'])) {
    unset($_SESSION['pk_invito']);
    if (basename((string)$_SERVER['SCRIPT_NAME']) !== 'account.php' && is_file(dirname(__DIR__, 2) . '/includes/passkey.php')) {
        require_once dirname(__DIR__, 2) . '/includes/passkey.php';
        $_pkUtente = current_user();
        if ($_pkUtente && function_exists('passkey_invito_per') && passkey_invito_per($_pkUtente)): ?>
      <style>
        .pk-invito { display:flex; gap:.8rem; align-items:center; flex-wrap:wrap; background:var(--info-chiaro); color:var(--info-testo); border:1px solid var(--info-bordo); border-radius:10px; padding:.75rem .9rem; margin:0 0 1rem }
        .pk-invito p { margin:0; flex:1 1 260px; font-size:.9rem }
        .pk-invito-azioni { display:flex; gap:.5rem; align-items:center; flex-wrap:wrap }
        .pk-invito-chiudi { background:none; border:0; color:inherit; font-size:1.3rem; line-height:1; min-width:44px; min-height:44px; cursor:pointer; border-radius:8px }
        .pk-invito-chiudi:focus-visible { outline:2px solid var(--coral) }
      </style>
      <div class="pk-invito" id="pk-invito" data-passkey-invito hidden role="region" aria-label="Entra con l'impronta">
        <p><strong>Vuoi entrare con l'impronta la prossima volta?</strong> Con il volto, l'impronta o il PIN di questo dispositivo, senza scrivere la password.</p>
        <div class="pk-invito-azioni">
          <a class="btn btn-primary btn-sm" href="account.php#passkey">Sì, configurala</a>
          <button type="button" class="btn btn-secondary btn-sm" data-passkey-no data-url="account.php" data-campo="_csrf" data-valore="<?= h(csrf_token()) ?>">No, grazie</button>
          <button type="button" class="pk-invito-chiudi" data-passkey-chiudi aria-label="Chiudi l'invito">&times;</button>
        </div>
      </div>
      <script src="<?= pannello_file('assets/passkey.js') ?>" defer></script>
<?php   endif;
        unset($_pkUtente);
    }
}
?>
