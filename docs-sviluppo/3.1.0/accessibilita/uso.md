# Per il manuale d'uso (3.1.0, accessibilità)

Da aggiungere nei capitoli dove stanno già editor, Stile del sito e Form. Il resto del pacchetto (menu con nomi diversi,
caroselli, misure al telefono) non si vede nel pannello: lo fa il sito da solo.

## Il livello dei titoli: Automatico

Nell'editor, nel widget Titolo (e negli altri widget con un titolo: Invito all'azione, Riquadro con icona, Elenco, Sedi,
Zone e quelli delle parti terze), la tendina **Livello del titolo** ha una voce nuova, **Automatico (consigliato)**, ed è la
scelta di partenza. Con Automatico il sito sceglie il livello giusto per i lettori di schermo e i motori di ricerca in base ai
titoli che vengono prima: niente salti (da H2 a H4) anche se sposti le sezioni. La misura del testo non cambia.

Scegli H1, H2... solo se vuoi un livello preciso. Le pagine fatte prima che avevano il titolo su H2 (quello di partenza) ora
valgono come Automatico.

Passi:
1. Apri la pagina nell'editor e fai clic sul titolo.
2. Nella scheda Contenuto trova **Livello del titolo** (schermata `310-accessibilita-livello.jpg`, segno 1).
3. Lascia **Automatico (consigliato)**, oppure scegli un livello preciso.
4. Salva.

Un titolo senza testo non viene più letto come titolo.

## L'avviso del contrasto in Stile del sito

In **Editor > Stile del sito > Colori**, se un colore del testo si legge poco sopra lo sfondo (rapporto sotto 4,5 a 1), sopra i
colori compare il riquadro **"Il sito corregge da solo ... colori che si leggerebbero male"** (schermata
`310-accessibilita-contrasto.jpg`, segno 1). Per ogni colore dice quello che hai scelto, quello che esce sul sito e lo sfondo
dove si leggeva peggio. Il colore salvato resta il tuo; il sito ne usa uno vicino che si legge.

Cosa fare: niente, se ti va bene così. Se vuoi che sul sito esca proprio il tuo colore, sceglilo più scuro (su sfondo chiaro) o
più chiaro (su sfondo scuro) finché l'avviso sparisce.

## Gli asterischi nei form

Sul sito, ogni form con campi obbligatori mostra un **asterisco rosso** accanto all'etichetta del campo obbligatorio e, in cima
al form, la riga **"I campi con * sono obbligatori."** (schermata `310-accessibilita-asterischi.jpg`, segni 1 e 2). Vale per i
form fatti in Form, il Modulo a passi, i form degli addon (Prenotazioni, Eventi, Area riservata, Recensioni, Vetrina, Test) e la
newsletter. Non c'è niente da impostare: un campo è obbligatorio quando in Form ha la spunta **Obbligatorio**.

## Checklist

- [ ] I titoli nuovi sono su Automatico, salvo una ragione per un livello preciso.
- [ ] In Stile del sito non c'è l'avviso del contrasto, o le correzioni proposte vanno bene.
- [ ] Nei form i campi davvero necessari hanno la spunta Obbligatorio (e quindi l'asterisco).
- [ ] Al telefono il sito non scorre di lato (si prova girando il dito da destra a sinistra).
