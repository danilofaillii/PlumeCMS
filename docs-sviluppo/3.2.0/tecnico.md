## 84. Il palinsesto delle pagine (3.2.0)

Per una pagina fatta con l'editor visuale si preparano **versioni programmate**: copie intere dell'albero dell'editor che escono al
posto della pagina di sempre fra una data di inizio e una di fine (facoltativa), e se si vuole solo in certi giorni della settimana e
in certe fasce orarie. Indirizzo, titolo e descrizione per Google, canonical, JSON-LD, menu, header e footer restano quelli della
pagina: cambia solo il disegno del corpo. È nucleo e gratis: le licenze della 2.68.0 (`includes/limiti.php`, blocchi `pubblico`,
`automazioni`, `squadra`, `vendite`, `white_label`) non riguardano il builder, quindi niente lucchetto.

### 84.1 La tabella

`{prefisso}palinsesto` (`includes/palinsesto.php:38`, `palinsesto_installa()`; utf8mb4, InnoDB), creata la prima volta che serve
(pannello Palinsesto, editor, Pulizia), con l'impostazione `palinsesto_schema` = `PALINSESTO_SCHEMA` (`:26`, oggi `3.2.0-1`).

| Colonna | Cosa |
|---|---|
| `id`, `tipo` (`pagine`), `contenuto_id` | la versione e la pagina di cui è versione (`tipo` lascia la porta aperta ad altri contenuti) |
| `nome` | il nome che vede solo l'amministratore (150 caratteri, senza caratteri a 4 byte) |
| `struttura`, `compresso` | l'albero dell'editor; oltre 64 KB (`PALINSESTO_COMPRIMI_OLTRE`) `gzcompress` + base64 con `compresso` = 1 (`:145-155`): resta testo, così copia, snapshot e cambio di database, che scrivono i valori come stringhe SQL, lo portano intatto |
| `dal`, `al` | inizio e fine (fine esclusa: è il momento in cui torna la pagina di sempre); `al` NULL = senza fine |
| `fasce` | NULL = sempre fra le date; altrimenti JSON `{"giorni":[0..6],"fasce":[{"da":"HH:MM","a":"HH:MM"}]}` (0 = domenica, fino a `PALINSESTO_MAX_FASCE` = 4 fasce, "a" fino a 24:00, nessuna fascia = tutto il giorno nei giorni scelti) |
| `stato` | `programmata` (esce) o `bozza` (non esce mai) |
| `base_impronta`, `base_struttura`, `base_compresso` | l'albero della pagina di sempre quando la versione è nata (o è stata riallineata): servono all'avviso delle correzioni |
| `cestino` | la versione segue la pagina nel cestino |

`palinsesto_ricalcola()` (`:67`) tiene nell'impostazione `palinsesto_n` quante versioni programmate fuori dal cestino ci sono e svuota le
pagine pronte (`palinsesto_svuota_pronte()`, `:76`); la chiamano tutte le funzioni che scrivono. `palinsesto_n()` (`:82`) legge
l'impostazione: con 0 il sito non apre mai la tabella.

### 84.2 Che cosa esce adesso

- **L'ora**: `palinsesto_adesso()` (`:128`). Nell'anteprima di un amministratore (`palinsesto_anteprima_al()`, `:103`: `SITO_ANTEPRIMA` più
  `palinsesto_e_admin()`, `:115`, che rilegge il ruolo nel database) vale `?palinsesto_al=AAAA-MM-GGTHH:MM`; altrimenti, solo per le
  prove, la costante `CMS_PALINSESTO_ADESSO` del config (con `CMS_PALINSESTO_DA` l'orologio di prova cammina con quello vero); altrimenti
  `time()`. Un `palinsesto_al` di chi non è amministratore o scritto male si ignora: esce la pagina di sempre, senza barra.
- **Quale versione**: `palinsesto_vale()` (`:251`) controlla date, giorni e fasce; `palinsesto_attiva()` (`:329`) fra le programmate
  della pagina (`palinsesto_programmate_di()`, `:242`, una sola query per richiesta con le colonne leggere, `palinsesto_programmate()`,
  `:226`) prende quella che vale, e fra più (non dovrebbe succedere) quella cominciata per ultima.
- **Sul sito**: `vista_pagina_editor()` (`sito/viste.php:385-390`) chiama `palinsesto_vista()` (`:366`) e, se torna qualcosa, mette
  `[html, css, faq]` in `$c['editor_disegno']`, il disegno già calcolato che `sito_pagina_editor()` usa. Le domande frequenti (FAQPage del
  JSON-LD) restano quelle della pagina di sempre: titolo, meta, canonical e JSON-LD sono identici prima, durante e dopo (lo controlla
  `prove/prova-320-palinsesto.js`, gruppo 4). `$GLOBALS['palinsesto_uscita']` dice quale versione è uscita.
- **Pagine pronte** (2.63.0): `palinsesto_vista()` chiama `pp_scade()` con il tempo che manca a `palinsesto_prossimo_cambio()` (`:337`:
  inizi, fini e bordi delle fasce nei prossimi 9 giorni), quindi la copia salvata non sopravvive al cambio. Ogni scrittura svuota.
- **Anteprima a un momento**: il pannello (`admin/palinsesto.php:35-41`, "Guarda il sito il giorno...") manda con un 302 a
  `<pagina>?preview=1&palinsesto_al=...`; `sito/index.php:92-93` passa l'HTML a `palinsesto_html_anteprima()` (`:395`), che aggiunge il
  momento ai link interni (non a file, `admin`, `uploads`, `temi`, `api`) e mette in fondo allo schermo la barra
  `.pal-anteprima` (fissa in basso, per non coprire una testata fissa). Con `preview` le pagine pronte non servono niente.
- **Senza versioni** la pagina è identica al byte e senza query in più (`prova-320-palinsesto.js`, gruppo 1).

### 84.3 Scrivere, controllare, conflitti

- `palinsesto_valida()` (`:506`) legge `nome`, `dal_giorno` + `dal_ora` (o `dal`), `al_giorno` + `al_ora` (o `al`), `solo_ore`, `giorni[]`,
  `fascia_da[]`, `fascia_a[]`, `stato`; rifiuta con `PalinsestoErrore` (`:497`, `campi` = errori per campo, mostrati sotto ogni campo con
  `aria-invalid`) date impossibili, anni fuori da 2000-2100, fine non dopo l'inizio, ore storte, giorni fuori da 0-6, fasce al contrario
  o accavallate, più di 4 fasce, valori a elenco. "00:00" come fine di una fascia vale 24:00. Le emoji del nome si tolgono.
- `palinsesto_conflitti()` (`:558`) confronta la versione con le altre programmate della stessa pagina con `palinsesto_sovrapposte()`
  (`:311`: date e, se ci sono, finestre di ogni giorno con `palinsesto_finestre_giorno()`, `:273`) e `palinsesto_frase_conflitto()` (`:569`)
  dice il primo punto in comune: «Si sovrappone a «Serata del 14 dicembre» lunedì 14 dicembre 2026 dalle 20:00 alle 23:00: scegli quale
  vince...». Una bozza non va in conflitto. Il Gantt segna in rosso le sovrapposizioni rimaste da dati vecchi.
- `palinsesto_crea()` (`:585`): la pagina deve essere pubblicata e fatta con l'editor (`palinsesto_pagine_scelta()`, `:483`); "Parti da" è
  `pagina` o `v<id>` di un'altra versione **della stessa pagina** (qualunque altro valore vale `pagina`). Scrive anche la prima riga in
  `editor_versioni` con l'ambito `palinsesto`. `palinsesto_aggiorna()` (`:614`), `palinsesto_sposta()` (`:626`, il trascinamento),
  `palinsesto_salva_struttura()` (`:635`, dall'editor), `palinsesto_elimina()` (`:642`).

### 84.4 Il pannello (`admin/palinsesto.php`, solo amministratore)

Voce **Pagine > Palinsesto** (`admin/includes/admin-header.php:20-21`, solo con `includes/palinsesto.php` presente). La pagina fa
`require_admin()`; ogni POST passa da `verify_csrf()` (gettone e Origin), il trascinamento da `csrf_ok()` con risposta JSON.

- **Gantt** (`:210-283`): viste Mesi (4 mesi, passo un giorno), Settimana (passo un'ora) e Giorno (passo un quarto d'ora), Prima, Oggi,
  Dopo, filtro per pagina, linea "Adesso". Una riga per pagina; dentro la riga ogni versione nella sua fila quando nel periodo si
  toccherebbe con un'altra (`$_corsie`, `$_fila`: una versione a fasce di solito copre tutto il periodo). Le versioni a fasce nelle viste
  Settimana e Giorno si disegnano a pezzi, una barra per finestra, e lì non si trascinano.
- **Trascinare** (`admin/assets/palinsesto.js`, eventi pointer): spostare la barra o tirare il bordo destro (`.pal-allunga`) manda
  `azione=sposta` con `passi` (intero fino a 4 cifre), `unita` (`giorno|ora|quarto`) e `cosa` (`sposta|allunga`) (`:48-69`); unità o
  azione sconosciute 400, versione che non c'è 404, conflitto 409 con la frase (la barra torna al suo posto e il messaggio esce nel
  riquadro `#pal-messaggio`, `aria-live`). Da tastiera: la barra è un link alla scheda, dove si scrivono le date.
- **Scheda** (`?id=`): avviso giallo delle correzioni con **Guarda la differenza** (`versioni_confronto_html()` della 2.x, intestazioni
  ricolorate in `palinsesto.css` per il contrasto sui pannelli scuri), **Porta la correzione anche qui** e **Lascia com'è**; avviso giallo
  della parola chiave; **Apri nell'editor visuale**, **Guarda il sito quando comincia**, **Versioni salvate**; il modulo
  (`admin/includes/palinsesto-modulo.php`) ed **Elimina la versione** con la finestra di conferma del pannello.
- **Nuova versione** (`?nuova=1`), **Pagine corrette dopo la copia** (`?correzioni=1`), **Guarda il sito il giorno...**.

### 84.5 L'editor

Il contenitore `palinsesto` (`includes/editor.php:570-602`, `palinsesto_contenitore()` in `palinsesto.php:791`): la stessa tela della
pagina con header e footer della pagina (`palinsesto_riga_editor()`, `:810`), permesso solo all'amministratore, fuori dai tipi dei
moduli. `editor_ambito('palinsesto')` = `palinsesto`, quindi ogni salvataggio lascia una riga in `editor_versioni` con quell'ambito
(confronto, anteprima e ripristino di Editor > Versioni: `versioni_tipo_contenitore()` in `includes/versioni.php:148`, usata alle righe
350-364, 395, 443 e in `admin/versioni.php:104`, `:174`). In `admin/editor.php` (`:68-70`, `:142`, `:186`, `:198-209`) la testata mostra
l'etichetta (`palinsesto_etichetta()`, `:823`), il pulsante **Torna al palinsesto**, e il pulsante unico **Salva la versione** (la
versione non ha bozza: salvare è subito quello che uscirà alle sue date; la pagina di sempre non si tocca mai). `editor.js:1302` tiene
l'etichetta dopo un salvataggio delle impostazioni (il nome).

### 84.6 Le correzioni della pagina di sempre

`palinsesto_base_cambiata()` (`:667`) confronta l'impronta della pagina di adesso con `base_impronta`; `palinsesto_da_allineare()`
(`:674`) le elenca, anche per l'avviso della dashboard (`admin/index.php:95-103`, solo se `palinsesto_schema` c'è).
`palinsesto_differenza()` (`:687`) dà il confronto fra la pagina quando è nata la versione e la pagina di adesso.
`palinsesto_porta_correzione()` (`:701`) porta nella versione solo le impostazioni dei widget cambiati nella pagina, e solo se è sicuro:
la pagina di sempre deve avere la stessa forma di quando la versione è nata (stessi elementi, stessi genitori, stesso ordine: niente aggiunto, tolto o spostato) e i widget da correggere non devono essere stati cambiati anche nella versione; altrimenti non cambia niente e lo
dice. Dopo, o con **Lascia com'è** (`palinsesto_base_allinea()`, `:746`), la base diventa la pagina di adesso e l'avviso sparisce.

### 84.7 La parola chiave

`palinsesto_avviso_h1()` (`:772`): se la pagina ha `keyword_target` e il primo `<h1>` disegnato della versione (`palinsesto_h1()`, `:756`)
non la contiene più mentre quello della pagina sì, un avviso giallo nella scheda. Non blocca niente.

### 84.8 Google e IndexNow

- **Sitemap**: `seo_sitemap_voci()` (`includes/seo.php:945-958`) passa la data di ogni pagina da `palinsesto_lastmod()` (`:417`): l'inizio o la
  fine dell'ultima versione **a date** già cominciata o finita, se è più recente della modifica della pagina (anche per la home, voce 0).
  Le versioni a fasce non cambiano la data: tornano ogni settimana.
- **IndexNow**: `palinsesto_giro()` (`:434`) mette in coda gli indirizzi delle pagine con una versione a date cominciata o finita
  dall'ultimo giro (impostazione `palinsesto_giro`, la prima volta le ultime 24 ore), solo pubblicate e non noindex, e risponde "N pagine cambiate" o "nessun cambio di versione" (con IndexNow spento: "sitemap aggiornata; IndexNow spento"). Lo chiamano il
  cron (`includes/cron.php:173-177`, prima dello svuotamento della coda) e il giro quotidiano (`includes/giro.php:129-133`, anche senza
  cron). Le fasce orarie no.

### 84.9 Copia, snapshot, cambio di database, cestino, Pulizia

- Copia del sito, snapshot degli Aggiornamenti e Cambia database prendono tutte le tabelle del prefisso (`SHOW TABLES`): il palinsesto
  c'è senza codice in più. Provato: dump con `agg_dump_db()` e ricaricato in un database nuovo, versione di 113 KB (compressa a 3 KB in
  base64) identica allo SHA1.
- **Cestino**: `contenuti_cestina()`, `contenuti_ripristina()` e `contenuti_elimina()` (`includes/contenuti.php:537-559`) chiamano
  `palinsesto_segui_cestino()` (`:649`), che esce subito se la tabella non è mai nata.
- **Pulizia** (`includes/pulizia.php:263`, `:616-643`): voce `palinsesto` nel gruppo database, "Versioni del palinsesto finite", propone le
  versioni finite da più di 90 giorni (minimo 30, `palinsesto_finite()`, `:838`) e al momento di cancellare le ricontrolla. Non è fra le
  voci della pulizia sicura: non si toglie mai da sola.

### 84.10 Prove

`prove/prova-320-palinsesto.js` (70 controlli, con `prove/palinsesto320-cli.php`), `prove/attacchi-320-palinsesto.js` (gruppo 100, 77
controlli), `prove/prova-ux-pannello.js` con le pagine del Palinsesto (`UX_PALINSESTO=<id>` per la scheda e la differenza). Le schermate
del capitolo 56 del manuale d'uso le rifà `docs-sviluppo/3.2.0/schermate-320.js` su un sito col kit Attività appena installato.
