## 106. Entrare con l'impronta o il volto: le passkey (3.16.0)

Richiesta di Danilo (dicembre 2026): accesso al pannello e all'area dei commerciali senza password, con l'impronta, il volto o il PIN del
dispositivo. Lo standard sotto è quello delle passkey (WebAuthn livello 2), scritto in PHP senza librerie: lettore CBOR minimo, chiavi
COSE trasformate in PEM, firma controllata con `openssl_verify`. Nel pannello la parola tecnica dello standard non compare mai: si dice
"impronta, volto o PIN del dispositivo" e, una volta, "passkey" (il nome che la gente trova sul telefono).

### 106.1 Il motore: `includes/passkey.php`

Tutto il file sta dentro `if (!function_exists('passkey_stato'))` (`includes/passkey.php:20`): lo includono `admin/login.php:14`,
`admin/account.php:9`, `admin/utenti.php:10`, `admin/includes/admin-header.php:238` e `addon/crm/includes/area.php:43`, sempre con
`is_file()` (un pacchetto applicato a metà non rompe le pagine). Le costanti sono `define()` perché `const` non vale dentro un `if`:
`PASSKEY_SFIDA_SECONDI` 120, `PASSKEY_MAX_PER_UTENTE` 20 (`passkey.php:21-22`).

- **Tabella** `<prefisso>passkey` (`passkey_installa()`, `passkey.php:25`, nata al primo uso, segno `passkey_schema`): `id`, `utente_id`,
  `cred_hash` (sha256 esadecimale dell'id della credenziale, UNIQUE: la ricerca all'accesso), `cred_id` (base64url, fino a 1400
  caratteri), `handle` (l'identificativo dell'utente dato al dispositivo, esadecimale), `chiave` (la chiave pubblica in PEM: mai una
  chiave privata), `alg` (-7 o -257), `contatore` (BIGINT UNSIGNED), `nome` (100), `contesto` (`pannello` o `crm`, solo per dire dove è
  stata aggiunta), `creata`, `ultimo_uso`, `ultimo_ip`. utf8mb4, InnoDB, indice su `utente_id`.
- **Dove vale** (`passkey_stato()`, `passkey.php:69`): stringa vuota se si può, altrimenti il motivo in italiano. Serve `openssl_verify`
  (estensione fuori dai requisiti: senza, la funzione non viene offerta); `sito_url` scritto; host con un nome (mai un indirizzo numerico:
  lo standard non lo ammette come dominio della passkey); https, oppure `localhost` e i suoi sottodomini (contesto sicuro dei browser);
  l'origine della richiesta (`cms_origine()`) uguale a quella del sito (`passkey_origine()`, `passkey.php:42`: schema, host, porta se non
  quella di serie). Il dominio della passkey (`passkey_rp_id()`, `passkey.php:57`) è l'host di `sito_url`, anche col CMS in una cartella.
- **Il pulsante nella pagina di accesso** (`passkey_mostra_accesso()`, `passkey.php:86`): solo se `passkey_stato()` è vuoto e
  l'impostazione `passkey_n` (quante passkey ci sono nel sito, rifatta da `passkey_n_aggiorna()` a ogni aggiunta e tolta) è sopra zero. Con
  la funzione mai usata (come arriva a chi aggiorna) la pagina di accesso e il sito pubblico escono identici al byte.
- **CBOR** (`passkey_cbor()`, `passkey.php:116`): tipi 0-5 e 7 (falso, vero, nullo), al massimo 8 livelli, elenchi e mappe fino a 64
  voci, lunghezze controllate contro i byte che restano prima di leggerli (un CBOR con lunghezze enormi o a matrioska si ferma con
  un'eccezione, mai con la memoria finita). Niente numeri a virgola, niente tag.
- **Chiavi** (`passkey_cose_pem()`, `passkey.php:184`): ES256 (kty 2, crv 1, x e y di 32 byte: SPKI con il prefisso fisso di P-256) e RS256
  (kty 3, n da 2048 a 8192 bit, e fino a 8 byte: SPKI costruita con `passkey_der*`). Ogni altro algoritmo (EdDSA -8, curve diverse, RSA
  sotto 2048) rifiutato. La PEM si prova subito con `openssl_pkey_get_public()`: un punto fuori dalla curva non passa.
- **Dati del dispositivo** (`passkey_auth_data()`, `passkey.php:208`): 32 byte di impronta del dominio, segni, contatore, e alla
  registrazione AAGUID, lunghezza e id della credenziale (16-1023 byte) e la chiave COSE; niente byte in più.
- **L'utente per il dispositivo** (`passkey_handle()`, `passkey.php:227`): HMAC-SHA256 di `utente|<id>` con il segreto
  `passkey_segreto` (impostazione nata alla prima volta con `random_bytes`): non dice l'id vero e non si indovina.
- **La sfida** (`passkey_sfida_crea()` e `passkey_sfida_prendi()`, `passkey.php:234` e `241`): 32 byte casuali in `$_SESSION['pk_sfida']`
  con lo scopo (`nuova` o `entra`), il contesto, l'utente, il nome scelto e l'ora. `passkey_sfida_prendi()` la toglie **sempre** dalla
  sessione prima di controllarla: un tentativo sbagliato la consuma, una firma ripetuta non trova più la sfida. Vale 120 secondi, il
  confronto è `hash_equals`.
- **clientDataJSON** (`passkey_client_data()`, `passkey.php:251`): fino a 4096 byte, JSON con `type` (`webauthn.create` o
  `webauthn.get`), `challenge` uguale alla sfida, `origin` uguale a quella del sito, `crossOrigin` mai vero.

### 106.2 Registrare un dispositivo

`passkey_opzioni_nuova()` (`passkey.php:266`): al massimo 20 per utente, `excludeCredentials` con quelle che ha già, `residentKey`
`required` (si entra senza nome utente), `userVerification` `required`, `attestation` `none`, algoritmi -7 e -257, 120 secondi.
`passkey_registra()` (`passkey.php:297`): la sfida dev'essere dello stesso utente e contesto, poi clientDataJSON, attestationObject (CBOR
con `fmt`, `attStmt`, `authData`; l'attestazione non si controlla, come chiede `none`), impronta del dominio, presenza (segno 0x01),
verifica dell'utente (0x04), dati della credenziale (0x40), chiave accettata; la stessa credenziale due volte è rifiutata
("dispositivo già registrato"). Registro `passkey_aggiunta`.

Nel pannello le chiamate stanno in `admin/account.php:20-48` dopo `verify_csrf()`: `passkey_opzioni` vuole il nome (`passkey_nome_pulito()`,
`passkey.php:286`: niente a capo e caratteri di controllo, 60 caratteri) e la **password attuale** (`sicurezza_password_verifica()`;
10 prove ogni 15 minuti per utente con `sicurezza_limite('passkey_pw:<id>')`, una password sbagliata va nel registro come
`passkey_rifiutata` senza la password); `passkey_registra` risponde con un messaggio semplice (il motivo tecnico va solo nel registro);
`passkey_invito_no` scrive `passkey_invito_no_<id>`. Rinomina e Togli sono moduli normali (`account.php:81-92`) e valgono solo sulle passkey
dell'utente stesso (`passkey_rinomina()` e `passkey_togli()`, `passkey.php:429` e `440`, con `utente_id` nella WHERE).

### 106.3 Entrare

`passkey_opzioni_entra()` (`passkey.php:327`): `allowCredentials` vuoto (il dispositivo propone le sue), `userVerification` `required`.
`passkey_verifica_dati()` (`passkey.php:335`): la credenziale si cerca per `cred_hash`; `userHandle`, se c'è, uguale a quello salvato; l'utente
deve esistere ancora e il suo `handle` di oggi uguale a quello salvato (la tabella utenti non ha un campo "attivo": un utente tolto non c'è
più); impronta del dominio, presenza, verifica dell'utente; firma `openssl_verify(authenticatorData || sha256(clientDataJSON))` con SHA-256
(per ES256 la firma è già in DER). **Contatore**: se il vecchio o il nuovo è sopra zero, il nuovo deve essere più grande; altrimenti
rifiuto, riga `passkey_contatore` nel registro e `sicurezza_avvisa()` (un dispositivo copiato). L'aggiornamento è un UPDATE condizionato
sul contatore di prima: due accessi in parallelo con la stessa firma non passano tutti e due.

`passkey_entra()` (`passkey.php:380`) mette le regole dell'accesso con la password: `sicurezza_ip_consentito()`, i blocchi
(`sicurezza_login_blocchi()`) sull'indirizzo e sul nome finto `(passkey)` (mai sul nome vero: chi non ha la passkey non può far bloccare un
utente), ogni rifiuto in `sicurezza_login_fallito('(passkey)')` e nel registro `passkey_rifiutata` con il motivo; poi
`sicurezza_login_completa($utente, 'con impronta o volto: "<nome>"')` (`includes/sicurezza.php:459`, parametro nuovo `$metodo` che finisce
nei dettagli della riga `login`; vuoto per gli altri accessi, come prima). La verifica dell'utente vale come secondo fattore: niente codice
TOTP. Resta l'obbligo del secondo fattore per gli amministratori (`sicurezza_2fa_da_configurare()`): chi non l'ha ancora configurato,
dopo la passkey, finisce in Il mio accesso come dopo la password.

Nel pannello: `admin/login.php:12-34` (`passkey=opzioni` con `sicurezza_origine_ok()` e 30 sfide ogni 5 minuti per indirizzo;
`passkey=entra` che risponde `vai` = la pagina dopo l'accesso). Messaggi di rifiuto da `passkey_messaggio_no()` (`passkey.php:490`): sempre
"entra con nome e password", mai il motivo tecnico. Risposte JSON con `passkey_json()` (`passkey.php:480`, `no-store`).

### 106.4 L'area dei commerciali

Lo stesso motore con `contesto` `crm` (`addon/crm/includes/area.php:521-545`): il gettone dell'area l'ha già controllato `crm_area_pagina()`;
dopo `passkey_entra()` il ruolo dev'essere admin o commerciale e il secondo fattore degli amministratori configurato, altrimenti
`crm_area_chiudi('logout')` e rifiuto; poi `crm_area_segna()` e `crm_area_dopo_accesso()`. La sessione resta quella dell'area (cookie
`plume_crm`): il pannello la rifiuta come per la password. Una sfida chiesta nel pannello non vale nell'area (contesto diverso). Il
riquadro di Il mio accesso dell'area è `crm_area_passkey_riquadro()` (`area-pagine.php:992`), le chiamate JSON in
`area-pagine.php:873-900`, rinomina e togli ai casi `passkey_rinomina` e `passkey_togli` (`area-pagine.php:933-942`), l'invito
`crm_area_passkey_invito()` (`area-pagine.php:1017`). CSS in `addon/crm/assets/area.css` (classi `ca-pk-*` e `pk-msg*`).

### 106.5 Il pannello

- **Il mio accesso**: riquadro `#passkey` (`account.php:218`) prima di "Dispositivi collegati": spiegazione, elenco a righe `ul.pk-elenco`
  (nome, aggiunto, ultimo accesso; Togli con la conferma del pannello, Rinomina in `details.pk-rinomina` sotto il nome), modulo `#pk-aggiungi` con `data-passkey-aggiungi`; dove non si può, il
  motivo di `passkey_stato()` al posto del modulo.
- **Utenti** (`utenti.php:124`, `194-195`): colonna "Impronta o volto" con quanti dispositivi (`passkey_conta_utenti()`), "togli" solo per
  l'amministratore (azione `passkey_togli_tutte`, `utenti.php:37`); eliminando un utente si tolgono le sue passkey (`utenti.php:59`).
- **Invito** (`admin-header.php:233-260`): `$_SESSION['pk_invito']` lo mette `login.php` dopo la password (e dopo il codice del secondo
  fattore); si mostra una volta, non in Il mio accesso, solo se `passkey_invito_per()` (`passkey.php:469`: si può da qui, nessun dispositivo,
  nessun "no"); `passkey.js` lo scopre solo se `isUserVerifyingPlatformAuthenticatorAvailable()` dice sì.
- **`admin/assets/passkey.js`**: niente gestori in linea (CSP a nonce), solo attributi: `[data-passkey-entra]`, `[data-passkey-blocco]`,
  `form[data-passkey-aggiungi]`, `[data-passkey-msg]`, `[data-passkey-invito]`, `[data-passkey-no]`, `[data-passkey-chiudi]`. Base64url
  avanti e indietro, messaggi per i nomi degli errori del browser (annullato, già registrato, non sicuro), `vai()` ricarica la pagina quando
  cambia solo l'ancora (`account.php` -> `account.php#passkey`). Lo stesso file serve l'area del CRM (`crm_area_passkey_js()`).
- **Registro** (`SICUREZZA_EVENTI`, `sicurezza.php:217-218`): `passkey_aggiunta`, `passkey_tolta`, `passkey_rifiutata`, `passkey_contatore`.

### 106.6 Prove

- `prove/prova-3160-pass.js <base con localhost> <cartella del CMS> [utente] [password]`: autenticatore virtuale di Chromium (CDP
  `WebAuthn.addVirtualAuthenticator`, ctap2, credenziale individuabile, verifica dell'utente), più le richieste fatte a mano con
  `prove/passkey-finto.js` (CBOR, chiavi EC e RSA, registrazione e firma come un dispositivo, chiave privata presa da Chromium). Invito,
  aggiunta, password sbagliata, doppione, rinomina, Utenti, accesso senza nome utente, secondo fattore saltato, firma manomessa, sfida
  riusata (anche in un'altra sessione), origine, dominio, verifica dell'utente e tipo sbagliati, sfida inventata, blocco dopo troppi
  tentativi, contatore indietro o uguale (anche dal browser con il contatore azzerato), area del CRM (licenza di prova, commerciale),
  sessioni separate, sfida del pannello usata nell'area, togli dall'amministratore e da sé, utente che non c'è più, indirizzo numerico.
  Vuole un sito installato con `localhost` (le passkey non valgono su `127.0.0.1`).
- `prove/passkey3160-cli.php`: `sql`, `stato` (passkey_stato() in una situazione finta), `licenza squadra|gratis`.
- Gruppo 117 degli attacchi: `prove/attacchi-3160-pass.js`, agganciato in `tools/sicurezza-prova.js` dopo il 115. Su un sito con un
  indirizzo numerico controlla solo che tutto sia rifiutato con 400.
- Schermate del capitolo 63 (manuale sicurezza): `docs-sviluppo/3.16.0/schermate-pass.js <base con localhost> <cartella>`.
