### I widget per coinvolgere e navigare

- **Gruppo Coinvolgere nell'editor, dieci widget**, ognuno con un esempio pronto nella tela, Stile e Avanzate come gli altri, a posto
  al telefono e da tastiera, colori del tema, fermi con "meno movimento":
  - **Barra in alto**: uno o più messaggi che girano, link e pulsante, pausa, chiusura ricordata per i giorni scelti (torna se cambi i
    messaggi), date da... a...
  - **Menu grande**: il menu del sito con voci che aprono un pannello largo costruito con l'editor (un popup spento); mouse, clic,
    frecce ed Esc; sotto la larghezza scelta diventa il menu del telefono.
  - **Pannello laterale**: un riquadro che entra da destra o da sinistra con un contenuto costruito con l'editor; si apre dal suo
    pulsante o da qualsiasi link `#pannello-<nome>`; fuoco dentro, Esc, velo; anche senza JavaScript.
  - **Modulo a passi**: un form del sito diviso in passi con la barra, Avanti e Indietro, riepilogo e privacy all'ultimo passo; l'invio
    è quello del form (Invii dei form, avvisi, email di sempre); senza JavaScript il form intero.
  - **Sondaggio rapido**: da due a sei risposte, risultati subito o a sondaggio chiuso, chiusura a una data; un voto al giorno per
    dispositivo con un'impronta che cambia ogni giorno, senza cookie.
  - **Idee votate**: chi visita propone un'idea (email facoltativa, con la privacy; newsletter facoltativa con la doppia conferma) e vota
    le altre; un'idea esce solo dopo l'approvazione; stati In valutazione, In lavorazione, Fatto, Scartata, con la risposta sul sito.
  - **Storie**: foto e video verticali a tutto schermo con le barre del tempo, tocchi, frecce, tieni premuto, Esc; i cerchi visti
    cambiano colore; senza JavaScript una galleria.
  - **Video con capitoli**: video dei Media o di YouTube e Vimeo (caricati solo al clic, senza cookie di terzi), capitoli cliccabili
    con il capitolo attuale, pulsanti che compaiono a un minuto, sottotitoli WebVTT incollati e trascrizione, dati per Google con i
    capitoli (VideoObject con Clip).
  - **Raccolta link**: la pagina della bio dei social (anche a tutta pagina, con il nome in H1), pulsanti grandi con le icone, social,
    clic contati per pulsante senza cookie.
  - **Obiettivo da raggiungere**: una barra con un numero vero (iscritti a una lista, contatti, invii di un form, posti di un evento,
    o a mano), frase con {mancano} {numero} {obiettivo} {unita} {percento}, festa e coriandoli al traguardo.
- **Sondaggi e idee** nel pannello (pagina nuova, solo amministratore): idee da approvare, stato e risposta, eliminazione; voti dei
  sondaggi con CSV e Azzera; clic della Raccolta link per 7, 30, 90 giorni e un anno.
- Le configurazioni dei widget viaggiano firmate: risposte, chiusura, lista e voci non si cambiano dalla pagina. Voti ripetuti,
  idee troppo veloci o da programmi, invii da un altro sito, clic inventati non passano; i CSV non eseguono formule. Indirizzo nuovo
  `api/coinvolgere.php`.
- Tabelle nuove, nate al primo uso: `wc_sondaggi`, `wc_sondaggi_voti`, `wc_idee`, `wc_impronte`, `wc_limiti`, `wc_raccolte`,
  `wc_clic`.
- Prove: `prove/prova-300-coinvolgere.js` (CONTEGGIO_PROVA controlli in radice e in cartella), attacchi gruppo 92
  (`prove/attacchi-300-coinvolgere.js`, CONTEGGIO_ATTACCHI controlli), aiuti `prove/coinvolgere300-cli.php`. Manuale d'uso: capitolo dei
  widget per coinvolgere con CONTEGGIO_SCHERMATE schermate. Manuale tecnico: capitolo dei widget per coinvolgere.
