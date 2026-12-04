<?php
/**
 * Hubble, la console: il tema del tecnico (2.67.0). Nella pagina /hubble/tema/ (dal riquadro "Il tuo tema" di Account) il tecnico
 * sceglie uno dei temi di plumeCMS presenti nella cartella temi/ della console, oppure "Quello di partenza" (l'aspetto di sempre, il
 * predefinito). La scelta sta nella colonna hc_account.tema ('' = quello di partenza) e cambia colori e caratteri di tutte le pagine
 * della sua area; il cliente in sola lettura vede il tema del tecnico che lo ha invitato. Le pagine pubbliche (presentazione, accesso,
 * registrazione) e il rapporto stampato restano come sono.
 *
 * Come: dallo stile.json del tema si fa lo Stile del sito (design_css() del nucleo, come l'anteprima di un tema) e lo si mette in un
 * <style id="hc-tema"> in fondo alla testa, dopo quello del sito. Poi i colori che la console usa come testo si misurano (testo,
 * testo attenuato, accento, semafori, testo dei pulsanti) contro il fondo, le superfici e i riquadri dei moduli: sotto 4,5 a 1 si
 * spostano verso il nero o il bianco finché ci arrivano. I semafori della console hanno i loro colori (rosso, giallo, verde) che non
 * dipendono dai colori del tema, e i bordi colorati restano almeno a 3 a 1. Il CSS del tema (tema.css) e le sue viste in PHP non si
 * usano: nella console contano i colori e i caratteri, non le forme del sito.
 * Senza tema scelto non esce niente: le pagine sono identiche a prima.
 */
require_once cms_radice() . '/includes/temi.php';

/** Le soglie di contrasto (WCAG 2.2): testo e segni grafici. */
const HC_TEMA_TESTO = 4.5;
const HC_TEMA_GRAFICO = 3.0;

// ------------------------------------------------------------ Colori: lettura, misura, spostamento

/** Un colore CSS semplice (#rgb, #rrggbb, rgb(), rgba()) in tre numeri 0-255; una trasparenza si mescola su $fondo. Null se non si legge. */
function hc_tema_rgb(string $c, ?array $fondo = null): ?array {
    $c = strtolower(trim($c));
    if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $c, $m)) return [hexdec($m[1] . $m[1]), hexdec($m[2] . $m[2]), hexdec($m[3] . $m[3])];
    if (preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/', $c, $m)) return [hexdec($m[1]), hexdec($m[2]), hexdec($m[3])];
    if (preg_match('/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*([0-9.]+)\s*)?\)$/', $c, $m)) {
        $x = [min(255, (int)$m[1]), min(255, (int)$m[2]), min(255, (int)$m[3])];
        $a = isset($m[4]) && $m[4] !== '' ? max(0.0, min(1.0, (float)$m[4])) : 1.0;
        return $a < 1 && $fondo ? hc_tema_mix($fondo, $x, $a) : $x;
    }
    return null;
}

/** Come color-mix(in srgb): $p di $b dentro $a. */
function hc_tema_mix(array $a, array $b, float $p): array {
    return [$a[0] + ($b[0] - $a[0]) * $p, $a[1] + ($b[1] - $a[1]) * $p, $a[2] + ($b[2] - $a[2]) * $p];
}

function hc_tema_esa(array $c): string {
    return sprintf('#%02x%02x%02x', (int)round(max(0, min(255, $c[0]))), (int)round(max(0, min(255, $c[1]))), (int)round(max(0, min(255, $c[2]))));
}

/** I tre numeri per rgba(var(--x-rgb),a). */
function hc_tema_tre(array $c): string {
    return implode(',', array_map(fn($x) => (int)round(max(0, min(255, $x))), $c));
}

/** La luminanza relativa (WCAG). Si misura il colore arrotondato, quello che il browser disegna. */
function hc_tema_luce(array $c): float {
    $l = [];
    foreach ($c as $x) { $x = round(max(0, min(255, $x))) / 255; $l[] = $x <= 0.04045 ? $x / 12.92 : (($x + 0.055) / 1.055) ** 2.4; }
    return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
}

function hc_tema_contrasto(array $a, array $b): float {
    $x = hc_tema_luce($a); $y = hc_tema_luce($b);
    return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
}

/** Il contrasto più basso di un colore contro un elenco di fondi. */
function hc_tema_minimo(array $c, array $fondi): float {
    $m = 99.0;
    foreach ($fondi as $f) $m = min($m, hc_tema_contrasto($c, $f));
    return $m;
}

/**
 * Il colore $c spostato verso il nero o il bianco (il primo dei due che ci arriva; prima quello opposto ai fondi) finché $va($colore)
 * dice di sì. Se nessuno dei due ci arriva, il nero o il bianco puro, quello che va meglio.
 */
function hc_tema_sposta(array $c, array $fondi, callable $va, ?array $verso = null): array {
    if ($va($c)) return $c;
    $luce = 0.0;
    foreach ($fondi as $f) $luce += hc_tema_luce($f);
    $luce /= max(1, count($fondi));
    $nero = [0, 0, 0]; $bianco = [255, 255, 255];
    $versi = $verso ? [$verso] : ($luce > 0.18 ? [$nero, $bianco] : [$bianco, $nero]);
    foreach ($versi as $v) {
        for ($p = 0.04; $p <= 1.0001; $p += 0.04) {
            $x = array_map(fn($n) => round($n), hc_tema_mix($c, $v, min(1.0, $p)));
            if ($va($x)) return $x;
        }
    }
    return hc_tema_minimo($nero, $fondi) >= hc_tema_minimo($bianco, $fondi) ? $nero : $bianco;
}

/** Il testo che si legge meglio sopra uno o più fondi pieni (i due capi di una sfumatura): fra i candidati, quello col minimo più alto. */
function hc_tema_su(array $fondi, array $candidati): array {
    $meglio = $candidati[0]; $m = -1.0;
    foreach ($candidati as $c) { $x = hc_tema_minimo($c, $fondi); if ($x > $m) { $m = $x; $meglio = $c; } }
    return $meglio;
}

// ------------------------------------------------------------ Temi: elenco, validità, scelta per account

/** I temi della cartella temi/ della console che si possono usare (con tema.json e stile.json leggibili), per nome. */
function hc_temi(): array {
    static $e = null;
    if ($e !== null) return $e;
    $e = [];
    foreach (temi_elenco() as $slug => $t) {
        if (!hc_tema_slug_ok((string)$slug) || $t['errori']) continue;
        $e[$slug] = $t;
    }
    return $e;
}

/** Solo lettere minuscole, cifre e trattini, come le cartelle dei temi. */
function hc_tema_slug_ok(string $s): bool {
    return (bool)preg_match('/^[a-z0-9-]{1,40}$/', $s) && temi_slug_valido($s);
}

/** Lo slug si accetta solo se è '' (quello di partenza) oppure un tema che c'è davvero nella cartella temi/. */
function hc_tema_valido(string $s): bool {
    if ($s === '') return true;
    return hc_tema_slug_ok($s) && is_file(temi_dir() . '/' . $s . '/tema.json') && isset(hc_temi()[$s]);
}

/** Il nome da mostrare: quello del tema, o "Quello di partenza". */
function hc_tema_nome(string $s): string {
    return $s !== '' && isset(hc_temi()[$s]) ? (string)hc_temi()[$s]['nome'] : 'Quello di partenza';
}

/**
 * Il tema di chi guarda: il tecnico vede il suo; il cliente (sola lettura) quello del tecnico che lo ha invitato per primo (il sito con
 * l'accesso più vecchio). '' se nessuno, oppure se il tema scelto non c'è più nella cartella temi/.
 */
function hc_tema_di(?array $a): string {
    if (!$a) return '';
    try {
        if (($a['ruolo'] ?? '') === 'tecnico') $s = (string)($a['tema'] ?? '');
        else {
            $st = db()->prepare('SELECT t.tema FROM ' . tbl('hc_accessi') . ' x JOIN ' . tbl('hc_siti') . ' s ON s.id = x.sito JOIN ' . tbl('hc_account') . ' t ON t.id = s.tecnico_id
                WHERE x.account_id = ? ORDER BY x.creato, x.sito LIMIT 1');
            $st->execute([(int)$a['id']]);
            $s = (string)($st->fetchColumn() ?: '');
        }
    } catch (Throwable $e) { error_log('hubble: tema: ' . $e->getMessage()); return ''; }
    return hc_tema_valido($s) ? $s : '';
}

function hc_tema_salva(int $id, string $s): void {
    if (!hc_tema_valido($s)) throw new RuntimeException('Questo tema non c\'è: scegli uno di quelli dell\'elenco.');
    db()->prepare('UPDATE ' . tbl('hc_account') . ' SET tema = ? WHERE id = ?')->execute([$s, $id]);
}

// ------------------------------------------------------------ Lo stile del tema e i colori misurati

/** Lo Stile del sito del tema (le sezioni dell'aspetto sopra i valori di partenza del CMS), come per l'anteprima di un tema. */
function hc_tema_valori(string $s): ?array {
    $t = hc_temi()[$s] ?? null;
    if (!$t) return null;
    $v = design_valori();
    $pred = design_predefiniti();
    foreach (TEMI_SEZIONI_STILE as $k) $v[$k] = design_fondi($pred[$k], (array)($t['stile'][$k] ?? []));
    $v = design_pulisci($v);
    $v['css']['sito'] = ''; // il CSS scritto a mano dal sito della console c'è già nella sua testa
    return $v;
}

/**
 * I colori della console con questo tema, già corretti per il contrasto. Ritorna ['var' => [variabile => valore], 'misure' => [...],
 * 'corretti' => [nomi], 'campo' => colore del testo dei campi o ''] oppure null se il tema non si legge.
 */
function hc_tema_colori(string $s): ?array {
    static $cache = [];
    if (array_key_exists($s, $cache)) return $cache[$s];
    $v = hc_tema_valori($s);
    if (!$v) return $cache[$s] = null;
    $sis = $v['colori']['sistema'];
    $pers = [];
    foreach ($v['colori']['personalizzati'] as $c) $pers[$c['id']] = (string)$c['valore'];
    $bg = hc_tema_rgb((string)$sis['sfondo']);
    if (!$bg) return $cache[$s] = null;
    if (($sc = hc_tema_rgb((string)$v['sfondo']['colore'])) !== null) $bg = $sc; // lo sfondo del sito scritto a parte, se è un colore
    $prendi = fn($c, $riserva) => hc_tema_rgb((string)$c, $bg) ?? $riserva;
    $testo = $prendi($sis['testo'], [230, 235, 245]);
    $testo2 = $prendi($pers['testo-2'] ?? '', $testo);
    $testo3 = $prendi($pers['testo-3'] ?? '', $testo2);
    $bg2 = $prendi($pers['sfondo-2'] ?? '', $bg);
    $prim = $prendi($sis['primario'], [168, 85, 247]);
    $sec = $prendi($sis['secondario'], [34, 211, 238]);
    // I vetri di sito.css: inchiostro (bianco sui fondi scuri, nero sui chiari, come design_css) trasparente sopra lo sfondo.
    $chiaro = 0.2126 * $bg[0] + 0.7152 * $bg[1] + 0.0722 * $bg[2] > 140;
    $ink = $chiaro ? [0, 0, 0] : [255, 255, 255];
    $vetro = hc_tema_mix($bg, $ink, 0.045);
    $vetro2 = hc_tema_mix($bg, $ink, 0.08);
    // Il fondo dei riquadri dei moduli (.modulo di sito.css): una sfumatura di primario al 10% e secondario al 5% sopra lo sfondo.
    $modulo = hc_tema_mix($bg, $prim, 0.10);
    $modulo2 = hc_tema_mix($bg, $sec, 0.05);
    $base = [$bg, $bg2, $vetro, $vetro2];
    $corretti = [];
    $testoOk = function (array $c, array $fondi, float $min) { return fn($x) => hc_tema_minimo($x, $fondi) >= $min; };

    // I semafori: rosso, giallo e verde della console, scelti per fondi scuri o chiari, poi scuriti o schiariti (la tinta resta) finché
    // arrivano a 3 a 1 su fondo e superfici: sono segni grafici (il cerchio con la x, il !, la spunta), bordi e archi dei grafici, sempre
    // accanto a una parola (WCAG 1.4.11). Con un tema i loro bordi sono pieni (--hc-alfa:1). Non dipendono dai colori del tema: un tema
    // rosso non li confonde. Il testo rosso dei messaggi d'errore ha la sua variante a 4,5 a 1 (--errore-testo).
    $scuro = hc_tema_luce($bg) < 0.18;
    $sem = $scuro ? ['errore' => [248, 113, 113], 'attenzione' => [251, 191, 36], 'successo' => [74, 222, 128]]
                  : ['errore' => [185, 28, 28], 'attenzione' => [161, 98, 7], 'successo' => [21, 128, 61]];
    // Anche sul fondo tinto del suo stesso colore (il riquadro di un sito rosso, l'avviso giallo).
    foreach ($sem as $k => $c) {
        $x = hc_tema_sposta($c, $base, fn($y) => hc_tema_minimo($y, array_merge($base, [hc_tema_mix($bg, $y, 0.13)])) >= HC_TEMA_GRAFICO);
        if ($x !== $c) $corretti[] = $k;
        $sem[$k] = $x;
    }
    $fondiErr = array_merge($base, [hc_tema_mix($bg, $sem['errore'], 0.12)]);
    $erroreTesto = hc_tema_sposta($sem['errore'], $fondiErr, fn($y) => hc_tema_minimo($y, $fondiErr) >= HC_TEMA_TESTO);
    // Testo e testo attenuato: su fondo, superfici e riquadri dei moduli.
    // Anche due vetri o due moduli uno sopra l'altro (un modulo dentro un riquadro: l'invito del cliente nel dettaglio del sito).
    $fondi = array_merge($base, [$modulo, $modulo2, hc_tema_mix($vetro2, $ink, 0.08), hc_tema_mix($modulo, $ink, 0.08),
        hc_tema_mix($modulo, $prim, 0.10), hc_tema_mix($modulo2, $sec, 0.05), hc_tema_mix(hc_tema_mix($modulo, $prim, 0.10), $ink, 0.08)]);
    $t1 = hc_tema_sposta($testo, $fondi, $testoOk($testo, $fondi, HC_TEMA_TESTO));
    if ($t1 !== $testo) $corretti[] = 'testo';
    $t2 = hc_tema_sposta($testo2, $fondi, $testoOk($testo2, $fondi, HC_TEMA_TESTO));
    if ($t2 !== $testo2) $corretti[] = 'testo-2';
    // Il testo discreto (--testo-3: le spiegazioni sotto i campi dei moduli) nella console è testo vero: anche lui a 4,5 a 1.
    $t3 = hc_tema_sposta($testo3, $fondi, $testoOk($testo3, $fondi, HC_TEMA_TESTO));
    if ($t3 !== $testo3) $corretti[] = 'testo-3';
    // L'accento (--ciano) nella console è testo: il nome Hubble, la voce aperta della barra, i pulsanti a filo, il contorno del fuoco.
    $ciano = hc_tema_sposta($sec, $base, $testoOk($sec, $base, HC_TEMA_TESTO));
    if ($ciano !== $sec) $corretti[] = 'accento';
    // I fondi tinti (riquadri con un problema, avvisi, filtro scelto: il colore al 10-14% sopra lo sfondo): se con un tema il testo ci
    // scende sotto 4,5 a 1, la tinta si fa più leggera (--hc-tinta, un fattore sulla trasparenza; 1 = come sempre).
    $tinteCon = fn(float $f) => [hc_tema_mix($bg, $sem['errore'], 0.13 * $f), hc_tema_mix($bg, $sem['attenzione'], 0.13 * $f), hc_tema_mix($bg, $ciano, 0.14 * $f)];
    $tinta = 0.0;
    foreach ([1.0, 0.75, 0.5, 0.25] as $f) {
        if (hc_tema_minimo($t1, $tinteCon($f)) >= HC_TEMA_TESTO && hc_tema_minimo($t2, $tinteCon($f)) >= HC_TEMA_TESTO && hc_tema_minimo($t3, $tinteCon($f)) >= HC_TEMA_TESTO) { $tinta = $f; break; }
    }
    if ($tinta < 1) $corretti[] = 'tinte';
    $tutti = array_merge($fondi, $tinteCon($tinta));
    // Il primario (--viola) nei grafici (barre dei file): almeno 3 a 1.
    $viola = hc_tema_sposta($prim, $base, $testoOk($prim, $base, HC_TEMA_GRAFICO));
    if ($viola !== $prim) $corretti[] = 'primario';

    // I pulsanti pieni: una sfumatura dal chiaro allo scuro del colore (come design_css) e il testo che si legge meglio; se non arriva a
    // 4,5 a 1 su tutti e due i capi, i capi si scuriscono (testo bianco) o si schiariscono (testo scuro).
    $pulsante = function (array $col, array $candidati) use (&$corretti, $s) {
        $ch = hc_tema_mix($col, [255, 255, 255], 0.18);
        $sc = hc_tema_mix($col, [0, 0, 0], 0.22);
        $su = hc_tema_su([$ch, $sc], $candidati);
        if (hc_tema_minimo($su, [$ch, $sc]) < HC_TEMA_TESTO) {
            $verso = hc_tema_luce($su) > 0.5 ? [0, 0, 0] : [255, 255, 255];
            $ch = hc_tema_sposta($ch, [$su], fn($y) => hc_tema_contrasto($y, $su) >= HC_TEMA_TESTO, $verso);
            $sc = hc_tema_sposta($sc, [$su], fn($y) => hc_tema_contrasto($y, $su) >= HC_TEMA_TESTO, $verso);
            $corretti[] = 'pulsante';
        }
        return [$ch, $sc, $su];
    };
    [$pCh, $pSc, $suP] = $pulsante($prim, [[255, 255, 255], [17, 17, 17]]);
    [$sCh, $sSc, $suS] = $pulsante($sec, [[3, 18, 26], [255, 255, 255]]);

    $suErr = hc_tema_su([$sem['errore']], [[26, 5, 5], [255, 255, 255]]);
    $suCiano = hc_tema_su([$ciano], [[11, 15, 26], [255, 255, 255]]);

    // I campi dei moduli: il testo scritto sul loro fondo (dallo stile del tema, se li colora).
    $campo = '';
    $cf = hc_tema_rgb((string)$v['campi']['campo']['sfondo'], $bg);
    $cc = hc_tema_rgb((string)$v['campi']['campo']['colore'], $bg) ?? $t1;
    if ($cf && hc_tema_contrasto($cc, $cf) < HC_TEMA_TESTO) { $campo = hc_tema_esa(hc_tema_sposta($cc, [$cf], fn($y) => hc_tema_contrasto($y, $cf) >= HC_TEMA_TESTO)); $corretti[] = 'campo'; }

    $e = fn($c) => hc_tema_esa($c);
    $var = [
        '--testo' => $e($t1), '--g-colore-testo' => $e($t1), '--testo-corpo' => $e($t1),
        '--testo-2' => $e($t2), '--g-colore-testo-2' => $e($t2), '--testo-3' => $e($t3),
        '--ciano' => $e($ciano), '--g-colore-secondario' => $e($ciano), '--ciano-rgb' => hc_tema_tre($ciano),
        '--viola' => $e($viola), '--viola-rgb' => hc_tema_tre($viola),
        '--primario-chiaro' => $e($pCh), '--primario-scuro' => $e($pSc),
        '--secondario-chiaro' => $e($sCh), '--secondario-scuro' => $e($sSc), '--su-secondario' => $e($suS),
        '--inchiostro' => $e($ink), '--inchiostro-rgb' => hc_tema_tre($ink),
        '--errore' => $e($sem['errore']), '--errore-rgb' => hc_tema_tre($sem['errore']), '--errore-chiaro' => $e($erroreTesto), '--errore-testo' => $e($erroreTesto),
        '--successo' => $e($sem['successo']), '--successo-rgb' => hc_tema_tre($sem['successo']), '--successo-chiaro' => $e($sem['successo']),
        '--hc-attenzione' => $e($sem['attenzione']), '--hc-attenzione-rgb' => hc_tema_tre($sem['attenzione']),
        '--hc-giallo' => $e($sem['attenzione']), '--hc-giallo-rgb' => hc_tema_tre($sem['attenzione']),
        '--hc-su-primario' => $e($suP), '--hc-su-errore' => $e($suErr), '--hc-su-ciano' => $e($suCiano),
        '--hc-schema' => $chiaro ? 'light' : 'dark', '--hc-alfa' => '1', '--hc-tinta' => (string)$tinta,
    ];
    $misure = [
        'testo' => round(hc_tema_minimo($t1, $tutti), 2), 'testo-2' => round(hc_tema_minimo($t2, $tutti), 2), 'testo-3' => round(hc_tema_minimo($t3, $tutti), 2), 'accento' => round(hc_tema_minimo($ciano, $base), 2),
        'pulsante' => round(hc_tema_minimo($suP, [$pCh, $pSc]), 2), 'pulsante-2' => round(hc_tema_minimo($suS, [$sCh, $sSc]), 2),
        'errore' => round(hc_tema_minimo($sem['errore'], array_merge($base, [hc_tema_mix($bg, $sem['errore'], 0.13)])), 2), 'attenzione' => round(hc_tema_minimo($sem['attenzione'], array_merge($base, [hc_tema_mix($bg, $sem['attenzione'], 0.13)])), 2), 'successo' => round(hc_tema_minimo($sem['successo'], $base), 2),
        'su-errore' => round(hc_tema_contrasto($suErr, $sem['errore']), 2), 'errore-testo' => round(hc_tema_minimo($erroreTesto, $fondiErr), 2),
    ];
    return $cache[$s] = ['var' => $var, 'misure' => $misure, 'corretti' => array_values(array_unique($corretti)), 'campo' => $campo,
        'campione' => [$e($bg), $e($t1), $e($prim), $e($sec)]];
}

/**
 * Il <style id="hc-tema"> del tema per la testa delle pagine della console ('' per quello di partenza o un tema che non si legge):
 * lo Stile del sito del tema, i caratteri del tema se il sito li serve (in casa, di sistema, o scaricati da Impostazioni > Velocità:
 * mai una chiamata a Google da qui), poi i colori misurati e il testo dei pulsanti pieni.
 */
function hc_tema_css(string $s): string {
    if ($s === '' || !hc_tema_valido($s)) return '';
    try {
        $v = hc_tema_valori($s);
        $c = hc_tema_colori($s);
        if (!$v || !$c) return '';
        $out = '';
        $link = design_google_link($v);
        if ($link !== '') {
            if (!function_exists('caratteri_locali_validi') && is_file(cms_radice() . '/includes/caratteri.php')) require_once cms_radice() . '/includes/caratteri.php';
            if (function_exists('caratteri_locali_validi') && ($loc = caratteri_locali_validi($link)) && ($fc = caratteri_css($loc)) !== '') $out .= $fc;
        }
        $out .= design_css($v);
        $righe = [];
        foreach ($c['var'] as $k => $x) $righe[] = "$k:$x";
        $out .= ':root{' . implode(';', $righe) . '}';
        $out .= '.btn-viola{color:var(--hc-su-primario)}.btn-ciano{color:var(--su-secondario)}';
        $out .= '.modulo-errore{background:rgba(var(--errore-rgb),calc(var(--hc-tinta,1)*.12))}';
        if ($c['campo'] !== '') $out .= '.modulo-campi input,.modulo-campi textarea,.modulo-campi select{color:' . $c['campo'] . '}';
        return '<style id="hc-tema" data-tema="' . h($s) . '">' . str_replace('</', '<\/', $out) . '</style>';
    } catch (Throwable $e) {
        error_log('hubble: tema ' . $s . ': ' . $e->getMessage());
        return '';
    }
}

// ------------------------------------------------------------ Nella testa delle pagine

/**
 * Il <style> del tema per la pagina che si sta disegnando: niente nelle pagine pubbliche (presentazione: $GLOBALS['hc_senza_tema']) e per
 * chi non è entrato; il tema in prova di /hubble/tema/?prova= ($GLOBALS['hc_tema_prova']); altrimenti quello di chi guarda.
 * Con un tema il CSS del tema del sito della console (tema.css, viste) non si usa: le sue forme non andrebbero d'accordo con i colori scelti.
 */
function hc_tema_testa(): string {
    if (!empty($GLOBALS['hc_senza_tema'])) return '';
    $s = (string)($GLOBALS['hc_tema_prova'] ?? '');
    if ($s === '') $s = hc_tema_di(hc_corrente());
    $css = hc_tema_css($s);
    if ($css !== '') $GLOBALS['tema_sito'] = null;
    return $css;
}

// ------------------------------------------------------------ La pagina /hubble/tema/

/** Il riquadro "Il tuo tema" in Account (solo il tecnico). */
function hc_sezione_tema(array $a): string {
    $s = hc_tema_di($a);
    return '<section class="modulo hc-modulo" id="hc-tuo-tema"><h2>Il tuo tema</h2>'
        . '<p>I colori e i caratteri della console come li vedi tu e i clienti che inviti. Adesso usi: <b>' . h(hc_tema_nome($s)) . '</b>.</p>'
        . '<p class="hc-azioni"><a class="btn btn-filo" href="/hubble/tema/" id="hc-scegli-tema">Scegli il tema</a></p></section>';
}

/** La carta di un tema: anteprima, nome, una riga di descrizione, i quattro colori; la casella di scelta è il riquadro intero. */
function hc_tema_carta(string $slug, string $nome, string $desc, string $img, array $campione, string $scelto, string $prova): string {
    $id = 'hc-t-' . ($slug === '' ? 'partenza' : $slug);
    $vista = $img !== ''
        ? '<img src="' . h($img) . '" alt="" width="800" height="500" loading="lazy" decoding="async">'
        : '<span class="hc-tema-mini" aria-hidden="true"><span class="hc-tm-barra"></span><span class="hc-tm-riga"></span><span class="hc-tm-riga hc-tm-corta"></span><span class="hc-tm-btn"></span></span>';
    $tondi = '';
    foreach ($campione as $i => $c) $tondi .= '<span class="hc-tema-tondo hc-tt-' . ($i + 1) . '"></span>';
    return '<li class="hc-tema-carta' . ($slug === $scelto ? ' hc-tema-in-uso' : '') . '" id="' . h($id) . '">'
        . '<label class="hc-tema-scelta"><input type="radio" name="tema" value="' . h($slug === '' ? 'partenza' : $slug) . '"' . ($slug === $scelto ? ' checked' : '') . ' aria-describedby="' . h($id) . '-d">'
        . '<span class="hc-tema-vista">' . $vista . '</span>'
        . '<span class="hc-tema-nome">' . h($nome) . ($slug === $scelto ? ' <span class="hc-etichetta hc-tema-uso">In uso</span>' : '') . '</span>'
        . '<span class="hc-tema-desc" id="' . h($id) . '-d">' . h($desc) . '</span>'
        . '<span class="hc-tema-tondi" aria-hidden="true">' . $tondi . '</span></label>'
        . ($slug === $prova ? '<span class="hc-tema-guardi">La stai guardando adesso</span>' : '<a class="hc-link hc-tema-prova" href="/hubble/tema/?prova=' . h($slug === '' ? 'partenza' : $slug) . '#hc-tema-prova">Guarda come viene<span class="sr-solo"> con ' . h($nome) . '</span></a>')
        . '</li>';
}

/** La prima frase della descrizione di un tema, al massimo 140 caratteri. */
function hc_tema_breve(string $d): string {
    $d = trim($d);
    if (preg_match('/^(.{20,140}?\.)\s/u', $d . ' ', $m)) return $m[1];
    return mb_strlen($d) > 140 ? rtrim(mb_substr($d, 0, 137)) . '...' : $d;
}

function hc_pagina_tema(array $q, bool $post): never {
    $a = hc_richiedi('/hubble/tema/');
    if ($a['ruolo'] !== 'tecnico') hc_html('Il tema', hc_riquadro('Il tema della console', '<p>Il tema lo sceglie il tecnico che segue i tuoi siti: tu vedi la console con i suoi colori.</p><p><a href="/hubble/">&larr; Torna ai siti</a></p>'), 403);
    $err = '';
    if ($post) {
        try {
            if (hc_post('azione', 20) !== 'salva') throw new RuntimeException('Richiesta non valida.');
            $t = hc_post('tema', 60);
            if ($t === 'partenza') $t = '';
            elseif ($t === '') throw new RuntimeException('Scegli un tema dall\'elenco, poi premi "Usa il tema scelto".');
            hc_tema_salva((int)$a['id'], $t);
            sito_vai('/hubble/tema/?m=tema', 303);
        } catch (RuntimeException $e) { $err = $e->getMessage(); }
    }
    $scelto = hc_tema_di(hc_account((int)$a['id']) ?? $a);
    // ?prova=<tema> mostra la pagina con quel tema senza salvarlo (partenza = quello di partenza). Uno sconosciuto si ignora.
    $prova = null;
    $pq = is_string($q['prova'] ?? null) ? (string)$q['prova'] : '';
    if ($pq !== '' && !$post) {
        $pq = $pq === 'partenza' ? '' : $pq;
        if (hc_tema_valido($pq)) { $prova = $pq; $GLOBALS['hc_tema_prova'] = $pq; if ($pq === '') $GLOBALS['hc_senza_tema'] = true; }
    }
    $temi = hc_temi();
    // I quattro colori di ogni carta (sfondo, testo, primario, secondario): nel <style> della pagina, mai negli attributi.
    $css = '';
    $part = design_valori()['colori']['sistema'];
    $pc = array_map(fn($c) => ($x = hc_tema_rgb((string)$c)) ? hc_tema_esa($x) : '#808080', [$part['sfondo'], $part['testo'], $part['primario'], $part['secondario']]);
    $tinte = function (string $id, array $c) use (&$css) { foreach ($c as $i => $x) $css .= '#' . $id . ' .hc-tt-' . ($i + 1) . '{background:' . $x . '}'; };
    $tinte('hc-t-partenza', $pc);
    $css .= '#hc-t-partenza .hc-tema-mini{background:' . $pc[0] . '}#hc-t-partenza .hc-tm-barra,#hc-t-partenza .hc-tm-riga{background:' . $pc[1] . '}#hc-t-partenza .hc-tm-btn{background:' . $pc[2] . '}';
    $carte = hc_tema_carta('', 'Quello di partenza', 'L\'aspetto di sempre della console. È quello che vedi se non scegli niente.', '', $pc, $scelto, $prova ?? '-');
    foreach ($temi as $slug => $t) {
        $col = hc_tema_colori((string)$slug);
        if (!$col) continue;
        $tinte('hc-t-' . $slug, $col['campione']);
        $carte .= hc_tema_carta((string)$slug, (string)$t['nome'], hc_tema_breve((string)$t['descrizione']), (string)$t['anteprima'], $col['campione'], $scelto, $prova ?? '-');
    }
    $c = hc_csrf_campo();
    $html = '<style>' . $css . '</style><p><a href="/hubble/account/">&larr; Torna all\'account</a></p>';
    if ($prova !== null) $html .= '<div class="hc-tema-banda" id="hc-tema-prova" role="status"><p><b>Prova:</b> stai guardando la console con <b>' . h(hc_tema_nome($prova)) . '</b>. Non è ancora salvato.</p>'
        . '<form method="post" action="/hubble/tema/">' . $c . '<input type="hidden" name="azione" value="salva"><input type="hidden" name="tema" value="' . h($prova === '' ? 'partenza' : $prova) . '">'
        . '<button class="btn btn-viola" type="submit">Usa ' . h(hc_tema_nome($prova)) . '</button></form><a href="/hubble/tema/">Torna al tuo</a></div>';
    $html .= '<p>Scegli i colori e i caratteri con cui vedi la console: sono i temi di plumeCMS. Li vedono anche i clienti che inviti. I semafori restano rosso, giallo e verde con ogni tema, e se un colore del tema si legge poco la console lo scurisce o lo schiarisce da sola.</p>'
        . '<p>Adesso usi: <b id="hc-tema-ora">' . h(hc_tema_nome($scelto)) . '</b>.</p>'
        . '<form method="post" action="/hubble/tema/" id="hc-temi">' . $c . '<input type="hidden" name="azione" value="salva">'
        . '<fieldset class="hc-temi-scelta"><legend>I temi (' . (count($temi) + 1) . ')</legend><ul class="hc-temi">' . $carte . '</ul></fieldset>'
        . '<p class="hc-azioni hc-temi-salva"><button class="btn btn-viola" type="submit">Usa il tema scelto</button></p></form>';
    hc_html('Il tuo tema', hc_riquadro('Il tuo tema', $html, $post ? '' : (($q['m'] ?? '') === 'tema' ? 'Fatto: il tema è salvato. Lo vedi in tutte le pagine della console.' : ''), $err, true));
}
