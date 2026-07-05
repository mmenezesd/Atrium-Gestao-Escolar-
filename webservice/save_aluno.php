<?php
require_once 'conexao.php'; 
$conexao = isset($pdo) ? $pdo : (isset($conn) ? $conn : null);

$module = $_GET['module'] ?? 'alunos';
$id_aluno = $_POST['id'] ?? null; 

try {
    if ($module === 'alunos') {
        $id_turma = $_POST['turma_id'] ?? null;
        $situacao_nova = $_POST['situacao'] ?? ''; 

        if (!$id_turma) {
            die("Erro: Turma não selecionada.");
        }

        // --- TRAVA DE SEGURANÇA ---
        if (empty($situacao_nova)) {
            $ja_esta_na_turma = false;
            if ($id_aluno) {
                $stmt_check = $conexao->prepare("SELECT turma_id FROM tb_alunos WHERE id = ?");
                $stmt_check->execute([$id_aluno]);
                $turma_atual = $stmt_check->fetchColumn();
                if ($turma_atual == $id_turma) {
                    $ja_esta_na_turma = true;
                }
            }

            if (!$ja_esta_na_turma) {
                $sql_turma = $conexao->prepare("SELECT capacidade FROM tb_turmas WHERE id = ?");
                $sql_turma->execute([$id_turma]);
                $capacidade_maxima = $sql_turma->fetchColumn();

                $sql_contagem = $conexao->prepare("SELECT COUNT(*) FROM tb_alunos WHERE turma_id = ? AND (situacao IS NULL OR situacao = '')");
                $sql_contagem->execute([$id_turma]);
                $total_ativos = $sql_contagem->fetchColumn();

                if ($total_ativos >= $capacidade_maxima) {
                    $destino = $id_aluno ? "editar_aluno.php?id=$id_aluno&erro=lotada" : "cadastro_aluno.php?erro=lotada";
                    header("Location: ../alunos/$destino");
                    exit;
                }
            }
        }

        // --- SALVAMENTO ---
        if ($id_aluno) {
            $sql = "UPDATE tb_alunos SET
                    nome = :nome,
                    turma_id = :turma_id,
                    sexo = :sexo,
                    data_ingresso = :data_ingresso,
                    data_nasc = :data_nasc,
                    cpf_crianca = :cpf_crianca, 
                    nome_responsavel = :nome_responsavel, 
                    cpf_responsavel = :cpf_responsavel, 
                    endereco = :endereco, 
                    cep = :cep, telefone = :telefone, 
                    observacao = :observacao,
                    situacao = :situacao
                    WHERE id = :id";
        } else {
            $sql = "INSERT INTO tb_alunos (nome, turma_id, sexo, data_ingresso, data_nasc, cpf_crianca, nome_responsavel, cpf_responsavel, endereco, cep, telefone, observacao, situacao)
                    VALUES (:nome, :turma_id, :sexo, :data_ingresso, :data_nasc, :cpf_crianca, :nome_responsavel, :cpf_responsavel, :endereco, :cep, :telefone, :observacao, :situacao)";
        }

        $stmt = $conexao->prepare($sql);
        $dados = [
            ':nome'             => $_POST['nome'],
            ':turma_id'         => $_POST['turma_id'],
            ':sexo'             => $_POST['sexo'],
            ':data_ingresso'    => $_POST['data_ingresso'],
            ':data_nasc'        => $_POST['data_nasc'],
            ':cpf_crianca'      => $_POST['cpf_crianca'],
            ':nome_responsavel' => $_POST['nome_responsavel'],
            ':cpf_responsavel'  => $_POST['cpf_responsavel'],
            ':endereco'         => $_POST['endereco'],
            ':cep'              => $_POST['cep'],
            ':telefone'         => $_POST['telefone'],
            ':observacao'       => $_POST['observacao'] ?? '',
            ':situacao'         => $situacao_nova
        ];

        if ($id_aluno) $dados[':id'] = $id_aluno;

        $stmt->execute($dados);

        // Se for EDIÇÃO, volta para a tela de edição com a mensagem de sucesso
        if ($id_aluno) {
            header("Location: ../alunos/lista_turma.php?&status=success");
        } else {
            header("Location: ../alunos/cadastro_aluno.php?status=success");
        }
        exit;
    } 
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        $destino = $id_aluno ? "editar_aluno.php?id=$id_aluno&erro=cpf_duplicado" : "cadastro_aluno.php?erro=cpf_duplicado";
        header("Location: ../alunos/$destino");
    } else {
        $destino = $id_aluno ? "editar_aluno.php?id=$id_aluno&error=true" : "cadastro_aluno.php?error=true";
        header("Location: ../alunos/$destino");
    }
    exit;
} catch (Exception $e) {
    header("Location: ../alunos/cadastro_aluno.php?error=true");
    exit;
}
?>