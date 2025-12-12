<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['usuario_id'])) { header("Location: index.php"); exit; }

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = $_POST['nome'];
    $desc = $_POST['descricao'];
    $usuario_id = $_SESSION['usuario_id'];
    $codigo = strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));

    try {
        $sql = "INSERT INTO campanhas (usuario_id, nome, descricao, codigo_convite) VALUES (:uid, :nome, :desc, :cod)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':uid' => $usuario_id, ':nome' => $nome, ':desc' => $desc, ':cod' => $codigo]);
        header("Location: painel_mestre.php");
        exit;
    } catch (PDOException $e) {
        echo "Erro: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Nova Campanha - Tormenta 20</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body style="background-color: #1a1a1d;">

    <header class="site-header">
        <div class="header-left">
            <span style="color: #c30f0f; font-weight: bold; font-size: 1.2em;">NOVA CAMPANHA</span>
        </div>
        <div class="header-right">
            <a href="painel_mestre.php" class="btn-logout">Cancelar</a>
        </div>
    </header>

    <div class="criacao-container" style="max-width: 600px; margin-top: 50px;">
        <h2 class="criacao-title" style="text-align: center;">Detalhes da Aventura</h2>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>Nome da Campanha</label>
                <input type="text" name="nome" class="criacao-input" required placeholder="Ex: O Resgate de Valkaria">
            </div>

            <div class="form-group">
                <label>Sinopse / Descrição</label>
                <textarea name="descricao" class="criacao-input" style="height: 150px; resize: vertical;" placeholder="Um breve resumo para você se organizar..."></textarea>
            </div>

            <button type="submit" class="btn-salvar-ficha">CRIAR</button>
        </form>
    </div>

    <footer class="main-footer">
        <div class="footer-content">   
            <div class="copyright-area">
                <p>&copy; 2025 Ficha Tormenta20 - Desenvolvido por <strong>Adriel</strong></p>
                <div class="social-links">
                <a href="https://www.instagram.com/aadriel_furtado/" target="_blank">Instagram</a>
                <a href="https://github.com/adrielfurtado" target="_blank">GitHub</a>
                </div>
            </div>
        </div>
    </footer>

</body>
</html>