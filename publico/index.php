<?php
/*
 * A plataforma. O HTML/CSS/JS vem pronto do build (dist/plataforma.servidor.html,
 * já convertido para o Chromium 47 da TV). Aqui só trocamos <!--BOOT--> pelos
 * dados do banco: lições do trimestre ativo e a turma de hoje, da classe em uso.
 */
require __DIR__ . '/../app/bootstrap.php';

$usuario = exigirLogin('entrar.php');

$template = RAIZ . '/dist/plataforma.servidor.html';
if (!is_file($template)) {
    http_response_code(500);
    exit('Falta dist/plataforma.servidor.html. Rode "python3 build.py" e envie a pasta dist/ para o servidor.');
}

$dados = dadosDasLicoes();
if (!$dados) {
    http_response_code(500);
    exit('Nenhuma lição da classe ' . nomeDaClasse(classeAtual()) . ' no banco. Rode "php banco/instalar.php" para importar as lições de data/.');
}

$boot = [
    'data'   => $dados,
    'roster' => turmaDoDia(hoje()),
    'api'    => 'api.php',
    'csrf'   => csrfToken(),
    'admin'  => 'admin/',
    'sair'   => 'sair.php',
    'user'   => $usuario['nome'],
    'xp'     => painelXpTv(),
    'classe' => classeAtual(),
    'igreja' => bootIgreja(),
    'trocar' => podeTrocarClasse($usuario) ? 'classe.php' : null,
];

/** Igreja em uso, para o topo da tela inicial: {id, nome, base, campo, logo}. */
function bootIgreja()
{
    $i = dadosDaIgreja(igrejaAtual());
    return [
        'id'    => (int) $i['id'],
        'nome'  => $i['nome'],
        'base'  => $i['base'] !== '' ? $i['base'] : $i['nome'],
        'campo' => $i['campo'],
        'logo'  => logoDaIgreja($i),
    ];
}

/** Ranking do trimestre e meta do mês para a tela "Ranking" da plataforma. */
function painelXpTv()
{
    $resumos = xpResumoTodos();
    $meta = xpMeta($resumos);
    $lista = [];
    foreach (xpRanking($resumos) as $r) {
        $lista[] = [
            'id' => $r['id'], 'name' => $r['nome'], 'photo' => imagemDoJuvenil($r['juvenil']),
            'xp' => $r['xp_trimestre'], 'level' => $r['nivel'], 'levelName' => $r['nivel_nome'],
        ];
    }
    return [
        'ranking' => $lista,
        'meta' => ['month' => xpNomeMes($meta['mes']), 'goal' => $meta['alvo'], 'now' => $meta['atual'], 'prize' => $meta['premio']],
    ];
}
// JSON_HEX_TAG troca < e > por < e >: nenhum texto consegue fechar o <script>.
$json = json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
echo str_replace('<!--BOOT-->', '<script>window.BOOT=' . $json . ';</script>', file_get_contents($template));
