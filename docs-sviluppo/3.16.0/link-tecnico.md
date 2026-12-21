# 109. Apri in una nuova scheda (3.16.0)

Richiesta di Danilo: "Aggiungi la possibilità di far aprire un link in un'altra pagina, ovunque si inserisce un link."
Dovunque il pannello chiede un link c'è la spunta **Apri in una nuova scheda**. Con la spunta il link esce con
`target="_blank"`, `rel` con `noopener` (aggiunto a quello che il link ha già: `me`, `nofollow`, `sponsored`, mai al
posto) e un testo nascosto `<span class="pl-nascosto-vista"> (si apre in una nuova scheda)</span>` prima di `</a>`, che i
lettori di schermo leggono e a vista non occupa spazio (`sito/assets/sito.css:961`; i fogli leggeri la portano nella pagina
perché la classe è nell'HTML). Senza spunta niente cambia: le pagine dei siti aggiornati restano identiche al byte.
I link verso altri siti **non** diventano da soli link in una scheda nuova.

## 109.1 Il motore: `includes/link-nuova.php`

Caricato da `includes/editor-widget.php:12` (con `is_file`: un motore vecchio senza il file va avanti).

- `LINK_NUOVA_AVVISO` (`:20`): il testo nascosto.
- `LINK_NUOVA_FUORI` (`:23`): campi col nome da link che non sono un link cliccabile, quindi niente spunta: `wn_varianti` (le
  varianti seguono la spunta del link di sempre), `video.url`, `video_capitoli.url`, `condividi.url` (l'indirizzo da
  condividere), `paga_paypal.ritorno_link` e `annulla_link` (pagine dove torna il pagamento), `social.voci.link` e
  `biglietto_visita.social.url` (i profili si aprono già sempre in una scheda nuova, come prima).
- `LINK_NUOVA_IN_PIU` (`:31`): campi link con un nome diverso dal solito: `chi_ha_scritto.link_pagina` e
  `profili.indirizzo`, `contenuto_esterno.link_privacy`, `biglietto_visita.sito`.
- `link_nuova_attr()` (`:38`), `link_nuova_avviso()` (`:46`): target, rel e testo nascosto per chi disegna a mano.
- `link_nuova_nome()` (`:51`): il nome della spunta di un campo: `link` -> `nuova` (il nome che Pulsanti e altri widget
  avevano già), ogni altro campo `<nome>_nuova`.
- `link_nuova_e_link()` (`:56`): un campo `testo` (o `url`) il cui nome finisce in `link`, `url` o `href`, fuori da
  `LINK_NUOVA_FUORI`, più `LINK_NUOVA_IN_PIU`.
- `link_nuova_campi()` (`:70`): chiamata da `editor_definizioni()` (`includes/editor-widget.php:536`) per ogni widget, nucleo
  e addon: dopo ogni campo link mette un `interruttore` "Apri in una nuova scheda" con la stessa scheda, sezione,
  condizione (`condizione`, `se`) e `'nuova_di' => <campo>`; entra anche nei ripetitori (la spunta sta nella voce). Uno
  `interruttore` `nuova` già presente accanto a `link` (Pulsanti, Elenco...) non si raddoppia: prende solo `nuova_di`, e i
  valori salvati restano validi. I campi di tipo `link` (`{url, nuova, nofollow}`) avevano già la spunta in `editor.js:1059`.
  Il valore passa da `editor_valida()` come ogni interruttore: solo sì o no.
- `link_nuova_coppie()` (`:90`): le coppie [indirizzo, spunta] di un widget, in ordine, voci comprese.
- `link_nuova_widget()` (`:142`): chiamata da `editor_disegna_elemento_widget()` (`includes/editor.php:512`) sull'HTML di
  ogni widget. Strada veloce: nessuna spunta accesa e nessun testo formattato con `_blank` -> l'HTML torna identico. Altrimenti
  per ogni `<a href>` cerca l'indirizzo fra le coppie (`link_nuova_chiavi()`, `:129`: entità decodificate e cartella del sito
  tolta), e con la spunta `link_nuova_a()` (`:109`) aggiunge `target="_blank"` (se manca), `noopener` al rel (o `rel="noopener"`)
  e il testo nascosto, se il link non lo ha già. Lo stesso indirizzo con spunte diverse in due voci: si seguono in ordine.
- `link_nuova_ricco()` (`:123`): nei testi formattati (`ricco`) ogni `<a target="_blank">` prende il testo nascosto.

## 109.2 I widget

Su un sito con tutti gli addon accesi (Hubble e spazi esclusi) 42 widget hanno 49 campi link con la spunta (elenco scritto da `editor_definizioni()`, "campo link" = il tipo `link` che aveva già la spunta):

| Widget | Campi |
|---|---|
| `immagine` Immagine | `link (campo link)` |
| `pulsanti` Pulsanti | `voci[].link` |
| `schede` Schede con link | `voci[].link` |
| `hero` Apertura (hero) | `pulsanti[].link` |
| `cta` Invito | `pulsante_link` |
| `riquadro_test` Riquadro in evidenza | `pulsante_link` |
| `leggi_anche` Leggi anche | `voci[].link` |
| `menu_nav` Menu di navigazione | `extra_link` |
| `icona` Icona | `link (campo link)` |
| `riquadro_icona` Riquadro con icona | `link (campo link)` |
| `riquadro_immagine` Riquadro con immagine | `link (campo link)` |
| `pulsante` Pulsante | `link (campo link)` |
| `elenco_icone` Elenco con icone | `voci[].link` |
| `invito_libero` Invito all'azione | `link (campo link)` |
| `flip_box` Flip box | `link (campo link)` |
| `titolo_animato` Titolo animato | `link (campo link)` |
| `listino` Listino | `voci[].link` |
| `tabella_prezzi` Tabella prezzi | `link (campo link)` |
| `pulsante_fisso` Pulsante fisso (torna su) | `link (campo link)` |
| `recensioni` Recensioni | `pulsante_link (campo link)` |
| `slider` Slider | `voci[].link` |
| `eventi` Eventi | `voci[].link` |
| `scorrevole` Loghi e testo scorrevoli | `loghi[].link` |
| `contenuto_esterno` Contenuto esterno (con consenso) | `link_privacy` |
| `scorri_lato` Scorri di lato | `pagine[].pulsante_link`, `pagine[].pulsante2_link` |
| `prezzi_periodo` Prezzi mensili e annuali | `piani[].pulsante_link` |
| `calcolatore` Calcolatore | `pulsante_link` |
| `trova_servizio` Trova il servizio giusto | `risultati[].pulsante_link` |
| `barra_alto` Barra in alto | `messaggi[].link`, `pulsante_link (campo link)` |
| `storie` Storie | `storie[].link` |
| `video_capitoli` Video con capitoli | `pulsanti[].link` |
| `raccolta_link` Raccolta link | `link[].url`, `social[].url` |
| `orario_corsi` Orario settimanale dei corsi | `lezioni[].link`, `prenota_link (campo link)` |
| `calendario_eventi` Calendario degli eventi | `eventi[].link` |
| `arriviamo` Arriviamo da te? | `passo_si (campo link)`, `passo_no (campo link)` |
| `posti_rimasti` Posti rimasti | `link_finiti (campo link)` |
| `biglietto_visita` Biglietto da visita digitale | `sito` |
| `chi_ha_scritto` Chi ha scritto | `link_pagina`, `profili[].indirizzo` |
| `risposte_sito` Risposte dal sito | `domande[].link`, `contatti_link` |
| `immagine_punti` Immagine con punti | `punti[].link` |
| `livelli_profondita` Livelli in profondità | `pulsante_link` |
| `mappa_cliccabile` Mappa cliccabile | `aree[].link` |

Restano fuori (aperti sempre in una scheda nuova come prima, o non sono link): i profili social (Social, Biglietto da visita,
Squadra), il pulsante delle Recensioni scritte a mano, le varianti per chi arriva, i link dei video e dei pagamenti.

## 109.3 I testi formattati (Quill)

`admin/assets/scegli-link.js`: la finestra "Inserisci un link" ha la spunta `.pn-link-nuova` (`:51`), visibile solo con
`opz.nuova` (`:191`); `scegli()` (`:179`) la passa a chi ha aperto la finestra. `registraLink()` (`:273`) registra un formato
link che di partenza **toglie** `target` e `rel` (Quill di serie li mette a ogni link) e li tiene solo con il valore
`{url, nuova: true}`; un link già salvato con `target="_blank"` si legge come `{url, nuova: true}` e resta com'era.
`quill(q, {nuova: true})` (`:242`) usa la spunta solo se `registraLink` è già stato chiamato. Lo chiama l'editor
(`admin/assets/editor/editor.js:1070`, `:1073`). Sul sito il sanificatore `sicurezza_html_pulito()` (`includes/sicurezza-html.php:80`)
tiene `target="_blank"` con `rel="noopener noreferrer"` come prima, e `link_nuova_widget()` aggiunge il testo nascosto.
**Cambio voluto**: prima ogni link nuovo di un testo si apriva in una scheda nuova (Quill); dalla 3.16.0 solo con la spunta.
I testi già salvati non cambiano nei link (hanno già `target`), ma prendono il testo nascosto.
Stile: `admin/assets/css/scegli-link.css:52` (44 px, `--coral` degli aspetti).

## 109.4 Menu

`nuova` della voce c'era già (`admin/menu.php:151`, `menu_pulisci_voci()` la rende sì o no). Nuovo: il testo nascosto nel menu
del sito (`includes/menu-nav.php:193`, `menu_html_voci()`) e del telefono (`:205`, `menu_html_piatto()`), e nel mega menu del
widget Menu (`includes/editor-widget-coinvolgere.php:273`, `:283`).

## 109.5 Popup, form, test

- Popup: colonna `pulsante_nuova TINYINT(1)` (`includes/popup.php:49`, e `POPUP_COLONNE_NUOVE` `:69` per le tabelle che ci sono
  già), letta in `popup_riga()` (`:86`), salvata da `popup_salva()` solo se arriva e solo `'1'` vale sì (`:126`), sul sito
  `:312-313`; passa al disegno quando il popup diventa "Costruito con l'editor" (`:234`). Il testo del popup passa da
  `link_nuova_ricco()` (`:310`). Pannello: `admin/popup.php:117` (campo nascosto `0` più la casella).
- Form: colonna `grazie_nuova` (`includes/form-brevo.php:70`, la lista delle colonne con la sua impronta), letta in
  `form_nuove_colonne()` (`includes/form.php:140`), salvata solo `'1'` (`:421`), sul «Continua» della pagina di ringraziamento
  (`:866`). Pannello: `admin/form.php:270` (passo 3), `:27` e `:96` per tenerla fra i passi.
- Addon Test: `pulsante_nuova` (sì o no) nelle fasce, nelle aree e nelle regole (`addon/test/includes/test.php:230`, `:264`,
  `:348`), nel passo 4 (`addon/test/includes/admin-test.php:133-144`, `:453`; regole in `addon/test/assets/admin-test.js:769-785`),
  sul sito `test_pulsante_html()` (`addon/test/includes/vista.php:142`); nell'email il testo nascosto si toglie (`:274`).
  I testi formattati del Test non hanno la spunta (Quill di serie, come prima: i loro link si aprono in una scheda nuova).

## 109.6 Cosa non ha la spunta, e perché

- **Email** (newsletter, automazioni, conferme, risposte): i programmi di posta aprono i link nel browser; i Quill delle email
  non chiamano `registraLink()` e restano come prima.
- Header, footer, "Aggiungi sempre alla fine", popup costruiti con l'editor: sono disegni dell'editor, hanno la spunta dei widget.
- Riga legale e firma in fondo al sito (`includes/attivita-piede.php`, `includes/firma.php`): la mappa e plumecms.it si aprono già
  in una scheda nuova con il testo nascosto o fisso; privacy e cookie restano nella stessa scheda. Non si scelgono.
- Link della privacy nel consenso dei form, delle iscrizioni agli eventi e delle prenotazioni: già in una scheda nuova (chi sta
  compilando non perde il form), come prima.
- Banner dei cookie, Dati dell'attività e social: i link vanno all'informativa (stessa scheda) o ai profili (già nuova scheda).
- Gli addon non hanno campi link propri fuori dai widget, tranne il pulsante dei risultati del Test (sopra). I widget degli
  addon passano da `editor_definizioni()` e prendono la spunta come quelli del nucleo.

## 109.7 Prove

`prove/prova-3160-link.js` (30 controlli nel browser, con `prove/link3160-cli.php`), `prove/attacchi-3160-link.js` gruppo 120
(29), schermate `docs-sviluppo/3.16.0/schermate-link.js` (`3160-link-campo.jpg`, `3160-link-finestra.jpg`).
