<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['usuario_id']) || !isset($_GET['id'])) { header("Location: painel_mestre.php"); exit; }

$campanha_id = $_GET['id'];
$usuario_id = $_SESSION['usuario_id'];

$stmt = $pdo->prepare("SELECT * FROM campanhas WHERE id = :cid AND usuario_id = :uid");
$stmt->execute([':cid' => $campanha_id, ':uid' => $usuario_id]);
$campanha = $stmt->fetch();

if (!$campanha) { echo "Acesso negado."; exit; }
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Mesa: <?php echo htmlspecialchars($campanha['nome']); ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=vtt_final_offline">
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
        #lista-npcs { align-items: start; }
    </style>
</head>
<body>

    <header class="site-header layout-wide" style="border-bottom-color: #c30f0f;">
        <div class="header-left">
            <span style="color: #c30f0f; font-weight: bold; font-size: 1.2em; text-transform: uppercase;">
                MESA: <?php echo htmlspecialchars($campanha['nome']); ?>
            </span>
        </div>
        <div class="header-right">
            <span style="background:#333; color:#fff; padding:5px 10px; border-radius:4px; font-family:monospace; margin-right:15px; border:1px dashed #666;" title="Código de Convite">
                CÓD: <?php echo $campanha['codigo_convite']; ?>
            </span>
            <a href="painel_mestre.php" class="btn-logout">Voltar</a>
        </div>
    </header>

    <div class="dashboard-container" style="max-width: 1600px;">
        
        <div class="mestre-layout">
            <div class="area-jogadores">
                <div id="grid-jogadores" class="player-grid">
                    <p style="color:#777; text-align:center;">Carregando...</p>
                </div>
            </div>
            <div class="area-log">
                <div class="log-header">HISTÓRICO DE DADOS</div>
                <div id="log-conteudo" class="log-content"></div>
            </div>
        </div>

        <div class="dashboard-row">
            <div class="painel-box">
                <div class="painel-header">
                    Iniciativa / Combate
                </div>
                <div class="painel-content">
                    <table class="init-table">
                        <thead><tr><th>Nome</th><th width="50">Init</th><th width="50">Dano</th><th width="60">Ações</th></tr></thead>
                        <tbody id="lista-iniciativa"></tbody>
                    </table>
                </div>
                <form class="mini-form" onsubmit="addIniciativa(event)">
                    <input type="text" name="nome" class="mini-input" placeholder="Nome" required>
                    <input type="number" name="valor" class="mini-input" style="max-width:60px" placeholder="Val" required>
                    <button type="submit" class="btn-mini-add">+</button>
                </form>
            </div>

            <div class="painel-box">
                <div class="painel-header">Anotações do Mestre</div>
                <div class="painel-content">
                    <textarea id="anotacoes-mestre" class="textarea-notas" placeholder="Escreva aqui..." oninput="salvarNotasDebounce()"></textarea>
                </div>
            </div>
        </div>

        <div class="dashboard-row" style="grid-template-columns: 1fr;">
            <div class="painel-box" style="height: auto; min-height: 250px;">
                <div class="painel-header">
                    <span>Fichas Rápidas (NPCs e Monstros)</span>
                    <button class="btn-mini-add" onclick="toggleFormNPC()">Criar</button>
                </div>
                
                <div id="form-npc" style="display:none; padding:15px; background:#222; border-bottom:1px solid #444;">
                    <form onsubmit="addNPC(event)" style="display:grid; grid-template-columns: repeat(4, 1fr); gap:10px;">
                        <input type="text" name="nome" class="mini-input" placeholder="Nome do NPC / Monstro" required style="grid-column: span 2;">
                        <input type="text" name="tipo" class="mini-input" placeholder="Tipo" style="grid-column: span 2;">
                        <input type="number" name="pv" class="mini-input" placeholder="PV Total">
                        <input type="number" name="def" class="mini-input" placeholder="Defesa">
                        <input type="text" name="res" class="mini-input" placeholder="Resistências" style="grid-column: span 2;">
                        <textarea name="hab" class="mini-input textarea-large" placeholder="Habilidades / Ataques"></textarea>
                        <button type="submit" class="btn-mini-add" style="grid-column: span 4; padding:10px;">SALVAR FICHA</button>
                    </form>
                </div>

                <div class="painel-content" id="lista-npcs" style="display:grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap:10px;"></div>
            </div>
        </div>

    </div>

    <footer class="main-footer layout-wide">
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

    <div id="modalConfirmacao" class="modal-confirm-overlay">
        <div class="modal-content-small">
            <h2 class="modal-titulo">CONFIRMAR AÇÃO</h2>
            <p id="textoConfirmacao" class="modal-texto">Tem certeza?</p>
            <div class="modal-actions">
                <button type="button" class="btn-cancelar" onclick="fecharModal()">Cancelar</button>
                <button type="button" id="btnConfirmarAcao" class="btn-confirmar">SIM</button>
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

    <script>
    const campanhaId = <?php echo $campanha_id; ?>;
    let timerNotas = null;
    let acaoConfirmacao = null;

    function atualizarDashboard() {
        fetch(`api_mestre.php?campanha_id=${campanhaId}`)
            .then(r => r.json())
            .then(data => {
                renderJogadores(data.jogadores);
                renderHistorico(data.historico);
                renderIniciativas(data.iniciativas);
                renderNPCs(data.npcs);
                
                const notasEl = document.getElementById('anotacoes-mestre');
                if (document.activeElement !== notasEl && data.anotacoes !== notasEl.value) {
                    notasEl.value = data.anotacoes || '';
                }
            });
    }

    function renderJogadores(jogadores) {
        const grid = document.getElementById('grid-jogadores');
        if (!jogadores || jogadores.length === 0) {
            grid.innerHTML = '<p style="color:#777; text-align:center; padding:20px;">Mesa Vazia</p>';
            return;
        }
        let html = '';
        jogadores.forEach(p => {
            const pvPct = Math.min(100, Math.max(0, (p.pv_atual/p.pv_total)*100));
            const pmPct = Math.min(100, Math.max(0, (p.pm_atual/p.pm_total)*100));
            
            const foto = p.foto_caminho ? p.foto_caminho : 'assets/img/dragao.png';
            
            html += `
            <div class="player-card">
                <button class="btn-icon btn-del" style="position:absolute; top:10px; right:10px; background:#222; border-radius:50%; width:25px; height:25px;" 
                        onclick="kickPlayer(${p.id}, '${p.nome_personagem}')" title="Remover da Mesa">×</button>
                <div class="player-header">
                    <img src="${foto}" class="player-img" style="border-color: #c30f0f;" onerror="this.src='assets/img/dragao.png'">
                    <div><h3 style="margin:0; color:#fff; font-size:1em;">${p.nome_personagem}</h3><small style="color:#aaa;">${p.classe} Nvl ${p.nivel}</small></div>
                </div>
                <div><div class="bar-container"><div class="bar-fill" style="width:${pvPct}%; background:#c30f0f;"></div><div class="bar-text">${p.pv_atual}/${p.pv_total}</div></div></div>
                <div><div class="bar-container"><div class="bar-fill" style="width:${pmPct}%; background:#0055ff;"></div><div class="bar-text">${p.pm_atual}/${p.pm_total}</div></div></div>
                <div class="status-row"><div class="stat-box"><span class="stat-label">Defesa</span> <span style="color:#c30f0f; font-weight:bold;">${p.defesa}</span></div></div>
                <a href="ficha.php?id=${p.id}" target="_blank" style="margin-top:5px;"><button class="btn-ver-ficha">FICHA</button></a>
            </div>`;
        });
        grid.innerHTML = html;
    }

    function renderHistorico(historico) {
        const div = document.getElementById('log-conteudo');
        if (!historico) return;
        
        const imgDado = '<img src="assets/img/dado.png" style="width:18px; height:18px; vertical-align:middle; margin-right:2px; transform:translateY(-2px); filter:drop-shadow(0 1px 1px rgba(0,0,0,0.5));" alt="dado">';

        let html = '';
        historico.forEach(h => {
            const foto = h.foto_caminho ? h.foto_caminho : 'assets/img/dragao.png';
            
            let msgTratada = h.mensagem.replace(/🎲/g, imgDado);
            msgTratada = msgTratada.replace(/Dados:/gi, imgDado);

            html += `<div class="log-item">
                <img src="${foto}" class="log-avatar" onerror="this.src='assets/img/dragao.png'">
                <div class="log-info"><span class="log-autor" style="color:#c30f0f;">${h.nome_personagem}</span><span class="log-msg">${msgTratada}</span></div>
                <div class="log-time">${h.hora}</div>
            </div>`;
        });
        if (div.innerHTML !== html) div.innerHTML = html;
    }

    function renderIniciativas(iniciativas) {
        const tbody = document.getElementById('lista-iniciativa');
        if (!iniciativas || tbody.querySelector('input:focus')) return;
        let html = '';
        iniciativas.forEach(i => {
            html += `<tr>
                <td>${i.nome}</td>
                <td><input type="number" class="init-input" value="${i.valor_iniciativa}" onchange="attIniciativa(${i.id}, 'valor_iniciativa', this.value)"></td>
                <td><input type="number" class="init-input" style="color:#ff4d4d;" value="${i.dano_acumulado}" onchange="attIniciativa(${i.id}, 'dano_acumulado', this.value)"></td>
                <td style="display:flex; gap:5px;">
                    <button class="btn-move" onclick="moverIniciativa(${i.id}, 'up')">▲</button>
                    <button class="btn-move" onclick="moverIniciativa(${i.id}, 'down')">▼</button>
                    <button class="btn-icon btn-del" onclick="delIniciativa(${i.id})">×</button>
                </td>
            </tr>`;
        });
        tbody.innerHTML = html;
    }

    function renderNPCs(npcs) {
        const div = document.getElementById('lista-npcs');
        if (!npcs) return;
        let html = '';
        npcs.forEach(n => {
            const pvPct = Math.min(100, Math.max(0, (n.pv_atual/n.pv_total)*100));
            html += `<div class="npc-card">
                <div class="npc-header" style="color:#c30f0f;">
                    ${n.nome} <span class="npc-type">${n.tipo}</span> 
                    <button class="btn-icon btn-del" onclick="delNPC(${n.id})">×</button>
                </div>
                
                <div class="npc-life-ctrl">
                    <button class="btn-npc-life" onclick="alterarVidaNPC(${n.id}, -5)">«</button>
                    <button class="btn-npc-life" onclick="alterarVidaNPC(${n.id}, -1)">‹</button>
                    <div class="npc-bar-container">
                        <div class="npc-bar-fill" style="width:${pvPct}%;"></div>
                        <div class="npc-bar-text">${n.pv_atual} / ${n.pv_total}</div>
                    </div>
                    <button class="btn-npc-life" onclick="alterarVidaNPC(${n.id}, 1)">›</button>
                    <button class="btn-npc-life" onclick="alterarVidaNPC(${n.id}, 5)">»</button>
                </div>

                <div class="npc-stats"><span>Defesa: ${n.defesa}</span></div>
                <div class="npc-desc">${n.resistencias ? 'Res: '+n.resistencias : ''}</div>
                <div class="npc-desc" style="margin-top:5px;">${n.habilidades}</div>
            </div>`;
        });
        div.innerHTML = html;
    }

    function sendAction(data) {
        data.append('campanha_id', campanhaId);
        fetch('api_mestre_actions.php', { method: 'POST', body: data })
            .then(r => r.json())
            .then(d => { 
                if(d.status === 'sucesso') atualizarDashboard(); 
                else exibirAviso('ERRO', d.erro || 'Erro desconhecido');
            })
            .catch(err => {
                console.error("Erro fetch:", err);
                exibirAviso('ERRO DE REDE', 'Verifique sua conexão.');
            });
    }

    function abrirModal(txt, callback) {
        document.getElementById('textoConfirmacao').innerText = txt;
        acaoConfirmacao = callback;
        document.getElementById('modalConfirmacao').style.display = 'flex';
    }
    function fecharModal() { document.getElementById('modalConfirmacao').style.display = 'none'; acaoConfirmacao = null; }
    document.getElementById('btnConfirmarAcao').onclick = function() { if(acaoConfirmacao) acaoConfirmacao(); fecharModal(); };

    function exibirAviso(titulo, msg) {
        document.getElementById('tituloAviso').innerText = titulo;
        document.getElementById('textoAviso').innerText = msg;
        document.getElementById('modalAviso').style.display = 'flex';
    }

    function alterarVidaNPC(id, qtd) { const fd = new FormData(); fd.append('acao', 'att_npc_pv'); fd.append('id', id); fd.append('qtd', qtd); sendAction(fd); }
    function moverIniciativa(id, dir) { const fd = new FormData(); fd.append('acao', 'reorder_iniciativa'); fd.append('id', id); fd.append('direcao', dir); sendAction(fd); }
    function kickPlayer(id, nome) { abrirModal(`Remover ${nome} da mesa?`, () => { const fd = new FormData(); fd.append('acao', 'kick_player'); fd.append('personagem_id', id); sendAction(fd); }); }
    function delNPC(id) { abrirModal('Apagar NPC?', () => { const fd = new FormData(); fd.append('acao', 'del_npc'); fd.append('id', id); sendAction(fd); }); }
    function delIniciativa(id) { abrirModal('Remover da iniciativa?', () => { const fd = new FormData(); fd.append('acao', 'del_iniciativa'); fd.append('id', id); sendAction(fd); }); }
    
    function addNPC(e) { e.preventDefault(); const fd = new FormData(e.target); fd.append('acao', 'add_npc'); sendAction(fd); e.target.reset(); toggleFormNPC(); }
    function addIniciativa(e) { e.preventDefault(); const fd = new FormData(e.target); fd.append('acao', 'add_iniciativa'); sendAction(fd); e.target.reset(); }
    function attIniciativa(id, campo, val) { const fd = new FormData(); fd.append('acao', 'att_iniciativa'); fd.append('id', id); fd.append('campo', campo); fd.append('valor', val); sendAction(fd); }
    function toggleFormNPC() { const f = document.getElementById('form-npc'); f.style.display = f.style.display === 'none' ? 'block' : 'none'; }
    function salvarNotasDebounce() { clearTimeout(timerNotas); timerNotas = setTimeout(() => { const fd = new FormData(); fd.append('acao', 'salvar_notas'); fd.append('texto', document.getElementById('anotacoes-mestre').value); sendAction(fd); }, 1000); }

    setInterval(atualizarDashboard, 2000);
    atualizarDashboard();
    </script>

</body>
</html>