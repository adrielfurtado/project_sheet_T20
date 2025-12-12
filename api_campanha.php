<?php
session_start();
require 'conexao.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['erro' => 'Usuário não logado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'entrar') {
        $codigo = strtoupper(trim($_POST['codigo']));
        $personagem_id = (int)$_POST['personagem_id'];
        $usuario_id = $_SESSION['usuario_id'];

        $stmt = $pdo->prepare("SELECT id FROM personagens WHERE id = :pid AND usuario_id = :uid");
        $stmt->execute([':pid' => $personagem_id, ':uid' => $usuario_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['erro' => 'Personagem inválido.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id FROM campanhas WHERE codigo_convite = :cod");
        $stmt->execute([':cod' => $codigo]);
        $campanha = $stmt->fetch();

        if (!$campanha) {
            echo json_encode(['erro' => 'Código de campanha não encontrado.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id FROM campanha_jogadores WHERE campanha_id = :cid AND personagem_id = :pid");
        $stmt->execute([':cid' => $campanha['id'], ':pid' => $personagem_id]);
        if ($stmt->fetch()) {
            echo json_encode(['erro' => 'Este personagem já está nessa campanha!']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO campanha_jogadores (campanha_id, personagem_id) VALUES (:cid, :pid)");
            $stmt->execute([':cid' => $campanha['id'], ':pid' => $personagem_id]);
            echo json_encode(['sucesso' => true, 'msg' => 'Você entrou na campanha!']);
        } catch (PDOException $e) {
            echo json_encode(['erro' => 'Erro ao entrar: ' . $e->getMessage()]);
        }
    }
}
?>