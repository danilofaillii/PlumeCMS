# Manuale tecnico, capitolo 59 (console Hubble): 59.24 I due modi, Insieme e Sito (3.4.0)

Da aggiungere dopo l'ultimo paragrafo del capitolo 59. Solo nella console (addon `hubble` 2.0.0, `cms/addon/hubble/modulo.php:29`):
l'addon non sta nello zip completo né nell'aggiornamento del prodotto (vedi 60).

## 59.24.1 Il file e i punti di aggancio

- `cms/addon/hubble/includes/insieme.php` (nuovo): pallini, Insieme (contatori e tessere), elenco e pagina del modo Sito, scheda del sito,
  "Cosa fare", cronologia, dati della barra dei comandi. Caricato da `includes/pagine.php:41`.
- `includes/pagine.php:89` `hc_riquadro()`: con `$GLOBALS['hc_console_larga']` la pagina prende la classe `hc-console` (1280 px).
- `includes/pagine.php:105-109` `hc_barra()`: l'interruttore `hc_modi_html()` al posto delle voci Riepilogo e Siti (con `function_exists`
  e le voci di prima come riserva: la trappola di opcache) e, per chi è entrato e non è nell'anteprima del cliente, `hc_comandi_dati()`.
- `includes/pagine.php:542-554` `hc_pagina_sito()`: dopo i POST di sempre (invariati) la pagina è `hc_sito_pagina()` con la scheda
  `hc_scheda_html()`; `?frammento=1` (solo GET) stampa la sola scheda con `Cache-Control: private, no-store` e esce. I controlli sono quelli
  di prima (`hc_richiedi()`, `hc_sito_per_account()`): il sito di un altro è 404 anche come frammento.
- `includes/pagine.php:583` `hc_dettaglio($s, $prop, $scheda = false)`: con `$scheda` toglie la riga dell'indirizzo, i semafori grandi e il
  pulsante del rapporto del mese (stanno in cima alla scheda) e mette il titolo "Comandi diretti" sopra Aggiorna ora, Chiedi il rapporto e
  Fai una copia adesso (i comandi diretti di sempre, con Ignora la finestra). Senza `$scheda` è identico alla 3.3.1.
- `includes/riepilogo.php:103` `hc_pagina_riepilogo()`: Insieme. `includes/riepilogo.php:251` `hc_pagina_siti()`: il modo Sito senza un sito
  scelto (a destra lancio in corso, `#hc-scegli`, `hc_sezione_aggiungi()`, `hc_registro_html()`).
- `includes/lanci.php:49`: `hc_breve()` regge un rapporto salvato a metà (campi mancanti): il sito esce giallo con "Rapporto non leggibile" (categoria rapporto, pallino Online) e l'errore va nel log, invece di fermare l'elenco e Insieme, che dalla 3.4.0 stanno in ogni pagina del modo Sito;
- `includes/lanci.php:77,87`: il filtro `verdi` (livello `ok`), accettato nell'indirizzo ma non fra i filtri in vista (`HC_FILTRI` non cambia).

## 59.24.2 I pallini

`HC_PALLINI` (`insieme.php:23`) fissa l'ordine: online, certificato, aggiornamenti, sicurezza, spazio, seo (Motori). Ogni categoria di
`hc_problemi()` (l'unica fonte dei colori) va al suo pallino; quelle senza un pallino loro con `HC_PALLINO_DI` (`insieme.php:25`):
rapporto e posta a Online, dominio a Certificato, copie a Sicurezza. `hc_pallini()` (`insieme.php:38`) dà per ogni pallino il livello della
voce più grave (`hc_livello()`), il testo breve della prima voce (+N se sono di più) e le voci; senza voci verde se il sito ha dato il dato
(online controllato, certificato letto, rapporto arrivato, spazio nel rapporto), altrimenti `neutro` ("non ancora noto"). `hc_semafori()` e
`HC_SEMAFORI` non cambiano (rapporto del mese, email). `hc_pallini_html()` (`insieme.php:94`): un `<i class="hc-pl hc-pl-<liv>">` con `title`
e la frase in `.sr-solo` ("Online: da sistemare, Giù dalle ..."). Le parole dei livelli in `HC_PALLINO_PAROLA` (`insieme.php:27`).

## 59.24.3 Insieme (`/hubble/`)

Sei tessere (id di prima `hc-n-tot`, `hc-n-rossi`, `hc-n-gialli`, `hc-n-verdi`, `hc-n-agg`, più `hc-n-ultima` con `hc_ultima_ufficiale()`),
"I sei controlli" (`hc_controlli_conta()` e `hc_controlli_html()`, `insieme.php:144,152`: una riga per controllo con `data-rossi`,
`data-gialli`, `data-verdi`, la barra divisa e i numeri anche in parole, link a `/hubble/siti/?c=<controllo>`), "I siti" (`hc_tessere_siti_html()`,
`insieme.php:168`, ordine `hc_ordine_sito()`), "Da fare adesso" in un `<aside>` (codice di prima), e `<details id="hc-andamento">` con le
altre tessere (`hc-n-giu`, `hc-n-cert`, `hc-n-spazio`, `hc-n-copie`, `hc-n-dom`), il peso totale e i cinque grafici di prima (`?andamento=1`
lo apre). I siti oltre il limite restano fuori dai conti con la riga `#hc-riep-oltre`.

## 59.24.4 Sito (`/hubble/siti/`, `/hubble/sito/<sito_id>/`)

`hc_elenco_siti()` (`insieme.php:184`): etichette, filtri con i conti, `?c=` (`hc_controllo()`, solo chiavi di `HC_PALLINI`), ricerca, il
modulo `#hc-lancia` con le caselle e i quattro pulsanti di sempre, una voce `li.hc-voce.hc-sito.hc-sito-<liv>` per sito con i pallini (niente
pallini né casella per i siti ridotti: per loro l'indirizzo è un link `a.hc-url` e sotto c'è `hc_riga_ridotto()` con "Chiedi il rinnovo"), ordinate rossi, gialli, verdi, ridotti (`hc_ordine_sito()`: stessa lunghezza dell'array per i ridotti,
perché PHP confronta prima il numero di voci). I link alle schede portano con sé f, c, q, e. `hc_sito_pagina()` (`insieme.php:295`) mette
l'elenco in `#hc-lista` e la colonna destra in `#hc-destra` dentro `#hc-modo-sito-corpo` (`data-ordine` con i sito_id mostrati, classe
`hc-con-scheda` quando c'è un sito: al telefono nasconde l'elenco).

`hc_scheda_html()` (`insieme.php:409`): `article#hc-scheda` con `data-sito` e `data-nome`, "Torna ai siti" (solo sotto 900 px), il nome in un
`h2` nascosto alla vista (l'`h1` della pagina è il nome del sito), indirizzo, versione, clienti (`hc_accessi_di_sito()`); per i siti ridotti
`hc_dettaglio_ridotto()` e basta. Poi `ul#hc-striscia` (classi anche `hc-semafori hc-semafori-grandi`: le prove di prima le trovano) con sei
`li.hc-lamp.hc-sem-<liv>`; i rossi e i gialli sono `a[data-hc-apri]` verso `?apri=<controllo>#hc-cf-<controllo>` con `aria-controls` e
`aria-expanded`. I "Cosa fare" (`hc_cosa_fare_html()`, `insieme.php:312`) stanno tutti nella pagina, `hidden` tranne quello di `?apri=`; dentro le
voci di `hc_voce_problema()` e le azioni di `hc_azioni_problema()` (`insieme.php:341`): aggiornamenti verso il modulo dell'aggiornamento in blocco
con un sito (`hc_modulo_aggiorna()`, conferma con la finestra di `hubble.js` o la pagina del server) oppure "Aggiorna comunque" (`forza=1`,
seconda conferma del server), spazio verso `/hubble/siti/pulisci/`, copie verso `/hubble/siti/copia/` (`hc_modulo_conferma()`: le pagine di
conferma del server), rapporto "Chiedi il rapporto adesso" (POST diretto di sempre), online, certificato e dominio "Apri il sito", il resto
"Apri il pannello del sito". Al cliente nessun modulo, solo "Apri il sito". Poi le azioni della scheda (Aggiorna, Aggiorna comunque, Fai la copia,
Pulisci, Rapporto del mese, Aggiungi una nota verso `#note`), la cronologia (`hc_cronologia()`, `insieme.php:365`: ultimo aggiornamento del
rapporto, ultima copia, email non partite in 7 giorni, accessi da indirizzi nuovi, sito giù; al tecnico proprietario anche gli ultimi 8 comandi,
la nota con la sua data, promemoria aperti e fatti; le prime 12 dalla più recente) e `details#hc-dettagli` aperto con `hc_dettaglio($s, $prop, true)`.
Nessuna tabella e nessuna colonna nuova.

## 59.24.5 La barra dei comandi e i tasti

`hc_comandi_dati()` (`insieme.php:126`): `<script type="application/json" id="hc-comandi-dati">` con i siti di `hc_siti_di($a)` (id, nome, url,
mio = tecnico proprietario non ridotto, ridotto, da, a = `hc_da_aggiornare()`, fuori = `hc_finestra_aspetta()`) e `tecnico`; `json_encode` con
`JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT`: nessun nome chiude il blocco. Mai siti di altri.

`assets/hubble.js:146` e seguenti: annunci in `#hc-annuncio` (`aria-live`); semafori (`apri()`); passaggio senza ricaricare (`apriSito()`: fetch
di `?frammento=1`, sostituisce `#hc-destra`, aggiorna `h1`, titolo, voce segnata, `history.pushState`; `popstate` ricarica; ogni errore apre il
link normale); tasti J, K, 1-6, G, / (mai in un campo, con una finestra aperta o con Ctrl, Cmd, Alt); Ctrl+K o Cmd+K (`apriComandi()`): finestra
`role=dialog aria-modal=true`, campo `role=combobox` con `aria-activedescendant`, elenco `role=listbox`, frecce, Invio, Esc che rimette il fuoco,
Tab che resta nel campo. Comandi: Vai a Insieme, Vai a Sito, Aggiorna tutti quelli da aggiornare (solo tecnico, con almeno uno), e per sito Apri,
Aggiorna (solo `mio` con `a`), Apri il pannello (nuova scheda, solo `mio`), Rapporto del mese. "Aggiorna" costruisce un modulo nascosto con il
gettone `_ht` della pagina e `data-hc-lancia` e lo manda con `requestSubmit()`: parte la finestra di conferma di sempre (o, senza dialog, la
pagina di conferma del server). Senza JavaScript il pulsante della barra è il link `/hubble/siti/#hc-q`.

## 59.24.6 Stile

`assets/hubble.css:642` e seguenti: solo variabili del sito e dei temi della console (`--successo-rgb` spento per i verdi, `--hc-attenzione`
che nei temi è l'ambra e senza tema il viola di sempre, `--errore`). Due colonne a 360 px + resto (Sito) e resto + 340 px (Insieme); sotto
1100 px Insieme in una colonna, sotto 900 px Sito mostra l'elenco o la scheda; striscia in tre colonne (due sotto 640 px). Bersagli di almeno
44 px. `.hc-pagina [hidden]{display:none!important}`.

## 59.24.7 Prove

`prove/prova-hubble-340.js` (96 controlli, vedi `prove/LEGGIMI.md`), gruppo di attacchi `prove/attacchi-340-h.js`. Adattata `prove/prova-hubble-253.js`
(titolo di Insieme, voce Sito, tessere 8, "Andamento" aperto prima dei grafici).
