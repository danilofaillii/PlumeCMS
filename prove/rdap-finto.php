<?php
/**
 * Un registro dei domini finto per le prove della scadenza del dominio di Hubble (2.60.0, mai nel prodotto).
 * uso: php -S 127.0.0.1:<porta> prove/rdap-finto.php
 *   /dns.json                    l'elenco dei servizi come quello di IANA (RFC 9224):
 *                                  .prova  -> questo server (/rdap/)
 *                                  .giro   -> questo server, che rimanda (/rimanda/) a 127.0.0.1:<porta + 1>
 *                                  .altra  -> 127.0.0.1:<porta + 1> (non fra gli indirizzi ammessi della prova)
 *                                  .interno -> http://10.0.0.1/rdap/ e https://192.168.1.1/rdap/ (reti interne)
 *                                  .locale -> https://localhost/rdap/
 *   /rdap/domain/g<N>.prova      un dominio che scade fra N giorni (gm<N>: scaduto da N giorni)
 *   /rdap/domain/senza.prova     un dominio senza la data di scadenza
 *   /rdap/domain/grande.prova    una risposta di 2 MB
 *   /rdap/domain/strano.prova    una risposta che non è JSON
 *   /rdap/domain/<altro>         404, come un registro che non conosce il nome
 *   /conta                       quante richieste ha ricevuto (per vedere che una pagina della console non chiama il registro)
 */
$porta = (int)($_SERVER['SERVER_PORT'] ?? 0);
$base = 'http://127.0.0.1:' . $porta;
$u = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$conta = sys_get_temp_dir() . '/rdap-finto-' . $porta . '.txt';
if ($u !== '/conta') @file_put_contents($conta, (string)((int)@file_get_contents($conta) + 1));
$json = function (int $codice, $dati): never {
    http_response_code($codice);
    header('Content-Type: application/rdap+json');
    echo is_string($dati) ? $dati : json_encode($dati, JSON_UNESCAPED_SLASHES);
    exit;
};
if ($u === '/conta') { echo (int)@file_get_contents($conta); exit; }
if ($u === '/dns.json') {
    $json(200, ['version' => '1.0', 'publication' => gmdate('Y-m-d\TH:i:s\Z'), 'services' => [
        [['prova'], [$base . '/rdap/']],
        [['giro'], [$base . '/rimanda/']],
        [['altra'], ['http://127.0.0.1:' . ($porta + 1) . '/rdap/']],
        [['interno'], ['http://10.0.0.1/rdap/', 'https://192.168.1.1/rdap/']],
        [['locale'], ['https://localhost/rdap/']],
        [['javascript'], ['javascript:alert(1)']],
    ]]);
}
if (preg_match('~^/rimanda/(.*)$~', $u, $m)) {
    header('Location: http://127.0.0.1:' . ($porta + 1) . '/rdap/' . $m[1]);
    http_response_code(302);
    exit;
}
if (preg_match('~^/rdap/domain/([a-z0-9.-]+)$~', $u, $m)) {
    $n = $m[1];
    if (preg_match('/^g(m?)(\d{1,4})\.prova$/', $n, $g)) {
        $giorni = (int)$g[2] * ($g[1] === 'm' ? -1 : 1);
        $json(200, ['objectClassName' => 'domain', 'ldhName' => $n, 'events' => [
            ['eventAction' => 'registration', 'eventDate' => gmdate('Y-m-d\TH:i:s\Z', time() - 400 * 86400)],
            ['eventAction' => 'expiration', 'eventDate' => gmdate('Y-m-d\TH:i:s\Z', time() + $giorni * 86400 + 3600)],
        ]]);
    }
    if ($n === 'senza.prova') $json(200, ['objectClassName' => 'domain', 'ldhName' => $n, 'events' => [['eventAction' => 'registration', 'eventDate' => '2020-01-01T00:00:00Z']]]);
    if ($n === 'grande.prova') $json(200, '{"objectClassName":"domain","x":"' . str_repeat('a', 2 * 1048576) . '"}');
    if ($n === 'strano.prova') { http_response_code(200); echo '<html>non json</html>'; exit; }
    $json(404, ['errorCode' => 404, 'title' => 'non trovato']);
}
http_response_code(404);
echo 'non trovato';
