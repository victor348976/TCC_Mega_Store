
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../geral/conexao.php';

if (
    !isset($_SESSION['id_usuario']) ||
    !isset($_SESSION['checkout_cartao']) ||
    (int) $_SESSION['checkout_cartao']['id_usuario'] !== (int) $_SESSION['id_usuario']
) {
    header("Location: finalizar_compra.php");
    exit;
}

$checkout = $_SESSION['checkout_cartao'];
$id_usuario = (int) $_SESSION['id_usuario'];
$formaPagamento = (int) $checkout['forma_pagamento'];

if (!in_array($formaPagamento, [2, 3], true)) {
    header("Location: finalizar_compra.php");
    exit;
}

$erro = "";
$parcelas = 1;
$taxaJuros = 0;

/* Taxas aplicadas sobre o valor total da compra */
$taxasParcelamento = [
    1 => 0,
    2 => 0,
    3 => 0,
    4 => 2,
    5 => 3,
    6 => 4,
    7 => 5,
    8 => 6,
    9 => 7,
    10 => 8,
    11 => 9,
    12 => 10
];

/* Recupera os IDs das variações selecionadas */
$ids = $checkout['itens'] ?? [];

if (!is_array($ids) || empty($ids)) {
    unset($_SESSION['checkout_cartao']);
    header("Location: carrinho.php");
    exit;
}

$ids = array_values(array_unique(array_filter(
    array_map('intval', $ids),
    function ($id) {
        return $id > 0;
    }
)));

if (empty($ids)) {
    unset($_SESSION['checkout_cartao']);
    header("Location: carrinho.php");
    exit;
}

/* Busca novamente os produtos no carrinho */
function buscarItensCartao($con, $id_usuario, $ids)
{
    $listaIds = implode(',', array_map('intval', $ids));

    $sql = "SELECT
                vp.id_variacao,
                vp.cor,
                vp.tamanho,
                p.nome_produto,
                p.preco,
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
            WHERE c.id_usuario = ?
            AND vp.id_variacao IN ($listaIds)
            GROUP BY
                vp.id_variacao,
                vp.cor,
                vp.tamanho,
                p.nome_produto,
                p.preco";

    $stmt = mysqli_prepare($con, $sql);

    if (!$stmt) {
        throw new Exception("Não foi possível consultar o carrinho.");
    }

    mysqli_stmt_bind_param($stmt, "i", $id_usuario);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);
    $itens = mysqli_fetch_all($resultado, MYSQLI_ASSOC);

    mysqli_stmt_close($stmt);

    return $itens;
}
/* Processa a confirmação da demonstração */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {

    if ($_POST['acao'] !== 'confirmar_cartao') {
        $erro = "Ação inválida.";
    } else {

        $parcelas = (int) ($_POST['parcelas'] ?? 1);

        if ($formaPagamento === 3) {
            $parcelas = 1;
        }

        if (
            ($formaPagamento === 2 && !isset($taxasParcelamento[$parcelas])) ||
            ($formaPagamento === 3 && $parcelas !== 1)
        ) {
            $erro = "Selecione uma quantidade de parcelas válida.";
        }

        if ($erro === '') {

            mysqli_begin_transaction($con);

            try {

                /* Confere os produtos e seus valores no banco */
                $itens = buscarItensCartao($con, $id_usuario, $ids);

                if (count($itens) !== count($ids)) {
                    throw new Exception("Um ou mais produtos não estão mais disponíveis no carrinho.");
                }

                /* Calcula o total original */
                $totalOriginal = 0;
                
                foreach ($itens as $item) {
                    $totalOriginal +=
                        (float) $item['preco'] *
                        (int) $item['qtd_carrinho'];
                }

                /* Aplica os juros somente no crédito */
                $taxaJuros = $formaPagamento === 2
                    ? (float) $taxasParcelamento[$parcelas]
                    : 0;

                $totalFinal = round(
                    $totalOriginal * (1 + ($taxaJuros / 100)),
                    2
                );
                /* Atualiza os dados pessoais */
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
                    $checkout['nome'],
                    $checkout['email'],
                    $checkout['cpf'],
                    $checkout['telefone'],
                    $id_usuario
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                /* Verifica se o endereço já existe */
                $sql = "SELECT id_endereco, rua, numero, bairro,
                               cidade, estado, cep, complemento
                        FROM tb_endereco
                        WHERE id_usuario = ?";

                $stmt = mysqli_prepare($con, $sql);
                mysqli_stmt_bind_param($stmt, "i", $id_usuario);
                mysqli_stmt_execute($stmt);

                $resultadoEnderecos = mysqli_stmt_get_result($stmt);

                $id_endereco = null;
                $numeroEndereco = (int) $checkout['numero'];

                while ($endereco = mysqli_fetch_assoc($resultadoEnderecos)) {

                    if (
                        strcasecmp(trim($endereco['rua']), $checkout['rua']) === 0 &&
                        (int) $endereco['numero'] === $numeroEndereco &&
                        strcasecmp(trim($endereco['bairro']), $checkout['bairro']) === 0 &&
                        strcasecmp(trim($endereco['cidade']), $checkout['cidade']) === 0 &&
                        strtoupper(trim($endereco['estado'])) === $checkout['estado'] &&
                        preg_replace('/\D/', '', $endereco['cep']) === $checkout['cep'] &&
                        strcasecmp(trim($endereco['complemento'] ?? ''), $checkout['complemento']) === 0
                    ) {
                        $id_endereco = (int) $endereco['id_endereco'];
                        break;
                    }
                }

                mysqli_stmt_close($stmt);

                /* Cadastra o endereço caso ainda não exista */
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
                        $checkout['rua'],
                        $numeroEndereco,
                        $checkout['bairro'],
                        $checkout['cidade'],
                        $checkout['estado'],
                        $checkout['cep'],
                        $checkout['complemento']
                    );

                    mysqli_stmt_execute($stmt);
                    $id_endereco = mysqli_insert_id($con);

                    mysqli_stmt_close($stmt);
                }

                /* Registra a venda */
                $dataPedido = date('Y-m-d');
                $statusVenda = "PAGO";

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
                    $totalFinal
                );

                mysqli_stmt_execute($stmt);

                $id_venda = mysqli_insert_id($con);

                mysqli_stmt_close($stmt);

                /* Registra os produtos da venda */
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

/* Desconta do estoque os produtos comprados */
$sqlEstoque = "UPDATE tb_variacao_produto
               SET estoque = estoque - ?
               WHERE id_variacao = ?
               AND estoque >= ?";

$stmtEstoque = mysqli_prepare($con, $sqlEstoque);

if (!$stmtEstoque) {
    throw new Exception("Não foi possível preparar a atualização do estoque.");
}

foreach ($itens as $item) {

    $id_variacao = (int) $item['id_variacao'];
    $quantidade = (int) $item['qtd_carrinho'];

    mysqli_stmt_bind_param(
        $stmtEstoque,
        "iii",
        $quantidade,
        $id_variacao,
        $quantidade
    );

    mysqli_stmt_execute($stmtEstoque);

    if (mysqli_stmt_affected_rows($stmtEstoque) !== 1) {
        mysqli_stmt_close($stmtEstoque);
        throw new Exception(
            "Estoque insuficiente para um ou mais produtos do pedido."
        );
    }
}

mysqli_stmt_close($stmtEstoque);


                /* Registra o pagamento e o parcelamento */
                $statusPagamento = 1;
                $dataPagamento = date('Y-m-d');

                $sql = "INSERT INTO tb_pagamento
                        (id_venda, id_forma_pagamento,
                         status_pagamento, data_pagamento,
                         parcelas, taxa_juros)
                        VALUES (?, ?, ?, ?, ?, ?)";

                $stmtPagamento = mysqli_prepare($con, $sql);

                mysqli_stmt_bind_param(
                    $stmtPagamento,
                    "iiisid",
                    $id_venda,
                    $formaPagamento,
                    $statusPagamento,
                    $dataPagamento,
                    $parcelas,
                    $taxaJuros
                );

                mysqli_stmt_execute($stmtPagamento);
                mysqli_stmt_close($stmtPagamento);

                /* Remove os produtos somente após a confirmação do pagamento */

$sql = "DELETE c
        FROM tb_carrinho c
        INNER JOIN tb_produto_venda pv
            ON pv.id_variacao = c.id_variacao
        INNER JOIN tb_venda v
            ON v.id_venda = pv.id_venda
        INNER JOIN tb_pagamento pg
            ON pg.id_venda = v.id_venda
        WHERE c.id_usuario = ?
        AND v.id_venda = ?
        AND v.status_venda = 'PAGO'
        AND pg.status_pagamento = 1";

$stmt = mysqli_prepare($con, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $id_usuario,
    $id_venda
);

mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

                mysqli_commit($con);

                /* Descarta os dados temporários do checkout */
                unset($_SESSION['checkout_cartao']);

                header("Location: finalizar_compra.php?pagamento=" . $id_venda);
                exit;

            } catch (Throwable $e) {

                mysqli_rollback($con);

                $erro = "Não foi possível registrar o pedido: " . $e->getMessage();
            }
        }
    }
}

/* Calcula o resumo exibido na tela */
$itensResumo = buscarItensCartao($con, $id_usuario, $ids);
$totalOriginal = 0;

foreach ($itensResumo as $item) {
    $totalOriginal +=
        (float) $item['preco'] *
        (int) $item['qtd_carrinho'];
}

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
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@400;500;600&display=swap">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #f7f7f7;
            color: #1a1a1a;
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
        }

        .pagamento {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 8%;
        }

        .pagamento-container {
            width: 100%;
            max-width: 1250px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            align-items: center;
            gap: 100px;
        }

        /* FORMULARIO */

        .formulario {
            width: 100%;
            max-width: 500px;
        }

        .voltar {
            text-decoration: none;
            color: var(--gray-500);
            font-size: 12px;
            letter-spacing: 1px;
            display: inline-block;
            margin-bottom: 40px;
            transition: .3s;
        }

        .voltar:hover {
            color: var(--black);
        }

        .titulo {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            font-weight: 400;
            margin-bottom: 12px;
        }

        .descricao {
            font-size: 13px;
            color: var(--gray-500);
            line-height: 1.8;
            margin-bottom: 38px;
        }

        .campo {
            margin-bottom: 25px;
        }

        .campo label {
            display: block;
            font-size: 11px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--gray-500);
            margin-bottom: 10px;
        }

        .campo input {
            width: 100%;
            border: none;
            border-bottom: 1px solid #d5d5d5;
            background: transparent;
            padding: 13px 0;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            color: var(--black);
            outline: none;
            transition: border .3s;
        }

        .campo input:focus {
            border-color: var(--black);
        }

        .campo input::placeholder {
            color: #b5b5b5;
        }

        .campo input[readonly] {
            color: var(--gray-500);
            cursor: default;
        }
        .campo input.invalido {
    border-color: #d93025;
}

.erro-validade {
    display: none;
    color: #d93025;
    font-size: 10px;
    margin-top: 8px;
    letter-spacing: .3px;
}

.erro-validade.visivel {
    display: block;
}
        .campos-duplos {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 35px;
        }

        .campo-demo {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #d5d5d5;
            padding: 13px 0;
        }

        .campo-demo span {
            font-size: 14px;
            color: #999;
        }

        .campo-demo button {
            border: none;
            background: none;
            font-family: 'Inter', sans-serif;
            font-size: 11px;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #111;
            cursor: pointer;
            transition: .3s;
        }

        .campo-demo button:hover {
            opacity: .5;
        }

        

        .botao {
            width: 100%;
            padding: 18px;
            margin-top: 35px;
            background: #111;
            color: #fff;
            border: 1px solid #111;
            font-family: 'Inter', sans-serif;
            font-size: 11px;
            letter-spacing: 2px;
            text-transform: uppercase;
            cursor: pointer;
            transition: .3s;
        }

        .botao:hover {
            background: transparent;
            color: #111;
        }

        /* CARTAO */

        .cartao-area {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 30px;
}

        .cartao-perspectiva {
            width: 100%;
            max-width: 430px;
            aspect-ratio: 1.586 / 1;
            perspective: 1200px;
        }

        .cartao {
            width: 100%;
            height: 100%;
            position: relative;
            transform-style: preserve-3d;
            transition: transform .8s cubic-bezier(.2,.8,.2,1);
        }

        .cartao.virado {
            transform: rotateY(180deg);
        }

        .face {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            border-radius: 18px;
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
            overflow: hidden;
            background: linear-gradient(135deg, #181818, #080808 65%, #242424);
            color: #fff;
            box-shadow: 0 30px 60px rgba(0,0,0,.17);
            border: 1px solid rgba(255,255,255,.1);
        }

        .face::before {
            content: "";
            position: absolute;
            width: 350px;
            height: 350px;
            border-radius: 50%;
            border: 1px solid rgba(255,255,255,.04);
            top: -180px;
            right: -100px;
        }

        .face::after {
            content: "";
            position: absolute;
            width: 300px;
            height: 300px;
            border-radius: 50%;
            border: 1px solid rgba(255,255,255,.03);
            bottom: -200px;
            left: -100px;
        }

        .cartao-frente {
            padding: 30px;
        }

        .cartao-verso {
            transform: rotateY(180deg);
            padding: 30px;
        }

        .cartao-topo {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .cartao-logo {
            font-family: 'Playfair Display', serif;
            font-size: 23px;
            letter-spacing: 2px;
        }

        .cartao-tipo {
            font-size: 9px;
            letter-spacing: 3px;
            color: #aaa;
        }

        .chip {
            width: 45px;
            height: 34px;
            border-radius: 7px;
            margin-top: 28px;
            background: linear-gradient(135deg, #d4d4d4, #777, #bcbcbc);
            position: relative;
            overflow: hidden;
        }

        .chip::before,
        .chip::after {
            content: "";
            position: absolute;
            border: 1px solid rgba(0,0,0,.35);
        }

        .chip::before {
            inset: 7px 12px;
            border-radius: 3px;
        }

        .chip::after {
            width: 100%;
            height: 1px;
            top: 50%;
            left: 0;
        }

        .numero-cartao {
            font-size: 20px;
            letter-spacing: 3px;
            margin-top: 25px;
            font-weight: 300;
            color: #e5e5e5;
        }

        .cartao-inferior {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 12px;
            margin-top: 28px;
        }

        .cartao-dado {
            min-width: 0;
        }

        .cartao-dado small {
            display: block;
            color: #888;
            font-size: 8px;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .cartao-dado span {
            display: block;
            font-size: 12px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #eee;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 100%;
        }

        .cartao-validade {
            text-align: right;
        }

        .cartao-validade span {
            font-size: 12px;
            letter-spacing: 2px;
        }

        .bandeira {
            font-size: 20px;
            font-weight: 600;
            letter-spacing: -3px;
            font-style: italic;
            color: #ccc;
        }

        /* VERSO */

        .faixa {
            width: calc(100% + 60px);
            height: 55px;
            background: #222;
            margin: 5px -30px 25px;
            border-top: 1px solid #333;
            border-bottom: 1px solid #333;
        }

        .cvv-area {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .cvv-area small {
            font-size: 9px;
            color: #aaa;
            letter-spacing: 2px;
        }

        .cvv-linha {
            height: 38px;
            background: #e8e8e8;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding: 0 15px;
            color: #222;
            font-size: 13px;
            font-style: italic;
            letter-spacing: 3px;
        }

        .assinatura {
            margin-top: 25px;
            font-family: 'Playfair Display', serif;
            font-size: 16px;
            color: #aaa;
            letter-spacing: 1px;
        }

        .cartao-texto-verso {
            margin-top: 15px;
            font-size: 9px;
            letter-spacing: 2px;
            color: #777;
        }

        .cartao-instrucao {
            font-size: 10px;
            color: #aaa;
            letter-spacing: 1.5px;
            margin-top: 30px;
            text-align: center;
            text-transform: uppercase;
        }

        .demo-tag {
            display: inline-block;
            margin-top: 18px;
            border: 1px solid #ddd;
            color: #999;
            padding: 8px 12px;
            font-size: 9px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        @media(max-width: 900px) {
            .pagamento-container {
                grid-template-columns: 1fr;
                gap: 60px;
                max-width: 550px;
            }

            .cartao-area {
                grid-row: 1;
            }

            .formulario {
                max-width: none;
            }

            .cartao-perspectiva {
                max-width: 430px;
            }
        }

        @media(max-width: 480px) {
            .pagamento {
                padding: 30px 16px;
            }

            .pagamento-container {
                gap: 36px;
            }

            .voltar {
                margin-bottom: 24px;
            }

            .titulo {
                font-size: 28px;
            }

            .cartao-frente,
            .cartao-verso {
                padding: 20px;
            }

            .numero-cartao {
                font-size: 15px;
                letter-spacing: 2px;
            }

            .cartao-inferior {
                margin-top: 20px;
            }

            .faixa {
                width: calc(100% + 40px);
                margin-left: -20px;
                margin-right: -20px;
            }

            .campos-duplos {
                gap: 16px;
            }

            .campo {
                min-width: 0;
            }

            .resumo-parcela-principal strong {
                font-size: 24px;
            }
        }

        @media(max-width: 360px) {
            .campos-duplos {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }

.campo select {
    width: 100%;
    border: none;
    border-bottom: 1px solid #d5d5d5;
    background: transparent;
    padding: 13px 0;
    font-family: 'Inter', sans-serif;
    font-size: 14px;
    color: var(--black);
    outline: none;
    cursor: pointer;
}


.resumo-parcelamento {
    margin-top: 20px;
    padding: 22px;
    background: var(--white);
    color: var(--black);
    border: 1px solid var(--line);
    border-radius: 10px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, .035);
}

.resumo-parcela-principal {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.resumo-legenda {
    color: var(--gray-500);
    font-size: 10px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
}

.resumo-parcela-principal strong {
    font-family: 'Playfair Display', serif;
    font-size: 30px;
    font-weight: 500;
    color: var(--black);
}

.resumo-parcela-principal > span:last-child {
    color: var(--gray-500);
    font-size: 11px;
}

.resumo-divisor {
    height: 1px;
    background: var(--line);
    margin: 20px 0;
}

.resumo-linha,
.resumo-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-top: 13px;
    font-size: 12px;
}

.resumo-linha span,
.resumo-total span {
    color: var(--gray-500);
}

.resumo-linha strong {
    color: var(--black);
    font-weight: 500;
}

.resumo-total {
    padding-top: 16px;
    margin-top: 18px;
    border-top: 1px solid var(--line);
}

.resumo-total span {
    color: var(--black);
    font-weight: 600;
}

.resumo-total strong {
    color: var(--black);
    font-size: 16px;
    font-weight: 600;
}

/* Janela de processamento */

.modal-processamento {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(0, 0, 0, .65);
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.modal-processamento.ativo {
    display: flex;
}

.modal-processamento-conteudo {
    width: 100%;
    max-width: 360px;
    padding: 35px 25px;
    background: var(--white);
    color: var(--black);
    text-align: center;
    border-radius: 8px;
}

.carregamento {
    width: 38px;
    height: 38px;
    margin: 0 auto 20px;
    border: 3px solid var(--line);
    border-top-color: var(--black);
    border-radius: 50%;
    animation: girar .8s linear infinite;
}

.carregamento.concluido {
    border: 3px solid var(--black);
    animation: none;
    position: relative;
}

.carregamento.concluido::after {
    content: "✓";
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    color: var(--black);
    font-weight: 600;
}

@keyframes girar {
    to {
        transform: rotate(360deg);
    }
}

.modal-processamento-conteudo h3 {
    font-family: 'Playfair Display', serif;
    font-weight: 400;
    font-size: 23px;
    margin-bottom: 12px;
}

.modal-processamento-conteudo p {
    color: var(--gray-500);
    font-size: 12px;
    line-height: 1.7;
}
/* Modal de erro */
.modal-erro {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 10001;
    background: rgba(0, 0, 0, .65);
    align-items: center;
    justify-content: center;
    padding: 20px;
    backdrop-filter: blur(4px);
}

.modal-erro.ativo {
    display: flex;
}

.modal-erro-conteudo {
    width: 100%;
    max-width: 390px;
    padding: 38px 30px;
    background: var(--white);
    color: var(--black);
    border-radius: 12px;
    text-align: center;
    box-shadow: 0 25px 70px rgba(0, 0, 0, .2);
    animation: aparecerErro .25s ease;
}

@keyframes aparecerErro {
    from {
        opacity: 0;
        transform: translateY(12px) scale(.97);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.modal-erro-icone {
    width: 48px;
    height: 48px;
    margin: 0 auto 20px;
    border: 1px solid #b52b2b;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #b52b2b;
    font-size: 25px;
}

.modal-erro-conteudo h3 {
    font-family: 'Playfair Display', serif;
    font-size: 25px;
    font-weight: 400;
    margin-bottom: 12px;
    color: var(--black);
}

.modal-erro-conteudo p {
    color: var(--gray-500);
    font-size: 12px;
    line-height: 1.8;
    margin-bottom: 25px;
}

.modal-erro-conteudo button {
    width: 100%;
    padding: 14px;
    background: var(--black);
    color: var(--white);
    border: 1px solid var(--black);
    font-family: 'Inter', sans-serif;
    font-size: 10px;
    letter-spacing: 2px;
    text-transform: uppercase;
    cursor: pointer;
    transition: .3s;
}

.modal-erro-conteudo button:hover {
    background: var(--white);
    color: var(--black);
}
    </style>
</head>
<body>
<?php 
$tituloPagamento = $formaPagamento === 2
    ? 'Pagamento com cartão de crédito'
    : 'Pagamento com cartão de débito';

$urlVoltarPagamento = "javascript:window.location.replace('finalizar_compra.php?" .
    http_build_query(['itens' => $ids]) .
    "')";

require_once __DIR__ . '/../geral/head_pagamento.php';
?>
<section class="pagamento">
    <div class="pagamento-container">

        <div class="formulario">
           

            <form id="formCartao" method="POST" autocomplete="off">

    <div class="campo">
        <label for="nome">Titular do cartão</label>
        <input
    type="text"
    id="nome"
    placeholder="NOME DO TITULAR"
    maxlength="30"
    autocomplete="cc-name"
    pattern="[A-Za-zÀ-ÿ\s]+"
    title="Digite somente letras e espaços."
    required
>
    </div>

    <div class="campo">
        <label for="numero">Número do cartão</label>
        <input
            type="text"
            id="numero"
            placeholder="0000 0000 0000 0000"
            maxlength="19"
            autocomplete="cc-number"
            inputmode="numeric"
            required
        >
    </div>

    <div class="campos-duplos">
        <div class="campo">
            <label for="validade">Validade</label>
            <input
                type="text"
                id="validade"
                placeholder="MM/AA"
                maxlength="5"
                autocomplete="cc-exp"
                inputmode="numeric"
                required
            >
        </div>

        <div class="campo">
            <label for="cvv">CVV</label>
            <input
                type="text"
                id="cvv"
                placeholder="•••"
                maxlength="3"
                autocomplete="cc-csc"
                inputmode="numeric"
                required
            >
        </div>
    </div>

<?php if ($formaPagamento === 2): ?>

    <div class="campo">
        <label for="parcelas">Parcelamento</label>

<select id="parcelas" required>
    <?php foreach ($taxasParcelamento as $quantidade => $taxa): ?>
                <?php
                $valorComJuros = round(
                    $totalOriginal * (1 + ($taxa / 100)),
                    2
                );

                $valorParcela = $valorComJuros / $quantidade;
                ?>

               <option
    value="<?= $quantidade ?>"
    data-total="<?= number_format($valorComJuros, 2, '.', '') ?>"
    data-parcela="<?= number_format($valorParcela, 2, '.', '') ?>"
    data-taxa="<?= $taxa ?>"
>
                    <?= $quantidade ?>x de R$
                    <?= number_format($valorParcela, 2, ',', '.') ?>
                    <?= $taxa > 0 ? ' (+' . $taxa . '%)' : ' sem juros' ?>
                </option>
            <?php endforeach; ?>
        </select>
        
<div class="resumo-parcelamento">
    <div class="resumo-parcela-principal">
        <span class="resumo-legenda">Valor por parcela</span>
        <strong id="valorParcelado">R$ 0,00</strong>
        <span id="quantidadeParcelas">1x de R$ 0,00</span>
    </div>

    <div class="resumo-divisor"></div>

    <div class="resumo-linha">
        <span>Valor original</span>
        <strong id="valorOriginal">
            R$ <?= number_format($totalOriginal, 2, ',', '.') ?>
        </strong>
    </div>

    <div class="resumo-linha">
        <span>Juros aplicados</span>
        <strong id="jurosParcelamento">0%</strong>
    </div>

    <div class="resumo-total">
        <span>Total a pagar</span>
        <strong id="detalhesParcelamento">
            R$ <?= number_format($totalOriginal, 2, ',', '.') ?>
        </strong>
    </div>
</div>

    </div>

<?php else: ?>

    <p class="descricao">
        Pagamento no débito: à vista.
        Total de R$ <?= number_format($totalOriginal, 2, ',', '.') ?>.
    </p>

<?php endif; ?>

<input type="hidden" name="acao" value="confirmar_cartao">
<input type="hidden" name="parcelas" id="parcelasEnviadas" value="1">

    <button type="button" class="botao" id="botaoDemo">
    <?= $formaPagamento === 2
        ? 'Pagar com crédito'
        : 'Pagar com débito' ?>
</button>
</form>
        </div>

        <div class="cartao-area">

            <div class="cartao-perspectiva" id="perspectiva">

            
                <div class="cartao" id="cartao">

                    <!-- FRENTE -->

                    <div class="face cartao-frente">

    <div class="cartao-topo">
        <span class="cartao-logo">MEGA</span>
        <span class="cartao-tipo">BLACK EDITION</span>
    </div>

    <div class="chip"></div>

    <div class="numero-cartao" id="numeroCartao">
        0000 0000 0000 0000
    </div>

    <div class="cartao-inferior">

        <div class="cartao-dado">
            <small>TITULAR</small>
            <span id="nomeCartao">NOME DO TITULAR</span>
        </div>

        <div class="cartao-dado cartao-validade">
            <small>VALIDADE</small>
            <span id="validadeCartao">MM/AA</span>
        </div>
        <span class="erro-validade" id="erroValidade"></span>
    </div>

</div>
                    <!-- VERSO -->

                    <div class="face cartao-verso">

                        <div class="cartao-topo">
                            <span class="cartao-logo">MEGA</span>
                            <span class="cartao-tipo">BLACK EDITION</span>
                        </div>

                        <div class="faixa"></div>

                       <div class="cvv-area">
    <small>CVV</small>
    <div class="cvv-linha" id="cvvCartao">•••</div>
</div>

                        <div class="assinatura">
                            MEGA STORE
                        </div>

                    </div>

                </div>

            </div>

            <span class="demo-tag">Visualização demonstrativa</span>

            <p class="cartao-instrucao">
                Passe o mouse sobre o cartão para para conferir o outro lado
            </p>

        </div>

    </div>
</section>
<div class="modal-erro" id="modalErro">
    <div class="modal-erro-conteudo">
        <div class="modal-erro-icone">!</div>

        <h3>Ops, algo deu errado</h3>

        <p id="mensagemErro">
            Confira os dados informados e tente novamente.
        </p>

        <button type="button" id="fecharModalErro">
            Entendi
        </button>
    </div>
</div>
<script>
    const cartao = document.getElementById("cartao");
    const perspectiva = document.getElementById("perspectiva");

    const nome = document.getElementById("nome");
    const numero = document.getElementById("numero");
    const validade = document.getElementById("validade");
    const cvv = document.getElementById("cvv");

    const nomeCartao = document.getElementById("nomeCartao");
    const numeroCartao = document.getElementById("numeroCartao");
    const validadeCartao = document.getElementById("validadeCartao");
    const cvvCartao = document.getElementById("cvvCartao");
    // MODAL DE ERRO
const modalErro = document.getElementById("modalErro");
const mensagemErro = document.getElementById("mensagemErro");
const fecharModalErro = document.getElementById("fecharModalErro");

function mostrarErro(mensagem) {
    mensagemErro.textContent = mensagem;
    modalErro.classList.add("ativo");
}

function fecharErro() {
    modalErro.classList.remove("ativo");
}

fecharModalErro.addEventListener("click", fecharErro);

modalErro.addEventListener("click", function(e) {
    if (e.target === modalErro) {
        fecharErro();
    }
});
    let faceSelecionada = "frente";
    let mouseSobreCartao = false;
// Exibe erros retornados pelo processamento PHP
const erroServidor = <?= json_encode($erro, JSON_UNESCAPED_UNICODE) ?>;

if (erroServidor) {
    mostrarErro(erroServidor);
}
    // Controla qual face será exibida
    function atualizarFace() {
        let faceAtual = faceSelecionada;

        if (mouseSobreCartao) {
            faceAtual = faceSelecionada === "frente" ? "verso" : "frente";
        }

        cartao.classList.toggle("virado", faceAtual === "verso");
    }

    // Seleciona a face de acordo com o campo
    function selecionarFace(face) {
        faceSelecionada = face;
        atualizarFace();
    }

    // TITULAR
nome.addEventListener("input", function() {
    let valor = nome.value.replace(/[^A-Za-zÀ-ÿ\s]/g, "");

    nome.value = valor;
    nomeCartao.textContent = valor.trim() || "NOME DO TITULAR";
});

nome.addEventListener("focus", function() {
    selecionarFace("frente");
});

    // NÚMERO: FORMATAÇÃO VISUAL EM GRUPOS
    numero.addEventListener("input", function() {
        let valor = numero.value.replace(/\D/g, "").slice(0, 16);

        valor = valor.replace(/(\d{4})(?=\d)/g, "$1 ");

        numero.value = valor;
        numeroCartao.textContent = valor || "0000 0000 0000 0000";
    });

    numero.addEventListener("focus", function() {
        selecionarFace("frente");
    });

    // VALIDADE: FORMATAÇÃO MM/AA
    const erroValidade = document.getElementById("erroValidade");

function validarValidade() {
    const valor = validade.value;
    const partes = valor.split("/");

    validade.classList.remove("invalido");
    erroValidade.classList.remove("visivel");
    erroValidade.textContent = "";

    if (valor.length !== 5) {
        return false;
    }

    const mes = Number(partes[0]);
    const ano = Number("20" + partes[1]);

    const dataAtual = new Date();
    const mesAtual = dataAtual.getMonth() + 1;
    const anoAtual = dataAtual.getFullYear();

    let mensagem = "";

    if (mes < 1 || mes > 12) {
        mensagem = "Informe um mês válido.";
    } else if (ano < anoAtual) {
        mensagem = "Este cartão está vencido.";
    } else if (ano === anoAtual && mes < mesAtual) {
        mensagem = "Este cartão está vencido.";
    }

    if (mensagem) {
        validade.classList.add("invalido");
        erroValidade.textContent = mensagem;
        erroValidade.classList.add("visivel");
        return false;
    }

    return true;
}

validade.addEventListener("input", function() {
    let valor = validade.value.replace(/\D/g, "").slice(0, 4);

    if (valor.length > 2) {
        valor = valor.slice(0, 2) + "/" + valor.slice(2);
    }

    validade.value = valor;
    validadeCartao.textContent = valor || "MM/AA";

    validarValidade();
});

validade.addEventListener("blur", validarValidade);

    validade.addEventListener("focus", function() {
        selecionarFace("frente");
    });

    // CVV: DEMONSTRAÇÃO
    cvv.addEventListener("input", function() {
        let valor = cvv.value.replace(/\D/g, "").slice(0, 4);

        cvv.value = valor;
        cvvCartao.textContent = valor || "•••";
    });

    cvv.addEventListener("focus", function() {
    selecionarFace("verso");
});

cvv.addEventListener("blur", function() {
    selecionarFace("frente");
});

    // HOVER: MOSTRA A FACE OPOSTA TEMPORARIAMENTE
    perspectiva.addEventListener("mouseenter", function() {
        mouseSobreCartao = true;
        atualizarFace();
    });

    perspectiva.addEventListener("mouseleave", function() {
        mouseSobreCartao = false;
        atualizarFace();
    });

    

    // CONFIRMAÇÃO DA DEMONSTRAÇÃO
const botaoDemo = document.getElementById("botaoDemo");

botaoDemo.addEventListener("click", function() {
    const form = document.getElementById("formCartao");
    const parcelasSelect = document.getElementById("parcelas");
    const parcelasEnviadas = document.getElementById("parcelasEnviadas");

    const nomeTitular = nome.value.trim();
    const numeroLimpo = numero.value.replace(/\D/g, "");
    const validadeValida = validarValidade();
    const cvvLimpo = cvv.value.replace(/\D/g, "");

    if (!/^[A-Za-zÀ-ÿ\s]+$/.test(nomeTitular) || nomeTitular.length < 3) {
        mostrarErro("Informe um nome de titular válido, utilizando somente letras e espaços.");
        nome.focus();
        return;
    }

    if (numeroLimpo.length !== 16) {
        mostrarErro("Informe um número de cartão com 16 dígitos.");
        numero.focus();
        return;
    }

    if (!validadeValida) {
        mostrarErro("Confira a validade do cartão.");
        validade.focus();
        return;
    }

    if (cvvLimpo.length !== 3) {
        mostrarErro("Informe um CVV com 3 dígitos.");
        cvv.focus();
        return;
    }

    parcelasEnviadas.value = parcelasSelect
        ? parcelasSelect.value
        : "1";

    this.disabled = true;
    this.textContent = "Processando...";

    const modal = document.getElementById("modalProcessamento");
    const carregamento = document.getElementById("iconeProcessamento");
    const titulo = document.getElementById("tituloProcessamento");
    const descricao = document.getElementById("descricaoProcessamento");

    modal.classList.add("ativo");

    setTimeout(function() {
        carregamento.classList.add("concluido");

        titulo.textContent = "Pagamento aprovado!";
        descricao.textContent =
            "Seu pedido foi registrado com sucesso. Você será redirecionado.";

        setTimeout(function() {
            form.submit();
        }, 800);

    }, 1200);
});
    
// ATUALIZAÇÃO DO PARCELAMENTO
const parcelasSelect = document.getElementById("parcelas");
const detalhesParcelamento = document.getElementById("detalhesParcelamento");
const valorParcelado = document.getElementById("valorParcelado");
const quantidadeParcelas = document.getElementById("quantidadeParcelas");
const valorOriginal = document.getElementById("valorOriginal");
const jurosParcelamento = document.getElementById("jurosParcelamento");

function atualizarParcelamento() {
    if (!parcelasSelect) {
        return;
    }

    const opcao = parcelasSelect.selectedOptions[0];

    const total = Number(opcao.dataset.total);
    const parcela = Number(opcao.dataset.parcela);
    const taxa = Number(opcao.dataset.taxa);
    const quantidade = Number(opcao.value);

    const formatar = valor => valor.toLocaleString("pt-BR", {
        style: "currency",
        currency: "BRL"
    });

    valorParcelado.textContent = formatar(parcela);

    quantidadeParcelas.textContent =
        `${quantidade}x de ${formatar(parcela)}`;

    valorOriginal.textContent =
        formatar(Number(<?= json_encode($totalOriginal) ?>));

    jurosParcelamento.textContent =
        `${taxa}%`;

    detalhesParcelamento.textContent =
        formatar(total);
}

if (parcelasSelect) {
    parcelasSelect.addEventListener("change", atualizarParcelamento);
    atualizarParcelamento();
}


    // INICIALIZAÇÃO
    selecionarFace("frente");
</script>
<div class="modal-processamento" id="modalProcessamento">
    <div class="modal-processamento-conteudo">

        <div class="carregamento" id="iconeProcessamento"></div>

        <h3 id="tituloProcessamento">Verificando pagamento</h3>

        <p id="descricaoProcessamento">
            Estamos conferindo os dados e registrando
            seu pedido na Mega Store.
        </p>

    </div>
</div>

</div>
<?php include __DIR__ . '/../geral/footer.php'; ?>
</body>
</html>