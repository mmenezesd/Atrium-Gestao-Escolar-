<?php
error_reporting(0);
ini_set('display_errors', 0);

while (ob_get_level()) { ob_end_clean(); }
ob_start();

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/webservice/conexao.php';

use PhpOffice\PhpWord\TemplateProcessor;

$db = $pdo ?? $conn;
$trimestre = (int)($_GET['trimestre'] ?? 1);
$ano_atual = date('Y');

// Datas limites para o filtro de trimestre
$periodos = [
    1 => ['inicio' => "$ano_atual-01-01"],
    2 => ['inicio' => "$ano_atual-04-01"],
    3 => ['inicio' => "$ano_atual-07-01"],
    4 => ['inicio' => "$ano_atual-10-01"]
];
$data_inicio_tri = $periodos[$trimestre]['inicio'];

// Mapeamento dinâmico das colunas de falta no banco
$m_start = ($trimestre - 1) * 3 + 1;
$col_b1 = "falta_mes" . ($m_start);
$col_b2 = "falta_mes" . ($m_start + 1);
$col_b3 = "falta_mes" . ($m_start + 2);

$config_meses = [
    1 => ["JAN", "FEV", "MAR"],
    2 => ["ABR", "MAI", "JUN"],
    3 => ["JUL", "AGO", "SET"],
    4 => ["OUT", "NOV", "DEZ"]
];
$meses_word = $config_meses[$trimestre];

try {
    $caminho_modelo = dirname(__DIR__) . '/modelos_arquivos/modelo_faltas.docx';
    if (!file_exists($caminho_modelo)) throw new Exception("Modelo não encontrado.");

    $template = new TemplateProcessor($caminho_modelo);

    // Busca todas as turmas
    $stmt_turmas = $db->query("SELECT id, nome FROM tb_turmas ORDER BY nome ASC");
    $lista_turmas = $stmt_turmas->fetchAll(PDO::FETCH_ASSOC);

    if (count($lista_turmas) > 0) {
        $template->cloneBlock('block_turma', count($lista_turmas), true, true);

        foreach ($lista_turmas as $index => $t) {
            $i = $index + 1;
            $id_turma = $t['id'];
            
            $template->setValue('nome_turma#'.$i, $t['nome']);
            $template->setValue('cabecalho1#'.$i, $meses_word[0]);
            $template->setValue('cabecalho2#'.$i, $meses_word[1]);
            $template->setValue('cabecalho3#'.$i, $meses_word[2]);

            // SQL com filtro de situação (data de desligamento)
            $sql = "SELECT a.nome, a.data_nasc, a.data_ingresso, a.situacao,
                           f.$col_b1 as f1, f.$col_b2 as f2, f.$col_b3 as f3
                    FROM tb_alunos a
                    LEFT JOIN tb_alunos_faltas f ON a.id = f.id
                    WHERE a.turma_id = ? 
                    AND (a.situacao IS NULL OR a.situacao = '' OR a.situacao = '0000-00-00' OR a.situacao >= ?)
                    ORDER BY a.nome ASC";
            
            $stmt_alunos = $db->prepare($sql);
            $stmt_alunos->execute([$id_turma, $data_inicio_tri]);
            $alunos = $stmt_alunos->fetchAll(PDO::FETCH_ASSOC);

            if (count($alunos) > 0) {
                $template->cloneRow('n#'.$i, count($alunos));

                foreach ($alunos as $row_index => $aluno) {
                    $r = $row_index + 1;
                    $tag = "#" . $i . "#" . $r;

                    // 1. LÓGICA DE ANONIMIZAÇÃO (Matheus Menezes -> M. M.)
                    $nome_limpo = preg_replace('/\s+/', ' ', trim($aluno['nome']));
                    $partes = explode(' ', $nome_limpo);
                    $anon = "";
                    foreach ($partes as $p) {
                        if (mb_strlen($p) > 2) { // Ignora "dos", "da", "de"
                            $anon .= mb_strtoupper(mb_substr($p, 0, 1)) . ". ";
                        }
                    }
                    $template->setValue('n'.$tag, trim($anon));
                    $template->setValue('n_num'.$tag, str_pad($r, 2, "0", STR_PAD_LEFT));

                    // 2. LÓGICA DE DATA (Apenas Mês/Ano)
                    $fMA = function($d) {
                        if (empty($d) || $d == '0000-00-00') return "";
                        return date('m/Y', strtotime($d));
                    };

                    $template->setValue('d'.$tag, $fMA($aluno['data_nasc']));
                    $template->setValue('ing'.$tag, $fMA($aluno['data_ingresso']));
                    $template->setValue('s'.$tag, $fMA($aluno['situacao']));

                    // Faltas
                    $template->setValue('m1'.$tag, $aluno['f1'] ?: '0');
                    $template->setValue('m2'.$tag, $aluno['f2'] ?: '0');
                    $template->setValue('m3'.$tag, $aluno['f3'] ?: '0');
                }
            }
        }
    }

    ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="Relatorio_Faltas_T'.$trimestre.'.docx"');
    $template->saveAs('php://output');
    exit;

} catch (Exception $e) {
    die("Erro: " . $e->getMessage());
}