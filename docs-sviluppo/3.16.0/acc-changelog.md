# 3.16.0, parte "accessibilità": testi da unire

## Voce per `cms/CHANGELOG.md`

### Accessibilità controllata e dichiarata dal sito

- **Impostazioni > Accessibilità** (solo amministratore): il sito controlla pagine e articoli pubblicati, header, footer, popup e form
  come li vede chi visita: immagini senza testo alternativo o con il nome del file, campi senza etichetta, titolo principale che manca o
  è doppio, livelli dei titoli saltati, link e pulsanti senza testo, link "clicca qui", stesso testo per link diversi, testo poco
  leggibile sul suo fondo, lingua della pagina, colori del sito sotto il contrasto minimo, video senza sottotitoli, riquadri incorporati
  senza titolo, tabelle senza intestazioni. Per ogni problema: dove (pagina e widget), cosa vuol dire, come si sistema e il pulsante
  "Apri nell'editor sul widget", che apre l'editor con quel widget già scelto.
- Punteggio per pagina e totale, con lo storico. Il controllo va a pezzi (anche su siti con centinaia di pagine) e riprende dal punto dove
  si era fermato.
- Una volta a settimana il sito si controlla da solo dal giro quotidiano (spegnibile); se l'accessibilità peggiora lo dice il riquadro
  "Accessibilità" della bacheca.
- **Dichiarazione di accessibilità**: una scheda guidata (chi firma, stato di conformità suggerito dai controlli ma scelto da te, contenuti
  non accessibili e alternative, email, telefono o form per le segnalazioni, giorni per rispondere) crea la pagina `/accessibilita/` in
  bozza, sul modello europeo, da rileggere nell'editor e pubblicare. "Aggiorna la dichiarazione" la rifà con un pulsante; la versione di
  prima resta fra le versioni dell'editor. Dice che i controlli automatici non coprono tutti i criteri delle WCAG 2.1 AA e non promette il
  rispetto della legge.
- Con la dichiarazione pubblicata, in fondo a ogni pagina compare il link "Accessibilità". Senza, il sito resta identico.
- **Rapporto per il cliente**, da stampare o salvare in PDF: nome e logo del sito, punteggio, andamento nel tempo, problemi per tipo,
  sistemati dall'ultimo controllo e ancora da sistemare.
- Manuale generale, capitolo 64. Manuale tecnico, capitolo 107. Prove: `prove/prova-3160-acc.js`, gruppo 118 degli attacchi.

## Riga per `NOVITA` (sito di plumeCMS)

Il sito controlla la sua accessibilità e prepara la dichiarazione

## Frase proposta per la fascia "Il sito si corregge" (`#si-corregge`) della pagina Funzionalità

Una volta a settimana controlla anche l'accessibilità di ogni pagina, ti porta sul widget da sistemare e prepara la dichiarazione di
accessibilità da pubblicare.
