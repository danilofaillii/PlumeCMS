## 52. I dati dell'attività e gli obblighi di legge (dalla 3.1.0)

Chi ha la Partita IVA deve scriverla in ogni pagina del sito, con la ragione sociale e l'indirizzo, e deve avere un'informativa sui
cookie. plumeCMS raccoglie questi dati in una pagina sola, **Impostazioni > Dati dell'attività**, e li mette da solo in una riga in
fondo a ogni pagina, sotto il footer. Gli stessi dati vanno nei dati per Google (quello che Google legge per mostrare indirizzo,
orari e telefono nei risultati).

Niente si scrive due volte: nome, ragione sociale e Partita IVA sono gli stessi di **SEO e AEO > Chi sei sul web**; indirizzo,
telefono ed email sono quelli della **sede principale** (SEO e AEO > Sedi). Cambiarli qui li cambia anche là, e viceversa.

La pagina la vede solo l'amministratore.

### L'avviso in dashboard

Finché manca la Partita IVA, la dashboard lo ricorda:

![L'avviso in dashboard](immagini/manuale-uso/310-attivita-dashboard.jpg)

"Completa i dati dell'attività: la legge chiede la partita IVA in ogni pagina", con l'elenco di quello che manca. **Apri** porta alla
pagina. Se il sito non è di un'attività (un blog personale, un'associazione senza Partita IVA), nella pagina c'è la spunta **Questo
sito non è di un'attività**: l'avviso smette di chiedere Partita IVA, ragione sociale e indirizzo.

### Esempio: Studio Faro compila i suoi dati

1. Nel menu a sinistra apri **Impostazioni**, poi **Dati dell'attività**.

   ![La pagina Dati dell'attività](immagini/manuale-uso/310-attivita-pannello.jpg)

2. In alto il riquadro **Cosa manca e cosa non torna** dice cosa manca ("Da completare"), se il nome nei dati per Google è quello del
   titolo della home e se i social mostrati nel sito sono gli stessi dei dati per Google. Quando qualcosa non torna c'è un pulsante
   per sistemarlo con un clic: **Usa «...» come nome nei dati per Google** e **Aggiungi ai profili dell'attività**.
3. In **Chi è l'attività** scrivi la **Ragione sociale** (Studio Faro srl) e la **Partita IVA** (le 11 cifre, anche con IT davanti).
   Codice fiscale, numero REA e PEC sono facoltativi: il codice fiscale scrivilo solo se è diverso dalla Partita IVA.
4. In **Dove siete e come contattarvi** scrivi via, CAP, **città** e provincia, il telefono e l'email.

   ![Indirizzo, contatti e pagamenti](immagini/manuale-uso/310-attivita-modulo.jpg)

   Se il sito non ha ancora una sede, scrivendo la città plumeCMS crea la **sede principale**: scegli il **Tipo di attività** (serve a
   Google). Se la sede c'è già, cambi la sua via, città e telefono da qui.
5. **Link alla scheda dell'attività sulla mappa** (facoltativo): dal Profilo dell'attività su Google, Condividi, copia il link
   (comincia con `https://maps.app.goo.gl/` o `https://g.page/`). Se lo lasci vuoto, "Dove siamo" apre la mappa sull'indirizzo.
6. In **Pagamenti, prezzi e prenotazioni** spunta come si paga (Contanti, Carte, Bonifico...), scegli la fascia di prezzo e se si
   prenota per telefono o online (con il link della pagina di prenotazione).
7. In **Privacy e cookie** scegli le pagine dell'informativa privacy e di quella sui cookie, o lascia "Trovala da solo" (plumeCMS
   cerca `/privacy-policy/` e `/cookie-policy/`).
8. In **In fondo a ogni pagina** lascia accesa **Mostra i dati dell'attività in fondo a ogni pagina** e premi **Salva i dati dell'attività**.
9. Sotto, **Come esce in fondo al sito** mostra la riga com'è:

   ![L'anteprima della riga](immagini/manuale-uso/310-attivita-anteprima.jpg)

Se un campo è sbagliato (per esempio una Partita IVA di 10 cifre) resta segnato in rosso con la spiegazione; tutti gli altri si
salvano lo stesso.

### L'informativa sui cookie

10. Se il sito non ha ancora un'informativa sui cookie, sotto l'anteprima premi **Crea l'informativa sui cookie in bozza**.
11. Si apre la pagina nuova, **in bozza**, con un testo di partenza che usa i tuoi dati e i cookie che il sito usa davvero: il cookie
    del banner, quelli di sessione, le statistiche anonime, i servizi esterni collegati in SEO e AEO.

    ![La bozza dell'informativa](immagini/manuale-uso/310-attivita-cookie.jpg)

12. Rileggila, completa le parti segnate **Da completare** e premi **Pubblica**. Da quel momento il link **Cookie** compare in fondo
    a ogni pagina. Finché è in bozza il link non esce, e **Crea** riporta alla bozza (non ne crea un'altra).

### Come esce sul sito

La riga sta sotto il footer, prima della frase "Un nuovo sito plumeCMS", con i colori del tema:

![La riga in fondo al sito](immagini/manuale-uso/310-attivita-sito.jpg)

Telefono ed email si toccano per chiamare e scrivere; "Dove siamo" apre la mappa. Al telefono la riga va a capo:

![La riga al telefono](immagini/manuale-uso/310-attivita-telefono.jpg)

Se il footer che hai costruito con l'editor mostra già uno di questi dati (per esempio il telefono), la riga non lo ripete. Se li
mostra già tutti, la riga non esce. Per toglierla del tutto: spegni **Mostra i dati dell'attività in fondo a ogni pagina** e salva (ricorda però che la Partita IVA
deve comparire in ogni pagina in un altro modo).

### Siti aggiornati alla 3.1.0

- Se in SEO e AEO c'erano già Partita IVA o indirizzo, la riga compare da sola dopo l'aggiornamento.
- Se mancano, il sito resta com'era e la dashboard mostra l'avviso: apri la pagina e completa i dati.

### Checklist

- [ ] Ragione sociale e Partita IVA scritte (o la spunta "Questo sito non è di un'attività").
- [ ] Indirizzo con città: c'è la sede principale.
- [ ] Telefono ed email: nella riga si toccano.
- [ ] Informativa sui cookie creata, completata e **pubblicata**: il link "Cookie" c'è.
- [ ] Informativa privacy pubblicata (`/privacy-policy/` o scelta nella pagina).
- [ ] "Cosa manca e cosa non torna" dice tutto "A posto".
- [ ] Guarda il fondo di una pagina del sito, al computer e al telefono.
