<?php
require_once '../webservice/conexao.php';
$conexao = $pdo ?? $conn ?? null;

// Funções de Formatação
function formatarCPF($cpf) {
    $cpf = preg_replace("/[^0-9]/", "", $cpf);
    if (strlen($cpf) != 11) return $cpf;
    return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
}

function traduzirCargo($cargo) {
    $cargos = [
        'agente_patrimonial' => 'Agente Patrimonial',
        'assistente_administrativo' => 'Assistente Administrativo',
        'auxiliar_cozinha' => 'Auxiliar de Cozinha',
        'coordenadora_pedagogica' => 'Coordenadora Pedagógica',
        'cozinheira' => 'Cozinheira',
        'diretora' => 'Diretora',
        'jovem_aprendiz' => 'Jovem Aprendiz',
        'monitora' => 'Monitor',
        'nutricionista' => 'Nutricionista',
        'porteiro' => 'Porteiro',
        'professora' => 'Professor',
        'secretario_escolar' => 'Secretário Escolar',
        'servicos_gerais' => 'Serviços Gerais'
    ];
    return $cargos[strtolower($cargo)] ?? ucwords(str_replace('_', ' ', $cargo));
}

function traduzirEscolaridade($esc) {
    return ucwords(str_replace('_', ' ', $esc));
}

// Cabeçalhos para Download - Força o navegador a baixar como .xls
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="Relatorio_Geral_CEPI_'.date('d-m-Y').'.xls"');

// Início do XML do Excel (Formato Spreadsheet 2003)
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
    </Style>
</Styles>';

// Função para gerar uma planilha (Aba)
function gerarAba($nomeAba, $filtroSql, $conexao) {
    echo '<Worksheet ss:Name="'.$nomeAba.'">
    <Table>
    <Row ss:StyleID="header">
        <Cell><Data ss:Type="String">Nº</Data></Cell>
        <Cell><Data ss:Type="String">Nome</Data></Cell>
        <Cell><Data ss:Type="String">Cargo</Data></Cell>
        <Cell><Data ss:Type="String">CBO</Data></Cell>
        <Cell><Data ss:Type="String">Observação</Data></Cell>
        <Cell><Data ss:Type="String">Sexo</Data></Cell>
        <Cell><Data ss:Type="String">Sindicalizado</Data></Cell>
        <Cell><Data ss:Type="String">Salário família</Data></Cell>
        <Cell><Data ss:Type="String">Odontológico</Data></Cell>
        <Cell><Data ss:Type="String">Escolaridade</Data></Cell>
        <Cell><Data ss:Type="String">Data de Admissão</Data></Cell>
        <Cell><Data ss:Type="String">Data de nascimento</Data></Cell>
        <Cell><Data ss:Type="String">RG</Data></Cell>
        <Cell><Data ss:Type="String">Órgão expedidor</Data></Cell>
        <Cell><Data ss:Type="String">Data de expedição do RG</Data></Cell>
        <Cell><Data ss:Type="String">CPF</Data></Cell>
        <Cell><Data ss:Type="String">Título de eleitor</Data></Cell>
        <Cell><Data ss:Type="String">Zona eleitoral</Data></Cell>
        <Cell><Data ss:Type="String">Seção eleitoral</Data></Cell>
        <Cell><Data ss:Type="String">Carteira de trabalho</Data></Cell>
        <Cell><Data ss:Type="String">Série da CTPS</Data></Cell>
        <Cell><Data ss:Type="String">Data CTPS</Data></Cell>
        <Cell><Data ss:Type="String">PIS</Data></Cell>
        <Cell><Data ss:Type="String">Data PIS</Data></Cell>
        <Cell><Data ss:Type="String">Nome da mãe</Data></Cell>
        <Cell><Data ss:Type="String">Nome do pai</Data></Cell>
        <Cell><Data ss:Type="String">Nome do Cônjuge</Data></Cell>
        <Cell><Data ss:Type="String">Endereço</Data></Cell>
        <Cell><Data ss:Type="String">CEP</Data></Cell>
        <Cell><Data ss:Type="String">Telefone</Data></Cell>
        <Cell><Data ss:Type="String">E-mail</Data></Cell>
        <Cell><Data ss:Type="String">'.($nomeAba == "Ativos" ? "Situação" : "Data Demissão").'</Data></Cell>
    </Row>';

    $stmt = $conexao->query($filtroSql);
    $funcionarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $n = 1;

    foreach ($funcionarios as $f) {
        echo '<Row>
        <Cell><Data ss:Type="Number">'.$n++.'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['nome']).'</Data></Cell>
        <Cell><Data ss:Type="String">'.traduzirCargo($f['cargo']).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['cbo'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['observacao'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['sexo'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.($f['sindicalizado'] ? 'Sim' : 'Não').'</Data></Cell>
        <Cell><Data ss:Type="String">'.($f['qtd_familia'] ? $f['qtd_familia'] : '0').'</Data></Cell>
        <Cell><Data ss:Type="String">'.($f['qtd_odonto'] ?  $f['qtd_odonto'] : '0').'</Data></Cell>
        <Cell><Data ss:Type="String">'.traduzirEscolaridade($f['escolaridade'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.(!empty($f['data_admissao']) && $f['data_admissao'] != '0000-00-00' ? date('d/m/Y', strtotime($f['data_admissao'])) : '-').'</Data></Cell>
        <Cell><Data ss:Type="String">'.(!empty($f['data_nasc']) && $f['data_nasc'] != '0000-00-00' ? date('d/m/Y', strtotime($f['data_nasc'])) : '-').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['rg'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['orgao_rg'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.(!empty($f['data_rg']) && $f['data_rg'] != '0000-00-00' ? date('d/m/Y', strtotime($f['data_rg'])) : '-').'</Data></Cell>
        <Cell><Data ss:Type="String">'.formatarCPF($f['cpf'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['titulo_eleitor'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['zona_eleitoral'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['secao_eleitoral'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['ctps_numero'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['ctps_serie'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.(!empty($f['data_ctps']) && $f['data_ctps'] != '0000-00-00' ? date('d/m/Y', strtotime($f['data_ctps'])) : '-').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['pis_numero'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.(!empty($f['data_pis']) && $f['data_pis'] != '0000-00-00' ? date('d/m/Y', strtotime($f['data_pis'])) : '-').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['nome_mae'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['nome_pai'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['nome_conjuge'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['endereco'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['cep'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['telefone'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['email'] ?? '').'</Data></Cell>
        <Cell><Data ss:Type="String">'.(!empty($f['situacao']) && $f['situacao'] != '0000-00-00' ? ($nomeAba == "Ativos" ? "Afastado" : date('d/m/Y', strtotime($f['situacao']))) : ($nomeAba == "Ativos" ? 'Ativo' : '-')).'</Data></Cell>
        </Row>';
    }
    echo '</Table></Worksheet>';
}

// ABA 1: ATIVOS (Filtra quem não tem data de situação ou data zerada)
gerarAba("Ativos", "SELECT * FROM tb_funcionarios WHERE situacao IS NULL OR situacao = '' OR situacao = '0000-00-00' ORDER BY nome ASC", $conexao);

// ABA 2: DESLIGADOS (Filtra quem tem uma data de situação válida)
gerarAba("Desligados", "SELECT * FROM tb_funcionarios WHERE situacao IS NOT NULL AND situacao != '' AND situacao != '0000-00-00' ORDER BY nome ASC", $conexao);

echo '</Workbook>';
exit;