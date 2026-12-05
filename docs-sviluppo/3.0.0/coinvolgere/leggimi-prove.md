### prova-300-coinvolgere.js (3.0.0, i widget per coinvolgere e navigare)

```
node prove/prova-300-coinvolgere.js <base> <cartella del CMS> [utente] [password]
# es. node prove/prova-300-coinvolgere.js http://127.0.0.1:9840 /percorso/sito
#     node prove/prova-300-coinvolgere.js http://127.0.0.1:9841/test /percorso/sito/test   (in cartella)
```

Prepara da sé il sito con `prove/coinvolgere300-cli.php`: foto di prova fatte con GD e un video WebM di 12 secondi in
`uploads/wc-prova/` (il Chromium delle prove non ha H.264), la lista "Amici della bottega" con cinque iscritti attivi, il form
"Richiesta prova" (cinque campi), due popup costruiti con l'editor e spenti ("Pannello servizi" e "Pannello contatti"), il menu
"Menu grande prova" e le pagine `/c-barra/`, `/c-menu/`, `/c-pannello/`, `/c-passi/`, `/c-sondaggio/`, `/c-idee/`, `/c-storie/`,
`/c-video/`, `/c-link/` (header e footer su Nessuno), `/c-obiettivo/`, `/c-tutti/`. Dopo aver scritto le pagine svuota le pagine pronte
(`pp_svuota`), altrimenti si leggono pagine vecchie. Lascia sul sito voti, idee (con titoli diversi a ogni giro) e un invio del form.

Il video lo serve la prova a pezzi (Range) con `page.route`: `php -S` non risponde a pezzi e Chromium non salta a un minuto di un video
senza `Accept-Ranges`, anche se lo ha tutto.

Controlla: tutte le pagine a 1280 e 390 px (200, widget, niente scorrimento di lato), foglio e script solo dove servono (non nella
home) e lo script con `defer`; barra (rotazione con `aria-hidden`, pausa da tastiera con `aria-pressed`, chiusura senza spostamenti
al ricaricare, "meno movimento"); menu grande (mouse, frecce, Esc con il fuoco che torna, tendina normale, telefono); pannello laterale
(finestra con il nome, Tab che resta dentro, Esc, link `#pannello-...`, velo, senza JavaScript con `:target`); modulo a passi (Avanti
che controlla, Invio, riepilogo, Indietro con le risposte, invio vero negli Invii dei form, senza JavaScript intero); sondaggio (voto
da tastiera, database, pannello, ricarica, stesso browser senza memoria, risultati a fine sondaggio, senza JavaScript con il 303);
idee (privacy solo con l'email, proposta, "Da approvare" nel database con il titolo come testo, non visibile prima dell'approvazione,
pannello, approvazione, voto, stato Fatto con la risposta); storie (cerchi, apertura da tastiera, frecce, video, avanzamento a tempo,
tieni premuto, Esc con il fuoco e i cerchi visti, "meno movimento" al telefono, tocco, senza JavaScript in galleria); video (capitolo
che salta a 0:04 ed è l'attuale, pulsante a tempo, sottotitoli come traccia con tre righe e trascrizione, VideoObject con tre Clip,
esterno senza richieste prima del clic e con youtube-nocookie dopo); raccolta link (senza header e footer, un h1, pulsanti di almeno
44 px, clic contati, pannello); obiettivo (a mano, dalla lista, dagli invii del form, coriandoli, niente coriandoli con "meno
movimento"); contrasto almeno 4,5 in Aria e Cosmo in anteprima; editor (dieci widget nel gruppo Coinvolgere, il sondaggio con un clic
entra con l'esempio, la domanda cambiata si vede nella tela); nessun errore JavaScript. Risultati della 3.0.0: 69/69 in radice e in cartella su un sito appena installato dallo zip, e sul sito col kit Attività con le schermate.

Con `SCHERMATE=<cartella>` scrive prima le schermate del manuale d'uso (`300-coinvolgere-*.jpg`, JPEG 55, larghe 1280): si lancia su un
sito col kit Attività appena installato, con `SCHERMATE=cms/docs/immagini/manuale-uso`.

### attacchi-300-coinvolgere.js (gruppo 92 di tools/sicurezza-prova.js)

Lo lancia `tools/sicurezza-prova.js` con `CMS_DIR`. Prepara le pagine da sé con `coinvolgere300-cli.php`. Gli invii li manda come un
visitatore senza JavaScript (POST a `api/coinvolgere.php`), con Origin e Sec-Fetch-Site del sito. Controlli: la strada pulita passa;
voti ripetuti dallo stesso browser, da browser diversi dello stesso indirizzo e con `X-Forwarded-For` inventati; configurazioni
manomesse (firma tolta o sbagliata, risposte aggiunte, chiusura tolta, chiave cambiata, tipo scambiato, base64 rotto, troppo lunga) e
scelte fuori elenco; Origin e Sec-Fetch-Site di un altro sito, ritorno verso un altro sito, GET 405 e azione sconosciuta 404, programmi;
idee con HTML e script (salvate come testo e stampate senza tag), email con intestazioni, troppo veloci, campo esca, troppe in un'ora,
redattore che prova ad approvare, voto a un'idea non approvata; clic inventati (voce fuori elenco, configurazione manomessa); video da
un indirizzo che non è YouTube o Vimeo, sottotitoli con codice, link `javascript:`; il CSV del sondaggio con una risposta che comincia
con `=` (esce con l'apice). 16 controlli. Risultati della 3.0.0: 16/16, batteria intera 1482/1482 su un sito appena installato in radice con la licenza "tutto" (i gruppi 90, 91, 93, 94, 95 saltati: i loro file non sono in questa worktree).
