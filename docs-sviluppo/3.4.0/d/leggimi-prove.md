### prova-340-dashboard.js (3.4.0)

La dashboard a riquadri e il pulsante Manuali.

```
node prove/prova-340-dashboard.js <base> <cartella CMS> [nuovo|aggiornato]
AXE=<axe.min.js> node prove/prova-340-dashboard.js http://127.0.0.1:9824 /srv/sito nuovo
```

- Entra con `prova` / `Collaudo-Officina-2026`; crea da sé un secondo amministratore e un redattore (`prove/dashboard340-cli.php`)
  e li toglie alla fine; rimette le scelte della dashboard come le ha trovate.
- `nuovo`: un sito appena installato (Primi passi acceso di partenza). `aggiornato`: un sito aggiornato; la prova toglie
  `primi_passi` come su un sito di prima della 1.4.0 e guarda che Primi passi sia spento ma aggiungibile.
- Semina dati veri per i riquadri nuovi (una bozza, un messaggio di un form, due iscritti, un link rotto, tre visite di oggi) e una
  versione del palinsesto con `prove/palinsesto320-cli.php` (vuole la pagina `contatti`: sul sito senza kit quel controllo
  dice KO solo per il palinsesto).
- Senza `AXE` salta la prova di accessibilità. axe-core 4.10.2: `npm install axe-core@4.10.2`. La regola `nested-interactive` sui
  gruppi del menu laterale (summary con un link) è di prima della 3.4.0: la prova la lascia fuori.
- In cartella la cartella del CMS è quella con `/test` (`$D/test`).

### attacchi-340-d.js (3.4.0)

Il gruppo di attacchi della dashboard e del menu Manuali, con la firma dei gruppi di `tools/sicurezza-prova.js`
(`{ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }`). Si lancia anche da solo:

```
CMS_DIR=<cartella CMS> node prove/attacchi-340-d.js <base> <utente> <password>
```

Anonimo, senza gettone, gettone sbagliato, altra origine, GET; le scelte di un altro utente (campi utente, uid, id inventati);
il redattore che aggiunge riquadri da amministratore; id e azioni inventati (HTML, percorsi, a elenco, lunghi); scelte guaste nel
database; "torna" verso un altro sito; i link del menu Manuali. Lascia le scelte come le ha trovate. Poi si svuota
`<prefisso>sicurezza_tentativi`.

### dashboard340-cli.php (3.4.0)

Dati per le due prove: `utente`, `utente-via`, `id`, `scelte`, `scelte-scrivi`, `scelte-id`, `tutte`, `aspetto`, `primi-passi`,
`semina`, `statistiche`. Elenco in testa al file.

### schermate-340d.js (docs-sviluppo/3.4.0/d/)

Le quattro schermate `340-d-*.jpg` del capitolo 1 del manuale generale, su un sito col kit Attività appena installato:
`node docs-sviluppo/3.4.0/d/schermate-340d.js <base> <cartella CMS>`.
