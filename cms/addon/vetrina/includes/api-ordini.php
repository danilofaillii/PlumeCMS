<?php
/**
 * 3.7.0: l'API degli ordini (la chiama api/ordini.php dopo la chiave). Manuale tecnico, capitolo 93.
 *
 *   GET /api/ordini.php                     gli ordini pagati (pagato_il non vuoto, qualunque stato abbiano oggi), dal più vecchio
 *   GET /api/ordini.php?dal=2026-12-01      pagati da quel giorno (dal=2026-12-01T10:30:00 per un'ora precisa); al= per finire
 *   GET /api/ordini.php?stato=spedito       in uno stato: nuovo, pagato, spedito, consegnato, annullato, tutti (dal/al sull'ultima modifica)
 *   GET /api/ordini.php?numero=2026-0123    un ordine solo
 *   pagina=N, per_pagina=1-100 (50 di partenza)
 *
 * Ogni ordine ha la stessa forma del campo "ordine" dei webhook (vt_webhook_corpo): chi riceve i webhook e chi legge l'API usa
 * lo stesso codice. Importi in centesimi interi.
 */

require_once __DIR__ . '/vetrina.php';
require_once dirname(__DIR__, 3) . '/includes/integrazioni-api.php';

/** Per pagina al massimo. */
const VT_API_PER_PAGINA_MAX = 100;

/** Una data del parametro in "Y-m-d H:i:s", o null se non è valida. $fine: un giorno senza ora vale fino alle 23:59:59. */
function vt_api_data(string $v, bool $fine): ?string {
    $v = trim($v);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
        [$a, $m, $g] = array_map('intval', explode('-', $v));
        if (!checkdate($m, $g, $a)) return null;
        return $v . ($fine ? ' 23:59:59' : ' 00:00:00');
    }
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})(?::(\d{2}))?$/', $v, $x)) {
        if (!checkdate((int)$x[2], (int)$x[3], (int)$x[1]) || (int)$x[4] > 23 || (int)$x[5] > 59 || (int)($x[6] ?? 0) > 59) return null;
        return sprintf('%s-%s-%s %s:%s:%02d', $x[1], $x[2], $x[3], $x[4], $x[5], (int)($x[6] ?? 0));
    }
    return null;
}

function vt_api_ordini(array $k): never {
    try { vt_schema(); } catch (Throwable $e) {
        error_log('api ordini: ' . $e->getMessage());
        integrazioni_api_no($k, 503, 'Il negozio non risponde in questo momento: riprova fra qualche minuto.', 'tabelle del negozio non leggibili');
    }
    $q = $_GET;
    foreach (['numero', 'stato', 'dal', 'al', 'pagina', 'per_pagina'] as $p) {
        if (isset($q[$p]) && !is_string($q[$p])) integrazioni_api_no($k, 422, 'Il parametro «' . $p . '» va scritto una volta sola, come testo.', 'parametro non valido: ' . $p);
    }
    $chiamata = array_intersect_key($q, array_flip(['numero', 'stato', 'dal', 'al', 'pagina', 'per_pagina']));
    $chiamata = array_map(fn($v) => integrazioni_testo($v, 40), $chiamata);

    // Un ordine solo.
    if (isset($q['numero']) && $q['numero'] !== '') {
        $n = $q['numero'];
        if (!preg_match('/^\d{4}-\d{1,8}$/', $n)) integrazioni_api_no($k, 422, 'Il numero d\'ordine non è valido: si scrive anno, trattino e numero, per esempio 2026-0123.', 'numero non valido', $chiamata);
        $o = vt_ordine_per_numero($n);
        if (!$o) integrazioni_api_no($k, 404, 'Nessun ordine con il numero ' . $n . '.', 'ordine non trovato', $chiamata);
        integrazioni_registro_aggiorna((int)$k['registro_id'], 'ok', 'ordine ' . $n, $chiamata + ['codice' => 200]);
        integrazioni_json(200, ['ok' => true, 'ordine' => vt_webhook_corpo($o, (string)$o['stato'])['ordine']]);
    }

    $stato = isset($q['stato']) && $q['stato'] !== '' ? strtolower(trim($q['stato'])) : 'pagati';
    if ($stato !== 'pagati' && $stato !== 'tutti' && !isset(VT_STATI[$stato])) {
        integrazioni_api_no($k, 422, 'Lo stato non è valido: scegli fra pagati, ' . implode(', ', array_keys(VT_STATI)) . ', tutti.', 'stato non valido', $chiamata);
    }
    $dal = isset($q['dal']) && $q['dal'] !== '' ? vt_api_data($q['dal'], false) : '';
    $al = isset($q['al']) && $q['al'] !== '' ? vt_api_data($q['al'], true) : '';
    if ($dal === null || $al === null) integrazioni_api_no($k, 422, 'La data non è valida: scrivila come 2026-12-01 oppure 2026-12-01T10:30:00.', 'data non valida', $chiamata);
    if ($dal !== '' && $al !== '' && $al < $dal) integrazioni_api_no($k, 422, 'La data «al» viene prima della data «dal».', 'date al contrario', $chiamata);
    $pagina = isset($q['pagina']) && $q['pagina'] !== '' ? $q['pagina'] : '1';
    $per = isset($q['per_pagina']) && $q['per_pagina'] !== '' ? $q['per_pagina'] : '50';
    if (!ctype_digit($pagina) || strlen($pagina) > 6 || (int)$pagina < 1) integrazioni_api_no($k, 422, 'La pagina va scritta come numero intero da 1 in su.', 'pagina non valida', $chiamata);
    if (!ctype_digit($per) || strlen($per) > 4 || (int)$per < 1 || (int)$per > VT_API_PER_PAGINA_MAX) integrazioni_api_no($k, 422, 'Per pagina: un numero da 1 a ' . VT_API_PER_PAGINA_MAX . '.', 'per_pagina non valido', $chiamata);
    $pagina = (int)$pagina; $per = (int)$per;

    $w = []; $par = [];
    $colData = 'aggiornato';
    if ($stato === 'pagati') { $w[] = 'pagato_at IS NOT NULL'; $colData = 'pagato_at'; }
    elseif ($stato !== 'tutti') { $w[] = 'stato = ?'; $par[] = $stato; }
    if ($dal !== '') { $w[] = "$colData >= ?"; $par[] = $dal; }
    if ($al !== '') { $w[] = "$colData <= ?"; $par[] = $al; }
    $dove = $w ? ' WHERE ' . implode(' AND ', $w) : '';
    $t = tbl('vetrina_ordini');
    $st = db()->prepare("SELECT COUNT(*) FROM $t$dove");
    $st->execute($par);
    $totale = (int)$st->fetchColumn();
    $pagine = max(1, (int)ceil($totale / $per));
    $ordine = $colData === 'pagato_at' ? 'pagato_at ASC, id ASC' : 'aggiornato ASC, id ASC';
    $st = db()->prepare("SELECT * FROM $t$dove ORDER BY $ordine LIMIT " . $per . ' OFFSET ' . (($pagina - 1) * $per));
    $st->execute($par);
    $ordini = [];
    foreach ($st->fetchAll() as $r) {
        $o = vt_ordine_completa($r);
        $ordini[] = vt_webhook_corpo($o, (string)$o['stato'])['ordine'];
    }
    integrazioni_registro_aggiorna((int)$k['registro_id'], 'ok', count($ordini) . ' ordini su ' . $totale, $chiamata + ['codice' => 200]);
    integrazioni_json(200, ['ok' => true, 'stato' => $stato, 'dal' => $dal ?: null, 'al' => $al ?: null,
        'pagina' => $pagina, 'per_pagina' => $per, 'totale' => $totale, 'pagine' => $pagine, 'ordini' => $ordini]);
}
