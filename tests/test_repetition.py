"""Repetição de desafios: 3 partidas seguidas da mesma lição, sorteando as casas pelo saco de cada jogador.
Pergunta e V ou F não podem se repetir antes de o baralho da lição esgotar (o histórico vale entre partidas).
"help" e "trouble" se repetem de propósito, porque são eventos."""
import asyncio,sys,collections
from playwright.async_api import async_playwright
HEAD='<!doctype html><html><head><meta charset="utf-8"><style>[hidden]{display:none!important}body{margin:0}</style></head><body>'
async def run(b,path,label,lesson=5,games=3,turns=30):
    pg=await b.new_page(viewport={'width':1920,'height':1080});errs=[];pg.on('pageerror',lambda e:errs.append(str(e)))
    await pg.set_content(HEAD+open(path,encoding='utf-8').read()+'</body></html>')
    sizes=await pg.evaluate(f'(()=>{{const L=byN({lesson});return {{q:(L.questions_game||[]).length+L.questions.length,tf:(L.tf_game||[]).length+L.tf.length}}}})()')
    seen={'q':[],'tf':[]};allseen=[];fails=[]
    for gm in range(games):
        await pg.evaluate(f'S.tv=true;S.goal=99;openLesson({lesson},"jogo");startGame();render()')
        for t in range(turns):
            k=await pg.evaluate('(()=>{const g=G(),SEC=sectors(byN(g.n)),i=drawSector(g.players[g.turn],SEC);openChallenge(SEC[i]);return SEC[i].k})()')
            txt=await pg.evaluate('(document.querySelector("#sheet .prompt, #sheet .quote")||{}).textContent||""')
            allseen.append((k,txt[:60]))
            if k in seen:
                lst=seen[k]
                if len(lst)%sizes[k] and txt in lst[-(len(lst)%sizes[k]):]:
                    fails.append(f'{k} repetiu antes de esgotar: {txt[:50]}')
                lst.append(txt)
            await pg.evaluate('stopTimer();modal.hidden=true;C=null;G().turn=(G().turn+1)%G().players.length;save()')
    c=collections.Counter(x for x in allseen if x[0] not in ('help','trouble'))
    print(label,'partidas',games,'vezes',games*turns,'pool q',sizes['q'],'tf',sizes['tf'],'repetições (fora eventos):',sum(v-1 for v in c.values() if v>1))
    for (k,txt),v in c.most_common(5):
        if v>1: print('   ',v,'x',k,'|',txt)
    print('  ',('FALHA: '+' | '.join(fails)) if fails else 'ok: Pergunta e V/F sem repetir antes de esgotar')
    print('  errs',errs);await pg.close()
    return not fails and not errs
async def main():
    async with async_playwright() as p:
        b=await p.chromium.launch()
        ok=await run(b,'dist/plataforma.html','modern')
        ok=await run(b,'dist/plat_legacy_sim.html','chrome47-sim') and ok
        ok=await run(b,'dist/plat_tv2018_sim.html','chrome56-sim') and ok
        await b.close()
    if not ok: sys.exit(1)
asyncio.run(main())
