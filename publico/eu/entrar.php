<?php
/*
 * Entrada do juvenil com o código que o professor entregou.
 * O link do avatar (entrar.php?c=CODIGO&ir=avatar) entra direto e abre "Meu avatar".
 */
require __DIR__ . '/../../app/bootstrap.php';

$destino = isset($_GET['ir']) && $_GET['ir'] === 'avatar' ? 'avatar.php' : './';
$erro = null;
$codigo = '';
if (isset($_GET['c']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    // O link vale mais que a conta já aberta no aparelho (celular da família com dois irmãos)
    $atual = juvenilDaSessao();
    $doLink = juvenilPeloCodigo($_GET['c']);
    if ($doLink && $atual && $atual['id'] === (int) $doLink['id']) {
        redirecionar($destino);
    }
    if (entrarJuvenil($_GET['c'])) {
        redirecionar($destino); // tira o código da barra de endereço
    }
    $erro = 'Este link não vale mais: o professor gerou um código novo. Peça o link novo ou digite o código abaixo.';
} elseif (juvenilLogado()) {
    redirecionar($destino);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = isset($_POST['codigo']) ? (string) $_POST['codigo'] : '';
    if (!csrfValido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erro = 'A página ficou aberta tempo demais. Tente de novo.';
    } elseif (entrarJuvenil($codigo)) {
        redirecionar($destino);
    } else {
        $erro = 'Código não encontrado. Confira as letras ou peça um código novo ao professor.';
    }
}

cabecalho('Entrar', '../', null, [], true);
?>
<div class="estreito">
  <h1>Olá!</h1>
  <p class="muted">Digite o código que o professor entregou para ver seu XP, seus selos e a loja de talentos.</p>
  <?php if ($erro): ?><div class="aviso erro"><?= e($erro) ?></div><?php endif; ?>
  <form method="post" class="painel capa">
    <?= campoCsrf() ?>
    <span class="eyebrow">Passaporte do Céu</span>
    <label for="codigo">Seu código</label>
    <input type="text" id="codigo" name="codigo" value="<?= e($codigo) ?>" maxlength="12" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="ABCD-EF23" class="campo-codigo" required autofocus>
    <div class="acoes"><button type="submit">Entrar</button></div>
  </form>
  <p class="dica">Este aparelho fica conectado. Se ele for de outra pessoa, toque em "Sair" quando terminar.</p>
</div>
<script>
/* Este aparelho saiu da conta: cancela o lembrete diário (o envio apaga a inscrição quando o serviço responde 410). */
if ('serviceWorker' in navigator && 'PushManager' in window) {
  navigator.serviceWorker.getRegistration().then(function (r) { return r && r.pushManager.getSubscription(); })
    .then(function (s) { if (s) s.unsubscribe(); }).catch(function () {});
}
</script>
<?php rodape();
