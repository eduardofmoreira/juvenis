<?php
/* Login dos professores (vale para a plataforma e para a área administrativa). */
require __DIR__ . '/../app/bootstrap.php';

$volta = voltaSegura(isset($_REQUEST['volta']) ? $_REQUEST['volta'] : '', './');
if (usuarioLogado()) {
    redirecionar($volta);
}

$erro = null;
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
    if (!csrfValido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erro = 'A página ficou aberta tempo demais. Tente de novo.';
    } else {
        $usuario = conferirSenha($email, $senha);
        if ($usuario) {
            entrarComo($usuario, !empty($_POST['lembrar']));
            redirecionar($volta);
        }
        sleep(1); // atrasa tentativas de adivinhar a senha
        $erro = 'E-mail ou senha incorretos.';
    }
}

cabecalho('Entrar');
?>
<div class="estreito" style="margin:24px auto">
  <h1>Entrar</h1>
  <p class="muted">Plataforma da Escola Sabatina dos Juvenis.</p>
  <?php if ($erro): ?><div class="aviso erro"><?= e($erro) ?></div><?php endif; ?>
  <form method="post" class="painel" action="entrar.php">
    <?= campoCsrf() ?>
    <input type="hidden" name="volta" value="<?= e($volta) ?>">
    <label for="email">E-mail</label>
    <input type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="username">
    <label for="senha">Senha</label>
    <input type="password" id="senha" name="senha" required autocomplete="current-password">
    <label class="check"><input type="checkbox" name="lembrar" value="1" checked> Manter conectado neste aparelho</label>
    <p class="dica">Deixe marcado na TV da sala. Desmarque em computadores de outras pessoas.</p>
    <div class="acoes"><button type="submit">Entrar</button></div>
  </form>
</div>
<?php rodape();
