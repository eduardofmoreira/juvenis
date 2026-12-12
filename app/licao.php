<?php
/*
 * Lição da semana na área do juvenil (publico/eu/licao.php): qual lição ele estuda hoje,
 * a data de cada dia, as referências bíblicas em botão e o registro "Estudei hoje" (tabela estudos).
 *
 * A semana de estudo vai de Sábado a Sexta (days[0..6] da lição):
 *   - Pré-adolescentes ('datas' => 'sabado'): começa no sábado da lição (lição de 5/12: Terça = 8/12);
 *   - Adolescentes ('datas' => 'semana'): é a semana ANTES da aula (lição de 12/12: 5 a 11/12).
 * É a mesma regra do dayDate() da plataforma (src/plataforma.src.html).
 */

const MESES_PT = ['janeiro' => 1, 'fevereiro' => 2, 'março' => 3, 'marco' => 3, 'abril' => 4, 'maio' => 5, 'junho' => 6,
                  'julho' => 7, 'agosto' => 8, 'setembro' => 9, 'outubro' => 10, 'novembro' => 11, 'dezembro' => 12];
const NOMES_MESES = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

/** "12 de dezembro" + ano => DateTimeImmutable (ou null). */
function dataDaLicao($texto, $ano)
{
    if (!preg_match('/(\d{1,2})\s+de\s+([a-zç]+)/iu', (string) $texto, $m)) {
        return null;
    }
    $mes = mb_strtolower($m[2]);
    if (!isset(MESES_PT[$mes])) {
        return null;
    }
    return new DateTimeImmutable(sprintf('%04d-%02d-%02d', (int) $ano, MESES_PT[$mes], (int) $m[1]));
}

/** "5 de dezembro" */
function dataPorExtenso(DateTimeImmutable $d)
{
    return (int) $d->format('j') . ' de ' . NOMES_MESES[(int) $d->format('n')];
}

/** "12 a 18 de dezembro", ou "28 de novembro a 4 de dezembro" quando muda o mês. */
function faixaDeDatas(DateTimeImmutable $de, DateTimeImmutable $ate)
{
    return $de->format('n') === $ate->format('n') ? (int) $de->format('j') . ' a ' . dataPorExtenso($ate) : dataPorExtenso($de) . ' a ' . dataPorExtenso($ate);
}

/** Primeiro dia (Sábado) da semana de estudo da lição. */
function inicioDaSemana(array $licao, $ano, $estilo)
{
    $d = dataDaLicao(isset($licao['date']) ? $licao['date'] : '', $ano);
    if (!$d) {
        return null;
    }
    return $estilo === 'semana' ? $d->modify('-7 days') : $d;
}

/**
 * Lição que o juvenil estuda no dia $hoje (Y-m-d), da classe em uso:
 * ['licao' => [...], 'inicio' => DateTimeImmutable, 'dia' => 0..6 ou null (fora da semana), 'capa' => [...]].
 * Antes do trimestre, mostra a primeira lição; depois dele, a última.
 */
function licaoDaSemana($hoje)
{
    $todas = licoesDoTrimestre();
    if (!$todas) {
        return null;
    }
    $dia = new DateTimeImmutable($hoje);
    $escolhida = null;
    $proxima = null;
    $ultima = null;
    foreach ($todas as $item) {
        list($l, $inicio) = $item;
        $fim = $inicio->modify('+7 days');
        if ($dia >= $inicio && $dia < $fim) {
            $escolhida = [$l, $inicio];
            break;
        }
        if ($dia < $inicio && !$proxima) {
            $proxima = [$l, $inicio];
        }
        $ultima = [$l, $inicio];
    }
    $escolhida = $escolhida ?: ($proxima ?: $ultima);
    if (!$escolhida) {
        return null;
    }
    list($licao, $inicio) = $escolhida;
    $diff = (int) $inicio->diff($dia)->format('%r%a');
    return ['licao' => $licao, 'inicio' => $inicio, 'dia' => $diff >= 0 && $diff < 7 ? $diff : null];
}

/** Lições do trimestre ativo da classe em uso, em ordem: [[licao, início da semana de estudo], ...] (cache por requisição). */
function licoesDoTrimestre()
{
    static $cache = [];
    $classe = classeAtual();
    if (!isset($cache[$classe])) {
        $cache[$classe] = [];
        $dados = dadosDasLicoes();
        if ($dados && $dados['lessons']) {
            $estilo = isset($dados['capa']['dates']) ? $dados['capa']['dates'] : 'sabado';
            foreach ($dados['lessons'] as $l) {
                $inicio = inicioDaSemana($l, $dados['capa']['year'], $estilo);
                if ($inicio) {
                    $cache[$classe][] = [$l, $inicio];
                }
            }
        }
    }
    return $cache[$classe];
}

/** Lição de número $n no mesmo formato do licaoDaSemana(), sem o dia de hoje (para rever lições anteriores). */
function licaoDeNumero($n)
{
    foreach (licoesDoTrimestre() as $item) {
        if ((int) $item[0]['n'] === (int) $n) {
            return ['licao' => $item[0], 'inicio' => $item[1], 'dia' => null];
        }
    }
    return null;
}

/** Datas (Y-m-d) em que o juvenil marcou "Estudei hoje", entre $de e $ate (inclusive). */
function diasEstudados($juvenilId, $de, $ate)
{
    $st = db()->prepare('SELECT data FROM estudos WHERE juvenil_id = ? AND data BETWEEN ? AND ? ORDER BY data');
    $st->execute([(int) $juvenilId, $de, $ate]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

/* ---------- Referências bíblicas em botão (mesma lógica do bibleRefs() do JS) ---------- */

const LIVROS_BIBLIA = 'Gênesis|Gn;Êxodo|Êx|Ex;Levítico|Lv;Números|Nm;Deuteronômio|Dt;Josué|Js;Juízes|Jz;Rute|Rt;1 Samuel|1Sm;2 Samuel|2Sm;1 Reis|1Rs;2 Reis|2Rs;1 Crônicas|1Cr;2 Crônicas|2Cr;Esdras|Ed;Neemias|Ne;Ester|Et;Jó;Salmos|Salmo|Sl;Provérbios|Pv;Eclesiastes|Ec;Cântico dos Cânticos|Cânticos|Ct;Isaías|Is;Jeremias|Jr;Lamentações|Lm;Ezequiel|Ez;Daniel|Dn;Oseias|Oséias;Joel|Jl;Amós|Am;Obadias|Ob;Jonas|Jn;Miqueias|Miquéias|Mq;Naum;Habacuque|Hc;Sofonias|Sf;Ageu|Ag;Zacarias|Zc;Malaquias|Ml;Mateus|Mt;Marcos|Mc;Lucas|Lc;João|Jo;Atos|At;Romanos|Rm;1 Coríntios|1Co;2 Coríntios|2Co;Gálatas|Gl;Efésios|Ef;Filipenses|Fp;Colossenses|Cl;1 Tessalonicenses|1Ts;2 Tessalonicenses|2Ts;1 Timóteo|1Tm;2 Timóteo|2Tm;Tito|Tt;Filemom|Fm;Hebreus|Hb;Tiago|Tg;1 Pedro|1Pe;2 Pedro|2Pe;1 João|1Jo;2 João|2Jo;3 João|3Jo;Judas|Jd;Apocalipse|Ap';

/** [nome ou abreviação => número do livro (1 a 66)] e a regex com os nomes, do mais longo ao mais curto. */
function livrosBiblia()
{
    static $cache = null;
    if ($cache === null) {
        $mapa = [];
        foreach (explode(';', LIVROS_BIBLIA) as $i => $nomes) {
            foreach (explode('|', $nomes) as $n) {
                $mapa[$n] = $i + 1;
            }
        }
        $nomes = array_keys($mapa);
        usort($nomes, function ($a, $b) { return mb_strlen($b) - mb_strlen($a); });
        $cache = [$mapa, implode('|', array_map(function ($n) { return preg_quote($n, '/'); }, $nomes))];
    }
    return $cache;
}

/** Referências do texto: [['s' => início em bytes, 'e' => fim, 'b' => livro, 'c' => capítulo, 'v' => "1-7,9"]]. */
function referenciasBiblicas($t)
{
    list($mapa, $nomes) = livrosBiblia();
    $vs = '\d+(?:\s*[-–]\s*\d+)?(?:\s*,\s*\d+(?![\d:])(?!\s+[A-ZÀ-Ý])(?:\s*[-–]\s*\d+)?)*';
    $rx = '/(?<![\p{L}\p{N}])(' . $nomes . ')\s+(\d+)(?::(' . $vs . '))?(?![\d:])/u';
    $cont = '/\G(\s*(?:;|,|e)\s*)(\d+):(' . $vs . ')/u';
    $saida = [];
    $pos = 0;
    while (preg_match($rx, $t, $m, PREG_OFFSET_CAPTURE, $pos)) {
        $livro = $mapa[$m[1][0]];
        $fim = $m[0][1] + strlen($m[0][0]);
        $saida[] = ['s' => $m[0][1], 'e' => $fim, 'b' => $livro, 'c' => (int) $m[2][0],
                    'v' => isset($m[3]) && $m[3][1] >= 0 ? preg_replace('/\s+/', '', $m[3][0]) : ''];
        while (preg_match($cont, $t, $k, 0, $fim)) {
            $saida[] = ['s' => $fim + strlen($k[1]), 'e' => $fim + strlen($k[0]), 'b' => $livro, 'c' => (int) $k[2],
                        'v' => preg_replace('/\s+/', '', $k[3])];
            $fim += strlen($k[0]);
        }
        $pos = $fim;
    }
    return $saida;
}

/** e() do texto, com cada referência virando um botão que o licao.js abre na janela da Bíblia. */
function comReferencias($t)
{
    $t = (string) $t;
    $html = '';
    $i = 0;
    foreach (referenciasBiblicas($t) as $r) {
        $html .= e(substr($t, $i, $r['s'] - $i))
            . '<button type="button" class="bref" data-b="' . $r['b'] . '" data-c="' . $r['c'] . '" data-v="' . e($r['v']) . '">'
            . e(substr($t, $r['s'], $r['e'] - $r['s'])) . '</button>';
        $i = $r['e'];
    }
    return $html . e(substr($t, $i));
}
