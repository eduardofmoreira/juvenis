import asyncio
from playwright.async_api import async_playwright
HEAD='<!doctype html><html><head><meta charset="utf-8"><style>[hidden]{display:none!important}body{margin:0}</style></head><body>'
async def run(b,path,label):
    pg=await b.new_page(viewport={'width':1920,'height':1080});errs=[];pg.on('pageerror',lambda e:errs.append(str(e)))
    await pg.set_content(HEAD+open(path).read()+'</body></html>')
    out=[]
    for n in range(1,14):
        await pg.evaluate(f'S.tv=true;S.goal=99;openLesson({n},"jogo");startGame();render()')
        for t in range(12):
            await pg.evaluate('openChallenge(sectors(byN(G().n)).find(s=>s.k==="verse"))')
            mode=await pg.evaluate('C.vmode')
            if mode=='build':
                for i in range(30):
                    if await pg.evaluate('C.done'):break
                    await pg.evaluate('tapPart(C.got)')
            else:
                ok= t%2==0
                await pg.evaluate(f'choose({ "C.ans" if ok else "(C.ans+1)%4"})')
            res=(await pg.inner_text('#result')).split('\n')[0][:40]
            q=await pg.evaluate('(document.querySelector("#sheet .quote")||{}).textContent||""')
            out.append((n,mode,q[:50],res))
            await pg.evaluate('stopTimer();modal.hidden=true;C=null')
        for t in range(10):
            await pg.evaluate('openChallenge(sectors(byN(G().n)).find(s=>s.k==="order"))')
            ev=await pg.evaluate('C.ev.length')
            await pg.evaluate('C.ev.forEach((_,i)=>tapEv(i))')
            await pg.evaluate('stopTimer();modal.hidden=true;C=null')
    modes={};[modes.__setitem__(m,modes.get(m,0)+1) for _,m,_,_ in out]
    print(label,'modes',modes,'errs',errs[:3])
    for r in out[:6]:print('  ',r)
    await pg.close()
async def main():
    async with async_playwright() as p:
        b=await p.chromium.launch()
        await run(b,'dist/plataforma.html','modern')
        await run(b,'dist/plat_legacy_sim.html','c47')
        await run(b,'dist/plat_tv2018_sim.html','c56')
        await b.close()
asyncio.run(main())
