### I dati dell'attività e gli obblighi di legge (pacchetto B)

Dai due rapporti di analisi: nei siti di un'attività mancavano in ogni pagina la ragione sociale, la Partita IVA e l'indirizzo, il link
all'informativa sui cookie, telefoni ed email cliccabili, e i dati per Google erano poveri.

- **Impostazioni > Dati dell'attività** (solo amministratore): una pagina per ragione sociale, Partita IVA, codice fiscale, REA, PEC,
  indirizzo, telefono, email, link alla scheda sulla mappa, pagamenti, fascia di prezzo, prenotazioni, pagine privacy e cookie. Niente
  doppioni: nome, ragione sociale e Partita IVA sono quelli di SEO e AEO (Chi sei sul web), indirizzo e contatti quelli della sede
  principale (scrivendo la città, se la sede non c'è, la crea). Il riquadro "Cosa manca e cosa non torna" dice cosa manca, se il nome nei
  dati per Google è quello del titolo della home e se i social del sito coincidono con quelli dei dati per Google, con un pulsante per
  sistemare. Un campo sbagliato resta segnato con la spiegazione, gli altri si salvano.
- **Una riga in fondo a ogni pagina**, sotto il footer e prima della firma: ragione sociale, Partita IVA, REA, indirizzo, telefono
  (`tel:`), email (`mailto:`), PEC, "Dove siamo", Privacy, Cookie. Accesa di partenza, i campi vuoti non escono, si spegne dalla pagina.
  Colori del tema, dentro un `<address>`, link alti almeno 24 px, va a capo al telefono. Non ripete quello che il footer mostra già.
- **Informativa sui cookie in bozza**: un pulsante crea la pagina con un testo di partenza (cookie tecnici, `plume_rifiuta`, banner,
  statistiche anonime, servizi esterni collegati, parti "Da completare"). Il link "Cookie" esce quando è pubblicata.
- **Dati per Google più completi**: con la sede principale indirizzo con CAP e città, coordinate, orari, telefono, email, mappa, fascia
  di prezzo; sempre pagamenti accettati, prenotazioni (ristorazione), codice fiscale se diverso, social mostrati nel sito uniti ai profili.
  Senza sede, senza dati nuovi e senza social nel footer il JSON-LD resta identico al byte.
- **Siti aggiornati**: con Partita IVA o indirizzo già scritti in SEO e AEO la riga compare da sola; altrimenti il sito resta identico e
  la dashboard chiede "Completa i dati dell'attività: la legge chiede la partita IVA in ogni pagina" (la spunta "Questo sito non è di
  un'attività" toglie la richiesta).
- Manuale d'uso: capitolo nuovo con 7 schermate. Manuale tecnico: capitolo nuovo. Prove: `prove/prova-310-attivita.js` (64),
  `prove/attacchi-310-attivita.js` (gruppo 96, 45).
