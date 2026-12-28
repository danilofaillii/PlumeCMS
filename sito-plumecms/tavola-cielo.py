# La tavola delle aperture del cielo (3.17.0): le otto (l'Orbita con i pianeti e le sette nuove) in miniatura, al computer e al
# telefono, con il nome e la riga del manuale. Le foto sono quelle di prove/prova-3170-astro.js (<id>-lungo4-1280.png e -390.png,
# o con il prefisso del tema). uso: python3 -I sito-plumecms/tavola-cielo.py <cartella foto> <file.png> [tema]
import os
import sys
from PIL import Image, ImageDraw, ImageFont

VOCI = [('orbita', 'Orbita con i pianeti', 'I nomi girano sugli anelli, restano dritti.'),
        ('sistema', 'Sistema solare', 'La foto è la stella, i pianeti in orbita.'),
        ('vialattea', 'Via Lattea', 'Tutto un cielo di notte, la foto piccola.'),
        ('cannocchiale', 'Cannocchiale', 'Il cerchio di luce scopre il volto.'),
        ('fasi', 'Fasi lunari', 'Da 4 a 8 tappe, dalla falce alla piena.'),
        ('cometa', 'Cometa', 'Si posa sul pulsante e lascia la scia.'),
        ('alba', 'Alba', 'Un pianeta sale dal basso, il sole spunta.'),
        ('eclissi', 'Eclissi', 'La corona dietro la foto, il disco passa.')]
COLONNE, PC_W, PC_H, TEL_W, TEL_H, SPAZIO, TESTA = 2, 600, 470, 200, 470, 28, 70
FONDO, TESTO, TESTO2, NUMERO, BORDO = (6, 10, 23), (236, 238, 248), (160, 168, 196), (34, 211, 238), (40, 46, 80)


def carattere(peso, misura):
    for f in (f'/usr/share/fonts/opentype/inter/Inter-{peso}.otf', '/usr/share/fonts/truetype/crosextra/Carlito-Bold.ttf',
              '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf'):
        if os.path.exists(f):
            return ImageFont.truetype(f, misura)
    return ImageFont.load_default(size=misura)


def miniatura(file, larg, alto):
    """L'apertura intera rimpicciolita dentro la casella, senza tagli né deformazioni; il resto della casella col fondo della pagina."""
    im = Image.open(file).convert('RGB')
    k = min(larg / im.width, alto / im.height)
    im = im.resize((max(1, round(im.width * k)), max(1, round(im.height * k))), Image.LANCZOS)
    cas = Image.new('RGB', (larg, alto), im.getpixel((2, im.height - 2)))
    cas.paste(im, ((larg - im.width) // 2, 0))
    maschera = Image.new('L', cas.size, 0)
    ImageDraw.Draw(maschera).rounded_rectangle([0, 0, larg - 1, alto - 1], radius=10, fill=255)
    return cas, maschera


def main(sorgente, dest, tema=''):
    pre = tema + '-' if tema else ''
    cas_w = PC_W + 18 + TEL_W
    cas_h = TESTA + max(PC_H, TEL_H)
    righe = (len(VOCI) + COLONNE - 1) // COLONNE
    alto_titolo = 120
    foglio = Image.new('RGB', (COLONNE * cas_w + (COLONNE + 1) * SPAZIO * 2, alto_titolo + righe * cas_h + (righe + 1) * SPAZIO), FONDO)
    d = ImageDraw.Draw(foglio)
    d.text((SPAZIO * 2, 34), 'APERTURE DEL CIELO · plumeCMS 3.17.0', fill=NUMERO, font=carattere('Bold', 20))
    d.text((SPAZIO * 2, 64), 'Otto disposizioni intere, al computer (1280 px) e al telefono (390 px)' + (f', tema {tema.capitalize()}' if tema else ''),
           fill=TESTO, font=carattere('SemiBold', 26))
    f_num, f_nome, f_riga = carattere('Bold', 22), carattere('Bold', 22), carattere('Regular', 17)
    for k, (id_, nome, riga) in enumerate(VOCI):
        x = SPAZIO * 2 + (k % COLONNE) * (cas_w + SPAZIO * 2)
        y = alto_titolo + SPAZIO + (k // COLONNE) * (cas_h + SPAZIO)
        d.text((x, y + 4), f'{k + 1:02d}', fill=NUMERO, font=f_num)
        d.text((x + 40, y + 4), nome, fill=TESTO, font=f_nome)
        d.text((x + 40, y + 36), riga, fill=TESTO2, font=f_riga)
        pc, m1 = miniatura(os.path.join(sorgente, f'{pre}{id_}-lungo4-1280.png'), PC_W, PC_H)
        tel, m2 = miniatura(os.path.join(sorgente, f'{pre}{id_}-lungo4-390.png'), TEL_W, TEL_H)
        foglio.paste(pc, (x, y + TESTA), m1)
        foglio.paste(tel, (x + PC_W + 18, y + TESTA), m2)
        d.rounded_rectangle([x - 1, y + TESTA - 1, x + PC_W, y + TESTA + PC_H], radius=10, outline=BORDO, width=1)
        d.rounded_rectangle([x + PC_W + 17, y + TESTA - 1, x + PC_W + 18 + TEL_W, y + TESTA + TEL_H], radius=10, outline=BORDO, width=1)
    foglio.save(dest)
    print(dest, foglio.size)


if __name__ == '__main__':
    main(sys.argv[1], sys.argv[2], sys.argv[3] if len(sys.argv) > 3 else '')
