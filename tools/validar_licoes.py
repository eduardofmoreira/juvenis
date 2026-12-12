"""Confere se as lições seguem o formato de data/SCHEMA.md.

  python3 tools/validar_licoes.py                  -> data/ (Pré-adolescentes)
  python3 tools/validar_licoes.py data/adolescentes
  python3 tools/validar_licoes.py data/adolescentes/l03.json

Sai com código 1 se houver erro. Avisos não reprovam.
"""
import glob, json, os, re, sys

DIAS = ['Sábado', 'Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta']
PALAVRA = re.compile(r'^[A-ZÁÀÂÃÉÊÍÓÔÕÚÜÇ]{4,11}$')


def texto(v):
    return isinstance(v, str) and v.strip() != ''


def perguntas(lista, nome, qtd, erros, avisos):
    if not isinstance(lista, list) or len(lista) != qtd:
        erros.append(f'{nome}: precisa ter exatamente {qtd} itens')
        return []
    pos = []
    for i, q in enumerate(lista, 1):
        if not (isinstance(q, dict) and texto(q.get('q')) and texto(q.get('r'))):
            erros.append(f'{nome}[{i}]: falta "q" ou "r"')
            continue
        o = q.get('o')
        if not (isinstance(o, list) and len(o) == 3 and all(texto(x) for x in o) and len(set(o)) == 3):
            erros.append(f'{nome}[{i}]: precisa de 3 opções diferentes')
        if q.get('a') not in (0, 1, 2):
            erros.append(f'{nome}[{i}]: "a" precisa ser 0, 1 ou 2')
        else:
            pos.append(q['a'])
    if pos and max(pos.count(k) for k in (0, 1, 2)) > 5:
        avisos.append(f'{nome}: a resposta certa cai quase sempre na mesma posição {pos}')
    return [q.get('q') for q in lista if isinstance(q, dict)]


def afirmacoes(lista, nome, qtd, erros, avisos):
    if not isinstance(lista, list) or len(lista) != qtd:
        erros.append(f'{nome}: precisa ter exatamente {qtd} itens')
        return []
    for i, t in enumerate(lista, 1):
        if not (isinstance(t, dict) and texto(t.get('t')) and isinstance(t.get('a'), bool) and texto(t.get('r'))):
            erros.append(f'{nome}[{i}]: falta "t", "a" (true/false) ou "r"')
        elif t['a'] is False and not texto(t.get('x')):
            erros.append(f'{nome}[{i}]: afirmação falsa sem explicação em "x"')
        elif 'x' not in t:
            erros.append(f'{nome}[{i}]: falta "x" (use "" quando for verdadeira)')
    v = sum(1 for t in lista if isinstance(t, dict) and t.get('a') is True)
    if v == 0 or v == len(lista):
        erros.append(f'{nome}: precisa misturar verdadeiras e falsas')
    return [t.get('t') for t in lista if isinstance(t, dict)]


def validar(arquivo):
    erros, avisos = [], []
    try:
        l = json.load(open(arquivo, encoding='utf-8'))
    except Exception as ex:
        return [f'JSON inválido: {ex}'], []
    n = l.get('n')
    esperado = int(re.search(r'l(\d\d)\.json$', arquivo.replace('\\', '/')).group(1))
    if n != esperado:
        erros.append(f'"n" é {n!r}, mas o arquivo é da lição {esperado}')
    for k in ('date', 'title', 'subtitle', 'refs', 'msg', 'summary', 'testimony'):
        if not texto(l.get(k)):
            erros.append(f'falta "{k}"')
    if not isinstance(l.get('study'), str):
        erros.append('falta "study" (pode ser "")')
    v = l.get('verse')
    if not (isinstance(v, dict) and texto(v.get('text')) and texto(v.get('ref'))):
        erros.append('"verse" precisa de "text" e "ref"')
    elif len(v['text'].split()) > 55:
        avisos.append(f'verso longo para montar no jogo ({len(v["text"].split())} palavras)')
    d = l.get('days')
    if not (isinstance(d, list) and [x.get('d') for x in d if isinstance(x, dict)] == DIAS and all(texto(x.get('t')) for x in d)):
        erros.append('"days" precisa ter os 7 dias, de Sábado a Sexta, com "t"')
    elif any('rv' in x and not re.match(r'^Salmo \d+$', str(x['rv'])) for x in d):
        erros.append('"days": "rv" deve ser "Salmo N" (o salmo do Reavivados por Sua Palavra)')
    w = l.get('weekly')
    if not (isinstance(w, dict) and texto(w.get('title')) and texto(w.get('how')) and isinstance(w.get('answer'), str)):
        erros.append('"weekly" precisa de "title", "how" e "answer" (pode ser "")')
    qs = perguntas(l.get('questions'), 'questions', 10, erros, avisos)
    if isinstance(l.get('questions'), list):
        ds = [q.get('d') for q in l['questions'] if isinstance(q, dict)]
        if any(x not in DIAS for x in ds):
            erros.append('questions: cada pergunta precisa de "d" com o dia (Sábado a Sexta)')
        else:
            if ds != sorted(ds, key=DIAS.index):
                erros.append('questions: as perguntas precisam estar na ordem dos dias')
            falta = [x for x in DIAS[1:] if x not in ds]
            if falta:
                erros.append(f'questions: nenhuma pergunta de {", ".join(falta)} (de Domingo a Sexta, pelo menos 1 por dia)')
    qg = perguntas(l.get('questions_game'), 'questions_game', 10, erros, avisos)
    ts = afirmacoes(l.get('tf'), 'tf', 8, erros, avisos)
    tg = afirmacoes(l.get('tf_game'), 'tf_game', 6, erros, avisos)
    for nome, lista in (('perguntas', qs + qg), ('afirmações', ts + tg)):
        rep = sorted({x for x in lista if x and lista.count(x) > 1})
        if rep:
            erros.append(f'{nome} repetidas: {rep}')
    who = l.get('who')
    if not (isinstance(who, dict) and isinstance(who.get('names'), list) and isinstance(who.get('items'), list)):
        erros.append('"who" precisa de "names" e "items"')
    else:
        if not 5 <= len(who['names']) <= 7 or len(set(who['names'])) != len(who['names']):
            erros.append('"who.names": de 5 a 7 nomes diferentes')
        if not 4 <= len(who['items']) <= 8:
            erros.append('"who.items": de 4 a 8 falas')
        for i, it in enumerate(who['items'], 1):
            if not (isinstance(it, dict) and texto(it.get('t')) and texto(it.get('r'))):
                erros.append(f'who.items[{i}]: falta "t" ou "r"')
            elif it.get('a') not in who['names']:
                erros.append(f'who.items[{i}]: "{it.get("a")}" não está em names')
    ws = l.get('words')
    if not (isinstance(ws, list) and len(ws) == 10):
        erros.append('"words": exatamente 10')
    else:
        for i, p in enumerate(ws, 1):
            if not (isinstance(p, list) and len(p) == 2 and isinstance(p[0], str) and PALAVRA.match(p[0]) and texto(p[1])):
                erros.append(f'words[{i}]: {p!r} (palavra única em MAIÚSCULAS, 4 a 11 letras, mais a dica)')
        if len({p[0] for p in ws if isinstance(p, list) and p}) != 10:
            erros.append('"words": há palavra repetida')
    o = l.get('order')
    if not (isinstance(o, list) and len(o) == 2 and all(
            isinstance(x, dict) and texto(x.get('t')) and texto(x.get('r')) and isinstance(x.get('e'), list)
            and len(x['e']) == 4 and all(texto(f) for f in x['e']) for x in o)):
        erros.append('"order": exatamente 2 conjuntos com "t", "r" e 4 fatos em "e"')
    r = l.get('report')
    if not (isinstance(r, list) and len(r) == 4 and all(isinstance(x, dict) and texto(x.get('t')) and texto(x.get('r')) for x in r)):
        erros.append('"report": exatamente 4 missões com "t" e "r"')
    t = l.get('theme')
    if not (isinstance(t, dict) and all(texto(t.get(k)) for k in ('help', 'helpText', 'trouble', 'troubleText'))):
        erros.append('"theme" precisa de help, helpText, trouble e troubleText')
    if not (isinstance(l.get('color'), str) and re.match(r'^#[0-9A-Fa-f]{6}$', l['color'])):
        erros.append('"color" precisa ser #RRGGBB')
    return erros, avisos


def main():
    alvo = sys.argv[1] if len(sys.argv) > 1 else 'data'
    arquivos = [alvo] if alvo.endswith('.json') else sorted(glob.glob(os.path.join(alvo, 'l[0-9][0-9].json')))
    if not arquivos:
        sys.exit(f'Nenhuma lição em {alvo}')
    falhou = False
    cores = {}
    for a in arquivos:
        erros, avisos = validar(a)
        try:
            cores.setdefault(json.load(open(a, encoding='utf-8')).get('color', '').upper(), []).append(os.path.basename(a))
        except Exception:
            pass
        print(('ERRO  ' if erros else 'ok    ') + a)
        for e in erros:
            print('   - ' + e)
        for w in avisos:
            print('   ~ ' + w)
        falhou = falhou or bool(erros)
    for cor, quem in cores.items():
        if len(quem) > 1:
            print(f'   ~ cor {cor} repetida em {", ".join(quem)}')
    sys.exit(1 if falhou else 0)


if __name__ == '__main__':
    main()
