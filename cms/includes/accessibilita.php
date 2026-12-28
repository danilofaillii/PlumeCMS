<?php
/**
 * 3.16.0: l'accessibilità controllata e dichiarata dal sito (Impostazioni > Accessibilità, manuale tecnico 107).
 *
 * Il controllo legge dal server le pagine pubblicate come escono ai visitatori (le stesse viste del sito: sito/viste.php),
 * header, footer, riquadro di fine articolo e popup accesi, e cerca i problemi che una macchina può trovare: testo
 * alternativo delle immagini, campi senza etichetta, titoli (H1 che manca o doppio, livelli saltati), link e pulsanti senza
 * testo, link ambigui e ripetuti, video senza sottotitoli, riquadri incorporati senza titolo, tabelle senza intestazioni,
 * contrasto dei colori scelti nei widget e nello Stile del sito, lingua della pagina. Ogni problema dice dove sta (pagina e
 * widget), cosa vuol dire, come si sistema, e porta all'editor sul widget giusto (editor.php?...&widget=<id>).
 *
 * Il giro va a pezzi di ACC_SECONDI: un sito con centinaia di pagine non ferma il server. Lo fa da solo una volta a settimana
 * dal giro quotidiano (includes/giro.php), e dal pannello con "Controlla adesso" (la pagina continua i pezzi da sola).
 * I risultati stanno in accessibilita_controlli (ultimi ACC_STORICO) e accessibilita_pagine (solo per gli ultimi tre controlli
 * finiti: servono al confronto "sistemate / da sistemare" del rapporto).
 *
 * La dichiarazione di accessibilità è una pagina vera dell'editor, creata in bozza da rivedere (accessibilita_dichiarazione,
 * l'impostazione con i campi della scheda guidata). Il link nel piede del sito esce solo quando la pagina è pubblicata
 * (acc_dichiarazione_link(), chiamata da includes/attivita-piede.php): un sito senza dichiarazione resta identico al byte.
 *
 * I controlli automatici non coprono tutti i criteri WCAG 2.1 AA: lo dicono la pagina del pannello, il rapporto e la
 * dichiarazione. Niente qui promette la conformità alla legge.
 */

const ACC_SECONDI = 8.0;              // durata di un pezzo del giro dal pannello
const ACC_SECONDI_GIRO = 40.0;        // durata di un pezzo dal giro quotidiano (che non fa aspettare nessuno)
const ACC_OGNI = 7 * 86400;           // il controllo da solo, una volta a settimana
const ACC_STORICO = 52;               // controlli tenuti
const ACC_PAGINE_TENUTE = 3;          // controlli finiti con il dettaglio per pagina
const ACC_PROBLEMI_PAGINA = 60;       // problemi salvati al massimo per pagina
const ACC_CONTRASTO = 4.5;
const ACC_CONTRASTO_GRANDE = 3.0;
const ACC_PERCORSO = 'accessibilita';

/** I problemi che il controllo conosce: codice => [titolo, gravità (s seria, m media, l lieve), cosa vuol dire, come si sistema]. */
const ACC_CODICI = [
    'alt_manca' => ['Immagine senza testo alternativo', 's', 'Chi non vede la foto (un lettore di schermo, o un collegamento lento) non sa cosa mostra: il lettore di schermo legge il nome del file.', 'Apri il widget e scrivi nel campo "Testo alternativo" cosa mostra la foto, in una frase breve. Se la foto è solo decorazione, scegli un widget Immagine e lascia il campo vuoto apposta.'],
    'alt_vuoto' => ['Immagine con il testo alternativo vuoto', 'm', 'Con il testo alternativo vuoto la foto è letta come decorazione e saltata: va bene solo se non dice niente di importante.', 'Se la foto dice qualcosa (un prodotto, una persona, un risultato), scrivi nel widget il "Testo alternativo". Puoi scriverlo una volta sola per tutto il sito in Media, nella scheda della foto.'],
    'alt_file' => ['Testo alternativo uguale al nome del file', 'm', 'Un testo come "IMG_2041" o "foto-negozio-3" non dice cosa c\'è nella foto.', 'Sostituiscilo con una frase che dice cosa mostra la foto.'],
    'campo_etichetta' => ['Campo di un modulo senza etichetta', 's', 'Chi usa un lettore di schermo sente "casella di testo" e non sa cosa scrivere.', 'Dai un\'etichetta al campo: nei form del CMS si scrive nel campo "Etichetta"; in un widget HTML aggiungi un <label> collegato al campo.'],
    'campo_segnaposto' => ['Campo con solo il testo d\'esempio', 'm', 'Il testo d\'esempio dentro il campo sparisce appena si comincia a scrivere, e chi ha fretta non ricorda più cosa chiedeva.', 'Metti un\'etichetta vera sopra il campo e lascia il testo d\'esempio solo come esempio.'],
    'h1_manca' => ['Manca il titolo principale (H1)', 's', 'Il titolo principale dice a chi usa un lettore di schermo (e ai motori di ricerca) di cosa parla la pagina.', 'Aggiungi in cima un widget Titolo con livello H1, oppure un\'Apertura.'],
    'h1_doppio' => ['Più di un titolo principale (H1)', 'm', 'Con due titoli principali non si capisce quale sia quello della pagina.', 'Lascia un solo titolo H1 e porta gli altri a H2 nel campo "Livello" del widget Titolo.'],
    'titoli_salto' => ['Livelli dei titoli saltati', 'm', 'Un titolo H4 subito dopo un H2 fa credere che manchi una parte: chi naviga per titoli si perde.', 'Nel widget scegli il livello che segue quello prima (dopo un H2 viene un H3), oppure lascia il livello su Automatico.'],
    'link_vuoto' => ['Link senza testo', 's', 'Un link fatto solo di un\'icona o di una foto senza testo alternativo viene letto come "link" e basta.', 'Scrivi il testo del link, oppure il testo alternativo della foto dentro il link.'],
    'pulsante_vuoto' => ['Pulsante senza nome', 's', 'Un pulsante con la sola icona viene letto come "pulsante" e basta: non si sa cosa fa.', 'Scrivi il testo del pulsante, o un nome per i lettori di schermo nel campo del widget.'],
    'link_ambiguo' => ['Link che non dice dove porta', 'm', 'Testi come "clicca qui" o "leggi di più", letti da soli, non dicono dove porta il link.', 'Scrivi nel testo del link dove porta: "Leggi le condizioni di vendita" invece di "clicca qui".'],
    'link_ripetuto' => ['Stesso testo per link diversi', 'l', 'Due link con lo stesso testo che portano in posti diversi confondono chi scorre l\'elenco dei link.', 'Cambia il testo di uno dei due perché dica la sua destinazione.'],
    'video_sottotitoli' => ['Video senza sottotitoli', 'm', 'Chi non sente l\'audio non segue il video.', 'Aggiungi al video un file di sottotitoli (.vtt) oppure, sotto il video, il testo di quello che si dice.'],
    'video_esterno' => ['Video incorporato: sottotitoli da controllare', 'l', 'Un video di un servizio esterno ha i sottotitoli solo se li ha chi lo ha caricato: da qui non si vede.', 'Apri il video sul servizio dove sta e controlla che abbia i sottotitoli in italiano.'],
    'iframe_titolo' => ['Riquadro incorporato senza titolo', 'm', 'Una mappa o un video incorporato senza titolo viene letto come "riquadro" e basta.', 'Dai un titolo al riquadro: nel widget HTML aggiungi title="..." all\'iframe, per esempio title="Mappa del negozio".'],
    'tabella_intestazioni' => ['Tabella senza intestazioni', 'm', 'Senza la riga o la colonna di intestazione, chi usa un lettore di schermo sente i numeri senza sapere a cosa si riferiscono.', 'Nella tabella segna la prima riga come intestazione (celle <th>).'],
    'contrasto' => ['Testo poco leggibile (contrasto basso)', 's', 'Il colore del testo è troppo vicino a quello dello sfondo: con il sole sullo schermo, o con una vista debole, non si legge.', 'Scegli un colore più scuro su uno sfondo chiaro, o più chiaro su uno scuro. Ci vuole almeno 4,5 a 1 (3 a 1 per i titoli grandi).'],
    'lingua' => ['Lingua della pagina non dichiarata', 's', 'Senza la lingua il lettore di schermo legge l\'italiano con la pronuncia di un\'altra lingua.', 'Il tema attivo disegna la pagina da sé: nel suo file documento.php il tag <html> deve avere lang="it".'],
    'colori_tema' => ['Colori del sito sotto il contrasto minimo', 's', 'Uno dei colori dei testi del sito non si legge sugli sfondi del sito, nemmeno dopo la correzione automatica.', 'Apri Editor, Stile del sito, Colori, e scegli un colore del testo più lontano da quello dello sfondo.'],
];
const ACC_GRAVITA = ['s' => 'Serio', 'm' => 'Da sistemare', 'l' => 'Da guardare'];
const ACC_PESI = ['s' => 12, 'm' => 5, 'l' => 1];

// ------------------------------------------------------------ Tabelle e stato

function acc_tabelle(): array {
    return [
        'accessibilita_controlli' => 'CREATE TABLE ' . tbl('accessibilita_controlli') . ' (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            quando DATETIME NOT NULL,
            fine DATETIME NULL,
            da VARCHAR(20) NOT NULL DEFAULT \'\',
            stato VARCHAR(12) NOT NULL DEFAULT \'in_corso\',
            voci INT UNSIGNED NOT NULL DEFAULT 0,
            punteggio TINYINT UNSIGNED NOT NULL DEFAULT 0,
            seri INT UNSIGNED NOT NULL DEFAULT 0,
            medi INT UNSIGNED NOT NULL DEFAULT 0,
            lievi INT UNSIGNED NOT NULL DEFAULT 0,
            riassunto MEDIUMTEXT NULL,
            sito MEDIUMTEXT NULL,
            KEY quando (quando)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'accessibilita_pagine' => 'CREATE TABLE ' . tbl('accessibilita_pagine') . ' (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            controllo_id INT UNSIGNED NOT NULL,
            chiave VARCHAR(60) NOT NULL,
            genere VARCHAR(20) NOT NULL DEFAULT \'\',
            titolo VARCHAR(255) NOT NULL DEFAULT \'\',
            percorso VARCHAR(255) NOT NULL DEFAULT \'\',
            modifica VARCHAR(255) NOT NULL DEFAULT \'\',
            punteggio TINYINT UNSIGNED NOT NULL DEFAULT 100,
            problemi MEDIUMTEXT NULL,
            KEY controllo (controllo_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
    ];
}

function acc_installa(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    $impronta = md5(serialize([array_keys(acc_tabelle()), 1, DB_NAME, DB_PREFIX]));
    if (get_setting('accessibilita_impronta', '') === $impronta) return;
    foreach (acc_tabelle() as $nome => $sql) {
        if (!db()->query('SHOW TABLES LIKE ' . db()->quote(DB_PREFIX . $nome))->fetchColumn()) db()->exec($sql);
    }
    save_setting('accessibilita_impronta', $impronta);
}

/** I file che servono per disegnare le pagine come le vedono i visitatori (anche dal cron e dal giro). */
function acc_carica(): void {
    $base = dirname(__DIR__);
    if (is_file(__DIR__ . '/seo-audit.php')) { require_once __DIR__ . '/seo-audit.php'; if (function_exists('seo_audit_carica')) seo_audit_carica(); }
    foreach (['/includes/sito-seo.php', '/sito/viste.php', '/includes/moduli.php', '/includes/editor.php', '/includes/modelli.php', '/includes/popup.php',
        '/includes/media-alt.php', '/includes/seo310-sito.php', '/includes/accessibile-html.php', '/includes/accessibile-colori.php', '/includes/design.php', '/includes/seo-link-salute.php'] as $f) {
        if (is_file($base . $f)) require_once $base . $f;
    }
}

/** Il giro in corso: ['id', 'elenco' => [chiavi], 'i', 'inizio'] o []. */
function acc_giro_stato(): array {
    $s = json_decode((string)get_setting('accessibilita_giro', ''), true);
    return is_array($s) && !empty($s['id']) ? $s : [];
}

function acc_giro_stato_salva(array $s): void {
    save_setting('accessibilita_giro', $s ? json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '');
}

/** Un controllo per id, con riassunto e sito decodificati. */
function acc_controllo(int $id): ?array {
    try {
        acc_installa();
        $st = db()->prepare('SELECT * FROM ' . tbl('accessibilita_controlli') . ' WHERE id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
    } catch (Throwable $e) { return null; }
    if (!$r) return null;
    $r['riassunto'] = json_decode((string)$r['riassunto'], true) ?: [];
    $r['sito'] = json_decode((string)$r['sito'], true) ?: [];
    return $r;
}

/** L'ultimo controllo finito, o null. $prima: quanti saltarne (1 = quello prima dell'ultimo). */
function acc_ultimo(int $prima = 0): ?array {
    try {
        acc_installa();
        $id = db()->query('SELECT id FROM ' . tbl('accessibilita_controlli') . " WHERE stato = 'finito' ORDER BY id DESC LIMIT 1 OFFSET " . max(0, $prima))->fetchColumn();
    } catch (Throwable $e) { return null; }
    return $id ? acc_controllo((int)$id) : null;
}

/** Gli ultimi controlli finiti, dal più recente: [['id','quando','punteggio','seri','medi','lievi','voci']]. */
function acc_storico(int $n = 12): array {
    try {
        acc_installa();
        return db()->query('SELECT id, quando, fine, da, punteggio, seri, medi, lievi, voci FROM ' . tbl('accessibilita_controlli') . " WHERE stato = 'finito' ORDER BY id DESC LIMIT " . max(1, min(ACC_STORICO, $n)))->fetchAll();
    } catch (Throwable $e) { return []; }
}

/** Le voci (pagine, modelli, popup) di un controllo, con i problemi decodificati, dalla peggiore. */
function acc_pagine(int $controllo): array {
    try {
        acc_installa();
        $st = db()->prepare('SELECT * FROM ' . tbl('accessibilita_pagine') . ' WHERE controllo_id = ? ORDER BY punteggio ASC, titolo ASC');
        $st->execute([$controllo]);
        $out = [];
        foreach ($st->fetchAll() as $r) { $r['problemi'] = json_decode((string)$r['problemi'], true) ?: []; $out[] = $r; }
        return $out;
    } catch (Throwable $e) { return []; }
}

/** Si può far partire un controllo dal pannello adesso? Al massimo 6 ogni 10 minuti. Con $segna, conta questo. */
function acc_permesso(bool $segna = false): bool {
    $t = array_values(array_filter((array)json_decode((string)get_setting('accessibilita_volte', '[]'), true), fn($x) => is_int($x) && $x > time() - 600));
    if (count($t) >= 6) return false;
    if ($segna) { $t[] = time(); save_setting('accessibilita_volte', json_encode($t)); }
    return true;
}

/** Il controllo settimanale da solo è acceso? (di partenza sì; Impostazioni > Accessibilità lo spegne) */
function acc_auto(): bool {
    return (string)get_setting('accessibilita_auto', '1') !== '0';
}

// ------------------------------------------------------------ Cosa si controlla

/**
 * Le voci da controllare, in ordine fisso: c:<fonte>:<id> (articoli e pagine pubblicati), m:<id> (header, footer, riquadro di
 * fine articolo pubblicati), p:<id> (popup accesi).
 */
function acc_elenco(): array {
    $out = [];
    if (function_exists('sito_contenuti_elenco')) {
        $c = array_values(array_filter(sito_contenuti_elenco('elenco'), fn($x) => in_array($x['tipo'] ?? '', ['post', 'page'], true) && empty($x['rediretto'])));
        usort($c, fn($a, $b) => strcmp(($a['percorso'] === '/' ? '0' : '1') . $a['fonte'] . str_pad((string)(int)$a['riga']['id'], 10, '0', STR_PAD_LEFT), ($b['percorso'] === '/' ? '0' : '1') . $b['fonte'] . str_pad((string)(int)$b['riga']['id'], 10, '0', STR_PAD_LEFT)));
        foreach ($c as $x) $out[] = 'c:' . $x['fonte'] . ':' . (int)$x['riga']['id'];
    }
    if (function_exists('modelli_tutti')) {
        try {
            foreach (modelli_tutti() as $m) {
                if (!in_array($m['tipo'], ['header', 'footer', 'fine'], true) || $m['status'] !== 'published' || $m['cestino'] || !$m['pubblicata']) continue;
                if ($m['tipo'] === 'fine' && function_exists('modelli_fine_acceso') && !modelli_fine_acceso($m)) continue;
                $out[] = 'm:' . (int)$m['id'];
            }
        } catch (Throwable $e) { error_log('accessibilità, modelli: ' . $e->getMessage()); }
    }
    if (function_exists('popup_tutti')) {
        try { foreach (popup_tutti() as $p) if (!empty($p['attivo'])) $out[] = 'p:' . (int)$p['id']; }
        catch (Throwable $e) { error_log('accessibilità, popup: ' . $e->getMessage()); }
    }
    return $out;
}

/** Gli id dei widget di un albero dell'editor: id => tipo (anche annidati). */
function acc_widget_albero(array $nodi, array &$out = []): array {
    foreach ($nodi as $n) {
        if (!is_array($n)) continue;
        if (isset($n['id'], $n['tipo']) && is_string($n['id']) && !in_array($n['tipo'], ['sezione', 'colonna'], true)) $out[$n['id']] = (string)$n['tipo'];
        if (!empty($n['figli']) && is_array($n['figli'])) acc_widget_albero($n['figli'], $out);
        if (!empty($n['elementi']) && is_array($n['elementi'])) acc_widget_albero($n['elementi'], $out);
    }
    return $out;
}

/**
 * Una voce disegnata: ['html', 'genere' (contenuto, header, footer, fine, popup), 'titolo', 'percorso', 'modifica' (pagina del
 * pannello dove si sistema, senza il widget), 'editor' (true se si apre nell'editor), 'albero' (per il contrasto), 'widget' => id => tipo]
 * o null se non c'è più.
 */
function acc_voce(string $chiave): ?array {
    $p = explode(':', $chiave);
    if ($p[0] === 'c' && count($p) === 3) {
        $c = null;
        foreach (sito_contenuti_elenco('elenco') as $x) if ($x['fonte'] === $p[1] && (int)$x['riga']['id'] === (int)$p[2]) { $c = $x; break; }
        if (!$c) return null;
        $GLOBALS['sito_percorso'] = $c['percorso'];
        $GLOBALS['sito_genere'] = $c['tipo'] === 'post' ? 'post' : 'page';
        $tipoEd = $c['fonte'] === 'articles' ? 'articoli' : 'pagine';
        $albero = null;
        if (!empty($c['editor'])) {
            $albero = editor_decodifica(sito_campo($c['fonte'], 'struttura', (int)$c['riga']['id']));
            [$html] = $c['tipo'] === 'post' ? vista_articolo_editor($c) : vista_pagina_editor($c);
            // Una versione del palinsesto ha un albero suo: i widget li cerca acc_attribuisci anche lì.
            if (!empty($c['editor_disegno']) && isset($GLOBALS['palinsesto_albero_vista']) && is_array($GLOBALS['palinsesto_albero_vista'])) $albero = $GLOBALS['palinsesto_albero_vista'];
        } else {
            $html = $c['tipo'] === 'post' ? vista_articolo($c) : vista_pagina_generica($c);
        }
        return ['html' => $html, 'genere' => $c['tipo'] === 'post' ? 'articolo' : 'pagina', 'titolo' => (string)$c['titolo'], 'percorso' => (string)$c['percorso'],
            'modifica' => !empty($c['editor']) ? 'editor.php?tipo=' . $tipoEd . '&id=' . (int)$c['riga']['id'] : 'contenuto.php?tipo=' . $tipoEd . '&id=' . (int)$c['riga']['id'],
            'editor' => !empty($c['editor']), 'albero' => $albero, 'widget' => $albero ? acc_widget_albero($albero['elementi'] ?? []) : []];
    }
    if ($p[0] === 'm' && count($p) === 2) {
        $m = modelli_leggi((int)$p[1]);
        if (!$m || $m['cestino'] || $m['status'] !== 'published') return null;
        $GLOBALS['sito_percorso'] = '/'; $GLOBALS['sito_genere'] = 'altro';
        [$html] = modelli_disegna($m);
        if ($m['tipo'] === 'header' || $m['tipo'] === 'footer') $html = modelli_cornice($m['tipo'], $html, (int)$m['id']);
        $albero = modelli_albero($m);
        $nomi = ['header' => 'Header', 'footer' => 'Footer', 'fine' => 'Riquadro in fondo agli articoli'];
        return ['html' => $html, 'genere' => $m['tipo'], 'titolo' => ($nomi[$m['tipo']] ?? $m['tipo']) . ' «' . $m['nome'] . '»', 'percorso' => '',
            'modifica' => 'editor.php?tipo=modelli&id=' . (int)$m['id'], 'editor' => true, 'albero' => $albero, 'widget' => acc_widget_albero($albero['elementi'] ?? [])];
    }
    if ($p[0] === 'p' && count($p) === 2) {
        $pp = popup_leggi((int)$p[1]);
        if (!$pp || empty($pp['attivo'])) return null;
        $GLOBALS['sito_percorso'] = '/'; $GLOBALS['sito_genere'] = 'altro';
        $html = popup_html([$pp], '/');
        $html = (string)preg_replace('~<script\b[^>]*>.*?</script>~is', '', $html);
        $ed = $pp['contenuto'] === 'editor' && $pp['modello_id'] > 0;
        $albero = $ed ? modelli_albero(['id' => $pp['modello_id']]) : null;
        return ['html' => $html, 'genere' => 'popup', 'titolo' => 'Popup «' . $pp['nome'] . '»', 'percorso' => '',
            'modifica' => $ed ? 'editor.php?tipo=modelli&id=' . (int)$pp['modello_id'] : 'popup.php?id=' . (int)$pp['id'], 'editor' => $ed,
            'albero' => $albero, 'widget' => $albero ? acc_widget_albero($albero['elementi'] ?? []) : []];
    }
    return null;
}

/** L'HTML come lo riceve il visitatore: alt della libreria dei Media, alt uguali al nome del file, titoli e moduli sistemati. */
function acc_html_finito(string $html): string {
    if (function_exists('seo310_html')) $html = seo310_html($html, 0);
    if (function_exists('media_alt_applica')) $html = media_alt_applica($html);
    if (function_exists('accessibile_html')) $html = accessibile_html($html);
    return $html;
}

// ------------------------------------------------------------ L'analisi dell'HTML

/** Il testo di un nodo, con gli spazi uniti, senza quello nascosto ai lettori di schermo. */
function acc_testo(DOMNode $n): string {
    $t = '';
    foreach ($n->childNodes as $f) {
        if ($f instanceof DOMText) $t .= $f->wholeText;
        elseif ($f instanceof DOMElement) {
            if (strtolower($f->getAttribute('aria-hidden')) === 'true' || in_array(strtolower($f->nodeName), ['script', 'style', 'template'], true)) continue;
            if (strtolower($f->nodeName) === 'img') { $t .= ' ' . $f->getAttribute('alt') . ' '; continue; }
            if (strtolower($f->nodeName) === 'svg') { foreach ($f->getElementsByTagName('title') as $ti) $t .= ' ' . $ti->textContent . ' '; continue; }
            $t .= ' ' . acc_testo($f) . ' ';
        }
    }
    return trim((string)preg_replace('/\s+/u', ' ', $t));
}

/** Il nome accessibile di un link o di un pulsante: testo, aria-label, aria-labelledby, title. */
function acc_nome(DOMElement $e, DOMXPath $x): string {
    $al = trim($e->getAttribute('aria-label'));
    if ($al !== '') return $al;
    if (($lb = trim($e->getAttribute('aria-labelledby'))) !== '') {
        $t = '';
        foreach (preg_split('/\s+/', $lb) as $id) { $n = $x->query('//*[@id=' . acc_xpath_stringa($id) . ']')->item(0); if ($n) $t .= ' ' . acc_testo($n); }
        if (trim($t) !== '') return trim($t);
    }
    $t = acc_testo($e);
    if ($t !== '') return $t;
    return trim($e->getAttribute('title'));
}

function acc_xpath_stringa(string $s): string {
    if (!str_contains($s, "'")) return "'" . $s . "'";
    return 'concat(\'' . str_replace("'", "',\"'\",'", $s) . '\')';
}

/** Nascosto a tutti (dentro aria-hidden, o un antenato con hidden che non è un popup)? */
function acc_nascosto(DOMNode $n): bool {
    for ($p = $n; $p instanceof DOMElement; $p = $p->parentNode) {
        if (strtolower($p->getAttribute('aria-hidden')) === 'true') return true;
        if ($p->hasAttribute('hidden') && !preg_match('~(^|\s)popup(\s|$)~', $p->getAttribute('class'))) return true;
    }
    return false;
}

/** Il widget che contiene il nodo: [id, tipo] o ['', '']. */
function acc_widget_di(DOMNode $n): array {
    for ($p = $n; $p instanceof DOMElement; $p = $p->parentNode) {
        $cl = ' ' . $p->getAttribute('class') . ' ';
        if (str_contains($cl, ' ed-widget ') && preg_match('~\sed-w-([a-z0-9_]+)\s+ed-([a-z0-9]+)\s~', $cl, $m)) return [$m[2], $m[1]];
    }
    return ['', ''];
}

/** Un problema trovato. */
function acc_problema(string $codice, DOMNode|array|null $dove, string $dettaglio = '', array $extra = []): array {
    [$w, $t] = $dove instanceof DOMNode ? acc_widget_di($dove) : (is_array($dove) ? $dove : ['', '']);
    $dettaglio = mb_substr(trim((string)preg_replace('/\s+/u', ' ', $dettaglio)), 0, 140);
    return ['c' => $codice, 'g' => ACC_CODICI[$codice][1] ?? 'l', 'w' => $w, 't' => $t, 'd' => $dettaglio] + $extra;
}

/**
 * L'analisi di un pezzo di HTML già finito. $conTitoli: controlla H1 e livelli (solo pagine e articoli).
 * Ritorna la lista dei problemi (senza i doppioni: stesso codice, stesso widget, stesso dettaglio).
 */
function acc_analizza_html(string $html, bool $conTitoli): array {
    if (!class_exists('DOMDocument') || trim($html) === '') return [];
    $doc = new DOMDocument();
    $prima = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><!DOCTYPE html><html><body>' . $html . '</body></html>', LIBXML_NONET | LIBXML_COMPACT);
    libxml_clear_errors();
    libxml_use_internal_errors($prima);
    $x = new DOMXPath($doc);
    $out = [];
    $ambigue = defined('SL_ANCORE_VUOTE') ? SL_ANCORE_VUOTE : ['clicca qui', 'clicca', 'qui', 'leggi di più', 'scopri di più', 'leggi', 'scopri', 'link', 'altro', 'di più', 'click here', 'read more'];

    // Immagini
    foreach ($doc->getElementsByTagName('img') as $img) {
        if (acc_nascosto($img) || in_array(strtolower($img->getAttribute('role')), ['presentation', 'none'], true)) continue;
        $src = $img->getAttribute('src');
        $nome = basename((string)parse_url($src, PHP_URL_PATH));
        if (!$img->hasAttribute('alt')) { $out[] = acc_problema('alt_manca', $img, $nome); continue; }
        $alt = trim($img->getAttribute('alt'));
        [, $tipo] = acc_widget_di($img);
        if ($alt === '' && in_array($tipo, ['immagine', 'galleria', 'immagine_box', 'carosello_immagini'], true)) $out[] = acc_problema('alt_vuoto', $img, $nome);
        elseif ($alt !== '' && function_exists('seo310_alt_nome_file') && seo310_alt_nome_file($alt, $src)) $out[] = acc_problema('alt_file', $img, $alt);
        elseif ($alt !== '' && preg_match('~\.(jpe?g|png|webp|gif|avif|svg)$~i', $alt)) $out[] = acc_problema('alt_file', $img, $alt);
    }

    // Campi dei moduli
    $etichette = [];
    foreach ($doc->getElementsByTagName('label') as $l) if (($f = $l->getAttribute('for')) !== '') $etichette[$f] = trim(acc_testo($l)) !== '';
    foreach ($x->query('//input|//select|//textarea') as $c) {
        $tipo = strtolower($c->getAttribute('type'));
        if ($c->nodeName === 'input' && in_array($tipo, ['hidden', 'submit', 'button', 'reset', 'image'], true)) continue;
        if (acc_nascosto($c)) continue;
        $ok = trim($c->getAttribute('aria-label')) !== '' || trim($c->getAttribute('aria-labelledby')) !== '' || trim($c->getAttribute('title')) !== ''
            || (($id = $c->getAttribute('id')) !== '' && !empty($etichette[$id]));
        for ($p = $c->parentNode; !$ok && $p instanceof DOMElement; $p = $p->parentNode) if (strtolower($p->nodeName) === 'label' && trim(acc_testo($p)) !== '') $ok = true;
        if ($ok) continue;
        $nome = $c->getAttribute('name') !== '' ? 'campo «' . $c->getAttribute('name') . '»' : $c->nodeName;
        $out[] = acc_problema(trim($c->getAttribute('placeholder')) !== '' ? 'campo_segnaposto' : 'campo_etichetta', $c, $nome);
    }

    // Link
    $testiLink = [];
    foreach ($doc->getElementsByTagName('a') as $a) {
        if (!$a->hasAttribute('href') || acc_nascosto($a)) continue;
        $nome = acc_nome($a, $x);
        $href = trim($a->getAttribute('href'));
        if ($nome === '') { $out[] = acc_problema('link_vuoto', $a, $href); continue; }
        $n = mb_strtolower(trim($nome, " \t.:!?»«\"'"));
        if (in_array($n, $ambigue, true)) { $out[] = acc_problema('link_ambiguo', $a, $nome); continue; }
        if ($href === '' || $href[0] === '#') continue;
        $testiLink[$n][rtrim(strtolower($href), '/')][] = $a;
    }
    foreach ($testiLink as $n => $per) {
        if (count($per) < 2 || mb_strlen($n) < 2) continue;
        $primo = reset($per)[0];
        $out[] = acc_problema('link_ripetuto', $primo, acc_nome($primo, $x) . ' (' . count($per) . ' destinazioni)');
    }

    // Pulsanti
    foreach ($x->query('//button|//*[@role="button"]|//input[@type="button" or @type="image"]') as $b) {
        if (acc_nascosto($b)) continue;
        $nome = $b->nodeName === 'input' ? trim($b->getAttribute($b->getAttribute('type') === 'image' ? 'alt' : 'value')) : acc_nome($b, $x);
        if ($nome === '' && $b->nodeName === 'input') $nome = trim($b->getAttribute('aria-label') . $b->getAttribute('title'));
        if ($nome === '') $out[] = acc_problema('pulsante_vuoto', $b, $b->getAttribute('class'));
    }

    // Video e riquadri incorporati
    foreach ($doc->getElementsByTagName('video') as $v) {
        if (acc_nascosto($v)) continue;
        $ha = false;
        foreach ($v->getElementsByTagName('track') as $t) if (in_array(strtolower($t->getAttribute('kind')), ['captions', 'subtitles'], true)) $ha = true;
        if (!$ha && !$v->hasAttribute('muted')) $out[] = acc_problema('video_sottotitoli', $v, basename((string)parse_url($v->getAttribute('src') ?: ($v->getElementsByTagName('source')->item(0)?->getAttribute('src') ?? ''), PHP_URL_PATH)));
    }
    foreach ($doc->getElementsByTagName('iframe') as $f) {
        if (acc_nascosto($f)) continue;
        $src = $f->getAttribute('src') ?: $f->getAttribute('data-src');
        if (trim($f->getAttribute('title')) === '' && trim($f->getAttribute('aria-label')) === '') $out[] = acc_problema('iframe_titolo', $f, (string)parse_url($src, PHP_URL_HOST));
        if (preg_match('~(youtube|youtu\.be|vimeo|dailymotion)~i', $src)) $out[] = acc_problema('video_esterno', $f, (string)parse_url($src, PHP_URL_HOST));
    }
    // I video esterni messi con l'anteprima (si caricano al clic): il segno data-video o un link al servizio dentro un widget video.
    foreach ($x->query('//*[@data-video-id or @data-yt or @data-vimeo]') as $f) if (!acc_nascosto($f)) $out[] = acc_problema('video_esterno', $f, 'video');

    // Tabelle
    foreach ($doc->getElementsByTagName('table') as $t) {
        if (acc_nascosto($t) || in_array(strtolower($t->getAttribute('role')), ['presentation', 'none'], true)) continue;
        if ($t->getElementsByTagName('tr')->length < 2) continue;
        if ($t->getElementsByTagName('th')->length === 0) $out[] = acc_problema('tabella_intestazioni', $t, mb_substr(acc_testo($t), 0, 60));
    }

    // Titoli: H1 e livelli, con il livello che il visitatore riceve (aria-level vince sul tag)
    if ($conTitoli) {
        $h1 = 0; $ultimo = 0;
        foreach ($x->query('//h1|//h2|//h3|//h4|//h5|//h6|//*[@role="heading"]') as $h) {
            if (acc_nascosto($h) || acc_testo($h) === '') continue;
            $liv = (int)($h->getAttribute('aria-level') ?: (preg_match('/^h([1-6])$/i', $h->nodeName, $m) ? $m[1] : 2));
            if ($liv === 1) $h1++;
            if ($ultimo > 0 && $liv > $ultimo + 1) $out[] = acc_problema('titoli_salto', $h, 'H' . $liv . ' dopo H' . $ultimo . ': «' . mb_substr(acc_testo($h), 0, 60) . '»');
            $ultimo = $liv;
        }
        if ($h1 === 0) $out[] = acc_problema('h1_manca', null);
        elseif ($h1 > 1) $out[] = acc_problema('h1_doppio', null, $h1 . ' titoli H1');
    }

    // Senza doppioni
    $visti = []; $unici = [];
    foreach ($out as $p) { $k = $p['c'] . '|' . $p['w'] . '|' . $p['d']; if (isset($visti[$k])) continue; $visti[$k] = true; $unici[] = $p; }
    return $unici;
}

// ------------------------------------------------------------ Il contrasto dei colori scelti nell'editor

/** I colori dello Stile del sito per risolvere globale:<id>: id => [r,g,b]. */
function acc_colori_globali(): array {
    static $c = null;
    if ($c !== null) return $c;
    $c = [];
    if (!function_exists('design_valori') || !function_exists('accessibile_rgb')) return $c;
    try {
        $v = design_valori();
        foreach ((array)($v['colori']['sistema'] ?? []) as $id => $val) if (($r = accessibile_rgb((string)$val))) $c[(string)$id] = $r;
        foreach ((array)($v['colori']['personalizzati'] ?? []) as $x) if (($r = accessibile_rgb((string)($x['valore'] ?? '')))) $c[(string)($x['id'] ?? '')] = $r;
        // Le correzioni automatiche del contrasto valgono sul sito: i testi globali corretti si misurano corretti.
        if (function_exists('accessibile_colori_corretti')) foreach (accessibile_colori_corretti($v) as $id => $x) if (($r = accessibile_rgb($x['a']))) $c[$id] = $r;
    } catch (Throwable $e) { error_log('accessibilità, colori: ' . $e->getMessage()); }
    return $c;
}

/** Un colore salvato in un widget in [r,g,b,alfa], o null se non si sa (variabili dei temi, vuoto). */
function acc_colore($c): ?array {
    $c = trim((string)$c);
    if ($c === '' || $c === 'transparent') return null;
    if (preg_match('/^globale:([a-z0-9-]+)$/', $c, $m)) { $g = acc_colori_globali()[$m[1]] ?? null; return $g ? [$g[0], $g[1], $g[2], 1.0] : null; }
    if (function_exists('accessibile_rgb') && ($r = accessibile_rgb($c))) return [$r[0], $r[1], $r[2], 1.0];
    if (preg_match('/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*(?:,\s*([\d.]+)\s*)?\)$/i', $c, $m)) return [(int)$m[1], (int)$m[2], (int)$m[3], isset($m[4]) ? max(0.0, min(1.0, (float)$m[4])) : 1.0];
    return null;
}

/** 3.16.4: un colore di sfondo scritto in un widget: [r,g,b] se pieno, false se non si sa leggere o è trasparente a metà, null se vuoto. */
function acc_fondo_valore($c): array|false|null {
    if (!is_string($c) && !is_numeric($c)) return null;
    $t = trim((string)$c);
    if ($t === '' || $t === 'transparent') return null;
    $x = acc_colore($t);
    if (!$x || $x[3] < 1) return false;
    return [$x[0], $x[1], $x[2]];
}

/** 3.16.4: il valore di un controllo "sfondo" (classico o sfumatura): [r,g,b], false (sfumatura, foto, colore sconosciuto) o null (nessuno). */
function acc_fondo_sfondo($s): array|false|null {
    if (!is_array($s)) return null;
    $tipo = (string)($s['tipo'] ?? '');
    if ($tipo === 'sfumatura') return false;
    if ($tipo !== 'classico') return null;
    if (trim((string)($s['immagine'] ?? '')) !== '') return false;
    return acc_fondo_valore($s['colore'] ?? '');
}

/** Il valore normale di un controllo con gli stati (normale e hover). */
function acc_normale($v) {
    return is_array($v) && (array_key_exists('normale', $v) || array_key_exists('hover', $v)) ? ($v['normale'] ?? null) : $v;
}

/** Lo sfondo pieno scelto per un elemento (sezione, colonna, widget): [r,g,b] o null (nessuno), false (una foto: non si sa). */
function acc_sfondo_elemento(string $tipo, array $v, ?array $sotto): array|false|null {
    $colore = null;
    if ($tipo === 'sezione') {
        if (($v['sfondo'] ?? '') === 'immagine' && ($v['immagine_sfondo'] ?? '') !== '') return false;
        if (($v['sfondo'] ?? '') === 'gradiente') return false;
        if (($v['sfondo'] ?? '') === 'colore') $colore = acc_colore($v['colore_sfondo'] ?? '');
        if (($v['sfondo'] ?? '') === 'avanzato') { $g = acc_normale($v['sfondo_g'] ?? null); if (is_array($g)) $v['sfondo_av'] = $g; }
    }
    $av = acc_normale($v['sfondo_av'] ?? null);
    if (is_array($av)) {
        if (($av['tipo'] ?? '') === 'classico') {
            if (($av['immagine'] ?? '') !== '') return false;
            $colore = acc_colore($av['colore'] ?? '') ?? $colore;
        } elseif (($av['tipo'] ?? '') === 'sfumatura') return false;
    }
    if (!$colore) return null;
    if ($colore[3] < 1 && $sotto) return function_exists('accessibile_mescola') ? array_map(fn($x) => (int)round($x), accessibile_mescola($sotto, [$colore[0], $colore[1], $colore[2]], $colore[3])) : [$colore[0], $colore[1], $colore[2]];
    return [$colore[0], $colore[1], $colore[2]];
}

/**
 * Il contrasto dei colori del testo scelti nei widget sullo sfondo sotto di loro (widget, colonna, sezione, sito). Si misurano
 * solo i colori scritti (esadecimali, rgba, i colori dello Stile del sito); sopra una foto o una sfumatura non si misura.
 * Ritorna i problemi.
 */
function acc_contrasto_albero(?array $albero): array {
    if (!$albero || !function_exists('accessibile_contrasto') || !function_exists('editor_definizioni')) return [];
    $sito = acc_colori_globali()['sfondo'] ?? null;
    $def = editor_definizioni();
    $out = [];
    $giro = function (array $nodi, $sotto) use (&$giro, &$out, $def) {
        foreach ($nodi as $n) {
            if (!is_array($n) || !isset($n['tipo'])) continue;
            $tipo = (string)$n['tipo'];
            $v = function_exists('editor_valori') ? editor_valori($tipo, (array)($n['impostazioni'] ?? [])) : (array)($n['impostazioni'] ?? []);
            $mio = acc_sfondo_elemento($tipo, $v, is_array($sotto) ? $sotto : null);
            $fondo = $mio === null ? $sotto : $mio;
            if (is_array($fondo)) {
                // Uno sfondo scelto dentro il widget per una sua parte vale per i testi della stessa parte.
                // 3.16.4: anche i controlli "sfondo" (classico o sfumatura, come quello dell'Invito). Una sfumatura, una foto o un
                // colore che non si sa leggere (una variabile) valgono false: i testi sopra non si misurano. Prima si misuravano
                // sullo sfondo della pagina e il testo bianco dell'Invito usciva "1 a 1 (#ffffff su #ffffff)".
                $fondiParte = [];
                foreach ($def[$tipo]['controlli'] ?? [] as $ctl) {
                    $tc = (string)($ctl['tipo'] ?? '');
                    if ($tc === 'colore' && in_array($ctl['proprieta'] ?? '', ['background', 'background-color'], true)) $f = acc_fondo_valore(acc_normale($v[$ctl['nome']] ?? ''));
                    elseif ($tc === 'sfondo') $f = acc_fondo_sfondo(acc_normale($v[$ctl['nome']] ?? null));
                    else continue;
                    if ($f !== null) $fondiParte[(string)($ctl['selettore'] ?? '')] = $f;
                }
                foreach ($def[$tipo]['controlli'] ?? [] as $ctl) {
                    if (($ctl['tipo'] ?? '') !== 'colore' || ($ctl['proprieta'] ?? '') !== 'color') continue;
                    $c = acc_colore(acc_normale($v[$ctl['nome']] ?? ''));
                    if (!$c) continue;
                    $sel = (string)($ctl['selettore'] ?? '');
                    // Lo sfondo della parte: lo stesso selettore o il più lungo che lo contiene (" .ed-cta" per " .ed-cta-titolo").
                    $base = $fondo; $lung = -1;
                    foreach ($fondiParte as $fs => $fv) { $fs = (string)$fs; if (($fs === '' || $sel === $fs || str_starts_with($sel, $fs)) && strlen($fs) > $lung) { $base = $fv; $lung = strlen($fs); } }
                    if ($base === false) continue;
                    $rgb = $c[3] < 1 ? array_map(fn($x) => (int)round($x), accessibile_mescola($base, [$c[0], $c[1], $c[2]], $c[3])) : [$c[0], $c[1], $c[2]];
                    $r = accessibile_contrasto($rgb, $base);
                    $grande = in_array($tipo, ['titolo', 'hero'], true) || str_contains($sel, 'titolo') || str_contains($sel, ' h1') || str_contains($sel, ' h2');
                    if ($r + 0.005 < ($grande ? ACC_CONTRASTO_GRANDE : ACC_CONTRASTO)) {
                        $out[] = acc_problema('contrasto', [(string)$n['id'], $tipo], ($ctl['etichetta'] ?? $ctl['nome']) . ': ' . str_replace('.', ',', (string)round($r, 2)) . ' a 1 (' . (function_exists('accessibile_esa') ? accessibile_esa($rgb) . ' su ' . accessibile_esa($base) : '') . ')', ['r' => round($r, 2)]);
                    }
                }
            }
            if (!empty($n['figli']) && is_array($n['figli'])) $giro($n['figli'], $mio === false ? false : $fondo);
        }
    };
    $giro($albero['elementi'] ?? [], $sito);
    return $out;
}

// ------------------------------------------------------------ I controlli del sito intero

/** La lingua della pagina e i colori del tema: valgono per tutte le pagine. Ritorna i problemi (con 'info' per quelli sistemati da soli). */
function acc_controlli_sito(): array {
    $out = [];
    // La lingua: la pagina del CMS la scrive sempre (lang="it"); un tema che disegna il documento da sé deve scriverla anche lui.
    if (function_exists('temi_attivo') && function_exists('temi_dir')) {
        try {
            $t = temi_attivo();
            $f = $t !== '' ? rtrim(temi_dir(), '/') . '/' . $t . '/viste/documento.php' : '';
            if ($f !== '' && is_file($f)) {
                $s = (string)@file_get_contents($f);
                if (preg_match('~<html\b(?![^>]*\blang\s*=)~i', $s)) $out[] = acc_problema('lingua', null, 'tema «' . $t . '»');
            }
        } catch (Throwable $e) { error_log('accessibilità, lingua: ' . $e->getMessage()); }
    }
    // I colori dei testi dello Stile del sito: il correttore automatico li porta a 4,5 a 1 sul sito; qui si dice quali ha corretto.
    if (function_exists('design_valori') && function_exists('accessibile_colori_corretti')) {
        try {
            foreach (accessibile_colori_corretti(design_valori()) as $id => $x) {
                if ($x['dopo'] < ACC_CONTRASTO) $out[] = acc_problema('colori_tema', null, $x['nome'] . ': ' . str_replace('.', ',', (string)$x['dopo']) . ' a 1');
                else $out[] = ['c' => 'colori_tema', 'g' => 'info', 'w' => '', 't' => '', 'd' => $x['nome'] . ' corretto da solo sul sito: da ' . $x['da'] . ' a ' . $x['a'] . ' (' . str_replace('.', ',', (string)$x['prima']) . ' a 1 prima)'];
            }
        } catch (Throwable $e) { error_log('accessibilità, colori del tema: ' . $e->getMessage()); }
    }
    return $out;
}

// ------------------------------------------------------------ Il giro

/** Il punteggio di una voce: 100 meno i pesi dei problemi (al massimo tre per tipo contano). */
function acc_punteggio(array $problemi): int {
    $per = [];
    foreach ($problemi as $p) { if (!isset(ACC_PESI[$p['g']])) continue; $per[$p['c']] = min(3, ($per[$p['c']] ?? 0) + 1); }
    $meno = 0;
    foreach ($per as $c => $n) $meno += $n * ACC_PESI[ACC_CODICI[$c][1] ?? 'l'];
    return max(0, 100 - $meno);
}

/** Il link per sistemare un problema: l'editor sul widget, o la pagina del pannello. */
function acc_link_problema(array $voce, array $p): string {
    $m = (string)($voce['modifica'] ?? '');
    if ($m === '') return '';
    if (str_starts_with($m, 'editor.php') && ($p['w'] ?? '') !== '' && preg_match('/^[a-z0-9]{1,20}$/', (string)$p['w'])) return $m . '&widget=' . $p['w'];
    return $m;
}

/** Comincia un controllo nuovo (se ce n'è uno a metà, lo lascia e ricomincia). Ritorna l'id. */
function acc_giro_avvia(string $da): int {
    acc_installa();
    acc_carica();
    $vecchio = acc_giro_stato();
    if ($vecchio) {
        try { db()->prepare('DELETE FROM ' . tbl('accessibilita_controlli') . " WHERE id = ? AND stato = 'in_corso'")->execute([(int)$vecchio['id']]); db()->prepare('DELETE FROM ' . tbl('accessibilita_pagine') . ' WHERE controllo_id = ?')->execute([(int)$vecchio['id']]); } catch (Throwable $e) {}
    }
    db()->prepare('INSERT INTO ' . tbl('accessibilita_controlli') . " (quando, da, stato) VALUES (?, ?, 'in_corso')")->execute([date('Y-m-d H:i:s'), mb_substr($da, 0, 20)]);
    $id = (int)db()->lastInsertId();
    acc_giro_stato_salva(['id' => $id, 'elenco' => acc_elenco(), 'i' => 0, 'inizio' => time()]);
    return $id;
}

/**
 * Un pezzo del giro: controlla le voci fino a $secondi (o $max voci); alla fine dell'elenco chiude il controllo.
 * Ritorna ['id', 'fatte', 'totale', 'finito' => bool] o null se nessun giro è in corso. Un altro pezzo già al lavoro (un'altra
 * richiesta, il cron) fa tornare subito, senza lavorare due volte sulle stesse voci.
 */
function acc_giro_passo(float $secondi = ACC_SECONDI, int $max = 0): ?array {
    $s = acc_giro_stato();
    if (!$s) return null;
    $nome = 'plume_acc_' . md5(DB_NAME . '|' . DB_PREFIX);
    try { $ok = (int)db()->query('SELECT GET_LOCK(' . db()->quote($nome) . ', 0)')->fetchColumn() === 1; } catch (Throwable $e) { $ok = true; }
    if (!$ok) return ['id' => (int)$s['id'], 'fatte' => (int)$s['i'], 'totale' => count($s['elenco']), 'finito' => false, 'occupato' => true];
    try {
        acc_installa();
        acc_carica();
        $s = acc_giro_stato() ?: $s; // riletto dopo il blocco: un altro pezzo può averlo fatto avanzare
        $fine = microtime(true) + max(0.5, $secondi);
        $fatte = 0;
        $n = count($s['elenco']);
        $ins = db()->prepare('INSERT INTO ' . tbl('accessibilita_pagine') . ' (controllo_id, chiave, genere, titolo, percorso, modifica, punteggio, problemi) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        while ((int)$s['i'] < $n) {
            $chiave = (string)$s['elenco'][(int)$s['i']];
            $s['i'] = (int)$s['i'] + 1;
            try {
                $voce = acc_voce($chiave);
                if ($voce) {
                    $html = acc_html_finito((string)$voce['html']);
                    $prob = acc_analizza_html($html, in_array($voce['genere'], ['pagina', 'articolo'], true));
                    $prob = array_merge($prob, acc_contrasto_albero($voce['albero']));
                    foreach ($prob as &$p) {
                        if ($p['w'] !== '' && !isset($voce['widget'][$p['w']]) && $voce['widget']) $p['fuori'] = 1; // un widget di una sezione globale
                        $p['l'] = acc_link_problema($voce, $p + ['w' => !empty($p['fuori']) ? '' : $p['w']]);
                        if ($p['t'] === '' && $p['w'] !== '' && isset($voce['widget'][$p['w']])) $p['t'] = $voce['widget'][$p['w']];
                    }
                    unset($p);
                    $ins->execute([(int)$s['id'], mb_substr($chiave, 0, 60), $voce['genere'], mb_substr($voce['titolo'], 0, 255), mb_substr($voce['percorso'], 0, 255),
                        mb_substr($voce['modifica'], 0, 255), acc_punteggio($prob), json_encode(array_slice($prob, 0, ACC_PROBLEMI_PAGINA), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
                }
            } catch (Throwable $e) { error_log('accessibilità, ' . $chiave . ': ' . $e->getMessage()); }
            $fatte++;
            if (($max > 0 && $fatte >= $max) || microtime(true) > $fine) break;
        }
        if ((int)$s['i'] >= $n) { acc_giro_chiudi((int)$s['id']); acc_giro_stato_salva([]); return ['id' => (int)$s['id'], 'fatte' => $n, 'totale' => $n, 'finito' => true]; }
        acc_giro_stato_salva($s);
        return ['id' => (int)$s['id'], 'fatte' => (int)$s['i'], 'totale' => $n, 'finito' => false];
    } finally {
        try { db()->query('SELECT RELEASE_LOCK(' . db()->quote($nome) . ')'); } catch (Throwable $e) {}
    }
}

/** Chiude un controllo: totali, riassunto per tipo di problema, controlli del sito, pulizia del vecchio. */
function acc_giro_chiudi(int $id): void {
    $voci = acc_pagine($id);
    $sito = acc_controlli_sito();
    $tot = ['s' => 0, 'm' => 0, 'l' => 0];
    $riass = [];
    $punti = [];
    foreach ($voci as $v) {
        $punti[] = (int)$v['punteggio'];
        foreach ($v['problemi'] as $p) { if (!isset($tot[$p['g']])) continue; $tot[$p['g']]++; $riass[$p['c']] = ($riass[$p['c']] ?? 0) + 1; }
    }
    foreach ($sito as $p) { if (!isset($tot[$p['g']])) continue; $tot[$p['g']]++; $riass[$p['c']] = ($riass[$p['c']] ?? 0) + 1; }
    $punteggio = $punti ? (int)round(array_sum($punti) / count($punti)) : 100;
    $punteggio = max(0, $punteggio - 10 * count(array_filter($sito, fn($p) => $p['g'] === 's')));
    db()->prepare('UPDATE ' . tbl('accessibilita_controlli') . " SET stato = 'finito', fine = ?, voci = ?, punteggio = ?, seri = ?, medi = ?, lievi = ?, riassunto = ?, sito = ? WHERE id = ?")
        ->execute([date('Y-m-d H:i:s'), count($voci), $punteggio, $tot['s'], $tot['m'], $tot['l'], json_encode($riass), json_encode($sito, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $id]);
    try {
        // Lo storico: gli ultimi ACC_STORICO controlli; il dettaglio per pagina solo degli ultimi ACC_PAGINE_TENUTE finiti.
        $tieni = db()->query('SELECT id FROM ' . tbl('accessibilita_controlli') . ' ORDER BY id DESC LIMIT ' . ACC_STORICO)->fetchAll(PDO::FETCH_COLUMN);
        if ($tieni) db()->exec('DELETE FROM ' . tbl('accessibilita_controlli') . ' WHERE id < ' . (int)min($tieni));
        $conPagine = db()->query('SELECT id FROM ' . tbl('accessibilita_controlli') . " WHERE stato = 'finito' ORDER BY id DESC LIMIT " . ACC_PAGINE_TENUTE)->fetchAll(PDO::FETCH_COLUMN);
        if ($conPagine) db()->exec('DELETE FROM ' . tbl('accessibilita_pagine') . ' WHERE controllo_id < ' . (int)min($conPagine) . ' AND controllo_id NOT IN (SELECT id FROM ' . tbl('accessibilita_controlli') . " WHERE stato = 'in_corso')");
    } catch (Throwable $e) { error_log('accessibilità, pulizia: ' . $e->getMessage()); }
}

/**
 * Dal giro quotidiano (includes/giro.php): un pezzo del controllo a metà, oppure, una volta a settimana, un controllo nuovo.
 * Ritorna la riga per il registro ('' se non ha fatto niente).
 */
function acc_giro_quotidiano(bool $completo): string {
    acc_installa();
    if (acc_giro_stato()) { $r = acc_giro_passo(ACC_SECONDI_GIRO); return $r ? 'accessibilità, ' . $r['fatte'] . ' di ' . $r['totale'] . ($r['finito'] ? ': controllo finito' : '') : ''; }
    if (!$completo || !acc_auto()) return '';
    $u = acc_ultimo();
    if ($u && strtotime((string)$u['quando']) > time() - ACC_OGNI + 3600) return '';
    acc_giro_avvia('settimana');
    $r = acc_giro_passo(ACC_SECONDI_GIRO);
    return $r ? 'accessibilità, controllo della settimana: ' . $r['fatte'] . ' di ' . $r['totale'] . ($r['finito'] ? ', finito' : '') : '';
}

/**
 * Il confronto fra l'ultimo controllo e quello prima: ['sistemati' => [[titolo, problema]], 'nuovi' => [...]] (stessa voce,
 * stesso tipo di problema, stesso widget e dettaglio).
 */
function acc_confronto(?array $ultimo, ?array $prima): array {
    $out = ['sistemati' => [], 'nuovi' => []];
    if (!$ultimo || !$prima) return $out;
    $indice = function (int $id): array {
        $k = [];
        foreach (acc_pagine($id) as $v) foreach ($v['problemi'] as $p) $k[$v['chiave'] . '|' . $p['c'] . '|' . $p['w'] . '|' . $p['d']] = [$v['titolo'], $p];
        return $k;
    };
    $a = $indice((int)$ultimo['id']);
    $b = $indice((int)$prima['id']);
    foreach ($b as $k => $x) if (!isset($a[$k])) $out['sistemati'][] = $x;
    foreach ($a as $k => $x) if (!isset($b[$k])) $out['nuovi'][] = $x;
    return $out;
}

/** È peggiorato rispetto al controllo prima? Ritorna la frase o ''. */
function acc_peggiorato(?array $ultimo, ?array $prima): string {
    if (!$ultimo || !$prima) return '';
    if ((int)$ultimo['seri'] > (int)$prima['seri']) return 'I problemi seri sono passati da ' . (int)$prima['seri'] . ' a ' . (int)$ultimo['seri'] . '.';
    if ((int)$ultimo['punteggio'] <= (int)$prima['punteggio'] - 3) return 'Il punteggio è sceso da ' . (int)$prima['punteggio'] . ' a ' . (int)$ultimo['punteggio'] . '.';
    return '';
}

/** Lo stato di conformità suggerito dai controlli: conforme, parziale, non. */
function acc_stato_suggerito(?array $u): string {
    if (!$u) return 'parziale';
    if ((int)$u['seri'] === 0 && (int)$u['medi'] === 0) return 'conforme';
    $voci = max(1, (int)$u['voci']);
    $conSeri = 0;
    foreach (acc_pagine((int)$u['id']) as $v) foreach ($v['problemi'] as $p) if ($p['g'] === 's') { $conSeri++; break; }
    return $conSeri * 2 > $voci ? 'non' : 'parziale';
}

// ------------------------------------------------------------ La dichiarazione di accessibilità

const ACC_STATI = ['conforme' => 'conforme', 'parziale' => 'parzialmente conforme', 'non' => 'non conforme'];

/** I campi della scheda guidata, con i valori di partenza dai Dati dell'attività. */
function acc_dich_dati(): array {
    $d = json_decode((string)get_setting('accessibilita_dichiarazione', ''), true);
    $d = is_array($d) ? $d : [];
    $q = [];
    if (!function_exists('attivita_quadro') && is_file(__DIR__ . '/attivita-dati.php')) require_once __DIR__ . '/attivita-dati.php';
    if (function_exists('attivita_quadro')) { try { $q = attivita_quadro(); } catch (Throwable $e) { $q = []; } }
    return [
        'pagina_id' => (int)($d['pagina_id'] ?? 0),
        'ragione' => (string)($d['ragione'] ?? (($q['ragione'] ?? '') !== '' ? $q['ragione'] : ($q['nome'] ?? (string)cms_impostazione('sito_nome', '')))),
        'email' => (string)($d['email'] ?? ($q['email'] ?? '')),
        'telefono' => (string)($d['telefono'] ?? ($q['telefono'] ?? '')),
        'form' => (int)($d['form'] ?? 0),
        'giorni' => max(1, min(90, (int)($d['giorni'] ?? 30))),
        'stato' => isset(ACC_STATI[$d['stato'] ?? '']) ? (string)$d['stato'] : '',
        'alternative' => (string)($d['alternative'] ?? ''),
        'motivi' => (string)($d['motivi'] ?? ''),
        'data' => (string)($d['data'] ?? ''),
        'creata' => (string)($d['creata'] ?? ''),
    ];
}

/** Salva i campi della scheda: ritorna l'errore ('' se va bene). */
function acc_dich_salva(array $in): string {
    $d = acc_dich_dati();
    $t = fn($s, $n) => mb_substr(trim(str_replace(["\r", "\0"], '', (string)$s)), 0, $n);
    $d['ragione'] = $t($in['ragione'] ?? '', 160);
    $d['email'] = $t($in['email'] ?? '', 160);
    $d['telefono'] = $t($in['telefono'] ?? '', 40);
    $d['form'] = max(0, (int)($in['form'] ?? 0));
    $d['giorni'] = max(1, min(90, (int)($in['giorni'] ?? 30)));
    $d['stato'] = isset(ACC_STATI[$in['stato'] ?? '']) ? (string)$in['stato'] : '';
    $d['alternative'] = $t($in['alternative'] ?? '', 2000);
    $d['motivi'] = $t($in['motivi'] ?? '', 2000);
    if ($d['ragione'] === '') return 'Scrivi il nome dell\'attività o la ragione sociale: è chi firma la dichiarazione.';
    if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) return 'L\'indirizzo email non è valido: controllalo (per esempio info@bottegarossi.it).';
    if ($d['email'] === '' && $d['form'] === 0) return 'Serve un modo per segnalare un problema: scrivi un indirizzo email o scegli un form.';
    if ($d['stato'] === '') return 'Scegli lo stato di conformità: il controllo te ne suggerisce uno, ma la scelta è tua.';
    if ($d['form'] > 0 && function_exists('form_leggi') && !form_leggi($d['form'])) $d['form'] = 0;
    // Le emoji non entrano: la tabella delle impostazioni è a 3 byte.
    foreach (['ragione', 'alternative', 'motivi', 'telefono'] as $k) $d[$k] = (string)preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $d[$k]);
    save_setting('accessibilita_dichiarazione', json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return '';
}

/** Il testo dei contenuti non accessibili, dall'ultimo controllo: una riga per tipo di problema, con quante volte. */
function acc_dich_elenco(?array $u): array {
    if (!$u) return [];
    $out = [];
    foreach ((array)$u['riassunto'] as $c => $n) {
        if (!isset(ACC_CODICI[$c]) || ACC_CODICI[$c][1] === 'l') continue;
        $out[] = ACC_CODICI[$c][0] . ' (' . (int)$n . ($n == 1 ? ' caso' : ' casi') . '): ' . lcfirst(ACC_CODICI[$c][2]);
    }
    return $out;
}

/** L'albero dell'editor della pagina della dichiarazione. */
function acc_dich_albero(array $d, ?array $u): array {
    $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $sito = (string)cms_impostazione('sito_nome', '');
    $url = function_exists('cms_url_sito') ? cms_url_sito() : '';
    $oggi = date('d/m/Y');
    $ultimo = $u ? date('d/m/Y', strtotime((string)($u['fine'] ?: $u['quando']))) : $oggi;
    $stato = ACC_STATI[$d['stato']] ?? 'parzialmente conforme';
    $chi = $e($d['ragione']);
    $p1 = '<p>' . $chi . ' si impegna a rendere accessibile il proprio sito' . ($url !== '' ? ' <a href="' . $e($url) . '">' . $e(preg_replace('~^https?://~', '', $url)) . '</a>' : '')
        . ', perché possa usarlo chiunque, anche chi vede poco, chi non vede, chi non sente o chi usa solo la tastiera. Questa dichiarazione si riferisce al sito' . ($sito !== '' ? ' ' . $e($sito) : '') . '.</p>';
    $stTesto = '<p>Il sito è <strong>' . $e($stato) . '</strong> ai requisiti delle linee guida WCAG 2.1, livello AA'
        . ($d['stato'] === 'conforme' ? '.' : ', per i motivi elencati qui sotto.') . '</p>';
    $elenco = acc_dich_elenco($u);
    $non = '';
    if ($d['stato'] !== 'conforme') {
        $non = '<h2>Contenuti non accessibili</h2>';
        if ($elenco) $non .= '<p>I controlli automatici dell\'ultima verifica hanno trovato:</p><ul><li>' . implode('</li><li>', array_map($e, $elenco)) . '</li></ul>';
        if (trim($d['motivi']) !== '') $non .= '<p>' . nl2br($e($d['motivi'])) . '</p>';
        if (!$elenco && trim($d['motivi']) === '') $non .= '<p>Stiamo verificando le pagine: l\'elenco si aggiorna a ogni controllo.</p>';
    }
    $alt = trim($d['alternative']) !== '' ? '<h2>Alternative accessibili</h2><p>' . nl2br($e($d['alternative'])) . '</p>' : '';
    $metodo = '<h2>Come è stata preparata questa dichiarazione</h2><p>La dichiarazione è stata redatta il ' . $e($d['creata'] !== '' ? date('d/m/Y', strtotime($d['creata'])) : $oggi)
        . ' e aggiornata il ' . $e($oggi) . '. Il metodo è l\'autovalutazione: il sito è stato controllato da ' . $chi . ' con gli strumenti di controllo automatico del sito (ultimo controllo il ' . $e($ultimo) . ').</p>'
        . '<p>I controlli automatici non coprono tutti i criteri delle WCAG 2.1 AA: alcune cose (per esempio se un testo alternativo descrive davvero la foto, o se il sito si usa bene con un lettore di schermo) si verificano solo a mano, e vengono riviste di volta in volta.</p>';
    $contatti = [];
    if ($d['email'] !== '') $contatti[] = 'scrivendo a <a href="mailto:' . $e($d['email']) . '">' . $e($d['email']) . '</a>';
    if ($d['telefono'] !== '' && function_exists('attivita_tel_href') && ($tel = attivita_tel_href($d['telefono'])) !== '') $contatti[] = 'chiamando il <a href="tel:' . $e($tel) . '">' . $e($d['telefono']) . '</a>';
    if ($d['form'] > 0) $contatti[] = 'con il modulo qui sotto';
    $segnala = '<h2>Segnala un problema</h2><p>Se trovi un contenuto che non riesci a usare, o una parte del sito che non è accessibile, faccelo sapere '
        . implode(', ', array_slice($contatti, 0, -1)) . (count($contatti) > 1 ? ' oppure ' : '') . (string)end($contatti) . '. '
        . 'Rispondiamo entro ' . (int)$d['giorni'] . ' giorni' . ($alt !== '' ? ' e, se serve, ti diamo il contenuto in un altro formato' : '') . '.</p>'
        . '<p>Se la risposta non arriva o non ti soddisfa, puoi rivolgerti all\'autorità di vigilanza competente (in Italia l\'Agenzia per l\'Italia Digitale, AgID).</p>';
    $w = [editor_widget('titolo', ['testo' => 'Dichiarazione di accessibilità', 'livello' => 'h1']),
        editor_widget('testo', ['contenuto' => $p1 . '<h2>Stato di conformità</h2>' . $stTesto . $non . $alt . $metodo . $segnala])];
    if ($d['form'] > 0) $w[] = editor_widget('modulo', ['tipo' => 'form:' . (int)$d['form']]);
    return editor_valida(['elementi' => [editor_sezione($w, ['larghezza' => 'articolo'])]]) ?? ['versione' => 1, 'elementi' => []];
}

/** La pagina della dichiarazione, se c'è ancora: la riga di pages o null. */
function acc_dich_pagina(?int $id = null): ?array {
    $id = $id ?? acc_dich_dati()['pagina_id'];
    if ($id <= 0) return null;
    try {
        $st = db()->prepare('SELECT id, slug, status, cestino FROM ' . tbl('pages') . ' WHERE id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
    } catch (Throwable $e) { return null; }
    return $r && $r['cestino'] === null ? $r : null;
}

/**
 * Crea la pagina in bozza (la prima volta) o la aggiorna: se è già pubblicata, la versione nuova si pubblica (la vecchia resta
 * fra le versioni dell'editor), altrimenti resta in bozza. Ritorna l'id della pagina.
 */
function acc_dich_genera(string $autore): int {
    require_once __DIR__ . '/contenuti.php';
    require_once __DIR__ . '/editor.php';
    acc_carica();
    $d = acc_dich_dati();
    $u = acc_ultimo();
    $pag = acc_dich_pagina();
    $nuova = !$pag;
    if ($nuova) {
        $base = ACC_PERCORSO; $n = 1;
        do { $slug = $base . ($n > 1 ? "-$n" : ''); $n++; } while (!contenuti_slug_libero('pagine', $slug, 0));
        $id = contenuti_salva('pagine', 0, ['title' => 'Dichiarazione di accessibilità', 'slug' => $slug, 'stato' => 'bozza', 'contenuto' => ''], $autore);
        $d['creata'] = date('Y-m-d');
    } else $id = (int)$pag['id'];
    $d['pagina_id'] = $id;
    $d['data'] = date('Y-m-d');
    save_setting('accessibilita_dichiarazione', json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    editor_salva($id, acc_dich_albero($d, $u), !$nuova && ($pag['status'] ?? '') === 'published', $autore, 'dichiarazione di accessibilità ' . ($nuova ? 'creata' : 'aggiornata'), 'pagine');
    return $id;
}

/**
 * Il link per il piede del sito: [percorso, testo] solo se la dichiarazione è pubblicata, altrimenti null. Senza dichiarazione
 * (l'impostazione non c'è) nessuna query: i siti di oggi restano identici.
 */
function acc_dichiarazione_link(): ?array {
    static $c = false;
    if ($c !== false) return $c;
    $raw = (string)get_setting('accessibilita_dichiarazione', '');
    if ($raw === '' || !str_contains($raw, '"pagina_id"')) return $c = null;
    $d = json_decode($raw, true);
    $id = (int)($d['pagina_id'] ?? 0);
    if ($id <= 0) return $c = null;
    $p = acc_dich_pagina($id);
    if (!$p || $p['status'] !== 'published') return $c = null;
    return $c = ['/' . $p['slug'] . '/', 'Accessibilità'];
}
