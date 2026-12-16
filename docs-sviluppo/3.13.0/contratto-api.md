# Spazi dei professionisti: il contratto delle chiamate (plumeCMS 3.13.0, aggiornato alla 3.14.0)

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
- `vai`: `""` (l'inizio dello spazio), `"nuova-email"`, `"modelli"`, `"periodiche"` (le email programmate e, dalla 3.14.0, in cima quelle che si ripetono), `"statistiche"`.
- Con `"nuova-email"` e `destinatari` lo spazio apre una email già indirizzata a quelle persone (al massimo 200). Valgono solo le email
  che sono già contatti di quello spazio; le altre tornano in `scartati`.
- Dentro, lo spazio resta aperto fino a 8 ore, 2 se il professionista non fa niente. Poi serve un link nuovo.
- 404 se lo spazio non c'è, 409 se è chiuso.

## 5. Limiti

Li sceglie l'amministratore del sito nella pagina Spazi dei professionisti: di partenza 200 spazi, 2000 contatti per spazio, 300 email
all'ora per spazio (oltre, le email aspettano l'ora dopo) e, dalla 3.14.0, un limite di email al mese (di partenza nessuno). Dalla 3.14.0
l'amministratore può dare a uno spazio limiti suoi (contatti, all'ora, al mese); vuoto = quelli del sito. Gli spazi non dipendono dalla
licenza di plumeCMS.

| Caso | Risposta |
|---|---|
| uno spazio in più del limite degli spazi | 422, con la frase |
| un contatto in più in uno spazio pieno | 409, `"errore": "Questo spazio ha già 2000 contatti: è il massimo scelto dal sito. Cancella quelli che non servono più, o chiedi al sito di alzare il limite."` (il numero è quello dello spazio) |
| molte chiamate insieme sullo stesso spazio | 409, `"errore": "Lo spazio sta registrando altri contatti in questo momento: riprova fra qualche secondo."`: si ripete la chiamata dopo qualche secondo |
| email oltre il limite dell'ora o del mese | nessun errore: le email restano in coda e partono quando il limite lo permette, senza perderne nessuna |

Il professionista vede nello spazio quanto ha usato e quanto gli resta ("Hai 120 contatti su 2000", "Questo mese 340 email su 1000").

## 6. Avvisi verso l'altro programma (dalla 3.14.0)

L'amministratore del sito mette l'indirizzo dell'altro programma in Impostazioni > Collegamenti, riquadro Avvisa altri programmi, e sceglie gli eventi. Ogni avviso
è un POST JSON firmato come gli altri avvisi del sito (intestazione `X-Plume-Firma`, segreto `plume_...` mostrato una volta; `X-Plume-Id`
diverso per ogni avviso, da usare per non contarne due volte uno ripetuto). Se l'altro programma non risponde 2xx, il sito riprova più tardi.

In ogni avviso `proprietario` è la chiave dello spazio (`"studio-faro"`) oppure `"sito"` per i contatti e le campagne del sito. Un avviso porta
solo i dati di quel proprietario: mai attributi, tag o altri contatti.

| Evento | Quando |
|---|---|
| `contatto.disiscritto` | la persona è uscita dalle email di quel proprietario (`motivo` dice come, per esempio `unsubscribedViaEmail`) |
| `contatto.rimbalzato` | l'indirizzo non esiste (rimbalzo definitivo): vale per tutti, arriva un avviso per ogni proprietario che ha quel contatto |
| `contatto.spam` | la persona ha segnato un'email come spam: vale per tutti, un avviso per ogni proprietario |
| `invio.completato` | una campagna (o un giro di una campagna che si ripete) ha finito di partire |

Esempio di `contatto.disiscritto`:

```json
{"evento": "contatto.disiscritto", "proprietario": "studio-faro",
 "contatto": {"email": "anna.neri@esempio.it"}, "motivo": "unsubscribedViaEmail", "data": "2026-12-16T09:00:00+01:00"}
```

Esempio di `invio.completato`:

```json
{"evento": "invio.completato", "proprietario": "studio-faro",
  "campagna": {"id": 42, "nome": "Il promemoria di dicembre", "oggetto": "Il promemoria di Studio Faro"},
  "giro": {"ricorrente_id": 40, "data": "2026-12-16"},
  "numeri": {"mandate": 120, "consegnate": 118, "aperte": 0, "clic": 0, "rimbalzi": 2, "uscite": 0},
  "data": "2026-12-16T09:14:00+01:00"}
```

`giro` è `null` per una campagna che non si ripete. I numeri sono quelli del momento in cui l'invio finisce: aperture e clic crescono dopo e
si leggono nello spazio.

## 7. Cosa fa il professionista dentro lo spazio (dalla 3.14.0)

- **Email che si ripetono**: ogni settimana in un giorno, ogni mese in un giorno o "il primo lunedì", ogni N giorni, con una fine
  facoltativa; si mettono in pausa, si riprendono, si fermano. Ogni giro è un invio a sé con le sue statistiche.
- **Automazione "N giorni dopo una data"**: parte per ogni contatto N giorni dopo (o prima) una data del contatto (per esempio una scadenza
  messa dall'altro programma come attributo), all'ora scelta, una volta per data; se la data cambia, riparte.
- **Tag dall'altro programma**: un tag aggiunto con `POST /api/contatti.php` (campo `tag`, sezione 3) fa partire le automazioni "Riceve un tag" dello spazio.

## 8. Cosa non c'è nella 3.14.0

Nessun limite legato a un piano o a una licenza (solo quelli dell'amministratore), nessun avviso per aperture e clic una per una, nessuna
lettura delle statistiche dall'API: si leggono nello spazio.
