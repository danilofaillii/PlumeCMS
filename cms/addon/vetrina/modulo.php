<?php
/**
 * Addon Vetrina (2.0.0): un piccolo negozio. Prodotti con foto, varianti e scorte, categorie, carrello senza account,
 * richiesta d'ordine con bonifico, pagamento alla consegna o link di pagamento (PayPal.me, Stripe Payment Link).
 * 3.6.0: codice prodotto (SKU) unico, prodotti senza consegna, dati per la fattura alle aziende, esportazione in CSV, webhook
 * sugli ordini (coda firmata del nucleo, includes/integrazioni.php), innesco "Paga un ordine del negozio" nelle automazioni e
 * pagamento con carta da Stripe Checkout (chiavi cifrate; l'ordine diventa Pagato dall'evento firmato di Stripe). Senza queste
 * funzioni accese l'attività conferma il pagamento a mano dal pannello, come prima.
 * Motore in includes/vetrina.php, pagine del sito in includes/sito.php, pannello in includes/admin-*.php.
 * Documentazione: docs-sviluppo/addon/vetrina.md (tecnico) e vetrina-uso.md (manuale d'uso).
 */
return [
    'etichetta' => 'Vetrina prodotti',
    'versione' => '1.1.0',
    'descrizione' => 'Un piccolo negozio: prodotti con foto, prezzi e varianti, carrello e richieste d\'ordine con bonifico, pagamento alla consegna o link di pagamento. Gli ordini arrivano nel pannello e per email.',
    'installa' => function () {
        require_once __DIR__ . '/includes/vetrina.php';
        return vt_installa();
    },
    'menu' => [
        ['nome' => 'Vetrina', 'url' => 'addon-pagina.php?a=vetrina&p=ordini', 'icona' => 'carrello', 'admin' => true, 'dopo' => 'Media',
            'attivo' => ['addon-pagina.php?a=vetrina&p=ordini', 'addon-pagina.php?a=vetrina&p=prodotti', 'addon-pagina.php?a=vetrina&p=prodotto', 'addon-pagina.php?a=vetrina&p=categorie', 'addon-pagina.php?a=vetrina&p=impostazioni'],
            'sotto' => [
                ['nome' => 'Ordini', 'url' => 'addon-pagina.php?a=vetrina&p=ordini', 'attivo' => ['addon-pagina.php?a=vetrina&p=ordini']],
                ['nome' => 'Prodotti', 'url' => 'addon-pagina.php?a=vetrina&p=prodotti', 'attivo' => ['addon-pagina.php?a=vetrina&p=prodotti', 'addon-pagina.php?a=vetrina&p=prodotto']],
                ['nome' => 'Categorie', 'url' => 'addon-pagina.php?a=vetrina&p=categorie', 'attivo' => ['addon-pagina.php?a=vetrina&p=categorie']],
                ['nome' => 'Impostazioni del negozio', 'url' => 'addon-pagina.php?a=vetrina&p=impostazioni', 'attivo' => ['addon-pagina.php?a=vetrina&p=impostazioni']],
            ]],
    ],
    'pannello' => [
        'ordini' => __DIR__ . '/includes/admin-ordini.php',
        'prodotti' => __DIR__ . '/includes/admin-prodotti.php',
        'prodotto' => __DIR__ . '/includes/admin-prodotto.php',
        'categorie' => __DIR__ . '/includes/admin-categorie.php',
        'impostazioni' => __DIR__ . '/includes/admin-impostazioni.php',
    ],
    'widget' => [__DIR__ . '/includes/widget.php'],
    'eventi' => [
        // Gli indirizzi del negozio (/negozio/ e quelli sotto): la vetrina risponde e chiude.
        'sito_percorso' => function (string $percorso, array $q) {
            require_once __DIR__ . '/includes/vetrina.php';
            if (!vt_mio_percorso($percorso)) return;
            require_once __DIR__ . '/includes/sito.php';
            vt_sito_rispondi($percorso, $q);
        },
    ],
    'filtri' => [
        // 2.2: il negozio, le sue categorie e i prodotti nella finestra "Scegli dal sito" del pannello (includes/collegamenti.php).
        'collegamenti_sito' => function (array $voci, string $q, bool $admin) {
            require_once __DIR__ . '/includes/vetrina.php';
            return array_merge($voci, vt_collegamenti($q, $admin));
        },
        // Le schede dei prodotti nella sitemap del sito.
        'sitemap_voci' => function (array $voci) {
            require_once __DIR__ . '/includes/vetrina.php';
            try { return array_merge($voci, vt_sitemap_voci()); } catch (Throwable $e) { error_log('vetrina sitemap: ' . $e->getMessage()); return $voci; }
        },
        // 2.52.0: i prodotti per chi li vuole in un documento (le righe dei preventivi del CRM), senza leggere le tabelle della
        // Vetrina: [id, nome, codice, prezzo_cent (IVA esclusa), aliquota10 (in decimi: 220 = 22%)]. $cerca: una parola del nome.
        'catalogo_prodotti' => function (array $voci, string $cerca = '', int $quanti = 200) {
            require_once __DIR__ . '/includes/vetrina.php';
            try { return array_merge($voci, vt_catalogo($cerca, $quanti)); } catch (Throwable $e) { error_log('vetrina catalogo: ' . $e->getMessage()); return $voci; }
        },
        // 2.52.0: i dati dell'attività scritti in Impostazioni del negozio (nome, indirizzo, partita IVA, email, telefono), se ci
        // sono: li usa chi emette un documento (i preventivi del CRM) senza chiederli di nuovo.
        'dati_attivita' => function (array $d) {
            require_once __DIR__ . '/includes/vetrina.php';
            $s = vt_impostazioni();
            if (trim((string)$s['attivita_nome']) === '' || !empty($d['nome'])) return $d;
            return ['nome' => (string)$s['attivita_nome'], 'indirizzo' => (string)$s['attivita_indirizzo'], 'piva' => (string)$s['attivita_piva'], 'email' => (string)$s['attivita_email'], 'telefono' => (string)$s['attivita_telefono'], 'fonte' => 'vetrina'] + $d;
        },
        // 3.6.0: l'innesco "Paga un ordine del negozio" delle automazioni, con il filtro facoltativo su un prodotto (id) o sul
        // codice di una variante (id col segno meno). Parte una volta per ordine, al primo Pagato (vt_ordine_eventi).
        'automazioni_inneschi' => function (array $nomi) { $nomi['vetrina_pagato'] = 'Paga un ordine del negozio'; return $nomi; },
        'automazioni_inneschi_con_id' => function (array $t) { $t[] = 'vetrina_pagato'; return $t; },
        'automazioni_inneschi_cosa' => function (array $cosa) {
            require_once __DIR__ . '/includes/vetrina.php';
            try { $cosa['vetrina_pagato'] = vt_innesco_scelte(); } catch (Throwable $e) { error_log('vetrina scelte innesco: ' . $e->getMessage()); }
            return $cosa;
        },
        'dashboard_numeri' => function (array $n) {
            require_once __DIR__ . '/includes/vetrina.php';
            try {
                $n[] = ['valore' => vt_ordini_conta('nuovo'), 'etichetta' => 'ordini nuovi'];
            } catch (Throwable $e) {}
            return $n;
        },
    ],
    'cron' => [
        'vetrina' => function () {
            require_once __DIR__ . '/includes/vetrina.php';
            return vt_pulizia();
        },
    ],
];
