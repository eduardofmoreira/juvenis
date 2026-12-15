<?php
/*
 * Copie este arquivo para config/config.php e ajuste os valores.
 * O config.php fica fora do Git (tem a senha do banco).
 */
return [
    'banco' => [
        'host'    => '127.0.0.1',
        'porta'   => 3306,
        'nome'    => 'juvenis',
        'usuario' => 'root',
        'senha'   => '',
    ],

    // Fuso usado para saber qual é o "dia da chamada".
    'fuso' => 'America/Sao_Paulo',

    // Pasta onde as fotos dos juvenis são gravadas. Fica FORA da pasta publico/:
    // as fotos só são entregues pelo foto.php, para quem estiver logado.
    'pasta_fotos' => __DIR__ . '/../armazenamento/fotos',

    // Minutos sem uso até a plataforma e o painel pedirem o usuário e a senha de novo.
    // Fechar o navegador também desconecta.
    'minutos_inativo' => 180,
];
