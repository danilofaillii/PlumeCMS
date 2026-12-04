<?php
/**
 * SOLO PER LE PROVE (2.70.0): una copia minima del motore delle licenze, per provare il white label senza il motore vero della
 * 2.68.0. Non va mai nel prodotto: la prova la copia in <sito>/moduli/licenze-finte/ e la toglie alla fine. Lo stato lo dice
 * stato.json accanto a questo file: {"blocchi":["white_label"],"stato":"attiva"} (stato: attiva, tolleranza, scaduta, nessuna).
 * Scaduta o nessuna: nessun blocco, come il motore vero oltre la tolleranza.
 */
if (!function_exists('licenze_stato')) {
    function licenze_stato(): array {
        $j = json_decode((string)@file_get_contents(__DIR__ . '/stato.json'), true);
        $j = is_array($j) ? $j : [];
        $stato = in_array($j['stato'] ?? '', ['attiva', 'tolleranza', 'scaduta', 'nessuna', 'revocata'], true) ? $j['stato'] : 'nessuna';
        $blocchi = in_array($stato, ['attiva', 'tolleranza'], true) ? array_values(array_filter((array)($j['blocchi'] ?? []), 'is_string')) : [];
        return ['stato' => $stato, 'scade' => (string)($j['scade'] ?? ''), 'tolleranza_fino' => '', 'blocchi' => $blocchi, 'dominio' => '', 'commerciali_max' => 1];
    }
    function licenze_blocchi(): array { return licenze_stato()['blocchi']; }
    function licenze_ha(string $blocco): bool {
        $b = licenze_blocchi();
        if ($blocco === 'white_label') return in_array('white_label', $b, true);
        return in_array($blocco, $b, true) || (in_array('tutto', $b, true) && in_array($blocco, ['pubblico', 'automazioni', 'squadra', 'vendite'], true));
    }
    function licenze_limite(string $cosa): ?int { return null; }
}
return ['etichetta' => 'Licenze finte (prove)', 'versione' => '0', 'descrizione' => 'Solo per le prove del white label.'];
