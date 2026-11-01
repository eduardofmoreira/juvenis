"""Teste ponta a ponta da versão com PHP + MySQL.

Precisa do Apache/PHP rodando e de um usuário criado com banco/criar-usuario.php:

  JUVENIS_URL=http://localhost/juvenis-projeto/ JUVENIS_LOGIN=eduardo JUVENIS_SENHA=... python tests/test_servidor.py

Cria juvenis com nomes "Teste ..." e apaga tudo no fim.
"""
import asyncio, os, re
from playwright.async_api import async_playwright

URL = os.environ.get('JUVENIS_URL', 'http://localhost/juvenis-projeto/').rstrip('/') + '/'
LOGIN = os.environ.get('JUVENIS_LOGIN', 'eduardo')
SENHA = os.environ.get('JUVENIS_SENHA', '')
os.makedirs('tests/out', exist_ok=True)
FAIL = []


def check(cond, msg):
    print(('ok   ' if cond else 'FALHA ') + msg)
    if not cond:
        FAIL.append(msg)


async def cadastrar(pg, nome, nasc=None, foto=None, mostrar_foto=False, sugestao=None):
    await pg.goto(URL + 'admin/juvenil.php')
    await pg.fill('#nome', nome)
    if mostrar_foto:
        await pg.click('.seg label:has-text("Foto")')
    if sugestao is not None:  # escolhe a n-ésima sugestão visível da galeria
        await pg.locator('#avatar-galeria button:not(.oculto)').nth(sugestao).click()
    if nasc and '/' in nasc:  # navegador sem calendário: o campo vira texto
        await pg.evaluate('document.getElementById("data_nascimento").type = "text"')
    if nasc:
        await pg.fill('#data_nascimento', nasc)
    if foto:
        await pg.set_input_files('#foto', foto)
    await pg.click('button:has-text("Cadastrar")')
    await pg.wait_for_load_state()


async def excluir(pg, nome):
    await pg.goto(URL + 'admin/')
    link = pg.locator('li', has_text=nome).locator('a:has-text("Editar")')
    if await link.count() == 0:
        return
    await link.first.click()
    pg.once('dialog', lambda d: asyncio.ensure_future(d.accept()))
    await pg.click('button:has-text("Excluir juvenil")')
    await pg.wait_for_load_state()


async def main():
    async with async_playwright() as p:
        b = await p.chromium.launch()
        ctx = await b.new_context(viewport={'width': 1280, 'height': 900})
        pg = await ctx.new_page()
        errs = []
        pg.on('pageerror', lambda e: errs.append(str(e)))

        # imagem de teste: uma captura de tela qualquer, em PNG
        await pg.set_content('<body style="margin:0;background:linear-gradient(90deg,#f80,#08f);width:800px;height:600px"></body>')
        foto = 'tests/out/_foto_teste.png'
        await pg.screenshot(path=foto, clip={'x': 0, 'y': 0, 'width': 800, 'height': 600})

        # 1. login
        await pg.goto(URL)
        check('entrar.php' in pg.url, 'sem login, a plataforma manda para entrar.php')
        await pg.fill('#login', LOGIN)
        await pg.fill('#senha', 'senha-errada')
        await pg.click('button:has-text("Entrar")')
        check(await pg.locator('text=Usuário ou senha incorretos').count() == 1, 'senha errada é recusada')
        await pg.fill('#senha', SENHA)
        await pg.click('button:has-text("Entrar")')
        await pg.wait_for_load_state()
        check(await pg.evaluate('!!window.BOOT && DATA.lessons.length === 13'), 'plataforma carrega as 13 lições do banco')
        cookies = {c['name'] for c in await ctx.cookies()}
        check('juvenis_lembrar' in cookies, 'cookie "manter conectado" criado')

        # limpa sobras de execuções anteriores
        for n in ('Teste Ana Foto', 'Teste Bruno'):
            await excluir(pg, n)

        # 2. cadastro
        await cadastrar(pg, 'Teste Ana Foto', '2013-11-05', foto, mostrar_foto=True)
        check(await pg.locator('text=Teste Ana Foto foi cadastrado').count() == 1, 'cadastra juvenil com foto')
        img = pg.locator('li', has_text='Teste Ana Foto').locator('img.avatar')
        check(await img.count() == 1 and await img.evaluate('i => i.complete && i.naturalWidth') == 480, 'foto recortada em 480px e entregue pelo foto.php')
        await cadastrar(pg, 'Teste Bruno', '30/02/2012')
        check(await pg.locator('text=data de nascimento não é válida').count() == 1, 'recusa data inválida (30/02)')
        # avatar: menina, escolhe a 3ª sugestão, depois volta para menino e sorteia
        await pg.goto(URL + 'admin/juvenil.php')
        check(await pg.evaluate('/^[mf]\\./.test(document.getElementById("avatar").value)'), 'cadastro novo já vem com um avatar sorteado')
        await pg.click('.seg label:has-text("Menina")')
        vis = await pg.evaluate('[].slice.call(document.querySelectorAll("#avatar-galeria button:not(.oculto)")).map(b => b.dataset.avatar[0])')
        check(len(vis) == 12 and set(vis) == {'f'}, 'galeria mostra as 12 sugestões do gênero escolhido')
        esperado = await pg.locator('#avatar-galeria button:not(.oculto)').nth(2).get_attribute('data-avatar')
        await pg.locator('#avatar-galeria button:not(.oculto)').nth(2).click()
        check(await pg.input_value('#avatar') == esperado, 'clicar numa sugestão escolhe o avatar')
        await pg.select_option('#av_cabelo', 'trancas')
        await pg.click('.amostras[aria-label="Cor da roupa"] label >> nth=6')
        cod = await pg.input_value('#avatar')
        check(cod.split('.')[2] == 'trancas' and cod.split('.')[6] == '6', f'ajustes mudam o código do avatar ({cod})')
        check(await pg.evaluate('document.getElementById("avatar-previa").src.indexOf(encodeURIComponent(document.getElementById("avatar").value)) > 0'), 'prévia acompanha os ajustes')
        await pg.screenshot(path='tests/out/srv_avatar_editor.png', full_page=True)
        await pg.fill('#nome', 'Teste Bruno')
        await pg.evaluate('document.getElementById("data_nascimento").type = "text"')
        await pg.fill('#data_nascimento', '14/03/2012')
        await pg.click('button:has-text("Cadastrar")')
        await pg.wait_for_load_state()
        img_b = pg.locator('li', has_text='Teste Bruno').locator('img.avatar')
        check(await img_b.count() == 1 and cod in (await img_b.get_attribute('src')), 'lista mostra o avatar salvo')
        check(await img_b.evaluate('i => i.complete && i.naturalWidth > 0'), 'avatar.php desenha o SVG')
        check(await pg.locator('li', has_text='Teste Bruno').locator('text=14/03/2012').count() == 1, 'aceita data digitada como dd/mm/aaaa')
        await cadastrar(pg, 'Teste Bruno')
        check(await pg.locator('text=Já existe um juvenil com esse nome').count() == 1, 'recusa nome repetido')
        await pg.goto(URL + 'admin/')
        await pg.screenshot(path='tests/out/srv_admin_lista.png', full_page=True)

        # foto não abre sem login
        anon = await b.new_context()
        src = await img.get_attribute('src') if await img.count() else ''
        r = await anon.request.get(URL + 'admin/' + src)
        check(r.status == 403, 'foto.php recusa quem não está logado')
        r = await anon.request.post(URL + 'api.php?acao=visitante', form={'nome': 'X'})
        check(r.status == 401, 'api.php recusa quem não está logado')
        await anon.close()

        # 3. chamada na plataforma
        await pg.goto(URL)
        roster = await pg.evaluate('S.roster.map(r => r.name)')
        check('Teste Ana Foto' in roster and 'Teste Bruno' in roster, 'turma da plataforma vem do cadastro')
        await pg.click('button.kid:has-text("Teste Bruno")')
        await pg.wait_for_timeout(500)
        await pg.reload()
        on = await pg.evaluate('S.roster.find(r => r.name === "Teste Bruno").on')
        check(on is False, 'falta do Bruno ficou salva no banco')
        await pg.click('button.kid:has-text("Teste Bruno")')
        await pg.wait_for_timeout(400)

        await pg.fill('#visitor', 'Teste Visitante')
        await pg.click('button:has-text("Adicionar")')
        await pg.wait_for_timeout(500)
        await pg.reload()
        check(await pg.evaluate('S.roster.some(r => r.visitor && r.name === "Teste Visitante")'), 'visitante salvo no banco')
        await pg.fill('#visitor', 'Teste Bruno')
        await pg.click('button:has-text("Adicionar")')
        check(await pg.evaluate('S.roster.filter(r => r.name === "Teste Bruno").length') == 1, 'não duplica nome já na turma')
        await pg.screenshot(path='tests/out/srv_home.png', full_page=True)

        # 4. foto no sorteio, em Modo TV 1920x1080, sem transbordar
        await pg.set_viewport_size({'width': 1920, 'height': 1080})
        await pg.evaluate('S.roster.forEach(r => { r.on = r.name === "Teste Ana Foto" }); S.tv = true; save(); openLesson(5, "apres"); t(5).slide = 1; render()')
        await pg.click('text=Sortear juvenil')
        await pg.wait_for_timeout(1400)
        check(await pg.locator('img.whoPic').count() == 1, 'foto aparece em "Quem responde"')
        over = await pg.evaluate('(() => { const a = document.getElementById("app"), s = document.querySelector(".slide"); return [a.scrollHeight - a.clientHeight, s.scrollHeight - s.clientHeight, document.documentElement.scrollWidth - innerWidth] })()')
        check(max(over) <= 2, f'Modo TV com foto não transborda {over}')
        await pg.screenshot(path='tests/out/srv_tv_foto.png')
        # fichas do jogo com avatar/foto
        await pg.evaluate('S.roster.forEach(r => { r.on = true }); openLesson(5, "jogo"); startGame(); render()')
        await pg.wait_for_timeout(500)
        n_pic = await pg.evaluate('[].slice.call(document.querySelectorAll(".stairs .tok img.tokpic")).filter(i => i.complete && i.naturalWidth > 0).length')
        check(n_pic >= 2, f'fichas da escada mostram avatar/foto ({n_pic})')
        check(await pg.locator('.score .tok img.tokpic').count() >= 2, 'placar mostra avatar/foto')
        await pg.screenshot(path='tests/out/srv_tv_avatares.png')
        await pg.evaluate('S.tv = false; S.roster.forEach(r => { r.on = true }); save(); goHome()')
        await pg.set_viewport_size({'width': 1280, 'height': 900})
        await pg.reload()

        # 5. remover visitante e limpar
        await pg.click('button:has-text("Remover visitantes")')
        await pg.click('button.kid.del:has-text("Teste Visitante")')
        await pg.wait_for_timeout(500)
        await pg.reload()
        check(not await pg.evaluate('S.roster.some(r => r.name === "Teste Visitante")'), 'visitante removido do banco')

        await pg.goto(URL + 'admin/')
        await pg.locator('li', has_text='Teste Ana Foto').locator('a:has-text("Editar")').click()
        await pg.check('input[name=remover_foto]')
        await pg.click('button:has-text("Salvar alterações")')
        check('avatar.php' in (await pg.locator('li', has_text='Teste Ana Foto').locator('img.avatar').get_attribute('src') or ''), 'remove a foto e volta a mostrar o avatar')
        for n in ('Teste Ana Foto', 'Teste Bruno'):
            await excluir(pg, n)
        check(await pg.locator('text=Teste Bruno foi excluído').count() == 1, 'exclui juvenil')

        await pg.goto(URL + 'sair.php')
        await pg.goto(URL)
        check('entrar.php' in pg.url, 'sair encerra a sessão e o "manter conectado"')

        check(not errs, f'sem erros de JS {errs}')
        await b.close()
    print('ERRS', FAIL)


asyncio.run(main())
