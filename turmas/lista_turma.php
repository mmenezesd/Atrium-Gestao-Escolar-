<?php
require_once '../webservice/conexao.php';
$conexao = $pdo ?? $conn;

// SQL com contagem de alunos ativos e nomes da equipe
$sql = "SELECT 
            t.id,
            t.nome AS turma_nome,
            t.numero, 
            t.capacidade,
            f_prof.nome AS nome_professor,
            f_mon1.nome AS nome_monitora1,
            f_mon2.nome AS nome_monitora2,
            (SELECT COUNT(*) FROM tb_alunos a WHERE a.turma_id = t.id AND (a.situacao IS NULL OR a.situacao = '')) AS total_ativos
        FROM tb_turmas t
        LEFT JOIN tb_funcionarios f_prof ON t.id_professor = f_prof.id
        LEFT JOIN tb_funcionarios f_mon1 ON t.id_monitora1 = f_mon1.id
        LEFT JOIN tb_funcionarios f_mon2 ON t.id_monitora2 = f_mon2.id
        ORDER BY t.nome ASC";

$stmt = $conexao->prepare($sql);
$stmt->execute();
$turmas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Lista de Turmas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        .card-header-custom {
            background-color: #001969;
            color: #ffffff;
            padding: 15px;
            border-radius: 5px 5px 0 0;
            text-align: center;
        }
        .container-custom {
            background-color: #d3d3d3;
            color: #000;
            padding: 20px;
            border-radius: 5px;
            margin-top: 20px;
        }
        /* Botão que aparece apenas no hover da linha */
        .btn-hover-invisible {
            opacity: 0; /* Começa invisível */
            transition: opacity 0.3s ease; /* Aparece suavemente */
        }

        .btn-hover-invisible:hover {
            opacity: 1; /* Aparece ao passar o mouse */
        }
    </style>
</head>
<body>

<!-- Navbar com os menus -->
    <nav class="navbar navbar-expand-lg bg-body-tertiary">
    <div class="container-fluid">
        <div class="container-fluid d-flex justify-content-between align-items-center">
        <img src="../imagem/sol_renascer.png.png" width="75px" >
        </div>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
            <a class="nav-link; btn btn-primary" style="background-color: #808080; border-color: #808080;margin: 3px; width: 170px" href="cadastro_turma.php" role="button"><i class="bi bi-collection-fill"></i> Cadastrar Turma</a>
            <a class="nav-link; btn btn-primary" style="background-color: #00d7ff; border-color: #00d7ff;margin: 3px; width: 100px" href="index.php" role="button">&larr; Voltar</a>
            <a class="nav-link; btn btn-primary" style="background-color: #808080; border-color: #808080;margin: 3px; width: 90px" href="../index.php" role="button"><i class="bi bi-house-door-fill"></i> Início</a>
        </ul>
        </div>
    </div>
    </nav>

    <div class="container py-4">
        
        <div class="card-header-custom">
            <h1 class="mb-0">Lista de Turmas</h1>
        </div>

        <div class="container-custom shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Turma</th>
                            <th>Sala</th>
                            <th class="text-center">Capacidade</th>
                            <th class="text-center">Ativos</th>
                            <th>Equipe Responsável</th>
                            <th class="text-center">Observações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($turmas as $tr): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($tr['turma_nome']) ?></strong></td>
                            <td><?= htmlspecialchars($tr['numero'] ?? '---') ?></td>
                            <td class="text-center"><?= $tr['capacidade'] ?></td>
                            <td class="text-center">
                                <span class="badge <?= ($tr['total_ativos'] >= $tr['capacidade']) ? 'bg-danger' : 'bg-success' ?>">
                                    <?= $tr['total_ativos'] ?>
                                </span>
                            </td>
                            <td style="font-size: 0.85em;">
                                <strong>Prof:</strong> <?= htmlspecialchars($tr['nome_professor'] ?? 'Não definido') ?><br>
                                <strong>Mon:</strong> <?= htmlspecialchars($tr['nome_monitora1'] ?? '---') ?> | <?= htmlspecialchars($tr['nome_monitora2'] ?? '---') ?>
                            </td>
                            <td class="text-center">
                                <a href="editar_turma.php?id=<?= $tr['id'] ?>" class="btn btn-sm btn-dark btn-hover-invisible" style="background-color: #001969; border: none;">Editar</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($turmas)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4">Nenhuma turma cadastrada no sistema.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>