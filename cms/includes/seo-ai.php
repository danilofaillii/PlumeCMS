<?php
/**
 * 2.65.0 (proposta 17 del piano SEO, versione D): "Le AI e il tuo sito". Manuale tecnico 66.5.
 *
 *  a) quali robot delle intelligenze artificiali leggono il sito, quante volte e quali pagine (dallo User-Agent);
 *  b) quante persone arrivano dagli assistenti (ChatGPT, Perplexity, Gemini, Copilot, Claude...) dall'indirizzo di
 *     provenienza o da utm_source;
 *  c) se il firewall li ferma lo dice già "I motori riescono a leggere il sito?" (2.61.0, includes/seo-motori.php);
 *  d) robots.txt: gli agenti nuovi (Claude-SearchBot, Claude-User, Perplexity-User) fra quelli che si possono fermare.
 *
 * Una riga per giorno, tipo (bot o visita) e nome, con il conteggio, l'ultima pagina e l'ora: niente indirizzi IP, niente
 * cookie, niente dati della persona. Si scrive a fine risposta (sito_rispondi, pagine pronte), solo quando lo User-Agent o la
 * provenienza è di un'AI: per tutte le altre richieste il costo è un'espressione regolare. Le righe oltre 400 giorni si tolgono.
 */

/** I robot delle AI riconosciuti (nome come compare nello User-Agent => azienda e a cosa serve). Googlebot e Bingbot per confronto. */
const SEO_AI_BOT = [
    'GPTBot' => ['OpenAI', 'addestramento'], 'OAI-SearchBot' => ['OpenAI', 'ricerca di ChatGPT'], 'ChatGPT-User' => ['OpenAI', 'pagina chiesta da una persona'],
    'ClaudeBot' => ['Anthropic', 'addestramento'], 'Claude-SearchBot' => ['Anthropic', 'ricerca di Claude'], 'Claude-User' => ['Anthropic', 'pagina chiesta da una persona'],
    'PerplexityBot' => ['Perplexity', 'indice delle risposte'], 'Perplexity-User' => ['Perplexity', 'pagina chiesta da una persona'],
    'Google-Extended' => ['Google', 'Gemini'], 'GoogleOther' => ['Google', 'ricerca e sviluppo'],
    'meta-externalagent' => ['Meta', 'addestramento'], 'Meta-ExternalFetcher' => ['Meta', 'pagina chiesta da una persona'],
    'Applebot' => ['Apple', 'Siri e Spotlight'], 'Amazonbot' => ['Amazon', 'Alexa'], 'DuckAssistBot' => ['DuckDuckGo', 'risposte'],
    'MistralAI-User' => ['Mistral', 'pagina chiesta da una persona'], 'CCBot' => ['Common Crawl', 'archivio pubblico'],
    'Bytespider' => ['ByteDance', 'addestramento'], 'cohere-ai' => ['Cohere', 'addestramento'],
    'Googlebot' => ['Google', 'ricerca classica, per confronto'], 'bingbot' => ['Microsoft', 'ricerca classica e Copilot, per confronto'],
];

/** Gli assistenti da cui arrivano le persone: host della provenienza (o valore di utm_source) => nome nel pannello. */
const SEO_AI_ASSISTENTI = [
    'chatgpt.com' => 'ChatGPT', 'chat.openai.com' => 'ChatGPT', 'perplexity.ai' => 'Perplexity', 'gemini.google.com' => 'Gemini',
    'bard.google.com' => 'Gemini', 'copilot.microsoft.com' => 'Copilot', 'claude.ai' => 'Claude', 'chat.mistral.ai' => 'Mistral',
    'chat.deepseek.com' => 'DeepSeek', 'meta.ai' => 'Meta AI', 'poe.com' => 'Poe', 'you.com' => 'You.com', 'grok.com' => 'Grok',
];

/** I valori di utm_source che le AI mettono da sole nei link (per esempio utm_source=chatgpt.com). */
const SEO_AI_UTM = ['chatgpt.com' => 'ChatGPT', 'chatgpt' => 'ChatGPT', 'openai' => 'ChatGPT', 'perplexity' => 'Perplexity', 'perplexity.ai' => 'Perplexity',
    'copilot.com' => 'Copilot', 'copilot' => 'Copilot', 'gemini' => 'Gemini', 'claude.ai' => 'Claude', 'claude' => 'Claude', 'mistral' => 'Mistral', 'deepseek' => 'DeepSeek'];

/** Il robot AI di uno User-Agent (il nome di SEO_AI_BOT), o ''. */
function seo_ai_bot(string $ua): string {
    if ($ua === '' || strlen($ua) > 800) return '';
    static $re = null;
    if ($re === null) $re = '~(?<![A-Za-z-])(' . implode('|', array_map(fn($b) => preg_quote($b, '~'), array_keys(SEO_AI_BOT))) . ')(?![A-Za-z-])~i';
    if (!preg_match($re, $ua, $m)) return '';
    foreach (array_keys(SEO_AI_BOT) as $b) if (strcasecmp($b, $m[1]) === 0) return $b;
    return '';
}

/** L'assistente da cui arriva una persona (provenienza o utm_source), o ''. Mai per i robot. */
function seo_ai_assistente(string $referer, string $utm): string {
    $utm = strtolower(trim($utm));
    if ($utm !== '' && isset(SEO_AI_UTM[$utm])) return SEO_AI_UTM[$utm];
    if ($referer === '' || strlen($referer) > 1000) return '';
    $host = strtolower((string)parse_url($referer, PHP_URL_HOST));
    if ($host === '') return '';
    foreach (SEO_AI_ASSISTENTI as $h => $nome) if ($host === $h || str_ends_with($host, '.' . $h)) return $nome;
    return '';
}

function seo_ai_installa(): void {
    db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('seo_ai') . ' (
        giorno DATE NOT NULL, tipo VARCHAR(8) NOT NULL, nome VARCHAR(40) NOT NULL,
        conteggio INT UNSIGNED NOT NULL DEFAULT 0, pagina VARCHAR(255) NOT NULL DEFAULT \'\', ultima DATETIME NOT NULL,
        PRIMARY KEY (giorno, tipo, nome), KEY ultima (ultima)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
}

/**
 * Registra la richiesta appena servita se viene da un robot AI o da un assistente. $percorso dalla radice del sito. Mai un
 * errore verso chi visita; con il registro spento (impostazione seo_ai_spento) non fa niente.
 */
function seo_ai_registra(string $percorso, int $codice = 200): void {
    try {
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        $bot = seo_ai_bot($ua);
        $tipo = 'bot'; $nome = $bot;
        if ($bot === '') {
            if ($codice !== 200 || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
            $utm = is_string($_GET['utm_source'] ?? null) ? $_GET['utm_source'] : '';
            $nome = seo_ai_assistente((string)($_SERVER['HTTP_REFERER'] ?? ''), $utm);
            if ($nome === '') return;
            // una persona vera: niente robot dichiarati (le anteprime dei link non contano)
            if (preg_match('~bot|crawl|spider|preview|fetch|curl|wget|python|headless~i', $ua)) return;
            $tipo = 'visita';
        }
        if (!function_exists('db') || !function_exists('tbl')) return;
        if (function_exists('get_setting') && get_setting('seo_ai_spento', '') === '1') return;
        $percorso = mb_substr((string)preg_replace('/[\x00-\x1F\x7F]/', '', $percorso), 0, 250);
        if (!mb_check_encoding($percorso, 'UTF-8')) $percorso = '/';
        if (preg_match('/[\x{10000}-\x{10FFFF}]/u', $percorso)) $percorso = (string)preg_replace('/[\x{10000}-\x{10FFFF}]/u', '?', $percorso);
        $sql = 'INSERT INTO ' . tbl('seo_ai') . ' (giorno, tipo, nome, conteggio, pagina, ultima) VALUES (CURDATE(), ?, ?, 1, ?, NOW())
            ON DUPLICATE KEY UPDATE conteggio = conteggio + 1, pagina = VALUES(pagina), ultima = NOW()';
        try { db()->prepare($sql)->execute([$tipo, $nome, $percorso]); }
        catch (PDOException $e) { seo_ai_installa(); db()->prepare($sql)->execute([$tipo, $nome, $percorso]); }
        if (random_int(1, 300) === 1) db()->exec('DELETE FROM ' . tbl('seo_ai') . ' WHERE giorno < (CURDATE() - INTERVAL 400 DAY)');
    } catch (Throwable $e) {
        error_log('seo_ai_registra: ' . $e->getMessage());
    }
}

/** La tabella esiste? (il pannello non la crea solo per guardare) */
function seo_ai_pronto(): bool {
    try { db()->query('SELECT 1 FROM ' . tbl('seo_ai') . ' LIMIT 1'); return true; } catch (Throwable $e) { return false; }
}

/**
 * Il riepilogo per il pannello degli ultimi $giorni: per tipo, i nomi con totale, giorni in cui si sono visti, ultima pagina e
 * ora, e i totali giorno per giorno (per il grafico).
 */
function seo_ai_riepilogo(int $giorni = 30): array {
    $giorni = max(1, min(400, $giorni));
    $out = ['bot' => [], 'visita' => [], 'serie' => [], 'giorni' => $giorni, 'pronto' => seo_ai_pronto()];
    if (!$out['pronto']) return $out;
    $st = db()->prepare('SELECT tipo, nome, SUM(conteggio) n, COUNT(*) giorni, MAX(ultima) ultima FROM ' . tbl('seo_ai') . '
        WHERE giorno >= (CURDATE() - INTERVAL ? DAY) GROUP BY tipo, nome ORDER BY n DESC');
    $st->execute([$giorni - 1]);
    foreach ($st->fetchAll() as $r) {
        $p = db()->prepare('SELECT pagina FROM ' . tbl('seo_ai') . ' WHERE tipo = ? AND nome = ? ORDER BY ultima DESC LIMIT 1');
        $p->execute([$r['tipo'], $r['nome']]);
        $out[$r['tipo'] === 'bot' ? 'bot' : 'visita'][] = ['nome' => (string)$r['nome'], 'n' => (int)$r['n'], 'giorni' => (int)$r['giorni'], 'ultima' => (string)$r['ultima'], 'pagina' => (string)$p->fetchColumn()];
    }
    $st = db()->prepare('SELECT giorno, tipo, SUM(conteggio) n FROM ' . tbl('seo_ai') . ' WHERE giorno >= (CURDATE() - INTERVAL ? DAY) GROUP BY giorno, tipo');
    $st->execute([$giorni - 1]);
    foreach ($st->fetchAll() as $r) $out['serie'][(string)$r['giorno']][$r['tipo']] = (int)$r['n'];
    return $out;
}
