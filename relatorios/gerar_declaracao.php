<?php
require_once '../webservice/conexao.php';
$conexao = isset($pdo) ? $pdo : (isset($conn) ? $conn : null);

$id = $_GET['id'] ?? null;
if (!$id) { die("ID do aluno não fornecido."); }

// 1. Busca os dados do aluno E o nome da turma (usando LEFT JOIN)
$stmt = $conexao->prepare("SELECT a.*, t.nome as nome_turma FROM tb_alunos a LEFT JOIN tb_turmas t ON a.turma_id = t.id WHERE a.id = ?");
$stmt->execute([$id]);
$aluno = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$aluno) { die("Aluno não encontrado."); }

// 2. Lê o conteúdo do seu modelo MHT
$arquivo_caminho = '../modelos_arquivos/modelo.mht';
if (!file_exists($arquivo_caminho)) {
    die("Erro: O arquivo modelo.mht não foi encontrado na pasta alunos.");
}
$conteudo = file_get_contents($arquivo_caminho);

// 3. Prepara a Data Atual por extenso
$dia_atual = date('d');
$ano_atual = date('Y');
$meses = [
    '01' => 'janeiro', '02' => 'fevereiro', '03' => 'março', '04' => 'abril',
    '05' => 'maio', '06' => 'junho', '07' => 'julho', '08' => 'agosto',
    '09' => 'setembro', '10' => 'outubro', '11' => 'novembro', '12' => 'dezembro'
];
$mes_atual = $meses[date('m')];

// 4. Converte os dados para o formato do Word (Windows-1252) para evitar erro de acentos
function prepararTexto($texto) {
    return mb_convert_encoding($texto, 'Windows-1252', 'UTF-8');
}

$nome = prepararTexto(mb_strtoupper($aluno['nome'], 'UTF-8'));
$endereco = prepararTexto($aluno['endereco'] ?: '_______________________');
$responsavel = prepararTexto($aluno['nome_responsavel'] ?: '_______________________');
$turma = prepararTexto($aluno['nome_turma'] ?: 'NÃO ENTRUMADO');
$mes_extenso = prepararTexto($mes_atual);

// 5. Faz a substituição no arquivo
$conteudo = str_replace('VAR_NOME', $nome, $conteudo);
$conteudo = str_replace('VAR_ENDERECO', $endereco, $conteudo);
$conteudo = str_replace('VAR_RESPONSAVEL', $responsavel, $conteudo);
$conteudo = str_replace('VAR_TURMA', $turma, $conteudo);
$conteudo = str_replace('VAR_DIA', $dia_atual, $conteudo);
$conteudo = str_replace('VAR_MES', $mes_extenso, $conteudo);
$conteudo = str_replace('VAR_ANO', $ano_atual, $conteudo);

// 6. Envia para download
header("Content-Type: application/msword");
header("Content-Disposition: attachment; filename=Declaracao_" . $aluno['id'] . ".doc");

echo $conteudo;
exit;