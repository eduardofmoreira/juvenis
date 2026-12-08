<?php
/*
 * Fotos dos juvenis. O upload é recortado em quadrado e reduzido para 480x480,
 * em JPEG, para pesar pouco na TV. Os arquivos ficam fora da pasta publico/ e são
 * entregues pelo publico/foto.php, só para quem está logado.
 */

const FOTO_LADO = 480;
const FOTO_MAX_BYTES = 10485760; // 10 MB

function pastaFotos()
{
    $pasta = config('pasta_fotos', RAIZ . '/armazenamento/fotos');
    if (!is_dir($pasta)) {
        mkdir($pasta, 0775, true);
    }
    return rtrim($pasta, '/\\');
}

/** Caminho do arquivo no disco, ou null se o nome não for de uma foto nossa. */
function caminhoFoto($nome)
{
    if (!is_string($nome) || !preg_match('/^[a-f0-9]{32}\.jpg$/', $nome)) {
        return null;
    }
    return pastaFotos() . '/' . $nome;
}

function apagarFoto($nome)
{
    $c = caminhoFoto($nome);
    if ($c && is_file($c)) {
        unlink($c);
    }
}

/**
 * Processa um item de $_FILES. Devolve [nomeDoArquivo, null] ou [null, mensagemDeErro].
 * Se nenhum arquivo foi enviado, devolve [null, null].
 */
function salvarFoto($upload)
{
    list($img, $erro, $memoria) = abrirImagemEnviada($upload, 'foto');
    if (!$img) {
        return [null, $erro];
    }

    // Recorte quadrado no centro (um pouco acima do meio, onde costuma ficar o rosto)
    $w = imagesx($img);
    $h = imagesy($img);
    $lado = min($w, $h);
    $x = (int) (($w - $lado) / 2);
    $y = $h > $w ? (int) (($h - $lado) * 0.35) : 0;
    $final = imagecreatetruecolor(FOTO_LADO, FOTO_LADO);
    imagefill($final, 0, 0, imagecolorallocate($final, 255, 255, 255));
    imagecopyresampled($final, $img, 0, 0, $x, $y, FOTO_LADO, FOTO_LADO, $lado, $lado);

    $nome = bin2hex(random_bytes(16)) . '.jpg';
    $ok = imagejpeg($final, pastaFotos() . '/' . $nome, 85);
    liberarImagem($img);
    liberarImagem($final);
    ini_set('memory_limit', $memoria);
    if (!$ok) {
        return [null, 'Não foi possível gravar a foto no servidor. Confira a permissão da pasta de fotos.'];
    }
    return [$nome, null];
}

/**
 * Abre a imagem de um item de $_FILES (JPG, PNG, GIF ou WEBP) com o GD.
 * Devolve [imagem, null, memoria_antiga] ou [null, mensagemDeErro|null, null]
 * (null sem mensagem = nenhum arquivo enviado). Quem chama devolve o memory_limit.
 */
function abrirImagemEnviada($upload, $oQue = 'foto')
{
    if (!$upload || !isset($upload['error']) || $upload['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null, null];
    }
    if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE
        || (isset($upload['size']) && $upload['size'] > FOTO_MAX_BYTES)) {
        return [null, "A $oQue é grande demais. Envie uma imagem de até 10 MB.", null];
    }
    if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
        return [null, "Não foi possível receber a $oQue. Tente de novo.", null];
    }
    if (!function_exists('imagecreatetruecolor')) {
        return [null, 'O servidor não tem a extensão GD do PHP, que é necessária para tratar as imagens.', null];
    }
    $info = @getimagesize($upload['tmp_name']);
    $tipos = [IMAGETYPE_JPEG => 'jpeg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
    if (defined('IMAGETYPE_WEBP')) {
        $tipos[IMAGETYPE_WEBP] = 'webp';
    }
    if (!$info || !isset($tipos[$info[2]])) {
        return [null, 'O arquivo não é uma imagem aceita. Use JPG, PNG, GIF ou WEBP.', null];
    }
    if ($info[0] * $info[1] > 40000000) {
        return [null, 'A imagem tem resolução alta demais. Envie uma imagem menor.', null];
    }

    $memoria = ini_get('memory_limit');
    ini_set('memory_limit', '512M');
    $abrir = 'imagecreatefrom' . $tipos[$info[2]];
    $img = function_exists($abrir) ? @$abrir($upload['tmp_name']) : false;
    if (!$img) {
        ini_set('memory_limit', $memoria);
        return [null, 'Não foi possível abrir a imagem. Tente outra.', null];
    }
    if ($info[2] === IMAGETYPE_JPEG) {
        $img = corrigirOrientacao($img, $upload['tmp_name']);
    }
    return [$img, null, $memoria];
}

/** Fotos de celular vêm deitadas: gira conforme o EXIF, quando a extensão existir. */
function corrigirOrientacao($img, $arquivo)
{
    if (!function_exists('exif_read_data')) {
        return $img;
    }
    $exif = @exif_read_data($arquivo);
    $o = isset($exif['Orientation']) ? (int) $exif['Orientation'] : 1;
    $graus = [3 => 180, 6 => -90, 8 => 90];
    if (isset($graus[$o])) {
        $girada = imagerotate($img, $graus[$o], 0);
        if ($girada) {
            liberarImagem($img);
            return $girada;
        }
    }
    return $img;
}

/** No PHP 8+ a imagem é liberada sozinha (e imagedestroy() ficou obsoleta no 8.5). */
function liberarImagem($img)
{
    if (PHP_VERSION_ID < 80000) {
        imagedestroy($img);
    }
}
