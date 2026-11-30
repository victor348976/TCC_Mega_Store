<?php
require_once __DIR__ . '/../geral/carregar_env.php';
require_once __DIR__ . '/../geral/conexao.php';
require_once __DIR__ . '/../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

$mensagem = '';
$tokenRecebido = $_POST['token'] ?? $_GET['token'] ?? '';
$token = is_string($tokenRecebido) ? trim($tokenRecebido) : '';
$tokenValido = false;
$idUsuarioToken = null;

if (!$con) {
    error_log('Falha ao conectar ao banco de dados na recuperação de senha: ' . mysqli_connect_error());
    $mensagem = 'Não foi possível processar sua solicitação agora. Tente novamente mais tarde.';
} else {
    $criarTabela = "CREATE TABLE IF NOT EXISTS tb_recuperacao_senha (
        token_hash CHAR(64) NOT NULL PRIMARY KEY,
        id_usuario INT(11) NOT NULL,
        expira_em DATETIME NOT NULL,
        INDEX idx_recuperacao_usuario (id_usuario)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if (!mysqli_query($con, $criarTabela)) {
        error_log('Falha ao preparar tabela de recuperação de senha: ' . mysqli_error($con));
        $mensagem = 'Não foi possível processar sua solicitação agora. Tente novamente mais tarde.';
    } else {
        if (preg_match('/\A[a-f0-9]{64}\z/i', $token)) {
            $tokenHash = hash('sha256', $token);
            $stmt = mysqli_prepare(
                $con,
                'SELECT id_usuario FROM tb_recuperacao_senha WHERE token_hash = ? AND expira_em > NOW() LIMIT 1'
            );
            if ($stmt) {
                $consultaExecutada = mysqli_stmt_bind_param($stmt, 's', $tokenHash)
                    && mysqli_stmt_execute($stmt);
                $resultado = $consultaExecutada ? mysqli_stmt_get_result($stmt) : false;
                $registro = $resultado ? mysqli_fetch_assoc($resultado) : null;
                if (!$consultaExecutada || !$resultado) {
                    error_log('Falha ao consultar token de recuperação: ' . mysqli_stmt_error($stmt));
                }
                mysqli_stmt_close($stmt);

                if ($registro) {
                    $tokenValido = true;
                    $idUsuarioToken = (int) $registro['id_usuario'];
                }
            } else {
                error_log('Falha ao consultar token de recuperação: ' . mysqli_error($con));
            }
        }

        if (isset($_POST['redefinir_senha'])) {
            $senhaRecebida = $_POST['senha'] ?? '';
            $confirmacaoRecebida = $_POST['confirmar_senha'] ?? '';
            $senha = is_string($senhaRecebida) ? $senhaRecebida : '';
            $confirmacao = is_string($confirmacaoRecebida) ? $confirmacaoRecebida : '';

            if (!$tokenValido) {
                $mensagem = 'Este link de recuperação é inválido ou expirou. Solicite um novo link.';
            } elseif ($senha !== $confirmacao) {
                $mensagem = 'As senhas não coincidem.';
            } elseif (
                strlen($senha) < 8 ||
                !preg_match('/[A-Z]/', $senha) ||
                !preg_match('/[a-z]/', $senha) ||
                !preg_match('/[0-9]/', $senha) ||
                preg_match('/\s/', $senha)
            ) {
                $mensagem = 'A senha deve ter ao menos 8 caracteres, uma letra maiúscula, uma minúscula e um número, sem espaços.';
            } else {
                $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
                mysqli_begin_transaction($con);
                $stmt = mysqli_prepare($con, 'UPDATE tb_usuario SET senha = ? WHERE id_usuario = ?');
                $atualizado = false;
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'si', $senhaHash, $idUsuarioToken);
                    $atualizado = mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }

                $stmt = $atualizado
                    ? mysqli_prepare($con, 'DELETE FROM tb_recuperacao_senha WHERE id_usuario = ?')
                    : false;
                $tokensRemovidos = false;
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'i', $idUsuarioToken);
                    $tokensRemovidos = mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }

                if ($atualizado && $tokensRemovidos && mysqli_commit($con)) {
                    $tokenValido = false;
                    $mensagem = 'Senha alterada com sucesso. Você já pode entrar com a nova senha.';
                } else {
                    mysqli_rollback($con);
                    error_log('Falha ao atualizar senha ou invalidar token: ' . mysqli_error($con));
                    $mensagem = 'Não foi possível alterar sua senha agora. Tente novamente mais tarde.';
                }
            }
        } elseif (isset($_POST['solicitar_recuperacao'])) {
            $emailRecebido = $_POST['email'] ?? '';
            $email = is_string($emailRecebido)
                ? filter_var(trim($emailRecebido), FILTER_VALIDATE_EMAIL)
                : false;

            if (!$email) {
                $mensagem = 'Por favor, informe um e-mail válido.';
            } else {
                $stmt = mysqli_prepare($con, 'SELECT id_usuario FROM tb_usuario WHERE email = ? LIMIT 1');
                if (!$stmt) {
                    error_log('Falha ao preparar busca de usuário para recuperação: ' . mysqli_error($con));
                    $mensagem = 'Não foi possível processar sua solicitação agora. Tente novamente mais tarde.';
                } else {
                    $consultaExecutada = mysqli_stmt_bind_param($stmt, 's', $email)
                        && mysqli_stmt_execute($stmt);
                    $resultado = $consultaExecutada ? mysqli_stmt_get_result($stmt) : false;
                    $usuario = $resultado ? mysqli_fetch_assoc($resultado) : null;
                    if (!$consultaExecutada || !$resultado) {
                        error_log('Falha ao consultar usuário para recuperação: ' . mysqli_stmt_error($stmt));
                    }
                    mysqli_stmt_close($stmt);

                    if ($usuario) {
                        $baseUrl = rtrim(getenv('APP_BASE_URL') ?: '', '/');
                        $smtpHost = getenv('SMTP_HOST') ?: '';
                        $smtpUsername = getenv('SMTP_USERNAME') ?: '';
                        $smtpPassword = getenv('SMTP_PASSWORD') ?: '';
                        $fromEmail = getenv('SMTP_FROM_EMAIL') ?: '';
                        $segurancaSmtp = strtolower(getenv('SMTP_SECURE') ?: 'tls');
                        $portaSmtp = getenv('SMTP_PORT') ?: '587';
                        $configuracaoValida =
                            $baseUrl &&
                            filter_var($baseUrl, FILTER_VALIDATE_URL) &&
                            in_array(parse_url($baseUrl, PHP_URL_SCHEME), ['http', 'https'], true) &&
                            $smtpHost &&
                            $smtpUsername &&
                            $smtpPassword &&
                            filter_var($fromEmail, FILTER_VALIDATE_EMAIL) &&
                            in_array($segurancaSmtp, ['tls', 'ssl'], true) &&
                            ctype_digit((string) $portaSmtp) &&
                            (int) $portaSmtp > 0 &&
                            (int) $portaSmtp <= 65535;

                        if (!$configuracaoValida) {
                            error_log('Configure APP_BASE_URL, SMTP_HOST, SMTP_USERNAME, SMTP_PASSWORD e SMTP_FROM_EMAIL; SMTP_SECURE deve ser tls ou ssl.');
                        } else {
                            try {
                                $token = bin2hex(random_bytes(32));
                            } catch (\Exception $erro) {
                                error_log('Falha ao gerar token de recuperação: ' . $erro->getMessage());
                                $token = '';
                            }

                            if ($token !== '') {
                                $tokenHash = hash('sha256', $token);
                                $idUsuario = (int) $usuario['id_usuario'];
                                $stmt = mysqli_prepare($con, 'DELETE FROM tb_recuperacao_senha WHERE id_usuario = ?');
                                $tokensAnterioresRemovidos = false;
                                if ($stmt) {
                                    mysqli_stmt_bind_param($stmt, 'i', $idUsuario);
                                    $tokensAnterioresRemovidos = mysqli_stmt_execute($stmt);
                                    if (!$tokensAnterioresRemovidos) {
                                        error_log('Falha ao invalidar tokens anteriores: ' . mysqli_stmt_error($stmt));
                                    }
                                    mysqli_stmt_close($stmt);
                                } else {
                                    error_log('Falha ao preparar invalidação de tokens: ' . mysqli_error($con));
                                }

                                if ($tokensAnterioresRemovidos) {
                                    $stmt = mysqli_prepare(
                                        $con,
                                        'INSERT INTO tb_recuperacao_senha (token_hash, id_usuario, expira_em) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))'
                                    );
                                    $tokenSalvo = false;
                                    if ($stmt) {
                                        mysqli_stmt_bind_param($stmt, 'si', $tokenHash, $idUsuario);
                                        $tokenSalvo = mysqli_stmt_execute($stmt);
                                        if (!$tokenSalvo) {
                                            error_log('Falha ao salvar token de recuperação: ' . mysqli_stmt_error($stmt));
                                        }
                                        mysqli_stmt_close($stmt);
                                    } else {
                                        error_log('Falha ao preparar token de recuperação: ' . mysqli_error($con));
                                    }

                                    if ($tokenSalvo) {
                                        try {
                                            $urlRecuperacao = $baseUrl . '/auth/esquece_senha.php?token=' . urlencode($token);
                                            $mail = new PHPMailer(true);
                                            $mail->isSMTP();
                                            $mail->Host = $smtpHost;
                                            $mail->SMTPAuth = true;
                                            $mail->Username = $smtpUsername;
                                            $mail->Password = $smtpPassword;
                                            $mail->Port = (int) $portaSmtp;
                                            $mail->SMTPSecure = $segurancaSmtp === 'ssl'
                                                ? PHPMailer::ENCRYPTION_SMTPS
                                                : PHPMailer::ENCRYPTION_STARTTLS;
                                            $mail->CharSet = 'UTF-8';
                                            $mail->setFrom($fromEmail, getenv('SMTP_FROM_NAME') ?: 'Mega Store');
                                            $mail->addReplyTo($fromEmail, getenv('SMTP_FROM_NAME') ?: 'Mega Store');
                                            $mail->addAddress($email);
                                            $mail->isHTML(true);
                                            $mail->Subject = 'Redefina sua senha da Mega Store';
                                            $urlHtml = htmlspecialchars($urlRecuperacao, ENT_QUOTES, 'UTF-8');
                                            $mail->Body = '<!doctype html><html lang="pt-br"><body>'
                                                . '<h2>Redefinição de senha</h2>'
                                                . '<p>Recebemos uma solicitação para criar uma nova senha para sua conta Mega Store.</p>'
                                                . '<p><a href="' . $urlHtml . '">Criar nova senha</a></p>'
                                                . '<p>Se o link não abrir, copie e cole este endereço no navegador:</p>'
                                                . '<p><a href="' . $urlHtml . '">' . $urlHtml . '</a></p>'
                                                . '<p>O link expira em 1 hora. Se você não solicitou a alteração, ignore este e-mail.</p>'
                                                . '</body></html>';
                                            $mail->AltBody = "Redefinição de senha da Mega Store\n\n"
                                                . "Abra este link para criar uma nova senha (válido por 1 hora):\n"
                                                . $urlRecuperacao
                                                . "\n\nSe você não solicitou a alteração, ignore este e-mail.";
                                            $mail->send();
                                        } catch (PHPMailerException $erro) {
                                            error_log('Falha no envio do e-mail de recuperação: ' . $erro->getMessage());
                                            $stmt = mysqli_prepare($con, 'DELETE FROM tb_recuperacao_senha WHERE token_hash = ?');
                                            if ($stmt) {
                                                mysqli_stmt_bind_param($stmt, 's', $tokenHash);
                                                if (!mysqli_stmt_execute($stmt)) {
                                                    error_log('Falha ao remover token após erro de envio: ' . mysqli_stmt_error($stmt));
                                                }
                                                mysqli_stmt_close($stmt);
                                            } else {
                                                error_log('Falha ao preparar remoção do token: ' . mysqli_error($con));
                                            }
                                        } catch (\Exception $erro) {
                                            error_log('Falha na configuração do e-mail de recuperação: ' . $erro->getMessage());
                                            $stmt = mysqli_prepare($con, 'DELETE FROM tb_recuperacao_senha WHERE token_hash = ?');
                                            if ($stmt) {
                                                mysqli_stmt_bind_param($stmt, 's', $tokenHash);
                                                if (!mysqli_stmt_execute($stmt)) {
                                                    error_log('Falha ao remover token após erro de configuração: ' . mysqli_stmt_error($stmt));
                                                }
                                                mysqli_stmt_close($stmt);
                                            } else {
                                                error_log('Falha ao preparar remoção do token: ' . mysqli_error($con));
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }

                    $mensagem = 'Se o e-mail estiver cadastrado, você receberá um link de recuperação.';
                }
            }
        } elseif ($token !== '' && !$tokenValido) {
            $mensagem = 'Este link de recuperação é inválido ou expirou. Solicite um novo link.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f2f2f2;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .container {
            background: white;
            width: 380px;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
        }

        .container h2 {
            color: #333;
            margin-bottom: 12px;
        }

        .container p {
            color: #777;
            font-size: 14px;
            margin-bottom: 25px;
            line-height: 1.5;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #ccc;
            border-radius: 6px;
            outline: none;
            margin-bottom: 18px;
            font-size: 14px;
        }

        input:focus {
            border-color: #007bff;
        }

        button {
            width: 100%;
            padding: 13px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            cursor: pointer;
        }

        button:hover {
            background: #0056b3;
        }

        .voltar {
            display: block;
            margin-top: 20px;
            color: #007bff;
            text-decoration: none;
            font-size: 14px;
        }

        .mensagem {
            margin-top: 15px;
            font-size: 13px;
            color: #333;
        }
    </style>
</head>

<body>
    <div class="container">
        <?php if ($tokenValido): ?>
            <h2>Crie uma nova senha</h2>
            <p>Escolha uma senha com ao menos 8 caracteres, incluindo letras maiúsculas, minúsculas e números.</p>
            <form method="POST" action="">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                <input type="password" name="senha" placeholder="Nova senha" autocomplete="new-password" required>
                <input type="password" name="confirmar_senha" placeholder="Confirme a nova senha" autocomplete="new-password" required>
                <button type="submit" name="redefinir_senha">Alterar senha</button>
            </form>
        <?php else: ?>
            <h2>Esqueceu sua senha?</h2>
            <p>Não se preocupe! Informe seu e-mail cadastrado para receber um link de recuperação de senha.</p>
            <form method="POST" action="">
                <input type="email" name="email" placeholder="Digite seu e-mail" autocomplete="email" required>
                <button type="submit" name="solicitar_recuperacao">Enviar e-mail de recuperação</button>
            </form>
        <?php endif; ?>

        <?php if ($mensagem !== ''): ?>
            <div class="mensagem" role="status">
                <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <a href="Cadastro_mega_store.php?modo=login" class="voltar">Voltar para o login</a>
    </div>
</body>
</html>
