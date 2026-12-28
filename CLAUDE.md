# plumeCMS

Memoria di progetto. Questo file viene caricato all'avvio di ogni sessione.
Leggilo tutto prima di toccare qualsiasi cosa.

## Cos'è

plumeCMS è un CMS in PHP e MySQL con un editor visuale "come Elementor" al
centro. Si carica nella radice di un sito (o in una sottocartella), si apre
il browser, un installatore in cinque passi chiede database, nome del sito e
amministratore, e il CMS è pronto.

Proprietario: Danilo Failli. Il nome l'ha scelto lui il 26 ottobre 2026,
dopo "Officina" (provvisorio) e "CarbonaraCMS". Lingua del prodotto, dei
documenti e dei messaggi: italiano.

Nasce dal pannello del sito danilofailli.it (il "publisher" in `/new/`), che
il 26 ottobre 2026 è stato diviso in un nucleo generico e un modulo con le
cose di quel sito. **Questo progetto contiene solo il nucleo.** Il modulo
`moduli/danilofailli/` e tutto ciò che riguarda quel sito (articoli, pillar,
social, test del burnout) restano nel repository `danilofailli.it`, che è la
prima installazione di plumeCMS.

## Struttura

```
cms/            il CMS: è esattamente quello che si carica sul server
  index.php     front controller della radice
  includes/     motore: cms.php (nome, prefisso, base URL), config.php, db.php,
                contenuti, media, editor*, design, modelli, menu-nav, seo,
                sicurezza*, versioni, form, popup, newsletter*, posta, aggiornamenti
  admin/        il pannello
  sito/         il sito pubblico (viste, feed, sitemap, assets)
  api/          endpoint pubblici (nl.php firma HMAC, csp.php rapporti)
  install/      l'installatore e gli esempi .htaccess / Nginx
  moduli/       i moduli del sito che installa (vuota nel prodotto); addon-attivi.json = gli addon accesi
  addon/        gli otto addon (2.0.0), moduli del prodotto spenti finché non si accendono da Impostazioni > Addon
  temi/         i temi del sito (motore in includes/temi.php, docs/temi.md)
  docs/         la documentazione del CMS
  VERSIONE, CHANGELOG.md, README.md, INSTALLA.md
tools/          cms-pacchetto.py (costruisce gli zip), pacchetto.py (pacchetti per il
                pannello Aggiornamenti), sicurezza-prova.js (261 prove di attacco; quelle degli addon e dei widget stanno in prove/attacchi-*.js)
prove/          prova-install.js (installazione da zero con Playwright), prova-social.js (social ed email del mattino), prova-fine-articolo.js (il riquadro in fondo agli articoli), prova-su-misura.js (il sito su misura), prova-temi.js, prova-pannello-temi.js,
                prova-temi-partenza.js, prova-carica-temi.js (temi), prova-foto-effetti.js (velo ed effetti delle foto), prova-hero.js (le undici aperture),
                foto-sito.js e quanto-foto.py (schermate prima e dopo, al pixel)
esempi/         tema-lavagna/: il tema d'esempio del manuale dei temi (provato, non entra nello zip)
sito-plumecms/  il sito da cui si scarica plumeCMS, fatto con plumeCMS: costruisci.py scrive il pacchetto
                releases/sito/sito-plumecms-<versione>.zip (dalla 2.1.0 uno solo; --max-kb lo divide di nuovo in parti)
tools/manuali-pdf.js  i manuali in PDF (releases/manuali/: i cinque volumi del manuale d'uso, manuale-generale.pdf, manuale-widget.pdf,
                      manuale-marketing.pdf, manuale-crm.pdf, manuale-sicurezza.pdf, e manuale-temi.pdf); tools/manuale-uso-schermate.js
                      le schermate del manuale d'uso (cartella cms/docs/immagini/manuale-uso/, nome rimasto);
tools/consegna.py     lo zip unico da dare a Danilo (releases/consegna/)
```

Stato, decisioni, contesto e diario non stanno qui: stanno nel second brain
(`danilofaillii/second-brain`, cartella `plumecms/`), unica copia.

## Documenti

**Regola di Danilo (29 ottobre 2026): con plumeCMS restano solo il manuale d'uso e il manuale dei temi** (dalla 3.3.0 il manuale
d'uso è in cinque volumi).
Sono gli unici in `cms/docs/`, nello zip, nel sito di plumeCMS e nella pagina Download.

0. Il manuale d'uso, dalla 3.3.0 (richiesta di Danilo, 7 dicembre 2026) in **cinque volumi** con gli stessi numeri di capitolo
   (un capitolo non cambia mai numero; un capitolo nuovo va nel volume del suo argomento, con il numero dopo l'ultimo):
   `cms/docs/manuale-generale.md` (1-7, 12-17, 22, 23, 41, 45, 52-56, introduzione, Checklist finale, Problemi frequenti),
   `manuale-widget.md` (8-11, 46-51, 57), `manuale-marketing.md` (18-21, 31-38, 40, 61, gli addon), `manuale-crm.md` (44),
   `manuale-sicurezza.md` (24-30, 39, 43, 58-60). Ogni volume comincia con il riquadro "I cinque volumi"; un rimando a un altro volume si
   scrive "capitolo N (manuale nome)". Esempi, schermate con i passi numerati, checklist. Le schermate le fa
   `tools/manuale-uso-schermate.js` eseguendo gli esempi su un sito di prova (kit Attività, in `/home/studioprova/public_html`):
   **quando cambia il pannello si rifanno le schermate e si ricontrolla il capitolo**. Un PDF per volume; tetti (`MAX_KB` in
   `tools/manuali-pdf.js`): 14 MB il generale, 10 MB il marketing (dalla 3.6.0), 8 MB gli altri; schermate JPEG a qualità 55. **Non si chiede a Danilo** (regola del
   4 dicembre 2026, "Non chiedermi più del tetto del pdf, fallo e basta"): quando un volume supera il suo tetto si alza quel tetto di
   2 MB e si dice nella consegna. Nel PDF vanno JPEG: Chromium rimette i PNG senza tavolozza e pesano di più.
   `cms/docs/manuale-temi.md`: il manuale per chi costruisce un tema, con il tema d'esempio Lavagna.
   **Copia nel second brain** (richiesta di Danilo, 1 novembre 2026): i manuali (i cinque volumi d'uso, temi, tecnico) stanno anche in
   `second-brain/_comune/manuali-plumecms/` come `plumecms-manuale-*.md` (`plumecms-manuale-generale.md`, `-widget`, `-marketing`, `-crm`,
   `-sicurezza`, `-temi`, `-tecnico`), per tutti i progetti. A ogni versione si rimpiazzano
   (il manuale d'uso senza le immagini: le righe `![...](immagini/...)` diventano "Schermata: ..., nel PDF") e si aggiorna la
   versione nel `LEGGIMI.md` di quella cartella, poi commit e push su `main` del second brain.
1. `docs-sviluppo/` (solo nel repository, mai nello zip): il manuale tecnico (`manuale-tecnico.md`, tutto il CMS letto dal
   codice, con `file:riga`: **quando si cambia il codice si aggiorna anche lui**) e i documenti vecchi (`cms.md`,
   `cms-moduli.md`, `editor-pagine.md`, `sicurezza.md`, `temi.md`, `seo.md`...), superati in alcuni punti: se dicono una
   cosa diversa dal manuale tecnico, vale il manuale (appendice A).

## Come si lavora

- **Costruire il prodotto**: `python3 tools/cms-pacchetto.py` scrive
  `releases/cms/plumecms-<VERSIONE>.zip`. Rifiuta: errori di sintassi PHP
  (controllati con `short_open_tag` acceso), il prefisso `newdf_` scritto nel
  codice fuori da `cms.php` e `db.php`, il dominio danilofailli.it nel codice.
- **Regola di Danilo (27 ottobre 2026): ogni funzionalità nuova aggiorna tre cose, sempre, senza che lo chieda.**
  1. *Il progetto*: codice, prove, `cms/CHANGELOG.md`, `cms/VERSIONE`, il manuale tecnico (e quello dei temi, se tocca i temi),
     il volume del manuale d'uso che tratta quella parte del pannello, se cambia quello che vede chi lo usa (capitolo, passi e schermate con `tools/manuale-uso-schermate.js`).
  2. *I PDF*: `node tools/manuali-pdf.js`, dopo aver aggiornato i manuali.
  3. *Il sito di plumeCMS* (`sito-plumecms/costruisci.py`): `NOVITA` (regola di Danilo, 1 novembre 2026: nella pagina Scarica **non un changelog** ma un elenco
     breve delle ultime versioni, un titolo per riga (`NOVITA_MOSTRATE`), che non scende sotto il riquadro "Cosa serve" accanto, e
     **mai nomi di aziende o servizi di terzi** nelle novità; lo controlla `prova-sito-plumecms.js`. Fuori dalle novità i nomi restano:
     Importa da WordPress, Google e gli orari, WhatsApp, LinkedIn e Facebook); nella pagina Funzionalità **le cose che gli altri CMS non hanno** (regola di Danilo, 7 dicembre 2026, 3.3.1: "Stravolgi la
     pagina funzionalità inserendo le cose pazzesche che non esistono sugli altri CMS"; supera la regola delle 10 caratteristiche del 2 novembre):
     apertura, indice, **otto fasce** (AI collegate `#ai`, Palinsesto `#palinsesto`, Hubble `#hubble`, CRM `#crm`, Aggiornamenti `#aggiornamenti`,
     Il sito si corregge `#si-corregge`, SEO e AEO `#seo`, Editor e widget `#editor`; ognuna con occhiello numerato, tre punti, il riquadro
     "Di solito: ..." e la schermata vera del pannello) e **dieci tessere** "Le cose di sempre, fatte bene" (`TESSERE`, con le ancore
     `#newsletter` e `#sicurezza` che la home usa). Una funzione nuova entra come un punto o una frase di una fascia, o nel testo di una tessera;
     **mai una fascia nuova senza Danilo**, mai una tessera in più; mai nomi di altri prodotti, mai prezzi. Le schermate delle fasce le fa
     `sito-plumecms/schermate-331.js` su un sito col kit Attività appena installato (maschera i percorsi del server e l'indirizzo locale; il sito
     vuole `CMS_MOTORI_PROVA` nel config per la schermata dei motori), poi `costruisci.py --schermate`; `USATE` tiene solo le immagini usate;
     home, Domande frequenti o Installazione se la
     funzionalità le cambia; i numeri scritti nei testi (widget, attacchi). Poi le schermate rifatte sul sito di prova e
     `--schermate`, le parti ricostruite, `prove/prova-sito-plumecms.js` con un controllo per il blocco nuovo.
  Dalla 1.2.5 il numero di versione nelle pagine è automatico (`{versione:plumecms-ultima}`): per una versione del CMS
  senza pagine nuove Danilo carica solo i due zip da Download; le parti del sito servono quando cambiano le pagine.
  Ordine dei comandi: `python3 tools/cms-pacchetto.py --aggiornamento`, `node tools/manuali-pdf.js`,
  `python3 sito-plumecms/costruisci.py`, `python3 tools/consegna.py`, `python3 tools/ver.py` (consegna con `--uno` se il motore dei pacchetti è cambiato senza voci
  nuove del manifest). A Danilo si consegna il pacchetto unico `releases/consegna/plumecms-<versione>-pacchetto-unico.zip` (regola
  del 31 ottobre, sotto), più lo zip completo del CMS e il PDF del manuale da conservare.
- **Regola di Danilo (2 dicembre 2026): lo zip si dà sempre, senza che lo chieda.** "Devi sempre darmi lo zip, non devo chiedertelo."
  A ogni versione finita si manda a Danilo `releases/consegna/plumecms-<versione>-consegna.zip` con lo strumento per inviare i file
  (SendUserFile), nello stesso messaggio della consegna; se le prove mie non sono ancora finite, si manda lo stesso e si dice che sono in corso.
- **Regola di Danilo (31 ottobre 2026): niente più file spezzettati. "Dai prossimi aggiornamenti non serve più che spezzetti i file.
  Me ne dai uno solo che contiene tutte le modifiche."** Ha alzato il limite di caricamento del suo hosting (php.ini). Quindi:
  le modifiche di una versione (codice del CMS ed eventuali pagine del sito di plumeCMS) arrivano in **un solo pacchetto** da caricare
  in Impostazioni > Aggiornamenti; le parti del sito non si dividono più sotto 1900 KB (`costruisci.py --max-kb` alto). Supera le regole
  vecchie "file uno per uno" e "parti sotto 1900 KB" per quello che si consegna a lui. Attenzione alla trappola del motore nuovo: se
  una versione cambia il motore dei pacchetti (`includes/aggiornamenti.php`) e il pacchetto usa voci nuove del manifest, codice e
  pagine non stanno nello stesso pacchetto (`consegna.py` controlla le voci; se il motore cambia solo dentro, `--uno`).
- **Regola di Danilo (29 novembre 2026): lo zip per la console Hubble si chiama `hubble.plumecms-<versione>.zip`.** Lo scrive
  `tools/cms-pacchetto.py` in `releases/hubble/`, e `consegna.py` lo mette nella consegna sotto `hubble/`. Su hubble.plumecms.it mai il
  pacchetto unico. **Dalla 2.47.0 (Danilo, 30 novembre 2026: "Nessuno deve avere la possibilità di crearsi il proprio hubble. Hubble è solo
  una prerogativa di plumecms")** l'addon `addon/hubble/` NON sta più nello zip completo, nell'aggiornamento normale né nel pacchetto unico:
  solo in `hubble.plumecms-<v>.zip` (installazione) e `hubble.plumecms-<v>-aggiornamento.zip` (aggiornamento della console, nel Download del
  sito ufficiale come file nascosto, serie `hubble.plumecms-ultima-aggiornamento` che la console chiede da sola). I siti si collegano solo a
  `https://hubble.plumecms.it`; su un sito che non è la console l'addon si spegne e si cancella alla prima pagina.
- **Regola di Danilo (4 dicembre 2026): un solo ramo, `Progetto`, nel repository `danilofaillii/PlumeCMS`.** "Da oggi voglio che crei un solo
  branch Progetto dentro il repo PlumeCMS e non utilizzi altro." Ogni commit e ogni push vanno su `Progetto` (nato da f66961a, la 2.67.0); i rami
  `claude/*` vecchi non si usano più. Le copie di lavoro degli agenti restano locali e non si pubblicano mai: il loro lavoro entra in `Progetto`.
- **Regola di Danilo (4 dicembre 2026): a ogni versione gli zip vanno in `_Ver/` del ramo `Progetto`, al massimo gli ultimi 10.** Scelti da
  lui: il pacchetto unico di plumeCMS e l'aggiornamento della console Hubble (`hubble.plumecms-<v>-aggiornamento.zip`), quindi 5 versioni.
  Dopo `tools/consegna.py`: `python3 tools/ver.py` (copia e toglie i più vecchi oltre 10), poi `git add -A _Ver`, commit e push su `Progetto`.
  Git conserva nella storia anche gli zip tolti: il repository cresce di circa 50 MB a versione (detto a Danilo).
- **Pacchetto di aggiornamento** per un'installazione esistente:
  `python3 tools/cms-pacchetto.py --aggiornamento`. Si carica dal pannello,
  Impostazioni, Aggiornamenti.
- **Versione**: `cms/VERSIONE` (oggi 3.17.0; sempre tre numeri: "beta" va nel CHANGELOG, mai nel nome dello zip, se no la serie "ultima" del Download non lo riconosce) e una voce in `cms/CHANGELOG.md` a ogni
  zip con contenuto diverso. Mai cambiare il contenuto di una versione già data.
- **Prove** prima di dire finito:
  - `php -n -d short_open_tag=1 -l` su ogni file PHP toccato, `node --check` sui js;
  - installazione da zero: `prove/prova-install.js` (vedi `prove/LEGGIMI.md`);
  - attacco: `CMS_DIR=<cartella del CMS installato> node tools/sicurezza-prova.js <base> <utente> <password> [prefisso-pannello]`,
    poi svuotare `<prefisso>sicurezza_tentativi`;
  - le pagine si provano nel browser come un utente (Playwright), non con un `curl` che risponde 200.
- **PHP come sui server veri**: Hostcare (il primo cliente) ha PHP 8.4.27, MySQL 8.0.46
  in modalità stretta, Apache 2.4 con cPanel e ModSecurity. In locale si prova con
  PHP 8.4.27 in Docker: `dockerd`, immagine `php:8.4-cli` con `pdo_mysql` (l'immagine di serie NON lo ha: si compila con
  `docker-php-ext-install pdo_mysql`, fatto il 5 novembre 2026 dal revisore della 2.25.1).
- **Regole di interfaccia** (regola globale di Danilo, 1 novembre 2026): prima di toccare pannello, editor, installatore, addon o sito
  si legge `docs-sviluppo/regole-interfaccia.md` (copia in `second-brain/_comune/regole-interfaccia.md`, valida per tutti i progetti;
  se cambia una, si aggiorna l'altra) e si chiude con la sua checklist. Le prove sono `prove/prova-ux-pannello.js` e `prove/prova-ux-editor.js`.
- **Regola di Danilo (2 novembre 2026): le aperture (hero) nuove hanno l'aspetto e lo stile di quelle che ci sono già.** Proporre
  disegni in un altro stile (una fioreria chiara con caratteri da rivista) è stato respinto: "non c'entrano nulla con le hero che sono già
  nel sito". Ogni proposta o disposizione nuova si disegna nella lingua delle undici di `includes/editor-hero*.php` (foglio
  `sito-plumecms/immagini/aperture.webp`), tema Cosmo: fondo scuro blu notte (`--bg #060a17`) con aloni viola e ciano; occhiello piccolo
  maiuscolo spaziato in ciano (`.occhiello`); titolo in Space Grotesk 700 maiuscolo, con la parte in evidenza sfumata ciano-viola
  (`.hero h1 em`, `--grad`); testo Inter grigio (`--testo-2`); pulsante viola pieno e pulsante a filo ciano (`.btn-viola`, `.btn-filo`);
  la foto è una schermata in una finestra di vetro, in bianco e nero con il velo ciano-viola (`.finestra`); riquadri di vetro con onda e
  barre "Leggero", "Meno peso", "Più tempo" (`.chip`). Testo d'esempio quello del sito: "Il tuo sito, leggero come una piuma."
  Cambia solo la disposizione; con gli altri temi i colori seguono il tema. Proposte del 2 novembre: 15 tavole
  (`https://claude.ai/artifact/D72dbZ333x6ctQLqUk9Uzt`): Danilo ha scelto tutte e 15, fatte nella 2.17.0.
- **Regola di Danilo (5 dicembre 2026): mai riferimenti a siti. "Io non voglio MAI che fai riferimento a siti. Io posso passarti documenti
  e report di siti per farti vedere cosa fare o migliorare, ma tu non devi mai fare riferimento ai siti. Devi essere puro, pulito."**
  Nelle risposte, nel prodotto (codice, commenti, CHANGELOG, manuali, sito di plumeCMS, novità), nelle prove, nei documenti di sviluppo e nei
  messaggi di commit non si nomina mai un sito (né di clienti, né di Danilo, né quello di un report che lui passa): si scrive il problema e la
  soluzione in generale ("un sito con la Barra contatti spenta", "segnalazione di Danilo"). Restano solo i nomi che fanno funzionare il codice
  (plumecms.it, hubble.plumecms.it, il controllo di `cms-pacchetto.py` che rifiuta un dominio, la migrazione del vecchio indirizzo ufficiale in
  `includes/firma.php`). Nei nomi di prova si usano nomi inventati (Bottega Rossi, Studio Faro).
- **Regola di Danilo (30 novembre 2026): niente addon verso un CRM esterno.** L'addon che mandava i form a un CRM esterno
  (2.41.0) è tolto nella 2.49.0, al suo posto il CRM interno (addon `crm`). Non riproporlo.
- **Regola di Danilo (3 novembre 2026): niente import da WordPress.** "Funziona malissimo e non ho intenzione di proseguire
  questa cosa. Non facciamo import da wordpress." Tolto nella 2.20.0 con il plugin Ponte, da codice, prove, manuali, sito di
  plumeCMS e CHANGELOG. Non riproporlo.
- **Regola di Danilo (3 novembre 2026): ogni consegna finisce con una riga con data e ora di inizio e di fine del lavoro**, ora
  italiana (Europe/Rome), per esempio "Iniziato: 3 novembre 2026, 16:20. Finito: 3 novembre 2026, 19:05." L'inizio è il momento in cui
  si è partiti con il lavoro di quella versione (il "parti" di Danilo, il primo commit o il lancio dell'agente).
  **Anche nel SAL ogni voce ha data e ora** (regola di Danilo, 3 novembre 2026): Fatto con l'ora in cui è finita, In corso con l'ora
  in cui è cominciata (e l'ultimo segno di vita, per esempio l'ultimo file scritto dall'agente), Da fare con l'ora prevista. Le ore si
  prendono dai commit, dai file e da `TZ=Europe/Rome date`, mai a memoria.
- Niente librerie esterne nel CMS (SortableJS e Quill sono serviti in casa).
- Niente credenziali nel repository né in chat.
- Italiano ovunque, niente trattini lunghi, niente caratteri a 4 byte nei file
  (si scrivono come entità HTML).

## Decisioni prese

Le decisioni complete, con data e perché, stanno nel second brain, `plumecms/decisioni.md`. In breve:

- **L'editor è la copia di Elementor** (25 ottobre 2026): controlli di gruppo,
  schede Stile e Avanzate per ogni elemento, colori e caratteri globali, Theme
  Builder per header e footer, trenta widget di Elementor free e Pro, 252 icone
  disegnate in casa. Ricreato dall'analisi del codice di Elementor Pro 4.3.2.
- **CMS installabile, una sola base di codice** (26 ottobre 2026): nucleo generico
  più moduli, installatore dal browser, prefisso delle tabelle e base URL configurabili.
- **Versioni di ogni modifica dell'editor** in una tabella unica, con confronto
  leggibile, anteprima e ripristino.
- **Un solo menu "Editor"** nel pannello per tutte le impostazioni dell'editor, con esporta e importa in JSON.
- **A prova di attacco prima di pubblicare** (26 ottobre 2026): audit, blindatura,
  tre giri di attacco con agenti nuovi fino a zero brecce sopra il livello basso.
  Il redattore gestisce solo contenuti, media, categorie e tag.
- **Nome: plumeCMS** (26 ottobre 2026).

## Stato al 31 ottobre 2026

Fatto: plumeCMS 3.17.0 (28 dicembre, 17:15-): **le aperture del cielo** (Danilo, con un prompt dettagliato: sette aperture a tema astronomia
e l'Orbita con i pianeti con il nome). `includes/editor-hero-e.php`, `sito/assets/hero-e.css`, `hero-e.js` (solo Via Lattea e Cannocchiale, segno
`data-ed-hero-e`), campi nuovi con la condizione sulla disposizione in `editor-widget.php` (pianeti, cielo, stelle, mirino, fasi, scia, alba, corona),
l'Orbita con i pianeti in `editor-hero-c.php` e nel blocco 3.17.0 di `hero-c.css` (girano tutti insieme: su anelli opposti si toccherebbero). 33
disposizioni. Tecnico 112, manuale widget 11 (righe, esempio, schermata `11-cielo.jpg` = la tavola), tavola `docs-sviluppo/3.17.0/tavola-aperture-cielo.png`
(`sito-plumecms/tavola-cielo.py`), `prove/pagina-hero-astro.php` e `prove/prova-3170-astro.js` (3664: geometria a 5 larghezze, volto mai coperto,
pianeti mai sopra la foto anche in movimento, contrasto sui pixel e axe in Cosmo, Aria, Bottega, MCP). **Trappola pagata**: `scrollIntoView` fa scorrere
anche un riquadro con `overflow:hidden` più basso del suo contenuto (l'Alba col pianeta): le scene del cielo hanno `overflow:clip`. Prove sul sito:
3664/3664 (l'unico KO del giro intero era la prova), `prova-hero.js` 475/475, le 26 di prima identiche alla 3.16.4 nell'HTML (52 pagine) e al pixel (104 foto).
Sullo zip: install 38/38, astro 1629/1629 (360, 390, 1280, Cosmo e Aria, MCP), aggiornamento 3.16.4 -> 3.17.0 13/13 con le pagine identiche al byte (solo
il foglio unito della pagina con l'Orbita cambia nome). PDF senza difetti (widget 6063 KB). Non rifatti: pacchetto unico, attacchi, prova del sito di plumeCMS.

Fatto: plumeCMS 3.16.4 (28 dicembre): **il rapporto di accessibilità completo** (Danilo: "Il PDF deve contenere tutte le pagine con problemi,
altrimenti come faccio a passare il file a un'AI per risolvere?"). `accessibilita-rapporto.php` senza i tagli a 40 (da sistemare e sistemati),
indirizzo intero della pagina, widget con il codice, sezione "Come si sistemano" (perché e cosa fare per tipo). Nella stessa schermata centinaia di
"1 a 1 (#ffffff su #ffffff)": `acc_contrasto_albero()` ignorava i controlli `sfondo` del widget (l'Invito di partenza ha una sfumatura con il testo
bianco); ora `acc_fondo_sfondo()`/`acc_fondo_valore()`, sfondo della parte col selettore più lungo, sopra sfumature e foto non si misura. Tecnico 107.4,
107.9, 107.12; generale 64. `prove/prova-3164-acc.js` 12 (3.16.3: 4/12), `acc3160-cli.php inviti`. Prove sullo zip: install 38/38 radice, acc 3160 55/55,
3164 12/12. Non rifatti: aggiornamento, pacchetto unico, attacchi, sito di plumeCMS (cambiati due file del CMS e la voce delle novità).

Fatto: plumeCMS 3.16.3 (28 dicembre): **il rapporto di accessibilità si stampa** (Danilo, con la schermata: "Stampa o salva in PDF" non
faceva nulla). `data-al-clic="print()"` faceva partire `window.print` sul pulsante (`chiama()` di `pannello.js` usa `fn.apply(el)`): "Illegal
invocation". Ora `data-pn-stampa` in `pannello.js`; era l'unico `data-al-clic` su una funzione del browser. `prova-3160-acc.js` ora preme il pulsante
(prima lo contava soltanto). Prove sullo zip: install 38/38 in radice, acc 3160 55/55 col clic, riproduzione isolata prima/dopo. Non rifatti:
aggiornamento, pacchetto unico, attacchi (cambiati solo due file del pannello). Contenitore nuovo: la 3.16.2 di confronto ricostruita da 0c8fdff.

Fatto: plumeCMS 3.16.2 (22 dicembre, 09:06-10:10): **la demo che non si ferma** (Danilo, dopo aver messo online demo.plumecms.it nello
stesso account dell'hosting di altri 11 domini, che non può spostare: limitare e controllare i caricamenti, allegati dei form verificati,
CSV al massimo 2 righe, "non devono esserci MAI stop della demo", registro dettagliato, nessun malintenzionato deve far cadere il server;
più il primo utente nascosto agli ospiti). `includes/demo-guardia.php` (caricato da `config.php` solo con `CMS_DEMO`): `.user.ini` con i
limiti stretti (larghi solo durante la pausa, per lo zip di aggiornamento), 413 oltre 3 MB, limiti per indirizzo su file
(`aggiornamenti/demo/limiti/`), 8 posti con `flock` (503 "la demo è piena"), file solo immagini vere fino a 25 MP (PDF nei form, CSV
nell'importazione), tetto di 150 MB contato in fila (`peso.json`), database oltre 50 MB di crescita = azzeramento subito, salute ogni 5
minuti, registro in `aggiornamenti/demo/eventi/` letto da Impostazioni > Demo. Tecnico 111, generale 62 (schermata `3162-demo-registro`,
script `docs-sviluppo/3.16.2/schermate-3162.js`; rifatte le tre `3160-demo-*`), `prove/prova-3162-demo.js` 55, `prove/carico-3162-demo.js`.
**La prova `prova-3160-demo.js` dalla 3.16.2 vuole `DEMO_IP_POST_MINUTO` e `DEMO_IP_MINUTO` alti nel config** (manda più di 40 POST al
minuto); `prova-aggiornamento.js` ora preme il pulsante del modulo di nome e password (nella demo il primo è "Entra nella demo").
Aggiornare la demo: Rimanda, 5 minuti, zip di aggiornamento, Fissa lo stato. Batteria `$S/v3162/b.sh`, `v.sh`, `pu.sh`, `pu2.sh`, `g116.js`.
Prove sugli zip: install 38/38 radice e cartella (sito normale senza `.user.ini` né `aggiornamenti/demo`), demo 3160 95/95 e 3162 55/55
radice e cartella, carico 1000 pagine e 300 caricamenti insieme 9/9 (solo 200 o 503, tetto mai superato), aggiornamento 3.16.1 -> 3.16.2
13/13 con 15 pagine ed email identiche al byte, demo 3.16.1 aggiornata 13/13 e poi 55/55, rifiuto del pacchetto unico 7/7, pacchetto
unico su 3.16.1 ufficiale 204/204 e consegna unica 18/18 (prima 204/205 e 17/18: novità 3.13.0 uscita dall'elenco, prova corretta),
attacchi 2617/2629 con i 12 KO tutti nel gruppo 116 (la guardia rispondeva 429 prima delle regole che il gruppo misura: il gruppo ora
alza i limiti nel config che accende) poi 116 da solo 45/45, zero fatali. **Non provato**: LiteSpeed e Apache veri con `.user.ini`,
un attacco di traffico vero da molti indirizzi.

Fatto: plumeCMS 3.16.1 (22 dicembre, 07:16-07:55): **la versione nuova anche con il controllo spento e il grafico delle installazioni**
(Danilo, con due schermate: la console Hubble diceva "Hai già l'ultima versione" anche dopo "Controlla adesso", con la 3.16.0 già nel
Download di plumecms.it; il riquadro "Installazioni di plumeCMS" della dashboard con le barre sopra l'elenco delle versioni). Cause:
`versione_nuova()` scartava la memoria del controllo quando la spunta "Controlla da solo" era spenta (sulla console lo era); `.db-barre`
aveva 8 colonne fisse e 12 giorni di storico andavano a capo. Corretti `versione_nuova()`, il rapporto a Hubble, il riquadro Versione di
Aggiornamenti, `.db-barre` con `grid-auto-flow:column` e gli ultimi 8 giorni. Tecnico 110, `prove/prova-3161.js` 18 (sulla 3.16.0 5/18).
Il giro della notte controllava già sempre: la console si sarebbe aggiornata da sola di notte. Prove (`$S/v3161/b.sh`, `pu.sh`): 3161
18/18 radice, cartella e sito aggiornato, aggiornamento 3.16.0 -> 3.16.1 13/13, rifiuto del pacchetto unico 7/7, pacchetto unico su
3.16.0 ufficiale 204/204, consegna unica 18/18, attacchi 2629/2629, zero fatali.

Fatto: plumeCMS 3.16.0 (21 dicembre, 21:00-23:30): **demo, accesso con l'impronta o il volto, accessibilità, lingue, link in una nuova scheda** (Danilo:
"Partiamo con "Provalo senza installarlo", accesso con l'impronta o il volto, Accessibilità e multilingua", poi "Aggiungi la possibilità di far aprire
un link in un'altra pagina, ovunque si inserisce un link"). Cinque agenti in worktree sparse da e43381a (regole in `$S/v3160/COMUNE.md`), uniti da me in
`/home/user/wt-v3160`, ramo `v3160`. Demo (`includes/demo.php`, `CMS_DEMO` nel config, "Entra nella demo", azzeramento ogni ora col ripristino sicuro,
Impostazioni > Demo, `tools/demo-stato.php`, passi per Danilo in `docs-sviluppo/3.16.0/demo-installare.md`, pagina `/prova-la-demo/` del sito; tecnico 105,
generale 62, gruppo 116). Passkey (`includes/passkey.php`, `admin/assets/passkey.js`, anche nell'area del CRM; tecnico 106, sicurezza 63, gruppo 117; la
prova vuole un sito su `localhost`). Accessibilità (`includes/accessibilita.php`, controllo settimanale, rapporto, dichiarazione; tecnico 107, generale 64,
gruppo 118). Lingue (`includes/lingue.php`, `includes/lingue/*.php`, Impostazioni > Lingue, widget `lingue`: 162 widget, strumento AI `translate_content`;
tecnico 108, generale 65, gruppo 119). Link in una nuova scheda (`includes/link-nuova.php`, `scegli-link.js`, colonne `popup.pulsante_nuova`,
`moduli.grazie_nuova`; tecnico 109, gruppo 120). Prove `prove/prova-3160-{demo,pass,acc,lingue,link}.js`. **`prova-install.js` crea `pagina-di-prova`:
prima di `kit-cli.php` si cancella, se no kit-cli esce con 3 e le prove di lingue e attacchi falliscono.** Prove mie sugli zip (`$S/v3160/m/b.sh`, `r.sh`,
`pu.sh`, `at.sh`): install 38/38 radice e cartella, demo 95/95, passkey 64/64, lingue 61/61, link 30/30, accessibilità 55/55 (senza axe) radice e cartella,
aggiornamento 3.15.1 -> 3.16.0 13/13 con 15 pagine ed email identiche al byte (con e senza kit), lingue, link e accessibilità sul sito aggiornato, rifiuto
del pacchetto unico 7/7, pacchetto unico su 3.15.1 ufficiale 203/203, consegna unica 18/18 (la prova ora conta 10 pagine), attacchi 2629/2629, zero fatali. **Non provato**:
telefoni e computer veri con impronta o volto, Safari e Firefox, Apache, lettore di schermo vero, demo.plumecms.it vera, `translate_content` con un client vero.

Fatto: plumeCMS 3.15.1 (18 dicembre, 20:54-22:10): **il collaudo di Atelier** (Danilo: "atelier collauda plumeCMS"). `ui_audit.py` della skill
(390, 768, 1280, 1920 px, axe-core) su 8 pagine del sito col kit Attività e 14 del pannello, più `prova-ux-pannello.js` e `prova-pannello-telefono.js`.
Per farlo girare: Playwright di Python (`pip install --break-system-packages playwright==1.58.0`), contesto con `bypass_csp=True` (la CSP a nonce
blocca axe) e `storage_state` del pannello (wrapper `$S/atelier/audit_accesso.py`, giri in `$S/atelier/giro.sh`, riassunto `sintesi.py`). Corretti:
menu del pannello (`a.nav-testa` fuori dal `summary.nav-apri`: axe nested-interactive e bersaglio di 19 px), `--accent` che nel pannello non
esiste (Le AI e il tuo sito con periodo, barre e legenda invisibili; schede di Addon, Moduli, Sondaggi, Vetrina, Membri, Statistiche), etichette di
Utenti, Aggiornamenti e Menu, pallini dei caroselli a 24 px, freccina di Menu, righe di Media al telefono. Tecnico 104. Prove sugli zip (`$S/v3151/b.sh`):
install 38/38 radice e cartella, rifiuto del pacchetto unico 7/7 e 6/6, aggiornamento 3.15.0 -> 3.15.1 13/13 (cambia solo la home, per la regola dei
pallini), email identiche, pacchetto unico sul sito ufficiale di prova 199/199, consegna unica 18/18, attacchi 2503/2503, zero fatali; ux pannello sulle
pagine toccate nei quattro aspetti, addon Vetrina, Membri e Statistiche accesi 195/195, telefono 81/81. Accettati: "Vai al contenuto" di 1 px, campo
esca, link nel testo, avvisi di `slop_lint.py` che sono lo stile di plumeCMS. **Non provato**: `prova-ux-editor.js`, lettore di schermo vero, Safari e Firefox.

Fatto: plumeCMS 3.15.0 (17 dicembre, 06:40-): **il pacchetto unico solo sul sito ufficiale** (Danilo: "Da oggi, l'aggiornamento pacchetto unico deve poter essere installato solo su plumeCMS e non sui siti che lo utilizzano"). `tools/consegna.py` mette l'azione `solo-sito-ufficiale` nel manifest del pacchetto unico (e del `-2-sito`); `agg_leggi_manifest()` la rifiuta se `cms_sito_ufficiale_qui()` dice no, con `agg_solo_ufficiale_messaggio()` (dice di caricare `plumecms-<V>-aggiornamento.zip` o Installa ora): fermo al caricamento, all'applicazione, nel giro automatico e in Installa ora; anche sulla console Hubble. I motori fino alla 3.14.0 rifiutano su ogni sito ("Azione sconosciuta"), per questo **quando la versione di prima è sotto la 3.15.0 la consegna mette prima lo zip di aggiornamento** e il LEGGIMI lo fa caricare per primo (solo per la 3.15.0). `tools/pacchetto.py` conosce l'azione. **Le prove che applicano il pacchetto unico vogliono `define('CMS_SITO_UFFICIALE_PROVA', true);` nel config del sito di prova.** Tecnico 103, manuale sicurezza 28 ("Il pacchetto unico: solo sul sito ufficiale"), `prove/prova-3150.js` (modi rifiuto, sconosciuta, ufficiale), `prova-consegna-unica.js` col ponte. Batteria `$S/v3150/b.sh`, `r2.sh`.

Fatto: plumeCMS 3.14.0 (16 dicembre, 20:27-22:06): **email che si ripetono, N giorni dopo una data, avvisi verso l'app, limiti per spazio** (Danilo: "Bastano i limiti dell'admin, procedi con la 3.14.0": gli spazi NON entrano nelle licenze). Agente nella worktree `/home/user/wt-v3140`, ramo `v3140` (20:28-21:38), unito con un fast-forward. `includes/newsletter-periodiche.php` (madre e figlie, settimana, mese anche "il primo lunedì", ogni N giorni, fine; un giro per data con indice unico e UPDATE condizionato, dopo un fermo un giro solo; vista "Si ripetono", `tag_dest`, Ripeti nello spazio, `vai=periodiche`; "Manda adesso" rifiutato su una ripetuta), innesco "N giorni dopo una data" (-3650..3650, recupera 2 giorni), tag dall'API che fanno partire "Riceve un tag", `includes/newsletter-avvisi.php` (contatto.disiscritto, .rimbalzato, .spam, invio.completato, con `proprietario`; un indirizzo nuovo nasce con tutti gli eventi spuntati), addon spazi 1.1.0 (limiti per spazio contatti, ora, mese; 409 sui contatti, email in coda; registro degli invii per mese). Orologio di prova `CMS_INVII_ADESSO`. Tecnico 102, marketing 61 esteso (schermate `3140-*`, script `docs-sviluppo/3.14.0/schermate-3140.js`), contratto API aggiornato, `prove/prova-3140.js` 125, gruppo 115 (63). Prove mie sugli zip (`$S/v3140/mio/b.sh`, `pu.sh`): install 38/38 radice e cartella, 3140 125/125 e 3130 95/95 radice, cartella e sito aggiornato, aggiornamento 3.13.0 -> 3.14.0 13/13 con 15 pagine ed email identiche al byte, pacchetto unico su 3.13.0 197/197, consegna unica 17/17, attacchi 2503/2503, zero fatali, PDF senza difetti (marketing 9650 KB su 10240: la prossima schermata lo supera, si alza il tetto). **Non provato**: posta vera, Apache, un programma esterno vero sugli avvisi, giorni che passano davvero, cambio d'ora vero, migliaia di contatti per spazio.

Fatto: plumeCMS 3.13.0 (16 dicembre, 09:32-12:10): **gli spazi email dei professionisti** (Danilo, dalle richieste di un programma esterno che ospita una rete di professionisti: "Se la richiesta può riguardare qualsiasi altro progetto... facciamola"; travaso in `_ponti.md`). Agente nella worktree `/home/user/wt-v3130`, ramo `v3130` (09:41-11:36), unito con un fast-forward. Nucleo: colonna `proprietario_id` (0 = il sito) su contatti, modelli, sezioni, campagne, flussi e tag, indice unico (`email`, `proprietario_id`), ogni ricerca per email del sito sul proprietario 0 (elenco nel tecnico 101), lista nera, rimbalzi e spam per tutti, uscita solo da chi la chiede, invio solo a iscritti o con avviso registrato; campagne di servizio (solo admin). API contatti con `proprietario`, `avviso`, `riceve`/`perche` e DELETE (solo con gli spazi accesi). Addon `spazi` (spento di partenza): `api/spazi.php` (crea, `?accesso=1` link monouso 2 minuti, `?controllo=1`, permesso `spazi:scrivi`), area `/spazio/` (contatti in sola lettura tranne i tag, editor a blocchi, modelli e automazioni condivisi da copiare, programmate, statistiche; sessione 8 ore, 2 senza attività), mittente col nome del professionista e Reply-To suo, limiti 200/2000/300. Manuale marketing 61 (schermate `3130-*`, script `docs-sviluppo/3.13.0/schermate-3130.js`), tecnico 101, contratto per chi collega l'app in `docs-sviluppo/3.13.0/contratto-api.md`, `prove/prova-3130.js` 95, gruppo 114 (76). Prove mie sugli zip (`$S/v3130/m/b.sh`, `pu.sh`): install 38/38 radice e cartella, 3130 95/95 radice, cartella e sito aggiornato, aggiornamento 3.12.0 -> 3.13.0 13/13 con 15 pagine ed email identiche al byte, pacchetto unico su 3.12.0 198/198, consegna unica 17/17, attacchi 2440/2440, zero fatali, PDF senza difetti (marketing 9287 KB). Da decidere con Danilo per la 3.14.0 (ricorrenti, N giorni dopo una data, webhook, limiti): gli spazi nelle licenze o solo limiti dell'admin. **Non provato**: posta vera, Apache, un programma esterno vero, Safari e Firefox, migliaia di contatti per spazio.

Fatto: plumeCMS 3.12.0 (15 dicembre, 15:24-17:08): **il sito parte vuoto, i siti di partenza in bozza, Elimina tutte le personalizzazioni** (Danilo: "L'installazione del cms deve partire vuota... in dashboard la possibilità di caricare il sito... un pulsante Elimina tutte le personalizzazioni, con UAC e descrizione di cosa viene tolto"; scelte: "Solo una home bianca", "tutto tranne l'utente loggato", "Voglio che sia possibile creare pagine e metterle in bozza"). `includes/sito-partenza.php` (`partenza_crea_base`, `partenza_carica`, `partenza_frase`, `partenza_azzera`), `kit_costruisci()` con `bozza` (pagine e articoli in bozza, home del kit nella bozza della home, menu nuovo senza posizione), installatore senza carte dei kit, riquadro `sito-partenza` della dashboard (solo siti non in prova) con il `<dialog id="db-azzera">` (password e spunta), azioni `carica` e `azzera` in `admin/tipo-sito.php`, Su misura in bozza fuori dalla prova, passo `definitivo` dei Primi passi solo per i siti in prova. Sul sito vuoto `/blog/` è 404 finché non c'è la pagina Blog. **Le prove che vogliono un sito col kit** lo fanno con `prove/kit-cli.php <cartella> <kit>` (pubblicato e in prova, come l'installatore fino alla 3.11.0): `prova-kit.js` vuole la cartella del CMS come quinto argomento; `prova-su-misura.js` vale solo fino alla 3.11.0. Tecnico 100, manuale generale capitolo 2 riscritto (schermate `02-sito-partenza`, `02-azzera`, script `docs-sviluppo/3.12.0/schermate-3120.js`; tolta `02-tipo-sito`), `prove/prova-3120.js` 47 (azzera il sito: per ultima), gruppo 113 (`prove/attacchi-3120.js`), il gruppo 23b degli attacchi adattato. Sito: novità 3.12.0, pagina Installazione con le schermate nuove dell'installatore. Prove mie sugli zip (`$S/v3120/`: `c.sh`, `u.sh`, `pu.sh`, `at.sh`, `g113.js`): install 38/38 radice e cartella, prova 3.12.0 47/47 radice e cartella, kit Attività con kit-cli 32/32, aggiornamento 3.11.0 -> 3.12.0 13/13 con le 14 pagine identiche al byte, dashboard del sito aggiornato in prova 7/7, eliminazione su un sito aggiornato con il negozio, pacchetto unico su 3.11.0 198/198, consegna unica 17/17, attacchi 2364/2364 su un sito nuovo, zero fatali, PDF senza difetti (generale 6999 KB). Corretti dalle prove: il gruppo 113 contava le impostazioni (la dashboard riscrive da sola la memoria del controllo versione), il 23b si aspettava il Su misura rifiutato dopo il Definitivo, l'In breve dell'Installazione a 65 parole. Il pacchetto unico in `_Ver/` pesa 52 MB (GitHub avvisa oltre 50, rifiuta oltre 100). **Non provato**: un hosting vero, Apache, un sito vero con migliaia di foto (l'eliminazione cancella file uno per uno), Safari e Firefox.

Fatto: plumeCMS 3.11.0 (11 dicembre, 12:47-14:40): **header fermo, moduli dei siti in Hubble, database in sola lettura** (Danilo, tre richieste: un video con l'header che "flippa"; "anche in hubble sia evidenziata la presenza di moduli nel sito"; "una pagina per eseguire SQL in sola lettura", le ultime due da fare "con la prossima richiesta"). Header: via `backdrop-filter` da `.top` (`sito.css:39`) e `.ed-testata` (`tema.css:5`), fondo pieno anche nei 19 temi con l'header trasparente (al 96% si vedeva l'ombra dei titoli), manuale dei temi 7.4, tecnico 99, `prove/prova-3110-header.js` 97 (44 KO sulla 3.10.0); il lampeggio non si riproduce nel Chromium delle prove. Hubble (agente H, worktree `/home/user/wt-v3110h`): voce `moduli` del rapporto (`hubble_moduli()`, mai percorsi), etichetta "Moduli suoi: N", filtro `?f=moduli`, riquadro nella scheda, semaforo giallo, riga nel mensile; tecnico 97, sicurezza 43, `prove/prova-3110-h.js` 60, gruppo 111. Database (agente S, `/home/user/wt-v3110s`): `includes/sql-lettura.php`, `admin/sql-lettura.php`, password ogni 15 minuti, transazione READ ONLY, 5 s, 500 righe, segreti mascherati, CSV, registro; `campi-protetti.js` con `data-sempre-protetto`; tecnico 98, sicurezza 60, `prove/prova-3110-s.js` 47, gruppo 112. Batteria `$S/v3110/m/b.sh`, `at.sh`, `pu.sh`. Prove mie sugli zip: install 38/38 radice e cartella, header 97/97 e database 47/47 radice, cartella e sito aggiornato, avviso 3.10.0 21/21 e moduli 3.9.0 53/53 radice e cartella, console da zero 38/38, moduli in Hubble 60/60 (anche sito aggiornato), gruppo 111 41/41, hubble 340 96/96, 253 126/126, aggiornamento 3.10.0 -> 3.11.0 13/13 (le pagine cambiano solo nella regola dell'header e nei `?v=`), pacchetto unico su 3.10.0 198/198, consegna unica 17/17, attacchi 2354/2354 (il primo giro 2353: il gruppo 112 usava la sessione del redattore chiusa dai gruppi prima, prova corretta), zero fatali, PDF senza difetti (sicurezza 4157 KB). **Non provato**: Chrome sul Mac vero per il lampeggio, MariaDB per il tempo massimo delle query, hubble.plumecms.it vero, Apache. `prova-hubble-sito.js` all'agente H dava 68/70 (la finestra della notte della 3.9.0: non verificato se c'era già sulla 3.10.0).

Fatto: plumeCMS 3.10.0 (11 dicembre, 11:15-): **il sito con moduli suoi che non è aggiornato si vede subito** (Danilo: "sui siti che hanno moduli personalizzati, spenta di partenza, ma in dashboard deve comparire in modo evidente che il sito non è aggiornato, di procedere quanto prima"). Spunta "Aggiorna da solo anche se il sito ha moduli suoi" (`aggiornamento_auto_moduli`, di partenza '0', solo sui siti con moduli; `agg_auto_puo_qui()` in `includes/giro.php`; con la spunta `agg_auto_tocca_moduli()` vale come forzando). Avviso `#db-indietro` in cima alla dashboard, non si chiude, solo amministratore: versione del sito, quella nuova e da quanti giorni, il perché, "Aggiornalo quanto prima", Scarica e prepara. `.agg-card` con `overflow-wrap:anywhere` (Aggiornamenti scorreva di lato al telefono con percorsi lunghi). Tecnico 96, manuale sicurezza 28 (schermata `3100-avviso.jpg`, `docs-sviluppo/3.10.0/schermate-3100.js`) e 59, generale (dashboard), `prove/prova-3100-indietro.js` 21, gruppo 110 (`prove/attacchi-3100.js`). Batteria `$S/v3100/b.sh`, `at.sh`. Prove mie sugli zip: install 38/38 radice e cartella, avviso 21/21 e moduli 53/53 radice, cartella e sito aggiornato, notte 22/22, aggiornamento 3.9.0 -> 3.10.0 13/13 con le 14 pagine identiche al byte, pacchetto unico su 3.9.0 198/198, consegna unica 17/17, ux pannello 99/99 su dashboard, Aggiornamenti e moduli, attacchi 2327/2327, zero fatali. **Non provato**: un sito vero con il suo modulo, Apache.

Fatto: plumeCMS 3.9.0 (11 dicembre, 10:33-): **i moduli personalizzati nel pannello e l'aggiornamento automatico di notte** (Danilo: "deve essere già attivo l'aggiornamento automatico alle 03:00 di notte"; e, davanti a un sito che non si aggiornava da solo per un modulo suo, voce di menu, riquadro in dashboard, scheda di ogni modulo con cosa fa, dove entra in gioco e dipendenze, Start/Stop ed Elimina con conferma). `includes/moduli-sito.php` (Ferma = file `DISATTIVO` che `cms_moduli()` già saltava, poi opcache e pagine pronte svuotate; Elimina con copia zip in `aggiornamenti/moduli-tolti/`, Rimetti torna fermo; scheda dal manifesto o, se fermo, dai file senza eseguirli), `admin/moduli-personalizzati.php`, voce in Impostazioni e riquadro `moduli-sito` solo con moduli, Aggiornamenti nomina i moduli. `includes/giro.php`: una volta sola accesi dalle 3 (segno `aggiornamento_auto_notte`), installano solo fra le 3 e le 6 anche dal cron, dopo tre notti senza giro al primo giro ("recupero", "Fuori dalla notte" nel registro); `moduli/plume-motore` non ferma più. Tecnico 95, manuale sicurezza 59 (schermate `390-*`, script `docs-sviluppo/3.9.0/schermate-390.js`) e capitolo 28, `prove/prova-390-moduli.js` 53 (modulo finto `prove/moduli-prova/bottega-rossi`), `prove/prova-390-notte.php` 22 (vuole `CMS_AGGIORNAMENTI_URL` verso una porta chiusa; fra le 3 e le 6 salta due prove), gruppo 109 (`prove/attacchi-390.js`, 20), ux pannello con `UX_MODULO`. Batteria `$S/v390/b.sh`, `pu.sh`, `at.sh`. Prove mie sugli zip: install 38/38 radice e cartella, moduli 53/53 radice, cartella e sito aggiornato, notte 22/22 radice, cartella e aggiornato, menu 3.8.0 37/37, aggiornamento 3.8.0 -> 3.9.0 13/13 con le 14 pagine identiche al byte e gli automatici passati da spenti alle 14 ad accesi dalle 3, pacchetto unico su 3.8.0 197/197, consegna unica 17/17, hubble fase 1 44/45 (il KO c'era già), ux pannello 55/55, attacchi 2321/2321, zero fatali. PDF sicurezza 3650 KB. **Non provato**: un modulo vero di un sito, una notte vera (orologio), Apache. La spunta per i siti con moduli è nella 3.10.0.

Fatto: plumeCMS 3.8.0 (11 dicembre, 09:26-): **il menu del telefono e il conteggio delle installazioni** (Danilo: "da mobile il menu a panino non funziona", verificato su un sito vero; e dal 10 dicembre "quante installazioni ci sono online", con l'azzeramento). Menu: il pannello aperto era più alto dello schermo (796 px su 568) e le ultime voci non si raggiungevano, e una voce con ancora nella stessa pagina lasciava il menu aperto; ora `max-height` con scorrimento dentro (`tema.css`, `sito.css`) e `sito/assets/menu-telefono.js` (misura, chiude dopo una voce, Esc, tocco fuori), aggiunto da `vista_asset_modelli()` solo dove c'è il menu del telefono. Installazioni: colonne `giorni` e `ultimo_giorno`, tabella `installazioni_storico`, azzeramento una volta sola (`installazioni_azzerate`), online = 7 giorni e almeno due giorni diversi, i siti in locale non mandano il conteggio (`versione_conteggio_ammesso()`, sempre sì con `CMS_AGGIORNAMENTI_URL`), riquadro `installazioni` della dashboard e `#dl-installazioni` del Download. Tecnico 94, manuale generale (dashboard e capitolo 17), prove `prova-380-menu.js` 37 (vuole la cartella del CMS: svuota le pagine pronte), `prova-380-installazioni.php` 23, `prova-380-dashboard.js` 8, `prova-hubble-fase1.js` adattata. Batteria `$S/v380/b.sh`, `r.sh`, `pu.sh`, `at.sh` (attenzione: in `b.sh` dopo il kit sulla 3.7.0 la variabile ZIP resta alla 3.7.0, per questo la fase 1 è rifatta in `r.sh`).

Fatto: plumeCMS 3.7.0 (10 dicembre, 14:14-15:05): **gli ordini per gli altri programmi e l'avviso dei corsi completati** (Danilo, dalle richieste di un programma esterno da collegare: "Procedi"). Fatto da me nella worktree `/home/user/wt-v370`, ramo `v370` da a6b55c0. `api/ordini.php` (chiave `plk_` col permesso "Ordini: leggi", solo GET/HEAD, 404 con la Vetrina spenta) e `addon/vetrina/includes/api-ordini.php` (`vt_api_ordini()`: per numero `AAAA-N` senza trim, o pagati/stato/tutti con `dal`, `al`, `pagina`, `per_pagina` fino a 100; ogni ordine nella stessa forma del webhook). `includes/integrazioni-avvisi.php`: Integrazioni > "Avvisa altri programmi" (fino a 5 indirizzi, segreto `plume_` mostrato una volta, eventi dichiarati dagli addon col filtro `integrazioni_eventi`, Manda una prova), sulla coda firmata della 3.6.0 (canale `webhook:avvisi`). Corsi 1.3.0: `corso.completato` con corso, persona, certificato e data. Tecnico 93, manuale sicurezza 58 (schermate `370-indirizzi`, `370-avvisi`, script `docs-sviluppo/3.7.0/schermate-370.js`), marketing 35 e 38, `prove/prova-370.js` 67 (vuole la porta 9796 libera per il ricevitore finto), `prove/attacchi-370.js` gruppo 108 (66), `prove/ordini370-cli.php`. Corretto dagli attacchi: `numero=2026-0001%00` passava perché il trim toglieva lo `\0`. Database di prova nuovo `cmsdb370` (MySQL 8.0, 3308; `cmsdb` fermo, bloccato all'avvio di InnoDB). Prove mie sugli zip (`$S/v370/b.sh`, `pu.sh`, `at.sh`): install 38/38 radice e cartella, 370 67/67 radice, cartella e sito aggiornato, kit 34/34, aggiornamento 3.6.1 -> 3.7.0 13/13 con le 14 pagine identiche al byte, 360-b sul sito aggiornato 73/73, pacchetto unico su 3.6.1 197/197, consegna unica 17/17, attacchi 2298/2298 (gruppo 108 dentro), zero fatali. PDF: generale 6905 KB, widget 5773, marketing 8848, CRM 1683, sicurezza 3490, temi 696, zero difetti di impaginazione. **Non provato**: un programma esterno vero sulle API e sugli avvisi, Apache, un hosting vero.

Fatto: plumeCMS 3.6.1 (10 dicembre, 11:08-): **i manuali impaginati di nuovo** (Danilo: niente spezzato fra due pagine, ogni capitolo su una pagina nuova, schermate rimpicciolite in proporzione, "un direttore editoriale accompagnato da un esperto di impaginazione"; poi via ogni riferimento al CRM esterno tolto, anche dal second brain). Causa: pandoc andava a capo dentro `<img>` e nessuna immagine diventava figura (ora `--wrap=none`). `tools/manuali-impagina.js` (impaginazione in Chromium: gruppi, schermata con i suoi passi e la legenda, rimpicciolimento fino al 62%, mai schermate tagliate, fino a 8 giri contro le pagine quasi vuote, indice con i numeri di pagina e segnalibri con pypdf), `tools/manuali-controllo.js` (rilegge i PDF e conta i difetti; con le regole vecchie ne trova 37). Tre giri impaginatore e tre riletture del direttore: zero difetti. PDF: generale 140 pagine 6905 KB, widget 114/5773, marketing 178/8845, CRM 32/1682, sicurezza 80/3328, temi 34/695. Prove di sicurezza non fatte (Danilo: "sono solo i manuali"). **Restano**: alcune pagine con molto bianco, schermate già tagliate nelle immagini di partenza (da rifare), PDF non guardati in altri lettori.

Fatto: plumeCMS 3.6.0 (9-10 dicembre, 23:13-02:30): **il negozio per servizi e aziende, collegare altri programmi, ricerca completa e frontespizi nella Documentazione** (Danilo: l'elenco di 11 modifiche in PDF, più "la ricerca sul sito deve ritornare un risultato corretto, compresi gli articoli che google non ha" e "la pagina documentazione deve riportare i frontespizi"). Tre agenti in worktree da 793e6fe (A `/home/user/wt-v360a` Vetrina: codice prodotto, senza consegna, fattura alle aziende, CSV, webhook sugli ordini, innesco "Paga un ordine del negozio", carta con Stripe Checkout, addon 1.1.0, capitolo 90, gruppo 105; B `/home/user/wt-v360b` nucleo: `includes/integrazioni.php`, chiavi API, `api/contatti.php`, coda dei webhook firmati, registro, `/tema/colori.css`, Corsi 1.2.0 con tag e innesco "Completa un corso", capitolo 91, gruppo 106, manuale sicurezza 58; C `/home/user/wt-v360c` ricerca con gli esclusi da Google e Documentazione con `sito-plumecms/frontespizi.js`, capitolo 92, gruppo 107), uniti senza conflitti. Due riavvii del contenitore (00:35 e 01:37): Docker riacceso a mano. Tetto del manuale marketing alzato a 10 MB (8520 KB). Prove mie sugli zip (`$S/v360/m/b.sh`, `pu.sh`, `r2.sh`, `r3.sh`, con `CMS_FUSO` Pacific/Auckland): install 38/38 radice e cartella, 360-a 78/78 radice, cartella e sito aggiornato, 360-b 73/73 radice, cartella e aggiornato, 350-widget 66/66 e 351 59/59 radice, cartella e aggiornato, aggiornamento 3.5.1 -> 3.6.0 13/13, pacchetto unico su 3.5.1 198/198, attacchi 2232/2232, zero fatali. KO trovati e corretti nelle prove: 360-b senza licenza (il piano gratuito tiene attiva un'automazione sola), 360-a con la coda vera, `sempre_riscrivi` in prova-consegna-unica. Push di Progetto fermato da GitHub per una chiave Stripe finta nello script delle schermate 360-a: con il permesso di Danilo i commit non ancora pubblicati sono stati riscritti con la chiave spezzata (`'sk_' + 'live_' + ...`). Negli script di prova mai una chiave intera con la forma di quelle vere. **Non provato**: Stripe vero, un'app esterna vera sulle API, Apache, Safari e Firefox, telefoni veri.

Fatto: plumeCMS 3.5.1 (9 dicembre, 07:00-07:50): **i pulsanti delle categorie anche su Ultimi articoli e la ricerca con le schede del blog** (Danilo: "collega i pulsanti categoria anche agli ultimi articoli", "la ricerca deve produrre un risultato che utilizza lo stesso format griglia degli articoli presente nella pagina blog"). Agente nella worktree `/home/user/wt-v351`, ramo `v351` (07:07-07:40), unito con un fast-forward. `editor_articoli_disegna()`, `wq_articoli_attributi()` con `_t: articoli` nelle impostazioni firmate (Ultimi articoli identico al byte senza pulsanti in pagina), campo "Collega all'elenco con questo ID"; `/?s=` con `vista_cerca_pagina()` e `vista_cerca_editor()`: il widget Ultimi articoli o Griglia della pagina Blog fatta con l'editor, altrimenti `vista_scheda`, pagine con "Pagina", 30 per pagina con `&pagina=N` nofollow, sempre noindex; vista `cerca` dei temi con `$pagina`, `$pagine`, `$quanti`. Un articolo escluso da Google resta trovato dalla ricerca del sito come nella 3.5.0 (chiesto a Danilo). Tecnico 89, manuale widget 57, generale 55, temi; `prove/prova-351.js` 56, gruppo 104 (52), schermate `351-*` (`docs-sviluppo/3.5.1/schermate-351.js`). Prove sugli zip (`$S/v351/b.sh`): install 38/38 radice e cartella, 350 60/60 e 351 56/56 radice, cartella e sito aggiornato, aggiornamento 3.5.0 -> 3.5.1 13/13 con 11 pagine su 14 identiche al byte (la ricerca voluta, due solo per il `?v=` di cerca-articoli.js), pacchetto unico su 3.5.0 192/192, attacchi 2036/2036, zero fatali. PDF: generale 6623 KB, widget 5506. **Non provato**: Apache, Safari e Firefox, telefoni veri, lettore di schermo, migliaia di articoli.

Fatto: plumeCMS 3.5.0 (8 dicembre, 21:13-22:44): **cercare e filtrare gli articoli, schermate del capitolo 43** (Danilo: "Rifai le schermate 43-siti, 43-conferma e 43-lancio", poi "un widget che permette ricerche incrementali sugli articoli" e "pulsanti categorie che posso unire a widget tipo griglia articoli"). Schermate mie su una console di prova 3.4.0 (`tools/manuale-uso-schermate-hubble.js` con `SOLO_SITI=1`; tolte 43-riepilogo, 43-grafici e console-riepilogo.webp; la riga dell'ultima versione ufficiale scritta nella memoria `hc_ultima_ufficiale` perché la console di prova non raggiunge plumecms.it). Widget: agente nella worktree `/home/user/wt-v350w`, ramo `v350w` (21:30-22:24), unito senza conflitti. `cerca_articoli` e `filtro_categorie` (`includes/cerca-articoli.php`, `includes/editor-widget-cerca.php`, `api/articoli.php` con limite 120 al minuto per impronta HMAC, `sito/assets/cerca-articoli.js|css`), Griglia in `ewx_griglia_disegna()` ridisegnata dal server con le sue impostazioni firmate, `?cat=` anche senza JavaScript; mai bozze, programmati, esclusi da Google, riservati ai membri. 161 widget. Tecnico 88, manuale widget capitolo 57 (7 schermate `350-*`, script `docs-sviluppo/3.5.0/schermate-350.js`), `prove/prova-350-widget.js` 60 (vuole `prove/cerca350-cli.php semina`), gruppo 103 (44). Prove mie sugli zip (`$S/v350/b.sh`, `pu.sh`): install 38/38 radice e cartella, widget 60/60 radice, cartella e sito aggiornato, aggiornamento 3.4.0 -> 3.5.0 13/13, pacchetto unico su 3.4.0 192/192 (prima 192/193 per la prova: la novità 3.0.0 uscita dall'elenco, corretta), attacchi 1984/1984, zero fatali. PDF: generale 6569 KB, widget 5451, marketing 7817, CRM 1636, sicurezza 2907, temi 652. **Non provato**: Apache, Safari e Firefox, telefoni veri, lettore di schermo, migliaia di articoli (la ricerca scorre l'elenco in PHP), il collegamento dei pulsanti a Ultimi articoli (non fatto). Visto e non corretto (da prima): `prova-widget-nuovi.js` si ferma su Orari anche sulla 3.4.0.

Fatto: plumeCMS 3.4.0 (8 dicembre, 10:57-13:23): **la console Hubble in due modi, la dashboard a scelta e i frontespizi dei manuali** (Danilo, dalle tavole `https://claude.ai/artifact/J9yeHjLtig1S2jmcUsnZdk` e `https://claude.ai/artifact/DW8bw13HyBXZCzEVpBX3wv`: proposta 3 con i semafori, variante A "con una visione di insieme di tutti i siti" (`https://claude.ai/artifact/Ja29w2KWmQ8BtRKiGVyKGW`); box della dashboard da togliere e aggiungere, manuali dalla barra in alto, frontespizi "degni di un'opera d'arte"). Tre agenti in worktree manuali da c06719b: D (`/home/user/wt-v340d`, ramo `v340d`: `admin/includes/dashboard-riquadri.php`, `dashboard-nuovi.php`, `manuali.php`, impostazione `dashboard_riquadri_<id>`, nove riquadri nuovi, pulsante Manuali; `prove/prova-340-dashboard.js` 99, `prove/attacchi-340-d.js` gruppo 101), M (`/home/user/wt-v340m`, ramo `v340m`: `tools/copertine/copertine.js`, frontespizi vettoriali, `@page :first`, corretto l'`img{max-width:100%}` che stampava i PDF al 70%), H (`/home/user/wt-v340h`, ramo `v340h`: `addon/hubble/includes/insieme.php`, Insieme e Sito con l'interruttore e il tasto G, J/K/1-6//, Ctrl+K, `?frammento=1`, addon 2.0.0; `prove/prova-hubble-340.js` 96, `prove/attacchi-340-h.js` gruppo 102). Unione mia in `/home/user/wt-v340`, ramo `v340`, senza conflitti: tecnico 86, 87, 59.34; manuale generale (dashboard, capitolo 3), sicurezza 43 (Insieme e Sito al posto di Riepilogo e filtri; tolte 43-riepilogo e 43-grafici; 43-siti, 43-conferma e 43-lancio hanno ancora l'elenco di prima); sito: novità 3.4.0, fascia Hubble con `console-insieme.webp` e `console-sito.webp` nuove, tessera In italiano. PDF: generale 6569 KB, widget 4941, marketing 7817 (tetto 8192), CRM 1635, sicurezza 2866, temi 651. Prove mie sugli zip (`$S/v340/fin/b.sh`, `c.sh`, `pu2.sh`, 13:04-13:23): install 38/38 radice e cartella, dashboard 99/99 radice, cartella e sito aggiornato, aggiornamento 3.3.1 -> 3.4.0 13/13, contrasto sul sito aggiornato 68/68, pacchetto unico su 3.3.1 192/192 (prima 191/192 per la prova, che cercava il testo del riepilogo: corretta), console da zero 38/38, Hubble 340 96/96, 253 126/126, attacchi 1940/1940, zero fatali. **Non provato**: Safari e Firefox, telefoni veri, lettore di schermo, hubble.plumecms.it vero, Apache. Visto e non corretto (da prima): `nested-interactive` di axe sui gruppi del menu laterale, contrasto della testata della console con alcuni temi.

Fatto: plumeCMS 3.3.1 (7 dicembre, 19:24-): **la pagina Funzionalità rifatta** (Danilo: "stravolgi la pagina funzionalità", dalla tavola `https://claude.ai/artifact/T8spZa2AGJYygvZ1VecNr6` approvata con "procedi"). Il CMS non cambia: solo il sito di plumeCMS. Agente nella worktree `/home/user/wt-v331`, ramo `v331` (19:24-19:47), più le schermate rifatte da me senza i percorsi del server di prova. Otto fasce, dieci tessere, sei schermate nuove (palinsesto, area del CRM al telefono, aggiornamenti automatici, correzione dei colori, motori di ricerca, editor), `USATE` con le sole immagini usate (pacchetto del sito da 45492 a 43510 KB), `prove/prova-sito-plumecms.js` con fasce, ancore, immagini, telefono e axe (`AXE=<axe.min.js>`).

Fatto: plumeCMS 3.3.0 (7 dicembre, 18:07-19:13): **il manuale d'uso in cinque volumi e il contrasto del confronto delle versioni** (Danilo: manuale diviso per argomento, "Stacca il quinto e sposta gli addon nel marketing"; "correggi subito il contrasto del confronto delle versioni"). Agente nella worktree `/home/user/wt-v330`, ramo `v330` (18:08-18:48), unito con un fast-forward. `versioni_confronto_css()` (`includes/versioni.php`) con le variabili degli aspetti (Editor > Versioni, Revisioni dell'editor, Guarda la differenza del palinsesto; tolta la correzione solo del palinsesto), `cms/docs/manuale-{generale,widget,marketing,crm,sicurezza}.md` (divisi da `docs-sviluppo/3.3.0/dividi-manuale.py`), `manuale-uso.md` in TOLTI, sei PDF, Informazioni con i manuali, sito di plumeCMS (Documentazione con un riquadro per volume, Download, `/scarica/manuale-uso/` verso il generale). Tecnico 85, `prove/prova-330-contrasto.js` 68 (la 3.2.0 dà 54). Prove mie sugli zip (`$S/v330/m2/b.sh`, 18:51-19:12): install 38/38 radice e cartella, contrasto 68/68 radice, cartella e sito aggiornato, aggiornamento 3.2.0 -> 3.3.0 13/13, palinsesto sul sito aggiornato 71/71, pacchetto unico su 3.2.0 229/229, attacchi 1919/1919, zero fatali. PDF: generale 6168 KB, widget 4864, marketing 7592, CRM 1389, sicurezza 2691, temi 573.

Fatto: plumeCMS 3.2.0 (7 dicembre, 15:30-17:35): **il palinsesto delle pagine** (Danilo, dalle cinque idee per sostituire da soli i contenuti pianificati: scelta la 5, versioni intere della pagina, con il calendario a barre della 4 e le fasce orarie; "una sorta di digital signage"). Agente nella worktree `/home/user/wt-v320`, ramo `v320` (15:38-17:05; `isolation: worktree` falliva, worktree fatta da me), unito con un fast-forward. `includes/palinsesto.php` (tabella `palinsesto`, albero compresso in base64, contatore `palinsesto_n`: a 0 nessuna query e sito identico), Pagine > Palinsesto (`admin/palinsesto.php`, Gantt Mesi, Settimana, Giorno, trascina e allunga, corsie), versione nell'editor con Salva la versione, una sola versione per volta per pagina (sovrapposte rifiutate, bozze mai), fasce orarie (giorni e fino a 4 fasce, fuso del sito), "Guarda il sito il giorno" (`?preview=1&palinsesto_al=`, solo admin, barra in fondo), correzioni della pagina di sempre (Guarda la differenza, Porta la correzione solo se sicura), avviso h1 contro `keyword_target`, indirizzo e dati per Google sempre della pagina, sitemap e IndexNow solo per le versioni a date, pagine pronte che scadono al prossimo cambio, cestino, Pulizia oltre 90 giorni, ambito `palinsesto` delle versioni; orologio di prova `CMS_PALINSESTO_ADESSO`. Tecnico 84, manuale d'uso parte quinta capitolo 56 (10 schermate `320-*`, script `docs-sviluppo/3.2.0/schermate-320.js`), `prove/prova-320-palinsesto.js` 71, gruppo 100 (77). PDF 22163 KB su 22528. Prove mie sugli zip (`$S/v320/m/b.sh`, 17:08-17:31): install 38/38 radice e cartella, palinsesto 71/71 radice, cartella e sito aggiornato, aggiornamento 3.1.0 -> 3.2.0 13/13, pacchetto unico su 3.1.0 221/221, attacchi 1919/1919, zero fatali. **Non provato**: Apache, PHP 8.4.27 sul CMS intero, Safari e Firefox, trascinamento col dito, lettore di schermo, IndexNow vero. Visto e non corretto: contrasto delle intestazioni del confronto delle versioni negli aspetti scuri (da prima).

Fatto: plumeCMS 3.1.0 (5 dicembre, 19:26-22:21): **più punti nelle analisi dei siti** (Danilo, da due rapporti di analisi automatica di due siti fatti con plumeCMS, voto 7 su 10 tutti e due: "Parti con la 3.1.0, tutti i pacchetti"). Quattro agenti in parallelo da d5f4bd8 (regole in `$S/v310/COMUNE.md`): A accessibilità e telefono (`includes/accessibile-html.php`, `accessibile-colori.php`: campi obbligatori segnati, menu con nomi diversi, caroselli senza ruoli vietati, livello dei titoli Automatico con `aria-level`, correttore del contrasto con avviso in Stile del sito, bersagli 44 px e testo 16 px al telefono), B dati dell'attività (`includes/attivita-dati.php`, `attivita-piede.php`, Impostazioni > Dati dell'attività, riga legale in fondo a ogni pagina, informativa cookie in bozza, JSON-LD completo, social da un elenco), C velocità (`includes/velocita-*.php`: sizes dalla colonna, scala di misure nuova, Media > Converti le foto vecchie, un foglio unito per pagina in `uploads/fogli-uniti/`, icona per iPhone, rimando unico in `.htaccess`, og:image 1200x630), D SEO e AI (`includes/seo310-*.php`, SEO e AEO > Esclusi da Google, link rotti dal giro quotidiano, pagine N con "Pagina N" e nella sitemap, robots delle AI, autore e data, descrizione mai vuota, alt uguale al nome del file, widget Ricerca a lente). Unione mia: due conflitti in `sito.css`, gruppi di attacchi 96-99, variabile `--su-primario` nei temi dove il bianco sul primario non si legge (Autunno, Blu, Aula, Bussola, Diretta, Palco, Podio, Rete, Rosso, Scudo) e fondi che schiariscono nel Rosso. Manuale d'uso parte quarta 52-55 (21 schermate `310-*`), tecnico 80-83 (`$S/v310/unisci-doc.py`). **PDF 21595 KB: tetto alzato a 22 MB.** Prove mie sugli zip finali (`$S/v310/m/fa.sh`, `fb.sh`, prima `ba.sh`, `bb.sh`, `bv.sh`): install 38/38 radice e cartella, accessibilità 2849/2849 su senza tema e 31 temi con la pagina dei 159 widget, attività 64/64 radice e cartella, velocità 96/96 radice e cartella (vuole `velocita310-cli.php semina`), SEO 36/36 radice e cartella, locali 99/99, coinvolgere 69/69, aggiornamento 3.0.0 -> 3.1.0 13/13, pacchetto unico su 3.0.0 219/219, attacchi 1842/1842, zero fatali. axe-core per le prove sta in `$S/v310/axe/` (si installa con `npm install axe-core@4.10.2`). **Non provato**: Apache vero per il rimando unico sugli zip finali (l'agente lo ha provato su httpd in Docker), validatori di Google, telefoni veri, Safari e Firefox, lettore di schermo vero, un hosting vero con migliaia di contenuti per il giro dei link rotti. Lasciato fuori: il collegamento a uno strumento di misura esterno (scelta di Danilo, non chiesta).

Fatto: plumeCMS 3.0.0 (5 dicembre, 14:58-19:10): **il builder che sa fare di più, 46 widget nuovi, il nuovo mondo plumeCMS + Hubble con licenze e pagamenti** (Danilo: "fai la 3.0.0", tutto in un pacchetto). Sei agenti in due onde da 5e6360a (regole comuni in `$S/v300/COMUNE.md`): nucleo (Quando si vede, testi per chi arriva, prova A/B, dati del sito `{{dato:...}}`, sezioni globali, disegni delle schede, Scrivi con l'AI; `includes/nucleo*.php`), vendere (9, con il Pulsante di pagamento PayPal chiesto da Danilo a metà lavoro; `vendere-*.php`, Buoni regalo), locali (10; `locali-*.php`, pagina Locali e prenotazioni), contenuti (11; `contenuti-motore.php`), coinvolgere (10; `coinvolgere-*.php`, Sondaggi e idee), effetti (6; `editor-widget-effetti*.php`) e la **pulizia dei nomi di siti** (regola del 5 dicembre: restano solo CLAUDE.md, README, la regex di `firma.php`, la sua prova e il controllo di `cms-pacchetto.py`, che ora esclude ogni sottocartella di `moduli/`). Unione mia senza conflitti, più il messaggio `campo` in `editor.js` (trascinare punti e angoli nella tela), le cose facili che riconoscono `whatsapp_fisso`, la voce Locali e prenotazioni. 159 widget. Manuale d'uso parte terza capitoli 46-51 (77 schermate `300-*`), tecnico 74-79 (`$S/v300/unisci-doc.py`). **PDF 20377 KB: tetto alzato a 20 MB** (regola del 4 dicembre). Ogni prova dei gruppi va su un sito suo (le prove si pestano i piedi: locali dopo nucleo non trova la mappa). Prove mie sugli zip (`$S/v300/fa.sh`, `fb.sh`): install 38/38 radice e cartella, nucleo 100/100 radice e cartella, vendere 74/74, locali 99/99, contenuti 133/133, coinvolgere 69/69, effetti 70/70, aggiornamento 2.72.0 -> 3.0.0 13/13, pacchetto unico su 2.72.0 217/217, attacchi 1694/1694 (gruppi 90-95 dentro), zero fatali. **Non provato**: PayPal vero, un servizio di AI vero (solo `prove/ai-finto.php`), YouTube e Vimeo veri, mappe vere, posta vera, Apache, Safari, Firefox, telefoni veri, lettore di schermo. Lasciati fuori (proposti dagli agenti): audio e .vtt nei Media, campo `dati` più lungo, lente in Galleria e Vetrina, pagina Glossario, domande senza risposta in dashboard.

Fatto: plumeCMS 2.62.0 e 2.63.0 (4 dicembre, 23:58-02:34). Il contenitore si è riavviato verso l'01:00: agenti rilanciati alle 01:08 dai loro commit. **2.62.0** (Hubble: note e promemoria per sito, etichette con filtro e azioni sul gruppo, finestra di manutenzione nel fuso del tecnico con "Ignora la finestra"; `addon/hubble/includes/organizza.php`, `prove/prova-hubble-262.js` 116, gruppo 78). I KO di prima erano della prova (href senza cartella) e di uno script dell'agente che firmava gli zip con la chiave di PROVA (`/tmp/hs-chiave`): gli zip consegnati si firmano solo con la chiave vera dell'ambiente. **2.63.0** (SEO versione B: pagine pronte `includes/pagine-pronte.php`, fogli leggeri `includes/sito-css.php`, caratteri dal sito `includes/caratteri.php`, Impostazioni > Velocità, SEO e AEO > Velocità con PageSpeed facoltativo; `prove/prova-seo-263.js` 95 con W=4, gruppo 79, capitolo 64). Prove mie (`$S/v55`, `$S/v56`): install 38/38 radice e cartella, kit 34/34, seo261 73/73, seo263 95/95, pacchetto unico su 2.61.0 212/212 e su 2.62.0 213/213, attacchi 1142/1142 e 1200/1200, console 260 115/115, 262 116/116 radice e cartella, 253 126/126, console 146/146, 2531 58/58, attacchi console 1490/1508 (gli stessi 18 KO di ambiente della 2.60.0), zero fatali. PDF 16138 KB su 16384. mariadbprova e mysql57prova sparite col riavvio (da ricreare quando servono). In corso: 2.64.0 (SEO C, gruppo 80, capitolo 65).

Fatto: plumeCMS 2.59.0, 2.60.0, 2.61.0 (3-4 dicembre, 21:09-00:40). **2.59.0** (agente, 21:10-22:35): peso del database e dei file e
spazio liberabile nel rapporto a Hubble, "Pulisci i selezionati" con la pulizia sicura (pacchetti applicati, snapshot oltre 3, log oltre 30 giorni,
avanzi, registri oltre 90 giorni tranne accessi e blocchi, versioni dell'editor oltre 10, Ottimizza; mai immagini, cestino, copie, contenuti), comando
`pulisci`, correzioni della 2.58.0 (colore del segno del menu, anteprima di Mosaico, prova-consegna-unica); gruppo 75. **2.60.0** (agente, 22:36-23:58):
copia a distanza e settimanale (comando `copia`, la copia resta sul sito), sito lento, scadenza del dominio con RDAP (`addon/hubble/includes/salute.php`,
`prove/rdap-finto.php`), email non partite, accessi da indirizzi nuovi, storico dello spazio; gruppo 76. **2.61.0** (SEO versione A del rapporto
`$S/seo/rapporto.md`, pagina `https://claude.ai/artifact/L7Mxeoiuz3UkuwgUAwS5c3`; agente 22:45-00:15, unito da me sopra la 2.60.0 con il gruppo rinumerato
77): misure WebP delle foto con srcset (`includes/foto-misure.php`), prima foto senza lazy con preload, JSON-LD in un @graph senza campi vuoti, P5-P8, www
in 301, redirect più furbi e 410, "I motori riescono a leggere il sito?" (`includes/seo-motori.php`; la prova vuole PHP_CLI_SERVER_WORKERS=4). Prove mie
(`$S/v52`, `$S/v53`, `$S/v54`): install 38/38 radice e cartella ogni volta, pacchetto unico 205/209/210, attacchi 1102/1112/1142, seo 261 73/73, zero fatali.
Decisioni di Danilo del 3 dicembre: tutte le 9 proposte di Hubble (2.62.0 note, etichette, finestra di manutenzione, gruppo 78) e tutte e 5 le versioni
SEO (B 2.63.0 velocità, gruppo 79, capitolo 64; poi C, D, E); controllo del testo: di partenza valido per qualunque pagina, interruttore "Usa le regole
delle 1000 parole e dell'1,8%" per tornare a oggi (versione C). Piano in `$S/v260/PIANO.md`.

Fatto: plumeCMS 2.57.0 e 2.58.0 (3 dicembre, 18:08-20:18): **dieci temi per chi insegna e dieci per le arti marziali, con i kit
Formazione e Dojo** (Danilo, dalle tavole `https://claude.ai/artifact/XRnWYK3kqoENrM2MP9ny1B` e `https://claude.ai/artifact/BHBRzvNpUTcUhkpQfFP6y7`:
"metti un agente a produrre i temi per la formazione", poi "procedi" per le arti marziali). Due agenti in parallelo da 0444196: v257
(agent-aef724e03b850caaa, 18:09-19:36: Aula, Palco, Bussola, Accademia, Diploma, Quaderno, Diretta, Cantiere, Bacheca, Respiro, kit `formazione.php`
con la pagina "Fai il test" come autovalutazione) e v258 (agent-a796de5968bae1f2d, 18:15-19:20: Tatami, Inchiostro, Rete, Ring, Cintura, Montagna,
Cerchio, Scudo, Podio, Mosaico, kit `dojo.php`). Unite da me (conflitti in 7 file, carta `.db-k-dojo` della dashboard mancante, In breve della pagina
Temi del sito a 65 parole accorciato a 57). 31 temi, otto carte di kit. La 2.57.0 data a Danilo da sola (consegna dal ramo dell'agente). Prove mie
(`$S/v51/b.sh`, 19:42-20:17): install 38/38 radice e cartella, kit Formazione 44/44 e 58/58, Dojo 44/44, Attività e Portfolio 34/34, tipo di sito 39/39,
contrasto 463/463 e 545/545, pannello temi 32/32, aggiornamento 2.57.0 13/13 con 19 foto su 20 (conto alla rovescia), pacchetto unico su 2.57.0 203/203
(dopo la correzione del testo), attacchi 1093/1093, zero fatali. PDF 15682 KB. **Non provato**: caratteri di sistema su Windows e macOS, telefoni veri,
Safari, Firefox, lettore di schermo. Visto e non corretto: "Colore del segno" del menu non arriva alla voce attiva (`.mn` ridefinisce `--mn-ind`,
Cantiere lo aggira nel suo CSS); i pastelli di Mosaico si vedono poco nell'anteprima; `prova-consegna-unica.js` indietro rispetto al manifest.

Fatto: plumeCMS 2.56.0 (2 dicembre, 17:14-20:10): **la Guida a schede dell'area dei commerciali** (Danilo: "un manuale a parte fatto solo di
infografiche super efficaci... schede singole con tutte le info necessarie a fare un'attività"; poi "Solo dentro dominio.xx/crm": non è un terzo
documento, niente zip dei documenti, Download o sito). Agente nella worktree agent-a5ad7bb3673db482d, ramo `v256` (17:14-18:05), unito da me con un merge.
`/crm/guida/` (indice a tessere in 6 gruppi con ricerca, anche senza JavaScript con `?cerca=`) e `/crm/guida/<scheda>/` (`[a-z0-9-]{1,40}`, chiave vera):
30 schede con 2-5 passi, schermata vera ritagliata e il punto da toccare numerato in percentuale, Cosa vedi dopo, Se non funziona, collegate, Stampa
su A4; segue i cinque aspetti. Pulsante "?" nella testata di ogni pagina verso la scheda della pagina (mappa in `guida-dati.php`). File:
`addon/crm/includes/area-guida.php`, `guida-dati.php` (testi), `guida-punti.json` (punti), `assets/guida/*.jpg` (60 foto, 1515 KB), script
`tools/guida-crm-schermate.js <base> <cms> [qualità]` (esegue i passi su un sito col kit, 390 px, Agenda): **quando l'area cambia si rilancia** e si
ricontrolla il testo della scheda. Passi nel browser del telefono (Safari, Chrome, email) disegnati in SVG. Zip 4220 KB. Tecnico 61.25-61.26, manuale d'uso
44 una riga, `prove/prova-crm-256.js` 44, gruppo 74 (45). Prove dell'agente: 256 44/44 radice, cartella e aggiornato, aggiornamento 2.55.0 13/13, 255
94/94, 254 109/109, install 38/38, sito 197/197, attacchi 1093/1093. Mie (`$S/v50/b.sh`, poi `r.sh`, `r2.sh`, `r3.sh`, `r4.sh`, 18:06-20:09: **il
contenitore si è riavviato quattro volte, circa ogni 20 minuti**): install 38/38, crm 116/105/115, 254 109/109, 255 94/94, 256 44/44, tela 5/5, hubble sito
70/70 (su un sito nuovo: sullo stesso sito del giro interrotto un dato doppio della prova), pacchetto unico su 2.55.0 199/199; **attacchi miei non
finiti** (interrotti due volte dai riavvii): vale il giro dell'agente sullo stesso codice. PDF 15467 KB. **Non provato**: iPhone e Android veri (passi di
Safari e Chrome), stampa da Safari e Firefox e su carta, lettore di schermo. Regola nuova di Danilo nella stessa sera: lo zip si manda sempre senza che lo chieda.

Fatto: plumeCMS 2.55.0 (2 dicembre, 16:02-17:35): **cinque grafiche dell'area dei commerciali e calendario** (Danilo, dalle 5 proposte
`https://claude.ai/artifact/MjAZ6ceaUtjcY92QDmnbTk`: "Procedi inserendo tutte le grafiche. Per default metti l'agenda a contrasto, ma permetti a ogni
utente di impostare come default quella che preferiscono. Aggiungi un calendario"). Agente nella worktree agent-a6df5b737de59c5c7, ramo `v255`
(16:03-17:11), unito da me con un fast-forward. Aspetti `chiaro`, `notte`, `cosmo`, `bottega`, `agenda` con `data-crm-aspetto` e `data-crm-menu` in
`area.css` (barra larga in chiaro e bottega, icone in notte, menu in alto in cosmo e agenda dai 1100 px, in basso al telefono); caratteri dei disegni
non serviti dal CMS sostituiti con pile di sistema; scelta per utente nell'impostazione `crm_area_aspetto_<id>` (carte in Il mio accesso), predefinito
del sito nella tendina di `#crm-area` (Agenda). Calendario `/crm/calendario/` (`?mese=`, `?giorno=`; passati pallino pieno, futuri vuoto, fatti spunta;
giorno senza ricaricare e anche senza JavaScript; settimana `?d=` resta), da `crm_calendario_eventi()` più `agenda_voci` con Prenotazioni. Prezzo del
preventivo intero al telefono. Tecnico 61.23-61.24, manuale d'uso 44 con 3 schermate nuove e 6 rifatte con Agenda, `prove/prova-crm-255.js` 94,
gruppo 73 (46). Prove dell'agente: crm 255 94/94 radice, cartella e aggiornato, 254 109, crm 116, 250 80, 251 105, 252 115, install 38/38, attacchi
1048/1048, aggiornamento 2.54.0 13/13, sito 196/196. Mie (`$S/v49/b.sh`, 17:13-17:31): install 38/38, crm 116/105/115, 254 109/109, 255 94/94, tela 5/5,
hubble sito 70/70, pacchetto unico su 2.54.0 198/198, attacchi 1048/1048, zero fatali. PDF 15465 KB su 16384. **Non provato**: iPhone e Android veri,
Safari e Firefox, lettore di schermo sul mese, caratteri di sistema su Windows e macOS. Visto e non corretto: in Agenda alcuni bordi in `#111111`
invece che con la variabile.

Fatto: plumeCMS 2.54.0 (2 dicembre, 13:50-15:28): **l'area dei commerciali fuori dal pannello** (Danilo: "Voglio che il crm sia raggiungibile
anche al di fuori del backend. Deve poter essere gestito dai commerciali, che non dovranno entrare per gestire le proprie attività"). Agente nella
worktree agent-a47ff37393a13e621, ramo `v254` (13:51-15:08), unito da me con un fast-forward. `/crm/` dall'evento `sito_percorso` del CRM
(`addon/crm/includes/area.php`, `area-pagine.php`, `assets/area.css|js`, `area-sw.js`): Oggi, Attività (Settimana o Agenda con `agenda_voci`), Contatti,
Trattative (linguette al telefono), Preventivi, Il mio accesso; solo funzioni del CRM esistenti, permessi `crm_sql_miei`. Accesso `/crm/accedi/`:
`login_esteso()` e `login_2fa()` spostati in `includes/accesso.php` (stessi 2FA, forza bruta, IP, registro); cookie `plume_crm` con `area=crm`, il pannello
rifiuta la sessione dell'area e viceversa. Filtro nuovo del nucleo `pannello_fuori` in `require_login()`: il Commerciale che apre `/admin/` va a
`/crm/accedi/` con un codice monouso di 2 minuti (302 no-store), API 403. Manifest e icona del sito (GD), service worker solo grafica e pagina "senza
rete". Area accesa di partenza anche sui siti aggiornati (spunta in CRM > Impostazioni `#crm-area` con indirizzo, Copia e QR). Le prove vecchie del CRM
e i gruppi 66-69 spengono l'area all'inizio. Restano solo nel pannello: Aziende, Campagna, importazione, Impostazioni del CRM. Tecnico 61.21-61.22,
manuale d'uso 44 "Per i commerciali" con 6 schermate (capitolo `44a` di `manuale-uso-schermate.js`), `prove/prova-crm-254.js` 109, gruppo 72 (63).
Prove dell'agente: install 38/38, crm 254 109/109 radice, cartella, addon accesi e sito 2.53.1 aggiornato, vecchie 116/80/105/115, attacchi 1002/1002,
aggiornamento 2.53.1 13/13, sito 195/195. Mie (`$S/v48/b.sh`, 15:10-15:26): install 38/38, crm 116/105/115, crm 254 109/109, tela 5/5, hubble sito 70/70,
pacchetto unico su 2.53.1 197/197, attacchi 1002/1002, zero fatali. PDF 15204 KB su 16384. **Non provato**: iPhone e Android veri (schermata Home,
service worker su iOS), https vero, Apache e PHP 8.4.27, Firefox, lettore di schermo. Visto e non corretto: al telefono il segnaposto del prezzo nelle
righe del preventivo è tagliato (estetica).

Fatto: plumeCMS 2.53.1 (1 dicembre, 21:43-22:52): **versione giusta in Hubble e "Aggiorna comunque"** (Danilo, con due schermate: la console
diceva "Da aggiornare a 2.52.0" con plumecms.it alla 2.53.0; poi "VOGLIO CHE MI PERMETTI COMUNQUE DI FORZARE L'AGGIORNAMENTO" dopo 3 rifiuti su 5).
Causa della prima: la console mostrava la `disponibile` dei rapporti, presa dalla memoria del controllo quotidiano di ogni sito; il comando installava
già l'ultima (`versione_controlla(true)`). Agente nella worktree agent-a2c9a4c448d4e235d, ramo `v2531` (21:44-22:33), unito da me con un fast-forward.
`hc_ultima_ufficiale()` (serie del prodotto via `versione_chiedi($serie, $conteggio)`, memoria 15 minuti in `hc_ultima_ufficiale`, rifatta alla conferma se
più vecchia di 60 s), `hc_versione_arrivo()` (massimo fra ufficiale e rapporto; senza risposta il massimo dei rapporti dello stesso tecnico), riga "Ultima
versione ufficiale" in Siti e Riepilogo. Forza: "Aggiorna comunque", "Forza i rifiutati", spunta nella conferma, seconda conferma con i motivi, colonne
`hc_comandi.forza`, `hc_lanci.forzato`, `hc_lancio_siti.forza`; `forza` nel corpo firmato o, nella risposta al rapporto, con `firma` HMAC di
`forza.<id>.<tipo>`; lato sito `agg_auto_giro($da, $forza)` salta solo da Hubble moduli, pacchetto in attesa e "una volta per versione", restano firma,
copia, controllo e ritorno indietro; `agg_auto_tocca_moduli()` rifiuta un pacchetto che toccherebbe `moduli/` (il pacchetto del prodotto non la tocca);
siti sotto la 2.53.1 esclusi dal forzato ("troppo vecchio: aggiornalo dal pannello"). Tecnico 58.4, 59.21-59.23, protocollo, manuale d'uso 43 senza
schermate nuove, `prove/prova-hubble-2531.js` 58, `prove/prova-hubble-forza.js` 24, gruppo 71; `prove/hubble-console-cli.php` ha `codice-console` (eval, solo
prove). **Le prove della console ora vedono la versione vera di plumecms.it** (la rete del contenitore la raggiunge): quando esce una versione nuova i
conteggi possono cambiare; per prove indipendenti `CMS_AGGIORNAMENTI_URL` verso una porta chiusa. Prove dell'agente: console da zero 38/38, 2531 58/58,
253 126/126 radice e cartella, console 146, mensile 117, 245 112, 246 131, aggiornamento console 2.53.0 13/13 con dati identici, gruppi 70+71 64/64,
attacchi sito 939/939, install 38/38 radice e cartella, hubble sito 70/70, forza 24/24, sito 2.53.0 ignora forza 4/4, sito di plumeCMS 194/194. Mie
(`$S/v47/b.sh` e `con.sh`, 22:34-22:50): install 38/38, crm 115/105/115, tela 5/5, hubble sito 70/70, pacchetto unico su 2.53.0 196/196, attacchi 939/939,
console 38/38, 253 126/126, console 146/146, 2531 58/58, zero fatali. PDF 14800 KB. **Non provato**: la console vera su hubble.plumecms.it, un modulo vero
che usa parti del CMS cambiate, cron vero, Safari e Firefox.

Fatto: plumeCMS 2.53.0 (1 dicembre, 15:16-16:40): **Riepilogo di Hubble, aggiornamento in blocco, manuale a 16 MB** (Danilo: "Procedi
tranquillamente con il manuale"; "una dashboard riepilogativa, con grafici, non l'elenco dei siti"; "filtrarli per aggiornamenti o problemi e poi
selezionarli per lanciare l'aggiornamento ai selezionati o a tutti"). Agente nella worktree agent-a0dc80019c1f77086, ramo `v253` (15:17-16:21), unito
da me con un fast-forward. Tetto del PDF 16 MB (`MAX_KB`, `prova-consegna-unica.js`), tornate `44-adesso.jpg` e `44-preventivo.jpg`. Console:
`/hubble/` è il Riepilogo (`addon/hubble/includes/riepilogo.php`: sette numeri che portano ai filtri, cinque grafici SVG/CSS con testo, "Da fare
adesso", siti oltre il limite fuori dai conti), elenco in `/hubble/siti/` con sei filtri nell'indirizzo, caselle, "Aggiorna i selezionati" e "tutti
quelli da aggiornare" sul comando `hc_comando` di sempre (`includes/lanci.php`, tabelle `hc_lanci`, `hc_lancio_siti`, 10 comandi al minuto e 20 lanci
all'ora per account, coda dal giro frequente, Riprova i falliti, registro degli ultimi 20), addon 1.5.0. Corretto da me il delimitatore della regex
del percorso in `includes/hubble.php:183` (`~` dentro la classe: "Unknown modifier" nel log). Tecnico 59.18-59.21 e 60.6, manuale d'uso 43 con 5
schermate (`tools/manuale-uso-schermate-hubble.js`), sito con `console-riepilogo.webp`, `prove/prova-hubble-253.js` 126, gruppo 70 (47). Prove
dell'agente: install 38/38, console da zero 38/38, 253 126/126 radice e cartella, console 146, mensile 117, 245 112, 246 131, 247 49, attacchi sito
939/939 e console 1178/1180 (2 KO della preparazione del gruppo 70, poi 47/47 da solo), aggiornamento console 2.52.0 13/13 con dati intatti, sito
193/193. Mie (`$S/v46/b.sh` e `con.sh`, 16:23-16:38): install 38/38, crm 115/105/115, tela 5/5, hubble sito 70/70, pacchetto unico su 2.52.0 195/195,
attacchi 939/939, console 38/38, 253 126/126, console 146/146, zero fatali, zero "Unknown modifier". PDF 14794 KB su 16384. **Non provato**: siti veri
aggiornati da un lancio, cron vero con la pagina chiusa, lanci da centinaia di siti, Safari e Firefox, lettore di schermo sui grafici.

Fatto: plumeCMS 2.52.0 (1 dicembre, 00:09-02:12): **chi è sul sito adesso e preventivi accettati online** (approvati da Danilo il 30 novembre).
Agente nella worktree agent-a98dc6f26a8cb0fde, ramo `crm-252` (00:13-01:54), unito da me. Visite: evento `newsletter_clic_sito` da `api/nl.php` dopo
un clic di campagna o automazione col consenso al tracciamento, cookie `plume_contatto` firmato (90 giorni, niente email dentro, ricontrollato a ogni
pagina: disiscritti, consenso tolto e `plume_rifiuta` del banner ignorati), visite registrate dalle Statistiche (filtro `statistiche_visitatore`, tabella
`stat_persone`, `visite_persona`, `visite_adesso`, `statistiche_privacy_extra`), interruttore spento di partenza, pagine importanti (attività una volta
per 24 ore, 5 punti, innesco `crm_visita`), riquadro "Sul sito adesso" in Oggi (45 s). Preventivi: `crm_preventivi`, `crm_numeri` (numero all'invio
con FOR UPDATE, revisioni 2026-0001/2 e stato "sostituito"), importi in centesimi interi, pagina `/preventivo/<48 hex>/` noindex e stampabile, accetta
con UPDATE condizionato e impronta sha256 del testo, trattativa vinta con l'imponibile, eventi `preventivo_accettato|rifiutato`, righe dalla Vetrina
(`catalogo_prodotti`, `dati_attivita`). Tecnico 61.18-61.20, manuale d'uso 44 con la sola `44-preventivo-cliente.jpg` (pronte e non richiamate
`44-adesso.jpg`, `44-preventivo.jpg`: con loro il PDF supera il tetto; `$S/c252/py/img.py <repo> adesso,preventivo,cliente` le rimette),
`prove/prova-crm-252.js` 115, gruppo 69 (67). Prove dell'agente: install 38/38, crm 252 115/115 radice e cartella, vecchie 115/80/105, aggiornamento da
2.51.0 13/13, attacchi 939/939, ux 395/395, newsletter 94/179/100/96, sito 192/192. Mie (`$S/v45/b.sh`, 01:56-02:10): install 38/38, crm 115/115, 251
105/105, 252 115/115, tela 5/5, hubble sito 70/70, pacchetto unico su 2.51.0 194/194, attacchi 939/939, zero fatali. **PDF 14318 KB su 14336: decisione
sul tetto chiesta a Danilo.** **Non provato**: banner dei cookie vero, posta e hosting veri, Safe Links, stampa su carta, Safari e Firefox.

Fatto: plumeCMS 2.51.0 (30 novembre-1 dicembre, 22:12-00:25): **niente doppioni nel CRM** (regola di Danilo, 30 novembre: "Non voglio roba
ridondata. Ogni addon deve interfacciarsi con quello che già è in essere. Il CRM lavorerà con la base contatti dei form e delle newsletter").
Agente nella worktree agent-a828fd631dbc61c8a, ramo `crm-251` (22:13-00:08), unito da me con un fast-forward. "Compiti" diventa "Attività" (pagina
`attivita`, `admin-rimandi.php` per i vecchi indirizzi; tabelle e funzioni invariate); importazione unica in Newsletter > Importa contatti con gli
agganci `newsletter_importa_campi|modi|opzioni|riga`, `newsletter_importa_giro_prima`, `newsletter_esporta_colonne|valori` (consenso deciso una volta
per file al passo 3, fonte facoltativa come nella newsletter di sempre, niente annullamento dopo l'importazione, esportazione solo admin; tolte
`crm_importazioni` e `crm_import_voci`, impronta `crm-3`); calendario unico: con Prenotazioni acceso le attività del CRM nella sua Agenda (`agenda_voci`,
`agenda_azioni`, chiave generica `'*'` in `pannello_ruoli`); automazioni: "Manda come email personale del commerciale assegnato" (`automazioni_email_personale`)
ed "Esce se risponde" (`automazioni_risposte`, `newsletter_flussi_risposta()`, evento `contatto_risponde`). Tecnico 15.8, 15.14, 32, 61.14-61.17, manuale
d'uso 44 (schermate 44-agenda, 44-personale, 44-importa nuove, tolta 44-anteprima), `prove/prova-crm-251.js` 105, gruppo 68 (35). `prova-importa.js`: il
blocco sull'esportazione di 20.000 righe era un difetto della prova (download nello stesso giro), corretto. Prove dell'agente sullo zip: install 38/38
radice e cartella, crm 115, 250 80, 251 105 radice, cartella e aggiornato, aggiornamento da 2.50.0 13/13, attacchi 872/872, ux 539/539, newsletter 94/179/
100/96, importa 85/85 (83/85 col CRM acceso, voluto). Mie (`$S/v44/b.sh`, 00:10-00:23): install 38/38, crm 115/115, crm 251 105/105, tela 5/5, hubble sito
70/70, pacchetto unico su 2.50.0 193/193, attacchi 872/872, zero fatali. **PDF 14249 KB su 14336: margine 87 KB.** **Non provato**: casella IMAP vera,
posta e hosting veri, calendari veri, Agenda con servizi e orari veri.

Fatto: plumeCMS 2.50.0 (30 novembre, 19:26-21:38): **il seguito del CRM** (Danilo: "procedi con le altre cose del CRM"). Agente nella worktree
agent-a4706ba46255381e6, ramo `crm-250` (19:29-21:23), unito da me con un fast-forward. Email 1:1 dalla scheda (testo semplice, niente tracciamento,
anche a `solo_crm`, mai a lista nera o `crm_persone.non_contattare`; Message-ID `<crm-CODICE.casuale@dominio>` con `posta_message_id()` nel nucleo,
tenuto da SMTP, SES e Mailgun), casella IMAP collegata nelle Impostazioni del CRM (client a socket `includes/imap.php`, solo EXAMINE e BODY.PEEK,
lettore MIME `includes/mime.php`, password cifrata, primo giro sugli ultimi 7 giorni, risposte dal codice o dal mittente, automatiche e rimbalzi
saltati), Calendario mese e settimana con .ics e feed personale `/crm-calendario/<id>-<codice>.ics` (HMAC) e promemoria, Importazione CSV/XLSX solo
admin (anteprima obbligatoria, `solo_crm` salvo colonna di consenso con fonte, tipo `crm_import`, annullamento) ed Esporta in CSV. Tabelle `crm_email`,
`crm_calendari`, `crm_importazioni`, `crm_import_voci`. Tecnico 61.8-61.13, manuale d'uso 44 con 7 schermate, `prove/prova-crm-250.js` 106 (vuole
`prove/imap-finto.py` acceso da fuori e un sito dove `prova-crm.js` non ha già creato giulia.neri), gruppo 67 (70). Prove dell'agente sullo zip:
install 38/38 radice e cartella, crm 115/115 e 106/106 radice e cartella, aggiornamento da 2.49.0 con dati 13/13, attacchi 849/849, ux 279/279,
contatti 94, segmenti 179, campagne 100, automazioni 96; `prova-importa.js` si ferma all'esportazione di 20.000 righe anche sulla 2.49.0 (non di questa
versione, causa da cercare). Mie (`$S/v43/b.sh`): install 38/38, crm 115/115, crm 250 106/106 su sito nuovo, tela 5/5, hubble sito 70/70, pacchetto unico
su 2.49.0 192/192, attacchi 849/849, zero fatali. **PDF 14194 KB su 14336: margine 142 KB, la prossima schermata nuova lo supera: chiedere a Danilo.**
**Non provato**: casella IMAP vera con SSL/STARTTLS, calendari veri di Google/Apple/Outlook, posta e hosting veri.

Fatto: plumeCMS 2.49.0 (30 novembre, 15:38-17:22): **il CRM interno, a doppia mandata con la newsletter** (Danilo: "Parti subito con il CRM che
dovrà essere legato a doppia mandata con le newsletter"). Agente nella worktree agent-aec1b2b0255e54236, ramo `crm-interno`
(15:39-17:05), unito da me sopra la 2.48.1 (conflitti in CHANGELOG, NOVITA, tecnico, prova del sito). Addon `cms/addon/crm/` spento di partenza (Oggi,
Contatti con scheda e cronologia unica, Aziende, Trattative a colonne con motivo di perdita, Compiti con email del mattino, Impostazioni, Campagna), tabelle
`crm_*`; un contatto del CRM è la riga di `newsletter_iscritti`: chi nasce nel CRM o da un form non di iscrizione ha lo stato `solo_crm` e non riceve
niente finché non si iscrive o il commerciale registra il consenso (`crm_mano` in `newsletter_consensi`, fonte obbligatoria); ruolo Commerciale
(`users.role` diventa VARCHAR(20) all'accensione, 403 fuori dal CRM, 404 sulle schede altrui); punteggio con dimezzamento ogni 30 giorni (senza le visite
anonime delle Statistiche); agganci generici nel nucleo (`nl_azioni_extra`, `nl_tipo_esterno`, `nl_dati_esterni`, `automazioni_inneschi_con_id`,
`segmenti_campi`, `dashboard_riquadri`, `campagna_azioni`, `utenti_ruoli`, `pannello_ruoli`, `home_ruoli`, `auth_puo`). Addon verso il CRM esterno tolto (cartella,
prove, gruppo 58 vuoto, capitolo 42 del manuale d'uso vuoto, TOLTI, pulizia una volta alla dashboard); `modulo_inviato` ora lo ascolta il CRM. Manuale
d'uso 44, tecnico 61 (56 ridotto all'evento), `prove/prova-crm.js` 115, gruppo 66 (83). Prove dell'agente sullo zip: install 38/38 radice e cartella, crm
115/115 radice e cartella, attacchi 779/779, segmenti 179/179, automazioni 96/96, campagne 100/100, contatti 94/94, pulizia dell'addon tolto su un 2.47.0
13/13 e 12/12, ux pannello 195/195. Mie (`$S/v42/b.sh`, 17:06-17:19): install 38/38, crm 115/115, tela 5/5, hubble sito 70/70, pacchetto unico su 2.48.1
190/191 (KO della prova: novità 2.44.0 uscita, corretta, poi 191/191), attacchi 779/779, zero fatali. PDF 13813 KB. **Non provato**: posta e hosting veri,
trascinamento col dito, altri addon accesi insieme, schermate del capitolo 44. **Attenzione**: `$S/crm/comuni.sh` imposta `R=/home/user/wt-crm`:
nelle batterie si mette `R=/home/user/PlumeCMS` DOPO averlo caricato.

Fatto: plumeCMS 2.48.1 (30 novembre, 16:25-16:50): **la tela dell'editor a volte vuota** (Danilo, con la schermata di plumecms.it: "a volte carica
il contenuto a volte non lo carica, pur avendo gli oggetti nel navigatore"). Causa: `anteprima.js` (nell'iframe) manda `pronta` al caricamento, `editor.js`
(caricato in fondo a editor.php dopo quill.js) lo perdeva se arrivava dopo, e `telaPronta` restava falso. Ora il pannello manda `ping` subito e a ogni
`load` dell'iframe e la tela risponde `pronta`. Riprodotto con `prove/prova-editor-tela.js` (editor.js ritardato di 2,5 s via route): prima 0/5, dopo 5/5.
Prove sullo zip (`$S/v41/b.sh`): install 38/38, tela 5/5 su sito nuovo e su /console-hubble/ aggiornato, pacchetto unico su 2.48.0 190/191 (KO della
prova: novità 2.43.0 uscita dall'elenco, corretta, poi 190/190), zero fatali. Attacchi non rifatti (solo due js del pannello).

Fatto: plumeCMS 2.48.0 (30 novembre, 15:28-16:20): **le due home di Hubble** (Danilo: "Lavoriamo anche all'home page di hubble. Aggiungiamo
Hubble all'home page di plumecms"). Agente nella worktree agent-a623ed59df6d73e8b, ramo `home-hubble` (15:29-16:06; il primo lancio era nato nel second
brain: trappola nota), unito da me. Home di plumecms.it: fascia `#hubble` come quella delle AI (Titolo, Testo, Pulsanti, Immagine `console-elenco.webp`),
via la riga sotto la griglia, l'invito finale ha perso la tinta. Presentazione della console in fasce dentro `.hcp` (colori fissi nella pagina, eccezione
voluta alla checklist), apertura con la finestra di vetro, quattro numeri, 12 riquadri, bordo rosso, Marco, 3 passi, rapporto, FAQ, `hc_barra()` separata da
`hc_riquadro()`. Tecnico 59.13 e 60.5, manuale d'uso 43, prova-hubble-245 a 112. Prove dell'agente sugli zip: install 38/38 radice e cartella, pacchetto
unico su 2.47.0 191/191, attacchi 738/738, console 143, mensile 117, 245 112, 246 131, 247 49. Mie (`$S/v40/b248.sh`, 16:08-16:18): install 38/38, CRM
63/63, hubble sito 70/70, pacchetto unico su 2.47.0 191/191, attacchi 738/738, zero fatali. **Non provato**: i siti veri con il loro tema, Safari e Firefox.

Fatto: plumeCMS 2.47.0 (30 novembre, 14:01-15:30): **Hubble solo di plumeCMS** (Danilo: "Nessuno deve avere la possibilità di crearsi il proprio
hubble"). Agente nella worktree agent-a33c174ac24a1afdd, ramo `hubble-247` (14:02-15:15), unito da me. Lato sito solo `https://hubble.plumecms.it`
(codice di un'altra console rifiutato prima di ogni chiamata; sito collegato altrove si scollega da solo con avviso 30 giorni); `addon/hubble/` fuori dallo
zip completo, dall'aggiornamento e dal pacchetto unico, solo in `releases/hubble/hubble.plumecms-<v>.zip` e `-aggiornamento.zip`; su un sito che non è la
console l'addon si spegne e la cartella si cancella alla prima pagina web (mai da riga di comando, mai con TOLTI: il pacchetto normale lo applica anche la
console 2.46.0); la console si riconosce dall'host della richiesta o di `sito_url` uguale a hubble.plumecms.it (`CMS_HUBBLE_CONSOLE_PROVA` per le prove);
la console chiede la serie `hubble.plumecms-ultima-aggiornamento` (file del Download che comincia con "hubble." = nascosto: niente widget, "Solo per la
console" nel pannello, `/scarica/` con noindex). Questa volta la console va aggiornata a mano con `hubble.plumecms-2.47.0-aggiornamento.zip`. Tecnico 60,
manuale d'uso 43, `prove/prova-hubble-247.js` 49, gruppo 65. Prove dell'agente: install 38/38 radice e cartella, 247 49/49, console 143/143, mensile
117/117, 245 108/108, 246 131/131, hubble sito 70/70, fase 1 45/45, attacchi console 933/933. Mie (`$S/v39/b247.sh`, 15:15-15:26): install 38/38, CRM 63/63,
hubble sito 70/70, pacchetto unico su 2.46.0 182/182, attacchi sito normale 738/738 (i gruppi 61-64 non valgono più lì), zero fatali. PDF 13931 KB.
**Non provato**: hubble.plumecms.it vero, lo scaricamento vero del pacchetto della console dal sito ufficiale, Apache e PHP 8.4.27.

Fatto: plumeCMS 2.46.0 (30 novembre, 11:08-12:55): **scadenza dell'ampliamento in Hubble e siti oltre il limite ridotti** (richieste di Danilo:
"una data di scadenza per l'upgrade... Mancano xxx giorni alla scadenza dell'ampliamento dei siti"; poi "quando scade, i siti in più vengono solo
visualizzati come link e nome, senza alcun tipo di info"). Agente nella worktree agent-a6a2adee8b7f0ab08, ramo `hubble-246` (11:10-12:38), unito da me.
Campo "Scade il" accanto ai Siti consentiti (`hc_account.limite_scade`, `limite_promemoria`; `hc_richieste.rinnovo`, `scade_dato`), striscia nel portale
(normale, gialla da 30, rossa da 7, "Manca 1 giorno", "Scade oggi"; il cliente non la vede), "Chiedi il rinnovo" nei 30 giorni anche con richiesta accolta,
alla scadenza (il giorno dopo la data, che è l'ultimo valido) limite a 3 al volo e dal giro notturno con UPDATE condizionata, email al tecnico 30/7/1 e
scaduto, all'indirizzo degli avvisi 7 giorni prima e alla scadenza, una sola. Siti oltre il limite (anche abbassato a mano): completi i collegati per
primi, gli altri solo nome e indirizzo, solo Scollega (POST 403), niente controlli, email, comandi e mensile; i rapporti si salvano. Tecnico 59.17,
manuale d'uso 43, `prove/prova-hubble-246.js` 131, gruppo 64 (43). Prove dell'agente sullo zip: install 38/38, console 143/143, mensile 117/117,
245 108/108, 246 131/131 radice e cartella. Mie (`$S/v38/b246.sh`, 12:39-12:51): install 38/38, CRM 63/63, hubble sito 70/70, pacchetto unico su 2.45.0
177/177, attacchi 933/933, zero fatali. PDF 13928 KB (margine 408 KB). **Non provato**: giorni che passano davvero, cron vero, posta vera, campo data
in Safari e Firefox.

Fatto: plumeCMS 2.45.0 (29-30 novembre, 22:45-00:22): **Hubble, presentazione e dettaglio dei problemi** (richieste di Danilo). Agente nella worktree
agent-ae0bbda6b69570a8f, ramo `hubble-245` (22:46-23:50), unito da me con un fast-forward. `/hubble/` per chi non è entrato (e `/hubble/cos-e/`) è la
presentazione: 12 riquadri, bordo rosso, esempio "Un lunedì di Marco", 3 passi, rapporto del mese, gratis fino a 3 siti senza prezzi, FAQ, 4 schermate
WebP in `cms/addon/hubble/assets/hubble-*.webp` (`hc_foto()`); versione sempre visibile "Hubble su plumeCMS x.y.z" (`#hc-versione`); "Chiedi più siti"
(`/hubble/piu-siti/`, tabella `hc_richieste`, una aperta per account, email all'indirizzo degli avvisi con Reply-To del tecnico e conferma al tecnico,
riquadro nel pannello con "Chiudi senza alzare" che non scrive al tecnico, colonna "Siti consentiti" = `limite_siti` che accoglie la richiesta);
`hc_problemi()` in console.php unica fonte dei semafori, ogni voce con categoria, gravità e "Cosa fare", prime 3 nell'elenco e tutte nel dettaglio,
anche per il cliente. Scelte dell'agente: sesto semaforo "Motori di ricerca", giallo da 20 accessi sbagliati in 24 ore (era 50), giallo per
aggiornamenti automatici spenti e amministratori nuovi negli ultimi 7 giorni. Sito: foto della console rifatte, `console-rapporto.webp` nuova, riga
"più di 3 siti". Tecnico 59.13-59.17, manuale d'uso 43, `prove/prova-hubble-245.js` 108, gruppo 63 (39). Prove dell'agente sullo zip: install 38/38 radice
e cartella, console 143/143, mensile 117/117, 245 108/108 radice e cartella, sito 175/175. Mie (`$S/v37/b245.sh`, 23:51-00:03): install 38/38, CRM 63/63,
hubble sito 70/70, pacchetto unico su 2.44.0 177/177, attacchi 890/890, zero fatali. PDF 13917 KB (margine 419 KB). **Non provato**: posta vera, hosting
vero, Safari e Firefox, lettore di schermo, `prova-ux-pannello.js` sul pannello della console.

Fatto: plumeCMS 2.44.0 (29 novembre, 19:07-20:25): **Hubble completata, tranne il pagamento** (Danilo: "fai tutto tranne la parte a pagamento").
Due agenti in parallelo da 19db559. Console (ramo `hubble-244`, 19:08-20:11): la home apre /hubble/ (302 no-store, `hc_home_console`, interruttore nel
pannello), azzera il secondo fattore (pulsante nel pannello, link monouso per email 24 ore in `hc_token` scopo `azzera2fa`, pagina `/hubble/azzera-2fa/`,
sessioni chiuse, 410 neutro), "Il tuo marchio" (`/hubble/marchio/`, logo PNG/JPG/WebP 1 MB ridisegnato con GD in `uploads/hubble-marchi-<casuale>/`
come .bin, servito da `/hubble/logo/<id>/`), rapporto del mese (`includes/mensile.php`, `/hubble/sito/<id>/rapporto/`, mese in corso e tre prima,
stampa, Manda al cliente, invio automatico dal giorno 1 al 5 se acceso per sito; tabella `hc_online_giorni`, colonne `marchio_*` e `mensile_*`);
tecnico 59.9-59.13, manuale d'uso 43 senza schermate nuove, `prove/prova-hubble-mensile.js` 117, gruppo 62 (65). Sito (ramo `sito-hubble`,
19:08-19:29): pagina `/console-hubble/` con 3 schermate della console (`sito-plumecms/schermate-hubble.js`, foto della 2.43.0), menu (pulsante
Menu ora sotto 1220 px), rimandi da home, Funzionalità (riga in "Al sicuro") e FAQ, niente prezzi. Prove mie sullo zip (`$S/v36/b244.sh`): install
38/38, CRM 63/63, hubble sito 70/70, pacchetto unico su 2.43.0 173/173 (un KO della prova: novità 2.40.3 uscita dall'elenco, corretta), attacchi
851/851, zero fatali; dell'agente: install radice e cartella 38/38, console 143/143, mensile 117/117 radice e cartella e su console 2.43.0
aggiornata. PDF 13901 KB (margine 435 KB). **Non provato**: hosting vero, posta vera, cron vero del giorno 1, server senza GD, Safari e Firefox
per la stampa. Informativa e condizioni restano da rivedere con un legale; pagamento oltre i 3 siti non deciso.

Fatto: plumeCMS 2.43.0 (29 novembre, 10:06-12:20): **fase 2 di Hubble**, console e collegamento dei siti, e **pacchetti firmati**. Protocollo
`docs-sviluppo/hubble-protocollo.md` (codice HUBBLE1-, registrazione, HMAC `tempo.corpo`, rapporto, comandi solo aggiorna e rapporto, scollega,
firma Ed25519). Chiave pubblica `tools/firma-pubblica.txt`, segreta nella variabile d'ambiente `PLUME_FIRMA_CHIAVE` dell'ambiente Default di Danilo
(salvata da lui il 29 novembre; mai nel repository). Due agenti in parallelo: lato sito (worktree agent-a525412fa96f17af9, ramo `hubble-sito`:
`includes/firma-plume.php`, controllo nel motore in `agg_leggi_manifest`, `includes/hubble.php`, `api/hubble.php` con `azione=comando` e l'evento
`hubble_api` per le altre, Impostazioni > Hubble, `tools/firma_plume.py`, prove `prova-hubble-sito.js` con `hubble-finta.php`, gruppo 60, tecnico 58) e
console (agent-af9408199fc535151, ramo `hubble-console`: addon `cms/addon/hubble/`, tabelle `hc_*`, pagine `/hubble/`, 2FA obbligatorio, 3 siti gratis,
cliente in sola lettura, online ogni 5 minuti, certificato, email per evento, pagina per l'amministratore, bozze di informativa e condizioni; prove
`prova-hubble-console.js` con `hubble-sito-finto.php`, gruppo 61, tecnico 59, manuale d'uso 43). Unione mia: evento `hubble_api` registrato
nell'addon. Zip firmati con la chiave vera (impronte_voci + firma_plume nel manifest, `firma-plume.json` nello zip completo). Prove sullo zip
(`$S/v35/`): install 38/38 radice e cartella, CRM 63/63, hubble sito 70/70, console 143/143 in cartella (vuole CMS_HUBBLE_* nel config e la porta smtp
libera: un smtp finto dell'agente rimasto acceso la occupava), fase 1 45/45 (vuole `CMS_FIRMA_PLUME_PROVA` e `PLUME_FIRMA_CHIAVE` di prova: i pacchetti
finti senza firma ora non si installano da soli, voluto), pacchetto unico su 2.42.0 143/143, attacchi 786/786, ponte da 2.39.2 -> 2.43.0, e una prova
con console vera e sito vero (`$S/v35/e2e.sh`: collega, rapporto senza email, comando diretto, scollega). **Non provato**: hosting vero, https vero
fra console e siti, cron vero ogni 5 minuti, server senza sodium. Manca: pulsante per togliere il 2FA a chi perde il telefono (solo da database).
Da fare: fase 4 (rapporto mensile), sezione Hubble del sito di plumeCMS, rivedere informativa e condizioni con un legale.

Fatto: plumeCMS 2.42.0 (28 novembre, 22:35-23:55): **fase 1 di Hubble** (console per i tecnici su hubble.plumecms.it, decisa da Danilo:
più siti anche su hosting diversi, sotto plumecms.it, gratis fino a 3 siti, cliente in sola lettura, aggiornamenti automatici sì, controllo online e
certificato sì, niente comandi a distanza, conteggio anonimo delle installazioni sempre e senza consenso). Agente nella worktree
`.claude/worktrees/agent-a5fdd0b78a061b171`, ramo `fase1-hubble` (22:36-23:38), unito da me. `versione_http` con cURL (stream di riserva), conteggio
anonimo (`installazione_id` casuale + `cms` + `php` nella richiesta della versione; `includes/installazioni.php`, tabella `installazioni` sul sito
ufficiale senza IP, riquadro in Download), giro quotidiano (`includes/giro.php`: dalle visite solo con finish_request, dal pannello, dal cron;
`aggiornamenti/giro.json`), aggiornamento automatico (Impostazioni > Aggiornamenti `#auto`, acceso di partenza dalle 3, controllo prima e dopo, ritorno
indietro, email, una volta per versione, Riprova), controllo dei file (`includes/impronte.php`, `includes/impronte.json` scritto da `cms-pacchetto.py`,
Sicurezza `#file-cms`, avviso in dashboard). Motore degli aggiornamenti non toccato. Manuale d'uso 27-28, tecnico 57, `prove/prova-hubble-fase1.js` 45,
gruppo 59 degli attacchi. Prove mie sullo zip (`$S/v34/b242.sh`, 23:40-23:51): install 38/38 radice e cartella, CRM 63/63, hubble 45/45, pacchetto unico su
2.41.2 142/142, attacchi 708/708, ponte da 2.39.2 col blocco simulato -> 2.42.0 in 2 minuti. Tema `releases/diagnosi/aggiorna-plumecms-2.42.0.zip`.
Rimandati alla fase 2: "Collega a Hubble" e la firma dei pacchetti con chiave pubblica (custodia della chiave da decidere con Danilo). **Non provato**:
hosting vero con finish_request, loopback bloccato, opcache senza validate_timestamps, Apache, PHP 8.4.27. La sezione Hubble del sito di plumeCMS si fa
a console finita.

Fatto: plumeCMS 2.41.2 (28 novembre, 20:27-20:50): la 2.41.1 su danilofailli.it si è fermata su `modulo.php` del ponte DOPO aver scritto
`motore.txt` (stesso codice, 57 KB): il blocco dell'hosting dipende dal **contenuto** dei `.php` scritti direttamente (codice che legge un file e
ne scrive un altro, come il motore stesso), non dall'ordine; un file con un altro nome poi rinominato passa (così scrive il motore dalla 2.40.2).
Ora `modulo.php` fa solo `rename(motore.txt, includes/aggiornamenti.php)` e niente altro; il motore riprova a togliere il ponte a ogni giro.
Pagina di diagnosi `tools/diagnosi-aggiornamenti.php` (richiesta di Danilo: "per evitare di sprecare tempo e token"; a mano accanto a index.php,
`?k=<chiave>`, 3 ore, si cancella): prova 4-5 contenuti per 5 modi in includes/ e moduli/, guarda dopo 6 s se i file ci sono ancora, pacchetti,
ponte, registro, tutto in un riquadro da copiare. Prove: ponte col simulatore 2.39.2 -> 2.41.2 in 2 minuti, ponte tolto; install 38/38, CRM 63/63,
pacchetto unico su 2.41.0 141/141. Attacchi non rifatti (695/695 sulla 2.41.1, cambiato solo il ponte). **Non provato**: l'antivirus vero.

Fatto: plumeCMS 2.41.1 (28 novembre, 19:46-20:20): **il ponte del motore degli aggiornamenti** (Danilo, con la schermata di danilofailli.it
2.39.2: "Siamo da capo con il problema degli aggiornamenti... Non ho la minima intenzione di fare cose a mano"). Anche la 2.41.0 col solo motore
in `file` falliva: il motore vecchio copia nello snapshot il file che c'è già (`agg_crea_snapshot()`) e quella copia era il primo PHP scritto.
Ora in `file` due file NUOVI, `new/moduli/plume-motore/motore.txt` e `modulo.php` (sorgente `tools/motore-ponte/modulo.php`): niente copia; il
modulo (caricato da `cms_moduli()`) dopo 8 s scrive il motore con temporaneo e rinomina e si cancella quando l'impronta torna;
`agg_secondo_tempo()` in una pagina sotto `/admin/` applica da solo a fine richiesta (`agg_secondo_tempo_da_solo()`, blocco su file); il motore
nuovo salta le voci di `AGG_PONTE` e lo toglie con `agg_ponte_togli()`; `agg_scrivi_file()` riprova anche il mkdir. Nella stessa versione: frase
dell'addon CRM ("fino a 5 secondi su alcuni server"), il CRM fra i form e nelle domande frequenti del sito. Prove (`$S/v34/`): simulatore
`blocca.py` (inotify + chattr: dopo ogni PHP scritto, anche nello snapshot, 3 s di blocco su PHP e cartelle): 2.41.0 su un 2.39.2 fallisce come
da Danilo, 2.41.1 un Applica ora e in 2 minuti 2.41.1 senza file diversi, ponte tolto, zero temporanei; install 38/38, CRM 63/63 (prova resa
indipendente dalla versione), pacchetto unico su 2.41.0 141/141 (ponte non scritto), attacchi 695/695, zero fatali. **Non provato**: l'hosting
vero (Imunify360 potrebbe reagire diversamente al modulo che copia un .txt in un .php); con mod_php la pagina del pannello aspetta il secondo tempo.

Fatto: plumeCMS 2.41.0 (27 novembre): un addon che mandava i form a un CRM esterno, tolto nella 2.49.0 (resta nel nucleo l'evento `modulo_inviato`).

Fatto: plumeCMS 2.40.4 (21 novembre, 18:20-18:40): **pacchetti in due tempi** (Danilo: su cucinacreativalatina.it, stesso hosting, "Installa ora" della 2.40.3
falliva come su plumecms.it; caricare il motore a mano da cPanel "non posso farlo, non tutti i siti sono i miei"). Lo zip di aggiornamento
(`cms-pacchetto.py`) e il pacchetto unico (`consegna.py`, `pacchetto.py`) hanno in `file` solo `new/includes/aggiornamenti.php` e il resto in
`file_dopo_motore` ed `elimina_dopo_motore`: un motore fino alla 2.40.3 scrive solo il motore nuovo (il primo file passa sempre) e salta le voci che
non conosce; il motore nuovo in fondo al file chiama `agg_secondo_tempo()` quando viene incluso (pannello, dashboard, cron, Installa ora) e rimette
il pacchetto `in_attesa` con "Primo tempo fatto"; al secondo Applica ora (o dal cron) scrive il resto e segna `secondo_tempo`. Con il motore nuovo
già installato tutto in un tempo. Prove (`$S/v32/prova.sh`, `$S/v32/unico.sh`, con il blocco simulato): 2.39.2 installata 38/38, 2.40.3 col motore
vecchio fallisce, 2.40.4 primo tempo ok (versione resta 2.39.2, motore nuovo scritto), stato in attesa dopo il caricamento, secondo tempo ok, 2.40.4,
nessun temporaneo; pacchetto unico su un sito 2.40.3 in due tempi, Download con la 2.40.4. **Non provato**: l'hosting vero, il flusso "Installa ora"
nel browser (provato da riga di comando con le stesse funzioni del motore).

Fatto: plumeCMS 2.40.3 (21 novembre, 17:28-18:04): **la causa vera del blocco di plumecms.it**. Pagina di diagnosi `tools/diagnosi-scrittura.php`
(caricata a mano con chiave, si cancella da sola; mai nello zip): da ferma tutte le scritture passano, utente fidesdo, server LiteSpeed con CageFS e
**Imunify360**. Lo scanner di Imunify360 (schermata di Danilo) segnava `api/nl.php` come backdoor, firma `SMW-SA-05542-mlw.bkdr-4`, in tutti i siti
dell'account e in ogni snapshot; le copie negli snapshot delle 17:24 e 17:25 coincidono con i due tentativi falliti. Falso allarme sulla forma del codice
(funzione anonima su `$_GET`, nomi di una lettera, `base64_decode` stampato): `api/nl.php` riscritto in forma piana con lo stesso comportamento
(`nl_parametro()`, pixel da numeri, identico al byte). Il motore fa lo snapshot solo dei file che cambiano ("File che cambiano: N su M"). Consegna per
plumecms.it in **tre pacchetti**: `-passo-1-motore.zip`, `-passo-2-newsletter.zip` (solo `new/api/nl.php`), poi il pacchetto unico. Detto a Danilo:
**non premere "Pulisci tutto"** in Imunify360 (toglierebbe nl.php e le copie). Prove (`$S/v31/prova.sh`, dopo un riavvio del contenitore delle 17:26):
2.39.2 installata 38/38, pacchetto 2.39.2 137/138, passo 1 + passo 2 + unico 2.40.3 143/144 (il KO era il controllo della novità 2.39.0, uscita
dall'elenco di sei: prova corretta, poi 139/140 con un KO voluto dal secondo giro sullo stesso sito, file tutti uguali; regex corretta), pixel identico,
rimando con firma falsa verso fuori va alla home, attacchi 653/653. **Non provato**: lo scanner vero di Imunify360 sul file nuovo (non so quale tratto
facesse scattare la firma). **Esito su plumecms.it (21 novembre, 18:15)**: Danilo caricava sempre il pacchetto unico e lo applicava il motore vecchio
(tutti gli errori del registro alla riga 755 della 2.39.2); con `includes/aggiornamenti.php` 2.40.3 caricato a mano da cPanel e poi "Applica ora" il sito
è passato alla 2.40.3 ("ora è ok"). Per i siti sullo stesso hosting: prima il motore a mano da cPanel, poi il pacchetto.

Fatto: plumeCMS 2.40.2 (21 novembre, 01:01-11:12): **aggiornamenti che reggono gli hosting severi** (segnalazione di Danilo: il pacchetto unico 2.40.1 su
plumecms.it falliva con "Impossibile scrivere new/includes/aggiornamenti.php"; `logs/php-errori.log`: "Permission denied" su quel file; permessi 0644 e spazio a
posto). Il server di Danilo (CloudLinux, LiteSpeed) rifiuta sempre il **secondo** file PHP scritto di fila: `addon.php` sì, `aggiornamenti.php` no; con un
pacchetto ridotto di 28 file `consegna.php` sì, `editor-widget-extra-c.php` no; il ripristino, pochi secondi dopo, riscrive gli stessi file. `agg_scrivi_file()`
(`includes/aggiornamenti.php`): file uguali saltati ("File uguale, lasciato com'era"), file temporaneo `.<nome>.plume-<hex>` più `rename()`, riprova con pause
1-5 s (`CMS_AGG_PAUSE`), motivo nell'errore; anche nel ripristino. Corretti i messaggi di Newsletter > Modelli senza nome (`"«$nomeM»"`: `»` è un carattere
valido nei nomi di variabile PHP, ora `{$nomeM}`). Consegna per plumecms.it in **due pacchetti**: `plumecms-2.40.2-passo-1-motore.zip` (solo
`new/includes/aggiornamenti.php`: il primo file si scrive sempre) e poi il pacchetto unico (`consegna.py --uno`). Prove: `prove/agg-scrittura-cli.php` 12/12
(chattr +i), `$S/v29/prova.sh` con `$S/v29/blocca.py` che imita l'hosting (dopo un file PHP cambiato blocca gli altri di includes/ per 3 s): 2.39.2 installata 38/38,
pacchetto 2.39.2 137/138 (il KO vuole la riga della 2.40.0), pacchetto 2.40.1 col blocco fallisce come da Danilo, motore + unico 2.40.2 142/142, nessun
temporaneo rimasto, attacchi 653/653. **Non provato**: l'hosting vero di Danilo.

Fatto: plumeCMS 2.40.1 (20 novembre, 19:15-21:28): **il nome del mittente nelle email** (segnalazione di Danilo: con il nome "[Cucina Creativa]" Apple Mail
mostrava `MISSING_MAILBOX@MISSING_DOMAIN ... per conto di [ Cucina Creativa ]`). Causa: `posta_oggetto()` codificava solo il non ASCII, quindi un nome ASCII con
`( ) < > [ ] : ; @ \ , . "` usciva senza virgolette e l'intestazione non era valida; `posta_mittente()`, `consegna_intestazioni_mittente()`,
`consegna_mittente_aggiungi()` e `posta_interne()` toglievano virgolette e `< >`. Agente nella worktree `/home/user/wt-mitt`, ramo `mittente-email`
(19:16-20:49), unito da me con un fast-forward. `posta_nome_indirizzo()` (`includes/posta.php`): nome semplice com'è, ASCII con speciali fra virgolette con `\` e
`"` protetti, non ASCII o con `=?` in parole RFC 2047 da 75 caratteri; nome vuoto come prima (`<a@b.it>` nelle intestazioni, indirizzo nudo per mail() e
Reply-To). `posta_nome_pulito()` toglie solo a capo e caratteri di controllo (anche U+0085, U+2028, U+2029); `posta_mime()` toglie Bcc e Cc e riscrive From e
Reply-To; `posta_invia()` rifiuta un destinatario con un a capo. From, To, Reply-To dei cinque avvisi (ora con il nome del visitatore), newsletter, social,
Brevo (nomi intatti in sender, to e replyTo), SES e Mailgun (MIME con la funzione); `admin/impostazioni.php` salva il nome com'è. Manuale tecnico 55,
`prove/prova-mittente.js` 2144 (con `prove/mittente-cli.php`, `prove/leggi-mittente.py`, `prove/sendmail-finto.py`; la 2.40.0 dà 1771/2116), gruppo 57 degli
attacchi. Prove mie sullo zip del ramo principale (`$S/v26/batteria.sh`, 20:58-21:17, rifatta dopo aver spento i server di prova lasciati accesi dall'agente
sulle stesse porte): install 38/38 radice e cartella, kit 34/34 e 44/44, mittente 2144/2144 radice, cartella e sito aggiornato, 2.40.0 1771/2116,
aggiornamento 2.40.0 -> 2.40.1 13/13 con 0 foto su 20, avvisi senza pannello 36/36, password 25/25, avviso dei form 13/13, social 29/29, email di conferma
44/44, newsletter 37/37, campagne 100/100, consegna delle email 71/73 (**gli stessi 2 KO sulla 2.40.0**: il mittente scelto in un flusso delle automazioni
non si salva; difetto vecchio, da fare a parte), attacchi 652/653 sul sito pieno delle altre prove (gruppo 2.15.0 vuole form inesistenti: limite della prova)
e 653/653 su un kit appena installato, pacchetto unico 13/13, sito di plumeCMS 140/140; l'unico errore fatale nei log viene da `prove/newsletter-cli.php`
(iscritto doppio nella semina), non dal CMS. **Non provato**: Apple Mail, Gmail e Outlook veri (lettura con la libreria standard di Python), le API vere di
Brevo, SES e Mailgun, PHP 8.4.27 e Apache veri.

Fatto: plumeCMS 2.40.0 (19 novembre, 13:17-14:20): **le proposte P1-P4 del controllo SEO** (Danilo: "falle tutte"). Agente nella worktree
`/home/user/wt-prop`, ramo `seo-proposte` (13:19-13:59), unito da me con un fast-forward. **P1** la pagina Blog fatta con l'editor mostra il suo disegno
(`includes/sito-mappa.php`: `sito_blog_widget_per`, `sito_blog_per_widget`, `sito_blog_elenco_prendi`; caso `blog` di `sito/index.php`; `vista_blog_sotto` in
`sito/viste.php`): il primo widget Ultimi articoli (senza categoria e con "Solo i pillar" spento) o Griglia di articoli (fonte tutti, senza filtri) prende
page/N/ con i link veri e tutte le regole della 2.39.2; senza un widget così l'elenco esce sotto il disegno. **Scelta dell'agente**: un disegno vuoto o con
il solo Titolo (quello che installatore e kit creano, `includes/kit-partenza.php:253`) resta con la vista standard, identica al byte, altrimenti cambiava il
blog di tutti i siti. Nel pannello non c'è un'impostazione per scegliere la pagina del blog: è sempre la pagina Blog (`pagina_blog` = `/blog/`). Avviso
nell'editor sulla pagina del blog. **P2** descrizione della categoria come meta description (`sito_descrizione_breve`, 160 caratteri, "Pagina N di M." dalla 2);
tag e archivi per data non hanno descrizione. **P3** Open Graph e twitter su blog, categorie e tag (`sito_og_elenco`), og:url = canonical, immagine della
scheda della pagina Blog o quella predefinita. **P4** sitemap con eventi pubblicati futuri o iniziati da meno di 30 giorni, test pubblicati e condizioni del
negozio (con descrizione e Open Graph); un evento annullato resta indicizzabile ma fuori dalla sitemap. Manuale d'uso capitoli 6 e 9 ("Esempio: il blog
costruito con l'editor", senza schermate), tecnico 4.2, 16.6, 25, 53 e capitolo 54, rapporto del controllo con P1-P4 segnate fatte, `prove/prova-seo-proposte.js`
242 (con `prove/seo-proposte-cli.php`; la 2.39.2 dà 131/232), gruppo 56 degli attacchi (12). Prove mie sullo zip del ramo principale (`$S/v25/batteria.sh`,
13:59-14:17): install 38/38 radice e cartella, kit 34/34 e 44/44, proposte 242/242 radice e cartella e 237/237 sul sito aggiornato, paginazione 92/92 radice,
cartella e sito aggiornato, 2.39.2 131/232, aggiornamento 2.39.2 -> 2.40.0 13/13 con 0 foto su 20, strumenti SEO 71/71, seo-plume 42/42, addon tutti 88/88,
attacchi 619/619, pacchetto unico 13/13, sito di plumeCMS 139/139, zero errori fatali. PDF 13687 KB (tetto 14336: margine 650 KB). **Non provato**: Apache
vero, validatori di Google e Facebook, un tema con vista `blog` insieme a una pagina Blog dell'editor, la Griglia "Schede del sito" sulla pagina del blog.

Fatto: plumeCMS 2.39.2 (19 novembre, 10:31-11:35): **paginazione per i motori di ricerca e controllo SEO profondo** (segnalazione portata da Danilo, letta
su un sito vero 2.39.1: le pagine page/N/ del blog avevano canonical verso la prima, index,follow e titolo e descrizione uguali alla prima; "fai un check più
profondo"). Agente nella worktree `/home/user/wt-pag`, ramo `paginazione-seo` (10:33-11:14), unito da me con un fast-forward. `includes/sito-seo.php`:
`sito_meta()` blog e archivi con canonical della pagina stessa, `sito_meta_paginata()` ("Pagina N" nel titolo col separatore di SEO e AEO, "Pagina N di M."
nella descrizione, og coerenti), robots invariato con `robots_per_tipo.paginazione`; il tag ha il canonical quando è indicizzato. `sito/index.php`: JSON-LD
WebPage del blog con l'indirizzo della pagina N, `page/1/` in 301, oltre l'ultima, 0, testo, negativi e enormi 404 vera; doppie barre (`//servizi/` era
letto come un dominio e dava la home con 200) in 301 sullo stesso sito. `includes/seo.php`: sitemap senza gli indirizzi noindex del robots per tipo,
`seo_titolo_home()` toglie "Nome - Nome" nel titolo della home (cambia il `<title>` della home in quel caso). og:url = canonical. La Griglia di articoli
dell'editor pagina solo nel browser (niente indirizzi). Rapporto del controllo in `docs-sviluppo/controllo-seo-2026-11-19.md` con 8 proposte non toccate
(P1: la pagina dell'editor scelta come blog esce con la vista standard; P2 descrizione della categoria non usata come meta; P3 blog e archivi senza Open
Graph; P4 eventi, test e condizioni della Vetrina indicizzabili ma fuori dalla sitemap; P5 categoria vuota 200 noindex; P6 titolo della conferma newsletter
con link non valido; P7 llms.txt e robots per tipo; P8 pagine del glossario uguali). Manuale tecnico 4.2, 13, 16.6 e capitolo 53, `prove/prova-paginazione-seo.js`
92 (con `prove/paginazione-cli.php`; la 2.39.1 dà 52/92), gruppo 55 degli attacchi (15). Prove mie sullo zip del ramo principale (`$S/v24/batteria.sh`,
11:16-11:29): install 38/38 radice e cartella, kit 34/34 e 44/44, paginazione 92/92 radice, cartella e sito aggiornato, 2.39.1 52/92, aggiornamento 2.39.1 ->
2.39.2 13/13 con 0 foto su 20, strumenti SEO 71/71, attacchi 607/607, pacchetto unico 13/13, sito di plumeCMS 137/137, zero errori fatali. **Non provato**:
Apache vero, validatori di Google, Search Console vera, temi con meta propri nella vista blog.

Fatto: plumeCMS 2.39.1 (12 novembre, 15:54-16:50): **la pagina per scegliere la password nuova** (segnalazione di un utente: dal link dell'email
"password dimenticata" la pagina mostrava titolo e "Almeno 12 caratteri" ma non i campi né il pulsante). Causa: `admin/password-reimposta.php` caricava solo
`includes/auth.php` e usava `h()` (sta in `functions.php`, caricato da `admin-functions.php`): con un token valido "Call to undefined function h()" alla riga
49; con un token scaduto la pagina andava, per questo nessuna prova se n'era accorta. Agente nella worktree `/home/user/wt-pwd`, ramo `password-reimposta`
(15:56-16:31), unito da me con un fast-forward. Correzione: `require_once` di `admin-functions.php`, token e password presi solo se sono testo; controllate
con un analizzatore statico (`$S/pwd/funzioni.php`) tutte le pagine che si aprono senza accesso: rotta era solo questa. Manuale tecnico 18.3,
`prove/prova-password-reimposta.js` 25 (accende `smtp-finto.py`, alla fine rimette la password di partenza; sulla 2.39.0 dà 11/25), gruppo 54 degli attacchi
(13). Prove mie sullo zip del ramo principale (`$S/v23/batteria.sh`, 16:33-16:46): install 38/38 radice e cartella, password 25/25 radice e cartella e sul
sito aggiornato, 2.39.0 11/25 con l'errore nel log, aggiornamento 2.39.0 -> 2.39.1 13/13 con 0 foto su 20, kit 34/34, attacchi 592/592, pacchetto unico
13/13, sito di plumeCMS 137/137, zero errori fatali. Nella stessa sessione detto a Danilo come rimettere a mano la password nel database (hash bcrypt fatto
sul Mac con `htpasswd -bnBC 12`, campo `password_hash`, poi svuotare `sicurezza_tentativi` se bloccato): `password_verify` accetta bcrypt e al login il CMS
lo rifà in argon2id. **Non provato**: Apache vero, un programma di posta vero, Safari e Firefox.

Fatto: plumeCMS 2.39.0 (10 novembre, 16:31-17:45): **popup costruiti con l'editor visuale** (richiesta di Danilo: "devo poter costruire un popup
come se fosse una pagina classica"). Agente nella worktree `/home/user/wt-popup`, ramo `popup-editor` (16:32-17:22), unito da me sopra la 2.38.1 (conflitti
in VERSIONE, CHANGELOG, NOVITA, LEGGIMI delle prove). Scheda del popup con due carte "Campi semplici" e "Costruito con l'editor visuale"; il disegno è un
modello dell'editor di tipo `popup` (`modelli.php`, fuori da Header e footer, senza condizioni, fuori da esporta/importa dell'editor), colonne nuove di
`popup`: `contenuto`, `modello_id` (scritto solo da `popup_modello_crea()`, mai dal modulo), `larghezza` (stretta, media = 560 px di oggi, larga, piena),
`posizione` (centro, in basso a destra, barra in basso, barra in alto: fuori dal centro niente velo e `aria-modal` falso), `sfondo_finestra`; anteprima
`?preview=1&popup_prova=ID` solo admin; tela dell'editor con la finestra e "Torna al popup"; `#chiudi` chiude e conta per i giorni; fuoco, Tab dentro,
Esc, meno movimento; i fogli dei widget nel popup li carica `vista_asset_modelli()` della 2.38.1. Un popup a campi esce identico al byte. Manuale d'uso
capitolo 19 (schermate 18-popup-editor, 18-popup-tela, rifatte 18-popup, 18-sul-sito, 19-popup-scegli), tecnico 52, `prove/prova-popup-editor.js` 63 (con
`prove/popup-cli.php`), gruppo 53 degli attacchi (17). Prove mie sullo zip unito (`$S/v22/batteria.sh`, 17:10-17:39): install 38/38 radice e cartella,
fine articolo 41/41, kit 34/34 e 44/44, widget dei modelli 11/11 radice e cartella, popup editor 62/62 in cartella e 63/63 sul sito aggiornato con il
confronto al byte, aggiornamento 2.38.1 -> 2.39.0 13/13 con 1 foto su 20 a 1 livello, widget dei modelli sul sito aggiornato 10/11 per la prova (moduli.js
due volte con un form in pagina e uno nel popup, voluto: lo script lavora una volta sola; prova corretta, poi 11/11), attacchi 579/579, pacchetto unico
13/13, sito di plumeCMS 136/136, zero errori fatali. **Non provato**: caroselli e schede dentro un popup nel browser (gli asset li dà la 2.38.1, provata
su fine articolo e footer), media query dentro una finestra stretta (le colonne restano affiancate in un popup da 420 px al computer), Safari, Firefox,
lettore di schermo, Apache vero.

Fatto: plumeCMS 2.38.1 (10 novembre, 16:40-17:12): **i widget dei modelli con il loro stile** (segnalazione di Danilo con due schermate: un
Riquadro con immagine con la foto a sinistra nel riquadro "Aggiungi sempre alla fine" era giusto nell'editor e sul sito usciva con la foto sopra, larga
quanto tutto). Causa: `editor_asset_pagina()` era chiamata solo dalle viste del contenuto (`vista_articolo_editor`, `vista_pagina_editor`), mai per i
widget del riquadro di fine articolo, di header e footer e dei popup: `widget.css` non c'era. Ora `vista_asset_modelli()` (`sito/viste.php`), chiamata da
`vista_pagina()` dopo `vista_popup()` con testata, corpo, popup e piede, aggiunge in fondo alla testa i fogli che mancano e in fondo al piede gli script
(ed `editor-pagina.js`), mai due volte lo stesso indirizzo. Manuale tecnico 28, `prove/prova-asset-modelli.js` 11 (con `prove/asset-modelli-cli.php`; la
2.38.0 dà 5/11). Prove sullo zip (`$S/v21/batteria.sh`, 16:58-17:09): install 38/38 radice e cartella, fine articolo 41/41, kit 34/34 e 44/44, widget dei
modelli 11/11 radice, cartella e sito aggiornato, aggiornamento 2.38.0 -> 2.38.1 13/13 con 1 foto su 20 a 1 livello, attacchi 561/561, pacchetto unico
13/13, sito di plumeCMS 134/134, zero errori fatali. La 2.39.0 (popup con l'editor, agente in `/home/user/wt-popup`, ramo `popup-editor`) si appoggia qui.

Fatto: plumeCMS 2.38.0 (10 novembre, 12:43-14:10): **Pulizia e dati delle immagini** (richieste di Danilo: "pulizia: fa un check di cosa c'è
di eliminabile e propone la cancellazione totale o parziale, indicando il peso per ogni voce, compreso il DB" e "dati per le immagini: alt, descrizione,
altro"). Due agenti in parallelo nelle worktree `/home/user/wt-pulizia` (ramo `pulizia`, 12:46-13:31) e `/home/user/wt-img` (ramo `immagini`, 12:46-13:41),
uniti da me (conflitti in CHANGELOG, manuale tecnico, `prova-sito-plumecms.js`, `sicurezza-prova.js`, NOVITA). **Pulizia** (`includes/pulizia.php`,
`admin/pulizia.php`, Impostazioni > Pulizia, solo admin): file (pacchetti applicati, snapshot tieni N, copie, file messi da parte, avanzi del cambio database,
log, file dei contatti), database (versioni dell'editor tieni N mai pubblicate o con nota, cestino, righe vecchie dei registri senza accessi e blocchi,
tabelle `rip`/`vec` solo del sito, Ottimizza), immagini non usate a richiesta (cerca il percorso in tutte le colonne di testo e nei temi; i "forse usati"
non si propongono), riepilogo, password, resoconto, avviso in dashboard oltre 200 MB; niente si cancella da solo. Manuale tecnico 50, `prove/prova-pulizia.js`
48 (con `pulizia-cli.php`), gruppo 51. **Dati delle immagini** (`includes/media-dati.php`, `admin/includes/media-scheda.php`, `media-scheda.js`): scheda
della foto in Media (alt, titolo, didascalia, descrizione, autore, licenza, fonte, dove è usata), colonne nuove di `media_alt`, Media > Dati delle immagini
(era Senza alt), interruttore "Mostra la didascalia della libreria" in Immagine e Galleria, ImageObject nell'immagine principale del JSON-LD, nome leggibile
al caricamento, AI collegate `list_media` e `propose_media_data` (`addon/ai-collegate/includes/immagini.php`); corretto og:image con la cartella ripetuta
tre volte (`sito_immagine()`). Manuale tecnico 51, `prove/prova-immagini.js` 58, gruppo 52. Prove mie sullo zip (`$S/v20/batteria.sh`, 13:43-14:01): install
38/38 radice e cartella, kit, immagini 58/58 e pulizia 48/48 su MySQL 8 radice e cartella, **MariaDB 10.6 e MySQL 5.7**, strumenti SEO 71/71, AI 90/90,
aggiornamento 2.37.0 -> 2.38.0 13/13 con 0 foto su 20, pulizia sul sito aggiornato 47/48 per un difetto della prova (righe di accesso seminate a 200 giorni
che `sicurezza.php:179` toglie da sé una volta su 200 oltre i 180: seminate a 150) poi 48/48 due volte, attacchi 561/561, pacchetto unico 13/13, sito di
plumeCMS 134/134, zero errori fatali. PDF 13537 KB (tetto 14 MB: margine 800 KB), zip 2684 KB. **Non provato**: hosting vero con cartelle enormi, un
validatore di Google sull'ImageObject, Claude vero sugli strumenti nuovi.

Fatto: plumeCMS 2.37.0 (9 novembre, 13:29-15:40): **Cambia database** in Impostazioni (richiesta di Danilo: "migrare tutto il db su un altro DB e
a fine copia utilizzare il nuovo DB"). Agente nella worktree `/home/user/wt-db`, ramo `cambia-db` (13:30-14:46, in parallelo alla 2.36.0), unito da me alla
2.36.0 (conflitti solo in VERSIONE, CHANGELOG e NOVITA). `includes/cambia-db.php` e `admin/cambia-db.php`: Prova la connessione (3 s, versione, permessi
con tabella e vista di prova, tabelle col prefisso già presenti e spunta "Sostituisci", stesso database riconosciuto dal server, errori in parole, 10 prove
ogni 10 minuti), copia a giri in tabelle di appoggio `rip<hex>_` e una RENAME sola, collazioni del server di arrivo (`copia_collazioni_di(PDO)` in
`copia-sito.php`), conteggio delle righe tabella per tabella, sito in 503 e pannello solo sulla pagina del cambio durante la copia (controllo in
`config.php` e `auth.php`; dopo 10 minuti senza giri torna normale da solo), config salvato in `includes/config.local.prima-<data>.php` (comincia con
404 ed exit) e scritto con file temporaneo e rinomina, controllo dopo il passaggio con ritorno indietro se fallisce, righe da incollare se il config non
si scrive, "Torna al database di prima", password del database nuovo cifrata con CMS_SEGRETO e mai nei log; il database di prima non si cancella mai.
Costanti per le prove `CMS_CAMBIADB_PAUSA`, `_SCADENZA`, `_GIRO`, `_GUASTO`. Manuale d'uso capitolo 29 "Cambiare database" (schermate 27-cambia-db,
27-cambia-db-fatto), tecnico 49, `prove/prova-cambia-db.js` (siti serviti dall'utente non root `cdbprova` in `/srv/cdb-prova`, `$S/db/sito-utente.sh`;
utenti MySQL `cdbutente` e `cdbpoco` sui tre server; lo scenario errori vuole il database `cdb_poco`), gruppo 50 degli attacchi (14). Prove mie sullo zip
(`$S/v19/batteria.sh`, rilanciata dopo il riavvio del contenitore delle 15:12 che aveva spento Docker): install 38/38 radice e cartella, cambia database
verso MariaDB 10.6 e MySQL 5.7 22/22, verso MySQL 8 con tutti gli scenari 52/53 e poi 13/13 sullo scenario errori rifatto con `cdb_poco` (il KO era la
prova senza il database), in cartella 22/22, aggiornamento 2.36.0 -> 2.37.0 13/13 con 1 foto su 20 a 1 livello, zone sul sito aggiornato 81/81, attacchi
538/538, pacchetto unico 13/13, sito di plumeCMS 132/132, zero errori fatali. PDF 13321 KB, zip 2632 KB. **Non provato**: hosting cPanel vero, un MySQL
remoto vero, database grandi (provato con circa 3.800 righe), PHP 8.4.27 sul pannello intero.

Fatto: plumeCMS 2.36.0 (9 novembre, 12:49-14:52): **pagine per zona senza limite** (richiesta di Danilo: "il limite di 200 va tolto, ci sono siti
che lo superano di tanto"; il 200 era una scelta prudente della 2.28.0, registro in un'unica impostazione letta a ogni pagina). Agente nella worktree
`/home/user/wt-zone2`, ramo `zone-senza-limite` (12:50-13:36), riletto, unito e riprovato da me. Registro nella tabella `<prefisso>zone` (`zone_installa()`,
utf8mb4, `pagina` unica), migrazione una volta da `seo_config.zone.elenco` (`zone_migra()`, transazione, `migrato` e `voci` nel JSON; con `voci` 0 nessuna
query e nessuna tabella), `ZONE_MAX` tolto, `ZONE_GIRO_MAX` 100 con il giro a pezzi dopo 15 s (`CMS_ZONE_PEZZO_SECONDI`), pannello Zone con 50 righe per
pagina, ricerca e avviso oltre 30 pubblicate, widget Altre zone con "Quante mostrarne" (0 = tutte, identico a prima) e "Quali mostrare", llms.txt
raggruppato oltre 50, `zone_url()` senza la lettura della home a ogni link (5.099 query diventate 101). Prova di carico con 5.000 zone (manuale tecnico
45.8): pagina per zona 125-217 ms, pagine normali con le stesse query; il collo vero oltre le decine di migliaia di pagine è `sito_contenuti()` del nucleo.
Corretti anche `tools/consegna.py` (la voce `seo` vale nel pacchetto unico quando la versione di prima è almeno la 2.35.0) e `prova-consegna-unica.js`
(voce seo, 8 pagine). Prove mie sullo zip (`$S/v18/batteria.sh` e `rifai.sh`; il primo giro in parallelo con l'agente della 2.37.0 ha avuto timeout di
Chromium per il carico e il disco pieno: rifatte una alla volta): install 38/38 radice e cartella, kit e zone 81/81 su MySQL 8 radice e cartella, **MariaDB
10.6 e MySQL 5.7**, seo-plume 42/42, aggiornamento 2.35.0 -> 2.36.0 13/13 con la migrazione (prima 6/6, dopo 7/7, pannello 3/3) e 2 foto su 20 diverse
(la 404 con l'alone animato e la ricerca a 1 livello: rumore), attacchi 526/526, pacchetto unico 13/13, sito di plumeCMS 131/131, zero errori fatali.
PDF 13241 KB, zip 2604 KB. **Disco del contenitore**: arrivato al 99% (641 MB liberi) con due agenti; tolti siti e database di prova vecchi, 4,3 GB liberi.
**Non provato**: oltre 5.000 zone, un hosting lento vero (il giro a pezzi è provato a 0,2 s), Apache vero.

Fatto: plumeCMS 2.35.0 (8 novembre, 22:32-23:22): **le correzioni SEO e AEO dell'audit di plumecms.it** (audit del 8 novembre, rapporto
`https://claude.ai/artifact/9s9NSqmh15jtfe1FQpP8Hm`, fatto con il connettore AI collegate di plumecms.it: prima prova vera con un client Claude). Agente nella
worktree `/home/user/wt-seo2`, ramo `seo-plume` (22:34-23:10), riletto, unito e riprovato da me. Prodotto: llms.txt calcolato con la sezione Pagine, senza
sezioni vuote né Glossario senza termini (prima linkava /glossario/ in 404); tipo "Programma" (SoftwareApplication) nei Dati per Google in più
(`seo-schema.php`, senza aggregateRating); i dati in più ora escono anche nella home (difetto dalla 2.29.0); colonna `pages.keyword_target`;
`sito_importa_pagina_seo()` (tldr, faq, keyword, seo_schema dai pacchetti); voce `seo` del manifest (`AGG_SEO`, `agg_seo_valida()`: solo titolo.sito e sep,
meta.descrizione e og_immagine, org, persona nome e ruolo, interruttori di schema). Il motore dei pacchetti è cambiato e il sito usa le voci nuove:
**consegna in due pacchetti** (`-1-cms.zip` poi `-2-sito.zip`; con il motore vecchio il sito esce senza i campi nuovi: 121/128, poi 128/128).
Sito di plumeCMS: titoli e descrizioni dell'audit, In breve e parola chiave su ogni pagina (in home anche visibile sotto l'apertura tenuta), domande
nuove (gratis, WordPress, ChatGPT e Claude, Plume CMS, hosting, chi c'è dietro), pagina `/plumecms-wordpress/`, Leggi anche, Domande frequenti nel menu
principale, Programma in home e How-to in Installazione, voce seo (nome "plumeCMS", Organizzazione, Persona Danilo Failli "Creatore di plumeCMS").
Danilo: niente GitHub pubblico (decisione), Bing Webmaster collegato. Prove mie sullo zip (`$S/v17/batteria.sh`, 23:12-23:21): install 38/38 radice e
cartella, robots 14/14, kit 34/34 e 44/44, AI 90/90, navigazione 52/52, stile 53/53, strumenti SEO 71/71 su kit in radice e cartella, seo-plume 42/42 su
kit radice e cartella e sul sito aggiornato (41/42 su un sito senza kit: vuole /servizi/), aggiornamento 2.34.0 -> 2.35.0 13/13 con 0 foto su 20, attacchi
523/523 (gruppo 49), sito di plumeCMS con i due pacchetti su un 2.34.0 132/132, zero errori fatali. `prova-consegna-unica.js` dà 11/13 perché si aspetta
un pacchetto solo (con due pacchetti non è adattata). PDF 13223 KB, zip 2594 KB. **Non provato**: validatori di Google sul JSON-LD, Apache vero; l'alt
della copertina (l'Apertura non ha il campo alt e la hero è tenuta).

Fatto: plumeCMS 2.34.0 (8 novembre, 17:54-18:52): **AI collegate, stile del sito e idee per articoli** (terza fase del connettore; richiesta
di Danilo: "articoli nuovi in base all'argomento, nello stile di quelli già scritti"). Agente nella worktree `/home/user/wt-ai3`, ramo `ai-stile`
(17:55-18:35), riletto, unito e riprovato da me. `cms/addon/ai-collegate/includes/stile.php` e `idee.php`, pagine Stile del sito e Idee per articoli
(piano editoriale per mese, data solo promemoria), tabelle `ai_stile` (10 versioni) e `ai_idee`; strumenti `analyze_style` (misure calcolate dal
server, nessun modello di linguaggio sul server), `save_style_profile`, `get_style_profile`, `suggest_topics`, `propose_article_ideas`,
`list_article_ideas`; `create_draft` e `update_draft` con `idea_id` e gli avvisi `coerenza` verso il profilo (non bloccano); `aic_testo()` toglie
anche il contenuto di script e style. Permessi: profilo con "bozze", idee con "proposte" (niente permesso nuovo). Richiesta di Danilo nella stessa
versione: la fascia "Collega la tua AI" in evidenza in cima a Funzionalità (`#ai`, schermata pulita del menu proposto fatta con `$S/v15/foto-ai.js`,
nomi delle pagine di prova sostituiti nella foto), riga breve negli addon che rimanda lì; eccezione alla regola delle dieci caratteristiche. Manuale
d'uso 41 (schermate 41-stile, 41-idee, 41-piano), tecnico 47.17-47.22, `prove/prova-ai-stile.js` 53 (con 300 articoli), gruppo 48 degli attacchi (15).
Prove mie sullo zip (`$S/v16/batteria.sh`, 18:43-18:51): install 38/38 radice e cartella, robots e articoli 14/14 radice e cartella, kit 34/34 e
44/44, AI 90/90, navigazione 52/52, stile e idee 53/53 su kit in radice e in cartella, aggiornamento 2.33.0 -> 2.34.0 13/13 con 0 foto su 20 e poi
AI 90/90 e stile 53/53, attacchi 516/516, pacchetto unico 13/13, sito di plumeCMS 98/98, zero errori fatali. PDF 13218 KB, zip 2588 KB.
**Non provato**: Claude e ChatGPT veri, misure dello stile su articoli scritti da persone (solo testi seminati), `suggest_topics` con i dati veri
delle Statistiche, Apache vero.

Fatto: plumeCMS 2.33.0 (8 novembre, 16:49-17:55): **AI collegate, navigazione e schede degli articoli** (seconda fase del connettore; richiesta
di Danilo: "analizzi tutte le pagine richiamate dai menu e standardizzi la navigazione; analizza gli articoli e proponi le modifiche SEO").
Agente nella worktree `/home/user/wt-ai2`, ramo `ai-navigazione` (16:52-17:31), riletto, unito e riprovato da me. Strumenti nuovi in
`cms/addon/ai-collegate/includes/navigazione.php` e `revisione.php`: `analyze_navigation` (menu, header e footer, voci rotte, doppioni, etichette,
profondità, orfane, punteggio), `propose_menu` (proposta di tipo `menu`, approvata con `menu_salva()`, ferma se il menu è cambiato; voci solo verso
pubblicati e link sicuri, 200 voci e 3 livelli), `propose_navigation_fix` (Leggi anche e invito ai Contatti; proposta `navigazione`),
`review_article`, `list_articles_to_review`, `propose_article_changes` (fino a 20, colonna `gruppo` in `ai_proposte`, tutte o nessuna; Approva
tutte e Scarta tutte). Pagina Proposte con i due menu affiancati; "Modifica" tolto per i menu; descrizioni degli strumenti in italiano come nella
2.32.0. Più due correzioni segnalate da Danilo: robots.txt con una sola riga `Sitemap:` (`sito/extra.php`; la seconda con `cms_base()` era doppia
in radice e con la cartella due volte in cartella) e il passo 2 di `sito/index.php` rimesso: `/articoli/<slug>/` di un articolo uscito va
all'articolo con un 301 prima dei redirect (una regola `start` su `/articoli/` lo mandava al blog). Manuale d'uso capitolo 41 (schermate 41-menu,
41-scheda), tecnico 47.11-47.16, 16.6 e la tabella dell'instradamento, `prove/prova-ai-navigazione.js` 52 (vuole il kit Attività: su un sito
appena installato senza kit dà KO, non è un difetto), `prove/prova-robots-articoli.js` 14 (con `prove/redirect-cli.php`), gruppo 47 degli attacchi
(15; corretto anche il gruppo 46 in cartella). Prove mie sullo zip (`$S/v11`, `$S/v13`, `$S/v14`): install 38/38 radice e cartella, AI 90/90
radice, cartella, aggiornato e cartella col kit, navigazione 52/52 sito aggiornato col kit e cartella col kit, robots e articoli 9/14 sulla
2.33.0 senza correzioni (difetti riprodotti) e 14/14 radice, cartella e sito aggiornato, aggiornamento 2.32.0 -> 2.33.0 13/13 con 0 foto su 20,
attacchi 501/501 (prima e dopo le correzioni), pacchetto unico 13/13, sito di plumeCMS 95/95, zero errori fatali. PDF 13052 KB, zip 2554 KB.
**Non provato**: Claude e ChatGPT veri sugli strumenti nuovi, Apache vero, la pagina Proposte nei quattro aspetti con `prova-ux-pannello.js`.

Fatto: plumeCMS 2.32.0 (8 novembre, 13:24-16:19): **addon "AI collegate"**, il connettore MCP fra il CMS e qualsiasi AI (richiesta di Danilo:
"le persone, connettendo la loro AI, possano creare pagine, gestire e migliorare la SEO, fare un audit"; decisioni sue: addon, l'AI crea contenuti
completi e li lascia sempre in bozza, mai pubblicare; il resto è "proposta" da approvare). `cms/addon/ai-collegate/` (ai.php, oauth.php, mcp.php,
strumenti.php, proposte.php, foto.php, pagine admin-*): server MCP Streamable HTTP su `/api/mcp` (JSON-RPC, risposte JSON, GET 405), OAuth 2.1 con il CMS
come server di autorizzazione (metadati RFC 9728 e 8414 anche con la cartella, registrazione dinamica, consenso nel pannello solo per l'amministratore,
anche con 2FA, PKCE S256 obbligatorio, codice monouso, token come hash, rinnovo ruotato che chiude la connessione se riusato, revoca), chiavi personali e
OpenAPI per le AI senza MCP; strumenti site_info, list_content, get_content, list_menus, get_seo_settings, list_widgets, site_audit, audit_content,
create_draft, update_draft, propose_change, search_photos, import_photo (Openverse senza chiave, Pexels e Unsplash con chiave; host in elenco;
`CMS_AI_FOTO_PROVA` per le prove), list_proposals, get_stats; pagine "AI collegate" (connessioni, chiavi, registro) e "Proposte dell'AI" (prima e dopo,
Approva, Modifica, Scarta, in gruppo). Nucleo toccato poco: `login.php` (ritorno al consenso solo con `r` di 32 esadecimali), `cms_menu_integra()` con la
chiave `conta`, `media_carica()` con `da_server` solo dalla cartella temporanea, `.htaccess` e esempi con `Authorization` e `/api/mcp` in Nginx. Fatto in
due agenti: il primo fermato a metà dal riavvio del contenitore delle 15:10 (lavoro salvato in `a83fff6`), il secondo ha riletto, corretto e finito;
controllo automatico ogni 40 minuti con `send_later` (Danilo: "non fermarti mai; se ti fermi riprendi da solo"). Manuale d'uso capitolo 41 (3
schermate), tecnico 47 (47.3 elenca cosa verificare con i client veri), `prove/prova-ai-collegate.js` 90, gruppo 46 degli attacchi (26). Prove
dell'agente sullo zip: install 38/38 radice e cartella, AI 90/90 radice, cartella e aggiornato, aggiornamento 2.31.0 -> 2.32.0 13/13 con HTML uguale,
addon tutti 84/84, ux 95/95, telefono 61/61, attacchi 488/488 nuovo e aggiornato, sito 92/92, pacchetto unico 13/13, Apache vero (mod_php) con
`/api/mcp`, `.well-known` e `Authorization`. Prove mie sullo zip unito (`$S/v10/batteria.sh`, 16:11-16:18): install 38/38 radice e cartella, AI 90/90 radice, cartella e sito aggiornato, aggiornamento 2.31.0 -> 2.32.0 13/13 con 1 foto su 20 a 1 livello, attacchi 488/488, zero errori fatali. PDF 12894 KB, zip 2523 KB. **Non provato**: Claude e ChatGPT veri (rete chiusa: documenti ufficiali
non raggiungibili, costruito sulla specifica MCP 2025-06-18 e 2025-11-25), le API vere degli archivi di foto, PHP-FPM, Nginx, un hosting vero.

Fatto: plumeCMS 2.31.0 (6 novembre, 22:48-23:19): **avvisi senza il pannello in vista** (segnalazione di Danilo dal sito di Cucina Creativa:
rispondendo a una richiesta di prenotazione, il cliente riceveva citati il pulsante "Apri nel pannello" e l'indirizzo del pannello in chiaro).
`moduli_email_avviso()` e `moduli_avviso_pannello()` (`includes/moduli.php`, impostazione `avvisi_pulsante_pannello`, **spenta di partenza anche sui
siti aggiornati**) nei cinque avvisi con il Reply-To del visitatore: form, Richiesta di prenotazione, addon Prenotazioni, Vetrina (email al negozio),
Iscrizioni agli eventi; ognuno con `function_exists` e la riserva senza pulsante. Gli avvisi solo interni (recensione, copia altrove) restano col
pulsante. Pannello: Impostazioni > Configurazione email, riquadro `#avvisi` "Gli avvisi che ricevi" con casella, anteprima in iframe sandbox
(srcdoc dal server) e "Manda un avviso di prova". Link nell'oggetto scartato: torna al cliente con "Re:". Manuale d'uso capitoli 8, 18, 25 (schermata
nuova 23-avvisi, rifatta anche 23-email), 32, 33, 35; tecnico 15.3. Prove (zip, PHP 8.3 locale per le prove nel browser, sintassi anche su PHP 8.4.27):
install 38/38 radice e cartella, kit attività 34/34, `prova-avvisi-pannello.js` 36/36 radice, cartella e sito aggiornato, attacchi 462/462 (gruppo 45
nuovo), aggiornamento 2.30.0 -> 2.31.0 13/13 con 20 foto su 20 identiche, ux pannello 159/159 su Impostazioni nei quattro aspetti, sito di plumeCMS
col pacchetto unico 93/93. PDF 12696 KB. Prima che `consegna.py` faccia il pacchetto unico serve lo zip della versione prima in `releases/cms`
(altrimenti escono due pacchetti). **Non provato**: un programma di posta vero (Gmail, Outlook) che cita l'avviso; Apache vero.

Fatto: plumeCMS 2.30.0 (6 novembre, 17:20-18:04): **infografiche grandi quanto vuoi** (segnalazione di Danilo con la schermata: un Iceberg
largo 310 px in una pagina larga 1400, "devo poterle ingrandire quanto voglio; vale per tutte"). Due cause: la scheda `.igx` ha
`max-width:700px` e il disegno `.igs-svg` 600 px; e in una colonna con "Widget allineati: centro" il widget si stringe al contenuto
(riprodotto: 246 px con il disegno a 180). Ora il primo campo di Stile delle trenta `ig_*` (`igx_controlli_testa()`) è `larghezza_ig`, misura
responsive `%`/`px`/`vw` sul contenitore del widget (selettore vuoto); con un valore `igx_larghezza_libera()` mette `igx-libera` sulla scheda e il
blocco 2.30.0 di `sito.css` toglie i due tetti (mai oltre la colonna, al centro). Senza valore niente classe e niente CSS. Il widget generico
"Infografica" (gruppo Contenuto) non ha tetti: si allarga da Avanzate, Larghezza. Manuale d'uso capitolo 8 ("Più grande", cinque passi, senza
schermata nuova), tecnico 41. Prove: `$S/v8/misura.js` 60/60 (sezione normale, Articolo, colonna centrata; 1440 e 390 px; 100%, 1000 px con
100% al telefono, 60%), sullo zip (`$S/v9/batteria.sh`): install 38/38 radice e cartella, infografiche disegnate 47/47, larghezza 60/60, attacchi 459/459, aggiornamento 2.29.1 -> 2.30.0 13/13 con HTML identico a parte il numero dei fogli e il conto alla rovescia (anche sul foglio con tutti i widget), pacchetto unico 13/13 con la hero tenuta, zero errori fatali. PDF 12639 KB.

Fatto: plumeCMS 2.29.1 (6 novembre, 15:30-15:50): **installazione senza iconv** (segnalazione di Danilo con la schermata: la 2.27.0 su
Hostcare si fermava al passo 4 con "Call to undefined function iconv()" subito dopo "amministratore admin"; l'estensione PHP iconv su quel
server non c'è). Quattro punti la chiamavano senza `function_exists`: `contenuti_slug()` (il primo a scattare, dal kit), `form.php` (nomi dei
campi, slug del form), `editor-widget-extra-e.php`; `design.php` aveva il controllo. Ora tutti passano da `cms_ascii()` (`includes/cms.php`: iconv,
altrimenti `Transliterator` di intl, altrimenti tabella delle accentate), chiamata con `function_exists('cms_ascii')` e iconv di riserva. Manuale
tecnico 2.1. Prove con `PHPOPT="-d disable_functions=iconv"` (`$S/v7/batteria.sh`, `$S/v7/fine.sh`): la 2.29.0 riproduce l'errore; la 2.29.1 installa
38/38 radice e cartella, kit attività 34/34, sito su misura 34/34, zone 58/58, strumenti SEO 71/71, attacchi 459/459; con iconv aggiornamento
2.29.0 -> 2.29.1 13/13 con 1 foto su 20 a 1 livello e JSON-LD e sitemap identici, pacchetto unico 13/13 con la hero tenuta; zero errori fatali.
Il sito rimasto a metà si ripara così (provato): file 2.29.1 sopra, cancellare `includes/config.local.php`, rifare l'installazione con lo stesso
database e lo stesso prefisso (le tabelle già fatte restano, l'amministratore del primo tentativo resta con la sua password).

Fatto: plumeCMS 2.29.0 (5 novembre, 13:10-15:10): **gli strumenti SEO**, con la 2.28.0 nella stessa consegna (richiesta di Danilo: "fai le pagine per
zona" più quattro strumenti: tabella SEO di tutto il sito con semafori e modifica in riga; link interni suggeriti nell'editor; schema Prodotto per la
Vetrina, How-to e Video dal pannello; immagini senza alt in un elenco con la correzione in posto). Due agenti in parallelo in due worktree
(`/home/user/wt-zone`, ramo `zone`; `/home/user/wt-seo`, ramo `seo-strumenti`), riletti e uniti da me con tredici file in conflitto (menu e fila delle
schede ora Sedi, Zone, Tabella SEO; `includes/seo.php` e `sito/index.php` con i nodi JSON-LD di zone e schema insieme; manuale tecnico 45 e 46;
`costruisci.py`; gruppi 43 e 44 degli attacchi; capitoli 23z, 23t, 23u delle schermate). **Tabella SEO** (`includes/seo-tabella.php`, `admin/seo-tabella.php`,
`admin/assets/seo-tabella.js`, azione `tabella_salva` di `seo-api.php`; anche il redattore, che è in `AUTH_REDATTORE_PAGINE` e vede solo quella voce del
gruppo SEO e AEO): una riga per contenuto con titolo per Google, descrizione, lunghezze, robots, immagini senza alt, semafori (titolo 30-60, rosso
oltre 70 o doppio; descrizione 70-160, rossa se manca o doppia); salva da `contenuti_salva_rapido()` (che ora accetta `seo_title`, `seo_description`,
`meta_description`, `robots`) e la risposta ricalcola tutte le righe. **Link interni suggeriti** (`includes/seo-link.php`, `seo_link_suggeriti()`:
indice per richiesta da `sito_contenuti_elenco('cerca')`, punti per termine, al massimo 5; voce `link_interni` di `seo_analisi()`, riquadro Collega con
Copia il link e, nell'editor, Inserisci nel Testo selezionato). **Schema** (`includes/seo-schema.php`, colonna `seo_schema` JSON di articles e pages via
`contenuti_schema_colonne()`, riquadro "Dati per Google in più" nella scheda, `seo_schema_applica()` nei nodi del sito; video solo https o file del
sito, miniatura e data obbligatorie, 20 passi; la Vetrina aveva già Product+Offer). **Senza alt** (`includes/media-alt.php`, tabella `media_alt` nata al
primo uso, `media_alt_applica()` in `sito_html()` sulle `<img>` con alt vuoto, zero query con `media_alt_n` a 0; Media > Senza alt con "Nelle pagine" e
"Nella libreria"). Manuale d'uso capitoli 7 e 23 (schermate 23-tabella, 23-collega, 23-schema, 07-senza-alt, rifatte da me sul sito col kit: quelle
dell'agente avevano 26 contenuti di prova), tecnico 46, `prove/prova-seo-strumenti.js` 71, gruppo 44 degli attacchi. **PDF 12638 KB: tetto alzato da 12 a
14 MB, decisione di Danilo del 5 novembre** (`MAX_KB`, `prova-consegna-unica.js`). Prove mie sullo zip (`$S/v2290.sh` e `$S/v6/*.sh`, 14:36-15:08; il
contenitore si è riavviato alle 14:40 a metà batteria: server riaccesi sui siti già installati con `$S/v6/riprendi.sh`, prove rimaste rifatte): kit
attività 34/34 radice e 44/44 cartella, sedi 58/58 radice e cartella, zone 58/58 radice, cartella e sito aggiornato, strumenti SEO 71/71 radice e
cartella, install 38/38 radice e cartella, widget nuovi 40/40, telefono 57/57, addon tutti 74/74, ux pannello 103/103 sulle pagine nuove (Tabella SEO, Media, Zone, Sedi) nei quattro aspetti (la prova completa su un sito col kit senza dati dà 404 sulle pagine che vogliono un flusso o un test: non di questa versione), attacchi 459/459 su un sito nuovo e su uno aggiornato, lanciati uno alla volta (il primo giro
in parallelo aveva 2 KO per difetti della batteria: porta 9296 presa dall'altro giro, tabella `media_alt` non ancora nata; prova corretta), aggiornamento 2.27.0 -> 2.29.0 13/13 con 1 foto su 20 a 1 livello (ricerca al telefono, rumore) e JSON-LD e sitemap di 7
indirizzi identici al byte, sito su misura 34/34, pacchetto unico 13/13 con la hero tenuta, sito di plumeCMS 91/91, zero errori fatali. Zip 2452 KB.
**Non provato**: il JSON-LD di Product, HowTo e VideoObject nel validatore di Google (rete chiusa), la Tabella SEO con migliaia di contenuti, Safari e
Firefox, lettore di schermo vero.

Fatto: plumeCMS 2.28.0 (5 novembre, 13:26-14:04, agente; nella consegna della 2.29.0): **le pagine per zona**, la seconda fase della SEO geografica
(richiesta di Danilo: "è dove la SEO locale si vince"). `includes/zone.php` (registro nel gruppo `zone` di `seo_config`, niente tabelle: `zone_crea_bozze`,
`zone_albero`, `zone_riquadri_guidati` con il segnaposto `[DA SCRIVERE]`, `zone_segnaposto_restanti`, `zone_pubblicabile`, `zone_blocco_pubblicazione`
chiamata da `editor_salva`, `contenuti_salva`, `contenuti_stato_massa`, `editor-api.php` risponde 409; `zone_jsonld_servizio`: Service, `areaServed`,
`provider` = la LocalBusiness della sede o l'Organizzazione, `mainEntity`, briciole Home > servizio > zona; `ZONE_MAX` 200, `ZONE_GIRO_MAX` 30),
`admin/zone.php` (solo amministratore; il redattore scrive e pubblica le bozze con la stessa regola), widget `zone` "Altre zone"
(`includes/editor-widget-zone.php`, `sito/assets/zone.css`, gruppo Dal sito; **112 widget**), `sito-dati.php`: l'anteprima da amministratore mostra una
bozza mai pubblicata. Le bozze nascono con l'apertura, tre riquadri Testo da scrivere a mano e la pubblicazione bloccata da ogni strada finché un
segnaposto resta, anche per l'amministratore: niente pagine vuote tutte uguali. Senza pagine per zona il sito esce identico al byte. Manuale d'uso
capitolo 23 (sezione "Le pagine per zona", schermate 23-zone-modulo, -elenco, -editor), tecnico 45, `prove/prova-zone.js` 58, `prove/zone-cli.php`,
gruppo 43 degli attacchi, sito (novità, riga nel blocco SEO, 112 widget). Il commit dell'agente aveva l'identità git del sito di prova
(`plumecms@localhost`): rifatto con `--reset-author`.

Fatto: plumeCMS 2.27.0 (5 novembre, 9:58-11:15): **le sedi e la SEO geografica** (richiesta di Danilo: "Come gestiamo la SEO geografica?
Voglio implementare anche questa parte"; decisioni sue: più sedi fin dall'inizio, "così lo apriamo ad attività multi sede"; tipo di attività
dall'elenco e, se manca, scritto a mano con l'iniziale maiuscola; le pagine per zona restano per una versione loro, con le bozze guidate).
Agente nella worktree `/home/user/wt-sedi`, ramo `sedi`, riletto e riprovato da me. `includes/sedi.php` (dati nel gruppo `sedi` di
`seo_config`, niente tabelle: `sedi_tutte/salva/valida/normalizza`, `sedi_jsonld*`, `sedi_crea_pagina`, `sedi_geocodifica`, `sedi_da_su_misura`),
`includes/sedi-tipi.php` (48 tipi con la categoria di schema.org, `altro` + `tipo_testo` con `mb_strtoupper` sul primo carattere; verso Google
un tipo scritto a mano è `LocalBusiness`), `admin/sedi.php` (pagina sua, non la decima scheda di seo.php; solo admin; "Cerca sulla mappa" dal
server via `seo-api.php` azione `sedi_cerca`: Nominatim di OpenStreetMap con `seo_http` e il controllo degli host come i webhook,
`CMS_NOMINATIM_URL` e `CMS_NOMINATIM_PROVA` nel config per le prove con `prove/nominatim-finto.php`), `admin/assets/sedi.js` (mini mappa 3x3 di
tessere OSM senza librerie, clic sposta il segnaposto, + e -), JSON-LD: `location` dell'Organizzazione con una LocalBusiness o sottotipo per
sede (`@id`, indirizzo a campi, geo, orari, prezzo, areaServed City/AdministrativeArea, hasMap, sameAs, url, parentOrganization), `mainEntity`
nella pagina della sede, `areaServed` dei servizi dall'unione delle zone, `%citta%` nei titoli; pagina della sede vera dell'editor (apertura,
Dati dell'attività, Mappa, Orari, Testo, Barra contatti "dalla sede"); widget `sedi` e `dati_attivita` (`includes/editor-widget-sedi.php`,
`sito/assets/sedi.css`, gruppo "Dal sito"; 111 widget); Mappa, Orari e Barra contatti con la tendina "Dati dalla sede" (`'accetta'`); sito su
misura: la città diventa la sede `su-misura` principale e la Mappa dei Contatti legge da lì. Senza sedi il sito esce identico al byte (criterio
di accettazione, provato). Manuale d'uso capitolo 23 (sezione "Le sedi e la SEO geografica", schermate 23-sedi-*: la mini mappa è disegnata con
TESSERE FINTE perché la rete della sessione non raggiunge OpenStreetMap, `TESSERE_FINTE=1` nello script), tecnico 44 (nuovo) e 9, 16, 29,
`prove/prova-sedi.js` 58, gruppo 42 degli attacchi (13), sito (novità senza nomi di terzi, riga nel blocco SEO, 111 widget). Prove mie
(`$S/v2270.sh`, 11:05-11:12, sullo zip): kit attività 34/34 radice e 44/44 cartella, sedi 58/58 radice e cartella, install 38/38 radice e
cartella, widget nuovi 40/40, telefono 55/55, addon tutti 74/74, attacchi 433/433 su un sito nuovo e su uno aggiornato, aggiornamento 2.26.0 ->
2.27.0 13/13 con 0 foto diverse su 20 e JSON-LD e sitemap di 7 indirizzi identici al byte, sito su misura 34/34 con la sede "Sede di Bologna"
(Restaurant nel JSON-LD dei Contatti), pacchetto unico 13/13 con la hero tenuta, sito di plumeCMS 89/89, zero errori fatali. Zip 2395 KB,
**PDF 12191 KB su 12288: è l'ultima versione che ci sta; la prossima con una schermata nuova lo supera e si chiede a Danilo prima**.
**Non provato**: Nominatim e le tessere di OpenStreetMap veri (rete chiusa), il JSON-LD nel validatore di Google, `prova-ux-pannello.js`
sulla pagina Sedi, un clic sulla mini mappa da tastiera (le coordinate si scrivono nei campi).

Fatto: plumeCMS 2.26.0 (5 novembre, 9:13-9:40): **Barre a confronto**, la sedicesima infografica disegnata (richiesta di Danilo: portare nel
nucleo il widget `tp_barre` del modulo del sito TascaPiena, `migrazione-plumecms/pacchetto/modulo/tascapiena/widget-infografiche.php` nel
repository `danilofaillii/TascaPiena`; travaso registrato in `second-brain/_ponti.md`). Copiata com'è in `includes/editor-infografiche.php`
(`igs_confronto()`, definizione in `igs_definizioni()`, `IGS_TIPI`): il nome proposto `ig_barre` era già "Barre di avanzamento" (una delle
quattordici in HTML di `editor-widget.php`), quindi l'id è **`ig_confronto`**. 109 widget, 30 infografiche. Per TascaPiena: file del modulo
nuovo (`$S/tp/widget-infografiche.php`, consegnato a Danilo) che con un nucleo 2.26.0 rinomina una volta i widget `tp_barre` salvati in
`ig_confronto` (REPLACE su `struttura` e `struttura_bozza` di pages, articles e modelli, impostazione `tp_barre_rinominato`) e non registra
più `tp_barre`; provato su un sito 2.25.1 aggiornato (la prima richiesta dopo il cambio esce senza il widget, dalla seconda è `ig_confronto`).
Manuale d'uso capitolo 8 (tabella e schermata 08-infografiche con le sedici: `tools/manuale-uso-schermate.js` aveva 15 scritto nel ciclo),
tecnico 41 e 9.7, `prova-infografiche-15.js` 47 (era 44), gruppo 32 degli attacchi a 16, sito (novità, 109 widget, 30 infografiche,
controllo 2.26.0). Prove (`$S/v2260.sh`, 9:25-9:33): install 38/38 radice e cartella dallo zip, infografiche 47/47 radice e cartella (dallo zip) e 47/47 dal repository con la schermata, telefono 54/54, addon tutti 74/74 (sul sito aggiornato col kit: su un sito senza kit la prova cerca `/servizi/` e dà 73/74, non è un difetto), attacchi 420/420 su un sito nuovo e su uno aggiornato (gruppo 32 con le sedici), aggiornamento 2.25.1 -> 2.26.0 13/13 con 1 foto su 20 a 1 livello (ricerca al telefono, rumore) e le quindici di prima intatte, pacchetto unico 13/13 con la hero tenuta, sito di plumeCMS 88/88, modulo di TascaPiena rinominato 1 pagina su 1, zero errori fatali. Zip 2360 KB, PDF 12032 KB (tetto 12288).

Fatto: plumeCMS 2.25.1 (4-5 novembre): **ripristino sicuro della copia** (segnalazione di Danilo del 4 novembre: la copia di un sito
rimessa su un altro dominio e un altro database ha lasciato il sito senza tabelle, "Table ... users doesn't exist" a tutti, con i percorsi del
server a schermo; lui lo ha rimesso in piedi da solo). Causa dimostrata: `copia_ripristina_db()` faceva DROP e poi CREATE tabella per
tabella, e una copia scritta da MySQL 8 porta `COLLATE=utf8mb4_0900_ai_ci` che MariaDB 10.6 e MySQL 5.7 rifiutano (1273): tabella cancellata e
non ricreata, `save_setting('sito_url')` in eccezione, pannello morto perché `auth.php` accendeva `display_errors`. Ora (catena di agenti
`Workflow`: causa, verifica, correzione, tre giri di revisione, worktree `/home/user/wt-ripristino`, ramo `ripristino-sicuro`, riletto e
riprovato da me): tabelle di appoggio `rip<6hex>_<prefisso><tabella>`, parcheggio `vec<6hex>_`, **una sola RENAME TABLE** a più coppie,
`GET_LOCK plume_ripristino_<md5(DB_NAME|DB_PREFIX)>`, marcatore `aggiornamenti/copie/.ripristino-in-corso.json` a coppie [marchio, tabella] con il
prefisso, collazioni e set di caratteri sostituiti con i più vicini (`copia_collazione_vicina()`), INSERT solo letterali, CREATE senza
vincoli o rimandi (REFERENCES, UNION=, TABLESPACE...), **niente istruzioni impilate** (`agg_split_sql()` con apici semplici, doppi e inversi;
`db()` e l'installatore con `MULTI_STATEMENTS` spento: il revisore del giro 2 aveva trovato che una copia confezionata eseguiva un secondo
comando), registro su file `aggiornamenti/copie/ripristino-<data>-<copia>.log` uno per tentativo, `includes/soccorso.php` (pagina 503 del
pannello senza users o settings; i dati del database solo con `aggiornamenti/soccorso.txt` creato dal proprietario, valido 24 ore, mai
l'utente), `includes/errori.php` (eccezioni non gestite: pagina sobria nel pannello con file:riga relativi, 503 "Torno subito" nel sito;
`display_errors` spento anche nel pannello; `CMS_DEBUG` nel config rimette tutto a video), snapshot degli Aggiornamenti sullo stesso motore e
**solo con le tabelle del prefisso**, `agg_colonne_generate()` corretta (`DEFAULT_GENERATED` non è generata: created_at e updated_at si
perdevano nelle copie fatte su MySQL 8), `COPIA_INSERT_MAX` a 1 MB meno 1 KB. Manuale d'uso capitolo 29 (schermata 27-soccorso), tecnico
6.1, 19.4, 19.7-19.9, 22-25. Prove (batteria mia sullo zip, 5 novembre 8:43-9:07, `$S/v2251.sh` e `$S/v1/stream*.sh`): install 38/38 radice e cartella, ripristino sicuro 114/114 su sei siti (A, C, B2 stesso database, D, MariaDB 10.6, MySQL 5.7; il registro su MariaDB dice le 17 collazioni adattate), copia pulita 24/24, attacchi alla copia 36/36, copia 30/30, copia altrove 91/91, tag 57/57 e attacchi 25/25, test 196/196 e attacchi 82/82 radice e cartella, automazioni 96/96, passo da modello 57/57, telefono 56/56, scorri 601/601, aggiornamento 2.25.0 -> 2.25.1 13/13 con 0 foto diverse su 20 (rifatto: 1 foto a 1 livello), addon tutti 74/74, contatti 94/94, segmenti 179/179, attacchi 420/420 su un sito nuovo e su uno aggiornato, pacchetto unico 13/13 con la hero tenuta, sito di plumeCMS 87/87, zero errori fatali nei log. Zip 2359 KB, PDF 12024 KB (tetto 12288: margine 264 KB, la prossima versione con schermate nuove lo supera: chiedere a Danilo). Trappola pagata qui: il filtro dell'altra installazione messo dentro `agg_dump_db()` rompeva `prova-copia-pulita.js` (che con quella funzione simula una copia vecchia): il filtro sta in `agg_crea_snapshot()`, con il parametro `$solo`.
Il contenitore della sessione si è riavviato una volta (23:22) e il limite settimanale ha fermato la catena alle 3 (ripresa alle 6:30 col
"Riprova" di Danilo). Docker: `cmsdb` (MySQL 8.0.46, 3308), `mariadbprova` (MariaDB 10.6, 3309), `mysql57prova` (MySQL 5.7, 3310).
**Non provato**: hosting vero (Aruba, cPanel), phpMyAdmin vero, Apache con il CMS intero, CMS_DEBUG su un server vero.

Fatto: plumeCMS 2.25.0 (4 novembre): il widget **Scorri di lato** (richiesta di Danilo: "come il sito Apple", pagine che scorrono di
lato quando si arriva al widget, poi di nuovo in verticale; cinque proposte `https://claude.ai/artifact/2EErn1pJPESzSKTJm9EQZd`, "mi piacciono
tutti": cinque disposizioni Pellicola, Carte, Titolo fermo, Linea del tempo, Profondità; agente nella worktree `/home/user/wt-scorri`, ramo
`scorri-di-lato`, riletto e riprovato da me). Id `scorri_lato`, `includes/editor-widget-scorri.php`, `sito/assets/scorri.css|js` (classi `sdl-*`),
pagine a campi (da 2 a 12; niente sezioni salvate nelle pagine dell'editor, manuale tecnico 43.1), elenco ripetibile con `max_voci`, frecce
Sposta su e giù e campi con condizione (vale per tutti i widget), meno movimento e senza JavaScript con le pagine una sotto l'altra, tela con le
pagine in fila. 108 widget. Corretto dall'agente anche `tools/sicurezza-prova.js` gruppo 14 (cartella due volte nei siti in cartella). Prove:
install 38/38 radice e cartella, scorri 601/601 radice e cartella, tag 57/57, test 196/196 e attacchi 82/82 radice e cartella, automazioni
96/96, passo da modello 57/57, telefono 56/56, aggiornamento 2.24.0 -> 2.25.0 13/13 con 0 foto diverse su 20, addon tutti 74/74, contatti
94/94, segmenti 179/179, attacchi 420/420 (gruppo 26b), pacchetto unico 13/13 con la hero tenuta, sito di plumeCMS 86/86. Zip 2324 KB, PDF
11900 KB: Danilo vuole il PDF così com'è (4 novembre); quando supererà i 12 MB si chiede a lui prima di consegnare. Le altre schermate del
manuale non mostrano ancora le frecce nuove degli elenchi dell'editor.
**4 novembre**: Danilo ha applicato per errore a danilofailli.it il pacchetto unico della 2.24.0 (con il sito di plumeCMS): menu cambiato.
Rimedio dato: snapshot delle 07:07 "plumeCMS 2.24.0 e il sito di plumeCMS", poi solo `plumecms-<v>-aggiornamento.zip`. danilofailli.it dal 1
novembre è plumeCMS senza moduli e prende gli zip di aggiornamento del prodotto, **mai il pacchetto unico**.

Fatto: plumeCMS 2.24.0 (3-4 novembre): **test a pagine e passi del test a carte con l'anteprima** (richiesta di Danilo; scelta B + D fra
cinque proposte, prototipo `https://claude.ai/artifact/EKQT5RjxR5WuSd4xzN7nD7`; agente nella worktree `/home/user/wt-test-pagine`, ramo
`test-pagine`, riletto e riprovato da me). Modo `una|pagine|tutte` e pagine `[{titolo, domande}]` in `dati`, normalizzati in `test_normalizza()`;
i test vecchi senza modo restano "Una per pagina", identici al byte e alla foto. Sito pagina per pagina con JavaScript, senza tutto in una
pagina con i titoli. Pannello: in tutti e cinque i passi e per i tre tipi carte compatte che si aprono in una finestra, telefono
dell'anteprima a destra (sotto 900 px pulsante "Anteprima" a schermo intero); nel passo 2 la lavagna con le colonne-pagine e il trascinamento,
tendina "Pagina" e "Sposta prima/dopo" senza mouse. Manuale d'uso capitolo 40 riscritto, tecnico 42.2. Prove: install 38/38 radice e
cartella, tag 57/57 e attacchi 25/25, test 196/196 e attacchi del test 82/82 radice e cartella, automazioni 96/96, passo da modello 57/57,
telefono 56/56, aggiornamento 2.23.0 -> 2.24.0 13/13 con 0 foto diverse su 20, addon tutti 74/74, contatti 94/94, segmenti 179/179,
attacchi 411/411, pacchetto unico 13/13 con la hero tenuta, sito di plumeCMS 85/85 (la prova vuole il server con il limite alzato: il
pacchetto del sito pesa 17,6 MB). Zip 2309 KB, PDF 11663 KB (tetto 12 MB: margine di 600 KB). Non provato: trascinamento col dito su un
telefono vero, Safari e Firefox, lettore di schermo vero.

Fatto: plumeCMS 2.23.0 (3 novembre): i **tag dei contatti** e i test più completi (richiesta di Danilo; agente in worktree, ramo `tag-test`,
riletto e riprovato da me). Tag in `includes/newsletter-tag.php` (tabelle `newsletter_tag`, `newsletter_contatti_tag`, `newsletter_tag_attese`,
colonna `moduli.tag`, nate al primo uso), pagina `admin/newsletter-tag.php`, scheda del contatto, azioni di gruppo e filtro dei Contatti,
segmenti (ha / non ha), automazioni (innesco "Riceve un tag", azioni Aggiungi e Togli tag), form (tag a chi compila, con la doppia conferma
alla conferma), importa ed esporta. Addon Test: catalogo di 25 domande sulla persona (`addon/test/includes/catalogo-persona.php`, settore
con le voci ATECO), scelte per ogni test, obbligatorie o facoltative, poste alla fine; risultato breve a schermo e completo per email
(firma della chiave con le risposte sulla persona, `test_chiave_email()`); spunta newsletter con la lista scelta nel pannello; le risposte
sulla persona diventano tag **solo** per chi si iscrive alla newsletter (chi lascia solo l'email riceve il risultato e basta: niente contatto,
niente tag); statistiche per gruppi (colonna `test_risultati.persona`). Prove: install 38/38 radice e cartella, test 141/141 e attacchi del
test 71/71 radice e cartella, tag 57/57 e attacchi ai tag 25/25 radice e cartella (`prova-tag.js` su un sito appena installato, prima di
`prova-test.js`), automazioni 96/96, passo da modello 57/57, telefono 56/56, aggiornamento 2.22.0 -> 2.23.0 13/13 con 0 foto diverse su 20,
addon tutti 74/74, segmenti 179/179, contatti 94/94 (sito aggiornato e seminato), attacchi 411/411, pacchetto unico 13/13 con la hero tenuta.
Zip 2287 KB, PDF 11411 KB.

Fatto: plumeCMS 2.22.0 (3 novembre): addon **Test e questionari** (`cms/addon/test/`, richiesta di Danilo: un motore per i test come
quello del burnout; scelte sue: addon, risposte anonime, una sola versione; agente in worktree, ramo `addon-test`, riletto e riprovato da me).
Tre tipi (punteggio, aree con il grafico, profili), scala, scelta, sì/no, cursore, invertite, pesi, condizionali, fasce in percentuale,
regole E/O, simulatore, statistiche, CSV, tre modelli, email facoltativa con consenso separato e lista, innesco "Completa un test" con il
filtro sul risultato, Riquadro in evidenza verso un test. Indirizzo `/fai-il-test/<nome>/` (`TEST_PERCORSO`): `/test/` è chiuso dal
`.htaccess` di ogni sito. L'invio del test non usa il captcha (funziona senza JavaScript): codice del modulo firmato, 3 secondi minimi,
campo esca, Origin, 20 invii l'ora per impronta HMAC dell'IP. Classi pubbliche `tq-*` (`.test-*` sono di `sito.css`). Manuale d'uso
capitolo 40 (schermate dalle prove, non da `manuale-uso-schermate.js`), tecnico 42, `docs-sviluppo/addon/test.md`. Prove: test 102/102 e
attacchi del test 54/54 in radice e cartella, automazioni 96/96, passo da modello 57/57, addon tutti 74/74 (nove addon, su un sito con il
kit: `/servizi/`), telefono 55/55, install 38/38 radice e cartella, aggiornamento 2.21.0 -> 2.22.0 13/13 con 20 foto uguali, attacchi
411/411, pacchetto unico 13/13 con la hero tenuta. Zip 2257 KB, PDF 11296 KB.

Fatto: plumeCMS 2.21.0 (3 novembre): l'allineamento di ogni parte di ogni widget (richiesta di Danilo: nel Titolo il testo sotto restava a
sinistra, largo 620 px, con occhiello e titolo al centro; "vale per tutti i widget"). `editor_allineamenti_parti()` mette un Allineamento
(`'parte' => true`) dopo ogni Tipografia con selettore (120 parti), `editor_css_allinea_parte()` (text-align, margini, justify-content,
radice ripetuta tre volte), `allineamento_contenuto` nei 37 widget senza allineamento, l'allineamento di tutto il widget vale per le parti
(`editor_css_elemento()`, radice due volte), manuale tecnico 9.6b. **Trappola**: con l'allineamento che il widget aveva già, le parti in
linea (occhiello) non diventano blocco: farlo cambiava l'altezza delle righe (home e Contatti 32 px più basse). Unico cambio voluto sulle
pagine già fatte: nell'Invito all'azione e nel riquadro del test (allineamento di partenza al centro) il testo sotto ora è centrato.
Prove: `prova-allinea.js` 7/7 a 1280 e 390 (ogni parte a destra, centro, sinistra, giustificata, e tutto il widget), install 38/38 radice e
cartella, telefono 53/53, aggiornamento 2.20.0 -> 2.21.0 13/13 con 20 foto uguali, confronto widget per widget (tolto il movimento: contatore,
slider, caroselli, modulo), attacchi 411/411, pacchetto unico 13/13 con la hero tenuta. Zip 2190 KB, PDF 10829 KB.

Fatto: plumeCMS 2.20.0 (3 novembre): tolto l'import da WordPress (regola sopra). Via `includes/importa-wp*.php`, `includes/ponte-wp/`,
`admin/importa-wordpress.php`, la voce del menu, `sito_nascosti_import()`, le prove (`prova-importa-wp.js`, `prova-ponte.js`, il WordPress
di prova), i gruppi di attacchi 19 e 41, il capitolo 31 del manuale d'uso (gli addon ora 31-39) e il 26 del tecnico (numerazione con il
buco: i rimandi del codice ai capitoli dopo restano giusti), la caratteristica del sito (al suo posto "Social ogni mattina", `social.webp`),
la domanda frequente, le novità 2.19.x. `nl_aut_ip_interno()` ha le sue reti interne (prima le prendeva dall'import). L'aggiornamento
cancella i file (`TOLTI`) e la dashboard cancella una volta impostazioni `importa_wp_*` e tabella `importa_wp_voci`. Prove: install 38/38 radice e
cartella, pannello senza WordPress (cron) 13/13 nuovo e aggiornato (la voce 2.0.3 del CHANGELOG diceva "(WordPress)": tolto), telefono
53/53, aggiornamento 2.19.1 -> 2.20.0 13/13 con 20 foto uguali e un import lasciato a metà (dopo: 0 impostazioni, 0 tabelle, 0 file,
pagina 404), attacchi 411/411, reti interne dei webhook 8/8, pacchetto unico 13/13 con la hero cambiata a mano che resta. Zip 2187 KB,
PDF 10827 KB.

Fatto (poi tolto nella 2.20.0): plumeCMS 2.19.1 (3 novembre): l'import regge gli errori di WordPress (il primo sito vero, arketypos.it su Aruba: collegamento con
il ponte riuscito, poi 500). Ponte 1.0.1: risposta in `try` con `register_shutdown_function`, `WP_SANDBOX_SCRAPING` per far tacere il
gestore degli errori fatali di WordPress (il filtro `wp_should_handle_php_error` non vale per i fatali), ultimo errore nella pagina del
plugin, filtri di `rest_post_dispatch` saltati dopo un errore lì (`plume_ponte_senza_filtri`). Il motivo vero su arketypos.it: un'immagine
(id 32) con larghezza e altezza testo vuoto, `string * float` in `wp-includes/media.php` quando la REST calcola `media_details`, anche
nella REST pubblica: l'analisi ora rilegge la pagina dei media senza `media_details`. Plugin 1.0.1 dato a Danilo anche da solo
(`releases/ponte/`, fuori dal repository). Prove: install 38/38 radice e cartella, ponte 57/57 radice e cartella (guasti finti
`plume_prova_guasto`: eccezione, fatale, media), import 75/75, aggiornamento 2.19.0 -> 2.19.1 13/13 con 20 foto uguali, attacchi 434/434,
sito 82/82, pacchetto unico 13/13 con la hero cambiata a mano che resta. Zip 2240 KB, PDF 11087 KB.

Fatto (poi tolto nella 2.20.0): plumeCMS 2.19.0 (2 novembre): il plugin Ponte per l'import da WordPress (richiesta di Danilo: arketypos.it su Aruba dava 401
con la password per le applicazioni anche con le righe nel `.htaccess`). `includes/ponte-wp/plumecms-ponte.php` (plugin WordPress, sola
lettura, POST a `/?plume_ponte=1` firmata HMAC nel corpo, codice `PLUME1-` di 48 ore, blocco dopo 20 firme sbagliate), zip da
`importa-wordpress.php?scarica=ponte`, scelta "Con il plugin Ponte", `importa_wp_ponte()` e `importa_wp_collega_ponte()`, manuale tecnico
26.6. **Attenzione**: WordPress 6.6 risponde `rest_not_logged_in` sia con utente o password sbagliati sia con le credenziali tolte dal
server: da fuori non si distinguono (la prova fatta su arketypos.it con credenziali inventate non dimostrava niente). Ponte non ancora
provato su un hosting vero; il ponte non porta la grafica di Elementor (legge quello che legge l'import). Prove: install 38/38 radice e
cartella, ponte 49/49 radice e cartella (WordPress vero con `WP_TOGLI_AUTH=1` in `router-wp.php`), import con la password 75/75 in
cartella (senza la REST chiusa), telefono 54/54, aggiornamento 2.18.0 -> 2.19.0 13/13 con 20 foto uguali, attacchi 434/434 (gruppo 41),
pacchetto unico 13/13 su un 2.18.0 nuovo e su un 2.18.0 con la home già scritta da un pacchetto: la hero cambiata a mano resta. Le prove
del pacchetto unico contavano `pagine/home.json` senza il `sito/` davanti: corrette. Zip 2238 KB, PDF 11085 KB.

Fatto: plumeCMS 2.18.0 (2 novembre): quattro richieste di Danilo. (1) Il passo Email delle automazioni RICHIAMA il modello (agente, ramo
`passo-modello`): `editor:"modello"` e `modello:<id>` restano nel nodo, `nl_passo_modello()` compone dal modello a ogni invio, oggetto e
anteprima vuoti dal modello (colonna nuova `newsletter_modelli.anteprima`), "Usato in" e conferme in Modelli, passo fermo con registro e
avviso in dashboard se il modello manca, Stacca dal modello, modelli in codice HTML dal pannello, gruppo di attacchi 40. Formato del nodo nel
manuale tecnico. Corretto da me `nl_email_quando()`: dentro l'ora scelta l'email parte subito ("attesa 7 giorni, alle 8" dava 8 giorni).
(2) Funzionalità del sito a 10 caratteristiche (regola sopra). (3) La hero della home resta: `tieni_apertura` in `sito_importa_pagina()`
(solo pagine già scritte da un pacchetto, `sito_pagina_da_pacchetto()`), `costruisci.py --senza-home` per i siti sotto la 2.18.0 (il pacchetto
lo applica il motore vecchio, `sito.php` già caricato): la consegna 2.18.0 è senza home, dalla 2.19.0 la home torna con la hero tenuta.
(4) Menu del pannello più leggibile (`admin.css`, blocco 2.18.0, solo variabili degli aspetti). Prove: install 38/38 radice e cartella,
passo da modello 57/57, automazioni 96/96, campagne 100/100, telefono 54/54, aggiornamento 2.17.1 -> 2.18.0 13/13 con 20 foto uguali e i
passi copiati con la 2.17.1 uguali al byte (9 impronte, colonna `passi` identica), flussi di prima (2.14.0 -> 2.18.0) 18/18, attacchi
430/430, pacchetto unico 13/13 (il controllo delle pagine accetta 6 senza home), hero tenuta (`$S/hh.sh`). Zip 2228 KB, PDF 10976 KB.
Le schermate del manuale fuori dal capitolo delle automazioni hanno ancora il menu di prima.

Fatto: plumeCMS 2.17.1 (2 novembre): segnalazione di Danilo, "devo poter scegliere l'email da inserire in un passaggio dai modelli".
La scelta c'era ma stava dentro "Editor a blocchi" e mostrava solo i modelli attivi a blocchi. Ora il Contenuto del passo Email ha tre
scelte (Testo semplice, Editor a blocchi, Da un modello) con tutti i modelli tranne `optin`, anche in codice HTML e non attivi (segnati);
al salvataggio il modello si copia (`design` o `html`, editor `blocchi` o `html`), con l'oggetto se vuoto. Due difetti trovati dalle prove:
`nl_email_extra()` azzerava `html` quando il grafo si rilegge (l'email usciva in testo semplice) e `nl_email_campagna()` carica
`newsletter-campagne.php` per `nl_camp_html()`. Prove: install 38/38, automazioni 96/96, flussi di prima (sito 2.14.0 -> 2.17.1) 18/18
(la prova vuole flussi seminati su un sito prima della 2.15.0), aggiornamento 2.17.0 -> 2.17.1 13/13 con 20 foto uguali, attacchi 422/422,
pacchetto unico 13/13. Schermate del capitolo 19p rifatte. Due giri caduti per MySQL delle prove ripartito: aspettare `SELECT 1`.

Fatto: plumeCMS 2.17.0 (2 novembre): quindici aperture nuove, ventisei in tutto (richiesta di Danilo, tutte e 15 dalle tavole approvate;
agente, ramo `aperture-15`): `includes/editor-hero-c.php|d.php`, `sito/assets/hero-c.css|d.css`, `hero-c.js` (solo video e prima e dopo,
caricato con il `'segno'` di `editor_asset_pagina()`), campi in più con `'condizione'`, tendina con `'accetta'`, video nei Media
(`media_carica_video()`, `uploads/video/AAAA/MM/`, campo `video` dell'editor, `editor_video_locale()`). Ritocchi chiesti da Danilo: Orizzonte
più visibile, Trittico "Installazione 5 min" (campi Numero grande); Faro più luminoso (io). Corretto da me: il Titolo traforato scriveva la
foto in `url()` senza la cartella (`editor_hero_con_cartella()`). Gruppo di attacchi 39. Prove: install 38/38 radice e cartella, aperture
364/364 con e senza foto e in cartella, campi nuovi 46/46 (il video va in `uploads/video/.../prova.mp4`, come dal pannello, e `VIDEO=` a
`pagina-hero.php`), pulsanti 1570/1570 senza tema, Cosmo e Aria (su un sito col kit: le pagine puntano a `/servizi/`), aggiornamento 2.16.1 ->
2.17.0 13/13 con 20 foto del sito e 22 delle undici aperture identiche, attacchi 422/422, addon 70/70, pacchetto unico 13/13. Foglio delle 26
in `sito-plumecms/foglio-aperture.py` (tre colonne). Zip 2218 KB, PDF 10910 KB. Aperto: Aggiornamenti a 768 px scorre di lato con un
pacchetto applicato (da vedere se c'era già).

Fatto: plumeCMS 2.16.1 (2 novembre): limite di caricamento di almeno 8 MB fra i requisiti (scelta A di Danilo): avviso nell'installatore
(`inst_limite_caricamento()`, non blocca), riga NO in Aggiornamenti (`agg_limite_caricamento()` in `agg_controlli()`), riga in Controlla il
server, INSTALLA, README, manuale d'uso e tecnico, "Cosa serve" del sito, `prova-install.js` con il controllo (38). Il motore dei pacchetti
è cambiato solo dentro: `consegna.py --uno`. Prove: install 38/38 radice e cartella con il limite a 2 MB, controlla il server 21/21,
aggiornamento 2.16.0 -> 2.16.1 13/13 (1 foto su 20 a 1 livello), conteggi uguali, attacchi 412/412, pacchetto unico 13/13. Il primo giro
è caduto per MySQL delle prove spento (Docker): si riaccende con dockerd e `docker start cmsdb`, e al riavvio MySQL ci mette minuti.

Fatto: plumeCMS 2.16.0 (2 novembre): fase 9 del piano Brevo, l'ultima: form a cinque passi e pagine pubbliche (agente, ramo
`fase9-form-brevo`: `admin/form.php` riscritto, `includes/form-brevo.php`, `includes/newsletter-consenso.php`, `admin/newsletter-consenso.php`
(voce Pagine e consenso), `admin/assets/form-campi.js`, `sito/assets/modulo-esterno.css`; pagina ospitata `/modulo/<slug>/`, l'unica con
`frame-ancestors *`; QR con `sicurezza_qr_svg()` letto da `prove/qr-decodifica.py`; gruppi di consenso spenti di partenza, attributo di sistema
TRACCIAMENTO; tabelle `newsletter_gruppi_consenso|contatti_gruppi|pagine_uscita`, colonne nuove in `moduli`, `newsletter_campagne`,
`newsletter_conferme`). Gruppo di attacchi 38. Corretto da me: Statistiche senza tabelle vuote (al telefono scorreva di lato su un sito senza
automazioni). Prove: install 37/37 radice e cartella, form 90/90 radice, cartella e aggiornato, form di prima 25/25 (HTML ed email al byte),
aggiornamento 2.15.0 -> 2.16.0 13/13 con 20 foto uguali, campagne vecchie al byte 15/15, automazioni 89/89 x3, campagne 100/100 (la prova
ora conta solo le campagne senza nome nuove: `contatti-cli.php semina` ne mette due vecchie), contatti, editor, A/B, report, segmenti, form-avviso
13/13, omaggio 27/27, email di conferma 44/44, newsletter 37/37, addon 70/70, attacchi 412/412, telefono 54/54, pacchetto unico 13/13.
Zip 2193 KB, PDF 10837 KB. Con la 2.16.0 il piano in nove fasi è finito.

Fatto: plumeCMS 2.15.0 (2 novembre): fase 8 del piano Brevo, le automazioni (agente, ramo `fase8-automazioni-brevo`:
`includes/newsletter-automazioni.php` nuovo, `newsletter-flussi.php` e la tela riscritti; inneschi, azioni con webhook firmato solo https
e mai verso indirizzi interni, regole, statistiche per passo, Attività e registro; tabelle `newsletter_flussi_registro|numeri`, colonne
`newsletter_flussi.stato|inneschi|tag|rientro|rientro_attesa|uscita` e `newsletter_corsi.giro`; un flusso spento diventa Inattiva). Gruppo
di attacchi 37. Prove: install 37/37 radice e cartella, automazioni 89/89 radice, cartella e aggiornato (4872 contatti: l'innesco degli
inattivi ne fa entrare 200 a giro, la prova gira fino a 60 volte), flussi di prima in corso 18/18 (su un sito loro: con le campagne vecchie
sullo stesso sito le email dei flussi finiscono nella posta dell'altra prova), campagne vecchie al byte 15/15, aggiornamento 2.14.0 -> 2.15.0
13/13 con 20 foto uguali, contatti 94/94, campagne 100/100, editor email 107/107, A/B 65/65, report 72/72, segmenti 179/179, newsletter 37/37,
addon 70/70, attacchi 389/389, pacchetto unico su un sito 2.14.0 13/13. Lo zip del CMS si costruisce prima di `consegna.py`
(`cms-pacchetto.py --aggiornamento` in testa a `$S/v2150.sh`). La prova degli attacchi delle formule ora usa indirizzi nuovi a ogni giro
(quelli cancellati restano nell'impronta e l'importazione li scarta). Zip 2151 KB, PDF 10463 KB.

Fatto: plumeCMS 2.14.0 (2 novembre): fase 7 del piano Brevo, report e statistiche (agente, ramo `fase7-report-brevo`:
`includes/newsletter-report.php`, `admin/newsletter-report.php`, `assets/css/report.css`, statistiche riscritte, colonne `newsletter_eventi.volte`
e `ultimo`, evento `soft`, orario migliore con `newsletter_campagne.orario_migliore|orario_ora`, gruppo di attacchi 36). Tassi sulle consegnate.
Prove: install 37/37 radice e cartella, report 72/72 nuovo e aggiornato (`prova-report.js` vuole il server finto con `rimbalzi`), contatti
94/94, campagne 100/100, editor 107/107, A/B 65/65, aggiornamento 2.13.0 -> 2.14.0 13/13 con 20 foto uguali, campagne vecchie al byte 15/15,
segmenti 179/179, newsletter 37/37, addon 70/70, attacchi 374/374, pacchetto unico su un sito 2.13.0 13/13. Zip 2123 KB, PDF 10350 KB.

Fatto: plumeCMS 2.13.0 (2 novembre): fase 6 del piano Brevo, test A/B (agente, ramo `fase6-ab-brevo`: `includes/newsletter-ab.php`,
tabella `newsletter_ab`, colonna `newsletter_coda.versione`, gruppo di attacchi 35). Corretto da me il blocco `GET_LOCK` dell'invio
(`newsletter_invia_giro()`): ora con `md5(DB_NAME|DB_PREFIX)`, prima due siti sullo stesso MySQL si fermavano a vicenda. Prove: install 37/37
radice e cartella, test A/B 65/65 nuovo e aggiornato, campagne 100/100 radice e cartella, editor email 107/107, aggiornamento 2.12.0 -> 2.13.0
13/13 con 20 foto uguali, campagne vecchie al byte 15/15, contatti 94/94 su un sito pulito (`prova-contatti-brevo.js` va lanciata prima di
`prova-ab.js`: con più di 50 contatti la riga cercata va alla seconda pagina), segmenti 179/179, newsletter 37/37, addon 70/70, attacchi
362/362, pacchetto unico su un sito 2.12.0 13/13. Zip di aggiornamento 2099 KB, PDF 10077 KB.

Fatto: plumeCMS 2.12.0 (2 novembre): fase 5 del piano Brevo (agente, ramo `fase5-editor-email`): editor delle email a blocchi
(`admin/newsletter-design.php`, `assets/newsletter-design.js|css`, `includes/newsletter-design.php` da JSON a HTML per la posta), modelli
(`admin/newsletter-modelli.php`, galleria in `includes/newsletter-modelli/*.json`), sezioni salvate e sincronizzate, icone dei social PNG in
`sito/assets/email/` (da `tools/icone-email.js`). Prove: install 37/37 radice e cartella, editor email 107/107, campagne 100/100 radice e
cartella, aggiornamento 2.11.0 -> 2.12.0 13/13 con 20 foto uguali, campagne vecchie al byte 15/15 (il seme `semina_vecchie` ora mette
nome = oggetto, come il pannello dalla 2.11.0), attacchi 353/353 (gruppo 34), pacchetto unico su un sito 2.11.0 13/13.
**Zip di aggiornamento 2088 KB, sopra i 2 MB predefiniti di PHP**: decisione chiesta a Danilo (requisito 8 MB o due file). Le prove di
aggiornamento vogliono il server con `-d upload_max_filesize=64M` (`PHPOPT` in `$S/addon-nuovo.sh`). PDF 9890 KB.

Fatto: plumeCMS 2.11.0 (2 novembre): fase 4 del piano Brevo (agente, ramo `fase4-campagne-brevo`): campagne a riepilogo
(`includes/newsletter-campagne.php`, `admin/newsletter-campagna.php` riscritta), elenco con viste e azioni, versione web
(`/newsletter-web/`), pagina per uscire con il questionario (`/newsletter-esci/`), centro preferenze (`/newsletter-preferenze/`),
indirizzo dell'azienda nel piede. Corretto da me `nl_url_evento()`: nei siti in cartella pixel e link avevano la cartella due volte.
Prove: install 37/37 radice e cartella, campagne 100/100 radice e cartella (il pixel in cartella si apre), aggiornamento 2.10.0 -> 2.11.0
13/13 con 20 foto uguali e conteggi uguali, campagne vecchie identiche al byte 15/15, contatti 94/94, segmenti 179/179, newsletter 37/37,
addon 70/70, attacchi 335/335 (gruppo 33), pacchetto unico su un sito 2.10.0 13/13. Zip di aggiornamento 2017 KB, PDF 9365 KB.

Fatto: plumeCMS 2.10.0 (2 novembre): fase 3 del piano Brevo, i segmenti (agente, ramo `fase3-segmenti-brevo`: `includes/newsletter-segmenti.php`,
`admin/newsletter-segmenti.php`, `assets/segmenti.js`, Aggiungi filtro, viste, bivi dei flussi sul motore; campagne con segmenti nella fase 4),
e le 15 infografiche disegnate (agente, ramo `infografiche-15`: `includes/editor-infografiche.php`, `sito/assets/infografiche-svg.css`, 107 widget;
su testate chiare il titolo esce nero per il contrasto). Anteprime di Aria, Bottega, Cosmo in WebP (`TOLTI` toglie i PNG): zip di aggiornamento
1986 KB. Gruppi di attacchi 31 (segmenti) e 32 (infografiche). Prove: install 37/37 radice e cartella, segmenti 179/179 nuovo e aggiornato,
infografiche 44/44, importa 85/85, contatti 94/94, aggiornamento 2.9.0 -> 2.10.0 13/13 con 20 foto uguali e conteggi uguali, newsletter 37/37,
addon 70/70, attacchi 316/316, pacchetto unico su un sito 2.9.0 13/13. `prova-sito-plumecms.js` scorre Funzionalità prima di guardare le
immagini (loading=lazy). `prova-pannello-temi.js` vuole prima il tema finto "prova". PDF 8865 KB.
Attenzione: dalla 2.10.0 le versioni hanno due cifre in mezzo; confronti di versione sempre numerici, mai come testo.

Fatto: plumeCMS 2.9.0 (2 novembre): fase 2 del piano Brevo (agente, ramo `fase2-importa-brevo`): Importa contatti in quattro passi
(`admin/newsletter-importa.php`, motore `includes/newsletter-importa.php`, XLSX senza librerie con difese DTD e zip bomba, lavoro a giri dalla
pagina e dal cron), Esporta con la finestra, lista dei test, cartella privata `uploads/contatti-<casuale>/`. Pannello e manuale senza "come
in Brevo" (decisione di Danilo; Brevo resta solo come servizio di invio). Novità del sito in elenco breve. Prove: install 37/37 radice e
cartella, importa 85/85, contatti 94/94 (nuovo e aggiornato), aggiornamento 2.8.0 -> 2.9.0 13/13 (1 foto su 20 a 1 livello), conteggi uguali,
newsletter 37/37 (su un sito aggiornato con esportazioni la pagina Contatti ha due `table.table`: la prova usa `.first()`), addon 70/70,
attacchi 283/283, pacchetto unico su un sito 2.8.0 13/13 con il sito di plumeCMS. Zip di aggiornamento 2019 KB, PDF 8528 KB.

Fatto: plumeCMS 2.8.0 (1 novembre, notte): fase 1 del piano Brevo (`docs-sviluppo/brevo-confronto.md`, richiesta di Danilo: "newsletter
e form esattamente come Brevo"; agente in worktree, ramo `fase1-contatti-brevo`). Contatti (`admin/newsletter-contatti.php`), scheda del
contatto, Attributi (sei tipi, calcolati, globali, `{{ contact.X }}`), liste in cartelle, lista nera con i motivi di Brevo, 5 soft bounce
di fila (messaggi, non tentativi), Elimina definitivamente con l'impronta. Motore `includes/newsletter-contatti.php`, sette tabelle nuove,
nessuna rinominata. Prove in `prove/prova-contatti-brevo.js` (con `MIGRATO=1` su un sito 2.7.0 seminato da `contatti-cli.php semina`).
Fasi dopo: 2.9.0 importazione, 2.10.0 segmenti, 2.11.0 campagne con disiscrizione e preferenze, 2.12.0 editor a blocchi, 2.13.0 A/B,
2.14.0 statistiche, 2.15.0 automazioni, 2.16.0 form e gruppi di consenso. Zip di aggiornamento 1988 KB: oltre la 2.8.0 supera i 2 MB.
Attenzione: `/tmp/manuale-uso-png` ha 173 PNG vecchi che `tools/manuale-uso-schermate.js` con `SOLO_CAPITOLI` ricopia (usare `TMPDIR`).

Fatto: plumeCMS 2.7.0 (1 novembre, sera): l'email di conferma dell'iscrizione modificabile in ogni parte (richiesta di Danilo; agente
in worktree): `includes/newsletter-email.php` (`nl_email_conferma()`), riquadro "Email di conferma" nella scheda del form e in Newsletter >
Impostazioni (impostazione `newsletter_conferma_email`, colonna `moduli.conferma_email`), anteprima e prova, solo admin; senza modifiche
l'email è identica al byte alla 2.6.0 (`prove/email-conferma-cli.php`). Prove: email conferma 44/44 su un sito aggiornato, install 37/37
radice e cartella, aggiornamento 2.6.0 -> 2.7.0 13/13 con le foto uguali (una a 1 livello), addon 70/70, attacchi 260/260 (gruppo 28 nuovo),
pacchetto unico su un sito 2.6.0 13/13 senza errori fatali. PDF del manuale d'uso 7989 KB: vicino al tetto di 8 MB.
Lo stesso giorno: su danilofailli.it la regola `RewriteRule ^new/?(.*)$` del suo `.htaccess` mangiava "new" di /newsletter-conferma/
(pagina 404 dopo il clic nell'email): data a Danilo la regola `^new(?:/(.*))?$`.

Fatto: plumeCMS 2.6.0 (1 novembre): controllo di UX e UI con due agenti (pannello; editor, installatore, addon, sito), scelte di
Danilo su 18 punti (tutti tranne l'editor ridotto al telefono, rimandato), regole globali in `docs-sviluppo/regole-interfaccia.md`
(copia in `second-brain/_comune/`). Titoli dei riquadri in fascia, campi a 3:1, conferme in una finestra del pannello, tabelle a schede
al telefono, Impostazioni a schede (Sito), bozze vuote nel cestino dal cron, Download con i giorni in un riquadro loro e il peso del file
controllato (`data-peso-massimo`, `pannello_invio_troppo_grande()`), avviso del logo coperto dal widget in Stile del sito,
`allow_url_fopen` in Controlla il server (su plumecms.it era spento). Sito: data delle schede e ricerca vuota cambiate apposta.
Prove: install 37/37 radice e cartella, aggiornamento 2.5.0 -> 2.6.0 13/13 (4 foto su 20 diverse, tutte volute: blog e ricerca),
pacchetto unico su un sito 2.5.0 13/13 senza errori fatali, addon 70/70, ux pannello 1234/1234, ux editor 59/59 (senza copia non
installata e pagina /addon-tutti/), telefono 50/50 a 390 e 768, bozze vuote 11/11, download limite 8/8, attacchi 250/250 (senza
FINTO_WP e SEGRETO), sito di plumeCMS 95/95. Manuale d'uso con 173 schermate rifatte, PDF 7840 KB. Le prove che caricano pacchetti
grandi vogliono il server con `-d upload_max_filesize=64M -d post_max_size=80M`: dalla 2.6.0 il browser blocca prima dell'invio un file
oltre il limite. `prova-addon-tutti.js` spegne gli addon alla fine: `prova-ux-editor.js` li vuole accesi.

Fatto: plumeCMS 2.5.0 (1 novembre): otto temi nuovi (richiesta di Danilo: Estate, Inverno, Autunno, Primavera, Giallo 255,255,0,
Rosso, Verde, Blu; agente temi in worktree) con contrasto almeno 4,5 misurato su sette pagine (`prove/prova-temi-nuovi.js` 611/611),
e un audit di tutto il CMS (agente auditor): 16 problemi risolti, quasi tutti emoji nelle tabelle a 3 byte, documento
`docs-sviluppo/audit-2026-11.md` con Gantt e sette punti aperti, `prove/prova-audit-2026-11.js` 34/34. Cosmo, Aria e Bottega hanno
ancora testi sotto 4,5 (Bottega 3,97): non toccati. Le anteprime dei temi nuovi sono WebP: con i PNG lo zip di aggiornamento
pesava 2182 KB, oltre i 2 MB predefiniti di PHP (ora 1908 KB). Prove: install 37/37 radice e cartella, pacchetto unico su un sito 2.4.0 13/13 due volte (dopo la correzione di opcache), aggiornamento 2.4.0 -> 2.5.0
13/13 con 24 foto uguali, addon 70/70 (nuovo e aggiornato), attacchi 261/261, temi nuovi 451/451 (nuovo e aggiornato), audit 34/34
radice e cartella, pannello temi 32/32, motore temi 39/40 (il KO cerca il nome "Bottega di prova" dell'installatore, sito fatto col kit),
service account 8/8, telefono 49/49 a 390 e 768, firma 14/14, indirizzo sito 10/10, sito di plumeCMS 92/92.

Fatto: plumeCMS 2.4.0 (1 novembre): il sito ufficiale passa a **https://plumecms.it** (Danilo ha comprato il dominio; stesso hosting;
il vecchio plumecms.danilofailli.it si chiudeva subito; dal 1 novembre, decisione di Danilo, resta e rimanda a plumecms.it con un 301 in `.htaccess`, cartella vecchia vuota). `VERSIONE_SITO_UFFICIALE` e `FIRMA_URL` cambiati, la frase salvata col
vecchio indirizzo migra da sola, e il riquadro nuovo Impostazioni > Indirizzo del sito (`sito_url` dal pannello, con la prova del file).
I siti fino alla 2.3.2 vanno aggiornati a mano una volta. Foglio dei passi del trasloco in `docs-sviluppo/trasloco-plumecms-it.md`.
Prove: indirizzo sito 10/10 radice e cartella, firma 14/14 (la prova vecchia contava "Installa ora" come pulsante di chiusura: corretta),
versione sito 5/5, install 37/37 radice e cartella, aggiornamento 2.3.2 -> 2.4.0 13/13 con 24 foto uguali, addon 70/70, attacchi 261/261,
service account 8/8, telefono 49/49 a 390 e 768, sito 89/89, pacchetto unico 13/13.

Fatto: plumeCMS 2.3.2 (1 novembre): segnalazione di Danilo, la chiave del service account di Google si salvava ma il riquadro SEO restava
vuoto: `admin-header.php` sovrascriveva `$sa` della pagina con il suo sottomenu. Variabili del menu con prefisso e `unset`. Link
`projectcreate` nel passo 1. Prove: service account 8/8 (4 KO col menu vecchio), install 37/37 radice e cartella, aggiornamento 2.3.1 -> 2.3.2
13/13 con 24 foto uguali, addon 70/70, attacchi 261/261, telefono 49/49 a 390 e 768, sito 89/89, pacchetto unico 13/13.
Danilo ha incollato la chiave privata del service account in chat e ha scelto di tenerla (avvisato del rischio, proposta l'autorizzazione Limitata).

Fatto: plumeCMS 2.3.1 (1 novembre): segnalazione di Danilo, "Scarica l'aggiornamento" dava la 2.2.0 dopo aver caricato la 2.3.0.
Causa: `/scarica/<serie>/` mandava il file con `public, max-age=3600` e il browser ridava la copia vecchia. Ora 302 con `no-store` verso
`/scarica/<versione>/` (`sito/index.php`). `prova-download.js` aggiornata (mancava il file manuale-tecnico dalla 1.6.4, link senza la cartella):
36/36 radice e cartella. Install 37/37, aggiornamento 2.3.0 -> 2.3.1 13/13 con 24 foto uguali, addon 70/70, attacchi 261/261, sito 89/89,
pacchetto unico 13/13. Danilo ha caricato la 2.3.1 ("tutto ok") e ha provato **Installa ora** su un hosting vero: funziona.

Fatto: plumeCMS 2.3.0 (31 ottobre, notte): la versione sempre in alto a sinistra del pannello (`#admin-versione`, al telefono
`.admin-versione-tel`) e, nel banner della dashboard dopo "Visita il sito ufficiale plumeCMS", "Nuova versione disponibile v. x.x.x" con
**Installa ora** (azione `versione_installa`: scarica, controlla, applica con snapshot; solo admin; con moduli del sito resta "Scarica e
prepara", `versione_installabile_qui()`). Prove: installa ora 11/11 (sito 2.2.0 e ufficiale finto 2.3.0), install 37/37 radice e
cartella, aggiornamento 2.2.0 -> 2.3.0 13/13 con 24 foto uguali, addon 70/70, attacchi 261/261, nomi doppi 9/9, telefono 49/49 a 390 e
768, sito di plumeCMS 89/89, pacchetto unico su un sito 2.2.0 13/13. `prova-versione.js` adattata al banner nuovo ma non rilanciata.

Fatto: plumeCMS 2.2.0 (31 ottobre, sera): Scegli dal sito (richiesta di Danilo, agente in worktree rifatto da me): `includes/collegamenti.php`,
`admin/link-api.php`, `admin/assets/scegli-link.js` (`window.pnLink`, `data-link-sito`), filtro `collegamenti_sito` per gli addon, in tutti i
campi link (editor, Quill, popup, form, newsletter, social, SEO, menu, privacy di eventi e prenotazioni); il valore è `/percorso/` (la
cartella la mette `cms_con_cartella()`), nelle email l'indirizzo intero. Il redirect 301 da solo c'è per pagine e articoli pubblicati, non per
le bozze né per i contenuti degli addon. Poi: Controlla il server con il gruppo "Google e IndexNow" (`server_servizi_esterni()`), certificato
HTTPS non valido detto per nome, `email_a` della Richiesta di prenotazione `solo_admin` (`editor_blinda_solo_admin()`), nomi doppi
dell'editor risolti con `'prima'` (anche per dimensioni e misure), PDF del manuale a 7,3 MB (JPEG a qualità 55). Prove: scegli link 80/80 radice
e 81/81 cartella, attacchi link 32/32, solo admin 6/6, nomi doppi 9/9, versione HTTPS 5/5, controlla server 21/21, install 37/37 radice e
cartella, aggiornamento 2.1.0 -> 2.2.0 13/13 (foto uguali tranne il cursore del Titolo animato, che prima non partiva), addon 70/70,
attacchi 261/261, Scegli dai Media 112/112, telefono 72/72 a 390 e 768, hero 670/670.

Fatto: plumeCMS 2.1.0 (31 ottobre): i punti scelti da Danilo dall'elenco del sospeso, con quattro agenti e uno per i widget, tutto
rifatto e provato da me sul codice unito. Consegna delle email (Impostazioni > Consegna delle email, Brevo, SES, Mailgun, rimbalzi,
riscaldamento), prenotazioni dal pannello con .ics, recensioni dopo gli eventi, corsi con l'editor e trascinamento, Google Drive e
Dropbox, "Solo per i membri" dalla scheda e riservati fuori da ricerca, blog, archivi, widget, feed, sitemap (`sito_contenuti_elenco()`),
ripristino pulito, Scegli dai Media dappertutto, cinque widget nuovi (92) e form con Ora e File, manuale d'uso in un PDF (8089 KB, tetto
8 MB), copia e snapshot con le colonne generate (`agg_colonne_generate()`: prima errore 3105). Il backend nuovo l'ha fermato Danilo.
Prove: install 37/37 radice e cartella, aggiornamento 2.0.3 -> 2.1.0 13/13 con 20 foto uguali, addon tutti 70/70, attacchi 261/261,
widget 68/68 (radice e cartella) e 40/40, membri 95/95, telefono 49/49 a 390 e 768, Scegli dai Media 112/112, hero 670/670,
colonne generate 5/5, sito di plumeCMS 87/87. Consegna con `consegna.py --uno`: un pacchetto unico da 14,3 MB (il motore è cambiato
solo nei dump, nessuna voce nuova del manifest).

Fatto: plumeCMS 2.0.3 (31 ottobre): l'immagine per i social (Danilo: su LinkedIn niente immagine, mentre i suoi siti WordPress sullo
stesso hosting vanno, quindi non è l'hosting). Il sito di plumeCMS era ancora senza la 2.0.x e aveva `og:image` con le barre doppie
(`https://plumecms.danilofailli.it//uploads/...`); pagina e immagine arrivano al robot di LinkedIn con 200. Ora barre doppie corrette,
`og:image:secure_url`, `twitter:image`, `prefix` di Open Graph su `<html>`. Non provato contro LinkedIn (la sessione non lo raggiunge).
Aggiornamento 2.0.2 -> 2.0.3 13/13 con 20 foto uguali, install 37/37 radice e cartella, pulsanti 670/670.
Fatto: plumeCMS 2.0.2 (31 ottobre): i link scritti a mano (segnalazione di Danilo: "i pulsanti della hero non funzionano").
`editor_link_sicuro()` scartava in silenzio `laser-coaching`, `www.sito.it`, `sito.it/pagina` e il pulsante puntava a `#`, in tutti i
widget; ora diventano `/laser-coaching` e `https://...`, gli schemi pericolosi restano fuori. `prova-hero-pulsanti.js` 670/670
(11 disposizioni per 6 effetti più i link a mano, 1280 e 390 px, senza tema e con Cosmo, Aria, Bottega in anteprima `?preview=1&tema=`):
nessun pulsante coperto da velo, foto o onda. Attacchi 261/261, install 37/37 radice e cartella, aggiornamento 2.0.1 -> 2.0.2 13/13 con
20 foto uguali. danilofailli.it non si apre dalla sessione (proxy 403): la sua pagina non è stata guardata.
Fatto: plumeCMS 2.0.1 (30 ottobre, notte): il pannello al telefono (richiesta di Danilo). `.admin-layout` a `minmax(0, 1fr)` e
`.admin-main{min-width:0}` (la colonna `1fr` si allargava per l'elemento più largo: 29 pagine su 70 scorrevano di lato), sotto 640 px
form, etichette, filtri, `nav` e schede vanno a capo. `prove/prova-pannello-telefono.js` 81/81 a 390, 768 e 1280 px (menu più venti
pagine interne, otto addon accesi), al computer 12 pagine identiche al pixel; aggiornamento 2.0.0 -> 2.0.1 13/13 con 20 foto del sito
uguali; install 37/37 radice e cartella. Solo `admin.css`: niente parti nuove del sito.
Fatto: plumeCMS 2.0.0 beta (30 ottobre, sera; la 1.11.0 non è uscita, decisione di Danilo: dentro la 2.0.0). Base degli addon
(`includes/addon.php`, `admin/addon.php`, `admin/addon-pagina.php`, `cron_spesso`, manuale tecnico 32, `docs-sviluppo/cms-moduli.md`) e
otto addon scelti da Danilo, fatti da tre agenti in worktree e rifatti da me: Prenotazioni 60, Eventi con iscrizione 45, Recensioni 39
(agente B, attacchi 80), Vetrina 60, Statistiche 32 (agente C, attacchi 94), Area riservata 75, Corsi 58, Copia altrove 39 (agente A,
attacchi 108); `prova-addon-tutti.js` 68/68 su sito nuovo e su sito aggiornato dalla 1.10.0 (salva una persona nelle Prenotazioni:
il difetto delle pagine vuote, trovato dall'agente del manuale). Manuale d'uso con la Parte seconda (capitoli 32-40) in due PDF:
`manuale-uso.pdf` 1889 KB (11 KB di margine: la prossima aggiunta non ci sta) e `manuale-uso-addon.pdf` 1330 KB; sito di plumeCMS in
cinque parti 87/87 (server a 2 MB). Dettaglio in `docs-sviluppo/addon/<nome>.md`.
Correzioni della newsletter (agente, `prova-newsletter-difetti.js` 37/37), file riservati e "Dopo la conferma, dai questo file"
(`prova-omaggio.js` 27/27, attacchi gruppo 27), Scegli dai Media e og:image intero con misure (manuale tecnico 33-34). Attacchi
261/261, install 37/37 radice e cartella dallo zip, aggiornamento 1.10.0 -> 2.0.0 12/13 (il KO vuole un sito di prima della 1.4.0:
riquadri uguali prima e dopo) con 20 foto identiche al pixel. Limiti della beta: niente pagamento con carta, Google Drive e Dropbox,
prenotazione inserita dal pannello, inviti alle recensioni dopo gli eventi; alcune pagine del nucleo (Articoli, SEO, Form, Newsletter,
Media, Download, Utenti) scorrono ancora di lato al telefono (c'era già prima).
1.10.0 (30 ottobre): sette widget per le attività scelti da Danilo (Orari di apertura con "Aperto ora" calcolato
dal server e ricalcolato nel browser nel fuso del sito, Barra contatti fissa sul telefono, Recensioni scritte a mano senza dati per Google,
Prima e dopo, Squadra, Slider sul motore del carosello, Eventi che spariscono passati) in `includes/editor-widget-extra-d.php`; 87 widget.
Dati per Google (LocalBusiness, Event) in `<script type="application/ld+json">` dentro il widget. Manuale d'uso capitolo 8 (foto
08-attivita fatta dopo tutti i capitoli: la pagina di prova prende un numero di pagina), tecnico 31; JPEG del manuale a qualità 25
(PDF 1826 KB). Prove: `prova-widget-nuovi.js` 40/40 (sito nuovo e sito aggiornato), attacchi 238/238 (gruppo 26 con
`prove/widget-cattivi.php`), install 37/37 radice e cartella, aggiornamento 1.9.2 -> 1.10.0 13/13 (sito uguale tranne il conto alla
rovescia), sito di plumeCMS 82/82.
1.9.2 (30 ottobre): sezioni e gruppi del pannello dell'editor più riconoscibili (segnalazione di Danilo):
`details.ed-sez` con intestazione piena e, aperta, bordo e striscia d'accento; `.ed-gruppo` a riquadro con il nome in maiuscoletto
(`.ed-controllo:has(>.ed-gruppo)`), solo `admin/assets/editor/editor.css`. Schermate del manuale rifatte (PDF 1884 KB, al limite: la
prossima volta alleggerire). Prove: install 37/37, aggiornamento 1.9.1 -> 1.9.2 13/13, file del pannello 6/6, pannello guardato in Aria e
Lavagna. Analisi dei widget (agente, 80 widget, 15 proposte) consegnata a Danilo il 30 ottobre: nessuna scelta ancora.
1.9.1 (30 ottobre): la voce Form del menu del pannello spostata dentro "Newsletter e form" (richiesta di Danilo),
fra Iscritti e liste e Invii dei form, solo amministratore (`admin/includes/admin-header.php`). Manuale d'uso capitolo 18 e schermata
01-dashboard. Prove: install 37/37, aggiornamento 1.9.0 -> 1.9.1 13/13, menu controllato nel browser. Pagine del sito di plumeCMS
invariate: niente parti nuove.
1.9.0 (30 ottobre): a chi arriva l'avviso di un form (segnalazione di Danilo: non si poteva scegliere). Colonna
`moduli.avviso_a` (aggiunta anche alle tabelle vecchie da `form_schema()`), casella "Manda l'avviso a" in Form > Dopo l'invio, fino a
5 indirizzi validati (`form_avviso_indirizzi()`), un'email per destinatario; vuota = `posta_notifica_email()` come prima. Manuale d'uso
capitolo 18 (schermata 17-avviso), tecnico 15.1. Prove: `prova-form-avviso.js` 13/13 (sito nuovo e sito aggiornato), attacchi 233/233
(gruppo 25), install 37/37 radice e cartella, aggiornamento 1.8.0 -> 1.9.0 13/13 (sito uguale tranne il conto alla rovescia), sito di
plumeCMS 81/81. PDF del manuale d'uso 1877 KB: vicino al limite di 1900.
1.8.0 (29 ottobre): la frase in fondo al sito "Un nuovo sito plumeCMS" con il link a `https://plumecms.danilofailli.it`
(richiesta di Danilo), modificabile in Impostazioni > Sito pubblico (`includes/firma.php`, impostazione `firma_sito`: testo, indirizzo,
acceso); banner "Visita il sito ufficiale plumeCMS" in cima alla dashboard, sempre. `FIRMA_URL` ripete `VERSIONE_SITO_UFFICIALE`: se cambia
uno, cambia l'altro. Manuale d'uso capitoli 1 e 15, tecnico 30. Prove: `prova-firma.js` 14/14 (radice e cartella), attacchi 249/249
(gruppo 24), install 37/37 radice e cartella (la prova ammette ora `plumecms.danilofailli.it` nella home), aggiornamento 1.7.0 -> 1.8.0
13/13 (pagine uguali tranne la riga nuova), sito di plumeCMS 80/80.
1.7.0 (29 ottobre): il sito su misura (richiesta di Danilo, strada A senza intelligenza artificiale):
carta "Su misura" al passo 4 dell'installatore con quattro domande (attività fra dieci, città, fino a sei servizi, pagine), motore
`includes/sito-su-misura.php` che compone il kit dalle risposte, foto finte SVG in `uploads/segnaposto/`, Media > Da sostituire con
Sostituisci (solo admin, sostituisce l'indirizzo in pagine, articoli e modelli), voce dei Primi passi, `admin/sito-su-misura.php` per
ricomporre dalla dashboard finché il tipo di sito è in prova. Manuale d'uso capitolo 2 (e 3, 7), tecnico capitolo 29; JPEG del manuale a
qualità 28 (PDF 1838 KB). `media_carica()` rifiuta un'immagine non riscrivibile che contiene codice (`media_ha_codice()`).
Prove: `prova-su-misura.js` 34/34, attacchi 242/242 (gruppi 23 e 23b, su un sito su misura in prova), install radice e cartella 37/37,
kit 34/34 e 44/44, tipo di sito 39/39, primi passi 19/19, aggiornamento 1.6.4 -> 1.7.0 13/13 (sito uguale tranne il conto alla
rovescia, poi ricomposto su misura dal pannello), sito di plumeCMS in quattro parti 78/78. Attacchi e regressioni fatti da un agente
e rifatti a mano (su misura, attacchi, install, aggiornamento, sito).
1.6.4 (29 ottobre): solo due documenti nel prodotto (decisione di Danilo): manuale tecnico e documenti vecchi
spostati in `docs-sviluppo/`, fuori dallo zip; sito di plumeCMS con due manuali (Documentazione, Download, piede); pannello
(Informazioni, Temi), README e INSTALLA rimandano ai due manuali. L'aggiornamento toglie dai siti i 15 documenti vecchi
(`TOLTI` in `cms-pacchetto.py`), la parte 1 del sito toglie `manuale-tecnico.pdf` dal Download. Il sito ora è in quattro parti.
Prove: install 37/37, aggiornamento 1.6.3 -> 1.6.4 13/13 (in `docs/` restano i due manuali), sito di plumeCMS 77/77 (il manuale
tecnico dà 404).
1.6.3 (28 ottobre, notte): due "Invito all'azione" affiancati alti uguali (segnalazione di Danilo sulla pagina
Scarica, già su plumecms.danilofailli.it): `widget.css`, un Invito da solo nella colonna la riempie. Aggiornamento 1.6.2 -> 1.6.3
13/13, foto del sito uguali tranne il conto alla rovescia, schede 321/321 px.
1.6.2 (28 ottobre, sera): l'indirizzo del sito ufficiale non si scrive più nel pannello (decisione di Danilo:
"non inseriranno più manualmente il dominio, gli verrà passato dagli aggiornamenti"): via il campo della 1.3.1 e `versione_sito_salva()`,
l'impostazione `versione_sito` vecchia si ignora, `CMS_AGGIORNAMENTI_URL` resta solo per le prove. `prova-versione-sito.js` riscritta
(5 controlli, con `prove/settings-cli.php`); `prova-versione.js` e `finto-ufficiale.php` non hanno più le versioni scritte dentro
(28/28 sulla 1.6.2). Schermata 26 del manuale d'uso rifatta. Prove: install 37/37, aggiornamento 1.6.1 -> 1.6.2 13/13 (anche con un
indirizzo salvato a mano, ignorato) e 1.6.0 -> 1.6.2 13/13, sito di plumeCMS 81/81.
1.6.1 (28 ottobre, sera): il sito ufficiale diventa `https://plumecms.danilofailli.it` (decisione di Danilo:
trasferire il sito da duhtron.it/test a un sottodominio suo). `VERSIONE_SITO_UFFICIALE` cambiata; il costruttore rifiuta ancora
`danilofailli.it` nel nucleo ma ammette il sottodominio. Il trasloco si fa con Copia del sito: provato qui (sito in `/test` con
le sei parti, copia ripristinata su un'installazione nuova in radice, 13 pagine uguali, download ok). Prove 1.6.1: install
37/37, versione-sito 7/7, aggiornamento 1.6.0 -> 1.6.1 13/13.
1.6.0 (28 ottobre): Articoli > linguetta "Aggiungi sempre alla fine" (richiesta di Danilo): un riquadro
ombreggiato composto con l'editor visuale che esce in fondo a ogni articolo. Modello di tipo `fine` (`includes/modelli.php`,
uno solo, acceso quando è pubblicato), pagina `admin/fine-articolo.php`, `vista_fine_articolo()` e `vista_chiusura_article()`
in `sito/viste.php` (dentro `<article class="corpo">`, fuori per gli articoli a tutta pagina), `.fine-articolo` in `sito.css`
(i link dell'articolo non colorano più i widget del riquadro). Anteprime dei modelli in bozza solo all'amministratore
(`modelli_anteprima_admin()`, anche header e footer). Corretti il testo d'esempio del kit vuoto (chiave `contenuto`) e tre
emoji scritte nei file. Manuale d'uso capitolo 16 (31 capitoli), tecnico capitolo 28. Prove: install radice e cartella 37/37,
`prova-fine-articolo.js` 41/41 (38 senza l'articolo largo), attacchi 201/201 (gruppo 22), social 28/28, aggiornamento
1.5.0 -> 1.6.0 13/13 (sito uguale tranne il conto alla rovescia), aspetti 56/56, sito di plumeCMS in sei parti 81/81, file del
pannello 6/6. Lavoro fatto con due agenti (prove, manuali) e controllato rifacendo le prove principali.
1.5.0 (28 ottobre): email del mattino "Oggi sul sito" e testi social del giorno portati dal modulo di
danilofailli.it nel CMS, per qualunque sito (`includes/social.php`, `admin/social.php`, riquadro Social della scheda, passo
del cron; tabelle `social_contenuti` e `social_programmati`; immagini 1200x630 e 1080x1350 con GD; i dati vecchi del
modulo, `articles.social_summary` e `social_pillar`, entrano da soli una volta). Capitolo 20 del manuale d'uso, 27 del
tecnico. Colori dei canali scuriti per il contrasto (4,5 a 1). Prove: install radice e cartella 37/37, `prova-social.js`
28/28, attacchi 177/177 (gruppo 21, Social), aggiornamento 1.4.2 -> 1.5.0 13/13 su tre siti (sito uguale al pixel tranne
il conto alla rovescia), aspetti 56/56, sito di plumeCMS in cinque parti 76/76, file del pannello 6/6.
**Da fare quando si porta danilofailli.it alla 1.5.0**: togliere dal suo modulo i passi del cron "email del mattino" e
"social del pillar" (altrimenti le email arrivano due volte) e rimettere hashtag e link del laser in Social > Impostazioni.
1.4.2 (28 ottobre): il manuale d'uso (richiesta di Danilo: "deve spiegare come fare qualsiasi cosa con il
CMS, con esempi pratici, immagini e checklist precise"), e quello che lo script delle schermate ha trovato eseguendo gli
esempi: articolo scritto nell'editor e pubblicato dalla scheda usciva senza testo, titolo dell'articolo non aggiornato nella
tela, campi senza stile in Menu, Form (etichetta larga pochi pixel) e Utenti, "testi social" nella pagina Email, accenti
mancanti in 54 file. Prove: install radice e cartella 37/37, attacchi 163/163, aggiornamento 1.4.1 -> 1.4.2 13/13 (sito
uguale tranne "1 minuto di lettura" e il conto alla rovescia), sito di plumeCMS in cinque parti 74/74, file del pannello 6/6.
1.4.1: fogli e script del pannello con la data nell'indirizzo (gli aspetti non cambiavano sul primo sito aggiornato:
memoria del browser), `prova-file-pannello.js`. 1.4.0 (28 ottobre): import da WordPress (`includes/importa-wp*.php`, `admin/importa-wordpress.php`: report, scelta,
import a giri, prova, conferma o annulla; password per le applicazioni, protezione SSRF), tipo di sito in prova fino a Definitivo
(`admin/tipo-sito.php`, solo installazioni nuove), quattro aspetti del pannello per utente (Aria predefinito, `users.pannello_aspetto`),
Primi passi nella dashboard, Controlla il server, foto leggere (WebP, `includes/foto.php`), favicon di partenza, Log cron in parole
chiare (`includes/cron.php`), riquadri con la posizione salvata (`'prima'=>'posizione'`). 163 attacchi respinti (2 saltati: burnout,
newsletter firmata senza `SEGRETO`); install radice e cartella 37/37; import contro un WordPress 6.6.2 vero 76/76; aggiornamento
1.3.1 -> 1.4.0 12/12; sito di plumeCMS in quattro parti 69/69. 1.3.1: l'indirizzo del sito ufficiale è un parametro (Aggiornamenti, impostazione `versione_sito`; `CMS_AGGIORNAMENTI_URL`
nel config vince); `prova-versione-sito.js` 7 su 7. 1.3.0 (notte del 27 ottobre, un agente con il ciclo PDCA): kit di partenza nell'installatore (`includes/kit-partenza.php`,
`includes/kit/`), 30 sezioni pronte nell'editor (`includes/sezioni-pronte*.php`), "c'è una versione nuova" (`includes/versione-nuova.php`,
`api/versione.php`), copia del sito (`includes/copia-sito.php`, Impostazioni > Copia del sito); prove `prova-kit.js`, `prova-sezioni.js`,
`prova-copia.js`, `prova-versione.js`; 97 attacchi respinti. 1.2.8: licenza GNU GPL 3 o successiva (`LICENSE`); tolto dal prodotto tutto ciò che era di danilofailli.it
(moduli ebook e Laser, CTA, box del burnout, aforismi come tipo fisso, testi d'esempio, glossario PNL, mittente); agganci
`moduli_disponibili`, `modulo_html`, `pagina_moduli`, `sito_percorso`; corretti captcha nella radice, Contatti con il modulo laser,
pubblicazione di notte. Il sito di plumeCMS ha la piuma disegnata in copertina e "Installalo in 5 minuti" con le schermate vere. 1.2.7: margine di Centrata, Copertina, Rivista e Scheda; la home del sito di plumeCMS apre con la Copertina (scelta di Danilo). 1.2.6: tendina Disposizione dell'Apertura, dieci disposizioni nuove più la classica (identica al pixel
alla 1.2.5), `prove/prova-hero.js` 154 su 154 con base, Cosmo, Aria e Bottega, anche senza foto. 1.2.5: serie nel download manager (`/scarica/<nome>-ultima/`, `{versione:<serie>}` nei testi), il sito di
plumeCMS segue da solo l'ultima versione caricata; messaggi chiari per i temi con PHP. 1.2.4: download manager (pannello Download, widget Download, conteggio senza robot; `prove/prova-download.js`
27 su 27). 1.2.3: manuali in PDF, `/scarica/<nome>/`, pacchetti con pagine, stile e impostazioni, il sito di plumeCMS
(`sito-plumecms/`, provato applicandolo dal pannello: `prove/prova-sito-plumecms.js` 36 su 36, quattro parti, server limitato a 2 MB), pannello Revisioni che si
chiude, sfondo colore globale delle sezioni. 1.2.2: sezione Foto di Apertura e Presentazione (trattamento, colori e intensità del velo, cinque effetti
animati) e interruttore dell'onda; provata con `prove/prova-foto-effetti.js` (20 su 20) e foto identiche al pixel con i
valori di partenza. 1.2.1: manuale tecnico e manuale dei temi.
plumeCMS 1.2.0 con i temi (Editor > Temi, `docs/temi.md`): tre temi di partenza (Cosmo, Aria,
Bottega), temi con PHP protetti, caricamento e download da zip. Installazione provata da zero in radice e in
sottocartella; aggiornamento 1.1.9 -> 1.2.0 dal pannello provato con sito identico al pixel prima e dopo;
78 prove di attacco respinte (la 79esima è del modulo danilofailli). Le prove del CMS girano su PHP 8.3 con
MySQL 8.0: su PHP 8.4.27 sono provate la sintassi di ogni file e i `.htaccess` su Apache, non il CMS intero
(senza `pdo_mysql` nell'immagine, e i pacchetti Debian bloccati dalla rete della sessione).
Prima installazione vera su `https://duhtron.it/test` (cartella), funzionante con la 1.1.9: da aggiornare alla 1.3.1.
Dal 27 ottobre plumeCMS vive nel suo progetto e repository (`SPOSTARE.md`).

Aperto:
- `CMS_PREFISSO` ha come valore predefinito `newdf_` perché danilofailli.it non lo
  scrive nel suo config. L'installatore lo scrive sempre, quindi le installazioni
  nuove non ne risentono. Se un giorno si cambia il predefinito, prima va aggiunto
  `define('CMS_PREFISSO', 'newdf_');` al `config.local.php` di danilofailli.it;
- Google Search Console e IndexNow su un server vero: dalla 2.2.0 li prova Impostazioni > Controlla il server (gruppo "Google e
  IndexNow": il service account legge le proprietà, il file della chiave si legge da fuori, api.indexnow.org risponde). Da fare
  sul sito di Danilo con i suoi dati;
- **indirizzo del sito ufficiale** per "c'è una versione nuova": è solo `VERSIONE_SITO_UFFICIALE` (`includes/versione-nuova.php`),
  dalla 2.4.0 `https://plumecms.it` (prima `https://plumecms.danilofailli.it`), nessun campo nel pannello (decisione di Danilo);
- "c'è una versione nuova" in HTTPS: dalla 2.2.0 provato con un certificato vero firmato da un'autorità di prova
  (`prove/prova-versione-https.py`: valido, autorità sconosciuta, altro nome, scaduto); manca la prova contro plumecms.danilofailli.it;
- Apache, SMTP vero e Imagick non provati per la 1.4.0;
- `tools/` e `prove/` hanno ancora riferimenti a danilofailli.it (strumenti di sviluppo, non vanno nello zip): `--sito`, la prova del burnout;
- i temi a danilofailli.it arrivano solo con un pacchetto `--sito` dal suo repository (mai lo zip del prodotto).

## Rapporto con danilofailli.it

**Regola di Danilo (28 ottobre 2026): non chiedergli più nulla di danilofailli.it.** Se servono informazioni, le dà lui.
**Regola di Danilo (31 ottobre 2026), ripetuta più volte: "devi lasciar stare danilofailli.it. Se mi serve, te lo chiedo io."**
Non proporre controlli, pacchetti, aggiornamenti o cose da fare su danilofailli.it, non metterlo negli elenchi di cose in sospeso,
non nominarlo nelle risposte. Se ne parla solo quando è Danilo a chiederlo.
Il 28 ottobre ha detto di aver già aggiornato tutto su danilofailli.it.

- danilofailli.it usa plumeCMS con il modulo `moduli/danilofailli/`. **Dal 28 ottobre 2026 gira dalla radice** (detto da Danilo il
  31 ottobre: pacchetti 18 e 18-b del suo repository): pannello in `danilofailli.it/admin/`, `/new/` e `/new/admin/` rimandano agli
  indirizzi senza `/new`, la cartella `new/` resta sul server solo per i rimandi. Il `new/` nei manifesti dei pacchetti è la cartella
  del CMS dovunque sia (`includes/aggiornamenti.php`), non la cartella `/new/` del sito.
- **28 ottobre 2026, sera**: Danilo ha applicato lo zip di aggiornamento del prodotto 1.6.0 a danilofailli.it e il pannello
  lo ha preso. (Quello che segue era vero prima del trasloco nella radice, ora superato: pagine servite da WordPress e `/new/`
  statico.) Rischio: email del mattino
  doppie (CMS e modulo); pagine del modulo nel pannello da controllare. Consigliato a Danilo: spegnere le due email in
  Social > Impostazioni finché il modulo non è portato alla 1.6.0; se il pannello si rompe, Aggiornamenti > Snapshot > Ripristina.
- Le versioni nuove di plumeCMS arrivano a danilofailli.it come pacchetti del suo
  pannello Aggiornamenti, costruiti nel suo repository con
  `tools/cms-pacchetto.py --sito <commit> <nome>` (contengono anche il modulo).
- **Lo zip di aggiornamento del prodotto non va mai applicato a danilofailli.it**: non
  contiene il modulo e romperebbe le sue pagine.
- **Nemmeno il pacchetto del sito di plumeCMS** (`sito-plumecms-*.zip`): sostituisce home, stile, header, footer e menu.
  Va solo sul sito da cui si scarica plumeCMS.
- Una correzione fatta qui va riportata anche lì, e viceversa, finché i due repository
  non condividono il nucleo in un modo automatico.

## Trappole già incontrate

Errori veri, già pagati. Non ripeterli.

| Trappola | Cosa succede |
|---|---|
| `<?xml` (o qualunque `<?`) scritto come testo in un file PHP | con `short_open_tag` acceso, il predefinito di PHP e di Hostcare, diventa codice: errore di sintassi e pagina in 500. Ubuntu lo spegne, quindi in locale non si vede. Si scrive `&lt;?`. Il costruttore ora controlla la sintassi con `short_open_tag` acceso |
| Caratteri a 4 byte (emoji) nei dati | colonne utf8 a 3 byte: in modalità stretta MySQL rifiuta (1366), fuori da quella taglia il testo in silenzio. Nei nomi e nei JSON si salvano come entità o `\uXXXX` |
| Database in modalità stretta | `db()` imposta una modalità SQL esplicita; ogni tabella nuova si crea con `*_installa()` e si prova anche con `sql_mode` stretto |
| Apostrofo dentro un commento `/* */` di un file SQL di pacchetto | lo spezzatore del pannello lo legge come inizio di stringa e l'SQL fallisce (il pannello ripristina). Niente apostrofi nei commenti SQL |
| Pacchetto che porta un motore nuovo e usa insieme le sue voci nuove | lo applica il motore vecchio, che salta o rifiuta ciò che non conosce. Due pacchetti: prima il codice, poi il resto |
| `.htaccess` in un pacchetto | i motori fino alla 1.1.0 accettano solo `root/.htaccess`; `new/.htaccess` e `uploads/.htaccess` solo con il motore nuovo |
| `.php` nella radice dentro un pacchetto | dalla 1.1.1 il pannello lo rifiuta senza firma HMAC o senza la "finestra di un'ora" aperta da Sicurezza |
| `agg_registra_pacchetto()` sul file originale | **sposta** lo zip: si passa sempre una copia |
| Prove lanciate subito dopo `sicurezza-prova.js` | la forza bruta blocca 127.0.0.1 e tutto il resto fallisce al login: prima si svuota `<prefisso>sicurezza_tentativi` |
| Le prove nel browser lasciano dati | `editor.php?nuova=1` crea una bozza vera; una prova interrotta lascia i suoi modelli. Pulizia prima e dopo ogni batteria |
| Una pagina del pannello che risponde 200 | non prova che funzioni: un errore fatale può stare dentro la pagina. Solo le prove nel browser contano |
| `display_errors` acceso sul server | una deprecazione stampata prima di `header()` rompe i redirect. Fuori dal pannello gli errori vanno nel log, nel pannello l'output è bufferizzato |
| ModSecurity sui POST con HTML | li blocca: i campi con HTML viaggiano in base64 (`campi-protetti.js`) e `auth.php` li decodifica |
| Un editor che si inizializza copiando sé stesso nella casella di testo | la scheda Visuale vuota ha sovrascritto due testi. La sincronizzazione parte solo da una scheda aperta e visibile |
| `boundingBox()` di Playwright dentro un iframe | le coordinate sono già della pagina principale: non sommare la posizione dell'iframe |
| Un widget generico al posto dei tipi | 92 infografiche di 14 forme diverse schiacciate in un solo widget: tabelle diventate elenchi. Prima si catalogano le forme, poi un widget per forma, poi si converte, e il controllo si fa a occhio, originale e risultato affiancati |
| `pkill -f` con un pezzo del proprio comando | uccide anche la shell. Si cerca il pid con `ps -eo pid,comm,args` |
| Un server PHP avviato dentro una pipeline (`| tail`) | eredita la pipe e il comando non finisce mai. Si avvia con `setsid nohup ... >/dev/null 2>&1 </dev/null &` |
| Un indirizzo del pannello con un pezzo in più dopo il file (`/admin/index.php/`) | Apache apre la pagina lo stesso, ma gli assets relativi si cercano dentro `index.php/` e il pannello appare senza grafica. Dalla 1.1.5 `auth.php` riporta all'indirizzo pulito |
| Il CMS installato in una cartella (`https://esempio.it/test`) | fino alla 1.1.6 l'installatore rifiutava l'indirizzo con la cartella, `index.php` rimandava ogni pagina alla radice e i link del sito partivano da `/`. Dalla 1.1.7 `CMS_BASE` scritto dall'installatore, sito servito quando `cms_sito_base() === cms_base()`, `cms_con_cartella()` sui link. Le prove d'installazione si fanno in radice **e** in cartella, su Apache vero |
| Uno zip costruito con `zipfile.writestr()` | ogni file esce 0600: sul server PHP funziona (gira con l'utente del sito) ma il server web non legge CSS, JS e immagini e risponde 403. Pannello e installatore senza grafica sul primo server vero (27 ottobre 2026). Ora `scrivi_voce` mette 0644 e cartelle 0755. Le prove si fanno estraendo i file con un utente diverso da quello del server web |
| Un 301 che dipende dalla configurazione | il browser lo ricorda e lo ripete senza chiedere più al server: fino alla 1.1.6 la cartella `/test/` andava alla radice con un 301, e dopo la correzione il browser ci andava ancora (la pagina si apriva solo con `?=0`). I rimandi che dipendono dalle impostazioni sono 302 con `no-store`; a chi ha già il 301 in memoria serve svuotare la cache |
| Una chiave numerica scritta come testo in un array PHP (`'404' => ...`) | PHP la trasforma nel numero 404: `array_keys()` restituisce un intero e `in_array('404', ..., true)` dice di no. La vista 404 dei temi non partiva (27 ottobre 2026). Si confronta come testo: `(string)$n` |
| `color-mix()` al posto di `rgba()` per una trasparenza | il colore esce in un altro spazio e i gradienti cambiano di 1-5 livelli: non si vede, ma il sito non è più identico. Per le trasparenze dei temi si usa `rgba(var(--x-rgb),a)` |
| Un elemento con l'attributo `hidden` e un `display` nel suo CSS | il `display` vince e `hidden` non nasconde niente: il pannello Revisioni dell'editor non si chiudeva mai e toglieva 380 pixel alla tela (fino alla 1.2.2). A ogni `display` su un elemento che si nasconde, la regola `[hidden]{display:none}` |
| Un valore di un controllo "scelta" che non sta fra le sue opzioni | `editor_valida` lo svuota in silenzio: un header importato con il menu `posizione:principale` usciva senza menu (prima della 1.2.3), e il widget Download importato dalla parte 1 del sito perdeva i file che arrivano con le parti dopo (1.2.4). Una tendina i cui valori possono non esistere ancora dichiara `'accetta' => regex` |
| Un pacchetto più grande del limite di caricamento del server | "Il file supera il limite di caricamento del server": il pacchetto unico del sito di plumeCMS (5 MB) è stato rifiutato dal primo hosting vero (27 ottobre 2026), che accetta 1,2 MB. Ora il costruttore lo divide in parti sotto 1900 KB (il predefinito di PHP è 2M). Anche i PDF: con i tag di accessibilità e Inter variabile pesavano il doppio |
| `editor_widget_registrati()` per sapere quali fogli caricare | dà solo i widget esterni, non quelli del nucleo: l'anteprima dell'editor non caricava i fogli delle disposizioni dell'Apertura e le mostrava senza stile (1.2.6, trovato dalla prova dell'editor, non da quella del sito). E le viste mettono ogni `<link>` davanti al precedente: l'ordine dei fogli di un widget si capovolge se non lo si dà al contrario |
| Una regola di un foglio nuovo con un solo nome di classe (`.ed-hero-copertina{padding:...}`) | perde contro `.ed-w-hero .hero{padding:0}` di `sito.css`: nella 1.2.6 testo e pulsanti della Copertina toccavano il bordo, e nessuna prova lo vedeva (passavano tutte). Le regole sul contenitore di una disposizione si scrivono `.ed-hero.ed-hero-<id>`; le foto si guardano anche sul sito vero, non solo sulla pagina di prova |
| Cercare i resti di un sito con le sue parole (danilofailli, laser, ebook) | sfuggono le frasi: i widget extra avevano ancora "Non lavoro per renderti più forte", "Fai chiarezza in 15 minuti", un listino a incontri. Si guarda la pagina con tutti i widget, a occhio |
| Una consegna in un solo zip da 15 MB | arrivata rotta a Danilo due volte (1.5.0 e 1.6.0) pur essendo integra qui; anche i pezzi da 4,8 MB lo hanno confuso (li ha caricati nel pannello: "supera il limite"). Funziona mandare **i file uno per uno** (aggiornamento, parti del sito, PDF), ognuno sotto 1,9 MB, nell'ordine di caricamento (28 ottobre 2026) |
| `open(f, 'w').write(f(open(f).read()))` in Python | `open(f, 'w')` svuota il file prima che la lettura avvenga: il `config.local.php` di un sito di prova è finito vuoto (28 ottobre 2026) e la prova dopo falliva in modo incomprensibile. Prima si legge in una variabile, poi si scrive |
| Un'emoji salvata come entità (`&#127837;`) in un campo di testo semplice di un widget | il widget fa l'escape e sul sito esce scritto `&amp;#127837;` (sito su misura, 1.7.0). Le entità valgono solo nei campi che le decodificano (Testo); nell'albero dell'editor ci pensa `editor_json()`; nei nomi che diventano titoli e slug le emoji si tolgono |
| Un gestore in linea (`onchange="..."`) nel pannello | la CSP a nonce lo blocca in silenzio: Sostituisci non partiva. Si usano gli attributi di `pannello.js` (`data-invia-al-cambio`, `data-conferma`...) |
| Più di sei colonne in una sezione | `editor_valida()` tiene le prime sei e toglie le altre in silenzio: la settima colonna (con il suo widget) sparisce. Nelle pagine di prova un widget per sezione |
| Una pagina di prova creata a metà del giro delle schermate | prende il numero di pagina che un capitolo dopo si aspetta (`editor.php?id=6`, "Lavora con noi") e lo script si ferma. Le pagine di prova per le foto si creano dopo tutti i capitoli |
| Un agente con `isolation: worktree` | la sua worktree nasce dal primo commit del repository, senza il CMS: tutti e tre gli agenti degli addon hanno dovuto fare `git reset --hard` sul ramo di lavoro. Nel compito si scrive da quale commit partire |
| Un agente con `isolation: worktree` lanciato mentre la cartella di lavoro è un altro repository | la sua worktree nasce in quel repository (il 31 ottobre 2026 dentro il second brain): prima di lanciarlo, `cd /home/user/PlumeCMS`; nel compito, "se il commit di partenza non esiste, fermati" |
| `quanto-foto.py` con due file | vuole due **cartelle** di schermate, non due file; senza differenze non stampa niente |
| `prova-install.js` in cartella | la base è `http://127.0.0.1:<porta>/test` e il quinto argomento resta vuoto (il quinto è per il CMS in una sottocartella con il sito nella radice) |
| Un `fieldset` o un `<code>` con `white-space:nowrap` in una pagina del pannello | il fieldset non si stringe sotto il suo contenuto e la pagina scorre di lato al telefono: dalla 2.0.0 `admin.css` mette `fieldset{min-width:0}` e manda a capo i codici nelle tabelle |
| Una variabile in cima a un file di widget (`$r`, `$f`, `$file`) | il file si caricava nello spazio di `editor_carica_widget_esterni()` e ne sovrascriveva il registro: con una persona nelle Prenotazioni tutte le pagine del sito uscivano vuote (2.0.0, trovato dall'agente del manuale, non dalle prove degli addon). Ora ogni file si carica in una funzione sua; le prove degli addon mettono dati veri prima di guardare le pagine |
| Centinaia di server di prova accesi (agenti e giri di prove) | le porte si esauriscono: "Address already in use" e la prova fallisce in modo strano. Alla fine di un lavoro si spengono i `php -S` e i server finti che non servono (cercando il pid con `ps -eo pid=,comm=,args=` e `comm` uguale a php, mai `pkill -f`) |
| `tema_attivo` scritto da riga di comando per provare un tema | non basta: il tema si applica dal pannello (copia stile e modelli). Per le prove si usa l'anteprima da amministratore, `?preview=1&tema=<slug>` |
| Un link scritto senza `https://` o senza `/` in un widget | fino alla 2.0.1 `editor_link_sicuro()` lo scartava in silenzio e il pulsante puntava a `#` ("i pulsanti non funzionano") |
| Una tabella con colonne generate (`GENERATED ALWAYS AS`) in un dump | l'INSERT con il valore della colonna fallisce (MySQL 3105): ripristino della copia "con errori" e snapshot non ripristinabile con dati in Eventi o Prenotazioni (fino alla 2.0.3). Nei dump si scrive `DEFAULT` (`agg_riga_sql()`) |
| `tbl()` in uno script di prova | restituisce il nome fra apici inversi: per `SHOW COLUMNS` o funzioni che li aggiungono si tolgono con `trim($t, '`')` |
| Una variabile con un nome comune in un file incluso dalle pagine (`admin-header.php`: `$sa`, `$v`, `$nome`) | sovrascrive quella della pagina che lo include: il service account di Google salvato non compariva in SEO (fino alla 2.3.1). Nei file inclusi, nomi con prefisso (`$_menu...`) e `unset` alla fine. E una prova che cerca un testo deve guardare nel riquadro giusto: il messaggio verde conteneva la stessa email e la prova passava lo stesso |
| Una funzione nuova in un file usata da un altro file nella stessa versione | subito dopo l'aggiornamento opcache (revalidate_freq 2 s, su alcuni hosting mai) può dare il file vecchio insieme al nuovo: "Call to undefined function", home in 500 (2.5.0, trovato dalla prova del pacchetto unico una volta su due). Dalla 2.5.0 il motore chiama `opcache_invalidate` sui file scritti; ma l'aggiornamento lo applica il motore vecchio, quindi chi chiama una funzione nuova di un altro file mette una copia di riserva con `function_exists`. E `php -S` usa opcache (`opcache.enable`, non `enable_cli`) |
| Uno zip di tema con la cartella che ha un nome diverso dallo `slug` di `tema.json` | il pannello installa nella cartella dello zip (`temi_zip_leggi()`): le pagine e le viste che chiamano `/temi/<slug>/...` danno 404. Su simonescarsella.it (2 novembre 2026, tema `scarsellaproject` installato in `temi/scarsella/`) niente foto e niente popup; sistemato copiando la cartella in cPanel. Proposta a Danilo per la 2.19.0: usare lo slug del tema o avvisare, e servire i file del tema attivo dalla cartella vecchia |
| `DROP TABLE` e poi `CREATE TABLE` tabella per tabella in un ripristino | se la CREATE fallisce (una collazione che il server non conosce: `utf8mb4_0900_ai_ci` di MySQL 8 su MariaDB o MySQL 5.7) la tabella resta cancellata e il sito muore (arketypos.it, 4 novembre 2026). Si crea in tabelle di appoggio e si scambia con una RENAME sola, dalla 2.25.1 |
| `display_errors` acceso nel pannello | un errore fatale mostra a chiunque i percorsi del server e il nome delle tabelle. Dalla 2.25.1 spento ovunque: `includes/errori.php` fa la pagina sobria, `CMS_DEBUG` nel config rimette tutto a video |
| Uno spezzatore di SQL che conosce solo gli apici semplici (`agg_split_sql()` fino alla 2.25.0) | ``CREATE TABLE `x` (`c'` int); DROP TABLE `y` `` passa come una istruzione sola e PDO, con le istruzioni impilate accese, esegue anche la seconda. Tre regioni fra virgolette (', ", `) e `MULTI_STATEMENTS` spento alla creazione della connessione |
| `SHOW COLUMNS` con `Extra` che contiene `GENERATED` | `DEFAULT_GENERATED` (created_at e updated_at di MySQL 8) non è una colonna generata: `agg_colonne_generate()` la scriveva come `DEFAULT` nei dump e le date si perdevano (fino alla 2.25.0). Si cerca `VIRTUAL GENERATED` o `STORED GENERATED` |
| Il contenitore della sessione che si riavvia o il limite settimanale che ferma gli agenti | Docker spento (`dockerd` da riaccendere, `docker start cmsdb mariadbprova mysql57prova`), catena `Workflow` da riprendere con `resumeFromRunId`; i server php delle prove spariscono (le prove vanno rilanciate) |
| Un id di widget nuovo scelto senza guardare `igx_definizioni()` | `ig_barre` esisteva già (Barre di avanzamento, HTML): `editor_definizioni()` fa `igx + igs` e tiene la prima, il disegno andava a `igs_disegna()` con i campi dell'altra: widget vuoto senza errori (2.26.0). Prima di un id nuovo: `grep "'ig_<nome>'"` in tutti i file dei widget |
| Un numero di infografiche scritto nei cicli degli script (`i < 15` in `manuale-uso-schermate.js`, `'L'.repeat(15)` nelle prove) | la foto d'insieme del manuale usciva con quindici anche con la sedicesima sul sito. I cicli contano `IGS_TIPI` o `.igx`, non un numero fisso; dove resta un numero, grep di `15` e `quindici` a ogni infografica nuova |
| La rete della sessione verso un servizio esterno (OpenStreetMap: tessere e Nominatim rispondono 000 anche via proxy) | le schermate del manuale che mostrano una mappa escono con tessere finte (`TESSERE_FINTE=1` in `manuale-uso-schermate.js`) e la ricerca vera non si prova: si dice a Danilo e si rifanno con la rete aperta |
| Un agente che fa commit nella sua worktree senza `git config user.email` | il commit esce con l'identità del sito di prova (`plumecms@localhost`) e il ramo risulta "Unverified" (2.28.0): nel compito dell'agente si scrive di impostare `user.email noreply@anthropic.com` e `user.name Claude`, oppure si amenda con `--reset-author` prima dell'unione |
| Il contenitore che si riavvia a metà batteria (5 novembre, 14:40) | i server `php -S`, i server finti e gli script delle prove spariscono; i siti installati e i database (volumi Docker) restano. Si riaccende Docker (`rm -f /var/run/docker.pid`, `dockerd`, `docker start`), si aspetta `SELECT 1`, si riaccendono i server sui siti già installati e si rifanno solo le prove mancanti (`$S/v6/riprendi.sh`); gli attacchi lanciati nello stesso istante in cui MySQL risponde non entrano nel pannello ("Non riesco a entrare come amministratore"): si aspetta qualche secondo e si rilancia |
| Le schermate del manuale fatte sul sito dove sono girate le prove dell'agente | la Tabella SEO mostrava 26 contenuti di prova e "25 con qualcosa da sistemare" (2.29.0). Le schermate si rifanno su un sito col kit appena installato (`SOLO_CAPITOLI`, `CMS_DIR_MANUALE`, `TMPDIR` vuota) prima del PDF |
| Due batterie di attacchi lanciate insieme sullo stesso contenitore | il gruppo 37 (webhook) accende due server finti sulle porte 9296 e 9297 (`SIC_WEBHOOK`): la seconda batteria trova le porte prese e "il servizio non risponde" (5 novembre, sito aggiornato). E il controllo del gruppo 44 contava le righe di `media_alt`, tabella che nasce al primo uso: su un sito dove nessun alt è mai stato salvato la query falliva (ora la prova crea prima la tabella). Gli attacchi si lanciano uno alla volta, o con `SIC_WEBHOOK` diverso |
| Una funzione di un'estensione PHP non richiesta dall'installatore (`iconv()`) chiamata senza `function_exists` | su un hosting che non ce l'ha (Hostcare) l'installazione si ferma a metà con "Call to undefined function" (2.29.1). Le estensioni fuori dalla lista dei requisiti si usano solo con una riserva; si prova con `php -d disable_functions=<funzione>` |
| Un agente in sottofondo quando il contenitore si riavvia | l'agente muore senza resoconto e non riparte da solo (8 novembre, 15:10: la 2.32.0 ferma un'ora). Nel compito: commit di lavoro ogni 20-30 minuti e un file di avanzamento (`$S/ai/AVANZAMENTO.md`); e un controllo programmato con `send_later` ogni 40 minuti che salva, rilancia un agente nuovo dall'ultimo commit e lo dice a Danilo |
| Un hosting che rifiuta il secondo file PHP scritto di fila (plumecms.it, 21 novembre 2026) | "Permission denied" con permessi e spazio a posto: il pacchetto si ferma e torna indietro. Dalla 2.40.2 il motore salta i file uguali, scrive con temporaneo e rinomina e riprova; un motore nuovo si porta da solo in un pacchetto con il solo `aggiornamenti.php` |
| Un antivirus dell'hosting (Imunify360) che segna come backdoor un file del CMS (`api/nl.php`, 21 novembre 2026) | ogni aggiornamento ne copia una versione nello snapshot, lo scanner la segna e il file dopo viene rifiutato con "Permission denied". Il codice dei file pubblici si scrive in forma piana: niente funzioni anonime su `$_GET`, nomi di una lettera, `base64_decode` stampato; per capire cosa succede su un hosting, `tools/diagnosi-scrittura.php` |
| Un pacchetto che porta il motore nuovo come file in `file` su un motore vecchio | il motore vecchio prima lo copia nello snapshot, e sull'hosting che rifiuta il secondo PHP di fila la copia basta a far rifiutare il motore (danilofailli.it, 28 novembre 2026). Il motore nuovo arriva in file NUOVI (il ponte `moduli/plume-motore`, 2.41.1), che non hanno copia |
| Uno script della pagina che aspetta un messaggio mandato una volta sola da un iframe al suo caricamento | se lo script arriva dopo l'iframe (file grandi prima di lui, iframe già in memoria) il messaggio si perde: la tela dell'editor restava vuota a volte sì a volte no (2.48.1). Chi aspetta chiede lui (`ping`) e chi risponde risponde sempre |
| Un colore fisso in un foglio stampato in più pagine del pannello (`versioni_confronto_css()`) | negli aspetti scuri il testo grigio sopra `--fondo-2` scende sotto 4,5:1 (Lavagna 2,72); correggerlo in una pagina sola (il palinsesto nella 3.2.0) lascia le altre rotte. Nei fogli del pannello solo variabili degli aspetti e la prova con axe nei quattro aspetti |
| Una parola uguale a una classe di `sito.css` (`fonte`, `paginazione`, `fatta`) scritta in uno script del sito | i fogli leggeri leggono le parole di tutti gli script del sito e rimettono quelle regole in ogni pagina: le pagine della 3.4.0 cambiavano di 6 righe (3.5.0, il parametro è diventato `dove`). Negli script del sito, nei nomi e nei commenti, niente parole che sono classi di `sito.css`; si confrontano al byte le pagine di prima e dopo |
| Le prove lanciate dopo mezzanotte | i seminatori (`cerca350-cli.php`, `seo310-cli.php`, `accessibile310-cli.php`) mettono articoli "oggi alle 07:00": dopo mezzanotte sono programmati e le prove della ricerca, dell'accessibilità, degli esclusi e dei link rotti danno KO falsi (3.6.0). Di notte si scrive `define('CMS_FUSO', 'Pacific/Auckland');` nel config del sito di prova, o si prova di giorno |
| `backdrop-filter` su un elemento fisso (l'header) | in Chrome sul Mac, con un'animazione nella pagina (una foto che gira), l'header a volte non viene disegnato per un fotogramma e lampeggia (segnalazione di Danilo con un video, 3.11.0). Dalla 3.11.0 `.top` e `.ed-testata` hanno il fondo pieno e niente sfocatura, anche nei temi; `prove/prova-3110-header.js` lo controlla. Il lampeggio non si riproduce nel Chromium delle prove (niente scheda grafica) |
| Il server finto del gruppo 82 degli attacchi (`SEO266_FINTO`, di partenza 9783) | se la porta è presa da un'altra prova il gruppo dà 4 KO: nelle batterie si dà `SEO266_FINTO` libero |
| La pagina di accesso della demo | il primo pulsante `submit` è "Entra nella demo": una prova che fa `click('button[type=submit]')` entra come visitatore e trova tutto spento (Aggiornamenti compreso). Si preme `form:has(#username) button[type=submit]` |
| Fidarsi del resoconto di un agente | è successo che un agente dichiarasse lavoro mai scritto su disco. Si controllano i file veri e si rifanno le prove |

## Tono con l'utente

Danilo è il proprietario e non è uno sviluppatore. Le istruzioni operative vanno
scritte passo per passo, dicendo dove cliccare e cosa deve comparire. I risultati
si riportano per quello che sono: se una cosa non è verificata, si dice.

## Second brain
Second brain: progetto plumecms

- Memoria nel repository `danilofaillii/second-brain`, cartella `plumecms/`.
- Istruzioni: skill `second-brain`. Se la skill non è installata (sessioni cloud), leggi `_sistema/skill/second-brain/SKILL.md` nel repository `second-brain` e seguila.
- A inizio sessione esegui `riprendi`. Durante il lavoro `segna`. A fine sessione `salva`.
- Non usare informazioni di altri progetti senza che Danilo lo chieda.
