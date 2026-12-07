<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

include __DIR__ . '/../geral/conexao.php';

if (empty($_SESSION['admin_variation_delete_token'])) {
    $_SESSION['admin_variation_delete_token'] = bin2hex(random_bytes(32));
}
$variationDeleteToken = $_SESSION['admin_variation_delete_token'];

$erroCarregamento = '';
$coresDisponiveis = [
    'Azul',
    'Azul-claro',
    'Azul-marinho',
    'Bege',
    'Branco',
    'Caqui',
    'Caramelo',
    'Cinza',
    'Creme',
    'Dourado',
    'Jeans',
    'Jeans escuro',
    'Laranja',
    'Lilás',
    'Marrom',
    'Off-white',
    'Prata',
    'Preto',
    'Rosa',
    'Roxo',
    'Verde',
    'Verde-oliva',
    'Vermelho',
    'Vinho',
    'Amarelo',
];
$filtrosTipo = [
    'masculino' => "g.nome_genero = 'Masculino'",
    'feminino' => "g.nome_genero = 'Feminino'",
    'acessorio' => "c.nome_categoria = 'Acessorio'",
    'calcados' => "c.nome_categoria = 'Calcado'",
    'infantil' => "g.nome_genero = 'Infantil'",
];
$tipoRecebido = $_GET['tipo'] ?? '';
$tipoFiltro = is_string($tipoRecebido) && isset($filtrosTipo[$tipoRecebido])
    ? $tipoRecebido
    : '';

$buscaRecebida = $_GET['busca'] ?? '';
$busca = is_string($buscaRecebida) ? trim($buscaRecebida) : '';
$categoriaRecebida = $_GET['categoria'] ?? '';
$categoriaFiltro = is_scalar($categoriaRecebida) ? (int) $categoriaRecebida : 0;
$idProdutoFiltroRecebido = $_GET['id_produto'] ?? '';
$idProdutoFiltro = is_scalar($idProdutoFiltroRecebido) ? trim((string) $idProdutoFiltroRecebido) : '';
$idProdutoFiltroValido = is_scalar($idProdutoFiltroRecebido)
    && ($idProdutoFiltro === '' || ctype_digit($idProdutoFiltro) && (int) $idProdutoFiltro > 0);
$idProdutoFiltroConsulta = $idProdutoFiltroValido && $idProdutoFiltro !== '' ? (int) $idProdutoFiltro : 0;
$statusRecebido = $_GET['status'] ?? '';
$statusFiltro = is_string($statusRecebido) && in_array($statusRecebido, ['ativo', 'inativo'], true)
    ? $statusRecebido
    : '';
$parametrosFiltroUrl = [
    'tipo' => $tipoFiltro,
    'busca' => $busca,
    'categoria' => $categoriaFiltro > 0 ? $categoriaFiltro : '',
    'id_produto' => $idProdutoFiltro,
    'status' => $statusFiltro,
];
$filtrosAtivos = count(array_filter([
    $tipoFiltro !== '',
    $categoriaFiltro > 0,
    $idProdutoFiltroConsulta > 0,
    $statusFiltro !== '',
]));
$queryFiltros = http_build_query(array_filter($parametrosFiltroUrl, static function ($valor) {
    return $valor !== '' && $valor !== 0;
}));
$temFiltrosLista = $queryFiltros !== '';

if (!$idProdutoFiltroValido) {
    $erroCarregamento = 'Informe um ID de produto válido.';
}

$categoriasSql = mysqli_query($con, 'SELECT id_categoria, nome_categoria FROM tb_categoria ORDER BY nome_categoria');
$categorias = [];
if ($categoriasSql) {
    $categorias = mysqli_fetch_all($categoriasSql, MYSQLI_ASSOC);
} elseif ($erroCarregamento === '') {
    $erroCarregamento = 'Não foi possível carregar as categorias.';
}

$consultaProdutos = 'SELECT p.id_produto, p.nome_produto
                     FROM tb_produto p
                     LEFT JOIN tb_genero g ON g.id_genero = p.id_genero
                     LEFT JOIN tb_categoria c ON c.id_categoria = p.id_categoria
                     WHERE 1 = 1';
$tiposParametros = '';
$parametros = [];
if ($tipoFiltro !== '') {
    $consultaProdutos .= ' AND ' . $filtrosTipo[$tipoFiltro];
}
$adicionarParametro = static function (string $condicao, string $tipo, $valor) use (&$consultaProdutos, &$tiposParametros, &$parametros): void {
    $consultaProdutos .= $condicao;
    $tiposParametros .= $tipo;
    $parametros[] = $valor;
};
if ($busca !== '') {
    $adicionarParametro(' AND p.nome_produto LIKE ?', 's', '%' . $busca . '%');
}
if ($categoriaFiltro > 0) {
    $adicionarParametro(' AND p.id_categoria = ?', 'i', $categoriaFiltro);
}
if ($idProdutoFiltroConsulta > 0) {
    $adicionarParametro(' AND p.id_produto = ?', 'i', $idProdutoFiltroConsulta);
}
if ($statusFiltro !== '') {
    $adicionarParametro(' AND p.ativo = ?', 'i', $statusFiltro === 'ativo' ? 1 : 0);
}
$consultaProdutos .= ' ORDER BY p.id_produto DESC';

$produtos = [];
if ($erroCarregamento === '') {
    $produtosStmt = mysqli_prepare($con, $consultaProdutos);
    if (!$produtosStmt) {
        $erroCarregamento = 'Não foi possível preparar a consulta dos produtos.';
    } else {
        $parametrosVinculados = true;
        if ($parametros) {
            $bind = [$produtosStmt, $tiposParametros];
            foreach ($parametros as $indice => $valor) {
                $bind[] = &$parametros[$indice];
            }
            $parametrosVinculados = call_user_func_array('mysqli_stmt_bind_param', $bind);
        }

        if (!$parametrosVinculados) {
            $erroCarregamento = 'Não foi possível aplicar os filtros informados.';
        } elseif (!mysqli_stmt_execute($produtosStmt)) {
            $erroCarregamento = 'Não foi possível carregar os produtos.';
        } else {
            $produtosSql = mysqli_stmt_get_result($produtosStmt);
            if ($produtosSql) {
                $produtos = mysqli_fetch_all($produtosSql, MYSQLI_ASSOC);
            } else {
                $erroCarregamento = 'Não foi possível ler os produtos.';
            }
        }
        mysqli_stmt_close($produtosStmt);
    }
}

$idProduto = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($idProduto < 1 && $produtos) {
    $idProduto = (int) $produtos[0]['id_produto'];
}
if ($idProduto > 0) {
    foreach ($produtos as $indice => $item) {
        if ((int) $item['id_produto'] === $idProduto) {
            $produtoSelecionado = $produtos[$indice];
            array_splice($produtos, $indice, 1);
            array_unshift($produtos, $produtoSelecionado);
            break;
        }
    }
}
$produtosVisiveis = array_slice($produtos, 0, 5);
$produtosRestantes = array_slice($produtos, 5);
$mostrarProdutosRestantes = false;
foreach ($produtosRestantes as $item) {
    if ((int) $item['id_produto'] === $idProduto) {
        $mostrarProdutosRestantes = true;
        break;
    }
}

$produto = null;
if ($idProduto > 0) {
    $produtoSql = mysqli_query(
        $con,
        "SELECT p.*, c.nome_categoria AS nome_categoria, g.nome_genero AS nome_genero
         FROM tb_produto p
         LEFT JOIN tb_categoria c ON c.id_categoria = p.id_categoria
         LEFT JOIN tb_genero g ON g.id_genero = p.id_genero
         WHERE p.id_produto = $idProduto
         LIMIT 1"
    );
    if ($produtoSql) {
        $produto = mysqli_fetch_assoc($produtoSql);
    } else {
        $erroCarregamento = 'Não foi possível carregar os dados do produto.';
    }
}

$tipoTamanhoProduto = 'normal';
if ($produto) {
    $nomeCategoriaProduto = strtolower((string) ($produto['nome_categoria'] ?? ''));
    $nomeGeneroProduto = strtolower((string) ($produto['nome_genero'] ?? ''));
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
    }
}
$generoProdutoEdicao = $tipoTamanhoProduto === 'tecido'
    ? 4
    : (int) ($produto['id_genero'] ?? 0);

$variacoes = [];
if ($produto) {
    $variacoesSql = mysqli_query(
        $con,
        "SELECT vp.id_variacao, vp.cor, vp.tamanho, vp.estoque,
                (SELECT ip.caminho_imagem FROM tb_imagem_produto ip WHERE ip.id_variacao = vp.id_variacao ORDER BY ip.id_imagem LIMIT 1) AS caminho_imagem
         FROM tb_variacao_produto vp
         WHERE vp.id_produto = $idProduto
         ORDER BY vp.cor, vp.tamanho, vp.id_variacao"
    );
    if ($variacoesSql) {
        $variacoes = mysqli_fetch_all($variacoesSql, MYSQLI_ASSOC);
    } else {
        $erroCarregamento = 'Não foi possível carregar as variações do produto.';
    }
}
$tamanhosDisponiveis = ['PP', 'P', 'M', 'G', 'GG', 'XG'];

// Cada COR é uma variação: agrupa as linhas (cor x tamanho) do banco por cor.
$gruposVariacao = [];
foreach ($variacoes as $variacaoExistente) {
    $chaveCorExistente = mb_strtolower(trim((string) $variacaoExistente['cor']), 'UTF-8');
    $idLinha = (int) $variacaoExistente['id_variacao'];
    if (!isset($gruposVariacao[$chaveCorExistente])) {
        $gruposVariacao[$chaveCorExistente] = [
            'id_variacao' => $idLinha,
            'cor' => (string) $variacaoExistente['cor'],
            'estoque' => (int) $variacaoExistente['estoque'],
            'caminho_imagem' => '',
            'tamanhos' => [],
        ];
    }
    if ($idLinha < $gruposVariacao[$chaveCorExistente]['id_variacao']) {
        $gruposVariacao[$chaveCorExistente]['id_variacao'] = $idLinha;
        $gruposVariacao[$chaveCorExistente]['cor'] = (string) $variacaoExistente['cor'];
        $gruposVariacao[$chaveCorExistente]['estoque'] = (int) $variacaoExistente['estoque'];
    }
    if ($gruposVariacao[$chaveCorExistente]['caminho_imagem'] === '' && !empty($variacaoExistente['caminho_imagem'])) {
        $gruposVariacao[$chaveCorExistente]['caminho_imagem'] = (string) $variacaoExistente['caminho_imagem'];
    }
    $gruposVariacao[$chaveCorExistente]['tamanhos'][(string) $variacaoExistente['tamanho']] = true;
}
$gruposVariacao = array_values($gruposVariacao);
$variacoesRestantes = array_slice($gruposVariacao, 1);

$mensagem = '';
$tipoMensagem = '';
if (isset($_GET['sucesso'])) {
    $mensagem = 'Produto atualizado com sucesso.';
    $tipoMensagem = 'product-result';
} elseif (isset($_GET['erro_vinculo'])) {
    $mensagem = 'Não foi possível desmarcar um tamanho que já está em carrinho ou pedido. Mantenha o tamanho marcado e zere o estoque para retirá-lo da venda.';
    $tipoMensagem = 'product-error';
} elseif (isset($_GET['erro'])) {
    $mensagem = 'Não foi possível atualizar o produto. Confira os dados e tente novamente.';
    $tipoMensagem = 'product-error';
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="../imagens_design/megastore_icon.png" type="image/png">
  <title>Editar produto | Mega Store</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="admin.css">
</head>
<body>
  <?php
  $paginaAdminAtiva = 'edicao';
  include __DIR__ . '/header.php';
  ?>

  <main class="page product-page">
    <span class="label">Catálogo · Administração</span>
    <h1>Editar produto</h1>
    <p class="sub">Atualize as informações, variações e disponibilidade de um produto.</p>
    <div class="divider"></div>

    <?php if ($mensagem !== ''): ?>
      <div class="<?= htmlspecialchars($tipoMensagem, ENT_QUOTES, 'UTF-8') ?>" role="<?= $tipoMensagem === 'product-error' ? 'alert' : 'status' ?>"><?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($erroCarregamento !== ''): ?>
      <div class="product-error" role="alert"><?= htmlspecialchars($erroCarregamento, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <section class="card product-card product-selection admin-catalog">
      <span class="product-section-label">Catálogo</span>
      <h2>Escolha um produto</h2>
      <form method="get" action="editar_produto.php" class="filter-row" novalidate>
        <div class="filter-search">
          <input type="text" name="busca" placeholder="Buscar produto..." value="<?= htmlspecialchars($busca, ENT_QUOTES, 'UTF-8') ?>" aria-label="Buscar produto">
        </div>
        <button type="submit" class="filter-button">Pesquisar</button>
        <button type="button" class="filter-button filter-open" id="abrirFiltrosEdicao" aria-controls="painelFiltrosEdicao" aria-expanded="false">
          <?= $filtrosAtivos > 0 ? 'Filtros (' . $filtrosAtivos . ')' : '+ Adicionar filtros' ?>
        </button>
        <a href="editar_produto.php" class="filter-clear" title="Limpar filtros" aria-label="Limpar filtros">&times;</a>

        <div class="filter-overlay" id="painelFiltrosEdicao" hidden>
          <div class="filter-dialog" role="dialog" aria-modal="true" aria-labelledby="tituloFiltrosEdicao">
            <div class="filter-dialog-header">
              <div>
                <span class="label">Personalize sua busca</span>
                <h2 id="tituloFiltrosEdicao">Filtros</h2>
              </div>
              <button type="button" class="filter-close" id="fecharFiltrosEdicao" aria-label="Fechar filtros">&times;</button>
            </div>

            <div class="filter-fields">
              <div class="filter-field">
                <label for="filtro_categoria">Categoria</label>
                <select id="filtro_categoria" name="categoria">
                  <option value="">Todas as categorias</option>
                  <?php foreach ($categorias as $item): ?>
                    <option value="<?= (int) $item['id_categoria'] ?>" <?= $categoriaFiltro === (int) $item['id_categoria'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($item['nome_categoria'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="filter-field">
                <label for="filtro_id_produto">ID do produto</label>
                <input id="filtro_id_produto" type="number" name="id_produto" min="1" step="1" value="<?= htmlspecialchars($idProdutoFiltro, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ex.: 123">
              </div>
              <div class="filter-field">
                <label for="filtro_status">Status</label>
                <select id="filtro_status" name="status">
                  <option value="">Ativos e inativos</option>
                  <option value="ativo" <?= $statusFiltro === 'ativo' ? 'selected' : '' ?>>Ativos</option>
                  <option value="inativo" <?= $statusFiltro === 'inativo' ? 'selected' : '' ?>>Inativos</option>
                </select>
              </div>
              <div class="filter-field">
                <label for="filtro_tipo">Tipo</label>
                <select id="filtro_tipo" name="tipo">
                  <option value="" <?= $tipoFiltro === '' ? 'selected' : '' ?>>Todos os tipos</option>
                  <option value="masculino" <?= $tipoFiltro === 'masculino' ? 'selected' : '' ?>>Masculino</option>
                  <option value="feminino" <?= $tipoFiltro === 'feminino' ? 'selected' : '' ?>>Feminino</option>
                  <option value="acessorio" <?= $tipoFiltro === 'acessorio' ? 'selected' : '' ?>>Acessórios</option>
                  <option value="calcados" <?= $tipoFiltro === 'calcados' ? 'selected' : '' ?>>Calçados</option>
                  <option value="infantil" <?= $tipoFiltro === 'infantil' ? 'selected' : '' ?>>Infantil</option>
                </select>
              </div>
            </div>

            <div class="filter-dialog-footer">
              <a href="editar_produto.php" class="filter-reset">Limpar filtros</a>
              <button type="submit" class="filter-button">Aplicar filtros</button>
            </div>
          </div>
        </div>
      </form>
      <?php if ($produtos): ?>
        <div class="product-edit-list">
          <?php foreach ($produtosVisiveis as $item): ?>
            <a class="product-edit-item <?= (int) $item['id_produto'] === $idProduto ? 'is-active' : '' ?>" href="editar_produto.php?id=<?= (int) $item['id_produto'] ?><?= $queryFiltros !== '' ? '&amp;' . htmlspecialchars($queryFiltros, ENT_QUOTES, 'UTF-8') : '' ?>">
              #<?= (int) $item['id_produto'] ?> · <?= htmlspecialchars($item['nome_produto'], ENT_QUOTES, 'UTF-8') ?>
            </a>
          <?php endforeach; ?>
        </div>
        <?php if ($produtosRestantes): ?>
          <details class="product-edit-more" <?= $mostrarProdutosRestantes ? 'open' : '' ?>>
            <summary>Visualizar os produtos restantes (<?= count($produtosRestantes) ?>)</summary>
            <div class="product-edit-list">
              <?php foreach ($produtosRestantes as $item): ?>
                <a class="product-edit-item <?= (int) $item['id_produto'] === $idProduto ? 'is-active' : '' ?>" href="editar_produto.php?id=<?= (int) $item['id_produto'] ?><?= $queryFiltros !== '' ? '&amp;' . htmlspecialchars($queryFiltros, ENT_QUOTES, 'UTF-8') : '' ?>">
                  #<?= (int) $item['id_produto'] ?> · <?= htmlspecialchars($item['nome_produto'], ENT_QUOTES, 'UTF-8') ?>
                </a>
              <?php endforeach; ?>
            </div>
          </details>
        <?php endif; ?>
      <?php elseif ($temFiltrosLista): ?>
        <p class="variation-help">Nenhum produto encontrado com esses filtros.</p>
      <?php else: ?>
        <p class="variation-help">Ainda não há produtos cadastrados para editar.</p>
      <?php endif; ?>
    </section>

    <?php if ($produto && $erroCarregamento === ''): ?>
      <form id="productForm" method="post" action="atualizar_produto.php" enctype="multipart/form-data">
        <input type="hidden" name="id_produto" value="<?= (int) $produto['id_produto'] ?>">
        <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipoFiltro, ENT_QUOTES, 'UTF-8') ?>">

        <section class="card product-card">
          <span class="product-section-label">01 / Informações</span>
          <h2>Detalhes do produto</h2>

          <div class="f">
            <label for="nome">Nome do produto</label>
            <input id="nome" name="nome" type="text" maxlength="255" value="<?= htmlspecialchars($produto['nome_produto'], ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="row">
            <div class="f">
              <label for="categoria">Categoria</label>
              <select id="categoria" name="categoria" required>
                <?php foreach ($categorias as $categoria): ?>
                  <option value="<?= (int) $categoria['id_categoria'] ?>" <?= (int) $produto['id_categoria'] === (int) $categoria['id_categoria'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($categoria['nome_categoria'], ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="f" id="generoField" <?= $tipoTamanhoProduto === 'tecido' ? 'hidden' : '' ?>>
              <label for="genero">Gênero</label>
              <select id="genero" name="genero" required>
                <option value="1" <?= $generoProdutoEdicao === 1 ? 'selected' : '' ?>>Masculino</option>
                <option value="2" <?= $generoProdutoEdicao === 2 ? 'selected' : '' ?>>Feminino</option>
                <option value="3" <?= $generoProdutoEdicao === 3 ? 'selected' : '' ?>>Infantil</option>
                <option value="4" <?= $generoProdutoEdicao === 4 ? 'selected' : '' ?>>Unissex</option>
              </select>
            </div>
          </div>

          <div class="f">
            <label for="preco" id="precoLabel"><?= $tipoTamanhoProduto === 'tecido' ? 'Preço Por Metro (R$)' : 'Preço (R$)' ?></label>
            <input id="preco" name="preco" type="number" step="0.01" min="0" value="<?= number_format((float) $produto['preco'], 2, '.', '') ?>" required>
          </div>

          <div class="f">
            <label for="descricao">Descrição</label>
            <textarea id="descricao" name="descricao" maxlength="500"><?= htmlspecialchars($produto['descricao_produto'], ENT_QUOTES, 'UTF-8') ?></textarea>
          </div>

          <label class="product-active">
            <input type="checkbox" name="ativo" value="1" <?= !empty($produto['ativo']) ? 'checked' : '' ?>>
            <span>Produto ativo na loja</span>
          </label>
        </section>

        <section class="card product-card">
          <span class="product-section-label">02 / Opções</span>
          <h2>Variações do produto</h2>
          <p class="variation-help">Cada cor é uma variação: edite a cor, os tamanhos disponíveis, o estoque (aplicado a cada tamanho) e a imagem. Para retirar uma opção de venda sem afetar pedidos anteriores, deixe o estoque em zero.</p>
          <div id="variation-action-message" class="product-error" role="status" hidden></div>

          <div id="variacoes-existentes">
            <?php if ($gruposVariacao): ?>
              <div class="edit-variation-list">
              <?php foreach ($gruposVariacao as $indiceVariacao => $variacao): ?>
                <?php if ($indiceVariacao === 1): ?>
                  </div>
                  <details class="edit-variation-more">
                    <summary>Visualizar outras variações (<?= count($variacoesRestantes) ?>)</summary>
                    <div class="edit-variation-list">
                <?php endif; ?>
              <?php
              $idVariacao = (int) $variacao['id_variacao'];
              $corAtual = (string) $variacao['cor'];
              $imagemAtual = (string) ($variacao['caminho_imagem'] ?? '');
              $tamanhoNumericoMaximo = $tipoTamanhoProduto === 'infantil' ? 20 : 50;
              $tamanhosDaCor = $variacao['tamanhos'];
              $listaTamanhosDaCor = array_map('strval', array_keys($tamanhosDaCor));
              $tamanhosLegados = $tipoTamanhoProduto === 'normal'
                  ? array_values(array_diff($listaTamanhosDaCor, $tamanhosDisponiveis))
                  : [];
              $tamanhosNumericosTexto = $listaTamanhosDaCor;
              sort($tamanhosNumericosTexto, SORT_NATURAL);
              $tamanhosNumericosTexto = implode(', ', $tamanhosNumericosTexto);
              ?>
              <section class="var-block edit-variation" data-variation>
                <h3>Variação #<?= $idVariacao ?></h3>
                <input type="hidden" name="variacoes[<?= $idVariacao ?>][id_variacao]" value="<?= $idVariacao ?>">
                <div class="variation-layout edit-variation-layout">
                  <div class="variation-image-field edit-variation-image f">
                    <label class="variation-field-label" for="imagem-<?= $idVariacao ?>">Imagem da variação (opcional)</label>
                    <input id="imagem-<?= $idVariacao ?>" name="variacoes[<?= $idVariacao ?>][imagem]" type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-image-input>
                    <?php if ($imagemAtual !== ''): ?>
                      <img class="edit-image-preview" src="../produtos/uploads/<?= htmlspecialchars(basename($imagemAtual), ENT_QUOTES, 'UTF-8') ?>" alt="Imagem atual: <?= htmlspecialchars($corAtual, ENT_QUOTES, 'UTF-8') ?>" data-image-preview>
                    <?php else: ?>
                      <img class="edit-image-preview" alt="Prévia da nova imagem" data-image-preview hidden>
                    <?php endif; ?>
                  </div>

                  <div class="variation-details edit-variation-details">
                    <div class="variation-fields edit-variation-fields">
                      <div class="f">
                        <label class="variation-field-label" for="cor-<?= $idVariacao ?>">Cor</label>
                        <select id="cor-<?= $idVariacao ?>" name="variacoes[<?= $idVariacao ?>][cor]" data-cor-input required>
                          <option value="">Selecione a cor</option>
                          <?php foreach ($coresDisponiveis as $cor): ?>
                            <option value="<?= htmlspecialchars($cor, ENT_QUOTES, 'UTF-8') ?>" <?= $corAtual === $cor ? 'selected' : '' ?>><?= htmlspecialchars($cor, ENT_QUOTES, 'UTF-8') ?></option>
                          <?php endforeach; ?>
                          <?php if (!in_array($corAtual, $coresDisponiveis, true)): ?>
                            <option value="<?= htmlspecialchars($corAtual, ENT_QUOTES, 'UTF-8') ?>" selected><?= htmlspecialchars($corAtual, ENT_QUOTES, 'UTF-8') ?></option>
                          <?php endif; ?>
                        </select>
                      </div>
                      <div class="variation-stock-field f">
                        <label class="variation-field-label variation-stock-label" for="estoque-<?= $idVariacao ?>" data-stock-label><?= $tipoTamanhoProduto === 'tecido' ? 'Metragem (m)' : 'Estoque' ?></label>
                        <input id="estoque-<?= $idVariacao ?>" name="variacoes[<?= $idVariacao ?>][estoque]" type="number" min="0" value="<?= (int) $variacao['estoque'] ?>" data-stock-input required>
                      </div>
                    </div>
                    <div class="variation-size-area edit-variation-size-area" data-size-area <?= $tipoTamanhoProduto === 'tecido' ? 'hidden' : '' ?>>
                      <div class="edit-variation-size-controls">
                        <div class="f edit-variation-size-field" data-size-kind="letter" <?= $tipoTamanhoProduto !== 'normal' ? 'hidden' : '' ?>>
                          <label class="variation-field-label">Tamanho(s):</label>
                          <div class="size-options" data-size-options>
                            <?php foreach ($tamanhosDisponiveis as $tamanho): ?>
                              <label>
                                <input type="checkbox" name="variacoes[<?= $idVariacao ?>][tamanhos][]" data-size-option value="<?= htmlspecialchars($tamanho, ENT_QUOTES, 'UTF-8') ?>" <?= isset($tamanhosDaCor[$tamanho]) ? 'checked' : '' ?>>
                                <?= htmlspecialchars($tamanho, ENT_QUOTES, 'UTF-8') ?>
                              </label>
                            <?php endforeach; ?>
                            <?php foreach ($tamanhosLegados as $tamanhoLegado): ?>
                              <label>
                                <input type="checkbox" name="variacoes[<?= $idVariacao ?>][tamanhos][]" data-size-option value="<?= htmlspecialchars($tamanhoLegado, ENT_QUOTES, 'UTF-8') ?>" checked>
                                <?= htmlspecialchars($tamanhoLegado, ENT_QUOTES, 'UTF-8') ?>
                              </label>
                            <?php endforeach; ?>
                          </div>
                        </div>
                        <div class="f edit-variation-size-field" data-size-kind="numeric" <?= !in_array($tipoTamanhoProduto, ['infantil', 'calcado'], true) ? 'hidden' : '' ?>>
                          <label class="variation-field-label" for="tamanho-numero-<?= $idVariacao ?>">Tamanho(s):</label>
                          <input id="tamanho-numero-<?= $idVariacao ?>" type="text" inputmode="numeric" name="variacoes[<?= $idVariacao ?>][tamanho_num]" data-size-number value="<?= htmlspecialchars($tamanhosNumericosTexto, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ex.: <?= $tipoTamanhoProduto === 'infantil' ? '2, 4, 6' : '35, 36, 37' ?>" required <?= !in_array($tipoTamanhoProduto, ['infantil', 'calcado'], true) ? 'disabled' : '' ?>>
                          <small data-size-limit><?= $tipoTamanhoProduto === 'infantil' ? 'Tamanhos de 1 a 20, separados por vírgula.' : 'Tamanhos de 1 a 50, separados por vírgula.' ?></small>
                        </div>
                        <input type="hidden" name="variacoes[<?= $idVariacao ?>][tamanho]" value="N/A" data-size-fabric <?= $tipoTamanhoProduto !== 'tecido' ? 'disabled' : '' ?>>
                      </div>
                    </div>
                  </div>
                </div>
                <button
                  class="removeBtn"
                  type="button"
                  aria-label="Remover variação"
                  title="Remover variação"
                  data-delete-variation
                  data-product-id="<?= (int) $produto['id_produto'] ?>"
                  data-variation-id="<?= $idVariacao ?>"
                  data-csrf-token="<?= htmlspecialchars($variationDeleteToken, ENT_QUOTES, 'UTF-8') ?>">
                  <span aria-hidden="true">&times;</span>
                </button>
              </section>
              <?php endforeach; ?>
              </div>
              <?php if ($variacoesRestantes): ?>
                </details>
              <?php endif; ?>
            <?php endif; ?>
          </div>

          <button class="btn btn--o" type="button" id="adicionar-variacao">Adicionar variação</button>
        </section>

        <div class="actions product-actions">
          <button class="btn" type="submit">Salvar alterações</button>
          <a class="btn btn--o" href="cadastro_produto.php">Cadastrar outro produto</a>
        </div>
      </form>
    <?php elseif ($produtos && $erroCarregamento === ''): ?>
      <div class="product-error" role="alert">O produto selecionado não foi encontrado.</div>
    <?php endif; ?>
  </main>

  <template id="modelo-nova-variacao">
    <section class="var-block edit-variation" data-variation>
      <h3>Nova variação</h3>
      <div class="variation-layout edit-variation-layout">
        <div class="variation-image-field edit-variation-image f">
          <label class="variation-field-label" data-image-label>Imagem da variação (opcional)</label>
          <input type="file" data-image-input accept="image/jpeg,image/png,image/webp,image/gif">
          <img class="edit-image-preview" alt="Prévia da imagem" data-image-preview hidden>
        </div>

        <div class="variation-details edit-variation-details">
          <div class="variation-fields edit-variation-fields">
            <div class="color-field">
              <label class="variation-field-label" data-cor-label>Cor</label>
              <select data-cor-input required>
                <option value="">Selecione a cor</option>
                <?php foreach ($coresDisponiveis as $cor): ?>
                  <option value="<?= htmlspecialchars($cor, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($cor, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="variation-stock-field f">
              <label class="variation-field-label variation-stock-label" data-stock-label>Estoque</label>
              <input type="number" data-stock-input min="0" value="0" required>
            </div>
          </div>
          <div class="variation-size-area edit-variation-size-area" data-size-area>
            <div class="edit-variation-size-controls">
              <div class="f edit-variation-size-field" data-size-kind="letter">
                <label class="variation-field-label">Tamanho(s):</label>
                <div class="size-options" data-size-options>
                  <label><input type="checkbox" data-size-option value="PP" checked> PP</label>
                  <label><input type="checkbox" data-size-option value="P"> P</label>
                  <label><input type="checkbox" data-size-option value="M"> M</label>
                  <label><input type="checkbox" data-size-option value="G"> G</label>
                  <label><input type="checkbox" data-size-option value="GG"> GG</label>
                  <label><input type="checkbox" data-size-option value="XG"> XG</label>
                </div>
              </div>
              <div class="f edit-variation-size-field" data-size-kind="numeric" hidden>
                <label class="variation-field-label" data-tamanho-numerico-label>Tamanho(s):</label>
                <input type="text" inputmode="numeric" data-size-number placeholder="Ex.: 35, 36, 37" required disabled>
                <small data-size-limit></small>
              </div>
              <input type="hidden" data-size-fabric value="N/A" disabled>
            </div>
          </div>
        </div>
      </div>
      <button type="button" class="removeBtn" data-remove-variation aria-label="Remover variação" title="Remover variação">
        <span aria-hidden="true">&times;</span>
      </button>
    </section>
  </template>

  <script>
    (() => {
      const painelFiltros = document.getElementById('painelFiltrosEdicao');
      const abrirFiltros = document.getElementById('abrirFiltrosEdicao');
      const fecharFiltros = document.getElementById('fecharFiltrosEdicao');
      const formularioFiltros = abrirFiltros && abrirFiltros.closest('form');
      const dialogoFiltros = painelFiltros && painelFiltros.querySelector('.filter-dialog');

      if (!painelFiltros || !abrirFiltros || !fecharFiltros || !formularioFiltros || !dialogoFiltros) {
        return;
      }

      function abrirPainel() {
        painelFiltros.hidden = false;
        abrirFiltros.setAttribute('aria-expanded', 'true');
        document.body.classList.add('no-scroll');
        fecharFiltros.focus();
      }

      function fecharPainel() {
        painelFiltros.hidden = true;
        abrirFiltros.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('no-scroll');
        abrirFiltros.focus();
      }

      abrirFiltros.addEventListener('click', abrirPainel);
      fecharFiltros.addEventListener('click', fecharPainel);
      painelFiltros.addEventListener('click', function(evento) {
        if (evento.target === painelFiltros) {
          fecharPainel();
        }
      });
      document.addEventListener('keydown', function(evento) {
        if (evento.key === 'Escape' && !painelFiltros.hidden) {
          fecharPainel();
          return;
        }

        if (evento.key === 'Tab' && !painelFiltros.hidden) {
          const focaveis = dialogoFiltros.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled])');
          const primeiro = focaveis[0];
          const ultimo = focaveis[focaveis.length - 1];

          if (evento.shiftKey && document.activeElement === primeiro) {
            evento.preventDefault();
            ultimo.focus();
          } else if (!evento.shiftKey && document.activeElement === ultimo) {
            evento.preventDefault();
            primeiro.focus();
          }
        }
      });
      formularioFiltros.addEventListener('submit', function(evento) {
        if (!formularioFiltros.checkValidity()) {
          evento.preventDefault();
          if (painelFiltros.hidden) {
            abrirPainel();
          }
          formularioFiltros.reportValidity();
        }
      });
    })();
  </script>

  <script>
    (() => {
      const form = document.getElementById('productForm');
      const list = document.getElementById('variacoes-existentes');
      const template = document.getElementById('modelo-nova-variacao');
      const addButton = document.getElementById('adicionar-variacao');
      if (!form || !list || !template || !addButton) return;

      let nextIndex = 0;
      const genero = document.getElementById('genero');
      const campoGenero = document.getElementById('generoField');
      let tipoTamanhoAnterior = null;
      let generoAnteriorAoTecido = genero.value;

      function getSizeType() {
        const categoria = document.getElementById('categoria');
        const genero = document.getElementById('genero');
        const nomeCategoria = categoria.options[categoria.selectedIndex].text.toLowerCase();
        const nomeGenero = genero.options[genero.selectedIndex].text.toLowerCase();

        if (nomeCategoria.includes('tecido')) return 'tecido';
        if (nomeGenero.includes('infantil')) return 'infantil';
        if (nomeCategoria.includes('calçado') || nomeCategoria.includes('calcado') || nomeCategoria.includes('sapato')) {
          return 'calcado';
        }
        return 'normal';
      }

      function updateVariationControls(card, tipoTamanho = getSizeType()) {
        const tamanhoAtivo = tipoTamanho === 'tecido'
          ? 'fabric'
          : tipoTamanho === 'normal'
            ? 'letter'
            : 'numeric';

        const areaTamanho = card.querySelector('[data-size-area]');
        if (areaTamanho) {
          areaTamanho.hidden = tipoTamanho === 'tecido';
        }

        const tamanhoFixo = card.querySelector('[data-size-fixed]');
        if (tamanhoFixo) {
          tamanhoFixo.disabled = tipoTamanho !== 'normal';
        }

        const tamanhoLetra = card.querySelector('[data-size-select]');
        if (tipoTamanho === 'normal' && tamanhoLetra) {
          const tamanhosPadrao = ['PP', 'P', 'M', 'G', 'GG', 'XG'];
          const valorSelecionado = tamanhoLetra.value;
          const opcaoLegada = Array.from(tamanhoLetra.options).find((opcao) =>
            opcao.value === valorSelecionado && !tamanhosPadrao.includes(opcao.value)
          );
          while (tamanhoLetra.firstChild) {
            tamanhoLetra.removeChild(tamanhoLetra.firstChild);
          }
          tamanhosPadrao.forEach((tamanho) => {
            tamanhoLetra.add(new Option(tamanho, tamanho));
          });
          if (opcaoLegada) {
            tamanhoLetra.add(new Option(opcaoLegada.textContent, opcaoLegada.value));
          }
          tamanhoLetra.value = tamanhosPadrao.includes(valorSelecionado) || opcaoLegada
            ? valorSelecionado
            : '';
        }

        card.querySelectorAll('[data-size-kind]').forEach((campo) => {
          const ativo = campo.dataset.sizeKind === tamanhoAtivo;
          campo.hidden = !ativo;
          campo.querySelectorAll('input, select').forEach((controle) => {
            controle.disabled = !ativo;
          });
        });

        const tamanhoTecido = card.querySelector('[data-size-fabric]');
        if (tamanhoTecido) {
          tamanhoTecido.value = 'N/A';
          tamanhoTecido.disabled = tamanhoAtivo !== 'fabric';
        }

        const tamanhoNumerico = card.querySelector('[data-size-number]');
        if (tamanhoNumerico) {
          const limite = tipoTamanho === 'infantil' ? 20 : 50;
          tamanhoNumerico.max = limite;
          tamanhoNumerico.placeholder = tipoTamanho === 'infantil' ? 'Ex.: 2, 4, 6' : 'Ex.: 35, 36, 37';
          const textoLimite = card.querySelector('[data-size-limit]');
          if (textoLimite) {
            textoLimite.textContent = `Tamanhos de 1 a ${limite}, separados por vírgula.`;
          }
        }

        const rotuloEstoque = card.querySelector('[data-stock-label]');
        const campoEstoque = card.querySelector('[data-stock-input]');
        if (rotuloEstoque && campoEstoque) {
          const eTecido = tipoTamanho === 'tecido';
          rotuloEstoque.textContent = eTecido ? 'Metragem (m)' : 'Estoque';
          campoEstoque.placeholder = eTecido ? 'Metragem (m)' : 'Estoque';
        }

        if (tipoTamanho === 'normal') {
          syncSizeOptions(card);
        }
      }

      function syncSizeOptions(card) {
        if (getSizeType() !== 'normal') return;
        const sizeSelect = card.querySelector('[data-size-select]');
        if (!sizeSelect) return;
        const selected = card.querySelector('[data-size-option]:checked');
        if (selected) sizeSelect.value = selected.value;
      }

      function bindSizeOptions(card) {
        const sizeSelect = card.querySelector('[data-size-select]');
        if (!sizeSelect || card.dataset.sizeOptionsBound) return;

        card.querySelectorAll('[data-size-option]').forEach((option) => {
          option.addEventListener('change', () => {
            syncSizeOptions(card);
          });
        });
        card.dataset.sizeOptionsBound = 'true';
        syncSizeOptions(card);
      }

      function updateProductControls() {
        let tipoTamanho = getSizeType();
        if (tipoTamanho === 'tecido') {
          if (tipoTamanhoAnterior !== 'tecido') {
            generoAnteriorAoTecido = genero.value;
          }
          genero.value = '4';
          campoGenero.hidden = true;
        } else {
          campoGenero.hidden = false;
          if (tipoTamanhoAnterior === 'tecido') {
            genero.value = generoAnteriorAoTecido;
            tipoTamanho = getSizeType();
          }
        }

        tipoTamanhoAnterior = tipoTamanho;
        document.getElementById('precoLabel').textContent = tipoTamanho === 'tecido'
          ? 'Preço Por Metro (R$)'
          : 'Preço (R$)';
        list.querySelectorAll('[data-variation]').forEach((card) => {
          updateVariationControls(card, tipoTamanho);
        });
      }

      function watchImage(card) {
        const input = card.querySelector('[data-image-input]');
        const preview = card.querySelector('[data-image-preview]');
        input.addEventListener('change', () => {
          if (input.files[0]) {
            preview.src = URL.createObjectURL(input.files[0]);
            preview.hidden = false;
          }
        });
      }

      function showVariationActionMessage(message, isSuccess) {
        const messageBox = document.getElementById('variation-action-message');
        messageBox.textContent = message;
        messageBox.className = isSuccess ? 'product-result' : 'product-error';
        messageBox.hidden = false;
        messageBox.setAttribute('role', isSuccess ? 'status' : 'alert');
      }

      function removeVariationCard(card) {
        const wasInDetails = card.closest('.edit-variation-more') !== null;
        card.remove();

        let details = list.querySelector('.edit-variation-more');
        if (!wasInDetails && details) {
          const visibleList = list.querySelector('.edit-variation-list');
          const nextCard = details.querySelector('.edit-variation-list [data-variation]');
          if (nextCard) visibleList.appendChild(nextCard);
        }

        if (details) {
          const remainingList = details.querySelector('.edit-variation-list');
          const remainingCount = remainingList.querySelectorAll('[data-variation]').length;
          if (remainingCount === 0) {
            details.remove();
          } else {
            details.querySelector('summary').textContent = `Visualizar outras variações (${remainingCount})`;
          }
        }
      }

      function watchDeleteVariation(card) {
        const button = card.querySelector('[data-delete-variation]');
        if (!button) return;

        button.addEventListener('click', async () => {
          if (!window.confirm('Remover permanentemente esta cor e todos os seus tamanhos?')) return;

          button.disabled = true;
          button.textContent = 'Removendo...';
          try {
            const response = await fetch('remover_variacao.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
              body: new URLSearchParams({
                id_produto: button.dataset.productId,
                id_variacao: button.dataset.variationId,
                csrf_token: button.dataset.csrfToken
              })
            });
            const resultado = await response.json();
            if (!response.ok || !resultado.success) {
              throw new Error(resultado.message || 'Não foi possível remover a variação.');
            }

            removeVariationCard(card);
            showVariationActionMessage(resultado.message, true);
          } catch (erro) {
            button.disabled = false;
            button.textContent = '×';
            button.setAttribute('aria-label', 'Remover variação');
            showVariationActionMessage(erro.message || 'Falha ao remover a variação.', false);
          }
        });
      }

      list.querySelectorAll('[data-variation]').forEach((card) => {
        watchImage(card);
        watchDeleteVariation(card);
        bindSizeOptions(card);
      });
      document.getElementById('categoria').addEventListener('change', updateProductControls);
      genero.addEventListener('change', updateProductControls);
      updateProductControls();
      addButton.addEventListener('click', () => {
        const card = template.content.firstElementChild.cloneNode(true);
        const index = nextIndex++;
        const fields = [
          ['[data-cor-input]', `novas_variacoes[${index}][cor]`, '[data-cor-label]', `nova-cor-${index}`],
          ['[data-stock-input]', `novas_variacoes[${index}][estoque]`, '[data-stock-label]', `novo-estoque-${index}`],
          ['[data-image-input]', `novas_variacoes[${index}][imagem]`, '[data-image-label]', `nova-imagem-${index}`]
        ];
        fields.forEach(([selector, name, labelSelector, id]) => {
          const input = card.querySelector(selector);
          input.name = name;
          input.id = id;
          card.querySelector(labelSelector).htmlFor = id;
        });
        const numericSize = card.querySelector('[data-size-number]');
        const fabricSize = card.querySelector('[data-size-fabric]');
        const numericSizeLabel = card.querySelector('[data-tamanho-numerico-label]');
        numericSize.name = `novas_variacoes[${index}][tamanho_num]`;
        numericSize.id = `novo-tamanho-numero-${index}`;
        numericSizeLabel.htmlFor = numericSize.id;
        fabricSize.name = `novas_variacoes[${index}][tamanho]`;
        card.querySelectorAll('[data-size-option]').forEach((option) => {
          option.name = `novas_variacoes[${index}][tamanhos][]`;
        });
        updateVariationControls(card);
        bindSizeOptions(card);
        card.querySelector('[data-remove-variation]').addEventListener('click', () => card.remove());
        watchImage(card);
        list.appendChild(card);
      });

      form.addEventListener('submit', (event) => {
        const cores = new Set();
        for (const card of list.querySelectorAll('[data-variation]')) {
          const letras = card.querySelector('[data-size-kind="letter"]');
          const campoNumerico = card.querySelector('[data-size-number]:not(:disabled)');
          let tamanhosOk = true;
          if (letras && !letras.hidden) {
            tamanhosOk = card.querySelectorAll('[data-size-option]:checked').length > 0;
          } else if (campoNumerico) {
            tamanhosOk = /^\s*\d+(\s*,\s*\d+)*\s*,?\s*$/.test(campoNumerico.value);
          }
          if (!tamanhosOk) {
            event.preventDefault();
            window.alert('Selecione pelo menos um tamanho válido para cada variação.');
            return;
          }

          const cor = card.querySelector('[data-cor-input]').value.trim().toLocaleLowerCase('pt-BR');
          if (!cor) continue;
          if (cores.has(cor)) {
            event.preventDefault();
            window.alert('Cada cor só pode aparecer em uma variação. Use os tamanhos para escolher as grades disponíveis.');
            return;
          }
          cores.add(cor);
        }
      });
    })();
  </script>
</body>
</html>
