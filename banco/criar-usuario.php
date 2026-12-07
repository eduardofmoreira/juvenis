<?php
/*
 * Cria um professor que entra na plataforma e na área administrativa,
 * ou troca o nome e a senha de um que já existe.
 *
 *   php banco/criar-usuario.php usuario "Nome da pessoa"
 *   php banco/criar-usuario.php usuario "Nome da pessoa" --senha=...
 *   php banco/criar-usuario.php usuario "Nome da pessoa" --renomear=usuario-antigo
 *   php banco/criar-usuario.php usuario "Nome da pessoa" --classe=pre|adol|todas
 *
 * --classe diz de qual classe o professor é: pre (Pré-adolescentes), adol (Adolescentes)
 * ou todas (padrão: ele escolhe a classe em cada aparelho).
 *
 * Sem --senha, a senha é pedida no terminal. Trocar a senha desconecta os
 * aparelhos que estavam com "manter conectado".
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

$args = array_slice($argv, 1);
$senha = null;
$antigo = null;
$classe = false; // false = não informada: mantém a que o usuário já tem
foreach ($args as $i => $a) {
    if (strpos($a, '--senha=') === 0) {
        $senha = substr($a, 8);
        unset($args[$i]);
    } elseif (strpos($a, '--renomear=') === 0) {
        $antigo = mb_strtolower(trim(substr($a, 11)));
        unset($args[$i]);
    } elseif (strpos($a, '--classe=') === 0) {
        $c = mb_strtolower(trim(substr($a, 9)));
        if ($c !== 'todas' && !classeValida($c)) {
            fwrite(STDERR, "Classe inválida: use " . implode(', ', array_keys(CLASSES)) . " ou todas.\n");
            exit(1);
        }
        $classe = $c === 'todas' ? null : $c;
        unset($args[$i]);
    }
}
$args = array_values($args);
if (count($args) < 2) {
    fwrite(STDERR, "Uso: php banco/criar-usuario.php usuario \"Nome da pessoa\" [--senha=...] [--renomear=usuario-antigo] [--classe=pre|adol|todas]\n");
    exit(1);
}
$login = mb_strtolower(trim($args[0]));
$nome = trim($args[1]);
if (!preg_match('/^[a-z0-9._@-]{3,150}$/', $login)) {
    fwrite(STDERR, "Usuário inválido: use de 3 a 150 letras sem acento, números, ponto, hífen ou @.\n");
    exit(1);
}
if ($senha === null) {
    echo 'Senha (mínimo 4 caracteres; ela aparece enquanto você digita): ';
    $senha = rtrim((string) fgets(STDIN), "\r\n");
}
if (strlen($senha) < 4) {
    fwrite(STDERR, "A senha precisa ter pelo menos 4 caracteres.\n");
    exit(1);
}
if (strlen($senha) < 8) {
    echo "Atenção: senha curta. Use uma senha mais forte quando o site estiver na internet.\n";
}

$hash = password_hash($senha, PASSWORD_DEFAULT);
if ($antigo !== null) {
    $st = db()->prepare('UPDATE usuarios SET login = ?, nome = ?, senha_hash = ? WHERE login = ?');
    $st->execute([$login, $nome, $hash, $antigo]);
    if (!$st->rowCount()) {
        fwrite(STDERR, "Usuário \"$antigo\" não encontrado.\n");
        exit(1);
    }
} else {
    db()->prepare(
        'INSERT INTO usuarios (nome, login, senha_hash) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE nome = VALUES(nome), senha_hash = VALUES(senha_hash)'
    )->execute([$nome, $login, $hash]);
}
if ($classe !== false) {
    db()->prepare('UPDATE usuarios SET classe = ? WHERE login = ?')->execute([$classe, $login]);
}
db()->prepare('DELETE a FROM acessos_lembrados a JOIN usuarios u ON u.id = a.usuario_id WHERE u.login = ?')->execute([$login]);

$st = db()->prepare('SELECT classe FROM usuarios WHERE login = ?');
$st->execute([$login]);
$c = $st->fetchColumn();
echo "Pronto: $nome entra na plataforma com o usuário \"$login\" (" . ($c ? 'classe ' . nomeDaClasse($c) : 'as duas classes') . ").\n";
