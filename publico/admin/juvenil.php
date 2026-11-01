<?php
/* Área administrativa: cadastrar, editar e excluir um juvenil (nome, nascimento e foto). */
require __DIR__ . '/../../app/bootstrap.php';

$usuario = exigirLogin('../entrar.php');

$id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;
$juvenil = ['id' => 0, 'nome' => '', 'data_nascimento' => '', 'foto' => null, 'ativo' => 1];
if ($id) {
    $st = db()->prepare('SELECT id, nome, data_nascimento, foto, ativo FROM juvenis WHERE id = ?');
    $st->execute([$id]);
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
        db()->prepare('DELETE FROM juvenis WHERE id = ?')->execute([$id]);
        apagarFoto($juvenil['foto']);
        avisar($juvenil['nome'] . ' foi excluído do cadastro.');
        redirecionar('./');
    } else {
        $juvenil['nome'] = limparNome(isset($_POST['nome']) ? $_POST['nome'] : '');
        $juvenil['ativo'] = !empty($_POST['ativo']) ? 1 : 0;
        $nascimentoDigitado = isset($_POST['data_nascimento']) ? trim($_POST['data_nascimento']) : '';
        $juvenil['data_nascimento'] = $nascimentoDigitado;

        if (mb_strlen($juvenil['nome']) < 2) {
            $erros[] = 'Digite o nome do juvenil.';
        } else {
            $st = db()->prepare('SELECT id FROM juvenis WHERE nome = ? AND id <> ?');
            $st->execute([$juvenil['nome'], $id]);
            if ($st->fetchColumn()) {
                $erros[] = 'Já existe um juvenil com esse nome. Acrescente o sobrenome para diferenciar.';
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
                db()->prepare('UPDATE juvenis SET nome = ?, data_nascimento = ?, foto = ?, ativo = ? WHERE id = ?')
                    ->execute([$juvenil['nome'], $nascimento, $foto, $juvenil['ativo'], $id]);
            } else {
                db()->prepare('INSERT INTO juvenis (nome, data_nascimento, foto, ativo) VALUES (?, ?, ?, ?)')
                    ->execute([$juvenil['nome'], $nascimento, $foto, $juvenil['ativo']]);
            }
            if ($fotoAntiga && $fotoAntiga !== $foto) {
                apagarFoto($fotoAntiga);
            }
            avisar($juvenil['nome'] . ($id ? ' foi atualizado.' : ' foi cadastrado.'));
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

$titulo = $id ? 'Editar juvenil' : 'Cadastrar juvenil';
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

  <label class="check"><input type="checkbox" name="ativo" value="1" <?= $juvenil['ativo'] ? 'checked' : '' ?>> Ativo na turma</label>
  <p class="dica">Desmarque quando o juvenil sair da classe: ele some da chamada, mas o cadastro continua guardado.</p>

  <div class="acoes">
    <button type="submit"><?= $id ? 'Salvar alterações' : 'Cadastrar' ?></button>
    <a class="btn alt" href="./">Cancelar</a>
  </div>
</form>

<?php if ($id): ?>
<form method="post" action="juvenil.php?id=<?= $id ?>" onsubmit="return confirm('Excluir <?= e(addslashes($juvenil['nome'])) ?> do cadastro? A foto e as presenças também serão apagadas.');">
  <?= campoCsrf() ?>
  <input type="hidden" name="acao" value="excluir">
  <button type="submit" class="perigo">Excluir juvenil</button>
</form>
<?php endif; ?>

<script>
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
