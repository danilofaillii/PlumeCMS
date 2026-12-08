## La dashboard a riquadri e i manuali nella barra alta (3.4.0)

Richiesta di Danilo dell'8 dicembre 2026: in ogni installazione si tolgono e si aggiungono i riquadri della dashboard, Primi passi
compreso; nella barra alta del pannello ci sono i link per scaricare i manuali.

### Il registro dei riquadri

`admin/index.php:184-227` costruisce, prima dell'intestazione, il registro `$dbRegistro` con `$dbR(id, nome, detto, partenza, dove,
puo)` (`index.php:205`). L'ordine del registro è l'ordine della dashboard; un riquadro che l'utente non può aprire (`puo` falso) non
entra nel registro, quindi non esce né nella pagina né nella finestra e un POST con il suo id è "riquadro inventato".

| id | Riquadro | Acceso di partenza | Chi lo vede |
|---|---|---|---|
| `tipo-sito` | Stai provando il sito | sì | solo col kit in prova |
| `primi-passi` | Primi passi | solo con `primi_passi = mostra` (`primi_passi_attivi()`) | amministratore |
| `addon-<chiave>` | i riquadri degli addon (filtro `dashboard_riquadri`) | sì | come prima |
| `settimana` | Il tuo sito questa settimana | sì | se c'è un controllo settimanale |
| `contenuti`, `ultime-modifiche` | come prima | sì | tutti |
| `newsletter`, `richieste`, `sistema` | come prima | sì | amministratore |
| `scorciatoie` | Scorciatoie | no | tutti (Media solo se la può aprire) |
| `ultimi-contenuti` | Ultimi contenuti modificati | no | chi apre le pagine (`$dbPuo`) |
| `bozze` | Bozze da finire | no | chi apre gli articoli |
| `messaggi-form`, `iscritti`, `spazio`, `link-rotti` | | no | amministratore |
| `visite-oggi` | Visite di oggi | no | amministratore, addon Statistiche acceso |
| `palinsesto` | Prossimi cambi del palinsesto | no | amministratore |

Gli avvisi (riquadro giallo) non sono nel registro: non si tolgono.

I riquadri degli addon: `dbr_addon()` (`admin/includes/dashboard-riquadri.php:88`) dà a ognuno un id stabile: `addon-` più la
chiave testuale dell'elemento del filtro, oppure il primo `id="..."` dell'HTML, oppure la posizione; il nome è il primo titolo
h1-h4 senza i link. La croce si mette dopo il primo titolo (`index.php:522`).

### Le scelte

Per utente, nell'impostazione `dashboard_riquadri_<id utente>` (`DBR_PREFISSO`, `dashboard-riquadri.php:15`), JSON
`{"tolti":[...],"aggiunti":[...]}`. Niente tabelle nuove. `dbr_scelte()` (`:25`) la rilegge pulita: solo id che rispettano
`DBR_ID` (`:16`), al massimo `DBR_MAX` voci per elenco (`:17`), un JSON guasto vale "nessuna scelta". `dbr_salva()` (`:38`) cancella
l'impostazione quando tutte e due le liste sono vuote: senza scelte la dashboard è quella di partenza, e un sito che si aggiorna
senza toccare niente vede la dashboard di prima (stessi riquadri, stesso ordine).

`dbr_acceso()` (`:51`): un id in `tolti` è spento, in `aggiunti` è acceso, altrimenti vale `partenza`.

`dbr_azione()` (`:61`): `togli`, `aggiungi`, `come_prima`; un id che non è nel registro di quell'utente o un'azione sconosciuta
lanciano `InvalidArgumentException` con il messaggio "Questo riquadro non c'è nella tua dashboard" (l'id non si ripete nel
messaggio). Togliere Primi passi scrive solo la scelta: `primi_passi` e lo stato dei passi restano.

Il POST (`index.php:229`): `verify_csrf()` (gettone e origine), `dbr_azione()` con l'utente della sessione (nessun campo del
modulo sceglie l'utente), messaggio con `flash()`, `Cache-Control: no-store`, rimando 303 a `index.php` o, con `torna=personalizza`,
a `index.php?personalizza=1#db-personalizza` (nessun altro valore di `torna` è accettato).

### La pagina

- `$dbOn(id)` e `$dbX(id)` (`index.php:239-240`): se un riquadro è acceso e la sua croce (`dbr_togli_html()`, `:109`: modulo POST
  con gettone, pulsante con `aria-label="Togli dalla dashboard: <nome>"`). Ogni riquadro fa le sue query solo se è acceso.
- Primi passi acceso a mano su un sito senza `primi_passi = mostra` si calcola lo stesso; "Tutto fatto: nascondi" esce solo con
  `primi_passi = mostra`.
- La finestra "Personalizza la dashboard" (`index.php:416-438`) è un `<dialog>`: con JavaScript il link `#db-personalizza-apri`
  la apre come finestra (`data-apri-dialogo`, `pannello.js:217-241`, fuoco sul titolo e ritorno al pulsante alla chiusura); senza
  JavaScript il link porta a `index.php?personalizza=1` e il server la scrive già aperta (`open data-apri-modale`). Ogni riga è un
  modulo POST vero; "Torna come prima" è spento senza scelte.
- I riquadri nuovi stanno in `admin/includes/dashboard-nuovi.php`, incluso alla fine della griglia (`index.php:615`): variabili con
  il prefisso `$_n` e `unset`; query leggere (LIMIT 6, conti per giorno su 55 giorni per gli iscritti, `pulizia_spazio()` già
  ricordato, `palinsesto_programmate()`, `seo310_link_stato()`). Le barre degli iscritti sono un `<ol class="db-barre">` con
  `aria-label` e il numero scritto sotto ogni barra.
- Lo stile sta nel blocco 3.4.0 della pagina (`index.php:346`): solo variabili degli aspetti, croce 32 px (44 px sotto 640 px).

### Il pulsante Manuali

`admin/includes/admin-header.php:200-214`: nella barra alta, se `marchio_assistenza()` è vuoto (con il marchio di un'agenzia
Informazioni nasconde già i rimandi a plumeCMS), un pulsante `data-tendina` con `aria-controls`, `aria-expanded`, `aria-haspopup` e
la tendina `#admin-manuali-menu` (`hidden`). I sei manuali li dà `pannello_manuali()` (`admin/includes/manuali.php:10`: serie,
titolo, detto); l'indirizzo `pannello_manuale_url()` (`:31`) = sito ufficiale + `/scarica/<serie>/`. Il sito ufficiale
(`pannello_manuali_sito()`, `:22`) viene da `versione_sito()` se è già caricata, poi `CMS_AGGIORNAMENTI_URL`, poi la costante
`VERSIONE_SITO_UFFICIALE`, poi `FIRMA_URL` di `includes/firma.php`: l'intestazione non carica `versione-nuova.php`, che include
`aggiornamenti.php` e il suo secondo tempo. Link con `target="_blank" rel="noopener"` e "(PDF, si apre in una scheda nuova)"
per i lettori di schermo.

`pannello.js:244-286`: clic apre e chiude, clic fuori chiude, Esc chiude e rimette il fuoco sul pulsante, frecce su e giù, Inizio
e Fine fra i link, il fuoco che esce chiude. Stile in `admin.css:879` (solo variabili degli aspetti); sotto 640 px il pulsante è
un'icona da 44 px e la tendina è fissa larga quanto lo schermo meno i margini. Senza JavaScript la tendina resta nascosta ma i
link sono anche in Informazioni.

Informazioni (`admin/informazioni.php:70`) usa lo stesso elenco: stessi sei link, più il nome del file .md.

### Prove

`prove/prova-340-dashboard.js` (con `prove/dashboard340-cli.php` e `prove/palinsesto320-cli.php`), `prove/attacchi-340-d.js`.
