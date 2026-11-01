<?php
/*
 * Cria o banco e as tabelas e importa as lições de data/ (capa.json + lNN.json).
 * Pode rodar de novo quando as lições forem corrigidas: atualiza o que já existe.
 *
 *   php banco/instalar.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('RAIZ', dirname(__DIR__));
$arquivoConfig = RAIZ . '/config/config.php';
if (!is_file($arquivoConfig)) {
    fwrite(STDERR, "Falta config/config.php. Copie config/config.exemplo.php e ajuste o acesso ao banco.\n");
    exit(1);
}
$config = require $arquivoConfig;
$b = $config['banco'];
$opcoes = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];

// 1. Banco (em hospedagem compartilhada o banco costuma já existir e o CREATE é negado: tudo bem)
try {
    $pdo = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $b['host'], $b['porta']), $b['usuario'], $b['senha'], $opcoes);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $b['nome']) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
} catch (PDOException $ex) {
    echo "Aviso: não consegui criar o banco ({$ex->getMessage()}). Vou tentar usar um que já exista.\n";
}
$pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $b['host'], $b['porta'], $b['nome']), $b['usuario'], $b['senha'], $opcoes);
echo "Banco: {$b['nome']}\n";

// 2. Tabelas
$sql = file_get_contents(__DIR__ . '/schema.sql');
$sql = preg_replace('/^\s*--.*$/m', '', $sql);
foreach (array_filter(array_map('trim', explode(';', $sql))) as $comando) {
    $pdo->exec($comando);
}
// Bancos criados antes de 01/11/2026 tinham "email" no lugar de "login"
if ($pdo->query("SHOW COLUMNS FROM usuarios LIKE 'email'")->fetch()) {
    $pdo->exec('ALTER TABLE usuarios CHANGE email login VARCHAR(150) NOT NULL');
    echo "Coluna usuarios.email renomeada para login.\n";
}
// Avatares (01/11/2026)
if (!$pdo->query("SHOW COLUMNS FROM juvenis LIKE 'avatar'")->fetch()) {
    $pdo->exec("ALTER TABLE juvenis ADD avatar VARCHAR(80) NULL AFTER foto, ADD mostrar VARCHAR(10) NOT NULL DEFAULT 'avatar' AFTER avatar");
    echo "Colunas juvenis.avatar e juvenis.mostrar criadas.\n";
}
// XP, loja e acesso dos juvenis (01/11/2026)
if (!$pdo->query("SHOW COLUMNS FROM juvenis LIKE 'equipados'")->fetch()) {
    $pdo->exec('ALTER TABLE juvenis ADD equipados VARCHAR(255) NULL AFTER mostrar, ADD codigo_hash CHAR(64) NULL AFTER equipados, ADD UNIQUE KEY uk_juvenis_codigo (codigo_hash)');
    echo "Colunas juvenis.equipados e juvenis.codigo_hash criadas.\n";
}
echo "Tabelas criadas ou já existentes.\n";

// 3. Lições
$capa = lerJson(RAIZ . '/data/capa.json');
$pdo->beginTransaction();
$st = $pdo->prepare(
    'INSERT INTO trimestres (ano, periodo, titulo, introducao, ativo) VALUES (?, ?, ?, ?, 1)
     ON DUPLICATE KEY UPDATE titulo = VALUES(titulo), introducao = VALUES(introducao), ativo = 1'
);
$st->execute([(int) $capa['year'], $capa['period'], $capa['quarter'], $capa['intro']]);
$st = $pdo->prepare('SELECT id FROM trimestres WHERE ano = ? AND periodo = ?');
$st->execute([(int) $capa['year'], $capa['period']]);
$trimestreId = (int) $st->fetchColumn();
$pdo->prepare('UPDATE trimestres SET ativo = 0 WHERE id <> ?')->execute([$trimestreId]);

$st = $pdo->prepare(
    'INSERT INTO licoes (trimestre_id, numero, data_texto, titulo, conteudo) VALUES (?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE data_texto = VALUES(data_texto), titulo = VALUES(titulo), conteudo = VALUES(conteudo)'
);
$arquivos = glob(RAIZ . '/data/l[0-9][0-9].json');
sort($arquivos);
foreach ($arquivos as $arquivo) {
    $l = lerJson($arquivo);
    $st->execute([$trimestreId, (int) $l['n'], $l['date'], $l['title'], json_encode($l, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    echo '  Lição ' . $l['n'] . ': ' . $l['title'] . "\n";
}
$pdo->commit();
echo count($arquivos) . " lições importadas no trimestre \"{$capa['quarter']}\" ({$capa['period']} de {$capa['year']}).\n";

$usuarios = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
if (!$usuarios) {
    echo "\nAinda não há usuário para entrar. Crie um com:\n  php banco/criar-usuario.php seu-usuario \"Seu nome\"\n";
}

function lerJson($arquivo)
{
    $dados = json_decode(file_get_contents($arquivo), true);
    if (!is_array($dados)) {
        fwrite(STDERR, "JSON inválido: $arquivo\n");
        exit(1);
    }
    return $dados;
}
