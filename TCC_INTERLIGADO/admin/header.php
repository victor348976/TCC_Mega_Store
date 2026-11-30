<?php
$paginaAdminAtiva = isset($paginaAdminAtiva) && is_string($paginaAdminAtiva)
    ? $paginaAdminAtiva
    : '';

$linksAdmin = [
    'produtos' => ['href' => 'index.php', 'label' => 'Produtos'],
    'cadastro' => ['href' => 'cadastro_produto.php', 'label' => 'Cadastrar produto'],
    'edicao' => ['href' => 'editar_produto.php', 'label' => 'Editar produtos'],
    'pedidos' => ['href' => 'usuarios.php', 'label' => 'Pedidos e usuários'],
];
?>
<header class="header">
  <div class="header__inner">
    <a href="index.php" class="logo"><b>MEGA</b><span>STORE</span></a>
    <ul class="nav">
      <?php foreach ($linksAdmin as $chave => $link): ?>
        <?php $ativo = $paginaAdminAtiva === $chave; ?>
        <li>
          <a href="<?= htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8') ?>" class="<?= $ativo ? 'on' : '' ?>"<?= $ativo ? ' aria-current="page"' : '' ?>>
            <?= htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
    <a href="../home/Tl_principal.php" class="user">Ver loja</a>
  </div>
</header>
