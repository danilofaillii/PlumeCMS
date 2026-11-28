<?php
/**
 * plumeCMS, il ponte del motore degli aggiornamenti (dalla 2.41.1).
 *
 * Arriva con il pacchetto di aggiornamento in new/moduli/plume-motore/, insieme a motore.txt (la copia del motore nuovo,
 * includes/aggiornamenti.php). Serve ai siti con un motore fino alla 2.40.3 su un hosting che rifiuta il secondo file PHP
 * scritto di fila: il motore vecchio, prima di scrivere un file che c'è già, ne fa la copia nello snapshot, e quella copia
 * conta già come primo file. Questi due file invece sono nuovi: niente copia, il motore vecchio li scrive e finisce.
 *
 * Alla prima pagina aperta dopo qualche secondo, questo modulo mette motore.txt al posto di includes/aggiornamenti.php
 * (file temporaneo e rinomina, un tentativo ogni 20 secondi finché non riesce). Il motore nuovo trova il pacchetto in due
 * tempi e scrive il resto della versione da solo. Quando il motore è a posto il modulo si cancella.
 */
if (!function_exists('plume_motore_ponte')) {
function plume_motore_ponte(): void {
    $cartella = __DIR__;
    $copia = $cartella . '/motore.txt';
    $motore = dirname(__DIR__, 2) . '/includes/aggiornamenti.php';
    if (!is_file($copia)) return;
    $impronta = (string)@hash_file('sha256', $copia);
    if ($impronta !== '' && is_file($motore) && hash_equals($impronta, (string)@hash_file('sha256', $motore))) {
        plume_motore_ponte_togli($cartella);
        return;
    }
    // Non subito dopo il pacchetto: l'hosting può rifiutare un file PHP scritto pochi secondi dopo un altro.
    if (time() - (int)@filemtime($copia) < 8) return;
    $segno = $cartella . '/ultimo-tentativo.txt';
    if (is_file($segno) && time() - (int)@filemtime($segno) < 20) return;
    @file_put_contents($segno, date('c'));
    $dati = (string)@file_get_contents($copia);
    if ($dati === '' || !str_starts_with($dati, '<?php') || !hash_equals($impronta, hash('sha256', $dati))) return;
    $temporaneo = dirname($motore) . '/.aggiornamenti.php.plume-' . bin2hex(random_bytes(4));
    $fatto = false;
    if (@file_put_contents($temporaneo, $dati) === strlen($dati)) {
        @chmod($temporaneo, 0644);
        $fatto = @rename($temporaneo, $motore);
    }
    if (is_file($temporaneo)) @unlink($temporaneo);
    if (!$fatto) $fatto = @file_put_contents($motore, $dati) === strlen($dati);
    if ($fatto) {
        if (function_exists('opcache_invalidate')) @opcache_invalidate($motore, true);
        error_log('plumeCMS: motore degli aggiornamenti nuovo al suo posto (ponte)');
    } else {
        error_log('plumeCMS: il ponte non ha potuto scrivere includes/aggiornamenti.php, riprovo fra 20 secondi');
    }
}

function plume_motore_ponte_togli(string $cartella): void {
    foreach (['motore.txt', 'ultimo-tentativo.txt', 'modulo.php'] as $f) if (is_file($cartella . '/' . $f)) @unlink($cartella . '/' . $f);
    @rmdir($cartella);
}
}

try {
    plume_motore_ponte();
} catch (Throwable $e) {
    error_log('plumeCMS ponte: ' . $e->getMessage());
}

return [
    'etichetta' => 'Ponte degli aggiornamenti',
    'descrizione' => 'Mette al suo posto il motore nuovo degli aggiornamenti e poi si cancella da solo.',
    'versione' => '1',
];
