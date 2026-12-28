# Manuale d'uso: le funzionalità generali

Versione del manuale: plumeCMS 3.3.0, 7 dicembre 2026.

> **I cinque volumi del manuale d'uso.** I capitoli hanno lo stesso numero in tutti i volumi: quando un capitolo ne cita
> uno che sta in un altro volume, lo dice fra parentesi, per esempio "capitolo 25 (manuale sicurezza)".
>
> - **Manuale generale** (questo): le funzionalità generali; capitoli 1-7, 12-17, 22, 23, 41, 45, 52-56, 62, 64 e 65, la checklist finale e i problemi frequenti.
> - **Manuale widget**: l'editor visuale e i widget; capitoli 8-11, 46-51 e 57.
> - **Manuale marketing**: newsletter, form, social e gli addon; capitoli 18-21, 31-38, 40 e 61.
> - **Manuale CRM**: contatti, trattative, attività e l'area dei commerciali; capitolo 44.
> - **Manuale sicurezza**: utenti, email, sicurezza, aggiornamenti, copie, Hubble, i collegamenti con altri programmi, i moduli personalizzati, il database in sola lettura e l'accesso con l'impronta o il volto; capitoli 24-30, 39, 43, 58-60 e 63.
> - Per chi costruisce un tema c'è a parte il **manuale dei temi**.

## Prima di cominciare

Hai installato plumeCMS e hai davanti un sito pulito: una home bianca con il nome del sito, il menu con la Home, header e footer.
Dalla dashboard puoi caricare un sito di partenza (le sue pagine arrivano in bozza) o cominciare da zero. Adesso deve diventare tuo.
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

Dalla 3.3.0 il manuale d'uso è diviso in **cinque volumi**, uno per argomento, ognuno con il suo PDF (l'elenco è nel riquadro
qui sopra). Questo è il **manuale generale**: il pannello, i contenuti, le immagini, lo stile, il menu, i file da scaricare, la SEO,
le AI collegate, il marchio per le agenzie, le correzioni della 3.1.0, il palinsesto della 3.2.0 e il sito in più lingue della 3.16.0. I capitoli hanno conservato il
loro numero: per questo qui mancano, per esempio, l'8 (l'editor, nel manuale widget) e il 20 (la newsletter, nel manuale marketing). I volumi in Markdown stanno nella cartella
`docs/` dello zip, e il pannello li elenca in Informazioni, sotto Manuali.

Questi manuali raccontano come si usa plumeCMS. Per costruire un tema c'è il manuale dei temi. Per installarlo c'è il file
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
v. 2.3.1** (con il numero vero) e accanto il pulsante **Installa ora** (capitolo 28, manuale sicurezza).

In alto a sinistra, accanto al nome plumeCMS, c'è sempre la versione installata, per esempio **v. 2.3.0**: la vedi in
ogni pagina del pannello. Al telefono sta accanto al pulsante del menu.

Sotto trovi i riquadri del **sito di partenza** e dei **Primi passi** (capitoli 2 e 3), gli avvisi in giallo, e i numeri
del sito: articoli online, programmati e in bozza, iscritti alla newsletter, form compilati, ultime modifiche, e un
riquadro **Sistema** che dice quando sono girati per l'ultima volta i compiti automatici (il cron, capitolo 26, manuale sicurezza). Quali riquadri vedere lo scegli tu: vedi sotto.

### Togli e aggiungi i riquadri della dashboard

**A cosa serve.** La dashboard la scegli tu: togli i riquadri che non guardi mai e aggiungi quelli che ti servono, per esempio le
bozze da finire o i messaggi arrivati dai form. La scelta vale solo per te: gli altri utenti del pannello hanno la loro.

![La dashboard con i pulsanti per togliere i riquadri](immagini/manuale-uso/340-d-dashboard.jpg)

**Esempio: togli il riquadro Sistema e aggiungi Bozze da finire.**

1. Ogni riquadro ha in alto a destra una **croce** (1): premila sul riquadro **Sistema**. Il riquadro sparisce e in cima compare
   "Hai tolto il riquadro «Sistema». Lo rimetti quando vuoi con Personalizza la dashboard."
2. Premi **Personalizza la dashboard** (2), fra i pulsanti rapidi in cima.
3. Si apre la finestra con **tutti i riquadri**: quelli che vedi (con la spunta e "Nella dashboard") e quelli che puoi aggiungere
   ("Non nella dashboard").

![La finestra Personalizza la dashboard](immagini/manuale-uso/340-d-personalizza.jpg)

4. Accanto a **Bozze da finire** premi **Aggiungi** (3). La finestra resta aperta: puoi aggiungere o togliere altro.
5. Premi **Chiudi** (4): il riquadro nuovo è in fondo alla dashboard.

Gli avvisi in giallo non hanno la croce: restano finché non sistemi quello che dicono.

**I riquadri che puoi aggiungere.**

| Riquadro | Cosa mostra |
|---|---|
| Scorciatoie | i pulsanti Nuova pagina, Nuovo articolo e Media |
| Ultimi contenuti modificati | gli articoli e le pagine toccati per ultimi, insieme |
| Bozze da finire | gli articoli e le pagine ancora in bozza |
| Messaggi dei form recenti | le ultime compilazioni, con chi le ha mandate (le nuove sono segnate) |
| Iscritti alla newsletter | gli iscritti attivi e le iscrizioni delle ultime otto settimane, in barre |
| Visite di oggi | visite e visitatori di oggi e di ieri (solo con l'addon Statistiche acceso) |
| Spazio usato | quanto pesano database e file e quanto si può liberare con la Pulizia |
| Prossimi cambi del palinsesto | le versioni delle pagine che cominciano o finiscono presto (capitolo 56) |
| Link rotti | i link interni rotti trovati dal controllo di ogni giorno (capitolo 55) |
| Installazioni di plumeCMS | solo sul sito da cui si scarica plumeCMS: i siti online, i nuovi e l'andamento (sotto) |
| Moduli personalizzati | solo se il sito ha moduli scritti apposta per lui: il nome, Acceso o Fermo e in breve cosa fanno (capitolo 59, manuale sicurezza) |

![Alcuni riquadri nuovi](immagini/manuale-uso/340-d-nuovi.jpg)

**Torna come prima.** In fondo alla finestra, **Torna come prima** rimette i riquadri di partenza, nel loro ordine.

**Chi vede cosa.** Il redattore vede solo i riquadri delle parti del pannello che può aprire (contenuti, bozze, scorciatoie):
niente newsletter, form, sistema o spazio. Un riquadro di un addon spento non compare.

**Primi passi.** Anche Primi passi si toglie con la croce e si rimette dalla finestra. Togliendolo non perdi niente: le voci
già fatte restano fatte. Su un sito che non lo mostrava (installato prima della 1.4.0 o con la lista già nascosta) lo trovi
nella finestra e lo aggiungi quando vuoi.

**Senza JavaScript.** Funziona lo stesso: Personalizza la dashboard apre la finestra in una pagina, e ogni pulsante salva.

**Il sito non è aggiornato (dalla 3.10.0).** Non è un riquadro da scegliere: quando il sito ha una versione vecchia e non si aggiorna
da solo (ha moduli suoi, o l'aggiornamento automatico non è riuscito o è spento), in cima alla dashboard l'amministratore vede un
riquadro con il bordo rosso che non si chiude, con il pulsante per aggiornare (capitolo 28, manuale sicurezza).

**Installazioni di plumeCMS (dalla 3.8.0).** Questo riquadro c'è solo sul sito da cui si scarica plumeCMS, e lo vede solo
l'amministratore. Ogni sito plumeCMS, una volta al giorno, chiede a quel sito se c'è una versione nuova e dice solo un numero
casuale suo, la versione di plumeCMS e quella di PHP: niente indirizzi, nomi o email. Il riquadro mostra:

- **online adesso**: i siti che si sono fatti vivi negli ultimi 7 giorni e in almeno due giorni diversi;
- **nuove in 7 giorni**: i siti nati nell'ultima settimana e già visti due giorni;
- **visti una volta sola**: i siti visti un giorno solo nell'ultimo mese (una prova, un sito rifatto, un'installazione abbandonata),
  che non contano fra quelli online;
- le barre degli ultimi giorni, con i siti online giorno per giorno, e le versioni di plumeCMS più usate.

I siti di prova e quelli che girano sul computer (indirizzi come localhost o 127.0.0.1) non si contano. Con la 3.8.0 il conteggio
riparte da zero una volta sola: la data è scritta in fondo al riquadro. **dettagli** porta al riquadro completo in Download, con le
versioni di PHP.

Checklist:

- [ ] Ho tolto i riquadri che non guardo.
- [ ] Ho aggiunto quelli che mi servono ogni giorno.
- [ ] So che la scelta vale solo per me e che Torna come prima rimette tutto.

### I manuali in PDF dalla barra in alto

In ogni pagina del pannello, in alto a destra accanto al tuo nome, c'è il pulsante **Manuali**.

![Il menu Manuali aperto](immagini/manuale-uso/340-d-manuali.jpg)

1. Premi **Manuali** (1): si apre l'elenco dei sei manuali, ognuno con due parole su cosa contiene.
2. Premi quello che ti serve (2): il PDF si apre in una scheda nuova, scaricato dal sito di plumeCMS, sempre nella versione più
   recente.
3. Per chiudere l'elenco premi di nuovo **Manuali**, premi fuori o premi Esc. Con la tastiera le frecce su e giù passano da un
   manuale all'altro.

I sei manuali: **generale** (questo), **widget**, **marketing**, **CRM**, **sicurezza** e **temi**. Lo stesso elenco è anche in
**Informazioni**, nel menu in basso a sinistra. Al telefono il pulsante è l'icona del libro.

Se il pannello porta il marchio della tua agenzia (capitolo 45), il pulsante non c'è: chiedi i manuali a chi ti segue.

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

## 2. Il sito di partenza

**A cosa serve.** Dalla 3.12.0 il sito nasce vuoto: una sola pagina, la **Home** bianca con il nome del sito e la sua descrizione, il
menu **Principale** con la sola Home, l'header e il footer di partenza, lo stile predefinito. Nessuna pagina, nessun articolo e
nessuna foto d'esempio. Se non vuoi partire da zero, dalla dashboard carichi un **sito di partenza**: le sue pagine, i suoi articoli e
il suo menu arrivano **in bozza**, e il sito che vedono le persone non cambia finché non pubblichi tu.

![Il riquadro Sito di partenza, sulla dashboard](immagini/manuale-uso/02-sito-partenza.jpg)

I siti di partenza sono otto: **Base** (Home, Chi sono, Blog e Contatti con il form), **Personale**, **Attività**, **Blog**,
**Portfolio**, **Formazione**, **Dojo** (per una scuola di arti marziali) e **Su misura** (quattro domande e il sito si compone per la
tua attività).

**Esempio.** Studio Prova è un negozio: parte dal sito **Attività**.

1. Nella dashboard, riquadro **Sito di partenza**, fai clic sulla carta **Attività**.
2. Il pannello chiede conferma nella sua finestra: premi **Carica in bozza**.
3. In cima alla pagina compare il messaggio verde: quante pagine e quanti articoli sono nati in bozza, dove trovarli e come si chiama il
   menu nuovo. Il sito pubblico non è cambiato.

Cosa succede, in dettaglio:

- le **pagine** e gli **articoli** del sito scelto nascono in bozza: li trovi in **Pagine** e **Articoli**, scheda **Bozze**. Li apri,
  li riscrivi con le tue parole e li pubblichi uno alla volta;
- la **home** del sito scelto va nella **bozza della tua Home**: apri la Home nell'editor, la vedi, la ritocchi e premi **Pubblica**.
  Fino a quel momento il sito mostra la home bianca;
- il **menu** del sito scelto diventa un menu nuovo, **Menu del sito Attività**, senza posizione. Il menu Principale resta com'è, così
  l'header non porta a pagine ancora in bozza. Quando le pagine sono pubblicate, apri **Menu**, prendi il menu nuovo e mettilo nella
  posizione **Principale** (capitolo 17);
- il **form dei contatti** nasce subito, pronto da usare nella pagina Contatti;
- se un indirizzo è già usato da una tua pagina (per esempio hai già una pagina /contatti/), quella pagina non si tocca e il messaggio
  te lo dice. Anche la tua Home, se ha già una bozza tua, resta com'è.

Puoi caricare più siti di partenza uno dopo l'altro: ogni volta nascono solo le pagine che non ci sono ancora.

**Checklist**

- [ ] Ho caricato il sito di partenza più vicino al mio (o ho deciso di partire da zero).
- [ ] Ho riscritto e pubblicato le pagine che mi servono; quelle che non uso le ho cestinate.
- [ ] Ho pubblicato la Home dall'editor.
- [ ] Ho messo il menu nuovo nella posizione Principale, solo dopo aver pubblicato le sue pagine.

**Se qualcosa non va**

- *Ho caricato il sito ma non vedo niente sul sito.* È voluto: è tutto in bozza. Per vedere una pagina prima di pubblicarla, aprila
  nell'editor e premi **Anteprima**.
- *Il menu del sito ha ancora la sola Home.* Il menu nuovo è senza posizione: mettilo in Principale da **Menu** quando le pagine
  sono pubblicate.
- *Una pagina del sito di partenza non è nata.* Il suo indirizzo era già usato da una pagina tua: il messaggio verde te lo ha detto.
- *Non vedo il riquadro.* Lo vede solo l'amministratore. Se è stato tolto, rimettilo con **Personalizza la dashboard** (capitolo 1).
- *Il mio sito è nato prima della 3.12.0 e vedo "Stai provando il sito".* I siti installati prima, se non hanno mai premuto
  **Definitivo**, tengono il riquadro di allora: le carte cambiano il tipo di sito (con una copia prima) e **Definitivo** lo chiude.
  Dopo Definitivo compare il riquadro Sito di partenza.

### Elimina tutte le personalizzazioni

**A cosa serve.** Riporta il sito a come era appena installato. Serve quando vuoi ricominciare da capo: hai provato un sito di
partenza, hai fatto prove, e vuoi tornare alla home bianca senza reinstallare.

![La finestra di conferma di Elimina tutte le personalizzazioni](immagini/manuale-uso/02-azzera.jpg)

1. Nella dashboard, in fondo al riquadro **Sito di partenza**, premi il pulsante rosso **Elimina tutte le personalizzazioni**.
2. Si apre una finestra che dice, in due colonne, **cosa viene tolto** e **cosa resta**. Leggila tutta.
3. Scrivi la **tua password**, spunta **Ho capito** e premi **Elimina tutto**. Ci vuole qualche secondo (di più con tante foto).
4. La dashboard si riapre con il messaggio verde: il sito è tornato come appena installato.

Cosa viene tolto: tutte le pagine e gli articoli (con categorie, tag e cestino), menu, header, footer e popup, lo stile del sito e il
tema attivo, tutte le foto e i file caricati, i form e le richieste arrivate, la newsletter con contatti, liste, campagne e
automazioni, gli altri utenti, tutte le impostazioni (SEO, email, social, integrazioni, chiavi), i dati degli addon (che si spengono),
le versioni dell'editor, il palinsesto e le statistiche.

Cosa resta: il tuo utente con la tua password, il nome, la descrizione e l'indirizzo del sito, la licenza e il collegamento alla
console, gli aggiornamenti automatici, il registro della sicurezza e le copie del sito.

**Prima di togliere qualcosa il pannello fa una copia di tutto il sito.** Se cambi idea, la rimetti da **Impostazioni > Copia del
sito** (capitolo 29, manuale sicurezza): la trovi con "prima-di-azzerare" nel nome.

**Checklist**

- [ ] Ho letto cosa viene tolto.
- [ ] So dove ritrovare la copia fatta prima.

**Se qualcosa non va**

- *"La password non è giusta: niente è stato tolto."* Scrivi la password con cui entri nel pannello e riprova.
- *Il pulsante Elimina tutto non fa niente.* Manca la spunta **Ho capito** o la password: il browser segna il campo vuoto.
- *Non vedo il pulsante.* Lo vede solo l'amministratore. Sulla console Hubble non c'è: lì cancellerebbe la console.

### Il kit Formazione

**A cosa serve.** È il sito di partenza per chi insegna: corsi in aula o online, formatori, docenti, coach. Lo carichi dalla
dashboard con la carta **Formazione** (la lavagna verde): le pagine arrivano in bozza.

Prepara sette pagine, con il loro menu: **Home** (apertura, i numeri, i tre corsi, le prossime date, le testimonianze e l'invito),
**Percorsi** (tre listini con il prezzo, i passi e le domande frequenti), **Calendario** (le date dei corsi con il widget Eventi),
**Chi sono**, **Testimonianze**, **Fai il test** e **Contatti** con il form "Scrivimi"; più due articoli d'esempio. Usa solo i
widget del pannello: gli addon restano spenti finché non li accendi tu. Sta bene con tutti i temi, e in particolare con i dieci
temi per chi insegna (capitolo 14).

**Esempio.** Marta tiene corsi di scrittura. Ha caricato Formazione e ora mette le sue date, poi pubblica.

1. Apre **Pagine**, poi **Calendario**, e preme **Apri nell'editor visuale**.
2. Fa clic sul widget **Eventi**: nella colonna a sinistra ci sono le quattro date d'esempio.
3. Cambia titolo, data e luogo di ognuna con i suoi corsi; le date passate spariscono da sole dal sito.
4. Preme **Pubblica**. Fa lo stesso con le **Prossime date** della Home e con i prezzi della pagina **Percorsi**.

**La pagina Fai il test.** Nasce sempre ed è un piccolo test da fare da soli: cinque domande scritte nella pagina e due pulsanti,
verso Contatti e verso Percorsi. Così funziona anche senza addon. Se vuoi un test vero, con le risposte e il risultato:

1. Accendi l'addon **Test e questionari** (Impostazioni > Addon) e costruisci il tuo test (capitolo 40, manuale marketing).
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

Lo trovi nel riquadro **Sito di partenza** della dashboard, carta **Su misura**. Come gli altri, compone tutto **in bozza**.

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
5. Premi **Componi il sito in bozza** e conferma con **Componi in bozza**. Pagine, articoli e menu nascono in bozza, la home va nella
   bozza della tua Home: il sito pubblico non cambia finché non pubblichi.

![La home di un sito su misura appena composto](immagini/manuale-uso/02-su-misura-home.jpg)

Le risposte restano: se riapri la carta Su misura le ritrovi già scritte. Se componi di nuovo, nascono solo le pagine che non ci
sono ancora.

**Checklist**

- [ ] Ho scelto l'attività e scritto la città.
- [ ] I servizi hanno nomi brevi, come li direi a un cliente al telefono.
- [ ] Nel menu ci sono solo le pagine che userò davvero.
- [ ] Ho aperto il sito e ho letto ogni pagina: i testi sono d'esempio e vanno riscritti con le mie parole.

**Se qualcosa non va**

- *Le foto hanno una scritta "Sostituisci questa foto".* È voluto: sono finte. Si cambiano in Media (capitolo 7).
- *Ho scritto un'emoji nel nome di un servizio e non c'è più.* Il nome di un servizio diventa anche il titolo e
  l'indirizzo di una pagina: le emoji si tolgono.
- *Non vedo le pagine sul sito.* Sono in bozza: pubblicale da Pagine, scheda Bozze.

---

## 3. I primi passi

**A cosa serve.** Cinque cose (sei con le foto finte del sito su misura) che servono perché il sito sia davvero pronto. Le trovi sulla dashboard, ognuna con il link
alla pagina giusta, e si spuntano da sole quando le hai fatte.

![I Primi passi, sulla dashboard](immagini/manuale-uso/03-primi-passi.jpg)

| Passo | Cosa fare | Capitolo |
|---|---|---|
| Nome e logo del sito | Stile del sito, Identità: nome, logo, icona del browser | 13 |
| I tuoi colori | Stile del sito, Colori globali | 13 |
| Le email partono | Manda un'email di prova al tuo indirizzo | 24 |
| Il cron è attivo | Le due righe nei Cron Job dell'hosting | 25 |
| La prima pagina o il primo articolo | Scrivi e pubblica una pagina o un articolo (anche dal sito di partenza) | 2, 4, 9 |
| Le tue foto al posto di quelle finte (solo nei siti su misura) | Media, Da sostituire, Sostituisci | 7 |

Nei siti nati prima della 3.12.0 e ancora in prova c'è anche **Il tipo di sito è definitivo**.

Quando sono tutte verdi compare **Tutto fatto: nascondi**: premilo e la dashboard torna pulita.

**Non vuoi la lista in dashboard?** Premi la croce in alto a destra del riquadro: la lista sparisce ma le voci restano come sono.
La rimetti con **Personalizza la dashboard** (capitolo 1).

**Checklist**

- [ ] Le voci dei Primi passi sono verdi (cinque, sei con le foto finte).
- [ ] Ho nascosto il riquadro.

---

## 4. Il primo articolo

**A cosa serve.** Gli articoli sono le notizie, i racconti, gli avvisi: hanno una data, finiscono nel blog e nel feed,
si dividono in categorie e tag. Le pagine (capitolo 9, manuale widget) invece stanno ferme: Chi siamo, Servizi, Contatti.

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
  scrivere niente, resta lì vuota. Non serve cancellarla: il giro del mattino del cron (capitolo 26, manuale sicurezza) la mette nel cestino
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
- [ ] Il cron è attivo (capitolo 26, manuale sicurezza): avvisa i motori di ricerca delle pagine nuove.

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
componi con l'editor visuale, come una pagina (capitolo 8, manuale widget). Non esce nelle pagine né nella home, solo negli articoli.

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

Dentro il riquadro puoi mettere qualunque widget dell'editor: una foto, l'iscrizione alla newsletter (capitolo 20, manuale marketing), più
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

**Esempio.** Mettere "Lavora con noi" (capitolo 9, manuale widget) nel menu principale.

![Aggiungere una pagina al menu](immagini/manuale-uso/16-aggiungi.jpg)

1. In **Aggiungi voci al menu**, gruppo **Pagine**, spunta **Lavora con noi**.
2. Premi **Aggiungi al menu**: la voce entra in fondo alla struttura.

![La struttura del menu](immagini/manuale-uso/16-struttura.jpg)

Trascina le voci per cambiarne l'ordine; trascinane una un po' a destra, sotto un'altra, e diventa una **sottovoce**.
La freccetta **▾** di ogni voce apre testo, indirizzo e "Apri in una nuova scheda". Con la spunta la voce si apre in una
scheda nuova del browser (utile per una voce verso un altro sito, per esempio la pagina Facebook), e chi usa un lettore per
non vedenti sente "si apre in una nuova scheda", sia nel menu del computer sia in quello del telefono.

3. Premi **Salva il menu**.

![Il menu sul sito, con la voce nuova](immagini/manuale-uso/16-sul-sito.jpg)

Con **Link personalizzato** aggiungi una voce verso qualunque indirizzo, anche fuori dal sito (la pagina Facebook, una
prenotazione). Accanto alla casella Indirizzo c'è **Scegli dal sito**: se scegli una pagina, un articolo o una categoria, il
testo della voce si riempie con il titolo e la voce diventa di quel tipo (Pagina, Articolo, Categoria): se un giorno cambi
l'indirizzo della pagina, il menu la segue da solo. Lo stesso pulsante c'è nell'Indirizzo di ogni voce del menu, quando la
apri con la freccia.

![Il menu con Scegli dal sito](immagini/manuale-uso/17-menu-scegli.jpg)

In alto, **Menu da modificare** passa agli altri menu (per esempio quello del footer); **Crea un nuovo
menu** ne fa uno nuovo.

**Checklist**

- [ ] Ogni pagina importante è nel menu.
- [ ] Le voci sono poche (sei o sette al massimo) e nell'ordine in cui le cerca chi visita.
- [ ] Ho premuto **Salva il menu** e ho guardato il sito anche al telefono.

**Al telefono (dalla 3.8.0).** Sotto i 960 pixel di larghezza il menu diventa il pulsante **Menu**. Se le voci sono tante, il menu
aperto si ferma al fondo dello schermo e scorre dentro: le ultime voci si raggiungono scorrendo con il dito. Toccata una voce il menu
si chiude da solo, anche quando la voce porta a un punto della stessa pagina; si chiude anche toccando fuori.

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
**link personale**, solo le persone a cui lo dai: chi conferma l'email di un form (capitolo 18, manuale marketing), i membri dell'area
riservata e chi segue un corso (capitoli 37, manuale marketing e 39, manuale sicurezza).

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

Le schede dei prodotti della **Vetrina** (capitolo 35, manuale marketing) dicono già a Google prezzo, disponibilità e codice: lì non devi fare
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

Se il sito è collegato a Hubble (capitolo 28, manuale sicurezza), il tecnico vede gli stessi avvisi fra i problemi del sito, senza indirizzi né testi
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
AI che permetta i connettori personalizzati (MCP). Accendi l'addon (capitolo 31, manuale marketing): nel menu compare **AI collegate**.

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
  nel `.htaccess` della radice del dominio (la trova chi ti gestisce l'hosting nel manuale tecnico, capitolo 47, manuale widget).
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
  da **Redattore** (capitolo 24, manuale sicurezza).

### Checklist

- [ ] Il nome del prodotto è scritto e in cima alla pagina leggo **Il marchio è attivo**.
- [ ] Il logo si legge sulla barra del pannello e nella pagina di accesso (l'ho guardata da un'altra finestra in incognito).
- [ ] Ho guardato l'anteprima nei quattro aspetti e mi va bene il colore.
- [ ] Ho chiesto una password nuova da **Password dimenticata** e l'email porta il mio nome e i miei recapiti.
- [ ] La frase in fondo al sito è la mia, o non c'è.
- [ ] Il mio cliente entra come Redattore, se non deve toccare il marchio.

---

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

Da sapere: un articolo escluso da Google resta nel sito per chi lo cerca. Lo trovano la ricerca del sito e il widget Cerca negli
articoli, e lo mostrano la pagina della sua categoria e i Pulsanti delle categorie (dalla 3.6.0); restano fuori la mappa del sito per
Google, i feed, llms.txt e la pagina del blog. Se un articolo non deve vederlo nessuno, mettilo in bozza.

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

### La pagina dei risultati (dalla 3.5.1)

![La pagina dei risultati con le schede del blog](immagini/manuale-uso/351-risultati.jpg)

**A cosa serve.** Chi cerca deve riconoscere subito gli articoli: dalla 3.5.1 i risultati della ricerca (`/?s=parola`) escono con le
**stesse schede della pagina del blog**, con categoria e data.

- In cima restano il titolo **Cosa stai cercando?** e la casella con la parola cercata (passo 1 nella schermata).
- Sotto, i risultati con le schede del blog (passo 2). Se la pagina **Blog** è fatta con l'editor e ha un **Ultimi articoli** o una
  **Griglia di articoli**, i risultati escono con quel widget e le sue impostazioni (aspetto delle schede, colonne, immagini): niente
  da impostare, basta sistemare il blog. Altrimenti escono con le schede della pagina del blog di sempre.
- Una **pagina** trovata (per esempio "Chi siamo") ha la stessa scheda, con "Pagina" al posto della categoria e senza data.
- Oltre i **30 risultati** sotto c'è la fila delle pagine (passo 3): 1, 2, 3, Precedenti e Successivi. Queste pagine non vanno su
  Google, come la ricerca.
- **Vedi tutti i risultati** del widget Cerca negli articoli (capitolo 57, manuale widget) porta qui.

Si trovano sempre le stesse cose di prima: mai bozze, articoli programmati, contenuti "solo per i membri" (tranne a un membro collegato)
e pagine escluse da Google. Gli **articoli** esclusi da Google invece si trovano: l'esclusione vale per Google, non per chi cerca nel sito.
Dalla 3.6.0 li trova anche il widget Cerca negli articoli, così casella e pagina dei risultati danno le stesse cose.

- [ ] Hai cercato una parola che c'è negli articoli: le schede sono uguali a quelle del blog.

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

L'editor è lo stesso delle pagine (capitolo 8, manuale widget). In alto vedi il nome della versione e quando esce, il pulsante **Torna al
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

## Parte sesta: le novità della 3.16.0

## 62. La demo di plumeCMS: provalo senza installarlo (dalla 3.16.0)

**A cosa serve.** La demo è un sito plumeCMS vero, già installato, che chiunque può provare senza installare niente: entra nel
pannello con un pulsante, senza password, e cambia quello che vuole. Ogni ora la demo torna come nuova da sola. È il sito che trovi
dalla pagina **Prova la demo** del sito di plumeCMS.

Un sito normale non è una demo e in questo capitolo non c'è niente da fare: il pulsante, la barra e la voce **Demo** compaiono solo
su un sito che ha la riga `define('CMS_DEMO', true);` nel file `includes/config.local.php`.

### Entrare nella demo

1. apri la pagina di accesso del pannello della demo (dal sito: la barra in cima, **Entra nel pannello**);
2. premi **Entra nella demo**: sei dentro, come amministratore;
3. in cima a ogni pagina del pannello la barra ti dice a che ora la demo torna come nuova e quanti minuti mancano, con il pulsante
   **Scarica plumeCMS**.

![La pagina di accesso della demo: il pulsante Entra nella demo, sopra nome e password](immagini/manuale-uso/3160-demo-accesso.jpg)

Chi ha la password vera del sito (chi gestisce la demo) entra con nome e password, qui sotto, come sempre.

### Cosa resta spento

La demo la usano in tanti insieme. Per questo, a chi entra con il pulsante, restano spente le cose che toccano il server, gli utenti o
partono verso fuori: aggiornamenti e Installa ora, cambio del database, il database in sola lettura, copie del sito e ripristino,
**Elimina tutte le personalizzazioni**, utenti e password, il secondo fattore, il caricamento e la cancellazione dei temi, i moduli
personalizzati, Hubble, le chiavi API e gli avvisi verso altri programmi, le licenze, Sicurezza, Controlla il server, la consegna e la
configurazione della posta, l'indirizzo del sito, i collegamenti con Google, Bing e IndexNow, il servizio di AI, i file da scaricare
(Download), la Pulizia, gli addon **AI collegate** e **Copia altrove**.

Se premi uno di quei pulsanti, il pannello risponde **"Nella demo questa funzione è spenta: nel tuo sito funziona"**. Nelle pagine
spente per intero lo dice anche la barra in cima.

![La barra della demo e l'avviso di una funzione spenta](immagini/manuale-uso/3160-demo-spento.jpg)

Inoltre:

- nei Media si caricano solo immagini (JPG, PNG, WebP, GIF) fino a 2 MB l'una e fino a 25 milioni di pixel, al massimo 5 per volta;
  nei form del sito si allegano solo immagini e PDF, sempre fino a 2 MB (dalla 3.16.2);
- in **Newsletter > Importa contatti** si importano solo file CSV o Copia e incolla, **al massimo 2 contatti per volta** (dalla 3.16.2);
- nell'elenco degli **Utenti** non compare chi ha installato la demo, e Sicurezza, Controlla il server, Cambia database, Copia del sito
  e il registro del cron non si aprono nemmeno (dalla 3.16.2);
- nella demo **nessuna email parte**, per nessuno: finisce solo nel registro della posta;
- il sito della demo non compare sui motori di ricerca, e in cima a ogni pagina una barra sottile dice che è un sito di prova.

### La demo non si ferma (dalla 3.16.2)

La demo è aperta a tutti, anche a chi vuole fare danni. Per questo si difende da sola:

- **al massimo 8 richieste insieme**: se in quel momento ci sono già 8 pagine al lavoro, chi arriva aspetta un attimo; se ancora non
  c'è posto legge "La demo è piena in questo momento: riprova fra qualche secondo". Così la demo non rallenta gli altri siti che stanno
  sullo stesso hosting;
- **limiti per indirizzo**: chi manda troppe richieste di fila (più di 180 al minuto, più di 40 invii al minuto, più di 20 invii ai form
  del sito ogni 10 minuti, più di 40 file all'ora) legge "Troppe richieste da questo indirizzo" e aspetta un minuto;
- **le immagini caricate**, tutte insieme, non superano 150 MB fino al prossimo azzeramento, anche se cento persone caricano nello stesso
  istante. Ogni immagine si ridisegna da capo, quindi un file con del codice nascosto lo perde;
- **il database**: se qualcuno lo fa crescere troppo, la demo torna come nuova subito, senza aspettare l'ora piena;
- **la salute**: ogni 5 minuti la demo controlla di essere a posto; se qualcosa si è rotto, torna come nuova da sola.

### Ogni ora, come nuova

Allo scoccare di ogni ora pagine, articoli, impostazioni, immagini e addon tornano com'erano quando la demo è stata preparata. Mentre
torna come nuova il sito resta sempre in piedi. Chi era dentro, alla pagina dopo, trova di nuovo la pagina di accesso con il messaggio
"La demo è tornata come nuova": basta premere ancora **Entra nella demo**.

### Per chi gestisce la demo: fissare lo stato

Quello a cui la demo torna ogni ora si sceglie una volta: è lo **stato**.

1. entra con nome e password veri (non con il pulsante);
2. prepara il sito come vuoi che lo trovino tutti (pagine, foto, tema);
3. apri **Impostazioni > Demo**;
4. premi **Fissa lo stato** e conferma: da adesso, ogni ora, la demo torna così.

![Impostazioni > Demo: Fissa lo stato, l'ora del prossimo azzeramento e il registro](immagini/manuale-uso/3160-demo-gestisci.jpg)

Nella stessa pagina **Azzera adesso** fa tornare la demo come nuova subito, **Rimanda di 2 ore** ti lascia lavorare senza che
l'azzeramento ti tolga le modifiche (alla fine fissa di nuovo lo stato), e il registro dice quando la demo è tornata come nuova.
**Fissa lo stato** chiude anche la pausa.

Le difese della demo valgono anche per te: le foto che metti nella demo stanno sotto i 2 MB l'una.

### Per chi gestisce la demo: aggiornarla (dalla 3.16.2)

Nella demo i caricamenti sono piccoli, e lo zip di aggiornamento è grande. Per questo si apre una finestra:

1. entra con nome e password veri e apri **Impostazioni > Demo**;
2. premi **Rimanda di 2 ore**: compare il riquadro "Pausa fino alle ...: Aggiornamenti accetta lo zip di aggiornamento";
3. aspetta **5 minuti** (il server ci mette qualche minuto a leggere i limiti nuovi);
4. apri **Impostazioni > Aggiornamenti**, carica `plumecms-<versione>-aggiornamento.zip` e applicalo (mai il pacchetto unico);
5. torna in **Impostazioni > Demo** e premi **Fissa lo stato**: la pausa si chiude e i caricamenti tornano piccoli.

Se salti il passo 5, ogni ora la demo rimette il database di prima sopra i file nuovi.

### Per chi gestisce la demo: il registro dettagliato (dalla 3.16.2)

In **Impostazioni > Demo**, in fondo, il **Registro dettagliato** segna ogni entrata, ogni caricamento (accettato o rifiutato, con il
motivo), le importazioni, le funzioni spente premute, i limiti superati, le volte che la demo era piena, gli azzeramenti con la durata,
gli errori gravi con il file e la riga, le pagine lente. Ogni riga ha l'ora e l'indirizzo di chi l'ha fatta.

![Impostazioni > Demo: il registro dettagliato, con il menu Mostra e una riga per ogni cosa successa](immagini/manuale-uso/3162-demo-registro.jpg)

1. per guardare solo una cosa, scegli nel menu **Mostra** (per esempio **Errori**): la tabella si aggiorna da sola;
2. per tenere un giorno intero, premi la sua data sotto la tabella: si scarica un file di testo;
3. il riquadro **Adesso** dice quanto pesano immagini e database rispetto ai tetti, quante richieste sono al lavoro in questo istante e
   il riepilogo di oggi.

Si tengono gli ultimi 14 giorni. Se un giorno la demo si blocca, il registro di quel giorno è il primo posto dove guardare: mandalo a
chi ti assiste.

### Checklist

- [ ] Nel `config.local.php` della demo c'è la riga `define('CMS_DEMO', true);`.
- [ ] Lo stato è fissato: in **Impostazioni > Demo** c'è la data.
- [ ] Il cron della newsletter gira ogni 5 minuti (la demo torna come nuova anche senza visite).
- [ ] Dalla pagina di accesso, **Entra nella demo** fa entrare e la barra dice l'ora giusta.
- [ ] Un'email di prova non arriva: nella demo non parte niente.
- [ ] In **Impostazioni > Demo** il riquadro **Adesso** mostra immagini e database sotto i tetti e **0 errori** oggi.
- [ ] Dopo ogni aggiornamento della demo: **Fissa lo stato** premuto, nessuna pausa rimasta aperta.

---

## 64. L'accessibilità: il sito si controlla e prepara la dichiarazione (dalla 3.16.0)

**A cosa serve.** Un sito accessibile si usa anche da chi vede poco, da chi non vede e ascolta le pagine con un lettore di schermo, da
chi non sente l'audio dei video e da chi usa solo la tastiera. Il sito si controlla da solo, ti dice cosa sistemare e dove, ti porta sul
widget giusto nell'editor e prepara la **dichiarazione di accessibilità**, la pagina che racconta a chi visita come è fatto il sito e come
segnalare un problema.

Lo trovi in **Impostazioni > Accessibilità**. Lo vede solo l'amministratore.

Prima una cosa da sapere: **i controlli automatici non coprono tutti i criteri delle linee guida WCAG 2.1 livello AA.** La macchina vede
se una foto ha il testo alternativo, non se il testo descrive davvero la foto; vede un colore troppo chiaro, non se il sito si usa bene
con un lettore di schermo. Il punteggio è una misura dei problemi trovati, non un certificato.

Nell'esempio di questo capitolo lo **Studio Prova** ha una pagina "Offerte di dicembre" con cinque problemi: una foto senza testo
alternativo, un campo senza etichetta, un link "clicca qui", un titolo H4 subito dopo un H2 e un testo grigio chiaro su fondo bianco.

---

### Controllare il sito

![Il sito oggi](immagini/manuale-uso/3160-acc-oggi.jpg)

1. Apri **Impostazioni > Accessibilità** e premi **Controlla adesso** (segno 3). Il sito guarda le pagine e gli articoli pubblicati,
   header, footer, popup e form, come li vede chi visita. Su un sito con tante pagine compare la barra **Controllo in corso**: la pagina
   va avanti da sola. Se la chiudi, il sito finisce il controllo per conto suo nei giri successivi.
2. Alla fine guarda il **punteggio** (segno 1): 100 vuol dire che i controlli non hanno trovato niente. Verde da 90, giallo da 70, rosso
   sotto.
3. Accanto ci sono i conti (segno 2): **problemi seri** (da sistemare subito: chi usa un lettore di schermo resta bloccato), **da
   sistemare**, **da guardare** (cose che la macchina non può decidere da sola), e quante pagine e parti ha controllato.
4. **Rapporto per il cliente** (segno 4) apre il rapporto da stampare: lo trovi più sotto.

Puoi premere Controlla adesso al massimo sei volte ogni dieci minuti.

### Cosa sistemare: dal problema al widget

![Una pagina con i suoi problemi](immagini/manuale-uso/3160-acc-problemi.jpg)

Sotto **Cosa sistemare** c'è una riga per ogni pagina con qualche problema, con il suo punteggio (segno 1). Le pagine sotto 70 sono già
aperte; le altre si aprono con un clic sul titolo.

Per ogni problema leggi:

- quanto è grave e cosa è (segno 2), per esempio "Serio: Immagine senza testo alternativo (bottega-vetrina.jpg)", e in quale widget sta;
- **cosa vuol dire** per chi visita;
- **come si sistema**.

5. Premi **Apri nell'editor sul widget** (segno 3).

![L'editor aperto sul widget del problema](immagini/manuale-uso/3160-acc-editor.jpg)

Si apre l'editor della pagina con quel widget già scelto e i suoi campi a sinistra, pronti da cambiare.

6. Sistema il widget come dice il riquadro. Nell'esempio: scrivi il testo alternativo della foto ("La vetrina della bottega con le
   offerte di dicembre"), dai un'etichetta al campo, cambia "clicca qui" in "Leggi le condizioni di vendita", porta il titolo a H3 o
   lascialo su Automatico, scegli un colore del testo più scuro.
7. Premi **Pubblica**.
8. Torna in **Impostazioni > Accessibilità** e premi di nuovo **Controlla adesso**: i problemi sistemati spariscono e il punteggio sale.

Alcuni problemi valgono per **tutto il sito** e non hanno un widget: la lingua della pagina non dichiarata (dipende dal tema) o un colore
del testo del sito troppo chiaro (si sistema in **Editor > Stile del sito > Colori**, capitolo 53).

### Il controllo della settimana e la bacheca

Una volta a settimana il sito si controlla da solo. Se l'accessibilità peggiora (più problemi seri, o il punteggio scende), lo dice il
riquadro **Accessibilità** della bacheca:

![La bacheca quando l'accessibilità peggiora](immagini/manuale-uso/3160-acc-bacheca.jpg)

Il messaggio in rosso (segno 1) dice cosa è cambiato; **Guarda cosa sistemare** porta alla pagina dell'accessibilità.

Per spegnere il controllo della settimana togli la spunta in **Controllo della settimana** e premi **Salva**. Lo **Storico** in fondo alla
pagina tiene i controlli fatti, con data e punteggio.

### La dichiarazione di accessibilità

![La scheda della dichiarazione](immagini/manuale-uso/3160-acc-dich.jpg)

La dichiarazione è una pagina vera del sito, sul modello europeo: dice quanto il sito è accessibile, quali contenuti non lo sono e perché,
come è stata preparata, come segnalare un problema e in quanti giorni rispondi. Il sito la scrive con i dati della scheda e con quelli
dell'ultimo controllo. **La dichiarazione racconta cosa hai fatto: non è un parere legale e non garantisce da sola il rispetto della
legge.** Se la tua attività ha obblighi precisi, fattela rileggere da chi ti segue per questi temi.

1. In **Chi firma** (segno 1) c'è il nome dell'attività o la ragione sociale, preso da **Impostazioni > Dati dell'attività** (capitolo
   52). Cambialo se serve.
2. In **Stato di conformità** (segno 2) il sito suggerisce uno stato in base all'ultimo controllo. Decidi tu, dopo una verifica a mano:
   scegli **Conforme** solo se hai controllato anche quello che la macchina non vede (il sito con la sola tastiera, i testi alternativi
   letti uno per uno).
3. In **Contenuti non accessibili e perché** (segno 3) scrivi quello che i controlli non trovano, per esempio dei PDF vecchi. Quelli
   trovati dal controllo li mette il sito da solo. In **Alternative accessibili** scrivi come chi visita può avere lo stesso contenuto in
   un altro modo.
4. Scrivi l'**email per le segnalazioni** (segno 4); se vuoi, anche un telefono e un **form** del sito dove scriverti.
5. In **Rispondi entro (giorni)** (segno 5) scrivi in quanti giorni rispondi a una segnalazione.
6. Premi **Crea la dichiarazione in bozza** (segno 6).

![La dichiarazione in bozza nell'editor](immagini/manuale-uso/3160-acc-bozza.jpg)

7. Premi **Apri nell'editor** sotto la scheda: la pagina `/accessibilita/` è in bozza. Rileggila tutta e cambia quello che vuoi, come
   ogni pagina.
8. Premi **Pubblica**.

![Il link Accessibilità in fondo al sito](immagini/manuale-uso/3160-acc-piede.jpg)

Quando la dichiarazione è pubblicata, in fondo a ogni pagina del sito compare il link **Accessibilità** (segno 1). Finché non c'è, il sito
non cambia.

**Aggiornarla.** Dopo aver sistemato dei problemi, o almeno una volta l'anno, rifai il controllo e premi **Aggiorna la dichiarazione**:
il sito la riscrive con i dati di oggi e la data nuova. Se era pubblicata resta pubblicata; la versione di prima resta in **Revisioni**
dell'editor e si può rimettere (capitolo 12). Se nell'editor avevi cambiato dei testi a mano, l'aggiornamento li riscrive: rileggila dopo
ogni aggiornamento.

### Il rapporto per il cliente

![Il rapporto da stampare](immagini/manuale-uso/3160-acc-rapporto.jpg)

**Rapporto per il cliente** apre un foglio pulito con il nome e il logo del sito, il punteggio, come è andato nel tempo, i problemi per tipo,
quelli sistemati dall'ultimo controllo e quelli ancora da sistemare. Premi **Stampa o salva in PDF** e scegli "Salva come PDF" nella
finestra di stampa del browser. Anche il rapporto dice che il controllo è automatico e non attesta il rispetto della legge.

Il rapporto elenca **tutte** le pagine con problemi, ognuna con il suo indirizzo intero e il widget dove sta il problema (con il suo
codice), e in fondo la sezione **Come si sistemano**, che per ogni tipo di problema dice perché conta e cosa fare. Così il PDF si può
passare a un'AI collegata (capitolo 41) o a chi fa le correzioni: ha tutto quello che serve per trovare e sistemare ogni punto.

### Checklist

- [ ] Ho fatto un controllo e non ci sono problemi seri.
- [ ] Ho aperto ogni problema da sistemare con **Apri nell'editor sul widget** e l'ho sistemato, poi ho rifatto il controllo.
- [ ] Ho provato il sito con la sola tastiera (Tab per andare avanti, Invio per aprire) e ho letto i testi alternativi delle foto
      importanti.
- [ ] La dichiarazione ha chi firma, uno stato di conformità scelto da me, un'email per le segnalazioni e i giorni per rispondere.
- [ ] L'ho riletta nell'editor e pubblicata; in fondo al sito c'è il link **Accessibilità**.
- [ ] Il controllo della settimana è acceso.

### Se qualcosa non va

| Problema | Cosa fare |
|---|---|
| "Controlla adesso" è grigio | C'è già un controllo in corso: aspetta che la barra arrivi in fondo, o premi **Riprendi** se si è fermata |
| "Hai già fatto sei controlli negli ultimi dieci minuti" | Aspetta qualche minuto e riprova |
| Un problema resta anche dopo averlo sistemato | Hai premuto **Pubblica**? Il controllo guarda le pagine pubblicate, non le bozze. Poi rifai il controllo |
| Il contrasto di un testo sopra una foto non viene controllato | Il sito controlla i colori scritti nei widget sopra un fondo di colore pieno; sopra foto e sfumature va guardato a occhio |
| La dichiarazione non si crea: "Serve un modo per segnalare un problema" | Scrivi un'email o scegli un form per le segnalazioni |
| Il link Accessibilità non compare in fondo al sito | La dichiarazione è ancora in bozza: aprila nell'editor e premi **Pubblica** |

## 65. Il sito in più lingue (dalla 3.16.0)

**A cosa serve.** Lo Studio Prova riceve clienti che non parlano italiano e vuole le pagine principali anche in inglese e in
tedesco. Con le **lingue** ogni pagina e ogni articolo può avere la sua versione in un'altra lingua, con il suo indirizzo, e chi
visita passa da una lingua all'altra con un selettore. Google capisce da solo quale versione mostrare a chi.

Cosa resta uguale: finché accendi solo l'italiano il sito è identico a prima, indirizzo per indirizzo. La lingua principale
tiene gli indirizzi di sempre (`/chi-siamo/`); ogni lingua in più li ha con la sua sigla davanti (`/en/about-us/`, la home inglese
è `/en/`, il blog `/en/blog/`). Le lingue le accende solo l'amministratore; pagine e articoli li traduce anche il redattore.

Lo trovi in **Impostazioni > Lingue**.

---

### Accendere le lingue

![Le lingue del sito](immagini/manuale-uso/3160-lingue-impostazioni.jpg)

1. Apri **Impostazioni > Lingue**.
2. In **Lingua principale** lascia **Italiano**: è la lingua in cui il sito è scritto oggi. Si sceglie una volta: quando ci sono
   già contenuti in altre lingue non si cambia più.
3. In **Lingue in più** spunta **English** e **Deutsch**. Ogni lingua è scritta nella sua lingua, con sotto il nome in italiano e
   l'indirizzo che userà.
4. Nella casella accanto scrivi l'**ordine** in cui il selettore le mostra: 1 per l'inglese, 2 per il tedesco.
5. Se vuoi il selettore in cima a ogni pagina, spunta **Mostra il selettore delle lingue sopra la testata**. Se preferisci
   metterlo tu dove vuoi, lascia la casella vuota e usa il widget **Lingue** (più avanti).
6. Premi **Salva le lingue**. In alto compare "Lingue salvate. Il sito ora è in Italiano, Inglese, Tedesco."

Al massimo otto lingue in più. **Spegnere una lingua non cancella niente**: togli la spunta e salva, le pagine tradotte restano
nel pannello e non escono più sul sito finché non la riaccendi.

![Contenuti per lingua](immagini/manuale-uso/3160-lingue-riepilogo.jpg)

Sotto, il riquadro **Contenuti per lingua** conta pagine e articoli in ogni lingua e ricorda cosa resta in una lingua sola.

### Tradurre una pagina

![Lingua e traduzioni nella scheda](immagini/manuale-uso/3160-lingue-scheda.jpg)

1. Apri **Pagine** e la pagina da tradurre, per esempio **Servizi**.
2. Nella colonna a destra trovi il riquadro **Lingua e traduzioni**. Dice la lingua della pagina e, per ogni lingua accesa, se la
   versione c'è già (con il link) o no.
3. Premi **Crea la versione in inglese**. Si apre la scheda della copia: è **in bozza**, ha lo stesso disegno dell'editor
   visuale e lo stesso indirizzo della pagina italiana.
4. Scrivi il **titolo** in inglese ("Services") e, se vuoi, l'**indirizzo** ("services"). Anche lo stesso indirizzo
   dell'italiano va bene: le due pagine stanno in lingue diverse (`/servizi/` e `/en/servizi/`).
5. Premi **Apri nell'editor visuale** e traduci i testi di ogni widget. Le foto restano quelle.
6. Quando hai finito premi **Pubblica** nella scheda. Da qui `/en/services/` è online, e la pagina italiana la indica a Google come sua
   versione inglese.

Finché la versione è in bozza, quella lingua non mostra la pagina: l'indirizzo inglese dà "Page not found", mai la pagina
in italiano. Per gli articoli è lo stesso, dalla scheda dell'articolo.

Nel riquadro puoi anche **cambiare la lingua** di un contenuto (per una pagina scritta in inglese prima di accendere le lingue) e,
in fondo, **Togli dalle traduzioni**: il contenuto resta com'è, solo non è più collegato alle altre versioni.

### Le lingue negli elenchi

![Pagine con le lingue](immagini/manuale-uso/3160-lingue-elenco.jpg)

In **Pagine** e **Articoli** sotto ogni titolo ci sono le sigle delle lingue: **chiara con il bordo** la lingua del contenuto,
**piena** una versione che c'è (premi la sigla per aprirla), **grigia** una versione che manca. La tendina **Tutte le lingue** mostra solo i contenuti in
una lingua.

### Il menu in un'altra lingua

![Il menu inglese](immagini/manuale-uso/3160-lingue-menu.jpg)

1. Apri **Editor > Menu di navigazione** e nella tendina in alto scegli **+ Crea un nuovo menu**. Chiamalo "Main menu".
2. In **Lingua del menu** scegli **Inglese**; in **Traduce il menu** scegli il menu che usi nell'header (**Principale**).
3. Aggiungi le voci, per esempio Home, About us e Blog, e premi **Salva il menu**.

Nelle pagine inglesi l'header mostra questo menu al posto del principale. Senza un menu inglese, l'header usa il principale e porta
ogni voce alla sua versione inglese, quando c'è.

### Il selettore delle lingue

![Il selettore sul sito](immagini/manuale-uso/3160-lingue-sito.jpg)

Con la casella **Mostra il selettore delle lingue sopra la testata** il sito ha una fascia sottile in cima con la lingua della
pagina: si apre e porta alla stessa pagina nell'altra lingua o, se manca, alla home di quella lingua. Le lingue sono scritte nella
loro lingua (English, Deutsch), non con le bandiere, e si usano anche con la tastiera.

Per metterlo dove vuoi c'è il widget **Lingue** (gruppo Tema, quello del logo e del menu): trascinalo nell'header fatto con l'editor, nel piede o in una
pagina. In **Contenuto** scegli **Elenco** o **Tendina** e se mostrare le sigle (EN, DE) al posto dei nomi.

### Le parole fisse del sito

![Le parole fisse](immagini/manuale-uso/3160-lingue-parole.jpg)

Il sito scrive da solo alcune parole: "Vai al contenuto", "Precedenti", "Cerca", la pagina che non c'è, i mesi delle date. In
inglese, tedesco, francese e spagnolo sono già tradotte. Per cambiarne una, o per scriverle in un'altra lingua:

1. In **Impostazioni > Lingue**, riquadro **Le parole fisse del sito**, scegli la lingua (per esempio **Inglese**).
2. La casella grigia mostra la parola di partenza. Scrivi la tua solo dove la vuoi diversa.
3. Premi **Salva le parole in Inglese**. Una casella lasciata vuota torna alla parola di partenza.

Le date seguono la lingua: "12 dicembre 2026" in italiano, "12 December 2026" in inglese, "12. Dezember 2026" in tedesco.

### Cosa fa il sito per Google

Senza che tu faccia niente: ogni pagina dice la sua lingua, indica a Google le sue versioni nelle altre lingue e quale mostrare a
chi non ha una lingua fra quelle accese (la principale); la mappa del sito elenca le versioni insieme; blog, ricerca, categorie,
feed e i widget Ultimi articoli e Griglia mostrano solo i contenuti nella lingua della pagina. Una versione in bozza non esce da
nessuna parte.

### Cosa resta in una lingua sola

Newsletter e campagne, form avanzati, email automatiche, CRM e area dei commerciali, negozio (Vetrina), addon e pannello restano
nella lingua principale. Un form messo in una pagina inglese funziona, ma i suoi messaggi li scrivi tu nel widget.

### Checklist

- [ ] In **Impostazioni > Lingue** le lingue in più sono spuntate e salvate, nell'ordine giusto.
- [ ] Le pagine principali hanno la loro versione, tradotta e **pubblicata** (sigla piena negli elenchi).
- [ ] La home e il blog hanno la loro versione in ogni lingua (altrimenti `/en/` e `/en/blog/` danno "Page not found").
- [ ] C'è un menu per ogni lingua, oppure le voci del principale hanno tutte la loro traduzione.
- [ ] Il selettore c'è: nella fascia in cima o con il widget **Lingue**.

### Se qualcosa non va

- **`/en/` dà "Page not found".** Manca la versione inglese della home, o è ancora in bozza: apri la home, **Crea la versione in
  inglese** e pubblicala.
- **Una pagina inglese ha il menu in italiano.** Fai il menu inglese (sopra) o traduci le pagine a cui portano le voci.
- **La tendina della lingua principale è grigia.** Ci sono già contenuti in altre lingue: la lingua principale non si cambia più.
- **Ho spento una lingua e le pagine sono sparite.** Sono nel pannello: riaccendi la lingua e tornano.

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
- [ ] Ho fatto il controllo di accessibilità e pubblicato la dichiarazione (capitolo 64).
- [ ] Ho fatto una copia del sito e l'ho scaricata sul mio computer.
- [ ] Ho aperto il sito dal telefono, come farebbe un cliente, e ho provato a fare quello che deve fare lui.
- [ ] Gli addon accesi (capitolo 31, manuale marketing) sono solo quelli che uso, e ognuno ha la sua checklist fatta.

## Problemi frequenti

| Problema | Cosa fare |
|---|---|
| Nella finestra Scegli dal sito non trovo la pagina | Scrivi una parte diversa del titolo (la ricerca guarda il titolo e l'indirizzo). Se l'elenco dice "ce ne sono altri", scrivi qualche lettera in più. Una pagina nel cestino non c'è: prima ripristinala. Eventi, prodotti e corsi ci sono solo se il loro addon è acceso |
| Il pulsante porta a una pagina "non trovata" | La pagina era in bozza quando l'hai scelta e poi le hai cambiato indirizzo, oppure è stata cancellata: apri il pulsante nell'editor e premi di nuovo **Scegli dal sito** |
| Ho cambiato una pagina ma sul sito non si vede | Nell'editor hai premuto Salva bozza: premi **Pubblica**. Se l'hai fatto, ricarica la pagina del sito |
| Il pannello ha i colori di prima dopo un aggiornamento | Ricarica con **Cmd + Maiusc + R** (Mac) o **Ctrl + Maiusc + R** (Windows) |
| Stamattina non è arrivata l'email "Oggi sul sito" | Quel giorno non usciva niente, o il cron non gira, o manca l'indirizzo degli avvisi (capitolo 21, manuale marketing) |
| Ho fatto il riquadro in fondo agli articoli ma sul sito non c'è | Non l'hai pubblicato (nell'editor premi **Pubblica**) o è spento: Articoli > Aggiungi sempre alla fine, **Accendi** (capitolo 16) |
| Un articolo programmato non è uscito | Controlla data e ora nella scheda; controlla che il cron giri (Log cron) |
| Ho cambiato il logo in Stile del sito ma sul sito c'è ancora quello vecchio | Il widget Logo del sito dell'header ha un'immagine sua: segui il riquadro giallo sotto Identità (capitolo 13) |
| "... pesa ..., ma il server accetta file fino a ..." | Il file supera il limite dell'hosting: in cPanel, MultiPHP INI Editor, alza upload_max_filesize e post_max_size per il dominio del sito (capitolo 22) |
| Nella dashboard non vedo più le carte del tipo di sito | Il riquadro è chiuso dopo la prima visita: fai clic su "Stai provando il sito" (capitolo 2) |
| Non trovo dove cambiare l'indirizzo del sito o la frase in fondo | Impostazioni > Sito (capitolo 15) |
| Una ricerca sul sito non trova niente | Il sito lo dice e propone una parola più corta e le pagine principali del menu. Prova con una parola sola, senza articoli |
| Le email non arrivano | Configurazione email, email di prova; guarda lo spam. Se finiscono lì: Impostazioni > Consegna delle email (capitolo 25, manuale sicurezza) |
| "Il file supera il limite di caricamento del server" | File troppo grande per l'hosting: rimpiccioliscilo o chiedi all'hosting di alzare il limite |
| Una pagina è sparita dal menu | Editor > Menu di navigazione: rimettila e premi Salva il menu |
| Un pulsante non porta da nessuna parte | Nel campo Link scrivi l'indirizzo intero (`https://...`) o la pagina con la barra davanti (`/contatti/`). Dalla 2.0.2 vanno bene anche `www.sito.it` e il solo nome della pagina |
| Ho rovinato una pagina | Editor > Revisioni: carica la versione di prima e pubblica |
| Ho rovinato lo stile del sito | Stile del sito > Cronologia, oppure Editor > Versioni |
| Un tema ha rotto il sito | Il sito torna da solo all'aspetto di base: in Editor > Temi vedi il motivo in rosso |
| Non riesco più a entrare | Link "password dimenticata"; codici di recupero; la riga di emergenza nel `config.local.php` per i casi estremi |
| Un form che dà un file: la persona dice che il file non è arrivato | Ha confermato l'email? Il file arriva dopo la conferma. Guarda in Download, **Chi l'ha ricevuto** (capitolo 22) |
| Le email partono in ritardo, a gruppi | È stato raggiunto il limite di email ogni ora o al giorno: le altre partono al giro dopo (capitolo 20, manuale marketing) |
| Un iscritto non riceve più niente | Guarda il suo stato: **rimbalzato** vuol dire che il suo indirizzo non esiste più (capitolo 20, manuale marketing) |
| Su Facebook o WhatsApp la pagina esce senza foto | Immagine social 1200 x 630 in JPG o PNG, scelta con **Scegli dai Media** (capitolo 23) |
