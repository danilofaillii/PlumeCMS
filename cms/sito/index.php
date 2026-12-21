<?php
/**
 * Il sito pubblico. Ogni indirizzo che non è un file passa da qui
 * (lo manda il .htaccess della radice, vedi sito-nuovo/radice/.htaccess).
 *
 * Ordine, lo stesso del sito di prima:
 *  1. indirizzi speciali con query string: /?p=ID, /?redirect_to=random, /?s=parola
 *  2. vecchi indirizzi del publisher /articoli/slug/
 *  3. redirect della tabella <prefisso>redirect (anche quelli importati da un sito di prima)
 *  4. file calcolati: robots.txt, sitemap.xml, llms.txt, feed
 *  5. la mappa degli indirizzi: articoli, pagine, archivi, glossario, blog
 *  6. indirizzo senza slash finale che esiste con lo slash: 301
 *  7. paginazione: page/1/ con un 301 alla prima; oltre l'ultima pagina e tutto il resto 404 (2.39.2)
 */

require_once dirname(__DIR__) . '/includes/sito-seo.php';
require_once __DIR__ . '/viste.php';
require_once __DIR__ . '/extra.php';
require_once dirname(__DIR__) . '/includes/moduli.php';
require_once dirname(__DIR__) . '/includes/newsletter.php';
// 2.38.0: i dati delle immagini della libreria (alt, didascalie, ImageObject nel JSON-LD); senza dati nessuna query.
if (is_file(dirname(__DIR__) . '/includes/media-dati.php')) require_once dirname(__DIR__) . '/includes/media-dati.php';
// 2.63.0: i fogli leggeri (includes/sito-css.php, Impostazioni > Velocità): solo il CSS che la pagina usa.
if (is_file(dirname(__DIR__) . '/includes/sito-css.php')) require_once dirname(__DIR__) . '/includes/sito-css.php';
// 2.64.0: gli autori veri (Scritto da, riquadro in fondo agli articoli, pagina /autore/<nome>/, Person nel JSON-LD).
if (is_file(dirname(__DIR__) . '/includes/autori.php')) require_once dirname(__DIR__) . '/includes/autori.php';
const NEWSLETTER_PREFERENZE_SITO = '/newsletter-preferenze/'; // 2.11.0, come NEWSLETTER_PREFERENZE di includes/newsletter-campagne.php
const NEWSLETTER_WEB_SITO = '/newsletter-web/';

// Anteprima dal pannello: con ?preview=1 e la sessione dell'admin, bozze e programmati si vedono come usciti.
define('SITO_ANTEPRIMA', !empty($_GET['preview']) && is_admin_preview());
if (SITO_ANTEPRIMA) header('Cache-Control: no-store');
// temi: il tema attivo (o quello in anteprima) e il suo PHP. Solo qui, mai nel pannello.
require_once dirname(__DIR__) . '/includes/temi.php';
temi_avvia_sito();

function sito_rispondi(int $codice, string $tipo, string $corpo, array $intestazioni = []): never {
    // 3.1.0 (velocità): i segni data-pl-sz dell'editor (sizes delle foto) non escono mai, nemmeno nei feed.
    if (str_contains($corpo, ' data-pl-sz="')) $corpo = (string)preg_replace('~ data-pl-sz="[^"]*"~', '', $corpo);
    http_response_code($codice);
    header("Content-Type: $tipo; charset=UTF-8");
    // sicurezza: sulle pagine HTML anche la Content-Security-Policy (a nonce, modalita scelta nella pagina Sicurezza del pannello).
    if ($tipo === 'text/html') sicurezza_intestazioni('sito'); else sicurezza_intestazioni_base();
    foreach ($intestazioni as $h) header($h);
    // 3.16.0: la demo (solo con CMS_DEMO): noindex nella pagina e la barra sottile in cima (includes/demo.php).
    if ($tipo === 'text/html' && function_exists('demo_html_sito')) $corpo = demo_html_sito($corpo);
    // 2.63.0: la pagina preparata da pp_prova() (sito_html) si salva qui, con le intestazioni già impostate.
    if ($tipo === 'text/html' && !empty($GLOBALS['pp_voce']) && function_exists('pp_scrivi')) pp_scrivi($corpo);
    // 2.0.0: evento "una pagina HTML del sito è stata servita" (codice HTTP e percorso dalla radice del sito, senza la
    // cartella). Lo ascolta l'addon Statistiche per contare le visite; chi lo ascolta non deve mandare intestazioni né
    // scrivere niente, e un suo errore non tocca la pagina.
    if ($tipo === 'text/html') {
        try { cms_evento('sito_pagina_servita', $codice, (string)($GLOBALS['sito_percorso_404'] ?? '')); } catch (Throwable $e) { error_log('sito_pagina_servita: ' . $e->getMessage()); }
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') echo $corpo;
    // 2.65.0: i robot delle AI e le persone che arrivano dagli assistenti (includes/seo-ai.php): una riga al giorno per nome,
    // scritta dopo la risposta; per tutte le altre richieste solo un'espressione regolare.
    if (is_file(dirname(__DIR__) . '/includes/seo-ai.php')) {
        try { require_once dirname(__DIR__) . '/includes/seo-ai.php'; if (function_exists('seo_ai_registra')) seo_ai_registra((string)($GLOBALS['sito_percorso_404'] ?? '/'), $codice); } catch (Throwable $e) { error_log('seo_ai: ' . $e->getMessage()); }
    }
    // 2.42.0: il giro quotidiano dalle visite (includes/giro.php), per i siti senza cron: solo dopo aver mandato la pagina
    // (litespeed_finish_request o fastcgi_finish_request), al massimo una volta al giorno. Il visitatore non aspetta mai.
    if ($tipo === 'text/html' && is_file(dirname(__DIR__) . '/includes/giro.php')) {
        try { require_once dirname(__DIR__) . '/includes/giro.php'; if (function_exists('giro_da_visite')) giro_da_visite(); } catch (Throwable $e) { error_log('giro dalle visite: ' . $e->getMessage()); }
    }
    // 3.16.0: la demo torna come nuova allo scoccare dell'ora, dopo aver mandato la pagina (includes/demo.php).
    if ($tipo === 'text/html' && function_exists('demo_dopo_pagina')) demo_dopo_pagina();
    exit;
}

function sito_vai(string $dove, int $codice = 301): never {
    if (!preg_match('~^https?://~', $dove)) $dove = SITO_URL . (str_starts_with($dove, '/') ? '' : '/') . $dove;
    http_response_code($codice);
    header('Location: ' . $dove);
    if ($codice === 307) header('Cache-Control: no-store');
    exit;
}

function sito_html(int $codice, array $meta, string $corpo, string $jsonld = '', string $attivo = ''): never {
    // Il pannello SEO e AEO aggiunge i suoi tag (verifica, statistiche, codice libero) al documento finito.
    // {versione:<serie>} nei testi (titolo della scheda compreso) diventa l'ultima versione caricata in Download (1.2.5).
    $html = seo_inietta_html(vista_pagina($meta, $corpo, $jsonld, $attivo));
    // 2.65.0: la versione in testo semplice annunciata nella testa (solo le pagine che si possono dare, vedi sopra).
    if (!empty($GLOBALS['sito_md_link']) && $codice === 200 && ($p = stripos($html, '</head>')) !== false) $html = substr($html, 0, $p) . $GLOBALS['sito_md_link'] . "\n" . substr($html, $p);
    // 2.29.0: l'alt scritto nella libreria dei Media entra nelle <img> con l'alt vuoto (includes/media-alt.php); senza alt salvati niente cambia.
    if (!function_exists('media_alt_applica') && is_file(dirname(__DIR__) . '/includes/media-alt.php')) require_once dirname(__DIR__) . '/includes/media-alt.php';
    // 3.1.0 (pacchetto D): righe della testa (meta author) e alt uguale al nome del file con l'alt della libreria (includes/seo310-sito.php).
    if (function_exists('seo310_html')) $html = seo310_html($html, $codice);
    if (function_exists('media_alt_applica')) $html = media_alt_applica($html);
    // 3.1.0 (accessibilità): campi obbligatori segnati, livello automatico dei titoli, nomi dei menu diversi (includes/accessibile-html.php).
    if (!function_exists('accessibile_html') && is_file(dirname(__DIR__) . '/includes/accessibile-html.php')) require_once dirname(__DIR__) . '/includes/accessibile-html.php';
    if (function_exists('accessibile_html')) $html = accessibile_html($html);
    if (str_contains($html, '{versione:')) { require_once dirname(__DIR__) . '/includes/scaricabili.php'; $html = scaricabili_versioni_nel_testo($html); }
    // 2.61.0: i dati per Google dei widget (Orari, Eventi, Menu) nello stesso grafo della pagina (includes/sito-seo.php).
    if (function_exists('sito_jsonld_unisci')) $html = sito_jsonld_unisci($html);
    // 3.2.0: nell'anteprima del palinsesto (?preview=1&palinsesto_al=..., solo amministratore) i link interni si portano dietro il momento.
    if (isset($_GET['palinsesto_al']) && is_file(dirname(__DIR__) . '/includes/palinsesto.php')) { require_once dirname(__DIR__) . '/includes/palinsesto.php'; if (function_exists('palinsesto_html_anteprima')) $html = palinsesto_html_anteprima($html); }
    $html = cms_con_cartella($html);
    // 2.72.0: gli script che un addon mette in fondo a ogni pagina del sito (filtro sito_piede_script: l'HTML da mettere prima di
    // </body>, con gli indirizzi già completi della cartella). Le Statistiche contano così i clic su telefono, email e WhatsApp.
    // Nessun addon che risponde: la pagina esce com'era.
    if (function_exists('cms_filtro')) {
        try {
            $piedeExtra = (string)cms_filtro('sito_piede_script', '', $codice);
            if ($piedeExtra !== '' && ($pb = strripos($html, '</body>')) !== false) $html = substr($html, 0, $pb) . $piedeExtra . "\n" . substr($html, $pb);
        } catch (Throwable $e) { error_log('sito_piede_script: ' . $e->getMessage()); }
    }
    // 1.4.0: le foto con la loro WebP accanto si servono in WebP a chi la accetta; la pagina dipende allora da Accept.
    require_once dirname(__DIR__) . '/includes/foto.php';
    if (is_file(dirname(__DIR__) . '/includes/foto-misure.php')) require_once dirname(__DIR__) . '/includes/foto-misure.php';
    $vary = [];
    if (foto_impostazioni()['attivo']) {
        $vary = ['Vary: Accept'];
        // 2.61.0: le misure per ogni schermo (srcset, sizes, width e height) delle foto che le hanno (includes/foto-misure.php).
        if (function_exists('foto_misure_nel_html')) $html = foto_misure_nel_html($html, foto_browser_webp(), foto_browser_avif());
        if (foto_browser_webp()) $html = foto_webp_nel_html($html);
    }
    // 2.61.0: la prima foto grande della pagina non aspetta (senza lazy, fetchpriority e preload nella testa).
    if (function_exists('foto_prima_nel_html')) $html = foto_prima_nel_html($html);
    // 2.72.0: le foto di sfondo (sezioni, colonne, widget, Invito all'azione) nella misura giusta per lo schermo, e il preload
    // dello sfondo della prima sezione (includes/foto-sfondi.php). Senza misure o senza WebP la pagina esce com'era.
    if (!function_exists('foto_sfondi_nel_html') && is_file(dirname(__DIR__) . '/includes/foto-sfondi.php')) require_once dirname(__DIR__) . '/includes/foto-sfondi.php';
    if (function_exists('foto_sfondi_nel_html') && function_exists('foto_browser_webp')) $html = foto_sfondi_nel_html($html, foto_browser_webp());
    // 2.63.0: i fogli che la pagina usa davvero (includes/sito-css.php): solo l'apertura scelta, widget.css a pezzi, il necessario
    // in linea e il resto senza bloccare. Con le impostazioni spente la pagina esce com'era.
    if (function_exists('sito_css_dieta')) $html = sito_css_dieta($html);
    // 3.1.0 (velocità rifinita, includes/velocita.php): prima foto eager, fogli uniti in uno, icona per iPhone, anteprima social 1200x630.
    if (!function_exists('velocita_nel_html') && is_file(dirname(__DIR__) . '/includes/velocita.php')) require_once dirname(__DIR__) . '/includes/velocita.php';
    if (function_exists('velocita_nel_html')) $html = velocita_nel_html($html);
    // 2.63.0: la pagina si può salvare fra le pagine pronte? (includes/pagine-pronte.php: ETag, Last-Modified, mai con un gettone).
    if (function_exists('pp_prova')) $vary = array_merge($vary, pp_prova($codice, $html));
    sito_rispondi($codice, 'text/html', $html, $vary);
}

function sito_non_trovato(): never {
    seo_registra_404($GLOBALS['sito_percorso_404'] ?? '');
    sito_html(404, ['titolo' => seo_titolo(function_exists('lt') ? lt('Pagina non trovata') : 'Pagina non trovata', 'altro'), 'descrizione' => '', 'robots' => 'noindex', 'canonical' => '', 'og' => []], vista_404());
}

/** Il redirect che vale per questo indirizzo, con le stesse regole di confronto di Rank Math. */
function sito_redirect_per(string $percorso, string $query): ?array {
    $qui = $percorso . ($query !== '' ? "?$query" : '');
    $senza = fn(string $s) => trim($s, '/');
    foreach (sito_redirect() as $r) {
        $da = $r['da'];
        $ok = match ($r['confronto']) {
            // Rank Math accetta l'indirizzo con e senza slash finale.
            'exact' => $qui === $da || $senza($percorso) . ($query !== '' ? "?$query" : '') === $senza($da),
            'contains' => str_contains($qui, $da),
            'start' => str_starts_with($senza($qui), $senza($da)),
            'end' => str_ends_with($senza($qui), $senza($da)),
            'regex' => @preg_match('~' . str_replace('~', '\~', $da) . '~', $senza($qui)) === 1,
            default => false,
        };
        if ($ok) return $r;
    }
    return null;
}

/**
 * /favicon.ico (1.4.0): se nella cartella c'è un favicon.ico vero lo serve il server web e qui non si arriva. Altrimenti
 * l'icona dello Stile del sito (302, perché dipende dalle impostazioni), o quella di partenza di plumeCMS.
 */
function sito_favicon(): never {
    $f = trim((string)design_sito()['favicon']);
    if ($f !== '') {
        header('Cache-Control: no-store');
        sito_vai(preg_match('~^https?://~', $f) ? $f : cms_origine_o_sito() . $f, 302);
    }
    $file = __DIR__ . '/assets/favicon.ico';
    // Non con sito_rispondi: un'immagine non ha il charset.
    header('Content-Type: image/x-icon');
    header('Cache-Control: public, max-age=86400');
    header('Content-Length: ' . filesize($file));
    sicurezza_intestazioni_base();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') readfile($file);
    exit;
}

/** Lo schema e l'host del sito, per un indirizzo che comincia con "/". */
function cms_origine_o_sito(): string {
    return (string)preg_replace('~^(https?://[^/]+).*$~', '$1', SITO_URL);
}

// ------------------------------------------------------------

$uri = $_SERVER['REQUEST_URI'] ?? '/';
// 3.1.0 (velocità): le pagine del sito disegnate dall'editor segnano le <img> con il sizes della colonna (includes/velocita-foto.php).
$GLOBALS['vel_segna_img'] = true;
// 2.61.0: una richiesta sull'altro nome dello stesso dominio (www.sito.it quando l'indirizzo del sito è sito.it, o il contrario)
// va all'indirizzo del sito con un 301: prima rispondeva 200 con il canonical verso l'altro nome (un doppione per i motori).
// Solo fra le due forme con e senza www: un host diverso (un indirizzo IP, un dominio di prova) non si tocca.
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    $hostQui = strtolower((string)preg_replace('~:\d+$~', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
    $hostSito = strtolower((string)parse_url(SITO_URL, PHP_URL_HOST));
    if ($hostQui !== '' && $hostSito !== '' && $hostQui !== $hostSito && ($hostQui === 'www.' . $hostSito || 'www.' . $hostQui === $hostSito)
        && preg_match('~^/[^\r\n]*$~', $uri)) {
        sito_vai(cms_origine_o_sito() . $uri);
    }
}
// 2.39.2: le barre doppie (//servizi/, /servizi//) vanno all'indirizzo con le barre singole con un 301. Prima "//servizi/" era
// letto come un nome di dominio e rispondeva 200 con la home (un doppione), "/servizi//" dava 404.
$uriPercorso = explode('?', $uri, 2)[0];
if (str_contains($uriPercorso, '//') && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    $uriQuery = str_contains($uri, '?') ? '?' . explode('?', $uri, 2)[1] : '';
    sito_vai(cms_origine_o_sito() . preg_replace('~/{2,}~', '/', $uriPercorso) . $uriQuery);
}
$percorso = rawurldecode(parse_url($uri, PHP_URL_PATH) ?: '/');
// Sito in una cartella (https://esempio.it/test): da qui in poi i percorsi sono quelli dalla radice del sito ("/blog/").
if (($cartella = cms_sito_base()) !== '' && ($percorso === $cartella || str_starts_with($percorso, $cartella . '/'))) {
    $percorso = substr($percorso, strlen($cartella)) ?: '/';
}
$query = (string)(parse_url($uri, PHP_URL_QUERY) ?? '');
parse_str($query, $q);
$GLOBALS['sito_percorso_404'] = $percorso;
// 3.16.0: la lingua della pagina dal prefisso dell'indirizzo (/en/...). Solo con il sito in più lingue (includes/lingue.php).
if (function_exists('lingue_attive') && lingue_attive()) {
    $GLOBALS['lingua_qui'] = lingue_da_percorso($percorso) ?? lingue_principale();
    $GLOBALS['lingue_versioni'] = [];
}
$sitoHomeQui = function_exists('lingue_attive') && lingue_attive() ? lingue_home_qui() : '/';

try {
    // I moduli rispondono prima di tutto a una query loro (per esempio /?a_caso=1 per un contenuto a caso).
    if ($query !== '') cms_evento('sito_query', $q, $percorso);
    // 1. Query string sulla home
    if (($percorso === '/' || $percorso === $sitoHomeQui) && $query !== '') {
        // /?p=1658 e /?page_id=12: gli indirizzi corti di prima portano all'indirizzo vero con un 301.
        $id = $q['p'] ?? $q['page_id'] ?? null;
        if (is_string($id) && ctype_digit($id)) {
            foreach (sito_contenuti() as $c) {
                if ($c['id'] !== (int)$id) continue;
                $r = $c['rediretto'] ? sito_redirect_per($c['percorso'], '') : null;
                sito_vai($r['a'] ?? $c['percorso']);
            }
        }
        // Ricerca: /?s=parola resta 200.
        // 3.5.1: con le schede della pagina del blog e, oltre i 30 risultati, le pagine /?s=parola&pagina=N (sempre noindex).
        if (isset($q['s'])) {
            $pagCerca = is_string($q['pagina'] ?? null) && preg_match('/^[1-9][0-9]{0,4}$/', $q['pagina']) ? (int)$q['pagina'] : 1;
            [$corpoCerca, $testaCerca] = vista_cerca_pagina(is_string($q['s']) ? $q['s'] : '', $pagCerca);
            sito_html(200, ['titolo' => seo_titolo(function_exists('lt') ? lt('Cerca') : 'Cerca', 'altro'), 'descrizione' => '', 'robots' => seo_robots_tipo('cerca', 'noindex'), 'canonical' => '', 'og' => []], $corpoCerca, $testaCerca);
        }
    }

    // 2. Vecchi indirizzi /articoli/<slug>/ (2.33.0: il passo mancava dalla 1.2.8). Se lo slug è di un articolo uscito, 301
    // al suo indirizzo, prima dei redirect: una regola "start" importata su /articoli/ (verso il blog) portava ogni articolo
    // al blog. Se lo slug non è di un articolo, o un contenuto ha proprio questo indirizzo, si prosegue come prima.
    if (preg_match('~^/articoli/([^/]+)/?$~', $percorso, $ma)) {
        $art = null; $esiste = false;
        foreach (sito_contenuti() as $c) {
            if ($c['percorso'] === '/articoli/' . $ma[1] . '/') { $esiste = true; break; }
            if (!$art && $c['tipo'] === 'post' && $c['slug'] === $ma[1] && sito_uscito($c['riga'])) $art = $c;
        }
        if ($art && !$esiste) {
            $r = $art['rediretto'] ? sito_redirect_per($art['percorso'], '') : null;
            sito_vai($r['a'] ?? $art['percorso']);
        }
    }

    // 3. Redirect
    if ($r = sito_redirect_per($percorso, $query)) {
        // 2.61.0: quante volte è servito ogni redirect e quando l'ultima (SEO e AEO, Redirect e 404).
        try { db()->prepare('UPDATE ' . tbl('redirect') . ' SET usato = usato + 1, ultimo_uso = NOW() WHERE da = ?')->execute([$r['da']]); } catch (Throwable $e) {}
        // 2.61.0: 410, pagina tolta per sempre: una pagina che lo dice, senza Location (prima un 410 con un rimando vuoto).
        if ((int)$r['codice'] === 410) {
            sito_html(410, ['titolo' => 'Pagina eliminata - ' . SITO_NOME, 'descrizione' => '', 'robots' => 'noindex', 'canonical' => '', 'og' => []],
                vista_cortesia('Pagina eliminata', 'Questa pagina non c\'è più', '<p>La pagina che cerchi è stata tolta per sempre. Dalla pagina iniziale trovi tutto quello che c\'è oggi sul sito.</p>', '<p><a class="btn btn-viola" href="/">Vai alla pagina iniziale</a></p>'));
        }
        sito_vai($r['a'], $r['codice'] ?: 301);
    }
    if ($percorso === '/wp-sitemap.xml') sito_vai('/sitemap.xml');

    // 3b. Gli indirizzi dei moduli del sito (conferme, download, pagine di cortesia): il modulo risponde e chiude.
    cms_evento('sito_percorso', $percorso, $q);
    // Le pagine di cortesia della newsletter.
    $cortesia = ['titolo' => '', 'descrizione' => '', 'robots' => 'noindex', 'canonical' => '', 'og' => []];
    if ($percorso === NEWSLETTER_GRAZIE) sito_html(200, ['titolo' => 'Conferma la tua email - ' . SITO_NOME] + $cortesia, vista_newsletter_grazie());
    if ($percorso === NEWSLETTER_CONFERMA) {
        $ok = newsletter_conferma((string)($q['t'] ?? ''));
        // 2.0.0: la conferma di un form ha la sua pagina (e il file del form, se ne dà uno), non quella della newsletter.
        $e = $ok ? newsletter_ultima_conferma() : null;
        if ($e && $e['form'] > 0) {
            require_once dirname(__DIR__) . '/includes/form.php';
            if ($f = form_leggi((int)$e['form'])) {
                // 2.16.0: "Dopo il clic di conferma, vai a" (passo Conferma), quando il form non dà un file.
                if (($f['doi_url'] ?? '') !== '' && $f['omaggio'] === '') { header('Cache-Control: no-store'); sito_vai($f['doi_url'], 302); }
                $link = $f['omaggio'] !== '' ? form_omaggio_consegna($f, (int)$e['iscritto'], (string)$e['email']) : '';
                sito_html(200, ['titolo' => 'Email confermata - ' . SITO_NOME] + $cortesia, form_conferma_html($f, $link));
            }
        }
        // 2.61.0 (P6 del controllo del 19 novembre): con un link non valido il titolo della scheda non dice più "Iscrizione confermata".
        sito_html(200, ['titolo' => ($ok ? 'Iscrizione confermata' : 'Link non valido') . ' - ' . SITO_NOME] + $cortesia, vista_newsletter_confermata($ok));
    }
    if ($percorso === NEWSLETTER_ESCI) {
        // 2.11.0: la pagina di disiscrizione con il questionario dei motivi (includes/newsletter-campagne.php). Prima il
        // pulsante (POST, o l'uscita in un clic dei programmi di posta, List-Unsubscribe-Post), poi le domande.
        require_once dirname(__DIR__) . '/includes/newsletter-campagne.php';
        header('Cache-Control: no-store');
        $postEsci = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
        sito_html(200, ['titolo' => 'Uscita dalla newsletter - ' . SITO_NOME] + $cortesia, newsletter_pagina_esci($q, $postEsci ? $_POST : [], $postEsci));
    }
    if ($percorso === NEWSLETTER_PREFERENZE_SITO) {
        // 2.11.0: il centro preferenze, dal link firmato in fondo alle email.
        require_once dirname(__DIR__) . '/includes/newsletter-campagne.php';
        header('Cache-Control: no-store');
        $postPref = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
        // 2.16.0: con un form di Aggiornamento del profilo scelto come centro preferenze (Pagine e consenso), il link porta lì.
        $pfId = (int)get_setting('newsletter_preferenze_form', '0');
        if (!$postPref && $pfId && is_string($q['i'] ?? null) && is_string($q['t'] ?? null)) {
            require_once dirname(__DIR__) . '/includes/form.php';
            $pf = form_leggi($pfId);
            if ($pf && $pf['attivo'] && ($pf['tipo'] ?? '') === 'profilo' && function_exists('fb_contatto_da_link') && fb_contatto_da_link($q['i'], $q['t'])) {
                header('Cache-Control: no-store');
                sito_vai('/modulo/' . $pf['slug'] . '/?i=' . (int)$q['i'] . '&t=' . rawurlencode($q['t']), 302);
            }
        }
        [$codPref, $htmlPref, $vaiPref] = newsletter_pagina_preferenze($q, $postPref ? $_POST : [], $postPref);
        if ($vaiPref !== '') { header('Location: ' . $vaiPref, true, 303); exit; }
        sito_html($codPref, ['titolo' => 'Le tue preferenze - ' . SITO_NOME] + $cortesia, $htmlPref);
    }
    if ($percorso === NEWSLETTER_WEB_SITO) {
        // 2.11.0: la versione web dell'email ("Vedi questa email nel browser"), firmata per campagna e contatto. L'HTML
        // dell'email esce com'è, in una pagina che non esegue niente (CSP sandbox) e che i motori non leggono.
        require_once dirname(__DIR__) . '/includes/newsletter-campagne.php';
        [$codWeb, $htmlWeb] = newsletter_pagina_web($q);
        if ($codWeb !== 200) sito_non_trovato();
        header('Cache-Control: no-store, private');
        header('X-Robots-Tag: noindex, nofollow');
        header("Content-Security-Policy: sandbox allow-popups allow-popups-to-escape-sandbox allow-top-navigation-by-user-activation; default-src 'none'; img-src https: http: data:; style-src 'unsafe-inline'; font-src https: data:");
        header('Content-Type: text/html; charset=UTF-8');
        echo $htmlWeb;
        exit;
    }

    // 2.16.0: la pagina ospitata di un form (/modulo/<slug>/): l'unica pagina del sito che si può mettere in un iframe di un
    // altro sito (frame-ancestors * solo qui). Il form di profilo si apre con il link firmato (?i=&t=).
    if (preg_match('~^/modulo/([a-z0-9-]{1,100})/?$~', $percorso, $mo)) {
        require_once dirname(__DIR__) . '/includes/form.php';
        if (function_exists('fb_form_da_slug') && ($fo = fb_form_da_slug($mo[1]))) { // opcache: form.php appena aggiornato
            $htmlFo = fb_pagina_ospitata($fo, $q);
            fb_intestazioni_ospitata();
            header('Content-Type: text/html; charset=UTF-8');
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') echo $htmlFo;
            exit;
        }
        sito_non_trovato();
    }

    // 2.64.0: la pagina dell'autore (/autore/<nome>/, includes/autori.php), solo per un profilo acceso. Senza la barra finale 301.
    if (preg_match('~^/autore/([a-z0-9-]{1,100})(/?)$~', $percorso, $mau) && is_file(dirname(__DIR__) . '/includes/autori.php')) {
        require_once dirname(__DIR__) . '/includes/autori.php';
        if (function_exists('autori_per_slug') && ($aut = autori_per_slug($mau[1]))) {
            if ($mau[2] === '') sito_vai(autori_url($aut));
            [$corpoA, $nodiA] = autori_pagina($aut);
            $descA = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)$aut['bio'])), 0, 160);
            $urlA = SITO_URL . autori_url($aut);
            $GLOBALS['sito_percorso'] = autori_url($aut); $GLOBALS['sito_genere'] = 'altro';
            $metaA = ['titolo' => seo_titolo((string)$aut['nome'], 'altro'), 'descrizione' => $descA, 'robots' => seo_robots_tipo('autore', 'index'), 'canonical' => $urlA];
            $metaA['og'] = ['og:type' => 'profile'] + sito_og_elenco($metaA, autori_foto_assoluta((string)$aut['foto']));
            sito_html(200, $metaA, $corpoA, sito_jsonld_script(array_merge($nodiA, [sito_jsonld_briciole([['Home', '/'], [(string)$aut['nome'], autori_url($aut)]])])));
        }
    }

    // Pagina di ringraziamento dei form costruiti dal pannello.
    if ($percorso === '/grazie/' && !empty($_GET['f'])) {
        require_once dirname(__DIR__) . '/includes/form.php';
        $f = form_leggi((int)$_GET['f']);
        if ($f) sito_html(200, ['titolo' => 'Ricevuto - ' . SITO_NOME] + $cortesia, form_grazie_html($f, is_string($_GET['o'] ?? null) ? $_GET['o'] : '', is_string($_GET['k'] ?? null) ? $_GET['k'] : ''));
    }

    // File da scaricare (1.2.3): /scarica/<nome>/ manda uploads/scaricabili/<nome>.zip o .pdf; se non c'è, 404 come le altre pagine.
    // 2.3.1: l'indirizzo di una serie (/scarica/plumecms-ultima-aggiornamento/) rimanda con un 302 senza memoria all'indirizzo della
    // versione (/scarica/plumecms-2.3.0-aggiornamento/): prima mandava il file con "public, max-age=3600" e il browser, per un'ora,
    // ridava la versione di prima anche dopo che ne era stata caricata una nuova.
    if (preg_match('~^/scarica/([a-z0-9][a-z0-9._-]{0,120})/?$~', $percorso, $sc) && !isset($_GET['k'])) {
        require_once dirname(__DIR__) . '/includes/scaricabili.php';
        $serieX = scaricabili_leggi($sc[1]);
        if ($serieX && $serieX['nome'] !== $sc[1]) { header('Cache-Control: no-store'); sito_vai('/scarica/' . $serieX['nome'] . '/', 302); }
    }
    if (preg_match('~^/scarica/([a-z0-9][a-z0-9._-]{0,120})/?$~', $percorso, $sc) && ($file = sito_scaricabile($sc[1]))) {
        sito_manda_scaricabile($file);
        exit;
    }
    // 2.0.0: un file riservato si manda solo con il link personale (?k=): valido, scaduto, oppure niente (404 come gli altri).
    if (isset($sc[1]) && isset($_GET['k']) && is_string($_GET['k'])) {
        $r = sito_scaricabile_riservato($sc[1], $_GET['k']);
        if ($r['file'] !== '') { sito_manda_scaricabile($r['file'], $r['iscritto']); exit; }
        if ($r['scaduto']) sito_html(410, ['titolo' => 'Link scaduto - ' . SITO_NOME, 'robots' => 'noindex'] + $cortesia, vista_cortesia('Download',
            'Questo link è scaduto', 'Il link personale per scaricare il file vale ' . scaricabili_giorni() . ' giorni. Per riceverne uno nuovo compila di nuovo il modulo da cui l\'avevi chiesto: arriva subito, senza confermare un\'altra volta.'));
    }

    // 4. File calcolati. robots.txt, sitemap e llms.txt passano dal pannello SEO e AEO (con i predefiniti sono quelli di sempre).
    switch ($percorso) {
        case '/robots.txt': sito_rispondi(200, 'text/plain', seo_robots_txt());
        case '/sitemap.xml': sito_rispondi(200, 'application/xml', seo_sitemap());
        case '/llms.txt': sito_rispondi(200, 'text/plain', seo_llms());
        case '/favicon.ico': sito_favicon();
        // 3.6.0: il foglio pubblico dei colori del sito per altri programmi (includes/tema-colori.php, manuale tecnico 91).
        case '/tema/colori.css':
            require_once dirname(__DIR__) . '/includes/tema-colori.php';
            tema_colori_servi();
        // 3.1.0 (velocità): l'icona per iPhone anche senza <link> (iOS la chiede da sola), includes/velocita-icona.php.
        case '/apple-touch-icon.png': case '/apple-touch-icon-precomposed.png':
            if (!function_exists('vel_icona_servi') && is_file(dirname(__DIR__) . '/includes/velocita.php')) require_once dirname(__DIR__) . '/includes/velocita.php';
            if (function_exists('vel_icona_servi')) vel_icona_servi();
            break;
    }
    // File di verifica dei motori, chiave IndexNow, llms-full.txt, sitemap divise.
    if ($speciale = seo_file_speciale($percorso)) sito_rispondi(200, $speciale[0], $speciale[1]);
    if (str_ends_with($percorso, '/feed/')) {
        $feed = extra_feed($percorso);
        if ($feed !== null) sito_rispondi(200, 'application/rss+xml', $feed);
        sito_non_trovato();
    }

    // 5. La mappa
    $mappa = sito_mappa();
    $v = $mappa[$percorso] ?? null;
    if ($v) {
        // 2.65.0: la versione in testo semplice (Markdown) di una pagina indicizzabile, con ?formato=md (includes/seo-aeo.php).
        // Un contenuto che non si può dare (noindex, solo per i membri, interruttore spento) risponde 404 come un indirizzo sbagliato.
        if (($_GET['formato'] ?? null) === 'md' && in_array($v['genere'], ['home', 'contenuto'], true) && function_exists('seo_aeo_md_ammesso')) {
            $cmd = $v['c'];
            if (!seo_aeo_md_ammesso($cmd) || cms_filtro('contenuto_riservato', null, $cmd) !== null) { $GLOBALS['sito_percorso_404'] = $percorso; sito_non_trovato(); }
            sito_rispondi(200, 'text/markdown', seo_aeo_md_pagina($cmd), ['Link: <' . SITO_URL . $cmd['percorso'] . '>; rel="canonical"', 'X-Robots-Tag: noindex, follow']);
        }
        if (function_exists('seo_aeo_md_ammesso') && in_array($v['genere'], ['home', 'contenuto'], true) && seo_aeo_md_ammesso($v['c'])) $GLOBALS['sito_md_link'] = seo_aeo_md_link($v['c']['percorso']);
        // 2.63.0: da qui escono le pagine che si possono salvare fra le pagine pronte (home, contenuti, blog, archivi, glossario).
        if (function_exists('pp_pagina_della_mappa') && in_array($v['genere'], ['home', 'contenuto', 'blog', 'glossario', 'archivio'], true)) pp_pagina_della_mappa();
        $meta = sito_meta($percorso, $v);
        // 3.1.0 (pacchetto D): una descrizione per ogni pagina, mai vuota (includes/seo310-sito.php); $v per riferimento.
        if (function_exists('seo310_meta')) $meta = seo310_meta($meta, $v, $percorso);
        // Per i popup: blog, glossario e archivi sono "altro"; home, articoli e pagine lo precisano sotto.
        $GLOBALS['sito_percorso'] = $percorso; $GLOBALS['sito_genere'] = 'altro';
        switch ($v['genere']) {
            case 'home':
                $GLOBALS['sito_percorso'] = '/'; $GLOBALS['sito_genere'] = 'home';
                if (function_exists('lingue_prepara_versioni')) lingue_prepara_versioni($v['c']); // 3.16.0: hreflang e selettore
                $nodi = [sito_jsonld_pagina('/', $v['c']['titolo'], (string)cms_impostazione('home_descrizione', ''), sito_jsonld_about())];
                // 2.35.0: anche la home porta i dati per Google in più della sua scheda (fino alla 2.34.0 li perdeva); senza, identica.
                if (function_exists('seo_schema_applica')) $nodi = seo_schema_applica($nodi, $v['c']);
                if (function_exists('media_dati_jsonld')) $nodi = media_dati_jsonld($nodi, $v['c']); // 2.38.0: l'immagine principale con i suoi dati
                if (!empty($v['c']['editor'])) {
                    $c = $v['c'];
                    [$corpo, $testa] = vista_pagina_editor($c);
                    if ($c['editor_disegno'][2]) $nodi[] = sito_jsonld_faq(['faq' => $c['editor_disegno'][2]] + $c);
                    sito_html(200, $meta, $corpo, sito_jsonld_script($nodi) . $testa);
                }
                sito_html(200, $meta, vista_home(), sito_jsonld_script($nodi));
            case 'contenuto':
                $c = $v['c'];
                if (function_exists('lingue_prepara_versioni')) lingue_prepara_versioni($c); // 3.16.0: hreflang e selettore
                // 2.0.0: un addon può chiudere un contenuto prima che esca (per esempio l'Area riservata: "solo per i membri").
                // Chi ascolta l'evento risponde con la sua pagina e chiude (exit), oppure non fa niente e la pagina esce come sempre.
                cms_evento('sito_contenuto', $c, $meta);
                $GLOBALS['sito_percorso'] = $c['percorso']; $GLOBALS['sito_genere'] = $c['tipo'] === 'post' ? 'post' : ($c['tipo'] === 'page' ? 'page' : 'altro');
                if ($c['tipo'] === 'post') {
                    $cat = $c['categorie'][0] ?? null;
                    // 3.16.0: nel sito in più lingue le briciole stanno nella lingua dell'articolo (/en/, /en/blog/, /en/category/x/).
                    $blogArt = function_exists('lingue_blog_qui') ? (lingue_blog_qui() ?: SITO_PAGINA_BLOG) : SITO_PAGINA_BLOG;
                    $prefArt = function_exists('lingue_attive') && lingue_attive() ? lingue_prefisso() : '';
                    $briciole = [[$prefArt !== '' ? lt('Home') : 'Home', $prefArt . '/'], [$prefArt !== '' ? lt('Blog') : 'Blog', $blogArt]];
                    if ($cat) $briciole[] = [sito_categorie()[$cat]['name'] ?? $cat, "$prefArt/category/$cat/"];
                    $briciole[] = [$c['titolo'], $c['percorso']];
                    $testa = '';
                    if (!empty($c['editor'])) {
                        [$corpo, $testa] = vista_articolo_editor($c);
                        $c['faq'] = array_merge($c['faq'], $c['editor_disegno'][2]);
                    } else {
                        $corpo = vista_articolo($c);
                    }
                    // 2.64.0: il riquadro dell'autore, se l'articolo ha un autore con il profilo pubblico acceso.
                    if (function_exists('vista_autore_articolo')) $corpo = vista_autore_articolo($corpo, $c);
                    // 2.65.0: il riquadro del gruppo di argomenti (pillar e approfondimenti), solo per i gruppi accesi in SEO e AEO.
                    if (is_file(dirname(__DIR__) . '/includes/seo-argomenti.php') && get_setting('argomenti_riquadro', '') !== '') {
                        require_once dirname(__DIR__) . '/includes/seo-argomenti.php';
                        if (function_exists('arg_riquadro_nel_corpo')) $corpo = arg_riquadro_nel_corpo($corpo, $c);
                    }
                    // 1.6.0: il riquadro "Aggiungi sempre alla fine", se è acceso.
                    [$corpo, $cssFine] = vista_fine_articolo($corpo);
                    $testa .= $cssFine;
                    $nodi = array_merge(sito_jsonld_articolo($c), [sito_jsonld_briciole($briciole)]);
                    if (function_exists('seo310_jsonld_articolo')) $nodi = seo310_jsonld_articolo($nodi, $c); // 3.1.0: autore con il nome, date con il fuso
                    if (function_exists('seo_schema_applica')) $nodi = seo_schema_applica($nodi, $c); // 2.29.0: Prodotto, How-to, Video scelti nella scheda
                    if (function_exists('media_dati_jsonld')) $nodi = media_dati_jsonld($nodi, $c); // 2.38.0
                    sito_html(200, $meta, $corpo, sito_jsonld_script($nodi) . $testa, $blogArt);
                }
                if ($c['tipo'] === 'glossario') {
                    $nodi = [sito_jsonld_pagina($c['percorso'], $c['titolo'], $c['tldr']), sito_jsonld_termine($c),
                        sito_jsonld_briciole([['Home', '/'], [(string)cms_impostazione('glossario_titolo', 'Glossario'), '/glossario/'], [$c['titolo'], $c['percorso']]])];
                    sito_html(200, $meta, vista_termine($c), sito_jsonld_script($nodi), '/glossario/');
                }
                // Quello che arriva dal pannello vince sui valori di partenza.
                $c['servizio'] += sito_servizi_predefiniti()[$c['percorso']] ?? [];
                // 2.27.0: mainEntity nella pagina di una sede; 2.28.0: Service, mainEntity e briciole nella pagina per zona (includes/zone.php).
                $extraZona = function_exists('sito_jsonld_extra_zona') ? sito_jsonld_extra_zona($c) : [];
                // 2.61.0: dateModified, l'immagine principale e le briciole (anche con le pagine figlie) per ogni pagina.
                $extraPagina = function_exists('sito_jsonld_pagina_extra') ? sito_jsonld_pagina_extra($c) : [];
                $nodi = [sito_jsonld_pagina($c['percorso'], $c['titolo'], $c['seo']['descrizione'], sito_jsonld_extra_sede($c) + $extraZona + $extraPagina)];
                $nodiZona = function_exists('sito_jsonld_zona') ? sito_jsonld_zona($c) : [];
                if ($nodiZona) $nodi = array_merge($nodi, $nodiZona);
                else {
                    if (!empty($c['servizio']['tipo'])) $nodi[] = sito_jsonld_servizio($c);
                    if (function_exists('sito_jsonld_briciole_pagina')) $nodi[] = sito_jsonld_briciole_pagina($c);
                }
                if (function_exists('seo_schema_applica')) $nodi = seo_schema_applica($nodi, $c); // 2.29.0: Prodotto, How-to, Video scelti nella scheda
                if (function_exists('media_dati_jsonld')) $nodi = media_dati_jsonld($nodi, $c); // 2.38.0
                if (!empty($c['editor'])) {
                    [$corpo, $testa] = vista_pagina_editor($c);
                    $faq = array_merge($c['faq'], $c['editor_disegno'][2]);
                    if ($faq) $nodi[] = sito_jsonld_faq(['faq' => $faq] + $c);
                    sito_html(200, $meta, $corpo, sito_jsonld_script($nodi) . $testa, $c['percorso']);
                }
                if ($c['faq']) $nodi[] = sito_jsonld_faq($c);
                sito_html(200, $meta, vista_pagina_generica($c), sito_jsonld_script($nodi), $c['percorso']);
            case 'blog':
                // 3.16.0: la pagina del blog nella lingua della pagina (/en/blog/); con una lingua sola è SITO_PAGINA_BLOG.
                $blogQui = function_exists('lingue_blog_qui') ? (lingue_blog_qui() ?: SITO_PAGINA_BLOG) : SITO_PAGINA_BLOG;
                if (function_exists('lingue_prepara_versioni') && (int)$v['pagina'] === 1) lingue_prepara_versioni($v['c']);
                // 2.39.2: la pagina N del blog ha il suo indirizzo come url e @id (prima quello della prima pagina).
                $nomeBlog = (string)cms_impostazione('blog_nome', 'Blog') . ($v['pagina'] > 1 ? ' - Pagina ' . (int)$v['pagina'] : '');
                // 2.40.0: la pagina del blog fatta con l'editor esce con il suo disegno (fino alla 2.39.2 usciva la vista standard e
                // il disegno non si vedeva). Il primo widget che elenca tutti gli articoli mostra la pagina N con i link page/N/
                // (sito_blog_elenco_prendi); se il disegno non ne ha, sotto esce l'elenco del blog. Il blog classico resta com'era.
                if (array_key_exists('per_widget', $v)) {
                    $c = $v['c'];
                    $GLOBALS['sito_blog_elenco'] = $v;
                    [$corpo, $testa] = vista_pagina_editor($c);
                    unset($GLOBALS['sito_blog_elenco']);
                    if (!$v['per_widget']) $corpo .= function_exists('vista_blog_sotto') ? vista_blog_sotto($v, !str_contains($corpo, '<h1')) : vista_blog($v);
                    if (function_exists('seo310_h1_pagina')) $corpo = seo310_h1_pagina($corpo, (int)$v['pagina'], (int)$v['totale']); // 3.1.0: "Pagina N di M" nell'H1
                    $nodi = function_exists('sito_jsonld_elenco') ? sito_jsonld_elenco($percorso, $nomeBlog, '', $v['articoli'], [['Home', '/'], [(string)cms_impostazione('blog_nome', 'Blog'), $blogQui]]) : [sito_jsonld_pagina($percorso, $nomeBlog, '')];
                    $faq = array_merge($c['faq'], $c['editor_disegno'][2]);
                    if ($faq && $v['pagina'] === 1) $nodi[] = sito_jsonld_faq(['faq' => $faq] + $c);
                    sito_html(200, $meta, $corpo, sito_jsonld_script($nodi) . $testa, $blogQui);
                }
                // 2.61.0: il blog è una CollectionPage con l'elenco degli articoli della pagina (ItemList) e le briciole.
                $nodiBlog = function_exists('sito_jsonld_elenco') ? sito_jsonld_elenco($percorso, $nomeBlog, '', $v['articoli'], [['Home', '/'], [(string)cms_impostazione('blog_nome', 'Blog'), $blogQui]]) : [sito_jsonld_pagina($percorso, $nomeBlog, '')];
                $corpoBlog = vista_blog($v);
                if (function_exists('seo310_h1_pagina')) $corpoBlog = seo310_h1_pagina($corpoBlog, (int)$v['pagina'], (int)$v['totale']); // 3.1.0: anche nelle viste dei temi
                sito_html(200, $meta, $corpoBlog, sito_jsonld_script($nodiBlog), $blogQui);
            case 'glossario':
                sito_html(200, $meta, vista_glossario($v['termini']),
                    sito_jsonld_script([sito_jsonld_pagina('/glossario/', (string)cms_impostazione('glossario_titolo', 'Glossario'), ''), sito_jsonld_glossario($v['termini'])]), '/glossario/');
            case 'archivio':
                $corpoA = vista_archivio($v);
                if (function_exists('seo310_h1_pagina')) $corpoA = seo310_h1_pagina($corpoA, (int)$v['pagina'], (int)$v['totale']); // 3.1.0: "Pagina N di M" nell'H1
                // 2.61.0: categorie e tag come CollectionPage con l'elenco degli articoli (prima nessun dato per Google). Gli archivi
                // per data restano senza (sempre noindex).
                if (in_array($v['tassonomia'], ['category', 'tag'], true) && function_exists('sito_jsonld_elenco')) {
                    $nomeA = (string)$v['nome'] . ($v['pagina'] > 1 ? ' - Pagina ' . (int)$v['pagina'] : '');
                    sito_html(200, $meta, $corpoA, sito_jsonld_script(sito_jsonld_elenco($percorso, $nomeA, (string)$meta['descrizione'], $v['articoli'], [['Home', '/'], [(string)$v['nome'], (string)$v['base']]])));
                }
                sito_html(200, $meta, $corpoA);
            default:
                // Un genere di un modulo (per esempio "test"): il modulo risponde e chiude.
                cms_evento('sito_genere', $v, $meta);
        }
    }

    // 6. Slash finale
    if (!str_ends_with($percorso, '/') && isset($mappa[$percorso . '/'])) sito_vai($percorso . '/' . ($query !== '' ? "?$query" : ''));

    // 7. Paginazione: .../page/1/ di un elenco va alla prima pagina con un 301. 2.39.2: una pagina oltre l'ultima (page/99/ con
    // 4 pagine), page/0/ e i numeri con lo zero davanti rispondono 404 (fino alla 2.39.1 un 301 alla prima pagina: Google lo
    // legge come un doppione, un "soft 404").
    if (preg_match('~^(/.*/)page/1/$~', $percorso, $m) && in_array($mappa[$m[1]]['genere'] ?? '', ['blog', 'archivio', 'glossario'], true)) sito_vai($m[1]);
    // 2.61.0 (P8 del controllo del 19 novembre): il glossario con "glossario_pagine" ripeteva lo stesso elenco su page/2/ ... page/15/;
    // ora quelle pagine vanno al glossario con un 301 (i link vecchi funzionano, nessun doppione).
    if (preg_match('~^/glossario/page/([1-9][0-9]?)/$~', $percorso, $m) && (int)$m[1] <= SITO_PAGINE_GLOSSARIO && isset($mappa['/glossario/'])) sito_vai('/glossario/');

    sito_non_trovato();
} catch (PDOException $e) {
    // Database fermo: una pagina onesta, e i motori di ricerca riprovano più tardi.
    error_log('sito: ' . $e->getMessage());
    sito_rispondi(503, 'text/html', '<!DOCTYPE html><html lang="it"><meta charset="utf-8"><title>Torno subito</title><body style="font-family:system-ui;background:#060a17;color:#e6ebf5;padding:15vh 24px;text-align:center"><h1>Torno subito.</h1><p>Il sito si è fermato un momento. Riprova tra qualche minuto.</p></body></html>', ['Retry-After: 600']);
}
