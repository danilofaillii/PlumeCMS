<?php
/**
 * 3.4.0 (richiesta di Danilo, 8 dicembre 2026): la dashboard a riquadri. Ogni riquadro ha un'identità stabile, si toglie con il
 * pulsante "Togli dalla dashboard" e si rimette da "Personalizza la dashboard"; ci sono riquadri in più da aggiungere.
 *
 * La scelta è per utente, in un'impostazione dashboard_riquadri_<id utente> (JSON {"tolti": [...], "aggiunti": [...]}), come la
 * memoria del riquadro "Stai provando il sito" (dashboard_tipo_sito_visto_<id>): niente colonne nuove nella tabella users, quindi
 * niente da cambiare nel database di un sito che si aggiorna. Senza impostazione ogni riquadro segue la sua partenza: i riquadri
 * di sempre accesi, quelli nuovi spenti. Un sito che si aggiorna e non tocca niente vede la dashboard di prima, nello stesso ordine.
 *
 * L'ordine è quello del registro (admin/index.php): non c'era un ordine salvato dei riquadri della dashboard da rispettare.
 * Gli avvisi non sono riquadri: un avviso importante non si toglie.
 */

const DBR_PREFISSO = 'dashboard_riquadri_';
const DBR_ID = '/^[a-z0-9][a-z0-9-]{0,59}$/';
const DBR_MAX = 80; // voci al massimo per elenco: più di quante ce ne sono, contro un'impostazione gonfiata

/** Il nome dell'impostazione dell'utente. */
function dbr_chiave(int $uid): string {
    return DBR_PREFISSO . max(0, $uid);
}

/** Le scelte dell'utente: ['tolti' => [id...], 'aggiunti' => [id...]], sempre ripulite. */
function dbr_scelte(int $uid): array {
    $j = json_decode((string)get_setting(dbr_chiave($uid), ''), true);
    $out = ['tolti' => [], 'aggiunti' => []];
    if (!is_array($j)) return $out;
    foreach (['tolti', 'aggiunti'] as $k) {
        foreach ((array)($j[$k] ?? []) as $id) {
            if (is_string($id) && preg_match(DBR_ID, $id) && !in_array($id, $out[$k], true) && count($out[$k]) < DBR_MAX) $out[$k][] = $id;
        }
    }
    return $out;
}

/** Salva le scelte; senza scelte l'impostazione si toglie (la dashboard torna quella di partenza). */
function dbr_salva(int $uid, array $s): void {
    $s = ['tolti' => array_values(array_unique(array_filter((array)($s['tolti'] ?? []), fn($x) => is_string($x) && preg_match(DBR_ID, $x)))),
          'aggiunti' => array_values(array_unique(array_filter((array)($s['aggiunti'] ?? []), fn($x) => is_string($x) && preg_match(DBR_ID, $x))))];
    $s['tolti'] = array_slice($s['tolti'], 0, DBR_MAX);
    $s['aggiunti'] = array_slice($s['aggiunti'], 0, DBR_MAX);
    if (!$s['tolti'] && !$s['aggiunti']) {
        db()->prepare('DELETE FROM ' . tbl('settings') . ' WHERE setting_key = ?')->execute([dbr_chiave($uid)]);
        return;
    }
    save_setting(dbr_chiave($uid), json_encode($s));
}

/** Il riquadro è nella dashboard di questo utente? Tolto vince su tutto, poi aggiunto, poi la partenza. */
function dbr_acceso(array $r, array $s): bool {
    if (in_array($r['id'], $s['tolti'], true)) return false;
    if (in_array($r['id'], $s['aggiunti'], true)) return true;
    return !empty($r['partenza']);
}

/**
 * Un'azione del modulo: 'togli', 'aggiungi' o 'come_prima'. $registro sono i riquadri che l'utente può vedere (id => riquadro).
 * Ritorna il messaggio da mostrare; un id che non è nel registro dell'utente è un errore (InvalidArgumentException) e non salva niente.
 */
function dbr_azione(array $registro, int $uid, string $azione, string $id): string {
    $s = dbr_scelte($uid);
    if ($azione === 'come_prima') {
        dbr_salva($uid, []);
        return 'La dashboard è tornata come prima: i riquadri di partenza, nel loro ordine.';
    }
    if (!in_array($azione, ['togli', 'aggiungi'], true)) throw new InvalidArgumentException('Questa azione non esiste.');
    if (!preg_match(DBR_ID, $id) || !isset($registro[$id])) throw new InvalidArgumentException('Questo riquadro non c\'è nella tua dashboard: ricarica la pagina e riprova.');
    $r = $registro[$id];
    $s['tolti'] = array_values(array_diff($s['tolti'], [$id]));
    $s['aggiunti'] = array_values(array_diff($s['aggiunti'], [$id]));
    if ($azione === 'togli') {
        // Un riquadro aggiunto torna semplicemente spento; uno di partenza si segna come tolto.
        if (!empty($r['partenza'])) $s['tolti'][] = $id;
        dbr_salva($uid, $s);
        return 'Hai tolto il riquadro «' . $r['nome'] . '». Lo rimetti quando vuoi con Personalizza la dashboard.';
    }
    if (empty($r['partenza'])) $s['aggiunti'][] = $id;
    dbr_salva($uid, $s);
    return 'Hai aggiunto il riquadro «' . $r['nome'] . '» alla dashboard.';
}

/**
 * I riquadri degli addon (filtro dashboard_riquadri: HTML già con l'escape) con un'identità stabile: la chiave testuale se l'addon
 * ne dà una, altrimenti il primo id="..." dell'HTML, altrimenti la posizione. Il nome è il testo del primo titolo, senza il link.
 * Ritorna [id => ['id', 'nome', 'html']].
 */
function dbr_addon(array $riquadri): array {
    $out = [];
    $i = 0;
    foreach ($riquadri as $k => $html) {
        if (!is_string($html) || trim($html) === '') continue;
        $i++;
        $base = is_string($k) && $k !== '' ? $k : (preg_match('/\bid="([A-Za-z0-9_-]{1,50})"/', $html, $m) ? $m[1] : 'riquadro-' . $i);
        $id = 'addon-' . trim((string)preg_replace('/[^a-z0-9-]+/', '-', strtolower($base)), '-');
        $id = substr($id, 0, 60);
        while (isset($out[$id])) $id = substr($id, 0, 56) . '-' . $i;
        $nome = '';
        if (preg_match('~<h[1-4]\b[^>]*>(.*?)</h[1-4]>~is', $html, $m)) {
            $nome = (string)preg_replace('~<a\b.*?</a>~is', '', $m[1]);
            $nome = trim(html_entity_decode(strip_tags($nome), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        $out[$id] = ['id' => $id, 'nome' => $nome !== '' ? $nome : 'Riquadro di un addon', 'html' => $html];
    }
    return $out;
}

/** Il pulsante "Togli dalla dashboard" di un riquadro: un modulo vero, funziona anche senza JavaScript. */
function dbr_togli_html(array $r): string {
    return '<form method="post" action="index.php" class="db-togli-form">' . csrf_field()
        . '<input type="hidden" name="dbr" value="togli"><input type="hidden" name="riquadro" value="' . h($r['id']) . '">'
        . '<button type="submit" class="db-togli" aria-label="' . h('Togli dalla dashboard: ' . $r['nome']) . '" title="Togli dalla dashboard">'
        . (function_exists('icona_svg') ? icona_svg('croce', 'db-togli-ico') : '&times;') . '</button></form>';
}
