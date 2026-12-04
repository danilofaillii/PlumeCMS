<?php
/**
 * Addon CRM (2.49.0): contatti, aziende, trattative a colonne, attività (fino alla 2.50.0 "compiti"), note e chiamate,
 * punteggio di interesse, ruolo Commerciale. Un contatto del CRM è un contatto della newsletter (stessa riga): chi entra dal
 * CRM senza consenso non riceve newsletter. Motore in includes/crm.php, agganci con la newsletter in includes/agganci.php,
 * pagine in includes/admin-*.php. Manuale tecnico, capitolo 61. Il manifesto non fa query.
 * 2.51.0 (regola di Danilo: "niente roba ridondata"): l'importazione e l'esportazione sono quelle della newsletter, con le
 * colonne del CRM (includes/importa.php); con l'addon Prenotazioni acceso il calendario è la sua Agenda (filtri agenda_voci e
 * agenda_azioni); nel passo Email delle automazioni "email personale del commerciale" e la regola "Esce se risponde".
 * 2.52.0: "Chi è sul sito adesso" (includes/sito.php: il CRM dice alle Statistiche chi è il visitatore, filtro
 * statistiche_visitatore, e legge le visite con i loro filtri) e i preventivi che il cliente accetta online
 * (includes/preventivi.php, pagina pubblica includes/preventivo-sito.php; prodotti e dati del negozio dalla Vetrina con i
 * filtri catalogo_prodotti e dati_attivita).
 * 2.54.0: l'area dei commerciali fuori dal pannello, /crm/ del sito (includes/area.php, includes/area-pagine.php): stesse funzioni
 * e stesse regole del CRM, accesso suo con gli utenti del CMS, pensata per il telefono e installabile come un'app. Con l'area
 * accesa il Commerciale che apre il pannello va all'area (filtro pannello_fuori del nucleo).
 * 2.56.0: la Guida dell'area, /crm/guida/ (includes/area-guida.php, testi in includes/guida-dati.php, schermate in assets/guida/,
 * punti in includes/guida-punti.json scritti da tools/guida-crm-schermate.js) e il pulsante "?" della testata.
 */
$crm = __DIR__ . '/includes/crm.php';
$ag = __DIR__ . '/includes/agganci.php';
$imp = __DIR__ . '/includes/importa.php';
$cal = __DIR__ . '/includes/calendario.php';
$em = __DIR__ . '/includes/email.php';
$sito = __DIR__ . '/includes/sito.php';
$prev = __DIR__ . '/includes/preventivi.php';
$pag = fn(string $p) => 'addon-pagina.php?a=crm&p=' . $p;
// "compiti" resta per i vecchi indirizzi (porta ad "attivita"); "importa" porta a Newsletter e form, Importa contatti.
$pagineComm = ['oggi', 'contatti', 'aziende', 'trattative', 'preventivi', 'attivita', 'compiti', 'calendario'];
// Con Prenotazioni acceso la voce Calendario porta all'Agenda (la lista degli addon accesi è un file: niente query).
$conAgenda = function_exists('cms_addon_attivi') && in_array('prenotazioni', cms_addon_attivi(), true) && is_file(dirname(__DIR__) . '/prenotazioni/includes/admin-agenda.php');
$urlCal = $conAgenda ? 'addon-pagina.php?a=prenotazioni&p=agenda' : $pag('calendario');
return [
    'etichetta' => 'CRM',
    'versione' => '1.6.0',
    'descrizione' => 'Contatti, aziende, trattative a colonne, attività con il promemoria del mattino, note e chiamate, punteggio di interesse e il ruolo Commerciale. Email ai contatti con le risposte nella cronologia, un calendario delle attività (con Prenotazioni acceso, la sua Agenda), chi dei contatti è sul sito adesso (con le Statistiche accese) e preventivi che il cliente accetta online. I commerciali lavorano da un\'area loro, fuori dal pannello, all\'indirizzo /crm/ del sito: pensata per il telefono, si installa come un\'app, con una guida a schede (i passi con le schermate) per ogni cosa da fare. Lavora con la newsletter: stessa base di contatti, stessa importazione ed esportazione con le colonne del CRM, le campagne fanno nascere attività e trattative, le automazioni mandano email personali del commerciale ed escono quando il contatto risponde. Chi entra dal CRM senza consenso non riceve newsletter.',
    'installa' => function () use ($crm) { require_once $crm; return crm_crea_tabelle(); },
    'pannello' => [
        'oggi' => __DIR__ . '/includes/admin-oggi.php',
        'contatti' => __DIR__ . '/includes/admin-contatti.php',
        'aziende' => __DIR__ . '/includes/admin-aziende.php',
        'trattative' => __DIR__ . '/includes/admin-trattative.php',
        'preventivi' => __DIR__ . '/includes/admin-preventivi.php',
        'attivita' => __DIR__ . '/includes/admin-attivita.php',
        'compiti' => __DIR__ . '/includes/admin-rimandi.php',
        'calendario' => __DIR__ . '/includes/admin-calendario.php',
        'importa' => __DIR__ . '/includes/admin-rimandi.php',
        'impostazioni' => __DIR__ . '/includes/admin-impostazioni.php',
        'campagna' => __DIR__ . '/includes/admin-campagna.php',
    ],
    // Il ruolo Commerciale (auth_puo() del nucleo): solo queste pagine; impostazioni e campagne restano dell'amministratore.
    'pannello_ruoli' => ['commerciale' => $pagineComm],
    'home_ruoli' => ['commerciale' => 'oggi'],
    'menu' => [[
        'nome' => 'CRM', 'url' => $pag('oggi'), 'icona' => 'utenti', 'dopo' => 'Dashboard',
        'attivo' => array_merge(array_map($pag, array_merge($pagineComm, ['impostazioni', 'campagna'])), $conAgenda ? [$urlCal] : []),
        'sotto' => [
            ['nome' => 'Oggi', 'url' => $pag('oggi'), 'attivo' => [$pag('oggi')]],
            ['nome' => 'Contatti', 'url' => $pag('contatti'), 'attivo' => [$pag('contatti')]],
            ['nome' => 'Aziende', 'url' => $pag('aziende'), 'attivo' => [$pag('aziende')]],
            ['nome' => 'Trattative', 'url' => $pag('trattative'), 'attivo' => [$pag('trattative')]],
            ['nome' => 'Preventivi', 'url' => $pag('preventivi'), 'attivo' => [$pag('preventivi')]],
            ['nome' => 'Attività', 'url' => $pag('attivita'), 'attivo' => [$pag('attivita'), $pag('compiti')]],
            ['nome' => 'Calendario', 'url' => $urlCal, 'attivo' => array_unique([$urlCal, $pag('calendario')])],
            ['nome' => 'Impostazioni del CRM', 'url' => $pag('impostazioni'), 'attivo' => [$pag('impostazioni')]],
        ],
    ]],
    'eventi' => [
        'modulo_inviato' => function (array $d) use ($ag) {
            try { require_once $ag; crm_da_form($d); } catch (Throwable $e) { error_log('CRM, form: ' . $e->getMessage()); }
        },
        // 2.50.0: il link del calendario personale (feed iCal), /crm-calendario/<id>-<codice>.ics, senza accesso: vale il codice.
        // 2.52.0: anche la pagina pubblica del preventivo, /preventivo/<codice>/ (solo con un codice di 48 esadecimali: una pagina
        // del sito che si chiama "preventivo" resta com'è).
        // 2.54.0: l'area dei commerciali, /crm/ (con l'area spenta il sito continua come se non ci fosse).
        'sito_percorso' => function (string $percorso, array $q) use ($cal) {
            if ($percorso === '/crm' || str_starts_with($percorso, '/crm/')) { require_once __DIR__ . '/includes/area.php'; crm_area_pagina($percorso); return; }
            if (str_starts_with($percorso, '/preventivo/')) { require_once __DIR__ . '/includes/preventivo-sito.php'; crm_prev_sito($percorso); return; }
            if (!str_starts_with($percorso, '/crm-calendario/')) return;
            require_once $cal;
            crm_calendario_feed($percorso);
        },
        // 2.52.0: un clic di una campagna o di un'automazione che porta nel sito (api/nl.php): il cookie per riconoscerlo, se si può.
        'newsletter_clic_sito' => function (int $iscritto) use ($sito) {
            try { require_once $sito; crm_clic_sito($iscritto); } catch (Throwable $e) { error_log('CRM, clic: ' . $e->getMessage()); }
        },
        // 2.52.0: una pagina vista da un contatto riconosciuto (le Statistiche, dopo la risposta): le pagine importanti.
        'contatto_visita_pagina' => function (int $contatto, string $pagina, string $quando = '') use ($sito) {
            try { require_once $sito; crm_visita_pagina($contatto, $pagina, $quando); } catch (Throwable $e) { error_log('CRM, visita: ' . $e->getMessage()); }
        },
        // 2.51.0: le tabelle del CRM prima della transazione dei pezzi dell'importazione della newsletter.
        'newsletter_importa_giro_prima' => function () use ($crm) { require_once $crm; crm_tabelle_ok(); },
    ],
    'filtri' => [
        // 2.52.0: chi è il visitatore (per le Statistiche), solo per chi ha il cookie del CRM; e il paragrafo dell'informativa.
        'statistiche_visitatore' => function (int $id) use ($sito) {
            if ($id > 0 || !isset($_COOKIE['plume_contatto'])) return $id; // senza il cookie niente file e niente query
            try { require_once $sito; return crm_visitatore($id); } catch (Throwable $e) { error_log('CRM, visitatore: ' . $e->getMessage()); return 0; }
        },
        'statistiche_privacy_extra' => function (array $p) use ($sito) { require_once $sito; return crm_privacy_extra($p); },
        'utenti_ruoli' => function (array $r) { $r['commerciale'] = 'Commerciale (solo il CRM)'; return $r; },
        // 2.54.0: con l'area accesa il Commerciale non apre il pannello: va all'area (admin/includes/auth.php e password-reimposta.php).
        'pannello_fuori' => function (string $u, string $ruolo = '') use ($crm) {
            if ($ruolo !== 'commerciale') return $u;
            // 2.69.0: solo con il blocco «Squadra commerciale» (includes/limiti.php del nucleo); senza, il commerciale lavora dal pannello.
            try { require_once $crm; return crm_imp()['area'] && crm_sbloccato('squadra') ? cms_sito_base() . '/crm/' : $u; } catch (Throwable $e) { error_log('CRM, area: ' . $e->getMessage()); return $u; }
        },
        'utenti_ruoli_aiuto' => function (array $a) { $a[] = 'Il commerciale vede solo il CRM, con i suoi contatti, aziende, trattative e attività. Con l\'area dei commerciali accesa (Impostazioni del CRM) lavora fuori dal pannello, all\'indirizzo /crm/ del sito.'; return $a; },
        'automazioni_inneschi' => function (array $n) use ($ag) { require_once $ag; return crm_inneschi_nomi($n); },
        'automazioni_inneschi_cosa' => function (array $c) use ($ag) { require_once $ag; return crm_inneschi_cosa($c); },
        'automazioni_inneschi_con_id' => function (array $t) { return array_merge($t, ['crm_fase', 'crm_esito', 'crm_punteggio', 'crm_visita', 'crm_preventivo']); },
        'automazioni_azioni' => function (array $a) use ($ag) { require_once $ag; return crm_azioni($a); },
        // 2.51.0: le sequenze con le automazioni che ci sono: l'email personale del commerciale e "Esce se risponde".
        'automazioni_email_personale' => function ($p) use ($em) { require_once $em; return crm_email_personale_fornitore($p); },
        'automazioni_risposte' => function (string $t) {
            return 'Quando la casella di posta collegata al CRM (si collega in CRM, Impostazioni del CRM) riceve una sua risposta, esce dall\'automazione e nasce un\'attività "Ha risposto" per il suo commerciale.';
        },
        'segmenti_campi' => function (array $c) use ($ag) { require_once $ag; return crm_segmenti_campi($c); },
        'dashboard_riquadri' => function (array $r) use ($ag) { require_once $ag; return crm_riquadro_dashboard($r); },
        'campagna_azioni' => function (array $a, int $id) use ($pag) {
            if (function_exists('is_admin') && is_admin()) $a[] = ['Crea attività nel CRM per chi ha cliccato', $pag('campagna') . '&c=' . $id];
            return $a;
        },
        // 2.51.0: l'importazione e l'esportazione della newsletter con le colonne del CRM (niente motore separato).
        'newsletter_importa_campi' => function (array $c) use ($imp) { require_once $imp; return crm_imp_campi($c); },
        'newsletter_importa_modi' => function (array $m) use ($imp) { require_once $imp; return crm_imp_modi($m); },
        'newsletter_importa_opzioni' => function (array $o) use ($imp) { require_once $imp; return crm_imp_opzioni($o); },
        'newsletter_importa_riga' => function (array $e, array $x) use ($imp) { require_once $imp; return crm_imp_riga($e, $x); },
        'newsletter_esporta_colonne' => function (array $c) use ($imp) { require_once $imp; return crm_esp_colonne($c); },
        'newsletter_esporta_valori' => function (array $v, array $ids, array $col) use ($imp) { require_once $imp; return crm_esp_valori($v, $ids, $col); },
        // 2.51.0: il calendario unico: le attività con data nell'Agenda delle Prenotazioni (che non legge le tabelle del CRM).
        'agenda_voci' => function (array $v, int $da, int $a) use ($cal) { require_once $cal; return crm_agenda_voci($v, $da, $a); },
        'agenda_azioni' => function (array $a) use ($cal) { require_once $cal; return crm_agenda_azioni($a); },
    ],
    // 2.50.0: il giro frequente: le risposte dalla casella IMAP e i promemoria degli appuntamenti.
    'cron_spesso' => [
        'CRM' => function () use ($crm) {
            require_once $crm;
            $log = [];
            foreach ([['email.php', 'crm_imap_giro'], ['calendario.php', 'crm_promemoria_appuntamenti']] as [$file, $fn]) {
                try { require_once __DIR__ . '/includes/' . $file; $r = $fn(); if ($r !== '') $log[] = $r; } catch (Throwable $e) { $log[] = 'ERRORE ' . $fn . ': ' . $e->getMessage(); }
            }
            return implode('; ', $log);
        },
    ],
    'cron' => [
        'CRM' => function () use ($crm) {
            require_once $crm;
            $n = crm_punteggio_ricalcola();
            $sc = '';
            try { require_once __DIR__ . '/includes/preventivi.php'; $sc = crm_preventivi_scadenze(); } catch (Throwable $e) { $sc = 'ERRORE preventivi: ' . $e->getMessage(); }
            return 'punteggi cambiati: ' . $n . '; ' . crm_promemoria_giro() . ($sc !== '' ? '; ' . $sc : '');
        },
    ],
];
