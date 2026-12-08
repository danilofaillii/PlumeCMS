- **La dashboard la scegli tu** (richiesta di Danilo): ogni riquadro, Primi passi e i riquadri degli addon compresi, ha la croce
  "Togli dalla dashboard"; **Personalizza la dashboard** apre una finestra con tutti i riquadri, accesi e no, con Aggiungi, Togli
  e Torna come prima. La scelta è per utente (impostazione `dashboard_riquadri_<id>`), si salva con un modulo e il gettone e
  funziona anche senza JavaScript. Nove riquadri nuovi da aggiungere: Scorciatoie, Ultimi contenuti modificati, Bozze da finire,
  Messaggi dei form recenti, Iscritti alla newsletter (otto settimane), Visite di oggi (con le Statistiche), Spazio usato,
  Prossimi cambi del palinsesto, Link rotti. Gli avvisi non si tolgono; il redattore vede solo quello che può aprire; un sito che si
  aggiorna e non tocca niente vede la dashboard di prima. File: `admin/index.php`, `admin/includes/dashboard-riquadri.php`,
  `admin/includes/dashboard-nuovi.php`.
- **I manuali dalla barra in alto** (richiesta di Danilo): il pulsante **Manuali** in ogni pagina del pannello apre l'elenco dei sei
  PDF (generale, widget, marketing, CRM, sicurezza, temi) dal sito ufficiale, in una scheda nuova; tastiera (frecce, Esc), clic
  fuori, telefono. Informazioni usa lo stesso elenco. File: `admin/includes/admin-header.php`, `admin/includes/manuali.php`,
  `admin/assets/pannello.js`, `admin/assets/css/admin.css`, `admin/informazioni.php`.
- Prove: `prove/prova-340-dashboard.js`, `prove/attacchi-340-d.js` (con `prove/dashboard340-cli.php`).
