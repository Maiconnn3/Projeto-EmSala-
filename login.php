<?php
session_start();
// Supondo que você tenha validado as credenciais do usuário
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $usuario = $_POST['usuario'];
    $senha = $_POST['senha'];

    // Aqui você pode validar as credenciais (exemplo fictício)
    if ($usuario === 'admin' && $senha === 'admin') {
        $_SESSION['user'] = $usuario; // Armazenar o usuário na sessão
        header("Location: loading.php"); // Redireciona para a tela de carregamento
        exit;
    } else {
        echo "<script>alert('Usuário ou senha incorretos.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-color: #f0f2f5;
        }
        .login-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        h2 {
            margin-bottom: 20px;
        }
        .btn-primary {
            width: 100%;
        }
        .forgot-password {
            display: block;
            margin-top: 10px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Login</h2>
        <form action="" method="post">
            <div class="form-group">
                <label for="usuario">Usuário:</label>
                <input type="text" class="form-control" id="usuario" name="usuario" value="admin" readonly>
            </div>
            <div class="form-group">
                <label for="senha">Senha:</label>
                <input type="password" class="form-control" id="senha" name="senha" value="admin" readonly>
            </div>
            <button type="submit" class="btn btn-primary">Entrar</button>
            <a href="senha.php" class="forgot-password">Esqueceu a senha?</a>
        </form>
    </div>
</body>
</html>