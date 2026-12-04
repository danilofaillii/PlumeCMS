<?php
/**
 * plumeCMS 2.66.0 - nome, indirizzo e telefono uguali dappertutto (proposta 23 del controllo SEO, manuale tecnico 67.5).
 *
 * Google si fida di un'attività quando nome, indirizzo e telefono (NAP) sono gli stessi in ogni punto. Il controllo confronta la
 * sede principale (SEO e AEO, Sedi) con: l'organizzazione dei dati per Google (Schema e AEO), i widget Mappa, Orari di apertura e
 * Barra contatti scritti a mano nelle pagine, negli articoli e in testata e piede. I telefoni si confrontano solo con le cifre
 * (senza +39 e spazi), gli indirizzi con CAP e città.
 * "Usa i dati della sede dappertutto" mette "Dati dalla sede: la sede principale" in quei widget e copia telefono, email e
 * indirizzo nell'organizzazione; prima tiene una copia di quello che cambia (impostazione seo_nap_prima) per "Torna come prima".
 */

require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/sedi.php';

// I widget che leggono la sede, con i campi scritti a mano da confrontare.
const SEO_NAP_WIDGET = ['mappa' => ['indirizzo'], 'orari' => [], 'barra_contatti' => ['telefono', 'indirizzo', 'email']];
const SEO_NAP_NOMI = ['mappa' => 'Mappa', 'orari' => 'Orari di apertura', 'barra_contatti' => 'Barra contatti'];

/** Un telefono ridotto alle cifre, senza il prefisso dell'Italia. */
function seo_nap_tel(string $t): string {
    $c = preg_replace('/\D+/', '', $t);
    if (str_starts_with($c, '0039')) $c = substr($c, 4);
    elseif (str_starts_with($c, '39') && strlen($c) >= 11) $c = substr($c, 2);
    return $c;
}

/** Un indirizzo ridotto a parole semplici (minuscole, senza punteggiatura). */
function seo_nap_parole(string $t): string {
    $t = mb_strtolower(trim($t));
    $t = str_replace(['à', 'è', 'é', 'ì', 'ò', 'ù'], ['a', 'e', 'e', 'i', 'o', 'u'], $t);
    return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9 ]+/', ' ', $t)));
}

/** Un indirizzo scritto altrove dice la stessa cosa della sede? Basta che ci siano CAP (se c'è) e città. */
function seo_nap_indirizzo_ok(string $t, array $sede): bool {
    $p = seo_nap_parole($t);
    if ($p === '') return true;
    $citta = seo_nap_parole((string)$sede['citta']);
    $cap = preg_replace('/\D+/', '', (string)$sede['cap']);
    if ($citta !== '' && !str_contains($p, $citta)) return false;
    if ($cap !== '' && preg_match('/\b\d{5}\b/', $p) && !str_contains($p, $cap)) return false;
    return true;
}

/** I punti dove vivono gli alberi dell'editor: [tabella, colonne, id, nome per il pannello, link]. */
function seo_nap_alberi(): array {
    $out = [];
    foreach (['pages' => 'pagine', 'articles' => 'articoli'] as $tab => $tipo) {
        try {
            foreach (db()->query('SELECT id, title, struttura, struttura_bozza FROM ' . tbl($tab) . ' WHERE cestino IS NULL AND (struttura IS NOT NULL OR struttura_bozza IS NOT NULL)')->fetchAll() as $r)
                $out[] = ['tab' => $tab, 'id' => (int)$r['id'], 'nome' => ($tipo === 'pagine' ? 'Pagina' : 'Articolo') . ' «' . $r['title'] . '»', 'link' => 'editor.php?tipo=' . $tipo . '&id=' . (int)$r['id'],
                    'struttura' => (string)$r['struttura'], 'struttura_bozza' => (string)$r['struttura_bozza']];
        } catch (Throwable $e) {}
    }
    try {
        foreach (db()->query('SELECT id, tipo, nome, struttura, struttura_bozza FROM ' . tbl('modelli'))->fetchAll() as $r)
            $out[] = ['tab' => 'modelli', 'id' => (int)$r['id'], 'nome' => ucfirst((string)$r['tipo']) . ' «' . $r['nome'] . '»', 'link' => 'editor.php?tipo=modelli&id=' . (int)$r['id'],
                'struttura' => (string)$r['struttura'], 'struttura_bozza' => (string)$r['struttura_bozza']];
    } catch (Throwable $e) {}
    return $out;
}

/** Cammina un albero e chiama $f(&$elemento) su ogni widget di SEO_NAP_WIDGET. Ritorna quanti ne ha toccati $f (true). */
function seo_nap_cammina(array &$nodi, callable $f): int {
    $n = 0;
    foreach ($nodi as &$el) {
        if (!is_array($el)) continue;
        if (isset(SEO_NAP_WIDGET[$el['tipo'] ?? '']) && $f($el)) $n++;
        if (!empty($el['figli']) && is_array($el['figli'])) $n += seo_nap_cammina($el['figli'], $f);
    }
    unset($el);
    return $n;
}

/**
 * Il controllo: ['sede' => la sede principale o null, 'voci' => [['dove', 'cosa', 'valore', 'atteso', 'link', 'tipo' (diverso|scritto)]],
 * 'widget_mano' => quanti widget non leggono la sede]. "scritto" = il widget usa i suoi campi ma sono uguali: va bene, però se un
 * giorno cambia il numero va cambiato anche lì.
 */
function seo_nap_controlla(): array {
    $sede = sedi_principale();
    $out = ['sede' => $sede, 'voci' => [], 'widget_mano' => 0];
    if (!$sede) return $out;
    $tel = seo_nap_tel((string)$sede['telefono']);
    $email = mb_strtolower(trim((string)$sede['email']));
    $ind = sedi_indirizzo_testo($sede);
    $o = seo_cfg()['org'];
    $schema = 'seo.php?scheda=schema';
    if (trim((string)$o['telefono']) !== '' && $tel !== '' && seo_nap_tel((string)$o['telefono']) !== $tel) $out['voci'][] = ['dove' => 'Dati per Google (Schema e AEO, Organizzazione)', 'cosa' => 'telefono', 'valore' => (string)$o['telefono'], 'atteso' => (string)$sede['telefono'], 'link' => $schema, 'tipo' => 'diverso'];
    if (trim((string)$o['email']) !== '' && $email !== '' && mb_strtolower(trim((string)$o['email'])) !== $email) $out['voci'][] = ['dove' => 'Dati per Google (Schema e AEO, Organizzazione)', 'cosa' => 'email', 'valore' => (string)$o['email'], 'atteso' => (string)$sede['email'], 'link' => $schema, 'tipo' => 'diverso'];
    if (trim((string)$o['indirizzo']) !== '' && !seo_nap_indirizzo_ok((string)$o['indirizzo'], $sede)) $out['voci'][] = ['dove' => 'Dati per Google (Schema e AEO, Organizzazione)', 'cosa' => 'indirizzo', 'valore' => (string)$o['indirizzo'], 'atteso' => $ind, 'link' => $schema, 'tipo' => 'diverso'];
    foreach (seo_nap_alberi() as $a) {
        foreach (['struttura', 'struttura_bozza'] as $col) {
            if ($a[$col] === '') continue;
            $j = json_decode($a[$col], true);
            if (!is_array($j) || !is_array($j['elementi'] ?? null)) continue;
            $visti = [];
            seo_nap_cammina($j['elementi'], function (array &$el) use (&$out, &$visti, $a, $col, $tel, $email, $sede) {
                $imp = is_array($el['impostazioni'] ?? null) ? $el['impostazioni'] : [];
                if (trim((string)($imp['sede'] ?? '')) !== '') return false;
                $id = (string)($el['id'] ?? '');
                if (isset($visti[$id])) return false;
                $visti[$id] = true;
                if ($col === 'struttura') $out['widget_mano']++;
                $dove = $a['nome'] . ', widget ' . SEO_NAP_NOMI[$el['tipo']] . ($col === 'struttura_bozza' ? ' (bozza)' : '');
                $diverso = false;
                foreach (SEO_NAP_WIDGET[$el['tipo']] as $campo) {
                    $v = trim((string)($imp[$campo] ?? ''));
                    if ($v === '') continue;
                    $ok = match ($campo) { 'telefono' => $tel === '' || seo_nap_tel($v) === $tel, 'email' => $email === '' || mb_strtolower($v) === $email, default => seo_nap_indirizzo_ok($v, $sede) };
                    if (!$ok) { $diverso = true; $out['voci'][] = ['dove' => $dove, 'cosa' => $campo, 'valore' => $v, 'atteso' => match ($campo) { 'telefono' => (string)$sede['telefono'], 'email' => (string)$sede['email'], default => sedi_indirizzo_testo($sede) }, 'link' => $a['link'], 'tipo' => 'diverso']; }
                }
                if (!$diverso && $col === 'struttura') $out['voci'][] = ['dove' => $dove, 'cosa' => SEO_NAP_WIDGET[$el['tipo']] ? 'scritto a mano' : 'orari scritti a mano', 'valore' => '', 'atteso' => '', 'link' => $a['link'], 'tipo' => 'scritto'];
                return false;
            });
        }
    }
    return $out;
}

/**
 * "Usa i dati della sede dappertutto": i widget Mappa, Orari e Barra contatti scritti a mano passano alla sede principale e
 * l'organizzazione prende telefono, email e indirizzo della sede. Prima tiene la copia per "Torna come prima". Ritorna quanti
 * widget sono cambiati, o -1 senza sede principale.
 */
function seo_nap_allinea(): int {
    $sede = sedi_principale();
    if (!$sede) return -1;
    $copia = ['quando' => time(), 'org' => array_intersect_key(seo_cfg()['org'], array_flip(['telefono', 'email', 'indirizzo'])), 'alberi' => []];
    $n = 0;
    foreach (seo_nap_alberi() as $a) {
        $nuovo = [];
        foreach (['struttura', 'struttura_bozza'] as $col) {
            if ($a[$col] === '') continue;
            $j = json_decode($a[$col], true);
            if (!is_array($j) || !is_array($j['elementi'] ?? null)) continue;
            $k = seo_nap_cammina($j['elementi'], function (array &$el) {
                if (!is_array($el['impostazioni'] ?? null)) $el['impostazioni'] = [];
                if (trim((string)($el['impostazioni']['sede'] ?? '')) !== '') return false;
                $el['impostazioni']['sede'] = 'principale';
                return true;
            });
            if ($k) { $nuovo[$col] = json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); if ($col === 'struttura') $n += $k; }
        }
        if (!$nuovo) continue;
        $copia['alberi'][] = ['tab' => $a['tab'], 'id' => $a['id']] + array_intersect_key($a, $nuovo);
        $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($nuovo)));
        db()->prepare('UPDATE ' . tbl($a['tab']) . " SET $set WHERE id = ?")->execute([...array_values($nuovo), $a['id']]);
    }
    save_setting('seo_nap_prima', json_encode($copia, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $org = [];
    if (trim((string)$sede['telefono']) !== '') $org['telefono'] = (string)$sede['telefono'];
    if (trim((string)$sede['email']) !== '') $org['email'] = (string)$sede['email'];
    if (trim((string)$sede['via']) !== '') $org['indirizzo'] = sedi_indirizzo_testo($sede);
    if ($org) seo_salva('org', $org);
    if (function_exists('pp_svuota')) pp_svuota('dati della sede dappertutto');
    elseif (is_file(__DIR__ . '/pagine-pronte.php')) { require_once __DIR__ . '/pagine-pronte.php'; if (function_exists('pp_svuota')) pp_svuota('dati della sede dappertutto'); }
    return $n;
}

/** Rimette quello che "Usa i dati della sede dappertutto" aveva cambiato. Ritorna true se c'era qualcosa da rimettere. */
function seo_nap_torna(): bool {
    $c = json_decode((string)get_setting('seo_nap_prima', ''), true);
    if (!is_array($c) || !isset($c['alberi'])) return false;
    foreach ((array)$c['alberi'] as $a) {
        if (!in_array($a['tab'] ?? '', ['pages', 'articles', 'modelli'], true)) continue;
        $cols = array_intersect_key($a, ['struttura' => 1, 'struttura_bozza' => 1]);
        if (!$cols) continue;
        $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($cols)));
        db()->prepare('UPDATE ' . tbl($a['tab']) . " SET $set WHERE id = ?")->execute([...array_values($cols), (int)$a['id']]);
    }
    if (is_array($c['org'] ?? null)) {
        // solo i tre campi che la copia può avere, puliti come quelli scritti a mano
        $o = array_map(fn($v) => is_string($v) ? mb_substr(trim(strip_tags($v)), 0, 200) : '', array_intersect_key($c['org'], ['telefono' => 1, 'email' => 1, 'indirizzo' => 1]));
        if (isset($o['telefono'])) $o['telefono'] = (string)preg_replace('/[^\d\s+().\/-]/', '', $o['telefono']);
        if (isset($o['email']) && $o['email'] !== '' && !filter_var($o['email'], FILTER_VALIDATE_EMAIL)) $o['email'] = '';
        if ($o) seo_salva('org', $o);
    }
    save_setting('seo_nap_prima', '');
    if (is_file(__DIR__ . '/pagine-pronte.php')) { require_once __DIR__ . '/pagine-pronte.php'; if (function_exists('pp_svuota')) pp_svuota('dati della sede: torna come prima'); }
    return true;
}
