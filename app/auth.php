<?php
/*
 * Login dos professores. A sessão dura enquanto o navegador estiver aberto.
 * "Manter conectado" grava um cookie (seletor:validador) e o hash do validador
 * na tabela acessos_lembrados, para a TV não pedir senha toda semana.
 */

const COOKIE_LEMBRAR = 'juvenis_lembrar';

/** Usuário logado (id, nome, login) ou null. */
function usuarioLogado()
{
    iniciarSessao();
    if (!empty($_SESSION['usuario'])) {
        return $_SESSION['usuario'];
    }
    $usuario = entrarPeloCookie();
    if ($usuario) {
        guardarNaSessao($usuario);
    }
    return $usuario;
}

/** Páginas HTML: manda para o login se ninguém estiver logado. */
function exigirLogin($urlEntrar)
{
    $u = usuarioLogado();
    if (!$u) {
        $volta = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
        redirecionar($urlEntrar . ($volta !== '' ? '?volta=' . rawurlencode($volta) : ''));
    }
    return $u;
}

/** Confere usuário e senha. Devolve o usuário ou null. */
function conferirSenha($login, $senha)
{
    $st = db()->prepare('SELECT id, nome, login, senha_hash FROM usuarios WHERE login = ?');
    $st->execute([mb_strtolower(trim($login))]);
    $u = $st->fetch();
    if (!$u || !password_verify($senha, $u['senha_hash'])) {
        return null;
    }
    if (password_needs_rehash($u['senha_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')
            ->execute([password_hash($senha, PASSWORD_DEFAULT), $u['id']]);
    }
    unset($u['senha_hash']);
    return $u;
}

function entrarComo(array $usuario, $lembrar)
{
    iniciarSessao();
    session_regenerate_id(true);
    guardarNaSessao($usuario);
    if ($lembrar) {
        criarCookieLembrar((int) $usuario['id']);
    }
}

function sairDaConta()
{
    iniciarSessao();
    if (!empty($_COOKIE[COOKIE_LEMBRAR])) {
        $partes = explode(':', $_COOKIE[COOKIE_LEMBRAR], 2);
        db()->prepare('DELETE FROM acessos_lembrados WHERE seletor = ?')->execute([$partes[0]]);
        gravarCookie(COOKIE_LEMBRAR, '', time() - 3600);
    }
    $_SESSION = [];
    session_destroy();
    gravarCookie(session_name(), '', time() - 3600);
}

function guardarNaSessao(array $usuario)
{
    $_SESSION['usuario'] = [
        'id'    => (int) $usuario['id'],
        'nome'  => $usuario['nome'],
        'login' => $usuario['login'],
    ];
}

function criarCookieLembrar($usuarioId)
{
    $seletor = bin2hex(random_bytes(12));
    $validador = bin2hex(random_bytes(32));
    $dias = (int) config('dias_lembrar', 365);
    $expira = time() + $dias * 86400;
    db()->exec('DELETE FROM acessos_lembrados WHERE expira_em < NOW()');
    db()->prepare('INSERT INTO acessos_lembrados (usuario_id, seletor, validador_hash, expira_em) VALUES (?, ?, ?, ?)')
        ->execute([$usuarioId, $seletor, hash('sha256', $validador), date('Y-m-d H:i:s', $expira)]);
    gravarCookie(COOKIE_LEMBRAR, $seletor . ':' . $validador, $expira);
}

function entrarPeloCookie()
{
    if (empty($_COOKIE[COOKIE_LEMBRAR]) || strpos($_COOKIE[COOKIE_LEMBRAR], ':') === false) {
        return null;
    }
    list($seletor, $validador) = explode(':', $_COOKIE[COOKIE_LEMBRAR], 2);
    $st = db()->prepare(
        'SELECT a.validador_hash, a.expira_em, u.id, u.nome, u.login
           FROM acessos_lembrados a JOIN usuarios u ON u.id = a.usuario_id
          WHERE a.seletor = ?'
    );
    $st->execute([$seletor]);
    $linha = $st->fetch();
    if (!$linha || strtotime($linha['expira_em']) < time()
        || !hash_equals($linha['validador_hash'], hash('sha256', $validador))) {
        gravarCookie(COOKIE_LEMBRAR, '', time() - 3600);
        return null;
    }
    session_regenerate_id(true);
    return ['id' => $linha['id'], 'nome' => $linha['nome'], 'login' => $linha['login']];
}

function gravarCookie($nome, $valor, $expira)
{
    setcookie($nome, $valor, [
        'expires'  => $expira,
        'path'     => '/',
        'secure'   => estaEmHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/** Endereço de retorno depois do login: só caminhos do próprio site. */
function voltaSegura($volta, $padrao)
{
    if (!is_string($volta) || $volta === '' || $volta[0] !== '/' || strpos($volta, '//') === 0
        || strpos($volta, '\\') !== false || preg_match('/[\r\n]/', $volta)) {
        return $padrao;
    }
    return $volta;
}
