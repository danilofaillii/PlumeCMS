### 3.2.0: il palinsesto delle pagine

- `prove/prova-320-palinsesto.js <base> <cartella del CMS> [utente] [password]` (70 controlli): crea, cambia e programma versioni
  nel pannello e nell'editor come un utente, conflitti, fasce orarie, le tre viste del palinsesto con il trascinamento, "Guarda il sito
  il giorno...", correzioni della pagina di sempre (differenza, porta, lascia), parola chiave, mappa del sito e IndexNow in coda,
  cestino, Pulizia, il sito senza versioni identico. Vuole un sito col kit (pagine `home` e `contatti`; `PAGINA=` cambia la seconda).
  Va su un sito suo.
- `prove/palinsesto320-cli.php <cartella del CMS> <comando>`: aiuto da riga di comando delle prove. Comandi: `config` (scrive
  `CMS_PALINSESTO_ADESSO` e `CMS_PALINSESTO_DA`, l'orologio di prova: il momento scelto più i secondi passati), `pagina`, `versioni`,
  `versione`, `contiene`, `segna`, `segna-h1`, `segna-base`, `base-sezione`, `keyword`, `crea`, `elimina`, `elimina-tutte`, `n`,
  `attiva`, `lastmod`, `giro`, `cestina`, `ripristina`, `elimina-pagina`, `finita`, `pulizia`, `versioni-editor`, `indexnow`,
  `svuota-pronte`, `utente`, `utente-via`.
- Attacchi, gruppo 100 (77 controlli) in `prove/attacchi-320-palinsesto.js`, chiamato da `tools/sicurezza-prova.js` dopo il gruppo 99:
  redattore (ne crea uno suo, `pal100_red`, e lo toglie alla fine), CSRF, valori fuori misura, id altrui, pagine non dell'editor, HTML
  nel nome, struttura cattiva salvata dall'editor, anteprima del momento solo per l'amministratore, sposta con unità e passi falsi.
- `prove/prova-ux-pannello.js`: aggiunte le pagine del palinsesto (Mesi, Settimana, Giorno, Nuova); con `UX_PALINSESTO=<id>` anche la
  scheda di una versione e la sua differenza.
- `docs-sviluppo/3.2.0/schermate-320.js <base> <cartella del CMS> <uscita>`: le 10 schermate `320-*` del capitolo 56, su un sito col kit appena
  installato (browser in italiano).
