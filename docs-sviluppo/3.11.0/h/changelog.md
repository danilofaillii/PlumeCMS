- **I moduli personalizzati dei siti in Hubble** (richiesta di Danilo: "anche in hubble sia evidenziata la presenza di moduli nel sito").
  Il rapporto che il sito manda alla console ha una voce nuova `moduli`: quanti moduli personalizzati ha, i primi 20 con nome, nome leggibile,
  versione, acceso o fermo, e se la spunta "Aggiorna da solo anche se il sito ha moduli suoi" è accesa; mai percorsi, codice o contenuto dei
  file. Nella console: l'etichetta "Moduli suoi: N" nell'elenco di Sito e nelle tessere di Insieme, il filtro "Con moduli suoi"
  (`?f=moduli`), il riquadro "Moduli personalizzati" nella scheda del sito con cosa significa e cosa fare, il semaforo Aggiornamenti giallo
  "Da aggiornare a X, ha moduli suoi" quando c'è una versione nuova che il sito non installerà da solo (con "Apri il pannello del sito" e
  "Aggiorna comunque"), la riga "Moduli personalizzati" nel rapporto del mese. Il cliente in sola lettura vede tutto senza pulsanti. I siti
  prima della 3.11.0 non mandano la voce: per loro niente cambia. Manuale della sicurezza, capitolo 43 ("I siti con moduli personalizzati",
  schermate `3110-h-elenco.jpg` e `3110-h-scheda.jpg`); manuale tecnico 97; protocollo di Hubble; `prove/prova-3110-h.js` (60), gruppo di
  attacchi 111 (`prove/attacchi-3110-h.js`, 41).
