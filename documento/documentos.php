<?php
require_once '../webservice/conexao.php';
$conexao = isset($pdo) ? $pdo : (isset($conn) ? $conn : null);

// --- 1. LÓGICA DE EXCLUSÃO (DOCUMENTO) ---
if (isset($_GET['excluir'])) {
    $id = $_GET['excluir'];
    $stmt = $conexao->prepare("SELECT caminho_arquivo FROM tb_arquivos WHERE id = ?");
    $stmt->execute([$id]);
    $arq = $stmt->fetch();
    if ($arq && file_exists($arq['caminho_arquivo'])) {
        unlink($arq['caminho_arquivo']); 
    }
    $conexao->prepare("DELETE FROM tb_arquivos WHERE id = ?")->execute([$id]);
    header("Location: documentos.php?cat=" . ($_GET['cat'] ?? 'Todos'));
    exit;
}

// --- 2. LÓGICA DE EXCLUSÃO (CATEGORIA) ---
if (isset($_GET['excluir_cat'])) {
    $nome_cat = $_GET['excluir_cat'];
    $conexao->prepare("DELETE FROM tb_categorias WHERE nome = ?")->execute([$nome_cat]);
    header("Location: documentos.php?cat=Todos");
    exit;
}

// --- 3. LÓGICA DE EDIÇÃO ---
if (isset($_POST['editar_arquivo'])) {
    $stmt = $conexao->prepare("UPDATE tb_arquivos SET nome_exibicao = ?, etiquetas = ?, categoria = ? WHERE id = ?");
    $stmt->execute([$_POST['nome_edit'], $_POST['tags_edit'], $_POST['cat_edit'], $_POST['id_edit']]);
    header("Location: documentos.php?cat=" . ($_GET['cat'] ?? 'Todos'));
    exit;
}

// --- 4. LÓGICA DE UPLOAD ---
if (isset($_POST['upload_arquivo'])) {
    $arquivo = $_FILES['arquivo'];
    $diretorio = 'uploads/';
    if (!is_dir($diretorio)) mkdir($diretorio, 0777, true);

    $nome_original = basename($arquivo['name']); 
    $caminho_final = $diretorio . $nome_original;
    $ext = strtolower(pathinfo($nome_original, PATHINFO_EXTENSION));

    if (move_uploaded_file($arquivo['tmp_name'], $caminho_final)) {
        $sql = "INSERT INTO tb_arquivos (nome_exibicao, categoria, etiquetas, caminho_arquivo, tipo_extensao) 
                VALUES (:nome, :cat, :tag, :path, :ext)";
        $stmt = $conexao->prepare($sql);
        $stmt->execute([
            'nome' => $_POST['nome_doc'],
            'cat'  => $_POST['categoria_doc'],
            'tag'  => $_POST['tags'],
            'path' => $caminho_final,
            'ext'  => $ext
        ]);
        echo "<script>alert('Salvo com sucesso!'); window.location='documentos.php';</script>";
    }
}

if (isset($_POST['add_categoria'])) {
    $stmt = $conexao->prepare("INSERT IGNORE INTO tb_categorias (nome) VALUES (:nome)");
    $stmt->execute(['nome' => $_POST['nome_categoria']]);
}

$categorias = $conexao->query("SELECT * FROM tb_categorias ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
$cat_filtro = $_GET['cat'] ?? 'Todos';
$sql_docs = "SELECT * FROM tb_arquivos" . ($cat_filtro != 'Todos' ? " WHERE categoria = :cat" : "");
$stmt_docs = $conexao->prepare($sql_docs);
if($cat_filtro != 'Todos') $stmt_docs->bindParam(':cat', $cat_filtro);
$stmt_docs->execute();
$documentos = $stmt_docs->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gerenciador de Documentos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #0f172a;    /* Azul Escuro Quase Preto */
            --accent-color: #2563eb;     /* Azul Royal */
            --bg-sidebar: #ffffff;       /* Branco */
            --bg-main: #f8fafc;          /* Cinza Gelo */
            --text-main: #334155;        /* Cinza Escuro */
        }

        html, body { height: 100vh; background-color: var(--bg-main); font-family: 'Segoe UI', sans-serif; overflow: hidden; }
        .wrapper { display: flex; height: 100vh; }
        
        /* Sidebar */
        .sidebar { width: 280px; background: var(--bg-sidebar); padding: 25px 15px; display: flex; flex-direction: column; border-right: 1px solid #e2e8f0; }
        .sidebar h2 { font-size: 0.8rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 30px; }
        
        .nav-link-custom { padding: 12px 15px; border-radius: 10px; color: var(--text-main); text-decoration: none; margin-bottom: 5px; display: flex; align-items: center; transition: 0.2s; font-size: 0.95rem; font-weight: 600; }
        .nav-link-custom i { margin-right: 12px; font-size: 1.2rem; color: #94a3b8; }
        .nav-link-custom:hover { background: #f1f5f9; color: var(--accent-color); }
        .nav-link-custom.active { background: #eff6ff; color: var(--accent-color); border: 1px solid #dbeafe; }
        .nav-link-custom.active i { color: var(--accent-color); }
        
        /* Botões */
        .btn-custom { border-radius: 10px; font-weight: 600; padding: 10px 20px; transition: 0.2s; }
        .btn-primary-custom { background: var(--primary-color); color: white; border: none; }
        .btn-primary-custom:hover { background: #1e293b; color: white; }
        
        /* Cards */
        .main-content { flex: 1; padding: 40px; overflow-y: auto; }
        .card-doc { border: none; border-radius: 15px; transition: 0.3s; background: white; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid transparent; position: relative; }
        .card-doc:hover { transform: translateY(-5px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); border-color: var(--accent-color); }
        
        .acoes-doc { position: absolute; top: 10px; right: 10px; display: flex; gap: 5px; opacity: 0; transition: 0.3s; }
        .card-doc:hover .acoes-doc { opacity: 1; }
        .btn-mini-action { background: #fff; border: 1px solid #e2e8f0; width: 30px; height: 30px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 0.9rem; color: #64748b; }
        
        .icon-box { width: 70px; height: 70px; border-radius: 15px; background: #f8fafc; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; border: 1px solid #f1f5f9; }
        
        /* Modal */
        .modal-header { background: var(--primary-color); color: white; border: none; border-radius: 15px 15px 0 0; }
        .btn-close { filter: brightness(0) invert(1); }
    </style>
</head>
<body>

<div class="wrapper">
    <div class="sidebar">
        
        <div class="text-center">
            <img src="../imagem/sol_renascer.png.png" width="75px">
        </div>
        <hr>
        <div class="text-center">
        <button class="btn btn-primary-custom btn-custom shadow-sm" onclick="new bootstrap.Modal('#modalUpload').show()">Anexar Documento</button>
        </div>
        <div class="mb-4 d-flex justify-content-center">
        </div>
        <h2>Categorias</h2>
        <a href="?cat=Todos" class="nav-link-custom <?= $cat_filtro == 'Todos' ? 'active' : '' ?>">
            <i class="bi bi-grid-fill"></i> Todos os Arquivos
        </a>
        <div class="overflow-auto flex-grow-1 px-1">
            <?php foreach ($categorias as $c): ?>
                <div class="d-flex align-items-center mb-1">
                    <a href="?cat=<?= $c['nome'] ?>" class="nav-link-custom flex-grow-1 m-0 <?= $cat_filtro == $c['nome'] ? 'active' : '' ?>">
                        <i class="bi bi-folder-fill"></i> <?= htmlspecialchars($c['nome']) ?>
                    </a>
                    <a href="?excluir_cat=<?= $c['nome'] ?>" class="ms-2 text-muted" onclick="return confirm('Excluir categoria?')"><i class="bi bi-trash small"></i></a>
                </div>
            <?php endforeach; ?>
        </div>
        <button class="btn btn-outline-secondary btn-sm mt-3 fw-bold" style="border-style: dashed; border-radius: 10px;" onclick="new bootstrap.Modal('#modalCat').show()">+ Criar Categoria</button>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-5 pb-3" style="border-bottom: 1px solid #e2e8f0;">
            <h2 class="fw-bold text-dark m-0"><i class="bi bi-files me-2" style="color: var(--accent-color)"></i><?= $cat_filtro ?></h2>
            <a class="btn btn-primary-custom" style="background-color: #808080; border-color: #808080; margin: 5px" href="../">
                <i class="bi bi-house-door-fill"></i> Início</a>
        </div>

        <div class="row g-4">
            <?php foreach ($documentos as $doc): ?>
                <div class="col-sm-6 col-lg-4 col-xl-3">
                    <div class="card h-100 card-doc p-4">
                        <div class="acoes-doc">
                            <button class="btn-mini-action" onclick="abrirEdicao('<?= $doc['id'] ?>', '<?= addslashes($doc['nome_exibicao']) ?>', '<?= addslashes($doc['etiquetas']) ?>', '<?= addslashes($doc['categoria']) ?>')"><i class="bi bi-pencil-square text-primary"></i></button>
                            <a href="?excluir=<?= $doc['id'] ?>&cat=<?= $cat_filtro ?>" class="btn-mini-action" onclick="return confirm('Excluir?')"><i class="bi bi-trash text-danger"></i></a>
                        </div>
                        <div class="icon-box">
                            <i class="bi <?= $doc['tipo_extensao'] == 'pdf' ? 'bi-file-earmark-pdf-fill text-danger' : 'bi-file-earmark-image-fill text-primary' ?> fs-1"></i>
                        </div>
                        <div class="text-center">
                            <h6 class="fw-bold text-dark mb-2"><?= htmlspecialchars($doc['nome_exibicao']) ?></h6>
                            <p class="small text-muted mb-4"><span class="badge bg-light text-dark border rounded-pill">#<?= $doc['etiquetas'] ?></span></p>
                            <a href="<?= $doc['caminho_arquivo'] ?>" target="_blank" class="btn btn-outline-primary btn-sm w-100 btn-custom">VISUALIZAR</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg">
            <div class="modal-header"><h5 class="modal-title fw-bold">Editar Documento</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="id_edit" id="id_edit">
                    <div class="mb-3"><label class="form-label small fw-bold">Título</label><input type="text" name="nome_edit" id="nome_edit" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label small fw-bold">Categoria</label><select name="cat_edit" id="cat_edit" class="form-select"><?php foreach($categorias as $c) echo "<option value='{$c['nome']}'>{$c['nome']}</option>"; ?></select></div>
                    <div class="mb-3"><label class="form-label small fw-bold">Tags</label><input type="text" name="tags_edit" id="tags_edit" class="form-control"></div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0"><button type="submit" name="editar_arquivo" class="btn btn-primary-custom w-100 btn-custom">SALVAR</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalCat" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg">
            <div class="modal-header"><h5 class="modal-title fw-bold">Nova Categoria</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <div class="modal-body p-4"><input type="text" name="nome_categoria" class="form-control" placeholder="Nome" required></div>
                <div class="modal-footer border-0 p-4 pt-0"><button type="submit" name="add_categoria" class="btn btn-primary-custom w-100 btn-custom">CRIAR</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalUpload" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg">
            <div class="modal-header"><h5 class="modal-title fw-bold">Novo Arquivo</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="text" name="nome_doc" class="form-control mb-3" placeholder="Título" required>
                    <select name="categoria_doc" class="form-select mb-3"><?php foreach($categorias as $c) echo "<option value='{$c['nome']}'>{$c['nome']}</option>"; ?></select>
                    <input type="text" name="tags" class="form-control mb-3" placeholder="Tags">
                    <input type="file" name="arquivo" class="form-control" required>
                </div>
                <div class="modal-footer border-0 p-4 pt-0"><button type="submit" name="upload_arquivo" class="btn btn-success w-100 btn-custom" style="background:#059669; border:none;">SALVAR</button></div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function abrirEdicao(id, nome, tags, cat) {
    document.getElementById('id_edit').value = id;
    document.getElementById('nome_edit').value = nome;
    document.getElementById('tags_edit').value = tags;
    document.getElementById('cat_edit').value = cat;
    new bootstrap.Modal('#modalEdit').show();
}
</script>
</body>
</html>