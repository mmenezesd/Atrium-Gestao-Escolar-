<?php
require_once 'webservice/conexao.php';
$conexao = isset($pdo) ? $pdo : (isset($conn) ? $conn : null);

// Pega o ID que enviamos pelo link da lixeira
$id = $_GET['id'] ?? null;

if ($id) {
    try {
        $stmt = $conexao->prepare("DELETE FROM tb_lembretes WHERE id = ?");
        $stmt->execute([$id]);
        
        // Volta para a página inicial com um aviso de que foi excluído
        header("Location: index.php?excluido=1");
        exit;
    } catch (PDOException $e) {
        die("Erro ao excluir: " . $e->getMessage());
    }
}

// Se não tiver ID, apenas volta
header("Location: index.php");
exit;