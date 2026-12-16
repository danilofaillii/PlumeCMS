<?php
/**
 * Addon Spazi dei professionisti (3.13.0). Manuale tecnico, capitolo 101.
 *
 * Un programma esterno (una rete di professionisti già collegata con l'API dei contatti) crea uno spazio per ogni professionista
 * (POST /api/spazi.php) e gli apre l'accesso con un link firmato: il professionista scrive alle SUE persone con gli strumenti
 * della newsletter (editor a blocchi, modelli, sezioni salvate, invii programmati, automazioni, statistiche, uscita) senza mai
 * vedere il pannello, nell'area /spazio/ del sito. I contatti dello spazio sono righe di newsletter_iscritti con proprietario_id
 * (includes/newsletter-proprietari.php del nucleo): la stessa email può stare nel sito e in più spazi, ognuno con la sua uscita;
 * lista nera, rimbalzi e segnalazioni di spam valgono per tutti.
 *
 * Il manifesto non fa query. Con l'addon spento il nucleo lavora solo sui contatti del sito (proprietario 0), come prima.
 */
$motore = __DIR__ . '/includes/spazi.php';
$pag = fn(string $p) => 'addon-pagina.php?a=spazi&p=' . $p;
return [
    'etichetta' => 'Spazi dei professionisti',
    'versione' => '1.1.0',
    'descrizione' => 'Per le reti di professionisti collegate con un altro programma: ogni professionista ha uno spazio suo, dove scrive alle sue persone con gli strumenti della newsletter (editor a blocchi, modelli, invii programmati, automazioni, statistiche) senza entrare nel pannello. Entra da un link che il programma gli apre; le email partono a suo nome con l\'indirizzo confermato del sito e le risposte arrivano a lui. Ogni persona può uscire dalle email di un professionista senza perdere quelle degli altri. Dal pannello vedi gli spazi, li chiudi e li riapri, e condividi modelli e automazioni da copiare.',
    'installa' => function () use ($motore) { require_once $motore; return spazi_installa(); },
    'pannello' => [
        'spazi' => __DIR__ . '/includes/admin-spazi.php',
    ],
    'menu' => [[
        'nome' => 'Spazi dei professionisti', 'url' => $pag('spazi'), 'icona' => 'utenti', 'admin' => true, 'dopo' => 'Newsletter e form',
        'attivo' => [$pag('spazi')],
    ]],
    'eventi' => [
        // L'area dei professionisti, /spazio/ (con l'addon spento il sito continua come se non ci fosse).
        'sito_percorso' => function (string $percorso, array $q) use ($motore) {
            if ($percorso !== '/spazio' && !str_starts_with($percorso, '/spazio/')) return;
            require_once $motore;
            require_once __DIR__ . '/includes/area.php';
            spazi_area_pagina($percorso);
        },
    ],
    'filtri' => [
        'integrazioni_permessi' => function (array $p) { $p['spazi:scrivi'] = 'Spazi: scrivi (crea gli spazi dei professionisti e apre il loro accesso)'; return $p; },
        // Per il nucleo (includes/newsletter-proprietari.php): chi è il proprietario, chi non manda adesso, la chiave, i posti.
        'newsletter_proprietario' => function ($v, int $p = 0) use ($motore) {
            if ($p <= 0) return $v;
            try { require_once $motore; return spazi_info($p); } catch (Throwable $e) { error_log('spazi: proprietario: ' . $e->getMessage()); return null; }
        },
        'newsletter_proprietari_fermi' => function ($v) use ($motore) {
            try { require_once $motore; return array_values(array_unique(array_merge(is_array($v) ? $v : [], spazi_fermi()))); }
            catch (Throwable $e) { error_log('spazi: fermi: ' . $e->getMessage()); return is_array($v) ? $v : []; }
        },
        'newsletter_proprietario_da_chiave' => function ($v, string $chiave = '') use ($motore) {
            require_once $motore;
            $s = spazio_da_chiave($chiave);
            return $s ? (int)$s['id'] : 0;
        },
        // 3.14.0: quante email può ancora mandare lo spazio adesso (limite all'ora e al mese), e gli spazi chiusi.
        'newsletter_proprietario_resto' => function ($v, int $p = 0) use ($motore) {
            if ($p <= 0) return $v;
            try { require_once $motore; return spazi_resto($p); } catch (Throwable $e) { error_log('spazi: resto: ' . $e->getMessage()); return 0; }
        },
        'newsletter_proprietari_chiusi' => function ($v) use ($motore) {
            try { require_once $motore; return array_values(array_unique(array_merge(is_array($v) ? $v : [], spazi_chiusi()))); }
            catch (Throwable $e) { error_log('spazi: chiusi: ' . $e->getMessage()); return is_array($v) ? $v : []; }
        },
        'newsletter_proprietario_posti' => function ($v, int $p = 0) use ($motore) {
            if ($v !== true || $p <= 0) return $v;
            require_once $motore;
            return spazi_posti($p);
        },
    ],
];
