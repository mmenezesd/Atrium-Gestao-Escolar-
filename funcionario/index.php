<!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<title>Menu Funcionários</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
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
                    <a class="nav-link; btn btn-primary" style="background-color: #808080; border-color: #808080;margin: 3px; width: 90px" href="../index.php" role="button"><i class="bi bi-house-door-fill"></i> Início</a>
                    <a class="nav-link; btn btn-primary" style="background-color: #808080; border-color: #808080;margin: 3px; width: 110px" href="../alunos/" role="button"><i class="bi bi-people-fill"></i> Alunos</a>
                    <a class="nav-link; btn btn-primary" style="background-color: #808080; border-color: #808080;margin: 3px; width: 110px" href="../turmas/" role="button"><i class="bi bi-collection-fill"></i> Turmas</a>
                </ul>
            </div>
        </div>
    </nav>

    <!-- titulo da página -->
    <div class="container py-2">
        <center>
        <div class="card" style="background-color: #001969; color: #ffffff">
        <h1>Funcionários</h1>
        </div>
        </center>
    </div>

    <!-- Cadastro de funcionarios -->
    <div class="container">
        <div class="row g-2 justify-content-center">
            <div class="col-md-4">
                <div class="card shadow border-0 h-100">
                    <img src="../imagem/cadastro_funcionario.jpeg" 
                        style="width: 250px; height: 275px" 
                        class="mx-auto d-block mt-3" alt="Equipe gestora do CEPI Corujinha do Cerrado">
                    
                    <div class="card-body text-center">
                        <h5 class="card-title">Cadastro de Funcionário</h5>
                        <p class="card-text text-muted">Clique abaixo para cadastrar um novo funcionário.</p>
                        <a href="cadastro_funcionario.php" class="btn btn-primary" style="background-color: #e60000; border-color: #e60000">Vamos</a>
                    </div>
                </div>
            </div>

            <!-- lista de Funcionários -->
            <div class="col-md-4">
                <div class="card shadow border-0 h-100">
                    <img src="../imagem/lista_funcionario.jpeg" 
                        style="width: 250px; height: 275px; object-fit: contain;" 
                        class="mx-auto d-block mt-3" alt="Funcionários do CEPI Corujinha do Cerrado">
                    
                    <div class="card-body text-center">
                        <h5 class="card-title">Lista de Funcionários</h5>
                        <p class="card-text text-muted">Clique abaixo para visualizar as listas de funcionários.</p>
                        <a href="lista_funcionario.php" class="btn btn-danger" style="background-color: #e60000; border-color: #e60000">Vamos</a>
                    </div>
                </div>
            </div>




</body>
</html>
