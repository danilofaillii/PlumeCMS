<?php
/**
 * Le licenze da riga di comando, solo per le prove (2.68.0). Mai nel prodotto.
 *
 *   php prove/licenze-cli.php <cms ufficiale> pubblica                 la chiave pubblica del sito ufficiale di prova (la crea se manca)
 *   php prove/licenze-cli.php <cms sito> metti-pubblica <chiave>       scrive la chiave in includes/licenze-pubblica.txt e aggiorna la sua
 *                                                                     impronta in includes/impronte.json (così il file non risulta modificato)
 *   php prove/licenze-cli.php <cms ufficiale> firma '<json>'           firma un JSON di licenza con la chiave del sito ufficiale
 *   php prove/licenze-cli.php - firma-falsa '<json>'                   firma con una chiave nuova, casuale (attacco: firma falsa)
 *   php prove/licenze-cli.php - chiave-nuova                           una coppia di prova in JSON {pubblica, segreta} (base64)
 *   php prove/licenze-cli.php - firma-con <segreta> '<json>'           firma con quella chiave segreta di prova
 *   php prove/licenze-cli.php <cms sito> salva '<testo>'               licenze_salva() come "Incolla una licenza" (esito in JSON)
 *   php prove/licenze-cli.php <cms ufficiale> rinnovi [AAAA-MM-GG]     il giro dei rinnovi come se oggi fosse quella data
 *   php prove/licenze-cli.php <cms ufficiale> listino '<json>'         scrive il listino (lv_listino)
 *   php prove/licenze-cli.php <cms ufficiale> sumup <chiave> <merchant>   collega SumUp (finto)
 *   php prove/licenze-cli.php <cms ufficiale> licenza <dominio>        la riga del registro in JSON (senza token)
 *   php prove/licenze-cli.php <cms ufficiale> scade <dominio> <AAAA-MM-GG>   cambia la scadenza della riga (per provare rinnovi e tolleranza)
 *   php prove/licenze-cli.php <cms sito> chiedi                         il controllo con il sito ufficiale (come "Controlla adesso")
 *   php prove/licenze-cli.php <cms sito> stato                          licenze_stato() in JSON
 *   php prove/licenze-cli.php <cms sito> impronte                       rifà il controllo dei file (impronte_controlla)
 * 2.71.0:
 *   php prove/licenze-cli.php <cms ufficiale> prova-scade <chiave> <AAAA-MM-GG>   cambia la fine della prova della riga (chiave = dominio,
 *                                                                     o hubble/<console>/<account>)
 *   php prove/licenze-cli.php <cms ufficiale> richieste                 le richieste di prova in JSON (le ultime 50)
 *   php prove/licenze-cli.php <cms ufficiale> prove                     le prove date (lv_prove) in JSON
 *   php prove/licenze-cli.php <cms sito> leggi-hubble '<testo>' <account> <console>   licenze_leggi_hubble() in JSON (come la console)
 *   php prove/licenze-cli.php <cms sito> valuta-hubble '<testo>' <account> <console> <AAAA-MM-GG>   lo stato in quella data
 *   php prove/licenze-cli.php <cms sito> valuta-sito '<testo>' <AAAA-MM-GG>   licenze_valuta() di una licenza del sito in quella data
 *   php prove/licenze-cli.php <cms sito> hubble-licenza                 la parte "licenza" del rapporto a Hubble (hubble_licenza)
 */
[$dir, $az] = array_pad(array_slice($argv, 1, 2), 2, '');
$a3 = (string)($argv[3] ?? '');
$a4 = (string)($argv[4] ?? '');
function esci(string $m, int $c = 1): never { fwrite(STDERR, $m . "\n"); exit($c); }
function b64u(string $b): string { return rtrim(strtr(base64_encode($b), '+/', '-_'), '='); }

if ($az === 'firma-falsa') {
    $kp = sodium_crypto_sign_keypair();
    $j = json_encode(json_decode($a3, true), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    echo 'PLUMELIC1.' . b64u($j) . '.' . b64u(sodium_crypto_sign_detached($j, sodium_crypto_sign_secretkey($kp))), "\n";
    exit;
}
if ($az === 'chiave-nuova') {
    $kp = sodium_crypto_sign_keypair();
    echo json_encode(['pubblica' => base64_encode(sodium_crypto_sign_publickey($kp)), 'segreta' => base64_encode(sodium_crypto_sign_secretkey($kp))]), "\n";
    exit;
}
if ($az === 'firma-con') {
    $s = base64_decode($a3, true);
    if ($s === false || strlen($s) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) esci('chiave segreta non valida');
    $j = json_encode(json_decode($a4, true), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    echo 'PLUMELIC1.' . b64u($j) . '.' . b64u(sodium_crypto_sign_detached($j, $s)), "\n";
    exit;
}
if ($dir === '' || !is_dir($dir)) esci('uso: licenze-cli.php <cartella CMS> <azione> ...', 2);
if ($az === 'metti-pubblica') {
    if (!preg_match('~^[A-Za-z0-9+/]{43}=$~', $a3)) esci('chiave non valida');
    $f = $dir . '/includes/licenze-pubblica.txt';
    $righe = array_filter(explode("\n", (string)@file_get_contents($f)), fn($r) => str_starts_with(trim($r), '#'));
    file_put_contents($f, implode("\n", $righe) . "\n" . $a3 . "\n");
    $ij = $dir . '/includes/impronte.json';
    $imp = json_decode((string)@file_get_contents($ij), true);
    if (is_array($imp) && isset($imp['file']['includes/licenze-pubblica.txt'])) {
        $imp['file']['includes/licenze-pubblica.txt'] = hash_file('sha256', $f);
        file_put_contents($ij, json_encode($imp, JSON_UNESCAPED_SLASHES));
    }
    if (function_exists('opcache_reset')) @opcache_reset();
    echo "ok\n";
    exit;
}
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
$lv = $dir . '/addon/licenze-vendita/includes/lv.php';
switch ($az) {
    case 'pubblica':
        require_once $lv;
        lv_schema();
        $k = lv_chiavi();
        if (!$k) esci('niente chiave (sodium?)');
        echo $k['pubblica'], "\n";
        break;
    case 'firma':
        require_once $lv;
        $d = json_decode($a3, true);
        if (!is_array($d)) esci('JSON non valido');
        echo lv_firma($d), "\n";
        break;
    case 'rinnovi':
        require_once $lv;
        echo lv_rinnovi_giro($a3 !== '' ? $a3 : null), "\n";
        break;
    case 'listino':
        save_setting('lv_listino', $a3);
        echo "ok\n";
        break;
    case 'sumup':
        require_once $lv;
        save_setting('lv_sumup', json_encode(['chiave' => lv_cifra($a3), 'merchant' => $a4]));
        echo "ok\n";
        break;
    case 'licenza':
        require_once $lv;
        $l = lv_licenza_dominio($a3);
        if ($l) { unset($l['sumup_token']); $l['stato_registro'] = lv_stato($l)[0]; }
        echo json_encode($l, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'scade':
        require_once $lv;
        lv_schema();
        db()->prepare('UPDATE ' . tbl('lv_licenze') . ' SET scade = ? WHERE dominio = ?')->execute([$a4, $a3]);
        echo "ok\n";
        break;
    case 'chiedi':
        require_once $dir . '/includes/licenze.php';
        echo licenze_chiedi('prova'), "\n";
        break;
    case 'salva':
        require_once $dir . '/includes/licenze.php';
        try { echo json_encode(['ok' => true, 'testo' => licenze_salva($a3, 'prova')], JSON_UNESCAPED_UNICODE), "\n"; }
        catch (RuntimeException $e) { echo json_encode(['ok' => false, 'testo' => $e->getMessage()], JSON_UNESCAPED_UNICODE), "\n"; }
        break;
    case 'stato':
        require_once $dir . '/includes/licenze.php';
        echo json_encode(licenze_stato(true), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'prova-scade':
        require_once $lv;
        lv_schema();
        db()->prepare('UPDATE ' . tbl('lv_licenze') . ' SET prova_scade = ?, prova_avvisata = NULL WHERE dominio = ?')->execute([$a4, $a3]);
        // una riga di sola prova scade con la prova (come la scrive lv_prova_dai)
        db()->prepare('UPDATE ' . tbl('lv_licenze') . " SET scade = ? WHERE dominio = ? AND blocchi = ''")->execute([$a4, $a3]);
        echo "ok\n";
        break;
    case 'richieste':
        require_once $lv;
        lv_schema();
        echo json_encode(db()->query('SELECT * FROM ' . tbl('lv_richieste') . ' ORDER BY id DESC LIMIT 50')->fetchAll(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'prove':
        require_once $lv;
        lv_schema();
        echo json_encode(db()->query('SELECT * FROM ' . tbl('lv_prove') . ' ORDER BY id')->fetchAll(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'leggi-hubble':
    case 'valuta-hubble':
        require_once $dir . '/includes/licenze.php';
        $x = licenze_leggi_hubble($a3, $a4, (string)($argv[5] ?? ''));
        if ($az === 'valuta-hubble' && $x['ok']) $x['stato'] = licenze_valuta_hubble($x['dati'], (string)($argv[6] ?? ''));
        unset($x['testo']);
        echo json_encode($x, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'valuta-sito':
        require_once $dir . '/includes/licenze.php';
        $x = licenze_leggi($a3);
        echo json_encode($x['ok'] ? licenze_valuta($x['dati'], $a4 !== '' ? $a4 : null) : ['errore' => $x['errore']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'hubble-licenza':
        require_once $dir . '/includes/hubble.php';
        echo json_encode(hubble_licenza(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
        break;
    case 'impronte':
        require_once $dir . '/includes/impronte.php';
        $r = impronte_controlla();
        echo json_encode(['cambiati' => $r['cambiati'], 'mancanti' => $r['mancanti']], JSON_UNESCAPED_SLASHES), "\n";
        break;
    default:
        esci('azione sconosciuta: ' . $az, 2);
}
