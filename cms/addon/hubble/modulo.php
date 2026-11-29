<?php
/**
 * Addon "Hubble, la console" (2.43.0): la console per i tecnici che seguono più siti plumeCMS, pensata per hubble.plumecms.it
 * (un plumeCMS con questo addon acceso). Account dei tecnici e dei clienti separati dal pannello, con il secondo fattore
 * obbligatorio; codici di collegamento; rapporti, comandi "aggiorna" e "rapporto", scollega (docs-sviluppo/hubble-protocollo.md);
 * controllo online ogni 5 minuti e del certificato ogni giorno; email al tecnico per evento. Manuale tecnico, capitolo 59.
 * Il manifesto non fa query.
 */
$inc = __DIR__ . '/includes/';
return [
    'etichetta' => 'Hubble, la console',
    'versione' => '1.0.0',
    'descrizione' => 'Trasforma questo sito nella console Hubble: i tecnici si registrano, collegano fino a 3 siti plumeCMS gratis (anche su hosting diversi) e vedono aggiornamenti, sicurezza, statistiche e motori di ricerca, con il controllo online e del certificato. Serve solo sul sito che fa da console.',
    'installa' => function () use ($inc) { require_once $inc . 'console.php'; return hc_installa(); },
    'pannello' => ['console' => $inc . 'admin-console.php'],
    'menu' => [[
        'nome' => 'Hubble', 'url' => 'addon-pagina.php?a=hubble&p=console', 'icona' => 'grafico-barre', 'admin' => true, 'dopo' => 'Utenti',
        'attivo' => ['addon-pagina.php?a=hubble&p=console'],
    ]],
    'eventi' => [
        // 2.43.0: api/hubble.php del nucleo gestisce "comando" (lato sito) e passa le altre azioni a questo evento:
        // registra, rapporto e scollega sono della console (includes/api.php risponde in JSON ed esce).
        'hubble_api' => function (string $azione) use ($inc) {
            if (!in_array($azione, ['registra', 'rapporto', 'scollega'], true)) return;
            require_once $inc . 'api.php';
            hubble_console_api($azione);
        },
        // Le pagine pubbliche della console: /hubble/... (includes/pagine.php).
        'sito_percorso' => function (string $percorso, array $q) use ($inc) {
            if ($percorso !== '/hubble' && !str_starts_with($percorso, '/hubble/')) return;
            require_once $inc . 'pagine.php';
            hc_pagina($percorso, $q);
        },
    ],
    'filtri' => [
        'dashboard_numeri' => function (array $n) use ($inc) {
            require_once $inc . 'console.php';
            try { $t = hc_totali(); $n[] = ['valore' => (string)$t['siti'], 'etichetta' => 'Siti in Hubble']; } catch (Throwable $e) {}
            return $n;
        },
    ],
    'cron_spesso' => [
        'Hubble, siti online' => function () use ($inc) { require_once $inc . 'controlli.php'; return hc_giro_online(); },
    ],
    'cron' => [
        'Hubble, certificati e pulizia' => function () use ($inc) { require_once $inc . 'controlli.php'; return hc_giro_quotidiano(); },
    ],
];
