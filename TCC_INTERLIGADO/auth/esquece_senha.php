<?php
require_once __DIR__ . '/../geral/carregar_env.php';
require_once __DIR__ . '/../geral/conexao.php';
require_once __DIR__ . '/../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer-master/src/SMTP.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$mostrarPopup = false;
$mostrarPopupSenha = false;
$emailFormulario = '';
$tempoRestante = 0;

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
    $mostrarPopupSenha = true;
    $mensagem = '';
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
    $emailFormulario = $email;

    if (
        isset($_SESSION['recuperacao_proxima']) &&
        time() < $_SESSION['recuperacao_proxima']
    ) {
        $tempoRestante = $_SESSION['recuperacao_proxima'] - time();
        $mostrarPopup = true;
        $mensagem = 'Aguarde antes de solicitar um novo link de recuperação.';
    } else {
        $stmt = mysqli_prepare(
            $con,
            'SELECT id_usuario FROM tb_usuario WHERE email = ? LIMIT 1'
        );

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

$_SESSION['recuperacao_proxima'] = time() + 60;
$tempoRestante = 60;
$mostrarPopup = true;
                }
            }
          }
        } elseif ($token !== '' && !$tokenValido) {
            $mensagem = 'Este link de recuperação é inválido ou expirou. Solicite um novo link.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../imagens_design/megastore_icon.png">
    <title>Recuperar senha | Mega Store</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 20px;
            background: #f5f5f5;
            color: #1a1a1a;
            font-family: 'Inter', Arial, sans-serif;
        }

        .recuperacao-container {
            width: 100%;
            max-width: 460px;
            padding: 48px 45px;
            background: #fff;
            border: 1px solid #e8e8e8;
            border-radius: 4px;
            box-shadow: 0 8px 35px rgba(0, 0, 0, 0.04);
        }

        .marca {
            margin-bottom: 38px;
            text-align: center;
        }

        .marca span {
            font-family: 'Playfair Display', serif;
            font-size: 27px;
            font-weight: 500;
            letter-spacing: 3px;
        }

        .marca p {
            margin-top: 7px;
            color: #999;
            font-size: 10px;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        .conteudo {
            text-align: center;
        }

        .identificacao {
            display: block;
            margin-bottom: 12px;
            color: #888;
            font-size: 10px;
            font-weight: 500;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .conteudo h2 {
            margin-bottom: 14px;
            font-family: 'Playfair Display', serif;
            font-size: 29px;
            font-weight: 400;
            line-height: 1.3;
        }

        .descricao {
            margin-bottom: 30px;
            color: #777;
            font-size: 13px;
            font-weight: 300;
            line-height: 1.8;
        }

        .campo {
            margin-bottom: 20px;
            text-align: left;
        }

        .campo label {
            display: block;
            margin-bottom: 9px;
            color: #444;
            font-size: 12px;
            font-weight: 500;
        }

        .campo input {
            width: 100%;
            height: 48px;
            padding: 0 14px;
            border: 1px solid #dedede;
            border-radius: 3px;
            outline: none;
            background: #fff;
            color: #222;
            font-family: 'Inter', sans-serif;
            font-size: 13px;
            transition: border-color .2s;
        }

        .campo input:focus {
            border-color: #222;
        }

        .campo input::placeholder {
            color: #aaa;
        }

        .botao {
            width: 100%;
            min-height: 49px;
            margin-top: 8px;
            border: 1px solid #1a1a1a;
            border-radius: 3px;
            background: #1a1a1a;
            color: #fff;
            font-family: 'Inter', sans-serif;
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 1px;
            text-transform: uppercase;
            cursor: pointer;
            transition: .2s;
        }

        .botao:hover {
            background: #444;
            border-color: #444;
        }

        .aviso-span {
            display: block;
            margin-top: 17px;
            color: #888;
            font-size: 11px;
            line-height: 1.7;
        }

        .mensagem {
            margin-top: 22px;
            padding: 13px;
            border: 1px solid #e5e5e5;
            border-radius: 3px;
            background: #f8f8f8;
            color: #555;
            font-size: 12px;
            line-height: 1.6;
        }

        .voltar {
            display: block;
            width: fit-content;
            margin: 30px auto 0;
            color: #555;
            font-size: 12px;
            text-decoration: none;
            transition: color .2s;
        }

        .voltar:hover {
            color: #000;
            text-decoration: underline;
        }

        .rodape-card {
            margin-top: 35px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            color: #aaa;
            font-size: 10px;
            letter-spacing: 1px;
            text-align: center;
        }

        @media (max-width: 500px) {
            body {
                padding: 20px 14px;
            }

            .recuperacao-container {
                padding: 32px 20px;
            }

            .conteudo h2 {
                font-size: 24px;
            }

            .popup-recuperacao {
                padding: 30px 20px;
            }
        }
        /* Popup de confirmação */
.popup-overlay {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(0, 0, 0, 0.55);
    animation: aparecer .25s ease;
}

.popup-recuperacao {
    position: relative;
    width: 100%;
    max-width: 420px;
    padding: 40px 35px;
    background: #fff;
    border: 1px solid #e8e8e8;
    border-radius: 4px;
    text-align: center;
    box-shadow: 0 15px 45px rgba(0, 0, 0, 0.15);
}

.popup-icone {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 55px;
    height: 55px;
    margin: 0 auto 22px;
    border: 1px solid #222;
    border-radius: 50%;
    color: #222;
    font-size: 25px;
}

.popup-recuperacao h2 {
    margin-bottom: 13px;
    font-family: 'Playfair Display', serif;
    font-size: 26px;
    font-weight: 400;
}

.popup-recuperacao p {
    margin-bottom: 22px;
    color: #777;
    font-size: 12px;
    line-height: 1.8;
}

.popup-recuperacao .aviso-popup {
    display: block;
    margin-bottom: 25px;
    color: #888;
    font-size: 11px;
    line-height: 1.7;
}

.botao-reenvio {
    width: 100%;
    min-height: 47px;
    border: 1px solid #1a1a1a;
    border-radius: 3px;
    background: #1a1a1a;
    color: #fff;
    font-family: 'Inter', sans-serif;
    font-size: 11px;
    font-weight: 500;
    letter-spacing: 1px;
    text-transform: uppercase;
    cursor: pointer;
    transition: .2s;
}

.botao-reenvio:hover:not(:disabled) {
    background: #444;
    border-color: #444;
}

.botao-reenvio:disabled {
    background: #e5e5e5;
    border-color: #e5e5e5;
    color: #888;
    cursor: not-allowed;
}

.fechar-popup {
    position: absolute;
    top: 13px;
    right: 16px;
    border: none;
    background: transparent;
    color: #888;
    font-size: 25px;
    cursor: pointer;
}

.fechar-popup:hover {
    color: #111;
}

@keyframes aparecer {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

@media (max-width: 500px) {
    .popup-recuperacao {
        padding: 38px 25px;
    }
}
.botao-login-popup {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    min-height: 47px;
    border: 1px solid #1a1a1a;
    border-radius: 3px;
    background: #1a1a1a;
    color: #fff;
    font-family: 'Inter', sans-serif;
    font-size: 11px;
    font-weight: 500;
    letter-spacing: 1px;
    text-decoration: none;
    text-transform: uppercase;
    transition: .2s;
}

.botao-login-popup:hover {
    background: #444;
    border-color: #444;
}
    </style>
</head>

<body>

    <main class="recuperacao-container">

        <header class="marca">
            <span>MEGA STORE</span>
            <p>Moda e identidade</p>
        </header>

        <section class="conteudo">

            <?php if ($tokenValido): ?>

                <span class="identificacao">Segurança da conta</span>

                <h2>Crie uma nova senha</h2>

                <p class="descricao">
                    Escolha uma nova senha para recuperar o acesso à sua conta.
                    Utilize ao menos 8 caracteres, incluindo letras maiúsculas,
                    minúsculas e números.
                </p>

                <form method="POST" action="">

                    <input type="hidden" name="token"
                        value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="campo">
                        <label for="senha">Nova senha</label>
                        <input
                            type="password"
                            id="senha"
                            name="senha"
                            placeholder="Digite sua nova senha"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label for="confirmar_senha">Confirmar nova senha</label>
                        <input
                            type="password"
                            id="confirmar_senha"
                            name="confirmar_senha"
                            placeholder="Digite novamente sua senha"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <button type="submit" name="redefinir_senha" class="botao">
                        Alterar senha
                    </button>

                </form>

            <?php else: ?>

                <span class="identificacao">Acesso à sua conta</span>

                <h2>Esqueceu sua senha?</h2>

                <p class="descricao">
                    Não se preocupe! Informe o e-mail cadastrado
                    em sua conta para receber as instruções de
                    recuperação de senha.
                </p>

                <form method="POST" action="">

                    <div class="campo">
                        <label for="email">E-mail cadastrado</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Digite seu e-mail"
                            autocomplete="email"
                            required
                        >
                    </div>

                    <button type="submit" name="solicitar_recuperacao" class="botao">
                        Enviar link de recuperação
                    </button>

                    <span class="aviso-span">
                        Não encontrou o e-mail? Verifique também sua
                        caixa de spam ou lixo eletrônico.
                    </span>

                </form>

            <?php endif; ?>

            <?php if ($mensagem !== ''): ?>
                <div class="mensagem" role="status">
                    <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <a href="Cadastro_mega_store.php?modo=login" class="voltar">
                ← Voltar para o login
            </a>

        </section>

        <footer class="rodape-card">
            MEGA STORE · TODOS OS DIREITOS RESERVADOS
        </footer>

    </main>
<?php if ($mostrarPopupSenha): ?>

    <div class="popup-overlay" id="popup-senha-alterada">
        <div class="popup-recuperacao">

            <div class="popup-icone">
                ✓
            </div>

            <span class="identificacao">Mega Store</span>

            <h2>Senha alterada!</h2>

            <p>
                Sua senha foi atualizada com sucesso.
                Agora você já pode acessar sua conta utilizando
                sua nova senha.
            </p>

            <a href="Cadastro_mega_store.php?modo=login" class="botao-login-popup">
                Ir para o login
            </a>

        </div>
    </div>

<?php endif; ?>
<?php if ($mostrarPopup && !$tokenValido): ?>

    <div class="popup-overlay" id="popup-recuperacao">
        <div class="popup-recuperacao">

            <button
                type="button"
                class="fechar-popup"
                onclick="fecharPopup()"
                aria-label="Fechar"
            >
                &times;
            </button>

            <div class="popup-icone">
                ✓
            </div>

            <span class="identificacao">Mega Store</span>

            <h2>Verifique seu e-mail</h2>

            <p>
                Sua solicitação foi processada! Se o endereço informado
                estiver cadastrado, você receberá um link para redefinir
                sua senha.
            </p>

            <span class="aviso-popup">
                Não encontrou a mensagem? Confira também sua caixa de
                spam ou lixo eletrônico.
            </span>

            <form method="POST" action="">
                <input
                    type="hidden"
                    name="email"
                    value="<?= htmlspecialchars($emailFormulario, ENT_QUOTES, 'UTF-8') ?>"
                >

                <button
                    type="submit"
                    name="solicitar_recuperacao"
                    class="botao-reenvio"
                    id="botao-reenvio"
                    disabled
                >
                    Aguarde <span id="contador-reenvio"><?= (int) $tempoRestante ?></span>s
                </button>
            </form>

        </div>
    </div>

<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const contador = document.getElementById('contador-reenvio');
    const botao = document.getElementById('botao-reenvio');

    if (!contador || !botao) return;

    let tempo = parseInt(contador.textContent) || 60;

    botao.disabled = true;

    const intervalo = setInterval(function() {
        tempo--;

        contador.textContent = tempo;

        if (tempo <= 0) {
            clearInterval(intervalo);

            contador.textContent = '';
            botao.textContent = 'Reenviar link de recuperação';
            botao.disabled = false;
        }
    }, 1000);
});

function fecharPopup() {
    const popup = document.getElementById('popup-recuperacao');

    if (popup) {
        popup.style.display = 'none';
    }
}
</script>
</body>
</html>
