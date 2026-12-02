   <?php
        include("../geral/conexao.php");
        if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
        $mail = '';
        $tel = '';
        $senha = '';
        $repsenha = '';
        $email = '';
        $mailErro = '';
        $telErro = '';
        $senhaErro = '';
        $repsenhaErro = '';
        $loginEmailErro = '';
        $loginSenhaErro = '';

        $alerta = array(
            'tipo' => '',
            'texto' => ''
        );
        $modoAtual = (($_GET['modo'] ?? '') === 'login') ? 'login' : 'cadastro';
   ?>
   <?php
   //CADASTRO USUUUUUUUUUUUU
    $data = date('Y/m/d');
    //echo "$data";
     if(isset($_POST["cadastrar"])){
       $user="";//$_POST["user"];
       $mail = isset($_POST["mail"]) ? trim($_POST["mail"]) : '';
       $tel = isset($_POST["tel"]) ? trim($_POST["tel"]) : '';
       $telefone = preg_replace('/\D/', '', $tel);
       $senha = isset($_POST["senha"]) ? $_POST["senha"] : '';
       $repsenha = isset($_POST["repsenha"]) ? $_POST["repsenha"] : '';

       $mailErro = '';
       $telErro = '';
       $senhaErro = '';
       $repsenhaErro = '';

       if($mail == ''){
         $mailErro = 'Digite seu email';
       }
       if($telefone == ''){
         $telErro = 'Digite seu telefone';
       }
       if(strlen($telefone ) != 11 && $tel != ''){
         $telErro = 'Digite um telefone válido';
       }
      // Verifica se o telefone já está cadastrado
if ($telefone !== '' && in_array(strlen($telefone), [10, 11])) {
    $sql = "SELECT id_usuario
            FROM tb_usuario
            WHERE REPLACE(REPLACE(REPLACE(REPLACE(numero, '(', ''), ')', ''), '-', ''), ' ', '') = ?
            LIMIT 1";

    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "s", $telefone);
    mysqli_stmt_execute($stmt);

    $telefoneExistente = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($telefoneExistente) {
        $telErro = 'Este telefone já está cadastrado.';
    }
}
       if($senha == ''){
         $senhaErro = 'Digite a senha';
       }
       if($repsenha == ''){
         $repsenhaErro = 'Repita a senha';
       }

       if($senha != $repsenha && $senha != '' && $repsenha != ''){
         $repsenhaErro = 'As senhas não coincidem';
       }

       //variaveis para verificar se a senha é valida
        $tamanhoMinimo = false;
        $temMaiuscula = false;
        $temMinuscula = false;
        $temNumero = false;
        $temEspaco = false;
       for ($i = 0; $i < strlen($senha); $i++) {
          $char = $senha[$i];
          if (strlen($senha) >= 8) {
              $tamanhoMinimo = true;
          }
          if (ctype_upper($char)) {
              $temMaiuscula = true;
          }
          if (ctype_lower($char)) {
              $temMinuscula = true;
          }
          if (ctype_digit($char)) {
              $temNumero = true;
          }
          if ($char == " ") {
              $temEspaco = true;
          }
       }

      if($senha != '' && !$tamanhoMinimo){
        $senhaErro = 'A senha deve ter no mínimo 8 caracteres';
      }
      if($senha != '' && !$temMaiuscula){
        $senhaErro = 'A senha deve ter pelo menos 1 letra maiúscula';
      }
      if($senha != '' && !$temMinuscula){
        $senhaErro = 'A senha deve ter pelo menos 1 letra minúscula';
      }
      if($senha != '' && !$temNumero){
        $senhaErro = 'A senha deve ter pelo menos 1 número';
      }
      if($temEspaco){
        $senhaErro = 'A senha não pode conter espaços';
      }
      

      $sql = "SELECT *
              FROM tb_usuario
              WHERE email = '$mail'";
      $r = mysqli_query($con, $sql);
      if ($mail != '' && mysqli_num_rows($r) > 0) {
        $mailErro = 'Este email já está cadastrado';
      }

       if($mailErro == '' && $telErro == '' && $senhaErro == '' && $repsenhaErro == ''){
        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
        $sql = "INSERT INTO tb_usuario (nome_usuario, email, senha, numero, tipo, data_cadastro, modo_tela) 
                VALUES ('$user', '$mail', '$senha_hash', '$telefone', '0', '$data', '0')";
         $r= mysqli_query($con,$sql);
         $_SESSION['id_usuario'] = mysqli_insert_id($con);
         $_SESSION['usuario_logado'] = true;

         $alerta['tipo'] = 'sucesso';
         $alerta['texto'] = 'Usuario cadastrado com sucesso.';
         header("Location: ../home/Tl_principal.php");
         exit;
       }
     }
     //LOGIN USUUUUUUUUUUUU
     if(isset($_POST["login"])){
        $modoAtual = 'login';
                $email = isset($_POST["loginmail"]) ? trim($_POST["loginmail"]) : '';
                $senha = isset($_POST["loginsenha"]) ? $_POST["loginsenha"] : '';
                $loginEmailErro = '';
                $loginSenhaErro = '';

                if($email == ''){
                    $loginEmailErro = 'Digite o email';
                }
                if($senha == ''){
                    $loginSenhaErro = 'Digite a senha';
                }

                if($loginEmailErro == '' && $loginSenhaErro == ''){
                    $sql = "SELECT * 
                            FROM tb_usuario 
                            WHERE email = '$email'";
                    $r = mysqli_query($con, $sql);
                    if (mysqli_num_rows($r) > 0) {
                     $usuario = mysqli_fetch_assoc($r);
                        if(password_verify($senha, $usuario["senha"])){  
                            $_SESSION['id_usuario'] = $usuario['id_usuario'];
                            $_SESSION['usuario_logado'] = true;
                            $alerta['tipo'] = 'sucesso';
                            $alerta['texto'] = 'Login realizado com sucesso!';
                            if($usuario['tipo'] == 1){
                                header("Location: ../admin/gerenciar_pedidos.php");
                            }else{
                                header("Location: ../home/Tl_principal.php");
                                exit;
                            }
                            
                        }else{
                            $loginSenhaErro = 'Senha incorreta';
                        }
                    } else {
                        $loginEmailErro = 'Email não encontrado';
                    }
                }

                if($loginEmailErro != '' || $loginSenhaErro != ''){
                    $alerta['tipo'] = 'erro';
                    $alerta['texto'] = $loginEmailErro != '' ? $loginEmailErro : $loginSenhaErro;
                }
             }
    ?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../imagens_design/megastore_icon.png">
    <title>Mega Store - Login e Cadastro</title>
    
    <!-- Importing Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Importing FontAwesome -->
    <script src="https://kit.fontawesome.com/64d58efce2.js" crossorigin="anonymous"></script>
    
    <link rel="stylesheet" href="../mega-store/css/style.css">
    <link rel="stylesheet" href="../geral/css/cabecalho.css">
    <link rel="stylesheet" href="Cadastro_mega_store.css">
    <link rel="stylesheet" href="../geral/css/footer.css">
</head>

<body>
    <?php include ('../geral/head.php'); ?>
    <div class="container<?= $modoAtual === 'login' ? ' sign-in-mode' : '' ?>" id="container">
        <!-- lado esquerdo: area de cadastro -->
        <div class="form-container">
            <div class="forms-wrapper">

                <!-- Cadastro Form -->
                <form method="POST" action="" class="account-form sign-up-form" id="formcad">
                    
                    <h2 class="title">Criar nova conta</h2>
                    <p class="subtitle">Junte-se à Mega Store e aproveite ofertas exclusivas.</p>

                    <div class="input-wrap">
                        <div class="input-field">
                            <i class="fas fa-envelope"></i>
                            <input type="email" placeholder="Email" name="mail" id="mailcad" value="<?= htmlspecialchars($mail ?? '') ?>" />
                        </div>
                        <?php if (!empty($mailErro)): ?>
                            <div class="zara-field-error" role="alert"><?= htmlspecialchars($mailErro) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="input-wrap">
    <div class="input-field">
        <i class="fas fa-lock"></i>
        <input type="password" placeholder="Senha" name="senha" id="senhaCadastro" value="<?= htmlspecialchars($senha ?? '') ?>" />

        <button type="button" class="toggle-password" data-target="senhaCadastro" aria-label="Mostrar senha">
            <img src="olho_fx.png" alt="Mostrar senha">
        </button>
    </div>
    <?php if (!empty($senhaErro)): ?>
        <div class="zara-field-error" role="alert"><?= htmlspecialchars($senhaErro) ?></div>
    <?php endif; ?>
</div>

                    <div class="input-wrap">
    <div class="input-field">
        <i class="fas fa-lock"></i>
        <input type="password" placeholder="Confirmar Senha" name="repsenha" id="repsenhaCadastro" value="<?= htmlspecialchars($repsenha ?? '') ?>" />

        <button type="button" class="toggle-password" data-target="repsenhaCadastro" aria-label="Mostrar senha">
            <img src="olho_fx.png" alt="Mostrar senha">
        </button>
    </div>
    <?php if (!empty($repsenhaErro)): ?>
        <div class="zara-field-error" role="alert"><?= htmlspecialchars($repsenhaErro) ?></div>
    <?php endif; ?>
</div>

                    <div class="input-wrap">
                        <div class="input-field">
                            <i class="fas fa-phone"></i>
                            <input type="varchar" placeholder="Telefone" id="telefone" name="tel" MAXLENGTH="15" value="<?= htmlspecialchars($tel ?? '') ?>" />
                        </div>
                        <?php if (!empty($telErro)): ?>
                            <div class="zara-field-error" role="alert"><?= htmlspecialchars($telErro) ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn solid" name="cadastrar">Cadastrar-se</button>

                    <div class="divider">
                        <span>Já possui uma conta?</span>
                    </div>

                    <button type="button" class="btn outline" id="sign-in-btn">Fazer Login</button>
                    
                    
                </form>

                <!-- Login Form -->
                <form method="POST" action="" class="account-form sign-in-form" id="formlogin">
                    
                    <h2 class="title">Bem-vindo de volta!</h2>
                    <p class="subtitle">Acesse sua conta e continue comprando com a gente.</p>

                    <div class="input-wrap">
                        <div class="input-field">
                            <i class="fas fa-envelope"></i>
                            <input type="email" placeholder="Email" name="loginmail" value="<?= htmlspecialchars($email ?? '') ?>" />
                        </div>
                        <?php if (!empty($loginEmailErro)): ?>
                            <div class="zara-field-error" role="alert"><?= htmlspecialchars($loginEmailErro) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="input-wrap">
    <div class="input-field">
        <i class="fas fa-lock"></i>
        <input type="password" placeholder="Senha" name="loginsenha" id="senhaLogin" />

        <button type="button" class="toggle-password" data-target="senhaLogin" aria-label="Mostrar senha">
            <img src="olho_fx.png" alt="Mostrar senha">
        </button>
    </div>
    <?php if (!empty($loginSenhaErro)): ?>
        <div class="zara-field-error" role="alert"><?= htmlspecialchars($loginSenhaErro) ?></div>
    <?php endif; ?>
</div>

                    <button type="submit" class="btn solid" name="login">Fazer Login</button>
                    <a href="esquece_senha.php" style="text-decoration: underline;">Esqueceu sua senha?</a>

                    <div class="divider">
                        <span>Não possui uma conta?</span>
                    </div>

                    <button type="button" class="btn outline" id="sign-up-btn">Cadastrar-se</button>
                </form>

            </div>
        </div>

        <!-- Lado das imagens -->
<div class="carousel-container">
    <div class="carousel-content">
        <div class="carousel-overlay"></div>

        <!-- Imagem do cadastro -->
        <div class="auth-image auth-image-cadastro">
            <div class="carousel-text">
                <h2>Descubra as<br>Melhores Ofertas</h2>
                <p>Qualidade, segurança e tudo que você precisa em um só lugar.</p>
            </div>
        </div>

        <!-- Imagem do login -->
        <div class="auth-image auth-image-login">
            <div class="carousel-text">
                <h2>Bem-vindo<br>de volta</h2>
                <p>Seu estilo, suas escolhas, sua Mega Store.</p>
            </div>
        </div>
    </div>
</div>
    </div>


<script>
    const signInBtn = document.querySelector("#sign-in-btn");
    const signUpBtn = document.querySelector("#sign-up-btn");
    const container = document.querySelector("#container");

    signInBtn.addEventListener("click", () => {
        container.classList.add("sign-in-mode");
    });

    signUpBtn.addEventListener("click", () => {
        container.classList.remove("sign-in-mode");
    });
</script>
<script>
  const inputTelefone = document.getElementById('telefone');

  inputTelefone.addEventListener('input', (e) => {
    let valor = e.target.value.replace(/\D/g, ''); // Remove tudo que não for número
    valor = valor.replace(/^(\d{2})(\d)/g, '($1) $2'); // Coloca parênteses no DDD
    valor = valor.replace(/(\d)(\d{4})$/, '$1-$2'); // Coloca o hífen antes dos últimos 4 dígitos
    e.target.value = valor;
  });
</script>
<script>
    document.querySelectorAll('.toggle-password').forEach(botao => {
        botao.addEventListener('click', () => {
            const input = document.getElementById(botao.dataset.target);
            const imagem = botao.querySelector('img');

            if (input.type === 'password') {
                input.type = 'text';
                imagem.src = 'olho_ab.png';
                imagem.alt = 'Ocultar senha';
                botao.setAttribute('aria-label', 'Ocultar senha');
            } else {
                input.type = 'password';
                imagem.src = 'olho_fx.png';
                imagem.alt = 'Mostrar senha';
                botao.setAttribute('aria-label', 'Mostrar senha');
            }
        });
    });
</script>
<?php include __DIR__ . '/../geral/footer.php'; ?>
</body>
</html>