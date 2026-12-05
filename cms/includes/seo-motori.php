<?php
/**
 * 2.61.0: "I motori riescono a leggere il sito?" (SEO e AEO, Motori di ricerca).
 *
 * Il server chiede a sé stesso robots.txt, sitemap.xml e la home come fanno i robot dei motori e delle AI (Googlebot, Bingbot,
 * GPTBot, ClaudeBot, PerplexityBot...) e come un browser, tutte le richieste insieme (curl_multi, al massimo 15 secondi).
 * Cerca le pagine di verifica dei firewall ("One moment, please", "Just a moment", captcha, challenge), i codici diversi da 200
 * e i rimandi, e dice in parole semplici cosa fare nel pannello dell'hosting.
 *
 * Sicurezza (niente SSRF): l'indirizzo non arriva mai dalla richiesta. Schema, host e cartella sono quelli di SITO_URL, i percorsi
 * sono tre e fissi, l'IP si risolve una volta e si fissa (CURLOPT_RESOLVE), i rimandi non si seguono, un nome che porta a un
 * indirizzo privato si rifiuta. Solo per le prove: CMS_MOTORI_URL nel config (un server finto) e CMS_MOTORI_PROVA (ammette gli
 * indirizzi privati). Al massimo 6 controlli ogni 10 minuti. Solo l'amministratore (admin/seo.php ha require_admin()).
 */

const SEO_MOTORI_ROBOT = [
    'Googlebot' => ['Google', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'],
    'Bingbot' => ['Bing', 'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)'],
    'GPTBot' => ['ChatGPT', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.2; +https://openai.com/gptbot)'],
    'OAI-SearchBot' => ['ChatGPT, ricerca', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; OAI-SearchBot/1.0; +https://openai.com/searchbot'],
    'ClaudeBot' => ['Claude', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; ClaudeBot/1.0; +claudebot@anthropic.com)'],
    'PerplexityBot' => ['Perplexity', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; PerplexityBot/1.0; +https://perplexity.ai/perplexitybot)'],
    'Applebot' => ['Apple', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15 (Applebot/0.1; +http://www.apple.com/go/applebot)'],
];
/** Segnali di robots.txt senza un robot che legge (Google-Extended, Applebot-Extended): si guarda solo se robots.txt li ferma. */
const SEO_MOTORI_SEGNALI = ['Google-Extended' => 'Gemini', 'Applebot-Extended' => 'Apple Intelligence'];
const SEO_MOTORI_BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';
/** Frasi delle pagine di verifica dei firewall e dei servizi di protezione (minuscole). */
const SEO_MOTORI_SFIDE = ['one moment, please', 'just a moment', 'checking your browser', 'verifying you are human', 'verify you are human',
    'attention required', 'cf-challenge', 'challenge-platform', 'cf-chl-', '/cdn-cgi/challenge', 'captcha', 'are you a robot', 'bot protection',
    'access denied', 'request unsuccessful', 'ddos protection', 'please enable javascript and cookies', 'sgcaptcha', 'imunify', 'please wait while'];

/** La base da controllare: sempre l'indirizzo del sito (o il server finto delle prove). */
function seo_motori_base(): string {
    if (defined('CMS_MOTORI_URL') && is_string(CMS_MOTORI_URL) && CMS_MOTORI_URL !== '') return rtrim(CMS_MOTORI_URL, '/');
    return rtrim((string)SITO_URL, '/');
}

/** Si può fare un controllo adesso? Al massimo 6 ogni 10 minuti. Con $segna, conta questo. */
function seo_motori_permesso(bool $segna = false): bool {
    $t = array_values(array_filter((array)json_decode((string)get_setting('seo_motori_volte', '[]'), true), fn($x) => is_int($x) && $x > time() - 600));
    if (count($t) >= 6) return false;
    if ($segna) { $t[] = time(); save_setting('seo_motori_volte', json_encode($t)); }
    return true;
}

/** Dove porta il nome del sito. ['ok', 'ip', 'host', 'porta', 'errore']. */
function seo_motori_risolvi(string $base): array {
    $p = parse_url($base);
    $sch = strtolower((string)($p['scheme'] ?? ''));
    if (!$p || !in_array($sch, ['http', 'https'], true) || empty($p['host']) || !empty($p['user']) || !empty($p['pass'])) return ['ok' => false, 'errore' => 'L\'indirizzo del sito non è valido (Impostazioni, Indirizzo del sito).'];
    $host = strtolower((string)$p['host']);
    $porta = (int)($p['port'] ?? ($sch === 'https' ? 443 : 80));
    require_once __DIR__ . '/sicurezza-html.php';
    $prova = defined('CMS_MOTORI_PROVA') && CMS_MOTORI_PROVA;
    $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (@gethostbynamel($host) ?: []);
    if (!$ips) return ['ok' => false, 'errore' => "Il nome $host non si risolve dal server: il controllo non si può fare adesso."];
    foreach ($ips as $ip) if (!$prova && sicurezza_ip_privato($ip)) return ['ok' => false, 'errore' => "Il nome del sito porta a un indirizzo interno ($ip): da qui il controllo non vede quello che vedono i motori. Prova con gli strumenti dei motori (per esempio il Controllo URL di Search Console)."];
    return ['ok' => true, 'ip' => $ips[0], 'host' => $host, 'porta' => $porta];
}

/**
 * Le richieste, tutte insieme. $voci: chiave => [percorso, user agent]. Ritorna chiave => ['codice', 'corpo', 'dove', 'errore', 'ms'].
 * Il corpo si tiene fino a 300 KB (basta per riconoscere la pagina).
 */
function seo_motori_chiedi(string $base, array $r, array $voci): array {
    $out = [];
    if (!function_exists('curl_multi_init')) {
        foreach ($voci as $k => $v) $out[$k] = ['codice' => 0, 'corpo' => '', 'dove' => '', 'errore' => 'Manca l\'estensione PHP curl.', 'ms' => 0];
        return $out;
    }
    $mh = curl_multi_init();
    $h = [];
    foreach ($voci as $k => [$percorso, $ua]) {
        $ch = curl_init($base . $percorso);
        $buf = '';
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => false, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_USERAGENT => $ua, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_MAXFILESIZE => 2000000,
            CURLOPT_RESOLVE => [$r['host'] . ':' . $r['porta'] . ':' . $r['ip']],
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8', 'Accept-Language: it-IT,it;q=0.9,en;q=0.5'],
            CURLOPT_ENCODING => '',
        ]);
        curl_multi_add_handle($mh, $ch);
        $h[$k] = $ch;
    }
    $fine = microtime(true) + 15;
    do {
        $st = curl_multi_exec($mh, $attivi);
        if ($attivi) curl_multi_select($mh, 0.5);
    } while ($attivi && $st === CURLM_OK && microtime(true) < $fine);
    foreach ($h as $k => $ch) {
        $codice = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $corpo = (string)curl_multi_getcontent($ch);
        $err = curl_error($ch);
        $out[$k] = ['codice' => $codice, 'corpo' => substr($corpo, 0, 300000), 'dove' => (string)(curl_getinfo($ch, CURLINFO_REDIRECT_URL) ?: ''),
            'errore' => $codice === 0 ? ($err !== '' ? (function_exists('seo_errore_rete') ? seo_errore_rete($err) : $err) : 'Nessuna risposta in tempo.') : '', 'ms' => (int)round(curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000)];
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);
    return $out;
}

/** La risposta sembra una pagina di verifica di un firewall? Ritorna la frase trovata o ''. */
function seo_motori_sfida(string $corpo): string {
    $c = strtolower(substr($corpo, 0, 60000));
    foreach (SEO_MOTORI_SFIDE as $f) if (str_contains($c, $f)) return $f;
    return '';
}

/** robots.txt ferma questo robot su tutto il sito? (gruppo con il suo nome, o il gruppo * se non ne ha uno suo) */
function seo_motori_robots_ferma(string $robots, string $bot): bool {
    $gruppi = []; $attuali = []; $inRegole = false;
    foreach (preg_split('/\r\n|\r|\n/', $robots) as $riga) {
        $riga = trim(preg_replace('/#.*/', '', $riga));
        if ($riga === '' || !str_contains($riga, ':')) continue;
        [$k, $v] = array_map('trim', explode(':', $riga, 2));
        $k = strtolower($k);
        if ($k === 'user-agent') { if ($inRegole) { $attuali = []; $inRegole = false; } $attuali[] = strtolower($v); foreach ($attuali as $a) $gruppi[$a] ??= []; continue; }
        if ($k === 'disallow' || $k === 'allow') { $inRegole = true; foreach ($attuali as $a) $gruppi[$a][] = [$k, $v]; }
    }
    $regole = $gruppi[strtolower($bot)] ?? ($gruppi['*'] ?? []);
    $ferma = false;
    foreach ($regole as [$k, $v]) { if ($k === 'disallow' && $v === '/') $ferma = true; if ($k === 'allow' && $v === '/') return false; }
    return $ferma;
}

/**
 * Il controllo. Ritorna ['quando', 'base', 'errore', 'voci' => [['cosa', 'robot', 'esito' => ok|att|ko, 'testo', 'consiglio']], 'riassunto' => ok|att|ko].
 * Salva l'ultimo esito nell'impostazione seo_motori_ultimo (lo mostra il pannello).
 */
function seo_motori_controlla(): array {
    $base = seo_motori_base();
    $esito = ['quando' => date('Y-m-d H:i:s'), 'base' => $base, 'errore' => '', 'voci' => [], 'riassunto' => 'ok'];
    $r = seo_motori_risolvi($base);
    if (!$r['ok']) { $esito['errore'] = $r['errore']; $esito['riassunto'] = 'att'; save_setting('seo_motori_ultimo', json_encode($esito)); return $esito; }
    $voci = ['browser' => ['/', SEO_MOTORI_BROWSER], 'robots' => ['/robots.txt', SEO_MOTORI_ROBOT['Googlebot'][1]], 'sitemap' => ['/sitemap.xml', SEO_MOTORI_ROBOT['Googlebot'][1]]];
    foreach (SEO_MOTORI_ROBOT as $bot => [, $ua]) $voci['home:' . $bot] = ['/', $ua];
    $ris = seo_motori_chiedi($base, $r, $voci);
    $firewall = '@firewall'; // il consiglio lungo una volta sola sotto la tabella (seo_motori_consiglio_firewall())
    $aggiungi = function (string $cosa, string $robot, string $e, string $testo, string $consiglio = '') use (&$esito) {
        $esito['voci'][] = ['cosa' => $cosa, 'robot' => $robot, 'esito' => $e, 'testo' => $testo, 'consiglio' => $consiglio];
        if ($e === 'ko') $esito['riassunto'] = 'ko'; elseif ($e === 'att' && $esito['riassunto'] === 'ok') $esito['riassunto'] = 'att';
    };
    // Come lo vede un browser: il termine di paragone.
    $b = $ris['browser'];
    $segnoSito = fn(string $c): bool => str_contains($c, 'rel="canonical"') || str_contains($c, 'application/ld+json') || str_contains($c, 'id="contenuto"');
    // una frase da firewall conta solo in una pagina che non è del sito (le pagine del sito hanno canonical e JSON-LD: un form
    // con il captcha o un articolo che parla di captcha non sono una verifica)
    $sfidaPagina = fn(string $c): string => $segnoSito($c) ? '' : seo_motori_sfida($c);
    $browserOk = $b['codice'] === 200 && $sfidaPagina($b['corpo']) === '';
    if ($b['codice'] === 0) $aggiungi('Home', 'Browser', 'ko', 'Il sito non risponde al server stesso: ' . $b['errore'], 'Riprova fra qualche minuto. Se resta così, il server non riesce a raggiungere il proprio indirizzo: chiedi al supporto dell\'hosting.');
    elseif (!$browserOk) $aggiungi('Home', 'Browser', 'att', 'Anche un browser riceve ' . ($b['codice'] === 200 ? 'una pagina di verifica' : 'il codice ' . $b['codice']) . '.', $firewall);
    else $aggiungi('Home', 'Browser', 'ok', 'Risponde 200 in ' . $b['ms'] . ' ms.');
    // robots.txt e sitemap
    $rb = $ris['robots'];
    $robotsTesto = '';
    if ($rb['codice'] === 200 && seo_motori_sfida($rb['corpo']) === '' && stripos($rb['corpo'], 'user-agent') !== false) { $robotsTesto = $rb['corpo']; $aggiungi('robots.txt', 'Googlebot', 'ok', 'Si legge.'); }
    elseif ($rb['codice'] === 200) $aggiungi('robots.txt', 'Googlebot', 'ko', 'Al posto del file arriva un\'altra pagina' . (seo_motori_sfida($rb['corpo']) !== '' ? ' (sembra una verifica del firewall)' : '') . '.', $firewall);
    else $aggiungi('robots.txt', 'Googlebot', 'ko', $rb['codice'] === 0 ? 'Nessuna risposta: ' . $rb['errore'] : 'Risponde ' . $rb['codice'] . ' invece di 200.', in_array($rb['codice'], [403, 429, 503], true) ? $firewall : 'Controlla che nella radice del sito non ci sia un file robots.txt vecchio o con i permessi sbagliati.');
    $sm = $ris['sitemap'];
    if ($sm['codice'] === 200 && (str_contains($sm['corpo'], '<urlset') || str_contains($sm['corpo'], '<sitemapindex'))) $aggiungi('sitemap.xml', 'Googlebot', 'ok', 'Si legge.');
    elseif ($sm['codice'] === 200) $aggiungi('sitemap.xml', 'Googlebot', 'ko', 'Al posto della sitemap arriva un\'altra pagina' . (seo_motori_sfida($sm['corpo']) !== '' ? ' (sembra una verifica del firewall)' : '') . '.', $firewall);
    else $aggiungi('sitemap.xml', 'Googlebot', 'ko', $sm['codice'] === 0 ? 'Nessuna risposta: ' . $sm['errore'] : 'Risponde ' . $sm['codice'] . ' invece di 200.', in_array($sm['codice'], [403, 429, 503], true) ? $firewall : 'Controlla SEO e AEO, Globale SEO: la sitemap deve essere accesa.');
    // La home per ogni robot
    foreach (SEO_MOTORI_ROBOT as $bot => [$nome]) {
        $x = $ris['home:' . $bot];
        $chi = "$bot ($nome)";
        $fermatoDaTe = $robotsTesto !== '' && seo_motori_robots_ferma($robotsTesto, $bot);
        $nota = $fermatoDaTe ? ' robots.txt gli chiede di non leggere il sito (scelta del pannello SEO e AEO, Analisi e tag).' : '';
        $sfida = $x['codice'] === 200 ? $sfidaPagina($x['corpo']) : '';
        if ($x['codice'] === 0) $aggiungi('Home', $chi, 'ko', 'Nessuna risposta: ' . $x['errore'] . $nota, $firewall);
        elseif ($sfida !== '' && $browserOk) $aggiungi('Home', $chi, 'ko', 'Riceve una pagina di verifica invece del sito ("' . $sfida . '").' . $nota, $firewall);
        elseif ($x['codice'] >= 300 && $x['codice'] < 400) {
            $dove = $x['dove'];
            $stesso = $dove !== '' && parse_url($dove, PHP_URL_HOST) === parse_url($base, PHP_URL_HOST);
            $aggiungi('Home', $chi, $stesso ? 'att' : 'ko', 'Viene rimandato' . ($dove !== '' ? ' a ' . $dove : '') . ' (codice ' . $x['codice'] . ').' . $nota, $stesso ? 'Controlla Impostazioni, Indirizzo del sito: deve essere l\'indirizzo esatto con cui il sito si apre (https, con o senza www).' : $firewall);
        }
        elseif ($x['codice'] !== 200) $aggiungi('Home', $chi, 'ko', 'Risponde ' . $x['codice'] . ' invece di 200.' . $nota, $firewall);
        elseif ($browserOk && $segnoSito($b['corpo']) && !$segnoSito($x['corpo'])) $aggiungi('Home', $chi, 'ko', 'Riceve una pagina diversa da quella del browser (probabilmente del firewall).' . $nota, $firewall);
        else $aggiungi('Home', $chi, $fermatoDaTe ? 'att' : 'ok', ($fermatoDaTe ? 'Il server risponde, ma' : 'Legge la home (200 in ' . $x['ms'] . ' ms).') . $nota);
    }
    foreach (SEO_MOTORI_SEGNALI as $bot => $nome) {
        if ($robotsTesto === '') continue;
        $ferma = seo_motori_robots_ferma($robotsTesto, $bot);
        $aggiungi('robots.txt', "$bot ($nome)", 'ok', $ferma ? 'robots.txt chiede di non usare le pagine per addestrare ' . $nome . ' (la ricerca non cambia).' : 'Nessun divieto: le pagine possono servire anche ad addestrare ' . $nome . '.');
    }
    // 3.1.0 seo: quanti contenuti chiedono ai motori di non indicizzarli (includes/seo310-pannello.php).
    if (is_file(__DIR__ . '/seo310-pannello.php')) { require_once __DIR__ . '/seo310-pannello.php'; if (function_exists('seo310_motori_righe')) seo310_motori_righe($aggiungi); }
    save_setting('seo_motori_ultimo', json_encode($esito));
    return $esito;
}

/** Il consiglio per il firewall dell'hosting, scritto una volta sola sotto la tabella. */
function seo_motori_consiglio_firewall(): string {
    return 'Nel pannello dell\'hosting cerca la protezione dai robot (di solito si chiama Protezione bot, Firewall, Captcha o Modalità sotto attacco) e aggiungi un\'eccezione per i motori di ricerca, oppure abbassane il livello. Se davanti al sito c\'è un servizio di protezione o di CDN, controlla le sue regole per i robot verificati. Se non trovi la voce, scrivi al supporto dell\'hosting: "i robot dei motori di ricerca ricevono una pagina di verifica invece del sito".';
}

/** L'ultimo esito salvato, o null. */
function seo_motori_ultimo(): ?array {
    $e = json_decode((string)get_setting('seo_motori_ultimo', ''), true);
    return is_array($e) && isset($e['voci']) ? $e : null;
}
