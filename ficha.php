<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['usuario_id']) || !isset($_GET['id'])) { header("Location: index.php"); exit; }
$ficha_id = $_GET['id'];
$usuario_id = $_SESSION['usuario_id'];

$lista_pericias_padrao = [
    'Acrobacia'=>'destreza', 'Adestramento'=>'carisma', 'Atletismo'=>'forca', 'Atuação'=>'carisma', 
    'Cavalgar'=>'destreza', 'Conhecimento'=>'inteligencia', 'Cura'=>'sabedoria', 'Diplomacia'=>'carisma', 
    'Enganação'=>'carisma', 'Fortitude'=>'constituicao', 'Furtividade'=>'destreza', 'Guerra'=>'inteligencia', 
    'Iniciativa'=>'destreza', 'Intimidação'=>'carisma', 'Intuição'=>'sabedoria', 'Investigação'=>'inteligencia', 
    'Jogatina'=>'carisma', 'Ladinagem'=>'destreza', 'Luta'=>'forca', 'Misticismo'=>'inteligencia', 
    'Nobreza'=>'inteligencia', 'Ofício'=>'inteligencia', 'Percepção'=>'sabedoria', 'Pilotagem'=>'destreza', 
    'Pontaria'=>'destreza', 'Reflexos'=>'destreza', 'Religião'=>'sabedoria', 'Sobrevivência'=>'sabedoria', 
    'Vontade'=>'sabedoria'
];

$stmt = $pdo->prepare("SELECT * FROM personagens WHERE id=:id AND usuario_id=:uid");
$stmt->execute([':id'=>$ficha_id, ':uid'=>$usuario_id]);
$ficha = $stmt->fetch();
if(!$ficha) exit("Ficha não encontrada.");

$condicoes_marcadas = json_decode($ficha['condicoes'] ?? '[]', true);
$treinadas = json_decode($ficha['pericias_treinadas'] ?? '[]', true);
$custom_attrs = json_decode($ficha['pericias_custom_json'] ?? '[]', true);
$inventario = json_decode($ficha['inventario_json'] ?? '[]', true);
$ataques = json_decode($ficha['ataques_json'] ?? '[]', true);
$habilidades = json_decode($ficha['habilidades_json'] ?? '[]', true);
$magias = json_decode($ficha['magias_json'] ?? '[]', true);

$metade_nivel = floor($ficha['nivel']/2);
$bonus_treino = ($ficha['nivel'] >= 15) ? 6 : (($ficha['nivel'] >= 7) ? 4 : 2);
$opcoes_atributos = ['forca'=>'FOR', 'destreza'=>'DES', 'constituicao'=>'CON', 'inteligencia'=>'INT', 'sabedoria'=>'SAB', 'carisma'=>'CAR'];
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($ficha['nome_personagem']); ?> - Tormenta 20</title>
    <link rel="stylesheet" href="assets/css/style.css?v=86"> 
    <style>
        #modalConfirmacao .modal-content { border-color: #c30f0f; background: #2d2d30; color: #fff; text-align: center; }
    </style>
</head>
<body>

    <header class="site-header">
        <div class="header-left">
            <a href="painel.php" class="btn-logout" style="border-color:#555; background: #333;">&larr; Voltar ao Painel</a>
            <a href="logout.php" class="btn-logout">Sair</a>
        </div>
        <div class="header-right">
            <img src="assets/img/dragao.png" alt="logo" class="header-logo-img">
        </div>
    </header>

    <form id="formFicha" enctype="multipart/form-data">
        <input type="hidden" name="ficha_id" value="<?php echo $ficha_id; ?>">

        <div class="ficha-container">
            
            <div class="t20-box" style="padding: 15px; display: flex; gap: 20px; align-items: center;">
                 <div class="foto-container" onclick="document.getElementById('input-foto').click()">
                     <?php $foto = !empty($ficha['foto_caminho']) ? $ficha['foto_caminho'] : 'https://via.placeholder.com/150?text=Foto'; ?>
                     <img src="<?php echo $foto; ?>" id="img-preview" alt="Personagem">
                     <div class="foto-overlay">Alterar</div>
                     <input type="file" name="foto" id="input-foto" style="display: none;" accept="image/*">
                 </div>

                 <div style="flex-grow: 1;">
                     <div style="display:flex; gap:10px; margin-bottom:10px;">
                        <div style="flex:1;">
                            <label style="font-size:0.8em; font-weight:bold; color:#777;">PERSONAGEM</label>
                            <input type="text" name="nome" value="<?php echo htmlspecialchars($ficha['nome_personagem']); ?>" class="t20-input" style="font-size: 1.5em; font-weight: bold;">
                        </div>
                        <div style="width: 80px;">
                             <label style="font-size:0.7em; color:#777;">NÍVEL</label>
                             <input type="number" id="input-nivel" name="nivel" value="<?php echo $ficha['nivel']; ?>" class="t20-input" style="text-align:center; font-size: 1.5em; font-weight: bold;" onfocus="salvarEstadoAnterior()" oninput="processarMudancaAtributosOuNivel()">
                        </div>
                     </div>
                     <div style="display:flex; gap:10px;">
                         <div style="flex:1;"><label style="font-size:0.7em; color:#777;">RAÇA</label><input type="text" name="raca" value="<?php echo $ficha['raca']; ?>" class="t20-input"></div>
                         
                         <div style="flex:1;">
                             <label style="font-size:0.7em; color:#777;">CLASSE</label>
                             <select name="classe" id="input-classe" class="t20-select-fix" onchange="aplicarClasse();">
                                 <option value="">Selecione...</option>
                                 <?php
                                    $classes_jogo = ['Arcanista', 'Barbaro', 'Bardo', 'Bucaneiro', 'Caçador', 'Cavaleiro', 'Clerigo', 'Druida', 'Guerreiro', 'Inventor', 'Ladino', 'Lutador', 'Nobre', 'Paladino', 'Treinador'];
                                    foreach($classes_jogo as $cls) {
                                        $selected = ($ficha['classe'] == $cls) ? 'selected' : '';
                                        echo "<option value='$cls' $selected>$cls</option>";
                                    }
                                 ?>
                             </select>
                         </div>
                         <div style="flex:1;"><label style="font-size:0.7em; color:#777;">ORIGEM</label><input type="text" name="origem" value="<?php echo $ficha['origem'] ?? ''; ?>" class="t20-input"></div>
                         <div style="flex:1;"><label style="font-size:0.7em; color:#777;">DIVINDADE</label><input type="text" name="divindade" value="<?php echo $ficha['divindade'] ?? ''; ?>" class="t20-input"></div>
                     </div>
                 </div>
            </div>

            <div class="atrib-row">
                <?php foreach(['forca'=>'FOR','destreza'=>'DES','constituicao'=>'CON','inteligencia'=>'INT','sabedoria'=>'SAB','carisma'=>'CAR'] as $key => $label): ?>
                <div class="hex-attr">
                    <label onclick="rolarAtributo('<?php echo $label; ?>', document.getElementById('attr_<?php echo $key; ?>').value)" style="cursor: pointer; z-index: 10;" title="Clique para rolar">
                        <?php echo $label; ?>
                    </label>
                    <input type="number" id="attr_<?php echo $key; ?>" name="<?php echo $key; ?>" value="<?php echo $ficha[$key]; ?>" onfocus="salvarEstadoAnterior()" oninput="processarMudancaAtributosOuNivel()">
                </div>
                <?php endforeach; ?>
            </div>

            <div class="ficha-layout">
                
                <div class="col-main">
                    
                    <div style="margin-bottom: 20px;">
                        <div style="text-align:center; font-weight:bold; font-size:0.8em; margin-bottom:2px;">PONTOS DE VIDA</div>
                        <div class="resource-wrapper">
                            <button type="button" class="arrow-btn" onclick="alterarRecurso('pv', -5)">&#171;</button>
                            <button type="button" class="arrow-btn" onclick="alterarRecurso('pv', -1)">&#8249;</button>
                            <div class="bar-display" ondblclick="toggleEdit('pv')">
                                <div id="hud-bar-pv" class="bar-fill-hud hp-fill" style="width: 100%;"></div>
                                <div id="view-pv" class="bar-text">
                                    <span id="txt-pv-atual"><?php echo $ficha['pv_atual']; ?></span> / <span id="txt-pv-total"><?php echo $ficha['pv_total']; ?></span>
                                </div>
                                <div id="edit-pv" class="bar-edit-mode">
                                    <input type="number" id="input-pv-atual" name="pv_atual" value="<?php echo $ficha['pv_atual']; ?>" onkeydown="checkEnter(event, 'pv')">
                                    <span style="color:black;">/</span>
                                    <input type="number" id="input-pv-total" name="pv_total" value="<?php echo $ficha['pv_total']; ?>" onkeydown="checkEnter(event, 'pv')">
                                </div>
                            </div>
                            <button type="button" class="arrow-btn" onclick="alterarRecurso('pv', 1)">&#8250;</button>
                            <button type="button" class="arrow-btn" onclick="alterarRecurso('pv', 5)">&#187;</button>
                        </div>

                        <div style="text-align:center; font-weight:bold; font-size:0.8em; margin-bottom:2px;">PONTOS DE MANA</div>
                        <div class="resource-wrapper">
                            <button type="button" class="arrow-btn" onclick="alterarRecurso('pm', -5)">&#171;</button>
                            <button type="button" class="arrow-btn" onclick="alterarRecurso('pm', -1)">&#8249;</button>
                            <div class="bar-display" ondblclick="toggleEdit('pm')">
                                <div id="hud-bar-pm" class="bar-fill-hud mp-fill" style="width: 100%;"></div>
                                <div id="view-pm" class="bar-text">
                                    <span id="txt-pm-atual"><?php echo $ficha['pm_atual']; ?></span> / <span id="txt-pm-total"><?php echo $ficha['pm_total']; ?></span>
                                </div>
                                <div id="edit-pm" class="bar-edit-mode">
                                    <input type="number" id="input-pm-atual" name="pm_atual" value="<?php echo $ficha['pm_atual']; ?>" onkeydown="checkEnter(event, 'pm')">
                                    <span style="color:black;">/</span>
                                    <input type="number" id="input-pm-total" name="pm_total" value="<?php echo $ficha['pm_total']; ?>" onkeydown="checkEnter(event, 'pm')">
                                </div>
                            </div>
                            <button type="button" class="arrow-btn" onclick="alterarRecurso('pm', 1)">&#8250;</button>
                            <button type="button" class="arrow-btn" onclick="alterarRecurso('pm', 5)">&#187;</button>
                        </div>
                    </div>

                    <div class="t20-box" style="padding: 10px;">
                        <div class="t20-header" style="width: 150px;">DEFESA</div>
                        <div class="defesa-container">
                            <div class="defesa-icon-wrapper">
                                <div class="defesa-bg-shield"></div>
                                <div class="defesa-total-circle">
                                    <input type="number" name="defesa_total" id="defesa-total-input" value="<?php echo $ficha['defesa']; ?>" class="defesa-total-input" readonly>
                                </div>
                            </div>
                            <div class="defesa-content">
                                <div class="defesa-formula-row">
                                    <div class="defesa-item"><span class="defesa-label">Base</span><span class="defesa-value-static">10</span></div>
                                    <span class="defesa-operator">+</span>
                                    <div class="defesa-item"><span class="defesa-label">Des</span><span id="def-visual-des" class="defesa-value-static" style="color:#777;"><?php echo $ficha['destreza']; ?></span></div>
                                    <span class="defesa-operator">+</span>
                                    <div class="defesa-item"><span class="defesa-label">Armadura</span><input type="number" name="defesa_armadura" id="def-armadura" value="<?php echo $ficha['defesa_armadura']; ?>" class="defesa-value" oninput="if(this.value.length > 2) this.value = this.value.slice(0, 2); atualizarDefesa(); salvarDados();"></div>
                                    <span class="defesa-operator">+</span>
                                    <div class="defesa-item"><span class="defesa-label">Escudo</span><input type="number" name="defesa_escudo" id="def-escudo" value="<?php echo $ficha['defesa_escudo']; ?>" class="defesa-value" oninput="if(this.value.length > 2) this.value = this.value.slice(0, 2); atualizarDefesa(); salvarDados();"></div>
                                    <span class="defesa-operator">+</span>
                                    <div class="defesa-item"><span class="defesa-label">Outros</span><input type="number" name="defesa_outros" id="def-outros" value="<?php echo $ficha['defesa_outros']; ?>" class="defesa-value" oninput="if(this.value.length > 2) this.value = this.value.slice(0, 2); atualizarDefesa(); salvarDados();"></div>
                                </div>
                                <div style="margin-top: 10px;">
                                    <div style="display:flex; gap:10px; margin-bottom:5px;">
                                        <div style="flex: 1;"><label class="defesa-label">EQUIPAMENTO</label><input type="text" name="armadura_nome" value="<?php echo $ficha['armadura_nome']; ?>" class="t20-input" placeholder="Armadura / Escudo"></div>
                                    </div>
                                    <div class="defesa-details-grid">
                                        <div><label class="defesa-label" style="text-align:center; display:block;">PENALIDADE</label><input type="number" name="penalidade_armadura" value="<?php echo $ficha['penalidade_armadura']; ?>" class="input-penalidade" oninput="salvarDados();"></div>
                                        <div><label class="defesa-label" style="text-align:center; display:block;">DESLOCAMENTO</label><input type="text" name="deslocamento" value="<?php echo $ficha['deslocamento'] ?? '9m'; ?>" class="input-small-aligned" oninput="salvarDados();"></div>
                                        <div><label class="defesa-label" style="text-align:center; display:block;">RESISTÊNCIAS</label><input type="text" name="resistencias" value="<?php echo $ficha['resistencias'] ?? ''; ?>" class="input-small-aligned" placeholder="-" oninput="salvarDados();"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="t20-box">
                        <div class="t20-header" style="width: 40%;">ATAQUES</div>
                        <button type="button" class="btn-add" onclick="addAtkRow()">+</button>
                        <table class="t20-table">
                            <thead><tr><th>Ataque</th><th width="50">Bônus</th><th width="80">Dano</th><th width="60">Crít</th><th width="80">Tipo</th><th width="30"></th></tr></thead>
                            <tbody id="atk-lista">
                                <?php foreach($ataques as $atk): ?>
                                <tr>
                                    <td><input type="text" name="atk_nome[]" value="<?php echo $atk['nome']; ?>" class="t20-input"></td>
                                    <td><input type="text" name="atk_bonus[]" value="<?php echo $atk['bonus']; ?>" class="t20-input"></td>
                                    <td><input type="text" name="atk_dano[]" value="<?php echo $atk['dano']; ?>" class="t20-input"></td>
                                    <td><input type="text" name="atk_crit[]" value="<?php echo $atk['crit']; ?>" class="t20-input"></td>
                                    <td><input type="text" name="atk_tipo[]" value="<?php echo $atk['tipo']; ?>" class="t20-input"></td>
                                    <td><span onclick="removeRow(this)" class="btn-delete-row">×</span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="t20-box">
                        <div class="t20-header" style="width: 60%;">HABILIDADES & PODERES</div>
                        <button type="button" class="btn-add" onclick="addHabRow()">+</button>
                        <div id="hab-lista">
                            <?php foreach($habilidades as $hab): ?>
                            <div class="item-row">
                                <div class="item-header"><input type="text" name="hab_nome[]" value="<?php echo $hab['nome']; ?>" class="item-name" placeholder="Nova Habilidade"><span onclick="removeRow(this)" class="btn-delete-row">×</span></div>
                                <textarea name="hab_desc[]" class="item-desc" placeholder="Descrição..."><?php echo $hab['desc']; ?></textarea>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="t20-box">
                        <div class="t20-header" style="width: 30%;">MAGIAS</div>
                        <div class="magia-header-bar">
                            <div class="cd-box">
                                <span style="font-weight:bold;">CD MAGIA:</span>
                                <span id="cd-magia-valor" class="cd-value">10</span>
                            </div>
                            <div style="font-size: 0.8em; color: #555;">
                                (10 + 1/2 Nível + 
                                <select name="cd_atributo" id="cd-atributo-select" class="select-cd-attr" onchange="atualizarCD(); salvarDados();">
                                    <?php $cd_attr = $ficha['cd_atributo'] ?? 'inteligencia'; ?>
                                    <option value="inteligencia" <?php echo ($cd_attr=='inteligencia')?'selected':''; ?>>INT</option>
                                    <option value="sabedoria" <?php echo ($cd_attr=='sabedoria')?'selected':''; ?>>SAB</option>
                                    <option value="carisma" <?php echo ($cd_attr=='carisma')?'selected':''; ?>>CAR</option>
                                </select>
                                + Outros 
                                <input type="number" name="cd_extra" id="cd-extra" value="<?php echo $ficha['cd_extra'] ?? 0; ?>" class="cd-extra-input" oninput="atualizarCD(); salvarDados();">
                                )
                            </div>
                        </div>

                        <button type="button" class="btn-add" onclick="addMagiaRow()">+</button>
                        <div id="mag-lista">
                            <?php foreach($magias as $mag): ?>
                            <div class="item-row">
                                <div class="item-header"><input type="text" name="magia_nome[]" value="<?php echo $mag['nome']; ?>" class="item-name" placeholder="Nova Magia"><input type="text" name="magia_pm[]" value="<?php echo $mag['pm']; ?>" class="item-pm" placeholder="PM"><input type="text" name="magia_info[]" value="<?php echo $mag['info']; ?>" class="item-info" placeholder="Círculo/Escola"><span onclick="removeRow(this)" class="btn-delete-row">×</span></div>
                                <textarea name="magia_desc[]" class="item-desc" placeholder="Execução, alcance, duração..."><?php echo $mag['desc']; ?></textarea>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="t20-box">
                        <div class="t20-header">ANOTAÇÕES</div>
                        <textarea name="anotacoes" class="item-desc" style="min-height: 150px; padding: 10px; font-size: 1em;"><?php echo htmlspecialchars($ficha['anotacoes'] ?? ''); ?></textarea>
                    </div>

                    <div class="t20-box" style="padding-top: 25px;">
                        <button type="button" class="btn-toggle-historia" onclick="toggleHistoria(this)" title="Mostrar/Esconder História">
                            <svg class="icon-open" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12,9A3,3 0 0,0 9,12A3,3 0 0,0 12,15A3,3 0 0,0 15,12A3,3 0 0,0 12,9M12,17A5,5 0 0,1 7,12A5,5 0 0,1 12,7A5,5 0 0,1 17,12A5,5 0 0,1 12,17M12,4.5C7,4.5 2.73,7.61 1,12C2.73,16.39 7,19.5 12,19.5C17,19.5 21.27,16.39 23,12C21.27,7.61 17,4.5 12,4.5C10.45,4.5 8.97,4.8 7.62,5.34L9.8,7.53C10.47,7.2 11.21,7 12,7Z"/></svg>
                            <svg class="icon-closed" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M11.83,9L15,12.16C15,12.11 15,12.06 15,12A3,3 0 0,0 12,9C11.94,9 11.89,9 11.83,9M7.53,9.8L9.08,11.35C9.03,11.56 9,11.77 9,12A3,3 0 0,0 12,15C12.22,15 12.44,14.97 12.65,14.92L14.2,16.47C13.53,16.8 12.79,17 12,17C9.24,17 7,14.76 7,12C7,11.21 7.2,10.47 7.53,9.8M2,4.27L4.28,6.55L4.73,7C3.08,8.3 1.78,10 1,12C2.73,16.39 7,19.5 12,19.5C13.55,19.5 15.03,19.2 16.38,18.66L16.81,19.08L19.73,22L21,20.73L3.27,3L2,4.27M12,7C14.76,7 17,9.24 17,12C17,12.79 16.8,13.53 16.47,14.2L19.26,17C21.44,15.32 22.83,13.17 23,12C21.27,7.61 17,4.5 12,4.5C10.45,4.5 8.97,4.8 7.62,5.34L9.8,7.53C10.47,7.2 11.21,7 12,7Z"/></svg>
                        </button>
                        <div class="t20-header">HISTÓRIA</div>
                        <div id="historia-conteudo">
                            <textarea name="historia" class="item-desc" style="min-height: 200px; padding: 10px; font-size: 1em;"><?php echo htmlspecialchars($ficha['historia'] ?? ''); ?></textarea>
                        </div>
                    </div>

                </div>

                <div class="col-side">
                    
                    <div class="t20-box" style="padding: 10px;">
                        <div class="t20-header">PERÍCIAS</div>
                        
                        <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.7em; color:#777; margin-bottom:5px;">
                            <span style="display: flex; align-items: center;">
                                <button type="button" class="btn-toggle-pericias" onclick="togglePericias(this)" title="Alternar visualização">
                                    <svg class="icon-open" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18"><path d="M12,9A3,3 0 0,0 9,12A3,3 0 0,0 12,15A3,3 0 0,0 15,12A3,3 0 0,0 12,9M12,17A5,5 0 0,1 7,12A5,5 0 0,1 12,7A5,5 0 0,1 17,12A5,5 0 0,1 12,17M12,4.5C7,4.5 2.73,7.61 1,12C2.73,16.39 7,19.5 12,19.5C17,19.5 21.27,16.39 23,12C21.27,7.61 17,4.5 12,4.5Z"/></svg>
                                    <svg class="icon-closed" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18"><path d="M11.83,9L15,12.16C15,12.11 15,12.06 15,12A3,3 0 0,0 12,9C11.94,9 11.89,9 11.83,9M7.53,9.8L9.08,11.35C9.03,11.56 9,11.77 9,12A3,3 0 0,0 12,15C12.22,15 12.44,14.97 12.65,14.92L14.2,16.47C13.53,16.8 12.79,17 12,17C9.24,17 7,14.76 7,12C7,11.21 7.2,10.47 7.53,9.8M2,4.27L4.28,6.55L4.73,7C3.08,8.3 1.78,10 1,12C2.73,16.39 7,19.5 12,19.5C13.55,19.5 15.03,19.2 16.38,18.66L16.81,19.08L19.73,22L21,20.73L3.27,3L2,4.27M12,7C14.76,7 17,9.24 17,12C17,12.79 16.8,13.53 16.47,14.2L19.26,17C21.44,15.32 22.83,13.17 23,12C21.27,7.61 17,4.5 12,4.5C10.45,4.5 8.97,4.8 7.62,5.34L9.8,7.53C10.47,7.2 11.21,7 12,7Z"/></svg>
                                </button>
                                &nbsp;Treino / Nome
                            </span>
                            <span>Total</span>
                        </div>
                        
                        <div id="lista-pericias-container">
                            <?php foreach ($lista_pericias_padrao as $nome => $attr_padrao): 
                                $attr_usado = isset($custom_attrs[$nome]) ? $custom_attrs[$nome] : $attr_padrao;
                                $val_attr = $ficha[$attr_usado];
                                $treinado = in_array($nome, $treinadas);
                                $total = $val_attr + $metade_nivel + ($treinado ? $bonus_treino : 0);
                            ?>
                                <div class="pericia-compacta-row pericia-row">
                                    <div style="display:flex; align-items:center;">
                                        <input type="hidden" name="skill_name[]" value="<?php echo $nome; ?>">
                                        <input type="checkbox" name="pericias[]" value="<?php echo $nome; ?>" class="check-treino" <?php echo $treinado?'checked':''; ?> onchange="atualizarPericias(); salvarDados();">
                                        <span class="pericia-nome <?php echo $treinado?'pericia-treinada':''; ?>" title="Clique para rolar" onclick="rolarAtributo('<?php echo $nome; ?>', this.closest('.pericia-row').querySelector('.valor-total').innerText)">
                                            <?php echo $nome; ?>
                                        </span>
                                        <select name="skill_attr[]" class="select-atributo" onchange="atualizarPericias(); salvarDados();">
                                            <?php foreach($opcoes_atributos as $chave => $sigla): ?>
                                                <option value="<?php echo $chave; ?>" <?php echo ($attr_usado == $chave)?'selected':''; ?>>(<?php echo $sigla; ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="pericia-total-box valor-total" onclick="rolarAtributo('<?php echo $nome; ?>', this.innerText)">
                                        <?php echo ($total>=0?'+':'').$total; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="t20-box" style="padding: 10px;">
                        <div class="t20-header">EQUIPAMENTO</div>
                        <button type="button" class="btn-add" onclick="addInvRow()">+</button>
                        <table class="t20-table">
                            <thead><tr><th>Item</th><th width="40">Qtd</th><th width="40">Esp</th><th width="30"></th></tr></thead>
                            <tbody id="inv-lista">
                                <?php foreach($inventario as $item): ?>
                                <tr>
                                    <td><input type="text" name="inv_nome[]" value="<?php echo $item['nome']; ?>" class="t20-input"></td>
                                    <td><input type="number" name="inv_qtd[]" value="<?php echo $item['qtd']; ?>" class="t20-input" oninput="atualizarCarga(); salvarDados()"></td>
                                    <td><input type="text" name="inv_espaco[]" value="<?php echo $item['espaco']; ?>" class="t20-input" oninput="atualizarCarga(); salvarDados()"></td>
                                    <td><span onclick="removeRow(this)" class="btn-delete-row">×</span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <div style="margin-top:15px; border-top:1px solid #000; padding-top:5px; display:flex; justify-content:space-between; align-items:center;">
                            <div>
                                <label style="font-weight:bold; font-size:0.9em; margin-right:5px;">T$</label>
                                <input type="number" step="0.01" name="dinheiro" value="<?php echo $ficha['dinheiro']; ?>" class="t20-input" style="width: 80px;">
                            </div>
                            <div style="font-size:0.8em; color:#777; text-align:right;">
                                <strong style="margin-right:5px;">CARGA:</strong>
                                <span id="carga-total">0</span> / <span id="carga-max">0</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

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

    <div id="modalDados" class="modal-overlay" onclick="this.style.display='none'">
        <div class="modal-content">
            <h2 id="tituloRolagem">Teste</h2>
            <div class="dado-flex-container">
                <div class="dado-animacao">
                    <svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                        <g fill="none" stroke="#c30f0f" stroke-width="5" stroke-linejoin="round" stroke-linecap="round">
                            <path d="M50 5 L93 25 L93 75 L50 95 L7 75 L7 25 Z" fill="#222"/> 
                            <path d="M50 5 L50 50 M50 50 L7 25 M50 50 L93 25 M50 50 L7 75 M50 50 L93 75 M50 95 L50 50" stroke-width="3"/> 
                        </g>
                    </svg>
                </div>
                <div id="resultadoValor" class="dado-resultado">0</div>
            </div>
            <p id="detalhesRolagem">...</p>
        </div>
    </div>

    <div id="modalConfirmacao" class="modal-overlay" style="display:none; justify-content:center; align-items:center;">
        <div class="modal-content" style="width: 400px; text-align: center;">
            <h2 style="color: #c30f0f; margin-bottom: 15px;">ATENÇÃO!</h2>
            <p style="color: #eee; font-size: 1.1em; margin-bottom: 20px;">
                Mudar de classe irá <strong>RECALCULAR</strong> seus PV/PM, 
                <strong>RESETAR</strong> suas perícias e 
                <strong>SUBSTITUIR</strong> suas habilidades.
            </p>
            <div style="display: flex; gap: 15px; justify-content: center;">
                <button class="btn-cancelar" onclick="cancelarTrocaClasse()">Cancelar</button>
                <button class="btn-confirmar" onclick="confirmarTrocaClasse()">Confirmar</button>
            </div>
        </div>
    </div>

    <button class="fab-dice" onclick="abrirRolador()" title="Rolar Dados Personalizados">
        <img src="assets/img/dado.png" alt="Rolar" style="width: 35px; height: 35px; filter: drop-shadow(0 2px 2px rgba(0,0,0,0.3));">
    </button>

    <div id="modalRolador" class="modal-confirm-overlay">
        <div class="modal-content-small" style="text-align:left;">
            <h2 class="modal-titulo" style="text-align:center;">ROLAR DADOS</h2>
            
            <div style="margin-bottom:15px;">
                <label style="color:#aaa; font-size:0.9em;">Motivo (Opcional)</label>
                <input type="text" id="inputMotivo" class="criacao-input" placeholder="Ex: Espada Curta, Cura...">
            </div>

            <div style="margin-bottom:20px;">
                <label style="color:#aaa; font-size:0.9em;">Fórmula</label>
                <input type="text" id="inputFormula" class="criacao-input" placeholder="Ex: 2d6+4, 1d8+1d4" style="font-size:1.5em; text-align:center; font-weight:bold; color:#c30f0f;">
                <small style="color:#666; display:block; margin-top:5px; font-size:0.8em;">Use 'd' para dados. Ex: 4d6+2</small>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-cancelar" onclick="document.getElementById('modalRolador').style.display='none'">Cancelar</button>
                <button type="button" class="btn-confirmar" onclick="rolarFormulaPersonalizada()">Rolar</button>
            </div>
        </div>
    </div>

    <script src="assets/js/dados.js?v=rolador_novo"></script>
    <script src="assets/js/autosave.js"></script>

    <script>
    function removeRow(btn) {
        const tr = btn.closest('tr');
        if (tr) tr.remove();
        else { const itemRow = btn.closest('.item-row'); if (itemRow) itemRow.remove(); else btn.parentNode.remove(); }
        atualizarCarga();
        salvarDados();
    }

    function abrirRolador() {
        document.getElementById('inputFormula').value = '';
        document.getElementById('inputMotivo').value = '';
        document.getElementById('modalRolador').style.display = 'flex';
        document.getElementById('inputFormula').focus();
    }

    document.getElementById('inputFormula').addEventListener("keypress", function(event) {
        if (event.key === "Enter") rolarFormulaPersonalizada();
    });

    function addAtkRow() {
        const tr = document.createElement('tr');
        tr.innerHTML = `<td><input type="text" name="atk_nome[]" class="t20-input"></td><td><input type="text" name="atk_bonus[]" class="t20-input"></td><td><input type="text" name="atk_dano[]" class="t20-input"></td><td><input type="text" name="atk_crit[]" class="t20-input"></td><td><input type="text" name="atk_tipo[]" class="t20-input"></td><td><span onclick="removeRow(this)" class="btn-delete-row">×</span></td>`;
        document.getElementById('atk-lista').appendChild(tr);
        salvarDados();
    }
    function addInvRow() {
        const tr = document.createElement('tr');
        tr.innerHTML = `<td><input type="text" name="inv_nome[]" class="t20-input"></td><td><input type="number" name="inv_qtd[]" value="1" class="t20-input" oninput="atualizarCarga(); salvarDados()"></td><td><input type="text" name="inv_espaco[]" value="0" class="t20-input" oninput="atualizarCarga(); salvarDados()"></td><td><span onclick="removeRow(this)" class="btn-delete-row">×</span></td>`;
        document.getElementById('inv-lista').appendChild(tr);
        tr.querySelectorAll('input').forEach(input => { input.addEventListener('input', () => { atualizarCarga(); salvarDados(); }); });
        salvarDados();
    }
    function addHabRow() {
        const div = document.createElement('div'); div.className = 'item-row';
        div.innerHTML = `<div class="item-header"><input type="text" name="hab_nome[]" class="item-name" placeholder="Nova Habilidade"><span onclick="removeRow(this)" class="btn-delete-row">×</span></div><textarea name="hab_desc[]" class="item-desc" placeholder="Descrição..."></textarea>`;
        document.getElementById('hab-lista').appendChild(div);
        div.querySelector('input').focus();
        salvarDados();
    }
    function addMagiaRow() {
        const div = document.createElement('div'); div.className = 'item-row';
        div.innerHTML = `<div class="item-header"><input type="text" name="magia_nome[]" class="item-name" placeholder="Nova Magia"><input type="text" name="magia_pm[]" class="item-pm" placeholder="PM"><input type="text" name="magia_info[]" class="item-info" placeholder="Círculo/Escola"><span onclick="removeRow(this)" class="btn-delete-row">×</span></div><textarea name="magia_desc[]" class="item-desc" placeholder="Execução, alcance, duração..."></textarea>`;
        document.getElementById('mag-lista').appendChild(div);
        div.querySelector('input').focus();
        salvarDados();
    }

    function toggleHistoria(btn) {
        const conteudo = document.getElementById('historia-conteudo');
        const estaEscondido = btn.classList.toggle('active'); 
        if (estaEscondido) conteudo.style.display = 'none';
        else conteudo.style.display = 'block';
    }

    let classeAnterior = ""; 
    let novaClasseSelecionada = "";
    let estadoAnterior = { nivel: 1, forca: 0, destreza: 0, constituicao: 0, inteligencia: 0, sabedoria: 0, carisma: 0 };

    const dadosClasses = {
        "Arcanista": {
            pv_ini: 8, pv_lvl: 2, pm_lvl: 6, attr_pm: 'inteligencia', 
            pericias: ["Misticismo", "Vontade"],
            poderes: [{nome: "Caminho do Arcanista", desc: "Escolha entre Bruxo, Feiticeiro ou Mago."}, {nome: "Magias", desc: "Lança magias arcanas de 1º círculo."}]
        },
        "Barbaro": {
            pv_ini: 24, pv_lvl: 6, pm_lvl: 3,
            pericias: ["Fortitude", "Luta"],
            poderes: [{nome: "Fúria", desc: "2 PM: +2 ataque/dano corpo a corpo. Sem magias."}]
        },
        "Bardo": {
            pv_ini: 12, pv_lvl: 3, pm_lvl: 4, attr_pm: 'carisma',
            pericias: ["Atuação", "Reflexos"],
            poderes: [{nome: "Inspiração", desc: "2 PM: +1 em perícias para aliados."}, {nome: "Magias", desc: "Lança magias arcanas de 1º círculo."}]
        },
        "Bucaneiro": {
            pv_ini: 16, pv_lvl: 4, pm_lvl: 3,
            pericias: ["Reflexos"],
            poderes: [{nome: "Audácia", desc: "2 PM: soma Carisma em perícia."}, {nome: "Insolência", desc: "Soma Carisma na Defesa."}]
        },
        "Caçador": {
            pv_ini: 16, pv_lvl: 4, pm_lvl: 4,
            pericias: ["Sobrevivência"],
            poderes: [{nome: "Marca da Presa", desc: "1 PM: +1d4 dano no alvo."}, {nome: "Rastreador", desc: "+2 Sobrevivência."}]
        },
        "Cavaleiro": {
            pv_ini: 20, pv_lvl: 5, pm_lvl: 3,
            pericias: ["Fortitude", "Luta"],
            poderes: [{nome: "Código de Honra", desc: "Não atacar covardemente."}, {nome: "Baluarte", desc: "1 PM: +2 Defesa."}]
        },
        "Clerigo": {
            pv_ini: 16, pv_lvl: 4, pm_lvl: 5, attr_pm: 'sabedoria',
            pericias: ["Religião", "Vontade"],
            poderes: [{nome: "Devoto Fiel", desc: "Recebe 2 poderes concedidos."}, {nome: "Magias", desc: "Lança magias divinas."}]
        },
        "Druida": {
            pv_ini: 16, pv_lvl: 4, pm_lvl: 4, attr_pm: 'sabedoria',
            pericias: ["Sobrevivência", "Vontade"],
            poderes: [{nome: "Empatia Selvagem", desc: "Comunica com animais."}, {nome: "Magias", desc: "Lança magias divinas."}]
        },
        "Guerreiro": {
            pv_ini: 20, pv_lvl: 5, pm_lvl: 3,
            pericias: ["Fortitude"],
            poderes: [{nome: "Ataque Especial", desc: "1 PM: +4 no ataque ou dano."}]
        },
        "Inventor": {
            pv_ini: 12, pv_lvl: 3, pm_lvl: 4,
            pericias: ["Ofício", "Vontade"],
            poderes: [{nome: "Engenhosidade", desc: "2 PM: soma Inteligência em perícia."}, {nome: "Protótipo", desc: "Começa com item superior."}]
        },
        "Ladino": {
            pv_ini: 12, pv_lvl: 3, pm_lvl: 4,
            pericias: ["Ladinagem", "Reflexos"],
            poderes: [{nome: "Ataque Furtivo", desc: "+1d6 dano extra."}, {nome: "Especialista", desc: "1 PM: dobra bônus de perícia."}]
        },
        "Lutador": {
            pv_ini: 20, pv_lvl: 5, pm_lvl: 3,
            pericias: ["Fortitude", "Luta"],
            poderes: [{nome: "Briga", desc: "Dano desarmado 1d6."}, {nome: "Golpe Relâmpago", desc: "1 PM: ataque extra."}]
        },
        "Nobre": {
            pv_ini: 16, pv_lvl: 4, pm_lvl: 4,
            pericias: ["Vontade"],
            poderes: [{nome: "Autoconfiança", desc: "Soma Carisma na Defesa."}, {nome: "Orgulho", desc: "Gaste PM por bônus em perícia."}]
        },
        "Paladino": {
            pv_ini: 20, pv_lvl: 5, pm_lvl: 3, attr_pm: 'carisma',
            pericias: ["Luta", "Vontade"],
            poderes: [{nome: "Abençoado", desc: "Soma Carisma no PM."}, {nome: "Golpe Divino", desc: "2 PM: +Carisma no ataque e +1d8 dano."}]
        },
        "Treinador": {
            pv_ini: 12, pv_lvl: 3, pm_lvl: 4,
            pericias: ["Adestramento", "Vontade"],
            poderes: [{nome: "Direcionar", desc: "2 PM: ajuda parceiro."}, {nome: "Melhor Amigo", desc: "Recebe parceiro animal."}]
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        salvarEstadoAnterior();

        const select = document.getElementById('input-classe');
        if(select) classeAnterior = select.value;

        const inputFoto = document.getElementById('input-foto');
        if(inputFoto) {
            inputFoto.addEventListener('change', function(e) {
                if (this.files && this.files[0]) {
                    var reader = new FileReader();
                    reader.onload = function(e) { document.getElementById('img-preview').src = e.target.result; }
                    reader.readAsDataURL(this.files[0]);
                    salvarDados(); 
                }
            });
        }
        
        atualizarHUD(); 
        atualizarPericias(); 
        atualizarCarga();
        atualizarDefesa();
        atualizarCD();
        
        document.querySelectorAll('#inv-lista input').forEach(input => {
            input.addEventListener('input', () => { atualizarCarga(); salvarDados(); });
        });
    });

    function salvarEstadoAnterior() {
        estadoAnterior.nivel = parseInt(document.getElementById('input-nivel').value) || 1;
        estadoAnterior.forca = parseInt(document.getElementById('attr_forca').value) || 0;
        estadoAnterior.destreza = parseInt(document.getElementById('attr_destreza').value) || 0;
        estadoAnterior.constituicao = parseInt(document.getElementById('attr_constituicao').value) || 0;
        estadoAnterior.inteligencia = parseInt(document.getElementById('attr_inteligencia').value) || 0;
        estadoAnterior.sabedoria = parseInt(document.getElementById('attr_sabedoria').value) || 0;
        estadoAnterior.carisma = parseInt(document.getElementById('attr_carisma').value) || 0;
    }

    function aplicarClasse() {
        const select = document.getElementById('input-classe');
        novaClasseSelecionada = select.value;
        if(!novaClasseSelecionada || novaClasseSelecionada === classeAnterior) return;
        document.getElementById('modalConfirmacao').style.display = 'flex';
    }

    function confirmarTrocaClasse() {
        document.getElementById('modalConfirmacao').style.display = 'none';
        const dados = dadosClasses[novaClasseSelecionada];
        if(!dados) return;

        document.querySelectorAll('.check-treino').forEach(chk => { chk.checked = false; });
        dados.pericias.forEach(p => {
            const chk = document.querySelector(`input[name="pericias[]"][value="${p}"]`);
            if(chk) chk.checked = true;
        });

        document.getElementById('hab-lista').innerHTML = ''; 
        dados.poderes.forEach(pod => {
            addHabRowManual(pod.nome, pod.desc);
        });

        calcularTotaisClasse(novaClasseSelecionada, true); 
        atualizarPericias();
        salvarDados();
        
        setTimeout(function() { window.location.reload(); }, 800);
    }

    function cancelarTrocaClasse() {
        document.getElementById('modalConfirmacao').style.display = 'none';
        document.getElementById('input-classe').value = classeAnterior;
    }

    function atualizarTudo() {
        const classe = document.getElementById('input-classe').value;
        if(dadosClasses[classe]) {
            calcularTotaisClasse(classe, false); 
        }
        atualizarPericias();
        atualizarCarga();
        atualizarCD();
        salvarDados();
    }

    function processarMudancaAtributosOuNivel() {
        const classe = document.getElementById('input-classe').value;
        if(!dadosClasses[classe]) return;
        
        const dados = dadosClasses[classe];
        const novoNivel = parseInt(document.getElementById('input-nivel').value) || 1;
        const novaCon = parseInt(document.getElementById('attr_constituicao').value) || 0;
        
        const oldPVStandard = (dados.pv_ini + estadoAnterior.constituicao) + ((estadoAnterior.nivel - 1) * (dados.pv_lvl + estadoAnterior.constituicao));
        const newPVStandard = (dados.pv_ini + novaCon) + ((novoNivel - 1) * (dados.pv_lvl + novaCon));
        const diffPV = newPVStandard - oldPVStandard;
        
        const inputPVTotal = document.getElementById('input-pv-total');
        const inputPVAtual = document.getElementById('input-pv-atual');
        
        inputPVTotal.value = (parseInt(inputPVTotal.value) || 0) + diffPV;
        inputPVAtual.value = (parseInt(inputPVAtual.value) || 0) + diffPV;
        
        let pmAttrOld = 0; let pmAttrNew = 0;
        if(dados.attr_pm) {
            pmAttrOld = estadoAnterior[dados.attr_pm];
            pmAttrNew = parseInt(document.getElementById('attr_' + dados.attr_pm).value) || 0;
        }
        const oldPMStandard = (estadoAnterior.nivel * dados.pm_lvl) + pmAttrOld;
        const newPMStandard = (novoNivel * dados.pm_lvl) + pmAttrNew;
        const diffPM = newPMStandard - oldPMStandard;
        
        const inputPMTotal = document.getElementById('input-pm-total');
        const inputPMAtual = document.getElementById('input-pm-atual');
        inputPMTotal.value = (parseInt(inputPMTotal.value) || 0) + diffPM;
        inputPMAtual.value = (parseInt(inputPMAtual.value) || 0) + diffPM;
        
        salvarEstadoAnterior();
        atualizarHUD(); atualizarPericias(); atualizarCarga(); atualizarCD(); salvarDados();
    }

    function calcularTotaisClasse(classe, resetarAtuais) {
        const dados = dadosClasses[classe];
        const nivel = parseInt(document.getElementById('input-nivel').value) || 1;
        const con = parseInt(document.getElementById('attr_constituicao').value) || 0;
        
        const pvTotal = (dados.pv_ini + con) + ((nivel - 1) * (dados.pv_lvl + con));
        let pmTotal = nivel * dados.pm_lvl;
        if(dados.attr_pm) {
            const valAttr = parseInt(document.getElementById('attr_' + dados.attr_pm).value) || 0;
            pmTotal += valAttr;
        }

        const inputPVTotal = document.getElementById('input-pv-total');
        const inputPMTotal = document.getElementById('input-pm-total');

        inputPVTotal.value = pvTotal;
        inputPMTotal.value = pmTotal;

        if(resetarAtuais) {
            document.getElementById('input-pv-atual').value = pvTotal;
            document.getElementById('input-pm-atual').value = pmTotal;
        }
        
        salvarEstadoAnterior();
        atualizarHUD();
    }

    function atualizarCD() {
        const nivel = parseInt(document.getElementById('input-nivel').value) || 1;
        const attrNome = document.getElementById('cd-atributo-select').value;
        const valorAttr = parseInt(document.getElementById('attr_' + attrNome).value) || 0;
        const extra = parseInt(document.getElementById('cd-extra').value) || 0;
        const cd = 10 + Math.floor(nivel / 2) + valorAttr + extra;
        document.getElementById('cd-magia-valor').innerText = cd;
    }

    function addHabRowManual(nome, desc) {
        const div = document.createElement('div'); div.className = 'item-row';
        div.innerHTML = `<div class="item-header"><input type="text" name="hab_nome[]" value="${nome}" class="item-name"><span onclick="removeRow(this)" class="btn-delete-row">×</span></div><textarea name="hab_desc[]" class="item-desc">${desc}</textarea>`;
        document.getElementById('hab-lista').appendChild(div);
    }

    function togglePericias(btn) {
        const container = document.getElementById('lista-pericias-container');
        const linhas = container.querySelectorAll('.pericia-row');
        const estaEscondendo = btn.classList.toggle('active');
        linhas.forEach(row => {
            const checkbox = row.querySelector('.check-treino');
            if (!checkbox.checked) {
                if (estaEscondendo) { row.classList.add('hidden-row'); } 
                else { row.classList.remove('hidden-row'); }
            }
        });
    }

    function atualizarCarga() {
        const forca = parseInt(document.getElementById('attr_forca').value) || 0;
        const capacidade = 10 + (forca * 2);
        let totalCarga = 0;
        const linhasInv = document.querySelectorAll('#inv-lista tr');
        linhasInv.forEach(tr => {
            const inputs = tr.querySelectorAll('input');
            if(inputs.length >= 3) {
                const qtd = parseFloat(inputs[1].value) || 0;
                const espaco = parseFloat(inputs[2].value) || 0;
                totalCarga += qtd * espaco;
            }
        });
        const spanTotal = document.getElementById('carga-total');
        const spanMax = document.getElementById('carga-max');
        spanTotal.innerText = totalCarga % 1 === 0 ? totalCarga : totalCarga.toFixed(1);
        spanMax.innerText = capacidade;
        if(totalCarga > capacidade) {
            spanTotal.style.color = '#c30f0f'; spanTotal.style.fontWeight = 'bold';
        } else {
            spanTotal.style.color = 'inherit'; spanTotal.style.fontWeight = 'normal';
        }
    }

    function atualizarPericias() {
        const nivel = parseInt(document.getElementById('input-nivel').value) || 1;
        const metadeNivel = Math.floor(nivel / 2);
        let bonusTreino = 2;
        if (nivel >= 7) bonusTreino = 4;
        if (nivel >= 15) bonusTreino = 6;
        
        const desVal = parseInt(document.getElementById('attr_destreza').value) || 0;
        const divDesVisual = document.getElementById('def-visual-des');
        if(divDesVisual) divDesVisual.innerText = desVal;

        document.querySelectorAll('.pericia-row').forEach(row => {
            const selectAttr = row.querySelector('.select-atributo');
            const atributoNome = selectAttr.value; 
            const inputAttr = document.getElementById('attr_' + atributoNome);
            if (inputAttr) {
                const valorAtributo = parseInt(inputAttr.value) || 0;
                const checkbox = row.querySelector('.check-treino');
                const isTreinado = checkbox.checked;
                const total = valorAtributo + metadeNivel + (isTreinado ? bonusTreino : 0);
                
                row.querySelector('.valor-total').innerText = (total >= 0 ? '+' : '') + total;
                
                const nomeSpan = row.querySelector('.pericia-nome');
                if(isTreinado) nomeSpan.classList.add('pericia-treinada');
                else nomeSpan.classList.remove('pericia-treinada');
            }
        });
        atualizarDefesa();
        atualizarCarga();
        atualizarCD();
    }

    function atualizarDefesa() {
        const des = parseInt(document.getElementById('attr_destreza').value) || 0;
        const armadura = parseInt(document.getElementById('def-armadura').value) || 0;
        const escudo = parseInt(document.getElementById('def-escudo').value) || 0;
        const outros = parseInt(document.getElementById('def-outros').value) || 0;
        const total = 10 + des + armadura + escudo + outros;
        document.getElementById('defesa-total-input').value = total;
        const divDesVisual = document.getElementById('def-visual-des');
        if(divDesVisual) divDesVisual.innerText = des;
    }

    function atualizarHUD() {
        ['pv', 'pm'].forEach(tipo => {
            const inputAtual = document.getElementById(`input-${tipo}-atual`);
            const inputTotal = document.getElementById(`input-${tipo}-total`);
            if(!inputAtual || !inputTotal) return;
            const atual = parseInt(inputAtual.value) || 0;
            const total = parseInt(inputTotal.value) || 1;
            let porc = (atual / total) * 100;
            if (porc > 100) porc = 100; if (porc < 0) porc = 0;
            document.getElementById(`hud-bar-${tipo}`).style.width = porc + "%";
            document.getElementById(`txt-${tipo}-atual`).innerText = atual;
            document.getElementById(`txt-${tipo}-total`).innerText = total;
        });
    }
    function alterarRecurso(tipo, qtd) {
        const inputAtual = document.getElementById(`input-${tipo}-atual`);
        let valor = parseInt(inputAtual.value) || 0;
        valor += qtd;
        inputAtual.value = valor;
        atualizarHUD();
        salvarDados();
    }
    function toggleEdit(tipo) {
        document.getElementById(`view-${tipo}`).style.display = 'none';
        document.getElementById(`edit-${tipo}`).style.display = 'flex';
        document.getElementById(`input-${tipo}-atual`).focus();
    }
    function checkEnter(event, tipo) { if (event.key === "Enter") salvarEdicao(tipo); }
    function salvarEdicao(tipo) {
        document.getElementById(`view-${tipo}`).style.display = 'flex';
        document.getElementById(`edit-${tipo}`).style.display = 'none';
        atualizarHUD();
        salvarDados();
    }
    ['pv', 'pm'].forEach(tipo => {
        const wrapper = document.getElementById(`edit-${tipo}`);
        wrapper.addEventListener('focusout', (event) => {
            if (!wrapper.contains(event.relatedTarget)) salvarEdicao(tipo);
        });
    });
    </script>

</body>
</html>