# Effetti 3.0.0: cosa serve al nucleo

Due modifiche piccole fuori dai file del gruppo effetti. Nessuna delle due è necessaria perché i widget funzionino: senza la prima
X e Y dei punti e gli angoli delle aree si scrivono a mano nei campi; senza la seconda Galleria e Vetrina restano come oggi.

## 1. Trascinare punti e angoli nella tela (admin/assets/editor/editor.js)

La tela (iframe) manda già al pannello, quando si lascia un punto o si fa clic su un angolo di un'area:

```js
window.parent.postMessage({ ed: 'tela', tipo: 'campo', id: '<id del widget>', nome: '<campo ripetibile>', indice: <n>, valori: { x: 60.5, y: 70 } }, location.origin);
```

(`cms/sito/assets/effetti.js`, funzione `mandaCampo`). Oggi `editor.js` non conosce `tipo: 'campo'` e lo ignora. La modifica:

1. nel `switch (m.tipo)` del gestore dei messaggi (`editor.js:131`), dopo `case 'sposta'`:

```js
      case 'campo': campoDallaTela(m); break; // 3.0.0: un campo di una voce cambiato nella tela (effetti)
```

2. prima di `// ---- azioni sull'albero` (`editor.js:147`):

```js
  // 3.0.0: la tela manda il valore nuovo di alcuni campi di una voce di un elenco ripetibile (i punti trascinati, gli angoli di
  // un'area). Solo campi che esistono nella voce; il valore passa poi dalla validazione del server al salvataggio come ogni altro.
  function campoDallaTela(m) {
    var p = trova(m.id);
    if (!p || !DEF[p.el.tipo] || !m.valori || typeof m.valori !== 'object') return;
    var ctl = DEF[p.el.tipo].controlli.filter(function (c) { return c.nome === m.nome && c.tipo === 'ripetitore'; })[0];
    if (!ctl) return;
    var imp = p.el.impostazioni;
    var lista = JSON.parse(JSON.stringify(Array.isArray(imp[ctl.nome]) ? imp[ctl.nome] : (ctl.predefinito || [])));
    var i = parseInt(m.indice, 10);
    if (!(i >= 0 && i < lista.length) || !lista[i] || typeof lista[i] !== 'object') return;
    var nomi = (ctl.campi || []).map(function (c) { return c.nome; });
    Object.keys(m.valori).forEach(function (k) { var v = m.valori[k]; if (nomi.indexOf(k) >= 0 && (typeof v === 'number' || typeof v === 'string')) lista[i][k] = typeof v === 'string' ? v.slice(0, 600) : v; });
    imp[ctl.nome] = lista;
    cambiato(m.id);
    mostraControlli();
  }
```

Note:
- se il widget non ha ancora salvato l'elenco (`impostazioni.punti` assente) si parte dal valore predefinito del controllo, così
  il primo trascinamento sull'esempio non cancella gli altri punti;
- il messaggio arriva solo dalla stessa origine (il controllo `e.origin !== location.origin` c'è già in cima al gestore);
- è generico: vale per qualunque widget che abbia un campo ripetibile e voglia cambiarlo dalla tela;
- `cambiato()` ridisegna la tela; `effetti.js` tiene lo stato del disegno della mappa (area scelta, angoli già messi) fra un
  disegno e l'altro, con l'id del widget come chiave.

Provato a mano: `prove/prova-300-effetti.js` sul sito del kit con questa modifica messa nel suo `editor.js` (lo script che la
mette sta fuori dal repository): il punto trascinato cambia nel pannello, la tela ridisegnata lo mostra dove è stato lasciato, la
pagina pubblicata ha il punto spostato (70 su 70). Senza la modifica la prova controlla solo il messaggio (68 su 68).

## 2. La lente in Galleria e nei Prodotti della Vetrina

Non si aggancia in modo additivo dal file degli effetti: la Galleria (`editor-widget.php`) e la Vetrina (`addon/vetrina/`) non hanno
un filtro per aggiungere un attributo al loro contenitore, e cambiarne il comportamento da fuori senza una scelta di chi costruisce
la pagina non va bene. Quello che c'è già:

- `effetti.js` gestisce **qualunque** contenitore con l'attributo `data-wf-lente`: un clic su una sua foto la apre a tutto schermo
  (doppio clic, rotella, pizzico, trascinare, Esc), usando il link della foto se punta a un'immagine, altrimenti il suo `src`;
- `editor-widget-effetti.php:385` registra l'asset `wf_lente_segno` con il segno `data-wf-lente`: una pagina che lo contiene carica
  `effetti.css` ed `effetti.js` anche senza un widget degli effetti.

Quindi al nucleo basta, per la Galleria, un interruttore "Ingrandisci le foto con la lente" che mette `data-wf-lente` sul contenitore
del widget; per la Vetrina lo stesso sulla foto del prodotto. Nessun'altra riga.
