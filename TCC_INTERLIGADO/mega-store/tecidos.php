
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include("../geral/conexao.php");

// Valores dos filtros
$busca = trim($_GET['busca'] ?? '');
$cor = trim($_GET['cor'] ?? '');
$metragem_min = $_GET['metragem_min'] ?? '';
$preco_min = $_GET['preco_min'] ?? '';
$preco_max = $_GET['preco_max'] ?? '';
$ordem = $_GET['ordem'] ?? '';
$selo = trim($_GET['selo'] ?? '');

// Consulta das cores disponíveis
$sqlCores = "SELECT DISTINCT vp.cor
             FROM tb_variacao_produto vp
             INNER JOIN tb_produto p ON p.id_produto = vp.id_produto
             WHERE p.id_categoria = 13
               AND p.ativo = 1
               AND vp.cor IS NOT NULL
               AND vp.cor <> ''
             ORDER BY vp.cor";

$cores = mysqli_query($con, $sqlCores);
$coresLista = mysqli_fetch_all($cores, MYSQLI_ASSOC);

// Consulta dos selos disponíveis
$sqlSelos = "SELECT DISTINCT p.selo
             FROM tb_produto p
             WHERE p.id_categoria = 13
               AND p.ativo = 1
               AND p.selo IS NOT NULL
               AND p.selo <> ''
             ORDER BY p.selo";

$selos = mysqli_query($con, $sqlSelos);
$selosLista = mysqli_fetch_all($selos, MYSQLI_ASSOC);

// Consulta principal
$sql = "SELECT
            p.*,
            (
                SELECT vp3.estoque
                FROM tb_variacao_produto vp3
                WHERE vp3.id_produto = p.id_produto
                ORDER BY vp3.id_variacao
                LIMIT 1
            ) AS metragem_disponivel,
            (
                SELECT ip.caminho_imagem
                FROM tb_variacao_produto vp2
                LEFT JOIN tb_imagem_produto ip
                    ON ip.id_variacao = vp2.id_variacao
                WHERE vp2.id_produto = p.id_produto
                ORDER BY vp2.id_variacao
                LIMIT 1
            ) AS caminho_imagem
        FROM tb_produto p
        WHERE p.id_categoria = 13
          AND p.ativo = 1";

$tipos = '';
$parametros = [];

// Busca pelo nome
if ($busca !== '') {
    $sql .= " AND p.nome_produto LIKE ?";
    $tipos .= 's';
    $parametros[] = "%$busca%";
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
    $tipos .= 's';
    $parametros[] = $cor;
}

// Filtro por metragem mínima
if ($metragem_min !== '' && is_numeric($metragem_min) && $metragem_min >= 0) {
    $sql .= " AND (
                SELECT vp.estoque
                FROM tb_variacao_produto vp
                WHERE vp.id_produto = p.id_produto
                ORDER BY vp.id_variacao
                LIMIT 1
              ) >= ?";
    $tipos .= 'd';
    $parametros[] = (float)$metragem_min;
}

// Filtro por selo
if ($selo !== '') {
    $sql .= " AND p.selo = ?";
    $tipos .= 's';
    $parametros[] = $selo;
}

// Preço mínimo
if ($preco_min !== '' && is_numeric($preco_min)) {
    $sql .= " AND p.preco >= ?";
    $tipos .= 'd';
    $parametros[] = (float)$preco_min;
}

// Preço máximo
if ($preco_max !== '' && is_numeric($preco_max)) {
    $sql .= " AND p.preco <= ?";
    $tipos .= 'd';
    $parametros[] = (float)$preco_max;
}

// Ordenação
if ($ordem === 'menor_preco') {
    $sql .= " ORDER BY p.preco ASC";
} elseif ($ordem === 'maior_preco') {
    $sql .= " ORDER BY p.preco DESC";
} else {
    $sql .= " ORDER BY p.id_produto DESC";
}

$stmt = mysqli_prepare($con, $sql);

if (!empty($parametros)) {
    $bind = [$stmt, $tipos];

    foreach ($parametros as $i => $valor) {
        $bind[] = &$parametros[$i];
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
    <meta name="description" content="Conheça a seleção de tecidos da Mega Store.">
    <link rel="icon" href="../imagens_design/megastore_icon.png"> 
    <title>Tecidos | Mega Store</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="../geral/css/cabecalho.css">

<script>
document.addEventListener('DOMContentLoaded', function() {

    const painelFiltros = document.getElementById('painelFiltros');
    const abrirFiltros = document.getElementById('abrirFiltros');
    const fecharFiltros = document.getElementById('fecharFiltros');

    if (painelFiltros && abrirFiltros && fecharFiltros) {

        function abrirPainel() {
            painelFiltros.hidden = false;
            document.body.classList.add('no-scroll');
        }

        function fecharPainel() {
            painelFiltros.hidden = true;
            document.body.classList.remove('no-scroll');
        }

        abrirFiltros.addEventListener('click', abrirPainel);
        fecharFiltros.addEventListener('click', fecharPainel);

        painelFiltros.addEventListener('click', function(e) {
            if (e.target === painelFiltros) {
                fecharPainel();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !painelFiltros.hidden) {
                fecharPainel();
            }
        });
    }
});
</script>
    <link rel="stylesheet" href="../geral/css/footer.css">

</head>
<body>
    <?php include __DIR__ . '/../geral/head_col.php'; ?>
    <main>
        <section class="hero">
            <img
                src="https://images.unsplash.com/photo-1558618666-fcd25c85cd64?auto=format&amp;fit=crop&amp;w=2100&amp;q=85"
                alt="Textura de tecido em detalhe"
            >
            <div class="hero-copy">
                <span class="eyebrow">Mega Store · Matéria e textura</span>
                <h1>O começo<br>de cada criação</h1>
                <p>Texturas escolhidas para dar forma a novas ideias.</p>
                <a class="button" href="#produtos">Explorar tecidos</a>
            </div>
        </section>

        <section class="container" id="produtos">
            <div class="catalog-intro">
                <span class="eyebrow">A seleção</span>
                <h1>Tecidos</h1>
                <p>Materiais, cores e texturas para inspirar cada projeto.</p>
            </div>
           
<form method="GET" action="#produtos" class="filter-row">

    <div class="filter-search">
        <input
            type="text"
            name="busca"
            placeholder="Buscar tecido..."
            value="<?= htmlspecialchars($busca) ?>"
        >
    </div>

    <button type="submit" class="filter-button">
        Pesquisar
    </button>

    <button
        type="button"
        class="filter-button filter-open"
        id="abrirFiltros"
    >
        + Adicionar filtros
    </button>

    <a
        href="tecidos.php#produtos"
        class="filter-clear"
        title="Limpar pesquisa atual"
        aria-label="Limpar pesquisa atual"
    >
        &times;
    </a>

    <div class="filter-overlay" id="painelFiltros" hidden>

        <div class="filter-dialog">

            <div class="filter-dialog-header">
                <div>
                    <span class="eyebrow">Personalize sua busca</span>
                    <h2>Filtros</h2>
                </div>

                <button
                    type="button"
                    class="filter-close"
                    id="fecharFiltros"
                    aria-label="Fechar filtros"
                >
                    &times;
                </button>
            </div>

            <div class="filter-fields">

                <div class="filter-field">
                    <label for="cor">Cor</label>

                    <select name="cor" id="cor">
                        <option value="">Todas as cores</option>

                        <?php foreach ($coresLista as $c) { ?>
                            <option
                                value="<?= htmlspecialchars($c['cor']) ?>"
                                <?= $cor === $c['cor'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($c['cor']) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="metragem_min">Metragem mínima disponível</label>

                    <input
                        type="number"
                        name="metragem_min"
                        id="metragem_min"
                        placeholder="Ex.: 5 metros"
                        min="0"
                        step="0.01"
                        value="<?= htmlspecialchars($metragem_min) ?>"
                    >
                </div>

                <div class="filter-field">
                    <label for="selo">Selo</label>

                    <select name="selo" id="selo">
                        <option value="">Todos os selos</option>

                        <?php foreach ($selosLista as $sl) { ?>
                            <option
                                value="<?= htmlspecialchars($sl['selo']) ?>"
                                <?= $selo === $sl['selo'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($sl['selo']) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="preco_min">Preço mínimo</label>

                    <input
                        type="number"
                        name="preco_min"
                        id="preco_min"
                        placeholder="R$ 0,00"
                        min="0"
                        step="0.01"
                        value="<?= htmlspecialchars($preco_min) ?>"
                    >
                </div>

                <div class="filter-field">
                    <label for="preco_max">Preço máximo</label>

                    <input
                        type="number"
                        name="preco_max"
                        id="preco_max"
                        placeholder="Sem limite"
                        min="0"
                        step="0.01"
                        value="<?= htmlspecialchars($preco_max) ?>"
                    >
                </div>

                <div class="filter-field filter-order">
                    <label for="ordem">Ordenar por</label>

                    <select name="ordem" id="ordem">
                        <option value="">Mais recentes</option>

                        <option value="menor_preco" <?= $ordem === 'menor_preco' ? 'selected' : '' ?>>
                            Menor preço
                        </option>

                        <option value="maior_preco" <?= $ordem === 'maior_preco' ? 'selected' : '' ?>>
                            Maior preço
                        </option>
                    </select>
                </div>

            </div>

            <div class="filter-dialog-footer">

                <a href="tecidos.php#produtos" class="filter-reset">
                    Limpar filtros
                </a>

                <button type="submit" class="filter-button">
                    Aplicar filtros
                </button>

            </div>

        </div>
    </div>

</form>

            <div class="products__grid">
    <?php
    while ($produto = mysqli_fetch_assoc($resultado)) {
        echo "
        <form method='GET' action='tela_produto.php'>
            <input type='hidden' name='id_produto' value='".(int)$produto['id_produto']."'>
            <input type='hidden' name='voltar' value='".htmlspecialchars($_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8')."'>

            <button type='submit' class='button-produto' style='background:none; border:none; padding:0; cursor:pointer; width:100%; text-align:left;'>

                <article class='product-card reveal'>

                    <div class='product-card__image-wrapper'>";

                        if (!empty($produto['caminho_imagem'])) {
                            echo "
                            <img
                                src='../produtos/uploads/".htmlspecialchars($produto['caminho_imagem'], ENT_QUOTES, 'UTF-8')."'
                                alt='".htmlspecialchars($produto['nome_produto'], ENT_QUOTES, 'UTF-8')."'
                                class='product-card__image'
                                loading='lazy'
                            >";
                        } else {
                            echo "
                            <div class='product-card__image' role='img' aria-label='Imagem indisponível'></div>";
                        }

                        if (in_array(strtolower(trim($produto['selo'] ?? '')), ['novo', 'exclusivo'])) {
                            echo "
                            <span class='product-card__badge'>
                                ".htmlspecialchars($produto['selo'], ENT_QUOTES, 'UTF-8')."
                            </span>";
                        }

                    echo "
                    </div>

                    <div class='product-card__info'>

                        <h2 class='product-card__name'>
                            ".htmlspecialchars($produto['nome_produto'], ENT_QUOTES, 'UTF-8')."
                        </h2>

                        <p class='product-card__category'>
                            ".number_format((float)$produto['metragem_disponivel'], 2, ',', '.')." metros disponíveis
                        </p>

                        <p class='product-card__price'>
                            R$ ".number_format((float)$produto['preco'], 2, ',', '.')." /m
                        </p>

                    </div>

                </article>

            </button>
        </form>
        ";
    }
    ?>
</div>

<?php if (mysqli_num_rows($resultado) === 0): ?>
    <p class="empty-state">Nenhum tecido disponível no momento.</p>
<?php endif; ?>
        </section>
    </main>
    <?php include __DIR__ . '/../geral/footer.php'; ?>
</body>
</html>
