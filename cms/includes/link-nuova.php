<?php
/**
 * 3.16.0: "Apri in una nuova scheda", ovunque si scrive un link (manuale tecnico, capitolo 109).
 *
 * Una spunta accanto a ogni campo link. Accesa, il link esce con target="_blank", con "noopener" aggiunto al rel che c'è
 * (me, nofollow, sponsored restano) e con un testo nascosto per i lettori di schermo, " (si apre in una nuova scheda)".
 * Spenta (come arriva a chi aggiorna), il link esce identico al byte a prima. target è sempre il valore fisso "_blank":
 * dall'utente arriva solo un sì o un no.
 *
 * Nell'editor visuale il lavoro sta in due punti, non in ogni widget:
 *  - link_nuova_campi(): nelle definizioni dei widget, accanto a ogni campo link scritto come testo (link, url, pulsante_link...)
 *    mette la spunta "<nome>_nuova" (per "link" il nome è "nuova", come nei Pulsanti), anche nelle voci degli elenchi. I campi
 *    di tipo 'link' ({url, nuova, nofollow}) la spunta l'avevano già. Restano fuori i campi che non diventano un link
 *    cliccabile (un video da incorporare, l'indirizzo da condividere, le pagine dopo un pagamento: LINK_NUOVA_FUORI).
 *  - link_nuova_widget(): dopo il disegno del widget, le <a> che puntano a un link con la spunta prendono gli attributi e il
 *    testo nascosto. Così vale anche per i widget che la spunta la salvavano ma non la usavano.
 */

/** Il testo nascosto per i lettori di schermo, dentro il link. pl-nascosto-vista sta in sito.css. */
const LINK_NUOVA_AVVISO = '<span class="pl-nascosto-vista"> (si apre in una nuova scheda)</span>';

/** I campi con un nome da link che non diventano un link cliccabile: niente spunta. tipo => [campi], '*' per tutti i widget. */
const LINK_NUOVA_FUORI = [
    '*' => ['wn_varianti'], // le varianti per chi arriva (3.0.0): prendono la spunta del link di sempre
    'video' => ['url'], 'video_capitoli' => ['url'], 'condividi' => ['url'],
    'paga_paypal' => ['ritorno_link', 'annulla_link'], // pagine dove il servizio di pagamento rimanda, non link
    'social' => ['voci.link'], 'biglietto_visita' => ['social.url'], // i profili social si aprono già sempre in una nuova scheda
];

/** I campi link con un nome diverso dal solito (link, url, href in fondo al nome) che prendono la spunta. */
const LINK_NUOVA_IN_PIU = [
    'chi_ha_scritto' => ['link_pagina', 'profili.indirizzo'],
    'contenuto_esterno' => ['link_privacy'],
    'biglietto_visita' => ['sito'],
];

/** target e rel per un link: con $nuova spento, niente (il link resta com'era). $rel: quello che il link ha già (me, nofollow). */
function link_nuova_attr(bool $nuova, string $rel = ''): string {
    if (!$nuova) return $rel !== '' ? ' rel="' . h($rel) . '"' : '';
    $r = preg_split('/\s+/', trim($rel)) ?: [];
    if (!in_array('noopener', $r, true)) $r[] = 'noopener';
    return ' target="_blank" rel="' . h(trim(implode(' ', array_filter($r)))) . '"';
}

/** Il testo nascosto, solo con la spunta. */
function link_nuova_avviso(bool $nuova): string {
    return $nuova ? LINK_NUOVA_AVVISO : '';
}

/** Il nome della spunta di un campo link: "nuova" per "link", "<nome>_nuova" per gli altri. */
function link_nuova_nome(string $campo): string {
    return $campo === 'link' ? 'nuova' : $campo . '_nuova';
}

/** Un campo testo che è un link (stesso criterio del pulsante "Scegli dal sito" in admin/assets/editor/nucleo.js). */
function link_nuova_e_link(string $tipo, string $percorso, array $c): bool {
    if (($c['tipo'] ?? '') !== 'testo') return false;
    $nome = (string)($c['nome'] ?? '');
    foreach ([LINK_NUOVA_FUORI['*'], LINK_NUOVA_FUORI[$tipo] ?? []] as $fuori) {
        foreach ($fuori as $f) if ($f === $percorso . $nome || str_starts_with($percorso, $f . '.')) return false;
    }
    return preg_match('/(^|_)(link|url|href)$/', $nome) || in_array($percorso . $nome, LINK_NUOVA_IN_PIU[$tipo] ?? [], true);
}

/**
 * Le definizioni di un widget con le spunte: dopo ogni campo link scritto come testo, la spunta "Apri in una nuova scheda"
 * (stessa scheda, sezione e condizione del campo). Una spunta che c'è già (i Pulsanti, l'Elenco con icone) si usa com'è.
 * 'nuova_di' dice di quale campo è la spunta: lo legge link_nuova_widget().
 */
function link_nuova_campi(string $tipo, array $controlli, string $percorso = ''): array {
    $nomi = array_column($controlli, 'nome');
    $out = [];
    foreach ($controlli as $c) {
        if (($c['tipo'] ?? '') === 'ripetitore' && !empty($c['campi']) && !in_array($percorso . ($c['nome'] ?? ''), LINK_NUOVA_FUORI['*'], true)) {
            $c['campi'] = link_nuova_campi($tipo, $c['campi'], $percorso . $c['nome'] . '.');
        }
        // Una spunta che esiste già: si ricorda di quale campo è (e resta dov'è).
        if (($c['tipo'] ?? '') === 'interruttore' && ($c['nome'] ?? '') === 'nuova' && in_array('link', $nomi, true) && empty($c['nuova_di'])) $c['nuova_di'] = 'link';
        $out[] = $c;
        if (!link_nuova_e_link($tipo, $percorso, $c)) continue;
        $n = link_nuova_nome($c['nome']);
        if (in_array($n, $nomi, true)) continue;
        $out[] = ec($n, 'interruttore', 'Apri in una nuova scheda', false, $c['scheda'] ?? 'contenuto',
            array_intersect_key($c, ['sezione' => 1, 'condizione' => 1, 'se' => 1]) + ['nuova_di' => $c['nome']]);
    }
    return $out;
}

/** Le coppie [indirizzo, spunta] di un widget, nell'ordine dei campi e delle voci; $ricco diventa vero se ha un testo formattato. */
function link_nuova_coppie(array $controlli, array $v, array &$coppie, bool &$ricco): void {
    foreach ($controlli as $c) {
        $nome = (string)($c['nome'] ?? '');
        $t = (string)($c['tipo'] ?? '');
        if ($t === 'link') {
            $x = $v[$nome] ?? null;
            if (is_array($x)) $coppie[] = [(string)($x['url'] ?? ''), !empty($x['nuova'])];
        } elseif ($t === 'ricco') {
            $ricco = true;
        } elseif ($t === 'ripetitore' && !empty($c['campi'])) {
            foreach (is_array($v[$nome] ?? null) ? $v[$nome] : [] as $voce) if (is_array($voce)) link_nuova_coppie($c['campi'], $voce, $coppie, $ricco);
        } elseif ($t === 'interruttore' && !empty($c['nuova_di'])) {
            $u = $v[$c['nuova_di']] ?? '';
            if (is_string($u)) $coppie[] = [$u, !empty($v[$nome])];
        }
    }
}

/** Un link <a ...>...</a> con target, rel e il testo nascosto (quello che manca). $m: [tutto, attributi, dentro]. */
function link_nuova_a(array $m): string {
    $attr = $m[1];
    if (!preg_match('/\starget\s*=/i', $attr)) $attr .= ' target="_blank"';
    if (preg_match('/\srel\s*=\s*"([^"]*)"/i', $attr, $r)) {
        $parti = preg_split('/\s+/', trim($r[1])) ?: [];
        if (!in_array('noopener', $parti, true)) $attr = str_replace($r[0], ' rel="' . trim($r[1] . ' noopener') . '"', $attr);
    } else {
        $attr .= ' rel="noopener"';
    }
    $dentro = stripos($m[2], 'nuova scheda') === false ? $m[2] . LINK_NUOVA_AVVISO : $m[2];
    return '<a' . $attr . '>' . $dentro . '</a>';
}

/** I link di un testo formattato che si aprono in una nuova scheda (target="_blank") prendono il testo nascosto. */
function link_nuova_ricco(string $html): string {
    if (stripos($html, '_blank') === false) return $html;
    return preg_replace_callback('~<a\b([^>]*)>(.*?)</a>~is', fn($m) => preg_match('/\starget\s*=\s*"_blank"/i', $m[1]) ? link_nuova_a($m) : $m[0], $html) ?? $html;
}

/** L'indirizzo di un href come lo scrive il widget, per confrontarlo con quello salvato (senza la cartella del sito). */
function link_nuova_chiavi(string $href): array {
    $u = html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $k = [$u];
    $base = function_exists('cms_base') ? cms_base() : '';
    if ($base !== '' && str_starts_with($u, $base . '/')) $k[] = substr($u, strlen($base));
    return $k;
}

/**
 * Il disegno di un widget con le spunte applicate. Senza nessuna spunta accesa (e senza link già in una nuova scheda in un
 * testo formattato) torna com'è, al byte. Un indirizzo con la spunta vale per le <a> che puntano lì; se lo stesso indirizzo
 * compare in più voci con spunte diverse, le <a> prendono le spunte nell'ordine delle voci.
 */
function link_nuova_widget(string $tipo, array $v, string $html): string {
    $def = function_exists('editor_definizioni') ? (editor_definizioni()[$tipo]['controlli'] ?? []) : [];
    if (!$def || stripos($html, '<a') === false) return $html;
    $coppie = [];
    $ricco = false;
    link_nuova_coppie($def, $v, $coppie, $ricco);
    $mappa = [];
    $qualcuna = false;
    foreach ($coppie as [$u, $f]) {
        $u = trim($u);
        if ($u === '' || $u === '#') continue;
        $mappa[$u][] = $f;
        $qualcuna = $qualcuna || $f;
    }
    if (!$qualcuna && !($ricco && stripos($html, '_blank') !== false)) return $html;
    foreach ($mappa as $u => $flag) if (!in_array(true, $flag, true)) unset($mappa[$u]);
    $uguali = [];
    foreach ($mappa as $u => $flag) $uguali[$u] = count(array_unique($flag)) === 1;
    return preg_replace_callback('~<a\b([^>]*)>(.*?)</a>~is', function ($m) use (&$mappa, $uguali, $ricco) {
        $flag = null;
        if (preg_match('/\shref\s*=\s*"([^"]*)"/i', $m[1], $hr)) {
            foreach (link_nuova_chiavi($hr[1]) as $k) {
                if (!isset($mappa[$k])) continue;
                $flag = $uguali[$k] ? $mappa[$k][0] : (count($mappa[$k]) > 1 ? array_shift($mappa[$k]) : $mappa[$k][0]);
                break;
            }
        }
        if ($flag === true) return link_nuova_a($m);
        // Un link di un testo formattato già con target="_blank": il testo nascosto per i lettori di schermo.
        if ($flag === null && $ricco && preg_match('/\starget\s*=\s*"_blank"/i', $m[1])) return link_nuova_a($m);
        return $m[0];
    }, $html) ?? $html;
}
