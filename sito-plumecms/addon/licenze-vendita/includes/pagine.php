<?php
/**
 * Addon licenze-vendita (2.68.0): le pagine pubbliche sotto /licenze/ (evento sito_percorso), con il vestito del sito.
 *
 *   /licenze/acquista/                 il modulo d'acquisto (?dominio= precompila il dominio: ci arriva "Acquista o rinnova" del pannello;
 *                                      2.71.0: ?tipo=hubble&account=&console= per la licenza dell'account Hubble, dalla console)
 *   /licenze/prova/                    2.71.0: la richiesta di una licenza di prova (?dominio=&blocco= dai siti, ?tipo=hubble&account=&console=
 *                                      dalla console); la decide Danilo da Licenze vendute > Richieste di prova
 *   /licenze/paga/<ref>/               il riepilogo dell'ordine e il widget della carta di SumUp (CSP aperta solo qui, solo a SumUp)
 *   /licenze/ritorno/<ref>/            la conferma: l'esito si legge da SumUp sul server; pagato = la licenza da incollare
 *   /licenze/riprova/<ref>/            POST: un checkout nuovo dopo un pagamento non riuscito
 *   /licenze/carta/<codice>/<scad>/<firma>/     il link firmato dell'email: cambiare la carta (POST: ordine di tipo carta)
 *   /licenze/annulla/<codice>/<scad>/<firma>/   il link firmato dell'email: annullare il rinnovo (POST)
 *   /licenze/condizioni/               le condizioni di vendita (bozza)
 *   /licenze/licenza/                  il testo della licenza di plumeCMS (il file LICENSE del CMS)
 * Ogni POST: token _lt legato a un cookie del percorso /licenze/ e Origin del sito (lv_csrf_ok). Ogni pagina: noindex e no-store.
 * Il riferimento dell'ordine (32 esadecimali casuali) è il segreto che apre paga e ritorno: non contiene dati.
 */
require_once __DIR__ . '/ordini.php';
require_once __DIR__ . '/prove.php';

function lv_html(string $titolo, string $corpo, int $codice = 200, string $testa = ''): never {
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex');
    header('Referrer-Policy: same-origin');
    $meta = ['titolo' => $titolo . ' - plumeCMS', 'descrizione' => '', 'robots' => 'noindex', 'canonical' => '', 'og' => []];
    $GLOBALS['sito_senza_popup'] = true;
    $dir = dirname(__DIR__) . '/assets/';
    $u = cms_modulo_url('licenze-vendita') . '/assets/';
    $t = '<link rel="stylesheet" href="' . h($u . 'lv.css?v=' . (int)@filemtime($dir . 'lv.css')) . '">'
        . '<script src="' . h($u . 'lv.js?v=' . (int)@filemtime($dir . 'lv.js')) . '" defer></script>' . $testa;
    sito_html($codice, $meta, $corpo, $t);
}

function lv_riquadro(string $titolo, string $dentro, string $errore = ''): string {
    return '<div class="wrap lv-pagina"><article class="pagina-generica lv-art"><span class="occhiello">Licenze plumeCMS</span><h1>' . h($titolo) . '</h1>'
        . ($errore !== '' ? '<p class="modulo-errore lv-msg" role="alert">' . h($errore) . '</p>' : '') . $dentro . '</article></div>';
}

function lv_cookie_csrf(): string {
    return 'lv_csrf_' . substr(hash('sha256', DB_NAME . '|' . DB_PREFIX), 0, 10);
}

function lv_csrf(): string {
    if (!function_exists('moduli_segreto')) require_once cms_radice() . '/includes/moduli.php';
    $n = lv_cookie_csrf();
    $v = (string)($_COOKIE[$n] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $v)) {
        $v = bin2hex(random_bytes(16));
        if (!headers_sent() && PHP_SAPI !== 'cli') setcookie($n, $v, ['expires' => 0, 'path' => cms_sito_base() . '/licenze/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => sicurezza_https()]);
        $_COOKIE[$n] = $v;
    }
    return substr(hash_hmac('sha256', 'lv-csrf|' . $v, moduli_segreto()), 0, 40);
}

function lv_csrf_campo(): string {
    return '<input type="hidden" name="_lt" value="' . lv_csrf() . '">';
}

function lv_csrf_ok(): bool {
    if (!function_exists('moduli_segreto')) require_once cms_radice() . '/includes/moduli.php';
    $v = (string)($_COOKIE[lv_cookie_csrf()] ?? '');
    $t = $_POST['_lt'] ?? '';
    if (!preg_match('/^[a-f0-9]{32}$/', $v) || !is_string($t) || strlen($t) !== 40) return false;
    return hash_equals(substr(hash_hmac('sha256', 'lv-csrf|' . $v, moduli_segreto()), 0, 40), $t) && sicurezza_origine_ok();
}

function lv_pagina(string $percorso, array $q): void {
    if ($percorso === '/licenze' || $percorso === '/licenze/') sito_vai('/licenze/acquista/', 302);
    if (!str_ends_with($percorso, '/')) sito_vai($percorso . '/', 301);
    lv_schema();
    $post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    if ($post && !lv_csrf_ok()) lv_html('Richiesta scaduta', lv_riquadro('Richiesta scaduta', '<p>La pagina era aperta da troppo tempo, oppure il browser non accetta i cookie di questo sito. Torna indietro, ricarica la pagina e riprova.</p>'), 403);
    switch (true) {
        case $percorso === '/licenze/acquista/': lv_pagina_acquista($q, $post);
        case $percorso === '/licenze/prova/': lv_pagina_prova($q, $post);
        case $percorso === '/licenze/licenza/':
            $t = (string)@file_get_contents(cms_radice() . '/LICENSE');
            lv_html('Licenza di plumeCMS', lv_riquadro('La licenza di plumeCMS', '<pre class="lv-licenza">' . h($t) . '</pre>'));
        case $percorso === '/licenze/condizioni/': lv_html('Condizioni di vendita', lv_riquadro('Condizioni di vendita delle licenze', lv_testo_condizioni()));
        case (bool)preg_match('~^/licenze/paga/([a-f0-9]{32})/$~', $percorso, $m): lv_pagina_paga($m[1]);
        case (bool)preg_match('~^/licenze/ritorno/([a-f0-9]{32})/$~', $percorso, $m): lv_pagina_ritorno($m[1]);
        case (bool)preg_match('~^/licenze/riprova/([a-f0-9]{32})/$~', $percorso, $m): lv_pagina_riprova($m[1], $post);
        case (bool)preg_match('~^/licenze/(carta|annulla)/(PL-[A-F0-9]{10})/(\d{9,11})/([a-f0-9]{32})/$~', $percorso, $m): lv_pagina_link($m[1], $m[2], $m[3], $m[4], $post);
    }
    sito_non_trovato();
}

// ------------------------------------------------------------ Acquisto

function lv_pagina_acquista(array $q, bool $post): never {
    $l = lv_listino();
    $qs = fn(string $k) => is_string($q[$k] ?? null) ? $q[$k] : '';
    $hubble = ($post ? ($_POST['tipo'] ?? '') : $qs('tipo')) === 'hubble';
    $d = ['tipo' => $hubble ? 'hubble' : 'sito', 'dominio' => lv_dominio($qs('dominio')), 'account' => lv_account($qs('account')), 'console' => lv_console($qs('console') !== '' ? $qs('console') : lv_console_ammessa()),
        'pacchetti' => 1, 'blocchi' => [], 'extra' => 0, 'periodo' => 'mensile', 'ragione' => '', 'piva_cf' => '', 'indirizzo' => '', 'sdi_pec' => '', 'email' => ''];
    if ($hubble) { $b = $qs('blocco'); if (in_array($b, LV_BLOCCHI_HUBBLE, true)) $d['blocchi'] = [$b]; }
    elseif (in_array($qs('blocco'), LV_BLOCCHI, true)) $d['blocchi'] = [$qs('blocco')];
    $err = [];
    $generale = '';
    if ($post) {
        [$d, $err] = lv_modulo_controlla($_POST);
        $d += ['blocchi' => [], 'extra' => 0, 'account' => '', 'console' => lv_console_ammessa(), 'pacchetti' => 1];
        if (!$err) {
            try {
                $o = lv_ordine_crea($d);
                sito_vai('/licenze/paga/' . $o['ref'] . '/', 303);
            } catch (RuntimeException $e) {
                $generale = $e->getMessage();
            } catch (Throwable $e) {
                error_log('licenze-vendita, ordine: ' . $e->getMessage());
                $generale = 'Non riesco a preparare il pagamento adesso. Riprova fra qualche minuto.';
            }
        } else {
            $generale = 'Controlla i campi segnati qui sotto.';
        }
    }
    if (!$l['attivo']) lv_html('Licenze', lv_riquadro('Licenze', '<p>La vendita delle licenze è chiusa in questo momento. Riprova più tardi.</p>'));
    $e = fn(string $k) => isset($err[$k]) ? '<small class="lv-errore" id="lv-' . $k . '-err">' . h($err[$k]) . '</small>' : '';
    $inv = fn(string $k) => isset($err[$k]) ? ' aria-invalid="true" aria-describedby="lv-' . $k . '-err"' : '';
    $campo = function (string $k, string $et, string $tipo, string $auto, string $aiuto = '') use ($d, $e, $inv): string {
        return '<label for="lv-' . $k . '"><span>' . h($et) . '</span><input id="lv-' . $k . '" name="' . $k . '" type="' . $tipo . '" value="' . h((string)($d[$k] ?? '')) . '" autocomplete="' . $auto . '"' . $inv($k) . ' required>'
            . ($aiuto !== '' ? '<small class="lv-aiuto">' . h($aiuto) . '</small>' : '') . $e($k) . '</label>';
    };
    $blocchi = '';
    foreach (lv_blocchi_tipo($d['tipo']) as $b) {
        $prezzoB = $hubble ? lv_euro($l['prezzi_hubble'][$b]) . ($b === 'hubble_siti' ? ' al mese ogni ' . LV_PACCHETTO . ' siti' : ' al mese') : lv_euro($l['prezzi'][$b]) . ' al mese';
        $blocchi .= '<label class="lv-blocco"><input type="checkbox" name="blocchi[]" value="' . $b . '"' . (in_array($b, $d['blocchi'], true) ? ' checked' : '') . ' data-lv-blocco="' . $b . '">'
            . '<span><b>' . h(lv_nome_blocco($b)) . '</b> <span class="lv-prezzo-blocco">' . h($prezzoB) . '</span><small>' . h($hubble ? LV_DESCRIZIONI_HUBBLE[$b] : LV_DESCRIZIONI[$b]) . '</small></span></label>';
    }
    $listinoJs = ['prezzi' => $hubble ? $l['prezzi_hubble'] : $l['prezzi'], 'extra' => $l['extra'], 'mesi' => $l['mesi_annuale'], 'iva' => $l['iva'], 'prova' => $l['prova_giorni']];
    $corpo = '<p>' . ($hubble ? 'La licenza dell\'account Hubble sblocca i siti in più e il marchio della tua agenzia nella console.' : 'Una licenza sblocca i blocchi a pagamento di plumeCMS su un sito (un dominio).') . ' Il resto di plumeCMS resta gratis. I prezzi sono <b>IVA esclusa</b>; l\'annuale costa ' . (int)$l['mesi_annuale'] . ' mesi invece di 12.'
        . ($l['prova_giorni'] > 0 ? ' Il primo acquisto per un dominio comincia con <b>' . (int)$l['prova_giorni'] . ' giorni di prova gratuita</b>: la carta si addebita alla fine della prova.' : '') . '</p>'
        . '<form method="post" action="/licenze/acquista/" class="modulo lv-modulo" id="lv-modulo" novalidate data-lv-listino="' . h(json_encode($listinoJs)) . '">' . lv_csrf_campo()
        . '<input type="hidden" name="tipo" value="' . h($d['tipo']) . '">'
        . ($hubble
            ? '<h2>L\'account Hubble</h2><input type="hidden" name="console" value="' . h($d['console'] ?: lv_console_ammessa()) . '"><div class="modulo-campi">'
              . $campo('account', 'Email del tuo account Hubble', 'email', 'email', 'Quella con cui entri in ' . lv_console_ammessa() . '. La licenza vale per questo account.') . '</div>'
              . '<p class="lv-aiuto">Compri per un sito? <a href="/licenze/acquista/">Licenza per un sito</a>.</p>'
            : '<h2>Il sito</h2><div class="modulo-campi">' . $campo('dominio', 'Dominio del sito', 'text', 'url', 'Per esempio esempio.it: senza https:// e senza www. La licenza vale solo per questo dominio.') . '</div>'
              . '<p class="lv-aiuto">Sei un tecnico con la console Hubble? <a href="/licenze/acquista/?tipo=hubble">Licenza per l\'account Hubble</a> (siti in più, il marchio della tua agenzia).</p>')
        . '<h2>I blocchi</h2><fieldset class="lv-blocchi"' . (isset($err['blocchi']) ? ' aria-describedby="lv-blocchi-err"' : '') . '><legend class="sr-solo">I blocchi</legend>' . $blocchi . $e('blocchi') . '</fieldset>'
        . ($hubble
            ? '<div class="modulo-campi"><label for="lv-pacchetti"><span>Pacchetti di siti in più (' . LV_PACCHETTO . ' siti ciascuno)</span><input id="lv-pacchetti" name="pacchetti" type="number" min="1" max="40" step="1" value="' . (int)$d['pacchetti'] . '"><small class="lv-aiuto">Contano solo con Siti in più in Hubble: oltre i 3 siti gratis.</small></label></div>'
            : '<div class="modulo-campi"><label for="lv-extra" id="lv-extra-et"><span>Commerciali in più oltre i 5 di Squadra commerciale (' . h(lv_euro($l['extra'])) . ' al mese ciascuno)</span><input id="lv-extra" name="extra" type="number" min="0" max="100" step="1" value="' . (int)$d['extra'] . '"><small class="lv-aiuto">Contano solo con Squadra commerciale o Tutto insieme.</small></label></div>')
        . '<fieldset class="lv-periodo"><legend>Pagamento</legend>'
        . '<label class="spunta"><input type="radio" name="periodo" value="mensile"' . ($d['periodo'] !== 'annuale' ? ' checked' : '') . '> <span>Ogni mese</span></label>'
        . '<label class="spunta"><input type="radio" name="periodo" value="annuale"' . ($d['periodo'] === 'annuale' ? ' checked' : '') . '> <span>Ogni anno (' . (int)$l['mesi_annuale'] . ' mesi al prezzo di 12)</span></label></fieldset>'
        . '<div class="lv-totale" id="lv-totale" aria-live="polite"><noscript>Il totale lo vedi nella pagina dopo, prima di pagare.</noscript></div>'
        . '<h2>I dati per la fattura</h2><div class="modulo-campi">'
        . $campo('ragione', 'Ragione sociale, oppure nome e cognome', 'text', 'organization')
        . $campo('piva_cf', 'Partita IVA o codice fiscale', 'text', 'off')
        . $campo('indirizzo', 'Indirizzo completo (via, numero, CAP, città, provincia)', 'text', 'street-address')
        . $campo('sdi_pec', 'Codice destinatario oppure PEC', 'text', 'off', 'Il codice di 7 caratteri per la fattura elettronica, oppure l\'indirizzo PEC.')
        . $campo('email', 'Email', 'email', 'email', 'Lì arrivano la licenza, le ricevute e gli avvisi dei rinnovi.') . '</div>'
        . '<label class="spunta"><input type="checkbox" name="accetto_licenza" value="1"' . (!empty($_POST['accetto_licenza']) ? ' checked' : '') . (isset($err['accetto_licenza']) ? ' aria-invalid="true" aria-describedby="lv-accetto_licenza-err"' : '') . '> <span>Accetto la <a href="/licenze/licenza/" target="_blank" rel="noopener">licenza di plumeCMS</a></span></label>' . $e('accetto_licenza')
        . '<label class="spunta"><input type="checkbox" name="accetto_condizioni" value="1"' . (!empty($_POST['accetto_condizioni']) ? ' checked' : '') . (isset($err['accetto_condizioni']) ? ' aria-invalid="true" aria-describedby="lv-accetto_condizioni-err"' : '') . '> <span>Accetto le <a href="/licenze/condizioni/" target="_blank" rel="noopener">condizioni di vendita</a>, compreso il rinnovo automatico che posso annullare quando voglio</span></label>' . $e('accetto_condizioni')
        . '<p><button class="btn btn-viola" type="submit">Vai al pagamento</button></p>'
        . '<p class="lv-aiuto">Nella pagina dopo vedi il totale e inserisci la carta nel modulo sicuro di SumUp: questo sito non vede mai i numeri della carta. La carta resta salvata presso SumUp per i rinnovi.</p></form>';
    lv_html('Acquista una licenza', lv_riquadro($hubble ? 'Acquista o rinnova la licenza dell\'account Hubble' : 'Acquista o rinnova una licenza', $corpo, $generale), $post && $generale !== '' ? 422 : 200);
}

// ------------------------------------------------------------ 2.71.0: richiesta di una prova

function lv_pagina_prova(array $q, bool $post): never {
    $qs = fn(string $k) => is_string($q[$k] ?? null) ? $q[$k] : '';
    $hubble = ($post ? ($_POST['tipo'] ?? '') : $qs('tipo')) === 'hubble';
    $tipo = $hubble ? 'hubble' : 'sito';
    $d = ['tipo' => $tipo, 'dominio' => lv_dominio($qs('dominio')), 'account' => lv_account($qs('account')), 'console' => lv_console($qs('console') !== '' ? $qs('console') : lv_console_ammessa()),
        'email' => '', 'blocchi' => in_array($qs('blocco'), lv_blocchi_tipo($tipo), true) ? [$qs('blocco')] : [], 'perche' => ''];
    $err = [];
    $generale = '';
    if ($post) {
        [$x, $err, $generale] = lv_richiesta_crea($_POST);
        $d = array_merge($d, array_intersect_key($x, $d));
        if (!$err && $generale === '') {
            lv_html('Richiesta mandata', lv_riquadro('Richiesta mandata', '<p class="lv-esito lv-ok" role="status"><span aria-hidden="true">&#10003;</span> Grazie: la richiesta di prova è arrivata.</p>'
                . '<p>Ti rispondiamo per email a <b>' . h($x['email']) . '</b>. Se la prova viene approvata, la licenza di prova arriva da sola ' . ($hubble ? 'nella console Hubble' : 'al sito') . ' e la trovi anche nell\'email.</p>'));
        }
    }
    $e = fn(string $k) => isset($err[$k]) ? '<small class="lv-errore" id="lv-' . $k . '-err">' . h($err[$k]) . '</small>' : '';
    $inv = fn(string $k) => isset($err[$k]) ? ' aria-invalid="true" aria-describedby="lv-' . $k . '-err"' : '';
    $blocchi = '';
    foreach (lv_blocchi_tipo($tipo) as $b) {
        $blocchi .= '<label class="lv-blocco"><input type="checkbox" name="blocchi[]" value="' . $b . '"' . (in_array($b, $d['blocchi'], true) ? ' checked' : '') . '>'
            . '<span><b>' . h(lv_nome_blocco($b)) . '</b><small>' . h($hubble ? LV_DESCRIZIONI_HUBBLE[$b] : LV_DESCRIZIONI[$b]) . '</small></span></label>';
    }
    $chi = $hubble
        ? '<h2>L\'account Hubble</h2><input type="hidden" name="console" value="' . h($d['console'] ?: lv_console_ammessa()) . '"><div class="modulo-campi"><label for="lv-account"><span>Email del tuo account Hubble</span><input id="lv-account" name="account" type="email" autocomplete="email" required value="' . h((string)$d['account']) . '"' . $inv('account') . '><small class="lv-aiuto">Quella con cui entri in ' . h(lv_console_ammessa()) . '.</small>' . $e('account') . '</label></div>'
          . '<p class="lv-aiuto">Vuoi provare qualcosa su un sito? <a href="/licenze/prova/">Prova per un sito</a>.</p>'
        : '<h2>Il sito</h2><div class="modulo-campi"><label for="lv-dominio"><span>Dominio del sito</span><input id="lv-dominio" name="dominio" type="text" autocomplete="url" required value="' . h((string)$d['dominio']) . '"' . $inv('dominio') . '><small class="lv-aiuto">Per esempio esempio.it: senza https:// e senza www.</small>' . $e('dominio') . '</label></div>'
          . '<p class="lv-aiuto">Sei un tecnico con la console Hubble? <a href="/licenze/prova/?tipo=hubble">Prova per l\'account Hubble</a>.</p>';
    $corpo = '<p>Vuoi provare un blocco prima di comprarlo? Chiedi una licenza di prova: è gratis, dura qualche giorno e alla fine si ferma da sola, senza cancellare niente. Una prova per blocco.</p>'
        . '<form method="post" action="/licenze/prova/" class="modulo lv-modulo" id="lv-prova" novalidate>' . lv_csrf_campo()
        . '<input type="hidden" name="tipo" value="' . $tipo . '"><input type="hidden" name="_s" value="' . h(lv_richiesta_segno()) . '">'
        . '<div class="lv-esca" aria-hidden="true"><label>Lascia vuoto questo campo <input type="text" name="sito_web" tabindex="-1" autocomplete="off"></label></div>'
        . $chi
        . '<h2>Cosa vuoi provare</h2><fieldset class="lv-blocchi"' . (isset($err['blocchi']) ? ' aria-describedby="lv-blocchi-err"' : '') . '><legend class="sr-solo">Cosa vuoi provare</legend>' . $blocchi . $e('blocchi') . '</fieldset>'
        . '<div class="modulo-campi"><label for="lv-email"><span>La tua email</span><input id="lv-email" name="email" type="email" autocomplete="email" required value="' . h((string)$d['email']) . '"' . $inv('email') . '><small class="lv-aiuto">Lì arriva la risposta e, se approvata, la licenza di prova.</small>' . $e('email') . '</label>'
        . '<label for="lv-perche"><span>Perché vuoi provarlo</span><textarea id="lv-perche" name="perche" rows="4" maxlength="1000" required' . $inv('perche') . '>' . h((string)$d['perche']) . '</textarea><small class="lv-aiuto">In poche parole: cosa vuoi fare e per chi.</small>' . $e('perche') . '</label></div>'
        . '<label class="spunta"><input type="checkbox" name="consenso" value="1"' . (!empty($_POST['consenso']) ? ' checked' : '') . (isset($err['consenso']) ? ' aria-invalid="true" aria-describedby="lv-consenso-err"' : '') . '> <span>Acconsento al trattamento dei dati scritti qui sopra per rispondere alla richiesta di prova</span></label>' . $e('consenso')
        . '<p><button class="btn btn-viola" type="submit">Manda la richiesta</button></p></form>';
    lv_html('Chiedi una prova', lv_riquadro($hubble ? 'Chiedi una prova per l\'account Hubble' : 'Chiedi una licenza di prova', $corpo, $generale), $post && $generale !== '' ? 422 : 200);
}

/** Il riepilogo dell'ordine: righe, imponibile, IVA, totale. */
function lv_riepilogo(array $o): string {
    $d = json_decode((string)$o['dati'], true) ?: [];
    $r = '<table class="lv-tabella"><tbody>';
    $r .= ($d['tipo'] ?? 'sito') === 'hubble' ? '<tr><th scope="row">Account Hubble</th><td>' . h((string)($d['account'] ?? '')) . '</td></tr>' : '<tr><th scope="row">Dominio</th><td>' . h((string)($d['dominio'] ?? '')) . '</td></tr>';
    if ($o['tipo'] === 'acquisto') {
        foreach ((array)($d['prezzo_righe'] ?? []) as $x) $r .= '<tr><th scope="row">' . h((string)$x[0]) . '</th><td>' . h(lv_euro((int)$x[1])) . '</td></tr>';
        $r .= '<tr><th scope="row">Periodo</th><td>' . (($d['periodo'] ?? '') === 'annuale' ? 'un anno' : 'un mese') . ', poi si rinnova da solo</td></tr>';
        if (!empty($d['prova_giorni'])) $r .= '<tr><th scope="row">Prova gratuita</th><td>' . (int)$d['prova_giorni'] . ' giorni: oggi non paghi niente, la carta resta salvata per il primo rinnovo</td></tr>';
    } else {
        $r .= '<tr><th scope="row">Cosa fai</th><td>' . ((int)$o['totale_cent'] > 0 ? 'cambi la carta e paghi il rinnovo scaduto' : 'cambi la carta dei rinnovi (oggi non paghi niente)') . '</td></tr>';
    }
    $r .= '<tr><th scope="row">Imponibile</th><td>' . h(lv_euro((int)$o['imponibile_cent'])) . '</td></tr>';
    $r .= '<tr><th scope="row">IVA</th><td>' . h(lv_euro((int)$o['iva_cent'])) . '</td></tr>';
    $r .= '<tr class="lv-tot"><th scope="row">Totale oggi</th><td>' . h(lv_euro((int)$o['totale_cent'])) . '</td></tr>';
    return $r . '</tbody></table>';
}

function lv_pagina_paga(string $ref): never {
    $o = lv_ordine($ref);
    if (!$o) sito_non_trovato();
    if ($o['stato'] === 'pagato') sito_vai('/licenze/ritorno/' . $ref . '/', 303);
    foreach (lv_sumup_origini() as $dir => $fonti) foreach ($fonti as $f) sicurezza_csp_pagina($dir, $f);
    $ritorno = '/licenze/ritorno/' . $ref . '/';
    $corpo = lv_riepilogo($o)
        . ($o['stato'] === 'fallito' ? '<p class="modulo-errore" role="alert">Il pagamento di prima non è andato a buon fine: ' . h((string)$o['messaggio']) . '. Puoi riprovare con la stessa carta o con un\'altra.</p>'
            . '<form method="post" action="/licenze/riprova/' . $ref . '/">' . lv_csrf_campo() . '<button class="btn btn-viola" type="submit">Riprova il pagamento</button></form>'
            : '<h2>La carta</h2><p class="lv-aiuto">Il modulo qui sotto è di SumUp, con la verifica della banca (3D Secure). Questo sito non vede mai i numeri della carta.</p>'
            . '<div id="lv-carta" class="lv-carta" data-lv-checkout="' . h((string)$o['checkout_id']) . '" data-lv-ritorno="' . h(cms_sito_base() . $ritorno) . '" data-lv-sdk="' . h(lv_sumup_widget()) . '">'
            . '<p class="lv-aiuto" id="lv-carta-attesa">Sto caricando il modulo della carta...</p>'
            . '<noscript><p class="modulo-errore">Per pagare con la carta serve JavaScript acceso.</p></noscript></div>'
            . '<p class="lv-aiuto">Hai già pagato e la pagina non è andata avanti? <a href="' . h($ritorno) . '">Controlla il pagamento</a>.</p>');
    lv_html('Pagamento', lv_riquadro('Pagamento', $corpo));
}

function lv_pagina_ritorno(string $ref): never {
    $o = lv_ordine($ref);
    if (!$o) sito_non_trovato();
    $r = lv_ordine_conferma($ref);
    if ($r['ok']) {
        $l = $r['licenza'];
        $corpo = '<p class="lv-esito lv-ok" role="status"><span aria-hidden="true">&#10003;</span> Fatto: la licenza per <b>' . h(lv_nome($l)) . '</b> è attiva fino al ' . h(date('d/m/Y', strtotime((string)$l['scade']))) . '.</p>'
            . '<p>Te l\'abbiamo mandata anche per email. Arriva da sola al tuo sito entro un giorno; per averla subito:</p>'
            . '<ol><li>Apri il pannello del tuo sito, <b>Impostazioni &gt; Licenze</b>.</li><li>Premi <b>Controlla adesso</b>: la licenza arriva in pochi secondi.</li>'
            . '<li>Oppure copia il testo qui sotto, incollalo in <b>Incolla una licenza</b> e premi <b>Salva la licenza</b>.</li></ol>'
            . '<label for="lv-testo"><span>La tua licenza</span></label><textarea id="lv-testo" class="lv-testo" rows="5" readonly>' . h((string)$r['testo']) . '</textarea>'
            . '<p><button type="button" class="btn btn-filo" data-lv-copia="lv-testo">Copia la licenza</button> <span class="lv-aiuto" data-lv-copiato hidden role="status">Copiata.</span></p>';
        lv_html('Licenza attiva', lv_riquadro('Grazie, la licenza è attiva', $corpo));
    }
    if (!empty($r['attesa'])) {
        lv_html('Pagamento in corso', lv_riquadro('Pagamento in corso', '<p>SumUp non ha ancora concluso il pagamento. Se hai già inserito la carta aspetta qualche secondo e ricarica la pagina.</p>'
            . '<p><a class="btn btn-viola" href="/licenze/ritorno/' . $ref . '/">Ricarica</a> <a class="btn btn-filo" href="/licenze/paga/' . $ref . '/">Torna al pagamento</a></p>'));
    }
    lv_html('Pagamento non riuscito', lv_riquadro('Pagamento non riuscito', '<p>Non è stato addebitato niente. Puoi riprovare con la stessa carta o con un\'altra.</p>'
        . '<form method="post" action="/licenze/riprova/' . $ref . '/">' . lv_csrf_campo() . '<button class="btn btn-viola" type="submit">Riprova il pagamento</button></form>', $r['messaggio']));
}

function lv_pagina_riprova(string $ref, bool $post): never {
    $o = lv_ordine($ref);
    if (!$o) sito_non_trovato();
    if (!$post) sito_vai('/licenze/paga/' . $ref . '/', 303);
    try { lv_ordine_riprova($o); } catch (Throwable $e) {
        error_log('licenze-vendita, riprova: ' . $e->getMessage());
        lv_html('Pagamento', lv_riquadro('Pagamento', '<p><a class="btn btn-viola" href="/licenze/paga/' . $ref . '/">Torna al pagamento</a></p>', 'Non riesco a preparare un pagamento nuovo adesso. Riprova fra qualche minuto.'));
    }
    sito_vai('/licenze/paga/' . $ref . '/', 303);
}

// ------------------------------------------------------------ Link firmati dell'email

function lv_pagina_link(string $cosa, string $codice, string $scad, string $firma, bool $post): never {
    if (!lv_link_ok($cosa, $codice, $scad, $firma) || !($l = lv_licenza_codice($codice))) {
        lv_html('Link non valido', lv_riquadro('Link non valido o scaduto', '<p>Il link vale 30 giorni dall\'email. Ne trovi uno nuovo in ogni email dei rinnovi, oppure scrivi al sito ufficiale di plumeCMS.</p>'), 403);
    }
    $qui = '/licenze/' . $cosa . '/' . $codice . '/' . $scad . '/' . $firma . '/';
    $info = '<table class="lv-tabella"><tbody><tr><th scope="row">Dominio</th><td>' . h((string)$l['dominio']) . '</td></tr>'
        . '<tr><th scope="row">Blocchi</th><td>' . h(lv_blocchi_testo((string)$l['blocchi'], (int)$l['commerciali_extra'])) . '</td></tr>'
        . '<tr><th scope="row">Scade</th><td>' . h(date('d/m/Y', strtotime((string)$l['scade']))) . '</td></tr>'
        . '<tr><th scope="row">Rinnovo</th><td>' . ((int)$l['rinnovo'] === 1 ? 'automatico' : 'annullato') . '</td></tr>'
        . ((string)$l['carta'] !== '' ? '<tr><th scope="row">Carta</th><td>' . h((string)$l['carta']) . '</td></tr>' : '') . '</tbody></table>';
    if (in_array($l['stato'], ['sospesa', 'revocata'], true)) lv_html('Licenza ' . $l['stato'], lv_riquadro('Licenza ' . $l['stato'], $info . '<p>Per questa licenza scrivi al sito ufficiale di plumeCMS.</p>'));
    if ($cosa === 'carta') {
        if ($post) {
            try {
                $o = lv_ordine_crea([], 'carta', $l);
                sito_vai('/licenze/paga/' . $o['ref'] . '/', 303);
            } catch (RuntimeException $e) {
                lv_html('Cambia la carta', lv_riquadro('Cambia la carta', $info, $e->getMessage()));
            } catch (Throwable $e) {
                error_log('licenze-vendita, cambia carta: ' . $e->getMessage());
                lv_html('Cambia la carta', lv_riquadro('Cambia la carta', $info, 'Non riesco a preparare il cambio della carta adesso. Riprova fra qualche minuto.'));
            }
        }
        $dovuto = $l['scade'] < date('Y-m-d');
        lv_html('Cambia la carta', lv_riquadro('Cambia la carta dei rinnovi', $info
            . '<p>' . ($dovuto ? 'Il rinnovo è scaduto: con la carta nuova paghi subito il rinnovo (' . h(lv_euro(lv_prezzo_riga($l)['totale'])) . ' IVA compresa) e la licenza riparte.' : 'Oggi non paghi niente: la carta nuova serve per i prossimi rinnovi.') . '</p>'
            . '<form method="post" action="' . h($qui) . '">' . lv_csrf_campo() . '<button class="btn btn-viola" type="submit">Inserisci la carta nuova</button></form>'));
    }
    // annulla
    if ($post) {
        if ((int)$l['rinnovo'] === 1) {
            db()->prepare('UPDATE ' . tbl('lv_licenze') . ' SET rinnovo = 0 WHERE id = ?')->execute([(int)$l['id']]);
            lv_storia((int)$l['id'], 'Rinnovo annullato dal cliente (link dell\'email).');
            lv_email_evento(lv_licenza((int)$l['id']), 'annullamento', []);
        }
        lv_html('Rinnovo annullato', lv_riquadro('Rinnovo annullato', '<p class="lv-esito lv-ok" role="status"><span aria-hidden="true">&#10003;</span> Fatto: la licenza per <b>' . h((string)$l['dominio']) . '</b> resta valida fino al '
            . h(date('d/m/Y', strtotime((string)$l['scade']))) . ', poi non si rinnova. Non ti addebitiamo più niente.</p>'
            . '<p>Se cambi idea: <a href="/licenze/acquista/?dominio=' . h(rawurlencode((string)$l['dominio'])) . '">acquista di nuovo</a>.</p>'));
    }
    if ((int)$l['rinnovo'] !== 1) lv_html('Rinnovo annullato', lv_riquadro('Il rinnovo è già annullato', $info . '<p>La licenza resta valida fino alla scadenza. Per riattivarla: <a href="/licenze/acquista/?dominio=' . h(rawurlencode((string)$l['dominio'])) . '">acquista di nuovo</a>.</p>'));
    lv_html('Annulla il rinnovo', lv_riquadro('Annulla il rinnovo automatico', $info
        . '<p>La licenza resta valida fino al ' . h(date('d/m/Y', strtotime((string)$l['scade']))) . ', poi non si rinnova e i blocchi a pagamento si fermano (dopo 14 giorni di tolleranza). Niente si cancella dal tuo sito.</p>'
        . '<form method="post" action="' . h($qui) . '">' . lv_csrf_campo() . '<button class="btn btn-viola" type="submit">Annulla il rinnovo</button></form>'));
}

function lv_testo_condizioni(): string {
    return '<p class="modulo-errore"><b>Bozza da far rivedere a un legale.</b></p>'
        . '<h2>Cosa compri</h2><p>Una licenza d\'uso dei blocchi a pagamento di plumeCMS per un solo dominio, per un mese o per un anno. Il resto di plumeCMS resta gratuito. I prezzi sono IVA esclusa; il totale da pagare comprende l\'IVA.</p>'
        . '<h2>Rinnovo automatico</h2><p>La licenza si rinnova da sola alla scadenza, con la carta salvata presso SumUp. Cinque giorni prima ti mandiamo un\'email. Puoi annullare il rinnovo quando vuoi dal link delle email: la licenza resta valida fino alla scadenza.</p>'
        . '<h2>Pagamento non riuscito</h2><p>Se il rinnovo non passa riproviamo dopo 1, 3 e 7 giorni e ti scriviamo. I blocchi restano attivi per 14 giorni dopo la scadenza; poi si fermano. Niente si cancella dal sito: quello che c\'è continua a funzionare entro i limiti gratuiti.</p>'
        . '<h2>Fattura</h2><p>La fattura arriva con i dati che scrivi nel modulo d\'acquisto.</p>'
        . '<h2>Uso</h2><p>Togliere o aggirare il controllo delle licenze non è permesso dalla licenza di plumeCMS: una licenza usata così può essere sospesa o revocata.</p>'
        . '<h2>Recesso</h2><p>Da completare con il legale (servizio digitale, contratti con consumatori e con imprese).</p>';
}
