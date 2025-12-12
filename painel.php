<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$nome_usuario = $_SESSION['usuario_nome'];
$usuario_id = $_SESSION['usuario_id'];

$sql = "SELECT * FROM personagens WHERE usuario_id = :uid ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':uid', $usuario_id);
$stmt->execute();
$personagens = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Sessões - Tormenta 20</title>
    <link rel="stylesheet" href="assets/css/style.css?v=painel_v2">
    <style>
        .modal-entrar-overlay, .modal-confirm-overlay {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.85); z-index: 10000;
            justify-content: center; align-items: center;
            backdrop-filter: blur(2px);
        }
        .modal-content-small {
            background: #222; border: 2px solid #c30f0f; border-radius: 8px;
            padding: 25px; width: 90%; max-width: 400px; text-align: center;
            box-shadow: 0 0 30px rgba(195, 15, 15, 0.2);
            animation: slideUp 0.3s ease-out;
        }
        .input-codigo {
            background: #333; border: 1px solid #555; color: #fff;
            font-size: 1.5em; text-align: center; letter-spacing: 3px;
            width: 100%; padding: 10px; margin: 15px 0; border-radius: 4px; text-transform: uppercase;
        }
        .select-personagem {
            background: #333; border: 1px solid #555; color: #fff;
            width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 4px;
        }
    </style>
</head>
<body>

    <header class="site-header">
        <div class="header-left">
            <span style="color: #c30f0f; font-weight: bold; font-size: 1.2em;">CAMPANHA E FICHAS</span>
        </div>
        <div class="header-right">
            <div style="display: flex; align-items: center; gap: 15px;">
                <span style="color: #aaa; font-size: 0.9em;">Olá, <strong><?php echo htmlspecialchars($nome_usuario); ?></strong></span>
                <a href="painel_mestre.php" class="btn-logout">Serei o mestre</a>
                <a href="logout.php" class="btn-logout">Sair</a>
                <img src="dragao.png" alt="Logo" class="header-logo-img" onerror="this.style.display='none'">
            </div>
        </div>
    </header>

    <div class="dashboard-container">
        
        <div class="welcome-section">
            <div class="welcome-text">
                <h1>Meus Personagens</h1>
            </div>
            <div style="display:flex; gap:10px;">
                <button class="btn-novo" style="background-color: #444;" onclick="abrirModalEntrar()">Entrar em Campanha</button>
                <a href="criar_ficha.php"><button class="btn-novo">Novo Personagem</button></a>
            </div>
        </div>

        <?php if (count($personagens) > 0): ?>
            <div class="fichas-grid">
                <?php foreach ($personagens as $pj): ?>
                    <?php $foto = !empty($pj['foto_caminho']) ? $pj['foto_caminho'] : 'https://via.placeholder.com/150/333/c30f0f?text=T20'; ?>
                    <div class="ficha-card">
                        <img src="<?php echo $foto; ?>" alt="Personagem" class="card-foto">
                        <div class="card-info">
                            <h3><?php echo htmlspecialchars($pj['nome_personagem']); ?></h3>
                            <div class="card-tags">
                                <span class="card-level">Nvl <?php echo $pj['nivel']; ?></span>
                                <span class="card-tag"><?php echo htmlspecialchars($pj['raca']); ?></span>
                                <span class="card-tag"><?php echo htmlspecialchars($pj['classe']); ?></span>
                            </div>
                        </div>
                        <div class="card-actions">
                            <a href="ficha.php?id=<?php echo $pj['id']; ?>" style="text-decoration:none;"><button class="btn-card btn-abrir">ABRIR</button></a>
                            <button class="btn-card btn-excluir" onclick="confirmarExclusao(<?php echo $pj['id']; ?>, '<?php echo addslashes($pj['nome_personagem']); ?>')">Excluir</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="vazio-msg">
                <h3 style="color: #aaa;">Nenhum personagem encontrado.</h3>
                <p>A tormenta espera por você.</p>
                <br>
                <a href="criar_ficha.php"><button class="btn-novo">Crie seu personagem</button></a>
            </div>
        <?php endif; ?>

    </div>

    <div id="modalEntrar" class="modal-entrar-overlay">
        <div class="modal-content-small">
            <h2 class="modal-titulo">ENTRAR EM MESA</h2>
            <p style="color:#ccc; font-size:0.9em;">Insira o código fornecido pelo Mestre</p>
            <form id="formEntrarCampanha">
                <input type="hidden" name="acao" value="entrar">
                <input type="text" name="codigo" class="input-codigo" placeholder="CÓDIGO" required>
                <label style="color:#aaa; display:block; text-align:left; margin-bottom:5px;">Escolha o Personagem:</label>
                <select name="personagem_id" class="select-personagem" required>
                    <?php foreach ($personagens as $pj): ?>
                        <option value="<?php echo $pj['id']; ?>"><?php echo htmlspecialchars($pj['nome_personagem']); ?> (Nvl <?php echo $pj['nivel']; ?>)</option>
                    <?php endforeach; ?>
                </select>
                <div class="modal-actions">
                    <button type="button" class="btn-cancelar" onclick="document.getElementById('modalEntrar').style.display='none'">Cancelar</button>
                    <button type="submit" class="btn-confirmar">Entrar</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalConfirmacao" class="modal-confirm-overlay">
        <div class="modal-content-small">
            <h2 class="modal-titulo">TEM CERTEZA?</h2>
            <p id="textoConfirmacao" class="modal-texto">Essa ação não pode ser desfeita.</p>
            <div class="modal-actions">
                <button type="button" class="btn-cancelar" onclick="fecharModalConfirmacao()">Cancelar</button>
                <button type="button" id="btnConfirmarAcao" class="btn-confirmar">Confirmar</button>
            </div>
        </div>
    </div>

    <div id="modalAviso" class="modal-confirm-overlay">
        <div class="modal-content-small">
            <h2 class="modal-titulo" id="tituloAviso">AVISO</h2>
            <p id="textoAviso" class="modal-texto">...</p>
            <div class="modal-actions">
                <button class="btn-confirmar" onclick="document.getElementById('modalAviso').style.display='none'">OK</button>
            </div>
        </div>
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

    <script>
    function abrirModalEntrar() {
        document.getElementById('modalEntrar').style.display = 'flex';
    }

    function exibirAviso(titulo, msg) {
        document.getElementById('tituloAviso').innerText = titulo;
        document.getElementById('textoAviso').innerText = msg;
        document.getElementById('modalAviso').style.display = 'flex';
    }

    let idParaExcluir = null;

    function confirmarExclusao(id, nome) {
        idParaExcluir = id;
        document.getElementById('textoConfirmacao').innerText = `Deseja realmente apagar a ficha de "${nome}"?`;
        document.getElementById('modalConfirmacao').style.display = 'flex';
        document.getElementById('btnConfirmarAcao').onclick = function() {
            window.location.href = `excluir.php?id=${idParaExcluir}`;
        };
    }

    function fecharModalConfirmacao() {
        document.getElementById('modalConfirmacao').style.display = 'none';
    }

    document.getElementById('formEntrarCampanha').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const btn = this.querySelector('button[type="submit"]');
        const originalText = btn.innerText;
        btn.innerText = '...';

        fetch('api_campanha.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if(data.erro) {
                exibirAviso('ERRO', data.erro);
            } else { 
                exibirAviso('SUCESSO', data.msg); 
                document.getElementById('modalEntrar').style.display = 'none'; 
            }
            btn.innerText = originalText;
        })
        .catch(err => { 
            console.error(err); 
            exibirAviso('ERRO DE CONEXÃO', 'Não foi possível conectar ao servidor.');
            btn.innerText = originalText; 
        });
    });
    </script>
</body>
</html>