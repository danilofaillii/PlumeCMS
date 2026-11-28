<?php
/**
 * plumeCMS, il tema "Aggiorna plumeCMS" (28 novembre 2026). Non è un tema da usare: è la strada per aggiornare dal solo pannello i
 * siti dove il motore degli aggiornamenti installato non riesce più a scrivere (l'antivirus dell'hosting lo blocca).
 * Si carica da Editor > Temi (con la finestra di un'ora aperta in Sicurezza) e si apre con ?preview=1&tema=aggiorna-plumecms
 * da amministratore. pacchetto.txt è lo zip di aggiornamento della versione: da qui si prende il motore nuovo, lo si mette al
 * posto di includes/aggiornamenti.php e con il motore nuovo si applica il pacchetto. Alla fine il tema si toglie da solo.
 */
if (!function_exists('plume_tema_aggiorna')) {
    function plume_tema_aggiorna_pagina(bool $ok, array $righe): void
    {
        while (ob_get_level() > 0) @ob_end_clean();
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
        echo '<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Aggiorna plumeCMS</title>'
            . '<style>body{font:15px/1.5 system-ui,sans-serif;max-width:900px;margin:24px auto;padding:0 16px;color:#1d2433}pre{background:#10151f;color:#e6eaf2;padding:14px;border-radius:8px;white-space:pre-wrap;font-size:13px}'
            . '.esito{font-size:20px;font-weight:700;color:' . ($ok ? '#0a7d32' : '#b3261e') . '}</style></head><body><h1>Aggiorna plumeCMS</h1>'
            . '<p class="esito">' . ($ok ? 'Aggiornamento riuscito. Puoi chiudere questa pagina e tornare al pannello.' : 'Aggiornamento non riuscito: copia il testo qui sotto e mandalo a chi ti segue il sito.') . '</p>'
            . '<pre>' . $e(implode("\n", $righe)) . '</pre></body></html>';
    }

    function plume_tema_aggiorna_togli(): void
    {
        foreach ([0, 2, 4] as $pausa) {
            if ($pausa) { sleep($pausa); clearstatcache(); }
            foreach (['funzioni.php', 'pacchetto.txt', 'tema.json'] as $f) if (is_file(__DIR__ . '/' . $f)) @unlink(__DIR__ . '/' . $f);
            if (@rmdir(__DIR__) || !is_dir(__DIR__)) return;
        }
    }

    function plume_tema_aggiorna(): void
    {
        @set_time_limit(900);
        @ignore_user_abort(true);
        $radice = dirname(__DIR__, 2);
        $righe = [];
        $ok = false;
        try {
            $pacchetto = __DIR__ . '/pacchetto.txt';
            $z = new ZipArchive();
            if (!is_file($pacchetto) || $z->open($pacchetto) !== true) throw new RuntimeException('Il pacchetto dentro il tema non si apre.');
            $man = json_decode((string)$z->getFromName('manifest.json'), true);
            if (!is_array($man) || !preg_match('/^plumecms\s+(\d+\.\d+\.\d+)$/i', (string)($man['nome'] ?? ''), $m)) { $z->close(); throw new RuntimeException('Il pacchetto dentro il tema non è un aggiornamento di plumeCMS.'); }
            $versione = $m[1];
            $motore = false;
            foreach (array_merge((array)($man['file'] ?? []), (array)($man['file_dopo_motore'] ?? [])) as $f) {
                if (($f['a'] ?? '') === 'new/includes/aggiornamenti.php') { $motore = $z->getFromName((string)$f['da']); break; }
            }
            $z->close();
            if (!is_string($motore) || !str_starts_with($motore, '<?php')) throw new RuntimeException('Nel pacchetto non trovo il motore degli aggiornamenti.');
            $installata = is_file($radice . '/VERSIONE') ? trim((string)file_get_contents($radice . '/VERSIONE')) : '?';
            $righe[] = 'Versione installata: ' . $installata . '. Versione nel tema: ' . $versione . '.';
            if (version_compare($installata, $versione, '>=')) {
                $righe[] = 'Il sito è già alla ' . $installata . ': niente da fare.';
                $ok = true;
                plume_tema_aggiorna_togli();
                plume_tema_aggiorna_pagina($ok, $righe);
                return;
            }
            // Il motore nuovo: nome provvisorio e rinomina, con qualche tentativo.
            $dest = $radice . '/includes/aggiornamenti.php';
            if (!is_file($dest) || !hash_equals(hash('sha256', $motore), (string)hash_file('sha256', $dest))) {
                $scritto = false;
                foreach ([0, 1, 2, 3, 5, 8] as $pausa) {
                    if ($pausa) { sleep($pausa); clearstatcache(); }
                    $tmp = $radice . '/includes/.aggiornamenti.php.plume-' . bin2hex(random_bytes(4));
                    if (@file_put_contents($tmp, $motore) === strlen($motore)) { @chmod($tmp, 0644); $scritto = @rename($tmp, $dest); }
                    if (is_file($tmp)) @unlink($tmp);
                    if (!$scritto) $scritto = @file_put_contents($dest, $motore) === strlen($motore);
                    if ($scritto) break;
                }
                clearstatcache();
                if (!$scritto || !hash_equals(hash('sha256', $motore), (string)hash_file('sha256', $dest))) {
                    $err = error_get_last();
                    throw new RuntimeException('Non riesco a scrivere includes/aggiornamenti.php' . ($err ? ': ' . $err['message'] : '') . '.');
                }
                $righe[] = 'Motore nuovo degli aggiornamenti scritto.';
            }
            if (function_exists('opcache_invalidate')) @opcache_invalidate($dest, true);
            if (function_exists('agg_applica')) {
                $righe[] = 'Il motore vecchio era già caricato in questa pagina: ricaricala (tasto Aggiorna del browser) per finire.';
                plume_tema_aggiorna_pagina(false, $righe);
                return;
            }
            require $dest;
            // Il pacchetto nella lista degli Aggiornamenti e applicato dal motore nuovo.
            $copia = sys_get_temp_dir() . '/plume-agg-' . bin2hex(random_bytes(4)) . '.zip';
            if (!@copy($pacchetto, $copia)) $copia = $pacchetto;
            $id = agg_registra_pacchetto($copia, 'plumecms-' . $versione . '-aggiornamento.zip');
            $righe[] = 'Pacchetto ' . $versione . ' caricato in Impostazioni > Aggiornamenti. Lo applico: qualche minuto, non chiudere la pagina.';
            $res = agg_applica($id);
            foreach ((array)($res['log'] ?? []) as $l) $righe[] = '  ' . $l;
            clearstatcache();
            $dopo = is_file($radice . '/VERSIONE') ? trim((string)file_get_contents($radice . '/VERSIONE')) : '?';
            $righe[] = ($res['ok'] ? 'FATTO: ' : 'NON RIUSCITO: ') . ($res['riassunto'] ?? '') . '. Versione ora: ' . $dopo . '.';
            $ok = !empty($res['ok']) && $dopo === $versione;
            if ($ok) plume_tema_aggiorna_togli();
        } catch (Throwable $e) {
            $righe[] = 'ERRORE: ' . $e->getMessage();
        }
        plume_tema_aggiorna_pagina($ok, $righe);
    }
}

if (($_GET['tema'] ?? '') === 'aggiorna-plumecms' && function_exists('is_admin_preview') && is_admin_preview()) {
    plume_tema_aggiorna();
    exit;
}
return [];
