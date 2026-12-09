## 90. La Vetrina che vende servizi e pacchetti digitali ad aziende (3.6.0)

Sei aggiunte all'addon Vetrina (`cms/addon/vetrina/`, addon 1.1.0), generiche per qualunque negozio. Tutte spente o vuote di
partenza: un negozio che non le usa esce come prima (stesse pagine, stesso checkout, stesse email). Il nucleo cambia in un solo
punto (90.7).

### 90.1 Tabelle e impostazioni

- `vt_tabelle()` (`includes/vetrina.php:34`): `vetrina_prodotti.senza_consegna` TINYINT (la colonna `codice` c'era già dalla 2.0.0,
  non usata nel pannello), `vetrina_varianti.codice` VARCHAR(60), `vetrina_ordini.fatturazione` TEXT (JSON o NULL), `pagato_at`
  DATETIME NULL, `stripe_sessione` e `stripe_pi` VARCHAR(255). Le tabelle nate prima ricevono le colonne da `vt_installa()`
  (`includes/vetrina.php:119`, righe 125-131), che parte quando cambia l'impronta di `vt_schema()`.
- Impostazioni predefinite (`includes/vetrina.php:196-199`): `carta` 0, `stripe_chiave` e `stripe_firma` (cifrate), `fattura` 0.
- Costanti: `VT_METODI` con `carta` (`:19`), `VT_WEBHOOK_MAX` 5 (`:21`), `VT_CONSEGNE` con `nessuna` (`:23`).
- Segreti: `vt_chiave_cifra()`, `vt_cifra()`, `vt_decifra()` (`:250`, `:256`, `:268`), come il CRM: AES-256-GCM (`v1:`) o
  sodium (`v2:`), chiave derivata da `moduli_segreto()` e `CMS_SEGRETO` con l'etichetta `plumecms|vetrina|segreti|`. In chiaro
  non escono mai nel pannello dopo il salvataggio né nei registri.

### 90.2 Codice prodotto (SKU) e prodotti senza consegna

- `vt_codice_pulito()` (`:496`) e `vt_codici_controlla($id, $codice, $varianti)` (`:505`): i codici del prodotto e delle sue
  varianti attive sono diversi fra loro e da quelli degli altri prodotti e delle varianti attive degli altri prodotti
  (collazione del database: maiuscole e minuscole uguali). Chiamata da `vt_prodotto_salva()` (`:531`) prima della transazione:
  un doppione non salva niente e torna il messaggio "Il codice prodotto «X» è già usato dal prodotto «N»...". Il controllo
  non regge due salvataggi nello stesso istante (non c'è un indice unico su due tabelle): scelta voluta, il pannello del
  negozio lo usa una persona alla volta.
- `vt_carrello_calcola()` (`:740`): ogni riga ha `codice` (della variante, se no del prodotto) e `senza_consegna`; un carrello
  di sole righe senza consegna non ha spedizione e torna `senza_consegna` vero (`:765`).
- `vt_metodi_attivi(bool $senzaConsegna)` (`:236`): la carta per prima quando è pronta; il pagamento alla consegna non c'è per
  un carrello senza consegna.
- `vt_ordine_leggi($p, $senzaConsegna)` (`:797`): consegna `nessuna`, niente indirizzo. `vt_ordine_crea()` (`:890`) copia il
  `codice` nelle righe dell'ordine (`:908`): se poi il codice cambia, l'ordine tiene quello di allora.
- Pannello: `includes/admin-prodotto.php` (campo "Codice prodotto (facoltativo)", colonna "Codice prodotto" delle varianti
  `var[i][codice]`, spunta `#vt-senza-consegna`). Sito: `includes/sito.php`, `vt_pagina_ordine()` (`:273`) senza consegna mostra
  la frase `[data-vt-senza-consegna]` al posto della scelta e dell'indirizzo.

### 90.3 Privato o Azienda

- Impostazione `fattura` (riquadro `#vt-fattura` di `includes/admin-impostazioni.php`). Spenta: il checkout non cambia.
- `vt_piva_it_valida()` (`:831`): 11 cifre con la cifra di controllo. `vt_fatturazione_leggi($p)` (`:848`): solo con
  `cliente=azienda` e l'impostazione accesa; ragione sociale, partita IVA (prefisso IT tolto; per un altro paese due lettere e
  2-13 caratteri, nazione da lì, SDI e PEC non obbligatori), codice fiscale (11 cifre o 16 caratteri), SDI di 7 caratteri o
  PEC (almeno uno per l'Italia; PEC senza a capo, virgole, `<>`), sede con CAP di 5 cifre e provincia di due lettere. Torna
  `[dati, errori]`; gli errori vanno sotto i campi.
- Sito: sezione "Fattura" in `vt_pagina_ordine()` (`includes/sito.php:332`), radio `name=cliente`, blocco `[data-vt-azienda]`
  mostrato e nascosto da `assets/vetrina.js` (senza JavaScript i campi si vedono sempre).
- Uscite: `vt_fatturazione_righe()` (`:1125`) e `vt_fatturazione_html()` (`:1133`) per l'email al negozio; riquadro
  `#vt-fatturazione` in `includes/admin-ordini.php:73` (campi in sola lettura con `data-copia-se-stesso`); colonne del CSV.

### 90.4 Stati, eventi e CSV

- `vt_ordine_stato($id, $stato, $avvisa, $messaggio, $da, $soloDa)` (`:989`): voce della storia con `da` (per esempio "Stripe"),
  UPDATE condizionato allo stato di prima (`WHERE id = ? AND stato = ?`): due cambi nello stesso istante non scrivono due volte;
  `$soloDa` cambia solo se l'ordine è ancora in quello stato. Dopo il commit chiama `vt_ordine_eventi()`.
- `vt_ordine_eventi($o, $stato)` (`:1168`): i webhook dell'evento; su `pagato` un UPDATE condizionato `pagato_at IS NULL`
  decide la prima volta e solo allora `vt_innesco_pagato()`. `vt_ordine_crea()` chiama l'evento `nuovo`.
- `vt_ordini_csv($ordini)` (`:1453`): punto e virgola, una riga per riga d'ordine, 25 colonne, BOM; una cella che comincia
  con `= + - @`, tabulazione o a capo prende un apostrofo davanti (niente formule in Excel). Pannello: `?esporta=csv` in
  `includes/admin-ordini.php:12` con i filtri di stato e ricerca, `no-store` e `nosniff`.

### 90.5 Webhook sugli ordini

- Impostazione `vetrina_webhook`: elenco JSON di `{id, url, segreto (cifrato), eventi, creato}`, al massimo `VT_WEBHOOK_MAX`.
  `vt_webhook_tutti()` (`:1178`), `vt_webhook_salva_tutti()` (`:1188`), `vt_webhook_segreto_nuovo()` (`:1193`, `plume_` e 48
  esadecimali).
- Pannello (`includes/admin-impostazioni.php:15-56`, riquadro `#vt-webhook` fuori dal modulo delle impostazioni): azioni
  `webhook_aggiungi` (indirizzo controllato da `nl_aut_webhook_controlla($url, true)`: https sulla 443, niente nomi locali,
  numeri o reti interne; `CMS_WEBHOOK_LOCALE` ammette un host:porta locale solo nelle prove), `webhook_eventi`,
  `webhook_rigenera`, `webhook_togli`, `webhook_prova`. Il segreto in chiaro passa una volta in sessione
  (`vt_segreto_nuovo`) e si vede solo nella pagina dopo il salvataggio (`#vt-segreto`).
- `vt_webhook_corpo($o, $evento)` (`:1198`): `evento` (`ordine.pagato`...), `ordine` con numero, stato, data, pagato_il, email,
  nome, telefono, cliente, fatturazione, consegna, pagamento, righe (codice, nome, variante, quantità, prezzo e totale in
  centesimi), totali in centesimi, valuta EUR.
- `vt_webhook_manda()` (`:1219`): `integrazioni_webhook_accoda('webhook:ordini', $url, $segreto, 'ordine.<stato>', $corpo,
  '<numero>.<stato>')` del costruttore B (coda, firma `X-Plume-Firma`, tentativi): lo stesso evento rimandato ha lo stesso
  `X-Plume-Id`. Senza la funzione (B non ancora unito) non manda niente e lo scrive nel registro degli errori.
  `vt_webhook_prova()` (`:1236`): ordine d'esempio `PROVA-xxxxxx`, evento `ordine.prova`.

### 90.6 Innesco "Paga un ordine del negozio"

- `modulo.php:74-76`: filtri `automazioni_inneschi` (`vetrina_pagato`), `automazioni_inneschi_con_id`,
  `automazioni_inneschi_cosa` (`vt_innesco_scelte()`, `:1277`: i prodotti con il loro codice e, col segno meno, le varianti con
  un codice).
- `vt_innesco_pagato($o)` (`:1260`): il contatto è quello con l'email dell'ordine (`newsletter_id_da_email`), solo se esiste già;
  `newsletter_flussi_innesco('vetrina_pagato', $id, $iscritto)` per ogni prodotto e per ogni variante (id negativo) delle
  righe; un'automazione su Qualunque (id 0) entra alla prima chiamata (`newsletter-flussi.php:924`). Il motore delle automazioni fa entrare solo gli iscritti attivi (mai lista nera o disiscritti) e mai due volte
  nello stesso flusso. Comprare non iscrive nessuno (scelta voluta: il consenso al trattamento dell'ordine non è un consenso
  alla newsletter).

### 90.7 Il nucleo

- `includes/newsletter-flussi.php:405` (`nl_inneschi_validi()`): gli inneschi degli addon con un id tengono id fra -999999999 e
  999999999; prima si fermavano fra -365 e 3650 e le varianti (id negativi grandi) si perdevano. Nessun altro file del nucleo.
- `sicurezza_csp_pagina('form-action', ...)` del nucleo (`includes/sicurezza.php:756`) si usa com'è (90.8).

### 90.8 Carta con Stripe Checkout

- Impostazioni (`includes/admin-impostazioni.php`, riquadro `#vt-carta`): chiave `sk_`/`rk_` `test|live` e segreto `whsec_`
  controllati con un'espressione, salvati cifrati; un campo vuoto tiene quello salvato; `stripe_togli` li cancella e spegne la
  carta. L'indirizzo da dare a Stripe (`#vt-stripe-url`) è `vt_url('stripe/')`.
- `vt_stripe_pronto()` (`:1291`), `vt_stripe_api_base()` (`:1300`: `https://api.stripe.com`, o `CMS_STRIPE_API_PROVA` se è
  `http://127.0.0.1:<porta>`, solo prove), `vt_stripe_chiama()` (`:1317`: cURL, Bearer, `Stripe-Version 2024-06-20`, certificato
  verificato sul server vero), `vt_stripe_sessione($o)` (`:1343`: `mode=payment`, `client_reference_id` = numero, email, righe
  dall'ordine più la spedizione, `success_url` e `cancel_url` verso la pagina firmata dell'ordine; accetta solo un `cs_...` e un
  indirizzo di `checkout.stripe.com`; salva `stripe_sessione`).
- `vt_stripe_csp()` (`:1310`): la pagina del checkout con la carta e quella dell'ordine con "Paga con la carta" ammettono
  `checkout.stripe.com` in `form-action` (il browser applica form-action anche al 303 dopo l'invio: senza, il cliente restava
  fermo sul sito). Nelle prove l'origine del finto Stripe passa solo con `CMS_AGGIORNAMENTI_HTTP_PROVA`.
- Sito: dopo l'ordine con la carta 303 verso Stripe (`includes/sito.php:294`); `/negozio/ordine/paga/` (`vt_pagina_paga()`,
  `:387`: POST con `n` e `k` firmati, solo ordini Nuovi con la carta, 10 sessioni l'ora per ordine con `sicurezza_limite`);
  `/negozio/stripe/` (`vt_pagina_stripe()`, `:402`, prima del controllo dell'Origin: lo protegge la firma).
- `vt_stripe_firma_valida($corpo, $intestazione, $segreto)` (`:1384`): `t=` e uno o più `v1=`, HMAC SHA-256 di `t.corpo`,
  `hash_equals`, al massimo 300 secondi di differenza.
- `vt_stripe_ricevi($corpo, $firma)` (`:1404`): 404 con la carta spenta, 413 oltre 256 KB, 400 con la firma sbagliata (oltre
  30 in 10 minuti dallo stesso indirizzo, 429 senza scrivere nel registro). `checkout.session.completed` e
  `..._async_payment_succeeded`: ordine dal `client_reference_id`, metodo carta, sessione uguale (`hash_equals`),
  `payment_status=paid`, `amount_total` uguale al totale e valuta eur; poi `vt_ordine_stato(..., 'pagato', true, '', 'Stripe',
  'nuovo')`: una volta sola anche se Stripe rimanda l'evento. `charge.refunded` dal `payment_intent`: intero porta ad Annullato,
  parziale solo nel registro. Ogni altro evento: 200 e registro. Registro: `vt_integrazione_registra()` (`:1375`) verso
  `integrazioni_registra()` del costruttore B, canale `stripe:webhook`.
- Pagamento non riuscito o abbandonato: l'ordine resta Nuovo, la pagina dell'ordine (`vt_pagina_fatto()`, `:361`) lo dice
  (`pagamento=annullato|errore`) e offre "Paga con la carta".

### 90.9 Prove

`prove/prova-360-a.js` (78 controlli: le sei aggiunte nel browser, come amministratore e come cliente, con `prove/stripe-finto.php`,
`prove/ricevi-finto-360a.php`, `prove/smtp-finto.py` e `prove/vetrina360-cli.php`), `prove/attacchi-360-a.js` (gruppo 105, 77
attacchi). Schermate: `docs-sviluppo/3.6.0/schermate-360-a.js`.
