<?php
/**
 * SOLO PER LE PROVE (mai nel prodotto, mai nello zip): licenze VERE, firmate con una chiave di prova, per i siti di prova.
 * Dalla 2.70.0 sostituisce i motori finti (prove/licenze-finte.php e prove/licenze-finte/modulo.php), che andavano in conflitto
 * con il motore vero includes/licenze.php ("Cannot redeclare licenze_ha"): le prove di limiti e white label passano dal motore vero.
 *
 *   lp_chiave($dir)   crea (una volta per sito) una coppia di prova in una cartella temporanea fuori dal sito e mette la pubblica in
 *                     <sito>/includes/licenze-pubblica.txt, aggiornando la sua impronta in includes/impronte.json.
 *   lp_metti($dir, $blocchi, $stato, $extra)   scrive nel database del sito una licenza firmata per il suo dominio:
 *                     stato attiva (scade fra 300 giorni), tolleranza (scaduta da 3 giorni), scaduta (da 30), revocata, nessuna (toglie).
 *                     Vuole config.php e db.php già caricati.
 */

function lp_b64u(string $b): string { return rtrim(strtr(base64_encode($b), '+/', '-_'), '='); }

function lp_file_chiave(string $dir): string {
    return sys_get_temp_dir() . '/plume-licenza-prova-' . md5((string)realpath($dir)) . '.key';
}

function lp_chiave(string $dir): string {
    $f = lp_file_chiave($dir);
    $kp = is_file($f) ? base64_decode((string)file_get_contents($f), true) : false;
    if ($kp === false || strlen($kp) !== SODIUM_CRYPTO_SIGN_KEYPAIRBYTES) {
        $kp = sodium_crypto_sign_keypair();
        file_put_contents($f, base64_encode($kp));
        @chmod($f, 0600);
    }
    $pub = base64_encode(sodium_crypto_sign_publickey($kp));
    $pf = $dir . '/includes/licenze-pubblica.txt';
    $righe = array_filter(explode("\n", (string)@file_get_contents($pf)), fn($r) => str_starts_with(trim($r), '#'));
    $nuovo = implode("\n", $righe) . "\n" . $pub . "\n";
    if ((string)@file_get_contents($pf) !== $nuovo) {
        file_put_contents($pf, $nuovo);
        $ij = $dir . '/includes/impronte.json';
        $imp = json_decode((string)@file_get_contents($ij), true);
        if (is_array($imp) && isset($imp['file']['includes/licenze-pubblica.txt'])) {
            $imp['file']['includes/licenze-pubblica.txt'] = hash_file('sha256', $pf);
            file_put_contents($ij, json_encode($imp, JSON_UNESCAPED_SLASHES));
        }
        if (function_exists('opcache_reset')) @opcache_reset();
    }
    return base64_encode(sodium_crypto_sign_secretkey($kp));
}

function lp_metti(string $dir, array $blocchi, string $stato = 'attiva', int $extra = 0): array {
    require_once $dir . '/includes/licenze.php';
    if ($stato === 'nessuna' || $stato === 'via') {
        save_setting('licenza_firmata', '');
        return licenze_stato(true);
    }
    $segreta = base64_decode(lp_chiave($dir), true);
    $scade = ['tolleranza' => '-3 days', 'scaduta' => '-30 days'][$stato] ?? '+300 days';
    $d = ['v' => 1, 'id' => 'PROVA-' . strtoupper(bin2hex(random_bytes(4))), 'dominio' => licenze_dominio_sito(),
        'blocchi' => $stato === 'revocata' ? [] : array_values($blocchi), 'commerciali_extra' => $extra,
        'emessa' => date('Y-m-d H:i:s'), 'scade' => date('Y-m-d', strtotime($scade)), 'tolleranza_giorni' => 14];
    if ($stato === 'revocata') $d['stato'] = 'revocata';
    $j = json_encode($d, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $testo = 'PLUMELIC1.' . lp_b64u($j) . '.' . lp_b64u(sodium_crypto_sign_detached($j, $segreta));
    save_setting('licenza_firmata', $testo);
    save_setting('licenza_emessa_max', $d['emessa']);
    return licenze_stato(true);
}
