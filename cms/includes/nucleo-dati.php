<?php
/**
 * 3.0.0 (gruppo nucleo): i dati presi dal sito dentro i testi, i link e i pulsanti dell'editor.
 *
 * Il segnaposto si scrive {{dato:<chiave>}} (dati del sito) o {{campo:<chiave>}} (l'elemento corrente di una scheda disegnata,
 * includes/nucleo-schede.php). Lo inserisce il menu "Inserisci dato del sito" accanto ai campi di testo, testo lungo, testo ricco
 * e link dell'editor (admin/assets/editor/nucleo.js). Le chiavi: lettere minuscole, numeri, punto, trattino e trattino basso.
 *
 * Il segnaposto passa la validazione dell'editor come testo qualunque (non ha caratteri speciali); un link fatto solo di un
 * segnaposto, o tel:/mailto: seguito da un segnaposto, lo accetta editor_link_sicuro() (includes/editor-widget.php); un'immagine
 * fatta solo di {{campo:immagine}} la accetta editor_pulisci_valore() (includes/editor.php).
 *
 * Si sostituisce alla fine del disegno (editor_disegna), sull'HTML già fatto, quindi vale per tutti i widget, anche quelli che
 * verranno: dentro href e src il valore passa da editor_link_sicuro() (tel: con le sole cifre, mailto: solo un indirizzo valido),
 * nel testo e negli altri attributi da htmlspecialchars, nei blocchi JSON-LD come stringa JSON. Un dato del sito che contiene
 * HTML esce come testo. Nella tela si vede il valore vero; un dato vuoto si vede come "(telefono non impostato)", sul sito resta vuoto.
 *
 * Le pagine pronte: anno, data e orari di oggi cambiano a mezzanotte, quando le pagine pronte si rifanno comunque.
 */

/** Le chiavi dei dati del sito, con il nome per il menu. */
function nucleo_dati_voci(): array {
    return [
        'nome_sito' => 'Nome del sito', 'frase_sito' => 'Frase del sito (descrizione)', 'telefono' => 'Telefono', 'email' => 'Email',
        'indirizzo' => 'Indirizzo', 'citta' => 'Città', 'orari_oggi' => 'Orari di oggi', 'anno' => 'Anno corrente', 'data_oggi' => 'Data di oggi',
    ];
}

/** Le chiavi dei campi di una scheda (l'elemento corrente), con il nome per il menu. */
function nucleo_dati_campi(): array {
    return [
        'titolo' => 'Titolo', 'link' => 'Link all\'elemento', 'immagine' => 'Immagine in evidenza', 'riassunto' => 'Riassunto', 'data' => 'Data',
        'categoria' => 'Categoria', 'prezzo' => 'Prezzo (prodotti)', 'data_evento' => 'Data dell\'evento', 'luogo' => 'Luogo dell\'evento', 'posti' => 'Posti liberi (eventi)',
    ];
}

/** Il menu per l'editor: gruppi di voci [chiave intera, nome, valore di adesso]. */
function nucleo_dati_menu(): array {
    $g = [];
    $voci = [];
    foreach (nucleo_dati_voci() as $k => $n) $voci[] = ['t' => '{{dato:' . $k . '}}', 'n' => $n, 'v' => mb_substr(nucleo_dati_valore('dato', $k), 0, 60)];
    $g[] = ['gruppo' => 'Il sito', 'voci' => $voci];
    if (function_exists('sedi_tutte') || is_file(__DIR__ . '/sedi.php')) {
        try {
            require_once __DIR__ . '/sedi.php';
            foreach (sedi_tutte() as $id => $s) {
                $v = [];
                foreach (['nome' => 'Nome', 'telefono' => 'Telefono', 'email' => 'Email', 'indirizzo' => 'Indirizzo', 'citta' => 'Città', 'orari_oggi' => 'Orari di oggi'] as $k => $n)
                    $v[] = ['t' => '{{dato:sede.' . $id . '.' . $k . '}}', 'n' => $n, 'v' => mb_substr(nucleo_dati_valore('dato', 'sede.' . $id . '.' . $k), 0, 60)];
                $g[] = ['gruppo' => 'Sede: ' . $s['nome'] . ($s['principale'] ? ' (principale)' : ''), 'voci' => $v];
            }
        } catch (Throwable $e) {}
    }
    if (nucleo_dati_vetrina()) {
        try {
            $v = [];
            foreach (vt_prodotti(['limite' => 30]) as $p) {
                $v[] = ['t' => '{{dato:prodotto.' . (int)$p['id'] . '.nome}}', 'n' => 'Nome: ' . $p['nome'], 'v' => mb_substr((string)$p['nome'], 0, 60)];
                $v[] = ['t' => '{{dato:prodotto.' . (int)$p['id'] . '.prezzo}}', 'n' => 'Prezzo: ' . $p['nome'], 'v' => nucleo_dati_valore('dato', 'prodotto.' . (int)$p['id'] . '.prezzo')];
            }
            if ($v) $g[] = ['gruppo' => 'Prodotti della Vetrina', 'voci' => $v];
        } catch (Throwable $e) {}
    }
    $c = [];
    foreach (nucleo_dati_campi() as $k => $n) $c[] = ['t' => '{{campo:' . $k . '}}', 'n' => $n, 'v' => ''];
    $g[] = ['gruppo' => 'Campi della scheda (solo nei disegni delle schede)', 'voci' => $c, 'scheda' => true];
    return $g;
}

/** La Vetrina è accesa e caricata? */
function nucleo_dati_vetrina(): bool {
    if (function_exists('vt_prodotti')) return true;
    if (!function_exists('cms_addon_attivi') || !in_array('vetrina', cms_addon_attivi(), true)) return false;
    $f = dirname(__DIR__) . '/addon/vetrina/includes/vetrina.php';
    if (!is_file($f)) return false;
    try { require_once $f; } catch (Throwable $e) { return false; }
    return function_exists('vt_prodotti');
}

/** Il valore di un dato ('dato' o 'campo'), come testo semplice. '' se non c'è. */
function nucleo_dati_valore(string $fonte, string $chiave): string {
    if ($fonte === 'campo') {
        $c = $GLOBALS['nucleo_campo'] ?? null;
        return is_array($c) && isset($c[$chiave]) && is_scalar($c[$chiave]) ? (string)$c[$chiave] : '';
    }
    static $cache = [];
    if (array_key_exists($chiave, $cache)) return $cache[$chiave];
    $v = '';
    try {
        $sede = null;
        $campo = $chiave;
        if (preg_match('/^sede\.([a-z0-9][a-z0-9-]{0,59})\.([a-z_]+)$/', $chiave, $m)) {
            require_once __DIR__ . '/sedi.php';
            $sede = sedi_leggi($m[1]);
            if (!$sede) return $cache[$chiave] = '';
            $campo = $m[2];
        } elseif (preg_match('/^prodotto\.(\d{1,9})\.(nome|prezzo)$/', $chiave, $m)) {
            if (!nucleo_dati_vetrina()) return $cache[$chiave] = '';
            $p = vt_prodotto((int)$m[1]);
            if (!$p) return $cache[$chiave] = '';
            return $cache[$chiave] = $m[2] === 'nome' ? (string)$p['nome'] : nucleo_dati_euro(vt_prezzo($p));
        } elseif (in_array($chiave, ['telefono', 'email', 'indirizzo', 'citta', 'orari_oggi'], true) && is_file(__DIR__ . '/sedi.php')) {
            require_once __DIR__ . '/sedi.php';
            $sede = sedi_principale();
        }
        $org = [];
        if (in_array($campo, ['telefono', 'email', 'indirizzo'], true) && function_exists('seo_cfg')) { try { $org = (array)(seo_cfg()['org'] ?? []); } catch (Throwable $e) {} }
        switch ($campo) {
            case 'nome_sito': $v = (string)cms_impostazione('sito_nome', defined('CMS_NOME') ? CMS_NOME : ''); break;
            case 'frase_sito': $v = (string)cms_impostazione('sito_descrizione', ''); if ($v === '') $v = (string)cms_impostazione('sito_sottotitolo', ''); break;
            case 'anno': $v = date('Y'); break;
            case 'data_oggi': $v = function_exists('sito_data_estesa') ? (string)sito_data_estesa(date('Y-m-d')) : date('d/m/Y'); break;
            case 'nome': $v = $sede ? (string)$sede['nome'] : ''; break;
            case 'telefono': $v = $sede && $sede['telefono'] !== '' ? (string)$sede['telefono'] : (string)($org['telefono'] ?? ''); break;
            case 'email': $v = $sede && $sede['email'] !== '' ? (string)$sede['email'] : (string)($org['email'] ?? ''); break;
            case 'indirizzo': $v = $sede ? sedi_indirizzo_testo($sede) : ''; if ($v === '') $v = (string)($org['indirizzo'] ?? ''); break;
            case 'citta': $v = $sede ? (string)$sede['citta'] : ''; break;
            case 'orari_oggi': $v = $sede && function_exists('sedi_ha_orari') && sedi_ha_orari($sede) ? (string)sedi_orari_oggi($sede) : ''; break;
        }
    } catch (Throwable $e) { $v = ''; }
    return $cache[$chiave] = trim((string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v));
}

function nucleo_dati_euro(int $cent): string {
    return function_exists('vt_euro') ? (string)vt_euro($cent) : number_format($cent / 100, 2, ',', '.') . ' €';
}

/** Il nome di un dato per la tela quando è vuoto: "(telefono non impostato)". */
function nucleo_dati_vuoto(string $fonte, string $chiave): string {
    $nomi = $fonte === 'campo' ? nucleo_dati_campi() : nucleo_dati_voci();
    $k = preg_replace('/^(sede\.[a-z0-9-]+|prodotto\.\d+)\./', '', $chiave);
    $n = $nomi[$k] ?? ($k === 'nome' ? 'nome' : $chiave);
    // Nel disegno di una scheda il campo si riempie con la voce dell'elenco: nella tela dice che cosa ci andrà.
    if ($fonte === 'campo') return '(qui: ' . mb_strtolower($n) . ')';
    return '(' . mb_strtolower($n) . ' non impostato)';
}

/**
 * Sostituisce i segnaposti nell'HTML del disegno. Prima i blocchi JSON-LD (come stringhe JSON), poi href e src (come link
 * sicuri), poi tutto il resto (come testo).
 */
function nucleo_dati_sostituisci(string $html, bool $anteprima = false): string {
    $re = '\{\{(dato|campo):([a-z0-9_.-]{1,80})\}\}';
    // JSON-LD
    $html = preg_replace_callback('~(<script\b[^>]*application/ld\+json[^>]*>)(.*?)(</script>)~is', function ($m) use ($re) {
        $dentro = preg_replace_callback('~' . $re . '~', function ($x) {
            $j = json_encode(nucleo_dati_valore($x[1], $x[2]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
            return substr((string)$j, 1, -1);
        }, $m[2]);
        return $m[1] . $dentro . $m[3];
    }, $html) ?? $html;
    // href e src
    $html = preg_replace_callback('~\b(href|src)="(tel:|mailto:)?' . $re . '"~i', function ($m) use ($anteprima) {
        $val = nucleo_dati_valore($m[3], $m[4]);
        $attr = strtolower($m[1]);
        $pre = strtolower($m[2]);
        if ($pre === 'tel:') { $t = preg_replace('/[^\d+]/', '', $val); return $attr . '="' . ($t !== '' ? 'tel:' . h($t) : '#') . '"'; }
        if ($pre === 'mailto:') return $attr . '="' . (filter_var($val, FILTER_VALIDATE_EMAIL) ? 'mailto:' . h($val) : '#') . '"';
        if ($attr === 'src') return 'src="' . (preg_match('~^(https?://|/)[^"\'<>\s]*$~', $val) ? h($val) : '') . '"';
        // Un indirizzo email o un telefono messi in un link senza tel:/mailto: diventano il link giusto.
        if (filter_var($val, FILTER_VALIDATE_EMAIL)) return 'href="mailto:' . h($val) . '"';
        if ($val !== '' && preg_match('/^\+?[\d\s().\/-]{6,}$/', $val)) return 'href="tel:' . h(preg_replace('/[^\d+]/', '', $val)) . '"';
        $u = function_exists('editor_link_sicuro') ? editor_link_sicuro($val) : '';
        if (str_starts_with($u, '{{')) $u = '';
        return 'href="' . ($u !== '' ? h($u) : '#') . '"';
    }, $html) ?? $html;
    // Il resto: testo
    $html = preg_replace_callback('~' . $re . '~', function ($m) use ($anteprima) {
        $v = nucleo_dati_valore($m[1], $m[2]);
        if ($v === '' && $anteprima) return h(nucleo_dati_vuoto($m[1], $m[2]));
        return h($v);
    }, $html) ?? $html;
    // Un segnaposto scritto male (maiuscole, barre, spazi) sul sito non si vede; nella tela resta, così chi scrive lo corregge.
    if (!$anteprima && str_contains($html, '{{')) $html = preg_replace('~\{\{(dato|campo):[^{}<>"\r\n]{0,120}\}\}~', '', $html) ?? $html;
    return $html;
}
