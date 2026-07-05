<?php
require_once '../webservice/conexao.php';
$conexao = $pdo ?? $conn ?? $con;

$id_aluno   = $_GET['id_aluno'] ?? null;
$id_turma   = $_GET['id_turma'] ?? null;
$gerar_todos = $_GET['gerar_todos'] ?? null;

try {
    if ($id_aluno) {
        // Apenas um aluno
        $sql = "SELECT a.nome AS aluno, t.nome AS turma FROM tb_alunos a LEFT JOIN tb_turmas t ON a.turma_id = t.id WHERE a.id = :id";
        $stmt = $conexao->prepare($sql);
        $stmt->execute(['id' => $id_aluno]);
    } elseif ($id_turma) {
        // Apenas uma turma
        $sql = "SELECT a.nome AS aluno, t.nome AS turma FROM tb_alunos a LEFT JOIN tb_turmas t ON a.turma_id = t.id WHERE t.id = :id ORDER BY a.nome ASC";
        $stmt = $conexao->prepare($sql);
        $stmt->execute(['id' => $id_turma]);
    } elseif ($gerar_todos == 'sim') {
        // TODOS OS ALUNOS DO SISTEMA
        $sql = "SELECT a.nome AS aluno, t.nome AS turma 
                FROM tb_alunos a 
                LEFT JOIN tb_turmas t ON a.turma_id = t.id 
                WHERE (a.situacao IS NULL OR a.situacao = '') 
                ORDER BY t.nome, a.nome ASC";
        $stmt = $conexao->prepare($sql);
        $stmt->execute();
    }
    
    $alunos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    die("Erro: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Etiquetas Escolares</title>
    <style>
        @page { size: A4; margin: 0; }
        body { margin: 0; padding: 0; background-color: #f0f0f0; display: flex; flex-direction: column; align-items: center; }
        
        .folha { 
            width: 21cm; 
            min-height: 29.7cm; 
            background: white; 
            display: flex; 
            flex-direction: column; 
            align-items: center; 
            padding-top: 0.5cm; 
        }

        .etiqueta {
            width: 14.5cm;
            height: 7.7cm;
            background-image: url('../imagem/etiqueta_bercario.jpg'); 
            background-size: 100% 100%;
            background-repeat: no-repeat;
            position: relative;
            margin-bottom: 0.3cm;
            page-break-inside: avoid;
            border: 1px dashed #eee;
        }

        .conteudo-texto {
            position: absolute;
            top: 15%;      
            right: 10%;    
            width: 50%;    
            height: 70%;   
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

        .texto-turma { font-size: 14pt; font-weight: bold; color: #001969; font-family: sans-serif; margin-bottom: 5px; }
        .texto-aluno { font-size: 18pt; font-weight: bold; color: #000; text-transform: uppercase; font-family: Arial, sans-serif; line-height: 1.1; }
        
        @media print { .no-print { display: none; } body { background: white; } .folha { padding-top: 0.5cm; } }
        .no-print { padding: 15px; background: #28a745; color: white; border: none; cursor: pointer; margin: 10px; border-radius: 5px; font-weight: bold; }
    </style>
</head>
<body>

    <button class="no-print" onclick="window.print()">🖨️ CLIQUE PARA IMPRIMIR</button>

    <div class="folha">
        <?php foreach ($alunos as $row): ?>
            <div class="etiqueta">
                <div class="conteudo-texto">
                    <div class="texto-turma"><?php echo htmlspecialchars($row['turma']); ?></div>
                    <div class="texto-aluno"><?php echo htmlspecialchars($row['aluno']); ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

</body>
</html>