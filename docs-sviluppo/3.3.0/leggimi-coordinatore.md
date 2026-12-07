# 3.3.0: leggimi per il coordinatore

Ramo `v330` nella worktree `/home/user/wt-v330`, partito da c5d1c4e (3.2.0). Niente push, niente `consegna.py` né `ver.py`.

## Cosa c'è

1. **Contrasto del confronto delle versioni.** `versioni_confronto_css()` (`cms/includes/versioni.php:860`) usa solo le variabili degli
   aspetti (riserva Aria); tolta la correzione solo del palinsesto in `cms/admin/assets/css/palinsesto.css`. Vale per Editor > Versioni,
   Revisioni dell'editor e Guarda la differenza del palinsesto. Prova `prove/prova-330-contrasto.js` (con `prove/versioni330-cli.php`).
2. **Manuale d'uso in cinque volumi.** `cms/docs/manuale-{generale,widget,marketing,crm,sicurezza}.md`, stessi numeri di capitolo,
   riquadro "I cinque volumi" in testa, rimandi "capitolo N (manuale nome)". `manuale-uso.md` tolto (git rm) e in TOLTI
   (`tools/cms-pacchetto.py:268`). Script della divisione: `docs-sviluppo/3.3.0/dividi-manuale.py` e `parentesi.py` (non servono più).
   Le immagini restano in `cms/docs/immagini/manuale-uso/` (scelta mia: rinominare voleva centinaia di TOLTI e di righe negli script).
3. **Strumenti**: `tools/manuali-pdf.js` (sei PDF, MAX_KB 14 MB generale e 8 MB gli altri, cancella i vecchi PDF), `tools/consegna.py`
   (`MANUALI`, sei PDF in `manuali/`), `tools/cms-pacchetto.py` (`DOCS`, TOLTI).
4. **Pannello**: Informazioni elenca i sei manuali (`#info-manuali`, `cms/admin/informazioni.php:70`, solo senza marchio). README e INSTALLA.
5. **Sito di plumeCMS** (`sito-plumecms/costruisci.py`): `VOLUMI_USO`, Documentazione con sei riquadri e "Quale volume aprire", Download
   con nove file, piede, Installazione, Domande frequenti, In breve SEO, novità 3.3.0 "Il manuale in cinque volumi" (24 parole, senza
   nomi di terzi); il pacchetto toglie `uploads/scaricabili/manuale-uso.pdf` e rimanda `/scarica/manuale-uso/` e
   `/scarica/manuale-uso-addon/` a `/scarica/manuale-generale/`. Pagina Funzionalità non toccata.
6. **Documenti**: VERSIONE 3.3.0, CHANGELOG, manuale tecnico capitolo 85 (più le righe 14, 23.3, 23.4), `prove/LEGGIMI.md`,
   testo proposto per CLAUDE.md in `docs-sviluppo/3.3.0/claude.md` (CLAUDE.md non toccato).

## Dopo l'unione

- Applicare `docs-sviluppo/3.3.0/claude.md` a CLAUDE.md.
- Second brain `_comune/manuali-plumecms/`: i cinque volumi al posto di `plumecms-manuale-uso.md` (vedi claude.md, punto 2).
- `python3 tools/consegna.py` (serve `releases/cms/plumecms-3.2.0.zip` nella cartella releases del repository) e `tools/ver.py`.
- Gli zip li ho costruiti nella worktree (`releases/` della worktree): vanno rifatti dal repository dopo l'unione se si vuole la firma
  dall'ambiente del coordinatore; il contenuto è lo stesso.

## Prove (7 dicembre, 18:26-18:47, sugli zip della worktree)

- install da zero 38/38 radice e 38/38 cartella; nello zip `docs/` ha i cinque volumi e manuale-temi.md;
- prova-330-contrasto 68/68 radice, cartella e sito aggiornato (la 3.2.0 dà 54/68);
- prova-ux-pannello su Versioni (con il confronto aperto, `UX_VERSIONE`) e Informazioni nei quattro aspetti 75/75;
- aggiornamento 3.2.0 -> 3.3.0 13/13; `docs/` prima manuale-temi.md e manuale-uso.md, dopo i cinque volumi e manuale-temi.md;
- sito di plumeCMS: su un 3.2.0 con il sito di plumeCMS 3.2.0 214/214, poi aggiornamento 3.3.0 e pacchetto del sito 3.3.0 231/231
  (in Download restano i sei PDF, manuale-uso.pdf tolto);
- attacchi completi (licenza "tutto") su un sito nuovo col kit 1919/1919, `cms_sicurezza_tentativi` svuotata;
- zero errori fatali nei log dei siti di prova.

Log in `/tmp/claude-0/-home-user/0d5dd4fc-ebef-58e5-ad4b-ed8d21c17852/scratchpad/v330/m/` (`b.sh`, `b2.sh`, `b.txt`, `b2.txt`).
