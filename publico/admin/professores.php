<?php
/* Administrador geral: lista dos professores da Escola Sabatina (todas as igrejas ou uma só). */
require __DIR__ . '/../../app/bootstrap.php';

$usuario = exigirAdmin('../entrar.php');

$igrejas = db()->query('SELECT id, campo, nome, base FROM igrejas ORDER BY campo, nome, base')->fetchAll();
$filtro = isset($_GET['igreja']) ? (int) $_GET['igreja'] : 0;
$sql = 'SELECT u.id, u.nome, u.login, u.classe, u.papel, u.telefone, u.email_contato, u.ativo, u.igreja_id,
               i.campo, i.nome AS igreja_nome, i.base
          FROM usuarios u LEFT JOIN igrejas i ON i.id = u.igreja_id';
$valores = [];
if ($filtro) {
    $sql .= ' WHERE u.igreja_id = ?';
    $valores[] = $filtro;
}
$st = db()->prepare($sql . ' ORDER BY u.ativo DESC, i.nome, u.nome');
$st->execute($valores);
$professores = $st->fetchAll();

cabecalho('Professores', '../', $usuario);
?>
<div class="barra">
  <h1>Professores</h1>
  <a class="btn" href="usuario.php<?= $filtro ? '?igreja=' . $filtro : '' ?>">+ Novo professor</a>
</div>
<p class="muted">Cada professor entra na plataforma com o seu usuário e senha e vê só a turma da sua igreja e da sua classe.</p>

<?php if (count($igrejas) > 1): ?>
<form method="get" class="painel" action="professores.php">
  <label for="igreja">Igreja</label>
  <select id="igreja" name="igreja" onchange="this.form.submit()">
    <option value="0">Todas as igrejas</option>
    <?php foreach ($igrejas as $i): ?>
      <option value="<?= (int) $i['id'] ?>"<?= (int) $i['id'] === $filtro ? ' selected' : '' ?>><?= e(nomeDaIgreja($i, true)) ?></option>
    <?php endforeach; ?>
  </select>
  <noscript><button type="submit" class="pequeno">Filtrar</button></noscript>
</form>
<?php endif; ?>

<section class="painel">
  <?php if (!$professores): ?>
    <p>Nenhum professor cadastrado<?= $filtro ? ' nesta igreja' : '' ?>. <a href="usuario.php<?= $filtro ? '?igreja=' . $filtro : '' ?>">Cadastre o primeiro</a>.</p>
  <?php else: ?>
  <ul class="lista">
    <?php foreach ($professores as $p):
        $igreja = $p['igreja_id'] ? nomeDaIgreja(['campo' => $p['campo'], 'nome' => $p['igreja_nome'], 'base' => $p['base']], true) : 'Todas as igrejas';
        $contato = array_filter([$p['telefone'], $p['email_contato']]); ?>
    <li>
      <div class="info">
        <div class="nome"><?= e($p['nome']) ?>
          <?php if ($p['papel'] === 'admin'): ?><span class="selo niver">Admin</span><?php endif; ?>
          <?php if (!(int) $p['ativo']): ?><span class="selo">Inativo</span><?php endif; ?>
        </div>
        <div class="muted"><?= e($igreja) ?> · <?= e($p['classe'] ? nomeDaClasse($p['classe']) : 'As duas classes') ?> · Usuário: <?= e($p['login']) ?></div>
        <?php if ($contato): ?><div class="muted"><?= e(implode(' · ', $contato)) ?></div><?php endif; ?>
      </div>
      <a class="btn alt pequeno" href="usuario.php?id=<?= (int) $p['id'] ?>">Editar</a>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>
<?php rodape();
