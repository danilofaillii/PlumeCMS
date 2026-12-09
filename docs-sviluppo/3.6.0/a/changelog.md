- **Vetrina: servizi e pacchetti digitali, aziende, carta e altri programmi** (addon 1.1.0, tutto facoltativo: un negozio che non
  le usa resta com'era).
  - **Codice prodotto** (SKU) facoltativo sul prodotto e su ogni variante, unico nel negozio (prodotti e varianti insieme): un
    doppione non si salva e il pannello dice quale prodotto lo usa. Il codice va nelle righe dell'ordine, nell'email al negozio,
    nell'esportazione e nei webhook.
  - **Senza consegna (digitale o servizio)**: un carrello di soli prodotti così non chiede consegna né indirizzo, non ha spese di
    spedizione e non offre il pagamento alla consegna. Un carrello misto resta come prima.
  - **Privato o Azienda** nella richiesta d'ordine (Impostazioni del negozio > Fattura alle aziende, spenta di partenza): ragione
    sociale, partita IVA con la cifra di controllo (prefisso IT facoltativo, aziende di altri paesi con le due lettere), codice
    fiscale, codice destinatario SDI o PEC, sede. Nella scheda dell'ordine (campi da copiare), nell'email al negozio e nel CSV.
  - **Esporta in CSV** in Vetrina > Ordini: una riga per prodotto, con i filtri scelti; niente formule nelle celle.
  - **Webhook sugli ordini**: fino a cinque indirizzi https, segreto per indirizzo mostrato una volta e rigenerabile, eventi a
    scelta (di partenza Pagato e Annullato), Manda una prova. Invio firmato con la coda e i tentativi delle integrazioni: lo
    stesso evento ha sempre lo stesso identificativo.
  - **Innesco "Paga un ordine del negozio"** nelle automazioni, per qualunque ordine, per un prodotto o per il codice di una
    variante. Una volta sola per ordine, mai per un ordine annullato prima del pagamento; entra solo un contatto già iscritto.
  - **Carta con Stripe Checkout**: chiavi cifrate nelle Impostazioni del negozio, sessione creata dal server, l'ordine diventa
    Pagato da solo alla conferma firmata di Stripe (una volta sola anche se Stripe la rimanda), un rimborso intero lo annulla,
    un pagamento abbandonato lo lascia Nuovo con "Paga con la carta" per riprovare.
  - Nucleo: gli inneschi degli addon con un id accettano id grandi e col segno meno (`nl_inneschi_validi()`).
