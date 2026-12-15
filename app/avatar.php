<?php
/*
 * Avatares ilustrados dos juvenis, desenhados em SVG (abre no Chromium 47 da TV).
 *
 * Um avatar é guardado como um código curto, com as partes separadas por ponto:
 *   genero.pele.cabelo.corCabelo.olhos.roupa.corRoupa.acessorio.fundo
 *   ex.: f.3.trancas.0.redondo.moletom.4.nenhum.2
 *
 * Uma 10ª parte opcional traz os itens da loja vestidos (ver app/loja.php):
 *   f.3.trancas.0.redondo.moletom.4.nenhum.2.bone_azul-cachecol
 *
 * As roupas são sempre de manga e gola fechada (é um software de igreja).
 */

require_once __DIR__ . '/loja.php';

const AVATAR_PELES = [
    '#FFE3D1', '#F7CDA8', '#EBB28B', '#D69A6C', '#BC7B4A', '#9A5D35', '#764329', '#52301E',
];
const AVATAR_CORES_CABELO = [
    'preto'          => '#1F1A1A',
    'castanho-escuro' => '#3D2618',
    'castanho'       => '#6B4128',
    'castanho-claro' => '#9C6B3F',
    'loiro'          => '#DDB55F',
    'ruivo'          => '#B4532A',
];
const AVATAR_CORES_ROUPA = [
    '#E94F4F', '#F28C28', '#F2C230', '#4CB050', '#1FA59A', '#3A8FE0', '#3F51B5', '#8E5BD6', '#E0609A', '#5D6D7E',
];
const AVATAR_FUNDOS = [
    '#FFE7A8', '#CDEBFF', '#FFD3DF', '#D7F5D0', '#E6DBFF', '#FFE0C7', '#CFF3EE', '#E9EDF2',
];
const AVATAR_CABELOS = [
    'curto'           => 'Curto',
    'raspado'         => 'Raspado',
    'topete'          => 'Topete',
    'ondulado'        => 'Ondulado',
    'cacheado'        => 'Cacheado curto',
    'crespo'          => 'Black power',
    'longo'           => 'Longo liso',
    'chanel'          => 'Chanel',
    'rabo'            => 'Rabo de cavalo',
    'coque'           => 'Coque',
    'trancas'         => 'Tranças',
    'cacheado-longo'  => 'Cacheado longo',
];
const AVATAR_OLHOS = ['redondo' => 'Redondos', 'amendoado' => 'Amendoados', 'feliz' => 'Sorrindo'];
const AVATAR_ROUPAS = [
    'camiseta' => 'Camiseta',
    'camisa'   => 'Camisa de gola',
    'moletom'  => 'Moletom',
    'jaqueta'  => 'Jaqueta',
    'golinha'  => 'Blusa de golinha',
];
const AVATAR_ACESSORIOS = ['nenhum' => 'Nenhum', 'oculos' => 'Óculos', 'laco' => 'Laço', 'tiara' => 'Tiara'];

/** Lê um código de avatar. Devolve o array com as partes, ou null se for inválido. */
function avatarLer($codigo)
{
    if (!is_string($codigo)) {
        return null;
    }
    $p = explode('.', trim($codigo));
    $itens = [];
    if (count($p) === 10) {
        $itens = lojaLerItens(array_pop($p));
    }
    if (count($p) !== 9) {
        return null;
    }
    list($g, $pele, $cabelo, $cc, $olhos, $roupa, $rc, $acess, $fundo) = $p;
    $nCabelo = count(AVATAR_CORES_CABELO);
    if (!in_array($g, ['m', 'f'], true)
        || !ctype_digit($pele) || (int) $pele >= count(AVATAR_PELES)
        || !isset(AVATAR_CABELOS[$cabelo])
        || !ctype_digit($cc) || (int) $cc >= $nCabelo
        || !isset(AVATAR_OLHOS[$olhos])
        || !isset(AVATAR_ROUPAS[$roupa])
        || !ctype_digit($rc) || (int) $rc >= count(AVATAR_CORES_ROUPA)
        || !isset(AVATAR_ACESSORIOS[$acess])
        || !ctype_digit($fundo) || (int) $fundo >= count(AVATAR_FUNDOS)) {
        return null;
    }
    return [
        'genero' => $g, 'pele' => (int) $pele, 'cabelo' => $cabelo, 'corCabelo' => (int) $cc,
        'olhos' => $olhos, 'roupa' => $roupa, 'corRoupa' => (int) $rc, 'acessorio' => $acess, 'fundo' => (int) $fundo,
        'itens' => $itens,
    ];
}

/** Código do avatar. Com $comItens, acrescenta os itens da loja vestidos. */
function avatarCodigo(array $a, $comItens = false)
{
    $c = implode('.', [$a['genero'], $a['pele'], $a['cabelo'], $a['corCabelo'], $a['olhos'], $a['roupa'], $a['corRoupa'], $a['acessorio'], $a['fundo']]);
    if ($comItens && !empty($a['itens'])) {
        $c .= '.' . implode('-', $a['itens']);
    }
    return $c;
}

/** Só a parte do cadastro (sem os itens da loja), ou null se o código for inválido. */
function avatarBase($codigo)
{
    $a = avatarLer($codigo);
    return $a ? avatarCodigo($a) : null;
}

/** Avatar aleatório coerente com o gênero ('m' ou 'f'). */
/** O que o "sortear" escolhe para cada gênero (o cadastro deixa combinar qualquer coisa). */
const AVATAR_SORTEIO = [
    'm' => [
        'cabelo'    => ['curto', 'raspado', 'topete', 'ondulado', 'cacheado', 'crespo'],
        'roupa'     => ['camiseta', 'camisa', 'moletom', 'jaqueta'],
        'acessorio' => ['nenhum', 'nenhum', 'nenhum', 'oculos'],
    ],
    'f' => [
        'cabelo'    => ['longo', 'chanel', 'rabo', 'coque', 'trancas', 'cacheado-longo', 'crespo', 'ondulado'],
        'roupa'     => ['camiseta', 'camisa', 'moletom', 'jaqueta', 'golinha'],
        'acessorio' => ['nenhum', 'nenhum', 'oculos', 'laco', 'tiara'],
    ],
];

function avatarSortear($genero = null)
{
    $g = $genero === 'm' || $genero === 'f' ? $genero : (mt_rand(0, 1) ? 'm' : 'f');
    $cabelos = AVATAR_SORTEIO[$g]['cabelo'];
    $roupas = AVATAR_SORTEIO[$g]['roupa'];
    $acess = AVATAR_SORTEIO[$g]['acessorio'];
    $olhos = array_keys(AVATAR_OLHOS);
    return avatarCodigo([
        'genero' => $g,
        'pele' => mt_rand(0, count(AVATAR_PELES) - 1),
        'cabelo' => $cabelos[mt_rand(0, count($cabelos) - 1)],
        'corCabelo' => mt_rand(0, count(AVATAR_CORES_CABELO) - 1),
        'olhos' => $olhos[mt_rand(0, count($olhos) - 1)],
        'roupa' => $roupas[mt_rand(0, count($roupas) - 1)],
        'corRoupa' => mt_rand(0, count(AVATAR_CORES_ROUPA) - 1),
        'acessorio' => $acess[mt_rand(0, count($acess) - 1)],
        'fundo' => mt_rand(0, count(AVATAR_FUNDOS) - 1),
    ]);
}

/** Sugestões prontas e variadas para a galeria do cadastro. */
function avatarSugestoes()
{
    return [
        'm.0.curto.4.redondo.camiseta.5.nenhum.1', 'm.7.crespo.0.feliz.moletom.0.nenhum.0',
        'm.3.topete.2.amendoado.camisa.3.nenhum.4', 'm.5.cacheado.0.redondo.jaqueta.6.oculos.5',
        'm.1.ondulado.5.redondo.camiseta.4.nenhum.3', 'm.6.raspado.0.feliz.camisa.7.nenhum.6',
        'm.2.curto.1.amendoado.moletom.9.oculos.2', 'm.4.cacheado.1.redondo.camiseta.1.nenhum.7',
        'm.0.topete.3.redondo.jaqueta.0.nenhum.0', 'm.7.raspado.0.redondo.camiseta.2.nenhum.3',
        'm.3.ondulado.0.amendoado.moletom.5.nenhum.1', 'm.5.crespo.1.redondo.camisa.4.oculos.4',
        'f.1.longo.4.redondo.golinha.8.laco.2', 'f.6.trancas.0.feliz.moletom.7.nenhum.4',
        'f.3.rabo.2.amendoado.camiseta.5.nenhum.0', 'f.7.crespo.0.redondo.camisa.2.tiara.3',
        'f.0.chanel.5.redondo.jaqueta.6.oculos.1', 'f.4.cacheado-longo.1.feliz.golinha.4.nenhum.5',
        'f.2.coque.3.amendoado.camiseta.8.nenhum.6', 'f.5.longo.0.redondo.moletom.1.laco.7',
        'f.6.cacheado-longo.0.redondo.camiseta.3.tiara.0', 'f.1.rabo.5.feliz.golinha.6.nenhum.3',
        'f.3.ondulado.2.redondo.jaqueta.0.nenhum.2', 'f.7.trancas.1.amendoado.golinha.5.laco.4',
    ];
}

/** Mistura uma cor hex com preto (fator < 0) ou branco (fator > 0). */
function avatarTom($hex, $fator)
{
    $hex = ltrim($hex, '#');
    $rgb = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    foreach ($rgb as &$c) {
        $c = $fator < 0 ? $c * (1 + $fator) : $c + (255 - $c) * $fator;
        $c = max(0, min(255, (int) round($c)));
    }
    return sprintf('#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
}

/** Desenha o avatar. Devolve o SVG completo (desenhado em 200x200, recortado no rosto). */
function avatarSvg(array $a)
{
    $pele = AVATAR_PELES[$a['pele']];
    $peleSombra = avatarTom($pele, -0.14);
    $cabelo = array_values(AVATAR_CORES_CABELO)[$a['corCabelo']];
    $cabeloEscuro = avatarTom($cabelo, -0.25);
    $cabeloBrilho = avatarTom($cabelo, 0.22);
    $roupa = AVATAR_CORES_ROUPA[$a['corRoupa']];
    $roupaEscura = avatarTom($roupa, -0.22);
    $roupaClara = avatarTom($roupa, 0.75);
    $fundo = AVATAR_FUNDOS[$a['fundo']];
    $traco = avatarTom($pele, -0.62);

    // Enquadramento fechado no rosto (lê bem até no tamanho da ficha do jogo, ~40 px)
    $s = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="18 22 164 164" width="200" height="200">';
    $s .= '<defs><clipPath id="c"><circle cx="100" cy="104" r="82"/></clipPath></defs><g clip-path="url(#c)">';
    $itens = isset($a['itens']) ? $a['itens'] : [];
    $partes = [];
    foreach ($itens as $id) {
        $partes[LOJA_ITENS[$id]['parte']] = true;
    }
    $fundoItem = lojaDesenhar($itens, 'fundo');
    $s .= $fundoItem !== '' ? $fundoItem : '<rect width="200" height="200" fill="' . $fundo . '"/>';

    // 1. cabelo de trás
    $s .= avatarCabeloTras($a['cabelo'], $cabelo, $cabeloEscuro);

    // 2. corpo e pescoço
    $corpo = 'M14 214 C14 174 44 155 80 149 L120 149 C156 155 186 174 186 214 Z';
    if ($a['roupa'] === 'moletom') { // capuz atrás do pescoço
        $s .= '<path d="M64 156 C62 126 138 126 136 156 Z" fill="' . $roupaEscura . '"/>';
    }
    $s .= '<path d="M84 116 L84 152 Q100 162 116 152 L116 116 Z" fill="' . $pele . '"/>';
    $s .= '<path d="M84 122 Q100 138 116 122 L116 134 Q100 146 84 134 Z" fill="' . $peleSombra . '"/>';
    $s .= '<path d="' . $corpo . '" fill="' . $roupa . '"/>';
    $s .= avatarRoupa($a['roupa'], $roupa, $roupaEscura, $roupaClara);
    $s .= lojaDesenhar($itens, 'peito');

    // cabelo que cai na frente dos ombros
    $s .= avatarCabeloOmbros($a['cabelo'], $cabelo, $cabeloEscuro);
    $s .= lojaDesenhar($itens, 'pescoco');

    // 3. cabeça
    $s .= '<ellipse cx="62" cy="96" rx="7.5" ry="9.5" fill="' . $pele . '"/><ellipse cx="138" cy="96" rx="7.5" ry="9.5" fill="' . $pele . '"/>';
    $s .= '<ellipse cx="62" cy="96" rx="3.5" ry="5" fill="' . $peleSombra . '"/><ellipse cx="138" cy="96" rx="3.5" ry="5" fill="' . $peleSombra . '"/>';
    $s .= '<ellipse cx="100" cy="90" rx="38" ry="43" fill="' . $pele . '"/>';

    // 4. rosto
    $s .= '<circle cx="79" cy="108" r="6.5" fill="#FF6F7D" opacity=".22"/><circle cx="121" cy="108" r="6.5" fill="#FF6F7D" opacity=".22"/>';
    $s .= avatarOlhos($a['olhos'], $a['genero'], $traco);
    $s .= '<path d="M78 82 Q86 78 93 81 M107 81 Q114 78 122 82" fill="none" stroke="' . $cabeloEscuro . '" stroke-width="3.2" stroke-linecap="round"/>';
    $s .= '<path d="M100 99 Q97 106 102 107" fill="none" stroke="' . $peleSombra . '" stroke-width="2.6" stroke-linecap="round"/>';
    $s .= '<path d="M89 114 Q100 124 111 114 Q100 119 89 114 Z" fill="#FFFFFF" stroke="' . $traco . '" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round"/>';

    // 5. cabelo da frente
    $s .= avatarCabeloFrente($a['cabelo'], $cabelo, $cabeloEscuro, $cabeloBrilho);

    // 6. acessório do cadastro (um item da loja na mesma região tem a preferência)
    $acessorio = $a['acessorio'];
    if (($acessorio === 'oculos' && isset($partes['rosto'])) || (($acessorio === 'laco' || $acessorio === 'tiara') && isset($partes['cabeca']))) {
        $acessorio = 'nenhum';
    }
    $s .= avatarAcessorio($acessorio, $roupa, $roupaEscura);

    // 7. itens da loja por cima
    $s .= lojaDesenhar($itens, 'cabeca') . lojaDesenhar($itens, 'rosto') . lojaDesenhar($itens, 'frente');

    $s .= '</g>' . lojaDesenhar($itens, 'moldura') . '</svg>';
    return $s;
}

function avatarOlhos($tipo, $genero, $traco)
{
    $s = '';
    foreach ([86, 114] as $i => $x) {
        if ($tipo === 'feliz') {
            $s .= '<path d="M' . ($x - 6) . ' 96 Q' . $x . ' 89 ' . ($x + 6) . ' 96" fill="none" stroke="' . $traco . '" stroke-width="3.2" stroke-linecap="round"/>';
        } else {
            $ry = $tipo === 'amendoado' ? 4.2 : 5.6;
            $rx = $tipo === 'amendoado' ? 5.4 : 4.8;
            $s .= '<ellipse cx="' . $x . '" cy="95" rx="' . $rx . '" ry="' . $ry . '" fill="' . $traco . '"/>';
            $s .= '<circle cx="' . ($x + 1.6) . '" cy="93" r="1.7" fill="#FFFFFF"/>';
        }
        if ($genero === 'f') { // cílios
            $lado = $i === 0 ? -1 : 1;
            $bx = $x + $lado * 5;
            $s .= '<path d="M' . $bx . ' ' . ($tipo === 'feliz' ? 94 : 91) . ' l' . ($lado * 3.5) . ' -3" stroke="' . $traco . '" stroke-width="2.2" stroke-linecap="round"/>';
        }
    }
    return $s;
}

function avatarRoupa($tipo, $cor, $escura, $clara)
{
    switch ($tipo) {
        case 'camiseta':
            return '<path d="M80 148 Q100 166 120 148" fill="none" stroke="' . $escura . '" stroke-width="6" stroke-linecap="round"/>'
                . '<path d="M46 214 L50 178 M154 214 L150 178" stroke="' . $escura . '" stroke-width="3" opacity=".5"/>';
        case 'camisa':
            return '<path d="M82 145 L100 160 L88 172 L74 153 Z" fill="' . $clara . '"/>'
                . '<path d="M118 145 L100 160 L112 172 L126 153 Z" fill="' . $clara . '"/>'
                . '<line x1="100" y1="160" x2="100" y2="214" stroke="' . $escura . '" stroke-width="2.5"/>'
                . '<circle cx="104" cy="176" r="2.6" fill="' . $clara . '"/><circle cx="104" cy="192" r="2.6" fill="' . $clara . '"/>';
        case 'moletom':
            return '<path d="M80 148 Q100 166 120 148" fill="none" stroke="' . $escura . '" stroke-width="7" stroke-linecap="round"/>'
                . '<path d="M92 157 L90 182 M108 157 L110 182" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round"/>'
                . '<circle cx="90" cy="184" r="3" fill="#FFFFFF"/><circle cx="110" cy="184" r="3" fill="#FFFFFF"/>'
                . '<path d="M70 214 Q72 196 100 196 Q128 196 130 214" fill="' . $escura . '" opacity=".35"/>';
        case 'jaqueta':
            return '<path d="M78 140 Q100 150 122 140 L124 154 Q100 166 76 154 Z" fill="' . $escura . '"/>'
                . '<line x1="100" y1="160" x2="100" y2="214" stroke="' . $escura . '" stroke-width="4"/>'
                . '<rect x="97" y="164" width="6" height="9" rx="2" fill="#D9D9D9"/>'
                . '<path d="M60 214 L64 186 M140 214 L136 186" stroke="' . $escura . '" stroke-width="3" opacity=".6"/>';
        case 'golinha':
            return '<path d="M100 150 C92 168 72 168 72 150 C82 145 92 145 100 150 Z" fill="#FFFFFF"/>'
                . '<path d="M100 150 C108 168 128 168 128 150 C118 145 108 145 100 150 Z" fill="#FFFFFF"/>'
                . '<circle cx="100" cy="176" r="2.6" fill="' . $escura . '"/><circle cx="100" cy="192" r="2.6" fill="' . $escura . '"/>';
    }
    return '';
}

function avatarCabeloTras($tipo, $cor, $escura)
{
    switch ($tipo) {
        case 'crespo':
            $s = '<ellipse cx="100" cy="76" rx="60" ry="55" fill="' . $cor . '"/>';
            for ($i = 0; $i < 14; $i++) { // borda fofinha
                $t = M_PI * 2 * $i / 14;
                $s .= '<circle cx="' . round(100 + 56 * cos($t), 1) . '" cy="' . round(76 + 51 * sin($t), 1) . '" r="11" fill="' . $cor . '"/>';
            }
            return $s;
        case 'ondulado':
            return '<path d="M56 98 C50 54 76 36 100 36 C124 36 150 54 144 98 C146 114 142 126 132 130 L132 98 L68 98 L68 130 C58 126 54 114 56 98 Z" fill="' . $cor . '"/>';
        case 'longo':
        case 'trancas':
            return '<path d="M55 94 C51 50 76 34 100 34 C124 34 149 50 145 94 L148 160 L52 160 Z" fill="' . $cor . '"/>';
        case 'cacheado-longo':
            $s = '<path d="M52 92 C48 48 76 32 100 32 C124 32 152 48 148 92 L152 160 L48 160 Z" fill="' . $cor . '"/>';
            foreach ([[50, 70], [46, 96], [46, 122], [50, 148], [150, 70], [154, 96], [154, 122], [150, 148], [64, 44], [136, 44], [100, 30], [80, 34], [120, 34]] as $p) {
                $s .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="13" fill="' . $cor . '"/>';
            }
            return $s;
        case 'chanel':
            return '<path d="M55 94 C51 50 76 34 100 34 C124 34 149 50 145 94 L147 128 Q138 136 128 130 L128 100 L72 100 L72 130 Q62 136 53 128 Z" fill="' . $cor . '"/>';
        case 'rabo':
            return '<path d="M128 56 C162 54 172 98 160 138 C154 156 140 154 146 132 C152 106 148 80 126 70 Z" fill="' . $cor . '"/>'
                . '<path d="M140 74 C152 96 152 118 146 136" fill="none" stroke="' . $escura . '" stroke-width="2.5" opacity=".5"/>';
        case 'coque':
            return '<circle cx="100" cy="42" r="21" fill="' . $cor . '"/>'
                . '<path d="M88 34 Q100 26 112 34" fill="none" stroke="' . $escura . '" stroke-width="2.5" opacity=".5"/>';
    }
    return '';
}

/** Mechas e tranças que caem por cima da roupa. */
function avatarCabeloOmbros($tipo, $cor, $escura)
{
    if ($tipo === 'longo') {
        return '<path d="M56 96 C54 130 58 160 66 178 L80 176 C74 156 72 126 74 100 Z" fill="' . $cor . '"/>'
            . '<path d="M144 96 C146 130 142 160 134 178 L120 176 C126 156 128 126 126 100 Z" fill="' . $cor . '"/>';
    }
    if ($tipo === 'trancas') {
        $s = '';
        foreach ([58, 66, 74, 126, 134, 142] as $x) {
            $s .= '<rect x="' . ($x - 3.5) . '" y="96" width="7.5" height="' . (82 + ($x % 3) * 3) . '" rx="3.7" fill="' . $cor . '"/>';
            for ($y = 104; $y < 176; $y += 9) {
                $s .= '<path d="M' . ($x - 3) . ' ' . $y . ' l6 3" stroke="' . $escura . '" stroke-width="1.6" opacity=".7"/>';
            }
        }
        return $s;
    }
    if ($tipo === 'cacheado-longo') {
        $s = '';
        foreach ([[60, 132], [66, 156], [58, 176], [140, 132], [134, 156], [142, 176]] as $p) {
            $s .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="12" fill="' . $cor . '"/>';
        }
        return $s;
    }
    return '';
}

function avatarCabeloFrente($tipo, $cor, $escura, $brilho)
{
    $f = '" fill="' . $cor . '"/>';
    switch ($tipo) {
        case 'curto':
            return '<path d="M62 94 C56 58 76 42 100 42 C124 42 144 58 138 94 C134 78 128 70 120 66 C108 74 88 74 76 68 C70 74 64 82 62 94 Z' . $f;
        case 'raspado':
            return '<path d="M63 88 C61 58 80 47 100 47 C120 47 139 58 137 88 C132 70 120 62 100 62 C80 62 68 70 63 88 Z" fill="' . $cor . '" opacity=".9"/>';
        case 'topete':
            return '<path d="M62 92 C56 60 70 40 94 34 C112 30 132 34 138 50 C144 62 140 78 138 92 C134 78 128 72 120 70 C114 58 98 54 86 62 C76 64 66 76 62 92 Z' . $f
                . '<path d="M90 44 C104 36 122 38 130 48" fill="none" stroke="' . $brilho . '" stroke-width="3" stroke-linecap="round" opacity=".7"/>';
        case 'ondulado':
            return '<path d="M61 96 C55 58 78 40 102 40 C126 40 146 58 139 94 C132 76 118 66 104 66 C96 74 82 74 74 70 C68 78 63 86 61 96 Z' . $f
                . '<path d="M80 54 Q92 48 104 52" fill="none" stroke="' . $brilho . '" stroke-width="3" stroke-linecap="round" opacity=".6"/>';
        case 'cacheado':
            $s = '<path d="M63 90 C61 58 80 46 100 46 C120 46 139 58 137 90 C132 72 120 64 100 64 C80 64 68 72 63 90 Z' . $f;
            for ($i = 0; $i <= 10; $i++) {
                $t = M_PI * (1.05 + 0.9 * $i / 10);
                $s .= '<circle cx="' . round(100 + 39 * cos($t), 1) . '" cy="' . round(84 + 40 * sin($t), 1) . '" r="10" fill="' . $cor . '"/>';
            }
            foreach ([[84, 56], [100, 52], [116, 56], [92, 64], [108, 64]] as $p) {
                $s .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="9" fill="' . $cor . '"/>';
            }
            return $s;
        case 'crespo':
            return '<path d="M64 88 C64 62 80 54 100 54 C120 54 136 62 136 88 C131 74 118 67 100 67 C82 67 69 74 64 88 Z' . $f;
        case 'longo':
            return '<path d="M61 100 C55 58 78 40 100 40 C124 40 145 58 139 100 C135 80 124 66 110 60 C100 72 82 74 67 82 C64 88 62 94 61 100 Z' . $f
                . '<path d="M106 46 Q122 48 130 60" fill="none" stroke="' . avatarTom($cor, 0.22) . '" stroke-width="3" stroke-linecap="round" opacity=".6"/>';
        case 'trancas':
            return '<path d="M62 94 C58 58 78 41 100 41 C122 41 142 58 138 94 C134 76 122 64 100 62 C78 64 66 76 62 94 Z' . $f
                . '<path d="M100 42 L100 62" stroke="' . $escura . '" stroke-width="2.5" opacity=".7"/>'
                . '<path d="M82 48 L80 64 M118 48 L120 64 M72 58 L70 74 M128 58 L130 74" stroke="' . $escura . '" stroke-width="2" opacity=".5"/>';
        case 'cacheado-longo':
            $s = '<path d="M62 96 C58 58 78 42 100 42 C122 42 142 58 138 96 C134 78 122 66 100 64 C78 66 66 78 62 96 Z' . $f;
            foreach ([[70, 66], [82, 56], [96, 52], [110, 54], [124, 60], [132, 72], [66, 80]] as $p) {
                $s .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="9" fill="' . $cor . '"/>';
            }
            return $s;
        case 'chanel':
            return '<path d="M61 98 C57 58 78 41 100 41 C122 41 143 58 139 98 C138 86 136 78 134 74 L66 74 C64 78 62 86 61 98 Z' . $f
                . '<path d="M72 50 Q86 44 100 46" fill="none" stroke="' . avatarTom($cor, 0.22) . '" stroke-width="3" stroke-linecap="round" opacity=".6"/>';
        case 'rabo':
        case 'coque':
            return '<path d="M62 92 C58 58 78 44 100 44 C122 44 142 58 138 92 C134 74 122 62 100 60 C78 62 66 74 62 92 Z' . $f
                . '<path d="M78 56 Q92 50 106 52" fill="none" stroke="' . avatarTom($cor, 0.22) . '" stroke-width="3" stroke-linecap="round" opacity=".6"/>'
                . ($tipo === 'rabo' ? '<circle cx="134" cy="64" r="5" fill="' . $escura . '"/>' : '<rect x="88" y="56" width="24" height="5" rx="2.5" fill="' . $escura . '"/>');
    }
    return '';
}

function avatarAcessorio($tipo, $cor, $escura)
{
    switch ($tipo) {
        case 'oculos':
            return '<g fill="#FFFFFF" fill-opacity=".18" stroke="#2B2B33" stroke-width="3">'
                . '<circle cx="86" cy="95" r="10.5"/><circle cx="114" cy="95" r="10.5"/></g>'
                . '<path d="M96.5 94 Q100 91 103.5 94 M75.5 93 L64 90 M124.5 93 L136 90" fill="none" stroke="#2B2B33" stroke-width="3" stroke-linecap="round"/>';
        case 'laco':
            return '<g transform="translate(128 58) rotate(20)">'
                . '<path d="M0 0 L-14 -9 L-14 9 Z M0 0 L14 -9 L14 9 Z" fill="' . $cor . '" stroke="' . $escura . '" stroke-width="2" stroke-linejoin="round"/>'
                . '<circle r="4.5" fill="' . $escura . '"/></g>';
        case 'tiara':
            return '<path d="M63 76 C70 46 130 46 137 76" fill="none" stroke="' . $cor . '" stroke-width="7" stroke-linecap="round"/>'
                . '<path d="M63 76 C70 46 130 46 137 76" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" opacity=".45" stroke-dasharray="2 7"/>';
    }
    return '';
}

/* ---------- Editor do avatar (cadastro do juvenil no painel e "Meu avatar" no celular) ---------- */

/** Botões redondos de cor (rádio) para pele, cabelo, roupa e fundo. */
function avatarAmostras($campo, array $cores, $atual, $titulo)
{
    $h = '<div class="amostras" role="radiogroup" aria-label="' . e($titulo) . '">';
    foreach (array_values($cores) as $i => $cor) {
        $h .= '<label title="' . e($titulo . ' ' . ($i + 1)) . '"><input type="radio" name="av_' . $campo . '" value="' . $i . '"'
            . ($i === (int) $atual ? ' checked' : '') . '><span style="background:' . e($cor) . '"></span></label>';
    }
    return $h . '</div>';
}

function avatarOpcoes($campo, array $lista, $atual)
{
    $h = '<select name="av_' . $campo . '" id="av_' . $campo . '">';
    foreach ($lista as $valor => $rotulo) {
        $h .= '<option value="' . e($valor) . '"' . ($valor === $atual ? ' selected' : '') . '>' . e($rotulo) . '</option>';
    }
    return $h . '</select>';
}

/**
 * Escreve o editor dentro de um <form>: o campo escondido "avatar" leva o código
 * genero.pele.cabelo.corCabelo.olhos.roupa.corRoupa.acessorio.fundo.
 * $base é o caminho até a pasta publico/ ("../" no painel e na área do juvenil).
 */
function avatarEditor(array $av, $base)
{
    ?>
  <fieldset class="avatar-editor">
    <legend>Avatar</legend>
    <input type="hidden" name="avatar" id="avatar" value="<?= e(avatarCodigo($av)) ?>">
    <div class="avatar-topo">
      <img id="avatar-previa" class="avatar grande" src="<?= e($base) ?>avatar.php?a=<?= e(rawurlencode(avatarCodigo($av))) ?>" alt="Avatar escolhido">
      <div>
        <div class="seg" role="radiogroup" aria-label="Gênero">
          <label><input type="radio" name="av_genero" value="m" <?= $av['genero'] === 'm' ? 'checked' : '' ?>><span>Menino</span></label>
          <label><input type="radio" name="av_genero" value="f" <?= $av['genero'] === 'f' ? 'checked' : '' ?>><span>Menina</span></label>
        </div>
        <button type="button" class="alt" id="avatar-sortear">Sortear outro</button>
        <p class="dica">Escolha uma sugestão abaixo ou ajuste cada detalhe.</p>
      </div>
    </div>

    <div class="galeria" id="avatar-galeria">
      <?php foreach (avatarSugestoes() as $sug): ?>
        <button type="button" data-avatar="<?= e($sug) ?>" class="<?= $sug[0] === $av['genero'] ? '' : 'oculto' ?>"><img src="<?= e($base) ?>avatar.php?a=<?= e(rawurlencode($sug)) ?>" alt="Sugestão de avatar"></button>
      <?php endforeach; ?>
    </div>

    <div class="avatar-campos">
      <div><span class="rotulo">Pele</span><?= avatarAmostras('pele', AVATAR_PELES, $av['pele'], 'Tom de pele') ?></div>
      <div><label for="av_cabelo" class="rotulo">Cabelo</label><?= avatarOpcoes('cabelo', AVATAR_CABELOS, $av['cabelo']) ?></div>
      <div><span class="rotulo">Cor do cabelo</span><?= avatarAmostras('corCabelo', AVATAR_CORES_CABELO, $av['corCabelo'], 'Cor do cabelo') ?></div>
      <div><label for="av_olhos" class="rotulo">Olhos</label><?= avatarOpcoes('olhos', AVATAR_OLHOS, $av['olhos']) ?></div>
      <div><label for="av_roupa" class="rotulo">Roupa</label><?= avatarOpcoes('roupa', AVATAR_ROUPAS, $av['roupa']) ?></div>
      <div><span class="rotulo">Cor da roupa</span><?= avatarAmostras('corRoupa', AVATAR_CORES_ROUPA, $av['corRoupa'], 'Cor da roupa') ?></div>
      <div><label for="av_acessorio" class="rotulo">Acessório</label><?= avatarOpcoes('acessorio', AVATAR_ACESSORIOS, $av['acessorio']) ?></div>
      <div><span class="rotulo">Fundo</span><?= avatarAmostras('fundo', AVATAR_FUNDOS, $av['fundo'], 'Fundo') ?></div>
    </div>
  </fieldset>
<script>
// Editor do avatar: monta o código genero.pele.cabelo.corCabelo.olhos.roupa.corRoupa.acessorio.fundo
var AVATAR = <?= json_encode(['sorteio' => AVATAR_SORTEIO, 'olhos' => array_keys(AVATAR_OLHOS),
    'base' => $base, 'n' => ['pele' => count(AVATAR_PELES), 'corCabelo' => count(AVATAR_CORES_CABELO), 'corRoupa' => count(AVATAR_CORES_ROUPA), 'fundo' => count(AVATAR_FUNDOS)]]) ?>;
(function () {
  var form = document.getElementById('avatar').form;
  var partes = ['genero', 'pele', 'cabelo', 'corCabelo', 'olhos', 'roupa', 'corRoupa', 'acessorio', 'fundo'];
  function ler(campo) {
    var el = form.elements['av_' + campo];
    if (el.tagName === 'SELECT') return el.value;
    for (var i = 0; i < el.length; i++) if (el[i].checked) return el[i].value;
    return '';
  }
  function escrever(campo, valor) {
    var el = form.elements['av_' + campo];
    if (el.tagName === 'SELECT') { el.value = valor; return; }
    for (var i = 0; i < el.length; i++) el[i].checked = el[i].value === String(valor);
  }
  function atualizar() {
    var codigo = partes.map(ler).join('.');
    document.getElementById('avatar').value = codigo;
    document.getElementById('avatar-previa').src = AVATAR.base + 'avatar.php?a=' + encodeURIComponent(codigo);
    var g = ler('genero'), bts = document.querySelectorAll('#avatar-galeria button');
    for (var i = 0; i < bts.length; i++) bts[i].className = bts[i].getAttribute('data-avatar').charAt(0) === g ? '' : 'oculto';
  }
  function aplicar(codigo) {
    var v = codigo.split('.');
    for (var i = 0; i < partes.length; i++) escrever(partes[i], v[i]);
    atualizar();
  }
  function sorteio(lista) { return lista[Math.floor(Math.random() * lista.length)]; }
  function num(n) { return Math.floor(Math.random() * n); }
  document.getElementById('avatar-sortear').addEventListener('click', function () {
    var g = ler('genero'), r = AVATAR.sorteio[g];
    aplicar([g, num(AVATAR.n.pele), sorteio(r.cabelo), num(AVATAR.n.corCabelo), sorteio(AVATAR.olhos),
      sorteio(r.roupa), num(AVATAR.n.corRoupa), sorteio(r.acessorio), num(AVATAR.n.fundo)].join('.'));
  });
  document.getElementById('avatar-galeria').addEventListener('click', function (ev) {
    var b = ev.target;
    while (b && b.tagName !== 'BUTTON') b = b.parentNode;
    if (b && b.getAttribute('data-avatar')) aplicar(b.getAttribute('data-avatar'));
  });
  var campos = form.querySelectorAll('[name^="av_"]');
  for (var i = 0; i < campos.length; i++) campos[i].addEventListener('change', atualizar);
})();

</script>
<?php
}
