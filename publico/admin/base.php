<?php
/* "Minha base": ficha da igreja do professor, só para consulta (quem edita é o administrador geral). */
require __DIR__ . '/../../app/bootstrap.php';

$usuario = exigirLogin('../entrar.php');
$igreja = dadosDaIgreja(igrejaAtual());
if (ehAdmin($usuario)) {
    redirecionar('igreja.php?id=' . (int) $igreja['id']);
}
$st = db()->prepare('SELECT classe, COUNT(*) AS total FROM juvenis WHERE igreja_id = ? AND ativo = 1 GROUP BY classe');
$st->execute([$igreja['id']]);
$porClasse = $st->fetchAll(PDO::FETCH_KEY_PAIR);
$logo = logoDaIgreja($igreja, '../');

cabecalho('Minha base', '../', $usuario);
?>
<h1>Minha base</h1>
<section class="painel">
  <div class="foto-atual">
    <?php if ($logo): ?><img class="logo-ficha" src="<?= e($logo) ?>" alt="Logo da base"><?php endif; ?>
    <div>
      <h2 style="margin:0"><?= e($igreja['base']) ?></h2>
      <p class="muted" style="margin:4px 0 0"><?= e($igreja['nome']) ?><?= $igreja['campo'] !== '' ? ' · ' . e($igreja['campo']) : '' ?></p>
    </div>
  </div>
  <dl class="ficha">
    <dt>Cidade</dt><dd><?= e(trim($igreja['cidade'] . ($igreja['uf'] !== '' ? '/' . $igreja['uf'] : ''))) ?: '—' ?></dd>
    <dt>Líder da base</dt><dd><?= e($igreja['responsavel']) ?: '—' ?></dd>
    <dt>Telefone</dt><dd><?= e($igreja['telefone']) ?: '—' ?></dd>
    <dt>E-mail</dt><dd><?= e($igreja['email']) ?: '—' ?></dd>
    <dt>Juvenis ativos por classe</dt>
    <dd><?php foreach (CLASSES as $c => $info): ?><?= e($info['nome']) ?>: <?= isset($porClasse[$c]) ? (int) $porClasse[$c] : 0 ?><br><?php endforeach; ?></dd>
  </dl>
  <p class="dica" style="margin-top:16px">Para corrigir algum dado da ficha, fale com o administrador da plataforma.</p>
</section>
<?php rodape();
