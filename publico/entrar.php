<?php
/*
 * Login dos professores e do administrador (vale para a plataforma e para o painel).
 * A senha é pedida a cada entrada: a sessão acaba ao fechar o navegador ou depois
 * de MINUTOS_INATIVO sem uso. ?painel=1 (ou admin/entrar.php) abre o login do painel.
 */
require __DIR__ . '/../app/bootstrap.php';

$voltaPedida = voltaSegura(isset($_REQUEST['volta']) ? $_REQUEST['volta'] : '', '');
$painel = !empty($_REQUEST['painel']) || strpos($voltaPedida, '/admin/') !== false;
$volta = $voltaPedida !== '' ? $voltaPedida : ($painel ? 'admin/' : './');
if (usuarioLogado()) {
    redirecionar($volta);
}

$erro = null;
$login = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // "email" era o nome do campo até 01/11/2026: aceita uma página de login antiga ainda aberta
    $login = isset($_POST['login']) ? trim($_POST['login']) : (isset($_POST['email']) ? trim($_POST['email']) : '');
    $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
    if (!csrfValido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erro = 'A página ficou aberta tempo demais. Tente de novo.';
    } else {
        $usuario = conferirSenha($login, $senha);
        if ($usuario) {
            entrarComo($usuario);
            // Sem endereço de volta, o botão escolhido diz para onde ir
            if ($voltaPedida === '' && isset($_POST['destino'])) {
                $volta = $_POST['destino'] === 'painel' ? 'admin/' : './';
            }
            redirecionar($volta);
        }
        sleep(1); // atrasa tentativas de adivinhar a senha
        $erro = 'Usuário ou senha incorretos.';
    }
}

cabecalho($painel ? 'Painel de administração' : 'Entrar');
?>
<div class="estreito" style="margin:24px auto">
  <p class="eyebrow"><?= $painel ? 'Acesso restrito' : 'Escola Sabatina' ?></p>
  <h1><?= $painel ? 'Painel de administração' : 'Entrar' ?></h1>
  <p class="muted"><?= $painel
      ? 'Turma, pontos do sábado, links do avatar, igrejas e professores. Entre com o seu usuário e a sua senha.'
      : 'Plataforma da Escola Sabatina dos Pré-adolescentes e dos Adolescentes.' ?></p>
  <?php if ($erro): ?><div class="aviso erro"><?= e($erro) ?></div><?php endif; ?>
  <form method="post" class="painel" action="entrar.php">
    <?= campoCsrf() ?>
    <input type="hidden" name="volta" value="<?= e($voltaPedida) ?>">
    <?php if ($painel): ?><input type="hidden" name="painel" value="1"><?php endif; ?>
    <label for="login">Usuário</label>
    <input type="text" id="login" name="login" value="<?= e($login) ?>" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false">
    <label for="senha">Senha</label>
    <input type="password" id="senha" name="senha" required autocomplete="current-password">
    <div class="acoes">
    <?php if ($voltaPedida !== '' || $painel): ?>
      <button type="submit"><?= $painel ? 'Entrar no painel' : 'Entrar' ?></button>
    <?php else: ?>
      <button type="submit" name="destino" value="plataforma">Entrar</button>
      <button type="submit" name="destino" value="painel" class="alt">Ir para o painel</button>
    <?php endif; ?>
    </div>
    <p class="dica">A senha é pedida a cada entrada. Ao terminar, toque em "Sair" ou feche o navegador.</p>
  </form>
  <p class="muted"><?= $painel
      ? '<a href="entrar.php">Entrar na plataforma da aula</a>'
      : '<a href="entrar.php?painel=1">Painel de administração</a> · <a href="eu/">Sou juvenil (Passaporte do Céu)</a>' ?></p>
</div>
<?php rodape();
