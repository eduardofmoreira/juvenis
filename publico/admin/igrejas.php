<?php
/* Administrador geral: lista das igrejas (bases) e dos administradores. */
require __DIR__ . '/../../app/bootstrap.php';

$usuario = exigirAdmin('../entrar.php');

$igrejas = db()->query(
    'SELECT i.*,
            (SELECT COUNT(*) FROM juvenis j WHERE j.igreja_id = i.id AND j.ativo = 1 AND j.classe = \'pre\') AS pre,
            (SELECT COUNT(*) FROM juvenis j WHERE j.igreja_id = i.id AND j.ativo = 1 AND j.classe = \'adol\') AS adol,
            (SELECT COUNT(*) FROM usuarios u WHERE u.igreja_id = i.id) AS professores
       FROM igrejas i
      ORDER BY i.ativo DESC, i.campo, i.nome, i.base'
)->fetchAll();
$admins = db()->query("SELECT id, nome, login FROM usuarios WHERE papel = 'admin' ORDER BY nome")->fetchAll();
$atual = igrejaAtual();

cabecalho('Igrejas', '../', $usuario);
?>
<div class="barra">
  <h1>Igrejas</h1>
  <div><a class="btn alt" href="usuario.php">+ Novo login</a><a class="btn" href="igreja.php">+ Nova igreja</a></div>
</div>
<p class="muted">Cada igreja tem a sua turma, a sua chamada, o seu XP e o seu ranking. As lições são as mesmas para todas.
  Para trabalhar numa igreja (cadastrar os juvenis das duas classes, abrir a plataforma na TV), toque em “Entrar”.</p>

<section class="painel">
<?php if (!$igrejas): ?>
  <p>Nenhuma igreja cadastrada. <a href="igreja.php">Cadastre a primeira</a>.</p>
<?php else: ?>
  <ul class="lista">
  <?php foreach ($igrejas as $i): ?>
    <li class="<?= $i['ativo'] ? '' : 'inativo' ?>">
      <?php $logo = logoDaIgreja($i, '../'); if ($logo && $i['ativo']): ?>
        <img class="avatar" style="border-radius:12px;object-fit:contain" src="<?= e($logo) ?>" alt="">
      <?php else: ?>
        <span class="avatar" style="border-radius:12px"><?= e(iniciais($i['base'] !== '' ? $i['base'] : $i['nome'])) ?></span>
      <?php endif; ?>
      <div class="info">
        <div class="nome"><?= e(nomeDaIgreja($i)) ?>
          <?php if ($i['campo'] !== ''): ?><span class="selo"><?= e($i['campo']) ?></span><?php endif; ?>
          <?php if (!$i['ativo']): ?><span class="selo">Desativada</span><?php endif; ?>
          <?php if ((int) $i['id'] === $atual): ?><span class="selo niver">Em uso neste aparelho</span><?php endif; ?>
        </div>
        <div class="muted">
          <?= e(trim($i['cidade'] . ($i['uf'] !== '' ? '/' . $i['uf'] : ''))) ?: 'Sem cidade' ?>
          · <?= e(nomeDaClasse('pre')) ?>: <?= (int) $i['pre'] ?> · <?= e(nomeDaClasse('adol')) ?>: <?= (int) $i['adol'] ?>
          · <?= (int) $i['professores'] ?> professor<?= (int) $i['professores'] === 1 ? '' : 'es' ?>
          <?php if ($i['responsavel'] !== ''): ?> · Líder: <?= e($i['responsavel']) ?><?php endif; ?>
        </div>
      </div>
      <a class="btn alt pequeno" href="igreja.php?id=<?= (int) $i['id'] ?>">Ficha</a>
      <?php if ($i['ativo']): ?>
      <form method="post" action="../igreja.php" style="display:inline">
        <?= campoCsrf() ?>
        <input type="hidden" name="volta" value="<?= e(dirname($_SERVER['SCRIPT_NAME']) . '/') ?>">
        <button type="submit" class="pequeno" name="igreja" value="<?= (int) $i['id'] ?>">Entrar</button>
      </form>
      <?php endif; ?>
    </li>
  <?php endforeach; ?>
  </ul>
<?php endif; ?>
</section>

<h2>Administradores gerais</h2>
<p class="muted">Cadastram as igrejas e os logins e podem entrar em qualquer igreja.</p>
<section class="painel">
  <ul class="lista">
  <?php foreach ($admins as $a): ?>
    <li>
      <div class="info"><div class="nome"><?= e($a['nome']) ?></div><div class="muted">Usuário: <?= e($a['login']) ?></div></div>
      <a class="btn alt pequeno" href="usuario.php?id=<?= (int) $a['id'] ?>">Editar</a>
    </li>
  <?php endforeach; ?>
  </ul>
</section>
<?php rodape();
