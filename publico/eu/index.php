<?php
/* Painel do juvenil: avatar, nível, talentos, meta da turma, ranking, armadura e selos. */
require __DIR__ . '/../../app/bootstrap.php';

$eu = exigirJuvenil('entrar.php');

$st = db()->prepare('SELECT id, nome, avatar, equipados, foto, mostrar FROM juvenis WHERE id = ?');
$st->execute([$eu['id']]);
$j = $st->fetch();
$resumos = xpResumoTodos();
$x = $resumos[$eu['id']];
$meta = xpMeta($resumos);
$ranking = xpRanking($resumos);
$minhaPosicao = 0;
foreach ($ranking as $i => $r) {
    if ($r['id'] === $eu['id']) {
        $minhaPosicao = $i + 1;
    }
}
$imagem = imagemDoJuvenil($j, '../', true);
$primeiroNome = explode(' ', $eu['nome'])[0];
$semana = licaoDaSemana(hoje());
$estudouHoje = $semana && in_array(hoje(), diasEstudados($eu['id'], hoje(), hoje()), true);

cabecalho('Meu painel', '../', null, menuJuvenil(), true);
?>
<section class="painel cartao-eu">
  <p class="pass-topo eyebrow"><span>Passaporte do Céu</span><span>Filipenses 3:20</span></p>
  <div class="meu-avatar">
  <?php if ($imagem): ?>
    <img class="avatar grande" src="<?= e($imagem) ?>" alt="Seu avatar">
  <?php else: ?>
    <span class="avatar grande"><?= e(iniciais($eu['nome'])) ?></span>
  <?php endif; ?>
  <a class="btn alt pequeno mudar-avatar" href="avatar.php">Mudar avatar</a>
  </div>
  <div class="info">
    <h1>Olá, <?= e($primeiroNome) ?>!</h1>
    <p class="nivel">Nível <?= $x['nivel'] ?> · <?= e($x['nivel_nome']) ?></p>
    <?php if ($x['nivel_ate'] !== null): ?>
      <?= barraXp($x['xp'] - $x['nivel_de'], $x['nivel_ate'] - $x['nivel_de']) ?>
      <p class="muted"><?= $x['xp'] ?> XP · faltam <?= $x['nivel_ate'] - $x['xp'] ?> para o nível <?= $x['nivel'] + 1 ?> (<?= e(XP_NIVEIS[$x['nivel']][1]) ?>)</p>
    <?php else: ?>
      <?= barraXp(1, 1) ?>
      <p class="muted"><?= $x['xp'] ?> XP · nível máximo. Que exemplo!</p>
    <?php endif; ?>
  </div>
  <div class="talentos">
    <strong><?= $x['talentos'] ?></strong>
    <span>talentos</span>
    <a class="btn" href="loja.php">Ir à loja</a>
  </div>
  <p class="mrz" aria-hidden="true"><?= e(linhaPassaporte($eu['nome'], $x['nivel'], $x['xp'])) ?></p>
</section>

<?php if ($semana): ?>
<section class="painel hoje-estudo">
  <p class="eyebrow">Lição <?= (int) $semana['licao']['n'] ?> · <?= e($semana['licao']['title']) ?></p>
  <?php if ($semana['dia'] !== null && isset($semana['licao']['days'][$semana['dia']])): ?>
    <h2><?= $estudouHoje ? 'Estudo de hoje feito!' : 'Seu estudo de hoje' ?></h2>
    <p class="muted"><?= e($semana['licao']['days'][$semana['dia']]['d']) ?>: <?= e(mb_strimwidth($semana['licao']['days'][$semana['dia']]['t'], 0, 110, '…')) ?></p>
  <?php else: ?>
    <h2>Lição da semana</h2>
  <?php endif; ?>
  <a class="btn" href="licao.php"><?= $estudouHoje ? 'Ver a lição' : 'Estudar agora' ?></a>
</section>
<?php endif; ?>

<section class="painel">
  <h2>Meta da turma em <?= e(xpNomeMes($meta['mes'])) ?></h2>
  <?= barraXp($meta['atual'], $meta['alvo']) ?>
  <p><strong><?= $meta['atual'] ?> de <?= $meta['alvo'] ?> XP</strong>
    <?= $meta['atual'] >= $meta['alvo'] ? ' · A turma bateu a meta!' : ' · faltam ' . ($meta['alvo'] - $meta['atual']) ?>
    <?= $meta['premio'] !== '' ? '<br>Prêmio: ' . e($meta['premio']) : '' ?></p>
  <p class="dica">Todo XP que você ganha também ajuda a turma inteira.</p>
</section>

<section class="painel">
  <h2>Ranking do trimestre</h2>
  <p class="muted">Você está em <?= $minhaPosicao ?>º lugar, com <?= $x['xp_trimestre'] ?> XP neste trimestre. O ranking recomeça a cada trimestre.</p>
  <ol class="ranking">
    <?php foreach ($ranking as $i => $r):
        $img = imagemDoJuvenil($r['juvenil'], '../', true); ?>
      <li class="<?= $r['id'] === $eu['id'] ? 'eu' : '' ?>">
        <span class="pos"><?= $i + 1 ?>º</span>
        <?php if ($img): ?><img class="avatar" src="<?= e($img) ?>" alt=""><?php else: ?><span class="avatar"><?= e(iniciais($r['nome'])) ?></span><?php endif; ?>
        <span class="nome"><?= e($r['nome']) ?><small>Nível <?= $r['nivel'] ?> · <?= e($r['nivel_nome']) ?></small></span>
        <span class="pts"><?= $r['xp_trimestre'] ?> XP</span>
      </li>
    <?php endforeach; ?>
  </ol>
</section>

<section class="painel">
  <h2>Armadura de Deus</h2>
  <p class="muted">Cada verso que você recita de memória no sábado libera uma peça (Efésios 6:14-17). Você já recitou <?= $x['versos'] ?>.</p>
  <ul class="pecas">
    <?php foreach (LOJA_ITENS as $id => $item):
        if (!lojaEArmadura($id)) continue;
        $tem = $x['versos'] >= $item['versos']; ?>
      <li class="<?= $tem ? 'tem' : '' ?>">
        <strong><?= e($item['nome']) ?></strong>
        <span><?= $tem ? ($item['parte'] ? 'Liberada: vista na loja' : 'Liberada') : 'Recite ' . $item['versos'] . ' verso' . ($item['versos'] === 1 ? '' : 's') ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="painel">
  <h2>Selos</h2>
  <ul class="selos">
    <?php foreach (XP_SELOS as $id => $s): $tem = in_array($id, $x['selos'], true); ?>
      <li class="<?= $tem ? 'tem' : '' ?>"><strong><?= e($s[0]) ?></strong><span><?= e($s[1]) ?></span></li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="painel">
  <h2>Como ganhar XP</h2>
  <ul class="regras-xp">
    <li><b>+<?= XP_PONTOS['dia_estudo'] ?></b> por dia que estudou a lição em casa</li>
    <li><b>+<?= XP_PONTOS['semana_completa'] ?></b> de bônus se estudou os 7 dias</li>
    <li><b>+<?= XP_PONTOS['verso'] ?></b> por recitar o verso de memória</li>
    <li><b>+<?= XP_PONTOS['desafio'] ?></b> por fazer o desafio da semana</li>
    <li><b>+<?= XP_PONTOS['visitante'] ?></b> por visitante que você trouxer</li>
    <li><b>+<?= XP_PONTOS['presenca'] ?></b> por vir no sábado e <b>+<?= XP_PONTOS['biblia'] ?></b> por trazer a Bíblia</li>
    <li><b>+<?= XP_PONTOS['acerto'] ?></b> por acerto no jogo da classe</li>
    <li><b>+<?= XP_PONTOS['sequencia'] ?></b> a cada 4 sábados seguidos estudando</li>
  </ul>
  <p class="dica">Os talentos são o XP que você ainda não gastou. Gastar na loja não diminui o seu nível. "Muito bem, servo bom e fiel" (Mateus 25:21).</p>
</section>

<?php if ($x['historico']): ?>
<section class="painel">
  <h2>Seus últimos sábados</h2>
  <ul class="historico">
    <?php foreach (array_slice($x['historico'], 0, 8, true) as $d => $h): ?>
      <li><strong><?= e(date('d/m', strtotime($d))) ?> · +<?= $h['pontos'] ?> XP</strong>
        <span><?= e(implode(' · ', array_keys($h['itens']))) ?><?= $h['limitado'] ? ' (limite de ' . XP_LIMITE_SABADO . ' por sábado)' : '' ?></span></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
<?php rodape();
