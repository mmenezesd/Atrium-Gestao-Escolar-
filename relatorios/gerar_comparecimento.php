<?php
require_once '../webservice/conexao.php';
$conexao = isset($pdo) ? $pdo : (isset($conn) ? $conn : null);

$id = $_GET['id'] ?? null;
if (!$id) { die("ID do aluno não fornecido."); }

// 1. Busca os dados do aluno
$stmt = $conexao->prepare("SELECT * FROM tb_alunos WHERE id = ?");
$stmt->execute([$id]);
$aluno = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$aluno) { die("Aluno não encontrado."); }

// 2. Lê o conteúdo do modelo de comparecimento
$arquivo_caminho = '../modelos_arquivos/modelo_comparecimento.mht';
if (!file_exists($arquivo_caminho)) {
    die("Erro: O arquivo modelo_comparecimento.mht não foi encontrado.");
}
$conteudo = file_get_contents($arquivo_caminho);

// 3. Prepara a Data e Hora
$data = date('d/m/Y');
$dia_atual = date('d');
$ano_atual = date('Y');
$hora_atual = date('H:i');
$meses = [
    '01' => 'janeiro', '02' => 'fevereiro', '03' => 'março', '04' => 'abril',
    '05' => 'maio', '06' => 'junho', '07' => 'julho', '08' => 'agosto',
    '09' => 'setembro', '10' => 'outubro', '11' => 'novembro', '12' => 'dezembro'
];
$mes_extenso_cru = $meses[date('m')];

// --- NOVA FUNÇÃO PARA PONTUAÇÃO DO CPF ---
function formatarCPF($cpf) {
    $cpf = preg_replace("/\D/", "", $cpf); // Remove o que não for número
    if (strlen($cpf) === 11) {
        return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
    }
    return $cpf;
}
// ----------------------------------------

// 4. Função para limpar acentos para o Word
function preparar($texto) {
    return mb_convert_encoding($texto, 'Windows-1252', 'UTF-8');
}

// 5. Faz as substituições
$conteudo = str_replace('VAR_NOME', preparar(mb_strtoupper($aluno['nome'], 'UTF-8')), $conteudo);
$conteudo = str_replace('VAR_RESPONSAVEL', preparar($aluno['nome_responsavel']), $conteudo);

// ALTERAÇÃO AQUI: Aplica a formatação antes de enviar para o Word
$cpf_formatado = formatarCPF($aluno['cpf_responsavel']); 
$conteudo = str_replace('VAR_CPF', preparar($cpf_formatado), $conteudo);

$conteudo = str_replace('VAR_DATA', $data, $conteudo);
$conteudo = str_replace('VAR_DIA', $dia_atual, $conteudo);
$conteudo = str_replace('VAR_MES', preparar($mes_extenso_cru), $conteudo);
$conteudo = str_replace('VAR_ANO', $ano_atual, $conteudo);
$conteudo = str_replace('VAR_HORA', $hora_atual, $conteudo);

// 6. Download do arquivo
header("Content-Type: application/msword");
header("Content-Disposition: attachment; filename=Comparecimento_" . $aluno['id'] . ".doc");

echo $conteudo;
exit;