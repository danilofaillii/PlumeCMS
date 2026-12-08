<?php
/**
 * Addon "Hubble, la console" (2.43.0): la console per i tecnici che seguono più siti plumeCMS, pensata per hubble.plumecms.it
 * (un plumeCMS con questo addon acceso). Account dei tecnici e dei clienti separati dal pannello, con il secondo fattore
 * obbligatorio; codici di collegamento; rapporti, comandi "aggiorna" e "rapporto", scollega (docs-sviluppo/hubble-protocollo.md);
 * controllo online ogni 5 minuti e del certificato ogni giorno; email al tecnico per evento. Manuale tecnico, capitolo 59.
 * 2.44.0: la home del sito apre la console (interruttore nel pannello), azzerare il secondo fattore, il marchio del tecnico e il
 * rapporto mensile per il cliente (includes/mensile.php).
 * 2.45.0: la presentazione in /hubble/, la versione nella barra, "Chiedi più siti" con i siti consentiti nel pannello, e il dettaglio
 * di ogni semaforo rosso o giallo (hc_problemi() in includes/console.php).
 * 2.46.0: la scadenza dell'ampliamento dei siti (data nel pannello, striscia nel portale, rinnovo, promemoria) e i siti oltre il limite
 * con solo nome e indirizzo (hc_sito_ridotto() in includes/console.php).
 * 2.53.0: il Riepilogo con i grafici come prima pagina dopo l'accesso, la sezione Siti con i filtri e l'aggiornamento in blocco
 * (includes/lanci.php, includes/riepilogo.php).
 * 2.59.0: lo spazio dei siti e la pulizia sicura a distanza ("Pulisci", anche in blocco).
 * 2.60.0: la copia del sito a distanza (anche in blocco e settimanale), il sito lento, la scadenza del dominio, le email non partite,
 * gli accessi al pannello da un indirizzo nuovo e lo spazio nel tempo (includes/salute.php).
 * 2.62.0: l'organizzazione: note e promemoria per sito, etichette con il filtro e "Seleziona tutto il gruppo", la finestra di
 * manutenzione per sito con il fuso del tecnico (includes/organizza.php, includes/organizza-pagine.php).
 * 2.67.0: il tema del tecnico (/hubble/tema/, includes/tema.php): i temi di plumeCMS con il contrasto corretto da solo, anche per i
 * suoi clienti.
 * 3.4.0: i due modi della console, Insieme (tutti i siti con i sei controlli e i pallini) e Sito (elenco a sinistra, scheda a destra
 * con la striscia dei semafori, "Cosa fare", le azioni e la cronologia), i tasti e la barra dei comandi Ctrl+K (includes/insieme.php).
 * Il manifesto non fa query.
 */
$inc = __DIR__ . '/includes/';
return [
    'etichetta' => 'Hubble, la console',
    'versione' => '2.0.0',
    'descrizione' => 'Trasforma questo sito nella console Hubble: i tecnici si registrano, collegano fino a 3 siti plumeCMS gratis (anche su hosting diversi, di più con la licenza di Hubble) e vedono aggiornamenti, sicurezza, statistiche e motori di ricerca, con il controllo online e del certificato. Serve solo sul sito che fa da console.',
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
        // 2.44.0: la home del sito (/ senza parametri) apre la console, se l'interruttore del pannello è acceso (di partenza sì).
        // 302 con no-store perché dipende da un'impostazione; l'anteprima da amministratore (?preview=1) e il pannello non passano di qui.
        'sito_percorso' => function (string $percorso, array $q) use ($inc) {
            if ($percorso === '/' && !$q && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
                if ((string)get_setting('hc_home_console', '1') !== '1') return;
                header('Cache-Control: no-store');
                sito_vai('/hubble/', 302);
            }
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
        // 2.53.0: la coda dell'aggiornamento in blocco va avanti anche con la pagina chiusa (includes/lanci.php).
        'Hubble, aggiornamenti in blocco' => function () use ($inc) { require_once $inc . 'lanci.php'; return hc_lancio_giro(null, 20, 40); },
        // 2.60.0: le scadenze dei domini (RDAP) e le copie settimanali, a pochi siti per giro.
        'Hubble, domini e copie' => function () use ($inc) { require_once $inc . 'controlli.php'; return hc_giro_salute(); },
        // 2.62.0: i promemoria arrivati (un'email al tecnico) e i comandi fermi per la finestra di manutenzione quando si apre.
        'Hubble, promemoria e finestre' => function () use ($inc) {
            require_once $inc . 'console.php';
            return trim(hc_promemoria_giro() . ' ' . hc_finestre_giro());
        },
    ],
    'cron' => [
        'Hubble, certificati e pulizia' => function () use ($inc) { require_once $inc . 'controlli.php'; return hc_giro_quotidiano(); },
    ],
];
