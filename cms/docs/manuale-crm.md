# Manuale d'uso: il CRM

Versione del manuale: plumeCMS 3.3.0, 7 dicembre 2026.

> **I cinque volumi del manuale d'uso.** I capitoli hanno lo stesso numero in tutti i volumi: quando un capitolo ne cita
> uno che sta in un altro volume, lo dice fra parentesi, per esempio "capitolo 25 (manuale sicurezza)".
>
> - **Manuale generale**: le funzionalità generali; capitoli 1-7, 12-17, 22, 23, 41, 45 e 52-56, la checklist finale e i problemi frequenti.
> - **Manuale widget**: l'editor visuale e i widget; capitoli 8-11, 46-51 e 57.
> - **Manuale marketing**: newsletter, form, social e gli addon; capitoli 18-21, 31-38 e 40.
> - **Manuale CRM** (questo): contatti, trattative, attività e l'area dei commerciali; capitolo 44.
> - **Manuale sicurezza**: utenti, email, sicurezza, aggiornamenti, copie, Hubble e i collegamenti con altri programmi; capitoli 24-30, 39, 43 e 58.
> - Per chi costruisce un tema c'è a parte il **manuale dei temi**.

Questo volume racconta il CRM: i contatti, le aziende, le trattative, le attività, i preventivi e l'area dei commerciali fuori dal pannello. Il CRM è un addon: si accende da Impostazioni > Addon (capitolo 31, manuale marketing) e lavora con i contatti della newsletter (capitolo 20, manuale marketing).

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

Accendi l'addon in **Impostazioni > Addon** (capitolo 31, manuale marketing): nel menu compare **CRM**, con Oggi, Contatti, Aziende,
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
  risposte. Senza il blocco queste parti si vedono spente, con il riquadro **Sblocca** (lo stesso della newsletter, capitolo 20, manuale marketing).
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
- **Prenotazioni acceso** (dalla 2.51.0): un calendario solo, l'**Agenda** delle Prenotazioni (capitolo 32, manuale marketing). La voce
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

Dalla 2.51.0 i contatti si importano in un posto solo: **Newsletter e form > Contatti > Importa contatti** (capitolo 20, manuale marketing), lo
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

1. Le visite le registra l'addon **Statistiche delle visite** (capitolo 36, manuale marketing). Se è spento, in **CRM > Impostazioni del CRM**, riquadro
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
