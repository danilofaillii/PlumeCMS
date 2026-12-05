## prova-300-nucleo.js (3.0.0, le capacità nuove dell'editor)

Quando si vede, testi diversi per chi arriva, dati del sito, sezioni globali, disegni delle schede, prova A/B, Scrivi con l'AI. Nel
browser come una persona: editor, pannello e sito a 1280 e 390 px, tastiera, aspetto chiaro e scuro.

```
node prove/prova-300-nucleo.js <base> <cartella del CMS> [porta del servizio AI finto, 9812]
# in cartella: node prove/prova-300-nucleo.js http://127.0.0.1:9805/test /percorso/del/sito/test
```

- Vuole un sito col **kit Attività** (`prove/prova-kit.js`): Ultimi articoli ha bisogno di articoli pubblicati. Su un sito senza kit
  dà KO, non è un difetto.
- Accende da sola `prove/ai-finto.php` sulla porta data e lo spegne alla fine; scrive `CMS_AI_PROVA` nel `config.local.php` del sito.
- Entra come `prova` / `Collaudo-Officina-2026`; crea il redattore `redattore300` (ruolo `editor`).
- Lascia pagine `p300-*`, modelli "di prova 300" e prove A/B sul sito: si lancia su un sito di prova, mai su quello delle schermate.
- 100 controlli. Fra questi: la home senza segni del nucleo, la sezione globale in tre pagine cambiata una volta, l'inserimento dal
  pannello Sezioni, prima visita e ritorno con e senza consenso, 16 visitatori finti per la prova A/B, i robot non contati, la chiave
  dell'AI mai visibile e cifrata nel database, lo script tolto dalla proposta, il limite di richieste.

## attacchi-300-nucleo.js (gruppo 90 degli attacchi)

Agganciata come gruppo 90 in `tools/sicurezza-prova.js`, oppure da sola:

```
node prove/attacchi-300-nucleo.js <base> <cartella del CMS> [porta del servizio AI finto, 9813]
```

54 attacchi: segnaposti e titoli con HTML, valori di condizioni e testi diversi fuori dalle scelte, sezione globale che punta a un
header, a una scheda, a un id che non c'è, a sé stessa o a una bozza, disegno della scheda che punta a una globale, prova A/B gonfiata
(robot, clic da un altro sito, tipi inventati, chi non ha visto la pagina, prova chiusa, sezione non valida), chiave dell'AI cercata in
pagine, dati dell'editor, risposte e registri, indirizzi pericolosi per il servizio dell'AI, accesso anonimo, redattore che prova le
azioni dell'amministratore. Accende per la durata l'addon Statistiche (per i clic) e lo rimette com'era. Con `SIC_AI_FINTO` si cambia
la porta del servizio finto quando gira dentro la batteria. Alla fine svuotare `<prefisso>sicurezza_tentativi`.

**Attenzione:** la batteria completa oggi si ferma al gruppo 2.50.0 (casella IMAP) anche sulla 2.72.0, quindi i gruppi dopo, il 90
compreso, non partono: il gruppo si prova da solo.

## schermate-300-nucleo.js (le schermate del manuale d'uso)

```
node prove/schermate-300-nucleo.js <base> <cartella del CMS> [cartella di uscita] [porta del servizio AI finto, 9814]
```

Su un sito col kit Attività **appena installato**: prepara da sola gli esempi di Studio Faro e scrive le 12 schermate
`cms/docs/immagini/manuale-uso/300-nucleo-*.jpg` (JPEG qualità 55, 1280x800, circa 800 KB in tutto).

## nucleo-cli.php e ai-finto.php

- `php prove/nucleo-cli.php <cartella CMS> <comando>`: prepara i dati delle prove. Comandi: `pagina`, `modello`, `albero`,
  `modello-albero`, `impostazione`, `sql` (`{p}` = prefisso), `svuota` (pagine pronte), `ab-contatto`, `ab-numeri`, `sede`, `config`,
  `utente`, `addon`. L'elenco con gli argomenti è in testa al file.
- `prove/ai-finto.php`: un servizio di AI finto con i due formati (`/v1/chat/completions` con `Authorization: Bearer`, `/v1/messages`
  con `x-api-key`). Chiave giusta `chiave-di-prova`; scrive l'ultima richiesta in `AI_FINTO_DIR/ultima.json` (senza la chiave); "ERRORE500"
  nel testo risponde 500, "LENTO" aspetta 35 secondi; la proposta contiene apposta uno `<script>`, che il CMS deve togliere. Le prove lo
  accendono da sole.
