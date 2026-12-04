<?php
/**
 * 2.42.0: il controllo dei file del CMS. tools/cms-pacchetto.py scrive includes/impronte.json (versione e sha256 di ogni
 * file che spedisce, percorsi relativi alla cartella del CMS) nello zip completo e nel pacchetto di aggiornamento. Qui si
 * confronta l'elenco con il disco:
 *  - cambiati: file dell'elenco con un contenuto diverso;
 *  - mancanti: file dell'elenco che non ci sono (non contano docs/ e install/: la cartella install si toglie da Sicurezza);
 *  - in più: file PHP dentro includes/, admin/, api/, sito/, addon/ che non sono nell'elenco (il segno tipico di un file
 *    messo da qualcun altro). Fuori: includes/config.local*.php (la configurazione e le sue copie del Cambia database);
 *    moduli/, temi/ (salvo i temi di serie, che sono nell'elenco), uploads/, aggiornamenti/, logs/ non si cercano.
 * Il risultato si salva nell'impostazione file_controllo e si mostra in Sicurezza > Stato ("File del CMS") e, se ci sono
 * differenze, come avviso nella dashboard. Lo rifà il giro quotidiano (includes/giro.php) e il pulsante "Controlla adesso".
 * Senza includes/impronte.json (un sito aggiornato con pacchetti fatti prima della 2.42.0) il riquadro lo dice.
 * Il file impronte.json non si apre dal web: sta in includes/, vietata dal .htaccess.
 */

const IMPRONTE_CARTELLE_PHP = ['includes', 'admin', 'api', 'sito', 'addon'];
const IMPRONTE_MASSIMO_ELENCO = 200; // righe salvate per ogni elenco (i numeri sono sempre interi)

function impronte_file(): string {
    return cms_radice() . '/includes/impronte.json';
}

/** L'elenco spedito: ['versione' => ..., 'file' => [percorso => sha256]] oppure null. */
function impronte_leggi(): ?array {
    $f = impronte_file();
    if (!is_file($f)) return null;
    $j = json_decode((string)@file_get_contents($f), true);
    if (!is_array($j) || !is_array($j['file'] ?? null)) return null;
    $file = [];
    foreach ($j['file'] as $p => $h) {
        $p = (string)$p;
        // Solo percorsi relativi puliti: niente "..", niente barra iniziale.
        if ($p === '' || $p[0] === '/' || str_contains($p, '..') || str_contains($p, '\\') || !preg_match('/^[a-f0-9]{64}$/D', (string)$h)) continue;
        $file[$p] = (string)$h;
    }
    return ['versione' => (string)($j['versione'] ?? ''), 'file' => $file];
}

/** Il file PHP fuori elenco va ignorato? (la configurazione e le sue copie) */
function impronte_escluso(string $rel): bool {
    // 2.47.0: sulla console (hubble.plumecms.it) l'addon della console non è nell'elenco quando il sito ha preso l'aggiornamento
    // normale (lo zip della console lo porta, con il suo elenco): i suoi file non sono "in più".
    if (str_starts_with($rel, 'addon/hubble/') && function_exists('cms_hubble_console_qui') && cms_hubble_console_qui()) return true;
    // 2.68.0: sul sito ufficiale l'addon della vendita delle licenze arriva con il pacchetto del sito, non con il prodotto.
    if (str_starts_with($rel, 'addon/licenze-vendita/') && function_exists('cms_sito_ufficiale_qui') && cms_sito_ufficiale_qui()) return true;
    return (bool)preg_match('~^includes/config\.local[^/]*\.php$~', $rel);
}

/** Controlla adesso e salva il risultato. Non lancia eccezioni. */
function impronte_controlla(): array {
    // La versione letta dal disco: dopo un aggiornamento fatto in questa stessa richiesta cms_versione() dice ancora quella di prima.
    $vDisco = trim((string)@file_get_contents(cms_radice() . '/VERSIONE'));
    $r = ['quando' => time(), 'versione_cms' => $vDisco !== '' ? $vDisco : cms_versione(), 'versione_impronte' => '', 'senza_impronte' => false,
        'controllati' => 0, 'cambiati' => [], 'mancanti' => [], 'in_piu' => [], 'n_cambiati' => 0, 'n_mancanti' => 0, 'n_in_piu' => 0, 'errore' => ''];
    try {
        $imp = impronte_leggi();
        if (!$imp) {
            $r['senza_impronte'] = true;
        } else {
            $r['versione_impronte'] = $imp['versione'];
            $base = cms_radice();
            foreach ($imp['file'] as $rel => $sha) {
                $abs = $base . '/' . $rel;
                if (!is_file($abs)) {
                    if (!str_starts_with($rel, 'docs/') && !str_starts_with($rel, 'install/')) $r['mancanti'][] = $rel;
                    continue;
                }
                $r['controllati']++;
                if (!hash_equals($sha, (string)@hash_file('sha256', $abs))) $r['cambiati'][] = $rel;
            }
            foreach (IMPRONTE_CARTELLE_PHP as $c) {
                $dir = $base . '/' . $c;
                if (!is_dir($dir)) continue;
                $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::LEAVES_ONLY);
                foreach ($it as $f) {
                    if (!$f->isFile() || !preg_match('/\.(php\d?|phtml|phar|phps|pht)$/i', $f->getFilename())) continue;
                    $rel = $c . '/' . str_replace('\\', '/', substr($f->getPathname(), strlen($dir) + 1));
                    if (!isset($imp['file'][$rel]) && !impronte_escluso($rel)) $r['in_piu'][] = $rel;
                }
            }
            foreach (['cambiati', 'mancanti', 'in_piu'] as $k) {
                sort($r[$k]);
                $r['n_' . $k] = count($r[$k]);
                $r[$k] = array_slice($r[$k], 0, IMPRONTE_MASSIMO_ELENCO);
            }
        }
    } catch (Throwable $e) {
        $r['errore'] = $e->getMessage();
        error_log('impronte: ' . $e->getMessage());
    }
    try { save_setting('file_controllo', json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); } catch (Throwable $e) { error_log('impronte, salvataggio: ' . $e->getMessage()); }
    // 2.43.0: file cambiati in più di prima = evento grave per Hubble (rapporto subito, se il sito è collegato a una console).
    if (is_file(__DIR__ . '/hubble.php')) {
        try { require_once __DIR__ . '/hubble.php'; if (function_exists('hubble_controlla_file')) hubble_controlla_file($r); } catch (Throwable $e) { error_log('impronte, Hubble: ' . $e->getMessage()); }
    }
    return $r;
}

/** L'ultimo risultato salvato, o null. */
function impronte_ultimo(): ?array {
    $r = json_decode((string)get_setting('file_controllo', ''), true);
    return is_array($r) && isset($r['quando']) ? $r : null;
}

/** L'ultimo risultato vale ancora? (dopo un aggiornamento va rifatto: i file e l'elenco sono cambiati insieme) */
function impronte_attuale(?array $r): bool {
    return $r !== null && (string)($r['versione_cms'] ?? '') === cms_versione();
}

/** Quante differenze dice il risultato (0 se è vecchio o senza elenco). */
function impronte_differenze(?array $r): int {
    if (!impronte_attuale($r) || !empty($r['senza_impronte'])) return 0;
    return (int)($r['n_cambiati'] ?? 0) + (int)($r['n_mancanti'] ?? 0) + (int)($r['n_in_piu'] ?? 0);
}
