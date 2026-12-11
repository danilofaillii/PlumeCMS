# Hubble, protocollo v1 fra i siti e la console

Decisioni di Danilo (28-29 novembre 2026): console su hubble.plumecms.it (un plumeCMS con l'addon "hubble"; dalla 2.47.0 solo lì, punto 9), per tecnici con più siti
anche su hosting diversi, gratis fino a 3 siti, cliente in sola lettura, aggiornamenti automatici, controllo online e certificato,
**niente comandi a distanza oltre a "aggiorna" e "rapporto"** (dalla 2.59.0 anche "pulisci", la pulizia sicura con voci fisse, punto 5). La console non manda mai codice: dice "aggiorna", e il sito scarica da solo
la versione ufficiale da plumecms.it, ne controlla dimensione, impronta e firma.

## 1. Codice di collegamento
La console lo dà al tecnico per un sito: `HUBBLE1-` seguito da base64url (senza `=`) di `{"u":"<indirizzo della console>","t":"<token>"}`.
`u` è l'indirizzo base della console (https, niente percorso oltre la cartella dove gira), `t` 32 esadecimali, monouso, valido 48 ore,
legato al tecnico che l'ha creato. Il proprietario del sito lo incolla nel suo pannello (Impostazioni > Hubble): è il suo consenso.

## 2. Registrazione
Il sito chiama `POST {u}/api/hubble.php?azione=registra` con JSON
`{"token":t, "sito_url":..., "nome":..., "versione":..., "installazione_id":...}`.
La console controlla il token (esiste, non usato, non scaduto, il tecnico non ha superato il suo limite di siti), lo segna usato e risponde
`{"ok":true, "sito_id":"<32 esadecimali>", "segreto":"<64 esadecimali>"}`. Errori: `{"ok":false, "errore":"<testo per una persona>"}` con
4xx. Il sito salva `sito_id`, l'indirizzo della console e il segreto **cifrato** (come il segreto dell'addon CRM: chiave dal config, anche
`CMS_SEGRETO`), poi manda subito il primo rapporto.

## 3. Firma delle chiamate (dopo la registrazione, in tutte e due le direzioni)
Intestazioni: `X-Hubble-Sito: <sito_id>`, `X-Hubble-Tempo: <unix>`, `X-Hubble-Firma: sha256=<hex di hmac_sha256(segreto, tempo + "." + corpo)>`.
Chi riceve rifiuta se `|adesso - tempo| > 300`, se la firma non torna (`hash_equals`) o se la stessa coppia (sito, tempo, impronta del
corpo) è già passata nei 10 minuti. Corpo JSON, al massimo 256 KB. Solo https (le prove possono usare una costante per http).

## 4. Rapporto (sito -> console)
`POST {u}/api/hubble.php?azione=rapporto`, firmato. Una volta al giorno dal giro quotidiano (includes/giro.php), più subito dopo un
evento grave (aggiornamento fallito o tornato indietro, file del CMS cambiati, noindex di tutto il sito acceso) e quando la console lo
chiede. Contiene solo numeri e dati tecnici, **mai dati di visitatori, iscritti o contatti**:
```
{ "v":1, "quando":<unix>, "sito_url", "nome", "versione", "php", "installazione_id",
  "aggiornamenti": {"automatici":bool, "ora":int, "ultimo":{"versione","esito","quando","motivo"}, "disponibile":"x.y.z"|null},
  "sicurezza": {"accessi_falliti_24h", "accessi_falliti_7g", "blocchi_attivi", "amministratori", "amministratori_senza_2fa",
                "amministratori_nuovi_7g", "cartella_install", "file_cms": {"controllati", "cambiati":[...max 50], "mancanti":[...], "in_piu":[...]}},
  "statistiche": null | {"visite_oggi", "visite_7g", "visite_30g", "pagine_top":[{"percorso","visite"} x5], "sorgenti":[{"nome","visite"} x5]},
  "seo": {"pagine", "senza_descrizione", "titoli_doppi", "immagini_senza_alt", "noindex_sito":bool, "robots_blocca_tutto":bool,
          "sitemap_ok":bool, "errori_404_top":[{"percorso","volte"} x5]},
  "spazio": {"quando":<unix>, "db_byte", "db_tabelle", "tabelle_top":[{"nome","byte"} x5], "file":{"uploads","aggiornamenti","logs"},
             "file_finito":bool, "liberabile":{"byte", "voci":[{"id","titolo","byte","n","stima":bool} max 12], "bloccata":"..."},
             "ultima_pulizia": null | {"quando","byte","voci":[{"id","byte","n"}]}},
  "copie": {"n", "ultima":<unix, 0 = nessuna>, "peso_ultima", "ultima_hubble":<unix, 0 = nessuna>},
  "posta": {"inviate_7g", "fallite_7g", "motivi":[{"motivo","volte"} x5], "tipi":[{"tipo","volte"} x5]},
  "accessi": [{"utente", "quando":<unix>, "ip":"93.41.*.*" | "2a01:4f8:*" | ""} max 30],
  "audit": null | {"quando":<unix>, "voci":[{"id","liv":"ok"|"att"|"ko"|"no","n"} max 12]},
  "licenza": null | {"stato":"attiva"|"tolleranza"|"scaduta"|"revocata"|"nessuna", "blocchi":[...], "blocchi_licenza":[...], "scade",
              "tolleranza_fino", "prova":bool, "prova_fino", "omaggio":bool, "senza_scadenza":bool, "commerciali_max", "testo"},
  "moduli": null | {"quanti", "elenco":[{"nome","etichetta","versione","fermo":bool} max 20], "aggiorna_da_solo":bool},
  "comandi_eseguiti": [{"id","esito","testo"}] }
```
**`moduli` (3.11.0).** I moduli personalizzati del sito (`hubble_moduli()` in `includes/hubble.php`, dal motore dei moduli della 3.9.0):
`quanti` è il numero vero (senza il ponte `plume-motore`), `elenco` i primi 20 con il nome della cartella, il nome leggibile (80 caratteri,
una riga, la cartella del sito tolta), la versione (solo `[0-9A-Za-z.+-]`, 20 caratteri) e `fermo` (file `DISATTIVO`); `aggiorna_da_solo` è
`agg_auto_con_moduli()`, la spunta della 3.10.0. Mai percorsi, codice o contenuto dei file. La console (`hc_moduli_pulisci()` in
`addon/hubble/includes/api.php`) rifà i controlli e tiene solo questi campi. Un sito prima della 3.11.0 non la manda (null).

**`licenza` (2.71.0).** Lo stato della licenza del sito (`hubble_licenza()` in `includes/hubble.php`, da `licenze_stato()`): blocchi
attivi adesso e quelli scritti nella licenza, scadenza, prova in corso e omaggio (`senza_scadenza` = omaggio fino al 2099-12-31), commerciali
consentiti e la frase del pannello (`testo`, 200 caratteri). **Mai il testo firmato della licenza.** Un sito prima della 2.71.0 non manda
questa parte: la console scrive "non disponibile".
**`copie`, `posta`, `accessi` (2.60.0).** `copie` conta gli zip nella cartella delle copie del sito (`copia_dir()`, solo nomi validi
di `copia_nome_valido()`): quante, la data e il peso dell'ultima, la data dell'ultima fatta da Hubble (nome che finisce in `-hubble.zip`);
solo numeri, mai nomi di file o percorsi. `posta` legge il registro della posta degli ultimi 7 giorni (`posta_registro`: quando, tipo,
esito, errore; il registro non ha mai indirizzi): partite, non partite, i 5 motivi più frequenti e i 5 tipi. Ogni motivo passa da
`hubble_senza_indirizzi()`: gli indirizzi email diventano `[indirizzo]`, gli IP (4 e 6) `[ip]`, 160 caratteri, niente caratteri a 4 byte; un
rimbalzo senza testo ha una frase fissa. `accessi` sono gli accessi riusciti al pannello degli ultimi 7 giorni (evento `login` del registro
di sicurezza), al massimo 30, con il nome utente (100 caratteri) e l'IP **accorciato sul sito** (`hubble_ip_breve()`: i primi due gruppi
di un IPv4, i primi due di un IPv6; l'IP intero non esce mai dal sito). La console ripulisce tutto (`hc_copie_pulisci()`,
`hc_posta_pulisci()`, `hc_accessi_pulisci()` in `addon/hubble/includes/salute.php`): numeri tagliati fra 0 e un tetto, date fuori misura a
0, tipi solo `[a-z0-9_]`, un IP che non ha la forma accorciata diventa vuoto; nelle pagine è sempre testo (`h()`). Niente posizione
geografica: la console non chiede a nessuno dove si trova un IP. Un sito prima della 2.60.0 non manda queste parti: la console scrive
"non disponibile".
**`audit` (2.66.0).** L'ultimo controllo settimanale del sito (`seo_audit_hubble()` in `includes/seo-audit.php`): per ogni voce solo
l'id (`robot_bloccati`, `noindex_nuovo`, `certificato`, `fuori_sitemap`, `link_rotti`, `clic_calo`, `jsonld_errori`, `redirect_catene`), il
livello e un numero (pagine, link, giorni o percento di calo); mai indirizzi, titoli o testi. La console (`hc_audit_pulisci()` in
`addon/hubble/includes/api.php`) tiene solo gli id che conosce (`HC_AUDIT_VOCI` in `console.php`, con titoli e "Cosa fare" suoi), i quattro livelli, numeri
fra 0 e 100000, al massimo 12 voci senza doppioni; il resto diventa null. I ko e gli att entrano fra i problemi del sito (categoria
"Motori di ricerca"); il certificato si salta perché la console lo controlla da sola. Un sito prima della 2.66.0 manda `audit` assente o
null: la console non scrive niente.
**`spazio` (2.59.0).** Il peso del database conta solo le tabelle del prefisso del sito (`pulizia_pesi_tabelle()`, senza quelle di
un'altra installazione con un prefisso che comincia uguale); `tabelle_top` ha i nomi senza il prefisso. `liberabile` è il piano della
pulizia sicura (punto 5): `byte` è la somma delle voci senza `stima` (Ottimizza è una stima del server e non entra nel totale). Il sito
rifà le misure al massimo una volta al giorno (impostazione `pulizia_spazio`) e subito dopo una pulizia: il rapporto quotidiano non
misura le cartelle a ogni invio. La console accetta solo gli id delle voci che conosce (`HC_VOCI_PULIZIA`), con il titolo suo, e
nomi di tabella fatti di lettere, cifre e trattini bassi. Un sito prima della 2.59.0 non manda `spazio`.
La console risponde `{"ok":true, "comandi":[{"id":"<16 esadecimali>","tipo":"aggiorna"|"rapporto"|"pulisci"|"copia"}]}` (i comandi in attesa per quel sito).
Dalla 2.53.1 un comando `aggiorna` forzato porta anche `"forza":true` e `"firma":"sha256=<hex>"`, HMAC-SHA256 con il segreto del sito di
`forza.<id>.<tipo>`: la risposta non è firmata come le chiamate, quindi il campo che allarga quello che il sito fa porta la sua firma, legata a
quel comando. Senza la firma giusta il sito ignora `forza` (e il comando vale come un `aggiorna` normale).
`410` = il sito è stato scollegato dalla console: il sito cancella il collegamento.

## 5. Comando diretto (console -> sito)
`POST {sito}/api/hubble.php?azione=comando`, firmato con il segreto di quel sito, corpo `{"id","tipo"}`. Il sito risponde subito `202`
`{"ok":true}` e lavora dopo aver mandato la risposta (finish_request) oppure, se non può, al giro successivo. Tipi ammessi: solo
`aggiorna` (installa l'ultima versione ufficiale con lo stesso percorso dell'aggiornamento automatico: copia, controllo dopo, ritorno
indietro; rispetta "una volta per versione" e i siti con moduli suoi, che non si aggiornano), `rapporto`, (2.59.0) `pulisci` e
(2.60.0) `copia`. Qualsiasi altro tipo: 400.

**`copia` (2.60.0, "Fai una copia adesso", "Fai una copia dei selezionati" e la copia settimanale).** Il sito fa una copia con il suo
motore di Copia del sito (`copia_crea('hubble')` in `includes/copia-sito.php`: database, file caricati, temi, moduli, in uno zip nella sua
cartella delle copie, nome `copia-<data>-<ora>-<casuale>-hubble.zip`). La copia **resta sul sito** (Impostazioni > Copia del sito): non va
mai alla console né altrove, e il sito ne tiene le ultime 6 (le più vecchie si cancellano da sole, come sempre). Campi in più nel corpo
(dove scriverla, il nome, un indirizzo a cui mandarla, file, `forza`) si ignorano: in coda va solo `{id, tipo}`. Lavoro lungo come
`aggiorna`: solo dopo la risposta già mandata o dal giro. Non parte durante un ripristino della copia, un cambio del database, un
aggiornamento che sta lavorando o un pacchetto a metà (gli stessi controlli della pulizia sicura) né se sul disco restano meno di
(database + file caricati) x 1,2 + 20 MB: esito `saltato`, testo `copia non fatta: <motivo>`. Esito `ok` con il testo
`copia fatta (<peso>): resta sul sito, in Impostazioni > Copia del sito.`; `errore` se il motore della copia si ferma. Il sito scrive
l'evento `copia` nel registro di sicurezza e manda il rapporto con l'esito (e `copie` aggiornato). La console manda `copia` solo ai siti
dalla 2.60.0 in su (dalla versione dell'ultimo rapporto), dentro il limite dell'account, e mai con `forza`; la copia settimanale la chiede
lei dal giro frequente (al più una copia ogni 7 giorni per sito, e solo se il sito non ne ha già una più recente).

**`pulisci` (2.59.0, "Pulisci i selezionati").** Il sito fa la sua pulizia sicura (`pulizia_sicura_esegui()` in `includes/pulizia.php`),
con voci e numeri scritti nel codice del sito e mai presi dal comando: pacchetti di aggiornamento già applicati, snapshot oltre gli
ultimi 3, log fermi da più di 30 giorni (archiviati; quelli in uso accorciati), file messi da parte dai ripristini, avanzi del cambio
database, tabelle di lavoro `rip`/`vec` del prefisso, righe dei registri più vecchie di 90 giorni (mai accessi riusciti e blocchi del
registro di sicurezza, mai i blocchi in corso), versioni dell'editor oltre le ultime 10 per oggetto (mai quelle pubblicate o con una
nota scritta a mano), poi Ottimizza. Mai immagini, cestino, copie del sito, file dei contatti, contenuti. Campi in più nel corpo
(voci, scelte, giorni, `forza`) si ignorano: in coda va solo `{id, tipo}`. Lavoro lungo come `aggiorna`: solo dopo la risposta già
mandata o dal giro. Non si fa durante un ripristino della copia (in corso o rimasto a metà), un cambio del database, un aggiornamento
che sta lavorando o un pacchetto a metà dei suoi due tempi: esito `saltato`, testo `non pulito: <motivo>`. Esito `ok` con il testo
`liberati <peso> (<voce> <peso>, ...)`; poi le misure si rifanno, il sito ricorda l'ultima pulizia (`pulizia_ultima_remota`), scrive
l'evento `pulizia` nel registro di sicurezza e manda il rapporto con l'esito. La console manda `pulisci` solo ai siti dalla 2.59.0 in su
(dalla versione dell'ultimo rapporto), dentro il limite dell'account, e mai con `forza`.
Se la chiamata diretta non arriva (firewall), il comando arriva comunque nella risposta al rapporto (punto 4).

**`forza` (2.53.1, "Aggiorna comunque").** Il corpo può avere `"forza":true` (solo con `tipo` `aggiorna`, solo il valore booleano true;
dentro il corpo, quindi dentro la firma HMAC del punto 3: mai in un'intestazione o nell'indirizzo, dove il sito non lo legge). Con `forza` il
sito installa anche se ha moduli suoi, se c'è un pacchetto caricato e non applicato (che resta lì, non applicato e non cancellato) e se
l'ultimo tentativo con quella versione non è riuscito. Non cambia nient'altro: solo l'ultima versione ufficiale, solo con la firma di plumeCMS
(punto 7), con la copia prima, il controllo dopo e il ritorno indietro; un pacchetto che toccherebbe la cartella `moduli/` (a parte
`moduli/.gitkeep`) non si installa. Nel registro degli aggiornamenti del sito la voce ha `"forzato":true` e il testo dell'esito comincia
con `forzato:`. Un sito prima della 2.53.1 ignora il campo e rifiuta come prima; la console non manda `forza` ai siti che sa più vecchi.

## 6. Scollegare
Dal sito: `POST {u}/api/hubble.php?azione=scollega` firmato, poi il sito cancella i suoi dati. Dalla console: il sito viene tolto e alla
prossima chiamata il sito riceve 410 e cancella i suoi dati.

## 7. Firma dei pacchetti ufficiali (Ed25519)
`tools/cms-pacchetto.py` firma lo zip completo e quello di aggiornamento: nel `manifest.json` l'elenco di ogni voce con il suo sha256
(`impronte_voci`: {"<nome nello zip>": "<sha256>"}) e `firma_plume` = base64 della firma Ed25519 dei byte del manifest **senza** il campo
`firma_plume` (json con chiavi ordinate, `separators=(',',':')`, `ensure_ascii=False`). La chiave segreta si legge dalla variabile
d'ambiente `PLUME_FIRMA_CHIAVE` (base64 della chiave segreta sodium da 64 byte); senza, lo zip esce senza firma e il costruttore lo dice.
Le chiavi pubbliche accettate stanno nel CMS in un elenco (`includes/firma-plume.php`, per poterle cambiare con un pacchetto firmato
dalla vecchia); la prima è `tools/firma-pubblica.txt`. Il motore (da questa versione) controlla la firma se c'è: firma sbagliata o voce con
sha256 diverso = pacchetto rifiutato prima di toccare il sito. L'aggiornamento automatico e il comando `aggiorna` installano **solo**
pacchetti con firma valida; un pacchetto caricato a mano senza firma resta possibile (moduli dei siti), con un avviso.

## 8. Il rapporto del mese (2.44.0): niente di nuovo nel protocollo
Il rapporto mensile per il cliente lo costruisce la console da quello che ha già: lo storico dei rapporti del punto 4 (90 giorni) e i
suoi controlli online (una riga al giorno per sito con il numero dei controlli e di quelli con il sito su). Nessun campo nuovo nel
rapporto, nessuna chiamata nuova verso i siti, nessun dato dei visitatori. Manuale tecnico 59.12.

## 9. Solo la console ufficiale (2.47.0)
Decisione di Danilo (30 novembre 2026): "Hubble è solo una prerogativa di plumecms". Il protocollo non cambia; cambia chi può fare da
console. Un sito accetta solo codici con `u` = `https://hubble.plumecms.it` (elenco `HUBBLE_UFFICIALI` in `includes/hubble.php`: https,
porta 443, nessun percorso) e chiama solo quell'indirizzo (registrazione, rapporto, scollega); un codice con un altro `u` si rifiuta
prima di qualsiasi chiamata. Un sito collegato a un'altra console (possibile fino alla 2.46.0) cancella da solo il collegamento alla
prima occasione, senza avvisarla: ai suoi comandi risponde 410. Solo per le prove, un `u` il cui `host:porta` sta in `CMS_HUBBLE_LOCALE`
vale come console ufficiale. L'addon della console non è più nel prodotto: c'è solo negli zip `hubble.plumecms-<versione>.zip` e
`hubble.plumecms-<versione>-aggiornamento.zip`, funziona solo su hubble.plumecms.it, e la console chiede al sito ufficiale la serie
`hubble.plumecms-ultima-aggiornamento` (manuale tecnico, capitolo 60).

## 10. La finestra di manutenzione (2.62.0): niente di nuovo nel protocollo
Il tecnico può dare a un sito una finestra di manutenzione (giorni e orari nel suo fuso). Il protocollo non cambia: i comandi del
punto 5 hanno gli stessi campi (`id`, `tipo`, `forza` solo per `aggiorna`) e arrivano nei due modi di sempre, la chiamata diretta e la
risposta al rapporto del punto 4. Cambia solo **quando** la console li manda: `aggiorna`, `pulisci` e `copia` fuori dalla finestra restano
nella console con lo stato `finestra` e partono quando si apre (chiamata diretta dal giro frequente, oppure nella risposta al primo
rapporto con la finestra aperta); `rapporto` parte sempre. "Aggiorna comunque" e "Ignora la finestra" (con la seconda conferma) li
mandano subito. Il sito non sa niente della finestra: i suoi controlli (firma, tempo, replay, pacchetto firmato, ritorno indietro)
restano quelli di sempre, e l'ora del suo aggiornamento automatico notturno la decide lui. Manuale tecnico 59.31.
