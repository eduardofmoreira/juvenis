<?php
/*
 * Carregado no topo de toda página PHP: configuração, conexão com o banco,
 * sessão e funções pequenas usadas em vários lugares.
 * Compatível com PHP 7.4 ou mais novo.
 */

define('RAIZ', dirname(__DIR__));

$arquivoConfig = RAIZ . '/config/config.php';
if (!is_file($arquivoConfig)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit("Falta o arquivo config/config.php. Copie config/config.exemplo.php para config/config.php e ajuste o acesso ao banco.\n");
}
$GLOBALS['CONFIG'] = require $arquivoConfig;

date_default_timezone_set(config('fuso', 'America/Sao_Paulo'));
mb_internal_encoding('UTF-8');

require __DIR__ . '/classes.php';
require __DIR__ . '/igrejas.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/dados.php';
require __DIR__ . '/licao.php';
require __DIR__ . '/lembretes.php';
require __DIR__ . '/fotos.php';
require __DIR__ . '/avatar.php';
require __DIR__ . '/xp.php';
require __DIR__ . '/layout.php';

/** Lê um valor do config/config.php. */
function config($chave, $padrao = null)
{
    return array_key_exists($chave, $GLOBALS['CONFIG']) ? $GLOBALS['CONFIG'][$chave] : $padrao;
}

/** Conexão única com o MySQL (PDO, utf8mb4, exceções ligadas). */
function db()
{
    static $pdo = null;
    if ($pdo === null) {
        $b = config('banco');
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $b['host'], $b['porta'], $b['nome']);
        $pdo = new PDO($dsn, $b['usuario'], $b['senha'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    }
    return $pdo;
}

/** Escapa texto para HTML. */
function e($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

/** Data de hoje (Y-m-d) no fuso da configuração: é o dia da chamada. */
function hoje()
{
    return date('Y-m-d');
}

function estaEmHttps()
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
}

function iniciarSessao()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', (string) (8 * 3600));
    session_name('juvenis_sessao');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => estaEmHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Token contra CSRF, um por sessão. */
function csrfToken()
{
    iniciarSessao();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfValido($token)
{
    iniciarSessao();
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function campoCsrf()
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

function redirecionar($url)
{
    header('Location: ' . $url);
    exit;
}

/** Mensagem que aparece uma vez na próxima página (depois de salvar, excluir etc.). */
function avisar($texto, $tipo = 'ok')
{
    iniciarSessao();
    $_SESSION['aviso'] = ['texto' => $texto, 'tipo' => $tipo];
}

function pegarAviso()
{
    iniciarSessao();
    $a = isset($_SESSION['aviso']) ? $_SESSION['aviso'] : null;
    unset($_SESSION['aviso']);
    return $a;
}

function responderJson($dados, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
