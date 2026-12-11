<?php
/** Modulo di prova della 3.9.0 (prove/prova-390-moduli.js): un modulo personalizzato finto con widget, filtro, evento e tabella. */
return [
    'etichetta' => 'Vetrina della Bottega Rossi',
    'versione' => '1.2.0',
    'autore' => 'Studio Faro',
    'descrizione' => 'Mette in fondo a ogni pagina la frase della bottega e aggiunge il widget Offerta del giorno.',
    'richiede' => ['plumecms' => '3.0.0'],
    'installa' => function () { db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('bottega_offerte') . ' (id INT AUTO_INCREMENT PRIMARY KEY, testo VARCHAR(200)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'); return true; },
    'widget' => [__DIR__ . '/includes/widget.php'],
    'filtri' => [
        'sito_piede_script' => function ($h) { return $h . '<p id="bottega-rossi-firma">Bottega Rossi, dal 1962</p>'; },
    ],
    'eventi' => [
        'modulo_inviato' => function () { },
    ],
    'cron' => ['offerte' => function () { return 'niente da fare'; }],
];
