<?php
/**
 * 3.0.0, gruppo "locali": aiuti da riga di comando per prove/prova-300-locali.js e prove/attacchi-300-locali.js. Mai nel prodotto.
 * uso: php prove/locali300-cli.php <cartella CMS> <comando> [argomenti]   (stampa JSON)
 *   addon <nome> <0|1>                     accende o spegne un addon (eventi-iscrizione, prenotazioni, statistiche)
 *   pagina <slug> <tipo> [JSON]            pagina pubblicata con un widget (e le impostazioni date)
 *   tutti <slug> [evento] [piantina]       pagina con i dieci widget, uno per sezione, con dati d'esempio
 *   evento <titolo> <posti> <giorni> [attesa 0|1] [occupati]   evento pubblicato fra N giorni, con N iscritti confermati
 *   iscritti <evento>                      le iscrizioni dell'evento
 *   cancella <evento> <email>              cancella un'iscrizione (libera un posto)
 *   piantina <nome>                        piantina con quattro tavoli (1, 2, 3, 4)
 *   giorni <calendario> <dal> <al> <stato> [prezzo]   segna giorni
 *   sql "<query>"                          una query ({p} = prefisso); stampa le righe
 *   attesa <lista>                         chi c'è nella lista
 *   offri <lista>                          offre il posto al primo (come il pannello) e stampa il codice del link
 *   scadi <id>                             fa scadere l'offerta (ora nel passato) e fa girare la lista
 *   giro                                   il giro della lista d'attesa, subito
 *   render <tipo> [JSON] [percorso]        il disegno del widget (come sul sito)
 *   pulisci                                toglie pagine "l300-*", righe del gruppo, limiti
 */
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$_SERVER['REQUEST_URI'] = '/';
$dir = $argv[1] ?? '';
$cmd = $argv[2] ?? '';
if ($dir === '') { fwrite(STDERR, "uso: locali300-cli.php <cartella CMS> <comando>\n"); exit(2); }
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
require_once $dir . '/includes/cms.php';
require_once $dir . '/includes/moduli.php';
require_once $dir . '/includes/locali-motore.php';
$esci = function ($x) { echo json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; exit; };
$editor = function () use ($dir) {
    require_once $dir . '/includes/contenuti.php';
    require_once $dir . '/includes/editor-controlli.php';
    require_once $dir . '/includes/editor.php';
    editor_carica_widget_esterni();
};
$pagina = function (string $slug, string $titolo, array $widget) {
    $sez = [];
    foreach ($widget as $w) $sez[] = ['id' => editor_id(), 'tipo' => 'sezione', 'impostazioni' => [], 'figli' => [['id' => editor_id(), 'tipo' => 'colonna', 'impostazioni' => [], 'figli' => [$w]]]];
    $st = db()->prepare('SELECT id FROM ' . tbl('pages') . ' WHERE slug = ?');
    $st->execute([$slug]);
    $id = (int)$st->fetchColumn();
    if (!$id) { db()->prepare('INSERT INTO ' . tbl('pages') . " (title, slug, status) VALUES (?, ?, 'published')")->execute([$titolo, $slug]); $id = (int)db()->lastInsertId(); }
    editor_salva($id, editor_valida(['elementi' => $sez]), true, 'prova', 'pagina di prova');
    if (function_exists('pp_svuota')) pp_svuota('prova');
    return $id;
};
$w = function (string $tipo, array $imp = []) { return array_replace_recursive(editor_widget($tipo), ['impostazioni' => $imp]); };

switch ($cmd) {
    case 'addon':
        require_once $dir . '/includes/addon.php';
        addon_attiva((string)$argv[3], ($argv[4] ?? '1') === '1');
        if (file_exists($dir . '/includes/pagine-pronte.php')) { require_once $dir . '/includes/pagine-pronte.php'; pp_svuota('prova'); }
        $esci(['attivi' => cms_addon_attivi()]);
    case 'pagina':
        $editor();
        $id = $pagina((string)$argv[3], 'Prova locali', [$w((string)$argv[4], json_decode($argv[5] ?? '{}', true) ?: [])]);
        $esci(['id' => $id, 'percorso' => '/' . $argv[3] . '/']);
    case 'tutti':
        $editor();
        $ev = (string)($argv[4] ?? ''); $pi = (string)($argv[5] ?? '');
        $lista = [
            $w('whatsapp_fisso', ['numero' => '+39 333 1234567', 'fumetto_dopo' => 2]),
            $w('orario_corsi'),
            $w('calendario_eventi', $ev !== '' ? ['fonte' => 'addon'] : ['fonte' => 'qui']),
            $w('arriviamo'),
            $w('zona_servita', ['sede' => '']),
            $w('calendario_disponibilita', ['calendario' => 'casa-prova']),
            $w('piantina_sala', ['piantina' => $pi]),
            $w('lista_attesa', $ev !== '' ? ['fonte' => 'evento', 'evento' => $ev, 'quando' => 'sempre'] : ['fonte' => 'libera']),
            $w('posti_rimasti', ['evento' => $ev]),
            $w('biglietto_visita', ['email' => 'anna@bottega.test', 'social' => [['rete' => 'instagram', 'url' => 'https://instagram.com/bottegarossi']]]),
        ];
        $id = $pagina((string)$argv[3], 'I widget dei locali', $lista);
        $esci(['id' => $id, 'percorso' => '/' . $argv[3] . '/']);
    case 'evento':
        if (!wl_eventi_acceso()) $esci(['errore' => 'addon spento']);
        evi_schema();
        $titolo = (string)$argv[3]; $posti = (int)$argv[4]; $giorni = (int)$argv[5]; $attesa = ($argv[6] ?? '0') === '1'; $occ = (int)($argv[7] ?? 0);
        $ts = strtotime('today 20:00') + $giorni * 86400;
        $slug = 'l300-' . substr(md5($titolo . microtime()), 0, 8);
        db()->prepare('INSERT INTO ' . tbl('evi_eventi') . " (slug, titolo, inizio, inizio_ts, fine_ts, luogo, indirizzo, descrizione, foto, prezzo, posti, max_persona, chiusura_ts, attesa, stato, aggiornato, creato) VALUES (?,?,?,?,?,'Trattoria da Anna','Via Prova 1','Una serata di prova.','','',?,4,0,?, 'pubblicato', NOW(), NOW())")
            ->execute([$slug, $titolo, date('Y-m-d H:i:s', $ts), $ts, $ts + 7200, $posti, $attesa ? 1 : 0]);
        $id = (int)db()->lastInsertId();
        for ($i = 0; $i < $occ; $i++) db()->prepare('INSERT INTO ' . tbl('evi_iscrizioni') . " (evento_id, codice, nome, email, telefono, posti, stato, consenso_at, ip, creato, aggiornato) VALUES (?, ?, ?, ?, '', 1, 'confermata', NOW(), '', NOW(), NOW())")
            ->execute([$id, bin2hex(random_bytes(16)), 'Iscritto ' . ($i + 1), 'iscritto' . ($i + 1) . '-' . $id . '@prova.test']);
        $esci(['id' => $id, 'slug' => $slug, 'percorso' => '/evento/' . $slug . '/']);
    case 'iscritti':
        wl_eventi_acceso();
        $st = db()->prepare('SELECT id, nome, email, stato, posti FROM ' . tbl('evi_iscrizioni') . ' WHERE evento_id = ? ORDER BY id');
        $st->execute([(int)$argv[3]]);
        $esci($st->fetchAll());
    case 'cancella':
        wl_eventi_acceso();
        $st = db()->prepare('SELECT * FROM ' . tbl('evi_iscrizioni') . ' WHERE evento_id = ? AND email = ?');
        $st->execute([(int)$argv[3], (string)$argv[4]]);
        $i = $st->fetch();
        $esci(['ok' => $i ? evi_cancella($i, 'attivita') : false]);
    case 'piantina':
        $id = wl_piantina_salva(0, (string)($argv[3] ?? 'Sala di prova'), ['larghezza' => 12, 'altezza' => 8, 'note' => '', 'tavoli' => [
            ['numero' => '1', 'posti' => 2, 'forma' => 'tondo', 'x' => 1, 'y' => 1, 'l' => 2, 'a' => 2, 'zona' => 'Finestra'],
            ['numero' => '2', 'posti' => 4, 'forma' => 'quadrato', 'x' => 4, 'y' => 1, 'l' => 2, 'a' => 2, 'zona' => ''],
            ['numero' => '3', 'posti' => 6, 'forma' => 'lungo', 'x' => 7, 'y' => 1, 'l' => 4, 'a' => 2, 'zona' => ''],
            ['numero' => '4', 'posti' => 4, 'forma' => 'quadrato', 'x' => 1, 'y' => 5, 'l' => 2, 'a' => 2, 'zona' => 'Dehors']]]);
        $esci(['id' => $id, 'tavoli' => array_column(wl_piantina((string)$id)['tavoli'], 'id', 'numero')]);
    case 'giorni':
        $esci(['n' => wl_segna_giorni((string)$argv[3], (string)$argv[4], (string)$argv[5], (string)$argv[6], (string)($argv[7] ?? ''))]);
    case 'sql':
        $q = str_replace('{p}', DB_PREFIX, (string)$argv[3]);
        $st = db()->query($q);
        $esci(stripos(ltrim($q), 'select') === 0 || stripos(ltrim($q), 'show') === 0 ? $st->fetchAll() : ['righe' => $st->rowCount()]);
    case 'attesa':
        $esci(wl_lista((string)$argv[3]));
    case 'offri':
        // Come wl_offri_al_primo, ma il codice si stampa (le prove non leggono la posta per questo).
        $lista = (string)$argv[3];
        $id = wl_offri_al_primo($lista);
        $esci(['id' => $id]);
    case 'codice':
        // Un codice nuovo per un'offerta aperta (le prove lo usano al posto di quello dell'email, che non leggono).
        $c = bin2hex(random_bytes(24));
        db()->prepare('UPDATE ' . tbl('wl_attesa') . " SET token = ? WHERE id = ? AND stato = 'offerto'")->execute([hash('sha256', $c), (int)$argv[3]]);
        $esci(['codice' => $c]);
    case 'scadi':
        db()->prepare('UPDATE ' . tbl('wl_attesa') . " SET offerta_scade = ? WHERE id = ?")->execute([date('Y-m-d H:i:s', time() - 60), (int)$argv[3]]);
        wl_attesa_giro(true);
        $esci(['ok' => true]);
    case 'giro':
        wl_attesa_giro(true);
        $esci(['ok' => true]);
    case 'render':
        $editor();
        $imp = editor_valori((string)$argv[3], editor_pulisci_impostazioni((string)$argv[3], json_decode($argv[4] ?? '{}', true) ?: []));
        $html = (string)editor_disegna_registrato((string)$argv[3], $imp, ['id' => 'w1', 'sel' => '.ed-w1', 'anteprima' => false, 'percorso' => (string)($argv[5] ?? '/'), 'css' => []]);
        $esci(['html' => $html]);
    case 'servizio':
        // Un servizio dell'addon Prenotazioni con una persona disponibile tutti i giorni (per la fonte "prenotazioni").
        require_once $dir . '/addon/prenotazioni/includes/prenotazioni.php';
        pren_schema();
        // Una volta sola: con due persone nell'addon le email dell'addon cambiano (riga "Con") e altre prove lo notano.
        $gia = db()->query('SELECT id, risorse FROM ' . tbl('pren_servizi') . " WHERE nome = 'Visita della casa' AND ordine = 98 ORDER BY id LIMIT 1")->fetch();
        if ($gia) $esci(['id' => (int)$gia['id'], 'risorsa' => (int)$gia['risorse']]);
        $ora = date('Y-m-d H:i:s');
        $tutti = array_fill_keys(['lun', 'mar', 'mer', 'gio', 'ven', 'sab', 'dom'], '9:00-18:00');
        db()->prepare('INSERT INTO ' . tbl('pren_risorse') . " (nome, descrizione, orari, ferie, attivo, ordine, creato) VALUES ('Prova locali', '', ?, '[]', 1, 98, ?)")->execute([json_encode($tutti), $ora]);
        $rid = (int)db()->lastInsertId();
        db()->prepare('INSERT INTO ' . tbl('pren_servizi') . " (nome, durata, pausa, prezzo, risorse, attivo, ordine, creato) VALUES ('Visita della casa', 60, 0, '', ?, 1, 98, ?)")->execute([(string)$rid, $ora]);
        $esci(['id' => (int)db()->lastInsertId(), 'risorsa' => $rid]);
    case 'smtp':
        save_setting('posta_smtp', json_encode(['host' => '127.0.0.1', 'porta' => (int)$argv[3], 'sicurezza' => 'nessuna', 'utente' => '', 'password' => '', 'mittente' => 'sito@bottega.test', 'nome' => 'Bottega Rossi']));
        save_setting('notifica_email', 'avvisi@bottega.test');
        $esci(['ok' => true]);
    case 'utente':
        require_once $dir . '/includes/sicurezza-password.php';
        [$nome, $ruolo, $pw] = [(string)$argv[3], (string)$argv[4], (string)$argv[5]];
        $st = db()->prepare('SELECT id FROM ' . tbl('users') . ' WHERE username = ?'); $st->execute([$nome]);
        if ($id = (int)$st->fetchColumn()) db()->prepare('UPDATE ' . tbl('users') . ' SET role = ?, password_hash = ? WHERE id = ?')->execute([$ruolo, sicurezza_password_hash($pw), $id]);
        else { db()->prepare('INSERT INTO ' . tbl('users') . ' (username, email, display_name, role, password_hash) VALUES (?,?,?,?,?)')->execute([$nome, $nome . '@bottega.test', ucfirst($nome), $ruolo, sicurezza_password_hash($pw)]); $id = (int)db()->lastInsertId(); }
        $esci(['id' => $id]);
    case 'pulisci':
        wl_installa();
        db()->query('DELETE FROM ' . tbl('pages') . " WHERE slug LIKE 'l300-%'");
        foreach (['wl_disponibilita', 'wl_piantine', 'wl_richieste', 'wl_attesa', 'wl_cap', 'wl_limiti'] as $t) db()->query('DELETE FROM ' . tbl($t));
        $esci(['ok' => true]);
}
fwrite(STDERR, "comando sconosciuto\n"); exit(2);
