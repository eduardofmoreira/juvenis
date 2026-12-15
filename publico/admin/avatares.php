<?php
/*
 * Links do avatar: o professor gera, para cada juvenil da turma, um link pessoal que abre
 * o Passaporte do Céu já conectado na página "Meu avatar". O link leva o código de acesso
 * (no banco fica só o hash), por isso aparece uma única vez, logo depois de gerado.
 */
require __DIR__ . '/../../app/bootstrap.php';

$usuario = exigirLogin('../entrar.php');

$st = db()->prepare('SELECT id, nome, foto, avatar, mostrar, equipados, codigo_hash FROM juvenis WHERE igreja_id = ? AND classe = ? AND ativo = 1 ORDER BY nome');
$st->execute([igrejaAtual(), classeAtual()]);
$juvenis = [];
foreach ($st->fetchAll() as $j) {
    $juvenis[(int) $j['id']] = $j;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = isset($_POST['acao']) ? $_POST['acao'] : '';
    if (!csrfValido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        avisar('A página ficou aberta tempo demais. Tente de novo.', 'erro');
        redirecionar('avatares.php');
    }
    $gerar = [];
    if ($acao === 'um' && isset($juvenis[(int) (isset($_POST['id']) ? $_POST['id'] : 0)])) {
        $gerar[] = (int) $_POST['id'];
    } elseif ($acao === 'todos') {
        foreach ($juvenis as $id => $j) {
            if (!$j['codigo_hash']) {
                $gerar[] = $id;
            }
        }
    }
    $novos = isset($_SESSION['links_avatar']) ? $_SESSION['links_avatar'] : [];
    foreach ($gerar as $id) {
        $novos[$id] = gerarCodigoJuvenil($id);
    }
    $_SESSION['links_avatar'] = $novos;
    avisar($gerar ? (count($gerar) === 1 ? 'Link gerado para ' . $juvenis[$gerar[0]]['nome'] . '.' : count($gerar) . ' links gerados.')
        : 'Todos já tinham código. Para trocar o de alguém, use "Gerar outro link".');
    redirecionar('avatares.php' . (count($gerar) === 1 ? '#j' . $gerar[0] : ''));
}

// Links gerados nesta sessão: continuam visíveis até sair da página com "Já enviei"
if (isset($_GET['limpar'])) {
    unset($_SESSION['links_avatar']);
    redirecionar('avatares.php');
}
$novos = isset($_SESSION['links_avatar']) ? $_SESSION['links_avatar'] : [];
$semCodigo = 0;
foreach ($juvenis as $j) {
    $semCodigo += $j['codigo_hash'] ? 0 : 1;
}

cabecalho('Links do avatar', '../', $usuario);
?>
<div class="barra">
  <h1>Links do avatar <small class="muted"><?= e(nomeDaClasse(classeAtual())) ?></small></h1>
  <?php if ($semCodigo): ?>
  <form method="post" action="avatares.php">
    <?= campoCsrf() ?>
    <input type="hidden" name="acao" value="todos">
    <button type="submit">Gerar para quem ainda não tem (<?= $semCodigo ?>)</button>
  </form>
  <?php endif; ?>
</div>
<p class="muted">Cada juvenil recebe um link só dele. O link abre o Passaporte do Céu no celular, já conectado, na página "Meu avatar": ele escolhe o rosto, o cabelo, a roupa e o fundo. Envie pelo WhatsApp para ele ou para os pais.</p>
<p class="dica">Por segurança, o link aparece só agora, logo depois de gerado. Se alguém perder, gere outro: o antigo para de funcionar.</p>

<section class="painel">
<?php if (!$juvenis): ?>
  <p>Ninguém ativo nesta classe ainda. <a href="juvenil.php">Cadastre o primeiro</a>.</p>
<?php else: ?>
  <ul class="lista links-avatar">
  <?php foreach ($juvenis as $id => $j): $img = imagemDoJuvenil($j, '../', true); ?>
    <li id="j<?= $id ?>">
      <?php if ($img): ?><img class="avatar" src="<?= e($img) ?>" alt=""><?php else: ?><span class="avatar"><?= e(iniciais($j['nome'])) ?></span><?php endif; ?>
      <div class="info">
        <div class="nome"><?= e($j['nome']) ?></div>
        <div class="muted"><?= isset($novos[$id]) ? 'Link novo: envie agora' : ($j['codigo_hash'] ? 'Já recebeu um link' : 'Ainda sem link') ?></div>
      </div>
      <?php if (!isset($novos[$id])): ?>
      <form method="post" action="avatares.php"<?= $j['codigo_hash'] ? ' onsubmit="return confirm(\'O link antigo de ' . e(addslashes($j['nome'])) . ' vai parar de funcionar. Gerar outro?\');"' : '' ?>>
        <?= campoCsrf() ?>
        <input type="hidden" name="acao" value="um">
        <input type="hidden" name="id" value="<?= $id ?>">
        <button type="submit" class="<?= $j['codigo_hash'] ? 'alt ' : '' ?>pequeno"><?= $j['codigo_hash'] ? 'Gerar outro link' : 'Gerar link' ?></button>
      </form>
      <?php else: ?>
      <div class="link-novo"><?php caixaLinkAvatar($j['nome'], $novos[$id], true); ?></div>
      <?php endif; ?>
    </li>
  <?php endforeach; ?>
  </ul>
<?php endif; ?>
</section>
<?php if ($novos): ?>
<p><a class="btn alt" href="avatares.php?limpar=1">Já enviei: esconder os links</a></p>
<?php endif; ?>
<?php rodape();
