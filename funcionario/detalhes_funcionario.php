<?php
require_once '../webservice/conexao.php';
$conexao = isset($pdo) ? $pdo : (isset($conn) ? $conn : null);

$id = $_GET['id'] ?? null;
if (!$id) { die("ID não informado."); }

$sql = "SELECT * FROM tb_funcionarios WHERE id = :id";
$stmt = $conexao->prepare($sql);
$stmt->execute([':id' => $id]);
$f = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$f) { die("Funcionário não encontrado."); }

// FUNÇÕES DE FORMATAÇÃO
function formatarCPF($cpf) {
    $cpf = preg_replace("/[^0-9]/", "", $cpf);
    if (strlen($cpf) != 11) return $cpf;
    return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
}

function formatarTelefone($tel) {
    $tel = preg_replace("/[^0-9]/", "", $tel);
    $tam = strlen($tel);
    if ($tam == 11) {
        return "(" . substr($tel, 0, 2) . ") " . substr($tel, 2, 5) . "-" . substr($tel, 7);
    } elseif ($tam == 10) {
        return "(" . substr($tel, 0, 2) . ") " . substr($tel, 2, 4) . "-" . substr($tel, 6);
    }
    return $tel;
}

function formatarCEP($cep) {
    $cep = preg_replace("/[^0-9]/", "", $cep);
    if (strlen($cep) != 8) return $cep;
    return substr($cep, 0, 5) . '-' . substr($cep, 5, 3);
}

function formatarPIS($pis) {
    $pis = preg_replace("/[^0-9]/", "", $pis);
    if (strlen($pis) != 11) return $pis;
    return substr($pis, 0, 3) . '.' . substr($pis, 3, 5) . '.' . substr($pis, 8, 2) . '-' . substr($pis, 10, 1);
}

$isDesligado = !empty($f['situacao']);
?>

<div class="modal-header <?= $isDesligado ? 'bg-danger' : 'bg-primary'; ?> text-white">
    <h5 class="modal-title"><i class="bi bi-person-vcard-fill me-2"></i> FICHA COMPLETA DO FUNCIONÁRIO</h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body bg-light">
    <div class="container-fluid">
        
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="fw-bold mb-0 text-uppercase"><?= htmlspecialchars($f['nome']) ?></h3>
                    <span class="badge bg-primary text-uppercase"><?= str_replace('_', ' ', $f['cargo']) ?></span>
                </div>
                <div class="text-end">
                    <?php if($isDesligado): ?>
                        <span class="badge bg-danger p-2">DESLIGADO EM: <?= date('d/m/Y', strtotime($f['situacao'])) ?></span>
                    <?php else: ?>
                        <span class="badge bg-success p-2">SITUAÇÃO: ATIVO</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-8">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white fw-bold text-primary"><i class="bi bi-person-fill"></i> DADOS PESSOAIS</div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4"><small class="text-muted d-block">CPF</small><strong><?= formatarCPF($f['cpf']) ?></strong></div>
                            <div class="col-md-4"><small class="text-muted d-block">RG / Emissão</small><strong><?= $f['rg'] ?></strong></div>
                            <div class="col-md-4"><small class="text-muted d-block">Nascimento</small><strong><?= date('d/m/Y', strtotime($f['data_nasc'])) ?></strong></div>
                            
                            <div class="col-md-4"><small class="text-muted d-block">Escolaridade</small><strong><?= str_replace('_', ' ', strtoupper($f['escolaridade'])) ?></strong></div>
                            <div class="col-md-4"><small class="text-muted d-block">Estado Civil</small><strong class="text-capitalize"><?= $f['estado_civil'] ?></strong></div>
                            <div class="col-md-4"><small class="text-muted d-block">Nome do Cônjuge</small><strong><?= $f['nome_conjuge'] ?: '---' ?></strong></div>

                            <div class="col-md-6"><small class="text-muted d-block">Nome da Mãe</small><strong><?= htmlspecialchars($f['nome_mae']) ?></strong></div>
                            <div class="col-md-6"><small class="text-muted d-block">Nome do Pai</small><strong><?= htmlspecialchars($f['nome_pai'] ?: 'Não informado') ?></strong></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white fw-bold text-primary"><i class="bi bi-telephone-fill"></i> CONTATO</div>
                    <div class="card-body">
                        <div class="mb-3"><small class="text-muted d-block">Telefone</small><strong class="fs-5"><?= formatarTelefone($f['telefone']) ?></strong></div>
                        <div class="mb-3"><small class="text-muted d-block">E-mail</small><strong><?= $f['email'] ?: '---' ?></strong></div>
                        <div class="mb-0"><small class="text-muted d-block">Endereço</small><strong><?= htmlspecialchars($f['endereco']) ?></strong><br><small>CEP: <?= formatarCEP($f['cep']) ?></small></div>
                    </div>
                </div>
            </div>

            <div class="col-md-12">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white fw-bold text-primary"><i class="bi bi-file-earmark-lock-fill"></i> DOCUMENTAÇÃO TRABALHISTA</div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3 border-end"><small class="text-muted d-block">CTPS (Nº/Série)</small><strong><?= $f['ctps_numero'] ?></strong> / <strong><?= $f['ctps_serie'] ?></strong></div>
                            <div class="col-md-3 border-end"><small class="text-muted d-block">Tipo CTPS</small><strong class="text-uppercase"><?= $f['tipo_ctps'] ?></strong></div>
                            <div class="col-md-3 border-end"><small class="text-muted d-block">PIS</small><strong><?= formatarPIS($f['pis_numero']) ?></strong></div>
                            <div class="col-md-3"><small class="text-muted d-block">Admissão</small><strong><?= date('d/m/Y', strtotime($f['data_admissao'])) ?></strong></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border-0 shadow-sm bg-success bg-opacity-10 h-100">
                    <div class="card-body">
                        <h6 class="fw-bold text-success"><i class="bi bi-people-fill"></i> SALÁRIO FAMÍLIA</h6>
                        <small class="text-muted">Recebe?</small> <strong><?= strtoupper($f['recebe_familia']) ?></strong><br>
                        <small class="text-muted">Qtd. Dependentes:</small> <strong><?= $f['qtd_familia'] ?></strong><br>
                        <small class="text-muted">Valor Total:</small> <strong>R$ <?= number_format((float)$f['total_familia'], 2, ',', '.') ?></strong><br>
                        <small class="text-muted">Nomes:</small> <span class="small"><?= $f['nomes_familia'] ?: 'Nenhum informado' ?></span>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border-0 shadow-sm bg-info bg-opacity-10 h-100">
                    <div class="card-body">
                        <h6 class="fw-bold text-info"><i class="bi bi-shield-plus"></i> PLANO ODONTOLÓGICO</h6>
                        <small class="text-muted">Possui?</small> <strong><?= strtoupper($f['tem_dependente']) ?></strong><br>
                        <small class="text-muted">Qtd. Dependentes:</small> <strong><?= $f['qtd_odonto'] ?></strong><br>
                        <small class="text-muted">Custo Mensal:</small> <strong>R$ <?= number_format((float)$f['total_odonto'], 2, ',', '.') ?></strong><br>
                        <small class="text-muted">Nomes:</small> <span class="small"><?= $f['nomes_dependentes'] ?: 'Nenhum informado' ?></span>
                    </div>
                </div>
            </div>

            <div class="col-md-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <small class="text-muted d-block fw-bold text-uppercase">Observações:</small>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($f['observacao'] ?: 'Nenhuma observação registrada.')) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-danger shadow-sm mt-4">
            <div class="card-body">
                <form action="../webservice/save_funcionario.php" method="POST">
                    <input type="hidden" name="id" value="<?= $f['id'] ?>">
                    <label class="form-label text-danger fw-bold">Data de Desligamento / Reativação:</label>
                    <div class="input-group">
                        <input type="date" name="situacao" class="form-control border-danger" value="<?= $f['situacao'] ?>">
                        <button type="submit" class="btn btn-danger fw-bold">SALVAR ALTERAÇÃO</button>
                    </div>
                    <small class="text-muted">Para tornar o funcionário <strong>ATIVO</strong>, apague a data e clique em salvar.</small>
                </form>
            </div>
        </div>

    </div>
</div>

<div class="modal-footer bg-white">
    <div class="me-auto">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir Ficha</button>
    </div>
    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Fechar</button>
    <a href="editar_funcionario.php?id=<?= $f['id'] ?>" class="btn btn-warning fw-bold shadow-sm px-4">EDITAR CADASTRO</a>
</div>