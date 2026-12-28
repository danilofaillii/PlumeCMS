# Novità

Il prodotto si chiama **plumeCMS** (nome scelto il 26 ottobre 2026; prima, per poche ore, "CarbonaraCMS", e ancora prima il provvisorio "Officina": gli zip vecchi si chiamavano `officina-*` e `carbonaracms-*`).

## 3.17.0 (28 dicembre 2026) - Le aperture del cielo

Richiesta di Danilo: sette aperture nuove a tema astronomia e l'Orbita rifatta con i pianeti con il nome. Le ventisei aperture di
prima escono identiche, nell'HTML e al pixel (Orbita senza pianeti compresa).

- **Sistema solare**: parole al centro, sotto la foto rotonda è la stella e i pianeti con il nome girano su orbite ellittiche,
  più piccoli quando passano dietro. Campi in più: Pianeti intorno alla foto, Colore dell'alone della stella.
- **Via Lattea**: tutto il riquadro è un cielo di notte, con stelle su due piani che si spostano appena con il mouse (al telefono
  ferme) e la fascia della Via Lattea; la foto, se c'è, piccola e rotonda. Campi: Colore del cielo, Stelle (poche, normali, tante),
  Stelle cadenti.
- **Cannocchiale**: la foto in un oculare con le tacche e il mirino; il cerchio di luce fa un giro, si ferma sul volto e poi segue il
  mouse. Campi: Dove guarda il mirino, Scritta accanto alle tacche, Colore del cielo.
- **Fasi lunari**: da 4 a 8 lune in fila, dalla falce alla piena, con il nome e un testo che si legge al passaggio (al telefono sempre).
  Campo: Fasi.
- **Cometa**: una cometa attraversa il riquadro e si posa sul pulsante principale o sul titolo; la scia resta. Campi: Colori della scia,
  La cometa si posa.
- **Alba**: l'arco di un pianeta enorme sale dal basso con l'atmosfera e il sole che spunta; la foto in un oblò. Campi: Colore del
  pianeta, Colore dell'atmosfera, Il sole che spunta, Colore del cielo.
- **Eclissi**: la foto al centro con la corona del sole dietro; un disco scuro passa una volta e alla fine un punto di luce sul bordo.
  Campi: Colore della corona, Anello di diamante alla fine, Colore del cielo.
- **Orbita con i pianeti**: nuovo campo Pianeti intorno alla foto (da 1 a 8: nome fino a 30 caratteri, colore, link). I pianeti si
  mettono da soli a distanza uguale sui due anelli, girano tutti insieme e restano dritti, mai sopra la foto né uno sull'altro; al
  telefono si fermano in fila sotto la foto. Senza pianeti l'Orbita resta com'era.
- Solo CSS e SVG nella pagina; uno script piccolo (`hero-e.js`) solo nelle pagine con la Via Lattea o il Cannocchiale, fermo quando
  l'apertura non si vede, al telefono e con meno movimento. Con meno movimento ogni scena si mostra ferma nella sua posa finale.
  I colori vengono dal tema; il cielo scuro è un colore che si può cambiare.

## 3.16.4 (28 dicembre 2026) - Il rapporto di accessibilità completo

Segnalazione di Danilo: il PDF del rapporto si fermava a 40 pagine ("E altre 301 pagine, nel pannello del sito"), e così non si poteva
passare a un'AI per le correzioni. Nella stessa schermata, centinaia di "Testo poco leggibile: 1 a 1 (#ffffff su #ffffff)".

- Il rapporto elenca tutte le pagine con problemi e tutti i problemi sistemati, senza tagli. Ogni pagina ha l'indirizzo intero, ogni
  problema il widget dove sta con il suo codice. Nuova sezione "Come si sistemano": per ogni tipo di problema trovato, perché conta e cosa fare.
- Il controllo del contrasto ora guarda anche lo sfondo scelto dentro il widget (classico o sfumatura). L'Invito di partenza ha una
  sfumatura con il testo bianco: veniva misurato sul bianco della pagina e dava "1 a 1" su ogni pagina che lo aveva. Sopra una sfumatura,
  una foto o un colore che non si sa leggere il testo non si misura; un testo bianco su uno sfondo bianco scelto nel widget resta segnalato.
  Al prossimo controllo il punteggio sale da solo, senza toccare le pagine.

## 3.16.3 (28 dicembre 2026) - Il rapporto di accessibilità si stampa

Segnalazione di Danilo: in Impostazioni > Accessibilità > Rapporto per il cliente il pulsante "Stampa o salva in PDF" non faceva nulla.

- Causa: il pulsante chiamava la stampa del browser con `data-al-clic="print()"`, e `pannello.js` la eseguiva sul pulsante invece che
  sulla finestra: il browser la rifiutava con "Illegal invocation" e non si apriva niente. Ora il pulsante ha `data-pn-stampa`, che
  `pannello.js` gestisce con `window.print()`. Era l'unico pulsante del pannello con questo difetto.

## 3.16.2 (22 dicembre 2026) - La demo che non si ferma

Richiesta di Danilo: nella demo nessuno deve riuscire a creare problemi, né a fermarla, né a far rallentare gli altri siti che stanno
sullo stesso hosting. Tutto vale solo sul sito con `define('CMS_DEMO', true);`: gli altri siti escono identici.

- Una guardia nuova (`includes/demo-guardia.php`) parte su ogni richiesta della demo prima di sessione, database e pagina.
- **I posti**: al massimo 8 richieste della demo lavorano insieme. Le altre aspettano un secondo e mezzo, poi leggono "La demo è piena in
  questo momento: riprova fra qualche secondo" (503). Così la demo non prende mai tutti i processi dell'hosting.
- **Limiti per indirizzo**: 180 richieste al minuto, 40 invii al minuto, 20 invii al sito pubblico (form, iscrizioni) ogni 10 minuti,
  40 file all'ora; l'editor ha un conto suo, perché ridisegna la tela mentre si scrive. Anche le entrate con il pulsante hanno un tetto
  per tutti insieme (300 ogni 10 minuti).
- **I caricamenti, ovunque** (pannello, form del sito, aree riservate): al massimo 5 file per volta, 2 MB l'uno, solo immagini vere
  lette dal contenuto (il nome deve corrispondere al tipo), fino a 25 milioni di pixel; nei form del sito anche i PDF veri. Ogni
  immagine si ridisegna da capo: un file con del codice nascosto lo perde. Il tetto di 150 MB della cartella delle immagini si conta in
  fila: anche cento caricamenti nello stesso istante non lo superano.
- **I limiti di PHP**: la demo scrive da sola nel file `.user.ini` della sua cartella i caricamenti piccoli (2 MB per file, 3 MB per
  richiesta), così il server scarta i file grandi prima di leggerli. Le righe che c'erano già restano.
- **L'importazione dei contatti**: nella demo solo CSV o Copia e incolla, al massimo 2 contatti per volta; niente file Excel.
- **Il database**: se cresce più di 50 MB dall'ultimo azzeramento, la demo torna come nuova subito invece di aspettare l'ora piena.
- **La salute**: ogni 5 minuti la demo controlla che le sue tabelle ci siano e si leggano; se manca qualcosa torna come nuova subito.
  L'azzeramento parte anche con la tabella delle impostazioni rotta.
- **Il registro dettagliato**: entrate, caricamenti accettati e rifiutati, importazioni, funzioni spente, limiti superati, demo piena,
  azzeramenti con la durata, errori gravi con file e riga, richieste lente, ognuno con ora e indirizzo. Si legge e si filtra in
  **Impostazioni > Demo**, un giorno si scarica, si tengono 14 giorni (5 MB al giorno al massimo).
- **Impostazioni > Demo**: il riquadro "Adesso" (immagini e database rispetto ai tetti, richieste al lavoro, il riepilogo di oggi) e i
  passi per aggiornare la demo. **Rimanda** apre i caricamenti grandi solo in Aggiornamenti (lo zip), **Fissa lo stato** chiude la pausa.
- Per i visitatori della demo: nell'elenco degli **Utenti** non compare il primo utente (chi ha installato la demo), e non si aprono
  nemmeno in lettura Sicurezza, Controlla il server, Cambia database, Copia del sito, il registro del cron e quello dei collegamenti.

## 3.16.1 (22 dicembre 2026) - La versione nuova anche con il controllo spento, il grafico delle installazioni

Due segnalazioni di Danilo.

- Aggiornamenti: con la spunta "Controlla da solo, una volta al giorno" spenta, "Controlla adesso" trovava la versione nuova ma il
  pannello la scartava e diceva sempre "Hai già l'ultima versione". Ora la spunta decide solo il controllo di ogni giorno: quello che
  si sa (da "Controlla adesso" o dal giro della notte, che controlla sempre) vale anche con la spunta spenta, nel riquadro Versione,
  nella dashboard e nel rapporto a Hubble. Con la spunta spenta il riquadro lo dice: "Il controllo automatico di ogni giorno è spento".
- Dashboard, riquadro "Installazioni di plumeCMS": con più di 8 giorni di storico le barre andavano a capo e coprivano l'elenco delle
  versioni. Ora il grafico mostra gli ultimi 8 giorni e le barre restano sempre su una riga (anche il grafico degli iscritti).

## 3.16.0 (21 dicembre 2026) - La demo, l'impronta, l'accessibilità, le lingue e i link in una nuova scheda

Cinque richieste di Danilo: provare plumeCMS senza installarlo, entrare con l'impronta o il volto, l'accessibilità controllata e
dichiarata dal sito, il sito in più lingue e, ovunque si mette un link, la scelta di aprirlo in un'altra scheda. Ogni funzione nuova è
spenta di partenza o non cambia niente finché non si usa: chi aggiorna ritrova il sito identico.

### La demo: provalo senza installarlo

- Una riga nel `config.local.php`, `define('CMS_DEMO', true);`, fa di un'installazione la demo pubblica di plumeCMS. Senza la riga il
  sito resta identico al byte.
- Nella pagina di accesso del pannello c'è il pulsante "Entra nella demo": si entra come utente `demo`, amministratore, senza password
  da mostrare, con il gettone del modulo, il controllo dell'origine e al massimo 20 entrate ogni 10 minuti per indirizzo.
  `login.php?demo=1` mostra il pulsante pronto (mai un ingresso con un semplice indirizzo).
- In cima al pannello una barra dice "Sei nella demo di plumeCMS: puoi cambiare tutto, si azzera da sola alle HH:MM", con il conto
  alla rovescia e "Scarica plumeCMS". Sul sito pubblico una barra sottile dice che è il sito di prova; ogni risposta ha
  `X-Robots-Tag: noindex, nofollow`, ogni pagina il meta robots noindex, `robots.txt` è chiuso a tutti.
- Per chi entra con il pulsante sono spente, sul server: aggiornamenti e Installa ora, cambio del database, SQL in sola lettura, copia
  del sito e ripristino, Elimina tutte le personalizzazioni, utenti e password, secondo fattore, caricamento e cancellazione dei temi,
  moduli personalizzati, Hubble, chiavi API e avvisi verso altri programmi, licenze, sicurezza, Controlla il server, consegna delle
  email, posta, indirizzo del sito, collegamenti con Google, Bing e IndexNow, servizio di AI, Download, Pulizia, gli addon AI collegate
  e Copia altrove. Il messaggio: "Nella demo questa funzione è spenta: nel tuo sito funziona". Si caricano solo immagini fino a 2 MB.
- Nella demo nessuna email parte e nessuna chiamata verso servizi esterni parte, per nessuno: le email finiscono solo nel registro
  della posta. Gli aggiornamenti automatici e le pagine pronte sono spenti.
- Ogni ora la demo torna come nuova: database e immagini tornano come nello stato fissato (Impostazioni > Demo, "Fissa lo stato", solo
  per chi entra con la password vera), con il ripristino sicuro delle copie (tabelle di appoggio e uno scambio solo: il sito risponde
  sempre). Parte dal cron della newsletter, dalle visite e dal pannello; dopo, chi era dentro rientra con il pulsante.
- Sito di plumeCMS: la pagina "Prova la demo" e il pulsante "Prova la demo" in Scarica e in Installazione.
- Manuale generale capitolo 62, manuale tecnico capitolo 105, `prove/prova-3160-demo.js` (95), gruppo 116 degli attacchi (45).

### Entrare con l'impronta o il volto

Nel pannello e nell'area dei commerciali del CRM si entra anche senza nome utente e password: con l'impronta, il volto o il PIN del
telefono o del computer (il sistema che sui telefoni si chiama passkey).

- **Il mio accesso** ha il riquadro "Entra con l'impronta o il volto": Aggiungi questo dispositivo (con un nome, per esempio "Telefono di
  Marco", e la password per conferma), l'elenco con la data e l'ultimo accesso, Rinomina e Togli. Lo stesso riquadro c'è in Il mio accesso
  dell'area dei commerciali.
- **La pagina di accesso** ha il pulsante "Entra con l'impronta o il volto" sotto il modulo di sempre, che resta. Compare solo quando nel
  sito c'è almeno un dispositivo registrato e il sito si apre in https dal suo indirizzo: chi aggiorna e non la usa vede le pagine di prima.
- **Vale come secondo fattore**: con l'impronta il codice dell'app non serve. Le regole sono quelle della password: indirizzi consentiti,
  blocco dopo troppi tentativi, avvisi, registro (l'accesso compare "con impronta o volto" e il nome del dispositivo).
- **Dopo l'accesso con la password** un invito discreto: "Vuoi entrare con l'impronta la prossima volta?", solo dai dispositivi che
  hanno impronta, volto o PIN; "No, grazie" non lo ripropone.
- **Utenti**: la colonna "Impronta o volto" con quanti dispositivi ha ognuno e "togli" per chi ha perso il telefono.
- **Sicurezza**: ogni richiesta vale una volta e per 2 minuti, solo dall'indirizzo del sito e solo per quel dominio; il telefono deve
  chiedere davvero impronta, volto o PIN; un dispositivo copiato (il contatore delle firme che torna indietro) è rifiutato e segnalato.
  Tutto scritto in casa, senza librerie esterne.
- Manuale sicurezza, capitolo 63 "Entrare con l'impronta o il volto"; manuale tecnico 106; prove `prove/prova-3160-pass.js` e gruppo 117
  degli attacchi.

### Accessibilità controllata e dichiarata dal sito

- **Impostazioni > Accessibilità** (solo amministratore): il sito controlla pagine e articoli pubblicati, header, footer, popup e form
  come li vede chi visita: immagini senza testo alternativo o con il nome del file, campi senza etichetta, titolo principale che manca o
  è doppio, livelli dei titoli saltati, link e pulsanti senza testo, link "clicca qui", stesso testo per link diversi, testo poco
  leggibile sul suo fondo, lingua della pagina, colori del sito sotto il contrasto minimo, video senza sottotitoli, riquadri incorporati
  senza titolo, tabelle senza intestazioni. Per ogni problema: dove (pagina e widget), cosa vuol dire, come si sistema e il pulsante
  "Apri nell'editor sul widget", che apre l'editor con quel widget già scelto.
- Punteggio per pagina e totale, con lo storico. Il controllo va a pezzi (anche su siti con centinaia di pagine) e riprende dal punto dove
  si era fermato.
- Una volta a settimana il sito si controlla da solo dal giro quotidiano (spegnibile); se l'accessibilità peggiora lo dice il riquadro
  "Accessibilità" della bacheca.
- **Dichiarazione di accessibilità**: una scheda guidata (chi firma, stato di conformità suggerito dai controlli ma scelto da te, contenuti
  non accessibili e alternative, email, telefono o form per le segnalazioni, giorni per rispondere) crea la pagina `/accessibilita/` in
  bozza, sul modello europeo, da rileggere nell'editor e pubblicare. "Aggiorna la dichiarazione" la rifà con un pulsante; la versione di
  prima resta fra le versioni dell'editor. Dice che i controlli automatici non coprono tutti i criteri delle WCAG 2.1 AA e non promette il
  rispetto della legge.
- Con la dichiarazione pubblicata, in fondo a ogni pagina compare il link "Accessibilità". Senza, il sito resta identico.
- **Rapporto per il cliente**, da stampare o salvare in PDF: nome e logo del sito, punteggio, andamento nel tempo, problemi per tipo,
  sistemati dall'ultimo controllo e ancora da sistemare.
- Manuale generale, capitolo 64. Manuale tecnico, capitolo 107. Prove: `prove/prova-3160-acc.js`, gruppo 118 degli attacchi.

### Il sito in più lingue

In Impostazioni > Lingue. Spento di partenza: con una lingua sola il sito resta identico a prima, indirizzo
per indirizzo.

- **Le lingue del sito.** La lingua principale (l'italiano) tiene gli indirizzi di sempre; si accendono fino a otto lingue in più fra
  diciotto (inglese, tedesco, francese, spagnolo, portoghese, olandese e altre), ognuna scritta nella sua lingua e con il suo ordine.
  Spegnere una lingua non cancella niente: i contenuti restano nel pannello e tornano quando la riaccendi.
- **Tradurre una pagina o un articolo.** Nella scheda, riquadro "Lingua e traduzioni": "Crea la versione in inglese" fa una copia in
  bozza con lo stesso disegno dell'editor, collegata all'originale; si traducono titolo, indirizzo e testi e si pubblica. Lo stesso
  indirizzo va bene in lingue diverse. Negli elenchi di Pagine e Articoli le sigle delle versioni che ci sono e di quelle che mancano, e
  il filtro per lingua.
- **Gli indirizzi.** `/en/about-us/`, la home inglese `/en/`, il blog `/en/blog/`, categorie e archivi con la sigla, anche con il CMS in
  una cartella. Una pagina non tradotta non esce in quella lingua: mai la pagina nella lingua sbagliata.
- **Per Google.** La lingua di ogni pagina, le versioni nelle altre lingue con la lingua di partenza per chi non ne ha una fra quelle
  accese, og:locale, inLanguage, la mappa del sito con le versioni collegate. Le bozze non escono mai.
- **Un menu per lingua.** In Menu di navigazione la lingua del menu e il menu che traduce: nelle pagine inglesi l'header mostra il menu
  inglese. Senza, le voci del menu principale portano alla loro versione inglese quando c'è.
- **Il selettore.** Il widget nuovo **Lingue** (elenco o tendina, i nomi delle lingue scritti nella loro lingua, anche con la tastiera)
  e, a scelta, una fascia sopra la testata di ogni pagina. 162 widget.
- **Le parole fisse del sito** ("Vai al contenuto", "Precedenti", la pagina che non c'è, i mesi) già tradotte in inglese, tedesco,
  francese e spagnolo, correggibili in Impostazioni > Lingue; le date nel formato di ogni lingua.
- **Blog, ricerca, feed, categorie, Ultimi articoli e Griglia** mostrano solo i contenuti nella lingua della pagina.
- **AI collegate.** `create_draft` accetta la lingua e il contenuto che traduce; lo strumento nuovo `translate_content` crea la
  traduzione di una pagina o di un articolo e la lascia in bozza, collegata.
- **Restano in una lingua sola** newsletter, form avanzati, email automatiche, CRM, negozio, gli altri addon e il pannello (manuale
  generale capitolo 65).

Manuale generale capitolo 65 "Il sito in più lingue" (schermate `3160-lingue-*`, script `docs-sviluppo/3.16.0/schermate-lingue.js`),
manuale tecnico capitolo 108, `prove/prova-3160-lingue.js` 61, gruppo degli attacchi 119 (`prove/attacchi-3160-lingue.js`, 26).

### Apri in una nuova scheda, dovunque si mette un link

si inserisce un link").
- Nell'editor ogni campo link ha la spunta **Apri in una nuova scheda**, anche dentro le voci (Pulsanti, Apertura, Schede con
  link, Leggi anche...): 42 widget e 49 campi, nucleo e addon, da una sola regola (`includes/link-nuova.php`). Le spunte che
  c'erano già (Pulsanti, Elenco, i campi link) restano con i valori salvati.
- Nei testi formattati la finestra del link ha la spunta. I link nuovi dei testi si aprono nella stessa scheda, salvo spunta
  (prima si aprivano tutti in una scheda nuova); quelli già scritti restano come sono.
- Popup (pulsante), form (pulsante «Continua» della pagina di ringraziamento) e addon Test (pulsante del risultato, nelle fasce,
  nelle aree e nelle regole) hanno la loro spunta; il menu l'aveva già.
- Con la spunta il link esce con `target="_blank"`, `noopener` aggiunto al rel che c'è (mai al posto) e il testo nascosto
  "(si apre in una nuova scheda)" per chi usa un lettore di schermo, anche nel menu del sito e del telefono.
- Senza spunta niente cambia: le pagine dei siti aggiornati restano identiche. I link verso altri siti non si aprono da soli in
  una scheda nuova. Nelle email niente spunta: i programmi di posta aprono già i link nel browser.
- Manuale tecnico 109, manuale widget (capitolo 8, "Aprire un link in un'altra scheda", schermate `3160-link-campo`,
  `3160-link-finestra`), generale (menu), marketing (form, popup, test); `prove/prova-3160-link.js` 30, gruppo 120 degli
  attacchi (29).

## 3.15.1 (18 dicembre 2026) - Il collaudo del pannello e del sito

Collaudo con il browser di tutte le pagine principali del sito e del pannello, a 390, 768, 1280 e 1920 pixel, con il controllo
dell'accessibilità. Le correzioni:

- **Il menu del pannello.** Il nome di ogni gruppo (Pagine, Newsletter e form, SEO e AEO...) è un collegamento alto 44 px; la freccina
  accanto è un pulsante a parte che apre e chiude il gruppo. Prima il collegamento stava dentro la riga che apre il gruppo: un lettore
  di schermo lo trovava a fatica e il bersaglio era alto 19 px. L'aspetto resta quello di prima.
- **Le AI e il tuo sito.** Il periodo scelto, le barre e la legenda erano invisibili (colore che nel pannello non esiste): ora hanno il
  colore dell'aspetto. Lo stesso difetto, più piccolo, nelle schede scelte di Addon, Moduli personalizzati, Sondaggi e idee, Vetrina,
  Membri e Statistiche.
- **Campi con il loro nome.** Utenti (nome, email, ruolo, password), Aggiornamenti (il file del pacchetto) e Menu (nome e posizione):
  ogni campo è legato alla sua etichetta, per chi usa un lettore di schermo.
- **Bersagli più grandi.** I pallini dei caroselli e degli slider del sito sono bersagli di 24 px (il pallino disegnato resta uguale, un
  po' più distanziato); la freccina delle voci in Menu è un pulsante di 28 px; in Media, al telefono, le righe che si aprono sono alte 44 px.

## 3.15.0 (17 dicembre 2026) - Il pacchetto unico solo sul sito ufficiale

Regola di Danilo: il pacchetto unico si installa solo sul sito ufficiale di plumeCMS, non sui siti che usano plumeCMS.

- **Il pacchetto unico porta un segno** che il pannello controlla al caricamento: su un sito che non è il sito ufficiale lo rifiuta
  subito, con un messaggio che dice quale file caricare al suo posto (lo zip di aggiornamento, dalla pagina Download, oppure Installa
  ora). Il pacchetto non entra in elenco e il sito non viene toccato. Vale anche per la console Hubble.
- **Sui siti fino alla 3.14.0** il pannello rifiuta il pacchetto unico lo stesso ("Azione sconosciuta: solo-sito-ufficiale").
- Lo zip di aggiornamento del prodotto non cambia: si carica su ogni sito come sempre.
- Solo questa volta, sul sito ufficiale prima lo zip di aggiornamento e poi il pacchetto unico (il controllo lo fa il motore nuovo).

## 3.14.0 (16 dicembre 2026) - Le email che si ripetono, i giorni dopo una data, gli avvisi e i limiti degli spazi

Il seguito degli spazi dei professionisti, dalle richieste del programma esterno che li ospita. Le decisioni di Danilo: i limiti degli
spazi li decide l'amministratore del sito ("Bastano i limiti dell'admin"), gli spazi non entrano nelle licenze.

- **Le campagne che si ripetono**, nel pannello e negli spazi: ogni settimana (giorno e ora), ogni mese (un giorno del mese, oppure il
  primo, il secondo, il terzo, il quarto o l'ultimo lunedì, martedì...), ogni tanti giorni, con una data di fine facoltativa. Il 31 nei
  mesi più corti è l'ultimo giorno; con il cambio dell'ora un giro parte una volta sola. Ogni giro è una campagna a sé, con i suoi numeri,
  e va a chi in quel momento è fra i destinatari. La campagna mostra i giri partiti e la prossima data; si mette in pausa, si riprende, si
  ferma. Se il sito resta fermo, al primo giro utile ne parte uno solo, non tutti quelli persi. Anche con molte richieste insieme un giro
  non parte due volte. Nel pannello le campagne si possono mandare anche a chi ha un tag (Destinatari, "e a chi ha questi tag"); la vista
  "Si ripetono" le raccoglie. L'altro programma apre lo spazio sulle email che si ripetono con `vai: "periodiche"`.
- **L'innesco "Tanti giorni prima o dopo una data"** nelle automazioni: un attributo di tipo data del contatto (per esempio la scadenza di
  un contratto), quanti giorni prima o dopo (anche 0) e l'ora. Una volta per ogni data: se la data cambia, il contatto entra di nuovo. Se il
  sito è stato fermo recupera gli ultimi due giorni. Negli spazi vale solo per le persone dello spazio, e si può condividere.
- **Un tag dato con l'API** fa partire le automazioni "Riceve un tag" del proprietario del contatto (il sito o lo spazio), mai quelle degli
  altri.
- **Gli avvisi della newsletter verso gli altri programmi** (Impostazioni > Collegamenti > "Avvisa altri programmi"): una persona è uscita
  (`contatto.disiscritto`), un indirizzo è stato rifiutato per sempre (`contatto.rimbalzato`), una segnalazione di spam (`contatto.spam`),
  una campagna o un giro ha finito di partire, con i numeri (`invio.completato`). Ogni avviso dice di chi è il contatto o la campagna (la
  chiave dello spazio, o "sito") e porta solo i dati di quel proprietario.
- **I limiti di ogni spazio**: nella pagina "Spazi dei professionisti" ogni spazio ha i suoi (contatti, email all'ora, email al mese);
  vuoti valgono quelli di tutti gli spazi, dove si aggiunge il limite al mese (di partenza nessuno). Oltre il limite dei contatti l'API
  risponde 409 con la frase; oltre quello delle email gli invii aspettano il giro dopo e non si perdono. La pagina avvisa degli spazi
  arrivati a un limite. Nello spazio il professionista legge quanto ha usato e quanto gli resta.
- **Il registro degli invii**: nella stessa pagina, per ogni spazio e per il mese scelto, le email partite dalle campagne, dai giri delle
  ricorrenti e dalle automazioni, con aperture e clic, e il totale del sito.
- Corretto: nella pagina delle automazioni dello spazio si leggeva una condizione tecnica al posto di "da cosa parte"; ora è in parole.
- Manuale tecnico 102, manuale marketing capitolo 61, `docs-sviluppo/3.13.0/contratto-api.md`, `prove/prova-3140.js`, gruppo 115 degli
  attacchi.

## 3.13.0 (16 dicembre 2026) - Gli spazi email dei professionisti

Richiesta di Danilo: un altro programma, già collegato con l'API dei contatti, deve poter dare a ogni professionista un suo spazio per
scrivere alle sue persone con gli strumenti della newsletter, entrando con un link e senza mai vedere il pannello.

- **L'addon "Spazi dei professionisti"** (spento di partenza, Impostazioni > Addon). Ogni professionista ha uno spazio suo, creato dall'altro
  programma con `POST /api/spazi.php` e una chiave con il permesso nuovo "Spazi: scrivi". Il programma chiede un link per entrare
  (`POST /api/spazi.php?accesso=1`): vale una volta sola, per due minuti, e apre lo spazio in una scheda sua, all'indirizzo `/spazio/`.
- **Nello spazio** il professionista vede solo le sue persone e le sue cose: contatti (con il perché chi non riceve), tag, email scritte con
  lo stesso editor a blocchi del pannello, modelli (suoi e quelli che il sito condivide), invii a una persona, a più persone, a un tag o a
  tutti, subito o a giorno e ora, le automazioni che il sito condivide (copiate fra le sue), le statistiche. Le email partono a suo nome
  dall'indirizzo del sito, le risposte arrivano a lui.
- **La stessa email in più posti, senza doppioni**: una riga per ogni proprietario (il sito e ogni spazio), con la sua storia. Chi esce da
  un professionista non riceve più le sue email e continua a ricevere quelle degli altri ("Non riceverai più email da Studio Faro.
  Continuerai a ricevere quelle degli altri, se ti scrivono."). Lista nera, rimbalzi e segnalazioni di spam valgono per tutti.
- **L'API dei contatti** accetta lo spazio ("proprietario"), l'avviso dato alla persona (data e fonte: con l'avviso le email del
  professionista arrivano anche senza iscrizione alla newsletter) e cancella un contatto di uno spazio (`DELETE`).
- **La pagina "Spazi dei professionisti"** nel pannello: gli spazi, quanti contatti, le email del mese, Chiudi e Riapri, i limiti (200 spazi,
  2000 contatti per spazio, 300 email l'ora per spazio) e quali modelli e automazioni del sito si condividono.
- **Campagne di servizio** (pannello, solo amministratore): una casella nella campagna per le comunicazioni legate a un contratto, che
  arrivano anche a chi non è iscritto alla newsletter. "Usala solo per comunicazioni legate a un contratto (scadenze, regole, servizio),
  mai per promozioni."
- Un sito senza spazi resta come prima: il pannello vede solo i contatti, le campagne, i modelli e le automazioni del sito.
- I limiti del piano gratuito (contatti e automazioni attive) contano solo il sito: i contatti e le automazioni degli spazi hanno i
  limiti dell'addon.
- Manuale tecnico 101, manuale marketing capitolo 61, `docs-sviluppo/3.13.0/contratto-api.md`, `prove/prova-3130.js`, gruppo 114 degli
  attacchi.

## 3.12.0 (15 dicembre 2026) - Il sito parte vuoto, i siti di partenza in bozza, Elimina tutte le personalizzazioni

Richiesta di Danilo: "L'installazione del cms deve partire vuota. Poi in dashboard c'è la possibilità di caricare il sito con le
impostazioni che abbiamo messo, ma deve anche esserci un pulsante Elimina tutte le personalizzazioni, con UAC e descrizione di cosa
viene tolto"; e "Voglio che sia possibile creare pagine e metterle in bozza".

- **L'installazione parte vuota.** Il passo 4 dell'installatore non chiede più il tipo di sito: il sito nasce con una sola pagina, la Home
  bianca con il nome del sito e la sua descrizione, il menu Principale con la sola Home, l'header e il footer di partenza, lo stile
  predefinito. Niente pagine, articoli, form o foto d'esempio (`includes/sito-partenza.php`, `partenza_crea_base()`).
- **Il riquadro "Sito di partenza" nella dashboard** (solo amministratore): le carte dei siti pronti (Base, Attività, Portfolio, Blog,
  Personale, Formazione, Dojo e Su misura). Un clic e il pannello crea pagine, articoli e menu del sito scelto **in bozza**: il sito pubblico
  non cambia finché la persona non pubblica. La home del sito scelto va nella bozza della Home (si pubblica dall'editor), il menu diventa un
  menu nuovo senza posizione ("Menu del sito ..."), un indirizzo già usato non si tocca. Su misura fa le sue quattro domande e compone in
  bozza (`kit_costruisci()` con l'opzione `bozza`, `partenza_carica()`).
- **Elimina tutte le personalizzazioni.** Un pulsante rosso nel riquadro apre una finestra di conferma con cosa viene tolto (pagine, articoli,
  menu, header e footer, stile e tema, media, form, newsletter e contatti, altri utenti, impostazioni, dati degli addon, versioni) e cosa
  resta (il proprio utente, nome e indirizzo del sito, licenza e console, aggiornamenti automatici, registro della sicurezza, copie del
  sito). Vuole la password dell'amministratore e la spunta "Ho capito". Prima di togliere il pannello fa una copia di tutto il sito; poi il
  sito torna come appena installato. Non si può usare sulla console Hubble (`partenza_azzera()`).
- I siti nati prima della 3.12.0 e ancora "in prova" tengono il riquadro di sempre (cambia tipo, Definitivo), con in più il pulsante per
  eliminare le personalizzazioni. Nei Primi passi il passo "Il tipo di sito è definitivo" compare solo per loro.
- Manuale tecnico 100, manuale generale (installazione e dashboard), `prove/prova-3120.js`, gruppo 113 degli attacchi.

## 3.11.0 (11 dicembre 2026) - L'header che non lampeggia, i moduli dei siti in Hubble, il database in sola lettura

Tre richieste di Danilo nella stessa versione.

- **L'header non lampeggia più** (segnalazione di Danilo con un video: in alcuni momenti l'header dei siti spariva per un istante e si vedeva
  il testo della pagina sotto). L'header fisso in alto non usa più la sfocatura del fondo (`backdrop-filter`), che in Chrome, con
  un'animazione nella pagina, a volte non veniva disegnata; il fondo dell'header ora è pieno, senza tema e in tutti i temi. Manuale dei
  temi 7.4, manuale tecnico 99, `prove/prova-3110-header.js`.
- **I moduli personalizzati dei siti in Hubble** (richiesta di Danilo: "anche in hubble sia evidenziata la presenza di moduli nel sito").
  Il rapporto che il sito manda alla console ha una voce nuova `moduli`: quanti moduli personalizzati ha, i primi 20 con nome, nome leggibile,
  versione, acceso o fermo, e se la spunta "Aggiorna da solo anche se il sito ha moduli suoi" è accesa; mai percorsi, codice o contenuto dei
  file. Nella console: l'etichetta "Moduli suoi: N" nell'elenco di Sito e nelle tessere di Insieme, il filtro "Con moduli suoi"
  (`?f=moduli`), il riquadro "Moduli personalizzati" nella scheda del sito con cosa significa e cosa fare, il semaforo Aggiornamenti giallo
  "Da aggiornare a X, ha moduli suoi" quando c'è una versione nuova che il sito non installerà da solo (con "Apri il pannello del sito" e
  "Aggiorna comunque"), la riga "Moduli personalizzati" nel rapporto del mese. Il cliente in sola lettura vede tutto senza pulsanti. I siti
  prima della 3.11.0 non mandano la voce: per loro niente cambia. Manuale della sicurezza, capitolo 43 ("I siti con moduli personalizzati",
  schermate `3110-h-elenco.jpg` e `3110-h-scheda.jpg`); manuale tecnico 97; protocollo di Hubble; `prove/prova-3110-h.js` (60), gruppo di
  attacchi 111 (`prove/attacchi-3110-h.js`, 41).
- **Impostazioni > Database (sola lettura)** (richiesta di Danilo): l'amministratore guarda i dati del sito con una query SQL che legge
  (SELECT, SHOW, DESCRIBE, EXPLAIN, WITH). Password da confermare ogni 15 minuti; query controllata prima di partire e poi eseguita in una
  transazione di sola lettura per al massimo 5 secondi; 500 righe e 300 caratteri per cella; password, token, chiavi e codici segreti
  mostrati come `••••`, anche nel CSV; un clic su una tabella per vederne le prime 50 righe; CSV con punto e virgola; le ultime 10 query;
  ogni query, anche rifiutata, nel registro di Sicurezza. `includes/sql-lettura.php`, `admin/sql-lettura.php`, manuale sicurezza
  capitolo 60, tecnico 98, `prove/prova-3110-s.js`, gruppo 112 degli attacchi.

## 3.10.0 (11 dicembre 2026) - Il sito con moduli suoi che non è aggiornato si vede subito

Scelta di Danilo dopo la 3.9.0: sui siti con moduli personalizzati l'aggiornamento da solo resta spento di partenza, ma la dashboard deve
dire in modo evidente che il sito non è aggiornato e di procedere quanto prima.

- **Avviso "Il sito non è aggiornato"** in cima alla dashboard (solo amministratore, non si chiude): la versione del sito, quella nuova e da
  quanti giorni è uscita, il perché (i moduli personalizzati con il nome, l'aggiornamento automatico non riuscito o spento) e "Aggiornalo
  quanto prima", con "Scarica e prepara l'aggiornamento" (o "Aggiorna adesso"), "Guarda i moduli" e "Aggiornamenti automatici". Se la
  versione è già scaricata, porta ad Aggiornamenti per premere Applica ora.
- **Spunta "Aggiorna da solo anche se il sito ha moduli suoi"** in Impostazioni > Aggiornamenti, solo sui siti con moduli, spenta di
  partenza. Accesa, il sito si aggiorna di notte come gli altri; un pacchetto che volesse cambiare la cartella dei moduli non si installa
  da solo, e Riprova c'è anche qui.
- Impostazioni > Aggiornamenti al telefono non scorre più di lato quando i percorsi delle cartelle sono lunghi.

## 3.9.0 (11 dicembre 2026) - I moduli personalizzati nel pannello e l'aggiornamento automatico di notte

Richieste di Danilo: l'aggiornamento automatico deve essere già acceso alle 03:00 di notte; e, davanti a un sito che non si aggiornava da
solo perché ha un modulo scritto apposta, dal pannello si deve sapere che ci sono moduli personalizzati e cosa fanno, poterli fermare per
provare il sito senza di loro ed eliminarli con una conferma.

- **Moduli personalizzati** (Impostazioni, solo amministratore, solo sui siti che ne hanno): una carta per ogni modulo della cartella
  `moduli/`, con lo stato e in breve cosa fa. La scheda di ogni modulo dice cosa fa (la descrizione, chi lo ha scritto, versione, file),
  **dove entra in gioco** (gli agganci al sito detti in parole, i widget e le pagine che li usano, le pagine e le voci del pannello, i
  lavori programmati), **da cosa dipende** (parti del CMS, addon, estensioni di PHP, siti esterni, impostazioni), **i suoi dati** (le
  tabelle con le righe) e **gli ultimi errori** di PHP che vengono dai suoi file.
- **Ferma e Riaccendi**: un modulo fermo non gira più, il sito si vede senza di lui e i suoi dati restano. Serve a capire se un problema
  viene da lì.
- **Elimina il modulo**, con il nome della cartella scritto a mano, la password e la conferma: prima una copia zip, che si scarica o si
  rimette (il modulo torna fermo). Le tabelle restano.
- **Riquadro in dashboard** con i moduli del sito, e in Aggiornamenti il motivo per cui gli automatici non partono dice quali moduli e
  porta alla pagina.
- **Aggiornamento automatico di notte**: si accende una volta su tutti i siti, dalle 03:00, anche dove era spento o spostato; dopo
  resta la scelta del pannello. Le versioni nuove si installano solo fra le 3 e le 6 (le tre ore da "Dalle ore"), anche dal cron. Se per
  tre notti nessun giro cade in quelle ore, la versione si installa al primo giro dopo e il registro lo dice ("Fuori dalla notte").
- Il ponte del motore degli aggiornamenti (`moduli/plume-motore`), se è rimasto da una versione vecchia, non ferma più gli aggiornamenti
  automatici.

## 3.8.0 (11 dicembre 2026) - Il menu del telefono e il conteggio delle installazioni

Segnalazione di Danilo: dal telefono il menu a panino "non funziona". Il pannello si apriva, ma era più alto dello schermo: le ultime
voci restavano fuori e non si raggiungevano nemmeno scorrendo la pagina; e toccando una voce che porta a un punto della stessa
pagina il menu restava aperto e copriva il contenuto. Richiesta di Danilo: vedere dal pannello del sito ufficiale quante
installazioni di plumeCMS sono online, con un numero vero (quello di prima era troppo alto).

- **Il menu del telefono si usa tutto**: aperto non va oltre il fondo dello schermo e scorre dentro, così ogni voce si raggiunge. Vale
  per il menu dell'editor (widget Menu dell'header) e per quello classico dei siti senza header costruito.
- **Il menu si chiude da solo** dopo aver toccato una voce, con Esc e toccando fuori. Il file nuovo `sito/assets/menu-telefono.js`
  arriva solo nelle pagine che hanno il menu del telefono; senza JavaScript il menu funziona come prima.
- **Installazioni di plumeCMS nella dashboard** del sito ufficiale (riquadro nuovo, solo amministratore): siti online adesso, nuovi in 7
  giorni, visti una volta sola, l'andamento giorno per giorno e le versioni più usate. Online vuol dire: si è fatto vivo negli ultimi
  7 giorni ed è stato visto in almeno due giorni diversi.
- **Il conteggio riparte da zero** una volta sola, al primo uso dopo l'aggiornamento: dentro c'erano siti di prova e siti visti un
  giorno solo.
- **I siti di prova e in locale non si contano più** (localhost, 127.0.0.1, nomi che finiscono in .local o .test, reti private): chiedono
  la versione nuova come sempre, ma senza il numero anonimo.

## 3.7.0 (10 dicembre 2026) - Gli ordini per gli altri programmi e l'avviso dei corsi completati

Richiesta di Danilo: un altro programma che si collega al sito deve poter leggere gli ordini del negozio e sapere quando una persona
finisce un corso, senza dover chiedere ogni volta.

- **API degli ordini** (`/api/ordini.php`, addon Vetrina acceso): con una chiave di Impostazioni > Collegamenti che ha il permesso
  "Ordini: leggi". Di partenza dà gli ordini pagati, dal più vecchio (anche quelli poi spediti, consegnati o annullati), 50 per pagina;
  `dal` e `al` (un giorno, o un giorno con l'ora per chiedere solo i nuovi), `stato` (nuovo, pagato, spedito, consegnato, annullato,
  tutti), `numero` per un ordine solo, `pagina` e `per_pagina` (fino a 100). Ogni ordine ha la stessa forma dei webhook degli ordini:
  chi li riceve usa lo stesso codice. Solo lettura (GET), errori in parole, ogni chiamata nel Registro delle integrazioni.
- **Avvisa altri programmi** (Impostazioni > Collegamenti): fino a 5 indirizzi https che ricevono gli eventi degli addon, firmati come i
  webhook degli ordini (X-Plume-Firma, X-Plume-Id, nuovi tentativi per un giorno). Il segreto si vede una volta sola e si può
  rigenerare; "Manda una prova" manda un esempio. Nel riquadro "Gli indirizzi" c'è anche quello dell'API degli ordini, con l'esempio.
- **Corsi online 1.3.0**: quando una persona completa un corso parte l'avviso `corso.completato` con il corso, la persona, il codice del
  certificato con l'indirizzo per verificarlo e la data. Una volta sola per persona e corso: rifinire il corso non lo rimanda.
- Gli addon possono dichiarare i loro eventi (filtri `integrazioni_eventi` e `integrazioni_evento_esempio`).

## 3.6.1 (10 dicembre 2026) - I manuali impaginati di nuovo

Richiesta di Danilo: nei PDF dei manuali niente deve spezzarsi fra due pagine, ogni capitolo comincia su una pagina nuova, le
schermate più alte della pagina si rimpiccioliscono in proporzione. Il CMS non cambia: cambiano i sei PDF.

- **Ogni capitolo su una pagina nuova**, in tutti e sei i manuali (nel manuale CRM anche ogni sezione).
- **Niente più pezzi spezzati**: schermate con la loro didascalia, riquadri, tabelle corte, blocchi di codice, voci degli elenchi,
  titoli con quello che segue. I passi numerati stanno sulla stessa pagina della schermata che spiegano. Le due tabelle più lunghe di
  una pagina vanno a capo fra una riga e l'altra, con l'intestazione ripetuta.
- **Schermate rimpicciolite in proporzione** quando non ci stanno: mai deformate, mai tagliate, sempre intere in una pagina.
- **Indice con i numeri di pagina** e segnalibri nel PDF.
- Prima della 3.6.1 le schermate non diventavano mai figure (pandoc andava a capo dentro il tag): niente didascalie e nessuna regola
  sulle immagini. Controllo pagina per pagina in `tools/manuali-controllo.js`.
- Tolto ogni riferimento all'addon che mandava i form a un CRM esterno (tolto nella 2.49.0).

## 3.6.0 (10 dicembre 2026) - Il negozio per servizi e aziende, collegare altri programmi, ricerca completa
- **Vetrina: servizi e pacchetti digitali, aziende, carta e altri programmi** (addon 1.1.0, tutto facoltativo: un negozio che non
  le usa resta com'era).
  - **Codice prodotto** (SKU) facoltativo sul prodotto e su ogni variante, unico nel negozio (prodotti e varianti insieme): un
    doppione non si salva e il pannello dice quale prodotto lo usa. Il codice va nelle righe dell'ordine, nell'email al negozio,
    nell'esportazione e nei webhook.
  - **Senza consegna (digitale o servizio)**: un carrello di soli prodotti così non chiede consegna né indirizzo, non ha spese di
    spedizione e non offre il pagamento alla consegna. Un carrello misto resta come prima.
  - **Privato o Azienda** nella richiesta d'ordine (Impostazioni del negozio > Fattura alle aziende, spenta di partenza): ragione
    sociale, partita IVA con la cifra di controllo (prefisso IT facoltativo, aziende di altri paesi con le due lettere), codice
    fiscale, codice destinatario SDI o PEC, sede. Nella scheda dell'ordine (campi da copiare), nell'email al negozio e nel CSV.
  - **Esporta in CSV** in Vetrina > Ordini: una riga per prodotto, con i filtri scelti; niente formule nelle celle.
  - **Webhook sugli ordini**: fino a cinque indirizzi https, segreto per indirizzo mostrato una volta e rigenerabile, eventi a
    scelta (di partenza Pagato e Annullato), Manda una prova. Invio firmato con la coda e i tentativi delle integrazioni: lo
    stesso evento ha sempre lo stesso identificativo.
  - **Innesco "Paga un ordine del negozio"** nelle automazioni, per qualunque ordine, per un prodotto o per il codice di una
    variante. Una volta sola per ordine, mai per un ordine annullato prima del pagamento; entra solo un contatto già iscritto.
  - **Carta con Stripe Checkout**: chiavi cifrate nelle Impostazioni del negozio, sessione creata dal server, l'ordine diventa
    Pagato da solo alla conferma firmata di Stripe (una volta sola anche se Stripe la rimanda), un rimborso intero lo annulla,
    un pagamento abbandonato lo lascia Nuovo con "Paga con la carta" per riprovare.
  - Nucleo: gli inneschi degli addon con un id accettano id grandi e col segno meno (`nl_inneschi_validi()`).
- **Collegare altri programmi** (Impostazioni > Collegamenti, solo amministratore): chiavi API con i permessi (Contatti: scrivi, Contatti:
  leggi, Ordini: leggi), mostrate una volta sola e salvate solo come impronta, revoca immediata, "ultima volta usata"; 120 chiamate al minuto
  per chiave, indirizzo fermato per 10 minuti dopo 30 chiavi sbagliate.
- **API dei contatti** (`/api/contatti.php`): crea o aggiorna un contatto per email con nome, cognome, attributi, liste, tag da aggiungere e
  da togliere e il consenso con data e fonte; legge un contatto per email. Niente doppioni, la lista nera non si riscrive mai, senza
  consenso il contatto entra solo nel CRM; i tag fanno partire "Riceve un tag". Errori in parole, in JSON.
- **Webhook firmati in coda** per chi li userà (`integrazioni_webhook_accoda()`): firma `sha256` di "tempo.corpo", stesso `X-Plume-Id` a ogni
  tentativo, nuovi tentativi dopo 1, 5, 15 e 60 minuti, 6 e 24 ore, Riprova a mano; solo https e mai indirizzi interni. Il passo Webhook delle
  automazioni manda anche `X-Plume-Evento`, `X-Plume-Tempo` e `X-Plume-Id` (la firma resta quella di prima).
- **Registro delle integrazioni** (Impostazioni, solo amministratore): chiamate ricevute e webhook inviati per 90 giorni, con filtri e
  Riprova; mai chiavi né segreti; si pulisce dal giro quotidiano.
- **Il foglio dei colori** `/tema/colori.css`: i colori, i caratteri e gli angoli di Stile del sito come variabili CSS (`--plume-colore-...`),
  da usare in un'app esterna; memoria di 5 minuti, aperto a ogni sito. Nginx: riga nuova nell'esempio.
- **Corsi 1.2.0**: un tag facoltativo a chi finisce il corso (una volta sola) e l'innesco "Completa un corso" nelle automazioni, con il
  corso facoltativo.
- Manuale sicurezza, capitolo 58 "Collegare altri programmi"; manuale marketing, capitolo 38 (il tag dei corsi).
- **La ricerca trova anche gli articoli esclusi da Google** (segnalazione di Danilo: "la ricerca sul sito deve ritornare un risultato
  corretto, compresi gli articoli che google non ha"). Il widget Cerca negli articoli e la sua richiesta `api/articoli.php?azione=cerca`
  li trovano come già faceva la pagina dei risultati `/?s=`; i Pulsanti delle categorie, con una categoria scelta, li mostrano nella
  Griglia di articoli e in Ultimi articoli, come la pagina della categoria e il numero accanto al pulsante. Restano fuori come prima bozze,
  programmati, rediretti e contenuti "solo per i membri"; sitemap, feed, llms.txt, la pagina del blog, "Tutte" e i widget senza pulsanti
  non cambiano. File: `includes/cerca-articoli.php` (`wq_contenuti()`), `includes/editor-widget-extra-c.php` (`ewx_griglia_disegna()`),
  `includes/editor-widget.php` (`editor_articoli_disegna()`). Manuale tecnico 92 (e due righe dei capitoli 88 e 89), manuale widget 57,
  manuale generale (Esclusi da Google, La pagina dei risultati); prove `prova-350-widget.js`, `prova-351.js`, `attacchi-350-w.js`,
  gruppo 107 (`prove/attacchi-360-c.js`).
- **Sito di plumeCMS: la Documentazione con i frontespizi dei manuali** (richiesta di Danilo). Ogni manuale è il suo frontespizio, grande e
  cliccabile, con titolo, cosa c'è dentro, numero di pagine e pulsante; tre per riga, uno per riga al telefono. Le immagini le fa
  `sito-plumecms/frontespizi.js` con le stesse tavole dei PDF. `prove/prova-sito-plumecms.js` con i controlli della pagina nuova.
- Prove: `prove/prova-360-a.js`, `prove/attacchi-360-a.js` (gruppo 105), `prove/prova-360-b.js`, `prove/attacchi-360-b.js` (gruppo 106),
  `prove/attacchi-360-c.js` (gruppo 107). Manuale tecnico, capitoli 90, 91 e 92.

## 3.5.1 (9 dicembre 2026) - Pulsanti delle categorie con Ultimi articoli, risultati della ricerca con le schede del blog
- **Pulsanti delle categorie anche su Ultimi articoli** (richiesta di Danilo): i pulsanti filtrano anche il widget Ultimi articoli,
  come la Griglia di articoli: senza ricaricare, con il conteggio, l'indirizzo con `?cat=` che funziona anche senza JavaScript, il
  pulsante scelto segnato per i lettori di schermo e il pulsante Indietro. Si collegano al primo elenco di articoli della pagina
  (Griglia o Ultimi articoli) o a quello con l'ID CSS scritto ("Collega all'elenco con questo ID"). Un Ultimi articoli senza i
  pulsanti nella pagina esce identico a prima.
- **La pagina dei risultati della ricerca con le schede del blog**: `/?s=parola` mostra i risultati come la pagina del blog. Se il
  Blog è fatto con l'editor e ha un Ultimi articoli o una Griglia di articoli, con quel widget e le sue impostazioni; altrimenti con
  le schede del blog di sempre. Le pagine trovate hanno la stessa scheda, con "Pagina" e senza data. Oltre i 30 risultati, le pagine
  1, 2, 3 (`&pagina=N`), mai su Google. Restano il titolo, la casella, le regole di sempre (mai bozze, programmati, riservati ai membri,
  pagine escluse da Google), il messaggio quando non trova niente e la vista `cerca` dei temi, che riceve in più `$pagina`, `$pagine`
  e `$quanti`. "Vedi tutti i risultati" del widget Cerca negli articoli porta qui.
- File: `includes/editor-widget.php` (`editor_articoli_disegna()`), `includes/cerca-articoli.php`, `includes/editor-widget-cerca.php`,
  `sito/assets/cerca-articoli.js`, `includes/sito-mappa.php` (`sito_blog_widget_elenco()`), `sito/viste.php` (`vista_cerca_pagina()`,
  `vista_scheda()`), `sito/index.php`, `includes/editor-widget-extra-c.php`, `includes/nucleo-schede.php`, `includes/temi.php`.
- Prove: `prove/prova-351.js`, `prove/attacchi-351.js` (gruppo 104), con `prove/cerca350-cli.php` (`semina-351`, `blog-editor`,
  `blog-classico`). Manuale widget, capitolo 57; manuale generale, capitolo 55 (La pagina dei risultati); manuale dei temi.

## 3.5.0 (8 dicembre 2026) - Cercare e filtrare gli articoli
- **Cerca negli articoli**, widget nuovo nel gruppo "Dal sito": una casella che mostra gli articoli mentre si scrive (dalla seconda
  lettera, con un'attesa di un quarto di secondo), con la parola trovata evidenziata, maiuscole e accenti che non contano, frecce,
  Invio ed Esc, il messaggio quando non trova niente e "Vedi tutti i risultati" verso la ricerca del sito. Nell'editor: testo
  d'esempio, da 1 a 20 risultati, da 1 a 4 lettere per cominciare, dove cercare, una categoria sola, immagine, data, categoria e
  riassunto da mostrare, e lo stile di casella, lista ed evidenza. Senza JavaScript è il modulo di ricerca di sempre.
- **Pulsanti delle categorie**, widget nuovo nel gruppo "Dal sito": filtrano la Griglia di articoli della pagina senza ricaricarla
  ("Tutte" più le categorie, o solo quelle scelte), con il conteggio facoltativo, la paginazione che conta solo gli articoli filtrati,
  l'indirizzo che si può condividere (`?cat=`) e il pulsante Indietro che torna alla categoria di prima. Si collegano alla prima
  griglia della pagina o a quella con l'ID CSS scritto. Forma a pillola, rettangolo o sottolineata, allineamento, colori normali e
  del pulsante scelto, spazio, riga che scorre di lato al telefono. Senza JavaScript sono link alle pagine delle categorie.
- Escono solo gli articoli pubblicati: mai bozze, programmati, esclusi da Google e "solo per i membri". I dati arrivano da
  `/api/articoli.php`, con un limite di richieste per indirizzo e una memoria breve e privata. Una pagina senza i due widget esce
  identica a prima. 161 widget.
- File: `includes/cerca-articoli.php`, `includes/editor-widget-cerca.php`, `api/articoli.php`, `sito/assets/cerca-articoli.css`,
  `sito/assets/cerca-articoli.js`; toccati `includes/editor-widget-extra-c.php` (la Griglia), `includes/editor.php`,
  `includes/editor-controlli.php`.
- Prove: `prove/prova-350-widget.js`, `prove/attacchi-350-w.js` (gruppo 103), con `prove/cerca350-cli.php`. Manuale widget,
  capitolo 57.
- Manuale sicurezza, capitolo 43: le schermate di Sito con le caselle, della conferma e dell'aggiornamento in corso rifatte sulla
  console della 3.4.0 (`tools/manuale-uso-schermate-hubble.js`, con `SOLO_SITI=1` solo queste tre).

## 3.4.0 (8 dicembre 2026) - La console Hubble in due modi, la dashboard a scelta e i frontespizi dei manuali
- **La dashboard la scegli tu** (richiesta di Danilo): ogni riquadro, Primi passi e i riquadri degli addon compresi, ha la croce
  "Togli dalla dashboard"; **Personalizza la dashboard** apre una finestra con tutti i riquadri, accesi e no, con Aggiungi, Togli
  e Torna come prima. La scelta è per utente (impostazione `dashboard_riquadri_<id>`), si salva con un modulo e il gettone e
  funziona anche senza JavaScript. Nove riquadri nuovi da aggiungere: Scorciatoie, Ultimi contenuti modificati, Bozze da finire,
  Messaggi dei form recenti, Iscritti alla newsletter (otto settimane), Visite di oggi (con le Statistiche), Spazio usato,
  Prossimi cambi del palinsesto, Link rotti. Gli avvisi non si tolgono; il redattore vede solo quello che può aprire; un sito che si
  aggiorna e non tocca niente vede la dashboard di prima. File: `admin/index.php`, `admin/includes/dashboard-riquadri.php`,
  `admin/includes/dashboard-nuovi.php`.
- **I manuali dalla barra in alto** (richiesta di Danilo): il pulsante **Manuali** in ogni pagina del pannello apre l'elenco dei sei
  PDF (generale, widget, marketing, CRM, sicurezza, temi) dal sito ufficiale, in una scheda nuova; tastiera (frecce, Esc), clic
  fuori, telefono. Informazioni usa lo stesso elenco. File: `admin/includes/admin-header.php`, `admin/includes/manuali.php`,
  `admin/assets/pannello.js`, `admin/assets/css/admin.css`, `admin/informazioni.php`.
- Prove: `prove/prova-340-dashboard.js`, `prove/attacchi-340-d.js` (con `prove/dashboard340-cli.php`).
- **Frontespizi nuovi per i sei manuali in PDF**: ogni volume ha una tavola vettoriale a piena pagina, al vivo, nel blu notte di
  plumeCMS con luci ciano e viola e la piuma come segno ricorrente (generale: la piuma che si scioglie in una nebulosa; widget: un mosaico
  di tessere; marketing: onde e rotte di luce; CRM: una costellazione di persone; sicurezza: uno scudo di luce e anelli orbitali; temi: un
  prisma che scompone la luce in palette). Titolo grande, "Volume N di 5", versione e data; testo sopra un velo scuro, contrasto oltre 5:1.
  Disegnate da codice (`tools/copertine/copertine.js`), senza immagini prese da fuori.
- **Manuali in PDF a grandezza piena**: una schermata fuori da una figura (in un elenco o in una tabella) faceva rimpicciolire tutto il
  PDF dei cinque volumi d'uso a circa il 70%. Ora il testo esce a 10 pt come previsto (più pagine: il generale passa da 115 a 140).
- Il numero di pagina in basso ora lo fa il foglio di stile della stampa: la prima pagina resta senza numero.
### Hubble, la console in due modi
Solo nella console (zip `hubble.plumecms-3.4.0.zip` e `hubble.plumecms-3.4.0-aggiornamento.zip`); addon hubble 2.0.0.
- In alto l'interruttore **Insieme | Sito** (tasto G) e la ricerca "Cerca un sito o scrivi un comando..." (Ctrl+K, Cmd+K sul Mac).
- **Insieme** (era il Riepilogo, in `/hubble/`): i numeri Siti, Da sistemare, Da guardare, A posto, Da aggiornare e l'ultima versione
  ufficiale; i sei controlli (Online, Certificato, Aggiornamenti, Sicurezza, Spazio, Motori) contati su tutti i siti, una barra per
  controllo con rossi, gialli e verdi che porta ai siti con quel controllo da sistemare; una tessera per sito con i sei pallini e la
  versione, prima i rossi e i gialli; "Da fare adesso" a destra. I numeri e i grafici di prima restano in "Andamento", piegato in fondo.
- **Sito** (`/hubble/siti/` e `/hubble/sito/<sito>/`): a sinistra l'elenco con i sei pallini accanto al nome, dai rossi ai verdi, con i
  filtri, le etichette, la ricerca e le caselle delle azioni di gruppo di sempre; a destra la scheda del sito: indirizzo, versione,
  cliente, la striscia dei sei semafori grandi, "Cosa fare" sotto il semaforo rosso o giallo scelto con l'azione pronta, le azioni
  (Aggiorna, Aggiorna comunque, Fai la copia, Pulisci, Rapporto del mese, Aggiungi una nota), la cronologia unica del sito e sotto tutti
  i dettagli di prima. Da un sito all'altro senza ricaricare la pagina; senza JavaScript sono link normali.
- Tasti: J e K il sito dopo e quello prima, da 1 a 6 un semaforo, G Insieme o Sito, / la ricerca; mai mentre si scrive in un campo.
- La barra dei comandi cerca siti e azioni ("aggiorna studio", "aggiorna tutti quelli da aggiornare", "apri il pannello di ...",
  "rapporto di ..."); i comandi che cambiano un sito chiedono sempre la conferma di sempre.
- Al telefono prima l'elenco, poi la scheda a tutta pagina con "Torna ai siti". Il cliente in sola lettura vede i due modi senza
  caselle né azioni; i siti oltre il limite restano solo nome e indirizzo (che si apre dall'elenco), con "Chiedi il rinnovo".
- Nuovo filtro nell'indirizzo `?f=verdi` (la tessera A posto) e `?c=<controllo>` (le barre dei controlli).
- Un sito con un rapporto salvato a metà non ferma più l'elenco dei siti e Insieme: esce giallo con "Rapporto non leggibile".

## 3.3.1 (7 dicembre 2026) - La pagina Funzionalità rifatta

Il CMS non cambia: questa versione rifà la pagina Funzionalità del sito di plumeCMS (richiesta di Danilo, dalla tavola che ha approvato).
Lo zip del CMS e quello di aggiornamento sono uguali alla 3.3.0 tranne il numero di versione.

### Il sito di plumeCMS
- Funzionalità apre con "Le cose che gli altri CMS non hanno. Qui sono già dentro." e l'indice delle otto cose.
- Otto fasce, una per cosa (AI collegate, palinsesto, Hubble, CRM, aggiornamenti che tornano indietro, il sito che si corregge, SEO e AEO,
  159 widget), ognuna con tre punti, il riquadro "Di solito" e la schermata vera del pannello.
- "Le cose di sempre, fatte bene": dieci tessere (editor, 31 temi, newsletter, form e popup, sicurezza, addon, social, copia del sito,
  il tuo marchio, l'italiano) e l'invito finale.
- Schermate nuove: palinsesto, area dei commerciali al telefono, aggiornamenti automatici, Stile del sito che corregge il contrasto,
  "I motori riescono a leggere il sito?", l'elenco dei widget dell'editor. Le immagini che nessuna pagina usa più escono dal pacchetto.
- Titolo e descrizione per Google, In breve e la novità della pagina Scarica.

## 3.3.0 (7 dicembre 2026) - Il manuale in cinque volumi

Il manuale d'uso si divide per argomento in cinque volumi, ognuno con il suo PDF; e il confronto delle versioni si legge bene in tutti
e quattro gli aspetti del pannello.

### Il manuale d'uso in cinque volumi
- `docs/manuale-generale.md`: il pannello, articoli e pagine, immagini, stile e temi, header e footer, menu, file da scaricare, SEO e
  AEO, AI collegate, il marchio, il palinsesto, la checklist finale e i problemi frequenti (capitoli 1-7, 12-17, 22, 23, 41, 45, 52-56).
- `docs/manuale-widget.md`: l'editor visuale e tutti i widget (capitoli 8-11 e 46-51).
- `docs/manuale-marketing.md`: form, popup, newsletter, social e gli addon (capitoli 18-21, 31-38 e 40).
- `docs/manuale-crm.md`: il CRM e l'area dei commerciali (capitolo 44).
- `docs/manuale-sicurezza.md`: utenti, email, cron, sicurezza, aggiornamenti, copie, Controlla il server e Hubble (capitoli 24-30, 39 e 43).
- I capitoli tengono lo stesso numero in tutti i volumi; ogni volume si apre con il riquadro "I cinque volumi" e un rimando a un altro
  volume dice in quale ("capitolo 27, manuale sicurezza").
- Cinque PDF (`manuale-generale.pdf`, `manuale-widget.pdf`, `manuale-marketing.pdf`, `manuale-crm.pdf`, `manuale-sicurezza.pdf`) al posto
  di `manuale-uso.pdf`; il manuale dei temi resta com'è.
- Il pannello Informazioni elenca i sei manuali con cosa c'è dentro.
- L'aggiornamento toglie `docs/manuale-uso.md` dai siti.

### Il confronto delle versioni leggibile in ogni aspetto
- Le intestazioni della tabella del confronto (Campo, Prima, Dopo) avevano un grigio fisso: in Cosmo e Lavagna sotto il contrasto minimo,
  in Bottega al limite. Ora il confronto prende i colori dell'aspetto (testo, fondo delle testate, riquadro, verde e rosso del pannello)
  in Editor > Versioni, nel pannello Revisioni dell'editor e in Guarda la differenza del palinsesto.

### Il sito di plumeCMS
- Documentazione con un riquadro per volume e "Quale volume aprire"; Download con i cinque volumi; piede, Domande frequenti e
  Installazione con il manuale generale. `/scarica/manuale-uso/` porta al manuale generale e il PDF unico si toglie.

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

## 3.1.0 (5 dicembre 2026) - Più punti nelle analisi dei siti: accessibilità e telefono, dati dell'attività, velocità, SEO e AI

La 3.1.0 nasce da due analisi automatiche fatte su due siti costruiti con plumeCMS (voto 7 su 10 tutti e due): i punti persi erano
quasi gli stessi, quindi difetti del prodotto. Quattro pacchetti li correggono per tutti i siti: accessibilità e telefono, dati
dell'attività e obblighi di legge, velocità rifinita, SEO e AI. I siti aggiornati prendono le correzioni da soli; le pagine cambiano
solo dove la correzione lo vuole (asterischi nei form, misure al telefono, la riga dei dati dell'attività dove ci sono i dati,
paginazione e autore negli articoli).

### Accessibilità e telefono (pacchetto A)

Dai rapporti di analisi automatica su due siti fatti con plumeCMS: gli stessi difetti in tutti e due, quindi del prodotto.
Valgono per tutti i temi; i siti aggiornati li prendono da soli, senza niente da fare a mano.

- **Campi obbligatori**: ogni campo con `required` prende `aria-required="true"`, accanto all'etichetta compare l'asterisco
  (contenuto generato che il lettore di schermo non legge: il campo è già annunciato come obbligatorio) e sopra il modulo la riga
  "I campi con * sono obbligatori". Vale per il Modulo, il Modulo a passi, la Richiesta di prenotazione e i moduli degli addon:
  il lavoro lo fa un passo unico sulla pagina finita (`includes/accessibile-html.php`).
- **Titoli in ordine**: nei widget con un titolo il livello di partenza è "Automatico (consigliato)": un titolo che salta dei
  livelli rispetto a quello prima esce con `aria-level` del livello giusto, senza cambiare tag né misura. Un livello scelto a mano
  resta com'è, come i titoli scritti nel Testo e negli articoli. Un titolo vuoto non esce più come titolo.
- **Menu e regioni con nomi diversi**: due menu, due moduli o due riquadri con lo stesso nome prendono un numero ("Principale 2").
  Il widget Menu senza nome usa il nome del menu.
- **Caroselli**: le voci non sono più `li` con un ruolo che una voce di elenco non può avere; la traccia si raggiunge con la tastiera.
- **Contrasto**: Testo discreto di partenza un po' più scuro (`#768197`, era `#6f7a92`), anche in Aria e Bottega; il sito corregge da
  solo, quanto basta, i colori di testo di Stile del sito che non arrivano a 4,5 a 1 sugli sfondi, e Stile del sito dice quali
  (il valore salvato resta quello scelto). Le infografiche usano come testo e come pieno sotto il bianco una versione leggibile dei loro
  colori, anche con le tavolozze dei temi e con i colori liberi; il pulsante dell'Invito all'azione di partenza è rosso scuro; i link
  dei widget dentro il contenuto della pagina non diventano più ciano; i pulsanti di condivisione con i colori ufficiali chiari hanno il
  testo scuro; le parole del Testo che si rivela non ancora accese si leggono.
- **Telefono** (sotto 768 px): pulsanti, link del menu, briciole, paginazione, pallini dei caroselli e frecce alti almeno 44 px;
  "Vai al contenuto" nascosto finché non ci si arriva con la tastiera; testi di lettura, pulsanti, menu, piede e date a 16 px, occhielli
  a 14; nessuna pagina scorre di lato (buono regalo e zona servita si stringono).
- Pannello: Stile del sito > Colori ha l'avviso delle correzioni del contrasto; le tendine "Livello del titolo" hanno "Automatico
  (consigliato)".

### I dati dell'attività e gli obblighi di legge (pacchetto B)

Dai due rapporti di analisi: nei siti di un'attività mancavano in ogni pagina la ragione sociale, la Partita IVA e l'indirizzo, il link
all'informativa sui cookie, telefoni ed email cliccabili, e i dati per Google erano poveri.

- **Impostazioni > Dati dell'attività** (solo amministratore): una pagina per ragione sociale, Partita IVA, codice fiscale, REA, PEC,
  indirizzo, telefono, email, link alla scheda sulla mappa, pagamenti, fascia di prezzo, prenotazioni, pagine privacy e cookie. Niente
  doppioni: nome, ragione sociale e Partita IVA sono quelli di SEO e AEO (Chi sei sul web), indirizzo e contatti quelli della sede
  principale (scrivendo la città, se la sede non c'è, la crea). Il riquadro "Cosa manca e cosa non torna" dice cosa manca, se il nome nei
  dati per Google è quello del titolo della home e se i social del sito coincidono con quelli dei dati per Google, con un pulsante per
  sistemare. Un campo sbagliato resta segnato con la spiegazione, gli altri si salvano.
- **Una riga in fondo a ogni pagina**, sotto il footer e prima della firma: ragione sociale, Partita IVA, REA, indirizzo, telefono
  (`tel:`), email (`mailto:`), PEC, "Dove siamo", Privacy, Cookie. Accesa di partenza, i campi vuoti non escono, si spegne dalla pagina.
  Colori del tema, dentro un `<address>`, link alti almeno 24 px, va a capo al telefono. Non ripete quello che il footer mostra già.
- **Informativa sui cookie in bozza**: un pulsante crea la pagina con un testo di partenza (cookie tecnici, `plume_rifiuta`, banner,
  statistiche anonime, servizi esterni collegati, parti "Da completare"). Il link "Cookie" esce quando è pubblicata.
- **Dati per Google più completi**: con la sede principale indirizzo con CAP e città, coordinate, orari, telefono, email, mappa, fascia
  di prezzo; sempre pagamenti accettati, prenotazioni (ristorazione), codice fiscale se diverso, social mostrati nel sito uniti ai profili.
  Senza sede, senza dati nuovi e senza social nel footer il JSON-LD resta identico al byte.
- **Siti aggiornati**: con Partita IVA o indirizzo già scritti in SEO e AEO la riga compare da sola; altrimenti il sito resta identico e
  la dashboard chiede "Completa i dati dell'attività: la legge chiede la partita IVA in ogni pagina" (la spunta "Questo sito non è di
  un'attività" toglie la richiesta).
- Manuale d'uso: capitolo nuovo con 7 schermate. Manuale tecnico: capitolo nuovo. Prove: `prove/prova-310-attivita.js` (64),
  `prove/attacchi-310-attivita.js` (gruppo 96, 44).

### Velocità rifinita (pacchetto C)

Dal rapporto di analisi: foto molto più grandi di come si vedono, nessuna icona per iPhone, più fogli di stile che bloccano la
pagina, due rimandi per arrivare all'indirizzo giusto.

- **Le foto nella misura giusta.** Il `sizes` di ogni foto dell'editor nasce dalla sua colonna: larghezza utile della sezione
  (larghezza massima dello Stile del sito meno i margini), larghezza della colonna e spazio fra le colonne per telefono, tablet
  e computer, poi il widget (Immagine con la sua larghezza, gallerie e caroselli con le colonne, ritratti tondi della Squadra con
  la loro misura, logo). Per le 23 aperture con la foto la misura è stata presa nel browser disposizione per disposizione. Prima
  `sizes` diceva quasi sempre "tutto lo schermo".
- **Misure a passi piccoli.** Le copie WebP di ogni foto ora sono 64, 96, 128, 192, 256, 384, 480, 640, 768, 1024, 1200, 1600, 2048
  e 2560 pixel (prima 480, 768, 1200, 1600, 2560): da una alla successiva al massimo una volta e mezza, quindi il browser non scarica
  mai più di una volta e mezza quello che serve. Un ritratto da 140 px scaricava 480 px, ora 192.
- **Media, "Converti le foto vecchie".** Le foto caricate con le versioni di prima, e quelle JPEG e PNG dei temi, prendono le copie
  nuove e la WebP accanto, a giri brevi (dalla pagina, dal cron e una volta da sole dopo l'aggiornamento). L'originale non si tocca
  mai; SVG e GIF restano come sono; senza GD con WebP il riquadro lo dice e non fa niente. Solo l'amministratore.
- **Un foglio di stile solo.** I fogli del sito che bloccano la pagina (sito.css, i fogli dei widget, il tema, gli stili del sito
  scritti nella pagina) escono uniti in un file solo, nello stesso ordine, salvato una volta in `uploads/fogli-uniti/` e rifatto
  quando un foglio cambia. Le pagine restano identiche al pixel (provato con tre temi). Il CSS critico in linea non c'è: non si
  può fare senza rischio di cambiare l'aspetto.
- **Icona per iPhone.** 180x180 PNG con lo sfondo pieno, fatta da sola dall'icona dello Stile del sito o dal logo (altrimenti la
  piuma di plumeCMS), in ogni pagina e a `/apple-touch-icon.png`.
- **La prima foto** ha `loading="eager"` scritto, oltre a `fetchpriority="high"`.
- **Un rimando solo.** Il `.htaccess` ha due righe scritte da plumeCMS dall'indirizzo del sito: l'altra forma del nome (con o senza
  www) va subito all'indirizzo giusto, con https. Prima `http://www` faceva due salti. I siti aggiornati prendono le righe da soli
  (con una copia del `.htaccess` di prima in `aggiornamenti/`); cambiando l'indirizzo in Impostazioni le righe si riscrivono.
  Esempio per Nginx in `install/esempi/nginx.txt`.
- **Anteprima per i social a 1200x630.** Se la foto di og:image è più piccola o di altre proporzioni, la pagina dà una copia
  ritagliata al centro con le misure giuste.

### SEO e AI (pacchetto D)

I nove punti di un rapporto di analisi SEO, corretti in generale per tutti i siti.

- **Contenuti esclusi da Google**: avviso in dashboard ("N contenuti sono esclusi da Google: è voluto?"), pagina nuova SEO e AEO >
  Esclusi da Google divisa per tipo con il motivo e il pulsante per tornare a "indicizza", "È voluto" che fa tacere l'avviso finché
  l'elenco non cambia, una riga in "I motori riescono a leggere il sito?". La scelta resta della persona: niente cambia da solo.
- **Corretto**: un articolo rimesso a "Normale" dall'editor restava escluso da Google se era stato escluso dalla scheda (la colonna
  vecchia `noindex` non si aggiornava).
- Termini del glossario: regola nuova "Termini del glossario" in Indicizzazione per tipo (automatica = esclusi come prima); con
  "indicizza" anche l'indice del glossario si indicizza.
- **Pagine seguenti**: "Pagina N di M" piccolo nell'H1 dalla pagina 2 (blog, categorie, tag, archivi, pagina Blog dell'editor),
  introduzione del blog e descrizione della categoria solo a pagina 1, pagine N indicizzabili nella sitemap.
- **Paginazione** numerata accessibile: tutte le pagine fino a 15, oltre prima, ultima, le vicine e le decine, con Precedenti e
  Successivi (rel prev e next), pagina corrente con `aria-current`, puntini nascosti ai lettori di schermo.
- Elenco delle categorie in cima al blog quando i moduli non danno filtri loro: ogni categoria a un clic.
- **Link interni rotti** controllati dal giro quotidiano, a pezzi, solo dal database e dalla mappa del sito (niente richieste,
  niente peso sulle pagine visitate); avviso in dashboard con dove; in Salute dei link la correzione con un clic: redirect 301 verso
  una pagina scelta con "Scegli dal sito", oppure il link riscritto nel contenuto; "Controlla adesso".
- **robots.txt**: i robot delle AI non bloccati dichiarati con `User-agent` e `Allow: /` (le righe chiuse del predefinito restano per
  loro); i blocchi della persona restano; una sola riga Sitemap. Si spegne in Globale SEO.
- **Autore e data** negli articoli: "Scritto da" con il nome, `<time datetime>` con il fuso; nel JSON-LD l'autore con nome (e
  indirizzo se c'è), organizzazione quando è il nome del sito, datePublished e dateModified con il fuso; interruttore "Nascondi autore
  e data" che li toglie solo alla vista.
- **Descrizione per Google mai vuota**: descrizione del blog, poi del sito, poi l'inizio del testo; per le categorie "Gli articoli
  della categoria ..."; "Pagina N di M." sulle pagine seguenti.
- **Alt uguale al nome del file**: segnato come "alt da scrivere" in Media > Dati delle immagini (con la proposta e "Usa la
  proposta") e nella Tabella SEO (colonna "Alt da scrivere"); rifiutato al salvataggio; sul sito vince l'alt vero della libreria.
- **Ricerca**: il widget Ricerca ha l'aspetto "Lente che apre la casella" (details e summary: funziona senza JavaScript), nell'header
  di partenza delle installazioni nuove.
- SEO e AEO > Globale SEO, riquadro nuovo "Articoli, blog e robot delle AI" con i cinque interruttori.
- Prove: `prove/prova-310-seo.js` (36, con `prove/seo310-cli.php`), attacchi in `prove/attacchi-310-seo.js` (37); adattate
  `prova-paginazione-seo.js`, `prova-seo-proposte.js` e `prova-seo-265.js` dove i conti cambiano per scelta (sitemap con le pagine N,
  Precedenti e Successivi, categoria con la descrizione scritta dal sito, robots.txt con i robot permessi).

### Altro

- Contrasto dei temi: variabile nuova `--su-primario`, il colore del testo sopra il colore primario (i pulsanti dei widget di
  coinvolgimento la usano, di partenza bianco): scura in Autunno, Blu, Aula, Bussola, Diretta, Palco, Podio, Rete, Rosso e Scudo, dove il
  bianco stava sotto 4,5 a 1; nel Rosso i fondi velati dei widget schiariscono invece di scurire, nel Blu e nel Rosso le parole ancora
  spente del Testo che si rivela si leggono. La pagina con tutti i 159 widget passa il controllo del contrasto in tutti i 31 temi.
- Gruppi di attacchi 96 (accessibilità), 97 (dati dell'attività), 98 (velocità), 99 (SEO e AI).
- Manuale d'uso: parte quarta, capitoli 52-55, con 21 schermate `310-*`. Manuale tecnico: capitoli 80-83.

## 3.0.0 (5 dicembre 2026) - Il nuovo mondo plumeCMS + Hubble: licenze e pagamenti, il builder che sa fare di più, 46 widget nuovi

La 3.0.0 apre il nuovo mondo di plumeCMS. Il CMS resta gratis; chi vuole di più sblocca i blocchi con una licenza firmata, comprata
con la carta dal sito ufficiale (2.68.0-2.71.0: licenze firmate, limiti del piano gratuito, il tuo marchio per le agenzie, licenze di
prova e omaggio). Hubble, la console dei siti per i tecnici, ha la sua licenza dell'account: siti in più e il marchio dell'agenzia.
Questa versione aggiunge al builder sette capacità che valgono per ogni sezione e ogni widget, e 46 widget nuovi in cinque gruppi.
Una pagina che non usa niente di nuovo esce identica a prima.

### Il builder: sette capacità per ogni sezione e ogni widget

- **L'editor sa fare di più, per ogni widget e ogni sezione** (gruppo nucleo). Una pagina che non usa niente di questo esce identica
  al byte: provato aggiornando un sito 2.72.0 col kit Attività (HTML di tutte le pagine della sitemap uguale, 20 foto uguali tranne la
  ricerca al telefono a 1 livello).
  - **Quando si vede** (Avanzate di sezioni, colonne e widget): giorni della settimana, dalle ore alle ore (anche a cavallo della
    mezzanotte), dal giorno al giorno, membri entrati o no nell'Area riservata, chi arriva da una campagna (`utm_campaign`,
    `utm_source`), chi arriva da un sito. Sul sito un elemento che non si vede non è nell'HTML; nella tela si vede sempre, con
    un'etichetta viola. Le pagine con giorni e ore scadono nelle pagine pronte al prossimo cambio; quelle con campagna e provenienza
    non ci vanno.
  - **Testi diversi per chi arriva** in Titolo, Testo, Pulsanti e Invito all'azione: fino a dieci voci per campagna, sorgente,
    provenienza, prima visita o ritorno. Prima visita e ritorno solo con il consenso ai cookie, scambiati nel browser
    (`sito/assets/nucleo-visita.js`), così la pagina resta uguale per tutti.
  - **Inserisci un dato del sito**: il pulsante "{ }" accanto ai campi di testo e ai link mette `{{dato:telefono}}`, l'email,
    l'indirizzo, gli orari di oggi, il nome del sito, i dati di una sede o il prezzo di un prodotto della Vetrina. Si aggiorna da solo
    quando cambi il dato; un telefono o un'email in un link diventano un link per chiamare o scrivere.
  - **Sezioni globali**: Salva come sezione globale (Avanzate di una sezione), inserimento dal pannello Sezioni dell'editor, Modifica,
    Stacca, ed Editor > Sezioni globali con dove è usata, Rinomina, Stacca da tutte le pagine, Elimina. Un modello di tipo `globale`.
  - **Disegni delle schede** (Editor > Disegni delle schede, modello di tipo `scheda`): la scheda di articoli, prodotti ed eventi
    disegnata con l'editor e usata in Ultimi articoli, Griglia di articoli, Prodotti della Vetrina e Iscrizione agli eventi; campo vuoto =
    come prima. Aggancio per gli addon `nucleo_schede_registra()`.
  - **Prova A/B di una sezione** (solo amministratore): Crea la variante B, metà dei visitatori vede ognuna, si contano visite, moduli e,
    con le Statistiche, chiamate, email e WhatsApp; Editor > Prove A/B con il verdetto prudente (100 visite per variante e 20 contatti
    prima di dire qualcosa, poi prova z) e Tieni la A o la B. Niente cookie: impronta del giorno con un sale che cambia ogni giorno,
    nessun IP salvato, impronte cancellate il giorno dopo. Tabelle `wn_ab_prove`, `wn_ab_conti`, `wn_ab_totali`.
  - **Scrivi con l'AI** (Editor > Scrivi con l'AI, spento di partenza): accanto ai campi di testo scrive un testo nuovo o riscrive la
    parte scelta, nel tono del profilo di stile se c'è. Due formati di servizio, chiave cifrata e mai mostrata, solo https, limite di
    richieste all'ora per persona (tabella `wn_ai_uso`); la proposta si usa o si scarta, niente si salva da solo. **Provato solo con un
    servizio finto**, non con un servizio vero.
  - Agganci piccoli fuori dall'editor: `includes/moduli.php` (un modulo mandato conta per le prove A/B) e
    `addon/statistiche/includes/clic.php` (un clic sui contatti conta per le prove A/B), tutti e due dentro `try` e senza query se non
    ci sono prove aperte.
  - Prove: `prove/prova-300-nucleo.js` 100/100 in radice e in cartella, `prove/attacchi-300-nucleo.js` 54/54 (gruppo 90 degli attacchi),
    installazione 38/38 in radice e in cartella, aggiornamento da 2.72.0 13/13.

### Vendere: nove widget

- **Gruppo Vendere nell'editor, nove widget**, ognuno con un esempio pronto nella tela, Stile e Avanzate come gli altri, a posto al
  telefono e da tastiera, colori del tema:
  - **Preventivo veloce**: domande una alla volta (scelta, più scelte, numero, sì/no) con prezzi fissi, da... a... o che
    moltiplicano; prezzo indicativo mentre si risponde; la richiesta arriva in Invii dei form con le risposte e il prezzo rifatto dal
    sito.
  - **Prezzi mensili e annuali**: le carte dei prezzi con l'interruttore Mensile/Annuale e il risparmio calcolato; dati per Google con
    le offerte al mese e all'anno.
  - **Configuratore**: opzioni con sovrapprezzo, foto e disponibilità, prezzo che cambia, richiesta della configurazione; con la Vetrina
    le varianti vere del prodotto e "Aggiungi al carrello".
  - **Calcolatore**: rata, metri, risparmio, dosi o una formula libera (se, min, max, arrotonda, percentuali), calcolata con un
    valutatore del sito, mai con codice eseguito; uguale nel browser e senza JavaScript.
  - **Trova il servizio giusto**: tre o quattro domande che portano al servizio adatto; con le Statistiche, il conteggio dei risultati
    senza dati delle persone.
  - **Buono regalo**: importi a scelta o libero, messaggio e anteprima della carta; in **Newsletter e form > Buoni regalo** (pagina
    nuova, solo amministratore) "Segna pagato e genera" crea il codice e manda l'email con il buono da stampare; "Usa un buono" lo scala
    tutto o in parte. Il pagamento avviene fuori dal sito.
  - **Spesso scelti insieme**: due, tre o quattro prodotti della Vetrina con il totale e "Aggiungi tutti al carrello".
  - **Scarica in cambio dell'email**: un Download riservato dopo la doppia conferma, con l'iscrizione alla lista scelta.
  - **Pulsante di pagamento**: "Paga con PayPal" con il link PayPal.me o il pagamento classico con il conto (importo fisso o scritto
    da chi paga, valuta, quantità, pagine di ritorno); nessuno script di terzi; conto, link e importo li cambia solo l'amministratore. Il
    sito non riceve la conferma del pagamento: arriva da PayPal.
- Le configurazioni dei widget viaggiano firmate e il sito rifà sempre i conti: prezzi cambiati nella pagina, configurazioni manomesse
  o scadute, risposte inventate, invii da un altro sito non passano. Indirizzo nuovo `api/vendere.php`.
- Tabelle nuove, nate al primo uso: `vendere_buoni`, `vendere_limiti`, `vendere_trova`. Tre form di appoggio (spenti) per le
  richieste: Preventivi veloci, Richieste di configurazione, Buoni regalo.
- La CSP delle pagine con il pulsante di pagamento classico permette l'invio del form verso PayPal (`form-action`), solo lì.
- Prove: `prove/prova-300-vendere.js` (74 controlli in radice e in cartella, 75 con le schermate), attacchi gruppo 91
  (`prove/attacchi-300-vendere.js`, 31 controlli), aiuti `prove/vendere300-cli.php`. Manuale d'uso: capitolo dei widget per vendere con
  13 schermate. Manuale tecnico: capitolo dei widget per vendere.

### Locali e prenotazioni: dieci widget

- **Dieci widget nuovi** nel gruppo "Locali e prenotazioni" della tavolozza: Pulsante WhatsApp fisso, Orario settimanale dei corsi,
  Calendario degli eventi, Arriviamo da te?, Zona servita, Calendario disponibilità, Piantina della sala, Lista d'attesa, Posti
  rimasti, Biglietto da visita digitale.
- **Pulsante WhatsApp fisso**: nell'angolo, con il messaggio già scritto, un fumetto dopo qualche secondo (mai con "riduci il
  movimento"), il numero e gli orari dalla sede; fuori orario dice quando rispondete o si nasconde.
- **Orario dei corsi**: griglia per giorni al computer, elenco al telefono, filtri per corso, insegnante e livello (anche senza
  JavaScript), "Stampa l'orario" su un foglio A4.
- **Calendario degli eventi**: il mese con gli eventi dell'addon Eventi o scritti nel widget, il giorno toccato mostra i suoi
  eventi, "Aggiungi al calendario" con un file .ics; dati per Google per gli eventi scritti nel widget.
- **Arriviamo da te?**: la persona scrive il CAP o il comune e sa subito se ci arrivate (sì, forse, no), con il costo della zona e
  il passo dopo; con le Statistiche accese, in Locali e prenotazioni > CAP chiesti i posti che chiedono e non servite.
- **Zona servita**: il cerchio della zona disegnato, i comuni in elenco, la mappa vera solo se la persona la chiede.
- **Calendario disponibilità**: i giorni liberi, occupati e su richiesta (dal pannello o dall'addon Prenotazioni), arrivo e
  partenza con due tocchi e la richiesta "Chiedi queste date".
- **Piantina della sala**: la sala disegnata nel pannello, la persona sceglie giorno, turno e un tavolo libero; due persone sullo
  stesso tavolo nello stesso istante: ne passa una sola.
- **Lista d'attesa**: per un evento pieno o per qualunque cosa; quando si libera un posto il primo riceve da solo un link che vale
  qualche ora, poi il posto passa al secondo. Chi entra in lista finisce nei contatti senza essere iscritto alla newsletter.
- **Posti rimasti**: i posti veri dell'evento, mai numeri finti.
- **Biglietto da visita digitale**: foto, contatti, "Salva il contatto" (.vcf) e il codice QR della pagina.
- **Pannello Locali e prenotazioni** (solo amministratore): Richieste (conferma o rifiuta), Disponibilità, Piantine, Liste
  d'attesa, CAP chiesti. Le richieste arrivano anche per email e stanno in Invii dei form.
- Prove: `prove/prova-300-locali.js` (99 controlli, radice e cartella), gruppo 93 degli attacchi (`prove/attacchi-300-locali.js`,
  81).

### Contenuti e dati: undici widget

Undici widget nuovi nel gruppo **Contenuti e dati** dell'editor:

- **Ricetta**: foto, porzioni con + e - che ricalcolano le dosi (frazioni leggibili: 1/2, 1/4), tempi di preparazione, cottura e
  riposo con il totale calcolato, difficoltà, costo, ingredienti in gruppi con le caselle da spuntare in cucina, passi numerati
  con foto, consigli, allergeni con l'elenco del Menu del ristorante, "Stampa la ricetta" pulita su A4. Dati per Google Recipe
  completi (ingredienti, passi HowToStep, tempi ISO 8601, porzioni, foto, autore dal profilo o dal sito, calorie), un nodo per
  ricetta anche con due ricette nella stessa pagina.
- **Chi ha scritto**: il riquadro dell'autore dal profilo pubblico dell'utente (quello dell'articolo o uno scelto) oppure scritto
  a mano, con foto, ruolo, biografia, profili sul web e "Tutti gli articoli di". Usabile in "Aggiungi sempre alla fine"; con lo
  stesso autore il riquadro automatico in fondo all'articolo non si ripete; la persona nei dati per Google una volta sola.
- **Sfoglia il PDF**: un PDF del Download o del sito nel visualizzatore del browser, con copertina, "Apri a tutto schermo" e
  "Scarica" (conta gli scaricamenti del Download). Al telefono e nei browser senza visualizzatore la copertina con "Apri il PDF".
  I PDF con codice JavaScript, allegati, moduli XFA o azioni che lanciano programmi non si mostrano.
- **Lettore audio**: velocità da 0,75x a 2x, indietro e avanti di 15 secondi, capitoli con l'ora, trascrizione che si apre,
  elenco di puntate, comandi da tastiera con le etichette; dati PodcastEpisode (con il nome del podcast) o AudioObject. L'audio
  viene dagli MP3 del Download o dalla cartella audio dei media, controllato dal suo contenuto (mai dal nome).
- **Mappa del sito**: le pagine come nel menu principale, le altre pagine, gli articoli per categoria con "Vedi tutti"; senza
  bozze, riservati e pagine noindex.
- **Grafico dai tuoi dati**: si incolla la tabella dal foglio di calcolo (tabulazioni, punto e virgola, virgole, numeri
  all'italiana) o si sceglie un CSV del Download; barre, barre orizzontali, linee, area, torta e ciambella disegnati dal server
  (si vedono anche senza JavaScript), trame diverse per chi non distingue i colori, etichette scritte sul grafico, tabella dei
  dati per i lettori di schermo, valore al passaggio o al tocco.
- **Tabella che si cerca**: ricerca, ordinamento per colonna, filtro su una colonna, pagine; al telefono una scheda per riga;
  senza JavaScript tutta la tabella.
- **Numeri dal vivo**: contatori con i numeri veri del sito (articoli, recensioni e voto medio, eventi fatti, corsi, e con il
  permesso dell'amministratore iscritti, partecipanti, studenti, visitatori, clienti del CRM), arrotondati ("oltre 1.200"),
  ricontati ogni 10 minuti; le voci di un addon spento non si vedono; il numero sale solo se chi guarda non ha chiesto meno
  movimento.
- **Glossario nei testi**: le parole del glossario del sito e quelle scritte nel widget diventano un segno discreto con la
  definizione al passaggio o al tocco (pulsante con aria-describedby, Esc chiude), solo la prima volta in una pagina, mai nei
  titoli, nei link e nei pulsanti. Nel piè di pagina vale per tutto il sito.
- **Barra di lettura**: una barra sottile in cima che si riempie mentre si legge, i minuti che mancano alla fine, "Torna
  all'inizio"; sotto l'intestazione fissa, mai sopra.
- **Risposte dal sito**: la casella "Hai una domanda?" cerca, senza intelligenza artificiale, fra le domande frequenti delle
  pagine e degli articoli, quelle scritte nel widget e le pagine; la risposta migliore con il link e "Non era questo? Scrivici".
  Le domande senza risposta si contano anonime (niente email, numeri lunghi, indirizzi; niente IP), 30 domande all'ora per
  connessione, funziona anche senza JavaScript.

### Coinvolgere: dieci widget

- **Gruppo Coinvolgere nell'editor, dieci widget**, ognuno con un esempio pronto nella tela, Stile e Avanzate come gli altri, a posto
  al telefono e da tastiera, colori del tema, fermi con "meno movimento":
  - **Barra in alto**: uno o più messaggi che girano, link e pulsante, pausa, chiusura ricordata per i giorni scelti (torna se cambi i
    messaggi), date da... a...
  - **Menu grande**: il menu del sito con voci che aprono un pannello largo costruito con l'editor (un popup spento); mouse, clic,
    frecce ed Esc; sotto la larghezza scelta diventa il menu del telefono.
  - **Pannello laterale**: un riquadro che entra da destra o da sinistra con un contenuto costruito con l'editor; si apre dal suo
    pulsante o da qualsiasi link `#pannello-<nome>`; fuoco dentro, Esc, velo; anche senza JavaScript.
  - **Modulo a passi**: un form del sito diviso in passi con la barra, Avanti e Indietro, riepilogo e privacy all'ultimo passo; l'invio
    è quello del form (Invii dei form, avvisi, email di sempre); senza JavaScript il form intero.
  - **Sondaggio rapido**: da due a sei risposte, risultati subito o a sondaggio chiuso, chiusura a una data; un voto al giorno per
    dispositivo con un'impronta che cambia ogni giorno, senza cookie.
  - **Idee votate**: chi visita propone un'idea (email facoltativa, con la privacy; newsletter facoltativa con la doppia conferma) e vota
    le altre; un'idea esce solo dopo l'approvazione; stati In valutazione, In lavorazione, Fatto, Scartata, con la risposta sul sito.
  - **Storie**: foto e video verticali a tutto schermo con le barre del tempo, tocchi, frecce, tieni premuto, Esc; i cerchi visti
    cambiano colore; senza JavaScript una galleria.
  - **Video con capitoli**: video dei Media o di YouTube e Vimeo (caricati solo al clic, senza cookie di terzi), capitoli cliccabili
    con il capitolo attuale, pulsanti che compaiono a un minuto, sottotitoli WebVTT incollati e trascrizione, dati per Google con i
    capitoli (VideoObject con Clip).
  - **Raccolta link**: la pagina della bio dei social (anche a tutta pagina, con il nome in H1), pulsanti grandi con le icone, social,
    clic contati per pulsante senza cookie.
  - **Obiettivo da raggiungere**: una barra con un numero vero (iscritti a una lista, contatti, invii di un form, posti di un evento,
    o a mano), frase con {mancano} {numero} {obiettivo} {unita} {percento}, festa e coriandoli al traguardo.
- **Sondaggi e idee** nel pannello (pagina nuova, solo amministratore): idee da approvare, stato e risposta, eliminazione; voti dei
  sondaggi con CSV e Azzera; clic della Raccolta link per 7, 30, 90 giorni e un anno.
- Le configurazioni dei widget viaggiano firmate: risposte, chiusura, lista e voci non si cambiano dalla pagina. Voti ripetuti,
  idee troppo veloci o da programmi, invii da un altro sito, clic inventati non passano; i CSV non eseguono formule. Indirizzo nuovo
  `api/coinvolgere.php`.
- Tabelle nuove, nate al primo uso: `wc_sondaggi`, `wc_sondaggi_voti`, `wc_idee`, `wc_impronte`, `wc_limiti`, `wc_raccolte`,
  `wc_clic`.
- Prove: `prove/prova-300-coinvolgere.js` (69 controlli in radice e in cartella), attacchi gruppo 92
  (`prove/attacchi-300-coinvolgere.js`, 16 controlli), aiuti `prove/coinvolgere300-cli.php`. Manuale d'uso: capitolo dei
  widget per coinvolgere con 14 schermate. Manuale tecnico: capitolo dei widget per coinvolgere.

### Effetti: sei widget

- **Gruppo Effetti nell'editor, sei widget**, ognuno con un esempio pronto nella tela, Stile e Avanzate come gli altri, colori del
  tema, a posto al telefono e da tastiera; con "meno movimento" tutto fermo, senza JavaScript il contenuto si legge comunque, foglio e
  script solo nelle pagine che li usano:
  - **Immagine con punti**: fino a 30 punti numerati (o con un'icona) sopra una foto, ognuno con titolo, testo, foto piccola e link;
    la carta si apre al clic o al passaggio; al telefono l'elenco sotto la foto. I punti si spostano scrivendo X e Y o trascinandoli
    nella tela.
  - **Testo che si rivela**: una frase che si accende parola per parola o riga per riga mentre la pagina scorre; il testo è tutto
    nella pagina.
  - **Livelli in profondità**: da 2 a 5 immagini che si muovono a velocità diverse allo scorrimento o al mouse, con titolo, testo e
    pulsante sopra e il velo regolabile.
  - **Foto a 360 gradi**: una panoramica da girare col dito, col mouse e con le frecce, da avvicinare e da vedere a tutto schermo,
    disegnata con un WebGL del sito (nessuna libreria); senza WebGL la foto lunga che scorre di lato; nella tela l'avviso se la foto è
    troppo pesante, troppo larga o non è 2:1.
  - **Lente sul prodotto**: lente rotonda o riquadro accanto al passaggio del mouse, miniature, foto a tutto schermo con doppio clic,
    rotella e pizzico.
  - **Mappa cliccabile**: un'immagine o un SVG con fino a 30 aree a poligono, ognuna con nome, testo, link e colore; le aree si
    disegnano con un clic per angolo nella tela o si scrivono a mano; al telefono l'elenco delle aree.
- Le immagini dei widget vengono solo dai Media o dal sito; coordinate, angoli e numeri sono ristretti dal server.
- Prove: `prove/prova-300-effetti.js` (68 controlli in radice e in cartella, 70 con la modifica del nucleo per trascinare nella
  tela, 71 con le schermate), attacchi gruppo 95 (`prove/attacchi-300-effetti.js`, 15 controlli), aiuti `prove/effetti300-cli.php`.
  Manuale d'uso: capitolo dei widget degli effetti con 9 schermate.

### Altro

- **La tela manda all'editor i campi cambiati trascinando** (`admin/assets/editor/editor.js`, messaggio `campo`): i punti dell'Immagine
  con punti e gli angoli delle aree della Mappa cliccabile si spostano con il mouse nella tela; vale per ogni campo ripetibile.
- **Le cose facili che mancano** riconoscono il pulsante WhatsApp fisso come modo per scriverti.
- **Menu del pannello**: Newsletter e form ha Buoni regalo e Locali e prenotazioni; Sondaggi e idee sta accanto a Popup; Editor ha
  Sezioni globali, Prove A/B, Scrivi con l'AI e Disegni delle schede.
- **Niente nomi di siti** nel codice, nei commenti, nelle prove, negli strumenti e nei documenti di sviluppo: le segnalazioni sono
  raccontate in generale. Lo zip esclude ogni modulo di un sito (ogni sottocartella di `moduli/`), non più un nome fisso.
- Manuale d'uso: parte terza, capitoli 46-51 con 77 schermate nuove. Manuale tecnico: capitoli 74-79.
- 159 widget in tutto (erano 113).

## 2.72.0 (5 dicembre 2026) - Fogli più leggeri, sfondi alla misura giusta, cose facili che mancano, clic sui contatti

- **Fogli leggeri anche per il foglio generale del sito** (`sito.css`, Impostazioni > Velocità, "Carica solo il CSS che la pagina
  usa", stesso interruttore della 2.63.0). Come per `widget.css`: di `sito.css` restano solo le regole che possono servire alla pagina
  (una classe che c'è nell'HTML, o che uno script del sito, di un addon, di un tema o di un modulo può aggiungere); se il risultato sta
  sotto i 30 KB va dentro la pagina (`<style data-pl-foglio="sito">`), altrimenti resta il link di sempre. Sul sito col kit Attività il
  CSS che blocca il disegno passa in media da 109,6 KB (99,2 di fogli più 10,4 dentro la pagina) a 52,1 KB (22,9 più 29,2): la home da
  114,2 a 50,2 KB e un foglio in meno da chiedere. Sito uguale al pixel: 350 schermate a 1280 e 390 px, senza tema, Cosmo, Aria e
  Bottega, uguali tranne il conto alla rovescia che cambia da solo. Interruttore spento: HTML identico al byte alla 2.71.1 (150 pagine).
- **Foto di sfondo alla misura giusta**: sezioni, colonne e widget dell'editor (gruppo Sfondo) e la copertina dell'Invito all'azione.
  Con le misure WebP della foto (2.61.0) lo sfondo usa per ogni larghezza dello schermo la misura giusta (`image-set()` per gli schermi
  ad alta densità, con la riga `url()` per i browser vecchi); la foto della prima sezione ha il preload con `fetchpriority="high"`, uno
  per fascia di schermo, mai due insieme, e mai se la pagina ne ha già uno. Il telefono scarica 7,5 KB invece di 668 KB. Senza misure
  (foto vecchie, segnaposto) tutto come prima.
- **Cose facili che mancano** (Impostazioni > Controlla il server, riquadro nuovo sempre visibile, e una riga nella dashboard): HSTS
  spenta su un sito in https, logo dell'Organizzazione vuoto, meno di due profili social, nessun link per scrivere (email o WhatsApp)
  nell'header, nel footer o in una Barra contatti pubblicata. Ogni avviso dice perché conta e porta alla voce giusta; niente si accende
  da solo (per HSTS la stessa cautela di Sicurezza). "Ho capito" lo chiude per tutto il sito; torna se la situazione cambia.
- **Clic sui contatti nelle Statistiche** (addon 1.1.0): quante volte chi visita tocca un link per telefonare, scrivere un'email o
  aprire WhatsApp, e da quale pagina. Riquadro "Contatti dal sito" in Statistiche > Visite (per tipo, per pagina, giorno per giorno, con
  il periodo scelto). Senza cookie, con `navigator.sendBeacon`, solo il tipo e la pagina (mai il numero o l'email), robot e altri siti
  esclusi, al massimo 30 clic l'ora per persona. Con l'addon spento nessuno script nella pagina. Filtro nuovo del nucleo
  `sito_piede_script` per gli script in fondo alla pagina.
- Prove: `prove/prova-272.js` (64, radice e cartella), gruppo 89 degli attacchi (`prove/attacchi-clic-272.js`, 39), comandi
  `prove/facili-cli.php`, `prove/sfondi272-cli.php` e `prove/statistiche-cli.php clic`.

## 2.71.1 (4 dicembre 2026) - Il nome del prodotto accanto al logo

- **Il nome del prodotto si vede anche con il logo** (segnalazione di Danilo: "non si vede il nome del prodotto"). Con il White label
  attivo e un logo caricato, in alto a sinistra del pannello c'erano solo il logo e la versione: il nome stava solo nel testo
  alternativo dell'immagine. Ora sotto il logo c'è sempre il nome del prodotto, poi la versione; lo stesso nella pagina di accesso
  (logo e nome in colonna, al centro) e nelle quattro anteprime di Impostazioni > Il tuo marchio. Senza logo tutto come prima.
- Prove: `prove/prova-white-label-270.js` con tre controlli nuovi (barra, accesso, anteprima).

## 2.71.0 (4 dicembre 2026) - Licenze di prova e omaggio, Hubble per le agenzie

### Licenze di prova, licenze omaggio e licenze dell'account Hubble

- **Licenze di prova.** Il sito ufficiale (addon licenze-vendita 1.1.0) dà qualche giorno gratis di uno o più blocchi, a un sito o a
  un account Hubble: "Dai una licenza di prova" nel registro (1-90 giorni), oppure la pagina pubblica `/licenze/prova/` (dominio o
  account, blocchi, email, perché, consenso; difese senza JavaScript: token, Origin, campo esca, almeno 3 secondi, 5 richieste l'ora e
  10 al giorno per IP, niente HTML né caratteri a 4 byte, più di 2 link = spam, una richiesta aperta per sito o account) che finisce in
  **Richieste di prova** con Approva (giorni) e Rifiuta (motivo), email al richiedente nei due casi e a Danilo all'arrivo. Una prova per
  blocco per sito o account (si supera solo con "Dalla lo stesso"); niente rinnovo, niente tolleranza. Una prova sopra una licenza
  pagata aggiunge i blocchi di prova (`prova_blocchi` nella licenza firmata), che si tolgono da soli alla fine della prova.
- **Licenze omaggio.** "Dai una licenza omaggio" (registro): a un sito o a un account Hubble, i blocchi che Danilo sceglie (anche
  tutti, con White label; per Hubble il marchio e i siti in più di qualsiasi misura), senza scadenza (di partenza: `omaggio:true`,
  scade il 2099-12-31) o fino a una data, con una nota. Niente rinnovo, niente pagamento, niente email di rinnovo. Si cambia e si revoca
  dal registro (ogni modifica emette una licenza nuova); filtro "Omaggio" e la tabella "Chi ha una licenza omaggio". Sostituisce una
  prova; sopra una licenza pagata viva unisce i blocchi, ferma il rinnovo e avvisa Danilo. Vale anche quando il sito ufficiale si dà un
  omaggio da solo.
- **Licenze dell'account Hubble** (tipo `hubble`): blocchi Siti in più (a pacchetti da 5) e Il tuo marchio, listino suo in
  Impostazioni dell'addon, acquisto con `/licenze/acquista/?tipo=hubble&account=...`, azione `hubble` di `api/licenze.php`
  (POST {console, account, installazione_id}: solo la console ufficiale). Registro con il filtro Siti / Account Hubble.
- **Il motore dei siti** (`includes/licenze.php`) rifiuta una licenza con un tipo diverso da "sito" (una licenza Hubble incollata in un
  sito: "vale nella console Hubble, non in un sito"); le licenze di prima, senza tipo, restano valide. Legge prova e omaggio:
  Impostazioni > Licenze dice "Licenza di prova fino al ...", "Licenza omaggio" (senza data se senza scadenza) e ha il pulsante
  **Chiedi una prova** (verso `/licenze/prova/` con il dominio e il blocco). `licenze_leggi_hubble()` per la console (capitolo 71).
- **Rapporto a Hubble**: la parte `licenza` (stato, blocchi, scadenza, prova, omaggio, commerciali; mai il testo firmato).
- Prove: `prove/prova-licenze-271.js`, attacchi del gruppo 87 (`prove/attacchi-licenze-271.js`).

### Hubble: la licenza dell'account e il marchio dell'agenzia

Parte della console Hubble (addon `hubble` 1.9.0, solo negli zip `hubble.plumecms-*`). Manuale tecnico, capitolo 72.

- **La licenza dell'account di Hubble** (`addon/hubble/includes/licenza.php`): firmata dal sito ufficiale come le licenze dei siti
  (PLUMELIC1., Ed25519, stessa chiave pubblica), di tipo `hubble`, per l'email del tecnico e l'host della console, con due blocchi:
  **Siti in più** (`hubble_siti`, i siti oltre i 3 gratis) e **Il marchio dell'agenzia** (`hubble_marchio`). La console la verifica con
  `licenze_leggi_hubble()` del nucleo quando c'è, altrimenti con la sua verifica nello stesso formato; rifiuta una licenza di un sito,
  di un altro account o di un'altra console, con blocchi dei siti, o più vecchia di quella che ha. Licenze di prova (niente giorni di
  tolleranza) e omaggio (senza scadenza, "Licenza omaggio" senza data, niente pulsanti per acquistare).
- **Siti consentiti** = il più alto fra quelli dati a mano dal pannello (2.45.0) e 3 + i siti in più della licenza attiva. Quando la
  licenza finisce il limite torna e i siti in più diventano ridotti (2.46.0), con un'email al tecnico una volta sola.
- **Il sito ufficiale**: la console chiede la licenza a `<sito ufficiale>/api/licenze.php?azione=hubble` (lo stesso indirizzo degli
  aggiornamenti) ogni giorno per chi ha una licenza o ha premuto Acquista o Chiedi una prova negli ultimi 30 giorni, e con
  **Controlla adesso**. Colonne nuove di `hc_account`: `licenza`, `licenza_emessa`, `licenza_controllo`, `licenza_attesa`,
  `marchio_colore`, `marchio_sito`.
- **Pagina Licenze** del tecnico (`/hubble/licenze/`, voce nuova della barra): la licenza dell'account con lo stato in parole, i siti
  che si possono collegare, Acquista o Rinnova e Chiedi una prova per ogni blocco (aprono `/licenze/acquista/` e `/licenze/prova/` del
  sito ufficiale con tipo, account e console già scritti), Controlla adesso, Incolla una licenza; sotto, la licenza di ogni sito
  collegato presa dal suo rapporto (Omaggio, Di prova, Attiva, Scaduta, "Non nota" per i siti prima della 2.71.0) con "Acquista per
  questo sito". Il cliente in sola lettura non la vede. Nessun prezzo nella console: si paga solo sul sito ufficiale.
- **"Chiedi più siti"** resta, con **Acquista siti in più** e **Chiedi una prova** accanto.
- **Il marchio dell'agenzia** (`addon/hubble/includes/agenzia.php`): in "Il tuo marchio" il tecnico scrive anche il colore e il sito
  dell'assistenza. Con il blocco attivo il suo cliente vede l'agenzia al posto di Hubble: barra con logo e nome ("Versione x"), titolo
  della scheda, occhiello, recapiti dell'assistenza in fondo, colori misurati come i temi della 2.67.0 (testi e pulsanti almeno 4,5 a 1),
  testata e piede del sito della console nascosti; la pagina e l'email dell'invito (From con il nome dell'agenzia, Reply-To
  all'assistenza, pulsante del suo colore) e il rapporto del mese ("Rapporto preparato da" l'agenzia, in pagina e per email). Il tecnico
  vede la console come sempre, con la riga "Il tuo cliente vede: <agenzia>" e l'anteprima (`?come=cliente`, anche senza il blocco per
  vedere com'è). Senza il blocco i valori si salvano e non si applicano; licenza scaduta: torna Hubble, i valori restano.
- **Pannello dell'amministratore della console**: colonna Licenza nell'elenco degli account (Attiva, Licenza di prova, Licenza omaggio,
  Scaduta, blocchi, siti consentiti dalla licenza).
- **Rapporto dei siti**: la console tiene il pezzo `licenza` (stato, blocchi, scadenze, prova, omaggio; mai il testo firmato), che i siti
  mandano dalla 2.71.0.
- Prove: `prove/prova-hubble-271.js` con il sito ufficiale finto `prove/ufficiale-hubble-finto.php` (licenze firmate con una chiave di
  prova), gruppo 88 degli attacchi (`prove/attacchi-hubble-271.js`).

- Console: `HC_MESI` (rapporto del mese) non dà più l'avviso "already defined" quando il file si carica due volte (c'era già nella 2.67.0).

## 2.70.1 (4 dicembre 2026) - Le licenze si possono attivare

- `includes/licenze-pubblica.txt` ha la chiave pubblica vera del sito ufficiale al posto del segnaposto: da questa versione un sito
  accetta le licenze firmate da plumecms.it. I siti fino alla 2.70.0 non accettano licenze finché non si aggiornano.

## 2.70.0 (4 dicembre 2026) - Il tuo marchio: plumeCMS con il nome dell'agenzia (white label)

- **Impostazioni > Il tuo marchio** (solo amministratore, pagina `admin/marchio.php`): nome del prodotto, nome dell'agenzia, logo, colore
  principale del pannello, indirizzo e email dell'assistenza, frase in fondo al sito. La pagina si vede sempre, anche senza il blocco
  **White label** della licenza: i valori si salvano e si vedono nell'anteprima dei quattro aspetti, ma si applicano solo quando il
  blocco è attivo e il nome del prodotto è scritto. Senza il blocco il pannello resta plumeCMS, identico a prima tranne la voce nuova
  del menu.
- Con il marchio attivo: il nome e il logo in alto a sinistra con la versione accanto ("v. 2.70.0", per l'assistenza), il nome nel
  titolo delle pagine del pannello e nella pagina di accesso (con il logo), il colore negli aspetti Aria, Bottega, Cosmo e Lavagna
  (pulsanti, link, voce attiva del menu, fuoco), corretto da solo finché testi e pulsanti stanno sopra 4,5 a 1. La dashboard non mostra
  più "Visita il sito ufficiale plumeCMS": resta solo "Nuova versione disponibile" con Installa ora, senza il nome di plumeCMS.
  Informazioni mostra il nome del prodotto e il riquadro dell'assistenza dell'agenzia al posto dei manuali, della licenza e delle
  novità per versione. Aggiornamenti, Sicurezza, Controlla il server, Copia del sito, Cambia database e Addon dicono il nome del prodotto.
- La frase in fondo al sito ("Un nuovo sito plumeCMS") diventa quella dell'agenzia, oppure sparisce.
- Le email del CMS (password dimenticata, avvisi di sicurezza, aggiornamento automatico, rapporto SEO della settimana) partono con il
  nome del prodotto come mittente, rispondono all'email dell'assistenza e finiscono con il nome dell'agenzia e i suoi recapiti.
- Logo: PNG, JPG o WebP fino a 1 MB, ridisegnato con GD (via il codice nascosto), oppure SVG ripulito (via script, eventi, link
  esterni); salvato in `uploads/marchio/` con un nome a caso. Il marchio sta nelle impostazioni e in `uploads/`: gli aggiornamenti
  non lo toccano.
- Licenza scaduta (oltre la tolleranza) o tolta: il sito torna plumeCMS al primo caricamento e i valori restano salvati per la volta dopo.
- Il controllo della licenza passa solo da `licenze_ha('white_label')` (motore delle licenze della 2.68.0): senza il motore, niente marchio.
- Insieme alla 2.68.0 e alla 2.69.0:
  - i file che controllano le licenze (motore, limiti di newsletter e CRM, white label: 28 file) stanno tutti nell'elenco
    `LICENZE_FILE`: un aggiornamento ufficiale li rimette com'erano se qualcuno li ha cambiati, e il controllo dei file lo segnala;
  - un file delle licenze già identico all'originale non si riscrive più (sugli hosting che rifiutano i PHP scritti di fila era
    solo un rischio);
  - il white label chiede solo al motore vero: un modulo non può più dare un motore delle licenze suo;
  - le prove di limiti e white label usano licenze vere firmate da una chiave di prova (`prove/licenza-prova.php`), non più due motori
    finti che si scontravano con quello vero.
- Prove: `prove/prova-white-label-270.js` (con licenze vere firmate da una chiave di prova, `prove/licenza-prova.php` e `prove/marchio-cli.php`, solo nelle prove);
  attacchi: gruppo 86 (`prove/attacchi-white-label-270.js`).

## 2.69.0 (4 dicembre 2026) - Newsletter e CRM: i limiti del piano gratuito e i blocchi da sbloccare

Si appoggia al motore delle licenze della 2.68.0 (`includes/licenze.php`). Se il motore non c'è, vale il piano gratuito: nessuna
funzione si sblocca per sbaglio. Tutti i limiti stanno in un file, `includes/limiti.php` (manuale tecnico, capitolo 69).

- **Gratis, sempre**:
  - fino a 1.000 contatti (iscritti attivi e contatti solo del CRM; chi è in attesa, disiscritto o in lista nera non conta);
  - campagne illimitate, editor e modelli;
  - un'automazione attiva alla volta;
  - un Commerciale nel CRM (l'amministratore non conta).
- **Pubblico più grande**: contatti oltre i 1.000, test A/B, orario migliore e statistiche per passo delle automazioni.
  - Oltre i 1.000 non entra niente di nuovo da nessuna strada: pannello, importazione, form, CRM, AI collegate.
  - Il visitatore non vede mai un errore: la sua iscrizione confermata aspetta in una coda ed entra da sola, nell'ordine
    d'arrivo, quando c'è posto (blocco attivo o contatti tolti). Chi intanto si disiscrive o va in lista nera esce dalla coda.
  - Dal 90% del limite la dashboard e la pagina Contatti avvisano, con il pulsante "Sblocca".
  - Test A/B e report avanzati si vedono come anteprima chiusa.
- **Automazioni**: più di un'automazione attiva insieme. Attivarne una in più la salva in pausa e apre la finestra "Sblocca";
  quelle già attive non si fermano mai.
- **Squadra commerciale**: fino a 5 commerciali (più quelli in più della licenza) e l'area dei commerciali `/crm/` fuori dal pannello.
  Senza il blocco, a `/crm/` c'è una pagina gentile che porta al pannello, dove i commerciali lavorano come sempre.
- **Vendite**: preventivi mandati e accettati online, "Sul sito adesso", casella di posta collegata al CRM. Senza il blocco si
  vedono come anteprima chiusa con "Sblocca"; i preventivi già mandati restano accettabili e i dati restano tutti.
- **Licenza scaduta** (oltre i giorni di tolleranza): si ferma solo il nuovo. Contatti, automazioni attive, commerciali e
  preventivi già mandati restano.
- Un solo disegno per il riquadro e la finestra "Sblocca", nello stile del pannello e nei quattro aspetti. Contiene cosa si sblocca
  e il prezzo solo se il motore lo dà; il pulsante porta a Impostazioni, Licenze.
- Le corse al confine dei 1.000 (iscrizioni e contatti insieme) le ferma un lucchetto del database: mai un contatto di troppo.
- Prove: `prove/prova-limiti-269.js` (gratis, sbloccato, scaduta), con licenze vere firmate da una chiave di prova (`prove/licenza-prova.php`, solo prove);
  attacchi: gruppo 85 (`prove/attacchi-limiti-269.js`). Le prove vecchie di newsletter e CRM si lanciano con il motore finto
  "tutto sbloccato" (`prove/LEGGIMI.md`).

## 2.68.0 (4 dicembre 2026) - Licenze firmate, vendita con SumUp e licenza nuova

- **Impostazioni > Licenze** (solo amministratore, `admin/licenze.php`): lo stato della licenza del sito (attiva, in tolleranza,
  scaduta, nessuna, sospesa o revocata), i blocchi sbloccati, la scadenza e l'ultimo controllo; **Acquista o rinnova** apre la pagina
  d'acquisto di plumecms.it con il dominio già scritto; **Controlla adesso**; **Incolla una licenza**. Senza licenza plumeCMS resta
  com'è, gratis.
- **Il motore delle licenze** (`includes/licenze.php`): una licenza è un testo `PLUMELIC1.` firmato Ed25519 dal sito ufficiale, con
  dominio, blocchi, commerciali in più, emissione e scadenza; si controllano firma (chiave pubblica in `includes/licenze-pubblica.txt`,
  oggi un segnaposto), dominio, scadenza con 14 giorni di tolleranza e blocchi conosciuti; una licenza emessa prima di quella già
  accettata si rifiuta. Funzioni per gli altri pezzi: `licenze_ha`, `licenze_blocchi`, `licenze_stato`, `licenze_limite`. Senza
  l'estensione sodium niente si sblocca e Controlla il server lo dice.
- **Il giro quotidiano** chiede al sito ufficiale (`api/licenze.php?azione=stato`) la licenza nuova solo se il sito ne ha una, se
  "Acquista o rinnova" è stato aperto negli ultimi 30 giorni o con "Controlla adesso": dominio, versione, un numero casuale per le
  licenze (diverso da quello del conteggio anonimo) e se i file delle licenze sono stati cambiati. Salva solo licenze firmate bene.
- **I file delle licenze** (`includes/licenze.php`, `includes/licenze-pubblica.txt`, elenco unico `LICENZE_FILE` in
  `tools/cms-pacchetto.py`) vanno nella voce nuova `sempre_riscrivi` del pacchetto: il motore li rimette com'erano ogni volta che non sono identici all'originale. Vale dal
  motore 2.68.0 in poi (la 2.68.0 la applica il motore di prima). Il controllo dei file li segnala come cambiati e il giro lo dice al
  sito ufficiale.
- **La vendita, solo sul sito ufficiale** (addon `licenze-vendita`, in `sito-plumecms/addon/`, arriva SOLO con il pacchetto del sito
  di plumeCMS e non si accende fuori da plumecms.it): chiavi Ed25519 create alla prima accensione (la segreta cifrata, la pubblica
  con "Copia"), listino modificabile (prezzi al mese IVA esclusa, annuale a 10 mesi, 3 euro a commerciale in più, prova gratuita a 0
  giorni), pagina pubblica `/licenze/acquista/` con dominio, blocchi, mese o anno, dati di fatturazione e accettazione; pagamento con il
  widget della carta di SumUp (carta salvata per i rinnovi), importo calcolato solo sul server, esito letto da SumUp sul server;
  rinnovi alla scadenza con l'email 5 giorni prima, tentativi dopo 1, 3 e 7 giorni, "cambia carta" e annullamento con link firmati,
  email al cliente e all'indirizzo degli avvisi; registro dei siti con stato, scadenza, ultimo contatto e versione, con sospendi,
  revoca, regala un mese, sposta dominio, pagamenti e CSV per le fatture.
- **Licenza nuova** (`LICENSE`, bozza da far rivedere a un legale): uso gratuito, temi e moduli modificabili; vietato togliere o
  aggirare il controllo delle licenze e ridistribuire codice modificato o sbloccato. Quill (BSD) e SortableJS (MIT) restano con la
  loro licenza; le versioni fino alla 2.67.0 restano GPL 3 per chi le ha. README, INSTALLA, Informazioni e il sito di plumeCMS
  aggiornati.
- Prove: `prove/prova-licenze-268.js` (con `prove/sumup-finto.php` e `prove/licenze-cli.php`); attacchi: gruppo 84
  (`prove/attacchi-licenze-268.js`).

## 2.67.0 (4 dicembre 2026) - Hubble: il tecnico sceglie il tema della sua console

- **Il tuo tema** (Account > Il tuo tema > "Scegli il tema", pagina `/hubble/tema/`): le carte di tutti i temi di plumeCMS presenti nella
  console, con l'anteprima, il nome, una riga di descrizione e i quattro colori, più **"Quello di partenza"**, che resta il predefinito:
  chi non sceglie niente vede la console identica a prima, al byte. "Guarda come viene" mostra la console con un tema senza salvarlo;
  "Usa il tema scelto" lo salva per l'account (colonna nuova `hc_account.tema`, creata da sola all'aggiornamento).
- Il tema cambia colori (sfondo, superfici, testo, accento, bordi) e caratteri, se il tema li ha e il sito li serve, in tutte le pagine
  della console: Riepilogo, Siti, dettaglio, rapporto del mese, Etichette, Account. I colori vengono da `stile.json` del tema, come
  variabili sopra il foglio della console. Le pagine pubbliche (la presentazione) restano com'erano.
- I clienti in sola lettura vedono la console con il tema del tecnico che li ha invitati, e non possono cambiarlo.
- **Contrasto corretto da solo**: testo, testo attenuato e discreto, accento e testo dei pulsanti si misurano su fondo, superfici e
  riquadri; sotto 4,5 a 1 il colore si scurisce o si schiarisce finché ci arriva (anche con i temi Rosso, Giallo, Verde e Blu). I
  semafori rosso, giallo e verde e i bordi rossi restano riconoscibili con ogni tema: tinte fisse, almeno 3 a 1 sul loro fondo, bordi
  pieni; i riquadri tinti si fanno più leggeri se il testo ci si legge poco.
- Prove: `prove/prova-hubble-267.js` (contrasto misurato nel browser con ogni tema); attacchi: gruppo 83 (`prove/attacchi-hubble-267.js`).
- Addon Hubble 1.8.0.

## 2.66.2 (4 dicembre 2026) - Numero nuovo per rifare l'aggiornamento da Hubble

Stesso contenuto della 2.66.1. La versione sale solo perché Hubble rifiuta di installare una versione uguale a quella già presente: con la 2.66.2 i siti si possono aggiornare dalla console.

## 2.66.1 (4 dicembre 2026) - Il manuale d'uso con le schermate nuove

Solo il manuale: nessun cambio al codice del CMS.

- Nel capitolo 23 del manuale d'uso tornano le sette schermate della 2.65.0 e della 2.66.0 (Chi sei sul web, Le AI e il tuo sito,
  I gruppi di argomenti, La salute dei link, Prestazioni, Gli stessi dati dappertutto, Il controllo settimanale).
- Il PDF del manuale d'uso può pesare fino a 18 MB (decisione di Danilo del 4 dicembre 2026).

## 2.66.0 (4 dicembre 2026) - Vedere i risultati e farsi trovare: Search Console a fondo, controllo settimanale, Bing, dati per Google di prodotti, corsi ed eventi, stessi dati dappertutto

Dal controllo SEO del sito (versione E: proposte 21, 25, 8, 23 e 22).

- **Search Console più a fondo** (SEO e AEO > Prestazioni): periodi di 7, 28, 90 giorni e 16 mesi, ognuno a confronto con il periodo
  uguale subito prima (clic, impressioni, CTR e posizione con la differenza in percentuale). Elenco **Opportunità**: ricerche in
  posizione 5-20 con molte impressioni ("riscrivi il titolo", per le domande "aggiungi una domanda frequente"), CTR basso per la
  posizione, pagine che perdono clic. **Storico** salvato ogni giorno nel sito, mese per mese, anche oltre i 16 mesi di Google.
  Nella scheda di ogni pagina e articolo pubblicato il riquadro **Su Google** con le sue ricerche, clic e posizione. Usa il service
  account già collegato: niente account nuovi.
- **Controllo settimanale** (nuova voce SEO e AEO > Controllo settimanale): una volta a settimana il sito controlla da solo robot dei
  motori bloccati, pagine diventate noindex, certificato HTTPS in scadenza, pagine uscite dalla sitemap, link interni verso pagine che
  non ci sono, clic da Google in calo, errori nei dati per Google, catene di redirect. Riquadro in dashboard **"Il tuo sito questa
  settimana"** con le tre cose da fare, storico degli ultimi controlli, **email della settimana** (spenta di partenza).
  **Hubble** riceve solo il numero per voce e lo mostra fra i problemi del sito, con il "Cosa fare".
- **Bing Webmaster Tools** (SEO e AEO > Motori di ricerca): chiave API salvata cifrata, Prova la chiave, Manda la sitemap, clic,
  impressioni e ricerche degli ultimi 28 giorni.
- **Dati per Google completi**: nella Vetrina marca e codice a barre (GTIN, controllato) del prodotto e, con una spunta, spedizione e
  resi; nell'addon Recensioni ogni recensione si lega a un prodotto o a un corso e, con una spunta, voto medio e recensioni entrano nei
  dati di quel prodotto o corso (mai dell'attività in generale, che Google non mostra); nell'addon Corsi le pagine dei corsi pubblicati
  possono diventare visibili ai motori, con il Corso e la sua edizione online e la sitemap; negli Eventi prezzo come offerta (anche
  "Gratis", e "esaurito" a posti finiti) ed evento rinviato con la data di prima. Tutto spento di partenza.
- **Gli stessi dati dappertutto** (SEO e AEO > Sedi): il sito confronta la sede principale con i dati per Google e con i widget Mappa,
  Orari di apertura e Barra contatti scritti a mano, e dice dove nome, indirizzo o telefono sono diversi. **Usa i dati della sede
  dappertutto** li allinea in un clic, con **Torna come prima**. Nelle Recensioni il link "Scrivi una recensione su Google" si prende
  dalla sede principale se il campo è vuoto, e può andare anche nell'email dell'invito.
- Manuale tecnico (capitolo 67), protocollo di Hubble (campo `audit` del rapporto), manuale d'uso (capitoli 23 e degli addon). Prove
  nuove `prove/prova-seo-266.js` con `prove/seo266-cli.php` e `prove/seo266-finto.php` (Google e Bing finti); gruppo 82 degli attacchi
  (`prove/attacchi-seo-266.js`).
## 2.65.0 (4 dicembre 2026) - Farsi leggere e citare dalle AI: testo semplice, chi sei sul web, le AI che passano, gruppi di argomenti, salute dei link

Dal controllo SEO del sito (versione D, "AEO misurata": proposte 16, 19, 20, 17, 13, 14 e 9).

- **Ogni pagina anche in testo semplice**: aggiungendo `?formato=md` all'indirizzo di una pagina o di un articolo indicizzabile esce la
  sua versione in Markdown (titolo, In breve, testo, domande frequenti, indirizzo e date), che le AI leggono senza menu e grafica. La
  testa della pagina la annuncia. Bozze, pagine noindex e contenuti "solo per i membri" rispondono 404. Si spegne in SEO e AEO >
  Schema e AEO, riquadro llms.txt.
- **llms-full.txt completo**: oltre agli articoli, la home, le pagine indicizzabili (servizi, prezzi, domande frequenti) e le sedi con
  indirizzo, telefono e orari.
- **Consigli di citabilità** nel controllo del testo: sottotitoli a domanda con la risposta breve subito sotto, una definizione chiara
  nelle prime righe, un elenco o una tabella nei testi lunghi. Sono consigli: il punteggio non cambia.
- **Widget Risposta** (113 widget): una domanda con la risposta in 40-60 parole subito sotto e un approfondimento; entra anche fra le
  domande frequenti per Google. **In breve anche nelle pagine dell'editor**, con un interruttore (spento di partenza).
- **Chi sei sul web** (SEO e AEO > Schema e AEO): nome legale, Partita IVA e i profili ufficiali (LinkedIn, Facebook, Instagram,
  YouTube, Wikidata, il profilo su Google, l'albo professionale, la Camera di commercio). Ogni indirizzo è controllato; motori e AI
  ritrovano gli stessi dati in ogni pagina.
- **Video per Google**: nel widget Video l'interruttore "Fai conoscere il video ai motori di ricerca" (spento di partenza), con
  descrizione, data e durata; il video entra nei dati della pagina e nella sitemap.
- **Le AI e il tuo sito** (nuova voce di SEO e AEO): quali robot delle intelligenze artificiali leggono il sito e quali pagine, e
  quante persone arrivano dagli assistenti, giorno per giorno. Niente indirizzi IP, niente cookie. Rimanda a "I motori riescono a
  leggere il sito?" (dalla 2.61.0) per sapere se il firewall li ferma. Nel robots.txt si possono fermare anche i robot nuovi (ricerca
  di Claude, pagine chieste da una persona a Claude o a Perplexity).
- **Gruppi di argomenti** (nuova voce): ogni guida con i suoi approfondimenti, i collegamenti che mancano nel testo e gli
  approfondimenti senza guida. "Aggiungi i collegamenti del gruppo" mette in fondo agli articoli il riquadro "Fa parte della guida",
  gruppo per gruppo. Nella scheda dell'articolo "Fa parte della guida" ora è una tendina.
- **Salute dei link** (nuova voce): link interni rotti o verso una bozza, link che passano da un redirect con **Correggi tutti**, pagine
  orfane, link in entrata di ogni pagina, testi dei link che non dicono niente, e il controllo dei link esterni a richiesta (mai verso
  indirizzi interni). Le pagine con link esterni rotti finiscono fra i "Da aggiornare" della Tabella SEO.
- Manuale tecnico (capitolo 66), manuale d'uso (capitolo 23). Prove nuove `prove/prova-seo-265.js` con `prove/seo265-cli.php` e
  `prove/link-finto.php`; gruppo 81 degli attacchi (`prove/attacchi-seo-265.js`).
## 2.64.0 (4 dicembre 2026) - Contenuti che meritano di salire: controllo del testo, data di modifica vera, autori, linguetta SEO

Dal controllo SEO del sito (versione C: proposte 10, 12, 11, 7 e 24), con la decisione di Danilo del 3 dicembre sul controllo del testo.

- **Controllo del testo per qualunque pagina** (scheda, editor, Tabella SEO): leggibilità con l'indice Gulpease (fatto per
  l'italiano), parola chiave nel titolo e nell'apertura del testo, lunghezza confrontata con le altre pagine dello stesso sito
  (niente soglia fissa di 1000 parole, niente densità da raggiungere), paragrafi troppo lunghi, intenzione di ricerca. In SEO e
  AEO > Schema e AEO l'interruttore **"Usa le regole delle 1000 parole e dell'1,8%"** (spento di partenza): acceso, il controllo è
  esattamente quello della 2.63.0 (stesse voci, stessi messaggi, stessi punteggi: provato su più di 400 contenuti).
- **Intenzione di ricerca** nella scheda e nell'editor (informativa, commerciale, locale, navigazionale): il controllo consiglia la
  forma del testo che serve a chi cerca.
- **Data di modifica vera**: dateModified e lastmod della sitemap cambiano solo quando cambia la sostanza (titolo, testo, In breve,
  domande frequenti). Un salvataggio senza cambi, robots, descrizione, header e footer, colori e margini dell'editor, un pacchetto
  che riscrive le stesse parole non la toccano più. La spunta **"Aggiornamento importante"** (scheda e editor) mostra sotto il
  titolo dell'articolo "Aggiornato il" con la data di oggi.
- **Da aggiornare** nella Tabella SEO: contenuti fermi da più di 12 mesi, con un anno passato nel titolo, o (con Search Console
  collegata) con i clic da Google in calo del 30% o più. I link esterni rotti arrivano con la versione D.
- **Contenuti che si fanno concorrenza** nella Tabella SEO: stessa parola chiave o testo molto simile (impronta dei gruppi di tre
  parole). Per ogni coppia **Tieni** (Unisci: l'altra va nel cestino e il suo indirizzo porta qui con un 301, solo
  l'amministratore), **Cambia parola chiave** e il link per collegarle. Filtro **Mostra** con le tre viste.
- **Autori**: in Utenti il **profilo pubblico dell'autore** (nome, foto, ruolo, chi è, di cosa si occupa, titoli, profili sul web).
  Acceso, nasce la pagina `/autore/<nome>/` (ProfilePage con la persona, nella sitemap), e negli articoli scelti dalla scheda esce
  "Scritto da" con il link, "Rivisto da", il riquadro dell'autore in fondo, author e reviewedBy nei dati per Google. Senza profili il
  sito è quello di prima.
- **Linguetta SEO nell'editor**, accanto a Widget e Navigatore: anteprima del risultato di Google al computer e al telefono, titolo e
  descrizione per Google con i caratteri, parola chiave, intenzione, In breve, domande frequenti, il controllo con i link suggeriti
  che si aggiorna mentre scrivi. Su **Pubblica**, se mancano titolo per Google, descrizione o immagine, la finestra **"Ti mancano N
  cose"** con **Sistema adesso** e **Pubblica lo stesso**.
- Manuale tecnico (capitolo 65), manuale d'uso (capitoli 23 e 24). Prove nuove `prove/prova-seo-264.js` con `prove/seo264-cli.php` e
  `prove/seo264-classica-263.php` (il controllo della 2.63.0 per il confronto); gruppo 80 degli attacchi (`prove/attacchi-seo-264.js`).
## 2.63.0 (4 dicembre 2026) - Pagine pronte, fogli leggeri, caratteri dal sito, la velocità di ogni pagina

Dal controllo SEO del sito (versione B: "sotto i 200 ms").

- **Pagine pronte** (Impostazioni > Velocità, accese di partenza): la prima visita a una pagina la costruisce e la mette da parte,
  le visite dopo la ricevono già pronta, prima ancora di aprire il database (sul sito di prova da circa 65 ms a 2-3 ms). Solo per
  chi visita senza essere entrato e senza cookie del sito: mai con il pannello aperto, l'Area riservata, il carrello, un'anteprima,
  una POST, parametri nell'indirizzo (quelli di tracciamento come utm_source valgono), un 404, un form con il controllo nella
  pagina, i widget di prenotazione, iscrizione, Vetrina e accesso dei membri, un Host o uno schema diversi da quelli del sito. Si
  svuotano da sole a ogni salvataggio del pannello, quando cambia la versione, dopo un aggiornamento automatico, un ripristino o un
  addon acceso o spento; si rifanno a mezzanotte, all'uscita di un articolo programmato e quando cambia un orario di apertura
  scritto nella pagina. ETag, Last-Modified e 304 veri; il nonce della sicurezza cambia a ogni visita anche per le pagine pronte.
  Età massima a scelta (15 minuti, un'ora, sei ore, un giorno), **Svuota adesso** e l'interruttore.
- **Fogli leggeri**: ogni pagina carica solo il foglio dell'apertura che usa (non gli altri tre) e, dei widget, solo le regole dei
  widget che ci sono, scritte dentro la pagina (la home del kit: 6 KB invece di 62). L'aspetto non cambia: provato al pixel su 151
  pagine, una per widget e una per disposizione dell'Apertura, al computer e al telefono. Spegnibile.
- **Caratteri dal sito**: con un carattere di Google nello Stile, **Scarica i caratteri e servili dal sito** li mette sul sito
  (solo latino ed esteso) e le pagine non chiedono più niente a Google. Cambiando carattere si torna a Google finché non si scarica
  di nuovo; **Torna ai caratteri di Google**.
- **SEO e AEO > Velocità**: le 20 pagine più visitate misurate dal server (risposta alla prima e alla seconda visita, peso, fogli che
  bloccano, foto senza misure o troppo grandi, file chiesti ad altri server) con cosa fare in parole; facoltativi i dati veri degli
  utenti di Chrome (LCP, INP, CLS) e il punteggio di PageSpeed Insights con la chiave gratuita di chi usa il sito, salvata cifrata.
- Manuale tecnico (capitolo 64), manuale d'uso (capitolo 23, "La velocità del sito"). Prove nuove `prove/prova-seo-263.js` con
  `prove/seo263-cli.php`, `prove/caratteri-finto.php` e `prove/pagespeed-finto.php`; gruppo 79 degli attacchi (`prove/attacchi-seo-263.js`).
## 2.62.0 (4 dicembre 2026) - Hubble: note, promemoria, etichette e finestra di manutenzione

Richiesta di Danilo ("Fai tutto" sulle proposte di Hubble): la parte di organizzazione della console, per chi segue molti siti.

- **Note per sito**: nel dettaglio di un sito un campo di testo libero per il tecnico (fino a 2.000 caratteri, a capo tenuti).
- **Promemoria**: un giorno e un testo ("rinnovare il dominio", "chiamare il cliente"). Il giorno arrivato compaiono nel Riepilogo
  fra le cose "Da fare adesso" e in cima al dettaglio del sito, e parte **una sola email** al tecnico con le impostazioni di posta di
  sempre. Pulsanti **Fatto** ed **Elimina**; i promemoria fatti restano in un elenco chiuso. Fino a 50 da fare per sito.
- **Etichette (gruppi)**: in Hubble, Etichette, il tecnico crea etichette con un colore di una tavolozza fissa di nove colori, tutti
  leggibili con il testo bianco; un sito ne può avere più di una. Si mettono dal dettaglio del sito e si vedono sulle schede.
- **Filtro per etichetta** in Siti e nel Riepilogo: i numeri, i grafici e le cose da fare si ricalcolano sul gruppo. In Siti
  "Seleziona tutto il gruppo" e "Aggiorna tutti quelli da aggiornare del gruppo": aggiornamento, pulizia e copia partono sul gruppo
  con i limiti e le conferme di sempre.
- **Finestra di manutenzione per sito**: giorni e orari (anche a cavallo della mezzanotte) nel fuso orario del tecnico, che si
  sceglie in Account (di partenza Europe/Rome). Aggiornamento, pulizia e copia, dal dettaglio o lanciati in blocco, partono solo
  dentro la finestra: fuori aspettano ("In attesa della finestra", nei Comandi e nel registro dei lanci) e partono da soli quando si
  apre, sia con la chiamata diretta al sito sia con la risposta al rapporto. Il rapporto non aspetta mai.
- **Saltare la finestra**: "Aggiorna comunque" la salta sempre; negli altri casi la casella **Ignora la finestra** chiede una seconda
  conferma prima di partire. Il comando resta segnato "fuori dalla finestra, confermato".
- **Finestra per i siti nuovi**: in Account una finestra facoltativa che vale per ogni sito collegato da lì in poi, con la spunta per
  metterla anche ai siti già collegati.
- Il cliente in sola lettura non vede note, promemoria, etichette né finestre; i siti oltre i siti consentiti restano ridotti.
  L'ora dell'aggiornamento automatico notturno la decide ancora il sito: la finestra vale per i comandi della console.
- Note, promemoria e nomi delle etichette (e gli altri testi che arrivano alla console) tolgono anche i caratteri che girano il verso
  del testo.
- Manuale tecnico (capitolo 59), protocollo di Hubble (nota sulla consegna), manuale d'uso (capitolo 43). Prove nuove
  `prove/prova-hubble-262.js` e il gruppo 78 degli attacchi (`prove/attacchi-hubble-262.js`).

## 2.61.0 (3 dicembre 2026) - Foto della misura giusta, dati per Google puliti, redirect più furbi, i motori che leggono il sito

Dal controllo SEO del sito (versione A): le foto, la prima foto, i dati strutturati, la pulizia, i redirect e un controllo nuovo.

- **Le misure delle foto**: ogni foto caricata ha accanto le sue copie da 480, 768, 1200, 1600 e 2560 pixel (solo quelle più
  piccole dell'originale), in WebP e, se il server sa farlo, in AVIF. Ogni `<img>` del sito esce con `srcset`, `sizes`, `width` e
  `height`: il browser scarica la misura giusta per lo schermo e la pagina non salta mentre carica. Al telefono una pagina con tre
  foto grandi è passata da 1315 KB a 124 KB. Le foto caricate prima escono come sempre finché in **Media, Misure create** non si preme
  **Prepara le misure di tutte le foto**: lavora a giri brevi dalla pagina o, se la pagina si chiude, dal cron. Niente librerie in
  più: GD o Imagick, come Foto più leggere. Cancella, rinomina e Pulizia trattano le misure insieme all'originale (Pulizia non le
  propone mai come immagini non usate). La scheda della foto dice quali misure ci sono.
- **La prima foto subito**: nel widget Immagine la tendina **Caricamento** (Automatico, Subito, Quando serve). Con Automatico la prima
  foto della pagina non aspetta lo scorrimento, ha la precedenza e un preload nella testa; le altre aspettano. L'Apertura con la foto
  lo faceva già, ora con il preload e le misure.
- **I dati per Google in un grafo solo**: niente più campi vuoti (logo senza indirizzo, immagine vuota, elenchi vuoti); Orari, Eventi
  e Menu dei widget, i prodotti della Vetrina e gli eventi con iscrizione entrano nello stesso grafo con l'@id dell'Organizzazione
  (gli orari in un'attività "#attivita" parte dell'Organizzazione); un widget ripetuto non ripete i dati; dateModified e l'immagine
  principale delle pagine; le briciole anche per le pagine figlie; blog, categorie e tag come elenco di articoli (CollectionPage con
  ItemList); speakable sul titolo e sull'In breve, se acceso.
- **Pulizia**: una categoria o un tag senza articoli resta raggiungibile ma noindex e senza canonical; il titolo di un link di
  conferma non valido dice "Link non valido"; llms.txt segue le regole di indicizzazione per tipo; il glossario non ripete lo stesso
  elenco su page/2/...: va alla prima con un 301; chi arriva con o senza www va all'indirizzo del sito con un 301; il controllo SEO
  dice "parola chiave" e ha gli accenti, e usa per la descrizione le soglie della Tabella SEO (70-160 caratteri; le regole del testo,
  densità 1,8% e 1000 parole, restano quelle); CSS e JS con il numero di versione restano un anno in memoria nel browser (`.htaccess`
  e l'esempio Nginx).
- **Redirect più furbi** (SEO e AEO, Redirect e 404): "Forse cercavi" per ogni 404 con la pagina dall'indirizzo più simile e **Usa**;
  quante volte è servito ogni redirect e quando l'ultima; le catene segnate con **Accorcia** (e Accorcia tutte), gli anelli in rosso,
  le destinazioni che non ci sono più; **Eliminata per sempre** per rispondere 410 con una pagina che lo dice. Il monitor dei 404 non
  registra indirizzi con caratteri di controllo o non UTF-8.
- **I motori riescono a leggere il sito?** (SEO e AEO, Motori di ricerca): il server apre robots.txt, la sitemap e la home come i
  robot di Google, Bing e delle intelligenze artificiali e come un browser, e dice se il firewall dell'hosting mostra loro una pagina
  di verifica o un codice diverso da 200, con cosa fare nel pannello dell'hosting. Solo il sito stesso (mai un indirizzo scritto da
  qualcuno, mai la rete interna), sei controlli ogni dieci minuti.
- Manuale tecnico, manuale d'uso (capitoli 7, 8 e 23). Prove nuove `prove/prova-seo-261.js` (73) con `prove/seo261-cli.php` e
  `prove/motori-finto.php`; gruppo 77 degli attacchi (`prove/attacchi-seo-261.js`).
## 2.60.0 (3 dicembre 2026) - Hubble: copie a distanza, sito lento, dominio, email, accessi, spazio nel tempo

Richieste di Danilo ("Fai tutto" sulle proposte di Hubble): la copia dei siti dalla console, il sito lento, la scadenza del dominio,
le email che non partono, gli accessi al pannello da indirizzi nuovi e lo storico del peso.

- **Copia del sito a distanza**: "Fai una copia adesso" nel dettaglio di un sito e "Fai una copia dei selezionati" nell'elenco, con
  le regole degli aggiornamenti in blocco (conferma, pochi siti alla volta, 10 comandi al minuto, 20 lanci all'ora, registro,
  "Riprova i falliti"). La copia la fa il sito con il suo motore di Copia del sito e **resta sul sito** (Impostazioni, Copia del
  sito): alla console non arriva mai. Non parte durante un ripristino, un cambio del database o un aggiornamento, né se sul disco non
  c'è posto. Ogni copia fatta da Hubble resta nel registro di Sicurezza del sito.
- **Copia settimanale**: un interruttore per sito nel dettaglio; la console chiede una copia ogni 7 giorni (una copia più recente,
  anche fatta a mano, vale). Nell'elenco "Ultima copia" per ogni sito, fra i filtri "Senza copia da 14 giorni", nel Riepilogo la
  tessera; con la copia settimanale accesa e nessuna copia da 14 giorni il sito va fra le cose da migliorare.
- **Sito lento**: il tempo della home che la console misura ogni 5 minuti ora si tiene, con l'andamento delle ultime 24 ore e degli
  ultimi 7 giorni nel dettaglio e la velocità normale del sito. Avviso (semaforo Online giallo ed email) quando per mezz'ora la home
  è molto più lenta del solito, o sopra i 2 secondi.
- **Scadenza del dominio** accanto a quella del certificato: la console la chiede una volta al giorno al registro dei domini (RDAP,
  in https, senza librerie), a pochi siti per volta. Avviso ed email a 30 e a 7 giorni. Se il registro non la dà: "non disponibile".
- **Email non partite**: il sito dice quante email non sono partite negli ultimi 7 giorni e perché (senza indirizzi). Giallo da una,
  rosso oltre dieci; nel dettaglio la sezione Email con i motivi.
- **Accessi al pannello**: il sito manda gli accessi riusciti degli ultimi 7 giorni (utente, data, indirizzo accorciato ai primi due
  gruppi). La console avvisa quando un utente entra da un indirizzo mai visto per lui. Niente posizione geografica, niente banche
  dati esterne.
- **Spazio nel tempo**: database e file una volta al giorno, il grafico degli ultimi 12 mesi nella sezione Spazio, e l'avviso quando
  lo spazio raddoppia in meno di 3 mesi.
- Le categorie nuove (Dominio, Email, Copie, Spazio) contano nel grafico dei problemi per categoria; i semafori restano sei. I siti
  fino alla 2.59.0 mostrano "non disponibile" dove serve il dato nuovo e "troppo vecchio: aggiornalo prima" per la copia; il cliente
  in sola lettura vede i dati senza pulsanti; i siti oltre i siti consentiti restano ridotti.
- Protocollo di Hubble (comando "copia", rapporto con copie, posta e accessi), manuale tecnico, manuale d'uso (capitolo 43). Prove nuove
  `prove/prova-hubble-260.js` (con il registro finto `prove/rdap-finto.php`) e il gruppo 76 degli attacchi (`prove/attacchi-hubble-260.js`).

## 2.59.0 (3 dicembre 2026) - Hubble: il peso dei siti e "Pulisci i selezionati"

Richieste di Danilo: "In Hubble devi riportare anche il peso del database, e quanto si può pulire", "il pulsante Pulisci siti, che
procederà a pulire i siti selezionati", e le correzioni rimaste aperte nella 2.58.0.

- **Il peso del sito nel rapporto di Hubble**: il database (solo le tabelle del sito) con il numero di tabelle e le cinque più
  pesanti, i file (caricati, aggiornamenti e copie, log) e quanto si può liberare con la pulizia sicura, voce per voce. Le misure
  vengono dalla pagina Pulizia, si rifanno al massimo una volta al giorno e dopo ogni pulizia.
- **La console lo mostra**: nella scheda di ogni sito "Database, File, Si può liberare", nel dettaglio la sezione Spazio, nel
  Riepilogo la tessera "Spazio liberabile" con il peso totale, fra i filtri "Da pulire" (più di 50 MB da liberare). Il cliente in
  sola lettura vede i pesi, non i pulsanti; i siti oltre i siti consentiti restano ridotti.
- **"Pulisci i selezionati"** accanto ad "Aggiorna i selezionati", e **"Pulisci"** nel dettaglio di un sito. Prima una pagina di
  conferma con quanto si libera per ogni sito e in totale; poi la pulizia parte con le regole degli aggiornamenti in blocco (pochi
  siti alla volta, 10 comandi al minuto, 20 lanci all'ora, registro, "Riprova i falliti"). Solo siti dalla 2.59.0 in su: per gli
  altri "troppo vecchio: aggiornalo prima".
- **La pulizia sicura**, l'unica che si può chiedere da Hubble, con le voci e i numeri fissi: pacchetti di aggiornamento già
  applicati, snapshot oltre gli ultimi 3, log fermi da più di 30 giorni, file messi da parte dai ripristini, avanzi del cambio
  database, tabelle di lavoro rimaste, righe dei registri più vecchie di 90 giorni (mai accessi e blocchi della sicurezza), versioni
  dell'editor oltre le ultime 10 (mai quelle pubblicate o con una nota), poi Ottimizza. **Mai** immagini, cestino, copie del sito,
  file dei contatti, contenuti. Non parte durante un ripristino, un cambio del database o un aggiornamento. Il sito risponde con
  quanto ha liberato e manda un rapporto nuovo; ogni pulizia resta nel registro di Sicurezza ("Pulizia del sito").
- **Correzioni**: il "Colore del segno" del menu ora arriva alla voce attiva (prima il foglio dei menu lo copriva; i siti che non lo
  cambiano restano identici, Cantiere non ha più bisogno del suo riparo); l'anteprima di Mosaico mostra i pastelli; la prova della
  consegna unica segue il manifest di oggi. In una cartella il sito porta la cartella anche negli attributi `formaction` dei pulsanti (prima "Pulisci i
  selezionati" di una console in cartella andava alla radice).
- Protocollo di Hubble (comando "pulisci"), manuale tecnico, manuale d'uso (capitolo 43). Prove nuove `prove/prova-hubble-259.js`
  e gruppo 75 degli attacchi (`prove/attacchi-hubble-259.js`).

## 2.58.0 (3 dicembre 2026) - Dieci temi per le arti marziali e il sito Dojo

Richiesta di Danilo: dieci temi per le scuole di arti marziali e un tipo di sito pronto all'installazione.

- **Dieci temi nuovi** in Editor > Temi, tutti con i caratteri serviti dal CMS o del sistema (niente caratteri presi da fuori),
  contrasto di ogni testo almeno 4,5 a 1 misurato su sette pagine a 1280 e 390 px, anteprime in WebP:
  - **Tatami**: carta, nero e rosso lacca, bordi spessi. Per chi insegna nel dojo tradizionale.
  - **Inchiostro**: carta di riso, titoli con le grazie e un timbro rosso nel piede (disegnato, senza ideogrammi).
  - **Rete**: nero con la trama di una rete, giallo acido, titoli stretti in maiuscolo. Per le palestre di sport da combattimento.
  - **Ring**: crema, rosso guantone e oro, come la locandina di un incontro.
  - **Cintura**: bianco e blu con i colori delle cinture nel piede. Per i corsi dei bambini.
  - **Montagna**: ocra e rosso scuro, con il profilo delle montagne sopra il piede.
  - **Cerchio**: crema e arancio bruciato, forme tonde.
  - **Scudo**: grafite e verde calmo, per i corsi di autodifesa.
  - **Podio**: blu elettrico e giallo medaglia, per una squadra agonistica.
  - **Mosaico**: chiaro con sei pastelli, una tinta per ogni disciplina.
  Sul giallo e sull'arancio il testo è scuro. I titoli stretti di Rete, Ring e Podio usano i caratteri del sistema
  (Impact, Arial Black) con il carattere del tema di riserva.
- **Il tipo di sito Dojo** al passo 4 dell'installatore: Home, Discipline, Orari (una tabella per giorno della settimana, leggibile
  anche al telefono), Maestri (widget Squadra), Lezione di prova (con il form dei contatti), Gare ed esami (widget Eventi con tre
  date d'esempio) e Contatti (Mappa e orari della segreteria). Solo widget che esistono già, testi d'esempio senza nomi veri.
- Manuale d'uso (capitoli 2 e 14, una schermata con i dieci temi), manuale dei temi (i titoli stretti con i caratteri del sistema),
  manuale tecnico. Prova nuova `prove/prova-temi-marziali.js`; `prove/prova-kit.js` conta le carte dei tipi di sito dai file del kit.
## 2.57.0 (3 dicembre 2026) - Dieci temi per chi insegna e il kit Formazione

Richiesta di Danilo: dieci temi nuovi dalle tavole "Temi per formatori" e un kit di partenza per chi fa corsi.

- **Dieci temi nuovi in Editor > Temi**, pensati per formatori, docenti e coach: **Aula** (la lavagna: verde ardesia, gesso,
  evidenziatore giallo, bordi tratteggiati e la cornice di legno), **Palco** (nero e ambra, titoli enormi in maiuscolo, pulsanti
  a pillola), **Bussola** (blu notte e oro, titoli sottili con le grazie), **Accademia** (bianco e blu, caratteri classici, tabelle
  ordinate), **Diploma** (bianco e verde petrolio, riquadri come timbri con il bordo doppio), **Quaderno** (carta a quadretti,
  inchiostro blu, evidenziatore verde, ombre piene), **Diretta** (studio scuro, rosso "in onda", numeri a spaziatura fissa),
  **Cantiere** (grigio cemento e nero, arancione solo come fondo e mai come testo sul chiaro, la fascia a strisce), **Bacheca**
  (foglietti colorati appesi con la puntina, titoli a mano) e **Respiro** (sabbia e salvia, angoli molto tondi, tanto spazio).
  Con gli undici di prima i temi sono 21. Ogni tema ha colori e caratteri in Stile del sito, header e footer suoi, le infografiche
  con i suoi colori e il foglio delle forme; nessun carattere scaricato da fuori: Inter e Space Grotesk serviti in casa o i
  caratteri del computer (Georgia, Garamond, Trebuchet, quelli a spaziatura fissa e, per i titoli a mano, quelli scritti a mano
  che il computer ha, con il carattere dei titoli come riserva). Contrasto di almeno 4,5 a 1 misurato su sette pagine, come gli
  otto temi della 2.5.0. Il tema d'esempio Lavagna del manuale dei temi resta com'è.
- **Il kit Formazione**, la quinta carta del passo 4 dell'installatore (e delle carte della dashboard finché il tipo di sito è
  in prova): Home (apertura, numeri, i corsi in tre schede, le prossime date con il widget Eventi, testimonianze, invito), Chi
  sono, Percorsi (tre listini, i passi, le domande), Calendario (il widget Eventi con quattro date d'esempio), Testimonianze
  (recensioni scritte a mano), Fai il test e Contatti con il form "Scrivimi"; due articoli d'esempio e il menu con le sette
  pagine. Usa solo widget e sezioni pronte che ci sono già: gli addon restano spenti. Testi d'esempio neutri, senza nomi veri;
  sta bene con tutti i temi.
- **Fai il test, la scelta**: la pagina nasce sempre ed è un piccolo test da fare da soli (cinque domande scritte nella pagina
  e due pulsanti verso Contatti e Percorsi), così funziona anche senza l'addon Test. Chi accende l'addon Test costruisce il suo
  test (indirizzo `/fai-il-test/<nome>/`, che non si scontra con la pagina `/fai-il-test/`) e nella pagina mette un Riquadro in
  evidenza verso il test.
- Manuale d'uso: capitoli 2 (il kit e la scelta su Fai il test) e 14 (i dieci temi, una schermata d'insieme); manuale dei temi;
  manuale tecnico.

## 2.56.0 (2 dicembre 2026) - La guida a schede nell'area dei commerciali

Richiesta di Danilo: "Per il crm voglio che crei un manuale a parte fatto solo di infografiche super efficaci che facciano capire
immediatamente cosa fare per fare le attività. Dovranno essere delle schede singole con tutte le info necessarie a fare un'attività.
Produci tutte quelle necessarie per poter lavorare." Solo dentro l'area /crm/: non è un documento in più nello zip, nel Download o nel
sito di plumeCMS.

- **La Guida, all'indirizzo /crm/guida/ dell'area.** Trenta schede, una per ogni cosa da fare, raggruppate in Primi passi (entrare,
  uscire, il codice del telefono, la password dimenticata, il CRM sulla schermata Home di un iPhone e di un Android, la grafica), La
  giornata (la pagina Oggi, Fatto con l'esito, rimandare, aggiungere un'attività, il calendario, la settimana, le attività nel
  calendario del telefono), Contatti (chiamare, WhatsApp ed email, cercare, la scheda e la cronologia, il contatto nuovo, note e
  chiamate, leggere una risposta, chi è sul sito adesso, il consenso alla newsletter), Trattative (spostare di fase, vinta o persa,
  aprirne una), Preventivi (crearlo, mandarlo e sapere se l'ha aperto o accettato, la revisione) e Il tuo accesso (cambiare la password,
  uscire dagli altri dispositivi). L'indice ha tessere grandi e la ricerca per parole (anche senza accenti); con una ricerca vuota dice
  cosa provare.
- **Ogni scheda si capisce in pochi secondi**: il risultato nel titolo, dove si trova nel menu, da due a cinque passi numerati grandi,
  ognuno con la schermata vera dell'area ritagliata e il punto da toccare segnato da un riquadro con il numero del passo; poi "Cosa vedi
  dopo" (il segno che è andata bene), "Se non funziona" (le cause più comuni con la soluzione) e le schede collegate. Per i passi che
  succedono nel telefono (il pulsante Condividi di Safari, i tre puntini di Chrome, l'email con il link) c'è un disegno.
- **Il pulsante "?" in alto, in ogni pagina dell'area**, apre la scheda di quella pagina (in Attività "Segnare un'attività come fatta",
  in un preventivo "Mandare il preventivo...", e così via). La guida si apre anche da Il mio accesso e dal fondo di Oggi.
- Le schede seguono l'aspetto scelto da ogni commerciale (i cinque aspetti della 2.55.0) e **si stampano su un foglio A4** con il
  pulsante "Stampa la scheda", in chiaro anche con gli aspetti scuri.
- La guida si apre solo a chi è entrato nell'area e solo con l'area accesa; non legge dati dei clienti e le schermate usano dati
  d'esempio (Studio Rossi e i suoi clienti).

## 2.55.0 (2 dicembre 2026) - Cinque aspetti e il calendario nell'area dei commerciali

Richiesta di Danilo: "Procedi inserendo tutte le grafiche. Per default metti l'agenda a contrasto, ma permetti a ogni utente di
impostare come default quella che preferiscono. Aggiungi un calendario che indichi gli appuntamenti già passati e quelli futuri.
Cliccando sulla data del calendario dovranno vedersi i dettagli di quella giornata."

- **Cinque aspetti per l'area /crm/**, dalle cinque proposte di grafica: *Chiaro professionale* (bianco e blu, menu largo a sinistra),
  *Notte* (scuro, una fila di icone a sinistra), *Cosmo* (lo stile di plumeCMS: blu notte, ciano e viola, menu in alto), *Bottega calda*
  (carta crema e verde bosco, menu verde a sinistra) e *Agenda a contrasto* (bianco, nero e giallo, scritte grandi, menu in alto). Valgono
  per tutte le pagine dell'area, accesso compreso. Al telefono il menu resta in basso in tutti e cinque.
- **Di partenza Agenda a contrasto**, anche sui siti che si aggiornano. **Ogni commerciale sceglie il suo** in *Il mio accesso*: cinque
  carte con un'anteprima, un tocco e l'aspetto cambia subito. La scelta è solo sua (gli altri non la vedono) e lo segue su ogni
  telefono o computer da cui entra. L'amministratore può cambiare l'aspetto di partenza in **CRM, Impostazioni del CRM**, riquadro
  "Area dei commerciali fuori dal pannello".
- **Il calendario**, voce nuova del menu: il mese con le attività e gli appuntamenti del commerciale (solo i suoi). I passati e i
  futuri si distinguono a colpo d'occhio anche per chi non distingue i colori: pallino pieno *in programma*, pallino vuoto *passato*,
  spunta *fatto*, con la legenda. Oggi è segnato, con Mese prima e Mese dopo. **Toccando un giorno** si vedono i suoi dettagli: ora,
  tipo, con chi, azienda, luogo, nota, l'esito di quelli passati, e i pulsanti **Fatto**, **A domani** e **Chiama**. Al telefono il mese
  è compatto (i pallini sotto i giorni) e i dettagli stanno sotto; al computer i titoli stanno nei giorni e i dettagli accanto. La
  settimana di prima resta, con le schede Mese e Settimana. Con le Prenotazioni accese le voci sono le stesse dell'Agenda, senza doppioni.
- Corretto: al telefono il segnaposto del prezzo nelle righe del preventivo era tagliato (ora il prezzo ha una riga tutta sua).

## 2.54.0 (2 dicembre 2026) - Il CRM dei commerciali fuori dal pannello

Richiesta di Danilo: "Voglio che il crm sia raggiungibile anche al di fuori del backend. Deve poter essere gestito dai commerciali, che non
dovranno entrare per gestire le proprie attività."

- **Un'area tutta per i commerciali, all'indirizzo /crm/ del sito** (per esempio https://www.studiorossi.it/crm/, anche con il sito in una
  cartella). È lo stesso CRM di sempre, con gli stessi dati e le stesse regole: cambia solo la porta d'ingresso e l'aspetto. Ogni
  commerciale vede e tocca solo i suoi contatti, le sue attività, le sue trattative e i suoi preventivi (e quelli di nessuno, se in
  Impostazioni del CRM lo permetti).
- **Si entra con lo stesso nome utente e la stessa password del sito**, con il secondo fattore per chi ce l'ha. Il blocco dopo troppi
  tentativi sbagliati è lo stesso del pannello. "Password dimenticata?" usa il link per email che c'è già.
- **Pensata per il telefono**: menu in basso con Oggi, Attività, Contatti, Trattative e Preventivi (al computer il menu sta a sinistra).
  - *Oggi*: le attività di oggi e quelle scadute, le risposte arrivate da leggere, chi dei suoi contatti è sul sito adesso (se è acceso),
    le trattative da seguire.
  - *Attività*: per giorno, **Fatto** con un tocco, **A domani**, oppure un giorno e un'ora scelti; la settimana (con le Prenotazioni
    accese è la stessa Agenda) e il link per vedere le attività nel calendario del telefono.
  - *Contatti*: la ricerca e la scheda con **Chiama**, **WhatsApp**, l'email del CRM, le note, le chiamate, la cronologia e il consenso
    registrato a voce; il contatto nuovo.
  - *Trattative*: al telefono una fase alla volta con le linguette, "Sposta in", **Segna vinta** e **Segna persa** con il motivo.
  - *Preventivi*: si creano dalla trattativa, si scrivono, si mandano, si vede quando il cliente li apre e li accetta, e si fa la revisione.
- **Si installa sul telefono come un'app**: la pagina di benvenuto spiega come metterla sulla schermata Home, con iPhone e con Android. Il
  telefono tiene in memoria solo la grafica, **mai i dati dei clienti**: senza rete l'area lo dice.
- **Il commerciale non entra più nel pannello**: se apre il pannello viene portato nella sua area (già dentro, senza riscrivere la
  password). L'amministratore usa il CRM nel pannello come prima e può entrare anche nell'area.
- In **CRM, Impostazioni del CRM** c'è il riquadro "Area dei commerciali fuori dal pannello": l'interruttore (acceso di partenza),
  l'indirizzo da dare ai commerciali con **Copia l'indirizzo** e il codice QR da inquadrare con il telefono. Spenta, l'indirizzo non
  risponde e i commerciali lavorano nel pannello come prima.
- Sicurezza: ogni azione ha il controllo che venga dalla pagina giusta, nessun indirizzo da solo cambia qualcosa, le pagine dell'area non
  finiscono sui motori di ricerca, né nella sitemap né in llms.txt. La sessione dell'area è separata da quella del pannello.

## 2.53.1 (1 dicembre 2026) - Hubble: la versione giusta da installare e "Aggiorna comunque"

Due segnalazioni di Danilo dello stesso giorno.

- **La versione da installare è quella vera.** Con plumecms.it e la console alla 2.53.0, la sezione Siti di Hubble diceva "Da aggiornare
  a 2.52.0" per un sito alla 2.50.0, "2.48.1 -> 2.50.0" per un altro, e per altri ancora "nessuna versione più nuova nota, il sito
  controlla da solo". Il motivo: la console mostrava la versione che ogni sito aveva scritto nel suo ultimo rapporto, presa dal controllo
  che il sito fa una volta al giorno (quindi anche di un giorno prima). L'aggiornamento invece installava già l'ultima: erano sbagliate le
  scritte, non quello che succedeva. Ora la console chiede lei a plumecms.it qual è l'ultima versione ufficiale (al massimo una volta ogni
  15 minuti, e di nuovo quando apri la conferma di un aggiornamento) e la usa dappertutto: l'etichetta "Da aggiornare a", il filtro "Con un
  aggiornamento" e i suoi numeri, il Riepilogo con il grafico delle versioni e "Da fare adesso", la conferma dell'aggiornamento, il
  semaforo Aggiornamenti e il dettaglio del sito. Un sito che ha già l'ultima versione risulta "già aggiornato" e non entra in "Aggiorna
  tutti quelli da aggiornare".
- In cima a Siti e al Riepilogo una riga dice **"Ultima versione ufficiale: 2.53.0 (controllata alle 21:50)"**. Se plumecms.it non risponde,
  la console usa come prima la versione più nuova che i siti hanno indicato nei rapporti, e lo dice.
- **"Aggiorna comunque".** Un sito può rifiutare l'aggiornamento da Hubble: perché ha moduli suoi, perché nel suo pannello c'è un pacchetto
  caricato a mano e non ancora applicato, o perché l'ultimo tentativo con quella versione non è riuscito. Ora sulla riga di un sito che ha
  rifiutato c'è il pulsante **Aggiorna comunque**, sull'ultimo aggiornamento lanciato c'è **Forza i rifiutati**, e nella finestra di conferma
  la spunta **Forza anche i siti che rifiutano** (spenta di partenza). Ogni volta la console chiede una seconda conferma, che spiega il
  rischio in parole semplici e, sito per sito, perché aveva rifiutato e cosa vuol dire forzare.
- Forzare non salta nessuna sicurezza: il sito installa solo il pacchetto ufficiale con la firma di plumeCMS (un pacchetto senza firma non si
  installa mai, neanche forzando), fa la copia prima, controlla le sue pagine dopo e torna com'era da solo se il controllo non passa. La
  cartella dei moduli del sito non si tocca; il pacchetto caricato a mano resta lì, non applicato e non cancellato. Nel registro degli
  aggiornamenti del sito resta scritto "Forzato da Hubble", e nel registro della console l'aggiornamento è segnato "forzato".
- Forza solo il tecnico che segue i siti (il cliente no), solo sui siti suoi e dentro i siti consentiti. Un sito con una versione prima della
  2.53.1 non conosce l'aggiornamento forzato: la console lo dice ("aggiornalo dal pannello") e non glielo manda.
- Per i tecnici: l'informazione "forza" viaggia dentro la parte firmata del comando (protocollo Hubble, punto 5), anche quando il comando
  arriva con la risposta al rapporto.

## 2.53.0 (1 dicembre 2026) - Hubble: il riepilogo con i grafici e l'aggiornamento di più siti insieme

Tre richieste di Danilo.

- **Hubble, il Riepilogo.** Quando il tecnico entra nella console non vede più l'elenco dei siti ma un **Riepilogo** che si legge
  a colpo d'occhio: quanti siti sono collegati, quanti hanno qualcosa da sistemare (rosso), da migliorare o sono tutti a posto,
  quanti hanno un aggiornamento da installare, quanti non rispondono adesso e quanti certificati scadono entro 30 giorni. Ogni
  numero porta ai siti di quel tipo.
- **I grafici**, fatti dentro la console senza programmi di altri: lo stato dei siti (una ciambella con la legenda in parole), le
  versioni di plumeCMS installate, quanto i siti sono stati online negli ultimi 30 giorni (con i numeri giorno per giorno), i
  problemi per categoria e le scadenze dei certificati. Ogni grafico ha anche i numeri scritti: chi non distingue i colori o usa
  un lettore di schermo non perde niente.
- **Da fare adesso**: i siti da guardare per primi (giù, con qualcosa da sistemare, con il certificato in scadenza), ognuno con il
  link al suo dettaglio e, se c'è una versione nuova, il pulsante per aggiornarlo.
- I siti **oltre i siti consentiti** non entrano nei numeri: una riga dice quanti sono e porta a "Chiedi più siti" o al rinnovo.
  Il cliente in sola lettura vede il riepilogo dei soli siti a cui è invitato, senza pulsanti.
- **La sezione Siti** (nella barra in alto, accanto a Riepilogo) è l'elenco dei siti di sempre, con i **filtri**: tutti, con un
  aggiornamento, con problemi, da sistemare, da migliorare, non raggiungibili, ognuno con il numero dei siti; e la ricerca per nome.
  Il filtro resta nell'indirizzo: la pagina si ricarica o si manda a un collega così com'è. "Collega un sito" ora sta qui.
- **Aggiornare più siti insieme.** Una casella accanto a ogni sito, "Seleziona tutti quelli mostrati", e due pulsanti:
  **Aggiorna i selezionati** e **Aggiorna tutti quelli da aggiornare**. Prima di partire una finestra elenca i siti con la versione di
  arrivo. La console li aggiorna pochi alla volta con il comando "Aggiorna ora" di sempre (niente di nuovo arriva ai siti): la pagina
  mostra per ogni sito "In coda", "In corso", "Fatto" con la versione nuova, "Fallito" o "Rifiutato" con il motivo in parole, e si
  aggiorna da sola. Se chiudi la pagina la console continua da sola; lo stato lo ritrovi riaprendola. **Riprova i falliti** rimette
  in coda quelli andati male. In fondo alla pagina c'è il registro degli aggiornamenti lanciati: quando, chi, quali siti, com'è andata.
- **Sicurezza**: aggiorna solo il tecnico che segue i siti (il cliente no), solo i suoi siti collegati e dentro il limite; niente
  doppioni in coda, al massimo 10 comandi al minuto e 20 aggiornamenti lanciati all'ora per tecnico. Il sito decide sempre lui: se
  ha moduli suoi o è già aggiornato, la riga lo dice.
- **Il manuale d'uso** può pesare fino a 16 MB (decisione di Danilo: "Procedi tranquillamente con il manuale"): nel capitolo del CRM
  tornano le due schermate che nella 2.52.0 erano rimaste fuori (Sul sito adesso e il preventivo in bozza), e il capitolo di Hubble
  ha le schermate nuove del Riepilogo e della sezione Siti.
- La console si aggiorna con il suo pacchetto (**hubble.plumecms-2.53.0-aggiornamento.zip**); i siti collegati non devono fare niente.
- **Sito collegato a Hubble**: il controllo dell'indirizzo della console scriveva un avviso nel registro degli errori a ogni collegamento
  ("Unknown modifier"); corretto, nessun cambio per chi usa il sito.

## 2.52.0 (1 dicembre 2026) - Chi è sul sito adesso e preventivi accettati online

Due cose nuove nel CRM, sempre con quello che c'è già nel sito (regola di Danilo: "niente roba ridondata"): le visite le conta
l'addon Statistiche, le email sono quelle della newsletter e del CRM, i prodotti e i dati del negozio vengono dalla Vetrina.

- **Chi è sul sito adesso.** Quando un contatto clicca un link di una campagna o di un'automazione della newsletter, il sito può
  riconoscerlo sulle pagine che legge dopo. In **CRM > Oggi** c'è il riquadro **Sul sito adesso**: chi dei tuoi contatti è sul
  sito negli ultimi 5 minuti, con la pagina che guarda e da quanto; si aggiorna da solo, senza ricaricare. Nella scheda del
  contatto c'è **Pagine visitate**, giorno per giorno, e nella cronologia una riga per ogni visita.
- **Pagine importanti**: in **Impostazioni del CRM** scrivi gli indirizzi che contano (per esempio la pagina dei prezzi). Quando un
  contatto riconosciuto ne visita una nasce un'attività per il suo commerciale (una sola per contatto e pagina in 24 ore), il
  punteggio di interesse cresce e parte l'innesco delle automazioni **CRM: visita una pagina importante del sito**.
- **La privacy prima di tutto**: la funzione è **spenta** finché non la accendi; si riconosce solo chi è iscritto alla newsletter
  e ha il consenso al tracciamento; chi si disiscrive, toglie il consenso o rifiuta dal banner dei cookie del sito smette subito
  di essere riconosciuto. Il browser tiene solo un codice firmato (mai l'email), nessun dato va a terzi. Le visite le registrano le
  Statistiche: se sono spente la funzione non c'è, e il CRM ha il pulsante per accenderle. Il paragrafo per l'informativa privacy è
  pronto in Statistiche, Impostazioni e privacy. Le email scritte dalla scheda di un contatto non riconoscono nessuno.
- **Preventivi che il cliente accetta online.** Dalla trattativa: **Crea un preventivo**, con le righe (descrizione, quantità,
  prezzo, IVA e sconto per riga), lo sconto sul totale, le note, le condizioni e la data di validità. Con la Vetrina accesa le
  righe si prendono dai prodotti del negozio, e i dati di chi emette (nome, partita IVA, indirizzo) sono quelli del negozio;
  senza, si scrivono nelle Impostazioni del CRM.
- **Si manda con l'email del CRM**, con un link alla pagina del preventivo: la grafica del sito, si stampa, non va sui motori di
  ricerca, e il CRM sa quando e quante volte il cliente l'ha aperta (le tue aperture non contano). Il cliente scrive nome e cognome,
  spunta "Accetto il preventivo e le condizioni" e preme **Accetto il preventivo**: il CRM registra data, ora, indirizzo e il testo
  esatto accettato, la trattativa diventa vinta con il valore del preventivo, nasce un'attività per il commerciale, al cliente e al
  commerciale arriva un'email di conferma, e parte l'innesco **CRM: un preventivo viene accettato o rifiutato** (per esempio il
  benvenuto clienti). Se lo rifiuta, con un motivo se vuole, la trattativa diventa persa.
- **Numeri e revisioni**: i preventivi sono numerati per anno (2026-0001, 2026-0002...), il numero si dà solo quando il preventivo
  parte, quindi una bozza cancellata non lascia buchi. Dopo l'invio un preventivo non si modifica più: si fa una **revisione**
  (2026-0001/2), e quella di prima non si accetta più. Un preventivo scaduto non si accetta: il cliente può chiedere il rinnovo e al
  commerciale arriva l'avviso.
- **Il commerciale** vede e crea solo i preventivi delle sue trattative; l'amministratore tutti. Nuova voce **Preventivi** nel
  menu del CRM.

## 2.51.0 (30 novembre 2026) - Il CRM senza doppioni

Regola di Danilo: "Non voglio roba ridondata. Ogni addon deve interfacciarsi con quello che già è in essere. Il CRM lavorerà con
la base contatti dei form e delle newsletter." La 2.50.0 aveva messo nel CRM due doppioni: questa versione li toglie e aggiunge
due cose alle automazioni che ci sono già.

- **"Compiti" adesso si chiama "Attività"**, ovunque nel CRM: menu, pagina Oggi, scheda del contatto, calendario, email del
  mattino e promemoria, messaggi, automazioni ("CRM: crea un'attività", "CRM: un'attività si chiude con un esito"). I dati sono
  gli stessi; i vecchi indirizzi della pagina (anche quelli nelle email già arrivate) portano alla pagina nuova.
- **Un'importazione sola**: la pagina Importa del CRM non c'è più. Si importa da **Newsletter e form > Contatti > Importa
  contatti**, con la stessa anteprima, lo stesso resoconto e lo stesso "Lascia perdere". Con il CRM acceso ci sono in più le
  colonne del CRM (azienda, ruolo, telefono, commerciale, fase e titolo della trattativa, note) e la domanda **Questi contatti
  hanno dato il consenso a ricevere la newsletter?**: con **No** entrano solo nel CRM, senza newsletter; con **Sì** si conferma il consenso
  come sempre e si può scrivere da dove viene. Chi c'era già non cambia stato, e chi si è disiscritto o è in lista nera non si tocca. Anche
  **Esporta i contatti** della newsletter ha le colonne del CRM. Sui siti aggiornati spariscono le due tabelle della vecchia
  importazione del CRM (i contatti importati restano tutti). Da sapere: la vecchia importazione aveva "Annulla l'importazione"
  dopo la fine, quella della newsletter no; e il commerciale non esporta più (l'esportazione è dell'amministratore).
- **Un calendario solo**: con l'addon Prenotazioni acceso, le attività del CRM con il giorno e l'ora compaiono nella sua
  **Agenda**, con il loro colore e la scritta CRM, e un clic apre la scheda del contatto. Il commerciale apre l'Agenda e ci vede
  solo le sue attività, mai le prenotazioni dei clienti. La voce Calendario del CRM porta lì. Con Prenotazioni spento il CRM ha
  il suo calendario come prima. Il file .ics, il link personale del calendario e i promemoria restano in tutti e due i casi.
- **Email personali del commerciale nelle automazioni**: nel passo Email c'è la spunta **Manda come email personale del
  commerciale assegnato**. Parte in testo semplice, con il nome del commerciale come mittente e le risposte verso la casella del
  CRM, senza grafica e senza contare aperture e clic, e finisce nella scheda del contatto. Valgono le regole di sempre: solo a chi
  è iscritto, mai a chi è in lista nera o ha chiesto di non essere contattato.
- **"Esce se risponde"**: fra le regole d'uscita di un'automazione c'è **risponde a un'email**. Quando la casella collegata al CRM
  riceve una risposta della persona, lei esce dall'automazione e il suo commerciale trova l'attività "Ha risposto: ...".
- Manuale d'uso, capitolo 44 riscritto (con le schermate nuove: Agenda, importazione con il consenso, email personale), e un
  richiamo nei capitoli 20 e 32.
- Prove nuove: `prove/prova-crm-251.js` e il gruppo 68 degli attacchi. **Non provato**: una casella di posta vera, posta e
  hosting veri.

## 2.50.0 (30 novembre 2026) - Il CRM scrive, ha il calendario e importa i contatti

Richiesta di Danilo: "procedi con le altre cose del CRM".

- **Scrivi ai contatti dalla loro scheda.** Nella scheda di un contatto c'è la sezione Email: "Scrivi un'email" parte con il tuo
  nome e l'indirizzo del sito (o un altro indirizzo confermato in Consegna delle email), in testo semplice, senza immagini e senza
  link che contano i clic. È corrispondenza di lavoro, non una newsletter: parte anche a chi è solo nel CRM, ma mai a chi è in
  lista nera o ha chiesto di non essere contattato (c'è la casella nuova "Ha chiesto di non essere contattato" fra i dati).
- **Le risposte tornano nella scheda.** L'amministratore collega la casella di posta in Impostazioni del CRM (server, porta,
  utente, password, che si salva cifrata; "Prova la connessione", "Leggi adesso"). Il CRM la legge da solo con il cron, in sola
  lettura (non cancella, non sposta, non segna niente), e mette nella scheda le risposte alle sue email e le email che arrivano
  dai contatti del CRM, segnate "da leggere". In CRM > Oggi c'è il riquadro "Risposte da leggere"; dalla scheda "Rispondi" e
  "Segna come letta". Risposte automatiche ed email non consegnate si saltano. Chi non collega la casella le registra a mano.
- **Il calendario degli appuntamenti.** CRM > Calendario, a mese o a settimana (al telefono una lista per giorno): "+" su un
  giorno crea un appuntamento quel giorno, un clic su un appuntamento apre la sua scheda. Gli appuntamenti hanno durata, luogo,
  un promemoria per email al commerciale (da 10 minuti a un giorno prima) e il file .ics da aprire nel calendario del telefono.
  Ogni utente ha il suo link segreto del calendario da aggiungere a Google, Apple o Outlook, con i soli suoi appuntamenti: si
  rifà o si toglie quando vuoi. Il commerciale vede solo i suoi.
- **Importa i contatti da un file** (solo l'amministratore, CRM > Importa): CSV o Excel, con l'abbinamento delle colonne ai campi
  del CRM (email, nome, cognome, telefono, azienda, ruolo, commerciale, fase e titolo della trattativa, note, tag, consenso).
  Prima di scrivere c'è sempre l'anteprima: nuovi, da aggiornare, scartati e perché. Chi entra dal file è solo nel CRM, a meno
  che il file dica sì al consenso e tu scriva come l'hanno dato (resta nel registro dei consensi); chi c'era già non cambia mai il
  suo stato (chi si è disiscritto resta disiscritto). Alla fine il resoconto e "Annulla l'importazione", che toglie i contatti
  nuovi che nessuno ha toccato dopo. In Contatti, "Esporta in CSV" scarica i contatti che vedi, senza formule pericolose per
  Excel.
- Le email del CRM hanno un codice nel loro identificativo (Message-ID) per riconoscere le risposte: il motore della posta ora
  tiene l'identificativo che gli passa il CRM con SMTP, Amazon SES e Mailgun.
- Manuale d'uso, capitolo 44, con le prime sette schermate del CRM (Oggi, Trattative, Email, casella, calendario,
  importazione e anteprima).
- Prove nuove: `prove/prova-crm-250.js` (con il server di posta finto e il server IMAP finto `prove/imap-finto.py`) e il gruppo
  67 degli attacchi. **Non provato**: una casella IMAP vera (con SSL/TLS o STARTTLS), Brevo con l'identificativo delle email, i
  programmi di calendario veri sul link personale, posta e hosting veri.

## 2.49.0 (30 novembre 2026) - Il CRM dentro plumeCMS, a doppia mandata con la newsletter

Richiesta di Danilo: "Parti subito con il CRM che dovrà essere legato a doppia mandata con le newsletter."

- **Un addon nuovo, CRM**, spento finché non lo accendi da Impostazioni > Addon: contatti, aziende, trattative a colonne con il
  trascinamento (e "Sposta in" da tastiera), compiti (chiamata, scrivere, appuntamento) con l'esito, note e chiamate registrate,
  una cronologia unica per ogni persona, il punteggio di interesse, le fasi delle trattative a scelta (di partenza Nuovo contatto,
  Contattato, Proposta inviata, Trattativa, Vinta, Persa; Persa chiede il motivo).
- **Le persone sono le stesse della newsletter**: un contatto del CRM è un contatto della newsletter, con gli stessi dati, tag,
  liste e cronologia. La cronologia mette insieme email ricevute, aperture, clic, form, iscrizioni e uscite, note, chiamate,
  compiti, passaggi delle trattative e, se gli addon sono accesi, prenotazioni, iscrizioni agli eventi e ordini.
- **Consenso**: chi entra dal CRM (o da un form che non è un'iscrizione) senza consenso ha lo stato nuovo "solo nel CRM" e non
  riceve campagne né automazioni. Riceve dopo essersi iscritto da un form (con la doppia conferma, se c'è), oppure se il commerciale
  registra a mano il consenso con la fonte: resta nel registro dei consensi con la data e il nome di chi l'ha scritto. Chi si è
  disiscritto non si riscrive dal CRM.
- **Il ruolo Commerciale** (Utenti): entra nel CRM e vede solo i suoi contatti, aziende, trattative e compiti (e, se l'amministratore
  lo permette, quelli di nessuno da prendere in carico). Fuori dal CRM ogni pagina risponde 403, ogni scheda di un altro 404.
- **I miei compiti di oggi** in cima al CRM e in dashboard, e ogni mattina un'email con i compiti di oggi e quelli scaduti, una sola
  volta al giorno.
- **Dalla newsletter al CRM**: nelle automazioni le azioni "CRM: crea un compito" e "CRM: crea o sposta una trattativa" e l'innesco
  "CRM: supera un punteggio di interesse"; dal report di una campagna "Crea compiti nel CRM per chi ha cliccato"; ogni form del sito
  fa entrare la persona nel CRM.
- **Dal CRM alla newsletter**: gli inneschi "CRM: la trattativa entra in una fase" e "CRM: un compito si chiude con un esito" (solo
  per chi è iscritto), nei segmenti il gruppo CRM (fase, commerciale, azienda, punteggio, trattativa aperta, valore), dalla scheda
  "Aggiungi a una lista" e "Fai entrare in un'automazione".
- **L'addon che mandava i form a un CRM esterno non c'è più** (decisione di Danilo): al suo posto il CRM di plumeCMS.
- Nel nucleo, per gli addon: azioni e inneschi delle automazioni e campi dei segmenti che arrivano da un addon, ruoli degli utenti
  dati da un addon, riquadri in dashboard, pulsanti nel report delle campagne. Senza addon accesi il pannello e il sito restano come
  prima. Manuale d'uso capitolo 44 (il 42 è tolto), manuale tecnico capitolo 61.
## 2.48.1 (30 novembre 2026) - L'editor visuale carica sempre la pagina

- **La tela dell'editor a volte restava vuota** (segnalazione di Danilo su plumecms.it: "a volte carica il contenuto a volte non lo carica,
  pur avendo gli oggetti nel navigatore"): si vedevano solo header e footer. La tela avvisa il pannello che è pronta appena carica; se lo
  script del pannello arrivava dopo (file grandi come l'editor del testo ancora in arrivo, tela già in memoria del browser) l'avviso si
  perdeva e il disegno non partiva mai. Ora il pannello chiede lui alla tela se è pronta, subito e a ogni caricamento della tela.
  Riprodotto in prova con lo script del pannello rallentato di 2,5 secondi: prima 0 tele piene su 5, ora 5 su 5.

## 2.48.0 (30 novembre 2026) - Hubble nella home di plumeCMS e la presentazione della console rifatta

Due richieste di Danilo: "aggiungiamo Hubble all'home page di plumecms" e "lavoriamo anche all'home page di hubble".

- **La presentazione della console** (`/hubble/` per chi non è entrato e `/hubble/cos-e/`) è rifatta nella lingua del sito di
  plumeCMS e delle aperture: fondo blu notte con aloni viola e ciano, occhiello ciano, titoli grandi maiuscoli con la parte in
  evidenza sfumata, la schermata della console in una finestra di vetro in bianco e nero con il velo ciano-viola, riquadri di vetro.
  Contenuti di prima ma più visivi e con meno testo: quattro numeri in evidenza (un controllo ogni 5 minuti, 6 semafori per sito,
  3 siti gratis, 1 rapporto al mese), dodici riquadri brevi, il bordo rosso con categoria, gravità e cosa fare, la mattina di Marco in
  tre momenti, i tre passi con i numeri grandi, le schermate del rapporto grandi, "Gratis fino a 3 siti" con il 3 grande, le domande, e i
  due pulsanti anche in fondo. I colori sono fissati nella pagina (`.hcp` in `addon/hubble/assets/hubble.css`): l'aspetto è lo stesso
  con qualunque tema del sito che fa da console. Niente JavaScript, niente movimento obbligato; contrasto dei testi almeno 4,5; nessuno
  scorrimento di lato a 1280, 768 e 390 px. Il resto della console (area del tecnico e del cliente, pannello) non cambia aspetto.
- `hc_barra()` (barra della console e striscia della scadenza) separata da `hc_riquadro()`: la usa anche la presentazione per chi è
  entrato. `hc_foto()` accetta una classe per la figura. Addon "Hubble, la console" 1.4.0.
- **Sito di plumeCMS**: nella home la riga verso Hubble sotto la griglia dei sei riquadri diventa una fascia vera (`#hubble`): "Per
  chi segue più siti", "Tutti i tuoi siti, in un solo posto", quattro punti, "Gratis fino a 3 siti" (nessun prezzo), **Scopri Hubble**
  verso `/console-hubble/` e **Crea un account gratuito** verso la registrazione della console, con la schermata della console.
  L'invito finale perde la tinta di fondo (le fasce si alternano). Novità 2.48.0 nella pagina Scarica.
- Prove: `prove/prova-hubble-245.js` adattata ai testi nuovi, con i controlli dello stile (112), controlli "2.48.0 home" in
  `prove/prova-sito-plumecms.js`.

## 2.47.0 (30 novembre 2026) - Hubble solo su hubble.plumecms.it

Decisione di Danilo: "Nessuno deve avere la possibilità di crearsi il proprio hubble. Hubble è solo una prerogativa di plumecms."

- **I siti si collegano solo alla console ufficiale** (`https://hubble.plumecms.it`, `HUBBLE_UFFICIALI` in `includes/hubble.php`,
  come `VERSIONE_SITO_UFFICIALE`). Un codice HUBBLE1- di un'altra console si rifiuta subito, senza chiamarla: "Questo codice non viene
  dalla console ufficiale di plumeCMS (hubble.plumecms.it)". Nessuna chiamata parte verso un altro indirizzo (`hubble_post`), e i
  comandi in arrivo valgono solo dalla console ufficiale.
- **Un sito già collegato a un'altra console** (possibile fino alla 2.46.0) si scollega da solo alla prima occasione (dashboard,
  Impostazioni > Hubble, rapporto, giro quotidiano, comando in arrivo, che riceve 410): una riga nel registro della sicurezza e un
  avviso nella dashboard per 30 giorni, con il link a Impostazioni > Hubble. Alla vecchia console non si manda niente.
- **La console non è più nel prodotto.** Lo zip completo e quello di aggiornamento di plumeCMS non contengono più l'addon
  "Hubble, la console" (`addon/hubble/`). Su ogni sito che non è hubble.plumecms.it la carta non compare in Impostazioni > Addon, le
  pagine /hubble/ non si aprono e, alla prima pagina dopo l'aggiornamento, l'addon si spegne e la sua cartella si cancella (se era
  acceso, con l'avviso "La console Hubble ora vive solo su hubble.plumecms.it"); i dati della console nel database restano.
  hubble.plumecms.it (riconosciuto dall'host della richiesta o dall'indirizzo del sito) non perde mai l'addon, nemmeno con
  l'aggiornamento normale.
- **La console si aggiorna con il suo pacchetto.** Due zip nuovi in `releases/hubble/`: `hubble.plumecms-2.47.0.zip` (il CMS più la
  console, per installarla) e `hubble.plumecms-2.47.0-aggiornamento.zip` (l'aggiornamento più la console), firmati come gli altri.
  L'aggiornamento automatico e "Installa ora" della console chiedono al sito ufficiale la serie `hubble.plumecms-ultima-aggiornamento`
  invece di quella normale. Il pacchetto unico del sito ufficiale porta i due zip nel Download, **nascosti dalle pagine**: nessun widget
  Download li mostra (`scaricabili_nascosto()`, il nome comincia con "hubble."), si raggiungono solo dal loro indirizzo (con noindex).
- Prove: `prove/prova-hubble-247.js` (49), controlli nuovi in `prove/prova-sito-plumecms.js`; le prove della console si fanno con lo zip
  della console (`hubble-console-cli.php accendi` scrive `CMS_HUBBLE_CONSOLE_PROVA` nel config: senza, un sito di prova non fa da
  console).

## 2.46.0 (30 novembre 2026) - Hubble: la scadenza dell'ampliamento dei siti

- **Scade il** (pannello della console, Hubble > Account della console): accanto ai **Siti consentiti** di ogni tecnico una data
  facoltativa, l'ultimo giorno in cui può collegare quei siti, salvata con lo stesso pulsante **Salva**. Vuota = senza scadenza. Vale
  solo sopra i 3 siti gratuiti (con 3 la data non si salva e il messaggio lo dice); una data passata o non valida si rifiuta. Sotto il
  campo "Scade il gg/mm/aaaa, mancano N giorni". Nel riquadro delle richieste le accolte dicono "(N siti fino al gg/mm/aaaa)" e
  l'email al tecnico "Ora puoi collegare fino a N siti a Hubble, fino al gg/mm/aaaa".
- **La striscia nel portale del tecnico**, in cima a ogni pagina della console: "Mancano N giorni alla scadenza dell'ampliamento dei
  siti (fino a 10 siti, scade il gg/mm/aaaa)", "Manca 1 giorno", "Scade oggi". Colore e parola cambiano: Ampliamento attivo (oltre 30
  giorni), Scade presto (giallo, da 30 a 8), Scade fra pochissimo (rosso, da 7 in giù), Ultimo giorno. Il cliente in sola lettura non
  la vede.
- **Chiedi il rinnovo**: nei 30 giorni prima della scadenza il pulsante della striscia apre "Chiedi più siti" con il numero di adesso;
  la richiesta è un **rinnovo** (anche con una richiesta già accolta, anche con lo stesso numero di siti) e nel pannello è segnata
  così. Per accoglierla si scrive la data nuova.
- **Alla scadenza** (il giorno dopo l'ultimo, controllata dal giro di ogni notte e anche al volo quando il tecnico apre la console, un
  sito si collega o si apre il pannello): il limite torna a 3 e la data si svuota. I siti già collegati restano collegati (completi i primi fino al limite, sotto), ma
  non se ne aggiungono altri finché non si torna sotto il limite; il portale lo dice ("Hai N siti collegati e ne puoi avere 3..."). La
  scadenza va nel registro della sicurezza.
- **I siti oltre il limite: solo nome e indirizzo** (alla scadenza e anche quando l'amministratore abbassa il limite): restano completi
  i siti collegati per primi fino al limite; degli altri, nella console, il tecnico e i suoi clienti vedono solo il nome e l'indirizzo
  con "Oltre i siti consentiti: chiedi il rinnovo per vedere di nuovo i dati" e il pulsante **Chiedi il rinnovo** (il tecnico può solo
  scollegarli). Per questi siti niente controllo online e del certificato, niente email, niente comandi e niente rapporto del mese;
  i loro rapporti si salvano, così con il rinnovo i dati ricompaiono subito. Scollegando uno dei siti completi, il primo dei ridotti
  torna completo.
- **Email**: al tecnico 30, 7 e 1 giorno prima ("Fra N giorni scade l'ampliamento dei tuoi siti in Hubble", con **Chiedi il rinnovo**)
  e alla scadenza ("È scaduto..."); all'indirizzo per gli avvisi del sito 7 giorni prima e alla scadenza. Ognuna una volta sola, anche
  se il giro gira più volte; se un giorno salta parte appena possibile, mai due insieme.
- Le console 2.45.0 prendono da sole le colonne nuove alla prima pagina aperta. Addon Hubble 1.3.0.

## 2.45.0 (29 novembre 2026) - Hubble: cosa c'è da sistemare, la presentazione, la versione, più siti

- **Cosa c'è da sistemare** (console Hubble): un sito con qualcosa che non va ha il bordo rosso, o giallo se è solo da migliorare, e
  un'etichetta con segno e parola ("Da sistemare: 3 cose"). Sotto il nome, nell'elenco dei siti, le tre cose più gravi e "+N altri"
  che porta al dettaglio; in cima al dettaglio l'elenco completo, ognuna con la categoria (Aggiornamenti, Sicurezza, Online,
  Certificato, Motori di ricerca, Ultimo rapporto), la gravità e **Cosa fare** in parole semplici: file del CMS cambiati con i nomi,
  amministratori senza secondo fattore o nuovi, accessi sbagliati e indirizzi bloccati, cartella install, aggiornamento non riuscito
  con il motivo, versione da aggiornare, aggiornamenti automatici spenti, sito giù da quanti minuti, certificato che scade o non
  valido, sito nascosto ai motori, robots.txt che blocca tutto, sitemap che non risponde, nessun rapporto da giorni. I semafori
  vengono dalle stesse voci, quindi niente rosso senza il suo motivo; i semafori diventano sei, con **Motori di ricerca**. Il cliente
  in sola lettura vede lo stesso elenco. Gli accessi sbagliati fanno giallo da 20 in 24 ore (prima da 50).
- **La presentazione della console** (/hubble/ per chi non è entrato, /hubble/cos-e/ per tutti): cosa fa Hubble, quando un sito ha
  il bordo rosso, un esempio di una giornata di un tecnico, come si collega un sito in tre passi, il rapporto del mese, gratis fino
  a 3 siti, domande frequenti, con quattro schermate vere della console e i pulsanti **Crea un account gratuito** e **Accedi alla
  tua area** (chi è entrato vede **Vai ai tuoi siti**).
- **La versione sempre in vista** nell'area personale della console, per tecnici e clienti, anche al telefono: "Hubble su plumeCMS 2.45.0"
  nella barra in alto.
- **Chiedi più siti** (console, voce **Più siti** della barra e pulsante quando hai collegato tutti i siti che puoi): quanti siti
  servono (da 4 a 500), per che lavoro, un messaggio e un telefono facoltativi. Una richiesta aperta per volta. Arriva un'email
  all'indirizzo per gli avvisi del sito della console (rispondendo si scrive al tecnico) e una di conferma al tecnico. Nel pannello
  della console, **Hubble**, il riquadro **Richieste di più siti** e, per ogni tecnico, i **Siti consentiti** (3 di partenza): alzarli
  accoglie la richiesta e scrive al tecnico "Ora puoi collegare fino a N siti"; **Chiudi senza alzare** la chiude. Niente pagamenti.
- Sito di plumeCMS: le tre schermate della console rifatte con la console nuova, la schermata del rapporto del mese nella pagina
  **Hubble, la console dei siti**, sei semafori, e "più di 3 siti: chiedili dalla console" nelle domande.
- Le console 2.44.0 prendono da sole la tabella nuova delle richieste alla prima pagina aperta.

## 2.44.0 (29 novembre 2026) - Hubble: il rapporto del mese per il cliente, il tuo marchio, il secondo fattore da azzerare

- **Il rapporto del mese** (console Hubble, dettaglio di un sito, pulsante **Rapporto del mese**): un riassunto del mese per il
  cliente, con il nome e il logo del tecnico in cima: disponibilità del sito in percentuale (dai controlli online di ogni 5 minuti),
  aggiornamenti fatti e non riusciti, accessi sbagliati e indirizzi bloccati, amministratori senza secondo fattore, file del CMS
  cambiati, visite e pagine più viste, pagine senza descrizione, sitemap e certificato. Solo numeri, mai dati dei visitatori. Si
  sceglie fra il mese in corso e i tre prima (lo storico dura 90 giorni), si stampa o si salva in PDF dal browser (in stampa esce solo
  il rapporto, su bianco), si manda al cliente con **Manda al cliente** (ai clienti invitati o a un indirizzo scritto) e, se lo accendi
  sito per sito, parte da solo **ogni giorno 1** con il rapporto del mese prima, una volta al mese. Il cliente lo vede anche nella
  console, in sola lettura.
- **Il tuo marchio** (console Hubble, voce nuova nella barra, solo per i tecnici): nome dello studio, email a cui il cliente risponde e
  logo (PNG, JPG o WebP fino a 1 MB, niente SVG; un file che contiene codice si rifiuta e il logo si ridisegna). Il logo lo vedono solo
  il tecnico e i suoi clienti.
- **Azzerare il secondo fattore** di chi ha perso il telefono e i codici di recupero (pannello della console, **Hubble**, pulsante
  sulla riga dell'account): non si azzera subito, parte all'email dell'account un link che vale 24 ore e si usa una volta; quando la
  persona conferma, secondo fattore e codici sono cancellati, esce da tutti i dispositivi e al prossimo accesso lo riattiva come la
  prima volta. Richiesta e azzeramento restano nel registro di Sicurezza.
- **La home del sito apre la console**: sul sito che fa da console (hubble.plumecms.it) chi apre l'indirizzo del sito arriva subito a
  /hubble/. Si spegne dal pannello, **Hubble**, riquadro **La home del sito**. Il pannello e l'anteprima non cambiano.
- Le console 2.43.0 con l'addon già acceso prendono da sole le colonne e la tabella nuove alla prima pagina aperta.
- Sito di plumeCMS: la pagina **Hubble, la console dei siti** (/console-hubble/), con la voce nel menu, i rimandi dalla home, da
  Funzionalità e dalle Domande frequenti, e il pulsante **Crea un account gratuito** verso la console.

## 2.43.0 (29 novembre 2026) - Hubble: la console dei siti, il collegamento e i pacchetti firmati

- **Collega il sito a Hubble** (Impostazioni > Hubble, voce nuova, solo per l'amministratore): il tuo tecnico ti dà dalla sua console un
  codice che comincia con HUBBLE1-; lo incolli, premi Collega, e da lì la pagina dice a quale console è collegato il sito, quando è
  partito l'ultimo rapporto e com'è andato. C'è **Manda il rapporto adesso** e **Scollega**. Il rapporto parte una volta al giorno e
  subito dopo un problema grave (un aggiornamento non riuscito, file del CMS cambiati, tutto il sito escluso dai motori di ricerca), e
  contiene solo numeri e dati tecnici: versione, aggiornamenti, sicurezza, file del CMS, visite sommate se l'addon Statistiche è
  acceso, motori di ricerca. Mai dati di visitatori, iscritti o contatti, mai indirizzi email o IP: la pagina mostra il rapporto com'è.
- **Cosa può chiedere la console**: solo il rapporto, e di installare l'ultima versione ufficiale di plumeCMS, con lo stesso percorso
  degli aggiornamenti automatici (copia di sicurezza prima, controllo dopo, ritorno indietro). Non può cambiare pagine, contenuti o
  impostazioni, e non manda mai codice. Le chiamate sono firmate con un segreto che il sito tiene cifrato.
- **Pacchetti ufficiali firmati**: gli zip di plumeCMS portano la firma di plumeCMS. Il pannello la controlla: un pacchetto con la
  firma sbagliata o con un file cambiato dopo la firma si rifiuta prima di toccare il sito. Gli aggiornamenti automatici, Installa ora
  e la richiesta della console installano solo pacchetti con la firma valida. Un pacchetto caricato a mano senza firma (per esempio
  quello di un modulo fatto apposta per il tuo sito) si può ancora applicare: nel suo riquadro c'è un avviso.
- **Console** (addon nuovo **Hubble, la console**, spento finché non lo accendi da Impostazioni > Addon): trasforma il sito in cui
  lo accendi nella console Hubble, quella di hubble.plumecms.it. I tecnici si registrano con l'email confermata e il secondo fattore
  obbligatorio (codice dall'app del telefono, con otto codici di recupero), collegano **fino a 3 siti gratis** anche su hosting
  diversi con un codice da incollare nel pannello del sito, e vedono per ogni sito aggiornamenti, sicurezza (con i file del CMS
  cambiati), statistiche e motori di ricerca, più il controllo che il sito sia online (ogni 5 minuti) e la scadenza del certificato
  (ogni giorno). Dalla console si può solo chiedere al sito di aggiornarsi o di mandare il rapporto. Email al tecnico, una per
  evento: aggiornamento non riuscito, file cambiati, sito giù da più di 10 minuti e di nuovo online, certificato che scade fra 30 e
  fra 7 giorni, sito nascosto ai motori di ricerca. Il cliente, invitato dal tecnico, vede il suo sito in sola lettura. Nel pannello
  della console la pagina **Hubble** con i totali, le versioni e gli account, da sospendere e riattivare. Informativa e condizioni
  d'uso sono bozze da far rivedere a un legale.

## 2.42.0 (28 novembre 2026) - Aggiornamenti automatici e controllo dei file

- **Aggiornamenti automatici** (Impostazioni > Aggiornamenti, riquadro nuovo): quando esce una versione nuova il sito la installa da
  solo, dall'ora che scegli (di partenza le 3 di notte). Prima fa la copia di sicurezza, poi installa, poi apre la home e la pagina di
  accesso del pannello: se una delle due non risponde bene, rimette il sito com'era. Ti arriva un'email con l'esito. Una versione che
  non si installa non viene riprovata da sola: nel riquadro c'è il pulsante **Riprova**, e il registro dice cosa è successo. Sono
  accesi di partenza, anche sui siti che si aggiornano a questa versione; si spengono dallo stesso riquadro. Non partono sui siti con
  moduli propri e quando c'è un pacchetto caricato a mano e non ancora applicato.
- **Anche senza cron**: il controllo di ogni giorno parte dal cron del mattino, dalla dashboard e, sui server che lo permettono
  (LiteSpeed o PHP-FPM, i più comuni), da una visita al sito, dopo che la pagina è arrivata: il visitatore non aspetta niente.
- **File del CMS** (Sicurezza > Stato, riquadro nuovo): ogni giorno il sito confronta i suoi file con l'elenco originale della sua
  versione e dice se qualcuno è cambiato, se manca o se c'è un file PHP in più nelle cartelle del CMS. Se trova qualcosa, avviso nella
  dashboard. Sui siti aggiornati con pacchetti vecchi l'elenco arriva con questo aggiornamento.
- **Conteggio anonimo**: una volta al giorno plumeCMS dice a plumecms.it, in forma anonima, che esiste e che versione ha (un numero
  casuale del sito, la versione di plumeCMS e quella di PHP; niente indirizzi, nomi, email). Sul sito ufficiale, in Download, il
  riquadro "Installazioni di plumeCMS" mostra quante sono.
- **Versione nuova anche con allow_url_fopen spento**: il pannello chiama il sito ufficiale con curl quando c'è (prima solo con
  allow_url_fopen, spento su alcuni hosting). Controlla il server dice che basta una delle due.

## 2.41.2 (28 novembre 2026) - Il ponte che l'antivirus dell'hosting lascia passare

- **Cosa si vedeva**: con la 2.41.1, su un sito con il pannello 2.39.2 e l'antivirus dell'hosting, il pacchetto si fermava con
  "Impossibile scrivere new/moduli/plume-motore/modulo.php": il file di testo con il motore nuovo passava, il piccolo file PHP del
  ponte no. Il motivo: su quell'hosting il PHP non può creare un file .php che legge un file e ne scrive un altro (l'antivirus lo
  scambia per un virus), anche se è il primo file del pacchetto.
- **Cosa cambia**: il ponte non scrive più niente. Sposta soltanto il file di testo, che l'hosting ha già accettato, al posto del
  motore degli aggiornamenti; poi il motore nuovo (che scrive con un nome provvisorio e rinomina, e su quell'hosting passa) installa
  il resto della versione da solo, alla prima pagina del pannello.

## 2.41.1 (28 novembre 2026) - Aggiornamenti che passano anche dove il motore vecchio si fermava

- **Cosa si vedeva**: sui siti con un motore degli aggiornamenti fino alla 2.40.3, su un hosting che rifiuta il secondo file PHP
  scritto di fila, anche il pacchetto 2.41.0 si fermava con "Impossibile scrivere new/includes/aggiornamenti.php". Il motore vecchio,
  prima di scrivere un file, ne fa una copia di sicurezza, e su quell'hosting la copia bastava a far rifiutare il file vero.
- **Cosa cambia**: il pacchetto porta il motore nuovo dentro una cartella nuova (un "ponte", `moduli/plume-motore`), che il motore
  vecchio scrive senza copie. Alla pagina dopo il ponte mette il motore nuovo al suo posto e si cancella; il motore nuovo installa il
  resto della versione **da solo**, alla prima pagina del pannello che apri. Non serve più premere Applica ora una seconda volta,
  e non c'è niente da caricare a mano.
- Il motore riprova anche a creare una cartella, se l'hosting la rifiuta per un momento (prima ci provava una volta sola).

- Nient'altro cambia: form, addon e sito restano identici alla 2.41.0.

## 2.41.0 (27 novembre 2026) - L'evento dei form

- Ogni form del sito compilato con la privacy spuntata lascia un evento (`modulo_inviato`) a cui gli addon possono agganciarsi. Il
  collegamento a un CRM esterno nato con questa versione è stato tolto nella 2.49.0: al suo posto c'è il CRM di plumeCMS.

## 2.40.4 (21 novembre 2026) - Aggiornamenti in due tempi, senza toccare il server a mano

- **Cosa si vedeva**: sui siti fermi alla 2.39.2 o prima, su un hosting che rifiuta il secondo file PHP scritto di fila, ogni
  aggiornamento (anche "Installa ora") si fermava con "Impossibile scrivere new/includes/aggiornamenti.php". La correzione della
  2.40.2 e della 2.40.3 c'era, ma un pacchetto lo applica il motore già installato, e quello vecchio si fermava prima di installarla.
- **Cosa cambia**: il pacchetto di aggiornamento è in due tempi. Il motore vecchio scrive solo il primo file, che è il motore nuovo
  (il primo file passa sempre), e salta il resto. Appena il pannello carica il motore nuovo, il pacchetto torna "in attesa" con la
  riga "Primo tempo fatto": si preme **Applica ora** una seconda volta (oppure lo fa il cron) e il motore nuovo installa il resto.
  Niente da caricare a mano dal pannello dell'hosting.
- Da questa versione in poi un sito con il motore nuovo applica tutto in un tempo solo, come prima.

## 2.40.3 (21 novembre 2026) - Niente più falsi allarmi dell'antivirus dell'hosting

- **Cosa si vedeva**: su un hosting con l'antivirus Imunify360 l'aggiornamento si fermava ancora con "Impossibile scrivere
  new/includes/aggiornamenti.php", e l'antivirus segnava come infetto il file `api/nl.php` (quello che conta aperture e clic delle
  newsletter) in tutti i siti e in tutti gli snapshot, con la firma SMW-SA-05542-mlw.bkdr-4.
- **Perché**: `api/nl.php` era scritto in un modo che somiglia a una backdoor (una funzione senza nome che legge l'indirizzo, nomi di
  una lettera, un'immagine decodificata e stampata). Il file non ha mai fatto niente di male, ma l'antivirus lo ha segnato appena ha
  avuto la firma nuova. Lo snapshot dell'aggiornamento ne faceva una copia, l'antivirus la segnava, e il file successivo veniva rifiutato.
- **Cosa cambia**: `api/nl.php` è riscritto in forma piana, con lo stesso comportamento (stesse firme, stessi rimandi, stessa immagine
  di un pixel). Lo snapshot copia solo i file che l'aggiornamento cambia davvero, non più tutti i file del pacchetto.

## 2.40.2 (21 novembre 2026) - Aggiornamenti che reggono gli hosting più severi

Il pannello Aggiornamenti scrive i file in un modo più robusto e, se non ci riesce, dice perché.

- **Cosa si vedeva**: su un hosting il pacchetto si fermava con "Impossibile scrivere new/includes/aggiornamenti.php" e il sito
  tornava com'era. Il registro degli errori diceva "Permission denied", anche se permessi e spazio erano a posto: il server
  rifiutava per un momento il secondo file PHP scritto di fila.
- **Cosa cambia**: i file uguali a quelli che ci sono già non si riscrivono più (di solito un aggiornamento ne cambia poche decine
  su più di 500); ogni file si scrive prima a parte e poi prende il posto del vecchio, così non resta mai a metà; se il server
  rifiuta, il pannello riprova per qualche secondo prima di arrendersi.
- Quando un file proprio non si scrive, l'errore dice il motivo (per esempio "Permission denied" o lo spazio finito) e quante volte
  ha riprovato. Anche il ripristino dice perché un file non è stato rimesso.
- Newsletter > Modelli: i messaggi dopo Salva, Attiva, Duplica ed Elimina mostrano di nuovo il nome del modello.

## 2.40.1 (20 novembre 2026) - Il nome del mittente nelle email

Il nome del mittente arriva al programma di posta esattamente come lo scrivi nel pannello.

- **Cosa si vedeva**: con un nome del mittente come "[Bottega Rossi]" il programma di posta mostrava come mittente
  `MISSING_MAILBOX@MISSING_DOMAIN per conto di [ Bottega Rossi ]`, per esempio nell'email "Accesso amministratore da un indirizzo
  nuovo". Succedeva con tutti i nomi che hanno dentro parentesi, virgole, due punti, punti e virgola, chiocciole o virgolette
  ("Rossi, Mario", "Pasta & Vino: il laboratorio").
- **Perché**: questi segni nell'intestazione del mittente hanno un significato preciso (la virgola separa due indirizzi, le
  parentesi quadre e i due punti ne cambiano la lettura) e vanno messi fra virgolette. Il CMS non lo faceva: il programma di posta
  non trovava più l'indirizzo. In più il CMS toglieva dal nome le virgolette.
- **Cosa cambia**: il nome esce fra virgolette quando serve, e con le lettere accentate nella forma che tutti i programmi di posta
  leggono. Vale dappertutto: email di prova, avvisi dei form e delle prenotazioni, avvisi di sicurezza, newsletter e campagne
  (anche il mittente scelto e il nome nel campo "A"), email degli addon, con il server di posta, con la posta del server e con
  Brevo, Amazon SES e Mailgun. Le virgolette nel nome restano. Il nome salvato nel pannello resta quello scritto.
- Negli avvisi dei form, della richiesta di prenotazione, di Prenotazioni, Vetrina e Iscrizioni agli eventi, "Rispondi" scrive al
  visitatore con il suo nome, non solo con il suo indirizzo.
- Più sicurezza: un a capo nascosto nel nome del mittente, nel nome di chi compila un form o nell'oggetto non può più aggiungere
  destinatari nascosti all'email; un indirizzo del destinatario con un a capo non parte.

## 2.40.0 (19 novembre 2026) - Blog fatto con l'editor e SEO di categorie, eventi e test

Le quattro proposte del controllo SEO della 2.39.2, tutte fatte.

- **Il blog fatto con l'editor si vede**: se la pagina scelta come pagina del blog è costruita con l'editor visuale, sul sito esce il
  suo disegno (fino alla 2.39.2 usciva sempre l'elenco standard "Gli articoli" e il disegno non si vedeva). Il primo widget **Ultimi
  articoli** o **Griglia di articoli** che mostra tutti gli articoli (senza categoria, tag e "Solo i pillar") li divide in pagine,
  quanti per pagina lo dice il widget, con i numeri 1, 2, 3 in fondo e gli indirizzi `page/2/`, `page/3/`. Se il disegno non ha un
  widget così, l'elenco del blog esce sotto il disegno. Tutte le regole della 2.39.2 per le pagine 2, 3... restano (titolo con
  "Pagina 2", descrizione con "Pagina 2 di 4.", pagina oltre l'ultima "non trovata"). Nell'editor, sulla pagina del blog, un avviso
  lo spiega.
- **Non cambia** il blog scritto nella scheda e nemmeno la pagina Blog che crea l'installazione (ha solo il titolo): finché resta
  così il blog esce come prima.
- **La descrizione della categoria vale anche per Google**: quella scritta in Articoli > Categorie diventa la descrizione della pagina
  della categoria nei risultati di ricerca (senza HTML, tagliata intorno a 160 caratteri), con "Pagina 2 di 3." dalla seconda pagina.
  Una categoria senza descrizione resta com'era.
- **Anteprima sui social** per blog, categorie e tag: un link condiviso esce con titolo, descrizione e immagine (quella della pagina
  del blog se c'è, altrimenti l'immagine predefinita di SEO e AEO).
- **Sitemap più completa**: entrano le pagine degli eventi pubblicati (fino a 30 giorni dopo l'inizio, come la loro indicizzazione),
  dei test pubblicati e le condizioni di vendita del negozio. Bozze, risultati dei test e pagine d'iscrizione restano fuori. Le
  condizioni di vendita hanno ora anche una descrizione.
- **HTML che cambia sulle pagine già fatte**: righe Open Graph e `twitter:card` in testa a blog, categorie e tag; la descrizione delle
  categorie che ne hanno una; la pagina del blog fatta con l'editor (con qualcosa in più del solo titolo). Il resto è uguale.
- Prove nuove: `prove/prova-seo-proposte.js` (con `prove/seo-proposte-cli.php`) e il gruppo 56 degli attacchi.

## 2.39.2 (19 novembre 2026) - Paginazione per i motori di ricerca

- **Cosa si vedeva** (segnalazione da un sito vero): le pagine successive del blog (`/blog/page/2/`, `/blog/page/3/`...) dicevano a
  Google di essere la prima pagina (il "canonical" puntava alla prima), pur chiedendo di essere indicizzate, e avevano titolo e
  descrizione identici alla prima. Search Console le segnala come doppioni, e Google riceve due indicazioni in contrasto.
- **Cosa cambia**: ogni pagina di un elenco (blog, categorie, tag, archivi per data) indica sé stessa come pagina da indicizzare; dalla
  pagina 2 il titolo dice "Pagina 2" con il separatore e il nome del sito scelti in SEO e AEO ("Blog - Pagina 2 - Nome del sito") e la
  descrizione finisce con "Pagina 2 di 4."; i dati strutturati della pagina del blog usano il suo indirizzo. L'impostazione
  "Paginazione" di SEO e AEO vale come prima. La prima pagina non cambia.
- **Pagine che non esistono**: una pagina oltre l'ultima (`/blog/page/99/` con 4 pagine), `page/0/` o un numero scritto male ora
  rispondono "pagina non trovata" (404) invece di rimandare alla prima pagina. `page/1/` rimanda alla prima, come prima.
- **Dal controllo di tutto il sito** (fatto insieme, correzioni piccole): un indirizzo con le barre doppie (`//servizi/`) mostrava la
  home e ora porta all'indirizzo giusto; con "Articoli: noindex" (o pagine, categorie) in SEO e AEO quegli indirizzi restavano nella
  sitemap e ora ne escono; **il titolo della home** dei siti senza un titolo scritto per la home non ripete più il nome del sito due
  volte ("Studio Prova - Studio Prova" diventa "Studio Prova"). Le altre cose trovate sono proposte, nel manuale tecnico (capitolo 53).
- **HTML che cambia sulle pagine già fatte**: le pagine 2, 3... degli elenchi (canonical, titolo, descrizione, dati strutturati del
  blog); il titolo della home nel caso detto sopra; il tag indicizzato da SEO e AEO prende il canonical. Nient'altro.
- Prove nuove: `prove/prova-paginazione-seo.js` (blog fatto con l'editor, categoria e tag con tre pagine, in radice e in cartella) e il
  gruppo 55 degli attacchi (pagine con numeri strani, barre doppie).

## 2.39.1 (12 novembre 2026) - La pagina per scegliere la password nuova

- **Cosa si vedeva** (segnalazione di un utente): dal link dell'email "password dimenticata" si apriva la pagina "Scegli la
  password nuova" con il titolo e la frase "Almeno 12 caratteri...", ma senza i due campi della password e senza il pulsante (su
  alcuni server, al posto della pagina, "Qualcosa non ha funzionato"). La password quindi non si poteva cambiare.
- **Perché**: la pagina usava una funzione del pannello (quella che rende sicuro il testo scritto nella pagina) senza caricare il
  file che la contiene. Con un link valido si fermava proprio lì, prima dei campi; con un link scaduto funzionava, ed è per questo
  che le prove di prima non se ne accorgevano.
- **Cosa cambia**: la pagina carica quel file e mostra di nuovo i campi e il pulsante; la password nuova si salva e si entra con
  quella. Un link già usato, scaduto o inventato dice "Questo link non è valido o è scaduto". Controllate anche tutte le altre
  pagine che si aprono senza essere entrati (login, password dimenticata, consenso delle AI collegate, installatore, API): non
  avevano lo stesso problema.
- Prove nuove: `prove/prova-password-reimposta.js` (il giro completo dall'email al login con la password nuova, anche al telefono
  e in una cartella) e il gruppo 54 degli attacchi (token sbagliato, scaduto, usato due volte, richiesta da un altro sito).

## 2.39.0 (10 novembre 2026) - Popup costruiti con l'editor visuale

- **Popup come una pagina** (richiesta di Danilo: "devo poter costruire un popup come se fosse una pagina classica"): nella scheda
  del popup, "Cosa mostra" ha due carte. **Campi semplici** è il popup di sempre (occhiello, titolo, testo, immagine, pulsante,
  modulo). **Costruito con l'editor visuale** apre l'editor delle pagine: sezioni, colonne e tutti i widget, con bozza, Pubblica,
  versioni e anteprima. Il disegno è un modello dell'editor di tipo "popup" (come il riquadro di fine articolo): non sta fra gli
  header e i footer, non ha condizioni; dove e quando esce lo decide la scheda del popup, come prima.
- **Apri nell'editor**: salva la scheda e, al primo clic, crea il disegno con un titolo, un testo e un pulsante da cambiare (presi
  dai campi semplici, se il popup li aveva; altrimenti un esempio con il pulsante "Ho capito" che chiude). Nell'editor la tela
  mostra la finestra larga come scelto nella scheda, sulla pagina velata, con la X fuori dal disegno (non si toglie), e il
  pulsante "Torna al popup".
- **Stato del disegno** nella scheda: non ancora creato, bozza, pubblicato, "Ci sono modifiche non pubblicate". Un popup acceso
  con il disegno non pubblicato non esce sul sito, e la scheda, l'elenco e il messaggio dopo Salva lo dicono in chiaro.
  Anteprima del popup aperto sulla home dentro la scheda (`?preview=1&popup_prova=ID`, solo per l'amministratore).
- **Aspetto della finestra**, per tutti e due i modi: larghezza (media 560 px come prima, stretta 420, larga 900, tutta la
  larghezza), posizione (al centro sulla pagina velata come prima, in basso a destra, barra in fondo, barra in cima: nelle tre
  nuove la pagina resta usabile), finestra con o senza fondo, bordo e margine. Con i valori di partenza un popup a campi esce
  identico al byte a prima.
- **#chiudi**: un link con indirizzo `#chiudi` dentro un popup (un pulsante del disegno, o il pulsante dei campi semplici) chiude
  il popup e conta come chiuso per i giorni scelti.
- **Sul sito**: il disegno pubblicato con il suo CSS, i form dentro funzionano e con un errore la pagina riapre il popup sulla
  risposta, gli id dei form cambiano dentro il popup (niente doppioni con lo stesso form in pagina), la finestra si scorre dentro
  se il disegno è più alto dello schermo. Finestra di dialogo con il nome dal primo titolo del disegno (o dal nome del popup), il
  fuoco entra e torna dov'era, al centro il Tab resta dentro la finestra, Esc chiude, con "meno movimento" niente animazione.
- Solo l'amministratore, come prima; il disegno si pubblica con le regole di "Chi pubblica". Eliminando il popup si elimina anche
  il suo disegno. Esporta e importa dell'editor non portano i disegni dei popup (vivono con il loro popup), e Header e footer
  rifiuta un modello che non è un header o un footer.
- Tabella `popup`: colonne nuove `contenuto`, `modello_id`, `larghezza`, `posizione`, `sfondo_finestra`, aggiunte anche alle
  tabelle di prima con i valori di partenza. Prove: `prove/prova-popup-editor.js` (con `prove/popup-cli.php`), gruppo 53 degli
  attacchi.
## 2.38.1 (10 novembre 2026) - I widget dei modelli con il loro stile

- Corretto (segnalazione di Danilo con due schermate): un Riquadro con immagine con la foto a sinistra, messo nel riquadro
  "Aggiungi sempre alla fine", nell'editor era giusto e sul sito usciva con la foto sopra, larga quanto tutto il riquadro.
  La pagina caricava i fogli di stile dei widget solo per il suo contenuto, non per i widget del riquadro di fine articolo,
  di header e footer composti con l'editor e dei popup. Ora la pagina aggiunge quelli che mancano, una volta sola; le pagine
  che non ne avevano bisogno escono identiche.
- Prove: `prove/prova-asset-modelli.js` (con `prove/asset-modelli-cli.php`).

## 2.38.0 (10 novembre 2026) - Pulizia e dati delle immagini

- **Impostazioni > Pulizia** (richiesta di Danilo: "fa un check di cosa c'è di eliminabile e propone la cancellazione totale o
  parziale, indicando il peso per ogni voce, compreso il DB"): una pagina solo per l'amministratore che elenca, a gruppi, quello
  che si può togliere senza rompere il sito, con il peso e quanti elementi per ogni voce, il totale recuperabile in cima e il peso
  del database tabella per tabella (dati e indici, solo le tabelle del sito). I pesi delle cartelle si contano con un tempo
  massimo: una cartella enorme non blocca la pagina, e il peso si segna "o più".
- **File**: pacchetti di aggiornamento già applicati; snapshot (tieni gli ultimi N, di partenza 3; con 0 serve una seconda
  conferma); copie del sito a scelta (di partenza resta la più recente; bloccate durante un ripristino); file messi da parte dai
  ripristini; avanzi del cambio database (solo senza un cambio in corso, con l'avviso che dopo non si torna al database di prima);
  log (fermi da più di N giorni e archiviati si tolgono, quelli in uso si accorciano alle ultime 50 righe con la data di prima;
  mai `cron-stato.json` né `controllo-accesso.txt`); file dei contatti più vecchi di N giorni (mai quelli in lavorazione).
- **Database**: versioni vecchie dell'editor (tieni le ultime N per oggetto, di partenza 20; mai le pubblicate e quelle con una
  nota), contenuti nel cestino da più di N giorni (eliminati per sempre), righe vecchie dei registri (sicurezza senza accessi e
  blocchi, protezione delle pagine, motori di ricerca, posta, automazioni, AI collegate, copie altrove) e tentativi di accesso
  finiti; gli eventi della newsletter non si toccano (servono ai report e alle automazioni); tabelle di lavoro `rip`/`vec`
  rimaste da un ripristino o da un cambio interrotto (solo del sito, mai di un'altra installazione); Ottimizza le tabelle con il
  peso prima e dopo.
- **Immagini non usate**: un controllo a richiesta cerca il percorso di ogni immagine in tutte le colonne di testo delle tabelle
  del sito (pagine, articoli, modelli, impostazioni, form, popup, newsletter, addon, anche le versioni compresse) e nei file dei
  temi e dei moduli. Quelle forse usate (stesso nome in un'altra cartella, solo in una versione vecchia, nome con spazi, caricate
  da meno di un'ora) non si propongono; quelle non usate si tolgono solo spuntandole una per una.
- **Riepilogo prima di togliere** ("Stai per togliere: ... per un totale di X"), password dell'amministratore per snapshot,
  copie, immagini e database, resoconto con quanto si è liberato, riga nel registro di sicurezza. Ogni piano si ricalcola sul
  server: dal browser arrivano solo numeri controllati e scelte che devono stare nell'elenco del momento. Niente in GET.
- **Dashboard**: oltre 200 MB recuperabili un avviso discreto con il link alla Pulizia (stima ricordata per un giorno). Niente si
  cancella da solo.
- Prove: `prove/prova-pulizia.js` (con `prove/pulizia-cli.php`), gruppo 51 degli attacchi.
- **La scheda dell'immagine** (richiesta di Danilo: "lavoriamo ai dati per le immagini: alt, descrizione, altro che ti viene in
  mente"): in Media un clic su una foto apre la sua scheda, con testo alternativo (con il conteggio dei caratteri e il consiglio:
  da 5 a 125, niente "immagine di"), titolo, didascalia, descrizione, autore (persona o organizzazione), licenza (tutti i diritti
  riservati, CC0, pubblico dominio, CC BY, CC BY-SA, licenza dell'archivio, altra), pagina della licenza e indirizzo della fonte;
  in sola lettura dimensioni, peso, formato, data e **dove è usata** (pagine, articoli, modelli, impostazioni, newsletter, form,
  popup; "forse" quando il nome del file compare solo in una bozza o in un punto che non si sa leggere). Anche per il redattore.
  Testo semplice: l'HTML si toglie, gli indirizzi solo http o https, le lunghezze tagliate.
- I dati stanno nella stessa tabella degli alt della 2.29.0 (`<prefisso>media_alt`), con colonne nuove aggiunte al primo uso:
  gli alt di prima restano come sono.
- **Media > Dati delle immagini** (era "Senza alt"): filtri Senza alt, Senza descrizione, Importate senza crediti, Pesanti
  (oltre 500 KB), Tutte, con la correzione in posto come prima per l'alt (e per descrizione e autore).
- **Sul sito**: nei widget Immagine e Galleria l'interruttore "Mostra la didascalia della libreria" (spento di partenza) mette
  la didascalia della scheda dove quella del widget è vuota. Nelle gallerie, una foto senza alt prende quello della libreria
  prima della didascalia. Niente attributo title.
- **Dati per Google**: l'immagine principale di una pagina o di un articolo (quella in evidenza, oppure la foto della prima
  Apertura) con dati nella libreria diventa un ImageObject completo nel JSON-LD (contentUrl, misure, titolo, didascalia,
  descrizione, creditText, creator, copyrightNotice, license, acquireLicensePage), solo con i valori scritti. Senza dati le
  pagine escono identiche. Nella sitemap delle immagini niente titolo e didascalia: Google non li legge più dal 2022.
- **Nome del file leggibile**: caricando in Media una foto con il nome della macchina fotografica (IMG_2026..., DSC0001,
  PXL_...) e un titolo, il file prende il nome dal titolo. I file già caricati non cambiano nome; nella scheda "Rinomina il
  file dal titolo" c'è solo per una foto che nessuno usa.
- **AI collegate**: `import_photo` scrive anche titolo, autore, licenza e fonte nella scheda della foto; strumenti nuovi
  `list_media` (le immagini con i dati e cosa manca, a pagine, con i filtri) e `propose_media_data` (alt, titolo, didascalia e
  descrizione per fino a 50 immagini in una chiamata, raggruppate in Proposte sotto "Dati delle immagini", con Approva tutte).
- Corretto: in un sito installato in una cartella l'immagine per i social (og:image) e l'immagine dei dati per Google di un
  articolo o di una pagina uscivano con la cartella ripetuta (`/test/test/test/uploads/...`). Nella radice del dominio non
  cambia niente.
- Prove: `prove/prova-immagini.js`, gruppo 52 degli attacchi.

## 2.37.0 (9 novembre 2026) - Cambia database

- **Impostazioni > Cambia database** (richiesta di Danilo: "migrare tutto il db su un altro DB e a fine copia utilizzare il
  nuovo DB"): sposta tutto il database del sito su un altro database, dello stesso hosting o di un altro server MySQL o
  MariaDB, e a copia controllata fa usare al sito quello nuovo. Solo per l'amministratore, con la sua password per partire.
- **Prova la connessione** prima di tutto: tempo massimo breve, versione del server, permessi provati con una tabella e una
  vista create e tolte, tabelle già presenti con il prefisso scelto (allora serve la spunta "Sostituisci le tabelle con
  questo prefisso nel database nuovo", e si sostituiscono solo quelle). Lo stesso database di adesso con lo stesso prefisso si
  rifiuta, anche scritto con un altro indirizzo del server (lo dice il server stesso). Errori in parole semplici, senza il
  messaggio del server; al più dieci prove ogni dieci minuti per sessione.
- **La copia a giri** con la barra di avanzamento, con le difese del ripristino sicuro della 2.25.1: tabelle di appoggio nel
  database nuovo e una sola RENAME alla fine, collazioni e set di caratteri adattati al server di arrivo (MySQL 8 verso
  MariaDB 10.6 e MySQL 5.7 provati), colonne generate scritte DEFAULT, date di creazione conservate, una istruzione alla volta,
  INSERT sotto il limite del server. Durante la copia il sito dice "Torno subito" (503 con Retry-After) e il pannello mostra
  solo la pagina del cambio. Se la pagina si chiude, riaprendola la copia riprende; dopo dieci minuti il sito torna normale da
  solo sul database di prima. Alla fine le righe si contano tabella per tabella; una tabella cambiata durante la copia si
  ricopia, e se i conti non tornano ci si ferma senza cambiare niente.
- **Il passaggio**: una copia del config di prima non leggibile dal web (`includes/config.local.prima-<data>.php`, comincia con
  un'uscita immediata), il config nuovo con lo stesso formato dell'installatore (cambiano solo le righe del database e del
  prefisso), scritto con un file temporaneo e una rinomina, poi una prova sul database nuovo; se la prova non va torna il
  config di prima. Se il config non si può scrivere, la pagina mostra all'amministratore le cinque righe da incollare con il
  gestore dei file e "Ho cambiato il file, controlla".
- **Il database di prima non si cancella mai**: la pagina lo dice, e **Torna al database di prima** rimette il config salvato
  (con l'avviso che le modifiche fatte dopo il passaggio stanno solo nel database nuovo).
- Prove: `prove/prova-cambia-db.js` (con `prove/cambia-db-cli.php`), gruppo 50 degli attacchi.

## 2.36.0 (9 novembre 2026) - Pagine per zona senza limite

- **Niente più tetto di 200 pagine per zona.** Richiesta di Danilo: "ci sono siti che lo superano di tanto". Il registro delle
  pagine per zona passa dalla configurazione SEO (un JSON letto a ogni pagina) a una tabella sua, `<prefisso>zone`, che nasce al
  primo uso. Il sito legge solo la zona che gli serve; un sito senza pagine per zona non fa nessuna query in più e non crea la
  tabella (provato: stesse query della 2.35.0 su home, Servizi, Contatti e sitemap).
- **Il registro di prima passa da solo nella tabella**, una volta, alla prima pagina aperta dopo l'aggiornamento: pagine per zona,
  dati per Google, widget Altre zone, sitemap e llms.txt restano identici al byte. Se la copia non riesce, niente si perde: il
  registro di prima resta nella configurazione, il pannello Zone lo dice e la copia si riprova.
- **Fino a 100 zone per giro** (erano 30). Su un hosting lento il giro si fa a pezzi di 15 secondi e la pagina continua da sola
  ("Sto creando le bozze a pezzi").
- **L'elenco di Zone a pagine** da 50, con la **ricerca** per zona, servizio o titolo oltre alla tendina dei servizi, e i numeri in
  cima (in tutto, pubblicate, bozze con riquadri da scrivere) contati dal database. "Togli dal registro" torna alla stessa pagina.
- **Widget Altre zone: Quante mostrarne** (0 = tutte, come prima: le pagine già fatte non cambiano) e **Quali mostrare** (le prime in
  ordine alfabetico, oppure le più vicine a questa zona nell'elenco, metà prima e metà dopo, così ogni pagina ne mostra di diverse).
  Quando un servizio ha più di 30 pagine pubblicate e il widget le mostra tutte, il pannello Zone consiglia di metterne fra 12 e 20.
- **llms.txt con migliaia di zone**: oltre 50 pagine per zona, una riga per servizio con dieci esempi e il rimando alla sitemap
  invece di una riga per pagina (con 5.000 zone: 1,4 KB invece di 610 KB). Sotto le 50 il file non cambia.
- Corretto: il widget Altre zone leggeva la home dal database una volta per link (con 5.000 zone, 5.099 query per pagina; ora 101).
- Prova di carico con 5.000 pagine per zona: una pagina normale 103-123 ms, una pagina per zona con 15 zone vicine 125 ms, sitemap
  86 ms, pannello Zone 200-250 ms (manuale tecnico 45.8).

## 2.35.0 (8 novembre 2026) - Più chiaro per Google e per le AI (audit SEO e AEO di plumecms.it)

- **llms.txt calcolato con le pagine.** Il file per le intelligenze artificiali elencava solo gli articoli, scriveva le
  intestazioni anche vuote ("Guide complete (pillar)" senza voci) e un link al Glossario con "0 termini" verso una pagina che non
  c'era. Ora ha la sezione **Pagine** con le pagine pubblicate e indicizzabili (la home per prima, con il riquadro In breve o la
  descrizione per Google accanto; mai le bozze né quelle nascoste a Google), non scrive le sezioni vuote, nomina il Glossario
  solo se ha termini e il feed solo se ci sono articoli. In testa la descrizione generale del sito di SEO e AEO, se c'è,
  altrimenti quella di prima. Il llms.txt scritto a mano nel pannello vince sempre.
- **Dati per Google "Programma"** (SoftwareApplication) nel riquadro Dati per Google in più della scheda di pagine e articoli:
  nome, versione (anche `{versione:<serie>}` del Download, che il sito sostituisce con l'ultima), categoria, dove funziona,
  prezzo (0 se gratuito) e valuta, licenza, indirizzo per scaricarlo, cosa serve. Autore ed editore sono l'Organizzazione di SEO
  e AEO. Niente valutazioni a stelle: Google le vuole solo vere. Senza il tipo scelto la pagina esce identica.
- **La home porta i dati per Google in più della sua scheda.** Dalla 2.29.0 Prodotto, How-to e Video scelti nella scheda della
  pagina che fa da home non uscivano nel JSON-LD (la home ha una strada sua nel sito): ora escono, anche il Programma.
- **La parola chiave anche per le pagine** (prima solo gli articoli): campo nella scheda, colonna `keyword_target` di pages
  aggiunta da sola, letta dal controllo SEO e dalla Tabella SEO.
- **I pacchetti portano i campi SEO delle pagine**: In breve (`tldr`), domande frequenti della scheda (`faq`), parola chiave
  (`keyword`) e dati per Google in più (`seo_schema`, controllati come quelli della scheda: un valore sbagliato ferma il
  pacchetto e il sito torna com'era). Senza queste chiavi una pagina si importa come prima.
- **La voce "seo" del manifest**: un pacchetto scrive solo le impostazioni ammesse di SEO e AEO (nome del sito nei titoli,
  descrizione generale, Organizzazione, Persona con nome e ruolo, interruttori dei dati strutturati), controllate. Le
  verifiche, le chiavi e i codici di statistica un pacchetto non li tocca. La conosce solo il motore dalla 2.35.0: il
  pacchetto del sito si applica dopo l'aggiornamento del CMS (`tools/consegna.py` fa due pacchetti).
- **Il sito di plumeCMS**: titoli e descrizioni per Google nuovi su sette pagine, In breve e parola chiave su tutte, "In breve"
  sotto l'apertura della home, cinque domande nuove (gratis, differenza con WordPress, ChatGPT e Claude, Plume CMS, chi c'è
  dietro) e la risposta sull'hosting con i requisiti veri, la pagina nuova **plumeCMS e WordPress a confronto**
  (`/plumecms-wordpress/`), "Leggi anche" in fondo a Temi, Documentazione, Scarica e Domande frequenti, Domande frequenti nel
  menu principale, i dati Programma nella home e How-to con i cinque passi nell'Installazione; SEO e AEO dal pacchetto (nome
  "plumeCMS" nei titoli, descrizione, Organizzazione con il marchio, Persona Danilo Failli).

## 2.34.0 (8 novembre 2026) - AI collegate: lo stile del sito e gli articoli nuovi

- **Lo stile del sito** (richiesta di Danilo: "la creazione degli articoli nuovi dovrà seguire lo stile di quelli già scritti").
  Lo strumento nuovo `analyze_style` misura gli articoli pubblicati (gli ultimi 50 al massimo): lunghezza media e mediana,
  frase e paragrafo medi, sottotitoli, elenchi, domande a chi legge, se dai del tu, del voi, parli con il noi o in modo
  impersonale, le parole e le espressioni che ripeti, come apri e come chiudi, grassetti, emoji, link interni, immagini,
  domande frequenti, categorie e tag, titoli e descrizioni per Google, la struttura tipica dei widget, e da tre a cinque
  estratti rappresentativi. Tutto contato dal sito con regole dichiarate: il sito non usa un'intelligenza artificiale sua.
- **Il profilo di stile**: l'AI lo scrive in parole (tono, persona, lessico da usare ed evitare, struttura, regole, esempi) con
  `save_style_profile` e lo rilegge con `get_style_profile` prima di scrivere. Uno per sito, con le ultime dieci versioni.
  Nella pagina nuova **AI collegate > Stile del sito** lo leggi, lo correggi a mano, vedi le misure scritte in parole e
  rimetti in uso una versione di prima con **Ripristina**.
- **Le bozze confrontate con lo stile**: `create_draft` e `update_draft` rispondono all'AI dove la bozza si allontana dal
  profilo (troppo lunga o corta, frasi lunghe, un'altra persona, niente sottotitoli, niente link interni, niente domande
  frequenti). Sono avvisi: la bozza si salva comunque.
- **Idee per articoli nuovi.** `suggest_topics` trova dagli argomenti del sito quello che manca: temi citati in più articoli
  senza un articolo loro, tag con un solo articolo, categorie povere, domande dei lettori che meritano un articolo, e (con
  l'addon Statistiche) gli articoli molto letti che nessun altro collega; ogni spunto con il perché, gli articoli da cui nasce
  e i link da mettere. Con `propose_article_ideas` l'AI propone fino a venti idee (titolo, parola chiave, a chi serve,
  scaletta, articoli da collegare, motivo), tutte o nessuna.
- **La pagina Idee per articoli**: per ogni idea **Approva l'idea** (diventa "da scrivere"), **Scarta** o **Modifica** (anche una
  nota per l'AI e la data prevista). Il **piano editoriale** mette le idee approvate in fila per mese, con **Sposta prima** e
  **Sposta dopo**. La data è solo un promemoria: niente si pubblica da solo, niente email nuove.
- **Dall'idea alla bozza**: `list_article_ideas` dà all'AI le idee approvate nell'ordine del piano; `create_draft` con
  `idea_id` scrive la bozza e lega l'idea, che diventa "scritta (in bozza)" con il link. Solo le idee approvate, una bozza per
  idea. L'AI non pubblica mai.
- Permessi: misure, spunti, profilo e idee si leggono con "leggi"; il profilo si salva con "bozze"; le idee si propongono con
  "proposte". Nessun permesso nuovo: i collegamenti che ci sono già funzionano.
- Sicurezza: profilo e idee solo testo (via anche il contenuto di `<script>` e `<style>`), lunghezze tagliate, collegati solo
  verso contenuti pubblicati di questo sito, `idea_id` solo numeri e solo in stato "da scrivere", azioni del pannello solo
  dall'amministratore con il token. Gruppo 48 delle prove di attacco (15).
- Prove: `prove/prova-ai-stile.js` (53 controlli, anche con 300 articoli).

## 2.33.0 (8 novembre 2026) - AI collegate: navigazione e schede degli articoli

- **La navigazione rivista dall'AI** (richiesta di Danilo: "analizzi tutte le pagine del sito, richiamate dai vari menu, e
  standardizzi la navigazione"). Lo strumento nuovo `analyze_navigation` legge tutti i menu, l'header e il footer, e dice dove
  porta ogni voce: voci verso pagine in bozza, nel cestino o che non esistono, voci doppie, etichette troppo lunghe o con le
  maiuscole miste, la stessa pagina con nomi diversi nei menu, voci al terzo livello, menu con più di sette voci, pagine
  pubblicate che nessun menu raggiunge (orfane) o che stanno solo nel piede, la voce Contatti, la voce del blog, le briciole
  di pane, le pagine dei menu senza un invito all'azione in fondo o senza link verso le altre. Con un punteggio e i consigli.
- **Il menu proposto, accanto a quello di adesso.** Con `propose_menu` l'AI manda il menu nuovo intero: in **AI collegate >
  Proposte** vedi i due menu affiancati (al telefono uno sotto l'altro), con le voci **nuove**, **tolte**, **spostate** e con
  il **nome nuovo** scritte accanto, e il motivo. **Approva il menu** lo salva (il menu di prima resta nelle versioni); se nel
  frattempo qualcuno ha cambiato il menu, l'approvazione si ferma e non sovrascrive niente. Una proposta per menu alla volta.
  Le voci portano solo a pagine pubblicate o a indirizzi sicuri; al massimo 200 voci e tre livelli.
- **Leggi anche e invito in fondo alle pagine**: con `propose_navigation_fix` l'AI propone di aggiungere in fondo a una pagina
  un blocco "Leggi anche" e un invito verso Contatti. Su una pagina pubblicata è una proposta da approvare; su una bozza va
  subito nella bozza. Le briciole di pane non hanno un'impostazione da accendere: l'AI lo dice e non propone niente.
- **Le schede degli articoli.** `list_articles_to_review` mette in fila gli articoli che hanno più bisogno di una revisione;
  `review_article` li legge uno per uno: titolo e descrizione per Google, se le prime frasi rispondono alla domanda, i
  sottotitoli in ordine, i paragrafi lunghi, la parola chiave, le domande frequenti, i link interni da aggiungere, le
  immagini senza alt, le frasi che invecchiano ("quest'anno", anni passati, "recentemente") con il punto preciso.
  `propose_article_changes` lascia fino a venti proposte insieme: in **Proposte** stanno sotto "Scheda dell'articolo ..." con
  **Approva tutte** e **Scarta tutte**, oppure si decidono una per una. O si salvano tutte, o nessuna.
- Regola che resta: l'AI non pubblica mai; menu, header, footer e contenuti pubblicati non li cambia mai da sola.
- Sicurezza: etichette solo testo, indirizzi controllati (mai `javascript:`, `data:`, `//` verso altri siti), contenuti
  verificati, approvazioni solo dall'amministratore con il token del pannello. Gruppo 47 delle prove di attacco (15).
- Prove: `prove/prova-ai-navigazione.js` (52 controlli, anche con 300 pagine e cinque menu).
- **Correzioni** (segnalate da Danilo). Il **robots.txt** predefinito chiudeva con due righe `Sitemap:`: identiche con il CMS
  nella radice, e la seconda sbagliata con il CMS in una cartella (la cartella due volte). Ora una riga sola, all'indirizzo del
  sito (`sito/extra.php`). I **vecchi indirizzi `/articoli/<slug>/`** tornano all'articolo con un 301: il passo era sparito
  dalla 1.2.8, e con una regola dei redirect che comincia con `/articoli/` (per esempio importata, verso il blog) ogni vecchio
  indirizzo finiva sul blog invece che sull'articolo. Il controllo viene prima dei redirect e vale solo per gli articoli
  pubblicati; per il resto la regola vale come prima (`sito/index.php`). Prova `prove/prova-robots-articoli.js` (14 controlli,
  radice e cartella, con e senza la regola).

## 2.32.0 (8 novembre 2026) - AI collegate

- **Addon AI collegate** (richiesta di Danilo: un connettore fra il CMS e qualsiasi AI). Si accende da **Impostazioni >
  Addon** e collega la tua AI (Claude, ChatGPT, le altre che parlano MCP) al sito con un indirizzo da incollare
  (`https://tuosito.it/api/mcp`, anche con il sito in una cartella). La prima volta la tua AI apre il pannello: entri (anche
  con il secondo fattore), vedi chi chiede e dove torna, scegli i permessi a caselle e premi **Consenti**. Solo
  l'amministratore può dare il permesso; si revoca quando vuoi da **AI collegate > Collegamenti**.
- **L'AI non pubblica mai.** Scrive bozze complete (testo, widget veri dell'editor, campi SEO, foto) che pubblichi tu dalla
  scheda o dall'editor; non esiste un'opzione per farla pubblicare. Quello che tocca un contenuto già online (titolo, titolo e
  descrizione per Google, testo di un widget, domande frequenti, immagine in evidenza, alt della libreria) diventa una
  **proposta**: in **AI collegate > Proposte** vedi prima e dopo e il motivo, e scegli **Approva**, **Modifica e approva**,
  **Scarta** o **Approva le selezionate**. Il numero delle proposte da decidere esce nel menu.
- **Cosa sa fare**: leggere contenuti, menu e impostazioni SEO; il catalogo dei widget con i campi; l'**audit SEO** di tutto il
  sito o di un contenuto con il motore di plumeCMS (titoli e descrizioni, doppioni, immagini senza alt, link interni rotti o
  verso bozze, contenuti scarni, pagine fuori dai menu, immagini pesanti, senza immagine per i social), ordinato per gravità
  con un suggerimento; cercare e importare **foto con licenza libera anche per uso commerciale** (un archivio aperto senza
  chiave; altri due con la loro chiave gratuita, da scrivere in **AI collegate > Impostazioni**), con autore e licenza
  salvati; le statistiche delle visite, se l'addon Statistiche è acceso.
- **Permessi** a scelta: leggere, bozze, proposte, foto, statistiche. Mai utenti, password, aggiornamenti, copie, codice, temi,
  sicurezza. **Chiavi personali** (mostrate una volta, revocabili) per le AI che non fanno il collegamento con il permesso, e
  lo schema **OpenAPI** con gli stessi strumenti come chiamate REST. **Registro** di ogni azione, con il filtro.
- Sicurezza: autorizzazione OAuth 2.1 con PKCE obbligatorio, token di un'ora e rinnovo di trenta giorni che cambia a ogni uso
  (salvati solo come impronta legata al sito), revoca, limiti di velocità, testi dell'AI passati dagli stessi filtri del
  redattore, foto scaricate solo dagli archivi in elenco e controllate come un caricamento. Gruppo 46 delle prove di attacco.
- Nel nucleo, tre ritocchi che con l'addon spento non cambiano niente: il login torna al consenso dopo l'accesso
  (`admin/login.php`), una voce di menu di un addon può mostrare un numero (`includes/cms.php`), `media_carica()` accetta un
  file scaricato dal server (`includes/media.php`). Il `.htaccess` d'esempio passa l'intestazione Authorization a PHP e quello
  di Nginx manda `/api/mcp` a `index.php`.

## 2.31.0 (6 novembre 2026) - Avvisi senza il pannello in vista

- **Il pulsante "Apri nel pannello" non arriva più al cliente** (segnalazione di Danilo da un sito vero: rispondendo a
  una richiesta di prenotazione, il programma di posta citava l'avviso intero e il cliente riceveva il pulsante e, sotto,
  l'indirizzo del pannello in chiaro). Gli avvisi che hanno come risposta il visitatore (form, Richiesta di prenotazione, addon
  Prenotazioni, Vetrina, Iscrizioni agli eventi) escono senza pulsante e senza indirizzo del pannello, né nell'HTML né nel testo
  semplice. Vale anche per i siti aggiornati: chi vuole il pulsante lo riaccende in **Impostazioni > Configurazione email**,
  riquadro **Gli avvisi che ricevi**, con l'anteprima di un avviso d'esempio e **Manda un avviso di prova**. Gli avvisi solo per
  te (una recensione da approvare, una copia del sito non partita) tengono il pulsante. `moduli_avviso_pannello()` e
  `moduli_email_avviso()` in `includes/moduli.php`, impostazione `avvisi_pulsante_pannello`.

## 2.30.0 (6 novembre 2026) - Infografiche grandi quanto vuoi

- **Larghezza dell'infografica** (richiesta di Danilo: "le infografiche sono minuscole, devo poterle ingrandire quanto voglio,
  altrimenti si perdono nella pagina; vale per tutte"). Tutte e trenta le infografiche hanno come primo campo della scheda Stile la
  larghezza, in percentuale, pixel o larghezza dello schermo, diversa per computer, tablet e telefono: 100% riempie la colonna anche
  quando la colonna centra i widget e li stringeva. Con una larghezza scritta cadono i tetti di prima (700 px la scheda, 600 px il
  disegno) e il disegno cresce con la scheda; mai oltre la colonna. Senza larghezza le pagine restano identiche.
  `igx_controlli_testa()` e `igx_larghezza_libera()` in `includes/editor-widget.php`, blocco 2.30.0 di `sito.css`.

## 2.29.1 (6 novembre 2026) - Installazione senza iconv

- **L'installazione si fermava su alcuni hosting** con "Call to undefined function iconv()" subito dopo aver creato
  l'amministratore (segnalazione di Danilo, installazione su un hosting vero: l'estensione PHP iconv non c'è). Quattro punti la usavano
  senza controllare che esistesse: gli indirizzi delle pagine (`contenuti_slug()`), il nome dei campi e l'indirizzo dei form, un
  widget. Ora passano tutti da `cms_ascii()` (`includes/cms.php`): iconv se c'è, altrimenti intl, altrimenti una tabella delle
  lettere accentate. Con iconv presente il risultato è lo stesso di prima.

## 2.29.0 (5 novembre 2026) - Gli strumenti SEO

- **La Tabella SEO** (SEO e AEO > Tabella SEO, anche per il redattore): tutto il sito in una tabella, una riga per ogni
  contenuto (articoli, pagine e i tipi dei moduli, bozze comprese) con il titolo, il titolo per Google, la descrizione, le
  lunghezze, robots, un semaforo per il titolo (verde da 30 a 60 caratteri; giallo fuori; rosso se manca, oltre 70 o uguale a
  quello di un altro contenuto) e uno per la descrizione (verde da 70 a 160; giallo fuori; rosso se manca o doppia), le
  immagini senza alt. Titolo per Google e descrizione si correggono nella riga e si salvano senza ricaricare (passano dalla
  stessa strada della scheda: revisione, redirect, IndexNow; l'albero dell'editor non si tocca); un doppione risolto aggiorna
  anche l'altra riga. Filtri: solo i contenuti con problemi, per tipo, ricerca; ordine per semaforo, titolo o tipo. Al telefono la
  tabella diventa schede. `includes/seo-tabella.php`, `admin/seo-tabella.php`, `admin/assets/seo-tabella.js`, azione
  `tabella_salva` di `seo-api.php`.
- **I link interni suggeriti**: nel controllo SEO (Impostazioni dell'editor e scheda classica) il riquadro **Collega**: dalla
  parola chiave del contenuto e dalle parole del titolo cerca fra i contenuti pubblicati (titolo, parola chiave, riassunto,
  indirizzo; fuori i riservati "Solo per i membri", le bozze, la home e il blog) e propone fino a 5 pagine o articoli con
  **Copia il link** (gli appunti) e, nell'editor, **Inserisci nel Testo selezionato** (un paragrafo con il link in fondo al
  widget Testo selezionato). La riga dell'analisi dice "Collegamenti interni: N nel testo; 3 pagine parlano di X, collegale" e
  diventa verde quando almeno una delle suggerite è collegata; le già collegate non si ripropongono. `includes/seo-link.php`
  (`seo_link_suggeriti()`, indice leggero per richiesta, niente tabelle).
- **Dati per Google in più: Prodotto, How-to, Video.** Nel riquadro "SEO e Google" della scheda di un articolo o di una pagina la
  tendina **Dati per Google in più**: Nessuno, Prodotto (nome, prezzo, valuta, disponibilità, codice, marca, foto), How-to (nome,
  tempo totale, fino a venti passi con nome e testo), Video (nome, descrizione, miniatura, data di caricamento, indirizzo del file
  o dell'incorporo solo https, durata). I campi stanno nella colonna `seo_schema` (JSON, aggiunta anche alle tabelle vecchie),
  controllati (numeri, date, indirizzi, nessun HTML), e il sito li scrive come nodi del JSON-LD (Product con Offer, HowTo con
  HowToStep, VideoObject) con la WebPage che li indica in `mainEntity`. Un contenuto senza niente scelto esce identico a prima,
  al byte. La scheda di un prodotto della Vetrina aveva già il suo Product con Offer. `includes/seo-schema.php`,
  `admin/assets/seo-schema.js`.
- **Le immagini senza alt** (Media > Senza alt, anche per il redattore): due elenchi, **Nelle pagine** (le immagini dei contenuti
  pubblicati con l'alt vuoto nel widget Immagine, Galleria, Carosello, Slider, Scorri di lato, loghi..., nel testo della scheda
  e l'immagine in evidenza, con il link all'editor) e **Nella libreria** (le immagini dei Media senza un alt loro), con una casella
  per riga salvata senza ricaricare. L'alt scritto nella libreria entra in ogni pagina che usa quella foto con l'alt vuoto
  (tabella `media_alt`, nata al primo uso; senza alt salvati il sito esce identico a prima). La Tabella SEO conta le immagini senza
  alt con la stessa funzione. `includes/media-alt.php`, `admin/includes/media-alt-pagina.php`, `admin/assets/media-alt.js`,
  azione `media_alt_salva` di `seo-api.php`.
- Manuale d'uso capitoli 7 e 23, tecnico capitolo 46, `prove/prova-seo-strumenti.js` (71), gruppo 44 degli attacchi (13).

## 2.28.0 (5 novembre 2026) - Le pagine per zona

- **Le pagine per zona** (SEO e AEO > Zone, solo amministratore; richiesta di Danilo: "è dove la SEO locale si vince"). Si scrive il
  servizio ("Idraulico"), le zone una per riga (già scritte dall'unione delle zone servite delle sedi, al massimo 30 per giro e 200
  pagine in tutto), la sede di riferimento e, se si vuole, la pagina del servizio; **Crea le bozze** fa nascere una pagina vera
  dell'editor per ogni zona, "Idraulico a Casalecchio di Reno" (`/idraulico-a-casalecchio-di-reno/`, titolo e descrizione per
  Google da due modelli con `%servizio%` e `%zona%`), **sempre in bozza**, mai pubblicata dal generatore. Una coppia servizio +
  zona che c'è già non si rifà. Il registro sta nel gruppo `zone` della configurazione SEO: niente tabelle nuove
  (`includes/zone.php`, `admin/zone.php`).
- **Le bozze guidate**: ogni pagina nasce con l'apertura (occhiello = la zona, titolo "Idraulico a *Casalecchio di Reno*", testo
  dalla descrizione, pulsante Contattaci se la pagina Contatti c'è), tre riquadri Testo con un segnaposto `[DA SCRIVERE]` ciascuno
  e una riga di aiuto (cosa fai in quella zona, un caso vero, come si arriva), il widget Altre zone, Dati dell'attività e la Barra
  contatti letti dalla sede. Il blocco guidato esiste per impedire pagine vuote tutte uguali, che Google ignora.
- **La pubblicazione bloccata finché i segnaposto ci sono**: una pagina per zona con un `[DA SCRIVERE]` nel testo non si pubblica da
  nessuna strada (Pubblica dell'editor, scheda del contenuto, azione in blocco, modifica rapida, Impostazioni dell'editor,
  ripristino di una versione), nemmeno dall'amministratore: "Questa pagina per zona ha ancora N riquadri da scrivere: compilali,
  poi pubblica", e resta bozza. Salvare la bozza va sempre bene. Il redattore non crea le bozze (solo l'amministratore) ma le
  scrive e le pubblica con la stessa regola.
- **Widget Altre zone** (112 widget in tutto, gruppo Dal sito): in una pagina per zona elenca le altre pagine per zona dello stesso
  servizio, solo quelle pubblicate, in riga o in elenco, con un titolo a scelta ("Lavoriamo anche a..."); fuori da una pagina per
  zona o senza altre zone pubblicate non mostra niente. Niente JavaScript; `sito/assets/zone.css` solo dove serve.
- **Dati per Google della pagina per zona**: un nodo Service con `name` "Idraulico a Casalecchio di Reno", `serviceType`,
  `areaServed` la zona (City o AdministrativeArea, la stessa regola delle sedi), `provider` la LocalBusiness della sede di
  riferimento (o l'Organizzazione), `mainEntity` della WebPage e le briciole Home > pagina del servizio > zona. Senza pagine per zona
  il sito esce identico a prima, al byte.
- In anteprima dal pannello (`?preview=1`, solo amministratore) si vede anche una bozza mai pubblicata, com'è nell'editor: le pagine
  per zona nascono così. Manuale d'uso capitolo 23, tecnico capitolo 45, `prove/prova-zone.js`, gruppo 43 degli attacchi.

## 2.27.0 (5 novembre 2026) - Le sedi e la SEO geografica

- **Le sedi dell'attività** (SEO e AEO > Sedi, solo amministratore; richiesta di Danilo: più sedi fin dall'inizio, anche per chi ne ha
  una sola). Ogni sede ha nome, tipo di attività da un elenco di 48 voci (ognuna con la categoria che Google riconosce) oppure
  "Altro, lo scrivo io" (il testo esce con la prima lettera maiuscola; verso Google diventa un'attività generica), via, CAP,
  città, provincia, paese, coordinate, telefono, email, fascia di prezzo, zona servita (fino a 30 righe), orari nello stesso
  formato del widget Orari di apertura, ferie, link alla scheda Google e "lascia una recensione" (solo https di google.com,
  g.page, maps.app.goo.gl), foto, descrizione, principale (una sola), pagina. I dati stanno nel gruppo `sedi` della
  configurazione SEO: niente tabelle nuove (`includes/sedi.php`, `includes/sedi-tipi.php`, `admin/sedi.php`).
- **Le coordinate dall'indirizzo**: "Cerca sulla mappa" le chiede dal server al servizio di OpenStreetMap (Nominatim, User-Agent
  `plumeCMS/<versione> (<sito>)`), con i rifiuti degli indirizzi interni come per i webhook; una mini mappa (tessere di
  OpenStreetMap, senza librerie) mostra il segnaposto, un clic lo sposta e ricalcola latitudine e longitudine, + e - lo zoom.
  Le tessere si chiedono solo quando le coordinate ci sono. Se la ricerca non riesce, le coordinate si scrivono a mano.
- **Dati per Google**: con almeno una sede, in ogni pagina l'Organizzazione ha `location` con una LocalBusiness (o il sottotipo)
  per sede: `@id`, nome, indirizzo a campi, coordinate, telefono, email, orari, fascia di prezzo, zona servita (City e
  AdministrativeArea), link alla mappa, foto, `sameAs`, `url` della pagina della sede, `parentOrganization`. Nella pagina di una
  sede la sua LocalBusiness è la `mainEntity` della WebPage; i servizi prendono `areaServed` dall'unione delle zone delle sedi.
  Nei titoli c'è `%citta%` (la città della sede principale; senza sedi sparisce con il suo separatore). Senza sedi il sito esce
  identico a prima, al byte.
- **La pagina della sede**: una pagina vera dell'editor, creata dal pannello (casella "Crea la pagina della sede" o pulsante
  "Crea la pagina"), con apertura, Dati dell'attività, Mappa, Orari, descrizione e Barra contatti letti dalla sede; sta nella
  sitemap come ogni pagina; eliminare la sede non la cancella (lo dice un avviso).
- **Widget nuovi** (111 in tutto): **Sedi** (le sedi in schede, tutte o scelte, griglia o elenco, con nome, tipo, indirizzo,
  telefono, email, "Aperto ora", Come arrivare, Lascia una recensione, La sede, e a scelta una mappa in ogni scheda) e **Dati
  dell'attività** (una sede, per il footer e la pagina Contatti, con gli interruttori su cosa mostrare). **Mappa, Orari di apertura
  e Barra contatti** hanno la tendina "Dati dalla sede": con una sede scelta prendono indirizzo, coordinate, orari, telefono ed
  email da lì (e il widget Orari non ripete i dati per Google); con "Nessuna" tutto come prima.
- **Sito su misura**: la città diventa la sede principale ("Sede di <città>", tipo dall'attività) e la Mappa dei Contatti legge
  "dalla sede principale". Manuale d'uso capitolo 23, tecnico capitolo 44, `prove/prova-sedi.js`, gruppo 42 degli attacchi.

## 2.26.0 (5 novembre 2026) - Barre a confronto

- **Barre a confronto**, la sedicesima infografica disegnata (gruppo Infografiche dell'editor, `ig_confronto`: `ig_barre` è già Barre di avanzamento): da 2 a 8 voci con
  un nome e un valore (euro, anni, percentuali...), barre orizzontali in proporzione al valore più alto, il numero alla fine
  (si può spegnere), l'unità dopo il numero. Serve per un capitale che cresce negli anni, gli anni per raddoppiare, i costi a
  confronto. Al computer il nome sta a sinistra della barra, al telefono sopra; chi non vede sente tutti i valori. Nata nel
  modulo di un sito come `tp_barre`, dove cinque articoli la usano, entra nel nucleo com'era: in quei siti i widget
  salvati si rinominano in `ig_confronto` con le stesse impostazioni. 109 widget. Manuale d'uso capitolo 8, tecnico 41.


- **Il ripristino di una copia non cancella più niente prima di sapere che la copia si ricrea** (il 4 novembre 2026 su un
  sito vero il ripristino eseguiva DROP TABLE e subito dopo la CREATE della copia; la CREATE, scritta da un MySQL 8, portava
  una collazione che il database dell'hosting non conosceva, la tabella restava cancellata e il sito finiva senza utenti,
  impostazioni e pagine, con il pannello morto). Ora la copia si ricrea prima in **tabelle di appoggio** (`rip<6 esadecimali>_`
  davanti al nome vero); al primo errore si cancellano quelle e il sito resta com'era, con il motivo in parole semplici
  ("Il ripristino non si è fatto: il sito è come prima"). Se tutto va bene, **una sola RENAME TABLE** scambia le tabelle vive
  con quelle di appoggio (tutta o niente); le vecchie vanno in parcheggio (`vec<esadecimali>_`) e poi si cancellano. Le tabelle
  del sito che non stanno nella copia restano e il registro le elenca; le viste degli articoli si rifanno; le impronte degli
  schemi si azzerano, così al primo accesso le colonne nuove si aggiungono da sole; l'indirizzo del sito si scrive nelle
  impostazioni di appoggio prima dello scambio.
- **Copie fatte su un altro server**: le collazioni e i set di caratteri che il database di arrivo non conosce diventano i più
  vicini conosciuti (`utf8mb4_0900_ai_ci` -> `utf8mb4_unicode_ci`, `utf8mb3` -> `utf8`...), solo fuori dagli apici, e il
  registro lo dice ("Copia fatta su MySQL 8.0.46, qui MariaDB 10.6.28: in 17 tabelle la collazione utf8mb4_0900_ai_ci -> utf8mb4_unicode_ci"). Nel
  manifest della copia c'è `server_versione`. Provato da MySQL 8 a MariaDB 10.6 e a MySQL 5.7, e da MariaDB a MySQL 8. Una
  collazione `utf8_*` di una copia fatta su MySQL 5.7 diventa la `utf8mb3_*` con lo stesso suffisso sui server che elencano
  solo quelle (`utf8_bin` -> `utf8mb3_bin`, mai una `general_ci` al posto di una `bin`), e viceversa.
- Un ripristino alla volta (blocco del database, un secondo clic non ne fa partire due); un marcatore su file dice quali tabelle
  di lavoro ha in mano un ripristino, e un ripristino interrotto a metà (processo ucciso dall'hosting) le lascia: il ripristino
  dopo le toglie. Le righe INSERT della copia accettano solo valori letterali (una sottoquery o una funzione la fanno rifiutare,
  prima di toccare il database); una riga più grande di `max_allowed_packet` del server ferma il ripristino con il messaggio
  giusto, e le copie nuove scrivono blocchi sotto 1 MB. La struttura di una tabella (CREATE) non può portare vincoli o rimandi
  verso altre tabelle, altri server o file (REFERENCES, UNION=, CONNECTION=, DATA DIRECTORY, INDEX DIRECTORY, TABLESPACE, fuori
  dagli apici): plumeCMS non li scrive mai, e con due installazioni nello stesso database un vincolo legherebbe una tabella di
  questo sito a una dell'altro; la copia è rifiutata prima dello scambio, con la parola e la tabella nel motivo. Lo stesso
  blocco lo prende un aggiornamento (Impostazioni > Aggiornamenti) per tutto il suo lavoro: un ripristino e un aggiornamento
  non si incrociano mai. Le tabelle di lavoro lasciate da un ripristino interrotto si tolgono anche aprendo Copia del sito, e
  una che non si cancella resta scritta nel marcatore anche dopo il ripristino seguente.
- **Il registro del ripristino resta su file** (`aggiornamenti/copie/ripristino-<data e ora>-<copia>.log`, un file per
  tentativo, se ne tengono dieci) e in sicurezza_log: Copia del sito mostra sempre l'ultimo; se la copia ha altri utenti, dopo il nuovo accesso si torna lì con il registro. Se i file
  falliscono dopo il database, il registro dice di ripristinare la copia prima-del-ripristino; se fallisce solo quello che
  viene dopo i file (i file in più da mettere da parte, le protezioni dei temi), il titolo dice "Ripristino fatto, con errori
  nelle operazioni finali": database e file ci sono tutti. Nel registro di una riga fallita mai i valori (ci sono le password
  cifrate degli utenti): solo la tabella e il peso. I file di `uploads/` di una copia non firmata passano dal controllo dei
  caricamenti (un file con codice dentro si salta e si elenca).
- **La pagina di soccorso del pannello**: se il database non si raggiunge, o mancano le tabelle `users` o `settings` del
  prefisso, ogni pagina del pannello (anche il login) risponde con una pagina pulita (503) che dice in parole semplici cosa
  succede e i passi per rimettere il sito da una copia con phpMyAdmin. La pagina la vede chiunque (sta al posto del login): a
  chi non è entrato non dice il nome del database, il prefisso delle tabelle né la risposta tecnica del server; questi dati
  (servono in phpMyAdmin), l'elenco delle copie sul server (senza scaricarle né ripristinarle) e le prime 15 righe dell'ultimo
  registro di ripristino escono solo con il file `aggiornamenti/soccorso.txt`, che il proprietario crea con il gestore dei file
  e che vale 24 ore (poi la pagina lo ignora e dice di ricrearlo; la pagina ricorda di cancellarlo a lavoro finito). Mai
  percorsi del server, mai la password, mai l'utente del database (nella risposta del server utente e host sono coperti).
  La pagina avverte che una copia fatta su un altro hosting può essere rifiutata da phpMyAdmin (le collazioni) e si ripristina
  dal pannello. Il sito pubblico risponde "Torno subito" (503) come prima.
- **Niente più errori a video con i percorsi del server**: nel pannello `display_errors` è spento e un'eccezione non gestita
  diventa una pagina sobria con classe, codice, messaggio e file:riga relativi alla cartella del CMS (JSON per le pagine
  `-api.php`), tutto nel log; il dettaglio solo a chi è entrato nel pannello, agli altri l'ora della riga da cercare nel log;
  nelle tracce del log mai gli argomenti delle funzioni (una password passata a una funzione non ci finisce); nel sito il 503
  pulito. Con `define('CMS_DEBUG', true)` nel config tutto come prima.
- Gli snapshot degli Aggiornamenti (e il ripristino automatico di un pacchetto fallito) usano lo stesso motore: con un errore
  il database resta com'era, invece di restare a metà, e nemmeno i file dello snapshot si rimettono (file vecchi con un
  database nuovo sarebbero un sito a metà). Lo snapshot contiene solo le tabelle del sito (fino alla 2.25.0 tutto il database,
  anche le tabelle di un altro sito nello stesso database con i suoi utenti) e il ripristino rimette solo quelle: fino alla
  2.25.0 rieseguiva tutto, anche le tabelle di un'altra installazione o di altri programmi nello stesso database.
- Corretto: le copie e gli snapshot fatti su MySQL 8 perdevano le date `created_at` e `updated_at` di utenti, pagine e articoli
  (MySQL 8 segna quelle colonne "DEFAULT_GENERATED" e il dump le scriveva come DEFAULT, come le colonne generate di
  Prenotazioni ed Eventi): al ripristino prendevano l'ora del ripristino. Ora si scrivono i valori veri.
- **Sicurezza, secondo giro di correzioni (5 novembre 2026)**: una riga della copia come ``CREATE TABLE `x` (`c'` int); DROP TABLE
  `y` `` passava i controlli (lo spezzatore delle istruzioni conosceva solo gli apici semplici: l'apice dentro il nome fra apici
  inversi nascondeva il punto e virgola) e la connessione eseguiva anche il secondo comando. Ora: lo spezzatore (`agg_split_sql()`,
  anche per i file SQL dei pacchetti) e i pezzi fuori dalle virgolette conoscono apici semplici, doppi e inversi; una CREATE o
  una INSERT con un punto e virgola fuori dalle virgolette ferma il ripristino ("contiene un secondo comando"), e in ogni CREATE
  i nomi fra apici inversi devono essere solo lettere, cifre e trattino basso (fino a 64), come tutti quelli di plumeCMS; la
  connessione del CMS (`db()`, e quella dell'installatore) non esegue più istruzioni impilate (`MULTI_STATEMENTS` spento alla
  creazione). Inoltre: una CREATE con `TABLESPACE`, `DATA DIRECTORY` o `INDEX DIRECTORY` (anche dentro `/*!50100 ... */`) è
  rifiutata con il motivo vero ("contiene una clausola che il ripristino non accetta: TABLESPACE"), non "è stata modificata";
  il marcatore del ripristino scrive il prefisso del sito e ogni nome come coppia [marchio di lavoro, tabella], e non fa
  cancellare una tabella di un'altra installazione nello stesso database; un errore qualunque fra il marcatore e lo scambio
  (anche uno SHOW COLLATION fallito) toglie subito le tabelle di appoggio già create; alla fine di un ripristino (copia o
  snapshot) la modalità SQL di sessione torna quella di prima.
- **Terzo giro (5 novembre 2026)**: lo snapshot degli Aggiornamenti contiene solo le tabelle del sito (prima tutto il database,
  anche un altro sito nello stesso database con i suoi utenti); i blocchi INSERT delle copie si chiudono a 1 MB meno 1 KB (la
  riga che arriva al server, con il marchio di lavoro, sta in un `max_allowed_packet` di 1 MB esatto); nei dati di una INSERT il
  punto e virgola fuori dalle virgolette non è mai ammesso; due registri dello stesso secondo si ordinano bene (`-2` è l'ultimo);
  la pagina di soccorso copre il nome dell'utente del database solo come parola intera.
- Prove: `prove/prova-copia-ripristino-sicuro.js` (su quattro siti, più MariaDB e MySQL 5.7); manuale d'uso capitolo 29 con
  "Se il ripristino non si può fare" e "Se il pannello dice che il database è vuoto"; manuale tecnico 6.1, 19.4, 19.7, 19.8,
  19.9, 22, 23.4, 24 e 25.

## 2.25.0 (4 novembre 2026) - Scorri di lato

- **Il widget Scorri di lato** (richiesta di Danilo: "come sul sito Apple"): quando chi visita il sito arriva sul widget, la
  sezione si ferma e le sue pagine scorrono da destra a sinistra fino all'ultima; poi il sito riprende a scorrere in verticale.
  Cinque **disposizioni**, scelte tutte e cinque da Danilo fra le proposte: **Pellicola** (ogni pagina a tutto schermo, testo da
  una parte e immagine dall'altra, lineette di avanzamento in basso), **Carte** (una fila di carte con il titolo della sezione
  fermo in alto; la carta al centro si alza un poco), **Titolo fermo** (a sinistra il testo che cambia con una dissolvenza e il
  contatore "2 di 4", a destra scorrono le immagini), **Linea del tempo** (una linea che si colora, punti che si accendono, una
  tappa con la data per pagina), **Profondità** (lo sfondo si muove più piano del testo, che entra da destra e sfuma).
- Da 2 a 12 **pagine**, ognuna con occhiello, titolo (con la parte fra asterischi sfumata), testo, immagine dai Media con il
  testo alternativo, colore di sfondo, fino a due pulsanti con il link scelto dal sito, e la data per la Linea del tempo.
  Scelte del widget: velocità dello scorrimento, lineette sì o no, a tutta larghezza dello schermo.
- Al telefono funziona con il dito. Chi ha chiesto al telefono o al computer **meno movimento**, e chi ha JavaScript spento,
  vede le pagine una sotto l'altra. Con la tastiera, il pulsante che prende il fuoco porta la sua pagina in vista. Nella tela
  dell'editor le pagine stanno in fila, tutte visibili; l'effetto si vede sul sito e nell'anteprima. Più widget nella stessa
  pagina funzionano insieme. I colori seguono il tema.
- Negli elenchi dell'editor (pagine, pulsanti, voci...) le frecce **Sposta su** e **Sposta giù** accanto a ogni voce, per
  riordinare anche senza trascinare. I widget sono 108.

## 2.24.0 (3 novembre 2026) - Test a pagine, passi a carte con l'anteprima

- **Test e questionari, come si mostrano le domande** (richiesta di Danilo): **Una per pagina** (come prima, e com'è per i
  test già fatti), **A pagine, le scegli tu** (quante pagine e quali domande in ognuna) oppure **Tutte in una pagina**. Ogni
  pagina può avere un titolo ("Come inizi la giornata") che chi fa il test legge sopra le domande. Sul sito si va pagina per
  pagina ("Pagina 2 di 5"), con Indietro e Avanti; le domande condizionali compaiono anche dentro la pagina, una pagina senza
  domande da mostrare si salta, le domande sulla persona sono l'ultima pagina. Senza JavaScript tutto in una pagina, con i
  titoli delle pagine.
- **Il pannello del test, rifatto** (la proposta scelta da Danilo fra cinque): nel passo 2 una lavagna con una colonna per
  pagina e una carta per domanda, da trascinare fra le colonne o nel riquadro "+ Pagina nuova" (oppure con la tendina
  "Pagina" nella scheda), e a destra un telefono con l'anteprima dal vivo. Tutti e cinque i passi, per tutti e tre i tipi,
  hanno la stessa forma: carte compatte che si aprono in una finestra con i campi raggruppati, e il telefono che mostra quello
  che il passo cambia (la presentazione, la pagina delle domande, il risultato di una fascia, l'email del risultato, la fine
  del test). Al telefono il pulsante "Anteprima" apre l'anteprima a schermo intero. Niente si perde: ogni campo di prima resta.

## 2.23.0 (3 novembre 2026) - Tag delle persone, test più completi

- **I tag dei contatti** (richiesta di Danilo: "i tag permettono la selezione di gruppi di persone e i flussi"): si danno dalla
  scheda del contatto (con i suggerimenti), dall'elenco con l'azione di gruppo, dai form (passo 1; con la doppia conferma alla
  conferma), dall'importazione (colonna Tag, aggiungi o sostituisci) e dalle automazioni (azioni Aggiungi tag e Togli tag).
  Pagina **Tag** con i conteggi, rinomina ed elimina; filtro "Con il tag"; nei segmenti "ha / non ha il tag" (qualsiasi o
  tutti); innesco "Riceve un tag"; colonna TAG nell'esportazione; la cronologia registra "Tag aggiunto" e "Tag tolto".
- **Test e questionari, domande sulla persona**: da un catalogo di 25 (età, occupazione, settore con circa 70 voci, stato,
  figli, reddito e altre), alla fine del test, obbligatorie o facoltative a scelta per ogni test, con "Preferisco non
  rispondere"; si salvano anonime con l'esito.
- **Risposta breve e risposta completa** per ogni risultato: la breve sullo schermo, la completa per email. Con "Il risultato
  completo solo per email" (acceso nei test nuovi) il test finisce con "Lasciami la tua email e ti mando il risultato
  completo"; l'email ha la risposta completa, quella di ogni area e il grafico. I test di prima restano come sono sullo schermo.
- **Tag dai test**: chi si iscrive alla newsletter (lista scelta nel pannello) riceve alla conferma le sue risposte sulla
  persona ("Età: 35-44") e l'esito ("Test Stress: Alto"). Chi lascia l'email senza la newsletter riceve solo il risultato.
- **Statistiche per gruppi** (anche nel CSV): risultati e punteggi per ogni risposta sulla persona; i gruppi con meno di 5
  persone non si mostrano, nemmeno per differenza dal totale.

## 2.22.0 (3 novembre 2026) - Test e questionari

- Addon nuovo **Test e questionari** (Impostazioni > Addon): test a punteggio, ad aree con il grafico a barre e
  "che tipo sei" (profili). Domande a scala, scelta singola, sì/no e cursore da 0 a 10, con peso, invertite,
  obbligatorie e condizionali; fasce in percentuale per il totale e per ogni area, regole E/O che vincono sulle fasce,
  avvertenza. Procedura in cinque passi con il simulatore e il controllo delle fasce; tre modelli pronti. Richiesta di
  Danilo: un motore per i test come quello del burnout, tutto dal pannello.
- La pagina del test (`/fai-il-test/<nome>/`: l'indirizzo `/test/` è chiuso dal `.htaccess` di ogni sito): presentazione con
  l'editor visuale e il pulsante Inizia il test, una domanda per schermata con barra di avanzamento, Indietro, tastiera e
  ripresa dopo il ricaricamento; senza JavaScript tutte le domande in una pagina. Calcolo sempre sul server. Il risultato
  ha un link da condividere con solo l'esito, firmato.
- Risultato per email con un consenso separato, iscrizione a una lista con doppia conferma; nelle automazioni l'innesco
  "Completa un test" con il filtro sul risultato (fascia, area, profilo, regola).
- Risposte anonime (scelta di Danilo): si conservano esito e punteggi con il solo giorno, mai l'IP. Statistiche: iniziati,
  completati, abbandoni per domanda, risultati, media per area, CSV.
- Widget Riquadro in evidenza: con l'addon acceso, il pulsante può portare a un test scelto da un elenco; i test compaiono
  anche in "Scegli dal sito".

## 2.21.0 (3 novembre 2026) - Allinea ogni parte di ogni widget

- **Editor, scheda Stile**: ogni parte di testo che ha la sua Tipografia (occhiello, titolo, testo sotto il titolo, nome,
  ruolo, prezzo, didascalie...) ha subito sotto il suo **Allineamento**: come il widget, sinistra, centro, destra o
  giustificato, diverso per computer, tablet e telefono. In tutti i widget, anche quelli degli addon. Richiesta di Danilo:
  nel Titolo il testo sotto restava a sinistra con occhiello e titolo al centro.
- **Allineamento di tutto il widget**: c'è in ogni widget che ha del testo (37 non l'avevano), vale per tutte le parti,
  anche per quelle che hanno uno stile loro, e si sceglie con le icone. Il testo sotto il titolo ora segue il titolo.
- Le pagine già fatte restano come sono: senza una scelta nuova cambia solo dove l'allineamento di tutto il widget era già
  scelto e una parte non lo seguiva (per esempio il testo sotto il titolo, che ora va al centro con il titolo).

## 2.20.0 (3 novembre 2026) - Un pannello più snello

- Tolta da Impostazioni una funzione che sui siti veri non dava i risultati attesi (decisione di Danilo). L'aggiornamento
  cancella i suoi file e, alla prima apertura della dashboard, i dati che aveva lasciato nel database.
- **Sito di plumeCMS**: il pacchetto porta di nuovo la home, con l'apertura tenuta com'è sul sito. In Funzionalità la
  caratteristica **Social ogni mattina** (l'email con i post pronti, il calendario, le immagini nelle misure giuste).

## 2.18.0 (2 novembre 2026) - Le email delle automazioni richiamano i modelli

- **Automazioni, passo Email "Da un modello"**: l'email richiama il modello e lo legge ogni volta che parte. Correggi il modello
  in Modelli e da quel momento le email escono corrette (richiesta di Danilo: una sequenza di email scritta e corretta una volta
  sola). Oggetto e testo di anteprima vuoti nel passo valgono quelli del modello; scritti nel passo, vincono. Sulla tela il
  blocco dice "Modello: ...", nel pannello ci sono **Apri il modello** e **Stacca dal modello** (copia il contenuto di adesso
  e rende l'email indipendente, come nella 2.17.1).
- **Modello che non c'è più**: l'email non parte, la persona si ferma su quel passo, il registro lo dice e la dashboard lo
  segnala con il link all'automazione. Un modello inattivo si manda lo stesso.
- **Modelli**: colonna "Usato in" con le automazioni; conferme che le elencano prima di eliminare o rendere inattivo un
  modello; testo di anteprima; modelli in codice HTML creati e modificati dal pannello.
- **Email "a un'ora precisa"**: se il turno arriva dentro l'ora scelta parte subito. Prima slittava al giorno dopo, e "attesa 7
  giorni, alle 8" mandava un'email ogni 8 giorni.
- **Menu del pannello** più leggibile in tutti e quattro gli aspetti: voci piene, icone nel colore d'accento, gruppo aperto
  segnato, sotto-voci nel colore del testo e pagina attiva piena (richiesta di Danilo: "fiacchi e poco identificabili").
- **Pacchetti del sito**: con `tieni_apertura` una pagina già scritta da un pacchetto tiene la sua prima sezione se è un'Apertura
  (regola di Danilo: a ogni aggiornamento la hero della home resta com'è).
- Le email delle automazioni già salvate (anche quelle copiate da un modello con la 2.17.1) restano identiche.

## 2.17.1 (2 novembre 2026) - Le email delle automazioni dai modelli

- **Automazioni, passo Email**: il Contenuto ha una terza scelta, **Da un modello**, con tutti i modelli di Newsletter e form >
  Modelli (a blocchi e in codice HTML, anche quelli non attivi, segnati). Al salvataggio il modello si copia nel passo e, con
  l'oggetto vuoto, ne porta l'oggetto. Prima si poteva solo "partire da un modello" dentro Editor a blocchi, e solo con i
  modelli attivi a blocchi (segnalazione di Danilo: "devo poter scegliere l'email da un modello").
- Le email dei passi possono essere in codice HTML (dal modello), come le campagne.

## 2.17.0 (2 novembre 2026) - Quindici aperture nuove

- **L'Apertura (hero) ha ventisei disposizioni**: alle undici di prima si aggiungono Prospettiva, Computer e telefono, Pila di
  finestre, Orbita, Terminale, Nastro di schermate, Titolo traforato, Faro, Orizzonte, Video, Note sulla foto, Lente,
  Costellazione, Prima e dopo, Trittico. Stesso aspetto delle undici (finestra con il velo, riquadri di vetro, titolo con
  l'evidenza), colori del tema, tutte in colonna sotto gli 860 pixel, animazioni ferme per chi chiede meno movimento.
- **Campi in più** che compaiono solo con la loro disposizione: righe del terminale, altre foto del nastro, parola grande,
  video, etichette sulla foto, punto da ingrandire, forma della costellazione, foto "prima", numero grande del trittico.
- **Video nei Media**: un riquadro Video per caricare MP4 e WebM (fino a 64 MB, il tipo si legge dal file) e sceglierli
  nell'editor. Il video parte al clic sul play; senza video l'apertura mostra la foto.
- La classica e le undici di prima restano identiche al pixel; un'Apertura con una disposizione che il sito non conosce resta
  salvata e si vede come la classica.

## 2.16.1 (2 novembre 2026) - Il limite di caricamento fra i requisiti

- **Requisito nuovo: limite di caricamento di almeno 8 MB** (`upload_max_filesize` e `post_max_size`), perché i pacchetti di
  aggiornamento pesano più dei 2 MB che molti hosting hanno di partenza. L'installatore lo controlla al primo passo (sotto
  8 MB un avviso, l'installazione va avanti), Impostazioni > Aggiornamenti e Controlla il server lo dicono con dove alzarlo.
- Requisito scritto anche in INSTALLA.md, README.md, nel manuale d'uso e nella tabella "Cosa serve" del sito di plumeCMS.

## 2.16.0 (2 novembre 2026) - Form a cinque passi, pagine pubbliche e consenso

- **Costruttore dei form a cinque passi** con Avanti: Impostazione, Aspetto e campi, Messaggi, Conferma, Condividi. Tipi
  Iscrizione, Pop-up, Aggiornamento del profilo, Disiscrizione e Altri form, con una linguetta per tipo nell'elenco.
- **Campi legati agli attributi** del contatto (la casella da spuntare solo con un attributo Sì/No); blocchi nuovi Iscrizione a
  più liste, Gruppi di consenso, Consenso al tracciamento. **Dichiarazione GDPR** sopra la casella vuota e **registro del
  consenso** (testo, data, IP).
- **Conferma** doppia, semplice o nessuna; lista principale e liste in più; aggiorna i contatti esistenti; modello del doppio
  opt-in scelto fra i modelli delle email e pagina dopo il clic.
- **Condividi**: pagina del form pronta (`/modulo/<nome>/`, l'unica che si può mettere in un iframe), codice iframe, codice HTML,
  HTML semplice che funziona senza JavaScript, QR.
- **Pagine di disiscrizione** in più, scelte nella campagna; uscita da una sola lista; centro preferenze con i gruppi e il
  tracciamento; un form di profilo può fare da centro preferenze. Voce nuova **Pagine e consenso**.
- **Gruppi di consenso** (spenti di partenza) e **consenso al tracciamento**: senza consenso le email partono senza pixel e
  senza link tracciati, e aperture e clic non contano nei segmenti e nelle automazioni.
- I form di prima restano uguali: stesso HTML, stesse email, stessi file consegnati e stesse iscrizioni.

## 2.15.0 (2 novembre 2026) - Le automazioni

- **I flussi diventano Automazioni**: barra con nome, tag e stato (Attiva, In pausa, Inattiva), numeri di entrati, in corso,
  finiti e usciti. Pannello a schede **Inneschi**, **Azioni**, **Regole** (anche da tastiera); "+" sotto un passo per
  aggiungere e collegare.
- **Inneschi**: fino a 10 per automazione. Nuovi: tolto da una lista, disiscritto, anniversario di una data (anche N giorni
  prima, una volta l'anno), aggiunto a mano.
- **Azioni**: email, aggiungi o togli da una lista, aggiorna un attributo, webhook firmato (solo https, mai verso indirizzi
  interni o della rete locale).
- **Regole**: attesa da 1 minuto, attendi un evento (apre o clicca) con un massimo, divisione condizionale fino a 8 rami con
  "altrimenti" (con i filtri dei segmenti), divisione in percentuale, Fine.
- **Passo Email**: mittente, oggetto, anteprima, testo semplice, editor a blocchi o modello; parte subito, a un'ora precisa o
  all'orario migliore.
- **Impostazioni**: rientro con le ore di attesa, condizioni di uscita (si disiscrive, entra in un segmento) controllate anche
  durante un'attesa. **Modelli**: Benvenuto, Anniversario, Attività di marketing.
- **Statistiche per passo** sulla tela (quanti ci sono, quanti sono passati, aperture e clic delle email) e **Attività e
  registro**: chi è dentro, Togli, Aggiungi a mano, registro di 90 giorni.
- I flussi di prima continuano dove erano, con le stesse email; un flusso spento diventa Inattiva.

## 2.14.0 (2 novembre 2026) - Report, statistiche e orario migliore

- **Report della campagna** a schede (Panoramica, Aperture, Clic, Disiscrizioni, Rimbalzi): destinatari, inviate, consegnate,
  aperture e clic unici e totali, clic sulle aperture, disiscrizioni con i motivi, rimbalzi definitivi e temporanei, spam.
  **Mappa dei clic** sull'anteprima dell'email; **elenchi** di chi ha aperto, non ha aperto, cliccato (anche un solo link),
  è uscito o è rimbalzato, da esportare in CSV o salvare come lista (aperture e clic anche come segmento).
- **I tassi sono calcolati sulle consegnate** (le inviate meno quelle rimbalzate): per le campagne di prima i numeri per
  persona restano uguali, il tasso cambia solo se dopo l'invio era arrivato un rimbalzo. Da ora si contano anche i clic
  ripetuti, e i rimbalzi temporanei diventano un evento.
- **Statistiche** di un periodo (totali, andamento, confronto fra campagne, flussi) e delle liste (nuovi, usciti, iscritti
  nel tempo). **Soglie**: rimbalzi oltre il 2%, disiscrizioni oltre l'1%, spam oltre lo 0,2%, dette in parole.
- **All'orario migliore** (nella parte Programma della campagna): ognuno riceve l'email, nel giorno scelto, all'ora in cui di
  solito apre la posta (dalle aperture degli ultimi 12 mesi); chi non ha dati, all'ora scelta.

## 2.13.0 (2 novembre 2026) - Il test A/B delle campagne

- **Crea una campagna > Test A/B**: si prova l'**oggetto** (con il testo di anteprima) oppure il **contenuto** (due design,
  con tutte e cinque le strade, anche l'editor a blocchi; la versione B nasce come copia della A).
- Nel riepilogo la parte **Test A/B**: grandezza dei due gruppi di prova (fino al 50% dei destinatari, scelti a caso),
  criterio (aperture o clic), durata in ore (fino a 23) o giorni (fino a 7). Si manda subito o si programma.
- Alla fine della durata il cron sceglie la versione vincente e la manda a tutti gli altri, una volta sola; a pari merito
  parte la A. Nessuno riceve due versioni.
- **Risultati** nel report della campagna (le due versioni con invii, aperture, clic e tassi, la vincente, il resto) e la
  scritta "Test A/B" nell'elenco. La prova manda tutte e due le versioni; la versione web mostra quella ricevuta.
- Corretto: il blocco dell'invio delle newsletter valeva per tutto il server MySQL, e due siti sullo stesso server con lo
  stesso prefisso delle tabelle si fermavano l'invio a vicenda. Ora ha il nome del database.

## 2.12.0 (2 novembre 2026) - L'editor delle email a blocchi

- **Editor delle email a blocchi** (nella campagna, Design > Editor a blocchi): linguette Contenuti, Modifica, Stile e
  Salvati; otto blocchi (titolo, testo, immagine, pulsante, divisore, spaziatore, social, video) più il piede; sette
  disposizioni di colonne; trascinamento e tastiera; vista computer e telefono; annulla e ripeti; salvataggio da solo.
- L'email esce in HTML fatto per la posta: tabelle, stili in linea, pulsanti che si vedono anche in Outlook, immagini con
  testo alternativo, colonne una sotto l'altra al telefono. Il link per uscire e l'indirizzo dell'azienda si rimettono da
  soli se mancano.
- **Modelli** (Newsletter e form > Modelli): i tuoi modelli, attivi o no, da rinominare, duplicare, eliminare; "Salva come
  modello" dall'editor; una **galleria** di sei modelli pronti (benvenuto, newsletter del mese, offerta, evento, nuovo
  articolo, conferma dell'iscrizione). L'email di conferma può usare un modello.
- **Sezioni salvate**: una sezione che usi sempre si salva e si riusa; quelle sincronizzate, cambiate, si aggiornano in
  tutte le email in bozza e nei modelli.
- Il Design di una campagna si sceglie fra cinque strade: editor a blocchi, un tuo modello, la galleria, l'editor semplice,
  il codice HTML. Le campagne di prima restano identiche.

## 2.11.0 (2 novembre 2026) - Campagne a riepilogo e centro preferenze

- **Crea una campagna** (nome interno) e una **pagina di riepilogo** con cinque parti, ognuna con il suo stato (A posto o Da
  completare): **Mittente**, **Destinatari** (liste e segmenti, esclusioni che vincono, senza i contatti non coinvolti,
  doppioni tolti), **Oggetto**, **Design** (editor semplice o codice HTML, più il testo semplice), **Impostazioni aggiuntive**
  (Rispondi a, campo "A", versione web, link alle preferenze, UTM sui link del sito, tag, invio a lotti). Finché manca
  qualcosa la campagna non parte, e il riquadro in cima dice cosa.
- **Anteprima** con i dati di un contatto, al computer e al telefono; **prova** alla lista dei test; **Invia subito** o
  **Programma** con giorno e ora; Annulla, Sospendi, Riprendi.
- **Elenco delle campagne** con le viste (bozze, programmate, inviate, archiviate...) e le azioni: Report, Duplica scegliendo
  cosa copiare, Invia ai nuovi contatti, Rimanda ai non aperti (una volta sola), Archivia, Elimina solo in bozza.
- **Versione web** di ogni email e **indirizzo dell'azienda** nel piede (avviso nell'elenco se manca).
- **Pagina per uscire** con il questionario (perché esci) e **centro preferenze**: chi riceve le email sceglie le liste da
  tenere, cambia i dati consentiti o esce da tutto; chi è uscito può iscriversi di nuovo. "Perché sono usciti" nelle
  statistiche e nel report di ogni campagna.
- Le campagne di prima si aprono nel riepilogo e partono identiche al byte.
- Corretto: con il sito in una cartella il pixel di apertura e i link delle email avevano la cartella due volte, e aperture
  e clic non si contavano.

## 2.10.0 (2 novembre 2026) - Segmenti e quindici infografiche

- **Segmenti** (Newsletter e form > Contatti > Segmenti): gruppi di contatti che si aggiornano da soli.
  - Condizioni su attributi (anche date relative: negli ultimi 30 giorni, questo mese), iscrizione, lista nera e motivo,
    liste e "in nessuna lista", altri segmenti, email ricevute, aperte e cliccate (una campagna, l'ultima, qualsiasi),
    link preciso cliccato, form inviato. Fino a 100 condizioni, in gruppi uniti da E e da O, con le negazioni.
  - Crea un segmento da zero o da uno dei dieci modelli (per esempio chi non apre da 90 giorni, i nuovi iscritti di
    questo mese, chi ha cliccato l'ultima campagna); il numero dei contatti si aggiorna mentre scrivi. Categorie, ricerca,
    esporta, crea una lista dal segmento. Un segmento usato da un altro o da un flusso non si elimina.
- **Pagina Contatti**: "Carica un segmento", **Aggiungi filtro** con le stesse condizioni, **Salva come segmento**, il filtro
  scritto in parole e le **viste salvate** (filtri e colonne con un nome, per ogni utente).
- **Flussi automatici**: i bivi usano le stesse condizioni (quelli di prima danno lo stesso esito), più "fa parte / non fa
  parte di un segmento".
- **Quindici infografiche disegnate** nel gruppo Infografiche dell'editor: imbuto, piramide a livelli, matrice a quattro
  quadranti, ciclo, ciambella, cerchi che si toccano, ragnatela, lancetta, iceberg, omini, il viaggio, bilancia, mappa di
  calore, cerchi concentrici, barre al cento per cento. Disegno fatto dal server con testo vero, colori del tema, una
  composizione per il telefono, contrasto del testo almeno 4,5. I widget sono 107.
- Le anteprime dei temi Aria, Bottega e Cosmo sono WebP: lo zip di aggiornamento resta sotto i 2 MB.

## 2.9.0 (2 novembre 2026) - Importa ed esporta i contatti

- **Importa contatti** in quattro passi (Newsletter e form > Contatti > Importa contatti):
  1. **Carica**: un file CSV, TXT o Excel (XLSX), anche con gli accenti dei file di Windows, oppure Copia e incolla;
  2. **Abbina i dati**: le prime righe di ogni colonna e dove va; le colonne con il nome di un attributo si abbinano da sole,
     le altre diventano un attributo nuovo o restano fuori; senza la colonna delle email non si va avanti;
  3. **Scegli la lista**: una o più, oppure una lista nuova in una cartella;
  4. **Concludi**: aggiornare chi c'è già, celle vuote che cancellano, lista nera dal file, il consenso da confermare.
  Il lavoro va avanti a giri (anche 20000 righe), dalla pagina e dal cron; alla fine il resoconto con nuovi, aggiornati,
  invariati, doppioni ed errori, e il file delle righe scartate con il motivo. Chi è in lista nera non torna iscritto.
- **Esporta**: una finestra per scegliere quali contatti (quelli scelti, una lista, chi ha aperto o cliccato una campagna),
  quali attributi e il separatore. I file grandi si preparano a giri e restano 7 giorni. Le celle con le formule escono
  innocue.
- **Lista dei test** in Newsletter > Impostazioni: fino a 20 contatti a cui va la prova di una campagna, ognuno con i suoi
  dati, senza contare nelle statistiche.
- I file dei contatti stanno in una cartella privata, chiusa al web (anche nell'esempio per Nginx, che ora chiude anche
  quella dei file riservati).
- Pannello e manuale non fanno più paragoni con altri servizi.

## 2.8.0 (1 novembre 2026) - I contatti con la loro scheda

Prima fase del rinnovo di "Newsletter e form" (piano in `docs-sviluppo/brevo-confronto.md`).

- **Menu nuovo**: Contatti, Campagne email, Form, Invii dei form, Flussi automatici, Statistiche, Impostazioni, Attributi dei
  contatti. I vecchi indirizzi Iscritti e Liste portano alle pagine nuove.
- **Contatti**: elenco con le colonne che scegli tu (Personalizza le colonne, anche con la tastiera), ricerca, filtro per lista e
  per stato, 50, 100 o 500 per pagina; selezione delle righe o di tutti quelli del filtro; azioni di gruppo: aggiungi a una lista,
  togli, sposta, metti in lista nera, modifica un attributo, esporta in CSV, elimina definitivamente (resta l'impronta anonima).
- **Crea un contatto** a mano; se l'email c'è già, si apre il contatto che esiste.
- **Scheda del contatto**: panoramica con gli attributi modificabili, statistiche delle email degli ultimi 90 giorni, form
  compilati, attività; cronologia con i filtri; liste; preferenze con la lista nera.
- **Attributi dei contatti**: sei tipi (testo, numero, data, sì/no, categoria, scelta multipla), fino a 200; **attributi calcolati**
  (letture, clic, invii, form in un periodo) e **valori globali**. Nelle email si scrivono come `{{ contact.NOME }}`, con
  `upper`, `lower`, `capfirst` e `default`; `{nome}` funziona ancora.
- **Liste nelle cartelle**, con crea, modifica, sposta ed elimina.
- **Lista nera con il motivo** (si è disiscritto, bloccato dall'amministratore, rimbalzo definitivo, cinque rimbalzi temporanei di
  fila, segnalato come spam, importato); si toglie un contatto alla volta, confermando di avere il consenso.
- **Aggiornamento senza perdite**: gli iscritti di prima diventano contatti con il loro stato e la loro data, le liste vanno nella
  cartella "Le tue liste".

## 2.7.0 (1 novembre 2026) - L'email di conferma la scrivi tu

- **L'email di conferma dell'iscrizione si modifica in ogni parte** (richiesta di Danilo): oggetto, intestazione in cima,
  titolo, testo, testo e colore del pulsante, frase sotto il pulsante, firma e nota in fondo. Segnaposti `{nome}`, `{lista}`,
  `{giorni}`, `{sito}`; il link del pulsante resta sempre quello vero.
  - per ogni form: Newsletter e form > Form, nella scheda del form, riquadro "Email di conferma";
  - per il modulo della newsletter e come base per tutti i form: Newsletter > Impostazioni, "Email di conferma dell'iscrizione";
  - "Aggiorna l'anteprima" mostra l'email com'è, "Manda una prova a me" la spedisce con un link finto che non conferma niente;
  - solo l'amministratore la cambia; chi non tocca niente riceve l'email di prima, identica.

## 2.6.0 (1 novembre 2026) - Un pannello più chiaro

Controllo di UX e UI di tutto il CMS chiesto da Danilo ("i titoli delle sezioni devono avere uno sfondo diverso"), fatto da due
esperti con le regole scritte in `docs-sviluppo/regole-interfaccia.md` e i dettagli in `docs-sviluppo/ux-ui-2026-11-*.md`.

- **Pannello più leggibile, in tutti e quattro gli aspetti**: i titoli dei riquadri stanno in una fascia con un fondo loro; le
  etichette dei campi non sembrano più titoli; campi di testo, aree e tendine hanno un bordo che si vede (almeno 3 a 1, prima 1,3)
  e un contorno chiaro quando ci si scrive; "Sfoglia" è un pulsante vero dentro un riquadro tratteggiato; il contorno del fuoco
  da tastiera si vede ovunque, anche nelle pagine degli addon.
- **Le conferme** ("Eliminare...?") sono una finestra del pannello, con il pulsante rosso quando l'azione cancella qualcosa.
- **Al telefono** ogni tabella del pannello diventa una scheda per riga; Utenti e Categorie su una colonna.
- **Impostazioni** ha due schede, Configurazione email e **Sito** (indirizzo del sito, sito pubblico, frase in fondo), con la
  voce Sito nel menu. I vecchi indirizzi portano alla scheda giusta.
- **Temi**: il pulsante si chiama "Usa questo tema" (prima "Attiva", accanto al distintivo "ATTIVO").
- **Articoli**: il filtro "Pillar e cluster" compare solo se usi i pillar; la colonna si chiama "Parole e parola chiave".
  Le bozze nate aprendo "Aggiungi articolo" e mai scritte vanno da sole nel cestino dopo un giorno (giro del mattino del cron,
  con la riga nel Log cron). Una bozza con qualcosa dentro non si tocca mai.
- **Dashboard**: "Stai provando il sito" è un riquadro che si chiude e resta chiuso dopo la prima visita.
- **Download**: i giorni dei link dei file riservati stanno in un riquadro loro (prima, sotto Carica, un secondo "Salva" salvava
  i giorni e perdeva il file scelto); un file più grande del limite del server si dice sotto il campo appena lo scegli, e un invio
  troppo grande dà un messaggio in parole invece di "Token CSRF non valido" (anche in Aggiornamenti e Media). L'aiuto lungo si apre a richiesta.
- **Stile del sito > Identità**: se il widget Logo del sito di un header o footer ha un'immagine sua, il pannello lo dice, con il
  link al modello (prima il logo cambiato qui non compariva e non si capiva perché).
- **Controlla il server** dice se `allow_url_fopen` è spento (visto su plumecms.it): senza, il sito non chiede al sito ufficiale se
  c'è una versione nuova e Installa ora non parte. Prima si leggeva "il sito non risponde"; ora il pannello dice la causa e dove accenderlo.
- **SEO**: i passi del service account di Google stanno in un riquadro che si apre. **Utenti**: ultimo accesso in parole.
  **Accesso**: "Nome utente o password non corretti. Controlla le maiuscole e riprova."
- **Editor**: i widget si aggiungono anche con Tab e Invio; le schede del pannello si usano con le frecce; un cursore vuoto dice
  "come il sito" invece di sembrare a zero; accanto al pallino dello schermo compare "solo tablet" o "solo telefono"; i widget
  degli addon senza dati mostrano nella tela dove aggiungerli (solo nell'editor); al telefono l'editor dice che si usa da
  computer o tablet.
- **Installatore**: errori del database in parole semplici e sotto il campo sbagliato; con la carta Su misura il pulsante dice
  "Avanti: le quattro domande".
- **Addon**: Agenda con "Settimana prima" e "Settimana dopo"; Vetrina con carrello e filtri leggibili; Copia altrove con un solo
  pulsante di salvataggio e "Manda una copia adesso" spento finché la destinazione non è collegata.
- **Sul sito (cambi voluti)**: la data sotto i titoli delle schede del blog e dei risultati della ricerca è più leggibile in tutti
  gli undici temi (in Bottega da 3,6 a 7,1 di contrasto); la ricerca senza risultati propone una parola più corta e le pagine
  principali; nei form i campi obbligatori si controllano prima di "Sono una persona". Il resto del sito è identico al pixel.

## 2.5.0 (1 novembre 2026) - Otto temi nuovi e un audit

- **Otto temi nuovi** in Editor > Temi (richiesta di Danilo): le quattro stagioni **Estate**, **Inverno**, **Autunno**,
  **Primavera** e le tinte piene **Giallo** (255, 255, 0), **Rosso** (255, 0, 0), **Verde** (0, 255, 0), **Blu** (0, 0, 255).
  Ogni scritta di ogni tema, provata su sette pagine al computer e al telefono, ha contrasto almeno 4,5 a 1. I temi nuovi
  correggono dentro di sé alcuni colori fissi dei widget (pulsanti negli articoli, social, aperture senza foto).
- **Audit del CMS**, 16 problemi trovati e risolti (dettaglio in `docs-sviluppo/audit-2026-11.md`):
  - le emoji si salvano in form, popup, Download, liste, redirect e campagne, invece di dare un errore del database;
  - un'emoji nel pannello SEO, nel riassunto o in "In breve" non esce più scritta `&#x1F377;` sul sito, nei social e in Google;
  - Vetrina: un indirizzo del negozio uguale a quello di una pagina si rifiuta (prima la pagina spariva dal sito);
  - Prenotazioni ed Eventi: la pagina della privacy scritta a mano non torna più in silenzio quella di partenza;
  - Meta Pixel e Clarity: un ID scritto male si dice, non si toglie in silenzio;
  - anteprima delle versioni corretta per i siti in una cartella; un nome mostrato lungo in Utenti; 31 frasi del pannello con
    gli accenti giusti; "Pagina aggiornata".
- **Aggiornamenti più sicuri**: dopo aver scritto i file PHP il pannello dice a opcache di dimenticare le copie vecchie. Prima, nei
  secondi subito dopo un aggiornamento, una visita poteva trovare un file nuovo insieme a uno vecchio e la pagina andava in errore.

## 2.4.0 (1 novembre 2026) - plumecms.it

- **Il sito ufficiale è https://plumecms.it** (decisione di Danilo, dominio nuovo): da qui ogni installazione chiede se c'è una
  versione nuova e la scarica con Installa ora, e qui porta la frase "Un nuovo sito plumeCMS" in fondo ai siti. Chi aveva salvato
  la frase con il vecchio indirizzo ufficiale passa da solo al nuovo.
- **I siti con la 2.3.2 o prima** cercano gli aggiornamenti sul vecchio indirizzo, che chiude: questa versione si carica una volta
  a mano (Impostazioni > Aggiornamenti > Carica un pacchetto). Dalla 2.4.0 Installa ora torna a funzionare.
- **Impostazioni > Sito pubblico, Indirizzo del sito** (nuovo): per spostare un sito su un altro dominio. Si scrive il dominio
  nuovo; prima di salvarlo il pannello prova che apra proprio questo sito (un file con un codice a caso, letto dal nuovo indirizzo).
  Da quel momento link, sitemap, canonical, email e Search Console usano il nuovo indirizzo. "Salva lo stesso" per gli hosting che
  non lasciano il sito chiamare sé stesso.

## 2.3.2 (1 novembre 2026) - Il service account di Google si vede dopo il salvataggio

- **Corretto** (segnalazione di Danilo): in SEO e AEO, scheda Motori di ricerca, la chiave JSON del service account di Google si
  salvava (messaggio verde) ma il riquadro restava vuoto: niente email, niente "Prova il collegamento", e le schede Copertura e
  Prestazioni dicevano ancora "Serve il service account". Il menu laterale del pannello usava per sé nomi di variabile comuni e
  cancellava quella della pagina. Ora il menu usa nomi suoi: vale per tutte le pagine del pannello.
- Nel riquadro di Search Console il passo 1 porta dritto a "Crea progetto" di Google Cloud e ricorda di controllare l'account.

## 2.3.1 (1 novembre 2026) - Il pulsante "Scarica l'aggiornamento" dà sempre l'ultima

- **Corretto** (segnalazione di Danilo): dopo aver caricato la 2.3.0, il pulsante "Scarica l'aggiornamento" del sito di plumeCMS
  dava ancora la 2.2.0. L'indirizzo che porta sempre all'ultima versione (`/scarica/plumecms-ultima-aggiornamento/`) mandava il
  file dicendo al browser di tenerlo per un'ora: chi l'aveva scaricato da poco riceveva la copia vecchia. Ora quell'indirizzo
  rimanda, senza farsi ricordare, all'indirizzo della versione precisa (`/scarica/plumecms-2.3.1-aggiornamento/`). Vale per ogni
  file con le versioni nel nome, in Download.

## 2.3.0 (31 ottobre 2026) - La versione sempre in vista, e Installa ora

- **La versione installata sempre in alto a sinistra** del pannello, accanto al nome (per esempio "v. 2.3.0"), in ogni pagina.
  Al telefono sta accanto al pulsante del menu.
- **Nuova versione disponibile, Installa ora** (richiesta di Danilo): nel banner della dashboard, subito dopo "Visita il sito
  ufficiale plumeCMS", compare "Nuova versione disponibile v. x.x.x" con il pulsante **Installa ora**. Un clic, una conferma: il
  pannello scarica lo zip dal sito ufficiale, controlla dimensione e impronta sha256, fa lo snapshot e applica; se un passo non
  va, rimette tutto com'era. Solo l'amministratore lo vede. Un sito con moduli suoi passa ancora da "Scarica e prepara" e dal
  riepilogo prima di applicare.
- Il riquadro azzurro "plumeCMS x.x.x è disponibile" della dashboard non c'è più: lo sostituisce la riga del banner.

## 2.2.0 (31 ottobre 2026) - Scegli dal sito

- **Scegli dal sito** (richiesta di Danilo): accanto a ogni campo del pannello che vuole un link a una pagina del sito c'è il
  pulsante **Scegli dal sito**. Si scrivono due lettere del titolo, si sceglie, e il link entra da solo: niente più indirizzi
  scritti a mano. Trova pagine, articoli (anche in bozza o programmati, con il segno), categorie, tag e, con gli addon accesi,
  eventi, prodotti e negozio, corsi, area riservata. Si usa con la tastiera e al telefono.
  - Dove: i link dell'editor visuale (pulsanti, Apertura, immagini, inviti, ripetitori, header, footer, fine articolo), i link nei
    testi (widget Testo, campagne e flussi della newsletter), Popup (pulsante e pagine dove compare), Form (pulsante "Continua"),
    Newsletter, Social (link di WhatsApp), SEO (redirect, IndexNow, Google, dati per Google), Menu, la pagina della privacy di
    Eventi e Prenotazioni.
  - Il link salvato è l'indirizzo della pagina (`/contatti/`): con il sito in una cartella porta comunque dentro la cartella, e
    resta giusto se il sito si sposta. Nelle email l'indirizzo è intero, con `https://`.
  - Menu: una pagina, un articolo o una categoria scelti così diventano una voce di quel tipo, che segue la pagina se cambia
    indirizzo. Scrivere a mano l'indirizzo di una voce ora la fa diventare "Link personalizzato" (prima quello che si scriveva
    non si salvava).
  - Il redattore lo usa anche lui: vede tutte le pagine e gli articoli; degli addon solo quello già pubblicato.
- **Link più sicuri**: il link del pulsante dei popup, il "Continua" dei form, il pulsante delle email e la pagina della privacy di
  Eventi e Prenotazioni ora passano dal controllo dei link (prima un `javascript:` scritto lì usciva sul sito).
- **Editor**: Canc e Ctrl+Z dentro una finestra aperta (Scegli dal sito, Scegli dai Media) non toccano più la tela (prima Canc
  cancellava il widget selezionato).
- **Controlla il server prova Google e IndexNow** dal server vero: con il service account salvato, se Search Console vede la
  tua proprietà; con la chiave di IndexNow, se il file della chiave si legge da fuori e se `api.indexnow.org` risponde. Senza i
  dati, se il server raggiunge i due servizi.
- **Un certificato HTTPS che non va si dice per nome** ("Il certificato HTTPS del sito ... non è valido"), nel controllo della
  versione nuova e in Controlla il server: prima diceva "non risponde". Provato con un certificato vero, uno di un'autorità
  sconosciuta, uno per un altro nome e uno scaduto.
- **Richiesta di prenotazione**: "A chi arriva la richiesta" lo cambia solo l'amministratore. Un redattore vede il campo spento,
  e il server tiene l'indirizzo di prima anche se gli arriva un altro valore.
- **Editor, nomi doppi**: "Animazione delle parole" del Titolo animato e lo spazio interno di Avviso, Flip box, Condividi e Icone
  social avevano lo stesso nome di un controllo delle Avanzate: uno cancellava l'altro. Ora sono separati. Le pagine fatte prima
  restano uguali al pixel; il Titolo animato con le parole che si alternano ora ha la sua animazione di partenza (la scrittura a
  macchina), che prima non partiva.
- **Manuale d'uso più leggero**: il PDF passa da 8,1 a 7,1 MB, con le scritte delle schermate ancora nitide.

## 2.1.0 (31 ottobre 2026) - Le email arrivano, gli addon completi, un file solo

- **Le email arrivano nella posta, non nello spam.** Pannello nuovo Impostazioni > Consegna delle email, con sei linguette (Da dove
  cominciare, Dominio, Come partono, Mittenti, Rimbalzi e spam, Riscaldamento): il mittente (anche più di uno, con il controllo dell'indirizzo), il dominio (SPF, DKIM e DMARC da copiare nel
  pannello dell'hosting, con il controllo di quello che c'è), come partono le email (il server del sito, SMTP, oppure le API di
  Brevo, Amazon SES e Mailgun, con le chiavi salvate cifrate), rimbalzi e segnalazioni di spam (gli indirizzi che rimbalzano
  escono dagli invii da soli), il riscaldamento di un dominio nuovo (pochi invii al giorno che crescono). Campagne e flussi scelgono il loro mittente.
- **Prenotazioni**: una prenotazione presa al telefono si scrive dal pannello (Prenotazioni > Nuova prenotazione), anche fuori dagli orari
  di lavoro se lo si vuole; il cliente riceve la conferma con il file del calendario (.ics) che si aggiorna da solo quando
  l'appuntamento cambia o si annulla.
- **Raccolta recensioni**: "Com'è andata?" arriva anche a chi ha partecipato a un evento (ai presenti o a tutti gli
  iscritti), dopo i giorni scelti nelle Impostazioni.
- **Corsi online**: il testo delle lezioni si scrive con l'editor visuale (le lezioni scritte prima restano come sono) e
  l'ordine di moduli e lezioni si cambia trascinando.
- **Area riservata**: "Solo per i membri" si sceglie anche dalla scheda dell'articolo o della pagina. Chi non è entrato non
  trova più i contenuti riservati, nemmeno il titolo, nella ricerca, nel blog, nelle categorie, nei tag, negli archivi, nei
  feed, nella sitemap, in llms.txt e nei widget degli articoli; un membro collegato sì.
- **Copia del sito altrove**: anche su Google Drive e su Dropbox, collegati con un clic.
- **Copia del sito**: il ripristino è pulito, i file che stanno nel sito ma non nella copia vanno in
  `aggiornamenti/scarto/ripristino-<data>/` (si possono riprendere); con due siti nello stesso database e prefissi che
  cominciano uguale la copia prende solo le tabelle sue.
- **Scegli dai Media dappertutto**: in ogni campo del pannello che chiede un'immagine (articoli, SEO, popup, social,
  newsletter, eventi, vetrina, corsi, stile del sito) c'è il pulsante per prenderla dai Media o caricarla.
- **Cinque widget nuovi** (92 in tutto): il menu del ristorante (sezioni, prezzi, allergeni con la legenda, menu del giorno e
  sezioni che escono solo in certi giorni), la richiesta di prenotazione di un tavolo o di un alloggio (l'email arriva
  all'attività, le richieste si leggono in Invii dei form), la galleria con filtri, loghi e testo scorrevoli, il contenuto
  esterno con il consenso (Calendly, Spotify, Google Calendar, Typeform; Booking.com con il pulsante, perché non si lascia
  mettere dentro un altro sito).
- **Widget migliorati**: la mappa con il pulsante "Come arrivare", il video che parte da solo senza audio e si ripete, la tabella
  con grassetto, corsivo e link nelle celle, la categoria di Ultimi articoli e della Griglia scelta da una tendina.
- **Form**: i campi Ora e File. Il file si controlla sul contenuto vero, si salva fuori dal sito pubblico, arriva allegato
  all'avviso e lo scarica solo l'amministratore; si cancella con l'invio e con Cancella dati.
- Corretto: con il sito in una cartella, dopo l'invio di un form si finiva alla radice del dominio.
- Corretto: con dati negli addon Eventi con iscrizione o Prenotazioni, il ripristino di una Copia del sito finiva "con errori"
  e lo snapshot che il pannello fa prima di un aggiornamento non si sarebbe ripristinato (errore MySQL 3105 sulle colonne
  calcolate dal database). Le copie e gli snapshot fatti dalla 2.1.0 in poi si ripristinano interi; quelli fatti prima con
  quei dati restano da rifare.
- **Un manuale d'uso solo**, in un PDF, con le novità di questa versione.
- **Un file solo da caricare**: l'aggiornamento arriva in un pacchetto unico, con codice e pagine insieme.
- Corretti: la griglia della pagina dei Corsi al telefono, l'indirizzo dell'immagine della newsletter in un sito in una
  cartella (la cartella usciva due volte).

## 2.0.3 (31 ottobre 2026) - L'immagine per i social, come la vogliono i social

- **Segnalazione di Danilo**: su LinkedIn l'anteprima del sito di plumeCMS usciva senza immagine, mentre altri siti sullo stesso
  hosting funzionano. La testa delle pagine ora dice dell'immagine quello che dicono quei siti:
  - le barre doppie in un indirizzo incollato a pezzi (`https://sito.it//uploads/...`) diventano una;
  - `og:image:secure_url` (con https) e `twitter:image`, oltre a misure, tipo e descrizione dell'immagine (dalla 2.0.0);
  - il prefisso di Open Graph sul tag `<html>` (`prefix="og: https://ogp.me/ns#"`).
- Le pagine non cambiano a vista.

## 2.0.2 (31 ottobre 2026) - I link scritti a mano

- **Pulsanti che non portavano da nessuna parte** (segnalazione di Danilo sui pulsanti dell'Apertura). Un link scritto come lo
  scrive una persona, `laser-coaching`, `chi-sono/`, `www.sito.it` o `sito.it/pagina`, veniva scartato in silenzio e il pulsante
  puntava a `#`: il clic restava sulla pagina. C'era da sempre, in tutti i widget con un link (pulsanti, inviti, riquadri,
  immagini, menu dei widget). Ora `www.sito.it` e `sito.it/pagina` diventano `https://...`, un nome di pagina diventa la pagina del
  sito (`/laser-coaching`). Restano rifiutati, come prima, i link pericolosi (`javascript:`, `data:` e simili).
- Controllati i pulsanti dell'Apertura in tutte le undici disposizioni, con i sei effetti della foto, al computer e al telefono,
  senza tema e con Cosmo, Aria e Bottega: ogni pulsante è libero (niente velo, foto o onda sopra) e il clic porta alla pagina giusta.

## 2.0.1 (30 ottobre 2026) - Il pannello al telefono

- **Al telefono il pannello non scorre più di lato.** Prima 29 pagine su 70 erano più larghe dello schermo (Articoli,
  Pagine, Popup, Categorie, Media, Download, Utenti, Newsletter, Form, Flussi, Statistiche, Social, Header e footer, Menu,
  Versioni, SEO, Il mio accesso...): una tabella o una fila di schede allargava tutta la pagina, testi compresi. Ora la
  colonna del contenuto resta larga quanto lo schermo, le tabelle larghe scorrono dentro il loro riquadro, e filtri,
  schede e campi vanno a capo.
- Provato su tutte le pagine del menu e su venti pagine interne (schede di articoli, form, prodotti, campagne, addon), a
  390, 768 e 1280 pixel: nessuna pagina scorre di lato. Al computer le pagine sono identiche a prima, al pixel.
- Cambia solo il foglio di stile del pannello (`admin/assets/css/admin.css`): sito, dati e addon non cambiano.

## 2.0.0 beta (30 ottobre 2026) - Gli addon

La prima versione con gli **addon**: funzioni in più che arrivano con plumeCMS e si accendono solo sul sito che le vuole.
È una **beta**: tutto è provato (prove nel browser, attacchi, installazione e aggiornamento), ma gli addon sono nuovi e
aspettano di essere usati su siti veri. La 1.11.0 non è uscita: le sue correzioni sono qui sotto.

**Impostazioni > Addon** (nuova pagina, solo amministratore): una carta per addon con Accendi e Spegni. Un addon acceso
aggiunge le sue voci al menu e i suoi widget all'editor; spento sparisce dal sito, ma i suoi dati restano e tornano quando lo
si riaccende. Gli aggiornamenti non accendono e non spengono niente.

Gli otto addon:

- **Prenotazioni e appuntamenti**: servizi con durata e prezzo, persone con i loro orari, ferie e giorni chiusi. Chi visita
  sceglie servizio, persona, giorno e ora fra i posti davvero liberi (mai due prenotazioni sullo stesso posto, anche nello
  stesso istante), riceve la conferma per email con il link per il calendario e quello per annullare o spostare, e un
  promemoria il giorno prima. Nel pannello: agenda del giorno e della settimana, prenotazioni da confermare, annullare o
  segnare "non presentato". Widget **Prenota**.
- **Eventi con iscrizione**: eventi con posti limitati, iscrizione con più posti per persona, lista d'attesa che scorre da
  sola quando qualcuno si cancella, email di conferma e promemoria, presenze, esporta CSV, email a tutti gli iscritti.
  Widget **Iscrizione all'evento** ed elenco degli eventi con i posti rimasti.
- **Raccolta recensioni**: dopo una prenotazione svolta (o da un elenco di email scritto a mano) parte "Com'è andata?" con
  un link personale a stelle e testo; le recensioni si approvano nel pannello ed escono nel widget **Recensioni dal sito**.
  A chi dà 4 o 5 stelle si può proporre anche la recensione su Google.
- **Vetrina prodotti con ordini**: catalogo con foto, varianti (taglia, colore), prezzi scontati, scorte e categorie;
  carrello e richiesta d'ordine con spedizione o ritiro. Si paga con bonifico, alla consegna o con il proprio link PayPal.me
  o Stripe: nessuna chiave segreta nel sito. I prezzi li calcola sempre il server. Ordini con stati (nuovo, pagato,
  spedito, consegnato, annullato) e un'email al cliente a ogni cambio. Widget **Prodotti** e **Carrello**.
- **Statistiche delle visite senza cookie**: visite, visitatori, pagine più viste, da dove arrivano, campagne, telefono o
  computer. Niente cookie, nessun indirizzo IP salvato, robot e amministratori esclusi: non serve il banner dei cookie.
  Riquadro nella dashboard e testo pronto per l'informativa privacy.
- **Area riservata (membri)**: account del sito (separati da quelli del pannello) con iscrizione, conferma email, accesso,
  password dimenticata, profilo e cancellazione. Pagine, articoli e file di Download si possono riservare ai membri.
  Widget **Accesso membri**.
- **Corsi online** (accende anche l'Area riservata): corsi con moduli e lezioni in ordine, testo, video (YouTube, Vimeo o
  caricato) e materiali; corsi aperti a tutti i membri o assegnati; avanzamento, "riprendi da dove eri" e certificato con
  codice di verifica. Widget **Elenco corsi**.
- **Copia del sito altrove**: ogni notte la copia del sito va su uno spazio esterno (FTP, FTPS, WebDAV, quindi anche
  Nextcloud e molti cloud; SFTP dove il server ha l'estensione ssh2), tenendo le ultime copie. Password salvata cifrata,
  "Prova la connessione", "Manda una copia adesso", registro degli invii. Google Drive e Dropbox non ci sono ancora.

Download e form:

- **File riservati**: in Download, la spunta **Riservato** al caricamento (o il pulsante "Rendi riservato"). Un file
  riservato non ha un indirizzo pubblico: si scarica solo con un **link personale** firmato, che vale 30 giorni (si cambia
  in Download). Sotto ogni file riservato, "Chi l'ha ricevuto", con i download di ognuno.
- **Form > Dopo l'invio > Dopo la conferma, dai questo file**: chi compila il form riceve il file riservato per email dopo
  aver confermato l'indirizzo, e lo trova anche nella pagina di conferma ("Ecco il tuo file", pulsante Scarica). Chi è già
  nella lista lo riceve subito per email; senza la conferma, il pulsante esce anche nella pagina di ringraziamento.
- La conferma di un form ha la sua pagina, non più quella della newsletter.

Immagine per i social:

- In SEO e AEO > Globale SEO, accanto all'immagine social, il pulsante **Scegli dai Media**.
- L'immagine social esce sempre con l'indirizzo intero (prima, una scelta dai Media usciva senza dominio e Facebook,
  WhatsApp e LinkedIn la scartavano), con misure, tipo e descrizione: le anteprime escono già alla prima lettura.

Altre correzioni:

- Il titolo dell'email di conferma della newsletter mostrava `&#039;` al posto dell'apostrofo.
- La pagina Password dimenticata andava in errore quando doveva mostrare un messaggio.

Correzioni della newsletter (Newsletter e form):

- **Un form con la doppia conferma non iscrive più alla newsletter.** Chi compila un form che mette in una lista con la
  conferma riceve un'email che dice per cosa conferma (il titolo del form, per esempio «Scrivici»), non "la newsletter", ed
  entra solo nella lista del form, e solo quando conferma. Il modulo della newsletter funziona come prima.
- **I flussi "Compila un form" non si perdono più** quando il form chiede la conferma: partono quando la persona conferma
  (prima, se il cron passava prima della conferma, il flusso non partiva mai più).
- **Il limite di email ogni ora conta tutte le email del sito**: conferme, avvisi dei form, flussi e campagne, non solo le
  campagne. Nuova casella in Newsletter, Impostazioni: **Email al massimo al giorno** (0 = nessun limite). Sotto le due
  caselle si legge quante email sono partite nell'ultima ora e nelle ultime 24 ore.
- **Email con il mittente giusto anche senza server SMTP**: con `mail()` di PHP le email partono dall'indirizzo del
  mittente scritto in Impostazioni, Posta in uscita (prima partivano senza mittente e finivano spesso nello spam). Ogni email
  ha anche la versione in testo semplice, per i programmi di posta che non mostrano l'HTML.
- **"Cancella dati" cancella tutto**: oltre all'iscrizione, anche aperture e clic, i passaggi nei flussi e gli invii dei
  form con quell'email. L'indirizzo resta in una lista di esclusione (come impronta, non leggibile): un'importazione non lo
  rimette dentro. Se la persona si iscrive di nuovo da sola e conferma, torna dentro.
- **Importazione**: i contatti importati hanno la fonte "import" e la data del consenso del file (colonna CONSENSO), o
  nessuna data; chi è uscito, è rimbalzato o ha chiesto di cancellare i dati si salta. I flussi automatici non partono per
  gli importati, a meno della spunta **Fai partire i flussi per gli importati**.
- **Indirizzi che non esistono**: se il server di posta rifiuta un indirizzo per sempre, l'iscritto diventa **rimbalzato**
  e non riceve più niente (né campagne né flussi). Un indirizzo che dà tre errori temporanei di fila resta attivo ma si
  segnala in cima a Iscritti e liste ("Vedi chi", filtro "Con 3 errori di fila"). Nuovo riquadro "rimbalzati" e filtro
  Rimbalzati.
- Un form con la conferma che riceve troppe richieste dallo stesso indirizzo in un'ora ora lo dice ("Hai già inviato diverse
  richieste"), invece di ringraziare senza mandare l'email.
- Una volta al giorno il cron toglie chi non ha confermato l'iscrizione da più di 30 giorni dalla scadenza del link, e il
  registro delle email più vecchio di 60 giorni.
- Per chi fa moduli: alla conferma riuscita parte l'evento `newsletter_confermata` con l'iscritto, la lista e il form
  d'origine (`newsletter_conferma_esito()`, manuale tecnico 15.5).

## 1.10.0 (30 ottobre 2026) - Sette widget per le attività

- **Scelti da Danilo** fra le proposte dell'analisi dei widget. Nell'editor, linguetta Widget:
  - **Orari di apertura**: i giorni con gli orari e, in alto, "Aperto ora, chiude alle 19:00" o "Chiuso ora, apre domani
    alle 9:00", che si aggiorna da solo; ferie e chiusure con le date; gli orari anche nei dati per Google.
  - **Barra contatti (telefono)**: una fascia fissa in fondo allo schermo, di solito solo sul telefono, con Chiama,
    WhatsApp, Indicazioni e Scrivici.
  - **Recensioni**: il voto medio con le stelle, le recensioni scritte a mano e il pulsante "Lasciaci una recensione".
  - **Prima e dopo**: due foto sovrapposte con una linea da trascinare (anche con il dito e con la tastiera).
  - **Squadra**: le persone con foto, ruolo, due righe e i contatti; senza foto, le iniziali.
  - **Slider**: più aperture che scorrono, ognuna con foto, titolo, testo e pulsante.
  - **Eventi**: in ordine di data, quelli passati spariscono da soli; anche nei dati per Google.
- I widget ora sono 87. Nessun servizio esterno: le recensioni si copiano a mano (Google non mostra comunque le stelle che
  un'attività scrive di sé), gli orari e gli eventi stanno nel widget.

## 1.9.2 (30 ottobre 2026) - Sezioni dell'editor più riconoscibili

- **Segnalazione di Danilo**: nel pannello di sinistra dell'editor le sezioni (Titolo, Occhiello, Testo sotto il titolo...)
  e i gruppi dentro di loro (Tipografia, Ombra, Sfondo, Bordo) si distinguevano poco. Ora l'intestazione di ogni sezione ha
  un fondo suo; la sezione aperta ha il bordo e una striscia a sinistra del colore d'accento del pannello, e il nome in
  quel colore. Ogni gruppo è un riquadro con il suo nome in testa, in maiuscoletto. Vale per tutti e quattro gli aspetti.
  Cambia solo il foglio di stile dell'editor (`admin/assets/editor/editor.css`): il sito e i dati non cambiano.

## 1.9.1 (30 ottobre 2026) - Form dentro Newsletter e form

- **Richiesta di Danilo**: nel menu del pannello la voce **Form** non sta più da sola: è in **Newsletter e form**, fra
  Iscritti e liste e Invii dei form. La pagina e i form non cambiano. Solo l'amministratore la vede, come la pagina.

## 1.9.0 (30 ottobre 2026) - A chi arriva l'avviso di un form

- **Segnalazione di Danilo**: creando un form non si poteva scegliere a chi arriva l'email di avviso a ogni compilazione;
  andava sempre all'indirizzo degli avvisi del sito. Ora la scheda del form, riquadro **Dopo l'invio**, ha **Manda
  l'avviso a**: uno o più indirizzi (al massimo cinque), separati da una virgola o uno per riga. Vuoto: l'indirizzo degli
  avvisi del sito, come prima, scritto sotto la casella. Ogni indirizzo riceve la sua email.
- Un indirizzo sbagliato ferma il salvataggio e il pannello dice quale. L'elenco dei form dice a chi va l'avviso.
- Nel widget Modulo dell'editor, il testo d'aiuto dice dove si sceglie. I siti che si aggiornano hanno la colonna nuova
  da soli e, finché non la compilano, continuano come prima.

## 1.8.0 (29 ottobre 2026) - La frase in fondo al sito e il sito ufficiale nella dashboard

- **Richiesta di Danilo**: sotto il piede di ogni pagina una riga piccola, **Un nuovo sito plumeCMS**, con il link al
  sito ufficiale di plumeCMS. Chi installa la cambia o la spegne in **Impostazioni > Sito pubblico**, riquadro
  "La frase in fondo al sito": testo, indirizzo del link (vuoto: niente link), acceso o spento. Il testo è solo testo
  (HTML ed emoji tolti); un indirizzo che non è http o https torna quello ufficiale. Esce anche con i temi.
- **Dashboard**: in cima, sempre e per tutti, la riga "Visita il sito ufficiale **plumeCMS**", con il link al sito
  ufficiale in una scheda nuova.

## 1.7.0 (29 ottobre 2026) - Il sito su misura

- **Richiesta di Danilo**: chi installa plumeCMS scrive che sito vuole e il sito si compone da solo, con foto finte da
  sostituire. Nell'installatore, al passo 4, c'è una carta nuova, **Su misura**: quattro domande (che attività è, fra dieci,
  dove si trova, cosa offre, fino a sei servizi, e quali pagine vuole fra Chi siamo, Servizi, Listino, Galleria,
  Recensioni, Domande frequenti, Blog e Contatti, con "una pagina per ogni servizio" se serve). Ne escono home, pagine,
  menu e testi pensati per quell'attività, il form dei contatti e la mappa della città.
- **Le foto finte**: disegni SVG con i colori del sito, l'icona dell'attività e cosa ritrarre ("La sala", "Un piatto",
  "Lo chef"). Stanno in Media, nella cartella nuova **Da sostituire**: il pulsante **Sostituisci** sotto ognuna carica la
  foto vera e la mette al suo posto in tutte le pagine, articoli, header e footer, poi cancella quella finta. Solo
  l'amministratore. I Primi passi hanno una voce in più per i siti su misura: "Le tue foto al posto di quelle finte".
- **Dalla dashboard**: finché il tipo di sito è in prova, la carta Su misura apre le stesse domande (già compilate con le
  risposte di prima, se il sito è già su misura). Con le risposte nuove il sito si ricompone come negli altri cambi di tipo:
  copia del sito prima, e quello che hai scritto o cambiato resta tuo (anche una pagina in cui hai già messo una foto vera).
- Le emoji nei nomi dei servizi si tolgono (diventano anche il titolo e l'indirizzo di una pagina).
- Sicurezza, per tutti i siti: un'immagine che il server non riesce a riscrivere (per esempio una GIF finta) e che contiene
  codice non entra più in Media, dall'editor o da Sostituisci; prima restava nella cartella delle immagini (dove PHP è spento,
  quindi non si eseguiva). Trovato dalle prove di attacco della 1.7.0 (242 respinti).

## 1.6.4 (29 ottobre 2026) - Due manuali

- **Decisione di Danilo**: con plumeCMS restano solo il manuale d'uso e il manuale dei temi. Il manuale tecnico e i
  documenti per chi sviluppa (`cms.md`, `cms-moduli.md`, `editor-pagine.md`, `sicurezza.md` e gli altri) non stanno più
  nello zip, nel sito di plumeCMS e nella pagina Download. La cartella `docs/` ha i due manuali e le schermate.
- Le pagine del pannello che citavano quei documenti (Informazioni, Temi) ora rimandano ai due manuali.

## 1.6.3 (28 ottobre 2026) - Due inviti affiancati, alti uguali

- Corretto: due widget "Invito all'azione" in due colonne affiancate uscivano di altezza diversa (quello con più testo era più
  alto: la pagina Scarica del sito di plumeCMS, segnalata da Danilo). Ora un Invito che sta da solo nella sua colonna la
  riempie, e le colonne di una riga sono già alte uguali. Nient'altro cambia.

## 1.6.2 (28 ottobre 2026) - L'indirizzo degli aggiornamenti arriva con gli aggiornamenti

- **Decisione di Danilo**: tutte le installazioni chiedono le versioni nuove al sito ufficiale di plumeCMS, e
  nessuno scrive più quell'indirizzo a mano. In Impostazioni > Aggiornamenti il campo "Indirizzo del sito da cui arrivano gli
  aggiornamenti" (nato nella 1.3.1) non c'è più; se un sito ci aveva scritto un indirizzo suo, da questa versione lo ignora.
  L'indirizzo sta nel codice e cambia solo con un aggiornamento.
- Nient'altro cambia nel pannello e nel sito. Prove: `prova-versione-sito.js` riscritta (5 controlli), `prova-versione.js` e
  il sito ufficiale finto valgono per qualunque versione (28 su 28 sulla 1.6.2).

## 1.6.1 (28 ottobre 2026) - Il sito ufficiale cambia indirizzo

- Il sito da cui plumeCMS si scarica, e a cui il pannello chiede "c'è una versione nuova?", diventa
  il sottodominio ufficiale di plumeCMS (prima l'installazione di prova in una cartella). Vale per chi installa da
  zero e per chi in Aggiornamenti ha lasciato il campo vuoto; chi ha scritto un indirizzo suo non cambia niente.
- Nient'altro: nessuna modifica al pannello né al sito.

## 1.6.0 (28 ottobre 2026) - Un riquadro in fondo a ogni articolo

- **Articoli, linguetta "Aggiungi sempre alla fine"** (accanto a Tutti, Pubblicati, Programmati, Bozze, Cestino; solo
  per l'amministratore). Apre una pagina nuova da cui si crea un riquadro che esce **sotto ogni articolo**, anche sotto
  quelli già pubblicati: un invito alla newsletter, un contatto, un libro da consigliare.
- **Il riquadro si compone con l'editor visuale**, come una pagina: qualunque widget, colori, pulsanti. Parte con un
  titolo ("Prima di andare") e un testo da riscrivere. Ha bozza, versioni e anteprima come header e footer: esce sul sito
  quando lo si pubblica con **Pubblica** nell'editor.
- **Acceso e spento**: la pagina del riquadro dice com'è (Non ancora creato, Spento, Acceso), e ha Modifica nell'editor,
  Accendi o Spegni, Vedi sotto l'ultimo articolo, Versioni. Spegni lo toglie dagli articoli senza perdere il lavoro;
  Accendi lo rimette (se è già stato pubblicato una volta). Più sotto, l'anteprima dell'ultimo articolo con il
  riquadro in fondo, anche con le modifiche non ancora pubblicate.
- **Sul sito** il riquadro sta dentro la colonna di lettura, dopo il testo, con ombra, bordo e angoli tondi che seguono
  i colori dello Stile del sito e dei temi. Non esce nelle pagine né nella home.
- **Esporta e importa** delle impostazioni dell'editor portano il riquadro insieme a header e footer (uno solo: chi
  importa aggiorna quello che c'è).
- Header e footer non dà più avvisi con il tipo di modello nuovo.
- Sicurezza: l'anteprima di un header, di un footer o del riquadro in bozza (indirizzo con `?preview=1&header=`,
  `&footer=`, `&fine=`) la vede solo l'amministratore. Prima bastava essere entrati nel pannello, anche da redattore.
- Corretto: con il kit vuoto le pagine Chi sono e Contatti mostravano "Scrivi qui il testo." al posto del testo
  d'esempio (c'era dalla 1.3.0).
- Tolte tre emoji scritte nei file (Newsletter > Flussi, anteprima dell'editor, menu di navigazione): ora sono entità
  HTML, a schermo uguali.
- Manuale d'uso: capitolo 16 nuovo, "Un riquadro in fondo a ogni articolo" (ora i capitoli sono 31). Manuale tecnico:
  capitolo 28. Prove: `prove/prova-fine-articolo.js` (41 controlli), 24 prove di attacco nuove (201 in tutto, tutte
  passate).

## 1.5.0 (28 ottobre 2026) - I social, ogni mattina

Prima stavano nel modulo di un sito, scritti per quel sito. Ora sono del CMS, per qualunque sito.

- **Social**, voce nuova del pannello (amministratore), con quattro linguette: Email del mattino, Calendario, Testi dei
  contenuti, Impostazioni.
- **L'email del mattino "Oggi sul sito <dominio>"**: al giro del mattino del cron, i contenuti che escono quel giorno,
  ognuno con le due immagini per i social (da scaricare), il testo pronto per LinkedIn, Facebook, Instagram, WhatsApp e
  Telegram (e Substack, se acceso) e i pulsanti per condividere. Una volta al giorno. Si vede in anteprima, di
  qualunque giorno, e si manda a mano con "Mandala adesso".
- **Il calendario dei testi social**: un testo per un giorno, con il contenuto a cui porta, l'ancora, i testi per canale
  e le immagini. Ogni mattina arriva "Social di oggi" per i testi di quel giorno e per quelli rimasti indietro; dopo
  l'invio il testo è segnato e non riparte.
- **Il riquadro Social nella scheda di ogni contenuto**: un testo per tutti i canali (le emoji vanno bene), e se serve
  uno diverso per LinkedIn, per Facebook e Instagram, per WhatsApp e Telegram. Il link e gli hashtag li aggiunge il CMS.
- **Le due immagini per i social**, fatte da sole dall'immagine in evidenza: 1200x630 per LinkedIn e Facebook,
  1080x1350 per Instagram.
- **Impostazioni**: canali accesi, hashtag fissi per canale, hashtag per categoria, un link in più nei testi di WhatsApp.
- I colori dei canali nelle email sono leggibili: pulsanti e titoli passano 4,5 a 1 (il blu di Facebook e il verde di
  WhatsApp dei marchi non ci arrivano, e sono un poco più scuri).
- **I dati di prima entrano da soli**: i trafiletti social degli articoli e i testi del pillar del pannello di
  prima diventano i testi per i social e il calendario, con lo stato di invio.
- Manuale d'uso: capitolo 20 nuovo, "I social e l'email del mattino" (ora i capitoli sono 30). Manuale tecnico:
  capitolo 27. Prove: `prove/prova-social.js` (28 controlli), 14 prove di attacco nuove per la pagina Social (177 in tutto, tutte passate).

## 1.4.2 (28 ottobre 2026) - Il manuale d'uso

- **Manuale d'uso** (`docs/manuale-uso.md`, e in PDF): come si fa ogni cosa con plumeCMS, in 29 capitoli. Ogni capitolo
  ha un esempio vero fatto sul sito di prova "Studio Prova", le schermate con i passi numerati, una checklist e i
  problemi più frequenti. Le schermate le fa `tools/manuale-uso-schermate.js`, che esegue gli esempi come una persona:
  se un passo del manuale smette di funzionare, lo script si ferma.
- **Pubblica dalla scheda pubblica anche il testo scritto nell'editor.** Un articolo nuovo scritto nell'editor (Salva
  bozza) e pubblicato dalla scheda usciva senza testo: la bozza dell'editor restava indietro. Ora "Pubblica" su un
  contenuto in bozza pubblica anche l'editor; "Aggiorna" su un contenuto già online lascia stare una bozza in lavorazione.
- Nell'editor, il titolo nuovo di un articolo (Impostazioni) si vede subito nella tela.
- "1 minuto di lettura", non più "1 minuti".
- Menu di navigazione: i campi con lo stile del pannello (uscivano con quello del browser) e la Home una volta sola
  nell'elenco delle pagine.
- Form: la casella dell'etichetta di ogni campo era larga pochi pixel; ora si legge e si scrive.
- Utenti e le altre schede: le caselle della password, dell'email e dei numeri con lo stile del pannello.
- Configurazione email: niente più "testi social" e "report del test" (erano del sito da cui è nato plumeCMS).
- Dashboard: "Il cron del mattino non è mai partito" al posto di "non gira da mai".
- Accenti rimessi in tutto il pannello: può, più, già, perché, così, c'è, è stato (227 righe in 54 file, solo testi).
- Scheda di un articolo, quando non ci sono ancora categorie: dice "Ancora nessuna categoria" invece di un riquadro vuoto.

## 1.4.1 (28 ottobre 2026) - Il pannello nuovo si vede subito

- **Dopo un aggiornamento il pannello si vede con i fogli nuovi.** Il browser tiene CSS e JavaScript del pannello per un
  mese: dopo la 1.4.0 chi aggiornava vedeva ancora i colori della 1.3, e i quattro aspetti in Il mio accesso sembravano
  non cambiare niente (finché non ricaricava con Cmd+Maiusc+R). Ora ogni foglio e script del pannello porta nell'indirizzo
  la data del file (`?v=`): un file nuovo ha un indirizzo nuovo e il browser lo scarica. Il foglio degli aspetti si
  collega da ogni pagina invece di essere importato da `admin.css` ed `editor.css`.
- Prova nuova `prove/prova-file-pannello.js`: un browser con la memoria della 1.3 sceglie i quattro aspetti e li vede cambiare.

## 1.4.0 (28 ottobre 2026) - Il sito si prova, il pannello si sceglie

- **Il pannello ha quattro aspetti, e ognuno sceglie il suo**: Aria (chiaro, bianco e blu, con molto spazio), Bottega
  (carta crema, terracotta e verde salvia), Cosmo (scuro, notte e viola) e Lavagna (scuro, verde ardesia e testo color
  gesso). Si sceglie in **Il mio accesso**, riquadro "Aspetto del pannello": clic su una delle quattro miniature, poi
  "Usa questo aspetto". Vale solo per te: gli altri utenti tengono il loro, il sito non cambia. Dopo l'aggiornamento
  tutti partono da Aria. Seguono l'aspetto tutte le pagine del pannello e l'interfaccia dell'editor (la tela no: mostra
  il sito com'è). Login, password dimenticata e installatore sono sempre Aria.
- I testi del pannello si leggono meglio: in tutti e quattro gli aspetti il contrasto di ogni testo, anche quello piccolo
  e grigio, è almeno 4,5 a 1, misurato su ogni pagina. Il menu ha icone disegnate al posto delle emoji, e il pannello
  usa il carattere Inter servito dal sito stesso.
- **Foto più leggere da sole**: quando carichi una foto (pagina Media, editor, newsletter) il CMS la raddrizza se il
  telefono l'ha scattata di lato, la rimpicciolisce se il lato lungo supera 2560 pixel, toglie i dati nascosti (anche la
  posizione GPS) e prepara accanto una versione WebP, molto più leggera, che il sito manda ai browser che la accettano.
  Gli indirizzi delle foto non cambiano. Le foto già caricate restano come sono. Si spegne, e si cambia il lato
  massimo, nella pagina Media, riquadro "Foto più leggere" (solo l'amministratore).
- Corretto: nella scheda di un articolo, con la scheda Visuale aperta, sotto il testo compariva anche la casella del
  codice (l'attributo `hidden` non nascondeva niente nel pannello): ora si vede solo con la scheda Testo.
- Corretto: nella scheda di un articolo il foglio dell'anteprima delle infografiche cambiava i colori del pannello
  (pulsanti rossi anche con altri colori).
- **Dashboard, "Stai provando il sito ..."** (solo nelle installazioni nuove): le cinque carte dell'installatore e il tipo
  di sito scelto segnato. Un clic su un'altra carta, una conferma ("Il sito diventa Portfolio. Le pagine che hai scritto o
  cambiato restano."), e il sito cambia: prima il pannello fa da solo una copia del sito, poi toglie e rifà solo quello
  che il kit aveva preparato e che nessuno ha toccato (pagine, home, menu, form dei contatti, articoli d'esempio, disegni).
  Il riquadro dice in parole semplici cosa è rimasto com'era. **Definitivo**: il riquadro sparisce e il tipo di sito non
  si cambia più, nemmeno con una richiesta fatta a mano. Un sito che si aggiorna non vede niente.
- **Dashboard, Primi passi** (solo nelle installazioni nuove): sei cose da fare che si spuntano da sole guardando lo stato
  vero del sito: logo, colori, email che partono (con il pulsante "Manda un'email di prova" all'indirizzo
  dell'amministratore), cron attivo, la prima pagina o il primo articolo, il tipo di sito definitivo. Ogni voce porta dove
  si fa la cosa; quando sono tutte fatte, "Tutto fatto: nascondi".
- **Icona del sito di partenza**: una piuma bianca su un quadrato grafite, nella scheda del browser e a `/favicon.ico`
  (prima un'installazione nuova rispondeva 404). L'icona scelta in Stile del sito, Identità, continua a vincere. Vale anche
  per i siti che si aggiornano e non hanno un'icona loro, e con il CMS in una cartella.
- **Riquadro con icona, Riquadro con immagine, Pulsante fisso**: "Posizione dell'icona", "Posizione dell'immagine" e
  "Angolo" si perdevano al salvataggio (avevano lo stesso nome di "Posizione" della scheda Avanzate); ora restano. E
  l'allineamento scelto vale anche per il testo dei riquadri (prima restava sempre centrato). Le pagine fatte con i valori
  di partenza non cambiano di un pixel.
- **Impostazioni, Log cron, riscritta**: cosa fa il cron di plumeCMS (il giro del mattino e quello della newsletter), le due
  righe da mettere nel cron dell'hosting con il percorso vero dell'installazione, quando è andato l'ultimo giro e cosa ha
  fatto, e **Esegui adesso** per chi il cron non l'ha ancora impostato. Via le istruzioni rimaste dal sito di prima
  (prove di connessione e di pubblicazione che in plumeCMS non esistono), e gli altri resti di quel sito nel pannello.
- **Impostazioni, Controlla il server** (anche da Informazioni): con un clic il pannello prova davvero, dal server dove
  gira, PHP ed estensioni, il database, HTTPS dell'indirizzo del sito, il cron, l'invio delle email, il sito degli
  aggiornamenti, le cartelle in cui scrive e le protezioni del `.htaccess` (chiede al sito stesso i file vietati). Verde,
  giallo o rosso, con cosa fare scritto per chi non è tecnico.
- Corretto il testo dell'email di prova di Impostazioni, Configurazione email (mostrava un pezzo di codice).

## 1.3.1 (28 ottobre 2026) - Il sito degli aggiornamenti si sceglie

- **Aggiornamenti, "Indirizzo del sito da cui arrivano gli aggiornamenti"**: il sito a cui il pannello chiede se c'è una
  versione nuova non è più scritto nel codice. Si scrive in Impostazioni, Aggiornamenti (solo indirizzi https); vuoto torna
  a quello di partenza. Chi lo fissa nel `config.local.php` (`CMS_AGGIORNAMENTI_URL`) vince, e la pagina lo dice.

## 1.3.0 (28 ottobre 2026) - Si parte con un sito vero

- **Installazione, "Che sito vuoi fare?"**: all'ultimo passo si sceglie Vuoto (il sito di sempre), Personale, Attività,
  Blog o Portfolio. Il CMS parte con la home, le pagine principali e il menu dell'header già fatti con l'editor, e testi
  d'esempio brevi che dicono cosa scriverci. Dove servono immagini ci sono disegni astratti, da sostituire con le tue foto
  dalla libreria. Funziona anche con il CMS in una cartella. Se non si sceglie niente, resta Vuoto.
- **Editor, linguetta Sezioni**: 30 sezioni già impaginate in nove gruppi (apertura, servizi, chi siamo, numeri,
  testimonianze, prezzi, domande frequenti, contatti, invito all'azione), con un'anteprima piccola. Un clic la mette sotto
  la sezione selezionata, oppure la trascini nel punto che vuoi. Una volta dentro è una sezione normale: cambi testi,
  colori e widget come sempre. Seguono i colori del sito e dei temi, chiari e scuri.
- **Aggiornamenti, "C'è una versione nuova"**: una volta al giorno il pannello chiede al sito di plumeCMS qual è l'ultima
  versione. Se è più nuova, lo dice nella dashboard e in Aggiornamenti; con **Scarica e prepara** lo zip arriva da solo,
  controllato (HTTPS, dimensione e impronta sha256), nella lista dei pacchetti, dove premi Applica ora come sempre. Si spegne
  dalla stessa pagina. Senza rete il pannello funziona come prima.
- **Impostazioni, Copia del sito**: "Prepara la copia" mette in uno zip database, immagini e file caricati, temi e moduli
  (la password del database no); poi la scarichi. "Ripristina" rimette tutto da una copia, caricata o già sul server, dopo
  averne fatta una del sito di adesso. Per i siti con un limite di caricamento basso, la copia si mette nella cartella
  `aggiornamenti/copie/` con il gestore dei file e si ripristina dall'elenco. Da una copia di un altro sito i file con
  codice PHP non entrano.
- Gli ultimi testi d'esempio pensati per il primo sito, nei widget Testimonianza, Carosello di testimonianze, Citazione,
  Titolo animato, Invito libero e Tabella prezzi, ora sono neutri.
- **Per chi fa siti con plumeCMS**: `api/versione.php?serie=<serie>` dice versione, nome, sha256 e dimensione dell'ultimo
  file di una serie del download manager.

## 1.2.8 (27 ottobre 2026) - Software libero, di tutti

- **Licenza**: plumeCMS è software libero con la GNU GPL, versione 3 o successiva. Il testo è nel file `LICENSE` e la
  pagina Informazioni del pannello lo dice.
- **Niente più cose di un sito solo**: plumeCMS nasce dal pannello di un sito, e se ne portava dietro dei pezzi.
  Ora sono fuori dal prodotto:
  - i moduli ebook e Laser Coaching (motore, pagina Contatti del pannello, pagine di conferma e di download);
  - l'invito finale con le offerte di quel sito nella scheda articolo, e il box del test sul burnout negli articoli;
  - i testi d'esempio dei widget (Apertura, Frase, Schede, Numeri, Invito, Riquadro in evidenza, Listino, Pulsanti):
    ora sono neutri, e i siti che usavano quelli di partenza li vedono cambiare;
  - il nome del mittente delle email di partenza, ora il nome del sito; "Glossario PNL", ora "Glossario"
    (impostazione `glossario_titolo`); il tipo "Coaching" nei dati strutturati dei servizi;
  - gli aforismi come tipo fisso: SEO e widget Griglia elencano da soli i tipi di contenuto dei moduli.
- Per chi scrive moduli: filtri `moduli_disponibili`, `modulo_html`, `pagina_moduli` ed evento `sito_percorso`, per
  portare nel proprio modulo i moduli da compilare e le pagine che il nucleo non ha più (manuale tecnico, 15.4).
- **Correzioni**: in un sito installato nella radice il captcha di newsletter e form chiedeva la sfida a un indirizzo
  sbagliato; nel pannello la scheda articolo non è più ingrandita dal vecchio foglio delle infografiche.
- **Installazione di notte**: l'installatore pubblicava le pagine di partenza "oggi alle 6:00"; chi installava fra mezzanotte
  e le sei trovava il sito vuoto (pagina non trovata) fino al mattino. Ora escono subito.
- **Pubblica vuol dire adesso**: un articolo o una pagina nuova parte con l'ora di adesso, non più con le 6:00 di oggi
  (prima, di notte, "Pubblica" lo programmava per il mattino). Per programmarlo si cambiano data e ora, come sempre.
- Nella pagina Newsletter il percorso del cron è quello vero della tua installazione.

## 1.2.7 (27 ottobre 2026) - Il margine delle aperture

- **Apertura**: Centrata, Copertina, Rivista e Scheda ritrovano il loro margine interno. Nella 1.2.6 una regola del
  foglio del sito lo azzerava: nella Copertina testo e pulsanti toccavano il bordo del riquadro.
- Le altre sette disposizioni non cambiano.

## 1.2.6 (27 ottobre 2026) - Undici aperture

- **Apertura (hero), tendina Disposizione**: oltre alla classica, dieci disposizioni nuove. Centrata, Copertina (foto a
  tutto sfondo), Divisa a metà, Rivista, Scheda (ritratto rotondo), Minimale (solo parole), Mosaico, Inclinata, Banner
  (fascia bassa per le pagine interne), Diagonale. Stessi campi per tutte: cambiando disposizione i testi restano.
- Tutte seguono i colori e i caratteri del sito e dei temi, chiari e scuri, e si leggono al telefono.
- La classica è identica al pixel alla 1.2.5: i siti che ci sono non cambiano.
- Per chi scrive widget: `editor_registra_asset()` accetta più file CSS o JS in un elenco.

## 1.2.5 (27 ottobre 2026) - Sempre l'ultima versione

- **Download, serie**: un file con la versione nel nome (`guida-1.2.pdf`) entra in una serie. `/scarica/guida-ultima/`
  porta sempre alla versione più alta caricata, e nelle pagine `{versione:guida-ultima}` diventa il suo numero (anche nel
  titolo della scheda). Per pubblicare una versione nuova basta caricare il file nuovo: link, pulsanti e titoli la seguono.
- Il widget Download offre le serie ("Sempre l'ultima") e `{versione}` nei titoli; la pagina Download mostra l'indirizzo
  "sempre l'ultima versione" da copiare.
- **Temi con PHP**: il messaggio di Editor > Temi dice i passi esatti; il riquadro di Sicurezza si chiama "Finestra di un'ora
  per i file PHP (pacchetti e temi)" e spiega che serve anche per i temi.
- Il sito di plumeCMS usa le serie: le sue pagine non vanno più ricostruite a ogni versione del CMS.

## 1.2.4 (27 ottobre 2026) - Download manager

- **Pannello, voce Download** (sotto Media, solo amministratore): i file che il sito offre da scaricare. Carichi un file
  con titolo, descrizione e versione; con **Sostituisci** metti la versione nuova allo stesso indirizzo; vedi quante
  volte è stato scaricato e quando l'ultima; copi l'indirizzo con un clic; elimini.
- **Widget Download** (gruppo "Dal sito"): i file scelti, o gli ultimi caricati, con icona del tipo, titolo,
  descrizione, tipo e peso, versione, data, quante volte è stato scaricato e il pulsante. A elenco o a schede.
- Tipi ammessi: pdf, zip, epub, docx, xlsx, pptx, odt, ods, mp3, txt, csv. Il contenuto si controlla: un file con il nome
  sbagliato non entra.
- Il conteggio è delle persone: i robot dei motori di ricerca e i programmi automatici non contano.
- Ogni file si scarica da `/scarica/<nome>/`, come nella 1.2.3.

## 1.2.3 (27 ottobre 2026) - Il sito di plumeCMS e i manuali in PDF

- **Manuali in PDF**: `tools/manuali-pdf.js` stampa il manuale tecnico e quello dei temi, con copertina, indice
  cliccabile e numeri di pagina.
- **File da scaricare**: gli zip e i PDF in `uploads/scaricabili/` si aprono da `/scarica/<nome>/` (il `.htaccess`
  vieta gli zip dal web, quindi passano da PHP).
- **Pacchetti che portano un sito**: voci nuove del manifest `pagine` (pagine dell'editor), `editor` (stile, header,
  footer, menu nel formato di Esporta) e `impostazioni` (nome e descrizioni del sito). Con l'azione
  `sito-pagine-e-stile`, che fa rifiutare il pacchetto ai motori più vecchi.
- **Il sito di plumeCMS**, fatto con plumeCMS: `sito-plumecms/costruisci.py` scrive il pacchetto.
- Widget Menu di navigazione: si può scegliere "quello in posizione: ...", qualunque sia l'id del menu.
- Correzioni:
  - nell'editor il pannello **Revisioni** non si chiudeva mai e toglieva 380 pixel alla tela;
  - lo sfondo **Colore** di una sezione non funzionava con i colori globali;
  - il pannello si presentava come "DF Pannello": ora "plumeCMS".

## 1.2.2 (27 ottobre 2026) - Velo ed effetti sulle foto

- **Apertura (hero)** e **Presentazione**: nella scheda Stile c'è la sezione nuova **Foto**.
  - **Trattamento della foto**: velo colorato sul bianco e nero (com'era), solo bianco e nero, oppure foto naturale.
  - **Colori del velo** (tre nell'Apertura, due nella Presentazione), anche presi dai colori globali, e
    **intensità del velo** da 0 a 100%.
  - **Effetto animato**, cinque a scelta: zoom lento, bagliore che attraversa, cornice luminosa che gira, alone che
    pulsa, scintille che salgono. Ognuno con due colori e la velocità (lenta, normale, veloce). Chi ha chiesto al
    proprio sistema meno movimento vede la foto ferma.
- **Apertura**: interruttore **Mostra l'onda sopra la foto** (scheda Contenuto) per tenere o togliere il riquadro
  con le barre che ondeggiano.
- Le pagine già fatte non cambiano: con i valori di partenza le foto sono identiche al pixel a quelle di prima.
- Un tema può dare i suoi colori al velo e agli effetti con le variabili `--velo-*` e `--fx-*` (`docs/manuale-temi.md`).

## 1.2.1 (27 ottobre 2026) - I due manuali

Solo documentazione: il codice è quello della 1.2.0.

- **Manuale tecnico** (`docs/manuale-tecnico.md`): tutto il CMS pezzo per pezzo, scritto leggendo il codice.
  Installazione, configurazione e costanti, percorso di una richiesta, cartelle e base URL, database e tabelle,
  pannello e ruoli, contenuti, editor (albero, limiti, controlli, schede, i 79 widget, come se ne scrive uno nuovo),
  Stile del sito, header, footer e menu, temi, versioni, media, form, popup, newsletter, posta, SEO e AEO, moduli con
  l'elenco completo di filtri ed eventi, sicurezza, aggiornamenti, cron, `.htaccess` e Nginx, log, strumenti e prove,
  risoluzione dei problemi, riferimento delle funzioni. In appendice, i punti in cui i documenti più vecchi non
  corrispondono più al codice.
- **Manuale dei temi** (`docs/manuale-temi.md`): come si costruisce un tema da zero, file per file, con un tema
  d'esempio completo (Lavagna) provato su un plumeCMS vero.
- Nello zip entrano anche `docs/cms-moduli.md` e `docs/versioni.md`, che prima restavano fuori.

## 1.2.0 (27 ottobre 2026) - I temi

- **Editor > Temi**, pagina nuova (solo amministratore): un tema cambia l'aspetto intero del sito in un colpo solo,
  cioè colori, caratteri, pulsanti, sfondo, header, footer e colori delle infografiche. Pagine, articoli, menu e immagini
  non cambiano. **Anteprima** apre il sito con il tema solo per te; **Attiva** chiede conferma e spiega cosa cambia; lo
  stile di prima resta nelle Versioni e gli header e footer di prima restano in Header e footer.
- Tre temi di partenza: **Cosmo** (l'aspetto di sempre: attivarlo lascia il sito identico), **Aria** (chiaro, un solo
  blu) e **Bottega** (carta crema, titoli con le grazie, terracotta e salvia).
- Un tema può contenere PHP, come in WordPress (filtri, eventi, pagine ridisegnate). Il pannello non lo esegue mai; se
  il PHP del tema sbaglia, il tema si segna come guasto e il sito torna da solo all'aspetto di base.
- **Carica un tema** da zip, **Scarica** un tema, **Scarica l'aspetto di adesso come tema**, **Elimina**. Un tema con PHP
  si carica solo firmato con la chiave del sito o con la finestra di un'ora aperta in Sicurezza. Nella cartella `temi/`
  il CMS scrive da solo un `.htaccess` che dal web non esegue niente.
- Le infografiche prendono i colori del tema attivo; i colori scelti a mano su un'infografica restano. "Temi delle
  infografiche" si chiama ora **Colori delle infografiche**, e Carta "segue il tema del sito".
- Lo Stile del sito arriva dappertutto: i gradienti dei pulsanti, le sfumature, i vetri e il riquadro CTA seguono i
  colori globali (prima restavano viola e ciano). Con i colori di partenza il sito è identico al pixel.
- Correzione: con uno sfondo chiaro nello Stile del sito il testo degli articoli era quasi invisibile; ora segue il
  colore del testo.

## 1.1.9 (27 ottobre 2026) - "Vedi sito" e la cartella che tornava alla radice

- Fino alla 1.1.6 la cartella del CMS (`/test/`) veniva rimandata alla radice del dominio con un 301, cioè un rimando
  permanente: il browser lo ricorda e continua a farlo anche dopo l'aggiornamento, senza più chiedere al server. Il
  rimando che resta (cartella del solo pannello, con il sito nella radice) ora è un 302 con `no-store`, che il
  browser non conserva. Chi ha visto la 1.1.6 deve svuotare una volta la cache del browser.
- "Vedi sito" nel menu del pannello apre l'indirizzo del sito scritto in configurazione, invece della cartella sopra il
  pannello.

## 1.1.8 (27 ottobre 2026) - I file dello zip leggibili dal server web

- Lo zip del prodotto salvava ogni file con permessi 0600. Estratto sul server, le pagine PHP funzionavano (girano con
  l'utente del sito) ma il server web non poteva leggere fogli di stile, script e immagini e rispondeva 403: installatore e
  pannello senza grafica e con i pulsanti fermi. Ora i file escono 0644 e le cartelle 0755.

## 1.1.7 (26 ottobre 2026) - Installare in una cartella

- L'installatore accettava come indirizzo del sito solo il dominio (`https://esempio.it`): installando in una cartella
  (`https://esempio.it/test`) l'indirizzo con la cartella veniva rifiutato. Ora la propone già, la accetta e scrive
  la cartella nel `config.local.php` (`CMS_BASE`), così il CMS non deve indovinarla.
- Gli `.htaccess` dichiarano il tipo di fogli di stile, script, SVG e caratteri: alcuni server li mandano senza tipo
  e il browser, con `nosniff`, li scarta, lasciando il pannello senza grafica.

## 1.1.6 (26 ottobre 2026) - Pagina Aggiornamenti pulita

- Il riquadro "Diagnosi articoli" nella pagina Aggiornamenti compare solo dove c'è il modulo che la contiene: su
  un'installazione nuova non c'era la pagina e il link portava a un errore.

## 1.1.5 (26 ottobre 2026) - Il pannello senza grafica con un indirizzo "sporco"

- Con un pezzo in più dopo il nome del file (per esempio `/admin/index.php/`) il pannello si apriva ma cercava fogli
  di stile e script nel posto sbagliato e appariva senza grafica. Ora ogni pagina del pannello torna da sola
  all'indirizzo pulito, con la stessa query.

## 1.1.4 (26 ottobre 2026) - La pagina SEO e AEO su PHP con short_open_tag

- La pagina SEO e AEO dava errore 500 sui server con `short_open_tag` acceso, che è il valore predefinito di PHP
  (anche sugli hosting veri). L'esempio del file BingSiteAuth.xml nel segnaposto cominciava con `<?xml` e PHP lo leggeva
  come inizio di codice. Ora l'esempio è scritto con le entità.
- `tools/pacchetto.py` e `tools/cms-pacchetto.py` controllano la sintassi di ogni file PHP con `short_open_tag` acceso
  e rifiutano il pacchetto se c'è un errore.
- Provato su PHP 8.4.27: tutte le pagine del pannello e le pagine pubbliche principali, senza errori.

## 1.1.3 (26 ottobre 2026) - Sicurezza, quarta passata

Le tre basse del terzo attacco:
- Login: utente inesistente e password sbagliata rispondono nello stesso tempo. L'hash finto ha lo stesso algoritmo e lo
  stesso costo degli account veri (argon2id 64 MB, 4 passate, o bcrypt 12 dove argon2id manca), calcolato una volta e
  conservato nell'impostazione `sicurezza_hash_finto`.
- Blocco per nome utente: 20 tentativi sbagliati in 15 minuti, da qualunque IP, bloccano il nome per 15 minuti (poi
  raddoppia), con un'email all'amministratore. Durante il blocco entra lo stesso, con la password giusta, chi arriva da
  un IP che ha gia fatto accessi riusciti con quell'utente e non e mai stato bloccato; resta la riga "Accesso durante un
  blocco (IP di casa)" nel registro. Da un IP estraneo password giusta e sbagliata rispondono uguale. Il blocco per IP
  resta com'era (5 tentativi, poi raddoppia).
- Installatore: la password dell'amministratore passa da `sicurezza_password_errore()` come nel pannello (12 caratteri,
  non comune, diversa da nome ed email, niente sequenze). Le funzioni delle password stanno in
  `includes/sicurezza-password.php`, senza database.
- `docs/sicurezza.md`: le regole dei blocchi, e perche i campi `~b64~` e il controllo dell'origine restano come sono.
- `tools/sicurezza-prova.js`: 11 prove nuove (blocchi per nome utente con IP simulati, tempi del login, installatore).

## 1.1.2 (26 ottobre 2026) - Sicurezza, terza passata

- Ruoli applicati lato server con un elenco chiuso: il redattore gestisce solo articoli, pagine (e i tipi di contenuto dei
  moduli), media, categorie e tag; newsletter, form, popup, menu, header e footer, Stile, temi, widget, impostazioni
  dell'editor e le versioni di stile, modelli e menu sono dell'amministratore. Il menu e la dashboard seguono le stesse regole.
  In `modelli.php` pubblica e predefinito rispettano anche "Chi pubblica".
- Nessun file PHP dei moduli si chiama direttamente dal web (`.htaccess`, Nginx); gli script di manutenzione dei moduli
  chiedono l'amministratore, e quelli che scrivono partono solo con POST e CSRF.
- CSV senza formule: le celle che cominciano con = + - @, tab o a capo prendono un apice (`sicurezza_csv_cella`), in tutti
  gli export del nucleo e del modulo.
- Login e password dimenticata non mostrano piu dettagli del database a video (vanno nel log).
- CSP del pannello solo a nonce, senza hash ricavati dall'output; le installazioni nuove partono con la CSP applicata su
  sito e pannello.
- Test del burnout (modulo): il report parte solo per un test fatto nella stessa sessione, una volta, con limiti per IP e per email.
- `tools/sicurezza-prova.js`: giro di tutti i file PHP del pannello, delle API e dei moduli da anonimo e da redattore.

## 1.1.1 (26 ottobre 2026) - Sicurezza, seconda passata

Correzioni trovate dal collaudo di attacco sul prodotto pulito:
- Newsletter: la firma dei link copre anche l'indirizzo di destinazione (niente rimando aperto da `api/nl.php`); i link
  gia spediti portano solo dentro il sito.
- Cron: `cron-daily.php` (come `cron-newsletter.php`) gira solo da riga di comando, o via web con `CMS_CRON_TOKEN`;
  negato anche dal `.htaccess` e dalla regola Nginx.
- Immagini caricate sempre nella cartella del CMS (`cms_uploads_dir()`/`cms_uploads_url()`): sul prodotto pulito finivano
  fuori dalla radice web e la protezione era sulla cartella sbagliata. Ricodifica anche per le immagini della newsletter.
- Ritorni `torna` del pannello solo interni.
- Pannello senza gestori in linea (attributi `data-*` e `admin/assets/pannello.js`): la CSP non ripiega piu su
  `'unsafe-inline'`, salvo tre pagine vecchie del modulo dichiarate con il filtro `csp_pannello_inline`.
- Chiamate in uscita senza curl rifiutate (niente DNS rebinding).
- Pacchetti: file eseguibili nella radice (`root/`) solo con firma o nella finestra di un'ora aperta con la password;
  `tools/pacchetto.py --rifirma`.
- Password dimenticata: limite per email e per IP a parte dal login (nessuno chiude fuori il proprietario).

## 1.1.0 (26 ottobre 2026) - Sicurezza

- **Autenticazione**: hash argon2id (o bcrypt costo 12) con migrazione trasparente al primo login; requisiti della
  password (12 caratteri, diversa dal nome/email, non tra le più comuni); limite ai tentativi di login per IP e per
  utente con blocco crescente e avviso email; registro degli accessi (riusciti, falliti, blocchi) con IP e browser.
- **Secondo fattore TOTP** fatto in casa (QR in SVG generato dal server, otto codici di recupero, obbligatorio
  opzionale per gli amministratori). Nasce spento, si attiva da "Il mio accesso".
- **Sessione**: id rigenerato al login (niente session fixation), cookie HttpOnly/Secure/SameSite, scadenza assoluta
  e per inattività, "esci da tutti i dispositivi", il cambio password chiude le altre sessioni.
- **Password dimenticata** con token firmato monouso via email (30 minuti, senza rivelare se l'utente esiste).
- **Lista IP consentiti** per il pannello (opzionale, nasce spenta).
- **Intestazioni di sicurezza** su ogni risposta (nosniff, Referrer-Policy, X-Frame-Options, Permissions-Policy,
  niente X-Powered-By) e **Content-Security-Policy a nonce** sul sito e sul pannello, con modalità "solo rapporto"
  (endpoint api/csp.php) prima di "applica"; le sorgenti dei tag di analisi entrano solo se attivi nella voce SEO;
  HSTS su https e COOP.
- **Contenuti dell'editor**: sanificatore del testo ricco su parser DOM (niente script, on*, javascript:, data: nei
  link); widget HTML e codice head/body solo amministratore (per i ruoli inferiori diventano testo pulito); CSS
  personalizzato confinato a .ed-ID, senza import/expression/behavior/url() esterni; Attributi su lista stretta.
- **Caricamenti**: controllo del tipo reale e nuova codifica delle immagini; SVG sanificato e servito in sandbox;
  nomi con suffisso casuale.
- **Pacchetti di aggiornamento**: controllo zip slip, dimensione massima, firma HMAC opzionale (tools/pacchetto.py
  --firma); applicazione registrata nel log di sicurezza.
- **Chiamate in uscita** con allowlist di host e blocco degli indirizzi privati (niente SSRF); redirect solo interni;
  LIKE con escape dei jolly nella ricerca; cron-log svuotato solo in POST.
- **Pagina Sicurezza** nel pannello (gruppo Impostazioni): checklist dello stato, impostazioni, registro con filtri,
  sessioni per utente, rapporti CSP. Prove di attacco in tools/sicurezza-prova.js. Documento: docs/sicurezza.md.
- **.htaccess del CMS rifatto**: nega includes, logs, aggiornamenti, sql, docs, tools, test, VERSIONE, *.md; PHP
  spento in uploads/ con SVG in sandbox; esempi Apache e Nginx aggiornati.

## 1.0.0 (26 ottobre 2026)

- Prima versione del CMS come prodotto: nucleo generico (articoli, pagine, editor a sezioni e widget, header e footer come modelli, menu, Stile del sito, SEO e AEO, newsletter con flussi, form, popup, utenti, pacchetti di aggiornamento) separato dal modulo del sito di partenza.
- Installatore da browser in install/: requisiti, database con prefisso a scelta, dati del sito e amministratore, contenuti di partenza.
- Moduli in moduli/<nome>/modulo.php: tipi di contenuto, voci di menu, pagine del pannello, tabelle, passi del cron, widget, filtri ed eventi.
- Il CMS gira nella radice del dominio o in una sottocartella (cms_base()), con le immagini in uploads/.
- Pagina Informazioni nel pannello: versione, moduli, stato del server, tabelle, widget.
- Pacchetto del prodotto e pacchetto di aggiornamento da tools/cms-pacchetto.py.
