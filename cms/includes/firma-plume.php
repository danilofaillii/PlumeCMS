<?php
/**
 * 2.43.0: le chiavi pubbliche della firma dei pacchetti ufficiali di plumeCMS (Ed25519, docs-sviluppo/hubble-protocollo.md,
 * punto 7). Un pacchetto con "firma_plume" nel manifest si accetta solo se la firma torna con una di queste chiavi; il controllo
 * lo fa il motore (agg_firma_plume_verifica() in includes/aggiornamenti.php), che senza questo file usa la prima chiave scritta
 * dentro di sé (AGG_FIRMA_PLUME_PRIMA: serve solo al secondo tempo del pacchetto che porta questo file).
 *
 * Le chiavi stanno in un elenco per poterle cambiare: una chiave nuova arriva con un pacchetto firmato dalla vecchia, poi la
 * vecchia si toglie con un pacchetto firmato dalla nuova. La chiave segreta non sta mai nel CMS né nel repository: chi costruisce
 * i pacchetti la passa con la variabile d'ambiente PLUME_FIRMA_CHIAVE (tools/firma_plume.py).
 *
 * Solo per le prove: CMS_FIRMA_PLUME_PROVA nel config.local.php aggiunge una chiave pubblica di prova (base64). Su un sito vero
 * non si definisce mai.
 */

const FIRMA_PLUME_CHIAVI = [
    '6m76O9h2lw2jn9PkwwGFxgU1EePNV9iznyoME+jHSZQ=', // la prima, 28 novembre 2026 (tools/firma-pubblica.txt)
];

/** Le chiavi pubbliche accettate, in byte (32 ciascuna). */
function firma_plume_chiavi(): array {
    $tutte = FIRMA_PLUME_CHIAVI;
    if (defined('CMS_FIRMA_PLUME_PROVA') && is_string(CMS_FIRMA_PLUME_PROVA) && CMS_FIRMA_PLUME_PROVA !== '') $tutte[] = CMS_FIRMA_PLUME_PROVA;
    $out = [];
    foreach ($tutte as $b) {
        $k = base64_decode((string)$b, true);
        if ($k !== false && strlen($k) === 32) $out[] = $k;
    }
    return $out;
}
