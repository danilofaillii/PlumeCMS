# Prove

## prova-install.js

Installa plumeCMS da zero con il browser (Playwright) e controlla sito e pannello.

1. Costruisci lo zip: `python3 tools/cms-pacchetto.py`.
2. Estrailo in una cartella vuota e avvia un server PHP lì, per esempio
   `php -S 127.0.0.1:8099` (il server integrato non legge gli `.htaccess`: per provare anche i divieti
   serve un router che li emuli, oppure Apache vero).
3. Crea un database vuoto e un utente che può usarlo.
4. Lancia:
   `DBPASS=<password del database> node prove/prova-install.js http://127.0.0.1:8099 <cartella-schermate> <prefisso-schermate> <nome-database> [sottocartella]`
   La prova usa l'utente del database `danilo` e l'host `127.0.0.1:3308`, quelli dell'ambiente in cui è nata:
   cambiali in testa al file per il tuo ambiente. La password dell'amministratore che crea è `Collaudo-Officina-2026`.
5. Atteso (1.4.0): 37 su 37, in radice e in cartella (base `http://127.0.0.1:<porta>/test` con `CMS_CARTELLA=/test`), anche
   l'icona di partenza a `/favicon.ico` e nel `<link rel="icon">`. Fino alla 1.3.1 l'unico KO era il 404 della favicon.

## prova-newsletter-difetti.js

I difetti della newsletter corretti nella 2.0.0, con un controllo (o più) per punto: doppia conferma dei form (solo la lista
del form, email che dice per cosa, aggancio `newsletter_conferma_esito()`), flusso "Compila un form" che parte alla
conferma, registro di tutte le email con il limite orario e giornaliero, From, Return-Path e testo semplice anche con
`mail()`, Cancella dati completo con la lista di soppressione, importazione (fonte, consenso, usciti, flussi solo con la
spunta), rimbalzi (550 e tre 451 di fila), errore "troppe richieste" del form, pulizia del cron.

1. Un CMS installato con il kit Attività (`prove/prova-kit.js ... attivita ...`): la pagina Contatti ha il form.
2. Il server di posta finto con i rimbalzi: `python3 -I prove/smtp-finto.py <porta smtp> <cartella posta> rimbalzi`
   (rifiuta con 550 gli indirizzi con "rimbalza" e con 451 quelli con "rinvia").
3. `node prove/prova-newsletter-difetti.js <base> <utente> <password> <porta smtp> <cartella posta> <cartella del CMS>`.
   Usa `prove/newsletter-cli.php` (query e giri da riga di comando) e, per `mail()`, `prove/sendmail-finto.py` come
   `sendmail_path`. Lascia dati di prova: va su un sito da buttare.
4. Atteso (2.0.0): 37 su 37. Sullo stesso sito con il codice della 1.10.0: 7 su 37 (i 30 KO sono i difetti).

## prova-segmenti.js

I segmenti della 2.10.0 (fase 3 del piano Brevo): motore delle condizioni, pagina Segmenti, Aggiungi filtro, viste, lista da
un segmento, esportazione, bivi dei flussi.

1. Un CMS installato (anche nuovo, senza kit); il sito si riempie da solo con 5000 contatti finti `@seg-prova.it`
   (`php prove/segmenti-cli.php <cartella CMS> semina`), eventi, form e un flusso: va su un sito da buttare.
2. `node prove/prova-segmenti.js <base> <utente> <password> <cartella del CMS> [cartella schermate]` (`SEMINA=0` per non
   rifare i contatti). Ogni condizione si confronta con una query scritta a mano (`segmenti-cli.php confronta`), i bivi dei
   flussi con il codice della 2.9.0 copiato (`segmenti-cli.php flussi`); per un sito aggiornato, `segmenti-cli.php bivi`
   prima e dopo l'aggiornamento dà due JSON da confrontare.
3. Atteso (2.10.0): tutto OK, ogni conteggio sotto un secondo.

## prova-campagna-riepilogo.js

Le campagne a riepilogo della 2.11.0 (fase 4 del piano Brevo), con la pagina di disiscrizione e il centro preferenze.

1. Un CMS installato (anche nuovo, senza kit) e il server di posta finto: `python3 -I prove/smtp-finto.py <porta> <cartella> &`.
   I dati della prova (`@cr-prova.it`, liste e campagne "CR ") li mette e li toglie `prove/campagne-cli.php` (`semina`,
   `pulisci`): va su un sito da buttare.
2. `node prove/prova-campagna-riepilogo.js <base> <utente> <password> <porta smtp> <cartella posta> <cartella del CMS> [cartella foto]`.
   Il tempo che passa (ora programmata, secondo lotto) si simula spostando le date nel database.
3. Atteso (2.11.0): 99 su 99, in radice e in cartella.

## prova-campagne-vecchie.js

Le campagne fatte con la 2.10.0, dopo l'aggiornamento alla 2.11.0: stesso HTML al byte e stesso oggetto, aperte e mandate.

1. Sul sito 2.10.0: `php prove/campagne-cli.php <cartella> semina_vecchie`, poi `php prove/campagne-cli.php <cartella> impronte > prima.json`.
2. Aggiornamento alla 2.11.0 dal pannello (`prove/prova-aggiornamento.js`), server di posta finto acceso.
3. `node prove/prova-campagne-vecchie.js <base> <utente> <password> <porta smtp> <cartella posta> <cartella del CMS> prima.json`.
4. Atteso: tutto OK (nove email uguali al byte a quelle che dava la 2.10.0).

## prova-editor-email.js

L'editor delle email a blocchi della 2.12.0 (fase 5 del piano Brevo), con i modelli, la galleria e le sezioni salvate.

1. Un CMS installato e il server di posta finto: `python3 -I prove/smtp-finto.py <porta> <cartella> &`. I dati della prova
   ("EE ...", `@ee-prova.it`, e quelli "CR ..." di `campagne-cli.php semina`) li mette e li toglie `prove/editor-email-cli.php`
   (`pulisci`): va su un sito da buttare.
2. `node prove/prova-editor-email.js <base> <utente> <password> <porta smtp> <cartella posta> <cartella del CMS> [cartella foto]`.
   Con la cartella foto: le schermate dell'editor e le foto dell'email arrivata a 600 e 390 px (`email-600.png`,
   `email-390.png`), da guardare a occhio. La miniatura di YouTube del blocco video senza rete esterna non si carica (si vede
   il testo alternativo).
3. Atteso (2.12.0): tutto OK, in radice e in cartella, su un sito nuovo e su uno aggiornato dalla 2.11.0.

## prova-ab.js

Il test A/B delle campagne della 2.13.0 (fase 6 del piano Brevo), con il tempo spostato.

1. Un CMS installato e il server di posta finto: `python3 -I prove/smtp-finto.py <porta> <cartella> &`. I dati della prova
   (42 contatti `ab..@cr-prova.it` nella lista "CR AB", campagne "CR AB ...") li mette e li toglie `prove/campagne-cli.php`
   (`semina_ab`, `pulisci`); la fine del test si fa arrivare con `campagne-cli.php ab_indietro <campagna> <secondi>`, i giri del
   cron con `campagne-cli.php giro` (due lanciati insieme per il resto partito una volta sola). Va su un sito da buttare.
2. `node prove/prova-ab.js <base> <utente> <password> <porta smtp> <cartella posta> <cartella del CMS> [cartella foto]`.
3. Atteso (2.13.0): tutto OK, in radice e in cartella, su un sito nuovo e su uno aggiornato dalla 2.12.0.

## prova-report.js

Il report delle campagne, le statistiche e l'orario migliore della 2.14.0 (fase 7 del piano Brevo), con eventi contati a mano
(scritti in cima al file) e il tempo spostato.

1. Un CMS installato e il server di posta finto **con i rimbalzi**: `python3 -I prove/smtp-finto.py <porta> <cartella> rimbalzi &`.
   I dati della prova (contatti `@rp-prova.it`, liste, campagne e segmenti "RP ...") li mette e li toglie `prove/report-cli.php`
   (`semina`, `semina_orario`, `semina_ab`, `pulisci`); `semina_grande 20000` mette i 20000 destinatari per i tempi e
   `pulisci_grande` li toglie alla fine (le prove dopo, come Contatti a pagine e il limite orario, non li devono vedere).
   Va su un sito da buttare.
2. `node prove/prova-report.js <base> <utente> <password> <porta smtp> <cartella posta> <cartella del CMS> [cartella foto]`.
3. Atteso (2.14.0): tutto OK, in radice e in cartella, su un sito nuovo e su uno aggiornato dalla 2.13.0.
4. Le campagne di prima: sul sito 2.13.0 `report-cli.php semina`, tre `giro`, `eventi_vecchi`, poi
   `report-cli.php conta_vecchie > prima.json`; dopo l'aggiornamento lo stesso comando deve dare lo stesso file.

## tools/sicurezza-prova.js



Le prove di attacco: ogni OK è un attacco respinto (445 nella 2.28.0, con le 12 nuove del gruppo 43 sulle pagine per zona; 433 nella 2.27.0, con le 13 nuove del gruppo 42 sulle sedi; 420 nella 2.25.0 su un sito appena installato, radice e cartella `/test`, con le 9
nuove del gruppo 26b su Scorri di lato; dalla 2.25.0 la prova dell'immagine caricata (gruppo 14) chiede l'indirizzo dalla radice del
server, perché nei siti in cartella l'indirizzo dato dai Media ha già la cartella; 238 nella 1.10.0 su un sito Attività, con le 5 nuove del gruppo 26 sui
widget nuovi; 233 nella 1.9.0 su un sito Attività, con le 6 nuove del gruppo 25 sull'avviso
dei form; 249 nella 1.8.0 sullo stesso sito su misura in prova: le 7 nuove,
gruppo 24, sono sulla frase in fondo al sito; 227 su un sito Attività; 242 nella 1.7.0, su un sito su misura ancora in prova: le 41
nuove, gruppi 23 e 23b, sono sul sito su misura; 226 sullo stesso tipo di sito già definitivo; 201 nella 1.6.0,
le 24 nuove, gruppo 22, sono su Aggiungi sempre alla
fine; 177 nella 1.5.0; 118 nella 1.4.0, con `CMS_DIR` e `SEGRETO`; le 21 nuove sono sul
tipo di sito in prova, i primi passi, Esegui adesso del cron e Controlla il server). Si lanciano contro un'installazione locale, mai contro un sito vero:
`CMS_DIR=<cartella del CMS installato> node tools/sicurezza-prova.js <base> <utente> <password> [prefisso-pannello]`.
Le prove del modulo di un sito (burnout) si saltano da sole dove il modulo non c'è.
Il gruppo 23 (1.7.0, sito su misura) gira prima del gruppo 20, che preme Definitivo. Le risposte cattive mandate davvero
(il sito si ricompone, poi torna alle risposte di prima: restano due copie del sito in più) partono solo se il sito è in prova
su misura; altrimenti si saltano con un OK motivato e l'escape si prova da riga di comando (`php`, con `CMS_DIR`). Gli attacchi a
Sostituisci vogliono almeno una foto finta in Media; senza, si saltano. Il 23b (dopo il Definitivo il sito su misura non si
ricompone) vuole `CMS_DIR`. Un sito su misura in prova si fa con i passi 1-3 di `prova-su-misura.js`, senza il resto.
Dopo, svuota la tabella `<prefisso>sicurezza_tentativi`: la prova della forza bruta blocca 127.0.0.1 per qualche minuto.

## Le altre prove

Le prove in browser di editor, controlli, stile, modelli, menu, versioni e widget sono nate sul sito di prova del
primo sito con il modulo suo e usano i suoi contenuti: restano in quel progetto. Da riscrivere qui sui contenuti di partenza
dell'installatore.

## prova-vedi-sito.js

Entra nel pannello, clicca "Vedi sito" e controlla che si apra il sito, anche con il CMS in una cartella.
`node prove/prova-vedi-sito.js <base del CMS> <utente> <password>`. Nata il 27 ottobre 2026 per il caso di
un sito vero in una cartella `/test` (vedi la trappola del 301 in `CLAUDE.md`).

## Foto del sito prima e dopo (temi, 27 ottobre 2026)

Per cambiare CSS senza cambiare il sito. Nate con la fase 1 dei temi (colori di `sito.css` in variabili).

1. Installa il CMS (vedi sopra) e avvialo con `php -S 127.0.0.1:8099 -t <cartella> prove/router-php-s.php`
   (il router fa quello che fa il `.htaccess`: file veri serviti, il resto a `index.php`).
2. `php prove/pagina-widget.php <cartella>` crea la pagina `/tutti-i-widget/` con un widget per tipo (80 dalla 1.2.4), valori di partenza.
3. `node prove/foto-sito.js http://127.0.0.1:8099 <foto-prima>`; poi cambia il CSS nella cartella installata e
   `node prove/foto-sito.js http://127.0.0.1:8099 <foto-dopo>`.
4. `python3 -I prove/quanto-foto.py <foto-prima> <foto-dopo>`: per ogni pagina lo scarto massimo e quanti pixel
   superano 2, 8 e 24 livelli. Nessuna riga = identiche. `prove/confronta-foto.py <a> <b> <cartella-diff>` salva le
   immagini delle differenze.
5. `php prove/colori-prova.php <cartella> chiaro` mette colori chiari nello Stile del sito (per vedere se il CSS li
   segue); `ripristina` torna ai predefiniti.

Rumore noto: il widget Conto alla rovescia cambia i minuti fra due foto (circa 2.000 pixel su `widget-pc`, due zone
di 30 per 30), e `blog-tel` ha a volte 1 livello di scarto su 17 pixel. Si vedono anche fra due foto dello stesso sito.

## prova-temi.js (temi, fase 2)

Il motore dei temi provato come un utente: anteprima solo per l'amministratore, attivazione, header e footer del tema,
CSS, filtro PHP, vista 404 del tema, riattivazione senza doppioni, pannello che non esegue il PHP del tema, e i tre
modi in cui un tema può rompersi (eccezione in una vista, errore di sintassi, errore fatale) con il ritorno
all'aspetto di base.

1. Installa il CMS (vedi sopra) e crea i temi di collaudo: `php prove/temi-collaudo.php <cartella CMS installato>`
   (prova, rotto, fatale, mortale; mai nel prodotto).
2. `node prove/prova-temi.js <base> <cartella CMS installato> <utente> <password>`. Usa `prove/tema-cli.php` per
   attivare e disattivare i temi da riga di comando.
3. Atteso: 40 su 40 (anche i colori delle infografiche: con il tema, senza tema, colori liberi). `temi-collaudo.php` crea anche la pagina `/infografiche-tema/`. Il controllo "errore fatale: la prima richiesta fallisce" è voluto: quella richiesta va persa, la
   successiva risponde con l'aspetto di base.
4. Alla fine la prova lascia il tema disattivato e lo stile ai predefiniti, ma restano i modelli "Header Prova" e
   "Footer Prova" come predefiniti: per le foto prima e dopo rimetti predefiniti quelli di partenza.

Il `.htaccess` dei temi (PHP vietato, CSS servito) va provato su Apache vero: il server integrato di PHP non lo legge.

## prova-pannello-temi.js (temi, fase 3)

La pagina Editor > Temi come un utente: voce di menu, schede, Anteprima in una scheda nuova, Attiva con la conferma
prima rifiutata e poi accettata, messaggio, Versioni, avviso di tema guasto, ritorno all'aspetto di base, POST senza
token CSRF e con un nome `../`, redattore che non vede la voce e viene rimandato indietro.
`node prove/prova-pannello-temi.js <base> <cartella CMS installato> <utente> <password> <cartella schermate>`.
Atteso: 31 su 31. Crea l'utente `redattore-prova` (con `tema-cli.php redattore`). Lascia quattro schermate.

## prova-temi-partenza.js (temi, fase 5)

Attiva uno per uno Cosmo, Aria e Bottega e controlla home, articolo, blog e pagina dei widget: risposta 200, menu
Principale nell'header, nessun errore JavaScript e **contrasto del testo** almeno 4,5 a 1 (norme WCAG), misurato fra il
colore del testo e lo sfondo dietro. Nata dopo che, su sfondo chiaro, il testo degli articoli era quasi invisibile.
`node prove/prova-temi-partenza.js <base> <cartella CMS installato>` (servono i temi in `temi/` e la pagina
`/tutti-i-widget/` di `pagina-widget.php`). Atteso: 36 su 36. Alla fine disattiva il tema e ripristina lo stile.

## prova-temi-nuovi.js (gli otto temi della 2.5.0)

Estate, Inverno, Autunno, Primavera, Giallo, Rosso, Verde e Blu, prima in anteprima da amministratore
(`?preview=1&tema=<nome>`) e poi attivati dal pannello (Editor > Temi, pulsante Attiva) e guardati da un visitatore:
home, `/servizi/`, `/benvenuto/`, blog, `/tutti-i-widget/` e `/tutte-le-hero/` (se ci sono) e la 404, a 1280 e a 390 px.
Controlla errori JavaScript, scorrimento di lato, lo sfondo esatto delle tinte piene e il **contrasto WCAG di ogni
testo** (corpo, titoli, link, pulsanti, campi, anche nell'header e nel footer), misurato contro quello che c'è davvero
dietro (`document.elementsFromPoint`, sfumature comprese; un testo sopra una foto non si misura). Alla fine rimette
Cosmo e l'aspetto di base dal pannello.
1. Sito con il kit Attività (`prova-kit.js`), `php prove/pagina-widget.php <cartella>` e
   `php prove/pagina-hero.php <cartella> ""` (le undici aperture senza foto).
2. `node prove/prova-temi-nuovi.js <base> <utente> <password> [temi] [cartella schermate]`. Con la cartella salva
   `<tema>.png` (home a 1280 px, tema attivato) e `<tema>-intera.png`. Per lavorare su un tema: `PAGINE=home,widget`,
   `MISURE=1280`, `SOLO_ANTEPRIMA=1`, `TUTTI=1` (ogni testo sotto 4,5).
3. 2.57.0: i dieci temi per chi insegna si provano allo stesso modo, con il quarto argomento
   `aula,palco,bussola,accademia,diploma,quaderno,diretta,cantiere,bacheca,respiro` (sullo stesso sito col kit Attività).

## prova-temi-marziali.js (i dieci temi della 2.58.0)

Tatami, Inchiostro, Rete, Ring, Cintura, Montagna, Cerchio, Scudo, Podio e Mosaico. Prima i controlli sui file, senza server
(tema.json con "Per chi", infografiche, caratteri solo del CMS o del sistema, tema.css senza indirizzi esterni e con il blocco
Leggibilità, niente caratteri a 4 byte, trattini lunghi o ideogrammi, anteprima WebP sotto 80 KB, kit Dojo), poi
`prova-temi-nuovi.js` sugli stessi dieci (stesso sito: kit Attività, `pagina-widget.php`, `pagina-hero.php`).
`node prove/prova-temi-marziali.js <base> <utente> <password> [cartella schermate]`; `SOLO_FILE=1` per i soli file (82 su 82).

## prova-carica-temi.js (temi, fase 6)

Caricare, sostituire, scaricare ed eliminare i temi dalla pagina Temi, e gli zip che devono essere respinti.
1. `python3 -I prove/zip-temi-prova.py <cartella zip>` costruisce gli zip: uno buono, uno con tema.json nella radice, uno
   con PHP, e quelli malevoli (`../`, `.htaccess`, `.user.ini`, SVG con script, `.phtml`, senza tema.json, due temi,
   zip bomba, tema.json rotto).
2. `node prove/prova-carica-temi.js <base> <cartella CMS installato> <utente> <password> <cartella zip>`. Usa
   `tema-cli.php` per aprire e chiudere la finestra di Sicurezza e per leggere la chiave di firma del sito di prova,
   che passa a `tools/pacchetto.py --rifirma` senza stamparla. Servono i temi di partenza in `temi/`.
3. Atteso: 45 su 45. Alla fine toglie i temi caricati e chiude la finestra; restano le copie in
   `aggiornamenti/temi-precedenti/`.

Il `.htaccess` della cartella dei temi si prova su Apache vero: con il `.htaccess` della radice della 1.1.9 (senza la
regola dei temi) e `temi/.htaccess` scritto dal CMS, il PHP dei temi deve rispondere 403 e non essere mai eseguito.

## prova-aggiornamento.js (versione 1.2.0)

Aggiorna un sito dal pannello come farebbe Danilo: Aggiornamenti, carica lo zip, Applica ora, conferma; poi controlla
versione, pagina Temi (tre temi, nessuno attivato dall'aggiornamento), `temi/.htaccess`, menu.
`node prove/prova-aggiornamento.js <base> <cartella CMS installato> <utente> <password> <pacchetto.zip> <versione>`.
La 1.1.9 vera si ricostruisce dal suo commit (`git worktree add <cartella> 077d826`, poi `tools/cms-pacchetto.py` lì
dentro). Prima e dopo si fanno le foto (`foto-sito.js`, `quanto-foto.py`): il 27 ottobre 2026, 1.1.9 -> 1.2.0 identico
al pixel (11 su 11, pacchetto applicato con snapshot, 179 file).

## router-php-s.php

Il router per `php -S` fa quello che fa `cms/.htaccess` (cartelle e file vietati 403, file veri serviti, il resto a
`index.php`), più `temi/.htaccess`. Con `CMS_CARTELLA=/test` nell'ambiente il CMS sta in `<radice>/test`, come
un sito vero in una cartella. Le 78 prove di attacco ci passano tutte (`tools/sicurezza-prova.js <base> <utente> <password> ""`,
con `SEGRETO` dalla impostazione `moduli_segreto` per la prova della newsletter firmata).

## prova-foto-effetti.js (1.2.2)

La sezione Foto di Apertura e Presentazione e l'interruttore dell'onda, dall'editor al sito, come un utente: spegne
l'onda, sceglie foto naturale e cornice sull'Apertura, velo al 40% e alone sulla Presentazione, pubblica e controlla
il sito. Serve una pagina con un'Apertura (foto ed etichetta dell'onda) e una Presentazione (foto), valori di partenza.
`node prove/prova-foto-effetti.js <base> <utente> <password> <id della pagina> <percorso pubblico>`. Atteso: 20 su 20.

## prova-sito-plumecms.js (1.2.3)

Il sito di plumeCMS: carica e applica dal pannello il pacchetto di `sito-plumecms/costruisci.py`, poi visita le sette
pagine da visitatore (titoli, menu, immagini, favicon) e scarica davvero gli zip e i PDF da `/scarica/<nome>/`.
Serve un plumeCMS 1.2.3 o successivo.
`node prove/prova-sito-plumecms.js <base> <cartella CMS> <utente> <password> <pacchetto.zip[,parte-2.zip,...]> <versione>`: i pacchetti si
caricano e si applicano in ordine (dalla 2.1.0 di solito uno: `sito-plumecms-<V>.zip`, o il pacchetto unico di `tools/consegna.py`,
che porta anche il CMS: allora controlla anche la versione). Il nome atteso nel pannello lo legge dal manifest. Atteso: 55 su 55 con quattro parti (notte del 27 ottobre 2026: anche la piuma della
Copertina, il suo peso, il ritaglio al telefono, il contrasto delle parole bianche misurato sul fondo e la piuma ferma
per chi chiede meno movimento; la pagina Installazione con cosa serve, il carosello delle cinque schermate
dell'installatore, che va avanti da solo e resta fermo con meno movimento, e il link dalla home). Il controllo del
carosello aspetta sei secondi due volte: la prova dura un po' di più. Provata con il server limitato a 2 MB
(`php -d upload_max_filesize=2M -S ...`), il predefinito di PHP; nella 1.2.3 anche a 1,2 MB, con cinque parti.
Si può rilanciare sullo stesso sito: la seconda volta le pagine si aggiornano invece di nascere.

## prova-download.js (1.2.4)

Il download manager come un utente: carica un PDF con titolo, descrizione e versione dalla pagina Download; prova i
caricamenti che vanno rifiutati (stesso nome senza Sostituisci, un testo chiamato .pdf, un .php, uno .zip con lo stesso
nome del PDF); sostituisce il file e controlla che titolo e versione restino; cambia il titolo; mette il widget in una
pagina (`prove/pagina-download.php`); guarda la pagina da visitatore; scarica come persona e come Googlebot e controlla
che conti solo la persona; elimina il file. Serve il file manuale-temi in Download (il sito di plumeCMS lo ha).
`node prove/prova-download.js <base> <cartella CMS> <utente> <password>`. Atteso: 27 su 27.

## prova-hero.js (1.2.6)

Le undici disposizioni dell'Apertura. `php prove/pagina-hero.php <cartella CMS> <url della foto> [id,id,...]` crea
`/hero-<id>/` per ognuna (stessi testi e foto) e `/tutte-le-hero/`; con la foto vuota (`''`) le prova senza foto.
`node prove/prova-hero.js <base> <cartella foto> [id,id,...] [utente password id-di-/hero-classica/]`: per ogni
disposizione, al computer e al telefono, un solo h1, niente scorrimento orizzontale, foto caricate, contrasto di titolo
e testo, pulsanti visibili, nessun errore; lascia `<id>-pc.png` e `<id>-tel.png` da guardare. Con utente e password
prova anche la tendina nell'editor. Atteso: 154 su 154, più 7 con l'editor. Da rifare con ogni tema
(`tema-cli.php attiva cosmo|aria|bottega`). `python3 -I sito-plumecms/foglio-aperture.py <cartella foto> <cartella
schermate>` fa il foglio delle undici per la pagina Funzionalità del sito di plumeCMS.

Dalla 2.17.0 le disposizioni sono ventisei: senza elenco `prova-hero.js` le prova tutte (atteso 364, più 11 con
l'editor). `pagina-hero.php` riempie anche i campi nuovi (righe del terminale, parola, etichette, punto della lente,
forma; il video con `VIDEO=<url di un mp4 del sito>`); con `SUFFISSO=-nf` e la foto vuota fa `/hero-<id>-nf/`, che
`prova-hero.js` apre con `SUFFISSO=-nf`. Con `TEMA=cosmo` (o un altro tema) e `UTENTE`, `PASSWORD` nell'ambiente le
pagine si aprono nell'anteprima del tema, da amministratore, e le foto si chiamano `<tema>-<id>-pc.png`.

## prova-aperture-nuove.js (2.17.0)

I campi delle quindici disposizioni nuove, come li usa una persona. Prima `pagina-hero.php` con `VIDEO=` (con e senza foto,
`SUFFISSO=-nf`). `node prove/prova-aperture-nuove.js <base> <utente> <password> <id di /hero-terminale/>`: righe del
terminale scritte una alla volta e ferme con meno movimento, parola traforata con il titolo intero nell'h1, video che parte
al clic (e la pagina senza video né prima e dopo non carica `hero-c.js`), etichette dentro la foto, lente sul punto,
costellazione, maniglia del prima e dopo con frecce, Inizio e mouse, niente scorrimento di lato a 390 px; nell'editor i
campi nuovi solo con la loro disposizione e la finestra Scegli in modo video. Atteso: 46 su 46. Non salva niente.
Attacchi: gruppo 39 di `tools/sicurezza-prova.js` (con `CMS_DIR`), che usa `prove/pagina-hero-cattive.php`.

## prova-ai-collegate.js (2.32.0)

L'addon AI collegate come lo userebbero una persona e un'AI: un client MCP scritto nella prova (Node, senza librerie) fa il
collegamento OAuth 2.1 intero (metadati della risorsa e del server, registrazione dinamica, PKCE S256, consenso nel pannello con
il browser, codice, token, rinnovo ruotato e riusato, revoca da endpoint e da pannello, Rifiuta, redattore, amministratore a due
fattori), poi tutti gli strumenti (lettura, audit, bozza mai pubblicata anche chiedendo "pubblicato", modifica di una bozza,
rifiuto su un pubblicato, proposte approvate, corrette, in gruppo e scartate, foto dai tre archivi finti con autore e licenza,
`get_stats` solo con l'addon Statistiche), la chiave personale creata nel pannello con REST e OpenAPI, e le quattro pagine
dell'addon a 390 px.

1. Un CMS installato (anche senza kit), radice o cartella. L'addon lo accende la prova (`prove/ai-cli.php <cartella> accendi`).
2. Il server finto degli archivi di foto: `setsid nohup php -S 127.0.0.1:<porta> prove/foto-finte.php >/dev/null 2>&1 </dev/null &`.
   La prova scrive `CMS_AI_FOTO_PROVA` nel `config.local.php` del sito.
3. `node prove/prova-ai-collegate.js <base> <cartella del CMS> <utente> <password> <porta delle foto finte> [cartella foto]`
   (in cartella la base è `http://127.0.0.1:<porta>/test` e la cartella del CMS quella con `/test`).
4. Atteso (2.32.0): 90 su 90 in radice, in cartella e su un sito aggiornato dalla 2.31.0. Pulisce le sue tabelle alla fine
   (`ai-cli.php pulisci`), lascia la pagina `ai-prova-pubblicata` e le foto importate nei Media.

Gli attacchi all'addon sono il gruppo 46 di `tools/sicurezza-prova.js` (26, con `CMS_DIR`; la batteria intera 488 sulla 2.32.0, 503 sulla 2.33.0 con il gruppo 47, 516 sulla 2.34.0 con il gruppo 48): accende l'addon e il server finto
delle foto sulla porta `SIC_FOTO` (9298), e alla fine li rimette come erano.

## prova-ai-stile.js (2.34.0)

La terza fase dell'addon AI collegate: lo stile del sito e gli articoli nuovi dagli argomenti, come li usano un'AI (con una chiave
personale, via MCP) e l'amministratore (nel browser). Dieci articoli seminati con uno stile riconoscibile (`ai-cli.php
stile-semina`: frasi brevi in seconda persona, una domanda nell'attacco, due H2, un elenco, un link interno; metà con l'editor;
il buco "concime naturale" fra le parole correlate e nel testo di quattro articoli; la categoria "Balcone prova" con un articolo e
il tag "Lumache prova" su uno solo); poi `analyze_style` (misure coerenti con quelle volute), `save_style_profile` e
`get_style_profile` (permessi, testo corto, script), la pagina Stile del sito (misure in parole, Ripristina, Salva a mano),
`suggest_topics` (il buco primo, categoria povera, tag con un articolo, le formule dello stile scartate), `propose_article_ideas`
buone e cattive (tutte o nessuna), Approva, Scarta, Modifica con la data prevista e Sposta prima nella pagina Idee per articoli,
`list_article_ideas` con l'ordine del piano, `create_draft` con `idea_id` (stati sbagliati rifiutati senza bozze, il legame, la
coerenza con uno scostamento voluto), `update_draft` che rientra nello stile, 390 px, e i tempi con 300 articoli (`stile-molti`;
`SENZA_MOLTE=1` li salta).

1. Un CMS installato con il kit Attività (`prove/prova-kit.js ... attivita ...`), radice o cartella. L'addon lo accende la prova.
2. `node prove/prova-ai-stile.js <base> <cartella del CMS> <utente> <password> [cartella foto]`.
3. Atteso (2.34.0): 53 su 53 in radice e in cartella. Alla fine toglie articoli, profilo, idee e la bozza scritta (`stile-pulisci`).

Gli attacchi sono il gruppo 48 di `tools/sicurezza-prova.js` (15, con `CMS_DIR`).

## prova-ai-navigazione.js (2.33.0)

La seconda fase dell'addon AI collegate: navigazione e schede degli articoli, come le usano un'AI (con una chiave personale, via
MCP) e l'amministratore (nel browser). Il menu Principale del kit rovinato apposta (`ai-cli.php nav-prepara`: voce verso una bozza,
voce doppia, voce verso una pagina che non c'è, etichetta lunga a maiuscole miste, otto voci) e una pagina orfana; poi
`analyze_navigation`, `propose_menu` cattive e buone, i due alberi nel pannello, Approva il menu e il sito pubblico, il conflitto
quando il menu cambia dopo la proposta (`menu-cambia`), `review_article` e `list_articles_to_review` su un articolo pieno di
problemi (`articolo-prova`), `propose_article_changes` raggruppate con Approva tutte e Scarta tutte, `propose_navigation_fix` su un
pubblicato e su una bozza, la pagina Proposte a 390 px, e i tempi con 300 pagine e cinque menu (`nav-molte`; `SENZA_MOLTE=1` li salta).

1. Un CMS installato con il kit Attività (`prove/prova-kit.js ... attivita ...`), radice o cartella. L'addon lo accende la prova.
2. `node prove/prova-ai-navigazione.js <base> <cartella del CMS> <utente> <password> [cartella foto]`.
3. Atteso (2.33.0): 52 su 52 in radice e in cartella. Alla fine rimette il menu (`nav-ripristina`) e toglie pagine e articoli di prova;
   le 300 pagine di `nav-molte` le toglie anche lei. Le proposte approvate cambiano davvero la pagina "Lavora con noi" (di prova) e
   l'articolo di prova, che poi vengono cancellati.

Gli attacchi sono il gruppo 47 di `tools/sicurezza-prova.js` (15, con `CMS_DIR` e il kit Attività).

## prova-avvisi-pannello.js (2.31.0)

Il pulsante "Apri nel pannello" negli avvisi con il Reply-To del visitatore (Impostazioni > Configurazione email, "Gli avvisi che
ricevi"). Su un CMS installato (anche nuovo, senza kit), con una porta libera per il server di posta finto, che la prova accende
e spegne da sola:
`node prove/prova-avvisi-pannello.js <base> <utente> <password> <cartella del CMS> <porta smtp> <cartella posta> [cartella foto]`.
Manda i cinque avvisi veri (form, richiesta di prenotazione, Prenotazioni, Vetrina, Iscrizioni agli eventi) con
`prove/avvisi-cli.php` (che scrive anche il server SMTP finto e l'indirizzo degli avvisi `negozio@esempio.it`), prima con la
casella mai salvata, poi accesa, poi spenta dal pannello; controlla riquadro, anteprima (iframe sandbox), prova dal pannello,
390 px. Lascia un form "Prova avvisi" e i suoi invii: va su un sito da buttare. Atteso (2.31.0): 36 su 36 in radice, in
cartella e su un sito aggiornato dalla 2.30.0.

## kit-cli.php, prova-3120.js e attacchi-3120.js (3.12.0)

Dalla 3.12.0 l'installatore lascia il sito **vuoto** (home bianca, menu con la Home). Le prove che vogliono "un sito con il kit
Attività" lo preparano con `php prove/kit-cli.php <cartella CMS> <kit>` subito dopo l'installazione: toglie la home bianca e
costruisce il kit pubblicato e "in prova", come faceva l'installatore fino alla 3.11.0. `prova-kit.js` lo chiama da sola (vuole la
cartella del CMS come quinto argomento o in `CMS_DIR`).

`node prove/prova-3120.js <base> <cartella CMS>` (47): il riquadro Sito di partenza, i siti di partenza in bozza (Attività due volte,
Su misura) ed Elimina tutte le personalizzazioni, su un sito appena installato con `prova-install.js`. **Azzera il sito**: si lancia
per ultima o su un sito suo. `prove/attacchi-3120.js` è il gruppo 113 di `tools/sicurezza-prova.js` e non elimina mai.

`prova-su-misura.js` prova il Su misura dell'installatore, che dalla 3.12.0 non c'è più: vale solo per le versioni fino alla 3.11.0.
Il Su misura dalla dashboard (in bozza) lo prova `prova-3120.js`.

## prova-kit.js (1.3.0)

I kit di partenza dell'installatore. Su una cartella appena estratta e un database vuoto (come per `prova-install.js`):
`DBPASS=... node prove/prova-kit.js <base> <kit> <db> <cartella schermate>`, con `<kit>` fra `vuoto`, `personale`, `dojo`,
`attivita`, `blog`, `portfolio`; `DBHOST=127.0.0.1:3309` per un database su un altro server (MariaDB, MySQL 5.7; di
partenza `127.0.0.1:3308`), `PREFISSO=cms_b_` per una seconda installazione nello stesso database. Installa (dalla 3.12.0 il kit lo costruisce `kit-cli.php`, sopra), poi visita ogni pagina del menu dell'header al
computer e al telefono: 200, un solo h1, niente scorrimento orizzontale, immagini caricate, nessun segnaposto `{...}`
rimasto, link interni nella cartella del sito; apre la home nell'editor. Con il CMS in una cartella la base è quella con la
cartella (`http://127.0.0.1:8082/test`, server con `CMS_CARTELLA=/test`). Ogni kit vuole un'installazione nuova.
Atteso (28 ottobre 2026): attività 34 su 34 in radice e 44 su 44 in cartella, personale 29, blog 29, portfolio 34 (44 in
cartella), vuoto 28. Lascia `<kit>-installatore.png` e `<kit>-<pagina>-pc.png` / `-tel.png`. Dojo (2.58.0): 44 su 44 in radice; le carte dei tipi di sito si contano dai file di `includes/kit/`.

## prova-sezioni.js (1.3.0)

Le sezioni pronte dell'editor. Prima `php prove/pagina-sezioni.php <cartella CMS>` (crea `/sezioni-pronte/` con tutte le
varianti e `/sezioni-<categoria>/`), poi `node prove/prova-sezioni.js <base> <utente> <password> <cartella schermate>`.
Nell'editor: linguetta, categorie e varianti, ricerca, clic sotto la sezione selezionata, trascinamento (con eventi di
trascinamento costruiti nel browser: Playwright non trascina dal pannello dentro l'iframe), modifica, Pubblica; sul sito
`/sezioni-pronte/` al computer e al telefono con il contrasto del testo. Atteso: 15 su 15, anche con
`tema-cli.php attiva cosmo|aria|bottega`. Lascia una pagina "Nuova pagina" pubblicata: da cancellare dopo.

## prova-copia.js (1.3.0)

La copia del sito. `python3 -I prove/zip-copie-prova.py <cartella zip> <prefisso>` scrive gli zip da respingere (non una
copia, zip slip, percorso assoluto, file nascosto, copia di un altro sito con PHP e SQL estraneo, 3 MB oltre il limite),
poi `node prove/prova-copia.js <base> <cartella CMS> <utente> <password> <cartella zip> <cartella schermate>`. Il server
di prova deve avere i limiti predefiniti di PHP (`upload_max_filesize` 2M, `post_max_size` 8M). Atteso: 30 su 30.
Ripristina il sito più volte: alla fine il sito è quello della copia fatta all'inizio, più `uploads/copia-estranea.txt`.

## prova-copia-ripristino-sicuro.js (2.25.1)

Il ripristino sicuro della Copia del sito (tabelle di appoggio, scambio in una RENAME, collazioni di un altro server, blocco,
marcatore a coppie [marchio, tabella] con il prefisso, che non tocca le tabelle di un'altra installazione, e pulizia aprendo
Copia del sito, INSERT solo letterali, CREATE senza vincoli o rimandi verso altre tabelle (REFERENCES, UNION=) e con TABLESPACE
rifiutato con il motivo vero, istruzioni impilate (secondo giro, 5 novembre 2026: una CREATE con un apice dentro un nome fra
apici inversi e un secondo comando, un nome con l'apice, una INSERT con un punto e virgola fuori dalle virgolette: rifiutate;
una INSERT con punto e virgola e apici inversi dentro un valore: accettata; `db()` che non esegue due istruzioni in una),
registro su file uno per tentativo, pagina di soccorso con il nome del database e il prefisso (mai l'utente) solo con
`aggiornamenti/soccorso.txt`, che vale 24 ore, registro a 15 righe, snapshot degli Aggiornamenti sullo stesso motore con la
modalità SQL rimessa, un aggiornamento che non parte durante un ripristino). Servono quattro siti
installati con lo stesso utente: A (kit Attività, prefisso `cms_`), C (kit Personale, prefisso `plume_c_`, database suo), B2
(prefisso `cms_b_` nello STESSO database di A, come per `prova-copia-pulita.js`), D (kit Vuoto, per la pagina di soccorso).
Per le prove fra server, un sito su MariaDB 10.6 (`SITO_MARIADB="<base>|<cartella>"`) e uno su MySQL 5.7 (`SITO_MYSQL57`),
installati con l'host del loro server (`DBHOST=127.0.0.1:3309 node prove/prova-kit.js ...`; in Docker: `mariadb:10.6` sulla
3309, `mysql:5.7` sulla 3310). Il server php di C deve essere un
`php -S 127.0.0.1:<porta> -t <cartella C> prove/router-php-s.php` senza cartella: la prova lo uccide a metà ripristino
(`CMS_RIPRISTINO_PAUSA` scritto nel config di C) e lo riaccende. `FOTO_MANUALE=1` scrive anche la schermata del manuale
(`27-soccorso.jpg`, con i segni dei passi) nella cartella di uscita.
`FOTO_MANUALE=1 SITO_MARIADB=... SITO_MYSQL57=... DBPASS=... node prove/prova-copia-ripristino-sicuro.js <base A> <cartella A>
<base C> <cartella C> <base B2> <cartella B2> <base D> <cartella D> <utente> <password> <cartella uscita>`.
Atteso: 114 su 114 (5 novembre 2026, secondo giro; senza i due siti degli altri server 105 su 105). Lascia A come la sua prima copia (con uno
snapshot manuale in più), C con i contenuti del sito MariaDB (o di A), D rimesso; le copie di prova (collazione, rotta,
sottoquery, funzione, impilata, nome, insert-impilata, insert-strana, tablespace, vincolo, union, commento) restano nelle
cartelle `aggiornamenti/copie/` dei siti. Prima di rilanciarla sugli stessi siti: l'amministratore di C torna `prova`.

## prova-infografiche-15.js (2.10.0; sedici dalla 2.26.0)

Le infografiche disegnate in SVG (`includes/editor-infografiche.php`), quindici dalla 2.10.0 e sedici dalla 2.26.0 (Barre a
confronto). `prove/pagina-infografiche-15.php <cartella CMS> normali|estremi|notte|cattivi|vuota|togli` scrive le pagine di prova
(la prova le rifà da sola). `node prove/prova-infografiche-15.js <base> <cartella CMS> <utente> <password> [cartella delle foto]`:
a 1280, 768 e 390 px i numeri calcolati, gli aria-label, nessuna scritta sovrapposta o fuori; i valori estremi; il contrasto
senza tema, con Aria, Cosmo, Autunno e con il corpo scuro; dall'editor tutte dalla tavolozza, voci cambiate, pubblica, il
sito. Atteso: 47 su 47 (2.26.0; 44 fino alla 2.25.1). I valori cattivi stanno nel gruppo 32 di `tools/sicurezza-prova.js`.

## prova-versione.js (1.3.0)

"C'è una versione nuova" con due installazioni: il sito (`<base cliente>`) e un plumeCMS che fa da sito ufficiale
(`<base ufficiale>`, installazione qualunque della 1.3.0). Più `prove/finto-ufficiale.php`, un sito ufficiale che si
comporta male: `FINTO_ZIP=<cartella schermate>/plumecms-1.3.1-aggiornamento.zip FINTO_CONTA=<file> php -S 127.0.0.1:8084 prove/finto-ufficiale.php`.
`node prove/prova-versione.js <base cliente> <cartella CMS cliente> <base ufficiale> <cartella CMS ufficiale> <base finto> <file FINTO_CONTA> <utente> <password> <cartella schermate>`.
La prova scrive il pacchetto finto (la versione del cliente più uno, cambia solo `VERSIONE`) nel download manager del sito
ufficiale e cambia il
`config.local.php` del cliente (`CMS_AGGIORNAMENTI_URL`, `CMS_AGGIORNAMENTI_HTTP_PROVA`), aspettando 2 secondi a ogni
cambio perché l'opcache del server lo rilegga; alla fine toglie le sue righe e rimette `VERSIONE` a 1.3.0.
`CMS_AGGIORNAMENTI_HTTP_PROVA` serve solo qui: su un sito vero il controllo vuole HTTPS. Atteso: 28 su 28. Fino alla 1.6.1 le
versioni 1.3.0 e 1.3.1 erano scritte nella prova e nel sito finto, che quindi passavano solo allora: dalla 1.6.2 il finto legge
la versione dal nome del file in `FINTO_ZIP` (`plumecms-<versione del cliente più uno>-aggiornamento.zip`).

## prova-versione-sito.js (1.3.1, riscritta nella 1.6.2)

L'indirizzo del sito ufficiale non si scrive più nel pannello: il campo della 1.3.1 non c'è, la pagina dice che chiede al
sito ufficiale (`VERSIONE_SITO_UFFICIALE`), il vecchio POST `versione_sito` non fa niente e un'impostazione `versione_sito` salvata
in passato viene ignorata (scritta e tolta con `prove/settings-cli.php`, che legge e scrive un'impostazione di un CMS
installato). Serve un sito senza `CMS_AGGIORNAMENTI_URL` nel config.
`node prove/prova-versione-sito.js <base> <utente> <password> [cartella CMS installato]`. Atteso: 5 su 5.

## prova-aspetti.js (1.4.0)

I quattro aspetti del pannello. `node prove/prova-aspetti.js <base> <utente> <password> <cartella schermate> [cartella cms]`.
Login e password dimenticata in Aria (e il loro contrasto); poi per Aria, Bottega, Cosmo e Lavagna: la scelta in Il mio
accesso con un clic sulla miniatura, l'attributo `data-pannello` scritto dal server nell'HTML (nessun JavaScript), le 16
variabili di sempre definite, tutte le voci del menu con le sottovoci e qualche pagina interna (scheda di un articolo,
campagna, popup, utenti, password, account), ognuna senza errori PHP o JavaScript, con il contrasto di ogni testo
visibile (4,5 a 1, 3 a 1 per il testo grande; si saltano i testi su immagini o gradienti, i controlli spenti e le zone che
mostrano il sito), e una schermata `<aspetto>-<pagina>.png`; l'editor della home, anche con un widget aperto. Alla fine
rimette Aria e cerca i colori scritti a mano rimasti in `cms/admin` (le eccezioni volute hanno un commento `fisso`).
Atteso: 57 su 57. Dura circa 8 minuti. Non crea contenuti.

## prova-social.js (1.5.0)

Social e email del mattino. Su un plumeCMS appena installato con un kit (l'articolo d'esempio ha id 1), con il server
di posta finto acceso (`python3 -I prove/smtp-finto.py <porta> <cartella posta> &`):
`node prove/prova-social.js <base> <utente> <password> <porta smtp> <cartella posta>`. Imposta la posta verso il server
finto, gli hashtag e il link di WhatsApp (e un link con `javascript:` rifiutato); scrive nel riquadro Social
dell'articolo un testo con un'emoji e uno script, un testo solo per LinkedIn, carica la foto in evidenza e misura le
due immagini (1200x630 e 1080x1350); controlla i testi canale per canale in Testi dei contenuti; manda l'email del
mattino e la legge dal server finto (oggetto, testi, immagini, script scappato); mette un testo nel calendario per oggi
(e uno con un'immagine `javascript:`, rifiutato), lancia "Esegui adesso" e controlla le due email, l'ancora, lo stato
"inviato", e che il secondo giro non mandi niente. Atteso: 28 su 28. Una volta sola per installazione (il giorno resta segnato).

I dati del pannello di prima (il modulo di un sito): `prove/social-dati-vecchi.sql` crea `social_pillar` e la colonna
`social_summary` su un'installazione con prefisso `cms_` e toglie le tabelle dei social; poi
`php -r 'require "includes/config.php"; require "includes/social.php"; social_installa();'` nella cartella del CMS, e le
righe giuste devono essere nel calendario e nei testi (quella con uno slug che non esiste si salta).

## tools/manuale-uso-schermate.js (1.4.2)

Le schermate del manuale d'uso, ed è anche una prova: esegue gli esempi del manuale come una persona (articolo scritto
nell'editor e pubblicato dalla scheda, articolo programmato, pagina "Lavora con noi" con colonne, immagine, elenco,
pulsante, sezione pronta e form compilato dal sito, menu, popup, campagna, utente, download) e si ferma al primo passo
che non riesce. Serve un plumeCMS appena installato con il kit Attività (`prova-kit.js <base> attivita <db> ...`), in una
cartella con un nome che si può mostrare (le schermate di Log cron e Aggiornamenti mostrano il percorso: si usa
`/home/studioprova/public_html`) e con l'indirizzo del sito `https://www.studioprova.it` (impostazione `sito_url`, scritta a mano
nella tabella delle impostazioni dopo l'installazione: così i testi social e le email del manuale non mostrano 127.0.0.1).
`node tools/manuale-uso-schermate.js <base> prova Collaudo-Officina-2026`. Dura circa
5 minuti. Atteso: nessun "FERMO", 70 immagini, sotto 1450 KB in tutto; poi `node tools/manuali-pdf.js` e il manuale
d'uso sotto 1900 KB.

## tools/manuali-controllo.js (3.6.1)

L'impaginazione dei manuali in PDF, pagina per pagina. Dopo `node tools/manuali-pdf.js`:
`NODE_PATH=/opt/node-tools/node_modules node tools/manuali-controllo.js [cartella dei PDF, predefinita releases/manuali] [manuale-nome ...]`.
Ristampa ogni manuale con la stessa impaginazione e dei segni invisibili in cima e in fondo a ogni pezzo (`tools/manuali-impagina.js`,
`segna()`), legge con pdftotext su che pagina e a che altezza cadono e confronta la ristampa con i PDF veri (stesso numero di pagine,
stesse lettere pagina per pagina). Per ogni PDF stampa pagine, capitoli, Parti, schermate rimpicciolite e riempite (da quanti a quanti
mm e perché), giustificati, tabelle più lunghe di una pagina, pagine bianche oltre il 70% in mezzo a un capitolo, e i difetti: capitolo
non in testa a una pagina o non sulla pagina della sua Parte, titolo solo in fondo, figura, gruppo, voce, riga o pezzo intero spezzato, schermata divisa in pezzi, legenda staccata dalla sua
schermata, elenco che va a capo con una voce sola in cima o in fondo (terzo giro), passi
staccati dalla schermata nei due versi (elenco con la schermata sopra, ultimo passo con la schermata sotto), tabella lunga con una o due
righe sole, schermata deformata, immagine fuori da una figura, numero dell'indice diverso dalla pagina del titolo, segnalibri del PDF
(letti con pypdf) diversi dall'indice. Atteso: "Nessun difetto." e uscita 0 su tutti e sei (3.6.1, terzo giro: generale 140 pagine, widget 114,
marketing 178, CRM 32, sicurezza 80, temi 34). Circa 52 secondi. Se dice "NON corrisponde alla ristampa", i PDF della cartella sono
vecchi: rifalli con `node tools/manuali-pdf.js`.
Per provare che il controllo vede i difetti: `MANUALI_IMPAGINA=<un altro manuali-impagina.js>` fa stampare e controllare con altre
regole (con quelle del primo giro della 3.6.1, preso da git in un file a parte: centinaia di numeri dell'indice sbagliati, segnalibri
mancanti, passi staccati; con quelle del secondo giro, sui PDF di allora, 37 "legenda staccata dalla sua schermata" con i
nove casi del direttore e "schermata divisa in pezzi"); rimettere un'immagine sulla stessa riga del testo in un `.md` dà "immagine fuori da una figura".

## prova-file-pannello.js (1.4.1)

Fogli e script del pannello con la data nell'indirizzo. `node prove/prova-file-pannello.js <base> <utente> <password>`.
Fa il browser con la memoria vecchia: ogni foglio o script del pannello chiesto senza `?v=` riceve i colori della 1.3.
Sceglie Cosmo, Lavagna, Bottega e Aria in Il mio accesso e controlla che la barra laterale cambi ogni volta, che le
quattro miniature siano diverse, che nessuna pagina (dashboard, stile, articoli, flussi, editor, accesso) chieda un file
senza data. Sulla 1.4.0 dà 1 su 6 (il caso di Danilo); atteso: 6 su 6. Lascia l'utente su Aria.

## prova-foto-leggere.js (1.4.0)

Foto più leggere. Prima `php prove/foto-prova.php <cartella foto>` (una foto 4000x3000 salvata di lato con orientamento
EXIF 6 e un dato GPS, una 3600x2400, una PNG 600x400 trasparente), poi
`node prove/prova-foto-leggere.js <base> <cartella CMS installato> <utente> <password> <cartella foto>`.
Carica dalla pagina Media e controlla sul disco del sito misure, orientamento (il quadrante rosso deve finire in alto a
destra), metadati e WebP; crea la pagina `/prova-foto/` (`prove/pagina-foto.php`) e la guarda con Chromium (WebP) e con
una richiesta senza `image/webp` in Accept (JPEG); lato massimo 1200, valore 50 rifiutato, spento, newsletter senza WebP,
redattore respinto (lo crea `tema-cli.php redattore`), cancellazione con la WebP. Atteso: 31 su 31. Lascia accese le foto
più leggere con 2560, la pagina `/prova-foto/` e le foto caricate.

Le prove di attacco della 1.4.0 (`tools/sicurezza-prova.js`, gruppo 18) controllano anche la scelta dell'aspetto (un
utente non cambia quello di un altro, valori non ammessi, token e Origin) e le impostazioni delle foto (redattore, token).

## Le prove della 1.4.0 (28 ottobre 2026)

Il server di prova serve più richieste insieme: `PHP_CLI_SERVER_WORKERS=4 php -S ...` (Controlla il server chiede al sito
stesso i file vietati; con un solo processo aspetterebbe se stesso). `tipo-sito-cli.php <cartella CMS> stato | pagina
<slug> | articolo <slug> | copie | disegni | togli-prova` legge lo stato vero per le prove.

### prova-tipo-sito.js

Il tipo di sito in prova dalla dashboard. Serve un'installazione nuova con il kit Portfolio (`prova-kit.js ... portfolio
...`), in radice o in cartella. `node prove/prova-tipo-sito.js <base> <cartella CMS> <utente> <password> <cartella
schermate>`. La persona cambia Chi sono e scrive un articolo dalla scheda classica; il sito diventa Blog (prima la
conferma rifiutata), poi Vuoto: copie "prima del cambio", pagine tenute e tolte, menu, blog e contatti da visitatore,
disegni tolti, attacchi (senza CSRF, kit inventato, redattore), Definitivo e cambio rifiutato dopo. Atteso: 39 su 39, in
radice e in cartella. Lascia `tipo-sito-*.png`.

### prova-primi-passi.js

Dopo `prova-tipo-sito.js`, sullo stesso sito, con il server di posta finto acceso:
`python3 -I prove/smtp-finto.py <porta> <cartella posta> &` (scrive ogni messaggio in `<n>.eml`, mai su un server vero).
`node prove/prova-primi-passi.js <base> <cartella CMS> <utente> <password> <porta smtp> <cartella posta> <cartella
schermate>`. Email di prova senza server (rossa) e con il server scritto in Impostazioni (arrivata davvero), logo e colore
dallo Stile, "Esegui adesso" che non conta e i due cron lanciati da riga di comando che contano, nascondi. Scrive nel sito
il server SMTP finto: toglierlo dopo da Impostazioni. Atteso: 19 su 19.

### prova-cron.js

`node prove/prova-cron.js <base> <cartella CMS> <utente> <password> <cartella schermate>`: la pagina Log cron, le due
righe con il percorso vero, Esegui adesso, il cron vero, gli attacchi, e 31 pagine del pannello senza frasi che parlino
del sito come se fosse WordPress (restano i paragoni). Atteso: 13 su 13.

### prova-controlla-server.js

`node prove/prova-controlla-server.js <base> <cartella CMS> <utente> <password> <cartella schermate>`: i sette gruppi
(sul sito di prova in http l'HTTPS è rosso, come deve), le protezioni spente con `logs/controllo-aperto` (il router fa
come un server che non legge il `.htaccess`), l'email di prova, gli attacchi. Atteso: 19 su 19.

### prova-favicon.js

`node prove/prova-favicon.js <base> <utente> <password> <indirizzo di un'immagine del sito, es. /test/uploads/x.png>
<cartella schermate>`: icona di partenza (link e `/favicon.ico`), icona dello Stile (link e 302), di nuovo quella di
partenza. Atteso: 7 su 7, in radice e in cartella.

### prova-riquadri.js

`php prove/pagina-riquadri.php <cartella CMS>` (crea `/riquadri/`, stampa l'id; il quarto riquadro è scritto come lo
scriveva la 1.3.1), poi `node prove/prova-riquadri.js <base> <utente> <password> <id> <cartella schermate>`: valori di
partenza com'erano, posizione e allineamento scelti nell'editor che restano dopo Pubblica e arrivano al sito. Atteso: 11 su 11.

### Aggiornamento 1.3.1 -> 1.4.0

Installazione 1.3.1 (`releases/cms/plumecms-1.3.1.zip`, kit Personale), `pagina-widget.php`, foto; `prova-aggiornamento.js`
con `plumecms-1.4.0-aggiornamento.zip` (ora controlla anche che la dashboard non abbia i riquadri delle installazioni
nuove); foto; rientro da zero dopo l'aggiornamento (1.4.1). 28 ottobre 2026: 12 su 12, sito identico al pixel tranne i minuti del Conto alla rovescia.

## prova-fine-articolo.js (1.6.0)

Articoli > Aggiungi sempre alla fine, come un utente, su un plumeCMS appena installato (`prova-install.js`, due articoli
pubblicati). Prima `php prove/articolo-largo.php <cartella CMS>`: crea `/articolo-largo/`, un articolo fatto con sezioni
dell'editor a tutta larghezza e una Griglia di articoli in fondo (le sue schede sono `<article>`).
`node prove/prova-fine-articolo.js <base> <utente> <password> /benvenuto/ /secondo-articolo-di-prova/ [cartella schermate] [/articolo-largo/]`.
Linguetta nella lista degli articoli (non in quella delle pagine) e menu Articoli acceso; Crea apre l'editor con un articolo
finto e il riquadro in fondo, con il testo di partenza; in bozza il sito non lo mostra e l'anteprima della pagina sì;
Accendi prima di pubblicare rifiutato; Pubblica: in fondo a ogni articolo, dentro la colonna di lettura, ombreggiato, senza
spazio in più sopra il titolo, non nella home; nell'articolo largo dopo le sezioni, largo quanto la lettura e al centro,
mai dentro una scheda della griglia; un pulsante aggiunto (dall'API dell'editor) ha il colore che ha in una pagina, non
quello dei link dell'articolo, staccato dal testo e senza spazio in più in fondo; telefono a 390 px senza scorrimento di
lato; Spegni e Accendi; versioni con l'anteprima; Header e footer senza il riquadro. Atteso: 41 su 41, in radice e in
cartella (base `http://127.0.0.1:<porta>/test`). Una volta sola per installazione. Lascia `fine-*.png`.
Le prove di attacco del riquadro sono il gruppo 22 di `tools/sicurezza-prova.js`; `prova-aspetti.js` apre anche
`fine-articolo.php` nei quattro aspetti.

## prova-su-misura.js (1.7.0)

Il sito su misura, come un utente, da zero. Serve una cartella del CMS appena copiata, senza `includes/config.local.php`,
servita su `<base>` (`php -S ... prove/router-php-s.php`), e un database vuoto che l'utente `danilo` può usare (host
`127.0.0.1:3308`, come `prova-install.js`).
`DBPASS=<password del database> node prove/prova-su-misura.js <base> <db> [cartella schermate]`.
Installatore con la carta Su misura, le quattro domande (Indietro torna alle carte), risposte con HTML e un'emoji ripulite;
il sito che ne esce (menu, pagine scelte e non scelte, foto finte SVG, Bologna nei testi e nella mappa); dashboard, Primi
passi e Media > Da sostituire; Sostituisci con un PNG vero (la foto finta sparisce, la home mostra quella vera) e i rifiuti
(percorso fuori dalle foto finte, file che non è un'immagine); il sito ricomposto dalla dashboard con risposte nuove (la home
cambiata resta); Definitivo, e la pagina non ricompone più. Atteso: 34 su 34. Alla fine il sito è definitivo: per rifarla
servono una cartella e un database nuovi. Con la cartella delle schermate lascia `su-misura-*.png`.
Dalla 1.7.0 `prova-kit.js` conta sei carte al passo 4 e `prova-tipo-sito.js` sei carte nella dashboard (con Su misura).

## prova-firma.js (1.8.0)

La frase in fondo al sito ("Un nuovo sito plumeCMS") e il banner "Visita il sito ufficiale plumeCMS" della dashboard.
`node prove/prova-firma.js <base del CMS> <utente> <password>`, su un CMS installato (qualunque kit). Cambia la frase in
Impostazioni e alla fine la rimette com'era. Atteso: 14 su 14, in radice e in cartella.

## prova-form-avviso.js (1.9.0)

A chi arriva l'avviso di un form (Dopo l'invio, "Manda l'avviso a"). Su un CMS installato con un kit (la pagina Contatti
ha il form) e con il server di posta finto acceso (`python3 -I prove/smtp-finto.py <porta> <cartella posta> &`):
`node prove/prova-form-avviso.js <base> <utente> <password> <porta smtp> <cartella posta>`. Scrive il server finto in
Impostazioni e compila il form tre volte (il limite è 5 all'ora per IP: prima di rilanciarla, svuotare
`<prefisso>moduli_invii`). Atteso: 13 su 13, anche su un sito aggiornato dalla 1.8.0.

## prova-email-conferma.js (2.7.0)

L'email di conferma dell'iscrizione modificabile (Form > riquadro Email di conferma; Newsletter > Impostazioni). Su un CMS
installato con il kit Attività e il server di posta finto acceso:
`node prove/prova-email-conferma.js <base> <utente> <password> <porta smtp> <cartella posta> <cartella del CMS installato>`.
Usa `prove/email-conferma-cli.php` (il codice della 2.6.0 copiato, per il confronto al byte; `richiesta` per il modulo della
newsletter) e `prove/tema-cli.php` (il redattore). Si rilancia sullo stesso sito: toglie prima gli iscritti `@persona.it`.
Atteso (1 novembre 2026): 44 su 44.

## prova-contatti-brevo.js (2.8.0)

La base dei contatti come Brevo (fase 1 di `docs-sviluppo/brevo-confronto.md`): pagina Contatti (colonne fisse, ricerca,
Carica una lista, filtri, Personalizza le colonne, le azioni di gruppo, "tutti i contatti del filtro"), Crea un contatto,
scheda del contatto (Panoramica, Cronologia, Liste, Preferenze), attributi dei sei tipi più calcolati e globali, cartelle e
liste, lista nera (a mano, togliere uno alla volta, indirizzi scritti a mano, 5 soft bounce, cambio di email), Elimina
definitivamente con l'impronta, segnaposti `{{ contact.X }}` in una campagna, CSV con le formule neutralizzate, redattore,
390 e 768 px. Usa `prove/contatti-cli.php` e `prove/tema-cli.php` (il redattore).
1. Un CMS installato con il kit Attività; poi `php prove/contatti-cli.php <cartella CMS> semina` (contatti nei cinque stati di
   prima, tre liste "PC", una campagna inviata con aperture e clic, una programmata, un flusso con un cammino in corso).
2. `node prove/prova-contatti-brevo.js <base> <utente> <password> <cartella CMS> [cartella schermate]`.
3. Migrazione: su un sito **2.7.0** fai il passo 1 (con il codice della 2.7.0), `contatti-cli.php conta > prima.json`, aggiorna
   (`prova-aggiornamento.js`), `contatti-cli.php conta > dopo.json` (devono essere uguali), poi la prova con `MIGRATO=1`.
Atteso (1 novembre 2026): 94 su 94 su un sito nuovo, 102 su 102 con `MIGRATO=1` su un sito aggiornato dalla 2.7.0. Lascia dati
di prova: per rilanciarla, `contatti-cli.php pulisci` e di nuovo `semina`.

## prova-widget-nuovi.js (1.10.0)

I sette widget per le attività (Orari di apertura, Barra contatti, Recensioni, Prima e dopo, Squadra, Slider, Eventi).
Prima `php prove/pagina-widget-nuovi.php <cartella CMS>` (la pagina `/widget-nuovi/`, con le foto del kit di partenza),
poi `node prove/prova-widget-nuovi.js <base> <cartella CMS> <utente> <password>`. Controlla anche i calcoli degli orari a
giorni e ore fissi (`prove/orari-cli.php`). Atteso: 40 su 40. Le prove di attacco sui widget nuovi (gruppo 26) usano
`prove/widget-cattivi.php` e partono con `CMS_DIR`.

## prova-sedi.js (2.27.0)

Le sedi e la SEO geografica, come le userebbe una persona. Nel pannello (SEO e AEO, Sedi) crea due sedi: una dal tipo in
elenco, con le coordinate chieste al servizio finto e il segnaposto spostato sulla mini mappa (le tessere di OpenStreetMap
le risponde la prova stessa e ne controlla gli indirizzi z/x/y), salvata con "Crea la pagina della sede"; una con "Altro, lo
scrivo io" ("centro di meditazione" -> "Centro di meditazione"), prima con gli errori sotto i campi. Poi il sito: la pagina
della sede, il JSON-LD di home, pagina e pagina della sede (due LocalBusiness con i campi, `mainEntity`, `areaServed` dei
servizi), il titolo con `%citta%`, la sitemap, i widget Sedi e Dati dell'attività sul sito e nell'editor (la pagina
`/prova-sedi/` di `prove/pagina-sedi.php`), Mappa, Orari e Barra "dalla sede", l'eliminazione di una sede con la pagina che
resta, il redattore fuori, 1280 e 390 px senza scorrimento di lato.
1. Un sito installato (va bene il kit Attività: la prova usa `/chi-siamo/` e `/servizi/`), e il servizio delle coordinate finto:
   `php -S 127.0.0.1:<porta> prove/nominatim-finto.php &`; nel `config.local.php` del sito:
   `define('CMS_NOMINATIM_URL', 'http://127.0.0.1:<porta>/search'); define('CMS_NOMINATIM_PROVA', true);`
   (senza `CMS_NOMINATIM_PROVA` un servizio su 127.0.0.1 è rifiutato, come per i webhook).
2. `node prove/prova-sedi.js <base> <cartella CMS> <utente> <password> [cartella foto]`. Usa `prove/sedi-cli.php` (elenco, azzera,
   salva, geocodifica, jsonld, sql, redattore). Alla fine toglie le sedi e le pagine che ha creato.
3. Atteso (2.27.0): 58 su 58, in radice e in cartella.
Gli attacchi sono il gruppo 42 di `tools/sicurezza-prova.js` (con `CMS_DIR`): codice in ogni campo, link `javascript:` e host non di
Google, coordinate storte, 60 sedi e 200 righe di zona, redattore, senza token, servizio finto che risponde HTML cattivo,
`CMS_NOMINATIM_URL` verso indirizzi interni.

## prova-zone.js (2.28.0)

Le pagine per zona, come le userebbe una persona. Su un sito col kit Attività e una sede "Sede di Bologna" (la crea la prova con
`prove/sedi-cli.php`): dal pannello (SEO e AEO, Zone) crea tre bozze per "Idraulico" (Bologna, Casalecchio di Reno, Provincia di
Bologna) con la pagina Servizi collegata; controlla titoli, indirizzi, stato bozza, i tre segnaposto `[DA SCRIVERE]`, il
registro; gli errori sotto i campi (servizio di una lettera, modello senza `%zona%`, 31 zone); la stessa coppia che non si ricrea
(anche con maiuscole diverse) e una pagina cancellata che sparisce dal registro. Poi prova a pubblicare una bozza con i segnaposto
da ogni strada (Pubblica dell'editor, scheda del contenuto, azione in blocco, Impostazioni dell'editor, salvataggio diretto con
`pubblica=1`): rifiutata con il messaggio, resta bozza. Compila i riquadri con `prove/zone-cli.php scrivi` (scrive l'albero come
farebbe una persona nell'editor), prima due su tre (rifiuto con "1 riquadro"), poi tutti, e pubblica dall'editor: la pagina esce
200 con il JSON-LD (Service con `name`, `serviceType`, `areaServed` City o AdministrativeArea, `provider` = la sede; `mainEntity`;
briciole Home > Servizi > zona), il widget Altre zone con le sole zone pubblicate, la sitemap, il titolo; home e Servizi senza nodi
in più; il filtro per servizio e Togli dal registro; il redattore fuori dal pannello Zone ma che scrive e pubblica la bozza con la
stessa regola; 1280 e 390 px senza scorrimento di lato.
1. Un sito installato col kit Attività (la prova usa `/servizi/` e `/contatti/`).
2. `node prove/prova-zone.js <base> <cartella CMS> <utente> <password> [cartella foto]`. Usa `prove/zone-cli.php` (elenco, azzera,
   crea, segnaposto, togli, scrivi, pubblica, pubblicabile, jsonld, sql, redattore) e `prove/sedi-cli.php`. Alla fine toglie le
   pagine per zona e le sedi che ha creato.
3. Atteso (2.28.0): 58 su 58, in radice e in cartella, su un sito nuovo e su uno aggiornato dalla 2.27.0.
Gli attacchi sono il gruppo 43 di `tools/sicurezza-prova.js` (con `CMS_DIR`): codice in servizio, zone, modelli e descrizione,
`../` nel modello del titolo (lo slug resta pulito), modello senza `%zona%`, 500 zone in un colpo, pagina del servizio inventata o
con SQL, 210 zone contro il limite di 200, pubblicazione con i segnaposto da ogni strada anche dall'amministratore e ripubblicazione
con il segnaposto rimesso, il segnaposto mai nel JSON-LD, redattore, senza token e da un altro sito.

## prova-seo-strumenti.js (2.29.0)

Gli strumenti SEO, come li userebbe una persona. Crea quattro pagine e un articolo di prova (fatti con l'editor, con la keyword
"vaso in terracotta") e due foto PNG minime nella libreria, poi: la Tabella SEO (SEO e AEO > Tabella SEO) con i semafori giusti
(Blog senza descrizione, "Chi siamo" con il titolo doppio, l'articolo a posto, la pagina dei vasi con un'immagine senza alt), i
filtri (solo problemi, tipo, ricerca, nessun risultato), la modifica nella riga di titolo per Google e descrizione salvata senza
ricaricare e letta sul sito (`<title>` e meta description), la revisione lasciata; nell'editor il riquadro **Collega** del
controllo SEO con le pagine suggerite, Copia il link (gli appunti del browser: il contesto ha i permessi `clipboard-read` e
`clipboard-write`), Inserisci nel Testo selezionato (prima senza un Testo selezionato, poi con), la riga dei link interni verde,
il link sul sito dopo Pubblica; la scheda classica con Copia il link; i dati per Google in più dalla scheda (Prodotto, How-to con
tre passi aggiunti dal pulsante, Video prima con un indirizzo `javascript:` rifiutato e poi giusto, "Nessuno" che toglie il nodo)
con i nodi nel JSON-LD del sito e Servizi identica al byte; la Vetrina accesa da Impostazioni > Addon e il Product della scheda
di un prodotto creato dalla riga di comando; Media > Senza alt (Nelle pagine e Nella libreria, due alt salvati senza ricaricare,
l'alt che esce sul sito, la colonna della tabella a 0); il redattore (menu con la sola Tabella SEO, seo.php e sedi.php chiuse,
salva dalla riga, apre Senza alt); 1280 e 390 px senza scorrimento di lato; la pulizia (pagine, articolo, prodotto, foto, alt,
redattore, Chi siamo e Blog come prima, la Vetrina com'era).
1. Un sito installato con il kit Attività (`prova-kit.js`; la prova usa `/servizi/`, `/chi-siamo/` e `/blog/`).
2. `node prove/prova-seo-strumenti.js <base> <cartella CMS> <utente> <password> [cartella foto]`. Usa `prove/seo-strumenti-cli.php`
   (sql, analisi, suggeriti, jsonld, tabella, alt_pagine, alt_libreria, alt_azzera, pagina, articolo, addon, prodotto, foto,
   foto_togli, redattore).
3. Atteso (2.29.0): 71 su 71, in radice e in cartella.
Gli attacchi sono il gruppo 44 di `tools/sicurezza-prova.js` (con `CMS_DIR`): codice nei campi della tabella e degli schema,
foto e video `javascript:`, `data:` e `http:`, 500 passi di how-to, senza token e da un altro sito, tipo `modelli` e id
inesistente, un alt per un file fuori dalla libreria, redattore (configurazione SEO, coordinate), keyword con codice nei
suggerimenti, alt con codice sul sito.

## prova-scorri.js (2.25.0)

Il widget **Scorri di lato** e le sue cinque disposizioni (pellicola, carte, fermo, tempo, profondita).
1. `php prove/pagina-scorri.php <cartella CMS> <foto> <foto>` (per esempio due WebP di `sito-plumecms/immagini/`): copia le foto
   in `<immagini>/prova-scorri/` e crea `/scorri-<disposizione>/` (testo, il widget con quattro pagine, due con la foto, testo),
   `/scorri-due/`, `/scorri-tutte/` e `/scorri-editor/` (solo un testo). Va rilanciato prima di ogni giro: la prova
   pubblica `/scorri-editor/` con il widget.
2. `node prove/prova-scorri.js <base> <utente> <password> [cartella foto]`. Per ogni disposizione, a 1280 e 390 px, senza tema e
   con Cosmo, Aria e Bottega in anteprima: la radice è larga quanto la finestra, la scena si ferma sotto la testata, scorre di
   lato fino all'ultima pagina, poi la pagina riparte in verticale; mai scorrimento di lato; contrasto di titolo e testo; con Tab
   dal link prima del widget si arriva ai cinque pulsanti, ognuno in vista, sopra a tutto e non coperto. Poi due widget nella
   stessa pagina, meno movimento e senza JavaScript (pagine una sotto l'altra), la tela dell'editor e il widget creato dal
   pannello (pagine aggiunte, Sposta su, trascinamento, Elimina, Linea del tempo con la data, il massimo di 12, Pubblica).
   `TEMI=,cosmo` e `DISP=pellicola,fermo` per provarne solo alcuni; `SCHERMATE=<cartella>` scrive anche le JPEG del manuale
   d'uso (`08-scorri-*.jpg`).
3. Atteso (2.25.0): 601 su 601, in radice e in cartella (`<base>` = `http://127.0.0.1:<porta>/test`).
Gli attacchi sono il gruppo 26b di `tools/sicurezza-prova.js` (con `CMS_DIR`), che usa `prove/scorri-cattivi.php` e salva la
pagina `/scorri-cattivi/`.

## Addon Prenotazioni, Eventi con iscrizione, Raccolta recensioni (2.0.0)

Ognuna su un sito nuovo installato con il kit Attività (`prova-kit.js ... attivita`, utente `prova`), con il server di
posta finto acceso: `python3 -I prove/smtp-finto.py <porta> <cartella posta> &`. La prova accende il suo addon da
Impostazioni > Addon e scrive il server finto in Impostazioni > Configurazione email da sola.

- `node prove/prova-addon-prenotazioni.js <base> <cartella CMS> <porta smtp> <cartella posta>`. Fa girare anche
  `prove/prenotazioni-cli.php` (posti a ore fisse: ora legale, fine mese, anticipi, ferie, pausa, doppia prenotazione,
  promemoria) prima di ogni prenotazione vera. Atteso: 60 su 60 con la 2.0.0, nella radice e con `CMS_CARTELLA=/test`;
  85 su 85 con la 2.1 (allegati .ics letti dalle email del server finto, prenotazione scritta dal pannello, colonne nuove
  su un sito della 2.0.0; provata nella radice).
- `node prove/prova-addon-eventi-iscrizione.js <base> <cartella CMS> <porta smtp> <cartella posta>`. Atteso: 45 su 45
  (2.0.0), 47 su 47 con la 2.1 (colonna `svolto_at` su un sito della 2.0.0, «1 evento concluso» una volta sola).
- `node prove/prova-addon-recensioni.js <base> <cartella CMS> <porta smtp> <cartella posta>` (accende per un momento
  anche Prenotazioni e, dalla 2.1, Eventi con iscrizione). Atteso: 39 su 39 (2.0.0), 51 su 51 con la 2.1 (inviti dopo gli
  eventi).
- `node prove/attacchi-addon-b.js <base> <cartella CMS> <porta smtp> <cartella posta>`: 80 attacchi (89 con la 2.1: la
  prenotazione scritta dal pannello, A18 e D2), ogni OK è un attacco respinto. Accende i tre addon e crea un redattore `red_addon`.

Usano `prove/addon-b-comune.js` (dalla 2.1 anche `allegati(email)` e `ics(testo, campo)` per gli allegati delle email) e `prove/addon-b-cli.php` (pagine con un widget, SQL di prova con `{p}` per il prefisso,
il cron frequente con l'orologio spostato in avanti). Due prove insieme vogliono due server di posta finti diversi: le
email si riconoscono dal destinatario, e le prove usano gli stessi indirizzi.

## prova-pannello-telefono.js (2.0.1)

Il pannello al telefono: apre ogni pagina del menu (sottovoci comprese) a 390x844 come amministratore e controlla che non
scorra di lato; per una pagina larga dice gli elementi più interni che escono dallo schermo. Pagine in più come quarto
argomento, separate da virgola; `LARGHEZZA=768` (o altro) per un'altra misura.
`node prove/prova-pannello-telefono.js <base> <utente> <password> [pagine in più]`. Atteso: tutto OK a 390, 768 e 1280 px,
anche con gli otto addon accesi (30 ottobre 2026: 81 su 81 con venti pagine interne).

## prova-ux-pannello.js (UX 2026-11)

Il pannello si legge nei quattro aspetti. Sceglie ogni aspetto da Il mio accesso, apre le pagine del menu e alcune schede
(SEO, Newsletter, Sicurezza, Consegna) e misura nel browser: testi almeno 4,5:1 (3:1 i grandi), bordi dei campi almeno 3:1
sul fondo intorno, segnaposto almeno 4,5:1, titolo di ogni riquadro in una fascia con fondo diverso dal corpo e testo almeno
4,5:1, pulsante della scelta file con l'aspetto del pannello, niente scorrimento di lato a 390 px. Alla fine rimette Aria.
`node prove/prova-ux-pannello.js <base> <utente> <password> [aspetti, es. aria,cosmo] [filtro delle pagine, regex]`;
`TUTTO=1` stampa anche gli OK. Atteso (1 novembre 2026, kit Attività): 1207 su 1207 senza addon, 1667 su 1667 con gli otto
addon accesi. Sul codice di prima (2.5.0) dava 773 su 1175. Non misura i fondi a gradiente né gli elementi trasparenti. Dal secondo giro UX (1 novembre 2026) prova anche la finestra di conferma del pannello in Editor > Temi (fuoco dentro, Esc,
pulsante rosso, nessun dialogo del browser): 1694 su 1694 con gli otto addon accesi.

## conferme-pannello.js (UX 2026-11)

Le conferme del pannello (`data-conferma`) non sono più `confirm()` del browser ma una finestra del pannello
(`pannello.js`). Una prova che accettava le conferme con `p.on('dialog', d => d.accept())` scrive
`pnConferme.on(p, d => d.accept())` (o `pnConferme.once`), con `const pnConferme = require('./conferme-pannello')`: il gestore
riceve lo stesso oggetto (`message()`, `type()`, `accept()`, `dismiss()`) per i dialoghi veri e per la finestra del pannello,
e `accept()`/`dismiss()` premono i suoi pulsanti. `pnConferme.ferma(p, true)` lascia la finestra aperta (per fotografarla:
`tools/manuale-uso-schermate.js`, foto 01-conferma), `pnConferme.ferma(p, false)` riprende. Le prove che ascoltano i dialoghi per scoprire un `alert()` iniettato
restano con `p.on('dialog')`.

## prova-bozze-vuote.js (UX 2026-11)

Le bozze vuote nel cestino dopo un giorno (giro del mattino, `cron_bozze_vuote()`). Crea dal pannello cinque bozze (articolo e
pagina vuoti, articolo con un testo salvato dall'editor, articolo con il titolo cambiato nella scheda, articolo vuoto appena
nato), le invecchia con `prove/bozze-cli.php`, preme Esegui adesso in Log cron e controlla che vadano nel cestino solo le due
vuote vecchie. `node prove/prova-bozze-vuote.js <base> <cartella CMS installato> <utente> <password>`. Atteso: 11 su 11.
Lascia le sue bozze nel cestino.

## prova-hero-pulsanti.js (2.0.2)

I pulsanti dell'Apertura si cliccano davvero. Prima `php prove/pagina-hero-pulsanti.php <cartella CMS> <url foto> > elenco.txt`
(una pagina per disposizione ed effetto della foto, 66, più `/hp-link-a-mano/` con i link scritti senza la barra). Poi
`node prove/prova-hero-pulsanti.js <base> elenco.txt`: per ogni pulsante l'elemento sotto il suo centro e sotto i due lati è il
pulsante, il link non è `#`, il clic porta alla pagina giusta; a 1280 e a 390 px. Con `TEMA=cosmo UTENTE=... PASSWORD=...` nelle
anteprime del tema. Atteso: 670 su 670, anche con Cosmo, Aria e Bottega (31 ottobre 2026); sul codice di prima della 2.0.2 la
pagina dei link scritti a mano dà KO (il pulsante punta a `#`).

## prova-scegli-media.js (2.1.0)

Scegli dai Media dappertutto, come una persona. Prepara da solo 130 immagini finte (`uploads/2026/10/scmp-*.png`), gli otto
addon accesi, una campagna, un corso. Per ogni campo immagine del pannello (SEO: immagine social, logo e immagine
dell'organizzazione, foto della persona; Social: le due immagini; Popup; Corsi; Eventi) apre la finestra, cerca, sceglie,
carica un'immagine nuova dalla finestra, salva dove serve, toglie con la X. Poi la scheda dell'articolo, Stile del sito (logo e
favicon), l'immagine della newsletter (indirizzo completo, cartella della newsletter), la Vetrina (foto aggiunte all'elenco),
la tastiera (Invio, frecce, Esc, fuoco che torna al pulsante, una sola fermata di Tab per la griglia), le 130 immagini a
pagine di 60 scorrendo, la tendina delle cartelle, l'indirizzo scritto a mano e il telefono (finestra a tutto schermo).
`CMS_DIR=<cartella del CMS installato> node prove/prova-scegli-media.js <base> <utente> <password>` su un sito con il kit
Attività. Atteso: 112 su 112 (31 ottobre 2026, su un sito nuovo e su un 2.0.3 aggiornato con il pacchetto unico).

## prova-scegli-link.js e attacchi-scegli-link.js (2.2)

Scegli dal sito, come una persona. `prove/scegli-link-cli.php` prepara da solo pagine e articoli di prova (`sl-*`, una pagina in
bozza, un titolo con `<script>`), una categoria, un tag, un redattore, gli otto addon accesi, un evento (e uno in bozza), un
prodotto, un corso; alla fine li toglie e rimette form, social e privacy degli addon com'erano. Per ogni campo link (editor:
Apertura, Immagine, Testo; Popup, Form, Newsletter, Social, SEO, Menu, privacy di Eventi e Prenotazioni) apre la finestra,
cerca, sceglie, salva e fa clic sul sito (indirizzo finale e 200); poi tastiera, bozza, telefono a 390 px, redattore, cambio
d'indirizzo con il redirect 301. Gli attacchi: senza login, senza token, da un altro sito, ricerche cattive, `javascript:`.
`CMS_DIR=<cartella del CMS installato> node prove/prova-scegli-link.js <base> <utente> <password>`, idem
`attacchi-scegli-link.js`, su un sito con il kit Attività, in radice e in cartella. Atteso: 80 su 80 in radice, 81 su 81 in
`/test`; attacchi 32 su 32 (31 ottobre 2026).

## prova-consegna-unica.js (2.1.0)

La consegna con il pacchetto unico di `tools/consegna.py`: controlla lo zip di consegna (pacchetto unico, zip completo, due
manuali, LEGGIMI), il manifest (solo voci che il motore 2.0.3 conosce, nessuna destinazione doppia, codice del CMS, Download
senza il manuale degli addon), poi lancia `prova-sito-plumecms.js` con il pacchetto unico e guarda il pannello aggiornato.
`node prove/prova-consegna-unica.js <base> <cartella CMS> <utente> <password> <plumecms-V-consegna.zip> <versione>`.
Provata su un 2.0.3 nuovo e su un 2.0.3 con le cinque parti del sito della 2.0.0 già applicate (il manuale degli addon sparisce
e `/scarica/manuale-uso-addon/` porta a `/scarica/manuale-uso/`), con il server a 64 MB (`php -d upload_max_filesize=64M
-d post_max_size=64M -S ...`): il pacchetto unico pesa circa 13 MB. Per provarla senza toccare `cms/VERSIONE` si costruisce
tutto in una copia del repository con una versione finta (2.0.9). Atteso: 13 su 13 (e 87 su 87 dentro, con il blocco Scegli dai Media del sito).

## prova-consegna-email.js e attacchi-consegna.js (2.1.0)

La consegna delle email (`includes/consegna.php`, Impostazioni > Consegna delle email). Su un CMS installato con il kit
Attività:
1. `python3 -I prove/smtp-finto.py <porta smtp> <cartella posta> &`;
2. `node prove/prova-consegna-email.js <base> <utente> <password> <porta smtp> <cartella posta> <cartella del CMS> <porta api finta>`;
3. `node prove/attacchi-consegna.js` con gli stessi argomenti.
Le prove scrivono nel `config.local.php` il blocco "prove della consegna" (`CMS_POSTA_API_PROVA`, `CMS_DNS_PROVA`,
`CMS_SNS_CERT_PROVA`), creano il DNS finto e il certificato SNS delle prove in `/tmp/plume-consegna-<porta api>` e accendono da
sole `prove/api-posta-finta.py` (Brevo, SES con la firma SigV4 ricalcolata, Mailgun) sulla porta api. Aiuti:
`prove/consegna-comune.js`, `prove/consegna-cli.php`. Atteso: 73 su 73 e 40 su 40 (31 ottobre 2026). Lasciano dati di prova.
## Le prove della 2.1 (in lavorazione): Google Drive e Dropbox, riservati fuori dagli elenchi, ripristino pulito

- **Server finti di Google Drive e Dropbox**: `python3 -I prove/server-cloud-finti.py gdrive <porta> <cartella> <redirect URI>`
  e lo stesso con `dropbox` (redirect URI separati da virgola, per esempio `http://127.0.0.1:8320/admin/oauth-ritorno.php`).
  Client di prova: Google `prova-plumecms.apps.googleusercontent.com` / `GOCSPX-prova-segreto-2026`, Dropbox `provadropbox2026` /
  `segretodropbox2026`. `GET /_stato` e `POST /_imposta` (vita dell'accesso, pezzo che fallisce, file per pagina) per le prove.
  **Non sono i servizi veri**: contro Google e Dropbox non si è provato (nessuna rete dalla sessione).
- `prova-addon-copia-altrove.js`: come prima più Google Drive e Dropbox. Porte: `PORTE_COPIA="ftp,ftps,webdav"` (di partenza
  8205-8207), `CLOUD_GOOGLE` e `CLOUD_DROPBOX` (8321, 8322). La prova scrive da sé nel config `CMS_COPIA_ALTROVE_LOCALE`,
  `CMS_COPIA_ALTROVE_CLOUD_PROVA` e `CMS_COPIA_ALTROVE_PEZZO` (pezzi da 256 KB) e li toglie alla fine. `SOLO=cloud` salta FTP e
  WebDAV. Atteso: 91 su 91 (31 ottobre 2026).
- `prova-addon-membri.js`: in più la scheda (riquadro "Area riservata") e gli elenchi pubblici (ricerca per titolo, sitemap,
  feed, llms) prima, da fuori e da membro. Su un sito nuovo.
- `attacchi-addon-a.js`: in più i gruppi 11 (OAuth: servono i server finti con il redirect URI del sito) e 12.
- `prova-copia-pulita.js` e `attacchi-copia.js`: due siti nello stesso database, A con `cms_` e B con `cms_b_`
  (`PREFISSO=cms_b_ node prove/prova-kit.js ...` per B). `node prove/prova-copia-pulita.js <base A> <cartella A> <base B>
  <cartella B> <utente> <password>`, idem `attacchi-copia.js`. Lasciano A come la sua prima copia; tolgono i collegamenti
  simbolici che creano.

## prova-ux-editor.js (controllo di UX, novembre 2026)

Le correzioni del controllo di UX e UI di editor, installatore e addon (`docs-sviluppo/ux-ui-2026-11-editor-addon-sito.md`),
provate nel browser: errori del database dell'installatore in italiano (su una copia non installata), fuoco da tastiera
visibile e non tagliato, widget della tavolozza aggiunti con Tab e Invio, ricerca vuota, nome di ogni campo delle schede di
un widget, finestra Immagini, contrasto dell'editor in Cosmo e Aria anche con l'opacità, anello dei colori globali, header
senza avviso H1 e senza indirizzo tecnico, avviso dell'editor al telefono, Agenda e Vetrina.
`node prove/prova-ux-editor.js <base con kit Attività e otto addon accesi> <utente> <password> [base di una copia non installata]`.
Atteso (con le scelte di Danilo del 1 novembre): 71 su 71, con la copia non installata, il database vuoto (quinto argomento, DBPASS
nell'ambiente) e la pagina /addon-tutti/ di `pagina-addon-a.php` (vedi in cima al file). Non installa e non salva niente; alla fine rimette Aria.

## prova-download-limite.js (2.6.0)

Download con un server dal limite basso: i giorni dei link riservati in un riquadro loro, il file troppo grande detto sotto
il campo prima dell'invio, il riservato caricato e in elenco, l'invio oltre `post_max_size` con un messaggio in parole (prima
"Token CSRF non valido"). Sito col kit, server avviato con `php -d upload_max_filesize=1M -d post_max_size=2M -S ...`.
Uso: `node prove/prova-download-limite.js <base> [utente] [password]`. 8 controlli.

## prova-test.js e attacchi-test.js

L'addon Test e questionari della 2.22.0 (`cms/addon/test/`, `docs-sviluppo/addon/test.md`).

1. Un CMS appena installato (`prova-install.js`, anche in cartella): va su un sito da buttare. Il server di posta finto:
   `python3 -I prove/smtp-finto.py <porta> <cartella posta> &`.
2. `node prove/prova-test.js <base> <cartella del CMS> <porta smtp> <cartella posta> [cartella foto]`: accende l'addon dal
   pannello, crea un test per tipo con la procedura in cinque passi, li fa come un visitatore (con e senza JavaScript, al
   telefono), controlla i risultati calcolati a mano, link, simulatore, statistiche, CSV, email, lista, automazioni,
   Riquadro in evidenza, Scegli dal sito, Duplica, Elimina, spento e riacceso. Usa `prove/test-cli.php`.
3. Subito dopo, sullo stesso sito: `node prove/attacchi-test.js <base> <cartella del CMS> <cartella posta>`.
   Lascia un redattore `red_test` e un test "XSS ...". Alla fine svuota `<prefisso>test_limiti` (lo fa da sola).
4. Atteso (2.22.0): tutto OK, in radice e in cartella.

2.23.0: `prova-test.js` ha la sezione D (domande sulla persona, risposta breve e completa, il risultato completo per email con
e senza newsletter, i tag alla conferma, l'innesco "Riceve un tag", le statistiche per gruppi con la soglia di 5, il CSV, un
test scritto con la 2.22.0 confrontato al byte con il codice di c3b99e9, estratto con `git archive` nella cartella
`addon/test-vecchio` del sito e poi tolto); `attacchi-test.js` il gruppo G. Atteso: 141 su 141 e 71 su 71, in radice e in cartella.

2.24.0: il pannello del test è fatto di carte che si aprono in finestre (`<dialog>`), con il telefono dell'anteprima: gli aiuti
di `prova-test.js` aprono le carte (`apriCarta`, `fatto`, `apriDomanda`) e trascinano con il mouse vero (`trascina`, SortableJS
con `forceFallback`). Sezione E: i tre modi (una per pagina, a pagine, tutte), la lavagna (trascinamento fra colonne e verso
"+ Pagina nuova", la tendina Pagina, Invio ed Esc con il fuoco che torna alla carta, i titoli), l'anteprima che cambia mentre
scrivi, i cinque passi di tutti e tre i tipi, "Anteprima" a 390 px, il sito pagina per pagina con e senza JavaScript, "Tutte
in una pagina", un test senza modo che resta una domanda per schermata. `attacchi-test.js` gruppo H: pagine maligne (chiavi
inventate, doppioni, titoli con HTML e script, 4 byte, 5000 pagine, modo inventato), CSRF e redattore. Atteso: 196 su 196 e
82 su 82, in radice e in cartella. `prova-ux-pannello.js` ha le pagine dei cinque passi (con una finestra aperta per passo,
`&apri=<finestra>`): con il filtro `a=test`, dopo `prova-test.js` (il test 1 deve esserci).

## prova-tag.js e attacchi-tag.js (2.23.0)

I tag dei contatti: scheda del contatto, azioni di gruppo e filtro dei Contatti, pagina Tag, segmenti (contati a mano), automazioni
(innesco "Riceve un tag", azioni "Aggiungi tag" e "Togli tag", con le email del giro nel server finto), form (passo 1, con e senza
doppia conferma), importazione (aggiungi e sostituisci), esportazione, telefono a 390 px.

1. Un CMS appena installato (`prova-install.js`, anche in cartella) e il server di posta finto:
   `python3 -I prove/smtp-finto.py <porta> <cartella posta> &`. Va su un sito da buttare (contatti `@tag-prova.it`).
   Su un sito dove ha già girato `prova-test.js` la pagina Tag non è vuota e la prova si ferma subito: va lanciata prima, o su un sito suo.
2. `node prove/prova-tag.js <base> <cartella del CMS> <porta smtp> <cartella posta> [cartella foto]`. Usa `prove/tag-cli.php`.
3. Subito dopo, sullo stesso sito: `node prove/attacchi-tag.js <base> <cartella del CMS>` (lascia il redattore `red_tag`).
4. Atteso (2.23.0): 57 su 57 e 25 su 25, in radice e in cartella.

## prova-robots-articoli.js (2.33.0)

robots.txt con una sola riga `Sitemap:` (all'indirizzo del sito, anche in cartella) e i vecchi indirizzi `/articoli/<slug>/`
con un 301 all'articolo, anche con una regola `start` su `/articoli/` nella tabella dei redirect (che resta valida per gli slug
che non sono articoli, e per le bozze). 14 controlli. Su un sito appena installato (serve l'articolo di partenza `/benvenuto/`),
radice e cartella: `node prove/prova-robots-articoli.js <base> <cartella del CMS>`. Mette e toglie i suoi redirect e la sua
bozza con `prove/redirect-cli.php`. Con la 2.32.0 dà 9 su 14 (i due difetti).

## prova-seo-plume.js (2.35.0)

Le correzioni SEO e AEO dell'audit di plumecms.it: llms.txt calcolato con le pagine (niente sezioni vuote, niente Glossario senza
termini, mai bozze né pagine nascoste a Google, quello scritto a mano che vince), i dati per Google "Programma" dalla scheda nel
browser (anche i valori cattivi e 390 px), la parola chiave delle pagine, le pagine dei pacchetti con `tldr`, `faq`, `keyword` e
`seo_schema`, la voce `seo` del manifest.
1. Un CMS installato con il kit Attività (`prove/prova-kit.js ... attivita ...`), radice o cartella.
2. `node prove/prova-seo-plume.js <base> <cartella del CMS> <utente> <password> [cartella foto]` (con `prove/seo-plume-cli.php`
   e `prove/seo-strumenti-cli.php`). Per il sito identico dopo l'aggiornamento: sul sito 2.34.0 col kit
   `SALVA_HTML=<file> node prove/prova-seo-plume.js ...` (salva sette indirizzi e esce), poi l'aggiornamento, poi
   `CONFRONTA_HTML=<file> node prove/prova-seo-plume.js ...` (confronta al byte e fa il resto).
3. Atteso (2.35.0): 42 su 42 in radice e in cartella; 49 su 49 con `CONFRONTA_HTML` dopo l'aggiornamento 2.34.0 -> 2.35.0.
   Alla fine toglie le pagine di prova e rimette llms e descrizione generale.

Gli attacchi sono il gruppo 49 di `tools/sicurezza-prova.js` (7, con `CMS_DIR`).

## prova-immagini.js (2.38.0)

I dati delle immagini: la scheda dell'immagine in Media (salva e rileggi, lunghezze, HTML scartato, indirizzo javascript: segnato
sotto il campo), Dove è usata e Rinomina il file, l'alt della libreria vinto dall'alt del widget, la didascalia della libreria solo
con l'interruttore, il JSON-LD ImageObject (anche dalla foto dell'Apertura, mai per una foto senza dati, nessun campo vuoto), og:image
con la cartella una volta sola, il nome leggibile al caricamento, Media > Dati delle immagini con i filtri e la correzione in posto,
la foto importata dall'AI con i crediti, `list_media` e `propose_media_data` via MCP con una chiave e Approva tutte nel pannello, il
redattore, 390 px.
1. Un CMS installato (col kit o senza), radice o cartella, e il server finto delle foto: `php -S 127.0.0.1:<porta> prove/foto-finte.php`.
2. `node prove/prova-immagini.js <base> <cartella del CMS> <utente> <password> <porta delle foto finte> [cartella foto]`
   (con `prove/immagini-cli.php` e `prove/ai-cli.php`; accende l'addon AI collegate e lo rispegne alla fine).
3. Atteso (2.38.0): 58 su 58 in radice e in cartella. Alla fine toglie pagine, dati e foto di prova.

Gli attacchi sono il gruppo 52 di `tools/sicurezza-prova.js` (13, con `CMS_DIR`).

## prova-asset-modelli.js (2.38.1)

I widget dei modelli escono con il loro stile. Su un sito col kit Attività: `node prove/prova-asset-modelli.js <base> <cartella CMS>`.
La prova chiama `php prove/asset-modelli-cli.php <cartella CMS>`: un Riquadro con immagine con la foto a sinistra nel riquadro
"Aggiungi sempre alla fine" (pubblicato) e uno con la foto a destra nel footer predefinito. Da visitatore, a 1360 e 390 px:
`widget.css` caricato una volta sola, foto a sinistra del testo e larga metà nel riquadro di fine articolo, a destra nel footer,
al telefono sopra (come nell'editor), niente scorrimento di lato, nessun errore; alla fine spegne il riquadro e controlla che
la home non abbia fogli o script ripetuti. Atteso: 11 su 11 in radice e in cartella; la 2.38.0 dà 5 su 11 (il difetto).

## prova-popup-editor.js

I popup costruiti con l'editor visuale (2.39.0): scheda con le due carte, "Apri nell'editor" e la tela con la finestra, popup
acceso con il disegno non pubblicato (non esce), disegno con Titolo, Testo, Immagine, Pulsanti con `#chiudi` e un Form pubblicato
dall'editor, comparsa dopo i secondi, X, Esc e `#chiudi` con la memoria dei giorni, Tab dentro la finestra, form con un errore che
riapre il popup, larghezze e quattro posizioni misurate, telefono a 390 px, schermo basso, finestra senza fondo, meno movimento,
elenco, versioni, Header e footer, eliminazione.

1. Un CMS con un form acceso (il kit Attività: `prove/prova-kit.js ... attivita ...`). Lascia popup e modelli di prova: va su un
   sito da buttare.
2. Per il popup a campi identico al byte: sul sito 2.38.0 un popup a campi acceso (id N), poi
   `node prove/prova-popup-editor.js impronta <base> N > prima.txt`, poi l'aggiornamento (`prove/prova-aggiornamento.js`).
3. `[PRIMA=prima.txt CAMPI=N] node prove/prova-popup-editor.js <base> <cartella del CMS> <utente> <password> [cartella foto]`
   (usa `prove/popup-cli.php`). Il `?v=` dei file cambia a ogni aggiornamento ed è l'unica cosa che il confronto toglie.
4. Atteso (2.39.0): 63 su 63 (62 senza PRIMA), in radice e in cartella. Con `php -S` dopo una copia dei file a mano opcache tiene
   i file vecchi: si riaccende il server (dal pannello Aggiornamenti il motore chiama `opcache_invalidate`).

## prova-password-reimposta.js

La password dimenticata dall'inizio alla fine, come un utente (2.39.1): login, "Password dimenticata?", email dell'amministratore,
l'email arriva al server di posta finto, il link dell'email apre "Scegli la password nuova" con i due campi e il pulsante visibili,
password corta, diverse e con il nome utente rifiutate con i campi ancora lì, salvataggio e ritorno al login con il messaggio,
login con la password nuova sì e con la vecchia no, il link usato una seconda volta non vale più, un token inventato e uno storto
con HTML danno "non è valido o è scaduto", un POST con un token inventato non cambia niente, telefono a 390 px senza scorrimento di
lato (anche "Password dimenticata"), nessun errore fatale nuovo in `logs/php-errori.log`. Alla fine rimette la password di partenza
con un secondo giro (link nuovo) e controlla che si entri.

1. Un CMS installato (anche senza kit), con l'utente `prova` e la password `Collaudo-Officina-2026` di `prova-install.js`.
2. `node prove/prova-password-reimposta.js <base> <cartella del CMS> <porta smtp> [utente] [password]`. La prova accende da sé
   `prove/smtp-finto.py` sulla porta data, mette quel server in Impostazioni > Configurazione email (resta lì: sito di prova),
   e all'inizio toglie i conteggi delle richieste di link (3 l'ora per email) e dei login sbagliati di quel sito, così si può rifare. Usa
   `prove/popup-cli.php` per leggere l'email dell'utente.
3. Atteso (2.39.1): 25 su 25 in radice e in cartella (base `http://127.0.0.1:<porta>/test`, cartella del CMS `.../test`) e sul sito
   aggiornato dalla 2.39.0. Sulla 2.39.0: 11 su 25 (14 KO: la pagina del link dà 500 con "Call to undefined function h()", i campi
   non ci sono, la password non cambia, quindi anche il login con la nuova, il rifiuto della vecchia, il link "già usato" e il log).

## prova-paginazione-seo.js

Le pagine degli elenchi per i motori di ricerca (2.39.2), leggendo l'HTML vero (richieste senza seguire i rimandi) e nel browser.
Semina 30 articoli `articolo-paginato-NN` nella categoria `pagine-prova` e con il tag `pagine-prova-tag`, la pagina "Blog di
prova" (`/blog-di-prova/`) fatta con l'editor e scelta come pagina del blog. Per il blog (3 pagine), la categoria (3) e il tag
(3, noindex): ogni pagina 200, canonical sul suo indirizzo (il tag noindex senza canonical), titolo con "Pagina N" diverso dalla
prima, robots come la prima, descrizione con "Pagina N di 3.", og:url uguale al canonical se c'è, JSON-LD della pagina con il suo
indirizzo, niente cartella due volte; `page/1/` in 301 alla prima; `page/4/`, `99`, `0`, `02`, `abc`, `-1` e un numero enorme in
404 vera. Poi: tag indicizzato da SEO e AEO con il canonical, "Paginazione: noindex" dalla pagina 2, separatore "|" e titolo per
Google scritto a mano, sitemap senza `page/N/`, Tabella SEO e `site_audit` senza doppioni (e un doppione vero che si vede), barre
doppie in 301, parametri con il canonical pulito, sitemap che segue "Articoli: noindex", titolo della home senza il nome due volte,
e nel browser il clic sul 3 della paginazione. Alla fine toglie quello che ha seminato e rimette la configurazione SEO di prima.

1. Un CMS installato (meglio col kit Attività), radice o cartella.
2. `node prove/prova-paginazione-seo.js <base> <cartella del CMS>` (base con la cartella se c'è: `http://127.0.0.1:<porta>/test`,
   cartella del CMS `.../test`). Usa `prove/paginazione-cli.php` (semina, blog-editor, seo, seo-salva, seo-rimetti, titolo-blog,
   doppio, audit, pulisci).
3. Atteso (2.39.2): 92 su 92 in radice e in cartella, con e senza kit, e sul sito aggiornato dalla 2.39.1. Sulla 2.39.1 (kit Attività in radice): 52 su 92 (40 KO: canonical, titoli, descrizioni e JSON-LD delle pagine 2 e 3 del blog, titoli uguali di categoria e tag, page/N/ oltre l'ultima in 301 invece di 404, tag indicizzato senza canonical, separatore e titolo scritto a mano, barre doppie, sitemap con gli articoli noindex, titolo della home con il nome due volte, i due controlli nel browser).

## prova-seo-proposte.js

Le proposte P1-P4 del controllo SEO (2.40.0), leggendo l'HTML vero (richieste senza seguire i rimandi) e nel browser. Semina con
`prove/paginazione-cli.php semina 30` (30 articoli, la categoria `pagine-prova` con la sua descrizione, il tag) e con
`prove/seo-proposte-cli.php` la pagina "Blog di prova" (`/blog-di-prova/`) scelta come pagina del blog, in cinque varianti:
- `articoli` (titolo, testo, Ultimi articoli con 10 per pagina e "Solo i pillar" spento), `griglia` (Griglia di articoli, numeri,
  15 per pagina), `senza` (titolo e testo): per ognuna tutte le pagine 200, il disegno che si vede, un solo H1, gli articoli giusti
  per pagina e tutti diversi, la paginazione con i link `page/N/` veri, canonical, titolo con "Pagina N", descrizione con "Pagina N
  di M.", Open Graph, JSON-LD con il suo indirizzo, `page/1/` in 301, oltre l'ultima 404, sitemap senza `page/N/`; nel browser il
  clic sul 2;
- `titolo` (solo il titolo, come la pagina Blog di partenza) e `classica` (scritta nella scheda): la vista standard come prima e,
  con il terzo argomento, **uguale al byte alla 2.39.2** (tolte le righe `og:` e `twitter:` nuove e i `?v=` dei file);
- P2: la descrizione della categoria nella pagina 1 e con "Pagina 2 di 3." nella 2; una descrizione con HTML, script e lunga esce
  pulita e tagliata; una categoria senza descrizione resta senza;
- P3: `og:*` e `twitter:card` su blog, categoria, tag (il tag noindex senza `og:url`), immagine predefinita e immagine della pagina
  del blog;
- P4: accende Eventi, Test e Vetrina; la sitemap ha l'evento fra 20 giorni, il test pubblicato e `/negozio/condizioni/`, non l'evento
  di 40 giorni fa, le bozze, i risultati; ogni pagina nuova della sitemap 200, index, canonical = loc, titoli e descrizioni non doppi.
Alla fine toglie quello che ha seminato, rimette gli addon come erano e il blog su `/blog/`.

1. Un CMS installato col kit Attività, radice o cartella.
2. `node prove/prova-seo-proposte.js <base> <cartella del CMS> [base della 2.39.2]`. Il terzo argomento, facoltativo, è un server
   con i file dello zip 2.39.2, lo stesso `config.local.php`, `install/.installato`, `moduli/addon-attivi.json` e la cartella
   `uploads` del sito (un collegamento): servono per i confronti al byte (in cartella anche lui con `/test`).
3. Atteso (2.40.0): 242 su 242 in radice e in cartella col terzo argomento (237 senza: i cinque confronti al byte saltano), e 237
   su 237 sul sito aggiornato dalla 2.39.2. Sulla 2.39.2 (kit Attività in radice, senza il terzo argomento): 131 su 232 (101 KO:
   il disegno del blog che non si vede e gli articoli 12 per pagina invece di quelli del widget, la paginazione della Griglia,
   l'elenco sotto il disegno, Open Graph e twitter:card assenti su blog, categorie e tag, la descrizione della categoria, la
   sitemap senza evento, test e condizioni, i due controlli nel browser).

## prova-mittente.js e il gruppo 57 degli attacchi (2.40.1)

Il nome del mittente nelle email deve arrivare al programma di posta esattamente come lo scrive chi usa il pannello. Ogni messaggio
si rilegge con la libreria standard di Python (`prove/leggi-mittente.py`: `email.policy.default`, `email.headerregistry`), come un
programma di posta: nome di From, To e Reply-To identico carattere per carattere, indirizzo giusto, nessun `MISSING_MAILBOX`,
nessun difetto di lettura, parole codificate di 75 caratteri al massimo, righe sotto 998, nessun Bcc, Cc o secondo To o Content-Type.
- A. unità (`prove/mittente-cli.php unita`): `posta_nome_indirizzo()`, `posta_leggi_indirizzo()`, `posta_oggetto()` e i messaggi
  composti dalle funzioni vere (`consegna_mime_intero()` e `posta_mime()`) con `[Bottega Rossi]`, `Rossi, Mario`,
  `Caffè "Da Mario"`, `Bottega Rossi`, `Pasta & Vino: il laboratorio`, un nome lungo non ASCII e uno con l'a capo dentro;
- B. per ogni via (SMTP verso `prove/smtp-finto.py`, `mail()` verso `prove/sendmail-finto.py`, Brevo, Amazon SES e Mailgun verso
  `prove/api-posta-finta.py`) e per ognuno dei cinque nomi scritti nel pannello come un utente (Impostazioni > Configurazione email):
  il nome salvato resta quello scritto; l'email di prova e l'avviso di prova; l'avviso "Accesso amministratore da un indirizzo nuovo"
  con un accesso vero (`mittente-cli.php nuovo-ip` fa sembrare nuovo 127.0.0.1); i cinque avvisi con il Reply-To del visitatore
  (`mittente-cli.php avvisi`: form, richiesta di prenotazione, Prenotazioni, Vetrina, che manda anche il riepilogo al cliente, e
  Iscrizioni agli eventi) con un nome del visitatore con caratteri speciali; la newsletter (`mittente-cli.php newsletter`:
  `newsletter_email()` con un mittente confermato e il campo "A"). Con Brevo si leggono `sender.name`, `replyTo.name`, `to[].name`.

1. Un CMS installato col kit Attività, radice o cartella. Il server del sito acceso con `sendmail_path` verso `prove/sendmail-finto.py`
   e la cartella `<lavoro>/mail`; senza spazi nel valore conviene uno script: `printf '#!/bin/sh\nexec python3 -I
   prove/sendmail-finto.py <lavoro>/mail "$@"\n' > sm.sh`, poi `php -d sendmail_path=$PWD/sm.sh -S ...`.
2. `node prove/prova-mittente.js <base> <utente> <password> <cartella del CMS> <porta smtp libera> <porta api libera> <lavoro>`.
   Accende da sé il server di posta finto e le API finte, scrive `CMS_POSTA_API_PROVA` nel `config.local.php` e lo toglie alla fine
   (toglie anche il blocco "prove della consegna" lasciato da `prova-consegna-email.js`);
   lascia un form "Prova mittente", invii, un mittente confermato `notizie@esempio.it` e la posta sul server finto (sito da buttare).
3. Atteso (2.40.1): 2144 su 2144 in radice e in cartella (kit Attività) e sul sito aggiornato dalla 2.40.0. Sulla 2.40.0 (kit in
   radice): 1771 su 2116 (345 KO: le funzioni nuove mancano, i nomi con `[ ] , : "` riletti male o senza indirizzo, le virgolette
   tolte, i Reply-To senza il nome del visitatore, Brevo con il nome senza virgolette). Se `prova-consegna-email.js` gira sullo stesso
   sito, va lanciata prima: questa prova manda centinaia di email, che contano nel limite orario della newsletter.

Gruppo 57 di `tools/sicurezza-prova.js` (serve `CMS_DIR`; server di posta finto su `SIC_SMTP`, di partenza 9318): a capo (CR, LF,
CRLF, `%0d%0a` scritto come testo, U+2028, U+0085, CRLF con To e Content-Type, CRLF con spazio) nel nome del mittente salvato dal
pannello, nel nome del visitatore dei cinque avvisi e nell'oggetto; un destinatario con a capo. Atteso: 34 controlli OK (16 sul nome del mittente, 8 sul visitatore, 8 sull'oggetto, il destinatario, il log), alla
fine la posta torna com'era. Sulla 2.40.0 (gruppo da solo): 7 KO, tutti sul nome salvato con gli a capo dentro; nei messaggi
nessuna intestazione in più anche lì (il nome con un a capo usciva codificato), quindi il gruppo 57 nella 2.40.1 è una difesa in più.

## prova-crm.js (2.49.0)

Il CRM interno (addon `crm`), nel browser come l'amministratore e come due commerciali (`marco` e `luca`, password
`Commerciale-Prova-2026`, creati da `prove/crm-interno-cli.php utente`).

1. Un CMS installato (anche nuovo, senza kit): va su un sito da buttare. Il server di posta finto acceso:
   `python3 -I prove/smtp-finto.py <porta smtp> <cartella posta> &`.
2. `node prove/prova-crm.js <base> <cartella del CMS> <porta smtp> <cartella posta> [cartella foto]`. Accende l'addon dal pannello,
   semina con `crm-interno-cli.php semina` un'iscritta con email ricevuta, apertura, clic, form e tag, fa partire le campagne e
   le automazioni con `crm-interno-cli.php campagna` e `giro`, il cron del mattino con `cron`.
3. Atteso (2.49.0): 115 su 115, in radice e in cartella. Controlla: un contatto creato nel CRM non riceve la campagna (né la
   coda né l'email), poi con il consenso registrato (registro dei consensi `crm_mano` con chi e la fonte) e con la doppia
   conferma sì; consenso senza fonte e su chi è in lista nera rifiutati; cronologia unica con i dati veri; trascinamento,
   "Sposta in" da tastiera, Persa senza motivo rifiutata, la finestra del motivo; trattativa vinta che manda il benvenuto ai
   clienti; email del mattino una volta sola; il commerciale che vede solo il suo (404 per gli indirizzi dell'altro, 403 per le
   pagine dell'amministratore, assegnazione forzata nel POST ignorata, contatti di nessuno con l'interruttore); 390 px; azioni
   "CRM: crea un compito" e "CRM: crea o sposta una trattativa"; innesco "supera un punteggio" e "compito chiuso con esito";
   "Crea compiti per chi ha cliccato" dal report; form del sito che fa nascere il contatto; segmenti sui campi del CRM; addon
   spento.

Gli attacchi sono il gruppo 66 di `tools/sicurezza-prova.js` (`prove/attacchi-crm.js`, serve `CMS_DIR`).

## prova-hubble-sito.js (2.43.0)

Hubble, lato sito: la firma dei pacchetti ufficiali e il collegamento a una console (finta).

1. Una chiave di prova: `python3 tools/firma_plume.py nuova-chiave /tmp/chiave`, poi `export PLUME_FIRMA_CHIAVE=$(cat /tmp/chiave/segreta.txt)`
   e `python3 tools/cms-pacchetto.py --aggiornamento` (gli zip escono firmati con quella chiave). La chiave vera non serve e non va
   mai nel repository.
2. Un sito 2.43.0 appena installato dallo zip (`prova-install.js`), con il server PHP a più processi (`PHP_CLI_SERVER_WORKERS=4`).
3. `node prove/prova-hubble-sito.js <base> <cartella del CMS> <porta console finta> <porta ufficiale finto> <porta smtp> <cartella di lavoro>`.
   La prova accende da sé la console finta (`prove/hubble-finta.php`), il sito ufficiale finto e il server di posta finto, scrive nel
   `config.local.php` il blocco `// prova-hubble-sito` (`CMS_HUBBLE_LOCALE`, `CMS_FIRMA_PLUME_PROVA` con la chiave pubblica di prova,
   `CMS_AGGIORNAMENTI_URL`, `CMS_GIRO_PROVA`) e lo toglie alla fine. Il sito resta alla versione finta successiva: per altre prove se
   ne installa uno nuovo.
4. Gli attacchi sono il gruppo 60 di `tools/sicurezza-prova.js` (serve `CMS_DIR`).

`prova-hubble-fase1.js` dalla 2.43.0: il config del sito vuole `define('CMS_FIRMA_PLUME_PROVA', '<chiave pubblica di prova>');` e la prova
va lanciata con `PLUME_FIRMA_CHIAVE` nell'ambiente (`hubble-cli.php pacchetto` rifirma i pacchetti finti): l'aggiornamento automatico
installa solo pacchetti firmati.

## prova-hubble-console.js e prova-hubble-mensile.js (console Hubble, 2.43.0 e 2.44.0)

1. Un sito installato (`prova-install.js`) che fa da console. Nel suo `config.local.php` (con `php prove/hubble-console-cli.php <cartella> config ...`):
   `CMS_HUBBLE_LOCALE` = `127.0.0.1:9761,127.0.0.1:9762,127.0.0.1:9763,127.0.0.1:9764`, `CMS_HUBBLE_HTTP` = true, `CMS_HUBBLE_CERT_HOST` =
   `127.0.0.1:9765`; poi `hubble-console-cli.php <cartella> accendi`. Un server di posta finto acceso (`prove/smtp-finto.py <porta> <cartella>`).
2. `node prove/prova-hubble-console.js <base> <cartella CMS> <utente> <password> <porta smtp> <cartella posta>`: atteso 143 su 143. Dalla
   2.44.0 `HUBBLE_PORTA=9860` nell'ambiente sposta i siti finti su 9861-9864 e il server TLS su 9865 (il config allora con quelle porte),
   per lanciarla accanto a un'altra.
3. `node prove/prova-hubble-mensile.js` con gli stessi argomenti (2.44.0): la home verso la console, azzerare il secondo fattore, il marchio,
   il rapporto del mese su uno storico seminato da `hubble-console-cli.php semina-mese <sito_id> <AAAA-MM>` e l'invio automatico provato con
   `hubble-console-cli.php mensile <timestamp>`. Non accende siti finti: usa il primo indirizzo di `CMS_HUBBLE_LOCALE`. Atteso 117 su 117, in
   radice e in cartella; va bene anche su una console 2.43.0 con l'addon già acceso e i file 2.44.0 copiati sopra (prova le colonne nuove).
4. Gli attacchi sono i gruppi 61 e 62 di `tools/sicurezza-prova.js` (`prove/attacchi-hubble.js`, `prove/attacchi-hubble-mensile.js`; serve `CMS_DIR`).
5. (2.45.0) `node prove/prova-hubble-245.js` con gli stessi argomenti: la presentazione in /hubble/ con le schermate, la versione
   nell'area personale, "Chiedi più siti" con i siti consentiti del pannello, il dettaglio dei semafori rossi e gialli. Vuole quattro
   indirizzi in `CMS_HUBBLE_LOCALE` (registra quattro siti finti senza accenderli, con le varianti `rossi`, `normale`, `gialli` di
   `hubble-sito-finto.php`; online, certificato e ora del rapporto li scrive nel database). Atteso 108 su 108. Gli attacchi sono il
   gruppo 63 (`prove/attacchi-hubble-245.js`).
6. (2.46.0) `node prove/prova-hubble-246.js` con gli stessi argomenti: la scadenza dell'ampliamento dei siti (pannello, striscia del
   portale, rinnovo, scadenza al volo e dal cron, promemoria). Vuole quattro indirizzi in `CMS_HUBBLE_LOCALE` (registra quattro siti
   finti senza accenderli); le date sono relative a oggi (`hubble-console-cli.php oggi`) e il tempo che passa si simula scrivendo
   `limite_scade` nel database, con il giro `hubble-console-cli.php scadenze`. Conta solo le email arrivate dopo la sua partenza.
   `FOTO=<cartella>` salva le schermate. Atteso 131 su 131 (con i siti oltre il limite ridotti a nome e indirizzo). Gli attacchi sono
   il gruppo 64 (`prove/attacchi-hubble-246.js`, 42; 43 con il redattore).
7. Le schermate della console (sito di plumeCMS e presentazione) le rifà `sito-plumecms/schermate-hubble.js`: istruzioni in testa al file.

8. (2.53.0) `node prove/prova-hubble-253.js <base> <cartella CMS>`: il Riepilogo con i grafici, la sezione Siti con i filtri e
   l'aggiornamento in blocco. Vuole quattro indirizzi in `CMS_HUBBLE_LOCALE` e `CMS_HUBBLE_HTTP` (come le altre); accende da sé tre siti
   finti sui primi tre indirizzi (il quarto resta spento: non raggiungibile) e li spegne alla fine. I quattordici siti del riepilogo li
   scrive nel database `hubble-console-cli.php semina-riepilogo <email>` (indirizzi *.demo.plumecms.it, niente server); la coda con la
   pagina chiusa si fa andare avanti con `hubble-console-cli.php lanci` (come il cron frequente). I siti finti leggono `versione.txt`,
   `disponibile.txt` ed `esito.json` nella loro cartella (versione, versione disponibile, esito del comando "aggiorna"). Non vuole la
   posta. `FOTO=<cartella>` salva le schermate. Atteso 126 su 126, in radice e in cartella. Gli attacchi sono il gruppo 70
   (`prove/attacchi-hubble-253.js`). Le schermate del capitolo 43 del manuale d'uso e `console-riepilogo.webp` del sito le fa
   `tools/manuale-uso-schermate-hubble.js <base> <cartella CMS>` sulla stessa console di prova.

9. (2.53.1) `node prove/prova-hubble-2531.js <base> <cartella CMS> <porta del sito ufficiale finto>`: la versione di arrivo vera (il caso
   della schermata di Danilo) e "Aggiorna comunque". Stessa console di prova-hubble-253.js; scrive da sé `CMS_AGGIORNAMENTI_URL` e
   `CMS_AGGIORNAMENTI_HTTP_PROVA` nel config (e li toglie alla fine), accende il sito ufficiale finto (`finto-ufficiale.php` con uno zip
   finto che dà la versione) e quattro siti finti; `esito-forza.json` nella cartella di un sito finto è l'esito di un "aggiorna" forzato.
   Gli attacchi sono il gruppo 71 (`prove/attacchi-hubble-2531.js`).
10. (2.53.1, lato sito) `PLUME_FIRMA_CHIAVE=<chiave di prova> node prove/prova-hubble-forza.js <base> <cartella CMS> <porta console finta>
   <porta ufficiale finto> <porta smtp> <cartella di lavoro>`: come prova-hubble-sito.js (sito appena installato, server a più processi,
   `releases/cms/plumecms-<V>-aggiornamento.zip` della versione del sito); pacchetto in attesa, modulo del sito, forza fuori dalla firma,
   ritorno indietro, pacchetto senza firma, forza nella risposta al rapporto. Con `VECCHIO=1` su un sito 2.53.0: forza ignorato.
11. (2.59.0) `node prove/prova-hubble-259.js <base console> <cartella console> <base sito> <cartella sito>`: lo spazio nel rapporto e la
   pulizia sicura dalla console, con una console vera e un sito vero (tutti e due installati da `prova-install.js`, la console con l'addon
   hubble acceso e `CMS_HUBBLE_CONSOLE_PROVA`). Scrive da sé `CMS_HUBBLE_LOCALE` e `CMS_HUBBLE_HTTP` nel config della console e
   `CMS_GIRO_PROVA` in quello del sito, semina il sito con `pulizia-cli.php semina` (pacchetti, snapshot, log, versioni dell'editor, e le
   cose che non si toccano mai: immagini non usate, cestino, copie, file dei contatti) e controlla che la pulizia tolga solo le prime.
   Atteso 73 su 73, in radice e in cartella. Gli attacchi sono il gruppo 75 (`prove/attacchi-hubble-259.js`: parte `console` sulla
   console, parte `sito` su un sito normale). Le schermate 43-spazio e 43-pulisci del manuale d'uso le fa
   `SOLO_SPAZIO=1 node tools/manuale-uso-schermate-hubble.js <base> <cartella CMS>` sulla console di prova-hubble-253.js.
12. (2.60.0) `node prove/prova-hubble-260.js <base console> <cartella console> <base sito> <cartella sito> <porta del registro finto>`:
   la copia a distanza (dal lancio, dal dettaglio e settimanale), la velocità della home, la scadenza del dominio, le email non partite,
   gli accessi al pannello e lo spazio nel tempo, con una console vera e un sito vero come prova-hubble-259.js. Accende da sé
   `prove/rdap-finto.php` sulla porta data (e usa la porta + 1 come servizio non ammesso), scrive nel config della console
   `CMS_HUBBLE_LOCALE`, `CMS_HUBBLE_HTTP`, `CMS_HUBBLE_RDAP_BOOTSTRAP` e `CMS_HUBBLE_DOMINIO_PROVA` (il sito di prova è su 127.0.0.1, che
   non ha un dominio) e semina il registro della posta e gli accessi del sito. Atteso 115 su 115, in radice e in cartella. Gli attacchi
   sono il gruppo 76 (`prove/attacchi-hubble-260.js`: parte `console` sulla console, parte `sito` su un sito normale).
13. (2.62.0) `node prove/prova-hubble-262.js <base console> <cartella console> <base sito> <cartella sito> <porta smtp> <cartella posta>`:
   note, promemoria (con l'email, letta da `smtp-finto.py` che la prova accende da sé sulla porta data), etichette e filtro per gruppo,
   finestra di manutenzione (comandi e lanci "in attesa della finestra", partenza quando si apre, "Ignora la finestra" con la seconda
   conferma), fuso e finestra dei siti nuovi in Account, con una console vera e un sito vero come prova-hubble-259.js più tre siti finti
   su un indirizzo chiuso (account `@hubble-262.it`). Scrive da sé `posta_smtp` nella console. Atteso 116 su 116, in radice e in
   cartella. Gli attacchi sono il gruppo 78 (`prove/attacchi-hubble-262.js`, solo sulla console: account `@hubble-attacco78.it`). La
   schermata 43-finestra del manuale d'uso la fa `SOLO_FINESTRA=1 node tools/manuale-uso-schermate-hubble.js <base> <cartella CMS>`.
14. (2.67.0) `node prove/prova-hubble-267.js <base console> <cartella console>`: il tema del tecnico. Basta la console (i siti sono
   seminati nel database con `semina-riepilogo`, indirizzi chiusi; account `@hubble-267p.it`). Carte dei temi, "Guarda come viene",
   scelta e salvataggio, aspetto cambiato in Riepilogo, Siti, dettaglio e rapporto, cliente con il tema del suo tecnico, contrasto
   misurato nel browser con ogni tema della cartella `temi/` (testi 4,5 a 1, segni dei semafori 3 a 1 e di tinta diversa), ritorno a
   quello di partenza identico, 390 e 768 px. Quello di partenza ha già alcuni testi sotto 4,5 (pulsanti viola, suggerimenti dei campi):
   la prova li scrive come `nota:` e non li conta. Atteso 72 su 72, in radice e in cartella. Gli attacchi sono il gruppo 83
   (`prove/attacchi-hubble-267.js`, solo sulla console: account `@hubble-attacco83.it`). La schermata 43-tema del manuale d'uso la fa
   `SOLO_TEMA=1 node tools/manuale-uso-schermate-hubble.js <base> <cartella CMS>`.
15. (2.71.0) `node prove/prova-hubble-271.js <base console> <cartella console> <porta ufficiale> <porta smtp> <cartella lavoro>`: la
   licenza dell'account e il marchio dell'agenzia. Prima si accende il sito ufficiale finto `prove/ufficiale-hubble-finto.php` sulla porta
   ufficiale con `UFH_DIR=<cartella lavoro>` (POST `/api/licenze.php?azione=hubble` restituisce `lic-<sha1(account|console)>.txt` di quella
   cartella, `rotto` lo fa rispondere 500; GET `/licenze/acquista|prova/` mostra i parametri) e un smtp finto sulla porta smtp. La prova
   cambia la chiave pubblica **solo nella console di prova** (`prove/licenze-cli.php <dir> metti-pubblica`), firma le licenze con la sua
   chiave di prova e scrive `CMS_AGGIORNAMENTI_URL` nel config: mai sul repository né su zip da consegnare. Account `@hubble-271p.it`.
   Pagina Licenze (stati, Acquista e prova con i parametri, Controlla adesso, Incolla, licenze dei siti dal rapporto con Omaggio e Non nota),
   limite alzato dalla licenza e tornato alla scadenza, licenza di prova senza tolleranza, omaggio senza data, marchio salvato ma non
   applicato senza il blocco, poi applicato al cliente (barra, titolo, piede, colori misurati 4,5 a 1, invito ed email con From e
   Reply-To, rapporto), anteprima `?come=cliente`, colonna Licenza del pannello. Atteso 94 su 94, in radice e in cartella. Gli attacchi sono
   il gruppo 88 (`prove/attacchi-hubble-271.js`, solo sulla console, sito ufficiale finto sulla porta `SIC_UFH`, predefinita 9558: rimette
   config, chiave pubblica e impronte alla fine).

## prova-white-label-270.js (2.70.0, Il tuo marchio)

1. Un sito installato da `prova-install.js` (amministratore `prova`) e `smtp-finto.py` acceso sulla porta data con la posta del sito
   puntata lì (`posta_smtp`), come per le altre prove delle email.
2. `node prove/prova-white-label-270.js <base> <cartella CMS> <porta smtp> [cartella foto]`: la licenza si finge con
   `prove/marchio-cli.php <cartella> licenza attiva|tolleranza|scaduta|nessuna|via [blocchi]`, che scrive una licenza firmata
   con la chiave di prova di `prove/licenza-prova.php` (mai nel prodotto). Senza blocco: pagina visibile, valori salvati, HTML delle pagine identico prima
   e dopo; con il blocco: nome, logo ridisegnato, colore misurato nei quattro aspetti, Informazioni, accesso, frase del sito, tre email,
   390 e 768 px; tolleranza, scaduta (torna plumeCMS con i valori tenuti), Togli il marchio. Atteso 56 su 56. Alla fine toglie licenza e
   marchio.
3. `CATTURA=<cartella>` scrive solo le pagine normalizzate: con il codice della versione prima sullo stesso sito si confrontano con
   `diff -r` (differenza attesa: la voce del menu "Il tuo marchio").
4. Gli attacchi sono il gruppo 86 di `tools/sicurezza-prova.js` (`prove/attacchi-white-label-270.js`, serve `CMS_DIR`).

## prova-hubble-247.js (2.47.0, Hubble solo su hubble.plumecms.it)

1. Gli zip: `python3 tools/cms-pacchetto.py --aggiornamento` (scrive anche i due zip della console in `releases/hubble/`).
2. Un sito installato dallo zip 2.47.0 (S) e uno dallo zip 2.46.0 (V), con lo stesso amministratore di `prova-install.js`.
3. `node prove/prova-hubble-247.js <base S> <cartella S> <base V> <cartella V> <zip 2.46.0> <cartella releases> <porta base>`: accende da sé
   la console finta (`hubble-finta.php`, porta base + 1) e un sito ufficiale finto che annota la serie chiesta (porta base + 2), e tocca il
   config dei due siti (blocco `// prova-hubble-247`, rimesso com'era alla fine). V viene aggiornato tre volte (fra un caso e l'altro torna
   alla 2.46.0 con i file dello zip 2.46.0). Atteso 49 su 49.
4. Gli attacchi sono il gruppo 65 di `tools/sicurezza-prova.js` (`prove/attacchi-hubble-247.js`, su un sito normale; sulla console di prova
   si salta).

**Le prove della console dalla 2.47.0**: il sito si installa dallo zip della console (`releases/hubble/hubble.plumecms-<versione>.zip`).
Le pagine che `prova-install.js` apre su un sito che non è hubble.plumecms.it **tolgono la console** (si spegne e la cartella si cancella):
dopo l'installazione si rimette `addon/hubble/` dallo zip della console (`unzip -o <zip> "addon/hubble/*"`) e poi si fa la preparazione
di sempre; `hubble-console-cli.php accendi` scrive nel config `CMS_HUBBLE_CONSOLE_PROVA`, che fa da console un sito di prova.
Se la costante si scrive a mano, si aspettano 3 secondi prima di rimettere la cartella: il server di prova (`php -S` con opcache)
rilegge il config dopo 2 secondi, e una pagina servita con il config vecchio toglie di nuovo la console. Per gli attacchi sulla
console (gruppi 61-64) il sito si prepara così, con l'addon spento e senza `CMS_HUBBLE_LOCALE` fisso (lo mettono i gruppi): su una
console preparata per le prove della console (con `CMS_HUBBLE_LOCALE` già scritto e la home che apre /hubble/) il gruppo 60 e qualche
controllo della home (2.27.0, 2.39.0) falliscono per l'ambiente, non per il codice.

## prova-crm-250.js (2.50.0)

Il CRM della 2.50.0 nel browser: email 1:1 (testo semplice, Message-ID con il codice, From con il nome dell'utente, intestazioni
iniettate, lista nera e "non contattare"), la casella IMAP dalle impostazioni (password cifrata), le risposte lette dal server finto
(codice, mittente, risposte automatiche, rimbalzi, doppioni, XSS, sola lettura), Oggi e Rispondi del commerciale, calendario (mese,
settimana, .ics, IDOR), link personale (codice sbagliato, rifatto, tolto), promemoria, importazione CSV e XLSX con l'anteprima, il
consenso e l'annullamento, esportazione con le formule neutralizzate, 390 px.

1. Un sito appena installato (anche senza kit), i server finti: `python3 -I prove/smtp-finto.py <porta smtp> <cartella posta> &` e
   `python3 -I prove/imap-finto.py <porta imap> <cartella imap> &`.
2. `node prove/prova-crm-250.js <base> <cartella CMS> <porta smtp> <cartella posta> <porta imap> <cartella imap> [cartella foto]`.
3. Atteso (2.50.0): 106 su 106. Sullo stesso sito dopo `prova-crm.js` si tolgono prima `giulia.neri`, `uscito.crm` e
   `gia.iscritta` `@crm-prova.it` (la prova li crea di nuovo).
4. Dalla 2.51.0 la parte dell'importazione e dell'esportazione è diventata il controllo dei rimandi (l'importazione è quella della
   newsletter): atteso 80 su 80. Il calendario lo prova con Prenotazioni spento.

## prova-crm-251.js (2.51.0)

Il CRM della 2.51.0, "niente doppioni": "Compiti" diventato "Attività" (menu, Oggi, pulsanti, l'azione delle automazioni) e i vecchi
indirizzi (302 senza memoria, 307 per un POST); l'importazione della newsletter con le colonne del CRM (abbinamento da solo, "solo nel
CRM" senza lista e senza consenso, commerciale per chi non ce l'ha, avvisi per commerciale e fase che non ci sono, formule, lista nera e
cancellati non toccati; con il consenso la fonte obbligatoria e nel registro, "Aggiorna" che sostituisce i dati del CRM); l'esportazione
della newsletter con le colonne del CRM; l'Agenda delle Prenotazioni con le attività (amministratore e commerciale, IDOR, prenotazioni
nascoste, clic verso la scheda, link personale in Attività, 390 px) e il calendario del CRM di nuovo con Prenotazioni spento; il passo
Email "personale" del commerciale (mittente, Reply-To, Message-ID, testo semplice, niente tracciamento, senza commerciale, a capo e Bcc
nel nome, "non contattare"); "Esce se risponde" con l'attività "Ha risposto"; il CRM spento.

1. Un sito appena installato (anche senza kit) dove `prova-crm.js` e `prova-crm-250.js` non sono passate (oppure tolti prima
   `gia.iscritta` e `uscito.crm` `@crm-prova.it`), i server finti come per la 2.50.0. L'addon Prenotazioni lo accende e lo spegne la prova.
2. `node prove/prova-crm-251.js <base> <cartella CMS> <porta smtp> <cartella posta> <porta imap> <cartella imap> [cartella foto]`.
3. Atteso (2.51.0): 105 su 105, in radice, in cartella e su un sito 2.50.0 aggiornato. Su una copia di un sito (file e database) il
   link personale del calendario ha l'indirizzo del sito di partenza: la prova lo legge con il suo percorso.

## prova-seo-263.js (la velocità della 2.63.0)

Pagine pronte (salvata e servita, ETag, Last-Modified e 304, nonce che cambia a ogni risposta e uguale a quello degli script, parametri
di tracciamento sì e gli altri no, cookie della sessione, sconosciuti e del CRM no, POST, HEAD, anteprima, Host e schema falsi, 404,
WebP, segnaposto del nonce nella pagina, chi è dentro il pannello, cambio fatto a mano nel database che resta fino allo svuotamento,
Aggiorna nella scheda che svuota, Svuota adesso, età massima, interruttore, scadenza dell'orario di apertura, la dashboard che non
svuota), fogli leggeri (mappa delle aperture, solo il foglio della disposizione usata, regole dei widget in linea e più leggere, la
Copertina uguale al pixel con e senza, spenti come prima), caratteri dal sito (server finto di Google, solo latino ed esteso, foglio
cattivo, Google che non risponde, carattere nuovo nello Stile, Torna ai caratteri), SEO e AEO > Velocità (Controlla adesso, tabella,
risposta media sotto 200 ms, limite di sei controlli, chiave non valida, sbagliata, giusta, solo dati del sito, risposta con codice
dentro, chiave tolta), 390 px, nessun errore JavaScript.

1. Un sito installato con `prova-install.js` (meglio col kit Attività), servito con `PHP_CLI_SERVER_WORKERS=4` (il controllo della
   velocità apre il sito stesso). La prova scrive in fondo al config `CMS_CARATTERI_URL`, `CMS_PAGESPEED_URL` e `CMS_VELOCITA_PROVA` e li
   toglie alla fine; accende da sola `prove/caratteri-finto.php` e `prove/pagespeed-finto.php` sulla porta data e la successiva.
2. `node prove/prova-seo-263.js <base> <cartella CMS> <utente> <password> [cartella foto] [porta, 9781]`.
3. Atteso (2.63.0): 95 su 95. Comandi di appoggio in `prove/seo263-cli.php`; gli attacchi del gruppo 79 in `prove/attacchi-seo-263.js`
   (con `SIC_VELOCITA`, predefinita 9795, la porta di un ascoltatore che non deve ricevere niente).

## prova-seo-266.js (gli strumenti di chi lavora della 2.66.0)

1. Un sito col kit Attività (`prova-kit.js`), servito con `PHP_CLI_SERVER_WORKERS=4`. Google e Bing sono finti: la prova accende da sola
   `prove/seo266-finto.php` sulla porta `FINTO` (9781 di partenza) e `prove/smtp-finto.py` sulla porta `SMTP_FINTO` (9782), scrive in fondo
   al config `CMS_SEO_FINTO` (e per un passo `CMS_AUDIT_CERT_GIORNI`) e li toglie alla fine. Usa la posta del sito (imposta l'SMTP finto).
2. `node prove/prova-seo-266.js <base> <cartella CMS> <utente> <password> [cartella foto]`.
3. Atteso (2.66.0): 83 su 83. Accende e alla fine spegne Vetrina, Recensioni, Membri, Corsi ed Eventi con iscrizione. Comandi di appoggio
   in `prove/seo266-cli.php`; la pulizia della console di Hubble si prova dal repository (`cms/addon/hubble`). Gli attacchi del gruppo 82
   in `prove/attacchi-seo-266.js` (accende `seo266-finto.php` sulla porta `SEO266_FINTO`, predefinita 9783).

## prova-licenze-268.js (le licenze della 2.68.0)

Le licenze da capo a fondo, nel browser: il sito ufficiale vende con il SumUp finto, il sito cliente compra, riceve, rinnova, scade.

1. Due siti installati con lo zip 2.68.0 e `prova-install.js`, serviti con `PHP_CLI_SERVER_WORKERS=4`:
   - il **sito ufficiale di prova** (meglio in radice), con l'addon copiato da `sito-plumecms/addon/licenze-vendita/` in `addon/` (o arrivato
     col pacchetto del sito) e nel config `CMS_SITO_UFFICIALE_PROVA` true, `CMS_SUMUP_URL` verso il SumUp finto
     (`http://127.0.0.1:<porta>`), `CMS_AGGIORNAMENTI_HTTP_PROVA` true e `CMS_LV_API_LIMITE` alto (per esempio 100000);
   - il **sito cliente** (meglio in cartella), con `CMS_AGGIORNAMENTI_URL` verso il sito ufficiale e `CMS_AGGIORNAMENTI_HTTP_PROVA` true.
2. Il SumUp finto acceso a mano: `SUMUP_FINTO_STATO=<file json> php -S 127.0.0.1:<porta> prove/sumup-finto.php` (checkout, widget finto
   `sdk.js`, carte salvate, addebito riuscito o rifiutato a comando con `/_prova/modo`).
3. `node prove/prova-licenze-268.js <base ufficiale> <cartella CMS ufficiale> <base cliente> <cartella CMS cliente> <porta SumUp> [zip di aggiornamento]`.
   Con lo zip di aggiornamento (`releases/cms/plumecms-2.68.0-aggiornamento.zip`) prova anche che un pacchetto riscrive i file delle
   licenze cambiati a mano ("File delle licenze riscritto (sempre)").
4. Atteso (2.68.0): 67 su 67 con lo zip, 60 su 60 senza. La prova mette nel cliente la chiave pubblica del sito ufficiale di prova
   (`licenze-cli.php metti-pubblica`, che aggiorna anche l'impronta in `includes/impronte.json`).

Comandi di appoggio in `prove/licenze-cli.php` (sul sito ufficiale: `pubblica`, `firma`, `rinnovi [data]`, `listino`, `sumup`,
`licenza <dominio>`, `scade <dominio> <data>`; chiavi e firme di prova: `metti-pubblica`, `firma-falsa`, `chiave-nuova`, `firma-con`; sul
cliente: `salva`, `chiedi`, `stato`, `impronte`). **Mai** firmare gli zip con una chiave di prova e mai toccare `PLUME_FIRMA_CHIAVE`.

Gli attacchi del gruppo 84 in `prove/attacchi-licenze-268.js`, da `tools/sicurezza-prova.js`: la parte del sito cliente gira su ogni sito
2.68.0 (cambia per un momento `includes/licenze-pubblica.txt` e lo rimette com'era); la parte del sito ufficiale solo se l'addon è acceso e
il config ha `CMS_SUMUP_URL` (accende un SumUp finto suo sulla porta del config se non risponde).

## prova-licenze-271.js (prove, omaggi e licenze Hubble della 2.71.0)

Licenze di prova, licenze omaggio e licenze dell'account Hubble, nel browser. Si prepara come `prova-licenze-268.js`, con due differenze.

1. I due siti si installano con lo zip 2.71.0. Il **sito ufficiale di prova** sta in radice. Il suo config ha, oltre alle costanti della 268:
   - `CMS_LV_CONSOLE_PROVA` = `console.prova.it`, la console Hubble ammessa nelle prove;
   - `CMS_AGGIORNAMENTI_URL` verso sé stesso, per il caso "il sito ufficiale si dà un omaggio".

   Il **sito cliente** sta in cartella.
2. Due server finti accesi a mano:
   - il SumUp finto, come per la 268;
   - il server di posta finto: `python3 -I prove/smtp-finto.py <porta> <cartella>`. La prova lo mette in Impostazioni del sito
     ufficiale, con l'indirizzo degli avvisi `danilo-avvisi@esempio.it`.
3. Si lancia così: `node prove/prova-licenze-271.js <base ufficiale> <cartella ufficiale> <base cliente> <cartella cliente> <porta SumUp> <porta smtp> <cartella posta>`.
4. Atteso (2.71.0): 89 su 89. La prova dura qualche minuto: le richieste pubbliche aspettano i 3 secondi minimi del modulo.

Che cosa prova:
- "Chiedi una prova", anche partendo da un blocco;
- una richiesta pubblica approvata e una rifiutata, con le email;
- la fine della prova;
- l'acquisto dopo la prova;
- una prova sopra la licenza pagata (anche il motore che toglie da solo i blocchi di prova finiti);
- una prova per blocco;
- l'omaggio sopra la licenza pagata: rinnovo fermato, "Licenza omaggio", Cambia l'omaggio, revoca, di nuovo omaggio;
- il sito ufficiale che si dà l'omaggio da solo;
- la prova, l'acquisto e l'omaggio di un account Hubble, con l'azione `hubble` e `licenze_leggi_hubble`;
- il sito che rifiuta la licenza Hubble;
- la parte `licenza` del rapporto a Hubble.

Comandi nuovi di `prove/licenze-cli.php`:
- sul sito ufficiale: `prova-scade <chiave> <data>`, `richieste`, `prove`;
- sul sito: `leggi-hubble`, `valuta-hubble`, `valuta-sito`, `hubble-licenza`.

Gli attacchi del gruppo 87 stanno in `prove/attacchi-licenze-271.js` e partono da `tools/sicurezza-prova.js`.
- **La parte del sito** gira su ogni sito 2.71.0. Cambia per un momento la chiave pubblica e poi la rimette com'era.
- **La parte del sito ufficiale** gira solo se l'addon licenze-vendita 2.71.0 è acceso. Va lanciata dopo almeno 3 secondi dalla
  pagina e consuma le 5 richieste pubbliche l'ora dell'IP 127.0.0.1. Quindi `prova-licenze-271.js` va lanciata **prima**, oppure
  su un altro sito ufficiale.

## Il motore delle licenze finto e le prove vecchie (dalla 2.69.0)

Dalla 2.69.0 newsletter e CRM hanno i limiti del piano gratuito (`cms/includes/limiti.php`):
- 1.000 contatti;
- un'automazione attiva;
- niente test A/B né report avanzati;
- un Commerciale;
- niente area `/crm/`;
- niente preventivi online, "Sul sito adesso" o casella collegata.

Molte prove vecchie usano queste funzioni, quindi si lanciano con la licenza di prova "tutto". Per esempio:
- `prova-importa.js` esporta 20.000 righe;
- `prova-automazioni.js` attiva più flussi;
- le prove del CRM 250-256 usano preventivi, casella e area.

Dalla 2.70.0 non c'è più un motore finto: le prove usano il motore vero (`includes/licenze.php`) con licenze firmate da una chiave
di prova (`prove/licenza-prova.php`, solo prove, mai nel prodotto: la coppia sta in una cartella temporanea fuori dal sito, la pubblica
va in `includes/licenze-pubblica.txt` del sito di prova con la sua impronta aggiornata). Su un sito appena installato:

```
php prove/limiti-cli.php <cartella CMS> motore
php prove/limiti-cli.php <cartella CMS> licenza '{"blocchi":["tutto"],"stato":"attiva"}'
```

Il primo comando mette la chiave pubblica di prova; il secondo scrive nel database una licenza firmata per il dominio del sito.
`licenza gratis` la toglie e torna il piano gratuito; `"stato":"tolleranza"` la fa scadere da 3 giorni, `"scaduta"` da 30 (oltre la
tolleranza). Senza licenza le prove vecchie di newsletter e CRM falliscono dove toccano un blocco: è voluto.
`tools/sicurezza-prova.js` va lanciato su un sito con la licenza "tutto". Il gruppo 85 cambia la licenza da solo e alla fine lo
lascia gratis.

## prova-limiti-269.js (i limiti del piano gratuito, 2.69.0)

1. Un sito appena installato (`prova-install.js`, amministratore `prova`). La prova mette da sola la chiave di prova e scrive le licenze firmate (file
   `licenze-prova-269.json` accanto alla cartella del CMS), accende il CRM e crea contatti seminati, automazioni "Limiti 269",
   utenti `comm269a` e `comm269b`: è un sito da buttare.
2. `node prove/prova-limiti-269.js <base> <cartella CMS> [cartella foto]`.
3. Tre giri:
   - **A, gratis**: 1.000 contatti, rifiuti da pannello e importazione, visitatore senza errori e coda, avvisi con "Sblocca",
     un'automazione attiva, A/B chiuso, un Commerciale, `/crm/` gentile, Vendite in anteprima; il riquadro nei quattro aspetti e a
     390 px;
   - **B, tutto sbloccato**: la coda entra, si aggiunge tutto;
   - **C, scaduta**: quello che c'è resta, il nuovo si ferma.

   Con la cartella delle foto salva `limiti269-riquadro.png` e `limiti269-finestra.png`, quelle del manuale d'uso.
4. Atteso (2.69.0): 57 su 57. Comandi di appoggio in `prove/limiti-cli.php`. Gli attacchi del gruppo 85 sono in
   `prove/attacchi-limiti-269.js`; si lancia da solo anche su un sito con meno di 1.000 contatti, con il CRM.

## prova-272.js (2.72.0, fogli leggeri per sito.css, sfondi, cose facili, clic sui contatti)

1. Un sito installato da `prova-install.js` con il kit Attività (amministratore `prova`), servito con `PHP_CLI_SERVER_WORKERS=4` (le
   pagine con le foto chiedono le misure mentre la pagina è aperta).
2. `node prove/prova-272.js <base> <utente> <password> <cartella CMS>`: A fogli leggeri (sito.css dentro la pagina, sotto 30 KB, stessi
   stili calcolati accesi e spenti), B foto di sfondo (una foto caricata con `seo261-cli.php foto`, la pagina di `sfondi272-cli.php`:
   preload, image-set, il telefono scarica la misura 480 e meno di un decimo, una foto senza misure come prima), C cose facili
   (`facili-cli.php stato [https]`, chiusura con Ho capito, ritorno, ancore, dashboard), D clic sui contatti (accende le Statistiche dal
   pannello, tre clic veri da un telefono, richieste a mano da robot e altri siti, il limite di 30 l'ora, il riquadro, addon spento).
   Atteso 64 su 64, in radice e in cartella. Alla fine le Statistiche restano spente, le pagine `s272-*` tolte, nessun avviso chiuso.
3. Gli attacchi sono il gruppo 89 di `tools/sicurezza-prova.js` (`prove/attacchi-clic-272.js`, serve `CMS_DIR`).

## 3.0.0: le prove dei gruppi nuovi
Ogni prova dei gruppi della 3.0.0 va su un sito suo, appena installato: le prove preparano dati (sedi, pagine, addon accesi o spenti) che cambiano quello che le altre si aspettano. Sullo stesso sito, per esempio, la prova dei locali dopo quella del nucleo non trova più la mappa della zona servita. La batteria intera degli attacchi va su un sito nuovo col kit (prefisso del pannello `''`, server con `router-php-s.php`): i gruppi 2.9.0, 2.14.0 e 2.50.0 non si possono ripetere sullo stesso sito.

### prova-300-nucleo.js (3.0.0, le capacità nuove dell'editor)

Quando si vede, testi diversi per chi arriva, dati del sito, sezioni globali, disegni delle schede, prova A/B, Scrivi con l'AI. Nel
browser come una persona: editor, pannello e sito a 1280 e 390 px, tastiera, aspetto chiaro e scuro.

```
node prove/prova-300-nucleo.js <base> <cartella del CMS> [porta del servizio AI finto, 9812]
# in cartella: node prove/prova-300-nucleo.js http://127.0.0.1:9805/test /percorso/del/sito/test
```

- Vuole un sito col **kit Attività** (`prove/prova-kit.js`): Ultimi articoli ha bisogno di articoli pubblicati. Su un sito senza kit
  dà KO, non è un difetto.
- Accende da sola `prove/ai-finto.php` sulla porta data e lo spegne alla fine; scrive `CMS_AI_PROVA` nel `config.local.php` del sito.
- Entra come `prova` / `Collaudo-Officina-2026`; crea il redattore `redattore300` (ruolo `editor`).
- Lascia pagine `p300-*`, modelli "di prova 300" e prove A/B sul sito: si lancia su un sito di prova, mai su quello delle schermate.
- 100 controlli. Fra questi: la home senza segni del nucleo, la sezione globale in tre pagine cambiata una volta, l'inserimento dal
  pannello Sezioni, prima visita e ritorno con e senza consenso, 16 visitatori finti per la prova A/B, i robot non contati, la chiave
  dell'AI mai visibile e cifrata nel database, lo script tolto dalla proposta, il limite di richieste.

## attacchi-300-nucleo.js (gruppo 90 degli attacchi)

Agganciata come gruppo 90 in `tools/sicurezza-prova.js`, oppure da sola:

```
node prove/attacchi-300-nucleo.js <base> <cartella del CMS> [porta del servizio AI finto, 9813]
```

54 attacchi: segnaposti e titoli con HTML, valori di condizioni e testi diversi fuori dalle scelte, sezione globale che punta a un
header, a una scheda, a un id che non c'è, a sé stessa o a una bozza, disegno della scheda che punta a una globale, prova A/B gonfiata
(robot, clic da un altro sito, tipi inventati, chi non ha visto la pagina, prova chiusa, sezione non valida), chiave dell'AI cercata in
pagine, dati dell'editor, risposte e registri, indirizzi pericolosi per il servizio dell'AI, accesso anonimo, redattore che prova le
azioni dell'amministratore. Accende per la durata l'addon Statistiche (per i clic) e lo rimette com'era. Con `SIC_AI_FINTO` si cambia
la porta del servizio finto quando gira dentro la batteria. Alla fine svuotare `<prefisso>sicurezza_tentativi`.

**Attenzione:** la batteria completa oggi si ferma al gruppo 2.50.0 (casella IMAP) anche sulla 2.72.0, quindi i gruppi dopo, il 90
compreso, non partono: il gruppo si prova da solo.

## schermate-300-nucleo.js (le schermate del manuale d'uso)

```
node prove/schermate-300-nucleo.js <base> <cartella del CMS> [cartella di uscita] [porta del servizio AI finto, 9814]
```

Su un sito col kit Attività **appena installato**: prepara da sola gli esempi di Studio Faro e scrive le 12 schermate
`cms/docs/immagini/manuale-uso/300-nucleo-*.jpg` (JPEG qualità 55, 1280x800, circa 800 KB in tutto).

## nucleo-cli.php e ai-finto.php

- `php prove/nucleo-cli.php <cartella CMS> <comando>`: prepara i dati delle prove. Comandi: `pagina`, `modello`, `albero`,
  `modello-albero`, `impostazione`, `sql` (`{p}` = prefisso), `svuota` (pagine pronte), `ab-contatto`, `ab-numeri`, `sede`, `config`,
  `utente`, `addon`. L'elenco con gli argomenti è in testa al file.
- `prove/ai-finto.php`: un servizio di AI finto con i due formati (`/v1/chat/completions` con `Authorization: Bearer`, `/v1/messages`
  con `x-api-key`). Chiave giusta `chiave-di-prova`; scrive l'ultima richiesta in `AI_FINTO_DIR/ultima.json` (senza la chiave); "ERRORE500"
  nel testo risponde 500, "LENTO" aspetta 35 secondi; la proposta contiene apposta uno `<script>`, che il CMS deve togliere. Le prove lo
  accendono da sole.

### prova-300-vendere.js (3.0.0, i widget per vendere)

```
node prove/prova-300-vendere.js <base> <cartella del CMS> <porta smtp> [utente] [password]
# es. node prove/prova-300-vendere.js http://127.0.0.1:9825 /percorso/sito 9827
#     node prove/prova-300-vendere.js http://127.0.0.1:9824/test /percorso/sito/test 9826   (in cartella)
```

Prepara da sé il sito con `prove/vendere300-cli.php` (Vetrina accesa con tre prodotti, uno con le taglie e una esaurita; il file
riservato "guida-prova" in Download; Statistiche accese; le pagine `/v-preventivo/`, `/v-prezzi/`, `/v-config/`, `/v-calc/`,
`/v-calc-esempi/`, `/v-trova/`, `/v-buono/`, `/v-insieme/`, `/v-config-vetrina/`, `/v-scarica/`, `/v-paypal/`, `/v-editor/`,
`/v-tutti/`), accende il server di posta finto (`prove/smtp-finto.py`) sulla porta data e lo mette in Impostazioni, Configurazione
email (resta lì: va su un sito di prova). Lascia sul sito il redattore `vv_prova_red` e qualche invio e buono di prova.

Controlla: tutte le pagine a 1280 e 390 px (200, widget, niente scorrimento di lato), foglio e script solo dove servono; tema chiaro
(Aria) e scuro (Cosmo) in anteprima con il contrasto almeno 4,5; preventivo tutto da tastiera con l'invio vero, il totale rifatto dal
server uguale a quello visto e l'avviso; prezzi annuali da tastiera e i dati per Google; configuratore (invio con il prezzo del server,
dati per Google) e dalla Vetrina (variante esaurita non sceglibile, carrello); calcolatore (15 calcoli: browser e motore PHP danno lo
stesso risultato); Trova (un risultato, il fuoco, il conteggio); buono (richiesta, pannello, email con il link nella cartella giusta,
pagina da stampare con il messaggio in testo e noindex, firma sbagliata 404, uso in due volte, buono finito); Scarica (doppia
conferma con un indirizzo nuovo a ogni giro, poi il file); Spesso scelti insieme (totale, tastiera, carrello); pulsante di pagamento
(link e form con i campi e il target giusti senza mandare niente a PayPal, CSP con `form-action`, tastiera, 44 px); editor (widget dalla
tavolozza, esempio nella tela, titolo cambiato, pagamento senza conto con l'avviso solo nella tela, pubblicato); redattore che non
cambia conto e link; nessun errore fatale nel log. Risultati della 3.0.0: 74/74 in radice, in cartella e sul sito col kit dallo zip.

Con `SCHERMATE=<cartella>` scrive prima le 13 schermate del manuale d'uso (`300-vendere-*.jpg`, JPEG 55, larghe 1280): si lancia su un
sito col kit Attività appena installato, con `SCHERMATE=cms/docs/immagini/manuale-uso` (75 controlli).

### attacchi-300-vendere.js (gruppo 91 di tools/sicurezza-prova.js)

Lo lancia `tools/sicurezza-prova.js` con `CMS_DIR`. Prepara le pagine da sé (stessi comandi di `vendere300-cli.php`), lascia le pagine
`/va-*/` e qualche buono. Gli invii li manda come un visitatore senza JavaScript, con la domanda di controllo risolta. 31 controlli:
configurazioni manomesse e scadute, risposte inventate, totale finto nel ritorno, prezzo mandato a mano, Origin e Sec-Fetch-Site di un
altro sito, ritorno verso un altro sito, metodi e azioni strani (405/404), 24 formule cattive, formula con codice nella pagina, buoni
(importi storti, HTML nei nomi, link inventati, uso contemporaneo, buono finito, senza gettone, redattore, Origin), Spesso scelti
insieme con prodotti fuori dalla configurazione, Scarica con un altro file o un'email con intestazioni, conteggi del Trova senza firma,
pulsante di pagamento con link, importi e conti storti, redattore che prova a cambiare conto e link.

### 3.0.0, gruppo "locali"

- `prova-300-locali.js` (99 controlli): i dieci widget nel browser come amministratore e come visitatore. Editor (tavolozza, un
  clic, tela, Pubblica), la pagina con tutti e dieci al computer e al telefono in tema chiaro e scuro (niente scorrimento di lato,
  dati per Google senza @id doppi), WhatsApp (link, fumetto, crocetta, "riduci il movimento"), Orario (filtri con e senza
  JavaScript, stampa), Calendario degli eventi (addon Eventi, giorno, .ics, evento scritto a mano con il nodo Event), Arriviamo da
  te? (sì, forse, no, Invio da tastiera, HTML come testo, CAP chiesti nel pannello con le Statistiche), Zona servita (mappa solo al
  clic), Calendario disponibilità (giorni dal pannello, tocchi e tastiera, richiesta vera con l'avviso per email, date occupate,
  conferma), Piantina (pannello con trascinamento, tavolo da tastiera, tavolo già chiesto da chi aveva la pagina aperta, persone
  oltre i posti, rifiuto che libera il tavolo), Lista d'attesa con un evento pieno (email, già in lista, posto liberato offerto da
  solo alla visita, preso con l'iscrizione dell'addon, link usato due volte, offerta scaduta), lista libera con "Avvisa il primo",
  Posti rimasti, Biglietto (.vcf, QR), addon Eventi e Prenotazioni spenti e accesi, il redattore fuori dal pannello.
  Prima: `python3 -I prove/smtp-finto.py <porta> <cartella posta> &`.
  Uso: `node prove/prova-300-locali.js <base> <cartella del CMS> <porta smtp> <cartella posta>` su un sito appena installato
  (utente prova). Con `SCHERMATE=<cartella>` scrive le schermate `300-locali-*.jpg` del manuale d'uso (su un sito col kit Attività).
  Aiuti da riga di comando in `locali300-cli.php` (pagine di prova, eventi, piantine, giorni, liste, offerte, servizio delle
  Prenotazioni, redattore, pulizia). La prova cambia la posta in Impostazioni (server finto) e lascia spenti Eventi, Prenotazioni e
  Statistiche.
- `attacchi-300-locali.js`: gruppo 93 di `tools/sicurezza-prova.js` (81 attacchi): CAP con codice, date impossibili, configurazione
  firmata cambiata, tavoli già presi e cinque richieste nello stesso istante, richieste da altri siti, pagina di ritorno verso fuori,
  liste riempite dai robot (esca, captcha, limite, 500 persone), vCard con a capo nei campi, .ics di eventi in bozza, link del posto
  liberato usati due volte o scaduti, il redattore sulle pagine e sulle azioni del pannello, gettone CSRF, HTML nelle note e nei
  nomi delle piantine.

### prova-300-contenuti.js e il gruppo 94 degli attacchi (3.0.0, i widget dei contenuti e dei dati)

Gli undici widget del gruppo "Contenuti e dati": Ricetta, Chi ha scritto, Sfoglia il PDF, Lettore audio, Mappa del sito,
Grafico dai tuoi dati, Tabella che si cerca, Numeri dal vivo, Glossario nei testi, Barra di lettura, Risposte dal sito.

1. Un sito appena installato con il kit Attività (`DBPASS=... node prove/prova-kit.js <base> attivita <db> <foto>`, amministratore
   `prova`), in radice o in cartella (base con la cartella, server con `CMS_CARTELLA=/test`). La prova prepara il sito da sola con
   `prove/contenuti300-cli.php <cartella CMS> prepara`: un PDF, un MP3 e due CSV nel Download (`uploads/scaricabili/`), un MP3 in
   `uploads/audio/` (con `ffmpeg`, se c'è, un suono vero di 20 e 12 secondi; senza, un'intestazione MPEG ripetuta), due termini
   nel glossario, il profilo pubblico dell'utente 1 ("Anna Rossi"), e le pagine `/c300-*/` e l'articolo `/c300-ricetta/`.
   Va su un sito da buttare.
2. `node prove/prova-300-contenuti.js <base> <cartella CMS> [cartella foto]` (utente e password con `UTENTE` e `PASSWORD`, di
   partenza `prova` e `Collaudo-Officina-2026`). Con `SCHERMATE=<cartella>` scrive anche le schermate del manuale d'uso
   `300-contenuti-*.jpg` (JPEG 55, 1280 px): si fanno su un sito col kit appena installato.
   Controlla: tutto senza JavaScript (ricetta, lettore del browser, grafico SVG del server, tabella intera, risposta alla domanda
   dal modulo); a 1280 e 390 px porzioni e dosi, caselle, tabella (pagine, ricerca, filtro, ordinamento, schede al telefono),
   fumetto del grafico e tabella dei dati, lettore audio (ascolta, 15 secondi, velocità, capitoli, trascrizione, puntate), PDF
   (riquadro o copertina); indirizzi del PDF e dello scaricamento con la cartella; i dati per Google letti e controllati campo per
   campo (Recipe, PodcastEpisode con AudioObject, Person senza doppioni, due ricette con due @id); numeri veri (letti anche da
   riga di comando), addon spento e numeri privati; mappa senza noindex e bozze; grafici di sei tipi e da CSV ("1.350" = 1350),
   trame; tabella da CSV di 120 righe; nell'articolo glossario (una volta, non nei titoli né nei link, al passaggio e al tocco,
   Esc), barra di lettura sotto l'intestazione fissa con i minuti e "Torna all'inizio", autore dal profilo senza il riquadro
   automatico doppio; tastiera; meno movimento; risposte (domanda frequente di un'altra pagina, nessuna risposta contata senza
   email e telefono, limite di 30 all'ora); contrasto dei testi nel tema di partenza, Aria, Cosmo e Bottega; nell'editor la tela,
   gli undici widget aggiunti dalla tavolozza come un utente, il PDF scelto dalla tendina, Pubblica e la pagina sul sito.
   L'audio: `php -S` non risponde alle richieste a pezzi (Range) e il browser non sa spostarsi nel file; la prova dà l'audio al
   lettore come blob prima di provare i salti (su Apache e Nginx non serve).
3. Gli attacchi: `tools/sicurezza-prova.js` li chiama da `prove/attacchi-300-contenuti.js` (gruppo 94) con `CMS_DIR`. CSV con
   formule e HTML, tabelle enormi (5000 righe e 50 colonne, oltre 2 MB, incollate oltre 5000 caratteri), numeri impossibili,
   audio finti con PHP, percorsi con `..` e indirizzi di altri siti, PDF con JavaScript (anche con i nomi in `#xx`), allegati,
   XFA e Launch, glossario con HTML e `</script>`, domande con SQL e script, a elenco e lunghissime, esca, link `javascript:` e
   `data:`, il redattore che prova ad accendere i numeri privati. Lascia nel cestino le pagine `/a300-*/`.
4. Atteso (3.0.0): prova 133 su 133 in radice e in cartella; gruppo 94 30 su 30 (con un redattore suo, `a300_red`, creato e
   tolto dal gruppo); sul sito aggiornato dalla 2.72.0 le pagine di prima uguali. La prova rimette il riquadro "Aggiungi sempre
   alla fine" com'era (le prove del gruppo 22 lo vogliono così).

### prova-300-coinvolgere.js (3.0.0, i widget per coinvolgere e navigare)

```
node prove/prova-300-coinvolgere.js <base> <cartella del CMS> [utente] [password]
# es. node prove/prova-300-coinvolgere.js http://127.0.0.1:9840 /percorso/sito
#     node prove/prova-300-coinvolgere.js http://127.0.0.1:9841/test /percorso/sito/test   (in cartella)
```

Prepara da sé il sito con `prove/coinvolgere300-cli.php`: foto di prova fatte con GD e un video WebM di 12 secondi in
`uploads/wc-prova/` (il Chromium delle prove non ha H.264), la lista "Amici della bottega" con cinque iscritti attivi, il form
"Richiesta prova" (cinque campi), due popup costruiti con l'editor e spenti ("Pannello servizi" e "Pannello contatti"), il menu
"Menu grande prova" e le pagine `/c-barra/`, `/c-menu/`, `/c-pannello/`, `/c-passi/`, `/c-sondaggio/`, `/c-idee/`, `/c-storie/`,
`/c-video/`, `/c-link/` (header e footer su Nessuno), `/c-obiettivo/`, `/c-tutti/`. Dopo aver scritto le pagine svuota le pagine pronte
(`pp_svuota`), altrimenti si leggono pagine vecchie. Lascia sul sito voti, idee (con titoli diversi a ogni giro) e un invio del form.

Il video lo serve la prova a pezzi (Range) con `page.route`: `php -S` non risponde a pezzi e Chromium non salta a un minuto di un video
senza `Accept-Ranges`, anche se lo ha tutto.

Controlla: tutte le pagine a 1280 e 390 px (200, widget, niente scorrimento di lato), foglio e script solo dove servono (non nella
home) e lo script con `defer`; barra (rotazione con `aria-hidden`, pausa da tastiera con `aria-pressed`, chiusura senza spostamenti
al ricaricare, "meno movimento"); menu grande (mouse, frecce, Esc con il fuoco che torna, tendina normale, telefono); pannello laterale
(finestra con il nome, Tab che resta dentro, Esc, link `#pannello-...`, velo, senza JavaScript con `:target`); modulo a passi (Avanti
che controlla, Invio, riepilogo, Indietro con le risposte, invio vero negli Invii dei form, senza JavaScript intero); sondaggio (voto
da tastiera, database, pannello, ricarica, stesso browser senza memoria, risultati a fine sondaggio, senza JavaScript con il 303);
idee (privacy solo con l'email, proposta, "Da approvare" nel database con il titolo come testo, non visibile prima dell'approvazione,
pannello, approvazione, voto, stato Fatto con la risposta); storie (cerchi, apertura da tastiera, frecce, video, avanzamento a tempo,
tieni premuto, Esc con il fuoco e i cerchi visti, "meno movimento" al telefono, tocco, senza JavaScript in galleria); video (capitolo
che salta a 0:04 ed è l'attuale, pulsante a tempo, sottotitoli come traccia con tre righe e trascrizione, VideoObject con tre Clip,
esterno senza richieste prima del clic e con youtube-nocookie dopo); raccolta link (senza header e footer, un h1, pulsanti di almeno
44 px, clic contati, pannello); obiettivo (a mano, dalla lista, dagli invii del form, coriandoli, niente coriandoli con "meno
movimento"); contrasto almeno 4,5 in Aria e Cosmo in anteprima; editor (dieci widget nel gruppo Coinvolgere, il sondaggio con un clic
entra con l'esempio, la domanda cambiata si vede nella tela); nessun errore JavaScript. Risultati della 3.0.0: 69/69 in radice e in cartella su un sito appena installato dallo zip, e sul sito col kit Attività con le schermate.

Con `SCHERMATE=<cartella>` scrive prima le schermate del manuale d'uso (`300-coinvolgere-*.jpg`, JPEG 55, larghe 1280): si lancia su un
sito col kit Attività appena installato, con `SCHERMATE=cms/docs/immagini/manuale-uso`.

### attacchi-300-coinvolgere.js (gruppo 92 di tools/sicurezza-prova.js)

Lo lancia `tools/sicurezza-prova.js` con `CMS_DIR`. Prepara le pagine da sé con `coinvolgere300-cli.php`. Gli invii li manda come un
visitatore senza JavaScript (POST a `api/coinvolgere.php`), con Origin e Sec-Fetch-Site del sito. Controlli: la strada pulita passa;
voti ripetuti dallo stesso browser, da browser diversi dello stesso indirizzo e con `X-Forwarded-For` inventati; configurazioni
manomesse (firma tolta o sbagliata, risposte aggiunte, chiusura tolta, chiave cambiata, tipo scambiato, base64 rotto, troppo lunga) e
scelte fuori elenco; Origin e Sec-Fetch-Site di un altro sito, ritorno verso un altro sito, GET 405 e azione sconosciuta 404, programmi;
idee con HTML e script (salvate come testo e stampate senza tag), email con intestazioni, troppo veloci, campo esca, troppe in un'ora,
redattore che prova ad approvare, voto a un'idea non approvata; clic inventati (voce fuori elenco, configurazione manomessa); video da
un indirizzo che non è YouTube o Vimeo, sottotitoli con codice, link `javascript:`; il CSV del sondaggio con una risposta che comincia
con `=` (esce con l'apice). 16 controlli. Risultati della 3.0.0: 16/16, batteria intera 1482/1482 su un sito appena installato in radice con la licenza "tutto" (i gruppi 90, 91, 93, 94, 95 saltati: i loro file non sono in questa worktree).

### prova-300-effetti.js (3.0.0, i widget degli effetti)

```
node prove/prova-300-effetti.js <base> <cartella del CMS> [utente] [password]
# es. node prove/prova-300-effetti.js http://127.0.0.1:9902 /percorso/sito
#     node prove/prova-300-effetti.js http://127.0.0.1:9901/test /percorso/sito/test   (in cartella)
```

Prepara da sé le pagine con `prove/effetti300-cli.php pagine` (`/e-punti/`, `/e-punti-passaggio/`, `/e-rivela/`, `/e-livelli/`,
`/e-360/`, `/e-lente/`, `/e-mappa/`, `/e-editor/`, `/e-tutti/`; salva come l'amministratore e svuota le Pagine pronte, che da riga di
comando non si svuotano da sole). Chromium parte con `--use-gl=swiftshader` per avere WebGL anche senza scheda grafica.

Controlla: ogni pagina a 1280 e 390 px (200, widget, niente scorrimento di lato), foglio e script solo dove servono (non in home, script
con `defer`); punti al clic, Invio, Spazio, Esc con il fuoco che torna, clic fuori, al passaggio, elenco al telefono; testo che si
accende scorrendo (spento in cima, a metà, tutto acceso) e riga per riga a righe intere; livelli che si muovono a velocità diverse;
foto a 360 gradi con WebGL (frecce, +, trascinamento, rotella senza trappola, tutto schermo ed Esc); lente al passaggio, riquadro,
tutto schermo con Invio, doppio clic, Esc con il fuoco che torna; mappa (clic in un'area, clic fuori dalle aree, Invio, contorno col
fuoco, elenco al telefono); "meno movimento" emulato (punti fermi, testo acceso, livelli fermi, 360 che non gira da sola, e senza
"meno movimento" la stessa gira); senza JavaScript (elenchi, testo intero, livelli, foto piatta che scorre senza pulsanti, lente come
link, aree come link all'elenco); tema chiaro (Aria) e scuro (Cosmo) con la carta a contrasto almeno 4,5; editor (i sei widget nel
gruppo Effetti, l'esempio nella tela, il punto trascinato manda `{ed:'tela', tipo:'campo'}` con X e Y giusti, la mappa con gli strumenti
e tre clic che mandano l'area); nessun errore fatale nel log.

Se il sito ha nel suo `admin/assets/editor/editor.js` la modifica di `docs-sviluppo/3.0.0/effetti/serve-al-nucleo.md`, controlla anche
che il punto trascinato cambi nel pannello, nella tela ridisegnata e sulla pagina pubblicata (due controlli in più).

Risultati della 3.0.0: 68/68 in radice e in cartella senza la modifica del nucleo, 70/70 con la modifica messa a mano sul sito di prova.

Con `SCHERMATE=<cartella>` scrive prima le 9 schermate del manuale d'uso (`300-effetti-*.jpg`, JPEG 55, larghe 1280): si lancia su un
sito col kit Attività appena installato, con la modifica del nucleo messa (71 controlli).

### attacchi-300-effetti.js (gruppo 95 di tools/sicurezza-prova.js)

Si lancia dentro `tools/sicurezza-prova.js` con `CMS_DIR` (usa `prove/effetti300-cli.php`). Niente endpoint nuovi: prova il
salvataggio dell'editor e la tela. Coordinate impossibili (1e308, NaN, testo, CSS dentro il numero) e 64 punti: solo numeri fra 0 e
100, al massimo 30 punti; angoli delle aree storti (un solo angolo, 10.000 vertici, 300 vertici, fuori misura, un attributo dentro la
stringa) e 56 aree: da 3 a 40 vertici, al massimo 30 aree; HTML in titoli, testi, nomi, alt, testo che si rivela da 20.000 parole: in
testo e tagliato; link `javascript:` e `data:`, immagini di un altro sito, percorsi con `..` anche codificato (`%2e%2e`): scartati;
numeri dei controlli enormi: ristretti; un SVG con script, eventi, `foreignObject` e collegamenti esterni caricato nei Media: pulito e
mostrato solo come `<img>`; una foto di 9000 pixel per la 360: il sito esce, la tela avvisa; la tela (`editor-api.php`, `disegna`) con
i valori cattivi: niente codice. Lascia sul sito le pagine `/ea-*/` e due file nei Media. Risultato della 3.0.0: 15/15.

## 3.1.0: le prove dei quattro pacchetti

Ogni pacchetto ha la sua prova, che misura come i rapporti di analisi, e il suo gruppo di attacchi (96 accessibilità, 97 dati
dell'attività, 98 velocità, 99 SEO e AI). Ogni prova va lanciata su un sito suo col kit Attività, una alla volta. axe-core (solo per le
prove, mai nel CMS) si installa a parte con `npm install axe-core@4.10.2` e si passa con `AXE=<percorso di axe.min.js>`.
Dopo aver copiato il codice sopra un sito già installato si svuota `aggiornamenti/pagine-pronte/` (e `uploads/fogli-uniti/`),
altrimenti il sito serve l'HTML vecchio; un aggiornamento vero lo fa da solo.

#### Prove dell'accessibilità (3.1.0)

### prove/prova-310-accessibilita.js

```
NODE_PATH=/opt/node-tools/node_modules CMS_DIR=<cartella del CMS> AXE=<axe.min.js> [TEMI=base,cosmo] \
  node prove/prova-310-accessibilita.js <base> <utente> <password> [cartella foto]
```

- Vuole un sito col kit Attività (home, `/contatti/`, `/servizi/`, `/blog/`, `/benvenuto/`) e, se c'è, la pagina con tutti i
  widget `/tutti-i-widget/` (fatta con `prove/pagina-widget.php`): quella si misura soltanto, le quote valgono per le altre.
- `AXE`: il percorso di `axe.min.js` (axe-core 4.10.2), obbligatorio.
- `TEMI`: elenco separato da virgole, `base` = senza tema; di partenza base, cosmo, aria, bottega e gli otto a colori. Ogni
  tema si guarda con l'anteprima da amministratore (`?preview=1&tema=`). `PAGINE` limita le pagine.
- `MODULI_PIU=/prenota/,/fai-il-test/x/`: pagine (degli addon accesi) dove si controllano solo i form, col primo tema.
- Per ogni tema e pagina, a 1280 e 390: axe senza critiche e serie e senza le cinque regole dei rapporti, scorrimento di lato,
  quote di bersagli e testo; i form nei Contatti e nella pagina dei widget. Sulla 3.0.0 la prova dà 118 su 190 (senza tema e
  Cosmo); sulla 3.1.0 186 su 186.

### prove/accessibile310-cli.php

`php prove/accessibile310-cli.php <cartella CMS> <comando>`: `pagina`, `articolo`, `colori`, `colori-torna`, `passo`, `togli`
(descritti in testa al file). Svuota le Pagine pronte dopo ogni scrittura.

### prove/attacchi-310-accessibilita.js

Gruppo per `tools/sicurezza-prova.js` (riga da agganciare in `tecnico.md`, punto 5), 26 controlli: nomi di menu e di regioni
con virgolette e HTML (restano in entità, il numero dei doppi non apre attributi), titoli e form dentro textarea, script e
template (non si toccano), `aria-level` sempre da 1 a 6, titoli vuoti, il segno `data-liv-fisso` mai nella pagina, articolo del
redattore con titoli storti, una pagina enorme (3000 titoli, meno di 1,5 s, niente sparisce), colori con HTML in Stile del sito
(non arrivano nella pagina né nel pannello), correzione del contrasto in esadecimale, il redattore non vede Stile del sito.
Vuole `CMS_DIR`.

### Attenzione

- Le prove nel browser vanno lanciate una alla volta (un Chromium solo).
- `prova-form-vecchi.js` (2.16.0) confronta l'HTML dei form al byte: dalla 3.1.0 i form con campi obbligatori hanno in più
  `aria-required` e la riga degli asterischi. Il KO di quei controlli è voluto.
- Le foto del sito prima e dopo l'aggiornamento cambiano dove è voluto: riga degli asterischi nei form, colori delle
  infografiche e del pulsante dell'Invito all'azione, testo discreto un poco più scuro, misure al telefono.

### prova-310-attivita.js (i dati dell'attività e gli obblighi di legge, 3.1.0)

`node prove/prova-310-attivita.js <base> <cartella CMS> <utente> <password> [cartella foto]`, con `prove/attivita-cli.php`.
Un sito appena installato (`prova-install.js`, amministratore `prova`), con o senza kit. La prova azzera i dati dell'attività
all'inizio e alla fine (`attivita-cli.php azzera`: impostazione, campi dell'Organizzazione usati qui, sedi, pagine privacy e
cookie di prova, footer rimesso com'era).

- Senza `MODO`: la prova intera, 64 controlli. Sito senza dati senza riga; avviso in dashboard e voce del menu; Partita IVA sbagliata
  segnata in rosso con gli altri campi salvati; i dati completi creano la sede principale; informativa sui cookie in bozza (il link
  esce solo pubblicata), pagina privacy, orari della sede; nome e social a confronto con i loro pulsanti; le misure del rapporto su
  tutte le pagine della sitemap; posizione della riga, `<address>`, axe-core (WCAG A e AA, contrasto compreso), 390 px senza
  scorrimento di lato, link alti almeno 24 px; JSON-LD (indirizzo con CAP e città, geo, orari, telefono, prezzo, pagamenti, mappa,
  logo, sameAs, taxID); footer che mostra già telefono e Partita IVA (la riga non li ripete); riga spenta e riaccesa; il redattore;
  nessun errore JavaScript.
- `MODO=misura`: solo le misure del rapporto, senza toccare niente (anche su un sito 3.0.0: per il "prima").
- `MODO=impronte-scrivi FILE=<file>` e poi `MODO=impronte-confronta FILE=<file>`: HTML (senza le date dei fogli) e JSON-LD di tutte le
  pagine della sitemap. Si scrive sul sito 3.0.0, si aggiorna, si confronta: un sito senza dati resta identico.
- Axe-core 4.10.2 da `AXE=<percorso di axe.min.js>` (strumento delle prove, mai nel CMS).

Risultati della 3.1.0: 64/64 in radice e in cartella `/test` su un sito installato da zero, 64/64 su un sito 3.0.0 col kit aggiornato;
impronte 6/6 sul sito aggiornato senza dati; 20 foto su 20 identiche (kit e Cosmo).
Batteria intera degli attacchi con il gruppo dei dati dell'attività agganciato: 1738/1738 su un sito 3.1.0 col kit e la licenza "tutto".

### attacchi-310-attivita.js (gruppo 97 di tools/sicurezza-prova.js)

44 controlli: HTML e script in tutti i campi (riga, JSON-LD, pannello, dashboard), pagamenti e modi di prenotazione inventati, link
alla mappa e di prenotazione con `javascript:`, `data:`, `http:`, virgolette, `//altro-sito`, host diversi da quelli delle mappe
(anche `google.com@altro`), campi e azioni a elenco, valori lunghissimi, informativa in bozza o pagina inesistente come link, doppio
"Crea l'informativa", richieste senza gettone, con il gettone sbagliato, da un'altra origine, con una GET, il redattore (pagina, voce
del menu, salva, crea, aggiungi social), valori cattivi scritti a mano nel database. Alla fine azzera i dati dell'attività.

### prova-310-velocita.js (3.1.0, velocità rifinita)

Misura come il rapporto di analisi, nel browser, a 390 px con densità 2 e a 1280 px con densità 1, sulle pagine del kit, sulla
pagina `/v310-foto/` (apertura, tre colonne, Immagine al 50% in una colonna su due, galleria a 4 colonne, Squadra con i ritratti
tondi, tre foto "vecchie" senza misure) e sul primo articolo:
foto più grandi di 1,5 volte quello che si vede (pixel veri del file scaricato contro larghezza mostrata per densità; lo stesso file
mostrato più volte conta una volta, alla misura più grande; SVG e file fino a 128 px non contano), JPEG o PNG del sito invece della
WebP, fogli e script che bloccano nella testa, icona per iPhone, `loading` e `fetchpriority` della prima foto, il foglio unito,
`/apple-touch-icon.png` (302 no-store, PNG 180x180 senza trasparenza), og:image dell'articolo a 1200x630, le righe del rimando unico
nel `.htaccess` (con www, senza, IP), Media > Foto vecchie > "Converti le foto vecchie" (numeri, giri fino a Finito, originali uguali
al byte, misure piccole e WebP accanto, niente cartelle del CMS nella libreria, senza accesso niente numeri).

1. Un sito col kit Attività (`prova-kit.js`), servito con `PHP_CLI_SERVER_WORKERS=4`.
2. `php prove/velocita310-cli.php <cartella CMS> semina` (foto fatte con GD: caricate come dal pannello, più tre "vecchie" scritte a
   mano in `uploads/2025/03/`; la pagina `/v310-foto/`, il logo, la copertina degli articoli).
3. `node prove/prova-310-velocita.js <base> <cartella CMS> prova Collaudo-Officina-2026 [cartella foto]`.
   Con `APACHE=http://127.0.0.1:<porta> APACHE_DOC=<cartella servita>` prova anche le quattro varianti dell'indirizzo su un Apache
   vero (per esempio `httpd:2.4` in Docker con `mod_rewrite` e `AllowOverride All`; la prova copia lì il `.htaccess` del sito).
   Con `PRIMA=1` (su un sito 3.0.0) misura e stampa soltanto le righe `MISURA`.
4. Atteso (3.1.0): 100 su 100 in radice con Apache, 96 in cartella senza Apache. Sulla 3.0.0, con `PRIMA=1`: a 1280 px su
   `/v310-foto/` 16 foto troppo grandi su 19 e 3 JPEG/PNG, 2-4 fogli che bloccano per pagina, nessuna icona per iPhone,
   `/apple-touch-icon.png` 404, og:image 2400x1600.
5. Alla fine il `.htaccess` del sito torna com'era; le foto della prova restano (le toglie `velocita310-cli.php pulisci` per la pagina).

`prove/velocita310-cli.php` ha anche: `giro <sec>`, `stato`, `invecchia` (le foto vecchie tornano senza misure né WebP), `file <nome>`,
`htaccess <url>` (scrive il `.htaccess` del sito: la prova lo rimette com'era), `righe`, `testo-htaccess`, `unisci`, `sizes-img`,
`file-uploads`, `converti-uno` (per gli attacchi), `articolo`.

Le aperture: `prove/aperture310-cli.php <cartella CMS> <foto 2400x1600>` fa la pagina `/v310-hero/` con le 26 disposizioni,
`prove/aperture310-misura.js` misura la larghezza delle loro foto, `prove/aperture310-tabella.py` ne fa la tabella `VEL_HERO` di
`cms/includes/velocita-foto.php`. Si rifà quando cambia un foglio `hero*.css`.

Gli attacchi sono in `prove/attacchi-310-velocita.js` (gruppo 98 di `tools/sicurezza-prova.js`):
43 su un sito col kit e un redattore.

`prova-seo-261.js` dalla 3.1.0: una foto di 2400 px ha 13 misure (da 64 a 2048), il sizes viene dalla colonna, la prima foto ha
`loading="eager"`.

### prova-310-seo.js (versione 3.1.0, pacchetto D: SEO e AI)

Misura i nove punti di un rapporto di analisi SEO come li misura il rapporto, su un sito già installato con il kit Attività (radice o
cartella). Semina i dati con `prove/seo310-cli.php semina` (45 articoli "Bottega Rossi, nota NN" in due categorie, tre termini del
glossario, un articolo escluso dalla scheda, uno con il noindex vecchio ereditato, un articolo senza descrizione, due link rotti, due
foto con l'alt uguale al nome del file) e alla fine li toglie (`pulisci`). Va anche su un sito 3.0.0: i KO di prima sono le cose che
la 3.1.0 corregge.

`node prove/prova-310-seo.js <base> <cartella del CMS> [utente] [password]` (utente e password di partenza: prova,
Collaudo-Officina-2026).

Controlli (36): noindex ereditato da un articolo rimesso a Normale dall'editor, scelta della persona tenuta, avviso in dashboard per
tipo, pagina Esclusi da Google con "Indicizza tutto il tipo" e "È voluto", riga di "I motori riescono a leggere il sito?"; "Pagina N"
nell'H1 di blog e categoria, introduzione solo a pagina 1, pagine 2 nella sitemap; paginazione con etichetta, `aria-current`,
Precedenti e Successivi, categorie in un clic dal blog, profondità di ogni articolo dalla home con un piccolo crawler (al massimo 3
clic); link rotti trovati dal giro con dove, avviso in dashboard, redirect 301 e link riscritto con un clic; robots.txt con i robot
delle AI permessi, una sola riga Sitemap, un robot bloccato che resta bloccato; autore e `<time datetime>` con il fuso, JSON-LD con
author e date, interruttore che li nasconde alla vista; meta description mai vuota in cinque pagine e inizio del testo per l'articolo
senza descrizione; alt della libreria al posto del nome del file sul sito, "Alt da scrivere" con la proposta in Media, rifiuto del
nome del file, "Usa la proposta", colonna della Tabella SEO; input type=search con etichetta nell'header, lente che si apre senza
JavaScript, ricerca con la cartella.

Risultati del 5 dicembre 2026: 3.0.0 6/36 in radice e in cartella (passano l'accesso, la scelta della persona tenuta, la
profondità, che la 3.0.0 aveva già con la paginazione numerata, e pochi controlli che sulla 3.0.0 non hanno niente da misurare), 3.1.0 36/36 in radice e in cartella. Su un sito già usato da altre prove i conteggi non cambiano: la semina ripulisce prima.

### attacchi-310-seo.js (versione 3.1.0, pacchetto D)

Gruppo di attacchi da agganciare a `tools/sicurezza-prova.js` (stessa firma di `attacchi-clic-272.js`): Esclusi da Google, correzioni
dei link rotti, interruttori di SEO e AEO, robots.txt, alt, ricerca e pagine seguenti. 37 controlli; 37/37 in radice e in cartella
il 5 dicembre 2026. Usa `prove/seo310-cli.php` (comandi `cattivo`, `leggi`, `seo-cfg`, `conta-redirect`).

### Prove adattate nella 3.1.0 (pacchetto D)

- `prova-paginazione-seo.js`: "sitemap senza indirizzi page/N/" diventa "sitemap con le pagine page/N/ indicizzabili".
- `prova-seo-proposte.js`: i link della paginazione si contano senza doppioni (Precedenti e Successivi ripetono due numeri); la
  sitemap ha le pagine page/N/; la categoria senza descrizione ha la descrizione scritta dal sito.
- `prova-seo-265.js`: il robots.txt di partenza nomina i robot delle AI permessi; si controlla che nessuno sia fermato da solo.

### 3.2.0: il palinsesto delle pagine

- `prove/prova-320-palinsesto.js <base> <cartella del CMS> [utente] [password]` (71 controlli): crea, cambia e programma versioni
  nel pannello e nell'editor come un utente, conflitti, fasce orarie, le tre viste del palinsesto con il trascinamento, "Guarda il sito
  il giorno...", correzioni della pagina di sempre (differenza, porta, lascia), parola chiave, mappa del sito e IndexNow in coda,
  cestino, Pulizia, il sito senza versioni identico. Vuole un sito col kit (pagine `home` e `contatti`; `PAGINA=` cambia la seconda).
  Va su un sito suo.
- `prove/palinsesto320-cli.php <cartella del CMS> <comando>`: aiuto da riga di comando delle prove. Comandi: `config` (scrive
  `CMS_PALINSESTO_ADESSO` e `CMS_PALINSESTO_DA`, l'orologio di prova: il momento scelto più i secondi passati), `pagina`, `versioni`,
  `versione`, `contiene`, `segna`, `segna-h1`, `segna-base`, `base-sezione`, `keyword`, `crea`, `elimina`, `elimina-tutte`, `n`,
  `attiva`, `lastmod`, `giro`, `cestina`, `ripristina`, `elimina-pagina`, `finita`, `pulizia`, `versioni-editor`, `indexnow`,
  `svuota-pronte`, `utente`, `utente-via`.
- Attacchi, gruppo 100 (77 controlli) in `prove/attacchi-320-palinsesto.js`, chiamato da `tools/sicurezza-prova.js` dopo il gruppo 99:
  redattore (ne crea uno suo, `pal100_red`, e lo toglie alla fine), CSRF, valori fuori misura, id altrui, pagine non dell'editor, HTML
  nel nome, struttura cattiva salvata dall'editor, anteprima del momento solo per l'amministratore, sposta con unità e passi falsi.
- `prove/prova-ux-pannello.js`: aggiunte le pagine del palinsesto (Mesi, Settimana, Giorno, Nuova); con `UX_PALINSESTO=<id>` anche la
  scheda di una versione e la sua differenza.
- `docs-sviluppo/3.2.0/schermate-320.js <base> <cartella del CMS> <uscita>`: le 10 schermate `320-*` del capitolo 56, su un sito col kit appena
  installato (browser in italiano).

## 3.3.0: il contrasto del confronto e i cinque volumi del manuale

- `AXE=<axe.min.js> node prove/prova-330-contrasto.js <base> <cartella del CMS> <utente> <password> [slug=contatti]`: il confronto delle
  versioni nei quattro aspetti del pannello (scelti da Il mio accesso), a 1280 e 390 px, misurato con axe-core 4.10.2 (regola
  color-contrast): Editor > Versioni con il confronto aperto (il confronto e tutta la pagina), il confronto del palinsesto (Guarda la
  differenza) e quello del pannello Revisioni dell'editor (Cosa è cambiato). Controlla anche che le righe prendano i colori dell'aspetto
  e che al telefono la pagina non scorra di lato. Atteso 68/68 (la 3.2.0 dà 54/68: Cosmo, Lavagna e Bottega sotto 4,5:1). Vuole un sito
  col kit (la pagina `contatti` per il palinsesto); prepara le versioni da sola e alla fine rimette Aria e toglie la versione del
  palinsesto. axe-core si installa con `npm install axe-core@4.10.2`; il browser va aperto con `bypassCSP` (la prova lo fa).
- `prove/versioni330-cli.php <cartella del CMS>`: salva due versioni della prima pagina dell'editor, la seconda con fino a quattro testi
  cambiati, e stampa l'id della seconda.
- `prove/prova-sito-plumecms.js`: dalla 3.3.0 il Download ha nove file (cinque volumi), `/scarica/manuale-uso/` e
  `/scarica/manuale-uso-addon/` portano a `/scarica/manuale-generale/`, `uploads/scaricabili/manuale-uso.pdf` è tolto, la Documentazione ha
  un link per volume, le Domande frequenti dicono "in cinque volumi" e "manuale sicurezza (capitolo 27)", fra le novità "Il manuale in
  cinque volumi".
- `prove/prova-consegna-unica.js`: nella consegna e nel Download i sei manuali; tetto 14 MB al generale e 8 MB agli altri volumi.
- `prove/prova-white-label-270.js`: con il marchio la pagina Informazioni non nomina nessuno dei manuali.

### prova-340-dashboard.js (3.4.0)

La dashboard a riquadri e il pulsante Manuali.

```
node prove/prova-340-dashboard.js <base> <cartella CMS> [nuovo|aggiornato]
AXE=<axe.min.js> node prove/prova-340-dashboard.js http://127.0.0.1:9824 /srv/sito nuovo
```

- Entra con `prova` / `Collaudo-Officina-2026`; crea da sé un secondo amministratore e un redattore (`prove/dashboard340-cli.php`)
  e li toglie alla fine; rimette le scelte della dashboard come le ha trovate.
- `nuovo`: un sito appena installato (Primi passi acceso di partenza). `aggiornato`: un sito aggiornato; la prova toglie
  `primi_passi` come su un sito di prima della 1.4.0 e guarda che Primi passi sia spento ma aggiungibile.
- Semina dati veri per i riquadri nuovi (una bozza, un messaggio di un form, due iscritti, un link rotto, tre visite di oggi) e una
  versione del palinsesto con `prove/palinsesto320-cli.php` (vuole la pagina `contatti`: sul sito senza kit quel controllo
  dice KO solo per il palinsesto).
- Senza `AXE` salta la prova di accessibilità. axe-core 4.10.2: `npm install axe-core@4.10.2`. La regola `nested-interactive` sui
  gruppi del menu laterale (summary con un link) è di prima della 3.4.0: la prova la lascia fuori.
- In cartella la cartella del CMS è quella con `/test` (`$D/test`).

### attacchi-340-d.js (3.4.0)

Il gruppo di attacchi della dashboard e del menu Manuali, con la firma dei gruppi di `tools/sicurezza-prova.js`
(`{ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }`). Si lancia anche da solo:

```
CMS_DIR=<cartella CMS> node prove/attacchi-340-d.js <base> <utente> <password>
```

Anonimo, senza gettone, gettone sbagliato, altra origine, GET; le scelte di un altro utente (campi utente, uid, id inventati);
il redattore che aggiunge riquadri da amministratore; id e azioni inventati (HTML, percorsi, a elenco, lunghi); scelte guaste nel
database; "torna" verso un altro sito; i link del menu Manuali. Lascia le scelte come le ha trovate. Poi si svuota
`<prefisso>sicurezza_tentativi`.

### dashboard340-cli.php (3.4.0)

Dati per le due prove: `utente`, `utente-via`, `id`, `scelte`, `scelte-scrivi`, `scelte-id`, `tutte`, `aspetto`, `primi-passi`,
`semina`, `statistiche`. Elenco in testa al file.

### schermate-340d.js (docs-sviluppo/3.4.0/d/)

Le quattro schermate `340-d-*.jpg` del capitolo 1 del manuale generale, su un sito col kit Attività appena installato:
`node docs-sviluppo/3.4.0/d/schermate-340d.js <base> <cartella CMS>`.
## prova-hubble-340.js (3.4.0, console Hubble: i due modi Insieme e Sito)
1. La console preparata come per prova-hubble-253.js (sito installato dallo zip `hubble.plumecms-3.4.0.zip`, addon acceso,
   `CMS_HUBBLE_CONSOLE_PROVA`, `CMS_HUBBLE_LOCALE` con quattro indirizzi, `CMS_HUBBLE_HTTP`, `CMS_HUBBLE_CERT_HOST`). Meglio con
   `CMS_AGGIORNAMENTI_URL` verso una porta chiusa (`php prove/hubble-console-cli.php <cartella> config CMS_AGGIORNAMENTI_URL http://127.0.0.1:<porta chiusa>`):
   le versioni di arrivo sono quelle dei rapporti seminati (2.53.0) e i conti non cambiano quando esce una versione nuova.
2. `AXE=<axe.min.js> node prove/prova-hubble-340.js <base> <cartella CMS>`: semina 14 siti per un tecnico (`semina-riepilogo`) e 14 per
   un altro (nomi "Palestra Nord ..."), un cliente invitato su due siti. Insieme (numeri, barre dei controlli contro i pallini delle
   tessere, ordine, Andamento), Sito (elenco, caselle e conferma, scheda senza ricaricare, striscia, Cosa fare, azioni, cronologia),
   tasti J, K, 1-6, /, G, senza JavaScript, frammento (anche di un sito di altri: 404), Ctrl+K (siti di altri assenti, aggiorna con la
   conferma, aggiorna tutti, frecce, Tab, Esc), cliente, sito oltre il limite, telefono 390 px, axe-core nella console con il tema di
   partenza e con Aria, Bottega, Cosmo, Giallo, Inverno (il tema si scrive in `hc_account.tema`). Atteso 96 su 96. `FOTO=<cartella>`
   salva le schermate. Lascia dati di prova (@hubble-340.it). axe controlla solo `.hc-pagina`: la testata del sito della console non è
   della console (con alcuni temi il nome del sito in testata ha un contrasto basso, da prima).
3. Gli attacchi: `prove/attacchi-340-h.js` (firma come gli altri gruppi: `{ browser, BASE, DIR, ok }`), solo su una console 3.4.0
   (altrove si salta da solo). Account @hubble-attacco340h.it, tolti all'inizio e alla fine.
4. `prova-hubble-253.js` dalla 3.4.0 cerca "I tuoi siti, insieme", la voce Sito e apre "Andamento" prima di guardare i grafici.
5. Le altre prove della console adattate alla 3.4.0 (cercano le voci nuove dell'elenco e la scheda, non più i semafori e le voci dei
   problemi nell'elenco): `prova-hubble-console.js` (i pallini al posto dei semafori nell'elenco, `.hc-voce-nome`, il blocco JSON della
   barra dei comandi escluso dalla ricerca di script in linea, il cliente senza pulsanti nella scheda), `prova-hubble-245.js` (pallini e
   bordo nell'elenco, ordine rossi gialli verdi, la striscia prima dell'elenco completo nei dettagli), `prova-hubble-246.js` (il sito oltre il
   limite: link `.hc-voce-nome` e `a.hc-url`, la riga del rinnovo nella voce, `.hc-pl`), `prova-hubble-2531.js` (apre "Andamento", guarda la
   scheda e non l'elenco), `prova-hubble-262.js` (le etichette in testa ai dettagli della scheda). `prova-hubble-mensile.js` non cambia.
   `prova-hubble-247.js` non riguarda le pagine della console (zip e lato sito) e non è rifatta.

### prova-350-widget.js (3.5.0)

I widget "Cerca negli articoli" e "Pulsanti delle categorie", nel browser come un visitatore.

```
php prove/cerca350-cli.php <cartella CMS> semina
AXE=<axe.min.js> node prove/prova-350-widget.js <base> <cartella CMS>
```

- `semina` (in `prove/cerca350-cli.php`) mette quattro categorie (Ricette, Orto e giardino, Viaggi in Italia, Casa e risparmio),
  quattordici articoli `p350-*` e quelli che non devono uscire mai (bozza, programmato, escluso da Google e, con l'addon Area riservata
  che accende da sé, uno solo per i membri: tutti con "zucchine" nel titolo); le pagine `/cerca-prova/`, `/filtro-prova/` (pulsanti con
  conteggio e Griglia a numeri, 3 per pagina) e `/filtro-collegato/` (due griglie, pulsanti collegati all'ID `seconda`, "Carica altri").
  Rifare `semina` cancella e rimette tutto.
- Ricerca lettera per lettera (attesa di 250 ms, al massimo 3 chiamate), evidenza, frecce, Invio, Esc due volte, nessun risultato,
  maiuscole e accenti, clic; senza JavaScript il modulo va a `/?s=`; i dati senza contenuti nascosti e con la memoria privata.
- Pulsanti: aria-pressed, filtro senza ricaricare, `?cat=`, paginazione sugli articoli filtrati, Indietro due volte, barra spaziatrice;
  `?cat=` aperto da un link e senza JavaScript (link alle categorie), categoria inesistente, griglia collegata per ID.
- Telefono a 390 px (16 px, 44 px, fila che scorre, pagina che non scorre), axe-core su sei stati se c'è `AXE`.
- Dopo aver copiato file nuovi su un sito di prova: `php prove/cerca350-cli.php <cartella> svuota` (pagine pronte e fogli uniti
  tengono la versione di prima).

### attacchi-350-w.js (3.5.0, gruppo 103)

Il gruppo 103 di `tools/sicurezza-prova.js` (`{ browser, BASE, DIR, ok }`); da solo: `CMS_DIR=<cartella CMS> node prove/attacchi-350-w.js <base>`.
Semina da sé (`semina` e `cattiva`: una categoria e un articolo con codice nel nome, nel titolo e nel riassunto). Codice nei termini e nei
nomi (risposta, pagina e browser), % e _ non jolly, SQL, 5000 lettere, parametri a elenco, byte non UTF-8, n fuori misura, fonte e azione
inventate, POST, bozze/programmati/esclusi/riservati mai (anche nella griglia filtrata), configurazione della griglia cambiata o inventata
(403), categoria inesistente o con `../`, memoria (privata sulle risposte buone, no-store sugli errori), 429 con Retry-After dopo 120
richieste al minuto dallo stesso indirizzo. Alla fine svuota i suoi tentativi (`limite:articoli:*`).

### prova-351.js (3.5.1)

I Pulsanti delle categorie con Ultimi articoli e la pagina dei risultati della ricerca con le schede del blog, nel browser.

```
php prove/cerca350-cli.php <cartella CMS> semina
php prove/cerca350-cli.php <cartella CMS> semina-351
AXE=<axe.min.js> node prove/prova-351.js <base> <cartella CMS> [utente] [password]
```

- `semina-351` aggiunge 35 articoli "Ricetta della settimana N" (per avere più di 30 risultati), la pagina `/filtro-ultimi/` (pulsanti
  con il conteggio e Ultimi articoli da 12), `/ultimi-solo/` (Ultimi articoli senza pulsanti) e la pagina "Zucchine dell'orto: chi
  siamo" (una pagina che la ricerca trova). `blog-editor [aspetto] [colonne] [tipo]` rifà la pagina Blog con l'editor (una Griglia
  di articoli, o Ultimi articoli con `articoli`) e tiene da parte quella di prima; `blog-classico` la rimette. La prova chiama da sé
  `blog-classico` all'inizio e alla fine, e `pulisci` toglie anche le pagine della 3.5.1.
- Ultimi articoli con i pulsanti: contenitore `data-wq-tipo="articoli"`, filtro con una richiesta firmata, `aria-pressed`, annuncio,
  Indietro due volte, Invio; `?cat=` senza JavaScript, categoria inesistente; Ultimi articoli senza pulsanti senza nessun attributo.
- Ricerca col blog classico (stesse classi e parti delle schede del blog, pagina senza data, noindex, niente risultati, 30 per pagina,
  pagina 2, `pagina` non numerica e oltre l'ultima, link con la cartella e nofollow, "Vedi tutti i risultati"), col blog fatto con la
  Griglia (Compatto, 2 colonne: stesso id del widget, stesse classi, colori e dimensione del titolo, solo i risultati, al telefono una
  colonna, casella da 16 px e 44 px) e con Ultimi articoli; un tema finto `temi/p351cerca` con la vista `cerca` (`$pagina` compresa,
  in anteprima da amministratore, poi tolto); axe-core su quattro pagine se c'è `AXE`.
- La ricerca del sito tiene le regole di sempre: un articolo escluso da Google la ricerca lo trova (come nella 3.5.0); bozze,
  programmati e riservati mai.

### attacchi-351.js (3.5.1, gruppo 104)

Il gruppo 104 di `tools/sicurezza-prova.js` (`{ browser, BASE, DIR, ok }`); da solo: `CMS_DIR=<cartella CMS> node prove/attacchi-351.js <base>`.
Semina da sé (`semina`, `semina-351`, `cattiva`). Configurazione di Ultimi articoli cambiata con la firma vecchia (numero, solo i
pillar, tipo Griglia, percorso, chiave in più), firma inventata o assente, firma della Griglia scambiata, Griglia travestita da Ultimi
articoli (403), categoria inesistente o con `../`, nome e titolo con codice (testo); nel browser `?cat=` con codice e il filtro sulla
categoria cattiva. Pagina dei risultati: codice nel termine (mai eseguito né scritto com'è), `pagina` non numerica, negativa, zero,
enorme, a elenco, col carattere nullo, in notazione scientifica (200, noindex, schede), termine a elenco o di 5600 lettere, paginazione
nofollow, bozze/programmati/riservati mai a pagina 1 e 2, anche con il blog fatto con l'editor. Alla fine rimette il blog classico e
svuota i tentativi.

### Le prove della 3.6.0

**`prova-360-a.js`** (78 controlli), su un sito col kit Attività appena installato (radice o cartella):

```
node prove/prova-360-a.js <base> <cartella CMS> <porta stripe> <porta ricevitore> <porta smtp> <cartella posta> [utente] [password]
```

Prima, sullo stesso computer:

- `STRIPE_FINTO_SEGRETO=whsec_ProvaFintaDelNegozio360 STRIPE_FINTO_WEBHOOK=<base>/negozio/stripe/ php -S 127.0.0.1:<porta stripe> prove/stripe-finto.php`
  (il finto Stripe: crea le sessioni, mostra la pagina di pagamento con Paga e Annulla, manda gli eventi firmati al sito;
  `POST /rimborsa/<sessione>[?parziale=1]`, `POST /rimanda/<sessione>`, `GET /sessioni`; stato in `/tmp/stripe-finto-<porta>.json`);
- `php -S 127.0.0.1:<porta ricevitore> prove/ricevi-finto-360a.php` (il programma che riceve i webhook: verifica la firma con i
  segreti che la prova scrive in `/tmp/ricevi-finto-<porta>.segreti`, segna i doppioni per X-Plume-Id; `GET /giu` e `/su`
  per fingere di non rispondere, `/svuota`, `/elenco`);
- `python3 -I prove/smtp-finto.py <porta smtp> <cartella posta>`;
- nel `config.local.php` del sito: `define('CMS_STRIPE_API_PROVA', 'http://127.0.0.1:<porta stripe>');`,
  `define('CMS_WEBHOOK_LOCALE', '127.0.0.1:<porta ricevitore>');` e `define('CMS_AGGIORNAMENTI_HTTP_PROVA', true);` (l'origine
  http del finto Stripe in form-action);
- la coda dei webhook è quella delle integrazioni del nucleo: la prova la guarda e la gira con `prove/integrazioni-cli.php` (`coda`,
  `anticipa`, `giro`).

`prove/vetrina360-cli.php <cartella CMS> <comando>` aiuta prova e attacchi (ordini, stati, iscritti, automazioni con l'innesco,
cammini, coda, firma alla Stripe, impostazioni, prodotti, redattore di prova). La prova lascia sul sito prodotti e ordini: va
lanciata su un sito nuovo (rilanciata sullo stesso sito, i codici prodotto ci sono già).

**`attacchi-360-a.js`** (gruppo 105, 77 attacchi), agganciato in `tools/sicurezza-prova.js` con
`require('../prove/attacchi-360-a.js')({ browser, BASE, DIR, ok })`. Si prepara da sé (accende la Vetrina, chiavi di prova,
`CMS_WEBHOOK_LOCALE` a `127.0.0.1:9719`, un amministratore e un redattore suoi) e alla fine toglie quello che ha messo (utenti,
webhook, automazione, carta spenta, `CMS_WEBHOOK_LOCALE` vuoto). Si può rilanciare sullo stesso sito.

Schermate del manuale: `node docs-sviluppo/3.6.0/schermate-360-a.js <base> <cartella CMS> <porta ricevitore> [uscita]` su un sito
col kit appena installato, con lo stesso config della prova.

**Collegamenti (3.6.0)**

- `prova-360-b.js <base> <cartella del CMS> [utente] [password] [porta del finto]`: chiavi API (creazione, una volta sola, revoca, permessi),
  API dei contatti (nuovo con e senza consenso, aggiornamento senza doppioni, lista nera, tag e "Riceve un tag" con un passo Webhook, lettura,
  errori in parole), limite delle chiamate, coda dei webhook (firma, stesso id, tentativi, rimandi non seguiti, indirizzi interni rifiutati,
  Riprova), pagina del registro con i filtri, `/tema/colori.css` (intestazioni, 304, CORS, cambia con Stile del sito), corsi (tag a fine corso
  una volta sola, innesco "Completa un corso"), telefono a 390 px. 73 controlli. Accende da sé `integrazioni-finto.php` sulla porta del finto
  (di partenza 9736) e scrive `CMS_WEBHOOK_LOCALE` nel config con `integrazioni-cli.php locale`. Radice e cartella.
- `attacchi-360-b.js <base> <utente> <password>` (gruppo 106, 66 attacchi; `CMS_DIR` per la cartella del CMS): chiavi false, revocate, di
  altri permessi, nell'indirizzo; 30 chiavi sbagliate e raffica oltre 120 al minuto; metodi sbagliati; corpi enormi, rotti, a elenco,
  annidati, email con a capo o SQL; codice nei nomi, attributi e tag; lista nera; webhook verso indirizzi interni, http, porte, credenziali
  e schemi strani; segreti e chiavi mai nel registro né nella pagina; pannello per il redattore, senza accesso e senza CSRF; colori.css senza
  testo iniettato; tag dei corsi con codice. Da solo o come gruppo di `tools/sicurezza-prova.js`.
- `integrazioni-finto.php` (ricevitore finto dei webhook: `/ok`, `/errore`, `/rimanda`, `/lento`, `/poi-ok/<n>`, controlla la firma con il
  segreto di prova, `/registro`, `/svuota`; `FINTO_DIR` per i file) e `integrazioni-cli.php` (comandi per le prove: chiavi, coda, registro,
  contatti, corsi).

**Ricerca e Documentazione (3.6.0)**

- `prove/prova-350-widget.js` e `prove/prova-351.js`: cambiate per la 3.6.0. L'articolo escluso da Google seminato da
  `prove/cerca350-cli.php semina` ("Zucchine escluse da Google", categoria Ricette) ora deve uscire nella ricerca del widget, nella sua
  richiesta e, con la categoria Ricette scelta, nella Griglia e in Ultimi articoli (anche senza JavaScript con `?cat=ricette`); con "Tutte"
  resta fuori. Il numero accanto al pulsante Ricette è uguale agli articoli della griglia con quella categoria. Su una 3.5.x queste due
  prove danno KO sui controlli nuovi: voluto.
- `prove/attacchi-360-c.js`: gruppo 107 degli attacchi (`module.exports = async ({ BASE, DIR, ok })`, si chiama da
  `tools/sicurezza-prova.js` con `CMS_DIR`). Semina da solo (`semina`, `semina-351`), poi bozze, programmati, riservati ai membri e pagine
  mai nella ricerca e nelle categorie con nessuna parola, fonte o categoria; "Tutte" senza l'escluso; l'escluso resta noindex e fuori da
  sitemap, feed e llms.txt. Alla fine svuotare `<prefisso>sicurezza_tentativi`.
- `prove/prova-sito-plumecms.js`: dalla 3.6.0 (o con `FRONTESPIZI=1` per provarlo con un numero di versione prima) controlla nella
  Documentazione i sei frontespizi caricati e grandi, ognuno dentro il link al suo `/scarica/<file>/`, l'alt, "PDF, N pagine", i pulsanti
  "Scarica il PDF", i sei PDF scaricati davvero, e al telefono (390 px) niente scorrimento di lato e copertine una sotto l'altra.
- `sito-plumecms/frontespizi.js <cartella>`: scrive i sei `frontespizio-*.png` dalle tavole di `tools/copertine/copertine.js`; poi
  `python3 sito-plumecms/costruisci.py --schermate <cartella>` li porta in WebP da 720 px in `sito-plumecms/immagini/`.

## 3.9.0: moduli personalizzati e aggiornamento automatico di notte

- `prove/prova-390-moduli.js <base> <database> <cartella del CMS> [prefisso]` (53): copia nel sito il modulo finto
  `prove/moduli-prova/bottega-rossi` (widget `offerta_giorno`, filtro `sito_piede_script`, evento, cron, tabella `bottega_offerte`), mette il
  widget in una pagina e prova voce di menu, riquadro della dashboard, scheda, Ferma e Riaccendi sul sito vero (svuota da sé le pagine
  pronte), Elimina con nome e password, la copia zip, Scarica, Rimetti (torna fermo) e il riquadro di Aggiornamenti. Alla fine toglie modulo,
  tabella e pagina. Vuole Docker con `cmsdb370`.
- `prove/prova-390-notte.php <cartella del CMS>` (22, riga di comando): vuole `define('CMS_AGGIORNAMENTI_URL', 'http://127.0.0.1:9');` nel
  config (lo scaricamento del recupero deve fallire subito). Fra le 3 e le 6 salta le prove dell'attesa e del recupero (lo dice).
- `prove/attacchi-390.js`: gruppo 109 degli attacchi (`CMS_DIR`; da solo anche con `SIC_DB=<database>`). Alla fine svuotare
  `<prefisso>sicurezza_tentativi`.
- `prove/prova-ux-pannello.js` con `UX_MODULO=bottega-rossi` (e il modulo copiato nel sito) guarda elenco e scheda nei quattro aspetti.

## 3.10.0: il sito con moduli suoi che non è aggiornato

- `prove/prova-3100-indietro.js <base> <cartella del CMS>` (21): finge la versione 99.0.0 nella memoria del controllo e guarda l'avviso
  "Il sito non è aggiornato" della dashboard, con e senza il modulo finto `prove/moduli-prova/bottega-rossi`, la spunta "Aggiorna da solo
  anche se il sito ha moduli suoi" (spenta di partenza), il fallimento dell'automatico e il telefono. Alla fine rimette tutto.
- `prove/attacchi-3100.js`: gruppo 110 degli attacchi (`CMS_DIR`).

## 3.11.0

- `prove/prova-3110-header.js <base> <cartella del CMS>` (97 con 31 temi): l'header senza `backdrop-filter` e con il fondo pieno, senza tema e con ogni tema in anteprima; sulla 3.10.0 dà 44 KO.
- `prova-3110-h.js` (3.11.0, 60 controlli): i moduli personalizzati dei siti nella console Hubble. Uso:
  `node prove/prova-3110-h.js <base console> <cartella console> [<cartella del sito>]`. La console preparata come per
  `prova-hubble-253.js` (addon hubble acceso con `hubble-console-cli.php accendi`, `CMS_HUBBLE_*` nel config; meglio
  `CMS_AGGIORNAMENTI_URL` verso una porta chiusa). Con la cartella di un sito 3.11.0 fa anche la parte sito (copia
  `prove/moduli-prova/bottega-rossi` e un ponte finto `plume-motore`, poi li toglie e rimette la spunta com'era). Semina 14 siti
  (`semina-riepilogo`) e manda rapporti firmati come quelli veri. `FOTO=<cartella>` salva le schermate, `TIENI=1` lascia account e siti
  (servono a `docs-sviluppo/3.11.0/schermate-3110-h.js`).
- `attacchi-3110-h.js`: gruppo 111 (41 attacchi) per `tools/sicurezza-prova.js`, firma `({ browser, BASE, DIR, ok })`. Su un sito normale fa
  solo i due controlli lato sito (la voce moduli non rivela la cartella del sito); la parte console si salta da sola se `DIR` non è una
  console 3.11.0. Account `@hubble-attacco3110h.it`, tolti all'inizio e alla fine.
- `prova-3110-s.js <base> <cartella del CMS> [utente] [password]`: Impostazioni > Database (sola lettura) nel browser, 47 controlli
  (menu, password, tabelle, maschere, errori, rifiuti, 500 righe, 300 caratteri, CSV, recenti, registro, telefono, Chiudi adesso,
  senza JavaScript, redattore 403). Crea e poi toglie il redattore `red3110s`. Va lanciata prima degli attacchi del gruppo 112
  (che chiudono la pagina con 5 password sbagliate) o dopo aver svuotato `<prefisso>sicurezza_tentativi`.
- `attacchi-3110-s.js`: gruppo 112 (agganciato a `tools/sicurezza-prova.js`); da solo con
  `node prove/attacchi-3110-s.js <base> <cartella del CMS> <utente> <password>`. Crea la tabella sentinella `<prefisso>sql_sentinella`.
  Dopo, svuotare `<prefisso>sicurezza_tentativi`.

## prova-3130.js, attacchi-3130.js e spazi-cli.php (3.13.0)

Gli spazi email dei professionisti (addon Spazi dei professionisti).

- `node prove/prova-3130.js <base> <cartella CMS> [utente] [password] [porta smtp]` (94): su un sito appena installato (radice o
  cartella). Accende l'addon, scrive la posta verso `smtp-finto.py` (lo accende lei sulla porta, di partenza 9425: va lasciata libera),
  crea una chiave con `spazi:scrivi` e `contatti:*`, poi: API degli spazi (controllo, crea, aggiorna, chiudi), contatti con proprietario,
  avviso e cancellazione, link d'accesso monouso, area `/spazio/` nel browser (contatti, email con l'editor a blocchi, prova, manda,
  programma, modelli e automazioni condivise, statistiche, telefono), email arrivate (mittente, Reply-To, piede, link per uscire),
  uscita per proprietario, blocchi globali, campagna di servizio, sessione che scade, spazio chiuso, pannello che vede solo il sito.
  Toglie gli spazi e i contatti degli spazi del giro prima; il sito resta con l'addon acceso.
- `prove/attacchi-3130.js`: gruppo 114 (73) di `tools/sicurezza-prova.js`, firma `({ browser, BASE, ADMIN, DIR, ok, admin })`. Da solo
  con uno script come `$S/v3130/g114.js`. Chiavi sbagliate e senza permesso, corpi grandi e storti, iniezioni nei nomi e nei tag, link
  usati due volte o scaduti, uno spazio che legge o manda a contatti di un altro, CSRF e Origin nell'area, iframe. Contatti
  `...114@esempio.it`, tolti all'inizio e alla fine; rimette l'addon com'era. Dopo, svuotare `<prefisso>sicurezza_tentativi`.
- `php prove/spazi-cli.php <cartella CMS> <comando>`: gli aiuti delle due prove e di `docs-sviluppo/3.13.0/schermate-3130.js` (l'elenco
  dei comandi è in testa al file). Mai nel prodotto.
- `docs-sviluppo/3.13.0/schermate-3130.js <base> <cartella CMS>`: le schermate `3130-*.jpg` del capitolo 61 (manuale marketing), su un
  sito col kit Attività appena fatto con `kit-cli.php`.

## prova-3140.js e attacchi-3140.js (3.14.0)

Le email che si ripetono, l'innesco "N giorni dopo una data", gli avvisi dei contatti e degli invii, i limiti e il registro degli spazi.

- `node prove/prova-3140.js <base> <cartella CMS> [utente] [password] [porta smtp] [porta ricevitore]` (125): su un sito appena
  installato (radice o cartella; anche aggiornato dalla 3.13.0). Accende l'addon degli spazi, accende `smtp-finto.py` (porta di partenza
  9485) e il ricevitore finto `integrazioni-finto.php` (porta di partenza 9796, come `prova-370.js`): le due porte vanno lasciate libere.
  Sposta l'orologio degli invii con `INVII_ADESSO` passato a `spazi-cli.php` (`CMS_INVII_ADESSO`): regole e prossime date, giri (uno per
  data anche con due richieste insieme, uno solo dopo un fermo, pausa, riprendi, ferma, fine), Ripeti nel pannello e nello spazio, tag nelle
  campagne del sito, innesco data (dopo, prima, il giorno stesso, una volta per data, di nuovo se la data cambia, solo i contatti dello
  spazio), tag dall'API verso "Riceve un tag", avvisi firmati per proprietario, limiti per spazio (contatti 409, ora e mese che fanno
  aspettare), registro degli invii. Le conferme del pannello sono la finestra di `pannello.js` (`.pn-conferma-si`).
- `prove/attacchi-3140.js`: gruppo 115 (63) di `tools/sicurezza-prova.js`, firma `({ browser, BASE, ADMIN, DIR, ok, admin, red, tokenDi,
  post })`. Regole storte e enormi, azioni sulle email che si ripetono di altri spazi o del sito, redattore sui limiti e sul registro, CSRF,
  inneschi con giorni e ore fuori misura, avvisi che non portano dati di altri proprietari, limiti scritti male, "Manda adesso" su un'email
  che si ripete. Dopo, svuotare `<prefisso>sicurezza_tentativi`.
- Comandi nuovi di `spazi-cli.php` (con `INVII_ADESSO='AAAA-MM-GG HH:MM:SS'` nell'ambiente per spostare l'orologio): `campagna <sito|chiave>
  <nome> [tutti|tag:<nome>|tagid:<id>]`, `ripeti <id> '<json>'`, `ripeti-cambia`, `per-giro`, `prossime '<json>' <dopo> <n>`,
  `attributo-data`, `valore <email> <prop> <NOME> <data>`, `flusso <sito|chiave> <nome> '<inneschi>'`, `inneschi '<json>'`, `aut-date`,
  `tag-id`, `limite-spazio <chiave> <contatti> <ora> <mese>`, `uso`, `resto`, `registro [AAAA-MM]`, `avvisi-aggiungi|avvisi-forza <url>
  <eventi>`, `conta <id>`, `esci|rimbalza|spam <email> <prop>`.
- `docs-sviluppo/3.14.0/schermate-3140.js <base> <cartella CMS>`: le schermate `3140-*.jpg` del capitolo 61 (manuale marketing), su un
  sito appena installato.
- `prova-3130.js` legge la versione attesa da `VERSIONE` (prima la aveva scritta dentro).

## prova-3170-astro.js (3.17.0)

Le aperture del cielo e l'Orbita con i pianeti. Prima `php prove/pagina-hero-astro.php <cartella CMS> <url di una foto ritratto>`
(il volto a metà larghezza e al 36% dell'altezza: la prova controlla che quel punto non sia mai coperto): crea
`/astro-<id>-lungo4|corto1|lungo8|nf4/` per orbita, sistema, vialattea, cannocchiale, fasi, cometa, alba ed eclissi.
`AXE=<axe.min.js> [UTENTE=.. PASSWORD=..] node prove/prova-3170-astro.js <base> <cartella foto> [cartella CMS]`: tutte le pagine a 360,
390, 768, 1280 e 1920 px con meno movimento (geometria, foto, volto, primo pulsante entro 844 px, niente animazioni, niente risorse
esterne, `hero-e.js` solo dove serve), Orbita e Sistema in movimento in otto punti del giro, Cannocchiale e Via Lattea col mouse, LCP;
con utente e password le pagine nei temi Cosmo, Aria e Bottega con contrasto sui pixel e axe; con la cartella del CMS il connettore
delle AI (`ai-cli.php accendi`, chiave, `list_widgets` con le condizioni dei campi nuovi, `create_draft` con l'Orbita a pianeti, la bozza
vista e poi cancellata). `IDS=` e `LARGHEZZE=` per provarne solo alcune. Dalla 3.17.0 `prova-hero.js` prova trentatré disposizioni.
