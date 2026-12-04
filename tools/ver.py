#!/usr/bin/env python3
"""
Regola di Danilo (4 dicembre 2026): a ogni versione gli zip vanno nella cartella _Ver del ramo Progetto, al massimo gli ultimi 10.
Gli zip scelti da Danilo: il pacchetto unico di plumeCMS (releases/consegna/plumecms-<v>-pacchetto-unico.zip) e l'aggiornamento della
console Hubble (releases/hubble/hubble.plumecms-<v>-aggiornamento.zip). Si lancia dopo tools/consegna.py; poi git add _Ver, commit e push.

uso: python3 tools/ver.py [versione]   (di partenza cms/VERSIONE)
"""
import os
import shutil
import sys

RADICE = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
VER = os.path.join(RADICE, '_Ver')
MASSIMO = 10


def versione_di(nome):
    for pre in ('hubble.plumecms-', 'plumecms-'):
        if nome.startswith(pre):
            v = nome[len(pre):].split('-')[0]
            try:
                return tuple(int(x) for x in v.split('.'))
            except ValueError:
                return (0,)
    return (0,)


def main():
    v = sys.argv[1] if len(sys.argv) > 1 else open(os.path.join(RADICE, 'cms', 'VERSIONE'), encoding='utf-8').read().strip()
    sorgenti = [
        os.path.join(RADICE, 'releases', 'consegna', f'plumecms-{v}-pacchetto-unico.zip'),
        os.path.join(RADICE, 'releases', 'hubble', f'hubble.plumecms-{v}-aggiornamento.zip'),
    ]
    manca = [s for s in sorgenti if not os.path.isfile(s)]
    if manca:
        sys.exit('ERRORE: mancano ' + ', '.join(os.path.relpath(m, RADICE) for m in manca))
    os.makedirs(VER, exist_ok=True)
    for s in sorgenti:
        if os.path.getsize(s) > 95 * 1024 * 1024:
            sys.exit(f'ERRORE: {os.path.basename(s)} supera 95 MB: GitHub rifiuta i file oltre 100 MB')
        shutil.copy2(s, os.path.join(VER, os.path.basename(s)))
    zip_ = sorted((f for f in os.listdir(VER) if f.endswith('.zip')), key=lambda f: (versione_di(f), f), reverse=True)
    for f in zip_[MASSIMO:]:
        os.remove(os.path.join(VER, f))
        print('tolto:', f)
    for f in zip_[:MASSIMO]:
        print('in _Ver:', f)


if __name__ == '__main__':
    main()
