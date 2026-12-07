#!/usr/bin/env python3
"""
Costruisce i pacchetti del CMS (il prodotto, senza i moduli di un sito e senza i contenuti).

    python3 tools/cms-pacchetto.py                 scrive releases/cms/<nome>-<versione>.zip (il CMS da estrarre in una cartella vuota)
                                                   e releases/hubble/hubble.plumecms-<versione>.zip (lo zip per installare la console
                                                   su hubble.plumecms.it: lo stesso CMS più l'addon della console)
    python3 tools/cms-pacchetto.py --aggiornamento scrive anche releases/cms/<nome>-<versione>-aggiornamento.zip
                                                   (manifest per il pannello Aggiornamenti: tutti i file del nucleo sotto new/)
                                                   e releases/hubble/hubble.plumecms-<versione>-aggiornamento.zip (lo stesso più l'addon)

2.47.0 (decisione di Danilo: "Hubble è solo una prerogativa di plumecms"): l'addon della console (cms/addon/hubble/) non è più nel
prodotto. Lo zip completo e quello di aggiornamento di plumeCMS non lo contengono; solo i due zip di releases/hubble/ sì, firmati come
gli altri (PLUME_FIRMA_CHIAVE).
    python3 tools/cms-pacchetto.py --sito <commit> <nome>
                                                   il pacchetto per il sito con il modulo suo (nucleo E modulo) con i file
                                                   di cms/ cambiati o nuovi dopo <commit>: releases/pacchetti/<nome>.zip
                                                   (codice, SQL di cms/sql/<nome>*.sql, file spostati da togliere) e
                                                   <nome>-b.zip (i .htaccess, che solo il motore nuovo accetta: vedi sotto)

Dentro il prodotto: includes/, admin/, sito/, api/, share/, install/, assets/css, i cron, index.php, VERSIONE, CHANGELOG.md, LICENSE,
README.md, INSTALLA.md, i due manuali in docs/, un .htaccess per la radice del dominio, le cartelle vuote uploads/,
logs/, aggiornamenti/, moduli/. Fuori: le cartelle dentro moduli/, config.local.php, sql/, data/, test/, test-definizioni/,
privato/, le immagini degli articoli, i file ponte (shim) che rimandano al modulo, i vecchi file di radice del publisher.
Il programma rifiuta il pacchetto per un errore di sintassi PHP, la parola "newdf_" fuori da cms.php e db.php o un riferimento
al dominio vietato nel codice del nucleo; per un carattere a 4 byte dà solo un avviso.
"""
import io, json, os, re, shutil, subprocess, sys, zipfile

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import firma_plume  # 2.43.0: la firma Ed25519 dei pacchetti ufficiali (PLUME_FIRMA_CHIAVE)

QUI = os.path.dirname(os.path.abspath(__file__))
REPO = os.path.dirname(QUI)
SITE = os.path.join(REPO, 'cms')
NOME_PRODOTTO = 'plumecms'
AVVISI = []   # provvisorio: CMS_NOME in includes/cms.php

CARTELLE = ['includes', 'admin', 'sito', 'api', 'share', 'install', 'assets/css', 'moduli', 'temi', 'addon']
FILE_RADICE = ['index.php', 'cron-daily.php', 'cron-newsletter.php', 'VERSIONE', 'CHANGELOG.md', 'README.md', 'INSTALLA.md', 'LICENSE']
DOCS = ['manuale-generale.md', 'manuale-widget.md', 'manuale-marketing.md', 'manuale-crm.md', 'manuale-sicurezza.md', 'manuale-temi.md']  # 1.6.4: nel prodotto solo i manuali; il resto sta in docs-sviluppo/ del repository. 3.3.0: il manuale d'uso in cinque volumi
VUOTE = ['uploads', 'logs', 'aggiornamenti', 'moduli', 'temi']
ESCLUDI_PREFISSI = ('moduli/addon-attivi.json', 'includes/config.local.php', 'install/.installato', 'admin/infographics/',
                    'includes/impronte.json')
# I file ponte verso il modulo di un sito: nel prodotto non c'è il modulo, quindi non ci sono nemmeno loro.
SHIM = {
    'admin': ['test', 'test-statistiche', 'burnout-dashboard', 'social-copy', 'diagnosi-articoli', 'importa-sql', 'import-articles', 'export-articles-sql',
              'generate-images', 'generate-images-static', 'generate-missing-images', 'seed-infographics', 'guida-infografiche'],
    'api': ['test', 'burnout-test', 'burnout-share', 'random-aforisma'],
    'share': ['burnout'],
    'includes': ['test', 'social-pillar', 'notifications', 'editor-articoli'],
}
ESCLUDI_FILE = {f'{c}/{n}.php' for c, ll in SHIM.items() for n in ll} | {'admin/setup.php'}


def errore(msg):
    print('ERRORE:', msg)
    sys.exit(1)


def leggi_versione():
    with open(os.path.join(SITE, 'VERSIONE'), encoding='utf-8') as f:
        return f.read().strip()


CONSOLE = 'addon/hubble/'  # 2.47.0: l'addon della console Hubble, solo negli zip di releases/hubble/


def elenco_file(console=False):
    out = []
    for c in CARTELLE:
        base = os.path.join(SITE, c)
        if not os.path.isdir(base):
            continue
        for radice, cartelle, file in os.walk(base):
            cartelle[:] = sorted(d for d in cartelle if d not in ('.git', '__pycache__'))
            for f in sorted(file):
                rel = os.path.relpath(os.path.join(radice, f), SITE).replace(os.sep, '/')
                # i moduli di un sito (cartelle dentro moduli/) non entrano mai nel prodotto
                if (rel.startswith('moduli/') and rel.count('/') >= 2) or rel.startswith(ESCLUDI_PREFISSI) or rel in ESCLUDI_FILE or f.endswith(('.log', '.pyc')) or f == '.DS_Store':
                    continue
                if rel.startswith(CONSOLE) and not console:
                    continue
                out.append(rel)
    for f in FILE_RADICE:
        if os.path.isfile(os.path.join(SITE, f)):
            out.append(f)
        else:
            print(f'avviso: manca {f}')
    for d in DOCS:
        p = f'docs/{d}'
        if os.path.isfile(os.path.join(SITE, p)) and p not in out:
            out.append(p)
    return out


def controlla(rel, dati):
    if not rel.endswith(('.php', '.js', '.css', '.md', '.txt', '.json', '.html')):
        return
    testo = dati.decode('utf-8', errors='replace')
    if re.search(r'[\U00010000-\U0010FFFF]', testo):
        # Le colonne a 3 byte del database tagliano i testi: nei file del codice un'emoji è solo un avviso (icone del menu).
        AVVISI.append(f'carattere a 4 byte in {rel}')
    if rel.endswith('.php') and shutil.which('php'):
        # Sintassi con short_open_tag acceso, come nel PHP standard: un "<?xml" fuori dal codice rompe la pagina (26 ottobre 2026).
        import tempfile
        with tempfile.NamedTemporaryFile(suffix='.php', delete=False) as tmp:
            tmp.write(dati)
        try:
            r = subprocess.run(['php', '-n', '-d', 'short_open_tag=1', '-l', tmp.name], capture_output=True)
        finally:
            os.unlink(tmp.name)
        if r.returncode != 0:
            errore(f'errore di sintassi PHP in {rel} (con short_open_tag acceso): '
                   + (r.stdout + r.stderr).decode('utf-8', 'replace').strip().splitlines()[0])
    if rel.endswith(('.php', '.js')):
        # Si guarda il codice, non i commenti: via le righe che cominciano con //, * o # e i commenti in coda.
        codice = re.sub(r'^\s*(//|\*|/\*|#)[^\n]*', '', testo, flags=re.M)
        codice = re.sub(r'\s//[^\n]*', '', codice)
        if rel.endswith('.php') and 'newdf_' in codice and rel not in ('includes/cms.php', 'includes/db.php'):
            errore(f'prefisso newdf_ scritto nel nucleo: {rel}')
        # 1.6.1: l'unico indirizzo ammesso è il sito ufficiale di plumeCMS (un sottodominio), non il sito di Danilo.
        if 'danilofailli.it' in codice.replace('plumecms.danilofailli.it', ''):
            errore(f'riferimento fisso a danilofailli.it nel codice del nucleo: {rel}')


def htaccess_radice():
    with open(os.path.join(SITE, 'install/esempi/htaccess-radice.txt'), encoding='utf-8') as f:
        return f.read()


def scrivi_voce(z, nome, dati):
    """Una voce dello zip con permessi da sito web: file 0644, cartelle 0755. Con writestr() Python mette 0600:
    estratto sul server, il server web (un utente diverso da quello di PHP) non legge CSS, JS e immagini e risponde 403,
    mentre le pagine PHP funzionano. Successo il 26 ottobre 2026 sulla prima installazione vera (pannello senza grafica)."""
    parti = nome.split('/')[:-1]
    for i in range(1, len(parti) + 1):
        cartella = '/'.join(parti[:i]) + '/'
        if cartella not in z.NameToInfo:
            info = zipfile.ZipInfo(cartella, date_time=__import__('time').localtime()[:6])
            info.external_attr = (0o040755 << 16) | 0x10
            z.writestr(info, b'')
    info = zipfile.ZipInfo(nome, date_time=__import__('time').localtime()[:6])
    info.compress_type = zipfile.ZIP_DEFLATED
    info.external_attr = 0o100644 << 16
    z.writestr(info, dati, compresslevel=9)


# 2.42.0: l'elenco dei file spediti con il loro sha256 (includes/impronte.json, letto da includes/impronte.php per il controllo dei
# file del CMS). README.md e INSTALLA.md non ci sono: il pacchetto di aggiornamento non li porta, e un sito aggiornato li avrebbe "cambiati".
IMPRONTE = 'includes/impronte.json'
IMPRONTE_FUORI = ('README.md', 'INSTALLA.md')

# 2.68.0: i file delle licenze, in un punto solo (decisione di Danilo: "gli aggiornamenti ufficiali riportano allo stato originale i
# file delle licenze"). Il pacchetto di aggiornamento li mette nella voce "sempre_riscrivi" del manifest e il motore (dalla 2.68.0) li
# rimette com'erano se non sono identici; includes/impronte.json li elenca nella chiave "licenze", e il sito, se il controllo dei
# file li trova cambiati o mancanti, lo dice al sito ufficiale (licenza_codice_modificato, includes/licenze.php). Chi aggiunge un
# file che controlla le licenze (i limiti di newsletter e CRM) lo scrive qui, percorso relativo alla cartella cms/.
LICENZE_FILE = [
    'includes/licenze.php',
    'includes/licenze-pubblica.txt',
    'admin/licenze.php',
    'api/licenze.php',
    # 2.69.0: i limiti del piano gratuito e chi li controlla
    'includes/limiti.php',
    'includes/form.php',
    'includes/newsletter.php',
    'includes/newsletter-campagne.php',
    'includes/newsletter-contatti.php',
    'includes/newsletter-flussi.php',
    'includes/newsletter-importa.php',
    'admin/index.php',
    'admin/newsletter.php',
    'admin/newsletter-campagna.php',
    'admin/newsletter-contatti.php',
    'admin/newsletter-contatto.php',
    'admin/newsletter-flussi.php',
    'admin/newsletter-importa.php',
    'admin/utenti.php',
    'addon/crm/includes/crm.php',
    'addon/crm/includes/agganci.php',
    'addon/crm/includes/sito.php',
    'addon/crm/includes/admin-impostazioni.php',
    'addon/crm/includes/admin-preventivi.php',
    # 2.70.0: il white label
    'includes/marchio.php',
    'admin/marchio.php',
    # 2.71.0: la licenza dell'account e il marchio dell'agenzia nella console (solo negli zip di Hubble)
    'addon/hubble/includes/licenza.php',
    'addon/hubble/includes/agenzia.php',
    'addon/hubble/includes/licenza-pagine.php',
]


def impronte(versione, file):
    import hashlib
    elenco = {}
    for rel in file:
        if rel in IMPRONTE_FUORI:
            continue
        with open(os.path.join(SITE, rel), 'rb') as f:
            elenco[rel] = hashlib.sha256(f.read()).hexdigest()
    licenze = [f for f in LICENZE_FILE if f in elenco]
    return json.dumps({'versione': versione, 'file': elenco, 'licenze': licenze}, ensure_ascii=False, indent=0, sort_keys=True).encode('utf-8')


# 2.43.0: nello zip completo la firma sta in firma-plume.json (lo zip completo non ha un manifest: si estrae a mano), con lo stesso
# formato del manifest dei pacchetti: nome, versione, impronte_voci (ogni altra voce dello zip) e firma_plume. Nella cartella del
# CMS il file non si apre dal web (i .json sono vietati dal .htaccess).
FIRMA_COMPLETO = 'firma-plume.json'


def scrivi_prodotto(versione, dest, console=False):
    file = elenco_file(console)
    os.makedirs(os.path.dirname(dest), exist_ok=True)
    voci = {}

    def voce(z, nome, dati):
        if isinstance(dati, str):
            dati = dati.encode('utf-8')
        voci[nome] = dati
        scrivi_voce(z, nome, dati)

    with zipfile.ZipFile(dest, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as z:
        for rel in file:
            with open(os.path.join(SITE, rel), 'rb') as f:
                dati = f.read()
            controlla(rel, dati)
            voce(z, rel, dati)
        voce(z, IMPRONTE, impronte(versione, file))
        voce(z, '.htaccess', htaccess_radice())
        gia = set(z.namelist())
        for d in VUOTE:
            if f'{d}/.gitkeep' not in gia:
                voce(z, f'{d}/.gitkeep', '')
        # sicurezza: PHP spento nella cartella delle immagini (lo stesso file lo scrive la pagina Sicurezza del pannello)
        with open(os.path.join(SITE, 'install/esempi/htaccess-uploads.txt'), encoding='utf-8') as f:
            voce(z, 'uploads/.htaccess', f.read())
        m = {'nome': f'{NOME_PRODOTTO} {versione}', 'versione': versione}
        firma_plume.firma_manifest(m, voci, True, os.path.basename(dest))
        scrivi_voce(z, FIRMA_COMPLETO, json.dumps(m, ensure_ascii=False, indent=1))
    return file


# I file tolti dal nucleo: il pacchetto di aggiornamento li cancella dal server (prima finiscono nello snapshot, e un
# file che non c'e si salta). 1.2.8: i pezzi del primo sito (ebook e Laser, test, aforismi, header e footer di prima).
TOLTI = ['admin/contatti.php', 'admin/aforismi.php', 'admin/aforisma-edit.php', 'admin/aforisma-delete.php',
         'includes/header.php', 'includes/footer.php', 'sito/assets/test.js']
# 1.6.4: nel prodotto restano solo manuale d'uso e manuale dei temi; gli altri documenti spariscono anche dai siti che si aggiornano.
TOLTI += [f'docs/{d}.md' for d in ('manuale-tecnico', 'cms', 'cms-moduli', 'moduli', 'sicurezza', 'editor-pagine', 'stile-sito',
          'header-footer-menu', 'versioni', 'seo', 'pannello', 'contenuti', 'newsletter', 'aggiornamenti', 'temi')]
# 2.10.0: le anteprime di Aria, Bottega e Cosmo passano a WebP (zip di aggiornamento sotto i 2 MB predefiniti di PHP).
TOLTI += [f'temi/{t}/anteprima.png' for t in ('aria', 'bottega', 'cosmo')]
# 2.20.0: tolta una funzione del pannello (decisione di Danilo, 3 novembre 2026): i suoi file spariscono anche dai siti che si aggiornano.
TOLTI += ['includes/importa-wp.php', 'includes/importa-wp-analisi.php', 'includes/importa-wp-converti.php', 'includes/importa-wp-lavoro.php',
          'includes/ponte-wp/plumecms-ponte.php', 'admin/importa-wordpress.php']
TOLTI += [f'docs/immagini/manuale-uso/29-{f}.jpg' for f in ('collegati', 'report', 'ponte-scelta', 'ponte-wordpress')]
# 2.38.0: Media > Senza alt è diventata Dati delle immagini (schermata 07-dati al posto di 07-senza-alt).
TOLTI += ['docs/immagini/manuale-uso/07-senza-alt.jpg']
# 2.49.0: tolto l'addon CRM Ads Evolution (decisione di Danilo, 30 novembre 2026: "Ads Evolution sparisce"). La dashboard,
# una volta, lo spegne e toglie impostazioni e coda (admin/index.php); qui i suoi file spariscono dai siti che si aggiornano.
TOLTI += ['addon/crm-ads-evolution/modulo.php', 'addon/crm-ads-evolution/includes/crm.php', 'addon/crm-ads-evolution/includes/admin-collegamento.php']
# 2.51.0: nel CRM niente doppioni (regola di Danilo, 30 novembre 2026): la pagina Importa del CRM non c'è più (si importa da
# Newsletter e form, con le colonne del CRM), "Compiti" è diventata "Attività" (admin-attivita.php; il vecchio indirizzo lo
# serve admin-rimandi.php). Le tabelle crm_importazioni e crm_import_voci le toglie crm_tabelle_ok() alla prima pagina del CRM.
TOLTI += ['addon/crm/includes/admin-importa.php', 'addon/crm/includes/admin-compiti.php', 'docs/immagini/manuale-uso/44-anteprima.jpg']
# 3.3.0: il manuale d'uso diviso in cinque volumi (manuale-generale, -widget, -marketing, -crm, -sicurezza): il file unico sparisce
TOLTI += ['docs/manuale-uso.md']



PONTE = 'moduli/plume-motore'  # 2.41.1: il ponte del motore degli aggiornamenti


def scrivi_aggiornamento(versione, file, dest, console=False):
    """Lo stesso codice come pacchetto per il pannello Aggiornamenti: ogni file va in new/<percorso> (la cartella del CMS).
    2.47.0: con console=True è il pacchetto della console Hubble (anche l'addon hubble, che il pacchetto normale non porta)."""
    manifest = {
        'nome': f'{NOME_PRODOTTO} {versione}' + (' per la console Hubble' if console else ''),
        'descrizione': (f'Aggiornamento della console Hubble (hubble.plumecms.it) alla versione {versione}: tutti i file del nucleo e l\'addon della console.'
                        if console else f'Aggiornamento del CMS alla versione {versione}: tutti i file del nucleo.'),
        'creato': __import__('datetime').date.today().isoformat(),
        # 2.40.4: pacchetto in due tempi. In "file" solo il motore degli aggiornamenti: un motore fino alla 2.40.3 scrive solo
        # quello (il primo file passa anche sugli hosting che rifiutano il secondo file PHP di fila) e salta le voci *_dopo_motore,
        # che non conosce. Il motore nuovo le legge e scrive il resto (al secondo Applica ora, o subito se è già lui il motore).
        # 2.41.1: in "file" non più il motore ma il ponte, due file NUOVI (new/moduli/plume-motore/): il motore vecchio, prima di
        # scrivere un file che c'è già, ne fa la copia nello snapshot, e su un hosting vero (28 novembre) quella copia bastava a
        # far rifiutare il motore stesso. Due file che non ci sono non hanno copia: il motore vecchio li scrive (prima il testo,
        # poi l'unico PHP) e il modulo del ponte mette il motore al suo posto alla pagina dopo (tools/motore-ponte/modulo.php).
        'file': [{'da': 'file/ponte/motore.txt', 'a': f'new/{PONTE}/motore.txt'}, {'da': 'file/ponte/modulo.php', 'a': f'new/{PONTE}/modulo.php'}],
        'file_dopo_motore': [{'da': f'file/{rel}', 'a': f'new/{rel}'} for rel in file if rel not in ('README.md', 'INSTALLA.md')]
            + [{'da': f'file/{IMPRONTE}', 'a': f'new/{IMPRONTE}'}],  # 2.42.0: l'elenco dei file, sempre dopo il motore
        'elimina': [],
        'elimina_dopo_motore': [f'new/{rel}' for rel in TOLTI if rel not in file],
        # 2.68.0: i file delle licenze si riscrivono sempre (motore dalla 2.68.0; uno più vecchio salta la voce).
        'sempre_riscrivi': [f'new/{rel}' for rel in LICENZE_FILE if rel in file],
        'note': f'Versione {versione}. Il pacchetto sostituisce i file del CMS e lascia moduli, immagini, configurazione e database.',
    }
    # 2.43.0: impronte_voci (sha256 di ogni voce) e firma_plume (Ed25519, con PLUME_FIRMA_CHIAVE) nel manifest. I motori fino alla
    # 2.42.0 non conoscono le due voci e le ignorano: il pacchetto resta applicabile anche da loro, e anche col ponte.
    voci = {}
    for rel in file:
        with open(os.path.join(SITE, rel), 'rb') as f:
            voci[f'file/{rel}'] = f.read()
    voci[f'file/{IMPRONTE}'] = impronte(versione, file)
    with open(os.path.join(SITE, 'includes/aggiornamenti.php'), 'rb') as f:
        voci['file/ponte/motore.txt'] = f.read()
    with open(os.path.join(REPO, 'tools/motore-ponte/modulo.php'), 'rb') as f:
        voci['file/ponte/modulo.php'] = f.read()
    firma_plume.firma_manifest(manifest, voci, True, os.path.basename(dest))
    with zipfile.ZipFile(dest, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as z:
        z.writestr('manifest.json', json.dumps(manifest, ensure_ascii=False, indent=2))
        for rel in file:
            z.write(os.path.join(SITE, rel), f'file/{rel}')
        z.writestr(f'file/{IMPRONTE}', voci[f'file/{IMPRONTE}'])
        z.write(os.path.join(SITE, 'includes/aggiornamenti.php'), 'file/ponte/motore.txt')
        z.write(os.path.join(REPO, 'tools/motore-ponte/modulo.php'), 'file/ponte/modulo.php')


def main():
    versione = leggi_versione()
    if not re.match(r'^\d+\.\d+\.\d+$', versione):
        errore(f'VERSIONE non valida: {versione}')
    cartella = os.path.join(REPO, 'releases', 'cms')
    dest = os.path.join(cartella, f'{NOME_PRODOTTO}-{versione}.zip')
    file = scrivi_prodotto(versione, dest)
    manca = [f for f in LICENZE_FILE if f not in file and not f.startswith(CONSOLE)]
    if manca:
        errore('mancano nel prodotto i file delle licenze: ' + ', '.join(manca))
    if any(f.startswith('addon/licenze-vendita/') for f in file):
        errore('l\'addon della vendita delle licenze è finito nello zip del prodotto (sta in sito-plumecms/addon/)')
    if any(f.startswith(CONSOLE) for f in file):
        errore('l\'addon della console Hubble è finito nello zip del prodotto')
    print(f'{os.path.relpath(dest, REPO)}: {len(file)} file, {os.path.getsize(dest) // 1024} KB')
    for a in AVVISI: print('avviso:', a)
    # Regola di Danilo (29 novembre 2026): lo zip per la console Hubble si chiama hubble.plumecms-<versione>.zip, in una cartella sua.
    # 2.47.0: non più una copia dello zip completo, ma lo zip completo più l'addon della console (il prodotto non lo porta più),
    # firmato come gli altri. Con --aggiornamento anche il pacchetto di aggiornamento della console, che hubble.plumecms.it chiede
    # al sito ufficiale (serie hubble.plumecms-ultima-aggiornamento, includes/versione-nuova.php).
    cartella_h = os.path.join(REPO, 'releases', 'hubble')
    os.makedirs(cartella_h, exist_ok=True)
    dest_h = os.path.join(cartella_h, f'hubble.plumecms-{versione}.zip')
    file_h = scrivi_prodotto(versione, dest_h, console=True)
    if not any(f.startswith(CONSOLE) for f in file_h):
        errore('nello zip della console manca l\'addon hubble')
    print(f'{os.path.relpath(dest_h, REPO)}: lo zip per hubble.plumecms.it, {len(file_h)} file, {os.path.getsize(dest_h) // 1024} KB')
    if '--aggiornamento' in sys.argv:
        dest2 = os.path.join(cartella, f'{NOME_PRODOTTO}-{versione}-aggiornamento.zip')
        scrivi_aggiornamento(versione, file, dest2)
        print(f'{os.path.relpath(dest2, REPO)}: pacchetto per il pannello Aggiornamenti, {os.path.getsize(dest2) // 1024} KB')
        dest2_h = os.path.join(cartella_h, f'hubble.plumecms-{versione}-aggiornamento.zip')
        scrivi_aggiornamento(versione, file_h, dest2_h, console=True)
        print(f'{os.path.relpath(dest2_h, REPO)}: pacchetto di aggiornamento della console Hubble, {os.path.getsize(dest2_h) // 1024} KB')


# ---------------------------------------------------------------------------------------------------------------
# --sito: il pacchetto di aggiornamento per il sito con il modulo suo (il CMS sta in /new/, le immagini in wp-content/uploads).
# Due zip, perche un pacchetto lo applica il motore GIA installato (trappola in CLAUDE.md): quello di prima della 1.1.3
# accetta come file nascosto solo root/.htaccess e rifiuterebbe tutto il pacchetto per un new/.htaccess.
#   <nome>.zip    i file di cms/ cambiati o nuovi dopo <commit>, sotto new/; i file SQL cms/sql/<giorno>-*.sql
#                 citati in SQL_SITO; in "elimina" i vecchi percorsi dei file spostati (rinominati) che nessuno usa piu.
#   <nome>-b.zip  new/.htaccess (cms/.htaccess) e uploads/.htaccess (install/esempi/htaccess-uploads.txt).
# Fuori: install/ (l'installatore non serve a un sito gia installato e lasciarlo raggiungibile e un rischio), docs/,
# sql/ (tranne SQL_SITO), tools/, logs/, aggiornamenti/, data/, README.md, INSTALLA.md, .gitignore, config.local.php.
# ---------------------------------------------------------------------------------------------------------------
SITO_ESCLUDI_PREFISSI = ('install/', 'docs/', 'sql/', 'tools/', 'logs/', 'aggiornamenti/', 'data/', 'test/', 'test-definizioni/')
SITO_ESCLUDI_FILE = {'README.md', 'INSTALLA.md', '.gitignore', 'includes/config.local.php', '.htaccess'}
SITO_HTACCESS = {'new/.htaccess': '.htaccess', 'uploads/.htaccess': 'install/esempi/htaccess-uploads.txt'}


def git(*arg):
    import subprocess
    return subprocess.run(['git', '-C', REPO, *arg], check=True, capture_output=True, text=True).stdout


def sito(da, nome):
    import shutil, subprocess, tempfile
    # Confronto fra <commit> e i file sul disco (anche quelli non ancora committati, e i nuovi non tracciati).
    righe = [r.split('\t') for r in git('diff', '--name-status', '-M', da, '--', 'cms').splitlines() if r]
    righe += [['A', r] for r in git('ls-files', '--others', '--exclude-standard', '--', 'cms').splitlines() if r]
    if git('status', '--porcelain', '--', 'cms', 'tools').strip():
        print('avviso: ci sono modifiche non committate in cms/ o tools/: il pacchetto prende i file dal disco')
    file, elimina = [], []
    for r in righe:
        stato, percorsi = r[0], r[1:]
        nuovo = percorsi[-1][len('cms/'):]
        if stato.startswith('R'):
            vecchio = percorsi[0][len('cms/'):]
            if not vecchio.startswith(SITO_ESCLUDI_PREFISSI):
                elimina.append('new/' + vecchio)
        if stato.startswith('D'):
            print(f'avviso: {nuovo} tolto dal repository: valuta a mano se va in "elimina"')
            continue
        if nuovo.startswith(SITO_ESCLUDI_PREFISSI) or nuovo in SITO_ESCLUDI_FILE or nuovo.endswith(('.log', '.pyc')):
            continue
        if os.path.basename(nuovo) == '.htaccess':
            errore(f'{nuovo}: un .htaccess fuori da quelli previsti in SITO_HTACCESS')
        file.append(nuovo)
    # VERSIONE e CHANGELOG.md servono alla pagina Informazioni anche se non sono cambiati
    for f in ('VERSIONE', 'CHANGELOG.md'):
        if f not in file: file.append(f)
    # un file ponte non va mai tolto: elimina solo i vecchi percorsi che non esistono piu nel repository
    elimina = [e for e in elimina if not os.path.exists(os.path.join(SITE, e[len('new/'):]))]
    sql = sorted(f for f in os.listdir(os.path.join(SITE, 'sql')) if f.startswith(nome[:10]) and f.endswith('.sql'))
    versione = leggi_versione()
    cartella = os.path.join(REPO, 'releases', 'pacchetti')
    lavoro = tempfile.mkdtemp(prefix='pacchetto-sito-')
    try:
        for parte, elenco in (('a', file), ('b', None)):
            base = os.path.join(lavoro, parte)
            os.makedirs(base)
            if parte == 'a':
                for rel in elenco:
                    with open(os.path.join(SITE, rel), 'rb') as f:
                        dati = f.read()
                    if re.search(rb'[\xf0-\xf4][\x80-\xbf]{3}', dati) and rel.endswith(('.php', '.sql', '.json')):
                        AVVISI.append(f'carattere a 4 byte in {rel}')
                    os.makedirs(os.path.dirname(os.path.join(base, 'file', rel)), exist_ok=True)
                    shutil.copy2(os.path.join(SITE, rel), os.path.join(base, 'file', rel))
                os.makedirs(os.path.join(base, 'sql'))
                for q in sql:
                    shutil.copy2(os.path.join(SITE, 'sql', q), os.path.join(base, 'sql', q))
                manifest = {
                    'nome': f'CMS {versione}: nucleo, modulo del sito, versioni, menu Editor, sicurezza',
                    'descrizione': f'Porta il sito alla versione {versione} del CMS: il pannello diventa un nucleo piu il modulo del sito, '
                                   'arrivano Versioni, il menu Editor, la pagina Sicurezza (2FA, blocco dei tentativi, CSP) e Il mio accesso. '
                                   'Va applicato dopo il pacchetto 15. Subito dopo, il pacchetto ' + nome + '-b.',
                    'creato': __import__('datetime').date.today().isoformat(),
                    'file': [{'da': f'file/{rel}', 'a': f'new/{rel}'} for rel in elenco],
                    'sql': [f'sql/{q}' for q in sql],
                    'elimina': elimina,
                    'note': 'Solo codice e una impostazione: la CSP parte in "solo rapporto". Tabelle e colonne nuove si creano da sole al primo uso. '
                            'Il sito pubblico resta identico. Dopo: carica e applica ' + nome + '-b.zip (i .htaccess).',
                }
            else:
                for dest, src in SITO_HTACCESS.items():
                    os.makedirs(os.path.join(base, 'file'), exist_ok=True)
                    shutil.copy2(os.path.join(SITE, src), os.path.join(base, 'file', dest.replace('/', '-')))
                manifest = {
                    'nome': f'CMS {versione}, parte b: i divieti del web server (.htaccess)',
                    'descrizione': 'Scrive new/.htaccess (dal web non si leggono includes, logs, moduli, cron, config, documenti) e '
                                   'wp-content/uploads/.htaccess (nella cartella delle immagini PHP non si esegue). Solo dopo ' + nome + '.zip.',
                    'creato': __import__('datetime').date.today().isoformat(),
                    'file': [{'da': 'file/' + d.replace('/', '-'), 'a': d} for d in SITO_HTACCESS],
                    'note': 'Lo accetta solo il pannello aggiornato dal pacchetto ' + nome + '.zip: se dice "Destinazione non ammessa", applica prima quello.',
                }
            with open(os.path.join(base, 'manifest.json'), 'w', encoding='utf-8') as f:
                json.dump(manifest, f, ensure_ascii=False, indent=1)
            dest = os.path.join(cartella, nome + ('' if parte == 'a' else '-b') + '.zip')
            subprocess.run([sys.executable, os.path.join(QUI, 'pacchetto.py'), base, dest], check=True)
    finally:
        shutil.rmtree(lavoro, ignore_errors=True)
    print(f'{len(file)} file, {len(sql)} SQL ({", ".join(sql) or "nessuno"}), {len(elimina)} da togliere')
    for a in AVVISI: print('avviso:', a)


if __name__ == '__main__':
    if len(sys.argv) >= 4 and sys.argv[1] == '--sito':
        sito(sys.argv[2], sys.argv[3])
    else:
        main()
