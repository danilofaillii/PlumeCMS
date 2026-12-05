# Manuale d'uso, 3.1.0: SEO e AI (pacchetto D)

Testo da unire al capitolo 23 "Farsi trovare: SEO e AEO" del manuale d'uso (`cms/docs/manuale-uso.md`). Le schermate sono in
`cms/docs/immagini/manuale-uso/310-seo-*.jpg`. Le sezioni vanno, nell'ordine: dopo "Il pannello SEO e AEO" la prima, dopo "La salute
dei link" la seconda (la sostituisce in parte: tiene il resto), dopo "Le immagini e Google" la terza, in fondo al capitolo le altre.

---

### I contenuti esclusi da Google

![Esclusi da Google](immagini/manuale-uso/310-seo-esclusi.jpg)

**A cosa serve.** Un contenuto con "non indicizzare" non esce nei risultati di Google. A volte è voluto (la pagina di ringraziamento,
una prova), a volte è rimasto per sbaglio: un articolo escluso mesi fa e poi dimenticato, i termini del glossario che il sito esclude
di partenza. Dalla 3.1.0 il pannello lo dice e ti lascia scegliere: non cambia mai niente da solo.

![Gli avvisi nella dashboard](immagini/manuale-uso/310-seo-dashboard.jpg)

Dove lo vedi:

- nella **dashboard**, una riga gialla: "5 contenuti sono esclusi da Google (termini del glossario 3, articoli 2): è voluto?";
- in **SEO e AEO > Esclusi da Google**, l'elenco diviso per tipo, con il motivo di ogni esclusione;
- in **SEO e AEO > Motori di ricerca**, nel controllo "I motori riescono a leggere il sito?", la riga **Contenuti esclusi**.

Passi:

1. Nella dashboard premi **Apri** accanto alla riga "contenuti esclusi da Google". Si apre **Esclusi da Google**.
2. Guarda il **Riepilogo**: quanti contenuti sono esclusi in tutto e per tipo (articoli, pagine, categorie, termini del glossario).
3. In ogni tipo, la colonna **Perché è escluso** dice da dove viene il "non indicizzare":
   - **scelto nella scheda del contenuto**: lo hai scelto tu (o chi lavora con te) nella voce Indicizzazione;
   - **la regola per tutti i ... dice "non indicizzare"**: è la regola del tipo in **Globale SEO > Indicizzazione per tipo**;
   - **i termini del glossario sono esclusi di partenza**: il sito li ha sempre esclusi;
   - **lo decide un modulo del sito**: qui non si cambia.
4. Se un contenuto deve tornare su Google, premi **Torna a indicizzare** nella sua riga. Per una regola che vale per tutto il tipo il
   pulsante si chiama **Indicizza tutto il tipo** e chiede conferma.
5. Se invece tutto l'elenco è voluto, premi **È voluto: non avvisarmi più**. La dashboard tace finché l'elenco non cambia (un
   contenuto nuovo escluso, o uno che torna).

Nella stessa pagina, il riquadro **Esclusi di proposito** ricorda le pagine fuori da Google di partenza perché ripetono contenuti che
ci sono già: tag, archivi per data, pagine 2, 3... Non entrano nel conto.

Da sapere: un articolo rimesso a **Normale** dall'editor (linguetta SEO, Indicizzazione) ora torna davvero su Google. Prima della
3.1.0 poteva restare escluso se era stato escluso dalla scheda.

- [ ] Ho guardato l'elenco degli esclusi e ogni riga è voluta.
- [ ] Ho rimesso a "indicizzare" quello che era rimasto per sbaglio.

---

### I link rotti: il controllo di ogni giorno e la correzione con un clic

![I link rotti con la correzione](immagini/manuale-uso/310-seo-link-rotti.jpg)

**A cosa serve.** Un link interno che porta a "pagina non trovata" fa perdere chi visita e i motori. Dalla 3.1.0 il sito li cerca da
solo una volta al giorno (con il giro quotidiano, a pezzi, senza rallentare il sito) e li corregge con un clic.

Dove lo vedi:

- nella **dashboard**: "Il controllo del giro quotidiano ha trovato 2 link interni rotti (per esempio in «Bottega Rossi, nota 03»):
  correggili con un clic.";
- in **SEO e AEO > Salute dei link**, riquadro **Link rotti**: per ogni link la pagina dove sta, il link e perché è rotto.

Passi:

1. Nella dashboard premi **Apri** accanto alla riga dei link rotti. Si apre **Salute dei link** al riquadro **Link rotti**.
2. Nella riga del link, casella **Pagina giusta**: premi **Scegli dal sito** e scegli la pagina dove il link deve portare (oppure
   scrivi l'indirizzo, per esempio `/servizi/`).
3. Scegli come correggere:
   - **Cambia il link in questa pagina**: il link viene riscritto nel testo e nel disegno dell'editor di quella pagina sola;
   - **Redirect 301 da questo indirizzo**: chi apre l'indirizzo rotto arriva alla pagina scelta. Vale per tutti i link che puntano lì
     e anche per chi arriva da fuori (un altro sito, un vecchio segnalibro). Chiede conferma.
4. Compare un messaggio verde e la riga sparisce.
5. Sotto la tabella, **Controlla adesso** rifà il controllo subito, senza aspettare il giro di domani. La riga accanto dice quando è
   stato fatto l'ultimo controllo e quanti link rotti ha trovato.

- [ ] Nella dashboard non c'è la riga dei link rotti.
- [ ] Per un indirizzo vecchio molto linkato ho scelto il redirect 301, per un errore di battitura "Cambia il link".

---

### Le immagini con l'alt uguale al nome del file

![Alt da scrivere](immagini/manuale-uso/310-seo-alt.jpg)

**A cosa serve.** "vetrina-bottega-rossi-a1b2c3" o "IMG_2041.jpg" come testo alternativo non dicono cosa c'è nella foto: né a chi usa
un lettore di schermo, né a Google. Dalla 3.1.0 il pannello li tratta come alt da scrivere.

- In **Media > Dati delle immagini**, filtro **Senza alt**, le foto con l'alt uguale al nome del file hanno la scritta **Alt da
  scrivere: ora è il nome del file**. Quando il pannello riesce a proporre un testo (dal titolo della foto, dalla descrizione o dal
  nome del file ripulito) c'è il pulsante **Usa la proposta**: lo scrive nella casella e lo salva.
- Nella **Tabella SEO** la colonna si chiama **Alt da scrivere** e conta anche questi.
- Se scrivi il nome del file come alt, il pannello non lo salva: "Questo testo è il nome del file: scrivi cosa si vede nella foto".
- Sul sito, se una pagina ha l'alt uguale al nome del file e la libreria ha un alt vero per quella foto, esce quello della libreria.

Passi:

1. Apri **Media > Dati delle immagini**, filtro **Senza alt**.
2. Cerca le foto con **Alt da scrivere**.
3. Premi **Usa la proposta** se va bene, oppure scrivi nella casella cosa si vede ed esci dalla casella: si salva da solo.

- [ ] Nessuna foto usata nelle pagine ha come alt il nome del file.

---

### La ricerca nell'header

![La lente della ricerca](immagini/manuale-uso/310-seo-cerca.jpg)

**A cosa serve.** Chi arriva cerca subito quello che gli serve; anche i motori riconoscono un sito con la ricerca. Dalla 3.1.0 il
widget **Ricerca** (gruppo Tema) ha la voce **Aspetto**:

- **Casella sempre aperta**: come prima;
- **Lente che apre la casella (per l'header)**: una piccola lente; un clic (o Invio) apre la casella, Invio cerca. Funziona anche senza
  JavaScript e con la tastiera.

Le installazioni nuove hanno la lente nell'header di partenza, accanto al menu. Un sito già fatto tiene il suo header: per aggiungerla
apri **Editor > Header e footer**, l'header del sito, e trascina il widget **Ricerca** accanto al menu, con **Aspetto: Lente**.

- [ ] Nell'header c'è la lente, e una ricerca porta ai risultati.

---

### Autore e data negli articoli

![Autore e data](immagini/manuale-uso/310-seo-autore.jpg)

**A cosa serve.** Google e le AI si fidano di più di un articolo che dice chi l'ha scritto e quando. Dalla 3.1.0 ogni articolo mostra
**Scritto da** con il nome e la data, e li scrive anche nei dati per Google (l'autore con il nome e, se c'è, la sua pagina; la data di
uscita e quella di modifica).

Il nome viene, nell'ordine: dal profilo dell'autore (SEO e AEO, Autori), dal campo Autore della scheda, dalla persona di Schema e AEO,
dall'autore predefinito, dal nome del sito. Quando l'autore è il nome del sito, per Google è l'organizzazione.

Per toglierli dalla pagina tenendoli per i motori:

1. Apri **SEO e AEO > Globale SEO**, riquadro **Articoli, blog e robot delle AI**.
2. Spunta **Nascondi autore e data negli articoli** e premi **Salva**.

![Il riquadro Articoli, blog e robot delle AI](immagini/manuale-uso/310-seo-interruttori.jpg)

Autore e data restano nei dati per Google e per chi usa un lettore di schermo; spariscono solo alla vista.

Nello stesso riquadro:

- **Dichiara nel robots.txt i robot delle AI che possono leggere il sito** (acceso): il robots.txt nomina uno per uno i robot delle
  AI che non hai bloccato, con il permesso di leggere il sito. Quelli che blocchi restano bloccati.
- **Pagine 2, 3... del blog e delle categorie nella sitemap** (acceso).
- **Elenco delle categorie in cima al blog** (acceso): chi visita arriva a ogni categoria in un clic.
- **Descrizione per Google mai vuota** (acceso): se un contenuto non ne ha una, la descrizione del blog, poi quella del sito, poi
  l'inizio del testo.

---

### Le pagine 2, 3... del blog

![La pagina 2 del blog](immagini/manuale-uso/310-seo-pagina2.jpg)

Dalla 3.1.0 le pagine seguenti del blog, delle categorie e dei tag (e della pagina Blog fatta con l'editor):

- hanno nel titolo grande, piccolo sotto, **Pagina 2 di 4**: chi arriva da Google capisce dove si trova;
- mostrano l'introduzione del blog solo nella prima pagina;
- hanno i numeri di tutte le pagine (1, 2, 3 ... ultima) con **Precedenti** e **Successivi**;

  ![La paginazione](immagini/manuale-uso/310-seo-paginazione.jpg)

- entrano nella sitemap (si spegne in Globale SEO).

Non c'è niente da fare: succede da solo.
