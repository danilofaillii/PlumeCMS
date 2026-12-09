<?php
/**
 * Aiuti da riga di comando per prova-360-a.js e attacchi-360-a.js (3.6.0, Vetrina). Mai nel prodotto.
 * uso: php prove/vetrina360-cli.php <cartella CMS> <comando> [argomenti]
 *   config <COSTANTE> <valore>      aggiunge o cambia una define nel config.local.php (true/false diventano booleani)
 *   accendi                         accende l'addon Vetrina (come Impostazioni > Addon)
 *   sql "<query>"                   righe in JSON ({p} diventa il prefisso)
 *   ordine <numero>                 l'ordine completo (vt_ordine_per_numero)
 *   stato <numero> <stato>          vt_ordine_stato senza email al cliente; stampa l'errore ('' se va)
 *   iscritto <email>                un contatto iscritto (attivo); stampa l'id
 *   automazione <nome> <id>         un'automazione attiva con l'innesco "Paga un ordine del negozio" filtrato su id (0 = qualunque)
 *                                   e un'attesa di un giorno dopo (chi entra resta dentro); stampa l'id
 *   cammini <email>                 i nomi delle automazioni in cui il contatto è entrato, con quante volte
 *   giro                            rimanda i webhook rimasti in coda (solo con la copia di prova delle integrazioni)
 *   coda                            la coda dei webhook della copia di prova
 *   ipvia                           toglie gli IP dagli ordini (il limite di 5 ordini l'ora per IP non ferma le prove)
 *   firma <segreto> <tempo> <file del corpo>   la Stripe-Signature come la fa Stripe, per gli attacchi
 *   segreto-webhook <url>           il segreto in chiaro di un webhook (decifrato), per il ricevitore finto
 */
[$dir, $cmd] = array_pad(array_slice($argv, 1, 2), 2, '');
$arg = array_slice($argv, 3);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$_SERVER['REQUEST_URI'] = '/';
$fuori = fn($v) => print(json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
if ($cmd === 'config') {
    $f = "$dir/includes/config.local.php";
    $s = (string)file_get_contents($f);
    [$k, $v] = [$arg[0], $arg[1] ?? ''];
    $riga = "define('$k', " . var_export(in_array($v, ['true', 'false'], true) ? $v === 'true' : $v, true) . ");";
    $s = preg_match("~^define\('$k',.*$~m", $s) ? preg_replace("~^define\('$k',.*$~m", $riga, $s) : rtrim($s) . "\n" . $riga . "\n";
    file_put_contents($f, $s);
    if (function_exists('opcache_invalidate')) @opcache_invalidate($f, true);
    $fuori(['ok' => true]); exit;
}
if ($cmd === 'firma') { $c = (string)file_get_contents($arg[2]); $fuori('t=' . $arg[1] . ',v1=' . hash_hmac('sha256', $arg[1] . '.' . $c, $arg[0])); exit; }
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
require_once $dir . '/includes/cms.php';
require_once $dir . '/includes/functions.php';
require_once $dir . '/addon/vetrina/includes/vetrina.php';
vt_schema();
switch ($cmd) {
    case 'accendi':
        require_once $dir . '/includes/addon.php';
        $fuori(addon_attiva('vetrina', true));
        break;
    case 'sql':
        $st = db()->query(str_replace('{p}', DB_PREFIX, (string)($arg[0] ?? '')));
        $fuori($st->columnCount() ? $st->fetchAll() : ['righe' => $st->rowCount()]);
        break;
    case 'ordine':
        $o = vt_ordine_per_numero((string)$arg[0]);
        $fuori($o ? array_diff_key($o, ['ip' => 1]) : null);
        break;
    case 'stato':
        $o = vt_ordine_per_numero((string)$arg[0]);
        $fuori($o ? vt_ordine_stato((int)$o['id'], (string)$arg[1], false) : 'ordine non trovato');
        break;
    case 'iscritto':
        require_once $dir . '/includes/newsletter.php';
        newsletter_schema();
        $id = newsletter_id_da_email((string)$arg[0]);
        if (!$id) { db()->prepare('INSERT INTO ' . tbl('newsletter_iscritti') . " (email, nome, stato, fonte, consenso_at, creato, aggiornato) VALUES (?, 'Prova', 'attivo', 'prova', NOW(), NOW(), NOW())")->execute([(string)$arg[0]]); $id = (int)db()->lastInsertId(); }
        $fuori($id);
        break;
    case 'automazione':
        require_once $dir . '/includes/newsletter.php';
        newsletter_schema(); newsletter_flussi_schema();
        $g = ['nodi' => [['id' => 0, 'tipo' => 'innesco', 'x' => 40, 'y' => 40, 'dati' => []], ['id' => 1, 'tipo' => 'attesa', 'x' => 40, 'y' => 200, 'dati' => ['minuti' => 1440]]],
            'archi' => [['da' => 0, 'uscita' => 'poi', 'a' => 1]]];
        try { $id = newsletter_flusso_salva(0, ['nome' => (string)$arg[0], 'attivo' => 1, 'inneschi' => json_encode([['tipo' => 'vetrina_pagato', 'id' => (int)$arg[1]]]), 'grafo' => json_encode($g)]); }
        catch (Throwable $e) { $fuori(['errore' => $e->getMessage()]); break; }
        // Il piano gratuito tiene attiva un'automazione alla volta: per la prova si accendono tutte.
        db()->prepare('UPDATE ' . tbl('newsletter_flussi') . " SET stato = 'attiva', attivo = 1 WHERE id = ?")->execute([$id]);
        $f = db()->prepare('SELECT inneschi FROM ' . tbl('newsletter_flussi') . ' WHERE id = ?'); $f->execute([$id]);
        $fuori(['id' => $id, 'inneschi' => json_decode((string)$f->fetchColumn(), true)]);
        break;
    case 'cammini':
        require_once $dir . '/includes/newsletter.php';
        newsletter_flussi_schema();
        $st = db()->prepare('SELECT f.nome, COUNT(*) AS n FROM ' . tbl('newsletter_corsi') . ' c JOIN ' . tbl('newsletter_flussi') . ' f ON f.id = c.flusso_id JOIN ' . tbl('newsletter_iscritti') . ' i ON i.id = c.iscritto_id WHERE i.email = ? GROUP BY f.nome ORDER BY f.nome');
        $st->execute([(string)$arg[0]]);
        $fuori(array_column($st->fetchAll(), 'n', 'nome'));
        break;
    case 'giro':
        $fuori(function_exists('integrazioni_giro_prova') || (@include_once $dir . '/includes/integrazioni.php') ? (function_exists('integrazioni_giro_prova') ? integrazioni_giro_prova() : 'manca la copia di prova') : 'manca');
        break;
    case 'coda':
        $f = $dir . '/aggiornamenti/integrazioni-coda.json';
        $fuori(is_file($f) ? array_map(fn($x) => array_diff_key($x, ['segreto' => 1]), json_decode((string)file_get_contents($f), true) ?: []) : []);
        break;
    case 'ipvia':
        $fuori(db()->exec('UPDATE ' . tbl('vetrina_ordini') . " SET ip = ''"));
        break;
    case 'segreto-webhook':
        foreach (vt_webhook_tutti() as $w) if ($w['url'] === $arg[0]) { $fuori(vt_decifra($w['segreto'])); break 2; }
        $fuori(null);
        break;
    default:
        fwrite(STDERR, "comando sconosciuto\n"); exit(2);
}
