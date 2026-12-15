<?php
/* Endereço curto do login do painel de administração: /admin/entrar.php. */
require __DIR__ . '/../../app/bootstrap.php';

redirecionar('../entrar.php?painel=1');
