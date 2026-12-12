<?php
/*
 * Cabeçalho e rodapé das páginas de login e da área administrativa.
 * $base é o caminho até a pasta publico/ a partir da página ("" ou "../").
 */

function cabecalho($titulo, $base = '', $usuario = null, ?array $menu = null)
{
    // Nome da classe em uso ao lado da marca (na área do juvenil é a classe dele)
    $classe = nomeDaClasse(classeAtual());
    // Base e igreja em uso, embaixo da marca
    $igreja = igrejaAtual() ? dadosDaIgreja(igrejaAtual()) : null;
    if ($menu === null && $usuario) {
        $menu = [
            [$base . './', 'Plataforma'],
            [$base . 'admin/', 'Turma'],
            [$base . 'admin/pontos.php', 'Pontos'],
        ];
        if (ehAdmin($usuario)) {
            $menu[] = [$base . 'admin/igrejas.php', 'Igrejas'];
            $menu[] = [$base . 'admin/professores.php', 'Professores'];
        } else {
            $menu[] = [$base . 'admin/base.php', 'Minha base'];
        }
        if (podeTrocarClasse($usuario)) {
            $menu[] = [$base . 'classe.php', 'Trocar classe'];
        }
        $menu[] = [$base . 'senha.php', 'Minha senha'];
        $menu[] = [$base . 'sair.php', 'Sair (' . $usuario['nome'] . ')'];
    }
    ?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($titulo) ?> · <?= e($classe !== '' ? $classe : 'Escola Sabatina') ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@800;900&family=Atkinson+Hyperlegible+Next:wght@400;700;800&family=Space+Mono:wght@700&display=swap">
<link rel="stylesheet" href="<?= e($base) ?>estilo.css">
</head>
<body>
<header class="topo"><div class="wrap">
  <a class="marca" href="<?= e($menu ? $menu[0][0] : $base . './') ?>"><?php
    $logo = logoDaIgreja($igreja, $base);
    if ($logo): ?><img class="logo-igreja" src="<?= e($logo) ?>" alt=""><?php endif;
    ?><span><?= e($classe !== '' ? $classe : 'Escola Sabatina') ?><?php
    if ($igreja): ?><small><?= e(nomeDaIgreja($igreja)) ?></small><?php endif; ?></span></a>
  <?php if ($menu): ?>
  <nav>
    <?php foreach ($menu as $m): ?><a href="<?= e($m[0]) ?>"><?= e($m[1]) ?></a> <?php endforeach; ?>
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

/** Menu da área do juvenil (publico/eu/). */
function menuJuvenil()
{
    return [['./', 'Meu painel'], ['loja.php', 'Loja'], ['sair.php', 'Sair']];
}

/**
 * Linha de leitura do "Passaporte do Céu" (como a faixa de letras no pé de um passaporte):
 * P<CEU<NOME<SOBRENOME<<NIVEL2<<124XP<<<…  Só letras sem acento, números e "<".
 */
function linhaPassaporte($nome, $nivel, $xp)
{
    $nome = strtr(mb_strtoupper($nome), [
        'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'É' => 'E', 'Ê' => 'E', 'È' => 'E', 'Ë' => 'E',
        'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I', 'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O',
        'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ç' => 'C', 'Ñ' => 'N',
    ]);
    $nome = trim(preg_replace('/[^A-Z0-9]+/', '<', $nome), '<');
    $linha = 'P<CEU<' . $nome . '<<NIVEL' . (int) $nivel . '<<' . (int) $xp . 'XP<<FILIPENSES<3<20';
    return str_pad($linha, 88, '<');
}

/** Barra de progresso (0 a 100). */
function barraXp($atual, $total)
{
    $pct = $total > 0 ? max(0, min(100, round($atual * 100 / $total))) : 100;
    return '<div class="barra-xp" role="progressbar" aria-valuenow="' . $pct . '" aria-valuemin="0" aria-valuemax="100"><i style="width:' . $pct . '%"></i></div>';
}
