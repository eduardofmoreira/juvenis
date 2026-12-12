<?php
/*
 * Lembrete diário de estudo (Web Push) da área do juvenil.
 *
 * - O juvenil liga o lembrete na página da lição (publico/eu/licao.php) e escolhe a hora.
 *   O navegador gera uma inscrição (endpoint + chaves), gravada na tabela lembretes.
 * - banco/enviar-lembretes.php roda de hora em hora (cron) e avisa quem escolheu aquela hora
 *   e ainda não marcou "Estudei hoje".
 * - O aviso vai SEM conteúdo (dispensa criptografar a mensagem). Ao recebê-lo, o sw.js busca o
 *   texto em eu/lembrete.php?texto, com a sessão do aparelho: a lição e o dia, nunca o nome.
 * - As chaves VAPID são geradas no primeiro uso e ficam em armazenamento/vapid.json (fora da web).
 */

const LEMBRETE_HORAS = [6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21];
const LEMBRETE_HORA_PADRAO = 19;

function b64url($bin)
{
    return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

function b64urlDecode($txt)
{
    return base64_decode(strtr($txt, '-_', '+/') . str_repeat('=', (4 - strlen($txt) % 4) % 4));
}

/**
 * Chaves VAPID: ['publica' => base64url do ponto P-256 (65 bytes), 'privada' => PEM, 'sub' => contato].
 * Gera e grava na primeira vez; $site ("https://dominio") vira o contato exigido pelos serviços de push.
 */
function lembreteChaves($site = null)
{
    $arquivo = config('arquivo_vapid', RAIZ . '/armazenamento/vapid.json');
    if (is_file($arquivo)) {
        $c = json_decode((string) file_get_contents($arquivo), true);
        if (!empty($c['publica']) && !empty($c['privada'])) {
            return $c;
        }
    }
    if (!$site) {
        return null;
    }
    $opcoes = ['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC];
    $k = @openssl_pkey_new($opcoes);
    if (!$k) {
        // No Windows (WAMP) o OpenSSL não acha um openssl.cnf sozinho: usa o mínimo do app/
        foreach ([__DIR__ . '/openssl.cnf', dirname(PHP_EXTENSION_DIR) . '/extras/ssl/openssl.cnf'] as $cnf) {
            if (is_file($cnf) && ($k = @openssl_pkey_new($opcoes + ['config' => $cnf]))) {
                $opcoes['config'] = $cnf;
                break;
            }
        }
    }
    if (!$k) {
        return null;
    }
    $d = openssl_pkey_get_details($k);
    openssl_pkey_export($k, $pem, null, $opcoes);
    $ponto = "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
    $c = ['publica' => b64url($ponto), 'privada' => $pem, 'sub' => $site];
    if (!is_dir(dirname($arquivo))) {
        @mkdir(dirname($arquivo), 0770, true);
    }
    if (@file_put_contents($arquivo, json_encode($c)) === false) {
        return null;
    }
    @chmod($arquivo, 0600);
    return $c;
}

/** Endereço do site ("https://dominio") a partir da requisição atual. */
function lembreteSite()
{
    $host = isset($_SERVER['HTTP_HOST']) ? preg_replace('/[^a-z0-9.:\-]/i', '', $_SERVER['HTTP_HOST']) : '';
    return $host === '' ? null : 'https://' . $host;
}

/** Assinatura ES256 (r||s, 64 bytes) a partir da assinatura DER do OpenSSL. */
function assinaturaEs256($dados, $pem)
{
    if (!openssl_sign($dados, $der, $pem, OPENSSL_ALGO_SHA256)) {
        return null;
    }
    // DER: 30 len 02 lenR R 02 lenS S
    $pos = 3;
    $lenR = ord($der[$pos]);
    $r = substr($der, $pos + 1, $lenR);
    $pos += 1 + $lenR + 1;
    $lenS = ord($der[$pos]);
    $s = substr($der, $pos + 1, $lenS);
    $fix = function ($n) { return str_pad(ltrim($n, "\0"), 32, "\0", STR_PAD_LEFT); };
    return $fix($r) . $fix($s);
}

/**
 * Envia um aviso sem conteúdo para a inscrição. Devolve o código HTTP do serviço de push
 * (201 = entregue; 404/410 = inscrição que não existe mais) ou 0 se não conseguiu enviar.
 */
function enviarPush($endpoint, array $chaves)
{
    $p = parse_url($endpoint);
    if (empty($p['scheme']) || $p['scheme'] !== 'https' || empty($p['host'])) {
        return 0;
    }
    $aud = 'https://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
    $jwt = b64url(json_encode(['typ' => 'JWT', 'alg' => 'ES256'])) . '.'
         . b64url(json_encode(['aud' => $aud, 'exp' => time() + 12 * 3600, 'sub' => $chaves['sub'] ?: 'https://localhost']));
    $assinatura = assinaturaEs256($jwt, $chaves['privada']);
    if ($assinatura === null) {
        return 0;
    }
    $jwt .= '.' . b64url($assinatura);
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => '',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            'Authorization: vapid t=' . $jwt . ', k=' . $chaves['publica'],
            'TTL: 14400',          // se o celular estiver desligado, vale por 4 horas
            'Urgency: normal',
            'Content-Length: 0',
        ],
    ]);
    curl_exec($ch);
    $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $codigo;
}

/** Endpoint aceitável: https e de um serviço de push conhecido (evita usar o servidor para chamar outros sites). */
function endpointValido($url)
{
    $p = parse_url((string) $url);
    if (!$p || empty($p['scheme']) || $p['scheme'] !== 'https' || empty($p['host']) || strlen($url) > 1000) {
        return false;
    }
    return (bool) preg_match('/(^|\.)(googleapis\.com|mozilla\.com|mozaws\.net|push\.apple\.com|notify\.windows\.com|push\.services\.mozilla\.com)$/i', $p['host']);
}

/** Texto do lembrete para o juvenil logado (lição e dia de hoje). Nunca leva o nome: aparece na tela bloqueada. */
function textoDoLembrete()
{
    $s = licaoDaSemana(hoje());
    if (!$s || $s['dia'] === null || empty($s['licao']['days'][$s['dia']])) {
        return ['titulo' => 'Hora de estudar a lição!', 'corpo' => 'Seu estudo de hoje está esperando no Passaporte do Céu.'];
    }
    $d = $s['licao']['days'][$s['dia']];
    return [
        'titulo' => 'Hora de estudar! Lição ' . (int) $s['licao']['n'],
        'corpo' => $d['d'] . ': ' . mb_strimwidth($d['t'], 0, 120, '…'),
    ];
}
