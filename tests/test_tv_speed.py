"""Modo TV em aparelho lento: conta as medições de layout (tvRatio) de cada tipo de ação.
Cada medição refaz o layout da página inteira (~100 ms na TV de 2017), então o limite é em medições, não em tempo:
tela repetida não mede, tela parecida mede até 2 vezes, tela nova até 4, e um toque dentro de um desafio 1 vez.
Também confere que a roleta girada não muda o tamanho da fonte (os cantos do SVG ficam cortados no .wheel-clip)."""
import asyncio, sys
from playwright.async_api import async_playwright
HEAD = '<!doctype html><html><head><meta charset="utf-8"><style>[hidden]{display:none!important}body{margin:0}</style><script>(function(){var s=777;Math.random=function(){s=(s*1103515245+12345)%2147483648;return s/2147483648}})()</script></head><body>'
INST = '(()=>{window.__n=0;const f=window.tvRatio;window.tvRatio=function(){__n++;return f()}})()'
ROSTER = '["Maria Eduarda","João Pedro","Valentina","Bernardo","Ana","Davi","Lara","Betina","Isaac","Danilo","Samuel Augusto","Samuel França"]'

async def run(b, path, lab):
    fails = []
    for W, H in [(1920, 1080), (1366, 657)]:
        pg = await b.new_page(viewport={'width': W, 'height': H}); errs = []
        pg.on('pageerror', lambda e: errs.append(str(e)))
        await pg.set_content(HEAD + open(path, encoding='utf-8').read() + '</body></html>'); await pg.wait_for_timeout(250)
        await pg.evaluate(f'S.tv=true;S.sound=false;RM=true;S.roster={ROSTER}.map(n=>({{name:n,on:true}}));render()')
        await pg.evaluate(INST)

        async def med(nome, js, limite):
            n = await pg.evaluate('async(js)=>{__n=0;(0,eval)(js);await new Promise(r=>setTimeout(r,30));return __n}', js)
            if n > limite: fails.append(f'{lab} {W}x{H} {nome}: {n} medições (limite {limite})')
            return n
        over = lambda: pg.evaluate('tvOver()')

        await med('abrir lição (tela nova)', 'openLesson(10,"geral")', 4)
        await med('aba semana (tela nova)', 'setTab("semana")', 4)
        await med('voltar à aba geral (tela repetida)', 'setTab("geral")', 0)
        await med('voltar à aba semana (tela repetida)', 'setTab("semana")', 0)
        await med('mesma aba em outra lição (tela parecida)', 'openLesson(11,"semana")', 4)
        await pg.evaluate('openLesson(10,"apres")')
        for i in range(6): await med(f'slide {i + 1}', 'slideGo(1)', 4)
        for i in range(6): await med('slide de volta (tela repetida)', 'slideGo(-1)', 0)
        if await over(): fails.append(f'{lab} {W}x{H} apresentação vazou')

        await pg.evaluate('openLesson(10,"jogo");S.goal=5;startGame();render()')
        fonte = await pg.evaluate('document.documentElement.style.fontSize')
        # A roleta em vários ângulos não pode mudar a fonte nem custar mais que a conferência
        for rot in (17, 45, 123, 200, 301):
            await med(f'tabuleiro com a roleta em {rot}°', f'G().rot={rot};G().turn=(G().turn+1)%G().players.length;render()', 2)
            f2 = await pg.evaluate('document.documentElement.style.fontSize')
            if f2 != fonte: fails.append(f'{lab} {W}x{H} roleta em {rot}° mudou a fonte: {fonte} -> {f2}')
        for k in ['q', 'who', 'tf', 'word', 'order', 'verse', 'report']:
            await med(f'abrir desafio {k}', f'openChallenge(sectors(byN(10)).find(s=>s.k==="{k}"))', 5)
            if k == 'word':
                for j in range(3): await med('letra', 'var w=[...C.word],j=C.mix.findIndex(function(ch,i){return ch===w[C.built.length]&&C.built.indexOf(i)<0});if(C.built.length<w.length-1)place(j)', 1)
            if k == 'order':
                for j in range(2): await med('fato', f'tapEv({j})', 1)
            if await over(): fails.append(f'{lab} {W}x{H} desafio {k} vazou')
            await med('próxima vez', 'stopTimer();nextTurn()', 2)
            if await over(): fails.append(f'{lab} {W}x{H} tabuleiro vazou depois de {k}')
        if errs: fails.append(f'{lab} {W}x{H} erros de JS: {errs}')
        await pg.close()
    print(lab, 'ok' if not fails else 'FALHA'); [print('   ', f) for f in fails]
    return not fails

async def main():
    async with async_playwright() as p:
        b = await p.chromium.launch()
        ok = await run(b, 'dist/plataforma.html', 'modern')
        ok = await run(b, 'dist/plat_legacy_sim.html', 'chrome47-sim') and ok
        await b.close()
    print('ok: o Modo TV mede pouco em cada ação' if ok else 'FALHA: o Modo TV voltou a medir demais')
    if not ok: sys.exit(1)
asyncio.run(main())
