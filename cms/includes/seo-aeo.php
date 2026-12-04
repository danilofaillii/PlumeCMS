<?php
/**
 * 2.65.0, versione D del piano SEO ("AEO misurata"): quello che serve alle intelligenze artificiali per leggere, capire e
 * citare il sito. Manuale tecnico, capitolo 66.
 *
 *  - llms-full.txt completo: pagine indicizzabili (servizi, prezzi, domande frequenti) e sedi con indirizzo e orari, non solo
 *    gli articoli, con il robots per tipo (proposta 16);
 *  - la versione in testo semplice (Markdown) di ogni pagina indicizzabile, all'indirizzo della pagina con ?formato=md e
 *    annunciata nella testa con <link rel="alternate" type="text/markdown"> (proposta 16);
 *  - i consigli di citabilità del controllo del testo e "In breve" anche nelle pagine dell'editor (proposta 19);
 *  - "Chi sei sul web": nome legale, Partita IVA e profili ufficiali in legalName, vatID e sameAs (proposta 20);
 *  - i video del widget Video come VideoObject e nella sitemap (proposta 9).
 *
 * Le funzioni qui si chiamano da altri file sempre con function_exists (un aggiornamento applicato a metà non rompe niente).
 */

/** Le parole che fanno di una frase una definizione ("Il CRM è...", "si intende", "significa"). */
const SEO_AEO_DEFINIZIONE = '/\b(è|sono|significa|significano|si intende|si intendono|vuol dire|consiste|consistono|indica|indicano)\b/u';

/** I profili ufficiali di "Chi sei sul web": chiave della configurazione => [nome nel pannello, esempio, host ammessi o vuoto]. */
const SEO_AEO_PROFILI = [
    'p_linkedin' => ['LinkedIn', 'https://www.linkedin.com/company/...', ['linkedin.com']],
    'p_facebook' => ['Facebook', 'https://www.facebook.com/...', ['facebook.com', 'fb.com']],
    'p_instagram' => ['Instagram', 'https://www.instagram.com/...', ['instagram.com']],
    'p_youtube' => ['YouTube', 'https://www.youtube.com/@...', ['youtube.com']],
    'p_wikidata' => ['Wikidata', 'https://www.wikidata.org/wiki/Q...', ['wikidata.org']],
    'p_google' => ['Profilo dell\'attività su Google', 'https://maps.app.goo.gl/...', ['google.com', 'goo.gl', 'g.page']],
    'p_ordine' => ['Albo o ordine professionale', 'https://www.ordine.../iscritti/...', []],
    'p_camera' => ['Camera di commercio o registro delle imprese', 'https://www.registroimprese.it/...', []],
];

// ------------------------------------------------------------
// Testo semplice (Markdown) di una pagina
// ------------------------------------------------------------

/** Un indirizzo del sito, assoluto. Lascia com'è un indirizzo esterno, mailto e tel. */
function seo_aeo_assoluto(string $u): string {
    $u = trim(html_entity_decode($u, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($u === '' || $u[0] === '#') return '';
    if (preg_match('~^(https?:|mailto:|tel:)~i', $u)) return $u;
    if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $u)) return ''; // javascript:, data: e simili non escono
    if (str_starts_with($u, '//')) return 'https:' . $u;
    if ($u[0] !== '/') return '';
    $base = function_exists('cms_sito_base') ? cms_sito_base() : '';
    if ($base !== '' && ($u === $base || str_starts_with($u, $base . '/'))) $u = substr($u, strlen($base)) ?: '/';
    return SITO_URL . $u;
}

/** Testo pulito per il Markdown: spazi uniti, niente caratteri che rompono una riga; il < scritto come testo diventa &lt; (mai un tag). */
function seo_aeo_riga(string $t): string {
    return str_replace('<', '&lt;', trim((string)preg_replace('/\s+/u', ' ', html_entity_decode($t, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
}

/**
 * Da HTML a Markdown, senza librerie: titoli, paragrafi, elenchi, link, grassetti, citazioni, tabelle, domande dei riquadri
 * apribili (summary). Script, stili, moduli e disegni SVG non escono. Con DOMDocument (quasi sempre presente); senza, un
 * testo semplice con i titoli, come llms-full.txt di prima.
 */
function seo_aeo_md_da_html(string $html): string {
    $html = (string)preg_replace('~<(script|style|noscript|svg|form|template|iframe|canvas|select|textarea|button)\b[\s\S]*?</\1\s*>~i', ' ', $html);
    $html = (string)preg_replace('~<!--[\s\S]*?-->~', '', $html);
    if (!class_exists('DOMDocument')) {
        $h = (string)preg_replace('~</(p|h[1-6]|li|div|blockquote|tr|summary)>~i', "\n", $html);
        $h = (string)preg_replace_callback('~<h([1-6])[^>]*>~i', fn($m) => "\n" . str_repeat('#', (int)$m[1]) . ' ', $h);
        $t = str_replace('<', '&lt;', html_entity_decode(strip_tags($h), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        return trim((string)preg_replace("/\n{3,}/", "\n\n", (string)preg_replace('/[ \t]+/', ' ', $t)));
    }
    $doc = new DOMDocument();
    $prima = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="pl-md">' . $html . '</div>', LIBXML_NONET | LIBXML_COMPACT);
    libxml_clear_errors();
    libxml_use_internal_errors($prima);
    $radice = $doc->getElementById('pl-md');
    if (!$radice) return '';
    $out = seo_aeo_md_nodo($radice, 0);
    $out = (string)preg_replace("/[ \t]+\n/", "\n", $out);
    return trim((string)preg_replace("/\n{3,}/", "\n\n", $out));
}

/** Il Markdown di un nodo e dei suoi figli. $lista = profondità dell'elenco in cui sta. */
function seo_aeo_md_nodo(DOMNode $n, int $lista): string {
    $out = '';
    foreach ($n->childNodes as $c) {
        if ($c instanceof DOMText) { $out .= str_replace('<', '&lt;', (string)preg_replace('/\s+/u', ' ', $c->wholeText)); continue; }
        if (!$c instanceof DOMElement) continue;
        $tag = strtolower($c->tagName);
        if ($c->hasAttribute('hidden') || $c->getAttribute('aria-hidden') === 'true') continue;
        switch ($tag) {
            case 'h1': case 'h2': case 'h3': case 'h4': case 'h5': case 'h6':
                $t = seo_aeo_riga($c->textContent);
                if ($t !== '') $out .= "\n\n" . str_repeat('#', (int)$tag[1]) . ' ' . $t . "\n\n";
                break;
            case 'p': case 'div': case 'section': case 'article': case 'header': case 'footer': case 'main': case 'aside': case 'figure': case 'details': case 'nav':
                $out .= "\n\n" . seo_aeo_md_nodo($c, $lista) . "\n\n";
                break;
            case 'summary':
                $t = seo_aeo_riga($c->textContent);
                if ($t !== '') $out .= "\n\n**" . $t . "**\n\n";
                break;
            case 'br': $out .= "  \n"; break;
            case 'hr': $out .= "\n\n---\n\n"; break;
            case 'strong': case 'b':
                $t = trim(seo_aeo_md_nodo($c, $lista));
                $out .= $t !== '' ? '**' . $t . '**' : '';
                break;
            case 'em': case 'i':
                $t = trim(seo_aeo_md_nodo($c, $lista));
                $out .= $t !== '' ? '*' . $t . '*' : '';
                break;
            case 'a':
                $t = trim(seo_aeo_md_nodo($c, $lista));
                $u = seo_aeo_assoluto($c->getAttribute('href'));
                $out .= ($u !== '' && $t !== '') ? '[' . str_replace(['[', ']'], ['(', ')'], $t) . '](' . str_replace([' ', ')'], ['%20', '%29'], $u) . ')' : $t;
                break;
            case 'img':
                $alt = seo_aeo_riga($c->getAttribute('alt'));
                $u = seo_aeo_assoluto($c->getAttribute('src'));
                if ($alt !== '' && $u !== '') $out .= '![' . str_replace(['[', ']'], ['(', ')'], $alt) . '](' . str_replace([' ', ')'], ['%20', '%29'], $u) . ')';
                break;
            case 'ul': case 'ol':
                $i = 0;
                $righe = '';
                foreach ($c->childNodes as $li) {
                    if (!$li instanceof DOMElement || strtolower($li->tagName) !== 'li') continue;
                    $t = trim((string)preg_replace("/\n{2,}/", "\n", seo_aeo_md_nodo($li, $lista + 1)));
                    if ($t === '') continue;
                    $segno = $tag === 'ol' ? (++$i) . '.' : '-';
                    $righe .= str_repeat('  ', $lista) . $segno . ' ' . str_replace("\n", "\n" . str_repeat('  ', $lista + 1), $t) . "\n";
                }
                $out .= "\n\n" . $righe . "\n";
                break;
            case 'blockquote':
                $t = trim(seo_aeo_md_nodo($c, $lista));
                if ($t !== '') $out .= "\n\n> " . str_replace("\n", "\n> ", (string)preg_replace("/\n{2,}/", "\n", $t)) . "\n\n";
                break;
            case 'table':
                $out .= "\n\n" . seo_aeo_md_tabella($c) . "\n\n";
                break;
            default:
                $out .= seo_aeo_md_nodo($c, $lista);
        }
    }
    return $out;
}

/** Una tabella in Markdown: la prima riga fa da intestazione. */
function seo_aeo_md_tabella(DOMElement $t): string {
    $righe = [];
    foreach ($t->getElementsByTagName('tr') as $tr) {
        $celle = [];
        foreach ($tr->childNodes as $td) if ($td instanceof DOMElement && in_array(strtolower($td->tagName), ['td', 'th'], true)) $celle[] = str_replace('|', '/', seo_aeo_riga($td->textContent));
        if ($celle) $righe[] = $celle;
    }
    if (!$righe) return '';
    $n = max(array_map('count', $righe));
    $riga = fn(array $c) => '| ' . implode(' | ', array_pad($c, $n, '')) . ' |';
    $out = [$riga($righe[0]), '|' . str_repeat(' --- |', $n)];
    foreach (array_slice($righe, 1) as $r) $out[] = $riga($r);
    return implode("\n", $out);
}

/** L'interruttore della versione in testo semplice (SEO e AEO > Schema e AEO, riquadro llms.txt). Acceso di partenza. */
function seo_aeo_markdown_acceso(): bool {
    return function_exists('seo_cfg') && !empty(seo_cfg()['llms']['markdown'] ?? 1);
}

/**
 * Un contenuto si può dare in testo semplice? Solo se è fra quelli di llms.txt (pubblicati, mai i "solo per i membri"
 * dell'Area riservata), non rimandato altrove e indicizzabile con le regole del pannello (scheda e robots per tipo).
 */
function seo_aeo_md_ammesso(array $c): bool {
    if (!seo_aeo_markdown_acceso() || !empty($c['rediretto']) || !in_array($c['tipo'] ?? '', ['post', 'page', 'glossario'], true)) return false;
    $rob = function_exists('seo_robots_effettivo') ? seo_robots_effettivo($c) : (string)($c['seo']['robots'] ?? 'index');
    if ($rob !== 'index') return false;
    static $ammessi = null;
    if ($ammessi === null) {
        $ammessi = [];
        foreach (sito_contenuti_elenco('llms') as $x) $ammessi[$x['percorso']] = true;
    }
    return isset($ammessi[$c['percorso']]);
}

/** L'indirizzo della versione in testo semplice di un percorso del sito. */
function seo_aeo_md_url(string $percorso): string {
    return SITO_URL . $percorso . '?formato=md';
}

/** La riga per la testa della pagina HTML: annuncia la versione in testo semplice. */
function seo_aeo_md_link(string $percorso): string {
    return '<link rel="alternate" type="text/markdown" href="' . h(seo_aeo_md_url($percorso)) . '" title="Testo semplice">';
}

/**
 * La pagina in Markdown: titolo, In breve, testo, domande frequenti e in fondo indirizzo e date. $titoloHome per la home
 * (il titolo della home è il nome del sito).
 */
function seo_aeo_md_pagina(array $c): string {
    $html = sito_html_contenuto($c);
    $faq = (array)($c['faq'] ?? []);
    if (!empty($c['editor']) && isset($c['editor_disegno'][2])) $faq = array_merge($faq, (array)$c['editor_disegno'][2]);
    $corpo = seo_aeo_md_da_html($html);
    $titolo = seo_aeo_riga((string)($c['percorso'] === '/' ? cms_impostazione('home_titolo', $c['titolo']) : $c['titolo']));
    $out = [];
    if (!preg_match('/^# /m', $corpo)) $out[] = '# ' . $titolo;
    $tldr = seo_aeo_riga((string)($c['tldr'] ?? ''));
    if ($tldr !== '') { $out[] = ''; $out[] = '> In breve: ' . $tldr; }
    $out[] = '';
    $out[] = $corpo;
    $visteFaq = [];
    $righeFaq = [];
    foreach ($faq as $f) {
        $d = seo_aeo_riga((string)($f['domanda'] ?? ''));
        $r = seo_aeo_riga(strip_tags((string)($f['risposta'] ?? '')));
        if ($d === '' || $r === '' || isset($visteFaq[$d]) || str_contains($corpo, $d)) continue;
        $visteFaq[$d] = true;
        $righeFaq[] = '### ' . $d;
        $righeFaq[] = '';
        $righeFaq[] = $r;
        $righeFaq[] = '';
    }
    if ($righeFaq) { $out[] = ''; $out[] = '## Domande frequenti'; $out[] = ''; array_push($out, ...$righeFaq); }
    $out[] = '';
    $out[] = '---';
    $out[] = 'Indirizzo: ' . SITO_URL . $c['percorso'];
    if (($c['data'] ?? '') !== '' && ($c['tipo'] ?? '') === 'post') $out[] = 'Pubblicato: ' . substr((string)$c['data'], 0, 10);
    if (($c['modificato'] ?? '') !== '') $out[] = 'Aggiornato: ' . substr((string)$c['modificato'], 0, 10);
    $out[] = 'Fonte: ' . SITO_NOME;
    return trim(implode("\n", $out)) . "\n";
}

// ------------------------------------------------------------
// llms-full.txt completo (proposta 16)
// ------------------------------------------------------------

/** Le sedi con indirizzo, telefono e orari, in testo semplice (per llms-full.txt). Vuoto senza sedi. */
function seo_aeo_sedi_testo(): array {
    if (!function_exists('sedi_tutte')) return [];
    $giorni = ['lun' => 'lunedì', 'mar' => 'martedì', 'mer' => 'mercoledì', 'gio' => 'giovedì', 'ven' => 'venerdì', 'sab' => 'sabato', 'dom' => 'domenica'];
    $out = [];
    foreach (sedi_tutte() as $s) {
        $out[] = '## ' . seo_aeo_riga((string)$s['nome']);
        $ind = function_exists('sedi_indirizzo_testo') ? sedi_indirizzo_testo($s, true) : trim($s['via'] . ', ' . $s['cap'] . ' ' . $s['citta']);
        if (trim($ind, ' ,') !== '') $out[] = 'Indirizzo: ' . seo_aeo_riga($ind);
        if ($s['telefono'] !== '') $out[] = 'Telefono: ' . $s['telefono'];
        if ($s['email'] !== '') $out[] = 'Email: ' . $s['email'];
        if (function_exists('sedi_url_pagina') && ($u = sedi_url_pagina($s)) !== '') $out[] = 'Pagina: ' . (str_starts_with($u, 'http') ? $u : SITO_URL . $u);
        $orari = [];
        foreach ($giorni as $g => $nome) if (trim((string)($s['orari'][$g] ?? '')) !== '') $orari[] = $nome . ' ' . $s['orari'][$g];
        if ($orari) $out[] = 'Orari: ' . implode('; ', $orari);
        if (!empty($s['zona'])) $out[] = 'Zona servita: ' . implode(', ', array_map(fn($z) => is_array($z) ? (string)($z['nome'] ?? '') : (string)$z, $s['zona']));
        if ($s['descrizione'] !== '') $out[] = seo_aeo_riga($s['descrizione']);
        $out[] = '';
    }
    return $out;
}

/**
 * llms-full.txt (2.65.0): l'indice di llms.txt, poi il testo intero delle pagine indicizzabili (la home per prima), delle sedi
 * e degli articoli (prima i pillar), con il robots per tipo del pannello (P7). Fino alla 2.64.0 c'erano solo gli articoli:
 * servizi, prezzi e domande frequenti restavano fuori.
 */
function seo_aeo_llms_full(): string {
    $out = [seo_llms(), '', '---', '', '# Testi completi', ''];
    $tutti = array_values(array_filter(sito_contenuti_elenco('llms'), fn($c) => !$c['rediretto'] && in_array($c['tipo'], ['post', 'page'], true) && seo_robots_effettivo($c) === 'index'
        && ($c['tipo'] !== 'page' || (string)($c['riga']['status'] ?? 'published') === 'published')));
    $pagine = array_values(array_filter($tutti, fn($c) => $c['tipo'] === 'page'));
    usort($pagine, fn($a, $b) => [$a['percorso'] !== '/', (int)($a['riga']['id'] ?? 0)] <=> [$b['percorso'] !== '/', (int)($b['riga']['id'] ?? 0)]);
    // con migliaia di pagine per zona, nel testo completo solo le pagine normali (le zone sono già nell'indice, raggruppate)
    if (function_exists('zone_di_pagina') && count($pagine) > 60) $pagine = array_values(array_filter($pagine, fn($c) => !zone_di_pagina((int)($c['riga']['id'] ?? 0))));
    $articoli = array_values(array_filter($tutti, fn($c) => $c['tipo'] === 'post'));
    usort($articoli, fn($a, $b) => ($b['pillar'] <=> $a['pillar']) ?: strcmp($b['data'], $a['data']));
    $blocco = function (array $c) use (&$out) {
        $testo = seo_aeo_md_da_html(sito_html_contenuto($c));
        $out[] = '## ' . seo_aeo_riga((string)($c['percorso'] === '/' ? cms_impostazione('home_titolo', $c['titolo']) : $c['titolo']));
        $out[] = 'Indirizzo: ' . SITO_URL . $c['percorso'] . ($c['tipo'] === 'post' ? ' | Pubblicato: ' . substr($c['data'], 0, 10) : '') . ' | Aggiornato: ' . substr((string)$c['modificato'], 0, 10);
        if ($c['tldr'] !== '') $out[] = 'In breve: ' . seo_aeo_riga($c['tldr']);
        $out[] = '';
        // i titoli del testo scendono di un livello: "## Titolo" della pagina resta il più alto
        $out[] = (string)preg_replace_callback('/^(#{1,6}) /m', fn($m) => str_repeat('#', min(6, strlen($m[1]) + 2)) . ' ', $testo);
        $faq = (array)$c['faq'];
        if (!empty($c['editor']) && isset($c['editor_disegno'][2])) $faq = array_merge($faq, (array)$c['editor_disegno'][2]);
        $faq = array_values(array_filter($faq, fn($f) => !str_contains($testo, seo_aeo_riga((string)$f['domanda']))));
        if ($faq) {
            $out[] = '';
            $out[] = '### Domande frequenti';
            foreach ($faq as $f) { $out[] = '- ' . seo_aeo_riga((string)$f['domanda']); $out[] = '  ' . seo_aeo_riga(strip_tags((string)$f['risposta'])); }
        }
        $out[] = '';
    };
    if ($pagine) { $out[] = '# Pagine'; $out[] = ''; foreach ($pagine as $c) $blocco($c); }
    $sedi = seo_aeo_sedi_testo();
    if ($sedi) { $out[] = '# Sedi'; $out[] = ''; array_push($out, ...$sedi); }
    if ($articoli) { $out[] = '# Articoli'; $out[] = ''; foreach ($articoli as $c) $blocco($c); }
    return implode("\n", $out);
}

// ------------------------------------------------------------
// Citabilità (proposta 19)
// ------------------------------------------------------------

/**
 * I consigli di citabilità del controllo moderno: sottotitoli a domanda con la risposta subito sotto (40-60 parole), una
 * definizione chiara del tema, un elenco o una tabella nei testi lunghi. Voci con peso 0: sono consigli, il punteggio della
 * 2.64.0 non cambia. Ritorna [[chiave, stato, testo]].
 */
function seo_aeo_citabilita(string $html, string $testo, string $kw, int $nParole): array {
    $voci = [];
    // 1. Sottotitoli a domanda: la risposta è il testo fra il sottotitolo e il prossimo titolo (il primo paragrafo).
    if (preg_match_all('~<h([23])\b[^>]*>([\s\S]*?)</h\1>~i', $html, $hh, PREG_OFFSET_CAPTURE)) {
        $domande = 0; $buone = 0; $prima = '';
        $n = count($hh[0]);
        for ($i = 0; $i < $n; $i++) {
            $t = seo_aeo_riga(strip_tags($hh[2][$i][0]));
            if (!str_ends_with($t, '?')) continue;
            $domande++;
            $da = $hh[0][$i][1] + strlen($hh[0][$i][0]);
            $fine = $i + 1 < $n ? $hh[0][$i + 1][1] : strlen($html);
            $sotto = substr($html, $da, max(0, $fine - $da));
            $par = preg_match('~<p\b[^>]*>([\s\S]*?)</p>~i', $sotto, $pm) ? $pm[1] : $sotto;
            $np = count(preg_split('/\s+/u', trim(seo_aeo_riga(strip_tags($par))), -1, PREG_SPLIT_NO_EMPTY));
            if ($np >= 25 && $np <= 80) $buone++;
            elseif ($prima === '') $prima = '«' . mb_substr($t, 0, 70) . '» (' . $np . ' parole sotto)';
        }
        if ($domande > 0) {
            $voci[] = ['cit_domande', $buone === $domande ? 'ok' : 'attenzione', $buone === $domande
                ? ($domande === 1 ? 'Il sottotitolo a domanda ha la risposta subito sotto: è la frase che le AI citano.' : "I $domande sottotitoli a domanda hanno la risposta subito sotto: sono le frasi che le AI citano.")
                : 'Sottotitoli a domanda: ' . $buone . ' su ' . $domande . ' hanno sotto una risposta di 40-60 parole. Da sistemare: ' . $prima . '. Scrivi subito sotto la risposta breve, poi approfondisci.'];
        } elseif ($nParole >= 300) {
            $voci[] = ['cit_domande', 'attenzione', 'Nessun sottotitolo a domanda: una domanda come sottotitolo, con la risposta in 40-60 parole subito sotto, è la forma che le AI citano più volentieri.'];
        }
    } elseif ($nParole >= 300) {
        $voci[] = ['cit_domande', 'attenzione', 'Nessun sottotitolo: dividi il testo con sottotitoli, meglio se a domanda con la risposta breve subito sotto.'];
    }
    // 2. Una definizione chiara: nelle prime righe una frase che dice cos'è il tema (con la parola chiave, se c'è).
    if ($kw !== '' && $nParole >= 80) {
        $apertura = implode(' ', array_slice(preg_split('/\s+/u', trim($testo), -1, PREG_SPLIT_NO_EMPTY), 0, 120));
        $frasi = preg_split('/(?<=[.!?])\s+/u', $apertura) ?: [];
        $def = false;
        foreach ($frasi as $f) if (function_exists('seo_contiene') ? seo_contiene($f, $kw) && preg_match(SEO_AEO_DEFINIZIONE, mb_strtolower($f)) : false) { $def = true; break; }
        $voci[] = ['cit_definizione', $def ? 'ok' : 'attenzione', $def ? 'Nelle prime righe c\'è una frase che spiega cos\'è «' . $kw . '»: le AI la usano come definizione.'
            : 'Nelle prime righe manca una frase che spieghi cos\'è «' . $kw . '» (per esempio «' . mb_substr($kw, 0, 40) . ' è...»): le AI cercano una definizione chiara da citare.'];
    }
    // 3. Un elenco o una tabella nei testi lunghi: confronti e passi si citano meglio così.
    if ($nParole >= 400) {
        $elenco = preg_match('~<table\b~i', $html) || (preg_match_all('~<li\b~i', $html) >= 3);
        $voci[] = ['cit_elenco', $elenco ? 'ok' : 'attenzione', $elenco ? 'C\'è almeno un elenco o una tabella: passi e confronti si citano meglio così.'
            : 'Nessun elenco e nessuna tabella: se il testo ha passi, caratteristiche o un confronto, mettili in un elenco o in una tabella.'];
    }
    return $voci;
}

/** L'interruttore "In breve anche nelle pagine fatte con l'editor" (SEO e AEO > Schema e AEO). Spento di partenza. */
function seo_aeo_in_breve_editor_acceso(): bool {
    return function_exists('seo_cfg') && !empty(seo_cfg()['aeo']['in_breve_editor'] ?? 0);
}

/**
 * Il riquadro "In breve" in una pagina fatta con l'editor (HTML del disegno, prima del contenitore ed-pagina): subito prima
 * della prima sezione che comincia dopo il titolo principale (h1), quindi sotto l'apertura; in fondo se dopo l'h1 non ci sono
 * altre sezioni; in cima se la pagina non ha un h1. Con l'interruttore spento o senza In breve il disegno resta com'è.
 */
function seo_aeo_in_breve_editor(string $html, string $tldr): string {
    if (!seo_aeo_in_breve_editor_acceso() || trim($tldr) === '' || !function_exists('vista_in_breve') || str_contains($html, 'class="in-breve"')) return $html;
    $box = '<div class="wrap in-breve-editor">' . vista_in_breve(trim($tldr)) . '</div>';
    $h1 = strpos($html, '<h1');
    if ($h1 === false) return $box . $html;
    if (preg_match('~<(?:section|div|header|footer|article|aside|main)\b[^>]*\bclass="ed-sezione ~', $html, $m, PREG_OFFSET_CAPTURE, $h1)) {
        return substr($html, 0, $m[0][1]) . $box . substr($html, $m[0][1]);
    }
    return $html . $box;
}

// ------------------------------------------------------------
// Chi sei sul web (proposta 20)
// ------------------------------------------------------------

/** Una Partita IVA pulita: 11 cifre italiane (anche con IT davanti) o un numero europeo con il prefisso del paese; '' se no. */
function seo_aeo_piva(string $p): string {
    $p = strtoupper((string)preg_replace('/[\s.\-]/', '', $p));
    if (preg_match('/^(IT)?(\d{11})$/', $p, $m)) return 'IT' . $m[2];
    if (preg_match('/^[A-Z]{2}[A-Z0-9]{8,12}$/', $p)) return $p;
    return '';
}

/**
 * Controlla un profilo: solo https://, con il nome di uno degli host ammessi (se ce ne sono), senza spazi né caratteri che
 * rompono l'HTML. Ritorna [valore pulito, errore in parole].
 */
function seo_aeo_profilo_valida(string $chiave, string $u): array {
    $u = trim($u);
    if ($u === '') return ['', ''];
    $nome = SEO_AEO_PROFILI[$chiave][0] ?? 'Profilo';
    if (!preg_match('~^https://[^\s"\'<>]{4,490}$~i', $u) || !filter_var($u, FILTER_VALIDATE_URL)) return ['', $nome . ': scrivi l\'indirizzo intero che comincia con https://, copiato dalla barra del browser.'];
    $host = strtolower((string)parse_url($u, PHP_URL_HOST));
    $ammessi = SEO_AEO_PROFILI[$chiave][2] ?? [];
    if ($ammessi) {
        $ok = false;
        foreach ($ammessi as $a) if ($host === $a || str_ends_with($host, '.' . $a)) { $ok = true; break; }
        if (!$ok) return ['', $nome . ': l\'indirizzo non sembra di ' . $nome . ' (dovrebbe essere su ' . implode(' o ', $ammessi) . ').'];
    }
    return [$u, ''];
}

/** I profili ufficiali salvati, nell'ordine del pannello: [chiave => indirizzo] solo quelli scritti. */
function seo_aeo_profili(array $org): array {
    $out = [];
    foreach (array_keys(SEO_AEO_PROFILI) as $k) if (trim((string)($org[$k] ?? '')) !== '') $out[$k] = trim((string)$org[$k]);
    return $out;
}

/** Quello che manca in "Chi sei sul web", in parole, per l'avviso del pannello. */
function seo_aeo_entita_mancano(array $org): array {
    $m = [];
    if (trim((string)($org['nome_legale'] ?? '')) === '') $m[] = 'il nome legale (la ragione sociale)';
    if (trim((string)($org['piva'] ?? '')) === '') $m[] = 'la Partita IVA';
    $prof = seo_aeo_profili($org);
    if (!$prof && trim((string)($org['sameas'] ?? '')) === '') $m[] = 'almeno un profilo ufficiale (LinkedIn, Facebook, il profilo su Google...)';
    if (trim((string)($org['logo'] ?? '')) === '') $m[] = 'il logo (riquadro Organizzazione)';
    return $m;
}

/**
 * I campi dell'entità per il nodo dell'Organizzazione: legalName, vatID e sameAs (i profili social di sempre più quelli
 * ufficiali, senza doppioni). Senza niente scritto ritorna [] e il nodo resta quello di prima.
 */
function seo_aeo_entita_jsonld(array $org, array $sameAsDiPrima): array {
    $x = [];
    if (trim((string)($org['nome_legale'] ?? '')) !== '') $x['legalName'] = trim((string)$org['nome_legale']);
    if (($p = seo_aeo_piva((string)($org['piva'] ?? ''))) !== '') $x['vatID'] = $p;
    $prof = array_values(seo_aeo_profili($org));
    if ($prof) $x['sameAs'] = array_values(array_unique(array_merge($sameAsDiPrima, $prof)));
    return $x;
}

// ------------------------------------------------------------
// Video (proposta 9)
// ------------------------------------------------------------

/** I dati del video di YouTube o Vimeo dall'indirizzo: [piattaforma, id, indirizzo del lettore, miniatura] o null. */
function seo_video_da_url(string $url): ?array {
    $url = trim($url);
    if ($url !== '' && !preg_match('~^[a-z][a-z0-9+.-]*:~i', $url)) $url = 'https://' . ltrim($url, '/'); // scritto senza https://
    if (preg_match('~^https?://(?:(?:www\.|m\.)?youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $m)) {
        return ['youtube', $m[1], 'https://www.youtube.com/embed/' . $m[1], 'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg'];
    }
    if (preg_match('~^https?://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d{1,15})~i', $url, $m)) return ['vimeo', $m[1], 'https://player.vimeo.com/video/' . $m[1], ''];
    return null;
}

/** "3:25", "1:02:10", "125" (secondi) in durata ISO 8601 (PT3M25S); '' se non si capisce. */
function seo_video_durata(string $d): string {
    $d = trim($d);
    if ($d === '') return '';
    if (preg_match('/^(\d{1,5})$/', $d, $m)) $s = (int)$m[1];
    elseif (preg_match('/^(?:(\d{1,2}):)?(\d{1,2}):(\d{2})$/', $d, $m)) $s = (int)$m[1] * 3600 + (int)$m[2] * 60 + (int)$m[3];
    else return '';
    if ($s <= 0 || $s > 86400) return '';
    return 'PT' . (intdiv($s, 3600) ? intdiv($s, 3600) . 'H' : '') . (intdiv($s % 3600, 60) ? intdiv($s % 3600, 60) . 'M' : '') . ($s % 60 ? ($s % 60) . 'S' : '');
}

/**
 * Il VideoObject di un widget Video (valori dell'editor). Solo con una miniatura (quella di YouTube, o la copertina scelta):
 * senza, Google non mostra il video. Senza @id: lo mette seo_video_completa (da sito_jsonld_unisci) con l'indirizzo della
 * pagina, insieme a nome, data e descrizione mancanti. Null se il video non si riconosce.
 */
function seo_video_nodo(array $v): ?array {
    $d = seo_video_da_url((string)($v['url'] ?? ''));
    if (!$d) return null;
    $cop = trim((string)($v['copertina'] ?? ''));
    $mini = $cop !== '' ? (function_exists('sito_assoluto') && str_starts_with($cop, '/') ? sito_assoluto($cop) : $cop) : $d[3];
    if ($mini === '' || !preg_match('~^https?://~', $mini)) return null;
    $data = trim((string)($v['data_video'] ?? ''));
    return array_filter([
        '@type' => 'VideoObject',
        'name' => trim((string)($v['titolo'] ?? '')), 'description' => trim((string)($v['descrizione_video'] ?? '')),
        'thumbnailUrl' => $mini, 'embedUrl' => $d[2], 'uploadDate' => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data, $md) && checkdate((int)$md[2], (int)$md[3], (int)$md[1]) ? $data : '',
        'duration' => seo_video_durata((string)($v['durata'] ?? '')),
    ], fn($x) => $x !== '');
}

/**
 * Nel grafo della pagina: i VideoObject dei widget (senza @id, con embedUrl) prendono l'@id
 * (indirizzo della pagina#video-...), e il nome, la descrizione e la data della pagina se non li hanno. Senza nome e data
 * il nodo non serve a Google e si toglie.
 */
function seo_video_completa(array $grafo): array {
    $pagina = null;
    foreach ($grafo as $n) if (is_array($n) && in_array($n['@type'] ?? '', ['WebPage', 'CollectionPage', 'ProfilePage'], true)) { $pagina = $n; break; }
    $out = [];
    $visti = [];
    foreach ($grafo as $n) {
        if (!is_array($n) || ($n['@type'] ?? '') !== 'VideoObject' || isset($n['@id']) || !is_string($n['embedUrl'] ?? null)) { $out[] = $n; continue; }
        $url = (string)($pagina['url'] ?? SITO_URL . '/');
        $n['@id'] = $url . '#video-' . substr(md5($n['embedUrl']), 0, 8);
        if (isset($visti[$n['@id']])) continue; // lo stesso video due volte nella pagina: un nodo solo
        $visti[$n['@id']] = true;
        if (($n['name'] ?? '') === '') $n['name'] = (string)($pagina['name'] ?? '');
        if (($n['description'] ?? '') === '') $n['description'] = (string)($pagina['description'] ?? ($n['name'] ?? ''));
        if (($n['uploadDate'] ?? '') === '') $n['uploadDate'] = (string)($pagina['datePublished'] ?? '');
        if ($pagina && isset($pagina['@id'])) $n['isPartOf'] = ['@id' => $pagina['@id']];
        if (($n['name'] ?? '') === '' || ($n['uploadDate'] ?? '') === '') continue;
        $out[] = $n;
    }
    return $out;
}

/** I widget Video di un albero dell'editor, anche dentro le sezioni interne. */
function seo_video_widget_albero(array $nodi): array {
    $out = [];
    foreach ($nodi as $x) {
        if (!is_array($x)) continue;
        if (($x['tipo'] ?? '') === 'video' && is_array($x['impostazioni'] ?? null)) $out[] = $x['impostazioni'];
        if (!empty($x['figli']) && is_array($x['figli'])) array_push($out, ...seo_video_widget_albero($x['figli']));
    }
    return $out;
}

/**
 * I video di un contenuto fatto con l'editor, per la sitemap: [[titolo, descrizione, miniatura, lettore, data]]. Solo i
 * video riconosciuti con una miniatura; titolo e descrizione mancanti presi dalla pagina.
 */
function seo_video_di_contenuto(array $c): array {
    if (empty($c['editor']) || !in_array($c['fonte'] ?? '', ['articles', 'pages'], true)) return [];
    $grezza = sito_campo((string)$c['fonte'], 'struttura', (int)$c['riga']['id']);
    if ($grezza === '' || !str_contains($grezza, '"video"')) return [];
    require_once __DIR__ . '/editor.php';
    $albero = editor_decodifica($grezza);
    if (!$albero) return [];
    $out = [];
    foreach (seo_video_widget_albero($albero['elementi'] ?? []) as $v) {
        if (empty($v['video_google'])) continue;
        $n = seo_video_nodo($v);
        if (!$n) continue;
        $titolo = (string)($n['name'] ?? '') ?: (string)$c['titolo'];
        $descr = (string)($n['description'] ?? '') ?: ((string)($c['seo']['descrizione'] ?? '') ?: ((string)($c['tldr'] ?? '') ?: $titolo));
        $out[] = ['titolo' => mb_substr($titolo, 0, 100), 'descrizione' => mb_substr(seo_aeo_riga($descr), 0, 2048), 'miniatura' => (string)$n['thumbnailUrl'],
            'lettore' => (string)$n['embedUrl'], 'data' => (string)($n['uploadDate'] ?? '')];
    }
    return $out;
}
