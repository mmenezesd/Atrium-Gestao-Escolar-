<?php
require_once '../webservice/conexao.php';
$db = $pdo ?? $conn;

$trimestre = isset($_GET['trimestre']) ? (int)$_GET['trimestre'] : 1;
$ano_atual = date('Y');

$meses_nomes = [
    1 => ['Janeiro', 'Fevereiro', 'Março'],
    2 => ['Abril', 'Maio', 'Junho'],
    3 => ['Julho', 'Agosto', 'Setembro'],
    4 => ['Outubro', 'Novembro', 'Dezembro']
];

$sql_turmas = "SELECT * FROM tb_turmas ORDER BY nome ASC";
$turmas_abas = $db->query($sql_turmas)->fetchAll(PDO::FETCH_ASSOC);

$periodos = [
    1 => "$ano_atual-01-01", 2 => "$ano_atual-04-01",
    3 => "$ano_atual-07-01", 4 => "$ano_atual-10-01"
];
$data_limite = $periodos[$trimestre];
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Frequência Escolar - <?= $trimestre ?>º Trimestre</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --admin-blue: #001969; --accent: #00d7ff; }
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
        
        .nav-tabs .nav-link { color: #495057; font-weight: 500; border: none; padding: 12px 20px; }
        .nav-tabs .nav-link.active { color: var(--admin-blue); font-weight: bold; border-bottom: 3px solid var(--admin-blue); background: none; }
        
        .card { border-radius: 12px; border: none; }
        .table-hover tbody tr:hover { background-color: rgba(0, 215, 255, 0.05); }
        
        .input-falta { width: 70px; text-align: center; border: 1px solid #dee2e6; border-radius: 6px; font-weight: bold; }
        .info-desligado { display: block; font-size: 0.75rem; color: #dc3545; font-weight: bold; margin-top: 4px; }
        
        @media print {
            /* Exibe a Navbar mas esconde os botões */
            .navbar { display: flex !important; border-bottom: 2px solid #000 !important; margin-bottom: 20px !important; }
            .no-print, .btn, .card-footer, .dropdown, .nav-tabs { display: none !important; }
            
            /* FORÇA TODAS AS TAB-PANES A FICAREM INVISÍVEIS */
            .tab-pane { display: none !important; opacity: 0 !important; }
            
            /* FORÇA APENAS A TAB-PANE ATIVA (A QUE VOCÊ ESTÁ VENDO) A APARECER */
            .tab-pane.active { display: block !important; opacity: 1 !important; }

            .card { box-shadow: none !important; border: none !important; background: transparent !important; }
            .table { width: 100% !important; border: 1px solid #000 !important; }
            .table th, .table td { border: 1px solid #000 !important; color: black !important; padding: 8px !important; }
            
            /* Ajuste para inputs sumirem e ficar apenas o número na impressão */
            .input-falta { border: none !important; width: 100% !important; background: transparent !important; appearance: none; -moz-appearance: textfield; }
            .input-falta::-webkit-inner-spin-button, .input-falta::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
            
            .info-desligado { color: black !important; font-style: italic; }
            .navbar h5 { display: block !important; color: black !important; }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg bg-white shadow-sm mb-4">
    <div class="container-fluid">
        <div class="d-flex align-items-center">
            <img src="../imagem/sol_renascer.png.png" width="60px" class="me-3">
        </div>
        
        <div class="ms-auto d-flex gap-2 no-print">
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle fw-bold" type="button" data-bs-toggle="dropdown">
                    Alterar Trimestre
                </button>
                <ul class="dropdown-menu shadow">
                    <li><a class="dropdown-item" href="?trimestre=1">1º Trimestre</a></li>
                    <li><a class="dropdown-item" href="?trimestre=2">2º Trimestre</a></li>
                    <li><a class="dropdown-item" href="?trimestre=3">3º Trimestre</a></li>
                    <li><a class="dropdown-item" href="?trimestre=4">4º Trimestre</a></li>
                </ul>
            </div>
            <a href="index.php" class="btn btn-primary" style="background-color: var(--accent); border: none;">&larr; Voltar</a>
            <a class="btn btn-secondary" href="../index.php"><i class="bi bi-house-door-fill"></i> Início</a>

        </div>
    </div>
</nav>

<div class="container-fluid px-4">
    <h5 class="mb-0 fw-bold text-uppercase; text-center" style="color: var(--admin-blue)">Frequência Escolar - <?= $trimestre ?>º Trimestre</h5>
    <br>
    <form action="../webservice/save_frequencia_massa.php" method="POST">
        <input type="hidden" name="trimestre" value="<?= $trimestre ?>">

        <div class="card shadow-sm">
            <div class="card-header bg-white pt-3 border-0 no-print">
                <ul class="nav nav-tabs card-header-tabs" id="frequenciaTabs">
                    <?php foreach ($turmas_abas as $key => $t): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $key === 0 ? 'active' : '' ?>" data-bs-toggle="tab" href="#turma-<?= $t['id'] ?>">
                            <?= htmlspecialchars($t['nome']) ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="tab-content p-4">
                <?php foreach ($turmas_abas as $key => $t): ?>
                <div class="tab-pane fade <?= $key === 0 ? 'show active' : '' ?>" id="turma-<?= $t['id'] ?>">
                    
                    <div class="alert alert-info border-0 shadow-sm d-flex justify-content-between align-items-center mb-4" style="background-color: #f1f4f9; color: var(--admin-blue);">
                        <span class="fw-bold text-uppercase"><?= htmlspecialchars($t['nome']) ?></span>
                        <span class="badge bg-white text-dark shadow-sm">MESES: <?= $meses_nomes[$trimestre][0] ?> - <?= $meses_nomes[$trimestre][2] ?></span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr class="text-center">
                                    <th class="text-start" style="width: 45%">Nome do Aluno</th>
                                    <th><?= mb_strtoupper($meses_nomes[$trimestre][0]) ?></th>
                                    <th><?= mb_strtoupper($meses_nomes[$trimestre][1]) ?></th>
                                    <th><?= mb_strtoupper($meses_nomes[$trimestre][2]) ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $m_start = ($trimestre - 1) * 3;
                                $c1 = "falta_mes" . ($m_start + 1);
                                $c2 = "falta_mes" . ($m_start + 2);
                                $c3 = "falta_mes" . ($m_start + 3);

                                $sql_alunos = "SELECT a.id, a.nome, a.situacao, f.$c1, f.$c2, f.$c3 
                                            FROM tb_alunos a 
                                            LEFT JOIN tb_alunos_faltas f ON a.id = f.id 
                                            WHERE a.turma_id = ? 
                                            AND (a.situacao IS NULL OR a.situacao = '' OR a.situacao = '0000-00-00' OR a.situacao >= ?)
                                            ORDER BY a.nome ASC";
                                $stmt = $db->prepare($sql_alunos);
                                $stmt->execute([$t['id'], $data_limite]);
                                $alunos = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                foreach ($alunos as $aluno):
                                    $is_desligado = (!empty($aluno['situacao']) && $aluno['situacao'] != '0000-00-00');
                                ?>
                                <tr class="<?= $is_desligado ? 'table-danger' : '' ?>">
                                    <td>
                                        <strong class="text-dark"><?= htmlspecialchars($aluno['nome']) ?></strong>
                                        <?php if ($is_desligado):
                                            $data_br = date('d/m/Y', strtotime($aluno['situacao'])); ?>
                                            <span class="info-desligado">Desligado em <?= $data_br ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <?php 
                                    $faltas = [$aluno[$c1], $aluno[$c2], $aluno[$c3]];
                                    for($j=0; $j<3; $j++): 
                                        $val = ($faltas[$j] == 0) ? '' : $faltas[$j];
                                    ?>
                                    <td class="text-center">
                                        <input type="number" name="faltas[<?= $aluno['id'] ?>][<?= $j+1 ?>]" class="input-falta" value="<?= $val ?>">
                                    </td>
                                    <?php endfor; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="card-footer bg-light p-3 text-center no-print border-0">
                <button type="submit" class="btn btn-success btn-lg px-5 shadow-sm fw-bold">SALVAR FREQUÊNCIA</button>
            </div>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>