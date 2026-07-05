<?php
require_once '../webservice/conexao.php';
$conexao = isset($pdo) ? $pdo : (isset($conn) ? $conn : null);

// Função para abreviar nome (Primeiro e Último)
function simplificarNome($nomeCompleto) {
    if (!$nomeCompleto) return "---";
    $partes = explode(' ', trim($nomeCompleto));
    if (count($partes) <= 1) return $partes[0];
    return $partes[0] . ' ' . end($partes);
}

// 1. Busca turmas com Professor e Monitoras
$sql_turmas = "SELECT t.*, f1.nome as professor, f2.nome as monitora1, f3.nome as monitora2 
            FROM tb_turmas t
            LEFT JOIN tb_funcionarios f1 ON t.id_professor = f1.id
            LEFT JOIN tb_funcionarios f2 ON t.id_monitora1 = f2.id
            LEFT JOIN tb_funcionarios f3 ON t.id_monitora2 = f3.id
            ORDER BY t.nome ASC";
$turmas = $conexao->query($sql_turmas)->fetchAll(PDO::FETCH_ASSOC);

// 2. Busca Alunos Ativos (Aba Geral) - Ordem Alfabética
$sql_ativos = "SELECT a.*, t.nome as nome_turma FROM tb_alunos a 
            LEFT JOIN tb_turmas t ON a.turma_id = t.id 
            WHERE a.situacao IS NULL OR a.situacao = '' 
            ORDER BY a.nome ASC";
$alunos_ativos = $conexao->query($sql_ativos)->fetchAll(PDO::FETCH_ASSOC);

// 3. Busca Alunos Desligados (Aba Desligados) - Ordem Alfabética
$sql_desligados = "SELECT a.*, t.nome as nome_turma FROM tb_alunos a 
                LEFT JOIN tb_turmas t ON a.turma_id = t.id 
                WHERE a.situacao IS NOT NULL AND a.situacao != '' 
                ORDER BY a.nome ASC";
$alunos_desligados = $conexao->query($sql_desligados)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Lista de Alunos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .nav-tabs .nav-link { color: #495057; font-weight: 500; }
        .nav-tabs .nav-link.active { color: #001969; font-weight: bold; border-bottom: 3px solid #001969; }
        .bg-desligado { background-color: #f8d7da !important; color: #842029; }
        .table-hover tbody tr:hover { background-color: rgba(0,0,0,.05); }
        .badge-count { font-size: 0.75rem; vertical-align: middle; margin-left: 5px; }
        .info-count-bar { border-radius: 8px; font-weight: 500; margin-bottom: 15px; }

        .btn-hover-invisible {
            opacity: 0; /* Começa invisível */
            transition: opacity 0.3s ease; /* Aparece suavemente */
        }

        .btn-hover-invisible:hover {
            opacity: 1; /* Aparece ao passar o mouse */
        }

        @media print {
        /* Esconde tudo que não é a tabela e o título dinâmico */
            .no-print, .nav-tabs, .btn, .observacao{
                display: none !important;
            }

            /* Mostra o título dinâmico */
            .d-print-block {
                display: block !important;
            }

            /* Remove sombras e bordas cinzas do card para economizar tinta */
            .card {
                border: none !important;
            }
            
            .table {
                width: 100% !important;
                color: black !important;
            }
        }
    </style>
</head>
<body class="bg-light">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg bg-body-tertiary shadow-sm">
    <div class="container-fluid">
        <img src="../imagem/sol_renascer.png.png" width="75px" >
        <div class="d-flex">
            <!-- <a href="gerar_etiquetas.php?gerar_todos=sim" target="_blank" class="btn btn-primary me-2">
                🖨️ Gerar etiqueta de todos os alunos
            </a> -->
            <div class="dropdown">
                <button class="btn btn-secondary dropdown-toggle" style="margin-right: 10px;" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    Faltas trimestrais
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="../relatorios/gerar_faltas.php?trimestre=1">1º Trimestre</a></li>
                    <li><a class="dropdown-item" href="../relatorios/gerar_faltas.php?trimestre=2">2º Trimestre</a></li>
                    <li><a class="dropdown-item" href="../relatorios/gerar_faltas.php?trimestre=3">3º Trimestre</a></li>
                    <li><a class="dropdown-item" href="../relatorios/gerar_faltas.php?trimestre=4">4º Trimestre</a></li>
                </ul>
            </div>
            <div class="dropdown">
                <button class="btn btn-secondary dropdown-toggle" style="margin-right: 10px;" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    Movimentação trimestral
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="../relatorios/gerar_movimentacao.php?trimestre=1">1º Trimestre</a></li>
                    <li><a class="dropdown-item" href="../relatorios/gerar_movimentacao.php?trimestre=2">2º Trimestre</a></li>
                    <li><a class="dropdown-item" href="../relatorios/gerar_movimentacao.php?trimestre=3">3º Trimestre</a></li>
                    <li><a class="dropdown-item" href="../relatorios/gerar_movimentacao.php?trimestre=4">4º Trimestre</a></li>
                </ul>
            </div>
            <a href="../relatorios/gerar_excel_alunos.php" style="margin-right: 10px;" class="btn btn-success">
                <i class="bi bi-file-earmark-excel"></i> Exportar Lista Geral (Excel)
            </a>
            <a class="btn btn-secondary" style="margin-right: 10px;" href="cadastro_aluno.php"><i class="bi bi-person-plus-fill"></i> Cadastrar Crianças</a>
            <a class="btn btn-primary me-2" style="background-color: #00d7ff; border-color: #00d7ff;" href="index.php">&larr; Voltar</a>
            <a class="btn btn-secondary" href="../index.php"><i class="bi bi-house-door-fill"></i> Início</a>
        </div>
    </div>
</nav>

<div class="container mt-3 no-print">
    <div class="row bg-white p-3 rounded shadow-sm border">
        <div class="col-md-8">
            <label class="form-label fw-bold">Título da Lista para Impressão:</label>
            <input type="text" id="inputTitulo" class="form-control" placeholder="Ex: Porta Turma" oninput="atualizarTitulo()">
        </div>
    </div>
</div>

<!-- listas -->
<div class="container-fluid py-4">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white pt-3">
            <div id="areaTituloImpressao" class="d-none d-print-block text-center mb-4">
                <h2 id="tituloDinamico" style="text-transform: uppercase; font-weight: bold;">Porta Turma</h2>
            </div>
            <!-- Aba de navegação pelas turmas -->
            <ul class="nav nav-tabs card-header-tabs" id="alunoTabs" role="tablist">
                <!-- Aba de alunos ativos -->
                <li class="nav-item">
                    <a class="nav-link active" data-bs-toggle="tab" href="#geral">
                        ATIVOS
                    </a>
                </li>

                <!-- Aba que procura as turmas -->
                <?php foreach ($turmas as $t): ?>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#tab-<?= $t['id'] ?>"><?= htmlspecialchars($t['nome']) ?></a>
                </li>
                <?php endforeach; ?>

                <!-- Aba de alunos desligados -->
                <li class="nav-item">
                    <a class="nav-link text-danger fw-bold" data-bs-toggle="tab" href="#desligados">
                        DESLIGADOS
                    </a>
                </li>
            </ul>
        </div>

        <!-- Aba Alunos ativos -->
        <div class="tab-content" id="conteudoAbas">
            <div class="tab-pane fade show active p-3" id="geral">
                
                <!-- Alerta de quantitativo de alunos -->
                <div class="alert alert-info info-count-bar shadow-sm">
                    <i class="bi bi-people-fill"></i> Atualmente existem <strong><?= count($alunos_ativos) ?></strong> crianças matriculadas e ativas no sistema.
                </div>

                <!-- lista de crianças ativas -->
                <table class="table table-hover align-middle">
                    
                    <!-- Cabeçalho da lista -->
                    <thead class="table-light">
                        <tr>
                            <th width="50">Nº</th>
                            <th>Aluno</th>
                            <th class="text-center">Data de nascimento</th>
                            <th class="text-center">Data de Ingresso</th>
                            <th class="text-center">Turma</th>
                            <th class="text-center">Situação</th>
                        </tr>
                    </thead>

                    <!-- Corpo da lista -->
                    <tbody>
                        <?php $n = 1; foreach ($alunos_ativos as $aluno): ?>
                        <tr>
                            <td class="text-center"><?= $n++ ?></td>
                            <td><strong><?= htmlspecialchars($aluno['nome']) ?></strong></td>
                            <td class="text-center"><?= date('d/m/Y', strtotime($aluno['data_nasc'])) ?></td>
                            <td class="text-center"><?= date('d/m/Y', strtotime($aluno['data_ingresso'])) ?></td>
                            <td class="text-center" ><span class="badge bg-info text-dark"><?= htmlspecialchars($aluno['nome_turma']) ?></span></td>
                            <td class="text-center">
                                <button onclick="verFicha(<?= $aluno['id'] ?>)" class="btn btn-sm btn-dark btn-hover-invisible">
                                    <i class="bi bi-eye"></i> Ver Ficha
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Abas das turmas -->
            <?php foreach ($turmas as $t): ?>
            <div class="tab-pane fade p-3" id="tab-<?= $t['id'] ?>">
                
                <div class="row mb-3 bg-white p-3 border-start border-4 border-primary shadow-sm mx-0 rounded">
                    
                    <!-- Informações da turma -->
                    <div class="col-md-8">
                        <h5 class="text-primary mb-2 text-uppercase fw-bold"><?= htmlspecialchars($t['nome']) ?></h5>
                        <p class="mb-1"><strong>Professor(a):</strong> <?= simplificarNome($t['professor']) ?></p>
                        <p class="mb-0 text-muted"><strong>Monitoras:</strong> 
                            <?= simplificarNome($t['monitora1']) ?> | <?= simplificarNome($t['monitora2']) ?>
                        </p>
                    </div>
                    <div class="col-md-4 text-end d-flex flex-column justify-content-center">
                        <?php
                            $stmt_v = $conexao->prepare("SELECT COUNT(*) FROM tb_alunos WHERE turma_id = ? AND (situacao IS NULL OR situacao = '')");
                            $stmt_v->execute([$t['id']]);
                            $total_na_turma = $stmt_v->fetchColumn();
                            $vagas = $t['capacidade'] - $total_na_turma;
                        ?>
                        <h5 class="mb-0">
                            <span class="badge <?= ($vagas <= 0) ? 'bg-danger' : 'bg-success' ?> p-2 px-3">
                                Vagas: <?= ($vagas <= 0) ? 'LOTADA' : $vagas ?>
                            </span>
                        </h5>
                        <small class="text-muted mt-1">Alunos nesta lista: <strong><?= $total_na_turma ?></strong></small>
                    </div>
                </div>

                <!-- tabela das turmas -->
                <table class="table table-hover align-middle">
                    
                    <!-- Cabeçalho da tabela das turmas -->
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="50">Nº</th>
                            <th>Nome do Aluno</th>
                            <th class="text-center">Data de Nascimento</th>
                            <th class="text-center">Data de Ingresso</th>
                            <th>Observação</th>
                        </tr>
                    </thead>

                    <!-- corpo da tabela das turmas -->
                    <tbody>
                        <?php
                        $stmt_a = $conexao->prepare("SELECT * FROM tb_alunos WHERE turma_id = ? AND (situacao IS NULL OR situacao = '') ORDER BY nome ASC");
                        $stmt_a->execute([$t['id']]);
                        $count_t = 1;
                        while ($at = $stmt_a->fetch()): ?>
                        <tr>
                            <td class="text-center"><?= $count_t++ ?></td>
                            <td><strong><?= htmlspecialchars($at['nome']) ?></strong></td>
                            <td class="text-center"><?= date('d/m/Y', strtotime($at['data_nasc'])) ?></td>
                            <td class="text-center"><?= date('d/m/Y', strtotime($at['data_ingresso'])) ?></td>
                            <td><?= htmlspecialchars($at['observacao']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endforeach; ?>

            <!-- tabela de desligados -->
            <div class="tab-pane fade p-3" id="desligados">
                <div class="alert alert-danger info-count-bar shadow-sm">
                    <i class="bi bi-person-x-fill"></i> Existem <strong><?= count($alunos_desligados) ?></strong> crianças desligadas no histórico.
                </div>

                <table class="table align-middle table-hover">
                    
                    <!-- Cabeçalho crianças desligadas -->
                    <thead class="table-dark">
                        <tr>
                            <th width="50">Nº</th>
                            <th>Aluno</th>
                            <th class="text-center">Ex-Turma</th>
                            <th class="text-center">Data Saída</th>
                            <th class="text-center">Observações</th>
                        </tr>
                    </thead>

                    <!-- Corpo tabela desligados -->
                    <tbody>
                        <?php $nd = 1; foreach ($alunos_desligados as $ad): ?>
                        <tr class="bg-desligado">
                            <td><?= $nd++ ?></td>
                            <td><strong><?= htmlspecialchars($ad['nome']) ?></strong></td>
                            <td class="text-center"><?= htmlspecialchars($ad['nome_turma']) ?></td>
                            <td class="text-center"><?= date('d/m/Y', strtotime($ad['situacao'])) ?></td>
                            <td class="text-center">
                                <button onclick="verFicha(<?= $ad['id'] ?>)" class="btn btn-sm btn-dark btn-hover-invisible">
                                    <i class="bi bi-eye"></i> Ver Ficha
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

<div class="modal fade" id="modalFicha" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" id="conteudoFicha"></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function verFicha(id) {
    const modal = new bootstrap.Modal(document.getElementById('modalFicha'));
    fetch('detalhes_aluno.php?id=' + id)
        .then(res => res.text())
        .then(html => {
            document.getElementById('conteudoFicha').innerHTML = html;
            modal.show();
        });
}
function atualizarTitulo() {
    const valor = document.getElementById('inputTitulo').value;
    const display = document.getElementById('tituloDinamico');
    
    if(valor.trim() === "") {
        display.innerText = "QUADRO DE FUNCIONÁRIOS";
    } else {
        display.innerText = valor;
    }
}
</script>
</body>
</html>