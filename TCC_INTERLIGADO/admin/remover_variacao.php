<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

mysqli_report(MYSQLI_REPORT_OFF);
include __DIR__ . '/../geral/conexao.php';

header('Content-Type: application/json; charset=utf-8');

$responder = static function ($status, $sucesso, $mensagem) {
    http_response_code($status);
    echo json_encode(
        ['success' => $sucesso, 'message' => $mensagem],
        JSON_UNESCAPED_UNICODE
    );
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $responder(405, false, 'Método não permitido.');
}

$tokenEnviado = $_POST['csrf_token'] ?? '';
$tokenSessao = $_SESSION['admin_variation_delete_token'] ?? '';
if (
    !is_string($tokenEnviado) ||
    !is_string($tokenSessao) ||
    $tokenSessao === '' ||
    !hash_equals($tokenSessao, $tokenEnviado)
) {
    $responder(403, false, 'A solicitação expirou. Atualize a página e tente novamente.');
}

$idProduto = filter_var($_POST['id_produto'] ?? null, FILTER_VALIDATE_INT);
$idVariacao = filter_var($_POST['id_variacao'] ?? null, FILTER_VALIDATE_INT);
if ($idProduto === false || $idProduto < 1 || $idVariacao === false || $idVariacao < 1) {
    $responder(400, false, 'Produto ou variação inválidos.');
}

if (!$con) {
    error_log('Falha de conexão ao remover variação de produto.');
    $responder(500, false, 'Não foi possível conectar ao banco de dados.');
}

if (!mysqli_begin_transaction($con)) {
    error_log('Falha ao iniciar a transação de remoção de variação.');
    $responder(500, false, 'Não foi possível remover a variação.');
}

$stmtVariacao = mysqli_prepare(
    $con,
    'SELECT id_variacao FROM tb_variacao_produto WHERE id_variacao = ? AND id_produto = ? FOR UPDATE'
);
if (
    !$stmtVariacao ||
    !mysqli_stmt_bind_param($stmtVariacao, 'ii', $idVariacao, $idProduto) ||
    !mysqli_stmt_execute($stmtVariacao)
) {
    mysqli_rollback($con);
    error_log('Falha ao validar a variação solicitada para remoção.');
    $responder(500, false, 'Não foi possível remover a variação.');
}

mysqli_stmt_store_result($stmtVariacao);
$variacaoExiste = mysqli_stmt_num_rows($stmtVariacao) === 1;
mysqli_stmt_close($stmtVariacao);
if (!$variacaoExiste) {
    mysqli_rollback($con);
    $responder(404, false, 'A variação não foi encontrada para este produto.');
}

$stmtReferencias = mysqli_prepare(
    $con,
    'SELECT
        EXISTS(SELECT 1 FROM tb_carrinho WHERE id_variacao = ?) AS no_carrinho,
        EXISTS(SELECT 1 FROM tb_produto_venda WHERE id_variacao = ?) AS em_pedido'
);
if (
    !$stmtReferencias ||
    !mysqli_stmt_bind_param($stmtReferencias, 'ii', $idVariacao, $idVariacao) ||
    !mysqli_stmt_execute($stmtReferencias)
) {
    mysqli_rollback($con);
    error_log('Falha ao verificar vínculos da variação antes da remoção.');
    $responder(500, false, 'Não foi possível verificar se a variação pode ser removida.');
}

mysqli_stmt_bind_result($stmtReferencias, $noCarrinho, $emPedido);
mysqli_stmt_fetch($stmtReferencias);
mysqli_stmt_close($stmtReferencias);
if ($noCarrinho || $emPedido) {
    mysqli_rollback($con);
    $responder(
        409,
        false,
        'Esta variação está ligada a um carrinho ou pedido e não pode ser excluída. Zere o estoque para retirá-la da venda.'
    );
}

$stmtImagens = mysqli_prepare($con, 'DELETE FROM tb_imagem_produto WHERE id_variacao = ?');
if (
    !$stmtImagens ||
    !mysqli_stmt_bind_param($stmtImagens, 'i', $idVariacao) ||
    !mysqli_stmt_execute($stmtImagens)
) {
    mysqli_rollback($con);
    error_log('Falha ao remover as imagens vinculadas à variação.');
    $responder(500, false, 'Não foi possível remover as imagens da variação.');
}
mysqli_stmt_close($stmtImagens);

$stmtRemover = mysqli_prepare(
    $con,
    'DELETE FROM tb_variacao_produto WHERE id_variacao = ? AND id_produto = ?'
);
if (
    !$stmtRemover ||
    !mysqli_stmt_bind_param($stmtRemover, 'ii', $idVariacao, $idProduto) ||
    !mysqli_stmt_execute($stmtRemover)
) {
    $erroBanco = $stmtRemover ? mysqli_stmt_errno($stmtRemover) : 0;
    mysqli_rollback($con);
    if ($erroBanco === 1451) {
        $responder(
            409,
            false,
            'Esta variação está ligada a um carrinho ou pedido e não pode ser excluída. Zere o estoque para retirá-la da venda.'
        );
    }
    error_log('Falha ao excluir a variação do produto.');
    $responder(500, false, 'Não foi possível remover a variação.');
}

if (mysqli_stmt_affected_rows($stmtRemover) !== 1) {
    mysqli_stmt_close($stmtRemover);
    mysqli_rollback($con);
    $responder(404, false, 'A variação já não está disponível para remoção.');
}
mysqli_stmt_close($stmtRemover);

if (!mysqli_commit($con)) {
    mysqli_rollback($con);
    error_log('Falha ao confirmar a remoção da variação.');
    $responder(500, false, 'Não foi possível confirmar a remoção da variação.');
}

$responder(200, true, 'Variação removida com sucesso.');
