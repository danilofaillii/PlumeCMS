# 3.0.0, gruppo coinvolgere: i dieci widget per coinvolgere e navigare (manuale tecnico)

Frammento per il manuale tecnico. Riferimenti `file:riga` sulla worktree del gruppo (prima dell'unione).

## File

| File | Righe | Cosa fa |
|---|---|---|
| `cms/includes/editor-widget-coinvolgere.php` | 455 | aiuti comuni (`wc_*`) e widget 1-5; carica il motore (`:23`) e la seconda metà (`:455`) |
| `cms/includes/editor-widget-coinvolgere-b.php` | 378 | widget 6-10 |
| `cms/includes/coinvolgere-motore.php` | 488 | tabelle, firme, impronte, limiti, disegni, numeri dell'obiettivo |
| `cms/includes/coinvolgere-api.php` | 93 | l'endpoint pubblico (voti, idee, clic) |
| `cms/api/coinvolgere.php` | 6 | ingresso dell'endpoint: carica `includes/coinvolgere-api.php` |
| `cms/admin/coinvolgere.php` | 187 | pagina "Sondaggi e idee" del pannello, solo amministratore |
| `cms/sito/assets/coinvolgere.css` | 245 | stili, classi `wc-*` |
| `cms/sito/assets/coinvolgere.js` | 568 | comportamento di tutti i widget, `defer` |

Il file dei widget è nell'elenco dei file precaricati del nucleo (`includes/editor-controlli.php:64`). Ogni widget si registra con
`wc_registra()` (`editor-widget-coinvolgere.php:31`): gruppo "Coinvolgere", icona dalle 252 di casa, asset `WC_ASSET`
(`:25`: `widget.css`, `coinvolgere.css`, `coinvolgere.js`), quindi foglio e script solo nelle pagine che hanno uno di questi widget.

## I widget

| Id | Nome | Registrazione | Note |
|---|---|---|---|
| `barra_alto` | Barra in alto | `editor-widget-coinvolgere.php:135` | messaggi che girano, pausa (SVG in linea: fra le icone non c'è "pausa"), chiusura per N giorni in `localStorage` con l'impronta dei testi, date da/a con `pp_scade()` (`:180`) |
| `menu_grande` | Menu grande | `:223` | menu del nucleo (`wc_menu_opzioni()` `:216`), voci con il pannello di un disegno (`wc_disegno()`), passaggio del mouse, frecce, Esc, modo telefono sotto la soglia |
| `pannello_laterale` | Pannello laterale | `:312` | `role=dialog`, `aria-modal`, nome dal titolo del disegno, apertura da `#pannello-<nome>` (`wc_nome_pannello()` `:306`), trappola del fuoco, Esc, velo; senza JavaScript con `:target` |
| `modulo_passi` | Modulo a passi | `:362` | un form del nucleo diviso in passi lato browser; l'invio è quello del form (`moduli`), riepilogo e privacy all'ultimo passo, Invio va avanti, ritorno al passo del campo con l'errore |
| `sondaggio` | Sondaggio rapido | `:399` | configurazione firmata, voto via `api/coinvolgere.php`, risultati subito o a chiusura, `pp_scade(+300)` (`:418`) |
| `idee_votate` | Idee votate | `editor-widget-coinvolgere-b.php:11` | proposte "Da approvare", voti alle approvate, stato e risposta dal pannello, lista della newsletter facoltativa, `pp_scade(+300)` (`:30`) |
| `storie` | Storie | `:77` | cerchi e visore a tutto schermo (`role=dialog`), avanzamento a tempo, tieni premuto, tocchi a destra e sinistra, frecce, Esc; senza JavaScript galleria con ancore |
| `video_capitoli` | Video con capitoli | `:160` | video dei Media o facciata di YouTube/Vimeo (`youtube-nocookie`, nessuna richiesta prima del clic), capitoli, pulsanti a tempo, WebVTT incollato (`wc_vtt()` `:138`, `wc_vtt_testo()` `:148`), VideoObject con Clip |
| `raccolta_link` | Raccolta link | `:255` | pagina della bio (anche a tutta pagina), icone, social, conteggio anonimo dei clic con `sendBeacon` |
| `obiettivo` | Obiettivo da raggiungere | `:329` | barra `role=progressbar` con un numero vero (`wc_obiettivo_numero()`), segnaposto nella frase, coriandoli, `pp_scade(+600)` (`:359`) |

Aiuti comuni: `wc_id()` `:37` (id stabile del widget), `wc_percorso()` `:42`, `wc_esito()` `:48` e `wc_esito_html()` `:55` (esito
del ritorno senza JavaScript, `?wc=<esito>&w=<id>`), `wc_jsonld()` `:65`, `wc_stile()` `:75`, `wc_testa()` `:93`, `wc_livello()`
`:101`, `wc_form_apri()` `:106` (form verso l'endpoint con configurazione firmata e pagina), `wc_esca()` `:112` (campo esca),
`wc_secondi()` `:117` (m:ss o h:mm:ss in secondi).

## Tabelle (`coinvolgere-motore.php:33`, `wc_installa()` `:68`)

Nascono al primo uso con `*_installa()`, utf8mb4, versione dello schema `WC_SCHEMA` (`:23`) in un'impostazione.

| Tabella | Contenuto |
|---|---|
| `wc_sondaggi` | uno per chiave del widget: domanda, risposte, pagina, chiusura, date (per il pannello; scritto al primo voto) |
| `wc_sondaggi_voti` | il conteggio per (chiave, scelta): niente righe per persona |
| `wc_idee` | titolo, testo, email facoltativa, consenso, stato, risposta, voti, pagina |
| `wc_impronte` | (giorno, impronta di 16 byte) di chi ha già votato oggi quel sondaggio o quell'idea; le righe dei giorni prima si cancellano al cambio del sale |
| `wc_limiti` | contatori dei limiti (impronta dell'indirizzo, chiave, ora); righe oltre un giorno cancellate una volta su 50 |
| `wc_raccolte` | una per chiave: nome, voci e pagina della Raccolta link |
| `wc_clic` | clic per (giorno, chiave, voce): un contatore, niente dati della persona |

Le chiavi dei widget sono 7 esadecimali (`wc_chiave()` `:90`). I voti delle idee si sommano in `wc_idee.voti`. Le idee non hanno chiave esterna verso la pagina: la pagina è un
testo, il pannello la mostra come link.

## Sicurezza

- **Configurazione firmata** (`wc_firma()` `:95`, `wc_verifica()` `:101`): il widget mette nel form il JSON della sua
  configurazione in base64 e l'HMAC di `coinvolgere|<tipo>|<b64>` con `moduli_segreto()`. L'endpoint ricontrolla la firma con
  `hash_equals`, la lunghezza (`WC_CFG_MAX` `:26`) e il tipo; il numero di risposte, la data di chiusura, la lista della newsletter
  e le voci della raccolta vengono solo da qui, mai dal POST.
- **Impronta del giorno** (`wc_sale()` `:109`, `wc_impronta()` `:125`): HMAC di IP e browser con un sale che cambia ogni giorno
  (come le Statistiche). Si salva solo l'impronta: niente IP, niente cookie. La stessa persona può rivotare il giorno dopo. In più
  `WC_VOTI_IP_GIORNO` (`:27`) voti allo stesso sondaggio o idea per indirizzo e giorno, contro chi cambia browser.
- **Limiti** (`wc_limite()` `:138`): voti `WC_VOTI_ORA`, idee `WC_IDEE_ORA`, clic `WC_CLIC_ORA` per ora e indirizzo.
- **Stesso sito** (`wc_stesso_sito()` `:149`): `Sec-Fetch-Site` o `Origin` uguali all'host, altrimenti 403. `wc_robot()` `:163`
  scarta programmi noti per i clic e i voti.
- **Idee** (`wc_idea_proponi()` `:246`): campo esca, almeno `WC_IDEA_SECONDI` (`:31`) dal momento firmato del disegno della pagina
  (`t` nella configurazione), testo pulito con `wc_testo()` `:82` (niente HTML: si stampa sempre con `h()`), email con
  `filter_var` e senza a capo, consenso obbligatorio con l'email. Un'idea nuova è `attesa` e non si vede finché l'amministratore non
  la approva; si votano solo le idee pubbliche (`WC_STATI_PUBBLICI` `:25`).
- **Endpoint** (`coinvolgere-api.php`): solo POST (GET 405), azione sconosciuta 404 (`:44`), clic sempre 204 (`:49`), errori nel
  log senza dettagli a chi chiama (`:91`). Il ritorno senza JavaScript è un 303 solo verso un percorso dello stesso sito.
- **Pannello** (`admin/coinvolgere.php`): `require_admin`, CSRF su ogni azione, CSV con le celle che cominciano con `= + - @`,
  tabulazione o a capo precedute da un apice.
- **Link e video**: `editor_link_sicuro()` del nucleo su tutti gli indirizzi; video esterni solo YouTube e Vimeo con l'id estratto
  (mai un iframe con un indirizzo arbitrario); WebVTT pulito riga per riga, testo stampato con `h()`.

## Disegni dell'editor (Menu grande, Pannello laterale)

Il contenuto dei pannelli è un **popup costruito con l'editor** (2.39.0): `wc_disegni_opzioni()` `:364` elenca i popup con
`modello_id`, `wc_disegno()` `:380` rende il modello con i suoi fogli (le viste li aggiungono con `vista_asset_modelli()`). Il popup
si tiene spento perché non esca da solo; la tendina dice se è acceso. Nessuna tabella nuova e nessun tipo di modello nuovo.

## Obiettivo (`WC_OBIETTIVO_FONTI` `:414`, `wc_obiettivo_numero()` `:456`)

Fonti: `mano`, `lista` (iscritti attivi a una lista, `wc_liste_opzioni()` `:423`), `contatti` (contatti attivi della newsletter),
`evento` (posti presi, solo con l'addon Eventi acceso, `wc_eventi_opzioni()` `:433`), `form` (invii di un form,
`wc_form_opzioni()` `:443`). Una fonte che non c'è (addon spento, lista tolta) dà 0 senza errori.

## Pagine pronte (2.63.0)

I widget con numeri che cambiano chiamano `pp_scade()`: la pagina in memoria vale al più 5 minuti (sondaggio, idee) o 10
(obiettivo); la Barra con le date scade all'inizio e alla fine. Dopo un voto i numeri nuovi si vedono subito a chi ha votato (li dà
la risposta JSON); gli altri possono vedere i numeri vecchi fino alla scadenza. Le azioni del pannello svuotano le pagine pronte.

## Stili

Classi `wc-*`. I pulsanti usano `var(--primario-scuro)` con il testo bianco: con `--viola` di Cosmo il contrasto sarebbe 3,96.
Regola `[hidden]{display:none}` su ogni elemento che si nasconde. Blocco `prefers-reduced-motion`: niente rotazione della barra,
niente avanzamento a tempo delle storie, niente coriandoli.

## Prove

`prove/prova-300-coinvolgere.js` (con `prove/coinvolgere300-cli.php`) e `prove/attacchi-300-coinvolgere.js` (gruppo 92 di
`tools/sicurezza-prova.js`). Dettaglio in `leggimi-prove.md`.
