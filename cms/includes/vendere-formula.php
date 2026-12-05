<?php
/**
 * 3.0.0: il valutatore delle formule del widget Calcolatore (gruppo vendere). Scritto a mano, senza eval: un tokenizzatore,
 * un parser a discesa ricorsiva che costruisce un albero, una valutazione dell'albero. La stessa grammatica, con le stesse
 * regole e gli stessi limiti, sta in sito/assets/vendere.js (vvFormula): la prova prove/vendere300-cli.php confronta i due
 * lati sulle stesse espressioni.
 *
 * Grammatica:
 *   espr     := confronto
 *   confronto:= somma ( ('<' | '>' | '<=' | '>=' | '==' | '!=') somma )?
 *   somma    := prodotto ( ('+' | '-') prodotto )*
 *   prodotto := unario ( ('*' | '/') unario )*
 *   unario   := '-' unario | '+' unario | potenza
 *   potenza  := postfisso ( '^' unario )?
 *   postfisso:= primario '%'?                         (20% vale 0,2)
 *   primario := numero | nome | nome '(' espr ( (',' | ';') espr )* ')' | '(' espr ')'
 * Numeri con il punto per i decimali (1.5). Nomi: i campi del calcolatore (minuscole, cifre, trattino basso).
 * Funzioni: se(condizione; sì; no), min, max, arrotonda(x; decimali), arrotonda_su, arrotonda_giu, abs, radice.
 * Limiti: formula fino a 1000 caratteri, 300 pezzi, 30 livelli di parentesi, numeri fino a 1e15, esponente fino a 1000 (le rate di un mutuo di trenta anni: -360).
 * Ogni errore (divisione per zero, risultato infinito, nome sconosciuto) dà null: il widget mostra il trattino.
 */

const VV_FORMULA_MAX = 1000;
const VV_FORMULA_PEZZI = 300;
const VV_FORMULA_LIVELLI = 30;
const VV_FORMULA_FUNZIONI = ['se' => [3, 3], 'min' => [1, 20], 'max' => [1, 20], 'arrotonda' => [1, 2], 'arrotonda_su' => [1, 2], 'arrotonda_giu' => [1, 2], 'abs' => [1, 1], 'radice' => [1, 1]];

/** I pezzi della formula, oppure una stringa con l'errore. */
function vv_formula_pezzi(string $f): array|string {
    if (strlen($f) > VV_FORMULA_MAX) return 'La formula è troppo lunga (al massimo ' . VV_FORMULA_MAX . ' caratteri).';
    $out = []; $i = 0; $n = strlen($f);
    while ($i < $n) {
        $c = $f[$i];
        if ($c === ' ' || $c === "\t" || $c === "\n" || $c === "\r") { $i++; continue; }
        if (ctype_digit($c) || ($c === '.' && $i + 1 < $n && ctype_digit($f[$i + 1]))) {
            if (!preg_match('/\G\d*(?:\.\d+)?/', $f, $m, 0, $i) || $m[0] === '') return 'Numero non valido.';
            if (strlen($m[0]) > 20) return 'Numero troppo lungo.';
            $out[] = ['n', (float)$m[0]]; $i += strlen($m[0]);
        } elseif (ctype_alpha($c) || $c === '_') {
            preg_match('/\G[A-Za-z_][A-Za-z0-9_]*/', $f, $m, 0, $i);
            if (strlen($m[0]) > 40) return 'Nome troppo lungo.';
            $out[] = ['v', strtolower($m[0])]; $i += strlen($m[0]);
        } elseif (in_array(substr($f, $i, 2), ['<=', '>=', '==', '!='], true)) {
            $out[] = ['o', substr($f, $i, 2)]; $i += 2;
        } elseif (str_contains('+-*/^%()<>,;', $c)) {
            $out[] = ['o', $c === ';' ? ',' : $c]; $i++;
        } else {
            return 'Carattere non ammesso nella formula: «' . (mb_check_encoding($c, 'UTF-8') ? $c : '?') . '».';
        }
        if (count($out) > VV_FORMULA_PEZZI) return 'La formula è troppo lunga (troppi pezzi).';
    }
    if (!$out) return 'La formula è vuota.';
    return $out;
}

/** L'albero della formula: ['ok' => albero] oppure ['errore' => testo]. $nomi: i nomi dei campi ammessi. */
function vv_formula_analizza(string $f, array $nomi): array {
    $p = vv_formula_pezzi($f);
    if (is_string($p)) return ['errore' => $p];
    $st = ['p' => $p, 'i' => 0, 'liv' => 0, 'nomi' => array_flip($nomi)];
    try {
        $a = vv_f_confronto($st);
        if ($st['i'] < count($p)) throw new RuntimeException('C\'è qualcosa in più alla fine della formula.');
        return ['ok' => $a];
    } catch (RuntimeException $e) {
        return ['errore' => $e->getMessage()];
    }
}

function vv_f_guarda(array &$st): ?array { return $st['p'][$st['i']] ?? null; }
function vv_f_op(array &$st, string ...$op): ?string {
    $t = $st['p'][$st['i']] ?? null;
    if ($t && $t[0] === 'o' && in_array($t[1], $op, true)) { $st['i']++; return $t[1]; }
    return null;
}
function vv_f_confronto(array &$st): array {
    $a = vv_f_somma($st);
    if ($o = vv_f_op($st, '<', '>', '<=', '>=', '==', '!=')) $a = ['b', $o, $a, vv_f_somma($st)];
    return $a;
}
function vv_f_somma(array &$st): array {
    $a = vv_f_prodotto($st);
    while ($o = vv_f_op($st, '+', '-')) $a = ['b', $o, $a, vv_f_prodotto($st)];
    return $a;
}
function vv_f_prodotto(array &$st): array {
    $a = vv_f_unario($st);
    while ($o = vv_f_op($st, '*', '/')) $a = ['b', $o, $a, vv_f_unario($st)];
    return $a;
}
function vv_f_unario(array &$st): array {
    if (++$st['liv'] > VV_FORMULA_LIVELLI * 3) throw new RuntimeException('La formula ha troppi livelli.');
    if ($o = vv_f_op($st, '-', '+')) { $x = vv_f_unario($st); $st['liv']--; return $o === '-' ? ['u', $x] : $x; }
    $x = vv_f_potenza($st);
    $st['liv']--;
    return $x;
}
function vv_f_potenza(array &$st): array {
    $a = vv_f_postfisso($st);
    if (vv_f_op($st, '^')) $a = ['b', '^', $a, vv_f_unario($st)];
    return $a;
}
function vv_f_postfisso(array &$st): array {
    $a = vv_f_primario($st);
    if (vv_f_op($st, '%')) $a = ['b', '/', $a, ['n', 100.0]];
    return $a;
}
function vv_f_primario(array &$st): array {
    $t = vv_f_guarda($st);
    if (!$t) throw new RuntimeException('La formula finisce a metà.');
    if ($t[0] === 'n') {
        $st['i']++;
        if (abs($t[1]) > 1e15) throw new RuntimeException('Numero troppo grande.');
        return ['n', $t[1]];
    }
    if ($t[0] === 'v') {
        $st['i']++;
        if (vv_f_op($st, '(')) {
            if (!isset(VV_FORMULA_FUNZIONI[$t[1]])) throw new RuntimeException('Funzione sconosciuta: «' . $t[1] . '». Ammesse: ' . implode(', ', array_keys(VV_FORMULA_FUNZIONI)) . '.');
            if (++$st['liv'] > VV_FORMULA_LIVELLI) throw new RuntimeException('Troppe parentesi una dentro l\'altra.');
            $arg = [vv_f_confronto($st)];
            while (vv_f_op($st, ',')) { $arg[] = vv_f_confronto($st); if (count($arg) > 20) throw new RuntimeException('Troppi valori in una funzione.'); }
            if (!vv_f_op($st, ')')) throw new RuntimeException('Manca una parentesi chiusa.');
            $st['liv']--;
            [$min, $max] = VV_FORMULA_FUNZIONI[$t[1]];
            if (count($arg) < $min || count($arg) > $max) throw new RuntimeException('La funzione «' . $t[1] . '» vuole ' . ($min === $max ? $min : "da $min a $max") . ' valori.');
            return ['f', $t[1], $arg];
        }
        if (!isset($st['nomi'][$t[1]])) throw new RuntimeException('Nome sconosciuto: «' . $t[1] . '». Usa i nomi dei campi.');
        return ['v', $t[1]];
    }
    if ($t[0] === 'o' && $t[1] === '(') {
        $st['i']++;
        if (++$st['liv'] > VV_FORMULA_LIVELLI) throw new RuntimeException('Troppe parentesi una dentro l\'altra.');
        $a = vv_f_confronto($st);
        if (!vv_f_op($st, ')')) throw new RuntimeException('Manca una parentesi chiusa.');
        $st['liv']--;
        return $a;
    }
    throw new RuntimeException('Simbolo fuori posto: «' . $t[1] . '».');
}

/** Arrotonda come il lato del browser (metà verso l'esterno), senza il pre-arrotondamento di round(). */
function vv_arrotonda(float $x, int $d = 0): float {
    $d = max(0, min(6, $d));
    $f = 10 ** $d;
    return ($x < 0 ? -1 : 1) * floor(abs($x) * $f + 0.5) / $f;
}

/** Il valore dell'albero con questi valori dei campi. Null per ogni errore. */
function vv_formula_valuta(array $a, array $val): ?float {
    try { $r = vv_f_val($a, $val); return is_finite($r) ? $r : null; } catch (RuntimeException $e) { return null; }
}

function vv_f_val(array $a, array $val): float {
    switch ($a[0]) {
        case 'n': return $a[1];
        case 'v': $x = $val[$a[1]] ?? 0; return is_numeric($x) ? (float)$x : 0.0;
        case 'u': return -vv_f_val($a[1], $val);
        case 'b':
            $x = vv_f_val($a[2], $val); $y = vv_f_val($a[3], $val);
            switch ($a[1]) {
                case '+': $r = $x + $y; break;
                case '-': $r = $x - $y; break;
                case '*': $r = $x * $y; break;
                case '/': if ($y == 0) throw new RuntimeException('div0'); $r = $x / $y; break;
                case '^':
                    if (abs($y) > 1000) throw new RuntimeException('esponente');
                    if ($x < 0 && floor($y) != $y) throw new RuntimeException('radice di un negativo');
                    if ($x == 0 && $y < 0) throw new RuntimeException('div0');
                    $r = $x ** $y; break;
                case '<': return $x < $y ? 1.0 : 0.0;
                case '>': return $x > $y ? 1.0 : 0.0;
                case '<=': return $x <= $y ? 1.0 : 0.0;
                case '>=': return $x >= $y ? 1.0 : 0.0;
                case '==': return abs($x - $y) < 1e-9 ? 1.0 : 0.0;
                case '!=': return abs($x - $y) < 1e-9 ? 0.0 : 1.0;
                default: throw new RuntimeException('op');
            }
            if (!is_finite($r) || abs($r) > 1e300) throw new RuntimeException('infinito');
            return (float)$r;
        case 'f':
            $arg = $a[2];
            if ($a[1] === 'se') return vv_f_val($arg[0], $val) != 0 ? vv_f_val($arg[1], $val) : vv_f_val($arg[2], $val);
            $v = array_map(fn($x) => vv_f_val($x, $val), $arg);
            $d = isset($v[1]) ? (int)vv_arrotonda($v[1]) : 0;
            $d = max(0, min(6, $d));
            switch ($a[1]) {
                case 'min': return min($v);
                case 'max': return max($v);
                case 'abs': return abs($v[0]);
                case 'radice': if ($v[0] < 0) throw new RuntimeException('radice'); return sqrt($v[0]);
                case 'arrotonda': return vv_arrotonda($v[0], $d);
                case 'arrotonda_su': $f = 10 ** $d; return ceil($v[0] * $f - 1e-9) / $f;
                case 'arrotonda_giu': $f = 10 ** $d; return floor($v[0] * $f + 1e-9) / $f;
            }
    }
    throw new RuntimeException('nodo');
}

/** Comodo: analizza e valuta in un colpo. ['valore' => float|null, 'errore' => ''] */
function vv_formula(string $f, array $val): array {
    $a = vv_formula_analizza($f, array_keys($val));
    if (isset($a['errore'])) return ['valore' => null, 'errore' => $a['errore']];
    $r = vv_formula_valuta($a['ok'], $val);
    return ['valore' => $r, 'errore' => $r === null ? 'Con questi valori il calcolo non si fa (per esempio una divisione per zero).' : ''];
}

/** Un numero all'italiana: 1.234,5 con i decimali scelti (dopo l'arrotondamento di vv_arrotonda). */
function vv_numero_it(float $x, int $dec = 0): string {
    $dec = max(0, min(6, $dec));
    $x = vv_arrotonda($x, $dec);
    $neg = $x < 0; $x = abs($x);
    $s = number_format($x, $dec, ',', '.');
    return ($neg && trim($s, '0,.') !== '' ? '-' : '') . $s;
}
