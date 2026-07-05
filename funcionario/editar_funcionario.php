<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// CONEXÃO
require_once '../webservice/conexao.php';
$conexao = $pdo ?? $conn ?? null;

$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: lista_funcionario.php");
    exit;
}

// BUSCA DADOS DO FUNCIONÁRIO
try {
    $stmt = $conexao->prepare("SELECT * FROM tb_funcionarios WHERE id = ?");
    $stmt->execute([$id]);
    $f = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$f) { die("Funcionário não encontrado!"); }
} catch (PDOException $e) {
    die("Erro ao carregar dados: " . $e->getMessage());
}
?>

<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar Funcionário</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --primary-color: #001969; --accent-color: #00d7ff; --bg-light: #f0f2f5; }
        body { background-color: var(--bg-light); font-family: 'Segoe UI', sans-serif; padding-bottom: 50px; }
        .header-section { background: var(--primary-color); color: white; border-radius: 15px; padding: 25px; margin-bottom: -35px; position: relative; z-index: 2; box-shadow: 0 4px 20px rgba(0,0,0,0.15); }
        .main-card { background: #ffffff; border: none; border-radius: 15px; padding: 60px 45px 45px 45px; box-shadow: 0 10px 40px rgba(0,0,0,0.06); }
        .section-title { color: var(--primary-color); font-weight: 800; border-left: 6px solid var(--accent-color); padding-left: 15px; margin: 40px 0 20px 0; text-transform: uppercase; font-size: 0.9rem; letter-spacing: 1.2px; }
        .form-label { font-weight: 600; color: #495057; margin-top: 8px; display: flex; align-items: center; gap: 8px; font-size: 0.9rem; }
        .form-label i { color: #000000; font-size: 1rem; }
        .form-control, .form-select { border-radius: 8px; padding: 10px 12px; border: 1px solid #ced4da; }
        .btn-custom { padding: 10px 35px; font-weight: 600; border-radius: 8px; border: none; min-width: 150px; }
        hr { margin: 30px 0; opacity: 0.1; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg bg-body-tertiary mb-4">
    <div class="container-fluid">
        <img src="../imagem/sol_renascer.png.png" width="75px">
        <div class="collapse navbar-collapse justify-content-end">
            <ul class="navbar-nav">
                <a class="nav-link btn btn-primary text-white" style="background-color: #00d7ff; border:0; margin: 3px; width: 100px" href="lista_funcionario.php">&larr; Voltar</a>
                <a class="nav-link btn btn-secondary text-white" style="background-color: #808080; border:0; margin: 3px" href="../index.php">Início</a>
            </ul>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-xl-11">
            <div class="header-section text-center">
                <h1 class="h2 mb-0 fw-bold">EDITAR FUNCIONÁRIO</h1>
            </div>

            <div class="main-card">
                <form id="formEditar" method="POST" action="../webservice/save_funcionario.php">
                    <input type="hidden" name="id" value="<?= $f['id'] ?>">
                    
                    <div class="section-title">1. Identificação Profissional</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-person-fill"></i> Nome completo</label>
                            <input name="nome" class="form-control" value="<?= htmlspecialchars($f['nome']) ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label"><i class="bi bi-briefcase-fill"></i> Cargo</label>
                            <select name="cargo" id="cargo" class="form-select" onchange="preencherCBO()">
                                <option value="">Selecione...</option>
                                <?php
                                $cargos = [
                                    "agente_patrimonial" => "5174-10", 
                                    "assistente_administrativo" => "4110-10", 
                                    "auxiliar_cozinha" => "5135-05", 
                                    "coordenadora_pedagogica" => "2394-05", 
                                    "cozinheira" => "5132-05", 
                                    "diretora" => "1313-05", 
                                    "jovem_aprendiz" => "4110-10", 
                                    "monitora" => "3341-15", 
                                    "nutricionista" => "2237-10", 
                                    "porteiro" => "5174-10", 
                                    "professora" => "2311-10", 
                                    "secretario_escolar" => "2523-20", 
                                    "servicos_gerais" => "5143-20"
                                ];

                                foreach ($cargos as $val => $cbo):
                                  // Converte ambos para string e remove espaços para garantir a comparação
                                    $dbValue = trim((string)$f['cargo']);
                                    $selected = (strcasecmp($dbValue, $val) == 0) ? 'selected' : '';
                                    
                                  // Formata o nome para exibição (ex: assistente_administrativo -> Assistente Administrativo)
                                    $label = ucwords(str_replace('_', ' ', $val));
                                    
                                    echo "<option value='$val' data-cbo='$cbo' $selected>$label</option>";
                                endforeach;
                                ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">CBO</label>
                            <input type="text" name="cbo" id="cbo" class="form-control" value="<?= $f['cbo'] ?>" readonly>
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-chat-dots"></i> Observação</label>
                            <input name="observacao" class="form-control" value="<?= htmlspecialchars($f['observacao'] ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label"><i class="bi bi-gender-ambiguous"></i> Sexo</label>
                            <select name="sexo" class="form-select">
                                <option value="M" <?= $f['sexo'] == 'M' ? 'selected' : '' ?>>M</option>
                                <option value="F" <?= $f['sexo'] == 'F' ? 'selected' : '' ?>>F</option>
                                <option value="O" <?= $f['sexo'] == 'O' ? 'selected' : '' ?>>Outro</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Sindicalizado?</label>
                            <select name="sindicalizado" class="form-select">
                                <option value="sim" <?= $f['sindicalizado'] == 'sim' ? 'selected' : '' ?>>Sim</option>
                                <option value="nao" <?= $f['sindicalizado'] == 'nao' ? 'selected' : '' ?>>Não</option>
                            </select>
                        </div>
                    </div>

                    <hr>

                    <div class="section-title">2. Benefícios e Dependentes</div>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label"><i class="bi bi-house-heart"></i> Salário Família?</label>
                            <select name="recebe_familia" id="recebe_familia" class="form-select" onchange="toggleSalarioFamilia()">
                                <option value="nao" <?= $f['recebe_familia'] == 'nao' ? 'selected' : '' ?>>Não</option>
                                <option value="sim" <?= $f['recebe_familia'] == 'sim' ? 'selected' : '' ?>>Sim</option>
                            </select>
                        </div>
                        <div id="area-salario-familia" class="row g-3 col-md-9" style="display: <?= $f['recebe_familia'] == 'sim' ? 'flex' : 'none' ?>;">
                            <div class="col-md-2">
                                <label class="form-label">Qtd.</label>
                                <input type="number" name="qtd_familia" id="qtd_familia" class="form-control" value="<?= $f['qtd_familia'] ?>" min="0" oninput="calcularSalarioFamilia()">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Total R$</label>
                                <input type="text" name="total_familia" id="total_familia" class="form-control" readonly value="<?= $f['total_familia'] ?>">
                            </div>
                            <div class="col-md-7">
                                <label class="form-label">Nomes dos Dependentes</label>
                                <textarea name="nomes_familia" id="nomes_familia" class="form-control" rows="1"><?= htmlspecialchars($f['nomes_familia'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-shield-plus"></i> Dependentes Odonto?</label>
                            <select name="tem_dependente" id="tem_dependente" class="form-select" onchange="toggleDependentes()">
                                <option value="nao" <?= $f['tem_dependente'] == 'nao' ? 'selected' : '' ?>>Não</option>
                                <option value="sim" <?= $f['tem_dependente'] == 'sim' ? 'selected' : '' ?>>Sim</option>
                            </select>
                        </div>
                        <div id="area-dependentes" class="row g-3 col-md-8" style="display: <?= $f['tem_dependente'] == 'sim' ? 'flex' : 'none' ?>;">
                            <div class="col-md-2">
                                <label class="form-label">Qtd.</label>
                                <input type="number" name="qtd_odonto" id="qtd_odonto" class="form-control" value="<?= $f['qtd_odonto'] ?>" min="0" oninput="calcularOdonto()">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Valor R$</label>
                                <input type="text" name="total_odonto" id="total_odonto" class="form-control" readonly value="<?= $f['total_odonto'] ?>">
                            </div>
                            <div class="col-md-7">
                                <label class="form-label">Nome dos dependentes</label>
                                <textarea name="nomes_dependentes" id="nomes_dependentes" class="form-control" rows="1"><?= htmlspecialchars($f['nomes_dependentes'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="section-title">3. Documentos e Escolaridade</div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-mortarboard-fill"></i> Escolaridade</label>
                            <select name="escolaridade" class="form-select">
                                <?php
                                $niveis = ["ensino_fundamental", "ensino_medio", "ensino_superior", "especializacao"];
                                foreach ($niveis as $n):
                                    $sel = ($f['escolaridade'] == $n) ? 'selected' : '';
                                    echo "<option value='$n' $sel>".ucwords(str_replace('_',' ',$n))."</option>";
                                endforeach;
                                ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-calendar-check"></i> Data Admissão</label>
                            <input type="date" name="data_admissao" class="form-control" value="<?= $f['data_admissao'] ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-calendar-date"></i> Data Nascimento</label>
                            <input type="date" name="data_nasc" class="form-control" value="<?= $f['data_nasc'] ?>">
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-card-heading"></i> RG</label>
                            <input type="text" name="rg" id="rg" data-mask="9.999-999" class="form-control" value="<?= $f['rg'] ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Órgão Expedidor</label>
                            <input name="orgao_rg" class="form-control" value="<?= htmlspecialchars($f['orgao_rg'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Data emissão RG</label>
                            <input type="date" name="data_rg" class="form-control" value="<?= $f['data_rg'] ?>">
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-person-badge-fill"></i> CPF</label>
                            <input type="text" id="cpf" data-mask="999.999.999-99" name="cpf" class="form-control" oninput="atualizarCTPSDigital()" value="<?= $f['cpf'] ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-file-earmark-person"></i> Título de Eleitor</label>
                            <input type="text" name="titulo_eleitor" data-mask="9999 9999 9999" class="form-control" value="<?= $f['titulo_eleitor'] ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Zona</label>
                            <input name="zona_eleitoral" class="form-control" maxlength="4" value="<?= $f['zona_eleitoral'] ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Seção</label>
                            <input name="secao_eleitoral" class="form-control" maxlength="4" value="<?= $f['secao_eleitoral'] ?>">
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-journal-text"></i> Tipo de CTPS</label>
                            <select name="tipo_ctps" id="tipo_ctps" class="form-select" onchange="ajustarCTPS()">
                                <option value="digital" <?= $f['tipo_ctps'] == 'digital' ? 'selected' : '' ?>>Digital</option>
                                <option value="fisica" <?= $f['tipo_ctps'] == 'fisica' ? 'selected' : '' ?>>Física</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Número CTPS</label>
                            <input type="text" name="ctps_numero" id="ctps_numero" class="form-control" value="<?= $f['ctps_numero'] ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Série</label>
                            <input type="text" name="ctps_serie" id="ctps_serie" class="form-control" value="<?= $f['ctps_serie'] ?>" readonly>
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <label class="form-label">Data emissão CTPS</label>
                            <input type="date" name="data_ctps" class="form-control" value="<?= $f['data_ctps'] ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-hash"></i> Número PIS</label>
                            <input type="text" name="pis_numero" id="pis_numero" data-mask="999.99999.99-9" class="form-control" value="<?= $f['pis_numero'] ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Data emissão PIS</label>
                            <input type="date" name="data_pis" class="form-control" value="<?= $f['data_pis'] ?>">
                        </div>
                    </div>

                    <hr>

                    <div class="section-title">4. Filiação e Endereço</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-person-heart"></i> Nome da mãe</label>
                            <input name="nome_mae" class="form-control" value="<?= htmlspecialchars($f['nome_mae'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-person-fill"></i> Nome do pai</label>
                            <input name="nome_pai" class="form-control" value="<?= htmlspecialchars($f['nome_pai'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-people-fill"></i> Estado Civil</label>
                            <select name="estado_civil" id="estado_civil" class="form-select" onchange="toggleConjuge()">
                                <?php
                                $estados = ["solteiro", "casado", "divorciado", "viuvo", "uniao_estavel"];
                                foreach ($estados as $e):
                                    $sel = ($f['estado_civil'] == $e) ? 'selected' : '';
                                    echo "<option value='$e' $sel>".ucwords(str_replace('_',' ',$e))."</option>";
                                endforeach;
                                ?>
                            </select>
                        </div>
                        <div id="area-conjuge" class="col-md-8" style="display: <?= in_array($f['estado_civil'], ['casado', 'uniao_estavel']) ? 'block' : 'none' ?>;">
                            <label class="form-label">Nome do Cônjuge</label>
                            <input type="text" name="nome_conjuge" id="nome_conjuge" class="form-control" value="<?= htmlspecialchars($f['nome_conjuge'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-8">
                            <label class="form-label"><i class="bi bi-geo-alt-fill"></i> Endereço</label>
                            <input name="endereco" class="form-control" value="<?= htmlspecialchars($f['endereco'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-mailbox"></i> CEP</label>
                            <input name="cep" id="cep" data-mask="99.999-999" class="form-control" value="<?= $f['cep'] ?>">
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-whatsapp"></i> Telefone</label>
                            <input name="telefone" id="telefone" data-mask="(99) 99999-9999" class="form-control" value="<?= $f['telefone'] ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-envelope-at-fill"></i> Email</label>
                            <input type="email" name="email" class="form-control" value="<?= $f['email'] ?>">
                        </div>
                    </div>

                    <div class="text-center mt-5">
                        <button type="submit" class="btn btn-custom text-white" style="background-color: #006400; margin-right: 10px;">Salvar Alterações</button>
                        <a href="lista_funcionario.php" class="btn btn-custom text-white" style="background-color: #808080;">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/vanilla-masker/1.2.0/vanilla-masker.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/vanilla-masker/1.2.0/vanilla-masker.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // Funções de lógica de campos
    function preencherCBO() {
        const select = document.getElementById('cargo');
        const cbo = select.options[select.selectedIndex].getAttribute('data-cbo');
        document.getElementById('cbo').value = cbo || "";
    }

    function toggleSalarioFamilia() {
        const recebe = document.getElementById('recebe_familia').value;
        document.getElementById('area-salario-familia').style.display = (recebe === "sim") ? 'flex' : 'none';
    }

    function calcularSalarioFamilia() {
        const qtd = document.getElementById('qtd_familia').value;
        document.getElementById('total_familia').value = (qtd * 65.00).toFixed(2);
    }

    function toggleDependentes() {
        const tem = document.getElementById('tem_dependente').value;
        document.getElementById('area-dependentes').style.display = (tem === "sim") ? 'flex' : 'none';
    }

    function calcularOdonto() {
        const qtd = document.getElementById('qtd_odonto').value;
        document.getElementById('total_odonto').value = (qtd * 12.43).toFixed(2);
    }

    function ajustarCTPS() {
        const tipo = document.getElementById('tipo_ctps').value;
        const numInput = document.getElementById('ctps_numero');
        const serieInput = document.getElementById('ctps_serie');
        const campoCPF = document.getElementById('cpf');

        if (tipo === "digital") {
            numInput.value = campoCPF.value.replace(/\D/g, '');
            numInput.readOnly = true;
            serieInput.value = "DIGIT"; 
            serieInput.readOnly = true;
        } else {
            numInput.readOnly = false;
            serieInput.readOnly = false;
        }
    }

    function atualizarCTPSDigital() {
        if (document.getElementById('tipo_ctps').value === "digital") {
            document.getElementById('ctps_numero').value = document.getElementById('cpf').value.replace(/\D/g, '');
        }
    }

    function toggleConjuge() {
        const ec = document.getElementById('estado_civil').value;
        document.getElementById('area-conjuge').style.display = (ec === "casado" || ec === "uniao_estavel") ? 'block' : 'none';
    }

    // Execução ao carregar a página
    window.onload = function() {
        // Aplica Máscaras
        document.querySelectorAll('input[data-mask]').forEach(input => {
            VMasker(input).maskPattern(input.getAttribute('data-mask'));
        });

        // Lógica do Alerta SweetAlert
        const urlParams = new URLSearchParams(window.location.search);
        
        if (urlParams.get('status') === 'success') {
            Swal.fire({
                title: 'Atualizado!',
                text: 'Dados do funcionário salvos com sucesso.',
                icon: 'success',
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                // Limpa o ?status=success da URL mas MANTÉM o ?id=...
                const url = new URL(window.location);
                url.searchParams.delete('status');
                window.history.replaceState({}, document.title, url);
            });
        }
    }; // Fechamento correto do window.onload
</script>

</body>
</html>