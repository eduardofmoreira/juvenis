<?php
/*
 * As classes da Escola Sabatina que usam a plataforma. Cada uma tem suas lições,
 * sua turma, sua chamada, seu XP, sua meta e seu ranking.
 *
 * O professor pode ser de uma classe só (usuarios.classe) ou das duas (NULL).
 * Quem é das duas escolhe a classe em publico/classe.php, e a escolha fica
 * guardada no aparelho (cookie), para a TV de cada sala abrir sempre na sua classe.
 */

const CLASSES = [
    'pre'  => ['nome' => 'Pré-adolescentes', 'pasta' => 'data',              'capa' => 'capas/pre.jpg',  'datas' => 'sabado'],
    'adol' => ['nome' => 'Adolescentes',     'pasta' => 'data/adolescentes', 'capa' => 'capas/adol.jpg', 'datas' => 'semana'],
];
/* 'datas': como a revista da classe data a lição. 'sabado' = dia da aula (Manual dos Juvenis);
   'semana' = semana de estudo antes da aula, "5 a 11 de dezembro" (Roteiro Teen). */
const COOKIE_CLASSE = 'juvenis_classe';

function classeValida($classe)
{
    return is_string($classe) && isset(CLASSES[$classe]) ? $classe : null;
}

function nomeDaClasse($classe)
{
    return isset(CLASSES[$classe]) ? CLASSES[$classe]['nome'] : '';
}

/** Fixa a classe desta requisição (usado na área do juvenil, que segue a classe dele). */
function usarClasse($classe)
{
    $GLOBALS['CLASSE'] = classeValida($classe);
}

/**
 * Classe em uso: a do professor, ou a que ele escolheu neste aparelho.
 * Devolve null se ninguém está logado ou se a classe ainda não foi escolhida.
 */
function classeAtual()
{
    if (!empty($GLOBALS['CLASSE'])) {
        return $GLOBALS['CLASSE'];
    }
    $u = usuarioLogado();
    if (!$u) {
        return null;
    }
    $classe = classeValida(isset($u['classe']) ? $u['classe'] : null);
    if (!$classe) {
        $classe = classeValida(isset($_COOKIE[COOKIE_CLASSE]) ? $_COOKIE[COOKIE_CLASSE] : null);
    }
    return $GLOBALS['CLASSE'] = $classe;
}

/** O professor logado pode trocar de classe? (só quem é das duas) */
function podeTrocarClasse($usuario)
{
    return $usuario && !classeValida(isset($usuario['classe']) ? $usuario['classe'] : null);
}

/** Guarda neste aparelho a classe escolhida pelo professor das duas classes. */
function escolherClasse($classe)
{
    $classe = classeValida($classe);
    if ($classe) {
        gravarCookie(COOKIE_CLASSE, $classe, time() + 365 * 86400);
        $GLOBALS['CLASSE'] = $classe;
    }
    return $classe;
}

/** Endereço da capa da revista da classe (dentro de publico/), ou null se o arquivo não existe. */
function capaDaClasse($classe, $base = '')
{
    if (!isset(CLASSES[$classe])) {
        return null;
    }
    $arquivo = CLASSES[$classe]['capa'];
    $caminho = dirname(__DIR__) . '/publico/' . $arquivo;
    return is_file($caminho) ? $base . $arquivo . '?v=' . filemtime($caminho) : null;
}
