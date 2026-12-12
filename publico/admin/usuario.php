<?php
/*
 * Administrador geral: cadastro de um professor da Escola Sabatina (ou de outro administrador):
 * nome, contato, igreja, classe, login e senha. Inativo não entra, mas o cadastro fica guardado.
 */
require __DIR__ . '/../../app/bootstrap.php';

$usuario = exigirAdmin('../entrar.php');

$id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;
$conta = ['id' => 0, 'nome' => '', 'login' => '', 'classe' => null, 'papel' => 'professor', 'telefone' => '',
          'email_contato' => '', 'ativo' => 1, 'igreja_id' => isset($_GET['igreja']) ? (int) $_GET['igreja'] : igrejaAtual()];
if ($id) {
    $st = db()->prepare('SELECT id, nome, login, classe, papel, igreja_id, telefone, email_contato, ativo FROM usuarios WHERE id = ?');
    $st->execute([$id]);
    $conta = $st->fetch();
    if (!$conta) {
        avisar('Esse professor não existe mais.', 'erro');
        redirecionar('professores.php');
    }
}
$eu = $id === (int) $usuario['id'];
$igrejas = db()->query('SELECT id, campo, nome, base FROM igrejas ORDER BY campo, nome, base')->fetchAll();
// Quem abriu pela ficha da igreja volta para ela; os outros voltam para a lista de professores
$de = isset($_REQUEST['de']) && $_REQUEST['de'] === 'igreja' ? 'igreja' : '';
$voltar = function () use (&$conta, $de) {
    return $de === 'igreja' && $conta['igreja_id'] ? 'igreja.php?id=' . (int) $conta['igreja_id'] : 'professores.php';
};

$erros = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = isset($_POST['acao']) ? $_POST['acao'] : '';
    if (!csrfValido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erros[] = 'A página ficou aberta tempo demais. Envie de novo.';
    } elseif ($acao === 'excluir' && $id) {
        if ($eu) {
            $erros[] = 'Você não pode excluir o próprio cadastro.';
        } else {
            db()->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$id]);
            avisar('O cadastro de ' . $conta['nome'] . ' foi excluído.');
            redirecionar($voltar());
        }
    } else {
        $texto = function ($campo, $max) {
            return mb_substr(trim(preg_replace('/\s+/u', ' ', isset($_POST[$campo]) ? (string) $_POST[$campo] : '')), 0, $max);
        };
        $conta['nome'] = $texto('nome', 100);
        $conta['telefone'] = $texto('telefone', 30);
        $conta['email_contato'] = mb_strtolower($texto('email_contato', 150));
        $conta['login'] = mb_strtolower(trim(isset($_POST['login']) ? (string) $_POST['login'] : ''));
        $senha = isset($_POST['senha']) ? (string) $_POST['senha'] : '';
        $gerar = !$id ? $senha === '' : !empty($_POST['gerar']);
        $conta['classe'] = classeValida(isset($_POST['classe']) ? $_POST['classe'] : null);
        $conta['papel'] = isset($_POST['papel']) && $_POST['papel'] === 'admin' ? 'admin' : 'professor';
        $eraAtivo = (int) $conta['ativo'];
        $conta['ativo'] = !empty($_POST['ativo']) ? 1 : 0;
        if ($eu) {
            $conta['papel'] = 'admin'; // não tira de si mesmo o acesso de administrador
            $conta['ativo'] = 1;
        }
        $conta['igreja_id'] = isset($_POST['igreja_id']) ? (int) $_POST['igreja_id'] : 0;

        if (mb_strlen($conta['nome']) < 2) {
            $erros[] = 'Digite o nome do professor.';
        }
        if ($conta['email_contato'] !== '' && !filter_var($conta['email_contato'], FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'O e-mail não parece certo. Confira ou deixe em branco.';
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
        if ($gerar) {
            $senha = gerarSenha();
        } elseif ($senha !== '' && strlen($senha) < 8) {
            $erros[] = 'A senha precisa ter pelo menos 8 caracteres (ou deixe em branco para o sistema criar uma).';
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
            $valores = [$conta['nome'], $conta['login'], $conta['classe'], $conta['papel'], $conta['igreja_id'],
                        $conta['telefone'], $conta['email_contato'], $conta['ativo']];
            if ($id) {
                $sql = 'UPDATE usuarios SET nome = ?, login = ?, classe = ?, papel = ?, igreja_id = ?, telefone = ?, email_contato = ?, ativo = ?';
                if ($senha !== '') {
                    $sql .= ', senha_hash = ?';
                    $valores[] = password_hash($senha, PASSWORD_DEFAULT);
                }
                $valores[] = $id;
                db()->prepare($sql . ' WHERE id = ?')->execute($valores);
                if ($senha !== '' || ($eraAtivo && !$conta['ativo'])) {
                    // Senha trocada ou professor desativado: desconecta os aparelhos com "manter conectado"
                    db()->prepare('DELETE FROM acessos_lembrados WHERE usuario_id = ?')->execute([$id]);
                }
            } else {
                $valores[] = password_hash($senha, PASSWORD_DEFAULT);
                db()->prepare('INSERT INTO usuarios (nome, login, classe, papel, igreja_id, telefone, email_contato, ativo, senha_hash)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute($valores);
            }
            if ($gerar) {
                avisar('Senha provisória de ' . $conta['nome'] . ': ' . $senha . ' (usuário "' . $conta['login']
                    . '"). Anote e passe para ele agora: ela não aparece de novo. No primeiro acesso, ele pode trocar em "Minha senha".');
            } elseif (!$id) {
                avisar($conta['nome'] . ' já pode entrar com o usuário "' . $conta['login'] . '" e a senha criada.');
            } else {
                avisar('O cadastro de ' . $conta['nome'] . ' foi atualizado.'
                    . (!$conta['ativo'] ? ' Ele está inativo e não consegue entrar.' : ''));
            }
            redirecionar($voltar());
        }
    }
}

$titulo = $id ? 'Editar professor' : 'Novo professor';
cabecalho($titulo, '../', $usuario);
?>
<p><a href="<?= e($voltar()) ?>">← Voltar</a></p>
<h1><?= e($titulo) ?></h1>
<?php mostrarErros($erros); ?>

<form method="post" class="painel" action="usuario.php<?= $id ? '?id=' . $id : '' ?>" autocomplete="off">
  <?= campoCsrf() ?>
  <?php if ($de): ?><input type="hidden" name="de" value="<?= e($de) ?>"><?php endif; ?>
  <h2>Dados do professor</h2>
  <label for="nome">Nome</label>
  <input type="text" id="nome" name="nome" value="<?= e($conta['nome']) ?>" maxlength="100" required>

  <div class="colunas">
    <div>
      <label for="telefone">Telefone (WhatsApp)</label>
      <input type="tel" id="telefone" name="telefone" value="<?= e($conta['telefone']) ?>" maxlength="30" placeholder="(41) 99999-9999">
    </div>
    <div>
      <label for="email_contato">E-mail</label>
      <input type="email" id="email_contato" name="email_contato" value="<?= e($conta['email_contato']) ?>" maxlength="150">
    </div>
  </div>

  <div class="colunas">
    <div>
      <label for="igreja_id">Igreja</label>
      <select id="igreja_id" name="igreja_id">
        <option value="0"><?= $conta['papel'] === 'admin' ? 'Nenhuma (escolhe em cada aparelho)' : 'Escolha a igreja' ?></option>
        <?php foreach ($igrejas as $i): ?>
          <option value="<?= (int) $i['id'] ?>"<?= (int) $i['id'] === (int) $conta['igreja_id'] ? ' selected' : '' ?>><?= e(nomeDaIgreja($i, true)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="classe">Classe</label>
      <select id="classe" name="classe">
        <option value="">As duas classes (escolhe em cada aparelho)</option>
        <?php foreach (CLASSES as $c => $info): ?>
          <option value="<?= e($c) ?>"<?= $c === $conta['classe'] ? ' selected' : '' ?>>Só <?= e($info['nome']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <p class="dica">O professor só vê a turma, a chamada e o ranking da sua igreja e da sua classe.</p>

  <h2 style="margin-top:24px">Acesso à plataforma</h2>
  <label for="login">Usuário (para entrar)</label>
  <input type="text" id="login" name="login" value="<?= e($conta['login']) ?>" maxlength="150" required autocapitalize="none" spellcheck="false">
  <p class="dica">Letras sem acento, números, ponto ou hífen. Ex.: maria.belavista</p>

  <label for="senha"><?= $id ? 'Senha nova (deixe em branco para manter a atual)' : 'Senha' ?></label>
  <input type="password" id="senha" name="senha" minlength="8" autocomplete="new-password">
  <?php if ($id): ?>
    <label class="check"><input type="checkbox" name="gerar" value="1"> Criar uma senha provisória nova (para quem esqueceu a senha)</label>
    <p class="dica">Trocar a senha desconecta os aparelhos que estavam com “manter conectado”.</p>
  <?php else: ?>
    <p class="dica">Deixe em branco para o sistema criar uma senha provisória, que aparece depois de salvar. O professor pode trocá-la em “Minha senha”.</p>
  <?php endif; ?>

  <?php if (!$eu): ?>
  <label class="check"><input type="checkbox" name="ativo" value="1"<?= (int) $conta['ativo'] ? ' checked' : '' ?>> Ativo (desmarque quando o professor deixar a classe: ele não entra mais, mas o cadastro fica guardado)</label>
  <label class="check"><input type="checkbox" name="papel" value="admin"<?= $conta['papel'] === 'admin' ? ' checked' : '' ?>> Administrador geral (cadastra igrejas e professores e entra em qualquer igreja)</label>
  <?php else: ?>
  <input type="hidden" name="papel" value="admin">
  <input type="hidden" name="ativo" value="1">
  <?php endif; ?>

  <div class="acoes"><button type="submit"><?= $id ? 'Salvar' : 'Cadastrar professor' ?></button></div>
</form>

<?php if ($id && !$eu): ?>
<form method="post" class="painel" action="usuario.php?id=<?= $id ?>" onsubmit="return confirm('Excluir o cadastro de <?= e(addslashes($conta['nome'])) ?>?')">
  <?= campoCsrf() ?>
  <?php if ($de): ?><input type="hidden" name="de" value="<?= e($de) ?>"><?php endif; ?>
  <input type="hidden" name="acao" value="excluir">
  <p class="muted">Para só tirar o acesso, prefira desmarcar “Ativo”.</p>
  <button type="submit" class="perigo">Excluir este professor</button>
</form>
<?php endif; ?>
<?php rodape();
