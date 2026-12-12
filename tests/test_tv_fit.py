"""Modo TV cabe na janela: TV (1920x1080, 960x540) e navegadores com abas e barra de endereço.
Percorre telas, slides, desafios com resultado e a vitória. Nomes longos cortados em 2 linhas no placar
(".nm") são de propósito e não contam como falha."""
import asyncio,sys,os
from playwright.async_api import async_playwright
HEAD='<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>[hidden]{display:none!important}body{margin:0}</style></head><body>'
OUT='tests/out';SIZES=[(1920,1080),(1920,937),(1366,657),(1536,730),(1280,593),(1024,660),(1280,900),(960,540)]
CHK=r'''(()=>{const W=innerWidth,H=innerHeight,out=[];const de=document.documentElement;
 if(de.scrollHeight>H+2)out.push("pageH "+de.scrollHeight+">"+H);if(de.scrollWidth>W+2)out.push("pageW "+de.scrollWidth+">"+W);
 const root=document.getElementById("sheet")&&!document.getElementById("modal").hidden?document.getElementById("sheet"):document.getElementById("app");
 const seen=new Set();root.querySelectorAll("*").forEach(e=>{if(!e.offsetParent&&e.tagName!=="svg")return;const r=e.getBoundingClientRect();if(!r.width||!r.height)return;
   if(String(e.className).indexOf('nm')===0)return;if(r.bottom>H+2||r.right>W+2||r.left<-2){const k=(e.className&&e.className.baseVal!==undefined?e.className.baseVal:e.className)||e.tagName;if(!seen.has(k)){seen.add(k);out.push("fora "+k+" b"+Math.round(r.bottom)+" r"+Math.round(r.right))}}
   const cs=getComputedStyle(e);if((cs.overflowY==="hidden"||cs.overflow==="hidden")&&e.scrollHeight>e.clientHeight+3&&e.clientHeight>20){const k="corta "+(e.className||e.tagName)+" "+e.scrollHeight+">"+e.clientHeight;if(!seen.has(k)){seen.add(k);out.push(k)}}
   if((cs.overflowY==="auto"||cs.overflowY==="scroll")&&e.scrollHeight>e.clientHeight+3){const k="rola "+(e.className||e.tagName)+" "+e.scrollHeight+">"+e.clientHeight;if(!seen.has(k)){seen.add(k);out.push(k)}}});
 return out.slice(0,6).join(" | ")})()'''
async def run(b,PATH,LAB):
        errs=[];fails=0
        for W,H in SIZES:
            pg=await b.new_page(viewport={'width':W,'height':H});pg.on('pageerror',lambda e:errs.append(str(e)))
            await pg.set_content(HEAD+open(PATH,encoding='utf-8').read()+'</body></html>');await pg.wait_for_timeout(200)
            await pg.evaluate('S.tv=true;S.sound=false;render()')
            res=[]
            async def chk(name,shot=False):
                await pg.wait_for_timeout(120);r=await pg.evaluate(CHK)
                if r: res.append(f'{name}: {r}')
                if r: await pg.screenshot(path=f'{OUT}/tvfit_{LAB}_{W}x{H}_{name}.png')
            await chk('home')
            for tab in ['geral','verso','semana','jogo']:
                await pg.evaluate(f'openLesson(4,"{tab}")');await chk(tab)
            worst=0
            for n in range(1,14):
                await pg.evaluate(f'openLesson({n},"apres")')
                for i in range(25):
                    r=await pg.evaluate(CHK)
                    if r and worst<4: worst+=1;res.append(f'slide L{n}#{i}: {r}');await pg.screenshot(path=f'{OUT}/tvfit_{LAB}_{W}x{H}_slide{n}_{i}.png')
                    await pg.evaluate('slideGo(1)')
            await pg.evaluate('openLesson(4,"jogo");for(const n of ["Maria Eduarda Fernandes","João Pedro","Valentina","Bernardo","Ana","Davi"])S.roster.push({name:n,on:true});S.goal=5;startGame();G().players[0].pos=3;render()')
            await chk('board',True)
            for k in ['q','who','tf','word','order','verse','report','help','trouble']:
                for n in (4,8):
                    await pg.evaluate(f'G().n={n};openChallenge(sectors(byN({n})).find(s=>s.k==="{k}"))')
                    if k in('q','who','tf') or (k=='verse' and await pg.evaluate('!!C.vmode&&C.vmode!=="build"')): await pg.evaluate('choose((C.ans+1)%(document.querySelectorAll("#sheet .opts .opt").length))')
                    elif k=='order': await pg.evaluate('for(let i=C.ev.length-1;i>=0;i--)tapEv(i)')
                    elif k=='word': await pg.evaluate('giveUp()')
                    elif k=='report': await pg.evaluate('showVote()')
                    elif k=='verse': await pg.evaluate('giveUp()')
                    await chk(f'm_{k}{n}')
                    await pg.evaluate('stopTimer();modal.hidden=true;C=null;G().n=4;render()')
            await pg.evaluate('const g=G();g.players.forEach((p,i)=>{p.pos=i%3;p.hits=i});g.players[1].pos=5;g.live=false;g.phase="win";render()')
            await chk('win')
            fails+=len(res);print(LAB,f'{W}x{H}','ok' if not res else 'FALHA');[print('   ',x) for x in res]
            await pg.close()
        print(LAB,'errs',errs);return fails==0 and not errs
async def main():
    async with async_playwright() as p:
        b=await p.chromium.launch()
        ok=await run(b,'dist/plataforma.html','modern')
        ok=await run(b,'dist/plat_legacy_sim.html','chrome47-sim') and ok
        ok=await run(b,'dist/plat_tv2018_sim.html','chrome56-sim') and ok
        await b.close()
    print('ok: o Modo TV cabe em todos os tamanhos' if ok else 'FALHA: algo transborda no Modo TV')
    if not ok: sys.exit(1)
asyncio.run(main())
