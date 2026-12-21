# Manuale d'uso: sicurezza, aggiornamenti e Hubble

Versione del manuale: plumeCMS 3.10.0, 11 dicembre 2026.

> **I cinque volumi del manuale d'uso.** I capitoli hanno lo stesso numero in tutti i volumi: quando un capitolo ne cita
> uno che sta in un altro volume, lo dice fra parentesi, per esempio "capitolo 25 (manuale sicurezza)".
>
> - **Manuale generale**: le funzionalità generali; capitoli 1-7, 12-17, 22, 23, 41, 45, 52-56, 62, 64 e 65, la checklist finale e i problemi frequenti.
> - **Manuale widget**: l'editor visuale e i widget; capitoli 8-11, 46-51 e 57.
> - **Manuale marketing**: newsletter, form, social e gli addon; capitoli 18-21, 31-38, 40 e 61.
> - **Manuale CRM**: contatti, trattative, attività e l'area dei commerciali; capitolo 44.
> - **Manuale sicurezza** (questo): utenti, email, sicurezza, aggiornamenti, copie, Hubble, i collegamenti con altri programmi, i moduli personalizzati, il database in sola lettura e l'accesso con l'impronta o il volto; capitoli 24-30, 39, 43, 58-60 e 63.
> - Per chi costruisce un tema c'è a parte il **manuale dei temi**.

Questo volume racconta quello che tiene il sito in piedi e al sicuro: gli utenti e i ruoli, le email del sito, il cron, la sicurezza, gli aggiornamenti, la copia del sito (anche altrove), Controlla il server, Hubble, la console per chi segue più siti, i collegamenti con altri programmi (capitolo 58), i moduli personalizzati (capitolo 59), la pagina per guardare il database in sola lettura (capitolo 60) e l'accesso con l'impronta o il volto (capitolo 63).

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
(capitolo 21, manuale marketing).
Perché arrivino (e non finiscano fra lo spam) conviene farle partire da una casella vera del tuo dominio. Si apre da
**Impostazioni > Configurazione email**.

![La configurazione email](immagini/manuale-uso/23-email.jpg)

I dati sono quelli della casella email che spedisce: li trovi nel pannello del tuo hosting (in cPanel: **Account email**,
poi **Connetti dispositivi**).

Configurazione email ha solo la posta. L'indirizzo del sito e la frase in fondo al sito stanno nella scheda accanto,
**Sito** (capitolo 15, manuale generale).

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
   il limite al giorno di Newsletter, Impostazioni, capitolo 20, manuale marketing). **Quanto sale ogni giorno**: Normale (+50% al giorno).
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
soglia: rimbalzi definitivi oltre il 2%, disiscrizioni oltre l'1%, spam oltre lo 0,2% (il capitolo 20, manuale marketing, "Il report della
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
- ogni mattina ti arrivano le email "Oggi sul sito" e "Social di oggi" (capitolo 21, manuale marketing);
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

**Di notte, dalla 3.9.0.** Il sito installa una versione nuova solo nelle tre ore che partono da **Dalle ore**: di partenza
dalle 03:00 alle 06:00. Con la 3.9.0 gli aggiornamenti automatici si accendono una volta su tutti i siti, con le 03:00, anche
dove erano spenti o spostati a un'altra ora; dopo, quello che scegli in questo riquadro resta.

Quando partono: al primo giro di controllo che cade in quelle tre ore. Il giro parte dal cron (capitolo 26), dalla prima
visita al sito o dalla dashboard. Sui server che lo permettono (LiteSpeed o PHP-FPM, i più comuni) il visitatore non aspetta
niente: la pagina gli arriva prima. Dalla dashboard, su un server che farebbe aspettare, il sito controlla solo se c'è una
versione nuova, senza installarla.

Un sito con poche visite di notte potrebbe non avere nessun giro fra le 3 e le 6. Per questo, se la versione nuova aspetta da
**tre notti**, il sito la installa al primo giro dopo, anche di giorno, e nel **Registro degli aggiornamenti automatici** la riga
comincia con **Fuori dalla notte**. **Riprova** e il comando di Hubble installano a ogni ora.

Su un sito con moduli suoi (fatti apposta per lui) di partenza non partono: nel riquadro compare **Su questo sito non parte**,
con i nomi dei moduli e il link **Guarda cosa fanno** (capitolo 59). Non partono nemmeno quando nella lista **Pacchetti** c'è
uno zip caricato a mano e non ancora applicato.

**I siti con moduli suoi (dalla 3.10.0).** Quando esce una versione nuova, in cima alla **Dashboard** compare un riquadro con il
bordo rosso, **Il sito non è aggiornato**, che non si chiude: dice che versione ha il sito, qual è quella nuova e da quanti giorni
è uscita, e perché il sito non si è aggiornato da solo. Per aggiornare:

1. premi **Scarica e prepara l'aggiornamento** nel riquadro rosso e conferma;
2. si apre **Impostazioni > Aggiornamenti** con il pacchetto nella lista: leggi il riepilogo;
3. premi **Applica ora** e aspetta: alla fine in alto c'è il numero della versione nuova e il riquadro rosso sparisce.

Se preferisci che anche questo sito si aggiorni da solo di notte, in **Impostazioni > Aggiornamenti**, riquadro **Aggiornamenti
automatici**, metti la spunta **Aggiorna da solo anche se il sito ha moduli suoi** (spenta di partenza) e premi **Salva gli
aggiornamenti automatici**. Il riquadro dice allora **Parte anche con i moduli del sito**. Un pacchetto che volesse cambiare la cartella
dei moduli non si installa da solo. Dopo ogni aggiornamento conviene guardare che le parti del sito fatte dai moduli funzionino; se una
non va, il capitolo 59 spiega come fermare un modulo e provare il sito senza di lui.

![Il riquadro Il sito non è aggiornato in cima alla dashboard](immagini/manuale-uso/3100-avviso.jpg)

Lo stesso riquadro rosso compare su ogni sito quando l'aggiornamento automatico non è riuscito a installare una versione, o quando gli
aggiornamenti automatici sono spenti. Il ponte del motore degli aggiornamenti (`moduli/plume-motore`), se è rimasto lì da una
versione vecchia, non è un modulo del sito: non ferma niente.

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

### Il pacchetto unico: solo sul sito ufficiale

Dalla 3.15.0 il **pacchetto unico** (`plumecms-<versione>-pacchetto-unico.zip`) si installa **solo sul sito ufficiale di
plumeCMS**. Porta il CMS insieme alle pagine, al menu e allo stile di quel sito: su un altro sito li sostituirebbe.

**Esempio.** Giulia gestisce il sito di Bottega Rossi e, per sbaglio, carica il pacchetto unico al posto dello zip di aggiornamento.

1. In **Impostazioni > Aggiornamenti** sceglie il file e preme **Carica**.
2. Il pannello lo rifiuta subito, con un messaggio rosso: "Questo è il pacchetto unico del sito ufficiale di plumeCMS... Non si
   installa su questo sito". Il pacchetto non entra in elenco e il sito non viene toccato.
3. Il messaggio dice cosa caricare al suo posto: **plumecms-<versione>-aggiornamento.zip**, dalla pagina Download di plumecms.it,
   oppure **Installa ora** nella dashboard.

Su un sito fino alla 3.14.0 il messaggio è più corto ("Azione sconosciuta: solo-sito-ufficiale"), ma il risultato è lo stesso: il
pacchetto non si carica.

**Checklist**
- [ ] Per aggiornare un sito qualunque: sempre lo zip di aggiornamento o Installa ora.
- [ ] Il pacchetto unico: solo sul sito ufficiale, mai sugli altri siti e mai sulla console Hubble.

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
ricerca (capitolo 23, manuale generale):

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

Accendi l'addon (capitolo 31, manuale marketing): in **Impostazioni**, subito sotto Copia del sito, compare **Copia altrove**. Aprila.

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

## 43. Hubble, la console dei siti

**A cosa serve.** Hubble è la console per chi segue più siti fatti con plumeCMS, anche su hosting diversi: appena entri, il
**Insieme** ti dice con numeri e grafici come stanno tutti i tuoi siti; nel modo **Sito** vedi per ogni sito se è aggiornato, se ci sono problemi di sicurezza, quante visite ha, come sta con i motori di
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
   collegato lo trovi anche in Insieme).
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

### I due modi della console: Insieme e Sito

Dalla 3.4.0 in alto nella console c'è un interruttore con due voci: **Insieme** e **Sito**.

- **Insieme** mostra tutti i tuoi siti in una pagina: quanti sono da sistemare, quali controlli vanno male, cosa fare per primo.
- **Sito** apre un sito alla volta: a sinistra l'elenco, a destra la sua scheda con i semafori, cosa fare e quello che è successo.

Accanto c'è **Cerca un sito o scrivi un comando...** (oppure i tasti **Ctrl** e **K**, sul Mac **Cmd** e **K**): lo trovi più sotto.

### Insieme: tutti i siti in una pagina

**Esempio.** Marco segue quattordici siti. Lunedì mattina entra nella console e legge: 12 siti, 4 da sistemare, 3 da guardare, 4 a
posto, 5 da aggiornare. Nella riga **Online** c'è un sito rosso: è il ristorante, ed è anche il primo di **Da fare adesso**.

![Hubble, Insieme: i numeri, i sei controlli, le tessere dei siti e Da fare adesso](immagini/manuale-uso/340-h-insieme.jpg)

1. **I numeri**: **Siti**, **Da sistemare** (almeno un semaforo rosso), **Da guardare** (almeno uno giallo), **A posto**, **Da
   aggiornare** e **Ultima versione ufficiale** di plumeCMS. Ogni riquadro è un link: porta all'elenco dei siti con quel filtro.
2. **I sei controlli**: Online, Certificato, Aggiornamenti, Sicurezza, Spazio, Motori. Per ognuno una barra con quanti siti sono da
   sistemare (rosso), da guardare (giallo) e a posto (verde), e i tre numeri scritti accanto. Premi una riga e vedi solo i siti con quel
   controllo rosso o giallo.
3. **I siti**: una tessera per sito con il nome, sei pallini e la versione. Prima i rossi, poi i gialli, poi i verdi. Premi una tessera
   e si apre la scheda del sito.
4. **Da fare adesso**: a destra, i siti da guardare per primi (giù, poi quelli da sistemare, poi i certificati in scadenza) e i
   promemoria arrivati. **Aggiorna a ...** c'è solo se il sito ha una versione nuova, e chiede sempre conferma.
5. **Andamento**: in fondo, chiuso. Premilo e trovi gli altri numeri (non raggiungibili, certificati entro 30 giorni, spazio, copie,
   domini) e i grafici di prima: lo stato dei siti, le versioni, online negli ultimi 30 giorni, i problemi per categoria, i certificati.

**I pallini** sono sempre nello stesso ordine: Online, Certificato, Aggiornamenti, Sicurezza, Spazio, Motori. Rosso vuol dire da
sistemare, giallo da guardare, verde a posto, tratteggiato non ancora noto (per esempio un sito che non dice ancora lo spazio). Passa con
il mouse su un pallino e leggi cosa dice; il lettore di schermo lo legge in parole.

I siti oltre i siti consentiti al tuo account non entrano nei numeri: una riga dice quanti sono e porta a **Chiedi più siti** (o **Chiedi il
rinnovo**).

### Sito: l'elenco e la scheda di un sito

![Hubble, Sito: l'elenco con i pallini a sinistra e la scheda del sito a destra, con un semaforo aperto](immagini/manuale-uso/340-h-sito.jpg)

1. Nella barra in alto premi **Sito**. A sinistra c'è l'elenco dei siti, con i sei pallini accanto al nome, dai rossi ai verdi.
2. In cima all'elenco scegli un filtro (**Tutti**, **Con un aggiornamento**, **Con problemi**, **Da sistemare**, **Da migliorare**, **Non
   raggiungibili**, **Da pulire**, **Senza copia da 14 giorni**, **Con moduli suoi**) o scrivi una parte del nome in **Cerca per nome o indirizzo** e premi **Cerca**.
   Le etichette, le caselle e i pulsanti **Aggiorna i selezionati**, **Aggiorna tutti quelli da aggiornare**, **Pulisci i selezionati** e
   **Fai una copia dei selezionati** funzionano come prima.
3. Premi il nome di un sito: a destra si apre la sua scheda, senza ricaricare la pagina. In alto l'indirizzo, la versione di plumeCMS e il
   cliente che lo vede.
4. Sotto ci sono i **sei semafori grandi**, ognuno con una riga che dice come sta. Premi un semaforo rosso o giallo: sotto si apre **Cosa fare**,
   con il motivo, cosa fare e il pulsante pronto (per esempio **Aggiorna a 2.53.0**, **Pulisci**, **Fai la copia**, **Apri il sito**).
5. **Azioni**: **Aggiorna**, **Aggiorna comunque**, **Fai la copia**, **Pulisci** (chiedono sempre conferma), **Rapporto del mese** e
   **Aggiungi una nota**.
6. **Cronologia**: quello che è successo al sito, dal più recente (aggiornamenti, copie, email non partite, accessi da indirizzi nuovi, comandi,
   note e promemoria).
7. Più sotto, in **Tutti i dettagli del sito**, trovi le sezioni di sempre: aggiornamenti, sicurezza, spazio, copie, email, accessi, note,
   promemoria, etichette, finestra di manutenzione, **Comandi diretti** (**Aggiorna ora**, **Chiedi il rapporto adesso**), clienti, scollega.

Un sito oltre i siti consentiti al tuo account resta nell'elenco con il solo nome e l'indirizzo (che si apre da lì), senza pallini, con la riga
"Oltre i siti consentiti" e il pulsante **Chiedi il rinnovo**; nella sua scheda puoi solo scollegarlo.

**Al telefono** vedi prima l'elenco; premi un sito e la scheda prende tutta la pagina, con **Torna ai siti** in cima.

### I tasti della console

Con la tastiera vai più veloce (i tasti non fanno niente mentre scrivi in un campo):

- **J** il sito dopo nell'elenco, **K** quello prima;
- da **1** a **6** apre il semaforo con quel numero (il numero è scritto nell'angolo del semaforo);
- **G** passa da Insieme a Sito e viceversa;
- **/** porta alla ricerca dei siti;
- **Ctrl** e **K** (sul Mac **Cmd** e **K**) apre la barra dei comandi.

### La barra dei comandi

![Hubble, la barra dei comandi con "aggiorna studio"](immagini/manuale-uso/340-h-comandi.jpg)

1. Premi **Ctrl** e **K** (sul Mac **Cmd** e **K**), oppure **Cerca un sito o scrivi un comando...** in alto.
2. Scrivi il nome di un sito o un comando, per esempio **aggiorna studio**, **aggiorna tutti quelli da aggiornare**, **apri il pannello di
   ferramenta**, **rapporto di officina**.
3. Con le frecce scegli una riga, con **Invio** la fai partire. **Esc** chiude.
4. I comandi che cambiano un sito (gli aggiornamenti) chiedono sempre conferma, come i pulsanti.

Nella barra ci sono solo i tuoi siti. Il cliente in sola lettura la usa per aprire i siti che segue, senza comandi.

### Checklist

- [ ] Entrando arrivo a **Insieme** e i numeri tornano con quello che so dei miei siti.
- [ ] Premendo la riga di un controllo vedo solo i siti con quel controllo rosso o giallo.
- [ ] Premendo una tessera si apre la scheda del sito.
- [ ] In **Sito**, premendo un semaforo rosso o giallo si apre **Cosa fare** con il pulsante giusto.
- [ ] Ogni aggiornamento, dalla scheda, dall'elenco o dalla barra dei comandi, mi ha chiesto conferma.
- [ ] Al telefono vedo prima l'elenco e poi la scheda con **Torna ai siti**.

### Aggiornare più siti insieme

**Esempio.** È uscita la 2.53.0 e cinque siti di Marco sono ancora alla 2.51.0 o alla 2.52.0. Invece di entrare in ognuno, li
aggiorna da **Siti** in tre clic.

![Hubble, Siti con il filtro Con un aggiornamento: tre siti selezionati e i due pulsanti](immagini/manuale-uso/43-siti.jpg)

1. Premi il filtro **Con un aggiornamento**: restano i siti con una versione nuova, ognuno con l'etichetta **Da aggiornare a ...**.
   La versione è sempre l'ultima ufficiale: in cima alla pagina (e a Insieme) una riga dice "Ultima versione ufficiale: 2.53.0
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

La casella **Forza anche i siti che rifiutano** serve per i siti che di solito dicono di no: è spiegata più sotto, in **Aggiorna comunque**.

Dopo la conferma, accanto all'elenco dei siti (al posto della scheda del sito) compare l'aggiornamento in corso:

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

### I siti con moduli personalizzati

Un modulo personalizzato è codice scritto apposta per un sito (nella cartella `moduli/` del sito, capitolo 59): non arriva con plumeCMS e
gli aggiornamenti non lo toccano. Per non rompere quello che fa, un sito con moduli suoi **non si aggiorna da solo**: l'aggiornamento
automatico della notte e **Aggiorna ora** non installano le versioni nuove, a meno che nel suo pannello sia accesa **Aggiorna da solo anche
se il sito ha moduli suoi** (capitolo 28). Dalla 3.11.0 Hubble te lo fa vedere subito, per ogni sito.

**Esempio.** Marco segue 14 siti. La ferramenta ha due moduli scritti da un altro programmatore: una vetrina e le prenotazioni, che oggi è
ferma. Esce la 3.11.0, gli altri siti si aggiornano di notte, la ferramenta no. Marco lo vede in Hubble e sa perché.

![Hubble, Sito: il filtro "Con moduli suoi", le etichette "Moduli suoi" nell'elenco e il riquadro "Moduli personalizzati" nella scheda](immagini/manuale-uso/3110-h-elenco.jpg)

1. Nella barra in alto premi **Sito**. Accanto al nome dei siti con moduli c'è l'etichetta **Moduli suoi: N** (la vedi anche sulle tessere di
   **Insieme**). Passandoci sopra con il mouse, la console spiega cosa vuol dire.
2. Fra i filtri premi **Con moduli suoi**: restano solo quei siti. L'indirizzo della pagina finisce con `?f=moduli`, quindi puoi salvarlo fra
   i preferiti.
3. Premi il nome del sito. Nella scheda, sotto i semafori, c'è il riquadro **Moduli personalizzati** con il numero: per ogni modulo il nome
   leggibile, il nome della cartella, la versione (se il modulo la dichiara) e se è **Acceso** o **Fermo**. Con più di 20 moduli la console
   ne mostra 20 e dice quanti altri ce ne sono.
4. Sotto l'elenco il riquadro dice se il sito **si aggiorna da solo** (la spunta del suo pannello è accesa) o **non si aggiorna da solo**, e
   cosa fare.

![Hubble, la scheda: il semaforo Aggiornamenti giallo con "ha moduli suoi", Cosa fare con "Apri il pannello del sito" e "Aggiorna comunque"](immagini/manuale-uso/3110-h-scheda.jpg)

Quando c'è una versione nuova e il sito non si aggiorna da solo per i moduli, il semaforo **Aggiornamenti** è giallo con la riga **Da
aggiornare a 3.11.0, ha moduli suoi**, e il sito conta fra i gialli di **Insieme**. Premi il semaforo: **Cosa fare** spiega il motivo e ha
due pulsanti.

1. Prima controlla che i moduli reggano la versione nuova: chiedi a chi li ha scritti.
2. Poi aggiorna il sito: con **Apri il pannello del sito**, in Impostazioni, Aggiornamenti (capitolo 28), oppure da qui con **Aggiorna
   comunque**, che ti chiede una seconda conferma con il rischio (sezione "Aggiornare anche chi rifiuta" qui sopra).
3. Se i moduli sono provati e vuoi che il sito si aggiorni da solo come gli altri, nel pannello del sito accendi **Aggiorna da solo anche se
   il sito ha moduli suoi**: alla notte dopo il riquadro dirà "si aggiorna da solo" e il semaforo tornerà verde.

Un sito con moduli e la spunta accesa ha l'etichetta (è un'informazione) ma niente giallo. Un sito con la versione prima della 3.11.0 non
manda l'elenco dei moduli: niente etichetta né riquadro finché non si aggiorna. Il **rapporto del mese** ha la riga **Moduli personalizzati**
nella parte degli aggiornamenti. Il cliente in sola lettura vede l'etichetta, il filtro e il riquadro dei siti che segue, senza pulsanti: gli
aggiornamenti li decide il tecnico.

Hubble non riceve mai il codice dei moduli, i percorsi del server o il contenuto dei file: solo il nome della cartella, il nome leggibile, la
versione e se il modulo è acceso.

Checklist:

- [ ] Il filtro **Con moduli suoi** mostra i siti con moduli che conosco.
- [ ] Nella scheda di ogni sito con moduli so chi li ha scritti e se reggono la versione nuova.
- [ ] I siti gialli "ha moduli suoi" li ho aggiornati dal pannello o con **Aggiorna comunque**, poi ho aperto le loro pagine importanti.

### Quanto pesano i siti e la pulizia sicura

Ogni sito dalla 2.59.0 dice a Hubble quanto pesa: il database (con il numero di tabelle e le cinque più pesanti), i file caricati, gli
aggiornamenti con snapshot e copie, i log, e quanto spazio si libererebbe con la **pulizia sicura**. Il sito rifà il conto una volta al
giorno e dopo ogni pulizia, non a ogni rapporto, così non rallenta.

**Esempio.** L'hosting di Ferramenta Colombo avvisa Marco che lo spazio sta finendo. In Hubble Marco vede che il sito può liberare circa
296 MB, quasi tutti snapshot vecchi: lo pulisce da lì, senza entrare nel pannello del sito.

Dove lo vedi:

- in **Insieme**, sotto **Andamento**, la tessera **Spazio liberabile**: quanto si libera in tutto e quanti siti hanno più di 50 MB da liberare (un clic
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
   nessuna. In Insieme, sotto **Andamento**, la tessera **Senza copia da 14 giorni** porta allo stesso elenco.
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

1. Apri la scheda del sito e scendi alla sezione **Online e certificato, velocità e dominio**.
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
In Insieme, sotto **Andamento**, la tessera **Domini in scadenza** compare quando almeno un dominio scade entro 30 giorni.

### Le email che non partono

Ogni sito dalla 2.60.0 dice quante email ha mandato negli ultimi 7 giorni e quante non sono partite, con i motivi più frequenti. Gli
indirizzi email e gli indirizzi IP non lasciano mai il sito: nei motivi diventano "[indirizzo]" e "[ip]".

1. Apri la scheda del sito e scendi alla sezione **Email**.
2. Leggi **Partite in 7 giorni**, **Non partite in 7 giorni**, i motivi (con quante volte) e quali email (form, newsletter, avvisi...).

Con almeno un'email non partita compare "N email non partite in 7 giorni" fra le cose da migliorare; con più di 10 diventa una cosa da
sistemare. Di solito si risolve nel pannello del sito, in Impostazioni > Configurazione email, con "Manda un'email di prova" (capitolo 25).

### Chi entra nel pannello dei siti

Ogni sito dalla 2.60.0 dice chi è entrato nel suo pannello negli ultimi 7 giorni, con l'indirizzo IP **accorciato** ai primi due gruppi
(per esempio "93.41.*.*"): l'indirizzo intero resta sul sito.

1. Apri la scheda del sito e scendi alla sezione **Accessi al pannello**.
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
3. Quel giorno, nel fuso orario del tuo account, il promemoria compare in cima all'elenco con il segno giallo, in **Insieme** fra le
   cose **Da fare adesso**, e ti arriva **un'email sola**.
4. Quando l'hai fatto premi **Fatto** (qui o in Insieme): sparisce dalle cose da fare e va in **Gli ultimi fatti**. Se non serve più,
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

**Guardare solo un gruppo.** In **Insieme** e in **Sito**, sopra i numeri, c'è la fila delle etichette con quanti siti hanno ognuna.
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
tema vale per tutte le pagine della console (Insieme, Sito, la scheda dei siti, il rapporto del mese, Etichette, Account) e lo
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

- [ ] con **Guarda come viene** i numeri e le scritte di Insieme si leggono bene;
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
2. Se ce ne sono altre, premi **+N altri**: si apre la scheda del sito, sull'elenco completo.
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

Dalla 3.4.0 i due pulsanti stanno in fondo alla scheda del sito, sotto **Comandi diretti**.

1. Apri la scheda del sito.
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

1. Apri la scheda del sito e premi **Rapporto del mese**.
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
- [ ] Entrando arrivo a **Insieme** e i numeri tornano con quello che vedo in **Sito** (per esempio **Da sistemare** apre lo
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

## 58. Collegare altri programmi

**A cosa serve.** Far parlare il sito con un altro programma: un'app delle prenotazioni che porta i suoi clienti fra i contatti
del sito, un gestionale che legge un contatto, un servizio che riceve un avviso quando succede qualcosa sul sito, un'altra
pagina che vuole gli stessi colori del sito. Tutto si gestisce da **Impostazioni > Collegamenti** e si controlla da
**Impostazioni > Registro delle integrazioni**. Solo l'amministratore vede queste due pagine.

**Esempio.** Studio Faro usa un'app per prenotare le visite. Ogni persona che prenota deve finire fra i contatti del sito, con
il tag "prenotazione" e, se ha spuntato la casella, iscritta alla newsletter. Lo studio crea una chiave API per l'app, la dà a
chi ha costruito l'app con l'indirizzo dell'API, e da quel momento i contatti arrivano da soli.

### Le chiavi API

Una **chiave API** è una password lunga che si dà a un programma, con solo i permessi che gli servono. Ogni programma ha la sua:
se smetti di usarne uno, revochi la sua chiave e gli altri continuano a funzionare.

![Collegamenti: la chiave appena creata e l'elenco delle chiavi](immagini/manuale-uso/360-b-chiavi.jpg)

1. Apri **Impostazioni > Collegamenti**, riquadro **Le chiavi API**.
2. In **Crea una chiave** scrivi il **Nome della chiave**: il programma che la userà, per esempio "App delle prenotazioni".
3. In **Che cosa può fare** spunta solo i permessi che servono:
   - **Contatti: scrivi**: crea e aggiorna contatti, con liste, tag e consenso alla newsletter;
   - **Contatti: leggi**: legge un contatto cercato per email;
   - **Ordini: leggi**: legge gli ordini del negozio, con l'addon Vetrina acceso (dalla 3.7.0; gli addon possono aggiungere altri
     permessi).
4. Premi **Crea la chiave**.
5. In cima compare **La chiave nuova**, che comincia con `plk_`. Fai clic nel campo per copiarla e incollala nel programma (o
   mandala a chi lo costruisce in un modo sicuro, non in un'email qualunque).

**Attenzione: la chiave si vede una volta sola.** Quando lasci la pagina non si vede più: il sito ne tiene solo un'impronta, da
cui la chiave non si ricava. Se la perdi, revocala e creane un'altra.

Nell'elenco delle chiavi vedi per ognuna i permessi, chi l'ha creata e quando, e **Ultima volta usata** con il numero di
chiamate. Una chiave che non usi da mesi è una chiave da revocare.

**Revocare una chiave.** Premi **Revoca** sulla sua riga e conferma. Da quel momento il programma che la usa riceve "chiave
revocata" e non può più fare niente; la riga resta nell'elenco, con la data della revoca.

Il sito si difende da solo: una chiave che chiede un permesso che non ha riceve un messaggio che dice quale permesso manca; più di
120 chiamate al minuto con la stessa chiave vengono fermate per un minuto; più di 30 chiamate con una chiave sbagliata dallo
stesso indirizzo lo fermano per dieci minuti.

### L'API dei contatti

Questo riquadro è per chi costruisce il collegamento: dagli questa parte del manuale insieme alla chiave.

![Gli indirizzi per chi collega un programma, con un esempio](immagini/manuale-uso/360-b-indirizzi.jpg)

L'indirizzo è `https://www.tuosito.it/api/contatti.php` (lo trovi già scritto in **Collegamenti**, riquadro **Gli indirizzi per
chi collega un programma**). La chiave va nell'intestazione `Authorization: Bearer <chiave>`.

**Creare o aggiornare un contatto** (permesso Contatti: scrivi): una chiamata POST con i dati in JSON.

```
POST /api/contatti.php
Authorization: Bearer plk_...
Content-Type: application/json

{ "email": "anna@esempio.it", "nome": "Anna", "cognome": "Rossi",
  "attributi": { "CITTA": "Bologna" },
  "liste": ["Clienti"],
  "tag_aggiungi": ["prenotazione"], "tag_togli": ["da richiamare"],
  "consenso": { "newsletter": true, "data": "2026-12-09 10:30", "fonte": "app delle prenotazioni, casella newsletter" } }
```

Le regole, in parole:

- **L'email è la chiave del contatto.** Una seconda chiamata con la stessa email aggiorna il contatto, non ne crea un altro. Il
  sito risponde 201 quando lo crea e 200 quando lo aggiorna.
- **Nome e cognome** si aggiornano solo se ci sono nella chiamata.
- **Gli attributi** sono quelli di **Newsletter > Attributi**, scritti con il loro nome. Uno che non esiste non si crea: la risposta
  ha un avviso. L'email di un contatto non si cambia da qui.
- **Il consenso alla newsletter** vuole la **fonte** (da dove arriva, in parole) e, se vuoi, la **data** in cui la persona l'ha
  dato. Con il consenso il contatto è iscritto e, se non indichi liste, entra nella lista principale. Il consenso finisce nel
  registro del consenso del contatto, con la fonte.
- **Senza consenso** il contatto entra "solo nel CRM": è fra i contatti, ma non riceve newsletter e non entra in nessuna lista.
- **Un contatto in lista nera** (si è disiscritto, o il suo indirizzo rifiuta le email) **non si riiscrive mai** da qui, nemmeno
  con il consenso: la risposta lo dice. Si può riiscrivere solo lui, dal modulo del sito.
- **Le liste** si scrivono con il numero o con il nome e valgono solo per chi è iscritto.
- **I tag aggiunti** fanno partire le automazioni con l'innesco **Riceve un tag** (capitolo 20, manuale marketing), come i tag
  messi a mano, per chi è iscritto.

La risposta è in JSON, con `ok`, l'`id` del contatto, `creato`, lo `stato`, le liste, i tag aggiunti e gli `avvisi`. Gli errori
sono in parole: chiave mancante o sbagliata (401), permesso che manca (403), email o consenso scritti male (422), dati oltre 64 KB
(413), troppe chiamate (429).

**Leggere un contatto** (permesso Contatti: leggi): `GET /api/contatti.php?email=anna@esempio.it`. La risposta ha email, nome,
cognome, stato, se è iscritto o in lista nera, la data del consenso, le liste, i tag e gli attributi. Un'email che non c'è
risponde 404.

### L'API degli ordini

Dalla 3.7.0, con l'addon **Vetrina** acceso, un altro programma (il gestionale, il programma della fattura, un'app) può leggere gli
ordini del negozio. Serve una chiave con il permesso **Ordini: leggi**.

![Gli indirizzi per chi collega un programma, con l'API degli ordini](immagini/manuale-uso/370-indirizzi.jpg)

1. Apri **Impostazioni > Collegamenti** e crea una chiave con il solo permesso **Ordini: leggi** (sezione "Le chiavi API").
2. Nel riquadro **Gli indirizzi per chi collega un programma** c'è **Ordini del negozio: leggi**, con l'indirizzo già scritto
   (`https://www.tuosito.it/api/ordini.php`) e un esempio da copiare.
3. Dai indirizzo, chiave e questa parte del manuale a chi costruisce il collegamento.

Con il negozio spento l'indirizzo non compare e chi lo chiama riceve 404, "il negozio non è acceso".

Per chi costruisce il collegamento (solo letture, `GET`, chiave in `Authorization: Bearer <chiave>`):

```
GET /api/ordini.php                         gli ordini pagati, dal più vecchio
GET /api/ordini.php?dal=2026-12-01          pagati da quel giorno
GET /api/ordini.php?dal=2026-12-08T20:45:00 pagati da quel momento (per chiedere solo i nuovi)
GET /api/ordini.php?stato=spedito           in uno stato
GET /api/ordini.php?numero=2026-0123        un ordine solo
```

- **Di partenza** dà gli ordini **pagati**: quelli con la data di pagamento, anche se poi sono stati spediti, consegnati o
  annullati. Sono in ordine di pagamento, dal più vecchio.
- **dal** e **al**: un giorno (`2026-12-01`, per **al** vale fino alle 23:59:59) o un giorno con l'ora (`2026-12-01T10:30:00`). Per
  i pagati contano sulla data di pagamento, per gli altri stati sull'ultima modifica dell'ordine. Un programma che passa ogni ora
  chiede `dal=` con la data dell'ultimo pagamento che ha già.
- **stato**: `pagati` (di partenza), `nuovo`, `pagato`, `spedito`, `consegnato`, `annullato` oppure `tutti`.
- **numero**: un ordine solo (404 se non c'è).
- **pagina** e **per_pagina** (da 1 a 100, di partenza 50). La risposta dice `totale` e `pagine`.

Ogni ordine ha esattamente gli stessi campi dei webhook degli ordini (capitolo 35, manuale marketing): numero, stato, data,
data di pagamento, email, nome, telefono, privato o azienda con i dati per la fattura, consegna, pagamento, righe (codice,
nome, variante, quantità, prezzo) e totali in centesimi. Mai l'indirizzo IP del cliente o i dati interni del pagamento.
Parametri scritti male ricevono 422 con il motivo in parole; ogni chiamata, riuscita o rifiutata, è nel **Registro delle
integrazioni** (canale `api:ordini`).

### Avvisa altri programmi

Dalla 3.7.0 il sito può **avvisare da solo** un altro programma quando succede qualcosa, invece di aspettare che il programma
chieda. Oggi l'avviso c'è per i **corsi completati** (addon Corsi online); gli avvisi degli ordini del negozio si scelgono nelle
Impostazioni del negozio (capitolo 35, manuale marketing).

![Avvisa altri programmi: un indirizzo, i suoi eventi e il segreto appena creato](immagini/manuale-uso/370-avvisi.jpg)

1. Apri **Impostazioni > Collegamenti**, riquadro **Avvisa altri programmi**.
2. In **Aggiungi un indirizzo** scrivi l'**Indirizzo del programma che riceve** (te lo dà chi lo costruisce; deve cominciare con
   `https://`, mai un indirizzo della rete interna).
3. In **Quali avvisi mandare** lascia spuntato **Una persona completa un corso** (`corso.completato`).
4. Premi **Aggiungi l'indirizzo**.
5. In cima compare **Il segreto per firmare gli avvisi**: copialo adesso e dallo al programma che riceve. Ricaricando la pagina non
   si vede più.
6. Premi **Manda una prova**: arriva un esempio con dati inventati. Com'è andata lo vedi nel **Registro delle integrazioni**
   (canale `webhook:avvisi`).

Sulla riga di ogni indirizzo: le spunte degli eventi con **Salva gli eventi**, **Rigenera il segreto** (il vecchio smette subito
di valere: va cambiato anche nel programma che riceve) e **Togli**. Fino a cinque indirizzi.

Se il programma non risponde, il sito riprova da solo come per tutti gli avvisi (dopo 1, 5, 15 e 60 minuti, poi dopo 6 e 24 ore),
sempre con lo stesso identificativo `X-Plume-Id`. L'avviso di un corso parte **una volta sola** per persona e corso: se la persona
toglie una spunta e rifinisce il corso, non riparte.

Per chi costruisce il programma che riceve: un POST JSON con le intestazioni `X-Plume-Evento` (`corso.completato`), `X-Plume-Id`
(`corso-<corso>-<membro>`), `X-Plume-Tempo` e `X-Plume-Firma` (`sha256=` e l'HMAC SHA-256, con il segreto, di tempo, punto e
corpo; un tempo più vecchio di 5 minuti si scarta). Il corpo:

```
{ "evento": "corso.completato",
  "corso": { "id": 3, "titolo": "Fotografia per cominciare", "slug": "fotografia-per-cominciare", "tag": "fotografia base finita" },
  "persona": { "email": "anna@esempio.it", "nome": "Anna Rossi", "membro_id": 12, "contatto_id": 40 },
  "certificato": { "codice": "AB12-CD34-EF56", "data": "2026-12-10T15:20:00+01:00",
                   "verifica": "https://www.tuosito.it/certificato/AB12-CD34-EF56/" },
  "completato_il": "2026-12-10T15:20:00+01:00" }
```

`contatto_id` è vuoto (`null`) se la persona non è fra i contatti. L'indirizzo di **verifica** apre il certificato a chiunque lo
abbia: il programma che riceve può controllarlo.

### Il registro delle integrazioni

Qui vedi tutto quello che passa fra il sito e gli altri programmi, negli ultimi 90 giorni: dopo si cancella da solo.

![Il registro delle integrazioni con un invio da riprovare](immagini/manuale-uso/360-b-registro.jpg)

1. Apri **Impostazioni > Registro delle integrazioni**.
2. In alto, **Invii non ancora arrivati**: gli avvisi che il sito ha mandato a un altro programma e che non sono arrivati.
3. Sotto, il **Registro**: ogni riga ha la data, il **Verso** (Ricevuta = una chiamata arrivata con una chiave; Inviato = un
   avviso partito dal sito), il **Canale** (per esempio `api:contatti`), l'**Esito** (Riuscito, Errore, Rifiutato) e il
   **Motivo** in parole, con la chiave usata.
4. Con i filtri **Verso**, **Esito**, **Canale** e **Periodo** trovi in fretta quello che cerchi: per esempio Esito "Rifiutato"
   per vedere chi ha provato con una chiave sbagliata.

Nel registro non ci sono mai le chiavi, le password o i segreti; le email sono scritte a metà (`a***@esempio.it`).

**Gli avvisi che il sito manda (webhook).** Alcune funzioni (per esempio gli addon che vendono) mandano un avviso firmato a un
altro programma quando succede qualcosa. Se il programma non risponde o risponde con un errore, il sito riprova da solo dopo 1, 5,
15 e 60 minuti, poi dopo 6 e 24 ore. Dopo l'ultimo tentativo l'invio resta "Non riuscito": quando il programma è di nuovo a
posto, premi **Riprova** sulla sua riga e il sito lo manda subito, con l'esito in parole. Gli avvisi partono solo verso indirizzi
`https://` pubblici, mai verso la rete interna del server.

Chi riceve gli avvisi controlla che arrivino davvero dal sito con la firma (`X-Plume-Firma`): le istruzioni per chi costruisce il
programma che riceve sono nel documento tecnico del protocollo, da chiedere a chi segue il sito.

### Il foglio dei colori del sito

Un'altra pagina o un'app può usare gli stessi colori, caratteri e raggi del sito, sempre aggiornati, senza copiarli a mano.

1. In **Collegamenti**, riquadro **Il foglio dei colori del sito**, copia l'indirizzo: `https://www.tuosito.it/tema/colori.css`.
2. Chi costruisce l'altra pagina lo collega con `<link rel="stylesheet" href="https://www.tuosito.it/tema/colori.css">` e usa le
   variabili, per esempio `background: var(--plume-colore-primario)`.
3. Quando cambi un colore in **Stile del sito** o cambi tema, il foglio cambia subito; chi lo usa lo vede entro qualche minuto.

Le variabili, sempre con questi nomi:

| Variabile | Che cosa è |
|---|---|
| `--plume-colore-primario`, `-secondario`, `-testo`, `-accento`, `-sfondo` | i cinque colori di Stile del sito |
| `--plume-colore-sfondo-2`, `-testo-2`, `-testo-3`, `-bordo` e gli altri tuoi colori | i colori personalizzati, con il loro nome |
| `--plume-font-primario`, `-secondario`, `-testo`, `-accento` (e `-peso`, se scelto) | i caratteri |
| `--plume-raggio-pulsanti`, `--plume-raggio-immagini`, `--plume-raggio-campi` | gli angoli arrotondati |
| `--plume-larghezza` | la larghezza massima del contenuto |

Il riquadro in **Collegamenti** mostra ogni variabile con il suo valore di adesso. Il foglio non chiede la chiave: sono i colori
che il sito mostra a tutti.

**Cosa non c'è ancora.** L'API scrive e legge un contatto alla volta (niente elenchi interi di contatti); l'API degli ordini legge
soltanto (gli ordini si cambiano dal pannello); le chiavi non scadono da sole (si revocano a mano).

**Checklist**

- [ ] Ho creato una chiave per ogni programma, con solo i permessi che servono, e l'ho copiata subito.
- [ ] Chi costruisce il collegamento ha l'indirizzo dell'API, la chiave (data in modo sicuro) e questo capitolo.
- [ ] Una chiamata di prova con un contatto finto risponde 201, e il contatto compare in **Newsletter > Contatti** con i suoi tag.
- [ ] Un contatto mandato senza consenso è "solo nel CRM" e non riceve la newsletter.
- [ ] Nel **Registro delle integrazioni** vedo le chiamate con esito Riuscito, e **Ultima volta usata** della chiave è aggiornata.
- [ ] Ho revocato le chiavi dei programmi che non uso più.
- [ ] Se il sito manda avvisi a un programma, nel registro non restano invii "Non riuscito"; quelli fermi li ho riprovati.
- [ ] (Se serve) l'altra pagina usa `/tema/colori.css` e cambia colore quando cambio Stile del sito.
- [ ] (3.7.0, se c'è il negozio) la chiave del gestionale ha solo **Ordini: leggi** e una chiamata a `/api/ordini.php` dà gli ordini pagati.
- [ ] (3.7.0, se ci sono i corsi) in **Avvisa altri programmi** il segreto è copiato nel programma che riceve e **Manda una prova** è arrivata.

---

## 59. Moduli personalizzati

**A cosa serve.** Un **modulo personalizzato** è codice scritto apposta per un sito, da chi lo ha costruito: una pagina speciale,
un widget che hanno solo loro, un collegamento a un programma dell'azienda. Sta nella cartella `moduli/` del sito, non arriva con
plumeCMS e gli aggiornamenti non lo toccano. Dalla 3.9.0 il pannello ti dice se ce ne sono, cosa fanno e ti fa provare il sito senza di loro.

Se il sito non ha moduli personalizzati, in questo capitolo non c'è niente da fare: la voce del menu e il riquadro non compaiono.

### Come sai che ci sono

- in **Impostazioni** compare la voce **Moduli personalizzati**;
- in **Dashboard** compare il riquadro **Moduli personalizzati**, con il nome di ogni modulo, **Acceso** o **Fermo** e in breve
  quello che fa (per esempio "1 widget, 2 agganci al sito, 1 tabella");
- in **Impostazioni > Aggiornamenti** il riquadro degli aggiornamenti automatici dice quali moduli li fermano;
- quando esce una versione nuova, in cima alla dashboard il riquadro rosso **Il sito non è aggiornato** (capitolo 28).

![Il riquadro Moduli personalizzati della dashboard](immagini/manuale-uso/390-riquadro.jpg)

### Cosa fa un modulo

1. apri **Impostazioni > Moduli personalizzati**: c'è una carta per ogni modulo;
2. premi **Cosa fa**: si apre la scheda del modulo, divisa in riquadri.

![Impostazioni > Moduli personalizzati: una carta per ogni modulo](immagini/manuale-uso/390-elenco.jpg)

![La scheda del modulo: il riquadro in alto, con Ferma](immagini/manuale-uso/390-scheda.jpg)

- **Il riquadro in alto**: il nome, la descrizione scritta da chi lo ha fatto, la cartella, la versione, chi lo ha scritto, quanti file
  ha e quando sono cambiati l'ultima volta. Se la descrizione manca, il pannello lo dice: tutto il resto lo legge dai file.
- **Dove entra in gioco**: le parti del sito dove il modulo lavora, dette in parole (per esempio "Aggiunge script in fondo a ogni
  pagina del sito", "Fa qualcosa quando qualcuno compila un form"), i suoi widget, le pagine e le voci del pannello, i tipi di contenuto,
  i lavori programmati, le impostazioni. Sotto, **Dove sono usati i suoi widget**: le pagine, gli articoli e i modelli (header, footer,
  popup) che li contengono, con il link all'editor.

  ![Dove entra in gioco](immagini/manuale-uso/390-dove.jpg)
- **Da cosa dipende**: quello che il modulo dice di richiedere, le parti del CMS che usa (se una non c'è più, lo dice in neretto: il
  modulo potrebbe non funzionare), gli addon (e se sono spenti), le estensioni di PHP, i siti esterni che nomina, le impostazioni che legge.
- **I suoi dati**: le tabelle sue nel database, con quante righe hanno.
- **Ultimi errori**: gli ultimi errori di PHP che vengono dai file del modulo. Se il sito dà un errore e qui ce n'è uno, la causa è
  quasi sempre questo modulo.

### Fermare un modulo per provare il sito senza di lui

Quando qualcosa nel sito non va e non sai da dove viene:

1. nella scheda del modulo, o nella sua carta, premi **Ferma**;
2. conferma nella finestra: in alto compare "Il modulo ... è fermo" e lo stato diventa **Fermo**;
3. apri il sito in un'altra scheda del browser e guarda: il sito si vede **senza** il modulo (i suoi widget spariscono dalle pagine, le
   sue aggiunte non ci sono più);
4. se il problema è sparito, era il modulo: lascialo fermo e scrivi a chi lo ha fatto;
5. per rimetterlo com'era, premi **Riaccendi**.

Fermare un modulo non cancella niente: i suoi file e i suoi dati restano. Con il modulo fermo la scheda si legge dai file, senza farlo girare.

### Eliminare un modulo

Elimina toglie il modulo dalla cartella `moduli/`. Prima di farlo il pannello ne fa una **copia zip**: niente si perde. Le tabelle del
modulo nel database restano.

![Il riquadro Elimina il modulo](immagini/manuale-uso/390-elimina.jpg)

1. in fondo alla scheda del modulo c'è il riquadro rosso **Elimina il modulo**;
2. in **Scrivi il nome del modulo** scrivi il nome che vedi lì sopra, in neretto (è il nome della cartella);
3. in **La tua password** scrivi la password con cui entri nel pannello;
4. premi **Elimina il modulo** e conferma nella finestra rossa;
5. torni all'elenco con il messaggio verde, che dice il nome della copia.

Se il nome o la password sono sbagliati, il modulo resta e un messaggio rosso dice cosa correggere.

### Le copie dei moduli eliminati

In fondo a **Impostazioni > Moduli personalizzati** c'è **Moduli eliminati**, con una riga per ogni copia:

- **Scarica** salva lo zip sul tuo computer, per darlo a chi ha fatto il modulo;
- **Rimetti** riporta il modulo nella cartella. Torna **fermo**: guardi la scheda e, se va bene, premi **Riaccendi**.

Le copie stanno in una cartella del sito che dal web non si apre.

### Checklist

- [ ] So se il sito ha moduli personalizzati (voce in Impostazioni, riquadro in dashboard).
- [ ] Ho letto la scheda di ogni modulo: cosa fa, dove entra in gioco, da cosa dipende.
- [ ] Davanti a un problema, ho provato a fermare il modulo e a guardare il sito.
- [ ] Prima di eliminare un modulo so che resta una copia zip e che le tabelle restano.

## 60. Guardare il database in sola lettura

**A cosa serve.** Tutto quello che il sito sa (pagine, articoli, contatti, ordini, impostazioni) sta nel **database**. Dalla 3.11.0 in
**Impostazioni > Database (sola lettura)** l'amministratore può guardarci dentro scrivendo una **query SQL**, la domanda che il database
capisce, senza programmi esterni. Serve quando chi ti segue il sito ti chiede "quante righe ci sono in quella tabella?" o "che valore ha
quell'impostazione?", o quando vuoi controllare un dato senza aprire pagina per pagina.

> **Serve a guardare, non a cambiare.** La pagina non cambia niente: una query che scrive, cancella o blocca viene rifiutata prima di
> partire, e ogni query gira in una transazione di sola lettura, al massimo per 5 secondi. Ma i risultati possono contenere **dati delle
> persone** (nomi, email, telefoni): non condividerli, non mandarli per email, non lasciare il CSV sul desktop. Ogni query resta nel
> registro di Sicurezza con il tuo nome.

La pagina c'è solo per l'**amministratore**: il redattore e gli altri ruoli non vedono la voce nel menu e, se aprono l'indirizzo, la
pagina risponde che non è per loro.

### Aprire il database

![Prima di aprire il database si conferma la password](immagini/manuale-uso/3110-s-conferma.jpg)

1. apri **Impostazioni > Database (sola lettura)**;
2. leggi il riquadro giallo **Serve a guardare, non a cambiare**;
3. in **La tua password** scrivi la password con cui entri nel pannello;
4. premi **Apri il database**.

La conferma vale **15 minuti**: se qualcuno trova il pannello aperto sul tuo computer, dopo un quarto d'ora non può leggere i dati senza
la tua password. Dopo **5 password sbagliate** la pagina resta chiusa per 15 minuti (il resto del pannello e l'accesso continuano a
funzionare) e l'avviso arriva in Sicurezza.

### Scrivere una query

![La pagina aperta: la query a sinistra, le tabelle a destra](immagini/manuale-uso/3110-s-pagina.jpg)

1. nel riquadro grande scrivi la query, per esempio `SELECT status, COUNT(*) AS quante FROM cms_pages GROUP BY status`
   (al posto di `cms_` va il prefisso delle tabelle del tuo sito: lo vedi nell'elenco a destra);
2. se non sai da dove partire, a destra c'è **Le tabelle del sito**: un clic sul nome di una tabella scrive per te
   `SELECT * FROM <tabella> LIMIT 50`, le prime 50 righe;
3. sotto il riquadro, **Esempi di query** ne mostra alcune da copiare;
4. premi **Esegui la query**.

Si possono usare solo le query che leggono: **SELECT**, **SHOW**, **DESCRIBE** (o **DESC**), **EXPLAIN** e **WITH**. Una query alla volta.

### Leggere il risultato

![Il risultato: righe, tempo e la tabella che scorre dentro il suo riquadro](immagini/manuale-uso/3110-s-risultato.jpg)

- sopra la tabella c'è quante righe sono uscite e in quanti millisecondi;
- si vedono al massimo **500 righe**: se ce ne sono di più la pagina lo dice (aggiungi un `WHERE` o un `LIMIT` per restringere);
- una cella lunga si vede fino a **300 caratteri**, poi è tagliata con i puntini;
- le colonne con **password, impronte, token, chiavi e codici segreti** compaiono come `••••`: il valore vero non esce mai, né a
  schermo né nel CSV. Se la query nomina una di quelle colonne (anche con un altro nome, `AS ...`), tutte le colonne del risultato
  escono come `••••` e la pagina dice perché;
- al telefono la tabella scorre di lato dentro il suo riquadro: la pagina resta ferma.

### Scaricare il risultato

1. scrivi la query (o lasciala com'è dopo averla eseguita);
2. premi **Scarica il risultato in CSV**.

Il file `query-<data>-<ora>.csv` si apre con un foglio di calcolo: colonne separate dal punto e virgola, accenti giusti. Ha gli stessi
limiti e le stesse maschere della pagina. Il CSV è una copia dei dati: tienilo solo il tempo che ti serve e poi cancellalo.

### Le query recenti

Sotto le tabelle, **Le tue query recenti** tiene le ultime 10 che hai eseguito: un clic la rimette nel riquadro. Le vedi solo tu.

### Quando una query viene rifiutata

![Una query che cancella viene rifiutata prima di partire](immagini/manuale-uso/3110-s-rifiutata.jpg)

Il messaggio rosso dice in parole perché. Succede quando la query:

- comincia con una parola che cambia i dati (`DELETE`, `UPDATE`, `INSERT`, `DROP`, `ALTER`, `CREATE`, `TRUNCATE`...);
- ne contiene più di una, separate dal punto e virgola;
- prova a scrivere un file (`INTO OUTFILE`), a leggere un file del server (`LOAD_FILE`), a bloccare righe (`FOR UPDATE`) o ad aspettare
  (`SLEEP`, `BENCHMARK`);
- dura più di 5 secondi: restringila con un `WHERE` o un `LIMIT`.

Se la query ha un errore (una tabella o una colonna che non esiste, una parola sbagliata), il messaggio lo dice senza mostrare percorsi
del server. Dopo **60 query in un minuto** la pagina chiede di aspettare un momento.

### Il registro

![Il registro di Sicurezza con le query eseguite e rifiutate](immagini/manuale-uso/3110-s-registro.jpg)

Ogni query, anche quelle rifiutate, va in **Sicurezza > Registro** con l'evento **Database in sola lettura**: chi, quando, la query
(fino a 1000 caratteri), com'è andata e quante righe sono uscite. Così sai sempre chi ha guardato cosa.

### Chiudere

Nel riquadro **Accesso al database** vedi quanti minuti restano. Quando hai finito premi **Chiudi adesso**: per riaprire serve di nuovo
la password.

### Checklist

- [ ] So che la pagina serve a guardare e che non può cambiare niente.
- [ ] Ho confermato la password e so che la conferma dura 15 minuti.
- [ ] So aprire le prime 50 righe di una tabella con un clic.
- [ ] So che password, token e chiavi compaiono come `••••`, anche nel CSV.
- [ ] Non condivido risultati o CSV con dati delle persone e cancello il CSV quando non serve più.
- [ ] Quando ho finito premo **Chiudi adesso**.

## 63. Entrare con l'impronta o il volto

**A cosa serve.** Dalla 3.16.0 nel pannello (e nell'area dei commerciali del CRM) si può entrare **senza nome utente e senza password**:
basta l'impronta, il volto o il PIN del telefono o del computer, gli stessi che usi per sbloccarlo. Il telefono custodisce una chiave che
vale solo per il tuo sito: non si può indovinare, non si può rubare con una pagina falsa e non serve ricordarla. Sui telefoni e nei
browser questo sistema si chiama **passkey**: con questo nome lo trovi nelle impostazioni del dispositivo.

> **Vale anche come secondo fattore.** Se hai acceso il codice dell'app di autenticazione (capitolo 27), entrando con l'impronta il codice
> non serve: l'impronta, il volto o il PIN sono già la seconda prova. Il nome utente e la password restano e funzionano come sempre: se
> perdi il telefono entri con quelli.

**Dove funziona.** Solo quando il sito si apre in **https** (o, per le prove, da `localhost`) e dallo **stesso indirizzo** scritto in
Impostazioni > Indirizzo del sito. Da un indirizzo numerico (per esempio `http://192.168.1.10`) o in http il pulsante non compare e in Il
mio accesso un riquadro dice perché. Sul server serve l'estensione OpenSSL di PHP, che hanno quasi tutti gli hosting: senza, la funzione
non viene offerta. Il CMS installato in una cartella (`https://bottega-rossi.it/sito/`) va benissimo: la passkey vale per il dominio.

### L'invito dopo l'accesso

![L'invito che compare dopo l'accesso con la password](immagini/manuale-uso/3160-pass-invito.jpg)

Quando entri con nome e password da un telefono o un computer che ha l'impronta, il volto o un PIN, in cima alla pagina compare
**Vuoi entrare con l'impronta la prossima volta?**:

1. **Sì, configurala** porta a Il mio accesso, al riquadro giusto;
2. **No, grazie** non la propone più (il pannello se lo ricorda per te);
3. la **×** la chiude solo per questa volta.

L'invito non compare se hai già almeno un dispositivo, o dove le passkey non funzionano.

### Aggiungere un dispositivo

![Il riquadro "Entra con l'impronta o il volto" in Il mio accesso](immagini/manuale-uso/3160-pass-riquadro.jpg)

Dal telefono o dal computer che vuoi usare:

1. entra nel pannello con nome e password e apri **Il mio accesso** (in basso nel menu, o dall'invito);
2. scendi al riquadro **Entra con l'impronta o il volto**;
3. in **Come lo chiami** scrivi un nome che riconosci, per esempio "Telefono di Marco";
4. in **La tua password (per conferma)** scrivi la password con cui sei entrato: senza, nessuno può aggiungere un dispositivo dal tuo
   pannello lasciato aperto;
5. premi **Aggiungi questo dispositivo**;
6. il telefono o il computer chiede l'impronta, il volto o il PIN: dalla;
7. la pagina si ricarica e il dispositivo compare nell'elenco.

Puoi aggiungere più dispositivi (fino a 20): il telefono, il computer dell'ufficio, quello di casa. Se un messaggio rosso dice che il
dispositivo è **già registrato**, è già nell'elenco con un altro nome. Se la password è sbagliata il messaggio lo dice e non succede
niente; dopo 10 tentativi sbagliati la pagina chiede di aspettare un quarto d'ora.

### L'elenco dei dispositivi

![L'elenco con due dispositivi e Rinomina aperto](immagini/manuale-uso/3160-pass-elenco.jpg)

Per ogni dispositivo vedi il nome, quando l'hai aggiunto e l'**ultimo accesso**. Un dispositivo aggiunto dall'area dei commerciali ha
accanto "(dall'area del CRM)".

- **Rinomina**: si apre un campo, scrivi il nome nuovo e premi **Salva il nome**;
- **Togli**: chiede conferma; da quel dispositivo non entri più con l'impronta (con nome e password sì). Toglilo **subito** se perdi il
  telefono o se lo vendi.

### Entrare

![La pagina di accesso con il pulsante "Entra con l'impronta o il volto"](immagini/manuale-uso/3160-pass-accesso.jpg)

1. apri la pagina di accesso del pannello;
2. sotto il modulo di sempre, dopo la riga **oppure**, premi **Entra con l'impronta o il volto**;
3. il dispositivo chiede l'impronta, il volto o il PIN e, se ne hai più d'una per quel sito, quale passkey usare;
4. sei dentro, senza scrivere niente.

Il pulsante compare quando sul sito c'è almeno un dispositivo registrato e il browser sa usare le passkey. Valgono le stesse regole
dell'accesso con la password: gli indirizzi consentiti di Sicurezza, il blocco dopo troppi tentativi sbagliati dallo stesso indirizzo,
l'avviso per email degli accessi. Nel **registro** di Sicurezza l'accesso compare come "con impronta o volto" seguito dal nome del
dispositivo.

### L'area dei commerciali

![La pagina di accesso dell'area dei commerciali, al telefono](immagini/manuale-uso/3160-pass-crm.jpg)

Nell'area dei commerciali (`/crm/`, capitolo 44, manuale CRM) funziona allo stesso modo: in **Il mio accesso** dell'area c'è lo stesso
riquadro per aggiungere il telefono, e nella pagina **Entra nel CRM** c'è il pulsante. Un commerciale che entra con l'impronta entra solo
nell'area, come con la password; l'amministratore che entra nell'area con la sua passkey resta fuori dal pannello finché non entra anche
lì. Una passkey aggiunta nell'area vale anche per il pannello e viceversa: è la stessa persona.

### Per l'amministratore: Utenti

![La colonna "Impronta o volto" in Utenti](immagini/manuale-uso/3160-pass-utenti.jpg)

In **Utenti** la colonna **Impronta o volto** dice quanti dispositivi ha ogni persona. Se qualcuno perde il telefono e non riesce a
entrare per toglierlo da solo:

1. apri **Utenti**;
2. nella riga della persona premi **togli** nella colonna **Impronta o volto**;
3. conferma con **Togli i dispositivi**.

Tutti i suoi dispositivi smettono di funzionare; il nome utente e la password restano. Quando elimini un utente, le sue passkey si tolgono
con lui.

### Quando l'accesso viene rifiutato

Il messaggio dice di entrare con nome e password. Succede quando:

- il dispositivo è stato tolto (da te o dall'amministratore), o l'utente non c'è più;
- hai annullato la richiesta del telefono, o è passato troppo tempo (la richiesta vale 2 minuti): premi di nuovo il pulsante;
- il telefono risulta **copiato**: ogni passkey conta le volte che è stata usata e il numero non può tornare indietro. Se succede, il
  pannello rifiuta, lo scrive nel registro come **Impronta o volto: possibile copia del dispositivo** e manda l'avviso di sicurezza. In
  quel caso togli il dispositivo e aggiungilo di nuovo;
- troppi tentativi sbagliati dallo stesso indirizzo: aspetta 10 minuti.

### Checklist

- [ ] Il sito si apre in https dallo stesso indirizzo scritto in Impostazioni > Indirizzo del sito.
- [ ] Ho aggiunto il telefono (e il computer, se lo uso) con un nome che riconosco.
- [ ] So che nome utente e password restano e funzionano anche senza il telefono.
- [ ] So che l'impronta vale anche come secondo fattore.
- [ ] Se perdo un dispositivo lo tolgo subito da Il mio accesso, o lo fa l'amministratore da Utenti.
- [ ] Nel registro di Sicurezza vedo gli accessi "con impronta o volto" e il nome del dispositivo.
