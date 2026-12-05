<?php
/**
 * 2.72.0: le cose facili che mancano (Impostazioni > Controlla il server, riquadro "Cose facili che mancano", e una riga nella
 * dashboard). Quattro controlli che non chiedono niente al server o alla rete, solo alle impostazioni e al database:
 *  - hsts:     il sito è in https e Strict-Transport-Security è spenta (Sicurezza > Impostazioni);
 *  - logo:     il logo dell'Organizzazione è vuoto in SEO e AEO (Google lo mostra accanto al nome);
 *  - social:   meno di due profili nei dati dell'Organizzazione (sameAs e i profili ufficiali di "Chi sei sul web");
 *  - contatti: nessun modo di scrivere oltre al telefono: niente link mailto: né WhatsApp nell'header o nel footer pubblicati,
 *              e nessuna Barra contatti pubblicata con WhatsApp o email.
 * Niente si accende da solo: ogni avviso dice perché conta e porta alla voce giusta. "Ho capito" lo chiude per tutto il sito
 * (impostazione avvisi_facili_chiusi = {chiave: impronta}); torna se la cosa cambia (impronta diversa) o se si sistema e poi
 * si guasta di nuovo (quando un controllo è a posto la sua chiusura si dimentica). Manuale tecnico, capitolo 73.
 */

/** I controlli che non vanno: [chiave => [titolo, perche, link, etichetta, impronta]]. Mai un errore verso chi chiama. */
function af_controlli(): array {
    $out = [];
    try {
        if (!function_exists('sicurezza_cfg')) require_once __DIR__ . '/sicurezza.php';
        if (str_starts_with(strtolower((string)cms_url_sito()), 'https://') && empty(sicurezza_cfg()['hsts'])) {
            $out['hsts'] = ['Strict-Transport-Security è spenta',
                'Con il sito in https, questa intestazione dice ai browser di usare sempre https, anche se qualcuno scrive l\'indirizzo con http: niente pagine aperte per sbaglio senza protezione. Gli strumenti che danno i voti ai siti la cercano. Accendila solo quando il certificato funziona bene: se poi https si rompe, per sei mesi i browser non aprono il sito in http.',
                'sicurezza.php?scheda=impostazioni#hsts', 'Vai a Sicurezza, Impostazioni', 'spenta'];
        }
    } catch (Throwable $e) { error_log('avvisi facili, hsts: ' . $e->getMessage()); }
    try {
        if (!function_exists('seo_cfg')) require_once __DIR__ . '/seo.php';
        $o = seo_cfg()['org'];
        if (trim((string)($o['logo'] ?? '')) === '') {
            $out['logo'] = ['Manca il logo nei dati del sito',
                'Google e gli assistenti leggono il logo dai dati dell\'Organizzazione e lo mostrano accanto al nome del sito nei risultati. Basta scegliere l\'immagine del logo dai Media (quadrata, almeno 112 pixel).',
                'seo.php?scheda=schema#organizzazione', 'Vai a SEO e AEO, Organizzazione', 'vuoto'];
        }
        $prof = af_profili($o);
        if (count($prof) < 2) {
            $out['social'] = [count($prof) === 1 ? 'C\'è un solo profilo social nei dati del sito' : 'Nessun profilo social nei dati del sito',
                'I profili ufficiali (Facebook, Instagram, LinkedIn, il profilo su Google...) dicono ai motori che quelle pagine sono tue: il nome dell\'attività si riconosce meglio e i profili escono insieme al sito. Scrivi almeno due indirizzi.',
                'seo.php?scheda=schema#chi-sei', 'Vai a SEO e AEO, Chi sei sul web', hash('sha256', implode("\n", $prof))];
        }
    } catch (Throwable $e) { error_log('avvisi facili, seo: ' . $e->getMessage()); }
    try {
        if (!af_contatti_scritti()) {
            $out['contatti'] = ['Chi visita può solo telefonarti',
                'Nell\'header, nel footer e nelle Barre contatti pubblicate non c\'è un link per scriverti un\'email o per aprire WhatsApp. Molte persone preferiscono scrivere: dal telefono un tocco su WhatsApp o sull\'email è il modo più veloce. Aggiungi un pulsante nell\'header o nel footer, oppure il numero WhatsApp e l\'email nella Barra contatti.',
                'modelli.php', 'Vai a Header e footer', 'nessuno'];
        }
    } catch (Throwable $e) { error_log('avvisi facili, contatti: ' . $e->getMessage()); }
    return $out;
}

/** I profili dell'Organizzazione: sameAs (uno per riga) più quelli di "Chi sei sul web", senza doppioni. */
function af_profili(array $o): array {
    $l = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)($o['sameas'] ?? '')) ?: []), fn($x) => $x !== ''));
    if (function_exists('seo_aeo_profili')) $l = array_merge($l, array_values(seo_aeo_profili($o)));
    $u = [];
    foreach ($l as $x) $u[strtolower(rtrim($x, '/'))] = $x;
    ksort($u);
    return array_values($u);
}

/** C'è un link per scrivere (mailto: o WhatsApp) nell'header o nel footer pubblicati, o in una Barra contatti pubblicata? */
function af_contatti_scritti(): bool {
    require_once __DIR__ . '/editor.php';
    if (!function_exists('sedi_per_widget') && is_file(__DIR__ . '/sedi.php')) require_once __DIR__ . '/sedi.php';
    $q = db()->query('SELECT struttura FROM ' . tbl('modelli') . " WHERE tipo IN ('header', 'footer') AND status = 'published' AND cestino IS NULL");
    foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $s) if (af_albero_ha_contatti(editor_decodifica((string)$s), true)) return true;
    foreach (['pages', 'articles'] as $t) {
        try {
            $q = db()->query('SELECT struttura FROM ' . tbl($t) . " WHERE status = 'published' AND cestino IS NULL AND (struttura LIKE '%barra\\_contatti%' OR struttura LIKE '%whatsapp\\_fisso%')");
            foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $s) if (af_albero_ha_contatti(editor_decodifica((string)$s), false)) return true;
        } catch (Throwable $e) { error_log('avvisi facili, ' . $t . ': ' . $e->getMessage()); }
    }
    return false;
}

/**
 * Un albero dell'editor ha un modo di scrivere? Una Barra contatti con WhatsApp, email o una sede con l'email; e, con
 * $ogniLink (header e footer), qualunque valore che sia un link mailto: o WhatsApp (pulsanti, icone social, testi).
 */
function af_albero_ha_contatti(?array $nodo, bool $ogniLink): bool {
    if (!$nodo) return false;
    if (($nodo['tipo'] ?? '') === 'barra_contatti') {
        $v = (array)($nodo['impostazioni'] ?? []);
        if (preg_replace('/\D/', '', (string)($v['whatsapp'] ?? '')) !== '') return true;
        if (filter_var(trim((string)($v['email'] ?? '')), FILTER_VALIDATE_EMAIL)) return true;
        if (($v['sede'] ?? '') !== '' && function_exists('sedi_per_widget') && ($sd = sedi_per_widget((string)$v['sede'])) && ($sd['email'] ?? '') !== '') return true;
    }
    if (($nodo['tipo'] ?? '') === 'whatsapp_fisso') { // 3.0.0: il pulsante WhatsApp fisso, con il numero o con la sede
        $v = (array)($nodo['impostazioni'] ?? []);
        if (preg_replace('/\D/', '', (string)($v['numero'] ?? '')) !== '' || ($v['sede'] ?? '') !== '') return true;
    }
    $trova = function ($x) use (&$trova): bool {
        if (is_string($x)) return (bool)preg_match('~mailto:|https?://(?:wa\.me|api\.whatsapp\.com|(?:www\.|web\.)?whatsapp\.com/send)~i', $x);
        if (is_array($x)) { foreach ($x as $y) if ($trova($y)) return true; }
        return false;
    };
    if ($ogniLink && $trova($nodo['impostazioni'] ?? [])) return true;
    foreach ((array)($nodo['elementi'] ?? []) as $f) if (is_array($f) && af_albero_ha_contatti($f, $ogniLink)) return true;
    foreach ((array)($nodo['figli'] ?? []) as $f) if (is_array($f) && af_albero_ha_contatti($f, $ogniLink)) return true;
    return false;
}

/** Le chiusure salvate: [chiave => impronta]. */
function af_chiusi(): array {
    $c = json_decode((string)get_setting('avvisi_facili_chiusi', ''), true);
    return is_array($c) ? array_filter($c, fn($v, $k) => is_string($k) && is_string($v), ARRAY_FILTER_USE_BOTH) : [];
}

/**
 * Gli avvisi da mostrare (aperti) e quelli chiusi con "Ho capito": ['aperti' => [...], 'chiusi' => [...]]. Le chiusure di un
 * controllo che oggi è a posto si dimenticano (se torna, l'avviso torna).
 */
function af_stato(): array {
    $tutti = af_controlli();
    $chiusi = af_chiusi();
    $nuovi = array_intersect_key($chiusi, $tutti);
    if ($nuovi !== $chiusi) save_setting('avvisi_facili_chiusi', json_encode($nuovi));
    $aperti = []; $giu = [];
    foreach ($tutti as $k => $a) { if (($nuovi[$k] ?? null) === $a[4]) $giu[$k] = $a; else $aperti[$k] = $a; }
    return ['aperti' => $aperti, 'chiusi' => $giu];
}

/** "Ho capito": chiude un avviso con l'impronta di oggi. False se la chiave non è un avviso aperto. */
function af_chiudi(string $chiave): bool {
    $tutti = af_controlli();
    if (!isset($tutti[$chiave])) return false;
    $c = af_chiusi();
    $c[$chiave] = $tutti[$chiave][4];
    save_setting('avvisi_facili_chiusi', json_encode(array_intersect_key($c, $tutti)));
    return true;
}

/** "Mostrali di nuovo": riapre tutti gli avvisi chiusi. */
function af_riapri(): void {
    save_setting('avvisi_facili_chiusi', '{}');
}
