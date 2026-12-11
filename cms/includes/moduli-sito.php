<?php
/**
 * 3.9.0: i moduli personalizzati del sito (moduli/<nome>/modulo.php), visti dal pannello. Richiesta di Danilo: "come faccio a
 * sapere che c'è un modulo personalizzato e soprattutto cosa fa?"
 *
 * Un modulo personalizzato è codice scritto apposta per un sito (non arriva con plumeCMS e gli aggiornamenti non lo toccano).
 * Qui si legge tutto quello che serve per capire cosa fa:
 *  - quello che dichiara il suo manifesto (il file modulo.php ritorna un array, cms_moduli() in includes/cms.php): nome,
 *    versione, descrizione, autore, pagine del pannello, voci del menu, tipi di contenuto, widget, filtri ed eventi (le parti
 *    del sito in cui entra in gioco), passi del cron, impostazioni;
 *  - quello che si vede leggendo i suoi file, senza eseguirli: tabelle del database, file del CMS che usa, addon che chiama,
 *    estensioni di PHP, siti esterni a cui si collega, peso e data dei file;
 *  - dove è usato: le pagine, gli articoli e i modelli che contengono i suoi widget;
 *  - gli ultimi errori del registro di PHP che vengono dai suoi file.
 *
 * Ferma e Riaccendi: il file moduli/<nome>/DISATTIVO (cms_moduli() salta un modulo che lo ha, da sempre). Il file dice chi l'ha
 * fermato e quando. Fermo, il modulo non gira: il sito si vede senza di lui, i suoi dati restano.
 * Elimina: prima una copia zip della cartella in aggiornamenti/moduli-tolti/ (si scarica e si rimette dal pannello), poi la
 * cartella si cancella. Le tabelle del database restano: le toglie solo chi sa cosa sono.
 *
 * moduli/plume-motore è il "ponte" degli aggiornamenti della 2.41.1, non un modulo del sito: qui non compare e non ferma gli
 * aggiornamenti automatici (versione_installabile_qui() in includes/versione-nuova.php).
 */

const MODULI_SITO_PONTE = 'plume-motore';
const MODULI_SITO_FILE_MAX = 400;        // file letti per l'analisi (oltre, l'analisi lo dice)
const MODULI_SITO_BYTE_MAX = 2097152;    // un file più grande di 2 MB non si legge per l'analisi

/** La cartella dei moduli del sito. */
function moduli_sito_dir(): string {
    return cms_radice() . '/moduli';
}

/** Un nome di modulo valido (le stesse regole di cms_moduli()). */
function moduli_sito_nome_ok(string $n): bool {
    return (bool)preg_match('/^[a-z][a-z0-9_-]{0,60}$/D', $n) && $n !== MODULI_SITO_PONTE;
}

/** I nomi dei moduli personalizzati presenti (accesi o fermi), in ordine alfabetico. */
function moduli_sito_nomi(): array {
    $out = [];
    foreach (glob(moduli_sito_dir() . '/*/modulo.php') ?: [] as $f) {
        $n = basename(dirname($f));
        if (moduli_sito_nome_ok($n) && !is_link(dirname($f))) $out[] = $n;
    }
    sort($out);
    return $out;
}

/** Quanti moduli personalizzati ci sono. Usato dal menu e dalla dashboard: legge solo i nomi delle cartelle. */
function moduli_sito_conta(): int {
    return count(moduli_sito_nomi());
}

/** Il modulo è fermo? Ritorna i dati del file DISATTIVO (chi, quando) o null se gira. */
function moduli_sito_fermo(string $nome): ?array {
    $f = moduli_sito_dir() . '/' . $nome . '/DISATTIVO';
    if (!is_file($f)) return null;
    $d = json_decode((string)@file_get_contents($f), true);
    return is_array($d) ? $d + ['chi' => '', 'quando' => 0] : ['chi' => '', 'quando' => (int)@filemtime($f)];
}

/** Ferma (true) o riaccende (false) un modulo. Ritorna un messaggio in parole. */
function moduli_sito_ferma(string $nome, bool $ferma, string $chi): string {
    if (!moduli_sito_nome_ok($nome) || !is_file(moduli_sito_dir() . '/' . $nome . '/modulo.php')) throw new InvalidArgumentException('Questo modulo non c\'è.');
    $f = moduli_sito_dir() . '/' . $nome . '/DISATTIVO';
    if ($ferma) {
        if (is_file($f)) return 'Il modulo era già fermo.';
        $ok = @file_put_contents($f, json_encode(['chi' => $chi, 'quando' => time()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        if ($ok === false) throw new RuntimeException('Non riesco a scrivere nella cartella del modulo: controlla i permessi della cartella moduli/' . $nome . '.');
    } else {
        if (!is_file($f)) return 'Il modulo era già acceso.';
        if (!@unlink($f)) throw new RuntimeException('Non riesco a togliere il file DISATTIVO dalla cartella moduli/' . $nome . ': controlla i permessi.');
    }
    moduli_sito_dopo_cambio();
    return $ferma ? 'fermo' : 'acceso';
}

/** Dopo un cambio: le pagine pronte si rifanno (il sito deve vedersi subito senza il modulo, o di nuovo con lui). */
function moduli_sito_dopo_cambio(): void {
    if (function_exists('opcache_reset')) @opcache_reset();
    $pp = __DIR__ . '/pagine-pronte.php';
    if (is_file($pp)) { require_once $pp; if (function_exists('pp_svuota')) pp_svuota('moduli personalizzati'); }
}

/** La cartella delle copie dei moduli eliminati (dentro aggiornamenti/, che il server web non serve). */
function moduli_sito_copie_dir(): string {
    $d = cms_radice() . '/aggiornamenti/moduli-tolti';
    if (!is_dir($d)) @mkdir($d, 0755, true);
    if (is_dir($d) && !is_file($d . '/.htaccess')) @file_put_contents($d . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
    return $d;
}

/** Le copie dei moduli eliminati: [['file' => nome.zip, 'modulo' => ..., 'quando' => ts, 'byte' => n]], la più nuova in cima. */
function moduli_sito_copie(): array {
    $out = [];
    foreach (glob(moduli_sito_copie_dir() . '/*.zip') ?: [] as $f) {
        if (!preg_match('/^([a-z][a-z0-9_-]{0,60})-(\d{8}-\d{6})\.zip$/D', basename($f), $m)) continue;
        $out[] = ['file' => basename($f), 'modulo' => $m[1], 'quando' => (int)filemtime($f), 'byte' => (int)filesize($f)];
    }
    usort($out, fn($a, $b) => $b['quando'] <=> $a['quando']);
    return $out;
}

/** Elimina un modulo: copia zip della cartella, poi la cartella via. Ritorna il nome della copia. */
function moduli_sito_elimina(string $nome): string {
    if (!moduli_sito_nome_ok($nome)) throw new InvalidArgumentException('Questo modulo non c\'è.');
    $dir = moduli_sito_dir() . '/' . $nome;
    if (!is_dir($dir) || is_link($dir) || !is_file($dir . '/modulo.php')) throw new InvalidArgumentException('Questo modulo non c\'è.');
    if (!class_exists('ZipArchive')) throw new RuntimeException('Su questo server manca la libreria zip: senza copia di sicurezza il modulo non si elimina.');
    $zipNome = $nome . '-' . date('Ymd-His') . '.zip';
    $zipFile = moduli_sito_copie_dir() . '/' . $zipNome;
    $z = new ZipArchive();
    if ($z->open($zipFile, ZipArchive::CREATE | ZipArchive::EXCL) !== true) throw new RuntimeException('Non riesco a fare la copia di sicurezza in aggiornamenti/moduli-tolti: il modulo non è stato eliminato.');
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($it as $f) {
        if ($f->isLink()) continue;
        $rel = $nome . '/' . str_replace('\\', '/', substr($f->getPathname(), strlen($dir) + 1));
        if ($f->isDir()) $z->addEmptyDir($rel); else $z->addFile($f->getPathname(), $rel);
    }
    if (!$z->close() || !is_file($zipFile) || filesize($zipFile) === 0) { @unlink($zipFile); throw new RuntimeException('La copia di sicurezza non è riuscita: il modulo non è stato eliminato.'); }
    if (!cms_cancella_cartella($dir)) throw new RuntimeException('La copia c\'è (' . $zipNome . '), ma alcuni file del modulo non si sono cancellati: controlla i permessi della cartella moduli/' . $nome . '.');
    moduli_sito_dopo_cambio();
    return $zipNome;
}

/** Rimette un modulo da una sua copia. Il modulo rientra fermo: lo riaccende la persona, dopo averlo guardato. */
function moduli_sito_rimetti(string $zipNome): string {
    if (!preg_match('/^([a-z][a-z0-9_-]{0,60})-\d{8}-\d{6}\.zip$/D', $zipNome, $m) || !moduli_sito_nome_ok($m[1])) throw new InvalidArgumentException('Copia non valida.');
    $nome = $m[1];
    $zipFile = moduli_sito_copie_dir() . '/' . $zipNome;
    if (!is_file($zipFile)) throw new InvalidArgumentException('Questa copia non c\'è più.');
    $dir = moduli_sito_dir() . '/' . $nome;
    if (file_exists($dir)) throw new RuntimeException('C\'è già un modulo che si chiama «' . $nome . '»: per rimettere la copia, prima elimina quello.');
    $z = new ZipArchive();
    if ($z->open($zipFile) !== true) throw new RuntimeException('La copia non si apre.');
    $voci = [];
    for ($i = 0; $i < $z->numFiles; $i++) {
        $n = (string)$z->getNameIndex($i);
        if ($n === '' || str_contains($n, '\\') || str_contains($n, "\0") || !str_starts_with($n, $nome . '/') || preg_match('~(^|/)\.\.(/|$)~', $n)) {
            $z->close(); throw new RuntimeException('La copia contiene un percorso non valido: non la rimetto.');
        }
        // il segno DISATTIVO lo scrive il pannello: una voce della copia con quel nome (file o cartella) non entra
        if (preg_match('~^[^/]+/DISATTIVO(/|$)~', $n)) continue;
        $voci[] = $n;
    }
    if (!in_array($nome . '/modulo.php', $voci, true)) { $z->close(); throw new RuntimeException('Nella copia manca modulo.php.'); }
    if (!@mkdir($dir, 0755, true)) { $z->close(); throw new RuntimeException('Non riesco a creare la cartella moduli/' . $nome . '.'); }
    @file_put_contents($dir . '/DISATTIVO', json_encode(['chi' => 'rimesso da una copia', 'quando' => time()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    foreach ($voci as $n) {
        $dest = moduli_sito_dir() . '/' . $n;
        if (str_ends_with($n, '/')) { if (!is_dir($dest)) @mkdir($dest, 0755, true); continue; }
        if (!is_dir(dirname($dest))) @mkdir(dirname($dest), 0755, true);
        $dati = $z->getFromName($n);
        if ($dati === false || @file_put_contents($dest, $dati) === false) { $z->close(); throw new RuntimeException('Non riesco a scrivere ' . $n . '.'); }
        @chmod($dest, 0644);
    }
    $z->close();
    if (!is_file($dir . '/DISATTIVO') && @file_put_contents($dir . '/DISATTIVO', json_encode(['chi' => 'rimesso da una copia', 'quando' => time()])) === false) {
        cms_cancella_cartella($dir); // senza il segno il modulo partirebbe acceso: meglio non rimetterlo
        throw new RuntimeException('Non riesco a scrivere il segno che tiene fermo il modulo: non l\'ho rimesso.');
    }
    moduli_sito_dopo_cambio();
    return $nome;
}

// ------------------------------------------------------------
// Cosa fa un modulo
// ------------------------------------------------------------

/** I filtri e gli eventi del nucleo che un modulo può usare, detti in parole (le parti del sito in cui entra in gioco). */
function moduli_sito_ganci(): array {
    return [
        'sito_percorso' => 'Indirizzi pubblici suoi: risponde a pagine del sito che il CMS non conosce',
        'sito_html_contenuto' => 'Cambia il testo delle pagine e degli articoli prima che escano',
        'sito_contenuto' => 'Cambia i dati di una pagina o di un articolo prima che si mostri',
        'sito_contenuti' => 'Cambia gli elenchi di articoli e pagine del sito',
        'sito_menu' => 'Cambia il menu del sito',
        'sito_mappa' => 'Aggiunge o cambia indirizzi nella mappa del sito',
        'sito_query' => 'Cambia le ricerche nel database del sito',
        'sito_genere' => 'Decide il tipo di pagina (per i dati per Google)',
        'sito_piede_script' => 'Aggiunge script in fondo a ogni pagina del sito',
        'sito_pagina_servita' => 'Guarda o cambia ogni pagina appena servita',
        'testata_fissa' => 'Disegna l\'header e il footer del sito al posto di quelli del CMS',
        'vista_home' => 'Disegna la home del sito',
        'sitemap_voci' => 'Aggiunge indirizzi alla sitemap per Google',
        'jsonld_about' => 'Aggiunge dati per Google (JSON-LD)',
        'llms_intestazione' => 'Cambia il file llms.txt per le intelligenze artificiali',
        'llms_servizi' => 'Aggiunge servizi al file llms.txt',
        'modulo_html' => 'Disegna moduli (form) suoi nelle pagine',
        'moduli_disponibili' => 'Aggiunge moduli (form) che si possono mettere nelle pagine',
        'pagina_moduli' => 'Aggiunge pagine fatte da lui',
        'modulo_inviato' => 'Fa qualcosa quando qualcuno compila un form',
        'newsletter_confermata' => 'Fa qualcosa quando qualcuno conferma l\'iscrizione alla newsletter',
        'dashboard_riquadri' => 'Aggiunge riquadri alla dashboard',
        'dashboard_avvisi' => 'Aggiunge avvisi alla dashboard',
        'dashboard_numeri' => 'Aggiunge numeri alla dashboard',
        'scheda_riquadri' => 'Aggiunge riquadri nella scheda di pagine e articoli',
        'scheda_salvata' => 'Fa qualcosa quando si salva una pagina o un articolo',
        'menu_partenza' => 'Cambia il menu di partenza',
        'modelli_partenza' => 'Cambia header e footer di partenza',
        'design_predefiniti' => 'Cambia i colori e i caratteri di partenza',
        'seo_predefiniti' => 'Cambia le impostazioni SEO di partenza',
        'contenuto_riservato' => 'Decide chi può vedere certi contenuti',
        'categorie_protette' => 'Protegge alcune categorie',
        'categorie_noindex' => 'Toglie alcune categorie da Google',
        'blog_filtri' => 'Cambia l\'elenco del blog',
        'contenuti_elenco' => 'Cambia gli elenchi del pannello',
        'editor_albero_articolo' => 'Cambia gli articoli nuovi dell\'editor',
        'editor_albero_home' => 'Cambia la home nuova dell\'editor',
        'csp_pannello_sorgenti' => 'Permette al pannello di caricare file da altri siti',
        'csp_pannello_inline' => 'Permette script scritti dentro le pagine del pannello',
        'utenti_ruoli' => 'Aggiunge ruoli agli utenti',
        'redattore_pagine' => 'Cambia le pagine del pannello che il redattore può aprire',
        'pannello_fuori' => 'Manda certi utenti fuori dal pannello',
        'collegamenti_sito' => 'Aggiunge voci a "Scegli dal sito"',
        'social_testi' => 'Cambia i testi per i social',
        'uscita_host' => 'Cambia i siti verso cui il sito può collegarsi',
        'importa_contenuto' => 'Cambia i contenuti che arrivano dai pacchetti',
        'automazioni_azioni' => 'Aggiunge azioni alle automazioni della newsletter',
        'automazioni_inneschi' => 'Aggiunge inneschi alle automazioni della newsletter',
        'segmenti_campi' => 'Aggiunge campi ai segmenti dei contatti',
    ];
}

/** Il manifesto di un modulo: dal CMS se è acceso, altrimenti letto dal file (senza eseguirlo) per i campi di testo. */
function moduli_sito_manifesto(string $nome): array {
    if (!moduli_sito_fermo($nome) && ($m = cms_modulo($nome)) && empty($m['addon'])) return $m + ['_letto' => 'acceso'];
    $txt = (string)@file_get_contents(moduli_sito_dir() . '/' . $nome . '/modulo.php');
    $m = ['nome' => $nome, '_letto' => 'file'];
    foreach (['etichetta', 'versione', 'descrizione', 'autore'] as $k) {
        if (preg_match("/['\"]" . $k . "['\"]\s*=>\s*'((?:[^'\\\\]|\\\\.)*)'/s", $txt, $x)) $m[$k] = stripcslashes($x[1]);
        elseif (preg_match("/['\"]" . $k . "['\"]\s*=>\s*\"((?:[^\"\\\\]|\\\\.)*)\"/s", $txt, $x)) $m[$k] = stripcslashes($x[1]);
    }
    foreach (['filtri', 'eventi', 'pannello', 'menu', 'tipi_contenuto', 'widget', 'cron', 'cron_spesso', 'impostazioni', 'azioni', 'installa'] as $k) {
        if (preg_match("/['\"]" . $k . "['\"]\s*=>/", $txt)) $m['_chiavi'][] = $k;
    }
    if (preg_match_all("/['\"]([a-z][a-z0-9_]{2,40})['\"]\s*=>\s*(?:function|fn|static\s+function|'[a-z_][a-z0-9_]*'|\[)/", $txt, $x)) $m['_ganci_letti'] = array_values(array_unique($x[1]));
    return $m;
}

/** I file del modulo: elenco, quanti, peso, ultima modifica. */
function moduli_sito_file(string $nome): array {
    $dir = moduli_sito_dir() . '/' . $nome;
    $out = ['n' => 0, 'php' => 0, 'byte' => 0, 'ultima' => 0, 'elenco' => [], 'troppi' => false];
    if (!is_dir($dir)) return $out;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile() || $f->isLink()) continue;
        $out['n']++;
        $out['byte'] += (int)$f->getSize();
        $out['ultima'] = max($out['ultima'], (int)$f->getMTime());
        if (strtolower($f->getExtension()) === 'php') $out['php']++;
        if (count($out['elenco']) < MODULI_SITO_FILE_MAX) $out['elenco'][] = $f->getPathname(); else $out['troppi'] = true;
    }
    return $out;
}

/** Quello che si vede leggendo i file del modulo, senza eseguirli. */
function moduli_sito_analisi(string $nome, array $file): array {
    $a = ['tabelle' => [], 'nucleo' => [], 'addon' => [], 'estensioni' => [], 'siti' => [], 'widget' => [], 'impostazioni_lette' => []];
    // le estensioni di PHP che il codice usa (regex: "exec(" da solo non deve prendere db()->exec())
    $est = ['/\\bcurl_[a-z]+\\s*\\(/' => 'cURL (collegamenti ad altri siti)', '/\\bimage(?:create|webp|png|jpeg)[a-z]*\\s*\\(/' => 'GD (immagini)',
        '/\\bZipArchive\\b/' => 'zip', '/\\bsodium_[a-z_]+\\s*\\(/' => 'sodium (cifratura)', '/\\bopenssl_[a-z_]+\\s*\\(/' => 'OpenSSL (cifratura)',
        '/\\b(?:DOMDocument|simplexml_[a-z_]+)\\b/' => 'XML', '/\\biconv\\s*\\(/' => 'iconv', '/\\bImagick\\b/' => 'Imagick (immagini)',
        '/(?<![\\w>:$])mail\\s*\\(/' => 'posta del server', '/\\b(?:socket_[a-z_]+|fsockopen)\\s*\\(/' => 'socket',
        '/(?<![\\w>:$])(?:exec|shell_exec|system|passthru|proc_open|popen)\\s*\\(/' => 'comandi del server'];
    $mio = moduli_sito_dir() . '/' . $nome;
    foreach ($file['elenco'] as $f) {
        if (!preg_match('/\.(php|js|inc)$/i', $f) || filesize($f) > MODULI_SITO_BYTE_MAX) continue;
        $t = (string)@file_get_contents($f);
        if (preg_match_all("/tbl\(\s*['\"]([a-z][a-z0-9_]{0,60})['\"]/", $t, $x)) foreach ($x[1] as $v) $a['tabelle'][$v] = true;
        // i file del CMS: includes/<file>.php che non è un file del modulo stesso (moduli/<nome>/includes/...)
        if (preg_match_all('~includes/([a-z0-9_-]+\.php)~', $t, $x)) foreach ($x[1] as $v) if (!is_file($mio . '/includes/' . $v)) $a['nucleo'][$v] = true;
        if (preg_match_all("/cms_modulo(?:_dir|_url)?\(\s*['\"]([a-z][a-z0-9_-]{0,40})['\"]/", $t, $x)) foreach ($x[1] as $v) if ($v !== $nome) $a['addon'][$v] = true;
        if (preg_match_all("~https?://([a-z0-9][a-z0-9.-]{2,120}\.[a-z]{2,})~i", $t, $x)) foreach ($x[1] as $v) {
            $v = strtolower($v);
            if (!preg_match('/(^|\.)(w3\.org|schema\.org|example\.(com|org|it)|php\.net|ogp\.me|purl\.org|xmlns\.com)$/', $v)) $a['siti'][$v] = true;
        }
        if (preg_match_all("/editor_registra_widget\(\s*['\"]([a-z][a-z0-9_]{1,40})['\"]/", $t, $x)) foreach ($x[1] as $v) $a['widget'][$v] = true;
        if (preg_match_all("/(?:get_setting|cms_impostazione)\(\s*['\"]([a-z][a-z0-9_]{1,60})['\"]/", $t, $x)) foreach ($x[1] as $v) $a['impostazioni_lette'][$v] = true;
        foreach ($est as $re => $etichetta) if (preg_match($re, $t)) $a['estensioni'][$etichetta] = true;
    }
    foreach ($a as $k => $v) { $a[$k] = array_keys($v); sort($a[$k]); }
    $a['nucleo_mancanti'] = array_values(array_filter($a['nucleo'], fn($f) => !is_file(__DIR__ . '/' . $f)));
    return $a;
}

/** Le tabelle del modulo nel database, con quante righe hanno (solo quelle che esistono). */
function moduli_sito_tabelle(array $nomi): array {
    $out = [];
    foreach ($nomi as $n) {
        try {
            $t = trim(tbl($n), '`');
            $e = db()->prepare('SELECT TABLE_ROWS FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
            $e->execute([$t]);
            $r = $e->fetchColumn();
            if ($r === false) continue;
            $c = (int)db()->query('SELECT COUNT(*) FROM ' . tbl($n))->fetchColumn();
            $out[] = ['nome' => $n, 'righe' => $c];
        } catch (Throwable $e) { /* una tabella che non si legge non ferma la pagina */ }
    }
    return $out;
}

/** Dove sono usati i widget del modulo: pagine, articoli e modelli (header, footer, popup) che li contengono. */
function moduli_sito_uso_widget(array $widget): array {
    $out = [];
    if (!$widget) return $out;
    $fonti = [['pages', 'Pagina', 'title'], ['articles', 'Articolo', 'title'], ['modelli', 'Modello', 'nome']];
    foreach ($fonti as [$tab, $tipo, $titolo]) {
        try {
            $cond = []; $par = [];
            foreach ($widget as $w) { $cond[] = '(struttura LIKE ? OR struttura_bozza LIKE ?)'; $par[] = '%"tipo":"' . $w . '"%'; $par[] = '%"tipo":"' . $w . '"%'; }
            $q = db()->prepare("SELECT id, `$titolo` AS t FROM " . tbl($tab) . ' WHERE ' . implode(' OR ', $cond) . ' LIMIT 50');
            $q->execute($par);
            foreach ($q->fetchAll() as $r) $out[] = ['tipo' => $tipo, 'id' => (int)$r['id'], 'titolo' => (string)$r['t'], 'tabella' => $tab];
        } catch (Throwable $e) { /* colonna o tabella assente in un sito vecchio */ }
    }
    return $out;
}

/** Gli ultimi errori del registro di PHP che vengono dai file del modulo (al massimo $max, i più recenti in fondo). */
function moduli_sito_errori(string $nome, int $max = 5): array {
    $out = [];
    foreach ([cms_radice() . '/logs/php-errori.log'] as $f) {
        if (!is_file($f)) continue;
        $dim = (int)filesize($f);
        $h = @fopen($f, 'rb');
        if (!$h) continue;
        if ($dim > 524288) fseek($h, -524288, SEEK_END);
        $testo = (string)stream_get_contents($h);
        fclose($h);
        foreach (explode("\n", $testo) as $r) {
            if (str_contains($r, '/moduli/' . $nome . '/') || str_contains($r, 'modulo ' . $nome . ' ')) $out[] = trim(str_replace(cms_radice(), '', $r));
        }
    }
    return array_slice($out, -$max);
}

/** Tutto su un modulo, per la sua pagina. */
function moduli_sito_scheda(string $nome): ?array {
    if (!in_array($nome, moduli_sito_nomi(), true)) return null;
    $m = moduli_sito_manifesto($nome);
    $file = moduli_sito_file($nome);
    $an = moduli_sito_analisi($nome, $file);
    // i widget: dal registro dell'editor se il modulo è acceso (con il nome che si vede nell'editor), altrimenti dai file
    $widget = [];
    foreach ($an['widget'] as $w) $widget[$w] = $w;
    if (function_exists('editor_definizioni')) {
        try { foreach (editor_definizioni() as $id => $d) if (($d['origine'] ?? '') === 'modulo:' . $nome) $widget[$id] = (string)($d['etichetta'] ?? $id); } catch (Throwable $e) {}
    }
    $ganci = [];
    $nomiGanci = moduli_sito_ganci();
    if ($m['_letto'] === 'acceso') {
        foreach ((array)($m['filtri'] ?? []) as $k => $v) $ganci[] = ['tipo' => 'filtro', 'nome' => (string)$k, 'detto' => $nomiGanci[$k] ?? ''];
        foreach ((array)($m['eventi'] ?? []) as $k => $v) $ganci[] = ['tipo' => 'evento', 'nome' => (string)$k, 'detto' => $nomiGanci[$k] ?? ''];
    } else {
        foreach ((array)($m['_ganci_letti'] ?? []) as $k) if (isset($nomiGanci[$k])) $ganci[] = ['tipo' => 'letto', 'nome' => $k, 'detto' => $nomiGanci[$k]];
    }
    $pannello = [];
    foreach ((array)($m['pannello'] ?? []) as $k => $v) $pannello[] = (string)$k;
    $menu = [];
    foreach ((array)($m['menu'] ?? []) as $v) if (is_array($v)) $menu[] = (string)($v['nome'] ?? '') . (!empty($v['gruppo']) ? ' (dentro ' . $v['gruppo'] . ')' : '');
    $tipi = [];
    foreach ((array)($m['tipi_contenuto'] ?? []) as $k => $v) $tipi[] = is_array($v) ? (string)($v['etichetta'] ?? $v['etichette']['plurale'] ?? $k) : (string)$k;
    return [
        'nome' => $nome,
        'etichetta' => (string)($m['etichetta'] ?? ucfirst($nome)),
        'versione' => (string)($m['versione'] ?? ''),
        'descrizione' => trim((string)($m['descrizione'] ?? '')),
        'autore' => (string)($m['autore'] ?? ''),
        'richiede' => is_array($m['richiede'] ?? null) ? $m['richiede'] : [],
        'letto' => $m['_letto'],
        'chiavi_lette' => (array)($m['_chiavi'] ?? []),
        'fermo' => moduli_sito_fermo($nome),
        'file' => $file,
        'analisi' => $an,
        'widget' => $widget,
        'uso' => moduli_sito_uso_widget(array_keys($widget)),
        'ganci' => $ganci,
        'pannello' => $pannello,
        'menu' => array_values(array_filter($menu, fn($x) => $x !== '')),
        'tipi' => $tipi,
        'cron' => count((array)($m['cron'] ?? [])),
        'cron_spesso' => count((array)($m['cron_spesso'] ?? [])),
        'impostazioni' => array_keys((array)($m['impostazioni'] ?? [])),
        'azioni' => array_keys((array)($m['azioni'] ?? [])),
        'installa' => !empty($m['installa']) || in_array('installa', (array)($m['_chiavi'] ?? []), true),
        'tabelle' => moduli_sito_tabelle($an['tabelle']),
        'errori' => moduli_sito_errori($nome),
    ];
}

/** Un riassunto breve di una riga per l'elenco e la dashboard: "3 widget, 2 pagine del pannello, indirizzi pubblici". */
function moduli_sito_riassunto(array $s): string {
    $p = [];
    if ($s['widget']) $p[] = count($s['widget']) . ' widget';
    if ($s['pannello']) $p[] = count($s['pannello']) . (count($s['pannello']) === 1 ? ' pagina del pannello' : ' pagine del pannello');
    if ($s['tipi']) $p[] = count($s['tipi']) . (count($s['tipi']) === 1 ? ' tipo di contenuto' : ' tipi di contenuto');
    if ($s['ganci']) $p[] = count($s['ganci']) . (count($s['ganci']) === 1 ? ' aggancio al sito' : ' agganci al sito');
    if ($s['cron'] + $s['cron_spesso']) $p[] = 'lavori programmati';
    if ($s['tabelle']) $p[] = count($s['tabelle']) . (count($s['tabelle']) === 1 ? ' tabella' : ' tabelle');
    return $p ? implode(', ', $p) : 'nessuna parte dichiarata';
}

/** Il peso in parole. */
function moduli_sito_peso(int $b): string {
    if ($b < 1024) return $b . ' byte';
    if ($b < 1048576) return number_format($b / 1024, 0, ',', '.') . ' KB';
    return number_format($b / 1048576, 1, ',', '.') . ' MB';
}
