## Parte quinta: il palinsesto della 3.2.0

## 56. Il palinsesto delle pagine: una pagina diversa in certi giorni e a certe ore (dalla 3.2.0)

**A cosa serve.** Una pagina del sito, la home o i Contatti, a volte deve cambiare per un periodo: la serata speciale del 14 dicembre,
gli orari delle ferie, il menu del pranzo della domenica. Prima la cambiavi a mano la mattina e la rimettevi com'era la sera dopo. Con
il **palinsesto** prepari prima una **versione programmata** della pagina: una copia intera, che cambi con l'editor visuale come la
pagina, e dici quando esce. Fuori da quelle date il sito mostra la pagina di sempre, da solo.

Cosa resta uguale: l'indirizzo della pagina, il titolo e la descrizione per Google, il menu, l'header e il footer. Cambia solo quello
che c'è dentro la pagina. Il palinsesto lo vede e lo usa solo l'amministratore.

Nell'esempio di questo capitolo la **Bottega Rossi** prepara tre versioni:

- la **Serata del 14 dicembre**: la home cambia dalle 18 del 14 dicembre fino a mezzanotte;
- le **Ferie di Natale**: la pagina Contatti dice gli orari delle feste dal 24 dicembre al 7 gennaio;
- il **Pranzo della domenica**: la home mostra il menu del pranzo ogni domenica dalle 11 alle 15.

Lo trovi in **Pagine > Palinsesto**.

---

### Preparare una versione: la serata del 14 dicembre

![Nuova versione programmata](immagini/manuale-uso/320-nuova.jpg)

1. Apri **Pagine > Palinsesto** e premi **Nuova versione programmata**.
2. In **Pagina** scegli **Home**. Ci sono solo le pagine pubblicate fatte con l'editor visuale.
3. In **Nome della versione** scrivi "Serata del 14 dicembre". Lo vedi solo tu.
4. In **Parti da** lascia **La pagina pubblicata di adesso**: la versione nasce come copia della home di oggi. Se hai già un'altra
   versione della stessa pagina puoi partire da quella.
5. In **Dal giorno** scegli il 14 dicembre e l'ora **18:00**.
6. In **Al giorno** scegli il **15 dicembre** e l'ora **00:00**. La fine è il momento in cui torna la pagina di sempre: per avere la
   versione fino a tutta la sera del 14 si scrive il 15 a mezzanotte.
7. Lascia **Stato: Programmata**. Con **Bozza** la versione non esce mai, finché non la programmi.
8. Premi **Prepara la versione**.

![La scheda della versione](immagini/manuale-uso/320-scheda.jpg)

Si apre la **scheda** della versione, con il messaggio verde "Versione «Serata del 14 dicembre» preparata". Adesso la versione è
ancora uguale alla home: va cambiata.

9. Premi **Apri nell'editor visuale**.

![La versione nell'editor](immagini/manuale-uso/320-editor.jpg)

L'editor è lo stesso delle pagine (capitolo 8). In alto vedi il nome della versione e quando esce, il pulsante **Torna al
palinsesto** e, al posto di Salva e Pubblica, un solo pulsante: **Salva la versione**.

10. Cambia quello che serve: per esempio il titolo della sezione "Cosa facciamo" diventa "Stasera cena con musica dal vivo".
11. Premi **Salva la versione**. La home di sempre non cambia: la vedi così com'è fino alle 18 del 14 dicembre.
12. Premi **Torna al palinsesto**.

Ogni salvataggio lascia una riga in **Editor > Versioni** (capitolo 12): dalla scheda, **Versioni salvate** apre le versioni salvate
di questa versione programmata, con confronto e ripristino.

---

### Una versione con le fasce orarie: il pranzo della domenica

![Solo in certi giorni e ore](immagini/manuale-uso/320-fasce.jpg)

1. Premi **Nuova versione programmata**, scegli **Home** e scrivi "Pranzo della domenica".
2. In **Dal giorno** scegli da quando cominciare (per esempio il 1 dicembre, alle 00:00) e lascia **Al giorno** vuoto: senza fine.
3. Accendi **Solo in certi giorni e ore**. Compaiono i giorni e le fasce.
4. In **Giorni della settimana** spunta **dom**.
5. Nella prima riga delle fasce scrivi **dalle 11:00 alle 15:00**. Puoi aggiungere fino a 4 fasce; nessuna fascia vuol dire tutto il
   giorno nei giorni scelti. Una fascia non passa la mezzanotte: per dalle 22 alle 2 servono due fasce (22:00-24:00 e 00:00-02:00).
6. Premi **Prepara la versione**, poi **Apri nell'editor visuale** e metti il menu del pranzo.

Le ore sono quelle del sito, le stesse degli articoli programmati.

---

### Le ferie: la versione dei Contatti

Come sopra, con **Pagina: Contatti**, nome "Ferie di Natale", **dal 24 dicembre 00:00 al 7 gennaio 00:00**. Nell'editor cambia gli
orari e aggiungi una riga "Il negozio riapre il 7 gennaio".

---

### Il palinsesto: tutte le versioni in un colpo d'occhio

![Il palinsesto, vista Mesi](immagini/manuale-uso/320-gantt.jpg)

La pagina **Palinsesto** mostra una riga per ogni pagina con versioni, e ogni versione come una barra nel tempo:

- **Mesi**: quattro mesi alla volta. **Settimana** e **Giorno** mostrano le ore.
- **Prima**, **Oggi**, **Dopo** spostano il periodo. **Pagina** mostra solo le versioni di una pagina.
- La linea arancione è **adesso**.
- Le barre piene sono versioni a date; quelle **a strisce** valgono solo in certi giorni e ore; quelle tratteggiate sono **in bozza**;
  quelle **rosse** si sovrappongono.

![Il palinsesto, vista Settimana](immagini/manuale-uso/320-settimana.jpg)

Nella vista **Settimana** le versioni a fasce si vedono a pezzi: il pranzo della domenica è il pezzo di domenica 20, la serata il
pezzo di lunedì 14 sera.

**Spostare con il mouse.** Trascina una barra per spostare la versione (di giorni nella vista Mesi, di ore nella Settimana, di quarti
d'ora nel Giorno). Tira il **bordo destro** per allungarla o accorciarla. Quando lasci, la versione è già salvata: lo dice il messaggio
sopra il palinsesto. Le versioni a fasce si spostano dalla vista Mesi o dalla scheda.

**Senza mouse.** Ogni barra è un collegamento: con Tab arrivi alla barra, con Invio apri la scheda e scrivi le date nei campi.

**Cliccare una barra** apre la sua scheda.

---

### Due versioni nello stesso momento: il conflitto

![Il conflitto](immagini/manuale-uso/320-conflitto.jpg)

Nello stesso momento una pagina può avere una sola versione. Se una versione nuova, o una barra spostata, finisce sopra un'altra, il
pannello non salva e lo dice in rosso: "Si sovrappone a «Serata del 14 dicembre» lunedì 14 dicembre 2026 dalle 20:00 alle 23:00:
scegli quale vince cambiando le date o le ore di una delle due". Cambia le date di una delle due. Una versione in bozza non va mai in
conflitto.

---

### Guardare il sito come sarà

Nel fondo della pagina **Palinsesto**, il riquadro **Guarda il sito il giorno...**:

1. Scegli il giorno (14 dicembre) e l'ora (19:00).
2. Scegli da quale pagina partire (la home).
3. Premi **Guarda il sito**. Si apre una scheda nuova del browser.

![Il sito come sarà](immagini/manuale-uso/320-anteprima.jpg)

Il sito è come sarà in quel momento, con tutte le versioni che valgono allora; in fondo allo schermo una barra blu dice "Anteprima del
palinsesto: il sito come sarà lunedì 14 dicembre 2026 alle 19:00. Solo tu la vedi". I link del sito portano con sé lo stesso momento,
così puoi girare tutte le pagine. Chi visita il sito non vede niente di questo. Dalla scheda di una versione c'è anche **Guarda il
sito quando comincia**.

---

### Hai corretto la pagina di sempre: portare la correzione

Succede: prepari le Ferie di Natale a novembre e a dicembre correggi un dettaglio nei Contatti di sempre (il numero di telefono, la
via). La versione è una copia di prima e la correzione lì non c'è.

![L'avviso nella dashboard](immagini/manuale-uso/320-dashboard.jpg)

Il pannello te lo dice nella **dashboard** ("Hai corretto la pagina di sempre dopo aver preparato la versione programmata «Ferie di
Natale» (Contatti)...") e nella scheda della versione.

![La correzione da portare](immagini/manuale-uso/320-correzione.jpg)

1. Premi **Apri** nella dashboard (o apri la versione dal palinsesto).
2. Premi **Guarda la differenza**: vedi cosa hai cambiato nella pagina di sempre, prima e dopo.
3. Premi **Porta la correzione anche qui**. Il pannello rimette nella versione i widget che hai cambiato nella pagina di sempre e lo
   dice ("1 widget corretto anche in questa versione").
4. Se non vuoi portarla (per esempio era una cosa che nella versione non serve), premi **Lascia com'è**: l'avviso sparisce.

Quando **Porta la correzione** non fa niente, e perché: se nella pagina di sempre hai aggiunto, tolto o spostato pezzi, o se gli
stessi widget li hai cambiati anche nella versione, il pannello non indovina: non tocca niente e te lo dice. Fai la correzione a mano
nell'editor della versione, poi premi **Lascia com'è**.

---

### La parola chiave della pagina

Se la pagina ha una **parola chiave** (SEO della pagina, capitolo 23) e la versione cambia il titolo principale togliendola, nella
scheda esce un avviso giallo. Non blocca niente: per una sera va bene; per una versione lunga (le ferie) rimetti la parola chiave nel
titolo.

---

### Google

- L'indirizzo della pagina non cambia mai, e nemmeno il titolo e la descrizione per Google.
- Quando una versione a date comincia o finisce, il sito aggiorna la data della pagina nella mappa del sito e, se è acceso, avvisa i
  motori con IndexNow (capitolo 23). Le versioni a fasce orarie no: tornano ogni settimana.

### Cestino e Pulizia

- Se metti una pagina nel cestino, le sue versioni ci vanno con lei; se la ripristini, tornano.
- **Impostazioni > Pulizia** propone di togliere le versioni finite da più di 90 giorni (voce "Versioni del palinsesto finite"). Non
  le toglie mai da sola.
- La copia del sito, gli snapshot degli aggiornamenti e Cambia database portano anche il palinsesto.

---

### Se qualcosa non va

| Cosa vedi | Cosa fare |
|---|---|
| La pagina che vuoi non c'è nella tendina **Pagina** | Il palinsesto lavora sulle pagine **pubblicate** fatte con l'**editor visuale**. Pubblica la pagina o aprila nell'editor |
| La versione non esce sul sito all'ora giusta | Controlla lo **Stato** (Programmata, non Bozza), le ore (sono quelle del sito) e che la fine sia dopo l'inizio. Guarda il sito a quell'ora con **Guarda il sito il giorno...** |
| "Si sovrappone a..." | Due versioni della stessa pagina nello stesso momento: sposta le date di una delle due |
| Trascinando, la barra torna indietro | Il messaggio sopra il palinsesto dice perché (di solito un conflitto) |
| L'avviso giallo delle correzioni non sparisce | Premi **Porta la correzione anche qui** oppure **Lascia com'è** |

### Checklist

- [ ] La versione è della pagina giusta e ha un nome che riconosco.
- [ ] Ho cambiato la versione nell'editor visuale e ho premuto **Salva la versione**.
- [ ] Inizio e fine sono giusti (la fine è il momento in cui torna la pagina di sempre).
- [ ] Per le fasce orarie ho spuntato i giorni e scritto le fasce.
- [ ] Lo stato è **Programmata**.
- [ ] Ho guardato il sito com'è nel momento della versione con **Guarda il sito il giorno...**.
- [ ] Nessun avviso giallo delle correzioni resta aperto.
