<?php
// 1. Incluir o arquivo de conexão
require_once '../webservice/conexao.php';

try {
    // Busca as turmas reais para o select
    $sql_turmas = "SELECT id, nome FROM tb_turmas ORDER BY nome ASC";
    $turmas = $pdo->query($sql_turmas)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Erro ao carregar turmas: " . $e->getMessage();
    $turmas = [];
}
?>

<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cadastro de Aluno</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        :root {
            --primary-color: #001969;
            --accent-color: #00d7ff;
            --bg-light: #f0f2f5;
        }

        body { 
            background-color: var(--bg-light); 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-bottom: 50px;
        }

        .navbar {
            margin-bottom: 40px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .header-section {
            background: var(--primary-color);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: -35px;
            position: relative;
            z-index: 2;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }

        .main-card {
            background: #ffffff;
            border: none;
            border-radius: 15px;
            padding: 60px 45px 45px 45px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.06);
        }

        .section-title {
            color: var(--primary-color);
            font-weight: 800;
            border-left: 6px solid var(--accent-color);
            padding-left: 15px;
            margin: 40px 0 25px 0;
            text-transform: uppercase;
            font-size: 0.95rem;
            letter-spacing: 1.2px;
        }

        .section-title:first-of-type { margin-top: 10px; }

        .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1rem;
        }

        /* Ícones em PRETO */
        .form-label i {
            color: #000000; 
            font-size: 1.1rem;
        }

        .form-control, .form-select {
            border-radius: 10px;
            padding: 12px 18px;
            border: 1px solid #ced4da;
            font-size: 1rem;
            transition: all 0.2s ease-in-out;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.25rem rgba(0, 215, 255, 0.12);
        }

        hr { margin: 40px 0; opacity: 0.15; border-top: 2px solid #000; }

        .btn-custom {
            padding: 10px 35px;
            font-weight: 600;
            font-size: 1rem;
            border-radius: 8px;
            transition: all 0.2s;
            border: none;
            min-width: 150px;
        }

        .btn-custom:hover {
            transform: translateY(-1px);
            filter: brightness(1.1);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg bg-body-tertiary">
    <div class="container-fluid">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <img src="../imagem/sol_renascer.png.png" width="80px">
        </div>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <a class="nav-link btn btn-primary text-white" style="background-color: #808080; border-color: #808080; margin: 3px; width: 165px" href="lista_turma.php" role="button"><i class="bi bi-people-fill"></i> Lista de Crianças</a>
                <a class="nav-link btn btn-primary text-white" style="background-color: #00d7ff; border-color: #00d7ff; margin: 3px; width: 100px" href="index.php" role="button">&larr; Voltar</a>
                <a class="nav-link btn btn-primary text-white" style="background-color: #808080; border-color: #808080; margin: 3px; width:80px" href="../index.php" role="button"><i class="bi bi-house-door-fill"></i> Início</a>
            </ul>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-xl-11">
            
            <div class="header-section text-center">
                <h1 class="h2 mb-0 fw-bold">CADASTRO DE ALUNOS</h1>
            </div>

            <div class="main-card">
                <form method="post" action="../webservice/save_aluno.php?module=alunos" novalidate>
                    
                    <div class="section-title">1. Identificação do Aluno</div>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-person-fill"></i> Nome Completo da Criança</label>
                            <input name="nome" class="form-control" required placeholder="Digite o nome completo">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label"><i class="bi bi-gender-ambiguous"></i> Sexo</label>
                            <select name="sexo" class="form-select">
                                <option value="">Selecione...</option>
                                <option value="M">Masculino</option>
                                <option value="F">Feminino</option>
                                <option value="O">Outro</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label"><i class="bi bi-calendar-event"></i> Nascimento</label>
                            <input type="date" name="data_nasc" class="form-control">
                        </div>
                    </div>

                    <div class="row g-4 mt-2">
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-door-open-fill"></i> Turma</label>
                            <select name="turma_id" class="form-select" required>
                                <option value="">Selecione a turma...</option>
                                <?php foreach ($turmas as $turma): ?>
                                    <option value="<?= $turma['id'] ?>"><?= htmlspecialchars($turma['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-calendar-check-fill"></i> Data de Ingresso</label>
                            <input type="date" name="data_ingresso" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-card-heading"></i> CPF da Criança</label>
                            <input type="text" data-mask="999.999.999-99" name="cpf_crianca" class="form-control" oninput="apenasNumeros(this)" placeholder="000.000.000-00">
                        </div>
                    </div>

                    <hr>

                    <div class="section-title">2. Contato e Responsável</div>
                    <div class="row g-4">
                        <div class="col-md-7">
                            <label class="form-label"><i class="bi bi-person-check-fill"></i> Nome do Responsável</label>
                            <input name="nome_responsavel" class="form-control" required placeholder="Nome completo do responsável">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label"><i class="bi bi-file-earmark-person"></i> CPF do Responsável</label>
                            <input type="text" data-mask="999.999.999-99" name="cpf_responsavel" class="form-control" placeholder="000.000.000-00">
                        </div>
                    </div>

                    <div class="row g-4 mt-2">
                        <div class="col-md-5">
                            <label class="form-label"><i class="bi bi-whatsapp"></i> Telefone de Contato</label>
                            <input name="telefone" class="form-control" data-mask="(99) 99999-9999" oninput="apenasNumeros(this)" required placeholder="(00) 00000-0000">
                        </div>
                        <div class="col-md-7">
                            <label class="form-label"><i class="bi bi-sticky-fill"></i> Observações Importantes</label>
                            <input name="observacao" class="form-control" placeholder="Alergias, remédios ou avisos gerais">
                        </div>
                    </div>

                    <hr>

                    <div class="section-title">3. Localização</div>
                    <div class="row g-4">
                        <div class="col-md-9">
                            <label class="form-label"><i class="bi bi-geo-alt-fill"></i> Endereço Residencial</label>
                            <input name="endereco" class="form-control" required placeholder="Rua, número e bairro">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label"><i class="bi bi-mailbox"></i> CEP</label>
                            <input name="cep" class="form-control" data-mask="99.999-999" oninput="apenasNumeros(this)" required placeholder="00.000-000">
                        </div>
                    </div>

                    <div class="text-center mt-5">
                        <button type="submit" class="btn btn-custom text-white" style="background-color: #006400; margin-right: 10px;">Salvar Cadastro</button>
                        <a href="index.php" class="btn btn-custom text-white" style="background-color: #00d7ff;">&larr; Voltar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/vanilla-masker/1.2.0/vanilla-masker.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    function apenasNumeros(input) {
        input.value = input.value.replace(/\D/g, '');
    }

// Gerencia as Máscaras
    window.onload = function() {
        document.querySelectorAll('input[data-mask]').forEach(function(input) {
            var mask = input.getAttribute('data-mask');
            VMasker(input).maskPattern(mask);
        });
    };

    // Alerta SweetAlert2
        document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        
        if (urlParams.get('status') === 'success') {
            Swal.fire({
                title: 'Sucesso!',
                text: 'Criança cadastrada com sucesso.',
                icon: 'success',
                timer: 2000, // O alerta sumirá em 2 segundos
                showConfirmButton: false,
            }).then(() => {
                window.history.replaceState({}, document.title, window.location.pathname);
            });
        } else if (urlParams.has('error')) {
            Swal.fire({
                title: 'Erro!',
                text: 'Houve um erro no banco de dados.',
                icon: 'error',
                timer: 3000,
                showConfirmButton: false
            });
        }
    });
</script>

</body>
</html>