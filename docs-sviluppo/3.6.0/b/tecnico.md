## 91. Collegare altri programmi: chiavi API, API dei contatti, webhook, registro e colori (3.6.0)

Tutto nel nucleo, spento finché non si crea la prima chiave o si accoda il primo webhook: senza, nessuna tabella nasce e nessuna query
parte (il giro e il cron guardano solo due impostazioni, `integrazioni_schema` e `integrazioni_coda_attesa`). Un sito aggiornato senza toccare
niente esce identico al byte nelle pagine pubbliche; `/tema/colori.css` prima era una 404.

### 91.1 Il motore: `includes/integrazioni.php`

- Costanti (`integrazioni.php:26-42`): permessi `contatti:scrivi`, `contatti:leggi`, `ordini:leggi` (il terzo pronto per chi farà gli ordini;
  il filtro `integrazioni_permessi` ne aggiunge altri, `:252`), 120 chiamate al minuto per chiave, 30 chiavi sbagliate in 10 minuti per
  indirizzo, 90 giorni di registro, attese 1, 5, 15, 60, 360, 1440 minuti, 5 secondi per invio, corpo del webhook fino a 256 KB, dati del
  registro fino a 2 KB.
- Tabelle (`:48`, `integrazioni_installa()` `:95`, impronta `integrazioni_schema` `:101`): `integrazioni_chiavi` (nome, inizio visibile,
  `hash` CHAR(64) unico, permessi, creato, creato_da, ultimo, usi, revocato), `integrazioni_registro` (creato, verso `ricevuta|inviato`,
  canale, esito `ok|rifiutato|errore`, motivo, dati JSON, chiave_id, coda_id), `integrazioni_coda` (canale, url, segreto cifrato, evento,
  corpo, id_messaggio, tentativi, stato `attesa|invio|inviato|fallito`, prossimo, esito). utf8 a 3 byte come il resto: ogni testo passa da
  `integrazioni_testo()` (`:118`) che toglie i caratteri a 4 byte e i caratteri di controllo. Provate con `sql_mode` stretto.
- Registro: `integrazioni_registra($verso, $canale, $esito, $motivo, $dati)` (`:167`) con `_chiave_id` e `_coda_id` dentro `$dati`; i dati
  passano da `integrazioni_dati_puliti()` (`:142`), che toglie ogni campo dal nome di segreto (`integrazioni_nome_segreto()`, `:127`: chiave,
  segreto, password, token, authorization, firma...) e gli indirizzi li accorcia senza query string (`integrazioni_url_pulito()`, `:132`).
  Elenco con filtri e pagine `integrazioni_registro_elenco()` (`:216`), pulizia oltre 90 giorni (registro e coda chiusa) `integrazioni_pulizia()`
  (`:239`), chiamata dal giro quotidiano completo (`includes/giro.php:170-177`).
- Chiavi: `plk_` più 32 byte casuali in base64url (`integrazioni_chiave_nuova()`, `:278`); nel database solo l'HMAC
  `'integrazioni|' . moduli_segreto()` (`integrazioni_hash()`, `:272`) e i primi 10 caratteri per riconoscerla. `integrazioni_chiave_crea()`
  (`:285`) restituisce la chiave una volta sola; `integrazioni_chiave_revoca()` (`:303`) vale dalla richiesta dopo.
- `integrazioni_chiave_verifica($permesso)` (`:364`): legge `Authorization: Bearer` (anche `REDIRECT_HTTP_AUTHORIZATION` e `getallheaders()`,
  `:324`); un indirizzo con 30 chiavi sbagliate in 10 minuti riceve 429 (anche con una chiave giusta, finché non scade la finestra: scelta per
  non dare un oracolo); chiave assente 401, sconosciuta o revocata 401, permesso mancante 403 con il nome del permesso in parole, oltre 120 al
  minuto 429 con `Retry-After`. Ogni rifiuto e ogni chiamata va nel registro; `ultimo` e `usi` si aggiornano. Risposte con
  `integrazioni_json()` (`:331`, `no-store`, `nosniff`). Limiti con `sicurezza_limite`-stile su righe `integ:` di `sicurezza_tentativi`
  (`integrazioni_limite()`, `:352`; l'indirizzo è un HMAC, `:345`).
- Segreti: cifrati con una chiave derivata da `CMS_SEGRETO` e `moduli_segreto()` (`:408-440`, AES-256-GCM con OpenSSL, sodium di riserva),
  come Hubble; mai nel registro, mai a schermo.
- Webhook: `integrazioni_webhook_accoda($canale, $url, $segreto, $evento, $corpo, $id_messaggio)` (`:453`) controlla l'indirizzo con
  `nl_aut_webhook_controlla()` delle automazioni (`integrazioni_url_controlla()`, `:442`: solo https, mai indirizzi interni; in prova
  `CMS_WEBHOOK_LOCALE`), mette la riga in coda e tenta subito a fine richiesta (`integrazioni_subito()`, `:485`, dopo `fastcgi_finish_request`
  se c'è). `integrazioni_invia()` (`:505`) prende la riga con un UPDATE condizionato (`attesa` -> `invio`: due giri non mandano due volte),
  `integrazioni_manda()` (`:537`) fa il POST con cURL all'indirizzo risolto e fissato (`CURLOPT_RESOLVE`), senza rimandi, senza proxy, 5 s;
  intestazioni `X-Plume-Evento`, `X-Plume-Id` (uguale a ogni tentativo), `X-Plume-Tempo`, `X-Plume-Firma: sha256=<HMAC di "tempo.corpo">`.
  2xx = arrivato; altrimenti attesa dopo 1, 5, 15, 60 minuti, 6 e 24 ore, poi `fallito`. Ogni tentativo è una riga del registro.
  Giro della coda `integrazioni_coda_giro()` (`:581`: rimette in attesa le righe ferme in `invio` da oltre 10 minuti) dal giro quotidiano
  (`giro.php:172-176`) e dal cron (`cron.php:195-202`, solo se `integrazioni_coda_attesa` è 1); Riprova a mano `integrazioni_webhook_riprova()`
  (`:600`). Il protocollo per chi riceve è in `docs-sviluppo/3.6.0/b/protocollo-webhook.md`.

Riuso: forma della chiave, hash HMAC, lettura del Bearer e risposta JSON vengono dalle chiavi personali dell'addon AI collegate
(`addon/ai-collegate/includes/oauth.php`), portati nel nucleo con nomi propri; la cifratura dei segreti segue Hubble; i limiti usano la
tabella `sicurezza_tentativi` come `sicurezza_limite()`; i controlli degli indirizzi sono quelli del passo Webhook delle automazioni.

### 91.2 L'API dei contatti: `api/contatti.php` e `includes/integrazioni-api.php`

`api/contatti.php` include il motore e chiama `integrazioni_api_contatti()` (`integrazioni-api.php:36`): OPTIONS 204, POST con
`contatti:scrivi`, GET `?email=` con `contatti:leggi`, il resto 405. Corpo oltre 64 KB 413, JSON rotto o non oggetto 400.
`integrazioni_api_contatto_scrivi()` (`:108`) usa solo le funzioni della newsletter e del CRM che ci sono:

- email valida obbligatoria; un indirizzo soppresso (`newsletter_soppresso`) 409; i limiti di contatti con `limiti_lucchetto_*`;
- contatto nuovo: con `consenso.newsletter` vero (data facoltativa, mai nel futuro, fonte obbligatoria) nasce `attivo` con
  `nl_consenso_registra()` tipo `api`, entra nelle liste chieste (o nella principale) e parte l'innesco `iscrizione`; senza consenso nasce
  `solo_crm`, senza liste;
- contatto esistente: si aggiorna per email (mai doppioni); `solo_crm` o `in_attesa` con il consenso diventa `attivo`; uno in lista nera
  (`NL_BLOCCATI`) non torna mai iscritto (avviso nella risposta);
- nome, cognome (`integrazioni_api_testo()`, `:73`: niente tag e niente `<` `>`), attributi per nome tranne quelli di sistema
  (`INTEGRAZIONI_API_ATTR_NO`, `:27`); tag tolti e poi aggiunti con `newsletter_tag_aggiungi()`, che fa partire "Riceve un tag" per i contatti
  attivi;
- risposta `{ok, id, creato, stato, iscritto, liste, tag_aggiunti, tag_tolti, attributi, avvisi}`; nel registro l'email è mascherata
  (`integrazioni_api_email_vedi()`, `:65`).

`integrazioni_api_contatto_leggi()` (`:270`) restituisce stato, nome, liste, tag e attributi (senza quelli di sistema), 404 se non c'è.

### 91.3 Il pannello

- `admin/integrazioni.php` (Impostazioni > Collegamenti, solo admin): crea (nome, permessi), la chiave nuova una volta sola in un campo che
  si copia al clic (dalla sessione, poi tolta), elenco con permessi, creata, ultima volta usata, Revoca con conferma; gli indirizzi
  dell'API con un esempio `curl`; il foglio dei colori con l'elenco delle variabili. Eventi in `sicurezza_log`.
- `admin/integrazioni-registro.php` (Impostazioni > Registro delle integrazioni, solo admin): "Invii non ancora arrivati" con Riprova, poi il
  registro con filtri verso, esito, canale, periodo e 50 righe per pagina.
- Menu in `admin/includes/admin-header.php:93` e `:105-106`.

### 91.4 Il foglio dei colori: `includes/tema-colori.php`

`/tema/colori.css` (`sito/index.php:390`, Nginx `install/esempi/nginx.txt:42`): `tema_colori_servi()` (`tema-colori.php:76`) risponde con
`text/css`, `Cache-Control: public, max-age=300`, `Access-Control-Allow-Origin: *`, `Cross-Origin-Resource-Policy: cross-origin`, ETag con 304,
`X-Robots-Tag: noindex`; OPTIONS 204. `tema_colori_variabili()` (`:33`) legge Stile del sito (`design_valori()`): `--plume-colore-<id>` per ogni
colore globale, `--plume-font-<id>` e `--plume-font-<id>-peso`, `--plume-raggio-pulsanti`, `--plume-raggio-immagini`, `--plume-raggio-campi`,
`--plume-larghezza`. I valori passano da `tema_colori_colore()` e `tema_colori_misura()` (`:16`, `:22`): niente testo che chiude la regola.

### 91.5 Corsi: tag e automazioni (addon Corsi 1.2.0)

- Colonna `corsi.tag` (`addon/corsi/includes/corsi.php:87`), campo "Tag a chi finisce il corso" (`admin-corso.php:104`), salvato con
  `corsi_tag_pulito()` (`corsi.php:628`).
- `corsi_certificato_crea(..., &$nuovo)` (`corsi.php:689`) dice se il certificato è di questa richiesta; solo allora `corsi_completa()` chiama
  `corsi_completato()` (`:619-623`, `:641`): trova il contatto per email (o, se il corso ha un tag, lo crea `solo_crm` con fonte `corsi`),
  scrive la storia, dà il tag, fa partire l'innesco `corso` (`newsletter_flussi_innesco`) e `cms_evento('corso_completato', ...)`. Togliere la
  spunta a una lezione non toglie il tag.
- Innesco "Completa un corso" con il corso facoltativo: filtri `automazioni_inneschi`, `automazioni_inneschi_con_id`, `automazioni_inneschi_cosa`
  in `addon/corsi/modulo.php:35-37`.

### 91.6 Webhook delle automazioni

Il passo Webhook (`newsletter-automazioni.php:113-117`) manda anche `X-Plume-Evento: automazione`, `X-Plume-Tempo` e `X-Plume-Id`
(`aut-<flusso>-<nodo>-<iscritto>-<corsa>`). La firma resta quella di sempre (HMAC del solo corpo) per non rompere chi la verifica già.

### 91.7 Prove

`prove/prova-360-b.js` (73 controlli; vuole `prove/integrazioni-finto.php` sulla porta data, di partenza 9736, e `prove/integrazioni-cli.php`),
`prove/attacchi-360-b.js` (gruppo 106, 66 attacchi; da solo o dentro `tools/sicurezza-prova.js`).
