<?php
/*
 * Envia o lembrete diário de estudo (Web Push) para quem escolheu a hora atual e ainda
 * não marcou "Estudei hoje". Rodar pelo cron no começo de cada hora:
 *   php banco/enviar-lembretes.php            (envia)
 *   php banco/enviar-lembretes.php --teste=ID (envia agora para o juvenil ID, sem conferir hora nem estudo)
 * Inscrições que o serviço de push diz não existirem mais (404/410) são apagadas.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../app/bootstrap.php';

$chaves = lembreteChaves();
if (!$chaves) {
    fwrite(STDERR, "Sem chaves VAPID (armazenamento/vapid.json): ninguém ligou o lembrete ainda.\n");
    exit(0);
}

$teste = null;
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--teste=(\d+)$/', $a, $m)) {
        $teste = (int) $m[1];
    }
}
$hoje = hoje();

if ($teste) {
    $st = db()->prepare('SELECT l.id, l.endpoint FROM lembretes l WHERE l.juvenil_id = ?');
    $st->execute([$teste]);
} else {
    // Só juvenis ativos, de igreja ativa, que ainda não estudaram hoje
    $st = db()->prepare(
        'SELECT l.id, l.endpoint FROM lembretes l
           JOIN juvenis j ON j.id = l.juvenil_id AND j.ativo = 1
           JOIN igrejas i ON i.id = j.igreja_id AND i.ativo = 1
          WHERE l.hora = ? AND (l.ultimo_envio IS NULL OR l.ultimo_envio < ?)
            AND NOT EXISTS (SELECT 1 FROM estudos e WHERE e.juvenil_id = l.juvenil_id AND e.data = ?)'
    );
    $st->execute([(int) date('G'), $hoje, $hoje]);
}

$enviados = 0;
$apagados = 0;
$falhas = 0;
foreach ($st->fetchAll() as $l) {
    $codigo = enviarPush($l['endpoint'], $chaves);
    if ($codigo >= 200 && $codigo < 300) {
        $enviados++;
        if (!$teste) {
            db()->prepare('UPDATE lembretes SET ultimo_envio = ? WHERE id = ?')->execute([$hoje, $l['id']]);
        }
    } elseif ($codigo === 404 || $codigo === 410) {
        $apagados++;
        db()->prepare('DELETE FROM lembretes WHERE id = ?')->execute([$l['id']]);
    } else {
        $falhas++;
        fwrite(STDERR, 'Falha no envio ' . $l['id'] . ': HTTP ' . $codigo . "\n");
    }
}
echo date('Y-m-d H:i') . " lembretes: $enviados enviados, $apagados inscrições vencidas apagadas, $falhas falhas\n";
