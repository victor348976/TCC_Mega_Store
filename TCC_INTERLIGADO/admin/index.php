<?php
include __DIR__ . '/../geral/conexao.php';

$buscaRecebida = $_GET['busca'] ?? '';
$busca = is_string($buscaRecebida) ? trim($buscaRecebida) : '';
$categoriaRecebida = $_GET['categoria'] ?? '';
$categoria = is_scalar($categoriaRecebida) ? (int) $categoriaRecebida : 0;
$corRecebida = $_GET['cor'] ?? '';
$cor = is_string($corRecebida) ? trim($corRecebida) : '';
$tamanhoRecebido = $_GET['tamanho'] ?? '';
$tamanho = is_string($tamanhoRecebido) ? trim($tamanhoRecebido) : '';
$seloRecebido = $_GET['selo'] ?? '';
$selo = is_string($seloRecebido) ? trim($seloRecebido) : '';
$precoMinRecebido = $_GET['preco_min'] ?? '';
$precoMin = is_string($precoMinRecebido) ? trim($precoMinRecebido) : '';
$precoMaxRecebido = $_GET['preco_max'] ?? '';
$precoMax = is_string($precoMaxRecebido) ? trim($precoMaxRecebido) : '';
$ordemRecebida = $_GET['ordem'] ?? '';
$ordem = is_string($ordemRecebida) && in_array($ordemRecebida, ['menor_preco', 'maior_preco'], true)
    ? $ordemRecebida
    : '';

$produtos = [];
$categorias = [];
$cores = [];
$tamanhos = [];
$selos = [];
$erroCarregamento = '';

$precoMinValido = $precoMin === '' || is_numeric($precoMin) && (float) $precoMin >= 0;
$precoMaxValido = $precoMax === '' || is_numeric($precoMax) && (float) $precoMax >= 0;
if (!$precoMinValido || !$precoMaxValido) {
    $erroCarregamento = 'Informe uma faixa de preço válida.';
} elseif ($precoMin !== '' && $precoMax !== '' && (float) $precoMin > (float) $precoMax) {
    $erroCarregamento = 'O preço mínimo não pode ser maior que o preço máximo.';
}

if (!$con) {
    $erroCarregamento = 'Não foi possível conectar ao banco de dados.';
} else {
    $categoriasSql = mysqli_query($con, 'SELECT id_categoria, nome_categoria FROM tb_categoria ORDER BY nome_categoria');
    $coresSql = mysqli_query(
        $con,
        "SELECT DISTINCT vp.cor
         FROM tb_variacao_produto vp
         INNER JOIN tb_produto p ON p.id_produto = vp.id_produto
         WHERE vp.cor IS NOT NULL AND vp.cor <> ''
         ORDER BY vp.cor"
    );
    $tamanhosSql = mysqli_query(
        $con,
        "SELECT DISTINCT vp.tamanho
         FROM tb_variacao_produto vp
         INNER JOIN tb_produto p ON p.id_produto = vp.id_produto
         WHERE vp.tamanho IS NOT NULL AND vp.tamanho <> ''
         ORDER BY vp.tamanho"
    );
    $selosSql = mysqli_query(
        $con,
        "SELECT DISTINCT selo
         FROM tb_produto
         WHERE selo IS NOT NULL AND selo <> ''
         ORDER BY selo"
    );

    if (!$categoriasSql || !$coresSql || !$tamanhosSql || !$selosSql) {
        $erroCarregamento = 'Não foi possível carregar as opções de filtro.';
    } else {
        $categorias = mysqli_fetch_all($categoriasSql, MYSQLI_ASSOC);
        $cores = mysqli_fetch_all($coresSql, MYSQLI_ASSOC);
        $tamanhos = mysqli_fetch_all($tamanhosSql, MYSQLI_ASSOC);
        $selos = mysqli_fetch_all($selosSql, MYSQLI_ASSOC);
    }

    if ($erroCarregamento === '') {
        $sql = "SELECT p.id_produto, p.nome_produto, p.preco, p.ativo, c.nome_categoria,
                       (
                           SELECT ip.caminho_imagem
                           FROM tb_variacao_produto vp
                           INNER JOIN tb_imagem_produto ip ON ip.id_variacao = vp.id_variacao
                           WHERE vp.id_produto = p.id_produto
                             AND ip.caminho_imagem IS NOT NULL
                             AND ip.caminho_imagem <> ''
                           ORDER BY vp.id_variacao, ip.id_imagem
                           LIMIT 1
                       ) AS caminho_imagem
                FROM tb_produto p
                LEFT JOIN tb_categoria c ON c.id_categoria = p.id_categoria
                WHERE 1 = 1";
        $tipos = '';
        $parametros = [];

        if ($busca !== '') {
            $sql .= ' AND p.nome_produto LIKE ?';
            $tipos .= 's';
            $parametros[] = '%' . $busca . '%';
        }
        if ($categoria > 0) {
            $sql .= ' AND p.id_categoria = ?';
            $tipos .= 'i';
            $parametros[] = $categoria;
        }
        if ($cor !== '') {
            $sql .= ' AND EXISTS (SELECT 1 FROM tb_variacao_produto vp WHERE vp.id_produto = p.id_produto AND vp.cor = ?)';
            $tipos .= 's';
            $parametros[] = $cor;
        }
        if ($tamanho !== '') {
            $sql .= ' AND EXISTS (SELECT 1 FROM tb_variacao_produto vp WHERE vp.id_produto = p.id_produto AND vp.tamanho = ?)';
            $tipos .= 's';
            $parametros[] = $tamanho;
        }
        if ($selo !== '') {
            $sql .= ' AND p.selo = ?';
            $tipos .= 's';
            $parametros[] = $selo;
        }
        if ($precoMin !== '') {
            $sql .= ' AND p.preco >= ?';
            $tipos .= 'd';
            $parametros[] = (float) $precoMin;
        }
        if ($precoMax !== '') {
            $sql .= ' AND p.preco <= ?';
            $tipos .= 'd';
            $parametros[] = (float) $precoMax;
        }

        if ($ordem === 'menor_preco') {
            $sql .= ' ORDER BY p.preco ASC, p.id_produto DESC';
        } elseif ($ordem === 'maior_preco') {
            $sql .= ' ORDER BY p.preco DESC, p.id_produto DESC';
        } else {
            $sql .= ' ORDER BY p.id_produto DESC';
        }

        $stmt = mysqli_prepare($con, $sql);
        if (!$stmt) {
            $erroCarregamento = 'Não foi possível preparar a consulta dos produtos.';
        } else {
            $parametrosVinculados = true;
            if ($parametros) {
                $bind = [$stmt, $tipos];
                foreach ($parametros as $indice => $valor) {
                    $bind[] = &$parametros[$indice];
                }
                $parametrosVinculados = call_user_func_array('mysqli_stmt_bind_param', $bind);
            }

            if (!$parametrosVinculados) {
                $erroCarregamento = 'Não foi possível aplicar os filtros informados.';
            } elseif (!mysqli_stmt_execute($stmt)) {
                $erroCarregamento = 'Não foi possível carregar os produtos cadastrados.';
            } else {
                $resultado = mysqli_stmt_get_result($stmt);
                if ($resultado) {
                    $produtos = mysqli_fetch_all($resultado, MYSQLI_ASSOC);
                } else {
                    $erroCarregamento = 'Não foi possível ler os produtos cadastrados.';
                }
            }
            mysqli_stmt_close($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="../imagens_design/megastore_icon.png" type="image/png">
  <title>Administração | Mega Store</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="admin.css">
</head>
<body>
  <header class="header">
    <div class="header__inner">
      <a href="index.php" class="logo"><b>MEGA</b><span>STORE</span></a>
      <ul class="nav">
        <li><a href="index.php" class="on">Produtos</a></li>
        <li><a href="cadastro_produto.php">Cadastrar produto</a></li>
        <li><a href="editar_produto.php">Editar produtos</a></li>
        <li><a href="usuarios.php">Pedidos e usuários</a></li>
      </ul>
      <a href="../home/Tl_principal.php" class="user">Ver loja</a>
    </div>
  </header>

  <main class="page admin-dashboard">
    <header class="admin-products-header">
      <span class="label">Painel · Administração</span>
      <h1>Produtos cadastrados</h1>
      <p class="sub">Selecione um produto para consultar e editar suas informações.</p>
    </header>

    <section class="admin-catalog" id="produtos">
      <form method="get" action="index.php#produtos" class="filter-row">
        <div class="filter-search">
          <input type="text" name="busca" placeholder="Buscar produto..." value="<?= htmlspecialchars($busca, ENT_QUOTES, 'UTF-8') ?>" aria-label="Buscar produto">
        </div>
        <button type="submit" class="filter-button">Pesquisar</button>
        <button type="button" class="filter-button filter-open" id="abrirFiltros">+ Adicionar filtros</button>
        <a href="index.php#produtos" class="filter-clear" title="Limpar filtros" aria-label="Limpar filtros">&times;</a>

        <div class="filter-overlay" id="painelFiltros" hidden>
          <div class="filter-dialog" role="dialog" aria-modal="true" aria-labelledby="admin-filter-title">
            <div class="filter-dialog-header">
              <div>
                <span class="label">Personalize sua busca</span>
                <h2 id="admin-filter-title">Filtros</h2>
              </div>
              <button type="button" class="filter-close" id="fecharFiltros" aria-label="Fechar filtros">&times;</button>
            </div>

            <div class="filter-fields">
              <div class="filter-field">
                <label for="categoria">Categoria</label>
                <select name="categoria" id="categoria">
                  <option value="">Todas as categorias</option>
                  <?php foreach ($categorias as $item): ?>
                    <option value="<?= (int) $item['id_categoria'] ?>" <?= $categoria === (int) $item['id_categoria'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($item['nome_categoria'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="filter-field">
                <label for="cor">Cor</label>
                <select name="cor" id="cor">
                  <option value="">Todas as cores</option>
                  <?php foreach ($cores as $item): ?>
                    <option value="<?= htmlspecialchars($item['cor'], ENT_QUOTES, 'UTF-8') ?>" <?= $cor === $item['cor'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($item['cor'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="filter-field">
                <label for="tamanho">Tamanho</label>
                <select name="tamanho" id="tamanho">
                  <option value="">Todos os tamanhos</option>
                  <?php foreach ($tamanhos as $item): ?>
                    <option value="<?= htmlspecialchars($item['tamanho'], ENT_QUOTES, 'UTF-8') ?>" <?= $tamanho === $item['tamanho'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($item['tamanho'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="filter-field">
                <label for="selo">Selo</label>
                <select name="selo" id="selo">
                  <option value="">Todos os selos</option>
                  <?php foreach ($selos as $item): ?>
                    <option value="<?= htmlspecialchars($item['selo'], ENT_QUOTES, 'UTF-8') ?>" <?= $selo === $item['selo'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($item['selo'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="filter-field">
                <label for="preco_min">Preço mínimo</label>
                <input type="number" name="preco_min" id="preco_min" min="0" step="0.01" placeholder="R$ 0,00" value="<?= htmlspecialchars($precoMin, ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <div class="filter-field">
                <label for="preco_max">Preço máximo</label>
                <input type="number" name="preco_max" id="preco_max" min="0" step="0.01" placeholder="Sem limite" value="<?= htmlspecialchars($precoMax, ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <div class="filter-field filter-order">
                <label for="ordem">Ordenar por</label>
                <select name="ordem" id="ordem">
                  <option value="">Mais recentes</option>
                  <option value="menor_preco" <?= $ordem === 'menor_preco' ? 'selected' : '' ?>>Menor preço</option>
                  <option value="maior_preco" <?= $ordem === 'maior_preco' ? 'selected' : '' ?>>Maior preço</option>
                </select>
              </div>
            </div>

            <div class="filter-dialog-footer">
              <a href="index.php#produtos" class="filter-reset">Limpar filtros</a>
              <button type="submit" class="filter-button">Aplicar filtros</button>
            </div>
          </div>
        </div>
      </form>

      <?php if ($erroCarregamento !== ''): ?>
        <div class="product-error" role="alert"><?= htmlspecialchars($erroCarregamento, ENT_QUOTES, 'UTF-8') ?></div>
      <?php elseif ($produtos): ?>
        <p class="admin-product-count"><?= count($produtos) ?> <?= count($produtos) === 1 ? 'produto encontrado' : 'produtos encontrados' ?></p>
        <div class="admin-product-grid" aria-label="Catálogo de produtos">
          <?php foreach ($produtos as $produto): ?>
            <?php
            $idProduto = (int) $produto['id_produto'];
            $nomeProduto = (string) $produto['nome_produto'];
            $caminhoImagem = (string) ($produto['caminho_imagem'] ?? '');
            ?>
            <a class="admin-product-card" href="editar_produto.php?id=<?= $idProduto ?>" aria-label="Editar <?= htmlspecialchars($nomeProduto, ENT_QUOTES, 'UTF-8') ?>">
              <div class="admin-product-card__image">
                <?php if ($caminhoImagem !== ''): ?>
                  <img src="../produtos/uploads/<?= htmlspecialchars($caminhoImagem, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($nomeProduto, ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                <?php else: ?>
                  <span>Imagem indisponível</span>
                <?php endif; ?>
                <span class="admin-product-card__status <?= !empty($produto['ativo']) ? 'is-active' : 'is-inactive' ?>">
                  <?= !empty($produto['ativo']) ? 'Ativo' : 'Inativo' ?>
                </span>
              </div>
              <div class="admin-product-card__info">
                <h2 class="admin-product-card__name"><?= htmlspecialchars($nomeProduto, ENT_QUOTES, 'UTF-8') ?></h2>
                <span class="admin-product-card__category"><?= htmlspecialchars((string) ($produto['nome_categoria'] ?? 'Sem categoria'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="admin-product-card__price">R$ <?= number_format((float) $produto['preco'], 2, ',', '.') ?></span>
                <span class="admin-product-card__action">Editar produto <span aria-hidden="true">&rarr;</span></span>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="empty-state">Nenhum produto encontrado com esses filtros. <a href="index.php#produtos">Limpar filtros &rarr;</a></div>
      <?php endif; ?>
    </section>
  </main>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const painelFiltros = document.getElementById('painelFiltros');
      const abrirFiltros = document.getElementById('abrirFiltros');
      const fecharFiltros = document.getElementById('fecharFiltros');

      if (!painelFiltros || !abrirFiltros || !fecharFiltros) {
        return;
      }

      function fecharPainel() {
        painelFiltros.hidden = true;
        document.body.classList.remove('no-scroll');
        abrirFiltros.focus();
      }

      abrirFiltros.addEventListener('click', function() {
        painelFiltros.hidden = false;
        document.body.classList.add('no-scroll');
        fecharFiltros.focus();
      });
      fecharFiltros.addEventListener('click', fecharPainel);
      painelFiltros.addEventListener('click', function(evento) {
        if (evento.target === painelFiltros) {
          fecharPainel();
        }
      });
      document.addEventListener('keydown', function(evento) {
        if (evento.key === 'Escape' && !painelFiltros.hidden) {
          fecharPainel();
        }
      });
    });
  </script>
</body>
</html>
