# plumeCMS

Un CMS in PHP e MySQL con un editor visuale a sezioni, colonne e widget, come Elementor.
Si carica nella radice di un sito, si apre il browser e un installatore in cinque passi fa il resto.

- `cms/`: il CMS. È quello che si carica sul server. Guida per chi installa: `cms/INSTALLA.md`.
- `tools/`: per costruire gli zip del prodotto e degli aggiornamenti, e per le prove di attacco.
- `prove/`: la prova automatica dell'installazione.
- Memoria (stato, decisioni, contesto, diario): repository `danilofaillii/second-brain`, cartella `plumecms/`.
- `CLAUDE.md`: la memoria di progetto per chi ci lavora con Claude.
- `SPOSTARE.md`: come aprirlo come repository e progetto Claude a sé.

Versione: vedi `cms/VERSIONE`. Novità: `cms/CHANGELOG.md`.

## Licenza

plumeCMS si scarica e si usa gratis, per tutti i siti che vuoi, anche per i tuoi clienti; temi e moduli si possono
modificare e creare. Alcuni blocchi in più (newsletter oltre 1.000 contatti, automazioni oltre la prima, più commerciali nel
CRM, vendite) si sbloccano con una licenza per dominio, comprata su plumecms.it e controllata dal CMS da sé (Impostazioni >
Licenze). Non si può togliere o aggirare il controllo delle licenze, né ridistribuire il codice modificato o sbloccato.
Il testo completo è nel file `LICENSE`, copiato anche in `cms/LICENSE` che entra nello zip (una bozza da far rivedere a un legale).

Le librerie di terzi restano sotto la loro licenza: Quill (BSD), SortableJS (MIT). Le versioni fino alla 2.67.0 sono state
distribuite con la GNU General Public License, versione 3 o successiva, e chi le ha le tiene con quella licenza.

I siti fatti con plumeCMS, i loro contenuti e i temi e moduli che ci costruisci restano di chi li fa.

plumeCMS è fornito così com'è, senza garanzie (vedi `LICENSE`).

Copyright (C) 2026 Danilo Failli.
