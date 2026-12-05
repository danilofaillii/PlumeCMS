## 80. I dati dell'attività e gli obblighi di legge (dalla 3.1.0)

Pacchetto B della 3.1.0. Dai due rapporti di analisi: nei siti di un'attività mancavano in ogni pagina la ragione sociale, la Partita
IVA e l'indirizzo (obbligo di legge per chi ha la Partita IVA), il link all'informativa sui cookie, i telefoni e le email cliccabili
fuori dai widget, e i dati per Google erano poveri (niente CAP e città separati, orari, coordinate, telefono, prezzi, pagamenti,
logo, social del sito). Il numero di capitolo lo decide il coordinatore all'unione.

### 80.1 Un posto solo, niente doppioni

I dati stanno dove stavano già; si aggiunge solo quello che mancava.

| Dato | Dove sta | Chi lo legge |
|---|---|---|
| nome, ragione sociale, Partita IVA | gruppo `org` della configurazione SEO (`nome`, `nome_legale`, `piva`, come "Chi sei sul web" dalla 2.65.0) | JSON-LD dell'Organizzazione, riga in fondo |
| via, CAP, città, provincia, telefono, email, link alla scheda, fascia di prezzo | la **sede principale** (`includes/sedi.php`, gruppo `sedi`) se c'è; altrimenti `org.indirizzo`, `org.telefono`, `org.email`, `org.p_google` | idem, e il JSON-LD delle sedi |
| codice fiscale, REA, PEC, pagamenti, prenotazioni, pagine privacy e cookie, riga accesa o spenta, "non è un'attività" | impostazione nuova `attivita_dati` (JSON) | solo questo pacchetto |

- `cms/includes/attivita-dati.php`: il motore.
  - `:19` `ATTIVITA_IMPOSTAZIONE`, `:22` `ATTIVITA_PAGAMENTI` (chiave => [etichetta nel pannello, testo per `paymentAccepted`]), `:33` `ATTIVITA_PRENOTA`,
    `:36` `ATTIVITA_TIPI_LOCALI` (i tipi di schema.org per cui si completa l'indirizzo dalla sede), `:50` `ATTIVITA_TIPI_PRENOTA` (solo qui esce `acceptsReservations`),
    `:53` `ATTIVITA_RETI_PROFILO` (le reti dei widget Social che sono profili: non email, telefono, WhatsApp, feed).
  - `:55` `attivita_predefiniti()`, `:61` `attivita_testo()` (niente tag né caratteri di controllo, tagliato), `:69` `attivita_cf()` (16 caratteri o 11 cifre),
    `:76` `attivita_rea()` (`BO-123456`), `:83` `attivita_piva()` / `:92` `attivita_piva_testo()` (11 cifre senza IT, per la riga), `:98` `attivita_link_ok()`
    (solo `/percorso` del sito o `https://`, senza virgolette, spazi, `<>`, `\`; `//altro-sito` no).
  - `:107` `attivita_valori()` legge e **ripulisce sempre** (`:112` `attivita_pulisci()`): un valore scritto a mano nel database (copia, import) non esce mai
    com'è. `:137` `attivita_valida($in, $prima)` dà [dati, errori]: un campo sbagliato resta al valore di prima e ha il suo messaggio. `:151` `attivita_salva()`.
  - `:242` `attivita_quadro($azzera)`: tutti i dati uniti, una lettura per richiesta, chiavi sempre presenti. Ordine: sede principale, poi Organizzazione. La mappa:
    `google_scheda` della sede, poi `org.p_google`, poi `sedi_link_mappa()`, poi una ricerca di Google sull'indirizzo. Il codice fiscale uguale alla Partita IVA si toglie.
  - `:286` `attivita_link_mappa_ok()`: solo `https://` e host di mappe (google, g.page, goo.gl, openstreetmap, apple, bing, waze); `google.com@altro` ha host `altro`.
  - `:297` `attivita_tel_href()`.

### 80.2 La pagina del pannello

`cms/admin/attivita.php` (Impostazioni > Dati dell'attività, `:19` `require_admin()`: il redattore non la apre, la voce del menu non la vede,
`cms/admin/includes/admin-header.php:91` e `:94`).

- `:30` `salva`: nome, ragione sociale e Partita IVA vanno in `seo_salva('org', ...)` (stessi campi di SEO e AEO). Con la sede principale si aggiornano via,
  CAP, città (obbligatoria), provincia, telefono, email, `google_scheda` (solo host di Google, `sedi_link_google_ok()`) e prezzo, con `sedi_salva()`. Senza sede
  ma con la città si crea la sede principale (`sedi_valida()` con il tipo scelto). Senza città: `org.indirizzo`, `org.telefono`, `org.email`, `org.p_google`
  (`seo_aeo_profilo_valida()`). Il resto passa da `attivita_valida()`. Con errori: messaggio per campo (`aria-invalid`, `role=alert`), gli altri campi si salvano.
- `:89` `crea_cookie`: rifiuta se c'è già l'informativa pubblicata; se c'è la bozza creata qui (`attivita_cookie_bozza()`, `attivita-dati.php:182`) porta a lei.
- `:99` `nome_titolo`: mette nel nome dell'Organizzazione la proposta (il primo pezzo del titolo della home), solo se il valore mandato è proprio la proposta.
- `:106` `social_aggiungi`: aggiunge a `org.sameas` i profili che il sito mostra e i dati per Google no.
- `:183` riquadro "Cosa manca e cosa non torna" (`#at-controlli`), `:214` il modulo (`#at-modulo`), `:265` l'anteprima della riga e il pulsante dell'informativa.
- Stili `.at-*` dentro la pagina, solo con le variabili degli aspetti del pannello.

### 80.3 La riga in fondo al sito

`cms/includes/attivita-piede.php`, agganciata in `cms/sito/viste.php:96-97`, subito prima di `firma_html()` (come la firma della 1.8.0).

- `:14` `attivita_piede_voci($q)`: `<li>` con le classi `ap-ragione`, `ap-piva` (`<abbr title="Partita IVA">`), `ap-cf`, `ap-rea`, `ap-indirizzo`, `ap-tel`
  (`tel:` con "Telefono" per i lettori di schermo), `ap-email` (`mailto:`), `ap-pec`, `ap-mappa` ("Dove siamo", nuova scheda con l'avviso per i lettori di schermo),
  `ap-privacy`, `ap-cookie`. Ogni valore con `htmlspecialchars`; i link con `cms_con_cartella()` (siti in cartella).
- `:32` `attivita_piede_gia($q, $piede)`: guarda l'HTML del footer del Theme Builder e toglie dalla riga quello che il footer mostra già (testo, cifre di Partita
  IVA e telefono, `tel:` e `mailto:`, host delle mappe, percorso di privacy e cookie). **Scelta**: il rapporto chiedeva "niente riga se il footer ha già la
  Partita IVA"; così invece la riga non ripete voce per voce e sparisce solo quando non resta niente.
- `:62` `attivita_piede_html($piede)`: `''` se la riga è spenta, se ragione sociale, Partita IVA e indirizzo sono tutti vuoti, o se resta niente. Altrimenti
  `<div class="attivita-piede" id="attivita-piede"><address class="ap-dentro" aria-label="Dati dell'attività"><ul class="ap-riga ap-legale">…</ul><ul class="ap-riga ap-contatti">…</ul></address></div>`.
- **Siti aggiornati**: senza ragione sociale, Partita IVA e indirizzo la riga non esce (HTML identico al byte, provato con le impronte di tutte le pagine
  della sitemap); con la Partita IVA o l'indirizzo già scritti in SEO e AEO esce da sola. Senza Partita IVA l'avviso in dashboard
  (`cms/admin/index.php:91-94`, solo amministratore; `attivita_avviso_dashboard()` in `attivita-dati.php:315`): "Completa i dati dell'attività: la legge chiede
  la partita IVA in ogni pagina". La spunta "Questo sito non è di un'attività" toglie la richiesta di Partita IVA, ragione sociale e indirizzo.
- CSS in fondo a `cms/sito/assets/sito.css:888` (blocco `/* 3.1.0 attivita: ... */`): 13 px, `--testo-2`, al centro, separatori `·` con `::before`,
  link sottolineati alti almeno 24 px (padding), contorno del fuoco `--ciano`, `.sr-solo`. Righe allineate sulla linea del testo (`align-items:baseline`).
  I fogli leggeri della 2.72.0 tengono le regole perché le classi stanno nell'HTML. Colori del tema: con i temi seguono `--testo-2` e `--ciano`.

### 80.4 L'informativa sui cookie

`attivita_cookie_testo()` (`attivita-dati.php:193`) prepara l'HTML di partenza: "Da rileggere prima di pubblicare", titolare con i dati del quadro, cosa sono
i cookie, i cookie tecnici del sito (`plume_rifiuta` del banner, i cookie di sessione dell'area riservata e del carrello), le statistiche
anonime senza cookie, i servizi esterni che il sito usa davvero (dalle impostazioni di analisi della SEO: GA4, Tag Manager, pixel, Clarity) con "Da completare",
i diritti, la data. `attivita_crea_cookie()` (`:221`) crea la pagina **in bozza**, `cookie-policy` (o `cookie-policy-2`...), formato HTML, e la segna in
`cookie_pagina`. Il link "Cookie" nella riga esce solo quando la pagina è pubblicata (`attivita_pagina()`, `:162`: id scelto o slug noti, `contenuti_stato()`
pubblicato); privacy uguale con `privacy-policy`, `privacy`, `informativa-privacy`.

### 80.5 I dati per Google (JSON-LD)

`cms/includes/seo.php:1160-1162`, dentro `seo_jsonld_fissi()` (`:1134`), dopo `$org['location']`: `$org = attivita_jsonld_org($org)` (`attivita-dati.php:429`).

- `sameAs`: prima toglie le voci che non sono indirizzi web (un `javascript:` scritto a mano nel database); poi unisce i social che header e footer pubblicati
  mostrano (`attivita_social_visibili()`, `:341`: widget con una rete di `ATTIVITA_RETI_PROFILO` e un link https con un percorso: i segnaposto senza percorso
  del kit restano fuori) senza doppioni (`attivita_url_norma()`, `:330`). La pagina del pannello mostra le differenze (`attivita_social_confronto()`, `:377`).
- `taxID` dal codice fiscale se diverso dalla Partita IVA.
- Tipo locale (`attivita_tipo_locale()`, `:415`) con la sede principale: `address` completo (via, CAP, città, provincia, paese) se mancava CAP o città, `telephone`,
  `email`, `geo`, `openingHoursSpecification` (`sedi_orari_schema()`), `hasMap`, `priceRange`. Gli orari vengono solo dalla sede (non dal widget Orari).
- Sempre: `hasMap` da `org.p_google` se è una mappa, `priceRange` dai dati, `paymentAccepted` e `currenciesAccepted` EUR dai pagamenti, `acceptsReservations`
  solo per i tipi di ristorazione. Gli stessi pagamenti e prenotazioni nei nodi `location`.
- Nome uguale al titolo: `attivita_nome_titolo()` (`:398`) confronta `org.nome` con il titolo della home e propone il primo pezzo; il pannello avvisa e
  offre "Usa «...» come nome nei dati per Google".
- Tutto dentro `try`: un errore lascia il JSON-LD com'era. **Senza sede, senza dati nuovi e senza social nel footer il JSON-LD esce identico al byte**
  (provato con le impronte su un sito 3.0.0 aggiornato).

### 80.6 Telefoni ed email cliccabili

I widget del nucleo con telefono ed email (Barra contatti, Dati dell'attività, Sedi e gli altri di `editor-widget*.php`) usavano già `tel:` e `mailto:`. La riga in fondo li aggiunge in ogni pagina,
anche su siti che non hanno un widget di contatto. Il testo libero degli articoli non si tocca (scelta: trasformare numeri dentro i testi in link ha troppi
falsi positivi, per esempio date e codici).

### 80.7 Prove

- `prove/prova-310-attivita.js` (con `prove/attivita-cli.php`): `node prove/prova-310-attivita.js <base> <cartella CMS> <utente> <password> [foto]`.
  `MODO=misura` misura come il rapporto (per ogni pagina della sitemap: telefono e email cliccabili, mappa, link ai cookie, nome+indirizzo+telefono insieme);
  `MODO=impronte-scrivi|impronte-confronta FILE=...` HTML e JSON-LD di tutte le pagine (sito senza dati identico); senza `MODO` la prova intera (64 controlli).
- `prove/attacchi-310-attivita.js`: gruppo 96 degli attacchi (44 controlli). **Riga da aggiungere a `tools/sicurezza-prova.js`**, dopo il gruppo 95:

```js
  // === 96. (3.1.0) i dati dell'attività: le prove stanno in prove/attacchi-310-attivita.js.
  if (DIR && fs.existsSync(path.join(__dirname, '..', 'prove', 'attacchi-310-attivita.js')))
    await require('../prove/attacchi-310-attivita.js')({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post });
  else console.log('--  3.1.0, dati dell\'attività: saltato (serve CMS_DIR e prove/attacchi-310-attivita.js)');
```
