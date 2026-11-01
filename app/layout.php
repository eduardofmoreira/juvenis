<?php
/*
 * Cabeçalho e rodapé das páginas de login e da área administrativa.
 * $base é o caminho até a pasta publico/ a partir da página ("" ou "../").
 */

function cabecalho($titulo, $base = '', $usuario = null)
{
    ?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($titulo) ?> · Juvenis</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lilita+One&family=Nunito:wght@500;700;800;900&display=swap">
<link rel="stylesheet" href="<?= e($base) ?>estilo.css">
</head>
<body>
<header class="topo"><div class="wrap">
  <a class="marca" href="<?= e($base) ?>./">Juvenis</a>
  <?php if ($usuario): ?>
  <nav>
    <a href="<?= e($base) ?>./">Plataforma</a>
    <a href="<?= e($base) ?>admin/">Juvenis</a>
    <a href="<?= e($base) ?>sair.php">Sair (<?= e($usuario['nome']) ?>)</a>
  </nav>
  <?php endif; ?>
</div></header>
<main class="wrap">
<?php
    $aviso = pegarAviso();
    if ($aviso) {
        echo '<div class="aviso ' . e($aviso['tipo']) . '">' . e($aviso['texto']) . '</div>';
    }
}

function rodape()
{
    echo "</main>\n</body>\n</html>\n";
}

function mostrarErros(array $erros)
{
    if (!$erros) {
        return;
    }
    echo '<div class="aviso erro">Confira os campos:<ul>';
    foreach ($erros as $erro) {
        echo '<li>' . e($erro) . '</li>';
    }
    echo '</ul></div>';
}

/** Iniciais para quando o juvenil não tem foto. */
function iniciais($nome)
{
    $partes = preg_split('/\s+/u', trim($nome));
    $ini = mb_substr($partes[0], 0, 1);
    if (count($partes) > 1) {
        $ini .= mb_substr(end($partes), 0, 1);
    }
    return mb_strtoupper($ini);
}
