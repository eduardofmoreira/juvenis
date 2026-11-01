<?php
/*
 * Desenha um avatar a partir do código (?a=genero.pele.cabelo...). Não guarda nada
 * nem identifica ninguém, então não exige login e pode ficar em cache para sempre.
 */
define('RAIZ', dirname(__DIR__));
require RAIZ . '/app/avatar.php';

$a = avatarLer(isset($_GET['a']) ? $_GET['a'] : '');
if (!$a) {
    http_response_code(404);
    exit;
}
header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: public, max-age=31536000, immutable');
header('X-Content-Type-Options: nosniff');
echo avatarSvg($a);
