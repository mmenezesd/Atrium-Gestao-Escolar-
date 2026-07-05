<?php
// Chama a conexão centralizada
require_once('../webservice/conexao.php'); 

// 1. Busca PROFESSORAS ATIVAS
$sql_prof = "SELECT id, nome FROM tb_funcionarios 
             WHERE (situacao IS NULL OR situacao = '') 
             AND cargo = 'professora' 
             ORDER BY nome ASC";
$professoras = $pdo->query($sql_prof)->fetchAll();

// 2. Busca MONITORAS ATIVAS
$sql_monit = "SELECT id, nome FROM tb_funcionarios 
              WHERE (situacao IS NULL OR situacao = '') 
              AND cargo = 'monitora' 
              ORDER BY nome ASC";
$monitoras = $pdo->query($sql_monit)->fetchAll();
?>

<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cadastro de Turma</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        :root {
            --primary-color: #001969;
            --accent-color: #00d7ff;
            --bg-light: #f4f7f6;
        }

        body { 
            background-color: var(--bg-light); 
            font-family: 'Segoe UI', sans-serif;
            overflow-x: hidden;
        }

        /* Navbar compacta */
        .navbar {
            background: #fff !important;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 5px 15px;
        }

        /* Card ocupando bem o espaço sem exagero */
        .main-container {
            max-width: 1100px;
            margin: 15px auto;
        }

        .header-section {
            background: var(--primary-color);
            color: white;
            border-radius: 10px 10px 0 0;
            padding: 10px;
        }

        .main-card {
            background: #ffffff;
            border: none;
            border-radius: 0 0 10px 10px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .section-title {
            color: var(--primary-color);
            font-weight: 700;
            border-left: 4px solid var(--accent-color);
            padding-left: 10px;
            margin-bottom: 15px;
            text-transform: uppercase;
            font-size: 0.9rem;
        }

        .form-label {
            font-weight: 600;
            font-size: 1rem; /* Fonte aumentada */
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-control, .form-select {
            font-size: 1rem;
            padding: 8px 12px;
            border-radius: 8px;
        }

        .btn-custom {
            font-weight: bold;
            padding: 10px 40px;
            font-size: 1.1rem;
        }

        hr { margin: 20px 0; opacity: 0.1; }
    </style>
</head>
<body>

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
        <a class="nav-link; btn btn-primary" style="background-color: #808080; border-color: #808080;margin: 3px; width: 160px" href="lista_turma.php" role="button"><i class="bi bi-collection-fill"></i> Lista de Turmas</a>
        <a class="nav-link; btn btn-primary" style="background-color: #00d7ff; border-color: #00d7ff;margin: 3px; width: 100px" href="index.php" role="button">&larr; Voltar</a>
        <a class="nav-link; btn btn-primary" style="background-color: #808080; border-color: #808080; margin: 3px; width: 90px" href="../index.php" role="button"><i class="bi bi-house-door-fill"></i> Início</a>
      </ul>
    </div>
  </div>
</nav>

<div class="main-container">
    <div class="header-section text-center">
        <h2 class="h4 mb-0 fw-bold">CADASTRO DE TURMAS</h2>
    </div>

    <div class="main-card">
        <form method="POST" action="../webservice/save_turma.php?module=turmas">
            
            <div class="section-title">1. Identificação da Sala</div>
            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label"><i class="bi bi-pencil-square"></i> Nome da Turma</label>
                    <input name="nome" class="form-control" required placeholder="Ex: Berçário IA">
                </div>
                <div class="col-md-3">
                    <label class="form-label"><i class="bi bi-door-closed"></i> N° da Sala</label>
                    <input name="numero" class="form-control" oninput="apenasNumeros(this)" maxlength="2" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label"><i class="bi bi-people-fill"></i> Capacidade</label>
                    <input name="capacidade" oninput="apenasNumeros(this)" maxlength="2" class="form-control">
                </div>
            </div>

            <hr>

            <div class="section-title">2. Equipe Escolar</div>
            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label"><i class="bi bi-person-workspace"></i> Professora Regente</label>
                    <select name="id_professor" class="form-select" required>
                        <option value="">Selecione...</option>
                        <?php foreach($professoras as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label"><i class="bi bi-plus-circle"></i> Quantidade de Monitoras na sala</label>
                    <select id="qtdMonitoras" class="form-select" onchange="ajustarMonitoras()">
                        <option value="1">Trabalhar com 1 Monitora</option>
                        <option value="2">Trabalhar com 2 Monitoras</option>
                    </select>
                </div>
            </div>

            <div class="row g-4 mt-1">
                <div class="col-md-6">
                    <label class="form-label"><i class="bi bi-person-fill-check"></i> Monitora 1</label>
                    <select name="id_monitora1" class="form-select" required>
                        <option value="">Selecione...</option>
                        <?php foreach($monitoras as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6" id="campoMonitora2" style="display: none;">
                    <label class="form-label"><i class="bi bi-person-fill-add"></i> Monitora 2</label>
                    <select name="id_monitora2" class="form-select">
                        <option value="">Selecione...</option>
                        <?php foreach($monitoras as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="col-12">
                <center>
                <br>
                <button type="submit" class="btn btn-primary" style="background-color: #006400; border: 0px">Salvar</button>
                <a href="index.php" class="btn btn-primary" aria-label="Voltar" style="background-color: #00d7ff; border-color: #00d7ff">&larr; Voltar</a>
                </center>
            </div>
        </form>
    </div>
</div>

<script>
    function apenasNumeros(input) {
        input.value = input.value.replace(/\D/g, '');
    }

    function ajustarMonitoras() {
        var quantidade = document.getElementById("qtdMonitoras").value;
        var campo2 = document.getElementById("campoMonitora2");  
        campo2.style.display = (quantidade == "2") ? "block" : "none";
        if (quantidade != "2") document.getElementsByName("id_monitora2")[0].value = "";
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php if (isset($_GET['sucesso']) && $_GET['sucesso'] == 1): ?>
<script>
    Swal.fire({
        icon: 'success',
        title: 'Concluído!',
        text: 'Turma cadastrada com sucesso.',
        showConfirmButton: false,
        timer: 2000
    }).then(() => {
        window.history.replaceState({}, document.title, window.location.pathname);
    });
</script>
<?php endif; ?>

</body>
</html>