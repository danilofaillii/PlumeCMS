## prova-310-attivita.js (i dati dell'attività e gli obblighi di legge, 3.1.0)

`node prove/prova-310-attivita.js <base> <cartella CMS> <utente> <password> [cartella foto]`, con `prove/attivita-cli.php`.
Un sito appena installato (`prova-install.js`, amministratore `prova`), con o senza kit. La prova azzera i dati dell'attività
all'inizio e alla fine (`attivita-cli.php azzera`: impostazione, campi dell'Organizzazione usati qui, sedi, pagine privacy e
cookie di prova, footer rimesso com'era).

- Senza `MODO`: la prova intera, 64 controlli. Sito senza dati senza riga; avviso in dashboard e voce del menu; Partita IVA sbagliata
  segnata in rosso con gli altri campi salvati; i dati completi creano la sede principale; informativa sui cookie in bozza (il link
  esce solo pubblicata), pagina privacy, orari della sede; nome e social a confronto con i loro pulsanti; le misure del rapporto su
  tutte le pagine della sitemap; posizione della riga, `<address>`, axe-core (WCAG A e AA, contrasto compreso), 390 px senza
  scorrimento di lato, link alti almeno 24 px; JSON-LD (indirizzo con CAP e città, geo, orari, telefono, prezzo, pagamenti, mappa,
  logo, sameAs, taxID); footer che mostra già telefono e Partita IVA (la riga non li ripete); riga spenta e riaccesa; il redattore;
  nessun errore JavaScript.
- `MODO=misura`: solo le misure del rapporto, senza toccare niente (anche su un sito 3.0.0: per il "prima").
- `MODO=impronte-scrivi FILE=<file>` e poi `MODO=impronte-confronta FILE=<file>`: HTML (senza le date dei fogli) e JSON-LD di tutte le
  pagine della sitemap. Si scrive sul sito 3.0.0, si aggiorna, si confronta: un sito senza dati resta identico.
- Axe-core 4.10.2 da `AXE=<percorso di axe.min.js>` (strumento delle prove, mai nel CMS).

Risultati della 3.1.0: 64/64 in radice e in cartella `/test` su un sito installato da zero, 64/64 su un sito 3.0.0 col kit aggiornato;
impronte 6/6 sul sito aggiornato senza dati; 20 foto su 20 identiche (kit e Cosmo).
Batteria intera degli attacchi con il gruppo 96 agganciato: 1738/1738 su un sito 3.1.0 col kit e la licenza "tutto".

## attacchi-310-attivita.js (gruppo 96 di tools/sicurezza-prova.js)

44 controlli: HTML e script in tutti i campi (riga, JSON-LD, pannello, dashboard), pagamenti e modi di prenotazione inventati, link
alla mappa e di prenotazione con `javascript:`, `data:`, `http:`, virgolette, `//altro-sito`, host diversi da quelli delle mappe
(anche `google.com@altro`), campi e azioni a elenco, valori lunghissimi, informativa in bozza o pagina inesistente come link, doppio
"Crea l'informativa", richieste senza gettone, con il gettone sbagliato, da un'altra origine, con una GET, il redattore (pagina, voce
del menu, salva, crea, aggiungi social), valori cattivi scritti a mano nel database. Alla fine azzera i dati dell'attività.
