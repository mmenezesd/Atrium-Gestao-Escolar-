<?php
require_once 'conexao.php';
$conexao = isset($pdo) ? $pdo : (isset($conn) ? $conn : null);

// Verifica se os dados foram enviados
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $titulo = $_POST['titulo'] ?? '';
    $conteudo = $_POST['conteudo'] ?? '';
    $cor = $_POST['cor'] ?? 'warning';

    if (!empty($titulo)) {
        try {
            $stmt = $conexao->prepare("INSERT INTO tb_lembretes (titulo, conteudo, cor) VALUES (?, ?, ?)");
            $stmt->execute([$titulo, $conteudo, $cor]);
            
            // Redireciona de volta para a página inicial
            header("Location: ../index.php?sucesso=1");
            exit;
        } catch (PDOException $e) {
            die("Erro ao salvar: " . $e->getMessage());
        }
    }
}

// Se algo der errado ou acesso direto, volta para a index
header("Location: ../index.php");
exit;