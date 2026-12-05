# Manuale d'uso, capitolo 7 "Le immagini: Media" (3.1.0, velocità)

Cosa cambia per chi usa il pannello: nella sezione **Le misure delle foto** cambiano le misure, e dopo di lei arriva una sezione
nuova, **Le foto vecchie**. Il resto del pannello non cambia (il foglio di stile unico, l'icona per iPhone e il rimando unico
lavorano da soli).

## Nella sezione "Le misure delle foto"

Nel primo paragrafo, al posto di "(480, 768, 1200, 1600 e 2560 pixel di larghezza, in WebP)":

> (da 64 a 2560 pixel di larghezza, a passi piccoli, in WebP)

e al posto di "una foto di 900 pixel ha solo le copie da 480 e 768":

> una foto di 900 pixel ha le copie fino a 768

Poi, dopo il primo paragrafo:

> Il sito sa anche quanto è larga ogni foto nella pagina: una foto in una colonna su tre, o un ritratto tondo della Squadra, non
> chiede la copia per tutto lo schermo ma quella della sua misura, su telefono, tablet e computer.

## Sezione nuova, dopo "Le misure delle foto": Le foto vecchie

Le foto caricate con le versioni di prima, e quelle del tema, possono non avere tutte le copie piccole e la versione WebP. Il
riquadro **Foto vecchie** di Media le prepara tutte insieme. L'originale resta com'è e non si cancella mai: le copie nascono
accanto. I disegni SVG e le GIF animate restano come sono.

Dopo l'aggiornamento alla 3.1.0 il sito comincia da solo, poche foto alla volta. Se vuoi farlo subito:

![Il riquadro Foto vecchie in Media, con le foto da convertire e il pulsante](immagini/manuale-uso/310-velocita-media.jpg)

1. Vai in **Media** e apri il riquadro **Foto vecchie** (lo trovi sotto **Misure create**).
2. Leggi i numeri: quante foto ci sono in tutto, quante sono **da convertire**, quante hanno già la WebP e quanto peso hai già
   risparmiato.
3. Premi **Converti le foto vecchie**. La pagina lavora a giri e aggiorna i numeri da sola.
4. Puoi chiudere la pagina: il lavoro continua con il controllo automatico del sito (il cron) e, quando riapri Media, riprende da
   dove era rimasto.
5. Quando compare **Finito**, le foto da convertire sono 0.

![Il riquadro Foto vecchie a lavoro finito, con il peso risparmiato](immagini/manuale-uso/310-velocita-media-finito.jpg)

Se il riquadro dice che il server non sa scrivere le foto WebP, il pulsante non c'è: chiedi al fornitore dello spazio di attivare
l'estensione GD di PHP con il supporto WebP. Le foto restano come sono e il sito funziona come prima.

Se alla fine qualche foto è **non riuscita** (un file rovinato, una foto enorme per la memoria del server), resta com'era e si
vede come prima; premi di nuovo il pulsante per riprovarla.

Solo l'amministratore vede il riquadro e può premere il pulsante.

**Checklist**

- [ ] Il riquadro Foto vecchie dice 0 da convertire.
- [ ] Le foto del sito si vedono come prima.
- [ ] Al telefono le pagine con tante foto si aprono più in fretta.
