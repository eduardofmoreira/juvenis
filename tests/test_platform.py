import asyncio
from playwright.async_api import async_playwright
HEAD='<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>[hidden]{display:none!important}body{margin:0}</style></head><body>'
async def vis(pg,sel):
    l=pg.locator(sel); return await l.count() and await l.first.is_visible()
async def main():
    async with async_playwright() as p:
        b=await p.chromium.launch()
        errs=[]
        for w,h in [(400,860),(1280,800)]:
            pg=await b.new_page(viewport={'width':w,'height':h});pg.on('pageerror',lambda e:errs.append(str(e)))
            await pg.set_content(HEAD+open('dist/plataforma.html').read()+'</body></html>')
            await pg.screenshot(path=f'tests/out/home{w}.png',full_page=True)
        # deep test on phone page
        pg=await b.new_page(viewport={'width':400,'height':860});pg.on('pageerror',lambda e:errs.append(str(e)))
        await pg.set_content(HEAD+open('dist/plataforma.html').read()+'</body></html>')
        for n in range(1,14):
            await pg.evaluate(f'openLesson({n},"geral")')
            for tab in ['verso','semana','apres','jogo','geral']:
                await pg.evaluate(f'setTab("{tab}")')
            # deck walk
            await pg.evaluate('setTab("apres")')
            for i in range(32):
                if await vis(pg,'.opt:not([disabled])'): await pg.locator('.opt').first.click()
                if await vis(pg,'text=Revelar'): await pg.click('text=Revelar')
                if await vis(pg,'.deck >> text=Mostrar resposta'): await pg.click('.deck >> text=Mostrar resposta')
                await pg.evaluate('slideGo(1)')
        await pg.evaluate('openLesson(4,"apres")'); await pg.evaluate('t(4).slide=deck(byN(4)).findIndex(s=>s.k==="q");render()')
        await pg.click('text=Sortear juvenil'); await pg.wait_for_timeout(1300)
        await pg.screenshot(path='tests/out/l4q.png')
        # game on lessons 1 and 9 (L9 has fewest verse chunks)
        for n in [1,9]:
            await pg.evaluate(f'openLesson({n},"jogo")')
            await pg.click('text=Começar a subida')
            if n==1: await pg.screenshot(path='tests/out/board1.png',full_page=True)
            for k in ['q','who','tf','word','verse','help','order','report','trouble']:
                await pg.evaluate(f'openChallenge(sectors(byN({n})).find(s=>s.k==="{k}")||sectors(byN({n}))[0])')
                if k in('q','who','tf'): await pg.evaluate('choose(C.ans)')
                if k=='word': await pg.evaluate('(()=>{const W=[...C.word];const used=[];W.forEach(ch=>{const i=C.mix.findIndex((c,j)=>c===ch&&!used.includes(j));used.push(i);place(i)})})()')
                if k=='verse' and await pg.evaluate('C.vmode')!='build': await pg.evaluate('choose(C.ans)')
                if k=='verse':
                    for i in range(20):
                        if C_done:=await pg.evaluate('C.done'): break
                        await pg.evaluate('tapPart(C.got)')
                if k=='order':
                    for i in range(4): await pg.evaluate(f'tapEv({i})')
                if k=='report': await pg.evaluate('showVote()'); await pg.evaluate('vote(1)')
                if k=='trouble' and await vis(pg,'#sheet .opt'): await pg.locator('#sheet .opt').first.click()
                res=await pg.inner_text('#result')
                print(n,k,res.split('\n')[0][:70])
                if n==1 and k=='verse': await pg.screenshot(path='tests/out/verse1.png')
                await pg.evaluate('nextTurn()')
            # spin
            await pg.evaluate('openLesson(%d,"jogo")'%n)
            if await vis(pg,'#spin'):
                await pg.click('#spin'); await pg.wait_for_selector('#modal:not([hidden]) #sheet .tag',timeout=12000); print('spin ->',await pg.inner_text('#sheet .tag'))
                await pg.evaluate('stopTimer();modal.hidden=true;C=null')
        print('ERRS',errs)
        await b.close()
asyncio.run(main())
