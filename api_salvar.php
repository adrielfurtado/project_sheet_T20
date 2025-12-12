<?php
session_start();
require 'conexao.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_SESSION['usuario_id'])) {
    
    $usuario_id = $_SESSION['usuario_id'];
    
    if (isset($_POST['acao']) && $_POST['acao'] == 'salvar_rolagem') {
        try {
            $id = $_POST['ficha_id'];
            $rolagem = $_POST['rolagem']; 
            
            $stmt = $pdo->prepare("INSERT INTO historico_rolagens (personagem_id, mensagem) VALUES (:pid, :msg)");
            $stmt->execute([':pid' => $id, ':msg' => $rolagem]);
            
            echo json_encode(['status' => 'sucesso_rolagem']);
            exit;
        } catch (PDOException $e) {
            echo json_encode(['status' => 'erro', 'msg' => $e->getMessage()]);
            exit;
        }
    }

    $ficha_id = $_POST['ficha_id'];

    try {
        $caminho_foto = null;
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $extensao = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            $permitidos = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array($extensao, $permitidos)) {
                $novo_nome = "foto_" . $ficha_id . "_" . time() . "." . $extensao;
                $destino = "uploads/" . $novo_nome;
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $destino)) {
                    $caminho_foto = $destino;
                }
            }
        }

        $pericias_json = json_encode($_POST['pericias'] ?? []);
        
        $pericias_custom = [];
        if(isset($_POST['skill_name'])) {
            for($i=0; $i<count($_POST['skill_name']); $i++) {
                $pericias_custom[$_POST['skill_name'][$i]] = $_POST['skill_attr'][$i];
            }
        }
        $pericias_custom_json = json_encode($pericias_custom);

        $inv_arr = [];
        if(isset($_POST['inv_nome'])) {
             for($i=0; $i<count($_POST['inv_nome']); $i++) {
                if(!empty($_POST['inv_nome'][$i])) $inv_arr[] = ['nome'=>$_POST['inv_nome'][$i], 'qtd'=>$_POST['inv_qtd'][$i], 'espaco'=>$_POST['inv_espaco'][$i]];
             }
        }
        
        $atk_arr = [];
        if(isset($_POST['atk_nome'])) {
            for($i=0; $i<count($_POST['atk_nome']); $i++) {
                if(!empty($_POST['atk_nome'][$i])) $atk_arr[] = ['nome'=>$_POST['atk_nome'][$i], 'bonus'=>$_POST['atk_bonus'][$i], 'dano'=>$_POST['atk_dano'][$i], 'crit'=>$_POST['atk_crit'][$i], 'tipo'=>$_POST['atk_tipo'][$i]];
            }
        }

        $hab_arr = [];
        if(isset($_POST['hab_nome'])) {
             for($i=0; $i<count($_POST['hab_nome']); $i++) {
                if(!empty($_POST['hab_nome'][$i])) $hab_arr[] = ['nome'=>$_POST['hab_nome'][$i], 'desc'=>$_POST['hab_desc'][$i]];
             }
        }

        $mag_arr = [];
        if(isset($_POST['magia_nome'])) {
             for($i=0; $i<count($_POST['magia_nome']); $i++) {
                if(!empty($_POST['magia_nome'][$i])) {
                    $mag_arr[] = ['nome' => $_POST['magia_nome'][$i], 'pm' => $_POST['magia_pm'][$i], 'info' => $_POST['magia_info'][$i], 'desc' => $_POST['magia_desc'][$i]];
                }
             }
        }

        $sql_foto = $caminho_foto ? ", foto_caminho=:foto" : "";

        $sql = "UPDATE personagens SET 
            nome_personagem=:nome, raca=:raca, classe=:classe, origem=:origem, nivel=:nivel, divindade=:divindade,
            forca=:forca, destreza=:des, constituicao=:con, inteligencia=:int, sabedoria=:sab, carisma=:car,
            pv_atual=:pva, pv_total=:pvt, pm_atual=:pma, pm_total=:pmt, 
            defesa=:defesa, defesa_armadura=:def_arm, defesa_escudo=:def_esc, defesa_outros=:def_out,
            armadura_nome=:arm_nome, escudo_nome=:esc_nome, penalidade_armadura=:pen_arm,
            deslocamento=:deslocamento, resistencias=:resistencias, 
            cd_atributo=:cd_atributo, cd_extra=:cd_extra,
            historia=:historia, anotacoes=:anotacoes,
            dinheiro=:dinheiro,
            pericias_treinadas=:pericias, pericias_custom_json=:pericias_cust, 
            inventario_json=:inv, ataques_json=:atk, habilidades_json=:hab, magias_json=:magias
            $sql_foto
            WHERE id=:id AND usuario_id=:uid";

        $stmt = $pdo->prepare($sql);
        
        $params = [
            ':nome'=>$_POST['nome'], ':raca'=>$_POST['raca'], ':classe'=>$_POST['classe'], ':origem'=>$_POST['origem'], 
            ':nivel'=>$_POST['nivel'], ':divindade'=>$_POST['divindade'],
            ':forca'=>$_POST['forca'], ':des'=>$_POST['destreza'], ':con'=>$_POST['constituicao'], 
            ':int'=>$_POST['inteligencia'], ':sab'=>$_POST['sabedoria'], ':car'=>$_POST['carisma'],
            ':pva'=>$_POST['pv_atual'], ':pvt'=>$_POST['pv_total'], ':pma'=>$_POST['pm_atual'], ':pmt'=>$_POST['pm_total'], 
            ':defesa'=>$_POST['defesa_total'], ':def_arm'=>$_POST['defesa_armadura'], ':def_esc'=>$_POST['defesa_escudo'], ':def_out'=>$_POST['defesa_outros'],
            ':arm_nome'=>$_POST['armadura_nome'], ':esc_nome'=>$_POST['escudo_nome'], ':pen_arm'=>$_POST['penalidade_armadura'],
            ':deslocamento'=>$_POST['deslocamento'], ':resistencias'=>$_POST['resistencias'], 
            ':cd_atributo'=>$_POST['cd_atributo'], ':cd_extra'=>$_POST['cd_extra'],
            ':historia'=>$_POST['historia'], ':anotacoes'=>$_POST['anotacoes'],
            ':dinheiro'=>$_POST['dinheiro'],
            ':pericias'=>$pericias_json, ':pericias_cust'=>$pericias_custom_json,
            ':inv'=>json_encode($inv_arr), ':atk'=>json_encode($atk_arr), ':hab'=>json_encode($hab_arr), ':magias'=>json_encode($mag_arr),
            ':id'=>$ficha_id, ':uid'=>$usuario_id
        ];

        if ($caminho_foto) $params[':foto'] = $caminho_foto;

        $stmt->execute($params);

        if ($caminho_foto) echo json_encode(['status' => 'sucesso', 'nova_foto' => $caminho_foto]);
        else echo json_encode(['status' => 'sucesso']);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['status' => 'erro', 'msg' => $e->getMessage()]);
    }
}
?>