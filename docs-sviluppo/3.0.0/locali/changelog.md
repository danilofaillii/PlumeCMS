### Widget per i locali e le attività sul territorio (gruppo "Locali e prenotazioni")

- **Dieci widget nuovi** nel gruppo "Locali e prenotazioni" della tavolozza: Pulsante WhatsApp fisso, Orario settimanale dei corsi,
  Calendario degli eventi, Arriviamo da te?, Zona servita, Calendario disponibilità, Piantina della sala, Lista d'attesa, Posti
  rimasti, Biglietto da visita digitale.
- **Pulsante WhatsApp fisso**: nell'angolo, con il messaggio già scritto, un fumetto dopo qualche secondo (mai con "riduci il
  movimento"), il numero e gli orari dalla sede; fuori orario dice quando rispondete o si nasconde.
- **Orario dei corsi**: griglia per giorni al computer, elenco al telefono, filtri per corso, insegnante e livello (anche senza
  JavaScript), "Stampa l'orario" su un foglio A4.
- **Calendario degli eventi**: il mese con gli eventi dell'addon Eventi o scritti nel widget, il giorno toccato mostra i suoi
  eventi, "Aggiungi al calendario" con un file .ics; dati per Google per gli eventi scritti nel widget.
- **Arriviamo da te?**: la persona scrive il CAP o il comune e sa subito se ci arrivate (sì, forse, no), con il costo della zona e
  il passo dopo; con le Statistiche accese, in Locali e prenotazioni > CAP chiesti i posti che chiedono e non servite.
- **Zona servita**: il cerchio della zona disegnato, i comuni in elenco, la mappa vera solo se la persona la chiede.
- **Calendario disponibilità**: i giorni liberi, occupati e su richiesta (dal pannello o dall'addon Prenotazioni), arrivo e
  partenza con due tocchi e la richiesta "Chiedi queste date".
- **Piantina della sala**: la sala disegnata nel pannello, la persona sceglie giorno, turno e un tavolo libero; due persone sullo
  stesso tavolo nello stesso istante: ne passa una sola.
- **Lista d'attesa**: per un evento pieno o per qualunque cosa; quando si libera un posto il primo riceve da solo un link che vale
  qualche ora, poi il posto passa al secondo. Chi entra in lista finisce nei contatti senza essere iscritto alla newsletter.
- **Posti rimasti**: i posti veri dell'evento, mai numeri finti.
- **Biglietto da visita digitale**: foto, contatti, "Salva il contatto" (.vcf) e il codice QR della pagina.
- **Pannello Locali e prenotazioni** (solo amministratore): Richieste (conferma o rifiuta), Disponibilità, Piantine, Liste
  d'attesa, CAP chiesti. Le richieste arrivano anche per email e stanno in Invii dei form.
- Prove: `prove/prova-300-locali.js` (99 controlli, radice e cartella), gruppo 93 degli attacchi (`prove/attacchi-300-locali.js`,
  81).
