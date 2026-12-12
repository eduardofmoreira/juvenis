<?php
/*
 * Consultas usadas pela plataforma (index.php e api.php).
 * Tudo aqui é da classe em uso (classeAtual(), em app/classes.php).
 */

/**
 * Conteúdo do trimestre ativo da classe no mesmo formato que o build.py usa:
 * {capa: {quarter, year, period, intro, lessons[], group, img}, lessons: [...]}.
 * "group" é o nome da classe e "img" a capa da revista (publico/capas/), quando existe.
 */
function dadosDasLicoes()
{
    $classe = classeAtual();
    $st = db()->prepare('SELECT id, ano, periodo, titulo, introducao FROM trimestres WHERE classe = ? AND ativo = 1 ORDER BY ano DESC, id DESC LIMIT 1');
    $st->execute([$classe]);
    $t = $st->fetch();
    if (!$t) {
        return null;
    }
    $st = db()->prepare('SELECT numero, data_texto, titulo, conteudo FROM licoes WHERE trimestre_id = ? ORDER BY numero');
    $st->execute([$t['id']]);
    $licoes = [];
    $resumo = [];
    foreach ($st as $l) {
        $conteudo = json_decode($l['conteudo'], true);
        if (!is_array($conteudo)) {
            continue;
        }
        $conteudo['n'] = (int) $l['numero'];
        $licoes[] = $conteudo;
        $resumo[] = ['n' => (int) $l['numero'], 'date' => $l['data_texto'], 'title' => $l['titulo']];
    }
    if (!$licoes) {
        return null;
    }
    return [
        'capa' => [
            'quarter' => $t['titulo'],
            'year'    => (string) $t['ano'],
            'period'  => $t['periodo'],
            'intro'   => $t['introducao'],
            'lessons' => $resumo,
            'group'   => nomeDaClasse($classe),
            'img'     => capaDaClasse($classe),
            'dates'   => isset(CLASSES[$classe]['datas']) ? CLASSES[$classe]['datas'] : 'sabado',
        ],
        'lessons' => $licoes,
    ];
}

/**
 * Turma do dia para a plataforma: juvenis ativos (em ordem alfabética) e depois
 * os visitantes do dia. Formato que o JS espera: {id, name, on, photo, visitor}.
 */
function turmaDoDia($data, $prefixoFoto = '')
{
    $st = db()->prepare(
        'SELECT j.id, j.nome, j.foto, j.avatar, j.mostrar, j.equipados, COALESCE(p.presente, 1) AS presente
           FROM juvenis j
           LEFT JOIN presencas p ON p.juvenil_id = j.id AND p.data = ?
          WHERE j.ativo = 1 AND j.igreja_id = ? AND j.classe = ?
          ORDER BY j.nome'
    );
    $st->execute([$data, igrejaAtual(), classeAtual()]);
    $turma = [];
    foreach ($st as $j) {
        $turma[] = [
            'id'      => (int) $j['id'],
            'name'    => $j['nome'],
            'on'      => (bool) $j['presente'],
            'photo'   => imagemDoJuvenil($j, $prefixoFoto),
            'visitor' => false,
        ];
    }
    $st = db()->prepare('SELECT id, nome, presente FROM visitantes WHERE data = ? AND igreja_id = ? AND classe = ? ORDER BY id');
    $st->execute([$data, igrejaAtual(), classeAtual()]);
    foreach ($st as $v) {
        $turma[] = [
            'id'      => (int) $v['id'],
            'name'    => $v['nome'],
            'on'      => (bool) $v['presente'],
            'photo'   => null,
            'visitor' => true,
        ];
    }
    return $turma;
}

/**
 * O que aparece na plataforma: o avatar ou a foto, conforme o campo "mostrar".
 * Se só um dos dois existir, usa o que houver. $base é o caminho até publico/.
 */
function imagemDoJuvenil(array $j, $base = '', $soAvatar = false)
{
    $foto = !empty($j['foto']) && !$soAvatar ? $base . 'foto.php?f=' . rawurlencode($j['foto']) : null;
    $codigo = codigoDoAvatar($j);
    $avatar = $codigo ? $base . 'avatar.php?a=' . rawurlencode($codigo) : null;
    if (isset($j['mostrar']) && $j['mostrar'] === 'foto') {
        return $foto ?: $avatar;
    }
    return $avatar ?: $foto;
}

/** Código do avatar do juvenil com os itens da loja vestidos, ou null. */
function codigoDoAvatar(array $j)
{
    $base = !empty($j['avatar']) ? avatarBase($j['avatar']) : null;
    if (!$base) {
        return null;
    }
    $itens = lojaLerItens(isset($j['equipados']) ? $j['equipados'] : '');
    return $itens ? $base . '.' . implode('-', $itens) : $base;
}

/** Idade em anos completos na data de hoje, ou null. */
function idade($dataNascimento)
{
    if (!$dataNascimento) {
        return null;
    }
    $n = new DateTime($dataNascimento);
    return $n->diff(new DateTime(hoje()))->y;
}

/** Nome limpo: sem espaços repetidos e no máximo 80 caracteres. */
function limparNome($nome)
{
    $nome = trim(preg_replace('/\s+/u', ' ', (string) $nome));
    return mb_substr($nome, 0, 80);
}
