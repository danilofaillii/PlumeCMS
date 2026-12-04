<?php
/**
 * plumeCMS, il ponte del motore degli aggiornamenti (2.41.2).
 * motore.txt è il motore nuovo degli aggiornamenti, arrivato con il pacchetto. Alla prima pagina dopo il pacchetto questo
 * modulo lo sposta al posto di includes/aggiornamenti.php. Il motore nuovo installa il resto della versione e toglie il ponte.
 */
if (!function_exists('plume_ponte_motore')) {
    function plume_ponte_motore(): void
    {
        $nuovo = __DIR__ . '/motore.txt';
        if (!is_file($nuovo) || filesize($nuovo) < 1000 || time() - filemtime($nuovo) < 8) {
            return;
        }
        $motore = dirname(__DIR__, 2) . '/includes/aggiornamenti.php';
        if (@rename($nuovo, $motore) && function_exists('opcache_invalidate')) {
            @opcache_invalidate($motore, true);
        }
    }
}
plume_ponte_motore();

return ['etichetta' => 'Ponte degli aggiornamenti', 'versione' => '2'];
