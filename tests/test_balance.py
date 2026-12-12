"""Equilíbrio do jogo: simula centenas de partidas com as regras reais (sectors, drawSector, advanceTurn,
rankOf) e jogadores com taxas de acerto diferentes. Compara com as regras antigas (roleta livre,
+1 a +3 degraus, Ajuda +2, Problema empurra o líder e fim imediato ao chegar no topo).
Verifica: (a) todos recebem a mesma mistura de casas, (b) todos jogam as mesmas vezes,
(c) quem acerta mais vence muito mais vezes. Também imprime quantas vezes cada partida dura."""
import asyncio,sys,json
from playwright.async_api import async_playwright
HEAD='<!doctype html><html><head><meta charset="utf-8"><style>[hidden]{display:none!important}body{margin:0}</style></head><body>'
SIM=r'''(([mode,goal,games])=>{
  const rates={"Ana":.9,"Bia":.7,"Caio":.7,"Davi":.7,"Eli":.7,"Fabi":.7};
  const OLD={q:1,who:2,tf:1,word:2,verse:3,help:2,order:3,report:2,trouble:0};
  S.roster=Object.keys(rates).map(n=>({name:n,on:true}));S.goal=goal;openLesson(5,"jogo");
  const wins={},bad=[];let turns=0;Object.keys(rates).forEach(n=>wins[n]=0);
  for(let r=0;r<games;r++){startGame();const g=G(),SEC=sectors(byN(g.n)),seq={};g.players.forEach(p=>seq[p.name]=[]);
    let guard=0;
    while(g.live&&guard++<5000){const p=g.players[g.turn];
      const i=mode==="new"?drawSector(p,SEC):Math.floor(Math.random()*SEC.length),sec=SEC[i],pts=mode==="new"?sec.pts:OLD[sec.k];
      seq[p.name].push(i);turns++;
      if(sec.k==="help")p.pos=Math.min(g.goal,p.pos+pts);
      else if(sec.k==="trouble"){if(mode==="old"){const o=g.players.filter(x=>x!==p&&x.pos>0).sort((a,b)=>b.pos-a.pos)[0];if(o)o.pos--}}
      else{const hard=sec.k==="verse"||sec.k==="order";const ok=Math.random()<rates[p.name]*(hard?.85:1);
        if(ok){p.pos=Math.min(g.goal,p.pos+pts);p.hits++}else{p.miss++;if(p.pos>0){if(p.shield)p.shield=false;else p.pos--}}}
      if(mode==="new")advanceTurn(g);
      else{if(g.players.some(x=>x.pos>=g.goal)){g.live=false;break}g.turn=(g.turn+1)%g.players.length}}
    wins[rankOf(g.players)[0].name]++;
    if(mode==="new"){const ls=g.players.map(p=>seq[p.name].length);if(Math.max(...ls)!==Math.min(...ls))bad.push("vezes diferentes "+ls.join("/"));
      g.players.forEach(p=>{const s=seq[p.name];for(let b=0;b+10<=s.length;b+=10){const set=s.slice(b,b+10).slice().sort((x,y)=>x-y).join();if(set!=="0,1,2,3,4,5,6,7,8,9")bad.push("mistura "+p.name+" "+set)}})}}
  return {wins,turns:turns/games,bad:bad.slice(0,5),nbad:bad.length}})'''
async def main():
    ok=True
    async with async_playwright() as p:
        b=await p.chromium.launch()
        for path,label in [('dist/plataforma.html','modern'),('dist/plat_legacy_sim.html','chrome47-sim'),('dist/plat_tv2018_sim.html','chrome56-sim')]:
            pg=await b.new_page();errs=[];pg.on('pageerror',lambda e:errs.append(str(e)))
            await pg.set_content(HEAD+open(path,encoding='utf-8').read()+'</body></html>')
            await pg.evaluate('S.sound=false')
            old=await pg.evaluate(SIM,['old',6,600])
            print(f'{label} regras antigas, meta 6: Ana (90%) venceu {old["wins"]["Ana"]/6:.0f}% · {old["turns"]:.0f} vezes por partida')
            for goal in ([3,4,5,6] if label=='modern' else [5]):
                r=await pg.evaluate(SIM,['new',goal,600]);w=r['wins']
                share=w['Ana']/600;others=max(v for k,v in w.items() if k!='Ana')/600
                print(f'{label} regras novas, meta {goal}: Ana (90%) venceu {share*100:.0f}% (melhor dos outros {others*100:.0f}%) · {r["turns"]:.0f} vezes por partida')
                if r['nbad']: ok=False;print('   FALHA',r['nbad'],r['bad'])
                need=1.6
                if goal>=4 and share<need*others: ok=False;print('   FALHA: quem acerta mais não se destacou o bastante')
            if errs: ok=False
            print('  errs',errs);await pg.close()
        await b.close()
    print('ok: mesma mistura, mesmas vezes e quem acerta mais vence' if ok else 'FALHA')
    if not ok: sys.exit(1)
asyncio.run(main())
