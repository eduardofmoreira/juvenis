<?php
/*
 * Pontos do sábado: o professor marca, para cada juvenil, presença, Bíblia, dias de
 * estudo, verso de memória, desafio e visitantes. O XP é calculado em app/xp.php.
 * Também define a meta de XP da turma no mês.
 */
require __DIR__ . '/../../app/bootstrap.php';

$usuario = exigirLogin('../entrar.php');
$classe = classeAtual();
$igreja = igrejaAtual();

/** Sábado de hoje ou o último que passou. */
function ultimoSabado()
{
    $w = (int) date('w');
    return date('Y-m-d', strtotime('-' . (($w + 1) % 7) . ' days', strtotime(hoje())));
}

function dataValida($d)
{
    return is_string($d) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $d : null;
}

$data = dataValida(isset($_REQUEST['data']) ? $_REQUEST['data'] : '') ?: ultimoSabado();
if ($data > hoje()) {
    $data = hoje();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = isset($_POST['acao']) ? $_POST['acao'] : '';
    if (!csrfValido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        avisar('A página ficou aberta tempo demais. Confira e salve de novo.', 'erro');
    } elseif ($acao === 'salvar') {
        $marcados = isset($_POST['j']) && is_array($_POST['j']) ? $_POST['j'] : [];
        $st = db()->prepare('SELECT id FROM juvenis WHERE ativo = 1 AND igreja_id = ? AND classe = ?');
        $st->execute([$igreja, $classe]);
        $ids = $st->fetchAll(PDO::FETCH_COLUMN);
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('INSERT IGNORE INTO aulas (igreja_id, classe, data) VALUES (?, ?, ?)')->execute([$igreja, $classe, $data]);
        $pont = $pdo->prepare(
            'INSERT INTO pontuacao (juvenil_id, data, biblia, dias_estudo, verso, desafio, visitantes) VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE biblia = VALUES(biblia), dias_estudo = VALUES(dias_estudo), verso = VALUES(verso),
                                     desafio = VALUES(desafio), visitantes = VALUES(visitantes)'
        );
        $pres = $pdo->prepare(
            'INSERT INTO presencas (data, juvenil_id, presente) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE presente = VALUES(presente)'
        );
        foreach ($ids as $id) {
            $m = isset($marcados[$id]) && is_array($marcados[$id]) ? $marcados[$id] : [];
            $presente = !empty($m['presente']) ? 1 : 0;
            $pont->execute([
                $id, $data,
                !empty($m['biblia']) ? 1 : 0,
                max(0, min(7, isset($m['dias']) ? (int) $m['dias'] : 0)),
                !empty($m['verso']) ? 1 : 0,
                !empty($m['desafio']) ? 1 : 0,
                max(0, min(9, isset($m['visitantes']) ? (int) $m['visitantes'] : 0)),
            ]);
            $pres->execute([$data, $id, $presente]);
        }
        $pdo->commit();
        avisar('Pontos de ' . date('d/m/Y', strtotime($data)) . ' salvos.');
    } elseif ($acao === 'apagar') {
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM aulas WHERE igreja_id = ? AND classe = ? AND data = ?')->execute([$igreja, $classe, $data]);
        $pdo->prepare('UPDATE pontuacao p JOIN juvenis j ON j.id = p.juvenil_id
                          SET p.biblia = 0, p.dias_estudo = 0, p.verso = 0, p.desafio = 0, p.visitantes = 0
                        WHERE p.data = ? AND j.igreja_id = ? AND j.classe = ?')->execute([$data, $igreja, $classe]);
        $pdo->prepare('DELETE p FROM pontuacao p JOIN juvenis j ON j.id = p.juvenil_id
                        WHERE p.data = ? AND p.acertos = 0 AND j.igreja_id = ? AND j.classe = ?')->execute([$data, $igreja, $classe]);
        $pdo->commit();
        avisar('O registro de ' . date('d/m/Y', strtotime($data)) . ' foi apagado. Os acertos no jogo continuam valendo.');
    } elseif ($acao === 'meta') {
        $mes = isset($_POST['mes']) && preg_match('/^\d{4}-\d{2}$/', $_POST['mes']) ? $_POST['mes'] : substr(hoje(), 0, 7);
        $alvo = max(10, min(100000, isset($_POST['alvo']) ? (int) $_POST['alvo'] : XP_META_PADRAO));
        $premio = mb_substr(trim(isset($_POST['premio']) ? $_POST['premio'] : ''), 0, 120);
        db()->prepare('INSERT INTO metas (igreja_id, classe, mes, alvo, premio) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE alvo = VALUES(alvo), premio = VALUES(premio)')
            ->execute([$igreja, $classe, $mes, $alvo, $premio]);
        avisar('Meta de ' . xpNomeMes($mes) . ' salva.');
    }
    redirecionar('pontos.php?data=' . $data);
}

$st = db()->prepare('SELECT 1 FROM aulas WHERE igreja_id = ? AND classe = ? AND data = ?');
$st->execute([$igreja, $classe, $data]);
$registrado = (bool) $st->fetchColumn();

$st = db()->prepare(
    'SELECT j.id, j.nome, j.foto, j.avatar, j.mostrar, j.equipados, COALESCE(pr.presente, 1) AS presente,
            p.biblia, p.dias_estudo, p.verso, p.desafio, p.visitantes, p.acertos
       FROM juvenis j
       LEFT JOIN pontuacao p ON p.juvenil_id = j.id AND p.data = ?
       LEFT JOIN presencas pr ON pr.juvenil_id = j.id AND pr.data = ?
      WHERE j.ativo = 1 AND j.igreja_id = ? AND j.classe = ?
      ORDER BY j.nome'
);
$st->execute([$data, $data, $igreja, $classe]);
$juvenis = $st->fetchAll();
// Dias que cada um marcou "Estudei hoje" no celular na semana antes deste sábado (as duas classes estudam
// a lição nos 7 dias anteriores à aula em que ela é recapitulada)
$noApp = [];
$st = db()->prepare('SELECT e.juvenil_id, COUNT(*) FROM estudos e JOIN juvenis j ON j.id = e.juvenil_id
                      WHERE j.igreja_id = ? AND j.classe = ? AND e.data BETWEEN ? AND ? GROUP BY e.juvenil_id');
$st->execute([$igreja, $classe, date('Y-m-d', strtotime($data . ' -7 days')), date('Y-m-d', strtotime($data . ' -1 day'))]);
foreach ($st->fetchAll(PDO::FETCH_NUM) as $l) {
    $noApp[(int) $l[0]] = (int) $l[1];
}
$resumos = xpResumoTodos();
$meta = xpMeta($resumos);

function chip($nome, $rotulo, $marcado)
{
    return '<label class="tog"><input type="checkbox" name="' . e($nome) . '" value="1"' . ($marcado ? ' checked' : '') . '><span>' . e($rotulo) . '</span></label>';
}

cabecalho('Pontos do sábado', '../', $usuario);
?>
<h1>Pontos do sábado · <?= e(nomeDaClasse($classe)) ?></h1>

<form method="get" class="barra">
  <div>
    <label for="data" class="rotulo">Dia</label>
    <input type="date" id="data" name="data" value="<?= e($data) ?>" max="<?= e(hoje()) ?>" style="width:auto;display:inline-block">
    <button type="submit" class="alt">Abrir</button>
  </div>
  <span class="selo <?= $registrado ? 'niver' : '' ?>"><?= $registrado ? 'Dia registrado' : 'Ainda não registrado' ?></span>
</form>

<details class="painel regras">
  <summary>Quanto vale cada coisa</summary>
  <ul>
    <li>Presença: <?= XP_PONTOS['presenca'] ?> XP · Trouxe a Bíblia: <?= XP_PONTOS['biblia'] ?> XP</li>
    <li>Estudou a lição em casa: <?= XP_PONTOS['dia_estudo'] ?> XP por dia, e mais <?= XP_PONTOS['semana_completa'] ?> XP se estudou os 7 dias</li>
    <li>Verso de memória: <?= XP_PONTOS['verso'] ?> XP (cada verso também libera uma peça da armadura de Deus) · Desafio da semana: <?= XP_PONTOS['desafio'] ?> XP</li>
    <li>Cada visitante que trouxe: <?= XP_PONTOS['visitante'] ?> XP · Cada acerto no jogo: <?= XP_PONTOS['acerto'] ?> XP (até <?= XP_MAX_ACERTOS ?> por dia, contados sozinhos)</li>
    <li>4 sábados seguidos estudando: mais <?= XP_PONTOS['sequencia'] ?> XP · Máximo de <?= XP_LIMITE_SABADO ?> XP por sábado</li>
  </ul>
</details>

<?php if (!$juvenis): ?>
  <p class="painel">Nenhum juvenil ativo. <a href="juvenil.php">Cadastre os juvenis</a> primeiro.</p>
<?php else: ?>
<form method="post" class="painel">
  <?= campoCsrf() ?>
  <input type="hidden" name="acao" value="salvar">
  <input type="hidden" name="data" value="<?= e($data) ?>">
  <ul class="lista pontos">
  <?php foreach ($juvenis as $j):
      $id = (int) $j['id'];
      $n = 'j[' . $id . ']';
      $r = $resumos[$id];
      $doDia = isset($r['historico'][$data]) ? $r['historico'][$data]['pontos'] : 0;
      $img = imagemDoJuvenil($j, '../');
      $app = isset($noApp[$id]) ? $noApp[$id] : 0;
      // Dia ainda sem pontos lançados: já vem com os dias marcados no app
      $diasSel = $j['dias_estudo'] === null ? $app : (int) $j['dias_estudo'];
  ?>
    <li>
      <?php if ($img): ?><img class="avatar" src="<?= e($img) ?>" alt=""><?php else: ?><span class="avatar"><?= e(iniciais($j['nome'])) ?></span><?php endif; ?>
      <div class="info">
        <div class="nome"><?= e($j['nome']) ?></div>
        <div class="muted">Nível <?= $r['nivel'] ?> · <?= e($r['nivel_nome']) ?> · <?= $r['xp'] ?> XP<?= $registrado || $doDia ? ' · <strong>+' . $doDia . ' neste dia</strong>' : '' ?></div>
        <div class="marcas">
          <?= chip($n . '[presente]', 'Presente', $j['presente']) ?>
          <?= chip($n . '[biblia]', 'Bíblia', $j['biblia']) ?>
          <?= chip($n . '[verso]', 'Verso', $j['verso']) ?>
          <?= chip($n . '[desafio]', 'Desafio', $j['desafio']) ?>
          <select name="<?= e($n) ?>[dias]" aria-label="Dias que estudou">
            <?php for ($d = 0; $d <= 7; $d++): ?>
              <option value="<?= $d ?>"<?= $diasSel === $d ? ' selected' : '' ?>><?= $d === 0 ? 'Não estudou' : 'Estudou ' . $d . ($d === 1 ? ' dia' : ' dias') ?></option>
            <?php endfor; ?>
          </select>
          <select name="<?= e($n) ?>[visitantes]" aria-label="Visitantes que trouxe">
            <?php for ($v = 0; $v <= 5; $v++): ?>
              <option value="<?= $v ?>"<?= (int) $j['visitantes'] === $v ? ' selected' : '' ?>><?= $v === 0 ? 'Sem visitante' : $v . ($v === 1 ? ' visitante' : ' visitantes') ?></option>
            <?php endfor; ?>
          </select>
          <?php if ($app): ?><span class="selo niver" title="Dias em que marcou &quot;Estudei hoje&quot; no celular na semana antes deste sábado">No app: <?= $app ?> dia<?= $app === 1 ? '' : 's' ?></span><?php endif; ?>
          <?php if ((int) $j['acertos'] > 0): ?><span class="selo"><?= (int) $j['acertos'] ?> acerto<?= (int) $j['acertos'] === 1 ? '' : 's' ?> no jogo</span><?php endif; ?>
        </div>
      </div>
    </li>
  <?php endforeach; ?>
  </ul>
  <div class="acoes"><button type="submit">Salvar pontos de <?= e(date('d/m/Y', strtotime($data))) ?></button></div>
</form>
<?php if ($registrado): ?>
<form method="post" onsubmit="return confirm('Apagar o registro deste dia? Os pontos dele deixam de contar.');">
  <?= campoCsrf() ?>
  <input type="hidden" name="acao" value="apagar">
  <input type="hidden" name="data" value="<?= e($data) ?>">
  <button type="submit" class="perigo pequeno">Apagar o registro deste dia</button>
</form>
<?php endif; ?>
<?php endif; ?>

<section class="painel">
  <h2>Meta da turma em <?= e(xpNomeMes($meta['mes'])) ?></h2>
  <?php $pct = $meta['alvo'] ? min(100, round($meta['atual'] * 100 / $meta['alvo'])) : 0; ?>
  <div class="barra-xp"><i style="width:<?= $pct ?>%"></i></div>
  <p><strong><?= $meta['atual'] ?> de <?= $meta['alvo'] ?> XP</strong><?= $meta['premio'] !== '' ? ' · Prêmio: ' . e($meta['premio']) : '' ?></p>
  <form method="post">
    <?= campoCsrf() ?>
    <input type="hidden" name="acao" value="meta">
    <input type="hidden" name="data" value="<?= e($data) ?>">
    <input type="hidden" name="mes" value="<?= e($meta['mes']) ?>">
    <label for="alvo">XP que a turma precisa somar no mês</label>
    <input type="text" inputmode="numeric" id="alvo" name="alvo" value="<?= (int) $meta['alvo'] ?>" maxlength="6">
    <label for="premio">Prêmio da turma (aparece na TV e no celular dos juvenis)</label>
    <input type="text" id="premio" name="premio" value="<?= e($meta['premio']) ?>" maxlength="120" placeholder="Ex.: lanche especial no último sábado do mês">
    <div class="acoes"><button type="submit" class="alt">Salvar meta</button></div>
  </form>
</section>
<?php rodape();
