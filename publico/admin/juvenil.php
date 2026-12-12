<?php
/* Área administrativa: cadastrar, editar e excluir um juvenil da igreja e classe em uso (nome, nascimento, avatar e foto). */
require __DIR__ . '/../../app/bootstrap.php';

$usuario = exigirLogin('../entrar.php');

$id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;
$juvenil = ['id' => 0, 'nome' => '', 'data_nascimento' => '', 'foto' => null, 'avatar' => avatarSortear(), 'mostrar' => 'avatar', 'equipados' => null, 'codigo_hash' => null, 'ativo' => 1, 'classe' => classeAtual()];
$trocaClasse = podeTrocarClasse($usuario); // só o professor das duas classes passa alguém de uma para a outra
if ($id) {
    $st = db()->prepare('SELECT id, nome, data_nascimento, foto, avatar, mostrar, equipados, codigo_hash, ativo, classe FROM juvenis WHERE id = ? AND igreja_id = ? AND classe = ?');
    $st->execute([$id, igrejaAtual(), classeAtual()]);
    $juvenil = $st->fetch();
    if (!$juvenil) {
        avisar('Esse juvenil não existe mais.', 'erro');
        redirecionar('./');
    }
}

$erros = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST && !empty($_SERVER['CONTENT_LENGTH'])) {
        // Passou do post_max_size do php.ini: o PHP descarta o formulário inteiro.
        $erros[] = 'A foto é grande demais para o servidor. Envie uma imagem menor.';
    } elseif (!csrfValido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erros[] = 'A página ficou aberta tempo demais. Envie de novo.';
    } elseif (isset($_POST['acao']) && $_POST['acao'] === 'excluir' && $id) {
        db()->prepare('DELETE FROM juvenis WHERE id = ? AND igreja_id = ?')->execute([$id, igrejaAtual()]);
        apagarFoto($juvenil['foto']);
        avisar($juvenil['nome'] . ' foi excluído do cadastro.');
        redirecionar('./');
    } elseif (isset($_POST['acao']) && $_POST['acao'] === 'codigo' && $id) {
        // O código aparece uma única vez (no banco fica só o hash)
        $_SESSION['codigo_novo'] = ['id' => $id, 'codigo' => gerarCodigoJuvenil($id)];
        redirecionar('juvenil.php?id=' . $id . '#acesso');
    } else {
        $juvenil['nome'] = limparNome(isset($_POST['nome']) ? $_POST['nome'] : '');
        $juvenil['ativo'] = !empty($_POST['ativo']) ? 1 : 0;
        if ($trocaClasse && classeValida(isset($_POST['classe']) ? $_POST['classe'] : null)) {
            $juvenil['classe'] = $_POST['classe'];
        }
        $juvenil['avatar'] = isset($_POST['avatar']) ? avatarBase($_POST['avatar']) : null;
        $juvenil['mostrar'] = isset($_POST['mostrar']) && $_POST['mostrar'] === 'foto' ? 'foto' : 'avatar';
        $nascimentoDigitado = isset($_POST['data_nascimento']) ? trim($_POST['data_nascimento']) : '';
        $juvenil['data_nascimento'] = $nascimentoDigitado;

        if (mb_strlen($juvenil['nome']) < 2) {
            $erros[] = 'Digite o nome do juvenil.';
        } else {
            $st = db()->prepare('SELECT id FROM juvenis WHERE nome = ? AND igreja_id = ? AND id <> ?');
            $st->execute([$juvenil['nome'], igrejaAtual(), $id]);
            if ($st->fetchColumn()) {
                $erros[] = 'Já existe alguém com esse nome nesta igreja (nesta ou na outra classe). Acrescente o sobrenome para diferenciar.';
            }
        }

        $nascimento = null;
        if ($nascimentoDigitado !== '') {
            $nascimento = lerData($nascimentoDigitado);
            if (!$nascimento) {
                $erros[] = 'A data de nascimento não é válida. Use o formato dia/mês/ano.';
            } elseif ($nascimento > hoje() || $nascimento < '1950-01-01') {
                $erros[] = 'Confira o ano da data de nascimento.';
            }
        }

        $novaFoto = null;
        if (!$erros) {
            list($novaFoto, $erroFoto) = salvarFoto(isset($_FILES['foto']) ? $_FILES['foto'] : null);
            if ($erroFoto) {
                $erros[] = $erroFoto;
            }
        }

        if (!$erros) {
            $fotoAntiga = $juvenil['foto'];
            $foto = $fotoAntiga;
            if ($novaFoto) {
                $foto = $novaFoto;
            } elseif (!empty($_POST['remover_foto'])) {
                $foto = null;
            }
            if ($id) {
                db()->prepare('UPDATE juvenis SET nome = ?, data_nascimento = ?, foto = ?, avatar = ?, mostrar = ?, ativo = ?, classe = ? WHERE id = ? AND igreja_id = ?')
                    ->execute([$juvenil['nome'], $nascimento, $foto, $juvenil['avatar'], $juvenil['mostrar'], $juvenil['ativo'], $juvenil['classe'], $id, igrejaAtual()]);
            } else {
                db()->prepare('INSERT INTO juvenis (igreja_id, nome, data_nascimento, foto, avatar, mostrar, ativo, classe) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([igrejaAtual(), $juvenil['nome'], $nascimento, $foto, $juvenil['avatar'], $juvenil['mostrar'], $juvenil['ativo'], $juvenil['classe']]);
            }
            // Quem veio hoje como visitante e acabou de ser cadastrado não pode aparecer duas vezes na chamada e no jogo
            db()->prepare('DELETE FROM visitantes WHERE igreja_id = ? AND classe = ? AND data = ? AND nome = ?')
                ->execute([igrejaAtual(), $juvenil['classe'], hoje(), $juvenil['nome']]);
            if ($fotoAntiga && $fotoAntiga !== $foto) {
                apagarFoto($fotoAntiga);
            }
            avisar($juvenil['nome'] . ($juvenil['classe'] !== classeAtual()
                ? ' agora está na classe ' . nomeDaClasse($juvenil['classe']) . '.'
                : ($id ? ' foi atualizado.' : ' foi cadastrado.')));
            redirecionar('./');
        }
    }
}

/** Aceita AAAA-MM-DD (campo de data) ou DD/MM/AAAA (navegador sem calendário). Devolve Y-m-d ou null. */
function lerData($texto)
{
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $texto, $m)) {
        list(, $a, $mes, $d) = $m;
    } elseif (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $texto, $m)) {
        list(, $d, $mes, $a) = $m;
    } else {
        return null;
    }
    return checkdate((int) $mes, (int) $d, (int) $a) ? sprintf('%04d-%02d-%02d', $a, $mes, $d) : null;
}

// O campo de data precisa de AAAA-MM-DD; se veio digitado como DD/MM/AAAA, converte de volta.
$valorData = $juvenil['data_nascimento'];
if ($valorData && lerData($valorData)) {
    $valorData = lerData($valorData);
}

$av = avatarLer($juvenil['avatar']) ?: avatarLer(avatarSortear());

/** Botões redondos de cor (rádio) para pele, cabelo, roupa e fundo. */
function amostras($campo, array $cores, $atual, $titulo)
{
    $h = '<div class="amostras" role="radiogroup" aria-label="' . e($titulo) . '">';
    foreach (array_values($cores) as $i => $cor) {
        $h .= '<label title="' . e($titulo . ' ' . ($i + 1)) . '"><input type="radio" name="av_' . $campo . '" value="' . $i . '"'
            . ($i === (int) $atual ? ' checked' : '') . '><span style="background:' . e($cor) . '"></span></label>';
    }
    return $h . '</div>';
}

function opcoes($campo, array $lista, $atual)
{
    $h = '<select name="av_' . $campo . '" id="av_' . $campo . '">';
    foreach ($lista as $valor => $rotulo) {
        $h .= '<option value="' . e($valor) . '"' . ($valor === $atual ? ' selected' : '') . '>' . e($rotulo) . '</option>';
    }
    return $h . '</select>';
}

$titulo = ($id ? 'Editar cadastro' : 'Cadastrar') . ' · ' . nomeDaClasse(classeAtual());
cabecalho($titulo, '../', $usuario);
?>
<p><a href="./">← Voltar para a lista</a></p>
<h1><?= e($titulo) ?></h1>
<?php mostrarErros($erros); ?>

<form method="post" enctype="multipart/form-data" class="painel" action="juvenil.php<?= $id ? '?id=' . $id : '' ?>">
  <?= campoCsrf() ?>
  <input type="hidden" name="MAX_FILE_SIZE" value="<?= FOTO_MAX_BYTES ?>">

  <label for="nome">Nome</label>
  <input type="text" id="nome" name="nome" value="<?= e($juvenil['nome']) ?>" maxlength="80" required autocomplete="off">
  <p class="dica">É o nome que aparece na chamada, no sorteio e no jogo. Use o sobrenome se houver dois com o mesmo nome.</p>

  <label for="data_nascimento">Data de nascimento</label>
  <input type="date" id="data_nascimento" name="data_nascimento" value="<?= e($valorData) ?>" max="<?= e(hoje()) ?>" placeholder="dd/mm/aaaa">

  <fieldset class="avatar-editor">
    <legend>Avatar</legend>
    <input type="hidden" name="avatar" id="avatar" value="<?= e(avatarCodigo($av)) ?>">
    <div class="avatar-topo">
      <img id="avatar-previa" class="avatar grande" src="../avatar.php?a=<?= e(rawurlencode(avatarCodigo($av))) ?>" alt="Avatar escolhido">
      <div>
        <div class="seg" role="radiogroup" aria-label="Gênero">
          <label><input type="radio" name="av_genero" value="m" <?= $av['genero'] === 'm' ? 'checked' : '' ?>><span>Menino</span></label>
          <label><input type="radio" name="av_genero" value="f" <?= $av['genero'] === 'f' ? 'checked' : '' ?>><span>Menina</span></label>
        </div>
        <button type="button" class="alt" id="avatar-sortear">Sortear outro</button>
        <p class="dica">Escolha uma sugestão abaixo ou ajuste cada detalhe.</p>
      </div>
    </div>

    <div class="galeria" id="avatar-galeria">
      <?php foreach (avatarSugestoes() as $sug): ?>
        <button type="button" data-avatar="<?= e($sug) ?>" class="<?= $sug[0] === $av['genero'] ? '' : 'oculto' ?>"><img src="../avatar.php?a=<?= e(rawurlencode($sug)) ?>" alt="Sugestão de avatar"></button>
      <?php endforeach; ?>
    </div>

    <div class="avatar-campos">
      <div><span class="rotulo">Pele</span><?= amostras('pele', AVATAR_PELES, $av['pele'], 'Tom de pele') ?></div>
      <div><label for="av_cabelo" class="rotulo">Cabelo</label><?= opcoes('cabelo', AVATAR_CABELOS, $av['cabelo']) ?></div>
      <div><span class="rotulo">Cor do cabelo</span><?= amostras('corCabelo', AVATAR_CORES_CABELO, $av['corCabelo'], 'Cor do cabelo') ?></div>
      <div><label for="av_olhos" class="rotulo">Olhos</label><?= opcoes('olhos', AVATAR_OLHOS, $av['olhos']) ?></div>
      <div><label for="av_roupa" class="rotulo">Roupa</label><?= opcoes('roupa', AVATAR_ROUPAS, $av['roupa']) ?></div>
      <div><span class="rotulo">Cor da roupa</span><?= amostras('corRoupa', AVATAR_CORES_ROUPA, $av['corRoupa'], 'Cor da roupa') ?></div>
      <div><label for="av_acessorio" class="rotulo">Acessório</label><?= opcoes('acessorio', AVATAR_ACESSORIOS, $av['acessorio']) ?></div>
      <div><span class="rotulo">Fundo</span><?= amostras('fundo', AVATAR_FUNDOS, $av['fundo'], 'Fundo') ?></div>
    </div>
  </fieldset>

  <label for="foto">Foto</label>
  <div class="foto-atual">
    <?php if ($juvenil['foto']): ?>
      <img id="previa" class="avatar grande" src="../foto.php?f=<?= e(rawurlencode($juvenil['foto'])) ?>" alt="Foto atual">
    <?php else: ?>
      <span id="previa" class="avatar grande"><?= e($juvenil['nome'] !== '' ? iniciais($juvenil['nome']) : '?') ?></span>
    <?php endif; ?>
    <div>
      <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/gif,image/webp">
      <p class="dica">JPG, PNG ou WEBP, até 10 MB. A foto é recortada em quadrado.</p>
      <?php if ($juvenil['foto']): ?>
        <label class="check"><input type="checkbox" name="remover_foto" value="1"> Remover a foto atual</label>
      <?php endif; ?>
    </div>
  </div>

  <span class="rotulo">Na plataforma e no jogo, mostrar</span>
  <div class="seg">
    <label><input type="radio" name="mostrar" value="avatar" <?= $juvenil['mostrar'] !== 'foto' ? 'checked' : '' ?>><span>Avatar</span></label>
    <label><input type="radio" name="mostrar" value="foto" <?= $juvenil['mostrar'] === 'foto' ? 'checked' : '' ?>><span>Foto</span></label>
  </div>
  <p class="dica">Sem foto cadastrada, aparece o avatar.</p>

  <label class="check"><input type="checkbox" name="ativo" value="1" <?= $juvenil['ativo'] ? 'checked' : '' ?>> Ativo na turma</label>
  <p class="dica">Desmarque quando o juvenil sair da classe: ele some da chamada, mas o cadastro continua guardado.</p>
<?php if ($trocaClasse): ?>

  <label for="classe">Classe</label>
  <select id="classe" name="classe">
    <?php foreach (CLASSES as $c => $info): ?><option value="<?= e($c) ?>"<?= $juvenil['classe'] === $c ? ' selected' : '' ?>><?= e($info['nome']) ?></option><?php endforeach; ?>
  </select>
  <p class="dica">Troque quando ele passar de classe. O XP, os talentos e os itens da loja vão junto.</p>
<?php endif; ?>

  <div class="acoes">
    <button type="submit"><?= $id ? 'Salvar alterações' : 'Cadastrar' ?></button>
    <a class="btn alt" href="./">Cancelar</a>
  </div>
</form>

<?php if ($id):
    $xp = xpResumo($id);
    $codigoNovo = isset($_SESSION['codigo_novo']) && $_SESSION['codigo_novo']['id'] === $id ? $_SESSION['codigo_novo']['codigo'] : null;
    unset($_SESSION['codigo_novo']);
    $caminho = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
    $enderecoEu = (estaEmHttps() ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . preg_replace('#admin/[^/]*$#', '', $caminho) . 'eu/';
    $vestidos = lojaLerItens($juvenil['equipados']);
?>
<section class="painel" id="acesso">
  <h2>Pontos e loja</h2>
  <p><strong>Nível <?= $xp['nivel'] ?> · <?= e($xp['nivel_nome']) ?></strong> · <?= $xp['xp'] ?> XP no total · <?= $xp['xp_trimestre'] ?> XP neste trimestre · <?= $xp['talentos'] ?> talentos para gastar</p>
  <p class="muted"><?= $xp['versos'] ?> verso<?= $xp['versos'] === 1 ? '' : 's' ?> de memória · <?= $xp['semanas'] ?> semana<?= $xp['semanas'] === 1 ? '' : 's' ?> completa<?= $xp['semanas'] === 1 ? '' : 's' ?> de estudo<?= $vestidos ? ' · Vestindo: ' . e(implode(', ', array_map(function ($i) { return LOJA_ITENS[$i]['nome']; }, $vestidos))) : '' ?></p>
  <?php if ($xp['selos']): ?>
    <p><?php foreach ($xp['selos'] as $s): ?><span class="selo niver" title="<?= e(XP_SELOS[$s][1]) ?>"><?= e(XP_SELOS[$s][0]) ?></span> <?php endforeach; ?></p>
  <?php endif; ?>

  <h2>Acesso do juvenil pelo celular</h2>
  <?php if ($codigoNovo): ?>
    <div class="aviso ok codigo-novo">
      Código de <?= e($juvenil['nome']) ?>: <span class="codigo"><?= e($codigoNovo) ?></span>
      <p>Anote e entregue ao juvenil. Ele entra em <strong><?= e($enderecoEu) ?></strong> e digita o código. Por segurança, o código não aparece de novo: se ele perder, gere outro.</p>
    </div>
  <?php elseif ($juvenil['codigo_hash']): ?>
    <p>O juvenil já tem um código. Gerar outro faz o antigo parar de funcionar (inclusive nos aparelhos em que ele já entrou).</p>
  <?php else: ?>
    <p>Com um código, o juvenil vê no celular o XP, o nível, os selos e compra itens para o avatar com os talentos.</p>
  <?php endif; ?>
  <form method="post" action="juvenil.php?id=<?= $id ?>">
    <?= campoCsrf() ?>
    <input type="hidden" name="acao" value="codigo">
    <button type="submit" class="alt"><?= $juvenil['codigo_hash'] || $codigoNovo ? 'Gerar outro código' : 'Gerar código de acesso' ?></button>
  </form>
</section>

<form method="post" action="juvenil.php?id=<?= $id ?>" onsubmit="return confirm('Excluir <?= e(addslashes($juvenil['nome'])) ?> do cadastro? A foto e as presenças também serão apagadas.');">
  <?= campoCsrf() ?>
  <input type="hidden" name="acao" value="excluir">
  <button type="submit" class="perigo">Excluir do cadastro</button>
</form>
<?php endif; ?>

<script>
// Editor do avatar: monta o código genero.pele.cabelo.corCabelo.olhos.roupa.corRoupa.acessorio.fundo
var AVATAR = <?= json_encode(['sorteio' => AVATAR_SORTEIO, 'olhos' => array_keys(AVATAR_OLHOS),
    'n' => ['pele' => count(AVATAR_PELES), 'corCabelo' => count(AVATAR_CORES_CABELO), 'corRoupa' => count(AVATAR_CORES_ROUPA), 'fundo' => count(AVATAR_FUNDOS)]]) ?>;
(function () {
  var form = document.getElementById('avatar').form;
  var partes = ['genero', 'pele', 'cabelo', 'corCabelo', 'olhos', 'roupa', 'corRoupa', 'acessorio', 'fundo'];
  function ler(campo) {
    var el = form.elements['av_' + campo];
    if (el.tagName === 'SELECT') return el.value;
    for (var i = 0; i < el.length; i++) if (el[i].checked) return el[i].value;
    return '';
  }
  function escrever(campo, valor) {
    var el = form.elements['av_' + campo];
    if (el.tagName === 'SELECT') { el.value = valor; return; }
    for (var i = 0; i < el.length; i++) el[i].checked = el[i].value === String(valor);
  }
  function atualizar() {
    var codigo = partes.map(ler).join('.');
    document.getElementById('avatar').value = codigo;
    document.getElementById('avatar-previa').src = '../avatar.php?a=' + encodeURIComponent(codigo);
    var g = ler('genero'), bts = document.querySelectorAll('#avatar-galeria button');
    for (var i = 0; i < bts.length; i++) bts[i].className = bts[i].getAttribute('data-avatar').charAt(0) === g ? '' : 'oculto';
  }
  function aplicar(codigo) {
    var v = codigo.split('.');
    for (var i = 0; i < partes.length; i++) escrever(partes[i], v[i]);
    atualizar();
  }
  function sorteio(lista) { return lista[Math.floor(Math.random() * lista.length)]; }
  function num(n) { return Math.floor(Math.random() * n); }
  document.getElementById('avatar-sortear').addEventListener('click', function () {
    var g = ler('genero'), r = AVATAR.sorteio[g];
    aplicar([g, num(AVATAR.n.pele), sorteio(r.cabelo), num(AVATAR.n.corCabelo), sorteio(AVATAR.olhos),
      sorteio(r.roupa), num(AVATAR.n.corRoupa), sorteio(r.acessorio), num(AVATAR.n.fundo)].join('.'));
  });
  document.getElementById('avatar-galeria').addEventListener('click', function (ev) {
    var b = ev.target;
    while (b && b.tagName !== 'BUTTON') b = b.parentNode;
    if (b && b.getAttribute('data-avatar')) aplicar(b.getAttribute('data-avatar'));
  });
  var campos = form.querySelectorAll('[name^="av_"]');
  for (var i = 0; i < campos.length; i++) campos[i].addEventListener('change', atualizar);
})();

// Mostra a foto escolhida antes de enviar (só onde o navegador permite).
(function () {
  var campo = document.getElementById('foto');
  if (!campo || !window.FileReader) return;
  campo.addEventListener('change', function () {
    var arq = campo.files && campo.files[0];
    if (!arq || !/^image\//.test(arq.type)) return;
    var leitor = new FileReader();
    leitor.onload = function () {
      var atual = document.getElementById('previa');
      var img = document.createElement('img');
      img.id = 'previa';
      img.className = 'avatar grande';
      img.alt = 'Foto escolhida';
      img.src = leitor.result;
      atual.parentNode.replaceChild(img, atual);
    };
    leitor.readAsDataURL(arq);
  });
})();
</script>
<?php rodape();
