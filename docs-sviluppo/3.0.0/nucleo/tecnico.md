## 74. Le capacità del builder (dalla 3.0.0, gruppo nucleo)

Sette capacità nuove dell'editor, scritte tutte nel nucleo con agganci piccoli. **Criterio di accettazione:** una pagina che non usa
niente di questo esce identica al byte (provato con l'aggiornamento di un sito 2.72.0: HTML di tutte le pagine della sitemap
uguale, 20 foto uguali tranne una a 1 livello). Il motivo tecnico: `nucleo_albero_prepara()` torna lo stesso array se nell'albero
non c'è nessuna chiave `wn_*`, e `nucleo_dati_sostituisci()` parte solo se nell'HTML c'è `{{dato:` o `{{campo:`.

Prefisso CSS `wn-`, chiavi delle impostazioni dei widget `wn_*`, impostazioni del sito `wn_*`, tabelle `<prefisso>wn_*`.

### 74.1 Dove si aggancia il nucleo (file del nucleo dell'editor toccati)

| File | Riga | Cosa |
|---|---|---|
| `includes/editor-controlli.php` | 919-920 | carica `includes/nucleo.php` (che carica gli altri sette file `nucleo-*.php`, `includes/nucleo.php:20-23`) |
| `includes/editor-controlli.php` | 791-793 | in Avanzate di sezioni, colonne e widget: "Quando si vede" (`nucleo_condizioni_controlli`) e i campi nascosti `wn_globale`, `wn_ab_prova`, `wn_ab_di` (`nucleo_controlli_nascosti`) |
| `includes/editor-controlli.php` | 825 | `nucleo_pulisci($out)` dentro la pulizia delle impostazioni: tiene solo valori validi |
| `includes/editor-widget.php` | 548 | in `editor_definizioni()`: i controlli in più dei widget (`nucleo_controlli_widget`: testi diversi e Disegno della scheda) |
| `includes/editor-widget.php` | 628 | `editor_link_sicuro()` lascia passare un link fatto solo di `{{dato:...}}` o `{{campo:...}}`: si sostituisce dopo il disegno |
| `includes/editor.php` | 77 | un'immagine può valere `{{campo:immagine}}` (solo nei disegni delle schede) |
| `includes/editor.php` | 377-378 | in testa a `editor_disegna()`: `nucleo_albero_prepara($albero, $anteprima)` |
| `includes/editor.php` | 424, 434, 493 | `_wn_fisso`: nella tela i figli di una sezione globale non hanno `data-ed-id` (un clic seleziona il riferimento) |
| `includes/editor.php` | 439-440 | in fondo a `editor_disegna()`: `nucleo_dati_sostituisci()` solo se c'è un segnaposto |
| `includes/editor.php` | 486-487 | un widget elenco con `wn_scheda` si disegna con `nucleo_schede_disegna()`; `null` = come prima |
| `includes/modelli.php` | 30-32 | `MODELLI_TIPI` con `globale` (Sezione globale) e `scheda` (Disegno della scheda). La colonna `tipo` è VARCHAR(10) |
| `includes/editor-opzioni.php` | 115 | Esporta dell'editor salta `popup`, `globale`, `scheda` |
| `includes/moduli.php` | 218-219 | `moduli_inviato()`: un modulo mandato conta per le prove A/B aperte (`nucleo_ab_contatto('form')`, dentro `try`) |
| `addon/statistiche/includes/clic.php` | 111-113 | **aggancio in un addon:** il clic su telefono, email o WhatsApp già contato dalle Statistiche conta anche per le prove A/B. Una riga sola dopo l'INSERT, dentro `try`; senza prove aperte nessuna query |
| `admin/editor.php` | 63-66, 152-153, 155-160, 321 | ritorno a Editor > Sezioni globali o Disegni delle schede; `'nucleo' => nucleo_editor_dati()` nei dati dell'editor; `nucleo.css` e `nucleo.js` dopo `editor.js`; 155-160 le sezioni globali in cima al pannello Sezioni |
| `admin/editor-anteprima.php` | 38-39 | tela di una sezione globale come una pagina, di una scheda larga come una scheda (`nucleo_tela_corpo()`); carica `nucleo-tela.js` |
| `admin/editor-api.php` | 50-52 | le azioni `nucleo_*` vanno a `nucleo_editor_api()` (stessi controlli di token, pagina e permessi); `NucleoErrore` diventa la risposta d'errore con il suo codice |
| `admin/includes/admin-header.php` | 11, 57-60 | menu Editor (solo amministratore): Sezioni globali, Prove A/B, Scrivi con l'AI, Disegni delle schede |
| `admin/assets/editor/editor.js` | 143 | `window.edNucleoApi` (D, api, trova, clona, nuovoId, stato, albero, cambiato, mostraControlli, selezionato, seleziona) |
| `admin/assets/editor/editor.js` | 256, 303 | le voci del pannello Sezioni con `anteprima` (le sezioni globali) |
| `admin/assets/editor/editor.js` | 461, 487, 616 | campi `nascosto` saltati; `edNucleo.controlli()` in fondo a `mostraControlli`; `edNucleo.campo()` intorno a ogni campo |

File nuovi: `includes/nucleo.php`, `nucleo-condizioni.php`, `nucleo-dati.php`, `nucleo-globali.php`, `nucleo-schede.php`,
`nucleo-ab.php`, `nucleo-varianti.php`, `nucleo-ai.php`; `admin/nucleo-sezioni.php`, `admin/nucleo-ab.php`, `admin/nucleo-ai.php`;
`admin/assets/editor/nucleo.js`, `nucleo.css`, `nucleo-tela.js`; `sito/assets/nucleo-visita.js`, `nucleo-visita.css`.

### 74.2 Il giro dell'albero (`includes/nucleo.php`)

`nucleo_albero_prepara()` (`includes/nucleo.php:77`) fa, nell'ordine, per ogni sezione: sezione globale al posto del riferimento
(`nucleo_globale_espandi`, 119), prova A/B (sceglie la variante e toglie l'altra), condizioni "Quando si vede", testi diversi; poi
lo stesso per colonne e widget (`nucleo_elemento_prepara`, 125). Sul sito un elemento che non si vede **non è nell'HTML**. Nella tela
(`$anteprima`) tutto resta e ogni elemento con qualcosa del nucleo riceve `data-wn-segno="<testo>"` attraverso `nucleo_attributo()`
(68, che aggiunge all'impostazione `attributi`); `nucleo-tela.js` lo trasforma in un'etichetta viola (a destra dei widget, in basso a
sinistra delle sezioni, per non coprire le barre dell'editor). `nucleo_ha_chiavi()` (50) e `nucleo_albero_ha()` (56) decidono se
c'è qualcosa da fare.

`nucleo_pulisci()` (42) chiama le pulizie delle singole capacità e porta `wn_globale` e `wn_ab_prova` a intero (0 o negativo: via).
`nucleo_editor_dati()` (151) dà all'editor il menu dei dati, se si sta disegnando una scheda, i nomi delle sezioni globali, se
mostrare i pulsanti di globale e A/B (solo amministratore) e se l'AI è pronta. `nucleo_editor_api()` (172) risponde a
`nucleo_globale_salva` e `nucleo_ab_crea` (solo amministratore, 403 al redattore), `nucleo_globale_albero` (le sezioni per Stacca) e
`nucleo_ai`.

### 74.3 Quando si vede (`includes/nucleo-condizioni.php`)

Chiavi (`NUCLEO_COND_CHIAVI`, 24): `wn_giorni_modo` (`scelti`) con `wn_g1`...`wn_g7` (1 lunedì, `date('N')`), `wn_ora_da` e `wn_ora_a`
(HH:MM, anche a cavallo della mezzanotte), `wn_data_da` e `wn_data_a` (data e ora del sito), `wn_membri` (`entrati`, `non_entrati`:
sessione dell'Area riservata, `nucleo_cond_membro_entrato`, 173; addon spento = nessuno entrato), `wn_campagna_modo` (`uguale`,
`contiene`) con `wn_campagna_param` (`utm_campaign` o `utm_source`) e `wn_campagna_valore` (senza maiuscole), `wn_provenienza`
(il Referer contiene; `nucleo_cond_provenienza`, 161). Più condizioni valgono tutte insieme. `nucleo_condizioni_pulisci()` (47)
toglie valori non validi e accorcia i testi (100 e 120 caratteri). `nucleo_cond_visibile()` (88) decide.

**Pagine pronte:** giorni, ore e date chiamano `pp_scade(<prossimo cambio>)` (107-125): la copia pronta scade quando la pagina cambia
da sola. Campagna e provenienza dipendono dalla richiesta e chiamano `pp_no()` (136, 146): quella pagina non va nelle pagine pronte.
I membri entrati hanno il cookie di sessione, che le pagine pronte non servono mai.

### 74.4 Inserisci dato del sito (`includes/nucleo-dati.php`)

Segnaposti `{{dato:<chiave>}}` (`nucleo_dati_voci`, 22): nome del sito, frase del sito, telefono, email, indirizzo, città, orari di
oggi, anno, data di oggi; `{{dato:sede.<id>.<campo>}}` per una sede scelta (`includes/sedi.php`, la principale per i senza sede);
`{{dato:prodotto.<id>.nome|prezzo}}` con la Vetrina accesa. Telefono, email e indirizzo senza sede prendono quelli dell'Organizzazione
di SEO e AEO. `nucleo_dati_valore()` (81) con memoria per richiesta.

`nucleo_dati_sostituisci()` (142), dopo il disegno: nei JSON-LD come stringa JSON (`JSON_HEX_TAG`), in `href`/`src` come link sicuro
(`tel:` con sole cifre e `+`, `mailto:` solo con un'email valida, un telefono o un'email messi in un link diventano `tel:`/`mailto:`
da soli, il resto passa da `editor_link_sicuro()`), nel testo con `h()`. Sul sito un segnaposto scritto male (maiuscole, barre) sparisce;
nella tela resta, così si vede. Nella tela un dato vuoto dice "(telefono non impostato)", un campo della scheda "(qui: titolo)"
(`nucleo_dati_vuoto`, 129). Il menu (`nucleo_dati_menu`, 38) ha il valore di adesso accanto a ogni voce; nei disegni delle schede i
campi della voce vengono per primi. Il pulsante "{ }" sta accanto ai campi testo, testo lungo, link e testo ricco (`nucleo.js`,
`edNucleo.campo`), mai in Avanzate né nei campi `wn_`, `id_css`, `classi`, `attributi`.

### 74.5 Sezioni globali (`includes/nucleo-globali.php`, `admin/nucleo-sezioni.php`)

Una sezione globale è un modello di tipo `globale` (tabella `modelli`, quindi versioni dell'editor e cestino come header e footer).
Una pagina la richiama con una sezione vuota `{"tipo":"sezione","impostazioni":{"wn_globale":<id>},"figli":[]}`. Al disegno
(`nucleo_globali_sezioni`, 33) il riferimento diventa le sezioni del modello: sul sito quelle pubblicate (nessuna se il modello è in
bozza, nel cestino, di un altro tipo o non esiste: `nucleo_globali_modello`, 18, controlla `tipo === 'globale'`), nella tela la bozza,
con il segno e i figli senza `data-ed-id`. Una globale dentro una globale non si apre (niente giri infiniti). Le condizioni messe sul
riferimento valgono per tutte le sue sezioni.

Inserirla in un'altra pagina: `nucleo_globali_per_editor()` (`nucleo-globali.php:173`) dà le sezioni globali come voci del
pannello **Sezioni** dell'editor, categoria `wn_globali` in cima (aggiunte in `admin/editor.php:155-160`, subito dopo l'array `$dati`); ogni
voce ha come `elementi` il solo riferimento e come `anteprima` le sezioni del modello (`editor.js:256` e `:303`, `miniatura(v.anteprima ||
v.elementi)`, solo per il disegnino). Solo amministratore, mai dentro un modello.

`nucleo_globali_crea()` (65): `modelli_crea`, `editor_salva(..., 'modelli')`, pubblicato. Dove è usata (`nucleo_globali_dove`, 84):
LIKE su `"wn_globale":<id>` in pagine, articoli e modelli, poi controllo con l'espressione regolare. Stacca nell'editor
(`nucleo_globali_stacca`, 105: le sezioni del modello con id nuovi), Stacca da tutte le pagine (`nucleo_globali_stacca_ovunque`, 122:
riscrive struttura e bozza di ogni contenuto), Elimina (`nucleo_globali_elimina`, 155, con l'avviso "usata in N contenuti").
**Pagine pronte:** ogni richiesta del pannello con il gettone le svuota già (2.63.0), quindi anche una modifica della sezione globale.

### 74.6 Disegni delle schede (`includes/nucleo-schede.php`)

Un modello di tipo `scheda` con i segnaposto `{{campo:titolo}}`, `link`, `immagine`, `riassunto`, `data`, `categoria`, `prezzo`,
`data_evento`, `luogo`, `posti` (`nucleo_dati_campi`, `nucleo-dati.php:30`). I widget elenco (`nucleo_schede_widget`, 23: Ultimi
articoli `articoli`, Griglia di articoli `griglia_contenuti`, Prodotti della Vetrina `vetrina_prodotti`, Iscrizione agli eventi
`eventi_iscrizione`) hanno il campo "Disegno della scheda" (`wn_scheda`, `nucleo_schede_controlli`, 37; `'accetta' => /^\d{1,9}$/`).
Vuoto: il widget esce identico a prima. Con un disegno: `nucleo_schede_disegna()` (155) prende le voci dall'adattatore
(`nucleo_schede_voci`, 88, che rifà i filtri del widget), e per ogni voce chiama `editor_disegna()` del disegno con
`$GLOBALS['nucleo_campo']` = la voce; il CSS del disegno entra una volta; griglia `.wn-schede` con le colonne del widget (2 sotto 1024
px, 1 sotto 640). Un disegno in bozza, nel cestino o di un altro tipo: il widget torna come prima. Una scheda dentro una scheda non si
apre.

**Aggancio per gli addon** (piccolo e generico): `nucleo_schede_registra('<id del widget>', fn(array $v, array $ctx): array)` (16). La
funzione restituisce le voci come array di campi. Il widget riceve da solo il campo Disegno della scheda.

Limiti noti: con un disegno la Griglia di articoli non ha i numeri di pagina del blog (prende le prime N voci) e non usa i link
`page/N/` della 2.40.0.

### 74.7 Prova A/B (`includes/nucleo-ab.php`, `admin/nucleo-ab.php`)

Tabelle (`nucleo_ab_installa`, 27; utf8mb4, impronta `BINARY(16)`): `wn_ab_prove` (nome, tipo e id del contenuto, id della sezione
A, stato `aperta`/`chiusa`, vincitore), `wn_ab_conti` (prova, giorno, tipo, impronta, variante, chiave unica: una riga per persona per
giorno per tipo), `wn_ab_totali` (i giorni passati riassunti). Tipi: vista, form, telefono, email, whatsapp (`NUCLEO_AB_TIPI`, 21).

Nell'editor, Avanzate di una sezione, "Crea la variante B" (solo amministratore): `nucleo_ab_crea()` (63), la sezione A riceve
`wn_ab_prova: <id>`, la B (copia subito sotto) `wn_ab_di: <id della A>`. Sul sito `nucleo_ab_scegli()` (119): prova chiusa = la
vincitrice; aperta = `pp_no()`, impronta del giorno (`nucleo_ab_impronta`, 100: sha256 di sale del giorno + IP + user agent, 16 byte;
il sale sta in `wn_ab_sale` e cambia ogni giorno; l'IP non si salva mai) e variante dal primo bit di sha256(impronta|prova). La stessa
persona vede sempre la stessa variante nello stesso giorno, senza cookie. Si conta una vista al giorno (`INSERT IGNORE`), mai robot,
programmi senza "Mozilla/", chi è entrato nel pannello, le anteprime (`nucleo_ab_da_contare`, 109).

Contatti (`nucleo_ab_contatto`, 152): un modulo (`moduli_inviato`) o un clic delle Statistiche valgono per ogni prova aperta di cui
quella impronta oggi ha una vista, una volta al giorno per tipo. Senza prove aperte (`nucleo_ab_aperte`, impostazione `wn_ab_aperte`)
nessuna query. Con le Statistiche spente si contano solo visite e moduli, e la pagina dei risultati lo dice. Ogni giorno le righe dei
giorni prima diventano totali e le impronte si cancellano (`nucleo_ab_riassumi`, 139).

Verdetto (`nucleo_ab_verdetto`, 178): prima di 100 visite per variante e 20 contatti in tutto dice di aspettare; poi prova z sulla
differenza dei tassi, |z| < 1,96 = "nessuna differenza chiara". "Tieni la A/B" (`nucleo_ab_chiudi`, 204) riscrive struttura e bozza
del contenuto con la sola variante tenuta, senza i segni della prova, e chiude.

### 74.8 Testi diversi per chi arriva (`includes/nucleo-varianti.php`)

Il campo ripetibile `wn_varianti` (al massimo 10, `nucleo_varianti_controlli`, 33) nei widget di `NUCLEO_VAR_MAPPA` (22): Titolo
(titolo, testo sotto), Testo, Pulsanti (testo e link del primo pulsante), Invito all'azione `cta` e `invito_libero` (titolo, testo,
pulsante). Ogni voce: quando (campagna, sorgente, provenienza, prima visita, ritorno), come confronto, valore, i testi per loro. Vale
la prima voce che corrisponde.

Campagna, sorgente e provenienza le decide il server (`nucleo_varianti_applica`, 97, con `pp_no()`). Prima visita e ritorno no: il
server mette nella pagina la versione normale con `data-wn-base` e i gemelli nascosti con `data-wn-visita="prima|ritorno"`;
`sito/assets/nucleo-visita.js` (caricato solo dove c'è `data-wn-visita=`, `editor_registra_asset('wn_visita', ...)`, 30) li scambia
**solo** se `localStorage.seo_consenso === 'si'` (il banner dei cookie): ricorda solo il momento della prima visita (`wn_prima`) e,
per la scheda, se è una prima visita o un ritorno (`sessionStorage.wn_visita`). Senza consenso non legge e non scrive niente. Così la
pagina resta adatta alle pagine pronte. Niente geolocalizzazione: il CMS non sa da dove arriva una persona.

Limite noto: con il consenso la versione normale può vedersi per un attimo prima dello scambio (lo script parte con `defer`).

### 74.9 Scrivi con l'AI (`includes/nucleo-ai.php`, `admin/nucleo-ai.php`)

Impostazione `wn_ai` (JSON): acceso, formato, indirizzo, modello, chiave cifrata con `consegna_cifra()` (`includes/consegna.php`),
richieste all'ora per persona (1-200, di partenza 30). Formati (`NUCLEO_AI_FORMATI`, 19):

- `openai`: POST `<indirizzo>/chat/completions`, `Authorization: Bearer <chiave>`, corpo `{model, max_tokens, messages:[system, user]}`,
  risposta `choices[0].message.content`. Lo accettano molti servizi e i modelli in casa.
- `anthropic`: POST `<indirizzo>/messages`, intestazioni `x-api-key` e `anthropic-version: 2023-06-01`, corpo `{model, max_tokens,
  system, messages:[user]}`, risposta `content[0].text`.

Indirizzo solo `https` (`nucleo_ai_indirizzo_ok`, 49); `http` verso 127.0.0.1 solo con `CMS_AI_PROVA` nel config (le prove). cURL
senza seguire i rimandi, 30 secondi (`nucleo_ai_http`, 149). `nucleo_ai_scrivi()` (107): solo amministratore e redattore (ruoli
`admin` ed `editor`, `nucleo_ai_puo`, 63), limite per persona e ora (tabella `wn_ai_uso`, `nucleo_ai_conta`, 69), il testo scelto va
fra `<<<` e `>>>` come materiale, mai come ordine; le istruzioni (`nucleo_ai_istruzioni`, 88) chiedono italiano, frasi brevi, niente
premesse ed emoji, e aggiungono il profilo di stile dell'addon AI collegate (tabella `ai_stile`, `nucleo_ai_stile`, 80) se c'è. La
risposta perde script, stili, tag e caratteri a 4 byte. Gli errori sono in parole e non contengono mai la chiave; la chiave non va
nei dati dell'editor, nelle pagine, nei registri né nelle risposte.

Nell'editor (`nucleo.js`, `pulsanteAi`) il pulsante sta accanto ai campi di testo (non ai link); la finestra propone il testo,
"Usa questo testo" lo mette nel campo (o al posto della parte scelta) e l'editor segna "Modifiche non salvate": niente si salva da solo.
**Non provato contro un servizio vero**: solo con `prove/ai-finto.php`, che imita i due formati.

### 74.10 Prove

- `prove/prova-300-nucleo.js <base> <cartella CMS> [porta AI]` (100): condizioni, dati, globale in tre pagine cambiata una volta,
  inserita in un'altra pagina dal pannello Sezioni, disegno in Ultimi articoli, testi diversi (anche prima visita e ritorno nel browser, con e senza consenso), A/B (assegnazione stabile,
  viste, moduli, telefono, verdetto, Tieni la B), AI con il servizio finto in tutti e due i formati, limite, redattore, tastiera, 390 px
  in chiaro e scuro. Vuole il kit Attività.
- `prove/attacchi-300-nucleo.js` (54, gruppo 90 di `tools/sicurezza-prova.js`, oppure da sola).
- `prove/schermate-300-nucleo.js`: le 12 schermate `300-nucleo-*.jpg` del manuale d'uso.
- `prove/nucleo-cli.php`, `prove/ai-finto.php`: vedi `prove/LEGGIMI.md`.
