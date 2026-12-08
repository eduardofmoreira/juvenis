<?php
/*
 * Entrega a logo de uma igreja (?i=ID). A logo aparece na TV e no login,
 * não identifica nenhum juvenil, então não exige login. O "v" do endereço
 * muda quando a logo é trocada, então pode ficar em cache.
 */
require __DIR__ . '/../app/bootstrap.php';

$igreja = dadosDaIgreja(isset($_GET['i']) ? (int) $_GET['i'] : 0);
$caminho = $igreja ? caminhoLogo($igreja['logo']) : null;
if (!$caminho || !is_file($caminho)) {
    http_response_code(404);
    exit;
}
header('Content-Type: image/png');
header('Content-Length: ' . filesize($caminho));
header('Cache-Control: public, max-age=31536000, immutable');
header('X-Content-Type-Options: nosniff');
readfile($caminho);
