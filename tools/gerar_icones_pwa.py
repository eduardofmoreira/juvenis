"""Gera os ícones da PWA da área do juvenil (publico/eu/icones/): carimbo do "Passaporte do Céu".
Uso: python tools/gerar_icones_pwa.py   (precisa do Pillow)"""
from PIL import Image, ImageDraw, ImageFont
import os
TINTA, PAINEL, OURO, PAPEL = (24, 22, 52), (36, 33, 80), (255, 201, 77), (247, 242, 232)
PASTA = os.path.join(os.path.dirname(__file__), '..', 'publico', 'eu', 'icones')
FONTE = 'C:/Windows/Fonts/impact.ttf' if os.path.exists('C:/Windows/Fonts/impact.ttf') else None

def carimbo(lado, area):
    """Desenha em 4x e reduz (bordas suaves). area = fração do lado ocupada pelo carimbo."""
    L = lado * 4
    im = Image.new('RGBA', (L, L), TINTA + (255,))
    d = ImageDraw.Draw(im)
    c, r = L / 2, L * area / 2
    d.ellipse([c - r, c - r, c + r, c + r], fill=PAINEL + (255,))
    for raio, esp in ((r, r * .06), (r * .86, r * .025)):  # moldura dupla
        d.ellipse([c - raio, c - raio, c + raio, c + raio], outline=OURO + (255,), width=max(1, int(esp)))
    # cruz um pouco acima do centro
    h, w, cy = r * .78, r * .16, c - r * .14
    d.rectangle([c - w / 2, cy - h / 2, c + w / 2, cy + h / 2], fill=OURO + (255,))
    d.rectangle([c - h * .32, cy - h * .2 - w / 2, c + h * .32, cy - h * .2 + w / 2], fill=OURO + (255,))
    if FONTE:
        f = ImageFont.truetype(FONTE, int(r * .3))
        t = 'CÉU'
        bx = d.textbbox((0, 0), t, font=f)
        d.text((c - (bx[2] - bx[0]) / 2 - bx[0], cy + h / 2 + r * .05 - bx[1]), t, font=f, fill=PAPEL + (255,))
    im = im.rotate(-6, resample=Image.BICUBIC, fillcolor=TINTA + (255,))  # carimbo levemente inclinado
    return im.resize((lado, lado), Image.LANCZOS).convert('RGB')

os.makedirs(PASTA, exist_ok=True)
for nome, lado, area in (('icone-192.png', 192, .9), ('icone-512.png', 512, .9),
                         ('icone-maskable-512.png', 512, .72), ('apple-touch-icon.png', 180, .84),
                         ('favicon-32.png', 32, .98)):
    carimbo(lado, area).save(os.path.join(PASTA, nome), optimize=True)
    print(nome)
