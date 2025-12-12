<?php
session_start();
require 'conexao.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) { echo json_encode(['erro' => 'Não logado']); exit; }

$acao = $_POST['acao'] ?? '';
$campanha_id = $_POST['campanha_id'] ?? 0;

$stmt = $pdo->prepare("SELECT id FROM campanhas WHERE id = :cid AND usuario_id = :uid");
$stmt->execute([':cid' => $campanha_id, ':uid' => $_SESSION['usuario_id']]);
if (!$stmt->fetch()) { echo json_encode(['erro' => 'Acesso negado']); exit; }

try {
    if ($acao === 'reorder_iniciativa') {
        $id = $_POST['id'];
        $direcao = $_POST['direcao'];

        $stmt = $pdo->prepare("SELECT id, valor_iniciativa FROM iniciativas WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $atual = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($atual) {
            $val = $atual['valor_iniciativa'];
            $myId = $atual['id'];

            if ($direcao === 'up') {
                $sqlVizinho = "SELECT id, valor_iniciativa FROM iniciativas 
                               WHERE campanha_id = :cid 
                               AND (valor_iniciativa > :val1 OR (valor_iniciativa = :val2 AND id < :myId))
                               ORDER BY valor_iniciativa ASC, id DESC LIMIT 1";
            } else {

                $sqlVizinho = "SELECT id, valor_iniciativa FROM iniciativas 
                               WHERE campanha_id = :cid 
                               AND (valor_iniciativa < :val1 OR (valor_iniciativa = :val2 AND id > :myId))
                               ORDER BY valor_iniciativa DESC, id ASC LIMIT 1";
            }
            
            $stmt = $pdo->prepare($sqlVizinho);
            $stmt->execute([
                ':cid' => $campanha_id, 
                ':val1' => $val, 
                ':val2' => $val, 
                ':myId' => $myId
            ]);
            $vizinho = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($vizinho) {
                $pdo->prepare("UPDATE iniciativas SET valor_iniciativa = :val WHERE id = :id")
                    ->execute([':val' => $vizinho['valor_iniciativa'], ':id' => $atual['id']]);
                
                $pdo->prepare("UPDATE iniciativas SET valor_iniciativa = :val WHERE id = :id")
                    ->execute([':val' => $atual['valor_iniciativa'], ':id' => $vizinho['id']]);
            }
        }
        echo json_encode(['status' => 'sucesso']);
    }

    elseif ($acao === 'add_npc') {
        $nome = $_POST['nome']; $tipo = $_POST['tipo']; $pv = (int)$_POST['pv']; $def = (int)$_POST['def']; $res = $_POST['res']; $hab = $_POST['hab'];
        $sql = "INSERT INTO npcs (campanha_id, nome, tipo, pv_total, pv_atual, defesa, resistencias, habilidades) 
                VALUES (:cid, :nome, :tipo, :pv_total, :pv_atual, :def, :res, :hab)";
        $pdo->prepare($sql)->execute([':cid' => $campanha_id, ':nome' => $nome, ':tipo' => $tipo, ':pv_total' => $pv, ':pv_atual' => $pv, ':def' => $def, ':res' => $res, ':hab' => $hab]);
        echo json_encode(['status' => 'sucesso']);
    }

    elseif ($acao === 'att_npc_pv') {
        $id = $_POST['id']; $qtd = (int)$_POST['qtd'];
        $pdo->prepare("UPDATE npcs SET pv_atual = pv_atual + :qtd WHERE id = :id")->execute([':qtd' => $qtd, ':id' => $id]);
        echo json_encode(['status' => 'sucesso']);
    }

    elseif ($acao === 'kick_player') {
        $p_id = $_POST['personagem_id'];
        $pdo->prepare("DELETE FROM campanha_jogadores WHERE campanha_id = :cid AND personagem_id = :pid")->execute([':cid' => $campanha_id, ':pid' => $p_id]);
        echo json_encode(['status' => 'sucesso']);
    }

    elseif ($acao === 'del_npc') {
        $id = $_POST['id']; $pdo->prepare("DELETE FROM npcs WHERE id = :id")->execute([':id' => $id]);
        echo json_encode(['status' => 'sucesso']);
    }

    elseif ($acao === 'salvar_notas') {
        $texto = $_POST['texto'];
        $pdo->prepare("UPDATE campanhas SET anotacoes_mestre = :txt WHERE id = :cid")->execute([':txt' => $texto, ':cid' => $campanha_id]);
        echo json_encode(['status' => 'sucesso']);
    }
    
    elseif ($acao === 'add_iniciativa') {
        $nome = $_POST['nome']; $valor = (int)$_POST['valor'];
        $pdo->prepare("INSERT INTO iniciativas (campanha_id, nome, valor_iniciativa) VALUES (:cid, :nome, :val)")->execute([':cid' => $campanha_id, ':nome' => $nome, ':val' => $valor]);
        echo json_encode(['status' => 'sucesso']);
    }
    
    elseif ($acao === 'del_iniciativa') {
        $id = $_POST['id'];
        $pdo->prepare("DELETE FROM iniciativas WHERE id = :id")->execute([':id' => $id]);
        echo json_encode(['status' => 'sucesso']);
    }
    
    elseif ($acao === 'att_iniciativa') {
        $id = $_POST['id']; $campo = $_POST['campo']; $valor = (int)$_POST['valor'];
        if($campo === 'valor_iniciativa' || $campo === 'dano_acumulado') {
            $pdo->prepare("UPDATE iniciativas SET $campo = :val WHERE id = :id")->execute([':val' => $valor, ':id' => $id]);
        }
        echo json_encode(['status' => 'sucesso']);
    }
    
    else { echo json_encode(['erro' => 'Ação inválida']); }

} catch (PDOException $e) {
    echo json_encode(['erro' => 'Erro SQL: ' . $e->getMessage()]);
}
?>