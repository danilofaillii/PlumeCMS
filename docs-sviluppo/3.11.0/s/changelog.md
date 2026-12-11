- **Impostazioni > Database (sola lettura)** (richiesta di Danilo): l'amministratore guarda i dati del sito con una query SQL che legge
  (SELECT, SHOW, DESCRIBE, EXPLAIN, WITH). Password da confermare ogni 15 minuti; query controllata prima di partire e poi eseguita in una
  transazione di sola lettura per al massimo 5 secondi; 500 righe e 300 caratteri per cella; password, token, chiavi e codici segreti
  mostrati come `••••`, anche nel CSV; un clic su una tabella per vederne le prime 50 righe; CSV con punto e virgola; le ultime 10 query;
  ogni query, anche rifiutata, nel registro di Sicurezza. `includes/sql-lettura.php`, `admin/sql-lettura.php`, manuale sicurezza
  capitolo 60, tecnico 98, `prove/prova-3110-s.js`, gruppo 112 degli attacchi.
