<?php
/*
 * Cria um professor que entra na plataforma e na área administrativa,
 * ou troca a senha de um que já existe.
 *
 *   php banco/criar-usuario.php email@exemplo.com "Nome da pessoa"
 *   php banco/criar-usuario.php email@exemplo.com "Nome da pessoa" --senha=SenhaForte123
 *
 * Sem --senha, a senha é pedida no terminal.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

$args = array_slice($argv, 1);
$senha = null;
foreach ($args as $i => $a) {
    if (strpos($a, '--senha=') === 0) {
        $senha = substr($a, 8);
        unset($args[$i]);
    }
}
$args = array_values($args);
if (count($args) < 2) {
    fwrite(STDERR, "Uso: php banco/criar-usuario.php email@exemplo.com \"Nome da pessoa\" [--senha=...]\n");
    exit(1);
}
$email = mb_strtolower(trim($args[0]));
$nome = trim($args[1]);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "E-mail inválido: $email\n");
    exit(1);
}
if ($senha === null) {
    echo 'Senha (mínimo 8 caracteres; ela aparece enquanto você digita): ';
    $senha = rtrim((string) fgets(STDIN), "\r\n");
}
if (strlen($senha) < 8) {
    fwrite(STDERR, "A senha precisa ter pelo menos 8 caracteres.\n");
    exit(1);
}

db()->prepare(
    'INSERT INTO usuarios (nome, email, senha_hash) VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE nome = VALUES(nome), senha_hash = VALUES(senha_hash)'
)->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);

echo "Pronto: $nome <$email> pode entrar na plataforma.\n";
