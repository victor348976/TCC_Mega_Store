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
$pagamento = isset($_GET['pagamento']) ? (int) $_GET['pagamento'] : 0;

$tituloPagamento = 'Finalizar compra';
$urlVoltarPagamento = 'javascript:history.back()';

if (!isset($_SESSION['id_usuario'])) {
    die("Você precisa estar logado para finalizar a compra.");
}

$id_usuario = (int) $_SESSION['id_usuario'];

$erro = "";

/* Simulação de pagamento via PIX ou boleto */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['simular_pagamento'])
) {
    $idVenda = (int) ($_POST['id_venda'] ?? 0);

    $sql = "SELECT v.id_venda, pg.id_forma_pagamento
            FROM tb_venda v
            INNER JOIN tb_pagamento pg
                ON pg.id_venda = v.id_venda
            WHERE v.id_venda = ?
            AND v.id_usuario = ?
            AND v.status_venda <> 'PAGO'
            AND pg.id_forma_pagamento IN (1, 4)
            LIMIT 1";

    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $idVenda, $id_usuario);
    mysqli_stmt_execute($stmt);

    $vendaPendente = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    if ($vendaPendente) {
        mysqli_begin_transaction($con);

        try {
            $statusVenda = 'PAGO';
            $statusPagamento = 1;
            $dataPagamento = date('Y-m-d H:i:s');

            
/* Atualiza o status da venda uma única vez */
$sql = "UPDATE tb_venda
        SET status_venda = ?
        WHERE id_venda = ?
        AND id_usuario = ?
        AND status_venda <> 'PAGO'";

$stmt = mysqli_prepare($con, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "sii",
    $statusVenda,
    $idVenda,
    $id_usuario
);

mysqli_stmt_execute($stmt);

if (mysqli_stmt_affected_rows($stmt) !== 1) {
    throw new Exception("Este pagamento já foi confirmado ou não pode ser atualizado.");
}

mysqli_stmt_close($stmt);


/* Busca os produtos da venda */
$sql = "SELECT id_variacao, quantidade
        FROM tb_produto_venda
        WHERE id_venda = ?";

$stmt = mysqli_prepare($con, $sql);

mysqli_stmt_bind_param($stmt, "i", $idVenda);
mysqli_stmt_execute($stmt);

$resultadoProdutos = mysqli_stmt_get_result($stmt);
$produtosVenda = mysqli_fetch_all($resultadoProdutos, MYSQLI_ASSOC);

mysqli_stmt_close($stmt);

if (empty($produtosVenda)) {
    throw new Exception("Não foram encontrados produtos nesta venda.");
}


/* Desconta do estoque os produtos comprados */
$sqlEstoque = "UPDATE tb_variacao_produto
               SET estoque = estoque - ?
               WHERE id_variacao = ?
               AND estoque >= ?";

$stmtEstoque = mysqli_prepare($con, $sqlEstoque);

foreach ($produtosVenda as $produto) {

    $idVariacao = (int) $produto['id_variacao'];
    $quantidade = (int) $produto['quantidade'];

    if ($quantidade <= 0) {
        throw new Exception("Quantidade inválida em um dos produtos.");
    }

    mysqli_stmt_bind_param(
        $stmtEstoque,
        "iii",
        $quantidade,
        $idVariacao,
        $quantidade
    );

    mysqli_stmt_execute($stmtEstoque);

    if (mysqli_stmt_affected_rows($stmtEstoque) !== 1) {
        throw new Exception(
            "Estoque insuficiente para confirmar o pagamento. Variação: " . $idVariacao
        );
    }
}

mysqli_stmt_close($stmtEstoque);

/* Atualiza o status do pagamento */
$sql = "UPDATE tb_pagamento
        SET status_pagamento = ?,
            data_pagamento = ?
        WHERE id_venda = ?";

$stmt = mysqli_prepare($con, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "isi",
    $statusPagamento,
    $dataPagamento,
    $idVenda
);

mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);


/* Remove do carrinho somente os produtos desta venda */
$sql = "DELETE c
        FROM tb_carrinho c
        INNER JOIN tb_produto_venda pv
            ON pv.id_variacao = c.id_variacao
        WHERE c.id_usuario = ?
        AND pv.id_venda = ?";

$stmt = mysqli_prepare($con, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $id_usuario,
    $idVenda
);

mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);


/* Confirma todas as alterações */
mysqli_commit($con);

/* Redireciona para a confirmação do pedido */
header("Location: finalizar_compra.php?pagamento=" . $idVenda);
exit;


        } catch (Throwable $e) {
            mysqli_rollback($con);
            $erro = "Erro ao simular pagamento: " . $e->getMessage();
        }
    } else {
        $erro = "Não foi possível simular este pagamento.";
    }
}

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

/* Encaminha cartão para a etapa de pagamento */
if ($erro === '' && in_array($formaPagamento, [2, 3])) {

    $_SESSION['checkout_cartao'] = [
        'id_usuario' => $id_usuario,
        'itens' => $ids,
        'nome' => $nome,
        'email' => $email,
        'cpf' => $cpf,
        'telefone' => $telefone,
        'rua' => $rua,
        'numero' => $numero,
        'bairro' => $bairro,
        'cidade' => $cidade,
        'estado' => $estado,
        'cep' => $cep,
        'complemento' => $complemento,
        'forma_pagamento' => $formaPagamento
    ];

    header("Location: Pagamento_cartao.php");
    exit;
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
            pg.parcelas,
            pg.taxa_juros,
            pg.data_pagamento,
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

if ($dadosPagamento) {

    $formaPagamentoAtual = (int) $dadosPagamento['id_forma_pagamento'];

    if ($formaPagamentoAtual === 4) {
        $tituloPagamento = 'Pagamento com PIX';
    } elseif ($formaPagamentoAtual === 1) {
        $tituloPagamento = 'Pagamento com boleto';
    } elseif ($formaPagamentoAtual === 2) {
        $tituloPagamento = 'Pagamento com cartão de crédito';
    } elseif ($formaPagamentoAtual === 3) {
        $tituloPagamento = 'Pagamento com cartão de débito';
    }
}

    $produtosPagamento = [];

    if ($dadosPagamento) {
        $sqlProdutos = "SELECT
                    pv.quantidade,
                    pv.preco_unitario,
                    p.nome_produto,
                    p.id_categoria,
                    vp.cor,
                    vp.tamanho,
                    (
                        SELECT ip.caminho_imagem
                        FROM tb_imagem_produto ip
                        WHERE ip.id_variacao = vp.id_variacao
                        LIMIT 1
                    ) AS imagem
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
require_once __DIR__ . '/../geral/head_pagamento.php'; ?>
<script>
if (window.location.search.includes('pagamento=')) {
    history.replaceState(null, '', window.location.href);
}
</script>
<?php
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
        background: var(--white);
        color: var(--black);
        border: 1px solid var(--line);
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
        border: 1px solid var(--line);
        border-radius: 6px;
        background: var(--white);
        color: var(--black);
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

    /* CONFIRMAÇÃO DO PEDIDO */

.confirmacao {
    max-width: 1100px;
    margin: 65px auto 90px;
    padding: 0 25px;
    color: var(--black);
}

.confirmacao-topo {
    text-align: center;
    margin-bottom: 45px;
}

.confirmacao-icone {
    width: 68px;
    height: 68px;
    border: 1px solid var(--black);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 22px;
    font-size: 30px;
    font-weight: 300;
}

.confirmacao-topo small {
    display: block;
    color: var(--gray-500);
    font-size: 10px;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 12px;
}

.confirmacao-topo h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(30px, 5vw, 43px);
    font-weight: 400;
    margin-bottom: 12px;
}

.confirmacao-topo p {
    color: var(--gray-600);
    font-size: 14px;
    line-height: 1.7;
}

.confirmacao-conteudo {
    display: grid;
    grid-template-columns: 1.5fr .8fr;
    gap: 25px;
    align-items: start;
}

.confirmacao-bloco {
    background: var(--white);
    color: var(--black);
    border: 1px solid var(--line);
    padding: 28px;
    margin-bottom: 20px;
}

.confirmacao-bloco h2 {
    font-family: 'Playfair Display', serif;
    font-size: 21px;
    font-weight: 400;
    margin-bottom: 22px;
}

.confirmacao-dados {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
}

.confirmacao-dado small {
    display: block;
    color: var(--gray-500);
    font-size: 9px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    margin-bottom: 7px;
}

.confirmacao-dado strong {
    font-size: 13px;
    font-weight: 500;
}

.status-pedido {
    display: inline-block;
    padding: 8px 12px;
    background: #f1f1f1;
    color: #333;
    font-size: 11px;
    letter-spacing: .5px;
}

.status-pedido.pago {
    background: #edf5ef;
    color: #315d3b;
}

.item-confirmacao {
    display: grid;
    grid-template-columns: 85px 1fr auto;
    gap: 17px;
    align-items: center;
    padding: 17px 0;
    border-bottom: 1px solid var(--line);
}

.item-confirmacao:last-child {
    border-bottom: none;
}

.item-confirmacao img {
    width: 85px;
    height: 105px;
    object-fit: cover;
    background: #f5f5f5;
}

.item-confirmacao h3 {
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 8px;
}

.item-confirmacao p {
    color: var(--gray-600);
    font-size: 11px;
    margin: 5px 0;
}

.item-confirmacao-valor {
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
}

.confirmacao-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid var(--line);
    margin-top: 20px;
    padding-top: 20px;
    font-size: 14px;
}

.confirmacao-total strong {
    font-size: 21px;
    font-weight: 600;
}

.confirmacao-endereco {
    color: var(--gray-600);
    font-size: 13px;
    line-height: 1.9;
}

.confirmacao-pagamento {
    color: var(--gray-600);
    font-size: 13px;
    line-height: 1.9;
}

.confirmacao-acoes {
    display: flex;
    justify-content: center;
    gap: 12px;
    margin-top: 35px;
    flex-wrap: wrap;
}

.confirmacao-acoes a {
    padding: 14px 23px;
    text-decoration: none;
    font-size: 11px;
    letter-spacing: 1px;
    text-transform: uppercase;
    border: 1px solid var(--black);
    background: var(--black);
    color: var(--white);
    transition: .3s;
}

.confirmacao-acoes a:hover {
    background: transparent;
    color: var(--black);
}

.confirmacao-acoes a.secundario {
    background: transparent;
    color: var(--black);
}

.confirmacao-acoes a.secundario:hover {
    background: var(--black);
    color: var(--white);
}


/* POP-UP DE SIMULAÇÃO DE PAGAMENTO */

.carregamento-pagamento {
    position: fixed;
    inset: 0;
    z-index: 99999;
    display: none;
    align-items: center;
    justify-content: center;
    background: rgba(0, 0, 0, 0.65);
    backdrop-filter: blur(4px);
}

.carregamento-pagamento.ativo {
    display: flex;
}

.carregamento-conteudo {
    width: 90%;
    max-width: 380px;
    padding: 40px 30px;
    background: var(--white);
    color: var(--black);
    text-align: center;
    border-radius: 12px;
    box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
    animation: aparecerPagamento .3s ease;
}

.carregamento-spinner {
    width: 48px;
    height: 48px;
    margin: 0 auto 25px;
    border: 3px solid var(--line);
    border-top-color: var(--black);
    border-radius: 50%;
    animation: girarPagamento .8s linear infinite;
}

.carregamento-conteudo h2 {
    font-size: 20px;
    font-weight: 500;
    margin-bottom: 10px;
}

.carregamento-conteudo p {
    color: var(--gray-500);
    font-size: 13px;
    line-height: 1.6;
}
/* ESTIMATIVA DE ENTREGA */

.estimativa-entrega {
    display: flex;
    align-items: flex-start;
    gap: 16px;
    background: var(--white);
    color: var(--black);
    border: 1px solid var(--line);
}

.entrega-icone {
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--black);
    border-radius: 50%;
    font-size: 23px;
}

.entrega-conteudo {
    flex: 1;
}

.entrega-conteudo small {
    display: block;
    color: var(--gray-500);
    font-size: 9px;
    letter-spacing: 1.8px;
    margin-bottom: 9px;
}

.entrega-conteudo h2 {
    font-family: 'Playfair Display', serif;
    font-size: 19px;
    font-weight: 400;
    line-height: 1.4;
    margin-bottom: 8px;
}

.entrega-conteudo p {
    color: var(--gray-600);
    font-size: 12px;
    margin-bottom: 8px;
    line-height: 1.5;
}

.entrega-conteudo span {
    display: block;
    color: var(--gray-500);
    font-size: 10px;
    line-height: 1.5;
}
@keyframes girarPagamento {
    to {
        transform: rotate(360deg);
    }
}

@keyframes aparecerPagamento {
    from {
        opacity: 0;
        transform: translateY(10px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}


@media (max-width: 800px) {
    .confirmacao-conteudo {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 500px) {
    .confirmacao {
        margin-top: 35px;
        padding: 0 15px;
    }

    .confirmacao-bloco {
        padding: 20px;
    }

    .confirmacao-dados {
        grid-template-columns: 1fr;
    }

    .item-confirmacao {
        grid-template-columns: 65px 1fr;
        gap: 12px;
    }

    .item-confirmacao img {
        width: 65px;
        height: 85px;
    }

    .item-confirmacao-valor {
        grid-column: 2;
    }
}

    @media (max-width: 800px) {
        .checkout {
            grid-template-columns: 1fr;
            gap: 20px;
            margin: 20px auto;
            padding: 16px;
        }

        .resumo {
            position: static;
        }
    }

    @media (max-width: 560px) {
        .checkout-section {
            padding: 18px 16px;
        }

        .pagamento-opcoes {
            grid-template-columns: 1fr;
        }

        .form-grid {
            grid-template-columns: 1fr;
        }

        .campo.completo {
            grid-column: auto;
        }

        .confirmacao-acoes {
            flex-direction: column;
        }

        .confirmacao-acoes a {
            width: 100%;
            text-align: center;
        }
    }
    /* Ícone de pagamento aprovado */

.carregamento-sucesso {
    width: 58px;
    height: 58px;
    margin: 0 auto 25px;
    border: 2px solid #315d3b;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #315d3b;
    font-size: 34px;
    font-weight: 400;
    animation: aparecerPagamento .3s ease;
}

.carregamento-sucesso::after {
    content: "✓";
}
</style>

<?php if ($pagamento && $dadosPagamento): ?>

<?php
$statusPago = strtoupper(trim($dadosPagamento['status_venda'])) === 'PAGO';
$forma = (int) $dadosPagamento['id_forma_pagamento'];
$mostrarResumo = $statusPago;
/* Estimativa de entrega: 6 a 8 dias após a confirmação do pagamento */

$dataEntregaInicial = null;
$dataEntregaFinal = null;

if ($statusPago && !empty($dadosPagamento['data_pagamento'])) {

    $dataPagamentoConfirmado = new DateTime(
        $dadosPagamento['data_pagamento']
    );

    $dataEntregaInicial = clone $dataPagamentoConfirmado;
    $dataEntregaFinal = clone $dataPagamentoConfirmado;

    $dataEntregaInicial->modify('+6 days');
    $dataEntregaFinal->modify('+8 days');
}
$nomeForma = [
    1 => 'Boleto bancário',
    2 => 'Cartão de crédito',
    3 => 'Cartão de débito',
    4 => 'PIX'
][$forma] ?? 'Não informado';

$parcelasPedido = (int) ($dadosPagamento['parcelas'] ?? 1);
$taxaPedido = (float) ($dadosPagamento['taxa_juros'] ?? 0);
$totalPedido = (float) $dadosPagamento['valor_total'];

$valorParcela = $parcelasPedido > 0
    ? $totalPedido / $parcelasPedido
    : $totalPedido;

$dataFormatada = date(
    'd/m/Y',
    strtotime($dadosPagamento['data_pedido'])
);
?>

<main class="confirmacao">

    <header class="confirmacao-topo">

        <div class="confirmacao-icone">
            <?= $statusPago ? '✓' : '…' ?>
        </div>

        <small>MEGA STORE · Nº PEDIDO #<?= (int) $pagamento ?></small>

        <h1>
            <?= $statusPago
                ? 'Pagamento confirmado!'
                : 'Pedido realizado com sucesso!' ?>
        </h1>

        <p>
            <?= $statusPago
                ? 'Seu pagamento foi aprovado. Obrigado por escolher a Mega Store.'
                : 'Recebemos seu pedido! Assim que o pagamento for confirmado, iniciaremos o processamento.' ?>
        </p>

    </header>
<?php if ($mostrarResumo): ?>
    <div class="confirmacao-conteudo">

        <div>

            <section class="confirmacao-bloco">

                <h2>Detalhes do pedido</h2>

                <div class="confirmacao-dados">

                    <div class="confirmacao-dado">
                        <small>Número do pedido</small>
                        <strong>#<?= (int) $pagamento ?></strong>
                    </div>

                    <div class="confirmacao-dado">
                        <small>Data do pedido</small>
                        <strong><?= $dataFormatada ?></strong>
                    </div>

                    <div class="confirmacao-dado">
                        <small>Forma de pagamento</small>
                        <strong><?= htmlspecialchars($nomeForma) ?></strong>
                    </div>

                    <div class="confirmacao-dado">
                        <small>Status do pagamento</small>
                        <span class="status-pedido <?= $statusPago ? 'pago' : '' ?>">
                            <?= $statusPago ? 'Pagamento aprovado' : 'Aguardando pagamento' ?>
                        </span>
                    </div>

                </div>

            </section>

            <section class="confirmacao-bloco">

                <h2>Produtos do pedido</h2>

                <?php foreach ($produtosPagamento as $produto): ?>

                    <?php
                    $isTecido = (int) $produto['id_categoria'] === 13;
                    $quantidadeProduto = (int) $produto['quantidade'];
                    $precoProduto = (float) $produto['preco_unitario'];
                    ?>

                    <div class="item-confirmacao">

                        <?php if (!empty($produto['imagem'])): ?>
                            <img
                                src="../produtos/uploads/<?= htmlspecialchars($produto['imagem']) ?>"
                                alt="<?= htmlspecialchars($produto['nome_produto']) ?>"
                            >
                        <?php else: ?>
                            <div style="width:85px;height:105px;background:#f5f5f5;"></div>
                        <?php endif; ?>

                        <div>

                            <h3>
                                <?= htmlspecialchars($produto['nome_produto']) ?>
                            </h3>

                            <p>
                                Cor: <?= htmlspecialchars($produto['cor'] ?? 'Não informada') ?>
                            </p>

                            <?php if (!$isTecido): ?>
                                <p>
                                    Tamanho: <?= htmlspecialchars($produto['tamanho'] ?? 'Não informado') ?>
                                </p>
                            <?php endif; ?>

                            <p>
                                <?= $isTecido ? 'Metragem:' : 'Quantidade:' ?>
                                <?= $quantidadeProduto ?>
                                <?= $isTecido ? 'metros' : 'unidades' ?>
                            </p>

                            <p>
                                Valor unitário:
                                R$ <?= number_format($precoProduto, 2, ',', '.') ?>
                                <?= $isTecido ? '/ metro' : '' ?>
                            </p>

                        </div>

                        <div class="item-confirmacao-valor">
                            R$ <?= number_format(
                                $precoProduto * $quantidadeProduto,
                                2,
                                ',',
                                '.'
                            ) ?>
                        </div>

                    </div>

                <?php endforeach; ?>

                <div class="confirmacao-total">
                    <span>Total do pedido</span>
                    <strong>
                        R$ <?= number_format($totalPedido, 2, ',', '.') ?>
                    </strong>
                </div>

            </section>

        </div>

        <aside>

            <section class="confirmacao-bloco">

                <h2>Endereço de entrega</h2>

                <div class="confirmacao-endereco">

                    <strong><?= htmlspecialchars($dadosPagamento['nome_usuario']) ?></strong><br>

                    <?= htmlspecialchars($dadosPagamento['rua']) ?>,
                    <?= htmlspecialchars($dadosPagamento['numero_endereco']) ?><br>

                    <?= htmlspecialchars($dadosPagamento['bairro']) ?><br>

                    <?= htmlspecialchars($dadosPagamento['cidade']) ?> -
                    <?= htmlspecialchars($dadosPagamento['estado']) ?><br>

                    CEP: <?= htmlspecialchars($dadosPagamento['cep']) ?>

                    <?php if (!empty($dadosPagamento['complemento'])): ?>
                        <br>Complemento:
                        <?= htmlspecialchars($dadosPagamento['complemento']) ?>
                    <?php endif; ?>

                </div>

            </section>
<?php if ($statusPago && $dataEntregaInicial && $dataEntregaFinal): ?>

    <section class="confirmacao-bloco estimativa-entrega">

        <div class="entrega-icone">⌖</div>

        <div class="entrega-conteudo">

            <small>PREVISÃO DE ENTREGA</small>

            <h2>
                <?= $dataEntregaInicial->format('d') ?>
                a
                <?= $dataEntregaFinal->format('d') ?>
                de
                <?php
                $meses = [
                    1 => 'janeiro',
                    2 => 'fevereiro',
                    3 => 'março',
                    4 => 'abril',
                    5 => 'maio',
                    6 => 'junho',
                    7 => 'julho',
                    8 => 'agosto',
                    9 => 'setembro',
                    10 => 'outubro',
                    11 => 'novembro',
                    12 => 'dezembro'
                ];

                echo $meses[(int) $dataEntregaFinal->format('n')];
                ?>
                de <?= $dataEntregaFinal->format('Y') ?>
            </h2>

            <p>
                Seu pedido deverá chegar dentro deste período.
            </p>


        </div>

    </section>

<?php endif; ?>
            <section class="confirmacao-bloco">

                <h2>Informações do pagamento</h2>

                <div class="confirmacao-pagamento">

                    <strong><?= htmlspecialchars($nomeForma) ?></strong><br>

                    <?php if ($forma === 2): ?>

                        <?= $parcelasPedido ?>x de
                        R$ <?= number_format($valorParcela, 2, ',', '.') ?><br>

                        Juros:
                        <?= number_format($taxaPedido, 2, ',', '.') ?>%

                    <?php elseif ($forma === 3): ?>

                        Pagamento à vista no débito.

                    <?php elseif ($forma === 4): ?>

                        Pagamento via PIX.

                    <?php elseif ($forma === 1): ?>

                        Pagamento via boleto bancário.

                    <?php endif; ?>

                    <br><br>

                    <span class="status-pedido <?= $statusPago ? 'pago' : '' ?>">
                        <?= $statusPago ? 'Pagamento aprovado' : 'Pagamento pendente' ?>
                    </span>

                </div>

            </section>

        </aside>

       </div>
<?php endif; ?>

    <?php if (!$statusPago && $forma === 4): ?>

        <section class="confirmacao-bloco" style="max-width:550px;margin:25px auto;">

            <h2>Pagamento via PIX</h2>

            <p style="color:var(--gray-600);font-size:13px;margin-bottom:15px;">
                Escaneie o QR Code ou copie o código abaixo para realizar o pagamento.
            </p>

            <img
                src="qrcode.png"
                alt="QR Code PIX"
                style="display:block;width:250px;max-width:100%;margin:20px auto;"
            >

            <label for="codigoPix"><strong>PIX copia e cola</strong></label>

            <textarea
                id="codigoPix"
                readonly
                style="width:100%;min-height:100px;padding:10px;margin-top:10px;box-sizing:border-box;"
            >00020126330014BR.GOV.BCB.PIX01114473877680052040000530398654041.005802BR5920VICTOR LUIZ BERNARDO6009SAO PAULO6226052241nmOhpINneWuHcZOUNAq26304E41F</textarea>

            <button
                type="button"
                onclick="copiarPix()"
                class="btn-finalizar"
                style="margin-top:10px;"
            >
                Copiar código PIX
            </button>

            <p style="font-size:13px;color:var(--gray-600);margin-top:15px;">
                Após realizar o pagamento, aguarde a confirmação do administrador da loja.
            </p>

<form method="POST"
      action="finalizar_compra.php?pagamento=<?= (int) $pagamento ?>"
      onsubmit="return iniciarSimulacaoPagamento(this)">

    <input type="hidden" name="id_venda" value="<?= (int) $pagamento ?>">
    <input type="hidden" name="simular_pagamento" value="1">

    <button type="submit" class="btn-finalizar" style="margin-top:15px;">
        Simular pagamento
    </button>

</form>

        </section>

    <?php elseif (!$statusPago && $forma === 1): ?>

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
        $valorCentavos = (int) round($totalPedido * 100);
        $codigoLivre = $sequencia . str_pad((string) $valorCentavos, 10, '0', STR_PAD_LEFT);

        $linhaDigitavel = substr($codigoLivre, 0, 5) . '.'
            . substr($codigoLivre, 5, 5) . ' '
            . substr($codigoLivre, 10, 5) . '.'
            . substr($codigoLivre, 15, 6) . ' '
            . substr($codigoLivre, 21, 5) . '.'
            . substr($codigoLivre, 26, 6) . ' '
            . substr($codigoLivre, 32, 1) . ' '
            . str_pad((string) $valorCentavos, 14, '0', STR_PAD_LEFT);

        $barcode = str_pad(
            $codigoLivre . str_pad((string) $valorCentavos, 14, '0', STR_PAD_LEFT),
            44,
            '0'
        );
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

            .boleto-acoes button {
                padding: 12px 18px;
                border: 1px solid #222;
                border-radius: 6px;
                background: #222;
                color: #fff;
                font-size: 14px;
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

                .linha-digitavel-boleto {
                    font-size: 13px;
                }

                .boleto-acoes {
                    flex-direction: column;
                }

                .boleto-acoes button {
                    width: 100%;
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

        <section class="confirmacao-bloco" style="margin-top:25px;">

            <h2>Boleto bancário</h2>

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
                        <strong>R$ <?= number_format($totalPedido, 2, ',', '.') ?></strong>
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

                            <div>
                                R$ <?= number_format(
                                    (float) $produto['preco_unitario'] * (int) $produto['quantidade'],
                                    2,
                                    ',',
                                    '.'
                                ) ?>
                            </div>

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
                        <strong>R$ <?= number_format($totalPedido, 2, ',', '.') ?></strong>
                    </div>
                </div>

                <div class="linha-digitavel-boleto">
                    <?= htmlspecialchars($linhaDigitavel) ?>
                </div>

                <div class="codigo-barras" title="<?= htmlspecialchars($barcode) ?>"></div>

            </div>

            
<div class="boleto-acoes">

    <button type="button" onclick="window.print()">
        Imprimir boleto
    </button>

    <form method="POST"
          action="finalizar_compra.php?pagamento=<?= (int) $pagamento ?>"
          onsubmit="return iniciarSimulacaoPagamento(this)">

        <input type="hidden" name="id_venda" value="<?= (int) $pagamento ?>">
        <input type="hidden" name="simular_pagamento" value="1">

        <button type="submit">
            Simular pagamento
        </button>

    </form>

</div>


        </section>

    <?php endif; ?>

    <?php if ($statusPago): ?>

    <div class="confirmacao-acoes">
        <a href="../mega-store/index.php">Continuar comprando</a>
        <a href="carrinho.php" class="secundario">Voltar ao carrinho</a>
    </div>

<?php endif; ?>

<div class="carregamento-pagamento" id="carregamentoPagamento">

    <div class="carregamento-conteudo">

        <div class="carregamento-spinner" id="iconeCarregamento"></div>

        <h2 id="tituloCarregamento">Processando pagamento</h2>

        <p id="textoCarregamento">
            Estamos validando seu pagamento.
            Aguarde um instante...
        </p>

    </div>

</div>

</main>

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

    <div class="campo completo">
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
function iniciarSimulacaoPagamento(formulario) {

    const carregamento = document.getElementById('carregamentoPagamento');
    const icone = document.getElementById('iconeCarregamento');
    const titulo = document.getElementById('tituloCarregamento');
    const texto = document.getElementById('textoCarregamento');
    const botao = formulario.querySelector('button[type="submit"]');

    if (!carregamento) {
        return true;
    }

    carregamento.classList.add('ativo');

    if (botao) {
        botao.disabled = true;
        botao.textContent = 'Processando...';
    }

    setTimeout(function () {

        icone.className = 'carregamento-sucesso';

        titulo.textContent = 'Pagamento aprovado!';

        texto.textContent = 'Tudo certo! Estamos finalizando seu pedido...';

    }, 3500);

    setTimeout(function () {
        formulario.submit();
    }, 5000);

    return false;
}
</script>
<?php include __DIR__ . '/../geral/footer.php'; ?>
</body>
</html>