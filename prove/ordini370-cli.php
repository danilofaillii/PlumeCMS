<?php
/**
 * Aiuti da riga di comando per prova-370.js e attacchi-370.js (3.7.0: API degli ordini, avvisi firmati). Mai nel prodotto.
 * uso: php prove/ordini370-cli.php <cartella CMS> <comando> [argomenti]
 *   vetrina <si|no>                accende o spegne l'addon Vetrina (come Impostazioni > Addon)
 *   corsi-spento                   spegne l'addon Corsi online (se acceso)
 *   semina                         toglie gli ordini e ne mette sette con date fisse: 2026-0001..0007 (vedi sotto); stampa i numeri
 *   avvisi                         gli indirizzi degli avvisi salvati (senza segreti)
 *   avvisi-via                     toglie tutti gli indirizzi degli avvisi
 *   segreto <url>                  il segreto in chiaro dell'indirizzo (per il ricevitore finto)
 *   redattore <utente> <password>  un redattore per gli attacchi; togli-redattore <utente>
 *   sql "<query>"                  righe in JSON ({p} diventa il prefisso)
 */
[$dir, $cmd] = array_pad(array_slice($argv, 1, 2), 2, '');
$arg = array_slice($argv, 3);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
require $dir . '/includes/config.php';
require_once $dir . '/includes/integrazioni-avvisi.php';
$esci = function ($x) { echo json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; exit; };
switch ($cmd) {
case 'vetrina':
    require_once $dir . '/includes/addon.php';
    $esci(addon_attiva('vetrina', ($arg[0] ?? 'si') === 'si'));
case 'corsi-spento':
    require_once $dir . '/includes/addon.php';
    $esci(in_array('corsi', cms_addon_attivi(), true) ? addon_attiva('corsi', false) : ['gia' => 'spento']);
case 'semina':
    require_once $dir . '/addon/vetrina/includes/vetrina.php';
    vt_schema();
    db()->exec('DELETE FROM ' . tbl('vetrina_ordini'));
    // numero, stato, pagato_at (null = mai pagato), creato, aggiornato, cliente azienda?
    $righe = [
        ['2026-0001', 'nuovo', null, '2026-11-20 09:00:00', '2026-11-20 09:00:00', false],
        ['2026-0002', 'pagato', '2026-11-25 10:00:00', '2026-11-24 18:00:00', '2026-11-25 10:00:00', false],
        ['2026-0003', 'spedito', '2026-12-01 08:30:00', '2026-11-30 12:00:00', '2026-12-02 16:00:00', true],
        ['2026-0004', 'consegnato', '2026-12-03 11:15:00', '2026-12-03 11:00:00', '2026-12-06 09:00:00', false],
        ['2026-0005', 'annullato', null, '2026-12-04 15:00:00', '2026-12-05 10:00:00', false],
        ['2026-0006', 'pagato', '2026-12-08 20:45:00', '2026-12-08 20:40:00', '2026-12-08 20:45:00', false],
        ['2026-0007', 'annullato', '2026-12-09 09:00:00', '2026-12-09 08:55:00', '2026-12-10 07:00:00', false],
    ];
    $st = db()->prepare('INSERT INTO ' . tbl('vetrina_ordini') . ' (numero, stato, nome, email, telefono, consegna, metodo, righe, subtotale_cent, spedizione_cent, totale_cent, iva_cent, storia, fatturazione, pagato_at, creato, aggiornato) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    foreach ($righe as $i => [$n, $s, $pag, $cr, $ag, $az]) {
        $r = [['codice' => 'TAZ-0' . ($i + 1), 'nome' => 'Tazza di ceramica', 'variante' => 'Blu', 'qta' => $i + 1, 'prezzo_cent' => 1500, 'totale_cent' => 1500 * ($i + 1)]];
        $f = $az ? json_encode(['ragione_sociale' => 'Bottega Rossi srl', 'piva' => '01234567890', 'sdi' => 'ABC1234']) : null;
        $st->execute([$n, $s, 'Cliente ' . ($i + 1), 'cliente' . ($i + 1) . '@prova370.it', '', 'spedizione', 'bonifico', json_encode($r), 1500 * ($i + 1), 500, 1500 * ($i + 1) + 500, 0, '[]', $f, $pag, $cr, $ag]);
    }
    $esci(array_column($righe, 0));
case 'avvisi':
    $esci(array_map(fn($a) => ['id' => $a['id'], 'url' => $a['url'], 'eventi' => $a['eventi'], 'cifrato' => str_starts_with($a['segreto'], 'v')], integrazioni_avvisi_tutti()));
case 'avvisi-via':
    save_setting('integrazioni_avvisi', '[]');
    $esci(['ok' => true]);
case 'segreto':
    foreach (integrazioni_avvisi_tutti() as $a) if ($a['url'] === ($arg[0] ?? '')) $esci(integrazioni_decifra($a['segreto']));
    $esci('');
case 'redattore':
    db()->prepare('DELETE FROM ' . tbl('users') . ' WHERE username = ?')->execute([$arg[0]]);
    db()->prepare('INSERT INTO ' . tbl('users') . " (username, email, password_hash, display_name, role) VALUES (?, ?, ?, 'Redattore di prova', 'editor')")->execute([$arg[0], $arg[0] . '@prova370.it', password_hash($arg[1], PASSWORD_DEFAULT)]);
    $esci((int)db()->lastInsertId());
case 'togli-redattore':
    db()->prepare('DELETE FROM ' . tbl('users') . " WHERE username = ? AND role = 'editor'")->execute([$arg[0]]);
    $esci(['ok' => true]);
case 'sql':
    $q = str_replace('{p}', DB_PREFIX, $arg[0] ?? '');
    $st = db()->query($q);
    $esci($st->columnCount() ? $st->fetchAll() : ['righe' => $st->rowCount()]);
}
fwrite(STDERR, "comando sconosciuto: $cmd\n"); exit(2);
