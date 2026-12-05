# Prove dell'accessibilità (3.1.0)

## prove/prova-310-accessibilita.js

```
NODE_PATH=/opt/node-tools/node_modules CMS_DIR=<cartella del CMS> AXE=<axe.min.js> [TEMI=base,cosmo] \
  node prove/prova-310-accessibilita.js <base> <utente> <password> [cartella foto]
```

- Vuole un sito col kit Attività (home, `/contatti/`, `/servizi/`, `/blog/`, `/benvenuto/`) e, se c'è, la pagina con tutti i
  widget `/tutti-i-widget/` (fatta con `prove/pagina-widget.php`): quella si misura soltanto, le quote valgono per le altre.
- `AXE`: il percorso di `axe.min.js` (axe-core 4.10.2), obbligatorio.
- `TEMI`: elenco separato da virgole, `base` = senza tema; di partenza base, cosmo, aria, bottega e gli otto a colori. Ogni
  tema si guarda con l'anteprima da amministratore (`?preview=1&tema=`). `PAGINE` limita le pagine.
- `MODULI_PIU=/prenota/,/fai-il-test/x/`: pagine (degli addon accesi) dove si controllano solo i form, col primo tema.
- Per ogni tema e pagina, a 1280 e 390: axe senza critiche e serie e senza le cinque regole dei rapporti, scorrimento di lato,
  quote di bersagli e testo; i form nei Contatti e nella pagina dei widget. Sulla 3.0.0 la prova dà 118 su 190 (senza tema e
  Cosmo); sulla 3.1.0 186 su 186.

## prove/accessibile310-cli.php

`php prove/accessibile310-cli.php <cartella CMS> <comando>`: `pagina`, `articolo`, `colori`, `colori-torna`, `passo`, `togli`
(descritti in testa al file). Svuota le Pagine pronte dopo ogni scrittura.

## prove/attacchi-310-accessibilita.js

Gruppo per `tools/sicurezza-prova.js` (riga da agganciare in `tecnico.md`, punto 5), 26 controlli: nomi di menu e di regioni
con virgolette e HTML (restano in entità, il numero dei doppi non apre attributi), titoli e form dentro textarea, script e
template (non si toccano), `aria-level` sempre da 1 a 6, titoli vuoti, il segno `data-liv-fisso` mai nella pagina, articolo del
redattore con titoli storti, una pagina enorme (3000 titoli, meno di 1,5 s, niente sparisce), colori con HTML in Stile del sito
(non arrivano nella pagina né nel pannello), correzione del contrasto in esadecimale, il redattore non vede Stile del sito.
Vuole `CMS_DIR`.

## Attenzione

- Le prove nel browser vanno lanciate una alla volta (un Chromium solo).
- `prova-form-vecchi.js` (2.16.0) confronta l'HTML dei form al byte: dalla 3.1.0 i form con campi obbligatori hanno in più
  `aria-required` e la riga degli asterischi. Il KO di quei controlli è voluto.
- Le foto del sito prima e dopo l'aggiornamento cambiano dove è voluto: riga degli asterischi nei form, colori delle
  infografiche e del pulsante dell'Invito all'azione, testo discreto un poco più scuro, misure al telefono.
