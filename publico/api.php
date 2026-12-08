<?php
/*
 * API da plataforma (chamada pelo JS com XMLHttpRequest, que a TV de 2017 entende).
 * Sempre POST, com o cabeçalho X-CSRF-Token. Responde {ok: true, ...} ou {ok: false, erro}.
 *
 *   ?acao=presenca           tipo=juvenil|visitante, id, presente=0|1
 *   ?acao=visitante          nome            -> {id, nome}
 *   ?acao=visitante_remover  id
 *   ?acao=acerto             id   (acerto no jogo: vale XP, ver app/xp.php)
 */
require __DIR__ . '/../app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(['ok' => false, 'erro' => 'Use POST.'], 405);
}
if (!usuarioLogado()) {
    responderJson(['ok' => false, 'erro' => 'Entre de novo na plataforma.'], 401);
}
$token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
if (!csrfValido($token)) {
    responderJson(['ok' => false, 'erro' => 'Recarregue a página e tente de novo.'], 403);
}

$igreja = igrejaAtual();
$classe = classeAtual();
if (!$igreja || !$classe) {
    responderJson(['ok' => false, 'erro' => 'Escolha a igreja e a classe e abra a plataforma de novo.'], 409);
}

$acao = isset($_GET['acao']) ? $_GET['acao'] : '';
$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$dia = hoje();

try {
    switch ($acao) {
        case 'presenca':
            $presente = !empty($_POST['presente']) ? 1 : 0;
            $tipo = isset($_POST['tipo']) ? $_POST['tipo'] : '';
            if ($tipo === 'juvenil') {
                $st = db()->prepare('SELECT 1 FROM juvenis WHERE id = ? AND ativo = 1 AND igreja_id = ? AND classe = ?');
                $st->execute([$id, $igreja, $classe]);
                if (!$st->fetchColumn()) {
                    responderJson(['ok' => false, 'erro' => 'Juvenil não encontrado.'], 404);
                }
                db()->prepare(
                    'INSERT INTO presencas (data, juvenil_id, presente) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE presente = VALUES(presente)'
                )->execute([$dia, $id, $presente]);
            } elseif ($tipo === 'visitante') {
                $st = db()->prepare('UPDATE visitantes SET presente = ? WHERE id = ? AND data = ? AND igreja_id = ? AND classe = ?');
                $st->execute([$presente, $id, $dia, $igreja, $classe]);
            } else {
                responderJson(['ok' => false, 'erro' => 'Tipo inválido.'], 400);
            }
            responderJson(['ok' => true]);
            break;

        case 'visitante':
            $nome = limparNome(isset($_POST['nome']) ? $_POST['nome'] : '');
            if (mb_strlen($nome) < 2) {
                responderJson(['ok' => false, 'erro' => 'Digite o nome do visitante.'], 400);
            }
            $st = db()->prepare('SELECT 1 FROM juvenis WHERE nome = ? AND ativo = 1 AND igreja_id = ? AND classe = ?');
            $st->execute([$nome, $igreja, $classe]);
            if ($st->fetchColumn()) {
                responderJson(['ok' => false, 'erro' => 'Já existe um juvenil cadastrado com esse nome.'], 409);
            }
            $st = db()->prepare('SELECT id FROM visitantes WHERE data = ? AND igreja_id = ? AND classe = ? AND nome = ?');
            $st->execute([$dia, $igreja, $classe, $nome]);
            $existente = $st->fetchColumn();
            if ($existente) {
                db()->prepare('UPDATE visitantes SET presente = 1 WHERE id = ?')->execute([$existente]);
                responderJson(['ok' => true, 'id' => (int) $existente, 'nome' => $nome]);
            }
            db()->prepare('INSERT INTO visitantes (igreja_id, data, classe, nome) VALUES (?, ?, ?, ?)')->execute([$igreja, $dia, $classe, $nome]);
            responderJson(['ok' => true, 'id' => (int) db()->lastInsertId(), 'nome' => $nome]);
            break;

        case 'visitante_remover':
            db()->prepare('DELETE FROM visitantes WHERE id = ? AND data = ? AND igreja_id = ? AND classe = ?')->execute([$id, $dia, $igreja, $classe]);
            responderJson(['ok' => true]);
            break;

        case 'acerto':
            // Acerto no jogo: vale XP para juvenis cadastrados (visitantes não pontuam)
            $st = db()->prepare('SELECT 1 FROM juvenis WHERE id = ? AND ativo = 1 AND igreja_id = ? AND classe = ?');
            $st->execute([$id, $igreja, $classe]);
            if (!$st->fetchColumn()) {
                responderJson(['ok' => false, 'erro' => 'Juvenil não encontrado.'], 404);
            }
            xpAcerto($id);
            responderJson(['ok' => true]);
            break;

        default:
            responderJson(['ok' => false, 'erro' => 'Ação desconhecida.'], 400);
    }
} catch (PDOException $ex) {
    error_log('[juvenis api] ' . $ex->getMessage());
    responderJson(['ok' => false, 'erro' => 'Erro no banco de dados.'], 500);
}
