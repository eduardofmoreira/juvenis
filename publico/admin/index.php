<?php
/* Área administrativa: lista dos juvenis cadastrados. */
require __DIR__ . '/../../app/bootstrap.php';

$usuario = exigirLogin('../entrar.php');

$juvenis = db()->query('SELECT id, nome, data_nascimento, foto, avatar, mostrar, equipados, ativo FROM juvenis ORDER BY ativo DESC, nome')->fetchAll();
$ativos = 0;
foreach ($juvenis as $j) {
    $ativos += (int) $j['ativo'];
}
$mesAtual = date('m');
$resumos = xpResumoTodos();

cabecalho('Juvenis', '../', $usuario);
?>
<div class="barra">
  <h1>Juvenis</h1>
  <div><a class="btn alt" href="pontos.php">Pontos do sábado</a><a class="btn" href="juvenil.php">+ Cadastrar juvenil</a></div>
</div>
<p class="muted"><?= $ativos ?> ativo<?= $ativos === 1 ? '' : 's' ?> na turma. Os ativos aparecem na chamada da plataforma, no sorteio e no jogo.</p>

<section class="painel">
<?php if (!$juvenis): ?>
  <p>Nenhum juvenil cadastrado ainda. <a href="juvenil.php">Cadastre o primeiro</a>.</p>
<?php else: ?>
  <ul class="lista">
  <?php foreach ($juvenis as $j):
      $idade = idade($j['data_nascimento']);
      $niver = $j['data_nascimento'] && substr($j['data_nascimento'], 5, 2) === $mesAtual;
  ?>
    <li class="<?= $j['ativo'] ? '' : 'inativo' ?>">
      <?php $imagem = imagemDoJuvenil($j, '../'); if ($imagem): ?>
        <img class="avatar" src="<?= e($imagem) ?>" alt="">
      <?php else: ?>
        <span class="avatar"><?= e(iniciais($j['nome'])) ?></span>
      <?php endif; ?>
      <div class="info">
        <div class="nome"><?= e($j['nome']) ?>
          <?php if (!$j['ativo']): ?><span class="selo">Inativo</span><?php endif; ?>
          <?php if ($niver && $j['ativo']): ?><span class="selo niver">Aniversário este mês</span><?php endif; ?>
        </div>
        <div class="muted">
          <?php if ($j['data_nascimento']): ?>
            <?= e(date('d/m/Y', strtotime($j['data_nascimento']))) ?> · <?= (int) $idade ?> anos
          <?php else: ?>
            Sem data de nascimento
          <?php endif; ?>
          <?php $x = $resumos[(int) $j['id']]; ?>
          · Nível <?= $x['nivel'] ?> · <?= $x['xp'] ?> XP · <?= $x['talentos'] ?> talentos
        </div>
      </div>
      <a class="btn alt pequeno" href="juvenil.php?id=<?= (int) $j['id'] ?>">Editar</a>
    </li>
  <?php endforeach; ?>
  </ul>
<?php endif; ?>
</section>
<?php rodape();
