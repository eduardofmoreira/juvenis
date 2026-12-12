<?php
/* Administrador geral: cadastrar, editar, desativar ou excluir uma igreja (base). */
require __DIR__ . '/../../app/bootstrap.php';

$usuario = exigirAdmin('../entrar.php');

$id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;
$igreja = ['id' => 0, 'campo' => 'ACP', 'nome' => '', 'base' => '', 'cidade' => '', 'uf' => '', 'responsavel' => '',
           'telefone' => '', 'email' => '', 'logo' => null, 'ativo' => 1];
if ($id) {
    $st = db()->prepare('SELECT * FROM igrejas WHERE id = ?');
    $st->execute([$id]);
    $igreja = $st->fetch();
    if (!$igreja) {
        avisar('Essa igreja não existe mais.', 'erro');
        redirecionar('igrejas.php');
    }
}
// Cada igreja tem as duas classes (Pré-adolescentes e Adolescentes): conta os cadastrados de cada uma
$porClasse = array_fill_keys(array_keys(CLASSES), 0);
$st = db()->prepare('SELECT classe, COUNT(*) AS total FROM juvenis WHERE igreja_id = ? GROUP BY classe');
$st->execute([$id]);
foreach ($st as $l) {
    if (isset($porClasse[$l['classe']])) {
        $porClasse[$l['classe']] = (int) $l['total'];
    }
}
$totalJuvenis = array_sum($porClasse);

$erros = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = isset($_POST['acao']) ? $_POST['acao'] : '';
    if (!$_POST && !empty($_SERVER['CONTENT_LENGTH'])) {
        $erros[] = 'A logo é grande demais para o servidor. Envie uma imagem menor.';
    } elseif (!csrfValido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erros[] = 'A página ficou aberta tempo demais. Envie de novo.';
    } elseif ($acao === 'excluir' && $id) {
        if ($totalJuvenis) {
            $erros[] = 'Esta igreja tem juvenis cadastrados. Desative-a em vez de excluir.';
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            // Sem juvenis, sobram só registros vazios da turma
            foreach (['visitantes', 'aulas', 'metas'] as $tabela) {
                $pdo->prepare("DELETE FROM $tabela WHERE igreja_id = ?")->execute([$id]);
            }
            $pdo->prepare("DELETE FROM usuarios WHERE igreja_id = ? AND papel <> 'admin'")->execute([$id]);
            $pdo->prepare('DELETE FROM igrejas WHERE id = ?')->execute([$id]);
            $pdo->commit();
            apagarLogo($igreja['logo']);
            avisar(nomeDaIgreja($igreja) . ' foi excluída, com os logins dos professores dela.');
            redirecionar('igrejas.php');
        }
    } else {
        foreach (['campo' => 20, 'nome' => 120, 'base' => 120, 'cidade' => 80, 'responsavel' => 100, 'telefone' => 30, 'email' => 150] as $campo => $max) {
            $igreja[$campo] = mb_substr(trim(preg_replace('/\s+/u', ' ', isset($_POST[$campo]) ? (string) $_POST[$campo] : '')), 0, $max);
        }
        $igreja['campo'] = mb_strtoupper($igreja['campo']);
        $igreja['email'] = mb_strtolower($igreja['email']);
        $uf = strtoupper(isset($_POST['uf']) ? (string) $_POST['uf'] : '');
        $igreja['uf'] = in_array($uf, UFS, true) ? $uf : '';
        $igreja['ativo'] = !empty($_POST['ativo']) ? 1 : 0;

        if (mb_strlen($igreja['nome']) < 2) {
            $erros[] = 'Digite o nome da igreja.';
        }
        if (mb_strlen($igreja['base']) < 2) {
            $erros[] = 'Digite o nome da base.';
        }
        if ($igreja['email'] !== '' && !filter_var($igreja['email'], FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'O e-mail do líder não parece válido.';
        }
        if (!$erros) {
            $st = db()->prepare('SELECT id FROM igrejas WHERE campo = ? AND nome = ? AND base = ? AND id <> ?');
            $st->execute([$igreja['campo'], $igreja['nome'], $igreja['base'], $id]);
            if ($st->fetchColumn()) {
                $erros[] = 'Já existe essa base nessa igreja e nesse campo.';
            }
        }
        $novaLogo = null;
        if (!$erros) {
            list($novaLogo, $erroLogo) = salvarLogo(isset($_FILES['logo']) ? $_FILES['logo'] : null);
            if ($erroLogo) {
                $erros[] = $erroLogo;
            }
        }
        if (!$erros) {
            $logoAntiga = $igreja['logo'];
            $logo = $novaLogo ?: (!empty($_POST['remover_logo']) ? null : $logoAntiga);
            $valores = [$igreja['campo'], $igreja['nome'], $igreja['base'], $igreja['cidade'], $igreja['uf'],
                        $igreja['responsavel'], $igreja['telefone'], $igreja['email'], $logo, $igreja['ativo']];
            $eraNova = !$id;
            if ($id) {
                $valores[] = $id;
                db()->prepare('UPDATE igrejas SET campo = ?, nome = ?, base = ?, cidade = ?, uf = ?, responsavel = ?,
                                      telefone = ?, email = ?, logo = ?, ativo = ? WHERE id = ?')->execute($valores);
            } else {
                db()->prepare('INSERT INTO igrejas (campo, nome, base, cidade, uf, responsavel, telefone, email, logo, ativo)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute($valores);
                $id = (int) db()->lastInsertId();
            }
            if ($logoAntiga && $logoAntiga !== $logo) {
                apagarLogo($logoAntiga);
            }
            avisar(nomeDaIgreja($igreja) . ($eraNova ? ' foi cadastrada. Agora crie o login do professor dela.' : ' foi atualizada.'));
            redirecionar('igreja.php?id=' . $id);
        }
    }
}

$professores = [];
if ($id) {
    $st = db()->prepare('SELECT id, nome, login, classe, papel, ativo FROM usuarios WHERE igreja_id = ? ORDER BY ativo DESC, nome');
    $st->execute([$id]);
    $professores = $st->fetchAll();
}

$titulo = $id ? 'Ficha da igreja' : 'Nova igreja';
cabecalho($titulo, '../', $usuario);
?>
<p><a href="igrejas.php">← Voltar para as igrejas</a></p>
<h1><?= e($titulo) ?></h1>
<?php mostrarErros($erros); ?>

<form method="post" enctype="multipart/form-data" class="painel" action="igreja.php<?= $id ? '?id=' . $id : '' ?>">
  <?= campoCsrf() ?>
  <input type="hidden" name="MAX_FILE_SIZE" value="<?= FOTO_MAX_BYTES ?>">

  <div class="colunas">
    <div>
      <label for="campo">Campo</label>
      <input type="text" id="campo" name="campo" value="<?= e($igreja['campo']) ?>" maxlength="20" placeholder="ACP">
      <p class="dica">Sigla da associação ou missão (ex.: ACP).</p>
    </div>
    <div>
      <label for="nome">Nome da igreja</label>
      <input type="text" id="nome" name="nome" value="<?= e($igreja['nome']) ?>" maxlength="120" required>
    </div>
  </div>

  <label for="base">Nome da base</label>
  <input type="text" id="base" name="base" value="<?= e($igreja['base']) ?>" maxlength="120" required>
  <p class="dica">Aparece no topo da plataforma e na TV.</p>

  <div class="colunas">
    <div>
      <label for="cidade">Cidade</label>
      <input type="text" id="cidade" name="cidade" value="<?= e($igreja['cidade']) ?>" maxlength="80">
    </div>
    <div>
      <label for="uf">Estado</label>
      <select id="uf" name="uf">
        <option value="">—</option>
        <?php foreach (UFS as $uf): ?><option<?= $uf === $igreja['uf'] ? ' selected' : '' ?>><?= $uf ?></option><?php endforeach; ?>
      </select>
    </div>
  </div>

  <h2 style="margin-top:24px">Líder da base</h2>
  <label for="responsavel">Nome</label>
  <input type="text" id="responsavel" name="responsavel" value="<?= e($igreja['responsavel']) ?>" maxlength="100">
  <div class="colunas">
    <div>
      <label for="telefone">Telefone</label>
      <input type="tel" id="telefone" name="telefone" value="<?= e($igreja['telefone']) ?>" maxlength="30" placeholder="(41) 99999-9999">
    </div>
    <div>
      <label for="email">E-mail</label>
      <input type="email" id="email" name="email" value="<?= e($igreja['email']) ?>" maxlength="150">
    </div>
  </div>

  <label for="logo">Logo da base</label>
  <div class="foto-atual">
    <?php $logo = $igreja['logo'] && $igreja['ativo'] ? logoDaIgreja($igreja, '../') : null; if ($logo): ?>
      <img class="logo-ficha" src="<?= e($logo) ?>" alt="Logo atual">
    <?php endif; ?>
    <div>
      <input type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/webp,image/gif">
      <p class="dica">PNG com fundo transparente fica melhor. Ela aparece na tela inicial e no Modo TV.</p>
      <?php if ($igreja['logo']): ?>
        <label class="check"><input type="checkbox" name="remover_logo" value="1"> Remover a logo</label>
      <?php endif; ?>
    </div>
  </div>

  <label class="check"><input type="checkbox" name="ativo" value="1"<?= $igreja['ativo'] ? ' checked' : '' ?>> Igreja ativa (os professores e os juvenis das duas classes conseguem entrar)</label>

  <div class="acoes"><button type="submit"><?= $id ? 'Salvar' : 'Cadastrar' ?></button></div>
</form>

<?php if ($id): ?>
<section class="painel">
  <div class="barra">
    <h2 style="margin:0">Professores desta igreja</h2>
    <a class="btn pequeno" href="usuario.php?igreja=<?= $id ?>&amp;de=igreja">+ Novo professor</a>
  </div>
  <?php if (!$professores): ?>
    <p>Ninguém ainda. Cadastre os professores da Escola Sabatina para eles entrarem na plataforma.</p>
  <?php else: ?>
  <ul class="lista">
    <?php foreach ($professores as $p): ?>
    <li>
      <div class="info">
        <div class="nome"><?= e($p['nome']) ?><?php if ($p['papel'] === 'admin'): ?><span class="selo niver">Admin</span><?php endif; ?><?php if (!(int) $p['ativo']): ?><span class="selo">Inativo</span><?php endif; ?></div>
        <div class="muted">Usuário: <?= e($p['login']) ?> · <?= e($p['classe'] ? nomeDaClasse($p['classe']) : 'As duas classes') ?></div>
      </div>
      <a class="btn alt pequeno" href="usuario.php?id=<?= (int) $p['id'] ?>&amp;de=igreja">Editar</a>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>

<section class="painel">
  <h2>Classes desta igreja</h2>
  <p class="muted">A igreja tem as duas classes, cada uma com a sua turma, chamada e ranking. Para ver, cadastrar ou editar os juvenis, abra a Turma da classe.</p>
  <ul class="lista">
    <?php foreach (CLASSES as $c => $info): $n = $porClasse[$c]; ?>
    <li>
      <div class="info">
        <div class="nome"><?= e($info['nome']) ?></div>
        <div class="muted"><?= $n ? $n . ' cadastrado' . ($n === 1 ? '' : 's') : 'Ninguém cadastrado ainda' ?></div>
      </div>
      <?php if ($igreja['ativo']): ?>
      <form method="post" action="../igreja.php" style="margin:0">
        <?= campoCsrf() ?>
        <input type="hidden" name="volta" value="<?= e(dirname($_SERVER['SCRIPT_NAME']) . '/') ?>">
        <input type="hidden" name="classe" value="<?= e($c) ?>">
        <button type="submit" class="pequeno" name="igreja" value="<?= $id ?>">Abrir a Turma</button>
      </form>
      <?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
</section>

<?php if (!$totalJuvenis): ?>
<form method="post" class="painel" action="igreja.php?id=<?= $id ?>" onsubmit="return confirm('Excluir esta igreja e os logins dos professores dela?')">
  <?= campoCsrf() ?>
  <input type="hidden" name="acao" value="excluir">
  <p class="muted">A igreja ainda não tem juvenis cadastrados em nenhuma das duas classes, então pode ser excluída.</p>
  <button type="submit" class="perigo">Excluir esta igreja</button>
</form>
<?php endif; ?>
<?php endif; ?>
<?php rodape();
