### prova-300-vendere.js (3.0.0, i widget per vendere)

```
node prove/prova-300-vendere.js <base> <cartella del CMS> <porta smtp> [utente] [password]
# es. node prove/prova-300-vendere.js http://127.0.0.1:9825 /percorso/sito 9827
#     node prove/prova-300-vendere.js http://127.0.0.1:9824/test /percorso/sito/test 9826   (in cartella)
```

Prepara da sé il sito con `prove/vendere300-cli.php` (Vetrina accesa con tre prodotti, uno con le taglie e una esaurita; il file
riservato "guida-prova" in Download; Statistiche accese; le pagine `/v-preventivo/`, `/v-prezzi/`, `/v-config/`, `/v-calc/`,
`/v-calc-esempi/`, `/v-trova/`, `/v-buono/`, `/v-insieme/`, `/v-config-vetrina/`, `/v-scarica/`, `/v-paypal/`, `/v-editor/`,
`/v-tutti/`), accende il server di posta finto (`prove/smtp-finto.py`) sulla porta data e lo mette in Impostazioni, Configurazione
email (resta lì: va su un sito di prova). Lascia sul sito il redattore `vv_prova_red` e qualche invio e buono di prova.

Controlla: tutte le pagine a 1280 e 390 px (200, widget, niente scorrimento di lato), foglio e script solo dove servono; tema chiaro
(Aria) e scuro (Cosmo) in anteprima con il contrasto almeno 4,5; preventivo tutto da tastiera con l'invio vero, il totale rifatto dal
server uguale a quello visto e l'avviso; prezzi annuali da tastiera e i dati per Google; configuratore (invio con il prezzo del server,
dati per Google) e dalla Vetrina (variante esaurita non sceglibile, carrello); calcolatore (15 calcoli: browser e motore PHP danno lo
stesso risultato); Trova (un risultato, il fuoco, il conteggio); buono (richiesta, pannello, email con il link nella cartella giusta,
pagina da stampare con il messaggio in testo e noindex, firma sbagliata 404, uso in due volte, buono finito); Scarica (doppia
conferma con un indirizzo nuovo a ogni giro, poi il file); Spesso scelti insieme (totale, tastiera, carrello); pulsante di pagamento
(link e form con i campi e il target giusti senza mandare niente a PayPal, CSP con `form-action`, tastiera, 44 px); editor (widget dalla
tavolozza, esempio nella tela, titolo cambiato, pagamento senza conto con l'avviso solo nella tela, pubblicato); redattore che non
cambia conto e link; nessun errore fatale nel log. Risultati della 3.0.0: 74/74 in radice, in cartella e sul sito col kit dallo zip.

Con `SCHERMATE=<cartella>` scrive prima le 13 schermate del manuale d'uso (`300-vendere-*.jpg`, JPEG 55, larghe 1280): si lancia su un
sito col kit Attività appena installato, con `SCHERMATE=cms/docs/immagini/manuale-uso` (75 controlli).

### attacchi-300-vendere.js (gruppo 91 di tools/sicurezza-prova.js)

Lo lancia `tools/sicurezza-prova.js` con `CMS_DIR`. Prepara le pagine da sé (stessi comandi di `vendere300-cli.php`), lascia le pagine
`/va-*/` e qualche buono. Gli invii li manda come un visitatore senza JavaScript, con la domanda di controllo risolta. 31 controlli:
configurazioni manomesse e scadute, risposte inventate, totale finto nel ritorno, prezzo mandato a mano, Origin e Sec-Fetch-Site di un
altro sito, ritorno verso un altro sito, metodi e azioni strani (405/404), 24 formule cattive, formula con codice nella pagina, buoni
(importi storti, HTML nei nomi, link inventati, uso contemporaneo, buono finito, senza gettone, redattore, Origin), Spesso scelti
insieme con prodotti fuori dalla configurazione, Scarica con un altro file o un'email con intestazioni, conteggi del Trova senza firma,
pulsante di pagamento con link, importi e conti storti, redattore che prova a cambiare conto e link.
