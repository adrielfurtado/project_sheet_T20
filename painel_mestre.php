<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['usuario_id'])) { header("Location: index.php"); exit; }

$usuario_id = $_SESSION['usuario_id'];
$nome_usuario = $_SESSION['usuario_nome'];

$sql = "SELECT *, (SELECT COUNT(*) FROM campanha_jogadores WHERE campanha_id = campanhas.id) as qtd_jogadores 
        FROM campanhas WHERE usuario_id = :uid ORDER BY data_criacao DESC";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':uid', $usuario_id);
$stmt->execute();
$campanhas = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Mestre - Tormenta 20</title>
    <link rel="stylesheet" href="assets/css/style.css?v=mestre_v2">
    <style>
        .modal-confirm-overlay {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.85); z-index: 20000;
            justify-content: center; align-items: center;
            backdrop-filter: blur(2px);
        }
        .modal-content-small {
            background: #222; border: 2px solid #c30f0f; border-radius: 8px;
            padding: 25px; width: 90%; max-width: 400px; text-align: center;
            box-shadow: 0 0 30px rgba(195, 15, 15, 0.2);
            animation: slideUp 0.3s ease-out;
        }
    </style>
</head>
<body>

    <header class="site-header">
        <div class="header-left">
            <span style="color: #c30f0f; font-weight: bold; font-size: 1.2em;">ÁREA DO MESTRE</span>
        </div>
        <div class="header-right">
            <a href="painel.php" class="btn-logout">Voltar para Jogador</a>
        </div>
    </header>

    <div class="dashboard-container">
        
        <div class="welcome-section">
            <div class="welcome-text">
                <h1>Minhas Mesas</h1>
            </div>
            <a href="criar_campanha.php">
                <button class="btn-novo">Nova Mesa</button>
            </a>
        </div>

        <?php if (count($campanhas) > 0): ?>
            <div class="fichas-grid">
                <?php foreach ($campanhas as $camp): ?>
                    <div class="campanha-card">
                        <div>
                            <h3 class="campanha-titulo"><?php echo htmlspecialchars($camp['nome']); ?></h3>
                            <p style="color: #ccc; font-size: 0.9em; margin-bottom: 10px;">
                                <?php echo htmlspecialchars(substr($camp['descricao'], 0, 80)) . '...'; ?>
                            </p>
                            
                            <div class="campanha-codigo" onclick="copiarCodigo('<?php echo $camp['codigo_convite']; ?>')" title="Clique para copiar">
                                <?php echo $camp['codigo_convite']; ?>
                            </div>
                            <small style="color:#777; display:block; text-align:center;">Código de Convite</small>
                        </div>

                        <a href="ver_campanha.php?id=<?php echo $camp['id']; ?>" style="text-decoration:none; margin-top:15px;">
                            <button class="btn-mestre">ABRIR MESA</button>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="vazio-msg">
                <h3>Nenhuma campanha criada.</h3>
                <p>Comece sua aventura agora.</p>
                <br>
                <a href="criar_campanha.php"><button class="btn-novo">Criar Campanha</button></a>
            </div>
        <?php endif; ?>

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

    <div id="modalAviso" class="modal-confirm-overlay">
        <div class="modal-content-small">
            <h2 class="modal-titulo" id="tituloAviso">AVISO</h2>
            <p id="textoAviso" class="modal-texto">Mensagem aqui...</p>
            <div class="modal-actions">
                <button class="btn-confirmar" onclick="document.getElementById('modalAviso').style.display='none'">OK</button>
            </div>
        </div>
    </div>

    <script>
    function exibirAviso(titulo, mensagem) {
        document.getElementById('tituloAviso').innerText = titulo;
        document.getElementById('textoAviso').innerText = mensagem;
        document.getElementById('modalAviso').style.display = 'flex';
    }

    function copiarCodigo(codigo) {
        navigator.clipboard.writeText(codigo).then(() => {
            exibirAviso('SUCESSO', 'Código copiado para a área de transferência!');
        }).catch(err => {
            console.error('Erro ao copiar', err);
            exibirAviso('ERRO', 'Não foi possível copiar o código automaticamente.');
        });
    }
    </script>

</body>
</html>