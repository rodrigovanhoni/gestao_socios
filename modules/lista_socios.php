<?php
// Incluir o cabeçalho
require_once 'includes/header.php';

require_once 'includes/db.php';
$conn = db_connect();


$status_p = $conn->query("SELECT id, nome FROM status ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<style>
    .foto-socio {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 50%;
    }
    
    .socio-card {
        transition: transform 0.2s;
    }
    
    .socio-card:hover {
        transform: translateY(-5px);
    }
    
    .action-buttons {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .search-box {
        max-width: 500px;
        margin: 0 auto 2rem auto;
    }

    .pagination {
        justify-content: center;
        margin-top: 2rem;
    }

    .loading {
        opacity: 0.5;
        pointer-events: none;
    }

    .spinner {
        display: none;
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
    }

    #filter-status-menu { 
        box-shadow: 0 6px 16px rgba(0,0,0,.15); 
        border: 1px solid rgba(0,0,0,.125); 
        border-radius: .5rem; 
        background: #fff; 
    }


    /* Ajustes de impressão */
@media print {
  @page {
    size: A4 portrait;              /* ou auto */
    margin: 8mm 8mm 10mm 8mm;       /* top right bottom left */
  }

  /* Remover margem/padding do Bootstrap container no print */
  .container,
  .container-fluid,
  .container-lg,
  .container-md,
  .container-sm,
  .container-xl,
  .container-xxl {
    max-width: none !important;
    width: 100% !important;
    padding-left: 0 !important;
    padding-right: 0 !important;
    margin: 0 !important;
  }

  /* Expandir tabela para largura total */
  table.table {
    width: 100% !important;
    table-layout: auto;
  }

  /* Reduzir padding das células para caber mais conteúdo */
  table.table td,
  table.table th {
    padding: .3rem .5rem !important;
    vertical-align: top;
  }

  /* Oculta elementos de UI que não interessam na impressão */
  .btn, .action-buttons, .pagination, .search-box, .search-container, #loading-spinner,
  #advanced-search, #advanced-search-toggle, nav, header, footer, .modal, .modal-backdrop,
  #filter-status-menu, #btn-filter-status {
    display: none !important;
  }

  /* Cabeçalho impresso visível e colado à tabela */
  #print-header {
    display: block !important;
    margin: 0 0 8px 0 !important;
  }

  body {
    margin: 0 !important;           /* quem manda é @page */
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  h1.h3, #print-header { display: none !important; }

  table.table thead th:nth-child(4),
    table.table tbody td:nth-child(4) { display: none !important; }

      table.table thead th:nth-child(8),
    table.table tbody td:nth-child(8) { display: none !important; }

  /* Evitar quebras ruins */
  table { page-break-inside: auto; }
  thead { display: table-header-group; }
  tfoot { display: table-footer-group; }
  tr, td, th { page-break-inside: avoid; break-inside: avoid; }
}

</style>

    <?php
    // Exibir mensagens de status caso existam
    if (isset($_GET['status']) && isset($_GET['message'])) {
        $status = $_GET['status'];
        $message = $_GET['message'];

        if ($status === 'success') {
            echo '<div class="alert alert-success" role="alert">' . htmlspecialchars($message) . '</div>';
        } elseif ($status === 'error') {
            echo '<div class="alert alert-danger" role="alert">' . htmlspecialchars($message) . '</div>';
        }
    }
    ?>

    <div class="container mt-5">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <h1 class="h3">Lista de Sócios</h1>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary" id="btn-imprimir">
                    <i class="bi bi-printer me-1"></i> Imprimir
                </button>
                <button type="button" class="btn btn-outline-secondary" id="btn-exportar"> 
                    <i class="bi bi-filetype-csv me-1"></i> Exportar CSV 
                </button>
                <a href="index.php?route=add_socio" class="btn btn-success">Adicionar Sócio</a>
            </div>
        </div>

        <!-- Campo de busca -->
        <div class="search-box">
            <div class="d-flex gap-2">
                <input type="text" 
                       id="busca" 
                       class="form-control" 
                       placeholder="Buscar por nome, matrícula ou CPF..."
                       value="">
                <button type="button" id="limpar-busca" class="btn btn-secondary" style="display: none;">Limpar</button>
                <a href="index.php?route=lista_socios4" 
                class="btn btn-outline-primary <?= (isset($_SESSION['preferencia_visualizacao']) && $_SESSION['preferencia_visualizacao'] == 'cards') ? 'active' : '' ?>"
                id="btn-cards" 
                title="Visualizar em Cards">
                    <i class="bi bi-credit-card-2-front"></i>
                </a>
                <a href="index.php?route=lista_socios" 
                class="btn btn-outline-primary <?= (isset($_SESSION['preferencia_visualizacao']) && $_SESSION['preferencia_visualizacao'] == 'lista') ? 'active' : '' ?>"
                id="btn-lista" 
                title="Visualizar em Lista">
                    <i class="bi bi-list"></i>
                </a>
            </div>
        </div>

         <!-- Grid de impressao -->
        <div id="print-header">
           
            <div id="print-resumo" class="small text-muted"></div>
            <hr class="mt-2 mb-3">
        </div>


        <table class="table table-striped table-hover">
            <thead class="table-dark">
                <tr>
                    <th>Matricula</th>
                    <th>Nome</th>
                    <th>CPF</th>
                    <th>E-mail</th>
                    <th>Telefone</th>
                    <th>Cargo</th>
                    <th class="position-relative">
                        <div class="d-flex align-items-center gap-2">
                            <span>Status</span>
                            <button type="button" class="btn btn-sm btn-outline-light" id="btn-filter-status" title="Filtrar status">
                            <i class="bi bi-funnel"></i>
                            </button>
                        </div>
                        <!-- Dropdown do filtro -->
                        <div id="filter-status-menu" class="dropdown-menu p-2" style="display:none; position:absolute; top:100%; left:0; z-index:1050; min-width:220px;">
                            <div class="mb-2 fw-semibold">Filtrar por status</div>
                            <select id="filter-status-select" class="form-select form-select-sm mb-2">
                            <option value="">Todos</option>
                            <?php foreach ($status_p as $st): ?>
                                <option value="<?= (int)$st['id'] ?>" data-label="<?= htmlspecialchars($st['nome']) ?>">
                                <?= htmlspecialchars($st['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                            </select>
                            <div class="d-flex justify-content-between">
                            <button type="button" class="btn btn-sm btn-primary" id="apply-filter-status">Aplicar</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="clear-filter-status">Limpar</button>
                            </div>
                        </div>
                    </th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody id="resultados-lista">
                <!-- Os resultados serão carregados aqui via AJAX -->
            </tbody>
        </table>
    </div>



            <!-- Indicador de carregamento -->
        <div class="spinner" id="loading-spinner">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Carregando...</span>
            </div>
        </div>

        
        <!-- Info dos resultados -->
        <div id="resultados-info" class="alert alert-info" style="display: none;"></div>

        <!-- Grid de resultados -->
        <div id="resultados" class="row g-4">
            <!-- Os resultados serão carregados aqui via AJAX -->
        </div>

        <!-- Paginação -->
        <div id="paginacao">
            <!-- A paginação será carregada aqui via AJAX -->
        </div>
    </div>

<div class="modal fade" id="modalStatus" tabindex="-1" aria-labelledby="modalStatusLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" action="modules/alterar_status_socio.php">
        <input type="hidden" name="socio_id" id="modalSocioId">
        <input type="hidden" name="novo_status" id="modalNovoStatus">
        <input type="hidden" name="tela" id="tela" value="lista_socios">
        
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="modalStatusLabel">Alterar Status do Sócio</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          
          <div class="modal-body">
            <p id="modalSocioNome"></p>
            <div class="mb-3">
                <label for="novo_status_id" class="form-label">Novo Status</label>
                <select class="form-select" name="novo_status_id" id="modalNovoStatusId" required>
                    <option value="">Selecione o novo status</option>
                    <?php foreach ($status_p as $st): ?>
                    <option value="<?= $st['id'] ?>"><?= htmlspecialchars($st['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
                </div>
            <div class="mb-3">
              <label for="data_status" class="form-label">Data da alteração</label>
              <input type="date" class="form-control" name="data_status" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="mb-3">
              <label for="motivo" class="form-label">Motivo</label>
              <input type="text" class="form-control" name="motivo" required maxlength="255">
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">Confirmar</button>
          </div>
        </div>
    </form>
  </div>
</div>

    <!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

<script>

    var modal = document.getElementById('modalStatus');
    var socioId, nome, statusAtual;

    modal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        socioId = button.getAttribute('data-socio-id');
        nome = button.getAttribute('data-nome');
        statusAtual = button.getAttribute('data-status-id');
        // Não manipule campos aqui!
    });

    modal.addEventListener('shown.bs.modal', function (event) {
        // Agora sim: todos os campos existem!
        var select = document.getElementById('modalNovoStatusId');
        if (select) {
            select.value = "";
            // Habilita e exibe todas antes
            for (var i = 0; i < select.options.length; i++) {
                select.options[i].disabled = false;
                select.options[i].hidden = false;
            }
            // Desabilita e esconde o status atual
            for (var i = 0; i < select.options.length; i++) {
                if (select.options[i].value === statusAtual) {
                    select.options[i].disabled = true;
                    select.options[i].hidden = true;
                }
            }
        }
        var inputSocioId = document.getElementById('modalSocioId');
        if (inputSocioId) {
            inputSocioId.value = socioId;
        }
        var labelSocioNome = document.getElementById('modalSocioNome');
        if (labelSocioNome) {
            labelSocioNome.innerText = "Sócio: " + nome;
        }
    });

    let timeoutBusca;
const buscaInput = document.getElementById('busca');
const limparBusca = document.getElementById('limpar-busca');
const resultadosLista = document.getElementById('resultados-lista');

function realizarBusca() {
    const termo = buscaInput.value;
    limparBusca.style.display = termo ? 'block' : 'none';

    fetch(`modules/busca_socios2.php?busca=${encodeURIComponent(termo)}`)
        .then(response => response.json())
        .then(data => {
            resultadosLista.innerHTML = data.html;
        })
        .catch(error => {
            resultadosLista.innerHTML = '<tr><td colspan="8" class="text-center text-danger">Erro ao carregar os dados.</td></tr>';
        });
}

buscaInput.addEventListener('input', () => {
    clearTimeout(timeoutBusca);
    timeoutBusca = setTimeout(() => realizarBusca(), 300);
});

limparBusca.addEventListener('click', () => {
    buscaInput.value = '';
    realizarBusca();
});

// Busca inicial
document.addEventListener('DOMContentLoaded', () => {
    realizarBusca();
});

document.getElementById('btn-cards').addEventListener('click', function(e) {
    e.preventDefault();
    fetch('modules/salvar_preferencia_visualizacao.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'visualizacao=cards'
    })
    .then(response => response.text())
    .then(data => {
        console.log('Retorno:', data); // Veja o que está vindo do backend!
        window.location = 'index.php?route=lista_socios4';
    });
});

document.getElementById('btn-lista').addEventListener('click', function(e) {
    e.preventDefault();
    fetch('modules/salvar_preferencia_visualizacao.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'visualizacao=lista'
    }).then(() => {
        console.log('Retorno:', data); // Veja o que está vindo do backend!
        window.location = 'index.php?route=lista_socios';
    });
});
</script>

<script>
// Monta uma string de resumo dos filtros ativos
function montarResumoFiltro() {
  const termo = (document.getElementById('busca')?.value || '').trim();
  const statusVal = document.getElementById('filter-status-select')?.value || '';
  const statusLabel = statusVal
    ? (document.querySelector(`#filter-status-select option[value="${CSS.escape(statusVal)}"]`)?.dataset?.label || statusVal)
    : '';

  const partes = [];
  if (termo) partes.push(`Busca: "${termo}"`);
  if (statusVal) partes.push(`Status: ${statusLabel}`);
  return partes.join(' | ');
}

// Disparo da impressão
document.getElementById('btn-imprimir')?.addEventListener('click', () => {
  // Atualiza o cabeçalho com resumo do filtro atual
  const resumo = montarResumoFiltro();
  const printResumoEl = document.getElementById('print-resumo');
  if (printResumoEl) printResumoEl.textContent = resumo;

  // Dê um pequeno yield para o layout estabilizar, se necessário
  requestAnimationFrame(() => window.print());
});


// Estado do filtro status
let filtroStatusAtivo = '';

const btnFilterStatus = document.getElementById('btn-filter-status');
const filterMenu = document.getElementById('filter-status-menu');
const filterSelect = document.getElementById('filter-status-select');
const applyFilter = document.getElementById('apply-filter-status');
const clearFilter = document.getElementById('clear-filter-status');

function toggleStatusMenu(show=null) {
  const vis = show === null ? (filterMenu.style.display !== 'block') : show;
  filterMenu.style.display = vis ? 'block' : 'none';
}
btnFilterStatus?.addEventListener('click', (e) => {
  e.stopPropagation();
  toggleStatusMenu();
});
// Fecha ao clicar fora
document.addEventListener('click', (e) => {
  if (!filterMenu.contains(e.target) && !btnFilterStatus.contains(e.target)) {
    toggleStatusMenu(false);
  }
});

applyFilter?.addEventListener('click', () => {
  filtroStatusAtivo = filterSelect.value || '';
  aplicarBuscaLista();
  // feedback visual no botão
  btnFilterStatus.classList.toggle('btn-warning', !!filtroStatusAtivo);
  btnFilterStatus.classList.toggle('btn-outline-light', !filtroStatusAtivo);
  toggleStatusMenu(false);
});
clearFilter?.addEventListener('click', () => {
  filtroStatusAtivo = '';
  filterSelect.value = '';
  aplicarBuscaLista();
  btnFilterStatus.classList.remove('btn-warning');
  btnFilterStatus.classList.add('btn-outline-light');
  toggleStatusMenu(false);
});

// Reaproveita sua função de busca, adicionando o status na query
function aplicarBuscaLista() {
  const termo = buscaInput.value;
  limparBusca.style.display = termo ? 'block' : 'none';
  const qs = new URLSearchParams();
  if (termo) qs.set('busca', termo);
  if (filtroStatusAtivo) qs.set('status', filtroStatusAtivo);

  fetch(`modules/busca_socios2.php?${qs.toString()}`)
    .then(r=>r.json())
    .then(data => {
      resultadosLista.innerHTML = data.html;
    })
    .catch(() => {
      resultadosLista.innerHTML = '<tr><td colspan="8" class="text-center text-danger">Erro ao carregar os dados.</td></tr>';
    });
}

// Integre no debounce existente:
buscaInput.addEventListener('input', () => {
  clearTimeout(timeoutBusca);
  timeoutBusca = setTimeout(() => aplicarBuscaLista(), 300);
});
// Limpar busca mantém o filtro status
limparBusca.addEventListener('click', () => {
  buscaInput.value = '';
  aplicarBuscaLista();
});
// Busca inicial
document.addEventListener('DOMContentLoaded', () => { aplicarBuscaLista(); });


</script>


<script>
function sanitizeCellText(text) {
  if (text == null) return '';
  let t = String(text)
    .replace(/\r?\n|\r/g, ' ')     // remove quebras de linha
    .replace(/\s{2,}/g, ' ')       // colapsa múltiplos espaços
    .trim();
  if (t.includes('"')) t = t.replace(/"/g, '""'); // escapa aspas
  if (/[;"\,\t]/.test(t)) t = `"${t}"`;           // envolve em aspas se necessário
  return t;
}

function tableToCSV(table, options = {}) {
  const {
    separator = ';',      // use ',' para CSV clássico
    skipLastColumn = true // ignora última coluna (Ações)
  } = options;

  const rows = Array.from(table.querySelectorAll('tr'));
  const lines = rows.map(row => {
    const cells = Array.from(row.querySelectorAll('th,td'));
    const cellsFiltered = skipLastColumn ? cells.slice(0, -1) : cells;
    const values = cellsFiltered.map(cell => sanitizeCellText(cell.innerText));
    return values.join(separator);
  });

  return lines.join('\n');
}

document.getElementById('btn-exportar')?.addEventListener('click', () => {
  const table = document.querySelector('table.table');
  if (!table) return;

  const csv = tableToCSV(table, {
    separator: ';',        // troque para ',' se preferir
    skipLastColumn: true   // mude para false para incluir a coluna "Ações"
  });

  // BOM para Excel PT-BR reconhecer UTF-8
  const bom = new Uint8Array([0xEF, 0xBB, 0xBF]);
  const blob = new Blob([bom, csv], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);

  const a = document.createElement('a');
  a.href = url;
  const dt = new Date();
  const stamp = dt.toISOString().slice(0,19).replace(/[:T]/g,'-');
  a.download = `socios-${stamp}.csv`;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
});
</script>

</html>