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

$sqlGeneros = "SELECT DISTINCT gen.id_genero, gen.nome_genero
               FROM tb_genero gen
               INNER JOIN tb_produto p ON p.id_genero = gen.id_genero
               WHERE p.id_categoria = 5
                 AND p.ativo = 1
               ORDER BY gen.nome_genero";

$generos = mysqli_query($con, $sqlGeneros);

// Consulta principal
$sql = "SELECT
            p.*,
            ct.nome_categoria,
            gen.nome_genero,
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
        INNER JOIN tb_categoria ct
            ON ct.id_categoria = p.id_categoria
        INNER JOIN tb_genero gen
            ON gen.id_genero = p.id_genero
        WHERE p.id_categoria = 5
          AND p.ativo = 1";

$tipos = '';
$parametros = [];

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

// Filtro por tamanho
if ($tamanho !== '') {
    $sql .= " AND EXISTS (
                SELECT 1
                FROM tb_variacao_produto vp
                WHERE vp.id_produto = p.id_produto
                  AND vp.tamanho = ?
                  AND vp.estoque > 0
              )";
    $tipos .= 's';
    $parametros[] = $tamanho;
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
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta
      name="description"
      content="Calçados contemporâneos para acompanhar todos os caminhos."
    />
    <title>Calçados | Mega Store</title>
    <link rel="stylesheet" href="css/style.css" />
    <link rel="stylesheet" href="../geral/css/cabecalho.css" />
    <script defer src="js/produtos.js"></script>
    <script defer src="js/script.js"></script>
  </head>
  <body data-page="calcados">
    <?php include __DIR__ . '/../geral/head_col.php'; ?>
    <main>
      <section class="hero">
        <img
          src="https://images.unsplash.com/photo-1543163521-1bf539c55dd2?auto=format&fit=crop&w=2100&q=90"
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
            Modelos versáteis para acompanhar seu dia, da primeira hora até o
            último compromisso.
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
    <input
    type="text"
    name="genero"
    list="lista-generos"
    placeholder="Pesquisar gênero..."
    value="<?php echo htmlspecialchars($genero); ?>"
>

<datalist id="lista-generos">
    <?php while ($g = mysqli_fetch_assoc($generos)) { ?>
        <option value="<?php echo htmlspecialchars($g['nome_genero']); ?>">
    <?php } ?>
</datalist>
    <input
    type="text"
    name="cor"
    list="lista-cores"
    placeholder="Pesquisar cor..."
    value="<?php echo htmlspecialchars($cor); ?>"
>

<datalist id="lista-cores">
    <?php while ($c = mysqli_fetch_assoc($cores)) { ?>
        <option value="<?php echo htmlspecialchars($c['cor']); ?>">
    <?php } ?>
</datalist>

    <select name="tamanho">
        <option value="">Todos os tamanhos</option>
        <?php while ($t = mysqli_fetch_assoc($tamanhos)) { ?>
            <option
                value="<?php echo htmlspecialchars($t['tamanho']); ?>"
                <?php echo $tamanho === $t['tamanho'] ? 'selected' : ''; ?>
            >
                <?php echo htmlspecialchars($t['tamanho']); ?>
            </option>
        <?php } ?>
    </select>

    <input
        type="number"
        name="preco_min"
        placeholder="Preço mínimo"
        min="0"
        step="0.01"
        value="<?php echo htmlspecialchars($preco_min); ?>"
    >

    <input
        type="number"
        name="preco_max"
        placeholder="Preço máximo"
        min="0"
        step="0.01"
        value="<?php echo htmlspecialchars($preco_max); ?>"
    >

    <select name="ordem">
        <option value="">Mais recentes</option>
        <option value="menor_preco" <?php echo $ordem === 'menor_preco' ? 'selected' : ''; ?>>
            Menor preço
        </option>
        <option value="maior_preco" <?php echo $ordem === 'maior_preco' ? 'selected' : ''; ?>>
            Maior preço
        </option>
    </select>

    <button type="submit" class="filter-button">
        Pesquisar
    </button>

    <a
        href="calcados.php#produtos"
        class="filter-clear"
        title="Limpar pesquisa atual"
        aria-label="Limpar pesquisa atual"
    >
        &times;
    </a>

</form>
        <div class='products__grid'>
    <?php
while($x = mysqli_fetch_assoc($resultado)) {
  if($x['ativo'] == 1) {
    echo"<form method='get' action='../mega-store/tela_produto.php'>
                    <input type='hidden' name='id_produto' value='".$x['id_produto']."'>
                    <button type='submit' class='button-produto' style='background: none; border: none; padding: 0; cursor: pointer;'>
                    <article class='product-card reveal' id='product-1'>
                <div class='product-card__image-wrapper'>
                    <img src='../produtos/uploads/".$x['caminho_imagem']."' alt='Vestido Noir Éternel' class='product-card__image'>
                    <span class='product-card__badge'>Novo</span>
                </div>
                <div class='product-card__info'>
                    <h3 class='product-card__name'>".$x['nome_produto']."</h3>
                    <p class='product-card__category'>".$x['nome_categoria']."</p>
                    <p class='product-card__price'>R$ ".$x['preco']."</p>
                </div>
            </article>
            </button>
                    </form>
                    ";
                }else{
                  
                }
              }
             ?>
             </div>
      <section class="section">
        <div class="editorial">
          <img
            src="https://images.unsplash.com/photo-1495555961986-6d4c1ecb7be3?auto=format&fit=crop&w=2000&q=85"
            alt="Detalhes de calçados em composição editorial"
            loading="lazy"
          />
          <div class="editorial-copy">
            <span class="eyebrow">Conforto & intenção</span>
            <h2>Feitos para<br />acompanhar</h2>
            <p>
              Design descomplicado e conforto em cada passo, com a atenção aos
              detalhes que faz diferença.
            </p>
            <a href="index.php" class="text-link">Ver destaques →</a>
          </div>
        </div>
      </section>
    </main>
    <?php include('../geral/footer.php'); ?>
  </body>
</html>
