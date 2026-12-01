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
    <a href="../mega-store/perfil.php" class="user admin-profile-link" aria-label="Abrir perfil">
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="8" r="4"></circle>
        <path d="M4.5 21a7.5 7.5 0 0 1 15 0"></path>
      </svg>
      <span>Perfil</span>
    </a>
  </div>
</header>
<script src="../geral/js/cabecalho.js" defer></script>
