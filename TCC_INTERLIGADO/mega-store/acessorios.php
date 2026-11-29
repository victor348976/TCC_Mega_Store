
<?php
include("../geral/conexao.php");

// Valores dos filtros
$busca = trim($_GET['busca'] ?? '');
$cor = trim($_GET['cor'] ?? '');
$tamanho = trim($_GET['tamanho'] ?? '');
$preco_min = $_GET['preco_min'] ?? '';
$preco_max = $_GET['preco_max'] ?? '';
$ordem = $_GET['ordem'] ?? '';
$genero = trim($_GET['genero'] ?? '');
$selo = trim($_GET['selo'] ?? '');

// Consulta dos gêneros disponíveis
$sqlGeneros = "SELECT DISTINCT gen.id_genero, gen.nome_genero
                FROM tb_genero gen
                INNER JOIN tb_produto p ON p.id_genero = gen.id_genero
                WHERE p.id_categoria = 1
                  AND p.ativo = 1
                ORDER BY gen.nome_genero";

$resultGeneros = mysqli_query($con, $sqlGeneros);
$generosLista = [];

while ($g = mysqli_fetch_assoc($resultGeneros)) {
    $generosLista[] = $g;
}

// Consulta das cores disponíveis
$sqlCores = "SELECT DISTINCT vp.cor
              FROM tb_variacao_produto vp
              INNER JOIN tb_produto p ON p.id_produto = vp.id_produto
              WHERE p.id_categoria = 1
                AND p.ativo = 1
                AND vp.estoque > 0
              ORDER BY vp.cor";

$resultCores = mysqli_query($con, $sqlCores);
$coresLista = [];

while ($c = mysqli_fetch_assoc($resultCores)) {
    $coresLista[] = $c['cor'];
}

// Consulta dos tamanhos disponíveis
$sqlTamanhos = "SELECT DISTINCT vp.tamanho
                 FROM tb_variacao_produto vp
                 INNER JOIN tb_produto p ON p.id_produto = vp.id_produto
                 WHERE p.id_categoria = 1
                   AND p.ativo = 1
                   AND vp.estoque > 0
                 ORDER BY vp.tamanho";

$resultTamanhos = mysqli_query($con, $sqlTamanhos);
$tamanhosLista = [];

while ($t = mysqli_fetch_assoc($resultTamanhos)) {
    $tamanhosLista[] = $t['tamanho'];
}

// Consulta dos selos disponíveis
$sqlSelos = "SELECT DISTINCT p.selo
              FROM tb_produto p
              WHERE p.id_categoria = 1
                AND p.ativo = 1
                AND p.selo IS NOT NULL
                AND p.selo != ''
              ORDER BY p.selo";

$resultSelos = mysqli_query($con, $sqlSelos);
$selosLista = [];

while ($s = mysqli_fetch_assoc($resultSelos)) {
    $selosLista[] = $s['selo'];
}

// Consulta principal
$sql = "SELECT p.*, ct.nome_categoria, gen.nome_genero,
               (SELECT ip.caminho_imagem
                FROM tb_imagem_produto ip
                INNER JOIN tb_variacao_produto vp2 ON vp2.id_variacao = ip.id_variacao
                WHERE vp2.id_produto = p.id_produto
                ORDER BY vp2.id_variacao
                LIMIT 1) AS caminho_imagem
        FROM tb_produto p
        INNER JOIN tb_categoria ct ON ct.id_categoria = p.id_categoria
        INNER JOIN tb_genero gen ON gen.id_genero = p.id_genero
        WHERE p.id_categoria = 1
          AND p.ativo = 1";

$parametros = [];
$tipos = "";

// Busca por nome
if ($busca !== '') {
    $sql .= " AND p.nome_produto LIKE ?";
    $parametros[] = "%" . $busca . "%";
    $tipos .= "s";
}

// Filtro por gênero
if ($genero !== '') {
    $sql .= " AND gen.nome_genero = ?";
    $parametros[] = $genero;
    $tipos .= "s";
}

// Filtro por cor
if ($cor !== '') {
    $sql .= " AND EXISTS (
                SELECT 1
                FROM tb_variacao_produto vp
                WHERE vp.id_produto = p.id_produto
                  AND vp.cor = ?
                  AND vp.estoque > 0
              )";
    $parametros[] = $cor;
    $tipos .= "s";
}

// Filtro por tamanho
if ($tamanho !== '') {
    $sql .= " AND EXISTS (
                SELECT 1
                FROM tb_variacao_produto vp
                WHERE vp.id_produto = p.id_produto
                  AND vp.tamanho = ?
                  AND vp.estoque > 0
              )";
    $parametros[] = $tamanho;
    $tipos .= "s";
}

// Filtro por selo
if ($selo !== '') {
    $sql .= " AND p.selo = ?";
    $parametros[] = $selo;
    $tipos .= "s";
}

// Filtro por preço mínimo
if ($preco_min !== '') {
    $sql .= " AND p.preco >= ?";
    $parametros[] = (float)$preco_min;
    $tipos .= "d";
}

// Filtro por preço máximo
if ($preco_max !== '') {
    $sql .= " AND p.preco <= ?";
    $parametros[] = (float)$preco_max;
    $tipos .= "d";
}

// Ordenação
if ($ordem === 'menor') {
    $sql .= " ORDER BY p.preco ASC";
} elseif ($ordem === 'maior') {
    $sql .= " ORDER BY p.preco DESC";
} else {
    $sql .= " ORDER BY p.id_produto DESC";
}

// Executar consulta
$stmt = mysqli_prepare($con, $sql);

if (!empty($parametros)) {
    $bind = [$stmt, $tipos];

    foreach ($parametros as $key => $value) {
        $bind[] = &$parametros[$key];
    }

    call_user_func_array('mysqli_stmt_bind_param', $bind);
}

mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Acessórios contemporâneos Mega Store: bolsas, relógios, óculos e detalhes escolhidos.">
    <title>Acessórios | Mega Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@200;300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="../geral/css/cabecalho.css">

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const overlay = document.querySelector('.filter-overlay');
            const openBtn = document.querySelector('.filter-open');
            const closeBtn = document.querySelector('.filter-close');
            const body = document.body;

            if (!overlay || !openBtn || !closeBtn) return;

            function abrirFiltros() {
                overlay.hidden = false;
                body.classList.add('no-scroll');
            }

            function fecharFiltros() {
                overlay.hidden = true;
                body.classList.remove('no-scroll');
            }

            openBtn.addEventListener('click', abrirFiltros);
            closeBtn.addEventListener('click', fecharFiltros);

            overlay.addEventListener('click', function (e) {
                if (e.target === overlay) fecharFiltros();
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !overlay.hidden) fecharFiltros();
            });
        });
    </script>

    <script defer src="js/produtos.js"></script>
    <script defer src="js/script.js"></script>
</head>

<body data-page="acessorios">
    <?php include __DIR__ . '/../geral/head_col.php'; ?>

    <main>
        <section class="hero">
            <img src="https://images.unsplash.com/photo-1590739225287-bd31519780c3?auto=format&fit=crop&w=2100&q=90" alt="Seleção editorial de acessórios contemporâneos">

            <div class="hero-copy">
                <span class="eyebrow">Mega Store · Os detalhes</span>
                <h1>O toque<br>final</h1>
                <p>Peças discretas, formas marcantes e detalhes que tornam cada look único.</p>
                <a class="button" href="#produtos">Explorar acessórios</a>
            </div>
        </section>

        <section class="container" id="produtos">
            <div class="catalog-intro">
                <span class="eyebrow">A coleção</span>
                <h1>Acessórios</h1>
                <p>Complementos escolhidos com intenção para dar expressão aos seus momentos cotidianos.</p>

                <div class="category-chips">
                    <a href="#category-products">Bolsas</a>
                    <a href="#category-products">Óculos</a>
                    <a href="#category-products">Relógios</a>
                    <a href="#category-products">Detalhes</a>
                </div>
            </div>

            <div class="filter-row">
                <form method="GET" class="filter-search">
                    <input type="text" name="busca" placeholder="Pesquisar acessórios..." value="<?= htmlspecialchars($busca) ?>">
                    <button type="submit" class="filter-button">Pesquisar</button>
                </form>

                <button type="button" class="filter-button filter-open">+ Adicionar filtros</button>

                <a href="acessorios.php" class="filter-reset">Limpar filtros</a>
            </div>

            <!-- Painel flutuante de filtros -->
            <div class="filter-overlay" hidden>
                <div class="filter-dialog">
                    <div class="filter-dialog-header">
                        <div>
                            <span class="eyebrow">Refine sua seleção</span>
                            <h2>Filtros</h2>
                        </div>
                        <button type="button" class="filter-close">&times;</button>
                    </div>

                    <form method="GET">
                        <input type="hidden" name="busca" value="<?= htmlspecialchars($busca) ?>">

                        <div class="filter-fields">
                            <div class="filter-field">
                                <label for="genero">Gênero</label>
                                <select name="genero" id="genero">
                                    <option value="">Todos</option>
                                    <?php foreach ($generosLista as $g): ?>
                                        <option value="<?= htmlspecialchars($g['nome_genero']) ?>" <?= $genero === $g['nome_genero'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($g['nome_genero']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="filter-field">
                                <label for="cor">Cor</label>
                                <select name="cor" id="cor">
                                    <option value="">Todas</option>
                                    <?php foreach ($coresLista as $c): ?>
                                        <option value="<?= htmlspecialchars($c) ?>" <?= $cor === $c ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($c) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="filter-field">
                                <label for="tamanho">Tamanho</label>
                                <select name="tamanho" id="tamanho">
                                    <option value="">Todos</option>
                                    <?php foreach ($tamanhosLista as $t): ?>
                                        <option value="<?= htmlspecialchars($t) ?>" <?= $tamanho === $t ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($t) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="filter-field">
                                <label for="selo">Selo</label>
                                <select name="selo" id="selo">
                                    <option value="">Todos</option>
                                    <?php foreach ($selosLista as $s): ?>
                                        <option value="<?= htmlspecialchars($s) ?>" <?= $selo === $s ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($s) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="filter-field">
                                <label for="preco_min">Preço mínimo</label>
                                <input type="number" step="0.01" name="preco_min" id="preco_min" placeholder="R$ 0,00" value="<?= htmlspecialchars($preco_min) ?>">
                            </div>

                            <div class="filter-field">
                                <label for="preco_max">Preço máximo</label>
                                <input type="number" step="0.01" name="preco_max" id="preco_max" placeholder="R$ 0,00" value="<?= htmlspecialchars($preco_max) ?>">
                            </div>

                            <div class="filter-field">
                                <label for="ordem">Ordenar por</label>
                                <select name="ordem" id="ordem">
                                    <option value="">Padrão</option>
                                    <option value="menor" <?= $ordem === 'menor' ? 'selected' : '' ?>>Menor preço</option>
                                    <option value="maior" <?= $ordem === 'maior' ? 'selected' : '' ?>>Maior preço</option>
                                </select>
                            </div>
                        </div>

                        <div class="filter-dialog-footer">
                            <a href="acessorios.php" class="filter-reset">Limpar filtros</a>
                            <button type="submit" class="filter-button">Aplicar filtros</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="filter-row">
                <span>Seleção de acessórios</span>
                <span id="product-count"><?= mysqli_num_rows($resultado) ?> produtos</span>
            </div>

            <div class="products__grid" id="category-products">
                <?php while ($x = mysqli_fetch_assoc($resultado)): ?>
                    <form method="GET" action="../mega-store/tela_produto.php">
                        <input type="hidden" name="id_produto" value="<?= (int)$x['id_produto'] ?>">

                        <button type="submit" class="button-produto" style="background:none;border:none;padding:0;cursor:pointer;">
                            <article class="product-card reveal">
                                <div class="product-card__image-wrapper">
                                    <img src="../produtos/uploads/<?= htmlspecialchars($x['caminho_imagem'] ?? '') ?>" alt="<?= htmlspecialchars($x['nome_produto']) ?>" class="product-card__image">
                                    <?php if (!empty($x['selo'])): ?>
                                        <span class="product-card__badge"><?= htmlspecialchars($x['selo']) ?></span>
                                    <?php endif; ?>
                                </div>

                                <div class="product-card__info">
                                    <h3 class="product-card__name"><?= htmlspecialchars($x['nome_produto']) ?></h3>
                                    <p class="product-card__category"><?= htmlspecialchars($x['nome_categoria']) ?></p>
                                    <p class="product-card__price">R$ <?= number_format((float)$x['preco'], 2, ',', '.') ?></p>
                                </div>
                            </article>
                        </button>
                    </form>
                <?php endwhile; ?>
            </div>
        </section>

        <section class="section">
            <div class="editorial">
                <img src="https://images.unsplash.com/photo-1529139574466-a303027c1d8b?auto=format&fit=crop&w=2000&q=85" alt="Detalhes de estilo em editorial contemporâneo" loading="lazy">

                <div class="editorial-copy">
                    <span class="eyebrow">Expressão & cuidado</span>
                    <h2>Menos, mas<br>com presença</h2>
                    <p>Acessórios pensados para completar a silhueta com equilíbrio, elegância e personalidade.</p>
                    <a href="index.php#destaques" class="text-link">Ver destaques →</a>
                </div>
            </div>
        </section>
    </main>

    <?php include('../geral/footer.php'); ?>
</body>
</html>
