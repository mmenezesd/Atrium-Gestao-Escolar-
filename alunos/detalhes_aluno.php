<?php
include '../webservice/conexao.php';
$conexao = isset($pdo) ? $pdo : (isset($conn) ? $conn : null);

$id = isset($_GET['id']) ? $_GET['id'] : 0;

$stmt = $conexao->prepare("SELECT a.*, t.nome as nome_turma FROM tb_alunos a LEFT JOIN tb_turmas t ON a.turma_id = t.id WHERE a.id = ?");
$stmt->execute([$id]); 
$aluno = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$aluno) {
    echo "<div class='alert alert-danger m-3'>Aluno não encontrado ou ID inválido.</div>";
    exit;
}

// Funções de formatação
function formatarCPF($cpf) {
    $cpf = preg_replace("/[^0-9]/", "", $cpf);
    if (strlen($cpf) != 11) return $cpf;
    return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
}

function formatarCEP($cep) {
    $cep = preg_replace("/[^0-9]/", "", $cep);
    if (strlen($cep) != 8) return $cep;
    return substr($cep, 0, 5) . '-' . substr($cep, 5, 3);
}

function formatarTelefone($tel) {
    $tel = preg_replace("/[^0-9]/", "", $tel);
    $tam = strlen($tel);
    if ($tam == 11) { // Celular: (00) 00000-0000
        return "(" . substr($tel, 0, 2) . ") " . substr($tel, 2, 5) . "-" . substr($tel, 7);
    } elseif ($tam == 10) { // Fixo: (00) 0000-0000
        return "(" . substr($tel, 0, 2) . ") " . substr($tel, 2, 4) . "-" . substr($tel, 6);
    }
    return $tel; // Retorna sem máscara se for um número estranho
}

$isDesligado = !empty($aluno['situacao']);
?>

<div class="modal-header <?= $isDesligado ? 'bg-danger' : 'bg-primary'; ?> text-white">
    <h5 class="modal-title"><i class="bi bi-person-badge me-2"></i> Ficha Individual: <?= htmlspecialchars($aluno['nome']) ?></h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body bg-light">
    <div class="container-fluid">
        
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card border-0 shadow-sm p-3 d-flex flex-row justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small d-block">Turma Atual</span>
                        <strong><?= htmlspecialchars($aluno['nome_turma'] ?: 'Não Enturmado') ?></strong>
                    </div>
                    <div class="text-end">
                        <?php if ($isDesligado): ?>
                            <span class="badge bg-danger p-2">SAÍDA EM: <?= date('d/m/Y', strtotime($aluno['situacao'])); ?></span>
                        <?php else: ?>
                            <span class="badge bg-success p-2">ALUNO ATIVO</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <h6 class="border-bottom pb-2 mb-3 text-primary"><i class="bi bi-person-bounding-box me-2"></i>Dados da Criança</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="small text-muted d-block">Sexo</label>
                <div class="fw-bold"><?= $aluno['sexo'] ?: '---' ?></div>
            </div>
            <div class="col-md-3">
                <label class="small text-muted d-block">CPF Criança</label>
                <div class="fw-bold"><?= $aluno['cpf_crianca'] ? formatarCPF($aluno['cpf_crianca']) : '---' ?></div>
            </div>
            <div class="col-md-3">
                <label class="small text-muted d-block">Nascimento</label>
                <div class="fw-bold"><?= $aluno['data_nasc'] ? date('d/m/Y', strtotime($aluno['data_nasc'])) : '---' ?></div>
            </div>
            <div class="col-md-3">
                <label class="small text-muted d-block">Data de Ingresso</label>
                <div class="fw-bold"><?= $aluno['data_ingresso'] ? date('d/m/Y', strtotime($aluno['data_ingresso'])) : '---' ?></div>
            </div>
        </div>

        <h6 class="border-bottom pb-2 mb-3 text-primary"><i class="bi bi-people me-2"></i>Responsável e Contato</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="small text-muted d-block">Nome do Responsável</label>
                <div class="fw-bold"><?= htmlspecialchars($aluno['nome_responsavel'] ?: '---') ?></div>
            </div>
            <div class="col-md-3">
                <label class="small text-muted d-block">CPF Responsável</label>
                <div class="fw-bold"><?= $aluno['cpf_responsavel'] ? formatarCPF($aluno['cpf_responsavel']) : '---' ?></div>
            </div>
            <div class="col-md-3">
                <label class="small text-muted d-block">Telefone</label>
                <div class="fw-bold text-success"><?= $aluno['telefone'] ? formatarTelefone($aluno['telefone']) : '---' ?></div>
            </div>
            <div class="col-md-9">
                <label class="small text-muted d-block">Endereço</label>
                <div class="fw-bold small"><?= htmlspecialchars($aluno['endereco'] ?: '---') ?></div>
            </div>
            <div class="col-md-3">
                <label class="small text-muted d-block">CEP</label>
                <div class="fw-bold"><?= $aluno['cep'] ? formatarCEP($aluno['cep']) : '---' ?></div>
            </div>
        </div>

        <h6 class="border-bottom pb-2 mb-3 text-primary"><i class="bi bi-chat-left-text me-2"></i>Observações</h6>
        <div class="row mb-4">
            <div class="col-12">
                <div class="p-3 bg-white border rounded shadow-sm" style="min-height: 60px; font-size: 0.9rem;">
                    <?= nl2br(htmlspecialchars($aluno['observacao'] ?: 'Nenhuma observação registrada.')) ?>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <form action="atualizar_situacao.php" method="POST" class="p-3 bg-white border border-danger rounded shadow-sm">
                    <input type="hidden" name="id" value="<?= $aluno['id'] ?>">
                    <label class="form-label text-danger fw-bold small"><i class="bi bi-exclamation-triangle me-2"></i>Gerenciar Desligamento:</label>
                    <div class="input-group input-group-sm">
                        <input type="date" name="situacao" class="form-control" value="<?= $aluno['situacao'] ?>">
                        <button type="submit" class="btn btn-danger">Atualizar Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal-footer bg-light px-4">
    <div class="d-flex flex-wrap gap-3 justify-content-center w-100">
        <a href="../relatorios/gerar_declaracao.php?id=<?= $aluno['id'] ?>" target="_blank" class="btn btn-sm btn-outline-info shadow-sm px-3">
            <i class="bi bi-file-earmark-text me-1"></i> Escolaridade
        </a>
        <a href="../relatorios/gerar_comparecimento.php?id=<?= $aluno['id'] ?>" class="btn btn-sm btn-outline-success shadow-sm px-3">
            <i class="bi bi-person-check me-1"></i> Comparecimento
        </a>
        <a href="../relatorios/gerar_etiquetas.php?id_aluno=<?= $aluno['id'] ?>" target="_blank" class="btn btn-sm btn-outline-primary shadow-sm px-3">
            <i class="bi bi-tag me-1"></i> Etiqueta
        </a>
        <a href="editar_aluno.php?id=<?= $aluno['id'] ?>" class="btn btn-sm btn-warning shadow-sm px-3" style="color: #000; font-weight: 500;">
            <i class="bi bi-pencil-square me-1"></i> Editar Cadastro
        </a>
        <button type="button" class="btn btn-sm btn-secondary shadow-sm px-3" data-bs-dismiss="modal">Fechar</button>
    </div>
</div>