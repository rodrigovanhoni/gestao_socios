<?php
// Incluir o cabeçalho
require_once 'includes/header.php';

require_once 'includes/db.php';
$conn = db_connect();


$status_p = $conn->query("SELECT id, nome FROM status ORDER BY nome")->fetch_all(MYSQLI_ASSOC);


?>
<!-- Bootstrap Icons CDN -->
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

    .search-container {
    position: relative;
}

.advanced-search {
    display: none; /* Escondido inicialmente */
    border: 1px solid #ced4da;
    background-color: #f8f9fa;
    padding: 15px;
    border-radius: 5px;
    margin-top: 10px;
    position: absolute;
    width: 100%;
    z-index: 1000;
}

.input-group {
    display: flex;
    align-items: center;
}

.input-group .form-control {
    border-radius: 0.375rem;
}

.btn-outline-secondary {
    border-radius: 0.375rem;
}

.search-container.active .advanced-search {
    display: block; /* Mostra as opções quando ativo */
}

/* Ajustes de impressão */
@media print {
  /* Oculta elementos de UI que não interessam na impressão */
  .btn, .action-buttons, .pagination, .search-box, .search-container, #loading-spinner,
  #advanced-search, #advanced-search-toggle, nav, header, footer, .modal, .modal-backdrop {
    display: none !important;
  }
  .socio-card .foto-socio {
    width: 48px; height: 48px;
  }

  /* Mostra apenas a área dos resultados e um cabeçalho impresso */
  #print-header {
    display: block !important;
  }

  body {
    margin: 0.5cm;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  /* Grid */
  #resultados .col, #resultados .socio-card {
    break-inside: avoid;
    page-break-inside: avoid;
  }
}

/* Cabeçalho impresso oculto no modo tela */
#print-header {
  display: none;
  margin-bottom: 12px;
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
                <a href="" 
                class="btn btn-outline-primary <?= (isset($_SESSION['preferencia_visualizacao']) && $_SESSION['preferencia_visualizacao'] == 'cards') ? 'active' : '' ?>"
                id="btn-cards" 
                title="Visualizar em Cards">
                    <i class="bi bi-credit-card-2-front"></i>
                </a>
                <a href="" 
                class="btn btn-outline-primary <?= (isset($_SESSION['preferencia_visualizacao']) && $_SESSION['preferencia_visualizacao'] == 'lista') ? 'active' : '' ?>"
                id="btn-lista" 
                title="Visualizar em Lista">
                    <i class="bi bi-list"></i>
                </a>
            </div> 
            
            <div class="search-container">     
                <button class="btn btn-link" type="button" id="advanced-search-toggle">
                    Mostrar opções de pesquisa avançada
                </button>
                <div id="advanced-search" class="advanced-search">
                    <div class="mb-3">
        <label for="status_s" class="form-label">Status</label>
        <select id="status_s" name="status_id_s" class="form-select" required>
            <option value="">Selecione o status</option>
            <?php
            // Consulta os status disponíveis no banco
            $status_result = $conn->query("SELECT id, nome FROM status ORDER BY nome ASC");
            while ($status = $status_result->fetch_assoc()):
            ?>
                <option value="<?php echo $status['id']; ?>"><?php echo htmlspecialchars($status['nome']); ?></option>
            <?php endwhile; ?>
        </select>
    </div>

    <div class="mb-3">
        <label for="sexo_s" class="form-label">Sexo</label>
        <select id="sexo_s" name="sexo_s" class="form-select">
            <option value="">Selecione o sexo</option>
            <option value="M">Masculino</option>
            <option value="F">Feminino</option>
        </select>
    </div>

    <div class="mb-3">
        <label for="tem_dependentes" class="form-label">Tem Dependentes (Filho)</label>
        <select id="tem_dependentes" name="tem_dependentes" class="form-select">
            <option value="">Selecione</option>
            <option value="1">Sim</option>
            <option value="0">Não</option>
        </select>
    </div>

    <div class="mb-3">
        <label for="aposentado_s" class="form-label">Aposentado</label>
        <select id="aposentado_s" name="aposentado" class="form-select">
            <option value="">Selecione</option>
            <option value="1">Sim</option>
            <option value="0">Não</option>
        </select>
    </div>

    <div class="mb-3">
        <label for="data_nascimento_inicio" class="form-label">Data de Nascimento (De)</label>
        <input type="date" id="data_nascimento_inicio" name="data_nascimento_inicio" class="form-control">
    </div>
    
    <div class="mb-3">
        <label for="data_nascimento_fim" class="form-label">Data de Nascimento (Até)</label>
        <input type="date" id="data_nascimento_fim" name="data_nascimento_fim" class="form-control">
    </div>

    <div class="mb-3">
        <label for="data_admissao_inicio" class="form-label">Data de Admissão (De)</label>
        <input type="date" id="data_admissao_inicio" name="data_admissao_inicio" class="form-control">
    </div>
    
    <div class="mb-3">
        <label for="data_admissao_fim" class="form-label">Data de Admissão (Até)</label>
        <input type="date" id="data_admissao_fim" name="data_admissao_fim" class="form-control">
    </div>
                    <button class="btn btn-primary" id="search-button">Buscar</button>
                </div>
            </div>


        </div>



        <!-- Indicador de carregamento -->
        <div class="spinner" id="loading-spinner">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Carregando...</span>
            </div>
        </div>

        <!-- Info dos resultados -->
        <div id="resultados-info" class="alert alert-info" style="display: none;"></div>
            
        <!-- Grid de impressao -->
        <div id="print-header">
            <h2 class="h5 mb-1">Lista de Sócios</h2>
            <div id="print-resumo" class="small text-muted"></div>
            <hr class="mt-2 mb-3">
        </div>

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
        <input type="hidden" name="tela" id="tela" value="lista_socios4">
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
    const resultadosDiv = document.getElementById('resultados');
    const paginacaoDiv = document.getElementById('paginacao');
    const resultadosInfo = document.getElementById('resultados-info');
    const loadingSpinner = document.getElementById('loading-spinner');

    function mostrarLoading() {
        loadingSpinner.style.display = 'block';
        resultadosDiv.classList.add('loading');
    }

    function ocultarLoading() {
        loadingSpinner.style.display = 'none';
        resultadosDiv.classList.remove('loading');
    }

    function realizarBusca(pagina = 1) {
        const termo = buscaInput.value;
        
        // Exibir/ocultar botão limpar
        limparBusca.style.display = termo ? 'block' : 'none';

        // Mostrar loading
        mostrarLoading();

        // Fazer a requisição AJAX
        fetch(`modules/busca_socios.php?busca=${encodeURIComponent(termo)}&pagina=${pagina}`)
            .then(response => response.json())
            .then(data => {
                resultadosDiv.innerHTML = data.html;
                paginacaoDiv.innerHTML = data.paginacao;
                
                if (termo) {
                    resultadosInfo.textContent = `Encontrados ${data.total} sócio(s) para "${termo}"`;
                    resultadosInfo.style.display = 'block';
                } else {
                    resultadosInfo.style.display = 'none';
                }

                // Adicionar eventos aos links de paginação
                document.querySelectorAll('.page-link').forEach(link => {
                    link.addEventListener('click', (e) => {
                        e.preventDefault();
                        realizarBusca(parseInt(e.target.dataset.pagina));
                        // Scroll suave para o topo dos resultados
                        resultadosDiv.scrollIntoView({ behavior: 'smooth' });
                    });
                });

                ocultarLoading();
            })
            .catch(error => {
                console.error('Erro na busca:', error);
                resultadosDiv.innerHTML = '<div class="col-12"><div class="alert alert-danger">Erro ao carregar os dados. Tente novamente.</div></div>';
                ocultarLoading();
            });
    }

    // Evento de digitação com debounce
    buscaInput.addEventListener('input', () => {
        clearTimeout(timeoutBusca);
        timeoutBusca = setTimeout(() => realizarBusca(), 300);
    });

    // Evento do botão limpar
    limparBusca.addEventListener('click', () => {
        buscaInput.value = '';
        realizarBusca();
    });

    // Realizar busca inicial ao carregar a página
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
        window.location = 'index.php?route=lista_socios4';
    });
});

document.getElementById('btn-lista').addEventListener('click', function(e) {
    e.preventDefault();
    fetch('modules/salvar_preferencia_visualizacao.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'visualizacao=lista'
    })
    .then(response => response.text())
    .then(data => {
        window.location = 'index.php?route=lista_socios';
    });
});

document.getElementById('advanced-search-toggle').addEventListener('click', function() {
    const advancedSearch = document.getElementById('advanced-search');
    advancedSearch.style.display = advancedSearch.style.display === 'block' ? 'none' : 'block';
});

document.getElementById('search-button').addEventListener('click', function() {
    pagina = 1;
    const advancedSearch = document.getElementById('advanced-search');
    advancedSearch.style.display = advancedSearch.style.display === 'block' ? 'none' : 'block';
    const status = document.getElementById('status_s').value;
    const sexo = document.getElementById('sexo_s').value;
    const temDependentes = document.getElementById('tem_dependentes').value;
    const aposentado = document.getElementById('aposentado_s').value;
    const dataNascimentoInicio = document.getElementById('data_nascimento_inicio').value;
    const dataNascimentoFim = document.getElementById('data_nascimento_fim').value;
    const dataAdmissaoInicio = document.getElementById('data_admissao_inicio').value;
    const dataAdmissaoFim = document.getElementById('data_admissao_fim').value;

    // Monta a query string
    let queryString = `status=${encodeURIComponent(status)}&sexo=${encodeURIComponent(sexo)}&tem_dependentes=${encodeURIComponent(temDependentes)}&aposentado=${encodeURIComponent(aposentado)}&data_nascimento_inicio=${encodeURIComponent(dataNascimentoInicio)}&data_nascimento_fim=${encodeURIComponent(dataNascimentoFim)}&data_admissao_inicio=${encodeURIComponent(dataAdmissaoInicio)}&data_admissao_fim=${encodeURIComponent(dataAdmissaoFim)}`;
    
    // Redireciona para outra página com os resultados
    // Fazer a requisição AJAX
    console.log(queryString);
    fetch(`modules/busca_socios3.php?${queryString}&pagina=${pagina}`)
            .then(response => response.json())
            .then(data => {
                resultadosDiv.innerHTML = data.html;
                paginacaoDiv.innerHTML = data.paginacao;
                
                if (queryString) {
                    resultadosInfo.textContent = `Encontrados ${data.total} sócio(s)`;
                    resultadosInfo.style.display = 'block';
                } else {
                    resultadosInfo.style.display = 'none';
                }

                if (queryString) {
                    resultadosInfo.style.display = 'block';
                } else {
                    resultadosInfo.style.display = 'none';
                }

            })
            .catch(error => {
                console.error('Erro na busca:', error);
                resultadosDiv.innerHTML = '<div class="col-12"><div class="alert alert-danger">Erro ao carregar os dados. Tente novamente.</div></div>';
                ocultarLoading();
            });

    // Para resultados na mesma página, você pode fazer uma requisição AJAX aqui
});
</script>


<script>
// Monta uma string de resumo dos filtros ativos
function montarResumoFiltro() {
  const termo = (document.getElementById('busca')?.value || '').trim();

  const status = document.getElementById('status_s')?.value || '';
  const sexo = document.getElementById('sexo_s')?.value || '';
  const temDep = document.getElementById('tem_dependentes')?.value || '';
  const aposentado = document.getElementById('aposentado_s')?.value || '';
  const dnIni = document.getElementById('data_nascimento_inicio')?.value || '';
  const dnFim = document.getElementById('data_nascimento_fim')?.value || '';
  const daIni = document.getElementById('data_admissao_inicio')?.value || '';
  const daFim = document.getElementById('data_admissao_fim')?.value || '';

  const partes = [];
  if (termo) partes.push(`Busca: "${termo}"`);
  if (status) partes.push(`Status: ${status}`);         // se quiser o nome, converta o id para label
  if (sexo) partes.push(`Sexo: ${sexo}`);
  if (temDep !== '') partes.push(`Tem dependentes: ${temDep === '1' ? 'Sim' : 'Não'}`);
  if (aposentado !== '') partes.push(`Aposentado: ${aposentado === '1' ? 'Sim' : 'Não'}`);
  if (dnIni || dnFim) partes.push(`Nasc: ${dnIni || '…'} a ${dnFim || '…'}`);
  if (daIni || daFim) partes.push(`Adm: ${daIni || '…'} a ${daFim || '…'}`);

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

</script>

<?php
// Incluir o rodapé
require_once 'includes/footer.php';
?>