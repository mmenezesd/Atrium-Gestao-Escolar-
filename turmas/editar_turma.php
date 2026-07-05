<?php
require_once '../webservice/conexao.php';
$conexao = $pdo ?? $conn ?? null;

// 1. Pega o ID da turma pela URL
$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: lista_turma.php");
    exit;
}

// 2. Busca os dados atuais da turma
$stmt = $conexao->prepare("SELECT * FROM tb_turmas WHERE id = ?");
$stmt->execute([$id]);
$turma = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$turma) {
    die("Turma não encontrada!");
}

// --- CONSULTA DE PROFESSORAS (Busca flexível pelo cargo) ---
$sql_prof = "SELECT id, nome FROM tb_funcionarios 
             WHERE (LOWER(cargo) LIKE 'professor%' OR LOWER(cargo) LIKE 'prof%') 
             AND ((situacao IS NULL OR situacao = '') OR id = :id_atual_p)
             ORDER BY nome ASC";
$stmt_p = $conexao->prepare($sql_prof);
$stmt_p->execute([':id_atual_p' => $turma['id_professor']]);
$professoras = $stmt_p->fetchAll(PDO::FETCH_ASSOC);

// --- CONSULTA DE MONITORAS (Busca flexível pelo cargo) ---
$sql_monit = "SELECT id, nome FROM tb_funcionarios 
              WHERE (LOWER(cargo) LIKE 'monitor%' OR LOWER(cargo) LIKE 'moni%') 
              AND ((situacao IS NULL OR situacao = '') OR id = :id_atual_m1 OR id = :id_atual_m2)
              ORDER BY nome ASC";
$stmt_m = $conexao->prepare($sql_monit);
$stmt_m->execute([
    ':id_atual_m1' => $turma['id_monitora1'],
    ':id_atual_m2' => $turma['id_monitora2']
]);
$monitoras = $stmt_m->fetchAll(PDO::FETCH_ASSOC);
?>

<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar Turma</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --primary-color: #001969; --accent-color: #00d7ff; --bg-light: #f4f7f6; }
        body { background-color: var(--bg-light); font-family: 'Segoe UI', sans-serif; }
        .main-container { max-width: 1100px; margin: 15px auto; }
        .header-section { background: var(--primary-color); color: white; border-radius: 10px 10px 0 0; padding: 10px; }
        .main-card { background: #ffffff; border: none; border-radius: 0 0 10px 10px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .section-title { color: var(--primary-color); font-weight: 700; border-left: 4px solid var(--accent-color); padding-left: 10px; margin-bottom: 15px; text-transform: uppercase; font-size: 0.9rem; }
        .form-label { font-weight: 600; display: flex; align-items: center; gap: 8px; }
    </style>
</head>
<body>

<div class="main-container">
    <div class="header-section text-center">
        <h2 class="h4 mb-0 fw-bold">EDITAR DADOS DA TURMA</h2>
    </div>

    <div class="main-card">
        <form method="POST" action="../webservice/save_turma.php?id=<?= $id ?>">
            
            <div class="section-title">1. Identificação da Sala</div>
            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label">Nome da Turma</label>
                    <input name="nome" class="form-control" required value="<?= htmlspecialchars($turma['nome']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">N° da Sala</label>
                    <input name="numero" class="form-control" value="<?= htmlspecialchars($turma['numero']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Capacidade</label>
                    <input name="capacidade" type="number" class="form-control" value="<?= $turma['capacidade'] ?>">
                </div>
            </div>

            <hr>

            <div class="section-title">2. Equipe Escolar</div>
            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label">Professora Regente</label>
                    <select name="id_professor" class="form-select" required>
                        <option value="">Selecione...</option>
                        <?php foreach($professoras as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= ($p['id'] == $turma['id_professor']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Quantidade de Monitoras</label>
                    <select id="qtdMonitoras" class="form-select" onchange="ajustarMonitoras()">
                        <option value="1" <?= empty($turma['id_monitora2']) ? 'selected' : '' ?>>1 Monitora</option>
                        <option value="2" <?= !empty($turma['id_monitora2']) ? 'selected' : '' ?>>2 Monitoras</option>
                    </select>
                </div>
            </div>

            <div class="row g-4 mt-1">
                <div class="col-md-6">
                    <label class="form-label">Monitora 1</label>
                    <select name="id_monitora1" class="form-select" required>
                        <option value="">Selecione...</option>
                        <?php foreach($monitoras as $m): ?>
                            <option value="<?= $m['id'] ?>" <?= ($m['id'] == $turma['id_monitora1']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6" id="campoMonitora2" style="<?= empty($turma['id_monitora2']) ? 'display: none;' : '' ?>">
                    <label class="form-label">Monitora 2</label>
                    <select name="id_monitora2" class="form-select">
                        <option value="">Selecione...</option>
                        <?php foreach($monitoras as $m): ?>
                            <option value="<?= $m['id'] ?>" <?= ($m['id'] == $turma['id_monitora2']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="text-center mt-4">
                <button type="submit" class="btn btn-success px-5">SALVAR ALTERAÇÕES</button>
                <a href="lista_turma.php" class="btn btn-secondary px-5">CANCELAR</a>
            </div>
        </form>
    </div>
</div>

<script>
    function ajustarMonitoras() {
        var q = document.getElementById("qtdMonitoras").value;
        document.getElementById("campoMonitora2").style.display = (q == "2") ? "block" : "none";
        if(q != "2") document.getElementsByName("id_monitora2")[0].value = "";
    }
</script>

</body>
</html>