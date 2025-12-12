<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['usuario_id'])) { header("Location: index.php"); exit; }

$dados_classes_php = [
    'Arcanista' => ['pv'=>8, 'pm'=>6, 'pericias'=>['Misticismo', 'Vontade']],
    'Barbaro' =>   ['pv'=>24, 'pm'=>3, 'pericias'=>['Fortitude', 'Luta']],
    'Bardo' =>     ['pv'=>12, 'pm'=>4, 'pericias'=>['Atuação', 'Reflexos']],
    'Bucaneiro' => ['pv'=>16, 'pm'=>3, 'pericias'=>['Reflexos']],
    'Caçador' =>   ['pv'=>16, 'pm'=>4, 'pericias'=>['Sobrevivência']],
    'Cavaleiro' => ['pv'=>20, 'pm'=>3, 'pericias'=>['Fortitude', 'Luta']],
    'Clerigo' =>   ['pv'=>16, 'pm'=>5, 'pericias'=>['Religião', 'Vontade']],
    'Druida' =>    ['pv'=>16, 'pm'=>4, 'pericias'=>['Sobrevivência', 'Vontade']],
    'Guerreiro' => ['pv'=>20, 'pm'=>3, 'pericias'=>['Fortitude']],
    'Inventor' =>  ['pv'=>12, 'pm'=>4, 'pericias'=>['Ofício', 'Vontade']],
    'Ladino' =>    ['pv'=>12, 'pm'=>4, 'pericias'=>['Ladinagem', 'Reflexos']],
    'Lutador' =>   ['pv'=>20, 'pm'=>3, 'pericias'=>['Fortitude', 'Luta']],
    'Nobre' =>     ['pv'=>16, 'pm'=>4, 'pericias'=>['Vontade']],
    'Paladino' =>  ['pv'=>20, 'pm'=>3, 'pericias'=>['Luta', 'Vontade']],
    'Treinador' => ['pv'=>12, 'pm'=>4, 'pericias'=>['Adestramento', 'Vontade']],
    'Outro' =>     ['pv'=>16, 'pm'=>4, 'pericias'=>[]] 
];

$mensagem = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $classe_selecionada = $_POST['classe'];
        
        if ($classe_selecionada === 'Outro') {
            $nome_classe_final = trim($_POST['classe_custom']);
            if(empty($nome_classe_final)) $nome_classe_final = "Aventureiro";
            $dados_cls = $dados_classes_php['Outro'];
        } else {
            $nome_classe_final = $classe_selecionada;
            $dados_cls = $dados_classes_php[$classe_selecionada] ?? ['pv'=>10, 'pm'=>3, 'pericias'=>[]];
        }
        
        $con = (int)$_POST['constituicao'];
        $nivel = (int)$_POST['nivel'];
        if($nivel < 1) $nivel = 1;
        
        $pv_base_nivel = floor($dados_cls['pv'] / 4);
        if ($pv_base_nivel < 2) $pv_base_nivel = 2;

        $pv_total = ($dados_cls['pv'] + $con) + (($nivel - 1) * ($pv_base_nivel + $con));
        $pm_total = $nivel * $dados_cls['pm']; 
        
        $pericias_iniciais = json_encode($dados_cls['pericias']);

        $sql = "INSERT INTO personagens (
            usuario_id, nome_personagem, raca, classe, origem, divindade, nivel,
            forca, destreza, constituicao, inteligencia, sabedoria, carisma,
            pv_total, pv_atual, pm_total, pm_atual, defesa,
            pericias_treinadas, historia, anotacoes
        ) VALUES (
            :uid, :nome, :raca, :classe, :origem, :divindade, :nivel,
            :forca, :des, :con, :int, :sab, :car,
            :pvt, :pva, :pmt, :pma, 10,
            :pericias, '', ''
        )";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':uid' => $_SESSION['usuario_id'],
            ':nome' => $_POST['nome'],
            ':raca' => $_POST['raca'],
            ':classe' => $nome_classe_final,
            ':origem' => $_POST['origem'],
            ':divindade' => $_POST['divindade'],
            ':nivel' => $nivel,
            ':forca' => $_POST['forca'],
            ':des' => $_POST['destreza'],
            ':con' => $_POST['constituicao'],
            ':int' => $_POST['inteligencia'],
            ':sab' => $_POST['sabedoria'],
            ':car' => $_POST['carisma'],
            ':pvt' => $pv_total,
            ':pva' => $pv_total,
            ':pmt' => $pm_total,
            ':pma' => $pm_total,
            ':pericias' => $pericias_iniciais
        ]);
        
        header("Location: painel.php");
        exit;

    } catch (PDOException $e) {
        $mensagem = "<div class='mensagem erro'>Erro ao criar: " . $e->getMessage() . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Criar Personagem - Tormenta 20</title>
    <link rel="stylesheet" href="assets/css/style.css?v=204">
</head>
<body style="background-color: #1a1a1d;">

    <header class="site-header">
        <div class="header-left">
            <span style="color: #c30f0f; font-weight: bold; font-size: 1.2em;">CRIAR PERSONAGEM</span>
        </div>
        <div class="header-right">
            <a href="painel.php" class="btn-logout">Cancelar</a>
        </div>
    </header>

    <div class="criacao-container">
        <h2 class="criacao-title">Detalhes do personagem</h2>
        <?php echo $mensagem; ?>

        <form method="POST" action="">
            <div class="criacao-grid">
                
                <div class="left-col">
                    <div style="display: grid; grid-template-columns: 3fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Nome do Personagem</label>
                            <input type="text" name="nome" class="criacao-input" required placeholder="Ex: Valeros">
                        </div>
                        <div class="form-group">
                            <label>Nível</label>
                            <input type="number" name="nivel" value="1" min="1" max="20" class="criacao-input">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Raça</label>
                            <input type="text" name="raca" class="criacao-input" placeholder="Humano">
                        </div>
                        <div class="form-group">
                            <label>Classe</label>
                            <select name="classe" id="select-classe" class="criacao-input" onchange="mostrarDetalhesClasse()" required>
                                <option value="">Selecione...</option>
                                <?php foreach(array_keys($dados_classes_php) as $cls): ?>
                                    <option value="<?php echo $cls; ?>"><?php echo $cls; ?></option>
                                <?php endforeach; ?>
                            </select>
                            
                            <input type="text" name="classe_custom" id="input-classe-custom" class="criacao-input" placeholder="Digite o nome da classe..." style="display: none; margin-top: 10px; border-color: #c30f0f;">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Origem</label>
                            <input type="text" name="origem" class="criacao-input" placeholder="Acólito">
                        </div>
                        <div class="form-group">
                            <label>Divindade</label>
                            <input type="text" name="divindade" class="criacao-input" placeholder="Valkaria">
                        </div>
                    </div>
                </div>

                <div class="right-col">
                    <h3 style="color:#aaa; font-size:1em; margin-top:0; border-bottom:1px solid #444; padding-bottom:5px; margin-bottom:15px;">ATRIBUTOS</h3>
                    
                    <div class="atributos-container-criacao">
                        <div class="attr-box-criacao"><label>FOR</label><input type="number" name="forca" value="0"></div>
                        <div class="attr-box-criacao"><label>DES</label><input type="number" name="destreza" value="0"></div>
                        <div class="attr-box-criacao"><label>CON</label><input type="number" name="constituicao" value="0"></div>
                        <div class="attr-box-criacao"><label>INT</label><input type="number" name="inteligencia" value="0"></div>
                        <div class="attr-box-criacao"><label>SAB</label><input type="number" name="sabedoria" value="0"></div>
                        <div class="attr-box-criacao"><label>CAR</label><input type="number" name="carisma" value="0"></div>
                    </div>
                    
                    <p style="font-size: 0.8em; color: #777; margin-top: 10px; text-align:center;">
                        PV e PM calculados automaticamente ao criar.
                    </p>
                </div>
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

    <div id="modalClasse" class="modal-classe-overlay">
        <div class="modal-classe-content">
            <div class="classe-header">
                <h2 id="titulo-classe">Classe</h2>
                <span onclick="fecharModal()" style="cursor:pointer; font-size:1.5em;">&times;</span>
            </div>
            <div class="classe-body">
                <div class="classe-img-container">
                    <img id="img-classe" src="assets/img/dragao.png" alt="Imagem da Classe" onerror="this.onerror=null; this.src='assets/img/dragao.png'">
                </div>
                <div class="classe-info">
                    <div class="classe-stats-row">
                        <span><span class="stat-tag">PV Inicial:</span> <span id="pv-classe" class="stat-val">0</span></span>
                        <span><span class="stat-tag">PV/Nível:</span> <span id="pv-lvl" class="stat-val">0</span></span>
                        <span><span class="stat-tag">PM/Nível:</span> <span id="pm-lvl" class="stat-val">0</span></span>
                    </div>

                    <p id="desc-classe">Descrição da classe...</p>
                    
                    <h3 style="color:#c30f0f; margin-top:15px;">Características de Classe</h3>
                    <ul id="lista-poderes" style="padding-left:20px; color:#ddd;"></ul>
                </div>
            </div>
            <div class="classe-footer">
                <button type="button" class="btn-confirmar-classe" onclick="fecharModal()">Confirmar Escolha</button>
            </div>
        </div>
    </div>

<script>
const infosClasses = {
    "Arcanista": {
        img: "assets/img/classes/arcanista.jpg",
        pv: "8 + CON", pv_lvl: "2 + CON", pm: "6",
        desc: "Mestres da magia arcana, sejam estudiosos (Magos), herdeiros de sangue mágico (Feiticeiros) ou pactuários (Bruxos). O Arcanista é a classe com maior poder de fogo mágico.",
        poderes: ["Caminho do Arcanista", "Magias (1º Círculo)"]
    },
    "Barbaro": {
        img: "assets/img/classes/barbaro.jpg",
        pv: "24 + CON", pv_lvl: "6 + CON", pm: "3",
        desc: "Guerreiros selvagens que canalizam a fúria em combate. O Bárbaro é uma montanha de músculos capaz de aguentar muito dano.",
        poderes: ["Fúria", "Instinto Selvagem"]
    },
    "Bardo": {
        img: "assets/img/classes/bardo.jpg",
        pv: "12 + CON", pv_lvl: "3 + CON", pm: "4",
        desc: "Artistas versáteis. Bardos usam magia, perícia e música para inspirar aliados e atrapalhar inimigos.",
        poderes: ["Inspiração", "Magias (1º Círculo)"]
    },
    "Bucaneiro": {
        img: "assets/img/classes/bucaneiro.jpg",
        pv: "16 + CON", pv_lvl: "4 + CON", pm: "3",
        desc: "Aventureiros audaciosos, piratas e swashbucklers. O Bucaneiro confia na sorte, na agilidade e no carisma.",
        poderes: ["Audácia", "Insolência"]
    },
    "Caçador": {
        img: "assets/img/classes/cacador.jpg",
        pv: "16 + CON", pv_lvl: "4 + CON", pm: "4",
        desc: "Mestres da sobrevivência e do rastreio. Caçadores escolhem suas presas e não descansam até abatê-las.",
        poderes: ["Marca da Presa", "Rastreador"]
    },
    "Cavaleiro": {
        img: "assets/img/classes/cavaleiro.jpg",
        pv: "20 + CON", pv_lvl: "5 + CON", pm: "3",
        desc: "Guerreiros honrados e protetores. O Cavaleiro segue um código de conduta e se especializa em defesa e liderança.",
        poderes: ["Baluarte", "Código de Honra"]
    },
    "Clerigo": {
        img: "assets/img/classes/clerigo.jpg",
        pv: "16 + CON", pv_lvl: "4 + CON", pm: "5",
        desc: "Os representantes dos deuses. Clérigos conjuram milagres divinos para curar feridos e combater hereges.",
        poderes: ["Devoto Fiel", "Magias (1º Círculo)"]
    },
    "Druida": {
        img: "assets/img/classes/druida.jpg",
        pv: "16 + CON", pv_lvl: "4 + CON", pm: "4",
        desc: "Guardiões da natureza. Druidas podem se transformar em feras ou comandar os elementos e as plantas.",
        poderes: ["Devoto Fiel", "Empatia Selvagem", "Magias"]
    },
    "Guerreiro": {
        img: "assets/img/classes/guerreiro.jpg",
        pv: "20 + CON", pv_lvl: "5 + CON", pm: "3",
        desc: "Mestres absolutos das armas e da técnica de combate. O Guerreiro é a classe mais eficiente para dano físico.",
        poderes: ["Ataque Especial"]
    },
    "Inventor": {
        img: "assets/img/classes/inventor.jpg",
        pv: "12 + CON", pv_lvl: "3 + CON", pm: "4",
        desc: "Gênios criativos que usam a ciência e a alquimia. Inventores fabricam engenhocas, poções e armas.",
        poderes: ["Engenhosidade", "Protótipo"]
    },
    "Ladino": {
        img: "assets/img/classes/ladino.jpg",
        pv: "12 + CON", pv_lvl: "3 + CON", pm: "4",
        desc: "Especialistas em perícias, furtividade e ataques precisos. O Ladino brilha quando pega os inimigos desprevenidos.",
        poderes: ["Ataque Furtivo", "Especialista"]
    },
    "Lutador": {
        img: "assets/img/classes/lutador.jpg",
        pv: "20 + CON", pv_lvl: "5 + CON", pm: "3",
        desc: "Mestres do combate desarmado. Lutadores resolvem problemas com os punhos, agarrões e golpes rápidos.",
        poderes: ["Briga", "Golpe Relâmpago"]
    },
    "Nobre": {
        img: "assets/img/classes/nobre.jpg",
        pv: "16 + CON", pv_lvl: "4 + CON", pm: "4",
        desc: "Líderes natos e aristocratas. O Nobre usa sua influência e riqueza para facilitar a vida do grupo.",
        poderes: ["Autoconfiança", "Espólio", "Orgulho"]
    },
    "Paladino": {
        img: "assets/img/classes/paladino.jpg",
        pv: "20 + CON", pv_lvl: "5 + CON", pm: "3",
        desc: "Campeões do bem. Paladinos combinam o vigor do combate com bênçãos divinas para enfrentar o mal.",
        poderes: ["Abençoado", "Código do Herói", "Golpe Divino"]
    },
    "Treinador": {
        img: "assets/img/classes/treinador.jpg",
        pv: "12 + CON", pv_lvl: "3 + CON", pm: "4",
        desc: "Aventureiros que lutam ao lado de companheiros monstruosos. O Treinador foca em comandar seu parceiro.",
        poderes: ["Direcionar", "Melhor Amigo"]
    },
    "Outro": {
        img: "assets/img/dragao.png",
        pv: "16 + CON", pv_lvl: "4 + CON", pm: "4",
        desc: "Uma classe personalizada não oficial. Você define o nome e os poderes. Os atributos iniciais são balanceados (média), mas você pode editar tudo na ficha depois.",
        poderes: ["Definido pelo Jogador"]
    }
};
function mostrarDetalhesClasse() {
    const select = document.getElementById('select-classe');
    const inputCustom = document.getElementById('input-classe-custom');
    const classe = select.value;
    
    if (classe === 'Outro') {
        inputCustom.style.display = 'block';
        inputCustom.required = true;
        inputCustom.focus();
    } else {
        inputCustom.style.display = 'none';
        inputCustom.required = false;
    }

    if(classe && infosClasses[classe]) {
        const info = infosClasses[classe];
        
        document.getElementById('titulo-classe').innerText = classe;
        document.getElementById('img-classe').src = info.img;
        
        document.getElementById('pv-classe').innerText = info.pv;
        document.getElementById('pv-lvl').innerText = info.pv_lvl;
        document.getElementById('pm-lvl').innerText = info.pm;
        
        document.getElementById('desc-classe').innerText = info.desc;
        
        const ul = document.getElementById('lista-poderes');
        ul.innerHTML = '';
        info.poderes.forEach(pod => {
            const li = document.createElement('li');
            li.innerText = pod;
            ul.appendChild(li);
        });

        document.getElementById('modalClasse').style.display = 'flex';
    }
}

function fecharModal() {
    document.getElementById('modalClasse').style.display = 'none';
}

window.onclick = function(event) {
    const modal = document.getElementById('modalClasse');
    if (event.target == modal) {
        modal.style.display = "none";
    }
}
</script>

</body>
</html>