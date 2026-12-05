<?php
/**
 * 3.0.0 (nucleo): le sezioni globali. Una sezione salvata come globale diventa un modello di tipo "globale" (includes/modelli.php,
 * stessa tabella di header e footer, stesse versioni dell'editor). Nella pagina resta una sezione "riferimento" con una sola
 * impostazione, wn_globale = id del modello: al disegno (nucleo_albero_prepara) il riferimento lascia il posto alle sezioni
 * pubblicate del modello. Si cambia il modello una volta, cambiano tutte le pagine.
 *
 *   nucleo_globali_sezioni()  il riferimento diventa le sezioni del modello (la bozza nella tela, il pubblicato sul sito)
 *   nucleo_globali_crea()     Salva come sezione globale (dall'editor): modello nuovo, pubblicato, con la sezione dentro
 *   nucleo_globali_dove()     le pagine, gli articoli e i modelli che la usano
 *   nucleo_globali_stacca()   le sezioni da rimettere nella pagina al posto del riferimento (Stacca)
 *
 * Pagine pronte (includes/pagine-pronte.php): ogni salvataggio dal pannello svuota la cartella, quindi un modello cambiato si
 * vede subito in tutte le pagine.
 */

/** Il modello di una sezione globale, solo se è davvero di tipo "globale" e non è nel cestino (una sola lettura per richiesta). */
function nucleo_globali_modello(int $id): ?array {
    static $cache = [];
    if ($id <= 0 || !function_exists('modelli_leggi')) return null;
    if (!array_key_exists($id, $cache)) {
        try { $m = modelli_leggi($id); } catch (Throwable $e) { $m = null; }
        $cache[$id] = ($m && ($m['tipo'] ?? '') === 'globale' && empty($m['cestino'])) ? $m : null;
    }
    return $cache[$id];
}

/**
 * Le sezioni al posto del riferimento. Sul sito quelle pubblicate (nessuna se il modello non è pubblicato o non esiste); nella tela
 * la bozza, con il segno, e i figli senza data-ed-id (_wn_fisso): un clic seleziona il riferimento, che si cambia dal suo editor.
 * Le condizioni "Quando si vede" messe sul riferimento valgono per tutte le sue sezioni. Una globale dentro una globale non si apre.
 */
function nucleo_globali_sezioni(array $rif, bool $anteprima): array {
    $id = (int)($rif['impostazioni']['wn_globale'] ?? 0);
    $m = nucleo_globali_modello($id);
    if (!$m) {
        if (!$anteprima) return [];
        $rif['impostazioni'] = ['attributi' => 'data-wn-segno=Sezione globale che non esiste più: sul sito non esce'];
        return [$rif];
    }
    if (!$anteprima && (($m['status'] ?? '') !== 'published' || trim((string)($m['struttura'] ?? '')) === '')) return [];
    $albero = modelli_albero($m, $anteprima);
    $cond = [];
    foreach ((array)$rif['impostazioni'] as $k => $v) if (is_string($k) && str_starts_with($k, 'wn_') && !in_array($k, ['wn_globale', 'wn_ab_prova', 'wn_ab_di'], true)) $cond[$k] = $v;
    $out = [];
    foreach ((array)($albero['elementi'] ?? []) as $i => $s) {
        if (($s['tipo'] ?? '') !== 'sezione') continue;
        $s['impostazioni'] = (array)($s['impostazioni'] ?? []);
        unset($s['impostazioni']['wn_globale'], $s['impostazioni']['wn_ab_prova'], $s['impostazioni']['wn_ab_di']);
        $s['impostazioni'] = $cond + $s['impostazioni'];
        if ($anteprima) {
            if ($i === 0) { $s['id'] = (string)$rif['id']; } else { $s['_wn_fisso'] = 1; }
            if ($i === 0) nucleo_attributo($s['impostazioni'], 'data-wn-segno', 'Sezione globale «' . (string)$m['nome'] . '»: si modifica una volta e cambia in tutte le pagine');
            foreach ((array)($s['figli'] ?? []) as $j => $c) {
                $s['figli'][$j]['_wn_fisso'] = 1;
                foreach ((array)($c['figli'] ?? []) as $k => $_) $s['figli'][$j]['figli'][$k]['_wn_fisso'] = 1;
            }
        }
        $out[] = $s;
    }
    return $out;
}

/** Salva come sezione globale: la sezione (già validata) diventa un modello pubblicato. Ritorna l'id. Solo amministratore. */
function nucleo_globali_crea(string $nome, array $sezione): int {
    require_once __DIR__ . '/editor.php';
    $nome = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $nome));
    $nome = mb_substr(preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $nome), 0, 150);
    if ($nome === '') throw new NucleoErrore('Scrivi un nome per la sezione globale.');
    $sezione['tipo'] = 'sezione';
    unset($sezione['impostazioni']['wn_globale'], $sezione['impostazioni']['wn_ab_prova'], $sezione['impostazioni']['wn_ab_di']);
    $albero = editor_valida(['versione' => 1, 'elementi' => [$sezione]]);
    if (!$albero || empty($albero['elementi'])) throw new NucleoErrore('La sezione non è leggibile.');
    // Il redattore non mette codice: stessa regola delle pagine (il widget HTML diventa testo).
    if (function_exists('editor_puo_codice') && !editor_puo_codice() && function_exists('editor_blinda_codice')) $albero = editor_blinda_codice($albero, null);
    $id = modelli_crea('globale', $nome, $albero);
    // Pubblicata subito (con la sua versione), così la pagina la mostra appena la salvi.
    editor_salva($id, $albero, true, (string)(current_user()['username'] ?? ''), 'Salvata come sezione globale', 'modelli');
    modelli_stato($id, true);
    return $id;
}

/** Dove è usata: [['tipo' => 'pagine', 'id' =>, 'titolo' =>, 'link' => editor]]. Legge le strutture che contengono la chiave. */
function nucleo_globali_dove(int $id): array {
    $out = [];
    $ago = '%"wn_globale":' . $id . '%';
    $cerca = function (string $tab, string $tipo, string $titolo) use ($id, $ago, &$out) {
        try {
            $st = db()->prepare('SELECT id, ' . $titolo . ' AS t, struttura, struttura_bozza FROM ' . tbl($tab) . ' WHERE struttura LIKE ? OR struttura_bozza LIKE ?');
            $st->execute([$ago, $ago]);
        } catch (Throwable $e) { return; }
        foreach ($st->fetchAll() as $r) {
            $usa = false;
            foreach (['struttura', 'struttura_bozza'] as $c) if (preg_match('/"wn_globale":' . $id . '(?!\d)/', (string)$r[$c])) $usa = true;
            if ($usa) $out[] = ['tipo' => $tipo, 'id' => (int)$r['id'], 'titolo' => (string)$r['t']];
        }
    };
    $cerca('pages', 'pagine', 'title');
    $cerca('articles', 'articoli', 'title');
    $cerca('modelli', 'modelli', 'nome');
    return $out;
}

/** Le sezioni da rimettere nella pagina al posto del riferimento (Stacca): la bozza se c'è, altrimenti il pubblicato. */
function nucleo_globali_stacca(int $id): array {
    $m = nucleo_globali_modello($id);
    if (!$m) throw new NucleoErrore('La sezione globale non esiste più.', 404);
    $a = modelli_albero($m, true);
    $out = [];
    foreach ((array)($a['elementi'] ?? []) as $s) {
        if (($s['tipo'] ?? '') !== 'sezione') continue;
        unset($s['impostazioni']['wn_globale']);
        $out[] = $s;
    }
    return $out;
}

/**
 * Stacca da tutte le pagine (Editor > Sezioni globali): in ogni contenuto che la usa il riferimento diventa una copia delle sezioni
 * pubblicate (id nuovi), nella struttura pubblicata e nella bozza. Ritorna quanti contenuti ha cambiato.
 */
function nucleo_globali_stacca_ovunque(int $id): int {
    $m = nucleo_globali_modello($id);
    if (!$m) throw new NucleoErrore('La sezione globale non esiste più.', 404);
    $sezioni = [];
    foreach ((array)(modelli_albero($m, false)['elementi'] ?? []) as $s) if (($s['tipo'] ?? '') === 'sezione') { unset($s['impostazioni']['wn_globale']); $sezioni[] = $s; }
    $nuovoId = function (array $x) use (&$nuovoId): array { $x['id'] = editor_id(); foreach ((array)($x['figli'] ?? []) as $i => $f) $x['figli'][$i] = $nuovoId($f); return $x; };
    $n = 0;
    $tabelle = ['pagine' => 'pages', 'articoli' => 'articles', 'modelli' => 'modelli'];
    foreach (nucleo_globali_dove($id) as $u) {
        $tab = tbl($tabelle[$u['tipo']] ?? '');
        $st = db()->prepare('SELECT struttura, struttura_bozza FROM ' . $tab . ' WHERE id = ?');
        $st->execute([$u['id']]);
        $r = $st->fetch();
        if (!$r) continue;
        $nuove = [];
        foreach (['struttura', 'struttura_bozza'] as $c) {
            $a = editor_decodifica((string)($r[$c] ?? ''));
            if (!$a) { $nuove[$c] = $r[$c]; continue; }
            $out = [];
            foreach ((array)$a['elementi'] as $s) {
                if ((int)($s['impostazioni']['wn_globale'] ?? 0) === $id) { foreach ($sezioni as $x) $out[] = $nuovoId($x); }
                else $out[] = $s;
            }
            $a['elementi'] = $out;
            $nuove[$c] = editor_json($a);
        }
        db()->prepare('UPDATE ' . $tab . ' SET struttura = ?, struttura_bozza = ? WHERE id = ?')->execute([$nuove['struttura'], $nuove['struttura_bozza'], $u['id']]);
        $n++;
    }
    return $n;
}

/** Elimina una sezione globale: le pagine che la usano la perdono (il riferimento resta vuoto e non esce). Va nel cestino dei modelli. */
function nucleo_globali_elimina(int $id): void {
    if (!nucleo_globali_modello($id)) throw new NucleoErrore('La sezione globale non esiste.', 404);
    modelli_cestina($id);
}

/** Le sezioni globali per l'elenco del pannello e per i nomi nell'editor: [id => nome]. */
function nucleo_globali_nomi(): array {
    if (!function_exists('modelli_tutti')) return [];
    $o = [];
    try { foreach (modelli_tutti() as $m) if (($m['tipo'] ?? '') === 'globale' && empty($m['cestino'])) $o[(int)$m['id']] = (string)$m['nome']; } catch (Throwable $e) {}
    return $o;
}

/**
 * Le sezioni globali nel pannello Sezioni dell'editor (categoria "Sezioni globali", in cima): un clic mette nella pagina il
 * riferimento, non una copia. "anteprima" sono le sezioni del modello, solo per il disegnino della voce. Solo amministratore
 * e solo nelle pagine e negli articoli (mai dentro un modello: niente globali dentro globali, header o footer).
 */
function nucleo_globali_per_editor(bool $modello): array {
    if ($modello || !function_exists('is_admin') || !is_admin() || !function_exists('modelli_albero')) return [];
    $out = [];
    foreach (nucleo_globali_nomi() as $id => $nome) {
        $m = nucleo_globali_modello($id);
        if (!$m) continue;
        try { $a = modelli_albero($m, true); } catch (Throwable $e) { $a = []; }
        $anteprima = array_values(array_filter((array)($a['elementi'] ?? []), fn($s) => is_array($s) && ($s['tipo'] ?? '') === 'sezione'));
        $out[] = ['id' => 'wn-globale-' . $id, 'categoria' => 'wn_globali', 'nome' => $nome,
            'descrizione' => 'Sezione globale: la cambi una volta e cambia in tutte le pagine che la usano.',
            'elementi' => [['id' => 'g' . $id, 'tipo' => 'sezione', 'impostazioni' => ['wn_globale' => $id], 'figli' => []]], 'anteprima' => $anteprima];
    }
    return $out;
}
