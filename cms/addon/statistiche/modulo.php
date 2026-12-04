<?php
/**
 * Addon Statistiche (2.0.0): le visite del sito contate sul server, senza cookie e senza salvare l'indirizzo IP.
 * Ascolta l'evento sito_pagina_servita del nucleo (sito/index.php).
 * 2.52.0: un altro addon (il CRM) può dire chi è il visitatore (filtro statistiche_visitatore): quelle visite vanno anche in
 * stat_persone e si leggono con i filtri visite_persona e visite_adesso; le altre restano anonime come prima.
 * 2.72.0 (1.1.0): i clic su telefono, email e WhatsApp (includes/clic.php): uno script in fondo a ogni pagina (filtro del nucleo
 * sito_piede_script) e la risposta a /statistiche-clic/ (evento sito_percorso). Motore in includes/statistiche.php, pagine del
 * pannello in includes/admin-*.php. Documentazione: docs-sviluppo/addon/statistiche.md e statistiche-uso.md.
 */
return [
    'etichetta' => 'Statistiche delle visite',
    'versione' => '1.1.0',
    'descrizione' => 'Quante persone visitano il sito, quali pagine leggono, da dove arrivano e con che dispositivo. Senza cookie, senza servizi esterni e senza salvare l\'indirizzo IP: non serve il banner dei cookie.',
    'installa' => function () {
        require_once __DIR__ . '/includes/statistiche.php';
        return st_installa();
    },
    'menu' => [
        ['nome' => 'Statistiche', 'url' => 'addon-pagina.php?a=statistiche&p=visite', 'icona' => 'grafico-barre', 'admin' => true, 'dopo' => 'Dashboard',
            'attivo' => ['addon-pagina.php?a=statistiche&p=visite', 'addon-pagina.php?a=statistiche&p=impostazioni'],
            'sotto' => [
                ['nome' => 'Visite', 'url' => 'addon-pagina.php?a=statistiche&p=visite', 'attivo' => ['addon-pagina.php?a=statistiche&p=visite']],
                ['nome' => 'Impostazioni e privacy', 'url' => 'addon-pagina.php?a=statistiche&p=impostazioni', 'attivo' => ['addon-pagina.php?a=statistiche&p=impostazioni']],
            ]],
    ],
    'pannello' => [
        'visite' => __DIR__ . '/includes/admin-visite.php',
        'esporta' => __DIR__ . '/includes/admin-esporta.php',
        'impostazioni' => __DIR__ . '/includes/admin-impostazioni.php',
    ],
    'eventi' => [
        // 2.72.0: il clic su un contatto (POST da navigator.sendBeacon): si conta e si risponde 204. Gli altri indirizzi non si toccano.
        'sito_percorso' => function (string $percorso, array $q) {
            if ($percorso !== '/statistiche-clic/') return; // ST_CLIC_PERCORSO (includes/clic.php)
            require_once __DIR__ . '/includes/clic.php';
            st_clic_rispondi();
        },
        // Una pagina HTML del sito pubblico è stata servita: si conta (dopo la risposta), se è una visita vera.
        'sito_pagina_servita' => function (int $codice, string $percorso) {
            if ($codice !== 200) return;
            require_once __DIR__ . '/includes/statistiche.php';
            st_conta($codice, $percorso);
        },
        // 2.52.0: un contatto della newsletter cancellato: via anche le sue visite riconosciute.
        'newsletter_contatti_tolti' => function (array $ids) {
            require_once __DIR__ . '/includes/statistiche.php';
            $ids = array_values(array_filter(array_map('intval', $ids)));
            if ($ids) { try { db()->exec('DELETE FROM ' . tbl('stat_persone') . ' WHERE contatto_id IN (' . implode(',', $ids) . ')'); } catch (Throwable $e) {} }
        },
    ],
    'filtri' => [
        // 2.72.0: lo script dei clic sui contatti in fondo a ogni pagina del sito (con l'addon spento non esce niente).
        'sito_piede_script' => function (string $html, int $codice = 200) {
            require_once __DIR__ . '/includes/clic.php';
            try { return $html . st_clic_script(); } catch (Throwable $e) { error_log('statistiche, script dei clic: ' . $e->getMessage()); return $html; }
        },
        // 2.52.0: le visite dei contatti riconosciuti (da un altro addon, filtro statistiche_visitatore) per chi le chiede, senza
        // che legga le tabelle delle Statistiche. Con le Statistiche spente il valore resta null: "la funzione non c'è".
        'visite_persona' => function ($v, int $contatto, int $giorni = 90, int $quante = 300) {
            require_once __DIR__ . '/includes/statistiche.php';
            try { return st_visite_persona($contatto, $giorni, $quante); } catch (Throwable $e) { error_log('visite_persona: ' . $e->getMessage()); return []; }
        },
        'visite_adesso' => function ($v, int $minuti = 5) {
            require_once __DIR__ . '/includes/statistiche.php';
            try { return st_visite_adesso($minuti); } catch (Throwable $e) { error_log('visite_adesso: ' . $e->getMessage()); return []; }
        },
        'dashboard_numeri' => function (array $n) {
            require_once __DIR__ . '/includes/statistiche.php';
            try {
                $oggi = date('Y-m-d');
                $n[] = ['valore' => st_totali($oggi, $oggi)['visite'], 'etichetta' => 'visite oggi'];
                $n[] = ['valore' => st_totali(date('Y-m-d', strtotime('-6 days')), $oggi)['visite'], 'etichetta' => 'visite, 7 giorni'];
            } catch (Throwable $e) {}
            return $n;
        },
    ],
    'cron' => [
        'statistiche' => function () {
            require_once __DIR__ . '/includes/statistiche.php';
            return st_pulizia();
        },
    ],
];
