# plumeCMS

Un CMS in PHP e MySQL con un editor visuale a sezioni, colonne e widget, header e footer disegnati nell'editor, menu,
stile del sito in un posto solo, SEO e AEO (sitemap, robots, JSON-LD, IndexNow, Search Console, llms.txt), newsletter
con doppia conferma e flussi automatici, form, popup, utenti, pacchetti di aggiornamento (con l'avviso della versione
nuova), copia del sito scaricabile e ripristinabile, sezioni pronte nell'editor e siti di partenza da caricare in bozza dalla dashboard.

Il nucleo è generico: quello che è di un sito solo sta nel suo modulo, in `moduli/<nome>/`.

Dalla 2.0.0 (beta) ci sono gli **addon**, in `addon/<nome>/`: funzioni in più che si accendono solo dove servono, da
Impostazioni > Addon. Prenotazioni e appuntamenti, Eventi con iscrizione, Raccolta recensioni, Vetrina prodotti con ordini,
Statistiche delle visite senza cookie, Area riservata, Corsi online, Copia del sito altrove.

- Installazione: `INSTALLA.md` (cinque passi dal browser).
- **Manuale d'uso**, come si fa ogni cosa, con esempi e schermate, in cinque volumi (dalla 3.3.0):
  `docs/manuale-generale.md` (le funzionalità generali), `docs/manuale-widget.md` (l'editor e i widget),
  `docs/manuale-marketing.md` (newsletter, marketing e addon), `docs/manuale-crm.md` (il CRM) e
  `docs/manuale-sicurezza.md` (sicurezza, aggiornamenti e Hubble).
- **Manuale dei temi**, per costruirsi il proprio tema: `docs/manuale-temi.md`.
- Novità per versione: `CHANGELOG.md`. Versione corrente: file `VERSIONE`.

Requisiti: PHP 8.2 o più recente (collaudato con 8.4) con PDO MySQL, mbstring, openssl, json; MySQL 8 o MariaDB 10.6+;
Apache con mod_rewrite oppure Nginx; limite di caricamento (`upload_max_filesize` e `post_max_size`) di almeno 8 MB per i
pacchetti di aggiornamento. Nessuna libreria esterna da installare: Quill e SortableJS sono dentro.

Aggiornamenti automatici (dalla 2.42.0, accesi di partenza, si spengono in Impostazioni > Aggiornamenti) e controllo dei file
del CMS (Impostazioni > Sicurezza). Una volta al giorno plumeCMS dice a plumecms.it, in forma anonima, che esiste e che
versione ha: un numero casuale del sito, la versione di plumeCMS e quella di PHP; niente indirizzi, nomi, email o IP.

## Licenza

plumeCMS si scarica e si usa gratis, per tutti i siti che vuoi, anche per i tuoi clienti; temi e moduli si possono
modificare e creare. Alcuni blocchi in più (newsletter oltre 1.000 contatti, automazioni oltre la prima, più commerciali nel
CRM, vendite) si sbloccano con una licenza per dominio, comprata su plumecms.it e controllata dal CMS da sé (Impostazioni >
Licenze). Non si può togliere o aggirare il controllo delle licenze, né ridistribuire il codice modificato o sbloccato.
Il testo completo è nel file `LICENSE` (una bozza da far rivedere a un legale).

Le librerie di terzi restano sotto la loro licenza: Quill (BSD), SortableJS (MIT). Le versioni fino alla 2.67.0 sono state
distribuite con la GNU General Public License, versione 3 o successiva, e chi le ha le tiene con quella licenza.

I siti fatti con plumeCMS, i loro contenuti e i temi e moduli che ci costruisci restano di chi li fa.

plumeCMS è fornito così com'è, senza garanzie (vedi `LICENSE`).

Copyright (C) 2026 Danilo Failli.
