<?php
// Impede erros de corromperem o documento Word
error_reporting(0);
ini_set('display_errors', 0);

while (ob_get_level()) { ob_end_clean(); }
ob_start();

// --- CORREÇÃO DE CAMINHOS ---
// dirname(__DIR__) sobe um nível (sai de 'relatorios' e vai para 'secretaria')
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/webservice/conexao.php';

use PhpOffice\PhpWord\TemplateProcessor;

$db = isset($conexao) ? $conexao : (isset($pdo) ? $pdo : $conn);

$trimestre = (int)($_GET['trimestre'] ?? 1);
$ano = date('Y');

$periodos = [
    1 => ['inicio' => "$ano-01-01", 'fim' => "$ano-03-31"],
    2 => ['inicio' => "$ano-04-01", 'fim' => "$ano-06-30"],
    3 => ['inicio' => "$ano-07-01", 'fim' => "$ano-09-30"],
    4 => ['inicio' => "$ano-10-01", 'fim' => "$ano-12-31"]
];

$data_ini = $periodos[$trimestre]['inicio'];
$data_fim = $periodos[$trimestre]['fim'];

function anonimizarIniciais($nomeCompleto) {
    $preposicoes = ['da', 'de', 'do', 'das', 'dos', 'e'];
    $partes = explode(' ', mb_strtolower(trim($nomeCompleto)));
    $iniciais = [];
    foreach ($partes as $parte) {
        if (!in_array($parte, $preposicoes) && !empty($parte)) {
            $iniciais[] = mb_strtoupper(mb_substr($parte, 0, 1)) . ".";
        }
    }
    return implode(' ', $iniciais);
}

function formatarMesAno($data) {
    if (empty($data) || $data == '0000-00-00' || $data == '---') return "---";
    return date('m/Y', strtotime($data));
}

try {
    // --- CORREÇÃO DO CAMINHO DO MODELO ---
    $caminho_modelo = dirname(__DIR__) . '/modelos_arquivos/modelo_movimentacao.docx';
    
    if (!file_exists($caminho_modelo)) {
        throw new Exception("Modelo não encontrado em: " . $caminho_modelo);
    }

    $template = new TemplateProcessor($caminho_modelo);

    $sql_turmas = "SELECT DISTINCT t.nome as nome_exibicao, t.id 
                   FROM tb_alunos a
                   INNER JOIN tb_turmas t ON a.turma_id = t.id
                   WHERE (a.data_ingresso BETWEEN ? AND ?) 
                   OR (a.situacao BETWEEN ? AND ?)
                   ORDER BY t.nome ASC";
    
    $stmt_turmas = $db->prepare($sql_turmas);
    $stmt_turmas->execute([$data_ini, $data_fim, $data_ini, $data_fim]);
    $lista_turmas = $stmt_turmas->fetchAll(PDO::FETCH_ASSOC);

    if (count($lista_turmas) > 0) {
        $template->cloneBlock('block_turma', count($lista_turmas), true, true);

        foreach ($lista_turmas as $index => $t) {
            $i = $index + 1;
            $id_da_turma = $t['id'];
            $template->setValue('nome_turma#'.$i, $t['nome_exibicao']);

            $sql_alunos = "SELECT nome, data_nasc, data_ingresso, situacao 
                           FROM tb_alunos 
                           WHERE turma_id = ? 
                           AND (
                               (data_ingresso BETWEEN ? AND ?) 
                               OR 
                               (situacao BETWEEN ? AND ?)
                           )
                           ORDER BY nome ASC";
            
            $stmt_alunos = $db->prepare($sql_alunos);
            $stmt_alunos->execute([$id_da_turma, $data_ini, $data_fim, $data_ini, $data_fim]);
            $alunos = $stmt_alunos->fetchAll(PDO::FETCH_ASSOC);

            if (count($alunos) > 0) {
                $template->cloneRow('nome#'.$i, count($alunos));

                foreach ($alunos as $row_index => $aluno) {
                    $r = $row_index + 1;
                    $tag = "#" . $i . "#" . $r;

                    $template->setValue('nome'.$tag,   anonimizarIniciais($aluno['nome']));
                    $template->setValue('d_nasc'.$tag, formatarMesAno($aluno['data_nasc']));
                    $template->setValue('d_ing'.$tag,  formatarMesAno($aluno['data_ingresso']));
                    $template->setValue('d_desl'.$tag, formatarMesAno($aluno['situacao']));
                }
            }
        }
    } else {
        $template->setValue('nome_turma', 'Sem movimentações registradas neste trimestre.');
        $template->setValue('nome', '---');
        $template->setValue('d_nasc', '---');
        $template->setValue('d_ing', '---');
        $template->setValue('d_desl', '---');
    }

    ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="Movimentacao_Trimestre_'.$trimestre.'.docx"');
    $template->saveAs('php://output');
    exit;

} catch (Exception $e) {
    die("Erro técnico ao gerar relatório: " . $e->getMessage());
}