<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'conexao.php';
$conexao = $pdo ?? $conn ?? null;

if (!$conexao) { 
    die("Erro: Conexão não encontrada."); 
}

// 1. CAPTURA DE TODOS OS DADOS DO POST
$id                = $_POST['id'] ?? null;
$cpf               = $_POST['cpf'] ?? null;
$nome              = $_POST['nome'] ?? '';
$cargo             = $_POST['cargo'] ?? '';
$cbo               = $_POST['cbo'] ?? '';
$observacao        = $_POST['observacao'] ?? '';
$sexo              = $_POST['sexo'] ?? '';
$sindicalizado     = $_POST['sindicalizado'] ?? '';

// Benefícios
$recebe_familia    = $_POST['recebe_familia'] ?? '';
$qtd_familia       = $_POST['qtd_familia'] ?? 0;
$total_familia     = $_POST['total_familia'] ?? 0;
$nomes_familia     = $_POST['nomes_familia'] ?? '';

$tem_dependente    = $_POST['tem_dependente'] ?? '';
$qtd_odonto        = $_POST['qtd_odonto'] ?? 0;
$total_odonto      = $_POST['total_odonto'] ?? 0;
$nomes_dependentes = $_POST['nomes_dependentes'] ?? '';

// Pessoais e Documentos
$escolaridade      = $_POST['escolaridade'] ?? '';
$data_admissao     = !empty($_POST['data_admissao']) ? $_POST['data_admissao'] : null;
$data_nasc         = !empty($_POST['data_nasc']) ? $_POST['data_nasc'] : null;
$rg                = $_POST['rg'] ?? '';
$orgao_rg          = $_POST['orgao_rg'] ?? '';
$data_rg           = !empty($_POST['data_rg']) ? $_POST['data_rg'] : null;
$titulo_eleitor    = $_POST['titulo_eleitor'] ?? '';
$zona_eleitoral    = $_POST['zona_eleitoral'] ?? '';
$secao_eleitoral   = $_POST['secao_eleitoral'] ?? '';
$tipo_ctps         = $_POST['tipo_ctps'] ?? '';
$ctps_numero       = $_POST['ctps_numero'] ?? '';
$ctps_serie        = $_POST['ctps_serie'] ?? '';
$data_ctps         = !empty($_POST['data_ctps']) ? $_POST['data_ctps'] : null;
$pis_numero        = $_POST['pis_numero'] ?? '';
$data_pis          = !empty($_POST['data_pis']) ? $_POST['data_pis'] : null;
$nome_mae          = $_POST['nome_mae'] ?? '';
$nome_pai          = $_POST['nome_pai'] ?? '';
$estado_civil      = $_POST['estado_civil'] ?? '';
$nome_conjuge      = $_POST['nome_conjuge'] ?? '';
$endereco          = $_POST['endereco'] ?? '';
$cep               = $_POST['cep'] ?? '';
$telefone          = $_POST['telefone'] ?? '';
$email             = $_POST['email'] ?? '';

// Situação (Data de desligamento)
$situacao          = !empty($_POST['situacao']) ? $_POST['situacao'] : null;

// Tratamento de valores decimais
$total_familia = str_replace(',', '.', $total_familia);
$total_odonto  = str_replace(',', '.', $total_odonto);
$total_familia = is_numeric($total_familia) ? (float)$total_familia : 0;
$total_odonto  = is_numeric($total_odonto) ? (float)$total_odonto : 0;

// 2. MONTAGEM DO ARRAY DE DADOS
$dados = [
    ':nome' => $nome, ':cargo' => $cargo, ':cbo' => $cbo, ':cpf' => $cpf, ':rg' => $rg, 
    ':orgao_rg' => $orgao_rg, ':data_rg' => $data_rg, ':pis_numero' => $pis_numero, 
    ':data_pis' => $data_pis, ':situacao' => $situacao, ':data_admissao' => $data_admissao, 
    ':data_nasc' => $data_nasc, ':sexo' => $sexo, ':estado_civil' => $estado_civil, 
    ':nome_mae' => $nome_mae, ':nome_pai' => $nome_pai, ':telefone' => $telefone, 
    ':email' => $email, ':endereco' => $endereco, ':cep' => $cep, ':observacao' => $observacao, 
    ':titulo_eleitor' => $titulo_eleitor, ':zona_eleitoral' => $zona_eleitoral, 
    ':secao_eleitoral' => $secao_eleitoral, ':ctps_numero' => $ctps_numero, 
    ':ctps_serie' => $ctps_serie, ':tipo_ctps' => $tipo_ctps, ':data_ctps' => $data_ctps,
    ':sindicalizado' => $sindicalizado, ':recebe_familia' => $recebe_familia, 
    ':qtd_familia' => $qtd_familia, ':total_familia' => $total_familia, 
    ':nomes_familia' => $nomes_familia, ':tem_dependente' => $tem_dependente, 
    ':qtd_odonto' => $qtd_odonto, ':total_odonto' => $total_odonto, 
    ':nomes_dependentes' => $nomes_dependentes, ':nome_conjuge' => $nome_conjuge,
    ':escolaridade' => $escolaridade
];

try {
    if (!$id) {
        // --- NOVO CADASTRO ---
        $check = $conexao->prepare("SELECT id FROM tb_funcionarios WHERE cpf = :cpf");
        $check->execute([':cpf' => $cpf]);
        if ($check->fetch()) {
            header("Location: ../funcionario/cadastro_funcionario.php?error=cpf_duplicado");
            exit;
        }

        $cols = implode(", ", array_map(function($k) { return ltrim($k, ':'); }, array_keys($dados)));
        $placeholders = implode(", ", array_keys($dados));
        $sql = "INSERT INTO tb_funcionarios ($cols) VALUES ($placeholders)";
        
        $stmt = $conexao->prepare($sql);
        $stmt->execute($dados);
        
        header("Location: ../funcionario/cadastro_funcionario.php?status=success");
        exit;

    } else {
        // --- EDIÇÃO (UPDATE) ---
        $sets = [];
        $paramsParaAtualizar = [':id' => $id];

        foreach ($dados as $key => $val) {
            $coluna = ltrim($key, ':');
            
            // A. EXCEÇÃO PARA SITUAÇÃO: Permite limpar a data para voltar a ser "Ativo"
            if ($coluna === 'situacao') {
                $sets[] = "$coluna = $key";
                $paramsParaAtualizar[$key] = !empty($val) ? $val : null;
                continue;
            }

            // B. PROTEÇÃO DE TEXTOS: Não apaga Observação ou Nomes se vierem vazios do formulário
            $preservar = ['observacao', 'nomes_familia', 'nomes_dependentes', 'nome_conjuge'];
            if (in_array($coluna, $preservar) && empty($val)) {
                continue;
            }

            // C. PROTEÇÃO DE BENEFÍCIOS: Só zera se o campo existir no formulário enviado
            $numericos = ['qtd_familia', 'total_familia', 'qtd_odonto', 'total_odonto'];
            if (in_array($coluna, $numericos) && ($val == 0 || empty($val))) {
                if (!isset($_POST[$coluna])) {
                    continue;
                }
            }

            // D. PROTEÇÃO GERAL: Não apaga dados existentes por campos vazios
            if (empty($val) && !is_numeric($val)) {
                continue; 
            }

            $sets[] = "$coluna = $key";
            $paramsParaAtualizar[$key] = $val;
        }

        if (empty($sets)) {
            header("Location: ../funcionario/lista_funcionario.php?status=no_changes");
            exit;
        }

        $sql = "UPDATE tb_funcionarios SET " . implode(", ", $sets) . " WHERE id = :id";
        $stmt = $conexao->prepare($sql);
        $stmt->execute($paramsParaAtualizar);

        header("Location: ../funcionario/lista_funcionario.php?status=success");
        exit;
    }

} catch (PDOException $e) {
    $destino = $id ? "../funcionario/lista_funcionario.php" : "../funcionario/cadastro_funcionario.php";
    header("Location: $destino?error=true");
    exit;
}