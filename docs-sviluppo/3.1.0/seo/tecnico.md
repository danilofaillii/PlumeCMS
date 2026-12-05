# Manuale tecnico, 3.1.0: SEO e AI (pacchetto D)

Capitolo da unire al manuale tecnico (`docs-sviluppo/manuale-tecnico.md`). I numeri di riga sono quelli del ramo del pacchetto D
(commit di lavoro dopo d5f4bd8). Due file nuovi del motore, tutto il resto sono aggiunte piccole con `function_exists`.

## 1. I file

| File | Cosa fa |
|---|---|
| `cms/includes/seo310-sito.php` | lato sito: paginazione, "Pagina N" nell'H1, filtri del blog, pagine N nella sitemap, descrizioni di riserva, autore e data, JSON-LD dell'articolo, robots.txt con i robot delle AI, alt uguale al nome del file. Caricato da `includes/seo.php:1494` (e da `includes/media-alt.php:22` dove seo.php non c'è) |
| `cms/includes/seo310-pannello.php` | lato pannello: contenuti esclusi, link rotti del giro e correzioni, avvisi della dashboard, riga dei motori. Caricato solo da pannello, giro e controllo dei motori |
| `cms/admin/seo-esclusi.php` | SEO e AEO > Esclusi da Google (solo amministratore) |
| `prove/prova-310-seo.js`, `prove/seo310-cli.php` | la prova dei nove punti (36 controlli) e i suoi dati |
| `prove/attacchi-310-seo.js` | gli attacchi (37), stessa firma di `prove/attacchi-clic-272.js`: da agganciare a `tools/sicurezza-prova.js` |

Impostazioni nuove (tabella settings): `seo310_autore_nascosto` ('1' nasconde alla vista), `seo310_robots_ai`, `seo310_sitemap_pagine`,
`seo310_filtri_blog`, `seo310_descrizione_auto` (tutte '1' di partenza: '0' spegne), `seo310_esclusi_ok` (impronta dell'elenco
degli esclusi detta "voluta"), `seo310_link_rotti` (stato del controllo dei link: voci, quando, offset, parziale, contenuti).
Regola nuova in `seo_cfg()['robots']`: `glossario` (`includes/seo.php:150`). Nessuna tabella nuova, nessuna colonna nuova.

## 2. Contenuti esclusi da Google (punto 1)

- `seo310_esclusi()` (`includes/seo310-pannello.php:38`): per ogni contenuto di `sito_contenuti_elenco('elenco')` non rediretto con
  `seo_robots_effettivo() === 'noindex'`, e per ogni categoria con articoli noindex, il motivo e l'azione:
  regola del tipo (`['regola', chiave]`), glossario (`['regola', 'glossario']`), scheda (`['scheda', fonte, id]`: robots della riga,
  negli articoli anche la colonna vecchia `noindex`), categoria (`['categoria', '', id]`), modulo (nessuna azione). Tag, archivi per
  data e pagine seguenti non si contano (sono esclusi di proposito): escono in `regole`. `impronta` = md5 dei percorsi ordinati.
- `seo310_esclusi_indicizza()` (`:89`): 'regola' torna 'auto' (il glossario va a 'index', perché per lui 'auto' vuol dire escluso),
  solo chiavi di `seo_predefiniti()['robots']`; 'scheda' solo `articles`/`pages`, id intero > 0, robots vuoto ("Normale") e
  `noindex = 0`; 'categoria' robots vuoto (automatica). Ogni altro valore: `InvalidArgumentException`.
- "È voluto": `seo310_esclusi_voluto()` (`:76`) salva l'impronta; `seo310_esclusi_da_avvisare()` (`:80`) confronta.
- Dashboard: `seo310_avvisi()` (`:244`), chiamato da `admin/index.php:135-144` solo per l'amministratore.
- "I motori riescono a leggere il sito?": `seo310_motori_righe()` (`:263`), chiamato da `includes/seo-motori.php:189-190` prima del
  salvataggio dell'esito (riga "Contenuti esclusi", esito `att` se ce ne sono).
- Glossario: `sito_robots_chiave()` (`includes/sito-seo.php:37-38`) dà 'glossario' ai contenuti 'altro' solo quando la regola è
  index o noindex (con 'auto' seguono le Pagine come prima: identico al byte). L'indice `/glossario/` segue la regola
  (`includes/sito-seo.php:81-84`), con il canonical quando è index.
- Il difetto del noindex ereditato: `admin/editor-api.php:203-207` (azione `impostazioni`) aggiorna anche `articles.noindex`.
  Prima `contenuti_salva_rapido()` riscriveva `noindex` dal robots vecchio e l'UPDATE dopo toccava solo `robots`:
  `sito_robots_articolo()` (`includes/sito.php:215`) leggeva `noindex = 1` con robots vuoto e l'articolo restava escluso.

## 3. Pagine seguenti e profondità (punti 2 e 3)

- `seo310_paginazione()` (`includes/seo310-sito.php:31`), chiamata da `vista_paginazione()` (`sito/viste.php:207-208`), quindi blog,
  archivi e widget Ultimi articoli e Griglia: `nav.paginazione` con `aria-label`, Precedenti e Successivi (`rel=prev/next`), numeri con
  `aria-label="Pagina N"`, corrente `<span aria-current="page">`, puntini `aria-hidden`. Tutte fino a `SEO310_PAGINE_TUTTE` (15),
  oltre: prima, ultima, ±`SEO310_PAGINE_VICINE` (3) e le decine.
- `seo310_h1_pagina()` (`:60`): dalla pagina 2 aggiunge `seo310_pagina_n_html()` (`:52`, `<span class="pl-pagina-n">` con la virgola
  nascosta alla vista per i lettori di schermo) prima del primo `</h1>`, se l'H1 non dice già "Pagina N". Si applica dopo il disegno
  (`sito/index.php:490`, `:499`, `:506`: pagina Blog dell'editor, blog classico, archivi), quindi vale anche con le viste dei temi.
- Introduzione del blog e descrizione della categoria solo a pagina 1 (`sito/viste.php:506` e `:529`). Nella pagina Blog dell'editor
  gli altri widget del disegno restano su tutte le pagine (non si sa quali sono "introduzione").
- Sitemap: `seo310_sitemap_pagine()` (`:87`), chiamata da `seo_sitemap_voci()` (`includes/seo.php:973-974`) prima del filtro
  `sitemap_voci`: dalla `sito_mappa()` le pagine N >= 2 di blog e archivi, salvo archivi per data, categorie se la sitemap delle
  categorie è spenta, redirect e doppioni; solo con `sito_meta()` robots 'index' e canonical (rispetta la regola "paginazione").
- Filtri del blog: `seo310_filtri_blog()` (`:73`) dà quelli dei moduli (`sito_filtri_blog()`), altrimenti le categorie con articoli
  (al massimo 30), usato da `sito/viste.php:504` e `:520`.

## 4. Link interni rotti (punto 4)

- `seo310_link_giro($nuovo, $max)` (`includes/seo310-pannello.php:134`): stesse regole di `sl_analisi()` (`includes/seo-link-salute.php:50`)
  solo per i rotti, dalla mappa del sito, dai redirect e dalle bozze; niente HTTP. Contenuti ordinati per fonte e id, si riprende da
  `offset`; ogni chiamata lavora per `SEO310_LINK_SECONDI` (12) poi salva; a fine elenco `parziale` diventa `voci` (al massimo
  `SEO310_LINK_MAX_VOCI`, 500).
- Dal giro quotidiano: `includes/giro.php:140-150`, dopo il controllo SEO: il giro completo riparte da capo, gli altri giri riprendono
  un controllo lasciato a metà. Il giro gira dopo la risposta (finish_request) o dal cron: nessun peso sulle pagine visitate.
- Correzioni (`admin/seo-link.php:38-47`, azioni `redirect310`, `sostituisci310`, `giro310`): `seo310_link_redirect()` (`:201`,
  partenza che comincia con `/`, non `//`, non la home; arrivo da `seo310_link_arrivo_valido()` `:188`: `/...` o http(s), niente
  spazi, virgolette, `<>` o barre rovesce; arrivo diverso dalla partenza; `sito_salva_redirect($da, $a, 301, 'exact', 'pannello')`),
  `seo310_link_sostituisci()` (`:213`, solo articles e pages, colonne content/html/struttura/struttura_bozza con
  `sl_sostituisci_html()` e `sl_sostituisci_json()`). Dopo ogni correzione `seo310_link_togli()` (`:194`) toglie le voci.
- Tabella dei rotti con il modulo di correzione e "Scegli dal sito" (`data-link-sito`): `admin/seo-link.php:94-106`.

## 5. robots.txt (punto 5)

- `seo310_robots_ai($base, $fermati)` (`includes/seo310-sito.php:247`): un commento, una riga `User-agent:` per ogni robot di
  `SEO_CRAWLER_AI` non fermato, `Allow: /` e le righe `Disallow` del predefinito (un robot con un gruppo suo ignora quelle di `*`).
  Chiamata da `seo_robots_txt_predefinito()` (`includes/seo.php:876-877`). Con un robots.txt personalizzato vale il testo della
  persona. Una sola riga Sitemap (quella di `extra_robots()`).

## 6. Autore e data (punto 6)

- `seo310_autore()` (`:181`): profilo dell'autore (`autori_di()`), colonna `author`, persona di Schema e AEO, `autore_predefinito`,
  nome del sito; tipo Organization quando il nome è quello del sito o dell'organizzazione, altrimenti Person (con url se c'è).
  Mai il nome dell'amministratore preso da solo.
- `vista_articolo_testa()` (`sito/viste.php:251-253`): "Scritto da" (`seo310_autore_html()` `:201`, vuoto quando c'è il profilo, che
  disegna già il suo), `<time datetime>` con il fuso (`seo310_iso()` `:208`); con `seo310_autore_nascosto()` (`:193`) la fascia ha la
  classe `pl-nascosto-vista` (nascosta alla vista, letta dai lettori di schermo).
- JSON-LD: `seo310_jsonld_articolo()` (`:217`) da `sito/index.php:445`: author in linea (Organization con l'@id del sito, o Person
  con nome e url), datePublished e dateModified con il fuso; aggiunge `<meta name="author">` iniettato da `seo310_html()` (`:265`).

## 7. Descrizione mai vuota (punto 7)

- `seo310_meta()` (`:138`), da `sito/index.php:398-399`: solo se la descrizione è vuota. home e contenuti: inizio del testo
  (`seo310_testo_inizio()` `:114`), poi la descrizione del sito (`seo310_descrizione_sito()` `:123`); blog: `blog_intro`, sito, titoli;
  archivio: "Gli articoli della categoria «X» di Sito: titoli."; glossario: il numero dei termini. Sulle pagine seguenti
  " Pagina N di M.". Anche og:description.

## 8. Alt uguale al nome del file (punto 8)

- `seo310_alt_nome_file()` (`:289`): estensione d'immagine in fondo; uguale al nome del file senza estensione, maiuscole, separatori,
  suffisso casuale di 6 esadecimali e -scaled/-LxA, solo se scritto senza spazi; nome da macchina fotografica con almeno tre cifre.
  Le stesse parole scritte come frase ("Vetrina bottega rossi") non sono il nome del file.
- `seo310_alt_proposta()` (`:314`): titolo della libreria, prima frase della descrizione, nome ripulito (mai per i nomi da fotocamera).
- Sul sito `seo310_html()` (`:265`) svuota l'alt uguale al nome del file quando la libreria ha un alt: poi `media_alt_applica()` lo riempie.
- Pannello: `media_dati_elenco()` (`includes/media-dati.php:361-367`, `alt_nome` e `proposta`), avviso e "Usa la proposta"
  (`admin/includes/media-alt-pagina.php:145-148`, `admin/assets/media-alt.js:76`), widget e testo dei contenuti
  (`includes/media-alt.php:199`, `:242`, `:251`) quindi la colonna "Alt da scrivere" della Tabella SEO, rifiuto al salvataggio
  (`includes/media-alt.php:119`, `includes/media-dati.php:148`).

## 9. Ricerca (punto 9)

- Widget `ricerca` (`includes/editor-widget-tema.php:233-256`): controllo `aspetto` ('casella' di partenza, identico a prima;
  'lente': `details.ed-cerca-lente` con `summary` `aria-label="Cerca nel sito"` e lo stesso form `role=search` con `label` e
  `input type=search`). Senza JavaScript: details e summary sono del browser.
- Header di partenza delle installazioni nuove: `modelli_albero_header_partenza()` (`includes/modelli.php:101-102`). I siti già fatti
  non cambiano.

## 10. CSS

Blocco in fondo a `cms/sito/assets/sito.css` (`/* 3.1.0 seo: ... */`, riga 888): `.pl-nascosto-vista`, `.pl-pagina-n`, i ritocchi
di `.paginazione` (la regola vecchia `.paginazione span` colorava anche le frecce e i puntini), `.ed-cerca-lente*` (al telefono la
casella si apre a tutta larghezza sotto l'header).
Precedenti e Successivi sono `inline-flex` su una riga (`.paginazione a` è una griglia: la freccia e la parola andavano a capo).
Il nome dell'autore nella riga dell'articolo ha la classe `art-autore-nome`, non `autore-nome`: quella è del riquadro dell'autore
(`sito.css:864`, blocco a 20 px) e spezzava la riga in due.

## 11. Opcache e aggiornamento

Ogni chiamata da un file vecchio a uno nuovo passa da `function_exists` o `is_file`: un aggiornamento applicato dal motore vecchio
con un file nuovo e uno vecchio insieme non dà errori fatali.
