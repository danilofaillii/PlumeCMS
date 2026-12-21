## 107. L'accessibilità controllata e dichiarata dal sito (3.16.0)

Impostazioni > Accessibilità (solo amministratore). Il sito controlla da sé le pagine pubblicate, gli articoli pubblicati, header, footer,
popup e form come li vede chi visita, dà un punteggio per pagina e in totale, tiene lo storico, prepara la dichiarazione di accessibilità
(pagina vera dell'editor, in bozza) e un rapporto stampabile per il cliente. Niente librerie: PHP con `DOMDocument` e `DOMXPath`.

### 107.1 File

| File | Cosa fa |
|---|---|
| `cms/includes/accessibilita.php` | motore: tabelle, giro a pezzi, analisi, contrasto, punteggio, confronto, dichiarazione |
| `cms/admin/accessibilita.php` | la pagina del pannello (azioni `controlla`, `auto`, `dich_salva`, `dich_genera`, passo del giro in JSON) |
| `cms/admin/accessibilita-rapporto.php` | il rapporto stampabile per il cliente |
| `cms/includes/giro.php:156` | il controllo della settimana dal giro quotidiano |
| `cms/includes/attivita-piede.php:64`, `:89` | la voce "Accessibilità" nella riga in fondo alle pagine |
| `cms/admin/editor.php:158`, `cms/admin/assets/editor/editor.js:16`, `:135` | `editor.php?id=N&widget=<id>` apre l'editor con quel widget scelto e il pannello dei suoi controlli |
| `cms/admin/index.php:191`, `:221`, `:700` | riquadro `accessibilita` della bacheca (`#db-accessibilita`, avviso `#db-acc-peggio`) |
| `cms/admin/includes/admin-header.php:97` | voce di menu dopo Dati dell'attività |
| `cms/admin/assets/css/admin.css` (blocco "3.16.0") | `.acc .acc-*`, solo variabili degli aspetti |

### 107.2 Tabelle e impostazioni

`acc_tabelle()` (`accessibilita.php:62`), create da `acc_installa()` (`:94`) al primo controllo (impronta in `accessibilita_impronta`):

- `accessibilita_controlli`: un controllo (stato `in_corso`/`finito`, `da_solo`, punteggio, `seri`, `medi`, `lievi`, `voci`, date). Tenuti
  `ACC_STORICO` (52).
- `accessibilita_pagine`: una riga per voce controllata (chiave tipo:id, titolo, indirizzo, punteggio, problemi in JSON, al massimo
  `ACC_PROBLEMI_PAGINA` 60). Il dettaglio resta per gli ultimi `ACC_PAGINE_TENUTE` (3) controlli finiti.

Impostazioni: `accessibilita_giro` (stato del giro a pezzi), `accessibilita_auto` ('1' di partenza: controllo della settimana acceso),
`accessibilita_volte` (limite: 6 controlli a mano ogni 10 minuti, `acc_permesso()` `:170`), `accessibilita_dichiarazione` (i campi della
scheda guidata, JSON), `accessibilita_impronta`.

Senza un controllo fatto nessuna tabella esiste, nessuna query parte dalla bacheca (la lettura parte solo se l'impronta c'è) e il sito
pubblico non cambia: la voce nel piede esce solo con la dichiarazione pubblicata.

### 107.3 Come si controlla una voce

`acc_elenco()` (`:188`) fa l'elenco: pagine e articoli pubblicati, i modelli pubblicati di header e footer, i popup attivi, la riga
`sito` (controlli di tutto il sito). `acc_voce()` (`:227`) disegna la voce **dentro la richiesta**, con le viste del sito (`vista_*_editor`,
`modelli_disegna`, `popup_html`), senza chiamate HTTP: nessun loopback, funziona anche su hosting che lo bloccano. `acc_html_finito()`
(`:276`) passa l'HTML in `sito_html()` dove c'è, così le correzioni automatiche della 3.1.0 (`accessibile-html.php`, alt dei Media) contano.

`acc_analizza_html()` (`:348`) guarda il DOM e attribuisce ogni problema al widget: l'antenato con la classe `ed-<id>` (`acc_widget_di()`
`:329`). Gli elementi nascosti (`hidden`, `aria-hidden`, `display:none` in linea) si saltano (`acc_nascosto()` `:320`). I codici sono in
`ACC_CODICI` (`:36`) con titolo, gravità (`s` serio, `m` da sistemare, `l` da guardare), cosa vuol dire e come si sistema:

| Codice | Regola |
|---|---|
| `alt_manca`, `alt_vuoto`, `alt_file` | `<img>` senza alt; alt vuoto nei widget di foto (Immagine, Galleria, Riquadro con immagine, Carosello di immagini); alt uguale al nome del file |
| `campo_etichetta`, `campo_segnaposto` | campo senza `<label>`, `aria-label` o `aria-labelledby`; campo con solo il segnaposto |
| `h1_manca`, `h1_doppio`, `titoli_salto` | nessun H1, più di un H1, salto di livello (anche con `aria-level` del livello Automatico) |
| `link_vuoto`, `pulsante_vuoto` | link o pulsante senza nome calcolato (`acc_nome()` `:301`: testo, alt delle immagini, aria-label, title) |
| `link_ambiguo`, `link_ripetuto` | "clicca qui", "leggi di più", "qui"...; stesso testo verso indirizzi diversi |
| `video_sottotitoli`, `video_esterno`, `iframe_titolo` | `<video>` senza `<track kind=captions|subtitles>`; iframe di un servizio di video (da controllare a mano); iframe senza `title` |
| `tabella_intestazioni` | `<table>` con più di una riga e nessun `<th>` |
| `contrasto` | dall'albero dell'editor, non dal CSS: vedi 107.4 |
| `lingua`, `colori_tema` | dalla riga `sito`: `lang` di `<html>` del tema attivo; colori del sito sotto 4,5:1 sul fondo (`acc_controlli_sito()` `:559`) |

H1 e titoli si controllano solo su pagine e articoli (non su header, footer, popup).

### 107.4 Il contrasto

Il CSS completo del sito non si calcola in PHP. `acc_contrasto_albero()` (`:515`) cammina l'albero dell'editor: per ogni widget di testo con
un colore scritto (`colore`, `colore_titolo`, `colore_testo`...) cerca il fondo pieno più vicino risalendo colonna e sezione
(`acc_sfondo_elemento()` `:490`: `sfondo` colore o, con lo sfondo `avanzato`, `sfondo_g`). Gradienti, immagini e video come fondo si
saltano (niente falso allarme); senza fondo scritto vale il fondo del sito da `design_valori()`, con i colori già corretti da
`accessibile_colori_corretti()` della 3.1.0 (`acc_colori_globali()` `:459`). Soglie `ACC_CONTRASTO` 4,5 e `ACC_CONTRASTO_GRANDE` 3 (titoli
da 24 px, o 19 px grassetto). I colori `var(--...)` del tema si risolvono con i valori globali; quelli che non si risolvono si saltano.

### 107.5 Il giro a pezzi

`acc_giro_avvia()` (`:604`) crea il controllo `in_corso` e scrive l'elenco in `accessibilita_giro`. `acc_giro_passo($secondi, $max)`
(`:622`) controlla voci finché non passano `$secondi` (8 dal pannello, `ACC_SECONDI`; 40 dal giro quotidiano, `ACC_SECONDI_GIRO`) sotto il
blocco `GET_LOCK('plume_acc_' . md5(DB_NAME . '|' . DB_PREFIX))`, così due schede o pannello e cron non controllano insieme. Ritorna
`{fatte, totale, testo, finito}`. `acc_giro_chiudi()` (`:667`) somma, calcola il punteggio, toglie i controlli oltre lo storico e il
dettaglio oltre i tre ultimi.

Il pannello riusa il motore dei giri di `admin/assets/contatti.js` (`[data-nl-giro]`, la barra e "Riprendi"): POST con `Accept:
application/json` a `accessibilita.php` (azione `passo`, CSRF), ricarica la pagina alla fine. Senza JavaScript ogni invio del modulo fa un
passo e torna alla pagina.

Un giro lasciato a metà riprende dal punto dov'era (dal pannello o dal giro quotidiano). Prova con 300 pagine: `prova-3160-acc.js` con
`max` 40 voci per pezzo, otto pezzi, nessun pezzo oltre il tempo.

### 107.6 Il punteggio

`acc_punteggio()` (`:587`): per ogni voce 100 meno i pesi `ACC_PESI` (serio 12, da sistemare 5, da guardare 1) per ogni tipo di problema,
contato al massimo tre volte (dieci immagini senza alt in una pagina pesano come tre), mai sotto 0. Il totale (`acc_giro_chiudi()`) è la
media delle voci, meno 10 per ogni problema serio di tutto il sito (lingua, colori del tema). È una misura dei problemi trovati, non un
certificato: lo dicono il pannello e il rapporto.

### 107.7 Il controllo della settimana e la bacheca

`acc_giro_quotidiano($completo)` (`:695`), chiamato da `giro.php:156` dentro un `try`: con `accessibilita_auto` a '1', se un giro è a metà
lo continua, altrimenti se l'ultimo controllo ha più di `ACC_OGNI` (7 giorni) ne avvia uno `da_solo`. Il registro del giro ha la riga
"Accessibilità: ...". Siti aggiornati: il controllo della settimana parte acceso, le tabelle nascono al primo giro.

`acc_confronto()` (`:710`) dice sistemati e nuovi fra due controlli (chiave: voce, codice, widget, dettaglio). `acc_peggiorato()` (`:726`)
dice se i seri sono aumentati o il punteggio è sceso di almeno 3: la bacheca mostra `#db-acc-peggio`.

### 107.8 La dichiarazione di accessibilità

`acc_dich_dati()` (`:748`) legge la scheda (chi firma dalla ragione sociale dei Dati dell'attività, `attivita_dati()`; email dei Dati
dell'attività o della posta). `acc_dich_salva()` (`:770`) valida: email valida o vuota, giorni 1-90, form solo fra quelli esistenti, testi
puliti e tagliati. `acc_dich_albero()` (`:804`) fa l'albero dell'editor (titoli e Testo) sul modello europeo: stato di conformità, contenuti
non accessibili (quelli trovati dall'ultimo controllo, raggruppati per tipo, più quelli scritti a mano), alternative, metodo
(autovalutazione con i controlli automatici del sito, che non coprono tutti i criteri WCAG 2.1 AA), data di preparazione e di revisione,
come segnalare (form scelto, email, telefono) e i giorni per rispondere. Niente promesse di rispetto della legge.

`acc_dich_genera()` (`:858`) crea la pagina `/accessibilita/` **in bozza** la prima volta; se esiste già la aggiorna con una versione
salvata dell'editor (`editor_salva()` salva la versione in `editor_versioni`), così la versione di prima si rimette da Versioni; se è pubblicata la pubblicazione resta (scelta:
"Aggiorna la dichiarazione" è un pulsante solo). Lo stato di conformità suggerito (`acc_stato_suggerito()` `:734`) è solo il valore di
partenza della scelta: decide l'amministratore.

`acc_dichiarazione_link()` (`:883`) dà il percorso solo se la pagina è pubblicata. `attivita_piede_accessibilita()`
(`attivita-piede.php:89`) aggiunge `<li class="ap-accessibilita">` alla riga in fondo alle pagine, anche con la riga legale spenta o senza
dati legali, e non la aggiunge se il footer ha già un link alla stessa pagina. Senza dichiarazione pubblicata il sito esce identico al byte.

### 107.9 Il rapporto per il cliente

`accessibilita-rapporto.php`: documento a sé, con una tavolozza chiara sua (è un foglio da dare al cliente, non una pagina del pannello),
nome, indirizzo e logo del sito (`design_valori()['sito']['logo']`), punteggio, grafico dello storico in SVG con `<title>` e `<desc>` e i
numeri scritti sopra i punti, barre per tipo di problema con i numeri accanto, sistemati e da sistemare (le prime 40 voci), la nota che il
controllo non attesta il rispetto della legge, "Stampa o salva in PDF" (`data-al-clic="print()"` di `pannello.js`), `@media print`. Al
telefono non scorre di lato (provato a 390 px).

### 107.10 Sicurezza

Pagine solo amministratore (`require_login()` e controllo del ruolo); ogni POST con CSRF; il passo in JSON ammette solo POST; il controllo a
mano ha il limite di 6 ogni 10 minuti; i titoli e i testi dei problemi escono sempre con `h()`; il dettaglio di un problema è tagliato a 140
caratteri e non porta mai HTML; `&widget=` accetta solo `[a-z0-9]{1,20}`; la scheda della dichiarazione accetta solo un form esistente e
un'email valida. Gruppo 118 degli attacchi (`prove/attacchi-3160-acc.js`, 25): redattore e anonimo fuori, CSRF, metodo, limite, titolo con
`<img onerror>` nei problemi e nel rapporto, email e form finti, giorni fuori scala, `widget` con caratteri vietati, nessuna dichiarazione
pubblicata da sola, versione salvata all'aggiornamento.

### 107.11 Cosa trova axe-core e il CMS no (e viceversa)

Confronto fatto da `prova-3160-acc.js` (axe-core 4.10.2 nel browser, `bypass` della CSP) sulle pagine del kit Attività e sulla pagina
seminata con i problemi:

- **axe sì, il CMS no**: `region` (contenuti fuori dai punti di riferimento `main`, `nav`, `header`, `footer`; moderato), sulle pagine
  del kit. Il CMS non lo controlla: dipende dal tema e dal modello di header e footer, non dal widget, e non ha una correzione nel pannello.
  Restano fuori anche tutte le regole che vogliono il CSS calcolato dal browser (contrasto su fondi di temi con gradienti o foto, elementi
  nascosti dai fogli), il fuoco della tastiera, l'ordine di lettura, ARIA usata male dentro un widget HTML scritto a mano.
- **Tutti e due**: `image-alt` (`alt_manca`), `label` (`campo_etichetta`), `color-contrast` (`contrasto`, solo dove il colore è scritto nel
  widget), `heading-order` (`titoli_salto`).
- **Il CMS sì, axe no**: `link_ambiguo` ("clicca qui"), `alt_file`, `alt_vuoto` su foto che non sono decorazione, `link_ripetuto`,
  `video_esterno` (da controllare a mano), `campo_segnaposto`, `h1_doppio` nelle pagine fatte con l'editor, e il controllo dei colori del
  tema su tutto il sito.

### 107.12 Prove

- `prove/prova-3160-acc.js <base> <cartella del CMS> [axe.min.js]` (57): sito col kit Attività, problemi seminati con
  `prove/acc3160-cli.php semina` (immagine senza alt, campo senza etichetta, due H1, H4 dopo H2, "clicca qui", testo #c8c8c8 su bianco),
  ogni problema sul widget giusto, "Apri nell'editor sul widget" apre l'editor con quel widget scelto, dichiarazione in bozza con i campi,
  link nel piede solo dopo la pubblicazione, rapporto senza scorrimento di lato a 390 px, giro a pezzi su 300 pagine, controllo della
  settimana acceso e spento, avviso della bacheca, confronto con axe.
- `prove/acc3160-cli.php`: `semina`, `molte N`, `togli-molte`, `giro`, `avvia`, `passo`, `ultimo`, `peggiora`, `quotidiano`, `indietro`,
  `dich-stato`, `pubblica-dich`, `titolo`, `impostazione`, `togli` (toglie tabelle, impostazioni e pagine della dichiarazione).
- `prove/attacchi-3160-acc.js`, gruppo 118 in `tools/sicurezza-prova.js`.
