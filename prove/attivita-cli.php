<?php
// Comandi da riga di comando per le prove dei dati dell'attività (3.1.0, pacchetto B: prova-310-attivita.js, attacchi-310-attivita.js).
// Stampa JSON. Mai nel prodotto.
// uso: php prove/attivita-cli.php <cartella CMS> <comando> [argomenti]
//   azzera                    dati dell'attività, campi dell'Organizzazione usati qui, sedi, pagine di prova, footer di prima
//   quadro                    attivita_quadro()
//   dati                      l'impostazione attivita_dati
//   org                       il gruppo org della configurazione SEO
//   org-salva <json>          seo_salva('org', ...)
//   jsonld <percorso>         il JSON-LD calcolato di quell'indirizzo (seo_jsonld_di)
//   privacy                   una pagina pubblicata /privacy-policy/ (prova)
//   pubblica <id>             pubblica una pagina
//   sede-orari                orari, coordinate e foto nella sede principale
//   footer-aggiungi <json>    aggiunge al footer pubblicato una sezione con un widget: {"tipo":"social","impostazioni":{...}}
//   footer-ripristina         rimette il footer com'era prima della prima aggiunta
//   social-visibili           attivita_social_visibili()
//   redattore <crea|elimina>  l'utente redattore "att_prova_red" (password Red-Attivita-Prova-2026)
//   sql <query>               una query con {p} al posto del prefisso
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
require $argv[1] . '/includes/config.php';
require_once $argv[1] . '/includes/sito-seo.php';
require_once $argv[1] . '/includes/seo.php';
require_once $argv[1] . '/includes/sedi.php';
require_once $argv[1] . '/includes/editor-controlli.php';
require_once $argv[1] . '/includes/editor.php';
require_once $argv[1] . '/includes/contenuti.php';
if (is_file($argv[1] . '/includes/attivita-dati.php')) require_once $argv[1] . '/includes/attivita-dati.php';
$cmd = $argv[2] ?? '';
$esci = function ($x) { echo json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; exit; };
$footer = function () { return db()->query('SELECT * FROM ' . tbl('modelli') . " WHERE tipo = 'footer' AND status = 'published' AND cestino IS NULL ORDER BY predefinito DESC, id LIMIT 1")->fetch(); };
$svuota = function () { if (is_file($GLOBALS['argv'][1] . '/includes/pagine-pronte.php')) { require_once $GLOBALS['argv'][1] . '/includes/pagine-pronte.php'; if (function_exists('pp_svuota')) pp_svuota('prova dati dell\'attività'); } };
switch ($cmd) {
    case 'azzera':
        db()->prepare('DELETE FROM ' . tbl('settings') . ' WHERE setting_key = ?')->execute(['attivita_dati']);
        seo_salva('org', ['nome_legale' => '', 'piva' => '', 'telefono' => '', 'email' => '', 'indirizzo' => '', 'p_google' => '', 'sameas' => '', 'nome' => (string)cms_impostazione('sito_nome', CMS_NOME)]);
        sedi_salva_elenco([]);
        db()->exec('DELETE FROM ' . tbl('pages') . " WHERE slug LIKE 'cookie-policy%' OR slug = 'privacy-policy'");
        $b = (string)get_setting('prova_attivita_footer', '');
        if ($b !== '' && ($f = $footer())) { db()->prepare('UPDATE ' . tbl('modelli') . ' SET struttura = ? WHERE id = ?')->execute([$b, $f['id']]); db()->prepare('DELETE FROM ' . tbl('settings') . ' WHERE setting_key = ?')->execute(['prova_attivita_footer']); }
        $svuota();
        $esci(['azzerato' => true]);
    case 'quadro': $esci(attivita_quadro(true));
    case 'dati': $esci(attivita_valori());
    case 'org': $esci(seo_cfg()['org']);
    case 'org-salva': seo_salva('org', json_decode((string)($argv[3] ?? '{}'), true) ?: []); $svuota(); $esci(seo_cfg(true)['org']);
    case 'jsonld': editor_carica_widget_esterni(); $esci(seo_jsonld_di((string)($argv[3] ?? '/')));
    case 'privacy':
        db()->exec('DELETE FROM ' . tbl('pages') . " WHERE slug = 'privacy-policy'");
        $id = contenuti_salva('pagine', 0, ['title' => 'Informativa privacy', 'slug' => 'privacy-policy', 'stato' => 'pubblicato', 'contenuto' => '<p>Informativa privacy di prova.</p>', 'robots' => 'index']);
        $svuota(); $esci(['id' => $id]);
    case 'pubblica':
        db()->prepare('UPDATE ' . tbl('pages') . " SET status = 'published' WHERE id = ?")->execute([(int)($argv[3] ?? 0)]);
        $svuota(); $esci(['ok' => true]);
    case 'sede-orari':
        $s = sedi_principale();
        if (!$s) $esci(['errore' => 'nessuna sede']);
        $s['orari'] = ['lun' => '9:00-13:00, 15:00-19:00', 'mar' => '9:00-13:00, 15:00-19:00', 'mer' => '9:00-13:00, 15:00-19:00', 'gio' => '9:00-13:00, 15:00-19:00', 'ven' => '9:00-13:00, 15:00-19:00', 'sab' => '9:00-12:30', 'dom' => 'Chiuso'];
        $s['lat'] = '44.4949'; $s['lng'] = '11.3426';
        $esci(['sede' => sedi_salva($s)]);
    case 'footer-aggiungi':
        $f = $footer();
        if (!$f) $esci(['errore' => 'nessun footer']);
        if ((string)get_setting('prova_attivita_footer', '') === '') save_setting('prova_attivita_footer', (string)$f['struttura']);
        $w = json_decode((string)($argv[3] ?? '{}'), true) ?: [];
        $a = json_decode((string)$f['struttura'], true) ?: ['elementi' => []];
        $a['elementi'][] = editor_sezione([editor_widget((string)$w['tipo'], (array)($w['impostazioni'] ?? []))], []);
        db()->prepare('UPDATE ' . tbl('modelli') . ' SET struttura = ? WHERE id = ?')->execute([json_encode(editor_valida($a), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $f['id']]);
        $svuota(); $esci(['ok' => true]);
    case 'footer-ripristina':
        $b = (string)get_setting('prova_attivita_footer', '');
        if ($b !== '' && ($f = $footer())) { db()->prepare('UPDATE ' . tbl('modelli') . ' SET struttura = ? WHERE id = ?')->execute([$b, $f['id']]); db()->prepare('DELETE FROM ' . tbl('settings') . ' WHERE setting_key = ?')->execute(['prova_attivita_footer']); }
        $svuota(); $esci(['ok' => true]);
    case 'social-visibili': $esci(function_exists('attivita_social_visibili') ? attivita_social_visibili() : []);
    case 'sql':
        $q = str_replace('{p}', DB_PREFIX, (string)($argv[3] ?? ''));
        $st = db()->query($q);
        $esci($st && stripos(ltrim($q), 'SELECT') === 0 ? $st->fetchAll(PDO::FETCH_ASSOC) : ['ok' => true]);
    case 'redattore':
        $u = 'att_prova_red';
        db()->prepare('DELETE FROM ' . tbl('users') . ' WHERE username = ?')->execute([$u]);
        if (($argv[3] ?? '') === 'elimina') $esci(['eliminato' => $u]);
        db()->prepare('INSERT INTO ' . tbl('users') . ' (username, password_hash, display_name, email, role) VALUES (?, ?, ?, ?, ?)')->execute([$u, function_exists('sicurezza_password_hash') ? sicurezza_password_hash('Red-Attivita-Prova-2026') : password_hash('Red-Attivita-Prova-2026', PASSWORD_DEFAULT), 'Redattore prova attività', 'att_prova_red@esempio.it', 'editor']);
        $esci(['creato' => $u]);
    default: $esci(['errore' => 'comando sconosciuto']);
}
