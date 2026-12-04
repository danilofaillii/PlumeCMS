<?php
/**
 * Aiuti da riga di comando per prova-limiti-269.js e attacchi-limiti-269.js (limiti del piano gratuito, 2.69.0). Mai nel prodotto.
 * uso: php prove/limiti-cli.php <cartella CMS> <comando> [argomenti]
 *   motore <file json>         aggiunge al config.local.php il motore finto (prove/licenze-finte.php) che legge quel file (una volta)
 *   licenza <json>|gratis      scrive il file del motore finto: {"blocchi":[...],"stato":"attiva|scaduta",...}; gratis lo cancella
 *   sql "<query>"              righe in JSON ({p} diventa il prefisso delle tabelle)
 *   semina <n> [stato] [prefisso]   n iscritti nuovi in un colpo (stato attivo di partenza); il numero di quelli che contano
 *   conta                      {contati, posti, coda, max}
 *   giro                       limiti_coda_giro(): quanti sono entrati
 *   lista <nome>               una lista (creata se manca); l'id
 *   iscrivi <email> <lista>    form_iscrivi() senza doppia conferma, come un form del sito; lo stato dopo
 *   richiesta <email> <lista>  come una richiesta di doppia conferma, senza l'email: il token del link /newsletter-conferma/?t=...
 *   crea <email>               newsletter_contatto_crea() come dal pannello: {id} o {limite}
 *   esci <email> | blocca <email>   newsletter_esci() / newsletter_contatto_blocca() come le strade vere (escono anche dalla coda)
 *   togli <n> [prefisso]       toglie n iscritti seminati (per tornare sotto un numero)
 *   ammessa [id]               limiti_automazioni_ammessa(id escluso)
 *   pulisci <prefisso email>   toglie gli iscritti di prova con quel prefisso (e la loro coda)
 */
[$dir, $cmd] = array_pad(array_slice($argv, 1, 2), 2, '');
$arg = array_slice($argv, 3);
if ($dir === '' || $cmd === '') { fwrite(STDERR, "uso: limiti-cli.php <cartella CMS> <comando>\n"); exit(2); }
$cfgLocale = $dir . '/includes/config.local.php';

if ($cmd === 'motore') {
    $json = (string)($arg[0] ?? '');
    $c = (string)file_get_contents($cfgLocale);
    if (strpos($c, 'LICENZE_FINTE_FILE') === false) {
        $c = rtrim($c);
        if (substr($c, -2) === '?>') $c = rtrim(substr($c, 0, -2));
        $c .= "\n// Solo per le prove della 2.69.0: il motore delle licenze finto.\ndefine('LICENZE_FINTE_FILE', " . var_export($json, true) . ");\nrequire_once " . var_export(__DIR__ . '/licenze-finte.php', true) . ";\n";
        file_put_contents($cfgLocale, $c);
    }
    echo json_encode(true), "\n";
    exit;
}

$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
require $dir . '/includes/config.php';
require_once $dir . '/includes/db.php';
require_once $dir . '/includes/sicurezza.php';
require_once $dir . '/includes/newsletter.php';
require_once $dir . '/includes/newsletter-contatti.php';
require_once $dir . '/includes/newsletter-flussi.php';
require_once $dir . '/includes/form.php';
require_once $dir . '/includes/limiti.php';
newsletter_schema();
$out = null;
switch ($cmd) {
    case 'licenza':
        $f = defined('LICENZE_FINTE_FILE') ? LICENZE_FINTE_FILE : '';
        if ($f === '') { $out = ['errore' => 'motore finto non caricato']; break; }
        if (($arg[0] ?? '') === 'gratis') { @unlink($f); $out = 'gratis'; break; }
        file_put_contents($f, (string)$arg[0]);
        $out = function_exists('licenze_blocchi') ? licenze_blocchi() : [];
        break;
    case 'sql':
        $st = db()->query(str_replace('{p}', DB_PREFIX, (string)$arg[0]));
        $out = $st->columnCount() ? $st->fetchAll(PDO::FETCH_ASSOC) : $st->rowCount();
        break;
    case 'semina':
        $n = max(0, (int)($arg[0] ?? 0)); $stato = (string)($arg[1] ?? 'attivo'); $pre = (string)($arg[2] ?? 'seme');
        $base = (int)db()->query('SELECT COALESCE(MAX(id), 0) FROM ' . tbl('newsletter_iscritti'))->fetchColumn();
        for ($i = 0; $i < $n; $i += 500) {
            $righe = []; $val = [];
            for ($j = $i; $j < min($n, $i + 500); $j++) {
                $righe[] = "(?, 'Seme', ?, 'prova', NOW(), NOW(), NOW())";
                $val[] = $pre . '-' . ($base + $j) . '-' . bin2hex(random_bytes(3)) . '@semina.it'; $val[] = $stato;
            }
            db()->prepare('INSERT INTO ' . tbl('newsletter_iscritti') . ' (email, nome, stato, fonte, consenso_at, creato, aggiornato) VALUES ' . implode(',', $righe))->execute($val);
        }
        $out = limiti_contatti_contati();
        break;
    case 'conta':
        $out = ['contati' => limiti_contatti_contati(), 'posti' => limiti_contatti_posti(), 'coda' => limiti_coda_conta(), 'max' => limiti_max('contatti')];
        break;
    case 'giro':
        $out = limiti_coda_giro();
        break;
    case 'lista':
        $nome = (string)$arg[0];
        $st = db()->prepare('SELECT id FROM ' . tbl('newsletter_liste') . ' WHERE nome = ?'); $st->execute([$nome]);
        $id = (int)$st->fetchColumn();
        if (!$id) { db()->prepare('INSERT INTO ' . tbl('newsletter_liste') . ' (nome, creato) VALUES (?, NOW())')->execute([$nome]); $id = (int)db()->lastInsertId(); }
        $out = $id;
        break;
    case 'iscrivi':
        form_iscrivi((string)$arg[0], 'Prova', 'Limiti', (int)$arg[1], false, ['id' => 0]);
        $st = db()->prepare('SELECT stato FROM ' . tbl('newsletter_iscritti') . ' WHERE email = ?'); $st->execute([(string)$arg[0]]);
        $out = (string)$st->fetchColumn();
        break;
    case 'richiesta':
        // Come una richiesta di doppia conferma (newsletter_richiesta) senza l'email: la persona in attesa e la riga del link; il token.
        $email = mb_strtolower((string)$arg[0]); $token = bin2hex(random_bytes(32));
        db()->prepare('INSERT INTO ' . tbl('newsletter_iscritti') . " (email, nome, cognome, stato, fonte, consenso_versione, creato, aggiornato) VALUES (?, 'Prova', 'Limiti', 'in_attesa', 'form', 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE aggiornato = NOW()")->execute([$email]);
        $id = newsletter_id_da_email($email);
        db()->prepare('INSERT INTO ' . tbl('newsletter_conferme') . ' (token, iscritto_id, lista_id, form_id, scade, creato) VALUES (?, ?, ?, 0, DATE_ADD(NOW(), INTERVAL 2 DAY), NOW())')->execute([hash('sha256', $token), $id, (int)$arg[1]]);
        $out = $token;
        break;
    case 'crea':
        $r = newsletter_contatto_crea(['EMAIL' => (string)$arg[0], 'NOME' => 'Prova', 'COGNOME' => 'Pannello']);
        $out = $r;
        break;
    case 'esci':
        newsletter_esci(newsletter_id_da_email((string)$arg[0]));
        $out = limiti_coda_conta();
        break;
    case 'blocca':
        $out = newsletter_contatto_blocca(newsletter_id_da_email((string)$arg[0]), 'adminBlocked');
        break;
    case 'ammessa':
        $out = limiti_automazioni_ammessa((int)($arg[0] ?? 0));
        break;
    case 'togli':
        $st = db()->prepare('DELETE FROM ' . tbl('newsletter_iscritti') . ' WHERE email LIKE ? ORDER BY id DESC LIMIT ' . max(0, (int)$arg[0]));
        $st->execute([(string)($arg[1] ?? 'seme') . '-%']);
        $out = $st->rowCount();
        break;
    case 'pulisci':
        $pre = (string)$arg[0] . '%';
        db()->prepare('DELETE o FROM ' . tbl('newsletter_oltre_limite') . ' o JOIN ' . tbl('newsletter_iscritti') . ' i ON i.id = o.iscritto_id WHERE i.email LIKE ?')->execute([$pre]);
        $st = db()->prepare('DELETE FROM ' . tbl('newsletter_iscritti') . ' WHERE email LIKE ?'); $st->execute([$pre]);
        $out = $st->rowCount();
        break;
    default:
        fwrite(STDERR, "comando sconosciuto\n"); exit(2);
}
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
