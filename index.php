<?php
session_start();
require 'conexao.php';

if (isset($_SESSION['usuario_id'])) { header("Location: painel.php"); exit; }

$mensagem = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];

    if (empty($email) || empty($senha)) {
        $mensagem = "<div class='mensagem erro'>Preencha todos os campos!</div>";
    } else {
        $sql = "SELECT * FROM usuarios WHERE email = :email";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':email', $email);
        $stmt->execute();
        
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($senha, $usuario['senha_hash'])) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            header("Location: painel.php");
            exit;
        } else {
            $mensagem = "<div class='mensagem erro'>E-mail ou senha incorretos!</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-pt">
<head>
    <meta charset="UTF-8">
    <title>Fichas Tormenta 20</title>
    <link rel="stylesheet" href="assets/css/style.css?v=login_olho">
</head>
<body class="login-page">

    <div class="login-container">
        <img src="assets/img/dragao.png" alt="T20 Logo" class="login-logo">
        <h2 class="login-title">Comece sua aventura</h2>
        <?php echo $mensagem; ?>

        <form method="POST" action="" class="login-form">
            <label>E-mail</label>
            <input type="email" name="email" placeholder="seu@email.com" required>

            <label>Senha</label>
            <div class="senha-wrapper">
                <input type="password" name="senha" id="inputSenha" placeholder="******" required>
                <button type="button" class="btn-olho" onclick="toggleSenha('inputSenha', this)" tabindex="-1">
                    <svg id="olho-fechado" viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                </button>
            </div>

            <button type="submit" class="btn-login">Entrar</button>
        </form>

        <a href="cadastro.php" class="login-link">Criar uma conta</a>
    </div>

    <script>
    function toggleSenha(idInput, btn) {
        const input = document.getElementById(idInput);
        const tipoAtual = input.type;
        
        if (tipoAtual === 'password') {
            input.type = 'text';
            btn.innerHTML = '<svg viewBox="0 0 24 24"><path d="M11.83 9L15 12.16V12a3 3 0 0 0-3-3h-.17zm-4.3.8l1.55 1.55c-.05.21-.08.43-.08.65a3 3 0 0 0 3 3c.22 0 .44-.03.65-.08l1.55 1.55c-.67.33-1.41.53-2.2.53a5 5 0 0 1-5-5c0-.79.2-1.53.53-2.2zM2 4.27l2.28 2.28.46.46A11.86 11.86 0 0 0 1 12c1.73 4.39 6 7.5 11 7.5 1.55 0 3.03-.3 4.38-.84l.42.42L19.73 22 21 20.73 3.27 3 2 4.27zM12 7a5 5 0 0 1 5 5c0 .64-.13 1.25-.36 1.81l2.62 2.62c1.46-1.53 2.53-3.4 2.74-5.43C20.27 7.61 16 4.5 11 4.5c-1.55 0-3.03.3-4.38.84l2.18 2.18C9.64 7.21 10.3 7 11 7z"/></svg>';
        } else {
            input.type = 'password';
            btn.innerHTML = '<svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>';
        }
    }
    </script>

</body>
</html>