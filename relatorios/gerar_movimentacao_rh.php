<?php
// Impede que erros sujem o arquivo binário do Word
error_reporting(0);
ini_set('display_errors', 0);

while (ob_get_level()) { ob_end_clean(); }
ob_start();

// --- CORREÇÃO DE CAMINHOS ---
// dirname(__DIR__) garante que o PHP saia da pasta 'relatorios' e vá para a raiz do projeto
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/webservice/conexao.php';

use PhpOffice\PhpWord\TemplateProcessor;

$db = isset($conexao) ? $conexao : (isset($pdo) ? $pdo : $conn);
$trimestre = (int)($_GET['trimestre'] ?? 1);
$ano = (int)($_GET['ano'] ?? date('Y'));

$periodos = [
    1 => ['inicio' => "$ano-01-01", 'fim' => "$ano-03-31"],
    2 => ['inicio' => "$ano-04-01", 'fim' => "$ano-06-30"],
    3 => ['inicio' => "$ano-07-01", 'fim' => "$ano-09-30"],
    4 => ['inicio' => "$ano-10-01", 'fim' => "$ano-12-31"]
];

$data_ini = $periodos[$trimestre]['inicio'];
$data_fim = $periodos[$trimestre]['fim'];

// Função para iniciais (Ex: Matheus Menezes -> M. M.)
function anonimizarIniciais($nome) {
    $preposicoes = ['da', 'de', 'do', 'das', 'dos', 'e'];
    $partes = explode(' ', mb_strtolower(trim($nome)));
    $iniciais = [];
    foreach ($partes as $p) {
        if (!in_array($p, $preposicoes) && !empty($p)) {
            $iniciais[] = mb_strtoupper(mb_substr($p, 0, 1)) . ".";
        }
    }
    return implode(' ', $iniciais);
}

// Função para formatar data (MM/AAAA)
function formatarMesAno($data) {
    if (empty($data) || $data == '0000-00-00') return "---";
    return date('m/Y', strtotime($data));
}

try {
    // --- CORREÇÃO DO CAMINHO DO MODELO ---
    // Ajustado para entrar na pasta 'modelos_arquivos' (verifique se o nome da pasta tem o 's' no final)
    $caminho_modelo = dirname(__DIR__) . '/modelos_arquivos/modelo_movimentacao_rh.docx';

    if (!file_exists($caminho_modelo)) {
        throw new Exception("Modelo de RH não encontrado em: " . $caminho_modelo);
    }

    $template = new TemplateProcessor($caminho_modelo);

    // SQL buscando da tabela de funcionários
    $sql = "SELECT nome, cargo, data_admissao, situacao
            FROM tb_funcionarios 
            WHERE (data_admissao BETWEEN ? AND ?) 
            OR (situacao BETWEEN ? AND ?)
            ORDER BY nome ASC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$data_ini, $data_fim, $data_ini, $data_fim]);
    $funcionarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($funcionarios) > 0) {
        // Clona a linha da tabela baseada na tag ${nome}
        $template->cloneRow('nome', count($funcionarios));

        foreach ($funcionarios as $index => $func) {
            $r = $index + 1; 
            
            $template->setValue('n#'.$r,    $r); 
            $template->setValue('nome#'.$r, anonimizarIniciais($func['nome']));
            $template->setValue('cargo#'.$r, mb_strtoupper($func['cargo']));
            $template->setValue('adm#'.$r,   formatarMesAno($func['data_admissao']));
            $template->setValue('dem#'.$r,   formatarMesAno($func['situacao']));
        }
    } else {
        $template->setValue('n', '---');
        $template->setValue('nome', 'Sem movimentações no período');
        $template->setValue('cargo', '---');
        $template->setValue('adm', '---');
        $template->setValue('dem', '---');
    }

    ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="Movimentacao_RH_T'.$trimestre.'.docx"');
    $template->saveAs('php://output');
    exit;

} catch (Exception $e) {
    die("Erro técnico: " . $e->getMessage());
}