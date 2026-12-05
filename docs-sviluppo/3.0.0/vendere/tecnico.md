# I widget per vendere (3.0.0)

Nove widget nel gruppo **Vendere** della tavolozza dell'editor. Nessuna libreria esterna, nessuno script di terzi. Le richieste
dei visitatori passano dal motore dei form (`includes/form.php`, `form_ricevi()`): finiscono in Newsletter e form > Invii dei form,
con l'avviso per email di sempre. I prodotti sono quelli della Vetrina, i file quelli di Download, le liste quelle della newsletter.

| id | Nome | Dove |
|---|---|---|
| `preventivo_veloce` | Preventivo veloce | `cms/includes/editor-widget-vendere.php:198` |
| `prezzi_periodo` | Prezzi mensili e annuali | `cms/includes/editor-widget-vendere.php:306` |
| `configuratore` | Configuratore | `cms/includes/editor-widget-vendere.php:401` (dalla Vetrina: `:458`) |
| `calcolatore` | Calcolatore | `cms/includes/editor-widget-vendere.php:589` |
| `trova_servizio` | Trova il servizio giusto | `cms/includes/editor-widget-vendere-b.php:44` |
| `buono_regalo` | Buono regalo | `cms/includes/editor-widget-vendere-b.php:112` |
| `scelti_insieme` | Spesso scelti insieme | `cms/includes/editor-widget-vendere-b.php:176` |
| `scarica_email` | Scarica in cambio dell'email | `cms/includes/editor-widget-vendere-b.php:243` |
| `paga_paypal` | Pulsante di pagamento | `cms/includes/editor-widget-vendere-c.php:97` |

## File

- `cms/includes/editor-widget-vendere.php` (637 righe): aiuti comuni dei widget (`wv_*`, righe 29-165) e i primi quattro widget.
  Lo carica `editor_carica_widget_esterni()` (`cms/includes/editor-controlli.php:64`, già nell'elenco); in fondo include `-b` e `-c`.
- `cms/includes/editor-widget-vendere-b.php` (271), `cms/includes/editor-widget-vendere-c.php` (141): gli altri cinque.
- `cms/includes/vendere-motore.php` (710): firme, prezzi, form di appoggio, buoni, Trova, limiti. Tabelle in `vv_tabelle()` (`:284`).
- `cms/includes/vendere-formula.php` (216): il valutatore delle formule del Calcolatore (mai `eval`).
- `cms/includes/vendere-api.php` (141) e `cms/api/vendere.php` (6, lo include): le richieste dei widget e la pagina del buono.
- `cms/admin/vendere-buoni.php` (129): Newsletter e form > Buoni regalo, solo amministratore.
- `cms/sito/assets/vendere.css` (170), `cms/sito/assets/vendere.js` (415): caricati solo dove c'è un widget (`WV_ASSET`,
  `editor-widget-vendere.php:22`, con `editor_registra_asset()` dentro `wv_registra()`, `:46`). Classi pubbliche `wv-*`.

## Agganci fuori dal gruppo (piccoli e motivati)

- `cms/admin/includes/admin-header.php:30` e `:38`: la voce **Buoni regalo** sotto Newsletter e form, solo per l'amministratore
  (`$sonoAdminMenu`), dopo Invii dei form; `vendere-buoni.php` nell'elenco delle pagine del gruppo (voce accesa).
- `cms/includes/sicurezza.php:763-765`: `form-action` fra le direttive che `sicurezza_csp_pagina()` può allargare per
  una sola pagina. Il Pulsante di pagamento in modo classico chiama `sicurezza_csp_pagina('form-action', 'https://www.paypal.com')`
  (`editor-widget-vendere-c.php:124`, mai nell'anteprima): la CSP del sito ha `form-action 'self'` e senza l'aggancio il browser
  bloccherebbe l'invio verso PayPal. L'origine è fissa nel codice, mai un dato scritto da qualcuno. Le altre pagine non cambiano.

## Le richieste: firma della configurazione

Ogni widget con un invio mette nel form la sua configurazione (domande, prezzi, importi, prodotti, file) in base64 con una firma:
`vv_firma($tipo, $cfg)` (`vendere-motore.php:52`) aggiunge l'ora `t` e firma con HMAC-SHA256 su `vendere|tipo|base64` con
`moduli_segreto()`. All'arrivo `vv_verifica()` (`:59`) controlla firma (in tempo costante), tipo, lunghezza (`VV_CFG_MAX` 24.000
byte) e scadenza (`VV_CFG_DURATA`, due giorni: risponde `'scaduto'`). Il server **rifà sempre il conto** dalla configurazione
firmata e dalle risposte: un prezzo o un totale scritto a mano nel POST non conta. Le risposte fuori dalle scelte danno `risposta`.

`api/vendere.php` (`vendere-api.php:80-141`):
1. `GET ?buono=<codice>&k=<sigla>`: la pagina del buono da stampare (`vv_pagina_buono()`, `:27`), 404 se la sigla non torna.
2. Ogni altro GET o metodo: 405 con `Allow: POST`; un'azione che non esiste: 404 (anche per la prova 3b degli attacchi, che vuole
   401/403/404/405 dai file `.php` aperti a chiunque).
3. `vv_stessa_origine()` (`vendere-motore.php:75`): `Sec-Fetch-Site` solo `same-origin`/`none`, `Origin` (se c'è) uguale all'host
   o a quello di `sito_url`. Fuori: ritorno con `wv=origine` (il conteggio del Trova: 403).
4. `pagina` accettata solo come percorso del sito (`~^/(?!/)[a-z0-9/-]*$~`, `:84`): il ritorno non va mai su un altro sito.
5. Azioni: `preventivo`, `configurazione`, `buono`, `scarica` (tutte nel motore dei form: captcha o domanda di controllo,
   campo esca `sito_web`, privacy, 5 invii l'ora per IP di `moduli_troppi()`), `insieme` (carrello della Vetrina), `trova`.
6. Il ritorno è un 303 `no-store` alla pagina con `?wv=<esito>&w=<widget>#wv-<widget>` (`vv_torna()`, `:18`). Il preventivo
   aggiunge `tot=min_max&k=<sigla>`: il totale si mostra solo con la sigla giusta (`vv_sigla('tot|w|tot')`).

Gli invii vanno in tre form di appoggio spenti (`VV_FORM`, `vendere-motore.php:29`: `vendere-preventivi`,
`vendere-configurazioni`, `vendere-buoni-regalo`), creati alla prima richiesta da `vv_form_id()` (`:349`) con l'avviso acceso.
`vv_manda_al_form()` (`:374`) li carica, mette in memoria i campi del widget e `attivo = 1`, e chiama `form_ricevi()`: invio,
avviso, limiti, consenso e captcha sono quelli del motore dei form. Scarica usa un form di appoggio per file e lista
(`vv_scarica_form()`, `:630`) con l'omaggio della newsletter (doppia conferma, poi il file riservato: `form_ultimo_omaggio()`).

## I widget

**Preventivo veloce.** Domande ripetibili (singola, multipla, numero, sì/no; al massimo `VV_DOMANDE_MAX` 15, risposte
`VV_OPZIONI_MAX` 12) con prezzi scritti "120", "100-150" (intervallo) o "x1,2" (moltiplica): `vv_prezzo()` (`:112`), calcolo in
`vv_preventivo_calcola()` (`:165`), uguale nello script (`vendere.js`, preventivo). Una domanda alla volta con Avanti/Indietro
(`passi()` dello script); senza JavaScript tutte le domande in una pagina e il totale dopo l'invio. Invio: `vv_ricevi_preventivo()`.

**Prezzi mensili e annuali.** Le carte della Tabella prezzi (`.ew-prezzo` di `widget.css`) con l'interruttore Mensile/Annuale
(pulsanti con `aria-pressed`); senza JavaScript si vede il periodo di partenza. Dati per Google: `Product` con le `Offer` e
`UnitPriceSpecification` MON/ANN, nel grafo della pagina (`wv_jsonld()`, `:156`, con `sito_jsonld_unisci`).

**Configuratore.** Gruppi di opzioni con sovrapprezzo, foto e disponibilità (`vv_config_gruppi()`, `vv_config_calcola()`); totale e
riepilogo nello script; richiesta con i dati del contatto in un `<details>` "Chiedi questa configurazione". Con la Vetrina accesa si
sceglie "Il prodotto: della Vetrina": le varianti vere (prezzo, scorta; le esaurite disattivate) e "Aggiungi al carrello" verso
`vt_base().'carrello/'` (`wv_configuratore_vetrina()`, `:458`). L'attributo del prezzo di partenza è `data-wv-base` e non `data-base`:
`moduli.js` legge `data-base` del form come indirizzo del sito per la sfida del captcha (trappola pagata in questa versione).
Dati per Google: `Product` con `AggregateOffer` (da... a...).

**Calcolatore.** Campi (numero, cursore, scelta) e una formula. Esempi pronti: rata, metri, risparmio, dosi, libero
(`wv_calcolatore_esempi()`, `:497`). `vendere-formula.php`: pezzi (`vv_formula_pezzi()`, `:29`), discesa ricorsiva (`:70-143`),
valutazione (`:151`). Operatori `+ - * / ^ %` (postfisso: diviso 100), confronti, `se(cond; sì; no)`, `min`, `max`, `arrotonda`,
`arrotonda_su`, `arrotonda_giu`, `abs`, `radice`. Limiti: 1000 caratteri, 300 pezzi, 30 livelli, esponente fino a 1000, numeri
fino a 1e15; divisione per zero, radice di un negativo, nome sconosciuto: nessun risultato ("-"). Lo script ha la stessa grammatica
(`vvFormula`) e la prova li confronta. Con una formula che non si legge il widget non esce sul sito (nella tela lo dice). Senza
JavaScript il form va in GET alla pagina e il server calcola.

**Trova il servizio giusto.** Domande con risposte che votano i risultati ("Testo | 1, 3"), una alla volta; il risultato con più voti
si mostra e prende il fuoco. Con le Statistiche accese il risultato si conta (tabella `vendere_trova`, per giorno, chiave del widget
e risultato, nessun dato della persona) con chiave e titoli firmati (`data-k`), 30 conteggi l'ora per connessione (`vv_limite()`,
`:333`, impronta HMAC dell'IP del giorno, mai l'IP).

**Buono regalo.** Importi a scelta più quello libero (minimo e massimo), nomi, messaggio, email; anteprima della carta dal vivo.
`vv_ricevi_buono()` (`:456`): importo fra quelli della configurazione firmata o libero con al massimo due decimali, riga in
`vendere_buoni` (stato `richiesto`) e invio nel form di appoggio. Il pagamento avviene fuori dal sito. In Buoni regalo:
- "Segna pagato e genera" (`vv_buono_genera()`, `:547`): codice `BR-XXXX-XXXX` con un alfabeto senza 0, O, 1, I, scadenza in mesi,
  UPDATE condizionato sullo stato, email con il link (`vv_buono_email()`, `:561`; link `vv_buono_url()`, `:535`, sigla di 24 cifre);
- "Usa il buono" (`vv_buono_usa()`, `:572`): scala tutto o una parte con un UPDATE condizionato (`residuo_cent >= ?`): due usi nello
  stesso istante non vanno sotto zero; il codice si scrive anche minuscolo o con gli spazi (`vv_buono_codice_pulito()`).
Pagina da stampare: `vv_pagina_buono()`, `noindex`, nomi e messaggio sempre come testo. Dati per Google: `Product` con
`AggregateOffer` sugli importi.

**Spesso scelti insieme.** Da uno a quattro prodotti della Vetrina senza varianti, con la spunta e il totale; "Aggiungi tutti" manda
`azione=insieme` e `vv_insieme()` (`vendere-api.php:62`) mette nel carrello solo i prodotti della configurazione firmata, disponibili,
poi 303 al carrello. Vetrina spenta: nella tela "serve la Vetrina", sul sito niente.

**Scarica in cambio dell'email.** Un file riservato di Download (`vv_file_riservati()`, `:620`) e una lista della newsletter:
doppia conferma, poi il file (omaggio della newsletter). Già iscritto: esito `gia_iscritto` ("ti abbiamo mandato il link").
L'esito buono non si chiama `email`, che è il codice d'errore dell'indirizzo storto (in una prima stesura i due si confondevano e chi
sbagliava l'email leggeva "ti abbiamo mandato il file").

**Pulsante di pagamento.** Due modi (`editor-widget-vendere-c.php`):
- link PayPal.me: `wv_pp_link()` (`:17`) accetta solo `https://paypal.me/<nome>`, `https://www.paypal.me/<nome>` o
  `https://www.paypal.com/paypalme/<nome>`, senza parametri, porta o utente, e lo riscrive come `https://paypal.me/<nome>`; con un
  importo aggiunge `/25.50EUR`. Link in una scheda nuova con `rel="noopener noreferrer"`;
- modulo classico: POST a `https://www.paypal.com/cgi-bin/webscr` (`WV_PP_AZIONE`, `:14`) con `cmd=_xclick`, `business` (email o ID
  commerciante di 13 caratteri: `wv_pp_conto()`, `:27`), `item_name`, `amount` fisso o scritto da chi paga con il minimo
  (`wv_pp_importo()`, `:35`: da 0,01 a 100.000, due decimali), `currency_code` (`WV_PP_VALUTE`), `quantity` facoltativa,
  `no_shipping`, `return` e `cancel_return` con l'indirizzo intero del sito, cartella compresa (`wv_pp_ritorno()`, `:43`).
I campi del pagamento (modo, link, conto, cosa, importo, minimo, valuta, quantità, spedizione, ritorno e annullo) sono
`'solo_admin'`: il redattore non li cambia (`editor_blinda_solo_admin()` in `admin/editor-api.php`) e un pulsante nuovo suo resta senza
conto. Senza conto o con valori storti: nella tela "Scrivi il tuo conto PayPal", sul sito niente. Il sito non riceve la conferma del
pagamento: arriva l'email di PayPal. Segno disegnato in casa (`wv_pp_segno()`, `:57`), aspetto giallo o del tema.

## Tabelle

Create da `vv_installa()` (`vendere-motore.php:321`) al primo uso, utf8mb4, impronta in `vendere_schema_impronta`:
`vendere_buoni` (richieste e buoni, codice unico), `vendere_limiti` (impronte HMAC per i limiti, ripulite dopo un giorno),
`vendere_trova` (conteggi anonimi). Provate con il `sql_mode` stretto di `db()`.

## Cosa si vede nella tela

Ogni widget ha un esempio vero (imbiancatura, tre piani, tavolo su misura, rata, corsi in palestra, cena, tre prodotti, guida,
caparra). Gli invii nell'anteprima non partono (`data-wv-anteprima`). Mancano Vetrina, file o conto: un avviso chiaro solo nella tela.

## Prove

`prove/prova-300-vendere.js` (75 controlli con le schermate, 74 senza), `prove/attacchi-300-vendere.js` (gruppo 91, 31 controlli),
aiuti in `prove/vendere300-cli.php`. Dettaglio in `leggimi-prove.md`.
