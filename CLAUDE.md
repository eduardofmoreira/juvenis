# CLAUDE.md: Plataforma Juvenis

Leia o README.md primeiro. Este arquivo explica como o código está organizado, as regras que não podem ser quebradas e o que ainda falta fazer.

## Regras do projeto

- **A interface é um arquivo só.** Tudo fica em `src/plataforma.src.html`: CSS em `<style>` e JS em `<script>`. Não use bundler nem framework. O dono do projeto trabalha com PHP puro e código legado e prefere coisas simples.
- **O servidor é PHP puro + MySQL (PDO), sem framework e sem Composer**, compatível com PHP 7.4+. Fica em `publico/` (raiz da web), `app/`, `banco/` e `config/`.
- **Edite o `src/`, o `data/` e o PHP.** Os arquivos em `dist/` são gerados pelo `python3 build.py`.
- **Precisa rodar no Chromium 47** (TV Samsung 2017). Antes de entregar, rode `bash tests/run_all.sh`, que inclui o `tools/check_syntax.js`.
- No **JS do src** pode usar sintaxe moderna, porque o Babel converte. **Não use APIs novas sem polyfill.** Os polyfills que já existem estão no topo do `<script>`: `padStart`, `toggleAttribute`, `NodeList.forEach`. Evite `Object.entries/values`, `isConnected` (use `document.body.contains`), a tela cheia sem o prefixo `webkit` (use `fsEl()`, `fsOK()` e `toggleFS()`), `Array.flat`, `replaceAll`, `.at()`, `e.key` puro (use o `KEYS` com `keyCode`), `[...NodeList]` (use `[].slice.call`) e `fetch`.
- No **CSS do src** pode usar `clamp/min/max/color-mix/var()/inset`, porque o `build.py` cria a alternativa antiga sozinho. O `build.py` também expande `padding-block/inline` e `margin-block/inline` em top/right/bottom/left. Estes recursos precisam de regra manual no bloco `.legacy`: **grid, `gap` em flex, `aspect-ratio`, `display:contents`, `:focus-visible`** e gradientes com duas posições na mesma cor (`cor 0 8px`).
- **Interface em português do Brasil**, para adolescentes de 12 a 14 anos, e legível numa TV a 3 m.
- **Identidade visual "Passaporte do Céu"** (Filipenses 3:20), igual na plataforma e no `publico/estilo.css`: fundo tinta-índigo `#181634`, painéis `#242150`, texto `#f7f2e8` e ouro `#ffc94d` nas ações. Títulos em Big Shoulders Display, texto em Atkinson Hyperlegible Next e rótulos e datas em Space Mono. As lições são carimbos de visto (moldura dupla na cor da lição, levemente inclinados, com "Concluída" nas que já passaram). Os selos e as peças conquistadas seguem o mesmo carimbo, e o painel do juvenil é a página de identidade do passaporte, com o rodapé "Cidadã/Cidadão do Céu · Nível N · X XP" (`linhaPassaporte()` em `app/layout.php`, gênero pelo avatar).

## Classes

- São **duas classes separadas**: Pré-adolescentes (`pre`, os "Juvenis" de sempre) e Adolescentes (`adol`). A lista fica em `CLASSES`, em `app/classes.php`. Cada classe tem as suas lições, turma, chamada, visitantes, XP, meta e ranking.
- **Lições:** `data/` é dos Pré-adolescentes (e é o que o `build.py` embute nas versões estáticas) e `data/adolescentes/` é dos Adolescentes, no mesmo formato (`capa.json` + `lNN.json`). `python tools/validar_licoes.py [pasta]` confere o formato do `data/SCHEMA.md`.
- **Banco:** a coluna `classe` existe em `trimestres` (um ativo por classe), `juvenis`, `visitantes`, `aulas`, `metas` e `usuarios`. `presencas`, `pontuacao` e `compras` seguem o juvenil. O nome do juvenil continua único entre as duas classes da mesma igreja.
- **`classeAtual()`** diz a classe em uso e **toda consulta de turma, XP ou lição filtra por ela**. Professor com `usuarios.classe` preenchida fica preso à sua classe. Com `NULL` ele é das duas: escolhe em `publico/classe.php` e a escolha fica no cookie `juvenis_classe` do aparelho (a TV de cada sala abre na sua classe). Na área do juvenil vale a classe do próprio juvenil (`usarClasse()`).
- **Capa da revista:** `publico/capas/pre.jpg` e `adol.jpg` (672 px de largura) aparecem na tela inicial via `DATA.capa.img`, só no servidor. Os arquivos ficam fora do Git, porque a capa é da editora. Sem o arquivo, a tela fica sem capa.
- No JS, `BOOT.classe` muda a chave do `localStorage` (`-srv-adol`), `DATA.capa.group` é o nome da classe e `BOOT.trocar` é o link "Trocar classe".
- As lições dos Adolescentes vieram do **Auxiliar do professor** (Roteiro Teen, comentário *Os Resgatados*), que não traz o texto do verso, as seções diárias nem a resposta do desafio. O verso é o Texto-Chave na NVI, a mensagem central é a frase do sumário e as seções diárias seguem os nomes do Roteiro Teen. O "Material do PG" ficou de fora.

## Igrejas

- Cada **igreja** (tabela `igrejas`: `campo` como "ACP", `nome`, `base`, `cidade`, `uf`, `responsavel`, `telefone`, `email`, `logo`, `ativo`) tem os seus professores e os seus juvenis, nas duas classes. **As lições são as mesmas para todas.**
- **Banco:** a coluna `igreja_id` existe em `juvenis` (o nome é único por igreja), `visitantes`, `aulas`, `metas` e `usuarios`. `presencas`, `pontuacao` e `compras` seguem o juvenil.
- **`igrejaAtual()`** (`app/igrejas.php`) diz a igreja em uso, e **toda consulta de turma, chamada, XP, meta ou ranking filtra por ela, junto com a classe**.
  - O professor fica preso a `usuarios.igreja_id` e só entra se a igreja estiver ativa.
  - O administrador geral (`usuarios.papel = 'admin'`) escolhe a igreja em `publico/igreja.php` ou no botão "Entrar" de `admin/igrejas.php`. A escolha fica no cookie `juvenis_igreja`.
  - Na área do juvenil vale a igreja do próprio juvenil (`usarIgreja()`).
- **Telas do admin:**
  - `admin/igrejas.php` (lista);
  - `admin/igreja.php` (ficha, logo, logins da igreja e as duas classes, cada uma com a contagem e o botão "Abrir a Turma", que escolhe a igreja e a classe; só exclui igreja sem juvenis);
  - `admin/professores.php` (lista dos professores da Escola Sabatina, de todas as igrejas ou de uma);
  - `admin/usuario.php` (cadastro do professor: nome, telefone, `email_contato`, igreja, classe, login, senha e `ativo`). Senha em branco no cadastro, ou "Criar uma senha provisória nova", gera uma com `gerarSenha()`, mostrada uma vez no aviso. Inativo não entra e cai na hora: `usuarioLogado()` recarrega o usuário do banco a cada página e `podeEntrar()` confere `ativo`;
  - `senha.php` ("Minha senha", no menu de todos): o professor troca a própria senha;
  - `admin/base.php` ("Minha base", ficha só para leitura do professor).
- **Logo:** é gravada em PNG de até 480 px em `armazenamento/logos/` (`salvarLogo()`) e servida pelo `publico/logo.php?i=ID` (público, porque aparece na TV). O `foto.php` só entrega foto de juvenil da igreja atual.
- **No JS:** `BOOT.igreja = {id, nome, base, campo, logo}`. O nome da base e a logo (`baseName()`, `baseLogo()`) entram no lugar de "Escola Sabatina" na tela inicial. O `STORE` ganha `-iN` para igrejas diferentes da 1.

## Arquitetura do `src/plataforma.src.html`

**Dados**
- `const DATA=BOOT&&BOOT.data||/*DATA*/` recebe `{capa, lessons[]}`. Nas versões estáticas, o build injeta o JSON no lugar de `/*DATA*/`. No servidor, `/*DATA*/` vira `null` e o `publico/index.php` define `window.BOOT={data, roster, api, csrf, admin, sair, user}` antes do script, trocando o `<!--BOOT-->` de `dist/plataforma.servidor.html`. O formato de cada lição está em `data/SCHEMA.md`.
- **`BOOT` existe = modo servidor.** Nesse modo `S.roster` vem do banco (`{id, name, on, photo, visitor}`) e cada mudança na chamada chama `api(acao, dados, ok, falhou)` (XMLHttpRequest com `X-CSRF-Token`). Os juvenis cadastrados não podem ser removidos pela plataforma, só os visitantes. Os erros aparecem no `#aviso`.

**Estado**
- `S` fica salvo no `localStorage` com a chave `STORE`: `KEY="juvenis-t4-2026"`, com `-web` na versão pública e `-srv` no servidor. Não mude a linha do `KEY`, porque o `build.py` a substitui pelo texto exato.
- Campos de `S`: `roster` (a turma), `sound`, `goal` (altura da escada, padrão 5), `tv` (Modo TV), `game`, `used` (histórico do sorteio por lição: `used[n][kind]`) e `rules` (versão das regras; ao subir para 2, a meta salva de 6+ degraus é reduzida).
- `game` guarda `{n, phase, live, goal, turn, rot, ending, players[]}`. Cada jogador: `{name, color, pos, shield, hits, miss, bag[], last}`.
- `V = {page:"home"|"lesson", n, tab}` é a navegação. `T[n]` guarda o estado da apresentação de cada lição: slide, respostas, sorteados e palavras escondidas.

**Renderização**
- `render()` define `data-tv` e `data-view` no `<html>` e redesenha o `#app` inteiro com template strings.
- As telas são `renderHome` e `renderLesson`. As abas são `tabGeral`, `tabVerso`, `tabSemana`, `tabApres` e `tabJogo`; o jogo se divide em `gameSetup`, `gameBoard` e `gameWin`.
- **Semana da lição:** os 7 dias vão de Sábado a Sexta. `dayDate(L,i)` dá a data de cada dia. Nos Pré-adolescentes, a semana começa no sábado da lição (lição de 5/12: Terça = 8/12). Nos Adolescentes (`DATA.capa.dates = "semana"`), a semana de estudo vem antes da aula (Sábado = data da lição − 7), como no Roteiro Teen. A data exibida sai de `lessonDate(l)`: o sábado da aula nos Pré-adolescentes (como no Manual dos Juvenis) ou a semana de estudo nos Adolescentes ("5 a 11 de dezembro", como no Roteiro Teen), conforme `CLASSES[...]['datas']` em `app/classes.php`, que chega ao JS como `DATA.capa.dates`. A lição "Esta semana" (`currentN()`) segue a mesma regra: nos Pré-adolescentes vale desde o sábado da aula; nos Adolescentes, desde o domingo depois da aula anterior (no sábado ainda é a lição dada no dia).
- **Bíblia na aba Semana:** `linkRefs(t)` troca cada referência do texto (`bibleRefs()`, com os nomes e abreviações de `BOOKS`) por um botão `.bref`. O `openBible(b,c,v)` abre o texto na janela `#sheet` (classe `bible`), buscado na hora na **Nova Almeida Atualizada** pela API pública `https://bolls.life/get-text/NAA/{livro}/{capítulo}/` (XMLHttpRequest, CORS liberado, cache em `BCACHE`). A Bíblia não fica no projeto, porque a NAA tem direitos da SBB. Sem internet, a janela avisa e oferece "Tentar de novo". Esc e o Voltar do controle (10009) fecham a janela.
- **Apresentação** (`deck()`): capa; depois cada dia num slide (com sorteio de quem conta o que estudou), seguido das perguntas daquele dia (`questions[].d`); depois as palavras embaralhadas, o desafio da semana e a próxima lição. Pergunta sem `d` vai depois dos dias.

**Eventos**
- Não há `onclick` no HTML. Os botões usam `data-on="nomeDaFuncao(args JSON)"`, gerado por `act(fn,...args)`.
- Um único listener de clique chama `window[nome](...args)`. Por isso, **as ações precisam ser funções declaradas no nível global**.
- Formulários usam `data-submit="fn"`.

**Jogo**
- `sectors(L)` monta a roleta com 10 casas. Acerto vale **+1**; Verso e Ordem valem **+2**. A casa de ajuda (`help`) sobe 1 sem responder e a de problema (`trouble`) faz o jogador perder a vez. Ninguém empurra ninguém.
- **Roleta equilibrada:** `drawSector(p, SEC)` tira a casa do saco do jogador (`p.bag`, as 10 casas embaralhadas). A cada 10 vezes, todos recebem a mesma mistura. A animação de `spin()` só gira até a casa já sorteada.
- **Rodadas iguais:** quando alguém chega ao topo, `advanceTurn(g)` marca `g.ending` e a partida só termina quando a vez volta ao primeiro da ordem. `rankOf()` classifica por degrau, depois acertos, depois menos erros. Se houver empate nos três, `gameWin` mostra empate.
- `openChallenge(sec)` monta o desafio na janela `#sheet`, e `resolve(ok)` sobe ou desce o jogador.
- `pick(kind, arr, first)` sorteia **sem repetir** dentro da lição, **inclusive entre partidas** (`S.used[n][kind]`). Os `first` primeiros itens saem antes. Quando um tipo se esgota, o sorteio recomeça sem repetir o último item.
- Pergunta e V ou F usam `gamePool()`: primeiro as extras `questions_game` (10) e `tf_game` (6) de cada lição, que não aparecem na apresentação, e depois `questions` e `tf`.
- O desafio "Verso" alterna 5 modos: montar o verso, completar o verso (2 vezes), adivinhar a referência e completar a mensagem central.
- O desafio "Ordem" sorteia primeiro a sequência (`orderSeq`), para alternar entre as duas, e depois uma variação dela com `orderPool(o)`: a completa ou com 3 dos 4 fatos.

**Modo TV**
- São as regras `[data-tv]` no CSS. Tudo é medido em `rem`, e o `html` tem `font-size: calc(100vh/45)`.
- `[data-view="apres"|"board"]` trava a tela em `100vh`.
- **Tudo cabe na janela**, seja a TV ou um navegador com abas e barra de endereço: `fitTV()` roda no fim do `render()`, quando o conteúdo do `#app` ou do `#sheet` muda (MutationObserver) e no `resize`. Se `tvOver()` detectar rolagem ou corte, a fonte-base do `<html>` diminui por busca binária até 60%.
- **Aparelho lento:** cada medição do `fitTV` (`tvRatio()`/`tvOver()`) refaz o layout da página inteira, cerca de 100 ms na TV de 2017. Por isso ele mede o mínimo:
  - `fitTV(true)` (no `render()`, no `resize`, no `load` e quando as fontes chegam) procura o maior tamanho que cabe. Tela idêntica (mesmo HTML e janela, `FITX`) reaplica o fator guardado sem medir. Mesma vista (`fitView()`: aba, tabuleiro; `FITV`) parte do fator da última vez e confere com 2 medições. Tela nova estima pela primeira medição (`tvRatio()` diz quanto passou), confirma e sobe em passos de 3% enquanto couber (`refine()`): de 3 a 6 medições, e a fonte fica a menos de 3% do máximo possível.
  - `fitTV()` sem `full` (MutationObserver: letra que sobe, resultado, janela que abre) mede uma vez e só diminui. Com a janela aberta, a busca esconde o `#app` e mede só o `#sheet`.
  - Quando o que vaza não encolhe com a fonte, a estimativa não converge e entra o `gallop()` (passos de 1,25%, 3%, 8%...).
  - **Nada que gira ou anima pode sair da própria caixa.** A roleta fica dentro de `.wheel-clip` (`overflow:hidden`): os cantos do SVG girado contavam como conteúdo cortado e encolhiam a página inteira em até 26%, conforme o ângulo.
  - O `tests/test_tv_speed.py` conta as medições por ação. Para medir tempo, use `Emulation.setCPUThrottlingRate` (6×) no Playwright.
- **Relógio** (`clockHTML()`, `tvSide()`): embaixo de "Tela cheia" no início e no ranking, e ao lado da data nas lições. O `setInterval` troca só o texto do nó, para não disparar o `fitTV`.

**Navegador antigo**
- O JS detecta navegadores sem `aspect-ratio` e adiciona `class="legacy"` no `<html>`. O bloco `.legacy` do CSS refaz o layout com flex e margens.
- Sem variáveis CSS (Chromium 47), `NOVARS` fica verdadeiro e `paintVars()`, acionada por um MutationObserver, aplica as cores de `--c` (jogadores e casas) e `--lc` (cartões das lições). Dentro das lições, a cor de destaque fica fixa em ouro (`--torch`). O `paintVars()` também resolve `var(--x)` escrito no `style` dos elementos (pelo ancestral mais próximo ou pelo `:root`) e guarda o `style` original em `el.__st`, porque o 47 reescreve o atributo sem as variáveis quando o JS muda `el.style`.
- No Modo TV, a escada tem altura fixa. Com mais de 8 jogadores no mesmo degrau, ela ganha a classe `crowd` e as fichas diminuem.

## Build (`build.py`)

1. Injeta os dados no lugar de `/*DATA*/`.
2. No CSS, para cada declaração com `clamp/min/max/color-mix/var(--token)/inset`, insere **antes** uma alternativa (`lower()` e `subst_vars()`). O navegador moderno usa a última declaração; o antigo descarta a que não entende e fica com a alternativa.
3. Converte o JS com `tools/babel47.js` (preset-env, alvo Chrome 47, modo loose).
4. Gera quatro arquivos:
   - `dist/plataforma.html`;
   - `dist/index.html`: página completa, sem nomes (`START=[]`), com `noindex`;
   - `dist/plat_legacy_sim.html`: remove as declarações modernas e força `LEGACY` e `NOVARS`, para simular a TV de 2017 num Chromium atual.
   - `dist/plataforma.servidor.html`: página completa sem dados e sem nomes, com `<!--BOOT-->` no `<head>`. É o template do `publico/index.php`.

## Servidor (`publico/`, `app/`, `banco/`)

- **Banco** (`banco/schema.sql`): `usuarios` (professores e administradores, com `telefone`, `email_contato` e `ativo`; o e-mail não se chama `email` porque uma migração antiga renomeia essa coluna para `login`), `acessos_lembrados` (cookie "manter conectado"), `trimestres`, `licoes` (o JSON completo da lição fica em `conteudo`), `juvenis` (nome único, `data_nascimento`, `foto`, `avatar`, `mostrar` = 'avatar'|'foto', `equipados`, `codigo_hash`, `ativo`), `presencas` (sem linha = presente), `visitantes` (por dia), `aulas` (sábados registrados), `pontuacao` (o que cada juvenil fez em cada dia), `compras` (itens da loja) e `metas` (meta de XP da turma por mês).
- `php banco/instalar.php` cria as tabelas, faz as migrações (a das igrejas põe tudo o que já existia na igreja 1) e importa ou atualiza o `data/` e o `data/adolescentes/`. **No `schema.sql`, não use `;` dentro de comentário**: o instalador separa os comandos por `;`. `php banco/criar-usuario.php usuario "Nome"` cria um login (ou troca a senha; `--renomear=antigo` muda o usuário; `--classe=pre|adol|todas` define a classe do professor, `--igreja=N` a igreja e `--admin`/`--professor` o papel).
- **Login sempre pedido:** a plataforma e o painel pedem usuário e senha a cada entrada. Não existe mais "manter conectado": a sessão acaba ao fechar o navegador ou depois de `minutos_inativo` (180) sem uso (`usuarioLogado()`); o cookie antigo `juvenis_lembrar` é apagado por `esquecerAparelho()`. O `entrar.php` sem `volta` tem os botões "Entrar" (plataforma) e "Ir para o painel"; `entrar.php?painel=1` (ou `admin/entrar.php`) é o login do painel. O menu do painel (`cabecalho()`) acende o item da página atual e põe "Trocar classe", "Minha senha" e "Sair" à direita, menores.
- `app/bootstrap.php` é incluído em todas as páginas: `config()`, `db()`, `e()`, sessão, CSRF (`campoCsrf()`, `csrfValido()`) e `avisar()`. A autenticação fica em `app/auth.php`, as consultas da plataforma em `app/dados.php`, o upload de fotos (GD, recorte quadrado 480 px em JPEG) em `app/fotos.php` e o cabeçalho e rodapé do admin em `app/layout.php`.
- As fotos ficam em `armazenamento/fotos/`, fora da web, e só saem pelo `publico/foto.php` com login.
- **Avatares** (`app/avatar.php`): ilustração em SVG montada a partir de um código `genero.pele.cabelo.corCabelo.olhos.roupa.corRoupa.acessorio.fundo`, validado por `avatarLer()`. O `publico/avatar.php?a=` desenha o SVG (público, com cache longo). `imagemDoJuvenil()` decide entre avatar e foto. As roupas são sempre de manga e gola fechada: **mantenha assim ao criar opções novas** (é um software de igreja).
- **XP e loja** (`app/xp.php`, `app/loja.php`):
  - O XP **não fica gravado**. `xpCalcular()` recalcula tudo a partir de `pontuacao` + `presencas` + `aulas`. A presença só conta em dia que está em `aulas`, ou seja, dia que o professor salvou em `admin/pontos.php`.
  - Os valores ficam em `XP_PONTOS`, com limite de `XP_LIMITE_SABADO` por dia. Os níveis estão em `XP_NIVEIS` e os selos em `XP_SELOS`.
  - Talentos = XP − soma de `compras.preco`. O ranking da TV usa o XP do trimestre do calendário.
  - O catálogo fica em `LOJA_ITENS`. Itens com `versos` são a Armadura de Deus: são liberados pelo número de versos recitados e não são comprados.
  - Os itens vestidos ficam em `juvenis.equipados` e entram no código do avatar como 10ª parte (`...fundo.bone_azul-cinto`). Use `codigoDoAvatar($j)`.
  - O `avatar` do cadastro guarda só as 9 partes, via `avatarBase()`.
  - Item novo: acrescente-o em `LOJA_ITENS` e desenhe-o em `lojaSvgItem()`. Sempre recatado.
- **Área do juvenil** (`publico/eu/`):
  - O juvenil entra com um código de 8 letras gerado no cadastro (`gerarCodigoJuvenil()`). O banco guarda só o sha256 do código.
  - O cookie `juvenis_eu` mantém o celular conectado. Gerar outro código desconecta todos os aparelhos.
  - **Link do avatar:** `admin/avatares.php` ("Links do avatar") gera, para cada juvenil ativo da turma (ou para todos sem código), o link `eu/entrar.php?c=CODIGO&ir=avatar` (`linkDoAvatar()`), com "Copiar o link" e "Enviar pelo WhatsApp" (`caixaLinkAvatar()` em `app/layout.php`). O link leva o próprio código de acesso, por isso só aparece logo depois de gerado (fica em `$_SESSION['links_avatar']` até "Já enviei"). O cadastro do juvenil também mostra o link ao gerar o código. O link entra direto em `eu/avatar.php` ("Meu avatar"), que usa o mesmo editor do cadastro (`avatarEditor()` em `app/avatar.php`) e grava só as 9 partes básicas; os itens da loja continuam vestidos.
  - Na área do juvenil só aparecem avatares, nunca fotos (`imagemDoJuvenil($j, $base, true)`).
  - **Lição da semana** (`publico/eu/licao.php`, `app/licao.php`, `licao.js`): o juvenil estuda a lição no celular, um dia por vez. `licaoDaSemana($hoje)` escolhe a lição pela mesma regra do `dayDate()` (Pré: a semana começa no sábado da lição; Adolescentes: a semana antes da aula). Mostra o texto de hoje, o Reavivados, as perguntas do dia (`questions[].d`, conferidas na hora, sem XP), a semana, o verso, a mensagem central, o resumo e o desafio (sem a resposta). `comReferencias()` é a versão PHP do `linkRefs()`: as passagens abrem na janela da Bíblia (NAA, bolls.life) do `licao.js`. `licao.php?n=N` revê uma lição anterior (`licaoDeNumero()`; as futuras voltam para a da semana): os dias abrem com as perguntas de cada um, o desafio mostra a resposta, e o "Estudei hoje" e o lembrete não aparecem. No fim da página fica a lista "Lições anteriores", com os dias estudados em cada uma. O botão "Estudei hoje" grava só a data de hoje na tabela `estudos`, que **não vale XP sozinha**: em `admin/pontos.php` aparece o selo "No app: N dias" (os 7 dias antes do sábado) e, em dia ainda não lançado, os dias de estudo já vêm com essa contagem.
  - **Lembrete diário** (Web Push, `app/lembretes.php`): na página da lição o juvenil liga o lembrete e escolhe a hora (6h a 21h). A inscrição do aparelho fica em `lembretes` (via `eu/lembrete.php`, com `X-CSRF-Token`; só endpoints de serviços de push conhecidos, `endpointValido()`). O `banco/enviar-lembretes.php` roda pelo cron a cada hora cheia (a hora é conferida no PHP, no fuso de Brasília, e não no do sistema) e avisa quem escolheu aquela hora, ainda não marcou "Estudei hoje" e não foi avisado no dia (`ultimo_envio`); `--teste=ID` envia na hora. O push vai **sem conteúdo** (assinado com VAPID ES256, sem criptografar mensagem). O `sw.js` busca o texto em `lembrete.php?texto` com a sessão do aparelho: lição e dia, **nunca o nome**, porque aparece na tela bloqueada. As chaves VAPID são geradas no primeiro uso em `armazenamento/vapid.json` (fora do Git; no Windows usa o `app/openssl.cnf` mínimo). Respostas 404/410 apagam a inscrição. Gerar outro código e sair do aparelho (`entrar.php` cancela a inscrição) param os lembretes. No iPhone, só funciona com o Passaporte instalado na Tela de Início (iOS 16.4+). Cron do `ma` em `/etc/cron.d/juvenis-lembretes`:
    `0 * * * * www-data cd /var/www/html/ma.adapteme.com.br/banco/ && { ...flock/timeout... php enviar-lembretes.php; ... } > /var/log/enviar-lembretes.log 2>&1`
  - **PWA "Passaporte do Céu":** as páginas de `publico/eu/` chamam `cabecalho(..., true)`, que põe o `manifest.webmanifest` (o `.htaccess` bloqueia `.json`), as etiquetas do iPhone, o registro do `sw.js` e o aviso "Instale o Passaporte no celular" (Android: botão Instalar; iPhone: instrução do Safari; "Agora não" fica em `localStorage`). O `sw.js` guarda só CSS, fontes, ícones, `avatar.php` e `logo.php`. As páginas vêm sempre da rede, porque têm dados pessoais e o celular pode ser de outra pessoa. Sem internet, aparece a `offline.html`. Ao mudar algo do `PRECACHE`, troque `VERSAO` no `sw.js`. Os ícones saem de `python tools/gerar_icones_pwa.py`.
- No JS, a ação `api("acerto",{id})` é chamada em `resolve()` quando um juvenil cadastrado acerta. O botão "Ranking" (`renderRanking()`, `data-view="ranking"`) usa `BOOT.xp` = `{ranking[], meta}`.
- No JS, `photoOf(nome)` devolve a imagem do juvenil (avatar ou foto) e `tokIn(nome)` preenche as fichas do jogo (`.tok`), com as iniciais quando não há imagem.
- O CSS do login e do admin (`publico/estilo.css`) não usa grid, `gap` nem variáveis, para abrir no navegador da TV.

## Testes (`tests/`)

| Arquivo | O que verifica |
|---|---|
| `test_platform.py` | todas as abas das 13 lições, a apresentação inteira e os desafios do jogo, em 400px e 1280px |
| `test_tv_mode.py` | Modo TV em 1920×1080, 960×540 e 1366×768: nada transborda e o foco vai para o lugar certo |
| `test_legacy_tv.py` | o mesmo, na simulação do Chromium 47, sem as APIs que ele não tem (tela cheia sem prefixo, `isConnected`): botão Tela cheia, margem do Modo TV, cores do `style` pintadas, "Encerrar jogo" e 14 fichas sem invadir as abas |
| `test_verse_modes.py` | os 5 modos do desafio do verso nas 13 lições |
| `test_repetition.py` | 3 partidas seguidas da mesma lição: Pergunta e V ou F não repetem antes de esgotar. "help" e "trouble" se repetem de propósito, porque são eventos |
| `test_balance.py` | simula centenas de partidas (regras novas × antigas): mesma mistura de casas, mesmas vezes para todos e quem acerta mais vence mais. Mostra a duração por altura da escada |
| `test_tv_fit.py` | Modo TV em 8 tamanhos (TV e navegador com abas, de 1920×1080 a 960×540), atual e Chromium 47: nenhuma tela, slide, desafio ou vitória rola ou fica cortada |
| `test_tv_speed.py` | Modo TV em aparelho lento: número de medições de layout por ação (tela repetida 0, tela parecida até 2, toque num desafio 1) e a roleta girada sem mudar a fonte, atual e Chromium 47 |
| `test_servidor.py` | ponta a ponta no PHP: login (sem "manter conectado": a senha é pedida de novo), link do avatar e "Meu avatar", cadastro com foto, chamada, visitantes, foto no sorteio em Modo TV, permissões, pontos do sábado, código do juvenil, loja e ranking. Igrejas: o admin cadastra uma igreja com logo e um professor, que só vê a turma dela. Com um usuário das duas classes, testa também a troca de classe, a separação das turmas e a capa. Só roda com `JUVENIS_URL` definida e precisa de um admin da igreja 1 |

As capturas de tela e a saída de cada teste (`<teste>.log`) ficam em `tests/out/`. O `run_all.sh` termina com erro se algum teste falhar.

## Situação atual e pendências

- [ ] **Igrejas:** rodar o `test_servidor.py` com um login de admin, ajustar a ficha da igreja 1 ("Igreja padrão") e cadastrar as igrejas reais. Ideias: relatório por igreja e por campo para o admin, e o líder da base editar a própria ficha.
- [ ] **Servidor PHP + MySQL:** funciona no WAMP local. Falta publicar no servidor de produção (DocumentRoot em `publico/`, HTTPS) e criar os logins reais.
- [ ] **XP/loja:**
  - Testar com a turma.
  - Conferir na TV real o layout do ranking no modo legado. No servidor ele não passa pela simulação do Chromium 47.
  - Ideias para depois:
    - QR code para o código de acesso;
    - itens temáticos de cada trimestre;
- [ ] Relatório de presença por juvenil e aniversariantes no admin (os dados já estão em `presencas` e `juvenis`).
- [ ] Editar as lições pelo admin. Hoje elas são corrigidas no `data/` e importadas com `banco/instalar.php`.
- [ ] **Publicar a correção das perguntas repetidas no artefato.** O repo já está em dia: a `servidor` tem o projeto inteiro e a `main` (só `index.html` e `.nojekyll`, histórico próprio) recebeu o `dist/index.html` em 2026-12-14. Para atualizar a `main`, faça um commit por cima dela trocando só o `index.html`; nunca envie a `servidor` para lá.
- [ ] Ativar o GitHub Pages (Settings > Pages > Branch `main` / root). Em 2026-12-14, `eduardofmoreira.github.io/juvenis/` ainda dava 404.
- [ ] **Testar na TV real.** Até agora tudo foi testado só por simulação.
- [ ] **Revisar as perguntas da apresentação** (`questions`, nas 26 lições). Em 2026-12 foram redistribuídas pelos dias da semana (campo `d`), com perguntas novas sobre os textos de cada dia, escritas sem a revista em mãos.
- [ ] **Revisar as perguntas extras do jogo** (`questions_game` e `tf_game` nas 13 lições). Foram escritas a partir do `data/` e dos textos bíblicos e ainda não foram conferidas com a revista.
- [ ] Testar com a turma as regras novas do jogo (2026-11) e ver se 5 degraus cabem no tempo da aula.
- [ ] **Revisar as lições dos Adolescentes** (`data/adolescentes/`):
  - Os versos e as falas do "Quem disse?" foram escritos na NVI de memória. Conferir com a Bíblia.
  - As explicações das afirmações falsas do quiz vieram do que se sabe de *Os Resgatados*, sem o livro em mãos.
  - O título do trimestre em `capa.json` ("Do grande conflito à Terra renovada") e a introdução foram criados aqui, não são da revista.
  - Conferir as seções diárias com o Roteiro Teen do aluno, quando houver o PDF. As lições 10 e 11 já foram refeitas a partir dos PDFs do aluno (`Lições ES/Adolescentes`): verso, dias, resumo, "Meu script com Deus" como desafio da semana e perguntas. Nas outras, os dias ainda vêm do Auxiliar.
  - A lição 6 (anticristo) usa as afirmações do quiz oficial sobre igrejas. Ver se o tom está adequado para a TV.
- [ ] O Manual dos Juvenis do 4º trimestre (PDF novo em "Lições ES/Pré Adolescentes") ainda não foi comparado com o `data/`.
- [ ] As versões estáticas (`dist/plataforma.html`, `dist/index.html`) só têm os Pré-adolescentes.
- [ ] **Revisar o conteúdo em `data/`:**
  - As lições 1 e 2 estão sem a resposta do desafio da semana.
  - As respostas das lições 3 e 5 a 13 foram reconstruídas a partir dos PDFs e precisam ser conferidas.
  - Algumas falas do "Quem disse?" vêm da história da revista, não da Bíblia.
  - A Lição 13 tem a data da segunda-feira errada no PDF.
- [ ] O relógio interativo da Lição 4 ("Ainda há tempo") só existe em `legado/apresentacao-licao4.html`. Se quiser, leve-o para a plataforma como um tipo de desafio semanal.

## Origem do conteúdo

Os PDFs da revista estão no Google Drive, na pasta "JUVENIS", compartilhada pela dona `historias.tia.ane@gmail.com`. Os JSON foram extraídos deles. O verso para decorar, a mensagem central e os títulos foram copiados exatamente da revista. O resto foi parafraseado.
