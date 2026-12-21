# 3.16.0, agente link: testo per il CHANGELOG e per le novità del sito

## Per cms/CHANGELOG.md

**Apri in una nuova scheda, dovunque si mette un link** (richiesta di Danilo: "far aprire un link in un'altra pagina, ovunque
si inserisce un link").
- Nell'editor ogni campo link ha la spunta **Apri in una nuova scheda**, anche dentro le voci (Pulsanti, Apertura, Schede con
  link, Leggi anche...): 42 widget e 49 campi, nucleo e addon, da una sola regola (`includes/link-nuova.php`). Le spunte che
  c'erano già (Pulsanti, Elenco, i campi link) restano con i valori salvati.
- Nei testi formattati la finestra del link ha la spunta. I link nuovi dei testi si aprono nella stessa scheda, salvo spunta
  (prima si aprivano tutti in una scheda nuova); quelli già scritti restano come sono.
- Popup (pulsante), form (pulsante «Continua» della pagina di ringraziamento) e addon Test (pulsante del risultato, nelle fasce,
  nelle aree e nelle regole) hanno la loro spunta; il menu l'aveva già.
- Con la spunta il link esce con `target="_blank"`, `noopener` aggiunto al rel che c'è (mai al posto) e il testo nascosto
  "(si apre in una nuova scheda)" per chi usa un lettore di schermo, anche nel menu del sito e del telefono.
- Senza spunta niente cambia: le pagine dei siti aggiornati restano identiche. I link verso altri siti non si aprono da soli in
  una scheda nuova. Nelle email niente spunta: i programmi di posta aprono già i link nel browser.
- Manuale tecnico 109, manuale widget (capitolo 8, "Aprire un link in un'altra scheda", schermate `3160-link-campo`,
  `3160-link-finestra`), generale (menu), marketing (form, popup, test); `prove/prova-3160-link.js` 30, gruppo 120 degli
  attacchi (30).

## Per NOVITA (una riga)

Apri in una nuova scheda: una spunta accanto a ogni link
