<?php
/**
 * SOLO PER LE PROVE (mai nel prodotto, mai nello zip): una copia minima del motore delle licenze (cms/includes/licenze.php, 2.68.0)
 * con le stesse quattro funzioni del contratto, per provare i blocchi sbloccati e la licenza scaduta della 2.69.0.
 *
 * Si carica aggiungendo in fondo al config.local.php del sito di prova:
 *   define('LICENZE_FINTE_FILE', '/percorso/licenze.json');
 *   require_once '/percorso/del/repository/prove/licenze-finte.php';
 * Il file JSON: {"blocchi":["pubblico","automazioni","squadra","vendite"] o ["tutto"], "stato":"attiva|tolleranza|scaduta|nessuna",
 * "commerciali_extra":0}. File assente o illeggibile: piano gratuito (come senza motore). Si legge a ogni richiesta, quindi la prova
 * cambia lo stato riscrivendo il file. Con "stato" scaduta o nessuna nessun blocco vale.
 */
if (function_exists('licenze_ha')) return;

function licenze_finte_dati(): array {
    $f = defined('LICENZE_FINTE_FILE') ? LICENZE_FINTE_FILE : '';
    if ($f === '' || !is_file($f)) return ['blocchi' => [], 'stato' => 'nessuna', 'commerciali_extra' => 0];
    $d = json_decode((string)@file_get_contents($f), true);
    if (!is_array($d)) return ['blocchi' => [], 'stato' => 'nessuna', 'commerciali_extra' => 0];
    return [
        'blocchi' => array_values(array_filter((array)($d['blocchi'] ?? []), 'is_string')),
        'stato' => (string)($d['stato'] ?? 'attiva'),
        'commerciali_extra' => max(0, (int)($d['commerciali_extra'] ?? 0)),
    ];
}

function licenze_blocchi(): array {
    $d = licenze_finte_dati();
    if (!in_array($d['stato'], ['attiva', 'tolleranza'], true)) return [];
    $b = $d['blocchi'];
    if (in_array('tutto', $b, true)) $b = array_merge($b, ['pubblico', 'automazioni', 'squadra', 'vendite']);
    return array_values(array_unique($b));
}

function licenze_ha(string $blocco): bool {
    return in_array($blocco, licenze_blocchi(), true);
}

function licenze_stato(): array {
    $d = licenze_finte_dati();
    return ['stato' => $d['stato'], 'scade' => $d['stato'] === 'scaduta' ? date('Y-m-d', time() - 30 * 86400) : date('Y-m-d', time() + 300 * 86400),
        'tolleranza_fino' => '', 'blocchi' => licenze_blocchi(), 'dominio' => 'prova', 'commerciali_max' => licenze_limite('commerciali')];
}

function licenze_limite(string $cosa): ?int {
    if ($cosa === 'contatti') return licenze_ha('pubblico') ? null : 1000;
    if ($cosa === 'automazioni') return licenze_ha('automazioni') ? null : 1;
    if ($cosa === 'commerciali') return licenze_ha('squadra') ? 5 + licenze_finte_dati()['commerciali_extra'] : 1;
    return null;
}
