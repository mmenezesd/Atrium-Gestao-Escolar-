<?php
require_once 'conexao.php';
$conexao = isset($pdo) ? $pdo : (isset($conn) ? $conn : null);

$id = $_GET['id'] ?? null;

if ($id) {
    $stmt = $conexao->prepare("DELETE FROM tb_eventos WHERE id = ?");
    $stmt->execute([$id]);
}

header("Location: ../index.php");
exit;