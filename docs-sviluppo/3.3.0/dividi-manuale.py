#!/usr/bin/env python3
"""3.3.0: divide cms/docs/manuale-uso.md (56 capitoli) nei cinque volumi del manuale d'uso.

uso: python3 docs-sviluppo/3.3.0/dividi-manuale.py <manuale-uso.md> <cartella di uscita>

I numeri dei capitoli restano quelli di prima. Un rimando "capitolo N" a un capitolo che sta in un altro volume diventa
"capitolo N (manuale <nome>)". Le parti che non sono capitoli (introduzioni delle parti, checklist, problemi frequenti)
vanno nel volume indicato in PARTI. Lo script controlla che ogni capitolo finisca in un volume e uno solo.
Si usa una volta (la 3.3.0): dopo, si scrivono i volumi a mano.
"""
import re, sys

VOLUMI = [
    ('generale', 'Manuale d\'uso: le funzionalità generali', [*range(1, 8), *range(12, 18), 22, 23, 41, 45, *range(52, 57)]),
    ('widget', 'Manuale d\'uso: l\'editor e i widget', [8, 9, 10, 11, 46, 47, 48, 49, 50, 51]),
    ('marketing', 'Manuale d\'uso: newsletter, marketing e addon', [18, 19, 20, 21, 31, 32, 33, 34, 35, 36, 37, 38, 40]),
    ('crm', 'Manuale d\'uso: il CRM', [44]),
    ('sicurezza', 'Manuale d\'uso: sicurezza, aggiornamenti e Hubble', [24, 25, 26, 27, 28, 29, 30, 39, 43]),
]
NOME = {'generale': 'generale', 'widget': 'widget', 'marketing': 'marketing', 'crm': 'CRM', 'sicurezza': 'sicurezza'}
PARTI = {
    'Prima di cominciare': 'generale',
    'Parte seconda: gli addon': 'marketing',
    'Problemi frequenti degli addon': 'marketing',
    'Parte terza: il builder della 3.0.0': 'widget',
    'Parte quarta: le correzioni della 3.1.0': 'generale',
    'Parte quinta: il palinsesto della 3.2.0': 'generale',
    'Checklist finale: prima di dire a tutti che il sito è online': 'generale',
    'Problemi frequenti': 'generale',
}

ELENCO = [
    ('generale', 'Manuale generale', 'le funzionalità generali', 'capitoli 1-7, 12-17, 22, 23, 41, 45 e 52-56, la checklist finale e i problemi frequenti'),
    ('widget', 'Manuale widget', 'l\'editor visuale e i widget', 'capitoli 8-11 e 46-51'),
    ('marketing', 'Manuale marketing', 'newsletter, form, social e gli addon', 'capitoli 18-21, 31-38 e 40'),
    ('crm', 'Manuale CRM', 'contatti, trattative, attività e l\'area dei commerciali', 'capitolo 44'),
    ('sicurezza', 'Manuale sicurezza', 'utenti, email, sicurezza, aggiornamenti, copie e Hubble', 'capitoli 24-30, 39 e 43'),
]

def riquadro(vol):
    r = ['> **I cinque volumi del manuale d\'uso.** I capitoli hanno lo stesso numero in tutti i volumi: quando un capitolo ne cita',
         '> uno che sta in un altro volume, lo dice fra parentesi, per esempio "capitolo 25 (manuale sicurezza)".', '>']
    for v, nome, cosa, caps in ELENCO:
        r.append(f'> - **{nome}**{" (questo)" if v == vol else ""}: {cosa}; {caps}.')
    r.append('> - Per chi costruisce un tema c\'è a parte il **manuale dei temi**.')
    return '\n'.join(r) + '\n\n'

INTRO = {
    'widget': 'Questo volume racconta l\'editor visuale: com\'è fatto e come si costruisce una pagina (capitoli 8-11) e le capacità e i widget '
              'arrivati con la 3.0.0 (capitoli 46-51). Se è la prima volta che apri il pannello, comincia dai capitoli 1, 2 e 3 del manuale generale.\n\n',
    'marketing': 'Questo volume racconta come raccogliere e tenere i contatti: form, popup, newsletter, social (capitoli 18-21), e gli addon, le '
                 'funzioni in più che accendi solo se ti servono (capitoli 31-38 e 40). Il CRM ha un volume suo, il manuale CRM.\n\n',
    'crm': 'Questo volume racconta il CRM: i contatti, le aziende, le trattative, le attività, i preventivi e l\'area dei commerciali fuori dal '
           'pannello. Il CRM è un addon: si accende da Impostazioni > Addon (capitolo 31, manuale marketing) e lavora con i contatti della '
           'newsletter (capitolo 20, manuale marketing).\n\n',
    'sicurezza': 'Questo volume racconta quello che tiene il sito in piedi e al sicuro: gli utenti e i ruoli, le email del sito, il cron, la '
                 'sicurezza, gli aggiornamenti, la copia del sito (anche altrove), Controlla il server e Hubble, la console per chi segue più siti.\n\n',
}

def main(src, out):
    testo = open(src, encoding='utf-8').read()
    righe = testo.split('\n')
    pezzi = []  # (chiave, righe)
    cur = None
    for r in righe:
        if r.startswith('## '):
            m = re.match(r'## (\d+)\. ', r)
            cur = [int(m.group(1)) if m else r[3:].strip(), []]
            pezzi.append(cur)
        if cur is not None:
            cur[1].append(r)
    dove = {}
    for v, _, caps in VOLUMI:
        for c in caps:
            assert c not in dove, f'capitolo {c} in due volumi'
            dove[c] = v
    trovati = [k for k, _ in pezzi if isinstance(k, int)]
    for c in trovati:
        assert c in dove, f'capitolo {c} senza volume'
    for c in dove:
        assert c in trovati, f'capitolo {c} nei volumi ma non nel manuale'
    for k, _ in pezzi:
        if not isinstance(k, int):
            assert k in PARTI, f'parte senza volume: {k}'
    cap_di = lambda n: dove.get(n)

    def rimandi(s, vol):
        def un_numero(n, testo_n):
            v = cap_di(n)
            return testo_n + (f' (manuale {NOME[v]})' if v and v != vol else '')
        # "capitoli 46-51", "capitoli 1, 2 e 3", "capitoli 37 e 39": ogni numero di un altro volume prende il suo
        def lista(m):
            parola, corpo = m.group(1), m.group(2)
            def num(mm):
                a = int(mm.group(1)); b = int(mm.group(2)) if mm.group(2) else a
                vs = {cap_di(x) for x in range(a, b + 1) if cap_di(x)}
                if len(vs) == 1 and (v := vs.pop()) != vol:
                    return mm.group(0) + f' (manuale {NOME[v]})'
                return mm.group(0)
            return parola + re.sub(r'(\d+)(?:-(\d+))?', num, corpo)
        return re.sub(r'\b([Cc]apitol[oi] )((?:\d+(?:-\d+)?)(?:(?:, | e | o )\d+(?:-\d+)?)*)(?![\d(]| \(manuale)', lista, s)

    corpo = {v: [] for v, _, _ in VOLUMI}
    for k, rr in pezzi:
        v = dove[k] if isinstance(k, int) else PARTI[k]
        corpo[v].append(rimandi('\n'.join(rr), v))
    for v, titolo, caps in VOLUMI:
        with open(f'{out}/manuale-{v}.md', 'w', encoding='utf-8') as f:
            f.write(f'# {titolo}\n\nVersione del manuale: plumeCMS 3.3.0, 7 dicembre 2026.\n\n' + riquadro(v) + INTRO.get(v, '')
                    + '\n'.join(corpo[v]).rstrip() + '\n')
        print(v, len([c for c in caps]), 'capitoli')

if __name__ == '__main__':
    main(sys.argv[1], sys.argv[2])
