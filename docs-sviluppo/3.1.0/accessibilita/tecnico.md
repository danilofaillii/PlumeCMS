# Accessibilità e telefono (3.1.0, pacchetto A)

I due rapporti di analisi automatica (segnalazione di Danilo) davano gli stessi difetti su due siti diversi: campi obbligatori
senza segno, titoli che saltano livelli o vuoti, menu e regioni con lo stesso nome, `li` con un ruolo non ammesso nei caroselli,
contrasto sotto 4,5 a 1, bersagli piccoli e testo piccolo al telefono, scorrimento di lato. Sono difetti del prodotto e la
correzione vale per ogni tema. Principio: **una pagina esce come prima tranne le correzioni volute**; i titoli cambiano solo
per i lettori di schermo (`aria-level`, tag e misura uguali).

## 1. Il passo finale sulla pagina (`cms/includes/accessibile-html.php`)

Chiamato una volta da `sito_html()` (`cms/sito/index.php:82-84`) dopo `media_alt_applica()` e prima di `cms_con_cartella()`:
vale per ogni pagina del sito pubblico, anche quelle degli addon (Vetrina, Prenotazioni, Area riservata, Test, Eventi,
Recensioni, Corsi, preventivo del CRM passano tutte da `sito_html()`). Le pagine pronte (2.63.0) salvano l'HTML già passato.

- `accessibile_fuori_dagli_script()` (`:22`): applica un callback solo fuori da `script`, `style`, `textarea`, `template`,
  `noscript` (preg_split con i blocchi come delimitatori). Ogni `preg_replace_callback` del file ha `?? $pezzo`: un errore di
  PCRE lascia il pezzo com'era, la pagina non si svuota mai.
- `accessibile_html()` (`:35`): moduli (solo se c'è `<form`), titoli, punti di riferimento, dentro un `try`.
- `accessibile_titoli_fissi()` (`:47`): aggiunge `data-liv-fisso` ai titoli di un pezzo di HTML (mai dentro script, textarea,
  template). Il segno lo toglie sempre `accessibile_titoli()`.
- `accessibile_moduli()` (`:54`): per ogni `<form>...</form>` con almeno un `required` (e senza `data-senza-obbligatori`):
  `aria-required="true"` su `input`, `select`, `textarea` con `required` (non `hidden`); se c'è un campo non a pallino e il modulo
  non ha `role="search"`, in testa al modulo `<p class="obbl-nota">I campi con <span class="obbl-segno">*</span> sono
  obbligatori.</p>`. Il contenuto dei `textarea` si mette da parte prima (`\x01N\x01`) e torna alla fine: un `<form>` scritto
  dentro un textarea non si tocca. L'asterisco lo disegna il CSS (punto 4).
- `accessibile_titoli()` (`:84`): il livello automatico. Una pila di `[livello di partenza, livello in uscita]`: per ogni titolo
  si tolgono dalla pila i livelli di partenza maggiori o uguali; con `data-liv-fisso`, con un `aria-level` già scritto o con la
  pila vuota esce com'è; altrimenti `min(partenza, ultimo in uscita + 1)` (mai sotto 2 per un titolo che non è h1). Se cambia,
  `aria-level` sul tag. Un titolo senza testo, senza immagine con alt e senza `aria-label` diventa un `div` con gli stessi
  attributi (classi e misura uguali).
- `accessibile_ruolo()` (`:114`) e `accessibile_riferimenti()` (`:126`): nav, aside, section/form con nome, `role` di punto di
  riferimento. Il nome viene da `aria-label` o dal testo degli id di `aria-labelledby` (un giro solo sui tag aperti con un id
  citato, poi il testo dal punto del tag: un'espressione con il contenuto su tutti gli id di una pagina lunga supera i limiti di
  PCRE). Dal secondo con lo stesso ruolo e nome: `aria-label="Nome 2"` (in entità), `aria-labelledby` tolto. Senza nome: Menu,
  Riquadro, Ricerca e il numero.

Dove nasce `data-liv-fisso`:
- widget con un livello scelto a mano: `cms/includes/editor.php:493-506` (in `editor_disegna_elemento_widget`, fuori
  dall'anteprima). Un livello salvato uguale al tag di partenza di prima (`auto_tag`, per esempio l'H2 del Titolo nei kit e in
  tutte le pagine fino alla 3.0.0) vale come Automatico: prima non c'era modo di distinguerlo da una scelta. I widget Testo e
  HTML sono sempre fissi (i titoli li ha scritti chi scrive);
- corpo degli articoli e delle pagine senza editor: `cms/sito/viste.php:289-291` (`vista_articolo`) e `:366-370`
  (`vista_pagina_generica`); widget Testo del contenuto: `cms/includes/editor-widget-tema.php:288-295`;
- `sito_senza_segni_titoli()` (`cms/includes/sito-dati.php:205-209`) toglie il segno dai tre rami editor di
  `sito_html_contenuto()` (`:191`, `:194`, `:200`): feed, ricerca, SEO e AI non lo vedono mai.

## 2. Il livello "Automatico" nei widget

Nuova chiave dei controlli `'auto_tag'`: `editor_valori()` (`cms/includes/editor.php:282-284`) trasforma il valore `auto` nel tag di
prima, quindi il disegno dei widget non cambia. Tendine con `'auto' => 'Automatico (consigliato)'` e predefinito `auto`:
`cms/includes/editor-widget.php:160` (Titolo, con l'aiuto), `:361`, `:490`; `ewx_livello()` (`editor-widget-extra.php:191`);
`wc_livello()` (`editor-widget-coinvolgere.php:102`); `wt_livello()` (`editor-widget-contenuti.php:67`);
`editor-widget-coinvolgere-b.php:274`; `editor-widget-sedi.php:116`; `editor-widget-zone.php:19`. Non cambiati: il titolo
della pagina (`editor-widget-tema.php`, sempre h1) e "Tipo di testo" degli effetti (un `p`).

Menu: `etichetta_aria` di partenza vuota (`editor-widget-tema.php:161`): vuota = il nome del menu (`:200`).

Caroselli: `ewx_carosello_html()` (`editor-widget-extra-b.php:85-89`) scrive `div.ew-car-traccia tabindex="0"` e
`div.ew-car-voce role="group"` al posto di `ul`/`li`: stessi nomi di classe, quindi stesso aspetto.

Riquadro con icona: il link dell'icona ripete quello del titolo, ora `tabindex="-1" aria-hidden="true"`; senza titolo prende un
`aria-label` dal testo (`editor-widget-extra-a.php:46-52`).

## 3. Il contrasto (`cms/includes/accessibile-colori.php`)

- `accessibile_colori_corretti()` (`:95`): i colori di testo di Stile del sito (Testo, Secondario, Testo attenuato `testo-2`,
  Testo discreto `testo-3`; i due ultimi con il valore di sito.css se un tema li toglie) contro gli sfondi di
  `accessibile_sfondi()` (`:68`: Sfondo del sito, colore della scheda Sfondo, Sfondo secondario, i vetri con il 4,5% di inchiostro).
  Sotto 4,5 a 1 `accessibile_colore_leggibile()` (`:48`) cerca a passi dell'1% verso il bianco e verso il nero il primo colore a 4,6
  e tiene la direzione che cambia meno.
- `accessibile_colori_css()` (`:123`): `--g-colore-<id>`, `--ciano-rgb` per il Secondario, `--testo-2`/`--testo-3`. Agganciato in
  `design_css()` (`cms/includes/design.php:727-729`), quindi nel `<style id="g-css">` di ogni pagina e nell'anteprima. Il valore
  salvato non cambia.
- Avviso in Stile del sito > Colori globali: `cms/admin/design.php:225-232` (`#dg-contrasto`, `role="status"`), con scelto, in
  uscita, rapporto prima e dopo e lo sfondo peggiore.
- Partenze: `testo-3` `#768197` (era `#6f7a92`) in `design.php:110`, `editor-controlli.php:167`, `sito.css:10`; Aria
  `testo-3` `#676d7b` (`temi/aria/stile.json:24`), Bottega `#756557` (`temi/bottega/stile.json:24`); Aria e Bottega hanno
  `--errore` e `--successo` scuri (`temi/aria/tema.css:2`, `temi/bottega/tema.css:2`: prima ereditavano quelli chiari di Cosmo).
- Infografiche: le 15 regole `color:var(--c)`, le 9 `color:var(--c2)` e le 18 `background:var(--c)` del blocco delle
  infografiche di `sito.css` (righe 538-809) leggono `var(--c-testo,var(--c))`, `var(--c2-testo,var(--c2))`,
  `var(--c-pieno,var(--c))`: **righe esistenti cambiate apposta** (erano loro il difetto). Le classi `igx-c-*` (blocco 3.1.0)
  prendono `--ig-<c>-t` (testo sulla carta e sulla tinta), `--ig-<c>-2-t`, `--ig-<c>-p` (pieno sotto il testo bianco).
  `accessibile_ig_righe()` (`accessibile-colori.php:191`) li calcola dalla tavolozza (`accessibile_ig_risolvi()` `:161` risolve
  esadecimali, `var(--ig-x)` e `color-mix(in srgb,...)`): i valori di Carta stanno scritti nel blocco 3.1.0 di sito.css,
  quelli di un tema li aggiunge `temi_ig_css()` (`cms/includes/temi.php:314-316`, tutti, anche quelli uguali, perché quelli di
  Carta non valgono per i suoi colori). Le superfici `titolo`, `testo`, `muto` si correggono sul posto (Carta: `--ig-muto`
  `#816654`, era `#9c7b65`). Un colore libero di una voce: `accessibile_ig_libero()` (`:149`) dentro lo style, da `igx_col()` e
  `igx_col_fisso()` (`editor-widget.php:1127-1138`) e `igs_c()` (`editor-infografiche.php:317`).
- Invito all'azione: pulsante di partenza `ig:rosso-2` (era `ig:rosso`, 3,6 a 1 con il bianco), `editor-widget.php:490`.
- `sito.css:204`: `.corpo a:not([class])` (**riga esistente cambiata**): i link dei widget dentro il contenuto (Testo del contenuto
  nei modelli delle pagine) non diventano più ciano sopra i loro sfondi; i link scritti nel testo non hanno classi e restano ciano.

- `cms/sito/assets/locali.css:11` (**riga esistente cambiata**): `a:not(.btn)` nei widget dei locali, prima `.wl-bv a{color:inherit}`
  vinceva su `.btn-viola` e il pulsante "Salva in rubrica" del Biglietto da visita usciva col colore del testo (in Inverno 1,9 a 1).
  Ora i pulsanti dentro quei widget hanno il colore dei pulsanti del tema, in tutti i temi.

## 4. Il CSS (blocco `/* 3.1.0 accessibilita: ... */` in fondo a `cms/sito/assets/sito.css`, da riga 887)

Asterisco (`content:" *" / ""`, il testo alternativo vuoto: si vede e non si legge) su `label > span:first-child` del campo
obbligatorio, sulla casella e su `label + campo`; `.obbl-nota`; `.salta` nascosto con clip e visibile a 44 px al fuoco; valori
di Carta delle infografiche e regole `igx-c-*`; `button.btn` senza il fondo del browser e `.btn[hidden]` nascosto (il pulsante
"Stampa l'orario" usciva grigio anche nascosto); colori ufficiali dei social nella versione scura che i temi usano già;
percentuale della barra nascosta finché la barra non si riempie; parole del Testo che si rivela al 55% (era 22%); campo
dell'importo libero del buono regalo con il bordo tratteggiato invece dell'opacità. Sotto 768 px: `.ed-sezione{overflow-x:clip}`,
zona servita all'84%, bersagli di 44 px (pulsanti, campi, menu, briciole, filtri, paginazione, link dei riquadri, frecce e pallini
dei caroselli con il punto disegnato da `::before`, chiudi dell'avviso, sommario, condividi), 16 px per pulsanti, menu, piede,
briciole, etichette dei moduli, ruoli delle testimonianze, prezzi, date degli articoli, 14 px per occhielli e nastri. Le regole
del telefono hanno `html` davanti: `widget.css` e i fogli dei widget arrivano dopo `sito.css`.

## 5. Prove

- `prove/prova-310-accessibilita.js`: per ogni tema (anteprima `?preview=1&tema=`) home, contatti, servizi, blog, articolo e la
  pagina dei widget a 1280 e 390: axe-core 4.10.2 (zero critiche e serie, `aria-allowed-role`, `landmark-unique`,
  `heading-order`, `empty-heading`, `color-contrast` a zero), quote di bersagli piccoli (< 10%) e testo sotto 16 px (< 15%)
  sulle pagine del kit, scorrimento di lato, moduli (aria-required, asterisco, riga) nei Contatti e nella pagina dei widget,
  `MODULI_PIU` per le pagine degli addon.
- `prove/accessibile310-cli.php`: pagine e articoli di prova, colori di Stile del sito, il passo su un file.
- `prove/attacchi-310-accessibilita.js`, gruppo nuovo per `tools/sicurezza-prova.js`. **Riga da agganciare** (dopo il gruppo 95):

```js
  // === 96. (3.1.0) accessibilità e telefono: le prove stanno in prove/attacchi-310-accessibilita.js.
  if (DIR && fs.existsSync(path.join(__dirname, '..', 'prove', 'attacchi-310-accessibilita.js')))
    await require('../prove/attacchi-310-accessibilita.js')({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post });
  else console.log('--  3.1.0, accessibilità: saltato (serve CMS_DIR e prove/attacchi-310-accessibilita.js)');
```

## 6. Limiti

- Restano sotto 4,5 a 1, solo nella pagina di prova con tutti i 159 widget (non nelle pagine del kit): in **Autunno** i pulsanti
  dei widget di coinvolgimento (`coinvolgere.css`: testo `#fff` scritto fisso su `--primario-scuro`, 3,5 a 1, 10 elementi) e in
  **Rosso** i fondi velati dei widget dei locali, del vendere e del coinvolgere (velo nero o rosso sopra lo sfondo `#ff0000` del
  tema, testo nero: 3,5-3,7 a 1, 130-150 elementi). Correggerli vuole un colore "testo sul primario" per tema (proposta: variabile
  `--su-primario` nei temi, letta da `coinvolgere.css`) e, per Rosso, un ripensamento dei veli: tocca file di altri gruppi, non fatto.

- Un colore scritto a mano in un widget (Stile > colore del testo) non passa dal correttore: è una scelta di chi costruisce.
- Le misure del correttore delle infografiche suppongono la tinta al 24% (in `sito.css` è al 16% sul bianco della tavolozza).
- Il livello automatico guarda l'ordine nel documento: una sezione nascosta al telefono conta lo stesso.
