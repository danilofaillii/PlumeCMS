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
 *   imposta <json>                  cambia le impostazioni del negozio (stripe_chiave e stripe_firma in chiaro: si cifrano)
 *   fattura <json>                  vt_fatturazione_leggi con cliente=azienda: [dati, errori]
 *   prodotto <json>                 vt_prodotto_salva(0, ...): l'id o il messaggio d'errore
 *   nuovo-ordine <json>             un ordine creato da riga di comando: {prodotto, variante, qta, metodo, email, nome, sessione}
 *   webhook-url <url>               il controllo degli indirizzi in uscita (nl_aut_webhook_controlla con https obbligatorio)
 *   redattore <utente> <password>   un redattore (ruolo editor) per gli attacchi; stampa l'id
 *   togli-redattore <utente>        lo toglie
 *   togli-webhook <url>             toglie un webhook (gli attacchi, prima e dopo)
 *   togli-automazione <nome>        toglie le automazioni con quel nome e i loro cammini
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
    case 'imposta':
        $n = json_decode((string)$arg[0], true) ?: [];
        foreach (['stripe_chiave', 'stripe_firma'] as $k) if (isset($n[$k]) && $n[$k] !== '') $n[$k] = vt_cifra((string)$n[$k]);
        vt_impostazioni_salva(array_merge(vt_impostazioni(), $n));
        $fuori(['ok' => true]);
        break;
    case 'fattura':
        $fuori(vt_fatturazione_leggi(['cliente' => 'azienda'] + (json_decode((string)$arg[0], true) ?: [])));
        break;
    case 'prodotto':
        $fuori(vt_prodotto_salva(0, json_decode((string)$arg[0], true) ?: []));
        break;
    case 'nuovo-ordine':
        $x = json_decode((string)$arg[0], true) ?: [];
        $righe = [[(int)$x['prodotto'], (int)($x['variante'] ?? 0), (int)($x['qta'] ?? 1)]];
        $senza = vt_carrello_calcola($righe)['senza_consegna'];
        $d = ['nome' => $x['nome'] ?? 'Prova Attacco', 'email' => $x['email'] ?? 'attacco@esempio.it', 'telefono' => '', 'indirizzo' => $senza ? '' : 'Via Prova 1', 'cap' => $senza ? '' : '40100',
            'citta' => $senza ? '' : 'Bologna', 'consegna' => $senza ? 'nessuna' : 'spedizione', 'metodo' => $x['metodo'] ?? 'bonifico', 'note' => '', 'fatturazione' => null];
        $r = vt_ordine_crea($d, $righe);
        if (isset($r['ordine']) && !empty($x['sessione'])) db()->prepare('UPDATE ' . tbl('vetrina_ordini') . ' SET stripe_sessione = ? WHERE id = ?')->execute([(string)$x['sessione'], $r['ordine']['id']]);
        $fuori(isset($r['ordine']) ? ['numero' => $r['ordine']['numero'], 'id' => $r['ordine']['id'], 'totale_cent' => $r['ordine']['totale_cent']] : $r);
        break;
    case 'webhook-url':
        require_once $dir . '/includes/newsletter.php';
        if (!function_exists('nl_aut_webhook_controlla')) require_once $dir . '/includes/newsletter-automazioni.php';
        $fuori(nl_aut_webhook_controlla((string)$arg[0], true));
        break;
    case 'redattore':
        db()->prepare('DELETE FROM ' . tbl('users') . ' WHERE username = ?')->execute([(string)$arg[0]]);
        db()->prepare('INSERT INTO ' . tbl('users') . " (username, email, password_hash, display_name, role) VALUES (?, ?, ?, 'Redattore di prova', 'editor')")
            ->execute([(string)$arg[0], $arg[0] . '@esempio.it', password_hash((string)$arg[1], PASSWORD_DEFAULT)]);
        $fuori((int)db()->lastInsertId());
        break;
    case 'togli-redattore':
        $fuori(db()->prepare('DELETE FROM ' . tbl('users') . " WHERE username = ? AND role = 'editor'")->execute([(string)$arg[0]]));
        break;
    case 'togli-webhook':
        vt_webhook_salva_tutti(array_values(array_filter(vt_webhook_tutti(), fn($w) => $w['url'] !== $arg[0])));
        $fuori(count(vt_webhook_tutti()));
        break;
    case 'togli-automazione':
        require_once $dir . '/includes/newsletter.php';
        newsletter_flussi_schema();
        $st = db()->prepare('SELECT id FROM ' . tbl('newsletter_flussi') . ' WHERE nome = ?'); $st->execute([(string)$arg[0]]);
        $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        foreach ($ids as $i) { db()->prepare('DELETE FROM ' . tbl('newsletter_corsi') . ' WHERE flusso_id = ?')->execute([$i]); db()->prepare('DELETE FROM ' . tbl('newsletter_flussi') . ' WHERE id = ?')->execute([$i]); }
        $fuori(count($ids));
        break;
    default:
        fwrite(STDERR, "comando sconosciuto\n"); exit(2);
}
