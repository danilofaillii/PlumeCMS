# Avanzamento agente acc (3.16.0, accessibilità)

- 21 dicembre 2026, 21:06: partenza da e43381a, ramo v3160-acc.
- 21:15: motore `cms/includes/accessibilita.php` scritto (controllo, giro a pezzi, punteggio, dichiarazione).
- 21:23: pannello, rapporto, giro quotidiano, link nel piede, editor sul widget (`&widget=`), riquadro della bacheca.
- 21:31: `prove/prova-3160-acc.js` (57/57 sul sito di lavoro, con axe) e `prove/acc3160-cli.php`.
- 21:33: gruppo 118 degli attacchi (`prove/attacchi-3160-acc.js`, 25/25 da solo).
- 21:43: manuale generale capitolo 64 con 8 schermate (`docs-sviluppo/3.16.0/schermate-acc.js`), `acc-tecnico.md` (capitolo 107),
  `acc-changelog.md`.
- 21:45: batteria sugli zip (`$S/v3160/acc/b.sh`, zip costruito in una copia con VERSIONE 3.16.0: il repository resta a 3.15.1).
- 22:18: batteria finita (21:45-22:13). Install 38/38 radice e cartella; kit Attività 32/32 e 42/42; prova-3160-acc 57/57 radice, cartella
  (/test) e sito 3.15.1 aggiornato; ux pannello su accessibilita.php nei quattro aspetti 35/35; aggiornamento 3.15.1 -> 3.16.0 13/13 con le
  15 pagine identiche al byte ed email identiche; attacchi 2520/2524 (i 4 KO del gruppo 82 per la porta 9783 occupata da un'altra prova
  in parallelo: il gruppo 82 da solo su un'altra porta 43/43); gruppo 118 25/25 dentro il giro; zero errori fatali. Siti e database di
  prova tolti.
