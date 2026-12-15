<?php
/**
 * 3.12.0 (richiesta di Danilo): il sito parte vuoto. L'installatore crea solo una home bianca, il menu Principale con la
 * Home, header e footer di partenza e lo stile predefinito (partenza_crea_base). Dalla dashboard l'amministratore può:
 * - caricare un sito di partenza (i kit di includes/kit-partenza.php, anche il sito su misura): pagine e articoli arrivano
 *   IN BOZZA, la home del kit va nella bozza della home, il menu del kit diventa un menu nuovo senza posizione. Il sito
 *   pubblico non cambia finché la persona non pubblica (partenza_carica);
 * - eliminare tutte le personalizzazioni: copia del sito, poi via tutto tranne l'utente che lo chiede, l'indirizzo e il
 *   nome del sito, la licenza, il collegamento a Hubble, gli aggiornamenti automatici, le copie e i registri di sicurezza;
 *   alla fine di nuovo la home bianca (partenza_azzera). Mai sulla console Hubble.
 */

require_once __DIR__ . '/kit-partenza.php';

/** Le impostazioni che restano dopo "Elimina tutte le personalizzazioni": l'identità del sito e la parte tecnica. */
const PARTENZA_TIENI = ['sito_url', 'pannello_url', 'sito_nome', 'sito_titolo', 'sito_descrizione', 'sito_lingua', 'home_descrizione',
    'autore_predefinito', 'pagina_home', 'pagina_blog', 'blog_nome', 'blog_titolo', 'blog_occhiello',
    'cms_versione_installata', 'installazione_id', 'installazioni_azzerate', 'file_controllo', 'versione_controllo_cache',
    'hubble', 'hubble_avviso', 'licenza_firmata', 'licenza_emessa_max', 'licenze_attesa', 'licenze_controllo', 'licenze_installazione',
    'sicurezza_cfg', 'sicurezza_hash_finto', 'moduli_segreto', 'menu_schema', 'modelli_schema', 'versioni_schema', 'versioni_migrate',
    'social_dati_vecchi'];

/** Le impostazioni tecniche per famiglia: impronte degli schemi, migrazioni già fatte, aggiornamenti automatici. */
const PARTENZA_TIENI_REGEX = '~(_schema$|_schema_impronta$|_impronta$|_migrat[ie]$|^aggiornamento_auto|^cms_|^hubble_)~';

/** Le tabelle che non si svuotano: i registri di sicurezza. Gli utenti e le impostazioni si filtrano a parte. */
const PARTENZA_TABELLE_TIENI = ['sicurezza_log', 'sicurezza_tentativi', 'sicurezza_token', 'sicurezza_csp', 'installazioni', 'installazioni_storico'];

/** L'albero della home bianca: il nome del sito e una frase. */
function partenza_home_albero(string $sito, string $descrizione): array {
    return [editor_sezione([
        editor_widget('titolo', ['testo' => $sito !== '' ? $sito : 'Il mio sito', 'livello' => 'h1', 'margine_sotto' => ['d' => 16]]),
        editor_widget('testo', ['contenuto' => '<p>' . htmlspecialchars($descrizione !== '' ? $descrizione : 'Il sito è in costruzione.', ENT_QUOTES, 'UTF-8') . '</p>', 'margine_sotto' => ['d' => 0]]),
    ], ['larghezza' => 'articolo', 'spazio_sopra' => ['d' => 96, 'm' => 56], 'spazio_sotto' => ['d' => 96, 'm' => 56]])];
}

/** Carica i file che servono per costruire pagine, menu e modelli. */
function partenza_carica_motori(): void {
    foreach (['contenuti', 'editor', 'form', 'menu-nav', 'modelli'] as $f) require_once __DIR__ . '/' . $f . '.php';
    if (is_file(__DIR__ . '/design.php')) require_once __DIR__ . '/design.php';
}

/**
 * Il sito vuoto: menu Principale con la sola Home, header e footer di partenza, stile predefinito, la home bianca pubblicata.
 * La usano l'installatore (database nuovo) e partenza_azzera (dopo aver svuotato). Ritorna le righe del resoconto.
 */
function partenza_crea_base(string $sito, string $descrizione, string $autore): array {
    partenza_carica_motori();
    $log = [];
    menu_installa(); modelli_installa();
    if ((int)db()->query('SELECT COUNT(*) FROM ' . tbl('menu'))->fetchColumn() === 0) menu_crea_di_partenza();
    // Il sito vuoto non ha la pagina Blog: nel menu solo la Home.
    if ($m = menu_per_posizione('principale')) {
        menu_salva((int)$m['id'], (string)$m['nome'], 'principale', [['id' => menu_id_voce(), 'etichetta' => 'Home', 'tipo' => 'link', 'rif' => '', 'url' => '/', 'nuova' => false, 'classi' => '', 'figli' => []]]);
    }
    if ((int)db()->query('SELECT COUNT(*) FROM ' . tbl('modelli'))->fetchColumn() === 0) modelli_crea_di_partenza();
    $log[] = 'menu Principale, header e footer';
    if (function_exists('design_installa')) { design_installa(); $log[] = 'stile predefinito'; }
    $creati = [];
    if (contenuti_slug_libero('pagine', 'home', 0)) {
        $id = contenuti_salva('pagine', 0, ['title' => 'Home', 'slug' => 'home', 'stato' => 'pubblicato', 'data' => date('Y-m-d'), 'ora' => '00:00', 'contenuto' => '', 'robots' => 'index'], $autore);
        editor_salva($id, editor_valida(['elementi' => partenza_home_albero($sito, $descrizione)]), true, $autore, 'Pagina di partenza', 'pagine');
        $creati[] = ['t' => 'pagina', 'id' => $id, 'nome' => 'Home', 'slug' => 'home'];
        $log[] = 'pagina Home (bianca)';
    }
    foreach ($creati as $i => $c) $creati[$i]['impronta'] = (string)kit_impronta($c);
    // Il registro del kit (includes/kit-partenza.php) tiene la home bianca: i Primi passi capiscono quando la persona scrive.
    kit_prova_salva(['kit' => 'bianco', 'stato' => 'definitivo', 'dal' => date('Y-m-d H:i:s'), 'creati' => $creati, 'tenuti' => [], 'storia' => []]);
    return $log;
}

/** I siti di partenza che si possono caricare dalla dashboard: i kit, con "Vuoto" chiamato "Base". */
function partenza_elenco(): array {
    $k = kit_elenco();
    if (isset($k['vuoto'])) $k['vuoto'] = ['nome' => 'Base', 'descrizione' => 'Home di benvenuto, Chi sono, Blog e Contatti, con il form dei contatti.'] + $k['vuoto'];
    return $k;
}

/**
 * Carica un sito di partenza IN BOZZA. Niente si vede sul sito finché la persona non pubblica:
 * - pagine e articoli nuovi nascono in bozza; un indirizzo già usato non si tocca;
 * - la home del kit va nella bozza della home (si pubblica dall'editor), se la home non ha già una bozza sua;
 * - il menu del kit diventa un menu nuovo, senza posizione: si mette nell'header quando le pagine sono pubblicate.
 * Ritorna ['nome', 'pagine' => n, 'articoli' => n, 'home' => bool, 'menu' => nome, 'saltati' => [frasi]].
 */
function partenza_carica(string $kitId, string $autore): array {
    $tutti = partenza_elenco();
    if (!isset($tutti[$kitId])) throw new RuntimeException('Sito di partenza sconosciuto.');
    partenza_carica_motori();
    @set_time_limit(0);
    $nome = (string)$tutti[$kitId]['nome'];
    $r = kit_costruisci($kitId, (string)cms_impostazione('sito_nome', CMS_NOME), (string)cms_impostazione('sito_descrizione', ''), $autore,
        ['bozza' => true, 'menu_nome' => 'Menu del sito ' . $nome]);
    $out = ['nome' => $nome, 'pagine' => 0, 'articoli' => 0, 'home' => !empty($r['home_bozza']), 'menu' => (string)($r['menu_nome'] ?? ''), 'saltati' => []];
    foreach ($r['creati'] as $c) {
        if ($c['t'] === 'pagina') $out['pagine']++;
        if ($c['t'] === 'articolo') $out['articoli']++;
    }
    foreach ($r['saltati'] as [$tipo, $titolo, $slug]) {
        if ($slug === 'home') {
            if (empty($r['home_bozza'])) $out['saltati'][] = 'La home ha già una bozza tua: la home del sito ' . $nome . ' non è stata messa.';
            continue;
        }
        $out['saltati'][] = ($tipo === 'pagina' ? 'La pagina «' : 'L\'articolo «') . $titolo . '» non è stat' . ($tipo === 'pagina' ? 'a creata' : 'o creato') . ': all\'indirizzo /' . $slug . '/ c\'è già un contenuto tuo.';
    }
    if (function_exists('sicurezza_log')) sicurezza_log('kit', $autore, (int)($_SESSION['admin_user_id'] ?? 0), 'sito di partenza caricato in bozza: ' . $kitId);
    return $out;
}

/** La frase per la persona dopo partenza_carica(): cosa è nato in bozza e dove trovarlo. */
function partenza_frase(array $r): string {
    $p = (int)$r['pagine']; $a = (int)$r['articoli'];
    $f = 'Il sito ' . $r['nome'] . ' è caricato in bozza: ' . $p . ($p === 1 ? ' pagina' : ' pagine') . ' e ' . $a . ($a === 1 ? ' articolo' : ' articoli')
        . ' (Pagine e Articoli, scheda Bozze).';
    if (!empty($r['home'])) $f .= ' La home nuova è nella bozza della Home: la vedi nell\'editor e la pubblichi da lì.';
    if ($r['menu'] !== '') $f .= ' Il suo menu si chiama «' . $r['menu'] . '»: mettilo nell\'header quando le pagine sono pubblicate.';
    $f .= ' Il sito pubblico non è cambiato.';
    if ($r['saltati']) $f .= ' ' . implode(' ', $r['saltati']);
    return $f;
}

/** Sulla console Hubble l'eliminazione non si fa: cancellerebbe la console. */
function partenza_azzera_vietato(): bool {
    return function_exists('cms_hubble_console_qui') && cms_hubble_console_qui();
}

/** Cancella i file caricati (Media, file riservati, pagine pronte, fogli uniti), lasciando i file di protezione delle cartelle. */
function partenza_svuota_uploads(string $dir): int {
    $n = 0;
    if (!is_dir($dir)) return 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) {
        $nome = $f->getFilename();
        if ($f->isDir()) {
            // Le cartelle in cima restano (hanno il loro .htaccess); quelle dentro si tolgono se vuote.
            if (dirname($f->getPathname()) !== $dir) @rmdir($f->getPathname());
            continue;
        }
        if ($nome[0] === '.' || $nome === 'index.html' || $nome === 'index.php') continue;
        if (@unlink($f->getPathname())) $n++;
    }
    return $n;
}

/**
 * Elimina tutte le personalizzazioni. Prima una copia del sito (Impostazioni, Copia del sito), poi:
 * tutte le tabelle del sito svuotate tranne i registri di sicurezza; utenti tutti via tranne $utenteId; impostazioni via
 * tranne PARTENZA_TIENI e le tecniche; addon tutti spenti; file caricati via. Alla fine il sito vuoto (partenza_crea_base).
 * Ritorna ['copia' => nome dello zip, 'tabelle' => n, 'file' => n].
 */
function partenza_azzera(int $utenteId, string $autore): array {
    if (partenza_azzera_vietato()) throw new RuntimeException('Sulla console Hubble le personalizzazioni non si eliminano da qui.');
    if ($utenteId <= 0) throw new RuntimeException('Utente sconosciuto.');
    require_once __DIR__ . '/copia-sito.php';
    @set_time_limit(0);
    @ignore_user_abort(true);
    $copia = copia_crea('prima-di-azzerare');
    $pref = defined('DB_PREFIX') ? DB_PREFIX : '';
    $tabelle = db()->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
    $svuotate = 0;
    db()->exec('SET FOREIGN_KEY_CHECKS = 0');
    try {
        foreach ($tabelle as $t) {
            $t = (string)$t;
            if ($pref !== '' && !str_starts_with($t, $pref)) continue; // le tabelle di altri programmi nello stesso database
            $nome = substr($t, strlen($pref));
            if (preg_match('~^(rip|vec)[0-9a-f]{6}_~', $t) || in_array($nome, PARTENZA_TABELLE_TIENI, true) || str_starts_with($nome, 'hc_')) continue;
            $q = '`' . str_replace('`', '', $t) . '`';
            if ($nome === 'users') {
                db()->prepare('DELETE FROM ' . $q . ' WHERE id <> ?')->execute([$utenteId]);
            } elseif ($nome === 'settings') {
                $chiavi = db()->query('SELECT setting_key FROM ' . $q)->fetchAll(PDO::FETCH_COLUMN);
                $via = db()->prepare('DELETE FROM ' . $q . ' WHERE setting_key = ?');
                foreach ($chiavi as $k) {
                    $k = (string)$k;
                    if (in_array($k, PARTENZA_TIENI, true) || preg_match(PARTENZA_TIENI_REGEX, $k)) continue;
                    $via->execute([$k]);
                }
            } elseif ($nome === 'sicurezza_sessioni') {
                // Restano solo le sessioni di chi azzera; le colonne sono quelle di includes/sicurezza.php.
                try { db()->prepare('DELETE FROM ' . $q . ' WHERE utente_id <> ?')->execute([$utenteId]); } catch (Throwable $e) { db()->exec('DELETE FROM ' . $q); }
            } else {
                db()->exec('DELETE FROM ' . $q);
            }
            $svuotate++;
        }
    } finally {
        db()->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
    if (function_exists('addon_scrivi')) { try { addon_scrivi([]); } catch (Throwable $e) { error_log('partenza_azzera, addon: ' . $e->getMessage()); } }
    $file = partenza_svuota_uploads(cms_uploads_dir());
    if (!function_exists('pp_svuota') && is_file(__DIR__ . '/pagine-pronte.php')) require_once __DIR__ . '/pagine-pronte.php';
    if (function_exists('pp_svuota')) pp_svuota('personalizzazioni eliminate');
    $sito = (string)get_setting('sito_nome', CMS_NOME);
    $descr = (string)get_setting('sito_descrizione', '');
    partenza_crea_base($sito, $descr, $autore);
    save_setting('primi_passi', 'mostra');
    if (function_exists('sicurezza_log')) sicurezza_log('azzera', $autore, $utenteId, 'tutte le personalizzazioni eliminate: ' . $svuotate . ' tabelle, ' . $file . ' file; copia ' . $copia);
    return ['copia' => $copia, 'tabelle' => $svuotate, 'file' => $file];
}
