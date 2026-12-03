<?php
/**
 * 2.54.0: i due passi dell'accesso (nome e password, poi il codice del secondo fattore), con il blocco della forza bruta e gli
 * IP consentiti di includes/sicurezza.php. Erano in admin/includes/auth.php: stanno qui perché li usa anche l'area dei
 * commerciali fuori dal pannello (addon CRM, /crm/accedi/), con la sua sessione. Stesse funzioni, stesse regole, stesso
 * registro degli accessi. Chi le chiama ha già aperto la sessione giusta e caricato includes/sicurezza.php.
 * Un file nuovo e le funzioni dentro un if: dopo un aggiornamento, un auth.php vecchio rimasto in memoria (opcache) che le
 * definisce ancora non si scontra con questo file.
 */
if (!function_exists('login_esteso')) {

/**
 * Primo passo del login: nome (o email) e password. Ritorna lo stato:
 *   'ok'        entrato (sessione completa)
 *   '2fa'       password giusta, manca il codice del secondo fattore (login_2fa)
 *   'bloccato'  troppi tentativi: in $secondi quanto manca
 *   'no'        credenziali sbagliate
 */
function login_esteso(string $username, string $password, int &$secondi = 0): string {
    sicurezza_schema();
    // Il blocco per IP ferma tutto. Quello per nome utente (20 sbagliati in 15 minuti) lascia entrare, con la password
    // giusta, chi arriva da un IP "di casa" (sicurezza_ip_fidato): un anonimo non chiude fuori il proprietario.
    $blocchi = sicurezza_login_blocchi($username);
    $secondi = $blocchi['ip'];
    if ($secondi > 0) { sicurezza_log('login_bloccato', $username); return 'bloccato'; }
    if (!sicurezza_spento() && sicurezza_cfg()['ip_attivo'] && !sicurezza_ip_consentito(sicurezza_ip(), (string)sicurezza_cfg()['ip_elenco'])) {
        sicurezza_log('ip_rifiutato', $username);
        return 'no';
    }
    $stmt = db()->prepare('SELECT * FROM ' . tbl('users') . ' WHERE username = :u1 OR email = :u2');
    $stmt->execute([':u1' => $username, ':u2' => $username]);
    $user = $stmt->fetch();
    if (!$user || !sicurezza_password_verifica($user, $password)) {
        // Stesso tempo di risposta con utente inesistente o password sbagliata.
        if (!$user) password_verify($password, sicurezza_hash_finto()); // stesso algoritmo e costo degli account veri
        sicurezza_login_fallito($username);
        if ($blocchi['utente'] > 0) { $secondi = $blocchi['utente']; return 'bloccato'; }
        return 'no';
    }
    if ($blocchi['utente'] > 0) {
        // Password giusta durante il blocco del nome utente: passa solo da un IP di casa, e resta una riga nel registro.
        // Da un altro IP la risposta e la stessa di prima ("troppi tentativi"): la password giusta non si distingue.
        if (!sicurezza_ip_fidato((int)$user['id'])) { $secondi = $blocchi['utente']; sicurezza_log('login_bloccato', $username, (int)$user['id'], 'password giusta da un IP non di casa durante il blocco del nome utente'); return 'bloccato'; }
        sicurezza_log('login_durante_blocco', (string)$user['username'], (int)$user['id'], 'IP già usato per accessi riusciti, mai bloccato');
        $GLOBALS['sic_durante_blocco'] = true;
    }
    if (sicurezza_2fa_richiesto($user)) {
        session_regenerate_id(true);
        $_SESSION['sic_pre'] = ['id' => (int)$user['id'], 'quando' => time()];
        return '2fa';
    }
    sicurezza_login_completa($user);
    return 'ok';
}

}

if (!function_exists('login_2fa')) {

/** Secondo passo: il codice TOTP (sei cifre) oppure un codice di recupero. */
function login_2fa(string $codice): bool {
    $pre = $_SESSION['sic_pre'] ?? null;
    if (!$pre || time() - (int)$pre['quando'] > 300) { unset($_SESSION['sic_pre']); return false; }
    $st = db()->prepare('SELECT * FROM ' . tbl('users') . ' WHERE id = ?'); $st->execute([(int)$pre['id']]);
    $user = $st->fetch();
    if (!$user) return false;
    $b = sicurezza_login_blocchi((string)$user['username']);
    if ($b['ip'] > 0) return false;
    if ($b['utente'] > 0 && !sicurezza_ip_fidato((int)$user['id'])) return false;
    if ($b['utente'] > 0) $GLOBALS['sic_durante_blocco'] = true;
    $passo = sicurezza_totp_verifica((string)$user['totp_segreto'], $codice, (int)$user['totp_ultimo']);
    if ($passo > 0) {
        db()->prepare('UPDATE ' . tbl('users') . ' SET totp_ultimo = ? WHERE id = ?')->execute([$passo, (int)$user['id']]);
    } elseif (!sicurezza_recupero_usa($user, $codice)) {
        sicurezza_log('login_2fa_fallito', (string)$user['username'], (int)$user['id']);
        sicurezza_login_fallito((string)$user['username']);
        return false;
    }
    sicurezza_login_completa($user);
    return true;
}

}
