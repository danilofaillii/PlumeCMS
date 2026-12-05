# I widget per vendere

Nell'editor c'è un gruppo nuovo di widget, **Vendere**: nove widget che aiutano chi visita il sito a scegliere, a chiedere un
prezzo, a regalare, a scaricare una guida o a pagare. Ognuno arriva con un esempio già scritto: lo metti nella pagina, cambi i testi
e i prezzi, e pubblichi.

Le richieste che arrivano da questi widget le trovi dove trovi quelle dei form: **Newsletter e form > Invii dei form**, e ti arriva
l'email di avviso come per ogni form (all'indirizzo scritto in Impostazioni, Configurazione email).

## Mettere un widget nella pagina

![La tavolozza dei widget con la ricerca e il gruppo Vendere](immagini/manuale-uso/300-vendere-editor.jpg)

1. Apri la pagina nell'editor (Pagine, poi il nome della pagina).
2. A sinistra, nella scheda **Widget**, scrivi nella ricerca il nome del widget, per esempio "preventivo" (passo 1 nella schermata).
3. Fai clic sul widget (passo 2): entra nella pagina sotto l'elemento selezionato e si apre la scheda **Modifica** con i suoi campi.
4. Cambia i testi e i prezzi in **Contenuto**; colori, caratteri e spazi in **Stile**; margini e visibilità in **Avanzate**.
5. Premi **Pubblica** in alto a destra.

Nella tela (la pagina a destra) il widget si vede come sul sito, ma i pulsanti non mandano niente: le prove falle sul sito.

## Preventivo veloce

Chi visita risponde a poche domande, una alla volta, e vede subito un **prezzo indicativo**; poi lascia nome ed email e ti arriva la
richiesta con le risposte e il prezzo.

![Il preventivo sul sito: le risposte, il prezzo indicativo, Avanti](immagini/manuale-uso/300-vendere-preventivo.jpg)

Esempio: un imbianchino, "Quanto costa imbiancare casa?". Per ogni domanda scegli il tipo di risposta:
- **una sola scelta** (Appartamento, Ufficio, Negozio) o **più scelte** (Stucco, Pittura lavabile, Soffitti);
- **un numero** (i metri quadri), con il più piccolo e il più grande;
- **sì o no** (Spostiamo noi i mobili?).

Come si scrivono i prezzi delle risposte (una per riga, "Testo | prezzo"):
- `Pittura lavabile | 80`: aggiunge 80 euro;
- `Stucco e rasatura | 150-250`: aggiunge da 150 a 250 euro (il prezzo esce come "da ... a ...");
- `Ufficio | x1,2`: moltiplica tutto per 1,2 (il 20% in più);
- per un numero, il prezzo è "per unità": `6-8` con 50 metri quadri dà da 300 a 400 euro.

1. Sul sito, chi visita sceglie una risposta (passo 1): il prezzo indicativo si aggiorna (passo 2).
2. Preme **Avanti** (passo 3), anche con il tasto Invio, fino all'ultimo passo, dove scrive nome ed email.
3. Spunta la privacy e "Sono una persona", poi **Ricevi il preventivo**.
4. A te arriva l'avviso; la richiesta è in Invii dei form, sotto "Preventivi veloci", con le risposte e il prezzo.

Il prezzo lo calcola sempre il sito: anche se qualcuno prova a cambiarlo nella pagina, nella richiesta trovi quello giusto.

## Prezzi mensili e annuali

Le carte dei prezzi, come la Tabella prezzi, con l'interruttore **Mensile / Annuale**: chi visita vede quanto risparmia pagando
l'anno. Per ogni piano scrivi il prezzo al mese pagando ogni mese e il prezzo al mese pagando l'anno; la frase "risparmi il 20%" la
calcola il sito (o la scrivi tu).

![Le carte con l'interruttore Mensile e Annuale](immagini/manuale-uso/300-vendere-prezzi.jpg)

1. Sul sito si preme **Annuale** (passo 1): i prezzi delle carte cambiano.
2. Il pulsante di ogni carta porta dove vuoi tu (per esempio la pagina Contatti, con "Scegli dal sito").

## Configuratore

Chi visita compone il prodotto (legno, misura, finitura...) e vede il prezzo che cambia. Ogni opzione ha il suo **sovrapprezzo**
(0, 50, anche -20), una foto se vuoi, e può essere "non disponibile".

![Il configuratore: le opzioni, il prezzo, Chiedi questa configurazione](immagini/manuale-uso/300-vendere-configuratore.jpg)

1. Chi visita sceglie le opzioni (passo 1): prezzo e riepilogo si aggiornano (passo 2).
2. Preme **Chiedi questa configurazione** (passo 3), scrive nome ed email e manda: la richiesta arriva in Invii dei form, sotto
   "Richieste di configurazione".

**Con la Vetrina accesa** puoi scegliere "Il prodotto: della Vetrina": il configuratore mostra le varianti vere del prodotto (con i
loro prezzi; quelle finite non si scelgono) e il pulsante diventa **Aggiungi al carrello**.

## Calcolatore

Un piccolo calcolo per chi visita: la rata, i metri di pavimento, quanto risparmia, quanta pasta per gli ospiti. Scegli un esempio
pronto in **Calcolo**, oppure "Calcolo libero" e scrivi tu campi e formula.

![Il calcolatore della rata](immagini/manuale-uso/300-vendere-calcolatore.jpg)

1. Chi visita cambia i numeri (passo 1): il risultato cambia subito (passo 2).
2. Nel calcolo libero, ogni campo ha un nome corto (per esempio `prezzo`, `quantita`) che usi nella formula.

Esempio di formula: `se(quantita >= 10; prezzo * quantita * 90%; prezzo * quantita)` fa lo sconto del 10% da dieci pezzi in su. Si
possono usare `+ - * / ^`, le percentuali (`90%`), `se(...; ...; ...)`, `min`, `max`, `arrotonda`, `arrotonda_su`, `arrotonda_giu`,
`abs`, `radice`. Se la formula ha un errore, nella tela lo leggi ("La formula non va: ...") e sul sito il calcolatore non esce.

## Trova il servizio giusto

Tre o quattro domande che portano chi visita al servizio (o al corso, o al prodotto) adatto a lui. Ogni risposta "vota" uno o più
risultati: `Meno stress | 2` vota il secondo risultato; `Con un istruttore tutto per me | 1, 3` vota il primo e il terzo.

![Trova il servizio: l'avanzamento e le risposte](immagini/manuale-uso/300-vendere-trova.jpg)

1. Chi visita risponde una domanda alla volta (passo 2), seguendo l'avanzamento (passo 1).
2. Alla fine vede il risultato con il suo pulsante (per esempio verso la pagina del corso), e può rifare il giro.

Con l'addon Statistiche acceso il sito conta quante volte esce ogni risultato, senza dati delle persone.

## Buono regalo

Chi visita sceglie l'importo, scrive per chi è e un messaggio, e chiede il buono. **Il pagamento avviene fuori dal sito**
(bonifico, in negozio, come scrivi tu nel campo "Come si paga"): il sito non prende mai dati di carte.

![Il buono regalo sul sito: importo, messaggio, anteprima](immagini/manuale-uso/300-vendere-buono.jpg)

1. Chi visita sceglie l'importo (passo 1) o ne scrive un altro (fra il minimo e il massimo che decidi tu).
2. Scrive il messaggio (passo 2): la carta a sinistra mostra subito come sarà il buono (passo 3).
3. Scrive la sua email e preme **Richiedi il buono**. A te arriva l'avviso.

Poi, nel pannello, **Newsletter e form > Buoni regalo**:

![Buoni regalo nel pannello](immagini/manuale-uso/300-vendere-buoni-pannello.jpg)

1. Nella scheda **Da pagare** (passo 1) trovi le richieste.
2. Quando ricevi il pagamento, premi **Segna pagato e genera** (passo 2) e conferma: il sito crea il codice (per esempio
   BR-7KQ2-M9XA) e manda a chi l'ha comprato l'email con il link al buono, da stampare o da inoltrare.
3. Chi apre il link vede il buono e può stamparlo con **Stampa il buono** (passo 3).
4. Quando il cliente ti dà il buono, in **Usa un buono** (passo 4) scrivi il codice e quanto scalare (per esempio 25), oppure spunta
   "Tutto quello che resta". Un buono si può usare in più volte: il resto rimane sul buono.

![La pagina del buono da stampare](immagini/manuale-uso/300-vendere-buono-stampa.jpg)

Se il pagamento non arriva, **Annulla** toglie la richiesta. **Rimanda l'email** riscrive a chi ha comprato il buono.

## Spesso scelti insieme

Due, tre o quattro prodotti della Vetrina che stanno bene insieme, con la spunta e il totale. Serve l'addon Vetrina.

![Spesso scelti insieme](immagini/manuale-uso/300-vendere-insieme.jpg)

1. Nel widget scegli i prodotti (quelli con le varianti, come le taglie, non si possono mettere: si scelgono nella loro pagina).
2. Sul sito chi visita toglie o lascia la spunta (passo 1) e preme **Aggiungi tutti al carrello** (passo 2): va al carrello della
   Vetrina con i prodotti scelti.

## Scarica in cambio dell'email

Una guida, un listino o un catalogo in cambio dell'email: chi visita lascia l'indirizzo, conferma dall'email (doppia conferma) e
riceve il file. Il file è un **Download riservato** (Download, spunta "Riservato") e l'iscritto entra nella lista della newsletter che
scegli nel widget.

![Scarica in cambio dell'email](immagini/manuale-uso/300-vendere-scarica.jpg)

1. Carica il file in Download e segnalo come riservato.
2. Nel widget scegli il file e la lista.
3. Sul sito chi visita scrive l'email, spunta la privacy e preme il pulsante: gli arriva l'email di conferma; dopo il clic può
   scaricare il file. Chi è già iscritto riceve subito il link.

## Pulsante di pagamento

Un pulsante **Paga con PayPal** da mettere in qualsiasi pagina: una caparra, un corso, una donazione. Due modi:
- **Link PayPal.me**: il più semplice. Scrivi il tuo link PayPal.me (per esempio https://paypal.me/bottegarossi) e l'importo.
- **Pagamento PayPal classico (con il conto)**: scrivi l'email del tuo conto PayPal, cosa si paga, l'importo (o lascialo vuoto e
  chi paga lo scrive, con un minimo), la valuta, la quantità, la pagina dove torna chi ha pagato e quella se annulla.

![Il pulsante di pagamento sul sito](immagini/manuale-uso/300-vendere-pagamento.jpg)

1. Sul sito chi paga preme **Paga con PayPal** (passo 1), o scrive prima l'importo (passo 2): si apre il sito di PayPal in una
   scheda nuova e paga lì, anche con la carta.

![I campi del pagamento nell'editor](immagini/manuale-uso/300-vendere-editor-pagamento.jpg)

2. Nell'editor, nella sezione **Pagamento**: **Come si paga** (passo 1), il tuo conto (passo 2), l'importo (passo 3).

Da sapere:
- **Il sito non riceve la conferma del pagamento.** Te lo dice PayPal, con la sua email e nel tuo conto PayPal: controlla lì prima di
  consegnare.
- **Come creare il link PayPal.me**: entra in PayPal, cerca "PayPal.me" nel tuo profilo e scegli il nome (per esempio bottegarossi).
- **Dove trovi l'email del conto**: è quella con cui entri in PayPal. L'ID commerciante lo trovi in PayPal, Impostazioni del conto,
  Informazioni sull'attività.
- **Solo l'amministratore** cambia conto, link e importo: un redattore può cambiare i testi del pulsante, mai dove vanno i soldi.
- Senza conto, nella tela leggi "Scrivi il tuo conto PayPal" e sul sito il pulsante non esce.

## Checklist

- [ ] Il widget giusto è nella pagina, con i testi e i prezzi tuoi (non quelli dell'esempio).
- [ ] Ho pubblicato la pagina e l'ho aperta sul sito, anche dal telefono.
- [ ] In Impostazioni, Configurazione email, l'indirizzo degli avvisi è il mio: ho provato una richiesta e l'avviso è arrivato.
- [ ] Preventivo e configuratore: i prezzi indicativi sono giusti (ho provato due o tre risposte).
- [ ] Buono regalo: in "Come si paga" ho scritto come pagare (IBAN, in negozio); so dove trovare le richieste (Buoni regalo).
- [ ] Spesso scelti insieme e Configuratore della Vetrina: la Vetrina è accesa e i prodotti sono pubblicati.
- [ ] Scarica: il file è in Download come riservato, la lista è scelta, ho provato la doppia conferma con la mia email.
- [ ] Pulsante di pagamento: il link PayPal.me o l'email del conto sono i miei; ho provato il pulsante; so che la conferma arriva da
      PayPal, non dal sito.
