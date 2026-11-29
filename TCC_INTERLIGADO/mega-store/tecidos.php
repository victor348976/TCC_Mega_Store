<?php
require_once __DIR__ . '/../geral/conexao.php';

$sql = "SELECT
            p.id_produto,
            p.nome_produto,
            p.preco,
            ct.nome_categoria,
            (
                SELECT ip.caminho_imagem
                FROM tb_variacao_produto vp
                LEFT JOIN tb_imagem_produto ip ON ip.id_variacao = vp.id_variacao
                WHERE vp.id_produto = p.id_produto
                ORDER BY vp.id_variacao
                LIMIT 1
            ) AS caminho_imagem
        FROM tb_produto p
        LEFT JOIN tb_categoria ct ON ct.id_categoria = p.id_categoria
        WHERE p.id_categoria = 13 AND p.ativo = 1
        ORDER BY p.nome_produto";

$resultado = mysqli_query($con, $sql);
if ($resultado === false) {
    throw new RuntimeException('Não foi possível carregar os tecidos: ' . mysqli_error($con));
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Conheça a seleção de tecidos da Mega Store.">
    <title>Tecidos | Mega Store</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="../geral/css/cabecalho.css">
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
            <div class="filter-row">
                <span>Seleção de tecidos</span>
                <span><?= mysqli_num_rows($resultado) ?> produtos</span>
            </div>
            <div class="products__grid">
                <?php while ($produto = mysqli_fetch_assoc($resultado)): ?>
                    <a class="product-card reveal" href="tela_produto.php?id_produto=<?= (int) $produto['id_produto'] ?>">
                        <div class="product-card__image-wrapper">
                            <?php if (!empty($produto['caminho_imagem'])): ?>
                                <img
                                    src="../produtos/uploads/<?= htmlspecialchars($produto['caminho_imagem'], ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($produto['nome_produto'], ENT_QUOTES, 'UTF-8') ?>"
                                    class="product-card__image"
                                    loading="lazy"
                                >
                            <?php else: ?>
                                <div class="product-card__image" role="img" aria-label="Imagem indisponível"></div>
                            <?php endif; ?>
                        </div>
                        <div class="product-card__info">
                            <h2 class="product-card__name"><?= htmlspecialchars($produto['nome_produto'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="product-card__category"><?= htmlspecialchars($produto['nome_categoria'] ?? 'Tecido', ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="product-card__price">R$ <?= number_format((float) $produto['preco'], 2, ',', '.') ?></p>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>
            <?php if (mysqli_num_rows($resultado) === 0): ?>
                <p class="empty-state">Nenhum tecido disponível no momento.</p>
            <?php endif; ?>
        </section>
    </main>
    <?php include __DIR__ . '/../geral/footer.php'; ?>
</body>
</html>
