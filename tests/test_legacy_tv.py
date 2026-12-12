import asyncio,re,os,sys
from playwright.async_api import async_playwright
HEAD='<!doctype html><html><head><meta charset="utf-8"><style>[hidden]{display:none!important}body{margin:0}</style></head><body>'
SIM=open('dist/plat_legacy_sim.html').read()
SIM=re.sub(r'const LEGACY = [^;]*;','const LEGACY = true;',SIM,1)
OVER='''(()=>{const a=document.getElementById("app");const out=["app "+a.scrollHeight+"/"+a.clientHeight+" W "+document.documentElement.scrollWidth];
 document.querySelectorAll(".slide,.score ol,.sheet,.tvcard").forEach(e=>{if(e.offsetParent&&e.scrollHeight>e.clientHeight+2)out.push("OVER "+e.className+" "+e.scrollHeight+">"+e.clientHeight)});return out.join(" | ")})()'''
# O que a simulação de CSS não pega: APIs que o Chromium 47 não tem. Tela cheia só com prefixo webkit
# (a falsa abaixo só registra a chamada) e sem Node.isConnected.
INIT='''(function(){function del(o,k){try{delete o[k]}catch(e){}try{Object.defineProperty(o,k,{value:undefined,configurable:true,writable:true})}catch(e){}}
 ["fullscreenEnabled","fullscreenElement","exitFullscreen"].forEach(function(k){del(Document.prototype,k)});del(Element.prototype,"requestFullscreen");del(Node.prototype,"isConnected");
 Object.defineProperty(Document.prototype,"webkitFullscreenEnabled",{get:function(){return true},configurable:true});
 Element.prototype.webkitRequestFullscreen=function(){window.__fs=(window.__fs||0)+1}})();'''
# style="color:var(--x)" que ficou sem pintar (no 47 a declaração inteira some)
INLINE='''[].filter.call(document.querySelectorAll('[style*="var(--"]'),e=>/(^|;)\\s*[a-z][a-z-]*\\s*:\\s*var\\(/.test(e.getAttribute("style"))).map(e=>e.tagName+"."+e.className).slice(0,5)'''
FAIL=[]
def check(ok,msg):
    print(('ok: ' if ok else 'FALHA: ')+msg)
    if not ok: FAIL.append(msg)
async def main():
    async with async_playwright() as p:
        b=await p.chromium.launch();errs=[]
        pg=await b.new_page(viewport={'width':1920,'height':1080});pg.on('pageerror',lambda e:errs.append(str(e)))
        await pg.add_init_script(INIT)
        open('tests/out/leg_page.html','w',encoding='utf-8').write(HEAD+SIM+'</body></html>')
        await pg.goto('file:///'+os.path.abspath('tests/out/leg_page.html').replace(os.sep,'/'))
        print('legacy class',await pg.evaluate('document.documentElement.className'))
        await pg.screenshot(path='tests/out/leg_home_normal.png')
        await pg.click('text=Modo TV')
        print('home',await pg.evaluate(OVER)); await pg.screenshot(path='tests/out/leg_home.png')
        fsb=await pg.evaluate('document.body.innerText.indexOf("Tela cheia")>=0'); check(fsb,'botão Tela cheia com a API webkit')
        if fsb: await pg.click('text=Tela cheia'); check(await pg.evaluate('window.__fs===1'),'Tela cheia chama webkitRequestFullscreen')
        pad=await pg.evaluate('parseFloat(getComputedStyle(document.getElementById("app")).paddingTop)')
        check(pad>0,f'margem de cima do Modo TV ({pad}px)')
        check(await pg.evaluate(INLINE+'.length===0'),'cores no style pintadas no início')
        await pg.evaluate('openLesson(5,"apres");t(5).slide=0;render()'); await pg.wait_for_timeout(50); await pg.screenshot(path='tests/out/leg_cover.png')
        left=await pg.evaluate(INLINE); check(not left,f'cores no style pintadas na capa {left}')
        await pg.evaluate('t(5).slide=deck(byN(5)).findIndex(s=>s.k==="q")+1;render()'); await pg.click('text=Sortear juvenil'); await pg.wait_for_timeout(1300); await pg.keyboard.press('1')
        print('q',await pg.evaluate(OVER)); await pg.screenshot(path='tests/out/leg_q.png')
        await pg.evaluate('t(5).slide=deck(byN(5)).findIndex(s=>s.k==="w")+2;render()'); await pg.evaluate('revealW()'); await pg.screenshot(path='tests/out/leg_word.png')
        worst=[]
        for n in range(1,14):
            await pg.evaluate(f'openLesson({n},"apres")')
            for i in range(32):
                r=await pg.evaluate('(()=>{const e=document.querySelector(".slide");return e.scrollHeight>e.clientHeight+2?e.scrollHeight-e.clientHeight:0})()')
                if r: worst.append((n,i,r))
                await pg.evaluate('slideGo(1)')
        print('slide overflow',worst)
        await pg.evaluate('openLesson(5,"verso")'); await pg.click('text=Esconder palavras'); await pg.screenshot(path='tests/out/leg_verse.png')
        await pg.evaluate('openLesson(5,"semana")'); await pg.screenshot(path='tests/out/leg_week.png')
        await pg.evaluate('openLesson(5,"jogo")'); await pg.screenshot(path='tests/out/leg_setup.png',full_page=True)
        await pg.evaluate('startGame();G().players[0].pos=3;G().players[1].pos=5;render()')
        print('board',await pg.evaluate(OVER)); await pg.screenshot(path='tests/out/leg_board.png')
        # "Encerrar jogo" pede confirmação e volta ao normal depois de 3 s
        await pg.evaluate('document.getElementById("endb")?0:(S.tv=false,render())')
        await pg.evaluate('askEnd()'); await pg.wait_for_timeout(3300)
        check(await pg.evaluate('document.getElementById("endb").textContent')=='Encerrar jogo','Encerrar jogo desarma e volta ao texto normal')
        await pg.evaluate('S.tv=true;render()')
        for k in ['q','who','tf','word','order','verse','report','trouble']:
            await pg.evaluate(f'openChallenge(sectors(byN(5)).find(s=>s.k==="{k}"))'); await pg.wait_for_timeout(80)
            if k=='order':
                for i in range(4): await pg.evaluate(f'tapEv({i})')
            if k in('q','tf'): await pg.keyboard.press('1')
            print(k,await pg.evaluate(OVER)); await pg.screenshot(path=f'tests/out/leg_m_{k}.png')
            left=await pg.evaluate(INLINE)
            if left: check(False,f'cores no style pintadas no desafio {k} {left}')
            await pg.evaluate('stopTimer();modal.hidden=true;C=null;render()')
        await pg.evaluate('for(let i=0;i<4;i++)S.roster.push({name:"Visitante "+(i+1),on:true});startGame();render()')
        print('board10',await pg.evaluate(OVER)); await pg.screenshot(path='tests/out/leg_board10.png')
        # turma grande com nomes longos: o placar não pode passar da largura nem precisar de rolagem
        await pg.evaluate('for(const n of ["Maria Eduarda Fernandes","João Pedro Albuquerque","Valentina Souza","Bernardo"])S.roster.push({name:n,on:true});startGame();render()')
        print('board14 placar',await pg.evaluate('(()=>{const o=document.querySelector(".score ol");return "h "+(o.scrollWidth-o.clientWidth)+" v "+(o.scrollHeight-o.clientHeight)+" pagina "+(document.documentElement.scrollWidth-innerWidth)})()'))
        await pg.screenshot(path='tests/out/leg_board14.png')
        over=await pg.evaluate('(()=>{const t=document.querySelector(".tabs").getBoundingClientRect().bottom;return Math.max.apply(null,[].map.call(document.querySelectorAll(".tok"),e=>t-e.getBoundingClientRect().top))})()')
        check(over<=0,f'fichas de 14 jogadores sem invadir as abas ({over:.0f}px)')
        print('ERRS',errs);await b.close()
        if errs: FAIL.append('erros de JS')
    if FAIL: print('FALHA:',FAIL); sys.exit(1)
asyncio.run(main())
