- `prova-360-b.js <base> <cartella del CMS> [utente] [password] [porta del finto]`: chiavi API (creazione, una volta sola, revoca, permessi),
  API dei contatti (nuovo con e senza consenso, aggiornamento senza doppioni, lista nera, tag e "Riceve un tag" con un passo Webhook, lettura,
  errori in parole), limite delle chiamate, coda dei webhook (firma, stesso id, tentativi, rimandi non seguiti, indirizzi interni rifiutati,
  Riprova), pagina del registro con i filtri, `/tema/colori.css` (intestazioni, 304, CORS, cambia con Stile del sito), corsi (tag a fine corso
  una volta sola, innesco "Completa un corso"), telefono a 390 px. 73 controlli. Accende da sé `integrazioni-finto.php` sulla porta del finto
  (di partenza 9736) e scrive `CMS_WEBHOOK_LOCALE` nel config con `integrazioni-cli.php locale`. Radice e cartella.
- `attacchi-360-b.js <base> <utente> <password>` (gruppo 106, 66 attacchi; `CMS_DIR` per la cartella del CMS): chiavi false, revocate, di
  altri permessi, nell'indirizzo; 30 chiavi sbagliate e raffica oltre 120 al minuto; metodi sbagliati; corpi enormi, rotti, a elenco,
  annidati, email con a capo o SQL; codice nei nomi, attributi e tag; lista nera; webhook verso indirizzi interni, http, porte, credenziali
  e schemi strani; segreti e chiavi mai nel registro né nella pagina; pannello per il redattore, senza accesso e senza CSRF; colori.css senza
  testo iniettato; tag dei corsi con codice. Da solo o come gruppo di `tools/sicurezza-prova.js`.
- `integrazioni-finto.php` (ricevitore finto dei webhook: `/ok`, `/errore`, `/rimanda`, `/lento`, `/poi-ok/<n>`, controlla la firma con il
  segreto di prova, `/registro`, `/svuota`; `FINTO_DIR` per i file) e `integrazioni-cli.php` (comandi per le prove: chiavi, coda, registro,
  contatti, corsi).
