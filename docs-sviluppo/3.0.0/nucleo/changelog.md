- **L'editor sa fare di più, per ogni widget e ogni sezione** (gruppo nucleo). Una pagina che non usa niente di questo esce identica
  al byte: provato aggiornando un sito 2.72.0 col kit Attività (HTML di tutte le pagine della sitemap uguale, 20 foto uguali tranne la
  ricerca al telefono a 1 livello).
  - **Quando si vede** (Avanzate di sezioni, colonne e widget): giorni della settimana, dalle ore alle ore (anche a cavallo della
    mezzanotte), dal giorno al giorno, membri entrati o no nell'Area riservata, chi arriva da una campagna (`utm_campaign`,
    `utm_source`), chi arriva da un sito. Sul sito un elemento che non si vede non è nell'HTML; nella tela si vede sempre, con
    un'etichetta viola. Le pagine con giorni e ore scadono nelle pagine pronte al prossimo cambio; quelle con campagna e provenienza
    non ci vanno.
  - **Testi diversi per chi arriva** in Titolo, Testo, Pulsanti e Invito all'azione: fino a dieci voci per campagna, sorgente,
    provenienza, prima visita o ritorno. Prima visita e ritorno solo con il consenso ai cookie, scambiati nel browser
    (`sito/assets/nucleo-visita.js`), così la pagina resta uguale per tutti.
  - **Inserisci un dato del sito**: il pulsante "{ }" accanto ai campi di testo e ai link mette `{{dato:telefono}}`, l'email,
    l'indirizzo, gli orari di oggi, il nome del sito, i dati di una sede o il prezzo di un prodotto della Vetrina. Si aggiorna da solo
    quando cambi il dato; un telefono o un'email in un link diventano un link per chiamare o scrivere.
  - **Sezioni globali**: Salva come sezione globale (Avanzate di una sezione), inserimento dal pannello Sezioni dell'editor, Modifica,
    Stacca, ed Editor > Sezioni globali con dove è usata, Rinomina, Stacca da tutte le pagine, Elimina. Un modello di tipo `globale`.
  - **Disegni delle schede** (Editor > Disegni delle schede, modello di tipo `scheda`): la scheda di articoli, prodotti ed eventi
    disegnata con l'editor e usata in Ultimi articoli, Griglia di articoli, Prodotti della Vetrina e Iscrizione agli eventi; campo vuoto =
    come prima. Aggancio per gli addon `nucleo_schede_registra()`.
  - **Prova A/B di una sezione** (solo amministratore): Crea la variante B, metà dei visitatori vede ognuna, si contano visite, moduli e,
    con le Statistiche, chiamate, email e WhatsApp; Editor > Prove A/B con il verdetto prudente (100 visite per variante e 20 contatti
    prima di dire qualcosa, poi prova z) e Tieni la A o la B. Niente cookie: impronta del giorno con un sale che cambia ogni giorno,
    nessun IP salvato, impronte cancellate il giorno dopo. Tabelle `wn_ab_prove`, `wn_ab_conti`, `wn_ab_totali`.
  - **Scrivi con l'AI** (Editor > Scrivi con l'AI, spento di partenza): accanto ai campi di testo scrive un testo nuovo o riscrive la
    parte scelta, nel tono del profilo di stile se c'è. Due formati di servizio, chiave cifrata e mai mostrata, solo https, limite di
    richieste all'ora per persona (tabella `wn_ai_uso`); la proposta si usa o si scarta, niente si salva da solo. **Provato solo con un
    servizio finto**, non con un servizio vero.
  - Agganci piccoli fuori dall'editor: `includes/moduli.php` (un modulo mandato conta per le prove A/B) e
    `addon/statistiche/includes/clic.php` (un clic sui contatti conta per le prove A/B), tutti e due dentro `try` e senza query se non
    ci sono prove aperte.
  - Prove: `prove/prova-300-nucleo.js` 100/100 in radice e in cartella, `prove/attacchi-300-nucleo.js` 54/54 (gruppo 90 degli attacchi),
    installazione 38/38 in radice e in cartella, aggiornamento da 2.72.0 13/13.
