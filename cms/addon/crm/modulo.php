<?php
/**
 * Addon CRM (2.49.0): contatti, aziende, trattative a colonne, compiti, note e chiamate, punteggio di interesse, ruolo
 * Commerciale. Un contatto del CRM è un contatto della newsletter (stessa riga): chi entra dal CRM senza consenso non riceve
 * newsletter. Motore in includes/crm.php, agganci con la newsletter in includes/agganci.php, pagine in includes/admin-*.php.
 * Manuale tecnico, capitolo 61. Il manifesto non fa query.
 */
$crm = __DIR__ . '/includes/crm.php';
$ag = __DIR__ . '/includes/agganci.php';
$pag = fn(string $p) => 'addon-pagina.php?a=crm&p=' . $p;
$pagineComm = ['oggi', 'contatti', 'aziende', 'trattative', 'compiti', 'calendario'];
return [
    'etichetta' => 'CRM',
    'versione' => '1.1.0',
    'descrizione' => 'Contatti, aziende, trattative a colonne, compiti con il promemoria del mattino, note e chiamate, punteggio di interesse e il ruolo Commerciale. Email ai contatti con le risposte nella cronologia, calendario degli appuntamenti, importazione da CSV ed Excel. Lavora con la newsletter: le campagne fanno nascere compiti e trattative, le trattative fanno partire le automazioni. Chi entra dal CRM senza consenso non riceve newsletter.',
    'installa' => function () use ($crm) { require_once $crm; return crm_crea_tabelle(); },
    'pannello' => [
        'oggi' => __DIR__ . '/includes/admin-oggi.php',
        'contatti' => __DIR__ . '/includes/admin-contatti.php',
        'aziende' => __DIR__ . '/includes/admin-aziende.php',
        'trattative' => __DIR__ . '/includes/admin-trattative.php',
        'compiti' => __DIR__ . '/includes/admin-compiti.php',
        'calendario' => __DIR__ . '/includes/admin-calendario.php',
        'importa' => __DIR__ . '/includes/admin-importa.php',
        'impostazioni' => __DIR__ . '/includes/admin-impostazioni.php',
        'campagna' => __DIR__ . '/includes/admin-campagna.php',
    ],
    // Il ruolo Commerciale (auth_puo() del nucleo): solo queste pagine; impostazioni, campagne e importazione restano dell'amministratore.
    'pannello_ruoli' => ['commerciale' => $pagineComm],
    'home_ruoli' => ['commerciale' => 'oggi'],
    'menu' => [[
        'nome' => 'CRM', 'url' => $pag('oggi'), 'icona' => 'utenti', 'dopo' => 'Dashboard',
        'attivo' => array_map($pag, array_merge($pagineComm, ['impostazioni', 'campagna', 'importa'])),
        'sotto' => [
            ['nome' => 'Oggi', 'url' => $pag('oggi'), 'attivo' => [$pag('oggi')]],
            ['nome' => 'Contatti', 'url' => $pag('contatti'), 'attivo' => [$pag('contatti')]],
            ['nome' => 'Aziende', 'url' => $pag('aziende'), 'attivo' => [$pag('aziende')]],
            ['nome' => 'Trattative', 'url' => $pag('trattative'), 'attivo' => [$pag('trattative')]],
            ['nome' => 'Compiti', 'url' => $pag('compiti'), 'attivo' => [$pag('compiti')]],
            ['nome' => 'Calendario', 'url' => $pag('calendario'), 'attivo' => [$pag('calendario')]],
            ['nome' => 'Importa contatti', 'url' => $pag('importa'), 'attivo' => [$pag('importa')]],
            ['nome' => 'Impostazioni del CRM', 'url' => $pag('impostazioni'), 'attivo' => [$pag('impostazioni')]],
        ],
    ]],
    'eventi' => [
        'modulo_inviato' => function (array $d) use ($ag) {
            try { require_once $ag; crm_da_form($d); } catch (Throwable $e) { error_log('CRM, form: ' . $e->getMessage()); }
        },
        // 2.50.0: il link del calendario personale (feed iCal), /crm-calendario/<id>-<codice>.ics, senza accesso: vale il codice.
        'sito_percorso' => function (string $percorso, array $q) {
            if (!str_starts_with($percorso, '/crm-calendario/')) return;
            require_once __DIR__ . '/includes/calendario.php';
            crm_calendario_feed($percorso);
        },
    ],
    'filtri' => [
        'utenti_ruoli' => function (array $r) { $r['commerciale'] = 'Commerciale (solo il CRM)'; return $r; },
        'utenti_ruoli_aiuto' => function (array $a) { $a[] = 'Il commerciale vede solo il CRM, con i suoi contatti, aziende, trattative e compiti.'; return $a; },
        'automazioni_inneschi' => function (array $n) use ($ag) { require_once $ag; return crm_inneschi_nomi($n); },
        'automazioni_inneschi_cosa' => function (array $c) use ($ag) { require_once $ag; return crm_inneschi_cosa($c); },
        'automazioni_inneschi_con_id' => function (array $t) { return array_merge($t, ['crm_fase', 'crm_esito', 'crm_punteggio']); },
        'automazioni_azioni' => function (array $a) use ($ag) { require_once $ag; return crm_azioni($a); },
        'segmenti_campi' => function (array $c) use ($ag) { require_once $ag; return crm_segmenti_campi($c); },
        'dashboard_riquadri' => function (array $r) use ($ag) { require_once $ag; return crm_riquadro_dashboard($r); },
        'campagna_azioni' => function (array $a, int $id) use ($pag) {
            if (function_exists('is_admin') && is_admin()) $a[] = ['Crea compiti nel CRM per chi ha cliccato', $pag('campagna') . '&c=' . $id];
            return $a;
        },
    ],
    // 2.50.0: il giro frequente: le risposte dalla casella IMAP, i promemoria degli appuntamenti, le importazioni in corso.
    'cron_spesso' => [
        'CRM' => function () use ($crm) {
            require_once $crm;
            $log = [];
            foreach ([['email.php', 'crm_imap_giro'], ['calendario.php', 'crm_promemoria_appuntamenti'], ['importa.php', 'crm_importa_giri']] as [$file, $fn]) {
                try { require_once __DIR__ . '/includes/' . $file; $r = $fn(); if ($r !== '') $log[] = $r; } catch (Throwable $e) { $log[] = 'ERRORE ' . $fn . ': ' . $e->getMessage(); }
            }
            return implode('; ', $log);
        },
    ],
    'cron' => [
        'CRM' => function () use ($crm) {
            require_once $crm;
            $n = crm_punteggio_ricalcola();
            return 'punteggi cambiati: ' . $n . '; ' . crm_promemoria_giro();
        },
    ],
];
