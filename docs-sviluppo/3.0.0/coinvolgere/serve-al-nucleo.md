# Cosa serve fuori dal gruppo coinvolgere

Nessuna modifica ai file del nucleo dell'editor (`editor-widget.php`, `editor-controlli.php`, `admin/assets/editor/*`): il file
`editor-widget-coinvolgere.php` era già nell'elenco dei file precaricati (`includes/editor-controlli.php:64`) e carica da sé
`coinvolgere-motore.php` e la seconda metà `editor-widget-coinvolgere-b.php`.

## Agganci in file comuni, già fatti nella worktree (da tenere all'unione)

1. `cms/admin/includes/admin-header.php` riga 22, una riga dopo "Popup":
   `$sonoAdminMenu ? ['Sondaggi e idee', 'coinvolgere.php', 'lampadina', $qui === 'coinvolgere.php'] : null, // 3.0.0: ...`
   Perché: la pagina dei risultati di Sondaggio rapido, Idee votate e Raccolta link (solo amministratore). Sta vicino a Popup perché
   è roba delle pagine, non dei contatti. Se l'unione la vuole in un altro gruppo del menu, va bene ovunque: la pagina non dipende
   dalla posizione.
2. `cms/api/coinvolgere.php` (file nuovo, 6 righe): l'ingresso pubblico, carica `includes/coinvolgere-api.php`. Fuori dalle azioni
   risponde 405 (GET e altri metodi) o 404 (azione sconosciuta): **non** va fra i `PUBBLICI` del punto 3b di
   `tools/sicurezza-prova.js`.
3. `cms/admin/coinvolgere.php` (file nuovo): la pagina del pannello.

## Scelte che toccano altri pezzi, senza cambiarli

- **Disegni dei pannelli**: Menu grande e Pannello laterale mostrano un popup costruito con l'editor (2.39.0, `popup_salva`,
  `popup_modello_crea`, `vista_asset_modelli`). Nessun tipo di modello nuovo e nessuna tabella: il popup si tiene spento. Se il
  gruppo nucleo fa "sezioni globali" riusabili, i due widget potrebbero un giorno sceglierle nella stessa tendina.
- **Sottotitoli**: il WebVTT si incolla come testo nel widget, perché Media non accetta file `.vtt` (`media_carica()` prende immagini,
  video e documenti). Se un giorno Media accetta `.vtt`, il widget può aggiungere la scelta del file senza cambiare il resto.
- **Clic della Raccolta link**: conteggio suo (`wc_clic`), perché le Statistiche contano solo telefono, email e WhatsApp e solo con
  l'addon acceso. Nessun cookie e nessun dato della persona.
- **Iscrizione dalle Idee votate**: passa da `form_iscrivi()` del nucleo (doppia conferma, consenso, liste): niente base contatti nuova
  (regola sui doppioni del 30 novembre).
- **Obiettivo**: legge numeri che ci sono già (liste e contatti della newsletter, invii dei form, posti degli Eventi se l'addon è
  acceso); non scrive niente fuori dalle sue tabelle.

## Per il coordinatore (file comuni che non ho toccato)

- `tools/sicurezza-prova.js`: il gruppo 92 è già agganciato e chiama `prove/attacchi-300-coinvolgere.js`.
- `prove/coinvolgere300-cli.php` (aiuti delle prove), in `cp_salva`, chiama `pp_svuota()` dopo aver scritto le pagine: senza, le
  pagine pronte della 2.63.0 restano quelle di prima e la prova legge una pagina vecchia. Se il nucleo cambia nome alla funzione,
  va cambiato lì.
- `cms/CHANGELOG.md` da `changelog.md`, `prove/LEGGIMI.md` da `leggimi-prove.md`, manuali da `tecnico.md` e `uso.md`, sito da
  `novita.txt` e `funzionalita.txt`.
- Il numero dei widget scritto nei testi del sito e dei manuali **cresce di dieci**.
- Le schermate `cms/docs/immagini/manuale-uso/300-coinvolgere-*.jpg` sono richiamate da `uso.md`.
