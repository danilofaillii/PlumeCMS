# I widget degli effetti

Nell'editor c'è un gruppo nuovo di widget, **Effetti**: sei widget che rendono una pagina più viva senza appesantirla. Una foto con
i punti da scoprire, un testo che si accende mentre scorri, immagini che si muovono a velocità diverse, una foto a 360 gradi da girare,
la lente sulla foto di un prodotto e una mappa con le zone da cliccare.

Ognuno arriva con un esempio già pronto: lo metti nella pagina, lo guardi nella tela, poi cambi foto e testi con i tuoi.

Tre cose valgono per tutti e sei:
- **chi ha chiesto meno movimento** (un'impostazione del telefono o del computer) vede tutto fermo: niente animazioni;
- **senza JavaScript** (o con un lettore di schermo) il contenuto si legge comunque: i punti e le zone diventano un elenco, il testo è
  tutto scritto, la foto a 360 gradi è una foto lunga che scorre di lato;
- gli effetti non spostano la pagina mentre si legge, e il loro codice si carica solo nelle pagine che li usano.

## Mettere un widget nella pagina

![La tavolozza dei widget con il gruppo Effetti](immagini/manuale-uso/300-effetti-tavolozza.jpg)

1. Apri la pagina nell'editor (Pagine, poi il nome della pagina).
2. A sinistra, nella scheda **Widget**, scendi fino al gruppo **Effetti** (passo 1 nella schermata), oppure scrivi il nome nella ricerca.
3. Fai clic sul widget (passo 2): entra nella pagina sotto l'elemento selezionato e si apre la scheda **Modifica**.
4. Cambia foto e testi in **Contenuto**; colori, caratteri e bordi in **Stile**; margini e visibilità in **Avanzate**.
5. Premi **Pubblica** in alto a destra.

Le foto si scelgono dai **Media** (pulsante **Scegli** accanto al campo). Un indirizzo di un altro sito non viene accettato: carica
prima la foto nei Media.

## Immagine con punti

Una foto con dei punti numerati sopra: chi visita fa clic su un punto e si apre una carta con titolo, testo, una foto piccola e un link.
Va bene per mostrare un prodotto pezzo per pezzo, una stanza, un macchinario, un piatto con i suoi ingredienti.

![La foto con i punti e la carta aperta sul sito](immagini/manuale-uso/300-effetti-punti.jpg)

Sul sito: chi visita fa clic sul punto (passo 1) e si apre la carta (passo 2). Si chiude con la crocetta, con Esc o con un clic fuori.
Da tastiera si va da un punto all'altro con Tab e si apre con Invio.

Per mettere i tuoi punti:

![I punti nella tela dell'editor e l'elenco dei punti nel pannello](immagini/manuale-uso/300-effetti-punti-editor.jpg)

1. In **Contenuto, Immagine** scegli la tua foto.
2. Scrivi il **Testo alternativo**: cosa si vede nella foto, per chi non vede e per Google.
3. In **Punti** (passo 2 nella schermata) apri un punto e scrivi titolo e testo; se vuoi, una foto piccola e un link.
4. Sposta il punto: **trascinalo nella tela** dove vuoi (passo 1), oppure scrivi **X** (quanto da sinistra, in percentuale) e **Y**
   (quanto dall'alto). Esempio: X 50 e Y 50 è il centro della foto.
5. Con **+ Aggiungi** metti altri punti, fino a 30.

In **Comportamento** scegli se la carta si apre al clic o al passaggio del mouse, numeri o un'icona, se i punti pulsano piano, e se al
telefono (dove i punti sono piccoli) sotto la foto c'è l'elenco numerato dei punti.

## Testo che si rivela

Una frase o un paragrafo che si accende parola per parola (o riga per riga) mentre la pagina scorre. Il testo è tutto nella pagina: i
motori di ricerca e i lettori di schermo lo leggono intero.

![Il testo che si accende mentre scorri](immagini/manuale-uso/300-effetti-rivela.jpg)

1. In **Contenuto, Testo** scrivi la frase. Metti fra *asterischi* la parte che vuoi nel colore d'evidenza: `Il resto lo fa *plumeCMS*.`
2. In **Tipo di testo** scegli Paragrafo o Titolo.
3. In **Comportamento** scegli parola per parola o riga per riga, e quanto bisogna scorrere perché si accenda tutto.
4. In **Stile, Colori** scegli il colore delle parole spente, di quelle accese e della parte fra asterischi.

## Livelli in profondità

Da due a cinque immagini una sopra l'altra che si muovono a velocità diverse quando la pagina scorre (o seguendo il mouse): le lontane
quasi ferme, le vicine più veloci. Sopra, un titolo con il testo e un pulsante, leggibili grazie a un velo scuro.

![Le montagne d'esempio con il titolo sopra](immagini/manuale-uso/300-effetti-livelli.jpg)

1. In **Livelli** metti le immagini **dalla più lontana alla più vicina**. Le PNG con lo sfondo trasparente lasciano vedere quelle dietro.
2. Per ogni livello scegli la **Velocità**: 0 è fermo, 100 il più veloce (i numeri negativi vanno al contrario).
3. In **Testo sopra** scrivi occhiello, titolo, testo e, se vuoi, il pulsante con il suo link.
4. In **Movimento** scegli quando si muovono e quanto.
5. In **Stile** regola l'altezza (anche diversa al telefono) e la forza del velo: più forte se il testo si legge poco.

## Foto a 360 gradi

Una foto panoramica a 360 gradi da girare col dito, col mouse o con le frecce della tastiera, e da avvicinare. Funziona con le foto
"equirettangolari", quelle che fanno i telefoni in modalità panorama 360 o le fotocamere a 360 gradi: sono **larghe il doppio
dell'alte** (per esempio 6000 x 3000 pixel).

![La foto a 360 gradi con i pulsanti](immagini/manuale-uso/300-effetti-360.jpg)

Sul sito: si trascina la foto (passo 1) o si usano i pulsanti (passo 2): girare a sinistra e a destra, avvicinare, allontanare, tutto
schermo. Con la tastiera: un clic sulla foto, poi le frecce e i tasti + e -. La rotella del mouse avvicina solo dopo un clic sulla foto
(o tenendo premuto Ctrl), così chi scorre la pagina non resta intrappolato.

1. In **Contenuto, Immagine** scegli la foto panoramica dai Media.
2. Scrivi il **Testo alternativo**.
3. In **Vista** scegli da dove si comincia a guardare (in gradi), quanto è vicina all'inizio, se gira piano da sola finché nessuno la
   tocca, e se ci sono i pulsanti.

Se la foto pesa più di 8 MB, è larga più di 8192 pixel o non è larga il doppio dell'alta, **nella tela** compare un avviso (chi visita
il sito non lo vede). Una larghezza fra 6000 e 8000 pixel basta e si apre bene anche al telefono.

## Lente sul prodotto

La foto di un prodotto con la lente: passando il mouse si vede ingrandito il punto sotto il mouse; con un clic la foto si apre a tutto
schermo e al telefono si ingrandisce con due dita.

![La lente sulla foto del prodotto](immagini/manuale-uso/300-effetti-lente.jpg)

1. In **Contenuto, Foto del prodotto** scegli la foto **più grande che hai**: la lente usa quella.
2. Scrivi il **Testo alternativo** e, se vuoi, una didascalia.
3. In **Altre foto** aggiungi fino a otto foto: escono come miniature sotto, un clic cambia la foto grande.
4. In **Lente** scegli una lente rotonda sopra la foto, un riquadro ingrandito accanto, o niente; quanto ingrandisce e quanto è grande
   la lente; se al clic la foto si apre a tutto schermo.

A tutto schermo: doppio clic per ingrandire, la rotella o due dita per avvicinare, trascinare per spostarsi, Esc o la crocetta per chiudere.

## Mappa cliccabile

Un'immagine (la piantina di un edificio, la cartina delle zone che servi, uno schema) con delle aree da cliccare: ogni area ha un
nome, un testo, un link e un colore al passaggio.

![La mappa con l'area del laboratorio aperta](immagini/manuale-uso/300-effetti-mappa.jpg)

Sul sito: chi visita fa clic su un'area (passo 1) e si apre la sua carta (passo 2). Da tastiera si passa da un'area all'altra con Tab.
Al telefono, sotto la mappa, c'è l'elenco delle aree.

Per disegnare le aree:

![Gli strumenti per disegnare le aree nella tela](immagini/manuale-uso/300-effetti-mappa-editor.jpg)

1. In **Contenuto, Immagine o SVG della mappa** scegli la tua piantina dai Media.
2. In **Aree** (passo 4) apri un'area e scrivi nome, testo e, se vuoi, il link.
3. Nella tela, sopra la mappa, scegli l'area da disegnare (passo 1) e premi **Ridisegna l'area** (passo 2).
4. Fai clic, uno dopo l'altro, sugli **angoli** dell'area sulla mappa (almeno tre); poi premi **Fine**.
5. Per correggere, **trascina** i pallini degli angoli (passo 3).
6. Se preferisci, scrivi gli angoli a mano nel campo **Angoli dell'area**: coppie X,Y in percentuale separate da uno spazio, per
   esempio `10,10 40,10 40,50 10,50` (un rettangolo).

Se gli angoli di un'area non si leggono (meno di tre, o numeri sbagliati), l'area non esce e nella tela un avviso dice quale.

## Checklist

- [ ] Ogni foto viene dai Media e ha il suo **testo alternativo**.
- [ ] Nell'Immagine con punti e nella Mappa ogni punto e ogni area ha un **titolo** o un **nome** chiaro.
- [ ] I link dei punti e delle aree portano dove devono (provati sul sito, non nella tela).
- [ ] Il testo sopra i **livelli** si legge bene; se no, alza la forza del velo.
- [ ] La foto a 360 gradi è larga il doppio dell'alta e nella tela non c'è nessun avviso.
- [ ] Per la **lente** hai caricato la foto più grande che hai.
- [ ] Hai guardato la pagina al telefono: niente scorre di lato, l'elenco dei punti e delle aree c'è.
- [ ] Hai provato con la tastiera: Tab arriva a punti e aree, Invio apre, Esc chiude.
