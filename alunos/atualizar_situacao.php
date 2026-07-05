<?php
include '../webservice/conexao.php';
$conexao = isset($pdo) ? $pdo : (isset($conn) ? $conn : null);

$id = $_POST['id'];
$situacao = $_POST['situacao']; // Pode ser uma data ou vazio

$stmt = $conexao->prepare("UPDATE tb_alunos SET situacao = ? WHERE id = ?");
if($stmt->execute([$situacao, $id])) {
    header("Location: lista_turma.php?sucesso=1");
}