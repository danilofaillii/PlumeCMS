# Cosa serve fuori dal gruppo vendere

Nessuna modifica ai file del nucleo dell'editor (`editor-widget.php`, `editor-controlli.php`, `admin/assets/editor/*`): il file
`editor-widget-vendere.php` era già nell'elenco di `editor_carica_widget_esterni()` (`includes/editor-controlli.php:64`).

Due agganci piccoli in file comuni, già fatti nella worktree del gruppo (da tenere all'unione):

1. `cms/admin/includes/admin-header.php`
   - riga 30: `'vendere-buoni.php'` nell'elenco delle pagine di "Newsletter e form" (la voce del menu resta accesa);
   - riga 38: `$sonoAdminMenu ? ['Buoni regalo', 'vendere-buoni.php', $qui === 'vendere-buoni.php'] : null,` dopo "Invii dei form".
   Perché: la pagina dei buoni regalo sta con le richieste dei form (le richieste dei buoni sono invii di un form di appoggio).

2. `cms/includes/sicurezza.php` righe 763-765: `'form-action'` fra le direttive che `sicurezza_csp_pagina()` può allargare per
   una sola pagina (la direttiva di partenza `form-action 'self'` della CSP del sito, riga 777, c'era già e resta).
   Perché: il Pulsante di pagamento in modo classico manda un form a `https://www.paypal.com/cgi-bin/webscr`; con `form-action 'self'`
   il browser lo blocca. Il widget chiama `sicurezza_csp_pagina('form-action', 'https://www.paypal.com')` solo quando lo disegna sul sito
   (mai nell'anteprima). Origine fissa nel codice; le pagine senza il widget restano con `form-action 'self'`. Se l'unione trova la
   direttiva `form-action` già scritta in un altro modo, basta che `sicurezza_csp_pagina()` accetti `form-action`.

Per il coordinatore, da unire nei file comuni (non toccati da me):
- `tools/sicurezza-prova.js`: il gruppo 91 è già agganciato; `api/vendere.php` NON va fra i `PUBBLICI` del punto 3b: fuori dalle
  azioni dei widget risponde 405 (GET e altri metodi) o 404 (azione sconosciuta), come la prova vuole.
- `cms/CHANGELOG.md` da `changelog.md`, `prove/LEGGIMI.md` da `leggimi-prove.md`, manuali da `tecnico.md` e `uso.md`, sito da
  `novita.txt` e `funzionalita.txt`.
- Il numero dei widget scritto nei testi del sito e dei manuali cresce di nove.
