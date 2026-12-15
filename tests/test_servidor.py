"""Teste ponta a ponta da versão com PHP + MySQL.

Precisa do Apache/PHP rodando e de um administrador geral da igreja 1, criado com
banco/criar-usuario.php (--admin --igreja=1):

  JUVENIS_URL=http://localhost/juvenis-projeto/ JUVENIS_LOGIN=eduardo JUVENIS_SENHA=... python tests/test_servidor.py

Cria juvenis com nomes "Teste ...", uma igreja "Teste Igreja" e o login "teste.prof",
e apaga tudo no fim.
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
    await pg.click('button:has-text("Excluir do cadastro")')
    await pg.wait_for_load_state()


async def igrejas(b, pg, foto):
    """Igrejas separadas: o admin cadastra uma igreja e um professor, e cada um vê só a sua turma."""
    ana_id = await pg.evaluate('S.roster.find(r => r.name === "Teste Ana Foto").id')
    ana_src = await pg.evaluate('(S.roster.find(r => r.name === "Teste Ana Foto").photo || "")')
    check('foto.php' in ana_src, 'Ana aparece com a foto na plataforma')
    # sobras de execuções anteriores
    await pg.goto(URL + 'admin/igrejas.php')
    sobra = pg.locator('li', has_text='Teste Base').locator('a:has-text("Ficha")')
    if await sobra.count():
        await sobra.first.click()
        pg.once('dialog', lambda d: asyncio.ensure_future(d.accept()))
        if await pg.locator('button:has-text("Excluir esta igreja")').count():
            await pg.click('button:has-text("Excluir esta igreja")')
            await pg.wait_for_load_state()

    # cadastro da igreja
    await pg.goto(URL + 'admin/igreja.php')
    await pg.fill('#campo', 'acp')
    await pg.fill('#nome', 'Teste Igreja')
    await pg.click('button:has-text("Cadastrar")')
    # o campo é "required": o navegador nem envia; se enviar, o servidor recusa
    check(await pg.locator('text=Digite o nome da base').count() == 1 or await pg.evaluate('!document.getElementById("base").checkValidity()'),
          'igreja sem nome da base é recusada')
    await pg.fill('#base', 'Teste Base')
    await pg.fill('#cidade', 'Curitiba')
    await pg.select_option('#uf', 'PR')
    await pg.fill('#responsavel', 'Teste Líder')
    await pg.fill('#telefone', '(41) 99999-0000')
    await pg.fill('#email', 'lider@exemplo.org')
    await pg.set_input_files('#logo', foto)
    await pg.click('button:has-text("Cadastrar")')
    await pg.wait_for_load_state()
    check(await pg.locator('text=foi cadastrada').count() == 1, 'cadastra a igreja com a ficha completa')
    igreja_id = int(re.search(r'id=(\d+)', pg.url).group(1))
    logo = pg.locator('img.logo-ficha')
    check(await logo.count() == 1 and await logo.evaluate('i => i.complete && i.naturalWidth === 480'), 'logo reduzida para 480px e entregue pelo logo.php')
    check(await pg.input_value('#campo') == 'ACP' and await pg.input_value('#uf') == 'PR', 'campo em maiúsculas e estado gravados')
    await pg.screenshot(path='tests/out/srv_igreja_ficha.png', full_page=True)

    # cadastro do professor da igreja nova
    await pg.click('a:has-text("+ Novo professor")')
    await pg.fill('#nome', 'Teste Professor')
    await pg.fill('#login', 'teste.prof')
    await pg.fill('#senha', 'teste-prof-1234')
    await pg.select_option('#classe', 'pre')
    await pg.fill('#telefone', '(41) 99999-0000')
    check(await pg.input_value('#igreja_id') == str(igreja_id), 'novo professor já vem com a igreja escolhida')
    await pg.click('button:has-text("Cadastrar professor")')
    await pg.wait_for_load_state()
    check(await pg.locator('text=já pode entrar com o usuário "teste.prof"').count() == 1, 'cria o login do professor')
    await pg.goto(URL + 'admin/igrejas.php')
    check(await pg.locator('li', has_text='Teste Base').locator('text=1 professor').count() == 1, 'lista das igrejas mostra o professor')
    await pg.screenshot(path='tests/out/srv_igrejas.png', full_page=True)

    # o professor entra e vê só a igreja dele
    ctx2 = await b.new_context(viewport={'width': 1280, 'height': 900})
    pp = await ctx2.new_page()
    await pp.goto(URL + 'entrar.php')
    await pp.fill('#login', 'teste.prof')
    await pp.fill('#senha', 'teste-prof-1234')
    await pp.click('button:has-text("Entrar")')
    await pp.wait_for_load_state()
    check(await pp.evaluate('!!window.BOOT && BOOT.igreja.base === "Teste Base" && BOOT.classe === "pre"'), 'professor entra direto na igreja e na classe dele')
    blogo = pp.locator('img.blogo')
    check(await blogo.count() == 1 and await blogo.evaluate('i => i.complete && i.naturalWidth > 0'), 'logo da base na tela inicial')
    check(await pp.locator('.eyebrow', has_text='Teste Base').count() >= 1, 'nome da base no topo da plataforma')
    check(await pp.evaluate('S.roster.length === 0 && BOOT.xp.ranking.length === 0'), 'turma e ranking da igreja nova começam vazios')
    check('-i%d' % igreja_id in await pp.evaluate('STORE'), 'dados salvos no aparelho separados por igreja')
    await pp.screenshot(path='tests/out/srv_home_igreja2.png', full_page=True)
    await pp.set_viewport_size({'width': 1920, 'height': 1080})
    await pp.evaluate('S.tv = true; save(); render()')
    await pp.wait_for_timeout(400)
    over = await pp.evaluate('(() => { const a = document.getElementById("app"), d = document.documentElement; return [a.scrollHeight - a.clientHeight, d.scrollWidth - d.clientWidth, d.scrollHeight - d.clientHeight] })()')
    check(max(over) <= 2, f'tela inicial com logo cabe no Modo TV {over}')
    await pp.screenshot(path='tests/out/srv_home_igreja2_tv.png')
    await pp.evaluate('S.tv = false; save(); render()')
    await pp.set_viewport_size({'width': 1280, 'height': 900})

    await cadastrar(pp, 'Teste Bruno', '2012-03-14')
    check(await pp.locator('text=Teste Bruno foi cadastrado').count() == 1, 'mesmo nome pode existir em outra igreja')
    check(await pp.locator('li', has_text='Teste Ana Foto').count() == 0, 'cadastro não lista os juvenis da outra igreja')
    await pp.goto(URL)
    check(await pp.evaluate('S.roster.length === 1 && S.roster[0].name === "Teste Bruno"'), 'chamada só com a turma da igreja')
    check(await pp.evaluate('id => new Promise(ok => api("acerto", {id: id}, () => ok(true), () => ok(false)))', ana_id) is False, 'API recusa acerto de juvenil de outra igreja')
    r = await pp.request.get(URL + ana_src)
    check(r.status == 403, 'foto.php recusa foto de juvenil de outra igreja')
    r = await pp.request.get(URL + 'admin/igrejas.php')
    check(r.status == 403, 'professor não abre a lista das igrejas')
    await pp.goto(URL + 'admin/base.php')
    check(await pp.locator('text=Teste Líder').count() == 1 and await pp.locator('text=Curitiba/PR').count() == 1, '"Minha base" mostra a ficha da igreja')
    await pp.screenshot(path='tests/out/srv_minha_base.png', full_page=True)
    await excluir(pp, 'Teste Bruno')
    await ctx2.close()

    # o admin entra na igreja nova e depois volta para a 1
    await pg.goto(URL + 'admin/igrejas.php')
    await pg.locator('li', has_text='Teste Base').locator('button:has-text("Entrar")').click()
    await pg.wait_for_load_state()
    check(await pg.locator('.topo small', has_text='Teste Base').count() == 1 and await pg.locator('li', has_text='Teste Ana Foto').count() == 0, 'admin entra na outra igreja pela lista')
    await pg.goto(URL + 'igreja.php')
    await pg.click('button[name=igreja][value="1"]')
    await pg.wait_for_load_state()
    await pg.goto(URL)
    check(await pg.evaluate('BOOT.igreja.id === 1 && S.roster.some(r => r.name === "Teste Ana Foto")'), 'admin volta para a igreja 1')

    # igreja sem juvenis pode ser excluída, com os logins dela
    await pg.goto(URL + 'admin/igreja.php?id=%d' % igreja_id)
    pg.once('dialog', lambda d: asyncio.ensure_future(d.accept()))
    await pg.click('button:has-text("Excluir esta igreja")')
    await pg.wait_for_load_state()
    check(await pg.locator('text=foi excluída').count() == 1 and await pg.locator('li', has_text='Teste Base').count() == 0, 'exclui a igreja de teste')
    anon = await b.new_context()
    a2 = await anon.new_page()
    await a2.goto(URL + 'entrar.php')
    await a2.fill('#login', 'teste.prof')
    await a2.fill('#senha', 'teste-prof-1234')
    await a2.click('button:has-text("Entrar")')
    check(await a2.locator('text=Usuário ou senha incorretos').count() == 1, 'login do professor some com a igreja')
    await anon.close()
    await pg.goto(URL)


async def xp_e_loja(b, pg):
    hoje = await pg.evaluate('(() => { const d = new Date(); return d.getFullYear() + "-" + String(d.getMonth() + 1).padStart(2, "0") + "-" + String(d.getDate()).padStart(2, "0") })()')
    bruno = await pg.evaluate('S.roster.find(r => r.name === "Teste Bruno").id')
    # 2 acertos no jogo (o JS chama esta API no resolve() quando o juvenil acerta)
    for _ in range(2):
        await pg.evaluate('id => new Promise(ok => api("acerto", {id: id}, ok))', bruno)

    # professor registra o sábado
    await pg.goto(URL + 'admin/pontos.php?data=' + hoje)
    li = pg.locator('ul.pontos li', has_text='Teste Bruno')
    check('2 acertos no jogo' in (await li.inner_text()).lower(), 'pontos mostra os acertos do jogo')  # o selo é exibido em maiúsculas
    for chip in ('Bíblia', 'Verso', 'Desafio'):
        await li.locator('label.tog', has_text=chip).click()
    await li.locator('select[name$="[dias]"]').select_option('7')
    await li.locator('select[name$="[visitantes]"]').select_option('1')
    await pg.click('button:has-text("Salvar pontos")')
    await pg.wait_for_load_state()
    # 10 presença + 5 Bíblia + 35 estudo + 20 semana completa + 20 verso + 15 desafio + 15 visitante + 4 acertos
    check('+124 neste dia' in await pg.locator('ul.pontos li', has_text='Teste Bruno').inner_text(), 'XP do dia calculado (124)')
    meta_antiga = [await pg.input_value('#alvo'), await pg.input_value('#premio')]
    await pg.fill('#alvo', '300')
    await pg.fill('#premio', 'Teste pizza da turma')
    await pg.click('button:has-text("Salvar meta")')
    await pg.wait_for_load_state()
    check('Prêmio: Teste pizza da turma' in await pg.content(), 'meta da turma salva')
    await pg.screenshot(path='tests/out/srv_pontos.png', full_page=True)

    # código de acesso
    await pg.goto(URL + 'admin/')
    await pg.locator('li', has_text='Teste Bruno').locator('a:has-text("Editar")').click()
    check('Nível 2 · Aprendiz' in await pg.locator('#acesso').inner_text(), 'cadastro mostra nível e XP')
    await pg.click('button:has-text("Gerar código e link do avatar")')
    codigo = (await pg.locator('.codigo-novo .codigo').inner_text()).strip()
    check(re.match(r'^[A-Z2-9]{4}-[A-Z2-9]{4}$', codigo) is not None, f'código gerado ({codigo})')
    link_avatar = await pg.locator('.codigo-novo .link-avatar').input_value()
    check(link_avatar.endswith('eu/entrar.php?c=' + codigo.replace('-', '') + '&ir=avatar'), 'link do avatar com o código')
    await pg.reload()
    check(await pg.locator('.codigo-novo').count() == 0, 'código aparece uma vez só')

    # celular do juvenil
    cel = await b.new_context(viewport={'width': 400, 'height': 850})
    kp = await cel.new_page()
    kerrs = []
    kp.on('pageerror', lambda e: kerrs.append(str(e)))
    await kp.goto(URL + 'eu/')
    check('entrar.php' in kp.url, 'área do juvenil pede o código')
    await kp.fill('#codigo', 'AAAA-AAAA')
    await kp.click('button:has-text("Entrar")')
    check(await kp.locator('.aviso.erro').count() == 1, 'código errado é recusado')
    await kp.fill('#codigo', codigo.lower().replace('-', ' '))
    await kp.click('button:has-text("Entrar")')
    await kp.wait_for_load_state()
    txt = await kp.inner_text('body')
    check('Olá, Teste!' in txt and 'Nível 2 · Aprendiz' in txt, 'juvenil entra e vê o nível')
    check(await kp.locator('.talentos strong').first.inner_text() == '124', 'talentos = XP ganho')
    check(await kp.locator('.ranking li.eu').count() == 1, 'ranking destaca o próprio juvenil')
    check(await kp.locator('.pecas li.tem').count() == 1, '1 verso libera 1 peça da armadura')
    check(await kp.locator('.selos li.tem', has_text='Semana completa').count() == 1, 'selo de semana completa')
    over = await kp.evaluate('document.documentElement.scrollWidth - innerWidth')
    check(over <= 0, f'painel cabe no celular ({over})')
    await kp.screenshot(path='tests/out/srv_eu_painel.png', full_page=True)

    # link do avatar num celular novo: entra direto em "Meu avatar" e salva
    cel2 = await b.new_context(viewport={'width': 400, 'height': 850})
    lp = await cel2.new_page()
    await lp.goto(link_avatar)
    check(lp.url.endswith('eu/avatar.php'), 'link do avatar entra e abre "Meu avatar"')
    await lp.locator('#avatar-galeria button:not(.oculto)').nth(1).click()
    escolhido = await lp.locator('#avatar').input_value()
    await lp.click('button:has-text("Salvar meu avatar")')
    await lp.wait_for_load_state()
    check('Avatar salvo' in await lp.inner_text('.aviso'), 'juvenil salva o próprio avatar')
    await lp.screenshot(path='tests/out/srv_eu_avatar.png', full_page=True)
    await cel2.close()

    await kp.goto(URL + 'eu/loja.php')
    await kp.locator('#bone_azul button:has-text("Comprar")').click()
    await kp.wait_for_load_state()
    check('Você comprou: Boné azul' in await kp.inner_text('.aviso'), 'compra na loja')
    check(await kp.locator('.talentos strong').inner_text() == '64', 'talentos descontados (124 - 60)')
    check('bone_azul' in await kp.locator('.cartao-eu img').get_attribute('src'), 'item comprado já aparece no avatar')
    check(await kp.locator('#chapeu button').count() == 0 and 'faltam 56' in await kp.locator('#chapeu').inner_text(), 'item caro fica bloqueado')
    # o servidor também recusa (sem depender do botão)
    csrf = await kp.locator('input[name=csrf]').first.get_attribute('value')
    async with kp.expect_navigation():
        await kp.evaluate('''([csrf]) => { const f = document.createElement("form"); f.method = "post"; f.action = "loja.php";
            for (const [k, v] of [["csrf", csrf], ["acao", "comprar"], ["item", "chapeu"]]) { const i = document.createElement("input"); i.name = k; i.value = v; f.appendChild(i) }
            document.body.appendChild(f); f.submit() }''', [csrf])
    check('Faltam talentos' in await kp.inner_text('.aviso'), 'servidor recusa compra sem talentos')
    await kp.locator('#cinto button:has-text("Vestir")').click()
    await kp.wait_for_load_state()
    src = await kp.locator('.cartao-eu img').get_attribute('src')
    check('bone_azul' in src and 'cinto' in src, f'veste peça da armadura ({src})')
    check(await kp.locator('#couraca button').count() == 0, 'peça não liberada não pode ser vestida')
    await kp.screenshot(path='tests/out/srv_eu_loja.png', full_page=True)

    # ranking na plataforma (Modo TV)
    await pg.goto(URL)
    r = await pg.evaluate('BOOT.xp.ranking.find(r => r.name === "Teste Bruno")')
    check(r and r['xp'] == 124 and 'cinto' in r['photo'], f'BOOT.xp traz o ranking com o avatar vestido ({r})')
    check(await pg.evaluate('S.roster.find(r => r.name === "Teste Bruno").photo.indexOf("bone_azul") > 0'), 'chamada e jogo usam o avatar com os itens')
    for w, h in ((1920, 1080), (960, 540)):
        await pg.set_viewport_size({'width': w, 'height': h})
        await pg.evaluate('S.tv = true; save(); openRanking()')
        await pg.wait_for_timeout(300)
        over = await pg.evaluate('(() => { const a = document.getElementById("app"), o = document.querySelector(".rank ol"); return [a.scrollHeight - a.clientHeight, o ? o.scrollHeight - o.clientHeight : 0, document.documentElement.scrollWidth - innerWidth] })()')
        check(max(over) <= 2, f'ranking no Modo TV {w}x{h} sem rolagem {over}')
        await pg.screenshot(path=f'tests/out/srv_tv_ranking_{w}.png')
    await pg.evaluate('S.tv = false; save(); goHome()')
    await pg.set_viewport_size({'width': 1280, 'height': 900})

    # gerar outro código desconecta o celular
    await pg.goto(URL + 'admin/')
    await pg.locator('li', has_text='Teste Bruno').locator('a:has-text("Editar")').click()
    pg.once('dialog', lambda d: asyncio.ensure_future(d.accept()))  # "o código antigo vai parar de funcionar"
    await pg.click('button:has-text("Gerar outro código")')
    await pg.wait_for_load_state()
    await kp.goto(URL + 'eu/')
    check('entrar.php' in kp.url, 'código novo desconecta o aparelho antigo')
    check(not kerrs, f'sem erros de JS no celular {kerrs}')
    await cel.close()

    # limpeza: meta antiga e registro do dia
    await pg.goto(URL + 'admin/pontos.php?data=' + hoje)
    await pg.fill('#alvo', meta_antiga[0])
    await pg.fill('#premio', meta_antiga[1])
    await pg.click('button:has-text("Salvar meta")')
    await pg.wait_for_load_state()
    pg.once('dialog', lambda d: asyncio.ensure_future(d.accept()))
    await pg.click('button:has-text("Apagar o registro deste dia")')
    await pg.wait_for_load_state()
    check(await pg.locator('text=Ainda não registrado').count() == 1, 'apaga o registro do dia')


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
        # professor das duas classes escolhe a classe no primeiro acesso do aparelho
        duas = 'classe.php' in pg.url
        if duas:
            await pg.click('button[value="pre"]')
            await pg.wait_for_load_state()
        check(await pg.evaluate('!!window.BOOT && DATA.lessons.length === 13'), 'plataforma carrega as 13 lições do banco')
        check(await pg.evaluate('BOOT.classe === "pre" && DATA.capa.group === "Pré-adolescentes"'), 'abre na classe dos Pré-adolescentes')
        capa = pg.locator('img.cover')
        check(await capa.count() == 1 and await capa.evaluate('i => i.complete && i.naturalWidth > 0'), 'capa da revista aparece na tela inicial')
        cookies = {c['name'] for c in await ctx.cookies()}
        check('juvenis_lembrar' not in cookies, 'sem cookie "manter conectado"')
        sessao = [c for c in await ctx.cookies() if c['name'] == 'juvenis_sessao']
        check(sessao and sessao[0]['expires'] == -1, 'a sessão acaba ao fechar o navegador')
        # navegador fechado e aberto de novo (mesmos cookies, menos o de sessão): pede a senha
        outro = await b.new_context()
        await outro.add_cookies([c for c in await ctx.cookies() if c['name'] != 'juvenis_sessao'])
        op = await outro.new_page()
        await op.goto(URL + 'admin/')
        check('entrar.php' in op.url and 'Painel de administração' in await op.inner_text('h1'), 'painel pede usuário e senha de novo')
        await outro.close()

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
        check(await pg.locator('text=Já existe alguém com esse nome').count() == 1, 'recusa nome repetido')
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
        await pg.evaluate('S.roster.forEach(r => { r.on = r.name === "Teste Ana Foto" }); S.tv = true; save(); openLesson(5, "apres"); t(5).slide = deck(byN(5)).findIndex(s => s.k === "q"); render()')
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

        # 4b. XP, loja e área do juvenil
        await xp_e_loja(b, pg)
        await pg.goto(URL)

        # 4c. igrejas separadas
        await igrejas(b, pg, foto)

        # 4d. as duas classes ficam separadas
        if duas:
            titulo_pre = await pg.evaluate('DATA.lessons[0].title')
            store_pre = await pg.evaluate('STORE')
            await pg.click('button:has-text("Trocar classe")')
            await pg.click('button[value="adol"]')
            await pg.wait_for_load_state()
            check(await pg.evaluate('BOOT.classe === "adol" && DATA.capa.group === "Adolescentes" && DATA.lessons.length === 13'), 'troca para a classe dos Adolescentes, com as 13 lições dela')
            check(await pg.evaluate('DATA.lessons[0].title') != titulo_pre and await pg.evaluate('STORE') != store_pre, 'lições e dados salvos no aparelho são outros')
            check(not await pg.evaluate('S.roster.some(r => /^Teste /.test(r.name))'), 'turma dos Pré-adolescentes não aparece na chamada dos Adolescentes')
            check(await pg.evaluate('BOOT.xp.ranking.every(r => !/^Teste /.test(r.name))'), 'ranking dos Adolescentes não mistura as classes')
            capa = pg.locator('img.cover')
            check(await capa.count() == 1 and await capa.evaluate('i => i.complete && i.naturalWidth > 0') and 'adol' in await capa.get_attribute('src'), 'capa dos Adolescentes na tela inicial')
            await pg.screenshot(path='tests/out/srv_home_adol.png', full_page=True)
            await pg.set_viewport_size({'width': 1920, 'height': 1080})
            await pg.evaluate('S.tv = true; save(); render()')
            await pg.wait_for_timeout(400)
            over = await pg.evaluate('(() => { const a = document.getElementById("app"), d = document.documentElement; return [a.scrollHeight - a.clientHeight, d.scrollWidth - d.clientWidth, d.scrollHeight - d.clientHeight] })()')
            check(max(over) <= 2, f'tela inicial com capa cabe no Modo TV {over}')
            check(await pg.locator('button:has-text("Trocar classe")').count() == 1, 'Modo TV também tem o botão "Trocar classe"')
            await pg.set_viewport_size({'width': 960, 'height': 540})
            await pg.wait_for_timeout(400)
            over = await pg.evaluate('(() => { const a = document.getElementById("app"), d = document.documentElement; return [a.scrollHeight - a.clientHeight, d.scrollWidth - d.clientWidth, d.scrollHeight - d.clientHeight] })()')
            check(max(over) <= 2, f'tela inicial com capa cabe no Modo TV em 960x540 {over}')
            await pg.screenshot(path='tests/out/srv_home_adol_tv_960.png')
            await pg.screenshot(path='tests/out/srv_home_adol_tv.png')
            await pg.evaluate('S.tv = false; save(); render()')
            await pg.set_viewport_size({'width': 1280, 'height': 900})
            await pg.goto(URL + 'admin/')
            check(await pg.locator('li', has_text='Teste Bruno').count() == 0, 'cadastro dos Adolescentes não lista os Pré-adolescentes')
            # passa a Ana para os Adolescentes e traz de volta
            await pg.goto(URL + 'classe.php')
            await pg.click('button[value="pre"]')
            await pg.goto(URL + 'admin/')
            await pg.locator('li', has_text='Teste Ana Foto').locator('a:has-text("Editar")').click()
            await pg.select_option('#classe', 'adol')
            await pg.click('button:has-text("Salvar alterações")')
            await pg.wait_for_load_state()
            check(await pg.locator('text=agora está na classe Adolescentes').count() == 1 and await pg.locator('li', has_text='Teste Ana Foto').count() == 0, 'juvenil passa para a outra classe')
            await pg.goto(URL + 'classe.php')
            await pg.click('button[value="adol"]')
            await pg.goto(URL + 'admin/')
            await pg.locator('li', has_text='Teste Ana Foto').locator('a:has-text("Editar")').click()
            await pg.select_option('#classe', 'pre')
            await pg.click('button:has-text("Salvar alterações")')
            await pg.goto(URL + 'classe.php')
            await pg.click('button[value="pre"]')
            await pg.goto(URL)
            check(await pg.evaluate('BOOT.classe === "pre" && S.roster.some(r => r.name === "Teste Ana Foto")'), 'volta para os Pré-adolescentes com a turma completa')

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
    if FAIL:
        raise SystemExit(1)


asyncio.run(main())
