<?php
if (!function_exists('lingue_schema_pronto') && is_file(__DIR__ . '/lingue.php')) require_once __DIR__ . '/lingue.php'; // 3.16.0
/**
 * 2.64.0, versione C del controllo SEO del 3 dicembre 2026: "contenuti che meritano di salire" (proposte 10, 12, 11).
 *
 *  - il controllo del testo moderno e italiano (seo_analisi_moderna): leggibilità con l'indice Gulpease, parola chiave nel titolo e
 *    nell'apertura (senza una percentuale da raggiungere), lunghezza confrontata con le altre pagine dello stesso sito (niente
 *    soglia fissa), intenzione di ricerca con il consiglio di formato. Decisione di Danilo del 3 dicembre: è il controllo di partenza
 *    per qualunque pagina; in SEO e AEO > Schema e AEO l'interruttore "Usa le regole delle 1000 parole e dell'1,8%" (spento di
 *    partenza, seo_cfg()['aeo']['regole_classiche']) rimette esattamente il controllo della 2.63.0 (seo_analisi_classica in seo.php);
 *  - la data di modifica vera: modificato_il cambia solo quando cambia la sostanza (titolo, testo, In breve, domande frequenti),
 *    mai per un salvataggio tecnico (robots, descrizione, header e footer, stile, un pacchetto che riscrive le stesse parole).
 *    aggiornato_il è la data "Aggiornato il" che il sito mostra, solo con la spunta "Aggiornamento importante";
 *  - contenuti da aggiornare (seo_c_da_aggiornare) e contenuti che si fanno concorrenza (seo_c_concorrenza: stessa parola chiave,
 *    testo molto simile con l'impronta MinHash di gruppi di tre parole).
 *
 * Colonne nuove di articles e pages (seo_c_installa, chiamata da sito_schema_aggiorna e dalle pagine del pannello che le usano):
 * modificato_il, aggiornato_il, sostanza_hash, sostanza_vista, parole, impronta_testo, intenzione; di articles anche autore_id e
 * revisore_id (gli autori: includes/autori.php). Una riga si scrive qui sempre con "updated_at = updated_at": il controllo della
 * sostanza non deve cambiare la data automatica della riga.
 */

require_once __DIR__ . '/sito.php';

const SEO_C_VERSIONE_SCHEMA = '2.64.0-1';
const SEO_C_INTENZIONI = [
    'informativa'   => 'Informativa: chi cerca vuole una risposta o una spiegazione',
    'commerciale'   => 'Commerciale: chi cerca confronta prima di scegliere o comprare',
    'locale'        => 'Locale: chi cerca vuole qualcosa vicino a sé',
    'navigazionale' => 'Navigazionale: chi cerca vuole proprio il tuo sito o una pagina precisa',
];
const SEO_C_MINHASH = 48;           // quanti numeri nell'impronta del testo
const SEO_C_SIMILE = 0.5;           // da quanto due testi sono "molto simili" (somiglianza stimata dei gruppi di tre parole)
const SEO_C_MESI_VECCHIO = 12;      // un contenuto non aggiornato da più di 12 mesi è "da aggiornare"
const SEO_C_CALO = 30;              // clic in calo del 30% o più (con Search Console)

/** Le colonne della versione C, per tabella. */
function seo_c_colonne(): array {
    $comuni = [
        'modificato_il'  => 'DATETIME DEFAULT NULL',
        'aggiornato_il'  => 'DATETIME DEFAULT NULL',
        'sostanza_hash'  => "VARCHAR(40) NOT NULL DEFAULT ''",
        'sostanza_vista' => 'DATETIME DEFAULT NULL',
        'parole'         => 'INT(11) DEFAULT NULL',
        'impronta_testo' => 'TEXT',
        'intenzione'     => "VARCHAR(20) NOT NULL DEFAULT ''",
    ];
    return [
        'articles' => $comuni + ['autore_id' => 'INT(11) DEFAULT NULL', 'revisore_id' => 'INT(11) DEFAULT NULL'],
        'pages' => $comuni,
    ];
}

/** La tabella dei profili pubblici degli autori (uno per utente del pannello). */
function seo_c_tabella_autori(): string {
    return 'CREATE TABLE IF NOT EXISTS ' . tbl('autori') . " (
        `utente_id` INT(11) NOT NULL,
        `attivo` TINYINT(1) NOT NULL DEFAULT 0,
        `nome` VARCHAR(150) NOT NULL DEFAULT '',
        `slug` VARCHAR(100) NOT NULL DEFAULT '',
        `ruolo` VARCHAR(150) NOT NULL DEFAULT '',
        `foto` VARCHAR(500) NOT NULL DEFAULT '',
        `bio` TEXT,
        `competenze` TEXT,
        `credenziali` TEXT,
        `profili` TEXT,
        `aggiornato` DATETIME DEFAULT NULL,
        PRIMARY KEY (`utente_id`), UNIQUE KEY `slug` (`slug`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
}

/**
 * Crea le colonne e la tabella che mancano. Si può chiamare ogni volta: una lettura delle impostazioni se è già tutto a posto
 * (con $forza il controllo si rifà). Mai un errore verso chi chiama: lo scrive nel registro.
 */
function seo_c_installa(bool $forza = false): void {
    static $fatto = false;
    if ($fatto && !$forza) return;
    $fatto = true;
    $impronta = md5(SEO_C_VERSIONE_SCHEMA . '|' . DB_NAME . '|' . DB_PREFIX);
    if (!$forza && get_setting('seo_contenuti_schema', '') === $impronta) return;
    try {
        foreach (seo_c_colonne() as $tab => $cols) {
            foreach ($cols as $col => $def) {
                if (!sito_colonna_esiste($tab, $col)) db()->exec('ALTER TABLE ' . tbl($tab) . " ADD COLUMN `$col` $def");
            }
        }
        db()->exec(seo_c_tabella_autori());
        if (function_exists('sito_viste')) sito_viste(); // le viste degli articoli sono SELECT *: si rifanno con le colonne nuove
        save_setting('seo_contenuti_schema', $impronta);
    } catch (Throwable $e) {
        error_log('seo_c_installa: ' . $e->getMessage());
    }
}

/** Le colonne ci sono? (una volta per richiesta) */
function seo_c_pronto(): bool {
    static $s = null;
    if ($s !== null) return $s;
    try { return $s = sito_colonna_esiste('articles', 'modificato_il') && sito_colonna_esiste('pages', 'modificato_il'); } catch (Throwable $e) { return $s = false; }
}

// ------------------------------------------------------------
// La sostanza di un contenuto e la data di modifica vera
// ------------------------------------------------------------

/**
 * I testi di una struttura dell'editor (JSON), senza stili: si raccolgono i valori di testo dei widget e si saltano colori,
 * misure, indirizzi, classi e le chiavi di stile. Così un colore o un margine cambiati non contano come modifica.
 */
function seo_c_testo_struttura(?string $json): string {
    if ($json === null || trim($json) === '') return '';
    $a = json_decode($json, true);
    if (!is_array($a)) return '';
    $out = [];
    $stile = '/(colore|color|sfondo|bordo|ombra|font|carattere|famiglia|peso|misura|dimension|larghezza|altezza|margine|padding|spazi|allinea|posizion|animazion|effetto|classe|css|^id$|tipo|icona|stile|raggio|opacita|velo|trattamento|disposizion|url|link|href|immagine|foto|video|src|ancora|layout|colonne|gap|ordine|^_|nascond|responsive|transizion|filtro|sovrapposiz|z_index|overflow|larg|alt$)/i';
    $giro = function ($v, $k = '') use (&$giro, &$out, $stile) {
        if (is_array($v)) { foreach ($v as $kk => $vv) $giro($vv, is_string($kk) ? $kk : $k); return; }
        if (!is_string($v) || $v === '') return;
        if ($k !== '' && preg_match($stile, (string)$k)) return;
        $t = trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], "\n", $v)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($t === '' || !preg_match('/\p{L}{2,}/u', $t)) return;
        if (preg_match('~^(#|rgba?\(|hsla?\(|var\(|https?://|/|[\d.]+(px|em|rem|%|vh|vw)?$)~i', $t)) return;
        $out[] = $t;
    };
    $giro($a);
    return implode("\n", $out);
}

/** Il testo del corpo di una riga (articolo o pagina): la struttura dell'editor se c'è, altrimenti il testo della scheda. */
function seo_c_corpo(string $tab, array $r): string {
    if (trim((string)($r['struttura'] ?? '')) !== '') return seo_c_testo_struttura((string)$r['struttura']);
    // L'impronta deve venire uguale da ogni strada (scheda, editor, cron, sitemap): sempre lo stesso estrattore del testo.
    if (!function_exists('seo_testo_semplice') && is_file(__DIR__ . '/seo.php')) require_once __DIR__ . '/seo.php';
    $campo = $tab === 'pages' ? 'html' : 'content';
    $formato = $tab === 'pages' ? 'html' : (string)($r['content_format'] ?? 'html');
    return function_exists('seo_testo_semplice') ? seo_testo_semplice((string)($r[$campo] ?? ''), $formato) : trim(strip_tags((string)($r[$campo] ?? '')));
}

/** L'impronta della sostanza: titolo, corpo, In breve, domande frequenti, con le parole normalizzate (spazi e maiuscole non contano). */
function seo_c_sostanza(string $tab, array $r, string $corpo): string {
    $faq = '';
    foreach ((array)json_decode((string)($r['faq'] ?? ''), true) as $f) if (is_array($f)) $faq .= ' ' . ($f['domanda'] ?? '') . ' ' . ($f['risposta'] ?? '');
    $tutto = (string)($r['title'] ?? '') . "\n" . $corpo . "\n" . (string)($r['tldr'] ?? '') . "\n" . $faq;
    return sha1(mb_strtolower(trim(preg_replace('/\s+/u', ' ', $tutto))));
}

/** Le parole normalizzate di un testo, per l'impronta (minuscole, senza accenti, solo lettere e cifre). */
function seo_c_parole_norm(string $t): array {
    if (!function_exists('seo_norm') && is_file(__DIR__ . '/seo.php')) require_once __DIR__ . '/seo.php';
    $t = function_exists('seo_norm') ? seo_norm($t) : mb_strtolower($t);
    return preg_split('/\s+/', trim($t), -1, PREG_SPLIT_NO_EMPTY) ?: [];
}

/** L'impronta MinHash del testo (gruppi di tre parole): una stringa di SEO_C_MINHASH numeri esadecimali; vuota sotto le 30 parole. */
function seo_c_impronta(string $corpo): string {
    $p = seo_c_parole_norm($corpo);
    if (count($p) < 30) return '';
    $gruppi = [];
    for ($i = 0, $n = count($p) - 2; $i < $n; $i++) $gruppi[crc32($p[$i] . ' ' . $p[$i + 1] . ' ' . $p[$i + 2]) % 2147483647] = true;
    $gruppi = array_keys($gruppi);
    $out = '';
    $primo = 2147483647;
    for ($k = 0; $k < SEO_C_MINHASH; $k++) {
        // a e b fissi per ogni numero (gli stessi su ogni sito): a < 65536 e x < 2^31, il prodotto sta nei 64 bit.
        $a = 1 + (($k * 7919 + 104729) % 65521); $b = ($k * 15485863 + 32452843) % $primo;
        $min = $primo;
        foreach ($gruppi as $x) { $h = ($a * $x + $b) % $primo; if ($h < $min) $min = $h; }
        $out .= str_pad(dechex($min), 8, '0', STR_PAD_LEFT);
    }
    return $out;
}

/** Somiglianza stimata fra due impronte (da 0 a 1): la parte dei numeri uguali. */
function seo_c_somiglianza(string $a, string $b): float {
    if ($a === '' || $b === '' || strlen($a) !== strlen($b)) return 0.0;
    $n = intdiv(strlen($a), 8); $u = 0;
    for ($i = 0; $i < $n; $i++) if (substr($a, $i * 8, 8) === substr($b, $i * 8, 8)) $u++;
    return $n ? $u / $n : 0.0;
}

/**
 * Controlla la sostanza delle righe cambiate (updated_at dopo l'ultimo controllo) o di una riga sola ($id). Se la sostanza è
 * diversa da quella registrata, modificato_il diventa la data della modifica (updated_at della riga). La prima volta (nessuna
 * impronta registrata, per esempio subito dopo l'aggiornamento alla 2.64.0) registra l'impronta e non cambia la data.
 * Aggiorna anche parole e impronta del testo. Ritorna quante righe ha guardato. Mai un errore verso chi chiama.
 */
function seo_c_sostanza_controlla(string $tab, int $id = 0, int $max = 300): int {
    if (!in_array($tab, ['articles', 'pages'], true)) return 0;
    seo_c_installa();
    if (!seo_c_pronto()) return 0;
    $n = 0;
    try {
        $campo = $tab === 'pages' ? 'html' : 'content';
        $extra = $tab === 'pages' ? '' : ', content_format';
        $sql = "SELECT id, title, `$campo`$extra, struttura, tldr, faq, sostanza_hash, updated_at FROM " . tbl($tab)
            . ($id ? ' WHERE id = ' . $id : ' WHERE sostanza_vista IS NULL OR (updated_at IS NOT NULL AND updated_at > sostanza_vista) ORDER BY id LIMIT ' . max(1, $max));
        $up = db()->prepare('UPDATE ' . tbl($tab) . ' SET sostanza_hash = :h, sostanza_vista = :v, parole = :p, impronta_testo = :i, modificato_il = CASE WHEN :cambia = 1 THEN :m ELSE modificato_il END, updated_at = updated_at WHERE id = :id');
        foreach (db()->query($sql)->fetchAll() as $r) {
            $corpo = seo_c_corpo($tab, $r);
            $h = seo_c_sostanza($tab, $r, $corpo);
            $quando = (string)($r['updated_at'] ?: date('Y-m-d H:i:s'));
            $cambia = ((string)$r['sostanza_hash'] !== '' && (string)$r['sostanza_hash'] !== $h) ? 1 : 0;
            $up->execute([':h' => $h, ':v' => $quando, ':p' => count(seo_parole_semplici($corpo)), ':i' => seo_c_impronta($corpo), ':cambia' => $cambia, ':m' => $quando, ':id' => (int)$r['id']]);
            $n++;
        }
    } catch (Throwable $e) {
        error_log('seo_c_sostanza_controlla: ' . $e->getMessage());
    }
    return $n;
}

/** Le parole di un testo (come seo_parole di seo.php, che può non essere caricato qui). */
function seo_parole_semplici(string $t): array {
    return preg_split('/\s+/u', trim($t), -1, PREG_SPLIT_NO_EMPTY) ?: [];
}

/** Il tipo di contenuto del pannello (articoli, pagine) dalla tabella; '' per le altre. */
function seo_c_tab(string $tipo): string {
    return ['articoli' => 'articles', 'pagine' => 'pages'][$tipo] ?? '';
}

/** Prima di un salvataggio: se la riga non ha ancora l'impronta, la registra com'è adesso (così la modifica che arriva conta). */
function seo_c_prima_del_salvataggio(string $tipo, int $id): void {
    $tab = seo_c_tab($tipo);
    if ($tab === '' || $id <= 0) return;
    try {
        seo_c_installa();
        if (!seo_c_pronto()) return;
        $st = db()->prepare('SELECT sostanza_hash FROM ' . tbl($tab) . ' WHERE id = ?');
        $st->execute([$id]);
        if ((string)$st->fetchColumn() === '') seo_c_sostanza_controlla($tab, $id);
    } catch (Throwable $e) { error_log('seo_c_prima_del_salvataggio: ' . $e->getMessage()); }
}

/** Dopo un salvataggio (scheda, editor, salvataggio rapido): controlla la sostanza di quella riga. */
function seo_c_dopo_il_salvataggio(string $tipo, int $id): void {
    $tab = seo_c_tab($tipo);
    if ($tab !== '' && $id > 0) seo_c_sostanza_controlla($tab, $id);
}

/** "Aggiornamento importante": la data mostrata sul sito ("Aggiornato il") e la data di modifica diventano adesso. */
function seo_c_aggiornamento_importante(string $tipo, int $id): void {
    $tab = seo_c_tab($tipo);
    if ($tab === '' || $id <= 0) return;
    seo_c_installa();
    if (!seo_c_pronto()) return;
    db()->prepare('UPDATE ' . tbl($tab) . ' SET aggiornato_il = NOW(), modificato_il = NOW(), updated_at = updated_at WHERE id = ?')->execute([$id]);
}

/** La data di modifica da mostrare ai motori (dateModified, lastmod): la modifica vera, mai prima dell'uscita. Formato ISO. */
function seo_c_modificato(array $riga, string $uscitaIso): string {
    $m = trim((string)($riga['modificato_il'] ?? ''));
    $u = $uscitaIso !== '' ? str_replace('T', ' ', substr($uscitaIso, 0, 19)) : '';
    if ($m === '' || ($u !== '' && $m < $u)) return $uscitaIso;
    return str_replace(' ', 'T', substr($m, 0, 19));
}

/** La data "Aggiornato il" da mostrare sotto il titolo di un articolo: solo con la spunta e se viene dopo il giorno di uscita. */
function seo_c_aggiornato_visibile(array $riga, string $uscitaIso): string {
    $a = trim((string)($riga['aggiornato_il'] ?? ''));
    if ($a === '' || substr($a, 0, 10) <= substr($uscitaIso, 0, 10)) return '';
    return str_replace(' ', 'T', substr($a, 0, 19));
}

// ------------------------------------------------------------
// Il controllo del testo moderno (proposta 10)
// ------------------------------------------------------------

/** L'interruttore "Usa le regole delle 1000 parole e dell'1,8%" (spento di partenza). */
function seo_regole_classiche(): bool {
    return function_exists('seo_cfg') && !empty(seo_cfg()['aeo']['regole_classiche']);
}

/**
 * L'indice Gulpease di un testo italiano: 89 + (300 x frasi - 10 x lettere) / parole. Da 0 a 100: sotto 40 difficile anche per chi
 * ha studiato tanto, da 40 a 60 difficile, da 60 a 80 medio, sopra 80 facile. null sotto le 20 parole (troppo poco per dirlo).
 */
function seo_gulpease(string $testo): ?array {
    $parole = preg_split('/\s+/u', trim($testo), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $parole = array_values(array_filter($parole, fn($p) => preg_match('/\p{L}/u', $p)));
    $n = count($parole);
    if ($n < 20) return null;
    $lettere = 0;
    foreach ($parole as $p) $lettere += preg_match_all('/\p{L}/u', $p);
    $frasi = max(1, preg_match_all('/[.!?;:]+(?=\s|$)/u', $testo));
    $g = (int)round(89 + (300 * $frasi - 10 * $lettere) / $n);
    $g = max(0, min(100, $g));
    $livello = $g >= 80 ? 'facile' : ($g >= 60 ? 'medio' : ($g >= 40 ? 'difficile' : 'molto difficile'));
    return ['indice' => $g, 'livello' => $livello, 'parole' => $n, 'frasi' => $frasi];
}

/**
 * Quante parole hanno di solito i contenuti pubblicati dello stesso tipo sul sito (la mediana della colonna parole), senza il
 * contenuto stesso. null se ce ne sono meno di tre da confrontare. Una lettura per tipo per richiesta.
 */
function seo_c_mediana_parole(string $tipo, int $escludi = 0): ?array {
    static $cache = [];
    $tab = seo_c_tab($tipo);
    if ($tab === '') return null;
    $k = $tab . ':' . $escludi;
    if (array_key_exists($k, $cache)) return $cache[$k];
    try {
        seo_c_installa();
        if (!seo_c_pronto()) return $cache[$k] = null;
        $stato = $tab === 'pages' ? "status = 'published'" : "status IN ('published','scheduled')";
        $st = db()->prepare('SELECT parole FROM ' . tbl($tab) . " WHERE cestino IS NULL AND $stato AND parole IS NOT NULL AND parole > 0 AND id <> ? ORDER BY parole");
        $st->execute([$escludi]);
        $v = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        if (count($v) < 3) return $cache[$k] = null;
        $m = count($v) % 2 ? $v[intdiv(count($v), 2)] : (int)round(($v[count($v) / 2 - 1] + $v[count($v) / 2]) / 2);
        return $cache[$k] = ['mediana' => $m, 'quanti' => count($v)];
    } catch (Throwable $e) {
        return $cache[$k] = null;
    }
}

/** Il consiglio di formato per un'intenzione di ricerca e se il contenuto lo segue già: [stato, testo]. */
function seo_c_intenzione_consiglio(string $intenzione, string $html, string $testo, string $titolo, string $tldr, int $nParole): array {
    $h2 = preg_match_all('~<h[23][^>]*>([\s\S]*?)</h[23]>~i', $html, $hh);
    $domande = count(array_filter($hh[1] ?? [], fn($t) => str_contains(strip_tags($t), '?')));
    $elenchi = preg_match('~<(ul|ol|table)\b~i', $html);
    switch ($intenzione) {
        case 'informativa':
            $ok = $tldr !== '' && ($domande > 0 || $h2 >= 2);
            return [$ok ? 'ok' : 'attenzione', $ok ? 'Intenzione informativa: c\'è la risposta breve in cima e il testo è diviso in sottotitoli.' : 'Intenzione informativa: metti la risposta in "In breve" e dividi il testo in sottotitoli, meglio se a domanda.'];
        case 'commerciale':
            $ok = (bool)$elenchi && preg_match('~<a\b~i', $html);
            return [$ok ? 'ok' : 'attenzione', $ok ? 'Intenzione commerciale: ci sono un elenco o una tabella per confrontare e un collegamento per fare il passo.' : 'Intenzione commerciale: aggiungi un elenco o una tabella con le differenze (prezzi, tempi, cosa è compreso) e un collegamento per contattarti.'];
        case 'locale':
            $citta = '';
            if (function_exists('sedi_tutte')) { foreach ((array)sedi_tutte() as $s) { $citta = trim((string)($s['citta'] ?? '')); if ($citta !== '') break; } }
            $ok = $citta !== '' && function_exists('seo_contiene') && (seo_contiene($titolo, $citta) || seo_contiene($testo, $citta));
            return [$ok ? 'ok' : 'attenzione', $ok ? "Intenzione locale: la città ($citta) compare nel titolo o nel testo." : 'Intenzione locale: scrivi la città nel titolo e nel testo, con indirizzo, orari e un modo per raggiungerti.'];
        case 'navigazionale':
            $ok = $nParole <= 600;
            return [$ok ? 'ok' : 'attenzione', $ok ? 'Intenzione navigazionale: pagina breve e chiara, chi arriva trova subito quello che cerca.' : 'Intenzione navigazionale: chi arriva cerca una cosa precisa; tieni la pagina breve e metti in alto quello che cerca.'];
    }
    return ['attenzione', 'Scegli l\'intenzione di ricerca (nella scheda, riquadro SEO e Google): il controllo ti dirà quale forma dare al testo.'];
}

/**
 * Il controllo moderno (2.64.0). Accetta gli stessi campi di seo_analisi() più intenzione. Ritorna la stessa forma (punteggio,
 * colore, voci, parole, keyword, titolo_px, descrizione_px, ok, totale, suggeriti) più gulpease e regole = 'moderne'.
 */
function seo_analisi_moderna(array $c): array {
    $cfg = seo_cfg()['aeo'];
    $titolo = trim((string)($c['title'] ?? ''));
    $seoTitolo = trim((string)($c['seo_title'] ?? '')) ?: $titolo;
    $slug = (string)($c['slug'] ?? '');
    $descrizione = trim((string)($c['meta_description'] ?? '')) ?: trim((string)($c['seo_description'] ?? ''));
    $kw = trim((string)($c['keyword_target'] ?? ''));
    $correlate = trim((string)($c['keywords_secondarie'] ?? ''));
    $contenuto = (string)($c['contenuto'] ?? ($c['content'] ?? ($c['html'] ?? '')));
    $formato = (string)($c['content_format'] ?? 'html');
    $html = $formato === 'markdown' && function_exists('markdown_to_html') ? markdown_to_html(preg_replace('/\[IG:[\s\S]*?\[\/IG\]/', ' ', $contenuto)) : $contenuto;
    $testo = seo_testo_semplice($contenuto, $formato);
    $parole = seo_parole($testo);
    $nParole = count($parole);
    $immagine = trim((string)($c['immagine'] ?? ($c['immagine_url'] ?? ($c['featured_image'] ?? ''))));
    $alt = trim((string)($c['immagine_alt'] ?? ($c['featured_image_alt'] ?? '')));
    $tldr = trim((string)($c['tldr'] ?? ''));
    $faq = $c['faq'] ?? '';
    $faq = is_array($faq) ? $faq : sito_faq_da_json((string)$faq);
    $tipoC = (string)($c['tipo_contenuto'] ?? '');
    $intenzione = (string)($c['intenzione'] ?? '');
    $paragrafi = array_values(array_filter(array_map('trim', explode("\n", $testo)), fn($p) => $p !== '' && count(seo_parole($p)) > 3));
    $primo = $paragrafi[0] ?? '';
    $voci = [];
    $v = function (string $chiave, string $stato, string $testo, int $peso) use (&$voci) { $voci[] = ['chiave' => $chiave, 'stato' => $stato, 'testo' => $testo, 'peso' => $peso]; };
    $ok = fn(bool $b) => $b ? 'ok' : 'no';

    // Parola chiave: nel titolo e nell'apertura contano davvero; descrizione, indirizzo e sottotitoli aiutano. Nessuna percentuale da raggiungere.
    if ($kw === '') {
        $v('keyword', 'attenzione', 'Parola chiave principale non impostata: scrivila nella scheda (riquadro SEO e Google) e il controllo ti dirà se il testo la usa bene.', 10);
    } else {
        $v('kw_titolo', $ok(seo_contiene($seoTitolo, $kw)), seo_contiene($seoTitolo, $kw) ? 'La parola chiave è nel titolo per Google.' : 'La parola chiave non compare nel titolo per Google: mettila, meglio se all\'inizio.', 10);
        // L'apertura: il primo paragrafo di prosa, o le prime 60 parole se il primo paragrafo è corto.
        $apertura = $primo . ' ' . implode(' ', array_slice($parole, 0, 60));
        $v('kw_apertura', $ok(seo_contiene($apertura, $kw)), seo_contiene($apertura, $kw) ? 'La parola chiave compare nell\'apertura del testo.' : 'La parola chiave non compare nell\'apertura: dilla nelle prime righe, così chi legge capisce subito di cosa parli.', 10);
        $v('kw_descrizione', seo_contiene($descrizione, $kw) ? 'ok' : 'attenzione', seo_contiene($descrizione, $kw) ? 'La parola chiave è nella descrizione.' : 'La parola chiave non compare nella descrizione per Google.', 4);
        $slugNorm = str_replace('-', ' ', $slug);
        $v('kw_url', seo_contiene($slugNorm, $kw) ? 'ok' : 'attenzione', seo_contiene($slugNorm, $kw) ? "La parola chiave è nell'indirizzo." : "La parola chiave non compare nell'indirizzo (/$slug/).", 3);
        preg_match_all('~<h[23][^>]*>([\s\S]*?)</h[23]>~i', $html, $hh);
        $titoli = implode("\n", array_map('strip_tags', $hh[1] ?? []));
        if (count($hh[1] ?? [])) $v('kw_h2', seo_contiene($titoli, $kw) ? 'ok' : 'attenzione', seo_contiene($titoli, $kw) ? 'La parola chiave (o una sua forma) è in un sottotitolo.' : 'La parola chiave non compare nei sottotitoli: usala in uno, se viene naturale.', 3);
        // Ripetizioni: solo l'eccesso è un problema (testo scritto per i motori invece che per le persone).
        $d = contenuti_kw_density($testo, $kw);
        if ($d['density'] > 3.5) $v('kw_ripetuta', 'attenzione', 'La parola chiave torna molto spesso (' . $d['exact_count'] . ' volte): scrivi in modo naturale e usa sinonimi e frasi collegate.', 4);
        else $v('kw_ripetuta', 'ok', $d['exact_count'] > 0 ? 'La parola chiave torna ' . $d['exact_count'] . ($d['exact_count'] === 1 ? ' volta' : ' volte') . ' nel testo, senza esagerare.' : 'La parola chiave non torna mai uguale nel testo: va bene se usi sinonimi e frasi collegate.', 4);
        if ($correlate !== '') {
            $mancano = [];
            foreach (array_filter(array_map('trim', explode(',', $correlate))) as $x) if (!seo_contiene($testo, $x)) $mancano[] = $x;
            $tot = count(array_filter(array_map('trim', explode(',', $correlate))));
            $v('correlate', !$mancano ? 'ok' : (count($mancano) < $tot ? 'attenzione' : 'no'), !$mancano ? 'Sinonimi e frasi collegate: ci sono tutti.' : 'Sinonimi e frasi collegate che non compaiono ancora: ' . implode(', ', $mancano) . '.', 4);
        }
    }

    // Titolo e descrizione (le stesse soglie della Tabella SEO e del controllo di sempre)
    $lt = mb_strlen($seoTitolo); $pxT = seo_pixel($seoTitolo, 11.0);
    $v('titolo_lunghezza', $lt === 0 ? 'no' : (($lt >= 30 && $lt <= 60 && $pxT <= 580) ? 'ok' : 'attenzione'),
        $lt === 0 ? 'Manca il titolo.' : "Titolo per Google: $lt caratteri, circa $pxT px" . ($pxT > 580 ? ' (Google taglia intorno ai 580 px).' : ($lt < 30 ? ' (corto: sotto i 30 caratteri).' : '.')), 6);
    $ld = mb_strlen($descrizione); $pxD = seo_pixel($descrizione, 7.0);
    $dMin = defined('SEO_TABELLA_DESCR_MIN') ? SEO_TABELLA_DESCR_MIN : 70; $dMax = defined('SEO_TABELLA_DESCR_MAX') ? SEO_TABELLA_DESCR_MAX : 160;
    $v('descrizione_lunghezza', $ld === 0 ? 'no' : (($ld >= $dMin && $ld <= $dMax) ? 'ok' : 'attenzione'),
        $ld === 0 ? 'Manca la descrizione per Google: lo snippet lo decide Google.' : "Descrizione: $ld caratteri, circa $pxD px" . ($ld > $dMax ? " (sopra i $dMax Google taglia)." : ($ld < $dMin ? " (sotto i $dMin: c'è spazio per dire di più)." : '.')), 6);

    // Immagini
    $v('immagine', $immagine === '' ? 'no' : ($alt === '' ? 'attenzione' : 'ok'), $immagine === '' ? 'Manca l\'immagine in evidenza.' : ($alt === '' ? 'Immagine in evidenza senza testo alternativo (alt).' : 'Immagine in evidenza con testo alternativo.'), 6);
    preg_match_all('~<img\b[^>]*>~i', $html, $imgs);
    $senzaAlt = 0;
    foreach ($imgs[0] as $im) if (!preg_match('/\balt\s*=\s*["\'][^"\']+["\']/i', $im)) $senzaAlt++;
    if (count($imgs[0])) $v('img_alt', $senzaAlt ? 'attenzione' : 'ok', $senzaAlt ? "$senzaAlt immagini nel testo senza alt su " . count($imgs[0]) . '.' : count($imgs[0]) . ' immagini nel testo, tutte con alt.', 4);

    // Link
    preg_match_all('~<a\b[^>]*href\s*=\s*["\']([^"\']+)["\']~i', $html, $links);
    $interni = 0; $esterni = 0;
    foreach ($links[1] as $u) {
        if (str_starts_with($u, '#') || str_starts_with($u, 'mailto:') || str_starts_with($u, 'tel:')) continue;
        if (!preg_match('~^https?://~', $u) || str_contains($u, (string)parse_url(SITO_URL, PHP_URL_HOST))) $interni++; else $esterni++;
    }
    $sug = seo_link_suggeriti($tipoC, (int)($c['id'] ?? 0), $html, $kw, $titolo, $slug);
    if ($sug['voci']) {
        $nSug = count($sug['voci']);
        $v('link_interni', ($interni >= 2 || $sug['collegati'] > 0) ? 'ok' : ($interni === 1 ? 'attenzione' : 'no'),
            "Collegamenti interni: $interni nel testo; " . ($sug['da_collegare'] > 0 ? ($nSug === 1 ? 'una pagina parla' : "$nSug pagine parlano") . ' di «' . $sug['parola'] . '», ' . ($sug['collegati'] > 0 ? $sug['collegati'] . ' già collegat' . ($sug['collegati'] === 1 ? 'a' : 'e') . ', collega le altre.' : ($nSug === 1 ? 'collegala.' : 'collegale.')) : ($nSug === 1 ? 'la pagina che parla' : "le $nSug pagine che parlano") . ' di «' . $sug['parola'] . '» ' . ($nSug === 1 ? 'è già collegata.' : 'sono già collegate.')), 6);
    } else {
        $v('link_interni', $interni >= 2 ? 'ok' : ($interni === 1 ? 'attenzione' : 'no'), "$interni collegamenti ad altre pagine del sito (almeno 2).", 6);
    }
    if ($esterni === 0 && preg_match('/\d+\s?%|\bstudi|\bricerc|\bsecondo\b/iu', $testo)) $v('link_esterni', 'attenzione', 'Nel testo ci sono numeri o studi senza un collegamento alla fonte: linkala, chi legge si fida di più.', 2);

    // Lunghezza confrontata con le altre pagine dello stesso tipo sul sito (niente soglia fissa).
    $med = seo_c_mediana_parole($tipoC, (int)($c['id'] ?? 0));
    if ($nParole === 0) $v('lunghezza', 'no', 'Il testo è vuoto.', 8);
    elseif ($med) {
        $m = max(1, $med['mediana']);
        $cosa = $tipoC === 'pagine' ? 'le altre pagine' : 'gli altri articoli';
        $stato = $nParole >= $m * 0.6 ? 'ok' : ($nParole >= $m * 0.3 ? 'attenzione' : 'no');
        $v('lunghezza', $stato, "$nParole parole; $cosa del sito ne hanno di solito $m." . ($stato === 'ok' ? '' : ' Se il tema lo merita, approfondisci: un esempio, una domanda frequente, un passo in più.'), 8);
    } else {
        $v('lunghezza', $nParole >= 150 ? 'ok' : 'attenzione', "$nParole parole." . ($nParole >= 150 ? ' Ci sono ancora pochi contenuti per un confronto con il resto del sito.' : ' È molto corto: chi legge e i motori trovano poco da capire.'), 8);
    }

    // Leggibilità: l'indice Gulpease, lo standard per l'italiano, e i paragrafi troppo lunghi.
    $g = seo_gulpease($testo);
    if ($g === null) $v('leggibilita', 'attenzione', 'Leggibilità: testo troppo corto per misurarla.', 10);
    else $v('leggibilita', $g['indice'] >= 60 ? 'ok' : ($g['indice'] >= 40 ? 'attenzione' : 'no'), 'Leggibilità (indice Gulpease): ' . $g['indice'] . ' su 100, ' . $g['livello'] . '.' . ($g['indice'] >= 60 ? '' : ' Accorcia le frasi e preferisci parole semplici.'), 10);
    $paragrafiLunghi = count(array_filter($paragrafi, fn($p) => count(seo_parole($p)) > 150));
    $v('paragrafi', $paragrafiLunghi === 0 ? 'ok' : ($paragrafiLunghi <= 2 ? 'attenzione' : 'no'), $paragrafiLunghi ? "$paragrafiLunghi paragrafi sopra le 150 parole: dividili." : 'Nessun paragrafo sopra le 150 parole.', 3);

    // Intenzione di ricerca con il consiglio di formato (peso piccolo: è un consiglio)
    [$sI, $tI] = seo_c_intenzione_consiglio($intenzione, $html, $testo, $seoTitolo, $tldr, $nParole);
    $v('intenzione', $sI, $tI, $intenzione === '' ? 0 : 3);

    // AEO: risposta diretta in cima, In breve, domande frequenti
    $nPrimo = count(seo_parole($primo));
    $max = (int)($cfg['parole_primo_paragrafo'] ?: 60);
    $v('primo_paragrafo', $nPrimo === 0 ? 'no' : ($nPrimo <= $max ? 'ok' : 'attenzione'), $nPrimo === 0 ? 'Testo vuoto.' : "Primo paragrafo di $nPrimo parole (massimo $max per una risposta diretta).", 4);
    $nTldr = count(seo_parole($tldr));
    $v('tldr', $nTldr === 0 ? 'no' : (($nTldr >= (int)$cfg['tldr_min'] && $nTldr <= (int)$cfg['tldr_max'] + 10) ? 'ok' : 'attenzione'), $nTldr === 0 ? 'Manca "In breve" (la risposta diretta per motori e AI).' : "\"In breve\" di $nTldr parole (da {$cfg['tldr_min']} a {$cfg['tldr_max']}).", 5);
    $v('faq', count($faq) >= 3 ? 'ok' : (count($faq) ? 'attenzione' : 'no'), count($faq) ? count($faq) . ' domande frequenti (FAQPage).' : 'Nessuna domanda frequente: senza, niente FAQPage nei dati strutturati.', 4);
    // 2.65.0: i consigli di citabilità per le AI (includes/seo-aeo.php): peso 0, non cambiano il punteggio.
    if (function_exists('seo_aeo_citabilita')) foreach (seo_aeo_citabilita($html, $testo, $kw, $nParole) as [$ck, $cs, $ct]) $v($ck, $cs, $ct, 0);

    $totale = 0; $preso = 0.0;
    foreach ($voci as $x) { $totale += $x['peso']; $preso += $x['stato'] === 'ok' ? $x['peso'] : ($x['stato'] === 'attenzione' ? $x['peso'] / 2 : 0); }
    $punteggio = $totale ? (int)round($preso / $totale * 100) : 0;
    $contate = array_values(array_filter($voci, fn($x) => $x['peso'] > 0));
    return ['punteggio' => $punteggio, 'colore' => $punteggio >= 80 ? 'verde' : ($punteggio >= 50 ? 'giallo' : 'rosso'), 'voci' => $voci,
        'parole' => $nParole, 'keyword' => $kw, 'titolo_px' => $pxT, 'descrizione_px' => $pxD, 'ok' => count(array_filter($contate, fn($x) => $x['stato'] === 'ok')), 'totale' => count($contate),
        'suggeriti' => $sug, 'gulpease' => $g, 'regole' => 'moderne'];
}

// ------------------------------------------------------------
// Da aggiornare (proposta 12) e concorrenza (proposta 11)
// ------------------------------------------------------------

/** Le righe pubblicate di articoli e pagine con le colonne che servono qui (niente testi pesanti). */
function seo_c_righe_pubblicate(): array {
    seo_c_installa();
    if (!seo_c_pronto()) return [];
    $out = [];
    $home = (string)get_setting('pagina_home', '');
    foreach (['articoli' => 'articles', 'pagine' => 'pages'] as $tipo => $tab) {
        $uscita = $tipo === 'pagine' ? 'COALESCE(publish_at, created_at)' : 'TIMESTAMP(publish_date, publish_time)';
        $stato = $tipo === 'pagine' ? "status = 'published' AND (publish_at IS NULL OR publish_at <= NOW())" : "status IN ('published','scheduled') AND TIMESTAMP(publish_date, publish_time) <= NOW()";
        try {
            foreach (db()->query("SELECT id, title, slug, " . (function_exists('lingue_schema_pronto') && lingue_schema_pronto() ? 'lingua, lingua_gruppo, ' : '') . "keyword_target, robots, modificato_il, aggiornato_il, parole, impronta_testo, $uscita AS uscita FROM " . tbl($tab) . " WHERE cestino IS NULL AND $stato")->fetchAll() as $r) {
                $r['tipo'] = $tipo;
                $r['percorso'] = (function_exists('lingue_percorso_pannello') && isset($r['lingua']) ? lingue_percorso_pannello($tipo, $r) : null) ?? (($tipo === 'pagine' && $r['slug'] === $home) ? '/' : '/' . $r['slug'] . '/');
                $out[] = $r;
            }
        } catch (Throwable $e) { error_log('seo_c_righe_pubblicate: ' . $e->getMessage()); }
    }
    return $out;
}

/** Quanti mesi interi fra una data e oggi. */
function seo_c_mesi_fa(string $data): int {
    $t = strtotime($data);
    if (!$t) return 0;
    $a = (int)date('Y') * 12 + (int)date('n'); $b = (int)date('Y', $t) * 12 + (int)date('n', $t);
    return max(0, $a - $b - ((int)date('j') < (int)date('j', $t) ? 1 : 0));
}

/**
 * I clic per pagina da Search Console negli ultimi 28 giorni e nei 28 prima (cache di un giorno, seo_c_gsc_clic). Solo con il
 * service account; senza, o con un errore, null. $forza rifà la richiesta.
 */
function seo_c_gsc_clic(bool $forza = false): ?array {
    $cache = json_decode((string)get_setting('seo_c_gsc_clic', ''), true);
    if (!$forza && is_array($cache) && ($cache['quando'] ?? 0) > time() - 86400 && is_array($cache['pagine'] ?? null)) return $cache['pagine'];
    if (!function_exists('seo_google_sa') || !seo_google_sa()) return is_array($cache['pagine'] ?? null) ? $cache['pagine'] : null;
    $fine = date('Y-m-d', strtotime('-3 days'));
    $periodi = ['dopo' => [date('Y-m-d', strtotime('-27 days', strtotime($fine))), $fine], 'prima' => [date('Y-m-d', strtotime('-55 days', strtotime($fine))), date('Y-m-d', strtotime('-28 days', strtotime($fine)))]];
    $pagine = [];
    foreach ($periodi as $quale => [$da, $a]) {
        $r = seo_google_chiama(SEO_GSC_API . rawurlencode(seo_gsc_proprieta()) . '/searchAnalytics/query', [SEO_AMBITO_GSC], 'POST',
            ['startDate' => $da, 'endDate' => $a, 'dimensions' => ['page'], 'rowLimit' => 1000, 'dataState' => 'all'], 15);
        if (isset($r['errore'])) return null;
        foreach ($r['dati']['rows'] ?? [] as $x) {
            $p = (string)parse_url((string)($x['keys'][0] ?? ''), PHP_URL_PATH);
            if ($p === '') continue;
            $pagine[$p][$quale] = (int)($x['clicks'] ?? 0) + (int)($pagine[$p][$quale] ?? 0);
        }
    }
    save_setting('seo_c_gsc_clic', json_encode(['quando' => time(), 'pagine' => $pagine], JSON_UNESCAPED_SLASHES));
    return $pagine;
}

/**
 * I contenuti da aggiornare: [chiave "tipo:id" => [motivi in parole]]. Motivi: non aggiornato da più di 12 mesi (data di modifica
 * vera, o di uscita), un anno passato nel titolo, clic in calo del 30% o più rispetto ai 28 giorni prima (con Search Console,
 * almeno 10 clic prima). I link esterni rotti stanno nella versione D (salute dei link).
 */
function seo_c_da_aggiornare(?array $clic = null): array {
    $out = [];
    $annoOra = (int)date('Y');
    $base = rtrim((string)parse_url(SITO_URL, PHP_URL_PATH), '/');
    // 2.65.0: i link esterni rotti trovati dall'ultimo controllo di SEO e AEO > Salute dei link (includes/seo-link-salute.php)
    $rotti = [];
    if (get_setting('seo_link_esterni', '') !== '' && is_file(__DIR__ . '/seo-link-salute.php')) { require_once __DIR__ . '/seo-link-salute.php'; if (function_exists('sl_esterni_rotti_per_pagina')) $rotti = sl_esterni_rotti_per_pagina(); }
    foreach (seo_c_righe_pubblicate() as $r) {
        $motivi = [];
        if (!empty($rotti[$r['percorso']])) $motivi[] = $rotti[$r['percorso']] === 1 ? 'un link esterno non funziona più' : $rotti[$r['percorso']] . ' link esterni non funzionano più';
        $mod = $r['modificato_il'] && $r['modificato_il'] > $r['uscita'] ? (string)$r['modificato_il'] : (string)$r['uscita'];
        $mesi = seo_c_mesi_fa($mod);
        if ($mesi >= SEO_C_MESI_VECCHIO) $motivi[] = 'non aggiornato da ' . $mesi . ' mesi (ultima modifica il ' . date('d/m/Y', strtotime($mod)) . ')';
        if (preg_match_all('/\b(19[9]\d|20\d\d)\b/', (string)$r['title'], $mm)) {
            $vecchi = array_values(array_unique(array_filter(array_map('intval', $mm[1]), fn($a) => $a < $annoOra)));
            if ($vecchi) $motivi[] = 'nel titolo c\'è un anno passato (' . implode(', ', $vecchi) . ')';
        }
        if (is_array($clic)) {
            $x = $clic[$base . $r['percorso']] ?? ($clic[$r['percorso']] ?? null);
            if ($x && ($x['prima'] ?? 0) >= 10) {
                $calo = (int)round((1 - ((int)($x['dopo'] ?? 0)) / max(1, (int)$x['prima'])) * 100);
                if ($calo >= SEO_C_CALO) $motivi[] = 'clic da Google in calo del ' . $calo . '% (da ' . (int)$x['prima'] . ' a ' . (int)($x['dopo'] ?? 0) . ' in 28 giorni)';
            }
        }
        if ($motivi) $out[$r['tipo'] . ':' . (int)$r['id']] = $motivi;
    }
    return $out;
}

/**
 * I contenuti che si fanno concorrenza: ['parola' => [coppie], 'simili' => [coppie]]. Una coppia: [a, b, motivo], dove a e b sono
 * [tipo, id, titolo, percorso]. Stessa parola chiave: uguale dopo la normalizzazione (minuscole, senza accenti). Testo molto simile:
 * somiglianza stimata delle impronte da SEO_C_SIMILE in su (fino a 60 coppie, le più simili prima).
 */
function seo_c_concorrenza(): array {
    $righe = seo_c_righe_pubblicate();
    $voce = fn($r) => ['tipo' => $r['tipo'], 'id' => (int)$r['id'], 'titolo' => (string)$r['title'], 'percorso' => (string)$r['percorso'], 'keyword' => (string)$r['keyword_target']];
    $parola = [];
    foreach ($righe as $r) {
        $k = function_exists('seo_norm') ? seo_norm((string)$r['keyword_target']) : mb_strtolower(trim((string)$r['keyword_target']));
        if ($k !== '') $parola[$k][] = $r;
    }
    $coppieP = [];
    foreach ($parola as $k => $gr) {
        if (count($gr) < 2) continue;
        for ($i = 0; $i < count($gr); $i++) for ($j = $i + 1; $j < count($gr); $j++) $coppieP[] = ['a' => $voce($gr[$i]), 'b' => $voce($gr[$j]), 'motivo' => 'stessa parola chiave: «' . trim((string)$gr[$i]['keyword_target']) . '»'];
    }
    // Testo molto simile: le impronte divise in 12 bande da 4 numeri; due contenuti con una banda uguale sono candidati.
    $candidati = [];
    $bande = [];
    foreach ($righe as $i => $r) {
        $imp = (string)$r['impronta_testo'];
        if (strlen($imp) !== SEO_C_MINHASH * 8) continue;
        for ($b = 0; $b < 12; $b++) $bande[$b . ':' . substr($imp, $b * 32, 32)][] = $i;
    }
    foreach ($bande as $gr) {
        if (count($gr) < 2 || count($gr) > 200) continue;
        for ($x = 0; $x < count($gr); $x++) for ($y = $x + 1; $y < count($gr); $y++) $candidati[min($gr[$x], $gr[$y]) . '-' . max($gr[$x], $gr[$y])] = [$gr[$x], $gr[$y]];
    }
    $coppieS = [];
    foreach ($candidati as [$i, $j]) {
        $s = seo_c_somiglianza((string)$righe[$i]['impronta_testo'], (string)$righe[$j]['impronta_testo']);
        if ($s >= SEO_C_SIMILE) $coppieS[] = ['a' => $voce($righe[$i]), 'b' => $voce($righe[$j]), 'motivo' => 'testo simile al ' . (int)round($s * 100) . '%', 'somiglianza' => $s];
    }
    usort($coppieS, fn($a, $b) => $b['somiglianza'] <=> $a['somiglianza']);
    return ['parola' => array_slice($coppieP, 0, 60), 'simili' => array_slice($coppieS, 0, 60)];
}

/**
 * "Unisci": il contenuto $da va nel cestino e il suo indirizzo porta a $verso con un 301. Solo fra contenuti pubblicati, mai la
 * home. Ritorna il messaggio. Lancia RuntimeException con un messaggio da mostrare.
 */
function seo_c_unisci(string $tipoDa, int $idDa, string $tipoVerso, int $idVerso): string {
    require_once __DIR__ . '/contenuti.php';
    if (!seo_c_tab($tipoDa) || !seo_c_tab($tipoVerso)) throw new RuntimeException('Tipo di contenuto sconosciuto.');
    if ($tipoDa === $tipoVerso && $idDa === $idVerso) throw new RuntimeException('Un contenuto non si unisce con sé stesso.');
    $da = contenuti_leggi($tipoDa, $idDa); $verso = contenuti_leggi($tipoVerso, $idVerso);
    if (!$da || !$verso || !empty($da['cestino']) || !empty($verso['cestino'])) throw new RuntimeException('Uno dei due contenuti non c\'è più (forse è già nel cestino): ricarica la pagina.');
    $pDa = contenuti_percorso($tipoDa, $da); $pVerso = contenuti_percorso($tipoVerso, $verso);
    if ($pDa === '/') throw new RuntimeException('La home non si unisce a un altro contenuto: unisci l\'altro alla home.');
    if (contenuti_stato($tipoVerso, $verso) !== 'pubblicato') throw new RuntimeException('Il contenuto che resta deve essere pubblicato.');
    contenuti_cestina($tipoDa, [$idDa]);
    contenuti_redirect($pDa, $pVerso);
    return '«' . $da['title'] . '» è nel cestino e il suo indirizzo ' . $pDa . ' porta a «' . $verso['title'] . '» (' . $pVerso . '). Se qualcosa di quel testo serve, copialo dal cestino nell\'altro.';
}

/** La parola chiave di un contenuto, dalla Tabella SEO (Cambia parola chiave). */
function seo_c_parola_salva(string $tipo, int $id, string $parola): void {
    $tab = seo_c_tab($tipo);
    if ($tab === '') throw new RuntimeException('Tipo di contenuto sconosciuto.');
    $parola = mb_substr(trim(str_replace(["\r", "\n"], ' ', strip_tags($parola))), 0, 255);
    if (function_exists('sito_senza_4byte')) $parola = sito_senza_4byte($parola);
    $st = db()->prepare('UPDATE ' . tbl($tab) . ' SET keyword_target = ? WHERE id = ? AND cestino IS NULL');
    $st->execute([$parola, $id]);
}
