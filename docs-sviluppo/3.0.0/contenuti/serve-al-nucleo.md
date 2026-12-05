# Gruppo contenuti: cosa servirebbe al nucleo

Nessuna di queste è necessaria perché i widget funzionino: oggi lavorano con quello che il nucleo ha già. Sono passi in più, da
decidere con il coordinatore.

## 1. Caricare l'audio dai Media

Oggi i Media accettano solo immagini e video (`MEDIA_VIDEO`, `media_carica_video()` in `admin/media.php` e
`admin/editor-api.php` azione `carica_video`). Il Lettore audio prende l'audio da due posti:

- gli MP3 caricati in **Download** (che li accetta già, `SCARICABILI_TIPI`), scelti nella tendina come `d:<nome>`;
- i file nella cartella `uploads/audio/` (MP3, M4A, OGG, WAV), messi lì con il gestore dei file dell'hosting.

`wt_audio_carica()` in `includes/contenuti-motore.php` è pronta, sulla falsariga di `media_carica_video()`: controlla il tipo
vero dal primo pezzo del file (ID3 o frame MPEG, `ftyp` M4A, `OggS`, `RIFF WAVE`), l'estensione uguale al tipo, niente `<?php`,
`<?=` o `<script>` in testa, peso massimo, nome scelto dal CMS, cartella `uploads/audio/AAAA/MM/`, 0644. Per accenderla:

- in `admin/media.php`, accanto al ramo dei video: se l'estensione è `mp3|m4a|ogg|oga|opus|wav`,
  `function_exists('wt_audio_carica') ? wt_audio_carica($_FILES['file']) : ['errore' => ...]`;
- in `admin/editor-api.php` un'azione `carica_audio` uguale a `carica_video`, che restituisce `['url' => ...]`;
- nel `.htaccess` di `uploads/` niente da cambiare (gli audio sono file statici; PHP non gira lì).

## 2. Tabelle più lunghe incollate

Il campo `testolungo` dell'editor si ferma a 5000 caratteri (`editor_pulisci_valore()`). Una tabella incollata più lunga si
taglia; per questo Tabella e Grafico leggono anche un CSV del Download (fino a 2 MB, 1000 righe, 20 colonne). Se si vuole
incollare di più serve un tipo di campo nuovo (`dati`, per esempio fino a 200.000 caratteri) nel nucleo dell'editor.

## 3. Autore scritto a mano come autore dell'articolo nei dati per Google

Con "Chi ha scritto" in modalità "Scritto qui sotto", il widget aggiunge i suoi dati alla persona del sito (`@id`
`seo_jsonld_id('persona')`, che è l'`author` degli articoli senza profilo). Se l'articolo ha un autore con il profilo pubblico,
l'`author` resta quello del profilo e la persona scritta a mano non diventa l'autore. Per farla diventare autore servirebbe un
aggancio in `sito_jsonld_articolo()` (`includes/sito-seo.php`), per esempio un filtro `jsonld_autore_articolo`.

## 4. Un pannello per il glossario

La tabella `glossario` c'è (slug, title, definizione, status) e il widget Glossario nei testi la legge, ma il pannello non ha
una pagina per scrivere i termini. Oggi si scrivono nel widget (fino a 40 parole). Una pagina Glossario nel pannello (elenco,
nuovo termine, pubblica) renderebbe il glossario del sito usabile da tutti.

## 5. Le domande senza risposta in una pagina del pannello

Le domande rimaste senza risposta (tabella `<prefisso>wt_domande`, anonime) oggi le vede l'amministratore nella tela
dell'editor, sotto il widget "Risposte dal sito". Un riquadro nella dashboard (filtro `dashboard_riquadri`) o una voce nel menu
SEO e AEO le renderebbe più visibili. Il riquadro si può fare anche da qui con il filtro, se il coordinatore lo vuole.
