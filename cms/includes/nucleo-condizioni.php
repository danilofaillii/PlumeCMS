<?php
/**
 * 3.0.0 (gruppo nucleo): "Quando si vede", le condizioni di ogni sezione, colonna e widget. Manuale tecnico, capitolo 3.0.0 nucleo.
 *
 * Nella scheda Avanzate di ogni elemento, sezione "Quando si vede": giorni della settimana, fascia oraria, fra due date (nel fuso
 * del sito, config.php), membri dell'Area riservata entrati o no, chi arriva da una campagna (utm_campaign o utm_source uguale a o
 * che contiene), chi arriva da un sito (il Referer contiene). Telefono e computer restano quelli di sempre, sezione Responsive
 * (classi ed-no-d, ed-no-t, ed-no-m): sono CSS, qui non si ripetono.
 *
 * Tutto si decide sul server: un elemento nascosto non esce nell'HTML. Nella tela dell'editor l'elemento si vede sempre, con un
 * segno "Si vede solo...".
 *
 * Pagine pronte (includes/pagine-pronte.php): giorni e date cambiano a mezzanotte, quando la pagina si rifà comunque; fascia oraria
 * e date con l'ora dicono con pp_scade() quando cambia la prossima volta; campagna e sito di provenienza dipendono dalla richiesta
 * (pp_servi darebbe a chi arriva con utm_campaign la stessa pagina di chi arriva senza), quindi una pagina che li usa chiama pp_no()
 * e non va mai in cache; i membri entrati hanno il cookie dell'Area riservata e la cache li salta già, quindi la copia pronta è
 * sempre quella di chi non è entrato.
 *
 * Una pagina senza condizioni esce identica al byte: nessun controllo nuovo scrive valori, e il disegno guarda le chiavi wn_*
 * dell'albero salvato prima di fare qualunque cosa.
 */

const NUCLEO_COND_GIORNI = [1 => 'Lunedì', 2 => 'Martedì', 3 => 'Mercoledì', 4 => 'Giovedì', 5 => 'Venerdì', 6 => 'Sabato', 7 => 'Domenica'];
const NUCLEO_COND_CHIAVI = ['wn_giorni_modo', 'wn_ora_da', 'wn_ora_a', 'wn_data_da', 'wn_data_a', 'wn_membri', 'wn_campagna_modo', 'wn_provenienza'];

/** I controlli della sezione "Quando si vede" (scheda Avanzate), per sezioni, colonne e widget. */
function nucleo_condizioni_controlli(string $per = 'widget'): array {
    $A = 'avanzate';
    $S = ['sezione' => 'Quando si vede'];
    $c = [];
    $c[] = ec('wn_quando_aiuto', 'intestazione', 'Mostra questo elemento solo a certe condizioni', '', $A, $S + ['aiuto' => 'Lascia tutto vuoto per mostrarlo sempre. Se scegli più condizioni, devono valere tutte insieme. Per telefono e computer usa la sezione Responsive. Nella tela l\'elemento si vede sempre, con un segno.']);
    $c[] = ec('wn_giorni_modo', 'scelta', 'Giorni della settimana', '', $A, $S + ['opzioni' => ['' => 'Tutti i giorni', 'scelti' => 'Solo i giorni che scelgo']]);
    foreach (NUCLEO_COND_GIORNI as $n => $g) $c[] = ec('wn_g' . $n, 'interruttore', $g, false, $A, $S + ['condizione' => ['wn_giorni_modo' => 'scelti']]);
    $c[] = ec('wn_ora_da', 'testo', 'Dalle ore (per esempio 09:00)', '', $A, $S + ['aiuto' => 'Ora del sito. Con "dalle 22:00 alle 06:00" vale anche di notte, a cavallo della mezzanotte.']);
    $c[] = ec('wn_ora_a', 'testo', 'Alle ore (per esempio 13:00)', '', $A, $S);
    $c[] = ec('wn_data_da', 'data_ora', 'Dal giorno', '', $A, $S);
    $c[] = ec('wn_data_a', 'data_ora', 'Fino al giorno', '', $A, $S + ['aiuto' => 'Dopo questo momento l\'elemento sparisce da solo.']);
    $c[] = ec('wn_membri', 'scelta', 'Area riservata', '', $A, $S + ['opzioni' => ['' => 'Tutti', 'entrati' => 'Solo i membri entrati', 'non_entrati' => 'Solo chi non è entrato'], 'aiuto' => 'Serve l\'addon Area riservata acceso: senza, nessuno risulta entrato.']);
    $c[] = ec('wn_campagna_modo', 'scelta', 'Chi arriva da una campagna', '', $A, $S + ['opzioni' => ['' => 'Tutti', 'uguale' => 'Il parametro è uguale a', 'contiene' => 'Il parametro contiene']]);
    $c[] = ec('wn_campagna_param', 'scelta', 'Parametro dell\'indirizzo', 'utm_campaign', $A, $S + ['opzioni' => ['utm_campaign' => 'utm_campaign (nome della campagna)', 'utm_source' => 'utm_source (da dove arriva)'], 'condizione' => ['!wn_campagna_modo' => '']]);
    $c[] = ec('wn_campagna_valore', 'testo', 'Valore', '', $A, $S + ['condizione' => ['!wn_campagna_modo' => ''], 'aiuto' => 'Senza differenza fra maiuscole e minuscole. Una pagina con questa condizione non va nelle pagine pronte.']);
    $c[] = ec('wn_provenienza', 'testo', 'Solo chi arriva da un sito che contiene', '', $A, $S + ['aiuto' => 'Per esempio un nome di dominio. Il browser non sempre dice da dove arriva: senza provenienza la condizione non vale.']);
    return $c;
}

/** Pulizia dei valori (dopo editor_pulisci_valore): ore HH:MM, testi brevi senza caratteri strani. */
function nucleo_condizioni_pulisci(array &$out): void {
    foreach (['wn_ora_da', 'wn_ora_a'] as $k) {
        if (!isset($out[$k])) continue;
        $o = nucleo_cond_ora((string)$out[$k]);
        if ($o === null) unset($out[$k]); else $out[$k] = $o;
    }
    foreach (['wn_campagna_valore' => 100, 'wn_provenienza' => 120] as $k => $max) {
        if (!isset($out[$k])) continue;
        $x = mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F<>"\'`\\\\]/u', '', (string)$out[$k])), 0, $max);
        if ($x === '') unset($out[$k]); else $out[$k] = $x;
    }
    foreach (['wn_data_da', 'wn_data_a', 'wn_giorni_modo', 'wn_membri', 'wn_campagna_modo'] as $k) if (isset($out[$k]) && $out[$k] === '') unset($out[$k]);
    for ($n = 1; $n <= 7; $n++) if (isset($out['wn_g' . $n]) && !$out['wn_g' . $n]) unset($out['wn_g' . $n]);
    if (isset($out['wn_campagna_param']) && $out['wn_campagna_param'] === 'utm_campaign' && empty($out['wn_campagna_modo'])) unset($out['wn_campagna_param']);
}

/** "9", "9:5", "09:05", "21.30" → "HH:MM"; null se non è un'ora. */
function nucleo_cond_ora(string $s): ?string {
    $s = trim(str_replace('.', ':', $s));
    if ($s === '') return null;
    if (!preg_match('/^(\d{1,2})(?::(\d{1,2}))?$/', $s, $m)) return null;
    $h = (int)$m[1]; $i = (int)($m[2] ?? 0);
    if ($h > 24 || $i > 59 || ($h === 24 && $i > 0)) return null;
    return sprintf('%02d:%02d', $h === 24 ? 0 : $h, $i);
}

/** L'elemento ha almeno una condizione salvata? (guarda l'albero salvato, non i valori di partenza) */
function nucleo_cond_ha(array $imp): bool {
    foreach (NUCLEO_COND_CHIAVI as $k) if (isset($imp[$k]) && $imp[$k] !== '' && $imp[$k] !== false) return true;
    return false;
}

/** Minuti dalla mezzanotte di "HH:MM". */
function nucleo_cond_minuti(string $o): int {
    return (int)substr($o, 0, 2) * 60 + (int)substr($o, 3, 2);
}

/**
 * Si vede? $imp: le impostazioni salvate dell'elemento. $adesso per le prove. Dice anche alle pagine pronte quando la risposta
 * cambia (pp_scade) o che dipende dalla richiesta (pp_no).
 */
function nucleo_cond_visibile(array $imp, ?int $adesso = null): bool {
    if (!nucleo_cond_ha($imp)) return true;
    $t = $adesso ?? time();
    $ok = true;
    // Giorni
    if (($imp['wn_giorni_modo'] ?? '') === 'scelti') {
        $g = (int)date('N', $t);
        if (empty($imp['wn_g' . $g])) $ok = false;
    }
    // Fascia oraria (anche a cavallo della mezzanotte)
    $da = isset($imp['wn_ora_da']) ? nucleo_cond_ora((string)$imp['wn_ora_da']) : null;
    $a = isset($imp['wn_ora_a']) ? nucleo_cond_ora((string)$imp['wn_ora_a']) : null;
    if ($da !== null || $a !== null) {
        $ora = (int)date('G', $t) * 60 + (int)date('i', $t);
        $md = $da !== null ? nucleo_cond_minuti($da) : 0;
        $ma = $a !== null ? nucleo_cond_minuti($a) : 1440;
        $dentro = $md <= $ma ? ($ora >= $md && $ora < $ma) : ($ora >= $md || $ora < $ma);
        if (!$dentro) $ok = false;
        // La prossima volta che la fascia cambia: la pagina pronta vale fino a lì.
        if (function_exists('pp_scade')) {
            $oggi = strtotime(date('Y-m-d 00:00:00', $t));
            foreach ([$md, $ma] as $m) {
                if ($m >= 1440) continue;
                $q = $oggi + $m * 60;
                if ($q <= $t) $q += 86400;
                pp_scade($q);
            }
        }
    }
    // Fra due date
    foreach (['wn_data_da' => true, 'wn_data_a' => false] as $k => $inizio) {
        $v = (string)($imp[$k] ?? '');
        if ($v === '' || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $v)) continue;
        $q = strtotime($v . ':00');
        if ($q === false) continue;
        if ($inizio && $t < $q) $ok = false;
        if (!$inizio && $t >= $q) $ok = false;
        if ($q > $t && function_exists('pp_scade')) pp_scade($q);
    }
    // Area riservata
    $mb = (string)($imp['wn_membri'] ?? '');
    if ($mb === 'entrati' || $mb === 'non_entrati') {
        $entrato = nucleo_cond_membro_entrato();
        if (($mb === 'entrati') !== $entrato) $ok = false;
    }
    // Campagna
    $cm = (string)($imp['wn_campagna_modo'] ?? '');
    if ($cm === 'uguale' || $cm === 'contiene') {
        if (function_exists('pp_no')) pp_no('condizione: campagna');
        $param = ($imp['wn_campagna_param'] ?? 'utm_campaign') === 'utm_source' ? 'utm_source' : 'utm_campaign';
        $atteso = mb_strtolower(trim((string)($imp['wn_campagna_valore'] ?? '')));
        $vero = mb_strtolower(nucleo_cond_parametro($param));
        $dentro = $atteso !== '' && $vero !== '' && ($cm === 'uguale' ? $vero === $atteso : str_contains($vero, $atteso));
        if (!$dentro) $ok = false;
    }
    // Sito di provenienza
    $pv = mb_strtolower(trim((string)($imp['wn_provenienza'] ?? '')));
    if ($pv !== '') {
        if (function_exists('pp_no')) pp_no('condizione: provenienza');
        $ref = nucleo_cond_provenienza();
        if ($ref === '' || !str_contains($ref, $pv)) $ok = false;
    }
    return $ok;
}

/** Un parametro dell'indirizzo come testo pulito (utm_campaign, utm_source), al massimo 100 caratteri. */
function nucleo_cond_parametro(string $nome): string {
    $v = $_GET[$nome] ?? '';
    if (!is_string($v)) return '';
    return mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F]/u', '', $v)), 0, 100);
}

/** L'host e il percorso del sito da cui arriva il visitatore (Referer), in minuscolo; '' se manca o se è questo sito. */
function nucleo_cond_provenienza(): string {
    $r = (string)($_SERVER['HTTP_REFERER'] ?? '');
    if ($r === '' || strlen($r) > 1000 || !preg_match('~^https?://~i', $r)) return '';
    $host = strtolower((string)parse_url($r, PHP_URL_HOST));
    if ($host === '') return '';
    $qui = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $qui = (string)preg_replace('/:\d+$/', '', $qui);
    if ($host === $qui) return '';
    return mb_substr($host . (string)parse_url($r, PHP_URL_PATH), 0, 300);
}

/** Un membro dell'Area riservata è entrato in questo browser? Solo con l'addon acceso; senza, no. */
function nucleo_cond_membro_entrato(): bool {
    static $e = null;
    if ($e !== null) return $e;
    $e = false;
    try {
        if (!function_exists('membri_corrente')) {
            $f = dirname(__DIR__) . '/addon/membri/includes/membri.php';
            $acceso = function_exists('cms_addon_attivi') && in_array('membri', cms_addon_attivi(), true);
            if ($acceso && is_file($f)) require_once $f;
        }
        if (function_exists('membri_corrente')) $e = membri_corrente() !== null;
    } catch (Throwable $x) { $e = false; }
    return $e;
}

/** Le condizioni in parole, per il segno nella tela: "Si vede solo lunedì e venerdì, dalle 09:00 alle 13:00...". */
function nucleo_cond_testo(array $imp): string {
    $p = [];
    if (($imp['wn_giorni_modo'] ?? '') === 'scelti') {
        $g = [];
        foreach (NUCLEO_COND_GIORNI as $n => $nome) if (!empty($imp['wn_g' . $n])) $g[] = mb_strtolower($nome);
        if (!$g) return 'Non si vede mai: in "Quando si vede" scegli almeno un giorno';
        $p[] = implode(', ', $g);
    }
    $da = isset($imp['wn_ora_da']) ? nucleo_cond_ora((string)$imp['wn_ora_da']) : null;
    $a = isset($imp['wn_ora_a']) ? nucleo_cond_ora((string)$imp['wn_ora_a']) : null;
    if ($da !== null || $a !== null) $p[] = ($da !== null ? 'dalle ' . $da : '') . ($da !== null && $a !== null ? ' ' : '') . ($a !== null ? 'alle ' . $a : '');
    if (!empty($imp['wn_data_da'])) $p[] = 'dal ' . nucleo_cond_data((string)$imp['wn_data_da']);
    if (!empty($imp['wn_data_a'])) $p[] = 'fino al ' . nucleo_cond_data((string)$imp['wn_data_a']);
    if (($imp['wn_membri'] ?? '') === 'entrati') $p[] = 'ai membri entrati';
    if (($imp['wn_membri'] ?? '') === 'non_entrati') $p[] = 'a chi non è entrato nell\'Area riservata';
    $cm = (string)($imp['wn_campagna_modo'] ?? '');
    if ($cm !== '') $p[] = 'a chi arriva con ' . (($imp['wn_campagna_param'] ?? '') === 'utm_source' ? 'utm_source' : 'utm_campaign') . ($cm === 'uguale' ? ' uguale a ' : ' che contiene ') . '"' . (string)($imp['wn_campagna_valore'] ?? '') . '"';
    if (trim((string)($imp['wn_provenienza'] ?? '')) !== '') $p[] = 'a chi arriva da "' . (string)$imp['wn_provenienza'] . '"';
    return $p ? 'Si vede solo ' . implode(', ', $p) : '';
}

function nucleo_cond_data(string $v): string {
    $t = strtotime($v);
    if ($t === false) return $v;
    return date('d/m/Y', $t) . (substr($v, 11, 5) !== '00:00' ? ' alle ' . substr($v, 11, 5) : '');
}

/** Il segno per la tela dell'editor (solo anteprima): un'etichetta dentro l'elemento, con la classe che lo incornicia. */
function nucleo_cond_segno(array $imp): string {
    $t = nucleo_cond_testo($imp);
    return $t === '' ? '' : '<span class="wn-segno wn-segno-cond" aria-hidden="true">' . h($t) . '</span>';
}

/**
 * Mette il segno dentro il primo tag dell'HTML di un elemento (anteprima): la classe wn-cond sull'elemento e l'etichetta come
 * primo figlio. $html comincia con il tag di apertura dell'elemento.
 */
function nucleo_cond_segna_html(string $html, string $segno, string $classe = 'wn-cond'): string {
    if ($segno === '') return $html;
    $fine = strpos($html, '>');
    if ($fine === false) return $html;
    $apri = substr($html, 0, $fine);
    $apri = preg_replace('/\bclass="/', 'class="' . $classe . ' ', $apri, 1);
    return $apri . '>' . $segno . substr($html, $fine + 1);
}
