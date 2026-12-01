<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../geral/conexao.php';
require_once __DIR__ . '/../geral/validar_cpf.php';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../imagens_design/megastore_icon.png" type="image/png">
    <title>Finalizar compra</title>
    <link rel="stylesheet" href="finalizar.css">
    <link rel="stylesheet" href="../geral/css/cabecalho.css">
    <link rel="stylesheet" href="../geral/css/footer.css">
</head>
<body>

<?php
include __DIR__ . '/../geral/head.php';

if (!isset($_SESSION['id_usuario'])) {
    die("Você precisa estar logado para finalizar a compra.");
}

$id_usuario = (int) $_SESSION['id_usuario'];

$erro = "";
$pagamento = isset($_GET['pagamento']) ? (int) $_GET['pagamento'] : 0;

/* Recupera os IDs das variações selecionadas */
$ids = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ids = $_POST['itens'] ?? [];
} else {
    $ids = $_GET['itens'] ?? [];
}

if (!is_array($ids)) {
    $ids = [];
}

$ids = array_values(array_unique(array_filter(
    array_map('intval', $ids),
    function ($id) {
        return $id > 0;
    }
)));

/* Busca os produtos selecionados no carrinho */


function buscarItensCarrinho($con, $id_usuario, $ids)
{
    if (empty($ids)) {
        return [];
    }

    $ids = array_unique(array_map('intval', $ids));
    $listaIds = implode(',', $ids);

    $sql = "SELECT
    p.id_produto,
    p.id_categoria,
    p.nome_produto,
    p.preco,
                ct.nome_categoria,
                gen.nome_genero,
                vp.id_variacao,
                vp.cor,
                vp.tamanho,
                SUM(c.qtd_carrinho) AS qtd_carrinho,
                (
                    SELECT ip.caminho_imagem
                    FROM tb_imagem_produto ip
                    WHERE ip.id_variacao = vp.id_variacao
                    LIMIT 1
                ) AS imagem
            FROM tb_carrinho c
            INNER JOIN tb_variacao_produto vp
                ON vp.id_variacao = c.id_variacao
            INNER JOIN tb_produto p
                ON p.id_produto = vp.id_produto
            LEFT JOIN tb_categoria ct
                ON ct.id_categoria = p.id_categoria
            LEFT JOIN tb_genero gen
                ON gen.id_genero = p.id_genero
            WHERE c.id_usuario = ?
AND vp.id_variacao IN ($listaIds)
GROUP BY
    p.id_produto,
    p.id_categoria,
    p.nome_produto,
    p.preco,
    ct.nome_categoria,
    gen.nome_genero,
    vp.id_variacao,
    vp.cor,
    vp.tamanho";

    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id_usuario);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);
    $itens = mysqli_fetch_all($resultado, MYSQLI_ASSOC);

    mysqli_stmt_close($stmt);

    return $itens;
}



/* Carrega os dados do usuário */
$sqlUsuario = "SELECT nome_usuario, email, cpf, numero
               FROM tb_usuario
               WHERE id_usuario = ?";

$stmtUsuario = mysqli_prepare($con, $sqlUsuario);
mysqli_stmt_bind_param($stmtUsuario, "i", $id_usuario);
mysqli_stmt_execute($stmtUsuario);

$usuario = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmtUsuario)
);

mysqli_stmt_close($stmtUsuario);

/* Carrega o endereço mais recente */
$sqlEndereco = "SELECT *
                FROM tb_endereco
                WHERE id_usuario = ?
                ORDER BY id_endereco DESC
                LIMIT 1";

$stmtEndereco = mysqli_prepare($con, $sqlEndereco);
mysqli_stmt_bind_param($stmtEndereco, "i", $id_usuario);
mysqli_stmt_execute($stmtEndereco);

$endereco = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmtEndereco)
);

mysqli_stmt_close($stmtEndereco);

/* Valores iniciais dos campos */
$nome = $usuario['nome_usuario'] ?? '';
$email = $usuario['email'] ?? '';
$cpf = $usuario['cpf'] ?? '';
$telefone = $usuario['numero'] ?? '';

$rua = $endereco['rua'] ?? '';
$numero = $endereco['numero'] ?? '';
$bairro = $endereco['bairro'] ?? '';
$cidade = $endereco['cidade'] ?? '';
$estado = $endereco['estado'] ?? '';
$cep = $endereco['cep'] ?? '';
$complemento = $endereco['complemento'] ?? '';

$formaPagamento = 0;

/* Processamento da compra */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$pagamento) {

    /* Recupera os dados enviados */
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $cpf = preg_replace('/\D/', '', $_POST['cpf'] ?? '');
    $telefone = preg_replace('/\D/', '', $_POST['telefone'] ?? '');

    $rua = trim($_POST['rua'] ?? '');
    $numero = trim($_POST['numero'] ?? '');
    $bairro = trim($_POST['bairro'] ?? '');
    $cidade = trim($_POST['cidade'] ?? '');
    $estado = strtoupper(trim($_POST['estado'] ?? ''));
    $cep = preg_replace('/\D/', '', $_POST['cep'] ?? '');
    $complemento = trim($_POST['complemento'] ?? '');

    $formaPagamento = (int) ($_POST['forma_pagamento'] ?? 0);

echo "</pre>";
/* Validação dos dados pessoais */
$cpfAtual = preg_replace('/\D/', '', $usuario['cpf'] ?? '');
$cpfJaCadastrado = validarCPF($cpfAtual);

if ($nome === '') {
    $erro = "O nome está vazio.";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erro = "O e-mail não passou na validação.";
} elseif (!in_array(strlen($telefone), [10, 11])) {
    $erro = "O telefone possui " . strlen($telefone) . " dígitos. Foram recebidos: " . $telefone;
} elseif ($cpfJaCadastrado && $cpf !== $cpfAtual) {
    $erro = "O CPF já está cadastrado e não pode ser alterado.";
} elseif (!$cpfJaCadastrado && !validarCPF($cpf)) {
    $erro = "Informe um CPF válido.";
} else {
    $sql = "SELECT id_usuario
            FROM tb_usuario
            WHERE REPLACE(REPLACE(REPLACE(REPLACE(numero, '(', ''), ')', ''), '-', ''), ' ', '') = ?
            AND id_usuario <> ?
            LIMIT 1";

    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "si", $telefone, $id_usuario);
    mysqli_stmt_execute($stmt);

    $telefoneExistente = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($telefoneExistente) {
        $erro = "Este telefone já está cadastrado em outra conta.";
    }
}

    /* Validação do endereço */
if ($erro === '' && (
    $rua === '' ||
    !ctype_digit($numero) ||
    $bairro === '' ||
    $cidade === '' ||
    strlen($estado) !== 2 ||
    strlen($cep) !== 8
)) {
    $erro = "Confira os dados do endereço.";
}

/* Validação da forma de pagamento */
if ($erro === '' && !in_array($formaPagamento, [1, 2, 3, 4])) {
    $erro = "Selecione uma forma de pagamento válida.";
}

    /* Validação demonstrativa dos cartões */
if ($erro === '' && in_array($formaPagamento, [2, 3])) {

    $titular = trim($_POST['titular'] ?? '');
    $cartao = preg_replace('/\D/', '', $_POST['cartao'] ?? '');
    $validade = trim($_POST['validade'] ?? '');
    $cvv = preg_replace('/\D/', '', $_POST['cvv'] ?? '');

    if (
        $titular === '' ||
        strlen($cartao) !== 16 ||
        !preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $validade) ||
        !in_array(strlen($cvv), [3, 4])
    ) {
        $erro = "Confira os dados do cartão.";
    } else {
        [$mes, $ano] = explode('/', $validade);

        $anoCompleto = 2000 + (int) $ano;
        $dataValidade = $anoCompleto * 100 + (int) $mes;
        $dataAtual = (int) date('Y') * 100 + (int) date('m');

        if ($dataValidade < $dataAtual) {
            $erro = "O cartão está com a validade vencida.";
        }
    }
}

    /* Confere os produtos novamente no banco */
    if ($erro === '' && empty($ids)) {
        $erro = "Nenhum produto foi selecionado.";
    }

    $itens = [];

    if ($erro === '') {
        $itens = buscarItensCarrinho($con, $id_usuario, $ids);

       if (count($itens) !== count($ids)) {
    $erro = "Um ou mais produtos não estão mais disponíveis no carrinho.";
}
    }

    /* Calcula o total usando os valores do banco */
    $total = 0;

    foreach ($itens as $item) {
        $total += (float) $item['preco'] * (int) $item['qtd_carrinho'];
    }



    /* Salva a compra */
    if ($erro === '') {

        mysqli_begin_transaction($con);

        try {

            /* Atualiza os dados pessoais do usuário */
            $sql = "UPDATE tb_usuario
                    SET nome_usuario = ?,
                        email = ?,
                        cpf = ?,
                        numero = ?
                    WHERE id_usuario = ?";

            $stmt = mysqli_prepare($con, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "ssssi",
                $nome,
                $email,
                $cpf,
                $telefone,
                $id_usuario
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            /*
             * Cria um novo registro de endereço para esta compra.
             * Assim, o endereço utilizado em uma venda fica preservado.
             */
           /* Verifica se o endereço já está cadastrado */
$sql = "SELECT id_endereco, rua, numero, bairro, cidade,
               estado, cep, complemento
        FROM tb_endereco
        WHERE id_usuario = ?";

$stmt = mysqli_prepare($con, $sql);

mysqli_stmt_bind_param($stmt, "i", $id_usuario);
mysqli_stmt_execute($stmt);

$resultadoEnderecos = mysqli_stmt_get_result($stmt);

$id_endereco = null;

$numeroEndereco = (int) $numero;

while ($enderecoCadastrado = mysqli_fetch_assoc($resultadoEnderecos)) {

    if (
        strcasecmp(trim($enderecoCadastrado['rua']), $rua) === 0 &&
        (int) $enderecoCadastrado['numero'] === $numeroEndereco &&
        strcasecmp(trim($enderecoCadastrado['bairro']), $bairro) === 0 &&
        strcasecmp(trim($enderecoCadastrado['cidade']), $cidade) === 0 &&
        strtoupper(trim($enderecoCadastrado['estado'])) === $estado &&
        preg_replace('/\D/', '', $enderecoCadastrado['cep']) === $cep &&
        strcasecmp(trim($enderecoCadastrado['complemento'] ?? ''), $complemento) === 0
    ) {
        $id_endereco = (int) $enderecoCadastrado['id_endereco'];
        break;
    }
}

mysqli_stmt_close($stmt);

/* Se não encontrou um endereço igual, cadastra um novo */
if ($id_endereco === null) {

    $sql = "INSERT INTO tb_endereco
            (id_usuario, rua, numero, bairro, cidade,
             estado, cep, complemento)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($con, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "isisssss",
        $id_usuario,
        $rua,
        $numeroEndereco,
        $bairro,
        $cidade,
        $estado,
        $cep,
        $complemento
    );

    mysqli_stmt_execute($stmt);

    $id_endereco = mysqli_insert_id($con);

    mysqli_stmt_close($stmt);
}

            /* Registra a venda */
            $dataPedido = date('Y-m-d');
            $statusVenda = "Aguardando pagamento";

            $sql = "INSERT INTO tb_venda
                    (id_usuario, id_endereco, data_pedido,
                     status_venda, valor_total)
                    VALUES (?, ?, ?, ?, ?)";

            $stmt = mysqli_prepare($con, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "iissd",
                $id_usuario,
                $id_endereco,
                $dataPedido,
                $statusVenda,
                $total
            );

            mysqli_stmt_execute($stmt);

            $id_venda = mysqli_insert_id($con);

            mysqli_stmt_close($stmt);

            /* Registra cada produto da venda */
            $sql = "INSERT INTO tb_produto_venda
                    (id_venda, id_variacao, quantidade, preco_unitario)
                    VALUES (?, ?, ?, ?)";

            $stmtProduto = mysqli_prepare($con, $sql);

            foreach ($itens as $item) {

                $id_variacao = (int) $item['id_variacao'];
                $quantidade = (int) $item['qtd_carrinho'];
                $precoUnitario = (float) $item['preco'];

                mysqli_stmt_bind_param(
                    $stmtProduto,
                    "iiid",
                    $id_venda,
                    $id_variacao,
                    $quantidade,
                    $precoUnitario
                );

                mysqli_stmt_execute($stmtProduto);
            }

            mysqli_stmt_close($stmtProduto);

            /* Registra o pagamento como pendente */
$statusPagamento = 0;
$dataPagamento = null;

$sql = "INSERT INTO tb_pagamento
        (id_venda, id_forma_pagamento,
         status_pagamento, data_pagamento)
        VALUES (?, ?, ?, ?)";

$stmtPagamento = mysqli_prepare($con, $sql);

mysqli_stmt_bind_param(
    $stmtPagamento,
    "iiis",
    $id_venda,
    $formaPagamento,
    $statusPagamento,
    $dataPagamento
);

mysqli_stmt_execute($stmtPagamento);
mysqli_stmt_close($stmtPagamento);

            /* Remove somente os produtos comprados do carrinho */
            $listaIds = implode(',', $ids);

            $sql = "DELETE FROM tb_carrinho
                    WHERE id_usuario = ?
                    AND id_variacao IN ($listaIds)";

            $stmt = mysqli_prepare($con, $sql);

            mysqli_stmt_bind_param($stmt, "i", $id_usuario);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            mysqli_commit($con);

           header("Location: finalizar_compra.php?pagamento=" . $id_venda);
            exit;

        }  catch (Throwable $e) {

    mysqli_rollback($con);

    $erro = "Erro ao finalizar compra: " . $e->getMessage();
}
    }
}

$dadosPagamento = null;

if ($pagamento > 0) {

    $sql = "SELECT
            v.id_venda,
            v.status_venda,
            v.valor_total,
            v.data_pedido,
            pg.id_forma_pagamento,
            u.nome_usuario,
            u.email,
            u.cpf,
            u.numero,
            e.rua,
            e.numero AS numero_endereco,
            e.bairro,
            e.cidade,
            e.estado,
            e.cep,
            e.complemento
        FROM tb_venda v
        INNER JOIN tb_pagamento pg
            ON pg.id_venda = v.id_venda
        INNER JOIN tb_usuario u
            ON u.id_usuario = v.id_usuario
        INNER JOIN tb_endereco e
            ON e.id_endereco = v.id_endereco
        WHERE v.id_venda = ?
        AND v.id_usuario = ?
        LIMIT 1";

    $stmt = mysqli_prepare($con, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $pagamento,
        $id_usuario
    );

    mysqli_stmt_execute($stmt);

    $dadosPagamento = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    $produtosPagamento = [];

    if ($dadosPagamento) {
        $sqlProdutos = "SELECT pv.quantidade,
                               pv.preco_unitario,
                               p.nome_produto,
                               vp.cor,
                               vp.tamanho
                        FROM tb_produto_venda pv
                        INNER JOIN tb_variacao_produto vp
                            ON vp.id_variacao = pv.id_variacao
                        INNER JOIN tb_produto p
                            ON p.id_produto = vp.id_produto
                        WHERE pv.id_venda = ?";

        $stmtProdutos = mysqli_prepare($con, $sqlProdutos);
        mysqli_stmt_bind_param($stmtProdutos, "i", $pagamento);
        mysqli_stmt_execute($stmtProdutos);
        $produtosPagamento = mysqli_fetch_all(
            mysqli_stmt_get_result($stmtProdutos),
            MYSQLI_ASSOC
        );
        mysqli_stmt_close($stmtProdutos);
    }
}

/* Busca os produtos para exibição */
$itens = [];

if (!$pagamento && !empty($ids)) {
        $itens = buscarItensCarrinho($con, $id_usuario, $ids);
}

$total = 0;

foreach ($itens as $item) {
    $total += (float) $item['preco'] * (int) $item['qtd_carrinho'];
}

?>

<style>
    .checkout {
        display: grid;
        grid-template-columns: 1.5fr 0.8fr;
        gap: 30px;
        max-width: 1250px;
        margin: 40px auto;
        padding: 20px;
    }

    .checkout h2 {
        margin-bottom: 20px;
    }

    .checkout-section {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 10px;
        padding: 25px;
        margin-bottom: 20px;
    }

    .checkout-section h3 {
        margin-bottom: 20px;
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
    }

    .campo {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .campo.completo {
        grid-column: 1 / -1;
    }

    .campo label {
        font-size: 14px;
        font-weight: 600;
    }

    .campo input,
    .campo select {
        width: 100%;
        padding: 12px;
        border: 1px solid #ccc;
        border-radius: 6px;
        font-size: 14px;
        box-sizing: border-box;
    }

    .pagamento-opcoes {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-bottom: 20px;
    }

    .pagamento-opcoes label {
        border: 1px solid #ccc;
        border-radius: 7px;
        padding: 15px;
        cursor: pointer;
    }

    .pagamento-opcoes input {
        margin-right: 8px;
    }

    .dados-cartao {
        display: none;
        margin-top: 20px;
    }

    .produto-resumo {
        display: flex;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid #eee;
    }

    .produto-resumo img {
        width: 75px;
        height: 90px;
        object-fit: cover;
        border-radius: 5px;
    }

    .produto-resumo p {
        margin: 4px 0;
        font-size: 13px;
    }

    .resumo {
        position: sticky;
        top: 20px;
        height: fit-content;
    }

    .resumo-total {
        display: flex;
        justify-content: space-between;
        font-size: 18px;
        font-weight: bold;
        margin: 20px 0;
    }

    .btn-finalizar {
        width: 100%;
        padding: 15px;
        border: none;
        border-radius: 7px;
        background: #222;
        color: white;
        font-size: 15px;
        font-weight: bold;
        cursor: pointer;
    }

    .btn-finalizar:hover {
        background: #444;
    }

    .mensagem-erro {
        max-width: 1200px;
        margin: 20px auto;
        padding: 15px;
        background: #ffe5e5;
        color: #a00000;
        border-radius: 6px;
    }

    .sucesso {
        max-width: 700px;
        margin: 70px auto;
        padding: 35px;
        text-align: center;
        border: 1px solid #ddd;
        border-radius: 10px;
    }

    .sucesso h2 {
        margin-bottom: 15px;
    }

    @media (max-width: 800px) {
        .checkout {
            grid-template-columns: 1fr;
        }

        .resumo {
            position: static;
        }
    }

    @media (max-width: 500px) {
        .form-grid {
            grid-template-columns: 1fr;
        }

        .campo.completo {
            grid-column: auto;
        }
    }
</style>


<?php if ($pagamento && $dadosPagamento): ?>
       <?php if (strtoupper(trim($dadosPagamento['status_venda'])) === 'PAGO'): ?>

    <div class="sucesso">

        <h2 style="color: green;">Pagamento confirmado!</h2>

        <p>Seu pagamento foi aprovado pelo administrador.</p>

        <p>Obrigado por comprar na Mega Store!</p>

        <p>Você será redirecionado para o carrinho em alguns segundos.</p>

        <a href="carrinho.php">
            Voltar ao carrinho
        </a>

    </div>

    <script>
        setTimeout(function () {
            window.location.href = "carrinho.php";
        }, 5000);
    </script>

<?php else: ?>
    <div class="sucesso">

        <h2>Pedido registrado!</h2>

        <p>
            Número do pedido:
            <strong>#<?= $pagamento ?></strong>
        </p>

        <p>
            Total:
            <strong>
                R$ <?= number_format(
                    $dadosPagamento['valor_total'],
                    2,
                    ',',
                    '.'
                ) ?>
            </strong>
        </p>

        <p>
            Status:
            <strong>Aguardando pagamento</strong>
        </p>

        <?php if ((int) $dadosPagamento['id_forma_pagamento'] === 4): ?>

            <h3>Pagamento via PIX</h3>

            <p>Escaneie o QR Code abaixo para realizar o pagamento.</p>

            <img
                src="qrcode.png"
                alt="QR Code PIX"
                style="width:250px; max-width:100%; margin:20px auto;"
            >

            <p><strong>PIX copia e cola:</strong></p>

            <textarea
                id="codigoPix"
                readonly
                style="width:100%; min-height:100px; padding:10px;"
            >00020126330014BR.GOV.BCB.PIX01114473877680052040000530398654041.005802BR5920VICTOR LUIZ BERNARDO6009SAO PAULO6226052241nmOhpINneWuHcZOUNAq26304E41F</textarea>

            <button
                type="button"
                onclick="copiarPix()"
                class="btn-finalizar"
                style="margin-top:10px;"
            >
                Copiar código PIX
            </button>

            <p style="font-size:13px; margin-top:15px;">
                Após realizar o pagamento, aguarde a confirmação
                do administrador da loja.
            </p>

        <?php elseif ((int) $dadosPagamento['id_forma_pagamento'] === 1): ?>

            <?php
            $vencimentoBoleto = date('Y-m-d', strtotime('+3 days'));
            $cpfBoleto = preg_replace('/\D/', '', $dadosPagamento['cpf'] ?? '');

            if (strlen($cpfBoleto) === 11) {
                $cpfFormatado = substr($cpfBoleto, 0, 3) . '.'
                    . substr($cpfBoleto, 3, 3) . '.'
                    . substr($cpfBoleto, 6, 3) . '-'
                    . substr($cpfBoleto, 9, 2);
            } else {
                $cpfFormatado = $dadosPagamento['cpf'] ?: 'Não informado';
            }

            $cepBoleto = preg_replace('/\D/', '', $dadosPagamento['cep'] ?? '');
            $cepFormatado = strlen($cepBoleto) === 8
                ? substr($cepBoleto, 0, 5) . '-' . substr($cepBoleto, 5, 3)
                : 'Não informado';

            $sequencia = str_pad((string) $pagamento, 10, '0', STR_PAD_LEFT);
            $valorCentavos = (int) round(((float) $dadosPagamento['valor_total']) * 100);
            $codigoLivre = $sequencia . str_pad((string) $valorCentavos, 10, '0', STR_PAD_LEFT);

            $linhaDigitavel = substr($codigoLivre, 0, 5) . '.'
                . substr($codigoLivre, 5, 5) . ' '
                . substr($codigoLivre, 10, 5) . '.'
                . substr($codigoLivre, 15, 6) . ' '
                . substr($codigoLivre, 21, 5) . '.'
                . substr($codigoLivre, 26, 6) . ' '
                . substr($codigoLivre, 32, 1) . ' '
                . str_pad((string) $valorCentavos, 14, '0', STR_PAD_LEFT);

            $barcode = str_pad($codigoLivre . str_pad((string) $valorCentavos, 14, '0', STR_PAD_LEFT), 44, '0');
            ?>

            <style>
                .boleto-area {
                    width: 100%;
                    max-width: 820px;
                    margin: 20px auto 0;
                    background: #fff;
                    color: #111;
                    border: 1px solid #222;
                    text-align: left;
                    font-family: Arial, Helvetica, sans-serif;
                }

                .boleto-cabecalho {
                    display: grid;
                    grid-template-columns: 150px 1fr 150px;
                    align-items: center;
                    min-height: 70px;
                    border-bottom: 2px solid #111;
                }

                .boleto-logo,
                .boleto-banco,
                .boleto-vencimento {
                    padding: 10px;
                }

                .boleto-logo {
                    font-size: 22px;
                    font-weight: 800;
                    border-right: 1px solid #111;
                }

                .boleto-banco {
                    text-align: center;
                    font-size: 20px;
                    font-weight: 800;
                }

                .boleto-vencimento {
                    text-align: right;
                    border-left: 1px solid #111;
                }

                .boleto-grade {
                    display: grid;
                    grid-template-columns: 2fr 1fr 1fr;
                    border-bottom: 1px solid #111;
                }

                .boleto-campo {
                    min-height: 55px;
                    padding: 7px 10px;
                    border-right: 1px solid #111;
                }

                .boleto-campo:last-child {
                    border-right: none;
                }

                .boleto-campo small {
                    display: block;
                    margin-bottom: 3px;
                    font-size: 9px;
                    text-transform: uppercase;
                }

                .boleto-campo strong {
                    font-size: 13px;
                }

                .boleto-itens {
                    border-bottom: 1px solid #111;
                }

                .boleto-item {
                    display: grid;
                    grid-template-columns: 1fr 90px 90px;
                    gap: 8px;
                    padding: 8px 10px;
                    border-bottom: 1px solid #ddd;
                    font-size: 12px;
                }

                .boleto-item:last-child {
                    border-bottom: none;
                }

                .boleto-dados {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    border-bottom: 1px solid #111;
                }

                .boleto-dados .boleto-campo {
                    border-bottom: 1px solid #111;
                }

                .boleto-instrucoes {
                    display: grid;
                    grid-template-columns: 2fr 1fr;
                    min-height: 110px;
                }

                .boleto-instrucoes div {
                    padding: 10px;
                    border-right: 1px solid #111;
                    font-size: 12px;
                }

                .boleto-instrucoes div:last-child {
                    border-right: none;
                    text-align: right;
                }

                .linha-digitavel-boleto {
                    padding: 12px 10px 5px;
                    font-family: 'Courier New', monospace;
                    font-size: 16px;
                    font-weight: 700;
                    text-align: center;
                    word-break: break-word;
                }

                .codigo-barras {
                    height: 72px;
                    margin: 8px 12px 10px;
                    background: repeating-linear-gradient(
                        90deg,
                        #111 0,
                        #111 2px,
                        #fff 2px,
                        #fff 4px,
                        #111 4px,
                        #111 5px,
                        #fff 5px,
                        #fff 8px
                    );
                }

                .boleto-acoes {
                    display: flex;
                    justify-content: center;
                    gap: 10px;
                    margin-top: 15px;
                }

                .boleto-acoes button,
                .boleto-acoes a {
                    display: inline-block;
                    padding: 12px 18px;
                    border: 1px solid #222;
                    border-radius: 6px;
                    background: #222;
                    color: #fff;
                    font-size: 14px;
                    text-decoration: none;
                    cursor: pointer;
                }

                @media (max-width: 600px) {
                    .boleto-cabecalho {
                        grid-template-columns: 100px 1fr;
                    }

                    .boleto-vencimento {
                        grid-column: 1 / -1;
                        border-left: none;
                        border-top: 1px solid #111;
                    }

                    .boleto-grade,
                    .boleto-dados,
                    .boleto-instrucoes {
                        grid-template-columns: 1fr;
                    }

                    .boleto-campo,
                    .boleto-instrucoes div {
                        border-right: none;
                        border-bottom: 1px solid #111;
                    }

                    .boleto-item {
                        grid-template-columns: 1fr;
                    }
                }

                @media print {
                    body * {
                        visibility: hidden;
                    }

                    .boleto-area,
                    .boleto-area * {
                        visibility: visible;
                    }

                    .boleto-area {
                        position: absolute;
                        left: 0;
                        top: 0;
                        width: 100%;
                        max-width: none;
                        border: 1px solid #000;
                    }

                    .boleto-acoes {
                        display: none;
                    }
                }
            </style>

            <h3>Boleto bancário</h3>

            <div class="boleto-area" id="boletoImpresso">
                <div class="boleto-cabecalho">
                    <div class="boleto-logo">MEGA STORE</div>
                    <div class="boleto-banco">Bancário | 237-2</div>
                    <div class="boleto-vencimento">
                        <small>Vencimento</small><br>
                        <strong><?= date('d/m/Y', strtotime($vencimentoBoleto)) ?></strong>
                    </div>
                </div>

                <div class="boleto-grade">
                    <div class="boleto-campo">
                        <small>Beneficiário</small>
                        <strong>Mega Store Comércio de Produtos Ltda.</strong>
                    </div>
                    <div class="boleto-campo">
                        <small>Nosso número</small>
                        <strong><?= $sequencia ?></strong>
                    </div>
                    <div class="boleto-campo">
                        <small>Valor do documento</small>
                        <strong>R$ <?= number_format((float) $dadosPagamento['valor_total'], 2, ',', '.') ?></strong>
                    </div>
                </div>

                <div class="boleto-dados">
                    <div class="boleto-campo">
                        <small>Pagador</small>
                        <strong><?= htmlspecialchars($dadosPagamento['nome_usuario']) ?></strong>
                    </div>
                    <div class="boleto-campo">
                        <small>CPF / CNPJ</small>
                        <strong><?= htmlspecialchars($cpfFormatado) ?></strong>
                    </div>
                    <div class="boleto-campo">
                        <small>Endereço</small>
                        <strong>
                            <?= htmlspecialchars($dadosPagamento['rua'] . ', ' . $dadosPagamento['numero_endereco'] . ', ' . $dadosPagamento['bairro']) ?>
                        </strong>
                    </div>
                    <div class="boleto-campo">
                        <small>Cidade / Estado / CEP</small>
                        <strong>
                            <?= htmlspecialchars($dadosPagamento['cidade'] . ' - ' . $dadosPagamento['estado'] . ' | CEP ' . $cepFormatado) ?>
                        </strong>
                    </div>
                </div>

                <div class="boleto-itens">
                    <?php foreach ($produtosPagamento as $produto): ?>
                        <div class="boleto-item">
                            <div>
                                <strong><?= htmlspecialchars($produto['nome_produto']) ?></strong>
                                <?= ($produto['cor'] !== '' ? ' — Cor: ' . htmlspecialchars($produto['cor']) : '') ?>
                                <?= ($produto['tamanho'] !== '' ? ' — Tam.: ' . htmlspecialchars($produto['tamanho']) : '') ?>
                            </div>
                            <div>Qtd.: <?= (int) $produto['quantidade'] ?></div>
                            <div>R$ <?= number_format((float) $produto['preco_unitario'] * (int) $produto['quantidade'], 2, ',', '.') ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="boleto-instrucoes">
                    <div>
                        <strong>Instruções:</strong><br>
                        Após o vencimento, este boleto não poderá ser utilizado para pagamento.<br>
                        Pedido: #<?= (int) $pagamento ?>
                    </div>
                    <div>
                        <small>(=) Valor cobrado</small><br>
                        <strong>R$ <?= number_format((float) $dadosPagamento['valor_total'], 2, ',', '.') ?></strong>
                    </div>
                </div>

                <div class="linha-digitavel-boleto">
                    <?= htmlspecialchars($linhaDigitavel) ?>
                </div>
                <div class="codigo-barras" title="<?= htmlspecialchars($barcode) ?>"></div>
            </div>

            <div class="boleto-acoes">
                <button type="button" onclick="window.print()">Imprimir boleto</button>
            </div>

        <?php endif; ?>

    </div>

<?php endif; ?>

<?php elseif ($pagamento): ?>

    <div class="sucesso">
        <h2>Pedido não encontrado</h2>
        <p>Não foi possível localizar esse pedido.</p>
    </div>


<?php elseif (empty($itens)): ?>

    <div class="sucesso">
        <h2>Nenhum produto selecionado</h2>
        <p>Volte ao carrinho e selecione os produtos que deseja comprar.</p>
    </div>

<?php else: ?>

    <?php if ($erro !== ''): ?>
        <div class="mensagem-erro">
            <?= htmlspecialchars($erro) ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="checkout">

        <div>

            <h2>Finalizar compra</h2>

            <?php foreach ($ids as $id): ?>
                <input
                    type="hidden"
                    name="itens[]"
                    value="<?= (int) $id ?>"
                >
            <?php endforeach; ?>

            <!-- DADOS PESSOAIS -->
            <section class="checkout-section">

                <h3>Dados pessoais</h3>

                <div class="form-grid">

                    <div class="campo completo">
                        <div class="campo completo">
    <label>Nome completo</label>
    <input
        type="text"
        name="nome"
        value="<?= htmlspecialchars($nome) ?>"
        required
    >
</div>
    <label>CPF</label>
    <input
        type="text"
        name="cpf"
        value="<?= htmlspecialchars($cpf) ?>"
        maxlength="11"
        placeholder="Somente números"
        <?= validarCPF($usuario['cpf'] ?? '') ? 'readonly' : '' ?>
        required
    >

    <?php if (validarCPF($usuario['cpf'] ?? '')): ?>
        <small>CPF já cadastrado e validado. Não é possível alterá-lo.</small>
    <?php endif; ?>
</div>

                    <div class="campo">
                        <label>E-mail</label>
                        <input
                            type="email"
                            name="email"
                            value="<?= htmlspecialchars($email) ?>"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label>Telefone</label>
                    <input
                        type="text"
                        name="telefone"
                        value="<?= htmlspecialchars($telefone) ?>"
                        maxlength="11"
                        required
                    >
                </div>

                </div>

            </section>

            <!-- ENDEREÇO -->
            <section class="checkout-section">

                <h3>Endereço de entrega</h3>

                <div class="form-grid">

                    <div class="campo completo">
                        <label>Rua</label>
                        <input
                            type="text"
                            name="rua"
                            id="rua"
                            value="<?= htmlspecialchars($rua) ?>"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label>Número</label>
                        <input
                            type="number"
                            name="numero"
                            id="numero"
                            value="<?= htmlspecialchars((string) $numero) ?>"
                            min="1"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label>Bairro</label>
                        <input
                            type="text"
                            name="bairro"
                            id="bairro"
                            value="<?= htmlspecialchars($bairro) ?>"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label>Cidade</label>
                        <input
                            type="text"
                            name="cidade"
                            id="cidade"
                            value="<?= htmlspecialchars($cidade) ?>"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label>Estado</label>
                        <input
                            type="text"
                            name="estado"
                            id="estado"
                            value="<?= htmlspecialchars($estado) ?>"
                            maxlength="2"
                            placeholder="SP"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label>CEP</label>
                        <input
                            type="text"
                            name="cep"
                            id="cep"
                            value="<?= htmlspecialchars($cep) ?>"
                            maxlength="8"
                            placeholder="Somente números"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label>Complemento</label>
                        <input
                            type="text"
                            name="complemento"
                            value="<?= htmlspecialchars($complemento) ?>"
                        >
                    </div>

                </div>

            </section>

            <!-- PAGAMENTO -->
            <section class="checkout-section">

                <h3>Forma de pagamento</h3>

                <div class="pagamento-opcoes">


    <label>
        <input
            type="radio"
            name="forma_pagamento"
            value="4"
            <?= $formaPagamento === 4 ? 'checked' : '' ?>
            required
        >
        PIX
    </label>

    <label>
        <input
            type="radio"
            name="forma_pagamento"
            value="1"
            <?= $formaPagamento === 1 ? 'checked' : '' ?>
        >
        Boleto
    </label>

    <label>
        <input
            type="radio"
            name="forma_pagamento"
            value="2"
            <?= $formaPagamento === 2 ? 'checked' : '' ?>
        >
        Cartão de crédito
    </label>

    <label>
        <input
            type="radio"
            name="forma_pagamento"
            value="3"
            <?= $formaPagamento === 3 ? 'checked' : '' ?>
        >
        Cartão de débito
    </label>

</div>


                <div class="dados-cartao" id="dadosCartao">

                    <div class="form-grid">

                        <div class="campo completo">
                            <label>Nome do titular</label>
                            <input
                                type="text"
                                name="titular"
                                id="titular"
                                placeholder="Nome impresso no cartão"
                            >
                        </div>

                        <div class="campo completo">
                            <label>Número do cartão</label>
                            <input
                                type="text"
                                name="cartao"
                                id="cartao"
                                maxlength="19"
                                placeholder="0000 0000 0000 0000"
                            >
                        </div>

                        <div class="campo">
                            <label>Validade</label>
                            <input
                                type="text"
                                name="validade"
                                id="validade"
                                maxlength="5"
                                placeholder="MM/AA"
                            >
                        </div>

                        <div class="campo">
                            <label>CVV</label>
                            <input
                                type="password"
                                name="cvv"
                                id="cvv"
                                maxlength="4"
                                placeholder="000"
                            >
                        </div>

                    </div>

                    <p style="font-size: 12px; margin-top: 15px;">
                        Pagamento demonstrativo. Os dados do cartão não
                        serão armazenados.
                    </p>

                </div>

            </section>

        </div>

        <!-- RESUMO -->
        <aside class="checkout-section resumo">

            <h3>Resumo do pedido</h3>

            <?php foreach ($itens as $item): ?>

                <div class="produto-resumo">

                    <?php if (!empty($item['imagem'])): ?>
                        <img
                            src="../produtos/uploads/<?= htmlspecialchars($item['imagem']) ?>"
                            alt="Produto"
                        >
                    <?php endif; ?>

                    <div>

                        <strong>
                            <?= htmlspecialchars($item['nome_produto']) ?>
                        </strong>

                        <?php $isTecido = (int)$item['id_categoria'] === 13; ?>

<p>
    <?= htmlspecialchars($item['nome_categoria'] ?? '') ?>
    <?= $isTecido ? '' :  '- ' . htmlspecialchars($item['nome_genero']) ?>
</p>

<p>
    Cor: <?= htmlspecialchars($item['cor']) ?>

    <?php if (!$isTecido): ?>
        | Tamanho: <?= htmlspecialchars($item['tamanho']) ?>
    <?php endif; ?>
</p>

<p>
    <?= $isTecido ? 'Metragem (metros):' : 'Quantidade:' ?>
    <?= (int)$item['qtd_carrinho'] ?>
</p>

<p>
    R$ <?= number_format(
        $item['preco'],
        2,
        ',',
        '.'
    ) ?>
    <?= $isTecido ? '/ metro' : '' ?>
</p>

<strong>
    R$ <?= number_format(
        $item['preco'] * $item['qtd_carrinho'],
        2,
        ',',
        '.'
    ) ?>
</strong>

                    </div>

                </div>

            <?php endforeach; ?>

            <div class="resumo-total">
                <span>Total</span>

                <span>
                    R$ <?= number_format($total, 2, ',', '.') ?>
                </span>
            </div>

            <button type="submit" class="btn-finalizar">
                Confirmar compra
            </button>

        </aside>

    </form>

<?php endif; ?>
<script>
const opcoesPagamento = document.querySelectorAll(
    'input[name="forma_pagamento"]'
);

const dadosCartao = document.getElementById('dadosCartao');

const camposCartao = [
    document.getElementById('titular'),
    document.getElementById('cartao'),
    document.getElementById('validade'),
    document.getElementById('cvv')
];

function atualizarPagamento() {
    const selecionado = document.querySelector(
        'input[name="forma_pagamento"]:checked'
    );

    const usaCartao = selecionado &&
        ['2', '3'].includes(selecionado.value);

    if (dadosCartao) {
        dadosCartao.style.display = usaCartao ? 'block' : 'none';
    }

    camposCartao.forEach(campo => {
        if (campo) {
            campo.required = !!usaCartao;
        }
    });
}

opcoesPagamento.forEach(opcao => {
    opcao.addEventListener('change', atualizarPagamento);
});

atualizarPagamento();

function copiarPix() {
    const campo = document.getElementById('codigoPix');

    campo.select();
    campo.setSelectionRange(0, 99999);

    navigator.clipboard.writeText(campo.value)
        .then(() => alert('Código PIX copiado!'))
        .catch(() => {
            document.execCommand('copy');
            alert('Código PIX copiado!');
        });
}

const campoCartao = document.getElementById('cartao');

if (campoCartao) {
    campoCartao.addEventListener('input', function () {
        let numero = this.value.replace(/\D/g, '').slice(0, 16);
        this.value = numero.replace(/(\d{4})(?=\d)/g, '$1 ');
    });
}

const campoValidade = document.getElementById('validade');

if (campoValidade) {
    campoValidade.addEventListener('input', function () {
        let valor = this.value.replace(/\D/g, '').slice(0, 4);

        if (valor.length > 2) {
            valor = valor.slice(0, 2) + '/' + valor.slice(2);
        }

        this.value = valor;
    });
}

const campoCvv = document.getElementById('cvv');

if (campoCvv) {
    campoCvv.addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').slice(0, 4);
    });
}


const campoCEP = document.getElementById('cep');

if (campoCEP) {
    campoCEP.addEventListener('input', function () {

        let cep = this.value.replace(/\D/g, '').slice(0, 8);
        this.value = cep;

        if (cep.length === 8) {

            fetch(`https://viacep.com.br/ws/${cep}/json/`)
                .then(resposta => resposta.json())
                .then(dados => {

                    if (dados.erro) {
                        alert('CEP não encontrado.');
                        return;
                    }

                    document.getElementById('rua').value = dados.logradouro || '';
                    document.getElementById('bairro').value = dados.bairro || '';
                    document.getElementById('cidade').value = dados.localidade || '';
                    document.getElementById('estado').value = dados.uf || '';

                    document.getElementById('numero').focus();

                })
                .catch(() => {
                    alert('Não foi possível consultar o CEP.');
                });
        }
    });
}
</script>
<?php include __DIR__ . '/../geral/footer.php'; ?>
</body>
</html>