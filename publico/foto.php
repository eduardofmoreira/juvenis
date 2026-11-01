<?php
/* Entrega a foto de um juvenil, só para quem está logado. */
require __DIR__ . '/../app/bootstrap.php';

if (!usuarioLogado()) {
    http_response_code(403);
    exit;
}
$caminho = caminhoFoto(isset($_GET['f']) ? $_GET['f'] : '');
if (!$caminho || !is_file($caminho)) {
    http_response_code(404);
    exit;
}
// O nome do arquivo muda quando a foto é trocada, então pode ficar em cache.
header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($caminho));
header('Cache-Control: private, max-age=2592000');
header('X-Content-Type-Options: nosniff');
readfile($caminho);
