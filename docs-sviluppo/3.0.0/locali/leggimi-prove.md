### 3.0.0, gruppo "locali"

- `prova-300-locali.js` (99 controlli): i dieci widget nel browser come amministratore e come visitatore. Editor (tavolozza, un
  clic, tela, Pubblica), la pagina con tutti e dieci al computer e al telefono in tema chiaro e scuro (niente scorrimento di lato,
  dati per Google senza @id doppi), WhatsApp (link, fumetto, crocetta, "riduci il movimento"), Orario (filtri con e senza
  JavaScript, stampa), Calendario degli eventi (addon Eventi, giorno, .ics, evento scritto a mano con il nodo Event), Arriviamo da
  te? (sì, forse, no, Invio da tastiera, HTML come testo, CAP chiesti nel pannello con le Statistiche), Zona servita (mappa solo al
  clic), Calendario disponibilità (giorni dal pannello, tocchi e tastiera, richiesta vera con l'avviso per email, date occupate,
  conferma), Piantina (pannello con trascinamento, tavolo da tastiera, tavolo già chiesto da chi aveva la pagina aperta, persone
  oltre i posti, rifiuto che libera il tavolo), Lista d'attesa con un evento pieno (email, già in lista, posto liberato offerto da
  solo alla visita, preso con l'iscrizione dell'addon, link usato due volte, offerta scaduta), lista libera con "Avvisa il primo",
  Posti rimasti, Biglietto (.vcf, QR), addon Eventi e Prenotazioni spenti e accesi, il redattore fuori dal pannello.
  Prima: `python3 -I prove/smtp-finto.py <porta> <cartella posta> &`.
  Uso: `node prove/prova-300-locali.js <base> <cartella del CMS> <porta smtp> <cartella posta>` su un sito appena installato
  (utente prova). Con `SCHERMATE=<cartella>` scrive le schermate `300-locali-*.jpg` del manuale d'uso (su un sito col kit Attività).
  Aiuti da riga di comando in `locali300-cli.php` (pagine di prova, eventi, piantine, giorni, liste, offerte, servizio delle
  Prenotazioni, redattore, pulizia). La prova cambia la posta in Impostazioni (server finto) e lascia spenti Eventi, Prenotazioni e
  Statistiche.
- `attacchi-300-locali.js`: gruppo 93 di `tools/sicurezza-prova.js` (81 attacchi): CAP con codice, date impossibili, configurazione
  firmata cambiata, tavoli già presi e cinque richieste nello stesso istante, richieste da altri siti, pagina di ritorno verso fuori,
  liste riempite dai robot (esca, captcha, limite, 500 persone), vCard con a capo nei campi, .ics di eventi in bozza, link del posto
  liberato usati due volte o scaduti, il redattore sulle pagine e sulle azioni del pannello, gettone CSRF, HTML nelle note e nei
  nomi delle piantine.
