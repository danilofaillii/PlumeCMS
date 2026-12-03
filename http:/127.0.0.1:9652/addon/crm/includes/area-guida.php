<?php
/**
 * Addon CRM (2.56.0): la Guida dell'area dei commerciali, /crm/guida/ (l'indice delle schede, con la ricerca) e
 * /crm/guida/<scheda>/ (una scheda: pochi passi, ognuno con la sua schermata vera e il punto da toccare segnato con il numero).
 * Solo per chi è entrato nell'area (lo smistamento di area.php chiama queste pagine dopo crm_area_richiedi()); con l'area spenta
 * l'indirizzo non risponde. I testi stanno in guida-dati.php, i punti delle schermate in guida-punti.json (li scrive
 * tools/guida-crm-schermate.js), le schermate in assets/guida/. Nessuna query: la guida non legge dati dei clienti.
 * Il "?" della testata (crm_area_guida_qui()) porta alla scheda della pagina in cui si è. Manuale tecnico, capitolo 61.25.
 */

/** I testi della guida (guida-dati.php), letti una volta. */
function crm_guida_dati(): array {
    static $d = null;
    if ($d === null) $d = (array)require __DIR__ . '/guida-dati.php';
    return $d;
}

/** I punti delle schermate: [foto => ['w' => larghezza, 'h' => altezza, 'punti' => [nome => [x, y, l, a] in percentuale]]]. */
function crm_guida_punti(): array {
    static $p = null;
    if ($p === null) {
        $j = json_decode((string)@file_get_contents(__DIR__ . '/guida-punti.json'), true);
        $p = is_array($j) && is_array($j['foto'] ?? null) ? $j['foto'] : [];
    }
    return $p;
}

/** Una scheda (o null): solo nomi fatti di lettere minuscole, cifre e trattini, e solo se c'è. */
function crm_guida_scheda_dati($nome): ?array {
    if (!is_string($nome) || !preg_match('~^[a-z0-9-]{1,40}$~', $nome)) return null;
    return crm_guida_dati()['schede'][$nome] ?? null;
}

/** Un testo della guida in HTML: tutto passa da h(), poi *parola* diventa grassetto e {indirizzo} l'indirizzo dell'area. */
function crm_guida_testo(string $t): string {
    $s = h($t);
    $s = str_replace('{indirizzo}', '<span class="cg-indirizzo">' . h(crm_area_indirizzo()) . '</span>', $s);
    return (string)preg_replace('/\*([^*<>]{1,120})\*/u', '<b>$1</b>', $s);
}

/** Lo stesso testo senza segni (per gli alt delle immagini e per la ricerca). */
function crm_guida_piano(string $t): string {
    return trim(str_replace(['*', '{indirizzo}'], ['', crm_area_indirizzo()], $t));
}

/** Per la ricerca: minuscole, senza accenti, solo lettere e cifre separate da uno spazio. */
function crm_guida_normalizza(string $t): string {
    $t = mb_strtolower($t, 'UTF-8');
    $t = strtr($t, ['à' => 'a', 'á' => 'a', 'è' => 'e', 'é' => 'e', 'ì' => 'i', 'í' => 'i', 'ò' => 'o', 'ó' => 'o', 'ù' => 'u', 'ú' => 'u', '’' => ' ', '\'' => ' ']);
    return trim((string)preg_replace('/[^a-z0-9]+/', ' ', $t));
}

/** Tutto il testo di una scheda in cui si cerca. */
function crm_guida_cercabile(array $s): string {
    $g = crm_guida_dati()['gruppi'][$s['gruppo']][0] ?? '';
    $t = [$s['titolo'], $s['breve'], $s['parole'] ?? '', $g, implode(' ', $s['dove'] ?? [])];
    foreach ($s['passi'] as $p) $t[] = $p['testo'];
    return crm_guida_normalizza(crm_guida_piano(implode(' ', $t)));
}

/** Una scheda va bene per la ricerca se contiene tutte le parole cercate (anche come inizio di una parola). */
function crm_guida_trova(array $s, string $cerca): bool {
    $parole = array_filter(explode(' ', crm_guida_normalizza($cerca)), fn($x) => $x !== '');
    if (!$parole) return true;
    $testo = ' ' . crm_guida_cercabile($s);
    foreach ($parole as $p) if (!str_contains($testo, ' ' . $p) && !str_contains($testo, $p)) return false;
    return true;
}

/** L'icona di una scheda (disegno a linee, nascosto ai lettori di schermo). */
function crm_guida_icona(string $k, string $classe = 'cg-icona'): string {
    $d = crm_guida_dati()['icone'][$k] ?? crm_guida_dati()['icone']['spunta'];
    return '<svg class="' . h($classe) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . h($d) . '"/></svg>';
}

/** La scheda della pagina in cui si è (per il "?" della testata), oppure '' (l'indice). */
function crm_guida_per_percorso(string $percorso, string $query = ''): string {
    $chiave = $percorso . ($query !== '' ? '?' . $query : '');
    foreach (crm_guida_dati()['pagine'] as [$re, $nome]) if (preg_match($re, $chiave) && isset(crm_guida_dati()['schede'][$nome])) return $nome;
    return '';
}

/** Il pulsante "?" della testata: porta alla scheda della pagina (sulla guida, all'indice). */
function crm_area_guida_qui(string $qui): string {
    $percorso = (string)($GLOBALS['crm_area_percorso'] ?? '');
    $nome = $qui === 'guida' ? '' : crm_guida_per_percorso($percorso, (string)($_SERVER['QUERY_STRING'] ?? ''));
    $url = crm_area_url('guida/' . ($nome !== '' ? $nome . '/' : ''));
    $titolo = $nome !== '' ? crm_guida_dati()['schede'][$nome]['titolo'] : 'tutte le schede';
    return '<a class="ca-guida-btn" href="' . h($url) . '" title="Guida: ' . h($titolo) . '" aria-label="Guida: come si fa (' . h($titolo) . ')"' . ($qui === 'guida' ? ' aria-current="page"' : '') . ' data-guida="' . h($nome) . '"><span aria-hidden="true">?</span></a>';
}

// ------------------------------------------------------------ L'indice

function crm_guida_indice(array $u, array $q): never {
    $d = crm_guida_dati();
    $cerca = is_string($q['cerca'] ?? null) ? mb_substr(trim($q['cerca']), 0, 80) : '';
    $tutte = count($d['schede']);
    $trovate = 0;
    $gruppi = '';
    foreach ($d['gruppi'] as $g => [$nomeG, $descG]) {
        $tessere = '';
        foreach ($d['schede'] as $k => $s) {
            if ($s['gruppo'] !== $g || !crm_guida_trova($s, $cerca)) continue;
            $trovate++;
            $tessere .= '<li data-cg-testo="' . h(crm_guida_cercabile($s)) . '"><a class="cg-tessera" href="' . h(crm_area_url('guida/' . $k . '/')) . '">' . crm_guida_icona($s['icona'], 'cg-tessera-icona')
                . '<span class="cg-tessera-testo"><b class="cg-tessera-titolo">' . h($s['titolo']) . '</b><span class="cg-tessera-breve">' . h($s['breve']) . '</span></span></a></li>';
        }
        if ($tessere === '') continue;
        $gruppi .= '<section class="cg-gruppo" aria-labelledby="cg-g-' . h($g) . '" data-cg-gruppo><h2 class="cg-gruppo-titolo" id="cg-g-' . h($g) . '">' . h($nomeG) . ' <span class="cg-gruppo-desc">' . h($descG) . '</span></h2><ul class="cg-tessere">' . $tessere . '</ul></section>';
    }
    $vuoto = 'Nessuna scheda per «<span data-cg-parola>' . h($cerca) . '</span>». Prova con una parola più corta, per esempio <b>chiama</b>, <b>preventivo</b> o <b>password</b>. <a href="' . h(crm_area_url('guida/')) . '">Tutte le schede</a>.';
    $c = '<div class="cg-testa"><p class="ca-occhiello">La guida</p><h1 class="ca-titolo ca-titolo-grande">Come si <em>fa</em></h1>'
        . '<p class="ca-intro">Una scheda per ogni cosa da fare: pochi passi, la schermata vera e il punto da toccare. In ogni pagina del CRM il pulsante <b>?</b> in alto apre la scheda di quella pagina.</p></div>'
        . '<form method="get" action="' . h(crm_area_url('guida/')) . '" class="ca-cerca cg-cerca" role="search"><label for="cg-cerca" class="sr-solo">Cerca nella guida</label>'
        . '<input type="search" id="cg-cerca" name="cerca" value="' . h($cerca) . '" placeholder="per esempio: preventivo" maxlength="80" autocomplete="off" data-cg-cerca aria-describedby="cg-conta"><button type="submit" class="ca-btn">Cerca</button></form>'
        . '<p class="cg-conta" id="cg-conta" role="status" aria-live="polite" data-cg-tutte="' . $tutte . '">' . ($cerca !== '' ? $trovate . ' schede su ' . $tutte . ' per «' . h($cerca) . '»' : $tutte . ' schede') . '</p>'
        . '<p class="ca-vuoto" id="cg-nessuna" data-cg-nessuna' . ($trovate ? ' hidden' : '') . '>' . $vuoto . '</p>'
        . $gruppi;
    crm_area_html('Guida', $c, 200, 'guida', $u);
}

// ------------------------------------------------------------ Una scheda

function crm_guida_scheda(array $u, string $nome): never {
    $s = crm_guida_scheda_dati($nome);
    if (!$s) crm_area_non_trovato($u, 'Questa scheda della guida');
    $d = crm_guida_dati();
    $gruppo = $d['gruppi'][$s['gruppo']][0] ?? '';
    $dove = [];
    foreach ($s['dove'] as $x) $dove[] = '<span class="cg-dove-voce">' . crm_guida_testo($x) . '</span>';
    $passi = '';
    foreach (array_values($s['passi']) as $i => $p) {
        $n = $i + 1;
        $passi .= '<li class="cg-passo"><span class="cg-passo-n" aria-hidden="true">' . $n . '</span><div class="cg-passo-corpo"><p class="cg-passo-testo"><span class="sr-solo">Passo ' . $n . ': </span>' . crm_guida_testo($p['testo']) . '</p>'
            . crm_guida_figura($p, $n) . '</div></li>';
    }
    $problemi = '';
    foreach ($s['problemi'] as [$causa, $rimedio]) $problemi .= '<li><b class="cg-causa">' . crm_guida_testo($causa) . '</b> <span class="cg-rimedio">' . crm_guida_testo($rimedio) . '</span></li>';
    $coll = '';
    foreach ($s['collegate'] as $k) if ($x = crm_guida_scheda_dati($k)) $coll .= '<li><a class="cg-tessera cg-tessera-piccola" href="' . h(crm_area_url('guida/' . $k . '/')) . '">' . crm_guida_icona($x['icona'], 'cg-tessera-icona') . '<span class="cg-tessera-testo"><b class="cg-tessera-titolo">' . h($x['titolo']) . '</b></span></a></li>';
    $sito = (string)cms_impostazione('sito_nome', CMS_NOME);
    $c = '<p class="ca-briciole cg-non-stampa"><a href="' . h(crm_area_url('guida/')) . '">&larr; Tutte le schede</a></p>'
        . '<article class="cg-scheda" aria-labelledby="cg-titolo" data-cg-scheda="' . h($nome) . '">'
        . '<header class="cg-scheda-testa">' . crm_guida_icona($s['icona'], 'cg-icona-grande') . '<div class="cg-scheda-nomi"><p class="ca-occhiello">' . h($gruppo) . '</p><h1 class="ca-titolo cg-titolo" id="cg-titolo">' . h($s['titolo']) . '</h1></div></header>'
        . '<p class="cg-dove"><span class="cg-dove-et">Dove:</span> ' . implode('<span class="cg-dove-sep" aria-hidden="true"> &rsaquo; </span><span class="sr-solo">, </span>', $dove) . '</p>'
        . '<ol class="cg-passi">' . $passi . '</ol>'
        . '<div class="cg-esiti"><section class="cg-dopo" aria-labelledby="cg-dopo-t"><h2 id="cg-dopo-t"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12l5 5L20 7"/></svg> Cosa vedi dopo</h2><p>' . crm_guida_testo($s['dopo']) . '</p></section>'
        . '<section class="cg-problemi" aria-labelledby="cg-prob-t"><h2 id="cg-prob-t"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3l10 18H2z M12 10v5 M12 18h.01"/></svg> Se non funziona</h2><ul>' . $problemi . '</ul></section></div>'
        . ($coll !== '' ? '<nav class="cg-collegate cg-non-stampa" aria-labelledby="cg-coll-t"><h2 id="cg-coll-t">Schede collegate</h2><ul class="cg-tessere cg-tessere-piccole">' . $coll . '</ul></nav>' : '')
        . '<p class="cg-azioni cg-non-stampa"><button type="button" class="ca-btn ca-btn-secondario" data-cg-stampa hidden>Stampa la scheda</button> <a class="ca-btn ca-btn-secondario" href="' . h(crm_area_url('guida/')) . '">Tutte le schede</a></p>'
        . '<p class="cg-piede">' . h('Guida del CRM di ' . $sito) . '</p>'
        . '</article>';
    crm_area_html($s['titolo'] . ' - Guida', $c, 200, 'guida', $u);
}

/**
 * La figura di un passo: la schermata con il punto da toccare segnato da un riquadro e dal numero del passo (sovrapposti, con
 * le coordinate in percentuale scritte dallo script delle schermate), oppure un disegno per le parti del telefono. Senza
 * schermata né disegno, niente figura.
 */
function crm_guida_figura(array $p, int $n): string {
    if (!empty($p['disegno'])) return '<figure class="cg-foto cg-disegno">' . crm_guida_disegno((string)$p['disegno'], $n) . '</figure>';
    $foto = (string)($p['foto'] ?? '');
    $info = crm_guida_punti()[$foto] ?? null;
    if ($foto === '' || !$info || !preg_match('~^[a-z0-9-]{1,40}$~', $foto) || !is_file(dirname(__DIR__) . '/assets/guida/' . $foto . '.jpg')) return '';
    $alt = 'Schermata del CRM: ' . crm_guida_piano($p['testo']);
    $h = '<figure class="cg-foto"><span class="cg-foto-cornice"><img src="' . h(crm_area_asset('guida/' . $foto . '.jpg')) . '" alt="' . h($alt) . '" width="' . (int)$info['w'] . '" height="' . (int)$info['h'] . '" loading="lazy" decoding="async">';
    $pt = $info['punti'][(string)($p['punto'] ?? '')] ?? null;
    if (is_array($pt) && count($pt) === 4) {
        [$x, $y, $l, $a] = array_map(fn($v) => max(0.0, min(100.0, (float)$v)), $pt);
        $l = min($l, 100 - $x); $a = min($a, 100 - $y);
        // Il numero accanto al riquadro, fuori, dove c'è posto (a sinistra, poi a destra), così non copre quello che indica.
        $cl = 'cg-punto ' . ($x >= 13 ? 'cg-n-sinistra' : (100 - $x - $l >= 13 ? 'cg-n-destra' : ($y >= 10 ? 'cg-n-sopra' : 'cg-n-dentro')));
        $h .= '<span class="' . $cl . '" style="left:' . round($x, 2) . '%;top:' . round($y, 2) . '%;width:' . round($l, 2) . '%;height:' . round($a, 2) . '%" aria-hidden="true" data-cg-punto="' . $n . '"><span class="cg-punto-n">' . $n . '</span></span>';
    }
    return $h . '</span></figure>';
}

/**
 * I disegni dei passi che una schermata del sito non può mostrare (i pulsanti del browser del telefono): semplici, a linee, con
 * le scritte vere del telefono. Colori dalle variabili dell'aspetto (currentColor e le classi del foglio).
 */
function crm_guida_disegno(string $k, int $n): string {
    $tel = fn(string $dentro, string $titolo) => '<svg class="cg-svg" viewBox="0 0 320 200" role="img" aria-label="' . h($titolo) . '" focusable="false">'
        . '<rect class="cg-svg-fondo" x="1" y="1" width="318" height="198" rx="18"/>' . $dentro . '</svg>';
    switch ($k) {
        case 'condividi':
            return $tel('<rect class="cg-svg-barra" x="1" y="146" width="318" height="53" rx="0"/><g class="cg-svg-linea"><path d="M60 162v20 M110 162l-6 6 M110 162l6 6"/></g>'
                . '<g class="cg-svg-evid"><rect x="140" y="152" width="40" height="40" rx="10"/></g><g class="cg-svg-linea"><path d="M152 168h-4v18h24v-18h-4 M160 158v18 M154 164l6-6 6 6"/><path d="M220 166h18v16h-18z M262 166h6v16h-6z"/></g>'
                . '<text class="cg-svg-testo" x="160" y="60" text-anchor="middle">Safari</text><text class="cg-svg-piccolo" x="160" y="92" text-anchor="middle">Il pulsante Condividi, in basso al centro</text>'
                . '<circle class="cg-svg-n" cx="196" cy="146" r="13"/><text class="cg-svg-n-t" x="196" y="151" text-anchor="middle">' . $n . '</text>', 'Disegno: il pulsante Condividi di Safari, il quadrato con la freccia verso l\'alto, in basso al centro');
        case 'aggiungi-home':
            return $tel('<g class="cg-svg-linea"><rect x="30" y="30" width="260" height="34" rx="8"/><rect x="30" y="118" width="260" height="34" rx="8"/></g><text class="cg-svg-piccolo" x="46" y="52">Copia</text><text class="cg-svg-piccolo" x="46" y="140">Aggiungi ai preferiti</text>'
                . '<g class="cg-svg-evid"><rect x="30" y="74" width="260" height="34" rx="8"/></g><text class="cg-svg-forte" x="44" y="96">Aggiungi alla schermata Home</text><g class="cg-svg-linea"><path d="M278 84v14 M271 91h14"/></g>'
                . '<circle class="cg-svg-n" cx="30" cy="74" r="13"/><text class="cg-svg-n-t" x="30" y="79" text-anchor="middle">' . $n . '</text>', 'Disegno: la voce Aggiungi alla schermata Home nel menu di Condividi');
        case 'aggiungi':
            return $tel('<rect class="cg-svg-barra" x="1" y="1" width="318" height="48" rx="0"/><text class="cg-svg-piccolo" x="22" y="31">Annulla</text><text class="cg-svg-forte" x="140" y="31" text-anchor="middle">Aggiungi a Home</text>'
                . '<g class="cg-svg-evid"><rect x="234" y="10" width="72" height="30" rx="8"/></g><text class="cg-svg-forte" x="270" y="31" text-anchor="middle">Aggiungi</text>'
                . '<g class="cg-svg-linea"><rect x="30" y="74" width="56" height="56" rx="14"/></g><text class="cg-svg-piccolo" x="102" y="100">CRM</text><text class="cg-svg-piccolo" x="102" y="122">l\'icona del CRM</text>'
                . '<circle class="cg-svg-n" cx="234" cy="40" r="13"/><text class="cg-svg-n-t" x="234" y="45" text-anchor="middle">' . $n . '</text>', 'Disegno: il pulsante Aggiungi in alto a destra');
        case 'tre-puntini':
            return $tel('<rect class="cg-svg-barra" x="1" y="1" width="318" height="52" rx="0"/><g class="cg-svg-linea"><rect x="20" y="12" width="230" height="28" rx="14"/></g><text class="cg-svg-piccolo" x="36" y="31">tuosito.it/crm/</text>'
                . '<g class="cg-svg-evid"><rect x="262" y="8" width="44" height="36" rx="10"/></g><g class="cg-svg-pieno"><circle cx="284" cy="17" r="3"/><circle cx="284" cy="26" r="3"/><circle cx="284" cy="35" r="3"/></g>'
                . '<text class="cg-svg-testo" x="160" y="118" text-anchor="middle">Chrome</text><text class="cg-svg-piccolo" x="160" y="146" text-anchor="middle">I tre puntini, in alto a destra</text>'
                . '<circle class="cg-svg-n" cx="262" cy="52" r="13"/><text class="cg-svg-n-t" x="262" y="57" text-anchor="middle">' . $n . '</text>', 'Disegno: i tre puntini di Chrome, in alto a destra');
        case 'installa':
            return $tel('<g class="cg-svg-linea"><rect x="110" y="16" width="196" height="168" rx="10"/></g><text class="cg-svg-piccolo" x="126" y="44">Nuova scheda</text><text class="cg-svg-piccolo" x="126" y="72">Cronologia</text>'
                . '<g class="cg-svg-evid"><rect x="116" y="88" width="184" height="34" rx="8"/></g><text class="cg-svg-forte" x="126" y="110">Installa app</text><text class="cg-svg-piccolo" x="126" y="150">Impostazioni</text>'
                . '<circle class="cg-svg-n" cx="116" cy="88" r="13"/><text class="cg-svg-n-t" x="116" y="93" text-anchor="middle">' . $n . '</text>', 'Disegno: la voce Installa app nel menu dei tre puntini');
        case 'conferma-installa':
            return $tel('<g class="cg-svg-linea"><rect x="30" y="30" width="260" height="140" rx="14"/></g><text class="cg-svg-forte" x="50" y="64">Installa app</text><text class="cg-svg-piccolo" x="50" y="92">CRM</text>'
                . '<text class="cg-svg-piccolo" x="150" y="148" text-anchor="middle">Annulla</text><g class="cg-svg-evid"><rect x="196" y="126" width="80" height="34" rx="10"/></g><text class="cg-svg-forte" x="236" y="148" text-anchor="middle">Installa</text>'
                . '<circle class="cg-svg-n" cx="196" cy="126" r="13"/><text class="cg-svg-n-t" x="196" y="131" text-anchor="middle">' . $n . '</text>', 'Disegno: la finestra Installa app con il pulsante Installa');
        case 'email':
            return $tel('<g class="cg-svg-linea"><rect x="30" y="26" width="260" height="148" rx="12"/><path d="M30 30l130 80 130-80"/></g>'
                . '<g class="cg-svg-evid"><rect x="86" y="128" width="148" height="34" rx="10"/></g><text class="cg-svg-forte" x="160" y="150" text-anchor="middle">Il link per la password</text>'
                . '<circle class="cg-svg-n" cx="86" cy="128" r="13"/><text class="cg-svg-n-t" x="86" y="133" text-anchor="middle">' . $n . '</text>', 'Disegno: l\'email con il link per scegliere la password nuova');
    }
    return '';
}
