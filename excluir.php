<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['usuario_id']) || !isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id_ficha = $_GET['id'];
$usuario_id = $_SESSION['usuario_id'];

try {
    $sql = "DELETE FROM personagens WHERE id = :id AND usuario_id = :uid";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $id_ficha);
    $stmt->bindValue(':uid', $usuario_id);
    $stmt->execute();

    header("Location: painel.php");
} catch (PDOException $e) {
    echo "Erro ao excluir: " . $e->getMessage();
}
?>