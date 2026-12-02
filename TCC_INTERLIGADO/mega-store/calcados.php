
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
$sqlGeneros = "SELECT DISTINCT gen.nome_genero
                FROM tb_genero gen
                INNER JOIN tb_produto p ON p.id_genero = gen.id_genero
                WHERE p.id_categoria = 5
                  AND p.ativo = 1
                ORDER BY gen.nome_genero";

$generos = mysqli_query($con, $sqlGeneros);
$generosLista = mysqli_fetch_all($generos, MYSQLI_ASSOC);

// Consulta das cores disponíveis
$sqlCores = "SELECT DISTINCT vp.cor
             FROM tb_variacao_produto vp
             INNER JOIN tb_produto p ON p.id_produto = vp.id_produto
             WHERE p.id_categoria = 5
               AND p.ativo = 1
               AND vp.cor IS NOT NULL
               AND vp.cor <> ''
             ORDER BY vp.cor";

$cores = mysqli_query($con, $sqlCores);
$coresLista = mysqli_fetch_all($cores, MYSQLI_ASSOC);

// Consulta dos tamanhos disponíveis
$sqlTamanhos = "SELECT DISTINCT vp.tamanho
                FROM tb_variacao_produto vp
                INNER JOIN tb_produto p ON p.id_produto = vp.id_produto
                WHERE p.id_categoria = 5
                  AND p.ativo = 1
                  AND vp.tamanho IS NOT NULL
                  AND vp.tamanho <> ''
                ORDER BY vp.tamanho";

$tamanhos = mysqli_query($con, $sqlTamanhos);
$tamanhosLista = mysqli_fetch_all($tamanhos, MYSQLI_ASSOC);
$tamanhosNumericos = [];

foreach ($tamanhosLista as $t) {
    $valor = trim($t['tamanho']);

    if (is_numeric($valor)) {
        $tamanhosNumericos[] = $valor;
    }
}

usort($tamanhosNumericos, function ($a, $b) {
    return (float)$a <=> (float)$b;
});
// Consulta dos selos disponíveis
$sqlSelos = "SELECT DISTINCT p.selo
              FROM tb_produto p
              WHERE p.id_categoria = 5
                AND p.ativo = 1
                AND p.selo IS NOT NULL
                AND p.selo <> ''
              ORDER BY p.selo";

$selos = mysqli_query($con, $sqlSelos);
$selosLista = mysqli_fetch_all($selos, MYSQLI_ASSOC);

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
        WHERE p.id_categoria = 5
          AND p.ativo = 1";

$parametros = [$cor, $cor, $tamanho, $tamanho];
$tipos = "ssss";
// Busca pelo nome
if ($busca !== '') {
    $sql .= " AND p.nome_produto LIKE ?";
    $tipos .= 's';
    $parametros[] = "%$busca%";
}

// Filtro por gênero
if ($genero !== '') {
    $sql .= " AND gen.nome_genero = ?";
    $tipos .= 's';
    $parametros[] = $genero;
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
    $sql .= " ORDER BY RAND()";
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
$totalProdutos = mysqli_num_rows($resultado);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta
        name="description"
        content="Calçados contemporâneos para acompanhar todos os caminhos."
    />
    <link rel="icon" href="../imagens_design/megastore_icon.png">
    <title>Calçados | Mega Store</title>
    <!--<link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@200;300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
-->

    <link rel="stylesheet" href="css/style.css" />
    <link rel="stylesheet" href="../geral/css/cabecalho.css" />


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

<body data-page="calcados">

    <?php include __DIR__ . '/../geral/head_col.php'; ?>

    <main>

        <section class="hero">
            <img
                src="../imagens_design/calcado/photo-1543163521-1bf539c55dd2.png"
                alt="Calçados de design contemporâneo"
            />

            <div class="hero-copy">
                <span class="eyebrow">Mega Store · Passo a passo</span>
                <h1>O caminho<br />é seu</h1>
                <p>Formas essenciais, conforto pensado e acabamento para durar.</p>
                <a class="button" href="#produtos">Explorar calçados</a>
            </div>
        </section>

        <section class="container" id="produtos">

            <div class="catalog-intro">
                <span class="eyebrow">A coleção</span>
                <h1>Calçados</h1>
                <p>
                    Modelos versáteis para acompanhar seu dia, da primeira hora
                    até o último compromisso.
                </p>
            </div>

            <form method="GET" action="#produtos" class="filter-row">

                <div class="filter-search">
                    <input
                        type="text"
                        name="busca"
                        placeholder="Buscar produto..."
                        value="<?php echo htmlspecialchars($busca); ?>"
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
                    href="calcados.php#produtos"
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
                                <label for="genero">Gênero</label>

                                <select name="genero" id="genero">
                                    <option value="">Todos os gêneros</option>

                                    <?php foreach ($generosLista as $g) { ?>
                                        <option
                                            value="<?php echo htmlspecialchars($g['nome_genero']); ?>"
                                            <?php echo $genero === $g['nome_genero'] ? 'selected' : ''; ?>
                                        >
                                            <?php echo htmlspecialchars($g['nome_genero']); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>

                            <div class="filter-field">
                                <label for="cor">Cor</label>

                                <select name="cor" id="cor">
                                    <option value="">Todas as cores</option>

                                    <?php foreach ($coresLista as $c) { ?>
                                        <option
                                            value="<?php echo htmlspecialchars($c['cor']); ?>"
                                            <?php echo $cor === $c['cor'] ? 'selected' : ''; ?>
                                        >
                                            <?php echo htmlspecialchars($c['cor']); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>

                            <div class="filter-field">
                                <label for="tamanho">Tamanho</label>

                                <select name="tamanho" id="tamanho">
                                    <option value="">Todos os tamanhos</option>

                                    <?php foreach ($tamanhosLista as $t) { ?>
                                        <option
                                            value="<?php echo htmlspecialchars($t['tamanho']); ?>"
                                            <?php echo $tamanho === $t['tamanho'] ? 'selected' : ''; ?>
                                        >
                                            <?php echo htmlspecialchars($t['tamanho']); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>

                            <div class="filter-field">
                                <label for="selo">Selo</label>
                                    <select name="selo" id="selo">
                                    <option value="">Todos os selos</option>
                                    <?php foreach ($selosLista as $s): ?>
                                        <?php if (in_array(strtolower(trim($s['selo'] ?? '')), ['novo', 'exclusivo'])): ?>
                                            <option value="<?= htmlspecialchars($s['selo']) ?>" <?= $selo === $s['selo'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($s['selo']) ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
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
                                    value="<?php echo htmlspecialchars($preco_max); ?>"
                                >
                            </div>

                            <div class="filter-field filter-order">
                                <label for="ordem">Ordenar por</label>

                                <select name="ordem" id="ordem">
                                    <option value="">Mais recentes</option>

                                    <option value="menor_preco" <?php echo $ordem === 'menor_preco' ? 'selected' : ''; ?>>
                                        Menor preço
                                    </option>

                                    <option value="maior_preco" <?php echo $ordem === 'maior_preco' ? 'selected' : ''; ?>>
                                        Maior preço
                                    </option>
                                </select>
                            </div>

                        </div>

                        <div class="filter-dialog-footer">

                            <a
                                href="calcados.php#produtos"
                                class="filter-reset"
                            >
                                Limpar filtros
                            </a>

                            <button type="submit" class="filter-button">
                                Aplicar filtros
                            </button>

                        </div>

                    </div>
                </div>

            </form>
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
                            R$ <?php echo number_format((float)$x['preco'], 2, ',', '.'); ?>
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
            Não encontramos produtos com os filtros aplicados.
            Que tal ajustar sua busca e tentar novamente?
        </p>

        <a href="calcados.php#produtos" class="nenhum-resultado__botao">
            Limpar filtros
        </a>
    </div>

<?php } ?>

        </section>

        <section class="section">
            <div class="editorial">

                <img
                    src="../imagens_design/calcado/photo-1495555961986-6d4c1ecb7be3.png"
                    alt="Detalhes de calçados em composição editorial"
                    loading="lazy"
                />

                <div class="editorial-copy">
                    <span class="eyebrow">Conforto & intenção</span>
                    <h2>Feitos para<br />acompanhar</h2>
                    <p>
                        Design descomplicado e conforto em cada passo, com a
                        atenção aos detalhes que faz diferença.
                    </p>
                    <a href="index.php" class="text-link">Ver destaques →</a>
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
   <?php  include('../geral/footer.php'); ?>

</body>
</html>
