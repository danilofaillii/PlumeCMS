#!/usr/bin/env python3
"""
Il sito di plumeCMS (27 ottobre 2026), fatto con plumeCMS: pagine dell'editor, stile, header, footer e menu
in un pacchetto per il pannello Aggiornamenti (motore 1.2.3 o successivo).

Prima di lanciarlo:
  python3 tools/cms-pacchetto.py --aggiornamento     (gli zip del CMS da offrire)
  node tools/manuali-pdf.js                          (i manuali in PDF: cinque volumi d'uso e i temi)

uso: python3 sito-plumecms/costruisci.py [--schermate <cartella di png>] [--max-kb <KB>]
  --schermate rifà le immagini di sito-plumecms/immagini/ dalle schermate (vedi schermate.js).
  --max-kb    il peso massimo di ogni parte (dal 2.1.0 predefinito 200000 KB: un pacchetto solo). Con un limite basso,
              per un server che accetta file piccoli, il pacchetto si divide in parti come prima della 2.1.0.
Scrive releases/sito/sito-plumecms-<versione>.zip (con --max-kb basso: ...-parte-<k>-di-<n>.zip, da caricare in ordine).
Di solito non si carica da solo: tools/consegna.py lo unisce all'aggiornamento del CMS in un pacchetto unico.

Il pacchetto, applicato a un plumeCMS: nome e descrizioni del sito, Stile del sito, header e footer (predefiniti),
menu Principale e Piede, le pagine home, funzionalita, temi, documentazione, installazione, scarica,
domande-frequenti, plumecms-wordpress (2.35.0), console-hubble (2.44.0); SEO e AEO (voce "seo": nome nei titoli, descrizione, Organizzazione, Persona); i file da scaricare in uploads/scaricabili/ (si aprono da /scarica/<nome>/) e le immagini
in uploads/plumecms/. Le altre pagine del sito restano dove sono, fuori dal menu.
"""
import hashlib
import json
import os
import shutil
import subprocess
import re
import sys
import zipfile

QUI = os.path.dirname(os.path.abspath(__file__))
RADICE = os.path.dirname(QUI)
V = open(os.path.join(RADICE, 'cms', 'VERSIONE')).read().strip()
REL = os.path.join(RADICE, 'releases')
IMG = os.path.join(QUI, 'immagini')
U = '/uploads/plumecms/'          # dove finiscono le immagini sul sito
ZIP = f'plumecms-{V}'
ZIP_AGG = f'plumecms-{V}-aggiornamento'
# Dalla 1.2.5 le pagine non scrivono la versione: la prende il sito dall'ultimo zip caricato in Download (serie
# plumecms-ultima). Per pubblicare una versione nuova basta caricare plumecms-X.Y.Z.zip dalla pagina Download.
VU = '{versione:plumecms-ultima}'
SERIE, SERIE_AGG = 'plumecms-ultima', 'plumecms-ultima-aggiornamento'


def errore(msg):
    print('ERRORE: ' + msg)
    sys.exit(1)


# ------------------------------------------------------------------ mattoni dell'editor
def nid(*pezzi):
    """Id stabili (4-12 caratteri a-z0-9): la stessa pagina ricostruita ha gli stessi id, e le versioni si confrontano bene."""
    return 'p' + hashlib.sha1('/'.join(map(str, pezzi)).encode()).hexdigest()[:9]


class Pagina:
    def __init__(self, slug):
        self.slug = slug
        self.sezioni = []

    def sezione(self, colonne, tablet=None, telefono=None, **imp):
        """colonne: elenco di (larghezza in %, [widget]) oppure di [widget] (larghezze uguali).
        tablet, telefono (3.3.1): la larghezza delle colonne su tablet e telefono, se non va bene quella di partenza."""
        n = len(self.sezioni)
        figli = []
        for i, c in enumerate(colonne):
            larg, widget = c if isinstance(c, tuple) else (round(100 / len(colonne), 2), c)
            t_ = (tablet[i] if isinstance(tablet, list) else tablet) if tablet is not None else (100 if len(colonne) > 2 and larg < 50 else larg)
            m_ = (telefono[i] if isinstance(telefono, list) else telefono) if telefono is not None else 100
            figli.append({'id': nid(self.slug, n, i), 'tipo': 'colonna',
                          'impostazioni': {'larghezza': {'d': larg, 't': t_, 'm': m_}},
                          'figli': [{'id': nid(self.slug, n, i, k), 'tipo': w[0], 'impostazioni': w[1]} for k, w in enumerate(widget)]})
        self.sezioni.append({'id': nid(self.slug, n), 'tipo': 'sezione', 'impostazioni': imp, 'figli': figli})
        return self

    def albero(self):
        return {'versione': 1, 'elementi': self.sezioni}


def w(tipo, **imp):
    return (tipo, imp)


def spazi(sopra, sotto, m_sopra=None, m_sotto=None):
    return {'spazio_sopra': {'d': sopra, 'm': m_sopra if m_sopra is not None else min(sopra, 48)},
            'spazio_sotto': {'d': sotto, 'm': m_sotto if m_sotto is not None else min(sotto, 48)}}


def titolo(testo, occhiello='', sotto='', livello='h2', centro=False, **imp):
    d = dict(testo=testo, occhiello=occhiello, sottotitolo=sotto, livello=livello, **imp)
    if centro:
        d['allineamento'] = {'d': 'center'}
    return w('titolo', **d)


def ricco(*paragrafi):
    """Paragrafi in HTML semplice (p, ul, strong, a, code): l'editor li ripulisce comunque."""
    return w('testo', contenuto=''.join(p if p.startswith('<') else f'<p>{p}</p>' for p in paragrafi))


def pulsanti(*voci, centro=False):
    d = {'voci': [{'testo': t, 'link': l, 'stile': s, 'nuova': False} for t, l, s in voci]}
    if centro:
        d['allineamento'] = {'d': 'center'}
    return w('pulsanti', **d)


def immagine(nome, alt, didascalia=''):
    return w('immagine', immagine=U + nome, alt=alt, didascalia=didascalia)


def tinta():
    """Una fascia con lo sfondo secondario, per alternare le sezioni."""
    return {'sfondo': 'colore', 'colore_sfondo': 'globale:sfondo-2'}


# ------------------------------------------------------------------ SEO e AEO delle pagine (2.35.0, audit di plumecms.it)
# "In breve" (40-60 parole, la frase che definisce: le AI citano le definizioni) e la parola chiave di ogni pagina. Vanno nei
# campi della pagina (tldr, keyword: sito_importa_pagina dalla 2.35.0); la home mostra il suo anche sotto l'apertura.
IN_BREVE = {
    'home': 'plumeCMS è un CMS italiano gratuito scritto in PHP e MySQL, con blocchi in più a pagamento solo se servono. Ha dentro editor visuale, temi, '
            'newsletter con automazioni, SEO e AEO, undici addon e il collegamento con le AI come Claude e ChatGPT. Si installa su un '
            'normale hosting in cinque minuti, dal browser.',
    'funzionalita': 'plumeCMS ha già dentro otto cose che gli altri CMS non hanno: la tua AI collegata che lavora in bozza, pagine '
                    'che cambiano da sole per data e ora, una console per tutti i tuoi siti, il CRM, aggiornamenti che '
                    'tornano indietro se sbagliano, correzioni automatiche, una SEO pensata anche per le AI e 162 widget. Niente plugin.',
    'temi': 'plumeCMS ha trentuno temi pronti, dalle quattro stagioni ai dieci per chi insegna e ai dieci per le arti marziali. Un tema cambia colori, '
            'caratteri, pulsanti, header e footer; pagine, articoli, menu e immagini restano dove sono. Prima lo guardi in '
            'anteprima, poi lo attivi con un clic. Il manuale dei temi spiega come costruirne uno tuo.',
    'documentazione': 'plumeCMS ha i manuali in PDF, gratuiti. Il manuale d\'uso è in cinque volumi: generale, editor e widget, '
                      'marketing e addon, CRM, sicurezza e aggiornamenti, con esempi veri, schermate e checklist. Il manuale dei temi '
                      'spiega come costruire un tema da zero. Sono anche dentro lo zip, nella cartella docs.',
    'installazione': 'plumeCMS si installa in circa cinque minuti su un normale hosting con PHP 8.2 e MySQL 8 o MariaDB 10.6. Carichi '
                     'lo zip nella cartella del sito, apri l\'indirizzo nel browser e l\'installatore ti guida in cinque passi: '
                     'requisiti, database, sito e amministratore, installazione, fine. Il sito parte pulito: i siti pronti si caricano in bozza dalla dashboard.',
    'scarica': 'plumeCMS si scarica e si usa gratis; solo alcuni blocchi in più si sbloccano con una licenza. Lo zip completo '
               'serve per un sito nuovo; il pacchetto di aggiornamento è per chi ha già plumeCMS e si carica dal pannello, con la '
               'copia di sicurezza prima. Con lo zip ci sono anche i manuali in PDF.',
    'domande-frequenti': 'Le risposte alle domande più frequenti su plumeCMS: quanto costa (niente, con blocchi in più a pagamento), che hosting '
                         'serve (PHP 8.2 e MySQL), come si collega la tua AI, come si aggiorna senza rischi, cosa succede ai contenuti '
                         'quando cambi tema e che differenza c\'è con WordPress. Risposte brevi, con i requisiti veri.',
    'plumecms-wordpress': 'plumeCMS e WordPress sono due CMS gratuiti in PHP e MySQL. plumeCMS ha già dentro editor visuale, newsletter '
                          'con automazioni, form, SEO e AEO e il collegamento con la tua AI, senza plugin. WordPress ha in più un '
                          'ecosistema enorme di temi e plugin, una comunità mondiale e tantissimi professionisti che lo conoscono.',
    'prova-la-demo': 'La demo di plumeCMS è un sito vero, già installato, con il suo pannello: entri con un pulsante, senza password e '
                     'senza installare niente, e provi editor, pagine, temi, newsletter e SEO. Ogni ora torna come nuovo. Restano spente '
                     'solo le cose che toccano il server o partono verso fuori, come le email e gli aggiornamenti.',
    'console-hubble': 'Hubble è la console gratuita per chi segue più siti fatti con plumeCMS, anche su hosting diversi. In una pagina '
                      'vedi aggiornamenti, sicurezza, visite, motori di ricerca, sito online e certificato di ognuno, e ricevi un\'email '
                      'quando qualcosa non va. Il sito si collega con un codice e manda solo numeri tecnici, mai i dati dei visitatori.',
}
# La descrizione generale del sito e dell'Organizzazione (SEO e AEO), la stessa della home.
IN_BREVE_SITO = 'plumeCMS è un CMS italiano gratuito in PHP e MySQL: editor visuale, temi, SEO, newsletter e AI collegata già dentro. Online in 5 minuti.'
PAROLA_CHIAVE = {'home': 'CMS italiano', 'funzionalita': 'funzionalità CMS', 'temi': 'temi CMS', 'documentazione': 'manuale CMS',
                 'installazione': 'installare un CMS', 'scarica': 'CMS gratuito', 'domande-frequenti': 'plumeCMS',
                 'plumecms-wordpress': 'alternativa a WordPress', 'console-hubble': 'console per più siti',
                 'prova-la-demo': 'demo CMS'}


def seo_pagina(slug, **campi):
    """I campi SEO della pagina nel JSON del pacchetto: In breve, parola chiave e, se c'è, il resto (seo_schema...)."""
    return dict(tldr=IN_BREVE[slug], keyword=PAROLA_CHIAVE[slug], **campi)


def leggi_anche(*voci):
    """In fondo a una pagina: due o tre link utili, con il widget Pulsanti a filo (2.35.0, "Leggi anche" dell'audit)."""
    return [titolo('Leggi anche', livello='h3', centro=True), pulsanti(*[(t, l, 'filo') for t, l in voci], centro=True)]


# ------------------------------------------------------------------ le pagine
def home():
    p = Pagina('home')
    p.sezione([[w('hero', disposizione='copertina',
                  occhiello=f'plumeCMS {VU} · PHP e MySQL',
                  titolo='Il tuo sito, *leggero come una piuma.*',
                  testo='Un CMS con l\'editor visuale a sezioni e colonne, i temi, la SEO e la newsletter già dentro. '
                        'Lo carichi sul server, apri il browser, rispondi a cinque domande. Il resto è il tuo sito.',
                  pulsanti=[{'testo': 'Scarica plumeCMS', 'link': '/scarica/', 'stile': 'viola'},
                            {'testo': 'Guarda cosa sa fare', 'link': '/funzionalita/', 'stile': 'filo'}],
                  # La piuma disegnata da copertina.js, a colori (naturale: il velo colorato la farebbe grigia),
                  # con lo zoom lento che la fa respirare (fermo per chi chiede meno movimento, sito.css).
                  immagine=U + 'copertina.webp', onda_mostra=False, etichetta_onda='', barre=[],
                  foto_trattamento='naturale', foto_effetto='zoom')]], **spazi(64, 72))
    # 2.35.0: la frase che definisce, subito sotto l'apertura (l'apertura resta quella del sito: tieni_apertura tocca solo la prima sezione).
    p.sezione([[ricco(f'<p><strong>In breve.</strong> {IN_BREVE["home"]}</p>')]], larghezza='stretta', **spazi(40, 8))
    # Il mondo di prima: il problema in cui ci si riconosce.
    p.sezione([(45, [titolo('Volevi un sito. *Ti sei ritrovato a fare il meccanico.*', 'Ti suona familiare?',
                            'Si parte con un\'idea chiara e si finisce la domenica pomeriggio a capire perché un aggiornamento '
                            'ha rotto il modulo dei contatti. Non è colpa tua: è il peso che ti porti dietro.')]),
               (55, [w('elenco_icone', voci=[
                   {'testo': 'Dieci plugin per fare tre cose', 'icona': 'croce-cerchio', 'link': ''},
                   {'testo': 'Un aggiornamento che ne rompe un altro', 'icona': 'croce-cerchio', 'link': ''},
                   {'testo': 'Il tema che costa più del sito', 'icona': 'croce-cerchio', 'link': ''},
                   {'testo': 'La pagina che si apre in sei secondi', 'icona': 'croce-cerchio', 'link': ''},
                   {'testo': 'Un pannello che sembra la cabina di un aereo', 'icona': 'croce-cerchio', 'link': ''}],
                   divisore=True)])],
              allineamento_verticale='center', **tinta(), **spazi(72, 72))
    # La svolta.
    p.sezione([[w('frase', testo='Un sito non dovrebbe pesare più di quello che hai da dire. *plumeCMS nasce da qui.*',
                  autore='Danilo Failli')]], larghezza='stretta', **spazi(72, 40))
    # La strada.
    p.sezione([[titolo('Dallo zip al sito online, *in cinque passi.*', 'La strada', centro=True),
                w('passi', voci=[
                    {'titolo': 'Scarichi lo zip', 'testo': 'Un file solo, poco più di un megabyte. Dentro c\'è tutto: niente da installare a parte.'},
                    {'titolo': 'Lo carichi sul server', 'testo': 'Nella radice del sito o in una cartella, con il gestore dei file del tuo hosting. Basta un hosting con PHP 8.2 e MySQL.'},
                    {'titolo': 'Apri il browser', 'testo': 'L\'installatore ti fa cinque domande: database, nome del sito, il tuo utente. Due minuti, caffè compreso.'},
                    {'titolo': 'Scegli il vestito', 'testo': 'Trentuno temi pronti: Cosmo, Aria, Bottega, le quattro stagioni, quattro tinte piene, dieci per chi insegna e dieci per le arti marziali. Un clic e il sito cambia aspetto. I tuoi testi restano dove sono.'},
                    {'titolo': 'Scrivi e pubblica', 'testo': 'Trascini sezioni, colonne e widget, guardi l\'anteprima, premi Pubblica. Se sbagli, torni indietro: ogni modifica resta nelle versioni.'}]),
                pulsanti(('Guarda l\'installatore, passo per passo', '/installazione/#passi', 'filo'), centro=True)]],
              **spazi(48, 72))
    p.sezione([[w('numeri', colonne={'d': 4, 't': 2, 'm': 2}, voci=[{'valore': '5', 'etichetta': 'passi per installarlo'}, {'valore': '162', 'etichetta': 'widget nell\'editor'},
                                  {'valore': '31', 'etichetta': 'temi pronti da indossare'}, {'valore': '0', 'etichetta': 'plugin da tenere aggiornati'}])]],
              **tinta(), **spazi(56, 56))
    # Le armi del viaggio: cosa c'è dentro.
    funzioni = [
        ('pennello', 'Editor visuale', 'Sezioni, colonne e 162 widget, con le schede Contenuto, Stile e Avanzate per ogni elemento. Vedi quello che fai mentre lo fai.', '/funzionalita/#editor'),
        ('tavolozza', 'Temi', 'Trentuno temi pronti e un manuale per disegnarti il tuo. Il tema cambia l\'aspetto, mai i contenuti.', '/temi/'),
        ('storia', 'Versioni', 'Ogni salvataggio lascia una versione: la confronti, la guardi in anteprima, ci torni con un clic.', '/funzionalita/#editor'),
        ('grafico-su', 'SEO e AEO', 'Sitemap, robots, dati strutturati, llms.txt, IndexNow e Search Console. Per Google e per le intelligenze artificiali.', '/funzionalita/#seo'),
        ('email', 'Newsletter, form e social', 'Iscrizioni con doppia conferma, campagne, automazioni, form e popup. E ogni mattina i post pronti per i social.', '/funzionalita/#newsletter'),
        ('scudo-spunta', 'Sicurezza', 'Due fattori, blocchi contro i tentativi, CSP, pacchetti firmati. Messo alla prova con più di 500 attacchi.', '/funzionalita/#sicurezza'),
    ]
    riq = lambda f: w('riquadro_icona', icona=f[0], titolo=f[1], testo=f[2], link={'url': f[3], 'nuova': False}, livello='h3', vista='impilata', allineamento={'d': 'left'})
    p.sezione([[titolo('Tutto quello che serve, *già dentro.*', 'Nello zaino', 'Niente da installare a parte, niente abbonamenti da ricordare.', centro=True)]], **spazi(80, 8))
    p.sezione([[riq(funzioni[0])], [riq(funzioni[1])], [riq(funzioni[2])]], **spazi(24, 0))
    p.sezione([[riq(funzioni[3])], [riq(funzioni[4])], [riq(funzioni[5])]], **spazi(24, 40))
    # 2.48.0, richiesta di Danilo: "aggiungiamo Hubble all'home page di plumecms". Una fascia vera nella lingua delle altre (come la
    # fascia delle AI in Funzionalità: titolo con occhiello, punti, pulsanti viola e a filo, schermata accanto) al posto della riga
    # della 2.44.0. La griglia dei sei riquadri sopra resta com'è. Niente prezzi: solo "gratis fino a 3 siti".
    p.sezione([(45, [titolo('Tutti i tuoi siti, *in un solo posto.*', 'Per chi segue più siti',
                            'Hubble è la console gratuita di plumeCMS per chi cura i siti dei clienti, anche su hosting diversi. Una pagina sola, e sai subito quale sito ha bisogno di te.'),
                     ricco('<ul><li><strong>Aggiornamenti anche di notte</strong>: vedi chi è indietro, aggiorni con un clic e sai com\'è andato l\'aggiornamento automatico.</li>'
                           '<li><strong>Il bordo rosso</strong>: un sito che ha qualcosa da sistemare si vede subito, con scritto in parole semplici cosa non va e cosa fare.</li>'
                           '<li><strong>Il rapporto del mese</strong> per ogni cliente, con il tuo logo: lo stampi, lo mandi o parte da solo.</li>'
                           '<li><strong>Il cliente guarda e basta</strong>: gli dai un accesso in sola lettura al suo sito, e non tocca niente.</li>'
                           '<li><strong>Cresci quando vuoi</strong>: più siti e il marchio della tua agenzia si sbloccano con una licenza, attivata dal sito in un minuto.</li></ul>',
                           '<p><strong>Gratis fino a 3 siti.</strong></p>'),
                     pulsanti(('Scopri Hubble', '/console-hubble/', 'viola'), ('Crea un account gratuito', HUBBLE_REGISTRATI, 'filo'))]),
               (55, [immagine('console-elenco.webp', 'Hubble: i siti di un tecnico con i sei semafori, e il bordo rosso sul sito che ha qualcosa da sistemare')])],
              allineamento_verticale='center', ancora='hubble', **tinta(), **spazi(72, 72))
    # Il ritorno.
    p.sezione([[w('invito_libero', icona='razzo', titolo='Il tuo sito può essere online stasera.', livello='h2',
                  testo='Scarica plumeCMS, caricalo sul server e rispondi a cinque domande. Se ti blocchi c\'è il manuale d\'uso, '
                        'in cinque volumi con le schermate.',
                  pulsante_testo='Scarica plumeCMS', link={'url': '/scarica/', 'nuova': False})]],
              # 2.48.0: senza la tinta, perché sopra ora c'è la fascia di Hubble con la tinta (le fasce si alternano).
              larghezza='stretta', **spazi(72, 72))
    # 2.18.0, regola di Danilo: "ogni volta che aggiorniamo la versione lascia la hero dell'home page così com'è". Con
    # tieni_apertura il pannello (dalla 2.18.0) tiene la prima sezione della home del sito, se ha un'Apertura e la home viene da un pacchetto.
    return dict(slug='home', titolo='plumeCMS', tieni_apertura=True, struttura=p.albero(),
                seo_titolo='plumeCMS, il CMS italiano leggero con editor visuale',
                seo_descrizione='plumeCMS è un CMS italiano gratuito in PHP e MySQL: editor visuale, temi, SEO, newsletter e AI collegata già dentro. Online in 5 minuti.',
                # 2.35.0: i dati per Google "Programma" (SoftwareApplication). La versione la scrive il sito dall'ultimo zip del Download.
                **seo_pagina('home', seo_schema={'tipo': 'programma', 'programma': {
                    'nome': 'plumeCMS', 'versione': VU, 'categoria': 'WebApplication', 'sistema': 'Server web con PHP 8.2 e MySQL',
                    'prezzo': '0', 'valuta': 'EUR', 'licenza': '/licenze/licenza/', 'download': f'/scarica/{SERIE}/',
                    'requisiti': 'PHP 8.2 o più nuovo, MySQL 8 oppure MariaDB 10.6, limite di caricamento di almeno 8 MB'}}))


# 3.3.1, richiesta di Danilo (7 dicembre 2026): "Stravolgi la pagina funzionalità inserendo le cose pazzesche che non esistono sugli
# altri CMS", dalla tavola che ha approvato (https://claude.ai/artifact/T8spZa2AGJYygvZ1VecNr6). La pagina sono otto fasce, una per
# ogni cosa che gli altri CMS non hanno dentro (ognuna con tre punti, il riquadro "Di solito" e la schermata vera del pannello), più
# le dieci tessere delle cose di sempre. Regola nuova (proposta in docs-sviluppo/3.3.1/claude.md): una funzione nuova entra in una
# fascia o in una tessera, mai una fascia nuova senza Danilo. Mai nomi di altri prodotti: si dice "gli altri CMS".
# Ancore: le otto fasce (ai, palinsesto, hubble, crm, aggiornamenti, si-corregge, seo, editor); la home rimanda anche a #newsletter e
# #sicurezza, che ora sono due tessere.
OTTO = [
    # (ancora, occhiello, titolo, testo, [tre punti], di solito, immagine, alt, sottotitolo dell'indice)
    ('ai', '01 · AI collegate', 'La tua AI entra nel sito. *Tu tieni le chiavi.*',
     'Colleghi la tua intelligenza artificiale con un indirizzo e un clic. Legge tutto il sito, fa l\'audit, scrive nel tuo stile.',
     ['<strong>Sempre in bozza</strong>: le pagine nuove le pubblichi tu, nessuna impostazione lo cambia.',
      '<strong>Proposte da approvare</strong>: quello che è già online lo cambia solo con un prima e dopo.',
      '<strong>Impara come scrivi</strong> dagli articoli che hai già.'],
     'copi e incolli fra la chat e il pannello, una pagina alla volta.',
     'ai-collegate.webp', 'plumeCMS: il menu proposto dalla AI accanto a quello di oggi, da approvare con un clic',
     'La tua AI lavora nel sito', 'e non pubblica mai da sola'),
    ('palinsesto', '02 · Palinsesto', 'Le pagine *vanno in onda da sole.*',
     'Prepari la home della serata speciale, i Contatti delle ferie, il pranzo della domenica. Dici quando escono e plumeCMS le cambia '
     'all\'ora giusta, poi rimette la pagina di sempre.',
     ['<strong>Date e fasce orarie</strong>, come un palinsesto televisivo.',
      '<strong>Guarda il sito il giorno...</strong> e vedi come sarà.',
      '<strong>Per Google non cambia niente</strong>: indirizzo e titolo restano quelli.'],
     'la sveglia alle 23:59 per cambiare la home a mano.',
     'palinsesto.webp', 'plumeCMS: il palinsesto delle pagine, con le versioni della home e dei Contatti sul calendario a barre',
     'Pagine che cambiano da sole', 'per data e per ora'),
    ('hubble', '03 · Hubble', 'Dieci siti, *una sola console.*',
     'Per chi segue i siti di altri: online, certificato, spazio, aggiornamenti, accessi strani, anche su hosting diversi. Due modi: Insieme mostra i sei controlli di tutti i siti, Sito apre un sito con i semafori, cosa fare e la cronologia; Ctrl+K cerca siti e comandi.',
     ['<strong>Aggiorna i selezionati</strong> o tutti insieme.',
      '<strong>Il rapporto del mese</strong> per il cliente, col tuo marchio.',
      '<strong>Gratis fino a 3 siti.</strong>'],
     'dieci pannelli, dieci password, dieci aggiornamenti a mano.',
     'console-insieme.webp', 'Hubble, Insieme: i numeri, i sei controlli di tutti i siti e le cose da fare adesso',
     'Tutti i tuoi siti in una console', 'aggiornati con un clic'),
    ('crm', '04 · CRM', 'Chi compila un form *diventa un cliente*, senza esportare niente.',
     'Contatti, trattative, attività e preventivi stanno nello stesso sito di newsletter e form. I commerciali lavorano dal telefono, '
     'senza entrare nel pannello. E i contatti arrivano anche da altri programmi, con le chiavi che decidi tu.',
     ['<strong>Preventivi accettati online</strong>, con numero e firma del testo.',
      '<strong>Chi è sul sito adesso</strong>, se ha aperto la tua email.',
      '<strong>L\'area dei commerciali</strong> sul telefono, come un\'app.'],
     'il sito da una parte, il CRM in abbonamento dall\'altra, e un collegamento che si rompe.',
     'crm-telefono.webp', 'plumeCMS: l\'area dei commerciali sul telefono, con la giornata di oggi e il calendario del mese',
     'Il CRM dentro il sito', 'con i preventivi firmati online'),
    ('aggiornamenti', '05 · Aggiornamenti', 'Si aggiorna di notte. *E se sbaglia, torna indietro.*',
     'Alle 3 il sito si aggiorna da solo: controlla prima, controlla dopo, e se qualcosa non va rimette com\'era e ti scrive. I pacchetti '
     'sono firmati, i file del CMS sorvegliati, e il codice scritto apposta per il sito si vede e si ferma con un clic.',
     ['<strong>Copia prima di ogni aggiornamento</strong>, ripristino in un clic.',
      '<strong>Cambia database</strong> dal pannello, senza fermare il sito per ore.',
      '<strong>Pulizia</strong> con il peso di ogni cosa che si può togliere.'],
     'aggiorni, si rompe, e passi la sera a capire quale plugin è stato.',
     'aggiornamenti-auto.webp', 'plumeCMS: gli aggiornamenti automatici di notte, con la copia prima, il controllo dopo e il ritorno indietro',
     'Si aggiorna e si ripara', 'torna indietro da solo se qualcosa va storto'),
    ('si-corregge', '06 · Il sito si corregge', 'Gli errori che non vedi, *li sistema lui.*',
     'Un colore che non si legge viene corretto da solo. Una volta a settimana controlla l\'accessibilità di ogni pagina e prepara la dichiarazione da pubblicare. La Partita IVA e l\'informativa sui cookie escono in ogni pagina. Le foto da 5 MB '
     'diventano leggere al caricamento. Le pagine per zona non si pubblicano finché non le hai scritte davvero.',
     ['<strong>Contrasto corretto</strong> con l\'avviso in Stile del sito.',
      '<strong>Dati di legge</strong> in fondo a ogni pagina.',
      '<strong>Niente pagine vuote tutte uguali</strong> per la SEO locale.'],
     'te ne accorgi quando arriva il rapporto di un\'agenzia, o un cliente che non riesce a leggere.',
     'controllo-sito.webp', 'plumeCMS: Stile del sito avvisa che un colore non si leggeva e che il sito lo ha corretto da solo',
     'Il sito si corregge da solo', 'contrasto, dati di legge, foto pesanti'),
    ('seo', '07 · SEO e AEO', 'Si fa trovare da Google *e dalle AI che rispondono.*',
     'Quando qualcuno chiede a un\'intelligenza artificiale "chi fa corsi di cucina vicino a me", serve che il sito sia scritto per essere '
     'citato. plumeCMS prepara llms.txt, dati strutturati, risposte brevi e domande frequenti, e ti dice cosa manca.',
     ['<strong>Tabella SEO</strong> di tutto il sito con i semafori.',
      '<strong>Link rotti</strong> trovati e corretti con un clic.',
      '<strong>Sedi e zone</strong> per la ricerca locale.'],
     'un plugin per la SEO, uno per i dati strutturati, e nessuno per le AI.',
     'seo-motori.webp', 'plumeCMS: il controllo che dice se i motori di ricerca e le AI riescono a leggere il sito',
     'Scritto anche per le AI', 'non solo per Google'),
    ('editor', '08 · Editor e widget', '162 widget, *nessuno da comprare.*',
     'Infografiche disegnate, menu del ristorante, prenotazioni, pulsante di pagamento, test e questionari, prima e dopo, orari con '
     '"aperto ora", la ricerca negli articoli mentre scrivi e i pulsanti delle categorie. Tutti nell\'editor visuale, tutti fatti in casa e d\'accordo fra loro.',
     ['<strong>33 aperture diverse</strong> per la prima schermata, sette a tema cielo.',
      '<strong>Test e questionari</strong> con il risultato per email.',
      '<strong>Quando si vede</strong>: un pulsante solo negli orari di apertura.'],
     'un pacchetto di widget a pagamento, che smette di funzionare al primo aggiornamento.',
     'editor-widget.webp', 'plumeCMS: l\'editor visuale con l\'elenco dei widget da trascinare nella pagina',
     '162 widget fatti in casa', 'infografiche disegnate e test'),
]
# Le cose di sempre: (icona, titolo, sottotitolo, ancora). #newsletter e #sicurezza restano perché la home ci rimanda.
TESSERE = [
    ('pennello', 'Editor visuale', 'sezioni, colonne, stile e versioni', ''),
    ('tavolozza', '31 temi', 'per ogni tipo di attività', ''),
    ('email', 'Newsletter', 'campagne, automazioni, segmenti e uno spazio per ogni professionista', 'newsletter'),
    ('blocco-note', 'Form e popup', 'con la doppia conferma', ''),
    ('scudo-spunta', 'Sicurezza', 'due fattori e oltre 1900 attacchi respinti', 'sicurezza'),
    ('puzzle', 'Addon', 'prenotazioni, eventi, corsi, vetrina con la carta e la fattura alle aziende', ''),
    ('condividi', 'Social', 'i post pronti ogni mattina', ''),
    ('copia', 'Copia del sito', 'e ripristino sicuro', ''),
    ('etichetta', 'Il tuo marchio', 'sul pannello, per le agenzie', ''),
    ('bandiera', 'In italiano', 'dal primo all\'ultimo pulsante; dashboard a scelta e sei manuali in PDF dalla barra in alto', ''),
]


def funzionalita():
    p = Pagina('funzionalita')
    p.sezione([[titolo('Le cose che *gli altri CMS non hanno*. Qui sono già dentro.', 'Funzionalità',
                       'Niente plugin da cercare, comprare e tenere d\'accordo fra loro. Otto cose che un sito di solito non sa fare, '
                       'e che plumeCMS fa appena lo installi.', livello='h1'),
                pulsanti(('Scarica plumeCMS', '/scarica/', 'viola'), ('Guarda le otto cose', '#ai', 'filo')),
                # L'indice delle otto cose: otto schede che portano alle fasce.
                w('schede', colonne={'d': 4, 't': 2, 'm': 1}, spazio={'d': {'v': 12, 'u': 'px'}},
                  padding_card={'d': {'sopra': 18, 'destra': 18, 'sotto': 18, 'sinistra': 18, 'u': 'px', 'legati': True}},
                  titolo_tipografia={'dimensione': {'d': {'v': 17, 'u': 'px'}}, 'interlinea': {'d': {'v': 1.25, 'u': ''}}},
                  testo_tipografia={'dimensione': {'d': {'v': 14, 'u': 'px'}}},
                  voci=[{'titolo': f'{o[1][:2]} · {o[8]}', 'testo': o[9], 'link': '#' + o[0], 'invito': 'Guarda', 'evidenza': i == 0}
                        for i, o in enumerate(OTTO)])]],
              **spazi(72, 56))
    # 2.35.0: la frase che definisce, sotto l'apertura.
    p.sezione([[ricco(f'<p><strong>In breve.</strong> {IN_BREVE["funzionalita"]}</p>')]], larghezza='stretta', **spazi(8, 40))
    for i, (ancora, occ, tit, testo, punti, solito, img, alt, _t, _s) in enumerate(OTTO):
        parole = [titolo(tit, occ, testo), ricco('<ul>' + ''.join(f'<li>{x}</li>' for x in punti) + '</ul>'),
                  w('citazione', aspetto='bordo', testo='Di solito: ' + solito, autore='', bordo_colore='#fbbf24',
                    testo_tipografia={'dimensione': {'d': {'v': 15, 'u': 'px'}}, 'peso': '400', 'interlinea': {'d': {'v': 1.5, 'u': ''}},
                                      'famiglia': ''},
                    testo_colore='globale:testo-2')]
        if ancora == 'hubble':
            parole.append(pulsanti(('Scopri Hubble', '/console-hubble/', 'filo')))
        foto = [immagine(img, alt)]
        colonne = [(45, parole), (55, foto)] if i % 2 == 0 else [(55, foto), (45, parole)]
        # Sul telefono le colonne vanno una sotto l'altra: nelle fasce con la foto a sinistra si invertono, così il titolo viene prima.
        p.sezione(colonne, allineamento_verticale='center', ancora=ancora, **({} if i % 2 == 0 else {'inverti_colonne_m': True}),
                  **(tinta() if i % 2 == 0 else {}), **spazi(72, 72))
    # Le cose di sempre, fatte bene: dieci tessere, cinque per riga (due per riga su tablet e telefono).
    riq = lambda t: w('riquadro_icona', icona=t[0], titolo=t[1], testo=t[2], livello='h3', vista='impilata', allineamento={'d': 'left'},
                      **({'ancora': t[3]} if t[3] else {}))
    p.sezione([[titolo('Le cose di sempre, *fatte bene.*', 'E poi, tutto quello che un CMS deve avere', centro=True)]], **spazi(80, 8))
    p.sezione([[riq(t)] for t in TESSERE[:5]], tablet=[50, 50, 50, 50, 100], telefono=[50, 50, 50, 50, 100], spazio_colonne={'d': 16, 'm': 12}, **spazi(24, 0))
    p.sezione([[riq(t)] for t in TESSERE[5:]], tablet=[50, 50, 50, 50, 100], telefono=[50, 50, 50, 50, 100], spazio_colonne={'d': 16, 'm': 12}, **spazi(16, 72))
    p.sezione([[w('invito_libero', icona='download', titolo='Il tuo sito, leggero come una piuma. E con tutto dentro.', livello='h2',
                  testo='Si installa in cinque minuti, su un hosting normale.',
                  pulsante_testo='Scarica plumeCMS', link={'url': '/scarica/', 'nuova': False}),
                pulsanti(('Come si installa', '/installazione/', 'filo'), centro=True)]],
              larghezza='stretta', **tinta(), **spazi(72, 80))
    return dict(slug='funzionalita', titolo='Funzionalità', struttura=p.albero(),
                seo_titolo='Funzionalità di plumeCMS: quello che gli altri CMS non hanno',
                seo_descrizione='AI collegata, pagine che cambiano da sole, CRM, aggiornamenti che tornano indietro e 162 widget: '
                                'le funzionalità che plumeCMS ha già dentro, senza plugin.',
                **seo_pagina('funzionalita'))


def temi():
    p = Pagina('temi')
    p.sezione([[titolo('Cambia vestito al sito, *con un clic.*', 'Temi',
                       'Un tema cambia colori, caratteri, pulsanti, header e footer. Pagine, articoli, menu e immagini restano dove sono. '
                       'Prima lo guardi in anteprima, solo tu; poi decidi.', livello='h1', centro=True)]], larghezza='stretta', **spazi(72, 32))
    t = [('tema-cosmo.webp', 'Cosmo', 'Notte profonda, viola e ciano, titoli che brillano. L\'aspetto di nascita di plumeCMS.'),
         ('tema-aria.webp', 'Aria', 'Chiaro, pulito, un solo blu. Per chi vuole che parlino i contenuti.'),
         ('tema-bottega.webp', 'Bottega', 'Carta crema, titoli con le grazie, terracotta e salvia. Caldo come un laboratorio artigiano.')]
    p.sezione([[immagine(img, 'Il tema ' + n + ' di plumeCMS'), titolo(n, livello='h3'), ricco(d)] for img, n, d in t], **spazi(24, 48))
    stagioni = [('tema-estate.webp', 'Estate', 'Sabbia chiara, corallo e blu del largo, pulsanti a pillola e un\'onda sopra il piede.'),
                ('tema-inverno.webp', 'Inverno', 'Bianco ghiaccio con un velo di brina, blu profondo, titoli sottili.'),
                ('tema-autunno.webp', 'Autunno', 'Castagna scura, zucca e ocra, titoli con le grazie. Caldo come un camino acceso.'),
                ('tema-primavera.webp', 'Primavera', 'Bianco verdino, rosa pesco e verde foglia, titoli in corsivo, forme tonde.')]
    p.sezione([[titolo('Le quattro stagioni.', 'Novità della 2.5.0', 'Quattro temi, uno per stagione: il sito cambia aria quando cambia il tempo.', centro=True)]],
              larghezza='stretta', **spazi(48, 16))
    p.sezione([[immagine(img, 'Il tema ' + n + ' di plumeCMS'), titolo(n, livello='h3'), ricco(d)] for img, n, d in stagioni], **spazi(16, 48))
    tinte = [('tema-giallo.webp', 'Giallo', 'Sfondo 255, 255, 0. Testo nero, righe nette, pulsanti neri a lettere gialle.'),
             ('tema-rosso.webp', 'Rosso', 'Sfondo 255, 0, 0. Testo nero, titoli in maiuscolo, pulsanti bianchi e neri.'),
             ('tema-verde.webp', 'Verde', 'Sfondo 0, 255, 0. Testo nero, titoli a spaziatura fissa, pulsanti neri a lettere verdi.'),
             ('tema-blu.webp', 'Blu', 'Sfondo 0, 0, 255. Testo bianco, titoli con le grazie, pulsanti gialli.')]
    p.sezione([[titolo('Le tinte piene.', 'Per chi non passa inosservato',
                       'Un colore solo, pieno, dal bordo al bordo. Il testo resta leggibile ovunque: ogni scritta è misurata, almeno 4,5 a 1.', centro=True)]],
              larghezza='stretta', **spazi(48, 16))
    p.sezione([[immagine(img, 'Il tema ' + n + ' di plumeCMS'), titolo(n, livello='h3'), ricco(d)] for img, n, d in tinte], **spazi(16, 48))
    formatori = [('tema-aula.webp', 'Aula', 'La lavagna: verde ardesia, gesso e l\'evidenziatore giallo sui titoli.'),
                 ('tema-palco.webp', 'Palco', 'Nero e ambra, titoli enormi, pulsanti a pillola. Per chi parla in pubblico.'),
                 ('tema-bussola.webp', 'Bussola', 'Blu notte e oro, titoli sottili con le grazie. Per chi accompagna.'),
                 ('tema-accademia.webp', 'Accademia', 'Bianco e blu, caratteri classici, tabelle ordinate.'),
                 ('tema-diploma.webp', 'Diploma', 'Bianco e verde petrolio, riquadri come timbri con il bordo doppio.'),
                 ('tema-quaderno.webp', 'Quaderno', 'Carta a quadretti, inchiostro blu, evidenziatore verde.'),
                 ('tema-diretta.webp', 'Diretta', 'Studio scuro e il rosso "in onda". Per chi insegna online.'),
                 ('tema-cantiere.webp', 'Cantiere', 'Cemento, nero e la fascia a strisce arancioni. Per i corsi pratici.'),
                 ('tema-bacheca.webp', 'Bacheca', 'Foglietti colorati appesi con la puntina, titoli a mano.'),
                 ('tema-respiro.webp', 'Respiro', 'Sabbia e salvia, angoli tondi e tanto spazio. Per chi fa stare bene.')]
    p.sezione([[titolo('Dieci temi per chi insegna.', 'Novità della 2.57.0',
                       'Per formatori, docenti e coach. Stanno bene con il sito Formazione, che si sceglie all\'installazione.', centro=True)]],
              larghezza='stretta', **spazi(48, 16))
    for i, riga in enumerate((formatori[:5], formatori[5:])):
        p.sezione([[immagine(img, 'Il tema ' + n + ' di plumeCMS'), titolo(n, livello='h3'), ricco(d)] for img, n, d in riga], **spazi(16, 72 if i else 24))
    # 2.58.0: i dieci temi per le scuole di arti marziali, a righe di cinque (due sezioni: al massimo sei colonne per sezione).
    marziali = [('tema-tatami.webp', 'Tatami', 'Carta, nero e rosso lacca, bordi spessi come un tatami.'),
                ('tema-inchiostro.webp', 'Inchiostro', 'Carta di riso, nero inchiostro e un timbro rosso.'),
                ('tema-rete.webp', 'Rete', 'Nero con la trama di una gabbia e giallo acido.'),
                ('tema-ring.webp', 'Ring', 'Crema, rosso guantone e oro, come una locandina.'),
                ('tema-cintura.webp', 'Cintura', 'Bianco, blu e i colori delle cinture, per i bambini.'),
                ('tema-montagna.webp', 'Montagna', 'Ocra, rosso scuro e il profilo delle montagne.'),
                ('tema-cerchio.webp', 'Cerchio', 'Crema e arancio, tutto tondo come una roda.'),
                ('tema-scudo.webp', 'Scudo', 'Grafite e verde calmo, per l\'autodifesa.'),
                ('tema-podio.webp', 'Podio', 'Blu elettrico e giallo medaglia, per una squadra.'),
                ('tema-mosaico.webp', 'Mosaico', 'Un colore pastello per ogni disciplina.')]
    p.sezione([[titolo('Per le scuole di arti marziali.', 'Novità della 2.58.0',
                       'Dieci temi, dal dojo tradizionale alla palestra di sport da combattimento. Con il sito di partenza Dojo, dalla dashboard, '
                       'trovi già discipline, orario, maestri, lezione di prova, gare ed esami.', centro=True)]],
              larghezza='stretta', **spazi(48, 16))
    p.sezione([[immagine(img, 'Il tema ' + n + ' di plumeCMS'), titolo(n, livello='h3'), ricco(d)] for img, n, d in marziali[:5]], **spazi(16, 16))
    p.sezione([[immagine(img, 'Il tema ' + n + ' di plumeCMS'), titolo(n, livello='h3'), ricco(d)] for img, n, d in marziali[5:]], **spazi(16, 72))
    p.sezione([(50, [titolo('Fatti il tuo tema.', 'Per chi disegna',
                             'Un tema è una cartella con qualche file: i colori in un JSON, header e footer, un po\' di CSS. Il PHP è facoltativo.'),
                     ricco('Il manuale dei temi ti accompagna dal foglio bianco al tema attivo, file per file. Alla fine c\'è un tema completo, '
                           '<strong>Lavagna</strong>: verde ardesia, testo color gesso. Lo scarichi, lo smonti, lo rifai tuo.',
                           'Lavagna contiene un piccolo file PHP, quindi il pannello chiede un permesso: in <strong>Impostazioni &gt; Sicurezza</strong>, scheda Impostazioni, '
                           'riquadro in fondo, scrivi la tua password e premi <strong>Apri la finestra per un\'ora</strong>. Poi in <strong>Editor &gt; Temi</strong> carica lo zip.'),
                     pulsanti(('Manuale dei temi (PDF)', '/scarica/manuale-temi/', 'viola'), ('Tema Lavagna (zip)', '/scarica/tema-lavagna/', 'filo'))]),
               (50, [immagine('temi.webp', 'La pagina Temi del pannello di plumeCMS')])],
              allineamento_verticale='center', **tinta(), **spazi(72, 72))
    p.sezione([leggi_anche(('Cosa sa fare plumeCMS', '/funzionalita/'), ('Installalo in 5 minuti', '/installazione/'), ('Scarica plumeCMS', '/scarica/'))],
              larghezza='stretta', **spazi(56, 80))
    return dict(slug='temi', titolo='Temi', struttura=p.albero(),
                seo_titolo='Temi di plumeCMS: trentuno pronti e il tuo',
                seo_descrizione='Trentuno temi pronti per plumeCMS: cambi aspetto al sito con un clic e i contenuti restano dove sono. E il manuale per costruirne uno tuo.',
                **seo_pagina('temi'))


# 3.3.0: il manuale d'uso in cinque volumi, uno per argomento (richiesta di Danilo, 7 dicembre 2026), più il manuale dei temi.
VOLUMI_USO = [
    ('lista-spunte', 'Le funzionalità generali', 'manuale-generale',
     'Il pannello, articoli e pagine, immagini, stile e temi, header e footer, menu, file da scaricare, SEO, AI collegate, il marchio e il palinsesto. Con la checklist prima di andare online.'),
    ('pennello', 'L\'editor e i widget', 'manuale-widget',
     'L\'editor visuale, una pagina dall\'inizio alla fine, le sezioni pronte, le aperture e tutti i widget, gruppo per gruppo.'),
    ('megafono', 'Newsletter, marketing e addon', 'manuale-marketing',
     'Form, popup, newsletter, social e gli addon: prenotazioni, eventi, recensioni, vetrina, statistiche, area riservata, corsi, test e questionari.'),
    ('stretta-di-mano', 'Il CRM', 'manuale-crm',
     'Contatti, aziende, trattative, attività, preventivi e l\'area dei commerciali, anche dal telefono.'),
    ('scudo', 'Sicurezza, aggiornamenti e Hubble', 'manuale-sicurezza',
     'Utenti e ruoli, email del sito, cron, sicurezza, aggiornamenti, copie del sito, Controlla il server e la console Hubble.'),
]


# 3.6.0 (richiesta di Danilo: la pagina "scarna", con i frontespizi dei manuali): ogni manuale è il suo frontespizio, grande e
# cliccabile (immagini/frontespizio-<volume>.webp, fatte da sito-plumecms/frontespizi.js con le tavole di tools/copertine/copertine.js,
# le stesse del PDF), con occhiello, titolo, cosa c'è dentro, pagine e pulsante. Tre per riga, uno per riga al telefono.
FRONTESPIZI = {'manuale-generale': ('generale', 'Volume 1'), 'manuale-widget': ('widget', 'Volume 2'), 'manuale-marketing': ('marketing', 'Volume 3'),
               'manuale-crm': ('crm', 'Volume 4'), 'manuale-sicurezza': ('sicurezza', 'Volume 5'), 'manuale-temi': ('temi', 'Per chi costruisce un tema')}


def scheda_manuale(f, nome, pag, d):
    img, occ = FRONTESPIZI[f]
    occhiello = f'{occ} · Manuale d\'uso' if f != 'manuale-temi' else occ
    return [w('immagine', immagine=U + f'frontespizio-{img}.webp', alt=f'Frontespizio del manuale: {nome}. Scarica il PDF',
              link={'url': f'/scarica/{f}/', 'nuova': False}, arrotondamento=10, margine_sotto={'d': 20, 'm': 16}),
            titolo(nome, occhiello, livello='h2', margine_sotto={'d': 8}),
            ricco(d, f'<strong>PDF, {pag} pagine</strong>'),
            pulsanti(('Scarica il PDF', f'/scarica/{f}/', 'viola'))]


def documentazione(pagine_pdf):
    p = Pagina('documentazione')
    p.sezione([[titolo('I manuali, *da leggere anche offline.*', 'Documentazione',
                       'Il manuale d\'uso in cinque volumi, uno per argomento, con le schermate vere; e il manuale per costruirti il tuo tema. '
                       'Gratis, in PDF: un clic sulla copertina e lo scarichi.',
                       livello='h1', centro=True)]], larghezza='stretta', **spazi(72, 24))
    man = [(f, n, pagine_pdf[f], d) for _ic, n, f, d in VOLUMI_USO]
    man.append(('manuale-temi', 'Manuale dei temi', pagine_pdf['manuale-temi'],
                'Come si costruisce un tema da zero: cartella, colori, header e footer, CSS, infografiche, PHP, prove, distribuzione. Con il tema d\'esempio Lavagna.'))
    for i, gruppo in enumerate((man[:3], man[3:])):
        p.sezione([scheda_manuale(*x) for x in gruppo], tablet=50, ancora='manuali' if i == 0 else 'manuali-2', spazio_colonne={'d': 40, 'm': 56},
                  **spazi(32 if i == 0 else 24, 24 if i == 0 else 72, 24, 24 if i == 0 else 56))
    p.sezione([(50, [titolo('Quale volume aprire', livello='h3'),
                     w('elenco_icone', voci=[{'testo': t, 'icona': 'spunta', 'link': ''} for t in
                                             ['Prima volta nel pannello: il manuale generale, capitoli 1, 2 e 3',
                                              'Costruire o cambiare una pagina: il manuale widget',
                                              'Form, newsletter, social, prenotazioni o negozio: il manuale marketing',
                                              'Clienti, trattative e commerciali: il manuale CRM',
                                              'Utenti, email, aggiornamenti, copie e più siti: il manuale sicurezza',
                                              'I capitoli hanno lo stesso numero in tutti i volumi',
                                              'La checklist prima di andare online è nel manuale generale']])]),
               (50, [titolo('Cosa c\'è nel manuale dei temi', livello='h3'),
                     w('elenco_icone', voci=[{'testo': t, 'icona': 'spunta', 'link': ''} for t in
                                             ['Il percorso, dal foglio bianco al tema attivo', 'tema.json, stile.json, modelli.json',
                                              'Le variabili CSS e le classi del sito', 'I colori delle infografiche',
                                              'Il PHP del tema: filtri, eventi, pagine ridisegnate', 'Come provarlo, firmarlo e distribuirlo',
                                              'Lavagna, il tema d\'esempio completo', 'Errori comuni e come uscirne']])])],
              **tinta(), **spazi(64, 64))
    p.sezione([[ricco('I manuali sono anche dentro lo zip di plumeCMS, nella cartella <code>docs/</code>.')]],
              larghezza='stretta', **spazi(48, 32))
    p.sezione([leggi_anche(('Installalo in 5 minuti', '/installazione/'), ('Domande frequenti', '/domande-frequenti/'), ('Scarica plumeCMS', '/scarica/'))],
              larghezza='stretta', **spazi(32, 80))
    return dict(slug='documentazione', titolo='Documentazione', struttura=p.albero(), **seo_pagina('documentazione'),
                seo_titolo='Manuali di plumeCMS: guida d\'uso in cinque volumi e temi',
                seo_descrizione='Scarica in PDF il manuale d\'uso di plumeCMS in cinque volumi, con le schermate, e il manuale per costruire i temi.')


REQUISITI = [{'celle': 'Cosa | Serve'}, {'celle': 'PHP | 8.2 o più nuovo, con PDO MySQL, mbstring, openssl, json'},
             {'celle': 'Database | MySQL 8 oppure MariaDB 10.6 o più nuovo'}, {'celle': 'Server web | Apache con mod_rewrite (il .htaccess è già pronto) oppure Nginx'},
             {'celle': 'Caricamento | limite di almeno 8 MB (upload_max_filesize e post_max_size), per gli aggiornamenti'},
             {'celle': 'Consigliati | GD o Imagick per le immagini, ZipArchive per aggiornamenti e temi'},
             {'celle': 'Spazio | pochi megabyte per il CMS, più le tue immagini'}]


# I cinque passi dell'installatore, con la schermata vera di ognuno (installatore.js): la didascalia del carosello e
# il testo lungo dei passi numerati dicono le stesse cose, il primo in breve.
PASSI_INSTALLA = [
    ('Requisiti', 'Controlla il server: PHP, database, cartelle. Tutto OK? Avanti.',
     'Apri l\'indirizzo del sito nel browser: compare l\'installatore, con una lista di voci verdi. Se una è rossa, la pagina ti dice cosa manca e cosa chiedere al tuo hosting.'),
    ('Database', 'Server, nome, utente e password del database che hai creato.',
     'Scrivi host (di solito localhost), nome, utente e password del database. Il prefisso delle tabelle lascialo com\'è, a meno che nello stesso database ci sia già un altro sito.'),
    ('Sito e amministratore', 'Il nome del sito, l\'indirizzo (lo trova da solo) e il tuo utente.',
     'Nome del sito, una descrizione in una riga, l\'indirizzo e il tuo utente con una password di almeno 12 caratteri. Annotala: è la chiave di casa.'),
    ('Installazione', 'Il riepilogo di cosa succede, poi Installa adesso.',
     'L\'installatore ti dice cosa farà: tabelle, amministratore, una home bianca con il nome del sito, header e footer con il menu. Premi Installa adesso e aspetti qualche secondo. Dopo, dalla dashboard, puoi caricare un sito di partenza (personale, attività, blog, portfolio, su misura e gli altri): le sue pagine arrivano in bozza.'),
    ('Fine', 'Il sito è pronto. Entri nel pannello e cominci.',
     'Trovi il link al pannello e quello al sito, e le due righe per i compiti pianificati. Entri, scegli un tema e il sito è tuo.'),
]


def installazione():
    """La pagina "Installalo in 5 minuti": invece di promettere, mostra l'installatore vero. In alto cosa serve prima
    di cominciare e il carosello delle cinque schermate, che scorre da solo (fermo per chi chiede meno movimento:
    widget.js non avvia lo scorrimento con prefers-reduced-motion); sotto i passi spiegati e i dettagli."""
    p = Pagina('installazione')
    p.sezione([[titolo('Installalo in *5 minuti.*', 'Installazione',
                       'Niente da configurare a mano: carichi lo zip, apri il browser e l\'installatore ti accompagna in cinque passi. '
                       'Eccoli, con le schermate vere.', livello='h1', centro=True)]],
              larghezza='stretta', **spazi(72, 24))
    prima = [('nuvola', 'Un hosting con PHP 8.2 e MySQL', 'Va bene un normale hosting condiviso con cPanel. MySQL 8 oppure MariaDB 10.6.'),
             ('database', 'I dati del database', 'Nome, utente e password. Li crei dal pannello del tuo hosting, in cPanel alla voce Database MySQL.'),
             ('upload', 'Lo zip di plumeCMS, caricato', 'Estrai lo zip e carica il contenuto nella cartella del sito, di solito public_html. Compreso il file .htaccess.')]
    p.sezione([(40, [titolo('Prima di cominciare', 'Ti servono tre cose', livello='h2'),
                     *[w('riquadro_icona', icona=ic, titolo=t, testo=d, livello='h3', vista='impilata', allineamento={'d': 'left'}) for ic, t, d in prima],
                     pulsanti(('Scarica plumeCMS', '/scarica/', 'viola'), ('Prova la demo', '/prova-la-demo/', 'filo'))]),
               (60, [w('carosello', immagini=[{'immagine': f'{U}installa-{k}.webp', 'alt': f'Installatore di plumeCMS, passo {k}: {n}',
                                               'didascalia': f'{k}. {n}. {breve}', 'link': ''} for k, (n, breve, _) in enumerate(PASSI_INSTALLA, start=1)],
                       per_vista={'d': 1, 't': 1, 'm': 1}, autoplay=True, intervallo=4500, pausa_hover=True, ciclo=True,
                       frecce=True, pallini=True, proporzioni='4/3', didascalia='sotto', clic='lightbox', effetto_hover='',
                       frecce_colore='globale:primario', frecce_sfondo='#ffffff', pallini_attivo='globale:primario')])],
              allineamento_verticale='center', ancora='passi', **spazi(32, 64))
    p.sezione([[titolo('I cinque passi, uno per uno', livello='h2', centro=True),
                w('passi', voci=[{'titolo': n, 'testo': lungo} for n, _, lungo in PASSI_INSTALLA])]],
              **tinta(), **spazi(64, 64))
    p.sezione([[titolo('I requisiti nel dettaglio', livello='h2'), w('tabella', intestazione=True, righe=REQUISITI),
                ricco('Il primo passo dell\'installatore controlla tutto questo da solo: se manca qualcosa, te lo dice prima di cominciare.')]],
              larghezza='stretta', **spazi(64, 32))
    p.sezione([(50, [titolo('Nella radice o in una cartella', livello='h3'),
                     ricco('plumeCMS funziona nella radice del dominio (<code>https://tuosito.it</code>) e in una cartella (<code>https://tuosito.it/nuovo</code>). '
                           'Lo capisce da solo: all\'installazione scrivi l\'indirizzo completo, con la cartella se c\'è.')]),
               (50, [titolo('I due compiti pianificati', livello='h3'),
                     ricco('Per newsletter, aggiornamenti programmati e avvisi ai motori servono due righe nei <strong>Cron Job</strong> del tuo hosting:',
                           '<ul><li><code>cron-daily.php</code> una volta al giorno, per esempio alle 6.</li><li><code>cron-newsletter.php</code> ogni 5 minuti.</li></ul>',
                           'Il percorso esatto te lo mostra l\'installatore all\'ultimo passo.')])], **spazi(64, 32))
    p.sezione([[titolo('Dopo l\'installazione', livello='h3'),
                w('elenco_icone', voci=[{'testo': t, 'icona': 'freccia-destra', 'link': ''} for t in [
                    'Nella dashboard trovi i Primi passi: le caselle si spuntano da sole quando il sito è pronto.',
                    'Il sito parte pulito. Dalla dashboard carichi un sito di partenza: le sue pagine arrivano in bozza e le pubblichi tu.',
                    'In Impostazioni, Controlla il server guarda se all\'hosting manca qualcosa.',
                    'In Impostazioni, Sicurezza togli la cartella install/ con il pulsante apposito.',
                    'In Impostazioni, Configurazione email imposta il server di posta (SMTP), se il tuo hosting lo chiede.',
                    'In Editor, Temi guarda i tre temi in anteprima e scegli il vestito.',
                    'In Editor, Stile del sito metti i tuoi colori, il logo e l\'icona del sito.']]),
                pulsanti(('Manuale generale (PDF)', '/scarica/manuale-generale/', 'filo'), ('Scarica plumeCMS', '/scarica/', 'viola'))]],
              larghezza='stretta', **spazi(32, 80))
    return dict(slug='installazione', titolo='Installazione', struttura=p.albero(),
                **seo_pagina('installazione', seo_schema={'tipo': 'howto', 'howto': {
                    'nome': 'Come installare plumeCMS', 'tempo': '5',
                    'passi': [{'nome': n, 'testo': lungo} for n, _, lungo in PASSI_INSTALLA]}}),
                seo_titolo='Installare plumeCMS in 5 minuti: requisiti e passi',
                seo_descrizione='Cosa serve, le schermate vere dei cinque passi dell\'installatore, l\'installazione in una cartella e i compiti pianificati di plumeCMS.')


def scarica(note):
    p = Pagina('scarica')
    p.sezione([[titolo(f'Scarica plumeCMS *{VU}*', 'Download',
                       'Scegli lo zip giusto: quello completo per un sito nuovo, quello di aggiornamento se plumeCMS ce l\'hai già.',
                       livello='h1', centro=True)]], larghezza='stretta', **spazi(72, 24))
    p.sezione([[w('invito_libero', icona='download', titolo='Sito nuovo', livello='h2', nastro='Per cominciare',
                  testo='Lo zip completo: lo estrai, lo carichi sul server e apri il browser. L\'installatore fa il resto in cinque passi.',
                  pulsante_testo=f'Scarica plumeCMS {VU}', link={'url': f'/scarica/{SERIE}/', 'nuova': False})],
               [w('invito_libero', icona='freccia-ricarica', titolo='Hai già plumeCMS', livello='h2',
                  testo='Il pacchetto di aggiornamento: lo carichi da Impostazioni, Aggiornamenti e premi Applica. Prima di cambiare qualcosa il pannello fa una copia di sicurezza.',
                  pulsante_testo='Scarica l\'aggiornamento', link={'url': f'/scarica/{SERIE_AGG}/', 'nuova': False})]], **spazi(24, 24))
    # 3.16.0: prima di scaricare, la demo.
    p.sezione([[titolo('Vuoi vederlo prima?', livello='h3', centro=True, sotto='La demo è un sito vero con il suo pannello: entri con un pulsante, senza installare niente.'),
                pulsanti(('Prova la demo', '/prova-la-demo/', 'filo'), centro=True)]], larghezza='stretta', ancora='demo', **spazi(0, 64))
    # Tutti i file, con il widget Download (1.2.4): titoli e descrizioni scritti qui, peso e tipo dal download manager.
    p.sezione([[titolo('Tutti i file', 'Da scaricare', 'Il CMS, i manuali e il tema d\'esempio. Ogni file ha il suo indirizzo: puoi condividerlo.', centro=True),
                w('download', origine='scelti', disposizione='elenco', mostra_versione=False, voci=[
                    {'file': SERIE, 'titolo': 'plumeCMS {versione}', 'descrizione': 'Lo zip completo per un sito nuovo: estrai, carica sul server, apri il browser.'},
                    {'file': SERIE_AGG, 'titolo': 'plumeCMS {versione}, aggiornamento', 'descrizione': 'Per chi ha già plumeCMS: si carica da Impostazioni, Aggiornamenti.'},
                    *[{'file': f, 'titolo': f'Manuale d\'uso: {n}', 'descrizione': d} for ic, n, f, d in VOLUMI_USO],
                    {'file': 'manuale-temi', 'titolo': 'Manuale dei temi', 'descrizione': 'Come si costruisce un tema da zero.'},
                    {'file': 'tema-lavagna', 'titolo': 'Tema Lavagna', 'descrizione': 'Il tema d\'esempio del manuale: verde ardesia e testo color gesso.'}])]],
              larghezza='stretta', **spazi(16, 64))
    p.sezione([(50, [titolo('Cosa serve', livello='h2'), w('tabella', intestazione=True, righe=REQUISITI),
                     pulsanti(('Guida all\'installazione', '/installazione/', 'filo'))]),
               (50, [titolo(f'Novità', livello='h2'), ricco(note)])], **tinta(), **spazi(64, 64))
    p.sezione([[titolo('Gratis, con blocchi in più se servono', livello='h3'),
                ricco('plumeCMS si scarica e si usa senza pagare, per tutti i siti che vuoi, e puoi modificare temi e moduli come ti serve. '
                      'Alcuni blocchi in più (pubblico più grande della newsletter, automazioni, squadra commerciale, vendite) si sbloccano con una '
                      '<a href="/licenze/acquista/">licenza</a>, al mese o all\'anno. Il testo della licenza è nel file LICENSE, dentro lo zip, e '
                      '<a href="/licenze/licenza/">qui</a>.')]],
              larghezza='stretta', **spazi(56, 0))
    p.sezione([[titolo('Un consiglio, prima di aggiornare', livello='h3'),
                ricco('Il pacchetto di aggiornamento è fatto per i siti nati con lo zip di plumeCMS. Se il tuo sito ha moduli suoi, '
                      'cioè pezzi di codice scritti apposta per lui, l\'aggiornamento va preparato insieme a quei moduli.')]],
              larghezza='stretta', **spazi(56, 32))
    p.sezione([leggi_anche(('Come si installa', '/installazione/'), ('Cosa sa fare', '/funzionalita/'), ('Domande frequenti', '/domande-frequenti/'))],
              larghezza='stretta', **spazi(32, 80))
    return dict(slug='scarica', titolo='Scarica', struttura=p.albero(), **seo_pagina('scarica'),
                seo_titolo='Scarica plumeCMS: il CMS italiano gratuito',
                seo_descrizione=f'Scarica plumeCMS {VU}: lo zip completo per un sito nuovo o il pacchetto di aggiornamento per chi lo usa già.')


def prova_la_demo():
    """3.16.0: "Prova la demo". La demo è un'installazione vera (DEMO_URL) con define('CMS_DEMO', true): si entra con il pulsante
    "Entra nella demo" della pagina di accesso (DEMO_ENTRA porta lì con il pulsante pronto), si cambia tutto e ogni ora torna come nuova."""
    p = Pagina('prova-la-demo')
    p.sezione([[titolo('Provalo *senza installarlo.*', 'La demo',
                       'Un sito vero con il suo pannello, già pronto. Entri con un pulsante, senza password, e cambi quello che vuoi: '
                       'ogni ora torna come nuovo da solo.', livello='h1', centro=True),
                pulsanti(('Entra nella demo', DEMO_ENTRA, 'viola'), ('Guarda il sito della demo', DEMO_URL, 'filo'), centro=True)]],
              larghezza='stretta', **spazi(72, 48))
    puoi = [('matita', 'Costruire le pagine', 'L\'editor visuale con i widget, le sezioni pronte, le aperture, le versioni di ogni modifica.'),
            ('occhio', 'Cambiare il vestito', 'I temi in anteprima e attivi con un clic, lo stile del sito, header e footer, i menu.'),
            ('spunta', 'Provare il resto', 'Articoli, media, form, newsletter e automazioni, SEO e AEO, gli addon. Le foto si caricano, fino a 2 MB l\'una.')]
    p.sezione([[titolo('Cosa puoi fare', livello='h2', centro=True)]], **spazi(32, 0))
    p.sezione([*[[w('riquadro_icona', icona=ic, titolo=t, testo=d, livello='h3', vista='impilata', allineamento={'d': 'left'})] for ic, t, d in puoi]],
              **spazi(16, 48))
    p.sezione([(50, [titolo('Cosa resta spento', livello='h2'),
                     ricco('La demo la usano in tanti insieme. Per questo restano spente le cose che toccano il server o partono verso fuori: '
                           'nel tuo sito funzionano tutte.'),
                     w('elenco_icone', voci=[{'testo': t, 'icona': 'lucchetto', 'link': ''} for t in [
                         'Le email: non parte niente, nemmeno le prove.',
                         'Aggiornamenti, copie del sito, cambio del database e pulizia del server.',
                         'Utenti, password e secondo fattore.',
                         'Il caricamento di temi, file da scaricare e file che non sono immagini.',
                         'I collegamenti con servizi esterni: motori di ricerca, AI, Hubble, chiavi API e avvisi verso altri programmi.']])]),
               (50, [titolo('Ogni ora, come nuova', livello='h2'),
                     ricco('In cima al pannello una barra ti dice a che ora la demo torna come nuova. A quell\'ora le modifiche di tutti '
                           'spariscono e chi è dentro esce: per ricominciare basta il pulsante.',
                           'Il sito della demo non compare sui motori di ricerca.'),
                     w('elenco_icone', voci=[{'testo': t, 'icona': 'orologio', 'link': ''} for t in [
                         'Si azzera da solo allo scoccare di ogni ora.',
                         'Mentre torna come nuovo, il sito resta sempre in piedi.']])])], **tinta(), **spazi(64, 64))
    p.sezione([[titolo('Ti è piaciuto?', livello='h2', centro=True,
                       sotto='plumeCMS si scarica gratis e si installa in cinque minuti su un normale hosting.'),
                pulsanti(('Scarica plumeCMS', '/scarica/', 'viola'), ('Come si installa', '/installazione/', 'filo'), centro=True)]],
              larghezza='stretta', **spazi(64, 32))
    p.sezione([leggi_anche(('Cosa sa fare', '/funzionalita/'), ('Domande frequenti', '/domande-frequenti/'))],
              larghezza='stretta', **spazi(32, 80))
    return dict(slug='prova-la-demo', titolo='Prova la demo', struttura=p.albero(), **seo_pagina('prova-la-demo'),
                seo_titolo='Prova plumeCMS senza installarlo: la demo',
                seo_descrizione='Entra nel pannello di plumeCMS con un pulsante, senza password, e prova editor, temi e newsletter. La demo torna come nuova ogni ora.')


def faq():
    p = Pagina('domande-frequenti')
    p.sezione([[titolo('Domande frequenti', 'Prima di partire', 'Le domande che arrivano più spesso, con risposte brevi.', livello='h1', centro=True)]],
              larghezza='stretta', **spazi(72, 24))
    voci = [
        # 2.35.0 (audit): la domanda come la scrive chi cerca, "plumeCMS è gratis?"; e le nuove subito sotto.
        ('plumeCMS è gratis? A quali condizioni lo uso?', 'Sì: plumeCMS si scarica e si usa gratis, e paghi solo il dominio e l\'hosting. Lo usi per tutti i siti che vuoi, tuoi o dei tuoi clienti, e puoi modificare temi e moduli. Alcuni blocchi in più (newsletter oltre 1.000 contatti, automazioni oltre la prima, più commerciali nel CRM, vendite) si sbloccano con una licenza per sito, al mese o all\'anno. Non si può togliere il controllo delle licenze né ridistribuire il codice modificato. I tuoi siti, i contenuti e i temi che disegni restano tuoi.'),
        ('Devo saper programmare?', 'No. Installi dal browser, costruisci le pagine trascinando i widget, cambi colori e caratteri da una pagina sola. Il codice serve solo se vuoi costruire un tema o un modulo tuo.'),
        ('Devo partire da una pagina bianca?', 'No. All\'installazione scegli che sito vuoi fare (personale, attività, blog, portfolio) e plumeCMS parte con la home, le pagine e il menu già fatti. Poi, nell\'editor, la linguetta Sezioni ti dà trenta sezioni pronte da aggiungere con un clic.'),
        ('Che hosting serve?', 'Un hosting con PHP 8.2 o più nuovo (con PDO MySQL, mbstring, openssl e json) e MySQL 8 oppure MariaDB 10.6. Il limite di caricamento dei file deve essere di almeno 8 MB, per caricare gli aggiornamenti. Va bene un normale hosting condiviso con cPanel: non servono server dedicati. Il primo passo dell\'installatore controlla tutto e ti dice cosa manca.'),
        ('Che differenza c\'è tra plumeCMS e WordPress?', 'Sono tutti e due gratuiti, in PHP e MySQL. plumeCMS ha già dentro, senza plugin, l\'editor visuale a trascinamento, newsletter con automazioni, form, SEO e AEO, statistiche senza cookie e il collegamento con la tua AI. WordPress ha in più un ecosistema enorme di temi e plugin, una comunità in tutto il mondo e tantissimi professionisti che lo conoscono. Il confronto completo è nella pagina plumeCMS e WordPress a confronto.'),
        ('Posso collegare ChatGPT o Claude al mio sito?', 'Sì, con l\'addon AI collegate. Lo accendi in Impostazioni > Addon, dai alla tua AI l\'indirizzo del sito e premi Consenti nel pannello. L\'AI legge il sito, fa l\'audit SEO e scrive pagine e articoli, ma sempre in bozza; le modifiche a quello che è già online sono proposte. Pubblichi e approvi solo tu.'),
        ('plumeCMS c\'entra con Plume CMS?', 'No. Plume CMS è un progetto diverso, più vecchio e fermo da anni. plumeCMS, scritto tutto attaccato, è nato nel 2026 in Italia ed è un progetto nuovo, con il suo codice.'),
        ('Chi c\'è dietro plumeCMS?', 'Danilo Failli, in Italia: ha ideato plumeCMS e ne segue lo sviluppo. Le versioni nuove escono su questo sito, nella pagina Scarica, con i manuali aggiornati.'),
        ('Posso installarlo in una cartella del mio dominio?', 'Sì. All\'installazione scrivi l\'indirizzo con la cartella, per esempio https://tuosito.it/nuovo, e plumeCMS sistema da solo link e percorsi.'),
        ('Se cambio tema, perdo le pagine?', 'No. Il tema cambia l\'aspetto: colori, caratteri, header e footer. Pagine, articoli, menu e immagini restano come sono. E lo stile di prima resta nelle Versioni.'),
        ('Se un aggiornamento va storto?', 'Prima di applicarlo il pannello fa una copia del database e dei file che cambia. Se un passo fallisce, rimette tutto com\'era da solo.'),
        ('Ho sbagliato una modifica nell\'editor. Si torna indietro?', 'Sì. Ogni salvataggio lascia una versione: la confronti, la guardi in anteprima e la ripristini con un clic.'),
        ('Funziona con le intelligenze artificiali?', 'plumeCMS prepara il sito anche per le risposte delle intelligenze artificiali: llms.txt, dati strutturati, riassunti e risposte brevi in testa agli articoli.'),
        ('Chi può entrare nel pannello?', 'Gli utenti che crei tu, con due ruoli: amministratore (tutto) e redattore (contenuti, immagini, categorie). Per chi vuole c\'è l\'accesso a due fattori.'),
        ('Mi sono chiuso fuori. E adesso?', 'Se hai dimenticato la password, c\'è il link per reimpostarla. Se ti blocca l\'accesso a due fattori o la lista degli indirizzi permessi, il manuale sicurezza (capitolo 27) dice la riga da aggiungere al file di configurazione per rientrare.'),
        ('Carico un tema e il pannello dice che contiene codice PHP. Che faccio?', 'È una protezione: un tema con PHP esegue codice sul tuo server, quindi serve un permesso. In Impostazioni > Sicurezza, scheda Impostazioni, riquadro in fondo, scrivi la tua password e premi "Apri la finestra per un\'ora". Poi torna in Editor > Temi e carica di nuovo lo zip. Fallo solo con temi di cui ti fidi.'),
        ('Come pubblico la versione nuova di un file da scaricare?', 'Dalla pagina Download del pannello carichi il file nuovo. Se il nome contiene la versione (guida-1.3.pdf), l\'indirizzo "ultima" e le pagine che la citano passano da soli alla versione nuova.'),
        ('Mi aiuta anche con i social?', 'Sì. Scrivi il testo nel riquadro Social dell\'articolo e il giorno in cui esce ti arriva un\'email con il testo pronto per ogni canale, il link, i tuoi hashtag e le due immagini della misura giusta. Per i giorni dopo c\'è il calendario dei post. Pubblicare resta a te: plumeCMS non entra nei tuoi account.'),
        ('Posso mettere lo stesso invito sotto tutti gli articoli?', 'Sì. In Articoli premi la linguetta Aggiungi sempre alla fine e componi il riquadro con l\'editor: un invito alla newsletter, un pulsante per prenotare, un contatto. Quando premi Pubblica esce in fondo a ogni articolo, anche a quelli già online. Se lo spegni non perdi niente: con Accendi torna com\'era.'),
        ('Non so da dove partire. plumeCMS mi aiuta a fare il sito?', 'Sì. Quando lo installi scegli Su misura e rispondi a quattro domande: che attività è, dove si trova, cosa offri, quali pagine vuoi. Il sito si compone da solo, con i testi pensati per la tua attività e delle foto finte che dicono cosa fotografare. Le cambi con le tue in Media, con il pulsante Sostituisci. Le domande si riaprono dalla dashboard finché il sito è in prova.'),
        ('In fondo al mio sito c\'è scritto "Un nuovo sito plumeCMS". Si può cambiare?', 'Sì. In Impostazioni > Sito pubblico, riquadro La frase in fondo al sito, cambi il testo e l\'indirizzo del link, oppure togli la spunta e la frase non compare più.'),
        ('Posso far arrivare le richieste di un form a un\'altra persona?', 'Sì. Apri il form nel pannello e, nel riquadro Dopo l\'invio, scrivi gli indirizzi in Manda l\'avviso a: fino a cinque, separati da una virgola. Ogni form ha i suoi: i preventivi all\'ufficio commerciale, le candidature a chi si occupa del personale.'),
        ('Posso mettere gli orari di apertura e dire se adesso sono aperto?', 'Sì. Nell\'editor c\'è il widget Orari di apertura: scrivi gli orari di ogni giorno e le ferie, e il sito dice da solo "Aperto ora" o "Chiuso, apre domani alle 9:00". Gli orari entrano anche nei dati che Google sa leggere.'),
        ('Cosa sono gli addon?', 'Funzioni in più che arrivano con plumeCMS e accendi solo se ti servono, in Impostazioni > Addon: prenotazioni, eventi con iscrizione, raccolta recensioni, vetrina prodotti, statistiche senza cookie, area riservata, corsi online, copia del sito altrove, test e questionari, AI collegate e il CRM. Spento, un addon sparisce dal sito ma i suoi dati restano.'),
        ('Posso collegare il sito al mio CRM?', 'Il CRM c\'è già dentro plumeCMS: lo accendi in Impostazioni > Addon. Ogni form compilato con la privacy spuntata fa entrare la persona fra i contatti, con la sua storia: email aperte e cliccate, form, note, chiamate, trattative e attività. I commerciali lavorano da un\'area loro, anche dal telefono, e vedono solo i loro clienti. Le persone sono le stesse della newsletter, ma chi non ha dato il consenso non riceve newsletter.'),
        ('Seguo più siti: c\'è un posto unico per controllarli?', 'Sì: Hubble, la console dei siti. Colleghi i siti dei tuoi clienti, anche su hosting diversi, e in una pagina vedi aggiornamenti, sicurezza, visite, motori di ricerca, sito online e certificato di ognuno, con un\'email quando qualcosa non va. Fino a 3 siti è gratis. Tutto è spiegato nella pagina Hubble, la console dei siti.'),
        ('Posso far prenotare un appuntamento dal sito?', 'Sì, con l\'addon Prenotazioni e appuntamenti. Scrivi i servizi, chi li fa e i suoi orari: chi visita sceglie fra i posti davvero liberi, riceve la conferma per email e il promemoria il giorno prima. Tu vedi tutto nell\'agenda del pannello.'),
        ('Posso vendere i miei prodotti?', 'Sì, con l\'addon Vetrina prodotti: catalogo, varianti, carrello e ordini che arrivano per email e nel pannello. Il pagamento è con bonifico, alla consegna o con il tuo link PayPal.me o Stripe: per ora non c\'è il pagamento con carta direttamente sul sito.'),
        ('Posso dare un ebook a chi si iscrive?', 'Sì. In Download carichi il file con la spunta Riservato; nel form, in Dopo l\'invio, scegli "Dopo la conferma, dai questo file". Chi compila riceve l\'email di conferma e, appena conferma, il link personale per scaricarlo. Il file non ha un indirizzo pubblico.'),
        ('C\'è una guida per imparare a usarlo?', 'Sì: il manuale d\'uso, in PDF, in cinque volumi, uno per argomento: generale, editor e widget, marketing e addon, CRM, sicurezza e aggiornamenti. Ogni capitolo, dal primo accesso alla checklist prima di andare online, ha un esempio vero, le schermate con i passi numerati e una checklist per sapere quando hai finito. I capitoli hanno lo stesso numero in tutti i volumi.'),
        ('Posso costruirmi un tema mio?', 'Sì: c\'è un manuale apposta, con un tema d\'esempio completo da smontare e rifare tuo.'),
    ]
    p.sezione([[w('faq', voci=[{'domanda': d, 'risposta': r} for d, r in voci], prima_aperta=True)]], larghezza='stretta', **spazi(24, 56))
    p.sezione([leggi_anche(('plumeCMS e WordPress a confronto', '/plumecms-wordpress/'), ('Hubble, la console dei siti', '/console-hubble/'),
                           ('I manuali', '/documentazione/'), ('Scarica plumeCMS', '/scarica/'))],
              larghezza='stretta', **spazi(8, 48))
    p.sezione([[w('invito_libero', icona='domanda', titolo='Non trovi la risposta?', livello='h2',
                  testo='Nel manuale d\'uso ogni capitolo finisce con "Se qualcosa non va", e in fondo al manuale generale ci sono i problemi più frequenti.',
                  pulsante_testo='I cinque volumi del manuale', link={'url': '/documentazione/', 'nuova': False})]],
              larghezza='stretta', **tinta(), **spazi(64, 80))
    return dict(slug='domande-frequenti', titolo='Domande frequenti', struttura=p.albero(),
                seo_titolo='Domande frequenti su plumeCMS: hosting, AI, sicurezza',
                seo_descrizione='plumeCMS è gratis? Funziona con ChatGPT e Claude? Che hosting serve? Le risposte alle domande più frequenti, con i requisiti veri.',
                **seo_pagina('domande-frequenti'))


def confronto():
    """2.35.0: "plumeCMS e WordPress a confronto" (audit SEO di plumecms.it, parola chiave "alternativa a WordPress"). Onesta:
    cosa c'è già dentro plumeCMS e cosa ha in più WordPress, senza affermazioni che non si possono verificare."""
    p = Pagina('plumecms-wordpress')
    p.sezione([[titolo('plumeCMS e WordPress, *a confronto.*', 'Confronto',
                       'Due CMS gratuiti, in PHP e MySQL, che si installano su un normale hosting. Cambia quello che trovi dentro '
                       'appena installato, e quello che c\'è intorno.', livello='h1', centro=True)]], larghezza='stretta', **spazi(72, 24))
    p.sezione([[ricco(f'<p><strong>In breve.</strong> {IN_BREVE["plumecms-wordpress"]}</p>')]], larghezza='stretta', **spazi(16, 32))
    righe = [{'celle': 'Cosa | plumeCMS | WordPress'},
             {'celle': 'Licenza e prezzo | gratuito, blocchi in più con una licenza | GNU GPL 2 o successiva, gratuito'},
             {'celle': 'Editor visuale | Già dentro: sezioni, colonne e 162 widget a trascinamento | Già dentro l\'editor a blocchi; i costruttori a trascinamento sono plugin'},
             {'celle': 'Newsletter e automazioni | Già dentro, con i contatti nel tuo database | Con un plugin o un servizio esterno'},
             {'celle': 'Form e consenso | Già dentro | Con un plugin'},
             {'celle': 'SEO e AEO | Già dentro: sitemap, dati strutturati, llms.txt, avvisi ai motori | Sitemap di base già dentro; il resto con un plugin'},
             {'celle': 'Statistiche | Addon senza cookie | Con un plugin o un servizio esterno'},
             {'celle': 'La tua AI collegata | Addon AI collegate: scrive in bozza e propone, approvi tu | Con un adattatore da installare e configurare'},
             {'celle': 'Aggiornamenti | Dal pannello, con la copia di sicurezza prima e il ripristino se qualcosa va storto | Dal pannello; sistema, temi e plugin si aggiornano ognuno per conto suo'},
             {'celle': 'Temi ed estensioni | 31 temi pronti e 11 addon | Migliaia di temi e decine di migliaia di plugin'},
             {'celle': 'Comunità | Un progetto nuovo, nato in Italia nel 2026 | Una comunità in tutto il mondo e tantissimi professionisti'},
             {'celle': 'Lingua | Pannello e manuali in italiano | Tradotto in molte lingue, italiano compreso'}]
    p.sezione([[titolo('Cosa trovi, appena installato', livello='h2', centro=True), w('tabella', intestazione=True, righe=righe)]],
              **tinta(), **spazi(64, 64))
    p.sezione([[titolo('Scegli plumeCMS se', livello='h3'),
                w('elenco_icone', voci=[{'testo': t, 'icona': 'spunta', 'link': ''} for t in [
                    'vuoi newsletter, form, SEO e statistiche nello stesso pannello, senza plugin da scegliere e aggiornare',
                    'il sito è tuo o di una piccola attività e preferisci un pannello in italiano',
                    'vuoi che la tua AI lavori sul sito senza pubblicare niente da sola',
                    'ti basta un normale hosting condiviso']])],
               [titolo('Scegli WordPress se', livello='h3'),
                w('elenco_icone', voci=[{'testo': t, 'icona': 'spunta', 'link': ''} for t in [
                    'ti serve una funzione molto particolare che esiste già come plugin',
                    'vuoi scegliere fra migliaia di temi',
                    'lavori con un professionista o un\'agenzia che usa già WordPress',
                    'conti su una comunità grande e su tante guide in tutte le lingue']])]], **spazi(64, 48))
    domande = [
        ('Posso spostare un sito da WordPress a plumeCMS?', 'Non c\'è un\'importazione automatica. Pagine e articoli si ricostruiscono con l\'editor visuale; un sito di partenza, caricato dalla dashboard, ti dà già home, pagine e menu da riempire, in bozza.'),
        ('Con plumeCMS servono plugin?', 'No. Quello che di solito chiede un plugin è già dentro, e le funzioni in più (prenotazioni, eventi, negozio, statistiche, area riservata, corsi, AI collegate) sono addon che accendi in Impostazioni > Addon.'),
        ('Posso usare un tema di WordPress?', 'No: i temi di plumeCMS sono fatti in un altro modo. Ci sono trentuno temi pronti e il manuale dei temi spiega come costruirne uno tuo.'),
        ('Quanto costa passare a plumeCMS?', 'plumeCMS è gratuito: solo alcuni blocchi in più si sbloccano con una licenza. Servono un dominio e un hosting con PHP 8.2 e MySQL, come per WordPress.')]
    p.sezione([[titolo('Le domande sul confronto', livello='h2', centro=True),
                w('faq', voci=[{'domanda': d, 'risposta': r} for d, r in domande], prima_aperta=True)]],
              larghezza='stretta', **tinta(), **spazi(64, 64))
    p.sezione([[w('invito_libero', icona='razzo', titolo='Provalo: ci vogliono cinque minuti.', livello='h2',
                  testo='Il modo migliore per scegliere un CMS è usarlo. Scarica plumeCMS e installalo sul tuo hosting, anche in una cartella di prova.',
                  pulsante_testo='Scarica plumeCMS', link={'url': '/scarica/', 'nuova': False}),
                pulsanti(('Come si installa', '/installazione/', 'filo'), ('Domande frequenti', '/domande-frequenti/', 'filo'), centro=True)]],
              larghezza='stretta', **spazi(72, 80))
    return dict(slug='plumecms-wordpress', titolo='plumeCMS e WordPress a confronto', struttura=p.albero(),
                seo_titolo='plumeCMS e WordPress a confronto: cosa cambia',
                seo_descrizione='plumeCMS o WordPress? Cosa trovi già dentro plumeCMS senza plugin, cosa ha in più WordPress e per chi è meglio ciascuno. Un confronto onesto.',
                **seo_pagina('plumecms-wordpress'))


# 2.44.0, richiesta di Danilo: "una sezione a parte sul sito plumeCMS che parli di questa funzione pazzesca". Hubble, la console per i
# tecnici che seguono più siti. L'indirizzo è /console-hubble/ e non /hubble/: /hubble/ è dove vivono le pagine della console (addon
# hubble, su hubble.plumecms.it); con lo stesso indirizzo qui, chi accendesse l'addon su questo sito non vedrebbe più la pagina, e due
# indirizzi uguali su due siti confondono. "console-hubble" dice anche a chi cerca cos'è. Prezzi oltre i 3 siti: non decisi, non se ne parla.
# 3.16.0: la demo ("Provalo senza installarlo"): un'installazione di plumeCMS con define('CMS_DEMO', true), che torna come nuova ogni ora.
DEMO_URL = 'https://demo.plumecms.it/'
DEMO_ENTRA = DEMO_URL + 'admin/login.php?demo=1'
HUBBLE_URL = 'https://hubble.plumecms.it/hubble/'
HUBBLE_REGISTRATI = 'https://hubble.plumecms.it/hubble/registrati/'


def hubble():
    p = Pagina('console-hubble')
    # Prospettiva (regola delle aperture: la lingua delle aperture del sito, cambia solo la disposizione): la schermata vera
    # della console nella finestra di vetro, in bianco e nero con il velo, come le altre.
    p.sezione([[w('hero', disposizione='prospettiva',
                  occhiello='Hubble · la console dei tuoi siti',
                  titolo='Tutti i tuoi siti, *in un colpo d\'occhio.*',
                  testo='Segui i siti dei tuoi clienti, anche su hosting diversi, da una pagina sola: appena entri, Insieme con i numeri e i sei controlli '
                        'di tutti i siti, poi un sito alla volta con i semafori e cosa fare. Se qualcosa non va, ti arriva un\'email. Gratis fino a 3 siti.',
                  pulsanti=[{'testo': 'Crea un account gratuito', 'link': HUBBLE_REGISTRATI, 'stile': 'viola'},
                            {'testo': 'Entra', 'link': HUBBLE_URL, 'stile': 'filo'}],
                  immagine=U + 'console-insieme.webp', etichetta_onda='Ogni 5 minuti', barre=[])]], **spazi(64, 48))
    p.sezione([[ricco(f'<p><strong>In breve.</strong> {IN_BREVE["console-hubble"]}</p>')]], larghezza='stretta', **spazi(16, 32))
    # Il problema in cui si riconosce chi segue più siti.
    p.sezione([(45, [titolo('Segui più siti? *Smetti di aprire un pannello alla volta.*', 'Per chi lavora sui siti degli altri',
                            'Tecnici, agenzie, chi cura il sito di qualche cliente: la mattina vuoi sapere se tutti i siti stanno bene, '
                            'senza entrare in ognuno.')]),
               (55, [w('elenco_icone', voci=[
                   {'testo': 'Quale sito è rimasto indietro con gli aggiornamenti?', 'icona': 'croce-cerchio', 'link': ''},
                   {'testo': 'Qualcuno ha toccato i file di un sito?', 'icona': 'croce-cerchio', 'link': ''},
                   {'testo': 'Quel sito è giù da stanotte e nessuno se n\'è accorto', 'icona': 'croce-cerchio', 'link': ''},
                   {'testo': 'Il certificato HTTPS scade la settimana prossima', 'icona': 'croce-cerchio', 'link': ''},
                   {'testo': 'Il cliente chiede "come va il sito?" e tu devi andare a guardare', 'icona': 'croce-cerchio', 'link': ''}],
                   divisore=True)])],
              allineamento_verticale='center', **tinta(), **spazi(72, 72))
    # Cosa vede il tecnico: sei semafori per sito (2.45.0: anche Motori di ricerca), cosa c'è da sistemare, poi il dettaglio.
    vede = [('freccia-ricarica', 'Aggiornamenti', 'La versione di ogni sito, quella nuova da installare e com\'è andato l\'ultimo aggiornamento, anche quelli automatici di notte.'),
            ('scudo-spunta', 'Sicurezza', 'File del CMS diversi da quelli ufficiali, accessi sbagliati, indirizzi bloccati, amministratori senza il secondo codice.'),
            ('globo', 'Online', 'La console apre la home di ogni sito ogni 5 minuti e misura quanto ci mette a rispondere.'),
            ('lucchetto', 'Certificato', 'Quanti giorni mancano alla scadenza del certificato HTTPS, e se è valido.'),
            ('grafico-su', 'Statistiche', 'Le visite di oggi, della settimana e del mese, le pagine più viste e da dove arrivano.'),
            ('cerca', 'Motori di ricerca', 'Sito nascosto per sbaglio, sitemap, pagine senza descrizione, immagini senza testo alternativo, indirizzi non trovati.')]
    riq = lambda v: w('riquadro_icona', icona=v[0], titolo=v[1], testo=v[2], livello='h3', vista='impilata', allineamento={'d': 'left'})
    p.sezione([[titolo('Cosa vedi, *per ogni sito.*', 'La console',
                       'Appena entri, Insieme ti dice quanti siti sono da sistemare, da aggiornare o giù, quali dei sei controlli vanno male e i siti da guardare per primi. Poi, nel modo Sito, ogni sito ha sei semafori, con un segno e una parola, non solo un colore: premi un semaforo rosso o giallo e leggi cosa c\'è da sistemare e cosa fare; da un sito all\'altro senza ricaricare, e Ctrl+K cerca siti e comandi. Nella scheda del sito vedi quanto pesa il sito e quanto si può liberare: Pulisci fa la pulizia sicura di uno o di tanti siti insieme. Nella scheda trovi anche quanto è veloce il sito, quando scade il dominio, le email che non sono partite e chi è entrato nel pannello.', centro=True)]],
              ancora='cosa-vedi', **spazi(80, 8))
    p.sezione([[riq(vede[0])], [riq(vede[1])], [riq(vede[2])]], **spazi(24, 0))
    p.sezione([[riq(vede[3])], [riq(vede[4])], [riq(vede[5])]], **spazi(24, 48))
    p.sezione([(55, [immagine('console-numeri.webp', 'Hubble: statistiche, motori di ricerca, online e certificato di un sito, nella console')]),
               (45, [titolo('Ti scriviamo noi, *quando serve.*', livello='h2'),
                     ricco('Le email arrivano solo a te, una per ogni evento, non a ogni controllo:',
                           '<ul><li>un aggiornamento non riuscito o tornato indietro;</li>'
                           '<li>file del CMS cambiati, che possono voler dire un attacco;</li>'
                           '<li>il sito nascosto ai motori di ricerca;</li>'
                           '<li>il sito giù da più di 10 minuti, e poi quando torna online;</li>'
                           '<li>il certificato che scade fra 30 giorni e fra 7;</li>'
                           '<li>il dominio che scade fra 30 giorni e fra 7;</li>'
                           '<li>il sito più lento del solito, lo spazio che raddoppia, un accesso al pannello da un indirizzo nuovo.</li></ul>')])],
              allineamento_verticale='center', **spazi(48, 72))
    # Come si collega un sito.
    p.sezione([[titolo('Un sito si collega *in tre passi.*', 'Collegare un sito', centro=True),
                w('passi', voci=[
                    {'titolo': 'Crei il codice nella console', 'testo': 'Nella sezione Siti premi Aggiungi un sito: compare un codice che comincia con HUBBLE1-. Vale 48 ore e una volta sola.'},
                    {'titolo': 'Lo incolli nel pannello del sito', 'testo': 'Nel pannello del sito, in Impostazioni > Hubble, incolli il codice e premi Collega. Lo fai tu o chi gestisce il sito: è il suo consenso.'},
                    {'titolo': 'Il sito compare nella console', 'testo': 'Dopo pochi minuti arriva il primo rapporto. Da lì il sito manda i suoi numeri una volta al giorno, e subito dopo un problema grave.'}]),
                ricco('<p style="text-align:center">Il sito deve avere plumeCMS 2.43.0 o più nuovo. Si scollega quando si vuole, dalla console o dal pannello del sito.</p>')]],
              ancora='collegare', **tinta(), **spazi(72, 72))
    # Due soli comandi e i pacchetti firmati.
    p.sezione([(45, [titolo('Pochi comandi. *Il resto lo fa il sito.*', 'Dalla console',
                            'Dalla console chiedi al sito solo poche cose, sempre le stesse: niente altro può arrivargli da lì.'),
                     ricco('<ul><li><strong>Aggiorna ora</strong>: il sito scarica da solo l\'ultima versione ufficiale da plumecms.it, controlla la firma, '
                           'fa la copia di sicurezza, controlla dopo e, se qualcosa non va, torna com\'era.</li>'
                           '<li><strong>Chiedi il rapporto</strong>: il sito manda subito i numeri aggiornati.</li>'
                           '<li><strong>Fai una copia adesso</strong>: il sito fa la sua copia, con database, file, temi e moduli, e la tiene nel suo pannello. '
                           'La copia non lascia mai il sito. Se vuoi, la console la chiede da sola ogni settimana.</li>'
                           '<li><strong>Più siti insieme</strong>: nel modo Sito filtri quelli da aggiornare, li selezioni e premi <strong>Aggiorna i selezionati</strong>; '
                           'la console li aggiorna pochi alla volta e ti mostra com\'è andata, sito per sito. Allo stesso modo li pulisci o fai la copia di tutti.</li>'
                           '<li><strong>Quando vuoi tu</strong>: con la finestra di manutenzione scegli giorni e orari, per esempio solo di notte; fuori dalla finestra i comandi aspettano e partono da soli. '
                           'Con le etichette lavori su un gruppo di siti alla volta, e note e promemoria ti ricordano cosa fare.</li>'
                           '<li><strong>Con i tuoi colori</strong>: scegli il tema della console fra quelli di plumeCMS; lo vedono anche i tuoi clienti, e le scritte restano sempre leggibili.</li></ul>',
                           'La console non cambia pagine, contenuti o impostazioni, e non manda file al sito. Ogni versione di plumeCMS è '
                           'firmata: da solo il sito installa soltanto i pacchetti con la firma giusta.')]),
               (55, [immagine('console-sito.webp', 'Hubble, Sito: la scheda di un sito con i sei semafori, cosa fare e i comandi diretti')])],
              allineamento_verticale='center', ancora='comandi', **spazi(72, 72))
    # Sicurezza e dati: cosa passa e cosa no.
    p.sezione([[titolo('Cosa passa, *e cosa no.*', 'Sicurezza e dati',
                       'Il sito manda alla console solo numeri e dati tecnici, firmati con un segreto che conoscono solo loro due.', centro=True)]],
              larghezza='stretta', ancora='dati', **tinta(), **spazi(72, 8))
    p.sezione([[titolo('Passa', livello='h3'),
                w('elenco_icone', voci=[{'testo': t, 'icona': 'spunta', 'link': ''} for t in [
                    'La versione di plumeCMS e di PHP',
                    'Com\'è andato l\'ultimo aggiornamento',
                    'Quanti accessi sbagliati e quanti indirizzi bloccati',
                    'Quanti amministratori, e quanti senza il secondo codice',
                    'Quali file del CMS sono cambiati',
                    'Le visite sommate, se le statistiche sono accese',
                    'I controlli per i motori di ricerca']])],
               [titolo('Non passa, mai', livello='h3'),
                w('elenco_icone', voci=[{'testo': t, 'icona': 'croce-cerchio', 'link': ''} for t in [
                    'I dati dei visitatori',
                    'Gli iscritti alla newsletter e i contatti dei form',
                    'I clienti e gli ordini',
                    'Indirizzi email e indirizzi IP',
                    'Password e testi delle pagine']]),
                ricco('Nel pannello del sito, in Impostazioni > Hubble, <strong>Il rapporto com\'è adesso</strong> mostra esattamente quello che vede la console.')]],
              **tinta(), **spazi(24, 72))
    # Il cliente in sola lettura e il rapporto mensile (2.44.0).
    p.sezione([[w('riquadro_icona', icona='occhio', titolo='Il cliente vede il suo sito', livello='h2', vista='impilata', allineamento={'d': 'left'},
                  testo='Dal dettaglio del sito inviti il cliente con la sua email. Crea il suo account, con il secondo codice anche lui, '
                        'e vede solo il suo sito, con i semafori e il dettaglio, senza pulsanti. L\'accesso lo togli con un clic.')],
               [w('riquadro_icona', icona='documento', titolo='Il rapporto mensile, con il tuo logo', livello='h2', vista='impilata', allineamento={'d': 'left'},
                  testo='Ogni mese un rapporto per il cliente, con il tuo logo: aggiornamenti, sicurezza, visite e motori di ricerca del mese. '
                        'Lo stampi, lo mandi al cliente dalla console, oppure parte da solo il giorno 1.')]],
              ancora='cliente', **spazi(72, 56))
    # 2.45.0: il rapporto del mese, la schermata vera (una figura in più).
    p.sezione([(45, [titolo('Il rapporto del mese, *con il tuo logo.*', livello='h2'),
                     ricco('Disponibilità del sito, aggiornamenti fatti e non riusciti, sicurezza, visite e motori di ricerca del mese, '
                           'senza parole tecniche, con il nome e il logo del tuo studio in cima.')]),
               (55, [immagine('console-rapporto.webp', 'Hubble: il rapporto del mese di un sito con il logo dello studio del tecnico in cima')])],
              allineamento_verticale='center', ancora='rapporto', **spazi(24, 72))
    # Domande frequenti (i dati FAQPage li scrive il widget).
    domande = [
        ('Quanto costa Hubble?', 'Con un account da tecnico colleghi fino a 3 siti gratis. Più di 3 siti? Chiedili dalla console, con Più siti: scrivi quanti ne servono e ti rispondiamo per email.'),
        ('Cosa serve per collegare un sito?', 'Un sito fatto con plumeCMS 2.43.0 o più nuovo e l\'accesso al suo pannello da amministratore, tuo o di chi lo gestisce. Il sito può stare su qualsiasi hosting.'),
        ('La console può cambiare il mio sito?', 'No. Può solo chiedere al sito di mandare il rapporto e di installare l\'ultima versione ufficiale di plumeCMS, che il sito scarica da solo da plumecms.it e installa solo se la firma è giusta. Pagine, contenuti e impostazioni restano nelle mani di chi gestisce il sito.'),
        ('Il sito manda alla console i dati dei miei clienti?', 'No. Manda solo numeri e dati tecnici: versioni, aggiornamenti, accessi sbagliati, file cambiati, visite sommate, controlli per i motori di ricerca. Mai dati di visitatori, iscritti, clienti o contatti, mai indirizzi email o IP.'),
        ('Come entro nella console?', 'Con email e password e con il codice a sei cifre di un\'app di autenticazione sul telefono: il secondo codice è obbligatorio per tutti, tecnici e clienti.'),
        ('E se perdo il telefono?', 'Entri con uno degli otto codici di recupero che la console ti dà quando attivi il secondo codice: tienili in un posto sicuro. Se hai perso anche quelli, il secondo codice si può azzerare e lo attivi di nuovo.'),
        ('Posso scollegare un sito?', 'Sì, quando vuoi: dal dettaglio del sito nella console oppure dal pannello del sito, in Impostazioni > Hubble. La console cancella i dati di quel sito; per ricollegarlo serve un codice nuovo.'),
        # 2.47.0: la console solo su hubble.plumecms.it (decisione di Danilo).
        ('Posso installare Hubble sul mio server?', 'No: Hubble è un servizio di plumeCMS e vive solo su hubble.plumecms.it. Lo zip di plumeCMS non contiene la console, e i siti si collegano solo a quella ufficiale.'),
        ('Il cliente vede tutti i miei siti?', 'No. Il cliente che inviti vede solo il suo sito, in sola lettura, senza pulsanti.'),
    ]
    p.sezione([[titolo('Domande su Hubble', livello='h2', centro=True),
                w('faq', voci=[{'domanda': d, 'risposta': r} for d, r in domande], prima_aperta=True)]],
              larghezza='stretta', ancora='domande', **tinta(), **spazi(72, 56))
    p.sezione([[w('invito_libero', icona='razzo', titolo='Collega i tuoi primi tre siti, gratis.', livello='h2',
                  testo='Crei l\'account, attivi il secondo codice e colleghi il primo sito in pochi minuti. Hai già un account? Entra nella console.',
                  pulsante_testo='Crea un account gratuito', link={'url': HUBBLE_REGISTRATI, 'nuova': False}),
                pulsanti(('Entra nella console', HUBBLE_URL, 'filo'), centro=True)]],
              larghezza='stretta', **spazi(72, 40))
    p.sezione([leggi_anche(('Cosa sa fare plumeCMS', '/funzionalita/'), ('Domande frequenti', '/domande-frequenti/'), ('Scarica plumeCMS', '/scarica/'))],
              larghezza='stretta', **spazi(16, 80))
    return dict(slug='console-hubble', titolo='Hubble, la console dei siti', struttura=p.albero(),
                seo_titolo='Hubble, la console per seguire più siti plumeCMS',
                seo_descrizione='Hubble è la console gratuita per chi segue più siti plumeCMS: aggiornamenti, sicurezza, visite e motori di ricerca di tutti, con un\'email se qualcosa non va.',
                **seo_pagina('console-hubble'))


# ------------------------------------------------------------------ stile, header, footer, menu
def editor_json():
    stile = {
        'colori': {'sistema': {'primario': '#5b45e0', 'secondario': '#0b7d72', 'testo': '#1b1f33', 'accento': '#e07a2f', 'sfondo': '#fbfaf8'},
                   'personalizzati': [{'id': 'sfondo-2', 'nome': 'Sfondo secondario', 'valore': '#f3f1fb'},
                                      {'id': 'testo-2', 'nome': 'Testo attenuato', 'valore': '#4a4f66'},
                                      {'id': 'testo-3', 'nome': 'Testo discreto', 'valore': '#646a80'},
                                      {'id': 'bordo', 'nome': 'Bordi', 'valore': 'rgba(27,31,51,.10)'}]},
        'font': {'sistema': {'primario': {'famiglia': 'Space Grotesk'}, 'secondario': {'famiglia': 'Space Grotesk'},
                             'testo': {'famiglia': 'Inter'}, 'accento': {'famiglia': 'Inter'}}, 'personalizzati': []},
        'pulsanti': {'raggio': '10px'},
        'sfondo': {'sfumature_sito': False},
        'sito': {'nome': 'plumeCMS', 'sottotitolo': 'il CMS leggero come una piuma',
                 'descrizione': 'Un CMS in PHP e MySQL con editor visuale, temi, SEO e newsletter già dentro.',
                 'logo': U + 'marchio.png', 'favicon': U + 'favicon.png'},
        # 2.6.0: il logo sta solo qui; i widget Logo del sito di header e footer lo leggono (prima avevano l'immagine scritta dentro
        # e il logo cambiato in Stile del sito non compariva).
        # Ritocchi per lo sfondo chiaro (come il tema Aria): testata chiara, ombre leggere.
        'css': {'sito': ':root{--r:14px}\n'
                        '.top,.ed-testata{background:rgba(var(--bg-rgb),.88)}\n'
                        '.btn-viola,.btn-ciano{box-shadow:0 1px 2px rgba(27,31,51,.08),0 8px 22px rgba(91,69,224,.18)}\n'
                        '.btn-filo{box-shadow:none}\n'
                        'h1,h2,.sez-titolo{letter-spacing:-.02em}\n'
                        '.ed-w-immagine img{border-radius:14px;box-shadow:0 1px 2px rgba(27,31,51,.06),0 18px 40px rgba(27,31,51,.12)}\n'
                        # La Copertina della home con la piuma (copertina.js): il disegno e gia scuro e calmo in basso a
                        # sinistra, dove stanno le parole, quindi il velo scurisce solo li e lascia respirare la piuma.
                        # Al telefono la foto si ritaglia in verticale: si guarda a destra, dove sta la piuma, e il velo
                        # resta pieno sotto le parole (che li passano sopra la piuma).
                        # I tre riquadri di "Prima di cominciare" (pagina Installazione): icona a sinistra, testo allineato a
                        # sinistra. Nel CMS 1.2.7 il riquadro con icona non lo permette: la sua "Posizione dell'icona" ha lo
                        # stesso nome della Posizione della scheda Avanzate e si perde, e .ew-ribox centra sempre il testo.
                        '#passi .ew-ribox{flex-direction:row;align-items:flex-start;text-align:left}\n'
                        '@media (min-width:861px){.ed-w-hero .ed-hero-copertina .ed-hcop-velo{background:linear-gradient(90deg,rgba(0,0,0,.6) 0%,rgba(0,0,0,.45) 50%,rgba(0,0,0,.18) 70%,rgba(0,0,0,0) 85%),linear-gradient(0deg,rgba(0,0,0,.55) 0%,rgba(0,0,0,0) 55%)}}\n'
                        '@media (max-width:860px){.ed-w-hero .ed-hero-copertina.ed-hero-v .finestra.ed-hcop-foto img{object-position:88% 30%}'
                        '.ed-w-hero .ed-hero-copertina .ed-hcop-velo{background:linear-gradient(0deg,rgba(0,0,0,.88) 0%,rgba(0,0,0,.8) 50%,rgba(0,0,0,.62) 66%,rgba(0,0,0,.25) 80%,rgba(0,0,0,.08) 100%)}}\n'},
    }
    sez = lambda i, figli, **imp: {'id': i, 'tipo': 'sezione', 'impostazioni': imp, 'figli': figli}
    col = lambda i, figli, larg=100: {'id': i, 'tipo': 'colonna', 'impostazioni': {'larghezza': {'d': larg, 'm': 100}}, 'figli': figli}
    wid = lambda i, tipo, **imp: {'id': i, 'tipo': tipo, 'impostazioni': imp}
    header = {'versione': 1, 'elementi': [sez('plh01', [col('plh02', [
        wid('plh03', 'logo_sito', modo='entrambi', larghezza_immagine={'d': {'v': 32, 'u': 'px'}},
            senza_sottotitolo=True, maiuscolo=False, margine_sotto={'d': 0}),
        # 2.44.0: con la voce Hubble il menu sta su una riga solo da circa 1220 px; sotto diventa il pulsante Menu (prima 960).
        wid('plh04', 'menu_nav', menu='posizione:principale', disposizione='orizzontale', spingi=True, collasso=1220, hamburger_testo='Menu',
            indicatore='linea', indicatore_colore='globale:primario', extra_testo='Scarica', extra_link='/scarica/', margine_sotto={'d': 0}),
        # Sul computer il pulsante; sul telefono la stessa voce sta in fondo al menu (extra_testo).
        wid('plh05', 'pulsanti', voci=[{'testo': 'Scarica', 'link': '/scarica/', 'stile': 'viola', 'nuova': False}], margine_sotto={'d': 0},
            nascondi_t=True, nascondi_m=True)])],
        larghezza='contenuta', spazio_sopra={'d': 0, 'm': 0}, spazio_sotto={'d': 0, 'm': 0}, spazio_colonne={'d': 28})]}
    footer = {'versione': 1, 'elementi': [
        sez('plf01', [col('plf02', [wid('plf03', 'logo_sito', modo='entrambi', larghezza_immagine={'d': {'v': 28, 'u': 'px'}},
                                        maiuscolo=False, margine_sotto={'d': 8}), wid('plf04', 'descrizione_sito', margine_sotto={'d': 0})], 40),
                      col('plf05', [wid('plf06', 'menu_nav', menu='posizione:piede-1', titolo='Il sito', disposizione='verticale', margine_sotto={'d': 0})], 30),
                      col('plf07', [wid('plf08', 'menu_nav', menu='posizione:piede-2', titolo='Manuali e download', disposizione='verticale', margine_sotto={'d': 0})], 30)],
            larghezza='contenuta', colore_testo='globale:testo-2', sfondo='colore', colore_sfondo='globale:sfondo-2',
            spazio_sopra={'d': 56, 'm': 40}, spazio_sotto={'d': 24, 'm': 24}),
        sez('plf10', [col('plf11', [wid('plf12', 'copyright', testo='© {anno} {sito}. Fatto con plumeCMS, naturalmente.', margine_sotto={'d': 0})])],
            larghezza='contenuta', colore_testo='globale:testo-3', sfondo='colore', colore_sfondo='globale:sfondo-2',
            spazio_sopra={'d': 0, 'm': 0}, spazio_sotto={'d': 32, 'm': 32})]}
    voce = lambda i, e, slug: {'id': i, 'etichetta': e, 'tipo': 'pagina', 'rif': slug, 'url': '', 'nuova': False, 'classi': '', 'figli': []}
    principale = [voce('plm01', 'Home', 'home'), voce('plm02', 'Funzionalità', 'funzionalita'), voce('plm03', 'Temi', 'temi'),
                  voce('plm04', 'Documentazione', 'documentazione'), voce('plm05', 'Installazione', 'installazione'),
                  voce('plm07', 'Hubble', 'console-hubble'),  # 2.44.0: la console dei siti, la sua pagina
                  voce('plm06', 'Domande frequenti', 'domande-frequenti')]  # 2.35.0: anche nel menu principale (prima solo nel piede)
    piede = [voce('plp01', 'Funzionalità', 'funzionalita'), voce('plp02', 'Temi', 'temi'), voce('plp03', 'Installazione', 'installazione'),
             voce('plp04', 'Domande frequenti', 'domande-frequenti'), voce('plp06', 'plumeCMS e WordPress', 'plumecms-wordpress'),
             voce('plp07', 'Hubble, la console dei siti', 'console-hubble'), voce('plp05', 'Scarica', 'scarica')]
    link = lambda i, e, u: {'id': i, 'etichetta': e, 'tipo': 'link', 'rif': '', 'url': u, 'nuova': False, 'classi': '', 'figli': []}
    manuali = [link('plq00', 'I manuali d\'uso', '/documentazione/'), link('plq01', 'Manuale generale (PDF)', '/scarica/manuale-generale/'), link('plq02', 'Manuale dei temi (PDF)', '/scarica/manuale-temi/'),
               link('plq03', f'plumeCMS {VU} (zip)', f'/scarica/{SERIE}/'), link('plq04', 'Tema Lavagna (zip)', '/scarica/tema-lavagna/')]
    return {'formato': 'editor-impostazioni', 'versione': 1, 'cms': V, 'creato': '',
            'stile': stile,
            'modelli': [{'tipo': 'header', 'nome': 'Header plumeCMS', 'status': 'published', 'predefinito': 1, 'condizioni': [], 'priorita': 0, 'struttura': header, 'struttura_bozza': None},
                        {'tipo': 'footer', 'nome': 'Footer plumeCMS', 'status': 'published', 'predefinito': 1, 'condizioni': [], 'priorita': 0, 'struttura': footer, 'struttura_bozza': None}],
            'menu': [{'nome': 'Principale', 'posizione': 'principale', 'voci': principale}, {'nome': 'Piede', 'posizione': 'piede-1', 'voci': piede},
                     {'nome': 'Manuali e download', 'posizione': 'piede-2', 'voci': manuali}]}


# ------------------------------------------------------------------ file
# 2.44.0: le tre schermate della console Hubble (pagina /console-hubble/) non vengono da schermate.js: le fa sito-plumecms/schermate-hubble.js
# su una console di prova con tre siti finti (prove/hubble-sito-finto.php), a 2x, ridotte a 1440 px in WebP.
# 3.3.1: solo le immagini che una pagina usa davvero (controllato sulle pagine del pacchetto); le altre schermate restano in
# sito-plumecms/immagini/ ma non vanno più nel pacchetto. Le sei nuove della pagina Funzionalità le fa sito-plumecms/schermate-331.js.
USATE = ['palinsesto', 'crm-telefono', 'aggiornamenti-auto', 'controllo-sito', 'seo-motori', 'editor-widget', 'console-insieme', 'console-elenco', 'console-sito', 'console-numeri', 'console-rapporto', 'ai-collegate', 'copertina', 'installa-1', 'installa-2', 'installa-3', 'installa-4', 'installa-5', 'temi',
         'tema-cosmo', 'tema-aria', 'tema-bottega', 'tema-estate', 'tema-inverno', 'tema-autunno', 'tema-primavera', 'tema-giallo', 'tema-rosso', 'tema-verde',
         'tema-blu', 'tema-aula', 'tema-palco', 'tema-bussola', 'tema-accademia', 'tema-diploma', 'tema-quaderno', 'tema-diretta', 'tema-cantiere', 'tema-bacheca',
         'tema-respiro', 'tema-tatami', 'tema-inchiostro', 'tema-rete', 'tema-ring', 'tema-cintura', 'tema-montagna', 'tema-cerchio', 'tema-scudo', 'tema-podio',
         'tema-mosaico',
         # 3.6.0: i frontespizi dei manuali della pagina Documentazione (sito-plumecms/frontespizi.js)
         'frontespizio-generale', 'frontespizio-widget', 'frontespizio-marketing', 'frontespizio-crm', 'frontespizio-sicurezza', 'frontespizio-temi']


def immagini_da_schermate(cartella):
    from PIL import Image
    os.makedirs(IMG, exist_ok=True)
    for f in sorted(os.listdir(cartella)):
        if not f.endswith('.png') or f[:-4] not in USATE:
            continue
        im = Image.open(os.path.join(cartella, f)).convert('RGB')
        larg = 880 if f.startswith('editor-ritratto') else 720 if f.startswith('frontespizio-') else 1440
        if im.width > larg:
            im = im.resize((larg, round(im.height * larg / im.width)), Image.LANCZOS)
        im.save(os.path.join(IMG, f[:-4] + '.webp'), 'WEBP', quality=82, method=6)
        print('immagine', f[:-4] + '.webp')


def favicon(dest, lato=64):
    """L'icona del sito (e il marchio della testata): un quadrato indaco con una piuma bianca, disegnata qui."""
    from PIL import Image, ImageDraw
    s = 4
    im = Image.new('RGBA', (64 * s, 64 * s), (0, 0, 0, 0))
    d = ImageDraw.Draw(im)
    d.rounded_rectangle([0, 0, 64 * s - 1, 64 * s - 1], radius=14 * s, fill=(91, 69, 224, 255))
    b = (255, 255, 255, 255)
    d.line([(48 * s, 12 * s), (22 * s, 34 * s), (15 * s, 52 * s)], fill=b, width=4 * s, joint='curve')
    for (x1, y1), (x2, y2) in [((44 * s, 18 * s), (28 * s, 24 * s)), ((44 * s, 22 * s), (30 * s, 32 * s)), ((40 * s, 30 * s), (26 * s, 38 * s))]:
        d.line([(x1, y1), (x2, y2)], fill=b, width=3 * s)
    im.resize((lato, lato), Image.LANCZOS).save(dest)


def zip_lavagna(dest):
    sorgente = os.path.join(RADICE, 'esempi', 'tema-lavagna')
    with zipfile.ZipFile(dest, 'w', zipfile.ZIP_DEFLATED) as z:
        for base, _, files in os.walk(sorgente):
            for f in sorted(files):
                p = os.path.join(base, f)
                info = zipfile.ZipInfo('lavagna/' + os.path.relpath(p, sorgente), date_time=(2026, 10, 27, 12, 0, 0))
                info.external_attr = 0o644 << 16
                info.compress_type = zipfile.ZIP_DEFLATED
                z.writestr(info, open(p, 'rb').read())


# Regola di Danilo (1 novembre 2026): solo i punti salienti, una riga per versione, mai nomi di aziende o servizi di terzi.
# Le novità per chi scarica: brevi, scritte qui (il CHANGELOG è per chi sviluppa). Da aggiornare a ogni versione.
NOVITA = [
    ('3.17.0', 'Le aperture del cielo', ['Sette aperture nuove a tema astronomia: sistema solare, Via Lattea, cannocchiale, fasi lunari, cometa, alba ed eclissi.', 'L\'Orbita ora ha i pianeti con il nome, il colore e il link, che girano intorno alla foto senza toccarla.']),
    ('3.16.4', 'Il rapporto di accessibilità completo', ['Il rapporto elenca tutte le pagine con problemi, con indirizzo, widget e cosa fare: si può passare a un\'AI.', 'Il controllo del contrasto non scambia più per bianco su bianco il testo sopra uno sfondo a sfumatura.']),
    ('3.16.3', 'Il rapporto di accessibilità si stampa', ['Il pulsante Stampa o salva in PDF del rapporto di accessibilità apre di nuovo la finestra di stampa.']),
    ('3.16.2', 'La demo che non si ferma', ['La demo si difende da sola: limiti per chi insiste, caricamenti piccoli e controllati, mai più di qualche pagina al lavoro insieme.', 'Ogni ora torna come nuova, e anche prima se qualcuno prova a romperla.', 'Chi la gestisce ha un registro dettagliato di tutto quello che succede.']),
    ('3.16.1', 'La versione nuova anche con il controllo spento', ['Controlla adesso trova la versione nuova anche con il controllo di ogni giorno spento.', 'Il grafico delle installazioni nella dashboard non va più a capo.']),
    ('3.16.0', 'La demo, l\'impronta, le lingue e l\'accessibilità', ['Prova plumeCMS senza installarlo: la demo con il pannello vero, che torna come nuova ogni ora.', 'Entri con l\'impronta o il volto, nel pannello e nell\'area dei commerciali.', 'Il sito in più lingue: traduzioni collegate, indirizzi per lingua, menu e selettore.', 'Il sito controlla la sua accessibilità e prepara la dichiarazione.', 'Una spunta accanto a ogni link per aprirlo in una nuova scheda.']),
    ('3.15.1', 'Pannello più facile da usare', ['Il menu del pannello e i campi si usano meglio con la tastiera e con un lettore di schermo; i pallini dei caroselli sono più facili da toccare.']),
    ('3.15.0', 'Ogni sito con il suo aggiornamento', ['Il pacchetto del sito ufficiale non si installa più sugli altri siti: il pannello lo rifiuta e dice quale file caricare al suo posto.']),
    ('3.14.0', 'Email che si ripetono da sole', ['La stessa email parte ogni settimana, ogni mese o ogni tanti giorni, a chi ha un tag quel giorno.', 'Le automazioni partono anche tanti giorni dopo una data della persona, per esempio una scadenza.', 'Ogni professionista ha i suoi limiti e vede quanto gli resta; gli altri programmi sanno chi esce e quando un invio è finito.']),
    ('3.13.0', 'Uno spazio email per ogni professionista', ['Chi ospita una rete di professionisti dà a ognuno uno spazio suo per scrivere alle sue persone, con l\'editor delle email, i modelli e gli invii programmati.', 'Il professionista entra dal suo programma con un link che vale una volta: niente password in più.', 'Chi esce dalle email di un professionista continua a ricevere quelle degli altri.']),
    ('3.12.0', 'Si parte puliti, i siti pronti in bozza', ['Il sito appena installato è una home bianca con il nome del sito: niente pagine d\'esempio da togliere.', 'Dalla dashboard carichi un sito di partenza: pagine, articoli e menu arrivano in bozza e li pubblichi quando sono pronti.', 'Un pulsante riporta il sito a come era appena installato, dopo una conferma che dice cosa si toglie, e con una copia prima.']),
    ('3.11.0', 'Header fermo, moduli in Hubble, database', ['L\'header in alto non lampeggia più quando nella pagina qualcosa si muove.', 'La console Hubble mostra quali siti hanno moduli scritti apposta e quali per questo non si aggiornano da soli.', 'In Impostazioni si guardano i dati del sito con una query che legge soltanto, con i segreti nascosti.']),
    ('3.10.0', 'Sito da aggiornare in evidenza', ['Sui siti con moduli scritti apposta, la dashboard dice in grande quando c\'è una versione nuova da installare.', 'Una spunta permette di aggiornarli da soli di notte come gli altri.']),
    ('3.9.0', 'Moduli del sito e aggiornamenti di notte', ['Il pannello dice quali moduli scritti apposta ha il sito, cosa fanno e da cosa dipendono; si possono fermare per provare il sito senza di loro.', 'Gli aggiornamenti automatici sono accesi su tutti i siti e installano le versioni nuove di notte.']),
    ('3.8.0', 'Menu del telefono e siti online', ['Al telefono il menu lungo scorre dentro lo schermo e si chiude da solo dopo una scelta.', 'Il pannello del sito ufficiale mostra quanti siti plumeCMS sono online, senza contare quelli di prova.']),
    ('3.7.0', 'Ordini e corsi per gli altri programmi', ['Un altro programma legge gli ordini del negozio con la sua chiave, per esempio quelli pagati da ieri.', 'Il sito avvisa da solo un altro programma quando una persona completa un corso, con il certificato da verificare.']),
    ('3.6.1', 'Manuali impaginati di nuovo', ['I sei manuali in PDF con ogni capitolo su una pagina nuova, niente più pezzi spezzati fra due pagine, schermate intere in una pagina e l\'indice con i numeri di pagina.']),
    ('3.6.0', 'Negozio per le aziende e altri programmi', ['Il negozio vende anche servizi e prodotti digitali, alle aziende con i dati per la fattura, e incassa con la carta.', 'Chiavi per collegare altri programmi, contatti in arrivo da fuori, avvisi firmati sugli ordini, registro dei collegamenti, colori del sito in un foglio e un tag a fine corso.', 'La ricerca nel sito trova anche gli articoli nascosti ai motori di ricerca, e la pagina dei manuali mostra i loro frontespizi.']),
    ('3.5.1', 'Categorie e ricerca come il blog', ['I pulsanti delle categorie filtrano anche gli ultimi articoli, e la pagina dei risultati della ricerca usa le schede del blog.']),
    ('3.5.0', 'Cercare e filtrare gli articoli', ['Due widget nuovi: la ricerca che mostra gli articoli mentre scrivi e i pulsanti delle categorie che filtrano la griglia degli articoli senza ricaricare la pagina.']),
    ('3.4.0', 'Hubble in due modi, la dashboard a scelta', ['Hubble: la console in due modi, Insieme per tutti i siti e Sito per uno, con i semafori e la barra dei comandi.', 'La dashboard la scegli tu: togli e aggiungi i riquadri, nove nuovi, e i manuali in PDF dalla barra in alto del pannello.', 'Frontespizi nuovi per i sei manuali in PDF: una tavola d\'autore per volume, con la piuma, e testo a grandezza piena.']),
    ('3.3.1', 'La pagina Funzionalità rifatta', ['Le otto cose che gli altri CMS non hanno dentro, ognuna con la schermata vera del pannello, e le cose di sempre in dieci tessere.']),
    ('3.3.0', 'Il manuale in cinque volumi', ['Il manuale d\'uso diviso per argomento: generale, editor e widget, marketing, CRM, sicurezza. E il confronto delle versioni leggibile in ogni aspetto del pannello.']),
    ('3.2.0', 'Il palinsesto delle pagine', ['Versioni di una pagina che escono da sole in certe date o ore, da vedere e spostare su un diagramma nel tempo.']),
    ('3.1.0', 'Più punti nelle analisi del sito', ['Campi obbligatori segnati, colori corretti da soli e pulsanti comodi sul telefono; Partita IVA e informativa sui cookie in ogni pagina; foto più leggere; avviso sui contenuti esclusi dai motori e link rotti corretti con un clic.']),
    ('3.0.0', 'Il builder che sa fare di più', ['Quarantasei widget nuovi per vendere, prenotare, raccontare, coinvolgere e stupire; ogni elemento si mostra quando vuoi tu, prove A/B, sezioni globali e l\'AI che ti aiuta a scrivere. 159 widget.']),
    ('2.72.0', 'Più leggero, e chi ti chiama', ['Lo stile che blocca la pagina pesa la metà e anche le foto di sfondo arrivano della misura dello schermo; il pannello ti dice le cose facili che mancano al sito, e le statistiche contano quante persone ti chiamano o ti scrivono, e da quale pagina.']),
    ('2.71.1', 'Il nome accanto al logo', ['Con il tuo marchio il nome del prodotto si legge sempre, anche quando hai caricato il logo: nel pannello, nella pagina di accesso e nell\'anteprima.']),
    ('2.71.0', 'Prova prima di comprare, e Hubble per le agenzie', ['Chiedi qualche giorno di prova di un blocco direttamente dal pannello, prima di comprarlo: alla fine si ferma da solo, senza cancellare niente. Anche le licenze regalate e la licenza della console Hubble.', 'Nella console Hubble la pagina Licenze per avere più siti e il marchio della tua agenzia: i tuoi clienti vedono la console, gli inviti e il rapporto del mese con il tuo nome, il tuo logo e il tuo colore.']),
    ('2.70.1', 'Licenze attive', ['Da questa versione il sito accetta le licenze comprate su plumecms.it: aggiorna prima di attivarne una.']),
    ('2.70.0', 'Il tuo marchio', ['Per le agenzie: il pannello, la pagina di accesso, le email del pannello e la frase in fondo al sito con il nome, il logo e il colore che scegli tu, i colori che si leggono in tutti gli aspetti e i tuoi recapiti per l\'assistenza.']),
    ('2.69.0', 'Newsletter e CRM: gratis, poi a blocchi', ['Gratis fino a 1.000 contatti, con un\'automazione attiva e un commerciale; quando il sito cresce sblocchi solo i pezzi che ti servono, e chi si iscrive non vede mai un errore.']),
    ('2.68.0', 'Licenze per i blocchi in più', ['plumeCMS resta gratis; i blocchi in più si sbloccano con una licenza per sito, al mese o all\'anno, comprata online con la carta. La licenza arriva da sola al sito, si rinnova da sola e si controlla in Impostazioni, Licenze.']),
    ('2.67.0', 'Hubble con i tuoi colori', ['Nella console scegli il tema fra quelli di plumeCMS, con l\'anteprima di ognuno: lo vedono anche i tuoi clienti, i semafori restano rosso, giallo e verde e i colori che si leggono poco si correggono da soli.']),
    ('2.66.2', 'Aggiornamento dalla console', ['Stesso contenuto della 2.66.1, con un numero nuovo per poterla installare dalla console.']),
    ('2.66.1', 'Il manuale con le schermate nuove', ['Il manuale d\'uso mostra anche le pagine nuove della SEO: chi sei sul web, le AI, gli argomenti, i link, le prestazioni e il controllo settimanale.']),
    ('2.66.0', 'Vedere i risultati e farsi trovare', ['I numeri della ricerca a confronto con il periodo prima, le opportunità da sistemare e uno storico che resta nel sito; un controllo che ogni settimana dice le tre cose da fare; prezzi, voti, corsi ed eventi completi nei risultati di ricerca; nome, indirizzo e telefono uguali dappertutto con un clic.']),
    ('2.65.0', 'Farsi leggere e citare dalle AI', ['Ogni pagina anche in testo semplice per le intelligenze artificiali e un file con tutti i testi del sito; chi sei sul web, con nome legale, Partita IVA e profili ufficiali; quali AI leggono il sito e quante persone ne arrivano; i gruppi di argomenti e la salute dei link, con i link rotti da correggere in un colpo.']),
    ('2.64.0', 'Contenuti che meritano di salire', ['Il controllo del testo vale per ogni pagina, con la leggibilità e la parola chiave al posto giusto; la data di modifica cambia solo quando cambi davvero il testo, gli autori hanno la loro pagina, e la Tabella SEO trova i contenuti da aggiornare e quelli che si fanno concorrenza.']),
    ('2.63.0', 'Pagine pronte e un sito più veloce', ['Le pagine arrivano già pronte in pochi millesimi di secondo, con il solo stile che usano e i caratteri serviti dal sito; un controllo misura le pagine più visitate e dice cosa sistemare, con i dati veri degli utenti se vuoi.']),
    ('2.62.0', 'Hubble: note, promemoria, gruppi e orari', ['Nella console scrivi note e promemoria per ogni sito, raggruppi i siti con etichette colorate e lavori su un gruppo alla volta, e scegli in quali giorni e a che ora aggiornamenti, pulizie e copie possono partire.']),
    ('2.61.0', 'Foto della misura giusta e SEO più pulita', ['Ogni foto arriva nella misura adatta allo schermo e la prima della pagina subito; dati per i motori senza campi vuoti, rimandi con le pagine suggerite, catene accorciate e pagine eliminate per sempre, e un controllo che dice se motori e intelligenze artificiali riescono a leggere il sito.']),
    ('2.60.0', 'Hubble: copie dei siti, domini e velocità', ['Dalla console chiedi una copia di uno o di tanti siti, anche ogni settimana, e la copia resta sul sito; sai quando scade il dominio, se un sito rallenta, se le email non partono, chi entra nel pannello da un indirizzo nuovo e come cresce lo spazio in un anno.']),
    ('2.59.0', 'Hubble: quanto pesano i siti e Pulisci', ['La console dei siti dice quanto pesano database e file di ogni sito e quanto spazio si può liberare; con Pulisci fai la pulizia sicura dei siti che scegli, dopo una conferma con lo spazio di ognuno, senza toccare immagini e contenuti.']),
    ('2.58.0', 'Dieci temi per le arti marziali e il sito Dojo', ['Dieci temi pensati per le scuole di arti marziali, dal dojo tradizionale alla palestra di sport da combattimento, e un tipo di sito nuovo all\'installazione: discipline, orario, maestri, lezione di prova, gare ed esami e contatti già pronti.']),
    ('2.57.0', 'Dieci temi per chi insegna e il sito dei corsi', ['Dieci temi nuovi per formatori, docenti e coach, dalla lavagna ai foglietti appesi, e all\'installazione un sito per i corsi già pronto, con percorsi, calendario, testimonianze e un test di partenza.']),
    ('2.56.0', 'Una guida a schede per i commerciali', ['Dentro l\'area dei commerciali una guida fatta di schede: per ogni cosa da fare pochi passi con la schermata e il punto da toccare, e un pulsante con il punto di domanda che apre quella giusta.']),
    ('2.55.0', 'Il calendario e cinque aspetti per i commerciali', ['Nell\'area dei commerciali un calendario del mese che distingue gli appuntamenti passati da quelli futuri, con i dettagli del giorno a un tocco, e cinque aspetti grafici: ognuno sceglie il suo, di partenza quello a contrasto.']),
    ('2.54.0', 'Il CRM dei commerciali sul telefono', ['I commerciali gestiscono attività, contatti, trattative e preventivi da un\'area loro fuori dal pannello, pensata per il telefono e da mettere sulla schermata Home come un\'app, con gli stessi dati e le stesse regole del CRM.']),
    ('2.53.1', 'Hubble: la versione giusta e Aggiorna comunque', ['La console dei siti mostra sempre l\'ultima versione ufficiale da installare, e un sito che rifiuta l\'aggiornamento si può forzare, con una seconda conferma che spiega il rischio e la copia di sicurezza di sempre.']),
    ('2.53.0', 'Hubble: il riepilogo e più siti aggiornati insieme', ['Appena entri nella console Hubble un riepilogo con i numeri e i grafici di tutti i tuoi siti; nella sezione Siti li filtri, li selezioni e li aggiorni insieme, senza entrare in ognuno.']),
    ('2.52.0', 'Chi è sul sito e preventivi accettati online', ['Il CRM ti dice quali contatti sono sul sito dopo aver cliccato un\'email, e quando guardano le pagine che contano; i preventivi partono dalla trattativa e il cliente li accetta online con un clic, sempre con il consenso rispettato.']),
    ('2.51.0', 'Il CRM senza doppioni', ['Il CRM lavora con i contatti, l\'importazione e l\'esportazione della newsletter; con le prenotazioni accese le attività stanno nella stessa agenda; le automazioni mandano email personali del commerciale e si fermano quando la persona risponde.']),
    ('2.50.0', 'Il CRM scrive, ha il calendario e importa', ['Dalla scheda di un contatto scrivi un\'email e la risposta torna nella sua cronologia; il calendario degli appuntamenti si vede anche dal telefono; i contatti entrano da un foglio di calcolo, con l\'anteprima e il consenso rispettato.']),
    ('2.49.0', 'Il CRM dentro il sito', ['Contatti, aziende, trattative a colonne e attività con il promemoria del mattino, anche per i commerciali. Le persone sono le stesse della newsletter: le campagne fanno nascere le attività e le trattative fanno partire le automazioni, sempre con il consenso.']),
    ('2.48.1', 'L\'editor carica sempre la pagina', ['Nell\'editor visuale la pagina compare sempre nella tela, anche quando il collegamento è lento.']),
    ('2.48.0', 'Hubble si presenta meglio', ['Hubble, la console per chi segue più siti, ha la sua fascia nella home di plumeCMS e una presentazione nuova, con le schermate grandi e i numeri in evidenza.']),
    ('2.47.0', 'Hubble solo su hubble.plumecms.it', ['La console dei siti vive solo su hubble.plumecms.it: i siti si collegano solo lì, e i codici di altre console non si accettano più.']),
    ('2.46.0', 'Più siti anche per un periodo', ['Chi gestisce la console può dare più siti a un tecnico fino a una data: il tecnico vede quanti giorni mancano, riceve un promemoria per email e chiede il rinnovo con un pulsante.']),
    ('2.45.0', 'La console dei siti dice cosa sistemare', ['Ogni sito con il bordo rosso dice in parole semplici cosa non va e cosa fare; la console ha una pagina che la presenta, mostra sempre la versione, e chi segue più di 3 siti li chiede da lì.']),
    ('2.44.0', 'Rapporto mensile per i clienti dalla console', ['Dalla console dei siti un rapporto ogni mese per ogni cliente, con il logo del tecnico: si stampa, si manda al cliente oppure parte da solo il giorno 1.']),
    ('2.43.0', 'Una console per tutti i tuoi siti', ['Chi segue più siti li collega a una console unica e vede aggiornamenti, sicurezza, visite e motori di ricerca di ognuno, con un avviso quando qualcosa non va. E ogni versione di plumeCMS ora è firmata: il sito installa solo quelle vere.']),
    ('2.42.0', 'Aggiornamenti automatici di notte', ['Il sito installa da solo le versioni nuove nell\'ora che scegli: prima fa una copia, poi controlla che tutto si apra e, se qualcosa non va, torna com\'era e te lo scrive. E controlla ogni giorno che i suoi file siano quelli originali.']),
    ('2.41.2', 'Aggiornamenti che passano da soli', ['Anche sugli hosting più severi l\'aggiornamento si installa con un solo Applica ora: il resto lo fa il pannello alla pagina dopo, senza niente da caricare a mano.']),
    ('2.40.4', 'Aggiornamenti in due tempi', ['Sugli hosting più severi l\'aggiornamento installa prima il motore nuovo e poi, con un secondo Applica ora, tutto il resto: niente da caricare a mano.']),
    ('2.40.3', 'Niente falsi allarmi degli antivirus', ['Il file che conta aperture e clic delle newsletter è riscritto in forma piana: certi antivirus degli hosting lo scambiavano per un file pericoloso e bloccavano gli aggiornamenti.']),
    ('2.40.2', 'Aggiornamenti più robusti', ['Il pannello Aggiornamenti non riscrive i file che non cambiano, riprova se il server rifiuta un file per un momento e, se non ci riesce, dice il motivo.']),
    ('2.40.1', 'Il nome del mittente com\'è scritto', ['Il nome del mittente arriva al programma di posta esattamente come lo scrivi nel pannello, anche con parentesi quadre, virgole, due punti o virgolette; negli avvisi dei form, Rispondi scrive al visitatore con il suo nome.']),
    ('2.40.0', 'Il blog disegnato con l\'editor', ['La pagina del blog si costruisce con l\'editor visuale e gli articoli si dividono in pagine da soli; la descrizione delle categorie vale anche per i motori di ricerca, i link condivisi di blog e categorie hanno l\'anteprima, e eventi e test entrano nella mappa del sito.']),
    ('2.39.2', 'Pagine degli elenchi chiare per i motori di ricerca', ['Ogni pagina del blog, delle categorie e dei tag indica sé stessa, con "Pagina 2" nel titolo e nella descrizione; una pagina che non esiste risponde "non trovata".']),
    ('2.39.1', 'La pagina per scegliere la password nuova', ['Dal link dell\'email "password dimenticata" la pagina mostra di nuovo i campi della password nuova e il pulsante per salvarla.']),
    ('2.39.0', 'Popup costruiti con l\'editor visuale', ['Un popup si compone come una pagina: sezioni, colonne e tutti i widget, con bozza, pubblicazione e versioni. Oppure con i campi semplici di sempre.', 'Larghezza e posizione della finestra a scelta: al centro, in basso a destra o come barra in fondo o in cima. Un pulsante con il link #chiudi chiude il popup.']),
    ('2.38.1', 'I widget del riquadro in fondo agli articoli, di header e footer con il loro stile', ['Un riquadro con immagine messo in fondo agli articoli, nell\'header o nel footer esce sul sito come nell\'editor.']),
    ('2.38.0', 'Pulizia e dati delle immagini', ['Un controllo di cosa si può togliere, con il peso di ogni voce e del database: copie e snapshot vecchi, log, versioni, cestino, registri, immagini non usate; togli tutto o solo una parte, sempre dopo un riepilogo.', 'Ogni foto ha la sua scheda: testo alternativo con il consiglio, titolo, didascalia, descrizione, autore e licenza, e dove è usata. Le foto a cui manca qualcosa in un elenco, i dati della foto principale per i motori di ricerca e il nome del file leggibile.']),
    ('2.37.0', 'Cambia database', ['Sposta tutto il sito su un altro database, anche su un altro server: copia a giri con la barra, righe contate tabella per tabella, passaggio solo a conti tornati, il database di prima intatto e il ritorno con un clic.']),
    ('2.36.0', 'Pagine per zona senza limite', ['Le pagine per zona non hanno più un tetto di 200: fino a cento zone per giro, l\'elenco a pagine con la ricerca e i numeri in cima, e il widget Altre zone che ne mostra quante vuoi, anche le più vicine. Il sito resta veloce con migliaia di zone.']),
    ('2.35.0', 'Più chiaro per i motori di ricerca e le AI', ['Il file per le AI elenca anche le pagine e salta le parti vuote; nei dati per i motori di ricerca una pagina può presentare un programma, con versione, prezzo e licenza; il sito di plumeCMS ha riassunti, domande nuove e una pagina di confronto.']),
    ('2.34.0', 'Articoli nuovi con il tuo stile', ['La tua AI impara come scrivi dagli articoli già pubblicati e ti propone idee sugli argomenti che mancano: tu approvi, le metti in un piano per mese, e lei scrive in bozza solo quelle, con il tuo stile.']),
    ('2.33.0', 'Menu e articoli rivisti dall\'AI', ['La tua AI controlla tutti i menu e gli articoli già online: propone il menu sistemato, affiancato a quello di oggi, e le modifiche SEO di ogni articolo raggruppate. Approvi tutto, una per una o niente.']),
    ('2.32.0', 'AI collegate', ['Collega la tua AI al sito con un indirizzo e il tuo permesso: legge le pagine, fa l\'audit SEO, scrive bozze complete con i widget e trova foto con licenza libera. Non pubblica mai: le bozze le pubblichi tu, le modifiche a quello che è già online sono proposte da approvare.']),
    ('2.31.0', 'Avvisi senza il pannello in vista', ['Gli avvisi di form, prenotazioni, ordini ed eventi escono senza il pulsante e l\'indirizzo del pannello: rispondendo, il cliente non li riceve citati. Si riaccendono da Configurazione email, con anteprima e prova.']),
    ('2.30.0', 'Infografiche grandi quanto vuoi', ['Ogni infografica ha la sua larghezza, diversa per computer, tablet e telefono: fino a tutta la colonna, con il disegno che cresce insieme.']),
    ('2.29.1', 'Si installa su più hosting', ['L\'installazione non si ferma più sugli hosting che non hanno una delle estensioni di PHP per le lettere accentate: gli indirizzi delle pagine si fanno lo stesso.']),
    ('2.29.0', 'Gli strumenti SEO', ['Una tabella di tutto il sito con titoli, descrizioni e semafori, da correggere lì senza aprire l\'editor; i link interni suggeriti mentre scrivi; prodotto, guida a passi e video nei dati per i motori di ricerca; le immagini senza testo alternativo in un elenco, da sistemare in posto. 112 widget.']),
    ('2.28.0', 'Le pagine per zona', ['Una pagina per ogni coppia servizio e zona, "Idraulico a Casalecchio di Reno", creata in bozza con tre riquadri guidati da scrivere: finché restano vuoti non si pubblica. Dati per i motori di ricerca con servizio, zona e sede, e il widget Altre zone. 112 widget.']),
    ('2.27.0', 'Le sedi e la SEO geografica', ['Più sedi con indirizzo, coordinate cercate dalla mappa, orari e zona servita nei dati per i motori di ricerca; una pagina per sede e i widget Sedi e Dati dell\'attività. 111 widget.']),
    ('2.26.0', 'Barre a confronto', ['Una sedicesima infografica disegnata: da 2 a 8 voci con un valore (euro, anni, percentuali), barre in proporzione al più alto e il numero alla fine. 109 widget.']),
    ('2.25.1', 'Ripristino sicuro della copia', ['La copia di un sito si rimette anche su un altro spazio o un altro database: se qualcosa non va, niente si cancella e il sito resta com\'era, con il motivo scritto in parole semplici. E se il pannello non parte, una pagina di soccorso dice cosa fare.']),
    ('2.25.0', 'Scorri di lato', ['Un widget con più pagine: arrivati lì la pagina scorre di lato fino all\'ultima, poi riprende in verticale. Cinque disposizioni.']),
    ('2.24.0', 'Test a pagine, con l\'anteprima', ['Una domanda per pagina, pagine scelte da te o tutte insieme; nel pannello le domande si spostano fra le pagine e un telefono mostra il test mentre lo scrivi.']),
    ('2.23.0', 'Tag delle persone e test più completi', ['Ogni contatto ha i suoi tag, anche dai test; nei test le domande sulla persona e il risultato completo per email.']),
    ('2.22.0', 'Test e questionari', ['Un addon per costruire test a punteggio, ad aree o "che tipo sei": una domanda per schermata, risultato con il grafico.']),
    ('2.21.0', 'Allinea ogni parte di ogni widget', ['Occhiello, titolo, testo, nome, prezzo: ognuno con il suo allineamento, anche diverso sul telefono.']),
    ('2.20.0', 'Un pannello più snello', ['Via una funzione che non dava i risultati attesi: restano le cose che si usano davvero.']),
    ('2.18.0', 'Le automazioni richiamano i modelli', ['Correggi un modello e le email delle automazioni escono già corrette; menu del pannello più leggibile.']),
    ('2.17.1', 'Le email delle automazioni dai modelli', ['Nel passo Email di un\'automazione si sceglie un modello, a blocchi o in codice HTML.']),
    ('2.17.0', 'Quindici aperture nuove', ['Ventisei disposizioni per l\'apertura delle pagine, con video, lente, prima e dopo e terminale; i video si caricano nei Media.']),
    ('2.16.1', 'Il limite di caricamento fra i requisiti', ['Almeno 8 MB per caricare gli aggiornamenti: l\'installatore e il pannello lo controllano.']),
    ('2.16.0', 'Form a cinque passi e consenso', ['Form costruiti in cinque passi, con la loro pagina, il codice da incollare e il QR; consenso e preferenze per ogni contatto.']),
    ('2.15.0', 'Le automazioni', ['Percorsi disegnati sulla tela con inneschi, attese, bivi e rami: ognuno riceve l\'email giusta al momento giusto.']),
    ('2.14.0', 'Report, statistiche e orario migliore', ['Il report di ogni campagna con la mappa dei clic, le statistiche di un periodo e l\'invio all\'ora in cui ognuno apre.']),
    ('2.13.0', 'Test A/B delle campagne', ['Due versioni provate su due piccoli gruppi: la migliore parte da sola a tutti gli altri.']),
    ('2.12.0', 'Editor delle email a blocchi', ['Email composte trascinando blocchi e colonne, sei modelli pronti, i tuoi modelli e le sezioni salvate.']),
    ('2.11.0', 'Campagne a riepilogo e centro preferenze', ['Ogni campagna in una pagina con le sue parti, invio programmato e a lotti; chi esce dice perché o sceglie le liste da tenere.']),
    ('2.10.0', 'Segmenti e quindici infografiche', ['Gruppi di contatti che si aggiornano da soli e quindici infografiche disegnate nell\'editor: 107 widget.']),
    ('2.9.0', 'Importa ed esporta i contatti in pochi passi', ['Da file CSV, TXT o Excel, oppure incollati: abbini le colonne, scegli la lista, confermi; e la lista dei test per le prove.']),
    ('2.8.0', 'Contatti con scheda, liste e campi tuoi', ['Una scheda per ogni persona con la sua storia, colonne che scegli tu, liste in cartelle, campi tuoi anche calcolati e lista nera con il motivo.']),
    ('2.7.0', 'L\'email di conferma la scrivi tu', ['Oggetto, testo, pulsante e firma dell\'email a chi si iscrive: tutto si cambia, con anteprima e prova.']),
    ('2.6.0', 'Un pannello più chiaro', ['Titoli su una fascia, campi che si vedono, conferme chiare e tabelle comode al telefono.']),
    ('2.5.0', 'Otto temi nuovi', ['Le quattro stagioni e quattro tinte piene, tutte leggibili su ogni pagina.']),
    ('2.4.0', 'Il sito ufficiale è plumecms.it', ['Le versioni nuove arrivano da plumecms.it, e un sito si sposta su un altro dominio dal pannello.']),
    ('2.3.2', 'Il collegamento con i motori di ricerca', ['La chiave salvata in SEO e AEO ora si vede, con il pulsante per provarla.']),
    ('2.3.1', 'Scarica sempre l\'ultima', ['Il link dell\'ultima versione porta subito a quella appena caricata.']),
    ('2.3.0', 'Installa ora', ['Quando esce una versione nuova, un clic dalla dashboard la scarica e la installa, con la copia di sicurezza prima.']),
    ('2.2.0', 'Scegli dal sito', ['In ogni campo link scrivi due lettere e scegli la pagina o l\'articolo: il link entra da solo.']),
    ('2.1.0', 'Le email arrivano nella posta', ['Mittente, dominio e rimbalzi sotto controllo, cinque widget nuovi (92 in tutto), Scegli dai Media in ogni campo immagine.']),
    ('2.0.3', 'L\'immagine per i social', ['Ogni pagina condivisa mostra la sua immagine, con le misure giuste.']),
    ('2.0.2', 'I link scritti a mano', ['Un link scritto senza https:// o senza la barra porta comunque alla pagina giusta.']),
    ('2.0.1', 'Il pannello al telefono', ['Nessuna pagina del pannello scorre più di lato sul telefono.']),
    ('2.0.0', 'Gli addon', ['Otto funzioni da accendere solo se servono: prenotazioni, eventi, recensioni, vetrina, statistiche senza cookie, area riservata, corsi, copia del sito altrove.']),
    ('1.10.0', 'Sette widget per le attività', ['Orari con "Aperto ora", barra contatti sul telefono, recensioni, prima e dopo, squadra, slider ed eventi.']),
    ('1.9.0', 'A chi arriva l\'avviso di un form', ['Fino a cinque indirizzi che ricevono un\'email a ogni compilazione.']),
    ('1.8.0', 'La frase in fondo al sito', ['"Un nuovo sito plumeCMS" sotto ogni pagina, da cambiare o spegnere.']),
    ('1.7.0', 'Il sito su misura', ['Quattro domande all\'installazione e il sito si compone da solo, con testi per la tua attività.']),
    ('1.6.4', 'Due manuali', ['Il manuale d\'uso e il manuale dei temi.']),
    ('1.6.2', 'Gli aggiornamenti si trovano da soli', ['Non c\'è più un indirizzo da scrivere per ricevere le versioni nuove.']),
    ('1.6.0', 'Un riquadro in fondo a ogni articolo', ['Si compone con l\'editor visuale ed esce sotto tutti gli articoli.']),
    ('1.5.0', 'I social, ogni mattina', ['Un\'email con i contenuti del giorno, le immagini pronte e il testo da pubblicare.']),
    ('1.4.2', 'Il manuale d\'uso', ['Ogni capitolo con un esempio vero, le schermate e una checklist.']),
    ('1.4.1', 'Il pannello nuovo si vede subito', ['Dopo un aggiornamento colori e funzioni nuove arrivano al primo clic.']),
    ('1.4.0', 'Il pannello come piace a te', ['Quattro aspetti del pannello, foto più leggere, i primi passi nella dashboard e il controllo del server.']),
    ('1.3.1', 'Il sito degli aggiornamenti si sceglie', ['Da quale sito arrivano le versioni nuove non è più fisso.']),
    ('1.3.0', 'Si parte con un sito vero', ['Scegli il tipo di sito e parte già fatto; trenta sezioni pronte nell\'editor; copia del sito con un clic.']),
    ('1.2.8', 'Software libero', ['plumeCMS ha una licenza libera: lo usi, lo modifichi, lo condividi.']),
    ('1.2.7', 'Aperture con il loro respiro', ['Il testo delle aperture non tocca più il bordo.']),
    ('1.2.6', 'Undici aperture', ['L\'apertura delle pagine si sceglie fra undici disposizioni, con una tendina.']),
    ('1.2.5', 'Sempre l\'ultima versione', ['Un link che porta sempre alla versione più recente, e il numero di versione che si scrive da solo.']),
    ('1.2.4', 'Download manager', ['I file da scaricare in una pagina del pannello, con i conteggi, e il widget Download.']),
    ('1.2.3', 'Il sito e i manuali', ['I manuali in PDF e gli aggiornamenti che portano anche pagine e stile.']),
    ('1.2.2', 'Velo ed effetti sulle foto', ['Bianco e nero, velo colorato e cinque effetti animati.']),
    ('1.2.1', 'I due manuali', ['Il manuale tecnico e il manuale dei temi, con un tema d\'esempio.']),
    ('1.2.0', 'I temi', ['Un clic e il sito cambia vestito; i temi si caricano anche da zip.']),
]


# Regola di Danilo (1 novembre 2026): nella pagina Scarica non un changelog, ma un elenco breve delle ultime versioni,
# che non scende sotto il riquadro "Cosa serve" accanto (lo controlla prova-sito-plumecms.js).
NOVITA_MOSTRATE = 6


def note_versioni():
    # 2.44.0: solo le versioni fino a quella che si costruisce (cms/VERSIONE), confrontate come numeri: le novità di una versione
    # in lavorazione si scrivono prima, ed escono quando la VERSIONE arriva lì.
    num = lambda x: tuple(int(n) for n in x.split('.'))
    uscite = [x for x in NOVITA if num(x[0]) <= num(V)]
    return '<ul>' + ''.join(f'<li><strong>{v}</strong>: {t}</li>' for v, t, voci in uscite[:NOVITA_MOSTRATE]) + '</ul>'


def pagine_pdf(f):
    import pypdf
    return len(pypdf.PdfReader(f).pages)


def main():
    global MAX_KB
    if '--max-kb' in sys.argv:
        MAX_KB = int(sys.argv[sys.argv.index('--max-kb') + 1])
    if '--schermate' in sys.argv:
        immagini_da_schermate(sys.argv[sys.argv.index('--schermate') + 1])
    zips = {n: os.path.join(REL, 'cms', n + '.zip') for n in (ZIP, ZIP_AGG)}
    pdf = {n: os.path.join(REL, 'manuali', n + '.pdf') for n in [f for _i, _n, f, _d in VOLUMI_USO] + ['manuale-temi']}  # 3.3.0: cinque volumi al posto di manuale-uso
    for n, f in list(zips.items()) + list(pdf.items()):
        if not os.path.exists(f):
            errore(f'manca {f}: prima python3 tools/cms-pacchetto.py --aggiornamento e node tools/manuali-pdf.js')
    out = os.path.join(REL, 'sito', 'pacchetto')
    if os.path.isdir(out):
        shutil.rmtree(out)
    os.makedirs(os.path.join(out, 'pagine'))
    os.makedirs(os.path.join(out, 'file'))
    file = []

    def metti(sorgente, nome, dest):
        shutil.copy(sorgente, os.path.join(out, 'file', nome))
        os.chmod(os.path.join(out, 'file', nome), 0o644)
        file.append({'da': 'file/' + nome, 'a': dest})

    for n, f in list(zips.items()) + list(pdf.items()):
        metti(f, os.path.basename(f), 'uploads/scaricabili/' + os.path.basename(f))
    # 2.47.0: gli zip della console Hubble nel Download, per l'aggiornamento di hubble.plumecms.it (serie
    # hubble.plumecms-ultima-aggiornamento). Il Download li tiene nascosti dalle pagine (scaricabili_nascosto: il nome comincia con
    # "hubble."): nessun widget li mostra, si raggiungono solo dal loro indirizzo, che chiede la console.
    for f in (os.path.join(REL, 'hubble', f'hubble.plumecms-{V}.zip'), os.path.join(REL, 'hubble', f'hubble.plumecms-{V}-aggiornamento.zip')):
        if not os.path.exists(f):
            errore(f'manca {f}: prima python3 tools/cms-pacchetto.py --aggiornamento')
        metti(f, os.path.basename(f), 'uploads/scaricabili/' + os.path.basename(f))
    zip_lavagna(os.path.join(out, 'file', 'tema-lavagna.zip'))
    file.append({'da': 'file/tema-lavagna.zip', 'a': 'uploads/scaricabili/tema-lavagna.zip'})
    for nome in USATE:
        f = nome + '.webp'
        if not os.path.exists(os.path.join(IMG, f)):
            errore(f'manca sito-plumecms/immagini/{f}: rifalle con --schermate')
        metti(os.path.join(IMG, f), f, 'uploads/plumecms/' + f)
    for nome, lato in (('favicon.png', 64), ('marchio.png', 128)):
        favicon(os.path.join(out, 'file', nome), lato)
        file.append({'da': 'file/' + nome, 'a': 'uploads/plumecms/' + nome})
    # 2.68.0: l'addon della vendita delle licenze, SOLO per il sito ufficiale (mai nello zip del prodotto, nell'aggiornamento o in quello
    # di Hubble: lo controlla tools/cms-pacchetto.py). Arriva con il pacchetto del sito come new/addon/licenze-vendita/; si accende da
    # Impostazioni > Addon, e fuori da plumecms.it non si accende (cms_sito_ufficiale_qui() nel nucleo).
    lv = os.path.join(QUI, 'addon', 'licenze-vendita')
    for radice, _, nomi in sorted(os.walk(lv)):
        for n in sorted(nomi):
            rel = os.path.relpath(os.path.join(radice, n), lv).replace(os.sep, '/')
            metti(os.path.join(radice, n), 'addon-licenze-vendita-' + rel.replace('/', '-'), 'new/addon/licenze-vendita/' + rel)

    # --senza-home: la home non va nel pacchetto. Serve finché il sito che lo riceve è sotto la 2.18.0: lì il pacchetto lo applica il
    # motore vecchio, che non conosce tieni_apertura e rimpiazzerebbe anche la hero.
    pagine = ([] if '--senza-home' in sys.argv else [home()]) + [funzionalita(), temi(), documentazione({k: pagine_pdf(v) for k, v in pdf.items()}), installazione(), scarica(note_versioni()), faq(), confronto(), hubble(), prova_la_demo()]
    nomi = []
    for pg in pagine:
        nome = f'pagine/{pg["slug"]}.json'
        json.dump(pg, open(os.path.join(out, nome), 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
        nomi.append(nome)
    json.dump(editor_json(), open(os.path.join(out, 'editor.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
    manifest = {
        'nome': f'Sito di plumeCMS ({V})',
        'descrizione': 'Il sito per scaricare plumeCMS, fatto con plumeCMS: pagine, stile, header, footer, menu, file da scaricare.',
        'creato': __import__('datetime').date.today().isoformat(),
        'file': file,
        'impostazioni': {'sito_nome': 'plumeCMS', 'sito_titolo': 'plumeCMS', 'sito_sottotitolo': 'il CMS leggero come una piuma',
                         'sito_descrizione': 'Un CMS in PHP e MySQL con editor visuale, temi, SEO e newsletter già dentro.',
                         'home_descrizione': 'plumeCMS è un CMS in PHP e MySQL con editor visuale, temi, SEO e newsletter già dentro. Si installa dal browser in cinque passi.'},
        # 2.35.0: SEO e AEO dal pacchetto (voce "seo", motore 2.35.0: AGG_SEO in includes/aggiornamenti.php). Il nome nei titoli
        # era "PlumeCMS"; la Persona solo con nome e ruolo (immagine, profili e credenziali li scrive Danilo nel pannello).
        'seo': {'titolo': {'sito': 'plumeCMS'},
                'meta': {'descrizione': IN_BREVE_SITO},
                'org': {'tipo': 'Organization', 'nome': 'plumeCMS', 'nome_sito': 'plumeCMS', 'logo': U + 'marchio.png',
                        'descrizione': IN_BREVE_SITO, 'lingua': 'it', 'area': 'Italia'},
                'persona': {'nome': 'Danilo Failli', 'ruolo': 'Creatore di plumeCMS'},
                'schema': {'searchaction': 1}},
        'editor': 'editor.json',
        'editor_ambiti': ['stile', 'modelli', 'menu'],
        'pagine': nomi,
        'azioni': ['sito-pagine-e-stile'],
        'note': f'Richiede plumeCMS {V} o successivo (dalla 2.35.0 il pacchetto porta anche SEO e AEO e i campi SEO delle pagine, '
                f'che un motore più vecchio salta): prima il pacchetto {ZIP_AGG}.zip, poi questo. '
                'Cambia Stile del sito, header e footer predefiniti, menu Principale e la home; le altre pagine restano, fuori dal menu.',
    }
    dividi_e_costruisci(out, manifest, MAX_KB)


# Il limite di caricamento dei server: sul primo hosting vero passava un pacchetto da 1,2 MB e non uno da 5 (27 ottobre 2026), e fino
# alla 2.0.3 ogni parte restava sotto 1900 KB. Il 31 ottobre 2026 Danilo ha alzato il limite del suo hosting e ha chiesto un
# file solo per aggiornamento: dalla 2.1.0 il predefinito è un pacchetto solo. --max-kb 1900 rifà le parti piccole.
MAX_KB = 200000


def dividi_e_costruisci(out, manifest, max_kb):
    """La prima parte porta pagine, stile, menu, nome del sito e quanti file ci stanno; i file che restano (gli zip e i
    PDF da scaricare) vanno in parti di soli file, ognuna sotto max_kb. Si caricano in ordine: parte 1, 2, 3..."""
    import glob
    for vecchio in glob.glob(os.path.join(REL, 'sito', f'sito-plumecms-{V}*.zip')):
        os.remove(vecchio)
    peso = lambda voce: os.path.getsize(os.path.join(out, voce['da'])) // 1024 + 2
    base = sum(os.path.getsize(os.path.join(out, p)) for p in manifest['pagine'] + [manifest['editor']]) // 4096 + 8  # JSON: si comprime circa 4 a 1
    piccoli = sorted(manifest['file'], key=peso)
    prima, resto, occupato = [], [], base
    # 2.1.0: se tutto sta sotto max_kb (il predefinito), un pacchetto solo con tutto dentro.
    tutto = base + sum(map(peso, piccoli)) <= max_kb
    for v in piccoli:
        if tutto or (occupato + peso(v) <= max_kb and not v['da'].endswith(('.pdf',)) and not v['a'].startswith('uploads/scaricabili/plumecms-')):
            prima.append(v); occupato += peso(v)
        else:
            resto.append(v)
    parti = []
    for v in sorted(resto, key=peso, reverse=True):
        if peso(v) > max_kb:
            errore(f"{v['da']} pesa {peso(v)} KB, piu del limite di {max_kb} KB: alza --max-kb o alleggerisci il file")
        for p in parti:
            if sum(map(peso, p)) + peso(v) <= max_kb:
                p.append(v); break
        else:
            parti.append([v])
    totale = 1 + len(parti)
    elenco = []
    for k, voci in enumerate([prima] + parti, start=1):
        cartella = out + f'-{k}'
        if os.path.isdir(cartella):
            shutil.rmtree(cartella)
        os.makedirs(cartella)
        m = {'nome': f'Sito di plumeCMS ({V})' + (f', parte {k} di {totale}' if totale > 1 else ''), 'creato': manifest['creato'], 'file': voci}
        if k == 1:
            m.update({x: manifest[x] for x in ('descrizione', 'impostazioni', 'seo', 'editor', 'editor_ambiti', 'pagine', 'azioni')})
            m['note'] = manifest['note'] + (f' Dopo questa parte vanno caricate le altre ({totale - 1}), in ordine: portano i file da scaricare.' if totale > 1 else '')
            # 1.6.4: il manuale tecnico non si offre più (decisione di Danilo): via dal Download del sito che lo aveva.
            m['elimina'] = ['uploads/scaricabili/manuale-tecnico.pdf']
            # 2.1.0: il manuale d'uso è un PDF solo; il vecchio "manuale-uso-addon" sparisce e il suo indirizzo porta al manuale.
            m['elimina'].append('uploads/scaricabili/manuale-uso-addon.pdf')
            # 3.3.0: il manuale d'uso diventa cinque volumi: via il PDF unico, e i suoi indirizzi portano al manuale generale.
            m['elimina'].append('uploads/scaricabili/manuale-uso.pdf')
            m['redirect'] = [{'da': '/scarica/manuale-uso-addon/', 'a': '/scarica/manuale-generale/'},
                             {'da': '/scarica/manuale-uso/', 'a': '/scarica/manuale-generale/'}]
            for x in manifest['pagine'] + [manifest['editor']]:
                os.makedirs(os.path.dirname(os.path.join(cartella, x)) or cartella, exist_ok=True)
                shutil.copy(os.path.join(out, x), os.path.join(cartella, x))
        else:
            m['descrizione'] = 'File da scaricare del sito di plumeCMS: ' + ', '.join(os.path.basename(v['a']) for v in voci) + '.'
        for v in voci:
            os.makedirs(os.path.join(cartella, 'file'), exist_ok=True)
            shutil.copy(os.path.join(out, v['da']), os.path.join(cartella, v['da']))
        json.dump(m, open(os.path.join(cartella, 'manifest.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
        # SITO_REV (30 ottobre 2026): le pagine del sito cambiano senza una versione nuova del CMS. Le parti nuove prendono un nome
        # diverso (sito-plumecms-1.10.0-r3-parte-...), così non si confondono con quelle già date.
        rev = re.sub(r'[^a-z0-9]', '', os.environ.get('SITO_REV', '').lower())
        dest = os.path.join(REL, 'sito', f'sito-plumecms-{V}{"-" + rev if rev else ""}' + (f'-parte-{k}-di-{totale}' if totale > 1 else '') + '.zip')
        subprocess.run([sys.executable, os.path.join(RADICE, 'tools', 'pacchetto.py'), cartella, dest], check=True)
        if os.path.getsize(dest) // 1024 > max_kb:
            errore(f'{dest} pesa {os.path.getsize(dest) // 1024} KB, oltre il limite di {max_kb} KB')
        elenco.append(dest)
    print('\n' + ('Il pacchetto del sito' if len(elenco) == 1 else 'Da caricare in questo ordine') + ', dopo il CMS ' + V + ' (o dentro il pacchetto unico di tools/consegna.py):')
    for d in elenco:
        print(f'  {os.path.basename(d)}  ({os.path.getsize(d) // 1024} KB)')


if __name__ == '__main__':
    main()
