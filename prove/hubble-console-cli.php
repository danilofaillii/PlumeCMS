<?php
/**
 * Aiuti da riga di comando per prove/prova-hubble-console.js e per il gruppo 61 degli attacchi (2.43.0, mai nel prodotto).
 * uso: php prove/hubble-console-cli.php <cartella CMS della console> <azione> [argomenti]
 *   accendi | spegni            l'addon hubble acceso (con le sue tabelle) o spento; accendi scrive anche CMS_HUBBLE_CONSOLE_PROVA
 *                               nel config (2.47.0: senza, un sito che non è hubble.plumecms.it non fa da console)
 *   uno "<query con {p}>"       la prima colonna della prima riga
 *   esegui "<query con {p}>"    una query che cambia i dati
 *   totp <email> [scarto]       il codice a sei cifre di adesso per quell'account (scarto in passi da 30 secondi)
 *   online                      il giro frequente su tutti i siti (hc_giro_online(true))
 *   quotidiano                  il giro quotidiano (certificati e pulizia), con i certificati di nuovo da controllare
 *   config <costante> <valore>  aggiunge (o cambia) una define nel config.local.php
 *   config-togli <costante>     toglie la define (se c'è)
 *   crea <email> <ruolo> <password>   un account attivo con il secondo fattore già attivo (per gli attacchi)
 *   semina-mese <sito_id> <AAAA-MM>   (2.44.0) un rapporto al giorno per tutto il mese e i controlli online di ogni giorno:
 *                               2.42.0 fino al 9, aggiornamento fallito il 9, 2.43.0 dal 10, 4 accessi sbagliati al giorno, 2 indirizzi
 *                               bloccati il 15, un file cambiato il 20, 3 amministratori di cui 1 senza 2FA, 288 controlli al giorno
 *                               (il 12: 12 giù), visite 30 giorni 900 + giorno; più un rapporto il primo del mese dopo (visite 1234)
 *   mensile <timestamp>         (2.44.0) il giro dei rapporti mensili come se fosse quel momento (hc_mensile_giro)
 *   scadenze                    (2.46.0) il giro delle scadenze degli ampliamenti (hc_scadenze_giro: scadute e promemoria)
 *   oggi                        (2.46.0) la data di oggi nel fuso del sito (AAAA-MM-GG)
 *   semina-riepilogo <email> [prefisso nomi]   (2.53.0) quattordici siti credibili per il riepilogo e le schermate, scritti nel database
 *                               (niente server): 2 rossi (file cambiati, noindex), 1 giù, 1 certificato fra 5 giorni, 3 gialli (secondo
 *                               fattore, sitemap, certificato fra 20 giorni), 5 verdi, 1 senza rapporto, più 2 siti collegati per ultimi;
 *                               versioni 2.51.0-2.53.0 con la 2.53.0 disponibile; 30 giorni di controlli online. Limite del tecnico a 12:
 *                               gli ultimi 2 sono oltre il limite. Stampa [{sito_id, nome, atteso}]
 *   codice-console <php>        (2.53.1) esegue codice PHP con la console caricata e stampa il risultato
 *   lanci [account]             (2.53.0) un giro della coda dell'aggiornamento in blocco (hc_lancio_giro), come il cron frequente
 * Stampa una riga JSON.
 */
[$dir, $azione, $a1, $a2] = array_pad(array_slice($argv, 1, 4), 4, '');
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$fuori = fn($v) => print(json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
if ($azione === 'config') {
    $f = "$dir/includes/config.local.php";
    $s = (string)file_get_contents($f);
    $riga = "define('$a1', " . var_export(in_array($a2, ['true', 'false'], true) ? $a2 === 'true' : $a2, true) . ");";
    $s = preg_match("~^define\('$a1',.*$~m", $s) ? preg_replace("~^define\('$a1',.*$~m", $riga, $s) : rtrim($s) . "\n" . $riga . "\n";
    file_put_contents($f, $s);
    $fuori(['ok' => true]);
    exit;
}
if ($azione === 'config-togli') {
    $f = "$dir/includes/config.local.php";
    file_put_contents($f, preg_replace("~^define\\('$a1',.*\\n?~m", '', (string)file_get_contents($f)));
    $fuori(['ok' => true]);
    exit;
}
if ($azione === 'accendi' || $azione === 'spegni') {
    $f = "$dir/moduli/addon-attivi.json";
    $l = is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
    $l = array_values(array_diff($l, ['hubble']));
    if ($azione === 'accendi') $l[] = 'hubble';
    file_put_contents($f, json_encode($l));
    // 2.47.0: la console vive solo su hubble.plumecms.it; un sito di prova fa da console solo con CMS_HUBBLE_CONSOLE_PROVA nel config
    // (altrimenti, a fine pagina, l'addon si spegne e la sua cartella si cancella: includes/cms.php, cms_hubble_console_togli).
    $cfg = "$dir/includes/config.local.php";
    if ($azione === 'accendi' && is_file($cfg) && !str_contains((string)file_get_contents($cfg), 'CMS_HUBBLE_CONSOLE_PROVA'))
        file_put_contents($cfg, rtrim((string)file_get_contents($cfg)) . "\ndefine('CMS_HUBBLE_CONSOLE_PROVA', true);\n");
}
require_once "$dir/includes/config.php";
require_once "$dir/includes/db.php";
require_once "$dir/includes/cms.php";
require_once "$dir/addon/hubble/includes/controlli.php";
if (is_file("$dir/addon/hubble/includes/mensile.php")) { require_once "$dir/addon/hubble/includes/mensile.php"; require_once "$dir/addon/hubble/includes/api.php"; }
if (is_file("$dir/addon/hubble/includes/lanci.php")) require_once "$dir/addon/hubble/includes/lanci.php";
$q = fn(string $s) => str_replace('{p}', DB_PREFIX, $s);
switch ($azione) {
    case 'accendi': $fuori(['ok' => true, 'log' => hc_installa()]); break;
    case 'spegni': $fuori(['ok' => true]); break;
    case 'uno': $r = db()->query($q($a1))->fetch(PDO::FETCH_NUM); $fuori($r ? $r[0] : ''); break;
    case 'esegui': $fuori(db()->exec($q($a1))); break;
    // 2.53.1: codice PHP con la console caricata (attacchi-hubble-2531.js), stampa il risultato
    case 'codice-console': $fuori((function () use ($a1) { return eval($a1); })()); break;
    case 'totp':
        $a = hc_account_per_email($a1);
        $fuori($a ? sicurezza_totp_codice(hc_totp_segreto($a), intdiv(time(), 30) + (int)$a2) : '');
        break;
    case 'crea':
        $id = hc_account_crea($a1, 'Prova ' . $a2, $argv[5] ?? 'Console-Hubble-Prova-2026', $a2, 'attivo');
        db()->prepare('UPDATE ' . tbl('hc_account') . ' SET totp_segreto = ?, totp_attivo = 1 WHERE id = ?')->execute([hc_cifra(sicurezza_totp_segreto()), $id]);
        $fuori($id);
        break;
    case 'online': $fuori(hc_giro_online(true)); break;
    case 'mensile': $fuori(hc_mensile_giro((int)$a1 ?: null)); break;
    case 'scadenze': $fuori(hc_scadenze_giro()); break;
    case 'oggi': $fuori(date('Y-m-d')); break;
    case 'semina-mese':
        $sito = hc_sito_per_id($a1);
        if (!$sito || !preg_match('/^\d{4}-\d{2}$/', $a2)) { $fuori(['errore' => 'sito o mese']); break; }
        $giorni = (int)date('t', strtotime($a2 . '-01'));
        $ins = db()->prepare('INSERT INTO ' . tbl('hc_rapporti') . ' (sito, ricevuto, corpo) VALUES (?, ?, ?)');
        $og = db()->prepare('REPLACE INTO ' . tbl('hc_online_giorni') . ' (sito, giorno, controlli, su) VALUES (?, ?, 288, ?)');
        $rap = function (int $g, string $quando, int $visite) use ($a2, $sito) {
            $t = strtotime($quando);
            $v = $g >= 10 ? '2.43.0' : '2.42.0';
            $ult = $g === 9 ? ['versione' => '2.43.0', 'esito' => 'fallito', 'quando' => strtotime(sprintf('%s-%02d 03:00:00', $a2, 9)), 'motivo' => 'dopo l\'installazione il sito non rispondeva bene']
                : ($g >= 10 ? ['versione' => '2.43.0', 'esito' => 'ok', 'quando' => strtotime(sprintf('%s-%02d 03:00:00', $a2, 10)), 'motivo' => ''] : ['versione' => '2.42.0', 'esito' => 'ok', 'quando' => $t - 86400 * 40, 'motivo' => '']);
            return hc_rapporto_pulisci(['quando' => $t, 'sito_url' => $sito['sito_url'], 'nome' => $sito['nome'], 'versione' => $v, 'php' => '8.4.27',
                'aggiornamenti' => ['automatici' => true, 'ora' => 3, 'ultimo' => $ult, 'disponibile' => null],
                'sicurezza' => ['accessi_falliti_24h' => 4, 'accessi_falliti_7g' => 28, 'blocchi_attivi' => $g === 15 ? 2 : 0, 'amministratori' => 3, 'amministratori_senza_2fa' => 1, 'amministratori_nuovi_7g' => 0, 'cartella_install' => false,
                    'file_cms' => ['controllati' => 512, 'cambiati' => $g === 20 ? ['includes/functions.php'] : [], 'mancanti' => [], 'in_piu' => []]],
                'statistiche' => ['visite_oggi' => 30, 'visite_7g' => 210, 'visite_30g' => $visite, 'pagine_top' => [['percorso' => '/', 'visite' => 300], ['percorso' => '/servizi/', 'visite' => 120]], 'sorgenti' => []],
                'seo' => ['pagine' => 18, 'senza_descrizione' => 3, 'titoli_doppi' => 0, 'immagini_senza_alt' => 1, 'noindex_sito' => false, 'robots_blocca_tutto' => false, 'sitemap_ok' => true, 'errori_404_top' => []]]);
        };
        db()->prepare('DELETE FROM ' . tbl('hc_rapporti') . ' WHERE sito = ? AND ricevuto >= ? AND ricevuto < DATE_ADD(?, INTERVAL 2 DAY) + INTERVAL 1 MONTH')->execute([(int)$sito['id'], $a2 . '-01', $a2 . '-01']);
        for ($g = 1; $g <= $giorni; $g++) {
            $qd = sprintf("%s-%02d 10:00:00", $a2, $g);
            $ins->execute([(int)$sito['id'], $qd, json_encode($rap($g, $qd, 900 + $g), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
            $og->execute([(int)$sito['id'], substr($qd, 0, 10), $g === 12 ? 276 : 288]);
        }
        $dopo = date('Y-m-d', strtotime($a2 . '-01 +1 month')) . ' 06:00:00';
        $ins->execute([(int)$sito['id'], $dopo, json_encode($rap(31, $dopo, 1234), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        $fuori(['ok' => true, 'giorni' => $giorni]);
        break;
    case 'lanci': $fuori(hc_lancio_giro($a1 !== '' ? (int)$a1 : null, 20, 40)); break;
    case 'semina-riepilogo':
        $t = hc_account_per_email($a1);
        if (!$t) { $fuori(['errore' => 'tecnico']); break; }
        $pre = $a2;
        $vecchi = db()->prepare('SELECT id FROM ' . tbl('hc_siti') . ' WHERE tecnico_id = ?'); $vecchi->execute([(int)$t['id']]);
        foreach ($vecchi->fetchAll(PDO::FETCH_COLUMN) as $v) hc_sito_togli((int)$v);
        db()->prepare('UPDATE ' . tbl('hc_account') . ' SET limite_siti = 12, limite_scade = NULL WHERE id = ?')->execute([(int)$t['id']]);
        // [nome, dominio, versione, variante, online (1/0), giorni del certificato (null = non letto), atteso]
        $elenco = [
            ['Studio Dentistico Bianchi', 'studiobianchi.it', '2.51.0', 'file', 1, 140, 'errore'],
            ['Ristorante Da Gino', 'ristorantedagino.it', '2.52.0', 'normale', 0, 70, 'errore'],
            ['Avvocato Marchetti', 'avvocatomarchetti.it', '2.53.0', 'normale', 1, 5, 'errore'],
            ['Scuola di Danza Aurora', 'danzaaurora.it', '2.52.0', 'noindex', 1, 61, 'errore'],
            ['Agriturismo Le Querce', 'agriturismolequerce.it', '2.52.0', '2fa', 1, 88, 'attenzione'],
            ['B&B Il Glicine', 'bbilglicine.it', '2.51.0', 'sitemap', 1, 45, 'attenzione'],
            ['Palestra Energia', 'palestraenergia.it', '2.53.0', 'normale', 1, 20, 'attenzione'],
            ['Ferramenta Colombo', 'ferramentacolombo.it', '2.53.0', 'normale', 1, 77, 'ok'],
            ['Pasticceria Dolce Vita', 'pasticceriadolcevita.it', '2.53.0', 'normale', 1, 120, 'ok'],
            ['Officina Rinaldi', 'officinarinaldi.it', '2.53.0', 'normale', 1, 64, 'ok'],
            ['Studio Commercialista Greco', 'studiogreco.it', '2.53.0', 'normale', 1, 150, 'ok'],
            ['Fioreria Margherita', 'fioreriamargherita.it', '', 'nessuno', 1, null, 'attesa'],
            ['Libreria Il Segnalibro', 'libreriailsegnalibro.it', '2.52.0', 'normale', 1, 90, 'ridotto'],
            ['Gelateria Polo Nord', 'gelateriapolonord.it', '2.51.0', 'normale', 1, 30, 'ridotto'],
        ];
        $out = [];
        $ins = db()->prepare('INSERT INTO ' . tbl('hc_siti') . ' (sito_id, tecnico_id, nome, sito_url, versione, php, installazione_id, segreto, creato, ultimo_rapporto, rapporto, online, online_codice, online_ms, online_motivo, online_controllato, giu_dal, cert_scade, cert_valido, cert_motivo, cert_controllato)
            VALUES (?, ?, ?, ?, ?, \'8.4.27\', ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, 1, \'\', ?)');
        $og = db()->prepare('REPLACE INTO ' . tbl('hc_online_giorni') . ' (sito, giorno, controlli, su) VALUES (?, ?, 288, ?)');
        foreach ($elenco as $i => [$nome, $dom, $ver, $var, $on, $cert, $atteso]) {
            $nome = ($pre !== '' ? $pre . ' ' : '') . $nome;
            $url = 'https://' . preg_replace('/\.it$/', '', $dom) . '.demo.plumecms.it'; // niente domini di terzi
            $r = null;
            if ($var !== 'nessuno') {
                $j = ['quando' => time() - 3600, 'sito_url' => $url, 'nome' => $nome, 'versione' => $ver, 'php' => '8.4.27',
                    'aggiornamenti' => ['automatici' => true, 'ora' => 3, 'ultimo' => ['versione' => $ver, 'esito' => 'ok', 'quando' => time() - 86400 * 3, 'motivo' => ''], 'disponibile' => version_compare($ver, '2.53.0', '<') ? '2.53.0' : null],
                    'sicurezza' => ['accessi_falliti_24h' => 3, 'accessi_falliti_7g' => 15, 'blocchi_attivi' => 0, 'amministratori' => 2, 'amministratori_senza_2fa' => $var === '2fa' ? 1 : 0, 'amministratori_nuovi_7g' => 0, 'cartella_install' => false,
                        'file_cms' => ['controllati' => 640, 'cambiati' => $var === 'file' ? ['includes/functions.php', 'sito/viste.php'] : [], 'mancanti' => [], 'in_piu' => []]],
                    'statistiche' => ['visite_oggi' => 40 + $i * 7, 'visite_7g' => 300 + $i * 40, 'visite_30g' => 1200 + $i * 150, 'pagine_top' => [['percorso' => '/', 'visite' => 400], ['percorso' => '/contatti/', 'visite' => 90]], 'sorgenti' => [['nome' => 'Motori di ricerca', 'visite' => 600]]],
                    'seo' => ['pagine' => 20 + $i, 'senza_descrizione' => 1, 'titoli_doppi' => 0, 'immagini_senza_alt' => 2, 'noindex_sito' => $var === 'noindex', 'robots_blocca_tutto' => false, 'sitemap_ok' => $var !== 'sitemap', 'errori_404_top' => []]];
                // Le versioni prima della 2.53.0 con l'aggiornamento automatico spento non danno un giallo in più: solo il motivo voluto.
                $r = json_encode(hc_rapporto_pulisci($j), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            $sid = bin2hex(random_bytes(16));
            $ins->execute([$sid, (int)$t['id'], $nome, $url, $ver, bin2hex(random_bytes(16)), hc_cifra(bin2hex(random_bytes(32))), date('Y-m-d H:i:s', time() - 86400 * (60 - $i)),
                $r !== null ? date('Y-m-d H:i:s', time() - 3600) : null, $r, $on, $on ? 200 : 0, $on ? 180 + $i * 13 : 0, $on ? '' : 'la connessione non riesce (tempo scaduto)',
                $on ? null : date('Y-m-d H:i:s', time() - 25 * 60), $cert === null ? null : date('Y-m-d H:i:s', time() + $cert * 86400 + 3600), $cert === null ? null : date('Y-m-d H:i:s')]);
            $id = (int)db()->lastInsertId();
            for ($g = 29; $g >= 0; $g--) {
                $su = 288;
                if ($dom === 'ristorantedagino.it' && $g === 0) $su = 250;
                if ($dom === 'ristorantedagino.it' && $g === 12) $su = 230;
                if ($dom === 'bbilglicine.it' && $g === 19) $su = 270;
                $og->execute([$id, date('Y-m-d', strtotime("-$g days")), $su]);
            }
            $out[] = ['sito_id' => $sid, 'nome' => $nome, 'atteso' => $atteso, 'versione' => $ver];
        }
        hc_siti_completi_azzera();
        $fuori($out);
        break;
    case 'quotidiano':
        db()->exec('UPDATE ' . tbl('hc_siti') . ' SET cert_controllato = NULL');
        $fuori(hc_giro_quotidiano());
        break;
    default: $fuori(['errore' => 'azione sconosciuta']);
}
