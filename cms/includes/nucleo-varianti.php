<?php
/**
 * 3.0.0 (nucleo): i testi diversi per chi arriva in un certo modo (personalizzazione), nei widget Titolo, Testo, Pulsanti,
 * Invito e Invito all'azione. Campo "Testi diversi per chi arriva" (wn_varianti, scheda Contenuto): ogni voce dice quando vale e
 * i testi che cambia (vuoti: restano quelli di sempre). Vale la prima voce che corrisponde.
 *
 *   campagna / sorgente   utm_campaign o utm_source uguale al valore (o che lo contiene, con "contiene")   deciso dal server
 *   provenienza           il sito da cui arriva (Referer) contiene il valore                               deciso dal server
 *   prima / ritorno       prima visita o ritorno: SOLO con il consenso del banner dei cookie (localStorage seo_consenso = si),
 *                         deciso nel browser da sito/assets/nucleo-visita.js; senza consenso esce il testo di sempre
 * Niente posizione geografica: il CMS non sa da dove arriva una persona e non lo chiede (una stima dall'IP sarebbe imprecisa e
 * andrebbe dichiarata nell'informativa).
 *
 * Le voci decise dal server tolgono la pagina dalle pagine pronte (pp_no): la pagina cambia con l'indirizzo e con il Referer.
 * Prima visita e ritorno no: la pagina contiene tutte e due le versioni del widget (quella di sempre e quella diversa, nascosta) e
 * lo script mostra quella giusta, così la pagina resta uguale per tutti e può stare nelle pagine pronte.
 */

const NUCLEO_VAR_QUANDO = ['' => 'Scegli quando', 'campagna' => 'Arriva da una campagna (utm_campaign)', 'sorgente' => 'Arriva da una sorgente (utm_source)',
    'provenienza' => 'Arriva da un sito (indirizzo di provenienza)', 'prima' => 'È la prima visita (solo con il consenso ai cookie)', 'ritorno' => 'È tornato (solo con il consenso ai cookie)'];
// Per widget: campo della voce => chiave del widget (pulsante e link del primo pulsante per Pulsanti).
const NUCLEO_VAR_MAPPA = [
    'titolo' => ['titolo' => 'testo', 'testo' => 'sottotitolo'],
    'testo' => ['testo' => 'contenuto'],
    'pulsanti' => ['pulsante' => 'voci.0.testo', 'link' => 'voci.0.link'],
    'cta' => ['titolo' => 'titolo', 'testo' => 'testo', 'pulsante' => 'pulsante_testo', 'link' => 'pulsante_link'],
    'invito_libero' => ['titolo' => 'titolo', 'testo' => 'testo', 'pulsante' => 'pulsante_testo'],
];

if (function_exists('editor_registra_asset')) editor_registra_asset('wn_visita', ['js' => 'nucleo-visita.js', 'css' => 'nucleo-visita.css', 'segno' => 'data-wn-visita=']);

/** Il controllo per i widget della mappa (da editor_definizioni(), tramite nucleo_controlli_widget()). */
function nucleo_varianti_controlli(string $tipo): array {
    $m = NUCLEO_VAR_MAPPA[$tipo] ?? null;
    if (!$m) return [];
    $nomi = ['titolo' => 'Titolo', 'testo' => 'Testo', 'pulsante' => 'Testo del pulsante', 'link' => 'Link del pulsante'];
    $campi = [ec('quando', 'scelta', 'Quando', '', 'contenuto', ['opzioni' => NUCLEO_VAR_QUANDO]),
        ec('modo', 'scelta', 'Come confronto', 'uguale', 'contenuto', ['opzioni' => ['uguale' => 'Uguale a', 'contiene' => 'Contiene']]),
        ec('valore', 'testo', 'Valore (nome della campagna, della sorgente o del sito)', '')];
    foreach ($m as $k => $_) $campi[] = ec($k, $k === 'testo' && $tipo === 'testo' ? 'ricco' : ($k === 'testo' ? 'testolungo' : 'testo'), $nomi[$k] . ' per loro (vuoto: quello di sempre)', '');
    return [ec('wn_varianti', 'ripetitore', 'Testi diversi per chi arriva', [], 'contenuto', ['sezione' => 'Testi diversi per chi arriva', 'campi' => $campi, 'titolo_voce' => 'valore', 'max_voci' => 10,
        'aiuto' => 'Per chi arriva da una campagna, da un altro sito, la prima volta o di ritorno: un titolo, un testo o un pulsante diverso. Vale la prima voce che corrisponde. Prima visita e ritorno valgono solo se la persona ha accettato i cookie nel banner. Il CMS non sa da dove arriva una persona: niente testi per città o paese.'])];
}

/** Pulizia: voci senza "quando" o (per campagna, sorgente, provenienza) senza valore via. */
function nucleo_varianti_pulisci(array &$out): void {
    if (!isset($out['wn_varianti'])) return;
    if (!is_array($out['wn_varianti'])) { unset($out['wn_varianti']); return; }
    $ok = [];
    foreach ($out['wn_varianti'] as $v) {
        if (!is_array($v) || !isset(NUCLEO_VAR_QUANDO[$v['quando'] ?? '']) || ($v['quando'] ?? '') === '') continue;
        if (in_array($v['quando'], ['campagna', 'sorgente', 'provenienza'], true) && trim((string)($v['valore'] ?? '')) === '') continue;
        $ok[] = $v;
    }
    if ($ok) $out['wn_varianti'] = array_slice($ok, 0, 10); else unset($out['wn_varianti']);
}

/** Questa voce (campagna, sorgente, provenienza) vale per questa richiesta? */
function nucleo_varianti_vale(array $voce): bool {
    $val = mb_strtolower(trim((string)($voce['valore'] ?? '')));
    if ($val === '') return false;
    $q = match ($voce['quando'] ?? '') {
        'campagna' => is_string($_GET['utm_campaign'] ?? null) ? $_GET['utm_campaign'] : '',
        'sorgente' => is_string($_GET['utm_source'] ?? null) ? $_GET['utm_source'] : '',
        'provenienza' => function_exists('nucleo_cond_provenienza') ? nucleo_cond_provenienza() : '',
        default => '',
    };
    $q = mb_strtolower(mb_substr(trim((string)$q), 0, 200));
    if ($q === '') return false;
    return ($voce['quando'] === 'provenienza' || ($voce['modo'] ?? 'uguale') === 'contiene') ? str_contains($q, $val) : $q === $val;
}

/** Il widget con i testi della voce messi al posto dei suoi (solo i campi non vuoti). */
function nucleo_varianti_metti(array $w, array $voce): array {
    foreach (NUCLEO_VAR_MAPPA[$w['tipo']] ?? [] as $k => $dove) {
        $x = $voce[$k] ?? '';
        if (!is_string($x) || trim(strip_tags($x)) === '') continue;
        if (str_starts_with($dove, 'voci.0.')) {
            $sub = substr($dove, 7);
            $voci = $w['impostazioni']['voci'] ?? editor_valori($w['tipo'], [])['voci'] ?? [];
            if (!is_array($voci) || !$voci) continue;
            $voci[0][$sub] = $x;
            $w['impostazioni']['voci'] = $voci;
        } else {
            $w['impostazioni'][$dove] = $x;
        }
    }
    return $w;
}

/**
 * Applica le varianti a un widget (da nucleo_elemento_prepara). Sul sito: la prima voce del server che vale cambia i testi; le voci
 * prima/ritorno diventano un widget gemello nascosto (data-wn-visita) che lo script mostra al posto dell'originale. Nella tela:
 * il widget com'è, con il segno.
 * Ritorna il widget, oppure ['_wn_gemelli' => [originale, gemello...]] quando ci sono gemelli (li stende nucleo_elemento_prepara).
 */
function nucleo_varianti_applica(array $w, bool $anteprima): array {
    $voci = (array)($w['impostazioni']['wn_varianti'] ?? []);
    unset($w['impostazioni']['wn_varianti']);
    if (!$voci || !isset(NUCLEO_VAR_MAPPA[$w['tipo']])) return $w;
    if ($anteprima) {
        $q = array_map(fn($v) => match ($v['quando'] ?? '') { 'prima' => 'prima visita', 'ritorno' => 'ritorno', 'provenienza' => 'da ' . ($v['valore'] ?? ''), default => ($v['quando'] ?? '') . ' ' . ($v['valore'] ?? '') }, $voci);
        nucleo_attributo($w['impostazioni'], 'data-wn-segno', 'Testi diversi per: ' . implode(', ', $q));
        return $w;
    }
    $server = array_values(array_filter($voci, fn($v) => in_array($v['quando'] ?? '', ['campagna', 'sorgente', 'provenienza'], true)));
    if ($server) {
        if (function_exists('pp_no')) pp_no('testi diversi per campagna o provenienza');
        foreach ($server as $v) if (nucleo_varianti_vale($v)) return nucleo_varianti_metti($w, $v);
    }
    $gemelli = [];
    foreach (['prima', 'ritorno'] as $quando) {
        foreach ($voci as $v) {
            if (($v['quando'] ?? '') !== $quando) continue;
            $g = nucleo_varianti_metti($w, $v);
            $g['id'] = preg_replace('/[^a-z0-9]/', '', (string)$w['id']) . substr($quando, 0, 1);
            nucleo_attributo($g['impostazioni'], 'data-wn-visita', $quando);
            nucleo_attributo($g['impostazioni'], 'data-wn-di', (string)$w['id']);
            $gemelli[] = $g;
            break;
        }
    }
    if (!$gemelli) return $w;
    nucleo_attributo($w['impostazioni'], 'data-wn-base', (string)$w['id']);
    return ['_wn_gemelli' => array_merge([$w], $gemelli)];
}
