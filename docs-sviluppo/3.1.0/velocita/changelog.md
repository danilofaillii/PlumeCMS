### Velocità rifinita (pacchetto C)

Dal rapporto di analisi: foto molto più grandi di come si vedono, nessuna icona per iPhone, più fogli di stile che bloccano la
pagina, due rimandi per arrivare all'indirizzo giusto.

- **Le foto nella misura giusta.** Il `sizes` di ogni foto dell'editor nasce dalla sua colonna: larghezza utile della sezione
  (larghezza massima dello Stile del sito meno i margini), larghezza della colonna e spazio fra le colonne per telefono, tablet
  e computer, poi il widget (Immagine con la sua larghezza, gallerie e caroselli con le colonne, ritratti tondi della Squadra con
  la loro misura, logo). Per le 23 aperture con la foto la misura è stata presa nel browser disposizione per disposizione. Prima
  `sizes` diceva quasi sempre "tutto lo schermo".
- **Misure a passi piccoli.** Le copie WebP di ogni foto ora sono 64, 96, 128, 192, 256, 384, 480, 640, 768, 1024, 1200, 1600, 2048
  e 2560 pixel (prima 480, 768, 1200, 1600, 2560): da una alla successiva al massimo una volta e mezza, quindi il browser non scarica
  mai più di una volta e mezza quello che serve. Un ritratto da 140 px scaricava 480 px, ora 192.
- **Media, "Converti le foto vecchie".** Le foto caricate con le versioni di prima, e quelle JPEG e PNG dei temi, prendono le copie
  nuove e la WebP accanto, a giri brevi (dalla pagina, dal cron e una volta da sole dopo l'aggiornamento). L'originale non si tocca
  mai; SVG e GIF restano come sono; senza GD con WebP il riquadro lo dice e non fa niente. Solo l'amministratore.
- **Un foglio di stile solo.** I fogli del sito che bloccano la pagina (sito.css, i fogli dei widget, il tema, gli stili del sito
  scritti nella pagina) escono uniti in un file solo, nello stesso ordine, salvato una volta in `uploads/fogli-uniti/` e rifatto
  quando un foglio cambia. Le pagine restano identiche al pixel (provato con tre temi). Il CSS critico in linea non c'è: non si
  può fare senza rischio di cambiare l'aspetto.
- **Icona per iPhone.** 180x180 PNG con lo sfondo pieno, fatta da sola dall'icona dello Stile del sito o dal logo (altrimenti la
  piuma di plumeCMS), in ogni pagina e a `/apple-touch-icon.png`.
- **La prima foto** ha `loading="eager"` scritto, oltre a `fetchpriority="high"`.
- **Un rimando solo.** Il `.htaccess` ha due righe scritte da plumeCMS dall'indirizzo del sito: l'altra forma del nome (con o senza
  www) va subito all'indirizzo giusto, con https. Prima `http://www` faceva due salti. I siti aggiornati prendono le righe da soli
  (con una copia del `.htaccess` di prima in `aggiornamenti/`); cambiando l'indirizzo in Impostazioni le righe si riscrivono.
  Esempio per Nginx in `install/esempi/nginx.txt`.
- **Anteprima per i social a 1200x630.** Se la foto di og:image è più piccola o di altre proporzioni, la pagina dà una copia
  ritagliata al centro con le misure giuste.
