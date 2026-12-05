<?php
/**
 * 3.1.0 (accessibilità e telefono): le correzioni che valgono per la pagina intera, fatte una volta sola sul documento finito
 * (sito_html() in sito/index.php, dopo l'alt delle foto). Ognuna lascia la pagina com'era quando non c'è niente da correggere.
 *
 *  - Moduli: i campi obbligatori (attributo required) prendono aria-required="true" e, sopra il modulo, la riga
 *    "I campi con * sono obbligatori". L'asterisco accanto all'etichetta lo mette sito.css (blocco 3.1.0), con il contenuto
 *    generato che i lettori di schermo non leggono: il campo è già annunciato come obbligatorio. Un modulo con
 *    data-senza-obbligatori resta com'è.
 *  - Titoli: il livello automatico. Un titolo che salta dei livelli rispetto a quello prima (un h4 dopo un h2) esce con
 *    aria-level del livello giusto (il successivo), senza cambiare il tag: la dimensione resta quella del CSS. I titoli con
 *    data-liv-fisso (un livello scelto a mano nel widget, il testo scritto nell'editor di testo o nell'articolo) restano
 *    come sono e contano per i titoli dopo. Un titolo vuoto diventa un div con gli stessi attributi.
 *  - Punti di riferimento: due nav (o due regioni, due moduli con nome) con lo stesso nome prendono un numero
 *    ("Principale", "Principale 2").
 */

/**
 * Le parti del documento fuori da script, style, textarea, template e noscript passano dal callback; le altre restano.
 * Per i moduli $tag è più corto: un textarea sta dentro il form e non deve spezzarlo.
 */
function accessibile_fuori_dagli_script(string $html, callable $f, string $tag = 'script|style|textarea|template|noscript'): string {
    $parti = preg_split('~(<(' . $tag . ')\b[^>]*>.*?</\2\s*>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($parti)) return $html;
    $out = '';
    // preg_split con due gruppi: [testo, blocco intero, nome del tag, testo, ...]
    for ($i = 0, $n = count($parti); $i < $n; $i++) {
        if ($i % 3 === 0) $out .= $f($parti[$i]);
        elseif ($i % 3 === 1) $out .= $parti[$i];
    }
    return $out;
}

/** La pagina intera. */
function accessibile_html(string $html): string {
    try {
        if (stripos($html, '<form') !== false) $html = accessibile_moduli($html);
        $html = accessibile_titoli($html);
        $html = accessibile_riferimenti($html);
    } catch (Throwable $e) {
        error_log('accessibile_html: ' . $e->getMessage());
    }
    return $html;
}

/** I titoli di un pezzo di HTML scelti da chi scrive: restano al loro livello (data-liv-fisso, tolto alla fine). */
function accessibile_titoli_fissi(string $html): string {
    if (stripos($html, '<h') === false) return $html;
    // Mai dentro script, textarea, template: lì il passo finale non arriva e il segno resterebbe.
    return accessibile_fuori_dagli_script($html, fn(string $p): string => preg_replace('~<(h[1-6])(?=[\s>])(?![^>]*\bdata-liv-fisso\b)~i', '<$1 data-liv-fisso', $p) ?? $p);
}

// ------------------------------------------------------------ Moduli

function accessibile_moduli(string $html): string {
    // Il testo dentro un textarea (anche un <form> scritto lì) resta com'è: si mette da parte e torna alla fine.
    $aree = [];
    $html = preg_replace_callback('~(<textarea\b[^>]*>)(.*?)(</textarea\s*>)~is', function ($m) use (&$aree) {
        $aree[] = $m[2];
        return $m[1] . "\x01" . (count($aree) - 1) . "\x01" . $m[3];
    }, $prima = $html) ?? $prima;
    $out = accessibile_fuori_dagli_script($html, function (string $pezzo): string {
        if (stripos($pezzo, '<form') === false) return $pezzo;
        return preg_replace_callback('~(<form\b[^>]*>)(.*?)(</form\s*>)~is', function ($m) {
            [$tutto, $apri, $dentro, $chiudi] = $m;
            if (stripos($apri, 'data-senza-obbligatori') !== false || stripos($dentro, 'required') === false) return $tutto;
            $segnati = 0;
            $dentro = preg_replace_callback('~<(input|select|textarea)\b([^>]*)>~i', function ($t) use (&$segnati) {
                $attr = $t[2];
                if (!preg_match('~\srequired(?=[\s>/=]|$)~i', $attr)) return $t[0];
                $tipo = preg_match('~\stype\s*=\s*["\']?([a-z]+)~i', $attr, $tt) ? strtolower($tt[1]) : '';
                if ($tipo === 'hidden') return $t[0];
                if ($tipo !== 'radio') $segnati++;
                if (preg_match('~\saria-required\s*=~i', $attr)) return $t[0];
                $chiusa = str_ends_with(rtrim($attr), '/');
                $attr = $chiusa ? rtrim(substr(rtrim($attr), 0, -1)) : $attr;
                return '<' . $t[1] . $attr . ' aria-required="true"' . ($chiusa ? ' /' : '') . '>';
            }, $prima = $dentro) ?? $prima;
            // Un modulo di ricerca (un campo e un pulsante) non ha bisogno della riga.
            $ricerca = (bool)preg_match('~\srole\s*=\s*"search"~i', $apri);
            if ($segnati > 0 && !$ricerca && stripos($dentro, 'class="obbl-nota"') === false) {
                $dentro = '<p class="obbl-nota">I campi con <span class="obbl-segno">*</span> sono obbligatori.</p>' . $dentro;
            }
            return $apri . $dentro . $chiudi;
        }, $pezzo) ?? $pezzo; // un errore di PCRE lascia il pezzo com'era
    }, 'script|style|template');
    return $aree ? (preg_replace_callback("~\x01(\d+)\x01~", fn($m) => $aree[(int)$m[1]] ?? '', $out) ?? $out) : $out;
}

// ------------------------------------------------------------ Titoli

function accessibile_titoli(string $html): string {
    if (!preg_match('~<h[1-6][\s>]~i', $html)) return $html;
    $pila = []; // [[livello di partenza, livello in uscita], ...]
    $out = accessibile_fuori_dagli_script($html, function (string $pezzo) use (&$pila): string {
        return preg_replace_callback('~<(h([1-6]))\b([^>]*)>(.*?)</\1\s*>~is', function ($m) use (&$pila) {
            [$tutto, $tag, $liv, $attr, $dentro] = $m;
            $o = (int)$liv;
            $fisso = (bool)preg_match('~\sdata-liv-fisso\b~i', $attr);
            $attr = (string)preg_replace('~\sdata-liv-fisso(?:="[^"]*")?~i', '', $attr);
            // Vuoto: niente testo e nessuna immagine con un testo alternativo.
            $testo = trim(html_entity_decode(strip_tags($dentro), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\xC2\xA0");
            if ($testo === '' && !preg_match('~<img\b[^>]*\balt\s*=\s*"[^"\s][^"]*"~i', $dentro) && !preg_match('~\saria-label\s*=\s*"[^"]+"~i', $attr)) {
                return '<div' . $attr . '>' . $dentro . '</div>';
            }
            // Un livello già dichiarato (aria-level) vale come quello di partenza.
            if (preg_match('~\saria-level\s*=\s*"?(\d)~i', $attr, $al)) { $o = max(1, min(6, (int)$al[1])); $fisso = true; }
            while ($pila && end($pila)[0] >= $o) array_pop($pila);
            if ($fisso || !$pila) $u = $o;
            else $u = max(min($o, end($pila)[1] + 1), $o === 1 ? 1 : 2);
            $pila[] = [$o, $u];
            if ($u !== (int)$liv && !preg_match('~\saria-level\s*=~i', $attr)) $attr .= ' aria-level="' . $u . '"';
            return '<' . $tag . $attr . '>' . $dentro . '</' . $tag . '>';
        }, $pezzo) ?? $pezzo;
    });
    return $out;
}

// ------------------------------------------------------------ Punti di riferimento

/** Il ruolo di punto di riferimento di un tag aperto ('' = nessuno, o uno che non si ripete). */
function accessibile_ruolo(string $tag, string $attr): string {
    if (preg_match('~\srole\s*=\s*"([a-z]+)"~i', $attr, $r)) {
        $r = strtolower($r[1]);
        return in_array($r, ['navigation', 'region', 'complementary', 'search', 'form'], true) ? $r : '';
    }
    return match (strtolower($tag)) {
        'nav' => 'navigation', 'aside' => 'complementary',
        'section' => 'region', 'form' => 'form',
        default => '',
    };
}

function accessibile_riferimenti(string $html): string {
    if (!preg_match('~\saria-label(?:ledby)?\s*=~i', $html)) return $html;
    // Il testo degli elementi con un id, per i nomi dati con aria-labelledby.
    // Solo gli id citati, e con un giro solo sui tag aperti: un'espressione con il contenuto su tutti gli id di una pagina
    // lunga supera i limiti di PCRE e non trova niente; il testo si prende poi a partire dal punto del tag.
    $testi = [];
    if (preg_match_all('~\saria-labelledby\s*=\s*"([^"]+)"~i', $html, $citati)) {
        $cerca = array_flip(array_filter(preg_split('~\s+~', trim(implode(' ', $citati[1])))));
        if ($cerca && preg_match_all('~<([a-z0-9]+)\b[^>]*?\sid="([^"]+)"[^>]*>~i', $html, $aperti, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($aperti as $a) {
                $id = $a[2][0];
                if (!isset($cerca[$id]) || isset($testi[$id])) continue;
                $da = $a[0][1] + strlen($a[0][0]);
                $testi[$id] = preg_match('~\G(.*?)</' . preg_quote($a[1][0], '~') . '\s*>~is', $html, $x, 0, $da)
                    ? trim((string)preg_replace('~\s+~', ' ', html_entity_decode(strip_tags($x[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) : '';
            }
        }
    }
    $visti = [];
    return accessibile_fuori_dagli_script($html, function (string $pezzo) use (&$visti, $testi): string {
        return preg_replace_callback('~<(nav|aside|section|form|div|ul|ol)\b([^>]*)>~i', function ($m) use (&$visti, $testi) {
            [$tutto, $tag, $attr] = $m;
            $ruolo = accessibile_ruolo($tag, $attr);
            if ($ruolo === '') return $tutto;
            $nome = '';
            if (preg_match('~\saria-labelledby\s*=\s*"([^"]+)"~i', $attr, $lb)) {
                $nome = implode(' ', array_map(fn($id) => $testi[$id] ?? '', preg_split('~\s+~', trim($lb[1]))));
                $nome = trim($nome);
            } elseif (preg_match('~\saria-label\s*=\s*"([^"]*)"~i', $attr, $al)) {
                $nome = trim(html_entity_decode($al[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
            // Una section o un form senza nome non sono punti di riferimento: non contano.
            if ($nome === '' && in_array($ruolo, ['region', 'form'], true)) return $tutto;
            $chiave = $ruolo . "\n" . mb_strtolower($nome);
            $visti[$chiave] = ($visti[$chiave] ?? 0) + 1;
            if ($visti[$chiave] === 1) return $tutto;
            $nuovo = ($nome !== '' ? $nome : ['navigation' => 'Menu', 'complementary' => 'Riquadro', 'search' => 'Ricerca'][$ruolo] ?? 'Sezione') . ' ' . $visti[$chiave];
            $attr = (string)preg_replace('~\saria-labelledby\s*=\s*"[^"]*"~i', '', $attr);
            $attr = preg_match('~\saria-label\s*=~i', $attr)
                ? (string)preg_replace('~\saria-label\s*=\s*"[^"]*"~i', ' aria-label="' . htmlspecialchars($nuovo, ENT_QUOTES) . '"', $attr, 1)
                : $attr . ' aria-label="' . htmlspecialchars($nuovo, ENT_QUOTES) . '"';
            return '<' . $tag . $attr . '>';
        }, $pezzo) ?? $pezzo;
    });
}
