<?php
/**
 * Addon CRM (2.56.0): i testi della Guida dell'area dei commerciali (/crm/guida/), tutti qui e solo qui. Richiesta di Danilo
 * (2 dicembre 2026): "un manuale a parte fatto solo di infografiche super efficaci che facciano capire immediatamente cosa fare
 * per fare le attività. Dovranno essere delle schede singole con tutte le info necessarie a fare un'attività." Solo dentro
 * l'area, mai nello zip dei documenti né nel sito di plumeCMS.
 *
 * Una scheda: gruppo, titolo (il risultato), breve (una riga per l'indice), dove (il percorso del menu), icona, parole (per la
 * ricerca), passi (3-5: testo all'imperativo, foto e punto da indicare), dopo (il segno che è andata bene), problemi (1-2: causa
 * e soluzione), collegate. Nei testi *parola* diventa grassetto (il nome di un pulsante o di una voce) e {indirizzo} l'indirizzo
 * dell'area. Le foto sono in assets/guida/<foto>.jpg; i punti (dove sta il pulsante, in percentuale della foto) li scrive
 * tools/guida-crm-schermate.js in guida-punti.json, eseguendo davvero i passi su un sito di prova. Un passo senza foto ha un
 * 'disegno' (le parti del telefono che una schermata del sito non può mostrare: il pulsante Condividi di Safari, i tre puntini di
 * Chrome). Solo funzioni che l'area ha davvero. Manuale tecnico, capitolo 61.25.
 */
return [
    'gruppi' => [
        'primi' => ['Primi passi', 'Entrare, uscire, la sicurezza, il CRM sul telefono e la grafica.'],
        'giornata' => ['La giornata', 'Oggi, le attività, il calendario.'],
        'contatti' => ['Contatti', 'Cercare, chiamare, scrivere, prendere nota.'],
        'trattative' => ['Trattative', 'Le fasi, vinte e perse.'],
        'preventivi' => ['Preventivi', 'Scriverli, mandarli, seguirli.'],
        'account' => ['Il tuo accesso', 'Password e dispositivi.'],
    ],
    // Le icone delle schede: disegni a linee su 24 x 24 (come quelli del menu).
    'icone' => [
        'entra' => 'M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4 M10 16l4-4-4-4 M14 12H3',
        'esci' => 'M10 20H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h4 M16 16l4-4-4-4 M20 12H9',
        'scudo' => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z M9 12l2 2 4-4',
        'chiave' => 'M15 7a4 4 0 1 1-3.9 4.9L4 19v2h3v-2h2v-2h2l1.1-1.1A4 4 0 0 1 15 7z',
        'telefono' => 'M8 2h8a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z M11 18h2',
        'tavolozza' => 'M12 3a9 9 0 1 0 0 18c1 0 1.5-.7 1.5-1.5 0-.4-.2-.8-.4-1.1-.3-.3-.4-.7-.4-1.1 0-.8.7-1.5 1.5-1.5H16a5 5 0 0 0 5-5c0-4.4-4-7.8-9-7.8z M7.5 11.5h.01 M10 7.5h.01 M14.5 7.5h.01',
        'casa' => 'M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z',
        'spunta' => 'M9 11l3 3 8-8 M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9',
        'freccia' => 'M5 12h14 M13 6l6 6-6 6',
        'piu' => 'M12 5v14 M5 12h14',
        'calendario' => 'M4 5h16v15H4z M4 9h16 M9 3v4 M15 3v4 M8 13h2 M14 13h2 M8 16.5h2',
        'settimana' => 'M4 5h16v15H4z M4 9h16 M9 3v4 M15 3v4 M7 13h10 M7 16.5h10',
        'link' => 'M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1 M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1',
        'cornetta' => 'M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2',
        'lente' => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14z M21 21l-5-5',
        'persona' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M4 21c0-4 4-6 8-6s8 2 8 6',
        'persona-piu' => 'M10 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M2 21c0-4 4-6 8-6 1.5 0 3 .3 4.2.8 M19 14v6 M16 17h6',
        'nota' => 'M5 3h10l4 4v14H5z M9 9h6 M9 13h6 M9 17h4',
        'busta' => 'M3 5h18v14H3z M3 6l9 7 9-7',
        'occhio' => 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
        'consenso' => 'M4 4h16v12H8l-4 4z M9 10l2 2 4-4',
        'colonne' => 'M4 4h4v16H4z M10 4h4v11h-4z M16 4h4v7h-4z',
        'coppa' => 'M7 4h10v4a5 5 0 0 1-10 0z M7 6H4a3 3 0 0 0 3 3 M17 6h3a3 3 0 0 1-3 3 M12 13v4 M8 21h8 M9 17h6',
        'foglio' => 'M7 3h7l5 5v13H7z M14 3v5h5 M10 13h6 M10 17h6',
        'aereo' => 'M22 2L11 13 M22 2l-7 20-4-9-9-4z',
        'copia' => 'M9 9h11v11H9z M5 15H4V4h11v1',
        'lucchetto' => 'M6 11h12v10H6z M8 11V7a4 4 0 0 1 8 0v4',
        'schermi' => 'M3 4h13v10H3z M7 18h5 M9.5 14v4 M18 8h3v12h-6v-3',
    ],
    'schede' => [

        // ------------------------------------------------------------ Primi passi

        'entrare' => [
            'gruppo' => 'primi', 'icona' => 'entra', 'titolo' => 'Entrare nel CRM',
            'breve' => 'Con lo stesso nome utente e la stessa password del sito.',
            'dove' => ['Indirizzo del CRM', '{indirizzo}'],
            'parole' => 'accedi accesso login entrare utente nome password indirizzo',
            'passi' => [
                ['testo' => 'Apri l\'indirizzo del CRM: {indirizzo}', 'foto' => 'accedi', 'punto' => 'titolo'],
                ['testo' => 'Scrivi il tuo *nome utente* o la tua *email*.', 'foto' => 'accedi', 'punto' => 'utente'],
                ['testo' => 'Scrivi la *password*.', 'foto' => 'accedi', 'punto' => 'password'],
                ['testo' => 'Tocca *Entra*.', 'foto' => 'accedi', 'punto' => 'entra'],
            ],
            'dopo' => 'Si apre la pagina *Oggi* con il tuo nome in alto. La prima volta si apre il benvenuto: spiega come mettere il CRM sul telefono.',
            'problemi' => [
                ['«Nome utente o password non corretti»', 'Controlla le maiuscole. Se non ricordi la password, tocca *Password dimenticata?*'],
                ['«Troppi tentativi»', 'Aspetta i minuti indicati e riprova, oppure fatti mandare il link per una password nuova.'],
            ],
            'collegate' => ['password', 'codice', 'iphone'],
        ],

        'uscire' => [
            'gruppo' => 'primi', 'icona' => 'esci', 'titolo' => 'Uscire dal CRM',
            'breve' => 'Quando hai finito, soprattutto su un telefono o un computer non tuo.',
            'dove' => ['In alto a destra', 'Esci'],
            'parole' => 'esci uscire logout chiudere disconnetti',
            'passi' => [
                ['testo' => 'Tocca *Esci*, in alto a destra, in qualunque pagina.', 'foto' => 'testa', 'punto' => 'esci'],
                ['testo' => 'Controlla il messaggio *Sei uscito*: la sessione è chiusa.', 'foto' => 'uscito', 'punto' => 'msg'],
            ],
            'dopo' => 'Torni alla pagina per entrare con il messaggio *Sei uscito. A presto.*',
            'problemi' => [
                ['Hai lasciato il CRM aperto su un altro dispositivo', 'Vai in *Il mio accesso* e tocca *Esci da tutti gli altri dispositivi*.'],
            ],
            'collegate' => ['dispositivi', 'entrare'],
        ],

        'codice' => [
            'gruppo' => 'primi', 'icona' => 'scudo', 'titolo' => 'Proteggere l\'accesso con il codice del telefono',
            'breve' => 'Il secondo fattore: oltre alla password serve un codice di sei cifre.',
            'dove' => ['Il tuo nome in alto', 'Il mio accesso', 'Secondo fattore'],
            'parole' => '2fa secondo fattore codice sicurezza autenticazione app authenticator sei cifre qr recupero',
            'passi' => [
                ['testo' => 'Apri *Il mio accesso* e tocca *Attiva il secondo fattore*.', 'foto' => 'acc-2fa', 'punto' => 'attiva'],
                ['testo' => 'Con l\'app di autenticazione del telefono inquadra il *codice quadrato*.', 'foto' => 'acc-qr', 'punto' => 'qr'],
                ['testo' => 'Scrivi il *codice a sei cifre* che l\'app mostra e tocca *Attiva*.', 'foto' => 'acc-qr2', 'punto' => 'codice'],
                ['testo' => 'Le volte dopo, dopo la password, scrivi il codice dell\'app e tocca *Conferma*.', 'foto' => 'accedi-codice', 'punto' => 'codice'],
            ],
            'dopo' => 'Compare *Secondo fattore attivo* e i *codici di recupero*: salvali subito, non si rivedono più.',
            'problemi' => [
                ['«Il codice non corrisponde»', 'Controlla che l\'ora del telefono sia automatica e usa il codice nuovo, prima che cambi.'],
                ['Hai perso il telefono', 'Entra con uno dei *codici di recupero* al posto del codice dell\'app, oppure chiedi all\'amministratore.'],
            ],
            'collegate' => ['entrare', 'cambia-password', 'dispositivi'],
        ],

        'password' => [
            'gruppo' => 'primi', 'icona' => 'chiave', 'titolo' => 'Password dimenticata',
            'breve' => 'Ti arriva per email un link per sceglierne una nuova.',
            'dove' => ['Pagina per entrare', 'Password dimenticata?'],
            'parole' => 'password dimenticata persa reimposta nuova email link recupero',
            'passi' => [
                ['testo' => 'Nella pagina per entrare tocca *Password dimenticata?*', 'foto' => 'accedi', 'punto' => 'dimenticata'],
                ['testo' => 'Scrivi la tua *email* e tocca *Mandami il link*.', 'foto' => 'dimenticata', 'punto' => 'email'],
                ['testo' => 'Apri l\'email che arriva e tocca il link: scegli la password nuova.', 'disegno' => 'email'],
                ['testo' => 'Torna al CRM ed entra con la password nuova.', 'foto' => 'accedi', 'punto' => 'entra'],
            ],
            'dopo' => 'La pagina per entrare dice *Password reimpostata: entra con quella nuova.*',
            'problemi' => [
                ['L\'email non arriva', 'Guarda nella posta indesiderata. Se non c\'è, chiedi all\'amministratore che email ha il tuo accesso.'],
                ['Il link non vale più', 'Vale poco tempo e una volta sola: chiedine uno nuovo.'],
            ],
            'collegate' => ['entrare', 'cambia-password'],
        ],

        'iphone' => [
            'gruppo' => 'primi', 'icona' => 'telefono', 'titolo' => 'Il CRM sulla schermata Home di un iPhone',
            'breve' => 'Si apre con un tocco, come un\'app.',
            'dove' => ['Safari', 'Condividi', 'Aggiungi alla schermata Home'],
            'parole' => 'iphone ios safari app installa home icona schermata apple',
            'passi' => [
                ['testo' => 'Apri l\'indirizzo del CRM con *Safari*: {indirizzo}', 'foto' => 'benvenuto', 'punto' => 'indirizzo'],
                ['testo' => 'Tocca *Condividi*: il quadrato con la freccia verso l\'alto, in basso.', 'disegno' => 'condividi'],
                ['testo' => 'Scorri e tocca *Aggiungi alla schermata Home*.', 'disegno' => 'aggiungi-home'],
                ['testo' => 'Tocca *Aggiungi*, in alto a destra.', 'disegno' => 'aggiungi'],
            ],
            'dopo' => 'Sulla schermata Home compare l\'icona del CRM. Toccala: il CRM si apre a tutto schermo.',
            'problemi' => [
                ['Non trovi *Aggiungi alla schermata Home*', 'Funziona solo con Safari: apri l\'indirizzo con Safari, non con un\'altra app.'],
                ['Senza rete il CRM dice che manca la connessione', 'È giusto: il telefono non tiene i dati dei clienti. Riprova quando torna la rete.'],
            ],
            'collegate' => ['android', 'entrare'],
        ],

        'android' => [
            'gruppo' => 'primi', 'icona' => 'telefono', 'titolo' => 'Il CRM sulla schermata Home di un telefono Android',
            'breve' => 'Con Chrome si installa come un\'app.',
            'dove' => ['Chrome', 'Tre puntini', 'Installa app'],
            'parole' => 'android chrome app installa home icona schermata samsung',
            'passi' => [
                ['testo' => 'Apri l\'indirizzo del CRM con *Chrome*: {indirizzo}', 'foto' => 'benvenuto', 'punto' => 'indirizzo'],
                ['testo' => 'Tocca i *tre puntini*, in alto a destra.', 'disegno' => 'tre-puntini'],
                ['testo' => 'Tocca *Installa app* (o *Aggiungi a schermata Home*).', 'disegno' => 'installa'],
                ['testo' => 'Conferma con *Installa*.', 'disegno' => 'conferma-installa'],
            ],
            'dopo' => 'L\'icona del CRM compare fra le app. Nel benvenuto puoi anche toccare *Installa sul telefono*, se compare.',
            'problemi' => [
                ['Non vedi *Installa app*', 'Usa Chrome e aggiorna la pagina; su alcuni telefoni la voce si chiama *Aggiungi a schermata Home*.'],
            ],
            'collegate' => ['iphone', 'entrare'],
        ],

        'aspetto' => [
            'gruppo' => 'primi', 'icona' => 'tavolozza', 'titolo' => 'Scegliere la grafica',
            'breve' => 'Cinque aspetti: colori e menu come preferisci. Solo per te.',
            'dove' => ['Il tuo nome in alto', 'Il mio accesso', 'L\'aspetto dell\'area'],
            'parole' => 'aspetto grafica colori tema scuro chiaro notte cosmo bottega agenda contrasto',
            'passi' => [
                ['testo' => 'Tocca il *tuo nome* (le iniziali), in alto.', 'foto' => 'testa', 'punto' => 'io'],
                ['testo' => 'In *L\'aspetto dell\'area* tocca la carta che preferisci.', 'foto' => 'aspetto', 'punto' => 'carta'],
            ],
            'dopo' => 'La pagina cambia subito colori e compare *Aspetto cambiato*. Sulla carta scelta c\'è *In uso*.',
            'problemi' => [
                ['Vuoi tornare com\'era', 'Tocca *Agenda a contrasto*: è quello di partenza.'],
            ],
            'collegate' => ['cambia-password', 'oggi'],
        ],

        // ------------------------------------------------------------ La giornata

        'oggi' => [
            'gruppo' => 'giornata', 'icona' => 'casa', 'titolo' => 'Leggere la pagina Oggi',
            'breve' => 'Cosa fare oggi, cosa è scaduto, chi ti ha risposto.',
            'dove' => ['Menu', 'Oggi'],
            'parole' => 'oggi inizio home giornata numeri scadute riepilogo',
            'passi' => [
                ['testo' => 'Guarda i *numeri*: attività di oggi, scadute, trattative aperte.', 'foto' => 'oggi-testa', 'punto' => 'numeri'],
                ['testo' => 'In *Da fare oggi* ci sono le attività di oggi e quelle scadute.', 'foto' => 'oggi-att', 'punto' => 'riga'],
                ['testo' => 'In *Risposte da leggere* ci sono le email arrivate dai tuoi contatti.', 'foto' => 'oggi-risposte', 'punto' => 'risposta'],
                ['testo' => 'In *Trattative da seguire* ci sono quelle aperte, prima quelle che chiudono presto.', 'foto' => 'oggi-trattative', 'punto' => 'trattativa'],
            ],
            'dopo' => 'Sai cosa fare: tocca un\'attività per aprirla, o il nome di un contatto per chiamarlo.',
            'problemi' => [
                ['«Niente da fare per oggi»', 'Guarda le prossime attività in *Attività*, oppure creane una con *+ Nuova attività*.'],
            ],
            'collegate' => ['fatto', 'domani', 'risposta'],
        ],

        'fatto' => [
            'gruppo' => 'giornata', 'icona' => 'spunta', 'titolo' => 'Segnare un\'attività come fatta',
            'breve' => 'Con un tocco, oppure con l\'esito e una nota.',
            'dove' => ['Menu', 'Oggi o Attività', 'Fatto'],
            'parole' => 'fatto fatta chiudi completa esito nota attività compito',
            'passi' => [
                ['testo' => 'Accanto all\'attività tocca *Fatto*. Basta questo.', 'foto' => 'oggi-att', 'punto' => 'fatto'],
                ['testo' => 'Vuoi dire com\'è andata? Tocca *Altro*.', 'foto' => 'oggi-att', 'punto' => 'altro'],
                ['testo' => 'Scegli l\'*esito* e, se serve, scrivi una *nota*.', 'foto' => 'att-esito', 'punto' => 'esito'],
                ['testo' => 'Tocca *Fatto, con questo esito*.', 'foto' => 'att-esito', 'punto' => 'conferma'],
            ],
            'dopo' => 'Compare il messaggio verde *Fatto* e l\'attività sparisce da Oggi. La trovi in *Attività*, *Fatte*.',
            'problemi' => [
                ['L\'hai segnata per sbaglio', 'Aprila da *Attività*, *Fatte* e tocca *Riapri l\'attività*.'],
            ],
            'collegate' => ['domani', 'nuova-attivita', 'oggi'],
        ],

        'domani' => [
            'gruppo' => 'giornata', 'icona' => 'freccia', 'titolo' => 'Rimandare un\'attività',
            'breve' => 'A domani con un tocco, oppure a un giorno e un\'ora scelti.',
            'dove' => ['Menu', 'Oggi o Attività', 'A domani'],
            'parole' => 'rimanda domani sposta posticipa data giorno ora',
            'passi' => [
                ['testo' => 'Tocca *A domani*: l\'attività passa a domani, alla stessa ora.', 'foto' => 'oggi-att', 'punto' => 'domani'],
                ['testo' => 'Per un altro giorno tocca *Altro*.', 'foto' => 'oggi-att', 'punto' => 'altro'],
                ['testo' => 'Scegli il *nuovo giorno* e l\'*ora*, poi tocca *Sposta*.', 'foto' => 'att-data', 'punto' => 'giorno'],
            ],
            'dopo' => 'Compare il messaggio verde *Spostata a domani alle...* (o al giorno scelto).',
            'problemi' => [
                ['«Scegli un giorno valido»', 'Tocca il campo del giorno e sceglilo dal calendario del telefono.'],
            ],
            'collegate' => ['fatto', 'calendario'],
        ],

        'nuova-attivita' => [
            'gruppo' => 'giornata', 'icona' => 'piu', 'titolo' => 'Aggiungere un\'attività o un appuntamento',
            'breve' => 'Una chiamata, un\'email da scrivere, un appuntamento.',
            'dove' => ['Menu', 'Oggi', '+ Nuova attività'],
            'parole' => 'nuova attività aggiungi crea appuntamento chiamata promemoria compito',
            'passi' => [
                ['testo' => 'In *Oggi* tocca *+ Nuova attività*.', 'foto' => 'oggi-azioni', 'punto' => 'nuova'],
                ['testo' => 'Scegli il *tipo* e scrivi *che cosa* fare.', 'foto' => 'nuova-1', 'punto' => 'titolo'],
                ['testo' => 'Scegli la *persona*, il *giorno* e l\'*ora*.', 'foto' => 'nuova-2', 'punto' => 'giorno'],
                ['testo' => 'Tocca *Crea l\'attività*.', 'foto' => 'nuova-3', 'punto' => 'crea'],
            ],
            'dopo' => 'Compare *Attività creata* e si apre la sua scheda. La vedi in Oggi e nel calendario.',
            'problemi' => [
                ['La persona non è nell\'elenco', 'L\'elenco mostra gli ultimi contatti: apri la scheda del contatto e tocca *+ Nuova attività* da lì.'],
            ],
            'collegate' => ['calendario', 'fatto', 'scheda'],
        ],

        'calendario' => [
            'gruppo' => 'giornata', 'icona' => 'calendario', 'titolo' => 'Usare il calendario e aprire un giorno',
            'breve' => 'Il mese con passati e futuri; tocca un giorno per i dettagli.',
            'dove' => ['Menu', 'Calendario'],
            'parole' => 'calendario mese giorno appuntamenti passati futuri dettagli',
            'passi' => [
                ['testo' => 'Nel menu tocca *Calendario*.', 'foto' => 'menu', 'punto' => 'calendario'],
                ['testo' => 'Leggi i segni: *pieno* in programma, *vuoto* passato, *spunta* fatto.', 'foto' => 'cal-mese', 'punto' => 'legenda'],
                ['testo' => 'Tocca un *giorno*.', 'foto' => 'cal-mese', 'punto' => 'giorno'],
                ['testo' => 'Sotto vedi i *dettagli*: tocca *Fatto*, *A domani* o *Chiama*.', 'foto' => 'cal-giorno', 'punto' => 'fatto'],
            ],
            'dopo' => 'Il giorno toccato ha il fondo pieno e sotto compare il suo titolo con le attività.',
            'problemi' => [
                ['Non vedi un appuntamento', 'Il calendario mostra solo le tue attività con giorno e ora: controlla in *Attività*.'],
            ],
            'collegate' => ['settimana', 'calendario-telefono', 'nuova-attivita'],
        ],

        'settimana' => [
            'gruppo' => 'giornata', 'icona' => 'settimana', 'titolo' => 'Vedere la settimana',
            'breve' => 'Sette giorni uno sotto l\'altro, con le ore.',
            'dove' => ['Menu', 'Calendario', 'Settimana'],
            'parole' => 'settimana sette giorni agenda vista',
            'passi' => [
                ['testo' => 'Nel *Calendario* tocca *Settimana*.', 'foto' => 'cal-schede', 'punto' => 'settimana'],
                ['testo' => 'Leggi i giorni: ogni attività ha la sua *ora*.', 'foto' => 'settimana', 'punto' => 'giorno'],
                ['testo' => 'Tocca *Settimana dopo* (o *prima*) per spostarti.', 'foto' => 'settimana-nav', 'punto' => 'dopo'],
            ],
            'dopo' => 'In alto vedi le date della settimana; oggi ha l\'etichetta *oggi*.',
            'problemi' => [
                ['Vuoi tornare al mese', 'Tocca *Mese*, accanto a Settimana.'],
            ],
            'collegate' => ['calendario', 'calendario-telefono'],
        ],

        'calendario-telefono' => [
            'gruppo' => 'giornata', 'icona' => 'link', 'titolo' => 'Le attività nel calendario del telefono',
            'breve' => 'Un link solo tuo: il calendario del telefono le mostra da solo.',
            'dove' => ['Menu', 'Calendario', 'Il tuo calendario sul telefono'],
            'parole' => 'calendario telefono google apple outlook link iscriviti sincronizza ics',
            'passi' => [
                ['testo' => 'In fondo al *Calendario* tocca *Crea il mio link del calendario*.', 'foto' => 'cal-link', 'punto' => 'crea'],
                ['testo' => 'Tocca *Apri nel calendario* e poi *Iscriviti* (oppure *Copia il link*).', 'foto' => 'cal-link2', 'punto' => 'apri'],
            ],
            'dopo' => 'Il calendario del telefono mostra le tue attività del CRM e le aggiorna da solo.',
            'problemi' => [
                ['Hai dato il link a qualcuno per sbaglio', 'Tocca *Fai un link nuovo*: quello vecchio smette di valere.'],
            ],
            'collegate' => ['calendario', 'settimana'],
        ],

        // ------------------------------------------------------------ Contatti

        'chiamare' => [
            'gruppo' => 'contatti', 'icona' => 'cornetta', 'titolo' => 'Chiamare, mandare un WhatsApp o un\'email',
            'breve' => 'Dalla scheda del contatto, con un tocco.',
            'dove' => ['Menu', 'Contatti', 'il contatto'],
            'parole' => 'chiama telefona whatsapp email scrivi messaggio',
            'passi' => [
                ['testo' => 'Apri la scheda del contatto e tocca *Chiama*.', 'foto' => 'contatto-testa', 'punto' => 'chiama'],
                ['testo' => 'Oppure tocca *WhatsApp*: si apre la chat.', 'foto' => 'contatto-testa', 'punto' => 'whatsapp'],
                ['testo' => 'Per un\'email tocca *Email*, scrivi *oggetto* e *testo*.', 'foto' => 'contatto-email', 'punto' => 'oggetto'],
                ['testo' => 'Tocca *Manda l\'email*.', 'foto' => 'contatto-email2', 'punto' => 'manda'],
            ],
            'dopo' => 'Per l\'email compare *Email mandata*: la trovi nella scheda e nella cronologia.',
            'problemi' => [
                ['Non vedi *Chiama* o *WhatsApp*', 'Il contatto non ha il telefono: tocca *Cambia i dati* e scrivilo.'],
                ['Non vedi *Email*', 'Ha chiesto di non essere contattato, oppure manca il mittente del sito: chiedi all\'amministratore.'],
            ],
            'collegate' => ['nota', 'scheda', 'risposta'],
        ],

        'cercare' => [
            'gruppo' => 'contatti', 'icona' => 'lente', 'titolo' => 'Cercare un contatto',
            'breve' => 'Per nome, cognome, email o azienda.',
            'dove' => ['Menu', 'Contatti'],
            'parole' => 'cerca trova ricerca contatto nome azienda email',
            'passi' => [
                ['testo' => 'Nel menu tocca *Contatti*.', 'foto' => 'menu', 'punto' => 'contatti'],
                ['testo' => 'Scrivi una parola nella *ricerca* (il cognome basta) e tocca *Cerca*.', 'foto' => 'contatti', 'punto' => 'cerca'],
                ['testo' => 'Tocca il *nome* per aprire la scheda.', 'foto' => 'contatti-trovato', 'punto' => 'primo'],
            ],
            'dopo' => 'Si apre la scheda del contatto con i pulsanti per chiamare e scrivere.',
            'problemi' => [
                ['«Nessun contatto per...»', 'Prova una parola più corta, il cognome o il nome dell\'azienda.'],
                ['Il contatto c\'è ma non lo vedi', 'Vedi solo i tuoi contatti: chiedi all\'amministratore di assegnartelo.'],
            ],
            'collegate' => ['scheda', 'chiamare', 'nuovo-contatto'],
        ],

        'scheda' => [
            'gruppo' => 'contatti', 'icona' => 'persona', 'titolo' => 'La scheda del contatto e la cronologia',
            'breve' => 'Tutto su una persona: attività, trattative, email, note.',
            'dove' => ['Menu', 'Contatti', 'il contatto'],
            'parole' => 'scheda contatto cronologia storia dati persona punteggio',
            'passi' => [
                ['testo' => 'In alto: nome, azienda e i pulsanti per *chiamare* e *scrivere*.', 'foto' => 'contatto-testa', 'punto' => 'nome'],
                ['testo' => 'In *Attività aperte*: cosa c\'è da fare con lei. *+ Nuova attività* per aggiungerne.', 'foto' => 'contatto-att', 'punto' => 'nuova'],
                ['testo' => 'In fondo la *cronologia*: email, chiamate, note, form, in ordine di tempo.', 'foto' => 'contatto-cron', 'punto' => 'cronologia'],
                ['testo' => 'Per correggere nome o telefono tocca *Cambia i dati*.', 'foto' => 'contatto-testa', 'punto' => 'cambia'],
            ],
            'dopo' => 'Sai a che punto sei con questa persona prima di chiamarla.',
            'problemi' => [
                ['«Non trovato»', 'Il contatto è di un altro commerciale: chiedi all\'amministratore.'],
            ],
            'collegate' => ['chiamare', 'nota', 'nuova-trattativa'],
        ],

        'nuovo-contatto' => [
            'gruppo' => 'contatti', 'icona' => 'persona-piu', 'titolo' => 'Aggiungere un contatto',
            'breve' => 'Una persona nuova, con il consenso alla newsletter se lo dà.',
            'dove' => ['Menu', 'Contatti', '+ Nuovo'],
            'parole' => 'nuovo contatto aggiungi crea persona cliente',
            'passi' => [
                ['testo' => 'In *Contatti* tocca *+ Nuovo*.', 'foto' => 'contatti', 'punto' => 'nuovo'],
                ['testo' => 'Scrivi l\'*email* (obbligatoria), il nome e il telefono.', 'foto' => 'nuovo-contatto', 'punto' => 'email'],
                ['testo' => 'Se ti ha detto sì alla newsletter, spunta il *consenso* e scrivi come l\'ha dato.', 'foto' => 'nuovo-contatto2', 'punto' => 'consenso'],
                ['testo' => 'Tocca *Crea il contatto*.', 'foto' => 'nuovo-contatto2', 'punto' => 'crea'],
            ],
            'dopo' => 'Compare *Contatto creato* e si apre la sua scheda.',
            'problemi' => [
                ['«Questa email c\'è già»', 'Si apre la sua scheda; se è di un altro commerciale, chiedi all\'amministratore.'],
            ],
            'collegate' => ['scheda', 'consenso', 'cercare'],
        ],

        'nota' => [
            'gruppo' => 'contatti', 'icona' => 'nota', 'titolo' => 'Scrivere una nota o registrare una chiamata',
            'breve' => 'Resta nella cronologia del contatto.',
            'dove' => ['Contatti', 'il contatto', 'Note, chiamate e cronologia'],
            'parole' => 'nota appunto chiamata registra telefonata durata esito',
            'passi' => [
                ['testo' => 'Nella scheda del contatto tocca *Scrivi una nota*.', 'foto' => 'contatto-cron', 'punto' => 'nota'],
                ['testo' => 'Scrivi e tocca *Salva la nota*.', 'foto' => 'contatto-nota', 'punto' => 'salva'],
                ['testo' => 'Dopo una telefonata tocca *Registra una chiamata*: com\'è andata, minuti, esito.', 'foto' => 'contatto-chiamata', 'punto' => 'testo'],
                ['testo' => 'Tocca *Registra la chiamata*.', 'foto' => 'contatto-chiamata', 'punto' => 'registra'],
            ],
            'dopo' => 'Compare *Nota salvata* (o *Chiamata registrata*) e la trovi in cima alla cronologia.',
            'problemi' => [
                ['Il pulsante non fa niente', 'Il testo della nota è obbligatorio: scrivi almeno una parola.'],
            ],
            'collegate' => ['scheda', 'chiamare'],
        ],

        'risposta' => [
            'gruppo' => 'contatti', 'icona' => 'busta', 'titolo' => 'Leggere una risposta arrivata',
            'breve' => 'Le email dei tuoi contatti arrivano nel CRM.',
            'dove' => ['Menu', 'Oggi', 'Risposte da leggere'],
            'parole' => 'risposta email arrivata ricevuta leggere rispondi posta',
            'passi' => [
                ['testo' => 'In *Oggi*, in *Risposte da leggere*, tocca la risposta.', 'foto' => 'oggi-risposte', 'punto' => 'risposta'],
                ['testo' => 'Leggila nella scheda del contatto. Tocca *Rispondi* per rispondere.', 'foto' => 'contatto-risposta', 'punto' => 'rispondi'],
                ['testo' => 'Quando l\'hai letta tocca *Segna come letta*.', 'foto' => 'contatto-risposta', 'punto' => 'letta'],
            ],
            'dopo' => 'La risposta esce da *Risposte da leggere* e resta nella scheda del contatto.',
            'problemi' => [
                ['Non arriva nessuna risposta', 'Serve la casella di posta collegata al CRM: chiedi all\'amministratore.'],
            ],
            'collegate' => ['chiamare', 'oggi'],
        ],

        'adesso' => [
            'gruppo' => 'contatti', 'icona' => 'occhio', 'titolo' => 'Chi è sul sito adesso',
            'breve' => 'I tuoi contatti che stanno guardando il sito in questo momento.',
            'dove' => ['Menu', 'Oggi', 'Sul sito adesso'],
            'parole' => 'sul sito adesso visite chi guarda pagina importante interesse',
            'passi' => [
                ['testo' => 'In *Oggi* guarda *Sul sito adesso*: si aggiorna da solo.', 'foto' => 'oggi-adesso', 'punto' => 'riquadro'],
                ['testo' => 'Accanto al nome c\'è la *pagina* che sta guardando.', 'foto' => 'oggi-adesso', 'punto' => 'persona'],
                ['testo' => 'È il momento giusto: tocca il *nome* e chiamalo.', 'foto' => 'contatto-testa', 'punto' => 'chiama'],
            ],
            'dopo' => 'Una *pagina importante* (per esempio i prezzi) ha l\'etichetta gialla.',
            'problemi' => [
                ['Il riquadro non c\'è', 'L\'amministratore deve accendere le Statistiche e "Chi è sul sito adesso" nel CRM.'],
            ],
            'collegate' => ['chiamare', 'oggi'],
        ],

        'consenso' => [
            'gruppo' => 'contatti', 'icona' => 'consenso', 'titolo' => 'Registrare il consenso alla newsletter',
            'breve' => 'Solo se la persona ti ha detto sì, a voce o per iscritto.',
            'dove' => ['Contatti', 'il contatto', 'Newsletter e consenso'],
            'parole' => 'consenso newsletter privacy iscrivi gdpr',
            'passi' => [
                ['testo' => 'Nella scheda, in *Newsletter e consenso*, tocca *Registra il consenso dato a voce o per iscritto*.', 'foto' => 'contatto-consenso', 'punto' => 'apri'],
                ['testo' => 'Scrivi *come l\'ha dato* (per esempio: al telefono il 2 dicembre).', 'foto' => 'contatto-consenso2', 'punto' => 'fonte'],
                ['testo' => 'Tocca *Registra il consenso* e conferma.', 'foto' => 'contatto-consenso2', 'punto' => 'registra'],
            ],
            'dopo' => 'Compare *Consenso registrato*: adesso riceve la newsletter.',
            'problemi' => [
                ['Non vedi il pulsante', 'È già iscritto, oppure è uscito dalla newsletter da solo: allora il consenso lo ridà solo lui.'],
            ],
            'collegate' => ['nuovo-contatto', 'scheda'],
        ],

        // ------------------------------------------------------------ Trattative

        'sposta' => [
            'gruppo' => 'trattative', 'icona' => 'colonne', 'titolo' => 'Spostare una trattativa di fase',
            'breve' => 'Da Nuovo contatto fino a Vinta o Persa.',
            'dove' => ['Menu', 'Trattative'],
            'parole' => 'trattativa fase sposta colonna avanza pipeline',
            'passi' => [
                ['testo' => 'Nel menu tocca *Trattative*.', 'foto' => 'menu', 'punto' => 'trattative'],
                ['testo' => 'Tocca la *fase* che vuoi vedere.', 'foto' => 'tratt-fasi', 'punto' => 'fasi'],
                ['testo' => 'Sulla trattativa scegli la fase nuova in *Sposta in*.', 'foto' => 'tratt-carta', 'punto' => 'scegli'],
                ['testo' => 'Tocca *Sposta*.', 'foto' => 'tratt-carta', 'punto' => 'sposta'],
            ],
            'dopo' => 'Compare *Trattativa spostata in «...»* e la trattativa è nella colonna nuova.',
            'problemi' => [
                ['Ti chiede *Perché è persa*', 'Hai scelto la fase Persa: scrivi il motivo, è obbligatorio.'],
            ],
            'collegate' => ['vinta-persa', 'nuova-trattativa', 'preventivo'],
        ],

        'vinta-persa' => [
            'gruppo' => 'trattative', 'icona' => 'coppa', 'titolo' => 'Segnare una trattativa vinta o persa',
            'breve' => 'Dalla sua scheda; per le perse serve il motivo.',
            'dove' => ['Menu', 'Trattative', 'la trattativa'],
            'parole' => 'vinta persa chiudi trattativa motivo contratto',
            'passi' => [
                ['testo' => 'Apri la trattativa e tocca *Segna vinta*, poi conferma.', 'foto' => 'tratt-scheda', 'punto' => 'vinta'],
                ['testo' => 'Se è andata male tocca *Segna persa*.', 'foto' => 'tratt-scheda', 'punto' => 'persa'],
                ['testo' => 'Scrivi *perché è persa* e tocca *Segna persa*.', 'foto' => 'tratt-persa', 'punto' => 'motivo'],
            ],
            'dopo' => 'Compare *Trattativa vinta. Complimenti!* (o *segnata come persa*). Resta in Trattative per 90 giorni.',
            'problemi' => [
                ['«Non c\'è una fase vinta»', 'Le fasi le decide l\'amministratore: chiedigli di aggiungerla.'],
            ],
            'collegate' => ['sposta', 'preventivo'],
        ],

        'nuova-trattativa' => [
            'gruppo' => 'trattative', 'icona' => 'piu', 'titolo' => 'Aprire una trattativa',
            'breve' => 'Dalla scheda del contatto, con titolo e valore.',
            'dove' => ['Contatti', 'il contatto', 'Trattative'],
            'parole' => 'nuova trattativa apri opportunità affare vendita',
            'passi' => [
                ['testo' => 'Nella scheda del contatto, in *Trattative*, tocca *Apri una trattativa*.', 'foto' => 'contatto-tratt', 'punto' => 'apri'],
                ['testo' => 'Scrivi il *titolo* e, se lo sai, il *valore* e la *chiusura prevista*.', 'foto' => 'contatto-tratt2', 'punto' => 'titolo'],
                ['testo' => 'Tocca *Apri la trattativa*.', 'foto' => 'contatto-tratt2', 'punto' => 'conferma'],
            ],
            'dopo' => 'Compare *Trattativa aperta* e si apre la sua scheda.',
            'problemi' => [
                ['«Il titolo è obbligatorio»', 'Scrivi in poche parole cosa vendi, per esempio: Sito nuovo per la fioreria.'],
            ],
            'collegate' => ['sposta', 'preventivo'],
        ],

        // ------------------------------------------------------------ Preventivi

        'preventivo' => [
            'gruppo' => 'preventivi', 'icona' => 'foglio', 'titolo' => 'Creare un preventivo',
            'breve' => 'Dalla trattativa: righe, prezzi, validità.',
            'dove' => ['Trattative', 'la trattativa', 'Crea un preventivo'],
            'parole' => 'preventivo crea offerta prezzi righe iva bozza',
            'passi' => [
                ['testo' => 'Nella trattativa tocca *Crea un preventivo*.', 'foto' => 'tratt-pv', 'punto' => 'crea'],
                ['testo' => 'Scrivi la *descrizione* della prima riga.', 'foto' => 'pv-righe', 'punto' => 'desc'],
                ['testo' => 'Scrivi *quantità* e *prezzo* (IVA esclusa).', 'foto' => 'pv-righe2', 'punto' => 'prezzo'],
                ['testo' => 'Tocca *Salva la bozza*: i totali si calcolano da soli.', 'foto' => 'pv-salva', 'punto' => 'salva'],
            ],
            'dopo' => 'Compare *Bozza salvata* con imponibile, IVA e totale. Per altre righe salva: ne compaiono due nuove.',
            'problemi' => [
                ['Una riga non entra', 'Le righe senza descrizione non entrano: scrivila.'],
            ],
            'collegate' => ['manda-preventivo', 'revisione'],
        ],

        'manda-preventivo' => [
            'gruppo' => 'preventivi', 'icona' => 'aereo', 'titolo' => 'Mandare il preventivo e sapere se l\'ha aperto',
            'breve' => 'Il cliente lo riceve per email e lo accetta online.',
            'dove' => ['Menu', 'Preventivi', 'il preventivo'],
            'parole' => 'manda invia preventivo aperto visto accettato rifiutato cliente',
            'passi' => [
                ['testo' => 'Nella bozza, in *Manda al cliente*, controlla oggetto e testo.', 'foto' => 'pv-manda', 'punto' => 'oggetto'],
                ['testo' => 'Tocca *Manda il preventivo* e conferma.', 'foto' => 'pv-manda2', 'punto' => 'manda'],
                ['testo' => 'Poi guarda qui: *aperto* dal cliente, *accettato* o *rifiutato*.', 'foto' => 'pv-inviato', 'punto' => 'storia'],
                ['testo' => 'In *Preventivi* le schede per stato: *Visto*, *Accettato*...', 'foto' => 'pv-elenco', 'punto' => 'stati'],
            ],
            'dopo' => 'Prende il numero (per esempio 2026-0001) e compare *Preventivo mandato*.',
            'problemi' => [
                ['«L\'email non è partita»', 'Avvisa l\'amministratore: va controllata la configurazione dell\'email.'],
                ['Non vedi *Manda il preventivo*', 'Serve almeno una riga salvata e una persona con l\'email.'],
            ],
            'collegate' => ['revisione', 'preventivo'],
        ],

        'revisione' => [
            'gruppo' => 'preventivi', 'icona' => 'copia', 'titolo' => 'Fare una revisione del preventivo',
            'breve' => 'Un preventivo mandato non si cambia: si fa la revisione.',
            'dove' => ['Menu', 'Preventivi', 'il preventivo'],
            'parole' => 'revisione modifica cambia preventivo nuova versione sconto',
            'passi' => [
                ['testo' => 'Apri il preventivo mandato e tocca *Fai una revisione*.', 'foto' => 'pv-inviato', 'punto' => 'revisione'],
                ['testo' => 'Cambia le righe e tocca *Salva la bozza*.', 'foto' => 'pv-revisione', 'punto' => 'titolo'],
                ['testo' => 'Mandala come un preventivo nuovo, con *Manda il preventivo*.', 'foto' => 'pv-manda2', 'punto' => 'manda'],
            ],
            'dopo' => 'Il titolo dice *(revisione 2)*. Quando la mandi, quello vecchio diventa *sostituito*.',
            'problemi' => [
                ['Non vedi *Fai una revisione*', 'Un preventivo già accettato non si rivede: apri una trattativa nuova.'],
            ],
            'collegate' => ['manda-preventivo', 'preventivo'],
        ],

        // ------------------------------------------------------------ Il tuo accesso

        'cambia-password' => [
            'gruppo' => 'account', 'icona' => 'lucchetto', 'titolo' => 'Cambiare la password',
            'breve' => 'Quella di adesso, poi la nuova due volte.',
            'dove' => ['Il tuo nome in alto', 'Il mio accesso', 'Cambia la password'],
            'parole' => 'password cambia nuova sicurezza',
            'passi' => [
                ['testo' => 'Tocca il *tuo nome* in alto: si apre *Il mio accesso*.', 'foto' => 'testa', 'punto' => 'io'],
                ['testo' => 'Scrivi la *password di adesso*.', 'foto' => 'acc-password', 'punto' => 'ora'],
                ['testo' => 'Scrivi la *password nuova* due volte: almeno 12 caratteri.', 'foto' => 'acc-password', 'punto' => 'nuova'],
                ['testo' => 'Tocca *Cambia la password*.', 'foto' => 'acc-password', 'punto' => 'cambia'],
            ],
            'dopo' => 'Compare *Password cambiata*. Sugli altri dispositivi devi entrare di nuovo.',
            'problemi' => [
                ['«La password di adesso è sbagliata»', 'Riscrivila con attenzione; se non la ricordi, esci e usa *Password dimenticata?*'],
                ['«Le due password nuove sono diverse»', 'Riscrivi la nuova uguale nei due campi.'],
            ],
            'collegate' => ['codice', 'dispositivi', 'password'],
        ],

        'dispositivi' => [
            'gruppo' => 'account', 'icona' => 'schermi', 'titolo' => 'Uscire da tutti gli altri dispositivi',
            'breve' => 'Hai perso il telefono o sei entrato da un computer non tuo.',
            'dove' => ['Il tuo nome in alto', 'Il mio accesso', 'Gli altri dispositivi'],
            'parole' => 'dispositivi sessioni esci tutti telefono perso computer',
            'passi' => [
                ['testo' => 'Tocca il *tuo nome* in alto: si apre *Il mio accesso*.', 'foto' => 'testa', 'punto' => 'io'],
                ['testo' => 'In fondo tocca *Esci da tutti gli altri dispositivi* e conferma.', 'foto' => 'acc-dispositivi', 'punto' => 'esci'],
            ],
            'dopo' => 'Compare *Chiuse N altre sessioni*. Il dispositivo che usi resta dentro.',
            'problemi' => [
                ['Pensi che qualcuno conosca la tua password', 'Cambiala subito e attiva il codice del telefono.'],
            ],
            'collegate' => ['cambia-password', 'codice', 'uscire'],
        ],
    ],
    /**
     * Quale scheda apre il "?" di ogni pagina dell'area: [espressione sul percorso, scheda]. La prima che corrisponde vince.
     */
    'pagine' => [
        ['~^/crm/$~', 'oggi'],
        ['~^/crm/attivita/nuova/$~', 'nuova-attivita'],
        ['~^/crm/attivita/~', 'fatto'],
        ['~^/crm/calendario/\?(.*&)?(d=|vista=settimana)~', 'settimana'],
        ['~^/crm/calendario/~', 'calendario'],
        ['~^/crm/contatti/nuovo/$~', 'nuovo-contatto'],
        ['~^/crm/contatti/[0-9]+/~', 'scheda'],
        ['~^/crm/contatti/~', 'cercare'],
        ['~^/crm/trattative/[0-9]+/~', 'vinta-persa'],
        ['~^/crm/trattative/~', 'sposta'],
        ['~^/crm/preventivi/[0-9]+/~', 'manda-preventivo'],
        ['~^/crm/preventivi/~', 'preventivo'],
        ['~^/crm/accesso/~', 'cambia-password'],
        ['~^/crm/benvenuto/~', 'iphone'],
    ],
];
