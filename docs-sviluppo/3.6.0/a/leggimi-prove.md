### 3.6.0, costruttore A: la Vetrina (codice prodotto, senza consegna, fattura alle aziende, webhook, innesco, carta)

**`prova-360-a.js`** (78 controlli), su un sito col kit Attività appena installato (radice o cartella):

```
node prove/prova-360-a.js <base> <cartella CMS> <porta stripe> <porta ricevitore> <porta smtp> <cartella posta> [utente] [password]
```

Prima, sullo stesso computer:

- `STRIPE_FINTO_SEGRETO=whsec_ProvaFintaDelNegozio360 STRIPE_FINTO_WEBHOOK=<base>/negozio/stripe/ php -S 127.0.0.1:<porta stripe> prove/stripe-finto.php`
  (il finto Stripe: crea le sessioni, mostra la pagina di pagamento con Paga e Annulla, manda gli eventi firmati al sito;
  `POST /rimborsa/<sessione>[?parziale=1]`, `POST /rimanda/<sessione>`, `GET /sessioni`; stato in `/tmp/stripe-finto-<porta>.json`);
- `php -S 127.0.0.1:<porta ricevitore> prove/ricevi-finto-360a.php` (il programma che riceve i webhook: verifica la firma con i
  segreti che la prova scrive in `/tmp/ricevi-finto-<porta>.segreti`, segna i doppioni per X-Plume-Id; `GET /giu` e `/su`
  per fingere di non rispondere, `/svuota`, `/elenco`);
- `python3 -I prove/smtp-finto.py <porta smtp> <cartella posta>`;
- nel `config.local.php` del sito: `define('CMS_STRIPE_API_PROVA', 'http://127.0.0.1:<porta stripe>');`,
  `define('CMS_WEBHOOK_LOCALE', '127.0.0.1:<porta ricevitore>');` e `define('CMS_AGGIORNAMENTI_HTTP_PROVA', true);` (l'origine
  http del finto Stripe in form-action);
- le funzioni delle integrazioni del costruttore B (`integrazioni_webhook_accoda()`, `integrazioni_registra()`): finché non sono
  nel CMS, la loro copia di prova in `includes/integrazioni.php` del sito installato (il comando `giro` di `vetrina360-cli.php`
  rimanda i webhook in coda solo con quella copia; con le funzioni vere di B il controllo del nuovo tentativo va adattato al
  suo giro di `cron_spesso`).

`prove/vetrina360-cli.php <cartella CMS> <comando>` aiuta prova e attacchi (ordini, stati, iscritti, automazioni con l'innesco,
cammini, coda, firma alla Stripe, impostazioni, prodotti, redattore di prova). La prova lascia sul sito prodotti e ordini: va
lanciata su un sito nuovo (rilanciata sullo stesso sito, i codici prodotto ci sono già).

**`attacchi-360-a.js`** (gruppo 105, 77 attacchi), agganciato in `tools/sicurezza-prova.js` con
`require('../prove/attacchi-360-a.js')({ browser, BASE, DIR, ok })`. Si prepara da sé (accende la Vetrina, chiavi di prova,
`CMS_WEBHOOK_LOCALE` a `127.0.0.1:9719`, un amministratore e un redattore suoi) e alla fine toglie quello che ha messo (utenti,
webhook, automazione, carta spenta, `CMS_WEBHOOK_LOCALE` vuoto). Si può rilanciare sullo stesso sito.

Schermate del manuale: `node docs-sviluppo/3.6.0/schermate-360-a.js <base> <cartella CMS> <porta ricevitore> [uscita]` su un sito
col kit appena installato, con lo stesso config della prova.
