# Gruppo "locali": cosa serve al nucleo per l'unione

1. **Indirizzo che riceve le richieste.** Non c'è un aggancio del nucleo per un endpoint pubblico dei widget (gli addon usano
   l'evento `sito_percorso` o `api/<nome>.php` dei moduli). Ho messo il file `cms/api/locali.php` (due righe: carica
   `includes/locali-api.php` e chiama `wl_api_avvia()`). Fuori dall'elenco dei file del gruppo: il coordinatore lo tiene così o lo
   sposta su un aggancio del nucleo. Il `.htaccess` e gli esempi Nginx servono già `api/*.php`: niente da cambiare lì.
2. **Pagina del pannello.** Stesso discorso: `cms/admin/locali.php` (una riga, include `includes/locali-pannello.php`), fuori
   dall'elenco. La pagina funziona da sola (`require_admin()`, gettone CSRF, Post/Redirect/Get).
3. **Voce del menu del pannello.** Manca: la voce "Locali e prenotazioni" (url `locali.php`, solo amministratore, attiva su
   `locali.php`) va messa in `admin/includes/admin-header.php`, dove il nucleo decide i gruppi (proposta: nel gruppo "Newsletter e
   form", dopo "Invii dei form", perché le richieste stanno anche lì). Oggi alla pagina si arriva dal pulsante "Apri nel pannello"
   degli avvisi e dagli aiuti dei campi dei widget, che la nominano.
4. **Lista dei gruppi nuovi** (`includes/editor-controlli.php:64`): il file `editor-widget-locali.php` c'è già, carica lui il `-b`.
5. **Cose facili e WhatsApp.** Il controllo delle "cose facili" (un modo per scriverti) non sa del widget `whatsapp_fisso`: se il
   nucleo cerca il widget WhatsApp di sempre nelle pagine, va aggiunto anche questo id.
6. **Prove.** Il gruppo 93 è già agganciato in `tools/sicurezza-prova.js`. `prove/LEGGIMI.md` va aggiornato con le righe di
   `leggimi-prove.md`.
7. **Manuali, CHANGELOG, VERSIONE, sito di plumeCMS**: i testi sono in `uso.md`, `changelog.md`, `novita.txt`,
   `funzionalita.txt` di questa cartella; il capitolo del manuale tecnico in `tecnico.md`.

Nessuna tabella o funzione di altri addon è stata cambiata: dell'addon Eventi uso solo `evi_eventi`, `evi_evento`, `evi_liberi`,
`evi_aperte`, `evi_iscrivi`, `evi_url_evento`; dell'addon Prenotazioni `pren_servizio`, `pren_giorni`; della newsletter
`newsletter_richiesta`, `nl_consenso_registra`, `newsletter_storia_scrivi`; del motore dei form `moduli_*`.
