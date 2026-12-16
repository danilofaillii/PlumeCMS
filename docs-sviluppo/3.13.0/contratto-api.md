# Spazi dei professionisti: il contratto delle chiamate (plumeCMS 3.13.0)

Per chi scrive l'altro programma (il gestionale che segue i professionisti). Il sito ha l'addon **Spazi dei professionisti** acceso e
una chiave di Impostazioni > Collegamenti. Tutto viaggia in HTTPS con l'intestazione `Authorization: Bearer <chiave>` e corpi JSON in
UTF-8. Le risposte sono sempre JSON: `{"ok": true, ...}` oppure `{"ok": false, "errore": "frase da mostrare"}`.

Negli esempi `https://sito.esempio` è l'indirizzo del sito (con la sua cartella, se il CMS sta in una cartella) e `plk_prova...` una
chiave finta: al suo posto va quella vera, che il sito mostra una volta sola.

## Permessi della chiave

| Permesso | Serve per |
|---|---|
| Spazi: scrivi | creare, aggiornare e chiudere gli spazi; aprire l'accesso di un professionista |
| Contatti: scrivi | mettere, aggiornare e cancellare i contatti di uno spazio |
| Contatti: leggi | leggere un contatto e sapere se riceve |

## Codici di risposta

| Codice | Quando |
|---|---|
| 200 | tutto bene (aggiornato) |
| 201 | creato |
| 401 | chiave mancante o non valida |
| 403 | la chiave non ha il permesso |
| 404 | lo spazio (o il contatto) non c'è |
| 405 | metodo non ammesso |
| 400 | JSON non leggibile, o GET senza `controllo=1` |
| 409 | addon spento, spazio chiuso, spazio pieno (contatti oltre il limite) |
| 413 | corpo oltre 32 KB |
| 422 | dati non validi, o spazi oltre il limite del sito (la frase dice quale) |
| 429 | troppe chiamate con la stessa chiave in poco tempo |

## 1. Il sito risponde?

```
curl -s https://sito.esempio/api/spazi.php?controllo=1 \
  -H "Authorization: Bearer plk_prova..."
```

Risposta: `{"ok": true, "versione": "3.13.0"}`. Con l'addon spento: 409 per una chiave vera del sito, 401 senza chiave o con una sbagliata.

## 2. Creare o aggiornare uno spazio

Un professionista dell'altro programma diventa uno spazio. La `chiave` la sceglie l'altro programma (da 1 a 60 caratteri fra minuscole, cifre,
punto, trattino e trattino basso) e non cambia più: è l'identificativo di tutte le chiamate dopo. Chiamarla di nuovo aggiorna nome, tipo, email e stato.

```
curl -s -X POST https://sito.esempio/api/spazi.php \
  -H "Authorization: Bearer plk_prova..." -H "Content-Type: application/json" \
  -d '{"proprietario": {"chiave": "studio-faro", "tipo": "commercialista",
       "nome": "Studio Faro", "email": "faro@esempio.it", "attivo": true}}'
```

Risposta: `201 {"ok": true, "spazio_id": "studio-faro", "creato": true, "attivo": true}` (poi 200 con `"creato": false`).

- `nome`: diventa il nome del mittente delle email; l'indirizzo resta quello del sito, le risposte vanno a `email` (Reply-To).
- `"attivo": false` chiude lo spazio: chi è dentro esce, le email programmate non partono, niente link d'accesso. I contatti restano.
  `"attivo": true` lo riapre.

## 3. I contatti di uno spazio

La stessa API dei contatti del sito (`/api/contatti.php`, dalla 3.6.0) con il campo `proprietario`. La stessa email può stare nel sito e in
più spazi: è una persona diversa per ognuno, con i suoi tag e la sua uscita.

```
curl -s -X POST https://sito.esempio/api/contatti.php \
  -H "Authorization: Bearer plk_prova..." -H "Content-Type: application/json" \
  -d '{"proprietario": "studio-faro", "email": "anna.neri@esempio.it",
       "nome": "Anna", "cognome": "Neri",
       "tag_aggiungi": ["clienti 2026"], "tag_togli": ["prova"],
       "avviso": {"data": "2026-12-01", "fonte": "informativa firmata in studio"}}'
```

Risposta: 201 o 200 con `riceve` (vero o falso) e `perche` (la frase, per esempio "Né iscritto né con un avviso registrato").

- `avviso`: la data (mai nel futuro) e come la persona è stata avvisata; obbligatoria la `fonte`. Con l'avviso la persona riceve le email
  di quello spazio anche senza essersi iscritta. Va solo con un proprietario.
- `consenso` (come per il sito): la persona si è iscritta alle email del professionista.
- Lista nera, indirizzi che rimbalzano e segnalazioni di spam valgono per l'indirizzo in tutto il sito: la persona c'è, ma `riceve` è falso.
- Chi è uscito dalle email di uno spazio non torna dentro con una chiamata: si iscrive di nuovo solo da sé.

Leggere un contatto:

```
curl -s "https://sito.esempio/api/contatti.php?email=anna.neri@esempio.it&proprietario=studio-faro" \
  -H "Authorization: Bearer plk_prova..."
```

Risposta: `{"ok": true, "contatto": {"email": ..., "tag": [...], "avviso": {...}, "riceve": true, "perche": "..."}}`.

Cancellare un contatto di uno spazio (con la sua storia; il sito ricorda l'impronta dell'indirizzo per quello spazio):

```
curl -s -X DELETE "https://sito.esempio/api/contatti.php?email=anna.neri@esempio.it&proprietario=studio-faro" \
  -H "Authorization: Bearer plk_prova..."
```

Senza `proprietario` la cancellazione è rifiutata (422): i contatti del sito si cancellano dal pannello.

## 4. Aprire lo spazio al professionista

Quando il professionista preme, nell'altro programma, il pulsante per scrivere ai suoi: l'altro programma chiede un link e lo apre in una
scheda nuova del browser (mai in un iframe: lo spazio non si lascia incorniciare).

```
curl -s -X POST "https://sito.esempio/api/spazi.php?accesso=1" \
  -H "Authorization: Bearer plk_prova..." -H "Content-Type: application/json" \
  -d '{"proprietario": "studio-faro", "vai": "nuova-email",
       "destinatari": ["anna.neri@esempio.it", "luca.bianchi@esempio.it"]}'
```

Risposta: `{"ok": true, "url": "https://sito.esempio/spazio/entra/<64 caratteri>/", "scade_tra_secondi": 120, "scartati": []}`.

- Il link vale **una volta sola** e per **2 minuti**: va chiesto al momento del clic, mai prima, mai salvato.
- `vai`: `""` (l'inizio dello spazio), `"nuova-email"`, `"modelli"`, `"periodiche"` (le email programmate), `"statistiche"`.
- Con `"nuova-email"` e `destinatari` lo spazio apre una email già indirizzata a quelle persone (al massimo 200). Valgono solo le email
  che sono già contatti di quello spazio; le altre tornano in `scartati`.
- Dentro, lo spazio resta aperto fino a 8 ore, 2 se il professionista non fa niente. Poi serve un link nuovo.
- 404 se lo spazio non c'è, 409 se è chiuso.

## 5. Limiti

Li sceglie l'amministratore del sito nella pagina Spazi dei professionisti: di partenza 200 spazi, 2000 contatti per spazio, 300 email
all'ora per spazio (oltre, le email aspettano l'ora dopo). Uno spazio in più del limite: 422; un contatto in più in uno spazio pieno: 409, con la frase.

## 6. Cosa non c'è nella 3.13.0

Nessun avviso in uscita (webhook) per gli spazi, nessuna campagna ricorrente, nessun innesco "N giorni dopo una data" del contatto, nessun
limite diverso per piano: sono proposte per la 3.14.0.
