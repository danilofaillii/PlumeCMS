# 3.0.0, gruppo "locali": i widget per chi ha un locale o un'attività sul territorio

Dieci widget nel gruppo **Locali e prenotazioni** della tavolozza dell'editor, un motore comune, un indirizzo che riceve le
richieste, una pagina del pannello. Riferimenti `file:riga` sul codice del ramo del gruppo (cartella `cms/`).

## File

| File | Cosa fa |
|---|---|
| `includes/locali-motore.php` | costanti, tabelle, firme, limiti, date, `.ics` e `.vcf`, calendari, piantine, liste d'attesa, CAP, orari del WhatsApp |
| `includes/editor-widget-locali.php` | aiuti comuni dei widget e i widget 1-5 (WhatsApp, Orario dei corsi, Calendario degli eventi, Arriviamo da te?, Zona servita) |
| `includes/editor-widget-locali-b.php` | i widget 6-10 (Calendario disponibilità, Piantina della sala, Lista d'attesa, Posti rimasti, Biglietto da visita); incluso in fondo al primo |
| `includes/locali-api.php` | l'arrivo delle richieste: date, tavolo, lista d'attesa, prendi il posto, file `.ics` e `.vcf` |
| `api/locali.php` | due righe: carica `includes/locali-api.php` e chiama `wl_api_avvia()` (vedi `serve-al-nucleo.md`) |
| `includes/locali-pannello.php` | la pagina del pannello **Locali e prenotazioni**, solo amministratore |
| `admin/locali.php` | una riga: include `includes/locali-pannello.php` (vedi `serve-al-nucleo.md`) |
| `sito/assets/locali.css` | gli stili dei dieci widget, classi `wl-*`, variabili `--wl-*` dichiarate in `:where(.ed-w-<tipo>)` così la scheda Stile vince |
| `sito/assets/locali.js` | le comodità che chiedono JavaScript: fumetto del WhatsApp, filtri e stampa dell'orario, giorno del calendario, scelta delle date |
| `sito/assets/locali-pannello.js` | l'anteprima della piantina nel pannello, con il trascinamento dei tavoli (mouse e dito) |

Il file del gruppo si carica dalla lista dei gruppi nuovi del nucleo 3.0.0 (`includes/editor-controlli.php:64`). Niente variabili
in cima ai file: si caricano dentro `editor_carica_widget_esterni()` (trappola della 2.0.0).

## Registrazione

`wl_registra()` (`editor-widget-locali.php:23`) chiama `ewx_registra()` con il gruppo "Locali e prenotazioni" e i fogli
`locali.css` e `locali.js`; con `$conWidget` aggiunge anche `widget.css` e `widget.js` (Zona servita, per il pulsante della mappa
`data-ew-mappa` di `widget.js`). Ogni widget esce dentro `.ed-widget.ed-w-<tipo>.ed-<id>`.

Aiuti comuni: `wl_wid()` (:30, l'id del widget nella pagina), `wl_percorso()` (:35), `wl_esito_qui()` (:40, l'esito `?wl=` vale
solo se `?w=` è questo widget), `wl_esito_html()` (:47), `wl_solo_editor()` (:54, un avviso solo nella tela: sul sito niente),
`wl_form_apri()` (:64, azione, configurazione firmata, pagina, widget, captcha di `moduli.js`), `wl_form_chiudi()` (:72, campo esca
`sito_web`, privacy, "Sono una persona"), `wl_campi_persona()` (:88), `wl_ctl_email_a()` (:95, il campo "A chi arriva la richiesta"
è `solo_admin`).

## I dieci widget

| Id | Riga | Note |
|---|---|---|
| `whatsapp_fisso` | `editor-widget-locali.php:154` | numero scritto o dalla sede (`sedi_per_widget`), orari "sempre", della sede o scritti qui (`wl_wa_stato()`, `locali-motore.php:828`); fuori orario frase, nascosto o normale; fumetto dopo N secondi, chiuso per la visita (`sessionStorage`), mai con "riduci il movimento" |
| `orario_corsi` | `editor-widget-locali.php:251` | griglia per giorni al computer, elenco al telefono; filtri per corso, insegnante, livello (GET `oc_corso`, `oc_insegnante`, `oc_livello` con `w`: vanno anche senza JavaScript); pulsante "Stampa l'orario" (solo con JavaScript, stampa la sola tabella) |
| `calendario_eventi` | `editor-widget-locali.php:390` | fonte addon Eventi (`evi_eventi`) o eventi scritti qui (`wl_ce_eventi()`, :362); `?mese=` e `?giorno=` con `w`; "Aggiungi al calendario" con `.ics`; dati per Google solo per gli eventi scritti qui (nodi `Event` nel `@graph` della pagina): quelli dell'addon li dà la pagina dell'evento |
| `arriviamo` | `editor-widget-locali.php:505` | zone con CAP, comuni e prefissi (`401*`), più le zone del sito a richiesta (`dal_sito`); risposta sì, forse, no (`wl_cap_cerca()`, `locali-motore.php:787`); con le Statistiche accese il conteggio per giorno senza dati personali (`wl_cap_conta()`, :801: niente utenti collegati, niente robot né browser senza finestra) |
| `zona_servita` | `editor-widget-locali.php:561` | cerchio disegnato in SVG con titolo, comuni in elenco; la mappa vera di OpenStreetMap solo al clic e solo con una sede con coordinate |
| `calendario_disponibilita` | `editor-widget-locali-b.php:45` | giorni dal pannello (calendari per nome) o dall'addon Prenotazioni (giorni con posti liberi di un servizio, `pren_giorni`); tocchi su arrivo e partenza; modulo "Chiedi queste date" (azione `date`) |
| `piantina_sala` | `editor-widget-locali-b.php:130` | passo 1 GET `sala_data` e `sala_fascia`; passo 2 i tavoli come radio sulla griglia (frecce da tastiera, elenco al telefono), occupati disattivati; modulo azione `tavolo` |
| `lista_attesa` | `editor-widget-locali-b.php:221` | per un evento dell'addon (solo a posti finiti, se scelto) o una lista libera; con un evento che ha già la sua lista nell'addon rimanda alla pagina dell'evento; il link del posto liberato `?wl_posto=&wl_t=` mostra "Prendi il posto" (POST azione `prendi`); ancora `#wl-attesa` |
| `posti_rimasti` | `editor-widget-locali-b.php:294` | solo eventi dell'addon con un limite di posti; mai numeri finti; soglia, barra, "Tutto esaurito" con il link |
| `biglietto_visita` | `editor-widget-locali-b.php:353` | foto o iniziali, contatti scritti o dalla sede, "Salva il contatto" (`.vcf` firmato), QR della pagina (`sicurezza_qr_svg`) in un `details`, nodo `Person` nel `@graph` |

## L'arrivo delle richieste (`includes/locali-api.php`)

`wl_api_avvia()` (:72): GET `azione=ics` e `azione=vcf`, tutto il resto solo POST (405); un'azione che nessun widget manda risponde 404 senza rimandi. Ogni modulo porta `cfg` (JSON in base64
url) e `firma` (HMAC con il segreto del sito e il nome dell'azione: `wl_firma()` e `wl_verifica()`, `locali-motore.php:160` e :166),
così una configurazione cambiata o presa da un altro modulo vale "robot". Controlli comuni in `wl_api_controlli()` (:51): stesso
sito (`wl_stesso_sito()`, `locali-motore.php:196`: Sec-Fetch-Site, Origin, Referer), campo esca, privacy, captcha
(`moduli_captcha_valido`), limite (`wl_troppi()`, :179: 8 richieste all'ora per tipo di richiesta, per impronta e per IP). Si torna
sempre alla pagina del widget con un 303 e `?wl=<esito>&w=<id>#<ancora>` (`wl_api_torna()`, :21); la pagina è ripulita da
`wl_pagina()` (`locali-motore.php:214`): niente indirizzi verso altri siti.

- `wl_api_date()` (:132): date vere, da oggi, al massimo un anno di soggiorno e due anni avanti, notti senza giorni occupati,
  persone entro il massimo; riga in `wl_richieste` e `wl_registra_invio()`.
- `wl_api_tavolo()` (:175): giorno entro "giorni avanti", turno della lista, tavolo della piantina, persone entro i posti del
  tavolo; sotto `GET_LOCK` (nome con database, prefisso, piantina, giorno, turno) si controlla che il tavolo sia libero.
- `wl_api_attesa()` (:220): lista `evento:<id>` o `lista:<nome>`; la stessa email due volte "gia"; 500 persone al massimo per lista;
  la persona entra nei contatti della newsletter con lo stato `solo_crm` e il consenso `attesa` (`wl_contatto()`,
  `locali-motore.php:603`), la newsletter solo con la sua spunta e la doppia conferma di sempre (`newsletter_richiesta`); email
  "Sei in lista d'attesa"; con un evento il giro parte subito.
- `wl_api_prendi()` (:263): il codice del link (48 esadecimali, nel database solo lo sha256) passa da "offerto" a "preso" con un
  UPDATE condizionato; con un evento l'iscrizione la fa l'addon Eventi (`evi_iscrivi`, con la sua email); se il posto non c'è più
  la persona torna in lista al suo posto ("esaurito"). Lista libera: avviso all'attività "Posto preso".

`wl_registra_invio()` (`locali-motore.php:417`): ogni richiesta sta anche in **Invii dei form** sotto il form di sistema
`richieste-locali` (nato al primo uso, `wl_form_id()`, :403), avviso all'attività con il Reply-To della persona
(`moduli_intestazioni`), evento `modulo_inviato` per gli addon (il CRM la vede come le altre).

## La lista d'attesa che gira da sola

`wl_attesa_giro()` (`locali-motore.php:709`) senza cron: parte alla visita di una pagina con il widget, dal pannello e dopo ogni
iscrizione a una lista, al massimo ogni 120 secondi (impostazione `wl_giro`). Offerte scadute diventano "scaduto"; per ogni evento
con posti liberi e persone in attesa `wl_offri_al_primo()` (:654, transazione con `FOR UPDATE`, una offerta alla volta per lista)
manda al primo l'email con il link (`wl_email_offerta()`, :690). Per le liste libere il posto lo offre l'attività dal pannello
("Avvisa il primo").

## Tabelle (nate al primo uso, `wl_installa()`, `locali-motore.php:132`)

| Tabella | Colonne |
|---|---|
| `wl_disponibilita` | calendario, giorno (unici insieme), stato, prezzo, nota |
| `wl_piantine` | nome, dati (JSON: larghezza, altezza, note, tavoli con id, numero, posti, forma, x, y, l, a, zona) |
| `wl_richieste` | tipo (date, tavolo), chiave (calendario o piantina), dal, al, fascia, tavolo, persone, nome, email, telefono, note, stato, pagina, impronta |
| `wl_attesa` | lista, titolo, evento_id, nome, email, contatto_id, stato, token (sha256), offerta_scade, ore, pagina, impronta |
| `wl_cap` | giorno, chiave, esito, n (solo con le Statistiche) |
| `wl_limiti` | impronta, azione, creato |

Una piantina è pulita da `wl_piantina_pulisci()` (:531): lati 4-40 caselle, al massimo 80 tavoli, posti 1-40, forme quadrato,
tondo, lungo, tavoli dentro la sala. Un tavolo è occupato con una richiesta "chiesta" o "confermata" (`wl_tavoli_occupati()`, :578);
una data diventa occupata sul sito solo con la richiesta confermata.

## Il pannello (`includes/locali-pannello.php`)

`require_admin()`; schede Richieste (conferma, rifiuta, rimetti da confermare; non si confermano due persone sullo stesso tavolo e
turno), Disponibilità (giorni a spunte o dal-al, stato, prezzo, nota), Piantine (tabella dei tavoli e anteprima con trascinamento),
Liste d'attesa (chi c'è, "Avvisa il primo", togli, rimetti), CAP chiesti (solo con le Statistiche). POST con il gettone CSRF, poi
Post/Redirect/Get (`wlp_vai()`, :23) e pagine pronte svuotate (`wlp_cache()`, :29). Variabili con il prefisso `$wlp` (trappola
della 2.3.2).

## Pagine pronte

I widget che dipendono dal giorno o dalle richieste (disponibilità, piantina, lista, posti, il CAP con una domanda) scrivono
`data-pp-no`: la pagina non va fra le pagine pronte. Il pannello svuota le pagine pronte quando cambia giorni, tavoli o liste.

## Anti doppioni (regola di Danilo)

Contatti nella base della newsletter (`solo_crm`, consenso `attesa`), richieste nel motore dei form (Invii dei form, evento
`modulo_inviato`), eventi e posti dall'addon Eventi (mai una tabella di eventi in più), conteggi solo con le Statistiche, dati
dell'attività dalle sedi (numero WhatsApp, orari, contatti del biglietto, centro della zona).
