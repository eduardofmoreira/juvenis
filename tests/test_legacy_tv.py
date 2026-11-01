import asyncio,re
from playwright.async_api import async_playwright
HEAD='<!doctype html><html><head><meta charset="utf-8"><style>[hidden]{display:none!important}body{margin:0}</style></head><body>'
SIM=open('dist/plat_legacy_sim.html').read()
SIM=re.sub(r'const LEGACY = [^;]*;','const LEGACY = true;',SIM,1)
OVER='''(()=>{const a=document.getElementById("app");const out=["app "+a.scrollHeight+"/"+a.clientHeight+" W "+document.documentElement.scrollWidth];
 document.querySelectorAll(".slide,.score ol,.sheet,.tvcard").forEach(e=>{if(e.offsetParent&&e.scrollHeight>e.clientHeight+2)out.push("OVER "+e.className+" "+e.scrollHeight+">"+e.clientHeight)});return out.join(" | ")})()'''
async def main():
    async with async_playwright() as p:
        b=await p.chromium.launch();errs=[]
        pg=await b.new_page(viewport={'width':1920,'height':1080});pg.on('pageerror',lambda e:errs.append(str(e)))
        await pg.set_content(HEAD+SIM+'</body></html>')
        print('legacy class',await pg.evaluate('document.documentElement.className'))
        await pg.screenshot(path='tests/out/leg_home_normal.png')
        await pg.click('text=Modo TV')
        print('home',await pg.evaluate(OVER)); await pg.screenshot(path='tests/out/leg_home.png')
        await pg.evaluate('openLesson(5,"apres");t(5).slide=0;render()'); await pg.screenshot(path='tests/out/leg_cover.png')
        await pg.evaluate('t(5).slide=2;render()'); await pg.click('text=Sortear juvenil'); await pg.wait_for_timeout(1300); await pg.keyboard.press('1')
        print('q',await pg.evaluate(OVER)); await pg.screenshot(path='tests/out/leg_q.png')
        await pg.evaluate('t(5).slide=14;render()'); await pg.evaluate('revealW()'); await pg.screenshot(path='tests/out/leg_word.png')
        worst=[]
        for n in range(1,14):
            await pg.evaluate(f'openLesson({n},"apres")')
            for i in range(25):
                r=await pg.evaluate('(()=>{const e=document.querySelector(".slide");return e.scrollHeight>e.clientHeight+2?e.scrollHeight-e.clientHeight:0})()')
                if r: worst.append((n,i,r))
                await pg.evaluate('slideGo(1)')
        print('slide overflow',worst)
        await pg.evaluate('openLesson(5,"verso")'); await pg.click('text=Esconder palavras'); await pg.screenshot(path='tests/out/leg_verse.png')
        await pg.evaluate('openLesson(5,"semana")'); await pg.screenshot(path='tests/out/leg_week.png')
        await pg.evaluate('openLesson(5,"jogo")'); await pg.screenshot(path='tests/out/leg_setup.png',full_page=True)
        await pg.evaluate('startGame();G().players[0].pos=3;G().players[1].pos=5;render()')
        print('board',await pg.evaluate(OVER)); await pg.screenshot(path='tests/out/leg_board.png')
        for k in ['q','who','tf','word','order','verse','report','trouble']:
            await pg.evaluate(f'openChallenge(sectors(byN(5)).find(s=>s.k==="{k}"))'); await pg.wait_for_timeout(80)
            if k=='order':
                for i in range(4): await pg.evaluate(f'tapEv({i})')
            if k in('q','tf'): await pg.keyboard.press('1')
            print(k,await pg.evaluate(OVER)); await pg.screenshot(path=f'tests/out/leg_m_{k}.png')
            await pg.evaluate('stopTimer();modal.hidden=true;C=null;render()')
        await pg.evaluate('for(let i=0;i<4;i++)S.roster.push({name:"Visitante "+(i+1),on:true});startGame();render()')
        print('board10',await pg.evaluate(OVER)); await pg.screenshot(path='tests/out/leg_board10.png')
        # turma grande com nomes longos: o placar não pode passar da largura nem precisar de rolagem
        await pg.evaluate('for(const n of ["Maria Eduarda Fernandes","João Pedro Albuquerque","Valentina Souza","Bernardo"])S.roster.push({name:n,on:true});startGame();render()')
        print('board14 placar',await pg.evaluate('(()=>{const o=document.querySelector(".score ol");return "h "+(o.scrollWidth-o.clientWidth)+" v "+(o.scrollHeight-o.clientHeight)+" pagina "+(document.documentElement.scrollWidth-innerWidth)})()'))
        await pg.screenshot(path='tests/out/leg_board14.png')
        print('ERRS',errs);await b.close()
asyncio.run(main())
