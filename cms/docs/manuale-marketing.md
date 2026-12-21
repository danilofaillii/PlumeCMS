# Manuale d'uso: newsletter, marketing e addon

Versione del manuale: plumeCMS 3.3.0, 7 dicembre 2026.

> **I cinque volumi del manuale d'uso.** I capitoli hanno lo stesso numero in tutti i volumi: quando un capitolo ne cita
> uno che sta in un altro volume, lo dice fra parentesi, per esempio "capitolo 25 (manuale sicurezza)".
>
> - **Manuale generale**: le funzionalità generali; capitoli 1-7, 12-17, 22, 23, 41, 45, 52-56, 62, 64 e 65, la checklist finale e i problemi frequenti.
> - **Manuale widget**: l'editor visuale e i widget; capitoli 8-11, 46-51 e 57.
> - **Manuale marketing** (questo): newsletter, form, social e gli addon; capitoli 18-21, 31-38, 40 e 61.
> - **Manuale CRM**: contatti, trattative, attività e l'area dei commerciali; capitolo 44.
> - **Manuale sicurezza**: utenti, email, sicurezza, aggiornamenti, copie, Hubble, i collegamenti con altri programmi, i moduli personalizzati, il database in sola lettura e l'accesso con l'impronta o il volto; capitoli 24-30, 39, 43, 58-60 e 63.
> - Per chi costruisce un tema c'è a parte il **manuale dei temi**.

Questo volume racconta come raccogliere e tenere i contatti: form, popup, newsletter, social (capitoli 18-21), e gli addon, le funzioni in più che accendi solo se ti servono (capitoli 31-38, 40 e 61). Il CRM ha un volume suo, il manuale CRM.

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
   pagina in cui va chi ha compilato il form (per esempio i Servizi). Con la spunta **Apri «Continua» in una nuova scheda** la
   pagina si apre in una scheda nuova e il ringraziamento resta aperto.

Più sotto, **Messaggi d'errore**: puoi riscrivere quello di un campo obbligatorio rimasto vuoto (`{campo}` diventa il nome
del campo), quello di un'email scritta male e quello di quando qualcosa non va. Vuoti, restano i messaggi di sempre.

### A chi arriva l'avviso

![Passo 3: a chi arriva l'avviso](immagini/manuale-uso/17-avviso.jpg)

1. **Avvisami via email a ogni compilazione**: con la spunta, a ogni form compilato parte un'email con tutto quello che
   la persona ha scritto.
2. **Manda l'avviso a**: gli indirizzi che la ricevono, separati da una virgola o uno per riga, al massimo cinque. Le
   candidature possono andare a chi si occupa del personale, i preventivi all'ufficio commerciale. Se lo lasci vuoto,
   l'avviso va all'indirizzo degli avvisi del sito (**Impostazioni > Posta in uscita**, capitolo 25, manuale sicurezza): sotto la casella
   c'è scritto quale.

Ogni indirizzo riceve la sua email. Se ne scrivi uno sbagliato, il form non si salva e il pannello ti dice quale.
Nell'avviso **Rispondi** scrive a chi ha compilato. Per questo, dalla 2.31.0, l'avviso non ha il pulsante **Apri nel pannello**
né l'indirizzo del pannello: se rispondi, la persona non li riceve citati sotto la tua risposta. Lo rimetti in **Impostazioni >
Configurazione email**, riquadro **Gli avvisi che ricevi** (capitolo 25, manuale sicurezza). Nel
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

Prima carica il file in **Download** con la spunta **Riservato** (capitolo 22, manuale generale). Poi crea il form (qui un form di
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
- [ ] Le email partono (capitolo 25, manuale sicurezza), se voglio l'avviso a ogni compilazione.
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
   Media** accanto alla casella **Immagine** e scegli la foto (capitolo 7, manuale generale).
   Il link del pulsante si sceglie con **Scegli dal sito**. Con il link **#chiudi** il pulsante chiude il popup, come la X.
   Sotto il link, **Apri in una nuova scheda**: il pulsante apre la pagina in una scheda nuova e il sito resta dov'era.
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
partono dal tuo server, a giri, grazie al cron (capitolo 26, manuale sicurezza).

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
sola; se la chiudi, il cron (capitolo 26, manuale sicurezza) finisce il lavoro e il resoconto lo trovi in **Importa contatti > Importazioni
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
non ce l'ha**. Anche **Esporta i contatti** ha le colonne del CRM. L'esempio completo è nel capitolo 44 (manuale CRM).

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
**Anteprima e prova** e **Programma**. Il **Mittente** è già a posto con l'indirizzo predefinito (capitolo 25, manuale sicurezza, "Le email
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
   finestra dei Media (capitolo 7, manuale generale). **Scegli dal sito**, nella barra e accanto al link del pulsante, scrive l'indirizzo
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

1. **Invia subito**: parte entro 5 minuti, al giro dopo del cron (capitolo 26, manuale sicurezza).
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
  apre o clicca una campagna, non apre niente da tanti giorni, si disiscrive, compie l'anniversario di una data, paga un
  ordine del negozio, se la Vetrina è accesa (capitolo 35), oppure la aggiungi tu a mano). Basta uno degli inneschi;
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
risponde (capitolo 44, manuale CRM, "Sequenze").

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

- [ ] Le email partono (capitolo 25, manuale sicurezza) e il cron è attivo (capitolo 26, manuale sicurezza).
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

**Esempio.** L'articolo "Chiusi per ferie" del capitolo 4 (manuale generale) deve arrivare su LinkedIn, Facebook, Instagram e WhatsApp, e
il giorno dopo serve un promemoria.

### Una volta: le impostazioni

![Social, Impostazioni](immagini/manuale-uso/19s-impostazioni.jpg)

1. **Le email del mattino**: "Oggi sul sito" (i contenuti che escono oggi) e "Social di oggi" (i testi del calendario).
   Arrivano all'indirizzo degli avvisi di Impostazioni > Configurazione email (capitolo 25, manuale sicurezza).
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

Il giorno in cui esce un articolo, al giro del mattino del cron (capitolo 26, manuale sicurezza), ti arriva **"Oggi sul sito tuosito.it:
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
scelgono con **Scegli dai Media** (capitolo 7, manuale generale); vuote, il sito usa quelle fatte dall'immagine in evidenza. Premi
**Salva**.

![Il calendario](immagini/manuale-uso/19s-calendario.jpg)

Ogni riga dice se il testo è **In attesa** o **Inviato**. Un testo inviato non riparte; **Rimetti in attesa** lo fa
ripartire domattina, **Mandalo adesso a me** te lo manda subito senza toccare il calendario.

**Checklist**

- [ ] L'indirizzo degli avvisi è scritto e le email partono (capitolo 25, manuale sicurezza).
- [ ] Il cron gira (capitolo 26, manuale sicurezza): senza, le email del mattino non partono da sole.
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

## Parte seconda: gli addon

Gli **addon** sono funzioni in più che arrivano con plumeCMS ma restano spente finché non le accendi. Un sito di un
parrucchiere vuole le prenotazioni, un'associazione gli eventi, una bottega il negozio: ognuno accende solo quello che
gli serve, e il pannello resta semplice.

| Capitolo | Addon | Per chi | Volume |
|---|---|---|---|
| 31 | Accendere e spegnere | tutti | questo |
| 32 | Prenotazioni e appuntamenti | parrucchieri, estetiste, studi, consulenti | questo |
| 33 | Eventi con iscrizione | associazioni, corsi, serate, visite guidate | questo |
| 34 | Raccolta recensioni | chi ha clienti contenti e vuole farlo sapere | questo |
| 35 | Vetrina prodotti | botteghe, artigiani, piccoli negozi | questo |
| 36 | Statistiche delle visite | tutti | questo |
| 37 | Area riservata (membri) | chi ha pagine e file solo per i suoi iscritti | questo |
| 38 | Corsi online | formatori, scuole, chi insegna | questo |
| 39 | Copia del sito altrove | tutti | manuale sicurezza |
| 40 | Test e questionari | coach, studi, scuole, chi vuole far conoscere un servizio con un test | questo |
| 41 | AI collegate | chi usa un'AI e vuole che legga il sito, faccia l'audit SEO e prepari bozze | manuale generale |
| 43 | Hubble, la console dei siti | chi segue più siti: si usa su hubble.plumecms.it, non si accende sul proprio sito | manuale sicurezza |
| 44 | CRM | chi segue clienti e trattative, da solo o con dei commerciali, insieme alla newsletter | manuale CRM |
| 45 | Il tuo marchio | agenzie che danno il sito ai clienti con il proprio nome: non è un addon, serve il blocco White label della licenza | manuale generale |

Il numero 42 resta vuoto, così i rimandi agli altri capitoli non cambiano.

**È una beta.** La 2.0.0 è la prima versione con gli addon: sono provati (nel browser, contro gli attacchi,
nell'installazione e nell'aggiornamento), ma non ancora su tanti siti veri. Ogni capitolo dice anche **cosa non c'è
ancora**. Se qualcosa non va come scritto qui, segnalalo.

Gli esempi raccontano attività vere (un salone, un'associazione, una bottega). Le schermate sono fatte sul sito di prova
"Studio Prova", con i dati dell'esempio: il nome in alto è quello.

Prima di accendere un addon che manda email (prenotazioni, eventi, recensioni, negozio, area riservata, corsi),
controlla che la posta del sito funzioni: **Impostazioni > Configurazione email**, email di prova (capitolo 25, manuale sicurezza). Senza,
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
**Copia del sito** (capitolo 29, manuale sicurezza) si ricorda quali addon erano accesi.

**Checklist**

- [ ] Ho acceso solo gli addon che uso davvero.
- [ ] Per ogni addon acceso c'è la sua voce nel menu, e l'ho aperta almeno una volta.
- [ ] Gli addon che mandano email: la posta del sito funziona (capitolo 25, manuale sicurezza).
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
   email (capitolo 25, manuale sicurezza, "Gli avvisi che ricevi").
5. **Indirizzo dell'attività**: "Via dell'Indipendenza 10, Bologna". Esce nelle email e nel calendario del cliente.

Più in basso: **Una frase in più nelle email di conferma** ("Se arrivi in ritardo di più di 15 minuti..."), la **Pagina
dell'informativa privacy** (con **Scegli dal sito**: cerca `privacy`) e le **Chiusure di tutta l'attività** (Natale, ferie di agosto, inventario): in quei giorni
nessuno si prenota. Premi **Salva**.

### Il calendario sul sito: il widget Prenota

Crea una pagina "Prenota" (capitolo 9, manuale widget) e, nel gruppo **Dal sito** dei widget, aggiungi **Prenota**.

![Il widget Prenota nell'editor](immagini/manuale-uso/33-widget.jpg)

6. Nel pannello **Modifica** cambi il **Titolo**, il **Testo sopra il calendario** e il **Testo del pulsante**. In
   **Servizio** puoi fissarne uno solo (per una pagina "Prenota il colore"); in **Con chi** puoi fissare una persona.
7. Premi **Pubblica**, e metti la pagina nel menu (capitolo 17, manuale generale).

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
**CRM**, e il commerciale la apre per vedere solo le sue (capitolo 44, manuale CRM).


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
frequente, ogni 5 minuti (capitolo 26, manuale sicurezza): controlla in **Impostazioni > Log cron** che giri.

**Cosa non c'è ancora (beta).** Non ci sono pagamenti né caparre online, servizi con più persone insieme, appuntamenti
oltre la mezzanotte.

**Checklist**

- [ ] L'addon è acceso e nel menu c'è **Prenotazioni**.
- [ ] Ogni persona ha gli orari giusti e le sue ferie.
- [ ] Ogni servizio ha durata, pausa e "Chi lo fa".
- [ ] Impostazioni: anticipo, limite per annullare, email degli avvisi, indirizzo, chiusure dell'attività.
- [ ] La posta del sito funziona (capitolo 25, manuale sicurezza).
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
  del sito; il pulsante **Apri gli iscritti** nell'avviso c'è solo se lo accendi, capitolo 25 (manuale sicurezza), "Gli avvisi che ricevi");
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
   e **Foto**: premi **Scegli dai Media** e scegli la foto, o caricane una nuova dalla stessa finestra (capitolo 7, manuale generale).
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
sito. (Il widget **Recensioni** del capitolo 8, manuale widget, scritto a mano, resta: questo è quello che si riempie da solo.)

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
bonifico, alla consegna o al ritiro, oppure con il tuo link di PayPal o di Stripe. Dalla 3.6.0 anche con la **carta**,
attraverso Stripe Checkout, e allora l'ordine diventa **Pagato** da solo (più avanti, "Pagare con la carta").

Senza la carta il sito **non incassa da solo**: quando vedi il pagamento arrivato, segni l'ordine come **Pagato**. Così non
servono contratti con servizi di pagamento né chiavi segrete nel sito. I prezzi e i totali li calcola sempre il server: un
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
   finestra, capitolo 7, manuale generale) e la mette nell'elenco; **Oppure carica dal computer** ne prende anche più di una insieme (JPG,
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
nel pannello** c'è solo se lo accendi, capitolo 25 (manuale sicurezza), "Gli avvisi che ricevi").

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
| Pagato | hai visto il bonifico o il pagamento PayPal o del link (con la carta lo segna il sito da solo) | che il pagamento è arrivato |
| Spedito | il pacco è partito (o è pronto per il ritiro) | che l'ordine è partito, o che può venire a ritirarlo |
| Consegnato | è arrivato | che risulta consegnato |
| Annullato | non si fa più | che l'ordine è annullato |

Annullare un ordine **rimette in magazzino** i pezzi. Sotto, nella **Storia**, ogni cambio con data e ora; **Rimanda il
riepilogo al cliente** rimanda la prima email.

**Preventivi del CRM (dalla 2.52.0).** Con il CRM acceso, nei preventivi (capitolo 44, manuale CRM) le righe si prendono dai prodotti
pubblicati del negozio (nome, prezzo senza IVA, aliquota) e i dati di chi emette sono quelli scritti in **Le impostazioni del
negozio** (nome dell'attività, indirizzo, partita IVA, email, telefono). Un prodotto cambiato dopo non cambia i preventivi già
fatti.

### Dalla 3.6.0: servizi, aziende, carta e altri programmi

Sei cose nuove, tutte facoltative: chi non le accende vede il negozio di sempre.

**Esempio.** Anna, oltre alle tazze, vende pacchetti di **lezioni di tornio** in bottega: niente da spedire. Molti clienti
sono studi e aziende che vogliono la fattura elettronica. Vuole incassare con la carta, che il suo programma di
fatturazione sappia degli ordini pagati e che chi compra il pacchetto da 10 lezioni riceva un'email di benvenuto.

#### Il codice prodotto e i prodotti senza consegna

Apri **Vetrina > Prodotti** e premi **+ Nuovo prodotto**: "Lezioni di tornio", prezzo 90,00.

![Un prodotto senza consegna con il codice prodotto](immagini/manuale-uso/360-a-prodotto.jpg)

1. **Codice prodotto (facoltativo)**: il tuo codice di magazzino (lo SKU), per esempio `LEZ`. È unico nel negozio: se lo
   stesso codice c'è già in un altro prodotto o in una variante, il pannello lo dice in rosso ("Il codice prodotto «LEZ» è già
   usato dal prodotto ...") e non salva. Maiuscole e minuscole contano come la stessa cosa.
2. **Senza consegna (digitale o servizio)**: per un corso online, un file da scaricare, una lezione, un buono. Se nel
   carrello ci sono **solo** prodotti così, la richiesta d'ordine non chiede la consegna né l'indirizzo e non aggiunge spese
   di spedizione; il pagamento alla consegna non compare. Se nel carrello c'è anche una tazza, tutto come prima.

![Il codice prodotto di ogni variante](immagini/manuale-uso/360-a-varianti.jpg)

3. Anche ogni **variante** ha il suo **Codice prodotto**: "5 lezioni" `LEZ-5`, "10 lezioni" `LEZ-10`. Premi **Salva il
   prodotto**.

Il codice prodotto si copia nelle righe di ogni ordine: lo trovi nella scheda dell'ordine, nell'email al negozio,
nell'esportazione in CSV e nei dati mandati agli altri programmi. Se poi lo cambi, gli ordini già arrivati tengono quello
di allora.

#### La fattura alle aziende

In **Vetrina > Impostazioni del negozio**, riquadro **Fattura alle aziende**, spunta **Chiedi Privato o Azienda, con i dati
per la fattura** (5 nella figura del paragrafo dopo) e salva. Da quel momento la richiesta d'ordine ha la sezione **Fattura**:

![La richiesta d'ordine di un'azienda, senza consegna](immagini/manuale-uso/360-a-checkout.jpg)

1. Con solo prodotti senza consegna, al posto dell'indirizzo c'è la frase "Niente da spedire".
2. **Privato** (scelto di partenza: non vede altri campi) o **Azienda**.
3. L'azienda scrive **Ragione sociale**, **Partita IVA**, **Codice fiscale** (solo se diverso), **Codice destinatario SDI**
   oppure **PEC** (almeno uno dei due) e la **sede**. La partita IVA italiana si controlla con la sua cifra di controllo: se
   è sbagliata, l'errore compare sotto il campo e l'ordine non parte. Il prefisso `IT` si può scrivere o no. Per un'azienda di
   un altro paese si scrive con le sue due lettere davanti (per esempio `DE123456789`) e SDI e PEC non servono.

I dati arrivano nella scheda dell'ordine (riquadro **Dati per la fattura (azienda)**, un clic su un campo lo copia),
nell'email al negozio e nell'esportazione: pronti da copiare nel programma della fattura elettronica. Il sito non fa le
fatture.

#### Pagare con la carta (Stripe Checkout)

Serve un account Stripe. Il cliente paga in una pagina di Stripe, poi torna al sito; Stripe conferma il pagamento al sito e
l'ordine diventa **Pagato** da solo (il cliente riceve l'email "pagamento arrivato" e partono webhook e automazioni). I dati
della carta non passano mai dal sito.

![La carta con Stripe e la fattura alle aziende nelle impostazioni](immagini/manuale-uso/360-a-carta.jpg)

1. In **Vetrina > Impostazioni del negozio**, riquadro **Carta con Stripe Checkout**, spunta **Carta di credito o debito
   (Stripe Checkout)**.
2. **Chiave segreta di Stripe**: in Stripe apri **Sviluppatori > Chiavi API** e copia la **Chiave segreta** (comincia con
   `sk_live_`; per le prove `sk_test_`).
3. **Segreto del webhook di Stripe**: in Stripe apri **Sviluppatori > Webhook > Aggiungi endpoint**, incolla l'indirizzo del
   punto 4, scegli gli eventi `checkout.session.completed`, `checkout.session.async_payment_succeeded` e `charge.refunded`,
   salva e copia il **Segreto di firma** (comincia con `whsec_`).
4. **Indirizzo da dare a Stripe**: è quello del tuo negozio più `stripe/`, per esempio `https://www.tuosito.it/negozio/stripe/`.

Premi **Salva le impostazioni**. Le due chiavi si salvano cifrate e non si vedono più: il campo dice "salvata: scrivi solo per
cambiarla" e sotto compare **Chiave salvata**. Per toglierle spunta **Cancella le chiavi di Stripe salvate** e salva: la carta
si spegne.

Cosa succede poi:

- il cliente sceglie **Carta di credito o debito**, invia la richiesta d'ordine e va dritto alla pagina di Stripe con il
  totale giusto;
- se paga, torna alla pagina dell'ordine; fra qualche secondo l'ordine risulta **Pagato** (nella **Storia**: "Pagato (Stripe)");
- se chiude la pagina di Stripe o la carta non passa, l'ordine resta **Nuovo** e la sua pagina ha il pulsante **Paga con la
  carta** per riprovare;
- se rimborsi tutto il pagamento da Stripe, l'ordine diventa **Annullato** e i pezzi tornano in magazzino; un rimborso
  parziale lascia l'ordine com'è.

Prima di usarla per davvero, fai un ordine con le chiavi di prova (`sk_test_` e il segreto del webhook di prova) e la carta di
prova di Stripe, poi rimetti le chiavi vere.

#### Gli ordini: codice prodotto, fattura ed esportazione

![La scheda dell'ordine con il codice prodotto e i dati per la fattura](immagini/manuale-uso/360-a-ordine.jpg)

1. La colonna **Codice prodotto** in ogni riga. Con i prodotti senza consegna, sotto il cliente c'è **Senza consegna** e nei
   totali non c'è la spedizione.
2. Il riquadro **Dati per la fattura (azienda)**, solo per gli ordini delle aziende.

![Esporta gli ordini in CSV](immagini/manuale-uso/360-a-esporta.jpg)

1. In **Vetrina > Ordini**, **Esporta in CSV** scarica gli ordini che vedi (con il filtro di stato e la ricerca, se li hai
   scelti) in un file che si apre con Excel: una riga per prodotto, con numero, data, stato, cliente, dati per la fattura,
   consegna, pagamento, codice prodotto, quantità, prezzi e totali.

#### Avvisare altri programmi (webhook sugli ordini)

Un **webhook** è un indirizzo di un altro programma (il gestionale, il programma della fattura elettronica, un foglio di
calcolo collegato) che riceve i dati di un ordine quando cambia stato. L'indirizzo te lo dà quel programma.

![I webhook sugli ordini](immagini/manuale-uso/360-a-webhook.jpg)

In fondo a **Vetrina > Impostazioni del negozio**, riquadro **Avvisa altri programmi (webhook sugli ordini)**: scrivi
l'**Indirizzo nuovo** (deve cominciare con `https://`; indirizzi della rete interna non sono ammessi), scegli gli **Eventi da
mandare** (di partenza **Pagato** e **Annullato**) e premi **Aggiungi l'indirizzo**. Fino a cinque indirizzi.

1. Il **Segreto** si vede **solo adesso**: copialo nel programma che riceve, che lo usa per riconoscere che i dati vengono
   davvero dal tuo sito. Ricaricando la pagina non c'è più; se lo perdi, **Rigenera il segreto** ne crea uno nuovo (quello di
   prima smette subito di valere).
2. Gli eventi si cambiano con le spunte e **Salva gli eventi**.
3. **Manda una prova** manda un ordine d'esempio (numero `PROVA-...`), per vedere se dall'altra parte arriva.

Ogni invio porta numero, stato, data, email e nome del cliente, i dati per la fattura, le righe (codice prodotto, nome,
variante, quantità, prezzo) e i totali. Se l'altro programma non risponde, il sito riprova da solo più tardi (dopo 1, 5, 15
e 60 minuti, poi dopo 6 e 24 ore), sempre con lo stesso identificativo: chi riceve non conta due volte lo stesso evento.
Per chi programma il ricevitore: le intestazioni sono `X-Plume-Evento`, `X-Plume-Id`, `X-Plume-Tempo` e `X-Plume-Firma`
(`sha256=` e l'HMAC SHA-256, con il segreto, di tempo, punto e corpo).

**Leggere gli ordini quando serve (3.7.0).** Un programma può anche chiedere lui gli ordini, per esempio quelli pagati da ieri,
all'indirizzo `/api/ordini.php`, con una chiave che ha il permesso **Ordini: leggi** (Impostazioni > Collegamenti). Gli ordini
hanno gli stessi campi dei webhook. Come si fa: capitolo 58 (manuale sicurezza), "L'API degli ordini".

#### Un'automazione per chi paga un prodotto

In **Newsletter e form > Automazioni** crea un'automazione (capitolo 20, "Le automazioni") e, fra gli **Inneschi**, scegli
**Paga un ordine del negozio**.

![L'innesco Paga un ordine del negozio, filtrato sul codice di una variante](immagini/manuale-uso/360-a-innesco.jpg)

1. In **Quale** scegli **Qualunque** (ogni ordine pagato), un **prodotto** (per esempio "Prodotto: Lezioni di tornio (codice
   LEZ)") oppure il **codice di una variante** ("Codice LEZ-10: Lezioni di tornio, 10 lezioni"): entra solo chi ha pagato
   quel prodotto o quella variante.

L'innesco parte quando l'ordine diventa **Pagato** (a mano o con la carta), **una volta sola** per ordine: segnarlo Pagato una
seconda volta non fa ripartire niente, e un ordine annullato prima del pagamento non fa partire niente. Entra il contatto
con l'email dell'ordine **se è già fra i tuoi contatti iscritti**: comprare non iscrive nessuno alla newsletter, e chi è in
lista nera o si è disiscritto non entra.

### I widget nell'editor

Gruppo **Negozio**: **Prodotti** (una griglia: in evidenza, di una categoria, gli ultimi arrivati o in offerta, quanti e
in quante colonne) e **Carrello** (l'icona con il numero di pezzi: mettila nell'header, in Editor > Header e footer). Per
il menu, aggiungi un link a `/negozio/` (capitolo 17, manuale generale).

**Cosa non c'è ancora.** Con PayPal.me e i link di pagamento il sito non riceve la conferma: il pagamento lo controlli tu e
segni **Pagato** (con la carta di Stripe Checkout no, dalla 3.6.0). Il sito non fa le fatture: raccoglie i dati per farle.
Non ci sono ancora codici sconto, costi di spedizione per peso o per zona, spedizioni fuori dall'Italia, account dei clienti
con lo storico degli ordini (il cliente ha il link del suo ordine nell'email). I prodotti non compaiono nella ricerca del
sito.

**Checklist**

- [ ] La Vetrina è accesa e la posta del sito funziona: un ordine di prova ha portato le due email.
- [ ] Consegna, almeno un metodo di pagamento, IBAN o link controllati, indirizzo degli avvisi.
- [ ] Condizioni di vendita complete (recesso di 14 giorni, resi, tempi) e dati dell'attività con la partita IVA.
- [ ] Nella pagina Privacy un paragrafo sugli ordini: quali dati chiedi e perché.
- [ ] Ogni prodotto ha prezzo, almeno una foto, una categoria e le scorte (o vuote se non le conti).
- [ ] Il negozio è nel menu; il widget **Carrello** nell'header, se vuoi.
- [ ] Ho fatto un ordine di prova dal telefono e poi l'ho annullato (le scorte sono tornate).
- [ ] A ogni pagamento ricevuto: **Pagato**; a ogni spedizione: **Spedito**, con il numero del corriere.
- [ ] (3.6.0) I prodotti digitali e i servizi hanno **Senza consegna**; i codici prodotto sono quelli del magazzino.
- [ ] (3.6.0) Se vendo ad aziende: **Fattura alle aziende** accesa e un ordine di prova con una partita IVA vera.
- [ ] (3.6.0) Carta: chiavi di prova, un ordine pagato con la carta di prova diventato **Pagato** da solo, poi le chiavi vere.
- [ ] (3.6.0) Webhook: segreto copiato nel programma che riceve e **Manda una prova** arrivata.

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

**Con il CRM (dalla 2.52.0).** Se nel CRM accendi **Chi è sul sito adesso** (capitolo 44, manuale CRM), le Statistiche registrano anche le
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
PDF del calendario, caricato in **Download** con la spunta **Riservato** (capitolo 22, manuale generale). Poi apri **Membri > Contenuti e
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
riservata**. In alternativa metti nel menu un link a `/accedi/` (capitolo 17, manuale generale).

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

- [ ] La posta del sito funziona (capitolo 25, manuale sicurezza): ai membri arrivano le email di conferma.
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
(facoltativa: premi **Scegli dai Media**, capitolo 7, manuale generale) e **Chi può seguirlo**: **Tutti i membri**, oppure **Solo i membri a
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

Il testo di una lezione si scrive come una pagina del sito, con l'**editor visuale** (capitolo 8, manuale widget): titoli, testo,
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
cambiano nella pagina della lezione. **Revisioni** tiene ogni salvataggio, come per le pagine (capitolo 12, manuale generale).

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

### Il tag a chi finisce il corso e le automazioni

Quando un membro finisce tutte le lezioni (nasce il suo certificato), il sito può dargli un tag e far partire un'automazione.

![Il tag a chi finisce il corso, nella pagina del corso](immagini/manuale-uso/360-b-corso-tag.jpg)

1. Nella pagina del corso, riquadro **Il corso**, scrivi il **Tag a chi finisce il corso**, per esempio "fotografia base finita".
2. Premi **Salva il corso**.
3. Da quel momento chi finisce il corso riceve il tag sul suo contatto (in **Newsletter > Contatti**). Se non era ancora un
   contatto, entra "solo nel CRM", senza essere iscritto alla newsletter.
4. In **Newsletter > Automazioni** c'è l'innesco **Completa un corso**: scegli il corso (o "tutti") e poi i passi, per esempio
   un'email con il corso successivo o un passo **Webhook** che avvisa un altro programma. Come ogni automazione, parte per i
   contatti iscritti alla newsletter.

Il tag si dà una volta sola, quando il corso è finito la prima volta: se il membro toglie poi la spunta a una lezione, il tag
resta, e rifinendo il corso non arriva un secondo tag. Gli altri addon possono ascoltare l'evento `corso_completato`.

**Avvisare un altro programma (3.7.0).** Senza costruire un'automazione, il sito può mandare un avviso firmato a un altro
programma (la piattaforma che gestisce gli attestati, un gestionale) ogni volta che una persona completa un corso, con il corso, la
persona, il codice del certificato e la data. Si accende in **Impostazioni > Collegamenti**, riquadro **Avvisa altri programmi**,
evento **Una persona completa un corso**: capitolo 58 (manuale sicurezza). Parte anche per chi non è iscritto alla newsletter, una
volta sola per persona e corso.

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
- [ ] (Se serve) il corso ha il **Tag a chi finisce il corso**, e con un membro di prova il tag arriva sul suo contatto alla fine.
- [ ] (Se serve, 3.7.0) l'avviso **corso.completato** è acceso in Collegamenti e, con un membro di prova, arriva al programma che riceve.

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
   (capitolo 9, manuale widget): testo, immagini, un video. Premi **Pubblica** nell'editor e torna alla scheda con la freccia in alto.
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
   (cerca `contatti`). Con **Apri in una nuova scheda** il pulsante apre la pagina in una scheda nuova e il risultato resta
   aperto (nell'email non conta: i programmi di posta aprono già i link nel browser).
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

- [ ] L'addon è acceso; se offri il risultato per email, la posta del sito funziona (capitolo 25, manuale sicurezza).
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

## 61. Spazi email dei professionisti

**A cosa serve.** Il sito lavora con un altro programma (per esempio il gestionale di uno studio o di un'associazione) che segue tanti
professionisti, e ognuno di loro vuole scrivere alle sue persone: le scadenze ai clienti, gli auguri, un'email di benvenuto. Con l'addon
**Spazi dei professionisti** (dalla 3.13.0) ogni professionista ha uno **spazio** suo dentro il sito: ci entra con un link che gli apre
l'altro programma, vede solo le sue persone e scrive con lo stesso editor delle newsletter, **senza mai entrare nel pannello**.

Le email partono **a nome del professionista** dall'indirizzo del sito; chi risponde scrive a lui. Chi non vuole più le sue email esce con
un clic e continua a ricevere quelle del sito e degli altri professionisti.

**Esempio.** Lo Studio Faro, commercialisti, usa un programma che tiene i suoi clienti. Il programma crea lo spazio "Studio Faro", ci mette i
clienti con l'avviso firmato in studio e, quando lo studio preme "Scrivi ai clienti", gli apre lo spazio: lo studio scrive "Le scadenze di
dicembre" e la manda a chi ha il tag "clienti 2026". Anna Neri è cliente dello Studio Faro, della Bottega Rossi e iscritta alla newsletter del
sito: esistono tre Anna, una per ciascuno, e ognuno vede solo la sua.

### Accendere gli spazi (amministratore)

1. **Impostazioni > Addon**: accendi **Spazi dei professionisti** (capitolo 31). Nel menu compare la voce **Spazi dei professionisti**.
2. **Impostazioni > Collegamenti** (capitolo 58, manuale sicurezza): crea una chiave per l'altro programma e spunta **Spazi: scrivi** (crea
   gli spazi e apre il loro accesso), di solito anche **Contatti: scrivi** e **Contatti: leggi**. Copia la chiave e dalla a chi gestisce
   l'altro programma: si vede una volta sola.

![Impostazioni > Collegamenti: il permesso Spazi: scrivi](immagini/manuale-uso/3130-chiave.jpg)

3. Chi gestisce l'altro programma trova il contratto delle chiamate (indirizzi, campi, esempi) nella documentazione per sviluppatori di
   plumeCMS. Gli spazi nascono quando il programma li crea: dal pannello non si creano a mano.

### La pagina Spazi dei professionisti

![La pagina Spazi dei professionisti](immagini/manuale-uso/3130-pannello.jpg)

1. **Gli spazi**: per ognuno il nome, la chiave, il tipo e l'email, **Aperto** o **Chiuso**, quanti contatti ha (sul limite), le email
   partite nel mese, l'ultimo accesso. **Chiudi** ferma lo spazio subito: chi è dentro esce, le sue email non partono, i contatti restano.
   **Riapri** lo riapre. Lo chiude e lo riapre anche l'altro programma.
2. **Limiti**: quanti spazi al massimo (200 di partenza), quanti contatti per spazio (2000), quante email all'ora per spazio (300; oltre,
   le email aspettano l'ora dopo) e, dalla 3.14.0, quante al mese (0 = senza limite, di partenza). Vale anche il limite di tutto il sito
   (Consegna delle email). Ogni spazio può avere limiti suoi: vedi "I limiti di uno spazio e il registro degli invii" più avanti.
3. **Modelli condivisi con gli spazi**: **Condividi** un modello della newsletter fatto con l'editor a blocchi e i professionisti lo
   trovano fra i "Modelli del sito", da usare o copiare fra i loro.
4. **Automazioni condivise con gli spazi**: **Condividi** un'automazione e i professionisti la copiano fra le loro, in pausa, con le sue
   email e i suoi tempi. Si condividono solo quelle che partono da un tag, a mano, dopo tanti giorni senza aprire o da un anniversario e che
   non usano liste, segmenti, attributi o avvisi ad altri programmi; per le altre la pagina dice perché.

Nel pannello le pagine della newsletter (Contatti, Campagne, Modelli, Automazioni, Statistiche) mostrano **solo le cose del sito**: i contatti
e le email degli spazi non ci sono.

### Chi riceve le email di un professionista

Una persona dello spazio riceve le email del professionista se:

- è **iscritta** alle sue email, oppure
- il programma ha registrato un **avviso**: la data e come è stata avvisata (per esempio "informativa firmata in studio").

Non le riceve mai se **è uscita** da quel professionista, se il suo indirizzo **rifiuta le email** (rimbalzo), se è **in lista nera** o ha
**segnalato spam**. Lista nera, rimbalzi e spam valgono per l'indirizzo, in tutto il sito: se un indirizzo rimbalza in una newsletter del
sito, si fermano anche le email dei professionisti a quell'indirizzo. L'uscita invece vale solo per chi la chiede: chi esce dallo Studio Faro
riceve ancora la newsletter del sito e le email della Bottega Rossi.

### Lo spazio, visto dal professionista

Il professionista non ha una password: entra solo dal link che gli apre l'altro programma. Il link vale **una volta sola** e per **due
minuti**; dentro, lo spazio resta aperto fino a 8 ore (2 ore se non fa niente). Con **Esci** chiude.

![L'inizio dello spazio](immagini/manuale-uso/3130-inizio.jpg)

1. **Inizio**: quanti contatti, quanti ricevono le sue email, le email programmate, quelle partite nel mese, e **Scrivi un'email**.
2. **Contatti**: le sue persone, con il perché chi non riceve ("Né iscritto né con un avviso registrato", "Si è disiscritto"). Le spunta e
   **Scrivi a queste persone**, oppure aggiunge o toglie un tag. I contatti li porta l'altro programma: nello spazio non si caricano file.

   ![I contatti dello spazio](immagini/manuale-uso/3130-contatti.jpg)
3. **Email**: nome e oggetto, **A chi** (tutti, chi ha un tag, solo alcune persone; si possono aggiungere scrivendo le email, ma valgono solo
   quelle che sono già fra i suoi contatti), il testo con **Apri l'editor** o **Parti da un modello**, e **Manda**.

   ![A chi mandarla](immagini/manuale-uso/3130-email.jpg)

   ![L'editor a blocchi dentro lo spazio](immagini/manuale-uso/3130-editor.jpg)

   ![Manda adesso o programma, la prova](immagini/manuale-uso/3130-manda.jpg)

   **Mandami una prova** la manda all'email dello spazio. **Manda adesso** la fa partire entro pochi minuti; **Programma per giorno e ora**
   la mette fra le **Programmate**, da dove torna in bozza con **Torna in bozza**. Partita, non si cambia più: **Duplica** ne fa una copia.
4. **Modelli**: i suoi (anche salvati dall'editor con **Salva come modello**) e quelli del sito da copiare.
5. **Automazioni**: le sue e quelle del sito da copiare. La copia nasce **in pausa**: si scrive l'oggetto e il testo di ogni email, poi
   **Accendi**. Se parte "a mano", **Fai entrare** una persona scrivendo la sua email.

   ![Le automazioni dello spazio](immagini/manuale-uso/3130-automazioni.jpg)
6. **Statistiche**: contatti, email partite, aperte, con almeno un clic, persone uscite.

In fondo a ogni email c'è "Ricevi questa email da Studio Faro, attraverso ..." e il link **Non ricevere più email da Studio Faro**. Chi lo
preme vede "Non riceverai più email da Studio Faro. Continuerai a ricevere quelle degli altri, se ti scrivono."

Lo spazio si usa anche dal telefono: le tabelle diventano schede.

![Lo spazio al telefono](immagini/manuale-uso/3130-telefono.jpg)

### Le email che si ripetono (dalla 3.14.0)

Un promemoria che parte da solo ogni mese, le scadenze ogni lunedì, un saluto ogni 30 giorni: si scrive una volta e si ripete. Vale per le
campagne del sito e per le email degli spazi.

**Esempio.** Lo studio vuole ricordare ogni primo del mese le scadenze ai clienti con il tag "clienti".

1. **Newsletter > Campagne**, apri la campagna (oggetto, testo e **Destinatari** a posto). Nei Destinatari, dalla 3.14.0, oltre a liste e
   segmenti puoi scegliere **e a chi ha questi tag**: la campagna va a chi ha almeno uno dei tag spuntati.

   ![I destinatari con i tag](immagini/manuale-uso/3140-destinatari.jpg)
2. In **Programma** scegli **Ripeti nel tempo** e apri **Quando ripeterla**:
   - **Ogni settimana**: il giorno;
   - **Ogni mese**: un giorno del mese (il 29, il 30 e il 31 nei mesi che non li hanno diventano l'ultimo giorno), oppure "il primo lunedì",
     "l'ultimo venerdì";
   - **Ogni tanti giorni**: ogni quanti;
   - l'**ora** (del fuso del sito), **Dal giorno** e, se vuoi, **Fino al giorno**.

   ![Ripeti nel tempo](immagini/manuale-uso/3140-ripeti.jpg)
3. **Manda la campagna**. In cima alla campagna leggi in parole come si ripete e quando parte il prossimo giro.

   ![La campagna che si ripete](immagini/manuale-uso/3140-ricorrente.jpg)

Ogni giro è una campagna a sé, con i suoi numeri, sotto **Giri partiti**, e va a chi **in quel momento** è fra i destinatari (chi riceve il
tag dopo, è nel giro dopo). Le campagne che si ripetono stanno nella vista **Si ripetono** dell'elenco delle campagne. **Metti in pausa** e
**Riprendi** le sospendono; **Ferma per sempre** non si torna indietro (si duplica, se serve). Se il sito resta fermo (per esempio il server
spento due giorni), al primo giro utile ne parte **uno solo**, non tutti quelli persi.

Nello spazio è uguale: nella scheda dell'email, sotto il pulsante Manda, **Oppure falla ripetere nel tempo** (va a tutti i contatti o a chi ha
un tag, non a "Solo alcune persone"); la pagina **Programmate** mostra in cima **Si ripetono** con lo stato e i giri. Un'email che si ripete
non si manda anche "una volta sola": per quello si usa **Duplica**.

![Ripeti, nello spazio](immagini/manuale-uso/3140-spazio-ripeti.jpg)

![Le email che si ripetono, nello spazio](immagini/manuale-uso/3140-spazio-ricorrenti.jpg)

### L'automazione "N giorni dopo una data" (dalla 3.14.0)

Per chi ha una data nel contatto (la scadenza di un abbonamento, una visita, la fine di un corso): l'email parte un certo numero di giorni
prima o dopo quella data.

**Esempio.** Sette giorni prima della scadenza dell'abbonamento, alle 9, un promemoria.

1. Il contatto deve avere un **attributo di tipo data** (**Attributi dei contatti**, capitolo 20); spesso lo riempie l'altro programma.
2. **Newsletter > Automazioni**, nuova automazione, scheda **Inneschi**: **Quando** "Tanti giorni prima o dopo una data", **Quale data**,
   **Quanti giorni dopo la data** (0 = il giorno stesso; con il meno davanti, prima: -7 = una settimana prima) e **A che ora**.

   ![L'innesco con la data](immagini/manuale-uso/3140-innesco-data.jpg)
3. Aggiungi le email e accendi l'automazione.

Ogni persona entra **una volta per data**: se la sua data cambia (l'abbonamento rinnovato), entra di nuovo per quella nuova. Se il sito resta
fermo, recupera le date degli ultimi due giorni. Gli spazi trovano lo stesso innesco nelle automazioni condivise e guarda solo i loro contatti.

Dalla 3.14.0 anche un tag messo dall'altro programma (con le chiamate dei contatti) fa partire le automazioni "Riceve un tag" del suo spazio.

### I limiti di uno spazio e il registro degli invii (amministratore, dalla 3.14.0)

Nella pagina **Spazi dei professionisti**:

1. In ogni riga **Limiti di questo spazio**: contatti, email all'ora, email al mese. Vuoto = il limite di tutti gli spazi. **Salva i limiti
   dello spazio**. Nella riga si vedono i contatti e le email del mese "su" il limite.

   ![I limiti di uno spazio](immagini/manuale-uso/3140-limiti-spazio.jpg)
2. In cima compare **Spazi arrivati a un limite** quando uno spazio è pieno di contatti o ha finito le email del mese o dell'ora.
3. Il **Registro degli invii**: scegli il mese, **Mostra**. Per ogni spazio le email partite con le campagne, con le email che si ripetono e
   con le automazioni, il totale, aperte e clic; poi tutti gli spazi insieme, il sito e il totale.

   ![Il registro degli invii](immagini/manuale-uso/3140-registro.jpg)

Cosa succede al limite: un contatto nuovo in uno spazio pieno viene rifiutato con una frase chiara; le email oltre il limite dell'ora o del
mese **non si perdono**, aspettano in coda e partono appena il limite lo permette. Il professionista vede nell'Inizio del suo spazio
**Quanto ti resta**.

![Quanto ti resta, nello spazio](immagini/manuale-uso/3140-uso.jpg)

Gli spazi non dipendono dalla licenza di plumeCMS: i limiti sono solo questi, scelti da te.

### Avvisare l'altro programma (amministratore, dalla 3.14.0)

In **Impostazioni > Collegamenti**, riquadro **Avvisa altri programmi** (capitolo 58, manuale sicurezza) ci sono quattro avvisi in più: una
persona è uscita dalle email, un indirizzo rifiutato per sempre, una segnalazione di spam, una campagna (o un giro di una che si ripete) che ha finito di partire. Ogni
avviso dice di chi è (il sito o lo spazio) e porta solo l'email della persona: mai i dati di altri.

![Gli avvisi della newsletter](immagini/manuale-uso/3140-avvisi.jpg)

### Le comunicazioni di servizio (amministratore)

Nella scheda di una campagna del sito c'è la casella **Comunicazione di servizio**: la campagna arriva anche a chi non è iscritto alla
newsletter (chi è solo nel CRM, chi si è disiscritto dalla newsletter), mai a lista nera, rimbalzi e spam. **Usala solo per comunicazioni
legate a un contratto (scadenze, regole, servizio), mai per promozioni.** Solo l'amministratore la vede; dagli spazi non si può.

### Checklist

- [ ] l'addon Spazi dei professionisti è acceso e la chiave dell'altro programma ha **Spazi: scrivi**;
- [ ] gli spazi compaiono nella pagina Spazi dei professionisti dopo che il programma li ha creati;
- [ ] i limiti sono quelli giusti per il sito;
- [ ] i modelli e le automazioni che i professionisti devono usare sono **condivisi**;
- [ ] una prova: il programma apre lo spazio, una email di prova arriva all'email del professionista con il suo nome;
- [ ] uno spazio che non si usa più è **Chiuso**.
- [ ] una campagna che si ripete mostra in cima il prossimo giro giusto, e il primo giro compare in **Giri partiti**;
- [ ] gli spazi che hanno bisogno di più (o meno) hanno i loro **Limiti di questo spazio**;
- [ ] a fine mese il **Registro degli invii** torna con quello che ti aspetti;
- [ ] se l'altro programma deve sapere di uscite, rimbalzi e invii finiti, i quattro avvisi sono spuntati.

## Problemi frequenti degli addon

| Problema | Cosa fare |
|---|---|
| Nel menu non trovo la voce di un addon | L'addon è spento: **Impostazioni > Addon > Accendi** (capitolo 31) |
| Ho spento un addon: ho perso i dati? | No: si riaccende e tornano tutti (capitolo 31) |
| Il widget Prenota dice che non ci sono orari liberi | Mancano persone con gli orari, servizi con "Chi lo fa", oppure è un giorno di chiusura o di ferie (capitolo 32) |
| Un cliente ha pagato ma l'ordine dice ancora Nuovo | Il sito non vede i pagamenti: apri l'ordine e segnalo **Pagato** (capitolo 35) |
| Le statistiche restano a zero | Sei entrato nel pannello con lo stesso browser: prova dal telefono o in incognito (capitolo 36) |
| Una pagina riservata è visibile a tutti | L'Area riservata è spenta, oppure la pagina non è spuntata in **Contenuti e file riservati** (capitolo 37) |
| La copia notturna non arriva sulla destinazione | Guarda il **Registro degli invii** e il Log cron; premi **Prova la connessione** (capitolo 39, manuale sicurezza) |
| Non riesco a pubblicare un test | Il riquadro **Pubblica** del passo 5 dice cosa manca, di solito un buco fra le fasce (capitolo 40) |
| L'AI collegata riceve sempre "non autorizzato" | Su un sito aggiornato manca una riga nel `.htaccess`, oppure il collegamento è stato revocato: ricollegala (capitolo 41, manuale generale) |
| Approvando un menu proposto dall'AI esce "è cambiato dopo la proposta" | Il menu è stato cambiato dopo la proposta: scartala e chiedi all'AI una proposta nuova (capitolo 41, manuale generale) |
| Il commerciale dice di non vedere un contatto | Il contatto è di un altro commerciale o di nessuno: assegnalo dalla scheda (**Modifica i dati**, Commerciale), oppure accendi **Chi vede cosa** nelle Impostazioni del CRM (capitolo 44, manuale CRM) |
| Una persona creata nel CRM non riceve la newsletter | È voluto: non ha dato il consenso. Registralo nella scheda, **Newsletter e consenso**, solo se te l'ha dato davvero (capitolo 44, manuale CRM) |
| Nella console Hubble un sito ha il bordo rosso e non so perché | Leggi sotto il nome le cose da sistemare, oppure apri il dettaglio: ogni voce dice **Cosa fare** (capitolo 43, manuale sicurezza) |
| Nella console Hubble mi servono più di 3 siti | Barra della console, **Più siti**: manda la richiesta e aspetta l'email (capitolo 43, manuale sicurezza) |
| Nella console Hubble un tecnico ha perso il telefono e i codici di recupero | Nel pannello, **Hubble**, **Azzera il secondo fattore** sulla sua riga: gli arriva un link da confermare (capitolo 43, manuale sicurezza) |
| Il rapporto del mese dice "Disponibilità: non misurata" | Per quel mese la console non aveva ancora i controlli online (si contano dalla 2.44.0), oppure il cron di ogni 5 minuti non gira (capitolo 43, manuale sicurezza) |
| Ho chiesto all'AI di pubblicare ma la pagina è ancora in bozza | È la regola: l'AI scrive solo bozze. Apri la bozza e premi **Pubblica** tu (capitolo 41, manuale generale) |
| Ho salvato Il tuo marchio ma il pannello è ancora plumeCMS | Manca il blocco White label della licenza, oppure il nome del prodotto è vuoto: guarda lo stato in cima alla pagina (capitolo 45, manuale generale) |

---
