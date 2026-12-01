
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include("../geral/conexao.php");
// Adicionar ou remover produto dos salvos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_salvar'])) {
    header('Content-Type: application/json; charset=utf-8');

    if (!isset($_SESSION['id_usuario'])) {
        echo json_encode([
            'sucesso' => false,
            'login' => false
        ]);
        exit;
    }

    $id_usuario = (int) $_SESSION['id_usuario'];
    $id_produto = (int) ($_POST['id_produto'] ?? 0);

    if ($id_produto <= 0) {
        echo json_encode(['sucesso' => false]);
        exit;
    }

    $sqlVerificar = "SELECT id_produto_salvo
                     FROM tb_produto_salvo
                     WHERE id_usuario = ? AND id_produto = ?";

    $stmtVerificar = mysqli_prepare($con, $sqlVerificar);
    mysqli_stmt_bind_param($stmtVerificar, "ii", $id_usuario, $id_produto);
    mysqli_stmt_execute($stmtVerificar);

    $resultadoSalvo = mysqli_stmt_get_result($stmtVerificar);
    $produtoSalvo = mysqli_fetch_assoc($resultadoSalvo);

    mysqli_stmt_close($stmtVerificar);

    if ($produtoSalvo) {
        $sqlExcluir = "DELETE FROM tb_produto_salvo
                       WHERE id_usuario = ? AND id_produto = ?";

        $stmtExcluir = mysqli_prepare($con, $sqlExcluir);
        mysqli_stmt_bind_param($stmtExcluir, "ii", $id_usuario, $id_produto);
        $sucesso = mysqli_stmt_execute($stmtExcluir);
        mysqli_stmt_close($stmtExcluir);

        echo json_encode([
            'sucesso' => $sucesso,
            'salvo' => false
        ]);
    } else {
        $sqlInserir = "INSERT INTO tb_produto_salvo (id_usuario, id_produto)
                       VALUES (?, ?)";

        $stmtInserir = mysqli_prepare($con, $sqlInserir);
        mysqli_stmt_bind_param($stmtInserir, "ii", $id_usuario, $id_produto);
        $sucesso = mysqli_stmt_execute($stmtInserir);
        mysqli_stmt_close($stmtInserir);

        echo json_encode([
            'sucesso' => $sucesso,
            'salvo' => true
        ]);
    }

    exit;
}

// Produtos salvos pelo usuário
$produtosSalvos = [];

if (isset($_SESSION['id_usuario'])) {
    $id_usuario = (int) $_SESSION['id_usuario'];

    $sqlSalvos = "SELECT id_produto
                  FROM tb_produto_salvo
                  WHERE id_usuario = ?";

    $stmtSalvos = mysqli_prepare($con, $sqlSalvos);
    mysqli_stmt_bind_param($stmtSalvos, "i", $id_usuario);
    mysqli_stmt_execute($stmtSalvos);

    $resultadoSalvos = mysqli_stmt_get_result($stmtSalvos);

    while ($salvo = mysqli_fetch_assoc($resultadoSalvos)) {
        $produtosSalvos[] = (int) $salvo['id_produto'];
    }

    mysqli_stmt_close($stmtSalvos);
}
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
            ct.nome_categoria,
            (
                SELECT SUM(vp3.estoque)
                FROM tb_variacao_produto vp3
                WHERE vp3.id_produto = p.id_produto
            ) AS metragem_disponivel,
            (
                SELECT ip.caminho_imagem
                FROM tb_variacao_produto vp2
                INNER JOIN tb_imagem_produto ip
                    ON ip.id_variacao = vp2.id_variacao
                WHERE vp2.id_produto = p.id_produto
                  AND vp2.estoque > 0
                  AND (? = '' OR vp2.cor = ?)
                ORDER BY vp2.id_variacao
                LIMIT 1
            ) AS caminho_imagem

        FROM tb_produto p

        INNER JOIN tb_categoria ct
            ON ct.id_categoria = p.id_categoria

        WHERE p.id_categoria = 13
          AND p.ativo = 1";

$tipos = 'ss';
$parametros = [$cor, $cor];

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
    $sql .= " AND EXISTS (
                SELECT 1
                FROM tb_variacao_produto vp
                WHERE vp.id_produto = p.id_produto
                  AND vp.estoque >= ?";

    $tipos .= 'd';
    $parametros[] = (float)$metragem_min;

    if ($cor !== '') {
        $sql .= " AND vp.cor = ?";
        $tipos .= 's';
        $parametros[] = $cor;
    }

    $sql .= ")";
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
    <?php while ($produto = mysqli_fetch_assoc($resultado)): ?>
        <?php
            $idProduto = (int) $produto['id_produto'];
            $estaSalvo = in_array($idProduto, $produtosSalvos);

            $linkProduto = "tela_produto.php?id_produto=" . $idProduto .
                           "&voltar=" . urlencode($_SERVER['REQUEST_URI']);
        ?>

        <article class="product-card-container">
            <div class="product-card reveal">

                <div class="product-card__image-wrapper">
                    <a
                        href="<?= htmlspecialchars($linkProduto, ENT_QUOTES, 'UTF-8') ?>"
                        class="product-card-link-overlay"
                        aria-label="Ver <?= htmlspecialchars($produto['nome_produto'], ENT_QUOTES, 'UTF-8') ?>"
                    ></a>

                    <?php if (!empty($produto['caminho_imagem'])): ?>
                        <img
                            src="../produtos/uploads/<?= htmlspecialchars($produto['caminho_imagem'], ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($produto['nome_produto'], ENT_QUOTES, 'UTF-8') ?>"
                            class="product-card__image"
                            loading="lazy"
                        >
                    <?php else: ?>
                        <div
                            class="product-card__image"
                            role="img"
                            aria-label="Imagem indisponível"
                        ></div>
                    <?php endif; ?>

                    <?php if (in_array(strtolower(trim($produto['selo'] ?? '')), ['novo', 'exclusivo'])): ?>
                        <span class="product-card__badge">
                            <?= htmlspecialchars($produto['selo'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    <?php endif; ?>

                    <button
                        type="button"
                        class="salvar-produto"
                        data-id="<?= $idProduto ?>"
                        data-salvo="<?= $estaSalvo ? '1' : '0' ?>"
                        aria-label="<?= $estaSalvo ? 'Remover dos salvos' : 'Salvar produto' ?>"
                    >
                        <img
                            src="<?= $estaSalvo ? '../imagens_design/img_salvo.png' : '../imagens_design/img_nsalvo.png' ?>"
                            alt="<?= $estaSalvo ? 'Produto salvo' : 'Salvar produto' ?>"
                        >
                    </button>
                </div>

                <a
                    href="<?= htmlspecialchars($linkProduto, ENT_QUOTES, 'UTF-8') ?>"
                    class="product-card__info"
                >
                    <h2 class="product-card__name">
                        <?= htmlspecialchars($produto['nome_produto'], ENT_QUOTES, 'UTF-8') ?>
                    </h2>

                    <p class="product-card__category">
                        <?= number_format((float) $produto['metragem_disponivel'], 2, ',', '.') ?> metros disponíveis
                    </p>

                    <p class="product-card__price">
                        R$ <?= number_format((float) $produto['preco'], 2, ',', '.') ?> /m
                    </p>
                </a>

            </div>
        </article>
    <?php endwhile; ?>
</div>

<?php if (mysqli_num_rows($resultado) === 0): ?>
    <p class="empty-state">Nenhum tecido disponível no momento.</p>
<?php endif; ?>
        </section>
    </main>
    <script>
document.addEventListener('DOMContentLoaded', function () {
    const botoesSalvar = document.querySelectorAll('.salvar-produto');

    botoesSalvar.forEach(function (botao) {
        botao.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();

            const idProduto = botao.dataset.id;
            const imagem = botao.querySelector('img');

            const dados = new FormData();
            dados.append('acao_salvar', '1');
            dados.append('id_produto', idProduto);

            fetch(window.location.href, {
                method: 'POST',
                body: dados
            })
            .then(response => response.json())
            .then(data => {
                if (data.login === false) {
                    window.location.href = '../auth/Cadastro_mega_store.php?modo=login';
                    return;
                }

                if (!data.sucesso) {
                    alert('Não foi possível atualizar os produtos salvos.');
                    return;
                }

                botao.dataset.salvo = data.salvo ? '1' : '0';

                imagem.src = data.salvo
                    ? '../imagens_design/img_salvo.png'
                    : '../imagens_design/img_nsalvo.png';

                imagem.alt = data.salvo
                    ? 'Produto salvo'
                    : 'Salvar produto';

                botao.setAttribute(
                    'aria-label',
                    data.salvo ? 'Remover dos salvos' : 'Salvar produto'
                );
            })
            .catch(() => {
                alert('Ocorreu um erro ao atualizar os produtos salvos.');
            });
        });
    });
});
</script>
    <?php include __DIR__ . '/../geral/footer.php'; ?>
</body>
</html>
