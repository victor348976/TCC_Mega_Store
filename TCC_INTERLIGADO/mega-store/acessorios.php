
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
                INNER JOIN tb_variacao_produto vp2
                    ON vp2.id_variacao = ip.id_variacao
                WHERE vp2.id_produto = p.id_produto
                  AND vp2.estoque > 0
                  AND (? = '' OR vp2.cor = ?)
                  AND (? = '' OR vp2.tamanho = ?)
                ORDER BY vp2.id_variacao
                LIMIT 1) AS caminho_imagem

        FROM tb_produto p
        INNER JOIN tb_categoria ct ON ct.id_categoria = p.id_categoria
        INNER JOIN tb_genero gen ON gen.id_genero = p.id_genero
        WHERE p.id_categoria = 1
          AND p.ativo = 1";

$parametros = [$cor, $cor, $tamanho, $tamanho];
$tipos = "ssss";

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
// Filtros por cor e tamanho
if ($cor !== '' || $tamanho !== '') {
    $sql .= " AND EXISTS (
                SELECT 1
                FROM tb_variacao_produto vp
                WHERE vp.id_produto = p.id_produto
                  AND vp.estoque > 0";

    if ($cor !== '') {
        $sql .= " AND vp.cor = ?";
        $parametros[] = $cor;
        $tipos .= "s";
    }

    if ($tamanho !== '') {
        $sql .= " AND vp.tamanho = ?";
        $parametros[] = $tamanho;
        $tipos .= "s";
    }

    $sql .= ")";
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
    $sql .= " ORDER BY RAND()";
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
$totalProdutos = mysqli_num_rows($resultado);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Acessórios contemporâneos Mega Store: bolsas, relógios, óculos e detalhes escolhidos.">
    <link rel="icon" href="../imagens_design/megastore_icon.png" type="image/png">
    <title>Acessórios | Mega Store</title>
   <link rel="stylesheet" href="css/style.css" />
    <link rel="stylesheet" href="../geral/css/cabecalho.css" />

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
    <link rel="stylesheet" href="../geral/css/footer.css">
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
            </div>

            
<form method="GET" action="#produtos" class="filter-row">
    <div class="filter-search">
        <input
            type="text"
            name="busca"
            placeholder="Pesquisar acessórios..."
            value="<?= htmlspecialchars($busca) ?>"
        >
    </div>

    <button type="submit" class="filter-button">
        Pesquisar
    </button>

    <button type="button" class="filter-button filter-open">
        + Adicionar filtros
    </button>

    <a
        href="acessorios.php#produtos"
        class="filter-clear"
        title="Limpar pesquisa atual"
        aria-label="Limpar pesquisa atual"
    >
        &times;
    </a>

    <div class="filter-overlay" hidden>
        <div class="filter-dialog">
            <div class="filter-dialog-header">
                <div>
                    <span class="eyebrow">Refine sua seleção</span>
                    <h2>Filtros</h2>
                </div>

                <button type="button" class="filter-close">&times;</button>
            </div>

            <div class="filter-fields">

                <div class="filter-field">
                    <label for="genero">Gênero</label>
                    <select name="genero" id="genero">
                        <option value="">Todos</option>
                        <?php foreach ($generosLista as $g) { ?>
                            <option value="<?= htmlspecialchars($g['nome_genero']) ?>"
                                <?= $genero === $g['nome_genero'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($g['nome_genero']) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="cor">Cor</label>
                    <select name="cor" id="cor">
                        <option value="">Todas</option>
                        <?php foreach ($coresLista as $c) { ?>
                            <option value="<?= htmlspecialchars($c) ?>"
                                <?= $cor === $c ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="tamanho">Tamanho</label>
                    <select name="tamanho" id="tamanho">
                        <option value="">Todos</option>
                        <?php foreach ($tamanhosLista as $t) { ?>
                            <option value="<?= htmlspecialchars($t) ?>"
                                <?= $tamanho === $t ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="selo">Selo</label>
                    <select name="selo" id="selo">
                        <option value="">Todos</option>
                        <?php foreach ($selosLista as $s) { ?>
                            <option value="<?= htmlspecialchars($s) ?>"
                                <?= $selo === $s ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s) ?>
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
                        min="0"
                        step="0.01"
                        value="<?= htmlspecialchars($preco_min) ?>"
                        placeholder="R$ 0,00"
                    >
                </div>

                <div class="filter-field">
                    <label for="preco_max">Preço máximo</label>
                    <input
                        type="number"
                        name="preco_max"
                        id="preco_max"
                        min="0"
                        step="0.01"
                        value="<?= htmlspecialchars($preco_max) ?>"
                        placeholder="R$ 0,00"
                    >
                </div>

                <div class="filter-field">
                    <label for="ordem">Ordenar por</label>
                    <select name="ordem" id="ordem">
                        <option value="">Aleatório</option>
                        <option value="menor" <?= $ordem === 'menor' ? 'selected' : '' ?>>
                            Menor preço
                        </option>
                        <option value="maior" <?= $ordem === 'maior' ? 'selected' : '' ?>>
                            Maior preço
                        </option>
                    </select>
                </div>

            </div>

            <div class="filter-dialog-footer">
                <a href="acessorios.php#produtos" class="filter-reset">
                    Limpar filtros
                </a>

                <button type="submit" class="filter-button">
                    Aplicar filtros
                </button>
            </div>
        </div>
    </div>
</form>

            <div class="filter-row">
    <span>Seleção de acessórios</span>
    <span id="product-count"><?= $totalProdutos ?> produtos</span>
</div>
<?php if ($totalProdutos > 0) { ?>

    <div class="products__grid">

        <?php while ($x = mysqli_fetch_assoc($resultado)) {

            $idProduto = (int) $x['id_produto'];
            $estaSalvo = in_array($idProduto, $produtosSalvos);

            $linkProduto = "../mega-store/tela_produto.php?id_produto=" . $idProduto .
                           "&voltar=" . urlencode($_SERVER['REQUEST_URI']);
        ?>

            <article class="product-card-container">
                <div class="product-card reveal">

                    <div class="product-card__image-wrapper">

                        <a
                            href="<?php echo htmlspecialchars($linkProduto, ENT_QUOTES, 'UTF-8'); ?>"
                            class="product-card-link-overlay"
                            aria-label="Ver <?php echo htmlspecialchars($x['nome_produto'], ENT_QUOTES, 'UTF-8'); ?>"
                        ></a>

                        <img
                            src="../produtos/uploads/<?php echo htmlspecialchars($x['caminho_imagem'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                            alt="<?php echo htmlspecialchars($x['nome_produto'], ENT_QUOTES, 'UTF-8'); ?>"
                            class="product-card__image"
                        >

                        <?php if (in_array(strtolower(trim($x['selo'] ?? '')), ['novo', 'exclusivo'])) { ?>
                            <span class="product-card__badge">
                                <?php echo htmlspecialchars($x['selo'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        <?php } ?>

                        <button
                            type="button"
                            class="salvar-produto"
                            data-id="<?php echo $idProduto; ?>"
                            data-salvo="<?php echo $estaSalvo ? '1' : '0'; ?>"
                            aria-label="<?php echo $estaSalvo ? 'Remover dos salvos' : 'Salvar produto'; ?>"
                        >
                            <img
                                src="<?php echo $estaSalvo ? '../imagens_design/img_salvo.png' : '../imagens_design/img_nsalvo.png'; ?>"
                                alt=""
                            >
                        </button>

                    </div>

                    <a
                        href="<?php echo htmlspecialchars($linkProduto, ENT_QUOTES, 'UTF-8'); ?>"
                        class="product-card__info"
                    >
                        <h3 class="product-card__name">
                            <?php echo htmlspecialchars($x['nome_produto'], ENT_QUOTES, 'UTF-8'); ?>
                        </h3>

                        <p class="product-card__category">
                            <?php echo htmlspecialchars($x['nome_categoria'], ENT_QUOTES, 'UTF-8'); ?>
                        </p>

                        <p class="product-card__price">
                            R$ <?php echo number_format((float) $x['preco'], 2, ',', '.'); ?>
                        </p>
                    </a>

                </div>
            </article>

        <?php } ?>

    </div>

<?php } else { ?>

    <div class="nenhum-resultado">
        <span class="nenhum-resultado__eyebrow">Mega Store · Busca</span>

        <div class="nenhum-resultado__icone">
            <span>⌕</span>
        </div>

        <h2>Nenhum produto encontrado</h2>

        <p>
            Não encontramos acessórios com os filtros aplicados.
            Que tal ajustar sua busca e tentar novamente?
        </p>

        <a href="acessorios.php#produtos" class="nenhum-resultado__botao">
            Limpar filtros
        </a>
    </div>

<?php } ?>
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
    <?php include('../geral/footer.php'); ?>
</body>
</html>
