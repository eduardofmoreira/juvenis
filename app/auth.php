<?php
/*
 * Login dos professores. A sessão dura enquanto o navegador estiver aberto.
 * "Manter conectado" grava um cookie (seletor:validador) e o hash do validador
 * na tabela acessos_lembrados, para a TV não pedir senha toda semana.
 */

const COOKIE_LEMBRAR = 'juvenis_lembrar';

/**
 * Usuário logado (id, nome, login, classe, igreja_id, papel) ou null.
 * classe = null é professor das duas classes. papel = 'admin' é o administrador geral.
 */
function usuarioLogado()
{
    iniciarSessao();
    if (!empty($_SESSION['usuario'])) {
        // Recarrega do banco a cada página: quem foi desativado ou excluído sai na hora,
        // e mudanças de nome, classe ou igreja valem sem precisar entrar de novo
        $u = usuarioPeloId($_SESSION['usuario']['id']);
        if (!$u) {
            unset($_SESSION['usuario']);
            return null;
        }
        guardarNaSessao($u);
        return $_SESSION['usuario'];
    }
    $usuario = entrarPeloCookie();
    if ($usuario) {
        guardarNaSessao($usuario);
    }
    return $usuario;
}

/**
 * Páginas HTML: manda para o login se ninguém estiver logado e, se o professor
 * é das duas classes e ainda não escolheu uma neste aparelho, para a escolha da classe.
 */
function exigirLogin($urlEntrar)
{
    $u = usuarioLogado();
    $volta = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
    $volta = $volta !== '' ? '?volta=' . rawurlencode($volta) : '';
    if (!$u) {
        redirecionar($urlEntrar . $volta);
    }
    if (!igrejaAtual()) {
        redirecionar(dirname($urlEntrar) . '/igreja.php' . $volta);
    }
    if (!classeAtual()) {
        redirecionar(dirname($urlEntrar) . '/classe.php' . $volta);
    }
    return $u;
}

/** Confere usuário e senha. Devolve o usuário ou null. */
function conferirSenha($login, $senha)
{
    $st = db()->prepare('SELECT id, nome, login, classe, igreja_id, papel, ativo, senha_hash FROM usuarios WHERE login = ?');
    $st->execute([mb_strtolower(trim($login))]);
    $u = $st->fetch();
    if (!$u || !password_verify($senha, $u['senha_hash']) || !podeEntrar($u)) {
        return null;
    }
    if (password_needs_rehash($u['senha_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')
            ->execute([password_hash($senha, PASSWORD_DEFAULT), $u['id']]);
    }
    unset($u['senha_hash']);
    return $u;
}

/** Só entra quem está ativo. O professor precisa ainda que a igreja dele exista e esteja ativa. */
function podeEntrar(array $u)
{
    if (isset($u['ativo']) && !(int) $u['ativo']) {
        return false;
    }
    return ehAdmin($u) || dadosDaIgreja(isset($u['igreja_id']) ? $u['igreja_id'] : 0);
}

/** Senha provisória fácil de ditar: 10 letras e números, sem os que se confundem (0/O, 1/l/I). */
function gerarSenha()
{
    $letras = 'abcdefghjkmnpqrstuvwxyz23456789';
    $senha = '';
    for ($i = 0; $i < 10; $i++) {
        $senha .= $letras[random_int(0, strlen($letras) - 1)];
    }
    return $senha;
}

function usuarioPeloId($id)
{
    $st = db()->prepare('SELECT id, nome, login, classe, igreja_id, papel, ativo FROM usuarios WHERE id = ?');
    $st->execute([(int) $id]);
    $u = $st->fetch();
    return $u && podeEntrar($u) ? $u : null;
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
        'id'     => (int) $usuario['id'],
        'nome'   => $usuario['nome'],
        'login'  => $usuario['login'],
        'classe' => classeValida(isset($usuario['classe']) ? $usuario['classe'] : null),
        'igreja_id' => !empty($usuario['igreja_id']) ? (int) $usuario['igreja_id'] : null,
        'papel'  => isset($usuario['papel']) && $usuario['papel'] === 'admin' ? 'admin' : 'professor',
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
        'SELECT a.validador_hash, a.expira_em, u.id, u.nome, u.login, u.classe, u.igreja_id, u.papel, u.ativo
           FROM acessos_lembrados a JOIN usuarios u ON u.id = a.usuario_id
          WHERE a.seletor = ?'
    );
    $st->execute([$seletor]);
    $linha = $st->fetch();
    if (!$linha || strtotime($linha['expira_em']) < time()
        || !hash_equals($linha['validador_hash'], hash('sha256', $validador)) || !podeEntrar($linha)) {
        gravarCookie(COOKIE_LEMBRAR, '', time() - 3600);
        return null;
    }
    session_regenerate_id(true);
    unset($linha['validador_hash'], $linha['expira_em']);
    return $linha;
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

/* ---------- Acesso dos juvenis (área "eu/") ----------
 * Sem senha: o professor gera um código de 8 letras no cadastro do juvenil
 * (fica guardado só o sha256). O código vale até o professor gerar outro.
 * O cookie juvenis_eu guarda o código para o celular não pedir de novo.
 */

const COOKIE_JUVENIL = 'juvenis_eu';
const CODIGO_LETRAS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // sem O/0, I/1, L

function codigoNormalizar($codigo)
{
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $codigo));
}

/** Gera um código novo para o juvenil (o antigo deixa de valer). Devolve "ABCD-EF23". */
function gerarCodigoJuvenil($juvenilId)
{
    $n = strlen(CODIGO_LETRAS);
    do {
        $c = '';
        for ($i = 0; $i < 8; $i++) {
            $c .= CODIGO_LETRAS[random_int(0, $n - 1)];
        }
        $st = db()->prepare('SELECT 1 FROM juvenis WHERE codigo_hash = ?');
        $st->execute([hash('sha256', $c)]);
    } while ($st->fetchColumn());
    db()->prepare('UPDATE juvenis SET codigo_hash = ? WHERE id = ?')->execute([hash('sha256', $c), $juvenilId]);
    // Código novo desconecta os aparelhos: os lembretes deles também param
    db()->prepare('DELETE FROM lembretes WHERE juvenil_id = ?')->execute([$juvenilId]);
    // A loja veste o avatar: quem ainda não tem um ganha um sorteado
    db()->prepare('UPDATE juvenis SET avatar = ? WHERE id = ? AND (avatar IS NULL OR avatar = \'\')')->execute([avatarSortear(), $juvenilId]);
    return substr($c, 0, 4) . '-' . substr($c, 4);
}

function juvenilPeloCodigo($codigo)
{
    $c = codigoNormalizar($codigo);
    if (strlen($c) !== 8) {
        return null;
    }
    $st = db()->prepare(
        'SELECT j.id, j.nome, j.classe, j.igreja_id FROM juvenis j JOIN igrejas i ON i.id = j.igreja_id AND i.ativo = 1
          WHERE j.codigo_hash = ? AND j.ativo = 1'
    );
    $st->execute([hash('sha256', $c)]);
    return $st->fetch() ?: null;
}

/** Juvenil logado na área "eu/" ({id, nome, classe, igreja_id}) ou null. */
function juvenilLogado()
{
    $j = juvenilDaSessao();
    if ($j) {
        usarClasse($j['classe']); // a área do juvenil mostra só a classe e a igreja dele
        usarIgreja($j['igreja_id']);
    }
    return $j;
}

function juvenilDaSessao()
{
    iniciarSessao();
    if (!empty($_SESSION['juvenil_id'])) {
        $st = db()->prepare(
            'SELECT j.id, j.nome, j.classe, j.igreja_id, j.codigo_hash FROM juvenis j
               JOIN igrejas i ON i.id = j.igreja_id AND i.ativo = 1
              WHERE j.id = ? AND j.ativo = 1'
        );
        $st->execute([$_SESSION['juvenil_id']]);
        $j = $st->fetch();
        // Código trocado pelo professor = sai de todos os aparelhos
        if ($j && hash_equals((string) $j['codigo_hash'], (string) (isset($_SESSION['juvenil_codigo']) ? $_SESSION['juvenil_codigo'] : ''))) {
            return ['id' => (int) $j['id'], 'nome' => $j['nome'], 'classe' => $j['classe'], 'igreja_id' => (int) $j['igreja_id']];
        }
        unset($_SESSION['juvenil_id'], $_SESSION['juvenil_codigo']);
    }
    if (!empty($_COOKIE[COOKIE_JUVENIL])) {
        $j = juvenilPeloCodigo($_COOKIE[COOKIE_JUVENIL]);
        if ($j) {
            session_regenerate_id(true);
            $_SESSION['juvenil_id'] = (int) $j['id'];
            $_SESSION['juvenil_codigo'] = hash('sha256', codigoNormalizar($_COOKIE[COOKIE_JUVENIL]));
            return ['id' => (int) $j['id'], 'nome' => $j['nome'], 'classe' => $j['classe'], 'igreja_id' => (int) $j['igreja_id']];
        }
        gravarCookie(COOKIE_JUVENIL, '', time() - 3600);
    }
    return null;
}

function exigirJuvenil($urlEntrar)
{
    $j = juvenilLogado();
    if (!$j) {
        redirecionar($urlEntrar);
    }
    return $j;
}

/** Entra com o código. Devolve o juvenil ou null (com espera crescente depois de 5 erros). */
function entrarJuvenil($codigo)
{
    iniciarSessao();
    $erros = isset($_SESSION['erros_codigo']) ? (int) $_SESSION['erros_codigo'] : 0;
    if ($erros >= 5) {
        sleep(min(5, $erros - 4));
    }
    $j = juvenilPeloCodigo($codigo);
    if (!$j) {
        $_SESSION['erros_codigo'] = $erros + 1;
        return null;
    }
    session_regenerate_id(true);
    unset($_SESSION['erros_codigo']);
    $c = codigoNormalizar($codigo);
    $_SESSION['juvenil_id'] = (int) $j['id'];
    $_SESSION['juvenil_codigo'] = hash('sha256', $c);
    gravarCookie(COOKIE_JUVENIL, $c, time() + 180 * 86400);
    usarClasse($j['classe']);
    usarIgreja($j['igreja_id']);
    return ['id' => (int) $j['id'], 'nome' => $j['nome'], 'classe' => $j['classe'], 'igreja_id' => (int) $j['igreja_id']];
}

function sairJuvenil()
{
    iniciarSessao();
    unset($_SESSION['juvenil_id'], $_SESSION['juvenil_codigo']);
    gravarCookie(COOKIE_JUVENIL, '', time() - 3600);
}
