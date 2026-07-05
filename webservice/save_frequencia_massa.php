<?php
require_once '../webservice/conexao.php';
$db = $pdo ?? $conn;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['faltas'])) {
    $trimestre = (int)$_POST['trimestre'];
    $faltas = $_POST['faltas'];

    $m1 = ($trimestre - 1) * 3 + 1;
    $m2 = ($trimestre - 1) * 3 + 2;
    $m3 = ($trimestre - 1) * 3 + 3;

    try {
        $db->beginTransaction();

        // 1. Preparamos a consulta para pegar o nome do aluno antes de salvar
        $stmt_nome = $db->prepare("SELECT nome FROM tb_alunos WHERE id = ?");

        // 2. SQL incluindo 'id', 'aluno_id' e 'nome'
        $sql = "INSERT INTO tb_alunos_faltas (id, aluno_id, nome, falta_mes$m1, falta_mes$m2, falta_mes$m3) 
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                nome = VALUES(nome),
                falta_mes$m1 = VALUES(falta_mes$m1), 
                falta_mes$m2 = VALUES(falta_mes$m2), 
                falta_mes$m3 = VALUES(falta_mes$m3)";

        $stmt_save = $db->prepare($sql);

        foreach ($faltas as $id_aluno => $meses) {
            // Busca o nome do aluno no banco de dados
            $stmt_nome->execute([$id_aluno]);
            $aluno = $stmt_nome->fetch(PDO::FETCH_ASSOC);
            $nome_aluno = $aluno['nome'] ?? 'Aluno Desconhecido';

            // Tratamento de valores vazios
            $v1 = ($meses[1] === '') ? 0 : (int)$meses[1];
            $v2 = ($meses[2] === '') ? 0 : (int)$meses[2];
            $v3 = ($meses[3] === '') ? 0 : (int)$meses[3];

            // Executa o salvamento com todos os campos obrigatórios
            $stmt_save->execute([
                $id_aluno,    // para a coluna 'id'
                $id_aluno,    // para a coluna 'aluno_id'
                $nome_aluno,  // para a coluna 'nome'
                $v1, $v2, $v3
            ]);
        }

        $db->commit();

        echo "
        <!DOCTYPE html>
        <html lang='pt-br'>
        <head>
            <meta charset='UTF-8'>
            <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        </head>
        <body>
            <script>
                Swal.fire({
                    icon: 'success',
                    title: 'Dados Salvos!',
                    text: 'Faltas do " . $trimestre . "º Trimestre atualizadas.',
                    showConfirmButton: false,
                    timer: 2000
                }).then(() => {
                    window.location.href = '../alunos/frequencia_escolar.php?trimestre=" . $trimestre . "';
                });
            </script>
        </body>
        </html>";
        exit;

    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        die("Erro ao salvar dados: " . $e->getMessage());
    }
}