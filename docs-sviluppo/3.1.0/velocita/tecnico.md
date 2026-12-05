# Velocità rifinita (3.1.0, pacchetto C)

Dal rapporto di analisi di due siti fatti con plumeCMS: foto scaricate molto più grandi di come si vedono (sizes "100vw" quasi
dappertutto e la misura più piccola a 480 px), foto vecchie senza WebP, quattro fogli di stile che bloccano la pagina, nessuna
apple-touch-icon, due rimandi per `http://www`, og:image non a 1200x630. Tutto sta in cinque file nuovi, chiamati da poche righe.

## Dove si aggancia

| Dove | Cosa |
|---|---|
| `cms/sito/index.php:116-118` | `sito_html()`: `velocita_nel_html()` dopo `sito_css_dieta()` e prima di `pp_prova()` (le pagine pronte salvano l'HTML già lavorato) |
| `cms/sito/index.php:177-178` | `$GLOBALS['vel_segna_img'] = true`: solo il sito pubblico segna le foto dell'editor (non la tela, non le email) |
| `cms/sito/index.php` (`sito_rispondi`) | toglie ogni ` data-pl-sz="..."` rimasto prima di mandare la pagina |
| `cms/sito/index.php:379-382` | rotte `/apple-touch-icon.png` e `/apple-touch-icon-precomposed.png` verso `vel_icona_servi()` |
| `cms/includes/editor.php:382`, `:418-420` | `editor_disegna()`: per ogni colonna `vel_colonna_info()`, per ogni widget `vel_img_segna()` |
| `cms/includes/foto-misure.php:243` | `foto_misure_nel_html()`: il sizes viene da `vel_sizes_img()` (segno della colonna o, senza, la regola di prima con la larghezza mostrata) |
| `cms/includes/foto-misure.php:27` | `FOTO_MISURE` = 64, 96, 128, 192, 256, 384, 480, 640, 768, 1024, 1200, 1600, 2048, 2560 |
| `cms/includes/foto-misure.php` (`foto_misure_gia`, ciclo GD di `foto_misure_crea`) | una misura già scritta dopo la foto si tiene: la conversione aggiunge solo le nuove |
| `cms/includes/foto-misure.php` (`foto_misure_leggi`, sidecar) | `p => 2` nel file delle misure = scala della 3.1.0; `piccole` lo legge |
| `cms/includes/foto-misure.php:31` | `FOTO_MISURE_CARTELLE_NO` più `icona-iphone`, `anteprime-social`, `fogli-uniti` |
| `cms/includes/media.php` (`media_elenco`) | le stesse tre cartelle fuori da Media (e quindi da Pulizia e dalle misure) |
| `cms/includes/foto.php` (`foto_e_webp_compagna`), `cms/includes/pulizia.php:733` | la misura nel nome ora ha da 2 a 4 cifre (`64w`, `96w`) |
| `cms/includes/foto-sfondi.php:55` | le foto di sfondo usano solo le misure da 480 in su, come prima (niente cambio per le fasce) |
| `cms/includes/cron.php:185-188` | `velocita_giro(8.0)` nel giro del cron |
| `cms/includes/giro.php:147-151` | `velocita_giro(5.0)` nel giro quotidiano (righe "Velocità: ...") |
| `cms/admin/media.php:33-51` | azioni `converti_avvia` (form, rimanda a `#converti`) e `converti_giro` (JSON), solo `is_admin()`, dopo `verify_csrf()` |
| `cms/admin/media.php:180-200` | riquadro `#converti` "Foto vecchie"; `cms/admin/assets/media-converti.js` chiede i giri finché il giro è acceso |
| `cms/admin/impostazioni.php:52-56` | salvando l'indirizzo del sito, `vel_indirizzo_aggiorna($nuovo)` |
| `cms/.htaccess:22-25`, `cms/install/esempi/htaccess-radice.txt` | i segni vuoti del rimando unico prima della regola https |
| `cms/install/esempi/nginx.txt:3-9` | i blocchi `server` per Nginx (a mano: Nginx non legge file del sito) |

## 1. Il sizes dalla colonna (`includes/velocita-foto.php`)

`editor_disegna()` conosce sezione e colonna di ogni widget. `vel_colonna_info($sv, $cv)` (`:47`) dà per le tre fasce (d, t, m):
il tipo della sezione (normale, stretta 860, piena, personalizzata), la larghezza massima (`design_valori()['layout']['larghezza']`,
1180 di partenza), la larghezza della colonna in % e lo spazio fra le colonne. `vel_img_segna()` (`:152`) scrive su ogni `<img>` del
widget senza srcset e senza segno ` data-pl-sz="<sizes>"`; `foto_misure_nel_html()` lo usa per il sizes della foto con le misure
(`vel_sizes_img()`, `:178`, che accetta solo `[a-z0-9 .:,()*+/-]{1,600}`); `vel_togli_segni()` (`:169`) e `sito_rispondi()` tolgono i
segni rimasti (foto senza misure: escono al byte come prima).

`vel_sizes()` (`:109`): la larghezza utile della sezione è `min(schermo, max) - 2 * margine` (16 px per lato fino alla soglia del
telefono, 24 altrove, 0 per una sezione piena; `.wrap` di `sito.css`), la colonna ne prende `w%` meno `gap * (1 - w%)` (come il flex
di `editor-pagina.css`), il widget la sua parte (`vel_widget_misure()`, `:83`): Immagine con `larghezza` e `larghezza_max`, logo con
la sua larghezza, gallerie e caroselli con `colonne` o `per_vista`, ritratti tondi della Squadra con `foto_dimensione` (140), Apertura
con la tabella `VEL_HERO` (`:74`). Esce così (Immagine in una colonna su tre, larghezza 1180):

    (max-width: 767px) calc((100vw - 32px) * 1), (max-width: 1024px) calc((100vw - 48px) * 0.3333 - 21.3px),
    (max-width: 1180px) calc((100vw - 48px) * 0.3333 - 21.3px), 356px

Una sezione più stretta dello schermo più piccolo della fascia dà px fissi. Le soglie sono `editor_soglia('telefono')` e
`('tablet')`; per l'Apertura la prima soglia è 760 (quella dei suoi fogli `hero*.css`). `VEL_HERO` è misurata nel browser sulle 26
disposizioni (pagina con tutte, foto 2400x1600) a 360, 390, 600, 700, 767, 800, 900, 1024, 1100, 1180, 1280 e 1440 px, più il 2%:
un intero è px fissi in quella fascia, un decimale la parte della larghezza utile. Le disposizioni senza foto (minimale, traforata,
costellazione) e quelle che la riempiono (centrata, copertina, rivista) usano la colonna. Se cambia un foglio delle aperture si
rimisura (`prove/aperture310-cli.php`, `prove/aperture310-misura.js`, `prove/aperture310-tabella.py`).

Con la foto lazy il sizes comincia con `auto, ` (Chromium usa la misura vera, gli altri il resto). La prima foto della pagina (quella
con `fetchpriority="high"` dopo `<main id="contenuto"`) prende `loading="eager"` scritto (`vel_prima_eager()`, `:192`).

**Scala delle misure.** Con 480 come più piccola, una foto mostrata a 140 px scaricava 480; con passi fino a due volte (480, 768,
1200) una foto di 275 px scaricava 480 (1,75). La scala nuova ha passi di una volta e mezza al massimo: il file scelto non supera mai
1,5 volte il necessario (la sonda del rapporto lo conta così). Costo: fino a 13 copie per foto invece di 4 (le piccole pesano pochi KB).

## 2. Converti le foto vecchie (`includes/velocita-foto.php:200-340`)

`vel_foto_da_fare($f)` (`:207`): foto della libreria senza misure, con misure di prima della 3.1.0 (`p` < 2) e più larga di 72 px, o
JPEG/PNG senza la WebP accanto né il segno `.webp-no`. `vel_temi_foto()` (`:216`): le JPEG e PNG dei temi installati.
`vel_webp_accanto()` (`:232`) scrive la WebP con temporaneo e rinomina; se pesa più dell'originale scrive `foto.jpg.webp-no` e la
foto resta servita com'è.

Il giro (`vel_converti_giro()`, `:291`) ha l'impostazione `vel310_converti` (`attivo`, `fatte`, `errori`, `saltate`), un blocco
`GET_LOCK('plume_vel_converti_' . md5(DB_NAME|DB_PREFIX))` (due siti sullo stesso MySQL non si fermano a vicenda), lavora fino ai
secondi dati e lascia il resto al giro dopo; una foto che fallisce va in `saltate` e non si riprova nello stesso giro (si riprova
premendo di nuovo). Senza GD con WebP si spegne. Gira dalla pagina Media (4 s per richiesta), dal cron (8 s) e dal giro quotidiano
(5 s); `velocita_giro()` (`includes/velocita.php:34`) lo accende da solo una volta dopo l'aggiornamento (`vel310_auto`) se c'è
lavoro. L'originale non si apre mai in scrittura.

Le foto dei temi in WebP: `vel_temi_webp_nel_html()` (`:343`) cambia `/temi/...jpg|png` in `.webp` negli attributi delle immagini e
nei `<style>` quando la WebP c'è e il browser la accetta.

## 3. Un foglio solo (`includes/velocita-css.php`)

`vel_css_unisci()` (`:78`) cerca nella testa la prima fila di `<link rel="stylesheet">` locali che bloccano (media all o screen, senza
onload, title, disabled, integrity), con dentro i `<style id="g-css">` e `<style id="ed-css-tema">` (`VEL_CSS_STILI_GLOBALI`); la fila
si ferma a un altro `<style>`, a uno script che non è JSON-LD, a un noscript o a un foglio che non si può unire. Servono almeno due
fogli. Un foglio si unisce se `vel_css_file()` (`:31`) lo trova: stesso host, solo `/sito/`, `/temi/`, `/uploads/`, `/addon/`,
`/moduli/`, niente `..` (anche codificato), `realpath` dentro la cartella del CMS, al massimo 600 KB, e se `vel_css_leggi()` (`:51`)
non trova `@import` o `@namespace` (toglie BOM e `@charset`, rende assoluti gli `url()` relativi). Il file è
`uploads/fogli-uniti/<sha1 a 24>.css`, impronta di percorso, data e peso di ogni foglio e del testo di ogni `<style>`: un foglio
cambiato fa un file nuovo. Al posto del primo link: `<link rel="stylesheet" href="..." data-pl-uniti="N">`, nello stesso punto,
stesso ordine delle regole: la cascata non cambia. `vel_css_pulisci()` (`:148`) toglie una volta al giorno i file non usati da 60
giorni. Spento con l'impostazione `fogli_uniti` = 0; mai nell'anteprima (`SITO_ANTEPRIMA`).

**CSS critico in linea: non fatto.** Capire quali regole servono sopra la piega vuole il layout calcolato in un browser; farlo a mano
cambia l'aspetto (font, colori dei temi, aperture). Con un foglio solo e le pagine pronte il guadagno che resta è piccolo.

## 4. Icona per iPhone e anteprima social (`includes/velocita-icona.php`)

`vel_icona_url()` (`:45`): sorgente l'icona dello Stile del sito se raster, altrimenti il logo; centrata su 180x180 con il colore di
sfondo dello Stile (`vel_icona_sfondo()`), margine 84% (quadrata) o 76%; PNG in `uploads/icona-iphone/apple-touch-icon-<impronta>.png`
(impronta di file, data, peso e colore). Senza sorgente: `sito/assets/apple-touch-icon.png` (la piuma su `#2f323d`).
`vel_icona_nel_html()` (`:89`) mette `<link rel="apple-touch-icon" href sizes="180x180">` dopo le icone; `vel_icona_servi()` (`:103`)
rimanda con 302 e `no-store` (l'icona cambia con lo Stile).

`vel_og_nel_html()` (`:146`): se og:image è una foto dei Media (`vel_file_uploads()`, `:22`: stesso host, dentro la cartella delle
immagini dopo la decodifica, `realpath`) più piccola di 1200x630 o di altre proporzioni, `vel_og_copia()` (`:116`) fa una copia
ritagliata al centro in `uploads/anteprime-social/<impronta>-1200x630.jpg`; og:image, secure_url, twitter:image, width, height e
type cambiano insieme.

## 5. Un rimando solo (`includes/velocita-indirizzo.php`)

Prima: `http://www.sito.it` -> regola https del `.htaccess` (tiene il nome) -> `sito/index.php` 2.61.0 manda all'indirizzo del sito: due
salti. `vel_indirizzo_righe($url)` (`:29`) scrive, per l'altra forma del nome (www se il sito è senza, senza se è con):

    RewriteCond %{HTTP_HOST} ^bottega\-rossi\.it(:\d+)?$ [NC]
    RewriteRule ^ https://www.bottega-rossi.it%{REQUEST_URI} [L,R=301]

niente per un IP, una porta, localhost, un nome senza punto o con caratteri fuori da `[a-z0-9.-]`. Le righe stanno fra
`# plumecms-indirizzo-inizio` e `# plumecms-indirizzo-fine`, prima di `# Un solo indirizzo: https`: la destinazione non soddisfa mai
la condizione (niente cicli), la regola https resta com'era con `X-Forwarded-Proto` (proxy). Il percorso viene da `REQUEST_URI`: in
una cartella resta la cartella. `vel_indirizzo_aggiorna()` (`:61`) lavora solo su `cms_radice()/.htaccess` (mai un file del sito
fuori dal CMS): aggiunge i segni ai `.htaccess` di prima (accanto alla riga https), copia il file di prima in
`aggiornamenti/htaccess-prima-310.txt` una volta, scrive con temporaneo e rinomina tenendo i permessi; non tocca un file senza la riga
https (cambiato a mano), con un segno solo, o non scrivibile. Gira dal giro del cron e quotidiano e da Impostazioni > Indirizzo del
sito. Nginx: blocchi a mano in `install/esempi/nginx.txt`.

Provato su Apache vero (httpd 2.4 in Docker, https con `X-Forwarded-Proto`): http e https, con e senza www, porta, maiuscole, un nome
che finisce allo stesso modo ma è un altro, cartella `/test`: un rimando solo o nessuno.

## Prove

- `prove/prova-310-velocita.js` (con `prove/velocita310-cli.php`, vedi `leggimi-prove.md`).
- Attacchi: `prove/attacchi-310-velocita.js`. **Aggancio per il coordinatore** in `tools/sicurezza-prova.js`, dopo il gruppo 95:

```js
  // === 96. (3.1.0) velocità rifinita: Converti le foto vecchie, icona per iPhone, fogli uniti, sizes, rimando unico, og:image.
  if (DIR && fs.existsSync(path.join(DIR, 'includes', 'velocita.php')) && fs.existsSync(path.join(__dirname, '..', 'prove', 'attacchi-310-velocita.js')))
    await require('../prove/attacchi-310-velocita.js')({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post });
  else console.log('--  3.1.0, velocità: saltato (serve CMS_DIR e prove/attacchi-310-velocita.js)');
```

- `prove/prova-seo-261.js` adattata: misure da 64 a 2048 per una foto di 2400, sizes dalla colonna, prima foto con `loading="eager"`.
- `prove/prova-seo-263.js` adattata: i fogli si cercano anche dentro il foglio unito (commento `/* /percorso */` prima di ogni foglio).
- `prove/prova-272.js` (A5) adattata: `sito.css` può stare dentro il foglio unito.
- `prove/prova-immagini.js` adattata: og:image può essere la copia 1200x630 in `uploads/anteprime-social/`; l'ImageObject resta l'originale.
- `prove/prova-foto-leggere.js` adattata: Chromium prende una misura del srcset (`.jpg.1200w.webp` a 1280 px), non più la WebP intera.
- Il KO di `prova-seo-261.js` "un solo script JSON-LD" (ne trova 3 sulla pagina con tutti i widget) c'è uguale sulla 3.0.0: non è di questo pacchetto.
