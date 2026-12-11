## 97. I moduli personalizzati dei siti in Hubble (3.11.0)

Richiesta di Danilo dell'11 dicembre 2026: "Voglio che anche in hubble sia evidenziata la presenza di moduli nel sito." Segue i capitoli 95
(i moduli personalizzati nel pannello) e 96 (la spunta "Aggiorna da solo anche se il sito ha moduli suoi"): un sito con moduli e la spunta
spenta non installa da solo né con "Aggiorna ora", e fino alla 3.10.0 la console diceva solo "Da aggiornare a".

### 97.1 Lato sito: la voce `moduli` del rapporto

- `includes/hubble.php:427-428`: `hubble_rapporto_dati()` aggiunge `$r['moduli'] = hubble_moduli()` in un try/catch (null e una riga nel
  log se qualcosa va storto: il rapporto parte lo stesso).
- `includes/hubble.php:433-434`: `HUBBLE_MODULI_MAX` = 20, i moduli descritti al massimo; `quanti` resta il numero vero.
- `includes/hubble.php:436-443`: `hubble_testo_corto($t, $max)`: UTF-8 valido, caratteri di controllo (anche U+0085, U+2028, U+2029) e spazi
  ripetuti diventano uno spazio, niente caratteri a 4 byte (`sito_senza_4byte()` se c'è), al massimo `$max` caratteri.
- `includes/hubble.php:452-471`: `hubble_moduli()`: null se `includes/moduli-sito.php` (3.9.0) non c'è; carica `giro.php` per
  `agg_auto_con_moduli()`. Per i primi 20 nomi di `moduli_sito_nomi()` (che già salta `plume-motore` e i nomi non validi):
  `moduli_sito_manifesto($n)` (dal modulo se acceso, letto come testo se fermo, mai eseguito da fermo) in un try/catch; il nome leggibile
  con la cartella del sito (`dirname(__DIR__)` e il suo `realpath`) sostituita da "..." prima del taglio (un manifesto può scriverci
  `__FILE__`), poi `hubble_testo_corto(..., 80)`, vuoto = il nome della cartella; la versione solo se `^[0-9A-Za-z][0-9A-Za-z.+-]{0,19}$`,
  altrimenti ''; `fermo` = `moduli_sito_fermo($n) !== null`. Ritorna `{quanti, elenco, aggiorna_da_solo}`. Mai descrizione, autore,
  percorsi, codice.
- Protocollo: `docs-sviluppo/hubble-protocollo.md`, voce `moduli`.

### 97.2 Console: pulizia e lettura

- `addon/hubble/includes/api.php:276-277`: `hc_rapporto_pulisci()` tiene `moduli` = `hc_moduli_pulisci()`.
- `addon/hubble/includes/api.php:282-303`: `HC_MODULI_ELENCO` = 20; `hc_moduli_pulisci()`: null se non è un oggetto o `quanti` non è un
  numero; dei primi 20 elementi tiene solo quelli con nome `^[a-z][a-z0-9_-]{0,60}$` (come `moduli_sito_nome_ok()`), niente `plume-motore`
  né doppioni; nome leggibile `hc_testo(..., 80)` solo se scalare (vuoto = il nome), versione con la regola del sito, `fermo` e
  `aggiorna_da_solo` veri solo se `=== true`; `quanti` fra 0 e 10.000 e mai meno degli elencati. Tutti gli altri campi si perdono.
- `addon/hubble/includes/console.php:1019-1040`: `hc_moduli($s)` (la voce dal rapporto salvato, null per i siti prima della 3.11.0),
  `hc_moduli_quanti($s)`, `hc_moduli_bloccano($s)` (moduli > 0 e `aggiorna_da_solo` falso).

### 97.3 Console: semaforo, filtro, etichetta, riquadro, mensile

- `addon/hubble/includes/console.php:1791-1800`: in `hc_problemi()`, ramo degli aggiornamenti: quando c'è una versione da installare
  (`$disp`) e `hc_moduli_bloccano()`, al posto della voce "Da aggiornare a X" una voce gialla (`liv` attenzione, `cat` aggiornamenti,
  `tipo` 'moduli') con `breve` "Da aggiornare a X, ha moduli suoi", il perché e il "Cosa fare" (singolare e plurale). Nessuna voce se non
  c'è niente da installare o se la spunta è accesa (resta la voce di sempre). Il `tipo` evita una categoria nuova: semafori, conti e
  grafici del Riepilogo restano quelli.
- `addon/hubble/includes/lanci.php:40,65,83`: filtro `moduli` "Con moduli suoi" in `HC_FILTRI`, `moduli` in `hc_breve()`, regola in
  `hc_filtro_passa()`. Vale nell'indirizzo (`?f=moduli`) come gli altri filtri e c'è sempre (anche con 0).
- `addon/hubble/includes/insieme.php:173,293`: l'etichetta nelle tessere di Insieme e nell'elenco di Sito (non sui siti ridotti oltre il
  limite). `insieme.php:181-189` `hc_moduli_etichetta($n)`: `<span class="hc-etichetta hc-et-moduli" title="...">Moduli suoi: N</span>`,
  '' con 0. `insieme.php:334`: il messaggio "Nessun sito con moduli suoi".
- `addon/hubble/includes/insieme.php:191-220` `hc_moduli_riquadro($s, $prop)`: `section#hc-moduli` sotto i semafori della scheda
  (`insieme.php:487-488`), solo con moduli: titolo con il numero, `ul#hc-moduli-elenco` (nome leggibile, cartella se diversa, versione,
  Acceso o Fermo), "E altri N" oltre i 20, `p#hc-moduli-stato` (si aggiorna da solo / non si aggiorna da solo e perché) e "Cosa fare" con
  "Aggiorna comunque" solo per il tecnico proprietario; al cliente "Gli aggiornamenti li decide il tecnico che segue il sito." Tutto con
  `h()`.
- `addon/hubble/includes/insieme.php:393-394`: in `hc_azioni_problema()` la voce `tipo` 'moduli' ha "Apri il pannello del sito" e
  "Aggiorna comunque" (`#hc-cf-comunque-mod`, `forza=1`, la seconda conferma di sempre, capitolo 59.21), non "Aggiorna a X" (il sito la
  rifiuterebbe). Il pulsante "Aggiorna a X" fra le Azioni della scheda resta com'era.
- `addon/hubble/includes/mensile.php:256` e `311-313`: `moduli` dall'ultimo rapporto del mese e la riga "Moduli personalizzati" nella
  sezione Aggiornamenti (in giallo se non si aggiorna da solo).
- `addon/hubble/assets/hubble.css:768-780`: `.hc-et-moduli`, `.hc-moduli` e figli, solo con le variabili della console
  (`--hc-attenzione-rgb`, `--hc-tinta`, `--testo`, `--vetro`).

### 97.4 Cosa non cambia

Un sito prima della 3.11.0 non manda la voce: niente etichetta, riquadro, filtro (conta 0) né voce nuova; la console si comporta come la
3.10.0. Un sito senza moduli manda `quanti` 0: niente. Le pagine pubbliche dei siti non cambiano. Il Riepilogo non ha numeri nuovi (i siti
gialli per i moduli contano fra i gialli di sempre).

### 97.5 Prove

`prove/prova-3110-h.js` (60): parte sito con `prove/moduli-prova/bottega-rossi` e un ponte finto, parte console con rapporti firmati, filtro,
etichette, scheda, Cosa fare, seconda conferma, mensile, telefono, cliente. `prove/attacchi-3110-h.js`, gruppo 111 (41): rapporti firmati
cattivi (HTML, script, a capo, 10.000 caratteri, 500 moduli, numeri strani, tipi sbagliati, percorsi), firma mancante o sbagliata, cliente e
altro tecnico su filtro e "Aggiorna comunque", gettone CSRF, la cartella del sito scritta nel manifesto. Schermate del manuale (capitolo 43
del manuale della sicurezza): `docs-sviluppo/3.11.0/schermate-3110-h.js`.
