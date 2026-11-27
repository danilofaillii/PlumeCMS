<?php
/**
 * Aiuti da riga di comando per prova-crm-ads.js (addon CRM Ads Evolution, 2.41.0). Mai nel prodotto.
 * uso: php prove/crm-cli.php <cartella CMS> <comando> [argomenti]
 *   semina              un form "Prenota una degustazione" (con i campi dell'esempio della specifica), un form con il file
 *                       dopo la conferma (download), un evento pubblicato, un servizio con una persona (Prenotazioni, se
 *                       acceso), un test pubblicato con l'email del risultato (Test, se acceso). Stampa gli id in JSON.
 *   coda                le righe della coda dell'addon (senza il corpo, più il corpo decodificato in "dati")
 *   anticipa            i nuovi tentativi in coda diventano "adesso"
 *   giro                il passo del cron frequente dell'addon (crm_giro)
 *   svuota              svuota la coda
 *   azzera              svuota la coda e toglie la configurazione (indirizzo, segreto, interruttore)
 *   accendi | spegni    accende o spegne l'addon (come Impostazioni > Addon)
 *   locale <host:porta> aggiunge CMS_WEBHOOK_LOCALE al config.local.php se manca; stampa quello in uso (per gli attacchi)
 *   evento <json|@file> moduli_inviato() con quei dati (un visitatore finto): l'invio parte alla fine dello script, come sul sito
 *   cfg                 la configurazione salvata (il segreto resta cifrato: stampa solo se c'è e se si decifra)
 *   sql "<query>"       righe in JSON ({p} = prefisso)
 */
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$_SERVER['REQUEST_URI'] = '/';
[$dir, $cmd] = [$argv[1] ?? '', $argv[2] ?? ''];
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
require_once $dir . '/includes/cms.php';
require_once $dir . '/includes/moduli.php';
$crm = $dir . '/addon/crm-ads-evolution/includes/crm.php';
$out = fn($x) => print(json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");

switch ($cmd) {
    case 'semina':
        require_once $dir . '/includes/newsletter.php';
        require_once $dir . '/includes/form.php';
        newsletter_schema(); form_schema();
        $ids = [];
        $prendi = function (string $slug) { $st = db()->prepare('SELECT id FROM ' . tbl('moduli') . ' WHERE slug = ?'); $st->execute([$slug]); return (int)$st->fetchColumn(); };
        $campi = [
            ['etichetta' => 'Nome', 'tipo' => 'testo', 'obbligatorio' => true, 'attributo' => 'NOME'],
            ['etichetta' => 'Cognome', 'tipo' => 'testo', 'obbligatorio' => true, 'attributo' => 'COGNOME'],
            ['etichetta' => 'Email', 'tipo' => 'email', 'obbligatorio' => true, 'attributo' => 'EMAIL'],
            ['etichetta' => 'Telefono', 'tipo' => 'telefono'],
            ['etichetta' => 'Azienda', 'tipo' => 'testo'],
            ['etichetta' => 'Quanti coperti?', 'tipo' => 'numero', 'obbligatorio' => true],
            ['etichetta' => 'Data preferita', 'tipo' => 'data'],
            ['etichetta' => 'Allergie o intolleranze', 'tipo' => 'testolungo'],
            ['etichetta' => 'Cosa ti interessa', 'tipo' => 'multiscelta', 'opzioni' => "Pranzo\nCena\nCorso"],
            ['etichetta' => 'Messaggio', 'tipo' => 'testolungo'],
        ];
        $ids['form'] = form_salva($prendi('prenota-una-degustazione'), ['nome' => 'Prenota una degustazione', 'slug' => 'prenota-una-degustazione', 'titolo' => 'Prenota una degustazione', 'campi' => $campi, 'attivo' => 1, 'avviso' => 0,
            'consenso' => 'Ho letto l\'informativa privacy e acconsento al trattamento dei dati.']);
        $lista = (int)newsletter_lista_principale();
        $ids['download'] = form_salva($prendi('scarica-la-guida'), ['nome' => 'Scarica la guida', 'slug' => 'scarica-la-guida', 'titolo' => 'Scarica la guida', 'attivo' => 1, 'avviso' => 0,
            'campi' => [['etichetta' => 'Nome', 'tipo' => 'testo', 'obbligatorio' => true, 'attributo' => 'NOME'], ['etichetta' => 'Email', 'tipo' => 'email', 'obbligatorio' => true, 'attributo' => 'EMAIL']],
            'lista_id' => $lista, 'lista_conferma' => 1]);
        // Il file da dare dopo la conferma: basta che ci sia il nome (la consegna vera la prova prova-omaggio.js).
        db()->prepare('UPDATE ' . tbl('moduli') . ' SET omaggio = ? WHERE id = ?')->execute(['guida-di-prova', $ids['download']]);
        if (cms_modulo('eventi-iscrizione')) {
            require_once $dir . '/addon/eventi-iscrizione/includes/eventi.php';
            evi_schema();
            db()->prepare('DELETE FROM ' . tbl('evi_eventi') . " WHERE slug = 'serata-crm'")->execute();
            $ts = strtotime('+20 days 20:00');
            db()->prepare('INSERT INTO ' . tbl('evi_eventi') . " (slug, titolo, inizio, inizio_ts, fine_ts, luogo, descrizione, posti, max_persona, stato, creato, aggiornato) VALUES ('serata-crm', 'Serata di degustazione', ?, ?, ?, 'In negozio', 'Una serata.', 20, 4, 'pubblicato', NOW(), NOW())")
                ->execute([date('Y-m-d H:i:s', $ts), $ts, $ts + 7200]);
            $ids['evento'] = (int)db()->lastInsertId();
        }
        if (cms_modulo('prenotazioni')) {
            require_once $dir . '/addon/prenotazioni/includes/prenotazioni.php';
            pren_schema();
            db()->exec('DELETE FROM ' . tbl('pren_servizi') . " WHERE nome = 'Consulenza CRM'");
            db()->exec('DELETE FROM ' . tbl('pren_risorse') . " WHERE nome = 'Anna CRM'");
            $tutti = '9:00-18:00';
            db()->prepare('INSERT INTO ' . tbl('pren_risorse') . " (nome, descrizione, orari, ferie, attivo, ordine, creato) VALUES ('Anna CRM', '', ?, '[]', 1, 1, NOW())")
                ->execute([json_encode(['lun' => $tutti, 'mar' => $tutti, 'mer' => $tutti, 'gio' => $tutti, 'ven' => $tutti, 'sab' => $tutti, 'dom' => $tutti])]);
            $r = (int)db()->lastInsertId();
            db()->prepare('INSERT INTO ' . tbl('pren_servizi') . " (nome, descrizione, durata, pausa, prezzo, risorse, attivo, ordine, creato) VALUES ('Consulenza CRM', '', 30, 0, '', ?, 1, 1, NOW())")->execute([(string)$r]);
            $ids['servizio'] = (int)db()->lastInsertId();
            $ids['persona'] = $r;
        }
        if (cms_modulo('test')) {
            require_once $dir . '/addon/test/includes/test.php';
            test_schema();
            db()->exec('DELETE FROM ' . tbl('test_test') . " WHERE slug = 'test-crm'");
            $d = test_dati_vuoti('punteggio');
            $d['domande'] = [['k' => 'dcucina', 'testo' => 'Ti piace cucinare?', 'aiuto' => '', 'tipo' => 'sino', 'invertita' => false, 'peso' => 1, 'obbligatoria' => true, 'area' => '', 'opzioni' => [], 'condizione' => null]];
            $d['dopo'] = ['email' => true, 'consenso' => 'Acconsento a ricevere il risultato per email.', 'lista' => 0, 'iscrizione' => 'Iscriviti.', 'solo_email' => false];
            $id = test_crea('Test CRM', 'punteggio', $d);
            test_salva($id, ['slug' => 'test-crm', 'stato' => 'pubblicato']);
            $ids['test'] = $id;
        }
        $out($ids);
        break;
    case 'coda':
        require_once $crm; crm_schema();
        $righe = db()->query('SELECT * FROM ' . tbl('crm_ads_coda') . ' ORDER BY id')->fetchAll();
        foreach ($righe as &$r) { $r['dati'] = $r['corpo'] !== null ? json_decode((string)$r['corpo'], true) : null; unset($r['corpo']); }
        $out($righe);
        break;
    case 'anticipa':
        require_once $crm; crm_schema();
        $out(['righe' => db()->exec('UPDATE ' . tbl('crm_ads_coda') . " SET prossimo = DATE_SUB(NOW(), INTERVAL 1 SECOND) WHERE stato = 'in_coda'")]);
        break;
    case 'giro':
        require_once $crm;
        $out(['esito' => crm_giro()]);
        break;
    case 'svuota':
        require_once $crm; crm_schema();
        db()->exec('DELETE FROM ' . tbl('crm_ads_coda'));
        $out(['ok' => true]);
        break;
    case 'accendi': case 'spegni':
        require_once $dir . '/includes/addon.php';
        $out(addon_attiva('crm-ads-evolution', $cmd === 'accendi'));
        break;
    case 'locale':
        $f = $dir . '/includes/config.local.php';
        if (!defined('CMS_WEBHOOK_LOCALE')) {
            $t = (string)file_get_contents($f);
            file_put_contents($f, rtrim(preg_replace('/\?>\s*$/', '', $t)) . "\ndefine('CMS_WEBHOOK_LOCALE', " . var_export((string)$argv[3], true) . ");\n");
            $out(['locale' => (string)$argv[3], 'aggiunto' => true]);
        } else $out(['locale' => trim(explode(',', (string)CMS_WEBHOOK_LOCALE)[0]), 'aggiunto' => false]);
        break;
    case 'evento':
        $j = (string)($argv[3] ?? '{}');
        if (str_starts_with($j, '@')) $j = (string)file_get_contents(substr($j, 1)); // dati grandi: da un file (una riga di comando ha un limite)
        moduli_inviato((array)json_decode($j, true));
        $out(['ok' => true]);
        break;
    case 'azzera':
        require_once $crm; crm_schema();
        db()->exec('DELETE FROM ' . tbl('crm_ads_coda'));
        db()->prepare('DELETE FROM ' . tbl('settings') . ' WHERE setting_key = ?')->execute(['crm_ads']);
        $out(['ok' => true]);
        break;
    case 'cfg':
        require_once $crm;
        $c = crm_cfg();
        $grezzo = (string)get_setting('crm_ads', '');
        $out(['url' => $c['url'], 'attivo' => $c['attivo'], 'segreto_salvato' => $c['segreto'] !== '', 'segreto_si_decifra' => $c['segreto'] !== '' && crm_decifra($c['segreto']) !== '', 'grezzo' => $grezzo]);
        break;
    case 'sql':
        $st = db()->query(str_replace('{p}', DB_PREFIX, (string)($argv[3] ?? '')));
        $out($st->columnCount() ? $st->fetchAll() : ['righe' => $st->rowCount()]);
        break;
    default:
        fwrite(STDERR, "comando sconosciuto\n");
        exit(2);
}
