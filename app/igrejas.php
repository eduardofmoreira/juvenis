<?php
/*
 * Igrejas (bases) que usam a plataforma. Cada igreja tem seus professores e seus
 * juvenis, nas duas classes. As lições são as mesmas para todas.
 *
 * O professor fica preso à igreja dele (usuarios.igreja_id). O administrador geral
 * (usuarios.papel = 'admin') cadastra as igrejas e os logins e pode entrar em qualquer
 * igreja: a escolha fica guardada no aparelho (cookie), como a da classe.
 *
 * Toda consulta de turma, chamada, XP, meta ou ranking filtra por igrejaAtual().
 */

const COOKIE_IGREJA = 'juvenis_igreja';
const UFS = ['AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MG', 'MS', 'MT', 'PA', 'PB', 'PE',
             'PI', 'PR', 'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO'];

function ehAdmin($usuario)
{
    return $usuario && isset($usuario['papel']) && $usuario['papel'] === 'admin';
}

/** Páginas só do administrador geral. */
function exigirAdmin($urlEntrar)
{
    $u = usuarioLogado();
    if (!$u) {
        redirecionar($urlEntrar);
    }
    if (!ehAdmin($u)) {
        http_response_code(403);
        exit('Só o administrador geral pode abrir esta página.');
    }
    return $u;
}

/** Fixa a igreja desta requisição (área do juvenil, que segue a igreja dele). */
function usarIgreja($id)
{
    $GLOBALS['IGREJA'] = $id ? (int) $id : null;
}

/** Ficha da igreja (só as ativas), com cache por requisição. */
function dadosDaIgreja($id)
{
    static $cache = [];
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    if (!array_key_exists($id, $cache)) {
        $st = db()->prepare('SELECT * FROM igrejas WHERE id = ? AND ativo = 1');
        $st->execute([$id]);
        $cache[$id] = $st->fetch() ?: null;
    }
    return $cache[$id];
}

/**
 * Igreja em uso (id): a do juvenil, a do professor, ou a que o administrador
 * escolheu neste aparelho. null se ninguém está logado ou nada foi escolhido.
 */
function igrejaAtual()
{
    if (!empty($GLOBALS['IGREJA'])) {
        return $GLOBALS['IGREJA'];
    }
    $u = usuarioLogado();
    if (!$u) {
        return null;
    }
    $id = !empty($u['igreja_id']) ? (int) $u['igreja_id'] : 0;
    if (ehAdmin($u) && !empty($_COOKIE[COOKIE_IGREJA])) {
        $id = (int) $_COOKIE[COOKIE_IGREJA];
    }
    return $GLOBALS['IGREJA'] = dadosDaIgreja($id) ? $id : null;
}

/** O administrador guarda neste aparelho a igreja em que vai trabalhar. */
function escolherIgreja($id)
{
    $id = (int) $id;
    if (!dadosDaIgreja($id)) {
        return null;
    }
    gravarCookie(COOKIE_IGREJA, (string) $id, time() + 365 * 86400);
    $GLOBALS['IGREJA'] = $id;
    return $id;
}

/** "Base Águias · Igreja Central" (o que existir). */
function nomeDaIgreja($igreja, $comCampo = false)
{
    if (!$igreja) {
        return '';
    }
    $partes = [];
    if ($igreja['base'] !== '') {
        $partes[] = $igreja['base'];
    }
    $partes[] = $igreja['nome'];
    if ($comCampo && $igreja['campo'] !== '') {
        $partes[] = $igreja['campo'];
    }
    return implode(' · ', $partes);
}

/** Endereço da logo da igreja (publico/logo.php), ou null. */
function logoDaIgreja($igreja, $base = '')
{
    if (!$igreja || empty($igreja['logo'])) {
        return null;
    }
    return $base . 'logo.php?i=' . (int) $igreja['id'] . '&v=' . rawurlencode(substr($igreja['logo'], 0, 8));
}

/**
 * Recebe a logo enviada, reduz para no máximo 480 px de lado e grava em PNG
 * (mantém a transparência). Devolve [nomeDoArquivo, null], [null, erro] ou [null, null].
 */
function salvarLogo($upload)
{
    list($img, $erro, $memoria) = abrirImagemEnviada($upload, 'logo');
    if (!$img) {
        return [null, $erro];
    }
    $w = imagesx($img);
    $h = imagesy($img);
    $escala = min(1, 480 / max($w, $h));
    $nw = max(1, (int) round($w * $escala));
    $nh = max(1, (int) round($h * $escala));
    $nova = imagecreatetruecolor($nw, $nh);
    imagealphablending($nova, false);
    imagesavealpha($nova, true);
    imagefill($nova, 0, 0, imagecolorallocatealpha($nova, 0, 0, 0, 127));
    imagecopyresampled($nova, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $nome = bin2hex(random_bytes(16)) . '.png';
    $ok = imagepng($nova, pastaLogos() . '/' . $nome, 9);
    liberarImagem($img);
    liberarImagem($nova);
    ini_set('memory_limit', $memoria);
    if (!$ok) {
        return [null, 'Não foi possível gravar a logo no servidor. Confira a permissão da pasta armazenamento/logos.'];
    }
    return [$nome, null];
}

function pastaLogos()
{
    $pasta = RAIZ . '/armazenamento/logos';
    if (!is_dir($pasta)) {
        mkdir($pasta, 0775, true);
    }
    return $pasta;
}

/** Caminho da logo no disco, ou null se o nome não for de uma logo nossa. */
function caminhoLogo($nome)
{
    if (!is_string($nome) || !preg_match('/^[a-f0-9]{32}\.png$/', $nome)) {
        return null;
    }
    return pastaLogos() . '/' . $nome;
}

function apagarLogo($nome)
{
    $c = caminhoLogo($nome);
    if ($c && is_file($c)) {
        unlink($c);
    }
}
