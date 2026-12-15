<?php
/*
 * Cabeçalho e rodapé das páginas de login e da área administrativa.
 * $base é o caminho até a pasta publico/ a partir da página ("" ou "../").
 */

/* $pwa: páginas da área do juvenil (publico/eu/), que viram o app "Passaporte do Céu" (manifest.webmanifest e sw.js). */
function cabecalho($titulo, $base = '', $usuario = null, ?array $menu = null, $pwa = false)
{
    // Nome da classe em uso ao lado da marca (na área do juvenil é a classe dele)
    $classe = nomeDaClasse(classeAtual());
    // Base e igreja em uso, embaixo da marca
    $igreja = igrejaAtual() ? dadosDaIgreja(igrejaAtual()) : null;
    if ($menu === null && $usuario) {
        // [endereço, rótulo, páginas que deixam o item aceso, grupo]. Grupo "conta" fica à direita, menor.
        $menu = [
            [$base . './', 'Plataforma', ['index.php'], ''],
            [$base . 'admin/', 'Turma', ['admin/index.php', 'admin/juvenil.php'], ''],
            [$base . 'admin/pontos.php', 'Pontos do sábado', ['admin/pontos.php'], ''],
            [$base . 'admin/avatares.php', 'Links do avatar', ['admin/avatares.php'], ''],
        ];
        if (ehAdmin($usuario)) {
            $menu[] = [$base . 'admin/igrejas.php', 'Igrejas', ['admin/igrejas.php', 'admin/igreja.php'], ''];
            $menu[] = [$base . 'admin/professores.php', 'Professores', ['admin/professores.php', 'admin/usuario.php'], ''];
        } else {
            $menu[] = [$base . 'admin/base.php', 'Minha base', ['admin/base.php'], ''];
        }
        if (podeTrocarClasse($usuario)) {
            $menu[] = [$base . 'classe.php', 'Trocar classe', ['classe.php'], 'conta'];
        }
        $menu[] = [$base . 'senha.php', 'Minha senha', ['senha.php'], 'conta'];
        $menu[] = [$base . 'sair.php', 'Sair (' . explode(' ', trim($usuario['nome']))[0] . ')', [], 'conta'];
    }
    $pagina = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '';
    ?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1<?= $pwa ? ',viewport-fit=cover' : '' ?>">
<meta name="robots" content="noindex">
<title><?= e($titulo) ?> · <?= e($pwa ? 'Passaporte do Céu' : ($classe !== '' ? $classe : 'Escola Sabatina')) ?></title>
<?php if ($pwa): ?>
<link rel="manifest" href="manifest.webmanifest">
<meta name="theme-color" content="#100e26">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Passaporte">
<link rel="apple-touch-icon" href="icones/apple-touch-icon.png">
<link rel="icon" type="image/png" href="icones/favicon-32.png">
<script>
if ('serviceWorker' in navigator) {
  window.addEventListener('load', function () { navigator.serviceWorker.register('sw.js').catch(function () {}); });
}
/* Aviso "Instalar no celular": no Android usa o pedido do navegador; no iPhone explica o "Adicionar à Tela de Início". */
(function () {
  var pedido = null;
  var instalado = function () { return (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true; };
  var dispensado = function () { try { return localStorage.getItem('eu-instalar') === 'nao'; } catch (e) { return false; } };
  var caixa = function () { return document.getElementById('instalar'); };
  function mostrar(ios) {
    var c = caixa();
    if (!c || instalado() || dispensado()) return;
    c.querySelector('.instalar-ios').hidden = !ios;
    c.querySelector('.instalar-btn').hidden = ios;
    c.hidden = false;
  }
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); pedido = e; mostrar(false); });
  window.addEventListener('appinstalled', function () { var c = caixa(); if (c) c.hidden = true; });
  document.addEventListener('DOMContentLoaded', function () {
    if (instalado()) document.documentElement.className += ' standalone';
    var c = caixa();
    if (!c) return;
    c.querySelector('.instalar-btn').addEventListener('click', function () {
      if (!pedido) return;
      pedido.prompt();
      pedido.userChoice.then(function () { pedido = null; c.hidden = true; });
    });
    c.querySelector('.instalar-nao').addEventListener('click', function () {
      try { localStorage.setItem('eu-instalar', 'nao'); } catch (e) {}
      c.hidden = true;
    });
    var ua = navigator.userAgent;
    if (/iPhone|iPad|iPod/.test(ua) && /Safari/.test(ua) && !/CriOS|FxiOS|EdgiOS/.test(ua)) mostrar(true);
  });
})();
</script>
<?php endif; ?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@800;900&family=Atkinson+Hyperlegible+Next:wght@400;700;800&family=Space+Mono:wght@700&display=swap">
<link rel="stylesheet" href="<?= e($base) ?>estilo.css">
</head>
<body<?= $pwa ? ' class="pwa"' : '' ?>>
<header class="topo"><div class="wrap">
  <a class="marca" href="<?= e($menu ? $menu[0][0] : $base . './') ?>"><?php
    $logo = logoDaIgreja($igreja, $base);
    if ($logo): ?><img class="logo-igreja" src="<?= e($logo) ?>" alt=""><?php endif;
    ?><span><?= e($classe !== '' ? $classe : 'Escola Sabatina') ?><?php
    if ($igreja): ?><small><?= e(nomeDaIgreja($igreja)) ?></small><?php endif; ?></span></a>
  <?php if ($menu): ?>
  <nav>
    <?php foreach ($menu as $m):
        $aceso = false;
        foreach (isset($m[2]) ? $m[2] : [] as $pg) {
            // admin/index.php acende "Turma"; o index.php da raiz (sem admin/ antes) acende "Plataforma"
            if (substr($pagina, -strlen('/' . $pg)) === '/' . $pg && ($pg !== 'index.php' || substr($pagina, -16) !== '/admin/index.php')) {
                $aceso = true;
            }
        }
        $classes = trim((!empty($m[3]) ? $m[3] : '') . ($aceso ? ' ativo' : ''));
    ?><a href="<?= e($m[0]) ?>"<?= $classes !== '' ? ' class="' . $classes . '"' : '' ?><?= $aceso ? ' aria-current="page"' : '' ?>><?= e($m[1]) ?></a> <?php endforeach; ?>
  </nav>
  <?php endif; ?>
</div></header>
<main class="wrap">
<?php if ($pwa): ?>
<div class="instalar painel" id="instalar" hidden>
  <img src="icones/icone-192.png" alt="" width="56" height="56">
  <div class="instalar-texto">
    <b>Instale o Passaporte no celular</b>
    <span class="instalar-ios" hidden>No Safari, toque em <b>Compartilhar</b> e depois em <b>Adicionar à Tela de Início</b>.</span>
    <span class="muted">Ele abre direto, como um aplicativo.</span>
  </div>
  <div class="instalar-acoes">
    <button type="button" class="pequeno instalar-btn" hidden>Instalar</button>
    <button type="button" class="alt pequeno instalar-nao">Agora não</button>
  </div>
</div>
<?php endif; ?>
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
    return [['./', 'Meu painel', ['eu/index.php']], ['licao.php', 'Lição', ['eu/licao.php']], ['avatar.php', 'Meu avatar', ['eu/avatar.php']], ['loja.php', 'Loja', ['eu/loja.php']], ['sair.php', 'Sair']];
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

/**
 * Caixa com o código novo do juvenil e o link pessoal do avatar: copiar e enviar pelo WhatsApp.
 * O código só aparece uma vez (no banco fica o hash), então a caixa só sai logo depois de gerar.
 */
function caixaLinkAvatar($nome, $codigo, $compacta = false)
{
    static $script = false;
    $link = linkDoAvatar($codigo);
    ?>
    <div class="aviso ok codigo-novo<?= $compacta ? ' compacta' : '' ?>">
      <?php if (!$compacta): ?>Código de <?= e($nome) ?>: <?php endif; ?><span class="codigo"><?= e($codigo) ?></span>
      <input type="text" class="link-avatar" value="<?= e($link) ?>" readonly aria-label="Link do avatar de <?= e($nome) ?>">
      <div class="acoes">
        <button type="button" class="pequeno" data-copiar>Copiar o link</button>
        <a class="btn alt pequeno" href="<?= e(whatsappDoAvatar($nome, $link)) ?>" target="_blank" rel="noopener">Enviar pelo WhatsApp</a>
      </div>
      <?php if (!$compacta): ?>
      <p>O link abre o Passaporte do Céu já conectado e vai direto para "Meu avatar". Ele também pode entrar em <strong><?= e(enderecoPublico()) ?>eu/</strong> e digitar o código. Por segurança, o código e o link não aparecem de novo: se ele perder, gere outro.</p>
      <?php endif; ?>
    </div>
    <?php
    if (!$script) {
        $script = true; ?>
    <script>
    document.addEventListener('click', function (ev) {
      var b = ev.target;
      if (!b || !b.hasAttribute || !b.hasAttribute('data-copiar')) return;
      var campo = b.parentNode.parentNode.querySelector('.link-avatar');
      campo.focus();
      campo.select();
      var ok = false;
      try { ok = document.execCommand('copy'); } catch (e) {}
      if (!ok && navigator.clipboard) { navigator.clipboard.writeText(campo.value); ok = true; }
      b.textContent = ok ? 'Link copiado!' : 'Selecione e copie';
      setTimeout(function () { b.textContent = 'Copiar o link'; }, 2500);
    });
    </script>
    <?php }
}
