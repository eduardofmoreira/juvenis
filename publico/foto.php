<?php
/* Entrega a foto de um juvenil, só para quem está logado na igreja dele. */
require __DIR__ . '/../app/bootstrap.php';

if (!usuarioLogado() || !igrejaAtual()) {
    http_response_code(403);
    exit;
}
$nome = isset($_GET['f']) ? (string) $_GET['f'] : '';
$caminho = caminhoFoto($nome);
if (!$caminho || !is_file($caminho)) {
    http_response_code(404);
    exit;
}
$st = db()->prepare('SELECT 1 FROM juvenis WHERE foto = ? AND igreja_id = ?');
$st->execute([$nome, igrejaAtual()]);
if (!$st->fetchColumn()) {
    http_response_code(403);
    exit;
}
// O nome do arquivo muda quando a foto é trocada, então pode ficar em cache.
header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($caminho));
header('Cache-Control: private, max-age=2592000');
header('X-Content-Type-Options: nosniff');
readfile($caminho);
