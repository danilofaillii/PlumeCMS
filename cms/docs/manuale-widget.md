# Manuale d'uso: l'editor e i widget

Versione del manuale: plumeCMS 3.5.0, 8 dicembre 2026.

> **I cinque volumi del manuale d'uso.** I capitoli hanno lo stesso numero in tutti i volumi: quando un capitolo ne cita
> uno che sta in un altro volume, lo dice fra parentesi, per esempio "capitolo 25 (manuale sicurezza)".
>
> - **Manuale generale**: le funzionalità generali; capitoli 1-7, 12-17, 22, 23, 41, 45, 52-56, 62, 64 e 65, la checklist finale e i problemi frequenti.
> - **Manuale widget** (questo): l'editor visuale e i widget; capitoli 8-11, 46-51 e 57.
> - **Manuale marketing**: newsletter, form, social e gli addon; capitoli 18-21, 31-38, 40 e 61.
> - **Manuale CRM**: contatti, trattative, attività e l'area dei commerciali; capitolo 44.
> - **Manuale sicurezza**: utenti, email, sicurezza, aggiornamenti, copie, Hubble, i collegamenti con altri programmi, i moduli personalizzati, il database in sola lettura e l'accesso con l'impronta o il volto; capitoli 24-30, 39, 43, 58-60 e 63.
> - Per chi costruisce un tema c'è a parte il **manuale dei temi**.

Questo volume racconta l'editor visuale: com'è fatto e come si costruisce una pagina (capitoli 8-11), le capacità e i widget arrivati con la 3.0.0 (capitoli 46-51) e i widget per cercare e filtrare gli articoli della 3.5.0 (capitolo 57). Se è la prima volta che apri il pannello, comincia dai capitoli 1, 2 e 3 del manuale generale.

## 8. L'editor visuale: com'è fatto

**A cosa serve.** L'editor è il cuore di plumeCMS: costruisci le pagine trascinando **sezioni**, **colonne** e
**widget**, e vedi subito come vengono. Si apre da **+ Pagina**, da **Home nell'editor**, oppure dal pulsante **Apri
nell'editor visuale** nella scheda di ogni contenuto.

![L'editor, con la home di Studio Prova](immagini/manuale-uso/08-editor.jpg)

1. **Le quattro linguette del pannello di sinistra**: **Widget** (i mattoncini da mettere nella pagina), **Sezioni**
   (le sezioni pronte, capitolo 10), **Modifica** (le impostazioni dell'elemento scelto), **Navigatore** (l'albero
   della pagina: utile quando gli elementi sono tanti).
2. **La tela**: la pagina come la vedranno le persone. Fai clic su un elemento per sceglierlo, doppio clic per
   modificarlo.
3. **Computer, tablet, telefono**: la tela si stringe alla misura scelta. Molte impostazioni si possono dare diverse
   per ogni misura.
4. **Annulla e ripeti** (anche con Ctrl+Z e Ctrl+Y).
5. **Impostazioni** della pagina: titolo, indirizzo, titolo e descrizione per Google, stato, header e footer.
6. **Revisioni**: tutte le versioni salvate, capitolo 12 (manuale generale).
7. **Vedi la pagina** sul sito, in una scheda nuova.
8. **Salva bozza**: salva senza cambiare il sito.
9. **Pubblica**: manda online. Chiede conferma.

Accanto a **Annulla** c'è lo stato della pagina: "Tutto pubblicato", "Modifiche non salvate", "Bozza salvata, non
ancora pubblicata".

Sotto il nome della pagina, in alto, compare **Manca il titolo principale (H1)** quando la pagina non ha un Titolo di
livello H1: Google lo usa per capire di cosa parla la pagina. Aggiungi un widget **Titolo** e scegli il livello H1. Negli
header, nei footer e nel riquadro in fondo agli articoli l'avviso non c'è (non devono avere un H1): sotto il nome trovi
"Header: la testata delle pagine", "Footer: il piede delle pagine", "Riquadro in fondo a ogni articolo".

**Con la tastiera.** Le quattro linguette si scelgono con le **frecce** sinistra e destra (Inizio e Fine portano alla
prima e all'ultima). Nella linguetta **Widget** ogni widget si raggiunge con **Tab** e si aggiunge con **Invio** o
**Spazio**, come con il clic. L'elemento che ha il fuoco ha sempre un contorno colorato.

**Al telefono.** L'editor visuale si usa da computer o tablet: sul telefono la tela non ci sta. Aprendolo da un telefono
compare un riquadro che lo dice e dà il link alla **scheda** della pagina, da cui puoi cambiare titolo e testi.

### Sezioni, colonne, widget

Ogni pagina è una pila di **sezioni** (le fasce orizzontali). Ogni sezione ha da una a quattro **colonne**. Dentro le
colonne ci sono i **widget**: titoli, testi, immagini, pulsanti, gallerie, prezzi, domande frequenti, mappe, form e
molti altri, 107 in tutto.

- Per **aggiungere un widget**: fai clic su un elemento della tela, poi sul widget nella linguetta **Widget**: entra
  sotto l'elemento scelto. Oppure trascinalo dove vuoi. In cima alla linguetta, **Cerca un widget...** trova un widget
  per nome; se nessun widget ha quel nome, la linguetta lo dice ("Nessun widget con questo nome").
- Per **aggiungere una sezione**: premi il **+** viola in fondo a una sezione; la nuova nasce sotto. Oppure, nel
  Navigatore, **+ Aggiungi una sezione**.
- Per **spostare** una sezione trascinala dalla sua maniglia **⋮⋮ Sezione**; un widget lo trascini direttamente.

### Il pannello Modifica

Doppio clic su un elemento, e a sinistra si apre **Modifica**.

![Il pannello Modifica, con l'Apertura scelta](immagini/manuale-uso/08-modifica.jpg)

1. **Contenuto, Stile, Avanzate**: le tre schede di ogni elemento. **Contenuto** è cosa dice (testi, immagini, link).
   **Stile** è come appare (colori, caratteri, misure, bordi, ombre). **Avanzate** sono margini, animazioni, visibilità
   per misura dello schermo, classi CSS.
2. **Sposta su, sposta giù, duplica, elimina** l'elemento scelto. Gli stessi pulsanti compaiono anche sulla tela,
   sopra l'elemento.

**"come il sito".** Molte misure (dimensione del testo, interlinea, spazi, livello...) hanno una casella e un cursore.
Finché non scegli un valore, la casella dice **come il sito** e il cursore è grigio: vuol dire che vale quello deciso in
Stile del sito (capitolo 13, manuale generale), non zero. Appena sposti il cursore o scrivi un numero, il valore diventa tuo.

**Allineare ogni parte.** Nella scheda **Stile** ogni widget ha **Allineamento di tutto il widget**: sinistra, centro,
destra o giustificato, per tutto quello che c'è dentro. E ogni parte di testo che ha la sua **Tipografia** (occhiello,
titolo, testo sotto il titolo, nome, ruolo, prezzo...) ha subito sotto il suo **Allineamento**: vale solo per lei e vince
su quello di tutto il widget. Il primo pulsante (Ø) vuol dire "come il widget".

*Esempio.* Nel widget **Titolo** vuoi occhiello e titolo al centro e il testo sotto a sinistra: in Stile, alla voce
Titolo, scegli **Allineamento di tutto il widget > Centro**; poi apri **Testo sotto il titolo** e scegli
**Allineamento del testo sotto > Sinistra**. Anche questi hanno il pallino del monitor: sul telefono puoi allineare in
un altro modo.

**Solo tablet, solo telefono.** Accanto al nome di alcune impostazioni c'è il **pallino del monitor**: dice per quale
misura stai scrivendo, e ogni clic passa alla misura dopo (computer, tablet, telefono, come i pulsanti in alto). Quando un valore vale solo
per il tablet o solo per il telefono, accanto al pallino compare la scritta **solo tablet** o **solo telefono**: sul
computer quella misura resta com'era.

### Un link a una pagina del sito, senza scriverlo

Dove il pannello chiede un link (il pulsante dell'Apertura, un invito all'azione, un'immagine, una parola del testo, il
pulsante di un popup, una voce del menu...) accanto alla casella c'è il pulsante **Scegli dal sito**. Lo premi, scrivi due
lettere del titolo della pagina, la scegli: il link entra da solo nella casella. Non serve più ricordare come si chiama
l'indirizzo di una pagina, né copiarlo dal browser.

La casella resta scrivibile come prima: se il link porta a un altro sito (per esempio `https://www.instagram.com/...`), lo
scrivi a mano.

![Il link con Scegli dal sito](immagini/manuale-uso/08-scegli-dal-sito.jpg)

1. La **casella** del link: dopo la scelta ci leggi l'indirizzo della pagina, per esempio `/contatti/`.
2. **Scegli dal sito** apre la finestra.

![La finestra Scegli dal sito](immagini/manuale-uso/08-scegli-finestra.jpg)

Nella finestra:

1. **Cerca nel titolo**: scrivi una parte del titolo (per esempio "cont" per Contatti). Non importano maiuscole e
   minuscole. L'elenco si aggiorna mentre scrivi.
2. **Tutto il sito**: la tendina restringe a un tipo: pagine, articoli, categorie, tag e, se hai acceso gli addon, eventi,
   prodotti e negozio, corsi, area riservata.
3. Ogni riga dice il **titolo**, il **tipo** (Pagina, Articolo, Evento...) e l'**indirizzo**. Fai clic su quella che vuoi:
   la finestra si chiude e il link è nella casella. La pagina già scelta ha il bordo colorato.
4. Il segno giallo **bozza** vuol dire che la pagina non è ancora pubblicata: puoi sceglierla lo stesso (per esempio se
   stai preparando le due pagine insieme), ma chi visita il sito la vedrà solo quando la pubblichi. **programmato** vuol
   dire che uscirà da sola in un giorno che hai già deciso.
5. **Oppure scrivi un indirizzo**: per un link a un altro sito, a un'email (`mailto:...`) o a un telefono (`tel:...`).

Con la tastiera: il cursore è già nella ricerca; **freccia giù** porta alla prima riga, le **frecce** si muovono fra le
righe, **Invio** sceglie, **Esc** chiude senza cambiare niente.

Al telefono la finestra prende tutto lo schermo: si sceglie con un tocco, **Chiudi** è in fondo.

**Nei testi.** Nel widget Testo (e nella newsletter) il pulsante con la catena nella barra degli strumenti apre la stessa
finestra:
- se hai selezionato una o più parole, quelle parole diventano il link;
- se non hai selezionato niente, nel testo entra il titolo della pagina scelta, già come link.
Per cambiare o togliere un link che c'è già, fai clic sul link nel testo: compare il fumetto di sempre con **Modifica** e
**Rimuovi**. Dalla 3.16.0 i link nuovi dei testi si aprono nella stessa scheda, a meno che tu non spunti **Apri in una nuova
scheda** nella finestra (sotto). I link scritti prima si aprivano tutti in una scheda nuova, e restano così.

### Aprire un link in un'altra scheda

Accanto a ogni link c'è la spunta **Apri in una nuova scheda**: nei widget (anche dentro ogni voce di Pulsanti, Schede con
link, Elenco e degli altri widget con voci), nella finestra del link dei testi, nelle voci del menu, nel pulsante di un
popup, nel pulsante «Continua» dei form e nel pulsante dei risultati dei test. Con la spunta, chi fa clic resta sul tuo sito
e il link si apre in una scheda nuova del browser. Senza spunta il link si apre nella stessa scheda, come sempre.

Esempio: nella pagina Contatti un pulsante "Il nostro listino" porta al listino su un altro sito, e vuoi che chi lo apre
non perda la pagina dei contatti.

![La spunta Apri in una nuova scheda](immagini/manuale-uso/3160-link-campo.jpg)

1. Fai doppio clic sul pulsante nella pagina: si apre il pannello **Modifica**.
2. Nella casella **Link** scrivi l'indirizzo (o premi **Scegli dal sito**).
3. Spunta **Apri in una nuova scheda**.
4. Premi **Pubblica** e prova il pulsante sul sito: la pagina dei contatti resta aperta nella sua scheda.

Nei testi la spunta sta nella finestra del link, sotto l'elenco delle pagine:

![La finestra del link con la spunta](immagini/manuale-uso/3160-link-finestra.jpg)

1. Seleziona le parole che diventano il link e premi il pulsante con la catena.
2. Scegli la pagina, oppure apri **Oppure scrivi un indirizzo**.
3. Spunta **Apri in una nuova scheda** prima di scegliere (o prima di **Usa**).

Chi usa un lettore per non vedenti sente, dopo il testo del link, "si apre in una nuova scheda": il sito lo scrive da solo
in un testo nascosto, che a vista non si vede. Per questo la spunta si usa solo quando serve davvero (un altro sito, un
documento da tenere aperto): un sito che apre schede di continuo confonde chi lo visita. I link verso altri siti **non** si
aprono da soli in una scheda nuova: lo decidi tu, link per link.

Nelle email (newsletter, automazioni, risposte dei form) la spunta non c'è: i programmi di posta aprono già i link in una
finestra del browser.

**Se la pagina cambia indirizzo.** Se dopo cambi l'indirizzo di una pagina già pubblicata (nella sua scheda, campo
Indirizzo), il CMS crea da solo un rimando dal vecchio indirizzo al nuovo: i pulsanti che avevi già fatto continuano a
portare alla pagina giusta. Per le pagine **in bozza** il rimando non si crea: se cambi l'indirizzo di una bozza che avevi
già scelto in un pulsante, rifai la scelta. Lo stesso vale per eventi, prodotti e corsi: se cambi il loro indirizzo,
rifai la scelta nei pulsanti che li aprono. Le voci del menu scelte dal sito, invece, seguono la pagina da sole.

**Checklist**

- [ ] So distinguere sezione, colonna e widget.
- [ ] So aprire il pannello Modifica (doppio clic) e trovare le schede Contenuto, Stile, Avanzate.
- [ ] So che **Salva bozza** non cambia il sito e **Pubblica** sì.
- [ ] Per i link a pagine del mio sito uso **Scegli dal sito**, non scrivo l'indirizzo a mano.
- [ ] Ho spuntato **Apri in una nuova scheda** solo per i link che devono lasciare aperta la pagina (altri siti, documenti).
- [ ] Se ho scelto una pagina con il segno **bozza**, l'ho pubblicata prima di pubblicare il pulsante.
- [ ] Dopo aver pubblicato, ho fatto clic sul pulsante sul sito e si è aperta la pagina giusta.
- [ ] Se ho cambiato l'indirizzo di una pagina in bozza, di un evento o di un prodotto, ho rifatto la scelta nei pulsanti
      che la aprono.
- [ ] Nelle email (newsletter) il link comincia con `https://`.

### I widget per le attività

Sette widget pensati per chi ha un negozio, uno studio, un locale. Li trovi nella linguetta **Widget**, come gli altri.

![Orari di apertura e Recensioni sul sito](immagini/manuale-uso/08-attivita.jpg)

| Widget | A cosa serve | Cosa scrivere |
|---|---|---|
| **Orari di apertura** | I giorni con gli orari, e in alto "Aperto ora, chiude alle 19:00" oppure "Chiuso ora, apre domani alle 9:00", che si aggiorna da solo | Un giorno per riga: `9:00-13:00, 15:00-19:00`, `Chiuso`, `24 ore`. In **Ferie e chiusure** le date (`2026-08-10`): in quei giorni il widget dice Chiuso e il motivo |
| **Barra contatti (telefono)** | Una fascia fissa in fondo allo schermo, solo sul telefono: Chiama, WhatsApp, Indicazioni, Scrivici | Il numero, il numero WhatsApp con il prefisso (39...), l'indirizzo, l'email: un pulsante per ognuno che scrivi |
| **Recensioni** | Il voto medio con le stelle, alcune recensioni e il pulsante "Lasciaci una recensione" | Il voto (4,8), quante sono, dove (Google); le recensioni copiale con il permesso di chi le ha scritte; nel link del pulsante l'indirizzo che Google ti dà per farti recensire |
| **Prima e dopo** | Due foto una sopra l'altra, con una linea da trascinare: il lavoro prima e dopo | Due foto con la stessa inquadratura |
| **Squadra** | Le persone, con foto, ruolo, due righe e i contatti | Senza foto escono le iniziali |
| **Slider** | Più aperture che scorrono, ognuna con foto, titolo e pulsante | Una slide per messaggio, non più di quattro |
| **Eventi** | Le serate, i corsi, le aperture straordinarie, in ordine di data | La data come `2026-11-21`: quando l'evento è passato sparisce da solo |

Orari ed Eventi mettono anche i dati che Google sa leggere (si spengono dalla sezione Aspetto o Elenco). Le recensioni
no, apposta: Google non mostra le stelle che un'attività scrive di sé.

**Checklist**

- [ ] Negli orari ho scritto anche i giorni di chiusura e le ferie.
- [ ] Ho aperto il sito dal telefono e la barra dei contatti chiama il numero giusto.

### Altri cinque widget: ristoranti, alloggi, gallerie, servizi esterni

Dalla 2.1.0 ci sono cinque widget in più: **Menu del ristorante**, **Richiesta di prenotazione**, **Galleria con
filtri**, **Loghi e testo scorrevoli**, **Contenuto esterno (con consenso)**. Si trovano nella linguetta **Widget**: il
modo più veloce è scrivere una parte del nome nella casella **Cerca un widget...** in cima alla linguetta.

Due esempi lungo tutta la sezione: la **Trattoria da Anna** (ristorante, Bologna) e il **B&B Le Colline** (tre camere,
nelle Langhe).

Per aprire una pagina nell'editor: **Pagine**, passa con il mouse sopra la pagina e premi **Editor visuale**.

#### Il menu del ristorante

Mostra il menu diviso in sezioni (Antipasti, Primi...), con prezzi, foto, allergeni ed etichette come Vegano o Piccante.
Google lo legge come menu.

**Esempio: il menu della Trattoria da Anna.**

![Il menu del ristorante sul sito](immagini/manuale-uso/08-menu-ristorante.jpg)

1. Apri la pagina Menu nell'editor.
2. Nella linguetta **Widget** cerca "Menu" e trascina **Menu del ristorante** (gruppo Elementi) nella pagina. Compare un
   menu d'esempio con quattro piatti.
3. Doppio clic sul menu. Nella sezione **Menu** apri **Piatti**, poi il primo piatto, e scrivi:
   - **Sezione (Antipasti, Primi...)**: `Antipasti`;
   - **Nome del piatto**: `Tagliere di salumi`;
   - **Descrizione**: `Mortadella, prosciutto, crescentine`;
   - **Prezzo**: `14` (sul sito diventa "14 €"; per i centesimi scrivi `9,50`);
   - **Allergeni**: `1, 7` oppure `glutine, latte`. Sotto la casella c'è l'elenco dei 14 numeri;
   - **Foto (facoltativa)**, se vuoi;
   - le spunte **Vegano**, **Vegetariano**, **Senza glutine**, **Piccante**, **Novità**, se servono.
4. Premi **+ Aggiungi** per ogni piatto. I piatti con la stessa sezione stanno insieme; le sezioni escono nell'ordine in
   cui le scrivi la prima volta.
5. **Il menu del giorno.** In **Sezioni con una nota o solo in certi giorni** premi **+ Aggiungi** e scrivi:
   - **Sezione (lo stesso nome scritto nei piatti)**: `Menu del giorno`;
   - **Nota sotto il titolo (facoltativa)**: `Solo a pranzo`;
   - **Solo in questi giorni (vuoto: sempre)**: `lun-ven`.
   Sul sito il sabato e la domenica la sezione non c'è; negli altri giorni ha l'etichetta "Oggi". Nell'editor si vede
   sempre, con scritto "Solo lunedì, martedì..." e "(sul sito si vede solo quei giorni)".
6. Nella sezione **Allergeni** scegli la **Legenda**: **Solo gli allergeni presenti nel menu** oppure **Tutti i 14
   allergeni**. Se vuoi, correggi la **Nota sugli allergeni**.
7. Nella sezione **Aspetto**: **Colonne** (due al computer, una al telefono: si cambia con l'icona dello schermo accanto),
   **Valuta**, **Mostra le foto dei piatti**, **Dati per Google (menu)**.
8. Premi **Pubblica**, poi **Vedi la pagina**.

Cosa deve comparire: le sezioni con una riga sotto il titolo, i piatti con i puntini fino al prezzo, i numeri degli
allergeni in piccoli cerchi e, in fondo, la legenda "Allergeni".

#### La richiesta di prenotazione

Un modulo per chiedere un tavolo (data, ora, persone) o un alloggio (arrivo, partenza, ospiti). La richiesta arriva per
email: **non è una prenotazione confermata**, la confermi tu rispondendo. Il modulo lo dice anche a chi scrive. Se vuoi
orari, posti e conferme automatiche c'è l'addon Prenotazioni (capitolo 32, manuale marketing): con l'addon acceso, nel pannello Modifica del
widget c'è scritto "Hai l'addon Prenotazioni acceso".

**Esempio: la Trattoria da Anna.**

1. Nell'editor trascina **Richiesta di prenotazione** (gruppo Dal sito) nella pagina, poi doppio clic sul widget.
2. **Cosa si prenota**: **Un tavolo (data, ora, persone)**.
3. **A chi arriva la richiesta (email)**: `prenotazioni@trattoriadaanna.it`. Fino a tre indirizzi, separati da una
   virgola. Se la lasci vuota, la richiesta va all'indirizzo degli avvisi del sito (Impostazioni, Posta in uscita,
   capitolo 25, manuale sicurezza). Dalla 2.2.0 questa casella la cambia solo un amministratore: un redattore la vede spenta, così le
   richieste dei clienti non possono finire a un indirizzo sbagliato.
4. Nella sezione **Campi**: **Quante persone al massimo** `12`, **Telefono obbligatorio**, il **Campo per le note**
   (allergie, seggiolone...), il **Testo del pulsante**. Nella sezione **Dopo l'invio** c'è il **Messaggio dopo l'invio**.
5. Premi **Pubblica**. Poi prova tu: compila il modulo sul sito, spunta la privacy e **Sono una persona**, premi **Invia
   la richiesta**. Deve comparire "Grazie, abbiamo ricevuto la tua richiesta...", e nella casella di posta l'email
   "Richiesta di prenotazione: ...". Con **Rispondi** scrivi direttamente al cliente. Dalla 2.31.0 l'email non ha il pulsante
   **Apri nel pannello**: rispondendo, il cliente riceverebbe sotto la tua risposta anche l'indirizzo del tuo pannello. Se lo
   vuoi lo stesso, si accende in **Impostazioni > Configurazione email**, riquadro **Gli avvisi che ricevi** (capitolo 25, manuale sicurezza).

**Esempio: il B&B Le Colline.** Come sopra, ma **Cosa si prenota**: **Un alloggio (arrivo, partenza, ospiti)**,
**Titolo** `Chiedi la disponibilità`, **Quante persone al massimo** `6`. Il cliente sceglie arrivo e partenza (la
partenza propone da sola il giorno dopo l'arrivo); l'email dice anche quante notti.

Tutte le richieste restano anche nel pannello: **Newsletter e form > Invii dei form**, linguetta **Richieste di
prenotazione**. In **Newsletter e form > Form** il form "Richieste di prenotazione" ha il segno **Dal widget**: nasce da
solo alla prima richiesta e non si mette nelle pagine con il widget Modulo.

#### La galleria con filtri

Una galleria con dei pulsanti sopra ("Tutti", "Matrimoni", "Ritratti"...) che mostrano solo le foto di quel tipo.

**Esempio: le camere del B&B Le Colline.**

![La galleria con filtri sul sito, con un filtro scelto](immagini/manuale-uso/08-galleria-filtri.jpg)

1. Trascina **Galleria con filtri** (gruppo Gallerie) nella pagina, poi doppio clic sul widget.
2. In **Immagini** premi **+ Aggiungi** per ogni foto. Per ognuna: scegli l'**Immagine**, scrivi il **Testo alternativo
   (cosa si vede)** per chi non vede, una **Didascalia** se vuoi, e le **Categorie (separate da una virgola)**:
   `Camera Rosa` oppure `Colazione`. Una foto può stare in due categorie: `Esterni, Colazione`.
3. I pulsanti nascono da soli dalle categorie. Nella sezione **Filtri**: **Pulsante per vedere tutte le foto** (si può
   togliere), il suo **Testo del pulsante** (Tutti) e la **Posizione dei pulsanti**.
4. Premi **Pubblica** e prova sul sito: un clic su "Colazione" lascia solo quelle foto; un clic su una foto la apre a
   tutto schermo e le frecce scorrono solo le foto del filtro. Funziona anche con la tastiera (Tab e Invio).

#### Loghi e testo scorrevoli

Una striscia che scorre senza fine: i loghi dei clienti o dei fornitori, oppure una frase ("Aperti anche la domenica ·
Prenota online").

1. Trascina **Loghi e testo scorrevoli** (gruppo Elementi) nella pagina. Parte con una frase d'esempio: doppio clic e
   cambiala in **Frase**.
2. Per i loghi: **Cosa scorre**: **Una fila di loghi**, poi in **Loghi** premi **+ Aggiungi** per ogni logo (**Logo**,
   **Nome (per chi non vede)**, **Link (facoltativo)**). Loghi della stessa altezza, su sfondo trasparente, vengono meglio.
3. Sezione **Movimento**: **Durata di un giro** (più alto, più lento: 30 secondi va bene), **Direzione**, **Si ferma al
   passaggio del mouse**, **Bordi sfumati**.
4. Sezione **Aspetto**: **Loghi in grigio che si colorano al passaggio** e **Altezza dei loghi**.

Chi ha chiesto al telefono o al computer meno animazioni vede la striscia ferma. Per tutti c'è un piccolo pulsante per
fermarla.

#### Il contenuto esterno: Calendly, Spotify, Google Calendar, Typeform, Booking.com

Mette nella pagina un calendario per gli appuntamenti, una playlist, un modulo... **solo dopo il clic** di chi visita,
con la frase sulla privacy. Prima del clic il servizio non riceve niente. Non si incolla codice: solo l'indirizzo.

**Esempio: gli appuntamenti con Calendly.**

1. Su Calendly copia il link della tua pagina (per esempio `https://calendly.com/trattoriadaanna/degustazione`).
2. Trascina **Contenuto esterno (con consenso)** (gruppo Interazione) nella pagina, doppio clic, e incolla il link in
   **Indirizzo da incollare**. **Servizio** lascialo su **Lo capisce dall'indirizzo**.
3. Nell'editor compare il riquadro "Contenuto di Calendly" con il pulsante e la frase "Sul sito il contenuto si carica
   solo dopo il clic della persona" (nell'editor non si carica niente).
4. Nella sezione **Consenso** puoi cambiare il **Testo del pulsante**, la **Frase sulla privacy** e il **Link
   dell'informativa privacy** (di solito `/privacy-policy/`).
5. Premi **Pubblica** e prova sul sito: **Mostra il contenuto di Calendly** carica il calendario.

Gli altri indirizzi che vanno bene:

- **Spotify**: il link di un brano, un album o una playlist (Condividi, Copia link).
- **Google Calendar**: Impostazioni del calendario, Integra il calendario, l'indirizzo che comincia con
  `https://calendar.google.com/calendar/embed?src=`, oppure l'ID del calendario.
- **Typeform**: il link del modulo (`https://...typeform.com/to/...`).
- **Booking.com**: il link della tua struttura. Booking non lascia mettere le sue pagine dentro altri siti: esce un
  riquadro con il pulsante **Vedi la disponibilità su Booking.com**, che apre Booking in una scheda nuova.

Se l'indirizzo non è di questi servizi, nell'editor compare un messaggio e sul sito non esce niente.

### Le infografiche disegnate

Nel gruppo **Infografiche** della linguetta **Widget**, accanto alle quattordici di sempre (passi, linea del tempo,
tabella...), ci sono sedici infografiche disegnate: forme, frecce e numeri, come in una presentazione fatta bene. Si
aggiungono come gli altri widget e partono con un esempio già scritto: cambi le voci e il disegno si rifà da solo.

![Le sedici infografiche disegnate, con i valori di partenza](immagini/manuale-uso/08-infografiche.jpg)

| Infografica | A cosa serve | Cosa compili |
|---|---|---|
| **Imbuto** | Quante persone restano a ogni passaggio (visite, contatti, appuntamenti, clienti) e dove se ne perdono di più | Da 3 a 6 **gradini**: nome e quanti. La **resa** fra un gradino e il precedente (28%) la calcola da sola |
| **Piramide a livelli** | Una gerarchia: la base regge tutto, la punta è la cosa più importante | Da 3 a 6 **livelli**, dalla punta alla base: nome e una riga di spiegazione |
| **Matrice a quattro quadranti** | Classificare le cose su due assi: urgente e importante, costo e valore | I nomi dei due **assi** e, per ogni **quadrante**, titolo, colore ed esempi (uno per riga) |
| **Ciclo** | Un metodo che non finisce: alla fine si riparte dal primo passo | Da 3 a 6 **tappe** con nome e colore, la scritta al centro |
| **Ciambella** | Le parti di un tutto in percentuale, con la più grande al centro | Da 2 a 6 **voci**: nome, percentuale, colore. Se il totale non fa 100, l'editor lo scrive sopra il disegno |
| **Cerchi che si toccano** | Quello che due o tre cose hanno in comune, e il punto dove si incontrano | Due o tre **cerchi** con nome e colore, la scritta dell'incrocio |
| **Ragnatela** | Un profilo su più aspetti, con il confronto fra prima e dopo | Da 4 a 8 **aspetti**; per ognuno il valore di prima e di dopo, da 0 a 10; i nomi della legenda |
| **Lancetta** | Un solo numero su una scala, con le zone rossa, gialla e verde | Valore, minimo, massimo, dove finiscono le prime due zone, se è meglio alto o basso, la riga sotto |
| **Iceberg** | La differenza fra il risultato che tutti vedono e il lavoro che c'è sotto | La frase sopra l'acqua e da 2 a 6 **voci** sotto |
| **Omini** | Una proporzione che si capisce a colpo d'occhio: 7 persone su 10 | Quanti, su quanti (fino a 20), la frase, il simbolo: persone, case, cuori o stelle |
| **Il viaggio** | Le tappe di un percorso con una meta: il percorso del cliente, il viaggio dell'eroe | Da 3 a 7 **tappe** con nome; la bandiera sull'ultima si spegne con un interruttore |
| **Bilancia** | Pro e contro di una scelta: la bilancia pende dalla parte che pesa di più | Le voci dei due piatti; **Da che parte pende**: da sola (dalla parte con più voci) o scelta da te |
| **Mappa di calore** | Dove si concentra qualcosa in una griglia: giorni e orari, mesi e servizi | I nomi delle **colonne** separati dalla virgola; per ogni **riga** il nome e un valore da 0 a 4 per colonna (`1 2 4 0`) |
| **Cerchi concentrici** | Tre livelli uno dentro l'altro, dal cuore all'esterno | Da 2 a 4 **cerchi**, dal più grande al centro: nome e una riga di spiegazione |
| **Barre al cento per cento** | Come si divide un tutto, e come cambia fra due momenti | Da 2 a 6 **voci** con il colore; da 1 a 4 **barre** con le percentuali nell'ordine delle voci (`55 25 5 15`), che fanno 100 |
| **Barre a confronto** | Numeri uno accanto all'altro: un capitale che cresce negli anni, gli anni per raddoppiare, costi a confronto | Da 2 a 8 **voci** con nome, valore e colore; la barra più lunga è il valore più alto, le altre in proporzione; **Dopo il numero** (€, anni, %) e l'interruttore per scrivere il valore alla fine della barra |

Testata, occhiello, titolo, colori, chiusura e firma si cambiano come nelle altre infografiche (scheda **Stile**, campo
**Tema**). Il titolo e l'occhiello della testata diventano bianchi o neri da soli, secondo il colore che scegli: si leggono
sempre. Le scritte sopra i colori pieni (i gradini dell'imbuto, le tappe del ciclo) fanno lo stesso.

**Più grande.** Di partenza un'infografica è larga al massimo 700 pixel, e in una colonna che centra i widget si stringe
ancora. Per ingrandirla quanto vuoi, vale per tutte e trenta:

1. Fai clic sull'infografica nella pagina.
2. Nel pannello a sinistra apri la scheda **Stile**.
3. Il primo campo è **Larghezza dell'infografica**: scegli l'unità (**%**, **px** o **vw**) e scrivi il numero. **100%** riempie la
   colonna, **60%** ne prende poco più di metà, **1000 px** la fa larga mille pixel (mai più della colonna).
4. Con le icone del computer, del tablet e del telefono in alto puoi dare una misura diversa a ogni schermo.
5. Il disegno e le sue scritte crescono con la scheda. Il campo vuoto lascia l'infografica com'era.

**Al telefono** ogni infografica si ridisegna stretta: le scritte restano grandi come al computer e alcune si spostano
(la legenda della ciambella va sotto, il viaggio sale dal basso verso l'alto, le spiegazioni dei cerchi concentrici vanno
sotto il disegno).

**Scritte lunghe.** Un nome troppo lungo va a capo e, se non ci sta, finisce con i puntini: sul sito non esce mai dal
disegno. Le voci in più (un settimo gradino, un quarto cerchio) restano salvate ma non si vedono, e l'editor lo scrive
sopra il disegno; queste note sul sito non compaiono.

**Esempio.** Lo Studio Rossi vuole mostrare da dove arrivano i clienti.

1. Nella linguetta **Widget** scrivi `ciambella` in **Cerca un widget...** e fai clic su **Ciambella**: entra nella pagina
   con l'esempio.
2. In **Voci** apri **Passaparola**, scrivi `Amici e clienti` nel nome e `50` in **Percentuale**. Sopra il disegno compare
   "Le percentuali fanno 105%": porta **Google** a `25`, e la nota sparisce.
3. In **Titolo** scrivi `Da dove arrivano i nostri clienti`, poi **Pubblica**.

**Checklist delle infografiche**

- [ ] Le percentuali della ciambella e di ogni barra al cento per cento fanno 100 (sopra il disegno non c'è la nota).
- [ ] Nessuna nota "Si vedono solo..." sopra il disegno: ho tolto le voci che non servono.
- [ ] I nomi sono corti: niente puntini alla fine delle scritte.
- [ ] Ho guardato la pagina anche dal telefono.

### Scorri di lato: le pagine che scorrono di lato

**A cosa serve.** Come sulle pagine dei prodotti Apple: chi visita scorre la pagina verso il basso e, quando arriva sul widget,
la sezione si ferma e le sue **pagine** scorrono da destra a sinistra, una dopo l'altra. Dopo l'ultima la pagina riprende a
scorrere in verticale. Serve per raccontare in quattro o cinque passi un servizio, un metodo, la storia di un'attività.

Il widget **Scorri di lato** sta nel gruppo **Contenuto** della linguetta **Widget**. Ha cinque **disposizioni**:

| Disposizione | Com'è | Adatta a |
|---|---|---|
| **Pellicola** | ogni pagina occupa tutto lo schermo: testo da una parte, immagine dall'altra; in basso le lineette che si riempiono | un prodotto o un servizio in pochi passi, una idea per schermo |
| **Carte** | una fila di carte con il titolo della sezione fermo in alto; la carta che arriva al centro si alza un poco | servizi, prodotti, caratteristiche: da 4 a 10 voci |
| **Titolo fermo** | a sinistra il testo resta fermo e cambia con una dissolvenza, con il contatore "2 di 4"; a destra scorrono le immagini | i passi di un metodo, i punti di forza, dove conta il testo |
| **Linea del tempo** | una linea che si colora mentre scorri e un punto che si accende per ogni tappa, con la data | la storia di un'attività, le fasi di un progetto o di un corso |
| **Profondità** | l'immagine fa da sfondo e si muove più piano del testo, che entra da destra e sfuma | aperture d'effetto, frasi forti con poche parole |

![Il widget Scorri di lato nell'editor: la tendina Disposizione e le pagine](immagini/manuale-uso/08-scorri-editor.jpg)

**Nella tela** dell'editor le pagine stanno in fila, una accanto all'altra, e si vedono tutte: le scorri con la barra sotto.
L'effetto vero (la sezione che si ferma e scorre di lato) si vede sul sito e con **Anteprima**.

![La Pellicola sul sito, sulla seconda pagina](immagini/manuale-uso/08-scorri-pellicola.jpg)

**Esempio.** Lo Studio Rossi vuole raccontare la sua storia in quattro tappe, dalla prima consulenza a oggi.

1. Apri la pagina **Chi siamo** nell'editor (**Pagine**, passa con il mouse sopra la pagina, **Editor visuale**).
2. Linguetta **Widget**, scrivi `scorri` nella ricerca e fai clic su **Scorri di lato**. Entra con quattro pagine d'esempio e
   a sinistra si apre **Modifica**.
3. Tendina **Disposizione**: scegli **Linea del tempo**. Compaiono **Occhiello della sezione** (scrivi `La nostra storia`) e
   **Titolo della sezione** (scrivi `Dal 1998 a *oggi*.`: la parola fra asterischi esce sfumata).
4. Scendi a **Pagine** e fai clic sulla prima per aprirla. Scrivi la **Data della tappa** (`1998`), il **Titolo**
   (`La prima consulenza`) e il **Testo**. In **Immagine** premi **Scegli** e prendi una foto dai Media; scrivi sotto il
   **Testo alternativo** (cosa si vede nella foto).
5. Se la pagina deve portare da qualche parte, scrivi il testo del **Primo pulsante** (`Leggi la storia`) e accanto a
   **Link del primo pulsante** premi **Scegli dal sito**.
6. Fai lo stesso con le altre pagine. Per aggiungerne una premi **+ Aggiungi** (al massimo 12). Per cambiare l'ordine usa le
   frecce **↑** e **↓** accanto al nome della pagina, oppure trascina la maniglia **⋮⋮**. Per toglierne una premi **×**.
7. Nella sezione **Scorrimento** scegli la **Velocità** (Lenta vuol dire più rotella per passare da una pagina all'altra) e se
   mostrare le **lineette**. **A tutta larghezza dello schermo**, acceso, fa uscire il widget dai margini della colonna.
8. Premi **Pubblica**, poi apri la pagina sul sito e scorri: arrivata sul widget, la pagina si ferma e le tappe scorrono di
   lato; dopo l'ultima riprende in verticale.

![La Linea del tempo sul sito](immagini/manuale-uso/08-scorri-tempo.jpg)

**Da sapere.**

- Ogni pagina ha occhiello, titolo, testo, immagine, colore di sfondo (Pellicola, Carte, Profondità) e fino a due pulsanti
  (il primo viola pieno, il secondo a filo). La data si vede solo nella Linea del tempo: cambiando disposizione i testi restano.
- Le pagine si riempiono con questi campi, non con altri widget.
- Con le **Carte** e la **Profondità** l'immagine fa da sfondo e il testo diventa bianco, con un velo scuro sotto.
- Nella scheda **Stile**, **Trattamento delle immagini**: bianco e nero con il velo ciano e viola (come l'Apertura), solo
  bianco e nero, oppure naturale. Colori e caratteri seguono il tema.
- Al telefono funziona con il dito. Chi ha chiesto al telefono o al computer **meno movimento**, e chi ha JavaScript spento,
  vede le pagine una sotto l'altra, tutte leggibili.
- Con la tastiera: premendo Tab si passa da un pulsante all'altro delle pagine, e la pagina del pulsante scorre in vista.
- Nella stessa pagina del sito puoi mettere più di un widget Scorri di lato.

**Checklist**

- [ ] Ogni pagina ha un titolo corto e poche righe di testo (con paragrafi lunghi l'effetto si perde).
- [ ] Ogni immagine ha il testo alternativo.
- [ ] Nella Linea del tempo ogni pagina ha la data, e le pagine sono in ordine di tempo.
- [ ] Ho provato la pagina sul sito al computer e al telefono, scorrendo fino in fondo.
- [ ] I pulsanti portano dove devono (li ho scelti con **Scegli dal sito**).

### Le novità dei widget di prima

- **Mappa: "Come arrivare".** Nel widget **Mappa**, sezione **Come arrivare**: in **Pulsante "Come arrivare"** scegli
  **Sotto la mappa** o **Sopra la mappa**, poi **Con quale app** (Google Maps, Apple Mappe, oppure Tutte e due), il
  **Testo del pulsante** e l'allineamento. Sul telefono il pulsante apre le indicazioni stradali.
- **Video: "Parte da solo, senza audio" e "Si ripete".** Nel widget **Video**, sezione **Riproduzione**. Con "Parte da
  solo" il video si carica insieme alla pagina, senza il clic: YouTube o Vimeo ricevono la visita (scrivilo
  nell'informativa privacy). Sul telefono alcuni browser non lo fanno partire da soli.
- **Tabella: grassetto, corsivo e link.** Nelle celle scrivi `**Taglio**` per il grassetto, `*su prenotazione*` per il
  corsivo, `[Vedi i colori](/colori/)` per un link. Niente HTML.
- **Ultimi articoli e Griglia di contenuti**: **Solo una categoria** si sceglie da una tendina (prima si scriveva a mano).
  Nella Griglia di contenuti anche il tag.
- **Risposta** (dalla 2.65.0, gruppo Contenuto). Una domanda come sottotitolo, sotto la **Risposta breve** (40-60 parole) e, se
  vuoi, un **Approfondimento**. È la forma che le intelligenze artificiali citano più volentieri. Con **Metti anche fra le domande
  frequenti** acceso (di partenza) la domanda entra anche nei dati per Google, come quelle del widget Domande frequenti.
- **Video: "Fai conoscere il video ai motori di ricerca"** (dalla 2.65.0). Nel widget **Video**, sezione **Dati per Google**. Accendi
  l'interruttore e scrivi **Di cosa parla il video** (una o due frasi), la **Data di pubblicazione del video** (per esempio
  2026-11-30) e la **Durata** (3:25). Il video entra nei dati della pagina e nella mappa del sito, e Google può mostrarlo fra i
  risultati. Funziona con i video di YouTube e di Vimeo. Spento (di partenza) la pagina resta com'era.

**Checklist dei widget nuovi**

- [ ] Menu: ogni piatto ha sezione, nome e prezzo; gli allergeni sono scritti per ogni piatto che ne ha.
- [ ] Menu del giorno: i giorni sono giusti (guardo la pagina anche in un giorno in cui non deve esserci).
- [ ] Richiesta di prenotazione: l'indirizzo email è giusto e la prova arriva davvero (guardo anche nello spam).
- [ ] Galleria con filtri: ogni foto ha la sua categoria e il testo alternativo.
- [ ] Scorrevole: i loghi hanno il nome; la velocità si legge senza fatica.
- [ ] Contenuto esterno: il pulsante carica il contenuto sul sito; l'informativa privacy nomina il servizio.
- [ ] Mappa: "Come arrivare" porta all'indirizzo giusto (provato dal telefono).
- [ ] Ho guardato tutto anche dal telefono.

---

## 9. Esempio: la pagina "Lavora con noi"

**A cosa serve.** Mettere insieme tutto quello che hai visto nel capitolo 8, su una pagina vera, dall'inizio alla fine.
Studio Prova cerca una persona per il negozio e vuole una pagina **Lavora con noi**: un titolo, due righe, una foto, cosa
cerca, un pulsante per scrivere.

### Una pagina nuova

Sulla dashboard premi **+ Pagina**. Si apre l'editor con una pagina in bozza: un titolo grande (H1) e un testo.

![La pagina nuova, appena creata](immagini/manuale-uso/09-nuova.jpg)

Premi **Impostazioni**, scrivi il **Titolo** "Lavora con noi" e l'**Indirizzo** `lavora-con-noi`, premi **Salva
impostazioni**.

### Il titolo e il testo

Doppio clic sul titolo nella tela.

![Il titolo, con una parola evidenziata](immagini/manuale-uso/09-titolo.jpg)

1. Nella casella **Titolo** scrivi "Cerchiamo una persona \*curiosa\*". Le parole fra **asterischi** escono
   evidenziate con il colore del sito: è il modo più veloce per far cadere l'occhio dove vuoi.

Poi doppio clic sul testo sotto, e scrivi le due righe di presentazione, come nel capitolo 4 (manuale generale).

### Una sezione a due colonne

Premi il **+** viola in fondo alla sezione: sotto nasce una sezione nuova, già scelta.

![La struttura a due colonne](immagini/manuale-uso/09-colonne.jpg)

2. In **Struttura: quante colonne** premi il disegno con **due colonne**.

### La foto, a sinistra

Fai clic dentro la colonna di sinistra (dove c'è scritto "Trascina qui un widget"), poi:

![Il widget Immagine](immagini/manuale-uso/09-widget.jpg)

3. Apri la linguetta **Widget**.
4. Fai clic su **Immagine**: entra nella colonna scelta.

![La foto scelta, con il testo alternativo](immagini/manuale-uso/09-immagine.jpg)

5. Nella scheda **Modifica** premi **Scegli**, poi **Carica un'immagine** e prendi la foto dal computer (oppure scegline
   una già caricata). Sotto scrivi il **Testo alternativo**: "Gli scaffali del negozio, con i vasi colorati".

La tendina **Caricamento** del widget Immagine di solito resta su **Automatico**: la prima foto della pagina arriva
subito, le altre solo quando chi legge scorre fino a loro. **Subito** serve per una foto grande in cima alla pagina
che il sito non riconosce come prima; **Quando serve** per una foto in fondo che non deve mai passare davanti alle altre.

### Cosa cerchiamo, a destra

Fai clic nella colonna di destra. Dalla linguetta **Widget** aggiungi un **Titolo** (scrivi "Cosa cerchiamo"), poi un
**Elenco**.

![Le voci dell'elenco](immagini/manuale-uso/09-elenco.jpg)

6. Fai clic su una voce per aprirla e scrivi il testo.
7. **+ Aggiungi** mette una voce in più. Con la maniglia **⋮⋮** cambi l'ordine, con **×** togli una voce.

Infine aggiungi un widget **Pulsanti**.

![Il pulsante "Scrivici"](immagini/manuale-uso/09-pulsante.jpg)

8. Apri la voce del pulsante: **Testo** "Scrivici", **Link** `/contatti/` (l'indirizzo della pagina Contatti). Con
   **Stile** scegli fra Pieno viola, Pieno ciano e Contorno: i colori seguono quelli del sito.

### Lo stile

![La scheda Stile](immagini/manuale-uso/09-stile.jpg)

9. Ogni widget ha la sua scheda **Stile**: colori, caratteri, allineamento (di tutto il widget e di ogni sua parte), bordi, ombre. Se non tocchi niente, il
   widget segue i colori e i caratteri del sito (capitolo 13, manuale generale): è quasi sempre la scelta migliore.

### Al telefono

![La pagina al telefono](immagini/manuale-uso/09-telefono.jpg)

10. Premi l'icona del **telefono** in alto: le due colonne si mettono una sotto l'altra da sole. Guarda che tutto si
    legga bene; poi torna al computer.

### Pubblicare

Premi **Pubblica** e conferma.

![La pagina pubblicata](immagini/manuale-uso/09-pubblicata.jpg)

11. In alto compare "Pubblicata alle...". La pagina è online.

![La pagina sul sito](immagini/manuale-uso/09-sul-sito.jpg)

Manca una cosa: nessuno la trova, perché non è nel menu. Lo sistemi nel capitolo 17 (manuale generale).

**Checklist**

- [ ] La pagina ha un solo titolo H1 (il primo, grande).
- [ ] Ogni immagine ha il testo alternativo.
- [ ] Ho guardato la pagina anche al telefono.
- [ ] I pulsanti portano dove devono (provali sul sito).
- [ ] Ho premuto Pubblica.
- [ ] La pagina è nel menu (capitolo 17, manuale generale).

**Se qualcosa non va**

- *Il widget è entrato nel posto sbagliato.* Trascinalo dove vuoi, oppure usa le frecce **↑ ↓** del pannello Modifica.
- *Ho cancellato qualcosa per sbaglio.* **Annulla** (la freccia in alto, o Ctrl+Z). Se hai già salvato, c'è Revisioni
  (capitolo 12, manuale generale).
- *La pagina dice "La pagina non ha un titolo H1".* Aggiungi un widget Titolo con livello H1, oppure un'Apertura.

### Esempio: il blog costruito con l'editor

**A cosa serve.** La pagina del blog (`/blog/`) l'ha creata l'installazione, con il solo titolo "Blog": finché resta così, sul
sito il blog esce come sempre, con "Gli articoli", le schede e i numeri delle pagine. Dalla 2.40.0 puoi disegnarla con l'editor
come qualsiasi pagina (un'apertura, due righe, gli articoli) e sul sito esce il tuo disegno.

1. **Pagine**, passa con il mouse sopra **Blog** e premi **Editor visuale**. Nel pannello dei widget, in alto, un riquadro dice
   "Questa è la pagina del blog" e come si comportano lì i widget degli articoli.
2. Sotto il titolo aggiungi un **Testo** con due righe ("Consigli, novità e storie dal negozio, ogni settimana.").
3. Trascina sotto il widget **Ultimi articoli**. Nella scheda **Contenuto** spegni **Solo i pillar** e lascia vuota **Solo una
   categoria**: così mostra tutti gli articoli. **Quanti** diventa quanti articoli per pagina (per esempio 9). Al posto di Ultimi
   articoli puoi usare **Griglia di articoli** (senza categoria, tag e "Salta i primi", ordine "Dal più recente"): con
   **Paginazione** "Numeri di pagina" conta il suo **Per pagina**.
4. Premi **Pubblica** e apri il blog sul sito: c'è il tuo disegno, e sotto gli articoli ci sono i numeri **1 2 3**. Il 2 porta
   a `/blog/page/2/`, con il disegno in cima e gli articoli dal decimo in poi.

Cosa fa il sito da solo, come per il blog di sempre: ogni pagina ha il suo indirizzo per Google, il titolo con "Pagina 2", la
descrizione con "Pagina 2 di 4."; una pagina che non c'è (`/blog/page/9/` con 4 pagine) risponde "pagina non trovata". Se nel
disegno non metti nessun widget che mostra tutti gli articoli (per esempio solo un'apertura e un testo, oppure Ultimi articoli di
una sola categoria), l'elenco del blog esce da solo sotto il disegno, con i numeri delle pagine: il blog non resta mai senza
articoli. Solo il **primo** widget che mostra tutti gli articoli si divide in pagine; gli altri restano com'erano.

**Checklist**

- [ ] Nel widget degli articoli "Solo i pillar" è spento e nessuna categoria è scelta.
- [ ] Sul sito, il numero 2 in fondo porta a `/blog/page/2/` e il disegno si vede anche lì.
- [ ] La pagina ha un solo titolo H1.

**Se qualcosa non va**

- *Sul sito vedo il mio disegno e sotto un secondo elenco.* Il widget degli articoli ha un filtro (categoria, tag, "Solo i
  pillar", "Salta i primi", ordine diverso da "Dal più recente"): toglilo e l'elenco sotto sparisce.
- *Sul sito vedo ancora "Gli articoli" e non il mio disegno.* La pagina ha solo il titolo, oppure non hai premuto **Pubblica**.

---

## 10. Le sezioni pronte

**A cosa serve.** Trenta sezioni già impaginate (prezzi, testimonianze, servizi, numeri, domande frequenti, contatti,
inviti) da mettere nella pagina con un clic. Poi le cambi come vuoi: sono sezioni normali.

**Esempio.** Sotto "Lavora con noi" vogliamo qualche domanda frequente sulle candidature.

![La linguetta Sezioni](immagini/manuale-uso/10-sezioni.jpg)

1. Fai clic sull'ultima sezione della pagina, poi apri la linguetta **Sezioni**.
2. Scrivi nella ricerca "domande": restano le sezioni di quel gruppo.
3. Fai clic su quella che ti piace (qui **Elenco di domande**): entra sotto la sezione scelta. Oppure trascinala nel
   punto che vuoi.

![La sezione inserita nella pagina](immagini/manuale-uso/10-inserita.jpg)

Adesso riscrivi le domande e le risposte con il pannello Modifica (doppio clic sul widget), e premi **Pubblica**.

**Checklist**

- [ ] Ho riscritto tutti i testi d'esempio della sezione (nessun "Lorem" o "Domanda uno").
- [ ] La sezione segue i colori del sito.

---

## 11. L'apertura della pagina

**A cosa serve.** L'**Apertura** (hero) è la prima cosa che si vede di una pagina: titolo grande, due righe, pulsanti,
una foto. Ha trentatré **disposizioni**: le stesse parole e la stessa foto messe insieme in trentatré modi.

![La tendina Disposizione dell'Apertura](immagini/manuale-uso/11-disposizione.jpg)

1. Doppio clic sull'Apertura, scheda **Contenuto**, tendina **Disposizione**. Cambi e guardi: i testi restano.
2. Alcune disposizioni hanno un campo in più, che compare sotto le Barre solo quando le scegli (tabella qui sotto).

| Disposizione | Com'è | Adatta a | Campi in più |
|---|---|---|---|
| Classica | testo a sinistra, foto a destra con l'onda e le barre | tutti | |
| Centrata | testo al centro, foto larga sotto | servizi, studi | |
| Copertina | foto a tutto sfondo, testo bianco sopra | ristoranti, luoghi, eventi | |
| Divisa a metà | testo su colore, foto fino al bordo | negozi, prodotti | |
| Rivista | titolo enorme, foto a nastro, numeri a lato | blog, giornali | |
| Scheda | tutto in un riquadro, ritratto rotondo | professionisti, persone | |
| Minimale | solo parole, grandi, e i numeri sotto | chi non ha foto | |
| Mosaico | foto e riquadri a griglia | attività con più servizi | |
| Inclinata | foto ruotata su forme di colore | creativi | |
| Banner | fascia bassa | pagine interne | |
| Diagonale | colore pieno tagliato in obliquo | campagne, lanci | |
| Prospettiva | la finestra ruotata in 3D entra dal bordo destro; col mouse sopra si raddrizza | software, agenzie | |
| Computer e telefono | la stessa foto nel computer e nel telefono davanti (al telefono resta solo il telefono) | siti vetrina, app | |
| Pila di finestre | tre finestre sfalsate, tre parti della stessa foto, con le barre | portfolio, corsi | |
| Orbita | la foto in un cerchio con due orbite, l'onda che ci gira sopra; con i pianeti, i nomi girano sugli anelli e restano dritti | coach, consulenti, chi vuole dire in breve cosa fa | **Pianeti intorno alla foto** (da 1 a 8: nome fino a 30 caratteri, colore, link facoltativo; senza pianeti resta com'era) |
| Terminale | una riga di comando davanti alla foto scrive le righe una alla volta | prodotti tecnici, hosting | **Righe del terminale** (fino a 5; `$` per un comando, ✓ o `+` per una cosa fatta) |
| Nastro di schermate | titolo al centro, sotto una fila di foto che scorre e sfuma ai lati | portfolio, agenzie | **Altre foto del nastro** (facoltative, fino a 7) |
| Titolo traforato | una parola gigante con la foto dentro le lettere; il titolo intero sotto, più piccolo | marchi, lanci | **Parola grande** (vuota: la prima parola del titolo) |
| Faro | un cono di luce dall'alto sulle parole, la foto che sale dal fondo | eventi, presentazioni | |
| Orizzonte | sole sfumato e pavimento a griglia luminosa, la foto che galleggia | musica, tecnologia, serate | |
| Video | la foto con un grande pulsante play: al clic parte il video | corsi, chi spiega con un video | **Video** (MP4 o WebM caricato nei Media; senza, niente play) |
| Note sulla foto | tre etichette a pallino appuntate sulla foto, un cursore che si muove | software, tutorial | **Etichette sulla foto** (fino a 3: testo e posizione in %) |
| Lente | una lente ingrandisce a colori un punto della foto | prodotti, artigiani | **Punto da ingrandire** (da sinistra e dall'alto, in %) |
| Costellazione | senza foto: stelle collegate disegnano una forma, con le barre | chi non ha ancora foto | **Forma della costellazione** (piuma, cerchio, stella) |
| Prima e dopo | la foto divisa da una maniglia da trascinare (anche con il dito e con le frecce) | restauri, parrucchieri, palestre | **Foto "prima"** (facoltativa: senza, la stessa foto spenta) |
| Trittico | parole, la foto in un tablet verticale, tre riquadri (onda, un numero grande, barre) | prodotti con numeri | **Numero grande** e la sua etichetta (di partenza "5 min", "Installazione"; vuoto: la prima delle Barre in %) |
| Sistema solare | parole al centro, sotto la foto rotonda è la stella e i pianeti con il nome girano sulle orbite | chi offre più servizi intorno a una persona | **Pianeti intorno alla foto**, **Colore dell'alone della stella** |
| Via Lattea | tutto il riquadro è un cielo di notte con le stelle e la Via Lattea; la foto, se c'è, piccola e rotonda sopra | lanci, eventi serali, chi non ha una foto grande | **Colore del cielo**, **Stelle** (poche, normali, tante), **Stelle cadenti** |
| Cannocchiale | parole a sinistra, la foto in un oculare: il cerchio di luce la scopre e segue il mouse | fotografi, investigatori, chi "mette a fuoco" | **Dove guarda il mirino** (punto del volto in %), **Scritta accanto alle tacche**, **Colore del cielo** |
| Fasi lunari | da 4 a 8 lune in fila, dalla falce alla luna piena, con il nome sotto; parole al centro | percorsi, metodi a tappe, corsi | **Fasi** (nome fino a 20 caratteri, testo facoltativo che si legge al passaggio) |
| Cometa | una cometa attraversa il riquadro e si posa sul pulsante principale (o sul titolo); la scia resta | un'offerta, un lancio, un invito a prenotare | **Colori della scia**, **La cometa si posa** (sul pulsante o sul titolo) |
| Alba | l'arco di un pianeta enorme sale dal basso con l'atmosfera e il sole che spunta; la foto in un oblò | inizi, aperture, nuovi progetti | **Colore del pianeta**, **Colore dell'atmosfera**, **Il sole che spunta**, **Colore del cielo** |
| Eclissi | la foto al centro con la corona del sole dietro; un disco scuro passa una volta dietro la foto | ritratti forti, personal brand, eventi | **Colore della corona**, **Anello di diamante alla fine**, **Colore del cielo** |

![Le aperture del cielo, al computer e al telefono: Orbita con i pianeti, Sistema solare, Via Lattea, Cannocchiale, Fasi lunari, Cometa, Alba, Eclissi](immagini/manuale-uso/11-cielo.jpg)

Le disposizioni che si muovono (orbita, nastro, terminale, orizzonte, faro, note e le sette del cielo) restano ferme per chi
ha chiesto al computer o al telefono meno movimento: ognuna si mostra già nella sua posa finale. Al telefono ognuna si mette
in colonna; nell'Orbita e nel Sistema solare i nomi dei pianeti si fermano in fila sotto la foto, sempre leggibili.

### Esempio: l'Orbita con i pianeti

Vuoi che intorno alla tua foto girino le quattro cose che fai, con il nome.

1. Doppio clic sull'Apertura, scheda **Contenuto**, tendina **Disposizione**: scegli **Orbita**.
2. Sotto le Barre compare **Pianeti intorno alla foto**. Premi **Aggiungi** quattro volte e scrivi i nomi, per esempio
   `Ritratti`, `Aziende`, `Famiglie`, `Eventi`. Il colore puoi lasciarlo vuoto: viola, ciano, oro e verde a turno.
3. Se un pianeta deve portare a una pagina, nella casella **Link** premi **Scegli dal sito** e scegli la pagina.
4. Nella tela i pianeti si mettono da soli sui due anelli, a distanza uguale, mai sopra la foto. Premi **Pubblica**.

Il campo **Etichetta dell'elenco dei pianeti** non si vede: lo legge chi usa un lettore di schermo prima dei nomi
(di partenza "In breve"). Se togli tutti i pianeti, l'Orbita torna esattamente com'era.

### Esempio: un'Apertura con il video

Vuoi che la home apra con il video di presentazione, che parte solo quando il visitatore preme play.

![L'Apertura Video nell'editor](immagini/manuale-uso/11-video.jpg)

1. In **Media**, in fondo alla pagina, riquadro **Video**: premi **Scegli file**, prendi il video (MP4 o WebM, meglio
   corto e leggero) e premi **Carica il video**. In alto compare "Video caricato".
2. Apri la home nell'editor e fai doppio clic sull'Apertura. Tendina **Disposizione**: scegli **Video**.
3. Sotto le Barre compare il campo **Video**: premi **Scegli**. Si apre la finestra **Video** con il tuo video: fai clic
   sul video.
4. Nella tela compare il pulsante play sulla foto. Premi **Pubblica**.
5. Sul sito premi il play: il video prende il posto della foto e parte. Se togli il video (la **×** accanto a Scegli)
   resta la foto, senza play.

Sotto ci sono occhiello, titolo (con le parole fra asterischi evidenziate), testo e pulsanti.

Nella scheda **Stile**, gruppo **Foto**, decidi come appare la foto:

![Il gruppo Foto della scheda Stile](immagini/manuale-uso/11-foto.jpg)

- **Trattamento**: naturale, bianco e nero, oppure con un **velo** colorato (scegli colori e intensità);
- **Effetto animato**: zoom lento, bagliore, cornice luminosa, alone, scintille. Chi ha chiesto al computer meno
  movimento vede la foto ferma.

### Esempio: il pulsante "Prenota" che porta alla pagina Contatti

Vuoi che il pulsante dell'Apertura della home dica **Prenota** e porti alla pagina **Contatti**, senza scrivere niente a
mano.

![Il pulsante Prenota nell'Apertura](immagini/manuale-uso/11-prenota-1.jpg)

1. Apri la home nell'editor: **Pagine**, passa con il mouse sopra **Home** e premi **Editor visuale**.
2. Fai doppio clic sull'Apertura (la parte in alto con il titolo grande). A sinistra si apre **Modifica**, scheda **Contenuto**.
3. Scendi fino a **Pulsanti** e fai clic sul primo pulsante per aprirlo. Nella casella **Testo** scrivi `Prenota`.

![Scegli dal sito: la pagina Contatti](immagini/manuale-uso/11-prenota-2.jpg)

4. Accanto alla casella **Link** premi **Scegli dal sito**. Si apre la finestra.
5. Scrivi `cont` nella ricerca. Compare la riga **Contatti**, con sotto *Pagina* e `/contatti/`.
6. Fai clic sulla riga. La finestra si chiude e nella casella Link c'è `/contatti/`.
7. Premi **Pubblica** in alto e conferma.
8. Apri il sito (pulsante **Vedi la pagina**, in alto) e fai clic su **Prenota**: si apre la pagina Contatti.

Se il sito è in una cartella (per esempio `https://www.miosito.it/sito/`), nella casella resta `/contatti/` e il pulsante
porta comunque a `https://www.miosito.it/sito/contatti/`: il CMS aggiunge la cartella da solo. Così il link resta giusto
anche se un giorno sposti il sito.

**Checklist**

- [ ] Il titolo dell'Apertura dice in una frase cosa fai.
- [ ] Il testo sopra la foto si legge bene (se no: velo più intenso, o una disposizione con la foto a lato).
- [ ] Se la disposizione ha un campo in più (righe, parola, video, etichette, punto, forma, foto "prima", pianeti, fasi, mirino), l'ho riempito.
- [ ] Nel Cannocchiale il mirino guarda il volto (punto in % dentro la foto).
- [ ] Ho guardato l'Apertura anche al telefono.

---

## Parte terza: il builder della 3.0.0

La terza parte (capitoli 46-51) racconta quello che la 3.0.0 ha aggiunto all'editor visuale: sette capacità che valgono
per ogni sezione e ogni widget (capitolo 46) e i widget nuovi, divisi nei gruppi della tavolozza: Vendere (47), Locali e
prenotazioni (48), Contenuti e dati (49), Coinvolgere (50), Effetti (51). Sono tutti nel CMS di sempre: non serve accendere
un addon, tranne dove un widget usa i dati di un addon (per esempio gli eventi o i prodotti della Vetrina) e lo dice.

## 46. Le capacità nuove dell'editor (dalla 3.0.0)

Sette strumenti nuovi dentro l'editor visuale. Valgono per tutti i widget e le sezioni, non sono widget nuovi. Una pagina che non li
usa resta esattamente com'era.

Negli esempi il sito è quello di **Studio Faro**, uno studio di fisioterapia.

### Quando si vede

Mostri un elemento (una sezione, una colonna o un widget) solo in certi giorni, in certe ore, fino a una data, ai soli membri entrati
nell'Area riservata o a chi arriva da una campagna.

**Esempio: "Chiamaci adesso" solo negli orari di apertura.**

1. Apri la pagina nell'editor e fai clic sul widget Pulsanti "Chiamaci adesso".
2. Apri la scheda **Avanzate** e la sezione **Quando si vede**.
3. In **Giorni della settimana** scegli "Solo i giorni che scelgo" e accendi da lunedì a venerdì.
4. In **Dalle ore** scrivi `09:00`, in **Alle ore** `19:00`.
5. Nella tela il widget resta visibile, con l'etichetta viola che dice quando si vede.
6. Pubblica. Fuori orario, sul sito il pulsante non c'è proprio.

![Quando si vede: il pulsante solo nei giorni e nelle ore scelti](immagini/manuale-uso/300-nucleo-quando.jpg)

Le altre condizioni: **Dal giorno** e **Fino al giorno** (un'offerta che sparisce da sola), **Area riservata** (solo i membri entrati
o solo chi non è entrato; serve l'addon Area riservata), **Chi arriva da una campagna** (il parametro `utm_campaign` o `utm_source`
dell'indirizzo è uguale a, o contiene, un valore), **Solo chi arriva da un sito che contiene** (l'indirizzo di provenienza). Se ne
scegli più di una, devono valere tutte insieme. Per telefono e computer resta la sezione **Responsive**.

> Il CMS non sa da quale città o paese arriva una persona: non ci sono condizioni per luogo.

### Testi diversi per chi arriva

Un titolo, un testo o un pulsante diverso per chi arriva da una campagna, da un altro sito, la prima volta o di ritorno. Funziona nei
widget Titolo, Testo, Pulsanti e Invito all'azione.

**Esempio: un titolo apposta per chi arriva dalla campagna di primavera.**

1. Fai clic sul widget Titolo della home.
2. Nella scheda **Contenuto** apri **Testi diversi per chi arriva** e premi **Aggiungi**.
3. In **Quando** scegli "Arriva da una campagna (utm_campaign)", in **Come confronto** "Uguale a", in **Valore** `primavera`.
4. In **Titolo per loro** scrivi "Prima visita gratuita, solo ad aprile". I campi lasciati vuoti restano quelli di sempre.
5. Pubblica. Chi apre `https://tuosito.it/?utm_campaign=primavera` vede il titolo nuovo; gli altri quello di sempre.

![Testi diversi per chi arriva da una campagna](immagini/manuale-uso/300-nucleo-varianti.jpg)

Puoi mettere fino a dieci voci: vale la prima che corrisponde. **Prima visita** e **ritorno** valgono solo per chi ha accettato i
cookie nel banner; per gli altri esce il testo di sempre.

### Inserisci un dato del sito

Il telefono, l'email, l'indirizzo, gli orari di oggi o il nome del sito dentro un testo, presi dalle impostazioni. Se li cambi una
volta nel pannello, cambiano in tutte le pagine.

1. Fai clic nel campo di testo (per esempio il testo sotto il titolo), nel punto dove vuoi il dato.
2. Premi il pulsante **{ }** accanto al campo.
3. Nel menu scegli la voce (accanto vedi il valore di adesso, per esempio "Telefono 051 123456").
4. Nel campo compare un segnaposto come `{{dato:telefono}}`; nella tela vedi già il numero vero.
5. Pubblica.

![Il menu dei dati del sito accanto al campo](immagini/manuale-uso/300-nucleo-dati.jpg)

Voci: nome e frase del sito, telefono, email, indirizzo, città, orari di oggi, anno, data di oggi, i dati di ogni sede e, con la
Vetrina accesa, nome e prezzo dei prodotti. Un telefono o un'email messi nel **Link** di un pulsante diventano da soli un link per
chiamare o scrivere. Se un dato non è impostato, nella tela vedi "(telefono non impostato)" e sul sito non esce niente.

Il menu si usa anche da tastiera: frecce su e giù, Invio per scegliere, Esc per chiudere.

### Sezioni globali

Una sezione che usi in tante pagine (per esempio "Prenota una visita"): la cambi una volta e cambia dappertutto.

**Creare una sezione globale da una sezione che hai già.**

1. Nell'editor fai clic sulla sezione e apri **Avanzate**.
2. Nel riquadro **Sezione globale** premi **Salva come sezione globale** e dagli un nome (per esempio "Invito a prenotare").
3. Salva la pagina. Da adesso la sezione ha l'etichetta viola "Sezione globale".

![La sezione globale nell'editor](immagini/manuale-uso/300-nucleo-globale.jpg)

**Usarla in un'altra pagina.**

1. Apri la pagina nell'editor e fai clic sulla sezione sotto cui vuoi metterla (senza selezione va in fondo).
2. Apri la scheda **Sezioni** del pannello: in cima c'è il gruppo **Sezioni globali**.
3. Fai clic su quella che vuoi. Nella pagina entra la sezione globale vera, non una copia.
4. Pubblica la pagina.

**Cambiarla.** Fai clic sulla sezione e premi **Modifica la sezione globale**: si apre nell'editor da sola. Quando la pubblichi,
cambia in tutte le pagine che la usano.

**Staccarla da una pagina.** Premi **Stacca: solo per questa pagina**: la pagina riceve una copia sua, che puoi cambiare senza toccare
le altre.

L'elenco completo sta in **Editor > Sezioni globali**: per ognuna vedi in quante pagine è usata, e puoi rinominarla, staccarla da tutte
le pagine o eliminarla.

![Editor > Sezioni globali](immagini/manuale-uso/300-nucleo-globali.jpg)

### Disegni delle schede

Disegni tu, con l'editor, la scheda di un articolo, di un prodotto o di un evento, e la usi negli elenchi: Ultimi articoli, Griglia di
articoli, Prodotti della Vetrina, Iscrizione agli eventi.

1. Vai in **Editor > Disegni delle schede** e premi **+ Nuovo disegno**.
2. Nell'editor metti i widget della scheda (per esempio un'Immagine, un Titolo, un Testo e un Pulsante).
3. In ogni campo premi **{ }**: in cima al menu trovi i **campi della scheda** (titolo, link, immagine, riassunto, data, categoria,
   prezzo, data dell'evento, luogo, posti). Per esempio il Titolo diventa `{{campo:titolo}}` e il link del pulsante `{{campo:link}}`.
4. Pubblica il disegno.
5. Apri la pagina con l'elenco, fai clic sul widget (per esempio Ultimi articoli) e in **Disegno della scheda** scegli il tuo.
6. Pubblica: ogni articolo dell'elenco esce con il tuo disegno.

![Un disegno della scheda nell'editor](immagini/manuale-uso/300-nucleo-scheda.jpg)

![L'elenco degli articoli con il disegno](immagini/manuale-uso/300-nucleo-scheda-elenco.jpg)

Se lasci **Disegno della scheda** vuoto, l'elenco resta come prima. Con un disegno la Griglia di articoli mostra le prime schede, senza
i numeri di pagina del blog.

### Prova A/B di una sezione

Non sai quale titolo funziona meglio? Metà dei visitatori vede la variante A, metà la B, e il pannello conta chi chiama, scrive o
compila un modulo. Solo l'amministratore crea le prove.

1. Nell'editor fai clic sulla sezione, apri **Avanzate** e, nel riquadro **Prova A/B**, premi **Crea la variante B**.
2. Dagli un nome (per esempio "Titolo della home").
3. Subito sotto compare la copia: è la variante B. Cambiala come vuoi (un altro titolo, un altro pulsante).
4. Pubblica la pagina: la prova parte.

![La variante B nell'editor](immagini/manuale-uso/300-nucleo-ab-editor.jpg)

5. Dopo qualche giorno vai in **Editor > Prove A/B** e apri la prova: per ogni variante vedi visite, moduli, chiamate, email e WhatsApp.
6. Il pannello dice "Aspetta ancora" finché i numeri sono pochi (almeno 100 visite per variante e 20 contatti in tutto). Poi dice quale
   va meglio, oppure che non c'è una differenza chiara.
7. Premi **Tieni la A** o **Tieni la B**: l'altra sparisce dalla pagina e la prova si chiude.

![I risultati della prova](immagini/manuale-uso/300-nucleo-ab.jpg)

La stessa persona vede sempre la stessa variante nello stesso giorno. Il CMS non usa cookie per questo e non salva l'indirizzo IP;
non conta i robot né chi è entrato nel pannello. Chiamate, email e WhatsApp si contano con l'addon **Statistiche** acceso; senza, solo
visite e moduli.

### Scrivi con l'AI

Un pulsante accanto ai campi di testo che scrive un testo nuovo o riscrive la parte scelta: più breve, più chiara, nel tono del sito.
La proposta la usi o la scarti tu; niente si salva da solo.

**Accenderlo (solo l'amministratore, una volta).**

1. Vai in **Editor > Scrivi con l'AI**.
2. Spunta **Accesa** e scegli il **Formato del servizio** (lo dice la documentazione del servizio che usi).
3. Scrivi l'**Indirizzo del servizio** (solo https), il **Modello** e la **Chiave**. La chiave si salva cifrata e non si vede più.
4. Se vuoi, cambia le **Richieste all'ora per persona** (di partenza 30).
5. Premi **Salva**.

![Editor > Scrivi con l'AI](immagini/manuale-uso/300-nucleo-ai-impostazioni.jpg)

**Usarlo nell'editor (amministratore e redattore).**

1. Fai clic in un campo di testo. Se vuoi riscrivere solo una parte, selezionala.
2. Premi il pulsante dell'AI accanto al campo.
3. In **Cosa faccio** scegli "Rendi più breve", "Rendi più chiara", "Riscrivi nel tono del sito" oppure "Scrivi un testo nuovo" (e
   scrivi di cosa parla).
4. Premi **Scrivi** e aspetta la proposta.
5. Premi **Usa questo testo** per metterlo nel campo, oppure **Scarta**. Poi salva la pagina come sempre.

![La proposta dell'AI nell'editor](immagini/manuale-uso/300-nucleo-ai.jpg)

Se hai l'addon AI collegate con il profilo di stile, il tono è quello. Il testo scelto viene mandato al servizio: non mandare dati
personali dei clienti.

> Questa versione è provata solo con un servizio finto che imita i due formati. Con un servizio vero, la prima volta prova su una
> bozza.

### Come si vede sul sito

![La home di Studio Faro con un dato del sito, un testo per la campagna e la sezione globale](immagini/manuale-uso/300-nucleo-sito.jpg)

### Checklist

- [ ] Un elemento con **Quando si vede** si vede nella tela con l'etichetta viola e sparisce dal sito fuori dalle condizioni.
- [ ] I **testi diversi** escono aprendo l'indirizzo con `?utm_campaign=<valore>`; senza, esce il testo di sempre.
- [ ] Ogni **dato del sito** nella tela mostra il valore vero, non "(non impostato)".
- [ ] Una **sezione globale** cambiata una volta è cambiata in tutte le pagine che la usano.
- [ ] Un elenco con un **disegno della scheda** mostra ogni voce con il disegno; con il campo vuoto torna come prima.
- [ ] Una **prova A/B** è pubblicata con la pagina; la chiudi con **Tieni la A** o **Tieni la B** solo quando il pannello non dice più
      "Aspetta ancora".
- [ ] **Scrivi con l'AI**: provato su una bozza prima di usarlo sulle pagine pubblicate; la proposta l'hai riletta prima di salvare.

## 47. I widget per vendere (dalla 3.0.0)

Nell'editor c'è un gruppo nuovo di widget, **Vendere**: nove widget che aiutano chi visita il sito a scegliere, a chiedere un
prezzo, a regalare, a scaricare una guida o a pagare. Ognuno arriva con un esempio già scritto: lo metti nella pagina, cambi i testi
e i prezzi, e pubblichi.

Le richieste che arrivano da questi widget le trovi dove trovi quelle dei form: **Newsletter e form > Invii dei form**, e ti arriva
l'email di avviso come per ogni form (all'indirizzo scritto in Impostazioni, Configurazione email).

### Mettere un widget nella pagina

![La tavolozza dei widget con la ricerca e il gruppo Vendere](immagini/manuale-uso/300-vendere-editor.jpg)

1. Apri la pagina nell'editor (Pagine, poi il nome della pagina).
2. A sinistra, nella scheda **Widget**, scrivi nella ricerca il nome del widget, per esempio "preventivo" (passo 1 nella schermata).
3. Fai clic sul widget (passo 2): entra nella pagina sotto l'elemento selezionato e si apre la scheda **Modifica** con i suoi campi.
4. Cambia i testi e i prezzi in **Contenuto**; colori, caratteri e spazi in **Stile**; margini e visibilità in **Avanzate**.
5. Premi **Pubblica** in alto a destra.

Nella tela (la pagina a destra) il widget si vede come sul sito, ma i pulsanti non mandano niente: le prove falle sul sito.

### Preventivo veloce

Chi visita risponde a poche domande, una alla volta, e vede subito un **prezzo indicativo**; poi lascia nome ed email e ti arriva la
richiesta con le risposte e il prezzo.

![Il preventivo sul sito: le risposte, il prezzo indicativo, Avanti](immagini/manuale-uso/300-vendere-preventivo.jpg)

Esempio: un imbianchino, "Quanto costa imbiancare casa?". Per ogni domanda scegli il tipo di risposta:
- **una sola scelta** (Appartamento, Ufficio, Negozio) o **più scelte** (Stucco, Pittura lavabile, Soffitti);
- **un numero** (i metri quadri), con il più piccolo e il più grande;
- **sì o no** (Spostiamo noi i mobili?).

Come si scrivono i prezzi delle risposte (una per riga, "Testo | prezzo"):
- `Pittura lavabile | 80`: aggiunge 80 euro;
- `Stucco e rasatura | 150-250`: aggiunge da 150 a 250 euro (il prezzo esce come "da ... a ...");
- `Ufficio | x1,2`: moltiplica tutto per 1,2 (il 20% in più);
- per un numero, il prezzo è "per unità": `6-8` con 50 metri quadri dà da 300 a 400 euro.

1. Sul sito, chi visita sceglie una risposta (passo 1): il prezzo indicativo si aggiorna (passo 2).
2. Preme **Avanti** (passo 3), anche con il tasto Invio, fino all'ultimo passo, dove scrive nome ed email.
3. Spunta la privacy e "Sono una persona", poi **Ricevi il preventivo**.
4. A te arriva l'avviso; la richiesta è in Invii dei form, sotto "Preventivi veloci", con le risposte e il prezzo.

Il prezzo lo calcola sempre il sito: anche se qualcuno prova a cambiarlo nella pagina, nella richiesta trovi quello giusto.

### Prezzi mensili e annuali

Le carte dei prezzi, come la Tabella prezzi, con l'interruttore **Mensile / Annuale**: chi visita vede quanto risparmia pagando
l'anno. Per ogni piano scrivi il prezzo al mese pagando ogni mese e il prezzo al mese pagando l'anno; la frase "risparmi il 20%" la
calcola il sito (o la scrivi tu).

![Le carte con l'interruttore Mensile e Annuale](immagini/manuale-uso/300-vendere-prezzi.jpg)

1. Sul sito si preme **Annuale** (passo 1): i prezzi delle carte cambiano.
2. Il pulsante di ogni carta porta dove vuoi tu (per esempio la pagina Contatti, con "Scegli dal sito").

### Configuratore

Chi visita compone il prodotto (legno, misura, finitura...) e vede il prezzo che cambia. Ogni opzione ha il suo **sovrapprezzo**
(0, 50, anche -20), una foto se vuoi, e può essere "non disponibile".

![Il configuratore: le opzioni, il prezzo, Chiedi questa configurazione](immagini/manuale-uso/300-vendere-configuratore.jpg)

1. Chi visita sceglie le opzioni (passo 1): prezzo e riepilogo si aggiornano (passo 2).
2. Preme **Chiedi questa configurazione** (passo 3), scrive nome ed email e manda: la richiesta arriva in Invii dei form, sotto
   "Richieste di configurazione".

**Con la Vetrina accesa** puoi scegliere "Il prodotto: della Vetrina": il configuratore mostra le varianti vere del prodotto (con i
loro prezzi; quelle finite non si scelgono) e il pulsante diventa **Aggiungi al carrello**.

### Calcolatore

Un piccolo calcolo per chi visita: la rata, i metri di pavimento, quanto risparmia, quanta pasta per gli ospiti. Scegli un esempio
pronto in **Calcolo**, oppure "Calcolo libero" e scrivi tu campi e formula.

![Il calcolatore della rata](immagini/manuale-uso/300-vendere-calcolatore.jpg)

1. Chi visita cambia i numeri (passo 1): il risultato cambia subito (passo 2).
2. Nel calcolo libero, ogni campo ha un nome corto (per esempio `prezzo`, `quantita`) che usi nella formula.

Esempio di formula: `se(quantita >= 10; prezzo * quantita * 90%; prezzo * quantita)` fa lo sconto del 10% da dieci pezzi in su. Si
possono usare `+ - * / ^`, le percentuali (`90%`), `se(...; ...; ...)`, `min`, `max`, `arrotonda`, `arrotonda_su`, `arrotonda_giu`,
`abs`, `radice`. Se la formula ha un errore, nella tela lo leggi ("La formula non va: ...") e sul sito il calcolatore non esce.

### Trova il servizio giusto

Tre o quattro domande che portano chi visita al servizio (o al corso, o al prodotto) adatto a lui. Ogni risposta "vota" uno o più
risultati: `Meno stress | 2` vota il secondo risultato; `Con un istruttore tutto per me | 1, 3` vota il primo e il terzo.

![Trova il servizio: l'avanzamento e le risposte](immagini/manuale-uso/300-vendere-trova.jpg)

1. Chi visita risponde una domanda alla volta (passo 2), seguendo l'avanzamento (passo 1).
2. Alla fine vede il risultato con il suo pulsante (per esempio verso la pagina del corso), e può rifare il giro.

Con l'addon Statistiche acceso il sito conta quante volte esce ogni risultato, senza dati delle persone.

### Buono regalo

Chi visita sceglie l'importo, scrive per chi è e un messaggio, e chiede il buono. **Il pagamento avviene fuori dal sito**
(bonifico, in negozio, come scrivi tu nel campo "Come si paga"): il sito non prende mai dati di carte.

![Il buono regalo sul sito: importo, messaggio, anteprima](immagini/manuale-uso/300-vendere-buono.jpg)

1. Chi visita sceglie l'importo (passo 1) o ne scrive un altro (fra il minimo e il massimo che decidi tu).
2. Scrive il messaggio (passo 2): la carta a sinistra mostra subito come sarà il buono (passo 3).
3. Scrive la sua email e preme **Richiedi il buono**. A te arriva l'avviso.

Poi, nel pannello, **Newsletter e form > Buoni regalo**:

![Buoni regalo nel pannello](immagini/manuale-uso/300-vendere-buoni-pannello.jpg)

1. Nella scheda **Da pagare** (passo 1) trovi le richieste.
2. Quando ricevi il pagamento, premi **Segna pagato e genera** (passo 2) e conferma: il sito crea il codice (per esempio
   BR-7KQ2-M9XA) e manda a chi l'ha comprato l'email con il link al buono, da stampare o da inoltrare.
3. Chi apre il link vede il buono e può stamparlo con **Stampa il buono** (passo 3).
4. Quando il cliente ti dà il buono, in **Usa un buono** (passo 4) scrivi il codice e quanto scalare (per esempio 25), oppure spunta
   "Tutto quello che resta". Un buono si può usare in più volte: il resto rimane sul buono.

![La pagina del buono da stampare](immagini/manuale-uso/300-vendere-buono-stampa.jpg)

Se il pagamento non arriva, **Annulla** toglie la richiesta. **Rimanda l'email** riscrive a chi ha comprato il buono.

### Spesso scelti insieme

Due, tre o quattro prodotti della Vetrina che stanno bene insieme, con la spunta e il totale. Serve l'addon Vetrina.

![Spesso scelti insieme](immagini/manuale-uso/300-vendere-insieme.jpg)

1. Nel widget scegli i prodotti (quelli con le varianti, come le taglie, non si possono mettere: si scelgono nella loro pagina).
2. Sul sito chi visita toglie o lascia la spunta (passo 1) e preme **Aggiungi tutti al carrello** (passo 2): va al carrello della
   Vetrina con i prodotti scelti.

### Scarica in cambio dell'email

Una guida, un listino o un catalogo in cambio dell'email: chi visita lascia l'indirizzo, conferma dall'email (doppia conferma) e
riceve il file. Il file è un **Download riservato** (Download, spunta "Riservato") e l'iscritto entra nella lista della newsletter che
scegli nel widget.

![Scarica in cambio dell'email](immagini/manuale-uso/300-vendere-scarica.jpg)

1. Carica il file in Download e segnalo come riservato.
2. Nel widget scegli il file e la lista.
3. Sul sito chi visita scrive l'email, spunta la privacy e preme il pulsante: gli arriva l'email di conferma; dopo il clic può
   scaricare il file. Chi è già iscritto riceve subito il link.

### Pulsante di pagamento

Un pulsante **Paga con PayPal** da mettere in qualsiasi pagina: una caparra, un corso, una donazione. Due modi:
- **Link PayPal.me**: il più semplice. Scrivi il tuo link PayPal.me (per esempio https://paypal.me/bottegarossi) e l'importo.
- **Pagamento PayPal classico (con il conto)**: scrivi l'email del tuo conto PayPal, cosa si paga, l'importo (o lascialo vuoto e
  chi paga lo scrive, con un minimo), la valuta, la quantità, la pagina dove torna chi ha pagato e quella se annulla.

![Il pulsante di pagamento sul sito](immagini/manuale-uso/300-vendere-pagamento.jpg)

1. Sul sito chi paga preme **Paga con PayPal** (passo 1), o scrive prima l'importo (passo 2): si apre il sito di PayPal in una
   scheda nuova e paga lì, anche con la carta.

![I campi del pagamento nell'editor](immagini/manuale-uso/300-vendere-editor-pagamento.jpg)

2. Nell'editor, nella sezione **Pagamento**: **Come si paga** (passo 1), il tuo conto (passo 2), l'importo (passo 3).

Da sapere:
- **Il sito non riceve la conferma del pagamento.** Te lo dice PayPal, con la sua email e nel tuo conto PayPal: controlla lì prima di
  consegnare.
- **Come creare il link PayPal.me**: entra in PayPal, cerca "PayPal.me" nel tuo profilo e scegli il nome (per esempio bottegarossi).
- **Dove trovi l'email del conto**: è quella con cui entri in PayPal. L'ID commerciante lo trovi in PayPal, Impostazioni del conto,
  Informazioni sull'attività.
- **Solo l'amministratore** cambia conto, link e importo: un redattore può cambiare i testi del pulsante, mai dove vanno i soldi.
- Senza conto, nella tela leggi "Scrivi il tuo conto PayPal" e sul sito il pulsante non esce.

### Checklist

- [ ] Il widget giusto è nella pagina, con i testi e i prezzi tuoi (non quelli dell'esempio).
- [ ] Ho pubblicato la pagina e l'ho aperta sul sito, anche dal telefono.
- [ ] In Impostazioni, Configurazione email, l'indirizzo degli avvisi è il mio: ho provato una richiesta e l'avviso è arrivato.
- [ ] Preventivo e configuratore: i prezzi indicativi sono giusti (ho provato due o tre risposte).
- [ ] Buono regalo: in "Come si paga" ho scritto come pagare (IBAN, in negozio); so dove trovare le richieste (Buoni regalo).
- [ ] Spesso scelti insieme e Configuratore della Vetrina: la Vetrina è accesa e i prodotti sono pubblicati.
- [ ] Scarica: il file è in Download come riservato, la lista è scelta, ho provato la doppia conferma con la mia email.
- [ ] Pulsante di pagamento: il link PayPal.me o l'email del conto sono i miei; ho provato il pulsante; so che la conferma arriva da
      PayPal, non dal sito.

## 48. I widget per i locali e le attività sul territorio (dalla 3.0.0)

Dieci widget per chi ha un ristorante, una casa vacanze, una palestra, una scuola, un negozio con le consegne: stanno nell'editor,
nel gruppo **Locali e prenotazioni**. Le richieste che arrivano (date, tavoli, liste d'attesa) le trovi nel pannello, in **Locali e
prenotazioni**, ti arrivano per email e stanno anche in **Invii dei form**.

![Il gruppo Locali e prenotazioni nella tavolozza dell'editor](immagini/manuale-uso/300-locali-tavolozza.jpg)

| Widget | A cosa serve |
|---|---|
| Pulsante WhatsApp fisso | un pulsante sempre nell'angolo, con il messaggio già scritto |
| Orario settimanale dei corsi | la settimana dei corsi, con i filtri e la stampa |
| Calendario degli eventi | il mese con i tuoi eventi e "Aggiungi al calendario" |
| Arriviamo da te? | la persona scrive il CAP e sa subito se consegnate lì |
| Zona servita | il cerchio della zona dove lavorate e i comuni |
| Calendario disponibilità | i giorni liberi e occupati, e la richiesta delle date |
| Piantina della sala | la persona sceglie il tavolo libero per il giorno e il turno |
| Lista d'attesa | chi resta senza posto si mette in fila; quando si libera, il primo lo riceve |
| Posti rimasti | "Restano 7 posti" per un evento, con i numeri veri |
| Biglietto da visita digitale | foto, contatti, "Salva il contatto" e il codice QR |

Come si mette un widget è sempre uguale: apri la pagina nell'editor, scheda **Widget**, scrivi il nome nella ricerca (per esempio
"piantina"), clicca il widget: entra nella pagina e si apre **Modifica** con i suoi campi.

### Esempio: il pulsante WhatsApp

1. Nell'editor clicca **Pulsante WhatsApp fisso**.
2. In **Numero WhatsApp** scrivi il numero con il prefisso del paese (+39 333 1234567), oppure scegli una sede in **Numero dalla
   sede**: prende il telefono della sede.
3. In **Messaggio già scritto** scrivi la frase con cui la persona comincia (per esempio "Ciao, vorrei prenotare un tavolo").
4. Scegli l'**Angolo** e **Dove si vede** (sempre, solo telefono, solo computer).
5. In **Quando rispondete** scegli "Negli orari della sede" o scrivi gli orari: fuori orario il pulsante dice quando rispondete, oppure si
   nasconde (campo **Fuori orario**).
6. Premi **Pubblica**.

![Il pulsante WhatsApp con il fumetto nell'angolo del sito](immagini/manuale-uso/300-locali-whatsapp.jpg)

Il fumetto con la frase compare dopo i secondi scelti; chi lo chiude non lo rivede nella stessa visita, e a chi ha chiesto al
telefono di ridurre il movimento non compare da solo.

### Esempio: l'orario dei corsi

1. Clicca **Orario settimanale dei corsi**: entra con un orario d'esempio.
2. In **Lezioni** apri ogni voce e scrivi giorno, inizio, fine, corso, insegnante, sala e livello. **Aggiungi** per una lezione in
   più; le frecce le spostano.
3. Lascia accesi **Filtri per corso, insegnante e livello** e **Pulsante "Stampa l'orario"** se servono.
4. Premi **Pubblica**.

![L'orario dei corsi sul sito, con i filtri](immagini/manuale-uso/300-locali-orario.jpg)

Al computer l'orario è una griglia per giorni, al telefono un elenco. I filtri nascondono subito le altre lezioni; "Stampa
l'orario" stampa solo la tabella, su un foglio.

### Esempio: il calendario degli eventi

1. Clicca **Calendario degli eventi**.
2. In **Eventi da** scegli "Addon Eventi con iscrizione" (prende gli eventi pubblicati dall'addon) oppure "Scritti qui sotto" e
   scrivi gli eventi: titolo, data e ora (2027-03-14 21:00), luogo.
3. Premi **Pubblica**.

![Il calendario del mese con un evento](immagini/manuale-uso/300-locali-calendario.jpg)

Un clic sul giorno mostra i suoi eventi; "Aggiungi al calendario" scarica il file che il telefono aggiunge al suo calendario.

### Esempio: "Arriviamo da te?" e la zona servita

1. Clicca **Arriviamo da te?**.
2. In **Zone servite** scrivi le zone: nome, CAP e comuni separati da una virgola (un prefisso con l'asterisco, 401*, vale tutti i
   CAP che cominciano così), la risposta (Sì o Forse), il testo e il costo.
3. In **Prossimo passo dopo un sì** scegli dal sito la pagina dove si ordina.
4. Premi **Pubblica**.

![La risposta "Sì" con il costo della consegna](immagini/manuale-uso/300-locali-cap.jpg)

Con l'addon **Statistiche** acceso, in **Locali e prenotazioni**, scheda **CAP chiesti**, vedi quali CAP e comuni le persone
hanno scritto, prima quelli che non servite: se uno torna spesso, forse vale la pena arrivarci. Si conta solo quello che è stato
scritto e la risposta, mai la persona.

![I CAP chiesti nel pannello](immagini/manuale-uso/300-locali-pannello-cap.jpg)

Il widget **Zona servita** disegna il cerchio intorno alla sede (Raggio in km) con i comuni in elenco. La mappa vera si carica
solo se la persona preme "Mostra la mappa vera" e solo con una sede che ha le coordinate.

![La zona servita](immagini/manuale-uso/300-locali-zona.jpg)

### Esempio: la casa vacanze con il calendario disponibilità

1. Nel pannello apri **Locali e prenotazioni**, scheda **Disponibilità**.
2. In **Calendario** scrivi il nome della casa (per esempio "casa-sul-lago") e premi **Apri**.
3. Spunta i giorni già presi (o scrivi le date in **Oppure dal** e **al**), in **Come** scegli "Occupato", premi **Segna i giorni**.
   Con "Su richiesta" i giorni si possono chiedere ma li confermi tu; prezzo e nota sono facoltativi.

![I giorni nel pannello](immagini/manuale-uso/300-locali-pannello-giorni.jpg)

4. Nell'editor clicca **Calendario disponibilità** e in **Nome del calendario** scrivi lo stesso nome ("casa-sul-lago").
5. In **Cosa si chiede** scegli Notti o Giorni, poi **Persone al massimo** e a chi arriva la richiesta (vuoto: l'indirizzo degli avvisi del sito).
6. Premi **Pubblica**.

![Il calendario con il modulo "Chiedi queste date"](immagini/manuale-uso/300-locali-disponibilita.jpg)

La persona tocca il giorno di arrivo e quello di partenza (o scrive le date), compila e invia. Ti arriva l'email; rispondi a
quella per scriverle. Poi, in **Locali e prenotazioni**, scheda **Richieste**, premi **Conferma**: le notti diventano occupate
sul sito. **Rifiuta** le lascia libere.

![Le richieste da confermare](immagini/manuale-uso/300-locali-pannello-richieste.jpg)

Con l'addon **Prenotazioni** acceso puoi scegliere in **Giorni liberi da** "Addon Prenotazioni" e un servizio: i giorni liberi
sono quelli con posti liberi del servizio.

### Esempio: il ristorante con la piantina della sala

1. Nel pannello apri **Locali e prenotazioni**, scheda **Piantine**, **Nuova piantina**: c'è una sala d'esempio con quattro tavoli.
2. Scrivi il **Nome della sala** e la grandezza in caselle.
3. Nella tabella scrivi i tavoli: numero, posti, forma, colonna e riga (da 0), larghezza e altezza, zona (Finestra, Dehors). Puoi
   anche trascinare i tavoli nell'anteprima col mouse o col dito.
4. Premi **Salva la piantina**.

![La piantina nel pannello](immagini/manuale-uso/300-locali-pannello-piantina.jpg)

5. Nell'editor clicca **Piantina della sala**, scegli la piantina, scrivi i **Turni** (uno per riga: Pranzo, Cena) e quanti giorni
   avanti si può chiedere.
6. Premi **Pubblica**.

![I tavoli liberi per il giorno e il turno scelti](immagini/manuale-uso/300-locali-piantina.jpg)

La persona sceglie giorno e turno, vede i tavoli liberi, ne sceglie uno e invia. Un tavolo chiesto è occupato per quel turno
finché non lo rifiuti; se due persone chiedono lo stesso tavolo nello stesso momento ne passa una sola, l'altra sceglie un altro
tavolo.

### Esempio: la lista d'attesa di una serata piena

1. Con l'addon **Eventi con iscrizione** acceso, nell'editor clicca **Lista d'attesa**.
2. In **Lista per** scegli l'evento; in **Quando si vede** lascia "Solo quando l'evento è al completo".
3. In **Per quante ore vale il link** scegli quanto tempo ha la persona per prendere il posto (di partenza 24 ore).
4. Premi **Pubblica**.

![Il modulo della lista d'attesa](immagini/manuale-uso/300-locali-attesa.jpg)

Quando una persona iscritta si cancella, il primo della lista riceve da solo un'email con un link: lo apre, preme **Prendi il
posto** ed è iscritto all'evento (con l'email di conferma dell'addon). Se non lo usa in tempo, il posto passa al secondo.

![Il link del posto liberato](immagini/manuale-uso/300-locali-posto-liberato.jpg)

Una lista libera (un corso, un prodotto che torna) si fa con **Lista per**: "Qualunque cosa": quando c'è il posto lo offri tu, in
**Locali e prenotazioni**, scheda **Liste d'attesa**, con **Avvisa il primo**. Chi entra in lista finisce nei contatti senza
essere iscritto alla newsletter; si iscrive solo se spunta lui la casella della newsletter (se l'hai accesa).

![La lista nel pannello](immagini/manuale-uso/300-locali-pannello-attesa.jpg)

Se l'evento ha già la sua lista d'attesa nell'addon Eventi, il widget rimanda alla pagina dell'evento: una lista sola.

### Posti rimasti e biglietto da visita

**Posti rimasti**: scegli l'evento dell'addon Eventi. Mostra "Restano 7 posti", "Ultimo posto" o "Tutto esaurito" con il link; con
**Mostra solo quando ne restano al massimo** compare solo quando i posti sono pochi. Senza addon, o con un evento senza limite di
posti, non mostra niente: mai numeri inventati.

![Posti rimasti](immagini/manuale-uso/300-locali-posti.jpg)

**Biglietto da visita digitale**: foto, nome, ruolo, attività e contatti (scritti o dalla sede), social. "Salva il contatto" scarica
il file che il telefono aggiunge alla rubrica; il codice QR apre la pagina.

![Il biglietto da visita](immagini/manuale-uso/300-locali-biglietto.jpg)

### Checklist

- [ ] Il numero WhatsApp ha il prefisso del paese e il pulsante si apre dal telefono.
- [ ] L'orario dei corsi ha tutte le lezioni e i filtri mostrano quelle giuste.
- [ ] Nell'Arriviamo da te? hai provato un CAP servito, uno "forse" e uno fuori zona.
- [ ] Il calendario della casa ha lo stesso nome nel pannello e nel widget, e i giorni già presi sono occupati.
- [ ] La piantina ha tutti i tavoli con i posti giusti e i turni sono quelli veri.
- [ ] Hai mandato una richiesta di prova (date o tavolo) e l'email ti è arrivata.
- [ ] Ogni richiesta, in Locali e prenotazioni > Richieste, l'hai confermata o rifiutata.
- [ ] La lista d'attesa punta all'evento giusto e le ore del link vanno bene per chi la riceve.
- [ ] Il biglietto da visita ha i contatti aggiornati e il file "Salva il contatto" si apre sul telefono.

## 49. Contenuti e dati: ricette, autore, PDF, audio, grafici, tabelle, glossario (dalla 3.0.0)

Nell'editor, nella scheda dei widget, il gruppo **Contenuti e dati** ha undici widget per le cose che si scrivono e si
mostrano: una ricetta, il riquadro di chi ha scritto, un PDF da sfogliare, un podcast, la mappa del sito, un grafico o una
tabella fatti con i tuoi numeri, i contatori del sito, il glossario dentro i testi, la barra che dice quanto manca alla fine
dell'articolo e la casella "Hai una domanda?".

Si aggiungono come tutti gli altri widget: apri la pagina nell'editor, premi **Widget**, scrivi il nome nella casella di
ricerca (per esempio "ricetta") e fai clic sul widget. Entra con un esempio già scritto: lo cambi nella scheda **Contenuto**,
i colori e i caratteri nella scheda **Stile**.

![L'editor con il widget Sfoglia il PDF scelto: a sinistra la tendina del PDF, nella tela la copertina](immagini/manuale-uso/300-contenuti-editor.jpg)

Ognuno si legge anche dal telefono e anche se il browser ha JavaScript spento: le parti in più (il + delle porzioni, la ricerca
nella tabella, il fumetto del grafico) si accendono quando il browser le sa usare.

### La ricetta

![La ricetta con le porzioni, i tempi, gli ingredienti in gruppi e i passi](immagini/manuale-uso/300-contenuti-ricetta.jpg)

**Esempio: la ricetta degli spaghetti della Trattoria da Anna.**

1. Apri l'articolo nell'editor e aggiungi il widget **Ricetta**.
2. In **Ricetta** scrivi il nome, scegli la foto del piatto dai Media e scrivi la descrizione in una riga.
3. In **Porzioni e tempi** scrivi per quante porzioni sono le dosi (4), i minuti di preparazione (10) e di cottura (25). Il
   tempo totale si calcola da solo.
4. In **Ingredienti** premi **+ Aggiungi** per ogni ingrediente: quantità (`320`, `1,5`, `1/2` oppure `q.b.`), unità (`g`,
   `cucchiai`) e nome. Per dividerli scrivi lo stesso **Gruppo** (per esempio "Per il sugo") negli ingredienti che stanno insieme.
5. In **Passi** scrivi un passo per riga dell'elenco, con un titolo breve se vuoi e una foto facoltativa.
6. In **Consigli e allergeni** scrivi gli allergeni separati da virgole: i nomi (glutine, latte, uova) o i numeri dell'elenco
   europeo, come nel Menu del ristorante.
7. In **Per Google** controlla portata, cucina e parole chiave. L'autore, se lo lasci vuoto, è l'autore dell'articolo con il
   profilo pubblico.
8. Premi **Pubblica**.

Sul sito chi legge preme **+** e **-** per cambiare le porzioni e le quantità si ricalcolano (320 g per 4 diventa 400 g per 5;
mezzo cucchiaino per 2 porzioni diventa 1/4), spunta gli ingredienti mentre cucina e preme **Stampa la ricetta** per un foglio
A4 pulito, senza menu e senza piè di pagina. Google riceve la ricetta con ingredienti, passi, tempi e porzioni: due ricette
nella stessa pagina sono due ricette, mai una doppia.

Checklist:

- [ ] Ogni ingrediente ha la quantità nella sua casella, non scritta nel nome (se no non si ricalcola).
- [ ] La foto ha il testo alternativo (vuoto: il nome della ricetta).
- [ ] Gli allergeni sono scritti, anche se è uno solo.
- [ ] Dopo Pubblica hai provato + e - sul sito e la stampa.

### Chi ha scritto

![Il riquadro dell'autore con la foto, il ruolo, la biografia e i profili](immagini/manuale-uso/300-contenuti-chi-ha-scritto.jpg)

Il riquadro dell'autore prende i dati dal **profilo pubblico** dell'utente (Utenti, Modifica, riquadro "Profilo pubblico
dell'autore": nome, ruolo, foto, biografia, profili sul web).

1. Aggiungi il widget **Chi ha scritto** in fondo all'articolo.
2. In **Di chi** lascia **L'autore dell'articolo**: esce l'autore scelto nella scheda dell'articolo. Puoi anche scegliere il
   profilo di un'altra persona, oppure **Scritto qui sotto** e scrivere nome, ruolo, foto, biografia e profili a mano.
3. In **Aspetto** scegli la foto a sinistra o sopra e il link "Tutti gli articoli di...".
4. Premi **Pubblica**.

**Per averlo in tutti gli articoli**: Articoli, linguetta **Aggiungi sempre alla fine**, aggiungi il widget con **L'autore
dell'articolo**. Ogni articolo mostra il suo autore. Quando il widget mostra lo stesso autore del riquadro che il sito mette da
solo in fondo all'articolo, quel riquadro non si ripete. Un articolo senza autore con il profilo pubblico non mostra niente.

Checklist:

- [ ] Il profilo dell'autore è acceso (Utenti, Modifica) e ha la foto.
- [ ] Nell'articolo hai scelto l'autore.
- [ ] I profili sul web cominciano con `https://` (gli altri non escono).

### Sfoglia il PDF

![Il PDF con la copertina e i pulsanti Apri a tutto schermo e Scarica: nei browser con il visualizzatore si sfoglia nel riquadro](immagini/manuale-uso/300-contenuti-pdf.jpg)

1. Carica il PDF in **Download** (Download, Carica un file).
2. Nella pagina aggiungi il widget **Sfoglia il PDF** e in **PDF dal Download** scegli il file. In alternativa scrivi
   l'indirizzo di un PDF che sta già nella cartella dei media del sito (per esempio `/uploads/listino.pdf`).
3. Scrivi il titolo e, se vuoi, una copertina (al telefono si vede lei).
4. Premi **Pubblica**.

Al computer il PDF si sfoglia nella pagina, con **Apri a tutto schermo** e **Scarica il PDF** (che conta gli scaricamenti come
il resto del Download). Al telefono, e nei browser che non mostrano i PDF dentro una pagina, si vede la copertina con **Apri il
PDF**. Un PDF che contiene codice, allegati o moduli che mandano dati non si mostra: nell'editor un avviso dice di salvarlo di
nuovo come PDF semplice.

Checklist:

- [ ] Il PDF è leggero (sotto qualche MB): al telefono si scarica.
- [ ] Hai provato **Scarica** dal sito.

### Il lettore audio

![Il lettore audio con i capitoli e la trascrizione](immagini/manuale-uso/300-contenuti-audio.jpg)

1. Carica il file MP3 in **Download**. (Oppure metti i file MP3, M4A, OGG o WAV nella cartella `uploads/audio/` del sito con il
   gestore dei file dell'hosting: compaiono nella tendina.)
2. Aggiungi il widget **Lettore audio** e in **File audio** scegli il file.
3. Scrivi il titolo, la descrizione e, se è una puntata di un podcast, il **Nome del podcast**.
4. In **Capitoli** scrivi quando comincia ogni parte (`1:30`) e il suo titolo.
5. In **Trascrizione** incolla il testo dell'audio: chi non sente o preferisce leggere lo apre con un clic.
6. In **Altre puntate** puoi mettere un elenco di puntate da ascoltare nello stesso lettore.
7. Premi **Pubblica**.

Sul sito: Ascolta e Pausa, indietro e avanti di 15 secondi, la velocità da 0,75x a 2x, i capitoli che portano al punto giusto.
Da tastiera: Tab tra i comandi, le frecce sinistra e destra spostano di 5 secondi.

Checklist:

- [ ] La trascrizione c'è.
- [ ] I capitoli sono in ordine di tempo.

### La mappa del sito

![La mappa del sito con le pagine del menu e gli articoli per categoria](immagini/manuale-uso/300-contenuti-mappa.jpg)

1. Crea una pagina "Mappa del sito" e aggiungi il widget **Mappa del sito**.
2. Scegli cosa mostrare (pagine del menu, altre pagine, articoli per categoria) e quanti articoli per categoria: oltre, il link
   "Vedi tutti" porta alla pagina della categoria.
3. Premi **Pubblica** e metti la pagina nel menu del piè di pagina.

La mappa si aggiorna da sola: le bozze, le pagine riservate ai membri e quelle che non vuoi sui motori di ricerca non ci sono.

### Il grafico dai tuoi dati

![Un grafico a barre con due serie, le trame e il valore al passaggio](immagini/manuale-uso/300-contenuti-grafico.jpg)

**Esempio: i coperti del pranzo e della cena, mese per mese.**

1. Nel foglio di calcolo seleziona la tabella, con la prima riga dei nomi (Mese, Pranzo, Cena) e la prima colonna delle
   etichette (Gennaio, Febbraio...). Copia.
2. Aggiungi il widget **Grafico dai tuoi dati** e incolla in **Dati**. Vanno bene le tabulazioni del foglio di calcolo, il punto
   e virgola o la virgola, e i numeri all'italiana (`1.234,5`).
3. Scegli il **Tipo di grafico**: barre, barre orizzontali, linee, area, torta o ciambella (la torta usa la prima colonna di
   numeri).
4. Scrivi in **Cosa dice il grafico, in una frase** il messaggio del grafico: lo legge anche chi non lo vede.
5. Premi **Pubblica**.

Per una tabella lunga carica il file CSV in **Download** e scegli **Da un file CSV del Download**. Le trame diverse per ogni
serie (accese di partenza) aiutano chi non distingue i colori; **Mostra i dati in tabella** apre i numeri sotto il grafico.

Checklist:

- [ ] La prima riga sono i nomi delle colonne.
- [ ] La frase dice cosa si vede, non solo il titolo.

### La tabella che si cerca

![La tabella con la ricerca, il filtro e le pagine](immagini/manuale-uso/300-contenuti-tabella.jpg)

1. Aggiungi il widget **Tabella che si cerca** e incolla la tabella in **Dati**, oppure scegli un CSV del Download (fino a 1000
   righe e 20 colonne).
2. In **Comandi** scegli la casella di ricerca, l'ordinamento cliccando sul nome della colonna, il filtro su una colonna (il suo
   numero: 2 per la seconda) e quante righe per pagina.
3. Premi **Pubblica**.

Al telefono ogni riga diventa una scheda con il nome della colonna accanto a ogni valore. Senza JavaScript si vede tutta la
tabella.

### I numeri dal vivo

![Tre contatori con i numeri veri del sito](immagini/manuale-uso/300-contenuti-numeri.jpg)

1. Aggiungi il widget **Numeri dal vivo**.
2. In **Numeri** scegli cosa contare per ogni voce (articoli pubblicati, recensioni, voto medio, eventi fatti, corsi...), il
   testo sotto il numero e, se vuoi, un testo prima o dopo (" su 5").
3. **Arrotonda** scrive "oltre 1.200" al posto di 1.234.
4. Premi **Pubblica**.

I numeri sono quelli veri del sito, ricontati ogni 10 minuti: mai numeri inventati. Una voce di un addon spento non si vede
(nell'editor un avviso dice quale addon serve). Iscritti, partecipanti, studenti, visitatori e clienti dicono quanto è grande
l'attività: li accende solo l'amministratore con **Numeri di contatti e clienti**.

### Il glossario nei testi

![Una parola del glossario con la definizione](immagini/manuale-uso/300-contenuti-glossario.jpg)

1. Aggiungi il widget **Glossario nei testi** nella pagina o nell'articolo.
2. In **Parole scritte qui** scrivi le parole con la loro definizione; con **Le parole del glossario del sito** valgono anche i
   termini pubblicati del glossario.
3. Premi **Pubblica**.

Sul sito la prima volta che una parola compare nel testo è sottolineata a puntini: al passaggio o al tocco esce la definizione,
Esc la chiude. Mai nei titoli, nei link e nei pulsanti. **Per tutto il sito**: metti il widget nel piè di pagina (Editor, Header e
footer) con "In tutto il testo della pagina".

### La barra di lettura

![La barra in cima con i minuti che mancano](immagini/manuale-uso/300-contenuti-barra-lettura.jpg)

1. Aggiungi il widget **Barra di lettura** nell'articolo, oppure in **Aggiungi sempre alla fine** per averla in tutti gli articoli.
2. Scegli se mostrare i minuti che mancano e il pulsante **Torna all'inizio**.
3. Premi **Pubblica**.

La barra sta sotto l'intestazione del sito, mai sopra, e si riempie mentre si legge. Nella tela dell'editor si vede un esempio.

### Risposte dal sito

![La casella Hai una domanda con la risposta trovata](immagini/manuale-uso/300-contenuti-risposte.jpg)

1. Aggiungi il widget **Risposte dal sito** (per esempio nella pagina Contatti).
2. In **Domande e risposte in più** scrivi le domande che ti fanno più spesso, se non sono già nelle domande frequenti delle
   pagine.
3. In **Contatti** controlla il link "Non era questo? Scrivici".
4. Premi **Pubblica**.

Chi scrive una domanda riceve la risposta più vicina, cercata fra le domande frequenti (widget Domande frequenti e schede di
pagine e articoli), quelle scritte nel widget e le pagine del sito. Non c'è intelligenza artificiale: si cercano le parole in
comune. Le domande senza risposta si contano senza dati personali (email, numeri di telefono e indirizzi si tolgono prima): le
vedi nell'editor, sotto il widget, e aggiungi la risposta che manca.

Checklist:

- [ ] Hai provato tre domande vere dei tuoi clienti.
- [ ] Ogni tanto guardi nell'editor le domande rimaste senza risposta.

## 50. I widget per coinvolgere e navigare (dalla 3.0.0)

Nell'editor c'è un gruppo nuovo di widget, **Coinvolgere**: dieci widget per guidare chi visita il sito, fargli dire la sua e
tenerlo informato. Ognuno arriva con un esempio già scritto: lo metti nella pagina, cambi i testi e pubblichi.

I risultati di sondaggi, idee e clic li trovi nel pannello in **Sondaggi e idee** (solo l'amministratore).

### Mettere un widget nella pagina

![La tavolozza dei widget con la ricerca e il gruppo Coinvolgere](immagini/manuale-uso/300-coinvolgere-editor.jpg)

1. Apri la pagina nell'editor (Pagine, poi il nome della pagina).
2. A sinistra, nella scheda **Widget**, scrivi nella ricerca il nome del widget, per esempio "sondaggio" (passo 1 nella schermata).
3. Fai clic sul widget (passo 2): entra nella pagina e si apre la scheda **Modifica** con i suoi campi.
4. Cambia i testi in **Contenuto**; colori, caratteri e spazi in **Stile**; margini e visibilità in **Avanzate**.
5. Premi **Pubblica** in alto a destra.

Nella tela (la pagina a destra) il widget si vede come sul sito, ma i voti e le proposte non partono: le prove falle sul sito.

### I contenuti costruiti con l'editor (per Menu grande e Pannello laterale)

Il pannello del Menu grande e il Pannello laterale mostrano un contenuto che costruisci con l'editor, come una pagina. Questo
contenuto si prepara in **Popup**.

![L'elenco dei popup con i due contenuti costruiti con l'editor](immagini/manuale-uso/300-coinvolgere-disegni.jpg)

1. Nel pannello apri **Popup** e premi **Nuovo popup**.
2. Scrivi un nome che ricordi a cosa serve, per esempio "Pannello servizi".
3. Scegli la carta **Costruito con l'editor visuale** e salva.
4. Premi **Apri l'editor**, componi il contenuto (titoli, testi, foto, pulsanti, anche un form) e premi **Pubblica**.
5. Lascia il popup **spento**: così non esce da solo sulle pagine, ma solo dove lo chiami con il Menu grande o il Pannello laterale.

Nella tendina **Contenuto** dei due widget trovi tutti i popup costruiti con l'editor. Se ne scegli uno acceso, la tendina lo
dice: un popup acceso esce anche da solo.

### Barra in alto

Una striscia in cima alla pagina con uno o più messaggi brevi, per esempio "Spedizione gratuita sopra i 50 euro". Con più messaggi
la barra li fa girare.

![La barra in alto con il link, il pulsante e la chiusura](immagini/manuale-uso/300-coinvolgere-barra.jpg)

1. Metti il widget in cima alla pagina, oppure nell'**header** del sito (Editor > Header e footer) per averlo su tutte le pagine.
2. In **Messaggi** scrivi il testo di ogni messaggio e, se vuoi, il testo e l'indirizzo del link (passo 1).
3. In **Pulsante** scrivi il testo e il link del pulsante (passo 2), se ti serve.
4. In **Chiusura** decidi se si può chiudere (passo 3) e per quanti giorni resta nascosta a chi l'ha chiusa.
5. In **Date** puoi scegliere da quando a quando si vede (per esempio solo durante i saldi). Fuori dalle date sul sito non c'è.

Da sapere:
- chi visita può fermare i messaggi con il pulsante di pausa; con "meno movimento" attivo nel dispositivo restano fermi;
- se cambi i messaggi, la barra torna anche a chi l'aveva chiusa;
- la chiusura la ricorda il browser di chi visita: niente cookie.

### Menu grande

Un menu di navigazione dove alcune voci aprono un pannello largo, costruito con l'editor: foto, colonne di link, un invito.

![Il menu grande con il pannello aperto](immagini/manuale-uso/300-coinvolgere-menu.jpg)

1. Prepara il contenuto del pannello in Popup (vedi sopra), per esempio "Pannello servizi".
2. Metti il widget **Menu grande** nell'header del sito (Editor > Header e footer), al posto del Menu di navigazione.
3. In **Menu** scegli il menu (lo stesso che usi già, da Editor > Menu di navigazione).
4. In **Voci con il pannello grande** scrivi il nome della voce come è scritto nel menu, per esempio "Servizi" (passo 1), e scegli il
   contenuto del pannello (passo 2) e la larghezza.
5. Pubblica l'header.

Da sapere:
- il pannello si apre al passaggio del mouse (puoi spegnerlo) e sempre al clic sulla freccia;
- da tastiera: le frecce destra e sinistra passano fra le voci, la freccia giù apre il pannello, Esc lo chiude;
- sotto la larghezza scelta (di partenza 960 px) diventa il menu del telefono, con il pulsante Menu e i pannelli in colonna;
- le voci con sottovoci normali aprono una tendina come sempre.

### Pannello laterale

Un riquadro che entra dal lato della pagina, per esempio con i contatti, un form o un'offerta.

![Il pannello laterale aperto](immagini/manuale-uso/300-coinvolgere-pannello.jpg)

1. Prepara il contenuto in Popup (vedi sopra), per esempio "Pannello contatti".
2. Metti il widget **Pannello laterale** nella pagina e scegli il **Contenuto**.
3. In **Nome del pannello** scrivi un nome breve, per esempio "contatti".
4. Lascia acceso **Mostra un pulsante qui**, oppure spegnilo e apri il pannello da qualsiasi link che punta a `#pannello-contatti`
   (in un pulsante, nel testo, nel menu).
5. Pubblica.

Sul sito il pannello entra da destra o da sinistra (passo 1 nella schermata) e si chiude con la X (passo 2), con Esc o con un clic
fuori. Il fuoco della tastiera resta dentro il pannello finché è aperto.

### Modulo a passi

Un form lungo diviso in passi, con la barra che mostra a che punto si è e il riepilogo prima dell'invio. È un form normale del sito:
gli invii arrivano in **Newsletter e form > Invii dei form** e l'email di avviso parte come sempre.

![Il modulo a passi con la barra e il pulsante Avanti](immagini/manuale-uso/300-coinvolgere-passi.jpg)

1. Crea il form in **Newsletter e form > Form** (o usa uno che hai già).
2. Metti il widget **Modulo a passi** nella pagina e scegli il **Form**.
3. In **Passi** scrivi il titolo di ogni passo e quanti campi prende. I campi si prendono in ordine: il primo passo prende i primi.
4. Alla fine c'è sempre il passo con il riepilogo, la privacy e l'invio (il titolo si cambia in **Titolo dell'ultimo passo**).
5. Pubblica.

Sul sito la barra (passo 1) avanza a ogni passo; **Avanti** (passo 2) va avanti solo se i campi del passo sono compilati bene. Senza
JavaScript il form esce intero in una pagina.

### Sondaggio rapido

Una domanda con da due a sei risposte. Chi visita vota con un clic e vede subito i risultati (o li vede a sondaggio chiuso).

![Il sondaggio rapido sul sito](immagini/manuale-uso/300-coinvolgere-sondaggio.jpg)

1. Metti il widget **Sondaggio rapido** nella pagina.
2. Scrivi la **Domanda** e le **Risposte** (passo 1 nella schermata: le scelte).
3. In **Risultati** scegli se si vedono subito dopo il voto o solo a sondaggio chiuso, e se vuoi la data di chiusura.
4. Pubblica. Chi visita sceglie una risposta e preme **Vota** (passo 2).

I risultati li trovi anche in **Sondaggi e idee > Sondaggi**, con **Scarica il CSV** e **Azzera i voti**.

Da sapere: si vota una volta al giorno per dispositivo. Il sito lo riconosce con un'impronta che cambia ogni giorno (come le
Statistiche), senza cookie e senza salvare dati delle persone. **Non è un sondaggio certificato**: chi vuole può votare da più
dispositivi. Serve a farsi un'idea, non a decidere un'elezione.

### Idee votate

Chi visita propone un'idea (titolo, due righe, l'email se vuole una risposta) e vota quelle degli altri. Le idee nuove escono solo
dopo che le hai approvate.

![Il riquadro delle idee con il pulsante per proporre](immagini/manuale-uso/300-coinvolgere-idee.jpg)

1. Metti il widget **Idee votate** nella pagina; se vuoi, in **Proposte** scegli la lista della newsletter da offrire a chi lascia
   l'email.
2. Sul sito chi visita preme **Proponi un'idea** (passo 1), scrive il titolo (passo 2) e invia (passo 3).
3. Nel pannello apri **Sondaggi e idee**: le idee nuove sono in cima, "Da approvare".

![La pagina Sondaggi e idee del pannello](immagini/manuale-uso/300-coinvolgere-pannello-idee.jpg)

4. Premi **Approva**: l'idea esce sul sito "In valutazione" e si può votare.
5. Quando ci lavori, cambia lo **Stato** in "In lavorazione" e poi in "Fatto", e scrivi una **Risposta**: esce sotto l'idea, sul
   sito. "Scartata" la toglie dal sito.

Da sapere: ogni idea si vota una volta al giorno per dispositivo (come il sondaggio); l'email non si vede mai sul sito e serve solo a rispondere; per lasciare
l'email serve la spunta sulla privacy; chi chiede la newsletter riceve l'email di conferma come in tutti i form.

### Storie

Foto o video brevi in verticale, a tutto schermo, come nelle app dei social. Sulla pagina si vedono i cerchi; al clic la storia si
apre e va avanti da sola.

![I cerchi delle storie](immagini/manuale-uso/300-coinvolgere-storie.jpg)

![Una storia aperta a tutto schermo](immagini/manuale-uso/300-coinvolgere-storia.jpg)

1. Carica le foto (meglio verticali) o i video brevi (MP4 o WebM) in **Media**.
2. Metti il widget **Storie** nella pagina.
3. Per ogni storia scegli la foto o il video, scrivi il nome sotto il cerchio (passo 1), il testo e, se vuoi, il pulsante con il link.
4. Pubblica.

Sul sito si va avanti toccando a destra o con la freccia destra, indietro a sinistra; tenendo premuto la storia si ferma; Esc chiude.
Con "meno movimento" le storie non vanno avanti da sole. Senza JavaScript le storie escono una accanto all'altra.

### Video con capitoli

Un video con l'elenco dei capitoli cliccabili, pulsanti che compaiono durante il video, sottotitoli e trascrizione.

![Il video con i capitoli e la trascrizione](immagini/manuale-uso/300-coinvolgere-video.jpg)

1. Carica il video in **Media** (MP4 o WebM), oppure scegli "YouTube o Vimeo" e incolla l'indirizzo.
2. Scegli la **Copertina** e scrivi il titolo.
3. In **Capitoli** scrivi quando comincia ogni capitolo (minuti:secondi, per esempio 1:20) e il titolo (passo 1).
4. In **Pulsanti che compaiono durante il video** scrivi quando compaiono, quando spariscono, il testo e il link (solo con i video dei
   Media).
5. In **Sottotitoli** incolla il contenuto del file .vtt (comincia con WEBVTT): diventano i sottotitoli del video e la trascrizione
   sotto il video (passo 2).
6. Per i motori di ricerca lascia acceso l'interruttore e scrivi la **data di pubblicazione**: con titolo, descrizione e copertina
   il video entra nei dati per Google con i capitoli.

Da sapere: un video di YouTube o Vimeo si carica solo quando chi visita preme il pulsante (prima nessuna richiesta a quei siti); un
capitolo cliccato apre il video da quel punto.

### Raccolta link

La pagina per la "bio" dei social: foto, nome, una frase, pulsanti grandi con le icone e i social. Si conta quante volte viene
cliccato ogni pulsante.

![La raccolta link a tutta pagina](immagini/manuale-uso/300-coinvolgere-link.jpg)

1. Crea una pagina nuova, per esempio "Link".
2. Nella scheda della pagina scegli **Header: Nessuno** e **Footer: Nessuno**.
3. Nell'editor metti il widget **Raccolta link**, accendi **A tutta pagina** e scegli il livello del nome **H1**.
4. Scegli la foto, scrivi nome e frase, aggiungi i pulsanti (testo, indirizzo, icona; "In evidenza" per il più importante) e i social.
5. Pubblica e metti l'indirizzo della pagina nella bio dei tuoi social.

I clic li trovi in **Sondaggi e idee > Raccolta link**, per gli ultimi 7, 30, 90 giorni o l'anno: solo il numero, senza cookie e
senza dati di chi clicca.

### Obiettivo da raggiungere

Una barra che si riempie con un numero vero: gli iscritti a una lista, i posti presi a un evento, gli invii di un form, i contatti
della newsletter, o un numero che scrivi a mano.

![L'obiettivo con la barra e la frase](immagini/manuale-uso/300-coinvolgere-obiettivo.jpg)

1. Metti il widget **Obiettivo da raggiungere** nella pagina.
2. In **Numero** scegli da dove viene: per esempio "Iscritti attivi a una lista della newsletter" e la lista. Per gli eventi serve
   l'addon Eventi con iscrizione acceso.
3. Scrivi l'**Obiettivo** (per esempio 500) e che cosa si conta (iscritti).
4. La **Frase sotto la barra** può usare {mancano}, {numero}, {obiettivo}, {unita}, {percento}: per esempio "Mancano {mancano}
   {unita}" diventa "Mancano 12 iscritti" (passo 2). La barra è il passo 1.
5. Pubblica. A obiettivo raggiunto esce la frase di festa e, se vuoi, i coriandoli (fermi con "meno movimento").

Il numero si aggiorna da solo, al più tardi ogni dieci minuti.

### Checklist

- [ ] Il widget è nella pagina giusta e la pagina è pubblicata.
- [ ] Menu grande e Pannello laterale: il contenuto è un popup costruito con l'editor, **pubblicato** e **spento**.
- [ ] Barra in alto: le date (se ci sono) sono giuste; il link del messaggio porta dove deve.
- [ ] Modulo a passi: il form è acceso e i passi prendono i campi giusti; un invio di prova arriva in Invii dei form.
- [ ] Sondaggio: la domanda e le risposte sono chiare; hai deciso se mostrare i risultati subito o alla chiusura.
- [ ] Idee votate: controlli **Sondaggi e idee** e approvi le idee nuove.
- [ ] Storie e video: foto e video sono nei Media; il video ha copertina, data e capitoli per i motori di ricerca.
- [ ] Raccolta link: header e footer su "Nessuno", nome in H1, l'indirizzo della pagina è nella bio dei social.
- [ ] Obiettivo: la fonte del numero è quella giusta; la frase si legge bene sia prima sia dopo il traguardo.
- [ ] Hai guardato la pagina anche dal telefono.

## 51. I widget degli effetti (dalla 3.0.0)

Nell'editor c'è un gruppo nuovo di widget, **Effetti**: sei widget che rendono una pagina più viva senza appesantirla. Una foto con
i punti da scoprire, un testo che si accende mentre scorri, immagini che si muovono a velocità diverse, una foto a 360 gradi da girare,
la lente sulla foto di un prodotto e una mappa con le zone da cliccare.

Ognuno arriva con un esempio già pronto: lo metti nella pagina, lo guardi nella tela, poi cambi foto e testi con i tuoi.

Tre cose valgono per tutti e sei:
- **chi ha chiesto meno movimento** (un'impostazione del telefono o del computer) vede tutto fermo: niente animazioni;
- **senza JavaScript** (o con un lettore di schermo) il contenuto si legge comunque: i punti e le zone diventano un elenco, il testo è
  tutto scritto, la foto a 360 gradi è una foto lunga che scorre di lato;
- gli effetti non spostano la pagina mentre si legge, e il loro codice si carica solo nelle pagine che li usano.

### Mettere un widget nella pagina

![La tavolozza dei widget con il gruppo Effetti](immagini/manuale-uso/300-effetti-tavolozza.jpg)

1. Apri la pagina nell'editor (Pagine, poi il nome della pagina).
2. A sinistra, nella scheda **Widget**, scendi fino al gruppo **Effetti** (passo 1 nella schermata), oppure scrivi il nome nella ricerca.
3. Fai clic sul widget (passo 2): entra nella pagina sotto l'elemento selezionato e si apre la scheda **Modifica**.
4. Cambia foto e testi in **Contenuto**; colori, caratteri e bordi in **Stile**; margini e visibilità in **Avanzate**.
5. Premi **Pubblica** in alto a destra.

Le foto si scelgono dai **Media** (pulsante **Scegli** accanto al campo). Un indirizzo di un altro sito non viene accettato: carica
prima la foto nei Media.

### Immagine con punti

Una foto con dei punti numerati sopra: chi visita fa clic su un punto e si apre una carta con titolo, testo, una foto piccola e un link.
Va bene per mostrare un prodotto pezzo per pezzo, una stanza, un macchinario, un piatto con i suoi ingredienti.

![La foto con i punti e la carta aperta sul sito](immagini/manuale-uso/300-effetti-punti.jpg)

Sul sito: chi visita fa clic sul punto (passo 1) e si apre la carta (passo 2). Si chiude con la crocetta, con Esc o con un clic fuori.
Da tastiera si va da un punto all'altro con Tab e si apre con Invio.

Per mettere i tuoi punti:

![I punti nella tela dell'editor e l'elenco dei punti nel pannello](immagini/manuale-uso/300-effetti-punti-editor.jpg)

1. In **Contenuto, Immagine** scegli la tua foto.
2. Scrivi il **Testo alternativo**: cosa si vede nella foto, per chi non vede e per Google.
3. In **Punti** (passo 2 nella schermata) apri un punto e scrivi titolo e testo; se vuoi, una foto piccola e un link.
4. Sposta il punto: **trascinalo nella tela** dove vuoi (passo 1), oppure scrivi **X** (quanto da sinistra, in percentuale) e **Y**
   (quanto dall'alto). Esempio: X 50 e Y 50 è il centro della foto.
5. Con **+ Aggiungi** metti altri punti, fino a 30.

In **Comportamento** scegli se la carta si apre al clic o al passaggio del mouse, numeri o un'icona, se i punti pulsano piano, e se al
telefono (dove i punti sono piccoli) sotto la foto c'è l'elenco numerato dei punti.

### Testo che si rivela

Una frase o un paragrafo che si accende parola per parola (o riga per riga) mentre la pagina scorre. Il testo è tutto nella pagina: i
motori di ricerca e i lettori di schermo lo leggono intero.

![Il testo che si accende mentre scorri](immagini/manuale-uso/300-effetti-rivela.jpg)

1. In **Contenuto, Testo** scrivi la frase. Metti fra *asterischi* la parte che vuoi nel colore d'evidenza: `Il resto lo fa *plumeCMS*.`
2. In **Tipo di testo** scegli Paragrafo o Titolo.
3. In **Comportamento** scegli parola per parola o riga per riga, e quanto bisogna scorrere perché si accenda tutto.
4. In **Stile, Colori** scegli il colore delle parole spente, di quelle accese e della parte fra asterischi.

### Livelli in profondità

Da due a cinque immagini una sopra l'altra che si muovono a velocità diverse quando la pagina scorre (o seguendo il mouse): le lontane
quasi ferme, le vicine più veloci. Sopra, un titolo con il testo e un pulsante, leggibili grazie a un velo scuro.

![Le montagne d'esempio con il titolo sopra](immagini/manuale-uso/300-effetti-livelli.jpg)

1. In **Livelli** metti le immagini **dalla più lontana alla più vicina**. Le PNG con lo sfondo trasparente lasciano vedere quelle dietro.
2. Per ogni livello scegli la **Velocità**: 0 è fermo, 100 il più veloce (i numeri negativi vanno al contrario).
3. In **Testo sopra** scrivi occhiello, titolo, testo e, se vuoi, il pulsante con il suo link.
4. In **Movimento** scegli quando si muovono e quanto.
5. In **Stile** regola l'altezza (anche diversa al telefono) e la forza del velo: più forte se il testo si legge poco.

### Foto a 360 gradi

Una foto panoramica a 360 gradi da girare col dito, col mouse o con le frecce della tastiera, e da avvicinare. Funziona con le foto
"equirettangolari", quelle che fanno i telefoni in modalità panorama 360 o le fotocamere a 360 gradi: sono **larghe il doppio
dell'alte** (per esempio 6000 x 3000 pixel).

![La foto a 360 gradi con i pulsanti](immagini/manuale-uso/300-effetti-360.jpg)

Sul sito: si trascina la foto (passo 1) o si usano i pulsanti (passo 2): girare a sinistra e a destra, avvicinare, allontanare, tutto
schermo. Con la tastiera: un clic sulla foto, poi le frecce e i tasti + e -. La rotella del mouse avvicina solo dopo un clic sulla foto
(o tenendo premuto Ctrl), così chi scorre la pagina non resta intrappolato.

1. In **Contenuto, Immagine** scegli la foto panoramica dai Media.
2. Scrivi il **Testo alternativo**.
3. In **Vista** scegli da dove si comincia a guardare (in gradi), quanto è vicina all'inizio, se gira piano da sola finché nessuno la
   tocca, e se ci sono i pulsanti.

Se la foto pesa più di 8 MB, è larga più di 8192 pixel o non è larga il doppio dell'alta, **nella tela** compare un avviso (chi visita
il sito non lo vede). Una larghezza fra 6000 e 8000 pixel basta e si apre bene anche al telefono.

### Lente sul prodotto

La foto di un prodotto con la lente: passando il mouse si vede ingrandito il punto sotto il mouse; con un clic la foto si apre a tutto
schermo e al telefono si ingrandisce con due dita.

![La lente sulla foto del prodotto](immagini/manuale-uso/300-effetti-lente.jpg)

1. In **Contenuto, Foto del prodotto** scegli la foto **più grande che hai**: la lente usa quella.
2. Scrivi il **Testo alternativo** e, se vuoi, una didascalia.
3. In **Altre foto** aggiungi fino a otto foto: escono come miniature sotto, un clic cambia la foto grande.
4. In **Lente** scegli una lente rotonda sopra la foto, un riquadro ingrandito accanto, o niente; quanto ingrandisce e quanto è grande
   la lente; se al clic la foto si apre a tutto schermo.

A tutto schermo: doppio clic per ingrandire, la rotella o due dita per avvicinare, trascinare per spostarsi, Esc o la crocetta per chiudere.

### Mappa cliccabile

Un'immagine (la piantina di un edificio, la cartina delle zone che servi, uno schema) con delle aree da cliccare: ogni area ha un
nome, un testo, un link e un colore al passaggio.

![La mappa con l'area del laboratorio aperta](immagini/manuale-uso/300-effetti-mappa.jpg)

Sul sito: chi visita fa clic su un'area (passo 1) e si apre la sua carta (passo 2). Da tastiera si passa da un'area all'altra con Tab.
Al telefono, sotto la mappa, c'è l'elenco delle aree.

Per disegnare le aree:

![Gli strumenti per disegnare le aree nella tela](immagini/manuale-uso/300-effetti-mappa-editor.jpg)

1. In **Contenuto, Immagine o SVG della mappa** scegli la tua piantina dai Media.
2. In **Aree** (passo 4) apri un'area e scrivi nome, testo e, se vuoi, il link.
3. Nella tela, sopra la mappa, scegli l'area da disegnare (passo 1) e premi **Ridisegna l'area** (passo 2).
4. Fai clic, uno dopo l'altro, sugli **angoli** dell'area sulla mappa (almeno tre); poi premi **Fine**.
5. Per correggere, **trascina** i pallini degli angoli (passo 3).
6. Se preferisci, scrivi gli angoli a mano nel campo **Angoli dell'area**: coppie X,Y in percentuale separate da uno spazio, per
   esempio `10,10 40,10 40,50 10,50` (un rettangolo).

Se gli angoli di un'area non si leggono (meno di tre, o numeri sbagliati), l'area non esce e nella tela un avviso dice quale.

### Checklist

- [ ] Ogni foto viene dai Media e ha il suo **testo alternativo**.
- [ ] Nell'Immagine con punti e nella Mappa ogni punto e ogni area ha un **titolo** o un **nome** chiaro.
- [ ] I link dei punti e delle aree portano dove devono (provati sul sito, non nella tela).
- [ ] Il testo sopra i **livelli** si legge bene; se no, alza la forza del velo.
- [ ] La foto a 360 gradi è larga il doppio dell'alta e nella tela non c'è nessun avviso.
- [ ] Per la **lente** hai caricato la foto più grande che hai.
- [ ] Hai guardato la pagina al telefono: niente scorre di lato, l'elenco dei punti e delle aree c'è.
- [ ] Hai provato con la tastiera: Tab arriva a punti e aree, Invio apre, Esc chiude.

## 57. I widget per cercare e filtrare gli articoli (dalla 3.5.0; Ultimi articoli dalla 3.5.1)

Nel gruppo **Dal sito** dell'editor ci sono due widget nuovi per chi ha un blog con tanti articoli:

- **Cerca negli articoli**: una casella che mostra gli articoli mentre si scrive, senza aspettare l'Invio;
- **Pulsanti delle categorie**: una fila di pulsanti ("Tutte", "Ricette", "Orto e giardino"...) che filtra la **Griglia di articoli**
  o il widget **Ultimi articoli** della stessa pagina senza ricaricarla (Ultimi articoli dalla 3.5.1).

Si usano da soli o insieme, come nella pagina dell'esempio: la Bottega Rossi ha un blog con ricette, consigli per l'orto, viaggi e
casa, e vuole che chi arriva trovi subito l'articolo che cerca.

Tre cose valgono per tutti e due:
- escono **solo gli articoli pubblicati**: mai le bozze, quelli programmati per un giorno che deve ancora venire e quelli "solo per i
  membri";
- dalla 3.6.0 escono anche gli articoli **esclusi da Google** (scheda dell'articolo, "Nascosto a Google", oppure SEO e AEO > Esclusi da
  Google): l'esclusione vale per i motori di ricerca, non per chi cerca nel tuo sito. La ricerca li trova, come la pagina dei risultati
  del sito, e un pulsante di categoria li mostra, come la pagina della categoria e il numero accanto al pulsante. Restano fuori dalla
  mappa del sito per Google, dai feed e da llms.txt;
- **senza JavaScript** funzionano lo stesso: la casella diventa la ricerca normale del sito, i pulsanti diventano link alle pagine delle
  categorie;
- si usano con la **tastiera** e con un lettore di schermo, e al telefono hanno pulsanti grandi abbastanza per il dito.

### Mettere un widget nella pagina

![La tavolozza con il gruppo Dal sito e i due widget nuovi](immagini/manuale-uso/350-tavolozza.jpg)

1. Apri la pagina nell'editor (Pagine, poi il nome della pagina) e, a sinistra, la scheda **Widget**. Scendi fino al gruppo
   **Dal sito** (passo 1 nella schermata), oppure scrivi il nome nella ricerca dei widget.
2. Fai clic su **Cerca negli articoli** (passo 2) o su **Pulsanti delle categorie** (passo 3): il widget entra nella pagina sotto
   l'elemento selezionato e si apre la scheda **Modifica**.
3. Per i pulsanti serve anche un elenco di articoli nella pagina: una **Griglia di articoli** o un **Ultimi articoli** (sono nello
   stesso gruppo). Mettilo sotto i pulsanti.
4. Premi **Pubblica** in alto a destra.

### Cerca negli articoli

Chi visita scrive nella casella e, dalla seconda lettera, sotto compaiono gli articoli che contengono quelle parole nel titolo, nel
riassunto, nella categoria o nei tag. Maiuscole e accenti non contano: "citta" trova "città".

![La ricerca aperta sul sito, con la parola trovata evidenziata](immagini/manuale-uso/350-cerca-sito.jpg)

Sul sito: si scrive nella casella (passo 1) e sotto compaiono gli articoli, con la parola cercata evidenziata (passo 2). Un clic su un
articolo lo apre. **Vedi tutti i risultati** (passo 3) porta alla pagina di ricerca del sito con tutti gli articoli trovati. Con la
tastiera: freccia giù e freccia su per scegliere, Invio per aprire, Esc per chiudere la lista (un secondo Esc svuota la casella). Se non
trova niente, lo dice.

Per sistemare la casella:

![Le impostazioni di Cerca negli articoli](immagini/manuale-uso/350-cerca-impostazioni.jpg)

1. In **Casella**, scrivi il **Testo d'esempio nella casella** (passo 1), per esempio `Per esempio: zucchine`. Il **Titolo sopra la
   casella** si vede sopra: se lo lasci vuoto resta solo per i lettori di schermo. Nel **Pulsante** scegli la lente, una parola o niente.
2. In **Risultati**, scegli **Quanti risultati mostrare** (passo 2), da 1 a 20. Di partenza sono 6.
3. Scegli **Comincia a cercare dopo quante lettere** (passo 3): con 1 i risultati arrivano alla prima lettera, con 3 sono meno ma più
   precisi. Di partenza 2.
4. In **Dove cercare** (passo 4) lasci **Articoli**; se sul sito ci sono altri contenuti da leggere, puoi cercare anche lì. In **Solo
   una categoria** puoi limitare la ricerca a una categoria (per esempio solo le Ricette).
5. In **Cosa mostrare** accendi o spegni immagine, data, categoria e riassunto di ogni risultato, e cambia le frasi **Vedi tutti i
   risultati** e **Se non trova niente**.
6. In **Stile** cambi colori, bordi, angoli e caratteri della casella, della lista e della parola evidenziata.

### Pulsanti delle categorie

Una fila di pulsanti sopra la Griglia di articoli o sopra Ultimi articoli: un clic su una categoria e l'elenco mostra solo i suoi
articoli, senza ricaricare la pagina. Il pulsante scelto resta acceso; **Tutte** rimette tutti gli articoli.

![I pulsanti sul sito, con Orto e giardino scelto](immagini/manuale-uso/350-filtro-sito.jpg)

Sul sito: un clic su **Orto e giardino** (passo 1) e nella griglia restano solo i suoi articoli (passo 2). Ci sono tutti gli articoli della
categoria, anche quelli esclusi da Google (dalla 3.6.0): sono tanti quanti il numero accanto al pulsante. **Tutte** mostra la griglia
come l'hai impostata, senza gli esclusi da Google, come la pagina del blog. Le pagine della griglia
(1, 2, 3 o "Carica altri") contano solo gli articoli della categoria scelta. L'indirizzo della pagina cambia (finisce con
`?cat=orto`): si può copiare e mandare a qualcuno, che vedrà la griglia già filtrata, e il pulsante **Indietro** del browser torna alla
categoria di prima.

Per sistemare i pulsanti:

![Le impostazioni dei Pulsanti delle categorie](immagini/manuale-uso/350-filtro-impostazioni.jpg)

1. In **Collegamento**, il campo **Collega all'elenco con questo ID** (passo 1) di solito resta **vuoto**: i pulsanti filtrano il
   primo elenco di articoli della pagina, Griglia di articoli o Ultimi articoli. Serve solo se nella pagina ce ne sono più di uno (vedi
   sotto).
2. In **Pulsanti**, scegli **Quali categorie** (passo 2): tutte quelle con almeno un articolo, oppure **Solo quelle che scelgo**. Con
   la seconda, con **+ Aggiungi** metti le categorie una per una, nell'ordine in cui le vuoi.
3. Il **Pulsante per vedere tutto** si può spegnere o chiamare in un altro modo (per esempio "Tutto" o "Tutti gli articoli").
4. Accendi **Mostra quanti articoli ha ogni categoria** (passo 3) se vuoi il numero accanto al nome.
5. In **Aspetto** scegli la **Forma dei pulsanti**: pillola, rettangolo o testo sottolineato. **Al telefono su una riga che scorre di
   lato** tiene i pulsanti su una riga sola, da far scorrere col dito.
6. In **Stile** scegli l'allineamento della fila, lo spazio fra i pulsanti, i colori normali e quelli del pulsante scelto.

### Più griglie nella stessa pagina

Se nella pagina ci sono due elenchi di articoli (due Griglie, o una Griglia e un Ultimi articoli) e vuoi filtrare il secondo, dai un nome
all'elenco e scrivi lo stesso nome nei pulsanti. Vale per la Griglia di articoli e per Ultimi articoli, nello stesso modo.

![Il campo ID CSS nelle Avanzate della Griglia di articoli](immagini/manuale-uso/350-id-griglia.jpg)

1. Nella tela fai clic sulla **Griglia di articoli** (o su **Ultimi articoli**) da filtrare e apri la scheda **Avanzate** (passo 1).
2. Nel campo **ID CSS** (passo 2) scrivi un nome con lettere minuscole, numeri e trattini, per esempio `articoli`.
3. Fai clic sui **Pulsanti delle categorie** e scrivi lo stesso nome, `articoli`, nel campo **Collega all'elenco con questo ID**.
4. Premi **Pubblica**.

### Pulsanti delle categorie con Ultimi articoli (dalla 3.5.1)

Il widget **Ultimi articoli** mostra le schede degli articoli come la pagina del blog. Con i Pulsanti delle categorie sopra, si filtra
come la Griglia.

![Ultimi articoli filtrato dai pulsanti, con Orto e giardino scelto](immagini/manuale-uso/351-ultimi-filtro.jpg)

Esempio: la Bottega Rossi vuole in una pagina "Dal nostro orto" le ultime dodici schede, con i pulsanti per scegliere la categoria.

1. Nell'editor metti i **Pulsanti delle categorie** e, sotto, **Ultimi articoli**. In Ultimi articoli scegli **Quanti** (per esempio
   12) e lascia vuota la **Categoria** (una categoria scelta lì vale finché nessuno preme un pulsante).
2. Premi **Pubblica** e apri la pagina sul sito.
3. Un clic su **Orto e giardino** (passo 1 nella schermata) e restano solo i suoi articoli, al massimo quanti ne hai scelto (passo 2).
   L'indirizzo finisce con `?cat=orto`, come con la Griglia; **Indietro** torna alla categoria di prima.

Un Ultimi articoli **senza** i pulsanti nella pagina resta esattamente com'era.

### Al telefono

![I due widget al telefono](immagini/manuale-uso/350-telefono.jpg)

Al telefono la casella (passo 1) usa un testo abbastanza grande perché il telefono non ingrandisca la pagina quando la tocchi, e i
risultati sono alti abbastanza per il dito. I pulsanti delle categorie (passo 2) stanno su una riga che scorre di lato, senza far
scorrere tutta la pagina.

### Checklist

- [ ] La casella ha un **testo d'esempio** che fa capire cosa cercare (per esempio una parola che c'è davvero negli articoli).
- [ ] Hai provato sul sito, non nella tela: scrivi due lettere e guarda che gli articoli arrivino; prova anche una parola che non c'è.
- [ ] Gli articoli importanti hanno un **riassunto** e la **categoria** giusta: la ricerca guarda anche lì.
- [ ] Sotto i Pulsanti delle categorie c'è una **Griglia di articoli** o un **Ultimi articoli**; se gli elenchi sono due, l'**ID CSS** è
  lo stesso nei due widget.
- [ ] Hai fatto clic su ogni pulsante e su **Tutte**, provato le pagine della griglia e il pulsante **Indietro** del browser.
- [ ] Se hai articoli esclusi da Google: cercandoli nella casella escono, e un clic sulla loro categoria li mostra (dalla 3.6.0). Se un
  articolo non deve uscire per niente, mettilo in bozza o "solo per i membri".
- [ ] Hai cercato una parola nella casella del sito e premuto **Vedi tutti i risultati**: la pagina dei risultati ha le schede del blog
  (capitolo 55, manuale generale).
- [ ] Hai guardato la pagina al telefono: la fila dei pulsanti scorre di lato, la pagina no.
- [ ] Hai provato con la tastiera: Tab arriva alla casella e ai pulsanti, le frecce scelgono, Invio apre, Esc chiude.
