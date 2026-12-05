### I widget per vendere

- **Gruppo Vendere nell'editor, nove widget**, ognuno con un esempio pronto nella tela, Stile e Avanzate come gli altri, a posto al
  telefono e da tastiera, colori del tema:
  - **Preventivo veloce**: domande una alla volta (scelta, più scelte, numero, sì/no) con prezzi fissi, da... a... o che
    moltiplicano; prezzo indicativo mentre si risponde; la richiesta arriva in Invii dei form con le risposte e il prezzo rifatto dal
    sito.
  - **Prezzi mensili e annuali**: le carte dei prezzi con l'interruttore Mensile/Annuale e il risparmio calcolato; dati per Google con
    le offerte al mese e all'anno.
  - **Configuratore**: opzioni con sovrapprezzo, foto e disponibilità, prezzo che cambia, richiesta della configurazione; con la Vetrina
    le varianti vere del prodotto e "Aggiungi al carrello".
  - **Calcolatore**: rata, metri, risparmio, dosi o una formula libera (se, min, max, arrotonda, percentuali), calcolata con un
    valutatore del sito, mai con codice eseguito; uguale nel browser e senza JavaScript.
  - **Trova il servizio giusto**: tre o quattro domande che portano al servizio adatto; con le Statistiche, il conteggio dei risultati
    senza dati delle persone.
  - **Buono regalo**: importi a scelta o libero, messaggio e anteprima della carta; in **Newsletter e form > Buoni regalo** (pagina
    nuova, solo amministratore) "Segna pagato e genera" crea il codice e manda l'email con il buono da stampare; "Usa un buono" lo scala
    tutto o in parte. Il pagamento avviene fuori dal sito.
  - **Spesso scelti insieme**: due, tre o quattro prodotti della Vetrina con il totale e "Aggiungi tutti al carrello".
  - **Scarica in cambio dell'email**: un Download riservato dopo la doppia conferma, con l'iscrizione alla lista scelta.
  - **Pulsante di pagamento**: "Paga con PayPal" con il link PayPal.me o il pagamento classico con il conto (importo fisso o scritto
    da chi paga, valuta, quantità, pagine di ritorno); nessuno script di terzi; conto, link e importo li cambia solo l'amministratore. Il
    sito non riceve la conferma del pagamento: arriva da PayPal.
- Le configurazioni dei widget viaggiano firmate e il sito rifà sempre i conti: prezzi cambiati nella pagina, configurazioni manomesse
  o scadute, risposte inventate, invii da un altro sito non passano. Indirizzo nuovo `api/vendere.php`.
- Tabelle nuove, nate al primo uso: `vendere_buoni`, `vendere_limiti`, `vendere_trova`. Tre form di appoggio (spenti) per le
  richieste: Preventivi veloci, Richieste di configurazione, Buoni regalo.
- La CSP delle pagine con il pulsante di pagamento classico permette l'invio del form verso PayPal (`form-action`), solo lì.
- Prove: `prove/prova-300-vendere.js` (74 controlli in radice e in cartella, 75 con le schermate), attacchi gruppo 91
  (`prove/attacchi-300-vendere.js`, 31 controlli), aiuti `prove/vendere300-cli.php`. Manuale d'uso: capitolo dei widget per vendere con
  13 schermate. Manuale tecnico: capitolo dei widget per vendere.
