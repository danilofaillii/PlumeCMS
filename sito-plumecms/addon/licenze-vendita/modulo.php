<?php
/**
 * Addon "Vendita delle licenze" (2.68.0): solo per il sito ufficiale di plumeCMS (plumecms.it). Vende le licenze dei blocchi a
 * pagamento con SumUp, le firma con la chiave Ed25519 del sito ufficiale, le rinnova, le dà ai siti (api/licenze.php del nucleo,
 * evento licenze_api) e tiene il registro. Manuale tecnico, capitolo 68.
 * Non sta nello zip del prodotto, nell'aggiornamento né nello zip di Hubble: arriva solo con il pacchetto del sito di plumeCMS
 * (sito-plumecms/addon/licenze-vendita/, nel pacchetto come new/addon/licenze-vendita/). Fuori da plumecms.it non si accende
 * (addon_disponibili() e cms_moduli() del nucleo, cms_sito_ufficiale_qui(); CMS_SITO_UFFICIALE_PROVA per le prove).
 * 2.71.0 (1.1.0): licenze dell'account Hubble (tipo hubble), licenze di prova con le richieste, licenze omaggio.
 * Il manifesto non fa query.
 */
$inc = __DIR__ . '/includes/';
return [
    'etichetta' => 'Vendita delle licenze',
    'versione' => '1.1.0',
    'descrizione' => 'Solo per il sito ufficiale di plumeCMS: vende le licenze dei blocchi a pagamento con SumUp, le rinnova da sola, le manda ai siti e tiene il registro dei siti con licenza.',
    'installa' => function () use ($inc) { require_once $inc . 'lv.php'; return lv_installa(); },
    'pannello' => [
        'registro' => $inc . 'admin-registro.php',
        'licenza' => $inc . 'admin-licenza.php',
        'impostazioni' => $inc . 'admin-impostazioni.php',
        'pagamenti' => $inc . 'admin-pagamenti.php',
        'prova' => $inc . 'admin-dai.php',
        'omaggio' => $inc . 'admin-dai.php',
        'richieste' => $inc . 'admin-richieste.php',
    ],
    'menu' => [[
        'nome' => 'Licenze vendute', 'url' => 'addon-pagina.php?a=licenze-vendita&p=registro', 'icona' => 'chiave', 'admin' => true, 'dopo' => 'Utenti',
        'attivo' => ['addon-pagina.php?a=licenze-vendita&p=registro', 'addon-pagina.php?a=licenze-vendita&p=licenza', 'addon-pagina.php?a=licenze-vendita&p=impostazioni', 'addon-pagina.php?a=licenze-vendita&p=pagamenti', 'addon-pagina.php?a=licenze-vendita&p=prova', 'addon-pagina.php?a=licenze-vendita&p=omaggio', 'addon-pagina.php?a=licenze-vendita&p=richieste'],
    ]],
    'eventi' => [
        'licenze_api' => function (string $azione) use ($inc) {
            require_once $inc . 'api.php';
            lv_api($azione);
        },
        'sito_percorso' => function (string $percorso, array $q) use ($inc) {
            if ($percorso !== '/licenze' && !str_starts_with($percorso, '/licenze/')) return;
            require_once $inc . 'pagine.php';
            lv_pagina($percorso, $q);
        },
    ],
    'cron_spesso' => [
        'Licenze, rinnovi' => function () use ($inc) { require_once $inc . 'lv.php'; return lv_rinnovi_giro(); },
    ],
    'cron' => [
        'Licenze, rinnovi del giorno' => function () use ($inc) { require_once $inc . 'lv.php'; return lv_rinnovi_giro(); },
    ],
];
