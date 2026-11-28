# Collegamento plumeCMS → CRM Ads Evolution: specifiche per il lato CRM

Versione 1, 27 novembre 2026. Da consegnare al Claude Code del CRM (repository `danilofaillii/Ads_evolution`,
ramo `claude/contact-management-webapp-kNDbM`, v4.78.1).

## 1. Cosa deve succedere

Ogni volta che sul sito plumeCMS un visitatore compila un form (contatti, richiesta di prenotazione, iscrizione
alla newsletter, test, iscrizione a un evento, prenotazione, download), plumeCMS manda i dati al CRM. Il CRM:

- crea il contatto se non c'è, oppure lo ritrova se c'è già (stessa email nella stessa azienda);
- registra **sempre** un'attività sul contatto: "Ha compilato il form X sul sito Y";
- mette i campi del form nei campi del CRM: quelli che il CRM ha già vanno nelle colonne native, quelli che non ha
  diventano **campi personalizzati con il nome del campo del form** (vedi l'esempio al punto 5);
- assegna il contatto all'amministratore scelto nelle impostazioni (poi lui decide, o in futuro un round robin).

Più siti plumeCMS possono mandare alla stessa azienda del CRM con lo stesso indirizzo: il sito di provenienza viaggia
nei dati e finisce nella Fonte.

## 2. Impostazioni nel CRM (pagina Integrazioni > plumeCMS)

Sul modello di `api/zapier.php`, per azienda (`co_setting_get/set`), solo `super_admin` e `admin`:

| Chiave | Contenuto |
|---|---|
| `plumecms_webhook_token` | 48 caratteri esadecimali (`bin2hex(random_bytes(24))`), nell'indirizzo |
| `plumecms_segreto` | 64 caratteri esadecimali, per la firma (punto 4); mostrato con un pulsante "Copia" |
| `plumecms_attivo` | `1` o `0` (spento: risponde 200 con `esito: "spento"` e non scrive niente) |
| `plumecms_assegna_a` | id dell'utente a cui assegnare i contatti nuovi; vuoto = il primo `admin` dell'azienda (id più basso) |
| `plumecms_ultimo` / `plumecms_conteggio` | data dell'ultimo invio ricevuto, numero di invii |

Nella pagina: l'indirizzo completo `<indirizzo del CRM>/api/webhook_plumecms.php?token=...` (calcolato dalla richiesta, vedi punto 3) con "Copia", il segreto con "Copia",
"Rigenera" (cambia token e segreto, con conferma: i siti collegati vanno riconfigurati), la tendina "Assegna a", e
l'elenco degli ultimi 50 invii ricevuti (data, sito, form, email, esito).

## 3. L'indirizzo

`POST {indirizzo del CRM, calcolato}/api/webhook_plumecms.php?token={plumecms_webhook_token}`

**L'indirizzo si calcola da solo** (regola di Danilo, 28 novembre 2026: "deve essere creato direttamente dal sito, utilizzando la home
dove si trova; non preconfigurare il dominio, potrebbe cambiare"). La pagina Integrazioni > plumeCMS del CRM non usa un dominio scritto
in configurazione né `APP_URL`: costruisce l'indirizzo dalla richiesta con cui è aperta, cioè schema (`https` se `$_SERVER['HTTPS']` o
`X-Forwarded-Proto`), host (`$_SERVER['HTTP_HOST']`) e cartella dove gira il CRM, quella di `app.php` (da `dirname($_SERVER['SCRIPT_NAME'])`, come fa già il
manuale commerciale dalla v4.43.6; se l'indirizzo lo calcola un file dentro `api/`, si sale di una cartella, altrimenti esce `/api/api/`), più `/api/webhook_plumecms.php?token=...`. Se il CRM cambia dominio o cartella, l'indirizzo mostrato
cambia da solo; i siti già collegati vanno aggiornati incollando il nuovo indirizzo. Il ricevitore non controlla il dominio con cui è
chiamato: vale il token. Nel sito l'addon accetta qualsiasi indirizzo https pubblico.

Corpo JSON (`Content-Type: application/json; charset=utf-8`), al massimo 64 KB. Intestazioni:

| Intestazione | Valore |
|---|---|
| `X-Plume-Id` | identificativo unico dell'invio (32 caratteri esadecimali): lo stesso a ogni nuovo tentativo |
| `X-Plume-Tempo` | ora dell'invio, secondi Unix |
| `X-Plume-Firma` | `sha256=` + HMAC-SHA256 esadecimale di `X-Plume-Tempo + "." + corpo grezzo`, con chiave `plumecms_segreto` |
| `X-Plume-Prova` | `1` solo per il pulsante "Manda un contatto di prova" del sito |
| `User-Agent` | `plumeCMS/<versione>` |

## 4. Controlli, nell'ordine

1. Token: mancante o sconosciuto → **401**. Confronto con `hash_equals`, come in `webhook_zapier.php`.
2. `plumecms_attivo` = `0` → **200** `{"esito":"spento"}`.
3. Firma: ricalcolata sul corpo grezzo (`file_get_contents('php://input')`) e confrontata con `hash_equals`; sbagliata o
   mancante → **401**. `X-Plume-Tempo` più lontano di 300 secondi dall'ora del server → **401** (invio riciclato).
4. Corpo non JSON, oltre 64 KB, `versione` diversa da 1, email non valida e telefono vuoti insieme → **400**.
5. `privacy.accettata` diverso da `true` → **400** (il sito non manda mai senza consenso: è un controllo in più).
6. `X-Plume-Id` già ricevuto per questa azienda → **200** `{"esito":"gia_ricevuto","contact_id":N}` senza scrivere niente
   (il sito ritenta se la risposta si perde: non devono nascere doppioni). Tabella nuova `plumecms_ricevuti`
   (`company_id`, `invio_id` CHAR(32), `contact_id`, `esito`, `sito`, `form`, `email`, `ricevuto_il`), UNIQUE su
   (`company_id`, `invio_id`); è anche la fonte dell'elenco degli ultimi 50.
7. Con `X-Plume-Prova: 1`: tutti i controlli sopra, poi **200** `{"esito":"prova_ok"}` senza creare né toccare contatti
   (la riga in `plumecms_ricevuti` sì, con esito `prova`).
8. Al massimo 120 richieste al minuto per token, oltre → **429**.

## 5. I dati che arrivano

```json
{
  "versione": 1,
  "inviato_il": "2026-11-27T19:30:12+01:00",
  "sito":  { "nome": "Cucina Creativa", "url": "https://cucinacreativalatina.it" },
  "form":  { "tipo": "form", "id": 12, "nome": "Prenota una degustazione",
             "pagina": "https://cucinacreativalatina.it/degustazioni/" },
  "contatto": { "nome": "Maria", "cognome": "Rossi", "email": "maria.rossi@example.com",
                "telefono": "+39 333 1234567", "azienda": "" },
  "campi": [
    { "chiave": "quanti_coperti", "etichetta": "Quanti coperti?", "tipo": "numero", "valore": "4" },
    { "chiave": "data_preferita", "etichetta": "Data preferita",  "tipo": "data",   "valore": "2026-12-12" },
    { "chiave": "allergie",       "etichetta": "Allergie o intolleranze", "tipo": "testo_lungo", "valore": "Lattosio" },
    { "chiave": "messaggio",      "etichetta": "Messaggio", "tipo": "testo_lungo", "valore": "Vorrei il menu di Natale" }
  ],
  "privacy": { "accettata": true, "quando": "2026-11-27T19:30:10+01:00",
               "testo": "Ho letto l'informativa privacy e acconsento al trattamento dei dati." },
  "provenienza": { "utm_source": "facebook", "utm_medium": "cpc", "utm_campaign": "natale" }
}
```

- `form.tipo`: `form`, `prenotazione_richiesta`, `prenotazione`, `newsletter`, `test`, `evento`, `download`.
- `campi`: tutti i campi del form tranne nome, cognome, email, telefono, azienda (già in `contatto`) e la casella della
  privacy. Al massimo 50; `etichetta` al massimo 120 caratteri, `valore` al massimo 5000. `tipo`: `testo`, `testo_lungo`,
  `numero`, `data`, `email`, `telefono`, `scelta`, `caselle` (valori separati da ", "), `file` (indirizzo del file).
- `provenienza`: può mancare o essere vuoto.
- Stringhe in UTF-8. Se le colonne del CRM sono utf8 a 3 byte, i caratteri a 4 byte (emoji) vanno tolti o sostituiti
  prima di scrivere, altrimenti MySQL in modalità stretta rifiuta l'inserimento.

## 6. Dove vanno i dati

**Contatto** → colonne native: `nome` → `first_name`, `cognome` → `last_name` (se arriva solo il nome intero, si divide
come fa `webhook_zapier.php`), `email` → `email` (minuscola), `telefono` → `phone`, `azienda` → `company`.

**Campi del form**: per ogni elemento di `campi`, in quest'ordine:

1. se `chiave` o `etichetta` (minuscole, senza accenti) corrispondono a una colonna nativa, vanno lì:
   `ruolo` → `role`, `dipendenti` / `numero_dipendenti` → `employees`, `servizio` → `service`,
   `note` / `messaggio` / `richiesta` → `notes` (aggiunto in fondo, con data e nome del form);
2. altrimenti diventano un **campo personalizzato** dell'azienda (`contact_custom_fields`): `field_key` = `chiave`
   (già semplice: minuscole, numeri, trattino basso), `label` = `etichetta`, `field_type` dal `tipo`. Se il campo con
   quella `field_key` esiste già nell'azienda si usa quello (l'etichetta non si cambia); se non esiste si crea. Il valore
   va in `contact_custom_values` come oggi fa `ac_apply_field_mappings()`.

**Esempio.** Il form "Prenota una degustazione" dell'esempio sopra produce nel CRM:
- Maria Rossi, email e telefono nelle colonne native;
- tre campi personalizzati nuovi (se l'azienda non li ha già): "Quanti coperti?" = 4, "Data preferita" = 12/12/2026,
  "Allergie o intolleranze" = Lattosio;
- "Messaggio" in `notes`: `[27/11/2026, Prenota una degustazione] Vorrei il menu di Natale`.
Se domani un altro sito della stessa azienda manda un form con il campo "Quanti coperti?", il valore va nello stesso
campo personalizzato.

**Fonte** (`source`), solo per un contatto nuovo: `Sito: {sito.nome} - {form.nome}` (per esempio
`Sito: Cucina Creativa - Prenota una degustazione`). Con `provenienza.utm_source` presente, in fondo ` (facebook / cpc / natale)`.

**Consenso**: campo personalizzato `consenso_privacy`, etichetta "Consenso privacy", valore
`{privacy.quando} - {sito.url} - {privacy.testo}` (si aggiorna a ogni invio).

## 7. Contatto nuovo o già presente

Ricerca: stessa `email` nella stessa azienda; senza email, stesso `phone` (confronto sulle sole cifre).

**Nuovo**: `INSERT INTO contacts` con le colonne native, `source` come sopra, `entry_date` e `request_date` = oggi,
`created_by` = 0, `assigned_to` = `plumecms_assegna_a` (o il primo admin), `contact_status` vuoto (lo decide l'admin).
Esito `creato`.

**Già presente**: le colonne native si riempiono **solo se vuote** (mai sovrascrivere dati inseriti a mano, come in
`ac_apply_field_mappings()`); i campi personalizzati: si scrive il valore solo se quel campo è vuoto per il contatto,
tranne `consenso_privacy` che si aggiorna sempre; `notes` riceve sempre la riga in fondo; `source` e `assigned_to` non si
toccano. Esito `aggiornato`.

**In tutti e due i casi**, un'attività in `contact_activities`: `assigned_to` = l'assegnatario del contatto,
`due_date` = oggi, `completed_at` = adesso, `custom_action_type` = `Form dal sito`,
`custom_desc` = `Ha compilato «{form.nome}» su {sito.nome}`, `outcome` = l'elenco dei campi ricevuti, uno per riga
(`Etichetta: valore`), così il commerciale vede tutto nell'attività senza aprire i campi personalizzati.
Se esiste già la notifica di assegnazione (`includes/assignment_notify.php`), per un contatto nuovo va mandata come per
gli altri ingressi.

Tutto dentro una transazione: o il contatto, i campi e l'attività entrano insieme, o niente (risposta 500).

## 8. Risposte

Sempre JSON, `Content-Type: application/json`.

| Codice | Corpo | Il sito cosa fa |
|---|---|---|
| 200 | `{"esito":"creato","contact_id":123}` | segna inviato |
| 200 | `{"esito":"aggiornato","contact_id":123}` | segna inviato |
| 200 | `{"esito":"gia_ricevuto","contact_id":123}` | segna inviato |
| 200 | `{"esito":"spento"}` | segna "integrazione spenta nel CRM", non ritenta |
| 200 | `{"esito":"prova_ok"}` | mostra "collegamento riuscito" |
| 400 | `{"esito":"errore","messaggio":"..."}` | non ritenta, mostra il messaggio nel registro |
| 401 | `{"esito":"errore","messaggio":"Token o firma non validi"}` | non ritenta, avvisa l'amministratore del sito |
| 429 / 5xx / nessuna risposta | qualsiasi | ritenta dopo 1, 5, 15, 60 minuti, 6 e 24 ore, poi "non consegnato" |

Il messaggio d'errore non deve contenere percorsi del server né testi delle eccezioni del database (in
`webhook_zapier.php` oggi esce `'Errore DB: ' . $e->getMessage()`: qui no, va solo nel log del CRM).

## 9. Prove da fare nel CRM

1. Token sbagliato → 401; firma sbagliata → 401; `X-Plume-Tempo` di 10 minuti fa → 401.
2. Invio di prova → `prova_ok`, nessun contatto creato.
3. Contatto nuovo con i quattro campi dell'esempio → contatto, tre campi personalizzati creati, nota, attività, assegnato all'admin.
4. Stesso `X-Plume-Id` due volte → la seconda `gia_ricevuto`, nessun doppione, nessuna seconda attività.
5. Stessa email, form diverso, da un secondo sito → `aggiornato`, colonne già piene intatte, seconda attività con l'altro form e l'altro sito.
6. `privacy.accettata` falso → 400, niente scritto.
7. Campo personalizzato con la stessa `chiave` da due siti → un solo campo nel CRM.
8. Integrazione spenta → `spento`, niente scritto.
9. Emoji in un valore → il contatto entra (carattere tolto), nessun errore 1366.

## 10. Cosa fa plumeCMS (per conoscenza)

Addon "CRM Ads Evolution", spento finché non si accende da Impostazioni > Addon. Nella sua pagina si incollano
l'indirizzo e il segreto copiati dal CRM, c'è "Manda un contatto di prova" e il registro degli invii (esito, risposta,
"Riprova"). Ogni invio di un form del sito con la privacy accettata, quando l'addon è acceso, va in una coda e parte
subito; se il CRM non risponde riparte dal cron con i tempi del punto 8. L'indirizzo è accettato solo in https e mai
verso indirizzi interni.
