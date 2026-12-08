# Prove della 3.4.0 M (frontespizi)

Nessuna prova nuova in `prove/`: il lavoro tocca solo `tools/manuali-pdf.js` e `tools/copertine/copertine.js`.

Come si controlla:
1. `node --check tools/manuali-pdf.js tools/copertine/copertine.js`.
2. `node tools/manuali-pdf.js` (scrive `releases/manuali/`): sei righe "KB", nessun "ERRORE" sopra `MAX_KB`.
3. Prima pagina di ogni PDF: `pdftoppm -f 1 -l 1 -r 80 -png -singlefile releases/manuali/manuale-<v>.pdf <v>`. Al vivo: l'ultima
   colonna e l'ultima riga di pixel scure (la foto a 80 dpi esce larga 662 px per 661,4: si guarda la penultima, o si ritaglia di 1 px).
4. `pdfimages -list -f 1 -l 1 <pdf>`: vuoto (niente bitmap nel frontespizio).
5. `pdftotext -f 1 -l 3 -layout <pdf> -`: nessun piede sulla pagina 1, "plumeCMS · Manuale ... 2 / N" sulla 2.
6. `prove/prova-consegna-unica.js` controlla i tetti dei PDF dentro la consegna (fra 300 KB e 14/8 MB): vuole `tools/consegna.py`,
   che il costruttore non lancia; i pesi qui sopra stanno nei tetti.
