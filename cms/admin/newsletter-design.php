<?php
/**
 * L'editor delle email a blocchi (2.12.0): newsletter-design.php?campagna=N oppure ?modello=N; dalla 2.15.0 anche
 * ?flusso=F&nodo=N, il passo Email di un'automazione (il design sta nel grafo, nl_aut_design_salva()).
 * Pannello a sinistra (Contenuti, Modifica, Stile, Salvati), tela con computer e telefono, annulla e ripeti, salvataggio
 * automatico. Le azioni arrivano in POST da admin/assets/newsletter-design.js e rispondono in JSON; il design viaggia in
 * base64 (campi-protetti.js) e si pulisce sempre con nd_design() (includes/newsletter-design.php). Solo amministratore.
 * 3.13.0: vista e azioni stanno in includes/newsletter-design-pagina.php (le usa anche lo spazio di un professionista); qui solo
 * cosa si apre e dove si salva. Le campagne, i modelli e le automazioni degli spazi non si aprono da qui.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once __DIR__ . '/../includes/newsletter.php';
require_once __DIR__ . '/../includes/newsletter-design.php';
require_once __DIR__ . '/../includes/newsletter-design-pagina.php'; // 3.13.0: la pagina dell'editor è una, con due ingressi (pannello e spazi)
require_admin();
nd_schema();

$cid = (int)($_GET['campagna'] ?? 0);
$mid = (int)($_GET['modello'] ?? 0);
$camp = $cid ? newsletter_campagna($cid) : null;
if ($camp && (int)($camp['proprietario_id'] ?? 0) !== 0) $camp = null;
$mod = !$camp && $mid ? nd_modello_mio($mid) : null;
$fid = (int)($_GET['flusso'] ?? 0); $nid = (int)($_GET['nodo'] ?? 0);
$flu = !$camp && !$mod && $fid ? newsletter_flusso($fid) : null;
if ($flu && (int)($flu['proprietario_id'] ?? 0) !== 0) $flu = null;
$fnodo = $flu ? newsletter_flusso_nodo($flu['grafo'], $nid) : null;
if ($fnodo && $fnodo['tipo'] !== 'email') $fnodo = null;
// 2.18.0: un modello in codice HTML si modifica nella sua pagina (newsletter-modelli.php?codice=N).
if (!$camp && !$fnodo && (!$mod || $mod['editor'] !== 'blocchi')) { header('Location: ' . ($mod && $mod['editor'] === 'html' ? 'newsletter-modelli.php?codice=' . $mid . ($fid ? '&flusso=' . $fid : '') : ($mid ? 'newsletter-modelli.php' : ($fid ? 'newsletter-flussi.php' : 'newsletter.php')))); exit; }
$modificabile = $mod || $fnodo || newsletter_campagna_modificabile($camp);
// 2.13.0: ?versione=b, il design della versione B di un test A/B sul contenuto (includes/newsletter-ab.php).
$verB = $camp && ($_GET['versione'] ?? '') === 'b' && $camp['tipo'] === 'ab' && function_exists('nl_ab') && nl_ab($cid)['cosa'] === 'design';
if ($verB) $camp = nl_ab_versione($camp, 'b');
// 2.18.0: un modello aperto da un passo Email (?modello=N&flusso=F, "Apri il modello") torna all'automazione.
$indietro = $camp ? 'newsletter-campagna.php?id=' . $cid . ($verB ? '&versione=b' : '') . '&apri=design#sez-design' : ($fnodo || ($mod && $fid > 0) ? 'newsletter-flussi.php?id=' . $fid : 'newsletter-modelli.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    nd_pagina_post([
        'csrf_ok' => csrf_ok(),
        'modificabile' => $modificabile,
        'salva' => function (array $d) use ($camp, $cid, $verB, $fnodo, $fid, $nid, $mid): string {
            if ($camp) {
                $c = newsletter_campagna($cid);
                if (!$c || !newsletter_campagna_modificabile($c)) return 'Questa campagna è già partita: il design non si cambia più.';
                if ($verB) nl_ab_scrivi_b($cid, ['editor' => 'blocchi', 'design' => nd_json($d)]);
                else db()->prepare('UPDATE ' . tbl('newsletter_campagne') . " SET editor = 'blocchi', design = ?, aggiornato = NOW() WHERE id = ?")->execute([nd_json($d), $cid]);
            } elseif ($fnodo) {
                nl_aut_design_salva($fid, $nid, nd_json($d));
            } else {
                nd_modello_cambia($mid, ['design' => nd_json($d)]);
            }
            return '';
        },
        'anteprima' => function (array $d) use ($camp, $fnodo, $flu, $mod): array {
            // L'email di conferma (tag optin) non è una campagna: niente piede obbligatorio, il pulsante porta il link di conferma.
            if ($mod && $mod['tag'] === 'optin') return [newsletter_4byte_fuori((string)$mod['oggetto']), newsletter_personalizza(str_replace(['<!--nd-piede-->', '{{ doubleoptin }}'], ['', '#'], nd_html($d, ['oggetto' => (string)$mod['oggetto']])), ['id' => 0, 'nome' => 'Giulia', 'email' => ''], true)];
            $c = ($camp ?: ($fnodo ? nl_email_campagna($flu, $fnodo['dati']) : ['id' => 0, 'oggetto' => newsletter_4byte_fuori((string)$mod['oggetto']), 'anteprima' => ''])) + ['link_web' => 0, 'link_preferenze' => 0];
            $c['editor'] = 'blocchi'; $c['design'] = nd_json($d); $c['utm'] = 0;
            [$ogg, $html] = newsletter_email($c, ['id' => 0, 'nome' => 'Giulia', 'email' => ''], []);
            return [$ogg, $html];
        },
        'modello' => function (string $nome, array $d, bool $attivo) use ($camp): array {
            $r = nd_modello_crea($nome, $d, ['attivo' => $attivo, 'oggetto' => $camp ? newsletter_4byte_fuori((string)$camp['oggetto']) : '']);
            return is_int($r) ? ['ok' => true, 'id' => $r, 'messaggio' => 'Modello salvato' . ($attivo ? ' e attivo: lo trovi nella sezione Design di ogni campagna.' : ': attivalo in Modelli per usarlo nelle campagne.')] : ['errore' => $r];
        },
    ]);
}

$design = nd_design((string)($camp ? $camp['design'] : ($fnodo ? $fnodo['dati']['design'] : $mod['design']))) ?? nd_design_vuoto();
$nome = (newsletter_4byte_fuori((string)($camp ? ($camp['nome'] ?: $camp['oggetto']) : ($fnodo ? $fnodo['dati']['oggetto'] : $mod['nome']))) ?: 'Email senza nome') . ($verB ? ' (versione B)' : '');
nd_pagina_vista([
    'nome' => $nome,
    'sottotitolo' => $camp ? 'Campagna: il design dell\'email' : ($fnodo ? 'Automazione «' . h($flu['nome']) . '»: email #' . $nid : 'Modello di email'),
    'indietro' => $indietro,
    'torna' => $camp ? 'Torna al riepilogo della campagna' : ($fnodo || ($mod && $fid > 0) ? 'Torna all\'automazione' : 'Torna ai modelli'),
    'modificabile' => $modificabile, 'partita' => !$modificabile, 'come_modello' => (bool)$camp,
    'dati' => nd_pagina_dati($design, (bool)$camp, $modificabile, csrf_token()),
    'file' => 'pannello_file', 'aspetto' => pannello_aspetto(), 'link_sito' => true,
]);
