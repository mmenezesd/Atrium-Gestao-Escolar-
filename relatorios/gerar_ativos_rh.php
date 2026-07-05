<?php
// Impede que erros sujem o arquivo binário do Word
error_reporting(0);
ini_set('display_errors', 0);

while (ob_get_level()) { ob_end_clean(); }
ob_start();

// Caminhos seguros para evitar Erro 500
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/webservice/conexao.php';

use PhpOffice\PhpWord\TemplateProcessor;

$db = isset($conexao) ? $conexao : (isset($pdo) ? $pdo : $conn);

/**
 * Função para traduzir o cargo do banco para texto normal
 */
function formatarCargo($cargo) {
    $cargos = [
        'agente_patrimonial' => 'Agente Patrimonial',
        'assistente_administrativo' => 'Assistente Administrativo',
        'auxiliar_cozinha' => 'Auxiliar de Cozinha',
        'coordenadora_pedagogica' => 'Coordenadora Pedagógica',
        'cozinheira' => 'Cozinheira',
        'diretora' => 'Diretora',
        'jovem_aprendiz' => 'Jovem Aprendiz',
        'monitora' => 'Monitor(a)',
        'nutricionista' => 'Nutricionista',
        'porteiro' => 'Porteiro',
        'professora' => 'Professor(a)',
        'secretario_escolar' => 'Secretário Escolar',
        'servicos_gerais' => 'Serviços Gerais'
    ];
    
    $cargo_chave = strtolower(trim($cargo));
    // Se existir no array, retorna o nome bonito. Se não, apenas remove o _ e coloca em maiúsculo
    return $cargos[$cargo_chave] ?? ucwords(str_replace('_', ' ', $cargo_chave));
}

/**
 * Função para transformar Matheus Menezes dos Santos em M. M. S.
 */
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

/**
 * Função para formatar data apenas com Mês e Ano (MM/AAAA)
 */
function formatarMesAno($data) {
    if (empty($data) || $data == '0000-00-00') return "---";
    return date('m/Y', strtotime($data));
}

try {
    $caminho_modelo = dirname(__DIR__) . '/modelos_arquivos/modelo_ativos_rh.docx';

    if (!file_exists($caminho_modelo)) {
        throw new Exception("Modelo de Ativos não encontrado em: " . $caminho_modelo);
    }

    $template = new TemplateProcessor($caminho_modelo);

    $sql = "SELECT nome, cargo, data_admissao 
            FROM tb_funcionarios 
            WHERE situacao IS NULL 
            OR situacao = '' 
            OR situacao = '0000-00-00'
            ORDER BY nome ASC";
    
    $stmt = $db->query($sql);
    $funcionarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($funcionarios) > 0) {
        $template->cloneRow('nome', count($funcionarios));

        foreach ($funcionarios as $index => $func) {
            $r = $index + 1; 
            
            $template->setValue('n#'.$r,    $r); 
            $template->setValue('nome#'.$r, anonimizarIniciais($func['nome']));
            
            // AQUI A MUDANÇA: Chama a função de tradução e depois coloca em Maiúsculo
            $cargo_limpo = formatarCargo($func['cargo']);
            $template->setValue('cargo#'.$r, mb_strtoupper($cargo_limpo));
            
            $template->setValue('adm#'.$r,   formatarMesAno($func['data_admissao']));
        }
    } else {
        $template->setValue('n', '1');
        $template->setValue('nome', 'Nenhum funcionário ativo no momento');
        $template->setValue('cargo', '---');
        $template->setValue('adm', '---');
    }

    ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="Lista_Funcionarios_Ativos.docx"');
    $template->saveAs('php://output');
    exit;

} catch (Exception $e) {
    die("Erro técnico: " . $e->getMessage());
}