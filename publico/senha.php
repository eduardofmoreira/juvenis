<?php
/* "Minha senha": o professor (ou administrador) logado troca a própria senha. */
require __DIR__ . '/../app/bootstrap.php';

$usuario = usuarioLogado();
if (!$usuario) {
    redirecionar('entrar.php?volta=' . rawurlencode('senha.php'));
}

$erros = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $atual = isset($_POST['atual']) ? (string) $_POST['atual'] : '';
    $nova = isset($_POST['nova']) ? (string) $_POST['nova'] : '';
    $repete = isset($_POST['repete']) ? (string) $_POST['repete'] : '';
    if (!csrfValido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erros[] = 'A página ficou aberta tempo demais. Envie de novo.';
    } elseif (!conferirSenha($usuario['login'], $atual)) {
        $erros[] = 'A senha atual não confere.';
    } elseif (strlen($nova) < 8) {
        $erros[] = 'A senha nova precisa ter pelo menos 8 caracteres.';
    } elseif ($nova !== $repete) {
        $erros[] = 'A confirmação não é igual à senha nova.';
    } elseif ($nova === $atual) {
        $erros[] = 'A senha nova precisa ser diferente da atual.';
    } else {
        db()->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')
            ->execute([password_hash($nova, PASSWORD_DEFAULT), $usuario['id']]);
        // Os outros aparelhos com "manter conectado" precisam entrar de novo com a senha nova
        db()->prepare('DELETE FROM acessos_lembrados WHERE usuario_id = ?')->execute([$usuario['id']]);
        if (!empty($_COOKIE[COOKIE_LEMBRAR])) {
            criarCookieLembrar((int) $usuario['id']); // este aparelho continua conectado
        }
        avisar('Senha trocada. Use a senha nova da próxima vez que entrar.');
        redirecionar('admin/');
    }
}

cabecalho('Minha senha', '', $usuario);
?>
<div class="estreito" style="margin:24px auto">
  <h1>Minha senha</h1>
  <p class="muted">Usuário: <?= e($usuario['login']) ?></p>
  <?php mostrarErros($erros); ?>
  <form method="post" class="painel" action="senha.php" autocomplete="off">
    <?= campoCsrf() ?>
    <label for="atual">Senha atual</label>
    <input type="password" id="atual" name="atual" required autocomplete="current-password">
    <label for="nova">Senha nova</label>
    <input type="password" id="nova" name="nova" minlength="8" required autocomplete="new-password">
    <p class="dica">Pelo menos 8 caracteres.</p>
    <label for="repete">Repita a senha nova</label>
    <input type="password" id="repete" name="repete" minlength="8" required autocomplete="new-password">
    <div class="acoes"><button type="submit">Trocar senha</button></div>
  </form>
</div>
<?php rodape();
