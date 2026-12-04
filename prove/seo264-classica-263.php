<?php
/**
 * 2.64.0: il controllo SEO della 2.63.0 copiato com'era (cms/includes/seo.php del commit 3bd9bff, righe 1244-1361), rinominato
 * seo_analisi_263. Solo per le prove: prove/seo264-cli.php confronta seo_analisi() con l'interruttore "Usa le regole delle 1000
 * parole e dell'1,8%" acceso con questa funzione, su molti contenuti: punteggio, voci, messaggi e numeri devono essere uguali.
 * Non entra nello zip (prove/).
 */
function seo_analisi_263(array $c): array {
    $cfg = seo_cfg()['aeo'];
    $titolo = trim((string)($c['title'] ?? ''));
    $seoTitolo = trim((string)($c['seo_title'] ?? '')) ?: $titolo;
    $slug = (string)($c['slug'] ?? '');
    $descrizione = trim((string)($c['meta_description'] ?? '')) ?: trim((string)($c['seo_description'] ?? ''));
    $kw = trim((string)($c['keyword_target'] ?? ''));
    $correlate = trim((string)($c['keywords_secondarie'] ?? ''));
    $contenuto = (string)($c['contenuto'] ?? ($c['content'] ?? ($c['html'] ?? '')));
    $formato = (string)($c['content_format'] ?? 'html');
    $html = $formato === 'markdown' && function_exists('markdown_to_html') ? markdown_to_html(preg_replace('/\[IG:[\s\S]*?\[\/IG\]/', ' ', $contenuto)) : $contenuto;
    $testo = seo_testo_semplice($contenuto, $formato);
    $parole = seo_parole($testo);
    $nParole = count($parole);
    $immagine = trim((string)($c['immagine'] ?? ($c['immagine_url'] ?? ($c['featured_image'] ?? ''))));
    $alt = trim((string)($c['immagine_alt'] ?? ($c['featured_image_alt'] ?? '')));
    $tldr = trim((string)($c['tldr'] ?? ''));
    $faq = $c['faq'] ?? '';
    $faq = is_array($faq) ? $faq : sito_faq_da_json((string)$faq);
    $pillar = ($c['type'] ?? '') === 'pillar';
    $paragrafi = array_values(array_filter(array_map('trim', explode("\n", $testo)), fn($p) => $p !== '' && count(seo_parole($p)) > 3));
    $primo = $paragrafi[0] ?? '';
    // Il primo paragrafo di prosa, saltando il titolo ripetuto o un occhiello corto.
    $voci = [];
    $v = function (string $chiave, string $stato, string $testo, int $peso) use (&$voci) { $voci[] = ['chiave' => $chiave, 'stato' => $stato, 'testo' => $testo, 'peso' => $peso]; };
    $ok = fn(bool $b) => $b ? 'ok' : 'no';

    // Keyword
    if ($kw === '') {
        $v('keyword', 'attenzione', 'Parola chiave principale non impostata: i controlli sulla parola chiave restano in sospeso.', 10);
    } else {
        $v('kw_titolo', $ok(seo_contiene($seoTitolo, $kw)), seo_contiene($seoTitolo, $kw) ? 'La parola chiave è nel titolo per Google.' : 'La parola chiave non compare nel titolo per Google.', 10);
        $v('kw_descrizione', $ok(seo_contiene($descrizione, $kw)), seo_contiene($descrizione, $kw) ? 'La parola chiave è nella descrizione.' : 'La parola chiave non compare nella descrizione.', 8);
        $slugNorm = str_replace('-', ' ', $slug);
        $v('kw_url', $ok(seo_contiene($slugNorm, $kw)), seo_contiene($slugNorm, $kw) ? "La parola chiave è nell'indirizzo." : "La parola chiave non compare nell'indirizzo (/$slug/).", 6);
        $inizio = implode(' ', array_slice($parole, 0, max(100, (int)($nParole * 0.1))));
        $v('kw_inizio', $ok(seo_contiene($inizio, $kw)), seo_contiene($inizio, $kw) ? "La parola chiave compare all'inizio del testo." : "La parola chiave non compare nel primo 10% del testo.", 8);
        preg_match_all('~<h[23][^>]*>([\s\S]*?)</h[23]>~i', $html, $hh);
        $titoli = implode("\n", array_map('strip_tags', $hh[1] ?? []));
        $v('kw_h2', count($hh[1] ?? []) ? $ok(seo_contiene($titoli, $kw)) : 'attenzione', !count($hh[1] ?? []) ? 'Il testo non ha sottotitoli (H2, H3).' : (seo_contiene($titoli, $kw) ? 'La parola chiave è in almeno un sottotitolo.' : 'La parola chiave non compare nei sottotitoli H2 e H3.'), 6);
        $d = contenuti_kw_density($testo, $kw);
        $stato = $d['density'] >= 1.8 ? 'ok' : ($d['density'] >= 1.0 ? 'attenzione' : 'no');
        $v('densita', $stato, 'Densità della parola chiave: ' . $d['density'] . '% (' . $d['exact_count'] . ' volte esatta). Obiettivo 1,8%.' . ($d['density'] > 3.5 ? ' Sopra il 3,5% è troppo.' : ''), 10);
        if ($d['density'] > 3.5) $voci[count($voci) - 1]['stato'] = 'attenzione';
        if ($correlate !== '') {
            $rk = contenuti_kw_correlate($testo, $correlate);
            $v('correlate', $rk['density'] >= 1.5 ? 'ok' : ($rk['density'] >= 0.8 ? 'attenzione' : 'no'), 'Densità delle parole chiave correlate: ' . $rk['density'] . '%. Obiettivo 1,5%.' . ($rk['details'] ? ' (' . implode(', ', $rk['details']) . ')' : ''), 6);
        } else {
            $v('correlate', 'attenzione', 'Nessuna parola chiave correlata impostata.', 6);
        }
    }

    // Titolo e descrizione
    $lt = mb_strlen($seoTitolo); $pxT = seo_pixel($seoTitolo, 11.0);
    $v('titolo_lunghezza', $lt === 0 ? 'no' : (($lt >= 30 && $lt <= 60 && $pxT <= 580) ? 'ok' : 'attenzione'),
        $lt === 0 ? 'Manca il titolo.' : "Titolo per Google: $lt caratteri, circa $pxT px" . ($pxT > 580 ? ' (Google taglia intorno ai 580 px).' : ($lt < 30 ? ' (corto: sotto i 30 caratteri).' : '.')), 6);
    $ld = mb_strlen($descrizione); $pxD = seo_pixel($descrizione, 7.0);
    // 2.61.0: le stesse soglie della Tabella SEO (da 70 a 160 caratteri, includes/seo-tabella.php); prima qui da 120 a 160.
    $dMin = defined('SEO_TABELLA_DESCR_MIN') ? SEO_TABELLA_DESCR_MIN : 70; $dMax = defined('SEO_TABELLA_DESCR_MAX') ? SEO_TABELLA_DESCR_MAX : 160;
    $v('descrizione_lunghezza', $ld === 0 ? 'no' : (($ld >= $dMin && $ld <= $dMax) ? 'ok' : 'attenzione'),
        $ld === 0 ? 'Manca la descrizione per Google: lo snippet lo decide Google.' : "Descrizione: $ld caratteri, circa $pxD px" . ($ld > $dMax ? " (sopra i $dMax Google taglia)." : ($ld < $dMin ? " (sotto i $dMin: c'è spazio per dire di più)." : '.')), 6);

    // Immagini
    $v('immagine', $immagine === '' ? 'no' : ($alt === '' ? 'attenzione' : 'ok'), $immagine === '' ? 'Manca l\'immagine in evidenza.' : ($alt === '' ? 'Immagine in evidenza senza testo alternativo (alt).' : 'Immagine in evidenza con testo alternativo.'), 6);
    preg_match_all('~<img\b[^>]*>~i', $html, $imgs);
    $senzaAlt = 0;
    foreach ($imgs[0] as $im) if (!preg_match('/\balt\s*=\s*["\'][^"\']+["\']/i', $im)) $senzaAlt++;
    $v('img_alt', !count($imgs[0]) ? 'attenzione' : ($senzaAlt ? 'attenzione' : 'ok'), !count($imgs[0]) ? 'Nel testo non ci sono immagini.' : ($senzaAlt ? "$senzaAlt immagini nel testo senza alt su " . count($imgs[0]) . '.' : count($imgs[0]) . ' immagini nel testo, tutte con alt.'), 4);

    // Link
    preg_match_all('~<a\b[^>]*href\s*=\s*["\']([^"\']+)["\']~i', $html, $links);
    $interni = 0; $esterni = 0;
    foreach ($links[1] as $u) {
        if (str_starts_with($u, '#') || str_starts_with($u, 'mailto:') || str_starts_with($u, 'tel:')) continue;
        if (!preg_match('~^https?://~', $u) || str_contains($u, (string)parse_url(SITO_URL, PHP_URL_HOST))) $interni++; else $esterni++;
    }
    // 2.29.0: i link interni suggeriti (includes/seo-link.php). Con dei suggerimenti la riga dice quante pagine parlano di X e
    // diventa verde quando almeno una delle suggerite è già collegata; senza suggerimenti il testo resta quello di prima.
    $sug = seo_link_suggeriti((string)($c['tipo_contenuto'] ?? ''), (int)($c['id'] ?? 0), $html, $kw, $titolo, $slug);
    if ($sug['voci']) {
        $nSug = count($sug['voci']);
        $v('link_interni', ($interni >= 2 || $sug['collegati'] > 0) ? 'ok' : ($interni === 1 ? 'attenzione' : 'no'),
            "Collegamenti interni: $interni nel testo; " . ($sug['da_collegare'] > 0 ? ($nSug === 1 ? 'una pagina parla' : "$nSug pagine parlano") . ' di «' . $sug['parola'] . '», ' . ($sug['collegati'] > 0 ? $sug['collegati'] . ' già collegat' . ($sug['collegati'] === 1 ? 'a' : 'e') . ', collega le altre.' : ($nSug === 1 ? 'collegala.' : 'collegale.')) : ($nSug === 1 ? 'la pagina che parla' : "le $nSug pagine che parlano") . ' di «' . $sug['parola'] . '» ' . ($nSug === 1 ? 'è già collegata.' : 'sono già collegate.')), 6);
    } else {
        $v('link_interni', $interni >= 2 ? 'ok' : ($interni === 1 ? 'attenzione' : 'no'), "$interni link interni (almeno 2).", 6);
    }
    $v('link_esterni', $esterni >= 1 ? 'ok' : 'attenzione', $esterni ? "$esterni link esterni (le fonti)." : 'Nessun link esterno: le fonti dei numeri vanno linkate.', 4);

    // Lunghezza
    $soglia = $pillar ? 3500 : 1000;
    $v('lunghezza', $nParole >= $soglia ? 'ok' : ($nParole >= $soglia * 0.6 ? 'attenzione' : 'no'), "$nParole parole" . ($pillar ? ' (pillar: minimo 3500).' : ' (consigliate almeno 1000).'), 8);

    // Leggibilità: frasi lunghe e paragrafi lunghi
    $frasi = preg_split('/(?<=[.!?])\s+/u', $testo, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $mediaFrase = $frasi ? $nParole / count($frasi) : 0;
    $lunghe = count(array_filter($frasi, fn($f) => count(seo_parole($f)) > 30));
    $percLunghe = $frasi ? round($lunghe / count($frasi) * 100) : 0;
    $v('leggibilita', $mediaFrase <= 20 && $percLunghe <= 15 ? 'ok' : ($mediaFrase <= 25 && $percLunghe <= 25 ? 'attenzione' : 'no'), 'Frasi di ' . round($mediaFrase) . " parole in media, $percLunghe% sopra le 30 parole.", 6);
    $paragrafiLunghi = count(array_filter($paragrafi, fn($p) => count(seo_parole($p)) > 150));
    $v('paragrafi', $paragrafiLunghi === 0 ? 'ok' : ($paragrafiLunghi <= 2 ? 'attenzione' : 'no'), $paragrafiLunghi ? "$paragrafiLunghi paragrafi sopra le 150 parole." : 'Nessun paragrafo sopra le 150 parole.', 3);
    $trattini = preg_match_all('/\x{2014}|\x{2013}/u', $testo . ' ' . $titolo . ' ' . $descrizione);
    $v('trattini', $trattini ? 'no' : 'ok', $trattini ? "$trattini trattini lunghi: la regola del sito li vieta." : 'Nessun trattino lungo.', 3);

    // AEO: risposta diretta in cima, In breve, domande frequenti
    $nPrimo = count(seo_parole($primo));
    $max = (int)($cfg['parole_primo_paragrafo'] ?: 60);
    $v('primo_paragrafo', $nPrimo === 0 ? 'no' : ($nPrimo <= $max ? 'ok' : 'attenzione'), $nPrimo === 0 ? 'Testo vuoto.' : "Primo paragrafo di $nPrimo parole (massimo $max per una risposta diretta).", 4);
    $nTldr = count(seo_parole($tldr));
    $v('tldr', $nTldr === 0 ? 'no' : (($nTldr >= (int)$cfg['tldr_min'] && $nTldr <= (int)$cfg['tldr_max'] + 10) ? 'ok' : 'attenzione'), $nTldr === 0 ? 'Manca "In breve" (la risposta diretta per motori e IA).' : "\"In breve\" di $nTldr parole (da {$cfg['tldr_min']} a {$cfg['tldr_max']}).", 5);
    $v('faq', count($faq) >= 3 ? 'ok' : (count($faq) ? 'attenzione' : 'no'), count($faq) ? count($faq) . ' domande frequenti (FAQPage).' : 'Nessuna domanda frequente: senza, niente FAQPage nei dati strutturati.', 4);

    $totale = 0; $preso = 0.0;
    foreach ($voci as $x) { $totale += $x['peso']; $preso += $x['stato'] === 'ok' ? $x['peso'] : ($x['stato'] === 'attenzione' ? $x['peso'] / 2 : 0); }
    $punteggio = $totale ? (int)round($preso / $totale * 100) : 0;
    return ['punteggio' => $punteggio, 'colore' => $punteggio >= 80 ? 'verde' : ($punteggio >= 50 ? 'giallo' : 'rosso'), 'voci' => $voci,
        'parole' => $nParole, 'keyword' => $kw, 'titolo_px' => $pxT, 'descrizione_px' => $pxD, 'ok' => count(array_filter($voci, fn($x) => $x['stato'] === 'ok')), 'totale' => count($voci),
        'suggeriti' => $sug]; // 2.29.0: i link interni suggeriti (parola, voci, collegati, da_collegare)
}
