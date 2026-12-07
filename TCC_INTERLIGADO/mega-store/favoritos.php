<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../geral/conexao.php';

if (empty($_SESSION['id_usuario'])) {
    header('Location: ../auth/Cadastro_mega_store.php?modo=login');
    exit;
}

$idUsuario = (int) $_SESSION['id_usuario'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remover_favorito'])) {
    $idProduto = (int) ($_POST['id_produto'] ?? 0);

    if ($idProduto > 0) {
        $sqlRemover = "DELETE FROM tb_produto_salvo
                       WHERE id_usuario = ? AND id_produto = ?";
        $stmtRemover = mysqli_prepare($con, $sqlRemover);

        if ($stmtRemover) {
            mysqli_stmt_bind_param($stmtRemover, 'ii', $idUsuario, $idProduto);
            mysqli_stmt_execute($stmtRemover);
            mysqli_stmt_close($stmtRemover);
        }
    }

    header('Location: favoritos.php');
    exit;
}

$sqlFavoritos = "SELECT
                    p.id_produto,
                    p.nome_produto,
                    p.preco,
                    p.selo,
                    c.nome_categoria,
                    (
                        SELECT ip.caminho_imagem
                        FROM tb_variacao_produto vp
                        LEFT JOIN tb_imagem_produto ip
                            ON ip.id_variacao = vp.id_variacao
                        WHERE vp.id_produto = p.id_produto
                          AND ip.caminho_imagem IS NOT NULL
                          AND ip.caminho_imagem <> ''
                        ORDER BY vp.id_variacao ASC
                        LIMIT 1
                    ) AS caminho_imagem
                 FROM tb_produto_salvo ps
                 INNER JOIN tb_produto p ON p.id_produto = ps.id_produto
                 LEFT JOIN tb_categoria c ON c.id_categoria = p.id_categoria
                 WHERE ps.id_usuario = ?
                   AND p.ativo = 1
                 ORDER BY ps.id_produto_salvo DESC";

$stmtFavoritos = mysqli_prepare($con, $sqlFavoritos);
$favoritos = [];

if ($stmtFavoritos) {
    mysqli_stmt_bind_param($stmtFavoritos, 'i', $idUsuario);
    mysqli_stmt_execute($stmtFavoritos);
    $resultadoFavoritos = mysqli_stmt_get_result($stmtFavoritos);

    if ($resultadoFavoritos) {
        $favoritos = mysqli_fetch_all($resultadoFavoritos, MYSQLI_ASSOC);
    }

    mysqli_stmt_close($stmtFavoritos);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Confira os produtos favoritos da Mega Store.">
    <link rel="icon" href="../imagens_design/megastore_icon.png">
    <title>Favoritos | Mega Store</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="../geral/css/cabecalho.css">
    <link rel="stylesheet" href="../geral/css/footer.css">
    <style>
        .favorites-page {
            min-height: 55vh;
            width: min(var(--content), 90%);
            margin: 0 auto;
            padding: 72px 0 96px;
        }

        .favorites-heading {
            margin-bottom: 38px;
            text-align: center;
        }

        .favorites-heading h1 {
            margin: 12px 0 10px;
            font: 400 clamp(39px, 5vw, 60px) / 1.1 var(--serif);
        }

        .favorites-heading p {
            margin: 0;
            color: var(--gray);
            font-size: 12px;
        }

        .favorites-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 24px;
        }

        .favorite-card {
            position: relative;
        }

        .favorite-card__link {
            display: block;
        }

        .favorite-card__image {
            position: relative;
            margin-bottom: 16px;
            overflow: hidden;
            aspect-ratio: 3 / 4;
            background: #f1f1f1;
        }

        .favorite-card__image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .55s ease;
        }

        .favorite-card:hover .favorite-card__image img {
            transform: scale(1.035);
        }

        .favorite-card__badge {
            position: absolute;
            z-index: 2;
            top: 15px;
            left: 15px;
            padding: 7px 12px;
            background: #111;
            color: #fff;
            font-size: 9px;
            letter-spacing: .15em;
            text-transform: uppercase;
        }

        .favorite-card__remove {
            position: absolute;
            z-index: 3;
            right: 12px;
            bottom: 12px;
            width: 36px;
            height: 36px;
            border: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, .95);
            cursor: pointer;
            display: grid;
            place-items: center;
            transition: transform .2s ease, background .2s ease;
        }

        .favorite-card__remove:hover {
            transform: scale(1.08);
            background: #111;
            color: #fff;
        }

        .favorite-card__info {
            padding: 0 4px;
        }

        .favorite-card__category {
            margin: 0 0 6px;
            color: var(--gray);
            font-size: 9px;
            letter-spacing: .14em;
            text-transform: uppercase;
        }

        .favorite-card__name {
            min-height: 44px;
            margin: 0 0 7px;
            font: 500 16px/1.35 var(--serif);
        }

        .favorite-card__price {
            margin: 0;
            font-size: 13px;
            font-weight: 400;
        }

        .favorites-empty {
            grid-column: 1 / -1;
            min-height: 280px;
            display: grid;
            place-items: center;
            text-align: center;
            border: 1px solid var(--line);
            background: var(--paper);
        }

        .favorites-empty h2 {
            margin: 12px 0 8px;
            font: 400 34px/1.2 var(--serif);
        }

        .favorites-empty p {
            margin: 0 0 24px;
            color: var(--gray);
        }

        @media (max-width: 1024px) {
            .favorites-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .favorites-page {
                width: 88%;
                padding: 48px 0 72px;
            }

            .favorites-grid {
                grid-template-columns: 1fr;
                gap: 40px;
            }

            .favorite-card__name {
                min-height: 0;
            }

            .favorites-empty {
                padding: 32px 20px;
            }

            .favorites-empty h2 {
                font-size: 26px;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../geral/head_col.php'; ?>

    <main>
        <section class="favorites-page" aria-labelledby="favorites-title">
            <header class="favorites-heading">
                <span class="eyebrow">Sua seleção</span>
                <h1 id="favorites-title">Favoritos</h1>
                <p>Guarde aqui as peças que mais chamaram sua atenção.</p>
            </header>

            <div class="favorites-grid">
                <?php if (empty($favoritos)) { ?>
                    <div class="favorites-empty">
                        <div>
                            <span class="eyebrow">Lista vazia</span>
                            <h2>Você ainda não tem favoritos</h2>
                            <p>Explore as coleções e salve suas próximas peças preferidas.</p>
                            <a class="button button-dark" href="index.php#destaques">Ver coleção</a>
                        </div>
                    </div>
                <?php } else { ?>
                    <?php foreach ($favoritos as $produto) {
                        $idProduto = (int) $produto['id_produto'];
                        $nomeProduto = htmlspecialchars($produto['nome_produto'], ENT_QUOTES, 'UTF-8');
                        $nomeCategoria = htmlspecialchars($produto['nome_categoria'] ?? 'Coleção', ENT_QUOTES, 'UTF-8');
                        $imagem = trim((string) ($produto['caminho_imagem'] ?? ''));
                        $imagemUrl = '../produtos/uploads/' . htmlspecialchars($imagem, ENT_QUOTES, 'UTF-8');
                        $selo = trim((string) ($produto['selo'] ?? ''));
                    ?>
                        <article class="favorite-card">
                            <a class="favorite-card__link" href="tela_produto.php?id_produto=<?php echo $idProduto; ?>&amp;voltar=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>">
                                <div class="favorite-card__image">
                                    <?php if (in_array(strtolower($selo), ['novo', 'exclusivo'], true)) { ?>
                                        <span class="favorite-card__badge"><?php echo htmlspecialchars($selo, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php } ?>

                                    <?php if ($imagem !== '') { ?>
                                        <img src="<?php echo $imagemUrl; ?>" alt="<?php echo $nomeProduto; ?>">
                                    <?php } else { ?>
                                        <img src="../imagens_design/megastore_icon.png" alt="<?php echo $nomeProduto; ?>">
                                    <?php } ?>

                                    <button class="favorite-card__remove" type="submit" form="remover-<?php echo $idProduto; ?>" aria-label="Remover <?php echo $nomeProduto; ?> dos favoritos" title="Remover dos favoritos">×</button>
                                </div>

                                <div class="favorite-card__info">
                                    <p class="favorite-card__category"><?php echo $nomeCategoria; ?></p>
                                    <h2 class="favorite-card__name"><?php echo $nomeProduto; ?></h2>
                                    <p class="favorite-card__price">R$ <?php echo number_format((float) $produto['preco'], 2, ',', '.'); ?></p>
                                </div>
                            </a>

                            <form id="remover-<?php echo $idProduto; ?>" method="POST" action="favoritos.php">
                                <input type="hidden" name="remover_favorito" value="1">
                                <input type="hidden" name="id_produto" value="<?php echo $idProduto; ?>">
                            </form>
                        </article>
                    <?php } ?>
                <?php } ?>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/../geral/footer.php'; ?>
</body>
</html>
