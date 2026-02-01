<?php
session_start();
// Aqui você pode verificar se o usuário está logado
// Exemplo: if (!isset($_SESSION['user'])) { header("Location: login.php"); exit; }
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carregando...</title>
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-color: white;
            text-align: center;
        }
        #logo {
            width: 200px; /* ajuste o tamanho da logo conforme necessário */
            margin-bottom: 20px;
        }
        h1 {
            font-size: 24px;
            color: #333;
            font: arial;
        }
    </style>
    <script>
        // Redireciona para index.php após 3 segundos
        setTimeout(function() {
            window.location.href = 'index.php';
        }, 3000);
    </script>
</head>
<body>
    <div id="loading">
        <img id="logo" src="Emsala_magna.png" alt="Emsala Logo">
        <h1>Iniciando... </h1>
    </div>
</body>
</html>