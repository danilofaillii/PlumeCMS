# Manuale d'uso di plumeCMS

Versione del manuale: plumeCMS 2.1.0, 31 ottobre 2026.

## Prima di cominciare

Hai installato plumeCMS e hai davanti un sito che esiste già: pagine, menu, testi d'esempio. Adesso deve diventare tuo.
Questo manuale ti accompagna lì, un passo alla volta.

Ogni capitolo è fatto allo stesso modo:

- **a cosa serve**, in due righe;
- **un esempio vero**, fatto sul sito di prova "Studio Prova" (un negozio): le schermate che vedi sono quelle che
  vedrai tu;
- **i passi**, numerati come i pallini rossi sulle schermate;
- **una checklist**, per sapere quando hai finito;
- **se qualcosa non va**, le cose che capitano più spesso.

Non serve leggerlo tutto di fila. Se è la prima volta, fai i capitoli 1, 2 e 3: in mezz'ora sai muoverti nel pannello.
Poi scegli quello che ti serve.

Una parola sui nomi. **Il pannello** è la parte riservata, dove lavori tu. **Il sito** è quello che vedono le persone.
**Pubblicare** vuol dire rendere visibile sul sito quello che hai preparato nel pannello.

Il manuale ha quattro parti. La **prima** (capitoli 1-30) è il CMS di sempre: c'è su ogni sito. La **seconda**
(capitoli 31-45; il 42 non c'è più) racconta gli **addon**, le funzioni in più che accendi solo se ti servono: prenotazioni, eventi,
recensioni, negozio, statistiche, area riservata, corsi, copia del sito altrove, test e questionari, AI collegate, il CRM, e il marchio per le agenzie (capitolo 45, con la licenza). La **terza** (capitoli 46-51) racconta le capacità nuove dell'editor e i widget nuovi della 3.0.0. La **quarta** (capitoli 52-55) le correzioni della 3.1.0. Tutte e quattro stanno nello stesso PDF,
`manuale-uso.pdf`.

Questo manuale racconta come si usa plumeCMS. Per costruire un tema c'è il manuale dei temi. Per installarlo c'è il file
`INSTALLA.md`, nello zip; durante l'installazione, se un dato non va, l'installatore lo scrive in rosso **sotto la casella
sbagliata** e in cima riassume quante sono ("2 campi da sistemare"). Se il database non risponde, dice in italiano cosa
controllare e dove (per esempio "Utente o password del database sbagliati. Controlla in cPanel, voce Database MySQL...").

Un requisito da sapere subito: il **limite di caricamento** dell'hosting deve essere di **almeno 8 MB**. I pacchetti di
aggiornamento pesano più di 2 MB, il limite che molti hosting hanno di partenza. L'installatore lo controlla al primo
passo (se è più basso compare un **Avviso**, e l'installazione va avanti lo stesso), e lo ricontrollano Impostazioni >
Aggiornamenti e Controlla il server. Si alza da cPanel, voce **MultiPHP INI Editor**: scegli il dominio e metti
`upload_max_filesize` e `post_max_size` a `8M` o più.

---

## 1. Il pannello in cinque minuti

**A cosa serve.** Il pannello è il posto da cui cambi tutto: testi, pagine, immagini, aspetto, utenti. Qui impari a
entrare, a orientarti e a sceglierti i colori del pannello che ti stancano di meno.

### Entrare

Il pannello sta all'indirizzo del sito seguito da `/admin/`. Se il sito è `https://www.tuosito.it`, il pannello è
`https://www.tuosito.it/admin/`. Se hai installato plumeCMS in una cartella (per esempio `https://www.tuosito.it/nuovo`),
il pannello è `https://www.tuosito.it/nuovo/admin/`.

![La pagina di accesso](immagini/manuale-uso/01-accesso.jpg)

1. Scrivi il **nome utente** scelto durante l'installazione.
2. Scrivi la **password**.
3. Premi **Accedi**.

Se sbagli la password troppe volte di fila, il pannello ti fa aspettare qualche minuto: è una protezione contro chi
prova a indovinarla. Se l'hai dimenticata, sotto il modulo c'è il link per reimpostarla via email.

### La dashboard

Dopo l'accesso arrivi alla **Dashboard**: la pagina che ti dice come sta il sito e cosa c'è da fare.

![La dashboard, appena installato il sito](immagini/manuale-uso/01-dashboard.jpg)

1. **Il menu a sinistra.** Tutte le sezioni del pannello. Le voci con la freccetta (Pagine, Newsletter e form, Editor,
   SEO e AEO, Impostazioni) si aprono e mostrano le sottovoci.
2. **I pulsanti rapidi.** + Articolo, + Pagina, + Campagna e Home nell'editor: le cose che si fanno più spesso, a un clic.

In cima c'è sempre la riga **Visita il sito ufficiale plumeCMS**: il link porta a plumecms.it, dove trovi
le versioni nuove, i manuali e le novità. Quando esce una versione nuova, subito dopo compare **Nuova versione disponibile
v. 2.3.1** (con il numero vero) e accanto il pulsante **Installa ora** (capitolo 28).

In alto a sinistra, accanto al nome plumeCMS, c'è sempre la versione installata, per esempio **v. 2.3.0**: la vedi in
ogni pagina del pannello. Al telefono sta accanto al pulsante del menu.

Sotto trovi i riquadri del **tipo di sito** e dei **Primi passi** (capitoli 2 e 3), gli avvisi in giallo, e i numeri
del sito: articoli online, programmati e in bozza, iscritti alla newsletter, form compilati, ultime modifiche, e un
riquadro **Sistema** che dice quando sono girati per l'ultima volta i compiti automatici (il cron, capitolo 26).

### Il menu in basso

In fondo alla colonna di sinistra ci sono quattro voci più piccole: le cose che riguardano te, non il sito.

![Il menu in basso a sinistra](immagini/manuale-uso/01-menu-basso.jpg)

- **Vedi sito** apre il sito in una scheda nuova.
- **Password** cambia nome utente, email e password.
- **Il mio accesso** (1) è il posto dell'aspetto del pannello, dell'accesso a due fattori e dei dispositivi collegati.
- **Esci** chiude la sessione.

### L'aspetto del pannello

Il pannello nasce chiaro, con l'aspetto **Aria**. Se lavori la sera, o se ti piacciono i colori caldi, puoi cambiarlo.
Vale solo per te: ogni utente sceglie il suo, e il sito non cambia.

![La scelta dell'aspetto, in Il mio accesso](immagini/manuale-uso/01-aspetto.jpg)

1. In **Il mio accesso**, riquadro **Aspetto del pannello**, fai clic sulla miniatura che ti piace: **Aria** (chiaro,
   bianco e blu), **Bottega** (caldo, carta crema e terracotta), **Cosmo** (scuro, notte blu e viola), **Lavagna**
   (scuro, verde ardesia e gesso).
2. Premi **Usa questo aspetto**. Il pannello cambia subito.

### Come è fatta una pagina del pannello

Tutte le pagine del pannello seguono le stesse regole, in tutti e quattro gli aspetti:

- ogni **riquadro** ha il titolo in una **fascia colorata** con una striscia del colore d'accento a sinistra: lì comincia
  un argomento nuovo;
- sotto, le **etichette** dei campi sono in carattere normale ("Google Search Console", "Server SMTP"): dicono cosa
  scrivere nella casella subito sotto;
- le **caselle** hanno un bordo ben visibile; quella in cui stai scrivendo ha un contorno del colore d'accento. Il testo
  grigio dentro una casella vuota è solo un esempio ("per esempio mail.tuosito.it"): non è scritto, non si salva;
- **Scegli file** è un pulsante vero: accanto compare il nome del file scelto ("Nessun file selezionato" finché non ne
  scegli uno). Le parole di questo pulsante le scrive il browser nella sua lingua: in un browser in inglese leggi
  **Choose File** e "No file chosen", come nelle schermate di questo manuale;
- un aiuto lungo sta in una riga sottolineata che si apre con un clic ("Come funziona..."): aprila quando ti serve;
- il pulsante pieno del colore d'accento è l'azione principale del riquadro; quelli con il solo bordo sono secondari.

### Le conferme

Prima di un'azione che non si torna indietro facilmente (eliminare, togliere, ripristinare, cambiare il tipo di sito)
il pannello chiede conferma con una **finestra** al centro della pagina.

![La finestra di conferma](immagini/manuale-uso/01-conferma.jpg)

1. **La domanda** dice cosa succede se confermi.
2. **Annulla** chiude la finestra e non cambia niente. Anche il tasto **Esc** o un clic fuori dalla finestra annullano.
3. **Il pulsante che conferma** ripete il nome dell'azione che hai premuto ("Elimina", "Rimuovi", "Usa questo tema"). È
   **rosso** quando l'azione cancella o toglie qualcosa: in quel caso il cursore parte su Annulla, per sicurezza.

### Al telefono

Il pannello si usa anche dal telefono. Il menu si apre con il pulsante **☰** in alto a sinistra. Le tabelle (Articoli,
Pagine, Utenti...) diventano **schede**, una per riga, con il nome di ogni colonna sopra il suo valore: niente da far
scorrere di lato.

**Checklist**

- [ ] Entro nel pannello con il mio nome utente e la mia password.
- [ ] So dove sono la Dashboard, il menu a sinistra e il menu in basso.
- [ ] Ho scelto l'aspetto del pannello che preferisco.

**Se qualcosa non va**

- *Il pannello appare senza colori, solo testo.* Hai aperto un indirizzo con un pezzo in più dopo il nome della pagina
  (per esempio `/admin/index.php/qualcosa`). Torna a `/admin/`.
- *"Nome utente o password non corretti. Controlla le maiuscole e riprova."* Il pannello non dice quale dei due è
  sbagliato, apposta. Controlla il blocco delle maiuscole; se non ricordi la password, usa **Password dimenticata?**.
- *"Troppi tentativi: riprova fra qualche minuto".* Aspetta il tempo indicato. Se sei sicuro della password, controlla
  che il blocco delle maiuscole sia spento.
- *Dopo un aggiornamento il pannello ha i colori di prima.* Il browser ricorda la versione vecchia: ricarica la pagina
  tenendo premuti **Cmd + Maiusc + R** (sul Mac) o **Ctrl + Maiusc + R** (su Windows). Dalla 1.4.1 non dovrebbe più
  succedere.

---

## 2. Il tipo di sito in prova

**A cosa serve.** All'installazione hai scelto un tipo di sito: Vuoto, Personale, Attività, Blog, Portfolio, Formazione, Dojo (dalla 2.58.0, per una scuola di arti marziali) o Su misura. Finché
non lo dichiari definitivo puoi provarli tutti, con un clic, e vedere quale ti somiglia di più.

![Il riquadro del tipo di sito, sulla dashboard](immagini/manuale-uso/02-tipo-sito.jpg)

Il riquadro **Stai provando il sito ...** è aperto la prima volta che entri nella dashboard; dalle volte dopo è chiuso
in una riga, per lasciare spazio al resto. Si apre con un clic sul titolo (o su **Apri per cambiare tipo di sito o
tenerlo così**). Il link **Vai al riquadro** dei Primi passi lo apre da solo.

**Esempio.** Studio Prova è partito come **Attività** (la scheda azzurra, "In prova adesso"). Vogliamo vedere come
starebbe da Blog.

1. Fai clic sulla scheda **Blog**. Il pannello chiede conferma nella sua finestra: premi **Conferma**. Prima di cambiare fa da solo una copia
   del sito (la ritrovi in Impostazioni > Copia del sito), poi cambia le pagine, il menu e i testi d'esempio che il kit
   aveva preparato e che **non hai toccato**. Quello che hai scritto o cambiato tu resta dov'è, e il riquadro ti dice
   cosa è rimasto com'era.
2. Quando il sito ti piace, premi **Definitivo** e conferma con **Definitivo** nella finestra. Il riquadro sparisce e il tipo di sito non si cambia più
   da qui: da quel momento ogni modifica la fai con l'editor, pagina per pagina.

Apri il sito (Vedi sito) dopo ogni cambio: è il modo più veloce per decidere.

**Checklist**

- [ ] Ho provato almeno un altro tipo di sito oltre a quello di partenza.
- [ ] Ho scelto quello giusto e ho premuto **Definitivo**.

**Se qualcosa non va**

- *Vedo solo una riga "Stai provando il sito".* È il riquadro chiuso: fai clic sul titolo per aprirlo.
- *Non vedo il riquadro.* Compare solo sulle installazioni nuove (dalla 1.4.0) e solo all'amministratore. Se il sito è
  stato aggiornato da una versione più vecchia, o se hai già premuto Definitivo, il riquadro non c'è.
- *Ho cambiato tipo e una pagina che avevo ritoccato è rimasta quella vecchia.* È voluto: quello che hai cambiato tu
  non si tocca. Se vuoi la pagina del nuovo tipo, cancella la tua e cambia di nuovo tipo.


### Il kit Formazione

**A cosa serve.** È il tipo di sito per chi insegna: corsi in aula o online, formatori, docenti, coach. Lo scegli nell'installatore,
al passo 4, con la carta **Formazione** (la lavagna verde), oppure dopo, da questo riquadro, finché il tipo di sito è in prova.

Prepara sette pagine, già nel menu: **Home** (apertura, i numeri, i tre corsi, le prossime date, le testimonianze e l'invito),
**Percorsi** (tre listini con il prezzo, i passi e le domande frequenti), **Calendario** (le date dei corsi con il widget Eventi),
**Chi sono**, **Testimonianze**, **Fai il test** e **Contatti** con il form "Scrivimi"; più due articoli d'esempio. Usa solo i
widget del pannello: gli addon restano spenti finché non li accendi tu. Sta bene con tutti i temi, e in particolare con i dieci
temi per chi insegna (capitolo 14).

**Esempio.** Marta tiene corsi di scrittura. Ha scelto Formazione e ora mette le sue date.

1. Apre **Pagine**, poi **Calendario**, e preme **Apri nell'editor visuale**.
2. Fa clic sul widget **Eventi**: nella colonna a sinistra ci sono le quattro date d'esempio.
3. Cambia titolo, data e luogo di ognuna con i suoi corsi; le date passate spariscono da sole dal sito.
4. Preme **Pubblica**. Fa lo stesso con le **Prossime date** della Home e con i prezzi della pagina **Percorsi**.

**La pagina Fai il test.** Nasce sempre ed è un piccolo test da fare da soli: cinque domande scritte nella pagina e due pulsanti,
verso Contatti e verso Percorsi. Così funziona anche senza addon. Se vuoi un test vero, con le risposte e il risultato:

1. Accendi l'addon **Test e questionari** (Impostazioni > Addon) e costruisci il tuo test (capitolo 40).
2. Apri la pagina **Fai il test** nell'editor e al posto del testo con le domande metti un **Riquadro in evidenza** che porta al
   tuo test (il test vero ha un indirizzo suo, `/fai-il-test/<nome del test>/`).
3. Premi **Pubblica**.

**Checklist**

- [ ] Ho cambiato le date del Calendario e della Home con le mie.
- [ ] Ho messo i miei prezzi in Percorsi (o li ho tolti).
- [ ] Ho cambiato le testimonianze d'esempio con quelle vere, o le ho tolte.
- [ ] Ho deciso cosa fare della pagina Fai il test.

### Il sito su misura

**A cosa serve.** Invece di partire da un modello uguale per tutti, rispondi a quattro domande e il sito si compone da
solo: home, pagine, menu e testi pensati per la tua attività. Dove andrà una foto c'è un disegno che dice cosa
fotografare ("La vetrina", "Un prodotto", "Le persone"), e lo sostituisci quando hai le foto vere (capitolo 7).

Lo trovi in due posti: nell'installatore, al passo 4, è la carta **Su misura**; dopo, finché il tipo di sito è in prova,
è la carta **Su misura** di questo riquadro.

![Le quattro domande del sito su misura](immagini/manuale-uso/02-su-misura.jpg)

**Esempio.** Ciclofficina Prova, un negozio di biciclette a Ravenna, vuole anche la pagina delle domande frequenti.

1. **Che attività è?** Scegli la carta più vicina: **Negozio**. Ognuna porta testi suoi: un ristorante ha "Il menù" e
   "Prenota un tavolo", un idraulico "Chiedi un preventivo". Se nessuna ti somiglia, **Un'altra attività** scrive testi
   neutri da adattare.
2. **Dove si trova?** Scrivi la città: **Ravenna**. Finisce nei testi, nei contatti e nella mappa della pagina Contatti.
   Puoi lasciarla vuota.
3. **Cosa offri?** Fino a sei servizi o prodotti, due o tre parole ciascuno: **Biciclette da città**, **Riparazioni**,
   **Noleggio**. Diventano le schede della home e le sezioni della pagina Servizi. Se li lasci vuoti, il sito mette
   quelli tipici dell'attività.
4. **Quali pagine vuoi?** Spunta quelle che servono: qui aggiungiamo **Domande frequenti**. La home c'è sempre. Con
   **Una pagina per ogni servizio** ogni servizio ha la sua pagina, sotto Servizi nel menu.
5. Premi **Componi il sito su misura** e conferma. Come per gli altri cambi, prima il pannello fa una copia del sito.
   Nell'installatore, con la carta Su misura, il pulsante dice **Avanti: le quattro domande**.

![La home di un sito su misura appena composto](immagini/manuale-uso/02-su-misura-home.jpg)

Le risposte restano: se riapri la carta Su misura le ritrovi già scritte. Cambiane una e premi **Ricomponi il sito**:
le pagine che hai già ritoccato, o in cui hai messo una foto vera, restano tue, il riquadro te lo dice.

**Checklist**

- [ ] Ho scelto l'attività e scritto la città.
- [ ] I servizi hanno nomi brevi, come li direi a un cliente al telefono.
- [ ] Nel menu ci sono solo le pagine che userò davvero.
- [ ] Ho aperto il sito e ho letto ogni pagina: i testi sono d'esempio e vanno riscritti con le mie parole.

**Se qualcosa non va**

- *Le foto hanno una scritta "Sostituisci questa foto".* È voluto: sono finte. Si cambiano in Media (capitolo 7).
- *Ho scritto un'emoji nel nome di un servizio e non c'è più.* Il nome di un servizio diventa anche il titolo e
  l'indirizzo di una pagina: le emoji si tolgono.
- *Non vedo la carta Su misura nella dashboard.* Il tipo di sito è già definitivo: da lì in poi il sito si cambia con
  l'editor, pagina per pagina.

---

## 3. I primi passi

**A cosa serve.** Sei cose (sette in un sito su misura) che servono perché il sito sia davvero pronto. Le trovi sulla dashboard, ognuna con il link
alla pagina giusta, e si spuntano da sole quando le hai fatte.

![I Primi passi, sulla dashboard](immagini/manuale-uso/03-primi-passi.jpg)

| Passo | Cosa fare | Capitolo |
|---|---|---|
| Nome e logo del sito | Stile del sito, Identità: nome, logo, icona del browser | 13 |
| I tuoi colori | Stile del sito, Colori globali | 13 |
| Le email partono | Manda un'email di prova al tuo indirizzo | 24 |
| Il cron è attivo | Le due righe nei Cron Job dell'hosting | 25 |
| La prima pagina o il primo articolo | Riscrivi una pagina d'esempio o scrivi un articolo | 4, 9 |
| Le tue foto al posto di quelle finte (solo nei siti su misura) | Media, Da sostituire, Sostituisci | 7 |
| Il tipo di sito è definitivo | Premi Definitivo nel riquadro sopra | 2 |

Quando sono tutte verdi compare **Tutto fatto: nascondi**: premilo e la dashboard torna pulita.

**Checklist**

- [ ] Le voci dei Primi passi sono verdi (sei, sette in un sito su misura).
- [ ] Ho nascosto il riquadro.

---

## 4. Il primo articolo

**A cosa serve.** Gli articoli sono le notizie, i racconti, gli avvisi: hanno una data, finiscono nel blog e nel feed,
si dividono in categorie e tag. Le pagine (capitolo 9) invece stanno ferme: Chi siamo, Servizi, Contatti.

**Esempio.** Studio Prova chiude per ferie e vuole avvisare i clienti con un articolo: "Chiusi per ferie dal 10 al 20
agosto".

### Scrivere il testo

Sulla dashboard premi **+ Articolo** (1).

![Il pulsante + Articolo](immagini/manuale-uso/04-nuovo.jpg)

Si apre l'editor visuale con un articolo nuovo, in bozza, che si chiama "Nuovo articolo". Per prima cosa gli dai un
titolo e un indirizzo: premi **Impostazioni**, in alto.

![Titolo e indirizzo dell'articolo](immagini/manuale-uso/04-titolo.jpg)

1. **Titolo**: "Chiusi per ferie dal 10 al 20 agosto".
2. **Indirizzo**: la parte dopo il nome del sito, solo lettere minuscole, numeri e trattini. Qui `chiusi-per-ferie`:
   l'articolo sarà su `www.tuosito.it/chiusi-per-ferie/`. Corto è meglio.

Premi **Salva impostazioni**. Nella tela, al centro, il titolo cambia.

Ora il testo. Fai **doppio clic** sul riquadro "Scrivi qui il testo." nella tela: a sinistra si apre il pannello
**Modifica**, con la casella del testo.

![Il testo dell'articolo, scritto nel pannello Modifica](immagini/manuale-uso/04-testo.jpg)

3. Scrivi nella casella a sinistra. Mentre scrivi, la tela a destra ti mostra come verrà. La barra sopra la casella fa
   grassetto, corsivo, link, elenchi, titoletti (la tendina "Normal").
4. Premi **Salva bozza**. In alto compare "Bozza salvata alle..." Il sito non è ancora cambiato.

### Rifinire nella scheda

Il testo c'è. Categoria, tag, immagine e data invece stanno nella **scheda** dell'articolo: premi la freccia **←** in
alto a sinistra (5).

![La freccia per tornare alla scheda](immagini/manuale-uso/04-indietro.jpg)

Nella colonna di destra della scheda:

![Categorie, tag e immagine in evidenza](immagini/manuale-uso/04-scheda-destra.jpg)

6. **Categorie**: spunta quella giusta, oppure scrivine una nuova in **Aggiungi una categoria nuova** (qui "Avvisi").
   Si crea quando salvi.
7. **Tag**: scrivi una parola e premi **Invio** (qui "orari"). I tag sono più liberi delle categorie: servono a
   ritrovare gli articoli che parlano della stessa cosa.
8. **Immagine in evidenza**: premi **Scegli l'immagine**. Nella finestra fai clic su un'immagine già caricata (la ricerca
   aiuta a trovarla), oppure premi **Carica un'immagine** per prenderla dal computer (capitolo 7). Il pulsante diventa
   **Cambia** e compare **Togli**. Sotto scrivi il **Testo alternativo**: cosa si vede nella foto, per chi non vede e per
   Google.
   L'immagine in evidenza esce nelle schede del blog e quando qualcuno condivide l'articolo, non in cima all'articolo:
   se la vuoi anche lì, mettila nel testo con un widget Immagine.

Più in basso, a sinistra:

![L'estratto](immagini/manuale-uso/04-estratto.jpg)

9. **Estratto**: due righe che riassumono l'articolo. Escono nelle schede del blog e sui social.

### Pubblicare

![Il riquadro Pubblica della scheda](immagini/manuale-uso/04-pubblica.jpg)

10. **Visibilità**: scegli **Pubblicato**.
11. Premi **Pubblica**. L'articolo è online, con il testo che hai scritto nell'editor.

![L'articolo sul sito](immagini/manuale-uso/04-sul-sito.jpg)

Vuoi che sotto ogni articolo esca sempre lo stesso invito (passa in negozio, iscriviti alla newsletter)? Non va
scritto in ogni articolo: lo prepari una volta sola con **Aggiungi sempre alla fine**, capitolo 16.

**Checklist**

- [ ] Il titolo è quello giusto e l'indirizzo è corto e leggibile.
- [ ] Il testo è salvato (Salva bozza nell'editor).
- [ ] C'è almeno una categoria.
- [ ] L'immagine in evidenza ha il testo alternativo.
- [ ] L'estratto riassume l'articolo in due righe.
- [ ] Ho premuto Pubblica e ho aperto l'articolo sul sito per guardarlo.

**Se qualcosa non va**

- *"L'indirizzo è già usato".* C'è già un contenuto con quell'indirizzo: scegline un altro.
- *Sul sito l'articolo non si vede.* Controlla che la Visibilità sia "Pubblicato" e che la data non sia nel futuro
  (altrimenti è programmato, capitolo 5).
- *Ho cambiato l'indirizzo di un articolo già pubblicato.* Nessun problema: dal vecchio indirizzo parte da solo un
  redirect al nuovo, e i link già condivisi continuano a funzionare.
- *Ho fatto modifiche all'articolo già online, nell'editor, e sul sito non si vedono.* Nell'editor hai premuto Salva
  bozza: per mandarle online premi **Pubblica** nell'editor.
- *In Bozze ci sono dei "Nuovo articolo" vuoti.* **+ Articolo** crea subito la bozza; se l'hai aperta e chiusa senza
  scrivere niente, resta lì vuota. Non serve cancellarla: il giro del mattino del cron (capitolo 26) la mette nel cestino
  dopo un giorno. Una bozza in cui hai scritto qualcosa, o a cui hai cambiato il titolo, non la tocca mai.

---

## 5. Programmare un articolo

**A cosa serve.** Scrivi oggi, esce domani alle 8, anche se dormi. Un articolo con una data futura è **programmato**:
esce da solo all'ora che hai scelto.

**Esempio.** "Da settembre apriamo anche il sabato": scritto oggi, deve uscire fra cinque giorni alle 8.

Scrivi l'articolo come nel capitolo 4. Poi, nella scheda, riquadro **Pubblica**:

![Data e ora di uscita](immagini/manuale-uso/05-data.jpg)

1. **Visibilità**: **Pubblicato**.
2. **Data e ora di uscita**: il giorno e l'ora in cui deve uscire.
3. Premi **Pubblica**. Il pannello risponde "Articolo aggiornato" e nell'elenco degli articoli lo trovi come
   **Programmato**.

![L'elenco degli articoli, con quello programmato](immagini/manuale-uso/05-elenco.jpg)

Nell'elenco, la colonna **Parole e parola chiave** dice quante parole ha il testo e quanto spesso compaiono la parola
chiave principale e le correlate (la scegli nella scheda, riquadro SEO; passa il mouse sul titolo della colonna per la
spiegazione). Un articolo senza parola chiave dice **nessuna parola chiave**. Il filtro **Pillar e cluster** compare solo
quando hai segnato almeno un articolo come pillar.

Al telefono l'elenco diventa una serie di schede, una per articolo, con il nome di ogni colonna sopra il suo valore.

Sulla dashboard, nel riquadro **Contenuti**, la voce **Prossime uscite** ti ricorda cosa sta per uscire e quando.

![Le prossime uscite, sulla dashboard](immagini/manuale-uso/05-prossime.jpg)

**Checklist**

- [ ] Visibilità "Pubblicato" e una data futura.
- [ ] Nell'elenco l'articolo è "Programmato".
- [ ] Il cron è attivo (capitolo 26): avvisa i motori di ricerca delle pagine nuove.

**Se qualcosa non va**

- *L'ho programmato ma è uscito subito.* La data era nel passato, o l'ora era già passata. Controlla data **e** ora.
- *Voglio rimandarlo.* Apri l'articolo, cambia la data, premi Aggiorna.
- *Voglio fermarlo.* Visibilità "Bozza", Salva bozza: resta tuo finché non lo pubblichi.

---

## 6. Categorie e tag

**A cosa serve.** Le **categorie** sono i cassetti del blog: pochi, stabili (Avvisi, Novità, Consigli). I **tag** sono
le etichette: tante, libere (orari, saldi, agosto). Ogni categoria e ogni tag ha la sua pagina sul sito, con i suoi
articoli.

Le crei mentre scrivi un articolo (capitolo 4), oppure dalla voce **Categorie** (o **Tag**) del menu.

![Una categoria nuova](immagini/manuale-uso/06-categorie.jpg)

1. **Nome**: come si legge sul sito ("Novità"). Lo **Slug** (l'indirizzo) si fa da solo dal nome, se lo lasci vuoto.
   La **Descrizione** esce in cima alla pagina della categoria e, dalla 2.40.0, è anche la descrizione che Google mostra sotto
   il titolo nei risultati di ricerca (senza grassetti e link, accorciata intorno a 160 caratteri; dalla seconda pagina con
   "Pagina 2 di 3."). Esce anche nell'anteprima quando qualcuno condivide il link della categoria.
2. Premi **Aggiungi**.

A destra c'è l'elenco, con quanti articoli ha ogni voce, e i link per modificarla o eliminarla.

**Checklist**

- [ ] Le categorie sono poche e chiare (meglio 3-6 che 20).
- [ ] Ogni categoria ha una descrizione di una o due frasi, scritta per chi la legge su Google (che cosa trova lì dentro).

**Se qualcosa non va**

- *Ho cambiato lo slug di una categoria.* Gli articoli seguono e dal vecchio indirizzo parte un redirect.
- *Ho eliminato una categoria per sbaglio.* Gli articoli restano, senza quella categoria: ricreala e rispuntala.

---

## 7. Le immagini: Media

**A cosa serve.** **Media** è la libreria di tutte le immagini del sito. Le carichi qui, oppure direttamente
dall'editor, dalla scheda e da ogni pagina del pannello che chiede un'immagine (con **Scegli dai Media**, più sotto):
finiscono comunque qui.

![Caricare una foto](immagini/manuale-uso/07-carica.jpg)

1. Premi **Scegli file** e prendi la foto dal computer (JPEG, PNG, GIF, WebP, AVIF o SVG).
2. Premi **Carica**.

![La libreria Media](immagini/manuale-uso/07-libreria.jpg)

Quando carichi una foto JPEG o PNG, plumeCMS la sistema da solo:

- la raddrizza, se viene dal telefono girata;
- la rimpicciolisce se è enorme (oltre 2560 pixel sul lato lungo: la misura si cambia nel riquadro **Foto leggere**
  della stessa pagina);
- toglie i dati nascosti, come la posizione GPS e il modello del telefono;
- le fa accanto una versione **WebP**, più leggera, che il sito dà ai browser che la sanno leggere.

Tu non devi fare niente: il sito è più veloce e la tua casa non finisce su internet dentro una foto.

### Le misure delle foto

Una foto larga 2560 pixel è giusta per un computer grande, ma su un telefono pesa dieci volte quello che serve. Per questo
plumeCMS, quando carichi una foto, ne prepara accanto alcune copie più piccole (480, 768, 1200, 1600 e 2560 pixel di
larghezza, in WebP), e il browser prende da solo quella adatta allo schermo. Le misure più grandi della foto non si
fanno: una foto di 900 pixel ha solo le copie da 480 e 768.

Le foto caricate prima di questa versione restano come sono finché non prepari le loro misure:

1. Vai in **Media**, scheda **Foto leggere**, e apri il riquadro **Misure create**.
2. Leggi quante foto hanno già le misure e quante no, e lo spazio che occupano.
3. Premi **Prepara le misure di tutte le foto**. La pagina lavora a giri e aggiorna i numeri da sola; se la chiudi, il
   lavoro continua con il controllo automatico del sito (il cron), poche foto alla volta.
4. Quando compare **Finito**, tutte le foto hanno le loro misure.

Nella scheda di ogni foto (fai clic sulla foto in Media) la riga **Misure create** dice quali misure ci sono. **Pulizia**
non propone mai di cancellare le misure: vanno via da sole insieme alla foto.

**Checklist**

- [ ] Il riquadro Misure create dice che tutte le foto hanno le misure.

### Le foto finte del sito su misura

Un sito su misura (capitolo 2) parte con dei disegni al posto delle foto: ognuno dice cosa ritrarre. In Media li trovi
nella cartella **Da sostituire**, e un avviso in cima ti dice quanti ne restano.

![Media, Da sostituire](immagini/manuale-uso/07-sostituisci.jpg)

1. Premi **Da sostituire** nell'avviso (o fra le cartelle).
2. Sotto il disegno che vuoi cambiare premi **Sostituisci** e scegli la foto dal computer. Appena la scegli, parte: la
   foto si carica, prende il posto del disegno in tutte le pagine, gli articoli, l'header e il footer, e il disegno si
   cancella. Il messaggio verde ti dice in quanti punti del sito l'ha messa.

Una foto per la home in larghezza va bene orizzontale (il disegno è largo), una per "Chi siamo" va bene verticale.
Sostituisci lo usa solo l'amministratore.

### La scheda dell'immagine

**A cosa serve.** Ogni foto della libreria ha una sua **scheda**: lì scrivi una volta sola cosa si vede, chi l'ha scattata e a
quali condizioni la puoi usare, e il sito lo usa dappertutto. Si apre con un clic sulla foto in **Media** (oppure con il
pulsante **Scheda e dati** sotto la foto).

![La scheda dell'immagine](immagini/manuale-uso/07-scheda.jpg)

1. **Testo alternativo (alt)**: cosa si vede, per chi non vede la foto (chi usa un lettore di schermo) e per Google. Sotto
   la casella il pannello conta i caratteri e ti consiglia: da 5 a 125 caratteri, e non cominciare con "immagine di" o
   "foto di" (si capisce già). Vale in tutte le pagine che usano la foto senza un alt loro: se nel widget scrivi un alt
   diverso, vince quello del widget.
2. **Didascalia**: la riga che può comparire sotto la foto. Esce nei widget **Immagine** e **Galleria** solo se nel widget
   accendi **Mostra la didascalia della libreria** e lì la didascalia è vuota. Il **Titolo**, sopra, è un nome leggibile
   per la libreria e per Google: non compare sul sito.
3. **Descrizione**: più lunga dell'alt, racconta la foto e il contesto ("Le tre persone del laboratorio, in grembiule,
   davanti al forno..."). Serve a chi usa un lettore di schermo e a Google.
4. **Autore o crediti** e **L'autore è** (una persona o un'organizzazione): chi ha scattato la foto.
5. **Licenza**, **Pagina della licenza**, **Indirizzo della fonte**: a quali condizioni la usi e da dove viene.
6. **Dove è usata**: le pagine, gli articoli, i modelli (header, footer), i form, i popup e le newsletter dove compare.
   "forse" vuol dire che il nome del file compare in una bozza o in un punto che il pannello non sa leggere bene.

In fondo alla scheda ci sono dimensioni, peso, formato e data della foto. Premi **Salva i dati della foto**. Se un campo
è sbagliato (per esempio un indirizzo che non comincia con https://) il pannello lo segna in rosso e dice cosa scrivere;
gli altri campi restano come li hai scritti.

**Crediti e licenze: perché contano.** Una foto trovata su internet non è tua: chi l'ha scattata decide come si può usare.
Con **CC0** o **pubblico dominio** puoi usarla senza obblighi; con **CC BY** devi citare l'autore (scrivilo nella
didascalia e accendi "Mostra la didascalia della libreria"); con **CC BY-SA** anche la tua versione deve restare con la
stessa licenza; con **tutti i diritti riservati** serve il permesso di chi l'ha scattata. Le foto tue o del tuo
fotografo: scrivi il nome e "Tutti i diritti riservati". Se non sai la licenza, lascia **Non indicata**: meglio niente che
una licenza sbagliata. Le foto che importa l'AI collegata (capitolo 41) arrivano con autore, licenza e fonte già scritti:
controllali.

Google legge questi dati per la foto principale della pagina (quella in evidenza, o la foto dell'Apertura): titolo,
didascalia, descrizione, autore e licenza finiscono nei dati per Google della pagina, e Google Immagini può mostrare "Dettagli
della licenza". Senza dati scritti non esce niente in più.

**Il nome del file.** Le foto del telefono si chiamano IMG_20261108_123456.jpg o DSC0001.jpg. Quando carichi una foto in Media,
scrivi il **Titolo (facoltativo)** accanto al pulsante: un nome così diventa leggibile (vetrina-di-sera-a1b2c3.jpg). Le
foto già caricate non cambiano nome, perché le pagine che le usano si romperebbero. Nella scheda, **Rinomina il file**
c'è solo per una foto che non è usata da nessuna parte.

### Dati delle immagini: le foto a cui manca qualcosa

La scheda **Dati delle immagini** di Media (prima si chiamava "Senza alt") raccoglie le foto a cui manca qualcosa, per
sistemarle senza aprirle una per una.

![Media, Dati delle immagini](immagini/manuale-uso/07-dati.jpg)

1. Apri **Media** e premi la scheda **Dati delle immagini**.
2. Scegli il filtro: **Senza alt**, **Senza descrizione**, **Importate senza crediti** (foto prese dall'AI senza autore
   né licenza), **Pesanti** (oltre 500 KB: rallentano le pagine), **Tutte**. Fra parentesi quante sono.
3. Con **Senza alt**, il primo riquadro, **Nelle pagine**, elenca le immagini dei contenuti pubblicati con il testo
   alternativo vuoto: la pagina, il widget, il nome del file. Scrivi nella casella cosa si vede ("Il laboratorio, con il
   tornio e gli scaffali dei vasi") e premi Invio, o esci dalla casella: si salva da solo, "Salvato" compare sotto. L'alt
   va nella libreria e vale per **tutte** le pagine che usano quella foto senza un alt loro.
4. Se preferisci scriverlo nel widget, **Apri nell'editor** ti porta alla pagina.

Il secondo riquadro, **Nella libreria**, elenca le foto del filtro scelto, con la casella giusta (l'alt, la descrizione o
l'autore) e il link **Scheda** per tutti gli altri campi. Con **Senza alt**, in fondo, **Le immagini con l'alt** le
rimostra per cambiarlo. Nella Tabella SEO (capitolo 23) la colonna "Immagini senza alt" conta le stesse foto.

**Con l'AI collegata** (capitolo 41) puoi farti aiutare. Frasi pronte da scrivere alla tua AI:

- "Guarda le immagini del mio sito senza alt e proponi un testo alternativo per ognuna."
- "Compila gli alt mancanti e una descrizione per le foto delle pagine principali."
- "Proponi titolo e didascalia per le foto importate questo mese."

L'AI non cambia niente da sola: le sue proposte arrivano in **AI collegate > Proposte**, raggruppate sotto **Dati delle
immagini**, e le approvi tutte insieme (**Approva tutte**) o una per una.

### Scegliere un'immagine da qualunque pagina del pannello

Dove il pannello chiede un'immagine (l'immagine social della SEO, il logo, la foto di un popup, di un corso, di un
evento...) accanto alla casella c'è il pulsante **Scegli dai Media**. Non serve copiare indirizzi da una pagina
all'altra.

![Un campo immagine, con la miniatura](immagini/manuale-uso/07-scegli-campo.jpg)

1. La **miniatura** a sinistra ti fa vedere l'immagine scelta. Se resta un punto esclamativo rosso, l'indirizzo scritto
   nella casella non porta a un'immagine: controlla di averlo scritto giusto.
2. **Scegli dai Media** apre la libreria.
3. La **X** toglie l'immagine (la casella si svuota). Ricordati di salvare la pagina.

![La finestra Scegli un'immagine](immagini/manuale-uso/07-scegli-finestra.jpg)

Si apre la finestra **Scegli un'immagine**:

1. **Cerca nel nome**: scrivi una parte del nome del file (per esempio "logo"). La griglia mostra solo quelle che
   corrispondono.
2. **Tutte le cartelle**: la tendina restringe a una cartella (Archivio, Editor delle pagine, Newsletter...).
3. **Carica un'immagine**: prende un file dal computer, lo carica in Media e lo sceglie subito. Puoi anche trascinare il
   file sopra la finestra. Mentre carica, una barra sottile mostra a che punto è.
4. Fai clic sull'immagine che vuoi: la finestra si chiude e l'indirizzo entra da solo nella casella. L'immagine già
   scelta ha il bordo colorato.
5. **Oppure usa un indirizzo**: se l'immagine sta su un altro sito, scrivi qui il suo indirizzo e premi **Usa**.

Sotto la ricerca c'è il conto, per esempio "60 di 171 immagini": le immagini arrivano 60 alla volta e le altre si
caricano da sole quando scorri in fondo (oppure premi **Mostra altre immagini**).

Con la tastiera: **Invio** sul pulsante apre la finestra con il cursore nella ricerca; **freccia giù** porta alla prima
immagine; le **frecce** si muovono fra le immagini; **Invio** sceglie; **Esc** chiude senza cambiare niente.

Al telefono la finestra prende tutto lo schermo: si sceglie con un tocco, **Chiudi** è in fondo.

Dove trovi Scegli dai Media:

| Pagina | Campo |
|---|---|
| SEO e AEO > Globale SEO | Immagine social predefinita |
| SEO e AEO > Schema e AEO | Logo e Immagine dell'organizzazione, Foto della persona |
| Social > Calendario (un testo nuovo) | Immagine per LinkedIn e Facebook, Immagine per Instagram |
| Popup | Immagine |
| Articoli e pagine (la scheda) | Immagine in evidenza (**Scegli l'immagine**), **+ Immagine** nel testo |
| Editor > Stile del sito | Logo, Icona del sito, Immagine di sfondo |
| Newsletter e form > Campagne email, una campagna, sezione Design | il pulsante dell'immagine nella barra del testo |
| Corsi (addon) | Immagine del corso |
| Eventi (addon) | Foto dell'evento |
| Vetrina (addon) | Foto del prodotto (si aggiungono all'elenco) |

**Checklist**

- [ ] La cartella Da sostituire è vuota (e la voce dei Primi passi è verde).
- [ ] Le foto hanno un nome che dice cosa sono (vetrina-natale.jpg è meglio di IMG_4021.jpg): scrivi il titolo quando le carichi.
- [ ] Ogni foto usata nelle pagine ha il testo alternativo (lo scrivi dove la usi, oppure in Media > Dati delle immagini).
- [ ] Le foto principali delle pagine hanno anche titolo e descrizione nella loro scheda.
- [ ] Le foto non tue hanno autore e licenza; con CC BY l'autore è citato nella didascalia.
- [ ] Il filtro Pesanti è vuoto (o quasi).

**Se qualcosa non va**

- *"Il file supera il limite di caricamento del server".* L'hosting accetta file fino a una certa misura (spesso 2 MB).
  Rimpicciolisci la foto prima di caricarla, oppure chiedi all'hosting di alzare `upload_max_filesize`.
- *Ho cancellato una foto e in una pagina c'è un buco.* Il pannello te lo aveva chiesto: ricaricala e rimettila nella
  pagina.

---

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
6. **Revisioni**: tutte le versioni salvate, capitolo 12.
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
Stile del sito (capitolo 13), non zero. Appena sposti il cursore o scrivi un numero, il valore diventa tuo.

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
**Rimuovi**. I link dei testi si aprono in una scheda nuova del browser.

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
orari, posti e conferme automatiche c'è l'addon Prenotazioni (capitolo 32): con l'addon acceso, nel pannello Modifica del
widget c'è scritto "Hai l'addon Prenotazioni acceso".

**Esempio: la Trattoria da Anna.**

1. Nell'editor trascina **Richiesta di prenotazione** (gruppo Dal sito) nella pagina, poi doppio clic sul widget.
2. **Cosa si prenota**: **Un tavolo (data, ora, persone)**.
3. **A chi arriva la richiesta (email)**: `prenotazioni@trattoriadaanna.it`. Fino a tre indirizzi, separati da una
   virgola. Se la lasci vuota, la richiesta va all'indirizzo degli avvisi del sito (Impostazioni, Posta in uscita,
   capitolo 25). Dalla 2.2.0 questa casella la cambia solo un amministratore: un redattore la vede spenta, così le
   richieste dei clienti non possono finire a un indirizzo sbagliato.
4. Nella sezione **Campi**: **Quante persone al massimo** `12`, **Telefono obbligatorio**, il **Campo per le note**
   (allergie, seggiolone...), il **Testo del pulsante**. Nella sezione **Dopo l'invio** c'è il **Messaggio dopo l'invio**.
5. Premi **Pubblica**. Poi prova tu: compila il modulo sul sito, spunta la privacy e **Sono una persona**, premi **Invia
   la richiesta**. Deve comparire "Grazie, abbiamo ricevuto la tua richiesta...", e nella casella di posta l'email
   "Richiesta di prenotazione: ...". Con **Rispondi** scrivi direttamente al cliente. Dalla 2.31.0 l'email non ha il pulsante
   **Apri nel pannello**: rispondendo, il cliente riceverebbe sotto la tua risposta anche l'indirizzo del tuo pannello. Se lo
   vuoi lo stesso, si accende in **Impostazioni > Configurazione email**, riquadro **Gli avvisi che ricevi** (capitolo 25).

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

Poi doppio clic sul testo sotto, e scrivi le due righe di presentazione, come nel capitolo 4.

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
   widget segue i colori e i caratteri del sito (capitolo 13): è quasi sempre la scelta migliore.

### Al telefono

![La pagina al telefono](immagini/manuale-uso/09-telefono.jpg)

10. Premi l'icona del **telefono** in alto: le due colonne si mettono una sotto l'altra da sole. Guarda che tutto si
    legga bene; poi torna al computer.

### Pubblicare

Premi **Pubblica** e conferma.

![La pagina pubblicata](immagini/manuale-uso/09-pubblicata.jpg)

11. In alto compare "Pubblicata alle...". La pagina è online.

![La pagina sul sito](immagini/manuale-uso/09-sul-sito.jpg)

Manca una cosa: nessuno la trova, perché non è nel menu. Lo sistemi nel capitolo 17.

**Checklist**

- [ ] La pagina ha un solo titolo H1 (il primo, grande).
- [ ] Ogni immagine ha il testo alternativo.
- [ ] Ho guardato la pagina anche al telefono.
- [ ] I pulsanti portano dove devono (provali sul sito).
- [ ] Ho premuto Pubblica.
- [ ] La pagina è nel menu (capitolo 17).

**Se qualcosa non va**

- *Il widget è entrato nel posto sbagliato.* Trascinalo dove vuoi, oppure usa le frecce **↑ ↓** del pannello Modifica.
- *Ho cancellato qualcosa per sbaglio.* **Annulla** (la freccia in alto, o Ctrl+Z). Se hai già salvato, c'è Revisioni
  (capitolo 12).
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
una foto. Ha ventisei **disposizioni**: le stesse parole e la stessa foto messe insieme in ventisei modi.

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
| Orbita | la foto in un cerchio con due orbite, l'onda che ci gira sopra | coach, consulenti | |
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

Le disposizioni che si muovono (orbita, nastro, terminale, orizzonte, faro, note) restano ferme per chi ha chiesto al
computer o al telefono meno movimento. Al telefono ognuna si mette in colonna.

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
- [ ] Se la disposizione ha un campo in più (righe, parola, video, etichette, punto, forma, foto "prima"), l'ho riempito.
- [ ] Ho guardato l'Apertura anche al telefono.

---

## 12. Tornare indietro: revisioni e versioni

**A cosa serve.** Ogni salvataggio e ogni pubblicazione lasciano una **versione**. Se una modifica non ti convince,
torni a com'era prima, anche dopo giorni.

Nell'editor premi **Revisioni**: a destra si apre l'elenco.

![Il pannello Revisioni dell'editor](immagini/manuale-uso/12-revisioni.jpg)

1. Ogni riga è una versione, con data, ora, chi l'ha salvata e se era pubblicata.
   - **Cosa è cambiato** la confronta con quella prima, in parole leggibili.
   - **Rispetto alla tela** la confronta con quello che hai adesso nell'editor.
   - **Carica nella tela** la riporta nell'editor: il sito cambia solo quando premi Pubblica.
   - **Aggiungi nota** le dà un nome ("prima dei saldi").

La pagina **Editor > Versioni** del pannello raccoglie le versioni di tutto: pagine, articoli, header, footer, menu,
stile del sito, con anteprima e ripristino.

![La pagina Versioni](immagini/manuale-uso/12-versioni.jpg)

**Checklist**

- [ ] Prima di un cambiamento grosso aggiungo una nota alla versione di adesso.
- [ ] So riportare una versione nella tela e pubblicarla.

---

## 13. Stile del sito

**A cosa serve.** I colori, i caratteri e le misure di **tutto** il sito, in una pagina sola. Cambi il colore principale
qui, e cambia ovunque: pulsanti, titoli evidenziati, link. Si apre da **Editor > Stile del sito**.

![I colori globali](immagini/manuale-uso/13-colori.jpg)

A sinistra le sezioni: **Colori globali**, **Caratteri globali**, **Tipografia** (corpo, paragrafi, link, titoli da H1 a
H6), **Pulsanti**, **Immagini**, **Campi dei moduli**, **Layout** (larghezza della pagina), **Sfondo del sito**,
**Identità del sito**, **CSS personalizzato**. A destra vedi il sito vero, che cambia mentre scegli. **Niente cambia sul
sito finché non premi Salva.**

1. **Colori globali**: i cinque colori di sistema (Primario, Secondario, Testo, Accento, Sfondo del sito). Puoi
   aggiungerne di tuoi con un nome: compaiono nelle tendine dell'editor.
2. Ogni riquadro si apre e si chiude con un clic sul titolo.

![Identità del sito: nome, logo, icona](immagini/manuale-uso/13-identita.jpg)

3. **Identità del sito**: il **nome**, il **sottotitolo**, la **descrizione in una riga**, il **logo** (se lo lasci
   vuoto la testata scrive il nome in lettere) e l'**icona del sito** (la piccola immagine nella scheda del browser:
   meglio quadrata, almeno 64 pixel). Logo, icona e, in **Sfondo del sito**, l'**immagine di sfondo** si scelgono con
   **Scegli dai Media**: si apre la stessa finestra di tutto il pannello, con la ricerca su tutte le immagini e
   **Carica un'immagine** (capitolo 7). La **X** accanto, che toglie l'immagine, compare solo quando ce n'è una.

In alto, **Cronologia** mostra i salvataggi di prima; **Ripristina predefiniti** torna allo stile di partenza.

**Checklist**

- [ ] Il colore Primario è quello del mio marchio.
- [ ] Ho messo il logo e l'icona del sito.
- [ ] Ho controllato l'anteprima su Desktop, Tablet e Telefono.
- [ ] Ho premuto **Salva**.

**Se qualcosa non va**

- *Ho cambiato tutto e non mi piace più.* Cronologia, oppure Editor > Versioni: lo stile di prima c'è.
- *Ho messo il logo nuovo, ho salvato, ma sul sito c'è ancora quello vecchio.* Succede quando nell'header (o nel footer)
  il widget **Logo del sito** ha un'immagine sua: quella vince sul logo di Identità del sito. Lo Stile del sito te lo
  dice: sotto Identità compare un riquadro giallo **Il logo scelto qui non compare in: Header "..."**, con il link al
  modello. Per sistemare:
  1. fai clic sul nome del modello nel riquadro giallo: si apre nell'editor;
  2. fai clic sul logo nella tela;
  3. nella scheda **Contenuto**, accanto a **Immagine del logo**, premi la **X** per svuotarla;
  4. premi **Pubblica** e conferma.
  Da quel momento il widget usa il logo di Identità del sito, e il riquadro giallo sparisce. Se invece vuoi proprio un logo
  diverso in quell'header, lascia l'immagine nel widget: il riquadro giallo te lo ricorda soltanto.

---

## 14. I temi

**A cosa serve.** Un **tema** cambia l'aspetto del sito in un colpo solo: colori, caratteri, pulsanti, sfondo, header e
footer. Pagine, articoli, menu e immagini restano come sono. Si apre da **Editor > Temi**.

![La pagina dei temi](immagini/manuale-uso/14-temi.jpg)

Ogni tema ha una scheda con l'anteprima e quattro pulsanti:

- **Anteprima** apre il sito vero con quel tema, solo per te. Guardalo sempre prima di attivarlo.
- **Usa questo tema** lo mette sul sito, dopo una conferma. Lo stile di prima resta nelle Versioni.
- **Scarica** ne fa uno zip, da portare su un altro sito.
- **Elimina** lo toglie.

In alto: **Scarica l'aspetto di adesso come tema** salva il tuo stile come tema; **Carica un tema** installa uno zip.
Trentuno temi sono già dentro:

- **Aria** (chiaro e pulito), **Bottega** (caldo, artigiano), **Cosmo** (scuro, con il viola e il ciano);
- le quattro stagioni: **Estate** (sabbia, corallo e blu del largo), **Inverno** (bianco ghiaccio e blu profondo),
  **Autunno** (scuro, castagna, zucca e ocra), **Primavera** (bianco verdino, rosa pesco e verde foglia);
- le tinte piene: **Giallo**, **Rosso** e **Verde** (sfondo pieno, testo nero) e **Blu** (sfondo pieno, testo bianco).
  Su tutti e quattro le scritte sono misurate per leggersi bene.
- dieci temi per chi insegna, fa corsi o accompagna le persone (dalla 2.57.0): **Aula** (la lavagna: verde ardesia, gesso
  ed evidenziatore giallo), **Palco** (nero e ambra, titoli enormi), **Bussola** (blu notte e oro), **Accademia** (bianco e blu,
  classico), **Diploma** (bianco e verde petrolio, riquadri come timbri), **Quaderno** (carta a quadretti e inchiostro blu),
  **Diretta** (studio scuro con il rosso "in onda"), **Cantiere** (cemento, nero e arancione), **Bacheca** (foglietti colorati
  appesi) e **Respiro** (sabbia e salvia, tanto spazio). Stanno bene con il kit **Formazione** (capitolo 2).

- i dieci per le scuole di arti marziali (dalla 2.58.0): **Tatami** (carta, nero e rosso lacca), **Inchiostro** (carta di
  riso e un timbro rosso), **Rete** (nero e giallo acido), **Ring** (crema, rosso guantone e oro), **Cintura** (bianco, blu e
  i colori delle cinture, per i bambini), **Montagna** (ocra e rosso scuro, con le montagne), **Cerchio** (crema e arancio,
  tutto tondo), **Scudo** (grafite e verde, per l'autodifesa), **Podio** (blu elettrico e giallo, per una squadra
  agonistica), **Mosaico** (chiaro, con un colore pastello per disciplina). Stanno bene con il tipo di sito **Dojo**
  (capitolo 2), ma vanno con ogni sito.

![I dieci temi per chi insegna, sulla home del kit Formazione](immagini/manuale-uso/14-temi-formazione.jpg)

![I dieci temi per le arti marziali, sulla home di un sito di prova](immagini/manuale-uso/14-temi-marziali.jpg)

**Esempio.** Marta tiene corsi di scrittura e vuole un sito che sembri un'aula, non un'azienda.

1. Apre **Editor > Temi** e scorre fino ad **Aula**.
2. Preme **Anteprima**: vede il suo sito con la lavagna verde e i titoli in evidenza gialli.
3. Prova anche **Quaderno** e **Respiro** con **Anteprima**, e torna ad Aula.
4. Preme **Usa questo tema** e conferma.
5. In **Editor > Stile del sito** cambia solo il giallo dell'evidenziatore con il colore del suo logo.

Per costruirne uno tuo c'è il **Manuale dei temi**.

**Checklist**

- [ ] Ho guardato in Anteprima i temi che mi interessano.
- [ ] Dopo aver attivato un tema ho ritoccato Stile del sito con i miei colori.

**Se qualcosa non va**

- *"Il tema contiene codice PHP".* È una protezione: un tema con PHP esegue codice sul tuo server. Se ti fidi di chi
  l'ha fatto: Impostazioni > Sicurezza, scheda Impostazioni, riquadro in fondo, scrivi la tua password e premi **Apri la
  finestra per un'ora**; poi ricarica lo zip.
- *Il sito dopo il tema è strano.* Se un tema si rompe, il sito torna da solo all'aspetto di base e la pagina Temi lo
  dice in rosso.

---

## 15. Header e footer

**A cosa serve.** L'**header** è la testata in cima a ogni pagina (logo, menu). Il **footer** è il piede in fondo
(contatti, link, copyright). Si costruiscono con lo stesso editor delle pagine, da **Editor > Header e footer**.

![Header e footer](immagini/manuale-uso/15-modelli.jpg)

- Puoi averne più di uno. Quello con la **stellina piena** (1) è il **predefinito**: esce su tutto il sito. Premi la
  stellina vuota di un altro per farlo diventare il predefinito.
- **Modifica** lo apre nell'editor delle pagine: cambi, premi Pubblica. **Anteprima sul sito** lo mostra sul sito vero.
- **Condizioni** decide dove esce un header diverso: tutti gli articoli, una categoria, una pagina sola. Vince la
  condizione più precisa.
- Nella scheda di ogni contenuto (riquadro **Header e footer**) puoi scegliere un header o un footer diverso solo per
  quella pagina, oppure **Nessuno**.

**Checklist**

- [ ] L'header mostra il logo e il menu.
- [ ] Il footer ha i contatti, la privacy e l'anno giusto.

### La frase in fondo al sito

Sotto il footer, in piccolo, ogni pagina ha una riga: **Un nuovo sito plumeCMS**, con il link al sito ufficiale. La
cambi o la spegni da **Impostazioni > Sito**, riquadro **La frase in fondo al sito**.
Con il marchio dell'agenzia attivo (capitolo 45) vale invece la frase scritta in **Impostazioni > Il tuo marchio**.

![La frase in fondo al sito](immagini/manuale-uso/15-frase.jpg)

1. **Mostra la frase sul sito**: togli la spunta per spegnerla.
2. **Testo**: quello che si legge (per esempio "Sito fatto con plumeCMS da Studio Prova").
3. **Indirizzo del link**: dove porta. Lascialo vuoto e la frase esce senza link.
4. Premi **Salva la frase** e apri il sito: in fondo a ogni pagina c'è quella nuova.

Il testo è solo testo: niente grassetti né codice, e le emoji si tolgono.

### Spostare il sito su un altro dominio

Quando il sito passa a un dominio nuovo (per esempio da `https://studioprova.esempio.it` a `https://www.studioprova.it`),
l'indirizzo che usa per i link, la sitemap, il canonical e le email si cambia da **Impostazioni > Sito**, riquadro
**Indirizzo del sito**.

1. Nel pannello dell'hosting collega il dominio nuovo alla **stessa cartella** del sito e attiva il certificato HTTPS (in
   cPanel: Domini, poi SSL/TLS Status). Apri `https://www.studioprova.it` nel browser: deve comparire il tuo sito.
2. Nel pannello del sito: **Impostazioni > Sito**, riquadro **Indirizzo del sito**. Scrivi solo il dominio, con `https://` davanti:
   `https://www.studioprova.it`.
3. Premi **Salva l'indirizzo** e conferma. Il pannello prova che il nuovo indirizzo apra proprio questo sito: se sì, in alto
   compare "Indirizzo del sito cambiato"; se no, ti dice perché e non cambia niente.
4. In Search Console aggiungi la proprietà del dominio nuovo e invia la sitemap (capitolo 23).

Solo se sei sicuro che il nuovo indirizzo funziona e la prova non passa (capita con alcuni hosting che non lasciano il sito
chiamare sé stesso), spunta **Salva lo stesso**.

---

## 16. Un riquadro in fondo a ogni articolo

**A cosa serve.** Chi arriva alla fine di un articolo è la persona più interessata che hai. Con **Aggiungi sempre alla
fine** prepari una volta sola un riquadro ombreggiato che esce sotto **ogni** articolo, anche quelli che hai già
pubblicato: un invito a passare in negozio, l'iscrizione alla newsletter, un contatto, un libro da consigliare. Lo
componi con l'editor visuale, come una pagina (capitolo 8). Non esce nelle pagine né nella home, solo negli articoli.

Lo prepara e lo cambia solo l'**amministratore**: il redattore non ha la linguetta.

**Esempio.** Lo Studio Prova vuole che chi legge un articolo trovi in fondo un invito a passare in negozio, con un
pulsante per prenotare una visita.

### Creare il riquadro

![La linguetta Aggiungi sempre alla fine](immagini/manuale-uso/15f-linguetta.jpg)

1. Nel menu a sinistra apri **Articoli**. In alto, dopo Tutti, Pubblicati, Programmati, Bozze e Cestino, premi la
   linguetta **Aggiungi sempre alla fine**.

![La pagina del riquadro, la prima volta](immagini/manuale-uso/15f-crea.jpg)

La pagina dice **Non ancora creato**.

2. Premi **Crea il riquadro**. Si apre l'editor visuale con il riquadro già pronto: un titolo, "Prima di andare", e un
   testo da riscrivere. Sopra vedi le righe grigie che fanno la parte dell'articolo; il riquadro sta sotto, con i colori
   del tuo sito.

### Scriverci dentro

3. Fai doppio clic sul titolo nella tela. A sinistra, nella casella **Titolo**, scrivi *Ti è stato utile? Vieni a
   trovarci*.
4. Fai doppio clic sul testo e scrivi il tuo: *Siamo in negozio dal martedì al sabato, dalle 9 alle 19. Se vuoi un
   consiglio con calma, prenota una visita: ti dedichiamo mezz'ora solo per te.*

![Il pulsante e Pubblica, nell'editor](immagini/manuale-uso/15f-editor.jpg)

5. Con il testo ancora selezionato, apri la linguetta **Widget** e scegli **Pulsanti**: il pulsante entra subito sotto
   il testo. Nel pannello **Modifica** scrivi il **Testo** (*Prenota una visita*) e il **Link** (*/contatti/*).
6. Premi **Pubblica**. Finché non lo fai il riquadro resta una bozza e sul sito non esce.

Dentro il riquadro puoi mettere qualunque widget dell'editor: una foto, l'iscrizione alla newsletter (capitolo 20), più
colonne. Tieni però il riquadro corto: tre o quattro righe e un pulsante funzionano meglio di una pagina intera.

### Acceso e spento

![Il riquadro acceso](immagini/manuale-uso/15f-acceso.jpg)

7. Premi la freccia in alto a sinistra dell'editor: torni alla pagina del riquadro, che ora dice **Acceso**. Più sotto
   c'è l'**anteprima**: l'ultimo articolo pubblicato con il riquadro in fondo.
8. **Spegni** toglie il riquadro da tutti gli articoli senza perdere niente; **Accendi** lo rimette. Da qui hai anche
   **Modifica nell'editor**, **Vedi sotto l'ultimo articolo** (il sito vero, in una scheda nuova) e **Versioni** (le
   versioni di prima, da confrontare e ripristinare, capitolo 12).

![Il riquadro sul sito, sotto l'articolo](immagini/manuale-uso/15f-sul-sito.jpg)

Sul sito il riquadro esce dopo il testo di ogni articolo, nella stessa colonna, con l'ombra, il bordo e gli angoli
tondi. I colori vengono dallo Stile del sito e dal tema (capitoli 13 e 14): se li cambi, il riquadro li segue.

**Quando lo cambi.** Apri **Modifica nell'editor**, cambia e premi **Pubblica**. Le modifiche salvate con **Salva
bozza** si vedono solo nelle anteprime (quella della pagina del riquadro e Vedi sotto l'ultimo articolo), non sul sito.

**Checklist**

- [ ] Il riquadro ha un titolo, due o tre righe e al massimo un pulsante.
- [ ] Il pulsante porta a una pagina che esiste (prova a premerlo dal sito).
- [ ] Ho premuto **Pubblica** nell'editor e la pagina del riquadro dice **Acceso**.
- [ ] Ho aperto un articolo dal telefono e il riquadro si legge bene.

**Se qualcosa non va**

- *Il riquadro non esce sul sito.* Guarda la pagina del riquadro: se dice **Spento**, non l'hai mai pubblicato
  (Modifica nell'editor, poi Pubblica) o l'hai spento (premi Accendi). Esce solo sotto gli articoli, non nelle pagine.
- *Accendi dice che il riquadro non è ancora stato pubblicato.* La prima volta si accende con **Pubblica** nell'editor.
- *Non vedo la linguetta.* È solo dell'amministratore: entra con un utente amministratore.

---

## 17. Il menu

**A cosa serve.** Il **menu** è l'elenco di voci della testata (Home, Servizi, Chi siamo...). Si cambia da **Editor >
Menu di navigazione**.

**Esempio.** Mettere "Lavora con noi" (capitolo 9) nel menu principale.

![Aggiungere una pagina al menu](immagini/manuale-uso/16-aggiungi.jpg)

1. In **Aggiungi voci al menu**, gruppo **Pagine**, spunta **Lavora con noi**.
2. Premi **Aggiungi al menu**: la voce entra in fondo alla struttura.

![La struttura del menu](immagini/manuale-uso/16-struttura.jpg)

Trascina le voci per cambiarne l'ordine; trascinane una un po' a destra, sotto un'altra, e diventa una **sottovoce**.
La freccetta **▾** di ogni voce apre testo, indirizzo e "Apri in una nuova scheda".

3. Premi **Salva il menu**.

![Il menu sul sito, con la voce nuova](immagini/manuale-uso/16-sul-sito.jpg)

Con **Link personalizzato** aggiungi una voce verso qualunque indirizzo, anche fuori dal sito (la pagina Facebook, una
prenotazione). Accanto alla casella Indirizzo c'è **Scegli dal sito**: se scegli una pagina, un articolo o una categoria, il
testo della voce si riempie con il titolo e la voce diventa di quel tipo (Pagina, Articolo, Categoria): se un giorno cambi
l'indirizzo della pagina, il menu la segue da solo. Lo stesso pulsante c'è nell'Indirizzo di ogni voce del menu, quando la
apri con la freccia.

![Il menu con Scegli dal sito](immagini/manuale-uso/17-menu-scegli.jpg) In alto, **Menu da modificare** passa agli altri menu (per esempio quello del footer); **Crea un nuovo
menu** ne fa uno nuovo.

**Checklist**

- [ ] Ogni pagina importante è nel menu.
- [ ] Le voci sono poche (sei o sette al massimo) e nell'ordine in cui le cerca chi visita.
- [ ] Ho premuto **Salva il menu** e ho guardato il sito anche al telefono.

---

## 18. I form

**A cosa serve.** Un **form** raccoglie dati da chi visita: richieste di preventivo, candidature, iscrizioni alla
newsletter. Le compilazioni arrivano nel pannello e, se vuoi, anche via email.

Un form si costruisce in **cinque passi**: **Impostazione**, **Aspetto e campi**, **Messaggi**, **Conferma**,
**Condividi**. Ogni passo si salva con **Avanti**, che porta al passo dopo; **Salva** salva e resta lì. I passi fatti
hanno la spunta, nella fila in cima, e si riaprono con un clic.

I tipi di form sono cinque:

- **Iscrizione**: chi lo compila entra in una lista della newsletter;
- **Pop-up**: come Iscrizione, ma compare in una finestra sopra le pagine del sito;
- **Aggiornamento del profilo**: chi è iscritto cambia i suoi dati, le liste e i consensi (si apre dal link delle email);
- **Disiscrizione**: chi scrive la sua email riceve il link per uscire dalla newsletter;
- **Altri form**: contatti, candidature, richieste. Sono i form di prima.

**Esempio.** Un form "Candidature" da mettere nella pagina "Lavora con noi".

Apri **Newsletter e form > Form** dal menu e premi **+ Nuovo form**.

![Che form vuoi creare?](immagini/manuale-uso/17-tipi.jpg)

1. Per un form della newsletter scegli **Iscrizione** (lo vediamo più sotto, in "Un form di iscrizione alla newsletter").
2. Per le candidature scegli **Altri form**.

![Passo 1, Impostazione](immagini/manuale-uso/17-form.jpg)

1. In cima ci sono i cinque passi. Adesso sei al primo.
2. **Nome (nel pannello)**: "Candidature". Serve a te per riconoscerlo.
3. Premi **Crea il form**. Il form nasce con i campi Nome, Email e Messaggio, e si apre il passo 2.

![Passo 2, Aspetto e campi](immagini/manuale-uso/17-campi.jpg)

1. **Titolo mostrato sopra il form**, **Testo di introduzione** e **Testo del pulsante** sono quello che legge chi
   visita.
2. Per ogni campo scegli l'etichetta, il tipo (testo breve, email, telefono, testo lungo, scelta singola, scelta
   multipla, casella da spuntare, data, numero, ora, file da allegare) e se è **obbligatorio**. La maniglia **⋮⋮**
   cambia l'ordine.
3. **Attributo**: il dato del contatto che il campo riempie (Nome, Email, Città...). Serve ai form della newsletter: quello
   che la persona scrive finisce nella sua scheda in **Contatti**. In un form per le candidature puoi lasciarlo vuoto.
4. **+ Aggiungi un campo** ne mette un altro.

Premi **Avanti: messaggi**.

### Il passo 3: dopo l'invio e l'avviso

![Passo 3, Messaggi](immagini/manuale-uso/17-messaggi.jpg)

1. **Cosa vede chi ha compilato il form**: la pagina di ringraziamento (con il suo titolo e il suo testo), un messaggio
   al posto del form (sulla stessa pagina), oppure un altro indirizzo (una pagina del sito o un sito intero, che scrivi
   tu).
2. **Messaggio di riuscita**: il testo che prende il posto del form, se scegli "Un messaggio al posto del form".
3. Titolo e testo della pagina di ringraziamento, e il **Link del pulsante "Continua"**: con **Scegli dal sito** scegli la
   pagina in cui va chi ha compilato il form (per esempio i Servizi).

Più sotto, **Messaggi d'errore**: puoi riscrivere quello di un campo obbligatorio rimasto vuoto (`{campo}` diventa il nome
del campo), quello di un'email scritta male e quello di quando qualcosa non va. Vuoti, restano i messaggi di sempre.

### A chi arriva l'avviso

![Passo 3: a chi arriva l'avviso](immagini/manuale-uso/17-avviso.jpg)

1. **Avvisami via email a ogni compilazione**: con la spunta, a ogni form compilato parte un'email con tutto quello che
   la persona ha scritto.
2. **Manda l'avviso a**: gli indirizzi che la ricevono, separati da una virgola o uno per riga, al massimo cinque. Le
   candidature possono andare a chi si occupa del personale, i preventivi all'ufficio commerciale. Se lo lasci vuoto,
   l'avviso va all'indirizzo degli avvisi del sito (**Impostazioni > Posta in uscita**, capitolo 25): sotto la casella
   c'è scritto quale.

Ogni indirizzo riceve la sua email. Se ne scrivi uno sbagliato, il form non si salva e il pannello ti dice quale.
Nell'avviso **Rispondi** scrive a chi ha compilato. Per questo, dalla 2.31.0, l'avviso non ha il pulsante **Apri nel pannello**
né l'indirizzo del pannello: se rispondi, la persona non li riceve citati sotto la tua risposta. Lo rimetti in **Impostazioni >
Configurazione email**, riquadro **Gli avvisi che ricevi** (capitolo 25). Nel
widget Modulo dell'editor l'indirizzo non si sceglie: si sceglie qui, una volta, e vale in ogni pagina in cui metti
quel form.

Premi **Avanti: conferma**. Per un form di candidature il passo 4 si lascia com'è (nessuna lista): premi **Avanti:
condividi**.

### Il passo 5: condividere il form

![Passo 5, Condividi](immagini/manuale-uso/17-condividi.jpg)

1. **Link alla pagina del form**: una pagina con solo il form, da mandare a chi vuoi o da mettere nei social. Fai clic
   nel campo per copiarlo.
2. **Codice iframe**: per mettere il form in un altro sito (un blog, un sito fatto con un altro programma). Si incolla
   dove vuoi il form, e si vede la pagina del form dentro una cornice. È il modo più semplice.
3. **Codice HTML**: il form vero e proprio, con il suo stile e il controllo «Sono una persona».
4. **Codice HTML semplice**: per i siti che non accettano JavaScript. Dopo l'invio, al posto della casella «Sono una
   persona», una domanda di controllo («Quanto fa tre più due?»).
5. **Codice QR**: inquadrato con il telefono apre la pagina del form. **Scarica il codice QR** lo salva come immagine, per
   volantini e locandine.

Premi **Fine: torna all'elenco**. Nell'elenco dei form le linguette in cima mostrano un tipo alla volta.

### Mettere il form nella pagina

Apri "Lavora con noi" nell'editor, fai clic sul pulsante "Scrivici" e aggiungi il widget **Modulo** (gruppo "Dal sito").

![Il widget Modulo, con il form scelto](immagini/manuale-uso/17-widget.jpg)

6. Nella tendina **Quale modulo** scegli **Candidature**. Premi **Pubblica**.

![Il form sul sito](immagini/manuale-uso/17-sul-sito.jpg)

Sotto il form ci sono sempre la spunta per la privacy e il controllo **Sono una persona**, che ferma i programmi automatici.
Senza JavaScript (la pagina del form, il codice HTML semplice) al posto della casella c'è una domanda di controllo.

### I campi Ora e File

Dalla 2.1.0 un form ha due tipi di campo in più. In **Newsletter e form > Form** apri il form, vai al passo **2. Aspetto e
campi**, premi **+ Aggiungi un campo** e, nella tendina del tipo, scegli:

- **Ora**: chi compila sceglie un orario (per esempio "Ora preferita per essere richiamato").
- **File da allegare**: chi compila allega un documento (un curriculum, un preventivo, una foto).

**Esempio.** Nel form "Candidature" di Studio Prova, un campo per il curriculum: solo PDF e Word, fino a 5 MB.

![Un campo File da allegare nel form](immagini/manuale-uso/17-campo-file.jpg)

1. Scrivi l'etichetta, "Curriculum", e nella tendina del tipo scegli **File da allegare**.
2. Sotto il campo, in **File che accetta**, spunta i tipi: qui **PDF** e **Word (docx)**. Ci sono anche JPG, PNG, WebP,
   Excel (xlsx), OpenDocument (odt) e Testo (txt).
3. **Peso massimo**: 5 MB. La riga sotto dice quanto accetta al massimo il server.
4. Premi **Avanti** (o **Salva**, in fondo alla pagina).

Il sito controlla il file vero, non solo il nome: un file pericoloso rinominato in `.pdf` non passa. Sul sito, sotto il
campo, chi compila legge quali file può mandare e quanto possono pesare.

Dove finiscono i file: in una cartella riservata, che dal sito non si apre. Li scarichi in **Newsletter e form > Invii
dei form**: sotto i dati dell'invio c'è il link **Scarica curriculum.pdf** (con il nome del file). Se sono piccoli (fino a
4 MB in tutto) arrivano anche allegati all'email di avviso. Se elimini l'invio, o usi **Elimina definitivamente** per un contatto,
il file si cancella.

### Dare un file a chi compila il form

Un form può regalare un file: una guida, un listino, un catalogo. La persona lo riceve solo dopo aver confermato la sua
email, così sai che l'indirizzo è vero.

**Esempio.** Studio Prova regala la "Guida alla cura delle piante" a chi si iscrive alla newsletter.

Prima carica il file in **Download** con la spunta **Riservato** (capitolo 22). Poi crea il form (qui un form di
**Iscrizione**, "Guida in regalo") e vai al passo **4. Conferma**:

![Passo 4: la conferma, la lista e il file](immagini/manuale-uso/31n-form-file.jpg)

1. **Doppia conferma (consigliata)**: lasciala scelta.
2. **Lista principale**: scegli una lista. Senza lista il file non si può dare, e il pannello lo dice.
3. **Dopo la conferma, dai questo file** (riquadro **Un file in regalo**): scegli il file. Nella tendina compaiono solo i
   file riservati.

Premi **Salva** e metti il form in una pagina con il widget **Modulo**, come sopra.

Chi compila riceve l'email di conferma. Quando preme il pulsante, il sito apre la pagina **Ecco il tuo file** con il
pulsante **Scarica**, e gli manda anche un'email con il link personale al file (vale 30 giorni).

Chi è già nella lista riceve il file subito per email, senza conferma. Con **Nessuna conferma** il pulsante **Scarica**
esce già dopo l'invio. L'email di conferma dice per cosa si conferma (il titolo del form),
e la persona entra solo nella lista di quel form, non in tutte le liste della newsletter.

### Cambiare l'email di conferma

L'email che arriva a chi compila il form (con il pulsante **Confermo l'iscrizione**) la puoi riscrivere in ogni sua parte:
oggetto, riga in cima, titolo, testo, pulsante e il suo colore, frase sotto il pulsante, firma e nota in fondo. Se non
tocchi niente, l'email resta quella di sempre.

**Esempio.** Il form "Guida in regalo" di Studio Prova: oggetto "Ultimo passo per la tua guida, {nome}", pulsante "Sì,
mandami la guida", colore verde.

Apri il form in **Newsletter e form > Form**, vai al passo **4. Conferma** e scendi al riquadro **Email di conferma**.

![Il riquadro Email di conferma, con l'anteprima](immagini/manuale-uso/17-email-conferma.jpg)

1. Premi **Cambia i testi dell'email**: si aprono i campi. Sotto ogni campo c'è scritto cosa si usa quando lo lasci
   vuoto (il testo comune della newsletter, se c'è, oppure quello di partenza).
2. Scrivi solo le parti che vuoi cambiare. Qui: **Oggetto** "Ultimo passo per la tua guida, {nome}", **Testo del
   pulsante** "Sì, mandami la guida", **Colore del pulsante**: premi il quadratino colorato e scegli il verde (oppure
   scrivi un colore come `#0a7d32`). Il testo del pulsante diventa bianco o nero da solo, per leggersi bene.
3. Per partire dal testo di oggi, premi **Riempi i campi vuoti con i testi in uso** e poi cambia quello che vuoi.
4. Premi **Aggiorna l'anteprima**: sotto vedi l'oggetto e l'email come arriverà, con "Maria" al posto del nome. Anche
   quello che non hai ancora salvato.
5. Premi **Manda una prova a me**: l'email arriva alla tua casella (l'email del tuo utente), con "[PROVA]" davanti
   all'oggetto. Il suo pulsante non conferma niente.
6. Premi **Salva**, in fondo alla pagina.

I segnaposti (li spiega anche il riquadro, in **Come si scrivono il nome e le altre parti che cambiano**):

- `{nome}`: il nome di chi si iscrive. Se non l'ha scritto sparisce con lo spazio davanti: "Ciao {nome}," diventa "Ciao,".
- `{lista}`: per cosa si iscrive, cioè il titolo del form.
- `{giorni}`: quanti giorni vale il link (7).
- `{sito}`: il nome del sito.

Nel **Testo** una riga vuota separa i paragrafi. Puoi usare il grassetto (`<b>...</b>`), il corsivo (`<i>...</i>`) e i
link (`<a href="https://...">...</a>`); il resto si toglie da solo quando salvi. Le emoji vanno bene, anche nell'oggetto.

Il link del pulsante non si scrive e non si cambia: è sempre quello vero, che conferma l'iscrizione. La riga in cima e la
firma che scrivi qui valgono solo per l'email di conferma: gli avvisi dei form, le email dei file e le campagne restano
come sono.

Questi testi li cambia solo l'amministratore: il redattore non vede il riquadro.

### Un form di iscrizione alla newsletter

**Esempio.** Studio Prova vuole un form "Iscrizione alle novità": l'email, il nome, la scelta fra due liste ("Offerte
del mese" e "Consigli per le piante") e la dichiarazione per la privacy.

1. **+ Nuovo form**, scegli **Iscrizione**. Nel passo 1 scrivi il nome e lascia spuntato **Attiva i campi GDPR**. Premi
   **Crea il form**: il form nasce con Email e Nome, già legati agli attributi del contatto.

![Passo 2 di un form di iscrizione](immagini/manuale-uso/17n-campi.jpg)

1. Ogni campo ha il suo **Attributo**: qui l'Email va in EMAIL. La tendina mostra solo gli attributi che vanno con il tipo
   del campo: una **casella da spuntare** si lega solo a un attributo Sì/No (per esempio "Cliente"), e senza attributo il
   form non si salva (il pannello dice perché). Gli attributi si creano in **Attributi dei contatti** (capitolo 20).
2. **+ Aggiungi un campo** e, nel tipo, **Iscrizione a più liste**: spunta le liste fra cui chi compila può scegliere,
   qui "Offerte del mese" e "Consigli per le piante". Chi compila entra sempre nella lista principale (passo 4) e, in più,
   in quelle che spunta.
3. Un altro campo di tipo **Consenso al tracciamento**: una casella, vuota di partenza. Chi non la spunta riceve le email
   senza che si contino aperture e clic. Il tipo **Gruppi di consenso** c'è anche lui: compare nel form quando i gruppi
   sono accesi (sotto, "Pagine e consenso").
4. **Dichiarazione GDPR**: il testo che sta sopra la casella del consenso. La casella parte sempre vuota: la spunta chi
   compila. Data, ora, indirizzo IP e il testo esatto della dichiarazione finiscono nella scheda del contatto (registro
   del consenso).

Premi **Avanti** fino al passo 4.

![Passo 4, Conferma](immagini/manuale-uso/17n-conferma.jpg)

1. **Come entra nella lista**:
   - **Doppia conferma** (consigliata): riceve un'email con il pulsante per confermare; entra nella lista solo dopo il clic;
   - **Conferma semplice**: entra subito e riceve un'email che gli dice che è iscritto (oggetto e testo li scrivi nel
     riquadro **Conferma semplice**, a destra);
   - **Nessuna conferma**: entra subito, senza email.
2. **Lista principale**: dove entra chi compila. Sotto puoi spuntare altre liste in cui entra sempre.
3. **Aggiorna i contatti esistenti**: se chi compila è già nei contatti, quello che scrive prende il posto dei suoi dati
   (per esempio la città). Spenta, i dati che c'erano restano.

Nello stesso passo, il riquadro **Email di doppio opt-in** sceglie l'email di conferma: quella del form (riquadro
**Email di conferma**, sotto) oppure un modello fatto con l'editor a blocchi in **Modelli** (capitolo 20), con l'etichetta di
doppio opt-in. **Dopo il clic di conferma, vai a** porta chi conferma a una pagina tua (per esempio una pagina di
benvenuto); vuota, si apre la pagina "Email confermata" del sito.

Al passo 5 il **Link alla pagina del form** apre il form da solo:

![La pagina del form](immagini/manuale-uso/17n-ospitata.jpg)

Un form di tipo **Pop-up** ha, nel passo 5, il riquadro **Il pop-up**: su quali pagine, quando compare, ogni quanti giorni
la stessa persona lo rivede, e **Mostra il pop-up sul sito**. Lo ritrovi anche in **Popup** (capitolo 19).

Un form di **Disiscrizione** chiede solo l'email: a chi è iscritto arriva un'email con il pulsante per uscire, e il sito
dice sempre la stessa frase, così nessuno scopre chi è iscritto. Un form di **Aggiornamento del profilo** si apre solo dal
link personale delle email («Aggiorna le tue preferenze»), già compilato; nel passo 5 la spunta **Usa questo form come
centro preferenze** fa aprire lui al posto della pagina delle preferenze di sempre. L'email lì non si cambia.

### Pagine e consenso

In **Newsletter e form > Pagine e consenso** ci sono due schede.

![Pagine e consenso: i gruppi di consenso](immagini/manuale-uso/17n-consenso.jpg)

1. **Usa i gruppi di consenso**: spenti di partenza. Un gruppo è un tipo di email che il contatto può scegliere di
   ricevere o no, per esempio "Offerte". Accesi, ogni campagna sceglie il suo gruppo (in **Destinatari**) e arriva solo a
   chi ci sta dentro; senza gruppo la campagna non parte.
2. **Nome** e descrizione del gruppo: li legge il contatto nel centro preferenze.
3. **Chi è dentro all'inizio**: **Automatico** (tutti, finché non escono) o **Manuale** (solo chi lo sceglie).
4. Premi **Crea il gruppo**.

Nel centro preferenze il contatto spunta i suoi gruppi, oppure preme **Esci da tutti i gruppi**: resta iscritto, ma non
riceve le email dei gruppi. Lì trova anche la casella del tracciamento.

La scheda **Pagine di disiscrizione** crea altre pagine «Esci dalla newsletter», con testi e domande diversi dalla pagina
di sempre (che si cambia in **Newsletter e form > Impostazioni**). La scegli nella campagna, in **Impostazioni
aggiuntive > Pagina di disiscrizione**. In ogni pagina c'è anche **Esci solo da «lista»**: chi arriva da una campagna
smette di ricevere una lista sola e resta iscritto al resto.

### Leggere le compilazioni

Le trovi in **Newsletter e form > Invii dei form**, con una linguetta per ogni form e **Scarica CSV** per aprirle con
Excel o Numbers.

![Gli invii dei form](immagini/manuale-uso/17-invii.jpg)

**Checklist**

- [ ] Il form chiede solo quello che serve davvero.
- [ ] Il campo Email è di tipo **Email** (serve per risponderti e per la newsletter).
- [ ] Ho compilato il form dal sito, una volta, e la compilazione è arrivata.
- [ ] Le email partono (capitolo 25), se voglio l'avviso a ogni compilazione.
- [ ] In **Manda l'avviso a** c'è chi deve leggere le compilazioni, oppure so che vanno all'indirizzo del sito.
- [ ] Se il form dà un file: il file è **Riservato** in Download, il form ha una lista, e ho provato io a compilarlo e a
  confermare (il file è arrivato per email).
- [ ] Se il form ha un campo **File da allegare**: ho mandato io un file di prova e l'ho scaricato da Invii dei form.
- [ ] Se ho cambiato l'email di conferma: ho guardato l'anteprima, mi sono mandato la prova e l'ho letta anche dal
  telefono; poi ho compilato il form io e ho premuto il pulsante dell'email vera (l'iscrizione risulta attiva).
- [ ] In un form della newsletter ogni campo ha il suo attributo, e la lista principale è quella giusta (passo 4).
- [ ] Se il form chiede il consenso: i campi GDPR sono accesi e la dichiarazione dice in parole semplici cosa faccio dei dati.
- [ ] Se ho incollato il form in un altro sito: l'ho compilato da lì, e la compilazione è arrivata.
- [ ] Se uso i gruppi di consenso: ogni campagna ha il suo gruppo, e ho guardato il centro preferenze da un'email di prova.

---

## 19. I popup

**A cosa serve.** Una finestra che compare sopra la pagina: un'offerta, un avviso, un invito a iscriversi. Si apre da
**Popup**, **+ Nuovo popup**. Un popup si costruisce in due modi, che scegli in cima alla scheda, in **Cosa mostra**:

- **Campi semplici**: riempi titolo, testo, immagine e pulsante, e il popup prende la grafica del sito. È il modo più veloce.
- **Costruito con l'editor visuale**: lo componi come una pagina, con sezioni, colonne e tutti i widget (foto, pulsanti, un form,
  un video, un conto alla rovescia...). È il modo per un popup con la grafica che vuoi tu.

### Il popup con i campi semplici

![Il popup nuovo](immagini/manuale-uso/18-popup.jpg)

1. **Cosa mostra**: lascia scelta la carta **Campi semplici** e scrivi occhiello, **titolo**, testo, un'immagine, un pulsante
   con il suo link; oppure un form dentro il popup (tendina **Modulo dentro il popup**). Per l'immagine premi **Scegli dai
   Media** accanto alla casella **Immagine** e scegli la foto (capitolo 7).
   Il link del pulsante si sceglie con **Scegli dal sito**. Con il link **#chiudi** il pulsante chiude il popup, come la X.
2. **Su quali pagine**: tutte, solo la home, solo gli articoli, solo le pagine, oppure gli indirizzi che scrivi tu. Nella
   casella degli indirizzi **Scegli dal sito** aggiunge una pagina per riga: premilo una volta per ogni pagina.

   ![Il popup con Scegli dal sito](immagini/manuale-uso/19-popup-scegli.jpg)
3. **Quando compare**: dopo qualche secondo, quando chi legge arriva a una certa percentuale della pagina, o quando il
   mouse esce dalla pagina (solo computer). Sotto scegli **ogni quanti giorni** la stessa persona lo rivede.
4. **Acceso**: spunta, e premi **Salva**.

![Il popup sul sito](immagini/manuale-uso/18-sul-sito.jpg)

### Il popup costruito con l'editor visuale

**Esempio.** La bottega vuole un popup di benvenuto con una foto, due righe e il pulsante "No grazie" che lo chiude.

![La scheda del popup con l'editor visuale](immagini/manuale-uso/18-popup-editor.jpg)

1. In **Popup**, **+ Nuovo popup**, scrivi il **Nome** (lo vedi solo tu nel pannello) e in **Cosa mostra** scegli la carta
   **Costruito con l'editor visuale**. I campi semplici spariscono e compare il pulsante **Apri nell'editor**.
2. Premi **Apri nell'editor**. La scheda si salva e si apre l'editor visuale con un disegno di partenza: un titolo, un testo e
   un pulsante "Ho capito" che chiude il popup. Se avevi già scritto titolo e testo nei campi semplici, il disegno parte da
   quelli.
3. Nella **Larghezza** scegli quanto è larga la finestra: media (come i popup di sempre), stretta, larga o tutta la larghezza
   dello schermo.
4. Nella **Posizione** scegli dove compare: al centro sopra la pagina velata (come sempre), in basso a destra, oppure come
   una barra in fondo o in cima allo schermo. In basso a destra e nelle barre la pagina resta usabile sotto il popup.

![L'editor del popup](immagini/manuale-uso/18-popup-tela.jpg)

5. Nell'editor la finestra del popup è larga come hai scelto, sopra la pagina velata. Cambia il titolo e il testo, trascina
   un widget **Immagine** e scegli la foto, aggiungi un **Form** se vuoi raccogliere contatti. La **X** in alto a destra c'è
   sempre: non fa parte del disegno e non si può togliere, così chi visita può sempre chiudere il popup. Il pulsante **Torna al
   popup** ti riporta alla scheda.
6. Per un pulsante che chiude il popup, nel widget **Pulsanti** scrivi come link **#chiudi** (con il cancelletto). Chi lo
   preme chiude il popup, che non ricompare per i giorni che hai scelto, proprio come con la X.
7. Premi **Pubblica**. Finché il disegno non è pubblicato, il popup **non esce sul sito** anche se è acceso: la scheda lo
   dice con un avviso giallo, e nell'elenco dei popup leggi "non esce: disegno da pubblicare".
8. Torna alla scheda (**Torna al popup**): in **Il disegno** leggi **Pubblicato**. Se cambi qualcosa nell'editor e salvi solo
   la bozza, leggi "Ci sono modifiche non pubblicate": sul sito resta la versione pubblicata. Sotto, l'**Anteprima** mostra il
   popup aperto sulla home, anche con le modifiche non ancora pubblicate.
9. Scegli **Su quali pagine**, **Quando compare** e ogni quanti giorni, spunta **Acceso** e premi **Salva**.

Il riquadro **Aspetto della finestra** vale anche per i popup con i campi semplici. Se il tuo disegno ha già un suo fondo
colorato, togli la spunta **Finestra con il fondo, il bordo e il margine**: così decide tutto il disegno. Le versioni del
disegno (per tornare a una versione di prima) sono in **Versioni del disegno**. Eliminando il popup si elimina anche il suo
disegno.

**Checklist**

- [ ] Il popup non compare prima di 5-10 secondi (chi arriva deve prima vedere la pagina).
- [ ] La stessa persona non lo rivede ogni volta (almeno 7 giorni).
- [ ] Con l'editor visuale: ho premuto **Pubblica**, e nella scheda leggo **Pubblicato**, senza l'avviso giallo.
- [ ] C'è un modo chiaro per dire di no: la X c'è sempre, e se serve un pulsante con il link **#chiudi**.
- [ ] L'ho guardato dal telefono: la finestra sta nello schermo e si chiude.
- [ ] Se dentro c'è un form, l'ho provato: arriva l'email, e con un errore il popup si riapre con il messaggio.
- [ ] L'ho spento quando l'offerta è finita.

---

## 20. La newsletter

**A cosa serve.** Scrivere alle persone che si sono iscritte, dal tuo sito, senza servizi esterni da pagare. Le email
partono dal tuo server, a giri, grazie al cron (capitolo 26).

### Quanto puoi fare gratis, e il pulsante "Sblocca"

Dalla 2.69.0 la newsletter ha un **piano gratuito**, per sempre:
- **fino a 1.000 contatti**. Contano gli iscritti e i contatti del CRM; chi è in attesa di conferma, chi si è disiscritto e chi è
  in lista nera no;
- campagne quante vuoi, con l'editor e i modelli;
- **un'automazione attiva** alla volta.

Il resto si sblocca a blocchi, in **Impostazioni > Licenze**:
- **Pubblico più grande** dà contatti oltre i 1.000, il test A/B, l'orario migliore e le statistiche per passo delle automazioni;
- **Automazioni** dà tutte le automazioni attive che vuoi insieme.

Dove serve un blocco trovi un riquadro con il lucchetto, che dice cosa sblocca, e il pulsante **Sblocca**, che porta a Licenze.

![Il riquadro "Sblocca" nella pagina Contatti](immagini/manuale-uso/20-sblocca.jpg)

**Esempio: il sito arriva a 1.000 iscritti.**
1. Da 900 contatti la **dashboard** e la pagina **Contatti** ti avvisano: "Hai 950 contatti su 1.000 del piano gratuito".
2. A 1.000, in **Contatti** compare il riquadro qui sopra. **Crea un contatto** e **Importa contatti** non aggiungono più persone
   nuove. L'importazione aggiorna ancora quelle che hai, e nel resoconto le nuove sono contate fra gli scarti, "oltre il limite".
3. Chi si iscrive dal sito **non vede nessun errore**: riceve la conferma come sempre, e la sua iscrizione aspetta. La dashboard
   dice quante iscrizioni aspettano il posto.
4. Quando sblocchi **Pubblico più grande** (o togli contatti che non servono più), chi aspettava entra da solo, nell'ordine in cui
   si era iscritto, con le sue liste e le sue automazioni. Chi intanto si è disiscritto non entra.

**Esempio: una seconda automazione.** Hai già un'automazione attiva e ne attivi un'altra: la seconda si salva **in pausa** e si
apre una finestra che spiega perché. **Non adesso** la chiude, **Sblocca** porta a Licenze. Quella già attiva continua.

![La finestra "Sblocca" quando attivi una seconda automazione](immagini/manuale-uso/20-sblocca-finestra.jpg)

**Se la licenza scade** (passati anche i giorni di tolleranza) torna il piano gratuito, ma **niente si cancella e niente di già
attivo si ferma**:
- i contatti oltre i 1.000 restano e ricevono le campagne;
- le automazioni attive continuano.

Non puoi solo aggiungerne di nuovi finché non rinnovi.

### I contatti

Dalla 2.8.0 i contatti hanno pagine loro. **Newsletter e form > Contatti** ha le
linguette **Contatti**, **Liste**, **Segmenti** (dalla 2.10.0) e **Tag** (dalla 2.23.0, più avanti "I tag dei contatti"). Un contatto è una persona con la sua email: può stare in più liste o in nessuna, e per
le email è **iscritto**, **in attesa di conferma** (non ha ancora premuto il pulsante dell'email di conferma) oppure **in
lista nera** (non riceve più niente). Le persone si iscrivono da sole con un form (capitolo 18) e confermano con un'email
(doppio consenso); oppure le aggiungi tu.

![La pagina Contatti](immagini/manuale-uso/19-contatti.jpg)

1. **Crea un contatto**, in alto: aggiunge una persona a mano (sotto, "Aggiungere un contatto").
2. **Carica una lista**: mostra solo i contatti di quella lista (o "In nessuna lista"). Accanto: **Cerca** (un pezzo
   dell'email, il nome, il cognome), **Stato dell'email** (Iscritti, In attesa di conferma, In lista nera con il motivo,
   Con 3 errori di fila) e quanti contatti per pagina (50, 100 o 500). Premi **Cerca**. Dalla 2.10.0 c'è anche **Carica
   un segmento**, e sotto il riquadro **Aggiungi filtro** (più avanti, "Aggiungi filtro e Salva come segmento").
3. **Azione**: spunta i contatti nella tabella (o la casella **Tutti i contatti** del filtro, anche quelli delle altre
   pagine), scegli l'azione e premi **Applica**: **Aggiungi a una lista**, **Togli dalle liste**, **Sposta in un'altra
   lista** (da quella caricata), **Metti in lista nera**, **Modifica un attributo** (solo quelli Data, Sì/No e
   Categoria), **Esporta** (apre la finestra Esporta, sotto) ed **Elimina definitivamente**. Prima di partire il
   pannello chiede conferma.
4. **La tabella**: le cinque colonne di sempre (Contatto, Iscritto, In lista nera con il motivo, Data di creazione, Ultima
   modifica). Con **Personalizza le colonne** aggiungi gli attributi che vuoi vedere (la città, la data di nascita...) e
   li metti in ordine trascinandoli o con le frecce. La scelta resta per te.

Un clic sull'email apre la **scheda del contatto**.

#### Aggiungere un contatto

Esempio: Anna Rossi, cliente del negozio, ti ha chiesto di ricevere le novità.

![Crea un contatto](immagini/manuale-uso/19-crea.jpg)

1. **Contatti > Crea un contatto**. C'è un campo per ogni attributo.
2. Scrivi l'**Email** (obbligatoria) e, se li sai, **Nome**, **Cognome** e gli altri campi.
3. Spunta le **liste** in cui deve stare. Se serve una lista nuova, scrivila in **Oppure crea una lista** e scegli la
   cartella.
4. Premi **Crea**: si apre la scheda del contatto nuovo.

Se un contatto con la stessa email c'è già, il pannello apre quello: niente doppioni. Il contatto nasce iscritto: aggiungi
solo chi ti ha dato il consenso. Un valore del tipo sbagliato (delle lettere in un numero) non si salva, senza errore.

#### La scheda del contatto

![La scheda del contatto](immagini/manuale-uso/19-contatto.jpg)

1. Quattro linguette:
   - **Panoramica**: le sue informazioni (si cambiano e si salvano), le **statistiche email degli ultimi 90 giorni**
     (inviate, consegnate, aperte, cliccate con i link, hard bounce, soft bounce, segnalate come spam, disiscrizioni), i
     form che ha compilato e l'attività recente;
   - **Cronologia**: tutto quello che è successo, dalla più recente: email ricevute, aperture, clic, form, liste, lista
     nera. Si filtra per tipo, per periodo e con una parola;
   - **Liste**: spunta le liste in cui deve stare e premi **Salva le liste**;
   - **Preferenze**: se riceve le email (Iscritto) o no (In lista nera), e il suo consenso.
2. **Salva le informazioni** salva i campi della Panoramica.

In alto a destra **Elimina definitivamente** cancella il contatto con tutti i suoi dati (attributi, cronologia,
statistiche, invii dei form). Non si torna indietro. plumeCMS tiene solo un'impronta dell'email, che non si può leggere:
così un'importazione non lo rimette dentro. Se si iscrive di nuovo da solo e conferma, torna.

#### Gli attributi

Un attributo è un campo del contatto: la città, la data di nascita, "cliente sì o no". Li crei in **Newsletter e form >
Attributi dei contatti** e li usi nella scheda, nelle colonne della tabella e nelle email.

![Crea un attributo](immagini/manuale-uso/19-attributo.jpg)

1. Premi **Crea un attributo** e scegli il **Tipo**: Testo, Numero, Data, Sì/No, Categoria (una scelta fra opzioni, per
   esempio Privato o Azienda) o Scelta multipla (più scelte).
2. Scrivi il **Nome**, in maiuscolo, per esempio DATA_NASCITA (gli spazi diventano trattini bassi).
3. Scrivi l'**Etichetta**, il nome in parole: Data di nascita. Per Categoria e Scelta multipla scrivi le **opzioni**, una
   per riga.
4. Premi **Crea l'attributo**.

Le regole: al massimo 200 attributi; **nome e tipo non si cambiano** (si crea un attributo nuovo);
se elimini un attributo i suoi valori spariscono da tutti i contatti. Gli attributi di sistema (EMAIL, NOME, COGNOME,
EXT_ID, OPT_IN, DOUBLE_OPT-IN, CREATION_DATE, LAST_CHANGED) li crea plumeCMS e non si eliminano.

Nelle linguette **Attributi calcolati** e **Valori globali** un attributo ha una formula:
`COUNT[READS,READS,>,NOW(-15)]` conta le email aperte da ogni contatto negli ultimi 15 giorni; un valore globale come
`COUNT[CONTACTS]` conta gli iscritti di tutto il sito, `SUM[PUNTI]` somma un attributo numerico di tutti. Il valore si
ricalcola da solo ogni volta. Il riquadro **Come si scrive la formula** dice tutte le parole che puoi usare.

**Nelle email.** Nell'oggetto e nel testo di una campagna scrivi `{{ contact.NOME }}` e al posto suo esce il valore di
ogni persona. Funzionano anche i filtri: `{{ contact.NOME | default:"amico" }}` scrive "amico" quando il nome
manca, `{{ contact.NOME | upper }}` lo scrive in maiuscolo. FIRSTNAME e LASTNAME, i nomi inglesi, valgono come NOME e
COGNOME. `{nome}` funziona ancora come prima.

#### Liste e cartelle

![Liste e cartelle](immagini/manuale-uso/19-liste.jpg)

1. **Contatti > Liste**. A sinistra **Crea una lista**: nome, cartella, descrizione (facoltativa). La lista nasce vuota:
   i contatti li aggiungi dalla linguetta Contatti (azione **Aggiungi a una lista**) o dalla scheda di ognuno.
2. **Crea una cartella**: ogni lista sta in una cartella. Le liste che c'erano prima della 2.8.0 sono nella cartella
   **Le tue liste**.

In ogni cartella, accanto a ogni lista, **Modifica** cambia nome, descrizione e cartella; **Elimina la lista** la toglie,
ma i contatti restano. **Elimina la cartella** toglie la cartella e le sue liste (i contatti restano), e non si torna
indietro. La lista che il sito usa per le iscrizioni si rinomina ma non si elimina, e la sua cartella nemmeno (prima
spostala). Al massimo 300 liste e 300 cartelle.

#### La lista nera

Chi è in lista nera non riceve più né campagne né flussi, ma resta fra i contatti con la sua storia. Il motivo si legge
nella colonna **In lista nera** e nella scheda:

- **si è disiscritto dal link dell'email** (o dal servizio di invio);
- **hard bounce**: il server di posta ha rifiutato l'indirizzo, che non esiste più;
- **cinque soft bounce di fila**: cinque email di fila non arrivate per un errore temporaneo (casella piena, server
  occupato). Dalla terza la tabella lo segnala ("3 errori temporanei di fila"), alla quinta va in lista nera;
- **ha segnalato un'email come spam**;
- **messo in lista nera a mano**.

Per metterci qualcuno: dalla tabella (azione **Metti in lista nera**), dalla scheda (**Preferenze > Metti in lista
nera**), oppure scrivendo gli indirizzi nel riquadro **Metti in lista nera degli indirizzi** in fondo alla pagina Contatti
(anche chi non è ancora un contatto).

![Preferenze di un contatto in lista nera](immagini/manuale-uso/19-preferenze.jpg)

1. Per toglierlo, solo uno alla volta: scheda del contatto, **Preferenze**. Leggi l'avviso: scrivere a chi si è
   disiscritto è vietato dalla legge.
2. Spunta **Il contatto mi ha dato di nuovo il consenso** e premi **Togli dalla lista nera e riscrivi**.

Se cambi l'email di un contatto in lista nera, torna iscritto. Se una persona si iscrive di nuovo dal sito e
conferma l'email, esce dalla lista nera da sola.

#### Importare i contatti

Dalla 2.9.0 l'importazione ha quattro passi: **Carica**, **Abbina i dati**, **Scegli la lista**, **Concludi**.
Va bene un file **CSV**, **TXT** o **XLSX** (Excel o LibreOffice; un .xls vecchio va salvato prima come .xlsx o .csv), in
UTF-8 o Windows-1252: gli accenti si leggono in tutti e due. La prima riga porta i nomi delle colonne.

Esempio: il negozio ha i clienti in un foglio di Excel, con email, nome, cognome, data di nascita e città.

![Passo 1, Carica](immagini/manuale-uso/19-importa-1.jpg)

1. **Contatti > Importa contatti**. Scegli **Carica un file** oppure **Copia e incolla** (selezioni le celle nel foglio di
   calcolo, copi e incolli nella casella; va bene anche un indirizzo per riga, senza i nomi delle colonne).
2. Scegli il file. Sotto c'è scritto il peso massimo che accetta il tuo server: un file più grande va diviso.
3. Premi **Avanti: abbina i dati**.

![Passo 2, Abbina i dati](immagini/manuale-uso/19-importa-2.jpg)

1. Ogni riga della tabella è una colonna del file, con le prime righe accanto. Le colonne che si chiamano come un
   attributo (EMAIL, NOME, COGNOME, oppure FIRSTNAME e LASTNAME) sono già abbinate. La colonna delle email va
   abbinata a **EMAIL**: senza, non si va avanti.
2. Una colonna senza attributo: scegli **Crea un nuovo attributo...**, scrivi il nome (per esempio CITTA) e il tipo
   (Testo, Numero, Data, Sì/No). Una colonna che non ti serve: **Non importare**. Una colonna con la data del consenso:
   **Data del consenso**.
3. Premi **Avanti: scegli la lista**. Se due colonne vanno sullo stesso attributo, il pannello lo dice in rosso sotto
   la colonna sbagliata.

![Passo 3, Scegli la lista](immagini/manuale-uso/19-importa-3.jpg)

1. Spunta una o più liste, divise per cartella;
2. oppure scrivi il nome di una **lista nuova** e scegli la sua cartella.
3. Premi **Avanti: concludi**.

![Passo 4, Concludi](immagini/manuale-uso/19-importa-4.jpg)

1. Le **opzioni**, tutte spente di partenza:
   - **Aggiorna gli attributi dei contatti che ci sono già**: spenta, chi c'è già resta com'è ed entra solo nelle liste;
   - **Importa le celle vuote per cancellare i valori che ci sono**: solo con l'aggiornamento acceso, una cella vuota
     svuota quell'attributo;
   - **Metti in lista nera email tutti i contatti del file**: per un elenco di persone che non devono ricevere niente;
   - **Fai partire i flussi automatici delle liste**: senza, chi entra con l'importazione non riceve il benvenuto dei flussi.
   Leggi l'avviso giallo: alcune opzioni cambiano i dati in modo che non si torna indietro.
2. Spunta **Confermo che questi contatti hanno dato il loro consenso esplicito**: si importano solo persone che hanno
   detto sì. Il consenso si segna nel registro di ogni contatto nuovo.
3. Premi **Conferma l'importazione**.

Un file piccolo entra subito. Uno grande (decine di migliaia di righe) va a giri: la pagina mostra la barra e continua da
sola; se la chiudi, il cron (capitolo 26) finisce il lavoro e il resoconto lo trovi in **Importa contatti > Importazioni
recenti**.

![Il resoconto](immagini/manuale-uso/19-resoconto.jpg)

1. Il **resoconto**: **Nuovi**, **Aggiornati**, **Invariati** (c'erano già e non sono cambiati), **Doppioni nel file**
   (la stessa email due volte: vale la prima riga) ed **Errori** (email mancante o sbagliata, persone che avevano chiesto
   di cancellare i loro dati).
2. **Scarica le righe scartate (CSV)**: ogni riga non entrata, con il motivo. Il file resta 7 giorni.

Regole da sapere: chi c'è già non diventa un doppione; chi è in lista nera **non torna iscritto** e non entra nelle liste;
un valore del tipo sbagliato (lettere in un numero, il 31 febbraio) si ignora senza errore; le date si scrivono come
31/12/2026 o 2026-12-31 (nei file Excel le date vere si leggono da sole).

**Con l'addon CRM acceso** (dalla 2.51.0) questa è anche l'importazione del CRM: al passo 2 la tendina ha il gruppo **CRM**
(azienda, ruolo, telefono, commerciale, fase e titolo della trattativa, note); al passo 3 c'è la domanda **Questi contatti hanno
dato il consenso a ricevere la newsletter?**, con **No: entrano solo nel CRM, senza newsletter** (le liste non servono e la casella
del consenso sparisce); con **Sì**, al passo 4 puoi scrivere **Da dove viene il consenso** (consigliato). Al passo 4 c'è anche il **Commerciale per chi
non ce l'ha**. Anche **Esporta i contatti** ha le colonne del CRM. L'esempio completo è nel capitolo 44.

**Checklist**

- [ ] Il file ha la colonna delle email e, in cima, i nomi delle colonne.
- [ ] Al passo 2 ogni colonna che mi serve ha un attributo, le altre sono su "Non importare".
- [ ] Ho scelto la lista giusta, o ne ho creata una nuova.
- [ ] Ho acceso "Aggiorna" solo se voglio cambiare i dati di chi c'è già.
- [ ] Ho letto il resoconto e, se ci sono errori, ho guardato le righe scartate.

#### Esportare i contatti

Per avere i contatti in un foglio di calcolo: **Contatti > Esporta i contatti** (in alto), oppure spunta delle righe e
scegli l'azione **Esporta**.

![La finestra Esporta](immagini/manuale-uso/19-esporta.jpg)

1. **Quali contatti**: quelli scelti nella tabella (o "Tutti i contatti" del filtro), una **lista** (tutti, solo gli
   iscritti, solo quelli in lista nera, solo chi si è disiscritto da quella lista), un **segmento** (dalla 2.10.0) oppure
   una **campagna** già partita
   (chi l'ha aperta, chi no, chi ha cliccato, chi no, chi si è disiscritto, i rimbalzi).
2. **Attributi da esportare**: spunta le colonne che vuoi (EMAIL c'è sempre). In fondo ci sono anche lo stato
   dell'iscrizione, la lista nera con il motivo e le liste.
3. **Separatore**: punto e virgola per Excel in italiano, virgola per gli altri programmi.
4. Premi **Avvia l'esportazione**.

Il file CSV si scarica subito; se i contatti sono tanti si prepara a giri e lo scarichi dal riquadro **Esportazioni**, in
fondo alla pagina Contatti, che si aggiorna da solo. I file restano 7 giorni e poi si cancellano: contengono dati
personali. Una cella che comincia con = + - o @ esce con un apostrofo davanti: così il foglio di calcolo non la prende
per una formula. Il file esportato si può reimportare così com'è: i dati tornano uguali.

**Checklist**

- [ ] Ho scelto quali contatti esportare e le colonne che mi servono.
- [ ] Ho aperto il file con il separatore giusto.
- [ ] Ho conservato il file al sicuro, o l'ho cancellato quando non serviva più.

#### I segmenti

Un **segmento** è un gruppo di contatti scelto con delle condizioni, che **si aggiorna da solo**: chi rispetta le
condizioni entra, chi smette di rispettarle esce. Una lista invece è ferma: ci entra solo chi aggiungi tu, un form o
un'importazione. Esempi: "chi non apre le email da 90 giorni", "i clienti di Bologna", "chi ha cliccato l'ultima
campagna". **Contatti > Segmenti**, poi **Crea un segmento**.

![Da zero o da un modello](immagini/manuale-uso/19-segmenti-modelli.jpg)

1. **Crea da zero**: scegli tu le condizioni.
2. Oppure un **modello pronto**: contatti non coinvolti (né aperto né cliccato una campagna negli ultimi 30 giorni), chi
   non apre da 90 giorni, contatti coinvolti, nuovi iscritti di questo mese, chi ha cliccato o aperto l'ultima campagna,
   chi non l'ha aperta, chi ha compilato un form da poco, chi non sta in nessuna lista, chi è in lista nera. Il modello
   riempie le condizioni e il nome: puoi cambiare tutto.

Esempio: i clienti del negozio che abitano a Bologna.

![Le condizioni di un segmento](immagini/manuale-uso/19-segmento.jpg)

1. **Condizione 1: su cosa**: scegli **Città**, poi **Come** "è" e scrivi **Bologna**. Le condizioni possibili sono:
   i dati del contatto (ogni attributo: testo, numero, data, sì/no, categoria, scelta multipla; anche email, nome, data
   di creazione e ultima modifica), l'iscrizione e la lista nera (anche con il motivo), da quanti giorni è iscritto, le
   liste, "in nessuna lista", un altro segmento, le email aperte, cliccate o ricevute (di una campagna, dell'ultima, di
   qualsiasi campagna o di qualsiasi email, da sempre o negli ultimi giorni, settimane o mesi), un link preciso cliccato,
   le aperture e i clic recenti, un form inviato. Per le date valgono anche "negli ultimi 30 giorni", "più di 6 mesi fa",
   "nei prossimi 60 giorni" e "in questo mese".
2. **+ E: aggiungi una condizione**: una seconda condizione nello stesso gruppo, per esempio **Liste** "è in almeno una
   di" **Clienti del negozio**. Con **Dentro il gruppo** scegli **E** (devono valere tutte) oppure **O** (basta una).
   **+ Aggiungi un gruppo di condizioni** crea un altro gruppo; con **I gruppi si uniscono così** scegli E oppure O.
   Le condizioni "negative" sono fra le scelte di **Come**: "non è", "non contiene", "non ha aperto", "non è in nessuna
   di"... Al massimo 100 condizioni.
3. **Quanti contatti**: il numero si aggiorna da solo a ogni cambio. Se manca qualcosa (un valore, una lista), qui c'è
   scritto cosa.
4. **Nome del segmento** e, se vuoi, una **Categoria** (o una nuova): servono a tenere in ordine l'elenco.
5. Premi **Crea il segmento**.

![L'elenco dei segmenti](immagini/manuale-uso/19-segmenti.jpg)

1. Il segmento, con le condizioni scritte in parole e quanti contatti ha adesso. Premi il nome per cambiarlo.
2. **Vedi i contatti**: apre la pagina Contatti con il segmento caricato. Da lì le azioni di gruppo (aggiungi a una
   lista, metti in lista nera...) valgono per i contatti del segmento, con la casella **Tutti i contatti**.
3. **Crea una lista**: una lista nuova con i contatti che oggi sono nel segmento. La lista poi non cambia più da sola.
   Accanto: **Esporta** (apre la finestra Esporta con il segmento già scelto).

Un segmento usato da un altro segmento o da un flusso non si elimina: la sua pagina dice chi lo usa. Eliminare un
segmento non tocca i contatti. In fondo all'elenco, **Categorie dei segmenti**: crea, rinomina, elimina (i segmenti di
una categoria eliminata restano, senza categoria).

#### Aggiungi filtro e Salva come segmento

Per cercare i contatti con le stesse condizioni senza creare un segmento: nella pagina **Contatti**, apri **Aggiungi
filtro**.

![Aggiungi filtro](immagini/manuale-uso/19-filtro.jpg)

1. **Aggiungi filtro** apre il riquadro.
2. Le condizioni, come nei segmenti (qui: Città è Modena). Il numero dei contatti si aggiorna mentre scrivi.
3. **Applica il filtro**: la tabella mostra solo quei contatti, e sopra c'è scritto il filtro in parole. Il filtro vale
   insieme alla ricerca, alla lista e al segmento caricati. **Togli il filtro** lo toglie.
4. **Salva come segmento**: chiede nome e categoria e crea il segmento con queste condizioni.

#### Le viste

Una **vista** ricorda i filtri della pagina Contatti (ricerca, lista, segmento, stato, filtro) e le colonne della tabella,
con un nome: la ritrovi con un clic fra le schede sopra la tabella.

![Le viste](immagini/manuale-uso/19-viste.jpg)

1. La vista salvata (qui: Clienti di Modena): un clic e la tabella torna con i suoi filtri e le sue colonne.
2. **Tutti i contatti**: la scheda di sempre, senza filtri. Non si cambia.
3. **+ Salva come vista**: dai un nome ai filtri e alle colonne di adesso. Con lo stesso nome la vista si aggiorna; dalla
   stessa finestra, con la vista aperta, **Elimina questa vista**.

Le viste sono di chi le crea: gli altri amministratori non le vedono.

**Checklist**

- [ ] Ho provato le condizioni guardando il numero dei contatti prima di salvare.
- [ ] Per "non ha aperto una campagna" ho scelto la campagna giusta (una precisa, l'ultima o qualsiasi) e il periodo.
- [ ] Ho dato al segmento un nome che dice chi c'è dentro, e una categoria.
- [ ] Ho aperto **Vedi i contatti** e controllato qualche nome.
- [ ] Ricordo che una lista fatta da un segmento resta ferma, il segmento no.

### I tag dei contatti

Dalla 2.23.0 ogni contatto può avere dei **tag**: etichette brevi della persona, come «Cliente», «Fiera 2026», «Ha comprato
il corso» o «Età: 35-44». Un contatto ne può avere tanti (fino a 200), e un tag nasce da solo la prima volta che lo dai a
qualcuno. Maiuscole e minuscole non contano: «cliente» e «Cliente» sono lo stesso tag. Un tag si scrive senza virgole (la
virgola separa un tag dall'altro), fino a 60 caratteri.

Attenzione a non confonderli con il campo **Tag** in alto nella tela di un'automazione e con l'etichetta dei modelli delle
email: quelle servono a ritrovare automazioni e modelli, non sono tag delle persone.

![Il riquadro Tag nella scheda del contatto](immagini/manuale-uso/19t-scheda.jpg)

**Dove si vedono e si danno**

1. **Nella scheda del contatto**, riquadro **Tag** a destra: le pillole con i suoi tag. Un clic sul nome apre i Contatti con
   quel tag; la **x** lo toglie. Sotto, in **Aggiungi un tag**, scrivi: compaiono i tag che ci sono già. Più tag separati da
   virgola, poi **Aggiungi il tag**. La **Cronologia** del contatto dice «Tag aggiunto» e «Tag tolto», con da dove (filtro
   **Tag**).
2. **Nell'elenco dei Contatti**: spunta i contatti (o la casella **Tutti i contatti** del filtro), scegli l'azione **Aggiungi
   un tag** o **Togli un tag**, scrivi il tag in **Quali tag** e premi **Applica**. In alto, **Con il tag** mostra solo i
   contatti che hanno quel tag.
3. **Nella pagina Tag** (Newsletter e form > **Tag**, o la linguetta Tag accanto a Contatti, Liste e Segmenti): l'elenco dei
   tag con quanti contatti li hanno (il numero apre i Contatti filtrati) e dove si usano (segmenti, automazioni). Da qui:
   **Crea un tag**, e per ogni tag **Rinomina o elimina**. Rinominando, i contatti lo tengono con il nome nuovo, e segmenti
   e automazioni lo seguono. Eliminando, lo perdono tutti i contatti che lo avevano: il pannello chiede conferma e dice
   quanti sono.

**Dove si usano**

- **Segmenti e Aggiungi filtro**: fra le condizioni c'è **Tag**, nel gruppo «Liste e segmenti», con quattro modi: **ha almeno
  uno di questi tag**, **ha tutti questi tag**, **non ha nessuno di questi tag**, **non ha tutti questi tag**. Spunti i tag
  e il numero dei contatti si aggiorna.
- **Automazioni**: l'innesco **Riceve un tag** fa entrare chi riceve uno dei tag spuntati (nessuno spuntato: qualunque tag),
  da qualunque parte arrivi: dalla scheda, da un'azione di gruppo, da un form, da un'importazione, da un'altra automazione,
  da un test. Fra le azioni ci sono **Aggiungi tag** e **Togli tag**: un tag dato da un'automazione può far partire
  un'altra automazione. Come per gli altri inneschi, entra solo chi è iscritto.
- **Form**: nel passo 1, **A chi compila dai questi tag** (facoltativo). Li riceve chi entra nei contatti con quel form (o
  aggiorna il suo profilo). Con la doppia conferma i tag arrivano quando la persona conferma; senza conferma, subito.
- **Importa contatti**: al passo 2 una colonna si abbina a **Tag (più tag separati da virgola o punto e virgola)**; una colonna
  che si chiama TAG, TAGS o ETICHETTE si abbina da sola. Al passo 4 scegli per chi c'è già **Aggiungi ai tag che ha** oppure
  **Sostituisci i tag che ha**. Una cella vuota non toglie niente. L'innesco «Riceve un tag» parte solo con la spunta
  «Fai partire le automazioni».
- **Esporta**: c'è la colonna **TAG**, con i tag del contatto separati da virgola.

**Esempio: chi passa allo stand della fiera.**

1. Importa il file dei biglietti da visita con una colonna TAG che dice «Fiera 2026» (oppure, a mano: in Contatti cerca
   i contatti, spuntali, **Aggiungi un tag**, «Fiera 2026», **Applica**).
2. In **Automazioni** crea un'automazione con l'innesco **Riceve un tag**, spunta «Fiera 2026», metti l'email «Grazie della
   visita» e, dopo, l'azione **Togli tag** «Fiera 2026» e **Aggiungi tag** «Contattato dopo la fiera».
3. Stato **Attiva**, **Salva**. Chi riceve il tag da adesso in poi riceve l'email (dall'importazione, solo con la spunta delle
   automazioni).

**Checklist**

- [ ] I nomi dei tag dicono una cosa sola e si capiscono fra sei mesi («Fiera 2026», non «f26»).
- [ ] Prima di eliminare un tag ho guardato in **Tag** dove si usa (segmenti, automazioni).
- [ ] Nel form ho scritto i tag nel passo 1 e ho ricordato che, con la doppia conferma, arrivano solo dopo la conferma.
- [ ] Nell'importazione ho scelto «aggiungi» o «sostituisci» pensando ai contatti che ci sono già.

### Una campagna

Una campagna è un'email che mandi una volta a molte persone: le novità del mese, un'offerta, un avviso. Si prepara in una
pagina sola, il **riepilogo**, divisa in sezioni; quando sono tutte a posto la mandi subito o all'ora che scegli.

**Esempio.** Il negozio da settembre è aperto anche il sabato: lo scriviamo ai clienti del negozio.

**Newsletter e form > Campagne email**, riquadro **Crea una campagna**.

![Crea una campagna](immagini/manuale-uso/19-crea-campagna.jpg)

1. **Tipo di campagna**: Normale, una sola versione dell'email per tutti (l'altro tipo, Test A/B, più sotto in "Il test A/B").
2. **Nome della campagna**: serve a te per ritrovarla nell'elenco, chi riceve l'email non lo vede. Qui: Aperti il sabato.
3. Premi **Crea la campagna**: si apre il suo riepilogo.

![Il riepilogo di una campagna nuova](immagini/manuale-uso/19-riepilogo.jpg)

1. In cima il riquadro giallo dice cosa manca per poterla mandare, in parole.
2. Ogni sezione ha il suo titolo, un segno e sotto il riassunto di quello che c'è: **A posto** con la spunta.
3. **Da completare** con il punto esclamativo: apri la sezione (un clic sul titolo), riempila e premi il suo pulsante
   **Salva**. La sezione si richiude e il segno diventa **A posto**.

Le sezioni sono cinque: **Mittente**, **Destinatari**, **Oggetto**, **Design**, **Impostazioni aggiuntive**. Sotto ci sono
**Anteprima e prova** e **Programma**. Il **Mittente** è già a posto con l'indirizzo predefinito (capitolo 25, "Le email
arrivano nella posta, non nello spam"); se vuoi, scegline un altro dalla tendina. Per cambiare il nome della campagna premi
**Rinomina la campagna**, in alto.

**Oggetto.**

![La sezione Oggetto](immagini/manuale-uso/19-oggetto.jpg)

1. **Oggetto**: la riga che si legge nella casella di posta. Corto e chiaro.
2. **Testo di anteprima**: la riga grigia accanto all'oggetto, facoltativa.
3. **Come mettere il nome o un altro dato di chi legge**: `{{ contact.NOME }}` diventa il nome di chi legge;
   `{{ contact.NOME | default:"cliente" }}` scrive "cliente" a chi non ha il nome. Vale per ogni attributo dei contatti
   (`{{ contact.CITTA }}`...). Funziona anche `{nome}`, come prima.
4. Premi **Salva l'oggetto**.

**Design.**

![La sezione Design](immagini/manuale-uso/19-design.jpg)

1. **Come fai il design**: cinque strade, ognuna con il suo pulsante. **Editor a blocchi** (sezioni a colonne, titoli,
   immagini, pulsanti, social: sotto, "L'editor delle email a blocchi"), **Un tuo modello** (un design salvato), **La
   galleria** (modelli pronti), **Editor semplice** (testo, titoli, immagini, link e un pulsante, come in una lettera),
   **Codice HTML** (incolli un'email già fatta). Quella in uso ha la scritta **In uso**. Cambiando strada non perdi niente:
   passando al codice parti dall'email che avevi.
2. Con l'editor semplice, il testo: scrivi come in un'email normale. Per un'immagine premi il pulsante con l'immagine nella barra: si apre la
   finestra dei Media (capitolo 7). **Scegli dal sito**, nella barra e accanto al link del pulsante, scrive l'indirizzo
   intero, quello che serve nelle email.
3. **Pulsante in fondo**: il testo del pulsante e, sotto, il suo link.

Sotto, **Testo semplice**: la versione senza grafica, per i programmi di posta che non mostrano l'HTML. Si fa da sola; se
vuoi scriverla tu spunta **Lo scrivo io**. Nel codice HTML metti `{{ unsubscribe }}` dove vuoi il link per uscire (se
manca lo aggiungiamo in fondo), `{{ update_profile }}` per le preferenze, `{{ mirror }}` per la versione web. Poi
**Salva il design**.

**Destinatari.**

![La sezione Destinatari](immagini/manuale-uso/19-destinatari.jpg)

1. **Invia a queste liste**: spunta una o più liste. Qui: Clienti del negozio.
2. **e a questi segmenti**: anche i segmenti (sotto, "I segmenti"). Chi sta in più liste o segmenti la riceve una volta
   sola.
3. **Escludi delle liste o dei segmenti**: chi sta lì non la riceve, anche se sta in una lista scelta. L'esclusione vince.
4. **Non mandare ai contatti non coinvolti**: salta chi da tempo riceve le campagne senza aprirne nessuna (quanti giorni,
   lo scrivi in Impostazioni). Aiuta le tue email a non finire nello spam.
5. Premi **Salva i destinatari**: la frase sopra il pulsante dice a quanti contatti arriva.

Chi si è tolto da una lista dal centro preferenze (sotto) non riceve più le campagne di quella lista.

**Impostazioni aggiuntive.** Tutte facoltative.

![Le impostazioni aggiuntive](immagini/manuale-uso/19-impostazioni.jpg)

1. **Rispondi a**: dove arrivano le risposte a questa campagna. Vuoto: come il mittente.
2. **Personalizza il campo «A»**: il nome che chi riceve vede accanto al suo indirizzo, per esempio
   `{{ contact.NOME }} {{ contact.COGNOME }}`.
3. **Vedi questa email nel browser** in cima, e **Aggiorna le tue preferenze** in fondo: accesi nelle campagne nuove.
4. **Parametri UTM**: le statistiche del sito (per esempio Google Analytics) riconoscono le visite arrivate da questa
   campagna. Valgono per i link verso il tuo sito.
5. **Invio a lotti**: la campagna parte in più pezzi (fino a 10), uno ogni tanti minuti. Il **Tag** serve a te per
   ritrovarla.

Premi **Salva le impostazioni**.

### L'editor delle email a blocchi

Con l'editor a blocchi l'email si compone come una pagina dell'editor visuale: **sezioni** (righe con una, due o tre colonne)
e dentro i **blocchi** (titolo, testo, immagine, pulsante, divisore, spaziatore, social, video, piede). L'email che parte è
fatta apposta per i programmi di posta: si legge bene su Gmail, Outlook, Apple Mail e al telefono, dove le colonne vanno una
sotto l'altra.

**Esempio.** L'offerta d'autunno: partiamo dal modello "Offerta" della galleria, cambiamo il titolo e il link del pulsante,
salviamo la testata per riusarla e il design come modello.

**Newsletter e form > Campagne email > Crea una campagna**, nome "Offerta d'autunno", poi la sezione **Design**.

![Le cinque strade del design](immagini/manuale-uso/19m-strade.jpg)

1. **Usa l'editor a blocchi**: parti da un'email con un titolo, un testo, un pulsante e il piede.
2. **Un tuo modello**: scegli un modello attivo dalla tendina e premi **Usa questo modello**.
3. **Scegli nella galleria**: i modelli pronti (qui sotto).
4. **Editor semplice** e 5. **Codice HTML**: come prima.

Premi **Scegli nella galleria**.

![La galleria dei modelli](immagini/manuale-uso/19m-galleria.jpg)

1. **Galleria**: sei modelli pronti (benvenuto, newsletter del mese, offerta, evento, nuovo articolo, conferma
   dell'iscrizione), ognuno con l'anteprima. Testi e colori sono di esempio.
2. **Usa in questa campagna**: il design entra nella campagna e si apre l'editor. Qui: Offerta.
3. **Aggiungi ai miei modelli**: lo copia fra i tuoi modelli, già attivo, per cambiarlo con calma.

![L'editor delle email](immagini/manuale-uso/19m-editor.jpg)

1. Le schede del pannello: **Contenuti** (i blocchi e le sezioni), **Modifica** (quello che hai selezionato), **Stile**
   (vale per tutta l'email), **Salvati** (le sezioni salvate).
2. **Blocchi**: trascinane uno nella tela, dentro una colonna; oppure fai clic (o premi Invio): entra dopo il blocco
   selezionato.
3. **Sezioni a colonne**: una, due o tre colonne, anche di larghezze diverse (un terzo e due terzi...). Si trascinano allo
   stesso modo.
4. La **tela**: l'email come la vedrà chi legge. Fai clic su un blocco per cambiarlo.
5. **Computer** e **Telefono**: la tela larga quanto l'email, o 390 pixel come un telefono.
6. **Annulla** e **Ripeti** (anche Ctrl+Z e Ctrl+Y).
7. **Anteprima**: l'email vera, come esce dal sito, con il nome "Giulia" al posto dei dati.
8. **Salva**. Le modifiche si salvano anche da sole, dopo due secondi: accanto ai pulsanti leggi "Salvato alle ...".

Fai clic sul titolo grande.

![Un blocco selezionato](immagini/manuale-uso/19m-modifica.jpg)

1. Sopra il blocco: **↑** e **↓** lo spostano (anche nella colonna o nella sezione accanto), **⧉** lo duplica, **✕** lo
   elimina. Le sezioni hanno gli stessi pulsanti, più **★** per salvarle e **☰** per trascinarle.
2. La scheda **Modifica** dice cosa hai selezionato.
3. **Testo**: qui "-30% su tutti i cappotti". La tela cambia mentre scrivi.
4. I pallini sono i **colori del sito**: un clic e il colore è quello. Con **Come lo stile** il blocco torna ai colori della
   scheda Stile.

Con la tastiera: Tab fino al blocco, Invio per aprirlo in Modifica, Alt+Freccia su o giù per spostarlo, Canc per
eliminarlo.

Ora il pulsante: fai clic su **Approfitta dello sconto**.

![Il link del pulsante](immagini/manuale-uso/19m-pulsante.jpg)

1. **Link**: l'indirizzo intero della pagina. Qui la pagina del negozio.
2. **Scegli dal sito**: cerchi la pagina per titolo, e il link si scrive da solo.
3. **Link speciali**: **per uscire** (dalla newsletter), **delle preferenze**, **della versione web**. Diventano i link
   giusti per ogni persona.

Un pulsante senza link non esce nell'email: nella tela lo dice in rosso.

**I blocchi, in breve.**

| Blocco | Cosa scegli |
|---|---|
| Titolo | Testo, grandezza (grande, media, piccola), allineamento, colore |
| Testo | Testo con grassetto, corsivo, link ed elenchi; allineamento, colore, dimensione. `{{ contact.NOME }}` diventa il nome |
| Immagine | **Scegli dai Media** (o carica), testo alternativo (lo legge chi non vede le immagini), larghezza, link, angoli |
| Pulsante | Testo, link, allineamento, colori, angoli, largo quanto la colonna |
| Divisore | Colore, spessore, linea continua, a trattini o a puntini, larghezza |
| Spaziatore | Altezza dello spazio vuoto |
| Social | Le reti con i loro indirizzi (Facebook, Instagram, LinkedIn, X, YouTube, TikTok, WhatsApp, Telegram, Pinterest, sito, email), icone a colori, scure o chiare |
| Video | Il link del video: per YouTube l'immagine del video arriva da sola. Nelle email i video non partono: chi fa clic lo guarda sul sito del video |
| Piede | Il testo in fondo con il link per uscire, e l'indirizzo dell'azienda (Impostazioni) |

Il link per uscire è obbligatorio: se togli il piede, o il link, all'invio lo rimettiamo noi in fondo, con l'indirizzo
dell'azienda.

**Lo stile.** Scheda **Stile**.

![Lo stile dell'email](immagini/manuale-uso/19m-stile.jpg)

1. **L'email**: lo sfondo intorno, lo sfondo del corpo, la larghezza (600 pixel va bene quasi sempre), gli angoli.
2. **Testi**: i caratteri (solo quelli che ogni programma di posta ha: Arial, Georgia, Verdana...), la dimensione, i colori
   del testo, dei titoli e dei link.
3. **Pulsanti**: i colori e gli angoli di tutti i pulsanti. Un pulsante può avere colori suoi, dalla scheda Modifica.

**Al telefono.** Premi il pulsante del telefono in alto.

![L'email al telefono](immagini/manuale-uso/19m-telefono.jpg)

1. La tela si stringe a 390 pixel e le colonne vanno una sotto l'altra, come sul telefono di chi legge. Se vuoi le colonne
   affiancate anche al telefono (per esempio due icone), seleziona la sezione e in **Sul telefono** scegli **Le colonne
   restano affiancate**.

### Le sezioni salvate

Una sezione che usi spesso (la testata con il logo, il piede con i contatti) si salva una volta e si mette in ogni email.
Passa sopra la sezione nella tela e premi **★**.

![Salvare una sezione](immagini/manuale-uso/19m-salva-sezione.jpg)

1. **Nome**: lo ritrovi nella scheda Salvati. Qui: Testata delle offerte.
2. **Sincronizzata**: se poi la cambi e premi **Aggiorna in tutte le email**, cambia in ogni campagna in bozza e in ogni
   modello che la usa. Senza la spunta è una copia: ogni email tiene la sua.
3. Premi **Salva la sezione**.

![La scheda Salvati](immagini/manuale-uso/19m-salvati.jpg)

1. La sezione salvata, con scritto se è sincronizzata. **Inserisci** la mette dopo la sezione selezionata (o la trascini
   nella tela), **Elimina** la toglie da Salvati (le email che la usano tengono la loro copia).
2. Nella tela la sezione dice "(salvata)".

Cambiare una sezione sincronizzata: cambiala in una email, poi selezionala (clic sul suo bordo).

![Una sezione sincronizzata](immagini/manuale-uso/19m-sincronizzata.jpg)

1. **Aggiorna in tutte le email**: la sezione cambia nelle campagne **in bozza** e nei modelli che la usano. Le campagne già
   programmate, partite o inviate restano come sono.
2. **Scollega da quella salvata**: da qui in poi questa email ha la sua copia.

### I modelli

Un modello è un design da riusare: nelle campagne porta solo il design, mittente, destinatari e oggetto restano della
campagna. Dall'editor di una campagna premi **Salva come modello**.

![Salva come modello](immagini/manuale-uso/19m-modello.jpg)

1. **Nome**: qui Offerta stagionale.
2. **Attiva subito il modello**: si sceglie nelle campagne solo quando è attivo.
3. Premi **Salva il modello**.

Per guardare l'email com'è davvero premi **Anteprima**:

![L'anteprima](immagini/manuale-uso/19m-anteprima.jpg)

1. **Computer** o **Telefono**: la larghezza dell'anteprima.

**Newsletter e form > Modelli.**

![I modelli](immagini/manuale-uso/19m-modelli.jpg)

1. **Crea un modello**: scrivi il nome, scegli **Come lo scrivi** (con l'editor a blocchi, oppure **Incollo il codice
   HTML**) e si apre l'editor a blocchi o la pagina del codice (oggetto, testo di anteprima, il codice dell'email con
   `{{ unsubscribe }}` dove vuoi il link per uscire).
2. **Attivo** o **Inattivo**, scritto accanto a ogni modello.
3. **Modifica** (nell'editor a blocchi) o **Modifica il codice** (per i modelli in codice HTML), **Rendi attivo** o **Rendi
   inattivo**, **Duplica** (la copia nasce inattiva), **Elimina** (le campagne che lo hanno usato tengono il loro design).
   **Rinomina** e **Oggetto e uso** (oggetto e testo di anteprima, usati dalle automazioni che richiamano il modello) stanno
   sotto il nome.
4. **Usato in**: le automazioni che richiamano il modello, con le email (per esempio "Ebook, email #3, #7"), e il link per
   aprirle. Se rendi inattivo o elimini un modello usato, la finestra di conferma te le elenca: un modello inattivo le
   automazioni lo mandano lo stesso; uno eliminato no (quelle email si fermano, vedi "Le automazioni"). Un modello usato non
   può diventare l'email di conferma dell'iscrizione: duplicalo e spunta la copia.
5. **Email di conferma dell'iscrizione**: l'email del doppio consenso (sotto, "L'email di conferma dell'iscrizione") può
   essere quella predefinita, scritta a parti in Impostazioni, oppure un tuo modello. Nella galleria c'è "Conferma
   dell'iscrizione": aggiungilo ai tuoi modelli, cambialo, e sceglilo qui. Il pulsante con il link di conferma lo porta da
   solo. I form con una loro email di conferma tengono la loro.

**Checklist dell'editor a blocchi**
- [ ] Ogni immagine ha il testo alternativo.
- [ ] Ogni pulsante ha il suo link (nella tela, niente scritte rosse).
- [ ] Il piede ha il link per uscire e l'indirizzo dell'azienda (Impostazioni).
- [ ] Guardata al telefono: le colonne si leggono una sotto l'altra.
- [ ] **Anteprima** guardata, e una prova mandata alla lista dei test (sotto).
- [ ] Le sezioni sincronizzate cambiate: premuto **Aggiorna in tutte le email**.

### Anteprima e prova

![Anteprima e prova](immagini/manuale-uso/19-anteprima.jpg)

1. Scrivi l'email di un contatto e premi **Mostra con i suoi dati**: l'anteprima la mostra come la vedrà lui, con il suo
   nome e i suoi attributi. Senza un contatto usa il nome "Giulia".
2. **Computer** o **Telefono**: la larghezza dell'anteprima.
3. L'anteprima, sempre dell'ultima versione salvata. Sopra c'è l'oggetto, già con i dati.

Più sotto, **Manda una prova** (sotto, "La lista dei test").

### Mandarla: subito o a un'ora

![Programma](immagini/manuale-uso/19-programma.jpg)

1. **Invia subito**: parte entro 5 minuti, al giro dopo del cron (capitolo 26).
2. **Programma per giorno e ora**: parte da sola.
3. Giorno e ora, nell'ora del sito (scritta accanto, per esempio Europe/Rome).
4. **All'orario migliore**: a ognuno all'ora in cui di solito apre le tue email (sotto, "All'orario migliore").
5. Premi **Manda la campagna** e conferma. Il pulsante resta spento finché una sezione è da completare.

Una campagna programmata si cambia ancora: **Togli la programmazione** la rimette in bozza, **Annulla la campagna** la ferma
per sempre. Mentre parte puoi **Sospendere l'invio** e **Riprenderlo**. Dopo, nella stessa pagina c'è il riquadro **Report**
con i numeri principali e il pulsante **Apri il report completo** (sotto, "Il report della campagna").

**Checklist**

- [ ] Tutte le sezioni sono **A posto** e il riquadro giallo in cima non c'è.
- [ ] Ho guardato l'anteprima con i dati di un contatto vero.
- [ ] Ho mandato una prova alla lista dei test e l'ho aperta, anche dal telefono.
- [ ] Il numero dei destinatari è quello che mi aspetto.
- [ ] In Impostazioni c'è l'indirizzo dell'azienda (sotto, "Il piede dell'email").

### All'orario migliore

*Dalla 2.69.0 si sblocca con **Pubblico più grande** (Impostazioni > Licenze); senza, la scelta si vede chiusa, con il pulsante Sblocca.*

Ognuno legge la posta a orari suoi: chi la mattina presto, chi la sera. Con **All'orario migliore** la campagna parte nel
giorno che scegli, ma a ogni contatto arriva all'ora in cui di solito apre le tue email.

Esempio: "Il catalogo di gennaio" ai Clienti di dicembre, domani. Marco apre sempre verso le 8 e la riceve alle 8:00; Anna
verso le 18 e la riceve alle 18:00; chi è nuovo, o ha aperto poco, la riceve alle 10:00.

![All'orario migliore](immagini/manuale-uso/19o-orario.jpg)

1. Scegli **All'orario migliore** e il **Giorno**.
2. **Chi non ha ancora un orario suo, alle**: l'ora per chi non ha abbastanza aperture (10:00 di partenza).
3. Dopo il salvataggio la sezione dice quanti destinatari hanno un orario loro, e a che ora: per esempio "12 dei 39
   destinatari hanno un orario loro: 08:00 (6), 18:00 (6)".
4. **Come si calcola l'orario migliore**: la spiegazione, nella pagina.

Come si calcola: per ogni contatto si guardano le email che ha aperto negli ultimi 12 mesi (campagne e automazioni); l'ora del
giorno in cui ha aperto più volte è il suo orario, e a parità vale quella dell'apertura più recente. Servono almeno due
aperture. Nel giorno scelto la campagna parte a mezzanotte e ogni email aspetta l'inizio dell'ora del suo contatto; se scegli
oggi, chi ha un orario già passato la riceve subito. Il cron passa ogni 5 minuti e rispetta il limite di email all'ora:
con tanti contatti alla stessa ora qualcuno la riceve un po' dopo. Niente invio a lotti con l'orario migliore, e niente
orario migliore nel test A/B (i due gruppi devono partire insieme).

**Checklist dell'orario migliore**

- [ ] I miei contatti hanno già aperto qualche campagna (con una lista nuova quasi nessuno ha un orario suo).
- [ ] L'ora per chi non ha dati è un'ora in cui di solito si legge la posta.
- [ ] Il giorno lascia a tutti le loro ore: se scelgo oggi nel pomeriggio, chi apre la mattina la riceve subito.

### Il test A/B

*Dalla 2.69.0 si sblocca con **Pubblico più grande** (Impostazioni > Licenze); senza, la scelta si vede chiusa, con il pulsante Sblocca.*

Un test A/B prova due versioni della stessa campagna su due piccoli gruppi di contatti, scelti a caso. Dopo il tempo che
decidi, la versione che è andata meglio parte da sola a tutti gli altri. Si provano due cose: **l'oggetto** (stessa email,
due oggetti) oppure **il contenuto** (stesso oggetto, due design).

Esempio: la campagna "Novità di novembre" a 30 lettori, con due oggetti. 6 lettori ricevono "Le novità di novembre", altri
6 "Novembre: tre idee per te"; dopo 4 ore vince quello aperto da più persone, e parte agli altri 18.

**Newsletter e form > Campagne email > Crea una campagna.**

![Crea un test A/B](immagini/manuale-uso/19n-crea.jpg)

1. Scegli **Test A/B**.
2. Scrivi il nome della campagna (lo vedi solo tu).
3. Premi **Crea la campagna**.

Il riepilogo è quello di ogni campagna, con una sezione in più, **Test A/B**, dopo Destinatari. Compila Mittente,
Destinatari, Oggetto e Design come per una campagna normale: sono la **versione A**. Poi apri **Test A/B**.

![La sezione Test A/B](immagini/manuale-uso/19n-sezione.jpg)

1. **Cosa vuoi provare**: l'oggetto o il contenuto.
2. Con l'oggetto: scrivi l'**oggetto della versione B** (e, se vuoi, il suo testo di anteprima). Deve essere diverso da
   quello della A, sennò la sezione resta da completare.
3. **Grandezza di ogni gruppo di prova**: sposta il cursore, da 1% a 50%. Sotto leggi quanti contatti ricevono la A, quanti
   la B e quanti aspettano la vincente. Con 50% non resta nessuno: il test serve solo per sapere quale è andata meglio.
4. **Come si sceglie la versione vincente**: il tasso di apertura (quanti l'hanno aperta) o il tasso di clic (quanti hanno
   cliccato un link).
5. **Durata del test**: in ore (da 1 a 23) o in giorni (da 1 a 7), dalla partenza dei gruppi di prova.
6. Premi **Salva il test A/B**.

Con il **contenuto**, la versione B nasce come copia della A. Nella sezione Design compaiono due schede:

![Le due versioni del design](immagini/manuale-uso/19n-versioni.jpg)

1. **Versione A** e **Versione B**: scegli quale cambiare. La scheda colorata è quella che stai guardando.
2. Per ogni versione scegli come fare il design (editor a blocchi, un tuo modello, la galleria, editor semplice, codice
   HTML), come per una campagna normale. Le due versioni possono usare editor diversi.

In **Anteprima e prova** le schede Versione A e Versione B mostrano le due email; **Manda la prova** manda tutte e due, con
"[PROVA A]" e "[PROVA B]" davanti all'oggetto.

Si manda con **Invia subito** o con **Programma** (niente invio a lotti nel test A/B). Al primo giro del cron partono i due
gruppi di prova. Nel riepilogo leggi a che punto è e quando si sceglie:

![Il test in corso](immagini/manuale-uso/19n-in-corso.jpg)

Alla fine della durata, al primo giro del cron (entro 5 minuti), si sceglie la vincente e parte agli altri. Se le due
versioni hanno lo stesso tasso (anche zero), è **pari** e agli altri parte la versione A. Ognuno riceve una versione sola.
Nel **Report** della campagna c'è il riquadro **Risultati del test A/B**:

![I risultati del test A/B](immagini/manuale-uso/19n-risultati.jpg)

1. Chi ha vinto, per quale criterio e quando (oppure "Non ancora", con l'ora in cui si sceglie, oppure "Pari").
2. La versione vincente è segnata con **Vincente**.
3. **Il resto**: quante email della versione vincente sono partite agli altri.

Nell'elenco delle campagne il test si riconosce dalla scritta **Test A/B** accanto al nome. **Duplica** fa un altro test A/B
con le stesse impostazioni; **Invia ai nuovi contatti** e **Rimanda ai non aperti** mandano la versione vincente, quindi si
usano dopo la fine del test.

**Checklist del test A/B**

- [ ] Ho cambiato una cosa sola: l'oggetto oppure il contenuto.
- [ ] Le due versioni sono davvero diverse (oggetto B diverso dalla A, oppure design B cambiato).
- [ ] I gruppi di prova hanno abbastanza persone: con pochi contatti il risultato dipende dal caso.
- [ ] Per il criterio dei clic, tutte e due le versioni hanno un link da cliccare.
- [ ] La durata lascia il tempo di aprire l'email (qualche ora, o un giorno se scrivi la sera).
- [ ] Ho guardato l'anteprima delle due versioni e ho mandato la prova.

### L'elenco delle campagne

![L'elenco delle campagne](immagini/manuale-uso/19-elenco.jpg)

1. **Crea una campagna**: il riquadro di prima.
2. Le **viste**: Tutte, Bozze, Programmate, In invio, Inviate, Sospese, Annullate, Archiviate, con quante ce ne sono.
3. **Azioni**, per ogni campagna:
   - **Apri** (o **Apri e modifica** per una bozza);
   - **Report**: il report della campagna (sotto, "Il report della campagna");
   - **Duplica**: una copia in bozza; scegli cosa copiare (mittente, destinatari, oggetto, design, impostazioni);
   - **Invia ai nuovi contatti**: una copia che arriva solo a chi non ha ricevuto la prima (per esempio chi si è iscritto
     dopo). Nasce in bozza: la mandi dal suo riepilogo;
   - **Rimanda ai non aperti**: una copia, con un oggetto nuovo se vuoi, per chi l'ha ricevuta e non l'ha aperta. Una volta
     sola per campagna, e non per quelle mandate a lotti;
   - **Archivia**: la toglie dalla vista Tutte (solo inviate, sospese o annullate); dalla vista Archiviate la rimetti;
   - **Annulla la campagna** (programmata, in invio o sospesa) ed **Elimina** (solo le bozze), in rosso, con la conferma.

### Il report della campagna

Dopo l'invio ogni campagna ha il suo report: **Azioni > Report** nell'elenco, oppure **Apri il report completo** nel
riepilogo. In alto il nome, l'oggetto, quando è partita e **Esporta il report (CSV)**, il file con tutti i numeri e i link
da aprire con un foglio di calcolo.

![Il report, la Panoramica](immagini/manuale-uso/19o-report.jpg)

1. Le schede: **Panoramica**, **Aperture**, **Clic**, **Disiscrizioni**, **Rimbalzi**.
2. **Consegnate**: le email partite meno quelle che il servizio di posta ha poi rifiutato. I tassi si calcolano su queste.
3. **Aperture uniche** (persone) e **totali** (tutte le volte, anche la stessa persona più volte); lo stesso per i clic.
4. **Clic sulle aperture**: quanti di quelli che hanno aperto hanno anche cliccato.
5. **Da guardare**: compare quando un numero supera la sua soglia, e la tessera ha il segno "!". Le soglie: rimbalzi
   definitivi oltre il 2% delle email provate, disiscrizioni oltre l'1%, segnalazioni di spam oltre lo 0,2%.

Nella scheda **Clic** ci sono i link con le persone, i clic e la loro quota sul totale, e la **mappa dei clic**: l'email come
la vede chi la riceve, con accanto a ogni link quanti clic ha avuto.

![La mappa dei clic](immagini/manuale-uso/19o-mappa.jpg)

Ogni scheda ha i suoi **elenchi** di contatti: chi ha aperto e chi no (Aperture), chi ha cliccato, anche un solo link (Clic),
chi si è disiscritto con il motivo e chi ha segnalato spam (Disiscrizioni), i rimbalzi definitivi e temporanei con l'errore
del server (Rimbalzi).

![Un elenco del report](immagini/manuale-uso/19o-elenco.jpg)

1. Scegli l'elenco.
2. Ogni contatto porta alla sua scheda. Sotto l'elenco: **Esporta questo elenco (CSV)**, e **Salva come lista** (una lista
   nuova con chi c'è adesso, le automazioni della lista non partono) o, per chi ha aperto o cliccato, **Salva come
   segmento** (si aggiorna da solo con chi apre o clicca dopo).

Le prove non contano mai. Chi legge con le immagini bloccate non risulta fra le aperture, e alcuni programmi di posta aprono
le email da soli: le aperture sono indicative, i clic più sicuri.

**Checklist del report**

- [ ] Due o tre giorni dopo l'invio ho guardato il report: aperture, clic, e se c'è il riquadro "Da guardare".
- [ ] Ho guardato nella mappa quali link funzionano e quali no, per la prossima campagna.
- [ ] Se le disiscrizioni superano l'1%, mando meno email, o solo a chi le aspetta.
- [ ] Ho tolto o messo da parte chi rimbalza (i rimbalzi definitivi vanno in lista nera da soli).

### Le statistiche

**Newsletter e form > Statistiche** ha due schede.

![Le statistiche di un periodo](immagini/manuale-uso/19o-statistiche.jpg)

1. **Periodo**: ultimi 7, 30 o 90 giorni, ultimi 12 mesi, da sempre, oppure dal giorno al giorno (con le due date). Premi
   **Mostra il periodo**.
2. I numeri di tutte le campagne partite nel periodo, sommati, con i tassi sulle consegnate e le soglie.
3. **Andamento**: il tasso di apertura e quello di clic giorno per giorno (per settimana o per mese nei periodi lunghi). Sotto,
   **I numeri del grafico** apre la tabella con gli stessi numeri.

Più in basso, **Campagne partite nel periodo**: una riga per campagna, il nome porta al suo report. Spunta da due a quattro
campagne e premi **Confronta le campagne spuntate**: le vedi una accanto all'altra, numero per numero. In fondo i flussi
automatici e **Perché sono usciti**, con le risposte al questionario di tutte le campagne.

La scheda **Liste e contatti** mostra come cresce una lista (o tutti i contatti) nel periodo:

![Le statistiche di una lista](immagini/manuale-uso/19o-liste.jpg)

1. Iscritti alla fine del periodo, entrati, usciti e la crescita netta.
2. Il grafico dei nuovi e degli usciti; sotto, la tabella con gli iscritti alla fine di ogni giorno. Più in basso le
   campagne mandate a quella lista nel periodo, con i loro numeri.

**Checklist delle statistiche**

- [ ] Una volta al mese guardo gli ultimi 30 giorni: il tasso di apertura scende? Le disiscrizioni salgono?
- [ ] Confronto le campagne simili per capire quale oggetto o quale giorno funziona meglio.
- [ ] Guardo la crescita delle liste principali: entrano più persone di quante ne escono?

### Il piede dell'email, la pagina per uscire e le preferenze

Ogni email ha in fondo il link **Esci dalla newsletter** e, nelle campagne nuove, **Aggiorna le tue preferenze**. Per legge
le email promozionali devono dire anche chi le manda: l'indirizzo lo scrivi una volta, in **Newsletter e form >
Impostazioni**. Finché manca, l'elenco delle campagne te lo ricorda.

![L'indirizzo dell'azienda](immagini/manuale-uso/19-indirizzo.jpg)

1. Nome e indirizzo, su due o tre righe.
2. Premi **Salva l'indirizzo**: esce in fondo a ogni campagna.

Chi preme **Esci dalla newsletter** arriva a una pagina che gli chiede di confermare (un clic sul pulsante: chi apre il link
per sbaglio non esce). Dopo, gli chiede perché: non gli interessa più, riceve troppe email, non si è mai iscritto, i
contenuti non sono adatti, altro. Le risposte le leggi in **Statistiche**, riquadro **Perché sono usciti**, e nel Report di
ogni campagna.

![La pagina dopo l'uscita, con le domande](immagini/manuale-uso/19-uscita.jpg)

Chi preme **Aggiorna le tue preferenze** sceglie da sé cosa ricevere: vede le liste che hai reso visibili, toglie la spunta
a quelle che non vuole più (non riceve più le loro campagne, e resta nelle altre), la rimette per tornare; corregge i suoi
dati; oppure esce da tutto.

![Il centro preferenze](immagini/manuale-uso/19-centro-preferenze.jpg)

Testi, liste e dati di queste due pagine si scelgono nel riquadro **Pagine di disiscrizione e preferenze**, in
Impostazioni.

![Pagine di disiscrizione e preferenze](immagini/manuale-uso/19-pagine.jpg)

1. I testi della pagina per uscire. Un campo vuoto usa il testo di partenza, scritto in grigio. `{email}` diventa
   l'indirizzo di chi legge.
2. **Fai il questionario**: spegnilo se non vuoi chiedere perché. Sotto, le domande e le risposte possibili.
3. **Le liste che il contatto vede e può scegliere**: spunta solo quelle che le persone possono scegliere da sole. Le altre
   restano nascoste.
4. **I dati che il contatto può cambiare**: nome e cognome, e gli attributi che vuoi. L'email no: chi ne vuole un'altra si
   iscrive di nuovo con quella.
5. Premi **Salva le pagine**.

**Checklist**

- [ ] L'indirizzo dell'azienda è scritto in Impostazioni.
- [ ] Ho scelto quali liste si vedono nel centro preferenze.
- [ ] Ho aperto il link **Esci dalla newsletter** di una prova e letto la pagina (senza premere il pulsante, oppure con un
      indirizzo mio).
- [ ] Ogni tanto leggo in Statistiche perché le persone escono.

### Quante email partono

I server condivisi lasciano partire un numero limitato di email ogni ora (a volte anche al giorno). Se il sito lo supera,
l'hosting blocca la posta. Il limite lo scrivi in **Newsletter e form > Impostazioni** (la linguetta accanto a Campagne
email):

- **Email al massimo ogni ora**: chiedi all'hosting il limite del tuo piano e scrivi un numero un po' più basso;
- **Email al massimo al giorno**: 0 vuol dire nessun limite.

Contano **tutte** le email del sito, non solo le campagne: conferme, avvisi dei form, flussi, prenotazioni. Sotto ogni
casella c'è scritto quante ne sono partite nell'ultima ora e nelle ultime 24 ore. Quando il limite è raggiunto le email
aspettano il giro dopo del cron: non si perdono.

### La lista dei test

Prima di mandare una campagna a tutti la provi su qualche indirizzo: la **lista dei test** sta in
**Newsletter e form > Impostazioni**.

![La lista dei test](immagini/manuale-uso/19-lista-test.jpg)

1. Scrivi gli indirizzi, uno per riga, al massimo 20. Ognuno deve essere già un contatto: se non lo è, crealo prima
   (Contatti, Crea un contatto).
2. Premi **Salva la lista dei test**.

![La prova di una campagna](immagini/manuale-uso/19-prova.jpg)

1. Nella campagna, sezione **Anteprima e prova**, riquadro **Manda una prova**: gli indirizzi della lista dei test sono già spuntati. Ognuno riceve
   l'email con il suo nome e i suoi attributi, come la riceverebbe davvero.
2. **Anche a un altro indirizzo**: per una prova in più.
3. Premi **Manda la prova**. L'oggetto comincia con [PROVA]. La prova manda l'ultima versione salvata.

### L'email di conferma dell'iscrizione

Chi si iscrive alla newsletter riceve un'email con il pulsante **Confermo l'iscrizione**: entra fra gli iscritti solo
quando lo preme. Quell'email la riscrivi nella stessa linguetta **Impostazioni**, riquadro **Email di conferma
dell'iscrizione**.

![L'email di conferma in Newsletter, Impostazioni](immagini/manuale-uso/19-email-conferma.jpg)

1. Scrivi le parti che vuoi cambiare: oggetto, riga in cima, titolo, testo, pulsante, colore, frase sotto il pulsante,
   firma, nota in fondo. Un campo vuoto usa il testo di partenza, scritto sotto il campo.
2. Nei testi puoi usare `{nome}`, `{lista}`, `{giorni}` e `{sito}` (come nei form, capitolo 18, "Cambiare l'email di
   conferma").
3. Guarda l'anteprima, premi **Manda una prova a me** e controlla l'email nella tua casella.
4. Premi **Salva l'email di conferma**.

Questi testi valgono per il modulo della newsletter del sito e sono la base per i form: un form che iscrive a una lista
con l'email di conferma usa i suoi testi, e per le parti che lasci vuote nel form usa questi.

Per tornare all'email di partenza svuota i campi e salva.

### Le automazioni

Le **automazioni** sono email (e altre azioni) che partono da sole: il benvenuto a chi si iscrive, gli auguri il giorno del
compleanno, un'email diversa a chi ha aperto e a chi no, un "ci manchi" a chi non legge più. Le trovi in **Newsletter e form >
Automazioni**. Ognuna ha:

- uno o più **inneschi**: quando una persona entra (si iscrive, entra in una lista, viene tolta da una lista, compila un form,
  apre o clicca una campagna, non apre niente da tanti giorni, si disiscrive, compie l'anniversario di una data, oppure la
  aggiungi tu a mano). Basta uno degli inneschi;
- dei **blocchi** collegati su una tela. Le **azioni**: Email, Aggiungi a una lista, Togli da una lista, Aggiorna un attributo,
  Webhook (manda i dati del contatto a un altro servizio, solo indirizzi https). Le **regole**: Attesa (almeno 1 minuto),
  Attendi un evento (aspetta che apra o clicchi, al massimo per un tempo), Sì o No, Divisione condizionale (più rami, ognuno
  con le sue condizioni come nei segmenti, più "altrimenti"), Divisione in percentuale (per esempio 50 e 50), Fine;
- uno **stato**: **Attiva** (entra chi fa una delle cose degli inneschi), **In pausa** (non entra nessuno di nuovo, chi è
  dentro prosegue), **Inattiva** (non entra nessuno e chi è dentro viene tolto).

![Crea un'automazione: da zero o da un modello](immagini/manuale-uso/19p-crea.jpg)

**Esempio: il benvenuto ai nuovi clienti.**

1. Vai in **Newsletter e form > Automazioni** e, sotto **Crea un'automazione**, premi **Usa il modello Benvenuto** (1 nella
   figura sopra; **Crea da zero** apre una tela con un'email sola). Il modello non si salva finché non premi Salva.
2. In alto scrivi il nome (per esempio "Benvenuto ai nuovi clienti") e un tag, se ti servono per ritrovarle.
3. A sinistra, scheda **Inneschi**: c'è già "Si iscrive alla newsletter". Con **+ Aggiungi un innesco** puoi aggiungerne altri
   (per esempio "Entra in una lista: Clienti").
4. Clicca il blocco **Email** sulla tela. In **Contenuto** hai tre strade:
   - **Testo semplice**: scrivi oggetto e testo lì a destra;
   - **Editor a blocchi**: premi **Salva e apri l'editor a blocchi** (lo stesso delle campagne, capitolo 20, "L'editor a
     blocchi"; con la freccia in alto torni alla tela);
   - **Da un modello**: nella tendina **Quale modello** compaiono tutti i tuoi modelli (Newsletter e form > Modelli), anche quelli
     in codice HTML e quelli non attivi, segnati. Scegline uno e premi **Salva**: l'email **richiama** il modello e lo legge
     ogni volta che parte. Se correggi il modello in Modelli, da quel momento le email che partono escono corrette, senza
     toccare l'automazione. **Oggetto** e **Testo di anteprima** lasciati vuoti valgono quelli del modello (nel campo vuoto
     leggi "dal modello: ..."); scritti qui, valgono quelli scritti qui. Se né il passo né il modello hanno un oggetto, il
     Salva te lo dice. **Apri il modello** porta all'editor del modello (a blocchi, o alla pagina del codice HTML); con la
     freccia in alto torni all'automazione. **Stacca dal modello** salva l'automazione e copia in questa email il contenuto di
     adesso del modello: da lì in poi l'email è sua e cambiare il modello non la tocca più.

   Sotto scegli **Quando parte**: appena arriva, a un'ora precisa o all'orario migliore di ogni persona.
5. Per aggiungere un passo, scegli il blocco dopo cui va, apri la scheda **Azioni** o **Regole** e clicca il pezzo (o premi
   Invio): entra sotto il blocco scelto, già collegato. Per collegare a mano, tira dal pallino di un'uscita fino al blocco.
6. Nella barra in alto metti lo **Stato** su **Attiva** e premi **Salva**. Il messaggio verde dice cosa succede adesso.

![La tela di un'automazione con i numeri di ogni passo](immagini/manuale-uso/19p-tela.jpg)

Nella figura: (1) il nome, (2) lo stato, (3) le schede Inneschi, Azioni e Regole, (4) i numeri dell'email (inviate, aperture,
clic, con i tassi), (5) quanti aspettano all'Attesa adesso e quanti ci sono passati, (6) Salva. A destra le impostazioni del
blocco scelto (qui l'email: oggetto, anteprima, mittente, contenuto e, più sotto, quando parte). Su ogni blocco leggi quanti ci sono adesso e quanti ci sono passati;
su ogni uscita quanti l'hanno presa. Sopra la tela: entrati, in corso, finiti, usciti.

**Le impostazioni** (scheda Inneschi, **Impostazioni**): **Chi ha finito può rientrare**, dopo quante ore (senza la spunta
ognuno passa una volta sola; l'anniversario rientra comunque una volta l'anno); **Esce prima della fine quando** si disiscrive
o entra in un segmento (si controlla a ogni giro, anche durante un'attesa); il **mittente** delle email (ogni email può
sceglierne uno suo). Con l'addon CRM acceso (dalla 2.51.0) c'è anche **risponde a un'email**, e nel passo Email la spunta **Manda
come email personale del commerciale assegnato**: una sequenza "da commerciale", in testo semplice, che si ferma quando la persona
risponde (capitolo 44, "Sequenze").

**Esempio: una sequenza di 11 email da scrivere una volta sola.** Hai un ebook e vuoi mandare a chi lo scarica 11 email: la
prima il giorno dopo, poi una ogni 7 giorni, alle 8.

1. In **Newsletter e form > Modelli** crea le 11 email come modelli ("Ebook 01" ... "Ebook 11"), ognuna con il suo oggetto e il
   suo testo di anteprima (**Oggetto e uso**, sotto il nome; per un modello in codice HTML, nella sua pagina).
2. Crea l'automazione con l'innesco **Entra in una lista: ebook**, poi **Attesa** 1 giorno, **Email**, **Attesa** 7 giorni,
   **Email**, e così via fino all'undicesima email.
3. In ogni blocco Email: **Contenuto > Da un modello**, il modello giusto, oggetto e anteprima vuoti, **Quando parte: a un'ora
   precisa del giorno**, alle 08:00. Sulla tela ogni blocco dice "Modello: Ebook 05".
4. Stato **Attiva** e **Salva**. Per correggere un'email da adesso in poi basta correggere il suo modello.

Con "alle 08:00" l'email parte appena arriva il suo turno fra le 8 e le 9: dopo un'attesa di 7 giorni partita da un'email delle
8:03, la successiva esce sette giorni dopo, alle 8:05 (il controllo gira ogni 5 minuti). Una ogni 7 giorni, non una ogni 8.

![Il passo Email che richiama il modello Ebook 05](immagini/manuale-uso/19p-modello.jpg)

Nella figura: (1) l'**Oggetto** vuoto, con scritto "dal modello: ..." (vale quello del modello), (2) **Da un modello**, (3)
**Quale modello**, (4) **Apri il modello**, (5) **Stacca dal modello**, (6) il blocco sulla tela con "Modello: Ebook 05".

**Se il modello non c'è più.** Se elimini un modello che un'automazione richiama, l'email di quel passo non parte (mai
un'email vuota): chi arriva lì si ferma e aspetta. Nel registro dell'automazione leggi "modello #N non trovato: email non
mandata", nella dashboard c'è un avviso con il link all'automazione, e sulla tela il blocco dice "Modello non trovato". Scegli
un altro modello nel passo e salva: chi era fermo riparte al giro dopo (entro un'ora). Un modello **inattivo** invece si manda
lo stesso: "inattivo" vuol dire solo che non compare più fra le scelte nuove.

**Errori che il Salva ti segnala**: un'email senza oggetto (né suo né del modello che richiama), una divisione in percentuale che non fa 100, un ramo senza
condizioni, un webhook che non è https o porta a questo server, un collegamento che torna indietro (un'automazione va sempre
avanti), più di 100 blocchi.

**Attività e registro.** In alto, accanto a **Tela**, la scheda **Attività e registro**: chi è dentro adesso (filtrabile per
passo), con **Togli** per toglierlo dall'automazione; **Aggiungi un contatto a mano** (serve l'innesco "Aggiunto a mano dal
pannello"); il **registro** degli ultimi 90 giorni: chi è entrato, quali email ha ricevuto, quale ramo ha preso, l'esito dei
webhook, chi è uscito e perché. Puoi cercare una persona per email.

![Attività: chi è dentro, al passo, con Togli](immagini/manuale-uso/19p-attivita.jpg)

I flussi automatici fatti prima della 2.15.0 sono diventati automazioni da soli: chi era a metà arriva in fondo con le stesse
email. Un flusso che era spento è ora **Inattiva**.

**Checklist**

- [ ] Le email partono (capitolo 25) e il cron è attivo (capitolo 26).
- [ ] Ho mandato la prova a me stesso prima di ogni campagna.
- [ ] Ogni email ha il link per uscire dalla newsletter (lo mette plumeCMS da solo).
- [ ] I limiti di email ogni ora e al giorno sono sotto quelli dell'hosting.
- [ ] Una volta al mese guardo in **Contatti** chi è in lista nera e quelli **Con 3 errori di fila**.
- [ ] Ho creato gli attributi che mi servono (città, data di nascita...) e li ho provati in una campagna di prova con
  `{{ contact.NOME_ATTRIBUTO }}`.
- [ ] Le liste stanno in cartelle con un nome chiaro; nessuna lista vuota dimenticata.
- [ ] Tolgo qualcuno dalla lista nera solo dalla sua scheda, e solo se mi ha dato di nuovo il consenso.
- [ ] Ogni automazione Attiva ha almeno un innesco, e l'ho provata aggiungendo me stesso (innesco "Aggiunto a mano") prima di
  lasciarla andare; nella scheda Attività e registro vedo la mia email passare.
- [ ] Un'automazione che non uso più è Inattiva (o eliminata), non dimenticata in pausa.
- [ ] Prima di eliminare un modello guardo **Usato in**: se lo richiama un'automazione, prima scelgo un altro modello nei suoi
  passi (o premo **Stacca dal modello**). Nella dashboard nessun avviso "richiama il modello ... che non c'è più".
- [ ] Se ho cambiato l'email di conferma: mi sono mandato la prova, e mi sono iscritto io una volta dal sito, premendo il
  pulsante dell'email vera.

---

## 21. I social e l'email del mattino

**A cosa serve.** Ogni mattina ti arriva un'email con tutto pronto per i social: cosa esce oggi sul sito, il testo per
ogni canale con il link e gli hashtag, le due immagini della misura giusta. Copi, incolli, pubblichi: cinque minuti con il
caffè, invece di mezz'ora a riscrivere la stessa cosa quattro volte. Si apre da **Social**, nel menu a sinistra.

**Esempio.** L'articolo "Chiusi per ferie" del capitolo 4 deve arrivare su LinkedIn, Facebook, Instagram e WhatsApp, e
il giorno dopo serve un promemoria.

### Una volta: le impostazioni

![Social, Impostazioni](immagini/manuale-uso/19s-impostazioni.jpg)

1. **Le email del mattino**: "Oggi sul sito" (i contenuti che escono oggi) e "Social di oggi" (i testi del calendario).
   Arrivano all'indirizzo degli avvisi di Impostazioni > Configurazione email (capitolo 25).
2. **I canali** su cui pubblichi: LinkedIn, Facebook, Instagram, WhatsApp e Telegram, Substack. Quelli spenti spariscono
   dalle email e dalle pagine.
3. **Hashtag fissi**, uno per canale: escono in fondo a ogni testo (per esempio quello del tuo marchio).
4. **Hashtag per categoria**: una riga per categoria, il nome, due punti, gli hashtag ("Avvisi: #avvisi #orari"). Un
   articolo di quella categoria li prende in più.

Sotto puoi mettere un **link in più nei testi di WhatsApp**, con la sua frase: per esempio la pagina per prenotare, che
scegli con **Scegli dal sito**.
Premi **Salva**.

### Per ogni contenuto: il riquadro Social

Nella scheda dell'articolo, sotto l'estratto, c'è il riquadro **Social**.

![Il riquadro Social della scheda](immagini/manuale-uso/19s-scheda.jpg)

1. **Testo per i social**: due o tre righe che fanno venire voglia di leggere. Va su tutti i canali; il link e gli
   hashtag li aggiunge il CMS. Le emoji vanno bene. Se lo lasci vuoto, si usa l'estratto.
2. **Un testo diverso per un canale**: si apre e ti dà tre caselle, LinkedIn, Facebook e Instagram, WhatsApp e Telegram.
   Su WhatsApp, per esempio, scrivi come scriveresti a un amico.
3. **Le due immagini**, fatte da sole dall'immagine in evidenza: 1200x630 per LinkedIn e Facebook, 1080x1350 per
   Instagram. Se cambi la foto, cambiano anche loro.

Premi **Aggiorna** (o Pubblica).

### Ogni mattina: l'email "Oggi sul sito"

Il giorno in cui esce un articolo, al giro del mattino del cron (capitolo 26), ti arriva **"Oggi sul sito tuosito.it:
1 articolo"**. Per ogni contenuto che esce quel giorno: il titolo, le due immagini con i pulsanti per scaricarle, un
riquadro per ogni canale con il testo pronto, e i pulsanti **Condividi su LinkedIn**, **Condividi su Facebook**,
**Invia su WhatsApp**, **Invia su Telegram**.

In **Social > Email del mattino** la vedi prima che parta:

![L'email del mattino, in anteprima](immagini/manuale-uso/19s-mattino.jpg)

1. Scegli il **giorno** e premi **Mostra**: vedi l'email di quel giorno, anche di un giorno futuro (gli articoli
   programmati).
2. **Mandala adesso** te la manda subito, per provarla. Al mattino parte comunque, una volta sola.

### I testi pronti, in qualunque momento

**Social > Testi dei contenuti** mostra i testi degli articoli più recenti, canale per canale, con le immagini.

![I testi da copiare](immagini/manuale-uso/19s-testi.jpg)

1. **Fai clic su un testo**: si seleziona e si copia. Lo incolli nel social.
2. I link **Condividi** aprono il social con l'indirizzo già dentro.

### Il calendario: un testo per ogni giorno

Per un articolo importante un post solo non basta. Nel **Calendario** prepari i testi dei giorni dopo: ogni mattina
arriva l'email **"Social di oggi"** con il testo di quel giorno, il link e le immagini. Per esempio una settimana di post
su un articolo lungo, un capitolo al giorno.

Premi **+ Un testo nel calendario**:

![Un testo nuovo nel calendario](immagini/manuale-uso/19s-calendario-nuovo.jpg)

1. **Giorno** in cui ti arriva.
2. **Contenuto** a cui porta il link.
3. **Titolo del giorno**: ti dice di cosa parla quel post (esce nell'oggetto dell'email).
4. I testi per **LinkedIn**, **Facebook e Instagram**, **WhatsApp e Telegram**. Quelli vuoti prendono il testo del
   riquadro Social del contenuto.

Sotto: l'**ancora**, per portare il link a un punto preciso della pagina (l'id di un titolo), e due immagini diverse da
quelle del contenuto, se le vuoi: **Immagine per LinkedIn e Facebook** e **Immagine per Instagram**. Le due immagini si
scelgono con **Scegli dai Media** (capitolo 7); vuote, il sito usa quelle fatte dall'immagine in evidenza. Premi
**Salva**.

![Il calendario](immagini/manuale-uso/19s-calendario.jpg)

Ogni riga dice se il testo è **In attesa** o **Inviato**. Un testo inviato non riparte; **Rimetti in attesa** lo fa
ripartire domattina, **Mandalo adesso a me** te lo manda subito senza toccare il calendario.

**Checklist**

- [ ] L'indirizzo degli avvisi è scritto e le email partono (capitolo 25).
- [ ] Il cron gira (capitolo 26): senza, le email del mattino non partono da sole.
- [ ] Ho scelto i canali e scritto gli hashtag fissi.
- [ ] Ogni articolo ha il suo testo per i social e un'immagine in evidenza.
- [ ] Ho guardato l'anteprima dell'email del giorno prima di dormirci sopra.

**Se qualcosa non va**

- *Stamattina non è arrivata l'email.* Quel giorno non usciva niente (allora non parte), oppure il cron non gira
  (Impostazioni > Log cron), oppure manca l'indirizzo degli avvisi. In Log cron il giro del mattino dice cosa ha fatto.
- *Le immagini per i social non ci sono.* Serve un'immagine in evidenza caricata nel sito (Media). Da un indirizzo
  esterno il CMS non può ritagliarle e usa la foto com'è.
- *Il testo di Instagram ha il link.* Instagram non rende cliccabili i link nei post: se preferisci, cancellalo prima di
  pubblicare e scrivi "link in bio".

---

## 22. I file da scaricare

**A cosa serve.** Manuali, listini, moduli, programmi: i file che offri da scaricare, con un indirizzo fisso e il conto
di quante volte sono stati scaricati (le persone sì, i robot no). Si apre da **Download**.

![Caricare un file](immagini/manuale-uso/20-carica.jpg)

1. **Scegli file**: PDF, ZIP, ePub, documenti Word, Excel, PowerPoint e LibreOffice. Accanto al pulsante compare il nome
   del file scelto.
2. **Titolo**, una riga di **Descrizione** e la **Versione**, poi **Carica**.

Sotto il modulo, **Come funzionano indirizzi, versioni e file riservati** si apre con un clic e spiega le tre cose qui
sotto. L'ultima riga del riquadro dice fino a quanto pesa un file che il tuo server accetta, per esempio **2M**.

### Se il file è troppo grande

Ogni hosting accetta file fino a un certo peso. Se scegli un file più pesante, il pannello te lo dice **subito, sotto il
pulsante Scegli file**, prima di caricarlo: "*listino.pdf pesa 12,4 MB, ma il server accetta file fino a 2 MB...*". Il
pulsante Carica non parte, così non aspetti un caricamento che il server rifiuterebbe. (Se il file arriva lo stesso al
server, per esempio da un browser vecchio, in cima alla pagina compare lo stesso messaggio in rosso.)

Hai due strade:

- **alzare il limite** (la più comoda, se carichi spesso file grandi). In cPanel:
  1. apri **MultiPHP INI Editor** (sezione Software);
  2. nella scheda **Basic Mode** scegli dalla tendina **il dominio del sito** (il limite vale per un dominio alla volta:
     se hai più siti, ripeti per ognuno);
  3. alza **upload_max_filesize** (il peso di un file) e **post_max_size** (tutto quello che parte in un invio: metti lo
     stesso numero o poco di più), per esempio **64M** e **64M**;
  4. premi **Apply** (Applica). Torna in Download: l'ultima riga del riquadro dice il limite nuovo.
  Se il tuo hosting non ha cPanel, chiedi all'assistenza di alzare `upload_max_filesize` e `post_max_size`;
- **caricarlo a mano**: metti il file nella cartella `uploads/scaricabili/` del sito con il gestore dei file
  dell'hosting. Compare da solo nell'elenco dei Download.

![L'elenco dei file](immagini/manuale-uso/20-elenco.jpg)

Ogni file ha il suo indirizzo, `/scarica/nome-del-file/`, da mettere in un pulsante o in un'email. Nelle pagine li
mostri con il widget **Download** (gruppo "Dal sito").

Se nel nome del file c'è la versione (`guida-1.2.pdf`, poi `guida-1.3.pdf`), i file diventano una **serie**:
l'indirizzo `/scarica/guida-ultima/` porta sempre al più recente. Carichi la versione nuova e i link la seguono da soli.

### I file riservati

Un file **riservato** non ha un indirizzo pubblico: nessuno lo scarica scrivendo `/scarica/...`. Lo ricevono, con un
**link personale**, solo le persone a cui lo dai: chi conferma l'email di un form (capitolo 18), i membri dell'area
riservata e chi segue un corso (capitoli 37 e 39).

![Caricare un file riservato](immagini/manuale-uso/31n-riservato.jpg)

1. **Scegli file**.
2. Il **Titolo**: è quello che legge chi lo riceve.
3. Spunta **Riservato**.
4. Premi **Carica**.

Un file già caricato diventa riservato con il pulsante **Rendi riservato** nella sua riga (e torna pubblico con **Rendi
pubblico**): il suo indirizzo pubblico smette subito di funzionare.

![Un file riservato e chi l'ha ricevuto](immagini/manuale-uso/31n-chi.jpg)

1. Il segno **Riservato** accanto al titolo.
2. **Chi l'ha ricevuto**: aprilo per vedere a chi è arrivato il link, quando, e quante volte l'ha usato.

Il link personale vale 30 giorni. Lo cambi nel riquadro **Link dei file riservati**, sotto quello di caricamento:

![Il riquadro Link dei file riservati](immagini/manuale-uso/22-giorni.jpg)

1. Scrivi i giorni in **Il link personale vale (giorni)**.
2. Premi **Salva i giorni**.

Vale per i link che partono da adesso, per tutti i file riservati; i link già mandati restano come erano. Il riquadro ha
un pulsante suo apposta: **Salva i giorni** non carica nessun file. Per caricare usa **Carica**, nel riquadro sopra. Un
link scaduto apre una pagina che spiega cosa fare.

**Checklist**

- [ ] Ogni file ha un titolo che dice cosa contiene.
- [ ] Ho provato a scaricarlo dal sito.
- [ ] I file da dare solo a chi si iscrive sono **Riservati**, e il loro indirizzo `/scarica/...` non funziona.
- [ ] Conosco il limite di peso del mio server (l'ultima riga del riquadro Carica un file) e, se serve, l'ho alzato.

**Se qualcosa non va**

- *Sotto Scegli file compare "... pesa ..., ma il server accetta file fino a ...".* Il file è più pesante del limite del
  server: alza il limite (sopra, "Se il file è troppo grande") o caricalo a mano in `uploads/scaricabili/`.
- *Ho cambiato i giorni e il file che avevo scelto non c'è.* Nelle versioni prima della 2.6.0 i giorni stavano nello
  stesso riquadro del caricamento. Ora hanno un riquadro loro: scegli di nuovo il file e premi **Carica**.

---

## 23. Farsi trovare: SEO e AEO

**A cosa serve.** Fare in modo che Google e le intelligenze artificiali capiscano di cosa parla ogni pagina e la
mostrino a chi la cerca. Molto lo fa plumeCMS da solo: la mappa del sito, i dati strutturati, i redirect quando cambi un
indirizzo. Il resto lo fai tu, contenuto per contenuto.

### In ogni contenuto

Nella scheda di ogni articolo e di ogni pagina (e nelle Impostazioni dell'editor):

- **Titolo per Google**: il titolo che esce nei risultati. Vuoto vuol dire uguale al titolo.
- **Descrizione per Google**: le due righe sotto il titolo nei risultati (fino a 160 caratteri).
- **Keyword principale**: la parola o la frase con cui vuoi essere trovato ("negozio di vasi a Bologna"). Dalla 2.35.0
  c'è anche nelle pagine, con il nome **Parola chiave principale**.
- **Controllo SEO**: un punteggio da 0 a 100 e l'elenco di cosa sistemare, in parole chiare. Si aggiorna con
  **Ricontrolla**.
- **In breve**: da 40 a 60 parole che rispondono subito alla domanda principale. Le intelligenze artificiali le
  usano volentieri.
- **Domande frequenti**: una domanda per blocco, con la risposta sotto. Diventano dati per Google.
- **Intenzione di ricerca** (dalla 2.64.0): cosa vuole chi cerca. Le scelte sono:
  - *Informativa*: vuole capire.
  - *Commerciale*: vuole confrontare prima di scegliere o comprare.
  - *Locale*: cerca qualcuno vicino.
  - *Navigazionale*: cerca proprio te.

  Il controllo ti dà un consiglio adatto. Per esempio, con l'intenzione locale ti chiede la città nel titolo, l'indirizzo e gli orari.
- **Aggiornamento importante** (dalla 2.64.0, solo per i contenuti già usciti): la spunta da mettere quando hai cambiato davvero il
  contenuto. Sotto il titolo dell'articolo compare "Aggiornato il" con la data di oggi.

### Il controllo del testo

Dalla 2.64.0 il controllo vale per qualunque pagina, anche corta. Non chiede un numero fisso di parole né una percentuale di parola
chiave. Guarda queste cose:

- **Parola chiave nel titolo per Google e nelle prime righe del testo**. Nella descrizione, nell'indirizzo e in un sottotitolo è solo
  un consiglio. Se la ripeti troppo, ti avvisa.
- **Leggibilità**, con l'indice Gulpease (da 0 a 100, fatto per l'italiano). Sopra 60 il testo si legge bene. Sotto 40 è da
  semplificare: frasi più corte, parole più comuni.
- **Lunghezza rispetto alle altre pagine del sito**. Un articolo molto più corto degli altri tuoi articoli esce giallo o rosso; una
  pagina dei servizi corta come le altre va bene.
- Il resto come prima: titolo e descrizione della lunghezza giusta, immagine con il testo alternativo, link ad altre pagine del sito,
  paragrafi non troppo lunghi, In breve e domande frequenti.
- **Citabilità** (dalla 2.65.0): tre consigli per farsi citare dalle intelligenze artificiali. Sono solo consigli, il punteggio non
  cambia.
  - I **sottotitoli a domanda** ("Quanto costa un idraulico?") hanno subito sotto la risposta breve, in 40-60 parole. Poi si
    approfondisce. Il widget **Risposta** dell'editor ha già questa forma.
  - Nelle prime righe c'è una **definizione** della parola chiave ("Il rinvaso è...").
  - Nei testi lunghi c'è almeno un **elenco o una tabella** (passi, caratteristiche, un confronto).

**Se preferisci le regole di prima** (almeno 1000 parole, 3500 per un pillar, parola chiave all'1,8% del testo), vai in **SEO e AEO >
Schema e AEO**, riquadro **Controllo del testo**. Accendi **Usa le regole delle 1000 parole e dell'1,8%** e premi **Salva il controllo del testo**. Il
controllo torna identico a quello delle versioni fino alla 2.63.0. Spegnilo per tornare al controllo nuovo.

### La linguetta SEO nell'editor

**A cosa serve.** Vedere come esce la pagina su Google mentre la costruisci, senza uscire dall'editor. Per articoli e pagine,
accanto a Elementi e Navigatore, c'è la linguetta **SEO**.

![La linguetta SEO nell'editor](immagini/manuale-uso/23-linguetta-seo.jpg)

1. **L'anteprima di Google**: titolo, indirizzo e descrizione come li vede chi cerca. Con **Telefono** la vedi stretta come sul
   cellulare. Cambia subito, mentre scrivi.
2. **Titolo e descrizione per Google**, con il conto dei caratteri e la misura giusta accanto.
3. **Parola chiave principale**, **Intenzione di ricerca**, **In breve** e **Domande frequenti**. Per le domande: una riga con la
   domanda, sotto la risposta, una riga vuota fra una domanda e l'altra. Premi **Salva i dati per Google**.
4. **Il controllo**: il punteggio, cosa è a posto e cosa no, e i link ad altre pagine del sito da mettere nel testo.

Quando premi **Pubblica** e manca qualcosa (il titolo per Google troppo corto o troppo lungo, la descrizione, l'immagine), si apre la
finestra **Ti manca 1 cosa** o **Ti mancano 2 cose**. Ha due pulsanti:
- **Sistema adesso**: ti porta sul campo da riempire;
- **Pubblica lo stesso**: pubblica senza cambiare niente.

Se non manca niente, compare la solita domanda di conferma.

### La data di modifica e "Aggiornato il"

Google vuole sapere quando una pagina è cambiata davvero. Dalla 2.64.0 la data che il sito gli dà (nei dati per Google e nella mappa
del sito) cambia **solo quando cambi la sostanza**: il titolo, il testo, In breve o le domande frequenti.

Non la cambiano:
- la descrizione o il titolo per Google;
- l'immagine, la categoria, l'autore;
- un colore o un margine nell'editor;
- salvare o pubblicare di nuovo senza toccare il testo.

Così una pagina non sembra nuova ogni volta che la apri.

**"Aggiornato il"** sotto il titolo di un articolo è un'altra cosa: compare solo se lo chiedi tu. Nella scheda metti la spunta
**Aggiornamento importante** e salva, oppure nella linguetta SEO premi **Segna come aggiornamento importante**. Usalo quando hai
riscritto una parte, aggiunto dati nuovi o corretto un errore, non per un refuso. La data di uscita resta quella di prima.

- [ ] Ho messo la spunta solo sui contenuti cambiati davvero.

### Il file per le intelligenze artificiali (llms.txt)

All'indirizzo `/llms.txt` il sito dice alle intelligenze artificiali cosa contiene, in un testo semplice. Lo compone da solo:

- in testa il nome del sito e la **descrizione generale** (SEO e AEO, scheda Globale SEO; se è vuota, quella di Impostazioni);
- la sezione **Pagine**, con la home per prima e, accanto a ogni pagina, il suo **In breve** (o la descrizione per Google);
- gli articoli, le guide, il glossario e il feed, solo se ci sono.

Le pagine nascoste a Google, le bozze e quelle nel cestino non ci sono mai. Se preferisci scriverlo tu, in **SEO e AEO >
Schema e AEO**, riquadro llms.txt e llms-full.txt, il tuo testo prende il posto di quello calcolato; svuota il riquadro per tornare a quello
automatico.

- [ ] Apri `/llms.txt` del tuo sito: ci sono le pagine importanti, ognuna con due righe che dicono cosa contiene.

**llms-full.txt** (all'indirizzo `/llms-full.txt`) contiene i testi interi. Dalla 2.65.0 ci sono anche la home, le pagine dei servizi,
dei prezzi e delle domande frequenti, e le sedi con indirizzo, telefono e orari, non solo gli articoli.

**Ogni pagina anche in testo semplice** (dalla 2.65.0). Aggiungi `?formato=md` all'indirizzo di una pagina o di un articolo, per
esempio `https://tuosito.it/servizi/?formato=md`. Esce la stessa pagina senza menu, colori e foto: il titolo, l'In breve, il testo, le
domande frequenti e in fondo l'indirizzo e la data. È il formato che le intelligenze artificiali leggono meglio. Il sito lo annuncia da
solo nella testa di ogni pagina; Google continua a mostrare la pagina normale.

- Le bozze, le pagine nascoste a Google e quelle "solo per i membri" non hanno la versione in testo semplice.
- Per spegnerla: **SEO e AEO > Schema e AEO**, riquadro llms.txt e llms-full.txt, togli la spunta **Versione in testo semplice di
  ogni pagina** e premi **Salva**.

**In breve anche nelle pagine fatte con l'editor** (dalla 2.65.0). Nelle pagine scritte nella scheda, l'In breve compare sotto il
titolo. Nelle pagine fatte con l'editor visuale compare solo se lo accendi: **SEO e AEO > Schema e AEO**, riquadro dell'AEO, spunta
**Mostra "In breve" anche nelle pagine fatte con l'editor** e salva. Il riquadro esce subito dopo l'apertura. Spento (di partenza) le pagine restano come sono.

- [ ] Apri una pagina importante con `?formato=md`: il testo si legge tutto, nell'ordine giusto.

### Il pannello SEO e AEO

![La panoramica SEO](immagini/manuale-uso/21-panoramica.jpg)

**Panoramica** mette in fila tutti i contenuti pubblicati con il loro punteggio: parti dai rossi. Le altre schede
collegano Google Search Console e IndexNow, controllano copertura e prestazioni, tengono le impostazioni globali e i
dati strutturati.

### Collegare Google Search Console

In **SEO e AEO > Motori di ricerca** il riquadro **Google: service account per Search Console** collega il pannello a
Search Console, così le schede Copertura e Prestazioni mostrano i dati di Google.

![Il riquadro del service account](immagini/manuale-uso/23-service-account.jpg)

1. Finché il collegamento non c'è, il riquadro **Come si collega, passo per passo** è aperto: sei passi da fare in Google
   Cloud e in Search Console, con i link alle pagine giuste.
2. Al passo 4 incolli il contenuto del file JSON nella casella **Chiave JSON del service account** e premi **Salva la
   chiave**.
3. Il riquadro mostra l'email del service account: aggiungila fra gli utenti di Search Console (passo 5) e premi **Prova
   il collegamento**.

Dopo, il riquadro dei passi si chiude in una riga, **Rifai il collegamento o sostituisci la chiave**: si apre con un clic
se un giorno devi cambiare la chiave. Sotto, **La proprietà da leggere** dice quale proprietà di Search Console usare.

### Cosa ti porta Google: Prestazioni e opportunità

![La pagina Prestazioni con i periodi a confronto](immagini/manuale-uso/23-prestazioni.jpg)

**A cosa serve.** Sapere quante persone arrivano da Google, con quali ricerche, e che cosa conviene sistemare. Dalla 2.66.0
**SEO e AEO > Prestazioni** legge Search Console (serve il collegamento del paragrafo sopra).

1. In alto scegli il periodo: **Ultimi 7 giorni**, **Ultimi 28 giorni**, **Ultimi 3 mesi** o **Ultimi 16 mesi**. Clic,
   impressioni, CTR (quanti cliccano su cento che vedono il sito) e posizione media escono con accanto la differenza rispetto al
   periodo uguale subito prima: verde se va meglio, rosso se va peggio.
2. Sotto, **Opportunità: cosa conviene sistemare**. Tre tipi di consiglio:
   - una ricerca per cui sei fra la quinta e la ventesima posizione con molte persone che la fanno: "riscrivi il titolo per Google
     e la descrizione usando la ricerca"; se la ricerca è una domanda, "aggiungi una domanda frequente con una risposta breve";
   - una ricerca per cui sei in prima pagina ma cliccano poco: titolo e descrizione vanno resi più chiari;
   - una pagina che ha perso almeno il 30% dei clic: rileggila, aggiorna date e dati.

   Accanto a ogni voce c'è il link alla scheda della pagina.
3. In fondo, **Storico**: clic e impressioni mese per mese. Il sito li salva da solo ogni giorno, quindi restano anche dopo i 16
   mesi che Google tiene. **Aggiorna lo storico adesso** lo fa subito.

**Rileggi adesso da Search Console** riprende i dati senza aspettare: di solito il pannello li tiene un'ora.

**Nella scheda di ogni pagina.** Nella scheda di una pagina o di un articolo pubblicato, a destra, il riquadro **Su Google**: clic,
impressioni, CTR e posizione degli ultimi 28 giorni rispetto ai 28 prima, e le dieci ricerche che portano lì. Lo vede solo
l'amministratore.

- [ ] Una volta al mese ho guardato le Opportunità e sistemato le prime tre.
- [ ] Le pagine che perdono clic sono state rilette.

### Bing Webmaster Tools

Bing passa i suoi dati anche ad altri motori e assistenti. Dalla 2.66.0, in **SEO e AEO > Motori di ricerca**, il riquadro
**Bing Webmaster Tools**:

1. In Bing Webmaster Tools aggiungi il sito (il modo più semplice: importalo da Search Console). Poi apri **Impostazioni**,
   **Accesso API**, e copia la **chiave API**.
2. Incollala in **Chiave API di Bing** e premi **Salva la chiave**. Si salva cifrata e non si rivede più.
3. Premi **Prova la chiave**: "La chiave funziona e il sito è verificato in Bing". Se il sito non è verificato, la frase dice
   cosa fare.
4. Premi **Manda la sitemap**.

Sotto escono clic, impressioni e le ricerche da Bing degli ultimi 28 giorni. **Togli la chiave** scollega Bing.

### L'immagine per i social

Quando qualcuno condivide una pagina su Facebook, WhatsApp, LinkedIn o X, esce un'anteprima con una foto. Per gli
articoli è l'immagine in evidenza; per tutte le altre pagine è l'**immagine social predefinita**, in **SEO e AEO >
Globale SEO**.

La misura giusta è **1200 x 630 pixel**, in **JPG o PNG** (le SVG i social non le mostrano), con logo e scritte al
centro: i bordi a volte si tagliano. Preparala sul computer. Poi:

![La casella dell'immagine social](immagini/manuale-uso/31n-immagine-social.jpg)

1. Premi **Scegli dai Media**. Scrivi una parte del nome nella ricerca e fai clic sull'immagine; se non l'hai ancora
   caricata, premi **Carica un'immagine** nella stessa finestra (capitolo 7).
2. L'indirizzo entra da solo nella casella e a sinistra compare la miniatura. Premi **Salva titoli e meta**, in fondo al
   riquadro.

Anche in **SEO e AEO > Schema e AEO** il **Logo** e l'**Immagine** dell'organizzazione e la **Foto** della persona si
scelgono con **Scegli dai Media**, come l'immagine social.

Il sito manda ai social l'indirizzo intero dell'immagine, con le misure: l'anteprima esce giusta già la prima volta.

### La tabella SEO

**A cosa serve.** Vedere in un colpo solo titoli e descrizioni di tutto il sito e sistemarli lì, senza aprire ogni pagina.
In **SEO e AEO > Tabella SEO** c'è una riga per ogni articolo e ogni pagina (anche le bozze, con lo stato scritto accanto).

![La Tabella SEO](immagini/manuale-uso/23-tabella.jpg)

1. **Cerca** restringe alle righe con quella parola nel titolo o nell'indirizzo; la tendina **Tipo** lascia solo articoli o
   solo pagine; **Ordina per** parte dal semaforo (prima i problemi), oppure titolo o tipo.
2. **Solo i contenuti con problemi** nasconde le righe già a posto: così lavori solo su quelle da sistemare.
3. **Titolo per Google**: la casella mostra il titolo che esce nei risultati. Vuota, il sito usa il titolo con il formato di
   Globale SEO (lo leggi in grigio nella casella stessa). Scrivine uno migliore e premi Invio, o esci dalla casella: si
   salva da solo, "Salvato" compare sotto e il semaforo si aggiorna subito.
4. **Descrizione per Google**: le due righe sotto il titolo nei risultati. Stessa cosa: scrivi ed esci dalla casella.
5. Il **semaforo** sopra ogni casella dice come sta, con il colore e con le parole: verde a posto (titolo da 30 a 60
   caratteri, descrizione da 70 a 160); giallo da migliorare (troppo corto o troppo lungo); rosso da sistemare (manca, il
   titolo supera i 70 caratteri e Google lo taglia, oppure è **uguale** a quello di un altro contenuto: Google non sa quale
   mostrare). Quando correggi un doppione, anche l'altra riga cambia colore.

Le altre colonne: **Robots** (index o noindex, quello che vale davvero sul sito) e **Immagini senza alt**, il numero di foto
di quel contenuto senza testo alternativo, con il link a Media > Dati delle immagini (capitolo 7). I tre numeri in alto dicono quanti
contenuti ci sono, quanti hanno qualcosa da sistemare e quante immagini senza alt.

Quello che scrivi qui è lo stesso che scriveresti nella scheda o nelle Impostazioni dell'editor: la pagina resta com'è, cambia
solo quello che Google legge, e in Versioni trovi la revisione. Anche un redattore può usare la tabella (vede solo questa
voce del gruppo SEO e AEO). Per il resto del controllo SEO (keyword, In breve, domande frequenti) apri la scheda del contenuto.

**Checklist della tabella**

- [ ] Nessuna riga rossa: ogni contenuto ha titolo e descrizione, e nessun doppione.
- [ ] I titoli stanno fra 30 e 60 caratteri, le descrizioni fra 70 e 160.
- [ ] La colonna "Immagini senza alt" è a 0 sulle pagine importanti.

#### Da aggiornare e contenuti in concorrenza

Dalla 2.64.0 in alto ci sono altri due numeri: quanti contenuti sono **da aggiornare** e quante **coppie si fanno concorrenza**. La
tendina **Mostra** li lascia da soli: Da aggiornare, Stessa parola chiave, Testo molto simile. Sotto ogni riga c'è il motivo.

Un contenuto è **da aggiornare** in tre casi:
- non è cambiato da più di 12 mesi;
- nel titolo c'è un anno passato ("Le novità del 2024");
- con Search Console collegata, prende da Google il 30% di clic in meno rispetto alle quattro settimane prima.

Due contenuti **si fanno concorrenza** in due casi:
- hanno la stessa parola chiave;
- hanno quasi lo stesso testo.

Google non sa quale mostrare e spesso li mette tutti e due più in basso. Le coppie stanno in fondo alla pagina, in **Contenuti che si
fanno concorrenza**.

![Le coppie che si fanno concorrenza](immagini/manuale-uso/23-concorrenza.jpg)

1. **Tieni «...»** (solo l'amministratore) unisce i due. Quello che non tieni va nel cestino. Chi apre il suo indirizzo arriva
   all'altro: il redirect 301 parte da solo. Prima, se nel testo che togli c'è qualcosa di buono, copialo nell'altro.
2. **Cambia parola chiave** dà al secondo contenuto una parola chiave sua. Scrivila e premi il pulsante: la coppia sparisce.
3. **Collega** apre il primo contenuto nell'editor. Metti un link verso il secondo: così Google capisce quale dei due è quello
   principale.

- [ ] Nessuna coppia con la stessa parola chiave.
- [ ] I contenuti da aggiornare più visitati li ho ripresi in mano.

### I link interni suggeriti

**A cosa serve.** Google capisce meglio un sito dove le pagine si collegano fra loro, e chi legge trova la pagina giusta
con un clic. Il controllo SEO ora ti dice **quali** pagine collegare: "questo articolo parla di X, hai tre pagine su X,
collegale".

**Esempio.** Stai scrivendo l'articolo "Come scegliere un vaso in terracotta", con la keyword "vaso in terracotta", e nel
sito ci sono già la pagina "Vasi in terracotta per il giardino" e "La nostra terracotta: come nasce un vaso".

![Il riquadro Collega nelle Impostazioni dell'editor](immagini/manuale-uso/23-collega.jpg)

1. Nell'editor premi **Impostazioni**: sotto i campi c'è il controllo SEO. La riga **Collegamenti interni** dice "0 nel
   testo; 2 pagine parlano di «vaso in terracotta», collegale", e sotto il riquadro **Collega** elenca le pagine, con
   l'indirizzo.
2. **Copia il link** mette l'indirizzo negli appunti (il pulsante dice "Copiato"): incollalo nel pulsante link del widget
   Testo, dove vuoi tu nel discorso.
3. Oppure, più veloce: chiudi la finestra, fai clic sul widget **Testo** dove vuoi il link, riapri Impostazioni e premi
   **Inserisci nel Testo selezionato**: in fondo a quel testo compare un paragrafo con il link e il titolo della pagina (poi
   lo sposti o lo riscrivi come preferisci). La riga diventa verde: "1 nel testo; 1 già collegata". Ricordati di salvare.

I suggerimenti arrivano dalla keyword e dalle parole del titolo, cercate nei titoli, nelle keyword, nei riassunti e negli
indirizzi dei contenuti pubblicati (al massimo cinque; mai l'articolo stesso, le bozze o le pagine riservate ai membri). Le
pagine già collegate non si ripropongono. Lo stesso riquadro, con Copia il link, sta nella scheda classica, sotto il
Controllo SEO (premi Ricontrolla dopo aver scritto la keyword).

### Dati per Google in più: prodotto, how-to, video, programma

**A cosa serve.** Google mostra un risultato più ricco quando sa che una pagina è un prodotto (con prezzo e
disponibilità), una guida a passi o un video. Nella scheda di ogni articolo e pagina, riquadro **SEO e Google**, la tendina
**Dati per Google in più** glielo dice. "Nessuno" (il valore di partenza) lascia la pagina com'è.

![Dati per Google in più: Prodotto](immagini/manuale-uso/23-schema.jpg)

1. Apri la scheda del contenuto (Pagine o Articoli, poi il titolo) e nel riquadro SEO e Google scegli nella tendina
   **Prodotto**, **How-to**, **Video** oppure **Programma**: compaiono i suoi campi.
2. **Prodotto**: il nome, il prezzo (24,90), la valuta (EUR), la disponibilità (Disponibile, Esaurito, In prenotazione,
   Ultimi pezzi), e se vuoi il codice, la marca e una foto (vuota, usa l'immagine in evidenza). La descrizione è quella per
   Google della pagina.
3. **How-to**: il nome della guida ("Come rinvasare una pianta"), il tempo totale in minuti e i **passi**, uno per riga
   con il nome e sotto cosa si fa; **Aggiungi un passo** ne mette un altro, **Togli** lo leva (fino a venti).
4. **Video**: il nome, la descrizione, la **miniatura** (un'immagine, obbligatoria), la data di caricamento, l'indirizzo del
   file video (un video caricato nei Media, oppure un indirizzo https) o quello dell'incorporo, la durata (1:30).
5. **Programma** (dalla 2.35.0, per la pagina che presenta un software da scaricare o da usare): il nome, la versione
   (2.1.0; chi usa il Download può scrivere `{versione:<nome della serie>}` e la versione si aggiorna da sola), la categoria
   (Applicazione web, Per il lavoro, Per sviluppatori...), dove funziona ("Windows e macOS"), il prezzo (0 se è gratuito) e
   la valuta, e se vuoi l'indirizzo della licenza, quello per scaricarlo e cosa serve per usarlo. Le stelle delle recensioni
   non si scrivono: Google le vuole solo vere.
6. Premi **Aggiorna**. Se un campo non va (un prezzo scritto male, un indirizzo che non comincia con https), il messaggio
   rosso dice quale: la pagina si salva lo stesso, i dati in più no, finché non lo correggi.

Per vedere cosa riceve Google: **SEO e AEO > Schema e AEO**, Anteprima del JSON-LD di un indirizzo: ci trovi il nodo
Product, HowTo, VideoObject o SoftwareApplication, e la pagina che lo indica come suo contenuto principale.

Le schede dei prodotti della **Vetrina** (capitolo 35) dicono già a Google prezzo, disponibilità e codice: lì non devi fare
niente.

**Checklist dei dati in più**

- [ ] Ogni pagina di un prodotto, di una guida, di un video o di un programma ha il suo tipo scelto nella tendina.
- [ ] Il video ha la miniatura e la data (senza, Google non lo prende).
- [ ] L'anteprima del JSON-LD mostra il nodo senza avvisi.

### Le immagini e Google

Le foto aiutano a farsi trovare anche su Google Immagini. Tre cose contano, tutte nella **scheda dell'immagine** in Media
(capitolo 7):

1. il **testo alternativo**, per ogni foto usata nelle pagine (Media > Dati delle immagini, filtro Senza alt, le trova tutte);
2. **titolo, didascalia e descrizione** della foto principale di ogni pagina (l'immagine in evidenza, o la foto
   dell'Apertura): finiscono nei dati per Google della pagina;
3. **autore e licenza**: con quelli Google può mostrare accanto alla foto "Dettagli della licenza" e il nome di chi l'ha
   scattata.

Puoi controllarlo in **SEO e AEO > Schema e AEO**, Anteprima del JSON-LD di un indirizzo: la pagina ha
`primaryImageOfPage` con i dati della foto. La sitemap delle immagini resta com'è: Google ne legge solo l'indirizzo.

**Checklist delle immagini**

- [ ] Media > Dati delle immagini, filtro Senza alt: niente nel riquadro "Nelle pagine".
- [ ] La foto principale della home e dei servizi ha titolo, descrizione e, se non è tua, autore e licenza.
- [ ] Il filtro Pesanti è vuoto.

### Le sedi e la SEO geografica

**A cosa serve.** Chi cerca "idraulico a Bologna" o "ristorante a Imola" trova le attività che dicono a Google dove stanno:
indirizzo, coordinate, orari, telefono, zona servita e il tipo di attività. In **SEO e AEO > Sedi** scrivi le sedi della tua
attività (anche una sola: serve lo stesso) e da quel momento **ogni pagina del sito** le dichiara nei dati per Google, senza
che tu debba toccare le pagine. In più ogni sede può avere la sua pagina nel sito, e i widget Sedi, Dati dell'attività,
Mappa, Orari di apertura e Barra contatti leggono i dati da lì: li scrivi una volta sola.

**Esempio.** Un ristorante con due sedi, a Bologna e a Imola.

![Il modulo della sede](immagini/manuale-uso/23-sedi-modulo.jpg)

1. Apri **SEO e AEO > Sedi** e, nel riquadro **Nuova sede**, scrivi il **Nome della sede**: "Sede di Bologna". Con una
   sede sola va bene anche il nome dell'attività.
2. Scegli il **Tipo di attività** dall'elenco: "Ristorante, trattoria o pizzeria". Sono le categorie che Google
   riconosce. Se la tua non c'è, scegli l'ultima voce, **Altro, lo scrivo io**, e scrivi che attività è nella casella che
   compare ("centro di meditazione"): si salva con la prima lettera maiuscola, "Centro di meditazione".
3. Compila **Dove sta**: via e numero, CAP, **Città** (obbligatoria: va nei titoli e a Google), provincia.
4. Premi **Cerca sulla mappa**: il sito chiede le coordinate dell'indirizzo al servizio delle mappe (dal server: il tuo
   browser non parla con nessuno) e le scrive nei due campi.

![Le coordinate e la mini mappa](immagini/manuale-uso/23-sedi-mappa.jpg)

5. Sotto compare una **mini mappa** con il segnaposto. Se il punto non è giusto, fai clic sulla mappa dove sta la sede:
   latitudine e longitudine si aggiornano da sole. Con **+** e **-** cambi lo zoom. Se la ricerca non trova niente,
   puoi scrivere le coordinate a mano (le trovi su qualunque mappa online, con il clic destro sul punto).
6. Compila **Contatti e prezzi**: telefono con il prefisso, email, fascia di prezzo, e la **Zona servita**: i comuni o
   le province dove lavori, uno per riga ("Bologna", "Casalecchio di Reno", "Provincia di Bologna"). Google la legge
   come l'area che servi.
7. Scrivi gli **Orari di apertura**, giorno per giorno, come nel widget Orari ("9:00-13:00, 15:00-19:00", "Chiuso"), e
   le ferie ("2026-12-24 - 2026-12-26: Natale").
8. In **Google, foto e pagina** incolla il link alla **scheda Google** e il link **"lascia una recensione"** del tuo
   Profilo dell'attività (solo indirizzi https di google.com, g.page o maps.app.goo.gl: altri non si accettano), scegli
   una **foto** dai Media e lascia accesa la casella **Crea la pagina della sede**.
9. Premi **Salva la sede**. Il messaggio verde dice che la sede è salvata e che la sua pagina è pronta:
   `/sede-di-bologna/`, pubblicata, con l'apertura, i dati dell'attività, la mappa, gli orari, la descrizione e la barra
   dei contatti, tutti letti dalla sede. La cambi con l'editor quando vuoi, da Pagine.
10. Ripeti per "Sede di Imola". Nell'elenco in alto vedi le due sedi con **Modifica**, **Rendi principale** ed
    **Elimina**. La **sede principale** è una sola: dà la città ai titoli e ai widget che leggono "la sede principale".

![L'elenco delle sedi](immagini/manuale-uso/23-sedi-elenco.jpg)

**Le sedi sul sito.** Nell'editor trovi due widget nuovi nel gruppo Dal sito: **Sedi** mostra le sedi in schede (tutte,
oppure solo quelle che scegli), in griglia o in elenco, con nome, tipo, indirizzo, telefono da chiamare con un tocco,
email, "Aperto ora" o "Chiuso", i pulsanti **Come arrivare**, **Lascia una recensione su Google** (solo se hai messo il
link) e **La sede** (solo se la pagina c'è), e a scelta una mappa in ogni scheda; **Dati dell'attività** mostra una sede
sola, in colonna o in riga, con gli interruttori su cosa mostrare: va bene nel footer e nella pagina Contatti. I widget
**Mappa**, **Orari di apertura** e **Barra contatti** hanno la tendina **Dati dalla sede**: scegli una sede e prendono da
lei indirizzo, coordinate, orari, telefono ed email; con "Nessuna" usano i campi di sempre. Nel sito su misura la città
che hai scritto nell'installatore è già una sede, e la mappa dei Contatti legge da lì.

**I titoli con la città.** In **Globale SEO** il formato dei titoli accetta anche `%citta%`, la città della sede
principale: "%titolo% %sep% %citta% %sep% %sito%" dà "Chi siamo - Bologna - Studio Prova". Senza sedi `%citta%` sparisce con
il suo separatore.

**Cosa Google accetta e cosa no.** Google legge le sue categorie (le voci dell'elenco): un tipo scritto a mano arriva come
attività generica, con il tuo testo nella descrizione; sul sito esce come l'hai scritto. Le coordinate devono essere numeri
veri: latitudine fra -90 e 90, longitudine fra -180 e 180. I link di Google solo https e solo dei suoi domini. Le
recensioni restano su Google: il sito mostra il pulsante per lasciarne una, ma nessuna stella e nessun voto, perché Google
non accetta le stelle che un'attività pubblica di sé. Se elimini una sede, la sua pagina resta nel sito: se non la vuoi più,
cestinala da Pagine. Per vedere i dati che Google legge: **Schema e AEO > Anteprima del JSON-LD di un indirizzo** (nella
pagina di una sede la sua scheda è la `mainEntity`).

**Checklist delle sedi**

- [ ] Ogni sede ha città, indirizzo e coordinate (cercate dalla mappa o scritte a mano).
- [ ] Il tipo di attività è una voce dell'elenco, oppure "Altro" con il testo scritto.
- [ ] Orari e zona servita sono compilati: entrano nei dati per Google.
- [ ] La sede principale è quella giusta (dà la città ai titoli).
- [ ] La pagina di ogni sede c'è e la Mappa, gli Orari e la Barra contatti del sito leggono "dalla sede".

### Gli stessi dati dappertutto

![Gli stessi dati dappertutto, dalla pagina Sedi](immagini/manuale-uso/23-nap.jpg)

**A cosa serve.** Google si fida di più di un'attività quando nome, indirizzo e telefono sono uguali in ogni punto. Se un giorno
cambi numero, è facile che resti quello vecchio in un widget o nei dati per Google. Dalla 2.66.0, in **SEO e AEO > Sedi**, il
riquadro **Gli stessi dati dappertutto** confronta la sede principale con:

- telefono, email e indirizzo dei dati per Google (**Schema e AEO**, Organizzazione);
- i widget **Mappa**, **Orari di apertura** e **Barra contatti** con i dati scritti a mano, in pagine, articoli, testata e piede.

Il riquadro dice "Tutto uguale", oppure elenca i dati diversi: dove sono, cosa c'è scritto e cosa c'è nella sede.

1. Premi **Usa i dati della sede dappertutto** e conferma: quei widget passano a "Dati dalla sede: la sede principale" e i dati
   per Google prendono telefono, email e indirizzo della sede.
2. Se non ti piace il risultato, **Torna come prima** rimette tutto com'era.

Da quel momento basta cambiare il numero nella sede: cambia dappertutto.

- [ ] Il riquadro dice "Tutto uguale".

### Le pagine per zona

**A cosa serve.** Chi cerca "idraulico a Casalecchio di Reno" trova chi ha una pagina che parla proprio di quello: il servizio in
quella zona. È dove la SEO locale si vince. In **SEO e AEO > Zone** scrivi un servizio e le zone che servi e plumeCMS crea una
pagina per ogni zona, **in bozza**: "Idraulico a Bologna", "Idraulico a Casalecchio di Reno", "Idraulico a Provincia di Bologna".
Ogni bozza nasce già con l'apertura, i dati della sede, la barra dei contatti e il widget **Altre zone** (che rimanda alle altre
zone pubblicate dello stesso servizio), e con **tre riquadri da scrivere a mano**: cosa fai in quella zona, un caso vero, come si
arriva. Finché un riquadro ha ancora il segnaposto `[DA SCRIVERE]`, la pagina **non si pubblica**, da nessuna parte del pannello.
Il motivo: dieci pagine uguali con solo il nome del comune cambiato Google le ignora (e a volte le penalizza); dieci pagine con
tre frasi vere ciascuna, no.

**Esempio.** Un idraulico con la sede a Bologna, che lavora anche a Casalecchio di Reno e in provincia.

![Il generatore delle pagine per zona](immagini/manuale-uso/23-zone-modulo.jpg)

1. Apri **SEO e AEO > Zone** e, nel riquadro **Crea le pagine per zona**, scrivi il **Servizio** come lo cercherebbe un cliente:
   "Idraulico".
2. In **Pagina del servizio** scegli la pagina del sito che racconta il servizio ("Servizi"): entra nelle briciole che Google legge
   (Home, Servizi, la zona). Se non c'è, lascia "Nessuna".
3. Le **Zone** sono già scritte: sono le zone servite delle tue sedi (capitolo sopra). Aggiungi o togli righe, una zona per riga,
   al massimo 100 per giro. In tutto puoi averne quante vuoi: per 450 comuni fai cinque giri (100, 100, 100, 100, 50).
4. Scegli la **Sede di riferimento**: la sede che serve queste zone (con una sede sola è già scelta). I widget Dati dell'attività
   e Barra contatti delle pagine leggono da lei, e per Google è lei che fa il servizio in quella zona.
5. Guarda i due modelli: il **titolo** "%servizio% a %zona%" diventa "Idraulico a Bologna" (e l'indirizzo
   `/idraulico-a-bologna/`), la **descrizione per Google** allo stesso modo. Cambiali se vuoi, tenendo `%servizio%` e `%zona%`.
   Premi **Crea le bozze**. Su un hosting lento un giro lungo si fa a pezzi: compare "Sto creando le bozze a pezzi" con quante
   zone sono fatte e quante restano, e la pagina continua da sola. Non chiuderla finché non compare il messaggio verde.

![L'elenco delle pagine per zona](immagini/manuale-uso/23-zone-elenco.jpg)

6. Il messaggio verde dice le bozze create. In cima all'elenco ci sono i numeri: quante pagine per zona in tutto, quante pubblicate e
   quante bozze hanno ancora riquadri da scrivere. Ogni pagina ha lo stato (**Bozza**) e "riquadri da scrivere: 3". L'elenco mostra 50
   pagine alla volta: sotto ci sono **Pagina successiva** e **Pagina precedente**. Per trovarne una scrivi il comune (o il servizio)
   nella casella **Cerca** e premi **Cerca**; con più servizi c'è anche la tendina **Servizio**. **Mostra tutte** toglie la ricerca.
   Premi **Apri nell'editor** su "Idraulico a Casalecchio di Reno".

![La bozza nell'editor](immagini/manuale-uso/23-zone-editor.jpg)

7. Nella pagina trovi tre riquadri con il segnaposto `[DA SCRIVERE]` e, sotto ognuno, una riga di aiuto. Fai clic sul testo,
   scrivi al posto del segnaposto e cancella la riga di aiuto: in **Cosa facciamo a Casalecchio di Reno** due o tre frasi concrete
   (quali interventi, per chi, in quanto tempo); in **Un caso vero** un lavoro fatto davvero lì; in **Come si arriva** da quale sede
   partite e quanto ci mettete. Se premi **Pubblica** prima di aver finito, l'editor te lo dice: "Questa pagina per zona ha ancora
   3 riquadri da scrivere: compilali, poi pubblica", e la pagina resta bozza (la bozza si salva sempre).
8. Scritti i tre riquadri, premi **Pubblica**. La pagina esce sul sito, entra nella sitemap e il widget **Altre zone** delle altre
   pagine dello stesso servizio la elenca (solo le pagine pubblicate: le bozze no).
9. Ripeti per le altre zone. Nell'elenco di **Zone** le pagine finite hanno la spunta "pronta". Se un giorno vuoi una pagina fuori
   dal registro (resta nel sito com'è), **Togli dal registro**; se la vuoi via del tutto, cestinala da Pagine: sparisce da sola
   dal registro.

**Con tante zone: Quante mostrarne.** Il widget **Altre zone** di partenza elenca tutte le altre pagine pubblicate dello stesso
servizio. Con dieci zone va bene; con trecento ogni pagina avrebbe trecento link, che nessuno legge e Google pesa poco. Quando un
servizio supera le 30 pagine pubblicate, l'elenco di **Zone** te lo dice in un riquadro azzurro. Allora:

1. Apri una pagina per zona di quel servizio nell'editor e fai clic sul widget **Altre zone**.
2. In **Quante mostrarne** scrivi un numero fra **12 e 20** (0 vuol dire tutte).
3. In **Quali mostrare** scegli **Le più vicine a questa zona nell'elenco alfabetico**: ogni pagina mostra zone diverse (quelle
   prima e dopo la sua in ordine alfabetico), così tutte ricevono qualche link. "Le prime in ordine alfabetico" mostrerebbe sempre
   le stesse.
4. Premi **Pubblica** e ripeti per le altre pagine di quel servizio.

**Chi può fare cosa.** Le bozze le crea solo l'amministratore. Scriverle e pubblicarle può farlo anche un redattore, con la stessa
regola: con un segnaposto dentro, Pubblica non passa. La regola vale da ogni strada: l'editor, la scheda del contenuto, l'azione
"Pubblica" in blocco dall'elenco delle pagine, la modifica rapida, le Impostazioni dell'editor.

**Cosa dice a Google.** Nella pagina per zona i dati per Google hanno un servizio ("Idraulico a Casalecchio di Reno") con la zona
servita (un comune, o una provincia se la riga comincia con "Provincia di") e la sede che lo fa; la pagina lo ha come
contenuto principale; le briciole sono Home, la pagina del servizio, la zona. Per vederli: **Schema e AEO > Anteprima del JSON-LD
di un indirizzo**. Senza pagine per zona il sito resta com'è.

**Checklist delle pagine per zona**

- [ ] Il servizio è scritto come lo cerca un cliente, e le zone sono comuni o province veri.
- [ ] Ogni pagina ha i tre riquadri scritti a mano, con frasi vere per quella zona: niente copia e incolla fra le zone.
- [ ] La sede di riferimento è quella giusta e la pagina del servizio è collegata.
- [ ] Le pagine finite sono pubblicate ("pronta" nell'elenco) e si vedono a vicenda nel widget Altre zone.
- [ ] Con più di 30 pagine pubblicate per un servizio, il widget Altre zone ne mostra fra 12 e 20, "Le più vicine" (nessun riquadro
      azzurro nell'elenco di Zone).

**Redirect e 404** elenca i rimandi dai vecchi indirizzi e le pagine che qualcuno ha cercato senza trovarle: da qui le
rimandi dove devono andare. Tutte e due le caselle di un rimando hanno **Scegli dal sito**: per il nuovo indirizzo scegli la
pagina giusta senza scriverla. Anche gli indirizzi da mandare a Google e IndexNow e quello dei dati per Google (scheda
Schema e AEO) si scelgono così.

![Redirect e 404](immagini/manuale-uso/21-redirect.jpg)

Nella stessa scheda:

- accanto a ogni pagina non trovata, la colonna **Forse cercavi** propone la pagina del sito più simile: premi **Usa** e
  il rimando è già scritto, controlla e salva;
- se una pagina non c'è più e non ha un posto dove andare, premi **Eliminata per sempre**: chi la cerca e Google ricevono
  il codice 410, e Google la toglie prima dai risultati;
- la colonna **Usato** dice quante volte un rimando è servito e l'ultima data: un rimando mai usato da mesi si può togliere;
- sopra l'elenco compaiono gli avvisi: le **catene** (A va a B che va a C) con **Accorcia** (A va dritto a C; **Accorcia
  tutte** le sistema in un colpo), gli **anelli** (A va a B che torna ad A: da correggere a mano, la pagina non si apre)
  e i rimandi che portano a una pagina che non c'è.

### I motori riescono a leggere il sito?

Nella scheda dei motori il riquadro **I motori riescono a leggere il sito?** prova il tuo sito come lo vedono Google,
Bing, Apple e le AI (ChatGPT, Claude, Perplexity). Premi **Controlla adesso**: per ognuno dice se legge la home, il file
robots.txt e la mappa del sito, e se no, cosa fare. Il controllo riguarda solo il tuo sito e si può ripetere sei volte
ogni dieci minuti.

Se un motore vede una pagina di attesa ("One moment, please") o un divieto, di solito è il firewall dell'hosting: in fondo
al riquadro c'è il consiglio da girare a chi gestisce il server.

### Chi sei sul web

![Chi sei sul web](immagini/manuale-uso/23-chi-sei.jpg)

**A cosa serve.** I motori di ricerca e le intelligenze artificiali si fidano di più di chi riconoscono: un nome legale, una Partita IVA,
gli stessi profili ufficiali in ogni pagina. Dalla 2.65.0 li scrivi una volta sola.

1. Apri **SEO e AEO > Schema e AEO** e scendi al riquadro **Chi sei sul web**.
2. Scrivi il **Nome legale** (la ragione sociale, "Studio Rossi S.r.l.") e la **Partita IVA** (le 11 cifre, anche con IT davanti).
3. Incolla gli indirizzi dei **profili ufficiali** che hai: LinkedIn, Facebook, Instagram, YouTube, Wikidata, il profilo
   dell'attività su Google, la pagina dell'albo o dell'ordine professionale, la visura della Camera di commercio. Copia ogni
   indirizzo dalla barra del browser: deve cominciare con `https://`.
4. Premi **Salva chi sei sul web**. Compare "Chi sei sul web: salvato".

Se un indirizzo non va (non comincia con https, oppure il profilo di Instagram non è su instagram.com), il messaggio rosso dice
quale: gli altri campi si salvano lo stesso, quello sbagliato no. Sopra i campi il riquadro ricorda cosa manca ancora.

- [ ] Nome legale e Partita IVA sono scritti come in fattura.
- [ ] Ci sono tutti i profili ufficiali che ho, e nessuno che non uso più.

### Le AI e il tuo sito

![Le AI e il tuo sito](immagini/manuale-uso/23-ai.jpg)

**A cosa serve.** Sapere quali intelligenze artificiali leggono il sito e quante persone arrivano da un assistente (ChatGPT,
Perplexity, Gemini, Copilot, Claude...). Dalla 2.65.0 è una voce del menu **SEO e AEO**.

1. Apri **SEO e AEO > Le AI e il tuo sito**.
2. In alto scegli il periodo: **Ultimi 7 giorni**, **Ultimi 30 giorni**, **Ultimi 3 mesi** o **Ultimo anno**.
3. Nel riquadro **Chi legge il sito** i numeri dicono quante **pagine lette dai robot** e quante **visite arrivate dagli
   assistenti**. Il grafico le mostra giorno per giorno.
4. La tabella **I robot delle AI** dice per ogni robot di chi è, a cosa serve (addestramento, ricerca, una pagina chiesta da una
   persona), quante pagine ha letto e l'ultima. La tabella **Le persone che arrivano dagli assistenti** fa lo stesso per le
   visite.

Il registro tiene solo il nome del robot o dell'assistente, il giorno, il numero e l'ultima pagina: niente indirizzi IP, niente
cookie, niente dati di chi visita. **Spegni il registro** lo ferma; **Svuota il registro** cancella i numeri raccolti.

Se un robot che ti interessa non compare mai, guarda il riquadro **Possono leggerlo davvero?** in fondo alla pagina. Il link **I
motori riescono a leggere il sito?** apre il controllo qui sopra, che dice se il firewall dell'hosting lo ferma; il link **robots.txt**
dice quali robot delle AI fermi tu.

### I gruppi di argomenti

![I gruppi di argomenti](immagini/manuale-uso/23-argomenti.jpg)

**A cosa serve.** Una **guida** completa su un tema (un articolo di tipo pillar) con gli articoli che ne approfondiscono una parte. Se
la guida porta agli approfondimenti e ogni approfondimento torna alla guida, Google e le AI capiscono che sul tema sei esperto.

1. Nella scheda di ogni approfondimento, riquadro **Attributi dell'articolo**, lascia il Tipo **Cluster** e scegli la guida nella
   tendina **Fa parte della guida**, poi salva. La tendina mostra gli articoli di tipo Pillar del sito.
2. Apri **SEO e AEO > Gruppi di argomenti**. Per ogni guida c'è l'elenco dei suoi approfondimenti con due colonne: **La guida lo
   linka** (la guida ha un link verso l'approfondimento?) e **Torna alla guida** (l'approfondimento ha un link verso la guida?).
3. Dove c'è "no", aggiungi il link nel testo. Oppure premi **Aggiungi i collegamenti del gruppo**: in fondo a ogni articolo del
   gruppo compare il riquadro **Fa parte della guida**, con la guida e gli altri approfondimenti. **Togli il riquadro del gruppo**
   lo leva.
4. In fondo alla pagina, **Articoli con una guida che non c'è**: articoli che dicono di far parte di una guida che non c'è più o non è
   pubblicata. Apri la scheda e scegli la guida giusta.

- [ ] Ogni guida ha i suoi approfondimenti, e ognuno torna alla guida.
- [ ] Non c'è niente fra gli articoli con una guida che non c'è.

### La salute dei link

![La salute dei link](immagini/manuale-uso/23-salute-link.jpg)

**A cosa serve.** Un link che non porta da nessuna parte fa perdere chi visita e fa perdere punti con Google. Dalla 2.65.0 **SEO e
AEO > Salute dei link** li trova tutti.

- **Link rotti**: link interni che non portano a nessuna pagina, o portano a una bozza. Per ognuno c'è la pagina dove sta: apri la
  scheda e correggi il link.
- **Link che passano da un redirect**: funzionano, ma fanno un giro in più. **Correggi tutti** scrive l'indirizzo d'arrivo al posto di
  quello vecchio in tutti i contenuti elencati.
- **Pagine orfane**: nessun'altra pagina le collega e non stanno nei menu. Mettile in un menu o collegale da una pagina vicina.
- **Link in entrata**: quanti link riceve ogni pagina. Le pagine importanti dovrebbero averne di più.
- **Testi dei link che non dicono niente**: "clicca qui", "leggi di più". Scrivi invece dove porta il link ("i prezzi del rinvaso").
- **Link esterni**: i link verso altri siti. Premi **Controlla i link esterni**: il pannello li prova fino a 60 alla volta (premi di
  nuovo per i successivi) e segna quelli che non rispondono o danno "pagina non trovata". Si può fare sei volte ogni dieci minuti.
  Le pagine con un link esterno rotto finiscono fra i **Da aggiornare** della Tabella SEO.

- [ ] Nessun link rotto e nessuna pagina orfana.
- [ ] Ho controllato i link esterni almeno una volta al mese.

### Il controllo settimanale

![Il controllo settimanale](immagini/manuale-uso/23-controllo.jpg)

**A cosa serve.** Certe cose si scoprono tardi: una pagina diventata invisibile a Google, il certificato che scade, i clic che
calano. Dalla 2.66.0 il sito si controlla da solo una volta a settimana e lo dice in **SEO e AEO > Controllo settimanale** e nella
dashboard, nel riquadro **Il tuo sito questa settimana**, con le tre cose più importanti da fare.

Cosa controlla:

- se i robot dei motori riescono a leggere il sito;
- pagine che erano visibili a Google e ora sono nascoste (noindex);
- quanti giorni mancano alla scadenza del certificato HTTPS;
- pagine uscite dalla sitemap rispetto alla settimana prima;
- link interni verso pagine che non ci sono;
- clic da Google in calo rispetto alla settimana prima (serve Search Console collegata);
- errori nei dati per Google delle pagine;
- catene di redirect.

Ogni voce dice cosa fare e porta alla pagina giusta del pannello. **Controlla adesso** rifà il controllo subito. In fondo lo
**Storico** degli ultimi controlli.

**L'email della settimana.** Nel riquadro **Email della settimana** spunta **Mandami l'email** e premi **Salva**: una volta a
settimana arriva all'indirizzo degli avvisi "Il tuo sito questa settimana", con le tre cose da fare. È spenta di partenza.

Se il sito è collegato a Hubble (capitolo 28), il tecnico vede gli stessi avvisi fra i problemi del sito, senza indirizzi né testi
delle pagine.

- [ ] Ogni settimana guardo il riquadro della dashboard.
- [ ] Ho deciso se voglio l'email.

### La velocità del sito

Un sito veloce piace a chi lo visita e a Google. Dalla versione 2.63.0 plumeCMS fa da solo tre cose, accese di partenza, e ti
dice quanto è veloce ogni pagina.

**Impostazioni > Velocità** ha tre riquadri:

![Impostazioni > Velocità](immagini/manuale-uso/23-velocita.jpg)

1. **Pagine pronte**: la prima visita a una pagina la costruisce e la mette da parte; le visite dopo ricevono la pagina già
   pronta, in pochi millesimi di secondo. Vale solo per chi visita il sito senza essere entrato: tu, chi è nell'Area riservata,
   chi ha qualcosa nel carrello vedete sempre la pagina costruita al momento. Ogni volta che salvi qualcosa nel pannello le
   pagine pronte si svuotano da sole, quindi chi visita il sito vede subito le modifiche. **Una pagina pronta vale al massimo**
   dice quanto dura una pagina (di partenza sei ore; in ogni caso si rifà a mezzanotte e quando esce un articolo programmato).
   **Svuota adesso le pagine pronte** serve solo se qualcuno ha cambiato un file a mano sul server.
2. **Fogli leggeri**: ogni pagina carica solo lo stile che usa (il foglio dell'apertura scelta, le sole regole dei widget che ci
   sono e, dalla 2.72.0, del foglio generale del sito solo le regole che la pagina può usare, scritte dentro la pagina quando sono
   poche). Sul sito d'esempio lo stile da scaricare prima di vedere la pagina scende da circa 110 KB a circa 52 KB. L'aspetto non
   cambia; spegnilo solo se un tema fatto a mano mostra qualcosa di diverso.
3. **Caratteri dal sito**: se in Editor > Stile del sito hai scelto un carattere di Google, premi **Scarica i caratteri e servili
   dal sito**: i file arrivano sul tuo sito e le pagine non chiedono più niente a Google (più veloce e niente dati ai server di
   Google). Se poi cambi carattere nello Stile, il sito torna a prenderlo da Google finché non premi di nuovo il pulsante.
   **Torna ai caratteri di Google** toglie i file.

**SEO e AEO > Velocità** misura le pagine:

![SEO e AEO > Velocità](immagini/manuale-uso/23-seo-velocita.jpg)

1. Premi **Controlla adesso** (fino a 40 secondi). Il pannello apre le 20 pagine più visitate (senza le Statistiche: la home, le
   pagine e gli ultimi articoli), due volte ciascuna.
2. In alto leggi quante pagine sono a posto, da migliorare o lente, e la **risposta media dalla seconda visita**: con le pagine
   pronte accese sta sotto i 200 millesimi di secondo.
3. Nella tabella, per ogni pagina: il tempo di risposta, il peso, i fogli di stile che bloccano il disegno e le foto senza
   misure. Sotto il nome della pagina c'è cosa fare, in parole.
4. Facoltativo: i **dati veri degli utenti** di Google (LCP, INP, CLS). Serve una chiave gratuita di PageSpeed Insights: apri
   **Come avere la chiave**, segui i cinque passi, incolla la chiave e premi **Salva la chiave**, poi **Chiedi a Google i dati
   della home**. Ogni numero ha accanto "buono", "da migliorare" o "lento". Un sito nuovo o poco visitato non ha ancora i dati
   veri: allora compare solo il punteggio del laboratorio.

Si possono fare sei controlli ogni dieci minuti. La chiave resta sul sito, cifrata, e non si vede più dopo averla salvata.

**Le foto di sfondo (dalla 2.72.0).** Una foto messa come sfondo di una sezione, di una colonna o di un widget, o come copertina
dell'Invito all'azione, arriva della misura giusta per lo schermo: il telefono scarica una foto piccola (sul sito d'esempio 7 KB
invece di 668 KB), il computer una più grande. Non devi fare niente: vale per le foto caricate nei Media, che il sito prepara in più
misure (per le foto caricate prima della 2.61.0: Media, scheda Foto leggere, "Le misure delle foto" nel capitolo 7). La foto della prima sezione arriva
prima delle altre.

**Checklist**

- [ ] Ogni pagina importante ha titolo e descrizione per Google (la Tabella SEO è tutta verde).
- [ ] Le pagine principali hanno un punteggio sopra 70, e il riquadro Collega non ha più pagine da collegare.
- [ ] Ho guardato Redirect e 404 almeno una volta al mese.
- [ ] L'immagine social predefinita c'è, 1200 x 630, in JPG o PNG.
- [ ] Le sedi dell'attività sono scritte in SEO e AEO > Sedi (anche una sola).
- [ ] Per ogni servizio che faccio in più comuni ci sono le pagine per zona, scritte a mano e pubblicate.
- [ ] In SEO e AEO > Velocità la risposta media dalla seconda visita è sotto i 200 ms e nessuna pagina è "Lenta".
- [ ] Se lo Stile usa un carattere di Google, l'ho scaricato sul sito (Impostazioni > Velocità).
- [ ] In Chi sei sul web ci sono nome legale, Partita IVA e i profili ufficiali.
- [ ] In Salute dei link non ci sono link rotti, e ogni approfondimento torna alla sua guida.

---

## 24. Utenti e ruoli

**A cosa serve.** Far lavorare altre persone sul sito, ognuna con il suo nome e la sua password. Si apre da **Utenti**.

![Un utente nuovo](immagini/manuale-uso/22-utenti.jpg)

1. **Nome utente**, email, nome mostrato.
2. **Ruolo**:
   - **Amministratore**: può tutto.
   - **Redattore**: scrive e pubblica articoli e pagine, carica immagini, gestisce categorie e tag. Non vede utenti,
     impostazioni, aggiornamenti e sicurezza. Anche lui ha **Scegli dal sito** nell'editor: vede tutte le pagine e gli
     articoli, anche quelli in bozza; degli eventi, dei prodotti e dei corsi vede solo quelli pubblicati.

Poi la **password** (almeno 12 caratteri, due volte) e **Aggiungi**. Dai la password alla persona di persona, non per
email; al primo accesso potrà cambiarla da **Password**.

Nell'elenco, **Ultimo accesso** lo dice in parole: "oggi alle 9:12", "ieri alle 18:40", "lunedì alle 10:05", poi la data.
**esci da tutti**, in rosso nella colonna Sessioni, chiude tutte le sessioni aperte di quell'utente (dopo una conferma):
usalo se una persona ha perso il telefono o il computer con il pannello aperto.

### Il profilo pubblico dell'autore

**A cosa serve.** Far vedere ai lettori e a Google chi scrive gli articoli e perché ne sa. Dalla 2.64.0 ogni utente può avere un
profilo pubblico. Apri **Utenti**, premi **Modifica** accanto alla persona e scendi al riquadro **Profilo pubblico dell'autore**.

![Il profilo pubblico dell'autore](immagini/manuale-uso/24-profilo-autore.jpg)

1. **Mostra il profilo sul sito** lo accende. Spento, non esce niente.
2. **Nome**, **Ruolo o mestiere**, **Foto** (dai Media) e **Chi è**: poche righe vere, non uno slogan.
3. **Di cosa si occupa** (argomenti separati da virgole), **Titoli e attestati** e **Profili sul web**. Per i profili scrivi uno per
   riga, con l'indirizzo che comincia con `https://` (per esempio la pagina di LinkedIn).
4. **Salva il profilo**.

Poi, nella scheda di ogni articolo, scegli il **Profilo dell'autore** e, se qualcuno l'ha controllato, **Rivisto da**. Il revisore
deve essere un'altra persona.

Sul sito l'articolo mostra "Scritto da" con il link alla pagina dell'autore e, in fondo, un riquadro con foto, ruolo e due righe. La
pagina dell'autore è `/autore/nome-cognome/` e ha tutti i suoi articoli. Se spegni il profilo, la pagina sparisce e gli articoli
tornano come prima.

- [ ] Chi scrive gli articoli ha il profilo acceso, con foto e ruolo.
- [ ] Gli articoli tecnici hanno anche "Rivisto da".

**Checklist**

- [ ] Ogni persona ha il suo utente (mai password condivise).
- [ ] Gli amministratori sono il meno possibile.
- [ ] Quando qualcuno smette di lavorare al sito, tolgo il suo utente.

---

## 25. Le email del sito

**A cosa serve.** Il sito manda email: conferme di iscrizione, avvisi dei form, la newsletter, le email del mattino con i social
(capitolo 21).
Perché arrivino (e non finiscano fra lo spam) conviene farle partire da una casella vera del tuo dominio. Si apre da
**Impostazioni > Configurazione email**.

![La configurazione email](immagini/manuale-uso/23-email.jpg)

I dati sono quelli della casella email che spedisce: li trovi nel pannello del tuo hosting (in cPanel: **Account email**,
poi **Connetti dispositivi**).

Configurazione email ha solo la posta. L'indirizzo del sito e la frase in fondo al sito stanno nella scheda accanto,
**Sito** (capitolo 15).

1. **Server SMTP** (per esempio `mail.tuosito.it`), **Porta** e **Sicurezza** (465 con SSL, oppure 587 con STARTTLS), **Utente**
   (l'indirizzo email completo), **Password della casella**, **Indirizzo e nome del mittente**.
2. Più in basso, l'indirizzo dove arrivano le email del mattino e gli avvisi dei form, e la casella per mandare
   un'**email di prova**.

Premi **Salva**, poi manda l'email di prova (anche dai Primi passi, sulla dashboard). Se arriva, hai finito.

### Gli avvisi che ricevi: il pulsante del pannello

Quando qualcuno compila un form, chiede una prenotazione (widget Richiesta di prenotazione o addon Prenotazioni), fa un ordine
nella Vetrina o si iscrive a un evento, ti arriva un avviso. **Rispondi** scrive a lui, non a te. E il programma di posta, quando
rispondi, di solito mette sotto la tua risposta l'avviso intero. Fino alla 2.30.0 l'avviso aveva il pulsante **Apri nel pannello**
e, sotto, l'indirizzo del tuo pannello scritto per esteso: il cliente li riceveva tutti e due.

Dalla 2.31.0 questi avvisi escono senza pulsante e senza indirizzo del pannello. Se ti serve il clic diretto, lo riaccendi qui,
sapendo che chi riceve la tua risposta lo vede.

![Gli avvisi che ricevi](immagini/manuale-uso/23-avvisi.jpg)

1. **Negli avvisi che hanno come risposta il cliente, mostra il pulsante "Apri nel pannello"**: spenta di partenza. Spunta e
   premi **Salva gli avvisi** per riaccenderla, togli la spunta e salva per spegnerla.
2. L'**anteprima** è un avviso d'esempio (un form compilato da Maria Rossi), così come esce adesso: con la casella spenta non c'è
   nessun pulsante; accesa, compare **Apri nel pannello** con l'indirizzo sotto.
3. **Manda un avviso di prova**: lo stesso avviso d'esempio arriva all'indirizzo degli avvisi (quello scritto qui sopra, in
   "Dove arrivano l'email del mattino e gli avvisi dei form"). L'oggetto comincia con `[PROVA]`.

Gli avvisi che arrivano solo a te, senza una persona dietro a cui rispondere (una recensione da approvare, una copia del sito
che non è partita), hanno il pulsante sempre: lì non c'è nessun cliente che possa riceverlo.

Il lavoro di tutti i giorni non cambia: le richieste le trovi comunque nel pannello, in **Newsletter e form > Invii dei form**,
nelle Prenotazioni, negli Ordini della Vetrina e negli Iscritti di ogni evento.

**Checklist**

- [ ] L'email di prova è arrivata (controlla anche lo spam).
- [ ] Il mittente è un indirizzo del mio dominio (info@tuosito.it), non una casella gratuita.
- [ ] Ho deciso se voglio il pulsante **Apri nel pannello** negli avvisi, sapendo che rispondendo lo vede anche il cliente.

**Se qualcosa non va**

- *L'email di prova non parte.* Il messaggio sotto dice perché, in parole chiare: di solito password sbagliata o porta
  sbagliata. Prova 465 con SSL, poi 587 con STARTTLS.
- *Parte ma non arriva.* Guarda nello spam. Se è lì, segui la sezione qui sotto: il dominio deve dire chi può spedire
  per lui (SPF, DKIM e DMARC).

### Le email arrivano nella posta, non nello spam

Le email del sito (newsletter, conferme di iscrizione, avvisi dei form) arrivano nella posta in arrivo solo se il tuo
dominio dice chiaramente chi può spedire per lui. Gmail, Outlook e Yahoo controllano tre righe del DNS del dominio:
**SPF** (chi può spedire), **DKIM** (la firma delle email) e **DMARC** (cosa fare con le email false). Da febbraio 2024
Gmail e Yahoo le chiedono a chiunque mandi una newsletter.

Tutto si fa da **Impostazioni > Consegna delle email**, solo per l'amministratore. In alto ci sono sei linguette:
**Da dove cominciare**, **Dominio**, **Come partono**, **Mittenti**, **Rimbalzi e spam**, **Riscaldamento**.

![Consegna delle email, Da dove cominciare](immagini/manuale-uso/23-consegna-inizio.jpg)

La prima linguetta, **Da dove cominciare**, mostra cinque passi numerati, ognuno con il suo stato a colori: verde quando
è a posto (**Fatto**, **A posto**, **Collegato**), giallo quando c'è da sistemare, rosso quando è ancora da fare. Sotto
ogni passo c'è il link alla linguetta giusta.

**Esempio.** Lo Studio Rossi ha il sito su `studiorossi.it` e manda la newsletter da `notizie@studiorossi.it`. Le prime
email sono finite nello spam di Gmail. Segui i passi qui sotto nell'ordine.

#### 1. Il mittente

Il mittente è il nome e l'indirizzo che le persone vedono quando ricevono un'email.

![Consegna delle email, Mittenti](immagini/manuale-uso/23-consegna-mittenti.jpg)

1. Apri **Impostazioni > Consegna delle email**, linguetta **Mittenti**.
2. In **Aggiungi un mittente** scrivi il **Nome che vedono le persone** (per esempio "Studio Rossi Notizie") e
   l'**Indirizzo** (`notizie@studiorossi.it`). Se vuoi che le risposte arrivino altrove, scrivi l'indirizzo in **Le
   risposte arrivano a**.
3. Premi **Aggiungi e manda la conferma**. Nella riga del mittente compare "Aspetta la conferma".
4. Apri la posta di `notizie@studiorossi.it`: c'è un'email "Conferma il mittente". Premi il pulsante.
5. Nella pagina che si apre premi **Confermo il mittente**. Compare "Mittente confermato".
6. Torna nel pannello e ricarica la linguetta: la riga dice **Confermato** e, se è il primo, **Predefinito**.

Puoi avere più mittenti (per esempio "Anna dello Studio" per i flussi di benvenuto). Il **predefinito** è quello usato
quando una campagna o un flusso non ne sceglie un altro: per cambiarlo premi **Rendi predefinito** nella sua riga. Se la
conferma non è arrivata, **Rimanda la conferma**; **Togli** cancella un mittente.

Usa sempre un indirizzo del tuo dominio. Un indirizzo `@gmail.com`, `@libero.it` o `@outlook.com` non va bene: il pannello
lo segnala in rosso, perché Gmail, Yahoo e Outlook rifiutano o mettono nello spam le newsletter spedite a loro nome da altri
server.

#### 2. Il dominio

![Consegna delle email, Dominio](immagini/manuale-uso/23-consegna-dominio.jpg)

1. Linguetta **Dominio**. Nella casella c'è già il dominio del mittente predefinito: premi **Controlla**.
2. Per ognuna delle quattro voci (SPF, DKIM, DMARC, MX) leggi lo stato:
   - **A posto**: non devi fare niente;
   - **Manca** o **Da sistemare**: sotto c'è la frase che spiega perché e, quasi sempre, il record da aggiungere con
     Tipo, Nome e Valore.
3. Se il DNS lo gestisci tu (per esempio da cPanel, **Zone Editor**): tocca la casella Valore, il testo si copia da solo;
   aggiungi un record del tipo e con il nome indicati e incolla il valore.
4. Se il DNS lo gestisce l'hosting: in fondo c'è **Il messaggio per l'hosting**. Tocca la casella per copiarlo e mandalo
   alla loro assistenza così com'è.
5. Dopo la modifica aspetta (possono servire fino a 24 ore) e premi di nuovo **Controlla**.

Per la firma **DKIM** il servizio di spedizione a volte dà un "selettore" (la parte prima di `._domainkey`, per esempio
`brevo1`). Se il pannello dice "Non trovata con i selettori più comuni", scrivilo in **Selettore DKIM** e rifai il
controllo.

Se compare "Il DNS non risponde", il server non riesce a leggere il dominio: riprova più tardi; se resta così, chiedilo
all'hosting.

#### 3. Come partono le email

Per poche centinaia di email al giorno basta il server di posta dell'hosting (**Impostazioni > Configurazione email**,
qui sopra). Per di più, o se le email finiscono spesso nello spam, conviene un servizio di spedizione: ha una reputazione
già costruita e dice al sito chi rimbalza e chi segnala spam.

**Brevo via SMTP** (il modo più semplice): in **Impostazioni > Configurazione email** scrivi server
`smtp-relay.brevo.com`, porta `587`, sicurezza STARTTLS, utente il Login della pagina **SMTP e API** di Brevo, password
una chiave SMTP di Brevo.

**Con le API** (Brevo, Amazon SES, Mailgun):

![Consegna delle email, Come partono](immagini/manuale-uso/23-consegna-servizio.jpg)

1. Linguetta **Come partono**. Nella tendina scegli il servizio: compaiono i suoi campi e i passi per trovare le chiavi.
2. Incolla le chiavi e premi **Salva**. Deve comparire "Salvato: le email partono da ...".
3. In **Prova l'invio** scrivi il tuo indirizzo in **Manda la prova a** e premi **Manda la prova**. Arriva un'email
   "Prova di consegna dal pannello" con un piccolo file allegato. Guarda anche nello Spam.

Le chiavi si salvano cifrate e non si vedono più: il campo resta vuoto e dice "salvata: lascia vuoto per tenerla". Per
cambiarle incolla quella nuova; per toglierle usa **Togli le chiavi di ...** (con il nome del servizio), in fondo alla
linguetta.

Errori frequenti, come li dice il pannello:

- "Questa è la chiave SMTP di Brevo": hai incollato la chiave che comincia con `xsmtpsib-`; nelle API serve quella che
  comincia con `xkeysib-`.
- "... non accetta la chiave (codice 401)": la chiave è sbagliata, incompleta o disattivata nel servizio.
- "Salvato, ma mancano dei dati": finché non li scrivi le email partono come prima.

#### 4. Rimbalzi e spam

Quando un indirizzo non esiste (rimbalzo) o qualcuno preme "è spam", il servizio lo dice al sito con un avviso automatico.
Il sito toglie subito quella persona: continuare a scriverle rovina la reputazione del dominio.

1. Linguetta **Rimbalzi e spam**. Per il tuo servizio c'è un **Indirizzo**: toccalo per copiarlo.
2. Segui i tre passi scritti sotto, nel pannello del servizio (Brevo: Transazionale, Impostazioni, Webhook; Amazon: SNS e
   SES; Mailgun: Send, Webhooks).
3. Con Mailgun incolla anche la **HTTP webhook signing key** e premi **Salva la chiave di firma**.
4. Quando arriva il primo avviso, accanto al servizio compare "Ultimo avviso ..." e in fondo la tabella **Ultimi avvisi
   ricevuti** dice cosa ha fatto il sito.

Chi segnala spam va in lista nera con il motivo "ha segnalato un'email come spam" in **Newsletter e form > Contatti**
(filtro **Stato dell'email**, In lista nera: ha segnalato un'email come spam): non riceve più niente e un'importazione non
lo rimette dentro. Solo una sua nuova iscrizione con la conferma lo
fa rientrare.

Se usi il server SMTP dell'hosting non serve: i rifiuti immediati il pannello li vede da solo (in Da dove cominciare il
passo dice **Non serve**).

#### 5. Il riscaldamento

Un indirizzo nuovo (o fermo da mesi) che manda subito migliaia di email sembra uno spammer. Il riscaldamento parte con
poche email al giorno e sale da solo.

![Consegna delle email, Riscaldamento](immagini/manuale-uso/23-consegna-riscaldamento.jpg)

1. Linguetta **Riscaldamento**. Spunta **Riscaldamento acceso**.
2. **Email il primo giorno**: 50 va bene per quasi tutti. **Fino a quante al giorno**: il numero da raggiungere (vuoto =
   il limite al giorno di Newsletter, Impostazioni, capitolo 20). **Quanto sale ogni giorno**: Normale (+50% al giorno).
3. Premi **Salva**. In alto compare **A che punto è**: il giorno, quante email partono oggi al massimo, quante domani e
   fra quanti giorni arriva al limite. Sotto, la tabella dei giorni.

Le email che non entrano nel limite di oggi partono il giorno dopo. Conferme di iscrizione e avvisi dei form partono
sempre. Anche la pagina **Newsletter e form > Campagne** dice "Riscaldamento acceso, giorno ...".

#### 6. Il mittente di una campagna o di un'automazione

- Campagna: **Newsletter e form > Campagne email**, apri la campagna, sezione **Mittente**, scegli dalla tendina, poi **Salva il mittente**.
- Automazione: **Newsletter e form > Automazioni**, apri l'automazione, a sinistra **Impostazioni > Mittente delle email** (oppure
  il mittente di una sola email, nel suo blocco), poi **Salva**.

Nelle tendine ci sono solo i mittenti confermati. "Il predefinito" segue il mittente predefinito anche se lo cambi dopo.

#### 7. Le statistiche

![Newsletter e form, Statistiche](immagini/manuale-uso/23-consegna-statistiche.jpg)

**Newsletter e form > Statistiche**: per ogni campagna, accanto ad aperture e clic, ci sono **Rimbalzi**, **Uscite** e
**Spam**, ognuno con il numero di persone e la percentuale. Il numero diventa rosso, con il segno "!", quando supera la sua
soglia: rimbalzi definitivi oltre il 2%, disiscrizioni oltre l'1%, spam oltre lo 0,2% (il capitolo 20, "Il report della
campagna"). In quel caso: pulisci la lista (togli i contatti vecchi o
comprati), controlla il dominio e, se l'indirizzo è nuovo, accendi il riscaldamento.

**Checklist della consegna**

- [ ] Il mittente è un indirizzo del mio dominio, confermato e predefinito.
- [ ] In Dominio SPF, DKIM, DMARC e MX sono "A posto".
- [ ] In Come partono la prova arriva nella posta in arrivo, con l'allegato.
- [ ] Se uso Brevo, Amazon SES o Mailgun: l'indirizzo di Rimbalzi e spam è incollato nel servizio e c'è un "Ultimo
  avviso".
- [ ] Indirizzo nuovo o tanti iscritti tutti insieme: il riscaldamento è acceso.
- [ ] Dopo ogni campagna guardo in Statistiche che spam e rimbalzi non siano rossi.

---

## 26. Il cron: i compiti automatici

**A cosa serve.** Il **cron** è una sveglia che l'hosting suona al sito a orari fissi. Senza, il sito fa le cose solo
quando qualcuno lo visita. Con il cron:

- le campagne programmate partono alla loro ora e la newsletter va a piccoli giri, ogni 5 minuti;
- ogni mattina ti arrivano le email "Oggi sul sito" e "Social di oggi" (capitolo 21);
- ogni mattina il sito applica gli aggiornamenti programmati, avvisa i motori di ricerca (IndexNow) delle pagine nuove o
  cambiate e fa i compiti dei moduli installati;
- le automazioni della newsletter vanno avanti (il benvenuto ai nuovi iscritti, i promemoria).

Si imposta una volta, nel pannello dell'hosting. La pagina **Impostazioni > Log cron** ti dà le righe già pronte.

![Le due righe da copiare](immagini/manuale-uso/24-cron.jpg)

In **cPanel**:

1. apri **Processi cron** (Cron Jobs), nella sezione Avanzate;
2. in **Aggiungi nuovo processo cron** scegli l'intervallo scritto sotto la riga: **una volta al giorno** alle 6 per la
   prima, **ogni 5 minuti** per la seconda;
3. nel campo **Comando** incolla la riga (un clic sul riquadro la copia) e premi **Aggiungi**.

Fai lo stesso per la seconda riga. Il giorno dopo, la stessa pagina ti dice com'è andato l'ultimo giro.

![Come va il cron](immagini/manuale-uso/24-come-va.jpg)

**Esegui adesso** fa partire subito il giro del mattino, per provare senza aspettare domani.

Il giro del mattino mette anche nel cestino le bozze vuote: quelle nate da **Aggiungi articolo** o **Aggiungi pagina**,
aperte e chiuse senza scrivere niente, dopo un giorno. Una bozza in cui hai scritto qualcosa, o a cui hai cambiato il
titolo, non la tocca mai. Se ne serve una, la ritrovi nel **Cestino** e la ripristini.

**Checklist**

- [ ] Ho messo le due righe in cPanel.
- [ ] In Log cron l'ultimo giro è di oggi.
- [ ] Nei Primi passi la voce "Il cron è attivo" è verde.

---

## 27. La sicurezza

**A cosa serve.** plumeCMS è protetto già all'installazione: blocca chi prova a indovinare le password, chiude le porte
che non servono, controlla quello che entra. **Impostazioni > Sicurezza** ti fa vedere come sta il sito, a colori.

![La pagina Sicurezza](immagini/manuale-uso/25-sicurezza.jpg)

**Verde** con la spunta: a posto. **Giallo** con **!**: funziona, ma si può stringere. **Rosso** con la **x**: da
sistemare. **Grigio** con la **i**: informazione. Il segno dentro il pallino dice la stessa cosa del colore, così si legge
anche quando due colori si somigliano.
Accanto a ogni voce c'è cosa fare. Le altre schede: **Impostazioni** (regole di accesso, la finestra di un'ora per i file
PHP), **Registro** (accessi, blocchi, modifiche), **Sessioni e utenti**, **Rapporti CSP**.

Il primo rosso di quasi tutti i siti nuovi è **Connessione https**: attiva il certificato gratuito nell'hosting (in
cPanel: **SSL/TLS Status**, o **Let's Encrypt**) e poi la riga "forza https" nel file `.htaccess`.

### Il controllo dei file del CMS

Sotto l'elenco della scheda **Stato** c'è il riquadro **File del CMS**. Ogni giorno il sito confronta i suoi file con
l'elenco originale della sua versione di plumeCMS e dice tre cose: i file **cambiati**, quelli che **mancano** e i file
PHP **in più** nelle cartelle del CMS. Un file PHP che nessuno ha messo è il segno tipico di qualcuno entrato di nascosto.
Non contano la configurazione, le immagini, i moduli e i temi tuoi.

1. Apri **Impostazioni > Sicurezza**, scheda **Stato**, e scorri fino a **File del CMS**.
2. Se c'è scritto **Tutto a posto**, non devi fare niente.
3. Se ci sono differenze, il riquadro le elenca con il nome del file, e la dashboard mostra un avviso.
4. Per rifare il controllo subito, premi **Controlla adesso**.

Se trovi differenze che non hai fatto tu: guarda gli accessi nella scheda **Registro**, cambia le password, poi rimetti i
file originali caricando in **Aggiornamenti** lo zip di aggiornamento della tua versione (o di quella dopo). Se il riquadro
dice che manca l'elenco dei file originali, il sito è stato aggiornato con pacchetti di prima della 2.42.0: l'elenco arriva
con il prossimo aggiornamento.

### L'accesso a due fattori

Con il secondo fattore, per entrare non basta la password: serve anche un codice di sei cifre che cambia ogni 30 secondi
sul tuo telefono. Chi ruba la password resta fuori.

![Il secondo fattore, in Il mio accesso](immagini/manuale-uso/25-due-fattori.jpg)

1. Installa sul telefono un'app di autenticazione gratuita (Google Authenticator, Microsoft Authenticator, 2FAS...).
2. In **Il mio accesso** premi **Attiva il secondo fattore**: compare un codice QR.
3. Inquadralo con l'app e scrivi nel pannello il codice di sei cifre che l'app ti mostra.
4. Il pannello ti dà **otto codici di recupero**: salvali subito (stampali, o mettili nel gestore di password). Servono
   se perdi il telefono, e non si rivedono più.

**Checklist**

- [ ] In Sicurezza non ci sono voci rosse.
- [ ] Il sito si apre in https.
- [ ] Il secondo fattore è attivo per ogni amministratore.
- [ ] I codici di recupero sono in un posto sicuro.

**Se qualcosa non va**

- *Ho dimenticato la password.* Nella pagina di accesso usa il link per reimpostarla: arriva un'email (serve che le
  email partano, capitolo 25).
- *Ho perso il telefono del secondo fattore.* Entra con uno dei codici di recupero, poi rigenera il secondo fattore.
- *Mi sono chiuso fuori del tutto* (secondo fattore perso e niente codici, o lista degli indirizzi che non ti fa entrare).
  Con il gestore dei file dell'hosting apri `includes/config.local.php` e aggiungi in fondo la riga di emergenza
  `define('CMS_SICUREZZA_SPEGNI', true);`: spegne secondo fattore e lista degli indirizzi. Entra, sistema in
  **Sicurezza** quello che ti bloccava, poi **togli la riga**: finché c'è, la pagina Sicurezza lo segna in rosso.

---

## 28. Aggiornare plumeCMS

**A cosa serve.** Le versioni nuove portano funzioni e correzioni. Un aggiornamento è uno zip che carichi dal pannello:
prima di toccare qualunque cosa il pannello fa una copia di sicurezza, e se qualcosa va storto rimette tutto com'era da
solo. Si apre da **Impostazioni > Aggiornamenti**.

![La pagina Aggiornamenti](immagini/manuale-uso/26-aggiornamenti.jpg)

Due strade.

**Quando il pannello te lo dice.** Una volta al giorno il pannello chiede al sito ufficiale se c'è una versione nuova.
Se c'è, sulla dashboard, nella riga in cima, leggi **Nuova versione disponibile v. ...** e accanto **Installa ora**:

1. premi **Installa ora** e conferma;
2. aspetta circa un minuto senza chiudere la pagina: il pannello scarica lo zip, controlla che sia intero e quello giusto,
   fa una copia di sicurezza del sito e installa. Se un passo non va, rimette tutto com'era da solo;
3. si apre la pagina Aggiornamenti con scritto **applicato**, e in alto a sinistra c'è il numero nuovo.

Se preferisci guardare prima, qui in Aggiornamenti premi **Scarica e prepara**: lo zip arriva da solo, controllato, e
poi premi **Applica ora** sul pacchetto pronto. Un sito con moduli suoi (fatti apposta per lui) ha sempre questa strada:
sulla dashboard, al posto di Installa ora, c'è **Scarica e prepara**.

**A mano.** Scarica lo zip di aggiornamento (`plumecms-<versione>-aggiornamento.zip`) dal sito di plumeCMS:

1. in **Carica un pacchetto** premi **Scegli file** e prendi lo zip;
2. premi **Carica**;
3. nella lista **Pacchetti** premi **Applica ora**.

Alla fine in alto c'è scritto il numero della versione nuova. Su alcuni hosting più severi, e solo se il sito ha un
pannello fino alla versione 2.40.3, l'aggiornamento avviene in due tempi: dopo **Applica ora** il pacchetto risulta applicato
ma il numero è ancora quello di prima. Non devi fare niente: apri un'altra pagina del pannello, aspetta un paio di minuti e
ricarica Aggiornamenti; il resto della versione si installa da solo e compare il numero nuovo. Si può saltare dalle versioni vecchie direttamente
all'ultima: non serve passare da quelle in mezzo.

### Gli aggiornamenti automatici

Dalla 2.42.0 il sito può aggiornarsi da solo. Il riquadro **Aggiornamenti automatici**, in **Impostazioni >
Aggiornamenti**, è acceso di partenza. Quando esce una versione nuova, il sito:

1. la scarica dal sito ufficiale e controlla che sia intera e quella giusta;
2. fa una copia di sicurezza (snapshot), come quando premi Installa ora;
3. la installa;
4. apre da solo la home e la pagina di accesso del pannello: se una delle due risponde con un errore, rimette il sito
   com'era;
5. ti manda un'email, all'indirizzo degli avvisi, con l'esito: "Aggiornato a plumeCMS ..." oppure "Aggiornamento automatico
   non riuscito", con il motivo e la conferma che il sito è tornato com'era.

Per scegliere l'ora o spegnerli:

1. apri **Impostazioni > Aggiornamenti** e trova il riquadro **Aggiornamenti automatici**;
2. togli o metti la spunta **Installa da solo le versioni nuove**;
3. in **Dalle ore** scegli da che ora può partire (di partenza le 03:00: di notte il sito ha meno visite);
4. premi **Salva gli aggiornamenti automatici**: in alto compare il messaggio verde.

Quando partono: dal cron del mattino, se l'hai messo (capitolo 26), al suo giro; altrimenti dalla prima visita al sito o
dalla prima apertura della dashboard dopo l'ora scelta. Sui server che lo permettono (LiteSpeed o PHP-FPM, i più comuni)
il visitatore non aspetta niente: la pagina gli arriva prima. Dalla dashboard, su un server che farebbe aspettare, il sito
controlla solo se c'è una versione nuova, senza installarla.

Non partono mai su un sito con moduli suoi (fatti apposta per lui), né quando nella lista **Pacchetti** c'è uno zip
caricato a mano e non ancora applicato.

Se una versione non si installa, il sito non la riprova da solo: nel riquadro compare **La versione ... non si è installata
da sola** e il pulsante **Riprova**. Il motivo è nel **Registro degli aggiornamenti automatici**, sotto. Se il registro dice
"controllo dopo non possibile", vuol dire che l'hosting non lascia che il sito apra le sue stesse pagine: la versione resta
installata, e conviene aprire tu il sito e il pannello per dare un'occhiata.

**Il conteggio anonimo.** Una volta al giorno plumeCMS dice a plumecms.it, in forma anonima, che esiste e che versione ha:
manda solo un numero casuale del sito, la versione di plumeCMS e quella di PHP. Niente indirizzo del sito, nomi, email; il
sito ufficiale non salva nemmeno l'indirizzo IP. Serve a sapere quanti siti usano plumeCMS e quali versioni.

### La firma di plumeCMS

Dalla 2.43.0 gli zip di plumeCMS portano la **firma di plumeCMS**: una specie di sigillo che dice che il pacchetto viene da
plumeCMS e che nessuno ha cambiato un file dopo. Il pannello la controlla da solo, ogni volta che carichi o installi un pacchetto:

- **firma valida**: nel riquadro del pacchetto, in **Pacchetti**, compare in verde **Firmato: Firma di plumeCMS: valida**;
- **firma sbagliata o un file cambiato**: il pannello rifiuta il pacchetto con un messaggio rosso ("La firma di plumeCMS del
  pacchetto non corrisponde..." oppure "Una voce del pacchetto firmato è cambiata dopo la firma..."). Il sito non viene toccato:
  non scaricare di nuovo lo zip da dove l'avevi preso, prendilo dalla pagina Download di plumecms.it;
- **senza firma**: un pacchetto fatto apposta per il tuo sito (un modulo, un trasloco) di solito non ce l'ha. Si carica e si
  applica come sempre, e nel riquadro compare in giallo **Attenzione: Senza la firma di plumeCMS**: applicalo solo se sai chi
  l'ha fatto.

Gli aggiornamenti automatici, **Installa ora** e le richieste di Hubble (qui sotto) installano **solo** pacchetti con la firma
valida. Se una versione arriva senza firma, si fermano e lo scrivono nel registro e nell'email ("non ha la firma di plumeCMS: non
lo installo da solo"): la puoi installare tu con **Scarica e prepara** e poi **Applica ora**.

### Collegare il sito a Hubble

Hubble è la console ufficiale di plumeCMS, su **hubble.plumecms.it**, con cui il tuo tecnico (o la tua agenzia) segue i siti dei
clienti, anche su hosting diversi: vede se il sito è aggiornato, se ci sono accessi sospetti o file cambiati, come va con i motori
di ricerca, e può chiedere al sito di installare l'ultima versione ufficiale di plumeCMS. Non può cambiare pagine, contenuti o
impostazioni. Dalla 2.47.0 il sito si collega **solo** a hubble.plumecms.it: non esistono altre console.

Per collegare il sito:

1. chiedi al tuo tecnico il **codice di collegamento**: lo crea dalla console su hubble.plumecms.it, comincia con **HUBBLE1-**,
   vale 48 ore e una volta sola;
2. nel pannello apri **Impostazioni > Hubble** (la voce la vede solo l'amministratore);
3. incolla il codice nel campo **Codice di collegamento**;
4. premi **Collega**: in alto compare il messaggio verde "Il sito è collegato alla console ..." e "Il primo rapporto è partito";
5. il riquadro **Collegato a Hubble** dice la console, da quando il sito è collegato e quando è partito l'ultimo rapporto,
   con **ricevuto** in verde.

Incollare il codice è il tuo consenso: lo puoi togliere quando vuoi.

**Cosa riceve la console.** Una volta al giorno, e subito dopo un problema grave (un aggiornamento non riuscito, un file del CMS
cambiato o messo da qualcun altro, tutto il sito escluso dai motori di ricerca), il sito manda un **rapporto** con soli numeri e
dati tecnici: versione di plumeCMS e di PHP, aggiornamenti, accessi sbagliati e blocchi, quanti amministratori e quanti senza il
secondo codice, file del CMS cambiati, le visite sommate se l'addon Statistiche è acceso, pagine senza descrizione, titoli doppi,
immagini senza testo alternativo, sitemap, pagine non trovate. Mai dati di visitatori, iscritti, clienti o contatti, mai indirizzi
email o IP. In fondo alla pagina, **Il rapporto com'è adesso** mostra esattamente quello che vede la console.

**Cosa può chiedere la console.** Solo due cose: il rapporto, e di installare l'ultima versione ufficiale di plumeCMS. La
installa con lo stesso percorso degli aggiornamenti automatici (copia di sicurezza, controllo dopo, ritorno indietro se il sito
non risponde bene, email con l'esito), anche se gli aggiornamenti automatici sono spenti, e mai su un sito con moduli suoi. Le
richieste della console compaiono nel riquadro, sotto **Richieste della console**.

Pulsanti:

- **Manda il rapporto adesso**: il rapporto parte subito (per esempio dopo aver sistemato qualcosa che la console segnalava);
- **Scollega da Hubble**: conferma nella finestra; il sito smette di mandare rapporti e la console viene avvisata. Per
  ricollegarlo serve un codice nuovo.

Se il tecnico toglie il sito dalla sua console, al rapporto dopo il sito lo scopre e cancella da solo il collegamento: la pagina
torna al campo del codice e dice quando e perché.

Se il sito era collegato a una console che non è hubble.plumecms.it (fino alla 2.46.0 si poteva), dalla 2.47.0 il collegamento si
toglie da solo appena apri il pannello: nella dashboard compare l'avviso "Il sito era collegato alla console Hubble ..., che non è
quella ufficiale di plumeCMS: il collegamento è stato tolto", e **Impostazioni > Hubble** dice quando e perché. Per continuare con
Hubble chiedi al tuo tecnico un codice della console su hubble.plumecms.it.

### La licenza: i blocchi in più

Dalla 2.68.0 plumeCMS resta gratis, per tutti i siti che vuoi. Alcune cose in più si sbloccano a **blocchi**, per un sito, con
un abbonamento al mese o all'anno comprato sul sito ufficiale: **Pubblico più grande** (newsletter oltre 1.000 contatti, test
A/B, report avanzati), **Automazioni** (più di una attiva), **Squadra commerciale** (fino a 5 commerciali nel CRM, poi in più a
richiesta), **Vendite**, **White label**, oppure **Tutto insieme**. Gratis, sempre: newsletter fino a 1.000 contatti con
campagne illimitate e 1 automazione attiva, CRM con 1 commerciale. Si apre da **Impostazioni > Licenze** (solo
l'amministratore).

![Impostazioni > Licenze su un sito gratis](immagini/manuale-uso/28-licenze.jpg)

1. **Stato**: "Nessuna licenza: plumeCMS gratis" su un sito gratis; con una licenza, "Attiva", la scadenza e i blocchi attivi.
2. **Acquista o rinnova** apre, in una scheda nuova, la pagina d'acquisto del sito ufficiale con il dominio del tuo sito già
   scritto. Scegli i blocchi, al mese o all'anno, scrivi i dati per la fattura e paga con la carta. La carta resta salvata
   presso il servizio di pagamento e l'abbonamento si rinnova da solo; puoi annullare il rinnovo o cambiare la carta dal link
   che arriva per email.
3. **Controlla adesso**: dopo il pagamento la licenza arriva da sola entro un giorno; questo pulsante la chiede subito.
4. **Incolla una licenza**: se l'hai ricevuta a mano (per email o dalla pagina di conferma dell'acquisto) incollala qui e premi
   **Salva la licenza**. Comincia con `PLUMELIC1.` e vale solo per il dominio per cui è stata fatta.

**Esempio.** La newsletter di un negozio è arrivata a 980 contatti. L'amministratore apre Impostazioni > Licenze, preme
**Acquista o rinnova**, sceglie **Pubblico più grande** al mese, paga, torna nel pannello e preme **Controlla adesso**: lo stato
diventa "Attiva" e fra i blocchi attivi c'è "Pubblico più grande".

Se un rinnovo non va a buon fine (carta scaduta) il sito ufficiale riprova per qualche giorno e ti scrive. Dopo la scadenza la
licenza vale ancora per 14 giorni; poi è **scaduta**: niente si cancella e quello che c'è continua a funzionare, ma non puoi
aggiungere oltre i limiti gratuiti. Un sito gratis non manda niente al sito ufficiale: il controllo parte solo se c'è una
licenza, se hai premuto Acquista o rinnova da meno di 30 giorni, o se premi Controlla adesso. I file che controllano le licenze
non vanno cambiati: lo vieta la licenza di plumeCMS, e un aggiornamento ufficiale li rimette com'erano.

**Provare un blocco prima di comprarlo (dalla 2.71.0).** Nella stessa pagina c'è **Chiedi una prova**: apre, in una scheda nuova,
la pagina delle prove del sito ufficiale con il dominio del tuo sito già scritto. Se arrivi da un pulsante **Sblocca**, il pulsante
dice anche quale blocco (per esempio "Chiedi una prova di Automazioni") e la pagina lo ha già scelto.

1. Nella pagina delle prove controlla il dominio, scegli uno o più blocchi, scrivi la tua email e in poche parole perché vuoi
   provarlo, metti la spunta del consenso e premi **Manda la richiesta**. Compare "la richiesta di prova è arrivata".
2. Il sito ufficiale decide e ti scrive: se la richiesta è approvata, nell'email c'è la licenza di prova e quanti giorni dura.
3. Nel pannello premi **Controlla adesso** (o aspetta un giorno: arriva da sola). Lo stato diventa "Licenza di prova fino al
   18/12/2026" e i blocchi provati sono attivi.
4. Alla fine dei giorni i blocchi di prova si fermano da soli, senza tolleranza e senza cancellare niente: lo stato dice "Prova
   finita". Per continuare premi **Acquista o rinnova**.

Una prova per blocco su ogni sito. Se hai già una licenza pagata, la prova aggiunge solo i blocchi che mancano: lo stato dice
"Attiva, con una prova fino al ..." e la riga **In prova** elenca i blocchi in prova. La licenza pagata resta com'era.

**La licenza omaggio.** Il sito ufficiale può regalare una licenza (per esempio a un socio o a un cliente storico). Arriva come le
altre, con Controlla adesso o da sola, e lo stato dice **Licenza omaggio** (senza data se non scade) oppure "Licenza omaggio fino
al ...". Non si rinnova e non si paga; se avevi un abbonamento, l'omaggio lo comprende e il rinnovo a pagamento si ferma.

**Esempio.** Un'agenzia vuole vedere le automazioni prima di comprarle. Nella newsletter trova il riquadro con il lucchetto e
preme **Sblocca**; in Impostazioni > Licenze preme **Chiedi una prova di Automazioni**, scrive "provo i messaggi di benvenuto per
un cliente" e manda. Il giorno dopo arriva l'email con la licenza di prova di 14 giorni: preme **Controlla adesso** e le
automazioni si accendono. Dopo due settimane decide di tenerle e preme **Acquista o rinnova**.

**Checklist**

- [ ] Prima di aggiornare ho una copia del sito recente (capitolo 29; il pannello ne fa comunque una).
- [ ] Dopo l'aggiornamento il numero di versione è quello nuovo.
- [ ] Se uso blocchi a pagamento, in Impostazioni > Licenze lo stato è "Attiva" e la scadenza è quella giusta.
- [ ] Se ho una prova, so fino a quando dura (Impostazioni > Licenze, riga Licenza di prova o In prova).
- [ ] Ho aperto il sito e qualche pagina del pannello: tutto come prima.

**Se qualcosa non va**

- *"Il file supera il limite di caricamento del server".* Lo zip è più grande di quello che l'hosting accetta. Il requisito
  è di almeno 8 MB: in cPanel, MultiPHP INI Editor, metti `upload_max_filesize` e `post_max_size` a `8M` o più. Oppure
  usa **Scarica e prepara**, che non passa dal caricamento.
- *Qualcosa non va dopo l'aggiornamento.* In fondo alla pagina c'è **Snapshot**: la copia fatta prima. **Ripristina**
  torna a com'era. Vale anche per gli aggiornamenti automatici.
- *Hubble: "La console ha rifiutato il collegamento".* Il codice è già stato usato, è scaduto (vale 48 ore) o il tecnico ha
  raggiunto il numero di siti del suo piano: chiedigli un codice nuovo.
- *Hubble: "Questo codice non viene dalla console ufficiale di plumeCMS (hubble.plumecms.it)".* Il codice è stato fatto su
  un'altra console: il sito accetta solo quelli di hubble.plumecms.it. Chiedi al tecnico un codice fatto lì, e controlla di
  averlo copiato intero.
- *Hubble: "Il codice porta a un indirizzo che il sito non chiama".* Il codice è rovinato o non è di una console vera: copialo
  di nuovo, intero, dal tecnico giusto.
- *Hubble: l'ultimo rapporto dice "non riuscito".* Il motivo è accanto. Di solito la console era irraggiungibile in quel momento:
  premi **Manda il rapporto adesso** più tardi. Se dice che il segreto non si legge più (succede dopo aver rimesso una copia del
  sito su un altro server), premi **Scollega da Hubble** e collega di nuovo con un codice nuovo.
- *Licenze: "La firma della licenza non torna".* Il testo è stato copiato a metà o cambiato: copialo di nuovo per intero,
  dal primo all'ultimo carattere, dalla pagina dell'acquisto o dall'email.
- *Licenze: "La licenza è per ..., ma questo sito è ...".* La licenza è stata comprata per un altro dominio (per esempio con o
  senza la sottocartella giusta, o un dominio di prova). Scrivi al sito ufficiale per spostarla sul dominio vero.
- *Licenze: "Questa è la licenza di un account Hubble".* Hai incollato la licenza della console Hubble del tuo tecnico: vale lì,
  non in un sito. Per il sito serve una licenza del sito (Acquista o rinnova, o Chiedi una prova).
- *Licenze: "Prova finita".* I giorni di prova sono passati: niente si è cancellato. Per continuare compra il blocco con Acquista
  o rinnova; una seconda prova dello stesso blocco la dà solo il sito ufficiale, se lo ritiene giusto.
- *Licenze: manca l'estensione sodium.* Senza, le licenze non si controllano e il sito resta gratis: in cPanel accendi
  **sodium** in "Seleziona versione PHP", scheda Estensioni.
- *"Il server non ha né l'estensione curl né allow_url_fopen acceso".* Il sito non riesce a chiamare il sito ufficiale.
  Basta una delle due: in cPanel accendi l'estensione curl ("Seleziona versione PHP", scheda Estensioni) oppure, in
  MultiPHP INI Editor, `allow_url_fopen` su On. **Controlla il server** dice quale manca.

---

## 29. La copia del sito

**A cosa serve.** Una copia completa del sito (database, immagini, temi, moduli) in un solo file, da tenere al sicuro.
Serve se qualcosa si rompe, o per spostare il sito su un altro hosting. Si apre da **Impostazioni > Copia del sito**.

![La copia del sito](immagini/manuale-uso/27-copia.jpg)

- **Prepara la copia** la fa sul server; poi la scarichi dall'elenco **Copie sul server**. Se ne tengono le ultime sei.
- **Ripristina da una copia** rimette il sito com'era nella copia. Prima, per sicurezza, fa da sola una copia del sito di
  adesso. Il server accetta file fino a una certa misura (qui 2 MB): una copia più grande si mette con il gestore dei
  file dell'hosting nella cartella `aggiornamenti/copie/` e si ripristina dall'elenco.

### Il ripristino pulito

Ripristinare una copia rimette il database e i file della copia. Fino alla 2.0 i file che c'erano nel sito ma non nella
copia (una foto caricata dopo, un tema provato e poi tolto) **restavano**. Dalla 2.1.0 immagini, temi e moduli diventano
**esattamente come nella copia**.

![I file spostati da parte dopo un ripristino](immagini/manuale-uso/27-scartati.jpg)

1. Ripristina come sempre: dall'elenco **Copie sul server** (**Ripristina questa copia**, la spunta "Sostituisci database
   e file del sito con quelli di questa copia", **Ripristina adesso**) oppure da **Ripristina da una copia** con **Carica
   e ripristina**.
2. Nell'esito, se c'erano file in più, compare un riquadro: "N file c'erano nel sito ma non nella copia: li ho spostati
   da parte", con l'elenco dei file. Se non ce n'erano, il registro dice "Nessun file in più".
3. **Non sono cancellati**: stanno sul server, nella cartella `aggiornamenti/scarto/ripristino-<data>/`, per almeno
   **30 giorni**. Da internet non si aprono. Per rimetterne uno, riportalo nella stessa cartella del sito con il gestore dei
   file del tuo hosting.
4. In fondo alla pagina, la sezione **File messi da parte dai ripristini** elenca ogni ripristino con quanti file e
   quanto pesano. **Elimina** li cancella per sempre (chiede conferma). Passati 30 giorni, li cancella da solo il
   ripristino successivo.

**Vuoi il comportamento di prima?** Prima di ripristinare spunta **Tieni i file in più**: i file che non sono nella copia
restano dove sono.

Non si spostano mai: i file nascosti (come `.htaccess`) e i temi che arrivano con plumeCMS (Cosmo, Aria, Bottega e gli otto della 2.5.0).

**Due siti nello stesso database.** Se sullo stesso database ci sono due installazioni con prefissi che cominciano uguale
(per esempio `cms_` e `cms_b_`), la copia di una non prende più le tabelle dell'altra, e il ripristino non le tocca mai.
Il registro lo dice: "Tabelle di un'altra installazione nello stesso database, lasciate stare".

La copia contiene dati personali (utenti, iscritti, messaggi dei form): tienila in un posto sicuro e non mandarla per
email.

### Se il ripristino non si può fare

Dalla 2.25.1 il ripristino è **sicuro**: prima ricrea la copia in tabelle di lavoro e, solo se tutto è andato bene, la mette
al posto del sito in un colpo solo. Se il database rifiuta anche una sola tabella della copia (una copia modificata, un
hosting con un database che non accetta qualcosa), il pannello dice **"Ripristino con errori: non si è fatto, il sito è come
prima"**, con il motivo in parole semplici e, fra parentesi, il messaggio tecnico. Niente è cambiato: né il database né le
immagini, i temi e i moduli.

1. Leggi il motivo nel registro, sotto il titolo. Esempi: "La copia usa un ordinamento dei caratteri che questo server non
   conosce", "La copia contiene un'istruzione che plumeCMS non scrive mai nelle copie" (la copia è stata modificata: una
   funzione nei dati, o un vincolo verso un'altra tabella nella struttura), "Una riga della copia pesa X, il server ne
   accetta Y".
2. Una copia fatta su un altro hosting di solito passa lo stesso: le differenze fra i database (MySQL 8, MySQL 5.7, MariaDB)
   le sistema il ripristino da solo e lo scrive nel registro ("Copia fatta su MySQL 8.0.46, qui MariaDB 10.6.28: in 17
   tabelle la collazione utf8mb4_0900_ai_ci -> utf8mb4_unicode_ci"). Se non passa, rifai la copia dal sito di origine e riprova; se il motivo parla
   di permessi o di spazio, risolvi nel pannello dell'hosting.
3. Il registro resta sul server: in **Copia del sito** lo rivedi in cima, nel riquadro **Ultimo ripristino**, anche dopo
   essere rientrato con altri utenti (quando la copia ha un amministratore diverso, dopo il ripristino si rientra con quello
   e si torna da soli in questa pagina).
4. Se il registro dice "Il database è stato rimesso, i file no" (lo spazio sul server è finito a metà), ripristina dall'elenco
   la copia con **prima-del-ripristino** nel nome: rimette tutto com'era.
5. Se il titolo dice **"Ripristino fatto ..., con errori nelle operazioni finali"**, il sito è quello della copia (database e
   file ci sono tutti): non è riuscito solo lo spostamento da parte dei file in più, o la riscrittura delle protezioni delle
   cartelle dei temi. Leggi quali nel registro; le protezioni le riscrive **Sicurezza**.

Il pannello fa un ripristino alla volta: un secondo clic, o un'altra scheda, risponde "un altro ripristino è già in corso";
lo stesso vale fra un ripristino e un aggiornamento (Impostazioni > Aggiornamenti): uno aspetta l'altro. Se un ripristino si
interrompe a metà (il server lo ferma), le sue tabelle di lavoro si tolgono da sole la prima volta che apri Copia del sito, e la
pagina lo dice.

### Se il pannello dice che il database è vuoto

![La pagina di soccorso del pannello](immagini/manuale-uso/27-soccorso.jpg)

Se il database del sito perde le tabelle degli utenti o delle impostazioni (un ripristino o un'importazione interrotti a
metà, un database svuotato per sbaglio), il pannello non può aprirsi: al posto dell'accesso compare la pagina **"Il database
del sito è vuoto o incompleto"** (1), con i passi per rimettere tutto (2). Il sito intanto dice ai visitatori "Torno subito".
Niente di tecnico e nessun dato sensibile: la password e l'utente del database non compaiono mai, e a chi apre la pagina
senza essere entrato nel pannello (la vede chiunque, al posto dell'accesso) non compaiono nemmeno il nome del database e il
prefisso delle tabelle: escono solo con il file `soccorso.txt`, spiegato sotto.

1. Con il gestore dei file del tuo hosting (o un programma FTP) apri la cartella del sito, poi `aggiornamenti/copie/`.
   Scarica la copia più recente con **prima-del-ripristino** nel nome: è quella che il pannello fa da solo prima di ogni
   ripristino, con il sito com'era. Se non c'è, prendi la copia più recente che hai (anche quella sul tuo computer), purché
   fatta su questo stesso hosting: una copia fatta su un altro hosting può essere rifiutata da phpMyAdmin (il suo database è
   diverso e non conosce le collazioni di questo, lo stesso guasto del 4 novembre 2026); quella si ripristina dal pannello,
   **Impostazioni > Copia del sito**, che la adatta da solo, dopo che il pannello è ripartito con una copia di questo server.
2. Sul computer apri lo zip ed estrai il file `db.sql.gz`.
3. Apri phpMyAdmin dal pannello dell'hosting, scegli a sinistra il database del sito (il nome è nel file
   `includes/config.local.php`, riga `DB_NAME`; con il file `soccorso.txt` lo dice anche la pagina), apri la scheda
   **Importa**, scegli `db.sql.gz` e premi **Esegui**. Il file contiene già le istruzioni per sostituire le tabelle;
   phpMyAdmin legge i file `.gz` da solo (se lo rifiuta, decomprimilo prima sul computer e carica `db.sql`).
4. Torna al pannello e ricarica la pagina: compare l'accesso, con gli utenti di quella copia.
5. Se la copia aveva anche immagini, temi o moduli diversi, da **Impostazioni > Copia del sito** ripristina la stessa copia:
   rimette anche i file.

Per vedere nella pagina il nome del database e il prefisso delle tabelle (ti servono in phpMyAdmin), l'elenco delle copie
che stanno sul server (3) (nome, data, peso, da quale sito vengono) e le prime righe dell'ultimo registro di ripristino, crea
con il gestore dei file un file vuoto chiamato `soccorso.txt` nella cartella `aggiornamenti/` del sito e ricarica. Il file
vale 24 ore (dopo la pagina lo ignora e ti dice di cancellarlo e ricrearlo) e si cancella da solo quando il pannello riparte;
finché c'è, quei dati li vede chiunque apra la pagina: a lavoro finito cancellalo tu, come la pagina ricorda. L'utente del
database non compare mai. Dalla pagina non si scarica e non si ripristina niente: le copie si prendono con il gestore dei file.

Se invece la pagina dice **"Il pannello non raggiunge il database"**, il problema è nei dati di collegamento: controlla nel
pannello dell'hosting che il database e l'utente esistano, e nel file `includes/config.local.php` che nome del database,
utente e password siano quelli giusti (con `soccorso.txt` la pagina dice il nome del database che sta usando e la risposta
del server, con l'utente e l'host coperti).

### Cambiare database

**A cosa serve.** Spostare tutto il database del sito su un altro database e, a copia finita, far usare al sito quello
nuovo, senza toccare i file. Serve quando l'hosting ti chiede di cambiare database, quando passi a un piano con un database
più grande, o quando il database sta su un altro server MySQL o MariaDB. Si apre da **Impostazioni > Cambia database** ed è
solo per l'amministratore. Il database di adesso non viene mai cambiato né cancellato.

**Prima, nel pannello dell'hosting.** In cPanel apri **Database MySQL**:

1. in **Crea nuovo database** scrivi un nome (per esempio `nuovo`: cPanel lo chiama `account_nuovo`) e premi **Crea
   database**;
2. in **Aggiungi nuovo utente** scegli nome e password (annotali) e premi **Crea utente**;
3. in **Aggiungi utente al database** scegli l'utente e il database, premi **Aggiungi** e spunta **TUTTI I PRIVILEGI**.

**Poi, nel pannello di plumeCMS.**

![Cambia database: la prova della connessione riuscita](immagini/manuale-uso/27-cambia-db.jpg)

1. Nel riquadro **Il database nuovo** scrivi **Server** (quasi sempre `localhost`, senza `http://`), **Porta** (quasi sempre
   `3306`), **Nome del database** e **Utente** come li mostra cPanel (con la parte davanti al trattino basso), la **Password
   dell'utente** e il **Prefisso delle tabelle** (di partenza lo stesso di adesso: va bene così).
2. Premi **Prova la connessione**. Il pannello si collega, dice la versione del server, prova i permessi (crea e toglie una
   tabella di prova) e guarda se nel database nuovo ci sono già tabelle con quel prefisso. Se va bene compare **Connessione
   riuscita: pronto per la copia** con il riepilogo (1). Se no, l'errore dice cosa sistemare: utente o password sbagliati, il
   database che non esiste, il server che non risponde, un permesso che manca.
3. Se il database nuovo ha già tabelle con lo stesso prefisso, la pagina lo dice e chiede la spunta **Sostituisci le
   tabelle con questo prefisso nel database nuovo** (si sostituiscono solo quelle; le altre tabelle di quel database restano).
   Altrimenti scegli un altro prefisso.
4. Scrivi **La tua password** (quella con cui entri nel pannello) (2) e premi **Copia e passa al database nuovo** (3).
5. Lascia aperta la pagina: la copia va a giri, con la barra di avanzamento. Intanto i visitatori vedono **«Torno subito»** e
   il pannello mostra solo questa pagina, così nessuna modifica si perde. Su un sito normale ci vuole meno di un minuto.
6. Alla fine il pannello conta le righe di ogni tabella nei due database. Se tutto torna, salva una copia del file
   `includes/config.local.php` (si chiama `config.local.prima-<data>.php`, sta nella stessa cartella e non si apre da
   internet), scrive quello nuovo e prova il sito sul database nuovo. Se la prova non va, rimette il file di prima da solo.

![Il sito usa il database nuovo](immagini/manuale-uso/27-cambia-db-fatto.jpg)

7. Compare **Il sito usa il database nuovo** con quante tabelle e righe sono state copiate e la riga **Il database di prima
   resta intatto** (1). Il sito e il pannello funzionano subito; gli utenti e le password sono gli stessi.

**Dopo.** Il database di prima resta dov'è: plumeCMS non lo cancella mai. Guarda il sito per qualche giorno; quando sei
sicuro, eliminalo tu da cPanel (**Database MySQL**, **Elimina**). Se qualcosa non va, apri **Torna al database di prima** (2),
spunta la conferma, scrivi la tua password e premi il pulsante: il sito riprende il database di prima così com'era al momento
del passaggio. **Le modifiche fatte dopo il passaggio (articoli, contatti, messaggi dei form) stanno solo nel database nuovo.**

**Se il file del database non si può scrivere.** Su alcuni hosting il file `includes/config.local.php` è protetto. Allora,
a copia finita, la pagina dice **Ultimo passo: cambia a mano il file del database** e mostra cinque righe da incollare:

1. in cPanel apri **Gestione file**, la cartella del sito, poi `includes`;
2. clic destro su `config.local.php`, **Modifica** (se non si apre, prima **Permessi**: 644);
3. al posto delle righe che cominciano con `define('DB_HOST'`, `define('DB_NAME'`, `define('DB_USER'`, `define('DB_PASS'` e
   `define('CMS_PREFISSO'` incolla le cinque righe della pagina, e salva;
4. torna nel pannello e premi **Ho cambiato il file, controlla**.

Le righe contengono la password del database nuovo: non copiarle altrove. Finché non controlli il sito resta in «Torno
subito», al massimo un'ora; poi torna da solo sul database di prima.

**Se chiudi la pagina durante la copia**, la copia si ferma. Riaprendo **Cambia database** entro qualche minuto riprende da
dove era. Dopo 10 minuti il sito torna normale da solo sul database di prima, e la pagina dice **La copia si è fermata**:
**Ricomincia la copia** (con la tua password) la rifà da capo, **Annulla il cambio** cancella dal database nuovo le tabelle
copiate fin lì.

**Checklist del cambio**

- [ ] Ho fatto una copia del sito (sopra) prima di cominciare.
- [ ] Il database nuovo e il suo utente esistono, con tutti i privilegi.
- [ ] **Prova la connessione** dice "Connessione riuscita".
- [ ] Ho lasciato aperta la pagina fino a "Il sito usa il database nuovo".
- [ ] Ho aperto il sito e il pannello e funzionano.
- [ ] Dopo qualche giorno senza problemi elimino il database di prima da cPanel (mai prima).

**Problemi frequenti del cambio**

| Il pannello dice | Cosa fare |
|---|---|
| Utente o password del database nuovo sbagliati | Controlla in cPanel il nome esatto dell'utente (con la parte davanti al trattino basso) e riscrivi la password. |
| Il database «...» non esiste su quel server | Crealo in cPanel, oppure correggi il nome (anche la parte davanti al trattino basso). |
| Il server non risponde sulla porta ... | Quasi sempre il server è `localhost` e la porta `3306`. Un database su un altro server deve accettare collegamenti da questo. |
| L'utente si collega, ma non ha il permesso di ... | In cPanel, **Aggiungi utente al database** con **TUTTI I PRIVILEGI**. |
| Hai provato la connessione troppe volte | Aspetta dieci minuti: il limite c'è perché nessuno usi la pagina per cercare server altrui. |
| Questo è il database che il sito usa adesso | Hai scritto i dati del database di adesso: scegli il database nuovo, o almeno un altro prefisso. |
| Il numero di righe non torna | Qualcosa ha scritto nel database durante la copia. Riprova più tardi: il sito resta sul database di prima. |

**Checklist**

- [ ] Faccio una copia una volta al mese, e prima di ogni cambiamento grosso.
- [ ] Ne tengo una sul mio computer, fuori dal server.
- [ ] Dopo un ripristino guardo il riquadro dei file spostati da parte (o "Nessun file in più") e, se serve, la sezione
  **File messi da parte dai ripristini**.
- [ ] Dopo un ripristino leggo il registro: "Sito ripristinato", oppure il motivo per cui non si è fatto (il sito è come
  prima).
- [ ] Se il pannello dice che il database è vuoto, prendo la copia prima-del-ripristino con il gestore dei file e la importo
  con phpMyAdmin, come dice la pagina.

### Fare pulizia

**A cosa serve.** Col tempo sul server si accumulano cose che non servono più: copie di sicurezza vecchie, pacchetti già
installati, log lunghi, versioni vecchie delle pagine, contenuti dimenticati nel cestino, righe vecchie dei registri,
immagini caricate e mai usate. **Impostazioni > Pulizia** le trova, dice quanto pesa ognuna (anche il database, tabella per
tabella) e ti fa togliere tutto o solo una parte. È solo per l'amministratore, e niente si toglie da solo: decidi sempre tu,
dopo un riepilogo.

![La Pulizia: il totale in cima e la prima voce](immagini/manuale-uso/27-pulizia.jpg)

1. Apri **Impostazioni > Pulizia**. In cima, **Quanto si può liberare** (1): il peso che si toglie con le proposte di
   partenza e il peso del database. Aprendo **Il peso del database, tabella per tabella** vedi righe, dati e indici di ogni
   tabella del sito.
2. Sotto ci sono le voci, in tre gruppi: **File del sito**, **Database**, **Immagini**. Ogni voce dice in una riga cos'è,
   **Cosa perdi** se la togli, e la **Proposta**: quanti elementi e quanto pesano. Nelle voci con un elenco (2) le spunte
   dicono cosa si toglie: togline una per tenerla.
3. Dove c'è un numero (**Tieni gli ultimi**, **Più vecchi di (giorni)**) puoi cambiarlo: il riepilogo ricalcola con il
   numero che scrivi.
4. Spunta **Metti nel riepilogo** (3) nelle voci che vuoi togliere, poi premi **Prepara il riepilogo** (4), in fondo.
5. Il riepilogo dice **Stai per togliere** voce per voce, con il peso e cosa si perde, e **Per un totale di ...**. Niente è
   stato ancora tolto. Per snapshot, copie, immagini e database scrivi **La tua password** (quella con cui entri nel pannello).
6. Premi **Togli adesso**. Compare **Pulizia fatta: liberati ...** con quello che si è tolto per ogni voce. L'operazione è
   scritta nel registro di **Impostazioni > Sicurezza**.

**Le immagini non usate.** Nella voce **Immagini che nessuna parte del sito usa** premi **Controlla le immagini**: il pannello
cerca ogni immagine della libreria in pagine, articoli, header e footer, impostazioni, form, popup, email, addon e temi (ci
vogliono pochi secondi). Le immagini **forse usate** (per esempio con lo stesso nome in un'altra cartella, o citate solo in
una versione vecchia di una pagina) sono elencate a parte e non si propongono. Quelle non usate compaiono con l'anteprima e
**nessuna è spuntata**: guardale e spunta solo quelle che vuoi togliere. Se un altro sito mostra una tua immagine con un
collegamento diretto, lì sparisce.

**Cosa si può togliere sempre**

- **Pacchetti di aggiornamento già applicati**: il sito ha già tutto quello che portavano.
- **Log del sito**: quelli fermi da tempo e quelli archiviati si tolgono, quelli in uso si accorciano alle ultime 50 righe.
- **File dei contatti** (esportazioni e importazioni vecchie): sono dati personali, è meglio non tenerli. I contatti nel
  database restano tutti.
- **Tabelle rimaste da un ripristino o da un cambio interrotto**: copie di lavoro rimaste a metà, il sito non le usa.
- **File messi da parte dai ripristini**, se non devi recuperare niente.

**Cosa togliere con prudenza**

- **Snapshot degli aggiornamenti**: di partenza restano gli ultimi 3. Con 0 si tolgono tutti, anche l'ultimo, e il riepilogo
  chiede una seconda conferma: dopo non si può tornare indietro da nessun aggiornamento.
- **Copie del sito sul server**: di partenza resta la più recente. Prima scarica sul tuo computer quelle che vuoi tenere.
  Mentre un ripristino è in corso (o rimasto a metà) la voce è bloccata e lo dice.
- **Avanzi del cambio database**: dopo non si può più usare **Torna al database di prima**. Toglili solo quando il sito
  funziona da giorni sul database nuovo. Durante un cambio la voce è bloccata.
- **Versioni vecchie dell'editor**: di partenza restano le ultime 20 di ogni pagina (le versioni pubblicate e quelle con una
  nota scritta a mano restano sempre).
- **Contenuti nel cestino** da più di 30 giorni: si eliminano per sempre.
- **Righe vecchie dei registri** (almeno 30 giorni): gli accessi e i blocchi del registro di sicurezza restano; gli eventi
  della newsletter non si toccano mai, servono ai report.
- **Ottimizza le tabelle**: restituisce lo spazio vuoto rimasto dentro le tabelle dopo molte cancellazioni. Si fa per ultima;
  per qualche secondo le tabelle restano bloccate, meglio farlo quando il sito ha poche visite.

Quando si possono liberare più di 200 MB, la dashboard lo dice con un avviso e il link **Apri** alla Pulizia.

**Checklist della pulizia**

- [ ] Ho una copia del sito recente sul mio computer prima di togliere snapshot e copie.
- [ ] Ho letto **Cosa perdi** nelle voci che ho spuntato.
- [ ] Nelle immagini ho spuntato solo quelle che ho guardato.
- [ ] Ho letto il riepilogo prima di premere **Togli adesso**.
- [ ] Dopo la pulizia ho aperto il sito e qualche pagina del pannello: tutto come prima.

---

## 30. Controlla il server

**A cosa serve.** Sapere se l'hosting ha tutto quello che serve a plumeCMS: versione di PHP, estensioni, HTTPS, cron,
email, cartelle scrivibili, protezioni dei file. Non cambia niente: guarda e ti dice. Si apre da **Impostazioni >
Controlla il server**.

![Controlla il server](immagini/manuale-uso/28-server.jpg)

In cima, quante voci sono **a posto**, **da sapere** e **da sistemare**. Sotto, ogni voce con la spiegazione in parole
semplici. **Controlla di nuovo** rifà i controlli; **Manda un'email di prova** prova la posta.

### Google e IndexNow, provati dal tuo hosting

Il gruppo **Google e IndexNow** prova davvero, dal server dove gira il sito, i due servizi che avvisano i motori di
ricerca (capitolo 23):

- **Google Search Console**: se in SEO e AEO hai salvato il service account, il pannello chiede a Google le proprietà che
  vede. Verde: vede la tua. Rosso: ti dice cosa manca (di solito l'email del service account non è fra gli utenti della
  proprietà in Search Console). Giallo: non è collegato, e ti dice se il server raggiunge Google.
- **IndexNow**: se hai generato la chiave, il pannello legge da fuori il file della chiave (`https://tuosito.it/<chiave>.txt`)
  e prova a raggiungere `api.indexnow.org`. Rosso con "non raggiunge": l'hosting blocca le connessioni in uscita, e va
  chiesto all'assistenza.

Anche **Sito degli aggiornamenti** ora dice se il problema è il certificato HTTPS (scaduto, per un altro nome o di
un'autorità che il server non conosce) oppure se il sito non risponde.

### Le cose facili che mancano

Sempre, anche senza premere niente (subito sotto la testa della pagina, oppure in fondo, dopo i risultati, se hai premuto
**Controlla adesso**), il riquadro **Cose facili che mancano** guarda quattro cose che si sistemano in pochi minuti e che Google, gli strumenti che danno i voti ai siti e chi visita notano:

- **Strict-Transport-Security spenta**, solo se il sito è in https: dice ai browser di usare sempre https;
- **il logo nei dati del sito** (SEO e AEO, Organizzazione): Google lo mostra accanto al nome del sito;
- **almeno due profili social** (SEO e AEO, Chi sei sul web, o i profili dell'Organizzazione);
- **un modo per scriverti**: un link per l'email o per WhatsApp nell'header, nel footer o in una Barra contatti pubblicata.

![Le cose facili che mancano](immagini/manuale-uso/28-facili.jpg)

1. Leggi il titolo dell'avviso e, sotto, perché conta.
2. Premi il link (per esempio **Vai a SEO e AEO, Organizzazione**): si apre la pagina giusta, nel punto giusto. Sistemi lì e salvi:
   tornando qui l'avviso non c'è più.
3. Se hai deciso di non farlo, premi **Ho capito**: l'avviso si chiude per tutti gli amministratori del sito. Torna da solo se la
   situazione cambia (per esempio togli il logo dopo averlo messo, o aggiungi un profilo ma restano meno di due). **Mostrali di nuovo**
   riapre quelli chiusi.

Il pannello non accende niente da solo. Per Strict-Transport-Security vale la cautela di Sicurezza: accendila solo quando il
certificato funziona bene, perché se poi https si rompe i browser per sei mesi non aprono il sito in http.

Finché resta un avviso aperto, nella **Dashboard** c'è una riga sola che lo dice, con il link a questo riquadro:

![La riga della dashboard](immagini/manuale-uso/28-facili-dashboard.jpg)

1. **Apri** porta a Controlla il server, al riquadro delle cose facili.

**Checklist**

- [ ] Nessuna voce "da sistemare".
- [ ] Le voci "da sapere" le ho lette e capite.
- [ ] Se uso Search Console o IndexNow, il gruppo Google e IndexNow è verde.
- [ ] Il riquadro Cose facili che mancano è vuoto, oppure ho chiuso con Ho capito solo quello che ho deciso di non fare.

---

## Parte seconda: gli addon

Gli **addon** sono funzioni in più che arrivano con plumeCMS ma restano spente finché non le accendi. Un sito di un
parrucchiere vuole le prenotazioni, un'associazione gli eventi, una bottega il negozio: ognuno accende solo quello che
gli serve, e il pannello resta semplice.

| Capitolo | Addon | Per chi |
|---|---|---|
| 31 | Accendere e spegnere | tutti |
| 32 | Prenotazioni e appuntamenti | parrucchieri, estetiste, studi, consulenti |
| 33 | Eventi con iscrizione | associazioni, corsi, serate, visite guidate |
| 34 | Raccolta recensioni | chi ha clienti contenti e vuole farlo sapere |
| 35 | Vetrina prodotti | botteghe, artigiani, piccoli negozi |
| 36 | Statistiche delle visite | tutti |
| 37 | Area riservata (membri) | chi ha pagine e file solo per i suoi iscritti |
| 38 | Corsi online | formatori, scuole, chi insegna |
| 39 | Copia del sito altrove | tutti |
| 40 | Test e questionari | coach, studi, scuole, chi vuole far conoscere un servizio con un test |
| 41 | AI collegate | chi usa un'AI e vuole che legga il sito, faccia l'audit SEO e prepari bozze |
| 43 | Hubble, la console dei siti | chi segue più siti: si usa su hubble.plumecms.it, non si accende sul proprio sito |
| 44 | CRM | chi segue clienti e trattative, da solo o con dei commerciali, insieme alla newsletter |
| 45 | Il tuo marchio | agenzie che danno il sito ai clienti con il proprio nome: non è un addon, serve il blocco White label della licenza |

Il capitolo 42 (CRM Ads Evolution) è stato tolto con la 2.49.0: il numero resta vuoto, così i rimandi agli altri capitoli non cambiano.

**È una beta.** La 2.0.0 è la prima versione con gli addon: sono provati (nel browser, contro gli attacchi,
nell'installazione e nell'aggiornamento), ma non ancora su tanti siti veri. Ogni capitolo dice anche **cosa non c'è
ancora**. Se qualcosa non va come scritto qui, segnalalo.

Gli esempi raccontano attività vere (un salone, un'associazione, una bottega). Le schermate sono fatte sul sito di prova
"Studio Prova", con i dati dell'esempio: il nome in alto è quello.

Prima di accendere un addon che manda email (prenotazioni, eventi, recensioni, negozio, area riservata, corsi),
controlla che la posta del sito funzioni: **Impostazioni > Configurazione email**, email di prova (capitolo 25). Senza,
il sito lavora ma le email non partono.

---

## 31. Gli addon: accendere e spegnere

**A cosa serve.** Decidere quali funzioni in più usa il tuo sito. Si fa da una pagina sola, **Impostazioni > Addon**, ed
è solo per l'amministratore.

**Esempio.** Il salone "Forbici d'Oro" di Bologna vuole che i clienti prenotino dal sito: accende **Prenotazioni e
appuntamenti**.

Apri **Impostazioni > Addon**. C'è una carta per ogni addon, con il nome, due righe su cosa fa e il suo stato (**Spento**
o **Acceso**).

![Impostazioni > Addon: tutti spenti](immagini/manuale-uso/32-addon.jpg)

1. Sulla carta **Prenotazioni e appuntamenti** premi **Accendi**.

La pagina si ricarica:

![L'addon acceso, con la sua voce nel menu](immagini/manuale-uso/32-acceso.jpg)

2. Il messaggio verde: "«Prenotazioni e appuntamenti» è acceso: lo trovi nel menu a sinistra", e "tabelle a posto"
   (l'addon ha preparato il suo posto nel database).
3. La carta ha il bordo colorato e dice **Acceso**; il pulsante adesso è **Spegni**.
4. Nel menu a sinistra c'è la voce nuova, **Prenotazioni**, con le sue pagine.

Un addon acceso aggiunge anche i suoi **widget** all'editor (per esempio **Prenota**, nel gruppo "Dal sito") e, quando
serve, i suoi indirizzi al sito (per esempio `/negozio/` o `/corsi/`). Se metti in una pagina un widget di un addon che
non ha ancora niente da mostrare (Eventi senza eventi, Elenco corsi senza corsi, Prodotti senza prodotti), nell'editor
compare un riquadro tratteggiato che dice dove aggiungerli; chi visita il sito quel riquadro non lo vede mai.

Dove compare la voce di ogni addon nel menu:

| Addon | Voce del menu |
|---|---|
| Prenotazioni e appuntamenti | **Prenotazioni**, dopo Newsletter e form |
| Eventi con iscrizione | **Eventi**, dopo Newsletter e form |
| Raccolta recensioni | **Recensioni**, dopo Newsletter e form |
| Vetrina prodotti | **Vetrina**, dopo Media |
| Statistiche delle visite | **Statistiche**, subito dopo Dashboard |
| Area riservata | **Membri**, dopo Utenti |
| Corsi online | **Corsi**, dopo Membri |
| Copia del sito altrove | **Impostazioni > Copia altrove**, dopo Copia del sito |
| Test e questionari | **Test**, dopo Newsletter e form |

**Corsi online** ha bisogno dell'**Area riservata** (i corsi li seguono i membri): sulla sua carta c'è scritto "Richiede:
Area riservata (si accende da solo)", e infatti accendendo i Corsi si accende anche l'Area riservata.

### Spegnere

Premi **Spegni** sulla carta e conferma. L'addon sparisce: le sue voci dal menu, i suoi widget dalle pagine, i suoi
indirizzi dal sito. **I dati restano**: prenotazioni, prodotti, iscritti, recensioni sono ancora nel database e tornano
tutti quando lo riaccendi.

Una sola eccezione da ricordare: spegnendo l'**Area riservata**, le pagine e gli articoli "solo per i membri" tornano
visibili a tutti (capitolo 37).

Gli aggiornamenti di plumeCMS non accendono e non spengono niente: gli addon restano come li hai lasciati. Anche la
**Copia del sito** (capitolo 29) si ricorda quali addon erano accesi.

**Checklist**

- [ ] Ho acceso solo gli addon che uso davvero.
- [ ] Per ogni addon acceso c'è la sua voce nel menu, e l'ho aperta almeno una volta.
- [ ] Gli addon che mandano email: la posta del sito funziona (capitolo 25).
- [ ] So che spegnere un addon non cancella i suoi dati.

---

## 32. Prenotazioni e appuntamenti

**A cosa serve.** I clienti prenotano dal sito: scelgono il servizio, con chi (se siete in più di uno), il giorno e
l'ora fra quelli **davvero liberi**. Ricevono subito l'email di conferma, con il file per il calendario del telefono e un
link personale per annullare o spostare da soli. Il giorno prima arriva il promemoria. Tu ricevi un'email a ogni
prenotazione e vedi tutto nell'agenda del pannello.

Il sito non dà mai lo stesso orario a due persone: anche se due clienti premono **Prenota** nello stesso istante, uno
solo lo ottiene, e all'altro il sito chiede di sceglierne un altro.

**Esempio.** Il salone "Forbici d'Oro", in via dell'Indipendenza a Bologna. Anna lavora dal lunedì al sabato, 9-13 e
15-19; Marco dal lunedì al venerdì, 10-18. Offrono "Taglio donna" (45 minuti, 35 €, con 15 minuti per riordinare dopo)
e "Colore" (90 minuti, 60 €, solo Anna). Vogliono che si prenoti almeno 2 ore prima e che si possa annullare fino al
giorno prima.

Accendi l'addon (capitolo 31): nel menu compare **Prenotazioni** con sei pagine, **Agenda**, **Nuova prenotazione**,
**Prenotazioni**, **Servizi**, **Persone e orari** e **Impostazioni**. Finché mancano persone e servizi, ogni pagina ha in cima il riquadro
giallo **Per cominciare**, che dice cosa fare.

### Chi lavora e quando: Persone e orari

Apri **Prenotazioni > Persone e orari** e premi **Aggiungi una persona**.

![Una persona, con gli orari e le ferie](immagini/manuale-uso/33-persona.jpg)

1. **Nome**: "Anna". **Descrizione** è facoltativa ("Colore e trattamenti"); **Prende prenotazioni dal sito** resta
   spuntata.
2. **Orari della settimana**: trovi già 9:00-13:00, 15:00-19:00 dal lunedì al venerdì, 9:00-13:00 il sabato, domenica
   Chiuso. Per Anna vanno bene così. Si scrivono come nel widget Orari di apertura: due turni separati da una virgola,
   **Chiuso** (o vuoto) per un giorno libero.
3. **Ferie e giorni liberi**: le date in cui Anna non c'è, con **Dal**, **Al** e **Motivo**. Per un giorno solo lascia
   vuoto "Al".
4. Premi **Salva**.

Ripeti per Marco: dal lunedì al venerdì `10:00-18:00`, sabato e domenica `Chiuso`.

Se lavori da solo basta una persona: il sito non chiederà "con chi".

### Cosa si prenota: Servizi

Apri **Prenotazioni > Servizi** e premi **Aggiungi un servizio**.

![Un servizio nuovo](immagini/manuale-uso/33-servizio.jpg)

1. **Nome**: "Taglio donna".
2. **Durata (minuti)**: 45.
3. **Pausa dopo (minuti)**: 15. Il cliente non la vede: è il tempo per riordinare prima del cliente dopo.
4. **Prezzo (facoltativo)**: "35 €". Si scrive come vuoi che si legga.
5. **Chi lo fa**: lascia spuntati Anna e Marco.
6. Premi **Salva**.

Aggiungi **Colore**: durata 90, prezzo "60 €", e in **Chi lo fa** togli la spunta a Marco. L'elenco dei servizi dice
per ognuno durata, prezzo e chi lo fa.

![L'elenco dei servizi](immagini/manuale-uso/33-servizi.jpg)

Un servizio che per un po' non vuoi far prenotare: aprilo e togli la spunta **Si può prenotare dal sito**.

### Le regole: Impostazioni

Apri **Prenotazioni > Impostazioni**.

![Le impostazioni delle prenotazioni](immagini/manuale-uso/33-impostazioni.jpg)

1. **Anticipo minimo (ore)**: 2. Alle 10 il primo orario prenotabile è a mezzogiorno. Accanto: **Fino a quanti giorni
   avanti** (60) e **Un orario ogni (minuti)** (30: il sito propone 9:00, 9:30, 10:00...).
2. **Annullare o spostare dal sito fino a (ore prima)**: 24.
3. **Confermo io ogni prenotazione a mano**: lasciala spenta e le prenotazioni sono subito confermate. Accesa, il cliente
   riceve prima "richiesta ricevuta", e la conferma arriva quando premi **Conferma** nel pannello. Sotto: **Il cliente
   può scegliere con chi** e **Manda il promemoria il giorno prima**.
4. **Avvisi delle prenotazioni a**: l'email del salone, "salone@forbicidoro.it". Vuoto: l'indirizzo degli avvisi del
   sito. Rispondendo all'avviso scrivi al cliente; il pulsante **Apri nel pannello** c'è solo se lo accendi in Configurazione
   email (capitolo 25, "Gli avvisi che ricevi").
5. **Indirizzo dell'attività**: "Via dell'Indipendenza 10, Bologna". Esce nelle email e nel calendario del cliente.

Più in basso: **Una frase in più nelle email di conferma** ("Se arrivi in ritardo di più di 15 minuti..."), la **Pagina
dell'informativa privacy** (con **Scegli dal sito**: cerca `privacy`) e le **Chiusure di tutta l'attività** (Natale, ferie di agosto, inventario): in quei giorni
nessuno si prenota. Premi **Salva**.

### Il calendario sul sito: il widget Prenota

Crea una pagina "Prenota" (capitolo 9) e, nel gruppo **Dal sito** dei widget, aggiungi **Prenota**.

![Il widget Prenota nell'editor](immagini/manuale-uso/33-widget.jpg)

6. Nel pannello **Modifica** cambi il **Titolo**, il **Testo sopra il calendario** e il **Testo del pulsante**. In
   **Servizio** puoi fissarne uno solo (per una pagina "Prenota il colore"); in **Con chi** puoi fissare una persona.
7. Premi **Pubblica**, e metti la pagina nel menu (capitolo 17).

Sul sito il cliente fa così:

![Il cliente sceglie servizio, persona, giorno e ora](immagini/manuale-uso/33-sul-sito.jpg)

1. Sceglie il **Servizio** (con durata e prezzo).
2. Sceglie **Con chi**: una persona, oppure "Chi è libero".
3. Sceglie il **giorno** fra le due settimane mostrate (le frecce portano alle due dopo). I giorni chiusi o pieni sono
   barrati.
4. Sceglie l'**ora**: sotto compare il riepilogo, "Hai scelto: Taglio donna, lunedì 2 novembre alle 10:00 con Anna".
5. Scrive nome, email e telefono (le note sono facoltative), spunta la privacy e **Sono una persona**, e preme
   **Prenota**.

Arriva alla sua pagina personale: "Prenotazione fatta", con il riepilogo e i pulsanti **Aggiungi al calendario**,
**Sposta l'appuntamento** e **Annulla la prenotazione**.

![La pagina personale della prenotazione](immagini/manuale-uso/33-fatta.jpg)

### Cosa riceve il cliente

- Subito: l'email **Prenotazione confermata**, con servizio, giorno, ora, indirizzo, il file per il calendario
  (qui sotto) e il pulsante per la sua pagina, dove può annullare o spostare. Se confermi tu a mano, prima riceve
  "Richiesta di prenotazione ricevuta".
- Il giorno prima: il **promemoria**.
- Se sposta o annulla: un'email che lo conferma. Anche tu ricevi un avviso.

Spostare e annullare dal sito si può fino al limite delle Impostazioni (24 ore prima, nell'esempio); dopo, la pagina gli
dice di telefonare. Annullando, il sito chiede "Vuoi davvero annullare?".

### Il calendario del cliente si aggiorna da solo

Nelle email di **conferma**, **spostamento** e **annullamento** c'è un allegato: `appuntamento.ics` (o
`annullamento.ics`). Sul telefono e sul computer il cliente lo apre con un tocco e l'appuntamento entra nel suo
calendario (Google Calendar, Calendario di Apple, Outlook). Molti programmi di posta lo riconoscono da soli e mostrano il
pulsante per aggiungerlo al calendario direttamente nell'email.

Quando sposti l'appuntamento (o lo sposta il cliente dal suo link), la nuova email porta un allegato che il calendario
riconosce come **lo stesso appuntamento**: lo sposta, invece di aggiungerne un altro. Quando lo annulli, l'allegato lo
toglie dal calendario. Il link **Aggiungi al calendario** nell'email resta, per chi preferisce scaricare il file.

*Da verificare con le prime email vere: è provato leggendo le email arrivate a un server di prova, non con Gmail,
Outlook o il Calendario di Apple veri.*

### Una prenotazione presa al telefono

Un cliente chiama il salone e chiede un taglio per giovedì. Lo scrivi tu, dal pannello, mentre sei al telefono: il sito
ti mostra gli orari liberi, gli stessi che vede chi prenota dal sito, e da quel momento quell'orario non lo offre più a
nessun altro.

**Esempio.** Paolo Verdi chiama alle 10: vuole un taglio da Anna giovedì mattina. Non ha l'email (o non vuole darla).

![Nuova prenotazione, scritta dal pannello](immagini/manuale-uso/33-nuova.jpg)

1. Nel menu a sinistra apri **Prenotazioni > Nuova prenotazione**. (La trovi anche come **+ Nuova prenotazione** in alto
   in ogni pagina delle Prenotazioni, e nell'agenda di un giorno come **+ Nuova prenotazione in questo giorno**.)
2. Nel riquadro **1. Cosa, con chi, quando**:
   - in **Servizio** scegli "Taglio donna";
   - in **Con chi** scegli "Anna" (oppure lascia **Chi è libero**);
   - in **Giorno** scegli giovedì.
   A ogni scelta la pagina si aggiorna da sola. Puoi anche premere **Giorno prima** e **Giorno dopo**.
3. Nel riquadro **2. L'ora** compaiono gli orari liberi come pulsanti: 9:00, 9:30... Premi 10:00: il pulsante si
   colora. (Con **Chi è libero**, sotto ogni ora c'è il nome di chi la prenderà.)
4. Nel riquadro **3. Il cliente** scrivi **Nome e cognome** ("Paolo Verdi") e **Telefono** ("051 123456"). L'email la
   lasci vuota. In **Nota** puoi scrivere qualcosa che vedi solo tu, per esempio "Preferisce Anna, capelli lunghi".
5. Premi **Salva la prenotazione**.
6. Si apre la scheda della prenotazione. In alto compare: "Prenotazione salvata: Paolo Verdi, giovedì ... alle 10:00 con
   Anna. Nessuna email al cliente." Nella scheda, accanto a "Prenotata il", c'è **scritta dal pannello**.

Se in un giorno non c'è più posto, la pagina lo dice e ti propone **il primo giorno libero**.

**Con l'email: il cliente riceve la conferma.** Se il cliente ti dà l'email, scrivila nel campo **Email (facoltativa)** e
lascia la spunta **Manda al cliente l'email di conferma**. Riceve la stessa email di chi prenota dal sito, con il file
per il calendario e il link per annullare o spostare da solo; il giorno prima gli arriva il promemoria. Senza email non
riceve niente: se sposti o annulli il suo appuntamento, il pannello ti ricorda di **avvisarlo tu per telefono**.

**Un orario fuori dagli orari di lavoro.** A volte vuoi fare un'eccezione: un cliente affezionato alle 8:15, prima
dell'apertura, o un sabato in cui di solito sei chiuso.

1. Nel riquadro **2. L'ora** premi l'ultimo pulsante, **Un altro orario**.
2. Compare un avviso: un orario fuori dai posti liberi lo segni sotto la tua responsabilità.
3. Scrivi l'**Ora** (8:15) e scegli **Con chi** (qui è obbligatorio).
4. Compila il cliente e premi **Salva la prenotazione**. Il messaggio dice "È fuori dagli orari liberi".

Anche così il sito **non** ti lascia segnare due appuntamenti insieme per la stessa persona: se a quell'ora (o in parte
di quell'ora) Anna ha già un cliente, compare "Anna a quell'ora ha già un appuntamento" e niente viene salvato. I campi
che hai scritto restano: cambi l'ora e premi di nuovo **Salva la prenotazione**.

### L'agenda e le prenotazioni nel pannello

**Prenotazioni > Agenda** mostra la settimana, un giorno per colonna (al telefono uno sotto l'altro). Con l'addon CRM acceso
(dalla 2.51.0) è anche il calendario del CRM: le attività con il giorno e l'ora ci stanno accanto alle prenotazioni, con la scritta
**CRM**, e il commerciale la apre per vedere solo le sue (capitolo 44).


![L'agenda della settimana](immagini/manuale-uso/33-agenda.jpg)

1. Ogni prenotazione, con ora, nome, servizio e persona. Un clic la apre.
2. **‹ Settimana prima**, **Oggi** e **Settimana dopo ›** cambiano settimana; **Giorno** mostra un giorno solo, con telefono, email e note (lì i pulsanti diventano **Giorno prima** e **Giorno dopo**).

**Prenotazioni > Prenotazioni** è l'elenco, con le linguette **Prossime**, **Da confermare**, **Passate**,
**Annullate**, **Tutte** e la ricerca per nome, email o telefono. Un clic apre la scheda:

![La scheda di una prenotazione](immagini/manuale-uso/33-scheda.jpg)

3. **Sposta**: nuovo giorno e nuova ora (deve essere un orario libero), poi **Sposta e avvisa il cliente**.
4. **Annulla**: un **Messaggio per il cliente** facoltativo ("Ci scusiamo: quel giorno siamo chiusi per un
   imprevisto"), poi **Annulla e avvisa il cliente**. Il messaggio arriva nella sua email.

In cima alla scheda, secondo il momento, compaiono anche **Conferma** (se le confermi a mano), **Non si è presentato**
(dopo l'ora dell'appuntamento; se l'hai premuto per sbaglio, **Si è presentato (era un errore)**) ed **Elimina i dati**
(per un appuntamento passato o annullato, se il cliente chiede di cancellare i suoi dati).

Un appuntamento confermato, passata l'ora, diventa da solo **Svolto**. Promemoria e appuntamenti svolti li fa il cron
frequente, ogni 5 minuti (capitolo 26): controlla in **Impostazioni > Log cron** che giri.

**Cosa non c'è ancora (beta).** Non ci sono pagamenti né caparre online, servizi con più persone insieme, appuntamenti
oltre la mezzanotte.

**Checklist**

- [ ] L'addon è acceso e nel menu c'è **Prenotazioni**.
- [ ] Ogni persona ha gli orari giusti e le sue ferie.
- [ ] Ogni servizio ha durata, pausa e "Chi lo fa".
- [ ] Impostazioni: anticipo, limite per annullare, email degli avvisi, indirizzo, chiusure dell'attività.
- [ ] La posta del sito funziona (capitolo 25).
- [ ] Il widget **Prenota** è in una pagina pubblicata, e la pagina è nel menu.
- [ ] Ho fatto una prenotazione di prova con la mia email: la conferma è arrivata e il file del calendario si apre.
- [ ] La prenotazione di prova è nell'Agenda; l'ho annullata dal link dell'email.
- [ ] Ho scritto una prenotazione da **Nuova prenotazione**: la scheda dice "scritta dal pannello".
- [ ] Per chi prenota al telefono senza email: mi ricordo di avvisarlo a voce se cambia qualcosa.

---

## 33. Eventi con iscrizione

**A cosa serve.** Serate, corsi, laboratori, visite guidate con i posti contati. Ogni evento ha la sua pagina sul sito,
con data, luogo, descrizione e il modulo per iscriversi. Chi si iscrive può prendere più posti (per sé e per un amico).
Quando i posti finiscono si entra in **lista d'attesa**: se qualcuno si cancella, il primo che aspetta entra da solo e
riceve l'email. Il giorno prima arriva il promemoria. Nel pannello vedi gli iscritti, segni le presenze, scarichi
l'elenco e scrivi a tutti.

**Esempio.** L'associazione "Colli Bolognesi" organizza una serata di degustazione il venerdì alle 21, nella sede di via
Rizzoli 1 a Bologna: 30 posti, al massimo 2 a persona, 15 € a testa. Le iscrizioni chiudono il giovedì sera.

Accendi l'addon (capitolo 31): nel menu compare **Eventi**, con **Eventi**, **Iscritti** e **Impostazioni**.

### Le impostazioni

Apri **Eventi > Impostazioni**:

- **Avvisi delle iscrizioni a**: l'email dell'associazione, "info@collibolognesi.it" (vuoto: l'indirizzo degli avvisi
  del sito; il pulsante **Apri gli iscritti** nell'avviso c'è solo se lo accendi, capitolo 25, "Gli avvisi che ricevi");
- **Pagina dell'informativa privacy** (con **Scegli dal sito**: cerca `privacy`);
- **Mandami un'email a ogni iscrizione e cancellazione**: spunta se vuoi saperlo subito;
- **Manda agli iscritti il promemoria il giorno prima**: lasciala spuntata;
- **Una frase in più nelle email di conferma**, per esempio "All'ingresso diciamo il tuo nome: non serve stampare niente".
- **Metti prezzo e rinvii nei dati per Google** (dalla 2.66.0, spenta di partenza): il prezzo scritto nell'evento ("15 € a
  persona", "Gratis") diventa il prezzo che Google mostra accanto all'evento, con "esaurito" quando i posti finiscono; un evento
  pubblicato e poi spostato a un altro giorno risulta rinviato, con la data di prima.

Premi **Salva**.

### Scrivere l'evento

Apri **Eventi > Eventi** e premi **Aggiungi un evento**.

![Un evento nuovo](immagini/manuale-uso/34-evento.jpg)

1. **Titolo**: "Serata di degustazione".
2. **Inizio**: il giorno e l'ora (21:00). **Fine** è facoltativa.
3. **Luogo**: "Sede dell'associazione"; accanto **Indirizzo** ("Via Rizzoli 1, Bologna"), **Prezzo** ("15 € a persona")
   e **Foto**: premi **Scegli dai Media** e scegli la foto, o caricane una nuova dalla stessa finestra (capitolo 7).
   **Descrizione**: testo semplice, una riga
   vuota fa un paragrafo nuovo.
4. **Posti in tutto**: 30 (0 = senza limite).
5. **Posti al massimo per persona**: 2.
6. **Iscrizioni chiuse dal**: il giovedì alle 20:00. Vuoto: si chiudono all'inizio dell'evento. Sotto lascia spuntata
   **Lista d'attesa quando è pieno**; l'**Indirizzo della pagina** si fa da solo dal titolo.
7. **Stato**: **Pubblicato**. Una **Bozza** sul sito non si vede; **Annullato** lo dice nella pagina e chiude le
   iscrizioni.
8. Premi **Salva**.

![Evento salvato: il messaggio dice l'indirizzo della sua pagina](immagini/manuale-uso/34-salvato.jpg)

9. Il messaggio verde dice l'indirizzo della pagina dell'evento: `/evento/serata-di-degustazione/`.

### Sul sito

Per mostrare gli eventi in una pagina usa i widget del gruppo **Dal sito**:

- **Eventi con iscrizione**: l'elenco dei prossimi eventi, con i posti rimasti e il link **Iscriviti**;
- **Iscrizione all'evento**: il riquadro di un evento solo, con il modulo. In **Evento** scegli quale (vuoto: il
  prossimo).

![Il widget Eventi con iscrizione, in una pagina "Eventi"](immagini/manuale-uso/34-elenco.jpg)

La pagina dell'evento ha data, luogo, prezzo, i posti che restano e il modulo:

![La pagina dell'evento, con il modulo](immagini/manuale-uso/34-pagina.jpg)

1. Il riquadro con **Quando**, **Dove**, **Prezzo** e **Posti**: "30 posti liberi", "Ultimo posto libero", oppure "Al
   completo" con la lista d'attesa.
2. **Quanti posti**: fino al massimo per persona.
3. Con nome, email, privacy e **Sono una persona**, si preme **Iscriviti**.

![Iscritto: la pagina personale](immagini/manuale-uso/34-iscritta.jpg)

Chi si iscrive vede "Sei iscritto" e riceve l'email **Iscrizione confermata**, con il riepilogo, il link **Aggiungi al
calendario** e il pulsante per la sua pagina, da cui può cancellarsi (il suo posto va al primo in lista d'attesa). Se
l'evento è pieno riceve **Sei in lista d'attesa**, con il suo numero in fila; se si libera un posto, **Si è liberato un
posto: sei iscritto**. Il giorno prima, il promemoria.

Se qualcuno chiede più posti di quelli rimasti, il sito gli dice quanti ne restano. La stessa email non si iscrive due
volte allo stesso evento. Google legge da solo data, luogo e organizzatore dalla pagina dell'evento.

### Gli iscritti nel pannello

Apri **Eventi > Iscritti** e scegli l'evento nella tendina **Evento**.

![Gli iscritti di un evento](immagini/manuale-uso/34-iscritti.jpg)

In alto: quanti posti sono presi ("2 su 30 posti presi da 1 iscritti"). Per ogni iscritto: posti, stato (Iscritto, In
lista d'attesa con il numero, Cancellato).

1. **Presente** e **Assente**: la sera dell'evento, per segnare chi è venuto. **Cancella** toglie un'iscrizione (alla
   persona arriva l'email, e chi aspetta entra).
2. **Scarica CSV**: l'elenco, da aprire con Excel.
3. **Scrivi a tutti gli iscritti**: **Oggetto** e **Messaggio** (testo semplice), poi **Manda**. Ognuno lo riceve con il
   suo nome e il riepilogo dell'evento. Spunta **Anche a chi è in lista d'attesa** se serve.

Se aumenti i **Posti in tutto** di un evento pieno, i primi in attesa entrano da soli e ricevono l'email: il messaggio
verde dice quanti. Un evento con iscritti non si elimina: mettilo **Annullato** e scrivi agli iscritti.

**Cosa non c'è ancora (beta).** Il pagamento dei posti online: il prezzo si scrive, si paga come sempre (all'ingresso,
con un bonifico). Non ci sono biglietti con il codice QR, eventi che si ripetono (ogni data è un evento a sé) né domande
in più nel modulo. Gli inviti a lasciare una recensione dopo un evento partono da soli se lo scegli in Raccolta
recensioni (capitolo 34, "Dopo un evento").

**Checklist**

- [ ] L'addon è acceso e la posta del sito funziona.
- [ ] Impostazioni: email degli avvisi, promemoria.
- [ ] L'evento ha data e ora giuste, luogo e indirizzo, posti in tutto e per persona, chiusura, lista d'attesa, ed è
  **Pubblicato**.
- [ ] La pagina dell'evento si apre e dice i posti giusti.
- [ ] Il widget **Eventi con iscrizione** è in una pagina del menu.
- [ ] Mi sono iscritto con la mia email: la conferma è arrivata; mi sono cancellato e il posto è tornato.
- [ ] La sera dell'evento: **Iscritti**, **Presente** e **Assente**.

---

## 34. Raccolta recensioni

**A cosa serve.** Qualche giorno dopo il servizio i clienti ricevono un'email "Com'è andata?" con cinque stelle da
cliccare. Si apre una pagina del tuo sito dove lasciano le stelle e due righe. Le recensioni arrivano nel pannello: tu
le **approvi** o le rifiuti, puoi **rispondere**, e quelle approvate escono sul sito con il widget **Recensioni dal
sito**. A chi è contento (per esempio 4 o 5 stelle) il sito propone anche di lasciarla su Google.

Ogni link è personale, vale per una recensione sola e scade (30 giorni, si cambia). In fondo a ogni email c'è **Non
scrivermi più**: chi lo preme non riceve più inviti.

**Esempio.** Il centro estetico "Rosa" a Bologna vuole chiedere una recensione a due clienti affezionate, Giulia e
Paola, dopo un trattamento viso, e proporre Google a chi dà almeno 4 stelle.

Accendi l'addon (capitolo 31): nel menu compare **Recensioni**, con **Da approvare e approvate**, **Inviti** e
**Impostazioni**.

### Le impostazioni

Apri **Recensioni > Impostazioni**.

![Le impostazioni delle recensioni](immagini/manuale-uso/35-impostazioni.jpg)

In cima, **Chiedi da solo dopo ogni appuntamento svolto**: con l'addon Prenotazioni acceso, ogni appuntamento svolto
prepara un invito (non per chi non si è presentato o ha annullato). Se Prenotazioni è spento, accanto c'è scritto.

1. **Dopo quanti giorni**: 2, dall'appuntamento. Accanto, **Il link vale (giorni)**: 30. Più sotto, **Oggetto** e
   **Testo** dell'email: c'è già un testo, riscrivilo con le tue parole.
2. **Il link per lasciare una recensione su Google**: lo trovi nel Profilo dell'attività su Google, "Chiedi
   recensioni". Comincia con `https://`.
3. **Proponilo a chi dà almeno**: 4 stelle. Sotto, **Mandami un'email a ogni recensione nuova** e **A questo
   indirizzo**.
4. Premi **Salva**.

Dalla 2.66.0, sotto il link di Google, due spunte: **Se il campo è vuoto, usa il link "Scrivi una recensione su Google" della sede
principale** (quello scritto in SEO e AEO > Sedi) e **Metti il link di Google anche nell'email "Com'è andata?"**.

Più in basso, **Dati per Google**: **Metti voto medio e recensioni nei dati per Google dei prodotti e dei corsi**. Con la spunta, le
stelle delle recensioni approvate legate a un prodotto della Vetrina o a un corso (vedi sotto, "Parla di") entrano nei dati di quel
prodotto o corso: Google può mostrarle nei risultati. Le stelle dell'attività in generale non vanno nei dati, perché Google non le
mostra per le recensioni raccolte sul proprio sito.

### Chiedere a mano a dei clienti

Apri **Recensioni > Inviti**.

![Chiedere una recensione a dei clienti](immagini/manuale-uso/35-inviti.jpg)

1. **Indirizzi email, uno per riga**. Puoi scrivere anche il nome: `Giulia Rossi <giulia.rossi@esempio.it>`, e l'email
   comincerà con "Ciao Giulia". Al massimo 200 alla volta.
2. **Servizio (facoltativo)**: "Trattamento viso". L'email chiede "Com'è andato Trattamento viso?".
3. **Quando parte**: **Subito** oppure **Fra 2 giorni**.
4. Spunta **Sono miei clienti e mi hanno dato il loro indirizzo**: si può scrivere solo a loro.
5. Premi **Metti in coda**. Il messaggio dice quanti inviti sono in coda e quali indirizzi sono stati saltati
   (sbagliati, già invitati, o persone che hanno chiesto di non ricevere queste email).

Gli inviti partono al prossimo giro del cron (ogni 5 minuti). Per mandarli subito:

![Gli inviti mandati](immagini/manuale-uso/35-coda.jpg)

6. Il messaggio verde: "Fatto: 2 inviti mandati".
7. Il pulsante **Manda adesso quelli arrivati alla loro ora**, sopra l'elenco degli inviti.

L'elenco dice per ognuno: In coda (e quando parte), Mandato (e fino a quando vale il link), Recensione lasciata,
Annullato. Un invito in coda si può **Annullare**; uno non usato si può **Eliminare**.

### Dopo un evento

Se usi anche l'addon **Eventi con iscrizione** (capitolo 33), qualche giorno dopo una serata, un corso o un laboratorio
gli iscritti ricevono l'email "Com'è andata?" con le stelle, come i clienti delle prenotazioni.

**Esempio.** Venerdì c'è la "Serata dei vini", con venti iscritti. Vuoi chiedere un parere solo a chi è venuto davvero.

1. Apri **Recensioni > Impostazioni**.
2. Nel riquadro **Quando chiedere** lascia la spunta **Chiedi da solo dopo ogni evento**. (Se l'addon Eventi è spento,
   accanto c'è scritto.)
3. In **Dopo un evento, a chi** scegli **Solo a chi segno Presente in Eventi > Iscritti**.
4. In **Dopo quanti giorni** lascia 2: vale per gli appuntamenti e per gli eventi, e si conta dalla fine.
5. Premi **Salva**.
6. Durante la serata (o nei giorni dopo) apri **Eventi > Iscritti**, scegli la serata e premi **Presente** accanto a chi
   è venuto (**Assente** per chi non è venuto).
7. Due giorni dopo la fine della serata, a chi è segnato Presente parte l'email "Com'è andata?". In **Recensioni >
   Inviti** li vedi con **Dopo un evento** e il titolo dell'evento.

Le presenze puoi segnarle anche il giorno dopo: l'invito parte lo stesso. Se segni Assente qualcuno per sbaglio, il suo
invito si ferma; rimettilo Presente e riparte (sempre uno solo).

Se scegli **A tutti gli iscritti (tranne chi segno Assente)**, l'email arriva a tutti gli iscritti tranne chi segni
Assente: comodo se le presenze non le segni mai.

Chi cancella l'iscrizione non riceve l'invito. Se annulli l'evento o lo sposti più avanti, gli inviti non ancora partiti
si fermano; partono dopo la nuova data. Chi ha chiesto "Non scrivermi più" non riceve niente, come sempre.

### Cosa vede la cliente

L'email "Com'è andata?" ha cinque stelle: un clic su una stella apre la pagina del sito con quel voto già scelto.

![La pagina per lasciare la recensione](immagini/manuale-uso/35-modulo.jpg)

1. Le stelle, già scelte (si possono cambiare).
2. **Com'è andata?**: due righe.
3. **Il nome da mostrare**: il sito propone "Giulia R." (nome e iniziale). Sotto, il consenso alla pubblicazione.
4. **Manda la recensione**.

![Grazie, e la proposta di Google](immagini/manuale-uso/35-grazie.jpg)

Con almeno 4 stelle, dopo il grazie compare "Ti va di lasciarla anche su Google?", con il suo testo da copiare e il
pulsante **Lasciala su Google**. Lo stesso link usato una seconda volta dice "Grazie, l'hai già lasciata"; un link
scaduto dice che è scaduto.

### Approvare, rispondere, rifiutare

Apri **Recensioni > Da approvare e approvate**. La linguetta dice quante aspettano; sotto ci sono **Da approvare**,
**Approvate**, **Rifiutate** e **Tutte**.

![Le recensioni da approvare](immagini/manuale-uso/35-approva.jpg)

1. **Approva**: la recensione esce sul sito.
2. **Rifiuta**: non esce. **Elimina** la cancella (per esempio se chi l'ha scritta chiede di toglierla).

Sotto ogni recensione, **La tua risposta**: scrivila e premi **Salva la risposta**. Sul sito esce sotto la recensione,
con il nome del sito.

Con la Vetrina o i Corsi accesi, sotto ogni recensione c'è anche **Parla di**: scegli il prodotto o il corso di cui parla (per
esempio "Prodotto: Tazza smaltata") e premi **Salva**. Lasciato su "l'attività in generale", la recensione resta solo sul sito.

### Sul sito: il widget Recensioni dal sito

Nell'editor, gruppo **Marketing**, aggiungi **Recensioni dal sito** in una pagina (per esempio "Dicono di noi"). Il voto
medio con le stelle, le schede con stelle, testo, nome e mese, e sotto la tua risposta. Puoi scegliere quante mostrarne,
solo quelle da 4 stelle in su, le colonne, e il pulsante per Google.

![Il widget Recensioni dal sito](immagini/manuale-uso/35-sul-sito.jpg)

Le stelle non vanno nei dati per Google: Google non le mostra per le recensioni che un'attività raccoglie sul proprio
sito. (Il widget **Recensioni** del capitolo 8, scritto a mano, resta: questo è quello che si riempie da solo.)

**Cosa non c'è ancora (beta).** Gli inviti partono da soli dopo le prenotazioni (capitolo 32) e dopo gli eventi
(capitolo 33), non dopo gli ordini della vetrina (capitolo 35): per quelli si usano gli **Inviti** a mano. Non si possono
allegare foto alle recensioni, né importare quelle di Google.

**Checklist**

- [ ] L'addon è acceso e la posta del sito funziona.
- [ ] Impostazioni: giorni, validità, testo dell'email, link di Google (https), avvisi.
- [ ] Con Prenotazioni acceso: **Chiedi da solo dopo ogni appuntamento svolto** è spuntata.
- [ ] Con Eventi acceso: **Chiedi da solo dopo ogni evento** è spuntata, ho scelto "solo a chi segno Presente" oppure "a
  tutti gli iscritti", e segno le presenze in **Eventi > Iscritti**.
- [ ] In **Recensioni > Inviti** compaiono gli inviti **Dopo un evento**.
- [ ] Ho mandato un invito alla mia email: è arrivato, le stelle aprono la pagina.
- [ ] La recensione di prova è arrivata nel pannello; l'ho approvata e ho risposto.
- [ ] Il widget **Recensioni dal sito** è in una pagina pubblicata.

---

## 35. Vetrina prodotti

**A cosa serve.** Un piccolo negozio dentro il sito. I clienti guardano i prodotti, li mettono nel carrello e ti mandano
una **richiesta d'ordine**, con un numero. Tu la ricevi nel pannello e per email. Il cliente paga come preferisci tu:
bonifico, alla consegna o al ritiro, oppure con il tuo link di PayPal o di Stripe.

Il sito **non incassa da solo**: quando vedi il pagamento arrivato, segni l'ordine come **Pagato**. Così non servono
contratti con servizi di pagamento né chiavi segrete nel sito. I prezzi e i totali li calcola sempre il server: un
cliente non può cambiarli.

**Esempio.** Anna ha una bottega di ceramiche a Bologna, "Bottega Rossi". Vende tazze e grembiuli: spedizione a 7 €,
gratis sopra i 60 €, oppure ritiro in bottega. I clienti pagano con il bonifico o con PayPal.

Accendi l'addon (capitolo 31): nel menu, dopo **Media**, compare **Vetrina** con **Ordini**, **Prodotti**,
**Categorie** e **Impostazioni del negozio**.

### Le impostazioni del negozio

Apri **Vetrina > Impostazioni del negozio**.

![Le impostazioni del negozio](immagini/manuale-uso/36-impostazioni.jpg)

1. **Il negozio sul sito**: il **Nome del negozio** ("Bottega") è il titolo della pagina; l'**Indirizzo** resta
   `negozio`, e il negozio si apre da `www.tuosito.it/negozio/`. Sotto, la **Frase sotto il titolo**: "Ceramiche fatte a
   mano a Bologna."
2. **Consegna**: lascia spuntate **Spedizione con costo fisso** e **Ritiro in negozio (gratis)**. **Costo della
   spedizione**: 7,00; **Gratis da**: 60,00 (vuoto: mai). Nelle due frasi scrivi i tempi del corriere e dove e quando si
   ritira.
3. **Pagamento**, **Bonifico bancario**: l'**IBAN** (gli spazi si tolgono da soli) e **Intestato a**. Sotto, **Pagamento
   alla consegna o al ritiro**, se lo accetti.
4. **Link di pagamento (PayPal.me o Stripe Payment Link)**: spuntalo e incolla il tuo link, per esempio
   `https://paypal.me/bottegarossi`. Con PayPal.me l'importo dell'ordine si aggiunge da solo; con Stripe crea un Payment
   Link con "Lascia che il cliente scelga l'importo". Il link deve cominciare con `https://`.

Più in basso: le **Condizioni di vendita** (c'è un testo di partenza: completalo con chi vende, tempi di consegna,
recesso di 14 giorni, resi e garanzia; escono in `/negozio/condizioni/`), **I dati dell'attività** (nome, indirizzo,
partita IVA, telefono, email: escono in fondo alle email degli ordini), **Gli ordini nuovi arrivano a** e l'**IVA
predefinita**. I prezzi si scrivono IVA inclusa, in euro. Premi **Salva le impostazioni**: compare "Impostazioni del
negozio salvate". Se qualcosa non va (un IBAN sbagliato, un link senza https) la pagina lo dice in rosso e non salva.

Dalla 2.66.0 c'è anche il riquadro **Spedizione e resi per Google**: con la spunta **Metti spedizione e resi nei dati per Google**
(spenta di partenza) i dati di ogni prodotto dicono quanto costa la spedizione in Italia, in quanti giorni arriva (**Arriva in
almeno** e **Arriva al massimo in**, giorni lavorativi) e come funzionano i resi (**Giorni per rendere**, 0 se non accetti resi, e
chi paga la spedizione del reso). Google li mostra nei risultati accanto al prezzo.

### Le categorie

Apri **Vetrina > Categorie**. In **Nuova categoria** scrivi "Tazze" e premi **Aggiungi la categoria**; poi "Grembiuli".
Le categorie diventano i bottoni in cima al negozio; la **Posizione** decide l'ordine.

### I prodotti

Apri **Vetrina > Prodotti** e premi **+ Nuovo prodotto**. Una tazza scontata, con due foto e 3 pezzi:

![Un prodotto nuovo](immagini/manuale-uso/36-prodotto.jpg)

1. **Nome**: "Tazza smaltata". Sotto, la **Frase breve** ("Fatta a mano, 300 ml") e la **Descrizione**.
2. **Prezzo**: 18,00.
3. **Prezzo scontato**: 15,00. Sul sito il 18 esce barrato.
4. **Le foto** si aggiungono in due modi: **Scegli dai Media** prende una foto già caricata (o la carica dalla
   finestra, capitolo 7) e la mette nell'elenco; **Oppure carica dal computer** ne prende anche più di una insieme (JPG,
   PNG o WebP). Ogni foto ha **Principale** (quella della griglia e di Google) e **Togli**. Le foto aggiunte si salvano
   con **Salva il prodotto**; si alleggeriscono da sole e finiscono anche in Media.
5. **Scorte**: 3. Scendono da sole a ogni ordine; a zero il prodotto risulta esaurito. Vuote: non le conti.
6. **In evidenza**: la tazza comparirà nel widget Prodotti. Sopra, **Sul sito** resta spuntato; più a destra, in
   **Categorie**, spunta "Tazze".
   Dalla 2.66.0 ci sono anche **Marca** e **Codice a barre GTIN/EAN**, facoltativi: finiscono nei dati per Google del prodotto. Il
   codice si copia dalla confezione; se una cifra è sbagliata il pannello lo dice e non salva.
7. Premi **Salva il prodotto**.

Un grembiule con le taglie: nome "Grembiule da bottega", prezzo 25,00, una foto, categoria "Grembiuli". Nel riquadro
**Varianti**:

![Le varianti del grembiule](immagini/manuale-uso/36-varianti.jpg)

1. **Prima caratteristica**: "Taglia" (la seconda, per esempio "Colore", è facoltativa). Poi una riga per variante: S
   con scorte 1, M con scorte 0, L.
2. Il **prezzo** di una variante: la L costa 30,00. Vuoto vale il prezzo del prodotto.
3. Le **scorte** di una variante: la M è a 0, quindi esaurita.

Servono più righe? Salva: ne compaiono altre tre vuote. Un prodotto finito che non conti: spunta **Esaurito**, resta
visibile ma non si ordina. Per toglierlo dal sito senza cancellarlo, togli **Sul sito**.

![L'elenco dei prodotti](immagini/manuale-uso/36-prodotti.jpg)

### Il negozio, come lo vede un cliente

`www.tuosito.it/negozio/`: il titolo, la frase, il pulsante **Carrello**, le categorie e la tendina **Ordina**.

![Il negozio sul sito](immagini/manuale-uso/36-negozio.jpg)

Un clic su un prodotto apre la sua pagina:

![La pagina di un prodotto](immagini/manuale-uso/36-scheda.jpg)

1. Foto, prezzo, disponibilità, la variante (se c'è) e la **quantità**.
2. **Aggiungi al carrello**.

![Il carrello](immagini/manuale-uso/36-carrello.jpg)

3. Nel carrello si cambiano le quantità (poi **Aggiorna il carrello**) o si toglie un prodotto (**Togli**). Il totale
   comprende la spedizione: qui è gratis, perché si arriva a 60 €.
4. **Procedi con l'ordine**.

![La richiesta d'ordine](immagini/manuale-uso/36-ordine.jpg)

5. I dati del cliente; con **Spedizione** anche l'indirizzo (con **Ritiro in negozio** l'indirizzo sparisce e il totale
   cambia).
6. Il **pagamento**: Bonifico, alla consegna o al ritiro, oppure il link.
7. La spunta su condizioni di vendita e privacy, poi **Sono una persona**.
8. **Invia la richiesta d'ordine**.

![Grazie, con il numero dell'ordine e come pagare](immagini/manuale-uso/36-grazie.jpg)

La pagina "Grazie, abbiamo ricevuto la tua richiesta" dà il numero (per esempio `2026-0001`) e come pagare: IBAN e
causale "Ordine 2026-0001", oppure il pulsante che apre PayPal con l'importo giusto. Il cliente riceve subito un'email con
il riepilogo e le istruzioni; tu ricevi l'avviso con i suoi dati (se rispondi all'avviso, la risposta va al cliente; per questo il pulsante **Apri l'ordine
nel pannello** c'è solo se lo accendi, capitolo 25, "Gli avvisi che ricevi").

Il carrello non chiede di registrarsi. Il sito lo ricorda per 30 giorni con un cookie tecnico, solo da quando si
aggiunge un prodotto.

### Gestire gli ordini

Apri **Vetrina > Ordini**: in alto i filtri per stato con il numero di ordini (**Nuovo (1)**), poi la ricerca per nome,
email o numero. In Dashboard, nel riquadro **Richieste e form**, c'è anche il numero degli **ordini nuovi**.

![Gli ordini](immagini/manuale-uso/36-ordini.jpg)

Un clic sul numero apre l'ordine: a sinistra prodotti, totali, cliente, indirizzo, pagamento e note; a destra **Cambia lo
stato**.

![Un ordine: cambiare lo stato](immagini/manuale-uso/36-stato.jpg)

1. **Stato**: scegli il nuovo stato.
2. **Manda un'email al cliente**: lasciala spuntata.
3. **Messaggio in più nell'email** (facoltativo): "Grazie, il bonifico è arrivato", oppure il numero di spedizione del
   corriere.
4. **Salva lo stato**.

| Stato | Quando | Cosa legge il cliente |
|---|---|---|
| Nuovo | appena arrivato | riepilogo e come pagare |
| Pagato | hai visto il bonifico o il pagamento PayPal o Stripe | che il pagamento è arrivato |
| Spedito | il pacco è partito (o è pronto per il ritiro) | che l'ordine è partito, o che può venire a ritirarlo |
| Consegnato | è arrivato | che risulta consegnato |
| Annullato | non si fa più | che l'ordine è annullato |

Annullare un ordine **rimette in magazzino** i pezzi. Sotto, nella **Storia**, ogni cambio con data e ora; **Rimanda il
riepilogo al cliente** rimanda la prima email.

**Preventivi del CRM (dalla 2.52.0).** Con il CRM acceso, nei preventivi (capitolo 44) le righe si prendono dai prodotti
pubblicati del negozio (nome, prezzo senza IVA, aliquota) e i dati di chi emette sono quelli scritti in **Le impostazioni del
negozio** (nome dell'attività, indirizzo, partita IVA, email, telefono). Un prodotto cambiato dopo non cambia i preventivi già
fatti.

### I widget nell'editor

Gruppo **Negozio**: **Prodotti** (una griglia: in evidenza, di una categoria, gli ultimi arrivati o in offerta, quanti e
in quante colonne) e **Carrello** (l'icona con il numero di pezzi: mettila nell'header, in Editor > Header e footer). Per
il menu, aggiungi un link a `/negozio/` (capitolo 17).

**Cosa non c'è ancora (beta).** Il **pagamento con carta automatico**: il sito non incassa e non riceve la conferma da
PayPal o Stripe, il pagamento lo controlli tu e segni **Pagato**. Non ci sono ancora codici sconto, fatture, costi di
spedizione per peso o per zona, spedizioni fuori dall'Italia, account dei clienti con lo storico degli ordini (il
cliente ha il link del suo ordine nell'email). I prodotti non compaiono nella ricerca del sito.

**Checklist**

- [ ] La Vetrina è accesa e la posta del sito funziona: un ordine di prova ha portato le due email.
- [ ] Consegna, almeno un metodo di pagamento, IBAN o link controllati, indirizzo degli avvisi.
- [ ] Condizioni di vendita complete (recesso di 14 giorni, resi, tempi) e dati dell'attività con la partita IVA.
- [ ] Nella pagina Privacy un paragrafo sugli ordini: quali dati chiedi e perché.
- [ ] Ogni prodotto ha prezzo, almeno una foto, una categoria e le scorte (o vuote se non le conti).
- [ ] Il negozio è nel menu; il widget **Carrello** nell'header, se vuoi.
- [ ] Ho fatto un ordine di prova dal telefono e poi l'ho annullato (le scorte sono tornate).
- [ ] A ogni pagamento ricevuto: **Pagato**; a ogni spedizione: **Spedito**, con il numero del corriere.

---

## 36. Statistiche delle visite

**A cosa serve.** Sapere quante persone visitano il sito, quali pagine leggono, da dove arrivano (Google, Facebook, una
newsletter) e se usano il telefono o il computer. Le conta il sito stesso: **niente cookie, niente servizi esterni,
nessun indirizzo IP salvato**. Per questo non serve il banner dei cookie.

**Esempio.** Anna, di "Bottega Rossi", ha mandato la newsletter d'autunno con un link al sito e ha pubblicato un post su
Facebook. Vuole sapere quante persone sono arrivate da ognuno, e quali pagine guardano.

Accendi l'addon (capitolo 31): nel menu, subito sotto **Dashboard**, compare **Statistiche** con **Visite** e
**Impostazioni e privacy**. Da quel momento il sito conta: le visite di prima non ci sono.

**Tu non conti.** Le pagine che apri mentre sei entrato nel pannello (con lo stesso browser) non si contano, e nemmeno i
robot dei motori di ricerca, le anteprime dei link (WhatsApp, Facebook...) e le pagine che non esistono. Per veder
crescere i numeri, apri il sito dal telefono o da una finestra in incognito.

### Leggere le statistiche

Apri **Statistiche > Visite**.

![Le statistiche degli ultimi 7 giorni](immagini/manuale-uso/37-visite.jpg)

In alto il periodo: **Ultimi 7 giorni**, **Ultimi 30 giorni**, **Ultimi 90 giorni**, oppure le date in **dal** e **al**
con **Mostra**. Sotto, il periodo scelto e quello prima, con cui si confronta. Poi:

- **i tre numeri**: **visite** (le pagine aperte), **visitatori** (persone diverse, giorno per giorno: chi torna il
  giorno dopo conta di nuovo) e **pagine per visitatore**, ognuno con il numero del periodo prima;
- **Giorno per giorno**: le barre sono le visite, la linea i visitatori; **Vedi i numeri giorno per giorno** apre la
  tabella;
- **Pagine più viste**, con **Entrati da qui**: per quante persone quella è stata la prima pagina del giorno;
- **Da dove arrivano**: il sito da cui la persona è arrivata (google.com, m.facebook.com...). **Diretto o sconosciuto**:
  indirizzo scritto a mano, un preferito, un'app che non lo dice (WhatsApp, molte app di posta);
- **Campagne**: le visite arrivate da link con le etichette utm (qui sotto);
- **Dispositivi**: computer, telefono, tablet.

1. **Scarica il CSV** salva tutti i numeri del periodo in un file che si apre con Excel.

In **Dashboard**, nel riquadro **Richieste e form**, ci sono anche **visite oggi** e **visite, 7 giorni**.

### Contatti dal sito: chi ti chiama, ti scrive o apre WhatsApp

Dalla 2.72.0 il riquadro **Contatti dal sito**, in Statistiche > Visite, conta quante volte chi visita ha toccato un link per
telefonarti, per scriverti un'email o per aprire WhatsApp, e da quale pagina. Vale per tutti i link di questo tipo: la Barra
contatti, i pulsanti dell'header e del footer, i link nei testi.

**Esempio.** Anna vuole sapere se la pagina Contatti funziona o se le persone la chiamano già dalla home.

![Contatti dal sito](immagini/manuale-uso/37-contatti.jpg)

1. In alto i tre numeri del periodo scelto (gli stessi 7, 30 o 90 giorni della pagina): **clic su Telefono**, **su Email** e **su
   WhatsApp**, ognuno con il numero del periodo prima.
2. Sotto, la tabella **per pagina**: da dove sono partiti i clic, con i tre tipi in colonna.
3. **Vedi i clic giorno per giorno** apre la tabella dei giorni.

Si conta solo il tipo e la pagina: mai il numero o l'email del link, mai chi è stato. Niente cookie: non serve cambiare il banner.
Come per le visite non contano i robot, chi è entrato nel pannello e chi ha chiesto Do Not Track (se l'hai acceso); due clic di
fila sullo stesso link contano uno, e la stessa persona conta al massimo 30 clic in un'ora. Un clic non vuol dire una telefonata
fatta: dice che la persona ci ha provato.

Se il riquadro dice **Nessun clic in questo periodo** e nel sito non ci sono link per chiamare o scrivere, aggiungili: per esempio
con il widget Barra contatti nell'editor, o con un pulsante nell'header.

### Quanto rende una newsletter o un post: i link con le etichette utm

Per riconoscere chi arriva dalla newsletter, aggiungi al link tre etichette:

`https://www.bottegarossi.it/?utm_source=newsletter&utm_medium=email&utm_campaign=autunno`

- `utm_source`: da dove (newsletter, facebook, instagram, volantino);
- `utm_medium`: il mezzo (email, social, qr);
- `utm_campaign`: il nome della campagna (autunno, natale-2026).

Nel riquadro **Campagne** compare la riga "newsletter, email, autunno" con le persone arrivate. Usa lettere, numeri e
trattini, senza spazi. Per un volantino con il codice QR: `utm_source=volantino&utm_medium=qr`.

### Impostazioni e privacy

Apri **Statistiche > Impostazioni e privacy**.

![Impostazioni e testo per l'informativa](immagini/manuale-uso/37-impostazioni.jpg)

1. **Tieni i numeri per**: 3 mesi, 6 mesi, 13 mesi (va bene quasi sempre: confronti un anno con l'altro), 2 anni o 5
   anni. Ogni notte i giorni più vecchi si cancellano da soli.
2. **Rispetta Do Not Track e Global Privacy Control**: chi ha chiesto al browser di non essere tracciato non si conta.
   Non è obbligatorio (le statistiche non tracciano nessuno); acceso, i numeri escono un po' più bassi. Premi **Salva**.

A destra, il **Testo per l'informativa privacy**: un paragrafo già scritto che spiega cosa si conta e cosa no. Un clic
sul riquadro lo copia: incollalo nella pagina Privacy del sito. Se cambi le impostazioni, il testo cambia: copialo di
nuovo. Se il sito è di un'attività, fallo rileggere a chi cura la vostra privacy.

**Cosa non c'è.** Il paese e la città di chi visita (servirebbe un servizio esterno, per scelta no). Due persone dietro
la stessa rete (un ufficio) con lo stesso browser contano come una. Se il sito sta dietro una cache (una CDN), le pagine
servite dalla cache non si contano.

**Come fa a contare le persone senza cookie?** Per ogni visita il sito calcola un codice anonimo dall'indirizzo di rete
e dal browser, mescolati con un valore casuale che cambia ogni giorno e poi si cancella. Il codice serve solo a non
contare due volte la stessa persona nello stesso giorno: non si può risalire a chi è, e il giorno dopo è un altro.

**Con il CRM (dalla 2.52.0).** Se nel CRM accendi **Chi è sul sito adesso** (capitolo 44), le Statistiche registrano anche le
visite dei contatti della newsletter che hanno cliccato un link di una campagna o di un'automazione, sono iscritti e hanno dato il
consenso al tracciamento: per loro il sito usa un cookie con un codice firmato. In **Impostazioni e privacy** compare la nota
**C'è un'eccezione** e nel testo per l'informativa il paragrafo "Riconoscimento dei contatti della newsletter": copialo nella
pagina Privacy prima di accendere la funzione. Tutte le altre visite restano anonime, come prima. Se spegni le Statistiche, il
CRM non riconosce più nessuno.

**Checklist**

- [ ] Le Statistiche sono accese e nel menu c'è **Statistiche**.
- [ ] Ho aperto il sito dal telefono (fuori dal pannello) e la visita c'è.
- [ ] Ho scelto per quanto tenere i numeri, e se rispettare Do Not Track.
- [ ] Il testo per l'informativa è nella pagina Privacy del sito.
- [ ] I link di newsletter, social e volantini hanno le etichette utm.

---

## 37. Area riservata (membri)

**A cosa serve.** I visitatori del sito si creano un account: si iscrivono con la loro email, entrano con una password e
trovano pagine, articoli e file che gli altri non vedono. Sono **membri del sito**, non utenti del pannello: non possono
mai entrare nel pannello né cambiare il sito.

**Esempio.** Lo studio di yoga "Yoga Ponte" a Bologna vuole dare ai suoi soci una pagina "Sequenze da fare a casa" e il
"Calendario delle lezioni 2027" in PDF. Chi non è socio vede solo il titolo e l'invito a iscriversi.

Accendi l'addon (capitolo 31): nel menu, dopo **Utenti**, compare **Membri**, con **Elenco dei membri**, **Contenuti e
file riservati** e **Impostazioni**. Il sito ha da subito quattro indirizzi nuovi (al posto di `www.tuosito.it` metti il
tuo):

| Indirizzo | A cosa serve |
|---|---|
| `www.tuosito.it/accedi/` | entrare con email e password |
| `www.tuosito.it/iscriviti/` | crearsi un account (non c'è con "Solo su invito") |
| `www.tuosito.it/area-riservata/` | la pagina del membro: contenuti, file, profilo |
| `www.tuosito.it/password-dimenticata/` | scegliere una password nuova |

Se una tua pagina ha già uno di questi indirizzi, con l'addon acceso vince la pagina dell'area riservata.

### Chi può iscriversi

Apri **Membri > Impostazioni**.

![Le impostazioni dell'area riservata](immagini/manuale-uso/38-impostazioni.jpg)

1. **Chi può iscriversi**: **Aperta a tutti** (chi si iscrive conferma l'email ed è subito dentro), **Aperta, ma approvo
   io** (dopo la conferma l'account aspetta che tu lo attivi) oppure **Solo su invito** (gli account li crei tu).
2. **Il testo per chi non è entrato**: la frase che legge chi apre una pagina riservata senza essere entrato. Per Yoga
   Ponte: "Questa pagina è per i soci di Yoga Ponte: entra con la tua email, oppure iscriviti, è gratis." Sotto, **Il
   messaggio in cima all'area riservata** (facoltativo) e **Mandami un'email per ogni nuova iscrizione**.
3. Premi **Salva**.

### Pagine, articoli e file solo per i membri

Prepara prima quello che vuoi riservare: la pagina "Sequenze da fare a casa" (scritta e pubblicata come le altre) e il
PDF del calendario, caricato in **Download** con la spunta **Riservato** (capitolo 22). Poi apri **Membri > Contenuti e
file riservati**.

![Le pagine e gli articoli riservati](immagini/manuale-uso/38-riservati.jpg)

1. Nel riquadro **Pagine e articoli** spunta "Sequenze da fare a casa". La home non si può riservare.
2. Premi **Salva i contenuti riservati**.

![I file per i membri](immagini/manuale-uso/38-file.jpg)

3. Nel riquadro **File per i membri** spunta il calendario (ci sono solo i file riservati di Download).
4. Premi **Salva i file per i membri**.

Chi non è entrato, aprendo la pagina, vede il titolo, la tua frase e i pulsanti **Accedi** e **Iscriviti**. Il testo no,
e nemmeno i motori di ricerca lo leggono.

![Una pagina riservata, vista da chi non è entrato](immagini/manuale-uso/38-chiusa.jpg)

Chi preme Accedi e scrive email e password torna proprio a quella pagina, aperta.

**Dove non compare più.** Dalla 2.1.0 un contenuto solo per i membri, **titolo e riassunto compresi**, per chi non è
entrato non compare più nella ricerca del sito, nel blog, nelle pagine delle categorie e dei tag, negli archivi, nel feed
RSS, nella sitemap e nei widget degli articoli (come Griglia di contenuti). Un membro collegato lo vede nella ricerca,
nel blog, nelle categorie, nei tag, negli archivi e nei widget, come gli altri contenuti. Il feed, la sitemap e i file
per le intelligenze artificiali (llms.txt e llms-full.txt) non lo hanno mai: così Google e Bing non lo trovano da lì.

> Se spegni l'addon, le pagine e gli articoli riservati tornano visibili a tutti.

### Solo per i membri, dalla scheda del contenuto

Un articolo o una pagina si rende riservato anche dalla sua scheda, senza passare da Membri.

![Il riquadro Area riservata nella scheda](immagini/manuale-uso/38-scheda.jpg)

1. Apri **Articoli** (o **Pagine**) e fai clic sul titolo: si apre la scheda.
2. Nella colonna di destra c'è il riquadro **Area riservata** con la spunta **Solo per i membri**.
3. Spuntala e premi **Aggiorna** (o **Pubblica**). Per renderlo di nuovo di tutti: togli la spunta e **Aggiorna**.
4. In **Membri > Contenuti e file riservati** lo trovi spuntato anche lì: sono la stessa scelta.

La **home** non si può rendere riservata: la spunta è spenta e c'è scritto "La home resta di tutti". Il riquadro lo vede
solo l'**amministratore**, come le pagine Membri: il redattore non lo vede.

### Mettere "Accedi" sul sito

Il modo più semplice è il widget **Accesso membri** (gruppo **Dal sito**), in una pagina o nell'header (Editor > Header
e footer). Qui è in una pagina "Area soci":

![Il widget Accesso membri](immagini/manuale-uso/38-widget.jpg)

7. Nel pannello **Modifica** scegli i testi (**Testo per chi è fuori**, **Testo per chi è dentro**), se mostrare anche
   **Iscriviti**, se salutare per nome chi è dentro, lo stile del pulsante e l'allineamento. Poi **Pubblica**.

Chi è fuori vede **Accedi** (e **Iscriviti**, se le iscrizioni sono aperte); chi è dentro vede "Ciao, Chiara" e **Area
riservata**. In alternativa metti nel menu un link a `/accedi/` (capitolo 17).

### Come si iscrive un visitatore

![L'iscrizione](immagini/manuale-uso/38-iscriviti.jpg)

1. In `/iscriviti/` scrive nome ed **email**.
2. Sceglie una **password** di almeno 12 caratteri e la ripete; spunta la privacy e **Sono una persona**.
3. Preme **Crea il mio account**.

Compare "Controlla la tua email". Arriva l'email **Conferma la tua iscrizione**: preme il pulsante, poi **Confermo
l'iscrizione**, ed è dentro.

![L'area riservata del membro](immagini/manuale-uso/38-area.jpg)

Nella sua area trova **Da leggere** (i contenuti riservati), **File da scaricare**, **Il mio profilo** ed **Esci**. Dal
profilo cambia il nome, l'email (conferma dal link che arriva al nuovo indirizzo), la password, oppure **Cancella il mio
account** (sparisce tutto). Se dimentica la password, **Password dimenticata?** nella pagina Accedi gli manda un link
valido 60 minuti.

Con **Aperta, ma approvo io**, dopo la conferma legge che l'iscrizione aspetta la tua approvazione, e a te arriva
l'email **Nuova iscrizione da approvare**.

### Gestire i membri

Apri **Membri > Elenco dei membri**: i filtri per stato (Attivi, In attesa, Sospesi...), la ricerca per nome o email, e
per ogni membro i pulsanti.

![L'elenco dei membri](immagini/manuale-uso/38-elenco.jpg)

| Pulsante | Cosa fa |
|---|---|
| **Attiva** | attiva un account in attesa o sospeso; al membro arriva l'email "Il tuo account è attivo" |
| **Sospendi** | il membro non entra più, e se era dentro esce subito; i suoi dati restano |
| **Elimina** | cancella il membro e tutti i suoi dati (anche l'avanzamento nei corsi). Non si torna indietro |
| **Rimanda l'invito** | per chi è stato invitato e non ha ancora scelto la password |

**Invita una persona**: scrivi nome ed email e premi **Invita**. Le arriva un'email con il pulsante per scegliere la
password (vale 7 giorni): scelta la password, è dentro. Funziona con ogni tipo di iscrizione.

**Esporta**: **Scarica l'elenco (CSV)**, da aprire con Excel. Sono dati personali: tienili al sicuro. Il numero dei **Membri attivi** è anche in Dashboard, nel riquadro **Richieste e form**.

**Cosa non c'è ancora (beta).** Non ci sono livelli diversi di membri (tutti vedono gli stessi contenuti riservati) né
abbonamenti a pagamento.

**Checklist**

- [ ] La posta del sito funziona (capitolo 25): ai membri arrivano le email di conferma.
- [ ] L'addon è acceso e nel menu c'è **Membri**.
- [ ] Ho scelto chi può iscriversi e scritto il testo per chi non è entrato.
- [ ] Contenuti e file riservati sono spuntati e salvati (da Membri o dal riquadro **Area riservata** della scheda); da
  una finestra in incognito vedo solo il titolo.
- [ ] Da una finestra in incognito il contenuto riservato non c'è nella ricerca (`/?s=` con il titolo), nel blog, in
  `/sitemap.xml` e in `/feed/`; da membro collegato la ricerca lo trova.
- [ ] Sul sito c'è un modo per arrivare ad Accedi (widget **Accesso membri** o voce di menu).
- [ ] Mi sono iscritto con un'email di prova: la conferma arriva, e dopo sono dentro.
- [ ] L'informativa privacy parla anche degli account del sito.

---

## 38. Corsi online

**A cosa serve.** Mettere sul sito dei corsi fatti di lezioni: testo, video e materiali da scaricare. Li seguono i
**membri** dell'area riservata (capitolo 37): ognuno vede quante lezioni gli mancano, riprende da dove era e, alla fine,
riceve un **certificato** con un codice che chiunque può verificare.

**Esempio.** Luca Neri, fotografo e formatore, mette online "Fotografia per cominciare": due moduli, tre lezioni brevi, una
scheda in PDF. Sara, una sua allieva, lo segue dal telefono e alla fine scarica il certificato.

Accendi l'addon (capitolo 31). I Corsi hanno bisogno dell'Area riservata, che si accende da sola:

![Corsi acceso, e con lui l'Area riservata](immagini/manuale-uso/39-acceso.jpg)

Nel menu, dopo **Membri**, compare **Corsi**. Sul sito l'elenco dei corsi è a `www.tuosito.it/corsi/`.

### Creare il corso

Apri **Corsi**.

![Un corso nuovo](immagini/manuale-uso/39-nuovo.jpg)

1. Nel riquadro **Nuovo corso** scrivi il titolo: "Fotografia per cominciare".
2. Premi **Crea il corso**. Il corso nasce in bozza, con un primo modulo vuoto, e si apre la sua pagina.

![La pagina del corso, con il programma](immagini/manuale-uso/39-corso.jpg)

A sinistra, **Il corso**: **Titolo**, **Indirizzo**, **Descrizione** (due o tre frasi su cosa si impara), **Immagine**
(facoltativa: premi **Scegli dai Media**, capitolo 7) e **Chi può seguirlo**: **Tutti i membri**, oppure **Solo i membri a
cui lo assegno**.

1. **Stato**: lascia **Bozza** finché il corso non è pronto, poi **Pubblicato**, e premi **Salva il corso**.

A destra, il **Programma**: un corso è fatto di **moduli** (i capitoli) e ogni modulo di **lezioni**.

2. Cambia il nome del primo modulo ("Le basi") e premi **Salva** accanto.
3. Sotto il modulo scrivi il titolo di una lezione ("La luce") e premi **Aggiungi lezione**: si apre la scheda della
   lezione.
4. Per un altro modulo ("Pratica"): **Nome del modulo nuovo**, poi **Aggiungi modulo**.

**Modifica** riapre una lezione, **Elimina** la toglie.

**Farsi trovare su Google.** Nella pagina **Corsi**, a destra, il riquadro **Motori di ricerca** (dalla 2.66.0): spunta **Pagine
dei corsi visibili ai motori di ricerca** e premi **Salva**. La pagina di presentazione di ogni corso pubblicato entra in Google
e nella sitemap, con i dati del corso (nome, descrizione, corso online e, con l'addon Recensioni, le stelle delle recensioni legate
al corso). Le lezioni restano sempre riservate ai membri. È spenta di partenza.

### Cambiare l'ordine trascinando

Nel riquadro **Programma** ogni modulo e ogni lezione ha a sinistra una **maniglia**: sei puntini (&#10303;).

1. Metti il mouse (o il dito) sulla maniglia di una lezione, tieni premuto e trascina la lezione dove la vuoi: più su,
   più giù, anche dentro un altro modulo (anche vuoto).
2. Lascia andare. Sotto la spiegazione del Programma compare "Ordine salvato." Non c'è niente da premere.
3. Allo stesso modo si spostano i moduli interi, dalla maniglia accanto al loro nome.

Le frecce **&uarr;** e **&darr;** restano: spostano di un posto alla volta, e si usano anche con la tastiera (tasto Tab
fino alla freccia, poi Invio). I membri seguono le lezioni nell'ordine del programma, modulo dopo modulo.

Se compare "L'ordine non è stato salvato" (o "Ordine non salvato: riprova"), la pagina si ricarica da sola con l'ordine
giusto: riprova.

### Scrivere una lezione

![La scheda di una lezione](immagini/manuale-uso/39-lezione.jpg)

1. **Testo della lezione**: si scrive con l'editor visuale, come una pagina del sito (qui sotto, "Il testo con l'editor
   visuale").
2. **Video**: l'**Indirizzo di YouTube o Vimeo** (copialo dalla barra del browser mentre guardi il video), oppure
   **Carica un video** (.mp4 o .webm, fino al limite del server scritto sotto: lo vede solo chi segue il corso).
3. **Materiali da scaricare**: spunta i file. Sono i file **riservati** di Download: lì si caricano, con la spunta
   Riservato.
4. **Durata** (facoltativa): "10 minuti". In **Dove sta** scegli anche il modulo.
5. Premi **Salva la lezione**. Con **Vedi sul sito**, in alto, la guardi come la vedrà un membro.

### Il testo con l'editor visuale

Il testo di una lezione si scrive come una pagina del sito, con l'**editor visuale** (capitolo 8): titoli, testo,
immagini, elenchi, pulsanti, video, schede, tabelle e tutti gli altri widget. Non serve l'HTML.

**Esempio.** La lezione "La luce".

![Il testo della lezione nell'editor visuale](immagini/manuale-uso/39-lezione-editor.jpg)

1. Apri **Corsi**, il corso "Fotografia per cominciare", e nel **Programma** premi **Modifica** accanto alla lezione
   "La luce" (o aggiungi una lezione nuova: si apre la sua pagina).
2. Nella pagina della lezione, a destra, metti il video e la durata come prima.
3. A sinistra, sotto il titolo, c'è **Testo della lezione**. Premi **Scrivi il testo con l'editor visuale**. (Il
   pulsante salva anche titolo, video e materiali della pagina.)
4. Si apre l'editor. Nella tela vedi la lezione come la vedrà il membro: in alto il nome del modulo, il numero della
   lezione (per esempio "lezione 1 di 3") e il titolo; sotto, un widget Testo con scritto "Scrivi qui il testo della
   lezione".
5. Fai doppio clic sul testo: a sinistra, nella scheda **Modifica**, si apre la casella del testo. Scrivi, per esempio:
   "La luce migliore arriva presto, appena dopo l'alba."
6. Per aggiungere altro, trascina un widget dalla scheda **Widget** (per esempio **Titolo** o **Immagine**) nella tela.
7. Premi **Pubblica** in alto a destra. Compare "Pubblicata alle ...". (Con **Salva bozza** il membro non vede ancora
   niente di nuovo.)
8. Premi la freccia in alto a sinistra: torni alla pagina della lezione, che adesso dice **Pubblicato**. Il pulsante
   diventa **Modifica il testo con l'editor visuale** (con una bozza non pubblicata, **Continua con l'editor visuale**).

Per vedere la lezione come un membro premi **Vedi la pagina** nell'editor (o **Vedi sul sito** nella pagina della
lezione). Nella finestra **Impostazioni** dell'editor c'è solo il titolo: indirizzo, video, materiali e modulo si
cambiano nella pagina della lezione. **Revisioni** tiene ogni salvataggio, come per le pagine (capitolo 12).

**Le lezioni scritte prima, in HTML.** Le lezioni scritte con la versione 2.0.0 restano come sono: i membri le vedono
uguali. Nella loro pagina, sotto **Testo della lezione**, vedi il testo di prima e il pulsante **Apri il testo
nell'editor visuale**.

1. Premi **Apri il testo nell'editor visuale**.
2. Il testo entra nell'editor così com'è: in un widget **Testo** se è testo semplice (paragrafi, grassetto, elenchi,
   link); in un widget **HTML** se ha cose che il widget Testo non tiene (una tabella, un video incorporato).
3. È una **bozza**: finché non premi **Pubblica**, i membri vedono il testo di prima. La pagina della lezione lo dice:
   "Bozza non pubblicata. I membri vedono ancora il testo di prima."
4. Sistemalo con calma e premi **Pubblica**.

Niente si perde: il testo di prima resta salvato. Se vuoi tornare indietro, nell'editor apri **Revisioni** e premi
**Torna al contenuto della scheda**: la lezione torna al testo di prima.

### Chi segue il corso

Con **Tutti i membri**, ogni membro trova il corso pubblicato. Con **Solo i membri a cui lo assegno**, nel riquadro **Chi
segue il corso** scegli il membro nella tendina **Assegna il corso a**, lascia la spunta per mandargli l'email e premi
**Assegna**: riceve "Hai un corso nuovo". **Togli** glielo toglie (il suo avanzamento resta, se glielo riassegni).

Per far entrare un allievo che non è ancora membro: **Membri > Elenco dei membri > Invita una persona** (capitolo 37).

### Cosa vede l'allieva

In `/corsi/` e nella sua area riservata, sotto **I miei corsi**, le schede dei corsi con la barra dell'avanzamento.

![Il programma, visto da un membro](immagini/manuale-uso/39-programma.jpg)

1. Nella pagina del corso, il programma con il segno sulle lezioni fatte e il pulsante **Inizia** (poi **Riprendi da
   dove eri**).

![Una lezione, vista da un membro](immagini/manuale-uso/39-lezione-sito.jpg)

2. In ogni lezione il video, il testo e i **Materiali** da scaricare.
3. **Segna come completata e vai avanti**. Sotto, la barra: "1 lezioni fatte su 3 (33%)".

Chi non è entrato vede il programma (solo i titoli) e il pulsante **Accedi**.

### Il certificato

Finita l'ultima lezione: "Hai completato il corso" e il pulsante **Il tuo certificato**.

![Il certificato](immagini/manuale-uso/39-certificato.jpg)

Il certificato ha il nome del membro, il corso, la data e un **codice di verifica** (per esempio `TGPE-S9FE-F4R9`). Si
stampa o si salva in PDF con **Stampa o salva in PDF**. Chi vuole controllarlo (un datore di lavoro, un cliente) apre
`www.tuosito.it/certificato/`, scrive il codice e legge "Certificato valido" con nome, corso e data.

### Seguire chi studia

Nella pagina del corso, riquadro **Chi segue il corso**: per ogni membro le lezioni fatte ("3 su 3 (100%)"), l'ultima
visita e il codice del certificato, se c'è.

![Chi segue il corso](immagini/manuale-uso/39-chi-segue.jpg)

Per mostrare i corsi in una pagina: nell'editor, gruppo **Dal sito**, il widget **Elenco corsi** (tutti i corsi
pubblicati, oppure solo quelli che chi guarda può seguire). Oppure un link a `/corsi/` nel menu.

**Cosa non c'è ancora (beta).** Non ci sono quiz né corsi a pagamento. Un video di YouTube o Vimeo lo vede
chiunque abbia il suo indirizzo su quei servizi: per un video davvero privato caricalo nel sito, o usa Vimeo con il
dominio limitato.

**Checklist**

- [ ] L'Area riservata funziona: iscrizione e accesso provati (capitolo 37).
- [ ] Il corso ha la descrizione, almeno un modulo e le lezioni nell'ordine giusto.
- [ ] Ogni lezione ha testo o video, il testo è scritto nell'editor visuale con **Pubblica** premuto, e la pagina della
  lezione dice "Pubblicato".
- [ ] L'ho guardata con **Vedi sul sito** (o **Vedi la pagina** nell'editor).
- [ ] Le lezioni scritte prima della 2.1.0 le ho aperte nell'editor, controllate e pubblicate.
- [ ] Ho messo lezioni e moduli in ordine trascinandoli: "Ordine salvato.", e ricaricando la pagina l'ordine è quello
  nuovo.
- [ ] I materiali sono riservati in Download e spuntati nelle lezioni.
- [ ] Il corso è **Pubblicato** e chi deve seguirlo può (tutti i membri, oppure assegnato).
- [ ] Con un membro di prova: Inizia, Segna come completata, Riprendi, certificato, verifica del codice.
- [ ] Il widget **Elenco corsi** (o un link a `/corsi/`) è in una pagina o nel menu.

---

## 39. Copia del sito altrove

**A cosa serve.** La **Copia del sito** (capitolo 29) fa uno zip di tutto il sito, ma se resta sullo stesso server,
quando il server si rompe la perdi insieme al sito. Con questo addon, **ogni notte** la copia parte da sola verso un altro
spazio: un altro hosting via FTP, un Nextcloud, uno spazio cloud con WebDAV, il tuo **Google Drive** o il tuo **Dropbox**.

Cosa ti serve: uno spazio di destinazione con nome utente e password (un FTP, spesso lo dà anche un altro hosting,
oppure WebDAV: Nextcloud, ownCloud, Koofr, pCloud...), oppure un account Google o Dropbox (più sotto, "Google Drive" e
"Dropbox"), e il cron del sito attivo (capitolo 26): è lui che ogni notte fa partire la copia.

**Esempio.** Mario tiene le copie del sito sul Nextcloud della sua associazione: ne vuole quattordici, una per notte.

1. Nel Nextcloud: **Impostazioni personali > Sicurezza > Crea una password per le applicazioni**, con il nome "sito".
   Copiala.
2. Nel Nextcloud: **File**, poi **Impostazioni** in basso a sinistra: copia l'indirizzo **WebDAV**, per esempio
   `https://cloud.esempio.it/remote.php/dav/files/mario/`.

Accendi l'addon (capitolo 31): in **Impostazioni**, subito sotto Copia del sito, compare **Copia altrove**. Aprila.

### La destinazione

![La destinazione: un Nextcloud](immagini/manuale-uso/40-destinazione.jpg)

1. **Dove mandare le copie**: **Google Drive**, **Dropbox**, FTP, **FTPS (FTP cifrato)**, SFTP o **WebDAV (Nextcloud e
   molti spazi cloud)**. Per Mario, WebDAV. Se
   accanto a un tipo c'è "non disponibile su questo server", il server del sito non ha quello che serve (per SFTP lo
   spiega la frase sotto: manca l'estensione ssh2).
2. **Indirizzo WebDAV**: quello copiato dal Nextcloud, con `https://`. Per FTP, FTPS e SFTP ci sono invece **Server**
   (per esempio `ftp.miobackup.it`, senza `ftp://` davanti) e **Porta** (21 per FTP e FTPS, 22 per SFTP).
3. **Nome utente** e, sotto, **Password**: per il Nextcloud, la password per le applicazioni.
4. **Cartella sulla destinazione**: "copie-sito". Se non c'è, si crea. Meglio una cartella solo per le copie.
5. **Quante copie tenere sulla destinazione**: 14. Le più vecchie si cancellano da sole; gli altri file della cartella
   mai.
6. Spunta **Manda una copia ogni notte**. **Tieni la copia anche su questo server** la lascia anche in Copia del sito.
7. Premi **Salva la destinazione**, l'unico pulsante di salvataggio, in fondo dopo tutti i campi. Compare "Destinazione
   salvata. Adesso premi Prova la connessione". (Con Google Drive o Dropbox ancora da collegare, lo stesso pulsante si
   chiama **Salva e collega con ...**, più sotto.)

La password si salva **cifrata** e non si mostra più: il campo resta vuoto, con scritto "Salvata: lasciala vuota per non
cambiarla". Per cambiarla scrivi quella nuova.

### Provare e mandare la prima copia

Nel riquadro **Adesso** premi **Prova la connessione**: il sito entra, apre la cartella, scrive un file piccolo e lo
cancella. Finché la destinazione non è salvata (o, per Google Drive e Dropbox, collegata), **Prova la connessione** e
**Manda una copia adesso** sono spenti, più chiari, e una frase sotto dice perché.

![La prova riuscita](immagini/manuale-uso/40-prova.jpg)

8. "Collegamento riuscito: la cartella si apre e si può scrivere". Se non va, il messaggio dice perché (per esempio
   "Accesso rifiutato: controlla nome utente e password", o che il server non risponde su quella porta): correggi,
   salva e riprova.

Poi premi **Manda una copia adesso** e conferma. Su un sito grande ci vuole qualche minuto: non chiudere la pagina.

![La prima copia mandata](immagini/manuale-uso/40-mandata.jpg)

9. "Copia mandata", con il peso e quante copie ci sono sulla destinazione. Nel Nextcloud, nella cartella "copie-sito",
   c'è lo zip (`copia-<data>-<ora>-altrove.zip`).

Da quella notte parte da sola, quando gira il cron.

### Google Drive

Si fa una volta sola e ci vogliono circa 10 minuti. Il sito non conosce la tua password di Google: tu crei una piccola
"app" tua, che dà al sito il permesso di scrivere le copie, e lo puoi togliere quando vuoi. Ti serve l'account Google
dove vuoi le copie.

![Il riquadro Google Drive](immagini/manuale-uso/40-gdrive.jpg)

1. Nel pannello: **Impostazioni > Copia altrove**.
2. In **Dove mandare le copie** scegli **Google Drive**. Compare il riquadro Google Drive con scritto "Non ancora
   collegato" e i passi da seguire.
3. Fai clic sull'indirizzo nel campo **Indirizzo da incollare (URI di reindirizzamento)**: si copia da solo. Ti serve al
   passo 9.
4. Apri, in un'altra scheda del browser, **console.cloud.google.com** ed entra con il tuo account Google.
5. In alto premi il nome del progetto (o **Seleziona un progetto**), poi **Nuovo progetto**. Nome: "Copie del sito".
   Premi **Crea** e poi scegli il progetto appena creato.
6. Nel menu a sinistra: **API e servizi > Libreria**. Cerca "Google Drive API", aprila e premi **Abilita**.
7. Nel menu: **Google Auth Platform** (prima si chiamava "Schermata consenso OAuth"). Premi **Inizia**: nome dell'app
   ("Copie del sito"), la tua email, Pubblico **Esterno**, di nuovo la tua email, accetta e premi **Crea**.
8. Sempre lì, in **Pubblico**, premi **Pubblica app** e conferma. **Non saltarlo**: un'app lasciata "in test" perde il
   permesso dopo 7 giorni e le copie si fermano. Google non chiede di verificare l'app: chiede solo di vedere i file che
   crea lei.
9. In **Client** premi **Crea client**. Tipo di applicazione: **Applicazione web**. In **URI di reindirizzamento
   autorizzati** premi **Aggiungi URI** e incolla l'indirizzo del passo 3. Premi **Crea**.
10. Google mostra **ID client** e **Client secret**. Copiali, uno alla volta, nei campi **ID client** e **Client secret**
    del pannello.
11. Scrivi la **Cartella sulla destinazione** (per esempio "copie-del-sito"), **Quante copie tenere sulla destinazione**
    (per esempio 7) e spunta **Manda una copia ogni notte**.
12. Premi **Salva e collega con Google Drive**, in fondo dopo tutti i campi. Si apre la pagina di Google.
13. Scegli il tuo account e premi **Continua** (o **Consenti**). Se Google mostra un avviso sull'app, è la tua: premi
    **Avanzate** e poi **Vai a ...**.
14. Torni da solo nel pannello. Compare "Collegato a Google Drive come ...". Il riquadro dice "Collegato come ... dal
    ...".
15. Premi **Prova la connessione**: "Collegamento riuscito: la cartella si apre e si può scrivere".
16. Premi **Manda una copia adesso** e conferma. Dopo qualche minuto: "Copia mandata". Nel tuo Google Drive c'è la
    cartella "copie-del-sito" con dentro lo zip (`copia-<data>-<ora>-altrove.zip`).

*Da sapere: Google Drive e Dropbox sono provati contro due servizi finti che si comportano come quelli veri, non ancora
con Google e Dropbox veri. I nomi delle voci nelle loro pagine possono essere un po' diversi da quelli scritti qui.*

### Dropbox

Ti serve il tuo account Dropbox.

1. Nel pannello: **Impostazioni > Copia altrove**. In **Dove mandare le copie** scegli **Dropbox**.
2. Fai clic sull'indirizzo nel campo **Indirizzo da incollare (Redirect URI)**: si copia da solo.
3. Apri **dropbox.com/developers/apps** ed entra.
4. Premi **Create app**. Scegli **Scoped access**, poi **App folder** (l'app vede solo la sua cartella, non il resto del
   tuo Dropbox). Nome: per esempio "copie-sito-" e il nome del tuo sito. Premi **Create app**.
5. Scheda **Permissions**: spunta **files.metadata.read**, **files.content.write** e **files.content.read**. Premi
   **Submit** in fondo. Va fatto **prima** di collegare: i permessi aggiunti dopo valgono solo collegando di nuovo.
6. Scheda **Settings**: in **Redirect URIs** incolla l'indirizzo del passo 2 e premi **Add**.
7. Sempre in Settings: **App key** e **App secret** (premi **Show**). Copiali nei campi **App key** e **App secret** del
   pannello.
8. Cartella, quante copie tenere e **Manda una copia ogni notte** come per Google Drive.
9. Premi **Salva e collega con Dropbox**, poi nella pagina di Dropbox **Consenti** (Allow). Torni nel pannello:
   "Collegato a Dropbox come ...".
10. **Prova la connessione**, poi **Manda una copia adesso**. Le copie sono nel tuo Dropbox in **Applicazioni**, nella
    cartella con il nome dell'app, poi "copie-del-sito".

**Cosa fa da solo il sito.**

- **Il permesso si rinnova da solo**: Google e Dropbox danno un accesso che dura un'ora; il sito ne chiede uno nuovo
  quando serve, senza che tu faccia niente.
- **Le copie grandi viaggiano a pezzi** (8 MB alla volta): se un pezzo non arriva, il sito riprende da dove era.
- **Restano le ultime copie** che hai scelto; le più vecchie si cancellano da sole. Gli altri file della cartella mai.
- **Il segreto dell'app e i permessi si salvano cifrati** e non si vedono mai più nel pannello.

**Scollegare.** Nel riquadro **Adesso** premi **Scollega Google Drive** (o **Scollega Dropbox**) e conferma. Il sito
chiede al servizio di togliere il permesso e lo dimentica; l'invio di ogni notte si spegne. Le copie già mandate restano
nel tuo Drive o Dropbox. Per ricollegare premi di nuovo **Salva e collega con ...**, in fondo ai campi (ID e segreto dell'app restano salvati).

**Se qualcosa non va con Google Drive o Dropbox**

| Messaggio | Cosa fare |
|---|---|
| "L'ID client di Google finisce con .apps.googleusercontent.com" | Hai incollato un'altra cosa: copia di nuovo l'ID client dalla pagina Client |
| Pagina di Google con "redirect_uri_mismatch" | L'indirizzo nell'app non è identico a quello del pannello: copialo di nuovo (passo 3) e incollalo (passo 9) |
| "Non hai dato il permesso a ..." | Hai premuto Annulla: premi di nuovo Salva e collega e poi Consenti |
| "Questa risposta non è partita da qui, oppure è già stata usata" | Sono passati più di 15 minuti, o hai ricaricato la pagina: premi di nuovo Salva e collega |
| "Il collegamento con ... non vale più" (anche per email, di notte) | Il permesso è stato tolto, o l'app Google è rimasta "in test": pubblicala e premi Salva e collega |
| "La Google Drive API non è abilitata" | Passo 6 di Google Drive |
| "All'app di Dropbox manca un permesso" | Passo 5 di Dropbox, poi **Dai di nuovo il permesso a Dropbox** (o **Salva e collega con Dropbox**, se non è più collegato) |
| "... è pieno" | Libera spazio o tieni meno copie |

### Il registro

Nel riquadro **Registro degli invii** c'è ogni prova e ogni invio: quando, cosa (Copia della notte, Copia mandata a
mano, Prova della connessione), **Riuscito** o **Non riuscito**, e i dettagli.

![Il registro degli invii](immagini/manuale-uso/40-registro.jpg)

Se una notte l'invio non riesce, ti arriva l'email "La copia del sito non è partita", con il motivo, all'indirizzo degli
avvisi. La copia resta comunque sul server, in Impostazioni > Copia del sito.

### Rimettere il sito da una copia

Scarica lo zip dalla destinazione e caricalo in **Impostazioni > Copia del sito > Ripristina** (capitolo 29). Dopo un
ripristino su un'installazione nuova la password della destinazione va riscritta (per Google Drive e Dropbox, il
secret dell'app, poi **Salva e collega**): per sicurezza la chiave che la decifra non sta nella copia.

**Cosa non c'è ancora (beta).** Google Drive e Dropbox sono provati solo contro servizi finti (vedi sopra). SFTP c'è, ma è provato solo dove il server ha
l'estensione ssh2. Con FTPS i dati viaggiano cifrati ma il certificato del server non si controlla: per il massimo della
sicurezza, WebDAV su https.

**Checklist**

- [ ] Il cron del sito gira ogni notte (Log cron: l'ultimo giro è di stanotte).
- [ ] Con Google Drive: Google Drive API abilitata, app **pubblicata** (Pubblico > Pubblica app), client di tipo
  **Applicazione web** con l'indirizzo del pannello fra gli URI di reindirizzamento, "Collegato come ...".
- [ ] Con Dropbox: app "App folder" con i tre permessi spuntati e salvati (Submit), Redirect URI aggiunto, "Collegato
  come ...".
- [ ] **Prova la connessione** dice "Collegamento riuscito".
- [ ] **Manda una copia adesso** ha funzionato e lo zip c'è sulla destinazione.
- [ ] **Manda una copia ogni notte** è spuntato.
- [ ] L'indirizzo degli avvisi è giusto, per sapere se una notte non va.
- [ ] Domani mattina il registro ha una riga "Copia della notte", Riuscito.
- [ ] La destinazione è uno spazio mio e protetto: la copia ha tutti i dati del sito.

---

## 40. Test e questionari

**A cosa serve.** Fare un test sul sito: chi lo fa risponde alle domande (una per schermata, oppure divise nelle pagine che
scegli tu) e vede subito il risultato, con
un testo scritto da te e, se vuoi, un pulsante (per esempio "Prenota una chiamata"). Tre tipi:

- **A punteggio**: ogni risposta vale dei punti, il totale (da 0 a 100) cade in una **fascia** (Basso, Medio, Alto...);
- **Ad aree**: le domande sono divise in aree (Energia, Sonno, Relazioni...), ogni area ha il suo punteggio e le sue
  fasce, e il risultato ha il **grafico a barre** delle aree;
- **Che tipo sei** (profili): ogni risposta dà punti a uno o più profili, e vince quello con più punti ("Sei un
  Esploratore").

Chi ha fatto il test può farsi mandare il risultato per email e, a parte, iscriversi alla newsletter. Le risposte restano
**anonime**: il sito conserva solo il risultato, i punteggi e il giorno, mai il nome o l'indirizzo IP.

Dalla 2.23.0: alla fine del test ci possono essere delle **domande sulla persona** (età, occupazione, settore...), che non
danno punti e servono alle **statistiche per gruppi**; ogni risultato ha due testi, la **risposta breve** (a schermo) e la
**risposta completa** (per email); con **Il risultato completo solo per email** il test finisce con la risposta breve e
"Lasciami la tua email e ti mando il risultato completo"; chi si iscrive alla newsletter riceve come **tag** le sue
risposte sulla persona e l'esito del test.

Dalla 2.24.0: scegli **come si mostrano le domande** (una per pagina, a pagine scelte da te con un titolo per pagina, tutte
in una pagina), e i cinque passi del pannello sono fatti di **carte** che si aprono in una finestra, con accanto un
**telefono** che mostra dal vivo come lo vede chi fa il test.

**Esempio.** Lo studio "Respiro" di Bologna, che insegna a gestire lo stress, vuole un test "Quanto riposi davvero?": otto
domande, tre fasce, e a chi esce "Riposo in rosso" un pulsante per prenotare una chiamata. Chi lascia l'email e si
iscrive alla newsletter riceve, nei giorni dopo, tre email pensate per il suo risultato.

Accendi l'addon (capitolo 31): nel menu compare **Test**, con **Test** e **Statistiche**. Solo l'amministratore lo vede.

### Creare il test

Apri **Test > Test** e premi **+ Nuovo test**.

![Nuovo test: il tipo o un modello pronto](immagini/manuale-uso/40-nuovo.jpg)

1. Scrivi il **Nome del test**: "Quanto riposi davvero?".
2. Premi il tipo: **A punteggio**. Oppure, sotto, parti da uno dei **tre modelli pronti** (uno per tipo, con domande e
   testi d'esempio da cambiare): per l'esempio va bene "Quanto riposi davvero?".
3. Il test nasce **in bozza**: sul sito non si vede finché non lo pubblichi. Si apre la procedura in **cinque passi**,
   con la barra dei passi in alto: ogni passo si salva con **Salva** oppure con **Salva e vai avanti**.

### Come sono fatti i passi

Dalla 2.24.0 tutti e cinque i passi, per tutti e tre i tipi di test, hanno la stessa forma:

- **a sinistra le carte**: ogni cosa da sistemare è una carta compatta, con dei **bollini** che dicono com'è (per esempio
  "Scala", "Invertita", "Condizionale", "Breve: manca"). **Tocca una carta** e si apre la sua **finestra**, con i campi
  raggruppati. Mentre scrivi, la carta e il telefono si aggiornano. **Fatto** (o **Chiudi**, o il tasto Esc) chiude la
  finestra; le modifiche restano lì, e si salvano con **Salva** in fondo alla pagina;
- **a destra il telefono**: l'anteprima dal vivo di come lo vede chi fa il test, per la parte che quel passo cambia.

Al telefono (o in una finestra stretta) il telefono dell'anteprima non sta accanto alle carte: premi **Anteprima: come lo
vede chi fa il test** e si apre a schermo intero; **Chiudi l'anteprima** (o Esc) torna alle carte.

![Al telefono: l'anteprima a schermo intero](immagini/manuale-uso/40-anteprima.jpg)

### Passo 1: Presentazione

Le carte: **Nome e indirizzo**, **Tipo e durata**, **Presentazione con l'editor visuale**, **Testo breve per Google e i
social**. Il telefono mostra la pagina del test: il titolo, "8 domande, circa 2 minuti", la presentazione e **Inizia il
test**.

1. Tocca **Nome e indirizzo**: **Nome del test** e **Indirizzo della pagina** (la pagina sarà
   `/fai-il-test/quanto-riposi-davvero/`).
2. Tocca **Tipo e durata**: la **Durata in minuti** lasciala a 0 e la calcola il sito (circa 12 secondi a domanda).
3. Nella carta **Presentazione con l'editor visuale** premi **Componi la presentazione con l'editor visuale**: la
   presentazione è il testo fra il titolo e il pulsante **Inizia il test**, e si scrive con l'editor visuale come una pagina
   (capitolo 9): testo, immagini, un video. Premi **Pubblica** nell'editor e torna alla scheda con la freccia in alto.
4. **Testo breve per Google e i social**: va nella descrizione della pagina per Google e per i social.

### Passo 2: Domande e pagine

![Il passo 2: la lavagna delle pagine e il telefono](immagini/manuale-uso/40-domande.jpg)

In alto scegli **Come si mostrano le domande**:

- **Una per pagina**: una domanda per schermata (com'era sempre; i test fatti prima della 2.24.0 restano così);
- **A pagine, le scegli tu**: decidi tu quante pagine e quali domande in ognuna;
- **Tutte in una pagina**: tutte le domande in una schermata sola.

Sotto c'è la **lavagna**: ogni **colonna è una pagina**, ogni **carta è una domanda**. L'ultima colonna, tratteggiata e
sempre in fondo, è la pagina **su di te**, con le domande sulla persona. A destra il telefono mostra la pagina che scegli:
tocca il nome di una colonna (o i numeri sotto il telefono) per vederla.

1. Premi **+ Domanda**: si apre la scheda della domanda. Scrivi il **Testo della domanda**: "Ti svegli stanco anche dopo
   aver dormito le tue ore?". Sotto, se serve, un **Aiuto** ("Pensa alle ultime due settimane").
2. **Tipo di risposta**:
   - **Scala**: Mai, Raramente, A volte, Spesso, Sempre, che valgono da 0 a 4 (le parole e i punti li cambi con il pulsante
     **Le parole della scala**, sopra la lavagna);
   - **Scelta singola**: le risposte le scrivi tu, ognuna con i suoi **Punti**;
   - **Sì o no**: due risposte, con i punti che decidi;
   - **Cursore da 0 a 10**: i punti sono il numero scelto.
3. **Invertita**: per le domande "al contrario". In "Durante il giorno ti senti pieno di energia?" la risposta buona è
   **Sempre**: spunta Invertita e Sempre vale 0, Mai vale 4.
4. **Peso**: quante volte conta la domanda. 2 = il doppio delle altre.
5. **Obbligatoria**: chi fa il test non va avanti senza rispondere.
6. **Mostra questa domanda**: **Sempre**, oppure **Solo se la domanda N ha risposta...**, e spunti una o più risposte.
   Esempio: "Quante volte a settimana bevi caffè dopo le quattro?" compare solo a chi alla domanda "Bevi caffè dopo le
   quattro?" ha risposto **Sì**. Una domanda condizionale può dipendere solo da una domanda che viene **prima**.
7. **Fatto** chiude la scheda. Per riaprirla tocca la carta (con la tastiera: Tab fino alla carta e Invio), oppure tocca la
   domanda nel telefono. **Togli la domanda** la toglie.

![La scheda di una domanda, con la tendina Pagina](immagini/manuale-uso/40-scheda.jpg)

**Le pagine** (con **A pagine, le scegli tu**):

1. **Trascina una carta** in un'altra colonna per spostarla in quella pagina, o sopra o sotto un'altra carta per cambiare
   l'ordine.
2. Trascinala nel riquadro tratteggiato **+ Pagina nuova** e diventa la prima domanda di una pagina nuova. Il riquadro,
   toccato, fa una pagina vuota.
3. Senza trascinare: nella scheda della domanda c'è la tendina **Pagina** (con **Una pagina nuova** in fondo), e i pulsanti
   **Sposta prima** e **Sposta dopo**. Vanno anche con la tastiera.
4. **Titolo** (in testa alla colonna): un titolo facoltativo per la pagina, per esempio "Come inizi la giornata". Chi fa il
   test lo legge sopra le domande di quella pagina. Una pagina vuota si toglie dalla stessa finestra (**Togli la pagina**);
   una pagina vuota che resta, sul sito si salta.
5. L'ordine delle pagine è l'ordine delle domande: se sposti una domanda condizionale prima di quella da cui dipende, la
   condizione si toglie e la pagina lo dice.
6. **Ordine casuale**: ogni persona vede le domande in un ordine diverso, mescolate dentro la loro pagina; una condizionale
   resta dopo la sua.

Con **Una per pagina** e **Tutte in una pagina** le colonne le fa il sito (una per domanda, oppure una sola): per spostare
le domande fra le pagine e dare i titoli scegli **A pagine, le scegli tu**. L'ordine lo cambi con **Sposta prima** e
**Sposta dopo** nella scheda.

In un test **ad aree** sopra la lavagna c'è il pulsante **Aree**: aggiungile (+ **Aggiungi un'area**), e nella scheda di
ogni domanda scegli la sua **Area** (il bollino della carta la dice). In un test **a profili** c'è il pulsante **Profili**:
aggiungili, e in ogni risposta scrivi i **Punti** che dà a ogni profilo (per esempio "Cammino senza meta": 2 punti a
Esploratore, 0 agli altri). **L'ordine dei profili conta**: se due profili hanno gli stessi punti vince quello più in alto.

#### Le domande sulla persona

Nella colonna **su di te** premi **Scegli le domande sulla persona**: un catalogo pronto di domande su chi fa il test. Non
danno punti e compaiono **alla fine del test, nell'ultima pagina, prima del risultato**.

![Una domanda sulla persona sul sito, facoltativa](immagini/manuale-uso/40-persona.jpg)

Nel catalogo: fascia d'età (18-24, 25-34, 35-44, 45-54, 55-64, 65 e più), genere, occupazione, settore (circa settanta
settori, dalle sezioni ATECO in parole semplici), stato civile, figli, con chi vive, reddito annuo lordo, titolo di studio,
regione (le 20 regioni più Estero), grandezza del comune, persone nell'azienda, anni di esperienza, ruolo, contratto,
modalità di lavoro (in sede, da casa, misto), ore di lavoro a settimana, turni, viaggio casa-lavoro, se si occupa di un
familiare, attività fisica, ore di sonno, schermi nel tempo libero, giorni di ferie.

1. Scegli se le domande sulla persona sono **Facoltative** (con la risposta «Preferisco non rispondere», che si aggiunge da
   sola) oppure **Obbligatorie**. Vale per tutte le domande sulla persona di questo test.
2. Apri le domande che ti servono e spunta **Usa questa domanda**. Per l'esempio dello studio "Respiro": Età, Occupazione,
   Ore di lavoro, Sonno. Nella colonna **su di te** compare una carta per ognuna.
3. **Ordine**: il numero più basso viene prima.
4. **Nome breve**: è il nome della domanda nelle statistiche e nei tag ("Età: 35-44"). **Testo della domanda**: quello
   che legge chi fa il test, lo cambi come vuoi.
5. **Risposte, una per riga**: le cambi, le togli, ne aggiungi. Attenzione: una risposta con il testo cambiato conta come
   una risposta nuova nelle statistiche.
6. **Fatto**, poi **Salva**.

Le risposte sulla persona si salvano con il risultato, anonime come il resto (solo il giorno, niente IP). Diventano tag del
contatto solo per chi si iscrive alla newsletter (passo 5).

Premi **Salva e vai avanti**.

### Passo 3: Punteggi e fasce

![Il passo 3: le fasce in fila, la barra da 0 a 100 e il telefono](immagini/manuale-uso/40-fasce.jpg)

Il punteggio va da 0 a 100: è la percentuale dei punti possibili, contando **solo le domande che la persona ha visto e
a cui ha risposto** (le condizionali che non le sono comparse non contano).

1. **Fasce del totale**: una carta per fascia, in fila. Di partenza Basso (da 0 a 33), Medio (da 34 a 66), Alto (da 67 a
   100). Tocca una fascia e nella sua finestra cambia **Nome della fascia** ("Riposo buono", "Riposo da curare", "Riposo in
   rosso"), **Da** e **A**. Il telefono mostra il risultato di quella fascia, con il suo testo (che si scrive nel passo 4).
2. Le fasce devono coprire **da 0 a 100 senza buchi**: dopo una fascia che finisce a 33 la successiva comincia a 34. Sotto le
   carte c'è la **barra da 0 a 100**: ogni fascia è un tratto, un buco è a righe. Una riga verde dice "Le fasce coprono da 0 a
   100 senza buchi"; se c'è un buco o una sovrapposizione la riga diventa gialla e dice dove ("Fra Basso e Medio c'è un
   buco: da 34 a 35"). **Dividi da 0 a 100 in parti uguali** sistema i numeri da solo; **+ Aggiungi una fascia** ne aggiunge
   una; **Togli la fascia** (nella finestra) la toglie.
3. In un test ad aree, sotto ci sono le fasce di **ogni area**, nello stesso modo.
4. In un test a profili non ci sono fasce: tocca un profilo e il telefono mostra il suo risultato.
5. Il **Simulatore** calcola il risultato con tutte le risposte al minimo, a metà e al massimo, e con 200 prove a caso:
   se una fascia non esce mai lo dice ("La fascia Alto non viene mai raggiunta"). È calcolato sul test **salvato**: dopo
   un cambio premi **Salva** e guarda di nuovo. **Rifai con 1000 prove** ne fa di più.

### Passo 4: Risultati

![Il passo 4: una carta per fascia, il telefono con «A schermo» ed «Email»](immagini/manuale-uso/40-risultati.jpg)

1. Una carta per ogni fascia (o profilo); i bollini dicono se mancano i testi ("Breve: manca"). Tocca la carta e scrivi i
   due testi. La **Risposta breve** è quella che si legge a schermo alla fine del test (due o tre righe: "Il tuo riposo è in
   rosso: dormi, ma non recuperi"). La **Risposta completa** arriva per email: il testo intero, con cosa fare. Si scrivono
   come nel widget Testo: grassetto, corsivo, elenchi, link. Se la breve resta vuota, a schermo esce la completa (i test
   fatti prima della 2.23.0 hanno un testo solo, che è la completa: restano come erano).
2. **Testo del pulsante** e **Link del pulsante**, facoltativi: "Prenota una chiamata", e il link con **Scegli dal sito**
   (cerca `contatti`).
3. Il telefono mostra il risultato della carta toccata, come lo vede chi fa il test; sopra il telefono **A schermo** e
   **Email**: con **Email** vedi l'email del risultato completo.
4. In un test ad aree ci sono le carte di ogni area (i loro testi escono sotto il grafico) e le **Regole sul risultato**:
   una regola vince sulle fasce. Esempio: **+ Aggiungi una regola**, nome "Poca energia e poco tempo", **Vale quando tutte le
   condizioni sono vere (E)**, condizioni "Area Energia è in fascia Bassa" e "Area Tempo per te è in fascia Poco", e i suoi
   testi. Le regole si guardano dalla prima: vale la prima che si avvera (**Guarda prima** e **Guarda dopo** cambiano
   l'ordine). Con **almeno una condizione (O)** basta una.
5. **Avvertenza** (carta in fondo): di partenza "Questo test non è una diagnosi e non sostituisce il parere di un
   professionista.". Esce sotto le domande e sotto il risultato.

### Passo 5: Dopo il test, e Pubblica

![Il passo 5: le carte e la fine del test nel telefono](immagini/manuale-uso/40-dopo.jpg)

Le carte: **Email del risultato**, **Newsletter**, **Automazioni**, **Privacy**. Il telefono mostra la fine del test: il
riquadro dell'email, il consenso e la casella della newsletter.

1. **Email del risultato**:
   - **Il risultato completo solo per email** (acceso di partenza nei test nuovi): il test finisce con la risposta breve e
     sotto "Lasciami la tua email e ti mando il risultato completo". Spento: a schermo la risposta breve e sotto la completa;
   - **Offri il risultato per email**: sotto il risultato compare "Vuoi ricevere il risultato per email?", con l'email e
     la casella del **consenso**, che parte vuota. Un test sulla salute tratta un dato particolare: per questo il consenso
     è una casella sua (il testo lo scrivi in **Testo del consenso**). Con il risultato completo solo per email il riquadro
     c'è sempre. L'email parte subito e contiene il punteggio, la risposta completa (della fascia, della regola o del
     profilo), quella di ogni area con il grafico a barre, il pulsante e l'avvertenza.
2. **Newsletter**: scegli la lista (per esempio "Lettori del test"). Compare una seconda casella, separata, per iscriversi:
   arriva l'email per confermare, come nei form (doppia conferma). Quando conferma, il contatto entra nella lista e riceve
   come **tag** le sue risposte sulla persona ("Età: 35-44", "Occupazione: Manager"; "Preferisco non rispondere" non
   diventa un tag) e l'esito ("Test Quanto riposi davvero?: Riposo in rosso"). Chi lascia l'email **senza** spuntare la
   newsletter riceve solo il risultato: non diventa un contatto e non riceve tag.
3. **Automazioni**: la carta dice quante automazioni usano questo test; la finestra le elenca.
4. **Privacy**: riassume cosa il sito conserva.
5. Premi **Salva**, poi **Pubblica il test** (riquadro **Pubblica**, sotto). Se qualcosa manca (le fasce hanno un buco,
   un'area senza domande, un profilo che nessuna risposta premia), il riquadro lo elenca e il pulsante resta spento finché
   non lo sistemi.

### Sul sito

![Il test sul sito: una domanda per schermata](immagini/manuale-uso/40-domanda.jpg)

1. La pagina del test ha il titolo, "8 domande, circa 2 minuti", la presentazione e **Inizia il test**.
2. Con **Una per pagina** le domande arrivano **una per schermata**, con la barra di avanzamento, **Indietro** e
   **Avanti**. Va anche con la tastiera: le frecce scelgono la risposta, Invio va avanti.
3. Con **A pagine** si va **pagina per pagina**: in alto "Pagina 2 di 5", sopra le domande il titolo della pagina. Avanti
   senza le risposte obbligatorie segna in rosso quelle che mancano. Una condizionale compare appena si dà la risposta da
   cui dipende, anche nella stessa pagina; una pagina che non ha niente da mostrare si salta. L'ultima pagina ha le domande
   sulla persona e **Vedi il risultato**. Con **Tutte in una pagina** le domande stanno in una schermata, e le domande sulla
   persona nella seconda.
4. Se chi fa il test chiude la pagina a metà, al ritorno trova **Riprendi da dove eri** (le risposte restano solo nel
   suo browser).
5. Senza JavaScript il test funziona lo stesso: tutte le domande in una pagina, con i titoli delle pagine, e le
   condizionali dicono "Rispondi solo se alla domanda 4 hai risposto «Sì»".

![Il test a pagine sul sito: il titolo della pagina e le sue domande](immagini/manuale-uso/40-pagine-sito.jpg)

![Il risultato, con il grafico delle aree](immagini/manuale-uso/40-risultato.jpg)

Il risultato ha il nome della fascia (o della regola, o del profilo), il punteggio su 100, il tuo testo, il grafico delle
aree (o dei profili), il pulsante e l'avvertenza. Il calcolo lo fa sempre il sito, mai il browser.

**Condividi il risultato**: un link con solo l'esito, firmato. Chi lo apre vede lo stesso risultato; se qualcuno cambia
anche una lettera del link, il sito risponde "Questo link non funziona". Il riquadro dell'email non c'è nel link
condiviso: si chiede entro due ore dal test, dalla pagina del risultato.

Per portare le persone al test usa il widget **Riquadro in evidenza** (gruppo Dal sito): con l'addon acceso ha la
tendina **Oppure porta a un test**. Oppure un link qualunque con **Scegli dal sito**: i test ci sono.

### Le automazioni dopo il test

In **Newsletter e form > Automazioni** crea un'automazione e, fra gli **Inneschi**, scegli **Completa un test**:

1. **Quale**: il test ("Quanto riposi davvero?").
2. **Con quale risultato**: Qualunque, oppure una fascia ("Totale: Riposo in rosso"), una fascia di un'area, un profilo,
   una regola.
3. Poi i passi come in ogni automazione (capitolo 20): email, attese, divisioni.

Parte per chi si iscrive dalla pagina del risultato, **dopo** aver confermato l'iscrizione. Dalla 2.23.0 alla conferma
partono anche le automazioni con l'innesco **Riceve un tag** (capitolo 20, "I tag dei contatti"): per esempio un'email per
chi ha il tag "Occupazione: Manager", qualunque test abbia fatto. Così a chi è "in rosso"
mandi tre email sul riposo, a chi va bene una sola di saluto. Nella scheda del contatto, in **Cronologia**, c'è "Ha
completato il test «Quanto riposi davvero?»: Riposo in rosso (73 su 100)".

### Le statistiche

![Le statistiche di un test](immagini/manuale-uso/40-statistiche.jpg)

Apri **Test > Statistiche** e scegli il test e il periodo:

- **iniziati**, **completati** e quanti **arrivano alla fine**;
- **Risultati**: quante persone per fascia o profilo, e quante per regola;
- **Media per area** (o dei punti per profilo);
- **Domanda per domanda**: quanti **si sono fermati** a quella domanda, e quante volte è stata data ogni risposta;
- **Per gruppi** (con le domande sulla persona): una tabella per ogni domanda. Per ogni risposta (per esempio "25-34")
  quante persone l'hanno data, in che percentuale sono uscite in ogni fascia (o profilo) e il punteggio medio, del totale
  e di ogni area. Un gruppo con meno di 5 persone non mostra niente: si legge **meno di 5**, perché con così poche persone
  qualcuno si potrebbe riconoscere. **Non mostrato** vuol dire che si nasconde anche un gruppo più grande, altrimenti dal
  totale si ricaverebbero i numeri dei gruppi piccoli. Questa parte conta sempre tutti i risultati del test, qualunque
  periodo scegli. Le risposte che nessuno ha dato sono elencate sotto la tabella.
- **Scarica il CSV**: gli stessi numeri, gruppi compresi (con la stessa regola dei 5), da aprire con Excel. Sono tutti numeri
  aggregati, senza persone.

![Le statistiche per gruppi](immagini/manuale-uso/40-gruppi.jpg)

**Cosa non c'è ancora.** Domande con più risposte da spuntare, immagini nelle risposte, il pagamento per fare il test. Il risultato per email senza JavaScript (il riquadro
dell'email usa la casella "Sono una persona", che vuole JavaScript). Chi si fa mandare il risultato **senza** iscriversi
non entra nei Contatti: il suo indirizzo serve solo a mandare l'email.

**Checklist**

- [ ] L'addon è acceso; se offri il risultato per email, la posta del sito funziona (capitolo 25).
- [ ] Le domande hanno il tipo giusto; le invertite e i pesi sono quelli voluti; le condizionali dipendono da una
  domanda che viene prima.
- [ ] Ho scelto come si mostrano le domande; con «A pagine» ogni pagina ha le domande giuste e, se serve, il suo titolo
  (nel telefono dell'anteprima le ho viste pagina per pagina).
- [ ] Le fasce coprono da 0 a 100 senza buchi (riga verde nel passo 3), anche quelle di ogni area.
- [ ] Il simulatore non dice "non viene mai raggiunta".
- [ ] Ogni fascia, area, profilo e regola ha il suo testo; i pulsanti portano alla pagina giusta.
- [ ] L'avvertenza c'è.
- [ ] Il test è **Pubblicato** e la sua pagina si apre; l'ho fatto io dal telefono fino al risultato.
- [ ] Il link condiviso apre lo stesso risultato.
- [ ] Con l'email: il risultato è arrivato; con la lista: è arrivata l'email per confermare.
- [ ] Il widget **Riquadro in evidenza** porta al test.
- [ ] Ogni fascia ha la risposta breve (a schermo) e la completa (per email).
- [ ] Le domande sulla persona sono solo quelle che mi servono davvero, e ho scelto se sono facoltative o obbligatorie.
- [ ] Ho fatto il test lasciando l'email con la newsletter, ho confermato e nella scheda del contatto ci sono i tag giusti.

**Problemi frequenti**

| Problema | Cosa fare |
|---|---|
| Non riesco a trascinare le carte fra le colonne | Si trascina solo con **A pagine, le scegli tu**; senza mouse usa la tendina **Pagina** nella scheda della domanda |
| Al telefono non vedo l'anteprima | Premi **Anteprima: come lo vede chi fa il test**; **Chiudi l'anteprima** torna alle carte |
| Il pulsante **Pubblica il test** è spento | Il riquadro Pubblica elenca cosa manca: di solito un buco fra le fasce (passo 3) |
| Una domanda condizionale non compare mai | Controlla nel passo 2 quali risposte sono spuntate in "Una di queste risposte" |
| Il risultato esce sempre nella stessa fascia | Guarda il simulatore (passo 3): forse le fasce non sono adatte ai punti, o una domanda ha il peso troppo alto |
| L'automazione "Completa un test" non parte | Parte solo per chi si iscrive alla lista dalla pagina del risultato, dopo la conferma. Controlla anche che l'automazione sia **Attiva** |
| Chi apre il link condiviso non vede il riquadro dell'email | È voluto: l'email si chiede entro due ore dal test, dalla pagina del risultato |
| Ho cambiato una fascia e i vecchi link mostrano altro | Il link porta l'esito di allora; se la fascia non c'è più, resta il punteggio |
| Nelle statistiche per gruppi leggo solo "meno di 5" | È voluto: i gruppi piccoli non si mostrano. Aspetta che più persone facciano il test |
| Il contatto non ha i tag del test | I tag arrivano solo a chi spunta la newsletter, e solo dopo che ha confermato dall'email |

---

## 41. AI collegate

**A cosa serve.** Collegare la tua AI (Claude, ChatGPT o un'altra che sa usare i connettori) al sito. Una volta
collegata, in una chat le chiedi per esempio "fai l'audit SEO del sito", "scrivi la pagina Potature con un titolo, tre
paragrafi e due domande frequenti", "trova una foto per l'articolo sulle rose": lei legge il sito, lavora, e quello che
scrive lo trovi nel pannello.

**La regola fissa: l'AI non pubblica mai.** Non c'è un'impostazione che glielo permetta.
- Quello che crea è sempre una **bozza**: la guardi nell'editor e la pubblichi tu.
- Quello che vorrebbe cambiare in una pagina **già online** (un titolo per Google, una descrizione, un testo, una foto,
  l'alt di un'immagine) arriva come **proposta**: la approvi, la correggi o la scarti tu.
- Non tocca mai utenti, password, aggiornamenti, copie del sito, temi né la sicurezza.

Cosa ti serve: il sito in **https**, essere **amministratore** (il redattore non può collegare un'AI) e un account della tua
AI che permetta i connettori personalizzati (MCP). Accendi l'addon (capitolo 31): nel menu compare **AI collegate**.

**Esempio.** Giulia ha un vivaio e usa Claude. Vuole che l'AI controlli la SEO del sito e le prepari la pagina "Potature".

### L'indirizzo del connettore

Apri **AI collegate > Collegamenti**.

![L'indirizzo del connettore e le istruzioni](immagini/manuale-uso/41-collegate.jpg)

1. **Indirizzo da incollare nella tua AI**: per esempio `https://vivaiogiulia.it/api/mcp`. Un clic sulla casella la
   seleziona e la copia.
2. **Come collegare Claude**, **Come collegare ChatGPT**, **Altre AI**: si aprono con un clic e hanno i passi per
   ognuna.

### Collegare Claude

1. In Claude (sito o app): **Impostazioni**, poi **Connettori**, poi **Aggiungi connettore personalizzato**.
2. Scrivi un nome (per esempio "Vivaio Giulia") e incolla l'indirizzo del connettore. Premi **Aggiungi**.
3. Premi **Connetti** accanto al connettore. Si apre la pagina di accesso del tuo pannello: entra con nome e password (e il
   codice dell'app, se hai il secondo fattore).
4. Si apre **Collegare un'AI al sito** (passo sotto). Premi **Consenti**.
5. Torni in Claude: il connettore è collegato. Prova con "Fai l'audit SEO del sito".

I nomi dei menu di Claude e di ChatGPT cambiano con i loro aggiornamenti: se non trovi la voce, cerca "connettori" o "MCP".

### Collegare ChatGPT

1. In ChatGPT: **Impostazioni**, poi **App e connettori**. Se serve, accendi la **Modalità sviluppatore** (in
   **Impostazioni avanzate**).
2. Premi **Crea** (o **Aggiungi connettore**), scrivi un nome, incolla l'indirizzo del connettore come **URL del server
   MCP** e come autenticazione scegli **OAuth**.
3. Conferma: si apre la pagina di accesso del pannello. Entra e premi **Consenti**.
4. In una chat scegli il connettore fra gli strumenti e chiedi quello che ti serve.

### Il permesso: Consenti o Rifiuta

![La pagina del consenso](immagini/manuale-uso/41-consenso.jpg)

1. **Chi chiede**: il nome dell'AI (per esempio "Claude") e il nome del tuo sito.
2. **Torna a**: l'indirizzo dove torna dopo. Deve essere quello della tua AI (per esempio `claude.ai` o `chatgpt.com`).
3. **Permessi**: spunta solo quelli che vuoi dare.
   - **leggi**: leggere pagine, articoli, menu, impostazioni SEO e l'elenco dei widget; fare l'audit SEO;
   - **bozze**: creare e modificare bozze (mai pubblicarle);
   - **proposte**: proporre modifiche a quello che è già online e agli alt delle immagini;
   - **foto**: cercare foto con licenza libera e metterle nei Media;
   - **statistiche**: leggere le visite (solo con l'addon Statistiche acceso).
4. **Consenti** collega l'AI; **Rifiuta** no. Se non hai appena premuto Connetti nella tua AI, o "Torna a" non è della tua
   AI, premi **Rifiuta**.

La richiesta dura un quarto d'ora: se scade, premi di nuovo Connetti nella tua AI.

### Le bozze dell'AI

Quando l'AI scrive una pagina o un articolo, lo trovi in **Pagine** o **Articoli** in bozza, con titolo, testo fatto con i
widget veri dell'editor, titolo e descrizione per Google, domande frequenti e foto. Nelle revisioni e nelle versioni il nome
dell'autore è "AI: Claude" (o il nome della tua AI).

1. Apri la bozza nell'editor e rileggila: testo, foto, link.
2. Correggi quello che serve.
3. Premi **Pubblica**. Solo tu puoi farlo.

L'AI può modificare una bozza finché è bozza. Una volta pubblicata, la pagina per lei è chiusa: può solo proporre.

### Le proposte

Quando l'AI vuole cambiare qualcosa che è già online, nel menu compare il numero: **AI collegate (2)**. Apri **AI collegate
> Proposte**.

![Le proposte: prima e dopo](immagini/manuale-uso/41-proposte.jpg)

1. **Il campo e la pagina**: per esempio "Titolo per Google: Chi siamo". Il link apre la scheda della pagina.
2. **Perché**: il motivo che ha scritto l'AI.
3. **Adesso** e **Proposta**: il valore di oggi e quello nuovo, affiancati.
4. **Approva**: la modifica va subito sul sito (la versione di prima resta nelle revisioni). **Scarta**: non cambia niente.
5. **Modifica e approva**: correggi il testo nella casella e premi **Salva e approva**.
6. **Approva le selezionate**: spunta più proposte e approvale tutte insieme.

Una proposta nuova sullo stesso campo prende il posto di quella vecchia, che diventa **Superata**. I filtri in alto
mostrano anche le approvate e le scartate.

### Le foto

L'AI cerca foto con licenza libera anche per uso commerciale e le mette nei **Media** con l'alt già scritto. Autore e
licenza restano in **AI collegate > Registro**, riquadro **Foto importate dalle AI**: con la licenza **CC BY** l'autore va
citato vicino alla foto o nei crediti del sito.

Per avere più foto, in **AI collegate > Impostazioni** puoi aggiungere le chiavi gratuite di **Pexels** e **Unsplash**:
1. Apri il link accanto al campo, crea l'account e copia la chiave (per Unsplash la "Access Key" di una "New Application").
2. Incollala nel campo e premi **Salva le chiavi**. La chiave non si rivede più: compare "Chiave salvata".
3. Per toglierla spunta **Togli la chiave** e salva.

Dalla 2.38.0 autore, licenza, pagina della licenza e fonte della foto importata stanno nella sua **scheda** in Media
(capitolo 7), già scritti e modificabili.

### I dati delle immagini con l'AI

L'AI legge le immagini della libreria con i loro dati e cosa manca a ognuna (alt, descrizione, crediti, peso) e propone
alt, titolo, didascalia e descrizione per fino a 50 foto alla volta. Le proposte arrivano in **Proposte** raggruppate
sotto **Dati delle immagini: N immagini**: guarda il prima e dopo, poi **Approva tutte** o decidi una per una. Autore e
licenza non li propone: li scrivi tu nella scheda della foto. Per esempio: "Compila gli alt mancanti delle foto usate nelle
pagine", "Scrivi una descrizione per le foto della home".

### Chiavi personali (per le AI senza il collegamento con il permesso)

Alcune AI (un GPT con le Azioni, uno script, un'altra app) non fanno il collegamento con la pagina del consenso. Per loro,
in **AI collegate > Collegamenti**, riquadro **Chiavi personali**:
1. **Nome della chiave**: per esempio "GPT del negozio", così la riconosci dopo.
2. Spunta i permessi.
3. Premi **Crea la chiave** e **copiala subito**: si vede una volta sola.
4. Nella tua AI aggiungi un'azione dallo schema all'indirizzo `https://tuosito.it/api/mcp/openapi`, autenticazione **Chiave
   API** di tipo **Bearer**, e incolla la chiave.

### Revocare

In **AI collegate > Collegamenti**, accanto all'AI o alla chiave, premi **Revoca** e conferma. Da quel momento non entra
più; le bozze e le proposte che ha lasciato restano. Per ricollegarla serve di nuovo il tuo permesso. Revoca subito se perdi
il telefono o il computer con l'AI collegata, o se una chiave è finita in mani sbagliate.

### Il registro

**AI collegate > Registro** elenca ogni azione delle AI: quando, quale AI, che cosa ha fatto (per esempio "Crea una bozza"), su quale pagina, con quale esito
(riuscita, errore, negata). I filtri in alto scelgono l'AI, l'azione o l'esito. Il registro tiene sei mesi.

### Rivedere la navigazione con l'AI

Dalla 2.33.0 l'AI collegata può controllare **tutti i menu del sito**, l'header e il footer, e dirti cosa rende difficile
trovare le pagine: voci che portano a pagine in bozza o che non esistono più, voci doppie, nomi troppo lunghi o scritti in modi
diversi, troppe voci in fila, sottomenu troppo profondi, pagine pubblicate che nessun menu raggiunge, pagine senza un invito
all'azione in fondo. Poi ti **propone** il menu sistemato: non lo cambia mai da sola.

**Esempio.** Il menu di Giulia ha otto voci, una porta alla pagina "Offerte" ancora in bozza, "Servizi" compare due volte e la
pagina "Lavora con noi" non si trova da nessuna parte.

Frasi pronte da scrivere alla tua AI:
- "Analizza la navigazione del sito e dimmi cosa non va, in ordine di gravità."
- "Proponi un menu principale più semplice: al massimo sei voci, nomi brevi, Contatti per ultimo."
- "Metti le pagine che nessun menu raggiunge dove servono, e spiegami perché."
- "Aggiungi in fondo alle pagine dei servizi un blocco Leggi anche e un invito verso Contatti."

Quando l'AI propone un menu, nel menu del pannello compare il numero: apri **AI collegate > Proposte**.

![La proposta di menu: il menu di adesso e quello proposto, affiancati](immagini/manuale-uso/41-menu.jpg)

1. **Il riepilogo**: quante voci nuove, tolte, spostate e con il nome nuovo. Sopra c'è il **Perché** scritto dall'AI.
2. **Il menu adesso**, a sinistra: le voci che spariscono sono barrate con la parola **tolta**; accanto, se la voce porta a una
   bozza o a una pagina che non c'è, lo dice (**bozza**, **non porta a niente**).
3. **Il menu proposto**, a destra: **nuova** per le voci aggiunte, **spostata** per quelle in un altro posto, **nome nuovo** con
   il nome di prima ("era «Servizi»"). Al telefono i due menu stanno uno sotto l'altro.
4. **Approva il menu**: conferma nella finestra e il menu cambia subito sul sito. Il menu di prima resta nelle versioni: se ci
   ripensi, lo ritrovi in **Editor > Versioni**. **Scarta**: non cambia niente.

Da sapere:
- La proposta di menu non si corregge qui: se ti va quasi bene, approvala e ritocca le voci in **Editor > Menu di navigazione**;
  altrimenti scartala e chiedi all'AI una proposta nuova ("togli Blog dal menu principale").
- Se dopo la proposta qualcuno ha cambiato il menu a mano, **Approva il menu** si ferma con un messaggio rosso e non tocca
  niente: scarta la proposta e chiedine una nuova, che parta dal menu di oggi.
- Per ogni menu c'è una sola proposta aperta: se l'AI ne manda un'altra, la vecchia diventa **Scartata**.
- Le voci possono portare solo a pagine e articoli **pubblicati** o a indirizzi sicuri: l'AI non può mettere nel menu una bozza.
- **Blocchi in fondo alla pagina**: se l'AI propone un "Leggi anche" o un invito verso Contatti in fondo a una pagina già online,
  arriva una proposta con scritto cosa c'è oggi alla fine della pagina e cosa si aggiunge. Approvata, la sezione nuova va in
  fondo alla pagina; la ritocchi nell'editor come le altre. Su una bozza l'AI la aggiunge da sola: la vedi quando apri la bozza.
- **Briciole di pane** (il percorso "Home > Servizi > Potature" sopra il titolo): non c'è un interruttore. L'AI te lo dice e non
  propone niente; se le vuoi, aggiungi il widget **Briciole di pane** nell'header, da **Editor > Header e footer** (capitolo 15).

### Le schede degli articoli

L'AI può rivedere gli articoli già pubblicati **uno alla volta**, partendo da quelli che ne hanno più bisogno, e proporti le
modifiche SEO tutte insieme, raggruppate per articolo.

Per ogni articolo guarda: titolo e descrizione per Google, se le **prime due o tre frasi** rispondono subito alla domanda di chi
cerca, se i **sottotitoli** sono in ordine, i paragrafi troppo lunghi, la parola chiave, le domande frequenti, i link verso altre
pagine del sito, le immagini senza alt, e le frasi che invecchiano ("quest'anno", "recentemente", un anno passato scritto
nel testo), con il punto preciso dove stanno.

Frasi pronte:
- "Dimmi quali articoli hanno più bisogno di una revisione."
- "Rivedi il primo articolo dell'elenco e proponi le modifiche SEO."
- "Lavora tutti gli articoli, uno alla volta, e fermati dopo cinque."
- "Nell'articolo sulle rose togli le frasi datate e aggiungi tre domande frequenti."

Le proposte di uno stesso articolo arrivano insieme in **AI collegate > Proposte**:

![La scheda dell'articolo: le proposte raggruppate](immagini/manuale-uso/41-scheda.jpg)

1. **Scheda dell'articolo**: il titolo dell'articolo (il link apre la sua scheda) e quante proposte ci sono.
2. **Approva tutte**: conferma nella finestra e tutte le modifiche vanno sul sito insieme (le versioni di prima restano nelle
   revisioni).
3. **Scarta tutte**: nessuna modifica.
4. Oppure decidi **una per una**: ognuna ha il suo prima e dopo, **Approva**, **Scarta** e **Modifica e approva**, come le
   proposte singole.

L'AI può mandare al massimo venti proposte per articolo alla volta; se una non va bene (per esempio un widget che non c'è più),
non ne salva nessuna e se ne accorge da sola.

### Lo stile del sito

Dalla 2.34.0 l'AI può imparare **come scrivi**: legge gli articoli che hai già pubblicato e il sito le dà le misure (quante
parole hanno di solito, se le frasi sono brevi o lunghe, se dai del tu o del voi a chi legge, se cominci con una domanda, quanti
sottotitoli usi, le parole che ripeti più spesso, come apri e come chiudi). Il sito conta e basta: è l'AI che le legge e scrive in
parole il **profilo di stile**, cioè le regole da seguire quando scrive un articolo nuovo. Il profilo resta nel sito e lo puoi
leggere e correggere tu.

**Esempio.** Giulia ha venti articoli sul suo blog, scritti dando del tu, con frasi corte e una domanda all'inizio. Vuole che gli
articoli nuovi dell'AI sembrino scritti da lei.

Frasi pronte da scrivere alla tua AI:
- "Analizza lo stile degli articoli del sito e salva il profilo di stile."
- "Leggi il profilo di stile e dimmi in cinque righe come scrivo."
- "Aggiorna il profilo di stile: ho pubblicato altri articoli."

Poi apri **AI collegate > Stile del sito**:

![Stile del sito: il profilo, le misure degli articoli, le versioni precedenti](immagini/manuale-uso/41-stile.jpg)

1. **Il profilo di stile**: il testo scritto dall'AI, con la data e chi l'ha salvato. Se qualcosa non ti somiglia (per esempio
   "tono formale" e tu invece scherzi spesso), correggilo nel campo e premi **Salva il profilo**.
2. **Le misure degli articoli**: quello che il sito ha contato, scritto in parole (per esempio "97 parole a metà classifica",
   "Dà del tu a chi legge"). **Ricalcola le misure** conta di nuovo dopo che hai pubblicato altri articoli; il testo del profilo
   resta com'è.

Più in basso, **Versioni precedenti**: ogni volta che il profilo cambia, quello di prima resta lì (le ultime dieci), con chi l'ha
salvato e quando. **Ripristina** lo rimette in uso, dopo la conferma; quello di adesso non si perde, passa fra le versioni.

Da sapere:
- Il sito misura al massimo gli **ultimi 50 articoli pubblicati**. Senza articoli pubblicati non c'è uno stile da misurare: l'AI
  te lo dice.
- Il profilo è solo testo (al massimo 8000 caratteri): niente formattazione.
- Quando l'AI scrive una bozza, il sito la confronta con il profilo e le dice dove si allontana (troppo lunga, frasi troppo
  lunghe, del voi invece del tu, niente sottotitoli, niente link ad altri articoli). Sono avvisi per lei: la bozza è salvata
  comunque e la rileggi tu prima di pubblicarla.

### Idee e articoli nuovi

L'AI può guardare gli **argomenti** del sito e trovare quello che manca: un tema che citi in tanti articoli ma senza un articolo
suo, una categoria con un solo articolo, un tag usato una volta, una domanda dei lettori che merita una risposta lunga, un
articolo molto letto (se hai acceso l'addon Statistiche) che nessun altro articolo collega. Con questo materiale ti **propone
idee** di articoli; tu decidi quali scrivere, e lei scrive solo quelle, sempre in bozza, seguendo il profilo di stile.

**Esempio.** In quattro articoli di Giulia c'è scritto "concime naturale", ma nessun articolo ne parla davvero. L'AI propone
"Il concime naturale per l'orto di casa", con la scaletta e gli articoli da collegare.

Frasi pronte:
- "Guarda gli argomenti del sito e proponimi cinque idee per articoli nuovi."
- "Quali argomenti mancano nella categoria Orto? Proponi tre idee."
- "Scrivi in bozza le idee che ho approvato, seguendo il profilo di stile."
- "Scrivi la prossima idea del piano editoriale."

Le idee arrivano in **AI collegate > Idee per articoli**; nel menu del pannello compare il numero di quelle da decidere.

![Idee per articoli: le idee da decidere](immagini/manuale-uso/41-idee.jpg)

1. In alto scegli cosa vedere: **Da decidere**, **Piano editoriale**, **Scartate**, **Tutte**.
2. Ogni idea ha il titolo, la parola chiave, a chi serve, il **Perché** scritto dall'AI, la scaletta e gli articoli da collegare.
3. **Approva l'idea**: diventa "Da scrivere" e passa nel piano editoriale. L'AI la trova da sola quando le chiedi di scrivere.
4. **Scarta**: dopo la conferma l'idea va fra le scartate. Non cambia niente sul sito.
5. **Modifica prima di approvare**: si apre un riquadro dove cambi titolo, parola chiave, scaletta (un punto per riga), scrivi una
   **nota per l'AI** (per esempio "cita il nostro corso di aprile") e scegli la **data prevista**. Con "E approva l'idea"
   spuntato, salvando la approvi anche.

**Il piano editoriale.** Nella vista **Piano editoriale** le idee approvate stanno divise per **mese** della data prevista (in
fondo quelle senza data). Dentro il mese le metti in ordine con **Sposta prima** e **Sposta dopo**; la data la cambi da
**Modifica o dai una data**. Quando l'AI ha scritto la bozza, l'idea diventa **Scritta (in bozza)** e c'è il link per aprirla
nell'editor.

![Il piano editoriale diviso per mese, al telefono](immagini/manuale-uso/41-piano.jpg)

Da sapere:
- La data prevista è **solo un promemoria** per te: niente si pubblica da solo e non arrivano email. La bozza la pubblichi tu,
  quando vuoi, dall'editor.
- L'AI può scrivere solo le idee **approvate**. Se le chiedi di scrivere un'idea ancora da decidere o scartata, non lo fa.
- Ogni idea si scrive una volta: per cambiare la bozza, l'AI modifica quella che c'è già.
- L'AI può proporre al massimo venti idee alla volta; se una è sbagliata (per esempio senza il perché) non ne salva nessuna.

### Checklist della navigazione, delle schede e degli articoli nuovi

- [ ] Ho chiesto all'AI l'analisi della navigazione e ho letto i suoi consigli.
- [ ] Prima di approvare un menu ho guardato le voci **tolte**: nessuna pagina importante sparisce.
- [ ] Dopo l'approvazione ho aperto il sito dal telefono e il menu si legge bene.
- [ ] Per le briciole di pane, se le voglio, ho messo il widget nell'header.
- [ ] Ho approvato o scartato tutte le schede degli articoli; quelle approvate le ho rilette sul sito.
- [ ] Ho letto il profilo in **Stile del sito** e ho corretto quello che non mi somiglia.
- [ ] Ho deciso tutte le **idee per articoli**: approvate, corrette o scartate.
- [ ] Ho dato una data prevista alle idee approvate e le ho messe in ordine nel piano.
- [ ] Ogni bozza scritta da un'idea l'ho riletta nell'editor prima di pubblicarla.

**Se qualcosa non va.**
- L'AI dice che non riesce a collegarsi e il pannello non si apre: controlla che il sito sia in **https** e che l'addon sia
  acceso.
- L'AI si collega ma poi riceve sempre "non autorizzato": il server non le passa il permesso. Su un sito aggiornato da una
  versione di prima, chiedi a chi ti gestisce l'hosting di aggiungere al file `.htaccess` del sito, subito sotto
  `RewriteEngine On`, le due righe che stanno nello stesso punto di `install/esempi/htaccess-radice.txt`.
- Il sito sta in una cartella (per esempio `https://esempio.it/sito`) e l'AI non trova come collegarsi: serve una riga
  nel `.htaccess` della radice del dominio (la trova chi ti gestisce l'hosting nel manuale tecnico, capitolo 47).
- "Troppe richieste in un minuto": l'AI ha lavorato troppo in fretta. Aspetta un minuto e chiedile di riprendere.

- "Approva il menu" dà un messaggio rosso "è cambiato dopo la proposta": qualcuno ha toccato il menu dopo che l'AI l'ha
  proposto. Scarta la proposta e chiedine una nuova.
- L'AI dice che non può scrivere un'idea: l'idea è ancora **da decidere** (o è scartata). Approvala in **Idee per articoli**.
- L'AI dice che non c'è uno stile da misurare: il sito non ha ancora articoli pubblicati. Pubblicane qualcuno, oppure scrivi il
  profilo tu in **Stile del sito**.
- Gli articoli dell'AI non ti somigliano: apri **Stile del sito**, correggi il profilo (per esempio "frasi più corte, mai il voi")
  e chiedile di rileggerlo prima di scrivere.

**Cosa non c'è ancora.** L'AI non pubblica e non pubblicherà (è la regola), nemmeno alla data prevista del piano editoriale.
Non cambia da sola menu, header e footer: li propone. Non scrive negli addon (prenotazioni, eventi,
prodotti, corsi) né nella newsletter. Questo addon è provato con un client scritto per le prove, non ancora con Claude e
ChatGPT veri su un sito vero: se un passo non va come scritto qui, segnalalo.

### Checklist

- [ ] Il sito si apre in **https** e l'addon **AI collegate** è acceso.
- [ ] Ho copiato l'indirizzo del connettore da **Collegamenti** e l'ho incollato nella mia AI.
- [ ] Nella pagina del consenso "Torna a" era l'indirizzo della mia AI, e ho dato solo i permessi che servono.
- [ ] In **Collegamenti** la mia AI compare con i permessi giusti.
- [ ] Ho riletto nell'editor ogni bozza scritta dall'AI prima di pubblicarla.
- [ ] Ho guardato le **Proposte** e deciso ognuna.
- [ ] Per le foto CC BY ho citato l'autore.
- [ ] Le chiavi personali che non uso più sono revocate.

---

## 43. Hubble, la console dei siti

**A cosa serve.** Hubble è la console per chi segue più siti fatti con plumeCMS, anche su hosting diversi: appena entri, il
**Riepilogo** ti dice con numeri e grafici come stanno tutti i tuoi siti; nella sezione **Siti** vedi per ogni sito se è aggiornato, se ci sono problemi di sicurezza, quante visite ha, come sta con i motori di
ricerca, se è online e quando scade il suo certificato HTTPS. Ti arriva un'email quando qualcosa non va.

**Hubble vive solo su hubble.plumecms.it** (dalla 2.47.0): è un servizio di plumeCMS, non un addon da accendere sul proprio
sito. Lo zip di plumeCMS non contiene la console e in **Impostazioni > Addon** la sua carta non compare; su un sito che la aveva
accesa (dalla 2.43.0 alla 2.46.0), con l'aggiornamento alla 2.47.0 la console si spegne e si toglie da sola, con un avviso nella
dashboard (pagine, contenuti e impostazioni del sito non cambiano). Per usarla ti registri su **hubble.plumecms.it/hubble/**; i
siti dei clienti si collegano da **Impostazioni > Hubble** (il capitolo del collegamento a Hubble, nella prima parte).
Le parti "(chi gestisce il sito della console)" qui sotto valgono solo per chi gestisce hubble.plumecms.it.

Cosa vale:
- un account da tecnico collega **fino a 3 siti gratis**; se te ne servono di più, li chiedi dalla console (qui sotto, "Chiedere
  più siti");
- il cliente può vedere il suo sito, **in sola lettura**;
- dalla console si chiede al sito solo **"aggiorna"** e **"manda il rapporto"**: niente altro arriva al sito, e il sito
  scarica l'aggiornamento da solo dal sito ufficiale;
- il sito manda solo dati tecnici: mai i dati dei visitatori, degli iscritti o dei clienti.

**Esempio.** Marco è un tecnico: segue il sito di una pizzeria su un hosting e quello di uno studio dentistico su un altro.
Vuole sapere ogni mattina se tutti e due sono a posto, senza entrare nei due pannelli.

### Accendere la console (chi gestisce il sito della console)

Solo su hubble.plumecms.it, installato con lo zip della console (**hubble.plumecms-<versione>.zip**, nella cartella **hubble**
della consegna). La console si aggiorna da sola con il suo pacchetto (**hubble.plumecms-<versione>-aggiornamento.zip**, che
prende dal sito ufficiale; si può caricare anche a mano in **Impostazioni > Aggiornamenti**). Su hubble.plumecms.it non si
carica mai il pacchetto unico.

1. **Impostazioni > Addon**, carta **Hubble, la console**, **Accendi**. Nel menu del pannello compare **Hubble**.
2. Controlla che il sito mandi le email (**Impostazioni > Configurazione email**, capitolo 25): servono per le conferme
   degli account e per gli avvisi.
3. Controlla che il **cron** giri (capitolo 26): il controllo online parte dal giro di ogni 5 minuti, quello del
   certificato dal cron del mattino.
4. Apri l'indirizzo del sito con **/hubble/** in fondo: deve comparire la presentazione "Hubble, la console dei tuoi siti"
   con i pulsanti **Crea un account gratuito** e **Accedi alla tua area** (qui sotto, "La pagina di presentazione").
5. Leggi le pagine **Informativa sui dati** e **Condizioni d'uso** (in fondo alla pagina): sono **bozze**, da far rivedere
   a un legale prima di aprire la console al pubblico.

### La pagina di presentazione

Chi apre **/hubble/** senza essere entrato vede la presentazione della console, con lo stesso aspetto del sito di plumeCMS (fondo
blu notte, titoli grandi, schermate in una finestra di vetro): in cima "Tutti i tuoi siti, in un solo posto" con la schermata
della console, poi quattro numeri (un controllo ogni 5 minuti, 6 semafori per sito, 3 siti gratis, 1 rapporto al mese), cosa fa
Hubble, cosa vuol dire un sito con il bordo rosso, la mattina di un tecnico con tre siti, come si collega un sito in tre passi, il
rapporto del mese, "Gratis fino a 3 siti" e le domande frequenti, con quattro schermate vere della console. L'aspetto non cambia con
il tema del sito che fa da console.

1. Apri **/hubble/** da una finestra in cui non sei entrato (per esempio in incognito).
2. In cima e in fondo ci sono **Crea un account gratuito** (per chi comincia) e **Accedi alla tua area** (per chi ha già
   l'account).
3. Se sei già entrato, la stessa pagina si apre da **/hubble/cos-e/**: in cima trovi la barra della console e **Vai ai tuoi siti**.

Nella pagina non ci sono prezzi: oltre i 3 siti gratuiti si chiedono dalla console.

### Creare l'account da tecnico

1. Apri **/hubble/** e premi **Crea un account gratuito**.
2. Scrivi nome, email e due volte la password (almeno 12 caratteri, non fra le più comuni), spunta le condizioni e premi
   **Crea il mio account**. Compare "Controlla la tua email".
3. Apri l'email "Conferma il tuo account Hubble" e premi **Confermo il mio account**, poi di nuovo **Confermo il mio
   account** nella pagina che si apre.
4. Entra con email e password. La prima volta la console chiede di **attivare il secondo fattore**: è obbligatorio.
5. Apri sul telefono un'app di autenticazione (Google Authenticator, Microsoft Authenticator, Aegis), aggiungi un account e
   inquadra il codice QR (oppure scrivi a mano la chiave sotto).
6. Scrivi nel campo il codice a sei cifre dell'app e premi **Attiva e continua**.
7. Compaiono gli **otto codici di recupero**: scrivili o stampali. Ognuno vale una volta, al posto del codice dell'app, se
   perdi il telefono. Non li vedrai più. Premi **Ho salvato i codici: continua**.

Da adesso per entrare servono la password e il codice dell'app. Dopo cinque codici sbagliati di fila si torna alla password.

### Collegare un sito

1. Nella barra in alto apri **Siti** e, in fondo alla pagina, in **Collega un sito**, premi **Aggiungi un sito** (con nessun sito
   collegato lo trovi anche nel Riepilogo).
2. Compare il **codice di collegamento** (comincia con `HUBBLE1-`): premi **Copia il codice**. Vale 48 ore e si usa una
   volta sola; finché non lo usi lo ritrovi in **Siti**, sotto "Codici da usare".
3. Entra nel pannello del sito da collegare (o chiedi a chi lo gestisce) e apri **Impostazioni > Hubble**.
4. Incolla il codice e premi **Collega a Hubble**. Nel pannello del sito deve comparire "Collegato a Hubble".
5. Torna alla console e apri **Siti**: il sito c'è, e dopo pochi minuti arriva il primo rapporto.

Incollare il codice nel pannello del sito è il **consenso** di chi gestisce il sito: senza quel passo la console non vede
niente. Il sito deve essere aggiornato almeno alla 2.43.0.

Con 3 siti collegati il pulsante non c'è più e compare "Hai raggiunto i 3 siti gratuiti": per collegarne un altro scollega
prima uno dei tuoi siti, oppure premi **Chiedi più siti** (qui sotto).

### La versione della console

In ogni pagina della console, quando sei entrato (tecnico o cliente), nella barra in alto accanto a **HUBBLE** c'è la versione,
per esempio "Hubble su plumeCMS 2.45.0". Si vede anche al telefono. Serve quando scrivi a chi gestisce la console per un problema:
dici la versione che vedi.

### Chiedere più siti

1. Nella barra della console premi **Più siti** (oppure, quando hai collegato tutti i siti che puoi, il pulsante **Chiedi più
   siti** nella pagina dei tuoi siti).
2. Scrivi **quanti siti ti servono in tutto**, contando anche quelli che hai già: un numero da 4 a 500.
3. Scegli **per che tipo di lavoro**: Agenzia, Freelance, Azienda con più siti, Altro.
4. Se vuoi, scrivi un **messaggio** (fino a 1000 caratteri, per esempio che siti segui e da quando ti servono) e un **telefono**.
   Nome ed email li prendiamo dal tuo account.
5. Premi **Manda la richiesta**. Deve comparire "Richiesta mandata" e ti arriva un'email "Abbiamo ricevuto la tua richiesta di più
   siti".
6. Quando il tuo account può collegare più siti ti arriva l'email "Ora puoi collegare fino a N siti": nella pagina dei tuoi siti
   torna **Aggiungi un sito** e c'è scritto, per esempio, "Siti collegati: 3 su 10 consentiti".

Si manda una richiesta alla volta: finché non ti rispondiamo la pagina dice "La tua richiesta è arrivata il ...". Nessun pagamento:
ti rispondiamo per email. Il cliente in sola lettura non chiede siti.

Dalla 2.71.0, nella stessa pagina, sotto la richiesta ci sono anche **Acquista siti in più** e **Chiedi una prova**: aprono il sito
ufficiale di plumeCMS, dove si paga o si chiede la prova; la licenza poi arriva alla console da sola (vedi "La licenza di Hubble" qui
sotto). Se i tuoi siti in più sono in omaggio, al loro posto c'è scritto.

### Quando il tuo ampliamento ha una scadenza

Se chi gestisce la console ti ha dato più siti per un periodo, l'ampliamento ha una data di scadenza: è l'ultimo giorno in cui puoi
collegare tutti quei siti.

1. In cima a ogni pagina della console, sotto la barra, c'è una striscia con i giorni che mancano, per esempio "Mancano 45 giorni
   alla scadenza dell'ampliamento dei siti (fino a 10 siti, scade il 14/01/2027)". Il giorno prima c'è scritto "Manca 1 giorno";
   l'ultimo giorno "Scade oggi l'ampliamento dei siti".
2. La striscia cambia colore e parola man mano che la data si avvicina: **Ampliamento attivo** (oltre 30 giorni), **Scade presto**
   (gialla, da 30 a 8 giorni), **Scade fra pochissimo** (rossa, da 7 giorni in giù), **Ultimo giorno**.
3. Nei 30 giorni prima della scadenza nella striscia compare il pulsante **Chiedi il rinnovo**. Premilo: si apre il modulo "Chiedi il
   rinnovo dei tuoi siti" con già scritto il numero di siti che hai adesso. Puoi lasciarlo così o scrivere un numero più alto.
4. Scegli il tipo di lavoro e premi **Manda la richiesta di rinnovo**. Deve comparire "Richiesta mandata"; nella striscia c'è scritto
   "La tua richiesta di rinnovo è arrivata il ...". Il rinnovo si può chiedere anche se una richiesta ti era già stata accolta.
5. Quando il rinnovo è accolto ti arriva l'email "Ora puoi collegare fino a N siti a Hubble, fino al ..." con la data nuova, e la
   striscia mostra la nuova scadenza.

Prima dei 30 giorni la striscia dice da quando potrai chiedere il rinnovo. Ti scriviamo anche per email 30 giorni, 7 giorni e 1 giorno
prima ("Fra N giorni scade l'ampliamento dei tuoi siti in Hubble", con il pulsante per chiedere il rinnovo).

**Se l'ampliamento scade senza rinnovo**: dal giorno dopo puoi collegare 3 siti, quelli gratuiti, e ti arriva l'email "È scaduto
l'ampliamento dei tuoi siti in Hubble". I siti che hai già collegati **restano collegati**, ma:

1. restano **completi** (semafori, cosa sistemare, rapporto del mese, Aggiorna ora) solo i **3 siti collegati per primi**;
2. degli altri vedi **solo il nome e l'indirizzo**, con la scritta "Oltre i siti consentiti: chiedi il rinnovo per vedere di nuovo
   i dati" e il pulsante **Chiedi il rinnovo**. Per questi siti non facciamo il controllo online e del certificato, non ti mandiamo
   email e non parte il rapporto del mese; puoi solo scollegarli. Il tuo cliente vede anche lui solo nome e indirizzo;
3. in cima alle pagine compare "Hai N siti collegati e ne puoi avere 3: quelli già collegati restano collegati, per aggiungerne altri
   chiedi il rinnovo. Restano completi i 3 siti collegati per primi" e il pulsante **Aggiungi un sito** sparisce finché non torni
   sotto i 3 siti o non chiedi di nuovo più siti.

I siti ridotti continuano a mandare i loro rapporti: appena il rinnovo è accolto tornano completi da soli, con i dati aggiornati. Se
scolleghi uno dei siti completi, il primo dei siti ridotti torna completo. Il cliente in sola lettura non vede la striscia.

### Il Riepilogo: la prima pagina quando entri

Dalla 2.53.0, quando entri nella console arrivi al **Riepilogo**: tutti i tuoi siti in una pagina, con i numeri e i grafici. L'elenco
dei siti, uno per uno, sta nella sezione **Siti** (nella barra in alto, accanto a **Riepilogo**).

**Esempio.** Marco segue quattordici siti. Lunedì mattina apre la console e legge: 12 siti collegati, 4 da sistemare, 5 da aggiornare,
1 non raggiungibile. In **Da fare adesso** il primo è il ristorante, giù da 25 minuti.

![Hubble, il Riepilogo: i numeri in evidenza, la riga dei siti oltre il limite e Da fare adesso](immagini/manuale-uso/43-riepilogo.jpg)

1. **Siti collegati**: i siti che vedi, senza quelli oltre il limite. Ogni riquadro è un link: porta alla sezione Siti con il filtro
   giusto (per esempio **Da sistemare** apre i siti con un semaforo rosso).
2. **Da sistemare**, **Da migliorare**, **Tutto a posto**: quanti siti hanno almeno un semaforo rosso, almeno uno giallo, o niente da
   sistemare. Un sito che non ha ancora mandato il primo rapporto è detto a parte, sotto i numeri.
3. **Da aggiornare**: i siti con una versione di plumeCMS più nuova da installare. Accanto: **Non raggiungibili ora** e **Certificati
   entro 30 giorni** (anche quelli già scaduti).
4. I siti **oltre i siti consentiti** al tuo account non entrano nei numeri né nei grafici: questa riga dice quanti sono e porta a
   **Chiedi più siti** (o **Chiedi il rinnovo** se il tuo ampliamento è scaduto).
5. **Da fare adesso**: i siti da guardare per primi (giù, poi quelli da sistemare, poi i certificati in scadenza), con il motivo. Il
   nome porta al dettaglio del sito.
6. **Aggiorna a ...**: c'è solo se il sito ha una versione nuova; chiede conferma e lo aggiorna come "Aggiorna più siti insieme"
   (qui sotto).

Più giù ci sono i grafici:

![Hubble, i grafici del Riepilogo: stato dei siti, versioni, online negli ultimi 30 giorni, problemi per categoria e certificati](immagini/manuale-uso/43-grafici.jpg)

1. **Lo stato dei siti**: la ciambella con i quattro stati; accanto, la legenda con segno, parola, numero e percentuale.
2. **Le versioni di plumeCMS**: quanti siti per versione, la più nuova in cima; il link porta ai siti da aggiornare.
3. **Online negli ultimi 30 giorni**: la media dei controlli con i siti online e una barra al giorno (piena = sempre online; i colori
   hanno la chiave in parole sotto).
4. **I numeri giorno per giorno**: si apre e mostra la tabella dei 30 giorni.

Sotto ci sono anche **I problemi per categoria** (per ogni categoria quanti siti hanno qualcosa da sistemare e quanti da migliorare)
e **Le scadenze dei certificati** (scaduti, entro 7 giorni, da 8 a 30, da 31 a 90, oltre, non ancora letti). Il cliente in sola
lettura vede lo stesso Riepilogo, con i soli siti a cui è invitato e senza pulsanti.

### Trovare i siti: i filtri della sezione Siti

1. Nella barra in alto premi **Siti**.
2. In cima scegli un filtro: **Tutti**, **Con un aggiornamento**, **Con problemi** (rossi e gialli), **Da sistemare**, **Da
   migliorare**, **Non raggiungibili**. Accanto a ogni filtro c'è quanti siti ci sono.
3. Per cercare un sito scrivi una parte del nome o dell'indirizzo in **Cerca per nome o indirizzo** e premi **Cerca**. **Togli la
   ricerca** torna a tutti.
4. Il filtro resta nell'indirizzo della pagina: ricaricando non lo perdi, e puoi mandare il link a un collega.

Se un filtro è vuoto la pagina lo dice ("Nessun sito non raggiungibile in questo momento: bene così"); una ricerca senza risultati
ti suggerisce una parola più corta.

### Aggiornare più siti insieme

**Esempio.** È uscita la 2.53.0 e cinque siti di Marco sono ancora alla 2.51.0 o alla 2.52.0. Invece di entrare in ognuno, li
aggiorna da **Siti** in tre clic.

![Hubble, Siti con il filtro Con un aggiornamento: tre siti selezionati e i due pulsanti](immagini/manuale-uso/43-siti.jpg)

1. Premi il filtro **Con un aggiornamento**: restano i siti con una versione nuova, ognuno con l'etichetta **Da aggiornare a ...**.
   La versione è sempre l'ultima ufficiale: in cima alla pagina (e al Riepilogo) una riga dice "Ultima versione ufficiale: 2.53.0
   (controllata alle 21:50)". La console la chiede a plumecms.it ogni 15 minuti e di nuovo quando apri la conferma; se plumecms.it non
   risponde, la riga lo dice e la console usa la versione più nuova che i siti hanno indicato. Un sito che ha già l'ultima versione non
   ha l'etichetta e, se lo selezioni, resta fuori ("già aggiornato").
2. (Se serve) cerca un sito per nome.
3. **Seleziona tutti quelli mostrati** spunta tutte le caselle della pagina.
4. Oppure spunta solo i siti che vuoi, con la casella accanto al nome.
5. Premi **Aggiorna i selezionati (N)**: il numero dice quanti ne hai scelti.
6. **Aggiorna tutti quelli da aggiornare (N)** prende tutti i tuoi siti con una versione nuova, anche quelli che il filtro non mostra.

Prima di partire si apre una finestra:

![La conferma: i siti con la versione da cui partono e quella a cui arrivano](immagini/manuale-uso/43-conferma.jpg)

1. L'elenco dei siti, con la versione di adesso e quella di arrivo.
2. **Sì, aggiorna N siti** fa partire l'aggiornamento; **Annulla** (o il tasto Esc) chiude senza fare niente.

Dopo la conferma, in cima alla pagina compare l'aggiornamento in corso:

![L'aggiornamento in corso: un sito per riga con lo stato e il motivo](immagini/manuale-uso/43-lancio.jpg)

1. La riga di riepilogo: quanti sono fatti, in corso, in coda, falliti o rifiutati. Si aggiorna da sola, senza ricaricare.
2. Lo stato di ogni sito, sempre con un segno e una parola: **In coda**, **In corso** (il sito ha ricevuto il comando), **Fatto** con
   la versione nuova, **Fallito**, **Rifiutato** (il sito ha detto di no, per esempio perché ha moduli suoi) o **Non raggiungibile
   adesso** (il comando arriva con il suo prossimo rapporto). Sotto, il motivo in parole.
3. **Riprova i falliti** rimette in coda i siti falliti o non raggiungibili (i rifiutati no: per quelli c'è **Aggiorna comunque**, qui
   sotto).

La console manda i comandi pochi alla volta (al massimo 10 al minuto), con lo stesso "Aggiorna ora" del dettaglio di un sito: ogni sito
scarica da solo la versione ufficiale, controlla la firma, fa la copia di sicurezza e torna indietro se qualcosa non va. **Puoi chiudere
la pagina**: la console continua da sola, e lo stato lo ritrovi riaprendo **Siti**. In fondo alla pagina, **Aggiornamenti lanciati**
elenca gli ultimi 20: quando, chi, quanti siti e com'è andata; un clic riapre lo stato. Un sito già in un aggiornamento in corso non
entra in un altro; i siti oltre il limite non hanno la casella. Il cliente in sola lettura non ha caselle né pulsanti.

### Aggiornare anche chi rifiuta: Aggiorna comunque

Un sito può rifiutare l'aggiornamento: perché ha **moduli suoi**, perché nel suo pannello c'è **un pacchetto caricato a mano e non
ancora applicato**, o perché l'ultimo tentativo con quella versione non è riuscito. Se sai cosa fai, puoi forzarlo.

**Esempio.** Marco lancia l'aggiornamento di cinque siti e tre rispondono "Rifiutato". Lo studio legale ha un modulo fatto apposta, ma
Marco sa che il modulo non usa le parti del CMS che cambiano: lo forza.

1. Nell'aggiornamento in corso (o riaprendolo da **Aggiornamenti lanciati**), sulla riga del sito rifiutato premi **Aggiorna comunque**.
   Per tutti i rifiutati insieme c'è **Forza i rifiutati**, sotto l'elenco.
2. Si apre una pagina di conferma: spiega il rischio e, per ogni sito, perché aveva rifiutato e cosa vuol dire forzare (per esempio: "il
   sito ha moduli suoi che l'aggiornamento non contiene: se un modulo usa parti del CMS che cambiano, alcune pagine possono smettere di
   funzionare").
3. Leggi e premi **Sì, forza N siti**; **Annulla** torna indietro senza fare niente.
4. Parte un aggiornamento nuovo, segnato **Aggiornamento forzato**; ogni riga ha l'etichetta "forzato". Nel registro **Aggiornamenti
   lanciati** resta scritto "forzato".
5. Dopo, apri il sito e guarda le pagine importanti.

Puoi anche forzare fin dall'inizio: nella finestra di conferma spunta **Forza anche i siti che rifiutano** (è spenta di partenza); la
console ti chiede una seconda conferma con il rischio prima di partire.

Forzare non salta nessuna sicurezza: il sito installa solo il pacchetto ufficiale con la firma di plumeCMS, fa la copia prima, controlla
le sue pagine dopo e torna com'era da solo se il controllo non passa. La cartella dei moduli non si tocca; il pacchetto caricato a mano
resta lì, non applicato e non cancellato. Nel registro degli aggiornamenti del sito (Impostazioni > Aggiornamenti) resta scritto
"Forzato da Hubble". Forza solo il tecnico che segue il sito. Un sito con una versione prima della 2.53.1 non conosce l'aggiornamento
forzato: la console lo dice ("aggiornalo dal pannello") e non glielo manda.

### Quanto pesano i siti e la pulizia sicura

Ogni sito dalla 2.59.0 dice a Hubble quanto pesa: il database (con il numero di tabelle e le cinque più pesanti), i file caricati, gli
aggiornamenti con snapshot e copie, i log, e quanto spazio si libererebbe con la **pulizia sicura**. Il sito rifà il conto una volta al
giorno e dopo ogni pulizia, non a ogni rapporto, così non rallenta.

**Esempio.** L'hosting di Ferramenta Colombo avvisa Marco che lo spazio sta finendo. In Hubble Marco vede che il sito può liberare circa
296 MB, quasi tutti snapshot vecchi: lo pulisce da lì, senza entrare nel pannello del sito.

Dove lo vedi:

- nel **Riepilogo**, la tessera **Spazio liberabile**: quanto si libera in tutto e quanti siti hanno più di 50 MB da liberare (un clic
  apre l'elenco già filtrato);
- in **Siti**, sotto ogni sito, una riga con database, file e "si possono liberare circa ..."; il filtro **Da pulire** mostra solo i siti
  con più di 50 MB da liberare;
- nel dettaglio di un sito, la sezione **Spazio**.

![Il dettaglio di un sito, sezione Spazio: i pesi, le tabelle più pesanti e cosa toglie la pulizia sicura](immagini/manuale-uso/43-spazio.jpg)

1. I pesi: database con il numero di tabelle, file caricati, aggiornamenti con snapshot e copie, log, e il riquadro **Si può liberare
   con la pulizia sicura**.
2. **Le tabelle più pesanti**: le cinque tabelle del database che occupano di più.
3. **Cosa toglie la pulizia sicura**, voce per voce. Ottimizza le tabelle è una stima e non entra nel totale.
4. **Pulisci** pulisce solo questo sito, dopo la stessa conferma qui sotto. Sotto, la data dell'ultima misura e, dopo una pulizia,
   l'ultima pulizia fatta da Hubble con quanto ha liberato.

**Cosa toglie la pulizia sicura**, sempre la stessa, senza scelte da fare:

- i pacchetti di aggiornamento già applicati;
- gli snapshot, tenendo gli ultimi 3;
- i log fermi da più di 30 giorni;
- i file messi da parte dai ripristini e gli avanzi di un cambio di database;
- le tabelle di lavoro rimaste a metà da un ripristino o da un cambio di database;
- le righe dei registri più vecchie di 90 giorni (mai gli accessi e i blocchi della sicurezza);
- le versioni dell'editor oltre le ultime 10 di ogni pagina (mai quelle pubblicate o con una nota);
- per ultimo Ottimizza le tabelle.

**Non tocca mai**: le immagini (anche quelle non usate), il cestino, le copie del sito, i file dei contatti e i contenuti. Per queste
cose c'è **Impostazioni > Pulizia** nel pannello del sito (capitolo 29), dove scegli tu voce per voce. Se il sito sta aggiornandosi,
ripristinando una copia o cambiando database, la pulizia non parte e il motivo si legge nello stato.

**Pulire più siti insieme.**

1. Nella barra in alto premi **Siti** e scegli il filtro **Da pulire** (o un altro filtro).
2. Spunta i siti, o premi **Seleziona tutti quelli mostrati**.
3. Premi **Pulisci i selezionati (N)**: il numero conta solo i siti che si possono pulire.

![La conferma della pulizia: quanto si libera per sito e in totale](immagini/manuale-uso/43-pulisci.jpg)

1. L'elenco dei siti, con quanto si può liberare in ognuno e i pesi di adesso.
2. Il totale, secondo l'ultimo rapporto di ogni sito. Il numero vero lo dice ogni sito alla fine.
3. **Sì, pulisci N siti** fa partire la pulizia; **Annulla** torna all'elenco senza fare niente.

Poi la pulizia procede come un aggiornamento in blocco: stessa riga di stato, stessi stati (**In coda**, **In corso**, **Fatto** con lo
spazio liberato, **Fallito**, **Rifiutato**, **Non raggiungibile adesso**), **Riprova i falliti**, e nel registro in fondo la scritta
"pulizia". Una pulizia non si forza. I siti con una versione prima della 2.59.0 restano fuori ("aggiornalo prima") e così i siti oltre
il limite. Pulisce solo il tecnico che segue il sito; il cliente in sola lettura vede i pesi ma non ha caselle né pulsanti. Nel
registro della sicurezza del sito resta scritto "Pulizia del sito" con quanto è stato liberato.

### Fare la copia dei siti da Hubble

Ogni sito dalla 2.60.0 fa una **copia del sito** quando glielo chiedi da Hubble: database, file caricati, temi e moduli in uno zip, con
lo stesso motore di **Impostazioni > Copia del sito** (capitolo 29). La copia **resta sul sito**: non arriva a Hubble e non va da nessun
altra parte. La trovi nel pannello del sito, in Impostazioni > Copia del sito, da dove si scarica o si rimette. Ogni sito tiene le
ultime 6 copie: le più vecchie si cancellano da sole.

**Esempio.** Marco deve cambiare il tema della Pizzeria La Pala. Prima di cominciare, da Hubble preme **Fai una copia adesso**: se
qualcosa va storto, la copia di stamattina è nel pannello del sito.

**Una copia di un sito.**

1. In **Siti** fai clic sul nome del sito.
2. Nella sezione **Copie del sito** leggi quando è stata fatta l'ultima copia e quante ce ne sono.
3. Premi **Fai una copia adesso**.
4. Deve comparire "Il sito ha ricevuto il comando: fa la copia e la tiene in Impostazioni, Copia del sito". L'esito arriva con il rapporto
   che segue, di solito in pochi minuti, nel riquadro **Comandi**: "copia fatta (peso): resta sul sito".

**Più siti insieme.**

1. In **Siti** scegli il filtro **Senza copia da 14 giorni**: mostra i siti che non hanno una copia da 14 giorni o più, o non ne hanno
   nessuna. Nel Riepilogo la tessera **Senza copia da 14 giorni** porta allo stesso elenco.
2. Spunta i siti, o premi **Seleziona tutti quelli mostrati**.
3. Premi **Fai una copia dei selezionati (N)**: il numero conta solo i siti che la sanno fare.
4. Si apre la conferma, con l'ultima copia di ogni sito. Premi **Sì, fai la copia di N siti**, oppure **Annulla**.

Poi la copia procede come un aggiornamento in blocco: stessa riga di stato, stessi stati (**In coda**, **In corso**, **Fatto**,
**Fallito**, **Rifiutato**, **Non raggiungibile adesso**), **Riprova i falliti**, e nel registro in fondo la scritta "copia". Sotto ogni
sito, in Siti, la riga **Ultima copia** dice la data e il peso.

**La copia settimanale.** Nel dettaglio di un sito, sezione **Copie del sito**, spunta **Copia settimanale** e premi **Salva**: da quel
momento Hubble chiede al sito una copia ogni 7 giorni. Se il sito ha già una copia di meno di 7 giorni (anche fatta a mano), aspetta.
Se la copia settimanale è accesa e l'ultima copia ha 14 giorni o più, fra le cose da migliorare compare "Nessuna copia da N giorni".

Una copia non parte se il sito sta aggiornandosi, ripristinando una copia o cambiando database, o se sul suo disco non c'è posto per
una copia grande come il sito: il motivo si legge nei Comandi ("copia non fatta: ..."). Se manca spazio, prima **Pulisci** e poi
riprova. I siti con una versione prima della 2.60.0 restano fuori ("troppo vecchio: aggiornalo prima") e la riga dice "non
disponibile". Le copie le chiede solo il tecnico che segue il sito: il cliente in sola lettura vede le date, ma non ha pulsanti. Nel
registro della sicurezza del sito resta scritto chi ha chiesto la copia (Hubble) e com'è andata.

### Quanto è veloce un sito

Hubble controlla la home di ogni sito ogni 5 minuti. Dalla 2.60.0 tiene i tempi di risposta e li confronta con quelli di sempre.

1. Apri il dettaglio del sito e scendi alla sezione **Online e certificato, velocità e dominio**.
2. **Velocità normale** è il tempo tipico del sito, calcolato sui 7 giorni prima (serve almeno un giorno di misure).
3. I due grafici, **24 ore** e **7 giorni**, mostrano i tempi ora per ora e giorno per giorno; sotto ogni grafico c'è il riassunto in
   parole (minimo, media, massimo).

Se per mezz'ora di fila (6 controlli) la home risponde in più del doppio del solito, fra le cose da migliorare compare **Più lento del
solito**; se risponde in più di 2 secondi, **Lento: oltre 2 secondi**. Ti arriva un'email, una sola finché il sito non torna veloce.

### Quando scade il dominio

Una volta al giorno Hubble chiede la data di scadenza del dominio di ogni sito al registro pubblico dei domini (il servizio RDAP, lo
stesso che usano i registri per dire chi possiede un nome). La data compare nella sezione **Online e certificato, velocità e dominio**,
accanto al certificato: "Dominio esempio.it scade il ... (fra N giorni)".

- A 30 giorni dalla scadenza compare "Dominio: scade fra N giorni" fra le cose da migliorare e ti arriva un'email.
- A 7 giorni diventa una cosa da sistemare (rossa) e arriva un'altra email.
- Dopo la scadenza: "Dominio scaduto".

Rinnova il dominio da chi l'ha registrato (spesso è lo stesso fornitore dell'hosting): dopo il rinnovo, al controllo del giorno dopo, la
data cambia e le voci spariscono. Alcuni registri non dicono la scadenza: allora la riga dice "scadenza non disponibile" con il motivo.
Nel Riepilogo la tessera **Domini in scadenza** compare quando almeno un dominio scade entro 30 giorni.

### Le email che non partono

Ogni sito dalla 2.60.0 dice quante email ha mandato negli ultimi 7 giorni e quante non sono partite, con i motivi più frequenti. Gli
indirizzi email e gli indirizzi IP non lasciano mai il sito: nei motivi diventano "[indirizzo]" e "[ip]".

1. Apri il dettaglio del sito e scendi alla sezione **Email**.
2. Leggi **Partite in 7 giorni**, **Non partite in 7 giorni**, i motivi (con quante volte) e quali email (form, newsletter, avvisi...).

Con almeno un'email non partita compare "N email non partite in 7 giorni" fra le cose da migliorare; con più di 10 diventa una cosa da
sistemare. Di solito si risolve nel pannello del sito, in Impostazioni > Configurazione email, con "Manda un'email di prova" (capitolo 25).

### Chi entra nel pannello dei siti

Ogni sito dalla 2.60.0 dice chi è entrato nel suo pannello negli ultimi 7 giorni, con l'indirizzo IP **accorciato** ai primi due gruppi
(per esempio "93.41.*.*"): l'indirizzo intero resta sul sito.

1. Apri il dettaglio del sito e scendi alla sezione **Accessi al pannello**.
2. Per ogni accesso leggi chi, quando e da quale indirizzo; un accesso da un indirizzo mai visto per quell'utente ha l'etichetta
   **nuovo**.

Hubble impara gli indirizzi dal primo rapporto con gli accessi (quelli non sono "nuovi"). Dopo, un utente che entra da un indirizzo mai
visto fa comparire "Accesso da un indirizzo nuovo" fra le cose da migliorare per 7 giorni e ti manda un'email. Di solito è un telefono, un
viaggio o una rete nuova: chiedi alla persona se era lei. Se non era lei, cambia subito la sua password nel pannello del sito, in Utenti.
Hubble **non dice da dove viene un indirizzo**: non cerca posizioni geografiche e non manda gli indirizzi a nessun servizio esterno.

### Lo spazio nel tempo

Ogni giorno Hubble tiene il peso del sito (database e file) da quando il sito lo manda (2.59.0). Nella sezione **Spazio** del dettaglio,
il grafico **Spazio nel tempo** mostra gli ultimi 12 mesi, un mese per barra, con il database e i file uno sopra l'altro e il riassunto
in parole. Se in meno di 3 mesi lo spazio raddoppia (e cresce di almeno 20 MB) compare "Lo spazio è raddoppiato" fra le cose da
migliorare e ti arriva un'email: guarda cosa è cresciuto e, se sono log o snapshot, premi **Pulisci**.

### Note e promemoria di un sito

Nel dettaglio di ogni sito, dalla 2.62.0, la sezione **Note e promemoria** è il tuo quaderno per quel sito. La vedi solo tu: il cliente
in sola lettura non la vede.

**Esempio.** Il dominio della Pizzeria La Pala scade a marzo e il cliente vuole rinnovarlo lui. Marco scrive nelle note "Hosting: il
pannello lo ha il figlio del titolare" e aggiunge un promemoria per il 20 febbraio: "Ricordare a Gino il rinnovo del dominio".

**Le note.**

1. In **Siti** fai clic sul nome del sito e scendi a **Note e promemoria**.
2. Scrivi nel campo **Note sul sito** (dove sta l'hosting, chi è il referente, cosa avete concordato): fino a 2.000 caratteri, anche su
   più righe.
3. Premi **Salva le note**. Deve comparire "Note salvate.".

**Un promemoria.**

1. Sotto **Promemoria** scegli **Il giorno** dal calendario (da oggi a 5 anni) e scrivi **Cosa ricordare**.
2. Premi **Aggiungi il promemoria**. Il promemoria compare nell'elenco con il suo giorno.
3. Quel giorno, nel fuso orario del tuo account, il promemoria compare in cima all'elenco con il segno giallo, nel **Riepilogo** fra le
   cose **Da fare adesso**, e ti arriva **un'email sola**.
4. Quando l'hai fatto premi **Fatto** (qui o nel Riepilogo): sparisce dalle cose da fare e va in **Gli ultimi fatti**. Se non serve più,
   **Elimina**.

Fino a 50 promemoria da fare per sito. Un promemoria arrivato resta finché non premi **Fatto**: non te lo ricordiamo una seconda volta per
email.

### Le etichette: raggruppare i siti

Con le etichette metti insieme i siti che vuoi trattare insieme: "negozi", "clienti di Marco", "da rinnovare". Un sito può averne più di
una.

**Creare le etichette.**

1. Nella barra in alto premi **Etichette**.
2. In **Una etichetta nuova** scrivi il **Nome** (fino a 40 caratteri), scegli il **Colore** fra i nove della tavolozza (ognuno ha il suo
   nome accanto) e premi **Crea l'etichetta**.
3. Per cambiare nome o colore apri l'etichetta nell'elenco **Le tue etichette**, cambia e premi **Salva**; per toglierla premi **Elimina
   l'etichetta** (i siti restano, perdono solo l'etichetta).

**Metterle a un sito.** Nel dettaglio del sito, sezione **Etichette**, spunta quelle che vuoi e premi **Salva le etichette**. Le
etichette compaiono sotto il nome del sito e sulla sua scheda in Siti.

**Guardare solo un gruppo.** Nel **Riepilogo** e in **Siti**, sopra i numeri, c'è la fila delle etichette con quanti siti hanno ognuna.
Fai clic su un'etichetta: i numeri, i grafici, le cose da fare e l'elenco contano solo i siti di quel gruppo. In Siti compare "Il gruppo
... ha N siti" con due pulsanti:

- **Seleziona tutto il gruppo** spunta tutti i siti del gruppo: poi premi **Aggiorna i selezionati**, **Pulisci i selezionati** o **Fai
  una copia dei selezionati**, con le stesse conferme e gli stessi limiti di sempre;
- **Togli il filtro** torna a tutti i siti.

Con un gruppo scelto il pulsante diventa **Aggiorna tutti quelli da aggiornare del gruppo**: vale solo per i siti del gruppo.

### La finestra di manutenzione

La finestra dice **quando** Hubble può lavorare su un sito: per esempio solo di notte, quando nessuno usa il negozio online. Dentro la
finestra partono l'aggiornamento, la pulizia e la copia, sia quelli che chiedi tu sia quelli automatici della console (la copia
settimanale, i lanci in blocco). Fuori dalla finestra **aspettano** e partono da soli quando si apre. La richiesta del rapporto parte
sempre.

![La finestra di manutenzione nel dettaglio di un sito: quando lavora la console (1), solo in certi giorni e orari (2), i giorni (3), le ore (4) e Salva la finestra (5)](immagini/manuale-uso/43-finestra.jpg)

1. Nel dettaglio del sito scendi a **Finestra di manutenzione**. In alto leggi quando lavora adesso la console, se adesso la finestra è
   aperta e il tuo fuso orario.
2. In **Quando può lavorare la console** scegli **Solo in questi giorni e orari**.
3. Spunta i **Giorni** e scrivi **Dalle** e **Alle**. Se l'ora di fine viene prima di quella di inizio (dalle 22:00 alle 06:00) la
   finestra finisce il giorno dopo; con le due ore uguali vale tutto il giorno.
4. Premi **Salva la finestra**. Deve comparire "Finestra salvata: ..." con la finestra scritta in parole.

Per tornare a "sempre" scegli **Sempre, a qualsiasi ora** e salva.

**Cosa succede fuori dalla finestra.** Se premi **Aggiorna ora** o **Fai una copia adesso** quando la finestra è chiusa, compare
"Adesso sei fuori dalla finestra di manutenzione del sito: il comando aspetta e parte da solo ..." con il momento in cui si apre.
**Pulisci** passa sempre dalla pagina di conferma, che dice quali siti sono fuori dalla finestra. Nei **Comandi** il comando dice "in attesa della finestra di manutenzione". In un aggiornamento in blocco la riga del sito dice **In
attesa della finestra** e il lancio non è finito finché quel sito non è partito. In Siti la scheda di un sito con la finestra chiusa ha
l'etichetta **Fuori dalla finestra**.

**Farlo partire subito.**

- **Aggiorna comunque** salta sempre la finestra.
- Negli altri casi spunta **Ignora la finestra** accanto al pulsante (nel dettaglio) o nella finestra di conferma (nei lanci in blocco:
  compare solo se un sito scelto è fuori). Hubble chiede di confermare una seconda volta: **Sì, fallo partire adesso** (o **Sì, falli
  partire adesso**). Nei Comandi resta scritto "fuori dalla finestra, confermato".

**Il fuso orario e la finestra dei siti nuovi.** In **Account**, sezione **Fuso orario e finestra di manutenzione**:

1. Scegli il tuo **Fuso orario** (di partenza Europe/Rome): vale per le finestre e per il giorno dei promemoria.
2. Se vuoi, scegli una finestra: la prende da sola ogni sito che colleghi da lì in poi.
3. Spunta **Usa questa finestra anche per tutti i siti già collegati** solo se vuoi sostituire la finestra di tutti i tuoi siti.
4. Premi **Salva**. Deve comparire "Fatto: il fuso orario e la finestra dei siti nuovi sono salvati.".

L'aggiornamento automatico che un sito fa da solo di notte lo decide il sito, nel suo pannello (Impostazioni > Aggiornamenti, capitolo
28): la finestra di Hubble vale per i comandi della console. Nel dettaglio la sezione della finestra dice a che ora il sito si aggiorna da
solo. Il cliente in sola lettura non vede la finestra, e i siti oltre i siti consentiti non hanno né finestra né etichette né note.

**Prima di cambiare una finestra, controlla:**

- [ ] il fuso orario in Account è quello giusto;
- [ ] la finestra è larga abbastanza (un aggiornamento dura di solito qualche minuto, una copia di un sito grande anche di più);
- [ ] dopo il salvataggio la riga **Adesso** dice se la finestra è aperta o chiusa, come ti aspetti.

### Il tuo tema: i colori della console

Dalla 2.67.0 scegli tu con quali colori e caratteri vedi la console: sono i temi di plumeCMS, gli stessi che si usano per i siti. Il
tema vale per tutte le pagine della console (Riepilogo, Siti, il dettaglio dei siti, il rapporto del mese, Etichette, Account) e lo
vedono anche i clienti che hai invitato. La pagina di presentazione resta com'è.

**Esempio.** Marco segue scuole e corsi e vuole la console sul verde ardesia: sceglie **Aula**.

![La pagina Il tuo tema: il tema in uso (1), la carta di un tema scelta (2), Guarda come viene (3) e Usa il tema scelto (4)](immagini/manuale-uso/43-tema.jpg)

1. Nella barra in alto premi **Account** e, nella sezione **Il tuo tema**, premi **Scegli il tema**. In alto leggi **Adesso usi** con il
   tema di oggi: all'inizio è **Quello di partenza**.
2. Ogni carta ha l'anteprima del tema, il nome, una riga che lo descrive e i suoi quattro colori. Fai clic sulla carta che ti piace: il
   cerchio in alto a sinistra si accende e la carta ha il bordo.
3. Se vuoi vedere prima come viene, premi **Guarda come viene** sotto la carta: la pagina si apre con quel tema e in alto la fascia
   "Prova: stai guardando la console con ... Non è ancora salvato.". Da lì premi **Usa ...** per tenerlo, o **Torna al tuo**.
4. Premi **Usa il tema scelto** (resta in fondo alla finestra mentre scorri). Deve comparire "Fatto: il tema è salvato. Lo vedi in tutte
   le pagine della console." e sulla carta la scritta **In uso**.

Per tornare a come era sempre, scegli la carta **Quello di partenza** e premi **Usa il tema scelto**.

**I colori si leggono sempre.** Se un colore del tema si legge poco sul suo fondo (un testo grigio chiaro su un fondo chiaro, un tema tutto
rosso), la console lo scurisce o lo schiarisce da sola finché si legge bene. Per questo un tema nella console può avere un colore un po'
diverso da quello dei siti. I semafori restano **rosso, giallo e verde** con ogni tema e hanno sempre anche il segno (✕, !, spunta) e la
parola; i bordi rossi dei siti con un problema restano rossi.

**I clienti.** Il cliente in sola lettura vede la console con il tema del tecnico che lo ha invitato e non può cambiarlo.

**Prima di scegliere un tema, controlla:**

- [ ] con **Guarda come viene** i numeri e le scritte del Riepilogo si leggono bene;
- [ ] i tuoi clienti lo vedranno uguale: scegli un tema che va bene anche per loro;
- [ ] dopo **Usa il tema scelto** la riga **Adesso usi** dice il tema giusto.

### Leggere i semafori

In **Siti** ogni sito ha sei riquadri. Ognuno ha un segno e una parola, non solo un colore:

| Segno | Vuol dire |
|---|---|
| ✓ (spunta) | tutto bene |
| ! | da guardare |
| ✕ | un problema |
| ? | non ancora noto (per esempio il primo rapporto non è arrivato) |

- **Aggiornamenti**: "Aggiornato", "Da aggiornare a ..." oppure "Aggiornamento a ... non riuscito".
- **Sicurezza**: file del CMS diversi da quelli ufficiali, amministratori senza secondo fattore, cartella install rimasta,
  molti accessi sbagliati.
- **Online**: la home risponde (con il tempo di risposta) oppure "Giù dalle ...".
- **Certificato**: quanti giorni mancano alla scadenza.
- **Motori di ricerca**: "Visibile ai motori", oppure il sito nascosto (noindex), il robots.txt che blocca tutto, la sitemap che
  non risponde. Dalla 2.66.0 anche gli avvisi del controllo settimanale del sito (pagine diventate invisibili, link rotti, clic in
  calo, errori nei dati per Google, catene di redirect, robot bloccati), con il "Cosa fare".
- **Ultimo rapporto**: quando è arrivato; da guardare dopo un giorno e mezzo, un problema dopo tre giorni.

Dalla 2.60.0 i semafori restano sei, ma contano anche le cose nuove: la scadenza del dominio sta nel **Certificato**, il sito lento, le
email non partite e lo spazio che raddoppia in **Online**, la copia settimanale ferma e gli accessi da un indirizzo nuovo in
**Sicurezza**. Nel dettaglio ogni voce ha la sua categoria (Dominio, Email, Copie, Spazio).

Fai clic sul nome del sito per il dettaglio: **Aggiornamenti**, **Sicurezza** (con l'elenco dei file cambiati),
**Statistiche** (visite e pagine più viste, se sul sito è acceso l'addon Statistiche), **Motori di ricerca** (noindex,
robots.txt, sitemap, pagine senza descrizione, immagini senza testo alternativo, indirizzi non trovati) e **Online e
certificato**. Dalla 2.60.0 ci sono anche **Copie del sito**, **Email** e **Accessi al pannello**, e la sezione Online si chiama
**Online e certificato, velocità e dominio**.

### Cosa vuol dire il bordo rosso

Un sito con qualcosa da sistemare ha il **bordo rosso** e l'etichetta **Da sistemare: N cose**; se è solo da migliorare, il bordo
è **giallo** (viola nel tema scuro) con **Da migliorare**. Il colore non è mai da solo: c'è sempre il segno (✕ o !) e la parola.

1. In **Siti** (il filtro **Con problemi** li mette in fila), sotto il nome di un sito con il bordo colorato, leggi le **tre cose più gravi**, ognuna con la sua
   categoria, per esempio "Sicurezza: 2 file del CMS sono diversi da quelli ufficiali (2 cambiati): includes/functions.php,
   sito/viste.php".
2. Se ce ne sono altre, premi **+N altri**: si apre il dettaglio del sito, sull'elenco completo.
3. Nel dettaglio, in cima, ogni voce ha la **categoria** (Aggiornamenti, Sicurezza, Online, Certificato, Motori di ricerca, Ultimo
   rapporto), la **gravità** (Da sistemare, Da migliorare), cosa succede e **Cosa fare**. Con più di tre file cambiati, **Tutti i
   N file** apre l'elenco intero.
4. Fai quello che dice **Cosa fare**, poi premi **Chiedi il rapporto adesso**: quando la cosa è sistemata, la voce sparisce e il
   bordo torna normale.

Le cose che fanno rosso: un aggiornamento non riuscito, file del CMS cambiati, il sito giù, il certificato che scade entro 7 giorni,
scaduto o non valido, il sito nascosto ai motori di ricerca o bloccato dal robots.txt, nessun rapporto da più di tre giorni. Quelle
che fanno giallo: una versione nuova da installare, gli aggiornamenti automatici spenti, amministratori senza secondo fattore o nuovi,
la cartella install, 20 o più accessi sbagliati in 24 ore, il certificato entro 30 giorni, la sitemap che non risponde, l'ultimo
rapporto di più di un giorno e mezzo fa. Quando tutto va bene il dettaglio dice "Tutto a posto: niente da sistemare in questo sito".

Il cliente in sola lettura vede lo stesso elenco: in cima una riga gli dice che queste cose le sistema il tecnico.

### Aggiorna ora e Chiedi il rapporto adesso

1. Apri il dettaglio del sito.
2. Premi **Aggiorna ora** per chiedere al sito di installare l'ultima versione ufficiale. Il sito la scarica da plumecms.it,
   controlla la firma, fa la copia di sicurezza, controlla dopo e torna indietro se qualcosa non va.
3. Deve comparire "Il sito ha ricevuto il comando". L'esito arriva con il prossimo rapporto, nel riquadro **Comandi**.
4. **Chiedi il rapporto adesso** fa mandare subito i numeri aggiornati: dopo pochi secondi ricarica la pagina.

Se compare "Il sito non ha risposto alla chiamata diretta", il comando non si perde: il sito lo riceve con il prossimo
rapporto, al più tardi il giorno dopo. Un sito con moduli suoi non si aggiorna da qui.

### Le email che ricevi

Le email arrivano solo a te (non ai clienti), una per ogni evento, non a ogni controllo:
- un aggiornamento non riuscito o tornato indietro;
- file del CMS cambiati (può essere un attacco);
- il sito nascosto ai motori di ricerca (noindex su tutto il sito);
- il sito giù da più di 10 minuti, e poi quando torna online;
- il certificato HTTPS che scade fra 30 giorni e fra 7;
- (2.60.0) il dominio che scade fra 30 giorni e fra 7, il sito lento, lo spazio raddoppiato, un accesso al pannello da un indirizzo nuovo.

### Far vedere il sito al cliente

1. Nel dettaglio del sito, riquadro **Il cliente vede il sito**, scrivi l'email del cliente e premi **Manda l'invito**.
2. Il cliente riceve l'email "Ti hanno invitato a vedere ...": apre il link, sceglie nome e password e crea il suo account
   (il link vale 7 giorni).
3. Al primo accesso anche il cliente attiva il secondo fattore.
4. Il cliente vede solo quel sito, con i semafori e il dettaglio, **senza pulsanti**.

Per togliere l'accesso premi **Togli l'accesso** accanto al nome del cliente.

### Scollegare un sito

1. Nel dettaglio del sito, in fondo, riquadro **Scollega il sito**: spunta "Sì, scollega questo sito dalla console".
2. Premi **Scollega il sito**. La console cancella i dati del sito; il sito se ne accorge alla prossima chiamata e cancella
   il collegamento anche dalla sua parte.

Si può scollegare anche dal pannello del sito, in **Impostazioni > Hubble**. Per ricollegarlo serve un codice nuovo.

### Il tuo marchio

Il rapporto del mese che mandi ai clienti porta in cima il nome del tuo studio e il tuo logo, e il cliente risponde alla tua
email.

1. Nella barra della console premi **Il tuo marchio**.
2. Scrivi il **Nome dello studio** (per esempio "Studio Rossi"). Se lo lasci vuoto va il tuo nome.
3. Scrivi l'**Email di risposta**: quando il cliente risponde al rapporto, scrive lì. Se la lasci vuota va l'email del tuo
   account.
4. Premi il pulsante del campo **Logo** e scegli il file: PNG, JPG o WebP, fino a 1 MB. Gli SVG non sono ammessi. Un logo
   più largo di 800 pixel si rimpicciolisce da solo.
5. Premi **Salva il marchio**. Deve comparire "Marchio salvato" e, sopra il modulo, il tuo logo.

Per togliere il logo premi **Togli il logo** accanto all'immagine. Il logo lo vedono solo tu e i clienti dei tuoi siti.

Se compare "Il file contiene del codice" oppure "deve essere un'immagine PNG, JPG o WebP", il file non è un'immagine pulita:
aprilo con un programma di grafica ed esportalo di nuovo come PNG o JPG.

### La licenza di Hubble: siti in più e marchio dell'agenzia

Il tuo account collega 3 siti gratis. Con la **licenza di Hubble** ne colleghi di più (**Siti in più**) e i tuoi clienti vedono la
console con il nome, il logo e il colore della tua agenzia (**Il marchio dell'agenzia**, qui sotto). La licenza si compra o si prova
sul sito ufficiale di plumeCMS: la console non chiede carte né importi.

1. Nella barra della console premi **Licenze**.
2. In cima, **La licenza del tuo account**: la parola dice com'è (Nessuna licenza, Attiva, Licenza di prova, Licenza omaggio, Scaduta
   da poco, Scaduta) e sotto ci sono i **siti che puoi collegare**.
3. Per ogni parte (Siti in più, Il marchio dell'agenzia) c'è scritto se è **Attivo**, **In prova**, **Omaggio** o **Non attivo**.
   Premi **Acquista** (o **Rinnova**) per comprarla, **Chiedi una prova** per provarla gratis qualche giorno. Si apre il sito
   ufficiale in una scheda nuova, con il tuo account e la console già scritti.
4. Quando hai pagato (o la prova è approvata) torna nella console e premi **Controlla adesso**. Deve comparire "Licenza aggiornata"
   con la scadenza. La console controlla anche da sola, una volta al giorno, per 30 giorni dopo che hai premuto Acquista o Chiedi
   una prova.
5. Se ti abbiamo mandato la licenza per email: apri **Incolla una licenza**, incolla il testo (comincia con PLUMELIC1.) e premi
   **Salva la licenza**. Deve comparire "Licenza salvata".

Sotto, **La licenza dei tuoi siti**: per ogni sito collegato lo stato della sua licenza (le funzioni in più del sito), presa dal suo
ultimo rapporto: **Omaggio**, **Di prova fino al**, **Attiva fino al**, **Scaduta**, **Gratis, senza licenza**, oppure **Non nota** se
il sito ha una versione prima della 2.71.0. **Acquista per questo sito** apre la pagina d'acquisto con l'indirizzo del sito.

Una licenza **di prova** finisce il giorno scritto, senza giorni in più. Una licenza **omaggio** non scade e non ha pulsanti per
acquistare. Quando una licenza finisce ti arriva un'email: da quel giorno il limite torna a 3 siti (gli altri restano collegati ma li
vedi solo con nome e indirizzo, come in "Quando il tuo ampliamento ha una scadenza") e i tuoi clienti vedono di nuovo Hubble. Quello che
hai scritto nel marchio resta salvato. Il cliente in sola lettura non vede la pagina Licenze.

Se compare "La licenza è per un altro account" o "per un'altra console", hai incollato la licenza sbagliata: controlla l'email.
"Questa è la licenza di un sito": va incollata nel pannello di quel sito (Impostazioni, Licenze), non qui.

### Il marchio dell'agenzia: la console con il tuo nome

Con il marchio dell'agenzia attivo, il tuo cliente vede la console con il nome e il logo della tua agenzia al posto di Hubble: nella
barra in alto, nel titolo della scheda, in fondo alle pagine (con la tua email e il tuo sito), nei colori, nell'email dell'invito,
nella pagina dell'invito e nel rapporto del mese ("Rapporto preparato da" la tua agenzia). L'indirizzo hubble.plumecms.it resta. Tu
vedi la console come sempre.

1. Nella barra premi **Il tuo marchio**.
2. Nel riquadro **Il marchio dell'agenzia** c'è scritto se è **Attivo** o **Non attivo**. Se non lo è: **Sblocca** apre l'acquisto sul
   sito ufficiale, **Chiedi una prova** la prova.
3. Nel modulo scrivi il **Nome dello studio**, l'**Email di risposta**, il **Colore dell'agenzia** (per esempio #1d4ed8) e il **Sito
   dell'assistenza** (per esempio www.tuaagenzia.it), e scegli il **Logo** (vedi "Il tuo marchio" qui sopra).
4. Premi **Salva il marchio**. Puoi farlo anche prima di sbloccarlo: i valori restano salvati e partono appena il blocco è attivo.
5. Sotto, la scheda d'anteprima mostra il nome, il logo e il colore come li vedrà il cliente, con il contrasto misurato. Se il tuo
   colore è troppo chiaro o troppo scuro per leggersi bene lo ritocchiamo un poco ("Il tuo colore lo abbiamo ritoccato").
6. Premi **Guarda l'anteprima della console**: vedi la console come la vede il tuo cliente, con una striscia "Anteprima" in cima.
   **Esci dall'anteprima** ti riporta alla tua console.

Con il marchio attivo, in cima alle tue pagine c'è la riga "Il tuo cliente vede: <nome della tua agenzia>" con **Guarda l'anteprima**.

### Il rapporto del mese

Ogni mese puoi dare al cliente un riassunto del suo sito, con il tuo marchio: quanto è stato online, gli aggiornamenti fatti,
la sicurezza, le visite e i motori di ricerca. Solo numeri, mai dati dei visitatori.

1. Apri il dettaglio del sito e premi **Rapporto del mese**.
2. Di partenza compare il **mese scorso**. Per un altro mese sceglilo nella tendina **Mese** e premi **Mostra il mese**. Si
   possono vedere il mese in corso e i tre prima: lo storico dei rapporti dura 90 giorni.
3. Leggi le cinque parti:
   - **Online e certificato**: la disponibilità del mese in percentuale (per esempio 99,87%), circa quanto tempo il sito è
     stato giù, e la scadenza del certificato;
   - **Aggiornamenti**: da quale versione a quale, e la data di ogni aggiornamento, anche quelli non riusciti;
   - **Sicurezza**: gli accessi sbagliati al pannello nel mese, gli indirizzi bloccati, gli amministratori senza secondo
     fattore, i file del CMS diversi da quelli ufficiali;
   - **Visite**: le visite del mese, circa, e le pagine più viste (se sul sito è acceso l'addon Statistiche);
   - **Motori di ricerca**: le pagine senza descrizione, se il sito è nascosto ai motori, la sitemap.
4. Per un PDF premi **Stampa o salva in PDF** e nella finestra di stampa del browser scegli **Salva come PDF**. In stampa
   escono solo il rapporto e i suoi numeri, su fondo bianco.

La disponibilità si conta dai controlli online di ogni 5 minuti: per i mesi prima di questa versione dice "non misurata".

### Mandare il rapporto al cliente

1. Nella pagina del rapporto, riquadro **Manda al cliente**: il riquadro dice a chi va (i clienti invitati a vedere il sito,
   capitolo "Far vedere il sito al cliente" qui sopra).
2. Per mandarlo a un altro indirizzo scrivilo nel campo (per esempio l'email del titolare). Se il sito non ha ancora clienti
   invitati, l'indirizzo è obbligatorio.
3. Premi **Manda al cliente**. Deve comparire "Rapporto di ... mandato a ...".

Il cliente riceve un'email con il tuo logo e i numeri del mese; se risponde, la risposta arriva alla tua email di risposta.
Il cliente invitato vede lo stesso rapporto anche nella console, in sola lettura.

### L'invio automatico, ogni giorno 1

1. Nella pagina del rapporto, riquadro **Invio automatico**, spunta **Manda il rapporto del mese ogni giorno 1**.
2. Se vuoi, scrivi un indirizzo in più (per esempio l'amministrazione del cliente): il rapporto va ai clienti invitati e
   anche lì.
3. Premi **Salva l'invio automatico**. Deve comparire "Invio automatico acceso".

Ogni giorno 1 la console manda da sola il rapporto del mese prima, una volta sola. Serve il cron (capitolo 26): se quel
giorno il giro non passa, parte nei giorni dopo, fino al 5. Nel riquadro compare "Ultimo invio automatico: il rapporto di
...". È spento di partenza, sito per sito; senza clienti invitati e senza indirizzo in più non parte niente.

### La home del sito apre la console (chi gestisce il sito della console)

Con l'addon acceso, chi apre l'indirizzo del sito (per esempio https://hubble.plumecms.it/) arriva subito alla console.

1. Nel pannello apri **Hubble**, riquadro **La home del sito**.
2. La casella **La home del sito apre la console** è spuntata di partenza. Per far tornare la home normale toglila e premi
   **Salva**: deve comparire "la home del sito resta la home del sito".

Il pannello e l'anteprima delle pagine non cambiano. La console resta sempre all'indirizzo con **/hubble/** in fondo.

### Azzerare il secondo fattore di chi ha perso il telefono (chi gestisce il sito della console)

Un tecnico o un cliente che ha perso il telefono e anche i codici di recupero non riesce più a entrare. Lo aiuti così:

1. Nel pannello apri **Hubble**, elenco **Account della console**, e trova la riga della persona (c'è la ricerca).
2. Premi **Azzera il secondo fattore** e conferma con **Manda il link**. Deve comparire "Link mandato": **per ora non cambia
   niente**.
3. La persona riceve l'email "Azzerare il secondo fattore del tuo account Hubble" e preme **Confermo: azzera il mio secondo
   fattore**, poi di nuovo il pulsante nella pagina che si apre. Il link vale 24 ore e si usa una volta sola.
4. Da quel momento il secondo fattore e i codici di recupero sono cancellati e la persona è uscita da tutti i dispositivi.
   Riceve un'email di conferma.
5. Al primo accesso con email e password la console le chiede di attivare di nuovo il secondo fattore, come la prima volta
   (codice QR e otto codici di recupero nuovi).

Il link arriva solo all'email dell'account: chi non ha accesso a quella casella non può usarlo. Se il link è scaduto o già
usato, la pagina dice "Questo link non vale più": premi di nuovo **Azzera il secondo fattore**. Ogni richiesta e ogni
azzeramento restano nel registro di Sicurezza.

### Le richieste di più siti e i siti consentiti (chi gestisce il sito della console)

Quando un tecnico chiede più siti ti arriva un'email "Hubble: Marco Rossi chiede 10 siti" (con il nome del tecnico e il numero che chiede) all'indirizzo per gli avvisi del sito
(**Impostazioni > Configurazione email**). Rispondendo all'email scrivi direttamente al tecnico.

1. Nel pannello apri **Hubble**: nel riquadro **Richieste di più siti** trovi data, tecnico (con email, telefono e quanti siti ha
   collegati su quanti consentiti), quanti siti chiede, il tipo di lavoro, il messaggio e lo stato.
2. Per accoglierla, scendi in **Account della console**, sulla riga del tecnico scrivi il nuovo numero nella colonna **Siti
   consentiti** (da 1 a 500; di partenza 3) e premi **Salva**.
3. Deve comparire "ora può collegare fino a N siti: la sua richiesta è accolta e gli abbiamo scritto". Nel riquadro delle
   richieste lo stato diventa **Accolta (N siti)** e al tecnico arriva l'email "Ora puoi collegare fino a N siti".
4. Se non vuoi alzare il limite, premi **Chiudi senza alzare** sulla riga della richiesta e conferma: la richiesta si chiude e il
   limite resta com'è. Al tecnico non arriva nessuna email: se vuoi spiegargli perché, scrivigli tu. Potrà mandarne una nuova.

Abbassare i siti consentiti non scollega i siti che il tecnico ha già: semplicemente non ne aggiunge altri finché non scende sotto
il limite.

### La scadenza di un ampliamento (chi gestisce il sito della console)

Puoi dare più siti a un tecnico per un periodo, per esempio un anno.

1. Nel pannello apri **Hubble** e scendi in **Account della console**.
2. Sulla riga del tecnico scrivi il numero nella colonna **Siti consentiti** (sopra 3) e, accanto, scegli la data in **Scade il**:
   è l'ultimo giorno in cui il tecnico può collegare quei siti. Lascia la data vuota per un ampliamento senza scadenza.
3. Premi **Salva** (un solo pulsante salva numero e data). Deve comparire, per esempio, "ora può collegare fino a 10 siti, fino al
   14/01/2027 compreso". Sotto la data c'è scritto "Scade il 14/01/2027, mancano 45 giorni".
4. Se nello stesso momento accogli una richiesta, nel riquadro delle richieste lo stato diventa **Accolta (10 siti fino al
   14/01/2027)** e al tecnico arriva l'email "Ora puoi collegare fino a 10 siti a Hubble, fino al 14/01/2027".

Una data già passata viene rifiutata ("La data di scadenza ... è già passata: scegli oggi o un giorno dopo"); con 3 siti consentiti
la data non si salva ("vale solo per un ampliamento, cioè sopra i 3 siti gratuiti"). Per togliere la scadenza svuota il campo e
premi **Salva**.

**Le email che ricevi** all'indirizzo per gli avvisi del sito: 7 giorni prima della scadenza ("Hubble: fra 7 giorni scade
l'ampliamento di Marco Rossi") e quando l'ampliamento è scaduto ("Hubble: è scaduto l'ampliamento di Marco Rossi"). Rispondendo
scrivi al tecnico. Ogni email parte una volta sola, anche se il controllo della notte gira più volte; se un giorno salta, parte il
giorno dopo.

**Il rinnovo**: nei 30 giorni prima della scadenza il tecnico può chiedere il rinnovo, anche con lo stesso numero di siti. Nel riquadro
delle richieste la riga ha la parola **Rinnovo**. Per accoglierlo scrivi la **nuova data** in **Scade il** (e, se vuoi, più siti) e
premi **Salva**: la richiesta passa ad Accolta e al tecnico scriviamo noi. Per non rinnovare, **Chiudi senza alzare**.

**Alla scadenza**: dal giorno dopo l'ultimo giorno il tecnico torna a 3 siti e la data si svuota da sola (anche se nessuno apre il
pannello). I suoi siti non si scollegano, ma restano completi solo i 3 collegati per primi: degli altri, nella console, il tecnico e
i suoi clienti vedono solo nome e indirizzo (niente controlli, email, comandi né rapporto del mese) e non ne aggiunge altri finché
non torna sotto i 3. Lo stesso succede se abbassi a mano i siti consentiti. Quando rialzi il limite o rinnovi, tutto torna come prima
da solo.

### Il pannello della console (chi gestisce il sito della console)

Nel pannello, voce **Hubble**: quanti tecnici, clienti e siti collegati, quanti siti sono giù, le richieste di più siti, le
versioni dei siti e l'elenco degli account, con i siti consentiti di ogni tecnico e (dalla 2.71.0) la colonna **Licenza**: Attiva
fino al, Licenza di prova, Licenza omaggio (senza data), Scaduta, i blocchi ("+5 siti", "marchio") e, se la licenza consente più siti di
quelli scritti a mano, "La licenza consente N siti: vale questo numero". **Sospendi** un account che usa male la console: non entra più, e se era dentro esce; i suoi siti
restano collegati. **Riattiva** lo riporta come prima. Nello stesso elenco c'è **Azzera il secondo fattore** (qui sopra), e
in cima l'interruttore della home.

**Cosa non c'è ancora.** Le licenze di Hubble si comprano sul sito ufficiale (dalla 2.71.0); oltre i 3 siti il limite si alza anche a mano dalla richiesta. La console è provata con siti finti che parlano lo
stesso protocollo; con i siti veri va provata la prima volta con un sito di prova.

**Checklist**

- [ ] (Chi gestisce la console) L'addon è acceso su hubble.plumecms.it, con le email e il cron funzionanti.
- [ ] Informativa e condizioni riviste da un legale prima di aprire la console al pubblico.
- [ ] Ho creato il mio account, attivato il secondo fattore e salvato i codici di recupero.
- [ ] Ho collegato un sito di prova e vedo il primo rapporto nei quattro fronti.
- [ ] **Chiedi il rapporto adesso** dice "Il sito ha ricevuto la richiesta".
- [ ] In **Il tuo marchio** ci sono il nome dello studio, l'email di risposta e il logo.
- [ ] Ho aperto il **Rapporto del mese** di un sito, l'ho salvato in PDF e me lo sono mandato con **Manda al cliente** (al mio
  indirizzo) per vedere com'è.
- [ ] Per i clienti che lo vogliono ho acceso l'**invio automatico** del giorno 1.
- [ ] Vedo la versione "Hubble su plumeCMS ..." nella barra della console.
- [ ] Entrando arrivo al **Riepilogo** e i numeri tornano con quello che vedo in **Siti** (per esempio **Da sistemare** apre lo
  stesso numero di siti).
- [ ] In **Siti** il filtro **Con un aggiornamento** mostra i siti da aggiornare; li ho aggiornati con **Aggiorna i selezionati** e
  ho visto "Fatto" con la versione nuova (o il motivo, per quelli che non si sono aggiornati).
- [ ] Per ogni sito con il bordo rosso ho letto **Cosa fare** nel dettaglio e, dopo averlo fatto, ho chiesto il rapporto.
- [ ] (Chi gestisce la console) L'email delle richieste di più siti arriva, e alzando i **Siti consentiti** il tecnico riceve la
  sua email.
- [ ] In **Licenze** vedo lo stato della licenza del mio account e dei miei siti; dopo un acquisto, **Controlla adesso** dice
  "Licenza aggiornata".
- [ ] Con il marchio dell'agenzia attivo, **Guarda l'anteprima** mostra il nome e il logo della mia agenzia, e un cliente di prova li
  vede entrando e nell'email dell'invito.

---

## 44. CRM: contatti, trattative e attività

**A cosa serve.** Seguire le persone che possono diventare clienti: chi sono, a che punto è la trattativa, chi deve
richiamarle e quando. Il CRM lavora con quello che c'è già nel sito, senza doppioni: **le persone sono le stesse** della
newsletter e dei form (un contatto del CRM è un contatto della newsletter, con gli stessi dati, tag e cronologia), si importano
ed esportano dalla newsletter, le campagne fanno nascere attività e trattative, le trattative fanno partire le automazioni e le
automazioni possono mandare email personali del commerciale. Dalla 2.50.0 scrivi ai contatti dalla loro scheda e leggi lì le
risposte, e segui gli appuntamenti in un calendario (con l'addon Prenotazioni acceso, è la sua Agenda). Dalla 2.52.0 vedi chi dei
tuoi contatti è sul sito adesso e mandi preventivi che il cliente accetta online.

**La regola del consenso.** Una persona che crei nel CRM **non riceve nessuna newsletter** finché non dà il consenso: lo
dà iscrivendosi da un form del sito (con la conferma dall'email, se il form la chiede), oppure lo registri tu, a mano, se
te l'ha dato a voce o per iscritto, scrivendo **come** l'ha dato. Nella scheda c'è sempre scritto in chiaro se riceve le
newsletter o no. Chi si è disiscritto non si riscrive dal CRM: può farlo solo lui, dal modulo del sito.

Accendi l'addon in **Impostazioni > Addon** (capitolo 31): nel menu compare **CRM**, con Oggi, Contatti, Aziende,
Trattative, Preventivi, Attività, Calendario e Impostazioni del CRM. Fino alla 2.50.0 le attività si chiamavano "compiti": è la stessa
cosa, con lo stesso indirizzo di prima che porta alla pagina nuova.

**Il commerciale.** In **Utenti** puoi creare un accesso con il ruolo **Commerciale**: entra direttamente nel CRM e vede
solo i suoi contatti, le sue aziende, le sue trattative e le sue attività. Non vede la newsletter, le pagine, gli utenti e le
impostazioni. Se l'amministratore lo permette (Impostazioni del CRM, **Chi vede cosa**), vede anche quello che non è di
nessuno e può prenderlo in carico.

**Dalla 2.54.0 il commerciale lavora fuori dal pannello**, nell'area dei commerciali all'indirizzo **/crm/** del sito (per esempio
https://www.studiorossi.it/crm/): la spiega la sezione **Per i commerciali: il CRM sul telefono**, più avanti in questo capitolo. Se apre
il pannello viene portato lì. Gli esempi qui sotto mostrano le pagine del CRM nel pannello, che l'amministratore usa sempre (e il
commerciale solo se l'area è spenta): nell'area le stesse cose si fanno con gli stessi nomi.

### Il CRM gratis e i blocchi da sbloccare

Dalla 2.69.0 il CRM ha un piano gratuito:
- tutto quello che serve per seguire contatti, aziende, trattative e attività;
- **un utente Commerciale** (tu, amministratore, non conti).

In **Impostazioni > Licenze** si sbloccano:
- **Squadra commerciale**: fino a 5 commerciali (più quelli in più che aggiungi) e l'area dei commerciali **/crm/** fuori dal
  pannello. Senza il blocco, chi apre /crm/ trova una pagina gentile: "Il CRM si usa dal pannello", con il pulsante per entrare. I
  commerciali lavorano dal pannello, come prima, con lo stesso nome utente e la stessa password;
- **Vendite**: i preventivi che il cliente accetta online, "Sul sito adesso" e la casella di posta collegata per leggere le
  risposte. Senza il blocco queste parti si vedono spente, con il riquadro **Sblocca** (lo stesso della newsletter, capitolo 20).
  I preventivi già mandati restano accettabili dal cliente, e i dati restano tutti.

**Esempio: un secondo commerciale.** In **Utenti** leggi "Commerciali: 1 di 1 nel piano gratuito". Se dai il ruolo Commerciale a
una seconda persona, l'utente non si salva e si apre la finestra **Sblocca**. Con **Squadra commerciale** la riga diventa
"Commerciali: 1 di 5".

**Se la licenza scade**:
- i commerciali che ci sono restano commerciali, ma l'area /crm/ torna la pagina gentile;
- i preventivi già mandati si accettano ancora, ma non se ne mandano di nuovi.

### Esempio: Marco, commerciale, inizia la giornata

Marco lavora per uno studio grafico. Alle 8 gli arriva l'email **Le tue attività di oggi: 4 (1 scadute)**.

1. Apre il link dell'email ed entra con nome e password: arriva su **CRM > Oggi**. In cima **Le mie attività di oggi**, con
   la scaduta bordata di rosso.
2. La prima attività è "Chiamare Anna Verdi per il preventivo". Tocca il nome di Anna: si apre la sua scheda. Tocca il
   numero di telefono: dal telefono parte la chiamata.
3. Finita la telefonata, in **Cronologia** scrive in **Chiamata: com'è andata** "Vuole la proposta entro venerdì", i
   minuti e l'esito **Interessato**, e preme **Registra la chiamata**.
4. Torna su **Oggi**: accanto all'attività sceglie l'esito **Interessato**, scrive una nota se serve e preme **Fatto**.
5. Nella scheda di Anna, in **Trattative**, la trattativa "Sito nuovo" è in **Contattato**: in **Trattative** la sposta in
   **Proposta inviata** (trascinandola, oppure con **Sposta in** e **Sposta**).
6. Crea l'attività per venerdì: nella scheda, **Attività aperte > Nuova attività**, tipo **Chiamata**, "Sentire Anna per la
   proposta", il giorno e l'ora, **Crea l'attività**.

![CRM > Oggi: le attività di oggi, la scaduta bordata di rosso, le risposte da leggere](immagini/manuale-uso/44-oggi.jpg)

1. **Le mie attività di oggi** con i numeri: di oggi, scadute, trattative aperte, euro in trattativa.
2. Ogni attività con l'esito e **Fatto**.
3. **Risposte da leggere**: le email arrivate dai tuoi contatti (dalla 2.50.0).

L'attività di venerdì comparirà nell'email di venerdì mattina. Marco usa il CRM anche dal telefono: scheda, attività e
pulsante **Fatto** sono pensati per il dito.

### Contatti e scheda

**CRM > Contatti** mostra tutte le persone (anche quelle arrivate dalla newsletter e dai form), con la ricerca (nome, email,
telefono, azienda) e i filtri: fase della trattativa, commerciale, tag, punteggio minimo, azienda, iscritti o no alla newsletter.

**+ Nuovo contatto**:
1. Scrivi l'email (obbligatoria), nome, cognome, telefono, ruolo; scegli l'azienda (una nuova la crei in **Aziende**).
2. Se la persona ti ha dato il consenso alla newsletter, spunta **Ha dato il consenso** e scrivi **Come l'ha dato** (per
   esempio "al telefono il 30 novembre"). Senza la spunta resta solo nel CRM.
3. Premi **Crea il contatto**. Se l'email c'è già, si apre la scheda che c'è.

La **scheda** ha: i dati (con **Modifica i dati**), il **punteggio di interesse**, il commerciale, i tag; **Newsletter e
consenso** (lo stato in chiaro, **Registra il consenso**, **Aggiungi a una lista**, **Fai entrare in un'automazione**);
**Trattative**; **Attività aperte**; **Cronologia**: tutto quello che è successo, in ordine di tempo, con i filtri. Nella
cronologia ci sono le email ricevute, le aperture e i clic, i form compilati, iscrizioni e uscite, i tag, le note, le
chiamate, le attività, i passaggi delle trattative e, se gli addon sono accesi, prenotazioni, iscrizioni agli eventi e ordini.

**Il punteggio di interesse** dice quanto la persona si sta interessando: si sommano i punti di aperture, clic, form, test
e attività sul sito degli ultimi mesi; le cose più recenti valgono di più. Le regole si cambiano in **Impostazioni del CRM >
Il punteggio di interesse** (solo l'amministratore). Le visite anonime delle Statistiche non entrano; dalla 2.52.0 entrano le
visite alle pagine importanti dei contatti riconosciuti (vedi **Chi è sul sito adesso**).

**Un form del sito** compilato con la privacy spuntata fa entrare la persona nel CRM da sola (se non c'era), con telefono e
azienda se il form li chiede. Compilare un form non vuol dire iscriversi alla newsletter: la persona resta senza consenso,
salvo che il form sia proprio quello della newsletter.

### Trattative a colonne

**CRM > Trattative** ha una colonna per ogni fase: di partenza **Nuovo contatto, Contattato, Proposta inviata,
Trattativa, Vinta, Persa**. Ogni scheda dice titolo, persona, azienda, valore e data prevista di chiusura.
- Per spostarla: trascinala in un'altra colonna, oppure scegli la fase in **Sposta in** e premi **Sposta** (va anche da
  tastiera).
- Quando la porti in **Persa** il CRM chiede **perché**: senza il motivo non si sposta. Il motivo resta nella cronologia.
- Vinte e perse restano nelle colonne per 90 giorni.

![Le trattative a colonne](immagini/manuale-uso/44-trattative.jpg)

1. Una colonna per fase, con quante trattative e il loro valore.
2. Una trattativa: trascinala, oppure usa **Sposta in** e **Sposta**.
- Le fasi si cambiano in **Impostazioni del CRM > Le fasi delle trattative**: nome, ordine (Su, Giù), tipo (In corso, Vinta,
  Persa). Una fase con delle trattative non si toglie.

### Attività e promemoria del mattino

Un'attività è una cosa da fare: **Chiamata**, **Scrivere**, **Appuntamento** o **Altro**, con il giorno, l'ora e il
commerciale. Si chiude con **Fatto** e un esito: Fatto, Interessato, Non risponde, Da richiamare, Non interessato.
**CRM > Attività** ha le viste Oggi e scadute, Tutte le aperte, Fatte. La dashboard ha il riquadro **Le mie attività di
oggi**. Ogni mattina, con il cron del sito, chi ha attività di oggi o scadute riceve un'email, una sola volta al giorno
(si spegne in **Impostazioni del CRM > Chi vede cosa**).

### Esempio: una campagna che fa nascere le attività

Lo studio manda la campagna "Offerta di dicembre". Il giorno dopo vuole richiamare chi ha cliccato.

1. **Newsletter e form > Campagne email**, apri il **report** della campagna.
2. Premi **Crea attività nel CRM per chi ha cliccato**.
3. Scegli **Chi ha cliccato** (o chi ha aperto), il tipo **Chiamata**, "Chiamare per l'offerta di dicembre", la scadenza
   fra 1 giorno e **A chi**: **Il commerciale di ogni persona**.
4. Premi **Crea le attività**. Ogni commerciale le trova in **Oggi** e nell'email del mattino. Chi non ha un commerciale
   finisce in **Oggi > Attività senza commerciale** dell'amministratore. Se ripeti, chi ha già l'attività aperta non ne
   riceve un'altra.

Lo stesso, da solo e per sempre, con un'automazione: innesco **Fa clic in una campagna**, poi l'azione **CRM: crea
un'attività**. Nelle automazioni trovi anche l'azione **CRM: crea o sposta una trattativa** e l'innesco **CRM: supera un
punteggio di interesse** (per esempio "quando arriva a 30 punti, sposta la trattativa in Contattato").

### Esempio: una trattativa vinta che fa partire il benvenuto clienti

1. **Newsletter e form > Automazioni > Crea un'automazione**, da zero. Nome "Benvenuto clienti".
2. Nella scheda **Inneschi** scegli **CRM: la trattativa entra in una fase** e, in **Quale**, **Vinta**.
3. Aggiungi un'**Email** "Benvenuto fra i nostri clienti" (anche da un modello) e collegala all'innesco. Metti lo stato
   **Attiva** e salva.
4. Quando un commerciale sposta una trattativa in **Vinta**, la persona riceve il benvenuto, al primo giro del cron.

Attenzione: le automazioni mandano email di marketing, quindi partono **solo per chi è iscritto** alla newsletter. Se la
persona della trattativa non ha dato il consenso, l'automazione non parte. Lo stesso per l'innesco **CRM: un'attività si
chiude con un esito**.

**Nei segmenti** c'è il gruppo **CRM**: fase di una trattativa aperta, commerciale, azienda, punteggio di interesse, ha una
trattativa aperta, valore delle trattative aperte. Per esempio "iscritti con una trattativa in Proposta inviata", per
mandare solo a loro una campagna.

### Sequenze: email personali del commerciale e "Esce se risponde"

Dalla 2.51.0 una sequenza di email "da commerciale" si fa con le automazioni che ci sono già, senza un motore nuovo. Nel passo
**Email** di un'automazione c'è la spunta **Manda come email personale del commerciale assegnato**: l'email parte in **testo
semplice**, con il nome del commerciale della persona come mittente (e l'indirizzo del sito, o il suo se è un mittente
confermato in Consegna delle email), le risposte vanno alla casella collegata al CRM, e finisce nella scheda del contatto fra
le email 1:1. Non ha grafica né link che contano i clic: sembra scritta a mano. Chi non ha un commerciale la riceve con il nome
del sito. Valgono le regole delle automazioni: parte **solo per chi è iscritto** alla newsletter, mai a chi è in lista nera o
ha chiesto di non essere contattato.

Nelle **Impostazioni** dell'automazione, fra **Esce prima della fine quando**, c'è **risponde a un'email**: quando la casella
collegata al CRM (vedi sotto) riceve una sua risposta, la persona esce dall'automazione e nasce un'attività **Ha risposto: ...**
per il suo commerciale, da fare oggi.

**Esempio: due email dopo la fiera, finché non risponde.**

1. **Newsletter e form > Automazioni > Crea un'automazione**, da zero. Nome "Seguito dopo la fiera". Innesco **Riceve un tag**,
   il tag «Fiera 2026».
2. Aggiungi un'**Email**: oggetto "Il preventivo di cui parlavamo, {nome}", contenuto **Testo semplice**, il testo come lo
   scriverebbe Marco. Spunta **Manda come email personale del commerciale assegnato**: mittente e pulsante spariscono, perché li
   decide il CRM.
3. Aggiungi **Attendi** 3 giorni e una seconda **Email**, anche lei personale: "Ci sentiamo, {nome}?".
4. A sinistra, **Impostazioni**, spunta **risponde a un'email** e salva con lo stato **Attiva**.
5. Chi risponde alla prima email esce subito: la seconda non gli arriva, e Marco trova in **Oggi** l'attività "Ha risposto:
   Re: Il preventivo di cui parlavamo".

![Il passo Email "personale" nella tela delle automazioni](immagini/manuale-uso/44-personale.jpg)

1. **Manda come email personale del commerciale assegnato**: testo semplice, mittente il commerciale.
2. Il blocco sulla tela dice "email personale del commerciale".

### Scrivere un'email a un contatto e leggere la risposta

Dalla 2.50.0 scrivi a una persona direttamente dalla sua scheda, e la sua risposta torna nella scheda. È un'email solo per
lei, con il tuo nome: **non è una newsletter**, quindi parte anche a chi non è iscritto (è corrispondenza di lavoro). Non parte
mai a chi è in lista nera (si è disiscritto, il suo indirizzo rimbalza, ha segnalato spam) né a chi ha chiesto di non essere
contattato: in quel caso la scheda lo dice e il modulo non c'è. L'email parte in testo semplice, senza immagini e senza link
che contano i clic.

**Esempio: Marco manda la proposta ad Anna e legge la sua risposta.**

1. Apre la scheda di Anna e, nella sezione **Email**, tocca **Scrivi un'email**.
2. In **Da** c'è il suo nome con l'indirizzo del sito (o un altro indirizzo confermato in Consegna delle email). Scrive
   l'**Oggetto** "La proposta per il sito nuovo" e il **Testo**: il saluto e la firma ci sono già.
3. Preme **Manda l'email**. L'email compare sotto, con la scritta "Mandata dal CRM", e nella cronologia.
4. Anna risponde dal suo programma di posta. Al giro dopo (pochi minuti, se la casella è collegata: vedi sotto) a Marco
   compare in **CRM > Oggi** il riquadro **Risposte da leggere**; nella scheda la risposta ha la scritta **da leggere**.
5. Marco tocca la risposta: legge il testo nuovo; il messaggio citato sotto si apre con **Mostra il messaggio citato**.
6. Tocca **Rispondi**: il modulo si apre con "Re:" nell'oggetto. Scrive e preme **Manda l'email**: la risposta parte collegata
   alla sua (il programma di posta di Anna la mette nella stessa conversazione) e la sua email diventa letta.

![La sezione Email della scheda: la risposta da leggere, Rispondi e Segna come letta](immagini/manuale-uso/44-email.jpg)

1. **Scrivi un'email** e **Registra un'email a mano**.
2. Una risposta **da leggere**, con il bordo colorato.
3. **Rispondi** e **Segna come letta**.

**Registra un'email a mano.** Se la casella non è collegata, o hai scritto da un altro programma, apri **Registra un'email a
mano**, scegli se è **Ricevuta** o **Mandata**, il giorno, l'ora, l'oggetto, incolla il testo e premi **Registra l'email**.

**Non vuole essere contattato.** In **Modifica i dati** spunta **Ha chiesto di non essere contattato**: dal CRM non partono più
email verso quella persona (nemmeno quelle personali delle automazioni), e la cronologia lo ricorda.

### Collegare la casella di posta (solo l'amministratore)

*Dalla 2.69.0 si sblocca con **Vendite** (Impostazioni > Licenze); senza, la scelta si vede chiusa, con il pulsante Sblocca.*

Perché le risposte arrivino da sole nel CRM, collega la casella dove arrivano (di solito quella dell'indirizzo del sito).

1. **CRM > Impostazioni del CRM**, riquadro **La casella di posta per le risposte**.
2. Scrivi **Server della posta in arrivo** (per esempio mail.tuosito.it), **Porta** 993, **Sicurezza** SSL/TLS, **Utente**
   (di solito l'indirizzo intero) e **Password**. Su cPanel li trovi in Account email, Connetti dispositivi.
3. Se le risposte arrivano a un indirizzo diverso dal mittente, scrivilo in **Indirizzo per le risposte**: finisce nel "Rispondi
   a" delle email del CRM.
4. Spunta **Leggi le risposte da questa casella** e premi **Salva e prova la casella**. In alto deve comparire **Collegata: la
   cartella «INBOX» ha ... messaggi**. Se c'è un errore, il messaggio dice cosa controllare.
5. Da qui il CRM legge la casella da solo a ogni giro del cron (ogni pochi minuti); **Leggi adesso** la legge subito.

![La casella di posta collegata nelle impostazioni del CRM](immagini/manuale-uso/44-casella.jpg)

1. I dati della casella (la password si salva cifrata e non si rilegge).
2. **Leggi le risposte da questa casella** e **Salva e prova la casella**.
3. **Prova la connessione**, **Leggi adesso**, **Scollega la casella**.

Da sapere:
- Il CRM legge la casella **in sola lettura**: non cancella, non sposta e non segna come letto niente. Le email restano dove sono.
- Al primo collegamento legge i messaggi degli ultimi 7 giorni, poi solo quelli nuovi.
- Entrano nel CRM solo le risposte alle sue email e le email che arrivano da un contatto del CRM ("trovata dal mittente"). Le
  risposte automatiche ("fuori sede") e le email non consegnate si saltano; gli allegati restano nella casella.

### Il calendario degli appuntamenti

Il calendario mostra i tuoi appuntamenti e le attività con l'ora. Il commerciale vede solo le sue. Dove sta dipende dall'addon
Prenotazioni:
- **Prenotazioni spento**: **CRM > Calendario**, in un mese o in una settimana; l'amministratore sceglie **Di chi**. Al telefono
  il calendario diventa una lista giorno per giorno.
- **Prenotazioni acceso** (dalla 2.51.0): un calendario solo, l'**Agenda** delle Prenotazioni (capitolo 32). La voce
  **Calendario** del CRM porta lì: le attività del CRM stanno accanto alle prenotazioni, con il loro colore e la scritta **CRM**;
  un clic su un'attività apre la scheda del contatto nel CRM. Il commerciale apre l'Agenda e ci vede **solo le sue attività**:
  le prenotazioni dei clienti restano dell'amministratore.

**Esempio: un sopralluogo giovedì alle 10:30.**

1. **CRM > Calendario**: tocca **+** sul giorno giovedì (o **+ Nuovo appuntamento**). Con l'Agenda: **+ Nuova attività del CRM**.
2. Si apre **Nuovo appuntamento** con il giorno già scelto. Scrivi **Che cosa** "Sopralluogo in negozio", scegli la **Persona**,
   l'**Ora** 10:30, la **Durata** (per esempio Un'ora e mezza), **Dove** "Via Roma 12, Bologna" e il **Promemoria per email**
   (per esempio 15 minuti prima).
3. Premi **Crea l'appuntamento**. Nella sua scheda c'è **Scarica per il calendario (.ics)**: aprendo il file, il telefono o il
   computer lo mette nel suo calendario.
4. Nel calendario l'appuntamento sta nel suo giorno con l'ora; toccandolo si apre la sua scheda. 15 minuti prima arriva
   l'email di promemoria.

![Il calendario del CRM, vista settimana](immagini/manuale-uso/44-calendario.jpg)

1. **Mese** e **Settimana**; **Settimana prima**, **Oggi**, **Settimana dopo**.
2. **+** su un giorno: un appuntamento nuovo quel giorno.
3. L'appuntamento, con l'ora, la persona e il luogo.

![L'Agenda delle Prenotazioni con le attività del CRM](immagini/manuale-uso/44-agenda.jpg)

1. Un'attività del CRM, con la scritta **CRM**, accanto alle prenotazioni: un clic apre la scheda del contatto.
2. **+ Nuova attività del CRM** e **Il mio link del calendario**.

**Il tuo calendario su Google, Apple o Outlook.** In fondo alla pagina del calendario del CRM (con l'Agenda: in fondo a **CRM >
Attività**), **Crea il mio link del calendario**, poi **Copia il link** e aggiungilo nel programma del calendario (i passi per
Google Calendar, iPhone e Outlook sono in **Come lo aggiungo al mio calendario**). Il programma rilegge il link da solo, di solito
ogni qualche ora, e mostra solo i tuoi appuntamenti. Il link è segreto: se pensi che l'abbia qualcun altro, **Fai un link nuovo**
(quello vecchio smette di valere) o **Togli il link**.

### Importare ed esportare i contatti (solo l'amministratore)

Dalla 2.51.0 i contatti si importano in un posto solo: **Newsletter e form > Contatti > Importa contatti** (capitolo 20), lo
stesso della newsletter, con la stessa anteprima, lo stesso resoconto e lo stesso "Lascia perdere". Con il CRM acceso ci sono
in più le colonne del CRM e la domanda sul consenso. In **CRM > Contatti**, **Importa da un file** porta lì.

**Esempio: i contatti raccolti alla fiera, senza consenso alla newsletter.**

1. **Newsletter e form > Contatti > Importa contatti**, **Carica un file**, scegli il file e premi **Avanti: abbina i dati**.
2. Al passo 2, per ogni colonna del file c'è l'attributo; nel gruppo **CRM** trovi **Azienda**, **Ruolo**, **Telefono**,
   **Commerciale** (la sua email, il nome utente o il nome), **Fase della trattativa**, **Titolo della trattativa** e **Note
   (nella scheda del CRM)**. I nomi più comuni (Società, Cellulare, Commerciale...) sono già abbinati.
3. Al passo 3, **Questi contatti hanno dato il consenso a ricevere la newsletter?** Qui scegli **No: entrano solo nel CRM, senza
   newsletter**: le liste non servono. (Con **Sì** scegli le liste come sempre, e al passo dopo puoi scrivere da dove viene il consenso.)
4. Al passo 4, in **CRM**, scegli il **Commerciale per chi non ce l'ha** e premi **Conferma l'importazione**.
5. Il resoconto dice nuovi, aggiornati, invariati ed errori, e gli avvisi del CRM (per esempio "il commerciale scritto nel file
   non c'è", "la fase scritta nel file non c'è fra quelle del CRM").

![Il passo 3 dell'importazione con la domanda sul consenso](immagini/manuale-uso/44-importa.jpg)

1. **Questi contatti hanno dato il consenso a ricevere la newsletter?**
2. **No: entrano solo nel CRM, senza newsletter**.

La regola del consenso vale anche qui: con **No** i contatti nuovi entrano **solo nel CRM** (non ricevono niente finché non si
iscrivono o non registri il loro consenso nella scheda); con **Sì** confermi il consenso con la casella di sempre e, se scrivi la
fonte, resta nel registro di ogni contatto nuovo. Chi era già fra i contatti **non cambia mai** il suo stato: chi si è disiscritto resta disiscritto e i suoi
dati, anche quelli del CRM, non si toccano. I dati del CRM di chi c'era già (azienda, ruolo, telefono, commerciale): con
**Aggiorna gli attributi dei contatti che ci sono già** spenta si scrivono solo dove sono vuoti; accesa si sostituiscono. Una
fase o un titolo della trattativa fanno nascere una trattativa se la persona non ne ha già una aperta.

**Esportare.** Anche l'esportazione è quella della newsletter: **Newsletter e form > Contatti > Esporta i contatti** ha fra le
colonne quelle del CRM (telefono, azienda, ruolo, commerciale, fase della trattativa aperta, punteggio). Per esportare solo una
parte, crea un segmento con i campi del CRM (per esempio "commerciale è Marco") ed esporta il segmento. In **CRM > Contatti**,
**Esporta in CSV** porta lì.

### Chi è sul sito adesso

*Dalla 2.69.0 si sblocca con **Vendite** (Impostazioni > Licenze); senza, la scelta si vede chiusa, con il pulsante Sblocca.*

Dalla 2.52.0, quando un contatto clicca un link di una **campagna** o di un'**automazione** della newsletter, il sito può
riconoscerlo sulle pagine che legge dopo. In **CRM > Oggi** il riquadro **Sul sito adesso** mostra chi dei tuoi contatti è sul
sito negli ultimi 5 minuti, con la pagina che sta guardando e da quanto: si aggiorna da solo, senza ricaricare la pagina. Nella
scheda del contatto la sezione **Pagine visitate** mostra le sue visite giorno per giorno, e la **Cronologia** ha una riga per ogni
visita ("Visita al sito: 3 pagine in 6 minuti...").

**La privacy.** La funzione è **spenta** finché l'amministratore non la accende, e vale solo per chi:
- è **iscritto alla newsletter** (chi è solo nel CRM non si riconosce);
- ha il **consenso al tracciamento** (l'attributo "Consenso al tracciamento" della sua scheda in Newsletter e form, di partenza sì:
  lo toglie lui dal centro preferenze);
- non ha premuto **Rifiuta** nel banner dei cookie del sito, se il sito ce l'ha.

Chi si disiscrive o toglie il consenso smette subito di essere riconosciuto, anche se ha già il cookie nel browser. Il browser
tiene solo un codice firmato, mai l'email; nessun dato va a servizi esterni. Le email che scrivi dalla scheda di un contatto non
riconoscono nessuno: non hanno link che contano i clic.

**Accenderla (solo l'amministratore).**

1. Le visite le registra l'addon **Statistiche delle visite** (capitolo 36). Se è spento, in **CRM > Impostazioni del CRM**, riquadro
   **Chi è sul sito adesso**, premi **Accendi le Statistiche**.
2. Aggiorna l'informativa privacy del sito: il paragrafo pronto è in **Statistiche > Impostazioni e privacy**, nel riquadro **Testo
   per l'informativa privacy** (il paragrafo "Riconoscimento dei contatti della newsletter" compare quando la funzione è accesa:
   accendila, copia il testo, e se non sei pronto spegnila di nuovo).
3. Torna in **Impostazioni del CRM > Chi è sul sito adesso**, spunta **Riconosci sul sito i contatti che cliccano le email della
   newsletter** e premi **Salva**. In alto deve comparire "Salvato: "Chi è sul sito adesso" acceso".

**Le pagine importanti.** Nello stesso riquadro, in **Pagine importanti**, scrivi un indirizzo per riga (per esempio
`/prezzi/`), oppure usa **Scegli dal sito** accanto al campo. Quando un contatto riconosciuto visita una di quelle pagine:
- nasce un'attività per il suo commerciale, "Ha visitato /prezzi/: sentilo adesso", da fare subito (una sola per contatto e pagina
  in 24 ore, anche se ci torna dieci volte);
- in **Oggi** compare sotto **Pagine importanti, ultime 24 ore**;
- il punteggio di interesse cresce (5 punti di partenza: regola **Ogni visita a una pagina importante**);
- parte l'innesco delle automazioni **CRM: visita una pagina importante del sito** (solo per chi è iscritto, come sempre).

**Esempio: Marco vede Anna sulla pagina dei prezzi.**

1. Lo studio manda la campagna "Offerta di dicembre" con un link alla pagina dei servizi.
2. Anna, iscritta, clicca il link e dal sito apre anche **/prezzi/**, che l'amministratore ha messo fra le pagine importanti.
3. Marco ha **CRM > Oggi** aperto: nel riquadro **Sul sito adesso**, senza ricaricare, compare "**Anna Verdi** sta guardando
   /prezzi/ **pagina importante** adesso".
4. In **Le mie attività di oggi** c'è "Ha visitato /prezzi/: sentilo adesso". Marco tocca il nome di Anna, guarda **Pagine
   visitate** (servizi, prezzi, tre minuti fa) e la chiama.

![CRM > Oggi: Sul sito adesso, con le pagine importanti delle ultime 24 ore](immagini/manuale-uso/44-adesso.jpg)

1. Chi è sul sito, la pagina che guarda e da quanto.
2. **Pagina importante**: la pagina è fra quelle scritte nelle impostazioni.
3. **Pagine importanti, ultime 24 ore**: le visite che hanno fatto nascere un'attività.

**Le Statistiche spente.** Il riquadro di Oggi e la scheda lo dicono ("serve l'addon Statistiche delle visite"); per il
commerciale "Chiedi all'amministratore di accenderlo". Le visite anonime contate dalle Statistiche restano anonime come prima.

### Preventivi che il cliente accetta online

*Dalla 2.69.0 si sblocca con **Vendite** (Impostazioni > Licenze); senza, i preventivi già mandati restano accettabili, ma non se ne mandano di nuovi, con il pulsante Sblocca.*

Dalla 2.52.0 il preventivo nasce dalla trattativa, parte con l'email del CRM e il cliente lo accetta da una pagina del sito, con
un clic. **CRM > Preventivi** ha l'elenco, con gli stati: Bozza, Inviato, Visto dal cliente, Accettato, Rifiutato, Scaduto,
Sostituito da una revisione. Il commerciale vede e crea solo i preventivi delle sue trattative.

**Prima volta (solo l'amministratore): chi emette.** In **Impostazioni del CRM > I preventivi** scrivi ragione sociale, partita
IVA, indirizzo, email, telefono e, se vuoi, il logo (da **Scegli dai Media**; vuoto: il logo del sito), i giorni di validità e le
condizioni di partenza, poi **Salva i dati dei preventivi**. Con l'addon **Vetrina** acceso e il nome dell'attività scritto nelle sue
**Impostazioni del negozio**, valgono i dati del negozio (il riquadro lo dice).

**Esempio: Marco manda il preventivo per il sito nuovo di Anna.**

1. Apre la trattativa "Sito nuovo per lo studio" (in **Trattative**) e, nel riquadro **Preventivi**, preme **Crea un
   preventivo**. Si apre la bozza, già con una riga del valore della trattativa.
2. In **Le righe** scrive descrizione, quantità, prezzo (in euro, IVA esclusa), IVA e, se serve, lo sconto della riga: "Sito di
   cinque pagine", 1, 1.500,00, 22; "Hosting annuale", 2, 120,00, 22, sconto 10. **+ Aggiungi una riga** ne aggiunge altre.
3. Con la Vetrina accesa, in **Righe dai prodotti** sceglie un prodotto (per esempio "Logo professionale"), la quantità e preme
   **Aggiungi la riga**: entra con il nome, il prezzo senza IVA e l'aliquota del negozio.
4. Sotto mette lo **Sconto sul totale** (per esempio 5), la data **Valido fino al**, le **Note per il cliente** e controlla le
   **Condizioni**. Preme **Salva la bozza**: imponibile, IVA e totale si ricalcolano.

![Il preventivo in bozza: le righe con quantità, prezzo, IVA e sconto](immagini/manuale-uso/44-preventivo.jpg)

1. Una riga: descrizione, quantità, prezzo senza IVA, IVA e sconto; l'importo a destra si ricalcola quando salvi.
5. In **Manda al cliente** controlla oggetto e testo dell'email (il link al preventivo c'è già: se lo togli, lo rimettiamo in
   fondo) e preme **Manda il preventivo**, poi conferma. Il preventivo prende il numero (2026-0001) e lo stato **Inviato**.
6. Quando Anna apre la pagina, lo stato diventa **Visto dal cliente** e nel preventivo c'è quante volte e quando l'ha aperta (le
   aperture di chi è entrato nel pannello non contano).
7. Anna scrive il suo nome e cognome, spunta **Accetto il preventivo e le condizioni** e preme **Accetto il preventivo**. La
   trattativa passa a **Vinta** con il valore del preventivo (IVA esclusa), a Marco arriva un'email e un'attività "Preventivo
   2026-0001 accettato: avvia il lavoro", ad Anna un'email di conferma. Nel preventivo, **La prova dell'accettazione** mostra
   nome, data, ora, indirizzo, programma e il testo esatto che ha accettato.

![La pagina del preventivo come la vede il cliente](immagini/manuale-uso/44-preventivo-cliente.jpg)

1. Il totale, con l'IVA per aliquota e lo sconto sul totale.
2. **Nome e cognome di chi accetta** e la spunta **Accetto il preventivo e le condizioni**.
3. **Accetto il preventivo**.

**Se il cliente rifiuta.** Nella pagina apre **Non mi interessa**, scrive il motivo se vuole e preme **Rifiuto il preventivo**: la
trattativa passa a **Persa** con quel motivo, e a Marco arrivano l'email e l'attività "senti il cliente".

**Cambiare un preventivo già mandato.** Non si può: il cliente deve accettare esattamente quello che ha letto. Nel preventivo premi
**Fai una revisione**: nasce una bozza con gli stessi dati; quando la mandi prende il numero con la barra (2026-0001/2) e la
versione di prima non si accetta più (il suo link dice "sostituito da una versione più recente").

**Scaduto.** Dopo la data di validità il cliente non può più accettare: la pagina lo dice e offre **Chiedi il rinnovo del
preventivo**. Al commerciale arriva l'avviso con un'attività: fa una revisione con la data nuova e la manda.

**Da sapere.**
- Il numero si dà solo quando il preventivo parte: una bozza cancellata (**Cancella la bozza**) non lascia buchi. Un preventivo
  mandato non si cancella.
- Se l'email non parte, il preventivo resta in bozza, senza numero, e il messaggio dice cosa controllare.
- La pagina del cliente non si trova sui motori di ricerca e il link è segreto: chi ce l'ha può leggerlo e accettarlo, quindi
  mandalo solo alla persona giusta.
- **Stampa il preventivo** nella pagina del cliente stampa solo il preventivo (anche in PDF, scegliendo "Salva come PDF").

### Per i commerciali: il CRM sul telefono

*Dalla 2.69.0 si sblocca con **Squadra commerciale** (Impostazioni > Licenze); senza, a /crm/ c'è una pagina che porta al pannello.*

**A cosa serve.** I commerciali gestiscono le loro attività, i contatti, le trattative e i preventivi senza entrare nel pannello del
sito: da un'area loro, pensata per il telefono (si usa per strada, fra un cliente e l'altro) e comoda anche al computer. È lo stesso CRM,
con gli stessi dati e le stesse regole: ogni commerciale vede e tocca solo il suo (e quello di nessuno, se in **Chi vede cosa**
l'amministratore lo permette).

**Prima volta (l'amministratore).** In **CRM > Impostazioni del CRM**, riquadro **Area dei commerciali fuori dal pannello**:

1. Controlla che la spunta **Area dei commerciali fuori dal pannello** sia accesa (lo è di partenza). Spenta, l'indirizzo non risponde e
   i commerciali lavorano nel pannello come prima.
2. **L'indirizzo da dare ai commerciali**: quello del sito con /crm/ in fondo.
3. **Copia l'indirizzo** e mandalo ai commerciali (per email o in chat).
4. Oppure fai inquadrare il **codice QR** con la fotocamera del telefono: si apre l'area.

![Impostazioni del CRM: l'area dei commerciali, con l'interruttore, l'indirizzo, Copia e il codice QR](immagini/manuale-uso/44-area-impostazioni.jpg)

**Come entra il commerciale.** Con lo stesso nome utente (o email) e la stessa password che ha per il sito.

1. Apre l'indirizzo, per esempio https://www.studiorossi.it/crm/: compare **Entra nel CRM**. Scrive il nome utente o l'email...
2. ...e la password.
3. Tocca **Entra**. Se ha attivato il secondo fattore, scrive anche il codice a sei cifre dell'app. La prima volta arriva alla pagina di
   **Benvenuto**, che spiega come mettere l'area sul telefono; le volte dopo arriva a **Oggi**.

![Al telefono: Entra nel CRM, con nome utente, password ed Entra](immagini/manuale-uso/44-area-accedi.jpg)

Se sbaglia la password troppe volte l'accesso si ferma per qualche minuto, come nel pannello. **Password dimenticata?** manda il link per
sceglierne una nuova, poi si torna qui. Se un commerciale apre per abitudine il pannello del sito, viene portato nella sua area, già
dentro. **Esci** sta in alto a destra; toccando il proprio nome si apre **Il mio accesso**: cambiare la password, attivare il secondo
fattore (con l'app di autenticazione del telefono) e **Esci da tutti gli altri dispositivi** se ha perso il telefono.

**Metterla sulla schermata Home, come un'app.**

- **iPhone (Safari)**: apri l'indirizzo con Safari, tocca **Condividi** (il quadrato con la freccia), poi **Aggiungi alla schermata
  Home** e **Aggiungi**.
- **Android (Chrome)**: apri l'indirizzo con Chrome, tocca i tre puntini in alto a destra, poi **Installa app** (o **Aggiungi a schermata
  Home**) e conferma. Su Chrome la pagina di benvenuto ha anche il pulsante **Installa sul telefono**.

L'icona è quella del sito. Il telefono tiene in memoria solo la grafica, mai i dati dei clienti: senza rete l'area dice "Sei senza rete".

**La giornata tipo: Marco, al telefono.**

1. Apre l'app del CRM: è su **Oggi**. In cima i numeri: le attività di oggi, le scadute, le trattative aperte, gli euro in trattativa.
2. In **Da fare oggi** la prima attività è scaduta (bordata di rosso). Fatto il lavoro tocca **Fatto**; se va rimandata, **A domani**.
   In **Altro** sceglie un esito diverso (Interessato, Non risponde...) con una nota, oppure un giorno e un'ora precisi.
3. Il menu in basso porta alle sei parti: **Oggi, Attività, Calendario, Contatti, Trattative, Preventivi**.

![Al telefono: Oggi, con i numeri, Fatto sulla prima attività e il menu in basso](immagini/manuale-uso/44-area-oggi.jpg)

4. Tocca il nome di Anna Verdi: si apre la sua scheda. **Chiama** fa partire la telefonata...
5. ...**WhatsApp** apre la chat con il suo numero (il prefisso dell'Italia lo aggiunge il CRM se manca); **Email** porta al modulo
   dell'email del CRM, che parte dal suo nome.
6. Le sue attività hanno gli stessi pulsanti. Sotto ci sono le trattative, il consenso alla newsletter (con **Registra il consenso dato
   a voce o per iscritto**), le email, **Scrivi una nota**, **Registra una chiamata** e la cronologia.

![Al telefono: la scheda di Anna Verdi, con Chiama, WhatsApp e le sue attività](immagini/manuale-uso/44-area-contatto.jpg)

7. In **Trattative**, al telefono, si vede una fase alla volta: le linguette in alto scelgono la fase...
8. ...e su ogni trattativa **Sposta in** porta alla fase dopo. Nella scheda della trattativa ci sono **Segna vinta**, **Segna persa** (con
   il motivo), il valore e la chiusura prevista, e **Crea un preventivo**.

![Al telefono: Trattative, una fase alla volta con le linguette, e Sposta in](immagini/manuale-uso/44-area-trattative.jpg)

9. Il preventivo si scrive riga per riga (descrizione, quantità, prezzo, IVA, sconto), si salva e si manda con **Manda il preventivo**;
   in **Preventivi** si vede quando il cliente lo apre, lo accetta o lo rifiuta, e si fa la revisione.
10. In fondo al **Calendario** (e alla **Settimana**) c'è **Il tuo calendario sul telefono**: **Crea il mio link del calendario**, poi
    **Apri nel calendario** (o **Copia il link**) per vedere le attività nel calendario del telefono.

**Il calendario.** Nel menu, **Calendario** mostra il mese con le attività e gli appuntamenti del commerciale (solo i suoi). Esempio: Marco
vuole vedere com'è andato l'incontro di lunedì e cosa ha giovedì.

1. La legenda dice i tre segni: pallino pieno **in programma**, pallino vuoto **passato** (e non segnato come fatto), spunta **fatto**. Si
   distinguono dalla forma, non solo dal colore.
2. Oggi ha il bordo e la parola "oggi".
3. Il giorno toccato è pieno di colore: sotto (al computer accanto) compaiono i suoi dettagli. **Mese prima** e **Mese dopo** cambiano
   mese; **Torna a oggi** riporta al mese di oggi.

![Al telefono: il calendario del mese, con la legenda, oggi e il giorno scelto](immagini/manuale-uso/44-area-calendario.jpg)

Nei dettagli del giorno ogni voce ha l'ora, lo stato a parole (**In programma**, **Passato, non segnata come fatta**, oppure **Fatto** con
l'esito), il tipo, il titolo, con chi, l'azienda, il luogo e la nota. Su quelle aperte ci sono **Fatto**, **A domani** e, se il contatto ha
il telefono, **Chiama**. Nei giorni da oggi in poi c'è **+ Appuntamento in questo giorno**. Le schede **Mese** e **Settimana** in alto
passano alla vista dei sette giorni.

![Al computer: il calendario del mese con i dettagli del giorno accanto](immagini/manuale-uso/44-area-giorno.jpg)

1. Il giorno scelto.
2. I suoi dettagli, con il giorno scritto per intero.
3. **Fatto** chiude l'attività e si resta sullo stesso giorno.

**L'aspetto dell'area.** L'area ha cinque aspetti: **Chiaro professionale**, **Notte**, **Cosmo**, **Bottega calda** e **Agenda a
contrasto** (bianco, nero e giallo, scritte grandi: quello di partenza). Cambiano colori, caratteri e il posto del menu al computer (a
sinistra, a icone o in alto); al telefono il menu resta in basso in tutti.

1. Ogni commerciale sceglie il suo in **Il mio accesso** (si apre toccando il proprio nome in alto), riquadro **L'aspetto dell'area**:
   quello in uso ha la scritta **In uso**.
2. Basta toccare un'altra carta: l'area cambia subito. La scelta vale solo per lui (gli altri commerciali non la vedono) e lo segue su
   ogni telefono o computer da cui entra.

![Al telefono: Il mio accesso, le cinque carte degli aspetti con Agenda a contrasto in uso](immagini/manuale-uso/44-area-aspetto.jpg)

L'amministratore sceglie l'aspetto di partenza (per chi non ne ha scelto uno) in **CRM > Impostazioni del CRM**, riquadro **Area dei
commerciali fuori dal pannello**, tendina **L'aspetto di partenza dell'area**, poi **Salva**.

**Al computer** il menu sta dove lo vuole l'aspetto (in alto con Agenda a contrasto e Cosmo, a sinistra con gli altri) e le trattative
stanno tutte affiancate, una colonna per fase.

![Al computer: Oggi con Agenda a contrasto, il menu in alto](immagini/manuale-uso/44-area-computer.jpg)

1. Il menu delle sei parti.
2. **Da fare oggi**.

**Da sapere.**
- I commerciali hanno la loro guida dentro l'area: il pulsante **?** in alto, in ogni pagina, apre una scheda con i passi e le schermate
  per quello che si fa lì; tutte le schede (trenta, con la ricerca) stanno all'indirizzo /crm/guida/ e si stampano su un foglio A4.
- L'area non si trova sui motori di ricerca e non è nella mappa del sito.
- L'amministratore usa il CRM nel pannello come sempre; può entrare anche nell'area, con lo stesso nome utente e la stessa password
  (e il secondo fattore, se è obbligatorio per gli amministratori deve averlo già attivato nel pannello).
- Aziende, campagne, importazione e Impostazioni del CRM restano nel pannello, per l'amministratore. Un'azienda nuova la crea lui.
- La sessione dell'area è separata da quella del pannello: uscire dall'una non fa uscire dall'altra.

### Checklist

- [ ] L'addon CRM è acceso e nel menu c'è **CRM**.
- [ ] I commerciali hanno l'indirizzo dell'area (/crm/) e l'hanno messa sulla schermata Home del telefono.
- [ ] Ogni commerciale ha scelto in **Il mio accesso** l'aspetto con cui legge meglio (di partenza Agenda a contrasto).
- [ ] I commerciali hanno un accesso con il ruolo **Commerciale** e vedono solo il loro.
- [ ] Ogni contatto creato a mano ha il consenso solo se la persona l'ha dato, con la fonte scritta.
- [ ] Le fasi delle trattative sono quelle del tuo lavoro.
- [ ] Il cron del sito gira (Log cron): serve per l'email del mattino e per le automazioni.
- [ ] Nel registro di un'automazione che parte dal CRM entrano solo persone iscritte.
- [ ] Se usi le email dal CRM o "Esce se risponde", la casella di posta è collegata e **Prova la connessione** dice "Collegata".
- [ ] Ogni commerciale ha aggiunto il suo link del calendario al telefono, se gli serve.
- [ ] In ogni importazione hai risposto bene alla domanda sul consenso: **Sì** solo se le persone l'hanno dato davvero, con la fonte.
- [ ] Se usi **Chi è sul sito adesso**, le Statistiche sono accese e l'informativa privacy ha il paragrafo "Riconoscimento dei contatti della newsletter".
- [ ] I dati di chi emette i preventivi sono giusti (Impostazioni del CRM o Impostazioni del negozio della Vetrina), con la partita IVA.

Il capitolo 42 non c'è più: era l'addon CRM Ads Evolution, tolto nella 2.49.0. Sui siti che lo avevano l'aggiornamento lo
spegne e toglie i suoi dati; i form ora possono finire in questo CRM.

---

## 45. Il tuo marchio

**A cosa serve.** Se sei un'agenzia e dai il sito ai tuoi clienti, puoi farlo arrivare con **il tuo nome**: il pannello, la
pagina di accesso, le email del pannello e la frase in fondo al sito portano il nome del prodotto che scegli tu, il tuo logo e il
tuo colore, e chi ha bisogno di aiuto trova i tuoi recapiti. È il **white label**.

**Serve il blocco White label della licenza.** La pagina **Impostazioni > Il tuo marchio** la vedi sempre (se sei
amministratore): puoi scrivere tutto e guardare l'anteprima. Finché il blocco non è attivo, però, il pannello resta plumeCMS: in cima
alla pagina leggi **Si applica con lo sblocco White label** e il pulsante **Sblocca** porta alla pagina della licenza. Quando lo
sblocchi, quello che hai salvato si applica subito, senza rifare niente.

### Esempio: l'agenzia Faro mette il suo nome

L'agenzia Faro fa siti per i negozi della sua città e vuole che i clienti vedano "Studio Faro".

1. Apri **Impostazioni > Il tuo marchio**.
2. In **Nome del prodotto** scrivi `Studio Faro` (fino a 40 caratteri). Senza questo nome il marchio non si applica.
3. In **Nome dell'agenzia** scrivi `Agenzia Faro`: si legge nell'assistenza e in fondo alle email.
4. In **Logo** scegli il file del logo: PNG, JPG, WebP o SVG, al massimo 1 MB. Va bene largo e basso, con lo sfondo trasparente: nel
   pannello sta alto 40 pixel.
5. In **Colore principale del pannello** scegli il colore (o scrivilo, per esempio `#0f766e`). Il pannello lo schiarisce o lo scurisce
   da solo quanto serve perché i testi si leggano in tutti e quattro gli aspetti: l'**Anteprima nei quattro aspetti** accanto mostra
   come viene.
6. In **L'assistenza** scrivi il sito e l'email dove i tuoi clienti chiedono aiuto.
7. In **La frase in fondo al sito** scegli se mostrarla, con quale testo (per esempio `Sito realizzato da Agenzia Faro`) e verso quale
   indirizzo. Togli la spunta per non mostrare nessuna frase.
8. Premi **Salva**. In cima leggi **Il marchio è attivo** (oppure, senza il blocco, **Salvato. I valori si applicano quando sblocchi
   il White label.**).

![Impostazioni > Il tuo marchio con il marchio attivo: logo, nome e versione in alto a sinistra, i campi e l'anteprima nei quattro aspetti](immagini/manuale-uso/45-marchio.jpg)

1. In alto a sinistra il logo (se l'hai caricato), sotto il nome del prodotto e poi la versione installata: serve quando chiami l'assistenza.
2. Lo stato del marchio: attivo, oppure "Si applica con lo sblocco White label" con **Sblocca**.
3. I campi del prodotto: nome, agenzia, logo, colore.
4. L'**Anteprima nei quattro aspetti**: Aria, Bottega, Cosmo e Lavagna, con pulsanti, link e voce del menu nel tuo colore.

Se un campo non va (un colore scritto male, un indirizzo che non comincia con `https://`, un'email sbagliata), resta segnato in
rosso con il motivo sotto: gli altri campi sono salvati lo stesso.

### Cosa vedono i tuoi clienti

- **Nel pannello**: il tuo logo, il nome del prodotto e la versione in alto a sinistra, il nome nel titolo di ogni pagina, il tuo colore.
- **Nella pagina di accesso**: "Accesso a Studio Faro" con il tuo logo e, sotto, il nome.
- **Nella dashboard**: niente più "Visita il sito ufficiale plumeCMS". Quando c'è una versione nuova resta il riquadro **Nuova
  versione disponibile** con **Installa ora**, senza il nome di plumeCMS.
- **In Informazioni**: il nome del prodotto e il riquadro **Assistenza** con i tuoi recapiti.
- **Nelle email del pannello** (password dimenticata, avvisi di sicurezza, aggiornamento automatico, rapporto della settimana): il
  nome del prodotto come mittente, la risposta che arriva alla tua email dell'assistenza e, in fondo, il nome dell'agenzia con i recapiti.
- **In fondo al sito**: la tua frase, oppure nessuna.

Gli aggiornamenti non toccano il marchio: resta com'è a ogni versione nuova.

### Togliere il marchio, o se la licenza scade

- **Togli il marchio** (riquadro in fondo alla pagina) cancella nome, logo, colore, assistenza e frase: il pannello torna come di partenza.
- Se la licenza scade (dopo i giorni di tolleranza) o il blocco White label viene tolto, il pannello torna plumeCMS **ma i valori
  restano salvati**: quando la rinnovi, il marchio torna da solo. La frase in fondo al sito può restare quella vecchia per qualche ora,
  finché le pagine pronte del sito si rinnovano (capitolo 23).
- **Attenzione**: un amministratore vede questa pagina e può cambiare il marchio. Se il tuo cliente non deve toccarlo, dagli un accesso
  da **Redattore** (capitolo 24).

### Checklist

- [ ] Il nome del prodotto è scritto e in cima alla pagina leggo **Il marchio è attivo**.
- [ ] Il logo si legge sulla barra del pannello e nella pagina di accesso (l'ho guardata da un'altra finestra in incognito).
- [ ] Ho guardato l'anteprima nei quattro aspetti e mi va bene il colore.
- [ ] Ho chiesto una password nuova da **Password dimenticata** e l'email porta il mio nome e i miei recapiti.
- [ ] La frase in fondo al sito è la mia, o non c'è.
- [ ] Il mio cliente entra come Redattore, se non deve toccare il marchio.

---

## Problemi frequenti degli addon

| Problema | Cosa fare |
|---|---|
| Nel menu non trovo la voce di un addon | L'addon è spento: **Impostazioni > Addon > Accendi** (capitolo 31) |
| Ho spento un addon: ho perso i dati? | No: si riaccende e tornano tutti (capitolo 31) |
| Il widget Prenota dice che non ci sono orari liberi | Mancano persone con gli orari, servizi con "Chi lo fa", oppure è un giorno di chiusura o di ferie (capitolo 32) |
| Un cliente ha pagato ma l'ordine dice ancora Nuovo | Il sito non vede i pagamenti: apri l'ordine e segnalo **Pagato** (capitolo 35) |
| Le statistiche restano a zero | Sei entrato nel pannello con lo stesso browser: prova dal telefono o in incognito (capitolo 36) |
| Una pagina riservata è visibile a tutti | L'Area riservata è spenta, oppure la pagina non è spuntata in **Contenuti e file riservati** (capitolo 37) |
| La copia notturna non arriva sulla destinazione | Guarda il **Registro degli invii** e il Log cron; premi **Prova la connessione** (capitolo 39) |
| Non riesco a pubblicare un test | Il riquadro **Pubblica** del passo 5 dice cosa manca, di solito un buco fra le fasce (capitolo 40) |
| L'AI collegata riceve sempre "non autorizzato" | Su un sito aggiornato manca una riga nel `.htaccess`, oppure il collegamento è stato revocato: ricollegala (capitolo 41) |
| Approvando un menu proposto dall'AI esce "è cambiato dopo la proposta" | Il menu è stato cambiato dopo la proposta: scartala e chiedi all'AI una proposta nuova (capitolo 41) |
| Il commerciale dice di non vedere un contatto | Il contatto è di un altro commerciale o di nessuno: assegnalo dalla scheda (**Modifica i dati**, Commerciale), oppure accendi **Chi vede cosa** nelle Impostazioni del CRM (capitolo 44) |
| Una persona creata nel CRM non riceve la newsletter | È voluto: non ha dato il consenso. Registralo nella scheda, **Newsletter e consenso**, solo se te l'ha dato davvero (capitolo 44) |
| Nella console Hubble un sito ha il bordo rosso e non so perché | Leggi sotto il nome le cose da sistemare, oppure apri il dettaglio: ogni voce dice **Cosa fare** (capitolo 43) |
| Nella console Hubble mi servono più di 3 siti | Barra della console, **Più siti**: manda la richiesta e aspetta l'email (capitolo 43) |
| Nella console Hubble un tecnico ha perso il telefono e i codici di recupero | Nel pannello, **Hubble**, **Azzera il secondo fattore** sulla sua riga: gli arriva un link da confermare (capitolo 43) |
| Il rapporto del mese dice "Disponibilità: non misurata" | Per quel mese la console non aveva ancora i controlli online (si contano dalla 2.44.0), oppure il cron di ogni 5 minuti non gira (capitolo 43) |
| Ho chiesto all'AI di pubblicare ma la pagina è ancora in bozza | È la regola: l'AI scrive solo bozze. Apri la bozza e premi **Pubblica** tu (capitolo 41) |
| Ho salvato Il tuo marchio ma il pannello è ancora plumeCMS | Manca il blocco White label della licenza, oppure il nome del prodotto è vuoto: guarda lo stato in cima alla pagina (capitolo 45) |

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

## Parte quarta: le correzioni della 3.1.0

La quarta parte (capitoli 52-55) racconta quello che la 3.1.0 ha corretto partendo da due analisi automatiche di siti fatti con
plumeCMS: dati dell'attività e obblighi di legge (52), accessibilità e telefono (53), foto più leggere (54), farsi trovare meglio (55).

## 52. I dati dell'attività e gli obblighi di legge (dalla 3.1.0)

Chi ha la Partita IVA deve scriverla in ogni pagina del sito, con la ragione sociale e l'indirizzo, e deve avere un'informativa sui
cookie. plumeCMS raccoglie questi dati in una pagina sola, **Impostazioni > Dati dell'attività**, e li mette da solo in una riga in
fondo a ogni pagina, sotto il footer. Gli stessi dati vanno nei dati per Google (quello che Google legge per mostrare indirizzo,
orari e telefono nei risultati).

Niente si scrive due volte: nome, ragione sociale e Partita IVA sono gli stessi di **SEO e AEO > Chi sei sul web**; indirizzo,
telefono ed email sono quelli della **sede principale** (SEO e AEO > Sedi). Cambiarli qui li cambia anche là, e viceversa.

La pagina la vede solo l'amministratore.

### L'avviso in dashboard

Finché manca la Partita IVA, la dashboard lo ricorda:

![L'avviso in dashboard](immagini/manuale-uso/310-attivita-dashboard.jpg)

"Completa i dati dell'attività: la legge chiede la partita IVA in ogni pagina", con l'elenco di quello che manca. **Apri** porta alla
pagina. Se il sito non è di un'attività (un blog personale, un'associazione senza Partita IVA), nella pagina c'è la spunta **Questo
sito non è di un'attività**: l'avviso smette di chiedere Partita IVA, ragione sociale e indirizzo.

### Esempio: Studio Faro compila i suoi dati

1. Nel menu a sinistra apri **Impostazioni**, poi **Dati dell'attività**.

   ![La pagina Dati dell'attività](immagini/manuale-uso/310-attivita-pannello.jpg)

2. In alto il riquadro **Cosa manca e cosa non torna** dice cosa manca ("Da completare"), se il nome nei dati per Google è quello del
   titolo della home e se i social mostrati nel sito sono gli stessi dei dati per Google. Quando qualcosa non torna c'è un pulsante
   per sistemarlo con un clic: **Usa «...» come nome nei dati per Google** e **Aggiungi ai profili dell'attività**.
3. In **Chi è l'attività** scrivi la **Ragione sociale** (Studio Faro srl) e la **Partita IVA** (le 11 cifre, anche con IT davanti).
   Codice fiscale, numero REA e PEC sono facoltativi: il codice fiscale scrivilo solo se è diverso dalla Partita IVA.
4. In **Dove siete e come contattarvi** scrivi via, CAP, **città** e provincia, il telefono e l'email.

   ![Indirizzo, contatti e pagamenti](immagini/manuale-uso/310-attivita-modulo.jpg)

   Se il sito non ha ancora una sede, scrivendo la città plumeCMS crea la **sede principale**: scegli il **Tipo di attività** (serve a
   Google). Se la sede c'è già, cambi la sua via, città e telefono da qui.
5. **Link alla scheda dell'attività sulla mappa** (facoltativo): dal Profilo dell'attività su Google, Condividi, copia il link
   (comincia con `https://maps.app.goo.gl/` o `https://g.page/`). Se lo lasci vuoto, "Dove siamo" apre la mappa sull'indirizzo.
6. In **Pagamenti, prezzi e prenotazioni** spunta come si paga (Contanti, Carte, Bonifico...), scegli la fascia di prezzo e se si
   prenota per telefono o online (con il link della pagina di prenotazione).
7. In **Privacy e cookie** scegli le pagine dell'informativa privacy e di quella sui cookie, o lascia "Trovala da solo" (plumeCMS
   cerca `/privacy-policy/` e `/cookie-policy/`).
8. In **In fondo a ogni pagina** lascia accesa **Mostra i dati dell'attività in fondo a ogni pagina** e premi **Salva i dati dell'attività**.
9. Sotto, **Come esce in fondo al sito** mostra la riga com'è:

   ![L'anteprima della riga](immagini/manuale-uso/310-attivita-anteprima.jpg)

Se un campo è sbagliato (per esempio una Partita IVA di 10 cifre) resta segnato in rosso con la spiegazione; tutti gli altri si
salvano lo stesso.

### L'informativa sui cookie

10. Se il sito non ha ancora un'informativa sui cookie, sotto l'anteprima premi **Crea l'informativa sui cookie in bozza**.
11. Si apre la pagina nuova, **in bozza**, con un testo di partenza che usa i tuoi dati e i cookie che il sito usa davvero: il cookie
    del banner, quelli di sessione, le statistiche anonime, i servizi esterni collegati in SEO e AEO.

    ![La bozza dell'informativa](immagini/manuale-uso/310-attivita-cookie.jpg)

12. Rileggila, completa le parti segnate **Da completare** e premi **Pubblica**. Da quel momento il link **Cookie** compare in fondo
    a ogni pagina. Finché è in bozza il link non esce, e **Crea** riporta alla bozza (non ne crea un'altra).

### Come esce sul sito

La riga sta sotto il footer, prima della frase "Un nuovo sito plumeCMS", con i colori del tema:

![La riga in fondo al sito](immagini/manuale-uso/310-attivita-sito.jpg)

Telefono ed email si toccano per chiamare e scrivere; "Dove siamo" apre la mappa. Al telefono la riga va a capo:

![La riga al telefono](immagini/manuale-uso/310-attivita-telefono.jpg)

Se il footer che hai costruito con l'editor mostra già uno di questi dati (per esempio il telefono), la riga non lo ripete. Se li
mostra già tutti, la riga non esce. Per toglierla del tutto: spegni **Mostra i dati dell'attività in fondo a ogni pagina** e salva (ricorda però che la Partita IVA
deve comparire in ogni pagina in un altro modo).

### Siti aggiornati alla 3.1.0

- Se in SEO e AEO c'erano già Partita IVA o indirizzo, la riga compare da sola dopo l'aggiornamento.
- Se mancano, il sito resta com'era e la dashboard mostra l'avviso: apri la pagina e completa i dati.

### Checklist

- [ ] Ragione sociale e Partita IVA scritte (o la spunta "Questo sito non è di un'attività").
- [ ] Indirizzo con città: c'è la sede principale.
- [ ] Telefono ed email: nella riga si toccano.
- [ ] Informativa sui cookie creata, completata e **pubblicata**: il link "Cookie" c'è.
- [ ] Informativa privacy pubblicata (`/privacy-policy/` o scelta nella pagina).
- [ ] "Cosa manca e cosa non torna" dice tutto "A posto".
- [ ] Guarda il fondo di una pagina del sito, al computer e al telefono.

## 53. Un sito che tutti possono usare: titoli, contrasto, campi obbligatori (dalla 3.1.0)

La 3.1.0 rende il sito più facile da usare per tutti, anche al telefono e con un lettore di schermo. Quasi tutto lo fa il sito da
solo: i menu hanno nomi diversi, i caroselli sono letti bene, al telefono pulsanti e link si toccano con un dito (almeno 44 pixel) e il
testo si legge senza ingrandire (almeno 16 pixel), nessuna pagina scorre di lato. Nel pannello si vedono tre cose, raccontate qui.

### Il livello dei titoli: Automatico

Nell'editor, nel widget Titolo (e negli altri widget con un titolo: Invito all'azione, Riquadro con icona, Elenco, Sedi,
Zone e quelli delle parti terze), la tendina **Livello del titolo** ha una voce nuova, **Automatico (consigliato)**, ed è la
scelta di partenza. Con Automatico il sito sceglie il livello giusto per i lettori di schermo e i motori di ricerca in base ai
titoli che vengono prima: niente salti (da H2 a H4) anche se sposti le sezioni. La misura del testo non cambia.

Scegli H1, H2... solo se vuoi un livello preciso. Le pagine fatte prima che avevano il titolo su H2 (quello di partenza) ora
valgono come Automatico.

Passi:
1. Apri la pagina nell'editor e fai clic sul titolo.
2. Nella scheda Contenuto trova **Livello del titolo** (schermata qui sotto, segno 1).
3. Lascia **Automatico (consigliato)**, oppure scegli un livello preciso.
4. Salva.

Un titolo senza testo non viene più letto come titolo.

![Il livello del titolo su Automatico nell'editor](immagini/manuale-uso/310-accessibilita-livello.jpg)

### L'avviso del contrasto in Stile del sito

In **Editor > Stile del sito > Colori**, se un colore del testo si legge poco sopra lo sfondo (rapporto sotto 4,5 a 1), sopra i
colori compare il riquadro **"Il sito corregge da solo ... colori che si leggerebbero male"** (schermata qui sotto, segno 1). Per ogni colore dice quello che hai scelto, quello che esce sul sito e lo sfondo
dove si leggeva peggio. Il colore salvato resta il tuo; il sito ne usa uno vicino che si legge.

Cosa fare: niente, se ti va bene così. Se vuoi che sul sito esca proprio il tuo colore, sceglilo più scuro (su sfondo chiaro) o
più chiaro (su sfondo scuro) finché l'avviso sparisce.

![L'avviso del contrasto in Stile del sito](immagini/manuale-uso/310-accessibilita-contrasto.jpg)

### Gli asterischi nei form

Sul sito, ogni form con campi obbligatori mostra un **asterisco rosso** accanto all'etichetta del campo obbligatorio e, in cima
al form, la riga **"I campi con * sono obbligatori."** (schermata qui sotto, segni 1 e 2). Vale per i
form fatti in Form, il Modulo a passi, i form degli addon (Prenotazioni, Eventi, Area riservata, Recensioni, Vetrina, Test) e la
newsletter. Non c'è niente da impostare: un campo è obbligatorio quando in Form ha la spunta **Obbligatorio**.

![I campi obbligatori con l'asterisco nel modulo](immagini/manuale-uso/310-accessibilita-asterischi.jpg)

### Checklist

- [ ] I titoli nuovi sono su Automatico, salvo una ragione per un livello preciso.
- [ ] In Stile del sito non c'è l'avviso del contrasto, o le correzioni proposte vanno bene.
- [ ] Nei form i campi davvero necessari hanno la spunta Obbligatorio (e quindi l'asterisco).
- [ ] Al telefono il sito non scorre di lato (si prova girando il dito da destra a sinistra).

## 54. Foto più leggere: le misure nuove e le foto vecchie (dalla 3.1.0)

La 3.1.0 fa scaricare a ogni visitatore la foto della misura giusta, in ogni widget, e unisce i fogli di stile in uno solo. Il sito fa
da solo anche l'icona per iPhone e un solo rimando verso l'indirizzo giusto. Nel pannello cambia la pagina **Media** (capitolo 7).

### Le misure delle foto

Nel primo paragrafo, al posto di "(480, 768, 1200, 1600 e 2560 pixel di larghezza, in WebP)":

> (da 64 a 2560 pixel di larghezza, a passi piccoli, in WebP)

e al posto di "una foto di 900 pixel ha solo le copie da 480 e 768":

> una foto di 900 pixel ha le copie fino a 768

Poi, dopo il primo paragrafo:

> Il sito sa anche quanto è larga ogni foto nella pagina: una foto in una colonna su tre, o un ritratto tondo della Squadra, non
> chiede la copia per tutto lo schermo ma quella della sua misura, su telefono, tablet e computer.

### Le foto vecchie

Le foto caricate con le versioni di prima, e quelle del tema, possono non avere tutte le copie piccole e la versione WebP. Il
riquadro **Foto vecchie** di Media le prepara tutte insieme. L'originale resta com'è e non si cancella mai: le copie nascono
accanto. I disegni SVG e le GIF animate restano come sono.

Dopo l'aggiornamento alla 3.1.0 il sito comincia da solo, poche foto alla volta. Se vuoi farlo subito:

![Il riquadro Foto vecchie in Media, con le foto da convertire e il pulsante](immagini/manuale-uso/310-velocita-media.jpg)

1. Vai in **Media** e apri il riquadro **Foto vecchie** (lo trovi sotto **Misure create**).
2. Leggi i numeri: quante foto ci sono in tutto, quante sono **da convertire**, quante hanno già la WebP e quanto peso hai già
   risparmiato.
3. Premi **Converti le foto vecchie**. La pagina lavora a giri e aggiorna i numeri da sola.
4. Puoi chiudere la pagina: il lavoro continua con il controllo automatico del sito (il cron) e, quando riapri Media, riprende da
   dove era rimasto.
5. Quando compare **Finito**, le foto da convertire sono 0.

![Il riquadro Foto vecchie a lavoro finito, con il peso risparmiato](immagini/manuale-uso/310-velocita-media-finito.jpg)

Se il riquadro dice che il server non sa scrivere le foto WebP, il pulsante non c'è: chiedi al fornitore dello spazio di attivare
l'estensione GD di PHP con il supporto WebP. Le foto restano come sono e il sito funziona come prima.

Se alla fine qualche foto è **non riuscita** (un file rovinato, una foto enorme per la memoria del server), resta com'era e si
vede come prima; premi di nuovo il pulsante per riprovarla.

Solo l'amministratore vede il riquadro e può premere il pulsante.

**Checklist**

- [ ] Il riquadro Foto vecchie dice 0 da convertire.
- [ ] Le foto del sito si vedono come prima.
- [ ] Al telefono le pagine con tante foto si aprono più in fretta.

## 55. Farsi trovare meglio: contenuti esclusi, link rotti, autore e data, ricerca (dalla 3.1.0)

La 3.1.0 aggiunge alla sezione SEO e AEO (capitolo 23) i controlli che un'analisi automatica del sito guarda: contenuti esclusi da
Google per sbaglio, link che portano a pagine sparite, immagini senza un testo alternativo vero, autore e data degli articoli, la
ricerca nell'intestazione, le pagine 2, 3... del blog.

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

## Checklist finale: prima di dire a tutti che il sito è online

- [ ] Il tipo di sito è **Definitivo** e i **Primi passi** sono tutti verdi.
- [ ] Ho riscritto tutti i testi d'esempio: home, Chi siamo, Servizi, Contatti, footer.
- [ ] Logo, icona del sito e colori sono i miei (Stile del sito).
- [ ] Ogni pagina importante è nel menu, e il menu funziona anche al telefono.
- [ ] I form arrivano: ne ho compilato uno dal sito.
- [ ] L'email di prova è arrivata e il cron gira.
- [ ] Il sito si apre in **https** e in Sicurezza non c'è niente di rosso.
- [ ] Il secondo fattore è attivo e i codici di recupero sono al sicuro.
- [ ] Le pagine principali hanno titolo e descrizione per Google.
- [ ] La pagina della privacy c'è ed è collegata nel footer e nei form.
- [ ] Ho fatto una copia del sito e l'ho scaricata sul mio computer.
- [ ] Ho aperto il sito dal telefono, come farebbe un cliente, e ho provato a fare quello che deve fare lui.
- [ ] Gli addon accesi (capitolo 31) sono solo quelli che uso, e ognuno ha la sua checklist fatta.

## Problemi frequenti

| Problema | Cosa fare |
|---|---|
| Nella finestra Scegli dal sito non trovo la pagina | Scrivi una parte diversa del titolo (la ricerca guarda il titolo e l'indirizzo). Se l'elenco dice "ce ne sono altri", scrivi qualche lettera in più. Una pagina nel cestino non c'è: prima ripristinala. Eventi, prodotti e corsi ci sono solo se il loro addon è acceso |
| Il pulsante porta a una pagina "non trovata" | La pagina era in bozza quando l'hai scelta e poi le hai cambiato indirizzo, oppure è stata cancellata: apri il pulsante nell'editor e premi di nuovo **Scegli dal sito** |
| Ho cambiato una pagina ma sul sito non si vede | Nell'editor hai premuto Salva bozza: premi **Pubblica**. Se l'hai fatto, ricarica la pagina del sito |
| Il pannello ha i colori di prima dopo un aggiornamento | Ricarica con **Cmd + Maiusc + R** (Mac) o **Ctrl + Maiusc + R** (Windows) |
| Stamattina non è arrivata l'email "Oggi sul sito" | Quel giorno non usciva niente, o il cron non gira, o manca l'indirizzo degli avvisi (capitolo 21) |
| Ho fatto il riquadro in fondo agli articoli ma sul sito non c'è | Non l'hai pubblicato (nell'editor premi **Pubblica**) o è spento: Articoli > Aggiungi sempre alla fine, **Accendi** (capitolo 16) |
| Un articolo programmato non è uscito | Controlla data e ora nella scheda; controlla che il cron giri (Log cron) |
| Ho cambiato il logo in Stile del sito ma sul sito c'è ancora quello vecchio | Il widget Logo del sito dell'header ha un'immagine sua: segui il riquadro giallo sotto Identità (capitolo 13) |
| "... pesa ..., ma il server accetta file fino a ..." | Il file supera il limite dell'hosting: in cPanel, MultiPHP INI Editor, alza upload_max_filesize e post_max_size per il dominio del sito (capitolo 22) |
| Nella dashboard non vedo più le carte del tipo di sito | Il riquadro è chiuso dopo la prima visita: fai clic su "Stai provando il sito" (capitolo 2) |
| Non trovo dove cambiare l'indirizzo del sito o la frase in fondo | Impostazioni > Sito (capitolo 15) |
| Una ricerca sul sito non trova niente | Il sito lo dice e propone una parola più corta e le pagine principali del menu. Prova con una parola sola, senza articoli |
| Le email non arrivano | Configurazione email, email di prova; guarda lo spam. Se finiscono lì: Impostazioni > Consegna delle email (capitolo 25) |
| "Il file supera il limite di caricamento del server" | File troppo grande per l'hosting: rimpiccioliscilo o chiedi all'hosting di alzare il limite |
| Una pagina è sparita dal menu | Editor > Menu di navigazione: rimettila e premi Salva il menu |
| Un pulsante non porta da nessuna parte | Nel campo Link scrivi l'indirizzo intero (`https://...`) o la pagina con la barra davanti (`/contatti/`). Dalla 2.0.2 vanno bene anche `www.sito.it` e il solo nome della pagina |
| Ho rovinato una pagina | Editor > Revisioni: carica la versione di prima e pubblica |
| Ho rovinato lo stile del sito | Stile del sito > Cronologia, oppure Editor > Versioni |
| Un tema ha rotto il sito | Il sito torna da solo all'aspetto di base: in Editor > Temi vedi il motivo in rosso |
| Non riesco più a entrare | Link "password dimenticata"; codici di recupero; la riga di emergenza nel `config.local.php` per i casi estremi |
| Un form che dà un file: la persona dice che il file non è arrivato | Ha confermato l'email? Il file arriva dopo la conferma. Guarda in Download, **Chi l'ha ricevuto** (capitolo 22) |
| Le email partono in ritardo, a gruppi | È stato raggiunto il limite di email ogni ora o al giorno: le altre partono al giro dopo (capitolo 20) |
| Un iscritto non riceve più niente | Guarda il suo stato: **rimbalzato** vuol dire che il suo indirizzo non esiste più (capitolo 20) |
| Su Facebook o WhatsApp la pagina esce senza foto | Immagine social 1200 x 630 in JPG o PNG, scelta con **Scegli dai Media** (capitolo 23) |
