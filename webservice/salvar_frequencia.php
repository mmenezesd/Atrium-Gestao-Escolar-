<?php
require_once '../webservice/conexao.php';
$db = isset($conexao) ? $conexao : (isset($pdo) ? $pdo : $conn);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_registro = $_POST['id'] ?? null;
    $m1 = (int)($_POST['m1'] ?? 0);
    $m2 = (int)($_POST['m2'] ?? 0);
    $m3 = (int)($_POST['m3'] ?? 0);

    if (!$id_registro) die("Erro: ID inválido.");

    try {
        $stmt = $db->prepare("UPDATE tb_alunos_faltas SET falta_mes1 = ?, falta_mes2 = ?, falta_mes3 = ? WHERE id = ?");
        $stmt->execute([$m1, $m2, $m3, $id_registro]);

        // Layout de alerta bonito usando SweetAlert2
        echo "
        <!DOCTYPE html>
        <html lang='pt-br'>
        <head>
            <meta charset='UTF-8'>
            <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
            <style>body { font-family: sans-serif; }</style>
        </head>
        <body>
            <script>
                Swal.fire({
                    icon: 'success',
                    title: 'Faltas Salvas!',
                    text: 'Os dados foram atualizados com sucesso.',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true
                }).then(() => {
                    window.location.href = '../alunos/lista_turma.php';
                });
            </script>
        </body>
        </html>";
        exit;

    } catch (PDOException $e) {
        die("Erro ao salvar: " . $e->getMessage());
    }
}