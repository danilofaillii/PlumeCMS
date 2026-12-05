<?php
/**
 * Le chiamate dell'editor delle pagine. Tutte POST, con il token della sessione, risposta JSON.
 *   disegna      albero → html e css per la tela (con gli attributi per selezionare e trascinare)
 *   salva        albero, pubblica (0/1), nota → bozza oppure versione pubblica; in entrambi i casi una versione (includes/versioni.php)
 *   revisioni    elenco delle versioni del contenuto (bozze e pubblicate, dalla tabella unica delle versioni)
 *   revisione    una versione, da caricare nella tela
 *   confronta    versione, con (precedente | attuale | id) → il confronto leggibile in HTML
 *   nota         versione, testo → una nota scritta a mano (la versione non si pota più)
 *   impostazioni titolo, slug, seo, robots, stato
 *   togli        il contenuto torna al testo della scheda (le revisioni restano)
 *   carica       un'immagine in uploads/pagine/AAAA/MM/ (la cartella delle immagini del CMS)
 *   media        le immagini già caricate
 */
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once dirname(__DIR__) . '/includes/sito-seo.php';
require_once dirname(__DIR__) . '/sito/viste.php';
require_once dirname(__DIR__) . '/includes/moduli.php';
require_once dirname(__DIR__) . '/includes/editor.php';
if (is_file(dirname(__DIR__) . '/includes/modelli.php')) require_once dirname(__DIR__) . '/includes/modelli.php'; // modelli
require_once dirname(__DIR__) . '/includes/editor-temi.php';
require_once dirname(__DIR__) . '/includes/versioni.php'; // versioni
require_once dirname(__DIR__) . '/includes/media.php';
if (is_file(dirname(__DIR__) . '/includes/seo.php')) require_once dirname(__DIR__) . '/includes/seo.php';
if (is_file(dirname(__DIR__) . '/includes/seo-contenuti.php')) require_once dirname(__DIR__) . '/includes/seo-contenuti.php'; // 2.64.0: data di modifica vera, linguetta SEO
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function api_esci(array $dati, int $codice = 200): never {
    http_response_code($codice);
    echo json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok((string)($_POST['_csrf'] ?? ''))) { // sicurezza: token e Origin/Referer
    api_esci(['errore' => 'Sessione scaduta: ricarica la pagina. Le modifiche non salvate restano nella tela finché non chiudi la scheda.'], 403);
}
editor_schema();
$azione = (string)($_POST['azione'] ?? '');
$tipo = editor_tipo_valido($_POST['tipo'] ?? '');
$tab = tbl(editor_tabella($tipo));
$id = (int)($_POST['id'] ?? 0);
$pagina = $id ? editor_pagina($id, $tipo) : null;
if (!in_array($azione, ['carica', 'media', 'markdown', 'carica_video', 'video'], true) && !$pagina) api_esci(['errore' => 'Pagina non trovata.'], 404);
// 2.1: un contenitore di un modulo (una lezione di un corso) lo tocca solo chi ha il suo permesso (di solito l'amministratore).
$contenitore = editor_contenitore($tipo);
if ($contenitore && !editor_contenitore_permesso($tipo)) api_esci(['errore' => 'Questo contenuto lo modifica solo un amministratore.'], 403);
$percorso = $pagina ? editor_percorso_pagina($pagina) : '/';
// 3.0.0 (nucleo): sezioni globali, prova A/B, Scrivi con l'AI (includes/nucleo.php). Stessi controlli di sopra (token, pagina, permessi).
if (str_starts_with($azione, 'nucleo_') && function_exists('nucleo_editor_api')) {
    try { api_esci(nucleo_editor_api($azione, $tipo, $pagina)); }
    catch (NucleoErrore $e) { api_esci(['errore' => $e->getMessage()], $e->getCode() ?: 400); }
}

/**
 * 2.64.0 (proposta 24): l'anteprima del risultato di Google per la linguetta SEO: titolo come lo scrive il sito (formato di Globale
 * SEO), indirizzo in briciole e descrizione. Le misure del taglio (60 e 160 caratteri) sono quelle del controllo.
 */
function editor_seo_anteprima(string $tipo, array $riga, string $percorso): array {
    $titolo = trim((string)($riga['seo_title'] ?? '')) ?: trim((string)($riga['title'] ?? ''));
    if (is_file(dirname(__DIR__) . '/includes/seo-tabella.php')) {
        try { require_once dirname(__DIR__) . '/includes/seo-tabella.php'; if (function_exists('seo_tabella_titolo_effettivo')) $titolo = seo_tabella_titolo_effettivo($tipo, $riga); } catch (Throwable $e) {}
    }
    $desc = trim((string)($riga['seo_description'] ?? '')) ?: trim((string)($riga['meta_description'] ?? ''));
    $host = (string)parse_url(SITO_URL, PHP_URL_HOST);
    $parti = array_values(array_filter(explode('/', trim((string)parse_url(SITO_URL, PHP_URL_PATH) . $percorso, '/'))));
    return ['titolo' => $titolo, 'descrizione' => $desc, 'sito' => $host, 'briciole' => $host . ($parti ? ' > ' . implode(' > ', $parti) : ''), 'url' => SITO_URL . $percorso];
}

/** 2.64.0: cosa manca per pubblicare bene: titolo per Google (da 15 a 70 caratteri), descrizione, immagine. [chiave => frase]. */
function editor_seo_mancano(array $riga, string $html, array $anteprima): array {
    $m = [];
    $nt = mb_strlen($anteprima['titolo']);
    if ($nt < 15) $m['titolo'] = 'il titolo per Google: ' . ($nt === 0 ? 'manca' : 'è troppo corto (' . $nt . ' caratteri, ne servono almeno 15)');
    elseif ($nt > 70) $m['titolo'] = 'il titolo per Google è troppo lungo (' . $nt . ' caratteri: Google lo taglia dopo circa 60)';
    if ($anteprima['descrizione'] === '') $m['descrizione'] = 'la descrizione per Google (le due righe sotto il titolo nei risultati)';
    $img = trim((string)($riga['immagine_url'] ?? '')) ?: trim((string)($riga['featured_image'] ?? ''));
    if ($img === '' && !preg_match('/<img\b/i', $html)) $m['immagine'] = 'un\'immagine (per i social e per i risultati di Google)';
    return $m;
}

function api_albero(): array {
    global $pagina;
    $a = editor_valida(json_decode((string)($_POST['albero'] ?? ''), true));
    if ($a === null) api_esci(['errore' => 'La struttura della pagina non è leggibile.'], 400);
    // sicurezza: il widget HTML e dell'amministratore. Per un redattore ogni blocco html nuovo o cambiato diventa testo pulito.
    if (!editor_puo_codice()) {
        $salvato = $pagina ? (editor_decodifica((string)($pagina['struttura_bozza'] ?: $pagina['struttura'])) ?? null) : null;
        $pubblicato = $pagina && !empty($pagina['struttura']) ? editor_decodifica((string)$pagina['struttura']) : null;
        if ($salvato && $pubblicato && $salvato !== $pubblicato) $salvato['elementi'] = array_merge($salvato['elementi'], $pubblicato['elementi']);
        $a = editor_blinda_codice($a, $salvato);
    }
    // 2.2.0: i controlli 'solo_admin' (a chi arriva la Richiesta di prenotazione) li cambia solo l'amministratore.
    if (!is_admin()) {
        $prima = $pagina ? (editor_decodifica((string)($pagina['struttura_bozza'] ?: $pagina['struttura'])) ?? null) : null;
        $pubbl = $pagina && !empty($pagina['struttura']) ? editor_decodifica((string)$pagina['struttura']) : null;
        if ($prima && $pubbl && $prima !== $pubbl) $prima['elementi'] = array_merge($prima['elementi'], $pubbl['elementi']);
        $a = editor_blinda_solo_admin($a, $prima);
    }
    return $a;
}

switch ($azione) {
    case 'disegna':
        $a = api_albero();
        [$html, $css] = editor_disegna($a, $percorso, true);
        api_esci(['html' => $html, 'css' => $css, 'h1' => editor_ha_h1($a)]);

    case 'salva':
        $a = api_albero();
        $pubblica = !empty($_POST['pubblica']);
        if ($pubblica && !editor_puo_pubblicare()) api_esci(['errore' => 'Solo un amministratore può pubblicare dall\'editor (Editor > Impostazioni dell\'editor). La bozza resta salvata.'], 403); // menu
        // 2.28.0: una pagina per zona con i riquadri [DA SCRIVERE] non si pubblica: il messaggio arriva nella tela, la bozza resta com'era.
        // 2.64.0: la data di modifica vera cambia solo se cambia la sostanza (includes/seo-contenuti.php).
        $seoC = !$contenitore && in_array($tipo, ['articoli', 'pagine'], true) && function_exists('seo_c_prima_del_salvataggio');
        if ($seoC) seo_c_prima_del_salvataggio($tipo, $id);
        try { editor_salva($id, $a, $pubblica, (string)(current_user()['username'] ?? ''), (string)($_POST['nota'] ?? ''), $tipo); }
        catch (RuntimeException $e) { api_esci(['errore' => $e->getMessage()], 409); }
        if ($contenitore) {
            // 2.1: lo stato di un contenitore è la sua struttura pubblicata, già scritta da salva().
        } elseif ($pubblica && $tipo === 'modelli') {
            // modelli: Pubblica nell'editor pubblica anche il modello (la tabella non ha publish_date).
            modelli_stato($id, true);
        } elseif ($pubblica && $pagina['status'] !== 'published') {
            if ($tipo === 'pagine') db()->prepare('UPDATE ' . $tab . " SET status = 'published', publish_at = COALESCE(publish_at, NOW()) WHERE id = ?")->execute([$id]);
            else db()->prepare('UPDATE ' . $tab . " SET status = 'published', publish_date = COALESCE(publish_date, CURDATE()) WHERE id = ?")->execute([$id]);
        }
        if ($seoC) seo_c_dopo_il_salvataggio($tipo, $id);
        api_esci(['ok' => true, 'quando' => date('H:i'), 'pubblicata' => $pubblica, 'h1' => editor_ha_h1($a)]);

    case 'revisioni':
        // versioni: la stessa tabella e lo stesso confronto della pagina Versioni (includes/versioni.php).
        $ambito = editor_ambito($tipo);
        $righe = [];
        foreach (editor_versioni($ambito, $id, 60) as $r) {
            $righe[] = ['id' => (int)$r['id'], 'nota' => $r['nota'], 'autore' => $r['autore'], 'creato' => $r['creato'], 'peso' => (int)$r['dimensione'], 'pubblicata' => (bool)$r['pubblicata'], 'nota_mano' => (bool)$r['nota_mano']];
        }
        api_esci(['revisioni' => $righe, 'url' => 'versioni.php?ambito=' . rawurlencode($ambito) . '&oggetto=' . $id]);

    case 'revisione':
        $v = editor_versione((int)($_POST['revisione'] ?? 0));
        $ambito = editor_ambito($tipo);
        if (!$v || $v['ambito'] !== $ambito || (int)$v['oggetto_id'] !== $id) api_esci(['errore' => 'Versione non trovata.'], 404);
        $a = is_array($v['dati']['albero'] ?? null) ? editor_valida($v['dati']['albero']) : null;
        if (!$a) api_esci(['errore' => 'Questa versione non ha una struttura dell\'editor (è una copia della scheda classica).'], 400);
        api_esci(['albero' => $a]);

    case 'confronta':
        $v = editor_versione((int)($_POST['versione'] ?? 0));
        $ambito = editor_ambito($tipo);
        if (!$v || $v['ambito'] !== $ambito || (int)$v['oggetto_id'] !== $id) api_esci(['errore' => 'Versione non trovata.'], 404);
        $con = (string)($_POST['con'] ?? 'precedente');
        try {
            if ($con === 'attuale') {
                $diff = editor_versioni_confronta($v, ['ambito' => $ambito, 'oggetto_id' => $id, 'dati' => versioni_dati_attuali($ambito, $id) ?? []]);
                $html = versioni_confronto_html($diff, 'Versione ' . $v['id'], 'Adesso');
            } elseif ($con === 'tela') {
                $diff = editor_versioni_confronta($v, ['ambito' => $ambito, 'oggetto_id' => $id, 'dati' => ['albero' => api_albero()]]);
                $html = versioni_confronto_html($diff, 'Versione ' . $v['id'], 'La tela');
            } else {
                $prec = $con === 'precedente' ? versioni_precedente($v) : editor_versione((int)$con);
                if (!$prec) api_esci(['html' => '<p class="vs-uguali">È la prima versione: non c\'è niente di precedente con cui confrontarla.</p>', 'riassunto' => 'prima versione']);
                $diff = editor_versioni_confronta($prec, $v);
                $html = versioni_confronto_html($diff, 'Versione ' . $prec['id'], 'Versione ' . $v['id']);
            }
        } catch (Throwable $e) { api_esci(['errore' => 'Confronto non riuscito: ' . $e->getMessage()], 500); }
        api_esci(['html' => $html, 'riassunto' => $diff['riassunto']]);

    case 'nota':
        $v = editor_versione((int)($_POST['versione'] ?? 0));
        $ambito = editor_ambito($tipo);
        if (!$v || $v['ambito'] !== $ambito || (int)$v['oggetto_id'] !== $id) api_esci(['errore' => 'Versione non trovata.'], 404);
        versioni_nota((int)$v['id'], (string)($_POST['testo'] ?? ''));
        api_esci(['ok' => true]);

    case 'impostazioni':
        // Titolo, indirizzo, stato e dati per Google: la stessa strada della scheda classica (contenuti_salva_rapido).
        if ($contenitore) {
            // 2.1: un contenitore: solo il titolo, se il modulo lo permette.
            if (!is_callable($contenitore['impostazioni'] ?? null)) api_esci(['errore' => 'Il titolo si cambia dalla sua pagina nel pannello.'], 400);
            try { $contenitore['impostazioni']($id, ['titolo' => (string)($_POST['titolo'] ?? '')]); } catch (Throwable $e) { api_esci(['errore' => $e->getMessage()], 400); }
            $nuova = editor_pagina($id, $tipo);
            api_esci(['ok' => true, 'slug' => (string)$nuova['slug'], 'percorso' => editor_percorso_pagina($nuova)]);
        }
        if ($tipo === 'modelli') {
            // modelli: solo il nome e lo stato.
            try { modelli_rinomina($id, (string)($_POST['titolo'] ?? '')); modelli_stato($id, ($_POST['stato'] ?? '') === 'published'); } catch (Throwable $e) { api_esci(['errore' => $e->getMessage()], 400); }
            api_esci(['ok' => true, 'slug' => '', 'percorso' => '/']);
        }
        require_once dirname(__DIR__) . '/includes/contenuti.php';
        $stato = ($_POST['stato'] ?? '') === 'published' ? 'pubblicato' : 'bozza';
        if ($stato === 'bozza' && editor_e_home($pagina)) api_esci(['errore' => 'La home non può andare in bozza: il sito resterebbe senza pagina iniziale.'], 400);
        try {
            $campi = ['title' => (string)($_POST['titolo'] ?? ''), 'stato' => $stato, 'autore' => (string)(current_user()['username'] ?? '')];
            if (isset($_POST['slug'])) $campi['slug'] = (string)$_POST['slug'];
            // modelli: header e footer scelti per questo contenuto (0 predefinito, -1 nessuno).
            if (isset($_POST['header_id'])) $campi['header_id'] = (int)$_POST['header_id'];
            if (isset($_POST['footer_id'])) $campi['footer_id'] = (int)$_POST['footer_id'];
            contenuti_salva_rapido($tipo, $id, $campi);
            db()->prepare('UPDATE ' . $tab . ' SET seo_title = ?, seo_description = ?, robots = ? WHERE id = ?')
                ->execute([mb_substr(trim((string)($_POST['seo_titolo'] ?? '')), 0, 255), mb_substr(trim((string)($_POST['seo_descrizione'] ?? '')), 0, 1000), ($_POST['robots'] ?? '') === 'noindex' ? 'noindex' : '', $id]);
            // 3.1.0 seo: negli articoli anche la colonna vecchia noindex (la legge sito_robots_articolo): prima un articolo rimesso
            // a "Normale" dall'editor restava escluso da Google per il noindex lasciato dalla scheda.
            if ($tipo === 'articoli') {
                try { db()->prepare('UPDATE ' . $tab . ' SET noindex = ? WHERE id = ?')->execute([($_POST['robots'] ?? '') === 'noindex' ? 1 : 0, $id]); } catch (Throwable $e) {}
            }
        } catch (RuntimeException $e) {
            api_esci(['errore' => $e->getMessage()], 400);
        }
        $nuova = editor_pagina($id, $tipo);
        api_esci(['ok' => true, 'slug' => $nuova['slug'], 'percorso' => editor_percorso_pagina($nuova)]);

    case 'temi':
        // I temi delle infografiche salvati dal pannello: salva (nome + valori JSON), rinomina (tema, nome), elimina (tema). Risponde con l'elenco aggiornato.
        try {
            $cosa = (string)($_POST['cosa'] ?? '');
            $temaId = (int)preg_replace('/\D/', '', (string)($_POST['tema'] ?? ''));
            if ($cosa === 'salva') {
                $val = json_decode((string)($_POST['valori'] ?? ''), true);
                $nuovo = 't' . editor_tema_salva((string)($_POST['nome'] ?? ''), is_array($val) ? $val : []);
            } elseif ($cosa === 'rinomina') { editor_tema_rinomina($temaId, (string)($_POST['nome'] ?? '')); $nuovo = 't' . $temaId; }
            elseif ($cosa === 'elimina') { editor_tema_elimina($temaId); $nuovo = 'carta'; }
            else api_esci(['errore' => 'Richiesta sui temi non riconosciuta.'], 400);
        } catch (RuntimeException $e) {
            api_esci(['errore' => $e->getMessage()], 400);
        }
        api_esci(['ok' => true, 'temi' => editor_temi_infografica(), 'opzioni' => editor_temi_opzioni(), 'scelto' => $nuovo]);

    case 'seo':
        // Il controllo SEO del contenuto com'è nella tela (includes/seo.php), come Rank Math.
        if (!function_exists('seo_analisi') || $tipo === 'modelli' || $contenitore) api_esci(['html' => '']);
        $a = api_albero();
        [$h] = editor_disegna($a, $percorso);
        $riga = $pagina + ['contenuto' => $h, 'content_format' => 'html'];
        $riga['title'] = (string)($_POST['titolo'] ?? $pagina['title']);
        $riga['seo_title'] = (string)($_POST['seo_titolo'] ?? $pagina['seo_title']);
        $riga['seo_description'] = (string)($_POST['seo_descrizione'] ?? $pagina['seo_description']);
        if (!empty($_POST['slug'])) $riga['slug'] = (string)$_POST['slug'];
        $riga['tipo_contenuto'] = $tipo; // 2.29.0: i link interni suggeriti escludono il contenuto stesso (includes/seo-link.php)
        // 2.64.0: la linguetta SEO dell'editor manda anche parola chiave, In breve, domande frequenti e intenzione come sono nei campi.
        foreach (['keyword' => 'keyword_target', 'tldr' => 'tldr', 'intenzione' => 'intenzione'] as $k => $col) if (isset($_POST[$k]) && is_string($_POST[$k])) $riga[$col] = $_POST[$k];
        if (isset($_POST['faq_testo']) && is_string($_POST['faq_testo'])) { require_once __DIR__ . '/includes/admin-functions.php'; $riga['faq'] = admin_faq_da_testo($_POST['faq_testo']); }
        $anteprima = editor_seo_anteprima($tipo, $riga, $percorso);
        try { api_esci(['html' => seo_analisi_html(seo_analisi($riga), ['editor' => true, 'inserisci' => true]), 'anteprima' => $anteprima, 'mancano' => editor_seo_mancano($riga, $h, $anteprima)]); } catch (Throwable $e) { api_esci(['html' => '<p class="ed-aiuto">Controllo SEO non disponibile: ' . h($e->getMessage()) . '</p>']); }

    case 'seo_campi':
        // 2.64.0 (proposta 24): i dati per Google dalla linguetta SEO dell'editor. Solo articoli e pagine.
        if ($contenitore || !in_array($tipo, ['articoli', 'pagine'], true)) api_esci(['errore' => 'Questi dati si scrivono solo per articoli e pagine.'], 400);
        require_once __DIR__ . '/includes/admin-functions.php';
        $pulito = fn($v, $n) => mb_substr(sito_senza_4byte(trim(str_replace("\r\n", "\n", (string)$v))), 0, $n);
        $faq = admin_faq_da_testo(is_string($_POST['faq_testo'] ?? null) ? $_POST['faq_testo'] : '');
        $campi = [
            'seo_title' => $pulito($_POST['seo_titolo'] ?? '', 255), 'seo_description' => $pulito($_POST['seo_descrizione'] ?? '', 1000),
            'keyword_target' => $pulito($_POST['keyword'] ?? '', 255), 'tldr' => $pulito($_POST['tldr'] ?? '', 2000),
            'faq' => $faq,
        ];
        $colonne = array_column(db()->query('SHOW COLUMNS FROM ' . $tab)->fetchAll(), 'Field');
        if (function_exists('seo_c_installa')) { seo_c_installa(); if (seo_c_pronto()) $campi['intenzione'] = isset(SEO_C_INTENZIONI[$_POST['intenzione'] ?? '']) ? (string)$_POST['intenzione'] : ''; }
        $campi = array_intersect_key($campi, array_flip($colonne));
        if (function_exists('seo_c_prima_del_salvataggio')) seo_c_prima_del_salvataggio($tipo, $id);
        db()->prepare('UPDATE ' . $tab . ' SET ' . implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($campi))) . ' WHERE id = ?')->execute(array_merge(array_values($campi), [$id]));
        if (function_exists('seo_c_dopo_il_salvataggio')) seo_c_dopo_il_salvataggio($tipo, $id);
        api_esci(['ok' => true, 'seo' => ['titolo' => $campi['seo_title'] ?? '', 'descrizione' => $campi['seo_description'] ?? '']]);

    case 'importante':
        // 2.64.0 (proposta 12): "Segna come aggiornamento importante": sul sito "Aggiornato il" con la data di oggi.
        if ($contenitore || !in_array($tipo, ['articoli', 'pagine'], true) || !function_exists('seo_c_aggiornamento_importante')) api_esci(['errore' => 'Non disponibile per questo contenuto.'], 400);
        seo_c_aggiornamento_importante($tipo, $id);
        api_esci(['ok' => true, 'quando' => date('d/m/Y')]);

    case 'togli':
        if ($contenitore) { // 2.1: il contenitore torna al testo di prima, se il modulo lo sa fare
            if (!is_callable($contenitore['togli'] ?? null)) api_esci(['errore' => 'Non si può tornare indietro per questo contenuto.'], 400);
            $contenitore['togli']($id);
            api_esci(['ok' => true, 'scheda' => (string)$pagina['scheda']]);
        }
        db()->prepare('UPDATE ' . $tab . ' SET struttura = NULL, struttura_bozza = NULL, struttura_aggiornata = NULL WHERE id = ?')->execute([$id]);
        api_esci(['ok' => true]);

    case 'markdown':
        // La scheda Visuale di un articolo scritto in Markdown: lo mostra convertito.
        api_esci(['html' => markdown_to_html((string)($_POST['testo'] ?? ''))]);

    case 'carica':
        $r = media_carica($_FILES['immagine'] ?? null, 'pagine');
        api_esci($r);

    case 'carica_video':
        // 2.17.0: un video per l'Apertura "Video" (MP4 o WebM, controllato dall'inizio del file).
        api_esci(media_carica_video($_FILES['immagine'] ?? null));

    case 'video':
        // 2.17.0: i video caricati, per la finestra Scegli in modo video. A pagine di 60.
        $voci = media_video_elenco((string)($_POST['q'] ?? ''));
        $pagina = max(1, (int)($_POST['pagina'] ?? 1));
        api_esci(['totale' => count($voci), 'pagina' => $pagina, 'pagine' => max(1, (int)ceil(count($voci) / 60)),
            'video' => array_map(fn($m) => ['url' => $m['url'], 'nome' => $m['nome'], 'peso' => (int)$m['peso']], array_slice($voci, ($pagina - 1) * 60, 60))]);

    case 'media':
        // La stessa libreria della voce Media: tutte le cartelle, a pagine di 60.
        $voci = media_filtra((string)($_POST['cartella'] ?? ''), (string)($_POST['q'] ?? ''), !empty($_POST['miniature']));
        $pagina = max(1, (int)($_POST['pagina'] ?? 1));
        $cartelle = media_cartelle();
        $conta = [];
        foreach (media_elenco() as $m) if (!$m['miniatura']) $conta[$m['cartella']] = ($conta[$m['cartella']] ?? 0) + 1;
        api_esci([
            'totale' => count($voci), 'pagina' => $pagina, 'pagine' => max(1, (int)ceil(count($voci) / 60)),
            'cartelle' => array_map(fn($k, $n) => ['chiave' => $k, 'nome' => $n, 'quante' => $conta[$k] ?? 0], array_keys($cartelle), $cartelle),
            // 2.1.0: anche il peso, che la finestra Scegli dai Media del pannello (pannello.js) mostra sotto il nome.
            'immagini' => array_map(fn($m) => ['url' => $m['url'], 'nome' => $m['nome'], 'cartella' => $cartelle[$m['cartella']] ?? $m['cartella'], 'sotto' => $m['sotto'], 'peso' => (int)$m['peso']], array_slice($voci, ($pagina - 1) * 60, 60)),
        ]);
}
api_esci(['errore' => 'Azione sconosciuta.'], 400);
