# 105. La demo di plumeCMS (3.16.0)

Richiesta di Danilo del 21 dicembre 2026: "Provalo senza installarlo". Un'installazione normale di plumeCMS diventa la demo pubblica
(pensata per `https://demo.plumecms.it`) con una riga nel suo `includes/config.local.php`:

```php
define('CMS_DEMO', true);
```

Senza quella riga `includes/demo.php` non si carica e nessuna funzione `demo_*` esiste: ogni aggancio del nucleo è scritto come
`function_exists('demo_...')` o `function_exists('cms_demo') && cms_demo()`, quindi un sito normale esce identico al byte (provato:
aggiornamento 3.15.1 -> 3.16.0 con le pagine confrontate al byte, 105.9).

## 105.1 Dove si accende

- `includes/cms.php:61` `cms_demo()`: vero solo con `CMS_DEMO === true`.
- `includes/config.php:64-70`: con la demo carica `db.php` e `demo.php` e manda `X-Robots-Tag: noindex, nofollow` a ogni risposta
  (pagine, file calcolati, pannello, API), tranne dalla riga di comando.
- Costanti per le prove: `CMS_DEMO_ADESSO` (un numero o una data: l'ora della demo) e `CMS_DEMO_PROVA` (l'ora si legge da
  `aggiornamenti/demo/adesso.txt`, si cambia senza toccare il config) in `demo_adesso()` (`includes/demo.php:50`). Mai sul sito vero.

## 105.2 Lo stato e i file

Tutto in `aggiornamenti/demo/` (vietata al web come tutta `aggiornamenti/`, `demo_dir()` `includes/demo.php:40`):

| File | Cosa |
|---|---|
| `stato.json` | ora in cui è fissato, versione, prefisso, tabelle (senza prefisso), righe, file, peso, cartelle dei temi, contenuto di `moduli/addon-attivi.json` |
| `stato.sql.gz` | il dump delle tabelle del prefisso (`copia_dump_db()` di `includes/copia-sito.php`), permessi 0600 |
| `file/uploads/` | la copia di `uploads/` (con data di modifica tenuta, per sapere cosa è cambiato) |
| `giro.json` | `ultimo` (ultimo azzeramento o fissaggio), `n` (numero del giro), `riprova`, `errore`, `pausa_fino` |
| `registro.log` | una riga per fissaggio e azzeramento (ultime 200) |
| `adesso.txt` | solo con `CMS_DEMO_PROVA` |

## 105.3 Fissare lo stato

`demo_fissa()` (`includes/demo.php:440`): crea l'utente `demo` se manca (`demo_utente()`, `:138`: amministratore, email
`demo@demo.invalid`, password casuale di 48 caratteri esadecimali che nessuno conosce), scrive il dump in un file temporaneo e poi lo
rinomina, copia `uploads/` in una cartella nuova e la scambia con la vecchia con due rename, scrive `stato.json` e rimette `giro.ultimo`
ad adesso. Il numero del giro non cambia: chi è dentro resta dentro.

Da dove si fissa: Impostazioni > Demo (`admin/demo.php`, solo `require_admin()` e solo per chi è entrato con la password vera, la voce del
menu c'è solo per loro, `admin/includes/admin-header.php:114`), oppure dalla riga di comando con `php tools/demo-stato.php <cartella>
fissa` (`tools/` non sta nello zip: per Danilo vale il pulsante). La stessa pagina ha "Azzera adesso", "Rimanda di 2 ore"
(`demo_rimanda()`, `:576`, `DEMO_RIMANDA_ORE`) e il registro.

## 105.4 L'azzeramento orario

- `demo_prossimo()` (`:96`): l'ora piena dopo il massimo fra `giro.ultimo` e `stato.fissato`; più tardi se c'è `riprova` (5 minuti
  dopo un azzeramento fallito) o `pausa_fino`. `demo_dovuto()` (`:106`): adesso è almeno il prossimo.
- Chi lo fa partire: il cron della newsletter ogni 5 minuti (`includes/cron.php:173`, riga "Demo: ..." nel log del cron), ogni pagina del
  pannello (`demo_pannello()` dentro `require_login()`, `admin/includes/auth.php:160`), ogni pagina HTML del sito dopo averla mandata
  (`demo_dopo_pagina()`, `sito/index.php:67`, con `giro_manda_pagina()`), e l'ingresso con il pulsante.
- Una sola richiesta alla volta: `demo_se_dovuto()` (`:561`) prende un blocco su file non bloccante (`aggiornamenti/demo/.azzera.lock`)
  e ricontrolla `demo_dovuto()` dopo averlo preso.
- `demo_ripristina()` (`:519`): `copia_blocco_prendi()`, poi `copia_ripristina_db()` con le tabelle dello stato e l'indirizzo attuale del
  sito: il motore del ripristino sicuro delle copie (tabelle di appoggio `rip<hex>_` e una sola `RENAME TABLE`), il sito non è mai a
  metà; le tabelle nate dopo (`solo_sito`, per esempio quelle di un addon acceso da un visitatore o `posta_registro` nata con la prima
  email) si tolgono con `DROP TABLE`; poi `demo_file_rimetti()` (`:482`): i file di `uploads/` cambiati o mancanti tornano, quelli nuovi
  si cancellano, le cartelle dei temi che allora non c'erano si tolgono, `moduli/addon-attivi.json` torna com'era; pagine pronte svuotate,
  `giro.n` sale di uno. Se il database non torna: `giro.riprova` = adesso + 300 s e la riga nel registro.
- Dopo: la sessione di ogni visitatore porta `demo_giro`; alla prossima pagina del pannello è diverso da `giro.n`, `demo_pannello()`
  chiude la sessione e porta a `login.php?motivo=demo&demo=1` ("La demo è tornata come nuova: entra di nuovo con il pulsante.").
  L'amministratore vero rientra con la sua password (anche la sua sessione torna quella dello stato).

Con PHP-FPM la pagina del sito arriva prima e l'azzeramento parte dopo; con altri server il visitatore che capita allo scoccare dell'ora
aspetta il ripristino (nelle prove sul sito col kit: da 2 a 26 secondi con 120 visite in parallelo, sempre 200).

## 105.5 Entrare con il pulsante

- `admin/login.php:25`: il POST con `demo_entra` va a `demo_entra_post()` (`includes/demo.php:157`) prima del controllo di nome e
  password; il riquadro con il pulsante viene prima del modulo (`demo_login_riquadro()`, `:183`); il suo foglio `assets/css/demo.css`
  si carica solo con la demo (`admin/login.php:79`). Con `?demo=1` il pulsante ha `autofocus`: nessun ingresso con un GET.
- Controlli: `sicurezza_origine_ok()`, gettone CSRF della sessione (`hash_equals`), `sicurezza_limite('demo-entra:<ip>', 20, 600)`
  (`DEMO_ENTRATE_MAX`, l'IP da `sicurezza_ip()`: X-Forwarded-For solo con `CMS_PROXY_FIDATO`).
- La sessione: `session_regenerate_id`, `admin_user_id` dell'utente `demo`, `admin_role` admin, `demo_ospite` 1, `demo_giro`, gettone
  nuovo, il blocco `sic` come `sicurezza_login_completa()`, la riga in `sicurezza_sessioni`, `sicurezza_log('login', ...)`.
- Il secondo fattore non si chiede al visitatore (`admin/includes/auth.php:173`) e non si può accendere (sotto).

## 105.6 Cosa si spegne per i visitatori

Per chi è entrato con il pulsante (`demo_ospite()`, `:128`). Controllo centrale in `demo_pannello()` (`:331`), prima di qualsiasi
codice della pagina: regole in `demo_regole()` (`:207`), `demo_regole_addon()` (`:243`), `demo_post_spento()` (`:248`). Una pagina con
una stringa ha spento ogni POST; con un array solo i POST con quel valore del campo (`*` = tutti gli altri valori, `*prefisso` = i valori
che cominciano così).

| Pagina | Spento |
|---|---|
| `aggiornamenti.php` | ogni POST: caricare e applicare pacchetti, Installa ora (dalla dashboard va qui), automatici, snapshot |
| `cambia-db.php` | ogni POST |
| `sql-lettura.php` | ogni POST |
| `copia-sito.php` | ogni POST (copia e ripristino) |
| `utenti.php`, `password.php` | ogni POST (utenti e password) |
| `account.php` | ogni `azione` tranne `aspetto` (secondo fattore, codici di recupero, "esci da tutti i dispositivi") |
| `hubble.php` | ogni POST |
| `moduli-personalizzati.php` | ogni POST |
| `integrazioni.php`, `integrazioni-registro.php` | ogni POST (chiavi API, avvisi verso altri programmi) |
| `licenze.php` | ogni POST |
| `sicurezza.php` | ogni POST |
| `controlla-server.php` | ogni POST |
| `consegna.php` | ogni POST |
| `seo-velocita.php` | ogni POST |
| `nucleo-ai.php` | ogni POST |
| `scaricabili.php` | ogni POST (Download) |
| `pulizia.php` | ogni POST |
| `demo.php` | anche in GET |
| `tipo-sito.php` | `azione=azzera` (Elimina tutte le personalizzazioni); il carica dei siti di partenza resta |
| `temi.php` | `azione=carica`, `elimina` |
| `editor-temi.php` | `azione=importa`, `elimina`, `rinomina` |
| `impostazioni.php` | `action=save_posta`, `prova_posta`, `save_indirizzo` |
| `seo.php` | `azione` che comincia con `google_`, `bing_`, `indexnow_`, `ispeziona`, e `prestazioni_aggiorna`, `gsc_storico`, `salva_google`, `salva_indexnow` |
| `seo-api.php` | `azione=sedi_cerca` |
| `velocita.php` | `azione=caratteri_scarica` |
| `addon.php` | `addon=ai-collegate`, `copia-altrove`, `hubble` (accendere e spegnere) |
| `addon-pagina.php?a=` | ogni POST delle pagine di `ai-collegate`, `copia-altrove`, `hubble` |

Risposta (`demo_rispondi_spento()`, `:306`): le API (`*-api.php` o `Accept: application/json`) un JSON 403
`{"ok":false,"demo":true,"errore":...,"messaggio":...}`; le pagine un avviso rosso nel pannello e un 303 alla stessa pagina (a
`index.php` per un GET, mai un giro di rimandi). Messaggio: "<cosa>: nella demo questa funzione è spenta: nel tuo sito funziona.";
riga `demo_spento` nel registro della sicurezza.

Caricamenti (`demo_caricamento_spento()`, `:288`), su ogni POST del pannello con file: solo `jpg`, `jpeg`, `png`, `webp`, `gif` che
`getimagesize()` legge (niente SVG, video, PDF, zip), al massimo 2 MB l'uno (`DEMO_FOTO_MAX`); in `newsletter-importa.php` anche `csv`,
`txt`, `xlsx`; tetto di 150 MB per tutta `uploads/` (`DEMO_UPLOADS_MAX`).

## 105.7 Cosa si spegne per tutti (anche per l'amministratore vero)

Nella demo nessuna chiamata verso fuori parte, nel motore, qualunque strada la chiami:

| Funzione | File |
|---|---|
| `posta_invia()`: torna vero e scrive solo `posta_registro` con esito `demo` | `includes/posta.php:224` |
| `consegna_http()` (servizi di invio) | `includes/consegna.php:172` |
| `seo_http()` (Google, Bing, IndexNow, Nominatim...) | `includes/seo.php:259` |
| `integrazioni_manda()` (avvisi firmati) | `includes/integrazioni.php:538` |
| `nl_aut_webhook()` (webhook delle automazioni) | `includes/newsletter-automazioni.php:96` |
| `nucleo_ai_http()` | `includes/nucleo-ai.php:150` |
| `hubble_post()` | `includes/hubble.php:232` |
| `sedi_geocodifica()` | `includes/sedi.php:516` |
| `caratteri_http()` | `includes/caratteri.php:58` |
| `vel_google()` | `includes/seo-velocita.php:254` |
| `licenze_post()` | `includes/licenze.php:394` |
| `sl_esterni_controlla()` (link esterni rotti) | `includes/seo-link-salute.php:169` |
| `vt_stripe_chiama()` | `addon/vetrina/includes/vetrina.php:1318` |
| `aic_foto_http()` | `addon/ai-collegate/includes/foto.php:48` |
| il client IMAP del CRM | `addon/crm/includes/imap.php:28` |

Restano: il controllo della versione nuova verso plumecms.it (`includes/versione-nuova.php`, solo lettura, conta l'installazione) e le
richieste del sito a sé stesso (controlli di velocità e motori). Gli aggiornamenti automatici sono spenti (`agg_auto_puo_qui()`,
`includes/giro.php:239`): la demo si aggiorna a mano dall'amministratore vero, che poi fissa di nuovo lo stato.

## 105.8 Le barre e i motori di ricerca

- Pannello: `demo_barra_pannello()` (`:354`) subito dopo `<main class="admin-main">` (`admin/includes/admin-header.php:204`), con
  `assets/css/demo.css` (solo variabili degli aspetti: `--info-chiaro`, `--info-testo`, `--info-bordo`) e `assets/demo.js` (il conto alla
  rovescia ogni 30 s da `data-demo-fine`). Al visitatore: "Sei nella demo di plumeCMS: puoi cambiare tutto, si azzera da sola alle HH:MM
  (fra N minuti)." con "Scarica plumeCMS" verso `https://plumecms.it/scarica/` (`DEMO_SCARICA`), e "In questa pagina i pulsanti sono
  spenti: nel tuo sito funzionano." nelle pagine chiuse per intero. All'amministratore vero: "Modalità demo", quando è fissato lo stato,
  quando torna, e "Gestisci la demo".
- Sito: `demo_html_sito()` (`:386`) chiamata da `sito_rispondi()` (`sito/index.php:46`) per ogni risposta HTML: meta robots
  `noindex, nofollow` (sostituisce quella della pagina) e una barra sottile dopo `<body>` ("Questo è il sito di prova della demo di
  plumeCMS: ogni ora torna come nuovo. Entra nel pannello"). Colori fissi (fondo #111827, testo bianco, 17:1) perché deve leggersi con
  ogni tema.
- `robots.txt`: `User-agent: *` / `Disallow: /` in `seo_robots_txt()` (`includes/seo.php:886`, vince anche su un robots.txt scritto nel
  pannello), in `extra_robots()` (`sito/extra.php:130`) e senza il blocco dei robot delle AI (`includes/seo310-sito.php:248`).
- Niente pagine pronte (`pp_servi()` e `pp_prova()`, `includes/pagine-pronte.php:235` e `:356`): ogni pagina si calcola, così dopo
  l'azzeramento nessuno vede pagine vecchie.

## 105.9 Prove

- `prove/prova-3160-demo.js <base> <cartella> <utente> <password> [foto]` (sito con `CMS_DEMO` e `CMS_DEMO_PROVA`): 95 controlli. Sito
  pubblico, pagina di accesso, admin vero che fissa lo stato e accende AI collegate, visitatore che entra, cambia la frase in fondo al
  sito, carica una foto, accende Recensioni, 34 blocchi con un POST vero, l'API JSON, i caricamenti (PDF, PHP chiamato .png, oltre 2 MB),
  le email, poi l'orologio oltre l'ora: azzeramento dalla visita con 120 visite in parallelo tutte 200, modifiche sparite, addon come
  prima, visitatore fuori e di nuovo dentro, una volta per ora, azzeramento dal cron.
- Gruppo 116 degli attacchi (`prove/attacchi-3160-demo.js`, dentro `tools/sicurezza-prova.js`): accende la demo per un momento nel
  config del sito di prova e la rispegne; 45 controlli (sezione "Gruppo 116" nel resoconto).
- `prove/prova-sito-plumecms.js`: la pagina Prova la demo e i pulsanti (con `DEMO=1` anche su un pacchetto con un numero di versione
  di prima).
