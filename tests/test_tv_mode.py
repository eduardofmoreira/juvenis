import asyncio
from playwright.async_api import async_playwright
HEAD='<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>[hidden]{display:none!important}body{margin:0}</style></head><body>'
OVER='''(()=>{const a=document.getElementById("app");const out=[];
 out.push("app "+a.scrollHeight+"/"+a.clientHeight+" bodyW "+document.documentElement.scrollWidth+"/"+innerWidth);
 document.querySelectorAll(".slide,.score ol,.sheet").forEach(e=>{if(e.offsetParent&&e.scrollHeight>e.clientHeight+2)out.push("OVER "+e.className+" "+e.scrollHeight+">"+e.clientHeight)});
 return out.join(" | ")})()'''
async def main():
    async with async_playwright() as p:
        b=await p.chromium.launch();errs=[]
        for W,H in [(1920,1080),(960,540),(1366,768)]:
            pg=await b.new_page(viewport={'width':W,'height':H});pg.on('pageerror',lambda e:errs.append(str(e)))
            await pg.set_content(HEAD+open('dist/plataforma.html').read()+'</body></html>')
            await pg.wait_for_timeout(300)
            await pg.click('text=Modo TV')
            tag=f'{W}'
            if W==1920: await pg.screenshot(path=f'tests/out/tv_home.png')
            print(W,'home',await pg.evaluate(OVER))
            # worst-case slides across all lessons
            worst=[]
            for n in range(1,14):
                await pg.evaluate(f'openLesson({n},"apres")')
                for i in range(32):
                    r=await pg.evaluate('(()=>{const e=document.querySelector(".slide");return e.scrollHeight>e.clientHeight+2?e.scrollHeight-e.clientHeight:0})()')
                    if r: worst.append((n,i,r))
                    if await pg.evaluate('deck(byN(V.n))[t(V.n).slide].k=="q"&&t(V.n).ans[t(V.n).slide]===undefined&&!Object.keys(t(V.n).ans).length'):
                        await pg.evaluate('answer(0)')
                        r=await pg.evaluate('(()=>{const e=document.querySelector(".slide");return e.scrollHeight>e.clientHeight+2?e.scrollHeight-e.clientHeight:0})()')
                        if r: worst.append((n,i,'ans',r))
                    await pg.evaluate('slideGo(1)')
            print(W,'slide overflow:',worst[:12],len(worst))
            await pg.evaluate('openLesson(8,"apres");t(8).slide=0;render()')
            if W==1920: await pg.screenshot(path='tests/out/tv_cover8.png')
            await pg.evaluate('t(8).slide=deck(byN(8)).findIndex(s=>s.k==="q")+2;render()'); await pg.click('text=Sortear juvenil'); await pg.wait_for_timeout(1300); await pg.evaluate('answer(1)')
            await pg.screenshot(path=f'tests/out/tv_q_{tag}.png')
            await pg.evaluate('t(8).slide=deck(byN(8)).findIndex(s=>s.k==="w")+1;render()'); await pg.evaluate('revealW()')
            if W==1920: await pg.screenshot(path='tests/out/tv_word.png')
            await pg.evaluate('openLesson(4,"verso")'); await pg.click('text=Esconder palavras')
            if W==1920: await pg.screenshot(path='tests/out/tv_verse.png')
            await pg.evaluate('openLesson(4,"semana")')
            if W==1920: await pg.screenshot(path='tests/out/tv_week.png')
            await pg.evaluate('openLesson(4,"jogo")')
            if W==1920: await pg.screenshot(path='tests/out/tv_setup.png')
            await pg.evaluate('S.goal=6;startGame();G().players[0].pos=3;G().players[1].pos=6-1;render()')
            print(W,'board',await pg.evaluate(OVER))
            await pg.screenshot(path=f'tests/out/tv_board_{tag}.png')
            for k in ['q','who','word','order','verse']:
                await pg.evaluate(f'openChallenge(sectors(byN(4)).find(s=>s.k==="{k}"))')
                await pg.wait_for_timeout(100)
                if k=='q': await pg.keyboard.press('2')
                if k=='order':
                    for i in range(4): await pg.evaluate(f'tapEv({i})')
                print(W,k,await pg.evaluate(OVER),'focus:',await pg.evaluate('document.activeElement.id||document.activeElement.className'))
                if W==1920 or k in('order','q'): await pg.screenshot(path=f'tests/out/tv_m_{k}_{tag}.png')
                await pg.evaluate('stopTimer();modal.hidden=true;C=null;render()')
            # 10 players stress
            await pg.evaluate('for(let i=0;i<4;i++)S.roster.push({name:"Visitante "+(i+1),on:true});startGame();render()')
            print(W,'board10',await pg.evaluate(OVER))
            if W==1920: await pg.screenshot(path='tests/out/tv_board10.png')
            await pg.evaluate('S.roster=S.roster.slice(0,6);save()')
            await pg.close()
        print('ERRS',errs)
        await b.close()
asyncio.run(main())
