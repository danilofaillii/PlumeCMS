<?php
/**
 * Aiuti da riga di comando per prove/prova-hubble-console.js e per il gruppo 61 degli attacchi (2.43.0, mai nel prodotto).
 * uso: php prove/hubble-console-cli.php <cartella CMS della console> <azione> [argomenti]
 *   accendi | spegni            l'addon hubble acceso (con le sue tabelle) o spento
 *   uno "<query con {p}>"       la prima colonna della prima riga
 *   esegui "<query con {p}>"    una query che cambia i dati
 *   totp <email> [scarto]       il codice a sei cifre di adesso per quell'account (scarto in passi da 30 secondi)
 *   online                      il giro frequente su tutti i siti (hc_giro_online(true))
 *   quotidiano                  il giro quotidiano (certificati e pulizia), con i certificati di nuovo da controllare
 *   config <costante> <valore>  aggiunge (o cambia) una define nel config.local.php
 *   config-togli <costante>     toglie la define (se c'è)
 *   crea <email> <ruolo> <password>   un account attivo con il secondo fattore già attivo (per gli attacchi)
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
}
require_once "$dir/includes/config.php";
require_once "$dir/includes/db.php";
require_once "$dir/includes/cms.php";
require_once "$dir/addon/hubble/includes/controlli.php";
$q = fn(string $s) => str_replace('{p}', DB_PREFIX, $s);
switch ($azione) {
    case 'accendi': $fuori(['ok' => true, 'log' => hc_installa()]); break;
    case 'spegni': $fuori(['ok' => true]); break;
    case 'uno': $r = db()->query($q($a1))->fetch(PDO::FETCH_NUM); $fuori($r ? $r[0] : ''); break;
    case 'esegui': $fuori(db()->exec($q($a1))); break;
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
    case 'quotidiano':
        db()->exec('UPDATE ' . tbl('hc_siti') . ' SET cert_controllato = NULL');
        $fuori(hc_giro_quotidiano());
        break;
    default: $fuori(['errore' => 'azione sconosciuta']);
}
