<?php
require_once '../webservice/conexao.php';
$conexao = $pdo ?? $conn ?? null;

// Funções de Formatação
function formatarCPF($cpf) {
    $cpf = preg_replace("/[^0-9]/", "", $cpf);
    if (strlen($cpf) != 11) return $cpf;
    return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
}

function formatarCEP($cep) {
    $cep = preg_replace("/[^0-9]/", "", $cep);
    if (strlen($cep) != 8) return $cep;
    return substr($cep, 0, 2) . '.' . substr($cep, 2, 3) . '-' . substr($cep, 5, 3);
}

// Cabeçalhos para Download
// Substitua os headers antigos por estes:
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="Relatorio_Alunos_'.date('d-m-Y').'.xls"');
header('Cache-Control: max-age=0');

echo '<?xml version="1.0" encoding="UTF-8"?>
<?mso-application progid="Excel.Sheet"?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
xmlns:o="urn:schemas-microsoft-com:office:office"
xmlns:x="urn:schemas-microsoft-com:office:excel"
xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
<Styles>
    <Style ss:ID="header">
        <Font ss:Bold="1" ss:Color="#FFFFFF"/>
        <Interior ss:Color="#001969" ss:Pattern="Solid"/>
        <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
    </Style>
    <Style ss:ID="date">
        <Alignment ss:Horizontal="Center"/>
    </Style>
</Styles>';

/**
 * Função que gera a tabela
 * @param array $listaAlunos - Dados do banco
 * @param bool $exibirTurma - Define se a coluna Turma aparece
 * @param bool $isDesligado - Define se a coluna Data de Desligamento aparece
 */
function imprimirDadosAlunos($listaAlunos, $conexao, $exibirTurma = false, $isDesligado = false) {
    $turmasNomes = [];
    if ($exibirTurma) {
        $st = $conexao->query("SELECT id, nome FROM tb_turmas");
        while($row = $st->fetch(PDO::FETCH_ASSOC)) { $turmasNomes[$row['id']] = $row['nome']; }
    }

    echo '<Table>
        <Row ss:StyleID="header">
            <Cell><Data ss:Type="String">Nº</Data></Cell>
            <Cell><Data ss:Type="String">Nome Completo</Data></Cell>';
    
    if ($exibirTurma) echo '<Cell><Data ss:Type="String">Turma</Data></Cell>';

    echo '  <Cell><Data ss:Type="String">Sexo</Data></Cell>
            <Cell><Data ss:Type="String">Nascimento</Data></Cell>
            <Cell><Data ss:Type="String">Data Ingresso</Data></Cell>
            <Cell><Data ss:Type="String">CPF Criança</Data></Cell>
            <Cell><Data ss:Type="String">Nome do Responsável</Data></Cell>
            <Cell><Data ss:Type="String">CPF Responsável</Data></Cell>
            <Cell><Data ss:Type="String">Telefone</Data></Cell>
            <Cell><Data ss:Type="String">Endereço</Data></Cell>
            <Cell><Data ss:Type="String">CEP</Data></Cell>
            <Cell><Data ss:Type="String">Observações</Data></Cell>';
    
    if ($isDesligado) echo '<Cell><Data ss:Type="String">Data Desligamento</Data></Cell>';

    echo '</Row>';
    
    $n = 1;
    foreach ($listaAlunos as $a) {
        echo '<Row>
            <Cell><Data ss:Type="Number">'.$n++.'</Data></Cell>
            <Cell><Data ss:Type="String">'.htmlspecialchars($a['nome'] ?? '').'</Data></Cell>';

        if ($exibirTurma) {
            $nomeT = $turmasNomes[$a['turma_id']] ?? '---';
            echo '<Cell><Data ss:Type="String">'.htmlspecialchars($nomeT).'</Data></Cell>';
        }

        echo '
            <Cell ss:StyleID="date"><Data ss:Type="String">'.($a['sexo'] == 'M' ? 'Masculino' : ($a['sexo'] == 'F' ? 'Feminino' : 'Outro')).'</Data></Cell>
            <Cell ss:StyleID="date"><Data ss:Type="String">'.(!empty($a['data_nasc']) && $a['data_nasc'] != '0000-00-00' ? date('d/m/Y', strtotime($a['data_nasc'])) : '-').'</Data></Cell>
            <Cell ss:StyleID="date"><Data ss:Type="String">'.(!empty($a['data_ingresso']) && $a['data_ingresso'] != '0000-00-00' ? date('d/m/Y', strtotime($a['data_ingresso'])) : '-').'</Data></Cell>
            <Cell><Data ss:Type="String">'.formatarCPF($a['cpf_crianca'] ?? '').'</Data></Cell>
            <Cell><Data ss:Type="String">'.htmlspecialchars($a['nome_responsavel'] ?? '').'</Data></Cell>
            <Cell><Data ss:Type="String">'.formatarCPF($a['cpf_responsavel'] ?? '').'</Data></Cell>
            <Cell><Data ss:Type="String">'.htmlspecialchars($a['telefone'] ?? '').'</Data></Cell>
            <Cell><Data ss:Type="String">'.htmlspecialchars($a['endereco'] ?? '').'</Data></Cell>
            <Cell><Data ss:Type="String">'.formatarCEP($a['cep'] ?? '').'</Data></Cell>
            <Cell><Data ss:Type="String">'.htmlspecialchars($a['observacao'] ?? '').'</Data></Cell>';

        if ($isDesligado) {
            $dataD = (!empty($a['situacao']) && $a['situacao'] != '0000-00-00') ? date('d/m/Y', strtotime($a['situacao'])) : 'Não informada';
            echo '<Cell ss:StyleID="date"><Data ss:Type="String">'.$dataD.'</Data></Cell>';
        }

        echo '</Row>';
    }
    echo '</Table>';
}

// 1. ABA GERAL (COM TURMA, SEM DESLIGAMENTO)
$sql_geral = "SELECT * FROM tb_alunos WHERE situacao IS NULL OR situacao = '' OR situacao = '0000-00-00' ORDER BY nome ASC";
$ativos_geral = $conexao->query($sql_geral)->fetchAll(PDO::FETCH_ASSOC);

echo '<Worksheet ss:Name="TODOS ATIVOS">';
imprimirDadosAlunos($ativos_geral, $conexao, true, false);
echo '</Worksheet>';

// 2. ABAS POR TURMA (SEM TURMA, SEM DESLIGAMENTO)
$sql_turmas = "SELECT * FROM tb_turmas ORDER BY nome ASC";
$turmas = $conexao->query($sql_turmas)->fetchAll(PDO::FETCH_ASSOC);

foreach ($turmas as $t) {
    $stmt = $conexao->prepare("SELECT * FROM tb_alunos WHERE turma_id = ? AND (situacao IS NULL OR situacao = '' OR situacao = '0000-00-00') ORDER BY nome ASC");
    $stmt->execute([$t['id']]);
    $alunos_turma = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($alunos_turma) > 0) {
        $nome_aba = substr(htmlspecialchars($t['nome']), 0, 31);
        echo '<Worksheet ss:Name="'.$nome_aba.'">';
        imprimirDadosAlunos($alunos_turma, $conexao, false, false);
        echo '</Worksheet>';
    }
}

// 3. ABA DESLIGADOS (COM TURMA E COM DATA DE DESLIGAMENTO)
$sql_desligados = "SELECT * FROM tb_alunos WHERE situacao IS NOT NULL AND situacao != '' AND situacao != '0000-00-00' ORDER BY nome ASC";
$desligados = $conexao->query($sql_desligados)->fetchAll(PDO::FETCH_ASSOC);

echo '<Worksheet ss:Name="DESLIGADOS">';
imprimirDadosAlunos($desligados, $conexao, true, true); 
echo '</Worksheet>';

echo '</Workbook>';
exit;