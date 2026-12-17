<?php
/**
 * Motore dei pacchetti di aggiornamento.
 *
 * Un pacchetto e uno zip con dentro un manifest.json, file da copiare sul
 * sito, file SQL da eseguire, redirect da creare, articoli e test in JSON.
 * Prima di applicarlo il motore fa uno snapshot (tutto il
 * database più i file che verranno sovrascritti). Se un passo fallisce,
 * ripristina lo snapshot da solo.
 *
 * Cartella di lavoro: aggiornamenti/ nella cartella del CMS (protetta da .htaccess)
 *   pacchetti/<id>.zip   il pacchetto caricato
 *   pacchetti/<id>.json  stato, log, date
 *   snapshot/<id>/       db.sql.gz, files/, meta.json
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/sito.php';

// Azioni che un pacchetto può chiedere per nome. Solo queste: un pacchetto non esegue codice a piacere.
// 'attiva-sito-nuovo' era il pacchetto del passaggio: ormai il sito legge sempre da qui.
// 'sito-pagine-e-stile' (1.2.3) non fa niente da sola: la mette il pacchetto di un sito (voci "pagine" ed "editor"),
// così un motore più vecchio, che quelle voci non le conosce e le salterebbe in silenzio, rifiuta il pacchetto.
// 3.15.0: 'solo-sito-ufficiale' la mette tools/consegna.py nel pacchetto unico (il CMS più le pagine, lo stile e il menu del sito
// di plumeCMS). Il motore lo accetta solo sul sito ufficiale (cms_sito_ufficiale_qui, controllo in agg_leggi_manifest); un motore
// fino alla 3.14.0 non conosce l'azione e rifiuta il pacchetto ovunque ("Azione sconosciuta"). Regola di Danilo, 17 dicembre 2026.
const AGG_AZIONI = ['attiva-sito-nuovo' => 'agg_azione_nulla', 'sito-pagine-e-stile' => 'agg_azione_sito', 'solo-sito-ufficiale' => 'agg_azione_solo_ufficiale'];
const AGG_SOLO_UFFICIALE = 'solo-sito-ufficiale';

/** Le azioni ammesse: quelle del nucleo più quelle dichiarate dai moduli (per esempio la conversione dei contenuti di un sito vecchio). */
function agg_azioni(): array {
    $a = AGG_AZIONI;
    foreach (cms_moduli_elenco('azioni') as $x) if (is_callable($x['valore'])) $a[(string)$x['chiave']] = $x['valore'];
    return $a;
}


function agg_azione_nulla(): string {
    sito_viste();
    return 'Niente da fare: il sito pubblico legge già da questo pannello.';
}

function agg_azione_sito(): string {
    return 'Motore pronto per le pagine e lo stile del pacchetto.';
}

/** 3.15.0: il pacchetto unico, applicato sul sito ufficiale (il controllo vero sta in agg_leggi_manifest). */
function agg_azione_solo_ufficiale(): string {
    return 'Pacchetto del sito ufficiale di plumeCMS: applicato sul sito ufficiale.';
}

/**
 * 3.15.0: il messaggio per chi carica il pacchetto unico su un sito che non è il sito ufficiale. Dice cosa caricare al suo posto.
 */
function agg_solo_ufficiale_messaggio(string $nome): string {
    $v = preg_match('/(\d+\.\d+\.\d+)/', $nome, $x) ? $x[1] : '';
    return 'Questo è il pacchetto unico del sito ufficiale di plumeCMS: porta anche le pagine, il menu e lo stile di quel sito e '
        . 'qui sostituirebbe i tuoi. Non si installa su questo sito. Per aggiornare plumeCMS qui carica '
        . ($v !== '' ? "plumecms-$v-aggiornamento.zip" : 'lo zip di aggiornamento (plumecms-<versione>-aggiornamento.zip)')
        . ' dalla pagina Download del sito ufficiale, oppure usa Installa ora nella dashboard.';
}

/** Gli ambiti dell'editor che un pacchetto può scrivere con la voce "editor" (quelli di Editor > Impostazioni, Importa). */
const AGG_EDITOR_AMBITI = ['stile', 'modelli', 'menu', 'temi'];

/** Le impostazioni del sito che un pacchetto può scrivere con la voce "impostazioni" (1.2.3): solo nome e descrizioni. */
const AGG_IMPOSTAZIONI = ['sito_nome', 'sito_titolo', 'sito_sottotitolo', 'sito_descrizione', 'home_descrizione'];

/**
 * 2.35.0: le impostazioni di SEO e AEO che un pacchetto può scrivere con la voce "seo" (gruppo => chiavi): nome del sito nei
 * titoli, descrizione generale, Organizzazione e Persona (solo nome e ruolo: niente dati personali), interruttori dei dati
 * strutturati. Tutto il resto di seo_config (verifiche, chiavi, codici di statistica, robots) un pacchetto non lo tocca.
 * La voce la conosce solo il motore dalla 2.35.0: un pacchetto che la usa si applica dopo l'aggiornamento del CMS
 * (tools/consegna.py fa due pacchetti).
 */
const AGG_SEO = [
    'titolo' => ['sito', 'sep'],
    'meta' => ['descrizione', 'og_immagine'],
    'org' => ['tipo', 'nome', 'nome_sito', 'logo', 'descrizione', 'lingua', 'area'],
    'persona' => ['nome', 'ruolo'],
    'schema' => ['website', 'searchaction', 'organization', 'person', 'faq', 'breadcrumb', 'article'],
];

const AGG_SNAPSHOT_DA_TENERE = 5;

// ------------------------------------------------------------
// Percorsi
// ------------------------------------------------------------

/** 2.41.1: la cartella del ponte del motore, come destinazione dei pacchetti (tools/motore-ponte/modulo.php). */
const AGG_PONTE = 'new/moduli/plume-motore';

function agg_dir(string $sub = ''): string {
    $base = dirname(__DIR__) . '/aggiornamenti';
    foreach (['', '/pacchetti', '/snapshot'] as $d) {
        if (!is_dir($base . $d)) @mkdir($base . $d, 0755, true);
    }
    $ht = $base . '/.htaccess';
    if (!file_exists($ht)) {
        @file_put_contents($ht, "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
    }
    return $base . ($sub ? '/' . trim($sub, '/') : '');
}

/** Radice del sito: la cartella del CMS, o quella sopra quando le immagini stanno fuori dal CMS. */
function agg_site_root(): string {
    // La radice del dominio. CMS nella radice (installazione nuova): la cartella del CMS. CMS in una sottocartella con le
    // immagini fuori (un CMS in /cms con le immagini nella radice del sito): la cartella sopra. CMS_RADICE_SITO la fissa.
    if (defined('CMS_RADICE_SITO')) return rtrim((string)CMS_RADICE_SITO, '/');
    return str_starts_with(cms_uploads_dir(), cms_radice() . '/') ? cms_radice() : dirname(cms_radice());
}

/**
 * Traduce una destinazione del manifest in un percorso assoluto.
 * Radici ammesse: uploads/ (la cartella delle immagini), new/ (la cartella del CMS), root/ (radice del sito).
 */
/** Cancella una cartella con tutto quello che contiene. */
function agg_rimuovi_cartella(string $dir): void {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    }
    @rmdir($dir);
}

/** Le estensioni che un pacchetto senza firma può scrivere nella radice del sito (root/): file che il server non esegue. */
const AGG_ROOT_STATICI = ['txt', 'xml', 'html', 'htm', 'ico', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'pdf', 'css', 'js', 'woff', 'woff2', 'json', 'webmanifest', 'map'];

/** I soli .htaccess che un pacchetto può scrivere. */
const AGG_HTACCESS_AMMESSI = ['root/.htaccess', 'new/.htaccess', 'uploads/.htaccess'];

function agg_dest_path(string $dest): string {
    $dest = str_replace('\\', '/', trim($dest));
    // Unici file nascosti ammessi: i .htaccess della radice del sito, della cartella del CMS e di quella delle immagini
    // (dalla 1.1.3: i divieti del CMS arrivano anche con un pacchetto). Nessun altro .htaccess, in nessuna sottocartella.
    if (in_array($dest, AGG_HTACCESS_AMMESSI, true)) $m = [$dest, strstr($dest, '/', true), '.htaccess'];
    elseif (!preg_match('~^(uploads|new|root)/([A-Za-z0-9_][A-Za-z0-9_./ -]*)$~', $dest, $m)) {
        throw new RuntimeException("Destinazione non ammessa: $dest");
    }
    foreach (explode('/', $m[2]) as $seg) {
        if ($seg === '..' || $seg === '' ) throw new RuntimeException("Destinazione non ammessa: $dest");
    }
    $rel = $m[2];
    switch ($m[1]) {
        case 'uploads': $base = cms_uploads_dir(); break;
        case 'new':
            if (str_starts_with($rel, 'aggiornamenti/') || $rel === 'includes/config.local.php') {
                throw new RuntimeException("Destinazione protetta: $dest");
            }
            $base = dirname(__DIR__); break;
        default: $base = agg_site_root();
    }
    return $base . '/' . $rel;
}

function agg_slugify(string $s): string {
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim($s, '-') ?: 'pacchetto';
}

function agg_fmt_bytes(int $b): string {
    if ($b > 1048576) return round($b / 1048576, 1) . ' MB';
    if ($b > 1024) return round($b / 1024) . ' KB';
    return $b . ' B';
}

// ------------------------------------------------------------
// Pacchetti
// ------------------------------------------------------------

// ------------------------------------------------------------
// 2.43.0: la firma dei pacchetti ufficiali di plumeCMS (Ed25519, docs-sviluppo/hubble-protocollo.md punto 7)
// ------------------------------------------------------------
// Nel manifest: "impronte_voci" ({nome nello zip: sha256}, ogni voce tranne manifest.json e le cartelle) e "firma_plume" (base64
// della firma Ed25519 dei byte del manifest senza firma_plume, scritto con chiavi ordinate, senza spazi, caratteri non ASCII com'è:
// json.dumps(sort_keys=True, separators=(',', ':'), ensure_ascii=False) di tools/firma_plume.py). Le chiavi pubbliche stanno in
// includes/firma-plume.php; senza quel file (solo nel secondo tempo del pacchetto che lo porta) vale la prima, qui sotto.
// I motori fino alla 2.42.0 non conoscono le due voci e le ignorano: nessuna è obbligatoria.
const AGG_FIRMA_PLUME_PRIMA = '6m76O9h2lw2jn9PkwwGFxgU1EePNV9iznyoME+jHSZQ=';

/** Le chiavi pubbliche accettate (byte). */
function agg_firma_plume_chiavi(): array {
    if (is_file(__DIR__ . '/firma-plume.php')) {
        require_once __DIR__ . '/firma-plume.php';
        if (function_exists('firma_plume_chiavi')) { $k = firma_plume_chiavi(); if ($k) return $k; }
    }
    $k = [base64_decode(AGG_FIRMA_PLUME_PRIMA)];
    if (defined('CMS_FIRMA_PLUME_PROVA') && is_string(CMS_FIRMA_PLUME_PROVA) && strlen((string)base64_decode(CMS_FIRMA_PLUME_PROVA, true)) === 32) $k[] = base64_decode(CMS_FIRMA_PLUME_PROVA, true);
    return $k;
}

/**
 * Il JSON canonico di un valore letto con json_decode() senza true (gli oggetti restano oggetti, anche vuoti): chiavi ordinate
 * per byte (per l'UTF-8 è lo stesso ordine dei caratteri di Python), niente spazi, niente barre o caratteri non ASCII protetti.
 */
function agg_firma_plume_json($v): string {
    if ($v instanceof stdClass) {
        $coppie = [];
        foreach (get_object_vars($v) as $k => $x) $coppie[(string)$k] = $x;
        uksort($coppie, 'strcmp');
        $parti = [];
        foreach ($coppie as $k => $x) $parti[] = agg_firma_plume_json((string)$k) . ':' . agg_firma_plume_json($x);
        return '{' . implode(',', $parti) . '}';
    }
    if (is_array($v)) return '[' . implode(',', array_map('agg_firma_plume_json', $v)) . ']';
    if (is_string($v)) {
        $j = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_LINE_TERMINATORS);
        if ($j === false) throw new RuntimeException('Il manifest contiene un testo non valido (UTF-8 rovinato).');
        return $j;
    }
    if (is_int($v)) return (string)$v;
    if (is_bool($v)) return $v ? 'true' : 'false';
    if ($v === null) return 'null';
    return (string)json_encode($v); // numeri con la virgola: i manifest di plumeCMS non ne hanno
}

/**
 * Controlla la firma di plumeCMS di un pacchetto aperto. Ritorna 'assente' (nessuna firma_plume), 'valida' oppure
 * 'non_verificabile' (manca l'estensione sodium di PHP: le impronte si controllano lo stesso). Firma sbagliata, impronte che
 * mancano o non tornano, voci in più o in meno: RuntimeException con il motivo, prima che il pacchetto tocchi il sito.
 */
function agg_firma_plume_verifica(ZipArchive $zip, string $raw): string {
    $o = json_decode($raw);
    if (!$o instanceof stdClass || !property_exists($o, 'firma_plume')) return 'assente';
    $firma = is_string($o->firma_plume) ? base64_decode($o->firma_plume, true) : false;
    if ($firma === false || strlen($firma) !== 64) throw new RuntimeException('La firma di plumeCMS del pacchetto non è leggibile: il pacchetto è stato modificato. Non lo applico.');
    $voci = $o->impronte_voci ?? null;
    if (!$voci instanceof stdClass) throw new RuntimeException('Il pacchetto ha la firma di plumeCMS ma non l\'elenco delle impronte (impronte_voci): non lo applico.');
    $senza = clone $o;
    unset($senza->firma_plume);
    $esito = 'non_verificabile';
    if (function_exists('sodium_crypto_sign_verify_detached')) {
        $dati = agg_firma_plume_json($senza);
        $buona = false;
        foreach (agg_firma_plume_chiavi() as $k) {
            try { if (sodium_crypto_sign_verify_detached($firma, $dati, $k)) { $buona = true; break; } } catch (Throwable $e) {}
        }
        if (!$buona) throw new RuntimeException('La firma di plumeCMS del pacchetto non corrisponde: il pacchetto è stato modificato dopo la firma, oppure non viene da plumeCMS. Non lo applico: il sito non è stato toccato.');
        $esito = 'valida';
    }
    $attese = [];
    foreach (get_object_vars($voci) as $n => $h) $attese[(string)$n] = strtolower((string)$h);
    $viste = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $n = (string)$zip->getNameIndex($i);
        if ($n === 'manifest.json' || str_ends_with($n, '/')) continue;
        if (!isset($attese[$n])) throw new RuntimeException("Nel pacchetto firmato c'è una voce che la firma non copre ($n): qualcuno l'ha aggiunta. Non lo applico.");
        $d = $zip->getFromIndex($i);
        if ($d === false || !hash_equals($attese[$n], hash('sha256', $d))) throw new RuntimeException("Una voce del pacchetto firmato è cambiata dopo la firma ($n). Non lo applico: il sito non è stato toccato.");
        $viste++;
    }
    if ($viste !== count($attese)) throw new RuntimeException('Nel pacchetto firmato mancano voci elencate nelle impronte: il pacchetto non è intero. Non lo applico.');
    return $esito;
}

/** Il testo per una persona: com'è firmato un pacchetto (dal manifest letto). */
function agg_firma_plume_testo(array $m): string {
    switch ((string)($m['firma_plume'] ?? '')) {
        case 'valida': return 'Firma di plumeCMS: valida.';
        case 'non_verificabile': return 'Ha la firma di plumeCMS, ma questo server non la può controllare (manca l\'estensione sodium di PHP): applicalo solo se sai da dove viene.';
        case 'assente': return 'Senza la firma di plumeCMS: va bene per un pacchetto fatto apposta per questo sito (un modulo, un tema); applicalo solo se sai da dove viene. Gli aggiornamenti automatici e Installa ora non installano pacchetti senza firma.';
    }
    return '';
}

/** Apre uno zip e ne legge e valida il manifest. Ritorna il manifest normalizzato. */
function agg_leggi_manifest(string $zipPath): array {
    if (!class_exists('ZipArchive')) throw new RuntimeException('La libreria PHP per gli zip (ZipArchive) manca sul server.');
    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) throw new RuntimeException('Zip illeggibile.');
    $raw = $zip->getFromName('manifest.json');
    if ($raw === false) { $zip->close(); throw new RuntimeException('Nel pacchetto manca manifest.json.'); }
    $m = json_decode($raw, true);
    if (!is_array($m)) { $zip->close(); throw new RuntimeException('manifest.json non è un JSON valido.'); }
    // sicurezza: voci dello zip con nomi puliti (niente "..", niente percorsi assoluti), dimensione totale e rapporto di compressione sotto controllo (zip bomb).
    $totaleByte = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $st = $zip->statIndex($i);
        $nome = str_replace('\\', '/', (string)($st['name'] ?? ''));
        if ($nome === '' || str_starts_with($nome, '/') || preg_match('~(^|/)\.\.(/|$)~', $nome) || str_contains($nome, "\0")) { $zip->close(); throw new RuntimeException("Nome non ammesso nello zip: $nome"); }
        $totaleByte += (int)($st['size'] ?? 0);
        if ((int)($st['size'] ?? 0) > 200 * 1048576) { $zip->close(); throw new RuntimeException("File troppo grande nello zip: $nome"); }
    }
    if ($totaleByte > 600 * 1048576) { $zip->close(); throw new RuntimeException('Pacchetto troppo grande una volta estratto (oltre 600 MB).'); }
    // sicurezza: firma HMAC del pacchetto (tools/pacchetto.py --firma). Se c'è si verifica; se la pagina Sicurezza la vuole obbligatoria, senza firma non si va avanti.
    require_once __DIR__ . '/sicurezza.php';
    $firma = trim((string)($m['firma'] ?? ''));
    $firmaObbligatoria = false;
    try { $firmaObbligatoria = (bool)sicurezza_cfg()['firma_pacchetti']; } catch (Throwable $e) {}
    if ($firma !== '' && !sicurezza_pacchetto_firma_ok($zip, $firma)) { $zip->close(); throw new RuntimeException('La firma del pacchetto non corrisponde: il file è stato modificato o la chiave e diversa.'); }
    if ($firma === '' && $firmaObbligatoria) { $zip->close(); throw new RuntimeException('Pacchetto senza firma: la pagina Sicurezza richiede pacchetti firmati (tools/pacchetto.py --firma).'); }
    // 2.43.0: la firma di plumeCMS (Ed25519). Sbagliata o con una voce cambiata: fermo qui, prima dello snapshot e di ogni file.
    try { $firmaPlume = agg_firma_plume_verifica($zip, $raw); } catch (RuntimeException $e) { $zip->close(); throw $e; }

    $out = [
        'nome'        => trim((string)($m['nome'] ?? '')),
        'descrizione' => trim((string)($m['descrizione'] ?? '')),
        'creato'      => trim((string)($m['creato'] ?? '')),
        'applica_dal' => trim((string)($m['applica_dal'] ?? '')),
        'sql'         => [],
        'file'        => [],
        'redirect'    => [],
        'elimina'     => [],
        'articoli'    => [],
        'test'        => [],
        'azioni'      => [],
        'pagine'      => [],
        'editor'      => '',
        'editor_ambiti' => ['stile', 'modelli', 'menu'],
        'impostazioni' => [],
        'seo'         => [],
        'sempre'      => [], // 2.68.0: i file delle licenze da rimettere com'erano (voce sempre_riscrivi: i file delle licenze)
        'note'        => trim((string)($m['note'] ?? '')),
        'firmato'     => $firma !== '',
        'firma_plume' => $firmaPlume, // 2.43.0: 'valida', 'assente' o 'non_verificabile'
    ];
    if ($out['nome'] === '') { $zip->close(); throw new RuntimeException('Il manifest non ha un nome.'); }
    if ($out['applica_dal'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $out['applica_dal'])) {
        $zip->close(); throw new RuntimeException('applica_dal deve essere una data AAAA-MM-GG.');
    }
    foreach ((array)($m['sql'] ?? []) as $s) {
        $s = (string)$s;
        if ($zip->locateName($s) === false) { $zip->close(); throw new RuntimeException("File SQL assente nello zip: $s"); }
        $out['sql'][] = $s;
    }
    // 2.40.4: "file_dopo_motore" ed "elimina_dopo_motore" sono i file del pacchetto in due tempi. Un motore fino alla 2.40.3 non
    // conosce queste voci e le salta: scrive solo "file" (il motore nuovo, un file solo, che si scrive anche sugli hosting che
    // rifiutano il secondo file PHP di fila) e il pacchetto risulta applicato. Il motore nuovo le legge insieme a "file" e
    // "elimina" e scrive tutto: con un motore vecchio basta premere Applica ora una seconda volta (agg_secondo_tempo()).
    $out['due_tempi'] = isset($m['file_dopo_motore']) || isset($m['elimina_dopo_motore']);
    $m['file'] = array_merge((array)($m['file'] ?? []), (array)($m['file_dopo_motore'] ?? []));
    $m['elimina'] = array_merge((array)($m['elimina'] ?? []), (array)($m['elimina_dopo_motore'] ?? []));
    // 2.41.1: il ponte (new/moduli/plume-motore/) serve solo a un motore vecchio. Questo motore non lo scrive e non lo cancella
    // come un file del pacchetto (una cancellazione rifiutata dall'hosting farebbe tornare indietro tutta la versione):
    // lo toglie alla fine, se può, e altrimenti si toglie da solo il modulo quando trova il motore a posto.
    if ($out['due_tempi']) {
        $m['file'] = array_values(array_filter($m['file'], fn($f) => !is_array($f) || !str_starts_with((string)($f['a'] ?? ''), AGG_PONTE . '/')));
        $m['elimina'] = array_values(array_filter($m['elimina'], fn($e) => !str_starts_with((string)$e, AGG_PONTE . '/')));
    }
    foreach ((array)($m['file'] ?? []) as $f) {
        if (!is_array($f) || empty($f['da']) || empty($f['a'])) { $zip->close(); throw new RuntimeException('Ogni voce di "file" deve avere "da" e "a".'); }
        if ($zip->locateName($f['da']) === false) { $zip->close(); throw new RuntimeException("File assente nello zip: {$f['da']}"); }
        agg_dest_path($f['a']);
        $out['file'][] = ['da' => (string)$f['da'], 'a' => (string)$f['a']];
    }
    // 2.68.0: "sempre_riscrivi" (tools/cms-pacchetto.py, LICENZE_FILE): i file delle licenze si riscrivono a ogni aggiornamento
    // ufficiale quando sul disco non sono identici (dalla 2.70.0 un file identico si lascia), così un pacchetto riporta sempre allo stato originale il codice che controlla le
    // licenze. Solo destinazioni che sono anche fra i file del pacchetto. Un motore fino alla 2.67.0 non conosce la voce e la salta
    // (salta i file uguali come sempre): la riscrittura forzata vale dal pacchetto applicato da questo motore in poi.
    $dest = array_column($out['file'], 'a');
    foreach ((array)($m['sempre_riscrivi'] ?? []) as $a) {
        if (is_string($a) && in_array($a, $dest, true) && !in_array($a, $out['sempre'], true)) $out['sempre'][] = $a;
    }
    // sicurezza (attacco 7): nella radice del sito (root/) un pacchetto senza firma scrive solo file statici e il .htaccess.
    // Un file che il server esegue (.php e simili) entra in root/ solo se il pacchetto e firmato (tools/pacchetto.py --firma).
    $finestra = false;
    try { $finestra = (int)sicurezza_cfg()['root_php_fino'] > time(); } catch (Throwable $e) {}
    if (!$out['firmato'] && !$finestra) {
        foreach ($out['file'] as $f) {
            if (!str_starts_with($f['a'], 'root/') || $f['a'] === 'root/.htaccess') continue;
            $ext = strtolower(pathinfo($f['a'], PATHINFO_EXTENSION));
            if (!in_array($ext, AGG_ROOT_STATICI, true)) { $zip->close(); throw new RuntimeException("Il file {$f['a']} va nella radice del sito e il server lo eseguirebbe: serve un pacchetto firmato (tools/pacchetto.py --firma, oppure --rifirma sullo zip), oppure apri per un'ora la finestra in Impostazioni, Sicurezza (serve la tua password)."); }
        }
    }
    foreach ((array)($m['redirect'] ?? []) as $r) {
        if (!is_array($r) || empty($r['da']) || empty($r['a'])) { $zip->close(); throw new RuntimeException('Ogni redirect deve avere "da" e "a".'); }
        $out['redirect'][] = ['da' => (string)$r['da'], 'a' => (string)$r['a']];
    }
    // File da togliere dal server (stesse destinazioni ammesse per i file da scrivere). Finiscono prima nello snapshot.
    foreach ((array)($m['elimina'] ?? []) as $e) {
        agg_dest_path((string)$e);
        $out['elimina'][] = (string)$e;
    }
    // Articoli in JSON, uno per file, con data e ora di uscita (vedi sito_importa_articolo).
    foreach ((array)($m['azioni'] ?? []) as $a) {
        if (!isset(agg_azioni()[$a])) { $zip->close(); throw new RuntimeException("Azione sconosciuta: $a"); }
        $out['azioni'][] = (string)$a;
    }
    // 3.15.0: il pacchetto unico si installa solo sul sito ufficiale di plumeCMS (fermo qui: prima dello snapshot e di ogni file).
    if (in_array(AGG_SOLO_UFFICIALE, $out['azioni'], true) && !(function_exists('cms_sito_ufficiale_qui') && cms_sito_ufficiale_qui())) {
        $zip->close();
        throw new RuntimeException(agg_solo_ufficiale_messaggio($out['nome']));
    }
    // Stile, header e footer, menu nel formato di Editor > Impostazioni, Esporta (1.2.3).
    if (!empty($m['editor'])) {
        $f = (string)$m['editor'];
        $raw = $zip->getFromName($f);
        if ($raw === false) { $zip->close(); throw new RuntimeException("File assente nello zip: $f"); }
        require_once __DIR__ . '/editor-opzioni.php';
        try { editor_importa_leggi($raw); } catch (RuntimeException $e) { $zip->close(); throw new RuntimeException("$f: " . $e->getMessage()); }
        $out['editor'] = $f;
        if (isset($m['editor_ambiti'])) $out['editor_ambiti'] = array_values(array_intersect(AGG_EDITOR_AMBITI, (array)$m['editor_ambiti']));
    }
    foreach ((array)($m['impostazioni'] ?? []) as $k => $v) {
        if (!in_array($k, AGG_IMPOSTAZIONI, true) || !is_string($v)) { $zip->close(); throw new RuntimeException("Impostazione non ammessa in un pacchetto: $k (solo " . implode(', ', AGG_IMPOSTAZIONI) . ')'); }
        $out['impostazioni'][$k] = mb_substr(trim($v), 0, 300);
    }
    if (isset($m['seo'])) {
        try { $out['seo'] = agg_seo_valida($m['seo']); } catch (RuntimeException $e) { $zip->close(); throw $e; }
    }
    foreach (['articoli', 'test', 'pagine'] as $chiave) {
        foreach ((array)($m[$chiave] ?? []) as $f) {
            $f = (string)$f;
            $raw = $zip->getFromName($f);
            if ($raw === false) { $zip->close(); throw new RuntimeException("File assente nello zip: $f"); }
            if (!is_array(json_decode($raw, true))) { $zip->close(); throw new RuntimeException("$f non è un JSON valido."); }
            $out[$chiave][] = $f;
        }
    }
    $zip->close();
    return $out;
}

/**
 * 2.35.0: la voce "seo" del manifest, controllata: solo i gruppi e le chiavi di AGG_SEO, testi senza tag e senza righe (al massimo
 * 500 caratteri), gli interruttori 0 o 1, il tipo dell'Organizzazione una parola di schema.org, logo e immagine social un percorso
 * del sito o un indirizzo https. Qualcosa fuori posto ferma il pacchetto, con il motivo.
 */
function agg_seo_valida($seo): array {
    if (!is_array($seo)) throw new RuntimeException('La voce "seo" del manifest deve essere un oggetto.');
    $out = [];
    foreach ($seo as $gruppo => $valori) {
        if (!isset(AGG_SEO[$gruppo]) || !is_array($valori)) throw new RuntimeException("Gruppo SEO non ammesso in un pacchetto: $gruppo (solo " . implode(', ', array_keys(AGG_SEO)) . ')');
        foreach ($valori as $k => $v) {
            if (!in_array($k, AGG_SEO[$gruppo], true)) throw new RuntimeException("Impostazione SEO non ammessa in un pacchetto: $gruppo.$k");
            if ($gruppo === 'schema') {
                if (!in_array($v, [0, 1, '0', '1', true, false], true)) throw new RuntimeException("SEO $gruppo.$k: vale 0 oppure 1.");
                $out[$gruppo][$k] = (int)(bool)$v;
                continue;
            }
            if (!is_string($v)) throw new RuntimeException("SEO $gruppo.$k: deve essere un testo.");
            $t = trim(preg_replace('/\s+/u', ' ', strip_tags($v)));
            if (function_exists('sito_senza_4byte')) $t = sito_senza_4byte($t);
            $t = mb_substr($t, 0, 500);
            if ($gruppo === 'org' && $k === 'tipo' && !preg_match('/^[A-Za-z]{1,60}$/', $t)) throw new RuntimeException('SEO org.tipo: una parola di schema.org, per esempio Organization.');
            if (($gruppo === 'org' && $k === 'logo') || ($gruppo === 'meta' && $k === 'og_immagine')) {
                if ($t !== '' && (str_contains($t, '..') || !preg_match('~^(/[A-Za-z0-9/_.%\-]+|https://[A-Za-z0-9.\-]+(:\d+)?(/[A-Za-z0-9/_.%\-]*)?)$~', $t) || str_starts_with($t, '//'))) {
                    throw new RuntimeException("SEO $gruppo.$k: un percorso del sito (/uploads/...) oppure un indirizzo https.");
                }
                // Nel JSON-LD il logo va intero: un percorso del sito prende l'indirizzo davanti.
                if ($t !== '' && $t[0] === '/' && defined('SITO_URL')) $t = SITO_URL . $t;
            }
            $out[$gruppo][$k] = $t;
        }
    }
    return $out;
}

/** Registra un pacchetto caricato. Ritorna l'id. */
function agg_registra_pacchetto(string $tmpZip, string $nomeOriginale): string {
    $manifest = agg_leggi_manifest($tmpZip);
    $id = date('Ymd-His') . '-' . agg_slugify($manifest['nome']);
    $dest = agg_dir('pacchetti') . '/' . $id . '.zip';
    if (!@rename($tmpZip, $dest) && !@copy($tmpZip, $dest)) {
        if (!@move_uploaded_file($tmpZip, $dest)) throw new RuntimeException('Impossibile salvare lo zip in ' . $dest);
    }
    $stato = [
        'id'          => $id,
        'nome'        => $manifest['nome'],
        'file_zip'    => $nomeOriginale,
        'caricato'    => date('Y-m-d H:i:s'),
        'applica_dal' => $manifest['applica_dal'],
        'stato'       => 'in_attesa',
        'manifest'    => $manifest,
        'log'         => [],
        'snapshot'    => null,
        'applicato'   => null,
    ];
    agg_salva_stato($stato);
    return $id;
}

function agg_salva_stato(array $stato): void {
    file_put_contents(agg_dir('pacchetti') . '/' . $stato['id'] . '.json', json_encode($stato, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function agg_leggi_stato(string $id): ?array {
    $f = agg_dir('pacchetti') . '/' . basename($id) . '.json';
    if (!file_exists($f)) return null;
    $s = json_decode(file_get_contents($f), true);
    return is_array($s) ? $s : null;
}

function agg_lista_pacchetti(): array {
    $out = [];
    foreach (glob(agg_dir('pacchetti') . '/*.json') as $f) {
        $s = json_decode(file_get_contents($f), true);
        if (is_array($s)) $out[$s['id']] = $s;
    }
    krsort($out);
    return array_values($out);
}

/** Un pacchetto fallito torna "in attesa": il cron lo riprova alla sua data, o l'amministratore lo riapplica. */
function agg_rimetti_in_attesa(string $id): void {
    $s = agg_leggi_stato($id);
    if (!$s) throw new RuntimeException('Pacchetto non trovato.');
    $s['stato'] = 'in_attesa';
    $s['applicato'] = null;
    $s['log'] = array_merge($s['log'], ['Rimesso in attesa il ' . date('Y-m-d H:i:s')]);
    agg_salva_stato($s);
}

function agg_elimina_pacchetto(string $id): void {
    $id = basename($id);
    @unlink(agg_dir('pacchetti') . '/' . $id . '.zip');
    @unlink(agg_dir('pacchetti') . '/' . $id . '.json');
}

/** I pacchetti in attesa la cui data è arrivata. */
function agg_pacchetti_da_applicare(): array {
    $oggi = date('Y-m-d');
    $out = [];
    foreach (agg_lista_pacchetti() as $p) {
        if ($p['stato'] === 'in_attesa' && ($p['applica_dal'] === '' || $p['applica_dal'] <= $oggi)) $out[] = $p;
    }
    // dal più vecchio al più nuovo
    usort($out, fn($a, $b) => strcmp($a['id'], $b['id']));
    return $out;
}

/** Applica tutti i pacchetti in scadenza. Usato dal cron delle 06:00. Ritorna righe di log. */
function agg_applica_in_attesa(): array {
    $righe = [];
    foreach (agg_pacchetti_da_applicare() as $p) {
        $res = agg_applica($p['id']);
        $righe[] = ($res['ok'] ? 'OK ' : 'FALLITO ') . $p['nome'] . ': ' . $res['riassunto'];
    }
    return $righe;
}

// ------------------------------------------------------------
// Snapshot
// ------------------------------------------------------------

/** Costante PDO per le query non bufferizzate: PHP 8.5 ha rinominato quella vecchia. */
function agg_pdo_buffered_attr(): int {
    if (class_exists('Pdo\\Mysql') && defined('Pdo\\Mysql::ATTR_USE_BUFFERED_QUERY')) {
        return constant('Pdo\\Mysql::ATTR_USE_BUFFERED_QUERY');
    }
    return constant('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY');
}

/**
 * Mette la connessione fuori dalla modalita stretta del server: gli snapshot
 * e i file SQL dei pacchetti possono portare date vuote '0000-00-00'.
 * 2.25.1: prima di cambiarla legge la modalita di sessione che c'e (quella di db(), stretta) e la tiene da parte:
 * agg_sql_mode_torna() la rimette alla fine di un ripristino (copia_ripristina(), agg_restore_db()), cosi le pagine di quella
 * stessa richiesta (il pannello dopo il ripristino) tornano a lavorare in modalita stretta come sempre.
 */
function agg_sql_mode(): void {
    if (!empty($GLOBALS['agg_sql_mode_lasca'])) return;
    $pdo = db();
    $prima = (string)$pdo->query('SELECT @@session.sql_mode')->fetchColumn();
    $pdo->exec("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
    $GLOBALS['agg_sql_mode_lasca'] = true;
    $GLOBALS['agg_sql_mode_prima'] = $prima;
}

/** 2.25.1: rimette la modalita SQL di sessione che c'era prima di agg_sql_mode() (niente da fare se non e stata cambiata). */
function agg_sql_mode_torna(): void {
    if (empty($GLOBALS['agg_sql_mode_lasca'])) return;
    $GLOBALS['agg_sql_mode_lasca'] = false;
    try { db()->exec('SET SESSION sql_mode = ' . db()->quote((string)($GLOBALS['agg_sql_mode_prima'] ?? ''))); }
    catch (Throwable $e) { error_log('aggiornamenti: modalita SQL non rimessa: ' . $e->getMessage()); }
}

function agg_sql_val($v): string {
    if ($v === null) return 'NULL';
    return "'" . strtr((string)$v, ["\\" => "\\\\", "'" => "\\'", "\0" => "\\0", "\n" => "\\n", "\r" => "\\r", "\x1a" => "\\Z"]) . "'";
}

/**
 * 2.1.0: le colonne generate di una tabella (GENERATED ALWAYS AS, per esempio email_attiva di Eventi e slot_attivo di
 * Prenotazioni), come posizioni nell'ordine di SELECT *. In un INSERT accettano solo DEFAULT (errore MySQL 3105).
 */
function agg_colonne_generate(PDO $pdo, string $t): array {
    $pos = [];
    foreach ($pdo->query('SHOW COLUMNS FROM `' . str_replace('`', '``', $t) . '`')->fetchAll(PDO::FETCH_ASSOC) as $i => $c) {
        // 2.25.1: solo le colonne davvero generate (VIRTUAL GENERATED, STORED GENERATED). Su MySQL 8 una colonna con
        // DEFAULT CURRENT_TIMESTAMP ha Extra "DEFAULT_GENERATED": fino alla 2.25.0 veniva scritta DEFAULT e le copie
        // perdevano created_at e updated_at di utenti, pagine, articoli (al ripristino prendevano l'ora del ripristino).
        $extra = (string)($c['Extra'] ?? '');
        if (stripos($extra, 'GENERATED') !== false && stripos($extra, 'DEFAULT_GENERATED') === false) $pos[$i] = true;
    }
    return $pos;
}

/** Una riga per l'INSERT di un dump: i valori, DEFAULT al posto delle colonne generate. */
function agg_riga_sql(array $row, array $generate): string {
    $v = [];
    foreach (array_values($row) as $i => $x) $v[] = isset($generate[$i]) ? 'DEFAULT' : agg_sql_val($x);
    return '(' . implode(',', $v) . ')';
}

/**
 * Scrive tutto il database in un file .sql.gz, una istruzione per riga. Ritorna statistiche.
 * Con $prefisso (1.3.0, la copia del sito) solo le tabelle che cominciano con quel prefisso.
 */
function agg_dump_db(string $gzPath, string $prefisso = '', ?array $solo = null): array {
    $pdo = db();
    $gz = gzopen($gzPath, 'wb6');
    if (!$gz) throw new RuntimeException('Impossibile scrivere ' . $gzPath);
    gzwrite($gz, "SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION';\n");
    gzwrite($gz, "SET FOREIGN_KEY_CHECKS=0;\n");
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    if ($prefisso !== '') $tables = array_values(array_filter($tables, fn($t) => str_starts_with((string)$t, $prefisso)));
    // 2.25.1: $solo = l'elenco delle tabelle da scrivere (lo snapshot passa copia_tabelle_del_prefisso(): fuori un'altra installazione)
    if ($solo !== null) $tables = array_values(array_filter($tables, fn($t) => in_array((string)$t, $solo, true)));
    $righe = 0;
    foreach ($tables as $t) {
        $create = $pdo->query('SHOW CREATE TABLE `' . str_replace('`', '``', $t) . '`')->fetch(PDO::FETCH_NUM);
        $isView = stripos($create[1], 'CREATE') === 0 && stripos($create[1], ' VIEW ') !== false && stripos($create[1], 'CREATE TABLE') !== 0;
        gzwrite($gz, ($isView ? 'DROP VIEW IF EXISTS `' : 'DROP TABLE IF EXISTS `') . $t . "`;\n");
        gzwrite($gz, str_replace(["\r\n", "\n"], ' ', $create[1]) . ";\n");
        if ($isView) continue;
        $gen = agg_colonne_generate($pdo, (string)$t);
        $pdo->setAttribute(agg_pdo_buffered_attr(), false);
        $st = $pdo->query('SELECT * FROM `' . $t . '`');
        $buf = ''; $n = 0;
        while ($row = $st->fetch(PDO::FETCH_NUM)) {
            $vals = agg_riga_sql($row, $gen);
            // 2.25.1: i blocchi si chiudono prima di superare 1 MB (max_allowed_packet del server di arrivo, 4 MB su MySQL 5.7).
            if ($buf !== '' && strlen($buf) + strlen($vals) + 1 > 1047552) { gzwrite($gz, $buf . ";\n"); $buf = ''; } // 1 MB meno 1 KB, come COPIA_INSERT_MAX
            $buf .= ($buf === '' ? 'INSERT INTO `' . $t . '` VALUES ' : ',') . $vals;
            $n++; $righe++;
        }
        if ($buf !== '') gzwrite($gz, $buf . ";\n");
        $st->closeCursor();
        $pdo->setAttribute(agg_pdo_buffered_attr(), true);
    }
    gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
    gzclose($gz);
    return ['tabelle' => count($tables), 'righe' => $righe, 'dimensione' => filesize($gzPath)];
}

/**
 * Rimette il database da un dump (snapshot, ripristino automatico di un pacchetto fallito).
 * Fino alla 2.25.0 rieseguiva il dump riga per riga (DROP, poi CREATE): un errore su una riga non fermava il ripristino, e una
 * CREATE fallita lasciava la tabella cancellata. Dalla 2.25.1 passa dallo stesso motore della Copia del sito
 * (copia_ripristina_db(), includes/copia-sito.php): tabelle di appoggio, poi una sola RENAME TABLE; con un errore niente cambia.
 * Le tabelle di un'altra installazione nello stesso database (prefisso più lungo con settings e users) e le viste del dump
 * restano fuori; le viste si rifanno dopo lo scambio.
 * Ritorna ['ok', 'eseguite' => int, 'errori' => string[], 'righe' => righe per il registro].
 */
function agg_restore_db(string $gzPath): array {
    if (!is_file($gzPath)) throw new RuntimeException('Snapshot del database illeggibile: ' . $gzPath);
    require_once __DIR__ . '/copia-sito.php';
    if (!copia_blocco_prendi()) throw new RuntimeException('Un altro ripristino è in corso su questo sito: aspetta che finisca e riprova.');
    try {
        $r = copia_ripristina_db($gzPath, DB_PREFIX, null, null, []);
    } finally {
        copia_blocco_lascia();
        agg_sql_mode_torna(); // 2.25.1: la connessione torna in modalita stretta per il resto della richiesta
    }
    return ['ok' => $r['ok'], 'eseguite' => $r['eseguite'], 'errori' => $r['ok'] ? [] : array_merge([$r['motivo']], $r['errori']), 'righe' => $r['righe']];
}

/**
 * Crea uno snapshot: database intero più copia dei file elencati in $destinazioni
 * (destinazioni del manifest, es. "uploads/contenuti/x.png"). Ritorna l'id.
 */
function agg_crea_snapshot(string $etichetta, array $destinazioni = []): string {
    @set_time_limit(600);
    @ignore_user_abort(true);
    $id = date('Ymd-His') . '-' . agg_slugify($etichetta);
    $dir = agg_dir('snapshot') . '/' . $id;
    @mkdir($dir . '/files', 0755, true);
    // 2.25.1: solo le tabelle del sito, senza quelle di un'altra installazione nello stesso database (prima tutto il database, con i suoi utenti)
    require_once __DIR__ . '/copia-sito.php';
    $db = agg_dump_db($dir . '/db.sql.gz', DB_PREFIX, copia_tabelle_del_prefisso(db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN), DB_PREFIX));
    $files = [];
    foreach ($destinazioni as $dest) {
        $abs = agg_dest_path($dest);
        $esisteva = file_exists($abs);
        if ($esisteva) {
            $copia = $dir . '/files/' . $dest;
            @mkdir(dirname($copia), 0755, true);
            if (!copy($abs, $copia)) throw new RuntimeException('Impossibile copiare nello snapshot: ' . $dest);
        }
        $files[] = ['dest' => $dest, 'esisteva' => $esisteva];
    }
    $meta = [
        'id' => $id, 'etichetta' => $etichetta, 'creato' => date('Y-m-d H:i:s'),
        'db' => $db, 'files' => $files,
    ];
    file_put_contents($dir . '/meta.json', json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    agg_pulisci_snapshot();
    return $id;
}

function agg_lista_snapshot(): array {
    $out = [];
    foreach (glob(agg_dir('snapshot') . '/*/meta.json') as $f) {
        $m = json_decode(file_get_contents($f), true);
        if (is_array($m)) $out[$m['id']] = $m;
    }
    krsort($out);
    return array_values($out);
}

function agg_leggi_snapshot(string $id): ?array {
    $f = agg_dir('snapshot') . '/' . basename($id) . '/meta.json';
    if (!file_exists($f)) return null;
    $m = json_decode(file_get_contents($f), true);
    return is_array($m) ? $m : null;
}

function agg_elimina_snapshot(string $id): void {
    $dir = agg_dir('snapshot') . '/' . basename($id);
    if (!is_dir($dir)) return;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $p) { $p->isDir() ? @rmdir($p->getPathname()) : @unlink($p->getPathname()); }
    @rmdir($dir);
}

function agg_pulisci_snapshot(): void {
    $lista = agg_lista_snapshot();
    foreach (array_slice($lista, AGG_SNAPSHOT_DA_TENERE) as $s) agg_elimina_snapshot($s['id']);
}

/** Rimette database e file come erano nello snapshot. Ritorna righe di log. */
function agg_ripristina(string $id): array {
    @set_time_limit(600);
    @ignore_user_abort(true);
    $m = agg_leggi_snapshot($id);
    if (!$m) throw new RuntimeException('Snapshot non trovato: ' . $id);
    $dir = agg_dir('snapshot') . '/' . basename($id);
    $log = [];
    $r = agg_restore_db($dir . '/db.sql.gz');
    foreach ($r['righe'] as $x) $log[] = $x;
    // 2.25.1: con un errore il database non cambia (tabelle di appoggio e scambio): si dice e si lascia com'è, e non si toccano
    // nemmeno i file dello snapshot (file vecchi con un database nuovo sarebbero un sito a metà).
    $log[] = $r['ok'] ? 'Database ripristinato.' : 'Database NON ripristinato: è rimasto com\'era prima di questo ripristino.';
    foreach ($r['errori'] as $e) $log[] = 'ERRORE nel ripristino: ' . $e;
    if (!$r['ok']) {
        $log[] = 'Il database non si è potuto rimettere: mandami questo log.';
        if ($m['files']) $log[] = 'File dello snapshot non toccati (' . count($m['files']) . '): si rimettono solo insieme al database.';
        return $log;
    }
    foreach ($m['files'] as $f) {
        $abs = agg_dest_path($f['dest']);
        if ($f['esisteva']) {
            $copia = $dir . '/files/' . $f['dest'];
            @mkdir(dirname($abs), 0755, true);
            $dati = @file_get_contents($copia);
            $esito = $dati === false ? 'la copia nello snapshot non si legge' : agg_scrivi_file($abs, $dati);
            if ($esito === 'scritto' || $esito === 'uguale') { agg_opcache_dimentica($abs); $log[] = 'File rimesso: ' . $f['dest']; }
            else $log[] = 'ATTENZIONE, file non rimesso: ' . $f['dest'] . ' (' . $esito . ')';
        } else {
            if (file_exists($abs)) { @unlink($abs); $log[] = 'File rimosso (prima non esisteva): ' . $f['dest']; }
        }
    }
    return $log;
}

// ------------------------------------------------------------
// Applicazione di un pacchetto
// ------------------------------------------------------------

/**
 * Spezza un file SQL in istruzioni. A differenza di Importa SQL tiene conto
 * delle stringhe: un ; dentro un testo tra apici non spezza niente, e le
 * righe di commento che iniziano con -- vengono tolte invece di far saltare
 * il blocco.
 * 2.25.1 (sicurezza): le regioni fra virgolette sono tre, '...', "..." (con la barra di escape e la virgoletta raddoppiata) e
 * `...` (un nome: solo l'apice inverso raddoppiato, nessuna barra). Fino alla 2.25.0 contava solo gli apici semplici: un apice
 * semplice dentro un nome fra apici inversi (CREATE TABLE `x` (`c'` int); DROP TABLE `y`) apriva una stringa finta che
 * inghiottiva il punto e virgola, la riga contava come UNA istruzione e il ripristino della copia la eseguiva intera.
 */
function agg_split_sql(string $sql): array {
    $out = [];
    $cur = '';
    $len = strlen($sql);
    $inStr = ''; // la virgoletta che ha aperto la regione in corso: ', " o `; '' = fuori
    $lineStart = true;
    for ($i = 0; $i < $len; $i++) {
        $c = $sql[$i];
        if ($inStr !== '') {
            $cur .= $c;
            if ($c === '\\' && $inStr !== '`' && $i + 1 < $len) { $cur .= $sql[++$i]; continue; }
            if ($c === $inStr) {
                if ($i + 1 < $len && $sql[$i + 1] === $inStr) { $cur .= $inStr; $i++; continue; }
                $inStr = '';
            }
            continue;
        }
        if ($lineStart && $c === '-' && $i + 1 < $len && $sql[$i + 1] === '-') {
            while ($i < $len && $sql[$i] !== "\n") $i++;
            continue;
        }
        $lineStart = ($c === "\n");
        if ($c === "'" || $c === '"' || $c === '`') { $inStr = $c; $cur .= $c; continue; }
        if ($c === ';') {
            $s = trim($cur);
            if ($s !== '') $out[] = $s;
            $cur = '';
            continue;
        }
        $cur .= $c;
    }
    $s = trim($cur);
    if ($s !== '') $out[] = $s;
    return $out;
}

/**
 * Applica un pacchetto. Ordine: snapshot, file, SQL, test e articoli, azioni, redirect.
 * Se un passo fallisce ripristina lo snapshot. Ritorna ['ok', 'riassunto', 'log'].
 */
/**
 * Avanzamento di un'operazione lunga (applica, ripristina).
 * Il pannello legge questo file mentre l'operazione gira, così chi lo ha avviato vede
 * a che punto siamo invece di guardare una pagina ferma.
 */
/**
 * 2.5.0: dopo aver scritto un file PHP, opcache non deve tenere la copia vecchia. Con revalidate_freq a 2 secondi (o con
 * validate_timestamps spento, su alcuni hosting) la prima visita dopo l'aggiornamento poteva usare un file vecchio insieme a
 * uno nuovo: "Call to undefined function" e pagina in 500 (trovato dalla prova del pacchetto unico della 2.5.0).
 */
/**
 * 2.40.2: scrive un file del pacchetto (o dello snapshot) al suo posto.
 * - Se il file c'è già con lo stesso contenuto non lo tocca ('uguale'): un pacchetto unico porta tutti i file del CMS, e riscrivere
 *   quelli che non cambiano è solo un rischio in più.
 * - Scrive prima un file temporaneo nella stessa cartella e poi lo mette al posto di quello vecchio con una rinomina: il file non
 *   resta mai a metà, e un file che il server non lascia riaprire in scrittura si sostituisce lo stesso (basta poter scrivere nella
 *   cartella). Se la rinomina non riesce, prova a scrivere il file direttamente, come fino alla 2.40.1.
 * - Su certi hosting il server rifiuta per un momento la scrittura di un file PHP subito dopo un altro (plumecms.it, 21 novembre
 *   2026: "Permission denied" sempre sul secondo file del pacchetto, mentre il ripristino pochi secondi dopo lo scriveva): riprova
 *   fino a sei volte, aspettando 1, 2, 3, 4 e 5 secondi.
 * Restituisce 'scritto', 'uguale' o il motivo dell'errore in parole (con il messaggio di PHP).
 */
function agg_scrivi_file(string $abs, string $data, bool $sempre = false): string {
    // 2.68.0: $sempre = un file delle licenze (voce sempre_riscrivi). Dalla 2.70.0 anche lui si salta se e gia identico al byte a
    // quello del pacchetto (e gia originale): riscriverlo uguale non cambia niente e sugli hosting che rifiutano i PHP scritti di fila
    // (2.40.2) e solo un rischio. Se e stato cambiato, la differenza lo fa riscrivere come ogni altro file.
    if (is_file($abs) && filesize($abs) === strlen($data) && hash_file('sha256', $abs) === hash('sha256', $data)) return 'uguale';
    $dir = dirname($abs);
    $pause = defined('CMS_AGG_PAUSE') ? (array)CMS_AGG_PAUSE : [1, 2, 3, 4, 5];
    $motivo = '';
    for ($giro = 0; $giro <= count($pause); $giro++) {
        if ($giro > 0) { clearstatcache(); sleep((int)$pause[$giro - 1]); }
        if (!is_dir($dir)) @mkdir($dir, 0755, true); // 2.41.1: anche la cartella si riprova (prima solo al primo giro)
        error_clear_last();
        $tmp = $dir . '/.' . basename($abs) . '.plume-' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $data) === strlen($data)) {
            @chmod($tmp, is_file($abs) ? (fileperms($abs) & 0777) : 0644);
            if (@rename($tmp, $abs)) return 'scritto';
        }
        $e = error_get_last();
        @unlink($tmp);
        error_clear_last();
        if (@file_put_contents($abs, $data) === strlen($data)) return 'scritto';
        $e = error_get_last() ?: $e;
        $motivo = $e ? preg_replace('/^[a-z_]+\([^)]*\): /i', '', (string)$e['message']) : 'motivo sconosciuto';
    }
    $spiega = [];
    if (!is_writable($dir)) $spiega[] = 'la cartella non è scrivibile';
    elseif (is_file($abs) && !is_writable($abs)) $spiega[] = 'il file non è scrivibile (permessi o proprietario)';
    $libero = @disk_free_space($dir);
    if ($libero !== false && $libero < strlen($data) + 1048576) $spiega[] = 'lo spazio sul disco è finito';
    return $motivo . ($spiega ? '; ' . implode('; ', $spiega) : '') . '; riprovato ' . (count($pause) + 1) . ' volte';
}

function agg_opcache_dimentica(string $abs): void {
    if (str_ends_with($abs, '.php') && function_exists('opcache_invalidate')) @opcache_invalidate($abs, true);
}

function agg_progresso_file(string $id): string {
    return agg_dir() . '/progresso-' . preg_replace('/[^A-Za-z0-9_.-]/', '', basename($id)) . '.json';
}

function agg_progresso(string $id, int $fatti, int $totale, string $testo, bool $finito = false, bool $ok = true): void {
    @file_put_contents(agg_progresso_file($id), json_encode([
        'fatti'      => $fatti,
        'totale'     => max(1, $totale),
        'testo'      => $testo,
        'finito'     => $finito,
        'ok'         => $ok,
        'aggiornato' => time(),
    ], JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function agg_progresso_leggi(string $id): ?array {
    $f = agg_progresso_file($id);
    if (!is_file($f)) return null;
    $d = json_decode((string)@file_get_contents($f), true);
    return is_array($d) ? $d : null;
}

/** Toglie i file di avanzamento più vecchi di un giorno. */
function agg_progresso_pulisci(): void {
    foreach (glob(agg_dir() . '/progresso-*.json') ?: [] as $f) {
        if (filemtime($f) < time() - 86400) @unlink($f);
    }
}

function agg_applica(string $id): array {
    @set_time_limit(600);
    @ignore_user_abort(true);
    $stato = agg_leggi_stato($id);
    if (!$stato) return ['ok' => false, 'riassunto' => 'pacchetto non trovato', 'log' => []];
    // 2.25.1: il motore del ripristino si carica ADESSO, prima che il pacchetto riscriva i file: se qualcosa va male, il
    // ripristino automatico (agg_restore_db) usa il copia-sito.php di questa versione, la stessa di questo file, non quello
    // appena scritto dal pacchetto. E un ripristino da Copia del sito in corso non si incrocia con un aggiornamento: lo stesso
    // blocco per tutto il lavoro (copia_blocco_prendi(), rientrante per il ripristino dello snapshot).
    require_once __DIR__ . '/copia-sito.php';
    if (!copia_blocco_prendi()) return ['ok' => false, 'riassunto' => 'un ripristino da Copia del sito è in corso su questo sito: aspetta che finisca e riprova (il pacchetto resta in attesa)', 'log' => ['Non applicato: un ripristino da Copia del sito è in corso su questo sito. Niente è stato toccato: aspetta che finisca e riprova.']];
    $zipPath = agg_dir('pacchetti') . '/' . basename($id) . '.zip';
    $log = [];
    $t0 = microtime(true);
    $snapshotId = null;
    agg_progresso_pulisci();
    agg_progresso($id, 0, 6, 'Apro il pacchetto');
    $passo = 0;
    $totale = 6;
    try {
        agg_sql_mode();
        $m = agg_leggi_manifest($zipPath);
        $totale = 4 + count($m['file']) + count($m['elimina']) + count($m['sql']) + count($m['articoli']) + count($m['test']) + count($m['azioni']) + count($m['redirect'])
            + count($m['pagine']) + ($m['editor'] !== '' ? 1 : 0) + ($m['impostazioni'] ? 1 : 0) + ($m['seo'] ? 1 : 0);
        agg_progresso($id, ++$passo, $totale, 'Pacchetto letto: ' . count($m['file']) . ' file, ' . count($m['sql']) . ' file SQL, ' . count($m['articoli']) . ' articoli');
        $log[] = 'Pacchetto letto: ' . count($m['file']) . ' file, ' . count($m['sql']) . ' file SQL, ' . count($m['articoli']) . ' articoli, ' . count($m['redirect']) . ' redirect.';
        if (($m['firma_plume'] ?? '') !== '') $log[] = agg_firma_plume_testo($m); // 2.43.0

        // 1. snapshot. 2.40.3: dei file del pacchetto si copiano solo quelli che cambiano davvero (gli altri il passo 2 non li
        // tocca): un pacchetto unico porta più di 500 file e di solito ne cambiano poche decine. Copiare centinaia di file PHP
        // nello snapshot è anche quello che, su un hosting con l'antivirus Imunify360, faceva scattare il blocco (plumecms.it,
        // 21 novembre 2026: la copia di api/nl.php nello snapshot segnata come backdoor e il file dopo rifiutato).
        $zipPrima = new ZipArchive();
        $cambiano = [];
        if ($zipPrima->open($zipPath) === true) {
            foreach ($m['file'] as $f) {
                $abs = agg_dest_path($f['a']);
                $dati = $zipPrima->getFromName($f['da']);
                if ($dati !== false && is_file($abs) && filesize($abs) === strlen($dati) && hash_file('sha256', $abs) === hash('sha256', $dati)) continue;
                $cambiano[] = $f['a'];
            }
            $zipPrima->close();
        } else {
            $cambiano = array_column($m['file'], 'a');
        }
        $log[] = 'File che cambiano: ' . count($cambiano) . ' su ' . count($m['file']) . '.';
        agg_progresso($id, $passo, $totale, 'Creo lo snapshot del database, e il passo più lento');
        $snapshotId = agg_crea_snapshot($m['nome'], array_merge($cambiano, $m['elimina']));
        $snap = agg_leggi_snapshot($snapshotId);
        $log[] = 'Snapshot creato: ' . $snapshotId . ' (' . $snap['db']['tabelle'] . ' tabelle, ' . $snap['db']['righe'] . ' righe, ' . agg_fmt_bytes($snap['db']['dimensione']) . ').';
        $stato['snapshot'] = $snapshotId;
        agg_salva_stato($stato);
        agg_progresso($id, ++$passo, $totale, 'Snapshot creato: ' . $snap['db']['tabelle'] . ' tabelle, ' . number_format((int)$snap['db']['righe'], 0, ',', '.') . ' righe');

        // Colonne e tabelle del sito nuovo: dopo lo snapshot, così un ripristino le toglie.
        $schema = sito_schema_aggiorna();
        foreach (cms_moduli_elenco('schema') as $x) if (is_callable($x['valore'])) $schema = array_merge($schema, (array)($x['valore'])()); // le tabelle dei moduli (i test)
        foreach ($schema as $r) $log[] = 'Schema: ' . $r;

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) throw new RuntimeException('Zip illeggibile.');

        // 2. file
        foreach ($m['file'] as $f) {
            $data = $zip->getFromName($f['da']);
            if ($data === false) throw new RuntimeException('File non leggibile nello zip: ' . $f['da']);
            $abs = agg_dest_path($f['a']);
            $sempre = in_array($f['a'], $m['sempre'], true);
            $esito = agg_scrivi_file($abs, $data, $sempre);
            if ($esito !== 'scritto' && $esito !== 'uguale') throw new RuntimeException('Impossibile scrivere ' . $f['a'] . ': ' . $esito);
            if ($esito === 'uguale') $log[] = 'File uguale, lasciato com\'era: ' . $f['a'];
            else { agg_opcache_dimentica($abs); $log[] = ($sempre ? 'File delle licenze rimesso com\'era: ' : 'File scritto: ') . $f['a'] . ' (' . agg_fmt_bytes(strlen($data)) . ')'; }
            agg_progresso($id, ++$passo, $totale, 'Copio i file: ' . basename($f['a']));
        }

        // 2b. file da togliere (quelli che servivano solo al sito di prima)
        foreach ($m['elimina'] as $e) {
            $abs = agg_dest_path($e);
            if (is_file($abs)) { if (!@unlink($abs)) throw new RuntimeException('Impossibile cancellare ' . $e); $log[] = 'File tolto: ' . $e; }
            elseif (is_dir($abs)) { agg_rimuovi_cartella($abs); $log[] = 'Cartella tolta: ' . $e; }
            else $log[] = 'Già assente: ' . $e;
            agg_progresso($id, ++$passo, $totale, 'Tolgo: ' . basename($e));
        }

        // 3. SQL
        foreach ($m['sql'] as $s) {
            $sql = $zip->getFromName($s);
            $stmts = agg_split_sql($sql);
            $tot = 0;
            $n = 0;
            $quante = count($stmts);
            agg_progresso($id, $passo, $totale, 'Eseguo ' . basename($s) . ': ' . $quante . ' istruzioni');
            foreach ($stmts as $q) {
                $tot += (int)db()->exec($q);
                $n++;
                if ($n % 20 === 0) agg_progresso($id, $passo, $totale, 'Eseguo ' . basename($s) . ': istruzione ' . $n . ' di ' . $quante);
            }
            $log[] = 'SQL ' . $s . ': ' . count($stmts) . ' istruzioni, ' . $tot . ' righe interessate.';
            agg_progresso($id, ++$passo, $totale, basename($s) . ': ' . $quante . ' istruzioni, ' . $tot . ' righe cambiate');
        }
        // 3b. test e articoli in JSON
        foreach ($m['test'] as $f) {
            $esitoTest = cms_filtro('pacchetto_test', null, (array)json_decode($zip->getFromName($f), true));
            $log[] = is_string($esitoTest) ? $esitoTest : 'Test ' . basename($f) . ': nessun modulo lo importa (manca il modulo dei test)';
            agg_progresso($id, ++$passo, $totale, 'Test: ' . basename($f, '.json'));
        }
        foreach ($m['azioni'] as $a) {
            $log[] = (string)(agg_azioni()[$a])();
            agg_progresso($id, ++$passo, $totale, 'Azione: ' . $a);
        }
        foreach ($m['articoli'] as $f) {
            $log[] = sito_importa_articolo(json_decode($zip->getFromName($f), true));
            agg_progresso($id, ++$passo, $totale, 'Articolo: ' . basename($f, '.json'));
        }
        // 3c. nome e descrizioni del sito, stile, header e footer, menu; poi le pagine fatte con l'editor (1.2.3)
        if ($m['impostazioni']) {
            foreach ($m['impostazioni'] as $k => $v) save_setting($k, sito_senza_4byte($v));
            $log[] = 'Impostazioni del sito: ' . implode(', ', array_keys($m['impostazioni'])) . '.';
            agg_progresso($id, ++$passo, $totale, 'Nome e descrizioni del sito');
        }
        // 2.35.0: SEO e AEO (voce "seo", solo le chiavi di AGG_SEO): ogni gruppo come lo salva il pannello, le altre chiavi restano.
        if ($m['seo']) {
            require_once __DIR__ . '/seo.php';
            foreach ($m['seo'] as $gruppo => $valori) seo_salva($gruppo, $valori);
            $log[] = 'SEO e AEO: ' . implode(', ', array_map(fn($g, $v) => $g . ' (' . implode(', ', array_keys($v)) . ')', array_keys($m['seo']), $m['seo'])) . '.';
            agg_progresso($id, ++$passo, $totale, 'SEO e AEO');
        }
        if ($m['editor'] !== '') {
            require_once __DIR__ . '/editor-opzioni.php';
            foreach (editor_importa(editor_importa_leggi($zip->getFromName($m['editor'])), $m['editor_ambiti'], 'pacchetto') as $r) $log[] = $r;
            agg_progresso($id, ++$passo, $totale, 'Stile, header, footer e menu');
        }
        foreach ($m['pagine'] as $f) {
            $log[] = sito_importa_pagina(json_decode($zip->getFromName($f), true));
            agg_progresso($id, ++$passo, $totale, 'Pagina: ' . basename($f, '.json'));
        }
        $zip->close();

        // 4. redirect, nella tabella del sito
        foreach ($m['redirect'] as $r) {
            $log[] = sito_salva_redirect($r['da'], $r['a']);
            agg_progresso($id, ++$passo, $totale, 'Redirect: ' . $r['da']);
        }

        agg_progresso($id, ++$passo, $totale, 'Quasi fatto');

        $stato['stato'] = 'applicato';
        if (!empty($m['due_tempi'])) $stato['secondo_tempo'] = true; // 2.40.4: questo motore ha scritto anche i file dopo il motore
        if (!empty($m['due_tempi'])) agg_ponte_togli(); // 2.41.1: il ponte non serve più (se l'hosting rifiuta, ci pensa il modulo)
        $stato['applicato'] = date('Y-m-d H:i:s');
        if (function_exists('sicurezza_log')) sicurezza_log('pacchetto', (string)($_SESSION['admin_username'] ?? 'cron'), (int)($_SESSION['admin_user_id'] ?? 0), $m['nome'] . ' (' . count($m['file']) . ' file, ' . count($m['sql']) . ' sql' . ($m['firmato'] ? ', firmato' : ', senza firma') . ')');
        $stato['log'] = $log;
        agg_salva_stato($stato);
        $sec = round(microtime(true) - $t0, 1);
        agg_progresso($id, $totale, $totale, 'Fatto in ' . $sec . ' secondi', true, true);
        return ['ok' => true, 'riassunto' => 'applicato in ' . $sec . ' secondi, snapshot ' . $snapshotId, 'log' => $log];

    } catch (Throwable $e) {
        $log[] = 'ERRORE: ' . $e->getMessage();
        agg_progresso($id, $passo, $totale, 'Errore: ' . $e->getMessage() . '. Rimetto il sito come prima.', false, false);
        if ($snapshotId) {
            try {
                $righe = agg_ripristina($snapshotId);
                $conErrori = false;
                foreach ($righe as $r) { $log[] = 'Ripristino: ' . $r; if (str_starts_with($r, 'ERRORE')) $conErrori = true; }
                $log[] = $conErrori
                    ? 'Il ripristino ha avuto errori: usa il pulsante Ripristina sullo snapshot ' . $snapshotId . ' e mandami il log.'
                    : 'Il sito e tornato come prima dell\'aggiornamento.';
            } catch (Throwable $e2) {
                $log[] = 'RIPRISTINO FALLITO: ' . $e2->getMessage() . '. Usa il pulsante Ripristina sullo snapshot ' . $snapshotId . '.';
            }
        }
        $stato['stato'] = 'fallito';
        $stato['log'] = $log;
        agg_salva_stato($stato);
        agg_progresso($id, $totale, $totale, 'Non applicato: ' . $e->getMessage(), true, false);
        return ['ok' => false, 'riassunto' => $e->getMessage(), 'log' => $log];
    } finally {
        copia_blocco_lascia();
    }
}

/** Come get_article_by_slug ma senza filtro sullo stato: serve anche per le bozze. */
function get_article_by_slug_any(string $slug): ?array {
    $st = db()->prepare('SELECT * FROM ' . tbl('articles') . ' WHERE slug = :s LIMIT 1');
    $st->execute([':s' => $slug]);
    $a = $st->fetch();
    return $a ?: null;
}

/** Il limite di caricamento del server in byte: il più piccolo fra upload_max_filesize e post_max_size (0 se non si sa). */
function agg_limite_caricamento(): int {
    $b = function (string $v): int {
        $v = trim($v); if ($v === '') return 0;
        $n = (float)$v; $u = strtolower(substr($v, -1));
        return (int)($u === 'g' ? $n * 1073741824 : ($u === 'm' ? $n * 1048576 : ($u === 'k' ? $n * 1024 : $n)));
    };
    $l = array_filter([$b((string)ini_get('upload_max_filesize')), $b((string)ini_get('post_max_size'))], fn($x) => $x > 0);
    return $l ? (int)min($l) : 0;
}

/** Controlli di sistema mostrati in cima alla pagina. */
function agg_controlli(): array {
    $c = [];
    $c[] = ['ok' => class_exists('ZipArchive'), 'testo' => 'Libreria zip (ZipArchive)'];
    $c[] = ['ok' => function_exists('gzopen'), 'testo' => 'Compressione (zlib)'];
    $c[] = ['ok' => is_writable(agg_dir()), 'testo' => 'Cartella di lavoro scrivibile: ' . agg_dir()];
    $c[] = ['ok' => is_writable(cms_uploads_dir()), 'testo' => 'Cartella immagini scrivibile: ' . cms_uploads_dir()];
    $c[] = ['ok' => is_file(agg_site_root() . '/index.php') && str_contains((string)file_get_contents(agg_site_root() . '/index.php'), 'sito/index.php'),
        'testo' => 'Sito installato nella radice: ' . agg_site_root() . '/index.php'];
    $lim = ini_get('upload_max_filesize') . ' / ' . ini_get('post_max_size');
    // 2.16.1: i pacchetti di aggiornamento pesano più di 2 MB; il requisito è almeno 8 MB.
    $limB = agg_limite_caricamento();
    $c[] = ['ok' => $limB === 0 || $limB >= 8 * 1048576, 'testo' => 'Limite di caricamento del server: ' . $lim
        . ($limB > 0 && $limB < 8 * 1048576 ? ' (serve almeno 8 MB: si alza da cPanel, MultiPHP INI Editor, upload_max_filesize e post_max_size a 8M)' : '')];
    return $c;
}

/**
 * 2.40.4: il secondo tempo di un pacchetto in due tempi. Se un motore fino alla 2.40.3 ha applicato un pacchetto con
 * "file_dopo_motore", ha scritto solo questo file (il motore nuovo) e ha segnato il pacchetto come applicato. Appena questo
 * file viene caricato (pagina Aggiornamenti, Installa ora), il pacchetto torna "in attesa" con una riga nel log: si preme
 * Applica ora e questo motore scrive il resto. Lo fa una volta sola per pacchetto (secondo_tempo nello stato).
 */
function agg_secondo_tempo(): void {
    $girati = [];
    // 2.41.2: il ponte rimasto (la pulizia dopo l'aggiornamento può essere rifiutata) si riprova a togliere a ogni giro.
    if (is_dir(dirname(__DIR__) . '/moduli/plume-motore') && !is_file(dirname(__DIR__) . '/moduli/plume-motore/motore.txt')) agg_ponte_togli();
    try {
        $dir = agg_dir('pacchetti');
        foreach (glob($dir . '/*.json') ?: [] as $f) {
            $st = json_decode((string)@file_get_contents($f), true);
            if (!is_array($st) || ($st['stato'] ?? '') !== 'applicato' || !empty($st['secondo_tempo']) || empty($st['id'])) continue;
            $zipPath = $dir . '/' . basename((string)$st['id']) . '.zip';
            if (!is_file($zipPath)) continue;
            $z = new ZipArchive();
            if ($z->open($zipPath) !== true) continue;
            $man = json_decode((string)$z->getFromName('manifest.json'), true);
            $z->close();
            if (!is_array($man) || (empty($man['file_dopo_motore']) && empty($man['elimina_dopo_motore']))) continue;
            $st['stato'] = 'in_attesa';
            $st['secondo_tempo'] = false;
            $st['applicato'] = null;
            $st['log'] = array_merge((array)($st['log'] ?? []), ['Primo tempo fatto: il motore degli aggiornamenti è nuovo. Il resto della versione si installa da solo alla prossima pagina del pannello (oppure premi Applica ora).']);
            agg_salva_stato($st);
            $girati[] = (string)$st['id'];
        }
        // 2.41.1: il secondo tempo parte da solo, a fine pagina, in una pagina del pannello (non in quelle del sito, per non far
        // aspettare un visitatore). Prima serviva un secondo Applica ora.
        if ($girati && PHP_SAPI !== 'cli' && str_contains(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/admin/')) {
            register_shutdown_function('agg_secondo_tempo_da_solo', $girati);
        }
    } catch (Throwable $e) {
        error_log('agg_secondo_tempo: ' . $e->getMessage());
    }
}

/** 2.41.1: toglie il ponte del motore (new/moduli/plume-motore/), senza mai fermare niente se non ci riesce. */
function agg_ponte_togli(): void {
    try {
        $d = agg_dest_path(AGG_PONTE);
        if (!is_dir($d)) return;
        foreach (['modulo.php', 'motore.txt', 'ultimo-tentativo.txt'] as $f) if (is_file($d . '/' . $f)) @unlink($d . '/' . $f);
        @rmdir($d);
    } catch (Throwable $e) {
        error_log('agg_ponte_togli: ' . $e->getMessage());
    }
}

/** 2.41.1: applica i pacchetti rimessi in attesa da agg_secondo_tempo(), uno alla volta, con un blocco su file. */
function agg_secondo_tempo_da_solo(array $ids): void {
    try {
        if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
        elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
        @ignore_user_abort(true);
        @set_time_limit(600);
        $blocco = @fopen(agg_dir() . '/.secondo-tempo.lock', 'c');
        if (!$blocco || !flock($blocco, LOCK_EX | LOCK_NB)) return;
        foreach ($ids as $id) {
            $st = agg_leggi_stato($id);
            if (!$st || ($st['stato'] ?? '') !== 'in_attesa' || ($st['applica_dal'] ?? '') > date('Y-m-d')) continue;
            $res = agg_applica($id);
            error_log('plumeCMS, secondo tempo da solo: ' . ($st['nome'] ?? $id) . ': ' . ($res['ok'] ? 'applicato' : 'fallito, ' . $res['riassunto']));
        }
        flock($blocco, LOCK_UN);
        fclose($blocco);
    } catch (Throwable $e) {
        error_log('agg_secondo_tempo_da_solo: ' . $e->getMessage());
    }
}
if (function_exists('agg_dir')) agg_secondo_tempo();
