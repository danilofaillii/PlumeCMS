## prova-hubble-340.js (3.4.0, console Hubble: i due modi Insieme e Sito)
1. La console preparata come per prova-hubble-253.js (sito installato dallo zip `hubble.plumecms-3.4.0.zip`, addon acceso,
   `CMS_HUBBLE_CONSOLE_PROVA`, `CMS_HUBBLE_LOCALE` con quattro indirizzi, `CMS_HUBBLE_HTTP`, `CMS_HUBBLE_CERT_HOST`). Meglio con
   `CMS_AGGIORNAMENTI_URL` verso una porta chiusa (`php prove/hubble-console-cli.php <cartella> config CMS_AGGIORNAMENTI_URL http://127.0.0.1:<porta chiusa>`):
   le versioni di arrivo sono quelle dei rapporti seminati (2.53.0) e i conti non cambiano quando esce una versione nuova.
2. `AXE=<axe.min.js> node prove/prova-hubble-340.js <base> <cartella CMS>`: semina 14 siti per un tecnico (`semina-riepilogo`) e 14 per
   un altro (nomi "Palestra Nord ..."), un cliente invitato su due siti. Insieme (numeri, barre dei controlli contro i pallini delle
   tessere, ordine, Andamento), Sito (elenco, caselle e conferma, scheda senza ricaricare, striscia, Cosa fare, azioni, cronologia),
   tasti J, K, 1-6, /, G, senza JavaScript, frammento (anche di un sito di altri: 404), Ctrl+K (siti di altri assenti, aggiorna con la
   conferma, aggiorna tutti, frecce, Tab, Esc), cliente, sito oltre il limite, telefono 390 px, axe-core nella console con il tema di
   partenza e con Aria, Bottega, Cosmo, Giallo, Inverno (il tema si scrive in `hc_account.tema`). Atteso 96 su 96. `FOTO=<cartella>`
   salva le schermate. Lascia dati di prova (@hubble-340.it). axe controlla solo `.hc-pagina`: la testata del sito della console non è
   della console (con alcuni temi il nome del sito in testata ha un contrasto basso, da prima).
3. Gli attacchi: `prove/attacchi-340-h.js` (firma come gli altri gruppi: `{ browser, BASE, DIR, ok }`), solo su una console 3.4.0
   (altrove si salta da solo). Account @hubble-attacco340h.it, tolti all'inizio e alla fine.
4. `prova-hubble-253.js` dalla 3.4.0 cerca "I tuoi siti, insieme", la voce Sito e apre "Andamento" prima di guardare i grafici.
5. Le altre prove della console adattate alla 3.4.0 (cercano le voci nuove dell'elenco e la scheda, non più i semafori e le voci dei
   problemi nell'elenco): `prova-hubble-console.js` (i pallini al posto dei semafori nell'elenco, `.hc-voce-nome`, il blocco JSON della
   barra dei comandi escluso dalla ricerca di script in linea, il cliente senza pulsanti nella scheda), `prova-hubble-245.js` (pallini e
   bordo nell'elenco, ordine rossi gialli verdi, la striscia prima dell'elenco completo nei dettagli), `prova-hubble-246.js` (il sito oltre il
   limite: link `.hc-voce-nome` e `a.hc-url`, la riga del rinnovo nella voce, `.hc-pl`), `prova-hubble-2531.js` (apre "Andamento", guarda la
   scheda e non l'elenco), `prova-hubble-262.js` (le etichette in testa ai dettagli della scheda). `prova-hubble-mensile.js` non cambia.
   `prova-hubble-247.js` non riguarda le pagine della console (zip e lato sito) e non è rifatta.
