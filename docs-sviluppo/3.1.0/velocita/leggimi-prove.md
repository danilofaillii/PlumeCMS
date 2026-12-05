## prova-310-velocita.js (3.1.0, velocità rifinita)

Misura come il rapporto di analisi, nel browser, a 390 px con densità 2 e a 1280 px con densità 1, sulle pagine del kit, sulla
pagina `/v310-foto/` (apertura, tre colonne, Immagine al 50% in una colonna su due, galleria a 4 colonne, Squadra con i ritratti
tondi, tre foto "vecchie" senza misure) e sul primo articolo:
foto più grandi di 1,5 volte quello che si vede (pixel veri del file scaricato contro larghezza mostrata per densità; lo stesso file
mostrato più volte conta una volta, alla misura più grande; SVG e file fino a 128 px non contano), JPEG o PNG del sito invece della
WebP, fogli e script che bloccano nella testa, icona per iPhone, `loading` e `fetchpriority` della prima foto, il foglio unito,
`/apple-touch-icon.png` (302 no-store, PNG 180x180 senza trasparenza), og:image dell'articolo a 1200x630, le righe del rimando unico
nel `.htaccess` (con www, senza, IP), Media > Foto vecchie > "Converti le foto vecchie" (numeri, giri fino a Finito, originali uguali
al byte, misure piccole e WebP accanto, niente cartelle del CMS nella libreria, senza accesso niente numeri).

1. Un sito col kit Attività (`prova-kit.js`), servito con `PHP_CLI_SERVER_WORKERS=4`.
2. `php prove/velocita310-cli.php <cartella CMS> semina` (foto fatte con GD: caricate come dal pannello, più tre "vecchie" scritte a
   mano in `uploads/2025/03/`; la pagina `/v310-foto/`, il logo, la copertina degli articoli).
3. `node prove/prova-310-velocita.js <base> <cartella CMS> prova Collaudo-Officina-2026 [cartella foto]`.
   Con `APACHE=http://127.0.0.1:<porta> APACHE_DOC=<cartella servita>` prova anche le quattro varianti dell'indirizzo su un Apache
   vero (per esempio `httpd:2.4` in Docker con `mod_rewrite` e `AllowOverride All`; la prova copia lì il `.htaccess` del sito).
   Con `PRIMA=1` (su un sito 3.0.0) misura e stampa soltanto le righe `MISURA`.
4. Atteso (3.1.0): 100 su 100 in radice con Apache, 96 in cartella senza Apache. Sulla 3.0.0, con `PRIMA=1`: a 1280 px su
   `/v310-foto/` 16 foto troppo grandi su 19 e 3 JPEG/PNG, 2-4 fogli che bloccano per pagina, nessuna icona per iPhone,
   `/apple-touch-icon.png` 404, og:image 2400x1600.
5. Alla fine il `.htaccess` del sito torna com'era; le foto della prova restano (le toglie `velocita310-cli.php pulisci` per la pagina).

`prove/velocita310-cli.php` ha anche: `giro <sec>`, `stato`, `invecchia` (le foto vecchie tornano senza misure né WebP), `file <nome>`,
`htaccess <url>` (scrive il `.htaccess` del sito: la prova lo rimette com'era), `righe`, `testo-htaccess`, `unisci`, `sizes-img`,
`file-uploads`, `converti-uno` (per gli attacchi), `articolo`.

Le aperture: `prove/aperture310-cli.php <cartella CMS> <foto 2400x1600>` fa la pagina `/v310-hero/` con le 26 disposizioni,
`prove/aperture310-misura.js` misura la larghezza delle loro foto, `prove/aperture310-tabella.py` ne fa la tabella `VEL_HERO` di
`cms/includes/velocita-foto.php`. Si rifà quando cambia un foglio `hero*.css`.

Gli attacchi sono in `prove/attacchi-310-velocita.js` (gruppo 96 di `tools/sicurezza-prova.js` quando il coordinatore lo aggancia):
43 su un sito col kit e un redattore.

`prova-seo-261.js` dalla 3.1.0: una foto di 2400 px ha 13 misure (da 64 a 2048), il sizes viene dalla colonna, la prima foto ha
`loading="eager"`.
