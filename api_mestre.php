<?php
session_start();
require 'conexao.php';
header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id']) || !isset($_GET['campanha_id'])) {
    echo json_encode([]); exit;
}

$campanha_id = $_GET['campanha_id'];
$usuario_id = $_SESSION['usuario_id'];

$stmt = $pdo->prepare("SELECT id, anotacoes_mestre FROM campanhas WHERE id = :cid AND usuario_id = :uid");
$stmt->execute([':cid' => $campanha_id, ':uid' => $usuario_id]);
$campanha = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$campanha) { echo json_encode(['erro' => 'Acesso negado']); exit; }

try {
    $sqlJogadores = "SELECT p.id, p.nome_personagem, p.classe, p.nivel, p.raca, p.foto_caminho,
               p.pv_atual, p.pv_total, p.pm_atual, p.pm_total, p.defesa
        FROM campanha_jogadores cj JOIN personagens p ON cj.personagem_id = p.id WHERE cj.campanha_id = :cid";
    $stmt = $pdo->prepare($sqlJogadores);
    $stmt->execute([':cid' => $campanha_id]);
    $jogadores = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sqlHistorico = "SELECT h.mensagem, DATE_FORMAT(h.data_hora, '%H:%i') as hora, p.nome_personagem, p.foto_caminho
        FROM historico_rolagens h JOIN personagens p ON h.personagem_id = p.id
        JOIN campanha_jogadores cj ON p.id = cj.personagem_id
        WHERE cj.campanha_id = :cid ORDER BY h.id DESC LIMIT 15";
    $stmt = $pdo->prepare($sqlHistorico);
    $stmt->execute([':cid' => $campanha_id]);
    $historico = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sqlInit = "SELECT * FROM iniciativas WHERE campanha_id = :cid ORDER BY valor_iniciativa DESC";
    $stmt = $pdo->prepare($sqlInit);
    $stmt->execute([':cid' => $campanha_id]);
    $iniciativas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sqlNPCs = "SELECT * FROM npcs WHERE campanha_id = :cid";
    $stmt = $pdo->prepare($sqlNPCs);
    $stmt->execute([':cid' => $campanha_id]);
    $npcs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'jogadores' => $jogadores,
        'historico' => $historico,
        'iniciativas' => $iniciativas,
        'npcs' => $npcs,
        'anotacoes' => $campanha['anotacoes_mestre']
    ]);

} catch (PDOException $e) { echo json_encode(['erro' => $e->getMessage()]); }
?>