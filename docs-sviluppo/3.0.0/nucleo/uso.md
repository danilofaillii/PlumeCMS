## Le capacità nuove dell'editor (dalla 3.0.0)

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
