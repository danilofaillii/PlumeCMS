# Come mettere online la demo di plumeCMS (demo.plumecms.it)

Per Danilo. Serve plumeCMS 3.16.0 o successivo (usa sempre l'ultima versione). Tempo: circa mezz'ora. La demo è un sito plumeCMS normale, in un sottodominio suo,
con una riga in più nel file di configurazione. Il sito di plumeCMS (pagina **Prova la demo**) porta già a `https://demo.plumecms.it/`.

## 1. Il sottodominio

1. Entra in **cPanel** del tuo hosting.
2. Apri **Domini** (o **Sottodomini**, dipende dalla versione di cPanel).
3. Crea il sottodominio `demo.plumecms.it`. Come cartella lascia quella che cPanel propone (per esempio `demo.plumecms.it` o
   `public_html/demo`): **annotala**, ti serve dopo.
4. Apri **SSL/TLS Status** e, se accanto a `demo.plumecms.it` non c'è il lucchetto verde, premi **Run AutoSSL**. Aspetta qualche
   minuto: deve comparire il lucchetto.

## 2. Il database

1. In cPanel apri **Database MySQL**.
2. Crea un database nuovo, per esempio `demo` (cPanel aggiunge davanti il tuo nome utente).
3. Crea un utente nuovo con una password lunga (usa il generatore di cPanel e **copiala** in un posto sicuro).
4. Aggiungi l'utente al database con **Tutti i privilegi**.

Usa un database nuovo, solo per la demo: mai quello di plumecms.it.

## 3. I file

1. Prendi lo zip completo dell'ultima versione, `plumecms-<versione>.zip` (nella consegna sta nella cartella `cms`; non quello di aggiornamento, non il pacchetto unico).
2. In cPanel apri **File Manager** e vai nella cartella del sottodominio (punto 1.3).
3. Premi **Carica**, scegli lo zip, aspetta la fine.
4. Torna nella cartella, seleziona lo zip e premi **Estrai**. Poi cancella lo zip.
5. Controlla che nella cartella ci siano `index.php`, `admin`, `includes` e il file `.htaccess` (in File Manager: **Impostazioni**,
   spunta **Mostra file nascosti**).

## 4. L'installazione

1. Apri `https://demo.plumecms.it` nel browser: parte l'installatore.
2. Passo 2: scrivi i dati del database del punto 2.
3. Passo 3: nome del sito, per esempio **Bottega Rossi** (un'attività inventata). Come amministratore **non** usare il tuo nome e la
   tua email di sempre: nella demo i visitatori vedono l'elenco degli utenti. Usa per esempio il nome `gestione-demo` e un'email
   tua che non ti dispiace mostrare. Password lunga, da conservare.
4. Finisci l'installazione ed entra nel pannello con nome e password.

## 5. Il sito di prova

1. In **Dashboard**, nel riquadro del sito di partenza, scegli **Attività** e premi **Carica**: arrivano pagine, articoli e menu
   d'esempio, in bozza.
2. Apri **Pagine**, seleziona tutte le pagine e scegli **Pubblica**; poi lo stesso in **Articoli**.
3. Se vuoi, sistema testi, foto e tema: è quello che vedranno tutti. Le foto restano sotto i 2 MB l'una.
4. In **Impostazioni > Sicurezza** premi **Togli la cartella install/**.

## 6. La riga che la fa diventare la demo

1. In File Manager apri la cartella del sottodominio, poi `includes`.
2. Seleziona `config.local.php` e premi **Modifica**.
3. In fondo al file aggiungi una riga nuova, esattamente così:

   ```php
   define('CMS_DEMO', true);
   ```

4. Premi **Salva modifiche**.
5. Ricarica il pannello: in cima compare la barra azzurra **Modalità demo** e, in **Impostazioni**, la voce **Demo**.

## 7. Fissare lo stato

1. Apri **Impostazioni > Demo**.
2. Premi **Fissa lo stato** e conferma. Deve comparire "Stato fissato: N tabelle e N file".
3. Da adesso, allo scoccare di ogni ora, la demo torna esattamente così.

Ogni volta che vuoi cambiare il sito di partenza della demo: entra con la tua password, premi **Rimanda di 2 ore**, cambia quello
che vuoi, poi premi di nuovo **Fissa lo stato**. Le foto che metti nella demo stanno sotto i 2 MB l'una (dalla 3.16.2 le difese
della demo valgono anche per te).

Per aggiornare la demo (nella demo l'aggiornamento automatico è spento, dalla 3.16.2):

1. entra con la tua password, apri **Impostazioni > Demo** e premi **Rimanda di 2 ore**;
2. aspetta **5 minuti**: il server legge i limiti nuovi e accetta lo zip di aggiornamento;
3. in **Impostazioni > Aggiornamenti** carica `plumecms-<versione>-aggiornamento.zip` e applicalo;
4. torna in **Impostazioni > Demo** e premi **Fissa lo stato**: la pausa si chiude e i caricamenti tornano piccoli.

## 8. Il cron ogni 5 minuti

1. In cPanel apri **Processi cron** (Cron Jobs).
2. Aggiungi un processo **ogni 5 minuti** (`*/5 * * * *`) con il comando che l'installatore ti ha mostrato all'ultimo passo per
   `cron-newsletter.php`, per esempio:

   ```
   /usr/local/bin/php /home/TUONOME/demo.plumecms.it/cron-newsletter.php
   ```

   (il percorso giusto è quello della cartella del punto 1.3; se il PHP del cron è vecchio, usa quello del sito, per esempio
   `/opt/cpanel/ea-php84/root/usr/bin/php`).
3. Il processo `cron-daily.php` una volta al giorno non serve per la demo.

## 9. La prova

1. Apri una finestra **in incognito** e vai su `https://demo.plumecms.it/admin/login.php?demo=1`.
2. Deve esserci il pulsante **Entra nella demo**: premilo. Sei dentro, e in cima la barra dice "Sei nella demo di plumeCMS: puoi
   cambiare tutto, si azzera da sola alle ...".
3. Prova a cambiare una pagina: va. Apri **Utenti** e prova ad aggiungerne uno: compare "Nella demo questa funzione è spenta: nel tuo
   sito funziona".
4. Apri `https://demo.plumecms.it`: in cima c'è la barra scura "Questo è il sito di prova della demo".
5. Dopo l'ora piena ricarica la pagina del pannello in incognito: torni alla pagina di accesso con "La demo è tornata come nuova", e
   la pagina che avevi cambiato è tornata com'era.
6. In **Impostazioni > Demo** (con la tua password) il **Registro** dice "demo azzerata".

## Il registro dettagliato (dalla 3.16.2)

In **Impostazioni > Demo**, in fondo, il **Registro dettagliato** segna con ora e indirizzo ogni entrata, caricamento, limite superato,
volta che la demo era piena, azzeramento ed errore. Se la demo si blocca, scarica il giorno (premi la data sotto la tabella) e
mandamelo.

## Se qualcosa non va

- **Niente pulsante "Entra nella demo"**: la riga del punto 6 non c'è o è scritta male (deve finire con `;`). Ricontrolla il file.
- **La demo non torna come nuova**: in **Impostazioni > Demo** lo stato deve avere una data. Se il Registro dice "azzeramento NON
  fatto", riprova fra 5 minuti da solo; se resta così, mandami la riga del Registro.
- **Un visitatore dice che è bloccato**: al massimo 20 entrate ogni 10 minuti dallo stesso indirizzo; dopo 10 minuti riprova.
- **"La demo è piena in questo momento"**: ci sono già 8 pagine al lavoro insieme; è voluto, per non rallentare gli altri siti
  dell'hosting. Se succede spesso, nel registro filtra **Demo piena** e guarda gli indirizzi.
- **Lo zip di aggiornamento non si carica** ("fino a 2 MB"): premi **Rimanda di 2 ore** e aspetta 5 minuti prima di caricarlo.
- **Non mettere mai** il pacchetto unico o il pacchetto del sito di plumeCMS sulla demo: è un sito normale, si aggiorna con lo zip di
  aggiornamento.
