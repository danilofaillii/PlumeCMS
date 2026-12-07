# Testo proposto per CLAUDE.md (3.3.0)

Proposta dell'agente della 3.3.0: CLAUDE.md non l'ho toccato. Il coordinatore la applica dopo l'unione.

## 1. Struttura, riga di `tools/manuali-pdf.js`

Al posto di:

    tools/manuali-pdf.js  i due manuali in PDF (releases/manuali/: manuale-uso.pdf, manuale-temi.pdf); tools/manuale-uso-schermate.js le schermate del manuale d'uso;

scrivere:

    tools/manuali-pdf.js  i manuali in PDF (releases/manuali/: i cinque volumi del manuale d'uso, manuale-generale.pdf, manuale-widget.pdf,
                          manuale-marketing.pdf, manuale-crm.pdf, manuale-sicurezza.pdf, e manuale-temi.pdf); tools/manuale-uso-schermate.js
                          le schermate del manuale d'uso (cartella cms/docs/immagini/manuale-uso/, nome rimasto);

## 2. Documenti, punto 0

Al posto del primo paragrafo del punto 0 (da "`cms/docs/manuale-uso.md`: il manuale d'uso..." fino a "...pesano di più."):

    0. Il manuale d'uso, dalla 3.3.0 (richiesta di Danilo, 7 dicembre 2026) in **cinque volumi** con gli stessi numeri di capitolo
       (un capitolo non cambia mai numero; un capitolo nuovo va nel volume del suo argomento, con il numero dopo l'ultimo):
       `cms/docs/manuale-generale.md` (1-7, 12-17, 22, 23, 41, 45, 52-56, introduzione, Checklist finale, Problemi frequenti),
       `manuale-widget.md` (8-11, 46-51), `manuale-marketing.md` (18-21, 31-38, 40, gli addon), `manuale-crm.md` (44),
       `manuale-sicurezza.md` (24-30, 39, 43). Ogni volume comincia con il riquadro "I cinque volumi"; un rimando a un altro volume si
       scrive "capitolo N (manuale nome)". Esempi, schermate con i passi numerati, checklist. Le schermate le fa
       `tools/manuale-uso-schermate.js` eseguendo gli esempi su un sito di prova (kit Attività, in `/home/studioprova/public_html`):
       **quando cambia il pannello si rifanno le schermate e si ricontrolla il capitolo**. Un PDF per volume; tetti (`MAX_KB` in
       `tools/manuali-pdf.js`): 14 MB il generale, 8 MB gli altri; schermate JPEG a qualità 55. **Non si chiede a Danilo** (regola del
       4 dicembre 2026, "Non chiedermi più del tetto del pdf, fallo e basta"): quando un volume supera il suo tetto si alza quel tetto di
       2 MB e si dice nella consegna. Pesi della 3.3.0: generale 6167 KB, widget 4864, marketing 7592, CRM 1389, sicurezza 2691.
       Nel PDF vanno JPEG: Chromium rimette i PNG senza tavolozza e pesano di più.

La regola del 29 ottobre ("restano solo due documenti") va letta così: il manuale d'uso (in cinque volumi) e il manuale dei temi.
Proposta per la riga:

    **Regola di Danilo (29 ottobre 2026): con plumeCMS restano solo il manuale d'uso e il manuale dei temi** (dalla 3.3.0 il manuale
    d'uso è in cinque volumi). Sono gli unici in `cms/docs/`, nello zip, nel sito di plumeCMS e nella pagina Download.

**Copia nel second brain**: i volumi si copiano come `plumecms-manuale-generale.md`, `plumecms-manuale-widget.md`,
`plumecms-manuale-marketing.md`, `plumecms-manuale-crm.md`, `plumecms-manuale-sicurezza.md` (senza le immagini, come prima) e si toglie
`plumecms-manuale-uso.md`; nel `LEGGIMI.md` di `_comune/manuali-plumecms/` l'elenco dei sette file e la versione 3.3.0.

## 3. Come si lavora, regola dei tre aggiornamenti

Al punto 1 della regola del 27 ottobre, "il manuale d'uso se cambia quello che vede chi usa il pannello" diventa "il volume del manuale
d'uso che tratta quella parte del pannello (capitolo, passi e schermate con `tools/manuale-uso-schermate.js`)".

## 4. Stato, riga da aggiungere in testa a "Fatto"

    Fatto: plumeCMS 3.3.0 (7 dicembre): **il manuale d'uso in cinque volumi e il contrasto del confronto delle versioni** (Danilo: manuale
    diviso per argomento; "correggi subito il contrasto del confronto delle versioni"). `versioni_confronto_css()` con le variabili degli
    aspetti (Editor > Versioni, Revisioni dell'editor, Guarda la differenza del palinsesto; tolta la correzione solo del palinsesto),
    `cms/docs/manuale-{generale,widget,marketing,crm,sicurezza}.md` (divisi da `docs-sviluppo/3.3.0/dividi-manuale.py`), `manuale-uso.md`
    in TOLTI, sei PDF, Informazioni con i manuali, sito di plumeCMS (Documentazione con un riquadro per volume, Download con nove file,
    `/scarica/manuale-uso/` verso il generale). Tecnico 85, `prove/prova-330-contrasto.js` 68 (la 3.2.0 dà 54). Prove: vedi
    `docs-sviluppo/3.3.0/leggimi-coordinatore.md`.

## 5. Trappola nuova (proposta)

| Trappola | Cosa succede |
|---|---|
| Un colore fisso in un foglio stampato in più pagine del pannello (`versioni_confronto_css()`) | negli aspetti scuri il testo grigio sopra `--fondo-2` scende sotto 4,5:1 (Lavagna 2,72); correggerlo in una pagina sola (il palinsesto nella 3.2.0) lascia le altre rotte. Nei fogli del pannello solo variabili degli aspetti, con la riserva di Aria, e la prova con axe nei quattro aspetti |
