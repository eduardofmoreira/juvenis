<?php
/*
 * Pontos de XP, níveis, talentos e selos dos juvenis.
 *
 * Nada é guardado "pronto": o XP é recalculado a partir do que o professor registra
 * no sábado (tabela pontuacao), da chamada (presencas) e dos acertos no jogo.
 * Assim, corrigir um registro corrige o XP na hora.
 *
 *   XP        só sobe. Marca o nível.
 *   Talentos  XP ganho menos o que foi gasto na loja (tabela compras).
 */

const XP_PONTOS = [
    'presenca'        => 10, // presente no sábado
    'biblia'          => 5,  // trouxe a Bíblia
    'dia_estudo'      => 5,  // por dia que estudou a lição em casa (até 7)
    'semana_completa' => 20, // bônus por estudar os 7 dias
    'verso'           => 20, // recitou o verso de memória
    'desafio'         => 15, // fez o desafio da semana
    'visitante'       => 15, // por visitante que trouxe
    'acerto'          => 2,  // por acerto no jogo "A Grande Subida"
    'sequencia'       => 30, // a cada 4 sábados seguidos estudando
];
const XP_LIMITE_SABADO = 150;  // ninguém dispara na frente dos outros
const XP_MAX_ACERTOS = 10;     // acertos no jogo que contam por dia
const XP_META_PADRAO = 500;    // meta da turma no mês, se o professor não definir outra

/** [XP mínimo, nome] de cada nível. */
const XP_NIVEIS = [
    [0, 'Peregrino'],
    [100, 'Aprendiz'],
    [250, 'Discípulo'],
    [450, 'Servo fiel'],
    [700, 'Mensageiro'],
    [1000, 'Atalaia'],
    [1400, 'Guardião'],
    [1900, 'Embaixador'],
    [2500, 'Pioneiro'],
    [3200, 'Arauto da esperança'],
];

const XP_SELOS = [
    'semana'     => ['Semana completa', 'Estudou a lição os 7 dias de uma semana.'],
    'leitor'     => ['Leitor fiel', 'Fez 4 semanas completas de estudo.'],
    'sequencia'  => ['Constante', 'Estudou 4 sábados seguidos.'],
    'versos5'    => ['Memória de ouro', 'Recitou 5 versos de memória.'],
    'armadura'   => ['Armadura completa', 'Ganhou as 6 peças da armadura de Deus.'],
    'biblia'     => ['Amigo da Bíblia', 'Trouxe a Bíblia em 8 sábados.'],
    'amigos'     => ['Pescador de gente', 'Trouxe 3 visitantes para a classe.'],
    'trimestre'  => ['Nenhuma falta', 'Veio a todas as aulas de um trimestre (mínimo de 8).'],
    'jogo'       => ['Fera do jogo', 'Acertou 20 perguntas no jogo.'],
];

/** Trimestre de uma data: "2026-4". */
function xpTrimestre($data)
{
    return substr($data, 0, 4) . '-' . (int) ceil((int) substr($data, 5, 2) / 3);
}

/** Dias de aula da igreja e classe em uso (sábados que o professor salvou), em ordem. */
function xpAulas()
{
    $st = db()->prepare('SELECT data FROM aulas WHERE igreja_id = ? AND classe = ? ORDER BY data');
    $st->execute([igrejaAtual(), classeAtual()]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

/** Linhas de pontuação (de um juvenil ou de todos os da igreja em uso), já com a presença. */
function xpLinhas($juvenilId = null)
{
    $sql = 'SELECT p.juvenil_id, p.data, p.biblia, p.dias_estudo, p.verso, p.desafio, p.visitantes, p.acertos,
                   COALESCE(pr.presente, 1) AS presente
              FROM pontuacao p
              LEFT JOIN presencas pr ON pr.juvenil_id = p.juvenil_id AND pr.data = p.data';
    if ($juvenilId !== null) {
        $st = db()->prepare($sql . ' WHERE p.juvenil_id = ? ORDER BY p.data');
        $st->execute([$juvenilId]);
    } else {
        $st = db()->prepare($sql . ' JOIN juvenis j ON j.id = p.juvenil_id WHERE j.igreja_id = ? ORDER BY p.data');
        $st->execute([igrejaAtual()]);
    }
    $porJuvenil = [];
    foreach ($st as $l) {
        $porJuvenil[(int) $l['juvenil_id']][$l['data']] = $l;
    }
    return $porJuvenil;
}

/** Gastos na loja (de um juvenil ou dos da igreja em uso): [juvenil_id => talentos gastos]. */
function xpGastos($juvenilId = null)
{
    if ($juvenilId !== null) {
        $st = db()->prepare('SELECT juvenil_id, SUM(preco) FROM compras WHERE juvenil_id = ? GROUP BY juvenil_id');
        $st->execute([$juvenilId]);
    } else {
        $st = db()->prepare(
            'SELECT c.juvenil_id, SUM(c.preco) FROM compras c JOIN juvenis j ON j.id = c.juvenil_id
              WHERE j.igreja_id = ? GROUP BY c.juvenil_id'
        );
        $st->execute([igrejaAtual()]);
    }
    $r = [];
    foreach ($st->fetchAll(PDO::FETCH_NUM) as $l) {
        $r[(int) $l[0]] = (int) $l[1];
    }
    return $r;
}

/**
 * Calcula tudo de um juvenil a partir das linhas dele (data => linha).
 * Devolve xp, xp_trimestre, xp_mes, talentos, nivel, selos, historico...
 */
function xpCalcular(array $linhas, $gasto = 0, ?array $aulas = null, $hoje = null)
{
    $hoje = $hoje ?: hoje();
    $aulas = $aulas === null ? xpAulas() : $aulas;
    $ehAula = array_flip($aulas);

    // Bônus de sequência: conta os sábados de aula seguidos em que estudou (1 dia ou mais)
    $bonus = [];
    $seguidos = 0;
    $maiorSequencia = 0;
    foreach ($aulas as $d) {
        if (isset($linhas[$d]) && (int) $linhas[$d]['dias_estudo'] > 0) {
            $seguidos++;
            $maiorSequencia = max($maiorSequencia, $seguidos);
            if ($seguidos % 4 === 0) {
                $bonus[$d] = XP_PONTOS['sequencia'];
            }
        } else {
            $seguidos = 0;
        }
    }

    $r = [
        'xp' => 0, 'xp_trimestre' => 0, 'xp_mes' => 0, 'versos' => 0, 'semanas' => 0, 'biblias' => 0,
        'visitantes' => 0, 'acertos' => 0, 'presencas' => 0, 'sequencia' => $maiorSequencia, 'historico' => [],
    ];
    $triAtual = xpTrimestre($hoje);
    $mesAtual = substr($hoje, 0, 7);
    foreach ($linhas as $d => $l) {
        $itens = [];
        $aula = isset($ehAula[$d]);
        if ($aula && $l['presente']) {
            $itens['Presença'] = XP_PONTOS['presenca'];
            $r['presencas']++;
        }
        if ($l['biblia']) {
            $itens['Bíblia'] = XP_PONTOS['biblia'];
            $r['biblias']++;
        }
        $dias = min(7, (int) $l['dias_estudo']);
        if ($dias) {
            $itens['Estudou ' . $dias . ($dias === 1 ? ' dia' : ' dias')] = $dias * XP_PONTOS['dia_estudo'];
        }
        if ($dias === 7) {
            $itens['Semana completa'] = XP_PONTOS['semana_completa'];
            $r['semanas']++;
        }
        if ($l['verso']) {
            $itens['Verso de memória'] = XP_PONTOS['verso'];
            $r['versos']++;
        }
        if ($l['desafio']) {
            $itens['Desafio da semana'] = XP_PONTOS['desafio'];
        }
        if ((int) $l['visitantes'] > 0) {
            $v = (int) $l['visitantes'];
            $itens[$v === 1 ? 'Trouxe 1 visitante' : 'Trouxe ' . $v . ' visitantes'] = $v * XP_PONTOS['visitante'];
            $r['visitantes'] += $v;
        }
        if ((int) $l['acertos'] > 0) {
            $a = min(XP_MAX_ACERTOS, (int) $l['acertos']);
            $itens[$a === 1 ? '1 acerto no jogo' : $a . ' acertos no jogo'] = $a * XP_PONTOS['acerto'];
            $r['acertos'] += (int) $l['acertos'];
        }
        if (isset($bonus[$d])) {
            $itens['4 sábados seguidos estudando'] = $bonus[$d];
        }
        $soma = array_sum($itens);
        $pts = min(XP_LIMITE_SABADO, $soma);
        $r['xp'] += $pts;
        if (xpTrimestre($d) === $triAtual) {
            $r['xp_trimestre'] += $pts;
        }
        if (substr($d, 0, 7) === $mesAtual) {
            $r['xp_mes'] += $pts;
        }
        if ($pts > 0) {
            $r['historico'][$d] = ['pontos' => $pts, 'itens' => $itens, 'limitado' => $soma > $pts];
        }
    }
    $r['historico'] = array_reverse($r['historico'], true);

    $r['talentos'] = max(0, $r['xp'] - (int) $gasto);
    $r['gasto'] = (int) $gasto;
    $r['nivel'] = 1;
    foreach (XP_NIVEIS as $i => $n) {
        if ($r['xp'] >= $n[0]) {
            $r['nivel'] = $i + 1;
        }
    }
    $r['nivel_nome'] = XP_NIVEIS[$r['nivel'] - 1][1];
    $r['nivel_de'] = XP_NIVEIS[$r['nivel'] - 1][0];
    $r['nivel_ate'] = isset(XP_NIVEIS[$r['nivel']]) ? XP_NIVEIS[$r['nivel']][0] : null;

    // Selos
    $selos = [];
    if ($r['semanas'] >= 1) $selos[] = 'semana';
    if ($r['semanas'] >= 4) $selos[] = 'leitor';
    if ($maiorSequencia >= 4) $selos[] = 'sequencia';
    if ($r['versos'] >= 5) $selos[] = 'versos5';
    if ($r['versos'] >= 6) $selos[] = 'armadura';
    if ($r['biblias'] >= 8) $selos[] = 'biblia';
    if ($r['visitantes'] >= 3) $selos[] = 'amigos';
    if ($r['acertos'] >= 20) $selos[] = 'jogo';
    $porTrimestre = [];
    foreach ($aulas as $d) {
        $porTrimestre[xpTrimestre($d)][] = $d;
    }
    foreach ($porTrimestre as $datas) {
        if (count($datas) < 8) {
            continue;
        }
        $todas = true;
        foreach ($datas as $d) {
            if (!isset($linhas[$d]) || !$linhas[$d]['presente']) {
                $todas = false;
                break;
            }
        }
        if ($todas) {
            $selos[] = 'trimestre';
            break;
        }
    }
    $r['selos'] = $selos;
    return $r;
}

/** Resumo de um juvenil. */
function xpResumo($juvenilId)
{
    $linhas = xpLinhas($juvenilId);
    $gastos = xpGastos($juvenilId);
    return xpCalcular(isset($linhas[$juvenilId]) ? $linhas[$juvenilId] : [], isset($gastos[$juvenilId]) ? $gastos[$juvenilId] : 0);
}

/** Resumo de todos os juvenis da igreja e classe em uso: [juvenil_id => resumo]. */
function xpResumoTodos()
{
    $linhas = xpLinhas();
    $gastos = xpGastos();
    $st = db()->prepare('SELECT id FROM juvenis WHERE igreja_id = ? AND classe = ?');
    $st->execute([igrejaAtual(), classeAtual()]);
    $ids = $st->fetchAll(PDO::FETCH_COLUMN);
    $aulas = xpAulas();
    $r = [];
    foreach ($ids as $id) {
        $id = (int) $id;
        $r[$id] = xpCalcular(isset($linhas[$id]) ? $linhas[$id] : [], isset($gastos[$id]) ? $gastos[$id] : 0, $aulas);
    }
    return $r;
}

/**
 * Ranking do trimestre (juvenis ativos da igreja e classe em uso), do maior XP para o menor.
 * Cada linha: id, nome, avatar (código com itens), xp_trimestre, xp, nivel, nivel_nome.
 */
function xpRanking(?array $resumos = null)
{
    $resumos = $resumos ?: xpResumoTodos();
    $st = db()->prepare('SELECT id, nome, avatar, equipados, foto, mostrar FROM juvenis WHERE ativo = 1 AND igreja_id = ? AND classe = ? ORDER BY nome');
    $st->execute([igrejaAtual(), classeAtual()]);
    $juvenis = $st->fetchAll();
    $lista = [];
    foreach ($juvenis as $j) {
        $x = $resumos[(int) $j['id']];
        $lista[] = [
            'id' => (int) $j['id'], 'nome' => $j['nome'], 'juvenil' => $j,
            'xp_trimestre' => $x['xp_trimestre'], 'xp' => $x['xp'], 'nivel' => $x['nivel'], 'nivel_nome' => $x['nivel_nome'],
        ];
    }
    usort($lista, function ($a, $b) {
        return $b['xp_trimestre'] - $a['xp_trimestre'] ?: $b['xp'] - $a['xp'] ?: strcmp($a['nome'], $b['nome']);
    });
    return $lista;
}

/** Meta da igreja e classe em uso no mês: alvo, prêmio e quanto a turma já somou. */
function xpMeta(?array $resumos = null, $mes = null)
{
    $mes = $mes ?: substr(hoje(), 0, 7);
    $st = db()->prepare('SELECT alvo, premio FROM metas WHERE igreja_id = ? AND classe = ? AND mes = ?');
    $st->execute([igrejaAtual(), classeAtual(), $mes]);
    $m = $st->fetch() ?: ['alvo' => XP_META_PADRAO, 'premio' => ''];
    $resumos = $resumos ?: xpResumoTodos();
    $atual = 0;
    foreach ($resumos as $r) {
        $atual += $r['xp_mes'];
    }
    return ['mes' => $mes, 'alvo' => (int) $m['alvo'], 'premio' => $m['premio'], 'atual' => $atual];
}

/** Nome do mês ("novembro"). */
function xpNomeMes($mes)
{
    $nomes = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
    return $nomes[(int) substr($mes, 5, 2) - 1];
}

/** Registra um acerto no jogo para o juvenil, no dia de hoje. */
function xpAcerto($juvenilId)
{
    db()->prepare(
        'INSERT INTO pontuacao (juvenil_id, data, acertos) VALUES (?, ?, 1)
         ON DUPLICATE KEY UPDATE acertos = acertos + 1'
    )->execute([$juvenilId, hoje()]);
}
