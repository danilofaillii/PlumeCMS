# Capitolo 108. Il sito in più lingue (3.16.0)

Da unire nel manuale tecnico come capitolo 108. Righe riferite al ramo `v3160-lingue`.

## 108.1 Il modello

- Spento di partenza. Finché in Impostazioni > Lingue non c'è una lingua in più, nessuna colonna nuova e nessun cambiamento:
  il sito esce identico al byte (provato su un sito aggiornato dalla 3.15.1, 18 indirizzi uguali). L'unica lettura in più è
  l'impostazione `lingue`, una volta per richiesta (`lingue_cfg()`, `cms/includes/lingue.php:52`).
- Impostazione `lingue` (JSON): `principale` (di partenza `it`), `extra` (le lingue in più, nell'ordine del selettore, al massimo
  `LINGUE_MAX_EXTRA` = 8, `lingue.php:43`), `header` (selettore sopra la testata), `schema` (`LINGUE_SCHEMA_VERSIONE`, `lingue.php:45`).
  Le lingue in più contano solo con `schema` = '1' (`lingue.php:69-70`): un'impostazione scritta a mano senza colonne non accende niente.
- `LINGUE_ELENCO` (`lingue.php:22`): 18 lingue, codice => [nome nella sua lingua, nome in italiano, og:locale, codice BCP 47].
- Colonne create da `lingue_installa()` (`lingue.php:142`) alla prima lingua accesa, idempotente, ALTER TABLE semplici (MySQL 8,
  MariaDB 10.6, MySQL 5.7): `pages.lingua` e `articles.lingua` VARCHAR(10) ('' = la principale), `lingua_gruppo` INT (0 = nessuna
  traduzione, altrimenti l'id del contenuto da cui sono partite le traduzioni), l'indice unico `slug` diventa (`slug`, `lingua`),
  indice `lingua_gruppo`; `menu.lingua` e `menu.lingua_di` (il menu che traduce). Alla fine rilegge lo schema
  (`lingue_schema_pronto(true)`, `lingue.php:132`): senza, il primo salvataggio dal pannello scriveva `schema` vuoto (trovato dalle prove).
- Spegnere una lingua non cancella niente: i suoi contenuti restano nel pannello e il sito li salta (`sito-dati.php:99-104`, `138-144`).

## 108.2 Indirizzi e router

- `cms/sito/index.php:212-217`: con il sito in più lingue `$GLOBALS['lingua_qui']` = `lingue_da_percorso()` (`lingue.php:108`, solo
  le lingue accese, minuscole, `/xx/` o `/xx`) o la principale; `$sitoHomeQui` = `/en/` per la home della lingua.
- Percorsi: `lingue_percorso()` (`lingue.php:197`) dà `/en/<slug>/`, `/en/` per la traduzione della home (gruppo della home,
  `lingue_gruppi_speciali()`, `lingue.php:175`), null per una lingua spenta. Lo usano `sito_contenuti()` (`sito-dati.php:97-144`):
  la mappa contiene solo gli indirizzi veri, quindi `/en/servizi/` senza traduzione è 404 (mai la pagina italiana).
- Blog della lingua: la traduzione della pagina Blog (`lingue_blog_qui()`, `lingue.php:229`); categorie, tag e archivi con il prefisso
  (`sito-mappa.php:37-40`, mesi da `lingue_mesi()`, `sito-mappa.php:86`). Il CMS in una cartella funziona come prima (`cms_sito_base()`
  tolto prima, prefisso dopo).
- Elenchi pubblici (blog, archivi, ricerca, feed, widget Ultimi articoli e Griglia) passano da `sito_contenuti_elenco()` e
  `lingue_filtra_elenco()` (`lingue.php:222`): solo la lingua della pagina.
- Feed: `extra_feed()` (`sito/extra.php:33-42`) toglie il prefisso e chiama `extra_feed_lingua()`; `<language>` da `lingue_bcp47()`.

## 108.3 Testa e Google

- `<html lang>` (`sito/viste.php:136`), `lingue_testa()` (`lingue.php:269`): `<link rel="alternate" hreflang>` per ogni versione
  pubblicata, `x-default` verso la principale (o la prima che c'è), `og:locale:alternate`. Le versioni le prepara
  `lingue_prepara_versioni()` (`lingue.php:264`) dalla pagina in uscita; con una versione sola niente righe.
- canonical verso sé stessa (invariato), `og:locale` (`sito-seo.php:62`, `112`), `inLanguage` di WebPage, Article e Course
  (`sito-seo.php:172`, `194`, `221`); WebSite resta nella lingua principale (scelta: il sito è uno).
- Sitemap (`includes/seo.php:954-1007`): `xmlns:xhtml` e `<xhtml:link rel="alternate" hreflang>` con `x-default` per ogni indirizzo
  che ha versioni; una bozza non esce mai.
- llms.txt: non diviso per lingua (lasciato fuori).

## 108.4 Le parole fisse

- `lt($s, $sost)` (`lingue.php:310`): nella lingua principale italiana restituisce il testo com'è (identico al byte); altrimenti la
  correzione dell'amministratore (`lingue_parole`), poi il dizionario `includes/lingue/<codice>.php` (en, de, fr, es: frase italiana =>
  traduzione, più `mese:<nome>` e `data:forma`), poi l'italiano. Restituisce testo semplice: chi lo stampa fa `h()`. I due testi della
  404 con l'apostrofo usano `htmlspecialchars(..., ENT_QUOTES)` per restare `&#039;` come prima (`viste.php:718-719`).
- Senza `lingue.php` `viste.php:9-13` definisce un `lt()` che fa solo le sostituzioni (trappola opcache).
- Date: `lingue_data_estesa()` (`lingue.php:340`), chiamata da `sito_data_estesa()` (`sito-mappa.php:209-210`) solo in più lingue.
- Pannello: `admin/lingue.php` azione `parole`: indici dalle chiavi di `en.php` (`lingue_parole_chiavi()`, `lingue.php:324`), testo
  senza caratteri di controllo e a 4 byte, 200 caratteri (`lingue_pannello_parola()`), solo per lingue accese.

## 108.5 Pannello

- `admin/lingue.php`: `require_admin()`, CSRF, azioni `salva` (principale non cambiabile con traduzioni presenti, lingue in più
  con l'ordine, `lingue_installa()`, `sicurezza_log`, `pp_svuota`) e `parole`; riquadri `#lingue-sito`, `#riepilogo`, `#parole`.
  Voce in Impostazioni (`admin/includes/admin-header.php:93`, `96`), solo amministratore.
- Scheda (`admin/contenuto.php:37-60`, riquadro `#sc-lingua` intorno alla riga 335): `traduci:<codice>` chiama
  `lingue_crea_traduzione()` (`lingue.php:484`: transazione, copia in bozza con la struttura dell'editor nella bozza, stesso slug se
  libero nella lingua, altrimenti `-en`, gruppo impostato anche sull'originale, colonne generate saltate); `lingua` chiama
  `lingue_cambia_lingua()` (`lingue.php:561`), `scollega` `lingue_scollega()` (`lingue.php:580`). Il redattore traduce (è un contenuto).
- Elenchi (`admin/contenuti.php:20-22`, `77-84`, `133-134`): filtro per lingua e sigle delle versioni con una query sola per pagina;
  `contenuti_elenco()` filtra (`includes/contenuti.php:165-168`); `contenuti_percorso()` con il prefisso (`contenuti.php:117-118`);
  `contenuti_slug_libero()` unico per lingua (`contenuti.php:265`).
- Home: la traduzione della home non è la home (`editor_e_home()`, `contenuto.php:31`, `contenuti.php:176`).
- Menu (`admin/menu.php:26-27`, `134-141`): lingua e "Traduce il menu", salvati da `lingue_menu_imposta()` (`lingue.php:608`: solo lingue
  in più, solo verso un menu della principale, mai sé stesso). Sul sito `menu_voci_risolte()` (`menu-nav.php:93-101`) usa
  `lingue_menu_per()` (`lingue.php:356`) e `lingue_url_voce()` (`lingue.php:376`): nelle pagine in un'altra lingua le voci verso
  pagine e articoli portano alla traduzione; con il menu della principale le voci senza traduzione restano italiane.
  Le scelte del pannello Menu (`menu_scelte()`) mostrano solo la lingua principale.
- Link del sito: Scegli dal sito (`includes/collegamenti.php`), anteprime di Stile del sito (`admin/design.php:73-77`), riquadro in
  fondo agli articoli (`modelli_fine_dove_vederlo()`, `includes/modelli.php`) e Tabella SEO (`includes/seo-contenuti.php`) con il prefisso
  o solo la lingua principale (trovato dal gruppo degli attacchi 1.6.0 con una traduzione come ultimo articolo).

## 108.6 Widget e selettore

- Widget `lingue` (`includes/editor-widget-tema.php:420-434`, gruppo Tema): aspetto elenco o tendina, solo sigle, etichetta per i
  lettori di schermo, colore e caratteri; senza lingue un segnaposto solo nell'editor. 162 widget.
- `lingue_selettore_html()` (`lingue.php:421`): `<nav>` con `<ul>` o `<details>`, ogni link con `lang`, `hreflang` e il nome nella sua
  lingua, `aria-current` sulla lingua della pagina; verso la traduzione o la home della lingua. `lingue_testata()` (`lingue.php:454`)
  mette la fascia sopra la testata con l'impostazione `header`.
- Logo e nome del sito (`editor-widget-tema.php:117`, `129`) portano alla home della lingua.

## 108.7 AI collegate

- `create_draft` accetta `lingua` e `traduzione_di` (`addon/ai-collegate/includes/strumenti.php:288`, `308`, `aic_lingua()` a `758`):
  errore con una lingua sola o una lingua spenta; `traduzione_di` controllato prima di salvare e collegato con `lingue_collega()`.
- Strumento nuovo `translate_content` (scope bozze, `strumenti.php:88-90`, `948`): `lingue_crea_traduzione()` con titolo e slug, poi
  `update_draft` per gli altri campi; resta in bozza. `site_info` ha `lingue`, `list_content` `lingua` e `gruppo_traduzioni`.

## 108.8 Cosa resta in una lingua sola (limiti)

Newsletter, campagne ed email automatiche, form avanzati (messaggi e email), CRM e area dei commerciali, Vetrina, Prenotazioni,
Eventi, Corsi, Area riservata e gli altri addon, il pannello, le pagine per zona e le sedi, il palinsesto (le versioni programmate
di una traduzione funzionano ma il pannello Palinsesto mostra l'indirizzo senza prefisso), llms.txt, i nomi di categorie e tag
(una categoria è una sola per tutte le lingue: `/en/category/x/` mostra gli articoli inglesi di quella categoria), i testi dei temi
con PHP proprio, gli indirizzi delle bozze negli strumenti delle AI collegate.

## 108.9 Prove

- `prove/prova-3160-lingue.js` (61): una lingua sola, accensione dal pannello, traduzione dalla scheda, indirizzi, hreflang, canonical,
  og, inLanguage, sitemap, menu inglese, selettore e tastiera, parole fisse e correzione con codice, 404 tradotta, date, blog, ricerca e
  feed filtrati, sigle e filtro negli elenchi, spegnimento. Con `prove/lingue-cli.php` (accendi, spegni, header, traduci, menu, stato).
- Gruppo 119, `prove/attacchi-3160-lingue.js` (26), agganciato in `tools/sicurezza-prova.js` dopo il 115.
- `prove/prova-ux-pannello.js`: `lingue.php?parole=en` e, con `UX_CONTENUTO=<id>`, la scheda e l'elenco filtrato.
- Schermate: `docs-sviluppo/3.16.0/schermate-lingue.js`.
