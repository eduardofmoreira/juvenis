<?php
/*
 * Escolha da igreja para o administrador geral (o professor fica sempre na sua).
 * A escolha fica guardada neste aparelho, como a da classe.
 */
require __DIR__ . '/../app/bootstrap.php';

$volta = voltaSegura(isset($_REQUEST['volta']) ? $_REQUEST['volta'] : '', './');
$usuario = usuarioLogado();
if (!$usuario) {
    redirecionar('entrar.php?volta=' . rawurlencode($volta));
}
if (!ehAdmin($usuario)) {
    redirecionar($volta); // o professor não troca de igreja
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
    if (escolherIgreja(isset($_POST['igreja']) ? $_POST['igreja'] : 0)) {
        // A ficha da igreja abre a Turma de uma das duas classes: guarda também a classe
        if (isset($_POST['classe']) && podeTrocarClasse($usuario)) {
            escolherClasse($_POST['classe']);
        }
        // Um cadastro aberto era da outra igreja: volta para o começo
        redirecionar(strpos($volta, 'juvenil.php') !== false || strpos($volta, 'admin/igreja') !== false ? './' : $volta);
    }
    avisar('Essa igreja não existe mais ou está desativada.', 'erro');
}

$igrejas = db()->query('SELECT id, campo, nome, base, cidade, uf FROM igrejas WHERE ativo = 1 ORDER BY campo, nome, base')->fetchAll();
$atual = igrejaAtual();
cabecalho('Escolher a igreja', '', $usuario, [['admin/igrejas.php', 'Igrejas'], ['sair.php', 'Sair (' . $usuario['nome'] . ')']]);
?>
<div class="estreito" style="margin:24px auto">
  <h1>Qual é a igreja?</h1>
  <p class="muted">A escolha fica guardada neste aparelho. A turma, a chamada e o ranking passam a ser os dessa igreja.</p>
  <?php if (!$igrejas): ?>
    <p class="painel">Nenhuma igreja ativa. <a href="admin/igreja.php">Cadastre a primeira</a>.</p>
  <?php else: ?>
  <form method="post" class="painel" action="igreja.php">
    <?= campoCsrf() ?>
    <input type="hidden" name="volta" value="<?= e($volta) ?>">
    <?php foreach ($igrejas as $i): ?>
      <button type="submit" name="igreja" value="<?= (int) $i['id'] ?>" style="display:block;width:100%;text-align:left"<?= (int) $i['id'] === $atual ? '' : ' class="alt"' ?>>
        <?= e(nomeDaIgreja($i)) ?><?= (int) $i['id'] === $atual ? ' (atual)' : '' ?>
        <small style="display:block;font-weight:400;opacity:.8"><?= e(trim($i['campo'] . ' · ' . $i['cidade'] . ($i['uf'] !== '' ? '/' . $i['uf'] : ''), ' ·')) ?></small>
      </button>
    <?php endforeach; ?>
  </form>
  <?php endif; ?>
</div>
<?php rodape();
