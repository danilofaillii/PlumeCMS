## 3.2.0 (7 dicembre 2026) - Il palinsesto delle pagine

Una pagina del sito può avere versioni programmate: copie intere della pagina, cambiate con l'editor visuale, che escono da sole in
certi giorni, in certe date o in certe fasce orarie e poi lasciano il posto alla pagina di sempre. Tutte le versioni si vedono nel
palinsesto, un diagramma nel tempo che si sposta con il mouse.

### Il palinsesto (Pagine > Palinsesto)
- Versioni programmate di una pagina pubblicata fatta con l'editor visuale: nome, dal giorno e ora, al giorno e ora (anche senza fine),
  stato Programmata o Bozza, partenza dalla pagina di adesso o da un'altra versione.
- "Solo in certi giorni e ore": giorni della settimana e fino a 4 fasce orarie (una fascia non passa la mezzanotte).
- Una pagina ha una sola versione per volta: due versioni sovrapposte non si salvano e il pannello dice quale e quando. Le bozze non
  vanno mai in conflitto.
- Il palinsesto in tre viste (Mesi, Settimana, Giorno) con la linea di adesso, Prima, Oggi, Dopo e il filtro per pagina; barre piene,
  a strisce (fasce), tratteggiate (bozze), rosse (sovrapposte), su più corsie quando si toccano.
- Trascina una barra per spostarla (giorni, ore o quarti d'ora secondo la vista) e tira il bordo destro per allungarla; senza mouse
  ogni barra è un collegamento alla scheda.
- La versione si cambia nell'editor visuale di sempre, con "Salva la versione" e "Torna al palinsesto"; ogni salvataggio va in Editor >
  Versioni con confronto e ripristino.

### Guarda il sito come sarà
- "Guarda il sito il giorno...": il sito intero in quel momento, con una barra in fondo che lo dice; i link portano con sé lo stesso
  momento. Solo per l'amministratore.

### Correzioni della pagina di sempre
- Se la pagina di sempre cambia dopo che la versione è stata preparata, un avviso nella dashboard e nella scheda.
- "Guarda la differenza" (prima e dopo), "Porta la correzione anche qui" (i widget cambiati) e "Lascia com'è". Quando i pezzi della
  pagina sono stati aggiunti, tolti o spostati, o gli stessi widget sono cambiati anche nella versione, non tocca niente e lo dice.

### Motori di ricerca
- Indirizzo, titolo e descrizione per Google restano quelli della pagina.
- Quando una versione a date comincia o finisce, la data della pagina nella mappa del sito cambia e, se acceso, parte l'avviso con
  IndexNow (giro quotidiano e cron); le versioni a fasce no.
- Avviso giallo nella scheda se la versione toglie la parola chiave dal titolo principale.

### Il resto
- Cestino: le versioni seguono la loro pagina, dentro e fuori.
- Impostazioni > Pulizia: voce "Versioni del palinsesto finite" (finite da più di 90 giorni), mai tolte da sole.
- Copia del sito, snapshot degli aggiornamenti e Cambia database portano il palinsesto.
- Senza versioni programmate il sito non apre nemmeno la tabella: le pagine escono identiche alla 3.1.0.
- Prove: `prove/prova-320-palinsesto.js` (71 controlli), gruppo 100 degli attacchi (77).
