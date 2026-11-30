<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexao.php';

$totalCarrinho = 0;

if (!empty($_SESSION['id_usuario'])) {
    $id_usuario = (int) $_SESSION['id_usuario'];

    $sqlCarrinho = "SELECT COALESCE(SUM(qtd_carrinho), 0) AS total
                    FROM tb_carrinho
                    WHERE id_usuario = ?";

    $stmtCarrinho = mysqli_prepare($con, $sqlCarrinho);

    if ($stmtCarrinho) {
        mysqli_stmt_bind_param($stmtCarrinho, "i", $id_usuario);
        mysqli_stmt_execute($stmtCarrinho);

        $resultadoCarrinho = mysqli_stmt_get_result($stmtCarrinho);
        $dadosCarrinho = mysqli_fetch_assoc($resultadoCarrinho);

        $totalCarrinho = (int) $dadosCarrinho['total'];

        mysqli_stmt_close($stmtCarrinho);
    }
}
?>
 <header id='main-header' class='header'>
        <div class='header__inner'>
            <!-- Logo -->
            <a href='../home/Tl_principal.php' class='header__logo' id='logo'>
                <span class='header__logo-text'>MEGA</span>
                <span class='header__logo-sub'>STORE</span>
            </a>

            <!-- Nav Links -->
            <nav class='header__nav' id='main-nav' aria-label='Navegação principal'>
                <ul class='header__nav-list'>
                    <li><a href='../mega-store/masculino.php' class='header__nav-link'>Masculino</a></li>
                    <li><a href='../mega-store/feminino.php' class='header__nav-link'>Feminino</a></li>
                    <li><a href='../mega-store/infantil.php' class='header__nav-link'>Infantil</a></li>
                    <li><a href='../mega-store/calcados.php' class='header__nav-link'>Calçados</a></li>
                    <li><a href='../mega-store/acessorios.php' class='header__nav-link'>Acessórios</a></li>
                </ul>
            </nav>

            <!-- Icons -->
            <div class='header__icons'>
                <button class='header__icon-btn' id='perfil-btn' aria-label='Perfil'>
                    <!-- Cart SVG -->
                    <a href='../carrinho/carrinho.php'><svg xmlns='http://www.w3.org/2000/svg' width='20' height='20' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round'>
                        <path d='M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z'></path>
                        <line x1='3' y1='6' x2='21' y2='6'></line>
                        <path d='M16 10a4 4 0 0 1-8 0'></path>
                    </svg></a>
                    <span class="header__cart-count" id="cart-count">
                        <?= $totalCarrinho ?>
                    </span>
                </button>

                <a
                    class="header__favorite-link"
                    href="<?= !empty($_SESSION['id_usuario']) ? '../mega-store/favoritos.php' : '../auth/Cadastro_mega_store.php?modo=login' ?>"
                    aria-label="Favoritos"
                    title="Favoritos"
                >
                    <img src="../imagens_design/img_nsalvo.png" alt="Favoritos" width="20" height="20">
                </a>

                    <button class='header__icon-btn' id='cart-btn' aria-label='Carrinho'>
                    <?php if (!empty($_SESSION['id_usuario'])) { ?>
        <a href="../mega-store/perfil.php" class="header__icon-btn header__account-link">
            @PERFIL
        </a>
    <?php } else { ?>
        <a href="../auth/Cadastro_mega_store.php" class="header__icon-btn header__account-link">
            CADASTRE-SE
        </a>
    <?php } ?>
                    </button>
            </div>
        </div>
        <!-- Mobile Nav Overlay -->
        <div class='mobile-nav' id='mobile-nav'>
            <ul class='mobile-nav__list'>
                <li><a href='../mega-store' class='mobile-nav__link'>Coleções</a></li>
                <li><a href='#tecidos' class='mobile-nav__link'>Tecidos</a></li>
                <li><a href='#sobre' class='mobile-nav__link'>Sobre</a></li>
                <li><a href='../mega-store/contato.php' class='mobile-nav__link'>Contato</a></li>
            </ul>
        </div>
    </header>
