# 3.1.0 velocità: dalla misura delle aperture (aperture310-misura.js) alla tabella VEL_HERO di cms/includes/velocita-foto.php.
# Per fascia (telefono fino a 700 px misurati, tablet 767-1024, computer 1100-1440) il massimo più il 2%: px fissi o parte della
# larghezza utile della sezione (min(schermo, 1180) meno i margini), quella che sbaglia di meno. uso: python3 aperture310-tabella.py misure.txt
import sys, math
righe = open(sys.argv[1]).read().split('\n')
dati = {}
for r in righe:
    if not r.strip(): continue
    vw, *voci = r.split(' ')
    vw = int(vw)
    for v in voci:
        nome, ws = v.split(':')
        ws = [int(x) for x in ws.split('/') if x and int(x) > 0]
        dati.setdefault(nome, {})[vw] = max(ws) if ws else 0
def C(vw):
    pad = 16 if vw <= 600 else 24
    return min(vw, 1180) - 2 * pad
bande = {'m': [360, 390, 600, 700], 't': [767, 800, 900, 1024], 'd': [1100, 1180, 1280, 1440]}
out = []
for nome, m in dati.items():
    voce = []
    for b, punti in bande.items():
        pts = [(v, m[v]) for v in punti if m.get(v)]
        if not pts: voce.append('null'); continue
        P = math.ceil(max(w for _, w in pts) * 1.02)
        F = max(w / C(v) for v, w in pts) * 1.02
        rp = max(P / w for _, w in pts)
        rf = max(F * C(v) / w for v, w in pts)
        voce.append(str(P) if rp <= rf else ('%.3f' % F))
    out.append("'%s' => [%s]" % (nome, ', '.join(voce)))
print(', '.join(out))
