<?php

require_once 'conexao.php';

// Pegamos o ID (se vier da edição) e o Module (se vier do cadastro)
$id = $_GET['id'] ?? null;
$module = $_GET['module'] ?? '';

try {
    // Só entra se for o módulo turmas OU se estivermos editando uma turma
    if ($module === 'turmas' || $id) {
        
        if ($id) {
            // --- LÓGICA DE ATUALIZAÇÃO (Para o editar_turma.php) ---
            $sql = "UPDATE tb_turmas SET 
                    nome = :nome, 
                    numero = :numero, 
                    capacidade = :capacidade, 
                    id_professor = :id_prof, 
                    id_monitora1 = :id_mon1, 
                    id_monitora2 = :id_mon2 
                    WHERE id = :id";
        } else {
            // --- LÓGICA DE INSERÇÃO (Para o cadastro_turma.php) ---
            $sql = "INSERT INTO tb_turmas (nome, numero, capacidade, id_professor, id_monitora1, id_monitora2) 
                    VALUES (:nome, :numero, :capacidade, :id_prof, :id_mon1, :id_mon2)";
        }

        $stmt = $pdo->prepare($sql);
        
        // Organizamos os dados (Note que usei os nomes exatos do seu formulário)
        $dados = [
            'nome'       => $_POST['nome'] ?? null,
            'numero'     => $_POST['numero'] ?? null,
            'capacidade' => !empty($_POST['capacidade']) ? $_POST['capacidade'] : 0,
            'id_prof'    => !empty($_POST['id_professor']) ? $_POST['id_professor'] : null,
            'id_mon1'    => !empty($_POST['id_monitora1']) ? $_POST['id_monitora1'] : null,
            'id_mon2'    => !empty($_POST['id_monitora2']) ? $_POST['id_monitora2'] : null
        ];

        // Se for edição, precisamos passar o ID para o WHERE do SQL
        if ($id) {
            $dados['id'] = $id;
        }

        $stmt->execute($dados);

        // Redirecionamento inteligente
        if ($id) {
            // Volta para a lista se foi edição
            header("Location: ../turmas/lista_turma.php?sucesso_edit=1");
        } else {
            // Volta para o cadastro se foi inserção nova
            header("Location: ../turmas/cadastro_turma.php?sucesso=1");
        }
        exit;
    }

} catch (PDOException $e) {
    die("Erro crítico no banco de dados: " . $e->getMessage());
}