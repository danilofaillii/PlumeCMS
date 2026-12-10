<?php
/**
 * Addon "Corsi online" (2.0.0): corsi con moduli e lezioni in ordine, video (YouTube, Vimeo o un file caricato), materiali
 * da scaricare, avanzamento per membro, certificato di completamento con un codice di verifica pubblico.
 * Richiede l'Area riservata (addon membri): chi segue un corso è un membro del sito.
 * Documentazione tecnica: docs-sviluppo/addon/corsi.md.
 */
return [
    'etichetta' => 'Corsi online',
    'versione' => '1.3.0',
    'descrizione' => 'Corsi fatti di moduli e lezioni, con testo, video e materiali da scaricare. Ogni membro vede quanto gli manca, riprende da dove era e alla fine riceve un certificato.',
    'richiede' => ['membri'],
    'installa' => function () { require_once __DIR__ . '/includes/corsi.php'; return corsi_installa(); },
    'menu' => [[
        'nome' => 'Corsi', 'url' => 'addon-pagina.php?a=corsi&p=corsi', 'icona' => 'laurea', 'admin' => true, 'dopo' => 'Membri',
        'attivo' => ['addon-pagina.php?a=corsi&p=corsi', 'addon-pagina.php?a=corsi&p=corso', 'addon-pagina.php?a=corsi&p=lezione'],
    ]],
    'pannello' => [
        'corsi' => __DIR__ . '/includes/admin-corsi.php',
        'corso' => __DIR__ . '/includes/admin-corso.php',
        'lezione' => __DIR__ . '/includes/admin-lezione.php',
    ],
    'eventi' => [
        // /corsi/, /corsi/<corso>/, /corsi/<corso>/<lezione>/, il certificato e la sua verifica pubblica (/certificato/<codice>/).
        'sito_percorso' => function (string $percorso, array $q) {
            if (!preg_match('~^/(corsi|certificato)(/|$)~', $percorso)) return;
            require_once __DIR__ . '/includes/pagine.php';
            corsi_pagina($percorso, $q);
        },
        // Un membro cancellato (dal pannello o da "Cancella il mio account"): via anche avanzamento, assegnazioni e certificati.
        'membro_eliminato' => function (int $id) { require_once __DIR__ . '/includes/corsi.php'; corsi_dimentica_membro($id); },
    ],
    'filtri' => [
        // 3.7.0: l'avviso firmato corso.completato in Impostazioni > Collegamenti > Avvisa altri programmi.
        'integrazioni_eventi' => function (array $e) { $e['corso.completato'] = 'Una persona completa un corso'; return $e; },
        'integrazioni_evento_esempio' => function (array $esempio, string $evento = '') {
            if ($evento !== 'corso.completato') return $esempio;
            require_once __DIR__ . '/includes/corsi.php';
            return corsi_avviso_esempio();
        },
        // 3.6.0: l'innesco "Completa un corso" delle automazioni, con il corso scelto (o tutti), come i test e il CRM.
        'automazioni_inneschi' => function (array $nomi) { $nomi['corso'] = 'Completa un corso'; return $nomi; },
        'automazioni_inneschi_con_id' => function (array $t) { return array_merge($t, ['corso']); },
        'automazioni_inneschi_cosa' => function (array $cosa) {
            require_once __DIR__ . '/includes/corsi.php';
            try { foreach (corsi_tutti(false) as $c) $cosa['corso'][(string)$c['id']] = (string)$c['titolo']; } catch (Throwable $e) { error_log('corsi inneschi: ' . $e->getMessage()); }
            return $cosa;
        },
        // 2.2: l'elenco dei corsi e ogni corso nella finestra "Scegli dal sito" del pannello (includes/collegamenti.php).
        'collegamenti_sito' => function (array $voci, string $q, bool $admin) {
            require_once __DIR__ . '/includes/corsi.php';
            $voci[] = ['tipo' => 'corso', 'tipo_nome' => 'Corso', 'titolo' => 'I corsi (elenco)', 'percorso' => '/corsi/', 'stato' => 'pubblicato'];
            foreach (corsi_tutti(!$admin) as $c) {
                $voci[] = ['tipo' => 'corso', 'tipo_nome' => 'Corso', 'titolo' => (string)$c['titolo'], 'percorso' => '/corsi/' . $c['slug'] . '/', 'stato' => $c['stato'] === 'pubblicato' ? 'pubblicato' : 'bozza'];
            }
            return $voci;
        },
        // 2.66.0: con "Pagine dei corsi visibili ai motori" (spento di partenza) le pagine dei corsi pubblicati nella sitemap.
        'sitemap_voci' => function (array $voci) {
            require_once __DIR__ . '/includes/corsi.php';
            if (!corsi_motori()) return $voci;
            foreach (corsi_tutti(true) as $c) $voci[] = ['loc' => rtrim(SITO_URL, '/') . '/corsi/' . $c['slug'] . '/', 'lastmod' => (string)$c['aggiornato'], 'tipo' => 'pagine', 'immagine' => ''];
            return $voci;
        },
        // La sezione "I miei corsi" nell'area riservata del membro.
        'membri_area' => function (array $sezioni, array $membro) {
            require_once __DIR__ . '/includes/pagine.php';
            $s = corsi_sezione_area($membro);
            if ($s) $sezioni[] = $s;
            return $sezioni;
        },
    ],
    'widget' => [__DIR__ . '/includes/widget.php'],
    // 2.1: il testo delle lezioni si scrive con l'editor visuale (contenitore dell'editor, includes/editor.php).
    'editor_contenitori' => [
        'corsi_lezione' => function () { require_once __DIR__ . '/includes/corsi.php'; return corsi_contenitore(); },
    ],
];
