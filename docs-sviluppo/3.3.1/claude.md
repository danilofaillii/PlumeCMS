# 3.3.1: cosa cambia in CLAUDE.md (proposta per il coordinatore)

Il costruttore della 3.3.1 non tocca `CLAUDE.md`. Qui la regola nuova proposta e la riga di stato, da riportare a mano.

## Regola proposta (sostituisce la regola delle "10 caratteristiche principali" nella pagina Funzionalità)

Al punto 3 della regola del 27 ottobre 2026 ("Il sito di plumeCMS"), al posto di "nella pagina Funzionalità **solo le 10
caratteristiche principali** ... unica eccezione il collegamento con le AI (`#ai`)":

> **Regola di Danilo (7 dicembre 2026, 3.3.1): la pagina Funzionalità mostra le cose che gli altri CMS non hanno.** "Stravolgi la
> pagina funzionalità inserendo le cose pazzesche che non esistono sugli altri CMS." La pagina ha: l'apertura, l'indice, **otto
> fasce** (AI collegate `#ai`, Palinsesto `#palinsesto`, Hubble `#hubble`, CRM `#crm`, Aggiornamenti `#aggiornamenti`, Il sito si
> corregge `#si-corregge`, SEO e AEO `#seo`, Editor e widget `#editor`; ognuna con occhiello numerato, tre punti, il riquadro
> "Di solito: ..." e la schermata vera del pannello) e **dieci tessere** "Le cose di sempre, fatte bene" (`TESSERE`, con le ancore
> `#newsletter` e `#sicurezza` che la home usa). Una funzione nuova entra come un punto o una frase di una fascia, o come il testo di
> una tessera; **mai una fascia nuova senza che lo dica Danilo**, e mai una tessera in più (restano dieci). Mai nomi di altri
> prodotti ("gli altri CMS"), mai prezzi. Le schermate delle fasce le fa `sito-plumecms/schermate-331.js` su un sito col kit
> Attività appena installato; se una schermata cambia, si rifà e si passa da `costruisci.py --schermate`. `USATE` tiene solo le
> immagini che una pagina del pacchetto usa davvero.

Nella stessa regola: "una funzione nuova si aggiunge dentro la caratteristica a cui appartiene (una riga del suo elenco), mai come
blocco nuovo" diventa "dentro la fascia o la tessera a cui appartiene". La riga su `ai-collegate.webp` resta vera (è la schermata
della fascia 01).

## Struttura

Nella riga `sito-plumecms/` della struttura si può aggiungere: `schermate-331.js` (le sei schermate delle fasce di Funzionalità).

## Riga di stato proposta

Fatto: plumeCMS 3.3.1 (7 dicembre): **la pagina Funzionalità rifatta** (Danilo: "stravolgi la pagina funzionalità inserendo le cose
pazzesche che non esistono sugli altri CMS", dalla tavola approvata). Il CMS non cambia: solo il sito di plumeCMS. Otto fasce con le
cose che gli altri CMS non hanno, ognuna con la schermata vera del pannello (sei nuove: palinsesto, area del CRM al telefono,
aggiornamenti automatici, correzione dei colori in Stile del sito, motori di ricerca, editor), dieci tessere, h1, titolo e
descrizione per Google e In breve nuovi. `USATE` con le sole immagini usate: pacchetto del sito da 45 492 KB a 43 529 KB.
`prove/prova-sito-plumecms.js` con i controlli nuovi (fasce, ancore della home, immagini, telefono, contrasto con axe-core se `AXE`).
