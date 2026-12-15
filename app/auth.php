<?php
/*
 * Login dos professores. A sessão dura enquanto o navegador estiver aberto e cai
 * depois de MINUTOS_INATIVO sem uso: cada vez que alguém abre a plataforma ou o
 * painel, o usuário e a senha são pedidos de novo.
 * O antigo "manter conectado" (cookie juvenis_lembrar + tabela acessos_lembrados)
 * não vale mais: o cookie que ainda estiver no aparelho é apagado.
 */

const COOKIE_LEMBRAR = 'juvenis_lembrar';
const MINUTOS_INATIVO = 180;

/**
 * Usuário logado (id, nome, login, classe, igreja_id, papel) ou null.
 * classe = null é professor das duas classes. papel = 'admin' é o administrador geral.
 */
function usuarioLogado()
{
    iniciarSessao();
    esquecerAparelho();
    if (!empty($_SESSION['usuario'])) {
        // Parado tempo demais (TV esquecida ligada, computador emprestado): pede a senha de novo
        $visto = isset($_SESSION['usuario_visto']) ? (int) $_SESSION['usuario_visto'] : 0;
        if ($visto && time() - $visto > (int) config('minutos_inativo', MINUTOS_INATIVO) * 60) {
            unset($_SESSION['usuario'], $_SESSION['usuario_visto']);
            return null;
        }
        $_SESSION['usuario_visto'] = time();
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
    return null;
}

/** Apaga o cookie do antigo "manter conectado" (e o registro dele no banco), se o aparelho ainda tiver um. */
function esquecerAparelho()
{
    if (empty($_COOKIE[COOKIE_LEMBRAR])) {
        return;
    }
    $partes = explode(':', $_COOKIE[COOKIE_LEMBRAR], 2);
    db()->prepare('DELETE FROM acessos_lembrados WHERE seletor = ?')->execute([$partes[0]]);
    gravarCookie(COOKIE_LEMBRAR, '', time() - 3600);
    unset($_COOKIE[COOKIE_LEMBRAR]);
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

function entrarComo(array $usuario)
{
    iniciarSessao();
    session_regenerate_id(true);
    guardarNaSessao($usuario);
    $_SESSION['usuario_visto'] = time();
}

function sairDaConta()
{
    iniciarSessao();
    esquecerAparelho();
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

/**
 * Endereço completo da pasta publico/ (com https:// e o domínio), a partir de qualquer
 * página do painel ou da área do juvenil. Ex.: https://ma.adapteme.com.br/
 */
function enderecoPublico()
{
    $caminho = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
    $caminho = preg_replace('#(admin|eu)/[^/]*$#', '', $caminho);
    $caminho = preg_replace('#[^/]*$#', '', $caminho);
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    return (estaEmHttps() ? 'https' : 'http') . '://' . $host . $caminho;
}

/**
 * Link pessoal do juvenil: entra na área dele com o código e abre o editor do avatar.
 * O código vai no endereço, então o link vale até o professor gerar outro código.
 */
function linkDoAvatar($codigo)
{
    return enderecoPublico() . 'eu/entrar.php?c=' . rawurlencode(codigoNormalizar($codigo)) . '&ir=avatar';
}

/** Endereço do WhatsApp com a mensagem pronta para enviar o link ao juvenil (ou aos pais). */
function whatsappDoAvatar($nome, $link)
{
    $primeiro = explode(' ', trim($nome))[0];
    $texto = 'Oi, ' . $primeiro . '! Monte o seu avatar do Passaporte do Céu: ' . $link
        . ' (o link é só seu, não passe para ninguém).';
    return 'https://wa.me/?text=' . rawurlencode($texto);
}
