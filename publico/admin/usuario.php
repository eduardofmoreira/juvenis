<?php
/* Administrador geral: criar, editar ou excluir o login de um professor (ou de outro administrador). */
require __DIR__ . '/../../app/bootstrap.php';

$usuario = exigirAdmin('../entrar.php');

$id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;
$conta = ['id' => 0, 'nome' => '', 'login' => '', 'classe' => null, 'papel' => 'professor',
          'igreja_id' => isset($_GET['igreja']) ? (int) $_GET['igreja'] : 0];
if ($id) {
    $st = db()->prepare('SELECT id, nome, login, classe, papel, igreja_id FROM usuarios WHERE id = ?');
    $st->execute([$id]);
    $conta = $st->fetch();
    if (!$conta) {
        avisar('Esse login não existe mais.', 'erro');
        redirecionar('igrejas.php');
    }
}
$eu = $id === (int) $usuario['id'];
$igrejas = db()->query('SELECT id, campo, nome, base FROM igrejas ORDER BY campo, nome, base')->fetchAll();
$voltar = $conta['igreja_id'] ? 'igreja.php?id=' . (int) $conta['igreja_id'] : 'igrejas.php';

$erros = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = isset($_POST['acao']) ? $_POST['acao'] : '';
    if (!csrfValido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erros[] = 'A página ficou aberta tempo demais. Envie de novo.';
    } elseif ($acao === 'excluir' && $id) {
        if ($eu) {
            $erros[] = 'Você não pode excluir o próprio login.';
        } else {
            db()->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$id]);
            avisar('O login de ' . $conta['nome'] . ' foi excluído.');
            redirecionar($voltar);
        }
    } else {
        $conta['nome'] = mb_substr(trim(preg_replace('/\s+/u', ' ', isset($_POST['nome']) ? (string) $_POST['nome'] : '')), 0, 100);
        $conta['login'] = mb_strtolower(trim(isset($_POST['login']) ? (string) $_POST['login'] : ''));
        $senha = isset($_POST['senha']) ? (string) $_POST['senha'] : '';
        $conta['classe'] = classeValida(isset($_POST['classe']) ? $_POST['classe'] : null);
        $conta['papel'] = isset($_POST['papel']) && $_POST['papel'] === 'admin' ? 'admin' : 'professor';
        if ($eu) {
            $conta['papel'] = 'admin'; // não tira de si mesmo o acesso de administrador
        }
        $conta['igreja_id'] = isset($_POST['igreja_id']) ? (int) $_POST['igreja_id'] : 0;

        if (mb_strlen($conta['nome']) < 2) {
            $erros[] = 'Digite o nome da pessoa.';
        }
        if (!preg_match('/^[a-z0-9._@-]{3,150}$/', $conta['login'])) {
            $erros[] = 'O usuário precisa ter de 3 a 150 letras sem acento, números, ponto, hífen ou @.';
        } else {
            $st = db()->prepare('SELECT id FROM usuarios WHERE login = ? AND id <> ?');
            $st->execute([$conta['login'], $id]);
            if ($st->fetchColumn()) {
                $erros[] = 'Esse usuário já está em uso. Escolha outro.';
            }
        }
        if ((!$id || $senha !== '') && strlen($senha) < 8) {
            $erros[] = $id ? 'A senha nova precisa ter pelo menos 8 caracteres.' : 'Crie uma senha com pelo menos 8 caracteres.';
        }
        $temIgreja = false;
        foreach ($igrejas as $i) {
            $temIgreja = $temIgreja || (int) $i['id'] === $conta['igreja_id'];
        }
        if (!$temIgreja) {
            if ($conta['papel'] === 'admin') {
                $conta['igreja_id'] = null; // administrador sem igreja escolhe uma em cada aparelho
            } else {
                $erros[] = 'Escolha a igreja do professor.';
            }
        }

        if (!$erros) {
            $valores = [$conta['nome'], $conta['login'], $conta['classe'], $conta['papel'], $conta['igreja_id']];
            if ($id) {
                $sql = 'UPDATE usuarios SET nome = ?, login = ?, classe = ?, papel = ?, igreja_id = ?';
                if ($senha !== '') {
                    $sql .= ', senha_hash = ?';
                    $valores[] = password_hash($senha, PASSWORD_DEFAULT);
                }
                $valores[] = $id;
                db()->prepare($sql . ' WHERE id = ?')->execute($valores);
                if ($senha !== '') {
                    // Senha trocada: desconecta os aparelhos com "manter conectado"
                    db()->prepare('DELETE FROM acessos_lembrados WHERE usuario_id = ?')->execute([$id]);
                }
                if ($eu) {
                    guardarNaSessao(usuarioPeloId($id));
                }
            } else {
                $valores[] = password_hash($senha, PASSWORD_DEFAULT);
                db()->prepare('INSERT INTO usuarios (nome, login, classe, papel, igreja_id, senha_hash) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute($valores);
            }
            avisar($id ? 'O login de ' . $conta['nome'] . ' foi atualizado.'
                : $conta['nome'] . ' já pode entrar com o usuário "' . $conta['login'] . '" e a senha criada.');
            redirecionar($conta['igreja_id'] ? 'igreja.php?id=' . (int) $conta['igreja_id'] : 'igrejas.php');
        }
    }
}

$titulo = $id ? 'Editar login' : 'Novo login';
cabecalho($titulo, '../', $usuario);
?>
<p><a href="<?= e($voltar) ?>">← Voltar</a></p>
<h1><?= e($titulo) ?></h1>
<?php mostrarErros($erros); ?>

<form method="post" class="painel" action="usuario.php<?= $id ? '?id=' . $id : '' ?>" autocomplete="off">
  <?= campoCsrf() ?>
  <label for="nome">Nome da pessoa</label>
  <input type="text" id="nome" name="nome" value="<?= e($conta['nome']) ?>" maxlength="100" required>

  <label for="login">Usuário (para entrar)</label>
  <input type="text" id="login" name="login" value="<?= e($conta['login']) ?>" maxlength="150" required autocapitalize="none" spellcheck="false">
  <p class="dica">Letras sem acento, números, ponto ou hífen. Ex.: maria.central</p>

  <label for="senha"><?= $id ? 'Senha nova (deixe em branco para manter)' : 'Senha' ?></label>
  <input type="password" id="senha" name="senha" minlength="8" autocomplete="new-password"<?= $id ? '' : ' required' ?>>
  <?php if ($id): ?><p class="dica">Trocar a senha desconecta os aparelhos que estavam com “manter conectado”.</p><?php endif; ?>

  <label for="igreja_id">Igreja</label>
  <select id="igreja_id" name="igreja_id">
    <option value="0"><?= $conta['papel'] === 'admin' ? 'Nenhuma (escolhe em cada aparelho)' : 'Escolha a igreja' ?></option>
    <?php foreach ($igrejas as $i): ?>
      <option value="<?= (int) $i['id'] ?>"<?= (int) $i['id'] === (int) $conta['igreja_id'] ? ' selected' : '' ?>><?= e(nomeDaIgreja($i, true)) ?></option>
    <?php endforeach; ?>
  </select>

  <label for="classe">Classe</label>
  <select id="classe" name="classe">
    <option value="">As duas classes (escolhe em cada aparelho)</option>
    <?php foreach (CLASSES as $c => $info): ?>
      <option value="<?= e($c) ?>"<?= $c === $conta['classe'] ? ' selected' : '' ?>>Só <?= e($info['nome']) ?></option>
    <?php endforeach; ?>
  </select>

  <?php if (!$eu): ?>
  <label class="check"><input type="checkbox" name="papel" value="admin"<?= $conta['papel'] === 'admin' ? ' checked' : '' ?>> Administrador geral (cadastra igrejas e logins e entra em qualquer igreja)</label>
  <?php else: ?>
  <input type="hidden" name="papel" value="admin">
  <?php endif; ?>

  <div class="acoes"><button type="submit"><?= $id ? 'Salvar' : 'Criar login' ?></button></div>
</form>

<?php if ($id && !$eu): ?>
<form method="post" class="painel" action="usuario.php?id=<?= $id ?>" onsubmit="return confirm('Excluir o login de <?= e(addslashes($conta['nome'])) ?>?')">
  <?= campoCsrf() ?>
  <input type="hidden" name="acao" value="excluir">
  <button type="submit" class="perigo">Excluir este login</button>
</form>
<?php endif; ?>
<?php rodape();
