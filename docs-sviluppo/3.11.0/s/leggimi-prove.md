- `prova-3110-s.js <base> <cartella del CMS> [utente] [password]`: Impostazioni > Database (sola lettura) nel browser, 47 controlli
  (menu, password, tabelle, maschere, errori, rifiuti, 500 righe, 300 caratteri, CSV, recenti, registro, telefono, Chiudi adesso,
  senza JavaScript, redattore 403). Crea e poi toglie il redattore `red3110s`. Va lanciata prima degli attacchi del gruppo 112
  (che chiudono la pagina con 5 password sbagliate) o dopo aver svuotato `<prefisso>sicurezza_tentativi`.
- `attacchi-3110-s.js`: gruppo 112 (agganciato a `tools/sicurezza-prova.js`); da solo con
  `node prove/attacchi-3110-s.js <base> <cartella del CMS> <utente> <password>`. Crea la tabella sentinella `<prefisso>sql_sentinella`.
  Dopo, svuotare `<prefisso>sicurezza_tentativi`.
