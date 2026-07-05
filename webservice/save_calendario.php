<?php
require_once 'conexao.php';
$conexao = isset($pdo) ? $pdo : (isset($conn) ? $conn : null);

// Recebe o JSON e transforma em array
$json = file_get_contents('php://input');
$dados = json_decode($json, true);

if (!$dados) {
    echo json_encode(['status' => 'error', 'message' => 'Sem dados']);
    exit;
}

// Verifica se é edição
if (!empty($dados['id'])) {
    $stmt = $conexao->prepare("UPDATE tb_eventos SET color = ? WHERE id = ?");
    $stmt->execute( $dados['id']);
} 
// Verifica se é inserção
else if (!empty($dados['title'])) {
    // Pegamos a cor do JSON. Se por acaso ela não vier, usamos o azul.
    $cor = '#3788d8';
    
    $stmt = $conexao->prepare("INSERT INTO tb_eventos (title, start, color) VALUES (?, ?, ?)");
    $success = $stmt->execute([
        $dados['title'], 
        $dados['start'], 
        $cor
    ]);
    
    if($success) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Erro ao inserir']);
    }
    exit;
}
?>