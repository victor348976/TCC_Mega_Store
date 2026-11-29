<header class="store-header">
    <a class="store-brand" href="../mega-store/index.php" aria-label="MEGA STORE - página inicial">
        <span class="store-brand-name">MEGA</span>
        <span class="store-brand-subtitle">STORE</span>
    </a>

    <nav class="store-navigation" aria-label="Menu principal">
        <a href="../mega-store/feminino.php">Feminino</a>
        <a href="../mega-store/masculino.php">Masculino</a>
        <a href="../mega-store/infantil.php">Infantil</a>
        <a href="../mega-store/calcados.php">Calçados</a>
        <a href="../mega-store/acessorios.php">Acessórios</a>
        <a href="../mega-store/tecidos.php">Tecidos</a>
        <a href="../SOBRENOS/sobre_nos.php">Sobre</a>
        <a href="../mega-store/contato.php">Contato</a>
    </nav>

    <div class="store-header-tools">
        <a class="store-icon-link" href="../mega-store/index.php#destaques" aria-label="Buscar produtos">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="11" cy="11" r="7"></circle>
                <path d="m16 16 4 4"></path>
            </svg>
        </a>
        <a class="store-icon-link" href="../carrinho/carrinho.php" aria-label="Carrinho">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M5 8h14l-1 13H6L5 8Z"></path>
                <path d="M9 8V6a3 3 0 0 1 6 0v2"></path>
            </svg>
            <span class="store-cart-count">0</span>
        </a>
        <?php if (!empty($_SESSION['id_usuario'])): ?>
            <a class="store-icon-link" href="../mega-store/perfil.php" aria-label="Meu perfil">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="8" r="3.5"></circle>
                    <path d="M5 21c.5-4 3-6 7-6s6.5 2 7 6"></path>
                </svg>
            </a>
        <?php else: ?>
            <a class="store-account-link" href="../auth/Cadastro_mega_store.php?modo=login">Login</a>
        <?php endif; ?>
    </div>

    <button class="store-menu-toggle" type="button" aria-label="Abrir menu" aria-expanded="false">
        <span></span><span></span><span></span>
    </button>
</header>
<script src="../mega-store/assets/js/menu.js" defer></script>
