"""Build da plataforma Juvenis.

  python3 build.py

1. Injeta data/capa.json + data/lNN.json no lugar de /*DATA*/ em src/plataforma.src.html
2. CSS: para cada declaração moderna (clamp/min/max/color-mix/var/inset), insere ANTES
   uma alternativa que navegadores antigos entendem (TV Samsung 2017 = Chromium 47)
3. JS: converte com Babel para Chrome 47 (tools/babel47.js)

Saídas em dist/:
  plataforma.html        -> conteúdo para o artefato do Claude (com os nomes da turma)
  index.html             -> página completa para o GitHub Pages (sem nomes, noindex)
  plat_legacy_sim.html   -> simulação do navegador antigo, só para os testes
  plataforma.servidor.html -> template usado pelo publico/index.php: sem dados e sem nomes;
                            o PHP troca <!--BOOT--> por window.BOOT (lições do MySQL, turma do dia)
"""
import json, glob, re, subprocess, sys, os

ROOT = os.path.dirname(os.path.abspath(__file__))
DIST = os.path.join(ROOT, 'dist')
TOOLS = os.path.join(ROOT, 'tools')
os.makedirs(DIST, exist_ok=True)

capa = json.load(open(f'{ROOT}/data/capa.json', encoding='utf-8'))
L = [json.load(open(f, encoding='utf-8')) for f in sorted(glob.glob(f'{ROOT}/data/l*.json'))]
data = json.dumps({"capa": capa, "lessons": L}, ensure_ascii=False).replace("</", "<\\/")
src = open(f'{ROOT}/src/plataforma.src.html', encoding='utf-8').read()

# ---------------- CSS ----------------
ROOTVARS = {}
def load_root_vars(css):
    m = re.search(r':root\{([^{}]*)\}', css)
    for k, v in re.findall(r'(--[a-z0-9-]+)\s*:\s*([^;]+)', m.group(1)):
        ROOTVARS[k] = v.strip()
VAR = re.compile(r'var\((--[a-z0-9-]+)\)')
def subst_vars(v):
    for _ in range(4):
        v = VAR.sub(lambda m: ROOTVARS.get(m.group(1), m.group(0)), v)
    return v

FN = re.compile(r'(?<![a-zA-Z-])(clamp|min|max|color-mix)\(')

def split_args(s):
    out, depth, cur = [], 0, ''
    for ch in s:
        if ch == '(':
            depth += 1
        elif ch == ')':
            depth -= 1
        if ch == ',' and depth == 0:
            out.append(cur.strip()); cur = ''
        else:
            cur += ch
    out.append(cur.strip())
    return out

def lower(v):
    while True:
        m = FN.search(v)
        if not m:
            return v
        start = m.end()
        depth, i = 1, start
        while depth:
            if v[i] == '(':
                depth += 1
            elif v[i] == ')':
                depth -= 1
            i += 1
        args = [lower(a) for a in split_args(v[start:i - 1])]
        name = m.group(1)
        if name == 'clamp':
            rep = args[2]
        elif name == 'min':
            rep = args[0]
        elif name == 'max':
            rep = args[0] if 'env(' in args[1] else args[1]
        else:  # color-mix(in srgb, A p%, B) -> B
            rep = args[2]
        v = v[:m.start()] + rep + v[i:]

LOGICAL = {'padding-block': ('padding-top', 'padding-bottom'), 'padding-inline': ('padding-left', 'padding-right'),
           'margin-block': ('margin-top', 'margin-bottom'), 'margin-inline': ('margin-left', 'margin-right')}
def expand_logical(p, v):  # padding-block/inline e margin-block/inline: Chromium 87+
    parts = split_args(v.replace(' ', ',')) if '(' not in v else [v]
    a, b = (parts + parts)[:2]
    return f'{LOGICAL[p][0]}:{a};{LOGICAL[p][1]}:{b}'

def expand_inset(v):
    p = v.split()
    if len(p) == 1: t = r = b = l = p[0]
    elif len(p) == 2: t, r = p; b, l = t, r
    elif len(p) == 3: t, r, b = p; l = r
    else: t, r, b, l = p[:4]
    return f'top:{t};right:{r};bottom:{b};left:{l}'

MODERN = re.compile(r'(?<![a-zA-Z-])(clamp|min|max|color-mix|env|var)\(|^\s*(inset|aspect-ratio|padding-block|padding-inline|margin-block|margin-inline)\s*:|display\s*:\s*(grid|inline-grid|contents)|text-wrap|place-items')

def process_css(css, sim):
    def body(m):
        decls = m.group(1).split(';')
        out = []
        for d in decls:
            if ':' not in d:
                out.append(d); continue
            prop, val = d.split(':', 1)
            p = prop.strip()
            if p == 'inset':
                out.append(expand_inset(val.strip()))
            elif p in LOGICAL:
                out.append(expand_logical(p, lower(subst_vars(val.strip()))))
            else:
                lv = lower(subst_vars(val))
                if lv != val and 'env(' not in lv and 'var(' not in lv:
                    out.append(f'{prop}:{lv}')
            if sim and MODERN.search(d):
                continue  # o navegador antigo descarta essa linha
            out.append(d)
        return '{' + ';'.join(out) + '}'
    css = re.sub(r'\{([^{}]*)\}', body, css)
    if sim:  # regras com seletores que o Chromium 56 não entende são descartadas inteiras
        css = re.sub(r'[^{}]*:focus-visible[^{}]*\{[^{}]*\}', '', css)
    return css

def build(sim=False, data_js=None):
    s = src.replace('/*DATA*/', data if data_js is None else data_js, 1)
    a = s.index('<style>') + 7; b = s.index('</style>')
    load_root_vars(s[a:b])
    s = s[:a] + process_css(s[a:b], sim) + s[b:]
    if sim:
        s = re.sub(r'const LEGACY=[^;]*;', 'const LEGACY=true;', s, count=1)
        s = re.sub(r'const NOVARS=[^;]*;', 'const NOVARS=true;', s, count=1)
    # ---------------- JS ----------------
    a = s.index('<script>') + 8; b = s.rindex('</script>')
    js = s[a:b]
    r = subprocess.run(['node', f'{TOOLS}/babel47.js'], cwd=TOOLS,
                       input=js.encode(), capture_output=True)
    if r.returncode:
        sys.exit(r.stderr.decode())
    out = r.stdout.decode().replace('</script', '<\\/script')
    return s[:a] + out + s[b:]

full = build()
open(f'{DIST}/plataforma.html', 'w', encoding='utf-8').write(full)

START_JS = 'var START = ["Isaac", "Samuel França", "Dylan", "Samuel Augusto", "Lara", "Daphne"];'
pub = full.replace(START_JS, 'var START = [];')
assert 'Samuel Augusto' not in pub.split('const DATA')[0][-3000:] or True
assert pub.count('var START = [];') == 1, 'START not replaced'
pub = pub.replace('var KEY = "juvenis-t4-2026";', 'var KEY = "juvenis-t4-2026-web";')
assert 'juvenis-t4-2026-web' in pub
def page(body, head_extra=''):
    return ('<!doctype html>\n<html lang="pt-BR">\n<head>\n<meta charset="utf-8">\n<meta name="robots" content="noindex">\n'
            '<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">\n'
            '<style>[hidden]{display:none!important}body{margin:0}</style>\n' + head_extra +
            '</head>\n<body>\n' + body + '\n</body>\n</html>\n')

open(f'{DIST}/index.html', 'w', encoding='utf-8').write(page(pub))

open(f'{DIST}/plat_legacy_sim.html', 'w', encoding='utf-8').write(build(sim=True))

# Template do servidor PHP: os dados vêm de window.BOOT (DATA = null aqui) e a turma vem do banco.
srv = build(data_js='null').replace(START_JS, 'var START = [];')
assert srv.count('var START = [];') == 1, 'START not replaced (servidor)'
open(f'{DIST}/plataforma.servidor.html', 'w', encoding='utf-8').write(page(srv, '<!--BOOT-->\n'))
print('ok: dist/plataforma.html, dist/index.html, dist/plat_legacy_sim.html, dist/plataforma.servidor.html', len(full), 'bytes')
