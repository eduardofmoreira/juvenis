<?php
/*
 * "Meu avatar": o juvenil monta o próprio avatar no celular (o mesmo editor do cadastro).
 * Grava só as 9 partes básicas (avatarBase): os itens da loja continuam vestidos por cima.
 * Abre direto pelo link do avatar que o professor envia (eu/entrar.php?c=...&ir=avatar).
 */
require __DIR__ . '/../../app/bootstrap.php';

$eu = exigirJuvenil('entrar.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = isset($_POST['avatar']) ? avatarBase($_POST['avatar']) : null;
    if (!csrfValido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        avisar('A página ficou aberta tempo demais. Tente de novo.', 'erro');
    } elseif (!$codigo || !avatarLer($codigo)) {
        avisar('Não deu para salvar esse avatar. Tente de novo.', 'erro');
    } else {
        db()->prepare('UPDATE juvenis SET avatar = ? WHERE id = ?')->execute([$codigo, $eu['id']]);
        avisar('Avatar salvo! Ele aparece na TV da classe, no ranking e no jogo.');
        redirecionar('./');
    }
    redirecionar('avatar.php');
}

$st = db()->prepare('SELECT id, nome, avatar, equipados, foto, mostrar FROM juvenis WHERE id = ?');
$st->execute([$eu['id']]);
$j = $st->fetch();
$av = avatarLer($j['avatar'] ? avatarBase($j['avatar']) : '') ?: avatarLer(avatarSortear());
$vestidos = lojaLerItens($j['equipados']);

cabecalho('Meu avatar', '../', null, menuJuvenil(), true);
?>
<h1>Meu avatar</h1>
<p class="muted">Escolha uma sugestão ou ajuste cada detalhe. É assim que você aparece na TV da classe, no ranking e no jogo.<?= $vestidos ? ' Os itens que você comprou na loja continuam vestidos por cima.' : '' ?></p>
<?php if ($j['mostrar'] === 'foto' && $j['foto']): ?>
  <p class="dica">Na TV da classe o professor escolheu mostrar a sua foto. O avatar aparece aqui no Passaporte.</p>
<?php endif; ?>
<form method="post" action="avatar.php" class="painel">
  <?= campoCsrf() ?>
  <?php avatarEditor($av, '../'); ?>
  <div class="acoes">
    <button type="submit">Salvar meu avatar</button>
    <a class="btn alt" href="./">Voltar</a>
  </div>
</form>
<?php rodape();
