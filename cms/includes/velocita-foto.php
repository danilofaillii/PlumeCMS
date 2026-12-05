<?php
/**
 * 3.1.0 (velocità rifinita): le foto nella misura in cui si vedono davvero. Manuale tecnico, capitolo "Velocità rifinita".
 *
 * Il rapporto di analisi diceva: foto molto più grandi di come si vedono (una larga 1440 mostrata a 318 px, una 1080 mostrata
 * a 61 px). Le misure WebP della 2.61.0 c'erano, ma il sizes era "100vw" (o la larghezza della foto) per tutte: il browser
 * sceglieva la misura per tutto lo schermo anche per una foto in una colonna da un terzo o in un ritratto da 64 px.
 *
 * 1. Mentre l'editor disegna la pagina (editor_disegna() in editor.php), ogni <img> di un widget prende il segno
 *    data-pl-sz con il sizes calcolato dal layout: la larghezza della sezione (contenuta, stretta, piena, personalizzata), la
 *    larghezza della colonna per computer, tablet e telefono, lo spazio fra le colonne, e per alcuni widget quello che si
 *    sa del widget (Immagine: larghezza in % e larghezza massima; Logo del sito: la larghezza scritta; gallerie, caroselli e
 *    squadre: il numero di colonne; ritratti tondi: la loro misura). vel_img_segna().
 * 2. foto_misure_nel_html() (foto-misure.php) usa quel sizes al posto di "100vw"; senza segno (viste del sito, temi) un
 *    sizes prudente: la larghezza scritta nell'<img> o tutta la pagina. Le foto lazy hanno "auto, " davanti: i browser che
 *    lo sanno misurano la foto vera. Il segno sparisce sempre dalla pagina (vel_togli_segni()).
 * 3. Le misure piccole (64, 128, 256) per ritratti, icone e loghi: FOTO_MISURE in foto-misure.php.
 * 4. "Converti le foto vecchie" in Media (vel_converti_*()): a giri, per le foto della libreria senza misure, senza le misure
 *    piccole o senza la WebP accanto (caricate prima della 1.4.0 o della 2.61.0), e per le JPEG e PNG dei temi la WebP
 *    accanto. Mai cancellato un originale. Parte da sola una volta dopo l'aggiornamento, dal cron frequente.
 * 5. La prima foto della pagina, se ha fetchpriority="high", prende anche loading="eager" (vel_prima_eager()).
 */

const VEL_GIRO_CHIAVE = 'vel310_converti';

/** Una misura {v,u} (o il suo valore per misura) in pixel, se è in px. */
function vel_px($m, string $bp): ?float {
    if (!is_array($m)) return null;
    $x = function_exists('editor_per') ? editor_per($m, $bp) : ($m[$bp] ?? $m['d'] ?? null);
    if (!is_array($x)) return null;
    if (($x['u'] ?? 'px') !== 'px' || !is_numeric($x['v'] ?? null) || (float)$x['v'] <= 0) return null;
    return (float)$x['v'];
}

/** Un numero responsive ({d,t,m}) per una misura. */
function vel_num($r, string $bp): ?float {
    if (is_numeric($r)) return (float)$r;
    if (!is_array($r)) return null;
    $x = function_exists('editor_per') ? editor_per($r, $bp) : ($r[$bp] ?? $r['d'] ?? null);
    return is_numeric($x) ? (float)$x : null;
}

/**
 * Le informazioni di una colonna per il sizes: tipo di sezione, larghezza massima, larghezza della colonna in % e spazio
 * fra le colonne per misura. $sv e $cv: i valori di sezione e colonna (editor_valori).
 */
function vel_colonna_info(array $sv, array $cv): array {
    static $max = null;
    if ($max === null) {
        $max = 1180;
        if (function_exists('design_valori')) { try { $max = (int)(design_valori()['layout']['larghezza'] ?? 1180) ?: 1180; } catch (Throwable $e) { /* predefinito */ } }
    }
    $tipo = (string)($sv['larghezza'] ?? 'contenuta');
    $m = ['d' => $max, 't' => $max, 'm' => $max];
    if ($tipo === 'stretta') $m = ['d' => 860, 't' => 860, 'm' => 860];
    elseif ($tipo === 'personalizzata') foreach (['d', 't', 'm'] as $b) { $p = vel_px($sv['larghezza_px'] ?? null, $b); if ($p) $m[$b] = (int)$p; }
    $w = []; $g = [];
    foreach (['d', 't', 'm'] as $b) {
        $x = vel_num($cv['larghezza'] ?? null, $b);
        $w[$b] = $x === null || $x <= 0 || $x > 100 ? 100.0 : $x;
        $gap = $sv['spazio_colonne'] ?? 32;
        $y = vel_num(is_array($gap) ? $gap : ['d' => $gap], $b);
        $g[$b] = $y === null ? 32.0 : max(0.0, $y);
    }
    return ['tipo' => $tipo, 'max' => $m, 'w' => $w, 'g' => $g];
}

/**
 * La foto dell'Apertura per disposizione e per fascia (telefono fino a 760 px, la soglia dei fogli delle aperture, tablet fino
 * a 1024, computer): un intero è una
 * larghezza fissa in px, un decimale la parte della larghezza utile della sezione. Misurato nel browser sulle 26 disposizioni
 * a 360, 390, 600, 700, 767, 800, 900, 1024, 1100, 1180, 1280 e 1440 px, più il 2%. Le disposizioni che mancano usano la colonna.
 */
const VEL_HERO = ['classica' => [336, 372, 412], 'divisa' => [1.017, 765, 0.509], 'scheda' => [170, 282, 282], 'mosaico' => [0.544, 287, 0.267],
    'inclinata' => [277, 0.370, 343], 'banner' => [64, 72, 0.081], 'diagonale' => [0.607, 300, 0.309], 'prospettiva' => [1.058, 805, 0.559],
    'dispositivi' => [182, 0.474, 0.474], 'pila' => [339, 378, 0.387], 'orbita' => [158, 0.252, 253], 'terminale' => [1.017, 765, 0.479],
    'nastro' => [202, 249, 0.287], 'faro' => [0.979, 0.789, 761], 'orizzonte' => [0.967, 733, 0.433], 'video' => [1.017, 765, 0.521],
    'note' => [1.017, 765, 0.521], 'lente' => [1.017, 765, 0.521], 'primadopo' => [1.017, 765, 0.521], 'trittico' => [217, 309, 0.257]];

/**
 * Quello che si sa del widget per misura: ['f' => frazione della colonna, 'cap' => px massimi o null, 'fisso' => px fissi o null].
 */
function vel_widget_misure(string $tipo, array $v, string $bp): array {
    $f = 1.0; $cap = null; $fisso = null;
    if ($tipo === 'immagine') {
        $l = vel_num($v['larghezza'] ?? null, $bp);
        if ($l !== null && $l > 0 && $l <= 100) $f = $l / 100;
        $cap = vel_px($v['larghezza_max'] ?? null, $bp);
    } elseif ($tipo === 'logo_sito') {
        $fisso = vel_px($v['larghezza_immagine'] ?? null, $bp) ?? 48.0;
    } elseif ($tipo === 'hero') {
        $t = VEL_HERO[(string)($v['disposizione'] ?? 'classica')] ?? null;
        if ($t !== null) {
            $x = $t[['m' => 0, 't' => 1, 'd' => 2][$bp] ?? 2];
            if (is_int($x)) $fisso = (float)$x; else $f = (float)$x;
        }
    } else {
        foreach (['colonne', 'per_vista'] as $k) {
            if (!array_key_exists($k, $v)) continue;
            $n = vel_num($v[$k], $bp);
            if ($n !== null && $n >= 1 && $n <= 12) { $f = 1 / $n; break; }
        }
        if ($tipo === 'squadra' && ($v['forma'] ?? 'tonda') === 'tonda') $cap = vel_px($v['foto_dimensione'] ?? null, $bp) ?? 140.0;
    }
    return ['f' => $f, 'cap' => $cap, 'fisso' => $fisso];
}

/** Il sizes di un widget in una colonna (vedi in testa). */
function vel_sizes(array $col, string $tipo, array $v): string {
    $tab = function_exists('editor_soglia') ? editor_soglia('tablet') : 1024;
    $tel = function_exists('editor_soglia') ? editor_soglia('telefono') : 767;
    // le aperture misurate cambiano disposizione a 760 px (i loro fogli), non alla soglia del telefono dell'editor
    if ($tipo === 'hero' && isset(VEL_HERO[(string)($v['disposizione'] ?? 'classica')])) $tel = min($tel, 760);
    $piena = $col['tipo'] === 'piena';
    $num = fn(float $x) => rtrim(rtrim(number_format($x, 4, '.', ''), '0'), '.');
    $px = fn(float $x) => (int)ceil(max(1, $x)) . 'px';
    // La larghezza utile della sezione è min(schermo, larghezza massima) meno i margini di .wrap (16 px per lato nella fascia
    // del telefono, 24 altrove, niente per una sezione piena). Una voce: ['calc' => cresce con lo schermo, 'fisso' => px
    // oltre la larghezza massima (null per una sezione piena), 'max' => larghezza massima, 'sempre' => px fissi comunque].
    $voce = function (string $bp, int $vwTipico) use ($col, $tipo, $v, $piena, $num, $px): array {
        $wm = vel_widget_misure($tipo, $v, $bp);
        if ($wm['fisso']) return ['sempre' => $px($wm['fisso'])];
        $pad = $piena ? 0 : ($bp === 'm' ? 16 : 24);
        $w = $col['w'][$bp] / 100; $off = $col['g'][$bp] * (1 - $w);
        $k = $w * $wm['f']; $o = $off * $wm['f'];
        $max = $piena ? PHP_INT_MAX : (int)$col['max'][$bp];
        $stima = (min($vwTipico, $max) - 2 * $pad) * $k - $o;
        if ($wm['cap'] && $wm['cap'] < $stima) return ['sempre' => $px($wm['cap'])];
        $calc = 'calc(' . ($pad ? "(100vw - {$num(2 * $pad)}px)" : '100vw') . ' * ' . $num($k) . ($o > 0.5 ? ' - ' . $num(round($o, 1)) . 'px' : '') . ')';
        return ['calc' => $calc, 'fisso' => $piena ? null : $px(($max - 2 * $pad) * $k - $o), 'max' => $max];
    };
    $out = [];
    foreach ([['m', $tel, 390, 320], ['t', $tab, 900, $tel + 1]] as [$bp, $soglia, $tipico, $basso]) {
        $x = $voce($bp, $tipico);
        // la sezione è più stretta del più piccolo schermo della fascia: larghezza fissa
        $out[] = "(max-width: {$soglia}px) " . ($x['sempre'] ?? ($x['fisso'] !== null && $x['max'] <= $basso ? $x['fisso'] : $x['calc']));
    }
    $x = $voce('d', 1440);
    if (isset($x['sempre'])) $out[] = $x['sempre'];
    elseif ($x['fisso'] === null) $out[] = $x['calc'];
    else {
        if ($x['max'] > $tab + 1) $out[] = '(max-width: ' . $x['max'] . 'px) ' . $x['calc'];
        $out[] = $x['fisso'];
    }
    return implode(', ', $out);
}

/**
 * Il segno data-pl-sz su ogni <img> del widget che non ha già srcset o un segno (un widget dentro un widget tiene il suo).
 * $w: il widget dell'albero (tipo, impostazioni). Chiamata da editor_disegna(), solo sul sito (non nella tela).
 */
function vel_img_segna(string $html, array $w, array $col): string {
    if (stripos($html, '<img') === false) return $html;
    try {
        $tipo = (string)($w['tipo'] ?? '');
        $v = function_exists('editor_valori') && isset(editor_definizioni()[$tipo]) ? editor_valori($tipo, (array)($w['impostazioni'] ?? [])) : [];
        $sz = vel_sizes($col, $tipo, $v);
    } catch (Throwable $e) {
        return $html;
    }
    $attr = ' data-pl-sz="' . htmlspecialchars($sz, ENT_QUOTES) . '"';
    return (string)preg_replace_callback('~<img\b[^>]*>~i', function ($m) use ($attr) {
        if (preg_match('~\s(?:srcset|data-pl-sz)\s*=~i', $m[0])) return $m[0];
        return (string)preg_replace('~^<img\b~i', '<img' . $attr, $m[0], 1);
    }, $html);
}

/** Toglie i segni data-pl-sz rimasti (foto senza misure, SVG): la pagina esce senza. */
function vel_togli_segni(string $html): string {
    return str_contains($html, ' data-pl-sz="') ? (string)preg_replace('~ data-pl-sz="[^"]*"~', '', $html) : $html;
}

/**
 * Il sizes per un'<img> con le misure (chiamata da foto_misure_nel_html). $w: larghezza vera della foto.
 * Con il segno: il sizes del layout. Senza: la larghezza scritta nell'<img> se c'è, altrimenti tutta la pagina fino alla
 * larghezza della foto. Le foto lazy con "auto, " davanti.
 */
function vel_sizes_img(string $tag, int $w, bool $lazy): string {
    $sz = function_exists('foto_misure_attr') ? foto_misure_attr($tag, 'data-pl-sz') : null;
    if ($sz === null || $sz === '' || !preg_match('~^[a-z0-9 .:,()*+/-]{1,600}$~i', $sz)) {
        $wa = function_exists('foto_misure_attr') ? foto_misure_attr($tag, 'width') : null;
        $pagina = $wa !== null && ctype_digit($wa) && (int)$wa > 0 && (int)$wa < $w && !str_contains($tag, 'data-pl-dim') ? (int)$wa : $w;
        $sz = '(max-width: ' . $pagina . 'px) 100vw, ' . $pagina . 'px';
    }
    return ($lazy ? 'auto, ' : '') . $sz;
}

/**
 * La prima foto della pagina (quella con fetchpriority="high" che foto_prima_nel_html ha scelto o che il widget ha scritto):
 * loading="eager" esplicito, come chiede il rapporto. Le altre restano come sono.
 */
function vel_prima_eager(string $html): string {
    $pos = stripos($html, '<main id="contenuto"');
    if ($pos === false) $pos = stripos($html, '<body');
    if ($pos === false || !preg_match('~<img\b[^>]*>~i', $html, $m, PREG_OFFSET_CAPTURE, $pos)) return $html;
    [$tag, $off] = $m[0];
    if (!preg_match('~\sfetchpriority\s*=\s*["\']?high~i', $tag) || preg_match('~\sloading\s*=~i', $tag)) return $html;
    // accanto a fetchpriority, così l'ordine degli altri attributi resta quello di prima
    $nuovo = (string)preg_replace('~(\sfetchpriority\s*=\s*(["\']?)high\2)~i', '$1 loading="eager"', $tag, 1);
    return substr_replace($html, $nuovo, $off, strlen($tag));
}

// ------------------------------------------------------------
// "Converti le foto vecchie" (Media): misure, misure piccole e WebP accanto, a giri
// ------------------------------------------------------------

/** Una foto della libreria ha ancora qualcosa da fare? (misure mancanti o vecchie senza le piccole, WebP accanto mancante.) */
function vel_foto_da_fare(string $f): bool {
    $mis = function_exists('foto_misure_leggi') ? foto_misure_leggi($f) : null;
    if (!$mis) return true;
    if (empty($mis['piccole']) && $mis['w'] > 72) return true;
    if (preg_match('/\.(jpe?g|png)$/i', $f) && !is_file($f . '.webp') && !is_file($f . '.webp-no')) return true;
    return false;
}

/** Le JPEG e PNG dei temi installati senza la WebP accanto (percorso sul disco). */
function vel_temi_foto(): array {
    $out = [];
    $radice = function_exists('cms_radice') ? cms_radice() . '/temi' : dirname(__DIR__) . '/temi';
    if (!is_dir($radice)) return $out;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($radice, FilesystemIterator::SKIP_DOTS));
    $n = 0;
    foreach ($it as $file) {
        if (++$n > 20000) break;
        $p = $file->getPathname();
        if (!$file->isFile() || $file->isLink() || !preg_match('/\.(jpe?g|png)$/i', $p) || $file->getSize() > 15 * 1048576) continue;
        $out[] = $p;
    }
    return $out;
}

/** Scrive la WebP accanto a una foto (foto.jpg.webp) se pesa meno; se pesa di più lascia un segno per non riprovare. */
function vel_webp_accanto(string $f): string {
    if (is_file($f . '.webp')) return 'gia';
    if (!function_exists('foto_webp_possibile') || !foto_webp_possibile()) return 'no';
    $info = @getimagesize($f);
    if (!$info || $info[0] < 1 || $info[1] < 1 || max($info[0], $info[1]) > 12000) return 'no';
    try {
        if (foto_motore() === 'gd') {
            if (!foto_memoria_basta($info[0], $info[1])) return 'no';
            $img = @imagecreatefromstring((string)file_get_contents($f));
            if (!$img) return 'no';
            if (!imageistruecolor($img)) imagepalettetotruecolor($img);
            imagealphablending($img, false); imagesavealpha($img, true);
            $tmp = $f . '.webp.tmp';
            $ok = @imagewebp($img, $tmp, defined('FOTO_QUALITA_WEBP') ? FOTO_QUALITA_WEBP : 80);
            imagedestroy($img);
        } else {
            $im = new \Imagick($f); $im->setImageFormat('webp'); $im->setImageCompressionQuality(defined('FOTO_QUALITA_WEBP') ? FOTO_QUALITA_WEBP : 80);
            $tmp = $f . '.webp.tmp'; $ok = $im->writeImage('webp:' . $tmp); $im->clear();
        }
    } catch (Throwable $e) {
        error_log('converti foto: ' . $e->getMessage());
        return 'no';
    }
    if (!$ok || !is_file($tmp) || filesize($tmp) === 0) { @unlink($tmp); return 'no'; }
    if (filesize($tmp) >= filesize($f)) { @unlink($tmp); @file_put_contents($f . '.webp-no', ''); return 'piu'; }
    if (!@rename($tmp, $f . '.webp')) { @unlink($tmp); return 'no'; }
    @chmod($f . '.webp', 0644);
    return 'fatta';
}

/** Il riquadro di Media: quante foto da convertire, quante fatte in questo giro, peso risparmiato, server capace. */
function vel_converti_stato(): array {
    clearstatcache();
    $lib = function_exists('foto_misure_candidati') ? array_keys(foto_misure_candidati()) : [];
    $temi = vel_temi_foto();
    $da = 0; $risp = 0; $conWebp = 0;
    foreach ($lib as $f) {
        if (vel_foto_da_fare($f)) $da++;
        if (is_file($f . '.webp')) { $conWebp++; $risp += max(0, (int)filesize($f) - (int)filesize($f . '.webp')); }
    }
    foreach ($temi as $f) {
        if (!is_file($f . '.webp') && !is_file($f . '.webp-no')) $da++;
        elseif (is_file($f . '.webp')) { $conWebp++; $risp += max(0, (int)filesize($f) - (int)filesize($f . '.webp')); }
    }
    $g = json_decode((string)get_setting(VEL_GIRO_CHIAVE, ''), true);
    return ['totale' => count($lib) + count($temi), 'da_fare' => $da, 'con_webp' => $conWebp, 'risparmio' => $risp,
        'in_corso' => is_array($g) && !empty($g['attivo']), 'fatte' => (int)($g['fatte'] ?? 0), 'errori' => (int)($g['errori'] ?? 0),
        'webp' => function_exists('foto_webp_possibile') && foto_webp_possibile(), 'motore' => function_exists('foto_motore') ? foto_motore() : ''];
}

/** Accende il giro (pulsante di Media, o da solo una volta dopo l'aggiornamento). */
function vel_converti_avvia(): void {
    save_setting(VEL_GIRO_CHIAVE, json_encode(['attivo' => 1, 'fatte' => 0, 'errori' => 0, 'inizio' => time()]));
}

/**
 * Un pezzo del giro, fino a $secondi. Ritorna ['fatte', 'errori', 'restano', 'finito', 'acceso']. Un blocco sul database
 * impedisce due giri insieme (la pagina Media e il cron). Senza giro acceso non fa niente.
 */
function vel_converti_giro(float $secondi = 6.0): array {
    $g = json_decode((string)get_setting(VEL_GIRO_CHIAVE, ''), true);
    $esito = ['fatte' => 0, 'errori' => 0, 'restano' => 0, 'finito' => true, 'acceso' => is_array($g) && !empty($g['attivo'])];
    if (!$esito['acceso']) return $esito;
    if (!function_exists('foto_webp_possibile') || !foto_webp_possibile()) {
        $g['attivo'] = 0; $g['motivo'] = 'webp'; save_setting(VEL_GIRO_CHIAVE, json_encode($g));
        $esito['acceso'] = false; return $esito;
    }
    $blocco = 'plume_vel_converti_' . md5(DB_NAME . '|' . DB_PREFIX);
    if ((int)db()->query('SELECT GET_LOCK(' . db()->quote($blocco) . ', 0)')->fetchColumn() !== 1) { $esito['finito'] = false; return $esito; }
    try {
        $fine = microtime(true) + max(0.5, $secondi);
        @set_time_limit((int)ceil($secondi) + 30);
        $saltate = array_values(array_filter((array)($g['saltate'] ?? []), 'is_string'));
        $restano = 0;
        $lavora = function (string $f, callable $fai) use (&$esito, &$saltate, &$restano, $fine) {
            $k = substr(md5($f), 0, 12);
            if (in_array($k, $saltate, true)) return;
            if (microtime(true) > $fine) { $restano++; return; }
            if ($fai($f)) $esito['fatte']++; else { $esito['errori']++; if (count($saltate) < 2000) $saltate[] = $k; }
        };
        foreach (array_keys(foto_misure_candidati()) as $f) {
            if (!vel_foto_da_fare($f)) continue;
            $lavora($f, function ($f) {
                $ok = true;
                $mis = foto_misure_leggi($f);
                if (!$mis || (empty($mis['piccole']) && $mis['w'] > 72)) $ok = !empty(foto_misure_crea($f)['fatto']);
                if (preg_match('/\.(jpe?g|png)$/i', $f) && !is_file($f . '.webp') && !is_file($f . '.webp-no')) $ok = vel_webp_accanto($f) !== 'no' && $ok;
                return $ok;
            });
        }
        foreach (vel_temi_foto() as $f) {
            if (is_file($f . '.webp') || is_file($f . '.webp-no')) continue;
            $lavora($f, fn($f) => vel_webp_accanto($f) !== 'no');
        }
        $esito['restano'] = $restano;
        $esito['finito'] = $restano === 0;
        $g['fatte'] = (int)($g['fatte'] ?? 0) + $esito['fatte'];
        $g['errori'] = (int)($g['errori'] ?? 0) + $esito['errori'];
        $g['saltate'] = $saltate;
        if ($esito['finito']) { $g['attivo'] = 0; $g['saltate'] = []; $g['fine'] = time(); }
        save_setting(VEL_GIRO_CHIAVE, json_encode($g));
    } finally {
        db()->query('SELECT RELEASE_LOCK(' . db()->quote($blocco) . ')');
    }
    return $esito;
}

/**
 * Le foto dei temi in WebP a chi la accetta: come foto_webp_nel_html() per le immagini, ma per /temi/<tema>/....jpg|png con la
 * WebP accanto (fatta da "Converti le foto vecchie"). Solo negli attributi delle immagini e nei <style>.
 */
function vel_temi_webp_nel_html(string $html): string {
    if (!str_contains($html, '/temi/')) return $html;
    $radice = function_exists('cms_radice') ? cms_radice() : dirname(__DIR__);
    $cartella = function_exists('cms_base') ? rtrim((string)cms_base(), '/') : '';
    $re = '~((?:https?://[A-Za-z0-9.:-]+)?' . preg_quote($cartella, '~') . ')(/temi/[A-Za-z0-9_./%-]+?\.(?:jpe?g|png))(?=[\s"\'),&?#]|$)~i';
    $visti = [];
    $cambia = function (string $t) use ($re, $radice, &$visti) {
        return (string)preg_replace_callback($re, function ($m) use ($radice, &$visti) {
            $rel = rawurldecode($m[2]);
            if (str_contains($rel, '..')) return $m[0];
            $visti[$rel] ??= is_file($radice . $rel . '.webp');
            return $visti[$rel] ? $m[0] . '.webp' : $m[0];
        }, $t);
    };
    $html = (string)preg_replace_callback('~(<img\b[^>]*?\s(?:src|srcset)=)(["\'])(.*?)\2~is', fn($m) => $m[1] . $m[2] . $cambia($m[3]) . $m[2], $html);
    return (string)preg_replace_callback('~(<style\b[^>]*>)(.*?)(</style>)~is', fn($m) => $m[1] . $cambia($m[2]) . $m[3], $html);
}
