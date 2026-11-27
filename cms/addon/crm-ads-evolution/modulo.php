<?php
/**
 * Addon CRM Ads Evolution (2.41.0): ogni form mandato da un visitatore, con la privacy accettata, va anche al CRM Ads Evolution
 * (contatto, campi con le loro etichette, consenso, sito di provenienza). Coda con i nuovi tentativi, registro, contatto di prova.
 * Il contratto con il CRM: docs-sviluppo/addon/crm-ads-evolution-specifiche.md. Manuale tecnico, capitolo 56. Il manifesto non fa query.
 */
$crm = __DIR__ . '/includes/crm.php';
$pag = 'addon-pagina.php?a=crm-ads-evolution&p=collegamento';
return [
    'etichetta' => 'CRM Ads Evolution',
    'versione' => '1.0.0',
    'descrizione' => 'Ogni form del sito arriva anche nel tuo CRM Ads Evolution: contatti, richieste di prenotazione, iscrizioni alla newsletter, test, eventi, prenotazioni e download. Il CRM crea il contatto o lo ritrova, e segna cosa ha compilato. Solo chi ha spuntato la privacy.',
    'installa' => function () use ($crm) { require_once $crm; return crm_installa(); },
    'pannello' => ['collegamento' => __DIR__ . '/includes/admin-collegamento.php'],
    'menu' => [[
        'nome' => 'CRM Ads Evolution', 'url' => $pag, 'admin' => true, 'gruppo' => 'Newsletter e form', 'dopo' => 'Invii dei form', 'attivo' => [$pag],
    ]],
    'eventi' => [
        // Dal nucleo (includes/moduli.php, moduli_inviato()): i dati sono già nella forma del punto 5 della specifica.
        'modulo_inviato' => function (array $d) use ($crm) {
            try { require_once $crm; crm_ricevi_evento($d); } catch (Throwable $e) { error_log('CRM Ads Evolution: ' . $e->getMessage()); }
        },
    ],
    'filtri' => [
        'dashboard_avvisi' => function (array $avvisi) use ($crm) { require_once $crm; return crm_avvisi($avvisi); },
    ],
    'cron_spesso' => [
        'CRM Ads Evolution' => function () use ($crm) { require_once $crm; return crm_giro(); },
    ],
];
