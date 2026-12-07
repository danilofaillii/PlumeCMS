# 3.3.1: leggimi per il coordinatore

Richiesta di Danilo (7 dicembre 2026): "Stravolgi la pagina funzionalità inserendo le cose pazzesche che non esistono sugli altri
CMS", dalla tavola approvata. Il CMS non cambia: cambia solo la pagina Funzionalità del sito di plumeCMS. Ramo `v331`, worktree
`/home/user/wt-v331`, partito da c3308b6 (3.3.0). Niente push, niente `consegna.py`, niente `ver.py`: li fa il coordinatore.

## Cosa è fatto

- `sito-plumecms/costruisci.py`
  - `Pagina.sezione()` (riga 61): `tablet=` e `telefono=` per le larghezze delle colonne (numero o lista per colonna).
  - `IN_BREVE['funzionalita']` (riga 124, 58 parole); `PAROLA_CHIAVE` resta "funzionalità CMS" (riga 151).
  - `OTTO` (riga 263): le otto fasce (ancora, occhiello, titolo, testo, tre punti, "Di solito", immagine, alt, titolo e sotto
    dell'indice). `TESSERE` (riga 337): le dieci tessere, con le ancore `newsletter` e `sicurezza`.
  - `funzionalita()` (riga 351): apertura con h1, Scarica e "Guarda le otto cose", indice a otto schede, In breve, otto fasce
    alternate (foto a destra nelle pari, a sinistra nelle dispari con `inverti_colonne_m` alla riga 378, così al telefono il titolo
    viene prima), "Le cose di sempre, fatte bene" in dieci Riquadri con icona, invito finale; titolo e descrizione per Google nuovi.
    Tolta la riga verso il confronto con l'altro CMS (la pagina del confronto resta, nel piede e nelle domande frequenti).
  - `USATE` (riga 973): le sei schermate nuove dentro, fuori le 40 immagini che nessuna pagina del pacchetto usa più (controllato
    sui JSON delle pagine del pacchetto). Pacchetto del sito: 3.3.0 45 492 KB, 3.3.1 43 529 KB.
  - `NOVITA` (riga 1023): "La pagina Funzionalità rifatta".
- `sito-plumecms/schermate-331.js` (nuovo): le sei schermate (palinsesto, crm-telefono, aggiornamenti-auto, controllo-sito,
  seo-motori, editor-widget) su un sito col kit Attività. Uso: `node sito-plumecms/schermate-331.js <base> <cartella CMS> <png>`,
  poi `python3 sito-plumecms/costruisci.py --schermate <png>`. Riusate: ai-collegate, console-riepilogo.
- `sito-plumecms/immagini/*.webp`: le sei nuove.
- `prove/prova-sito-plumecms.js`: tolti i controlli delle dieci caratteristiche (righe 142-146 e 357-414 di prima, il titolo e
  la descrizione vecchi, la riga del confronto); nuovi da riga 352: apertura, indice, ogni fascia con occhiello, tre punti,
  "Di solito" e schermata caricata (dopo averla scorsa), ordine, numeri veri e niente prezzi o nomi di altri prodotti, dieci
  tessere, invito, immagini con alt, ancore della home, telefono a 390 px senza scorrimento di lato e con il titolo sopra la foto,
  contrasto con axe-core (riga 388: entra con `page.evaluate` del sorgente, perché la CSP a nonce blocca `addScriptTag`; senza
  la variabile `AXE` il controllo si salta e lo scrive). Il controllo di Hubble (riga 586) ora cerca la fascia `#hubble`.
- `cms/VERSIONE` 3.3.1, `cms/CHANGELOG.md` voce 3.3.1 (riga 5).
- `docs-sviluppo/manuale-tecnico.md` 23.5 (riga 4365): la pagina nuova, lo script delle schermate, `USATE`.
- `docs-sviluppo/3.3.1/claude.md`: la regola proposta per `CLAUDE.md` (otto fasce più dieci tessere al posto delle dieci
  caratteristiche) e la riga di stato.

## Da fare per il coordinatore

- Riportare in `CLAUDE.md` la regola e lo stato di `claude.md`.
- `tools/consegna.py` (la 3.3.0 deve stare in `releases/cms`), `tools/ver.py`, commit e push su `Progetto`.
- Manuali e PDF: non toccati (il manuale d'uso non parla della pagina Funzionalità del sito; i PDF in `releases/manuali/` della
  worktree sono copie della 3.3.0, servite solo per costruire il pacchetto).
