<?php
/* Loja de talentos: o juvenil compra itens e escolhe o que o avatar veste. */
require __DIR__ . '/../../app/bootstrap.php';

$eu = exigirJuvenil('entrar.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = isset($_POST['acao']) ? $_POST['acao'] : '';
    $item = isset($_POST['item']) ? (string) $_POST['item'] : '';
    if (!csrfValido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        avisar('A página ficou aberta tempo demais. Tente de novo.', 'erro');
    } elseif (!isset(LOJA_ITENS[$item])) {
        avisar('Item não encontrado.', 'erro');
    } elseif ($acao === 'comprar') {
        $erro = lojaComprar($eu['id'], $item);
        avisar($erro ?: 'Você comprou: ' . LOJA_ITENS[$item]['nome'] . '. Já está no seu avatar!', $erro ? 'erro' : 'ok');
    } elseif ($acao === 'vestir') {
        $erro = lojaVestir($eu['id'], $item);
        avisar($erro ?: LOJA_ITENS[$item]['nome'] . ' no avatar.', $erro ? 'erro' : 'ok');
    } elseif ($acao === 'tirar') {
        lojaTirar($eu['id'], $item);
        avisar(LOJA_ITENS[$item]['nome'] . ' guardado.');
    }
    redirecionar('loja.php#' . rawurlencode($item));
}

$st = db()->prepare('SELECT id, nome, avatar, equipados, foto, mostrar FROM juvenis WHERE id = ?');
$st->execute([$eu['id']]);
$j = $st->fetch();
$x = xpResumo($eu['id']);
$comprados = lojaComprados($eu['id']);
$vestidos = lojaLerItens($j['equipados']);
$base = $j['avatar'] ? avatarBase($j['avatar']) : null;

/** Prévia: o avatar atual com este item no lugar do que estiver na mesma parte. */
function previaCom($base, array $vestidos, $id)
{
    $parte = LOJA_ITENS[$id]['parte'];
    $itens = [];
    foreach ($vestidos as $v) {
        if (LOJA_ITENS[$v]['parte'] !== $parte) {
            $itens[] = $v;
        }
    }
    if ($parte !== null) {
        $itens[] = $id;
    }
    return '../avatar.php?a=' . rawurlencode($base . ($itens ? '.' . implode('-', $itens) : ''));
}

function botaoLoja($acao, $id, $rotulo, $classe = '')
{
    return '<form method="post">' . campoCsrf() . '<input type="hidden" name="acao" value="' . e($acao) . '"><input type="hidden" name="item" value="' . e($id) . '">'
        . '<button type="submit" class="pequeno ' . e($classe) . '">' . e($rotulo) . '</button></form>';
}

$grupos = ['Armadura de Deus' => []];
foreach (LOJA_ITENS as $id => $item) {
    if (lojaEArmadura($id)) {
        $grupos['Armadura de Deus'][] = $id;
    } else {
        $grupos[LOJA_PARTES[$item['parte']]][] = $id;
    }
}

cabecalho('Loja de talentos', '../', null, menuJuvenil(), true);
?>
<section class="painel cartao-eu">
  <?php if ($base): ?>
    <img class="avatar grande" src="<?= e(imagemDoJuvenil($j, '../', true)) ?>" alt="Seu avatar">
  <?php else: ?>
    <span class="avatar grande"><?= e(iniciais($eu['nome'])) ?></span>
  <?php endif; ?>
  <div class="info">
    <h1>Loja de talentos</h1>
    <p class="muted">Nível <?= $x['nivel'] ?> · <?= e($x['nivel_nome']) ?>. Cada XP ganho vira um talento para gastar aqui. Gastar não diminui o seu nível.</p>
    <?php if ($j['mostrar'] === 'foto' && $j['foto']): ?>
      <p class="dica">Na TV da classe aparece a sua foto. Para aparecer o avatar com os itens, peça ao professor.</p>
    <?php endif; ?>
  </div>
  <div class="talentos"><strong><?= $x['talentos'] ?></strong><span>talentos</span></div>
</section>

<?php if (!$base): ?>
  <p class="aviso erro">Você ainda não tem avatar. Peça ao professor para criar o seu.</p>
<?php else: ?>
<?php foreach ($grupos as $titulo => $ids): ?>
<section class="painel">
  <h2><?= e($titulo) ?></h2>
  <?php if ($titulo === 'Armadura de Deus'): ?>
    <p class="muted">Não se compra: cada verso recitado de memória libera uma peça. Você já recitou <?= $x['versos'] ?>.</p>
  <?php endif; ?>
  <ul class="loja">
    <?php foreach ($ids as $id):
        $item = LOJA_ITENS[$id];
        $sit = lojaSituacao($id, $comprados, $x);
        $vestido = in_array($id, $vestidos, true); ?>
      <li id="<?= e($id) ?>" class="<?= $sit === 'tem' ? 'tem' : '' ?> <?= $vestido ? 'vestido' : '' ?>">
        <img src="<?= e(previaCom($base, $vestidos, $id)) ?>" alt="" loading="lazy">
        <strong><?= e($item['nome']) ?></strong>
        <?php if (isset($item['ref'])): ?><small><?= e($item['ref']) ?></small><?php endif; ?>
        <?php if ($sit === 'tem'): ?>
          <?php if ($item['parte'] === null): ?>
            <span class="preco">Conquistada (não aparece no avatar)</span>
          <?php elseif ($vestido): ?>
            <span class="preco">Vestindo</span><?= botaoLoja('tirar', $id, 'Tirar', 'alt') ?>
          <?php else: ?>
            <span class="preco">É seu</span><?= botaoLoja('vestir', $id, 'Vestir') ?>
          <?php endif; ?>
        <?php elseif ($sit === 'pode'): ?>
          <span class="preco"><?= $item['preco'] ?> talentos</span><?= botaoLoja('comprar', $id, 'Comprar') ?>
        <?php elseif ($sit === 'falta_versos'): ?>
          <span class="preco bloqueado">Recite <?= $item['versos'] ?> verso<?= $item['versos'] === 1 ? '' : 's' ?></span>
        <?php elseif ($sit === 'falta_nivel'): ?>
          <span class="preco bloqueado"><?= $item['preco'] ?> talentos · a partir do nível <?= $item['nivel'] ?></span>
        <?php else: ?>
          <span class="preco bloqueado"><?= $item['preco'] ?> talentos · faltam <?= $item['preco'] - $x['talentos'] ?></span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endforeach; ?>
<?php endif; ?>
<?php rodape();
