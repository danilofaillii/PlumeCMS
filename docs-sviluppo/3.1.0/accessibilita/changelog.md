### Accessibilità e telefono (pacchetto A)

Dai rapporti di analisi automatica su due siti fatti con plumeCMS: gli stessi difetti in tutti e due, quindi del prodotto.
Valgono per tutti i temi; i siti aggiornati li prendono da soli, senza niente da fare a mano.

- **Campi obbligatori**: ogni campo con `required` prende `aria-required="true"`, accanto all'etichetta compare l'asterisco
  (contenuto generato che il lettore di schermo non legge: il campo è già annunciato come obbligatorio) e sopra il modulo la riga
  "I campi con * sono obbligatori". Vale per il Modulo, il Modulo a passi, la Richiesta di prenotazione e i moduli degli addon:
  il lavoro lo fa un passo unico sulla pagina finita (`includes/accessibile-html.php`).
- **Titoli in ordine**: nei widget con un titolo il livello di partenza è "Automatico (consigliato)": un titolo che salta dei
  livelli rispetto a quello prima esce con `aria-level` del livello giusto, senza cambiare tag né misura. Un livello scelto a mano
  resta com'è, come i titoli scritti nel Testo e negli articoli. Un titolo vuoto non esce più come titolo.
- **Menu e regioni con nomi diversi**: due menu, due moduli o due riquadri con lo stesso nome prendono un numero ("Principale 2").
  Il widget Menu senza nome usa il nome del menu.
- **Caroselli**: le voci non sono più `li` con un ruolo che una voce di elenco non può avere; la traccia si raggiunge con la tastiera.
- **Contrasto**: Testo discreto di partenza un po' più scuro (`#768197`, era `#6f7a92`), anche in Aria e Bottega; il sito corregge da
  solo, quanto basta, i colori di testo di Stile del sito che non arrivano a 4,5 a 1 sugli sfondi, e Stile del sito dice quali
  (il valore salvato resta quello scelto). Le infografiche usano come testo e come pieno sotto il bianco una versione leggibile dei loro
  colori, anche con le tavolozze dei temi e con i colori liberi; il pulsante dell'Invito all'azione di partenza è rosso scuro; i link
  dei widget dentro il contenuto della pagina non diventano più ciano; i pulsanti di condivisione con i colori ufficiali chiari hanno il
  testo scuro; le parole del Testo che si rivela non ancora accese si leggono.
- **Telefono** (sotto 768 px): pulsanti, link del menu, briciole, paginazione, pallini dei caroselli e frecce alti almeno 44 px;
  "Vai al contenuto" nascosto finché non ci si arriva con la tastiera; testi di lettura, pulsanti, menu, piede e date a 16 px, occhielli
  a 14; nessuna pagina scorre di lato (buono regalo e zona servita si stringono).
- Pannello: Stile del sito > Colori ha l'avviso delle correzioni del contrasto; le tendine "Livello del titolo" hanno "Automatico
  (consigliato)".
