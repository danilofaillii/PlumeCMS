### I widget degli effetti

- **Gruppo Effetti nell'editor, sei widget**, ognuno con un esempio pronto nella tela, Stile e Avanzate come gli altri, colori del
  tema, a posto al telefono e da tastiera; con "meno movimento" tutto fermo, senza JavaScript il contenuto si legge comunque, foglio e
  script solo nelle pagine che li usano:
  - **Immagine con punti**: fino a 30 punti numerati (o con un'icona) sopra una foto, ognuno con titolo, testo, foto piccola e link;
    la carta si apre al clic o al passaggio; al telefono l'elenco sotto la foto. I punti si spostano scrivendo X e Y o trascinandoli
    nella tela.
  - **Testo che si rivela**: una frase che si accende parola per parola o riga per riga mentre la pagina scorre; il testo è tutto
    nella pagina.
  - **Livelli in profondità**: da 2 a 5 immagini che si muovono a velocità diverse allo scorrimento o al mouse, con titolo, testo e
    pulsante sopra e il velo regolabile.
  - **Foto a 360 gradi**: una panoramica da girare col dito, col mouse e con le frecce, da avvicinare e da vedere a tutto schermo,
    disegnata con un WebGL del sito (nessuna libreria); senza WebGL la foto lunga che scorre di lato; nella tela l'avviso se la foto è
    troppo pesante, troppo larga o non è 2:1.
  - **Lente sul prodotto**: lente rotonda o riquadro accanto al passaggio del mouse, miniature, foto a tutto schermo con doppio clic,
    rotella e pizzico.
  - **Mappa cliccabile**: un'immagine o un SVG con fino a 30 aree a poligono, ognuna con nome, testo, link e colore; le aree si
    disegnano con un clic per angolo nella tela o si scrivono a mano; al telefono l'elenco delle aree.
- Le immagini dei widget vengono solo dai Media o dal sito; coordinate, angoli e numeri sono ristretti dal server.
- Prove: `prove/prova-300-effetti.js` (68 controlli in radice e in cartella, 70 con la modifica del nucleo per trascinare nella
  tela, 71 con le schermate), attacchi gruppo 95 (`prove/attacchi-300-effetti.js`, 15 controlli), aiuti `prove/effetti300-cli.php`.
  Manuale d'uso: capitolo dei widget degli effetti con 9 schermate.
