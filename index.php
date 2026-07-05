<?php
require_once 'webservice/conexao.php';
$conexao = isset($pdo) ? $pdo : (isset($conn) ? $conn : null);

// 1. Busca os lembretes
$sql_lembretes = "SELECT *, 
    CASE 
        WHEN cor = 'danger' THEN 1 
        WHEN cor = 'warning' THEN 2 
        WHEN cor = 'info' THEN 3 
        WHEN cor = 'success' THEN 4 
        ELSE 5 
    END as prioridade 
    FROM tb_lembretes 
    ORDER BY prioridade ASC, data_criacao DESC";

$stmt = $conexao->prepare($sql_lembretes);
$stmt->execute();
$lembretes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Busca os funcionários
$mes_atual = date('m');
try {
    $stmt_niver = $conexao->prepare("SELECT nome, DAY(data_nasc) as dia 
      FROM tb_funcionarios
      WHERE MONTH(data_nasc) = ? 
      AND (situacao IS NULL)
      ORDER BY dia ASC");
    $stmt_niver->execute([$mes_atual]);
    $aniversariantes = $stmt_niver->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $aniversariantes = []; }
?>

<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Painel Secretaria</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>

    <style>
        html, body { height: 100vh; overflow: hidden; background-color: #f1f5f9; font-family: 'Segoe UI', sans-serif; }
        .card { border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
        .sticky-notes { height: calc(100vh - 220px); overflow-y: auto; }
        
        #calendar { background: white; padding: 5px; border-radius: 0 0 12px 12px; font-size: 0.82em; }
        .fc a { text-decoration: none !important; color: #1e293b !important; }
        
        .fc-event { cursor: pointer; border: none !important; padding: 2px 4px !important; margin-bottom: 1px !important; }
        .fc-event-main, .fc-event-title { color: #000000 !important; font-weight: 700 !important; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        
        .fc-daygrid-more-link { font-weight: bold; color: #0d6efd !important; font-size: 0.9em; padding: 2px; }
        
        .fc-event-time { display: none !important; }
        .fc-scroller { overflow: hidden !important; }
        .fc .fc-toolbar-title { font-size: 1.1em !important; }
        .fc .fc-button { padding: 0.2em 0.5em !important; font-size: 0.85em !important; }
        .fc-day-other { background-color: #f8fafc; opacity: 0.7; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg bg-body-tertiary">
        <div class="container-fluid">
            <div class="container-fluid d-flex justify-content-between align-items-center">
                <img src="imagem/sol_renascer.png.png" width="75px">
            </div>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <a class="nav-link btn btn-primary text-white" style="background-color: #808080; border-color: #808080; margin: 3px; width: 100px" href="alunos/" role="button"><i class="bi bi-people-fill"></i> Alunos</a>
                    <a class="nav-link btn btn-primary text-white" style="background-color: #808080; border-color: #808080; margin: 3px; width: 130px" href="funcionario/" role="button"><i class="bi bi-person-fill"></i> Funcionários</a>
                    <a class="nav-link btn btn-primary text-white" style="background-color: #808080; border-color: #808080; margin: 3px; width: 100px" href="turmas/" role="button"><i class="bi bi-collection-fill"></i> Turmas</a>
                    <a class="nav-link btn btn-primary text-white" style="background-color: #808080; border-color: #808080; margin: 3px; width: 130px" href="documento/documentos.php" role="button"><i class="bi bi-file-earmark-text-fill"></i> Documentos</a>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 mt-3">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header bg-warning fw-bold d-flex justify-content-between align-items-center py-3">
                        <span><i class="bi bi-sticky-fill me-2"></i> Lembretes</span>
                        <button class="btn btn-sm btn-dark rounded-pill" data-bs-toggle="modal" data-bs-target="#modalLembrete">Novo</button>
                    </div>
                    <div class="card-body bg-light sticky-notes">
                        <?php foreach ($lembretes as $nota): ?>
                            <div class="alert alert-<?= $nota['cor'] ?> border-start border-4 mb-3 shadow-sm">
                                <div class="d-flex justify-content-between">
                                    <h6 class="fw-bold"><?= htmlspecialchars($nota['titulo']) ?></h6>
                                    <a href="excluir_lembrete.php?id=<?= $nota['id'] ?>" class="text-danger"><i class="bi bi-trash3-fill"></i></a>
                                </div>
                                <p class="small mb-1"><?= nl2br(htmlspecialchars($nota['conteudo'])) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header bg-primary text-white fw-bold py-2">
                        <i class="bi bi-calendar3 me-2"></i> Calendário Escolar
                    </div>
                    <div class="card-body p-0">
                        <div id='calendar'></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3">
                <div class="card h-100 mb-4">
                    <div class="card-header bg-danger text-white fw-bold py-3">Aniversariantes</div>
                    <div class="card-body p-0 sticky-notes">
                        <div class="list-group list-group-flush">
                            <?php foreach ($aniversariantes as $f): ?>
                                <div class="list-group-item d-flex align-items-center p-3 small">
                                    <i class="bi bi-cake2 text-danger me-3"></i>
                                    <div><span class="fw-bold"><?= $f['nome'] ?></span><br><small>Dia <?= $f['dia'] ?></small></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalLembrete" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="webservice/save_lembrete.php" method="POST">
                    <div class="modal-header bg-warning">
                        <h5 class="modal-title fw-bold">Novo Lembrete</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label small fw-bold">Título</label><input type="text" name="titulo" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label small fw-bold">Conteúdo</label><textarea name="conteudo" class="form-control" rows="3"></textarea></div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Cor / Prioridade</label>
                            <select name="cor" class="form-select">
                                <option value="danger">Urgente (Vermelho)</option>
                                <option value="warning">Atenção (Amarelo)</option>
                                <option value="info">Informativo (Azul)</option>
                                <option value="success">Normal (Verde)</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Salvar Lembrete</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalDia" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold" id="modalDiaTitulo"></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="containerEventos" class="list-group mb-4"></div>
                    <hr>
                    <h6>Novo Evento</h6>
                    <form id="formNovoEvento">
                        <input type="hidden" id="inputDataSelecionada">
                        <div class="mb-3">
                            <input type="text" id="novoTitulo" class="form-control" placeholder="Título do evento" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Adicionar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            var modalDia = new bootstrap.Modal(document.getElementById('modalDia'));

            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                locale: 'pt-br',
                height: 'calc(100vh - 180px)',
                fixedWeekCount: false,
                headerToolbar: { left: 'prev,next today', center: 'title', right: '' },
                events: 'webservice/listar_eventos.php',

                dayMaxEvents: 2, 
                
                moreLinkClick: function(info) {
                    abrirPainelDia(info.date.toISOString().split('T')[0]);
                    return 'none'; 
                },

                eventDataTransform: function(eventData) {
                    return {
                        id: eventData.id,
                        title: eventData.title,
                        start: eventData.start,
                        color: eventData.color || eventData.cor || '#3788d8',
                        allDay: true
                    };
                },

                selectable: true,
                select: function(info) { abrirPainelDia(info.startStr); },
                eventClick: function(info) { abrirPainelDia(info.event.startStr.split('T')[0]); }
            });

            calendar.render();

            function abrirPainelDia(dataIso) {
                const dataLimpa = dataIso.split('T')[0];
                document.getElementById('inputDataSelecionada').value = dataLimpa;
                document.getElementById('modalDiaTitulo').innerText = "Eventos de " + dataLimpa.split('-').reverse().join('/');
                
                const container = document.getElementById('containerEventos');
                container.innerHTML = 'Carregando...';

                fetch('webservice/listar_eventos.php')
                    .then(res => res.json())
                    .then(eventos => {
                        const filtrados = eventos.filter(e => e.start.startsWith(dataLimpa));
                        container.innerHTML = filtrados.length ? "" : "Sem eventos.";
                        filtrados.forEach(e => {
                            const div = document.createElement('div');
                            div.className = "list-group-item d-flex justify-content-between align-items-center mb-1 border-start border-4 shadow-sm";
                            div.style.borderLeftColor = e.color || '#3788d8';
                            div.innerHTML = `
                                <span class="small fw-bold">${e.title}</span>
                                <a href="webservice/excluir_evento.php?id=${e.id}" class="text-danger" onclick="return confirm('Excluir este evento?')"><i class="bi bi-trash"></i></a>
                            `;
                            container.appendChild(div);
                        });
                    });
                modalDia.show();
            }

            document.getElementById('formNovoEvento').addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Definimos uma cor padrão fixa aqui, já que removemos o select
                const dados = {
                    title: document.getElementById('novoTitulo').value,
                    start: document.getElementById('inputDataSelecionada').value,
                    color: '#3788d8' 
                };

                fetch('webservice/save_calendario.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(dados)
                })
                .then(res => res.json())
                .then(data => {
                    if(data.status === 'success') {
                        calendar.refetchEvents();
                        modalDia.hide();
                        document.getElementById('novoTitulo').value = "";
                    } else {
                        alert("Erro: " + data.message);
                    }
                })
                .catch(err => console.error("Erro:", err));
            });
        });
    </script>
</body>
</html>