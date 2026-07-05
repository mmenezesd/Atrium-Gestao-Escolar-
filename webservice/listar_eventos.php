<?php
require_once 'conexao.php'; // Conecta no banco
$conexao = isset($pdo) ? $pdo : (isset($conn) ? $conn : null);

// Busca todos os eventos da tabela que criamos
$stmt = $conexao->prepare("SELECT id, title, start, end FROM tb_eventos");
$stmt->execute();
$eventos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Transforma em JSON (a única língua que o calendário entende)
echo json_encode($eventos);