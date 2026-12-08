# Manuale d'uso, volume sicurezza, capitolo 43 (Hubble): le sezioni nuove della 3.4.0

Al posto di "Il Riepilogo: la prima pagina quando entri" e "Trovare i siti: i filtri della sezione Siti" (le due sezioni di prima, fino a
"### Aggiornare più siti insieme" escluso). Dove il resto del capitolo dice **Riepilogo** si legge **Insieme**, dove dice **Siti** nella
barra si legge **Sito**, dove dice "il dettaglio del sito" si legge "la scheda del sito". "Aggiorna ora" e "Chiedi il rapporto adesso"
stanno ora nella scheda, in fondo, sotto **Comandi diretti**. Le schermate 43-riepilogo e 43-grafici sono sostituite da quelle qui sotto.

### I due modi della console: Insieme e Sito

Dalla 3.4.0 in alto nella console c'è un interruttore con due voci: **Insieme** e **Sito**.

- **Insieme** mostra tutti i tuoi siti in una pagina: quanti sono da sistemare, quali controlli vanno male, cosa fare per primo.
- **Sito** apre un sito alla volta: a sinistra l'elenco, a destra la sua scheda con i semafori, cosa fare e quello che è successo.

Accanto c'è **Cerca un sito o scrivi un comando...** (oppure i tasti **Ctrl** e **K**, sul Mac **Cmd** e **K**): lo trovi più sotto.

### Insieme: tutti i siti in una pagina

**Esempio.** Marco segue quattordici siti. Lunedì mattina entra nella console e legge: 12 siti, 4 da sistemare, 3 da guardare, 4 a
posto, 5 da aggiornare. Nella riga **Online** c'è un sito rosso: è il ristorante, ed è anche il primo di **Da fare adesso**.

![Hubble, Insieme: i numeri, i sei controlli, le tessere dei siti e Da fare adesso](immagini/manuale-uso/340-h-insieme.jpg)

1. **I numeri**: **Siti**, **Da sistemare** (almeno un semaforo rosso), **Da guardare** (almeno uno giallo), **A posto**, **Da
   aggiornare** e **Ultima versione ufficiale** di plumeCMS. Ogni riquadro è un link: porta all'elenco dei siti con quel filtro.
2. **I sei controlli**: Online, Certificato, Aggiornamenti, Sicurezza, Spazio, Motori. Per ognuno una barra con quanti siti sono da
   sistemare (rosso), da guardare (giallo) e a posto (verde), e i tre numeri scritti accanto. Premi una riga e vedi solo i siti con quel
   controllo rosso o giallo.
3. **I siti**: una tessera per sito con il nome, sei pallini e la versione. Prima i rossi, poi i gialli, poi i verdi. Premi una tessera
   e si apre la scheda del sito.
4. **Da fare adesso**: a destra, i siti da guardare per primi (giù, poi quelli da sistemare, poi i certificati in scadenza) e i
   promemoria arrivati. **Aggiorna a ...** c'è solo se il sito ha una versione nuova, e chiede sempre conferma.
5. **Andamento**: in fondo, chiuso. Premilo e trovi gli altri numeri (non raggiungibili, certificati entro 30 giorni, spazio, copie,
   domini) e i grafici di prima: lo stato dei siti, le versioni, online negli ultimi 30 giorni, i problemi per categoria, i certificati.

**I pallini** sono sempre nello stesso ordine: Online, Certificato, Aggiornamenti, Sicurezza, Spazio, Motori. Rosso vuol dire da
sistemare, giallo da guardare, verde a posto, tratteggiato non ancora noto (per esempio un sito che non dice ancora lo spazio). Passa con
il mouse su un pallino e leggi cosa dice; il lettore di schermo lo legge in parole.

I siti oltre i siti consentiti al tuo account non entrano nei numeri: una riga dice quanti sono e porta a **Chiedi più siti** (o **Chiedi il
rinnovo**).

### Sito: l'elenco e la scheda di un sito

![Hubble, Sito: l'elenco con i pallini a sinistra e la scheda del sito a destra, con un semaforo aperto](immagini/manuale-uso/340-h-sito.jpg)

1. Nella barra in alto premi **Sito**. A sinistra c'è l'elenco dei siti, con i sei pallini accanto al nome, dai rossi ai verdi.
2. In cima all'elenco scegli un filtro (**Tutti**, **Con un aggiornamento**, **Con problemi**, **Da sistemare**, **Da migliorare**, **Non
   raggiungibili**, **Da pulire**, **Senza copia da 14 giorni**) o scrivi una parte del nome in **Cerca per nome o indirizzo** e premi **Cerca**.
   Le etichette, le caselle e i pulsanti **Aggiorna i selezionati**, **Aggiorna tutti quelli da aggiornare**, **Pulisci i selezionati** e
   **Fai una copia dei selezionati** funzionano come prima.
3. Premi il nome di un sito: a destra si apre la sua scheda, senza ricaricare la pagina. In alto l'indirizzo, la versione di plumeCMS e il
   cliente che lo vede.
4. Sotto ci sono i **sei semafori grandi**, ognuno con una riga che dice come sta. Premi un semaforo rosso o giallo: sotto si apre **Cosa fare**,
   con il motivo, cosa fare e il pulsante pronto (per esempio **Aggiorna a 2.53.0**, **Pulisci**, **Fai la copia**, **Apri il sito**).
5. **Azioni**: **Aggiorna**, **Aggiorna comunque**, **Fai la copia**, **Pulisci** (chiedono sempre conferma), **Rapporto del mese** e
   **Aggiungi una nota**.
6. **Cronologia**: quello che è successo al sito, dal più recente (aggiornamenti, copie, email non partite, accessi da indirizzi nuovi, comandi,
   note e promemoria).
7. Più sotto, in **Tutti i dettagli del sito**, trovi le sezioni di sempre: aggiornamenti, sicurezza, spazio, copie, email, accessi, note,
   promemoria, etichette, finestra di manutenzione, **Comandi diretti** (**Aggiorna ora**, **Chiedi il rapporto adesso**), clienti, scollega.

Un sito oltre i siti consentiti al tuo account resta nell'elenco con il solo nome e l'indirizzo (che si apre da lì), senza pallini, con la riga
"Oltre i siti consentiti" e il pulsante **Chiedi il rinnovo**; nella sua scheda puoi solo scollegarlo.

**Al telefono** vedi prima l'elenco; premi un sito e la scheda prende tutta la pagina, con **Torna ai siti** in cima.

### I tasti della console

Con la tastiera vai più veloce (i tasti non fanno niente mentre scrivi in un campo):

- **J** il sito dopo nell'elenco, **K** quello prima;
- da **1** a **6** apre il semaforo con quel numero (il numero è scritto nell'angolo del semaforo);
- **G** passa da Insieme a Sito e viceversa;
- **/** porta alla ricerca dei siti;
- **Ctrl** e **K** (sul Mac **Cmd** e **K**) apre la barra dei comandi.

### La barra dei comandi

![Hubble, la barra dei comandi con "aggiorna studio"](immagini/manuale-uso/340-h-comandi.jpg)

1. Premi **Ctrl** e **K** (sul Mac **Cmd** e **K**), oppure **Cerca un sito o scrivi un comando...** in alto.
2. Scrivi il nome di un sito o un comando, per esempio **aggiorna studio**, **aggiorna tutti quelli da aggiornare**, **apri il pannello di
   ferramenta**, **rapporto di officina**.
3. Con le frecce scegli una riga, con **Invio** la fai partire. **Esc** chiude.
4. I comandi che cambiano un sito (gli aggiornamenti) chiedono sempre conferma, come i pulsanti.

Nella barra ci sono solo i tuoi siti. Il cliente in sola lettura la usa per aprire i siti che segue, senza comandi.

### Checklist

- [ ] Entrando arrivo a **Insieme** e i numeri tornano con quello che so dei miei siti.
- [ ] Premendo la riga di un controllo vedo solo i siti con quel controllo rosso o giallo.
- [ ] Premendo una tessera si apre la scheda del sito.
- [ ] In **Sito**, premendo un semaforo rosso o giallo si apre **Cosa fare** con il pulsante giusto.
- [ ] Ogni aggiornamento, dalla scheda, dall'elenco o dalla barra dei comandi, mi ha chiesto conferma.
- [ ] Al telefono vedo prima l'elenco e poi la scheda con **Torna ai siti**.
