# Per il CHANGELOG (3.16.0), parte "pass"

### Entrare con l'impronta o il volto

Nel pannello e nell'area dei commerciali del CRM si entra anche senza nome utente e password: con l'impronta, il volto o il PIN del
telefono o del computer (il sistema che sui telefoni si chiama passkey).

- **Il mio accesso** ha il riquadro "Entra con l'impronta o il volto": Aggiungi questo dispositivo (con un nome, per esempio "Telefono di
  Marco", e la password per conferma), l'elenco con la data e l'ultimo accesso, Rinomina e Togli. Lo stesso riquadro c'è in Il mio accesso
  dell'area dei commerciali.
- **La pagina di accesso** ha il pulsante "Entra con l'impronta o il volto" sotto il modulo di sempre, che resta. Compare solo quando nel
  sito c'è almeno un dispositivo registrato e il sito si apre in https dal suo indirizzo: chi aggiorna e non la usa vede le pagine di prima.
- **Vale come secondo fattore**: con l'impronta il codice dell'app non serve. Le regole sono quelle della password: indirizzi consentiti,
  blocco dopo troppi tentativi, avvisi, registro (l'accesso compare "con impronta o volto" e il nome del dispositivo).
- **Dopo l'accesso con la password** un invito discreto: "Vuoi entrare con l'impronta la prossima volta?", solo dai dispositivi che
  hanno impronta, volto o PIN; "No, grazie" non lo ripropone.
- **Utenti**: la colonna "Impronta o volto" con quanti dispositivi ha ognuno e "togli" per chi ha perso il telefono.
- **Sicurezza**: ogni richiesta vale una volta e per 2 minuti, solo dall'indirizzo del sito e solo per quel dominio; il telefono deve
  chiedere davvero impronta, volto o PIN; un dispositivo copiato (il contatore delle firme che torna indietro) è rifiutato e segnalato.
  Tutto scritto in casa, senza librerie esterne.
- Manuale sicurezza, capitolo 63 "Entrare con l'impronta o il volto"; manuale tecnico 106; prove `prove/prova-3160-pass.js` e gruppo 117
  degli attacchi.

# Per le novità del sito (NOVITA, una riga)

Entri con l'impronta o il volto: nel pannello e nell'area dei commerciali, senza password, anche come secondo fattore.
