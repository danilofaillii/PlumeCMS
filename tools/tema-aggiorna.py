#!/usr/bin/env python3
"""Costruisce il tema "Aggiorna plumeCMS" (releases/diagnosi/aggiorna-plumecms-<versione>.zip) con dentro lo zip di aggiornamento
della versione attuale come pacchetto.txt. Serve ai siti con il motore degli aggiornamenti bloccato dall'antivirus dell'hosting:
si carica da Editor > Temi e si apre in anteprima."""
import json, os, sys, zipfile
REPO = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
v = open(os.path.join(REPO, 'cms/VERSIONE')).read().strip()
agg = os.path.join(REPO, 'releases/cms', f'plumecms-{v}-aggiornamento.zip')
if not os.path.isfile(agg):
    sys.exit(f'manca {agg}: prima python3 tools/cms-pacchetto.py --aggiornamento')
os.makedirs(os.path.join(REPO, 'releases/diagnosi'), exist_ok=True)
dest = os.path.join(REPO, 'releases/diagnosi', f'aggiorna-plumecms-{v}.zip')
def voce(z, nome, dati):
    i = zipfile.ZipInfo(nome, date_time=(2026, 11, 28, 12, 0, 0)); i.external_attr = 0o644 << 16; i.compress_type = zipfile.ZIP_DEFLATED
    z.writestr(i, dati)
with zipfile.ZipFile(dest, 'w') as z:
    voce(z, 'aggiorna-plumecms/tema.json', json.dumps({'nome': 'Aggiorna plumeCMS', 'slug': 'aggiorna-plumecms', 'versione': v,
         'descrizione': f'Non è un tema da attivare: installa plumeCMS {v}. Aprilo con Anteprima.'}, ensure_ascii=False, indent=2))
    voce(z, 'aggiorna-plumecms/funzioni.php', open(os.path.join(REPO, 'tools/tema-aggiorna/funzioni.php'), 'rb').read())
    voce(z, 'aggiorna-plumecms/pacchetto.txt', open(agg, 'rb').read())
print(f'{os.path.relpath(dest, REPO)}: {os.path.getsize(dest) // 1024} KB')
