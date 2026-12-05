<?php
/**
 * 3.1.0 (velocità rifinita): ogni variante dell'indirizzo arriva al sito con UN solo rimando.
 *
 * Prima: http://www.sito.it -> https://www.sito.it (la regola https del .htaccess, che tiene il nome com'è) -> https://sito.it
 * (sito/index.php, 2.61.0): due salti. Ora il .htaccess ha, prima della regola https, due righe scritte da plumeCMS
 * dall'indirizzo del sito (sito_url) fra i segni "plumecms-indirizzo-inizio" e "plumecms-indirizzo-fine":
 *     RewriteCond %{HTTP_HOST} ^www\.sito\.it(:\d+)?$ [NC]
 *     RewriteRule ^ https://sito.it%{REQUEST_URI} [L,R=301]
 * (con l'indirizzo del sito con www, la condizione è il nome senza www). L'altra forma del nome va subito all'indirizzo del
 * sito, con il suo schema, qualunque sia lo schema della richiesta: niente ciclo (la destinazione non soddisfa mai la
 * condizione) e niente dipendenza dal proxy (X-Forwarded-Proto vale solo per la regola https, com'era). Il nome giusto in
 * http resta alla regola https di sempre. REQUEST_URI ha già la cartella: i siti in una cartella vanno bene così.
 * Un indirizzo del sito che è un IP, localhost o senza punto: niente righe.
 *
 * I siti già installati: vel_indirizzo_aggiorna() (dal cron frequente e quando si salva l'indirizzo) scrive i segni con le
 * righe solo nel .htaccess della cartella del CMS, e solo se trova i segni o la riga "# Un solo indirizzo: https" che
 * plumeCMS ha sempre scritto; un .htaccess cambiato a mano senza quella riga non si tocca. La prima volta il file di prima va
 * in aggiornamenti/htaccess-prima-310.txt (cartella chiusa dal web). Scrittura con file temporaneo e rinomina.
 * Su Nginx vale la regola dell'esempio in install/esempi/nginx.txt; senza .htaccess il rimando lo fa sito/index.php, già
 * in un salto solo (va dritto a sito_url).
 */

const VEL_IND_INIZIO = '# plumecms-indirizzo-inizio';
const VEL_IND_FINE = '# plumecms-indirizzo-fine';
const VEL_IND_RIGA_HTTPS = '# Un solo indirizzo: https';

/** Le righe da mettere fra i segni per l'indirizzo $url ('' se non servono). */
function vel_indirizzo_righe(string $url): string {
    $p = parse_url($url);
    $host = strtolower((string)($p['host'] ?? ''));
    $schema = strtolower((string)($p['scheme'] ?? ''));
    if (!in_array($schema, ['http', 'https'], true) || $host === '' || !empty($p['port']) || !str_contains($host, '.')
        || filter_var($host, FILTER_VALIDATE_IP) || !preg_match('/^[a-z0-9.-]{3,253}$/', $host) || $host === 'localhost') return '';
    $altro = str_starts_with($host, 'www.') ? substr($host, 4) : 'www.' . $host;
    if (!str_contains($altro, '.')) return '';
    return 'RewriteCond %{HTTP_HOST} ^' . preg_quote($altro, '') . '(:\d+)?$ [NC]' . "\n"
        . 'RewriteRule ^ ' . $schema . '://' . $host . '%{REQUEST_URI} [L,R=301]';
}

/** Il testo del .htaccess con le righe giuste fra i segni (o i segni aggiunti prima della regola https). null = non si tocca. */
function vel_indirizzo_testo(string $ht, string $righe): ?string {
    $blocco = VEL_IND_INIZIO . "\n" . ($righe !== '' ? $righe . "\n" : '') . VEL_IND_FINE;
    $i = strpos($ht, VEL_IND_INIZIO); $f = strpos($ht, VEL_IND_FINE);
    if ($i !== false && $f !== false && $f > $i) {
        $nuovo = substr($ht, 0, $i) . $blocco . substr($ht, $f + strlen(VEL_IND_FINE));
        return $nuovo === $ht ? null : $nuovo;
    }
    if ($i !== false || $f !== false) return null; // un segno solo: qualcuno l'ha toccato a mano
    $r = strpos($ht, VEL_IND_RIGA_HTTPS);
    if ($r === false || ($r > 0 && $ht[$r - 1] !== "\n")) return null;
    $nota = "# 3.1.0: l'altra forma del nome (con o senza www) va all'indirizzo del sito con un solo rimando. Le righe fra i due\n"
        . "# segni le scrive plumeCMS dall'indirizzo del sito (Impostazioni > Indirizzo del sito): non cambiarle a mano.\n";
    return substr($ht, 0, $r) . $nota . $blocco . "\n\n" . substr($ht, $r);
}

/**
 * Aggiorna il .htaccess della cartella del CMS (vedi in testa). Ritorna 'scritto', 'uguale' o il motivo per cui non lo tocca.
 * $url: l'indirizzo del sito (predefinito sito_url).
 */
function vel_indirizzo_aggiorna(?string $url = null): string {
    $url ??= function_exists('cms_url_sito') ? (string)cms_url_sito() : (defined('SITO_URL') ? SITO_URL : '');
    $file = cms_radice() . '/.htaccess';
    if (!is_file($file) || is_link($file)) return 'nessun .htaccess';
    $ht = (string)@file_get_contents($file);
    if ($ht === '' || !str_contains($ht, 'RewriteEngine On')) return 'non letto';
    $nuovo = vel_indirizzo_testo($ht, vel_indirizzo_righe($url));
    if ($nuovo === null) return str_contains($ht, VEL_IND_INIZIO) || str_contains($ht, VEL_IND_RIGA_HTTPS) ? 'uguale' : 'cambiato a mano';
    if (!is_writable($file) || !is_writable(dirname($file))) return 'non scrivibile';
    $copia = cms_radice() . '/aggiornamenti/htaccess-prima-310.txt';
    if (!is_file($copia) && is_dir(dirname($copia))) @file_put_contents($copia, $ht);
    $tmp = $file . '.plume-' . bin2hex(random_bytes(4));
    $perm = @fileperms($file) & 0777 ?: 0644;
    if (@file_put_contents($tmp, $nuovo, LOCK_EX) !== strlen($nuovo)) { @unlink($tmp); return 'non scrivibile'; }
    @chmod($tmp, $perm);
    if (!@rename($tmp, $file)) { @unlink($tmp); return 'non scrivibile'; }
    return 'scritto';
}
