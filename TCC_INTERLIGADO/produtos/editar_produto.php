<?php
include __DIR__ . '/../geral/conexao.php';

$erroCarregamento = '';
$categoriasSql = mysqli_query($con, 'SELECT id_categoria, nome_categoria FROM tb_categoria ORDER BY nome_categoria');
$categorias = [];
if ($categoriasSql) {
    $categorias = mysqli_fetch_all($categoriasSql, MYSQLI_ASSOC);
} else {
    $erroCarregamento = 'Não foi possível carregar as categorias.';
}

$produtosSql = mysqli_query($con, 'SELECT id_produto, nome_produto FROM tb_produto ORDER BY id_produto DESC');
$produtos = [];
if ($produtosSql) {
    $produtos = mysqli_fetch_all($produtosSql, MYSQLI_ASSOC);
} else {
    $erroCarregamento = 'Não foi possível carregar os produtos.';
}

$idProduto = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($idProduto < 1 && $produtos) {
    $idProduto = (int) $produtos[0]['id_produto'];
}

$produto = null;
if ($idProduto > 0) {
    $produtoSql = mysqli_query($con, "SELECT * FROM tb_produto WHERE id_produto = $idProduto LIMIT 1");
    if ($produtoSql) {
        $produto = mysqli_fetch_assoc($produtoSql);
    } else {
        $erroCarregamento = 'Não foi possível carregar os dados do produto.';
    }
}

$variacoes = [];
if ($produto) {
    $variacoesSql = mysqli_query(
        $con,
        "SELECT vp.id_variacao, vp.cor, vp.tamanho, vp.estoque,
                (SELECT ip.caminho_imagem FROM tb_imagem_produto ip WHERE ip.id_variacao = vp.id_variacao ORDER BY ip.id_imagem LIMIT 1) AS caminho_imagem
         FROM tb_variacao_produto vp
         WHERE vp.id_produto = $idProduto
         ORDER BY vp.cor, vp.tamanho, vp.id_variacao"
    );
    if ($variacoesSql) {
        $variacoes = mysqli_fetch_all($variacoesSql, MYSQLI_ASSOC);
    } else {
        $erroCarregamento = 'Não foi possível carregar as variações do produto.';
    }
}

$mensagem = '';
$tipoMensagem = '';
if (isset($_GET['sucesso'])) {
    $mensagem = 'Produto atualizado com sucesso.';
    $tipoMensagem = 'product-result';
} elseif (isset($_GET['erro'])) {
    $mensagem = 'Não foi possível atualizar o produto. Confira os dados e tente novamente.';
    $tipoMensagem = 'product-error';
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Editar produto | Mega Store</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../admin/admin.css">
  <link rel="stylesheet" href="Cad_produto3.css">
</head>
<body>
  <header class="header">
    <div class="header__inner">
      <a href="../home/Tl_principal.php" class="logo"><b>MEGA</b><span>STORE</span></a>
      <ul class="nav">
        <li><a href="../mega-store/index.php">Coleções</a></li>
        <li><a href="cadastro_produto.php">Cadastrar produto</a></li>
        <li><a href="editar_produto.php" class="on">Editar produtos</a></li>
        <li><a href="../admin/usuarios.php">Visualizar usuários</a></li>
        <li><a href="../admin/gerenciar_pedidos.php">Visualizar pedidos</a></li>
      </ul>
      <span class="user">MEGA STORE</span>
    </div>
  </header>

  <main class="page product-page">
    <span class="label">Catálogo · Administração</span>
    <h1>Editar produto</h1>
    <p class="sub">Atualize as informações, variações e disponibilidade de um produto.</p>
    <div class="divider"></div>

    <?php if ($mensagem !== ''): ?>
      <div class="<?= htmlspecialchars($tipoMensagem, ENT_QUOTES, 'UTF-8') ?>" role="<?= $tipoMensagem === 'product-error' ? 'alert' : 'status' ?>"><?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($erroCarregamento !== ''): ?>
      <div class="product-error" role="alert"><?= htmlspecialchars($erroCarregamento, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <section class="card product-card product-selection">
      <span class="product-section-label">Catálogo</span>
      <h2>Escolha um produto</h2>
      <?php if ($produtos): ?>
        <div class="product-edit-list">
          <?php foreach ($produtos as $item): ?>
            <a class="product-edit-item <?= (int) $item['id_produto'] === $idProduto ? 'is-active' : '' ?>" href="editar_produto.php?id=<?= (int) $item['id_produto'] ?>">
              #<?= (int) $item['id_produto'] ?> · <?= htmlspecialchars($item['nome_produto'], ENT_QUOTES, 'UTF-8') ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="variation-help">Ainda não há produtos cadastrados para editar.</p>
      <?php endif; ?>
    </section>

    <?php if ($produto && $erroCarregamento === ''): ?>
      <form id="productForm" method="post" action="../admin/atualizar_produto.php" enctype="multipart/form-data">
        <input type="hidden" name="id_produto" value="<?= (int) $produto['id_produto'] ?>">

        <section class="card product-card">
          <span class="product-section-label">01 / Informações</span>
          <h2>Detalhes do produto</h2>

          <div class="f">
            <label for="nome">Nome do produto</label>
            <input id="nome" name="nome" type="text" maxlength="255" value="<?= htmlspecialchars($produto['nome_produto'], ENT_QUOTES, 'UTF-8') ?>" required>
          </div>

          <div class="row">
            <div class="f">
              <label for="categoria">Categoria</label>
              <select id="categoria" name="categoria" required>
                <?php foreach ($categorias as $categoria): ?>
                  <option value="<?= (int) $categoria['id_categoria'] ?>" <?= (int) $produto['id_categoria'] === (int) $categoria['id_categoria'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($categoria['nome_categoria'], ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="f">
              <label for="genero">Gênero</label>
              <select id="genero" name="genero" required>
                <option value="1" <?= (int) $produto['id_genero'] === 1 ? 'selected' : '' ?>>Masculino</option>
                <option value="2" <?= (int) $produto['id_genero'] === 2 ? 'selected' : '' ?>>Feminino</option>
                <option value="3" <?= (int) $produto['id_genero'] === 3 ? 'selected' : '' ?>>Infantil</option>
                <option value="4" <?= (int) $produto['id_genero'] === 4 ? 'selected' : '' ?>>Unissex</option>
              </select>
            </div>
          </div>

          <div class="f">
            <label for="preco">Preço (R$)</label>
            <input id="preco" name="preco" type="number" step="0.01" min="0" value="<?= number_format((float) $produto['preco'], 2, '.', '') ?>" required>
          </div>

          <div class="f">
            <label for="descricao">Descrição</label>
            <textarea id="descricao" name="descricao" maxlength="500"><?= htmlspecialchars($produto['descricao_produto'], ENT_QUOTES, 'UTF-8') ?></textarea>
          </div>

          <label class="product-active">
            <input type="checkbox" name="ativo" value="1" <?= !empty($produto['ativo']) ? 'checked' : '' ?>>
            <span>Produto ativo na loja</span>
          </label>
        </section>

        <section class="card product-card">
          <span class="product-section-label">02 / Opções</span>
          <h2>Variações do produto</h2>
          <p class="variation-help">Edite cor, tamanho, estoque e imagem. Para retirar uma opção de venda sem afetar pedidos anteriores, deixe o estoque em zero.</p>

          <div class="edit-variation-list" id="variacoes-existentes">
            <?php foreach ($variacoes as $variacao): ?>
              <?php
              $idVariacao = (int) $variacao['id_variacao'];
              $tamanhoAtual = (string) $variacao['tamanho'];
              $imagemAtual = (string) ($variacao['caminho_imagem'] ?? '');
              $tamanhosDisponiveis = ['PP', 'P', 'M', 'G', 'GG', 'XG'];
              ?>
              <section class="edit-variation" data-variation>
                <h3>Variação #<?= $idVariacao ?></h3>
                <input type="hidden" name="variacoes[<?= $idVariacao ?>][id_variacao]" value="<?= $idVariacao ?>">
                <div class="row">
                  <div class="f">
                    <label for="cor-<?= $idVariacao ?>">Cor</label>
                    <input id="cor-<?= $idVariacao ?>" name="variacoes[<?= $idVariacao ?>][cor]" maxlength="55" value="<?= htmlspecialchars($variacao['cor'], ENT_QUOTES, 'UTF-8') ?>" required>
                  </div>
                  <div class="f">
                    <label for="tamanho-<?= $idVariacao ?>">Tamanho</label>
                    <select id="tamanho-<?= $idVariacao ?>" name="variacoes[<?= $idVariacao ?>][tamanho]" required>
                      <?php foreach ($tamanhosDisponiveis as $tamanho): ?>
                        <option value="<?= $tamanho ?>" <?= $tamanhoAtual === $tamanho ? 'selected' : '' ?>><?= $tamanho ?></option>
                      <?php endforeach; ?>
                      <?php if (!in_array($tamanhoAtual, $tamanhosDisponiveis, true)): ?>
                        <option value="<?= htmlspecialchars($tamanhoAtual, ENT_QUOTES, 'UTF-8') ?>" selected><?= htmlspecialchars($tamanhoAtual, ENT_QUOTES, 'UTF-8') ?></option>
                      <?php endif; ?>
                    </select>
                  </div>
                  <div class="f">
                    <label for="estoque-<?= $idVariacao ?>">Estoque</label>
                    <input id="estoque-<?= $idVariacao ?>" name="variacoes[<?= $idVariacao ?>][estoque]" type="number" min="0" value="<?= (int) $variacao['estoque'] ?>" required>
                  </div>
                </div>
                <div class="f">
                  <label for="imagem-<?= $idVariacao ?>">Imagem da variação (opcional)</label>
                  <input id="imagem-<?= $idVariacao ?>" name="variacoes[<?= $idVariacao ?>][imagem]" type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-image-input>
                  <?php if ($imagemAtual !== ''): ?>
                    <img class="edit-image-preview" src="<?= htmlspecialchars($imagemAtual, ENT_QUOTES, 'UTF-8') ?>" alt="Imagem atual: <?= htmlspecialchars($variacao['cor'] . ' ' . $tamanhoAtual, ENT_QUOTES, 'UTF-8') ?>" data-image-preview>
                  <?php else: ?>
                    <img class="edit-image-preview" alt="Prévia da nova imagem" data-image-preview hidden>
                  <?php endif; ?>
                </div>
              </section>
            <?php endforeach; ?>
          </div>

          <button class="btn btn--o" type="button" id="adicionar-variacao">Adicionar variação</button>
        </section>

        <div class="actions product-actions">
          <button class="btn" type="submit">Salvar alterações</button>
          <a class="btn btn--o" href="cadastro_produto.php">Cadastrar outro produto</a>
        </div>
      </form>
    <?php elseif ($produtos && $erroCarregamento === ''): ?>
      <div class="product-error" role="alert">O produto selecionado não foi encontrado.</div>
    <?php endif; ?>
  </main>

  <template id="modelo-nova-variacao">
    <section class="edit-variation" data-variation>
      <h3>Nova variação</h3>
      <div class="row">
        <div class="f">
          <label data-cor-label>Cor</label>
          <input type="text" data-cor-input maxlength="55" required>
        </div>
        <div class="f">
          <label data-tamanho-label>Tamanho</label>
          <select data-tamanho-input required>
            <option value="">Selecione</option>
            <option value="PP">PP</option><option value="P">P</option><option value="M">M</option>
            <option value="G">G</option><option value="GG">GG</option><option value="XG">XG</option>
          </select>
        </div>
        <div class="f">
          <label data-estoque-label>Estoque</label>
          <input type="number" data-estoque-input min="0" value="0" required>
        </div>
      </div>
      <div class="f">
        <label data-imagem-label>Imagem da variação (opcional)</label>
        <input type="file" data-imagem-input accept="image/jpeg,image/png,image/webp,image/gif" data-image-input>
        <img class="edit-image-preview" alt="Prévia da imagem" data-image-preview hidden>
      </div>
      <button type="button" class="btn btn--d" data-remove-variation>Remover variação</button>
    </section>
  </template>

  <script>
    (() => {
      const form = document.getElementById('productForm');
      const list = document.getElementById('variacoes-existentes');
      const template = document.getElementById('modelo-nova-variacao');
      const addButton = document.getElementById('adicionar-variacao');
      if (!form || !list || !template || !addButton) return;

      let nextIndex = 0;

      function watchImage(card) {
        const input = card.querySelector('[data-image-input]');
        const preview = card.querySelector('[data-image-preview]');
        input.addEventListener('change', () => {
          if (input.files[0]) {
            preview.src = URL.createObjectURL(input.files[0]);
            preview.hidden = false;
          }
        });
      }

      list.querySelectorAll('[data-variation]').forEach(watchImage);
      addButton.addEventListener('click', () => {
        const card = template.content.firstElementChild.cloneNode(true);
        const index = nextIndex++;
        const fields = [
          ['[data-cor-input]', `novas_variacoes[${index}][cor]`, '[data-cor-label]', `nova-cor-${index}`],
          ['[data-tamanho-input]', `novas_variacoes[${index}][tamanho]`, '[data-tamanho-label]', `novo-tamanho-${index}`],
          ['[data-estoque-input]', `novas_variacoes[${index}][estoque]`, '[data-estoque-label]', `novo-estoque-${index}`],
          ['[data-imagem-input]', `novas_variacoes[${index}][imagem]`, '[data-imagem-label]', `nova-imagem-${index}`]
        ];
        fields.forEach(([selector, name, labelSelector, id]) => {
          const input = card.querySelector(selector);
          input.name = name;
          input.id = id;
          card.querySelector(labelSelector).htmlFor = id;
        });
        card.querySelector('[data-remove-variation]').addEventListener('click', () => card.remove());
        watchImage(card);
        list.appendChild(card);
      });

      form.addEventListener('submit', (event) => {
        const combinations = new Set();
        for (const card of list.querySelectorAll('[data-variation]')) {
          const color = card.querySelector('[name$="[cor]"]').value.trim().toLocaleLowerCase('pt-BR');
          const size = card.querySelector('[name$="[tamanho]"]').value;
          if (!color || !size) continue;
          const key = JSON.stringify([color, size]);
          if (combinations.has(key)) {
            event.preventDefault();
            window.alert(`A variação ${color} / ${size} está duplicada.`);
            return;
          }
          combinations.add(key);
        }
      });
    })();
  </script>
</body>
</html>
