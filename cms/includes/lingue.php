<?php
/**
 * 3.16.0: il sito in più lingue (Impostazioni > Lingue, admin/lingue.php). Manuale tecnico capitolo 108.
 *
 * Spento di partenza: finché non c'è almeno una lingua in più accesa, nessuna colonna nuova, nessuna query in più che cambi
 * qualcosa e il sito esce identico al byte a prima (l'unica lettura è l'impostazione "lingue", una volta per richiesta).
 *
 * Il modello:
 *  - la lingua principale (di partenza l'italiano) vive negli indirizzi di sempre, senza prefisso; le altre con /en/, /de/...
 *  - pagine e articoli hanno la colonna `lingua` (vuota = la lingua principale) e `lingua_gruppo` (0 = nessuna traduzione;
 *    altrimenti l'id del contenuto da cui sono partite le traduzioni: tutte le versioni dello stesso contenuto hanno lo stesso
 *    gruppo, nella stessa tabella). Lo slug è unico per lingua: (slug, lingua) al posto di (slug).
 *  - l'indirizzo di un contenuto in inglese è /en/<slug>/; la traduzione della home è /en/, quella della pagina del blog fa da blog
 *    inglese (/en/<il suo slug>/, con le sue pagine page/N/), categorie e tag inglesi /en/category/<slug>/.
 *  - una lingua spenta nasconde i suoi contenuti dal sito e non cancella niente.
 *  - i menu hanno una lingua e "traduce il menu N": l'header di una pagina inglese mostra il menu inglese di quello che c'è.
 *  - le parole che il CMS scrive da solo sul sito passano da lt() (file includes/lingue/<codice>.php più le correzioni
 *    dell'amministratore nell'impostazione "lingue_parole"). Nella lingua principale italiana lt() restituisce il testo com'è.
 */

/** Le lingue che si possono accendere: codice => [nome nella sua lingua, nome in italiano, og:locale, codice per hreflang e inLanguage]. */
const LINGUE_ELENCO = [
    'it' => ['Italiano', 'Italiano', 'it_IT', 'it-IT'],
    'en' => ['English', 'Inglese', 'en_GB', 'en'],
    'de' => ['Deutsch', 'Tedesco', 'de_DE', 'de'],
    'fr' => ['Français', 'Francese', 'fr_FR', 'fr'],
    'es' => ['Español', 'Spagnolo', 'es_ES', 'es'],
    'pt' => ['Português', 'Portoghese', 'pt_PT', 'pt'],
    'nl' => ['Nederlands', 'Olandese', 'nl_NL', 'nl'],
    'pl' => ['Polski', 'Polacco', 'pl_PL', 'pl'],
    'ro' => ['Română', 'Rumeno', 'ro_RO', 'ro'],
    'sv' => ['Svenska', 'Svedese', 'sv_SE', 'sv'],
    'da' => ['Dansk', 'Danese', 'da_DK', 'da'],
    'cs' => ['Čeština', 'Ceco', 'cs_CZ', 'cs'],
    'hr' => ['Hrvatski', 'Croato', 'hr_HR', 'hr'],
    'sl' => ['Slovenščina', 'Sloveno', 'sl_SI', 'sl'],
    'el' => ['Ελληνικά', 'Greco', 'el_GR', 'el'],
    'ru' => ['Русский', 'Russo', 'ru_RU', 'ru'],
    'zh' => ['中文', 'Cinese', 'zh_CN', 'zh'],
    'ja' => ['日本語', 'Giapponese', 'ja_JP', 'ja'],
];
/** Quante lingue in più al massimo. */
const LINGUE_MAX_EXTRA = 8;
/** Le parole fisse che si possono correggere dal pannello (le chiavi sono il testo italiano). */
const LINGUE_SCHEMA_VERSIONE = '1';

// ------------------------------------------------------------
// Impostazioni
// ------------------------------------------------------------

/** Le impostazioni, lette una volta per richiesta. $rileggi dopo un salvataggio. */
function lingue_cfg(bool $rileggi = false): array {
    static $c = null;
    if ($c !== null && !$rileggi) return $c;
    $c = ['principale' => 'it', 'extra' => [], 'header' => false, 'pronto' => false];
    try {
        $j = json_decode((string)get_setting('lingue', ''), true);
    } catch (Throwable $e) { $j = null; }
    if (is_array($j)) {
        $p = (string)($j['principale'] ?? 'it');
        if (isset(LINGUE_ELENCO[$p])) $c['principale'] = $p;
        foreach ((array)($j['extra'] ?? []) as $x) {
            if (is_string($x) && isset(LINGUE_ELENCO[$x]) && $x !== $c['principale'] && !in_array($x, $c['extra'], true)) $c['extra'][] = $x;
        }
        $c['extra'] = array_slice($c['extra'], 0, LINGUE_MAX_EXTRA);
        $c['header'] = !empty($j['header']);
        $c['pronto'] = ($j['schema'] ?? '') === LINGUE_SCHEMA_VERSIONE;
    }
    // Le lingue in più contano solo con lo schema pronto (colonne create da lingue_installa).
    if (!$c['pronto']) $c['extra'] = [];
    return $c;
}

function lingue_salva_cfg(array $nuova): void {
    $c = lingue_cfg(true);
    $dati = ['principale' => $nuova['principale'] ?? $c['principale'], 'extra' => array_values($nuova['extra'] ?? $c['extra']),
        'header' => !empty($nuova['header'] ?? $c['header']) ? 1 : 0, 'schema' => lingue_schema_pronto() ? LINGUE_SCHEMA_VERSIONE : ''];
    save_setting('lingue', json_encode($dati, JSON_UNESCAPED_SLASHES));
    lingue_cfg(true);
}

function lingue_principale(): string { return lingue_cfg()['principale']; }
function lingue_extra(): array { return lingue_cfg()['extra']; }
/** Il sito è in più lingue? */
function lingue_attive(): bool { return lingue_cfg()['extra'] !== []; }
/** Tutte le lingue accese, la principale per prima. */
function lingue_tutte(): array { return array_merge([lingue_principale()], lingue_extra()); }

function lingue_nome(string $code, bool $nativo = true): string {
    return LINGUE_ELENCO[$code][$nativo ? 0 : 1] ?? $code;
}

/** La lingua della pagina che si sta disegnando: quella dell'indirizzo (sito/index.php), altrimenti la principale. */
function lingue_qui(): string {
    $q = $GLOBALS['lingua_qui'] ?? null;
    return is_string($q) && $q !== '' ? $q : lingue_principale();
}

function lingue_qui_principale(): bool { return lingue_qui() === lingue_principale(); }

/** Il prefisso degli indirizzi di una lingua: '' per la principale, '/en' per le altre. */
function lingue_prefisso(?string $code = null): string {
    $code ??= lingue_qui();
    return $code === lingue_principale() || !in_array($code, lingue_extra(), true) ? '' : '/' . $code;
}

/** La lingua di un percorso del sito ("/en/chi-siamo/" => "en"), solo per le lingue in più accese; altrimenti null. */
function lingue_da_percorso(string $percorso): ?string {
    if (!lingue_attive() || !preg_match('~^/([a-z]{2})(?:/|$)~', $percorso, $m)) return null;
    return in_array($m[1], lingue_extra(), true) ? $m[1] : null;
}

function lingue_og_locale(?string $code = null): string { return LINGUE_ELENCO[$code ?? lingue_qui()][2] ?? 'it_IT'; }
function lingue_bcp47(?string $code = null): string { return LINGUE_ELENCO[$code ?? lingue_qui()][3] ?? 'it-IT'; }
/** L'attributo lang di <html>: "it" come sempre nella lingua principale italiana. */
function lingue_html_lang(?string $code = null): string { return $code ?? lingue_qui(); }

/** La home della lingua della pagina ("/" oppure "/en/"). */
function lingue_home_qui(): string { return lingue_prefisso() . '/'; }

// ------------------------------------------------------------
// Schema (solo quando si accende la prima lingua in più)
// ------------------------------------------------------------

function lingue_colonna(string $tab, string $col): bool {
    try {
        return (bool)db()->query('SHOW COLUMNS FROM ' . tbl($tab) . ' LIKE ' . db()->quote($col))->fetch();
    } catch (Throwable $e) { return false; }
}

/** Le colonne ci sono? (una volta per richiesta) */
function lingue_schema_pronto(bool $rileggi = false): bool {
    static $p = null;
    if ($p === null || $rileggi) $p = lingue_colonna('pages', 'lingua') && lingue_colonna('articles', 'lingua');
    return $p;
}

/**
 * Le colonne lingua e lingua_gruppo su pagine e articoli, lingua e lingua_di sui menu, e lo slug unico per lingua.
 * Idempotente. MySQL 8, MariaDB 10.6 e MySQL 5.7 (ALTER TABLE semplici).
 */
function lingue_installa(): void {
    foreach (['pages', 'articles'] as $t) {
        if (!lingue_colonna($t, 'lingua')) db()->exec('ALTER TABLE ' . tbl($t) . " ADD COLUMN `lingua` VARCHAR(10) NOT NULL DEFAULT ''");
        if (!lingue_colonna($t, 'lingua_gruppo')) db()->exec('ALTER TABLE ' . tbl($t) . ' ADD COLUMN `lingua_gruppo` INT(11) NOT NULL DEFAULT 0');
        // Lo slug unico per lingua: due versioni dello stesso contenuto possono avere lo stesso slug (/chi-siamo/ e /en/chi-siamo/).
        $ind = db()->query('SHOW INDEX FROM ' . tbl($t) . " WHERE Key_name = 'slug'")->fetchAll();
        $colonne = array_map(fn($r) => (string)$r['Column_name'], $ind);
        if ($colonne !== ['slug', 'lingua']) {
            if ($colonne) db()->exec('ALTER TABLE ' . tbl($t) . ' DROP INDEX `slug`');
            db()->exec('ALTER TABLE ' . tbl($t) . ' ADD UNIQUE KEY `slug` (`slug`, `lingua`)');
        }
        $g = db()->query('SHOW INDEX FROM ' . tbl($t) . " WHERE Key_name = 'lingua_gruppo'")->fetchAll();
        if (!$g) db()->exec('ALTER TABLE ' . tbl($t) . ' ADD KEY `lingua_gruppo` (`lingua_gruppo`)');
    }
    if (is_file(__DIR__ . '/menu-nav.php')) {
        require_once __DIR__ . '/menu-nav.php';
        menu_installa();
        if (!lingue_colonna('menu', 'lingua')) db()->exec('ALTER TABLE ' . tbl('menu') . " ADD COLUMN `lingua` VARCHAR(10) NOT NULL DEFAULT ''");
        if (!lingue_colonna('menu', 'lingua_di')) db()->exec('ALTER TABLE ' . tbl('menu') . ' ADD COLUMN `lingua_di` INT(11) NOT NULL DEFAULT 0');
    }    lingue_schema_pronto(true);
}

// ------------------------------------------------------------
// Contenuti e indirizzi
// ------------------------------------------------------------

/** La lingua di una riga di pagine o articoli: '' per la principale, il codice per le altre. */
function lingue_di_riga(array $r): string {
    $l = (string)($r['lingua'] ?? '');
    return $l === '' || $l === lingue_principale() ? '' : $l;
}

/** Il gruppo di traduzioni delle pagine che fanno da home e da blog nella lingua principale (una query per richiesta). */
function lingue_gruppi_speciali(): array {
    static $g = null;
    if ($g !== null) return $g;
    $g = ['home' => 0, 'blog' => 0];
    if (!lingue_attive()) return $g;
    try {
        $home = (string)get_setting('pagina_home', '');
        $blog = defined('SITO_PAGINA_BLOG') ? trim(SITO_PAGINA_BLOG, '/') : 'blog';
        $st = db()->prepare('SELECT slug, lingua_gruppo FROM ' . tbl('pages') . " WHERE lingua = '' AND slug IN (?, ?)");
        $st->execute([$home, $blog]);
        foreach ($st->fetchAll() as $r) {
            if ($r['slug'] === $home) $g['home'] = (int)$r['lingua_gruppo'];
            if ($r['slug'] === $blog && $blog !== '' && !str_contains($blog, '/')) $g['blog'] = (int)$r['lingua_gruppo'];
        }
    } catch (Throwable $e) { error_log('lingue_gruppi_speciali: ' . $e->getMessage()); }
    return $g;
}

/**
 * L'indirizzo di un contenuto di sito_contenuti() nella sua lingua, oppure null se la sua lingua è spenta (non esce).
 * $base è l'indirizzo calcolato come sempre ("/slug/" o "/" per la home).
 */
function lingue_percorso(string $fonte, array $r, string $base): ?string {
    $l = lingue_di_riga($r);
    if ($l === '') {
        // Una pagina della lingua principale che ha lo slug della home vale solo senza lingua: niente da cambiare.
        return $base;
    }
    if (!in_array($l, lingue_extra(), true)) return null;
    $gr = (int)($r['lingua_gruppo'] ?? 0);
    if ($fonte === 'pages' && $gr > 0 && $gr === lingue_gruppi_speciali()['home']) return '/' . $l . '/';
    return '/' . $l . '/' . $r['slug'] . '/';
}

/** L'indirizzo di un contenuto nel pannello (contenuti_percorso): con il prefisso della sua lingua. */
function lingue_percorso_pannello(string $tipo, array $r): ?string {
    if (!lingue_schema_pronto() || lingue_di_riga($r) === '') return null;
    $l = lingue_di_riga($r);
    $gr = (int)($r['lingua_gruppo'] ?? 0);
    if ($tipo === 'pagine' && $gr > 0 && $gr === lingue_gruppi_speciali()['home']) return '/' . $l . '/';
    return '/' . $l . '/' . $r['slug'] . '/';
}

/**
 * Filtro degli elenchi pubblici (sito_contenuti_elenco): nel blog, negli archivi, nei widget, nella ricerca e nei feed solo i
 * contenuti della lingua della pagina. Solo sul sito (il router imposta $GLOBALS['lingua_qui']); nel pannello tutti.
 */
function lingue_filtra_elenco(array $tutti, string $dove): array {
    if (!lingue_attive() || !isset($GLOBALS['lingua_qui']) || !in_array($dove, ['elenco', 'cerca', 'feed'], true)) return $tutti;
    $qui = lingue_qui();
    return array_values(array_filter($tutti, fn($c) => (string)($c['lingua'] ?? lingue_principale()) === $qui));
}

/** Il percorso della pagina del blog nella lingua della pagina, oppure '' se in quella lingua non c'è. */
function lingue_blog_qui(): string {
    $blog = defined('SITO_PAGINA_BLOG') ? SITO_PAGINA_BLOG : '/blog/';
    if (!lingue_attive() || lingue_qui_principale()) return $blog;
    static $per = [];
    $l = lingue_qui();
    if (isset($per[$l])) return $per[$l];
    $g = lingue_gruppi_speciali()['blog'];
    $per[$l] = '';
    if ($g > 0) foreach (sito_contenuti() as $c) {
        if ($c['fonte'] === 'pages' && ($c['lingua'] ?? '') === $l && (int)($c['riga']['lingua_gruppo'] ?? 0) === $g) { $per[$l] = $c['percorso']; break; }
    }
    return $per[$l];
}

/**
 * Le versioni pubblicate di un contenuto, una per lingua: [codice => indirizzo assoluto], la principale per prima.
 * Vuoto se il sito ha una lingua sola o se il contenuto non ha traduzioni uscite.
 */
function lingue_versioni(array $c): array {
    if (!lingue_attive() || !in_array($c['fonte'] ?? '', ['pages', 'articles'], true)) return [];
    $g = (int)($c['riga']['lingua_gruppo'] ?? 0);
    if ($g <= 0) return [];
    $out = [];
    foreach (sito_contenuti() as $x) {
        if ($x['fonte'] !== $c['fonte'] || !empty($x['rediretto']) || (int)($x['riga']['lingua_gruppo'] ?? 0) !== $g) continue;
        $l = (string)($x['lingua'] ?? lingue_principale());
        if (!isset($out[$l])) $out[$l] = $x;
    }
    if (count($out) < 2) return [];
    $ord = [];
    foreach (lingue_tutte() as $l) if (isset($out[$l])) $ord[$l] = $out[$l];
    return $ord;
}

/** Il router dice quali versioni ha la pagina (per hreflang, og:locale:alternate e il selettore). */
function lingue_prepara_versioni(?array $c): void {
    $GLOBALS['lingue_versioni'] = $c ? array_map(fn($x) => $x['percorso'], lingue_versioni($c)) : [];
}

/** Le righe della testa: hreflang per ogni versione più x-default verso la lingua principale, og:locale:alternate. */
function lingue_testa(): array {
    if (!lingue_attive()) return [];
    $v = (array)($GLOBALS['lingue_versioni'] ?? []);
    if (count($v) < 2) return [];
    $righe = [];
    foreach ($v as $l => $p) $righe[] = '<link rel="alternate" hreflang="' . h(lingue_bcp47($l)) . '" href="' . h(sito_lingue_assoluto($p)) . '">';
    $princ = $v[lingue_principale()] ?? reset($v);
    $righe[] = '<link rel="alternate" hreflang="x-default" href="' . h(sito_lingue_assoluto($princ)) . '">';
    foreach ($v as $l => $p) if ($l !== lingue_qui()) $righe[] = '<meta property="og:locale:alternate" content="' . h(lingue_og_locale($l)) . '">';
    return $righe;
}

function sito_lingue_assoluto(string $p): string {
    return preg_match('~^https?://~', $p) ? $p : SITO_URL . $p;
}

// ------------------------------------------------------------
// Le parole fisse del sito
// ------------------------------------------------------------

/** Il dizionario di una lingua: il file includes/lingue/<codice>.php più le correzioni del pannello. */
function lingue_dizionario(string $code): array {
    static $d = [];
    if (isset($d[$code])) return $d[$code];
    $base = [];
    $f = __DIR__ . '/lingue/' . $code . '.php';
    if (preg_match('/^[a-z]{2}$/', $code) && is_file($f)) {
        $x = (static function (string $f) { return include $f; })($f);
        if (is_array($x)) $base = $x;
    }
    try {
        $corr = json_decode((string)get_setting('lingue_parole', ''), true);
        foreach ((array)($corr[$code] ?? []) as $k => $v) if (is_string($k) && is_string($v) && trim($v) !== '') $base[$k] = $v;
    } catch (Throwable $e) {}
    return $d[$code] = $base;
}

/**
 * Una parola fissa del sito nella lingua della pagina. Nella lingua principale italiana il testo esce com'è (identico a prima).
 * {n}, {m}... nel testo si sostituiscono con $sost. Il risultato è testo semplice: chi lo mette nell'HTML fa h() come prima.
 */
function lt(string $s, array $sost = []): string {
    $code = function_exists('lingue_qui') && function_exists('lingue_cfg') ? lingue_qui() : 'it';
    if ($code !== 'it') {
        $diz = lingue_dizionario($code);
        if (isset($diz[$s])) $s = $diz[$s];
    } else {
        // Le correzioni dell'amministratore valgono anche per l'italiano (solo se ne ha scritte).
        $corr = lingue_dizionario('it');
        if (isset($corr[$s])) $s = $corr[$s];
    }
    return $sost ? strtr($s, array_combine(array_map(fn($k) => '{' . $k . '}', array_keys($sost)), array_map('strval', array_values($sost)))) : $s;
}

/** Le parole fisse che il pannello mostra per le correzioni: le chiavi italiane del dizionario inglese. */
function lingue_parole_chiavi(): array {
    $f = __DIR__ . '/lingue/en.php';
    $x = is_file($f) ? (static function (string $f) { return include $f; })($f) : [];
    return is_array($x) ? array_keys($x) : [];
}

/** I mesi nella lingua della pagina (gennaio... nella principale italiana). */
function lingue_mesi(?string $code = null): array {
    $code ??= lingue_qui();
    $it = ['gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
    if ($code === 'it') return $it;
    $diz = lingue_dizionario($code);
    return array_map(fn($m) => (string)($diz['mese:' . $m] ?? $m), $it);
}

/** La data estesa nella lingua della pagina: "3 marzo 2026", "3 March 2026", "3. März 2026", "3 de marzo de 2026". */
function lingue_data_estesa(string $iso): string {
    [$a, $mm, $g] = explode('-', substr($iso, 0, 10));
    $code = lingue_qui();
    $mese = lingue_mesi($code)[(int)$mm - 1] ?? '';
    $forma = $code === 'it' ? '{g} {mese} {a}' : (string)(lingue_dizionario($code)['data:forma'] ?? '{g} {mese} {a}');
    return strtr($forma, ['{g}' => (string)(int)$g, '{mese}' => $mese, '{a}' => $a]);
}

// ------------------------------------------------------------
// Menu
// ------------------------------------------------------------

/**
 * Il menu da mostrare nella lingua della pagina: se la pagina è in una lingua in più e c'è un menu in quella lingua che traduce
 * questo (lingua_di), quello; altrimenti il menu com'è. Nella lingua principale sempre il menu com'è.
 */
function lingue_menu_per(array $menu): array {
    if (!lingue_attive() || lingue_qui_principale()) return $menu;
    $qui = lingue_qui();
    if ((string)($menu['lingua'] ?? '') === $qui) return $menu;
    foreach (menu_tutti() as $m) {
        if ((string)($m['lingua'] ?? '') === $qui && (int)($m['lingua_di'] ?? 0) === (int)$menu['id']) return $m;
    }
    // Un menu senza traduzione ma con la stessa posizione nella lingua della pagina.
    if ((string)$menu['posizione'] !== '') foreach (menu_tutti() as $m) {
        if ((string)($m['lingua'] ?? '') === $qui && (string)$m['posizione'] === (string)$menu['posizione']) return $m;
    }
    return $menu;
}

/**
 * L'indirizzo di una voce di menu che punta a una pagina, a un articolo o a una categoria, nella lingua data. La voce si cerca per
 * slug in quella lingua, poi come traduzione (stesso gruppo) del contenuto con quello slug nella lingua principale.
 * $stretto (il menu della lingua principale mostrato in una pagina in un'altra lingua): null se la traduzione non c'è, e la voce
 * resta quella di sempre. Senza $stretto (un menu scritto in quella lingua): '/en/slug/' anche se manca.
 */
function lingue_url_voce(array $x, string $lingua, bool $stretto = false): ?string {
    if ($lingua === '' || $lingua === lingue_principale() || !lingue_schema_pronto()) return null;
    $pref = '/' . $lingua;
    if ($x['tipo'] === 'categoria' && $x['rif'] !== '') return $pref . '/category/' . $x['rif'] . '/';
    if (in_array($x['tipo'], ['pagina', 'articolo'], true) && $x['rif'] !== '') {
        $tab = $x['tipo'] === 'pagina' ? 'pages' : 'articles';
        $fonte = $tab;
        foreach (sito_contenuti() as $c) {
            if ($c['fonte'] === $fonte && $c['slug'] === $x['rif'] && ($c['lingua'] ?? '') === $lingua) return $c['percorso'];
        }
        $g = 0;
        foreach (sito_contenuti() as $c) {
            if ($c['fonte'] === $fonte && $c['slug'] === $x['rif'] && lingue_di_riga($c['riga']) === '') { $g = (int)($c['riga']['lingua_gruppo'] ?? 0); break; }
        }
        if ($g > 0) foreach (sito_contenuti() as $c) {
            if ($c['fonte'] === $fonte && ($c['lingua'] ?? '') === $lingua && (int)($c['riga']['lingua_gruppo'] ?? 0) === $g && empty($c['rediretto'])) return $c['percorso'];
        }
        return $stretto ? null : $pref . '/' . $x['rif'] . '/';
    }
    // Un link scritto a mano verso la home ("/") porta alla home della lingua; verso una pagina del sito, alla sua traduzione.
    if ($stretto && $x['tipo'] === 'link') {
        $u = (string)($x['url'] ?? '');
        if ($u === '/') return $pref . '/';
        if (preg_match('~^/[a-z0-9/_-]+/$~i', $u)) {
            $g = 0; $fonte = '';
            foreach (sito_contenuti() as $c) {
                if ($c['percorso'] === $u && in_array($c['fonte'], ['pages', 'articles'], true) && lingue_di_riga($c['riga']) === '') { $g = (int)($c['riga']['lingua_gruppo'] ?? 0); $fonte = $c['fonte']; break; }
            }
            if ($g > 0) foreach (sito_contenuti() as $c) {
                if ($c['fonte'] === $fonte && ($c['lingua'] ?? '') === $lingua && (int)($c['riga']['lingua_gruppo'] ?? 0) === $g && empty($c['rediretto'])) return $c['percorso'];
            }
        }
    }
    return null;
}

// ------------------------------------------------------------
// Il selettore delle lingue
// ------------------------------------------------------------

/**
 * Il selettore: un link per lingua, con il nome scritto nella sua lingua (mai solo la bandiera), lang e hreflang, la lingua della
 * pagina segnata con aria-current. Porta alla traduzione di questa pagina se c'è, altrimenti alla home di quella lingua.
 * $aspetto: 'elenco' (link in fila) o 'tendina' (details/summary, funziona senza JavaScript, si apre con Invio o Spazio).
 */
function lingue_selettore_html(string $aspetto = 'elenco', bool $sigle = false, string $etichetta = ''): string {
    if (!lingue_attive()) return '';
    $versioni = (array)($GLOBALS['lingue_versioni'] ?? []);
    $qui = lingue_qui();
    $voci = '';
    foreach (lingue_tutte() as $l) {
        $href = $versioni[$l] ?? (lingue_prefisso($l) . '/');
        $nome = $sigle ? strtoupper($l) : lingue_nome($l);
        $voci .= '<li><a href="' . h($href) . '" lang="' . h($l) . '" hreflang="' . h(lingue_bcp47($l)) . '"' . ($l === $qui ? ' aria-current="true"' : '')
            . ($sigle ? ' title="' . h(lingue_nome($l)) . '"' : '') . '>' . h($nome) . '</a></li>';
    }
    $aria = $etichetta !== '' ? $etichetta : lt('Lingua');
    if ($aspetto === 'tendina') {
        return '<details class="lg-sel lg-tendina"><summary><span class="lg-ora" lang="' . h($qui) . '">' . h($sigle ? strtoupper($qui) : lingue_nome($qui)) . '</span>'
            . '<span class="pl-nascosto-vista"> ' . h($aria) . '</span></summary><nav aria-label="' . h($aria) . '"><ul>' . $voci . '</ul></nav></details>';
    }
    return '<nav class="lg-sel lg-elenco" aria-label="' . h($aria) . '"><ul>' . $voci . '</ul></nav>';
}

/** Il foglio del selettore, in linea (piccolo): usa i colori del tema attraverso currentColor. */
function lingue_selettore_css(): string {
    return '.lg-sel ul{list-style:none;margin:0;padding:0;display:inline-flex;flex-wrap:wrap;gap:4px 14px;align-items:center}'
        . '.lg-sel a{color:inherit;text-decoration:none;display:inline-flex;align-items:center;min-height:44px;padding:0 4px}'
        . '.lg-sel a[aria-current]{font-weight:700;text-decoration:underline;text-underline-offset:4px}'
        . '.lg-sel a:focus-visible,.lg-tendina summary:focus-visible{outline:2px solid currentColor;outline-offset:2px}'
        . '.lg-tendina{position:relative;display:inline-block}.lg-tendina summary{cursor:pointer;list-style:none;min-height:44px;display:inline-flex;align-items:center;gap:6px;padding:0 6px}'
        . '.lg-tendina summary::-webkit-details-marker{display:none}.lg-tendina summary::after{content:"";border:solid currentColor;border-width:0 2px 2px 0;padding:3px;transform:rotate(45deg);margin-top:-4px}'
        . '.lg-tendina nav{position:absolute;right:0;top:100%;z-index:50;background:var(--bg,#fff);color:var(--testo,inherit);border:1px solid rgba(127,127,127,.35);border-radius:8px;padding:6px 12px;min-width:150px;box-shadow:0 8px 24px rgba(0,0,0,.18)}'
        . '.lg-tendina ul{flex-direction:column;align-items:stretch;gap:0}'
        . '.lg-testata{display:flex;justify-content:flex-end}.lg-testata .wrap{display:flex;justify-content:flex-end}';
}

/** L'opzione "Mostra il selettore nell'header" di Impostazioni > Lingue: una fascia sottile sopra la testata. */
function lingue_testata(string $testata): string {
    if (!lingue_attive() || !lingue_cfg()['header']) return $testata;
    return '<style>' . lingue_selettore_css() . '</style><div class="lg-testata"><div class="wrap">' . lingue_selettore_html('tendina') . '</div></div>' . $testata;
}

// ------------------------------------------------------------
// Pannello: traduzioni
// ------------------------------------------------------------

/** Le versioni di un contenuto nel pannello (tutti gli stati, cestino escluso): [codice => riga]. */
function lingue_traduzioni_di(string $tipo, array $r): array {
    if (!lingue_schema_pronto() || !in_array($tipo, ['pagine', 'articoli'], true)) return [];
    $tab = $tipo === 'pagine' ? 'pages' : 'articles';
    $out = [(lingue_di_riga($r) ?: lingue_principale()) => $r];
    $g = (int)($r['lingua_gruppo'] ?? 0);
    if ($g <= 0) return $out;
    $st = db()->prepare('SELECT id, title, slug, status, lingua, lingua_gruppo, cestino FROM ' . tbl($tab) . ' WHERE lingua_gruppo = ? AND cestino IS NULL ORDER BY id');
    $st->execute([$g]);
    foreach ($st->fetchAll() as $x) {
        $l = lingue_di_riga($x) ?: lingue_principale();
        if (!isset($out[$l])) $out[$l] = $x;
    }
    return $out;
}

/**
 * "Crea la versione in inglese": una copia IN BOZZA dello stesso contenuto (stessa struttura dell'editor, stessi campi), nella
 * lingua scelta, collegata all'originale con lo stesso gruppo. Titolo e slug restano da tradurre (lo slug prende un -en se serve).
 * $dati facoltativi: title, slug (l'AI li dà già tradotti). Ritorna l'id della copia. RuntimeException con il messaggio.
 */
function lingue_crea_traduzione(string $tipo, int $id, string $lingua, string $autore = '', array $dati = []): int {
    if (!in_array($tipo, ['pagine', 'articoli'], true)) throw new RuntimeException('Si traducono pagine e articoli.');
    if (!lingue_schema_pronto()) throw new RuntimeException('Accendi prima una lingua in più in Impostazioni > Lingue.');
    $tutte = lingue_tutte();
    if (!in_array($lingua, $tutte, true)) throw new RuntimeException('Questa lingua non è accesa in Impostazioni > Lingue.');
    $tab = $tipo === 'pagine' ? 'pages' : 'articles';
    $st = db()->prepare('SELECT * FROM ' . tbl($tab) . ' WHERE id = ? AND cestino IS NULL');
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r) throw new RuntimeException('Contenuto non trovato.');
    if ((lingue_di_riga($r) ?: lingue_principale()) === $lingua) throw new RuntimeException('Il contenuto è già in questa lingua.');
    $versioni = lingue_traduzioni_di($tipo, $r);
    if (isset($versioni[$lingua])) throw new RuntimeException('La versione in ' . mb_strtolower(lingue_nome($lingua, false)) . ' c\'è già: «' . $versioni[$lingua]['title'] . '».');
    $col = $lingua === lingue_principale() ? '' : $lingua;
    $db = db();
    $db->beginTransaction();
    try {
        $g = (int)$r['lingua_gruppo'];
        if ($g <= 0) {
            $g = (int)$r['id'];
            $db->prepare('UPDATE ' . tbl($tab) . ' SET lingua_gruppo = ? WHERE id = ?')->execute([$g, $r['id']]);
        }
        $titolo = trim((string)($dati['title'] ?? ''));
        if ($titolo === '') $titolo = (string)$r['title'] . ' (' . strtoupper($lingua) . ')';
        $titolo = mb_substr($titolo, 0, 500);
        $slugBase = function_exists('contenuti_slug') ? contenuti_slug((string)($dati['slug'] ?? '')) : '';
        if ($slugBase === '') $slugBase = (string)$r['slug'];
        $slug = $slugBase; $n = 2;
        $chk = $db->prepare('SELECT COUNT(*) FROM ' . tbl($tab) . ' WHERE slug = ? AND lingua = ?');
        while (true) {
            $chk->execute([$slug, $col]);
            if (!$chk->fetchColumn() && !lingue_slug_riservato($slug, $col)) break;
            $slug = $slugBase . '-' . $lingua . ($n > 2 ? '-' . ($n - 1) : ''); $n++;
            if ($n > 50) throw new RuntimeException('Non trovo un indirizzo libero.');
        }
        $copia = $r;
        unset($copia['id']);
        $copia['title'] = $titolo; $copia['slug'] = $slug; $copia['lingua'] = $col; $copia['lingua_gruppo'] = $g;
        $copia['status'] = 'draft';
        // La struttura dell'editor: la pubblicata diventa la bozza della copia (si pubblica quando è tradotta).
        if (array_key_exists('struttura', $copia)) {
            $s = (string)($copia['struttura'] ?? '') !== '' ? $copia['struttura'] : ($copia['struttura_bozza'] ?? null);
            if (isset($dati['struttura']) && is_string($dati['struttura'])) $s = $dati['struttura'];
            $copia['struttura'] = null; $copia['struttura_bozza'] = $s;
        }
        foreach (['wp_id', 'cestino'] as $k) if (array_key_exists($k, $copia)) $copia[$k] = null;
        if (array_key_exists('author', $copia) && $autore !== '' && trim((string)$copia['author']) === '') $copia['author'] = $autore;
        if (array_key_exists('created_at', $copia)) $copia['created_at'] = date('Y-m-d H:i:s');
        if (array_key_exists('updated_at', $copia)) $copia['updated_at'] = date('Y-m-d H:i:s');
        if ($tab === 'pages' && array_key_exists('publish_at', $copia)) $copia['publish_at'] = null;
        if ($tab === 'articles') { $copia['publish_date'] = date('Y-m-d'); }
        // Solo le colonne vere (niente colonne generate).
        $cols = [];
        foreach ($db->query('SHOW COLUMNS FROM ' . tbl($tab))->fetchAll() as $c) {
            if (stripos((string)$c['Extra'], 'VIRTUAL GENERATED') !== false || stripos((string)$c['Extra'], 'STORED GENERATED') !== false) continue;
            if (array_key_exists($c['Field'], $copia)) $cols[] = (string)$c['Field'];
        }
        $db->prepare('INSERT INTO ' . tbl($tab) . ' (' . implode(', ', array_map(fn($c) => "`$c`", $cols)) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')')
            ->execute(array_map(fn($c) => $copia[$c], $cols));
        $nuovo = (int)$db->lastInsertId();
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        if ($e instanceof RuntimeException) throw $e;
        error_log('lingue_crea_traduzione: ' . $e->getMessage());
        throw new RuntimeException('La traduzione non si è potuta creare.');
    }
    return $nuovo;
}

/** Uno slug della lingua principale non può essere il codice di una lingua accesa (/en/ è l'inizio degli indirizzi inglesi). */
function lingue_slug_riservato(string $slug, string $lingua = ''): bool {
    if ($lingua !== '' && $lingua !== lingue_principale()) return false;
    return isset(LINGUE_ELENCO[$slug]) && in_array($slug, lingue_extra(), true);
}

/** Cambia la lingua di un contenuto dalla scheda (solo fra le lingue accese; lo slug deve restare libero in quella lingua). */
function lingue_cambia_lingua(string $tipo, int $id, string $lingua): void {
    if (!lingue_schema_pronto() || !in_array($tipo, ['pagine', 'articoli'], true) || !in_array($lingua, lingue_tutte(), true)) return;
    $tab = $tipo === 'pagine' ? 'pages' : 'articles';
    $st = db()->prepare('SELECT * FROM ' . tbl($tab) . ' WHERE id = ?');
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r) return;
    $col = $lingua === lingue_principale() ? '' : $lingua;
    if ((string)$r['lingua'] === $col) return;
    if ($tipo === 'pagine' && $r['slug'] === (string)get_setting('pagina_home', '') && (string)$r['lingua'] === '') throw new RuntimeException('La home resta nella lingua principale: per le altre lingue crea la sua traduzione.');
    $altre = lingue_traduzioni_di($tipo, $r);
    if (isset($altre[$lingua]) && (int)$altre[$lingua]['id'] !== $id) throw new RuntimeException('Fra le traduzioni di questo contenuto c\'è già la versione in ' . mb_strtolower(lingue_nome($lingua, false)) . '.');
    $chk = db()->prepare('SELECT COUNT(*) FROM ' . tbl($tab) . ' WHERE slug = ? AND lingua = ? AND id <> ?');
    $chk->execute([$r['slug'], $col, $id]);
    if ($chk->fetchColumn() || lingue_slug_riservato((string)$r['slug'], $col)) throw new RuntimeException("In quella lingua c'è già un contenuto con l'indirizzo /" . $r['slug'] . '/: cambia prima l\'indirizzo.');
    db()->prepare('UPDATE ' . tbl($tab) . ' SET lingua = ? WHERE id = ?')->execute([$col, $id]);
}

/** Toglie un contenuto dal suo gruppo di traduzioni (resta com'è, solo non collegato). */
function lingue_scollega(string $tipo, int $id): void {
    if (!lingue_schema_pronto() || !in_array($tipo, ['pagine', 'articoli'], true)) return;
    $tab = $tipo === 'pagine' ? 'pages' : 'articles';
    db()->prepare('UPDATE ' . tbl($tab) . ' SET lingua_gruppo = 0 WHERE id = ?')->execute([$id]);
}

/** Collega un contenuto alle traduzioni di un altro (lingue diverse, stesso tipo). */
function lingue_collega(string $tipo, int $id, int $conId): void {
    if (!lingue_schema_pronto() || !in_array($tipo, ['pagine', 'articoli'], true) || $id === $conId) throw new RuntimeException('Collegamento non valido.');
    $tab = $tipo === 'pagine' ? 'pages' : 'articles';
    $st = db()->prepare('SELECT * FROM ' . tbl($tab) . ' WHERE id IN (?, ?) AND cestino IS NULL');
    $st->execute([$id, $conId]);
    $righe = [];
    foreach ($st->fetchAll() as $x) $righe[(int)$x['id']] = $x;
    if (!isset($righe[$id], $righe[$conId])) throw new RuntimeException('Contenuto non trovato.');
    $mia = lingue_di_riga($righe[$id]) ?: lingue_principale();
    $altre = lingue_traduzioni_di($tipo, $righe[$conId]);
    if (isset($altre[$mia])) throw new RuntimeException('Quel contenuto ha già la sua versione in ' . mb_strtolower(lingue_nome($mia, false)) . '.');
    $g = (int)$righe[$conId]['lingua_gruppo'];
    if ($g <= 0) { $g = $conId; db()->prepare('UPDATE ' . tbl($tab) . ' SET lingua_gruppo = ? WHERE id = ?')->execute([$g, $conId]); }
    db()->prepare('UPDATE ' . tbl($tab) . ' SET lingua_gruppo = ? WHERE id = ?')->execute([$g, $id]);
}

// ------------------------------------------------------------
// Menu nel pannello
// ------------------------------------------------------------

/** La lingua di un menu e il menu che traduce (0 = nessuno). Solo lingue accese; un menu non traduce se stesso né un menu in un'altra lingua. */
function lingue_menu_imposta(int $id, string $lingua, int $di): void {
    if (!lingue_schema_pronto() || $id <= 0) return;
    $lingua = in_array($lingua, lingue_extra(), true) ? $lingua : '';
    if ($lingua === '' || $di === $id) $di = 0;
    if ($di > 0) {
        $st = db()->prepare('SELECT lingua FROM ' . tbl('menu') . ' WHERE id = ?');
        $st->execute([$di]);
        $l = $st->fetchColumn();
        if ($l === false || (string)$l !== '') $di = 0;
    }
    db()->prepare('UPDATE ' . tbl('menu') . ' SET lingua = ?, lingua_di = ? WHERE id = ?')->execute([$lingua, $di, $id]);
}
