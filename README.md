# Juvenis · 4º trimestre de 2026

Plataforma da Escola Sabatina dos Juvenis (IASD) para o trimestre **"A graça de Deus nos liberta"**.
São as 13 lições (3 de outubro a 26 de dezembro). Cada lição tem:

- **Visão geral:** resumo da história, verso para decorar, mensagem central e desafio da semana.
- **Verso:** modo de decorar, escondendo palavras aos poucos.
- **Semana:** roteiro de sábado a sexta.
- **Apresentação:** 10 perguntas com sorteio de quem responde, palavras embaralhadas, desafio da semana e prévia da próxima lição.
- **Jogo "A Grande Subida":** roleta, escada, passaporte do céu e placar.

A interface é um **único arquivo HTML** (sem framework) que roda no navegador antigo de uma **TV Samsung de 2017/2018** (Chromium 47/56).
Há duas formas de publicar:

- **Servidor próprio (PHP + MySQL):** as lições ficam no banco, a turma é cadastrada numa área administrativa (nome, data de nascimento e foto) e a chamada do dia é salva no servidor. É a versão principal.
- **Estática (sem servidor):** o mesmo HTML com os dados embutidos, para o artefato do Claude e o GitHub Pages. A turma fica só no `localStorage` do aparelho.

## Estrutura

```
src/plataforma.src.html   código-fonte (HTML + CSS + JS em um arquivo; /*DATA*/ é trocado no build)
data/capa.json            tema do trimestre
data/l01.json … l13.json  conteúdo de cada lição dos Pré-adolescentes (formato em data/SCHEMA.md)
data/adolescentes/        capa.json e l01.json … l13.json da classe dos Adolescentes
tools/validar_licoes.py   confere se as lições seguem o data/SCHEMA.md
build.py                  monta dist/ (dados + CSS para navegador antigo + JS via Babel)
tools/                    Babel (JS -> Chromium 47) e verificador de sintaxe
tests/                    testes com Playwright (Chromium) + run_all.sh
dist/                     saídas do build (versionadas para facilitar o deploy)
legado/                   versões antigas: apresentação só da Lição 4 e o primeiro jogo

publico/                  raiz do site no servidor (DocumentRoot)
  index.php               a plataforma: dist/plataforma.servidor.html + dados do banco (window.BOOT)
  api.php                 chamada do dia e visitantes (POST + token CSRF, chamado por XMLHttpRequest)
  entrar.php / sair.php   login dos professores ("manter conectado neste aparelho" para a TV)
  foto.php                entrega as fotos só para quem está logado
  admin/                  cadastro dos juvenis (lista, editar, avatar, código de acesso) e pontos.php (pontos do sábado e meta da turma)
  eu/                     área do juvenil no celular: entra com o código, vê XP/nível/selos/ranking e compra na loja
  avatar.php              desenha o avatar ilustrado (SVG) a partir do código salvo no cadastro
app/                      PHP compartilhado: bootstrap (config, PDO, sessão), auth, dados, fotos, avatar, loja, xp, layout
banco/                    schema.sql, instalar.php (cria tabelas + importa data/), criar-usuario.php
config/                   config.exemplo.php -> copie para config.php (fora do Git)
armazenamento/fotos/      fotos dos juvenis, 480x480 JPEG (fora do Git e fora da web)
```

## Como usar

```bash
cd tools && npm install && cd ..        # uma vez
python3 build.py                        # gera dist/
bash tests/run_all.sh                   # build + verificação de sintaxe + todos os testes
```

Para os testes é preciso ter Python 3 e o Playwright: `pip install playwright && playwright install chromium`.

## Servidor (PHP + MySQL)

Requisitos: PHP 7.4 ou mais novo com `pdo_mysql` e `gd` (e `exif`, opcional, para girar fotos de celular), e MySQL 5.7+ ou MariaDB 10.2+.

```bash
cp config/config.exemplo.php config/config.php          # e ajuste o acesso ao banco
php banco/instalar.php                                    # cria o banco/tabelas e importa data/*.json
php banco/criar-usuario.php seu-usuario "Seu nome" --admin  # administrador geral: cadastra igrejas e logins
php banco/criar-usuario.php prof-adol "Nome" --classe=adol --igreja=2  # professor só dos Adolescentes da igreja 2
```

- **No WAMP:** abra `http://localhost/juvenis-projeto/`. O `.htaccess` da raiz manda tudo para `publico/`. Para a TV acessar pela rede, o `httpd-vhosts.conf` precisa liberar a pasta (`Require all granted`), como já é feito para o `task-hub`.
- **No servidor:** aponte o DocumentRoot para `publico/`. Envie também `app/`, `banco/`, `config/config.php`, `data/` e `dist/plataforma.servidor.html`. A pasta `armazenamento/fotos/` precisa ter permissão de escrita para o PHP. Use HTTPS: os cookies de login viram `Secure` sozinhos.
- **Duas classes:** Pré-adolescentes e Adolescentes têm lições, turma, chamada, XP, meta e ranking separados. O professor das duas escolhe a classe ao entrar (fica guardada no aparelho) e troca em "Trocar classe". Ao atualizar um servidor antigo, rode `php banco/instalar.php`: ele cria as colunas novas e deixa tudo o que já existia nos Pré-adolescentes.
- **Igrejas:** cada igreja (base) tem a sua ficha (campo, igreja, base, cidade, líder, telefone, e-mail e logo), os seus professores e os seus adolescentes. A turma, a chamada, o XP, a meta e o ranking são separados por igreja. As lições são as mesmas para todas. O administrador geral cadastra as igrejas e os logins em **Admin > Igrejas** e entra em qualquer igreja ("Entrar"). O professor fica sempre na sua e vê a ficha em "Minha base". Ao atualizar um servidor antigo, `php banco/instalar.php` cria a igreja 1 ("Igreja padrão", campo ACP) com tudo o que já existia. Depois, promova o seu login com `--admin` e ajuste a ficha. A pasta `armazenamento/logos/` precisa de permissão de escrita.
- **Capa na tela inicial:** coloque a capa da revista em `publico/capas/pre.jpg` e `publico/capas/adol.jpg`. Elas não vão para o Git.
- **Lições corrigidas em `data/`?** Rode `php banco/instalar.php` de novo: ele atualiza as lições sem mexer nos juvenis nem na chamada.
- **Mudou o `src/`?** Rode `python3 build.py` e envie o `dist/plataforma.servidor.html` novo. O PHP não precisa de Node nem de Python.

O que fica no banco e o que fica no aparelho:

| No MySQL | No `localStorage` da TV/notebook |
|---|---|
| lições, juvenis (nome, nascimento, foto, avatar, itens vestidos, ativo), chamada do dia, visitantes do dia, pontos do sábado, compras da loja, metas, usuários | Modo TV, som, altura da escada e a partida do jogo em andamento |

### XP, talentos e loja

O professor registra os sábados em **Pontos** (`admin/pontos.php`): presença, Bíblia, dias de estudo (0 a 7), verso de memória, desafio e visitantes. Os acertos no jogo entram sozinhos. O XP é recalculado a partir desses registros (`app/xp.php`), então corrigir um sábado corrige o XP.

| Ação | XP |
|---|---|
| Presença / trouxe a Bíblia | 10 / 5 |
| Estudou a lição em casa | 5 por dia, +20 se fez os 7 dias |
| Verso de memória / desafio da semana | 20 / 15 |
| Cada visitante que trouxe | 15 |
| Acerto no jogo | 2 (até 10 acertos por dia) |
| 4 sábados seguidos estudando | +30 |

Limite: 150 XP por sábado. O **XP** só sobe e define o nível (Peregrino, Aprendiz, Discípulo...). Os **talentos** são o XP que ainda não foi gasto na loja (`app/loja.php`). A **Armadura de Deus** (Efésios 6) não se compra: cada verso recitado libera uma peça. O ranking da TV (botão "Ranking") mostra o XP do trimestre e a meta da turma no mês.

Para o juvenil entrar no celular, gere o código no cadastro dele e entregue o código com o endereço `.../eu/`.

Teste ponta a ponta do servidor: `JUVENIS_URL=http://localhost/juvenis-projeto/ JUVENIS_LOGIN=... JUVENIS_SENHA=... bash tests/run_all.sh`.

## Deploy

| Destino | O que vai | Como |
|---|---|---|
| Servidor próprio (principal) | `publico/`, `app/`, `banco/`, `data/`, `dist/plataforma.servidor.html`, `config/config.php` | ver "Servidor (PHP + MySQL)" acima |
| Artefato do Claude (privado) | `dist/plataforma.html` | publicar pelo Claude (versão com os nomes da turma) |
| GitHub Pages: `eduardofmoreira.github.io/juvenis` | `dist/index.html` | copiar para o repo `eduardofmoreira/juvenis` como `index.html` (+ `.nojekyll`), branch `main`, pasta `/` |

A versão pública (`index.html`) sai **sem os nomes dos juvenis**, com `noindex` e usa outra chave de armazenamento.

## Modo TV

O botão **Modo TV** fica no topo. Ele é pensado para uma TV de 43" vista a 2–4 m:

- O tamanho do texto acompanha a altura da tela (`font-size: calc(100vh / 45)`, 24px em 1080p).
- A apresentação e o jogo cabem numa tela só, sem rolagem.
- A tela inicial mostra só a lição da semana e a próxima. A lição da semana é calculada pela data.
- Teclado e controle remoto: as setas passam os slides, as teclas 1–4 escolhem as respostas e o Enter ou OK aciona o botão selecionado.
- Há um botão de tela cheia, que só aparece quando o navegador suporta.

Detalhes técnicos estão em `CLAUDE.md`.
