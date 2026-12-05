<?php
/**
 * 3.0.0 (gruppo nucleo): le capacità che valgono per tutti gli elementi dell'editor. Caricato da editor-controlli.php.
 *
 *   nucleo-condizioni.php   "Quando si vede" (giorni, ore, date, membri, campagna, provenienza)
 *   nucleo-dati.php         i dati presi dal sito nei testi e nei link ({{dato:telefono}}, {{campo:titolo}} nelle schede)
 *   nucleo-globali.php      le sezioni globali (modelli di tipo "globale" richiamati dalle pagine)
 *   nucleo-schede.php       le schede disegnate con l'editor per i widget elenco (modelli di tipo "scheda")
 *   nucleo-ab.php           la prova A/B di una sezione
 *   nucleo-varianti.php     i testi diversi secondo la campagna, il sito di provenienza, la prima visita o il ritorno
 *   nucleo-ai.php           Scrivi con l'AI dentro l'editor
 *
 * Il disegno passa da qui in un punto solo: nucleo_albero_prepara(), chiamata in cima a editor_disegna(). Prende l'albero
 * salvato e, solo se trova qualcosa di suo (chiavi wn_* nelle impostazioni), lo cambia: sostituisce le sezioni globali, sceglie
 * la variante della prova A/B, toglie gli elementi che non si vedono, cambia i testi delle varianti. Un albero senza niente di
 * questo torna identico (stesso array), e la pagina esce identica al byte. I dati del sito si sostituiscono alla fine del disegno
 * (nucleo_dati_sostituisci), solo se nell'HTML c'è "{{dato:" o "{{campo:".
 */

foreach (['nucleo-condizioni.php', 'nucleo-dati.php', 'nucleo-globali.php', 'nucleo-schede.php', 'nucleo-ab.php', 'nucleo-varianti.php', 'nucleo-ai.php'] as $_nucleo_f) {
    if (is_file(__DIR__ . '/' . $_nucleo_f)) require_once __DIR__ . '/' . $_nucleo_f;
}
unset($_nucleo_f);

/** I controlli nascosti (nella definizione per la validazione, non nel pannello): 'nascosto' => true li salta editor.js. */
function nucleo_controlli_nascosti(string $per): array {
    $c = [];
    if ($per === 'sezione') {
        $c[] = ec('wn_globale', 'numero', 'Sezione globale', 0, 'avanzate', ['nascosto' => true, 'min' => 0, 'max' => 999999999]);
        $c[] = ec('wn_ab_prova', 'numero', 'Prova A/B', 0, 'avanzate', ['nascosto' => true, 'min' => 0, 'max' => 999999999]);
        $c[] = ec('wn_ab_di', 'testo', 'Variante B di', '', 'avanzate', ['nascosto' => true]);
    }
    return $c;
}

/** I controlli del nucleo per un widget (dopo i suoi, prima di quelli comuni): disegno della scheda, testi diversi per chi arriva. */
function nucleo_controlli_widget(string $tipo): array {
    return array_merge(function_exists('nucleo_varianti_controlli') ? nucleo_varianti_controlli($tipo) : [], function_exists('nucleo_schede_controlli') ? nucleo_schede_controlli($tipo) : []);
}

/** Pulizia dei campi nascosti: zeri e id non validi via. */
function nucleo_pulisci(array &$out): void {
    foreach (['wn_globale', 'wn_ab_prova'] as $k) if (isset($out[$k])) { if ((int)$out[$k] <= 0) unset($out[$k]); else $out[$k] = (int)$out[$k]; }
    if (isset($out['wn_ab_di']) && !preg_match('/^[a-z0-9]{4,12}$/', (string)$out['wn_ab_di'])) unset($out['wn_ab_di']);
    if (function_exists('nucleo_condizioni_pulisci')) nucleo_condizioni_pulisci($out);
    if (function_exists('nucleo_varianti_pulisci')) nucleo_varianti_pulisci($out);
}

/** C'è qualcosa del nucleo nelle impostazioni di questo elemento? */
function nucleo_ha_chiavi(array $imp): bool {
    foreach ($imp as $k => $_) if (is_string($k) && str_starts_with($k, 'wn_')) return true;
    return false;
}

/** L'albero ha almeno un elemento con chiavi del nucleo? (veloce: guarda le chiavi, niente database) */
function nucleo_albero_ha(array $albero): bool {
    foreach ($albero['elementi'] ?? [] as $s) {
        if (nucleo_ha_chiavi((array)($s['impostazioni'] ?? []))) return true;
        foreach ((array)($s['figli'] ?? []) as $c) {
            if (nucleo_ha_chiavi((array)($c['impostazioni'] ?? []))) return true;
            foreach ((array)($c['figli'] ?? []) as $w) if (nucleo_ha_chiavi((array)($w['impostazioni'] ?? []))) return true;
        }
    }
    return false;
}

/** Aggiunge un attributo data-* agli attributi dell'elemento (scheda Avanzate): serve ai segni nella tela. */
function nucleo_attributo(array &$imp, string $nome, string $valore): void {
    $valore = str_replace(["\r", "\n"], ' ', $valore);
    $imp['attributi'] = trim((string)($imp['attributi'] ?? '') . "\n" . $nome . '=' . mb_substr($valore, 0, 300));
}

/**
 * L'albero da disegnare. Sul sito: sezioni globali al loro posto, una sola variante per prova A/B, elementi nascosti via, testi
 * delle varianti. Nella tela ($anteprima): tutto si vede, con i segni (attributo data-wn-segno, che nucleo-tela.js mostra).
 */
function nucleo_albero_prepara(array $albero, bool $anteprima): array {
    if (!nucleo_albero_ha($albero)) return $albero;
    $out = [];
    $sezioni = $albero['elementi'] ?? [];
    // Le varianti B per la sezione A: [id A => sezione B]
    $bDi = [];
    foreach ($sezioni as $s) { $di = (string)($s['impostazioni']['wn_ab_di'] ?? ''); if ($di !== '') $bDi[$di] = $s; }
    foreach ($sezioni as $s) {
        $imp = (array)($s['impostazioni'] ?? []);
        if (!empty($imp['wn_ab_di'])) {
            // Una variante B si disegna con la sua A (qui sotto); senza la sua A non esce.
            if ($anteprima) {
                $haA = false; foreach ($sezioni as $x) if (($x['id'] ?? '') === $imp['wn_ab_di']) $haA = true;
                if (!$haA) { nucleo_attributo($s['impostazioni'], 'data-wn-segno', 'Variante B senza la sua A: sul sito non esce'); $out[] = nucleo_elemento_prepara($s, true, 'sezione'); }
            }
            continue;
        }
        // Prova A/B
        if (!empty($imp['wn_ab_prova']) && function_exists('nucleo_ab_scegli')) {
            $b = $bDi[(string)($s['id'] ?? '')] ?? null;
            if ($anteprima) {
                nucleo_attributo($s['impostazioni'], 'data-wn-segno', 'Prova A/B: variante A');
                foreach (nucleo_globale_espandi($s, true) as $x) $out[] = nucleo_elemento_prepara($x, true, 'sezione');
                if ($b) {
                    nucleo_attributo($b['impostazioni'], 'data-wn-segno', 'Prova A/B: variante B');
                    foreach (nucleo_globale_espandi($b, true) as $x) $out[] = nucleo_elemento_prepara($x, true, 'sezione');
                }
                continue;
            }
            $quale = nucleo_ab_scegli((int)$imp['wn_ab_prova'], (string)($s['id'] ?? ''), $b !== null);
            if ($quale === 'b' && $b) $s = $b;
        }
        foreach (nucleo_globale_espandi($s, $anteprima) as $x) {
            $x = nucleo_elemento_prepara($x, $anteprima, 'sezione');
            if ($x !== null) $out[] = $x;
        }
    }
    $albero['elementi'] = $out;
    return $albero;
}

/** Una sezione globale diventa le sezioni del suo modello (o resta com'è). Funzione di riserva se nucleo-globali.php manca. */
function nucleo_globale_espandi(array $s, bool $anteprima): array {
    if (!empty($s['impostazioni']['wn_globale']) && function_exists('nucleo_globali_sezioni')) return nucleo_globali_sezioni($s, $anteprima);
    return [$s];
}

/** Un elemento (sezione, colonna, widget) con i suoi figli: null se non si vede; nella tela, con il segno. */
function nucleo_elemento_prepara(array $el, bool $anteprima, string $livello): ?array {
    $imp = (array)($el['impostazioni'] ?? []);
    if (nucleo_ha_chiavi($imp)) {
        if (function_exists('nucleo_cond_ha') && nucleo_cond_ha($imp)) {
            if ($anteprima) nucleo_attributo($el['impostazioni'], 'data-wn-segno', nucleo_cond_testo($imp));
            elseif (!nucleo_cond_visibile($imp)) return null;
        }
        if ($livello === 'widget' && !empty($imp['wn_varianti']) && function_exists('nucleo_varianti_applica')) $el = nucleo_varianti_applica($el, $anteprima);
    }
    if ($livello !== 'widget' && !empty($el['figli'])) {
        $figli = [];
        foreach ($el['figli'] as $f) {
            $f = nucleo_elemento_prepara($f, $anteprima, $livello === 'sezione' ? 'colonna' : 'widget');
            if ($f === null) continue;
            if (isset($f['_wn_gemelli'])) { foreach ($f['_wn_gemelli'] as $g) $figli[] = $g; continue; } // varianti per prima visita e ritorno
            $figli[] = $f;
        }
        $el['figli'] = $figli;
    }
    return $el;
}

/** Un errore da mostrare a chi usa l'editor (messaggio in parole, codice HTTP). */
class NucleoErrore extends RuntimeException {}

/** Quello che serve a nucleo.js nell'editor (D.nucleo). */
function nucleo_editor_dati(string $tipo, array $pagina, bool $modello): array {
    $admin = function_exists('is_admin') && is_admin();
    $tipoModello = $modello ? (string)($pagina['tipo'] ?? '') : '';
    return [
        'dati' => function_exists('nucleo_dati_menu') ? nucleo_dati_menu() : [],
        'scheda' => $tipoModello === 'scheda',
        // Le sezioni globali e le prove A/B si creano dalle pagine (non dentro un header, un footer, un popup o un'altra globale).
        'globali' => $admin && !$modello && function_exists('nucleo_globali_crea'),
        'globaliNomi' => function_exists('nucleo_globali_nomi') ? (object)nucleo_globali_nomi() : (object)[],
        'ab' => $admin && !$modello && function_exists('nucleo_ab_crea'),
        'ai' => function_exists('nucleo_ai_pronta') && nucleo_ai_pronta() && function_exists('nucleo_ai_puo') && nucleo_ai_puo(),
    ];
}

/** Il corpo della tela per una sezione globale (come una pagina) o per un disegno della scheda (largo come una scheda). */
function nucleo_tela_corpo(string $tipo): string {
    if ($tipo === 'scheda') return '<div class="wn-tela-scheda" style="max-width:380px;margin:40px auto;padding:0 16px"><p style="font:13px/1.4 system-ui,sans-serif;opacity:.75;margin:0 0 12px">Il disegno di una scheda: esce una volta per ogni voce dell\'elenco, con i dati della voce al posto dei segnaposto.</p><div class="ed-pagina" id="ed-pagina"></div></div>';
    return '<div class="ed-pagina" id="ed-pagina"></div>';
}

/** Le chiamate del nucleo da admin/editor-api.php (token, pagina e permessi già controllati). Errori: NucleoErrore. */
function nucleo_editor_api(string $azione, string $tipo, ?array $pagina): array {
    $admin = function_exists('is_admin') && is_admin();
    switch ($azione) {
        case 'nucleo_globale_salva':
            if (!$admin) throw new NucleoErrore('Le sezioni globali le crea un amministratore.', 403);
            if ($tipo === 'modelli') throw new NucleoErrore('Una sezione globale si crea da una pagina o da un articolo.', 400);
            $s = json_decode((string)($_POST['sezione'] ?? ''), true);
            if (!is_array($s) || ($s['tipo'] ?? '') !== 'sezione') throw new NucleoErrore('La sezione non è leggibile.');
            return ['modello' => nucleo_globali_crea((string)($_POST['nome'] ?? ''), $s)];
        case 'nucleo_globale_albero':
            return ['sezioni' => nucleo_globali_stacca((int)($_POST['modello'] ?? 0))];
        case 'nucleo_ab_crea':
            if (!$admin) throw new NucleoErrore('Le prove A/B le crea un amministratore.', 403);
            if (!function_exists('nucleo_ab_crea') || $tipo === 'modelli') throw new NucleoErrore('Non disponibile qui.', 400);
            return ['prova' => nucleo_ab_crea((string)($_POST['nome'] ?? ''), $tipo, (int)($pagina['id'] ?? 0), (string)($_POST['sezione'] ?? ''))];
        case 'nucleo_ai':
            if (!function_exists('nucleo_ai_scrivi')) throw new NucleoErrore('Scrivi con l\'AI non è disponibile.', 404);
            return ['testo' => nucleo_ai_scrivi((string)($_POST['modo'] ?? ''), (string)($_POST['testo'] ?? ''), (string)($_POST['chiedi'] ?? ''), (string)($_POST['contesto'] ?? ''))];
    }
    throw new NucleoErrore('Azione sconosciuta.', 400);
}
