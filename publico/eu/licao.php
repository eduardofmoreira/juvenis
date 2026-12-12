<?php
/*
 * Lição da semana para o juvenil estudar no celular, um dia de cada vez: o texto de hoje com as
 * passagens (abrem na janela da Bíblia), o Reavivados, as perguntas do dia e o "Estudei hoje".
 * Também a semana inteira, o verso para decorar, a mensagem central, o resumo e o desafio.
 */
require __DIR__ . '/../../app/bootstrap.php';

$eu = exigirJuvenil('entrar.php');
$hoje = hoje();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        avisar('A página ficou aberta tempo demais. Toque de novo.', 'erro');
    } elseif (isset($_POST['acao']) && $_POST['acao'] === 'estudei') {
        // Só o dia de hoje (data do servidor): não dá para marcar dias passados
        db()->prepare('INSERT IGNORE INTO estudos (juvenil_id, data) VALUES (?, ?)')->execute([$eu['id'], $hoje]);
        avisar('Muito bem! Estudo de hoje marcado.');
    }
    redirecionar('licao.php');
}

$semana = licaoDaSemana($hoje);
$atualN = $semana ? (int) $semana['licao']['n'] : 0;
// ?n=N revê uma lição anterior (não as futuras: elas abrem na semana delas)
$passada = false;
if ($semana && isset($_GET['n']) && (int) $_GET['n'] !== $atualN) {
    $outra = (int) $_GET['n'] < $atualN ? licaoDeNumero((int) $_GET['n']) : null;
    if (!$outra) {
        redirecionar('licao.php');
    }
    $semana = $outra;
    $passada = true;
}
cabecalho($passada ? 'Lição ' . (int) $semana['licao']['n'] : 'Lição da semana', '../', null, menuJuvenil(), true);

if (!$semana) {
    echo '<section class="painel"><h1>Lição da semana</h1><p>As lições deste trimestre ainda não foram cadastradas. Volte mais tarde!</p></section>';
    rodape();
    return;
}

$chavesPush = $passada ? null : lembreteChaves(lembreteSite());
$L = $semana['licao'];
$inicio = $semana['inicio'];
$diaHoje = $semana['dia'];
$estudados = array_flip(diasEstudados($eu['id'], $inicio->format('Y-m-d'), $inicio->modify('+6 days')->format('Y-m-d')));
$estudouHoje = isset($estudados[$hoje]);
$cor = preg_match('/^#[0-9a-f]{3,8}$/i', isset($L['color']) ? $L['color'] : '') ? $L['color'] : '#ffc94d';
$dias = isset($L['days']) ? $L['days'] : [];

/** Perguntas da lição marcadas para o dia (campo "d"), em ordem. */
$perguntasDoDia = function ($nomeDia) use ($L) {
    $lista = [];
    foreach (isset($L['questions']) ? $L['questions'] : [] as $q) {
        if (isset($q['d']) && $q['d'] === $nomeDia) {
            $lista[] = $q;
        }
    }
    return $lista;
};

/** Perguntas com resposta conferida na hora pelo licao.js. */
$quizHTML = function (array $qs) {
    $html = '';
    foreach ($qs as $i => $q) {
        $html .= '<div class="quiz" data-certa="' . (int) $q['a'] . '"><p class="quiz-q">' . ($i + 1) . '. ' . e($q['q']) . '</p>';
        foreach ($q['o'] as $k => $op) {
            $html .= '<button type="button" class="opt" data-i="' . (int) $k . '">' . e($op) . '</button>';
        }
        $html .= '<p class="quiz-r muted" hidden>' . (!empty($q['r']) ? 'Confira em ' . comReferencias($q['r']) : '') . '</p></div>';
    }
    return $html;
};

/* Lições anteriores (até a da semana): número, título, datas e dias estudados em cada uma */
$anteriores = [];
foreach (licoesDoTrimestre() as $item) {
    if ((int) $item[0]['n'] < $atualN) {
        $anteriores[] = $item;
    }
}
$feitosPorLicao = [];
if ($anteriores) {
    $todosDias = diasEstudados($eu['id'], $anteriores[0][1]->format('Y-m-d'), $hoje);
    foreach ($anteriores as $item) {
        $de = $item[1]->format('Y-m-d');
        $ate = $item[1]->modify('+6 days')->format('Y-m-d');
        $feitosPorLicao[(int) $item[0]['n']] = count(array_filter($todosDias, function ($d) use ($de, $ate) { return $d >= $de && $d <= $ate; }));
    }
}
$numeros = array_map(function ($i) { return (int) $i[0]['n']; }, licoesDoTrimestre());
$pos = array_search((int) $L['n'], $numeros, true);
$antN = $pos !== false && $pos > 0 ? $numeros[$pos - 1] : null;
$proxN = $pos !== false && isset($numeros[$pos + 1]) && $numeros[$pos + 1] <= $atualN ? $numeros[$pos + 1] : null;

/** Texto do dia com as passagens em botão e o salmo do Reavivados, quando há. */
$textoDoDia = function (array $d) {
    $html = '<p class="dia-texto">' . comReferencias($d['t']) . '</p>';
    if (!empty($d['rv'])) {
        $html .= '<p class="rv"><span>Reavivados por Sua Palavra</span> ' . comReferencias($d['rv']) . '</p>';
    }
    return $html;
};
?>
<section class="painel licao-topo" style="border-color:<?= e($cor) ?>">
  <p class="eyebrow" style="color:<?= e($cor) ?>">Lição <?= (int) $L['n'] ?> · <?= e(faixaDeDatas($inicio, $inicio->modify('+6 days'))) ?></p>
  <h1><?= e($L['title']) ?></h1>
  <?php if (!empty($L['subtitle'])): ?><p class="muted"><?= e($L['subtitle']) ?></p><?php endif; ?>
  <?php if ($passada): ?><p class="revendo">Você está revendo uma lição anterior.</p><?php endif; ?>
  <nav class="licao-nav" aria-label="Outras lições">
    <?php if ($antN): ?><a class="btn alt pequeno" href="licao.php?n=<?= $antN ?>">‹ Lição <?= $antN ?></a><?php else: ?><span></span><?php endif; ?>
    <?php if ($passada): ?><a class="btn pequeno" href="licao.php">Lição desta semana</a><?php endif; ?>
    <?php if ($proxN && $proxN !== $atualN): ?><a class="btn alt pequeno" href="licao.php?n=<?= $proxN ?>">Lição <?= $proxN ?> ›</a><?php endif; ?>
  </nav>
</section>

<?php if ($diaHoje !== null && isset($dias[$diaHoje])):
    $d = $dias[$diaHoje];
    $qs = $perguntasDoDia($d['d']); ?>
<section class="painel hoje-estudo">
  <p class="eyebrow">Hoje · <?= e($d['d']) ?>, <?= e(dataPorExtenso(new DateTimeImmutable($hoje))) ?></p>
  <h2>Estudo de hoje</h2>
  <?= $textoDoDia($d) ?>

  <?php if ($qs): ?>
  <h3>Teste o que você estudou</h3>
  <?= $quizHTML($qs) ?>
  <?php endif; ?>

  <?php if ($estudouHoje): ?>
    <p class="feito-hoje">✓ Você já marcou o estudo de hoje. Volte amanhã!</p>
  <?php else: ?>
    <form method="post" action="licao.php">
      <?= campoCsrf() ?>
      <input type="hidden" name="acao" value="estudei">
      <button type="submit" class="estudei">Estudei hoje</button>
    </form>
    <p class="dica">Marque depois de ler. O professor vê os dias marcados quando lança os pontos do sábado.</p>
  <?php endif; ?>
</section>
<?php elseif ($diaHoje === null && !$passada): ?>
<section class="painel">
  <p>A semana desta lição começa em <?= e(dataPorExtenso($inicio)) ?>. Você já pode ler os dias abaixo.</p>
</section>
<?php endif; ?>

<section class="painel">
  <h2><?= $passada ? 'A semana desta lição' : 'Sua semana' ?></h2>
  <ol class="semana-dias">
    <?php foreach ($dias as $i => $d):
        $data = $inicio->modify('+' . $i . ' days');
        $ymd = $data->format('Y-m-d');
        $estado = isset($estudados[$ymd]) ? 'feito' : ($ymd === $hoje ? 'hoje' : ($ymd < $hoje ? 'passou' : 'depois'));
        $rotulo = ['feito' => 'Estudado', 'hoje' => 'Hoje', 'passou' => 'Não marcado', 'depois' => ''][$estado]; ?>
    <li class="<?= $estado ?>"><span class="sigla"><?= e(mb_substr($d['d'], 0, 3)) ?></span><span class="num"><?= (int) $data->format('j') ?></span><span class="est"><?= $estado === 'feito' ? '✓' : '' ?></span><span class="sr"><?= e($rotulo) ?></span></li>
    <?php endforeach; ?>
  </ol>
  <p class="muted"><?= count($estudados) ?> de 7 dias estudados <?= $passada ? 'naquela' : 'nesta' ?> semana.</p>
  <?php foreach ($dias as $i => $d): if ($i === $diaHoje) { continue; } ?>
    <details class="dia">
      <summary><?= e($d['d']) ?> · <?= e(dataPorExtenso($inicio->modify('+' . $i . ' days'))) ?><?= isset($estudados[$inicio->modify('+' . $i . ' days')->format('Y-m-d')]) ? ' ✓' : '' ?></summary>
      <?= $textoDoDia($d) ?>
      <?php $qsDia = $perguntasDoDia($d['d']); if ($qsDia): ?><h3>Perguntas do dia</h3><?= $quizHTML($qsDia) ?><?php endif; ?>
    </details>
  <?php endforeach; ?>
</section>

<?php if ($chavesPush): ?>
<section class="painel lembrete" id="lembrete" hidden data-chave="<?= e($chavesPush['publica']) ?>" data-csrf="<?= e(csrfToken()) ?>">
  <h2>Lembrete diário</h2>
  <p class="lembrete-msg muted">Receba um aviso no celular na hora de estudar. Se você já tiver estudado, o aviso não vem.</p>
  <div class="lembrete-ctl">
    <label for="lembrete-hora" class="rotulo">Hora do aviso</label>
    <select id="lembrete-hora">
      <?php foreach (LEMBRETE_HORAS as $h): ?><option value="<?= $h ?>"<?= $h === LEMBRETE_HORA_PADRAO ? ' selected' : '' ?>><?= $h ?>h</option><?php endforeach; ?>
    </select>
    <button type="button" class="lembrete-ligar">Ligar lembrete</button>
    <button type="button" class="alt lembrete-desligar" hidden>Desligar</button>
  </div>
</section>
<?php endif; ?>

<section class="painel">
  <p class="eyebrow">Verso para decorar</p>
  <blockquote class="verso">“<?= e($L['verse']['text']) ?>”<br><cite><?= comReferencias($L['verse']['ref']) ?></cite></blockquote>
  <p class="eyebrow">Mensagem central</p>
  <p class="msg"><?= e($L['msg']) ?></p>
</section>

<?php if (!empty($L['summary'])): ?>
<details class="painel resumo">
  <summary>Resumo da história</summary>
  <p><?= comReferencias($L['summary']) ?></p>
</details>
<?php endif; ?>

<?php if (!empty($L['weekly']['title'])): ?>
<section class="painel">
  <p class="eyebrow">Desafio da semana</p>
  <h2><?= e($L['weekly']['title']) ?></h2>
  <p><?= comReferencias($L['weekly']['how']) ?></p>
  <?php if (!empty($L['weekly']['puzzle'])): ?><p class="enigma"><?= e($L['weekly']['puzzle']) ?></p><?php endif; ?>
  <?php if (!$passada): ?>
  <p class="dica">Traga a resposta no sábado!</p>
  <?php elseif (!empty($L['weekly']['answer'])): ?>
  <details class="resposta"><summary>Ver a resposta</summary><p><?= comReferencias($L['weekly']['answer']) ?></p></details>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($anteriores): ?>
<section class="painel">
  <h2>Lições anteriores</h2>
  <ul class="lista-licoes">
    <?php foreach (array_reverse($anteriores) as $item):
        $l = $item[0];
        $n = (int) $l['n'];
        $feitos = $feitosPorLicao[$n]; ?>
    <li<?= $passada && $n === (int) $L['n'] ? ' class="atual"' : '' ?>>
      <a href="licao.php?n=<?= $n ?>">
        <span class="n">Lição <?= $n ?></span>
        <span class="t"><?= e($l['title']) ?></span>
        <span class="d muted"><?= e(faixaDeDatas($item[1], $item[1]->modify('+6 days'))) ?> · <?= $feitos ?> de 7 dias<?= $feitos === 7 ? ' ✓' : '' ?></span>
      </a>
    </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<script src="licao.js"></script>
<?php rodape();
