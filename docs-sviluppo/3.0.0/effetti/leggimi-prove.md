### prova-300-effetti.js (3.0.0, i widget degli effetti)

```
node prove/prova-300-effetti.js <base> <cartella del CMS> [utente] [password]
# es. node prove/prova-300-effetti.js http://127.0.0.1:9902 /percorso/sito
#     node prove/prova-300-effetti.js http://127.0.0.1:9901/test /percorso/sito/test   (in cartella)
```

Prepara da sé le pagine con `prove/effetti300-cli.php pagine` (`/e-punti/`, `/e-punti-passaggio/`, `/e-rivela/`, `/e-livelli/`,
`/e-360/`, `/e-lente/`, `/e-mappa/`, `/e-editor/`, `/e-tutti/`; salva come l'amministratore e svuota le Pagine pronte, che da riga di
comando non si svuotano da sole). Chromium parte con `--use-gl=swiftshader` per avere WebGL anche senza scheda grafica.

Controlla: ogni pagina a 1280 e 390 px (200, widget, niente scorrimento di lato), foglio e script solo dove servono (non in home, script
con `defer`); punti al clic, Invio, Spazio, Esc con il fuoco che torna, clic fuori, al passaggio, elenco al telefono; testo che si
accende scorrendo (spento in cima, a metà, tutto acceso) e riga per riga a righe intere; livelli che si muovono a velocità diverse;
foto a 360 gradi con WebGL (frecce, +, trascinamento, rotella senza trappola, tutto schermo ed Esc); lente al passaggio, riquadro,
tutto schermo con Invio, doppio clic, Esc con il fuoco che torna; mappa (clic in un'area, clic fuori dalle aree, Invio, contorno col
fuoco, elenco al telefono); "meno movimento" emulato (punti fermi, testo acceso, livelli fermi, 360 che non gira da sola, e senza
"meno movimento" la stessa gira); senza JavaScript (elenchi, testo intero, livelli, foto piatta che scorre senza pulsanti, lente come
link, aree come link all'elenco); tema chiaro (Aria) e scuro (Cosmo) con la carta a contrasto almeno 4,5; editor (i sei widget nel
gruppo Effetti, l'esempio nella tela, il punto trascinato manda `{ed:'tela', tipo:'campo'}` con X e Y giusti, la mappa con gli strumenti
e tre clic che mandano l'area); nessun errore fatale nel log.

Se il sito ha nel suo `admin/assets/editor/editor.js` la modifica di `docs-sviluppo/3.0.0/effetti/serve-al-nucleo.md`, controlla anche
che il punto trascinato cambi nel pannello, nella tela ridisegnata e sulla pagina pubblicata (due controlli in più).

Risultati della 3.0.0: 68/68 in radice e in cartella senza la modifica del nucleo, 70/70 con la modifica messa a mano sul sito di prova.

Con `SCHERMATE=<cartella>` scrive prima le 9 schermate del manuale d'uso (`300-effetti-*.jpg`, JPEG 55, larghe 1280): si lancia su un
sito col kit Attività appena installato, con la modifica del nucleo messa (71 controlli).

### attacchi-300-effetti.js (gruppo 95 di tools/sicurezza-prova.js)

Si lancia dentro `tools/sicurezza-prova.js` con `CMS_DIR` (usa `prove/effetti300-cli.php`). Niente endpoint nuovi: prova il
salvataggio dell'editor e la tela. Coordinate impossibili (1e308, NaN, testo, CSS dentro il numero) e 64 punti: solo numeri fra 0 e
100, al massimo 30 punti; angoli delle aree storti (un solo angolo, 10.000 vertici, 300 vertici, fuori misura, un attributo dentro la
stringa) e 56 aree: da 3 a 40 vertici, al massimo 30 aree; HTML in titoli, testi, nomi, alt, testo che si rivela da 20.000 parole: in
testo e tagliato; link `javascript:` e `data:`, immagini di un altro sito, percorsi con `..` anche codificato (`%2e%2e`): scartati;
numeri dei controlli enormi: ristretti; un SVG con script, eventi, `foreignObject` e collegamenti esterni caricato nei Media: pulito e
mostrato solo come `<img>`; una foto di 9000 pixel per la 360: il sito esce, la tela avvisa; la tela (`editor-api.php`, `disegna`) con
i valori cattivi: niente codice. Lascia sul sito le pagine `/ea-*/` e due file nei Media. Risultato della 3.0.0: 15/15.
