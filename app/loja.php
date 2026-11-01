<?php
/*
 * Loja de talentos: itens que os juvenis compram (ou conquistam) para o avatar.
 *
 * Cada item ocupa uma "parte" do avatar e só cabe um por parte. Os itens vestidos
 * entram no código do avatar como 10ª parte, separados por hífen:
 *   f.3.trancas.0.redondo.moletom.4.nenhum.2.bone_azul-cachecol
 *
 * Tudo continua recatado: nada muda a roupa, os itens só se somam a ela.
 * Este arquivo é usado também pelo publico/avatar.php, que não abre o banco:
 * as funções que consultam o banco só são chamadas pelas páginas com bootstrap.
 */

const LOJA_PARTES = [
    'cabeca'  => 'Cabeça',
    'rosto'   => 'Rosto',
    'pescoco' => 'Pescoço',
    'peito'   => 'Peito',
    'cintura' => 'Cintura',
    'mao_esq' => 'Mão esquerda',
    'mao_dir' => 'Mão direita',
    'fundo'   => 'Fundo',
    'moldura' => 'Moldura',
];

/*
 * preco:  talentos para comprar
 * nivel:  nível mínimo para comprar (opcional)
 * versos: itens da Armadura de Deus, liberados (de graça) depois de recitar esse número de versos
 * parte:  null = não aparece no avatar (só na coleção)
 */
const LOJA_ITENS = [
    'bone_azul'        => ['nome' => 'Boné azul', 'parte' => 'cabeca', 'preco' => 60],
    'bone_vermelho'    => ['nome' => 'Boné vermelho', 'parte' => 'cabeca', 'preco' => 60],
    'bone_verde'       => ['nome' => 'Boné verde', 'parte' => 'cabeca', 'preco' => 60],
    'gorro'            => ['nome' => 'Gorro com pompom', 'parte' => 'cabeca', 'preco' => 80],
    'fones'            => ['nome' => 'Fones de ouvido', 'parte' => 'cabeca', 'preco' => 100],
    'chapeu'           => ['nome' => 'Chapéu de explorador', 'parte' => 'cabeca', 'preco' => 120],
    'coroa'            => ['nome' => 'Coroa da vida', 'parte' => 'cabeca', 'preco' => 600, 'nivel' => 6, 'ref' => 'Apocalipse 2:10'],
    'oculos_sol'       => ['nome' => 'Óculos escuros', 'parte' => 'rosto', 'preco' => 70],
    'gravata'          => ['nome' => 'Gravata-borboleta', 'parte' => 'pescoco', 'preco' => 50],
    'cachecol'         => ['nome' => 'Cachecol listrado', 'parte' => 'pescoco', 'preco' => 80],
    'medalha'          => ['nome' => 'Medalha de ouro', 'parte' => 'pescoco', 'preco' => 150, 'nivel' => 3],
    'fundo_por_do_sol' => ['nome' => 'Fundo pôr do sol', 'parte' => 'fundo', 'preco' => 100],
    'fundo_estrelas'   => ['nome' => 'Fundo céu estrelado', 'parte' => 'fundo', 'preco' => 120, 'ref' => 'Gênesis 15:5'],
    'fundo_montanha'   => ['nome' => 'Fundo montanha', 'parte' => 'fundo', 'preco' => 120],
    'fundo_mar'        => ['nome' => 'Fundo mar', 'parte' => 'fundo', 'preco' => 120],
    'moldura_prata'    => ['nome' => 'Moldura de prata', 'parte' => 'moldura', 'preco' => 150],
    'moldura_arco_iris' => ['nome' => 'Moldura arco-íris', 'parte' => 'moldura', 'preco' => 250, 'ref' => 'Gênesis 9:13'],
    'moldura_ouro'     => ['nome' => 'Moldura de ouro', 'parte' => 'moldura', 'preco' => 300, 'nivel' => 4],
    // Armadura de Deus (Efésios 6:14-17): uma peça a cada verso recitado de memória
    'cinto'            => ['nome' => 'Cinto da verdade', 'parte' => 'cintura', 'versos' => 1, 'ref' => 'Efésios 6:14'],
    'couraca'          => ['nome' => 'Couraça da justiça', 'parte' => 'peito', 'versos' => 2, 'ref' => 'Efésios 6:14'],
    'calcado'          => ['nome' => 'Calçado do evangelho da paz', 'parte' => null, 'versos' => 3, 'ref' => 'Efésios 6:15'],
    'escudo'           => ['nome' => 'Escudo da fé', 'parte' => 'mao_esq', 'versos' => 4, 'ref' => 'Efésios 6:16'],
    'capacete'         => ['nome' => 'Capacete da salvação', 'parte' => 'cabeca', 'versos' => 5, 'ref' => 'Efésios 6:17'],
    'espada'           => ['nome' => 'Espada do Espírito', 'parte' => 'mao_dir', 'versos' => 6, 'ref' => 'Efésios 6:17'],
];

/** Itens vestidos a partir do texto "item-item". Ignora o que não existe e repete parte. */
function lojaLerItens($texto)
{
    $itens = [];
    $partes = [];
    foreach (explode('-', (string) $texto) as $id) {
        if ($id === '' || !isset(LOJA_ITENS[$id]) || LOJA_ITENS[$id]['parte'] === null) {
            continue;
        }
        $parte = LOJA_ITENS[$id]['parte'];
        if (isset($partes[$parte])) {
            continue;
        }
        $partes[$parte] = true;
        $itens[] = $id;
    }
    return $itens;
}

/** Item da Armadura de Deus (não se compra, se conquista)? */
function lojaEArmadura($id)
{
    return isset(LOJA_ITENS[$id]['versos']);
}

/** Desenha os itens de uma camada do avatar (fundo, peito, pescoco, cabeca, rosto, frente, moldura). */
function lojaDesenhar(array $itens, $camada)
{
    $s = '';
    foreach ($itens as $id) {
        $parte = LOJA_ITENS[$id]['parte'];
        $camadaDoItem = $parte === 'cintura' ? 'peito' : ($parte === 'mao_esq' || $parte === 'mao_dir' ? 'frente' : $parte);
        if ($camadaDoItem === $camada) {
            $s .= lojaSvgItem($id);
        }
    }
    return $s;
}

function lojaSvgItem($id)
{
    $prata = '#C9D1DB';
    $prataEscura = '#7D8A99';
    $ouro = '#F2C230';
    $ouroEscuro = '#B8860B';
    switch ($id) {
        case 'bone_azul':
        case 'bone_vermelho':
        case 'bone_verde':
            $cor = ['bone_azul' => '#3A8FE0', 'bone_vermelho' => '#E94F4F', 'bone_verde' => '#4CB050'][$id];
            $esc = avatarTom($cor, -0.28);
            return '<path d="M61 72 C58 42 78 31 100 31 C122 31 142 42 139 72 Q100 62 61 72 Z" fill="' . $cor . '"/>'
                . '<path d="M100 33 L100 66 M80 38 Q87 52 85 68 M120 38 Q113 52 115 68" fill="none" stroke="' . $esc . '" stroke-width="1.8" opacity=".45"/>'
                . '<circle cx="100" cy="32" r="3.5" fill="' . $esc . '"/>'
                . '<path d="M57 72 Q100 57 143 72 Q147 80 100 80 Q53 80 57 72 Z" fill="' . $esc . '"/>';
        case 'gorro':
            $cor = '#8E5BD6';
            $esc = avatarTom($cor, -0.25);
            return '<path d="M60 78 C56 40 78 27 100 27 C122 27 144 40 140 78 Z" fill="' . $cor . '"/>'
                . '<path d="M80 34 L78 66 M100 28 L100 64 M120 34 L122 66" stroke="' . $esc . '" stroke-width="2" opacity=".35"/>'
                . '<path d="M57 68 Q100 57 143 68 L144 81 Q100 70 56 81 Z" fill="' . $esc . '"/>'
                . '<path d="M66 70 L66 79 M76 67 L76 76 M88 65 L88 74 M100 64 L100 73 M112 65 L112 74 M124 67 L124 76 M134 70 L134 79" stroke="' . $cor . '" stroke-width="2" opacity=".6"/>'
                . '<circle cx="100" cy="24" r="9" fill="#FFFFFF"/><circle cx="97" cy="21" r="3" fill="#E9EDF2"/>';
        case 'fones':
            $cor = '#1FA59A';
            return '<path d="M60 94 C56 20 144 20 140 94" fill="none" stroke="#2B2B33" stroke-width="7" stroke-linecap="round"/>'
                . '<rect x="49" y="81" width="18" height="31" rx="8" fill="' . $cor . '" stroke="#2B2B33" stroke-width="3"/>'
                . '<rect x="133" y="81" width="18" height="31" rx="8" fill="' . $cor . '" stroke="#2B2B33" stroke-width="3"/>';
        case 'chapeu':
            $cor = '#C8A165';
            $esc = avatarTom($cor, -0.3);
            return '<ellipse cx="100" cy="66" rx="55" ry="10" fill="' . avatarTom($cor, -0.12) . '"/>'
                . '<path d="M70 66 C69 38 82 29 100 29 C118 29 131 38 130 66 Z" fill="' . $cor . '"/>'
                . '<path d="M70 55 L130 55 L130 64 L70 64 Z" fill="' . $esc . '"/>'
                . '<path d="M84 34 Q100 42 116 34" fill="none" stroke="' . $esc . '" stroke-width="2" opacity=".5"/>';
        case 'coroa':
            return '<path d="M68 60 L65 30 L83 45 L100 23 L117 45 L135 30 L132 60 Z" fill="' . $ouro . '" stroke="' . $ouroEscuro . '" stroke-width="2.5" stroke-linejoin="round"/>'
                . '<rect x="66" y="51" width="68" height="10" rx="3" fill="#E0A800" stroke="' . $ouroEscuro . '" stroke-width="2"/>'
                . '<circle cx="84" cy="56" r="3.2" fill="#E94F4F"/><circle cx="100" cy="56" r="3.2" fill="#3A8FE0"/><circle cx="116" cy="56" r="3.2" fill="#4CB050"/>'
                . '<circle cx="65" cy="30" r="3.6" fill="#FFF3C4"/><circle cx="100" cy="23" r="3.6" fill="#FFF3C4"/><circle cx="135" cy="30" r="3.6" fill="#FFF3C4"/>';
        case 'capacete':
            return '<path d="M84 34 C80 4 120 4 116 34 Q100 26 84 34 Z" fill="#D63A3A"/>'
                . '<path d="M58 90 C52 40 78 27 100 27 C122 27 148 40 142 90 L132 90 L132 73 Q100 62 68 73 L68 90 Z" fill="' . $prata . '" stroke="' . $prataEscura . '" stroke-width="2.5" stroke-linejoin="round"/>'
                . '<path d="M67 73 Q100 61 133 73" fill="none" stroke="' . $prataEscura . '" stroke-width="4"/>'
                . '<path d="M100 29 L100 64" stroke="#FFFFFF" stroke-width="3" opacity=".7"/>';
        case 'oculos_sol':
            return '<g fill="#1F2430" fill-opacity=".9" stroke="#1F2430" stroke-width="3">'
                . '<rect x="74" y="87" width="24" height="16" rx="6"/><rect x="102" y="87" width="24" height="16" rx="6"/></g>'
                . '<path d="M98 93 Q100 91 102 93 M74 92 L63 89 M126 92 L137 89" fill="none" stroke="#1F2430" stroke-width="3" stroke-linecap="round"/>'
                . '<path d="M79 92 L86 92 M107 92 L114 92" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" opacity=".55"/>';
        case 'gravata':
            return '<path d="M100 156 L85 147 L85 165 Z M100 156 L115 147 L115 165 Z" fill="#D63A3A" stroke="#8E1B2A" stroke-width="1.8" stroke-linejoin="round"/>'
                . '<rect x="95.5" y="151.5" width="9" height="9" rx="2.5" fill="#8E1B2A"/>';
        case 'cachecol':
            return '<path d="M104 158 L99 197 L117 199 L119 156 Z" fill="#C93A3A"/>'
                . '<path d="M101 180 L118 182 M100 189 L117 191" stroke="#FFFFFF" stroke-width="3" opacity=".85"/>'
                . '<path d="M75 142 Q100 157 125 142 L127 157 Q100 173 73 157 Z" fill="#E94F4F"/>'
                . '<path d="M74 150 Q100 165 126 150" fill="none" stroke="#FFFFFF" stroke-width="3" opacity=".85"/>';
        case 'medalha':
            return '<path d="M86 146 L97 170 L103 170 L92 146 Z" fill="#3A8FE0"/><path d="M114 146 L103 170 L97 170 L108 146 Z" fill="#2F6FB5"/>'
                . '<circle cx="100" cy="176" r="10" fill="' . $ouro . '" stroke="' . $ouroEscuro . '" stroke-width="2"/>'
                . '<path d="M100 169.5 L102 174 L106.5 174.3 L103 177.3 L104.2 181.8 L100 179.3 L95.8 181.8 L97 177.3 L93.5 174.3 L98 174 Z" fill="#FFF3C4"/>';
        case 'couraca':
            return '<path d="M50 214 L54 172 Q60 158 80 153 Q100 163 120 153 Q140 158 146 172 L150 214 Z" fill="' . $prata . '" stroke="' . $prataEscura . '" stroke-width="2.5" stroke-linejoin="round"/>'
                . '<path d="M100 163 L100 214 M66 184 Q82 177 96 185 M104 185 Q118 177 134 184" fill="none" stroke="' . $prataEscura . '" stroke-width="2"/>'
                . '<path d="M62 170 Q70 160 80 158" fill="none" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" opacity=".6"/>';
        case 'cinto':
            return '<path d="M40 177 Q100 169 160 177 L160 187 Q100 179 40 187 Z" fill="#7A4A26"/>'
                . '<rect x="91" y="170" width="18" height="14" rx="3" fill="none" stroke="#E5B53A" stroke-width="3.5"/>';
        case 'escudo':
            return '<g transform="translate(58 142) rotate(-8)">'
                . '<path d="M-18 -16 L18 -16 L18 6 Q18 26 0 35 Q-18 26 -18 6 Z" fill="#3F51B5" stroke="#E5B53A" stroke-width="3.5" stroke-linejoin="round"/>'
                . '<path d="M0 -9 L0 24 M-10 2 L10 2" stroke="#FFFFFF" stroke-width="4.5" stroke-linecap="round"/></g>';
        case 'espada':
            return '<path d="M146 158 L146 112 L150 101 L154 112 L154 158 Z" fill="#E9EDF2" stroke="' . $prataEscura . '" stroke-width="1.5" stroke-linejoin="round"/>'
                . '<rect x="137" y="156" width="26" height="6" rx="3" fill="#E5B53A"/>'
                . '<rect x="146.5" y="162" width="7" height="15" rx="2" fill="#7A4A26"/>';
        case 'fundo_por_do_sol':
            return '<defs><linearGradient id="ps" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFB347"/><stop offset="1" stop-color="#FF6F91"/></linearGradient></defs>'
                . '<rect width="200" height="200" fill="url(#ps)"/><circle cx="100" cy="150" r="46" fill="#FFE08A" opacity=".75"/>';
        case 'fundo_estrelas':
            $s = '<rect width="200" height="200" fill="#22306A"/>';
            foreach ([[40, 52, 2], [62, 34, 1.6], [150, 40, 2.2], [168, 74, 1.6], [34, 92, 1.8], [172, 112, 2], [30, 132, 1.5], [124, 30, 1.5], [84, 30, 1.2], [160, 140, 1.4]] as $p) {
                $s .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="' . $p[2] . '" fill="#FFFFFF"/>';
            }
            return $s . '<path d="M150 56 L152 62 L158 64 L152 66 L150 72 L148 66 L142 64 L148 62 Z" fill="#FFF3C4"/>'
                . '<path d="M46 66 L47.5 70 L51.5 71.5 L47.5 73 L46 77 L44.5 73 L40.5 71.5 L44.5 70 Z" fill="#FFF3C4"/>';
        case 'fundo_montanha':
            return '<rect width="200" height="200" fill="#BFE3FF"/><circle cx="152" cy="50" r="11" fill="#FFD34D"/>'
                . '<path d="M0 150 L52 82 L92 128 L140 70 L200 150 L200 200 L0 200 Z" fill="#8FA7C0"/>'
                . '<path d="M52 82 L43 94 L51 92 L57 98 L62 89 Z M140 70 L130 83 L139 81 L146 88 L151 82 Z" fill="#FFFFFF"/>'
                . '<path d="M0 168 Q60 136 120 162 T200 150 L200 200 L0 200 Z" fill="#6FBF73"/>';
        case 'fundo_mar':
            return '<rect width="200" height="200" fill="#CDEBFF"/><circle cx="48" cy="52" r="11" fill="#FFD34D"/>'
                . '<rect y="128" width="200" height="72" fill="#3A8FE0"/>'
                . '<path d="M10 140 q8 -6 16 0 t16 0 M150 138 q8 -6 16 0 t16 0 M20 160 q8 -6 16 0 t16 0 M144 158 q8 -6 16 0 t16 0" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" opacity=".8"/>'
                . '<path d="M150 70 q5 -4 10 0 q5 -4 10 0" fill="none" stroke="#5D6D7E" stroke-width="2" stroke-linecap="round"/>';
        case 'moldura_prata':
            return '<circle cx="100" cy="104" r="79" fill="none" stroke="' . $prata . '" stroke-width="6"/>'
                . '<circle cx="100" cy="104" r="75.5" fill="none" stroke="#FFFFFF" stroke-width="1.5" opacity=".8"/>';
        case 'moldura_ouro':
            $s = '<circle cx="100" cy="104" r="78.5" fill="none" stroke="#E5B53A" stroke-width="7"/>'
                . '<circle cx="100" cy="104" r="74.5" fill="none" stroke="#FFF3C4" stroke-width="1.5"/>';
            foreach ([[100, 25.5], [178.5, 104], [100, 182.5], [21.5, 104]] as $p) {
                $s .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="5" fill="#E94F4F" stroke="#FFF3C4" stroke-width="1.5"/>';
            }
            return $s;
        case 'moldura_arco_iris':
            $s = '';
            foreach (['#E94F4F', '#F28C28', '#F2C230', '#4CB050', '#3A8FE0', '#8E5BD6'] as $i => $cor) {
                $s .= '<circle cx="100" cy="104" r="' . (80.5 - $i * 2) . '" fill="none" stroke="' . $cor . '" stroke-width="2.2"/>';
            }
            return $s;
    }
    return '';
}

/* ---------- consultas (só nas páginas com bootstrap) ---------- */

/** Itens comprados pelo juvenil: [id => true]. */
function lojaComprados($juvenilId)
{
    $st = db()->prepare('SELECT item FROM compras WHERE juvenil_id = ?');
    $st->execute([$juvenilId]);
    $r = [];
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $item) {
        $r[$item] = true;
    }
    return $r;
}

/** Situação de cada item para o juvenil: 'tem', 'pode', 'falta_talentos', 'falta_nivel', 'falta_versos'. */
function lojaSituacao($id, array $comprados, array $resumo)
{
    $item = LOJA_ITENS[$id];
    if (isset($item['versos'])) {
        return $resumo['versos'] >= $item['versos'] ? 'tem' : 'falta_versos';
    }
    if (isset($comprados[$id])) {
        return 'tem';
    }
    if (isset($item['nivel']) && $resumo['nivel'] < $item['nivel']) {
        return 'falta_nivel';
    }
    return $resumo['talentos'] >= $item['preco'] ? 'pode' : 'falta_talentos';
}

/** Compra um item. Devolve null se deu certo ou a mensagem de erro. */
function lojaComprar($juvenilId, $id)
{
    if (!isset(LOJA_ITENS[$id]) || lojaEArmadura($id)) {
        return 'Esse item não está à venda.';
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Trava o juvenil: duas compras ao mesmo tempo não gastam o mesmo talento
        $pdo->prepare('SELECT id FROM juvenis WHERE id = ? FOR UPDATE')->execute([$juvenilId]);
        $resumo = xpResumo($juvenilId);
        $situacao = lojaSituacao($id, lojaComprados($juvenilId), $resumo);
        if ($situacao !== 'pode') {
            $pdo->rollBack();
            $msg = [
                'tem'            => 'Você já tem esse item.',
                'falta_nivel'    => 'Esse item é liberado no nível ' . (isset(LOJA_ITENS[$id]['nivel']) ? LOJA_ITENS[$id]['nivel'] : '') . '.',
                'falta_talentos' => 'Faltam talentos para esse item. Continue estudando!',
            ];
            return $msg[$situacao];
        }
        $pdo->prepare('INSERT INTO compras (juvenil_id, item, preco) VALUES (?, ?, ?)')
            ->execute([$juvenilId, $id, LOJA_ITENS[$id]['preco']]);
        $pdo->commit();
    } catch (PDOException $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    lojaVestir($juvenilId, $id);
    return null;
}

/** Veste um item (tira o que estava na mesma parte). Devolve null ou a mensagem de erro. */
function lojaVestir($juvenilId, $id)
{
    if (!isset(LOJA_ITENS[$id]) || LOJA_ITENS[$id]['parte'] === null) {
        return 'Esse item não aparece no avatar.';
    }
    if (lojaSituacao($id, lojaComprados($juvenilId), xpResumo($juvenilId)) !== 'tem') {
        return 'Você ainda não tem esse item.';
    }
    $parte = LOJA_ITENS[$id]['parte'];
    $itens = [];
    foreach (lojaVestidos($juvenilId) as $outro) {
        if (LOJA_ITENS[$outro]['parte'] !== $parte) {
            $itens[] = $outro;
        }
    }
    $itens[] = $id;
    lojaGravarVestidos($juvenilId, $itens);
    return null;
}

function lojaTirar($juvenilId, $id)
{
    lojaGravarVestidos($juvenilId, array_values(array_diff(lojaVestidos($juvenilId), [$id])));
}

function lojaVestidos($juvenilId)
{
    $st = db()->prepare('SELECT equipados FROM juvenis WHERE id = ?');
    $st->execute([$juvenilId]);
    return lojaLerItens($st->fetchColumn());
}

function lojaGravarVestidos($juvenilId, array $itens)
{
    // Ordem fixa: o mesmo visual sempre gera o mesmo endereço (e o cache do avatar funciona)
    $ordem = array_keys(LOJA_ITENS);
    usort($itens, function ($a, $b) use ($ordem) {
        return array_search($a, $ordem, true) - array_search($b, $ordem, true);
    });
    db()->prepare('UPDATE juvenis SET equipados = ? WHERE id = ?')
        ->execute([$itens ? implode('-', $itens) : null, $juvenilId]);
}
