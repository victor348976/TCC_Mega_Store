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
$stmtVariacoes = mysqli_prepare($con, 'SELECT id_variacao, cor, tamanho FROM tb_variacao_produto WHERE id_produto = ? ORDER BY id_variacao');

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

// No banco existe uma linha por cor x tamanho. Na edição, cada COR é uma variação:
// agrupamos as linhas por cor e identificamos o grupo pelo menor id_variacao.
mysqli_stmt_bind_param($stmtVariacoes, 'i', $idProduto);
mysqli_stmt_execute($stmtVariacoes);
mysqli_stmt_bind_result($stmtVariacoes, $idVariacaoBanco, $corBanco, $tamanhoBanco);
$gruposExistentes = [];
while (mysqli_stmt_fetch($stmtVariacoes)) {
    $idLinha = (int) $idVariacaoBanco;
    $chaveCor = mb_strtolower(trim((string) $corBanco), 'UTF-8');
    if (!isset($gruposExistentes[$chaveCor])) {
        $gruposExistentes[$chaveCor] = ['id_principal' => $idLinha, 'linhas' => []];
    }
    if ($idLinha < $gruposExistentes[$chaveCor]['id_principal']) {
        $gruposExistentes[$chaveCor]['id_principal'] = $idLinha;
    }
    $gruposExistentes[$chaveCor]['linhas'][$idLinha] = trim((string) $tamanhoBanco);
}
$gruposPorPrincipal = [];
foreach ($gruposExistentes as $grupoExistente) {
    $gruposPorPrincipal[$grupoExistente['id_principal']] = $grupoExistente;
}

if (
    !$produtoExiste ||
    !$categoriaExiste ||
    !$generoExiste ||
    count($variacoesRecebidas) !== count($gruposPorPrincipal) ||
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
$tamanhoValido = static function (string $tamanho, array $tamanhosOriginais = []) use ($tipoTamanhoProduto, $tamanhosPermitidos): bool {
    if ($tipoTamanhoProduto === 'tecido') {
        return $tamanho === 'N/A';
    }
    if ($tipoTamanhoProduto === 'normal') {
        return in_array($tamanho, $tamanhosPermitidos, true)
            || in_array($tamanho, $tamanhosOriginais, true);
    }

    $limite = $tipoTamanhoProduto === 'infantil' ? 20 : 50;
    return ctype_digit($tamanho) && (int) $tamanho >= 1 && (int) $tamanho <= $limite;
};

// Lê os tamanhos enviados: checkboxes (letras), lista separada por vírgula (numéricos) ou N/A (tecido).
$extrairTamanhos = static function (array $variacao) use ($tipoTamanhoProduto): array {
    if ($tipoTamanhoProduto === 'tecido') {
        return ['N/A'];
    }
    if ($tipoTamanhoProduto === 'normal') {
        $bruto = $variacao['tamanhos'] ?? [];
        $lista = is_array($bruto) ? $bruto : [];
    } else {
        $texto = $variacao['tamanho_num'] ?? '';
        $lista = is_string($texto) ? explode(',', $texto) : [];
    }

    $lista = array_map(static fn ($item) => is_string($item) ? trim($item) : '', $lista);
    $lista = array_filter($lista, static fn ($item) => $item !== '');
    if ($tipoTamanhoProduto !== 'normal') {
        $lista = array_map(static fn ($item) => ctype_digit($item) ? (string) (int) $item : $item, $lista);
    }
    return array_values(array_unique($lista));
};

$variacoesValidadas = [];
$coresUsadas = [];
foreach ($variacoesRecebidas as $idRecebido => $variacao) {
    $idVariacao = filter_var($idRecebido, FILTER_VALIDATE_INT);
    if (
        $idVariacao === false ||
        !isset($gruposPorPrincipal[$idVariacao]) ||
        !is_array($variacao) ||
        (int) ($variacao['id_variacao'] ?? 0) !== $idVariacao
    ) {
        $redirecionar($idProduto, 'erro');
    }

    $cor = isset($variacao['cor']) && is_string($variacao['cor']) ? trim($variacao['cor']) : '';
    $tamanhos = $extrairTamanhos($variacao);
    $tamanhosOriginais = array_values($gruposPorPrincipal[$idVariacao]['linhas']);
    $tamanhosInvalidos = array_filter($tamanhos, static function ($item) use ($tamanhoValido, $tamanhosOriginais) {
        return mb_strlen($item, 'UTF-8') > 5 || !$tamanhoValido($item, $tamanhosOriginais);
    });
    $estoque = filter_var($variacao['estoque'] ?? null, FILTER_VALIDATE_INT);
    $chaveCor = mb_strtolower($cor, 'UTF-8');

    if (
        $cor === '' ||
        mb_strlen($cor, 'UTF-8') > 55 ||
        count($tamanhos) === 0 ||
        count($tamanhosInvalidos) > 0 ||
        $estoque === false ||
        $estoque < 0 ||
        isset($coresUsadas[$chaveCor])
    ) {
        $redirecionar($idProduto, 'erro');
    }
    $coresUsadas[$chaveCor] = true;
    $variacoesValidadas[$idVariacao] = [
        'id_variacao' => $idVariacao,
        'cor' => $cor,
        'tamanhos' => $tamanhos,
        'estoque' => $estoque,
        'imagem' => null,
    ];
}

foreach ($novasVariacoesRecebidas as $indice => $variacao) {
    if (!is_array($variacao)) {
        $redirecionar($idProduto, 'erro');
    }

    $cor = isset($variacao['cor']) && is_string($variacao['cor']) ? trim($variacao['cor']) : '';
    $tamanhos = $extrairTamanhos($variacao);
    $estoque = filter_var($variacao['estoque'] ?? null, FILTER_VALIDATE_INT);
    $tamanhosInvalidos = array_filter($tamanhos, static fn ($item) => mb_strlen($item, 'UTF-8') > 5 || !$tamanhoValido($item));
    $chaveCor = mb_strtolower($cor, 'UTF-8');

    // Uma cor só pode existir uma vez no produto (inclusive entre as já cadastradas).
    if (
        $cor === '' ||
        mb_strlen($cor, 'UTF-8') > 55 ||
        count($tamanhos) === 0 ||
        count($tamanhosInvalidos) > 0 ||
        $estoque === false ||
        $estoque < 0 ||
        isset($coresUsadas[$chaveCor])
    ) {
        $redirecionar($idProduto, 'erro');
    }
    $coresUsadas[$chaveCor] = true;
    $variacoesValidadas['nova-' . $indice] = [
        'id_variacao' => null,
        'indice_upload' => $indice,
        'cor' => $cor,
        'tamanhos' => $tamanhos,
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

    // Mesmo padrão do cadastro: grava só o nome do arquivo (as telas já acrescentam ../produtos/uploads/).
    $caminho = $nomeArquivo;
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
$stmtExcluirVariacao = mysqli_prepare(
    $con,
    'DELETE FROM tb_variacao_produto WHERE id_variacao = ? AND id_produto = ?'
);
$stmtExcluirImagens = mysqli_prepare($con, 'DELETE FROM tb_imagem_produto WHERE id_variacao = ?');
$stmtReferencias = mysqli_prepare(
    $con,
    'SELECT
        EXISTS(SELECT 1 FROM tb_carrinho WHERE id_variacao = ?) AS no_carrinho,
        EXISTS(SELECT 1 FROM tb_produto_venda WHERE id_variacao = ?) AS em_pedido'
);
$stmtSelecionarImagem = mysqli_prepare(
    $con,
    'SELECT id_imagem FROM tb_imagem_produto WHERE id_variacao = ? ORDER BY id_imagem LIMIT 1'
);
$stmtSelecionarCaminho = mysqli_prepare(
    $con,
    'SELECT caminho_imagem FROM tb_imagem_produto WHERE id_variacao = ? ORDER BY id_imagem LIMIT 1'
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
    !$stmtExcluirVariacao ||
    !$stmtExcluirImagens ||
    !$stmtReferencias ||
    !$stmtSelecionarImagem ||
    !$stmtSelecionarCaminho ||
    !$stmtAtualizarImagem ||
    !$stmtInserirImagem
) {
    $removerImagensCriadas();
    error_log('Falha ao preparar as consultas para atualizar o produto.');
    $redirecionar($idProduto, 'erro');
}

// Retorna a imagem principal já gravada para a variação (ou null).
$buscarImagem = static function (int $idVar) use ($stmtSelecionarCaminho): ?string {
    if (
        !mysqli_stmt_bind_param($stmtSelecionarCaminho, 'i', $idVar) ||
        !mysqli_stmt_execute($stmtSelecionarCaminho)
    ) {
        return null;
    }
    mysqli_stmt_store_result($stmtSelecionarCaminho);
    mysqli_stmt_bind_result($stmtSelecionarCaminho, $caminhoBanco);
    $caminho = mysqli_stmt_fetch($stmtSelecionarCaminho) ? basename((string) $caminhoBanco) : null;
    mysqli_stmt_free_result($stmtSelecionarCaminho);
    return $caminho;
};

// Atualiza a primeira imagem da linha ou cria uma nova.
$gravarImagem = static function (int $idVar, string $caminho) use ($stmtSelecionarImagem, $stmtAtualizarImagem, $stmtInserirImagem): bool {
    $caminho = basename($caminho);
    if (
        !mysqli_stmt_bind_param($stmtSelecionarImagem, 'i', $idVar) ||
        !mysqli_stmt_execute($stmtSelecionarImagem)
    ) {
        return false;
    }
    mysqli_stmt_store_result($stmtSelecionarImagem);
    mysqli_stmt_bind_result($stmtSelecionarImagem, $idImagem);
    $temImagem = mysqli_stmt_fetch($stmtSelecionarImagem);
    mysqli_stmt_free_result($stmtSelecionarImagem);

    if ($temImagem) {
        return mysqli_stmt_bind_param($stmtAtualizarImagem, 'si', $caminho, $idImagem)
            && mysqli_stmt_execute($stmtAtualizarImagem);
    }
    return mysqli_stmt_bind_param($stmtInserirImagem, 'is', $idVar, $caminho)
        && mysqli_stmt_execute($stmtInserirImagem);
};

// true/false se a linha está em carrinho ou pedido; null em caso de falha.
$linhaVinculada = static function (int $idVar) use ($stmtReferencias): ?bool {
    if (
        !mysqli_stmt_bind_param($stmtReferencias, 'ii', $idVar, $idVar) ||
        !mysqli_stmt_execute($stmtReferencias)
    ) {
        return null;
    }
    mysqli_stmt_store_result($stmtReferencias);
    mysqli_stmt_bind_result($stmtReferencias, $noCarrinho, $emPedido);
    mysqli_stmt_fetch($stmtReferencias);
    mysqli_stmt_free_result($stmtReferencias);
    return (bool) ($noCarrinho || $emPedido);
};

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

$erroVinculo = false;

foreach ($variacoesValidadas as $variacao) {
    if (!$salvou) {
        break;
    }

    $cor = $variacao['cor'];
    $tamanhos = $variacao['tamanhos'];
    $estoque = $variacao['estoque'];
    $tamanhosAInserir = $tamanhos;
    $imagemPadrao = null;
    $idsMantidos = [];
    $idsNovos = [];

    if ($variacao['id_variacao'] !== null) {
        $linhas = $gruposPorPrincipal[$variacao['id_variacao']]['linhas'];
        $imagemPadrao = $buscarImagem((int) $variacao['id_variacao']);

        foreach ($linhas as $idLinha => $tamanhoLinha) {
            $idLinha = (int) $idLinha;

            if (in_array($tamanhoLinha, $tamanhos, true)) {
                // Tamanho continua marcado: atualiza cor e estoque da linha existente.
                $salvou = mysqli_stmt_bind_param(
                    $stmtAtualizarVariacao,
                    'ssiii',
                    $cor,
                    $tamanhoLinha,
                    $estoque,
                    $idLinha,
                    $idProduto
                ) && mysqli_stmt_execute($stmtAtualizarVariacao);
                if (!$salvou) {
                    break;
                }
                $idsMantidos[] = $idLinha;
                continue;
            }

            // Tamanho desmarcado: remove a linha, desde que não esteja em carrinho/pedido.
            $vinculada = $linhaVinculada($idLinha);
            if ($vinculada !== false) {
                $erroVinculo = $vinculada === true;
                $salvou = false;
                break;
            }
            $salvou = mysqli_stmt_bind_param($stmtExcluirImagens, 'i', $idLinha)
                && mysqli_stmt_execute($stmtExcluirImagens)
                && mysqli_stmt_bind_param($stmtExcluirVariacao, 'ii', $idLinha, $idProduto)
                && mysqli_stmt_execute($stmtExcluirVariacao);
            if (!$salvou) {
                break;
            }
        }

        $tamanhosAInserir = array_values(array_diff($tamanhos, array_values($linhas)));
    }

    // Tamanhos novos da cor: uma linha por tamanho (mesmo padrão do cadastro).
    if ($salvou) {
        foreach ($tamanhosAInserir as $tamanhoNovo) {
            $salvou = mysqli_stmt_bind_param(
                $stmtInserirVariacao,
                'issi',
                $idProduto,
                $tamanhoNovo,
                $cor,
                $estoque
            ) && mysqli_stmt_execute($stmtInserirVariacao);
            if (!$salvou) {
                break;
            }
            $idsNovos[] = (int) mysqli_insert_id($con);
        }
    }

    // Imagem: a nova imagem vale para todos os tamanhos da cor;
    // sem nova imagem, os tamanhos novos herdam a imagem atual da cor.
    if ($salvou && $variacao['imagem'] !== null) {
        foreach (array_merge($idsMantidos, $idsNovos) as $idLinha) {
            $salvou = $gravarImagem($idLinha, $variacao['imagem']);
            if (!$salvou) {
                break;
            }
        }
    } elseif ($salvou && $imagemPadrao !== null) {
        foreach ($idsNovos as $idLinha) {
            $salvou = $gravarImagem($idLinha, $imagemPadrao);
            if (!$salvou) {
                break;
            }
        }
    }
}

if ($salvou && mysqli_commit($con)) {
    $redirecionar($idProduto, 'sucesso');
}

mysqli_rollback($con);
$removerImagensCriadas();
error_log('Falha ao salvar as alterações do produto.');
$redirecionar($idProduto, $erroVinculo ? 'erro_vinculo' : 'erro');
