<?php
// Per le prove (3.12.0). Mai nel prodotto. L'installatore della 3.12.0 lascia il sito vuoto: questo script lo riporta a come lo
// lasciava l'installatore fino alla 3.11.0 con un kit scelto al passo 4, cioè con le pagine, gli articoli e il menu del kit
// PUBBLICATI e il tipo di sito "in prova". Le prove che vogliono "un sito con il kit Attività" partono da qui.
// uso: php prove/kit-cli.php <cartella CMS> <kit: vuoto|personale|attivita|blog|portfolio|formazione|dojo>
// Solo su un sito appena installato (toglie la home bianca e rifà il menu Principale).
chdir($argv[1]);
require $argv[1] . '/includes/config.php';
require_once $argv[1] . '/includes/db.php';
require_once $argv[1] . '/includes/functions.php';
require_once $argv[1] . '/includes/sito-partenza.php';
$kit = (string)($argv[2] ?? '');
if (!isset(kit_elenco()[$kit]) || $kit === 'su-misura') { fwrite(STDERR, "kit sconosciuto: $kit\n"); exit(2); }
partenza_carica_motori();
$n = (int)db()->query('SELECT COUNT(*) FROM ' . tbl('pages') . " WHERE slug <> 'home'")->fetchColumn();
if ($n > 0) { fwrite(STDERR, "il sito non è appena installato: ci sono altre pagine\n"); exit(3); }
db()->exec('DELETE FROM ' . tbl('pages') . " WHERE slug = 'home'");
$sito = (string)get_setting('sito_nome', CMS_NOME);
$r = kit_costruisci($kit, $sito, (string)get_setting('sito_descrizione', ''), $sito, ['oggi' => date('Y-m-d')]);
kit_prova_inizia($kit, $r['creati']);
if (is_file($argv[1] . '/includes/pagine-pronte.php')) require_once $argv[1] . '/includes/pagine-pronte.php';
if (function_exists('pp_svuota')) pp_svuota('kit delle prove');
echo implode("\n", $r['log']), "\n";
