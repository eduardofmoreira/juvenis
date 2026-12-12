<?php
/*
 * Lembrete diário (Web Push) do juvenil, chamado pelo licao.js e pelo sw.js.
 *   GET  ?texto           -> {titulo, corpo} do aviso de hoje (o sw.js busca ao receber o push)
 *   POST acao=ligar       -> grava a inscrição deste aparelho (endpoint) e a hora escolhida
 *   POST acao=desligar    -> apaga a inscrição deste aparelho
 * Os POST exigem o juvenil logado e o token CSRF no cabeçalho X-CSRF-Token.
 */
require __DIR__ . '/../../app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder($dados, $codigo = 200)
{
    http_response_code($codigo);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

$eu = juvenilLogado();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['texto'])) {
        responder($eu ? textoDoLembrete() : ['titulo' => 'Hora de estudar a lição!', 'corpo' => 'Abra o Passaporte do Céu para o estudo de hoje.']);
    }
    responder(['erro' => 'Pedido inválido.'], 400);
}

if (!$eu) {
    responder(['erro' => 'Entre de novo com o seu código.'], 401);
}
if (!csrfValido(isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '')) {
    responder(['erro' => 'A página ficou aberta tempo demais. Recarregue e tente de novo.'], 403);
}

$acao = isset($_POST['acao']) ? $_POST['acao'] : '';
$endpoint = isset($_POST['endpoint']) ? trim($_POST['endpoint']) : '';
if (!endpointValido($endpoint)) {
    responder(['erro' => 'Este navegador não aceita lembretes.'], 400);
}
$hash = hash('sha256', $endpoint);

if ($acao === 'ligar') {
    $hora = isset($_POST['hora']) ? (int) $_POST['hora'] : LEMBRETE_HORA_PADRAO;
    if (!in_array($hora, LEMBRETE_HORAS, true)) {
        $hora = LEMBRETE_HORA_PADRAO;
    }
    db()->prepare('INSERT INTO lembretes (juvenil_id, endpoint, endpoint_hash, hora) VALUES (?, ?, ?, ?)
                   ON DUPLICATE KEY UPDATE juvenil_id = VALUES(juvenil_id), endpoint = VALUES(endpoint), hora = VALUES(hora)')
        ->execute([$eu['id'], $endpoint, $hash, $hora]);
    responder(['ok' => true, 'hora' => $hora]);
}
if ($acao === 'desligar') {
    db()->prepare('DELETE FROM lembretes WHERE endpoint_hash = ? AND juvenil_id = ?')->execute([$hash, $eu['id']]);
    responder(['ok' => true]);
}
responder(['erro' => 'Pedido inválido.'], 400);
