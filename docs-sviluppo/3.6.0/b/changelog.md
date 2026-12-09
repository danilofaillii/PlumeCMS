- **Collegare altri programmi** (Impostazioni > Collegamenti, solo amministratore): chiavi API con i permessi (Contatti: scrivi, Contatti:
  leggi, Ordini: leggi), mostrate una volta sola e salvate solo come impronta, revoca immediata, "ultima volta usata"; 120 chiamate al minuto
  per chiave, indirizzo fermato per 10 minuti dopo 30 chiavi sbagliate.
- **API dei contatti** (`/api/contatti.php`): crea o aggiorna un contatto per email con nome, cognome, attributi, liste, tag da aggiungere e
  da togliere e il consenso con data e fonte; legge un contatto per email. Niente doppioni, la lista nera non si riscrive mai, senza
  consenso il contatto entra solo nel CRM; i tag fanno partire "Riceve un tag". Errori in parole, in JSON.
- **Webhook firmati in coda** per chi li userà (`integrazioni_webhook_accoda()`): firma `sha256` di "tempo.corpo", stesso `X-Plume-Id` a ogni
  tentativo, nuovi tentativi dopo 1, 5, 15 e 60 minuti, 6 e 24 ore, Riprova a mano; solo https e mai indirizzi interni. Il passo Webhook delle
  automazioni manda anche `X-Plume-Evento`, `X-Plume-Tempo` e `X-Plume-Id` (la firma resta quella di prima).
- **Registro delle integrazioni** (Impostazioni, solo amministratore): chiamate ricevute e webhook inviati per 90 giorni, con filtri e
  Riprova; mai chiavi né segreti; si pulisce dal giro quotidiano.
- **Il foglio dei colori** `/tema/colori.css`: i colori, i caratteri e gli angoli di Stile del sito come variabili CSS (`--plume-colore-...`),
  da usare in un'app esterna; memoria di 5 minuti, aperto a ogni sito. Nginx: riga nuova nell'esempio.
- **Corsi 1.2.0**: un tag facoltativo a chi finisce il corso (una volta sola) e l'innesco "Completa un corso" nelle automazioni, con il
  corso facoltativo.
- Manuale sicurezza, capitolo 58 "Collegare altri programmi"; manuale marketing, capitolo 38 (il tag dei corsi).
