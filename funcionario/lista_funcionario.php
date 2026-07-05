<?php
require_once '../webservice/conexao.php';
$conexao = isset($pdo) ? $pdo : (isset($conn) ? $conn : null);

// 1. Busca Funcionários ATIVOS
$sql_ativos = "SELECT * FROM tb_funcionarios 
        WHERE situacao IS NULL OR situacao = '' 
        ORDER BY nome ASC";
$ativos = $conexao->query($sql_ativos)->fetchAll(PDO::FETCH_ASSOC);

// 2. Busca Funcionários DESLIGADOS
$sql_desligados = "SELECT * FROM tb_funcionarios 
                WHERE situacao IS NOT NULL AND situacao != '' 
                ORDER BY nome ASC";
$desligados = $conexao->query($sql_desligados)->fetchAll(PDO::FETCH_ASSOC);

// Função Tradutora de Cargos (Ajustada para evitar retorno vazio)
function traduzirCargo($cargoCodigo) {
    if (empty($cargoCodigo)) return "Não Informado";
    
    $cargos = [
        'agente_patrimonial'        => 'Agente Patrimonial',
        'assistente_administrativo' => 'Assistente Administrativo',
        'auxiliar_cozinha'          => 'Auxiliar de Cozinha',
        'coordenadora_pedagogica'   => 'Coordenadora Pedagógica',
        'cozinheira'                => 'Cozinheira',
        'diretora'                  => 'Diretora',
        'jovem_aprendiz'            => 'Jovem Aprendiz',
        'monitora'                  => 'Monitora',
        'nutricionista'             => 'Nutricionista',
        'porteiro'                  => 'Porteiro',
        'professora'                => 'Professora', 
        'secretario'                => 'Secretário(a)',
        'servicos_gerais'           => 'Serviços Gerais'
    ];

    // Tenta encontrar a tradução, se não achar, limpa o underline e exibe o que está no banco
    return $cargos[$cargoCodigo] ?? ucwords(str_replace('_', ' ', $cargoCodigo));
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Lista de funcionários</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .nav-tabs .nav-link { color: #495057; font-weight: 500; }
        .nav-tabs .nav-link.active { color: #001969; font-weight: bold; border-bottom: 3px solid #001969; }
        .btn-hover-invisible { opacity: 0; transition: opacity 0.3s ease; }
        .btn-hover-invisible:hover { opacity: 1; }
        tr:hover .btn-hover-invisible { opacity: 1; }
    
        @media print {
        /* Esconde tudo que não é a tabela e o título dinâmico */
            .no-print, .nav-tabs, .btn, .observacao{
                display: none !important;
            }

            /* Mostra o título dinâmico */
            .d-print-block {
                display: block !important;
            }

            .table {
                width: 100% !important;
                color: black !important;
            }
        }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg bg-body-tertiary shadow-sm">
    <div class="container-fluid">
        <img src="../imagem/sol_renascer.png.png" width="75px" >
        <div class="d-flex">
            <div class="dropdown">
                <button class="btn btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    Movimentacao Trimestral
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="../relatorios/gerar_movimentacao_rh.php?trimestre=1">1º Trimestre</a></li>
                    <li><a class="dropdown-item" href="../relatorios/gerar_movimentacao_rh.php?trimestre=2">2º Trimestre</a></li>
                    <li><a class="dropdown-item" href="../relatorios/gerar_movimentacao_rh.php?trimestre=3">3º Trimestre</a></li>
                    <li><a class="dropdown-item" href="../relatorios/gerar_movimentacao_rh.php?trimestre=4">4º Trimestre</a></li>
                </ul>
                <a class="btn btn-primary" style="background-color: #808080; border-color: #808080;" href="../relatorios/gerar_ativos_rh.php" role="button">Funcionários Ativos RIE/REO</a>
                <a href="../relatorios/gerar_excel.php" class="btn btn-success">
                    <i class="bi bi-file-earmark-excel"></i> Exportar Lista Geral (Excel)
                </a>
                <a class="btn btn-primary" style="background-color: #808080; border-color: #808080;" href="cadastro_funcionario.php" role="button"><i class="bi bi-person-plus-fill"></i> Cadastrar Funcionário</a>
                <a class="btn btn-primary" style="background-color: #00d7ff; border-color: #00d7ff;" href="index.php">&larr; Voltar</a>
                <a class="btn btn-primary" style="background-color: #808080; border-color: #808080;" href="../index.php" role="button"><i class="bi bi-house-door-fill"></i> Início</a>
            </div>
        </div>
    </div>
</nav>

<div class="container mt-3 no-print">
    <div class="row bg-white p-3 rounded shadow-sm border">
        <div class="col-md-8">
            <label class="form-label fw-bold">Título da Lista para Impressão:</label>
            <input type="text" id="inputTitulo" class="form-control" placeholder="Ex: Quadro de funcionários" oninput="atualizarTitulo()">
        </div>
    </div>
</div>



<div class="container py-4" style="max-width: 2400px;">
    <div class="card shadow-sm border-0">
        
        <div id="areaTituloImpressao" class="d-none d-print-block text-center mb-4">
            <br>
            <h2 id="tituloDinamico" style="text-transform: uppercase; font-weight: bold;">QUADRO DE FUNCIONÁRIOS</h2>
        </div>

        <div class="card-header bg-white pt-3">
            <ul class="nav nav-tabs card-header-tabs" id="funcTabs">
                <li class="nav-item">
                    <a class="nav-link active" data-bs-toggle="tab" href="#ativos">ATIVOS</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-danger fw-bold" data-bs-toggle="tab" href="#desligados">DESLIGADOS</a>
                </li>
            </ul>
        </div>

        <div class="tab-content">
            <div class="tab-pane fade show active p-4" id="ativos">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr >
                            <th class="text-center" width="50">Nº</th>
                            <th>Nome do Funcionário</th>
                            <th class="text-center">Cargo</th>
                            <th class="text-center">Data de Nascimento</th>
                            <th class="text-center observacao">Observações</th>
                            <th class="text-center" style="width: 200px">Situação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $countAtivo = 1; 
                        foreach ($ativos as $f): 
                        ?>
                        <tr>
                            <td class="text-center"><span class="text-muted fw-bold"><?= $countAtivo++ ?></span></td>
                            <td><strong><?= htmlspecialchars($f['nome']) ?></strong></td>
                            <td class="text-center"><?= traduzirCargo($f['cargo']) ?></td>
                            <td class="text-center"><?= htmlspecialchars(date('d/m/Y', strtotime($f['data_nasc']))) ?></td>
                            <td class="text-center observacao"><?= htmlspecialchars($f['observacao']) ?></td>
                            <td class="text-center" style="width: 200px;">
                                <button onclick="verFichaFuncionario(<?= $f['id'] ?>)" class="btn btn-sm btn-dark btn-hover-invisible">
                                    <i class="bi bi-eye"></i> Ver Ficha
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="tab-pane fade p-4" id="desligados">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="50">Nº</th>
                            <th>Nome do Funcionário</th>
                            <th class="text-center">Cargo</th>
                            <th class="text-center">Data de Saída</th>
                            <th class="text-center">Observações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $countDesligado = 1; 
                        foreach ($desligados as $d): 
                        ?>
                        <tr>
                            <td class="text-center"><span class="text-muted fw-bold"><?= $countDesligado++ ?></span></td>
                            <td><strong><?= htmlspecialchars($d['nome'] ?: 'NOME VAZIO NO BANCO') ?></strong></td>
                            <td class="text-center"><?= traduzirCargo($d['cargo']) ?></td>
                            <td class="text-center"><?= date('d/m/Y', strtotime($d['situacao'])) ?></td>
                            <td class="text-center">
                                <button onclick="verFichaFuncionario(<?= $d['id'] ?>)" class="btn btn-sm btn-dark btn-hover-invisible">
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

<div class="modal fade" id="modalFichaFunc" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content" id="conteudoFichaFunc">
            </div>
    </div>
</div>

<script>
function verFichaFuncionario(id) {
    const modalElement = document.getElementById('modalFichaFunc');
    const modal = new bootstrap.Modal(modalElement);
    
    fetch('detalhes_funcionario.php?id=' + id)
        .then(response => response.text())
        .then(html => {
            document.getElementById('conteudoFichaFunc').innerHTML = html;
            modal.show();
        })
        .catch(err => alert("Erro ao carregar ficha."));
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>