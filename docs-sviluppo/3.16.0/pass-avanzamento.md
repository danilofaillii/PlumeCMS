# 3.16.0, agente pass: avanzamento

Iniziato: 21 dicembre 2026, 21:06. Ultimo aggiornamento: 21/12/2026 21:27.

## Fatto
- Motore `cms/includes/passkey.php` (CBOR, COSE, ES256 e RS256, controlli), accesso del pannello e dell'area CRM,
  Il mio accesso (pannello e area), Utenti, invito dopo la password, registro.
- `prove/prova-3160-pass.js` con l'autenticatore virtuale di Chromium e `prove/passkey-finto.js`.

- Gruppo 117 degli attacchi (39 controlli), capitolo 63 del manuale sicurezza (testo), tecnico 106 e changelog in questa cartella.
- Prove: install 38/38 radice e cartella, pass 63/64 radice e cartella (KO della prova, maiuscole), 64/64 sito aggiornato,
  aggiornamento 3.15.1 -> prova 13/13 con 15 pagine identiche (sito senza kit).

## In corso
- Sito aggiornato col kit, attacchi completi, schermate, ux pannello.
