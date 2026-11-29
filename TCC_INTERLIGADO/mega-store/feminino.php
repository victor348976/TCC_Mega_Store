<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include("../geral/conexao.php");
// Salvar ou remover produto dos favoritos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_salvar'])) {
    header('Content-Type: application/json');

    if (!isset($_SESSION['id_usuario'])) {
        echo json_encode(['sucesso' => false, 'login' => false]);
        exit;
    }

    $id_usuario = (int)$_SESSION['id_usuario'];
    $id_produto = (int)($_POST['id_produto'] ?? 0);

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

    if ($produtoSalvo) {
        $sqlRemover = "DELETE FROM tb_produto_salvo
                       WHERE id_produto_salvo = ?";

        $stmtRemover = mysqli_prepare($con, $sqlRemover);
        mysqli_stmt_bind_param($stmtRemover, "i", $produtoSalvo['id_produto_salvo']);
        mysqli_stmt_execute($stmtRemover);

        echo json_encode(['sucesso' => true, 'salvo' => false]);
    } else {
        $sqlSalvar = "INSERT INTO tb_produto_salvo (id_usuario, id_produto)
                      VALUES (?, ?)";

        $stmtSalvar = mysqli_prepare($con, $sqlSalvar);
        mysqli_stmt_bind_param($stmtSalvar, "ii", $id_usuario, $id_produto);
        mysqli_stmt_execute($stmtSalvar);

        echo json_encode(['sucesso' => true, 'salvo' => true]);
    }

    exit;
}
// Produtos salvos pelo usuário
$produtosSalvos = [];

if (isset($_SESSION['id_usuario'])) {
    $id_usuario = (int)$_SESSION['id_usuario'];

    $sqlSalvos = "SELECT id_produto
                  FROM tb_produto_salvo
                  WHERE id_usuario = ?";

    $stmtSalvos = mysqli_prepare($con, $sqlSalvos);
    mysqli_stmt_bind_param($stmtSalvos, "i", $id_usuario);
    mysqli_stmt_execute($stmtSalvos);

    $resultadoSalvos = mysqli_stmt_get_result($stmtSalvos);

    while ($salvo = mysqli_fetch_assoc($resultadoSalvos)) {
        $produtosSalvos[] = (int)$salvo['id_produto'];
    }
}
/// Valores dos filtros
$busca = trim($_GET['busca'] ?? '');
$categoria = $_GET['categoria'] ?? '';
$cor = trim($_GET['cor'] ?? '');
$tamanho = trim($_GET['tamanho'] ?? '');
$preco_min = $_GET['preco_min'] ?? '';
$preco_max = $_GET['preco_max'] ?? '';
$ordem = $_GET['ordem'] ?? '';
$selo = $_GET['selo'] ?? '';
// Consulta das categorias
$sqlCategorias = "SELECT id_categoria, nome_categoria
                  FROM tb_categoria
                  ORDER BY nome_categoria";

$categorias = mysqli_query($con, $sqlCategorias);
$categoriasLista = mysqli_fetch_all($categorias, MYSQLI_ASSOC);

$categoriaNome = '';
foreach ($categoriasLista as $cat) {
    if ((string)$cat['id_categoria'] === (string)$categoria) {
        $categoriaNome = $cat['nome_categoria'];
        break;
    }
}

// Consulta das cores disponíveis
$sqlCores = "SELECT DISTINCT vp.cor
             FROM tb_variacao_produto vp
             INNER JOIN tb_produto p ON p.id_produto = vp.id_produto
             WHERE p.id_genero IN (2, 4)
               AND p.id_categoria != 13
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
                WHERE p.id_genero IN (2, 4)
                  AND p.id_categoria != 13
                  AND p.ativo = 1
                  AND vp.tamanho IS NOT NULL
                  AND vp.tamanho <> ''
                ORDER BY vp.tamanho";

$tamanhos = mysqli_query($con, $sqlTamanhos);

// Consulta dos selos disponíveis
$sqlSelos = "SELECT DISTINCT p.selo
              FROM tb_produto p
              WHERE p.id_genero IN (2, 4)
                AND p.id_categoria != 13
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

        WHERE p.id_genero IN (2, 4)
          AND p.id_categoria != 13
          AND p.ativo = 1";

$tipos = '';
$parametros = [];

// Busca pelo nome
if ($busca !== '') {
    $sql .= " AND p.nome_produto LIKE ?";
    $tipos .= 's';
    $parametros[] = "%$busca%";
}

// Filtro por categoria
if ($categoria !== '' && is_numeric($categoria) && (int)$categoria > 0) {
    $sql .= " AND p.id_categoria = ?";
    $tipos .= 'i';
    $parametros[] = (int)$categoria;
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
    <meta name="description" content="Explore a coleção feminina Mega Store." />
    <link rel="icon" href="../imagens_design/megastore_icon.png">
    <title>Feminino | Mega Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@200;300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    
    <link rel="stylesheet" href="css/style.css" />
    <link rel="stylesheet" href="../geral/css/cabecalho.css" />
    <script>
        document.addEventListener('DOMContentLoaded', function() {
    const painel = document.getElementById('painelFiltros');
    const abrir = document.getElementById('abrirFiltros');
    const fechar = document.getElementById('fecharFiltros');

    if (!painel || !abrir || !fechar) return;

    abrir.addEventListener('click', function() {
        painel.hidden = false;
        document.body.classList.add('no-scroll');
    });

    fechar.addEventListener('click', function() {
        painel.hidden = true;
        document.body.classList.remove('no-scroll');
    });

    painel.addEventListener('click', function(e) {
        if (e.target === painel) {
            painel.hidden = true;
            document.body.classList.remove('no-scroll');
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !painel.hidden) {
            painel.hidden = true;
            document.body.classList.remove('no-scroll');
        }
    });
});
    </script>
    <link rel="stylesheet" href="../geral/css/footer.css">
    
  </head>
  <body data-page="feminino">
    <?php include __DIR__ . '/../geral/head_col.php'; ?>
    <main>
      <section class="hero">
        <img
          src="https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=2100&q=90"
          alt="Editorial feminino com silhuetas contemporâneas"
        />
        <div class="hero-copy">
          <span class="eyebrow">Mega Store · Coleção</span>
          <h1>Sessão<br />feminina</h1>
          <p>Design, atitude e a sofisticação que é só sua.</p>
          <a class="button" href="#produtos">Explorar sessão</a>
        </div>
      </section>
      <section class="container" id="produtos">
        <div class="catalog-intro">
          <span class="eyebrow">A coleção</span>
          <h1>Feminino</h1>
          <p>
            Caimentos precisos e texturas escolhidas para expressar sua própria
            elegância.
          </p>
        </div>
        
<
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

    <button type="button" class="filter-button filter-open" id="abrirFiltros">
        Filtros
    </button>

    <a
        href="feminino.php#produtos"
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
                    <span class="eyebrow">Refine sua busca</span>
                    <h2>Filtros</h2>
                </div>

                <button type="button" class="filter-close" id="fecharFiltros">
                    &times;
                </button>
            </div>

            <div class="filter-fields">

                <div class="filter-field">
                    <label>Categoria</label>

                    <div class="filter-autocomplete">
                        <input
                            type="text"
                            id="buscarCategoria"
                            placeholder="Digite ou selecione..."
                            autocomplete="off"
                            value="<?php echo htmlspecialchars($categoriaNome); ?>"
                        >
                        <div class="autocomplete-list"></div>
                    </div>

                    <select name="categoria" id="categoria" style="display:none;">
                        <option value="">Todas as categorias</option>

                        <?php foreach ($categoriasLista as $cat) { ?>
                            <option
                                value="<?php echo $cat['id_categoria']; ?>"
                                <?php echo (string)$categoria === (string)$cat['id_categoria'] ? 'selected' : ''; ?>
                            >
                                <?php echo htmlspecialchars($cat['nome_categoria']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label>Cor</label>

                    <div class="filter-autocomplete">
                        <input
                            type="text"
                            id="buscarCor"
                            placeholder="Digite ou selecione..."
                            autocomplete="off"
                            value="<?php echo htmlspecialchars($cor); ?>"
                        >
                        <div class="autocomplete-list"></div>
                    </div>

                    <select name="cor" id="cor" style="display:none;">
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
                    <label>Tamanho</label>

                    <select name="tamanho">
                        <option value="">Todos os tamanhos</option>

                        <?php
                        mysqli_data_seek($tamanhos, 0);
                        while ($t = mysqli_fetch_assoc($tamanhos)) {
                        ?>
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
                    <label>Selo</label>

                    <select name="selo">
                        <option value="">Todos os selos</option>

                        <?php foreach ($selosLista as $sl) { ?>
                            <option
                                value="<?php echo htmlspecialchars($sl['selo']); ?>"
                                <?php echo $selo === $sl['selo'] ? 'selected' : ''; ?>
                            >
                                <?php echo htmlspecialchars($sl['selo']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label>Preço mínimo</label>

                    <input
                        type="number"
                        name="preco_min"
                        placeholder="R$ 0,00"
                        min="0"
                        step="0.01"
                        value="<?php echo htmlspecialchars($preco_min); ?>"
                    >
                </div>

                <div class="filter-field">
                    <label>Preço máximo</label>

                    <input
                        type="number"
                        name="preco_max"
                        placeholder="R$ 0,00"
                        min="0"
                        step="0.01"
                        value="<?php echo htmlspecialchars($preco_max); ?>"
                    >
                </div>

                <div class="filter-field">
                    <label>Ordenar por</label>

                    <select name="ordem">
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
                    href="feminino.php#produtos"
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

       <div class="products__grid">
    <?php
    while ($x = mysqli_fetch_assoc($resultado)) {
        if ($x['ativo'] == 1) {
            $idProduto = (int)$x['id_produto'];
            $estaSalvo = in_array($idProduto, $produtosSalvos);

            echo "
            <div class='product-card-container'>
                <article class='product-card reveal'>

                    <div class='product-card__image-wrapper'>
                        <img
                            src='../produtos/uploads/".htmlspecialchars($x['caminho_imagem'], ENT_QUOTES, 'UTF-8')."'
                            alt='".htmlspecialchars($x['nome_produto'], ENT_QUOTES, 'UTF-8')."'
                            class='product-card__image'
                        >

                        ".(in_array(strtolower(trim($x['selo'] ?? '')), ['novo', 'exclusivo']) ? "
                            <span class='product-card__badge'>
                                ".htmlspecialchars($x['selo'], ENT_QUOTES, 'UTF-8')."
                            </span>
                        " : "")."

                        <a
                            href='../mega-store/tela_produto.php?id_produto=".$idProduto."&amp;voltar=".urlencode($_SERVER['REQUEST_URI'])."'
                            class='product-card-link-overlay'
                            aria-label='Ver ".htmlspecialchars($x['nome_produto'], ENT_QUOTES, 'UTF-8')."'
                        ></a>

                        <button
                            type='button'
                            class='salvar-produto'
                            data-id='".$idProduto."'
                            data-salvo='".($estaSalvo ? '1' : '0')."'
                            aria-label='".($estaSalvo ? 'Remover dos salvos' : 'Salvar produto')."'
                        >
                            <img
                                src='../imagens_design/".($estaSalvo ? 'img_salvo.png' : 'img_nsalvo.png')."'
                                alt=''
                            >
                        </button>
                    </div>

                    <div class='product-card__info'>
                        <h3 class='product-card__name'>
                            ".htmlspecialchars($x['nome_produto'], ENT_QUOTES, 'UTF-8')."
                        </h3>

                        <p class='product-card__category'>
                            ".htmlspecialchars($x['nome_categoria'], ENT_QUOTES, 'UTF-8')."
                        </p>

                        <p class='product-card__price'>
                            R$ ".number_format((float)$x['preco'], 2, ',', '.')."
                        </p>
                    </div>

                </article>
            </div>
            ";
        }
    }
    ?>
</div>
      </section>
      <section class="section">
        <div class="editorial">
          <img
            src="https://images.unsplash.com/photo-1539109136881-3be0616acf4b?auto=format&fit=crop&w=2000&q=85"
            alt="Retrato editorial de moda feminina"
            loading="lazy"
          />
          <div class="editorial-copy">
            <span class="eyebrow">Forma & expressão</span>
            <h2>Uma presença<br />que é sua</h2>
            <p>
              Peças que valorizam a individualidade com linhas leves, matérias
              marcantes e atenção ao movimento.
            </p>
            <a href="index.php#destaques" class="text-link"
              >Descobrir destaques →</a
            >
          </div>
        </div>
      </section>
    </main>
    <?php  include('../geral/footer.php'); ?>
    <script>
function configurarAutocomplete(input, select) {
    const lista = input.parentElement.querySelector('.autocomplete-list');

    function normalizar(texto) {
        return texto
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    function posicionarLista() {
        if (!lista.classList.contains('visivel')) return;

        const campo = input.getBoundingClientRect();

        lista.style.left = campo.left + 'px';
        lista.style.width = campo.width + 'px';

        const altura = Math.min(lista.scrollHeight, 160);
        const espacoAbaixo = window.innerHeight - campo.bottom;
        const espacoAcima = campo.top;

        if (espacoAbaixo < altura + 10 && espacoAcima > espacoAbaixo) {
            lista.style.top = (campo.top - altura - 4) + 'px';
        } else {
            lista.style.top = (campo.bottom + 4) + 'px';
        }
    }

    document.body.appendChild(lista);

    function atualizarLista() {
        const termo = normalizar(input.value.trim());
        lista.innerHTML = '';

        const opcoes = Array.from(select.options).filter(opcao => {
            if (opcao.value === '') return false;
            return normalizar(opcao.text).startsWith(termo);
        });

        if (opcoes.length === 0) {
            lista.classList.remove('visivel');
            select.value = '';
            return;
        }

        opcoes.forEach(opcao => {
            const item = document.createElement('div');
            item.className = 'autocomplete-item';
            item.textContent = opcao.text;

            item.addEventListener('mousedown', function(e) {
                e.preventDefault();

                input.value = opcao.text;
                select.value = opcao.value;

                lista.classList.remove('visivel');
                lista.innerHTML = '';
                input.blur();
            });

            lista.appendChild(item);
        });

        lista.classList.add('visivel');
        posicionarLista();
    }

    input.addEventListener('input', function() {
        const nome = normalizar(this.value.trim());

        const opcao = Array.from(select.options).find(
            o => normalizar(o.text) === nome
        );

        select.value = opcao ? opcao.value : '';
        atualizarLista();
    });

    input.addEventListener('focus', atualizarLista);

    input.addEventListener('blur', function() {
        setTimeout(() => lista.classList.remove('visivel'), 150);
    });

    window.addEventListener('scroll', posicionarLista, true);
    window.addEventListener('resize', posicionarLista);
}

configurarAutocomplete(
    document.getElementById('buscarCategoria'),
    document.getElementById('categoria')
);

configurarAutocomplete(
    document.getElementById('buscarCor'),
    document.getElementById('cor')
);
</script>
<script>
document.querySelectorAll('.salvar-produto').forEach(botao => {
    botao.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();

        const idProduto = this.dataset.id;
        const imagem = this.querySelector('img');

        const dados = new FormData();
        dados.append('acao_salvar', '1');
        dados.append('id_produto', idProduto);

        fetch(window.location.href.split('#')[0], {
            method: 'POST',
            body: dados
        })
        .then(resposta => resposta.json())
        .then(dados => {
            if (!dados.sucesso && dados.login === false) {
                alert('Para salvar seus produtos favoritos, é necessário entrar na sua conta ou realizar um cadastro.');
                window.location.href = '../auth/Cadastro_mega_store.php?modo=login';
                return;
            }

            if (!dados.sucesso) {
                alert('Não foi possível atualizar seus produtos salvos.');
                return;
            }

            this.dataset.salvo = dados.salvo ? '1' : '0';

            imagem.src = dados.salvo
                ? '../imagens_design/img_salvo.png'
                : '../imagens_design/img_nsalvo.png';

            this.setAttribute(
                'aria-label',
                dados.salvo ? 'Remover dos salvos' : 'Salvar produto'
            );
        })
        .catch(() => {
            alert('Ocorreu um erro ao atualizar seus produtos salvos.');
        });
    });
});
</script>
  </body>
</html>
