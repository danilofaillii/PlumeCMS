<?php
/**
 * Addon Spazi dei professionisti (3.13.0): l'area del professionista, all'indirizzo /spazio/ del sito (evento sito_percorso, come
 * l'area dei commerciali con /crm/). Manuale tecnico, capitolo 101.
 *
 * Niente doppioni: i contatti, i tag, le campagne, i modelli, le sezioni salvate e le automazioni sono quelli della newsletter,
 * con il proprietario dello spazio (nl_prop_imposta() all'inizio di ogni pagina: ogni funzione del nucleo lavora solo sulle sue
 * righe). L'editor delle email è lo stesso del pannello (includes/newsletter-design-pagina.php), aperto da un altro ingresso.
 *
 * Accesso: solo dal link firmato che il programma esterno apre (POST /api/spazi.php?accesso=1), monouso, 2 minuti. La sessione è
 * sua: tabella spazi_sessioni, cookie plume_spazio con il percorso /spazio/ (HttpOnly, SameSite=Lax, Secure su https), 8 ore al
 * massimo, 2 di inattività, solo quello spazio; il pannello non la accetta (non è una sessione PHP) e lo spazio non accetta quella
 * del pannello. Ogni pagina: CSP del pannello (a nonce, niente gestori in linea; frame-ancestors 'none': lo spazio non si apre
 * dentro un'altra pagina), noindex, no-store. Ogni POST: il gettone della sessione e l'origine del sito. Nessun GET cambia
 * qualcosa, tranne il link per entrare (si usa una volta sola).
 *
 *   /spazio/                       la pagina iniziale
 *   /spazio/entra/<codice>/        il link per entrare (poi la pagina chiesta: nuova email, modelli, invii programmati, statistiche)
 *   /spazio/contatti/, /spazio/contatti/<id>/
 *   /spazio/email/, /spazio/email/nuova/ (POST), /spazio/email/<id>/, /spazio/email/<id>/editor/
 *   /spazio/modelli/, /spazio/modelli/<id>/editor/
 *   /spazio/periodiche/            gli invii programmati
 *   /spazio/automazioni/, /spazio/automazioni/<id>/, /spazio/automazioni/<id>/email/<nodo>/editor/
 *   /spazio/statistiche/
 *   /spazio/esci/ (POST)
 */
$r = cms_radice() . '/includes/';
require_once $r . 'newsletter.php';
require_once $r . 'newsletter-contatti.php';
require_once $r . 'newsletter-tag.php';
require_once $r . 'newsletter-campagne.php';
require_once $r . 'newsletter-flussi.php';
require_once $r . 'newsletter-automazioni.php';
require_once $r . 'newsletter-design-pagina.php';
if (!function_exists('sicurezza_intestazioni')) require_once $r . 'sicurezza.php';
if (!function_exists('posta_invia')) require_once $r . 'posta.php';
unset($r);

const SPAZI_AREA_MENU = [
    '' => 'Inizio', 'contatti' => 'Contatti', 'email' => 'Email', 'modelli' => 'Modelli',
    'periodiche' => 'Programmate', 'automazioni' => 'Automazioni', 'statistiche' => 'Statistiche',
];
const SPAZI_AREA_PER_PAGINA = 50;

// ------------------------------------------------------------ Vestito, messaggi, POST

function spazi_area_intestazioni(): void {
    if (headers_sent()) return;
    sicurezza_intestazioni('pannello');
    // Lo spazio non si apre mai dentro un'altra pagina, nemmeno del sito: si apre in una scheda sua.
    header("Content-Security-Policy: frame-ancestors 'none'", false);
    header('X-Frame-Options: DENY');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, private');
    header('Referrer-Policy: same-origin');
}

function spazi_area_asset(string $f): string {
    return cms_base() . '/addon/spazi/assets/' . $f . '?v=' . (int)@filemtime(dirname(__DIR__) . '/assets/' . $f);
}

/** Il messaggio da mostrare alla pagina dopo (sta nella riga della sessione: niente nell'indirizzo). */
function spazi_area_flash(string $tipo, string $msg): void {
    $s = $GLOBALS['spazi_area']['sessione'] ?? null;
    if (!$s) return;
    db()->prepare('UPDATE ' . tbl('spazi_sessioni') . ' SET flash = ? WHERE id = ?')->execute([json_encode([$tipo === 'error' ? 'error' : 'success', mb_substr($msg, 0, 900)], JSON_UNESCAPED_UNICODE), (int)$s['id']]);
}

function spazi_area_flash_html(): string {
    $s = $GLOBALS['spazi_area']['sessione'] ?? null;
    if (!$s || (string)($s['flash'] ?? '') === '') return '';
    db()->prepare('UPDATE ' . tbl('spazi_sessioni') . ' SET flash = NULL WHERE id = ?')->execute([(int)$s['id']]);
    $f = json_decode((string)$s['flash'], true);
    if (!is_array($f) || count($f) < 2) return '';
    return '<p class="sp-msg sp-msg-' . h((string)$f[0]) . '" role="' . ($f[0] === 'error' ? 'alert' : 'status') . '">' . h((string)$f[1]) . '</p>';
}

/** Dopo un POST si torna a una pagina dell'area con un 303. */
function spazi_area_vai(string $p): never {
    header('Cache-Control: no-store');
    header('Location: ' . spazi_url($p), true, 303);
    exit;
}

function spazi_area_gettone(): string {
    return (string)($GLOBALS['spazi_area']['sessione']['gettone'] ?? '');
}

function spazi_area_campo_gettone(): string {
    return '<input type="hidden" name="_spazio" value="' . h(spazi_area_gettone()) . '">';
}

/** Il gettone del POST (campo _spazio dei moduli o _csrf dell'editor) e l'origine del sito, altrimenti 403. */
function spazi_area_post_ok(): bool {
    $t = is_string($_POST['_spazio'] ?? null) ? $_POST['_spazio'] : (is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : '');
    $g = spazi_area_gettone();
    return $t !== '' && $g !== '' && hash_equals($g, $t) && sicurezza_origine_ok();
}

/** I campi che campi-protetti.js manda in base64 (prefisso ~b64~) tornano in chiaro, come nel pannello. */
function spazi_area_decodifica(array $a): array {
    foreach ($a as $k => $v) {
        if (is_array($v)) $a[$k] = spazi_area_decodifica($v);
        elseif (is_string($v) && str_starts_with($v, '~b64~')) {
            $d = base64_decode(substr($v, 5), true);
            $a[$k] = $d === false ? '' : $d;
        }
    }
    return $a;
}

/** Il colore del sito (primario) e il colore del testo che ci sta sopra (bianco o nero, il più leggibile). */
function spazi_area_colori(): array {
    $c = '#4338ca';
    try {
        if (!function_exists('design_valori')) require_once cms_radice() . '/includes/design.php';
        $v = (string)(design_valori()['colori']['sistema']['primario'] ?? '');
        if (preg_match('/^#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})$/', $v)) $c = $v;
    } catch (Throwable $e) { error_log('spazi: colori: ' . $e->getMessage()); }
    $x = ltrim($c, '#');
    if (strlen($x) === 3) $x = $x[0] . $x[0] . $x[1] . $x[1] . $x[2] . $x[2];
    $lum = function (string $esa): float {
        $l = [];
        foreach ([0, 2, 4] as $i) { $v = hexdec(substr($esa, $i, 2)) / 255; $l[] = $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4; }
        return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
    };
    $L = $lum($x);
    $sopra = (1.05 / ($L + 0.05)) >= (($L + 0.05) / 0.05) ? '#ffffff' : '#111111';
    return ['#' . $x, $sopra];
}

/** Il logo del sito (quello dei dati per Google), se c'è ed è un indirizzo pulito. */
function spazi_area_logo(): string {
    try {
        if (!function_exists('seo_cfg')) require_once cms_radice() . '/includes/seo.php';
        $l = trim((string)(seo_cfg()['org']['logo'] ?? ''));
        return preg_match('~^(https://|/)[^\s"\'<>]{1,400}$~', $l) ? $l : '';
    } catch (Throwable $e) { return ''; }
}

/** La pagina intera. $qui: la voce del menu da segnare. Senza spazio (link scaduto, uscito) niente menu. */
function spazi_area_html(string $titolo, string $corpo, string $qui = '', int $codice = 200): never {
    http_response_code($codice);
    header('Content-Type: text/html; charset=UTF-8');
    spazi_area_intestazioni();
    $s = $GLOBALS['spazi_area']['spazio'] ?? null;
    $sito = (string)cms_impostazione('sito_nome', CMS_NOME);
    [$col, $sopra] = spazi_area_colori();
    $logo = spazi_area_logo();
    $menu = $testa = '';
    if ($s) {
        $menu = '<nav class="sp-menu" aria-label="Le parti del tuo spazio"><ul>';
        foreach (SPAZI_AREA_MENU as $k => $n) $menu .= '<li><a href="' . h(spazi_url($k === '' ? '' : $k . '/')) . '"' . ($k === $qui ? ' aria-current="page"' : '') . '>' . h($n) . '</a></li>';
        $menu .= '</ul></nav>';
        $testa = '<div class="sp-io"><span class="sp-io-nome">' . h(spazio_nome($s)) . '</span>'
            . '<form method="post" action="' . h(spazi_url('esci/')) . '">' . spazi_area_campo_gettone() . '<button type="submit" class="sp-link">Esci</button></form></div>';
    }
    $marchio = $logo !== '' ? '<img class="sp-logo" src="' . h($logo) . '" alt="" height="32">' : '<span class="sp-segno" aria-hidden="true">' . h(mb_strtoupper(mb_substr(trim($sito) ?: 'S', 0, 1))) . '</span>';
    echo '<!DOCTYPE html><html lang="it"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">'
        . '<title>' . h($titolo . ' - ' . ($s ? spazio_nome($s) . ' - ' : '') . $sito) . '</title>'
        . '<link rel="stylesheet" href="' . h(spazi_area_asset('area.css')) . '"><script src="' . h(spazi_area_asset('area.js')) . '" defer></script>'
        . '<style' . sicurezza_nonce_attr() . '>:root{--sp-sito:' . $col . ';--sp-sito-sopra:' . $sopra . '}</style></head>'
        . '<body class="sp"><a class="sp-salta" href="#sp-contenuto">Vai al contenuto</a>'
        . '<header class="sp-testa"><div class="sp-testa-dentro"><a class="sp-marchio" href="' . h(spazi_url()) . '">' . $marchio . '<span class="sp-sito">' . h($sito) . '</span></a>' . $testa . '</div>' . $menu . '</header>'
        . '<main id="sp-contenuto" class="sp-main" tabindex="-1">' . spazi_area_flash_html() . $corpo . '</main>'
        . '<footer class="sp-piede"><p>Lo spazio di ' . ($s ? h(spazio_nome($s)) : 'un professionista') . ' su ' . h($sito) . '. Le persone ricevono le email a tuo nome e possono uscire con un clic.</p></footer>'
        . '</body></html>';
    exit;
}

function spazi_area_non_trovato(string $cosa = 'Questa pagina'): never {
    spazi_area_html('Non trovato', '<section class="sp-riquadro"><h1>Non trovato</h1><p>' . h($cosa) . ' non c\'è, oppure non è del tuo spazio.</p><p><a class="sp-btn" href="' . h(spazi_url()) . '">Torna all\'inizio</a></p></section>', '', 404);
}

/** Fuori dallo spazio: link scaduto, sessione finita, spazio chiuso. Mai un modulo di accesso: si entra solo dal programma. */
function spazi_area_fuori(string $motivo): never {
    $t = [
        'link' => 'Il link per entrare è scaduto o è già stato usato: vale una volta sola, per due minuti. Torna nel programma da cui sei partito e apri di nuovo il tuo spazio.',
        'scaduta' => 'Sei dentro da più di otto ore: per sicurezza la sessione si è chiusa. Riapri il tuo spazio dal programma da cui sei partito.',
        'ferma' => 'Sei rimasto fermo più di due ore: per sicurezza la sessione si è chiusa. Riapri il tuo spazio dal programma da cui sei partito.',
        'spazio' => 'Questo spazio è chiuso: le email non partono e non si può entrare. Se pensi che sia un errore, chiedi a chi gestisce il programma.',
        'uscito' => 'Sei uscito dal tuo spazio. Per rientrare aprilo di nuovo dal programma da cui sei partito.',
    ][$motivo] ?? 'Per entrare nel tuo spazio aprilo dal programma da cui sei partito: si entra solo da lì, con un link che vale una volta sola.';
    $GLOBALS['spazi_area'] = null;
    spazi_area_html('Spazio', '<section class="sp-riquadro"><h1>Il tuo spazio</h1><p>' . h($t) . '</p></section>', '', $motivo === 'uscito' ? 200 : 403);
}

// ------------------------------------------------------------ L'ingresso

function spazi_area_pagina(string $percorso): void {
    $GLOBALS['sito_percorso_404'] = '/spazio/';
    spazi_schema();
    nl_prop_schema();
    if ($percorso === '/spazio') { header('Location: ' . spazi_url(), true, 301); exit; }
    if (!str_ends_with($percorso, '/')) { header('Location: ' . spazi_url(substr($percorso, 8) . '/'), true, 301); exit; }
    $metodo = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $post = $metodo === 'POST';
    if ($post) $_POST = spazi_area_decodifica($_POST);
    $p = substr($percorso, strlen('/spazio/'));
    // Il link per entrare: si usa una volta sola.
    if (preg_match('~^entra/([a-f0-9]{64})/$~', $p, $m)) {
        $a = spazi_accesso_usa($m[1]);
        if (!$a) spazi_area_fuori('link');
        [$s, $vai, $ids] = $a;
        spazi_sessione_apri($s);
        nl_prop_imposta((int)$s['id']);
        if ($vai === 'nuova-email') {
            $id = spazi_area_email_crea('', $ids);
            spazi_area_vai($id ? 'email/' . $id . '/' : 'email/');
        }
        spazi_area_vai(['' => '', 'modelli' => 'modelli/', 'periodiche' => 'periodiche/', 'statistiche' => 'statistiche/'][$vai] ?? '');
    }
    if (str_starts_with($p, 'entra/')) spazi_area_fuori('link');
    $motivo = '';
    $x = spazi_sessione($motivo);
    if (!$x) spazi_area_fuori($motivo ?: 'entra');
    $GLOBALS['spazi_area'] = $x;
    $s = $x['spazio'];
    nl_prop_imposta((int)$s['id']);
    if ($post && !spazi_area_post_ok()) {
        if (in_array($_POST['azione'] ?? '', ['salva', 'anteprima', 'modello', 'sezione_salva', 'sezione_aggiorna', 'sezione_elimina'], true)) nd_pagina_post(['csrf_ok' => false]);
        spazi_area_html('Richiesta scaduta', '<section class="sp-riquadro"><h1>Richiesta scaduta</h1><p>La pagina era aperta da troppo tempo, oppure il browser non accetta i cookie di questo sito. Torna indietro, ricarica la pagina e riprova.</p></section>', '', 403);
    }
    if ($p === 'esci/') {
        if ($post) { spazi_sessione_chiudi((int)$x['sessione']['id']); spazi_area_fuori('uscito'); }
        spazi_area_vai('');
    }
    switch (true) {
        case $p === '': spazi_area_inizio($s);
        case $p === 'contatti/': spazi_area_contatti($s, $post);
        case (bool)preg_match('~^contatti/([1-9][0-9]{0,9})/$~', $p, $m): spazi_area_contatto($s, (int)$m[1], $post);
        case $p === 'email/': spazi_area_email_elenco($s, $post);
        case $p === 'email/nuova/': spazi_area_email_nuova($post);
        case (bool)preg_match('~^email/([1-9][0-9]{0,9})/$~', $p, $m): spazi_area_email($s, (int)$m[1], $post);
        case (bool)preg_match('~^email/([1-9][0-9]{0,9})/editor/$~', $p, $m): spazi_area_email_editor($s, (int)$m[1], $post);
        case $p === 'modelli/': spazi_area_modelli($s, $post);
        case (bool)preg_match('~^modelli/([1-9][0-9]{0,9})/editor/$~', $p, $m): spazi_area_modello_editor($s, (int)$m[1], $post);
        case $p === 'periodiche/': spazi_area_periodiche($s);
        case $p === 'automazioni/': spazi_area_automazioni($s, $post);
        case (bool)preg_match('~^automazioni/([1-9][0-9]{0,9})/$~', $p, $m): spazi_area_automazione($s, (int)$m[1], $post);
        case (bool)preg_match('~^automazioni/([1-9][0-9]{0,9})/email/([1-9][0-9]{0,4})/editor/$~', $p, $m): spazi_area_flusso_editor($s, (int)$m[1], (int)$m[2], $post);
        case $p === 'statistiche/': spazi_area_statistiche($s);
    }
    spazi_area_non_trovato();
}

// ------------------------------------------------------------ Pezzi comuni

/** Un contatto dello spazio (id), o null. */
function spazi_area_contatto_mio(int $id): ?array {
    $st = db()->prepare('SELECT * FROM ' . tbl('newsletter_iscritti') . ' WHERE id = ? AND proprietario_id = ?');
    $st->execute([$id, nl_prop()]);
    return $st->fetch() ?: null;
}

/** Una campagna dello spazio, o null (le campagne del sito e degli altri spazi non ci sono). */
function spazi_area_campagna_mia(int $id): ?array {
    $c = newsletter_campagna($id);
    return $c && (int)($c['proprietario_id'] ?? 0) === nl_prop() && nl_prop() > 0 ? $c : null;
}

/** Un'automazione dello spazio, o null. */
function spazi_area_flusso_mio(int $id): ?array {
    $f = newsletter_flusso($id);
    return $f && (int)($f['proprietario_id'] ?? 0) === nl_prop() && nl_prop() > 0 ? $f : null;
}

/** Gli id dei contatti dello spazio fra quelli dati (gli altri si scartano). */
function spazi_area_ids_miei(array $ids): array {
    $ids = array_values(array_unique(array_filter(array_map(fn($v) => is_scalar($v) && ctype_digit((string)$v) ? (int)$v : 0, array_slice($ids, 0, 2000)), fn($x) => $x > 0)));
    if (!$ids) return [];
    return array_map('intval', db()->query('SELECT id FROM ' . tbl('newsletter_iscritti') . ' WHERE proprietario_id = ' . nl_prop() . ' AND id IN (' . implode(',', $ids) . ') ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
}

/** Il nome da mostrare di un contatto. */
function spazi_area_chi(array $c): string {
    $n = trim(newsletter_4byte_fuori((string)$c['nome']) . ' ' . newsletter_4byte_fuori((string)$c['cognome']));
    return $n !== '' ? $n : (string)$c['email'];
}

/** "Riceve le tue email": Sì o No con il perché (mai solo un colore). */
function spazi_area_riceve(array $c): string {
    [$si, $perche] = nl_prop_puo_ricevere($c);
    return '<span class="sp-stato sp-stato-' . ($si ? 'si' : 'no') . '"><b>' . ($si ? 'Sì' : 'No') . '</b>: ' . h($perche) . '</span>';
}

/** Una data leggibile. */
function spazi_area_data(?string $d, bool $ora = true): string {
    $t = $d ? strtotime($d) : false;
    return $t ? date($ora ? 'd/m/Y H:i' : 'd/m/Y', $t) : '';
}

/** Crea un'email nuova dello spazio (editor a blocchi), per le persone date o per tutti. Ritorna l'id o 0. */
function spazi_area_email_crea(string $nome, array $ids): int {
    $ids = spazi_area_ids_miei($ids);
    $r = newsletter_campagna_crea($nome !== '' ? $nome : 'Email del ' . date('d/m/Y H:i'));
    if (!is_int($r)) return 0;
    $dest = $ids ? ['tipo' => 'persone', 'ids' => $ids] : ['tipo' => 'tutti'];
    db()->prepare('UPDATE ' . tbl('newsletter_campagne') . " SET proprietario_id = ?, editor = 'blocchi', design = ?, link_web = 0, link_preferenze = 0, utm = 0, prop_dest = ? WHERE id = ?")
        ->execute([nl_prop(), nd_json(nd_senza_piede(nd_design_vuoto())), json_encode($dest), $r]);
    return $r;
}

function spazi_area_stati_campagna(): array {
    return ['bozza' => 'Bozza', 'programmata' => 'Programmata', 'periodica' => 'Si ripete', 'in_invio' => 'In partenza', 'inviata' => 'Inviata', 'sospesa' => 'Sospesa', 'annullata' => 'Annullata'];
}

/** 3.14.0: quello che lo spazio ha usato e quello che gli resta, in parole (riquadro in Inizio). */
function spazi_area_uso_testo(int $p): string {
    $u = spazi_uso($p);
    $num = fn(int $n) => number_format($n, 0, ',', '.');
    $righe = [];
    [$c, $lc] = $u['contatti'];
    $righe[] = 'Hai <b>' . $num($c) . '</b> ' . ($c === 1 ? 'contatto' : 'contatti') . ' su ' . $num($lc) . ($c >= $lc ? ': sei al limite, i contatti nuovi non entrano finché non ne cancelli qualcuno.' : ': ne puoi avere ancora ' . $num($lc - $c) . '.');
    [$m, $lm] = $u['mese'];
    if ($lm > 0) $righe[] = 'Questo mese sono partite <b>' . $num($m) . '</b> email su ' . $num($lm) . ($m >= $lm ? ': sei al limite, le altre partono il mese prossimo.' : ': ne puoi mandare ancora ' . $num($lm - $m) . '.');
    else $righe[] = 'Questo mese sono partite <b>' . $num($m) . '</b> email: al mese non hai un limite.';
    [$o, $lo] = $u['ora'];
    $righe[] = 'Nell\'ultima ora ne sono partite ' . $num($o) . ' su ' . $num($lo) . ($o >= $lo ? ': le altre aspettano l\'ora dopo, non si perdono.' : '.');
    return '<section class="sp-riquadro" id="sp-uso"><h2>Quanto ti resta</h2><ul class="sp-uso">' . implode('', array_map(fn($x) => '<li>' . $x . '</li>', $righe)) . '</ul></section>';
}

/** Cosa manca per mandare un'email dello spazio (vuoto = si può). */
function spazi_area_manca(array $c): array {
    $m = [];
    if (trim((string)$c['oggetto']) === '') $m[] = 'Scrivi l\'oggetto dell\'email.';
    [$ok, $frase] = nl_camp_design_stato($c);
    if (!$ok) $m[] = $frase;
    $par = [];
    if (newsletter_campagna_where($c, $par) === '') $m[] = 'Scegli a chi mandarla.';
    elseif (newsletter_campagna_conta($c) === 0 && ($c['stato'] ?? '') !== 'periodica') $m[] = 'Con questa scelta l\'email non arriva a nessuno: fra le persone scelte nessuna può ricevere le tue email (guarda il perché in Contatti).';
    if (posta_mittente()[0] === '') $m[] = 'Il sito non ha ancora un indirizzo da cui mandare le email: chiedi a chi gestisce il sito.';
    return $m;
}

/** L'anteprima e la prova: l'email come la riceve una persona (con i dati veri, se è un contatto dello spazio). */
function spazi_area_email_per(array $c, array $chi): array {
    $c['link_web'] = 0; $c['link_preferenze'] = 0; $c['utm'] = 0; $c['rispondi_a'] = '';
    return newsletter_email($c, $chi, []);
}

// ------------------------------------------------------------ Inizio

function spazi_area_inizio(array $s): never {
    $p = (int)$s['id'];
    $tot = (int)db()->query('SELECT COUNT(*) FROM ' . tbl('newsletter_iscritti') . " WHERE proprietario_id = $p")->fetchColumn();
    $ric = (int)db()->query('SELECT COUNT(*) FROM ' . tbl('newsletter_iscritti') . " i WHERE i.proprietario_id = $p AND " . nl_prop_sql_ricevibile('i'))->fetchColumn();
    $prog = (int)db()->query('SELECT COUNT(*) FROM ' . tbl('newsletter_campagne') . " WHERE proprietario_id = $p AND (stato = 'programmata' OR (stato = 'periodica' AND ricorrenza_stato IN ('attiva', 'pausa')))")->fetchColumn();
    $mese = (int)db()->query('SELECT COALESCE(SUM(inviate), 0) FROM ' . tbl('newsletter_campagne') . " WHERE proprietario_id = $p AND invio_at >= DATE_FORMAT(NOW(), '%Y-%m-01')")->fetchColumn();
    $o = '<h1>Ciao, ' . h(spazio_nome($s)) . '</h1><p class="sp-sotto">Da qui scrivi alle tue persone: le email partono a tuo nome, le risposte arrivano a te' . ((string)$s['email'] !== '' ? ' (' . h((string)$s['email']) . ')' : '') . '.</p>'
        . '<div class="sp-numeri">'
        . '<a class="sp-numero" href="' . h(spazi_url('contatti/')) . '"><b>' . $tot . '</b><span>' . ($tot === 1 ? 'contatto' : 'contatti') . '</span></a>'
        . '<a class="sp-numero" href="' . h(spazi_url('contatti/?riceve=si')) . '"><b>' . $ric . '</b><span>ricevono le tue email</span></a>'
        . '<a class="sp-numero" href="' . h(spazi_url('periodiche/')) . '"><b>' . $prog . '</b><span>' . ($prog === 1 ? 'email programmata o che si ripete' : 'email programmate o che si ripetono') . '</span></a>'
        . '<a class="sp-numero" href="' . h(spazi_url('statistiche/')) . '"><b>' . $mese . '</b><span>email partite questo mese</span></a>'
        . '</div>' . spazi_area_uso_testo($p)
        . '<section class="sp-riquadro"><h2>Scrivi un\'email</h2><p>Scegli a chi mandarla, scrivila con l\'editor (o parti da un modello) e mandala subito o programmala.</p>'
        . '<form method="post" action="' . h(spazi_url('email/nuova/')) . '" class="sp-riga">' . spazi_area_campo_gettone()
        . '<label for="sp-nuova-nome">Nome dell\'email (solo per te)</label><input id="sp-nuova-nome" name="nome" maxlength="150" placeholder="Per esempio: scadenze di dicembre">'
        . '<button type="submit" class="sp-btn">Scrivi un\'email</button></form></section>';
    spazi_area_html('Inizio', $o, '');
}

// ------------------------------------------------------------ Contatti

function spazi_area_contatti(array $s, bool $post): never {
    $p = (int)$s['id'];
    if ($post) {
        $ids = spazi_area_ids_miei((array)($_POST['ids'] ?? []));
        $az = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
        if (!$ids) { spazi_area_flash('error', 'Spunta almeno una persona dell\'elenco.'); spazi_area_vai('contatti/'); }
        if ($az === 'scrivi') { $id = spazi_area_email_crea('', $ids); spazi_area_vai($id ? 'email/' . $id . '/' : 'contatti/'); }
        $tag = newsletter_tag_dividi(is_string($_POST['tag'] ?? null) ? $_POST['tag'] : '');
        if (!$tag || !in_array($az, ['tag_aggiungi', 'tag_togli'], true)) { spazi_area_flash('error', 'Scrivi il nome del tag da aggiungere o da togliere.'); spazi_area_vai('contatti/'); }
        $n = newsletter_tag_gruppo($ids, $tag, $az === 'tag_aggiungi');
        spazi_area_flash('success', $az === 'tag_aggiungi' ? "Tag aggiunto a $n " . ($n === 1 ? 'persona' : 'persone') . '.' : "Tag tolto a $n " . ($n === 1 ? 'persona' : 'persone') . '.');
        spazi_area_vai('contatti/');
    }
    $cerca = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
    $tagF = (int)($_GET['tag'] ?? 0);
    $riceve = ($_GET['riceve'] ?? '') === 'si';
    $pag = max(1, min(1000, (int)($_GET['pagina'] ?? 1)));
    $tags = newsletter_tag_tutti();
    $nomiTag = [];
    foreach ($tags as $t) $nomiTag[(int)$t['id']] = newsletter_tag_vedi((string)$t['nome']);
    if (!isset($nomiTag[$tagF])) $tagF = 0;
    $w = ['i.proprietario_id = ' . $p]; $par = [];
    if ($cerca !== '') { $w[] = '(i.email LIKE ? OR i.nome LIKE ? OR i.cognome LIKE ?)'; $l = '%' . addcslashes($cerca, '%_\\') . '%'; array_push($par, $l, $l, $l); }
    if ($tagF) { $w[] = 'EXISTS (SELECT 1 FROM ' . tbl('newsletter_contatti_tag') . ' ct WHERE ct.contatto_id = i.id AND ct.tag_id = ?)'; $par[] = $tagF; }
    if ($riceve) $w[] = nl_prop_sql_ricevibile('i');
    $where = implode(' AND ', $w);
    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('newsletter_iscritti') . " i WHERE $where");
    $st->execute($par);
    $tot = (int)$st->fetchColumn();
    $st = db()->prepare('SELECT i.* FROM ' . tbl('newsletter_iscritti') . " i WHERE $where ORDER BY i.email LIMIT " . SPAZI_AREA_PER_PAGINA . ' OFFSET ' . (($pag - 1) * SPAZI_AREA_PER_PAGINA));
    $st->execute($par);
    $righe = $st->fetchAll();
    $tagDi = newsletter_tag_di_tanti(array_column($righe, 'id'));
    $o = '<h1>Contatti</h1><p class="sp-sotto">Le tue persone: le aggiunge il programma da cui sei partito. Qui vedi chi riceve le tue email e perché, e le raggruppi con i tag.</p>'
        . '<form method="get" class="sp-filtri" role="search"><label for="sp-q">Cerca</label><input id="sp-q" name="q" value="' . h($cerca) . '" placeholder="Nome o email">'
        . '<label for="sp-tag">Tag</label><select id="sp-tag" name="tag"><option value="0">Tutti</option>';
    foreach ($nomiTag as $id => $n) $o .= '<option value="' . $id . '"' . ($id === $tagF ? ' selected' : '') . '>' . h($n) . '</option>';
    $o .= '</select><label class="sp-spunta"><input type="checkbox" name="riceve" value="si"' . ($riceve ? ' checked' : '') . '> Solo chi riceve le mie email</label><button type="submit" class="sp-btn sp-btn-2">Filtra</button></form>';
    if (!$righe) {
        $o .= '<p class="sp-vuoto">' . ($tot === 0 && $cerca === '' && !$tagF && !$riceve ? 'Non hai ancora contatti: arrivano dal programma da cui sei partito.' : 'Nessuna persona con questi filtri.') . '</p>';
        spazi_area_html('Contatti', $o, 'contatti');
    }
    $o .= '<form method="post" class="sp-gruppo">' . spazi_area_campo_gettone()
        . '<div class="sp-tabella-cornice"><table class="sp-tabella"><caption>' . $tot . ($tot === 1 ? ' persona' : ' persone') . '</caption><thead><tr><th scope="col"><span class="sr-solo">Scegli</span></th><th scope="col">Persona</th><th scope="col">Tag</th><th scope="col">Riceve le tue email?</th></tr></thead><tbody>';
    foreach ($righe as $c) {
        $id = (int)$c['id'];
        $o .= '<tr><td><input type="checkbox" name="ids[]" value="' . $id . '" id="sp-c-' . $id . '" aria-label="Scegli ' . h(spazi_area_chi($c)) . '"></td>'
            . '<td data-etichetta="Persona"><a href="' . h(spazi_url('contatti/' . $id . '/')) . '">' . h(spazi_area_chi($c)) . '</a><br><small>' . h((string)$c['email']) . '</small></td>'
            . '<td data-etichetta="Tag">' . h(implode(', ', $tagDi[$id] ?? [])) . '</td>'
            . '<td data-etichetta="Riceve">' . spazi_area_riceve($c) . '</td></tr>';
    }
    $o .= '</tbody></table></div>'
        . '<fieldset class="sp-azioni"><legend>Con le persone spuntate</legend>'
        . '<button type="submit" name="azione" value="scrivi" class="sp-btn">Scrivi a queste persone</button>'
        . '<label for="sp-g-tag">Tag</label><input id="sp-g-tag" name="tag" maxlength="60" list="sp-tag-elenco" placeholder="Per esempio: clienti 2026">'
        . '<datalist id="sp-tag-elenco">' . implode('', array_map(fn($n) => '<option value="' . h($n) . '">', $nomiTag)) . '</datalist>'
        . '<button type="submit" name="azione" value="tag_aggiungi" class="sp-btn sp-btn-2">Aggiungi il tag</button>'
        . '<button type="submit" name="azione" value="tag_togli" class="sp-btn sp-btn-2">Togli il tag</button></fieldset></form>';
    $pagine = (int)ceil($tot / SPAZI_AREA_PER_PAGINA);
    if ($pagine > 1) {
        $q = fn(int $n) => spazi_url('contatti/?' . http_build_query(array_filter(['q' => $cerca, 'tag' => $tagF ?: null, 'riceve' => $riceve ? 'si' : null, 'pagina' => $n])));
        $o .= '<nav class="sp-pagine" aria-label="Pagine">' . ($pag > 1 ? '<a href="' . h($q($pag - 1)) . '">Pagina prima</a>' : '') . '<span>Pagina ' . $pag . ' di ' . $pagine . '</span>' . ($pag < $pagine ? '<a href="' . h($q($pag + 1)) . '">Pagina dopo</a>' : '') . '</nav>';
    }
    spazi_area_html('Contatti', $o, 'contatti');
}

function spazi_area_contatto(array $s, int $id, bool $post): never {
    $c = spazi_area_contatto_mio($id);
    if (!$c) spazi_area_non_trovato('Questa persona');
    if ($post) {
        $az = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
        if ($az === 'scrivi') { $n = spazi_area_email_crea('', [$id]); spazi_area_vai($n ? 'email/' . $n . '/' : 'contatti/' . $id . '/'); }
        if ($az === 'tag_aggiungi') {
            $t = newsletter_tag_dividi(is_string($_POST['tag'] ?? null) ? $_POST['tag'] : '');
            $n = $t ? newsletter_tag_aggiungi($id, $t, 'dallo spazio') : 0;
            spazi_area_flash($n ? 'success' : 'error', $n ? 'Tag aggiunto.' : 'Scrivi il nome di un tag che la persona non ha ancora.');
        }
        if ($az === 'tag_togli') newsletter_tag_togli($id, [(int)($_POST['tag_id'] ?? 0)], 'dallo spazio') ? spazi_area_flash('success', 'Tag tolto.') : null;
        spazi_area_vai('contatti/' . $id . '/');
    }
    $tag = newsletter_tag_di($id);
    $o = '<p class="sp-briciole"><a href="' . h(spazi_url('contatti/')) . '">Contatti</a></p><h1>' . h(spazi_area_chi($c)) . '</h1>'
        . '<dl class="sp-dati"><dt>Email</dt><dd>' . h((string)$c['email']) . '</dd><dt>Riceve le tue email?</dt><dd>' . spazi_area_riceve($c) . '</dd>';
    if (!empty($c['avviso_data'])) $o .= '<dt>Avviso</dt><dd>' . h(spazi_area_data((string)$c['avviso_data'], false)) . ', ' . h(newsletter_4byte_fuori((string)$c['avviso_fonte'])) . '</dd>';
    $attr = newsletter_attributi();
    foreach (newsletter_valori_di([$id])[$id] ?? [] as $n => $v) {
        $a = $attr[$n] ?? null;
        if (!$a || (int)$a['sistema'] || $v === '' || $v === null || $v === []) continue;
        if ($a['tipo'] === 'category') $v = (string)($a['opzioni'][(int)$v] ?? $v);
        elseif (is_array($v)) $v = implode(', ', array_map(fn($x) => (string)($a['opzioni'][(int)$x] ?? $x), $v));
        elseif ($a['tipo'] === 'boolean') $v = $v ? 'Sì' : 'No';
        $o .= '<dt>' . h(newsletter_attributo_etichetta($a)) . '</dt><dd>' . h(newsletter_4byte_fuori(html_entity_decode((string)$v, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) . '</dd>';
    }
    $o .= '</dl>';
    $o .= '<section class="sp-riquadro"><h2>Tag</h2>';
    if ($tag) {
        $o .= '<ul class="sp-tag">';
        foreach ($tag as $tid => $n) $o .= '<li>' . h($n) . ' <form method="post">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="tag_togli"><input type="hidden" name="tag_id" value="' . (int)$tid . '"><button type="submit" class="sp-link" aria-label="Togli il tag ' . h($n) . '">Togli</button></form></li>';
        $o .= '</ul>';
    } else $o .= '<p>Nessun tag.</p>';
    $o .= '<form method="post" class="sp-riga">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="tag_aggiungi"><label for="sp-t">Aggiungi un tag</label><input id="sp-t" name="tag" maxlength="60" required><button type="submit" class="sp-btn sp-btn-2">Aggiungi il tag</button></form></section>';
    $o .= '<form method="post">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="scrivi"><button type="submit" class="sp-btn">Scrivi a questa persona</button></form>';
    spazi_area_html(spazi_area_chi($c), $o, 'contatti');
}

// ------------------------------------------------------------ Email

function spazi_area_email_nuova(bool $post): never {
    if (!$post) spazi_area_vai('email/');
    $nome = is_string($_POST['nome'] ?? null) ? $_POST['nome'] : '';
    $id = spazi_area_email_crea($nome, []);
    if (!$id) { spazi_area_flash('error', 'Non sono riuscito a creare l\'email: riprova.'); spazi_area_vai('email/'); }
    spazi_area_vai('email/' . $id . '/');
}

function spazi_area_email_elenco(array $s, bool $post): never {
    $p = (int)$s['id'];
    $righe = db()->query('SELECT * FROM ' . tbl('newsletter_campagne') . " WHERE proprietario_id = $p ORDER BY FIELD(stato, 'bozza', 'programmata', 'in_invio') DESC, COALESCE(invio_at, aggiornato) DESC, id DESC LIMIT 200")->fetchAll();
    $o = '<h1>Email</h1><form method="post" action="' . h(spazi_url('email/nuova/')) . '" class="sp-riga">' . spazi_area_campo_gettone()
        . '<label for="sp-nuova-nome">Nome dell\'email (solo per te)</label><input id="sp-nuova-nome" name="nome" maxlength="150"><button type="submit" class="sp-btn">Scrivi un\'email</button></form>';
    if (!$righe) {
        $o .= '<p class="sp-vuoto">Non hai ancora scritto email.</p>';
        spazi_area_html('Email', $o, 'email');
    }
    $o .= '<div class="sp-tabella-cornice"><table class="sp-tabella"><caption>Le tue email</caption><thead><tr><th scope="col">Email</th><th scope="col">Stato</th><th scope="col">Quando</th><th scope="col">Partite</th><th scope="col">Aperte</th><th scope="col">Clic</th></tr></thead><tbody>';
    foreach ($righe as $c) {
        $e = newsletter_conteggio_eventi((int)$c['id']);
        $o .= '<tr><td data-etichetta="Email"><a href="' . h(spazi_url('email/' . (int)$c['id'] . '/')) . '">' . h(newsletter_4byte_fuori((string)($c['nome'] ?: $c['oggetto'])) ?: 'Senza nome') . '</a></td>'
            . '<td data-etichetta="Stato">' . h(spazi_area_stati_campagna()[$c['stato']] ?? $c['stato']) . '</td>'
            . '<td data-etichetta="Quando">' . h(spazi_area_data($c['invio_at'])) . '</td>'
            . '<td data-etichetta="Partite">' . (int)$c['inviate'] . '</td><td data-etichetta="Aperte">' . (int)$e['apertura'] . '</td><td data-etichetta="Clic">' . (int)$e['clic'] . '</td></tr>';
    }
    $o .= '</tbody></table></div>';
    spazi_area_html('Email', $o, 'email');
}

function spazi_area_email(array $s, int $id, bool $post): never {
    $c = spazi_area_campagna_mia($id);
    if (!$c) spazi_area_non_trovato('Questa email');
    $mod = newsletter_campagna_modificabile($c);
    $qui = 'email/' . $id . '/';
    if ($post) {
        $az = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
        $vuoto = fn($k, $max) => newsletter_4byte_dentro(mb_substr(trim(str_replace(["\r", "\n"], ' ', is_string($_POST[$k] ?? null) ? $_POST[$k] : '')), 0, $max));
        if (in_array($az, ['testi', 'destinatari', 'modello', 'invia', 'ripeti'], true) && !$mod) { spazi_area_flash('error', 'Questa email è già partita: non si cambia più. Per mandarne una simile usa «Duplica».'); spazi_area_vai($qui); }
        // 3.14.0: un'email che si ripete non parte "una volta sola": si cambia quando si ripete, o si duplica.
        if ($az === 'invia' && $c['stato'] === 'periodica') { spazi_area_flash('error', 'Questa email si ripete: per mandarla una volta sola usa «Duplica».'); spazi_area_vai($qui . '#sp-invio'); }
        switch ($az) {
            case 'testi':
                $nome = $vuoto('nome', 150);
                db()->prepare('UPDATE ' . tbl('newsletter_campagne') . ' SET nome = ?, oggetto = ?, anteprima = ?, aggiornato = NOW() WHERE id = ?')->execute([$nome !== '' ? $nome : (string)$c['nome'], $vuoto('oggetto', 200), $vuoto('anteprima', 200), $id]);
                spazi_area_flash('success', 'Salvato.');
                spazi_area_vai($qui . '#sp-testi');
            case 'destinatari':
                $tipo = in_array($_POST['tipo'] ?? '', ['tutti', 'tag', 'persone'], true) ? $_POST['tipo'] : 'tutti';
                $dest = ['tipo' => $tipo];
                $avviso = '';
                if ($tipo === 'tag') {
                    $t = (int)($_POST['tag'] ?? 0);
                    if (newsletter_tag_nome_di($t) === '') { spazi_area_flash('error', 'Scegli uno dei tuoi tag.'); spazi_area_vai($qui . '#sp-dest'); }
                    $dest['tag'] = $t;
                }
                if ($tipo === 'persone' && $c['stato'] === 'periodica') { spazi_area_flash('error', 'Un\'email che si ripete va a tutti i tuoi contatti o a chi ha un tag: «Solo alcune persone» non si ripete.'); spazi_area_vai($qui . '#sp-dest'); }
                if ($tipo === 'persone') {
                    $ids = spazi_area_ids_miei((array)($_POST['ids'] ?? []));
                    $scartate = [];
                    $email = preg_split('/[\s,;]+/', is_string($_POST['aggiungi'] ?? null) ? mb_strtolower($_POST['aggiungi']) : '', -1, PREG_SPLIT_NO_EMPTY) ?: [];
                    $trova = db()->prepare('SELECT id FROM ' . tbl('newsletter_iscritti') . ' WHERE email = ? AND proprietario_id = ?');
                    foreach (array_slice($email, 0, 500) as $e) {
                        $trova->execute([$e, nl_prop()]);
                        if ($x = (int)$trova->fetchColumn()) $ids[] = $x; else $scartate[] = mb_substr($e, 0, 190);
                    }
                    $ids = array_values(array_unique($ids));
                    if (!$ids) { spazi_area_flash('error', 'Scegli almeno una persona fra i tuoi contatti' . ($scartate ? ' (non sono fra i tuoi contatti: ' . implode(', ', $scartate) . ')' : '') . '.'); spazi_area_vai($qui . '#sp-dest'); }
                    $dest['ids'] = $ids;
                    if ($scartate) $avviso = ' Non sono fra i tuoi contatti, quindi non le ho aggiunte: ' . implode(', ', $scartate) . '.';
                }
                db()->prepare('UPDATE ' . tbl('newsletter_campagne') . ' SET prop_dest = ?, aggiornato = NOW() WHERE id = ?')->execute([json_encode($dest), $id]);
                spazi_area_flash($avviso ? 'error' : 'success', 'Destinatari salvati.' . $avviso);
                spazi_area_vai($qui . '#sp-dest');
            case 'modello':
                $m = nd_modello_mio((int)($_POST['modello'] ?? 0), true);
                if (!$m || $m['editor'] !== 'blocchi') { spazi_area_flash('error', 'Scegli uno dei modelli dell\'elenco.'); spazi_area_vai($qui . '#sp-contenuto-email'); }
                $e = nd_campagna_da_modello($id, $m);
                if ($e === '' && trim((string)$c['oggetto']) === '' && trim((string)$m['oggetto']) !== '') db()->prepare('UPDATE ' . tbl('newsletter_campagne') . ' SET oggetto = ? WHERE id = ?')->execute([(string)$m['oggetto'], $id]);
                spazi_area_flash($e === '' ? 'success' : 'error', $e === '' ? 'Il modello è nell\'email: cambialo come vuoi con l\'editor.' : $e);
                spazi_area_vai($qui . '#sp-contenuto-email');
            case 'prova':
                $a = (string)$s['email'];
                if (!filter_var($a, FILTER_VALIDATE_EMAIL)) { spazi_area_flash('error', 'Il tuo spazio non ha un\'email: la prova non ha dove arrivare. Chiedi al programma da cui sei partito di aggiungerla.'); spazi_area_vai($qui . '#sp-invio'); }
                [$ogg, $html, $intest] = spazi_area_email_per($c, ['id' => 0, 'nome' => 'Giulia', 'email' => $a]);
                posta_invia($a, '[PROVA] ' . $ogg, $html, $intest, 'prova') ? spazi_area_flash('success', 'Prova mandata a ' . $a . '.') : spazi_area_flash('error', 'La prova non è partita: ' . posta_errore());
                spazi_area_vai($qui . '#sp-invio');
            case 'invia':
                $manca = spazi_area_manca($c);
                if ($manca) { spazi_area_flash('error', 'Prima di mandarla: ' . implode(' ', $manca)); spazi_area_vai($qui . '#sp-invio'); }
                $n = newsletter_campagna_conta($c);
                if (($_POST['quando'] ?? '') === 'programma') {
                    $t = strtotime(is_string($_POST['invio_at'] ?? null) ? $_POST['invio_at'] : '');
                    if (!$t || $t < time() - 60) { spazi_area_flash('error', 'Scegli un giorno e un\'ora che devono ancora venire, oppure «Manda adesso».'); spazi_area_vai($qui . '#sp-invio'); }
                    db()->prepare('UPDATE ' . tbl('newsletter_campagne') . " SET stato = 'programmata', invio_at = ?, aggiornato = NOW() WHERE id = ?")->execute([date('Y-m-d H:i:00', max($t, time())), $id]);
                    spazi_area_flash('success', 'Email programmata per il ' . date('d/m/Y \a\l\l\e H:i', max($t, time())) . ", verso $n " . ($n === 1 ? 'persona' : 'persone') . ' (contate adesso).');
                } else {
                    db()->prepare('UPDATE ' . tbl('newsletter_campagne') . " SET stato = 'programmata', invio_at = NOW(), aggiornato = NOW() WHERE id = ?")->execute([$id]);
                    spazi_area_flash('success', "Email in partenza verso $n " . ($n === 1 ? 'persona' : 'persone') . ': parte entro pochi minuti.');
                }
                spazi_area_vai($qui);
            case 'ripeti': // 3.14.0: falla ripetere nel tempo, o cambia quando si ripete
                $manca = spazi_area_manca(['stato' => 'periodica'] + $c);
                if ($manca) { spazi_area_flash('error', 'Prima di farla ripetere: ' . implode(' ', $manca)); spazi_area_vai($qui . '#sp-invio'); }
                $r = nl_per_regola_da_post($_POST);
                $e = is_string($r) ? $r : nl_per_imposta($id, $r);
                if ($e !== '') { spazi_area_flash('error', $e); spazi_area_vai($qui . '#sp-invio'); }
                $c = newsletter_campagna($id);
                spazi_area_flash('success', 'L\'email si ripete ' . nl_per_testo($r) . '. Primo giro: ' . spazi_area_data($c['ricorrenza_prossima']) . '. Ogni volta va a chi in quel momento è fra i destinatari.');
                spazi_area_vai($qui . '#sp-invio');
            case 'ripeti_pausa': case 'ripeti_riprendi': case 'ripeti_ferma':
                $e = nl_per_cambia($id, substr($az, 7));
                spazi_area_flash($e === '' ? 'success' : 'error', $e === '' ? ['pausa' => 'In pausa: nessun giro parte finché non la riprendi.', 'riprendi' => 'Ripresa: il prossimo giro è alla prossima data.', 'ferma' => 'Fermata per sempre. I giri già partiti restano.'][substr($az, 7)] : $e);
                spazi_area_vai($qui . '#sp-invio');
            case 'togli_programma':
                db()->prepare('UPDATE ' . tbl('newsletter_campagne') . " SET stato = 'bozza', invio_at = NULL WHERE id = ? AND stato = 'programmata'")->execute([$id]);
                spazi_area_flash('success', 'L\'email è tornata in bozza: non parte più finché non la mandi di nuovo.');
                spazi_area_vai($qui);
            case 'duplica':
                $n = newsletter_campagna_crea(newsletter_4byte_fuori((string)$c['nome']) . ' (copia)');
                if (is_int($n)) db()->prepare('UPDATE ' . tbl('newsletter_campagne') . ' SET proprietario_id = ?, editor = ?, design = ?, corpo = ?, oggetto = ?, anteprima = ?, link_web = 0, link_preferenze = 0, utm = 0, prop_dest = ? WHERE id = ?')
                    ->execute([nl_prop(), $c['editor'] === 'html' ? 'blocchi' : $c['editor'], (string)$c['design'], (string)$c['corpo'], (string)$c['oggetto'], (string)$c['anteprima'], (string)$c['prop_dest'], $n]);
                spazi_area_vai(is_int($n) ? 'email/' . $n . '/' : $qui);
            case 'elimina':
                if ($c['stato'] !== 'bozza') { spazi_area_flash('error', 'Si eliminano solo le bozze.'); spazi_area_vai($qui); }
                newsletter_campagna_elimina($id);
                spazi_area_flash('success', 'Bozza eliminata.');
                spazi_area_vai('email/');
        }
        spazi_area_vai($qui);
    }
    $dest = nl_prop_dest($c);
    $nomiTag = [];
    foreach (newsletter_tag_tutti() as $t) $nomiTag[(int)$t['id']] = newsletter_tag_vedi((string)$t['nome']);
    $dis = $mod ? '' : ' disabled';
    $stato = spazi_area_stati_campagna()[$c['stato']] ?? $c['stato'];
    $o = '<p class="sp-briciole"><a href="' . h(spazi_url('email/')) . '">Email</a></p><h1>' . h(newsletter_4byte_fuori((string)($c['nome'] ?: 'Email senza nome'))) . '</h1>'
        . '<p class="sp-sotto">Stato: <b>' . h($stato) . '</b>' . ($c['stato'] === 'programmata' ? ', parte il ' . h(spazi_area_data($c['invio_at'])) : '') . ($c['stato'] === 'periodica' ? '. ' . h(nl_per_riassunto($c)) : '.') . '</p>'
        . ((int)($c['ricorrenza_madre'] ?? 0) && ($cm = spazi_area_campagna_mia((int)$c['ricorrenza_madre'])) ? '<p class="sp-aiuto">Giro del ' . h(date('d/m/Y', strtotime((string)$c['ricorrenza_giro']))) . ' dell\'email che si ripete «<a href="' . h(spazi_url('email/' . (int)$cm['id'] . '/')) . '">' . h(newsletter_4byte_fuori((string)($cm['nome'] ?: $cm['oggetto']))) . '</a>».</p>' : '');
    // Oggetto
    $o .= '<section class="sp-riquadro" id="sp-testi"><h2>Nome e oggetto</h2><form method="post" class="sp-modulo">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="testi">'
        . '<label for="sp-e-nome">Nome (solo per te)</label><input id="sp-e-nome" name="nome" maxlength="150" value="' . h(newsletter_4byte_fuori((string)$c['nome'])) . '"' . $dis . '>'
        . '<label for="sp-e-ogg">Oggetto</label><input id="sp-e-ogg" name="oggetto" maxlength="200" value="' . h(newsletter_4byte_fuori((string)$c['oggetto'])) . '"' . $dis . '>'
        . '<label for="sp-e-ant">Anteprima (la riga che si legge dopo l\'oggetto, facoltativa)</label><input id="sp-e-ant" name="anteprima" maxlength="200" value="' . h(newsletter_4byte_fuori((string)$c['anteprima'])) . '"' . $dis . '>'
        . ($mod ? '<button type="submit" class="sp-btn sp-btn-2">Salva nome e oggetto</button>' : '') . '</form></section>';
    // Destinatari
    $n = newsletter_campagna_conta($c);
    $o .= '<section class="sp-riquadro" id="sp-dest"><h2>A chi</h2><form method="post" class="sp-modulo">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="destinatari">'
        . '<fieldset><legend>Manda l\'email a</legend>'
        . '<label class="sp-spunta"><input type="radio" name="tipo" value="tutti"' . ($dest['tipo'] === 'tutti' ? ' checked' : '') . $dis . '> Tutti i tuoi contatti</label>'
        . '<label class="sp-spunta"><input type="radio" name="tipo" value="tag"' . ($dest['tipo'] === 'tag' ? ' checked' : '') . ($nomiTag ? '' : ' disabled') . $dis . '> Chi ha un tag</label>';
    if ($nomiTag) {
        $o .= '<label for="sp-d-tag">Tag</label><select id="sp-d-tag" name="tag"' . $dis . '>';
        foreach ($nomiTag as $tid => $nt) $o .= '<option value="' . $tid . '"' . ($dest['tipo'] === 'tag' && $dest['tag'] === $tid ? ' selected' : '') . '>' . h($nt) . '</option>';
        $o .= '</select>';
    }
    $o .= '<label class="sp-spunta"><input type="radio" name="tipo" value="persone"' . ($dest['tipo'] === 'persone' ? ' checked' : '') . $dis . '> Solo alcune persone</label>';
    if ($dest['tipo'] === 'persone' && $dest['ids']) {
        $st = db()->query('SELECT * FROM ' . tbl('newsletter_iscritti') . ' WHERE proprietario_id = ' . nl_prop() . ' AND id IN (' . implode(',', $dest['ids']) . ') ORDER BY email LIMIT 500');
        $o .= '<ul class="sp-persone">';
        foreach ($st as $r) $o .= '<li><label class="sp-spunta"><input type="checkbox" name="ids[]" value="' . (int)$r['id'] . '" checked' . $dis . '> ' . h(spazi_area_chi($r)) . ' (' . h((string)$r['email']) . ')</label> ' . spazi_area_riceve($r) . '</li>';
        $o .= '</ul>';
    }
    if ($mod) $o .= '<label for="sp-d-agg">Aggiungi persone (le loro email, una per riga)</label><textarea id="sp-d-agg" name="aggiungi" rows="3"></textarea><p class="sp-aiuto">Valgono solo le persone che sono già fra i tuoi contatti.</p>';
    $o .= '</fieldset>' . ($mod ? '<button type="submit" class="sp-btn sp-btn-2">Salva i destinatari</button>' : '') . '</form>'
        . '<p role="status">' . ($c['stato'] === 'bozza' || $c['stato'] === 'programmata' ? 'Adesso la riceverebbero <b>' . $n . '</b> ' . ($n === 1 ? 'persona' : 'persone') . ': chi si è disiscritto da te, chi ha l\'indirizzo che rifiuta le email e chi non è né iscritto né avvisato resta fuori.' : 'Partita verso ' . (int)$c['destinatari'] . ' persone.') . '</p></section>';
    // Contenuto
    $o .= '<section class="sp-riquadro" id="sp-contenuto-email"><h2>Il testo dell\'email</h2>'
        . '<p>' . ($mod ? '<a class="sp-btn" href="' . h(spazi_url($qui . 'editor/')) . '">Apri l\'editor</a>' : '<a class="sp-btn sp-btn-2" href="' . h(spazi_url($qui . 'editor/')) . '">Guarda l\'email</a>') . '</p>';
    if ($mod) {
        $modelli = array_merge(array_filter(nd_modelli(true), fn($m) => $m['editor'] === 'blocchi'), nd_modelli_condivisi());
        if ($modelli) {
            $o .= '<form method="post" class="sp-riga">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="modello"><label for="sp-m">Parti da un modello</label><select id="sp-m" name="modello">';
            foreach ($modelli as $m) $o .= '<option value="' . (int)$m['id'] . '">' . h(newsletter_4byte_fuori((string)$m['nome'])) . ((int)$m['proprietario_id'] === 0 ? ' (del sito)' : '') . '</option>';
            $o .= '</select><button type="submit" class="sp-btn sp-btn-2">Usa il modello</button></form><p class="sp-aiuto">Il modello prende il posto del testo che c\'è adesso.</p>';
        }
    }
    $o .= '</section>';
    // Invio
    $o .= '<section class="sp-riquadro" id="sp-invio"><h2>' . ($c['stato'] === 'periodica' ? 'Si ripete' : 'Manda') . '</h2>';
    $campiRic = fn(?array $r) => nl_per_campi($r, 'ric', ['spunta' => 'sp-spunta', 'aiuto' => 'sp-aiuto', 'gruppo' => 'sp-ric-campo', 'fieldset' => 'sp-ric-scelte']);
    if ($c['stato'] === 'periodica') {
        // 3.14.0: l'email che si ripete: stato, giri, pausa, riprendi, ferma, cambia la regola.
        $o .= spazi_area_ricorrente($c, $campiRic, $mod);
    } elseif ($mod) {
        $manca = spazi_area_manca($c);
        if ($manca) $o .= '<div class="sp-msg sp-msg-error" role="note"><b>Prima di mandarla:</b><ul>' . implode('', array_map(fn($x) => '<li>' . h($x) . '</li>', $manca)) . '</ul></div>';
        $o .= '<form method="post" class="sp-modulo">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="invia"><fieldset><legend>Quando</legend>'
            . '<label class="sp-spunta"><input type="radio" name="quando" value="subito"' . ($c['stato'] !== 'programmata' ? ' checked' : '') . '> Manda adesso</label>'
            . '<label class="sp-spunta"><input type="radio" name="quando" value="programma"' . ($c['stato'] === 'programmata' ? ' checked' : '') . '> Programma per giorno e ora</label>'
            . '<label for="sp-quando">Giorno e ora</label><input type="datetime-local" id="sp-quando" name="invio_at" value="' . h($c['invio_at'] ? date('Y-m-d\TH:i', strtotime((string)$c['invio_at'])) : date('Y-m-d\TH:i', strtotime('+1 day 09:00'))) . '"></fieldset>'
            . '<button type="submit" class="sp-btn"' . ($manca ? ' disabled aria-disabled="true"' : '') . '>' . ($c['stato'] === 'programmata' ? 'Salva la programmazione' : 'Manda l\'email') . '</button></form>';
        if (nl_prop_dest($c)['tipo'] !== 'persone') $o .= '<details class="sp-ripeti" id="sp-ripeti"><summary>Oppure falla ripetere nel tempo</summary><form method="post" class="sp-modulo">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="ripeti">'
            . $campiRic(null) . '<p class="sp-aiuto">Ogni giro va a chi in quel momento è fra i destinatari (tutti i tuoi contatti o chi ha il tag scelto). Se il sito resta fermo, al primo giro utile ne parte uno solo.</p>'
            . '<button type="submit" class="sp-btn">Fai ripetere l\'email</button></form></details>';
        else $o .= '<p class="sp-aiuto">Per farla ripetere nel tempo scegli in «A chi» tutti i tuoi contatti o un tag.</p>';
        $o .= ''
            . '<form method="post" class="sp-riga">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="prova"><button type="submit" class="sp-btn sp-btn-2">Mandami una prova</button><span class="sp-aiuto">Arriva a ' . h((string)$s['email'] ?: 'nessuno: il tuo spazio non ha un\'email') . '.</span></form>';
        if ($c['stato'] === 'programmata') $o .= '<form method="post">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="togli_programma"><button type="submit" class="sp-btn sp-btn-2">Torna in bozza</button></form>';
    } else {
        $e = newsletter_conteggio_eventi($id);
        $o .= '<dl class="sp-dati"><dt>Partite</dt><dd>' . (int)$c['inviate'] . '</dd><dt>Aperte</dt><dd>' . (int)$e['apertura'] . '</dd><dt>Con almeno un clic</dt><dd>' . (int)$e['clic'] . '</dd><dt>Uscite</dt><dd>' . (int)($e['uscita'] ?? 0) . '</dd></dl>';
    }
    $o .= '<div class="sp-riga"><form method="post">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="duplica"><button type="submit" class="sp-btn sp-btn-2">Duplica</button></form>';
    if ($c['stato'] === 'bozza') $o .= '<form method="post">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="elimina"><button type="submit" class="sp-btn sp-btn-2" data-conferma="Eliminare questa bozza? Non si torna indietro.">Elimina la bozza</button></form>';
    $o .= '</div></section>';
    spazi_area_html(newsletter_4byte_fuori((string)($c['nome'] ?: 'Email')), $o, 'email');
}

/** 3.14.0: il riquadro di un'email che si ripete: stato, prossimo giro, giri con i numeri, pausa, riprendi, ferma, regola. */
function spazi_area_ricorrente(array $c, callable $campiRic, bool $mod): string {
    $id = (int)$c['id'];
    $o = '<p role="status" id="sp-ric-stato">' . h(nl_per_riassunto($c)) . '</p><div class="sp-riga">';
    $btn = fn(string $az, string $t, string $conf = '') => '<form method="post">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="' . $az . '"><button type="submit" class="sp-btn' . ($az === 'ripeti_riprendi' ? '' : ' sp-btn-2') . '"' . ($conf !== '' ? ' data-conferma="' . h($conf) . '"' : '') . '>' . h($t) . '</button></form>';
    if ($c['ricorrenza_stato'] === 'attiva') $o .= $btn('ripeti_pausa', 'Metti in pausa');
    if ($c['ricorrenza_stato'] === 'pausa') $o .= $btn('ripeti_riprendi', 'Riprendi');
    if (in_array($c['ricorrenza_stato'], ['attiva', 'pausa'], true)) $o .= $btn('ripeti_ferma', 'Ferma per sempre', 'Fermare per sempre? I giri già partiti restano; per ricominciare usa «Duplica».');
    $o .= '</div>';
    if ($mod) $o .= '<details class="sp-ripeti"><summary>Cambia quando si ripete</summary><form method="post" class="sp-modulo">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="ripeti">'
        . $campiRic(nl_per_regola_di($c)) . '<button type="submit" class="sp-btn">Salva</button></form></details>';
    $giri = nl_per_giri($id, 60);
    if (!$giri) return $o . '<p class="sp-aiuto">Ancora nessun giro: il primo parte alla prossima data.</p>';
    $o .= '<div class="sp-tabella-cornice"><table class="sp-tabella" id="sp-giri"><caption>I giri partiti</caption><thead><tr><th scope="col">Giro</th><th scope="col">Stato</th><th scope="col">Partite</th><th scope="col">Aperte</th><th scope="col">Clic</th></tr></thead><tbody>';
    foreach ($giri as $g) {
        $e = newsletter_conteggio_eventi((int)$g['id']);
        $o .= '<tr><td data-etichetta="Giro"><a href="' . h(spazi_url('email/' . (int)$g['id'] . '/')) . '">' . h(date('d/m/Y', strtotime((string)$g['ricorrenza_giro']))) . '</a></td><td data-etichetta="Stato">' . h(spazi_area_stati_campagna()[$g['stato']] ?? $g['stato']) . '</td><td data-etichetta="Partite">' . (int)$g['inviate'] . '</td><td data-etichetta="Aperte">' . (int)$e['apertura'] . '</td><td data-etichetta="Clic">' . (int)$e['clic'] . '</td></tr>';
    }
    return $o . '</tbody></table></div>';
}

/** La pagina dell'editor nello spazio: i file del pannello serviti da /admin/assets/ (solo grafica e script, niente dati). */
function spazi_area_editor(array $v): never {
    spazi_area_intestazioni();
    header('Content-Type: text/html; charset=UTF-8');
    $v['file'] = function (string $rel): string {
        $p = cms_radice() . '/admin/' . $rel;
        return htmlspecialchars(cms_base() . '/admin/' . $rel . (is_file($p) ? '?v=' . filemtime($p) : ''), ENT_QUOTES, 'UTF-8');
    };
    $v['aspetto'] = 'aria';
    $v['link_sito'] = false;
    nd_pagina_vista($v);
    exit;
}

function spazi_area_email_editor(array $s, int $id, bool $post): never {
    $c = spazi_area_campagna_mia($id);
    if (!$c) spazi_area_non_trovato('Questa email');
    $mod = newsletter_campagna_modificabile($c);
    if ($post) nd_pagina_post([
        'csrf_ok' => true,
        'modificabile' => $mod,
        'salva' => function (array $d) use ($id): string {
            $x = spazi_area_campagna_mia($id);
            if (!$x || !newsletter_campagna_modificabile($x)) return 'Questa email è già partita: il testo non si cambia più.';
            db()->prepare('UPDATE ' . tbl('newsletter_campagne') . " SET editor = 'blocchi', design = ?, aggiornato = NOW() WHERE id = ?")->execute([nd_json($d), $id]);
            return '';
        },
        'anteprima' => function (array $d) use ($c): array {
            $x = $c; $x['editor'] = 'blocchi'; $x['design'] = nd_json($d);
            [$o, $h] = spazi_area_email_per($x, ['id' => 0, 'nome' => 'Giulia', 'email' => '']);
            return [$o, $h];
        },
        'modello' => function (string $nome, array $d, bool $attivo) use ($c): array {
            $r = nd_modello_crea($nome, $d, ['attivo' => 1, 'oggetto' => newsletter_4byte_fuori((string)$c['oggetto'])]);
            return is_int($r) ? ['ok' => true, 'id' => $r, 'messaggio' => 'Modello salvato: lo trovi in Modelli e nella scelta «Parti da un modello».'] : ['errore' => $r];
        },
    ]);
    if ($c['editor'] !== 'blocchi') db()->prepare('UPDATE ' . tbl('newsletter_campagne') . " SET editor = 'blocchi' WHERE id = ? AND stato = 'bozza'")->execute([$id]);
    spazi_area_editor([
        'nome' => newsletter_4byte_fuori((string)($c['nome'] ?: $c['oggetto'])) ?: 'Email senza nome',
        'sottotitolo' => 'Il testo dell\'email',
        'indietro' => spazi_url('email/' . $id . '/'), 'torna' => 'Torna all\'email',
        'modificabile' => $mod, 'partita' => !$mod, 'come_modello' => $mod,
        'dati' => nd_pagina_dati(nd_senza_piede(nd_design((string)$c['design']) ?? nd_senza_piede(nd_design_vuoto())), true, $mod, spazi_area_gettone()),
    ]);
}

// ------------------------------------------------------------ Modelli

function spazi_area_modelli(array $s, bool $post): never {
    if ($post) {
        $az = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
        $mid = (int)($_POST['id'] ?? 0);
        if ($az === 'nuovo') {
            $r = nd_modello_crea(is_string($_POST['nome'] ?? null) && trim($_POST['nome']) !== '' ? $_POST['nome'] : 'Modello del ' . date('d/m/Y'), nd_senza_piede(nd_design_vuoto()), ['attivo' => 1]);
            if (is_int($r)) spazi_area_vai('modelli/' . $r . '/editor/');
            spazi_area_flash('error', (string)$r);
        } elseif ($az === 'copia') {
            $r = spazi_modello_copia($mid);
            spazi_area_flash($r ? 'success' : 'error', $r ? 'Modello copiato fra i tuoi: cambialo come vuoi.' : 'Questo modello non si può copiare.');
        } elseif ($az === 'elimina') {
            nd_modello_mio($mid) && nd_modello_elimina($mid) ? spazi_area_flash('success', 'Modello eliminato.') : spazi_area_flash('error', 'Questo modello non è fra i tuoi.');
        }
        spazi_area_vai('modelli/');
    }
    $miei = nd_modelli();
    $cond = nd_modelli_condivisi();
    $o = '<h1>Modelli</h1><p class="sp-sotto">Le email da cui partire. I tuoi li cambi come vuoi; quelli del sito li copi fra i tuoi.</p>'
        . '<form method="post" class="sp-riga">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="nuovo"><label for="sp-mn">Nome del modello</label><input id="sp-mn" name="nome" maxlength="150"><button type="submit" class="sp-btn">Crea un modello</button></form>'
        . '<section class="sp-riquadro"><h2>I tuoi modelli</h2>';
    if (!$miei) $o .= '<p>Non hai ancora modelli. Creane uno, copia uno del sito o salva un\'email come modello dall\'editor.</p>';
    else {
        $o .= '<ul class="sp-elenco">';
        foreach ($miei as $m) $o .= '<li><b>' . h(newsletter_4byte_fuori((string)$m['nome'])) . '</b> <a class="sp-btn sp-btn-2" href="' . h(spazi_url('modelli/' . (int)$m['id'] . '/editor/')) . '">Modifica</a>'
            . '<form method="post">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="elimina"><input type="hidden" name="id" value="' . (int)$m['id'] . '"><button type="submit" class="sp-btn sp-btn-2" data-conferma="Eliminare il modello? Le email già fatte non cambiano.">Elimina</button></form></li>';
        $o .= '</ul>';
    }
    $o .= '</section><section class="sp-riquadro"><h2>Modelli del sito</h2>';
    if (!$cond) $o .= '<p>Il sito non condivide modelli, per ora.</p>';
    else {
        $o .= '<ul class="sp-elenco">';
        foreach ($cond as $m) $o .= '<li><b>' . h(newsletter_4byte_fuori((string)$m['nome'])) . '</b><form method="post">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="copia"><input type="hidden" name="id" value="' . (int)$m['id'] . '"><button type="submit" class="sp-btn sp-btn-2">Copia fra i miei</button></form></li>';
        $o .= '</ul>';
    }
    $o .= '</section>';
    spazi_area_html('Modelli', $o, 'modelli');
}

function spazi_area_modello_editor(array $s, int $id, bool $post): never {
    $m = nd_modello_mio($id);
    if (!$m || $m['editor'] !== 'blocchi') spazi_area_non_trovato('Questo modello');
    if ($post) nd_pagina_post([
        'csrf_ok' => true,
        'modificabile' => true,
        'salva' => function (array $d) use ($id): string { return nd_modello_cambia($id, ['design' => nd_json($d)]) ? '' : 'Questo modello non è fra i tuoi.'; },
        'anteprima' => function (array $d) use ($m): array {
            $c = ['id' => 0, 'oggetto' => newsletter_4byte_fuori((string)$m['oggetto']), 'anteprima' => '', 'editor' => 'blocchi', 'design' => nd_json($d), 'proprietario_id' => nl_prop()];
            return spazi_area_email_per($c, ['id' => 0, 'nome' => 'Giulia', 'email' => '']);
        },
    ]);
    spazi_area_editor([
        'nome' => newsletter_4byte_fuori((string)$m['nome']), 'sottotitolo' => 'Modello di email',
        'indietro' => spazi_url('modelli/'), 'torna' => 'Torna ai modelli',
        'modificabile' => true, 'partita' => false, 'come_modello' => false,
        'dati' => nd_pagina_dati(nd_senza_piede(nd_design((string)$m['design']) ?? nd_senza_piede(nd_design_vuoto())), false, true, spazi_area_gettone()),
    ]);
}

// ------------------------------------------------------------ Programmate

function spazi_area_periodiche(array $s): never {
    $p = (int)$s['id'];
    $righe = db()->query('SELECT * FROM ' . tbl('newsletter_campagne') . " WHERE proprietario_id = $p AND stato IN ('programmata', 'in_invio') ORDER BY invio_at, id")->fetchAll();
    // 3.14.0: le email che si ripetono, in cima (l'app apre questa pagina con vai=periodiche).
    $ric = db()->query('SELECT * FROM ' . tbl('newsletter_campagne') . " WHERE proprietario_id = $p AND stato = 'periodica' ORDER BY FIELD(ricorrenza_stato, 'attiva', 'pausa', 'finita', 'ferma'), ricorrenza_prossima, id")->fetchAll();
    $o = '<h1>Email che si ripetono e programmate</h1><p class="sp-sotto">Le email che partono da sole: ogni settimana, ogni mese, ogni tanti giorni, oppure una volta al giorno e all\'ora scelti. Per un\'email che parte ogni volta dopo un fatto (un tag, una data) usa le <a href="' . h(spazi_url('automazioni/')) . '">Automazioni</a>.</p>';
    $o .= '<section class="sp-riquadro" id="sp-ricorrenti"><h2>Si ripetono</h2>';
    if (!$ric) $o .= '<p class="sp-vuoto">Nessuna email che si ripete. Scrivine una e, al momento di mandarla, scegli «Oppure falla ripetere nel tempo».</p>';
    else {
        $o .= '<div class="sp-tabella-cornice"><table class="sp-tabella"><caption>Le tue email che si ripetono</caption><thead><tr><th scope="col">Email</th><th scope="col">Come</th><th scope="col">Giri partiti</th></tr></thead><tbody>';
        foreach ($ric as $c) $o .= '<tr><td data-etichetta="Email"><a href="' . h(spazi_url('email/' . (int)$c['id'] . '/')) . '">' . h(newsletter_4byte_fuori((string)($c['nome'] ?: $c['oggetto']))) . '</a></td><td data-etichetta="Come">' . h(nl_per_riassunto($c)) . '</td><td data-etichetta="Giri">' . count(nl_per_giri((int)$c['id'], 500)) . '</td></tr>';
        $o .= '</tbody></table></div>';
    }
    $o .= '</section><h2 class="sp-titolo-2">Programmate una volta</h2>';
    if (!$righe) $o .= '<p class="sp-vuoto">Nessuna email programmata. Scrivine una e scegli «Programma per giorno e ora».</p>';
    else {
        $o .= '<div class="sp-tabella-cornice"><table class="sp-tabella"><caption>In attesa di partire</caption><thead><tr><th scope="col">Email</th><th scope="col">Parte</th><th scope="col">Persone adesso</th></tr></thead><tbody>';
        foreach ($righe as $c) $o .= '<tr><td data-etichetta="Email"><a href="' . h(spazi_url('email/' . (int)$c['id'] . '/')) . '">' . h(newsletter_4byte_fuori((string)($c['nome'] ?: $c['oggetto']))) . '</a></td><td data-etichetta="Parte">' . h($c['stato'] === 'in_invio' ? 'Sta partendo' : spazi_area_data($c['invio_at'])) . '</td><td data-etichetta="Persone">' . newsletter_campagna_conta($c) . '</td></tr>';
        $o .= '</tbody></table></div>';
    }
    $o .= '<form method="post" action="' . h(spazi_url('email/nuova/')) . '">' . spazi_area_campo_gettone() . '<button type="submit" class="sp-btn">Scrivi un\'email</button></form>';
    spazi_area_html('Programmate', $o, 'periodiche');
}

// ------------------------------------------------------------ Automazioni

function spazi_area_flussi_miei(): array {
    $out = [];
    foreach (db()->query('SELECT f.*, (SELECT COUNT(*) FROM ' . tbl('newsletter_corsi') . ' c WHERE c.flusso_id = f.id) AS entrati FROM ' . tbl('newsletter_flussi') . ' f WHERE f.proprietario_id = ' . nl_prop() . ' ORDER BY f.nome')->fetchAll() as $f) $out[] = nl_flusso_riga($f) + ['entrati' => (int)$f['entrati']];
    return $out;
}

/** Le automazioni del sito condivise con gli spazi (e che si possono usare in uno spazio). */
function spazi_area_flussi_condivisi(): array {
    $out = [];
    foreach (db()->query('SELECT * FROM ' . tbl('newsletter_flussi') . ' WHERE proprietario_id = 0 AND condiviso = 1 ORDER BY nome')->fetchAll() as $f) {
        $f = nl_flusso_riga($f);
        if (spazi_flusso_condivisibile($f) === '') $out[] = $f;
    }
    return $out;
}

/** Un'automazione dello spazio si può accendere? '' se sì, altrimenti cosa manca. */
function spazi_area_flusso_manca(array $f): string {
    foreach ($f['grafo']['nodi'] ?? [] as $n) {
        if ($n['tipo'] !== 'email') continue;
        if (trim((string)($n['dati']['oggetto'] ?? '')) === '') return 'Scrivi l\'oggetto di ogni email.';
        if (!nd_ha_contenuto(nd_design((string)($n['dati']['design'] ?? '')))) return 'Ogni email ha bisogno di un testo: aprila con l\'editor.';
    }
    if (posta_mittente()[0] === '') return 'Il sito non ha ancora un indirizzo da cui mandare le email: chiedi a chi gestisce il sito.';
    return '';
}

function spazi_area_automazioni(array $s, bool $post): never {
    if ($post) {
        $az = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
        $fid = (int)($_POST['id'] ?? 0);
        if ($az === 'copia') {
            $r = spazi_flusso_copia($fid);
            if (is_int($r)) { spazi_area_flash('success', 'Automazione copiata fra le tue, in pausa: controlla le email e accendila.'); spazi_area_vai('automazioni/' . $r . '/'); }
            spazi_area_flash('error', $r);
        }
        spazi_area_vai('automazioni/');
    }
    $miei = spazi_area_flussi_miei();
    $cond = spazi_area_flussi_condivisi();
    $stati = ['attiva' => 'Accesa', 'in_pausa' => 'In pausa', 'inattiva' => 'Spenta', 'bozza' => 'Bozza'];
    $o = '<h1>Automazioni</h1><p class="sp-sotto">Email che partono da sole dopo un fatto: un tag, un anniversario, tanti giorni senza aprire. Si parte da un\'automazione del sito, copiata fra le tue.</p><section class="sp-riquadro"><h2>Le tue automazioni</h2>';
    if (!$miei) $o .= '<p>Non hai ancora automazioni.</p>';
    else {
        $o .= '<ul class="sp-elenco">';
        foreach ($miei as $f) $o .= '<li><a href="' . h(spazi_url('automazioni/' . (int)$f['id'] . '/')) . '"><b>' . h($f['nome']) . '</b></a> <span>' . h($stati[$f['stato']] ?? $f['stato']) . ', ' . $f['entrati'] . ' ' . ($f['entrati'] === 1 ? 'persona entrata' : 'persone entrate') . '</span></li>';
        $o .= '</ul>';
    }
    $o .= '</section><section class="sp-riquadro"><h2>Automazioni del sito da copiare</h2>';
    if (!$cond) $o .= '<p>Il sito non condivide automazioni, per ora.</p>';
    else {
        $o .= '<ul class="sp-elenco">';
        foreach ($cond as $f) $o .= '<li><b>' . h($f['nome']) . '</b> <span>' . h(nl_flusso_parte_da($f)) . '</span><form method="post">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="copia"><input type="hidden" name="id" value="' . (int)$f['id'] . '"><button type="submit" class="sp-btn sp-btn-2">Copia fra le mie</button></form></li>';
        $o .= '</ul>';
    }
    $o .= '</section>';
    spazi_area_html('Automazioni', $o, 'automazioni');
}

function spazi_area_automazione(array $s, int $fid, bool $post): never {
    $f = spazi_area_flusso_mio($fid);
    if (!$f) spazi_area_non_trovato('Questa automazione');
    $qui = 'automazioni/' . $fid . '/';
    if ($post) {
        $az = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
        switch ($az) {
            case 'accendi':
                $m = spazi_area_flusso_manca($f);
                if ($m !== '') { spazi_area_flash('error', 'Prima di accenderla: ' . $m); break; }
                db()->prepare('UPDATE ' . tbl('newsletter_flussi') . " SET stato = 'attiva', attivo = 1, aggiornato = NOW() WHERE id = ? AND proprietario_id = ?")->execute([$fid, nl_prop()]);
                spazi_area_flash('success', 'Automazione accesa.');
                break;
            case 'pausa':
                db()->prepare('UPDATE ' . tbl('newsletter_flussi') . " SET stato = 'in_pausa', attivo = 0, aggiornato = NOW() WHERE id = ? AND proprietario_id = ?")->execute([$fid, nl_prop()]);
                spazi_area_flash('success', 'Automazione in pausa: chi è dentro aspetta, nessuno entra.');
                break;
            case 'elimina':
                newsletter_flusso_elimina($fid);
                spazi_area_flash('success', 'Automazione eliminata.');
                spazi_area_vai('automazioni/');
            case 'oggetto':
                $nodo = (int)($_POST['nodo'] ?? 0);
                $ogg = newsletter_4byte_dentro(mb_substr(trim(str_replace(["\r", "\n"], ' ', is_string($_POST['oggetto'] ?? null) ? $_POST['oggetto'] : '')), 0, 200));
                $g = $f['grafo'];
                $ok = false;
                foreach ($g['nodi'] as &$n) if ($n['id'] === $nodo && $n['tipo'] === 'email') { $n['dati']['oggetto'] = $ogg; $ok = true; }
                unset($n);
                if ($ok) db()->prepare('UPDATE ' . tbl('newsletter_flussi') . ' SET passi = ?, aggiornato = NOW() WHERE id = ? AND proprietario_id = ?')->execute([json_encode($g, JSON_INVALID_UTF8_SUBSTITUTE), $fid, nl_prop()]);
                spazi_area_flash($ok ? 'success' : 'error', $ok ? 'Oggetto salvato.' : 'Questa email non c\'è nell\'automazione.');
                break;
            case 'aggiungi':
                $e = mb_strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
                $cid = $e !== '' ? newsletter_id_da_email($e) : 0;
                $c = $cid ? spazi_area_contatto_mio($cid) : null;
                if (!$c) { spazi_area_flash('error', 'Questa email non è fra i tuoi contatti.'); break; }
                if (!nl_prop_puo_ricevere($c)[0]) { spazi_area_flash('error', 'Questa persona non può ricevere le tue email: ' . nl_prop_puo_ricevere($c)[1] . '.'); break; }
                if ($f['stato'] !== 'attiva') { spazi_area_flash('error', 'Accendi prima l\'automazione.'); break; }
                newsletter_flusso_parti($f, $cid, 'mano') ? spazi_area_flash('success', 'Persona aggiunta: parte entro pochi minuti.') : spazi_area_flash('error', 'La persona è già dentro, o ci è già passata.');
                break;
        }
        spazi_area_vai($qui);
    }
    $stati = ['attiva' => 'Accesa', 'in_pausa' => 'In pausa', 'inattiva' => 'Spenta', 'bozza' => 'Bozza'];
    $o = '<p class="sp-briciole"><a href="' . h(spazi_url('automazioni/')) . '">Automazioni</a></p><h1>' . h($f['nome']) . '</h1>'
        . '<p class="sp-sotto">Stato: <b>' . h($stati[$f['stato']] ?? $f['stato']) . '</b>. ' . h(nl_flusso_parte_da($f)) . '.</p>'
        . '<div class="sp-riga"><form method="post">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="' . ($f['stato'] === 'attiva' ? 'pausa' : 'accendi') . '"><button type="submit" class="sp-btn">' . ($f['stato'] === 'attiva' ? 'Metti in pausa' : 'Accendi') . '</button></form>'
        . '<form method="post">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="elimina"><button type="submit" class="sp-btn sp-btn-2" data-conferma="Eliminare l\'automazione? Chi è dentro esce.">Elimina</button></form></div>';
    $o .= '<section class="sp-riquadro"><h2>I passi</h2><ol class="sp-passi">';
    foreach ($f['grafo']['nodi'] ?? [] as $n) {
        if ($n['tipo'] === 'innesco') continue;
        $d = $n['dati'] ?? [];
        if ($n['tipo'] === 'email') {
            $o .= '<li><b>Email</b><form method="post" class="sp-riga">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="oggetto"><input type="hidden" name="nodo" value="' . (int)$n['id'] . '">'
                . '<label for="sp-o-' . (int)$n['id'] . '">Oggetto</label><input id="sp-o-' . (int)$n['id'] . '" name="oggetto" maxlength="200" value="' . h(newsletter_4byte_fuori((string)($d['oggetto'] ?? ''))) . '"><button type="submit" class="sp-btn sp-btn-2">Salva l\'oggetto</button>'
                . '<a class="sp-btn sp-btn-2" href="' . h(spazi_url($qui . 'email/' . (int)$n['id'] . '/editor/')) . '">Apri l\'editor</a></form></li>';
        } elseif ($n['tipo'] === 'attesa') {
            $min = (int)($d['minuti'] ?? 0);
            $o .= '<li><b>Attesa</b>: ' . h($min % 1440 === 0 ? ($min / 1440) . ($min === 1440 ? ' giorno' : ' giorni') : ($min % 60 === 0 ? ($min / 60) . ($min === 60 ? ' ora' : ' ore') : $min . ' minuti')) . '</li>';
        } else {
            $o .= '<li><b>' . h(['bivio' => 'Bivio', 'percento' => 'Divisione a percentuale', 'evento' => 'Aspetta un fatto', 'tag_aggiungi' => 'Aggiunge un tag', 'tag_togli' => 'Toglie un tag', 'fine' => 'Fine'][$n['tipo']] ?? $n['tipo']) . '</b></li>';
        }
    }
    $o .= '</ol></section>';
    if (in_array('mano', array_column($f['inneschi'], 'tipo'), true)) {
        $o .= '<section class="sp-riquadro"><h2>Fai entrare una persona</h2><form method="post" class="sp-riga">' . spazi_area_campo_gettone() . '<input type="hidden" name="azione" value="aggiungi"><label for="sp-fe">Email</label><input id="sp-fe" name="email" type="email" required><button type="submit" class="sp-btn sp-btn-2">Fai entrare</button></form></section>';
    }
    spazi_area_html($f['nome'], $o, 'automazioni');
}

function spazi_area_flusso_editor(array $s, int $fid, int $nid, bool $post): never {
    $f = spazi_area_flusso_mio($fid);
    $nodo = $f ? newsletter_flusso_nodo($f['grafo'], $nid) : null;
    if (!$nodo || $nodo['tipo'] !== 'email') spazi_area_non_trovato('Questa email dell\'automazione');
    if ($post) nd_pagina_post([
        'csrf_ok' => true,
        'modificabile' => true,
        'salva' => function (array $d) use ($fid, $nid): string { return spazi_area_flusso_mio($fid) && nl_aut_design_salva($fid, $nid, nd_json($d)) ? '' : 'Questa email non c\'è più nell\'automazione.'; },
        'anteprima' => function (array $d) use ($f, $nodo): array {
            $c = nl_email_campagna($f, $nodo['dati']);
            $c['editor'] = 'blocchi'; $c['design'] = nd_json($d);
            return spazi_area_email_per($c, ['id' => 0, 'nome' => 'Giulia', 'email' => '']);
        },
    ]);
    spazi_area_editor([
        'nome' => newsletter_4byte_fuori((string)($nodo['dati']['oggetto'] ?? '')) ?: 'Email dell\'automazione', 'sottotitolo' => 'Automazione «' . h($f['nome']) . '»',
        'indietro' => spazi_url('automazioni/' . $fid . '/'), 'torna' => 'Torna all\'automazione',
        'modificabile' => true, 'partita' => false, 'come_modello' => false,
        'dati' => nd_pagina_dati(nd_senza_piede(nd_design((string)($nodo['dati']['design'] ?? '')) ?? nd_senza_piede(nd_design_vuoto())), false, true, spazi_area_gettone()),
    ]);
}

// ------------------------------------------------------------ Statistiche

function spazi_area_statistiche(array $s): never {
    $p = (int)$s['id'];
    $is = tbl('newsletter_iscritti'); $ca = tbl('newsletter_campagne'); $ev = tbl('newsletter_eventi');
    $camp = db()->query("SELECT c.*, (SELECT COUNT(DISTINCT e.iscritto_id) FROM $ev e WHERE e.campagna_id = c.id AND e.tipo = 'apertura') AS aperture, (SELECT COUNT(DISTINCT e.iscritto_id) FROM $ev e WHERE e.campagna_id = c.id AND e.tipo = 'clic') AS clic, (SELECT COUNT(DISTINCT e.iscritto_id) FROM $ev e WHERE e.campagna_id = c.id AND e.tipo = 'uscita') AS uscite FROM $ca c WHERE c.proprietario_id = $p AND c.stato IN ('inviata', 'in_invio', 'sospesa') ORDER BY c.invio_at DESC LIMIT 100")->fetchAll();
    $tot = (int)db()->query("SELECT COUNT(*) FROM $is WHERE proprietario_id = $p")->fetchColumn();
    $ric = (int)db()->query("SELECT COUNT(*) FROM $is i WHERE i.proprietario_id = $p AND " . nl_prop_sql_ricevibile('i'))->fetchColumn();
    $usciti = (int)db()->query("SELECT COUNT(*) FROM $is WHERE proprietario_id = $p AND stato = 'uscito'")->fetchColumn();
    $flussi = (int)db()->query('SELECT COUNT(*) FROM ' . tbl('newsletter_storia') . " s JOIN $is i ON i.id = s.contatto_id WHERE i.proprietario_id = $p AND s.tipo = 'flusso_email' AND s.creato > DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();
    $inv = array_sum(array_map(fn($c) => (int)$c['inviate'], $camp));
    $ap = array_sum(array_map(fn($c) => (int)$c['aperture'], $camp));
    $cl = array_sum(array_map(fn($c) => (int)$c['clic'], $camp));
    $pc = fn(int $a, int $b) => $b ? number_format($a * 100 / $b, 1, ',', '') . '%' : 'nessun dato';
    $o = '<h1>Statistiche</h1><div class="sp-numeri">'
        . '<div class="sp-numero"><b>' . $tot . '</b><span>contatti, ' . $ric . ' ricevono le tue email</span></div>'
        . '<div class="sp-numero"><b>' . $inv . '</b><span>email partite in tutto</span></div>'
        . '<div class="sp-numero"><b>' . $pc($ap, $inv) . '</b><span>aperte</span></div>'
        . '<div class="sp-numero"><b>' . $pc($cl, $inv) . '</b><span>con almeno un clic</span></div>'
        . '<div class="sp-numero"><b>' . $usciti . '</b><span>' . ($usciti === 1 ? 'persona uscita' : 'persone uscite') . ' dalle tue email</span></div>'
        . '<div class="sp-numero"><b>' . $flussi . '</b><span>email delle automazioni negli ultimi 30 giorni</span></div></div>'
        . '<p class="sp-aiuto">Le aperture sono una stima: alcuni programmi di posta non le dicono, altri le segnano da soli.</p>';
    if ($camp) {
        $o .= '<div class="sp-tabella-cornice"><table class="sp-tabella"><caption>Email partite</caption><thead><tr><th scope="col">Email</th><th scope="col">Quando</th><th scope="col">Partite</th><th scope="col">Aperte</th><th scope="col">Clic</th><th scope="col">Uscite</th></tr></thead><tbody>';
        foreach ($camp as $c) $o .= '<tr><td data-etichetta="Email"><a href="' . h(spazi_url('email/' . (int)$c['id'] . '/')) . '">' . h(newsletter_4byte_fuori((string)($c['nome'] ?: $c['oggetto']))) . '</a></td><td data-etichetta="Quando">' . h(spazi_area_data($c['invio_at'])) . '</td><td data-etichetta="Partite">' . (int)$c['inviate'] . '</td><td data-etichetta="Aperte">' . (int)$c['aperture'] . ' (' . $pc((int)$c['aperture'], (int)$c['inviate']) . ')</td><td data-etichetta="Clic">' . (int)$c['clic'] . '</td><td data-etichetta="Uscite">' . (int)$c['uscite'] . '</td></tr>';
        $o .= '</tbody></table></div>';
    } else $o .= '<p class="sp-vuoto">Nessuna email partita, per ora.</p>';
    spazi_area_html('Statistiche', $o, 'statistiche');
}
