import asyncio,re,sys,collections
from playwright.async_api import async_playwright
HEAD='<!doctype html><html><head><meta charset="utf-8"><style>[hidden]{display:none!important}body{margin:0}</style></head><body>'
async def run(b,path,label,turns=30):
    pg=await b.new_page(viewport={'width':1920,'height':1080});errs=[];pg.on('pageerror',lambda e:errs.append(str(e)))
    await pg.set_content(HEAD+open(path).read()+'</body></html>')
    await pg.evaluate('S.tv=true;S.goal=99;openLesson(5,"jogo");startGame();render()')
    seen=[]
    for t in range(turns):
        sec=await pg.evaluate('(()=>{const SEC=sectors(byN(G().n));const i=Math.floor(Math.random()*SEC.length);openChallenge(SEC[i]);return SEC[i].k})()')
        txt=await pg.evaluate('(document.querySelector("#sheet .prompt, #sheet .quote")||{}).textContent||""')
        seen.append((sec,txt[:60]))
        await pg.evaluate('stopTimer();modal.hidden=true;C=null;G().turn=(G().turn+1)%G().players.length;save()')
    c=collections.Counter(seen)
    print(label,'turns',turns,'repeats:',sum(v-1 for v in c.values() if v>1))
    for (k,txt),v in c.most_common(8):
        if v>1: print('   ',v,'x',k,'|',txt)
    print('  errs',errs);await pg.close()
async def main():
    async with async_playwright() as p:
        b=await p.chromium.launch()
        await run(b,'dist/plataforma.html','modern')
        await run(b,'dist/plat_legacy_sim.html','chrome47-sim')
        await b.close()
asyncio.run(main())
