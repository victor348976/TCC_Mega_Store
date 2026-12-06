<?php
mysqli_report(MYSQLI_REPORT_OFF);
include __DIR__ . '/../geral/conexao.php';

$paginaEdicao = 'editar_produto.php';
$tiposFiltro = ['masculino', 'feminino', 'acessorio', 'calcados', 'infantil'];
$tipoRecebido = $_POST['tipo'] ?? '';
$tipoFiltro = is_string($tipoRecebido) && in_array($tipoRecebido, $tiposFiltro, true)
    ? $tipoRecebido
    : '';
$redirecionar = static function ($id, $resultado) use ($paginaEdicao, $tipoFiltro) {
    $query = $id > 0 ? '?id=' . (int) $id . '&' . $resultado . '=1' : '?' . $resultado . '=1';
    if ($tipoFiltro !== '') {
        $query .= '&tipo=' . rawurlencode($tipoFiltro);
    }
    header('Location: ' . $paginaEdicao . $query);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $redirecionar(0, 'erro');
}

$idProduto = filter_var($_POST['id_produto'] ?? null, FILTER_VALIDATE_INT);
$nomeRecebido = $_POST['nome'] ?? '';
$descricaoRecebida = $_POST['descricao'] ?? '';
$precoRecebido = $_POST['preco'] ?? '';
$nome = is_string($nomeRecebido) ? trim($nomeRecebido) : '';
$descricao = is_string($descricaoRecebida) ? trim($descricaoRecebida) : '';
$precoTexto = is_string($precoRecebido) ? str_replace(',', '.', trim($precoRecebido)) : '';
$preco = is_numeric($precoTexto) ? (float) $precoTexto : -1;
$categoria = filter_var($_POST['categoria'] ?? null, FILTER_VALIDATE_INT);
$genero = filter_var($_POST['genero'] ?? null, FILTER_VALIDATE_INT);
$ativo = isset($_POST['ativo']) ? 1 : 0;
$variacoesRecebidas = $_POST['variacoes'] ?? [];
$novasVariacoesRecebidas = $_POST['novas_variacoes'] ?? [];

if (
    !$con ||
    $idProduto === false ||
    $idProduto < 1 ||
    $nome === '' ||
    mb_strlen($nome, 'UTF-8') > 255 ||
    mb_strlen($descricao, 'UTF-8') > 500 ||
    $preco < 0 ||
    !is_finite($preco) ||
    $categoria === false ||
    $categoria < 1 ||
    $genero === false ||
    $genero < 1 ||
    !is_array($variacoesRecebidas) ||
    !is_array($novasVariacoesRecebidas)
) {
    $redirecionar($idProduto === false ? 0 : (int) $idProduto, 'erro');
}

$stmtProduto = mysqli_prepare($con, 'SELECT id_produto FROM tb_produto WHERE id_produto = ?');
$stmtCategoria = mysqli_prepare($con, 'SELECT id_categoria FROM tb_categoria WHERE id_categoria = ?');
$stmtGenero = mysqli_prepare($con, 'SELECT id_genero FROM tb_genero WHERE id_genero = ?');
$stmtVariacoes = mysqli_prepare($con, 'SELECT id_variacao, tamanho FROM tb_variacao_produto WHERE id_produto = ?');

if (!$stmtProduto || !$stmtCategoria || !$stmtGenero || !$stmtVariacoes) {
    error_log('Falha ao preparar consultas de validação do produto.');
    $redirecionar($idProduto, 'erro');
}

mysqli_stmt_bind_param($stmtProduto, 'i', $idProduto);
mysqli_stmt_execute($stmtProduto);
mysqli_stmt_store_result($stmtProduto);
$produtoExiste = mysqli_stmt_num_rows($stmtProduto) === 1;

mysqli_stmt_bind_param($stmtCategoria, 'i', $categoria);
mysqli_stmt_execute($stmtCategoria);
mysqli_stmt_store_result($stmtCategoria);
$categoriaExiste = mysqli_stmt_num_rows($stmtCategoria) === 1;

mysqli_stmt_bind_param($stmtGenero, 'i', $genero);
mysqli_stmt_execute($stmtGenero);
mysqli_stmt_store_result($stmtGenero);
$generoExiste = mysqli_stmt_num_rows($stmtGenero) === 1;

mysqli_stmt_bind_param($stmtVariacoes, 'i', $idProduto);
mysqli_stmt_execute($stmtVariacoes);
$tamanhosVariacoesExistentes = [];
mysqli_stmt_bind_result($stmtVariacoes, $idVariacaoBanco, $tamanhoBanco);
$idsVariacoesExistentes = [];
while (mysqli_stmt_fetch($stmtVariacoes)) {
    $idsVariacoesExistentes[(int) $idVariacaoBanco] = true;
    $tamanhosVariacoesExistentes[(int) $idVariacaoBanco] = trim((string) $tamanhoBanco);
}

if (
    !$produtoExiste ||
    !$categoriaExiste ||
    !$generoExiste ||
    count($variacoesRecebidas) !== count($idsVariacoesExistentes) ||
    count($novasVariacoesRecebidas) > 100
) {
    $redirecionar($idProduto, 'erro');
}

$stmtTipoProduto = mysqli_prepare(
    $con,
    'SELECT c.nome_categoria, g.nome_genero
     FROM tb_categoria c
     CROSS JOIN tb_genero g
     WHERE c.id_categoria = ? AND g.id_genero = ?
     LIMIT 1'
);
if (
    !$stmtTipoProduto ||
    !mysqli_stmt_bind_param($stmtTipoProduto, 'ii', $categoria, $genero) ||
    !mysqli_stmt_execute($stmtTipoProduto)
) {
    error_log('Falha ao identificar o tipo do produto durante a atualização.');
    $redirecionar($idProduto, 'erro');
}
$tipoProdutoResult = mysqli_stmt_get_result($stmtTipoProduto);
$tipoProdutoRow = $tipoProdutoResult ? mysqli_fetch_assoc($tipoProdutoResult) : null;
mysqli_stmt_close($stmtTipoProduto);
if (!$tipoProdutoRow) {
    $redirecionar($idProduto, 'erro');
}

$nomeCategoriaProduto = strtolower((string) $tipoProdutoRow['nome_categoria']);
$nomeGeneroProduto = strtolower((string) $tipoProdutoRow['nome_genero']);
if (strpos($nomeCategoriaProduto, 'tecido') !== false) {
    $tipoTamanhoProduto = 'tecido';
} elseif (strpos($nomeGeneroProduto, 'infantil') !== false) {
    $tipoTamanhoProduto = 'infantil';
} elseif (
    strpos($nomeCategoriaProduto, 'calçado') !== false ||
    strpos($nomeCategoriaProduto, 'calcado') !== false ||
    strpos($nomeCategoriaProduto, 'sapato') !== false
) {
    $tipoTamanhoProduto = 'calcado';
} else {
    $tipoTamanhoProduto = 'normal';
}

$tamanhosPermitidos = ['PP', 'P', 'M', 'G', 'GG', 'XG'];
$tamanhoValido = static function (string $tamanho, ?string $tamanhoOriginal = null) use ($tipoTamanhoProduto, $tamanhosPermitidos): bool {
    if ($tipoTamanhoProduto === 'tecido') {
        return $tamanho === 'N/A';
    }
    if ($tipoTamanhoProduto === 'normal') {
        return in_array($tamanho, $tamanhosPermitidos, true)
            || $tamanhoOriginal !== null && $tamanho === $tamanhoOriginal;
    }

    $limite = $tipoTamanhoProduto === 'infantil' ? 20 : 50;
    return ctype_digit($tamanho) && (int) $tamanho >= 1 && (int) $tamanho <= $limite;
};

$variacoesValidadas = [];
$combinacoes = [];
foreach ($variacoesRecebidas as $idRecebido => $variacao) {
    $idVariacao = filter_var($idRecebido, FILTER_VALIDATE_INT);
    if (
        $idVariacao === false ||
        !isset($idsVariacoesExistentes[$idVariacao]) ||
        !is_array($variacao) ||
        (int) ($variacao['id_variacao'] ?? 0) !== $idVariacao
    ) {
        $redirecionar($idProduto, 'erro');
    }

    $cor = isset($variacao['cor']) && is_string($variacao['cor']) ? trim($variacao['cor']) : '';
    $tamanho = isset($variacao['tamanho']) && is_string($variacao['tamanho']) ? trim($variacao['tamanho']) : '';
    $tamanhoOriginal = $tamanhosVariacoesExistentes[$idVariacao] ?? null;
    $tamanhoLegadoPreservado = $tipoTamanhoProduto === 'normal'
        && $tamanhoOriginal !== null
        && $tamanho === $tamanhoOriginal;
    $tamanhoDentroDoLimite = mb_strlen($tamanho, 'UTF-8') <= 5 || $tamanhoLegadoPreservado;
    $estoque = filter_var($variacao['estoque'] ?? null, FILTER_VALIDATE_INT);
    $chave = json_encode([mb_strtolower($cor, 'UTF-8'), mb_strtolower($tamanho, 'UTF-8')]);

    if (
        $cor === '' ||
        mb_strlen($cor, 'UTF-8') > 55 ||
        $tamanho === '' ||
        !$tamanhoDentroDoLimite ||
        !$tamanhoValido($tamanho, $tamanhoOriginal) ||
        $estoque === false ||
        $estoque < 0 ||
        isset($combinacoes[$chave])
    ) {
        $redirecionar($idProduto, 'erro');
    }

    $combinacoes[$chave] = true;
    $variacoesValidadas[$idVariacao] = [
        'id_variacao' => $idVariacao,
        'cor' => $cor,
        'tamanho' => $tamanho,
        'estoque' => $estoque,
        'imagem' => null,
    ];
}

foreach ($novasVariacoesRecebidas as $indice => $variacao) {
    if (!is_array($variacao)) {
        $redirecionar($idProduto, 'erro');
    }

    $cor = isset($variacao['cor']) && is_string($variacao['cor']) ? trim($variacao['cor']) : '';
    $tamanho = isset($variacao['tamanho']) && is_string($variacao['tamanho']) ? trim($variacao['tamanho']) : '';
    $estoque = filter_var($variacao['estoque'] ?? null, FILTER_VALIDATE_INT);
    $chave = json_encode([mb_strtolower($cor, 'UTF-8'), mb_strtolower($tamanho, 'UTF-8')]);

    if (
        $cor === '' ||
        mb_strlen($cor, 'UTF-8') > 55 ||
        !$tamanhoValido($tamanho) ||
        $estoque === false ||
        $estoque < 0 ||
        isset($combinacoes[$chave])
    ) {
        $redirecionar($idProduto, 'erro');
    }

    $combinacoes[$chave] = true;
    $variacoesValidadas['nova-' . $indice] = [
        'id_variacao' => null,
        'indice_upload' => $indice,
        'cor' => $cor,
        'tamanho' => $tamanho,
        'estoque' => $estoque,
        'imagem' => null,
    ];
}

$diretorioUploads = __DIR__ . '/../produtos/uploads';
$imagensCriadas = [];
$removerImagensCriadas = static function () use (&$imagensCriadas, $diretorioUploads) {
    foreach ($imagensCriadas as $caminho) {
        $arquivo = $diretorioUploads . DIRECTORY_SEPARATOR . basename($caminho);
        if (is_file($arquivo)) {
            unlink($arquivo);
        }
    }
};
$arquivoEnviado = static function ($grupo, $indice) {
    if (!isset($_FILES[$grupo]['error'][$indice]['imagem'])) {
        return null;
    }
    return [
        'tmp_name' => $_FILES[$grupo]['tmp_name'][$indice]['imagem'] ?? '',
        'error' => $_FILES[$grupo]['error'][$indice]['imagem'],
        'size' => $_FILES[$grupo]['size'][$indice]['imagem'] ?? 0,
    ];
};
$salvarImagem = static function ($arquivo) use ($diretorioUploads, &$imagensCriadas) {
    if ($arquivo === null || $arquivo['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (
        $arquivo['error'] !== UPLOAD_ERR_OK ||
        $arquivo['size'] < 1 ||
        $arquivo['size'] > 5 * 1024 * 1024 ||
        $arquivo['tmp_name'] === '' ||
        !is_uploaded_file($arquivo['tmp_name'])
    ) {
        return false;
    }

    $tiposPermitidos = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    $tipoImagem = mime_content_type($arquivo['tmp_name']);
    if (!isset($tiposPermitidos[$tipoImagem])) {
        return false;
    }

    if (!is_dir($diretorioUploads) && !mkdir($diretorioUploads, 0755, true)) {
        return false;
    }

    $nomeArquivo = bin2hex(random_bytes(16)) . '.' . $tiposPermitidos[$tipoImagem];
    if (!move_uploaded_file($arquivo['tmp_name'], $diretorioUploads . DIRECTORY_SEPARATOR . $nomeArquivo)) {
        return false;
    }

    $caminho = 'uploads/' . $nomeArquivo;
    $imagensCriadas[] = $caminho;
    return $caminho;
};

foreach ($variacoesValidadas as &$variacao) {
    $grupoUpload = $variacao['id_variacao'] === null ? 'novas_variacoes' : 'variacoes';
    $indiceUpload = $variacao['id_variacao'] === null ? $variacao['indice_upload'] : $variacao['id_variacao'];
    $variacao['imagem'] = $salvarImagem($arquivoEnviado($grupoUpload, $indiceUpload));
    if ($variacao['imagem'] === false) {
        $removerImagensCriadas();
        error_log('Falha ao validar ou armazenar imagem de produto.');
        $redirecionar($idProduto, 'erro');
    }
}
unset($variacao);

$stmtAtualizarProduto = mysqli_prepare(
    $con,
    'UPDATE tb_produto SET nome_produto = ?, descricao_produto = ?, preco = ?, id_categoria = ?, id_genero = ?, ativo = ? WHERE id_produto = ?'
);
$stmtAtualizarVariacao = mysqli_prepare(
    $con,
    'UPDATE tb_variacao_produto SET cor = ?, tamanho = ?, estoque = ? WHERE id_variacao = ? AND id_produto = ?'
);
$stmtInserirVariacao = mysqli_prepare(
    $con,
    'INSERT INTO tb_variacao_produto (id_produto, tamanho, cor, estoque) VALUES (?, ?, ?, ?)'
);
$stmtSelecionarImagem = mysqli_prepare(
    $con,
    'SELECT id_imagem FROM tb_imagem_produto WHERE id_variacao = ? ORDER BY id_imagem LIMIT 1'
);
$stmtAtualizarImagem = mysqli_prepare(
    $con,
    'UPDATE tb_imagem_produto SET caminho_imagem = ? WHERE id_imagem = ?'
);
$stmtInserirImagem = mysqli_prepare(
    $con,
    'INSERT INTO tb_imagem_produto (id_variacao, caminho_imagem) VALUES (?, ?)'
);

if (
    !$stmtAtualizarProduto ||
    !$stmtAtualizarVariacao ||
    !$stmtInserirVariacao ||
    !$stmtSelecionarImagem ||
    !$stmtAtualizarImagem ||
    !$stmtInserirImagem
) {
    $removerImagensCriadas();
    error_log('Falha ao preparar as consultas para atualizar o produto.');
    $redirecionar($idProduto, 'erro');
}

if (!mysqli_begin_transaction($con)) {
    $removerImagensCriadas();
    error_log('Falha ao iniciar a transação de atualização do produto.');
    $redirecionar($idProduto, 'erro');
}

$salvou = mysqli_stmt_bind_param(
    $stmtAtualizarProduto,
    'ssdiiii',
    $nome,
    $descricao,
    $preco,
    $categoria,
    $genero,
    $ativo,
    $idProduto
) && mysqli_stmt_execute($stmtAtualizarProduto);

foreach ($variacoesValidadas as $variacao) {
    if (!$salvou) {
        break;
    }

    $cor = $variacao['cor'];
    $tamanho = $variacao['tamanho'];
    $estoque = $variacao['estoque'];
    if ($variacao['id_variacao'] !== null) {
        $idVariacao = $variacao['id_variacao'];
        $salvou = mysqli_stmt_bind_param(
            $stmtAtualizarVariacao,
            'ssiii',
            $cor,
            $tamanho,
            $estoque,
            $idVariacao,
            $idProduto
        ) && mysqli_stmt_execute($stmtAtualizarVariacao);
    } else {
        $salvou = mysqli_stmt_bind_param(
            $stmtInserirVariacao,
            'issi',
            $idProduto,
            $tamanho,
            $cor,
            $estoque
        ) && mysqli_stmt_execute($stmtInserirVariacao);
        $idVariacao = $salvou ? mysqli_insert_id($con) : 0;
    }

    if ($salvou && $variacao['imagem'] !== null) {
        mysqli_stmt_bind_param($stmtSelecionarImagem, 'i', $idVariacao);
        $salvou = mysqli_stmt_execute($stmtSelecionarImagem);
        if ($salvou) {
            mysqli_stmt_bind_result($stmtSelecionarImagem, $idImagem);
            if (mysqli_stmt_fetch($stmtSelecionarImagem)) {
                mysqli_stmt_bind_param($stmtAtualizarImagem, 'si', $variacao['imagem'], $idImagem);
                $salvou = mysqli_stmt_execute($stmtAtualizarImagem);
            } else {
                mysqli_stmt_bind_param($stmtInserirImagem, 'is', $idVariacao, $variacao['imagem']);
                $salvou = mysqli_stmt_execute($stmtInserirImagem);
            }
            mysqli_stmt_free_result($stmtSelecionarImagem);
        }
    }
}

if ($salvou && mysqli_commit($con)) {
    $redirecionar($idProduto, 'sucesso');
}

mysqli_rollback($con);
$removerImagensCriadas();
error_log('Falha ao salvar as alterações do produto.');
$redirecionar($idProduto, 'erro');
