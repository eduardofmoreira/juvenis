<?php
/*
 * Escolha da classe (Pré-adolescentes ou Adolescentes) para o professor das duas.
 * A escolha fica guardada neste aparelho: a TV de cada sala abre sempre na sua classe.
 */
require __DIR__ . '/../app/bootstrap.php';

$volta = voltaSegura(isset($_REQUEST['volta']) ? $_REQUEST['volta'] : '', './');
$usuario = usuarioLogado();
if (!$usuario) {
    redirecionar('entrar.php?volta=' . rawurlencode($volta));
}
if (!podeTrocarClasse($usuario)) {
    redirecionar($volta); // professor de uma classe só
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
    if (escolherClasse(isset($_POST['classe']) ? $_POST['classe'] : '')) {
        // Depois de trocar, volta para o começo: um cadastro aberto era da outra classe
        redirecionar(strpos($volta, 'juvenil.php') !== false ? './' : $volta);
    }
}

$atual = classeAtual();
cabecalho('Escolher a classe', '', $usuario, [['sair.php', 'Sair (' . $usuario['nome'] . ')']]);
?>
<div class="estreito" style="margin:24px auto">
  <h1>Qual é a classe?</h1>
  <p class="muted">A escolha fica guardada neste aparelho. Na TV da sala, escolha a classe daquela sala.</p>
  <form method="post" class="painel" action="classe.php">
    <?= campoCsrf() ?>
    <input type="hidden" name="volta" value="<?= e($volta) ?>">
    <div class="acoes">
      <?php foreach (CLASSES as $c => $info): ?>
        <button type="submit" name="classe" value="<?= e($c) ?>"<?= $c === $atual ? '' : ' class="alt"' ?>><?= e($info['nome']) ?><?= $c === $atual ? ' (atual)' : '' ?></button>
      <?php endforeach; ?>
    </div>
  </form>
</div>
<?php rodape();
