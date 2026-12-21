# 3.16.0, la demo: la voce del CHANGELOG e la riga delle novità

## Voce per `cms/CHANGELOG.md`

### La demo: provalo senza installarlo

- Una riga nel `config.local.php`, `define('CMS_DEMO', true);`, fa di un'installazione la demo pubblica di plumeCMS. Senza la riga il
  sito resta identico al byte.
- Nella pagina di accesso del pannello c'è il pulsante "Entra nella demo": si entra come utente `demo`, amministratore, senza password
  da mostrare, con il gettone del modulo, il controllo dell'origine e al massimo 20 entrate ogni 10 minuti per indirizzo.
  `login.php?demo=1` mostra il pulsante pronto (mai un ingresso con un semplice indirizzo).
- In cima al pannello una barra dice "Sei nella demo di plumeCMS: puoi cambiare tutto, si azzera da sola alle HH:MM", con il conto
  alla rovescia e "Scarica plumeCMS". Sul sito pubblico una barra sottile dice che è il sito di prova; ogni risposta ha
  `X-Robots-Tag: noindex, nofollow`, ogni pagina il meta robots noindex, `robots.txt` è chiuso a tutti.
- Per chi entra con il pulsante sono spente, sul server: aggiornamenti e Installa ora, cambio del database, SQL in sola lettura, copia
  del sito e ripristino, Elimina tutte le personalizzazioni, utenti e password, secondo fattore, caricamento e cancellazione dei temi,
  moduli personalizzati, Hubble, chiavi API e avvisi verso altri programmi, licenze, sicurezza, Controlla il server, consegna delle
  email, posta, indirizzo del sito, collegamenti con Google, Bing e IndexNow, servizio di AI, Download, Pulizia, gli addon AI collegate
  e Copia altrove. Il messaggio: "Nella demo questa funzione è spenta: nel tuo sito funziona". Si caricano solo immagini fino a 2 MB.
- Nella demo nessuna email parte e nessuna chiamata verso servizi esterni parte, per nessuno: le email finiscono solo nel registro
  della posta. Gli aggiornamenti automatici e le pagine pronte sono spenti.
- Ogni ora la demo torna come nuova: database e immagini tornano come nello stato fissato (Impostazioni > Demo, "Fissa lo stato", solo
  per chi entra con la password vera), con il ripristino sicuro delle copie (tabelle di appoggio e uno scambio solo: il sito risponde
  sempre). Parte dal cron della newsletter, dalle visite e dal pannello; dopo, chi era dentro rientra con il pulsante.
- Sito di plumeCMS: la pagina "Prova la demo" e il pulsante "Prova la demo" in Scarica e in Installazione.
- Manuale generale capitolo 62, manuale tecnico capitolo 105, `prove/prova-3160-demo.js` (95), gruppo 116 degli attacchi (45).

## Riga proposta per `NOVITA` (pagina Scarica)

Prova plumeCMS senza installarlo: la demo con il pannello vero, che torna come nuova ogni ora
