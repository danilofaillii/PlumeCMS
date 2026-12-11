## 98. Il database in sola lettura (3.11.0)

Richiesta di Danilo: "Voglio che in impostazioni aggiungi anche la possibilità di avere una pagina per eseguire SQL in sola lettura."
Pagina Impostazioni > Database (sola lettura), solo amministratore.

### 98.1 File

| File | Cosa fa |
|---|---|
| `cms/includes/sql-lettura.php` | il motore: controllo della query, esecuzione in sola lettura, maschere, conferma della password, query recenti, registro |
| `cms/admin/sql-lettura.php` | la pagina: conferma, modulo, risultato, CSV, tabelle, recenti, chiudi |
| `cms/admin/includes/admin-header.php:93`, `:111` | la voce "Database (sola lettura)" nel gruppo Impostazioni, solo con `$sonoAdminMenu` |
| `cms/includes/sicurezza.php:215` | l'evento `sql_lettura` ("Database in sola lettura") in `SICUREZZA_EVENTI`, per il filtro del registro |
| `cms/admin/assets/campi-protetti.js:33-34` | `data-sempre-protetto`: il campo va sempre in base64 (`~b64~`), anche senza virgolette, perché ModSecurity blocca i POST con `SELECT ... FROM` |

### 98.2 Costanti (`includes/sql-lettura.php:17-29`)

`SQLL_RIGHE_MAX` 500 righe (pagina e CSV), `SQLL_CELLA_MAX` 300 caratteri a schermo, `SQLL_CELLA_CSV` 32000 nel CSV (il massimo
di una cella dei fogli di calcolo), `SQLL_QUERY_MAX` 20000 caratteri, `SQLL_TEMPO_MS` 5000, `SQLL_CONFERMA_SECONDI` 900,
`SQLL_PW_MAX` 5 e `SQLL_PW_FINESTRA` 900, `SQLL_RECENTI` 10, `SQLL_MASCHERA` quattro punti U+2022, `SQLL_PRIME` le prime parole
ammesse (SELECT, SHOW, DESCRIBE, DESC, EXPLAIN, WITH).

### 98.3 La sola lettura, a livelli

1. **Il testo** (`sqll_scheletro()`, `:57`; `sqll_controlla()`, `:104`). Uno scanner suo toglie stringhe (`'` e `"`, con `\` e
   virgolette doppie), commenti (`#`, `-- `, `/* */`) e mette da parte gli identificatori fra apici inversi; rifiuta i commenti
   eseguibili `/*!`, `/*+`, `/*M!`, stringhe o commenti non chiusi, la barra rovescia fuori dalle stringhe e i caratteri di controllo.
   Sullo scheletro: una sola istruzione (un `;` finale è ammesso), la prima parola fra `SQLL_PRIME` (la parentesi davanti solo per
   SELECT e WITH), nessuna delle parole e funzioni di `sqll_vietate()` (`:35`: istruzioni che scrivono o amministrano, transazioni,
   `INTO`, `OUTFILE`/`DUMPFILE`, `FOR UPDATE`/`SHARE`, `LOCK`, `SLEEP`, `BENCHMARK`, le funzioni di lock, `LOAD_FILE`, le funzioni
   che aspettano la replica, le sequenze, `:=`), un identificatore fra apici inversi seguito da `(` (funzione nascosta). Il messaggio
   di rifiuto dice la parola in parole semplici.
2. **Il database** (`sqll_esegui()`, `:203`). Tempo massimo di sessione (`MAX_EXECUTION_TIME` su MySQL, `max_statement_time` su
   MariaDB, riconosciuta da `SELECT VERSION()`), `START TRANSACTION READ ONLY` (`:220`), query non bufferizzata
   (`sqll_attr_bufferizzata()`, `:192`: `Pdo\Mysql::ATTR_USE_BUFFERED_QUERY` su PHP 8.4), righe lette una alla volta fino a
   `$max` più una per sapere se ce ne sono altre, `closeCursor()` e `ROLLBACK` sempre in `finally` (`:238-239`), tempo rimesso com'era
   (`:243-244`). Le istruzioni impilate sono già spente da `db()` (`db_attr_istruzioni_impilate()`).
3. **Il ritmo** (`admin/sql-lettura.php:61`): `sicurezza_limite('sql-lettura:<id>', 60, 60)`, 60 query al minuto per utente.

### 98.4 Le maschere

- `sqll_sensibile()` (`:133`): un nome di colonna è sensibile se contiene password, passwd, secret, segret, token, chiave, chiavi,
  totp, apikey, o se una sua parte (divisa da `_`, `-`, spazi, cambi di maiuscola) è pass, pwd, hash, key, keys, salt, api.
  Eccezione: `setting_key` (il nome dell'impostazione, non un segreto).
- `sqll_valore_segreto()` (`:143`): un valore che comincia con `$2y$`, `$argon2` o `-----BEGIN` è mascherato anche in una colonna dal nome innocuo.
- `sqll_maschera_query()` (`:153`): se la query nomina un identificatore sensibile (anche rinominato con `AS`, dentro una funzione o
  in una sottoquery), **tutte** le colonne escono mascherate e la pagina dice perché (`#sq-tutto`). Se la query nomina `setting_value`
  senza `setting_key` nel risultato, tutto mascherato: non si sa di quale impostazione è il valore.
- `sqll_maschera_riga()` (`:170`): applica le regole riga per riga; nelle righe di `settings` il valore è mascherato quando la sua
  `setting_key` è sensibile. Il CSV passa dalla stessa funzione.

### 98.5 Conferma della password

`sqll_confermata()` (`:299`), `sqll_conferma_segna()` (`:309`): `$_SESSION['sql_lettura'] = [utente, fino]`, 15 minuti, legata all'id
dell'utente. Le password sbagliate contano in `sicurezza_tentativi` con la chiave `limite:sql-lettura-pw:<id>` (`sqll_pw_sbagliata()`,
`:326`): alla quinta in 15 minuti la pagina resta chiusa 15 minuti, una riga `blocco` nel registro e `sicurezza_avvisa()`. Il login
e il resto del pannello non sono toccati (scelta: una password sbagliata qui non deve chiudere fuori l'amministratore).
`sqll_pw_giusta()` azzera il conto. "Chiudi adesso" toglie la conferma.

### 98.6 Pagina (`admin/sql-lettura.php`)

- `:14`: chi è entrato e non è amministratore riceve una pagina 403 (e una riga nel registro), anche in GET: `require_admin()`
  manderebbe il redattore alla dashboard senza dire niente.
- GET `?tabella=<nome>` scrive `SELECT * FROM <nome> LIMIT 50` solo se il nome è nell'elenco di `sqll_tabelle()` (`:276`,
  information_schema con il prefisso, `LIKE` con `_` protetto); `?recente=<n>` rimette una query recente.
- POST con CSRF: `conferma`, `chiudi`, `esegui`, `csv`. Il CSV (`:68-86`) si scrive in `php://temp` (2 MB in memoria, poi file),
  BOM UTF-8, `;`, `sicurezza_csv_riga()` contro le formule, nome `query-AAAAMMGG-hhmmss.csv`, `no-store`.
- `sqll_registra()` (`:351`): `sicurezza_log('sql_lettura', utente, id, "<esito> (<n> righe) | <query>")`, query tagliata a 1000
  caratteri, caratteri a 4 byte sostituiti. Esiti: `password confermata...`, `eseguita`, `CSV scaricato`, `errore del database`,
  `rifiutata: <motivo>`, `rifiutata: password non confermata`, `rifiutata: troppe query in un minuto`.
- `sqll_errore_chiaro()` (`:252`): i codici MySQL più comuni in parole (1064, 1146, 1054, 1052, tempo scaduto 3024/1969/1317,
  sola lettura 1792/1207/1290/1036, permessi, funzione sconosciuta, parametri); percorsi e nome del database tolti.
- `sqll_recenti_aggiungi()` (`:342`): impostazione `sql_lettura_recenti_<id>`, JSON, 10 voci, 5000 caratteri l'una.
- Interfaccia: form-card, griglia `minmax(0,1fr) 19rem` (una colonna sotto 980 px), query in monospace, tabella in `.sq-scorri`
  (scorre di lato dentro il riquadro; `display:table!important` contro le tabelle a schede di `admin.css` sotto 640 px,
  `data-no-schede`), pulsanti alti 44 px, solo variabili degli aspetti, niente gestori in linea, funziona senza JavaScript.

### 98.7 Cosa non cambia

Un sito che non apre la pagina è identico: nessuna tabella nuova, nessuna impostazione scritta, nessun file caricato fuori dalla
pagina. `campi-protetti.js` cambia solo per i campi con `data-sempre-protetto` (c'è solo la query).

### 98.8 Prove

`prove/prova-3110-s.js` (47 controlli nel browser), gruppo 112 `prove/attacchi-3110-s.js` (80 query d'attacco più CSV, tempi,
fughe di segreti, transazione, ritmo, registro, blocco della password; si lancia anche da solo), schermate
`docs-sviluppo/3.11.0/schermate-3110-s.js`.
