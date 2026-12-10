# I webhook di plumeCMS: come li riceve un altro programma (3.6.0)

Questo documento è per chi costruisce il programma che **riceve** gli avvisi di un sito fatto con plumeCMS (un'app esterna, un
gestionale, un servizio di automazione). Il motore sta in `cms/includes/integrazioni.php` (manuale tecnico, capitolo 91).

## Che cosa arriva

Una richiesta **POST** all'indirizzo che il sito conosce (solo `https://`, porta 443, mai indirizzi interni), con un corpo JSON
(`Content-Type: application/json; charset=utf-8`, caratteri non ASCII scritti come `\uXXXX`) e queste intestazioni:

| Intestazione | Che cosa è |
|---|---|
| `X-Plume-Evento` | il nome dell'evento, per esempio `ordine.pagato` |
| `X-Plume-Id` | l'identificativo del messaggio: **uguale a ogni nuovo tentativo dello stesso messaggio** |
| `X-Plume-Tempo` | l'ora dell'invio, in secondi dal 1970 (Unix), di questo tentativo |
| `X-Plume-Firma` | `sha256=` seguito dall'HMAC SHA-256 esadecimale di `<X-Plume-Tempo>.<corpo>` con il segreto condiviso |
| `User-Agent` | `plumeCMS/<versione> (webhook)` |

Il segreto lo decidono insieme chi gestisce il sito e chi riceve; il sito lo tiene cifrato e non lo scrive mai nei registri.

## Che cosa deve rispondere

- **Un codice 2xx** (200, 201, 202, 204) entro **5 secondi**: il messaggio è arrivato e non si rimanda più.
- Qualunque altra cosa (4xx, 5xx, nessuna risposta, più di 5 secondi, un rimando 3xx) è un errore: il sito riprova dopo **1, 5,
  15 e 60 minuti, poi dopo 6 e 24 ore** (sette tentativi in tutto). Dopo l'ultimo il messaggio resta "non riuscito" e si riprova
  solo a mano dal pannello (Impostazioni > Registro delle integrazioni, **Riprova**).
- I **rimandi non si seguono mai**: un 301 o un 302 conta come errore.
- Del corpo della risposta il sito legge al massimo 2 KB, solo per scriverne l'inizio nel registro.

Se il lavoro da fare è lungo, rispondi subito 202 e fallo dopo.

## Come si controlla che arrivi davvero dal sito

1. Leggi il corpo **esattamente com'è arrivato** (i byte grezzi, prima di decodificare il JSON).
2. Calcola `sha256=` + HMAC SHA-256 esadecimale di `X-Plume-Tempo + "." + corpo` con il segreto.
3. Confrontalo con `X-Plume-Firma` **a tempo costante** (`hash_equals`, `crypto.timingSafeEqual`).
4. Rifiuta un `X-Plume-Tempo` più vecchio di 5 minuti (o nel futuro di più di 5 minuti): così una richiesta copiata non si può
   rimandare più tardi.
5. Scarta i doppioni con `X-Plume-Id`: se l'hai già lavorato, rispondi 200 senza rifarlo. Un messaggio può arrivare due volte (per
   esempio quando la tua risposta si è persa per strada).

### Esempio in PHP

```php
<?php
$segreto = getenv('PLUME_SEGRETO');                     // lo stesso scritto nel sito
$corpo = file_get_contents('php://input');              // i byte grezzi
$tempo = $_SERVER['HTTP_X_PLUME_TEMPO'] ?? '';
$firma = $_SERVER['HTTP_X_PLUME_FIRMA'] ?? '';
$id    = $_SERVER['HTTP_X_PLUME_ID'] ?? '';
$attesa = 'sha256=' . hash_hmac('sha256', $tempo . '.' . $corpo, $segreto);
if ($tempo === '' || !hash_equals($attesa, $firma) || abs(time() - (int)$tempo) > 300) {
    http_response_code(401);
    exit('firma non valida');
}
if (gia_lavorato($id)) { http_response_code(200); exit('già ricevuto'); }   // la tua tabella degli id visti
$dati = json_decode($corpo, true);
// ... il tuo lavoro con $dati e $_SERVER['HTTP_X_PLUME_EVENTO'] ...
segna_lavorato($id);
http_response_code(200);
echo 'ricevuto';
```

### Esempio in Node.js

```js
const http = require('http');
const crypto = require('crypto');
const SEGRETO = process.env.PLUME_SEGRETO;
const visti = new Set();                                 // in produzione: una tabella

http.createServer((req, res) => {
  const pezzi = [];
  req.on('data', c => pezzi.push(c));
  req.on('end', () => {
    const corpo = Buffer.concat(pezzi);                  // i byte grezzi
    const tempo = req.headers['x-plume-tempo'] || '';
    const firma = Buffer.from(req.headers['x-plume-firma'] || '');
    const attesa = Buffer.from('sha256=' + crypto.createHmac('sha256', SEGRETO).update(tempo + '.').update(corpo).digest('hex'));
    const giusta = firma.length === attesa.length && crypto.timingSafeEqual(firma, attesa);
    if (!tempo || !giusta || Math.abs(Date.now() / 1000 - Number(tempo)) > 300) { res.writeHead(401); return res.end('firma non valida'); }
    const id = req.headers['x-plume-id'];
    if (visti.has(id)) { res.writeHead(200); return res.end('già ricevuto'); }
    const dati = JSON.parse(corpo.toString('utf8'));
    // ... il tuo lavoro con dati e req.headers['x-plume-evento'] ...
    visti.add(id);
    res.writeHead(200); res.end('ricevuto');
  });
}).listen(8080);
```

## Gli avvisi delle automazioni

Il passo **Webhook** delle automazioni (Newsletter > Automazioni) manda dalla 3.6.0 anche `X-Plume-Evento: automazione`,
`X-Plume-Id` (`aut-<automazione>-<passo>-<contatto>-<cammino>`) e `X-Plume-Tempo`. La sua `X-Plume-Firma` resta quella di
sempre (HMAC del solo corpo con la chiave interna del sito), per non cambiare il comportamento dei collegamenti già fatti: chi
riceve non la può controllare, quindi l'indirizzo di un passo Webhook va trattato come segreto (per esempio con un pezzo casuale
nel percorso). Il corpo è `{"evento":"automazione","automazione":{"id","nome"},"passo","contatto":{"id","email","nome","cognome"},"quando"}`.
Le automazioni non riprovano: un invio non riuscito resta nel registro dell'automazione.

## Provare senza un server vero

`prove/integrazioni-finto.php` è un ricevitore finto che fa esattamente i controlli qui sopra e risponde come si chiede
dall'indirizzo (`/ok`, `/errore`, `/rimanda`, `/lento`, `/poi-ok/<n>`); lo usano `prove/prova-360-b.js` e le schermate.

## Dalla 3.7.0: gli avvisi degli addon e l'API degli ordini

Gli avvisi di Impostazioni > Collegamenti > Avvisa altri programmi usano lo stesso protocollo (intestazioni, firma, tentativi),
sul canale `webhook:avvisi`. Il primo evento è `corso.completato` (addon Corsi online), con `X-Plume-Id: corso-<corso>-<membro>`
e il corpo `{evento, corso {id, titolo, slug, tag}, persona {email, nome, membro_id, contatto_id}, certificato {codice, data,
verifica}, completato_il}`. "Manda una prova" manda l'evento `corso.completato.prova` con `"prova": true` e dati inventati.

Chi preferisce chiedere invece di ricevere legge gli ordini con `GET /api/ordini.php` (permesso `ordini:leggi`): gli stessi campi
del campo `ordine` dei webhook. Dettagli nel manuale tecnico, capitolo 93, e nel manuale della sicurezza, capitolo 58.
