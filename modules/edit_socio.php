<?php
require_once 'includes/db.php';
require_once 'includes/header.php';

$conn = db_connect();

// Helpers
function par_nome($parentescos, $id) {
  foreach ($parentescos as $p) if ((int)$p['id'] === (int)$id) return $p['nome'];
  return '';
}


// Verifica se o ID do sócio foi fornecido
if (isset($_GET['id'])) {
    $socio_id = $_GET['id'];

    // Busca os dados do sócio pelo ID
    $stmt = $conn->prepare("SELECT * FROM socios WHERE id = ?");
    $stmt->bind_param("i", $socio_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $socio = $result->fetch_assoc();

        // Busca endereço
        $stmte = $conn->prepare("SELECT * FROM enderecos WHERE socio_id = ?");
        $stmte->bind_param("i", $socio['id']);
        $stmte->execute();
        $resulte = $stmte->get_result();
        $endereco = $resulte->num_rows > 0 ? $resulte->fetch_assoc() : [];

        // Busca cargo
        $stmte = $conn->prepare("SELECT * FROM cargos");
        $stmte->execute();
        $resultc = $stmte->get_result();
        $cargos = $resultc->num_rows > 0 ? $resultc->fetch_all(MYSQLI_ASSOC) : [];

        // Busca telefones
        $stmtt = $conn->prepare("SELECT id, numero, tipo FROM telefones WHERE socio_id = ?");
        $stmtt->bind_param("i", $socio['id']);
        $stmtt->execute();
        $resultt = $stmtt->get_result();
        $telefones = $resultt->fetch_all(MYSQLI_ASSOC);

        // Busca reservas
        $stmtt = $conn->prepare("SELECT * FROM reservas_chacara WHERE socio_id = ?");
        $stmtt->bind_param("i", $socio['id']);
        $stmtt->execute();
        $resultr = $stmtt->get_result();
        $reservas = $resultr->fetch_all(MYSQLI_ASSOC);

        // Busca dependentes
        $stmtd = $conn->prepare("SELECT d.id, d.nome, d.data_nascimento, d.documento, d.parentesco, d.foto, p.nome AS nparentesco, d.status 
                                  FROM dependentes d 
                                  JOIN parentescos p ON d.parentesco = p.id 
                                  WHERE d.socio_id = ?");
        $stmtd->bind_param("i", $socio['id']);
        $stmtd->execute();
        $resultd = $stmtd->get_result();
        $dependentes = $resultd->fetch_all(MYSQLI_ASSOC);

        // Busca parentescos
        $stmt_par = $conn->prepare("SELECT id, nome FROM parentescos ORDER BY nome ASC");
        $stmt_par->execute();
        $parentescos = $stmt_par->get_result()->fetch_all(MYSQLI_ASSOC);

        // Busca parentescos
        $stmt_st = $conn->prepare("SELECT id, nome FROM status ORDER BY nome ASC");
        $stmt_st->execute();
        $status = $stmt_st->get_result()->fetch_all(MYSQLI_ASSOC);

        // Reservas do veículo (agenda_veiculo)
        $stmtrv = $conn->prepare("
        SELECT 
            'veiculo'            AS tipo,
            av.id                AS id,
            av.data_viagem       AS data_ref,
            av.hora_consulta     AS hora_ref,
            av.status            AS status,
            CONCAT('Veículo: ', COALESCE(av.destino,'')) AS titulo,
            av.numero_acompanhantes AS acompanhantes,
            av.passageiro_tipo   AS passageiro_tipo,
            av.telefone_contato  AS telefone_contato,
            d.nome               AS dependente_nome,
            d.parentesco         AS dependente_parentesco,
            av.created_at        AS criado_em
        FROM agenda_veiculo av
        LEFT JOIN dependentes d ON d.id = av.dependente_id
        WHERE av.socio_id = ?
        ORDER BY av.data_viagem DESC, av.hora_consulta DESC, av.id DESC
        ");
        $stmtrv->bind_param("i", $socio['id']);
        $stmtrv->execute();
        $resrv = $stmtrv->get_result()->fetch_all(MYSQLI_ASSOC);

        // Reservas da chácara (reservas_chacara)
        // Ajuste colunas se sua tabela tiver nomes diferentes
        $stmtrc = $conn->prepare("
        SELECT
            'chacara'            AS tipo,
            rc.id                AS id,
            rc.data_reserva      AS data_ref,
            '09:00'       AS hora_ref,
            rc.status            AS status,
            CONCAT('Chácara: ', COALESCE(rc.tipo_reserva,'Reserva')) AS titulo,
            NULL                 AS acompanhantes,
            NULL                 AS passageiro_tipo,
            NULL                 AS telefone_contato,
            NULL                 AS dependente_nome,
            NULL                 AS dependente_parentesco,
            rc.created_at        AS criado_em
        FROM reservas_chacara rc
        WHERE rc.socio_id = ?
        ORDER BY rc.data_reserva DESC, rc.id DESC
        ");
        $stmtrc->bind_param("i", $socio['id']);
        $stmtrc->execute();
        $resrc = $stmtrc->get_result()->fetch_all(MYSQLI_ASSOC);

        // Une resultados
        $reservas_unificadas = array_merge($resrv, $resrc);

        // Ordena novamente por data/hora mais recentes (caso queira garantir)
        usort($reservas_unificadas, function($a,$b){
        $da = ($a['data_ref'] ?? '').' '.($a['hora_ref'] ?? '');
        $db = ($b['data_ref'] ?? '').' '.($b['hora_ref'] ?? '');
        return strcmp($db, $da);
        });

    } else {
        die("Sócio não encontrado.");
    }
} else {
    die("ID do sócio não fornecido.");
}

// Exemplo para o campo data_aposentadoria
$dataAposentadoria = $socio['data_aposentadoria'] ?? '';
// Se for '0000-00-00' ou vazio, não preenche.
$valueDataAposentadoria = ($dataAposentadoria && $dataAposentadoria !== '0000-00-00') ? $dataAposentadoria : '';

?>

<style>

    /* Destaca abas com erro: texto vermelho e em negrito */
.nav-link.text-danger {
    color: #dc3545 !important;   /* vermelho Bootstrap */
    font-weight: bold !important;
}

/* Exemplo de badge de erro opcional na aba */
.nav-link .badge.bg-danger {
    background: #dc3545;
    color: #fff;
    font-size: 0.8em;
    margin-left: 0.25em;
    vertical-align: 2px;
    display: inline-block;
    padding: 0.25em 0.5em;
    border-radius: 50%;
}

.nav-link .badge.d-none {
    display: none !important;
}

    #save-fixed-footer {
    position: fixed;
    left: 0;
    bottom: 0;
    width: 100%;
    background: #fff;
    box-shadow: 0 -2px 8px #0002;
    z-index: 9999;
    padding: 10px;
    display: block;
}
@media (max-width: 768px) {
    #save-fixed-footer button {
        font-size: 1.2em;
    }
}

#save-fixed-header {
    position: sticky;
    top: 0;
    left: 0;
    width: 100%;
    background: #fff;
    z-index: 100;
    box-shadow: 0 2px 8px #0001;
    padding: 10px 0 5px 0;
}

.foto-dependente-label {
    display: inline-block;
    text-align: center;
}

.foto-dependente-preview {
    border: 2px solid #eee;
    transition: border-color 0.2s;
}
.foto-dependente-label:hover .foto-dependente-preview {
    border-color: #0d6efd;
}
</style>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<div id="toast-container" class="toast-container position-fixed top-0 end-0 p-3" style="z-index:1080;"></div>
<div class="container mt-5">
    <h1 class="h3 mb-4">Editar Sócio</h1>
    
    <form method="POST" action="modules/process_update_socio.php" enctype="multipart/form-data" class="p-4 border rounded bg-light" id="form-socio" novalidate>
    <div id="save-fixed-header" class="mb-3">
        <button type="submit" class="btn btn-success w-100">
            Salvar Alterações
        </button>
    </div>          
        <!-- Abas -->
        <ul class="nav nav-tabs" id="myTab" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" id="socio-tab" data-bs-toggle="tab" data-bs-target="#socio" type="button" role="tab">Dados do Sócio</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="endereco-tab" data-bs-toggle="tab" data-bs-target="#endereco" type="button" role="tab">Endereço</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="dependentes-tab" data-bs-toggle="tab" data-bs-target="#tab-dependentes" type="button" role="tab">Dependentes</button>
            </li>
             <li class="nav-item">
                <button class="nav-link" id="reservas-tab" data-bs-toggle="tab" data-bs-target="#reservas" type="button" role="tab">Reservas</button>
            </li>
             <li class="nav-item">
                <button class="nav-link" id="historico-tab" data-bs-toggle="tab" data-bs-target="#historico" type="button" role="tab">Historico</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="telefone-tab" data-bs-toggle="tab" data-bs-target="#telefone" type="button" role="tab">Telefones</button>
            </li>
        </ul>

        <div class="tab-content mt-4" id="myTabContent">
            <!-- Aba Dados do Sócio -->
            <div class="tab-pane fade show active" id="socio" role="tabpanel">
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($socio['id']); ?>">
                <div class="mb-3">
                    <label for="matricula" class="form-label">Matrícula</label>
                    <input type="text" id="matricula" name="matricula" class="form-control" value="<?php echo htmlspecialchars($socio['matricula']); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="nome" class="form-label">Nome</label>
                    <input type="text" id="nome" name="nome" class="form-control" value="<?php echo htmlspecialchars($socio['nome']); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="cpf" class="form-label">CPF</label>
                    <input type="text" 
                        id="cpf" 
                        name="cpf" 
                        class="form-control" 
                        maxlength="14" 
                        value="<?php echo htmlspecialchars($socio['cpf']); ?>"
                        pattern="\d{3}\.\d{3}\.\d{3}-\d{2}"
                        placeholder="000.000.000-00"
                        required>
                     <div class="invalid-feedback">CPF inválido.</div>
                </div>
                <div class="mb-3">
                    <label for="data_nascimento" class="form-label">Data de Nascimento</label>
                    <input type="date" id="data_nascimento" name="data_nascimento" class="form-control" value="<?php echo htmlspecialchars($socio['data_nascimento']); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="sexo" class="form-label">Sexo</label>
                    <select id="sexo" name="sexo" class="form-select" required>
                        <option value="M" <?php echo $socio['sexo'] == 'M' ? 'selected' : ''; ?>>Masculino</option>
                        <option value="F" <?php echo $socio['sexo'] == 'F' ? 'selected' : ''; ?>>Feminino</option>
                    </select>
                </div>
                <div class="form-check mb-3">
                    <input type="checkbox" id="aposentado" name="aposentado" class="form-check-input" <?php echo ($socio['aposentado'] ? 'checked' : ''); ?>>
                    <label for="aposentado" class="form-check-label">Aposentado</label>
                </div>
                <div class="mb-3" id="data-aposentadoria-group" style="display: none;">
                    <label for="data_aposentadoria" class="form-label">Data de Aposentadoria</label>
                    <input type="date" id="data_aposentadoria" name="data_aposentadoria" class="form-control" value="<?php echo htmlspecialchars($valueDataAposentadoria); ?>">
                </div>
                <div class="mb-3">
                    <label for="email_pessoal" class="form-label">E-mail Pessoal</label>
                    <input type="email" id="email_pessoal" name="email_pessoal" class="form-control" value="<?php echo htmlspecialchars($socio['email_pessoal']); ?>">
                </div>
                <div class="mb-3">
                    <label for="email_empresarial" class="form-label">E-mail Empresarial</label>
                    <input type="email" id="email_empresarial" name="email_empresarial" class="form-control" value="<?php echo htmlspecialchars($socio['email_empresarial']); ?>">
                </div>
                <div class="mb-3">
                    <label for="cargo_id" class="form-label">Cargo</label>
                    <select id="cargo_id" name="cargo_id" class="form-select">
                        <option value="">Selecione um cargo</option>
                        <?php foreach ($cargos as $cargo): ?>
                            <option value="<?php echo $cargo['id']; ?>" <?php echo $socio['cargo_id'] == $cargo['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cargo['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="status_id" class="form-label">Status</label>
                    <select id="status_id" name="status_id" class="form-select">
                        <option value="">Selecione um status</option>
                        <?php foreach ($status as $status_id): ?>
                            <option value="<?php echo $status_id['id']; ?>" <?php echo $socio['status_id'] == $status_id['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($status_id['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="data_associacao" class="form-label">Data de Associação</label>
                    <input type="date" id="data_associacao" name="data_associacao" class="form-control" value="<?php echo $socio['data_associacao'] == '0000-00-00' ? '' : htmlspecialchars($socio['data_associacao']); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="foto" class="form-label">Foto</label>
                    <input type="file" id="foto" name="foto" class="form-control">
                    <?php if (!empty($socio['foto'])): ?>
                        <img src="images/<?php echo htmlspecialchars($socio['foto']); ?>" alt="Foto do Sócio" class="img-thumbnail mt-2" style="max-width: 150px;">
                    <?php endif; ?>
                </div>
                <button type="button" class="btn btn-primary" onclick="goToTab('endereco')">Próximo</button>
            </div>


            <!-- Aba Endereço -->
            <div class="tab-pane fade" id="endereco" role="tabpanel">
                <div class="mb-3 position-relative" style="max-width: 300px;">
                <label for="cep" class="form-label">CEP</label>
                <input type="text" id="cep" name="cep" class="form-control" 
                    value="<?php echo htmlspecialchars($endereco['cep'] ?? ''); ?>" 
                    required maxlength="9" autocomplete="off">
                <!-- Spinner escondido por padrão -->
                <span id="cep-spinner" class="spinner-border spinner-border-sm text-primary" 
                    style="position: absolute; right: 10px; top: 38px; display:none;" 
                    role="status" aria-hidden="true"></span>
            </div>
                <div class="mb-3">
                    <label for="rua" class="form-label">Rua</label>
                    <input type="text" id="rua" name="rua" class="form-control" value="<?php echo htmlspecialchars($endereco['rua'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="numero" class="form-label">Número</label>
                    <input type="text" id="numero" name="numero" class="form-control" value="<?php echo htmlspecialchars($endereco['numero'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="bairro" class="form-label">Bairro</label>
                    <input type="text" id="bairro" name="bairro" class="form-control" value="<?php echo htmlspecialchars($endereco['bairro'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="cidade" class="form-label">Cidade</label>
                    <input type="text" id="cidade" name="cidade" class="form-control" value="<?php echo htmlspecialchars($endereco['cidade'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="estado" class="form-label">Estado</label>
                    <select id="estado" name="estado" class="form-select" required>
                        <?php
                        // Lista de estados brasileiros
                        $estados = [
                            'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 
                            'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 
                            'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'
                        ];
                        foreach ($estados as $estado) {
                            $selected = ($endereco['estado'] ?? '') == $estado ? 'selected' : '';
                            echo "<option value=\"$estado\" $selected>$estado</option>";
                        }
                        ?>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label for="complemento" class="form-label">Complemento</label>
                    <input type="text" id="complemento" name="complemento" class="form-control" value="<?php echo htmlspecialchars($endereco['complemento'] ?? ''); ?>">
                </div>
                <button type="button" class="btn btn-secondary" onclick="goToTab('socio')">Anterior</button>
                <button type="button" class="btn btn-primary" onclick="goToTab('dependentes')">Próximo</button>
            </div>

            <!-- Aba Dependentes -->
            <div class="tab-pane fade" id="tab-dependentes" role="tabpanel" style="position: relative;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="mb-0">Dependentes</h5>
                    <button type="button" class="btn btn-success" id="btn-add-dependente" onclick="depAddCard()">
                    <i class="bi bi-plus-lg"></i> Adicionar Dependente
                    </button>
                </div>
                
<div class="row g-3" id="dep-cards">
        <?php foreach ($dependentes as $dependente): ?>
          <?php
            $foto = $dependente['foto'] ?? '';
            $foto_url = $foto ? "images/dependentes/" . htmlspecialchars($foto) : '';
            $status = strtolower($dependente['status'] ?? 'pendente');
            $badge = $status === 'homologado'
              ? '<span class="badge bg-success">Homologado</span>'
              : ($status === 'reprovado'
                  ? '<span class="badge bg-danger">Reprovado</span>'
                  : '<span class="badge bg-warning text-dark">Pendente</span>');
          ?>
          <div class="col" data-dep-id="<?= (int)$dependente['id'] ?>">
            <div class="card dep-card h-100">
              <div class="card-body d-flex gap-3 align-items-start">
                <div>
                  <?php if ($foto_url): ?>
                    <img src="<?= $foto_url ?>" class="img-thumbnail dep-photo" alt="Foto">
                  <?php else: ?>
                    <span class="text-secondary">Sem foto</span>
                  <?php endif; ?>
                  <input type="hidden" name="dependentes[foto_atual][]" value="<?= htmlspecialchars($foto) ?>">
                  <input type="hidden" name="dependentes[id][]" value="<?= (int)$dependente['id'] ?>">
                  <input type="hidden" name="dependentes[status][]" value="<?= htmlspecialchars($status) ?>">
                  <div class="mt-1" data-docs-slot> 
                      <span class="text-muted small">Verificando documentos...</span> 
                  </div>
                </div>
                <div class="flex-grow-1">
                  <h6 class="mb-1" data-field="nome"><?= htmlspecialchars($dependente['nome']) ?></h6>
                  <div class="text-muted small" data-field="nascimento">Nascimento: <?= !empty($dependente['data_nascimento']) ? date('d/m/Y', strtotime($dependente['data_nascimento'])) : '' ?></div>
                  <div class="text-muted small" data-field="cpf">CPF: <?= htmlspecialchars($dependente['documento']) ?></div>
                  <div class="text-muted small" data-field="parentesco">Parentesco: <?= htmlspecialchars(par_nome($parentescos, $dependente['parentesco'] ?? null)) ?></div>
                  <div class="mt-2"><?= $badge ?></div>
                  <?php if ($status === 'reprovado' && !empty($dependente['motivo_rejeicao'])): ?>
                    <div class="text-danger small mt-1">Motivo: <?= htmlspecialchars($dependente['motivo_rejeicao']) ?></div>
                  <?php endif; ?>
                </div>
                <div class="d-flex flex-column gap-2">
                  <button type="button" class="btn btn-outline-primary btn-sm" title="Editar" onclick="depEnterEditCard(this)">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <button type="button" class="btn btn-outline-danger btn-sm" title="Excluir" onclick="depConfirmDeleteCard(this)">
                    <i class="bi bi-x-lg"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
                
                <button type="button" class="btn btn-secondary" onclick="goToTab('endereco')">Anterior</button>
                <button type="button" class="btn btn-primary" onclick="goToTab('reservas')">Próximo</button>

<!-- Template de Card em edição (novo ou existente) -->
<template id="tpl-dep-edit-card">
  <div class="col">
    <div class="card dep-card h-100">
      <div class="card-body d-flex gap-3 align-items-start">
        <!-- Coluna esquerda: foto + documentos -->
        <div class="dep-left" style="min-width: 200px; flex: 0 0 200px;">
          <div class="text-secondary small mb-1">Foto do dependente</div>
          <span class="text-secondary d-block">Sem foto</span>
          <input type="file" name="dependentes[foto][]" class="form-control mt-2" accept="image/*">
          <input type="hidden" name="dependentes[foto_atual][]" value="">
          <input type="hidden" name="dependentes[id][]" value="">
          <!-- Wrapper exclusivo dos documentos -->
          <div id="dep-docs-wrapper" class="mt-3">
            <div class="text-secondary small mb-1">Documentos comprobatórios</div>
            <input type="file" name="dependentes[documentacao][]" class="form-control mt-1" multiple accept=".pdf,image/*">
            <small class="text-muted d-block">Anexe ao menos um (ex.: certidão de nascimento).</small>
          </div>
        </div>

        <!-- Coluna direita: campos -->
        <div class="flex-grow-1 dep-right">
          <div class="mb-2">
            <label class="form-label mb-1">Nome</label>
            <input type="text" name="dependentes[nome][]" class="form-control" required>
          </div>
          <div class="mb-2">
            <label class="form-label mb-1">Data de Nascimento</label>
            <input type="date" name="dependentes[data_nascimento][]" class="form-control" required>
          </div>
          <div class="mb-2">
            <label class="form-label mb-1">CPF</label>
            <input type="text" name="dependentes[documento][]" class="form-control cpf"
                   pattern="\d{3}\.\d{3}\.\d{3}-\d{2}" placeholder="000.000.000-00" required>
            <div class="invalid-feedback">CPF inválido.</div>
          </div>
          <div class="mb-2">
            <label class="form-label mb-1">Parentesco</label>
            <select name="dependentes[parentesco][]" class="form-select" required>
              <option value="">Selecione</option>
              <?php foreach ($parentescos as $p): ?>
                <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['nome']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="text-muted small mt-1" data-status></div>
        </div>

        <!-- Ações -->
        <div class="d-flex flex-column gap-2">
          <button type="button" class="btn btn-primary" onclick="depSaveCard(this)" title="Salvar">
            <i class="bi bi-floppy"></i>
          </button>
          <button type="button" class="btn btn-outline-secondary btn-sm" onclick="depCancelCard(this)" title="Cancelar">
            <i class="bi bi-arrow-counterclockwise"></i>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>



            </div>

 <!-- Modal: confirmar exclusão de dependente -->
    <div class="modal fade" id="confirmDeleteDepModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header">
          <h6 class="modal-title">Confirmar exclusão</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>
        <div class="modal-body">Tem certeza que deseja excluir este dependente? Esta ação não pode ser desfeita.</div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="button" class="btn btn-danger" id="btn-confirm-delete-dep">Excluir</button>
        </div>
      </div></div>
    </div>

    <!-- Modal: zoom da foto -->
    <div class="modal fade" id="depPhotoModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down modal-lg">
        <div class="modal-content"><div class="modal-body p-0">
          <img id="depPhotoModalImg" src="" alt="Foto do dependente" style="width:100%;height:auto;display:block;">
        </div></div>
      </div>
    </div>

            <!-- Aba Reservas -->
            <div class="tab-pane fade" id="reservas" role="tabpanel">
            <table class="table table-bordered table-striped align-middle" id="reservas-table">
                <thead class="table-light">
                <tr>
                    <th>Tipo</th>
                    <th>Data</th>
                    <th>Hora</th>
                    <th>Título</th>
                    <th>Detalhes</th>
                    <th>Status</th>
                    <th>Criado em</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($reservas_unificadas)): ?>
                    <tr><td colspan="7" class="text-center text-muted">Sem reservas</td></tr>
                <?php else: foreach ($reservas_unificadas as $r): 
                    $tipo = $r['tipo']==='veiculo' ? 'Veículo' : 'Chácara';
                    $dataFmt = !empty($r['data_ref']) ? date('d/m/Y', strtotime($r['data_ref'])) : '';
                    $horaFmt = !empty($r['hora_ref']) ? substr($r['hora_ref'],0,5) : '';
                    $titulo  = htmlspecialchars($r['titulo'] ?? '');
                    $status  = htmlspecialchars($r['status'] ?? 'pendente');
                    $criado  = !empty($r['criado_em']) ? htmlspecialchars($r['criado_em']) : '';

                    // Detalhes: para veículo, mostra passageiro/acompanha/telefone; para chácara, deixa vazio ou personalize
                    $detalhes = '';
                    if ($r['tipo']==='veiculo') {
                    $pass = ($r['passageiro_tipo']==='dependente' && !empty($r['dependente_nome']))
                            ? ('Dependente: '.htmlspecialchars($r['dependente_nome']).(!empty($r['dependente_parentesco'])?' ('.htmlspecialchars($r['dependente_parentesco']).')':''))
                            : 'Sócio (titular)';
                    $acom = is_null($r['acompanhantes']) ? '' : (' • Qtd: '.(1 + (int)$r['acompanhantes']));
                    $tel  = !empty($r['telefone_contato']) ? (' • Tel: '.htmlspecialchars($r['telefone_contato'])) : '';
                    $detalhes = $pass.$acom.$tel;
                    } else {
                    $detalhes = ''; // opcional: traga nr de pessoas/observações se houver na tabela de chácara
                    }
                ?>
                    <tr>
                    <td><?= $tipo ?></td>
                    <td><?= $dataFmt ?></td>
                    <td><?= $horaFmt ?></td>
                    <td><?= $titulo ?></td>
                    <td><?= $detalhes ?></td>
                    <td><?= ucfirst($status) ?></td>
                    <td><?= $criado ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-secondary" onclick="goToTab('dependentes')">Anterior</button>
                <button type="button" class="btn btn-primary" onclick="goToTab('historico')">Próximo</button>
            </div>
            </div>

            
            <div class="tab-pane fade" id="historico" role="tabpanel">
                <h5 class="mb-3">Histórico de Status</h5>
                <table class="table table-sm table-bordered">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Motivo</th>
                            <th>Data</th>
                            <th>Alterado por</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    // Supondo que você já tem $socio_id carregado
                    $logs = $conn->query("
                        SELECT ls.*, s.nome AS status_nome, u.username AS usuario_nome 
                        FROM log_status_socio ls
                        JOIN status s ON s.id = ls.status_id
                        LEFT JOIN usuarios u ON u.id = ls.usuario_id
                        WHERE ls.socio_id = $socio_id
                        ORDER BY ls.data_status DESC, ls.created_at DESC
                    ");
                    while ($log = $logs->fetch_assoc()):
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($log['status_nome']) ?></td>
                            <td><?= htmlspecialchars($log['motivo']) ?></td>
                            <td><?= date('d/m/Y', strtotime($log['data_status'])) ?></td>
                            <td><?= htmlspecialchars($log['usuario_nome'] ?: '---') ?></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
                <button type="button" class="btn btn-secondary" onclick="goToTab('reservas')">Anterior</button>
                <button type="button" class="btn btn-primary" onclick="goToTab('telefone')">Próximo</button>
            
            </div>
            
            <div class="tab-pane fade" id="telefone" role="tabpanel" aria-labelledby="telefone-tab">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="mb-0">Telefones</h5>
                    <button type="button" class="btn btn-success" id="btn-add-phone" onclick="addPhoneField()">
                    <i class="bi bi-plus-lg"></i> Adicionar Telefone
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                    <thead>
                        <tr><th style="width:50%">Número</th><th style="width:30%">Tipo</th><th style="width:20%">Ações</th></tr>
                    </thead>
                    <tbody id="phones-tbody">
                        <?php foreach ($telefones as $tel): ?>
                        <tr data-id="<?= (int)$tel['id'] ?>">
                            <td><?= htmlspecialchars($tel['numero']) ?></td>
                            <td><?= htmlspecialchars(ucfirst($tel['tipo'])) ?></td>
                            <td>
                            <button type="button" class="btn btn-outline-danger btn-sm btn-del-phone">Excluir</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    </table>
                </div>

                <!-- Template de linha de edição de telefone -->
                <template id="tpl-phone-row">
                    <tr class="phone-edit-row">
                    <td>
                        <input type="text" class="form-control tel-mask" name="numero" placeholder="(41) 99999-9999" required>
                    </td>
                    <td>
                        <select class="form-select" name="tipo" required>
                        <option value="">Selecione</option>
                        <option value="residencial">Residencial</option>
                        <option value="celular">Celular</option>
                        <option value="comercial">Comercial</option>
                        </select>
                    </td>
                    <td class="text-nowrap">
                        <button type="button" class="btn btn-primary btn-save-phone">Salvar</button>
                        <button type="button" class="btn btn-outline-secondary btn-cancel-phone">Cancelar</button>
                    </td>
                    </tr>
                </template>
                </div>
        </div>
    </form>
    
</div>

<div class="modal fade" id="modalDocsDep" tabindex="-1" aria-labelledby="modalDocsDepLabel" aria-hidden="true"> <div class="modal-dialog modal-lg modal-dialog-scrollable"> <div class="modal-content"> <div class="modal-header"> <h5 class="modal-title" id="modalDocsDepLabel">Documentos do dependente</h5> <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button> </div> <div class="modal-body"> <div id="docsDepList" class="row g-3"></div> <hr class="my-3"> <div id="docsUploadWrapper" class="mb-3 d-none"> <form id="formUploadDocs"> <div class="row g-2 align-items-end"> <div class="col-md-8"> <label class="form-label small mb-1">Anexar novos documentos</label> <input type="file" id="novosDocs" name="documentos[]" class="form-control" multiple accept=".pdf,image/*"> <div class="form-text">PDF, JPG, PNG, WEBP, GIF. Máx. 5MB por arquivo.</div> </div> <div class="col-md-4"> <button type="button" class="btn btn-primary w-100" id="btnUploadDocs">Enviar</button> </div> </div> <input type="hidden" name="dependente_id" id="uploadDepId" value=""> </form> <div id="docsUploadMsg" class="small mt-2"></div> </div> </div> </div> </div> </div>


<div id="dep-saving-overlay" class="position-absolute top-0 start-0 w-100 h-100 d-none" style="background: rgba(255,255,255,0.7); z-index: 1055; display:flex; align-items:center; justify-content:center;"> <div class="text-center"> <div class="spinner-border text-primary" role="status" aria-hidden="true"></div> <div class="mt-2 text-primary">Salvando dependente...</div> </div> </div>


<script>


const depSnapshots = new WeakMap();

    function goToTab(tabId) {
    var tabBtn = document.querySelector(`#${tabId}-tab`);
    if (tabBtn) {
        var tabInstance = new bootstrap.Tab(tabBtn);
        tabInstance.show();
    }
}


    
    function addPhoneField() {
        const phoneFields = document.querySelector('#phone-fields');
        const newField = document.createElement('div');
        newField.className = 'mb-3 phone-group';
        newField.innerHTML = `
            <div class="row align-items-center">
                <div class="col-md-8">
                    <input type="text" name="telefones[numero][]" 
                                        class="form-control tel-mask" 
                                        maxlength="15" 
                                        pattern="\(?\d{2}\)?\s?\d{4,5}-\d{4}" 
                                        placeholder="(99) 99999-9999" required>
                </div>
                <div class="col-md-3">
                    <select name="telefones[tipo][]" class="form-select" required>
                        <option value="residencial">Residencial</option>
                        <option value="celular">Celular</option>
                        <option value="comercial">Comercial</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-danger" onclick="this.closest('.phone-group').remove()">X</button>
                </div>
            </div>
        `;
        phoneFields.appendChild(newField);
    }

    function removeRow(botao) {
        const linha = botao.closest('tr');
        // Procura o input hidden do id na linha
        const inputId = linha.querySelector('input[name="dependentes[id][]"]');
        const dependenteId = inputId ? inputId.value : null;

        
        if (!dependenteId) {
            // Ainda não foi salvo no banco, só remove da tela
            linha.remove();
            return;
        }

        // Confirmação opcional
        if (!confirm('Tem certeza que deseja excluir este dependente?')) return;

        // Envia AJAX para excluir do servidor
        fetch('modules/ajax_delete_dependente.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + encodeURIComponent(dependenteId)
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                linha.remove();
            } else {
                alert('Erro ao excluir dependente: ' + (data.message || ''));
            }
        })
        .catch(() => {
            alert('Erro ao excluir dependente!');
        });
    }


function mascaraTelefone(input) {
    let v = input.value.replace(/\D/g, '');
    if (v.length > 11) v = v.slice(0,11);

    if (v.length > 10) { // Celular: (99) 99999-9999
        v = v.replace(/^(\d{2})(\d{5})(\d{4}).*/, '($1) $2-$3');
    } else if (v.length > 6) { // Fixo: (99) 9999-9999 (8 dígitos)
        v = v.replace(/^(\d{2})(\d{4})(\d{0,4}).*/, '($1) $2-$3');
    } else if (v.length > 2) {
        v = v.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
    } else {
        v = v.replace(/^(\d*)/, '($1');
    }
    input.value = v;
}

// Aplica em inputs já existentes e futuros
document.addEventListener('input', function(e) {
    if (e.target.classList.contains('tel-mask')) {
        mascaraTelefone(e.target);
    }
});


// Função para ativar/desativar campos de endereço
function setCamposEnderecoDisabled(disabled) {
    document.getElementById('rua').disabled = disabled;
    document.getElementById('bairro').disabled = disabled;
    document.getElementById('cidade').disabled = disabled;
    document.getElementById('estado').disabled = disabled;
    // document.getElementById('numero').disabled = disabled; // geralmente o número não vem do CEP, pode deixar enabled
    // document.getElementById('complemento').disabled = disabled;
}

// Máscara de CEP (formato 00000-000)
function mascaraCEP(input) {
    let v = input.value.replace(/\D/g, '').slice(0,8);
    if (v.length > 5) input.value = v.slice(0,5) + '-' + v.slice(5);
    else input.value = v;
}

document.getElementById('cep').addEventListener('input', function() {
    mascaraCEP(this);
});

document.getElementById('cep').addEventListener('blur', function() {
    let cep = this.value.replace(/\D/g, '');
    if (cep.length !== 8) return;

    // Mostra spinner e desabilita campos
    document.getElementById('cep-spinner').style.display = 'inline-block';
    setCamposEnderecoDisabled(true);

    fetch('https://viacep.com.br/ws/' + cep + '/json/')
        .then(response => response.json())
        .then(data => {
            if (!data.erro) {
                document.getElementById('rua').value = data.logradouro || '';
                document.getElementById('bairro').value = data.bairro || '';
                document.getElementById('cidade').value = data.localidade || '';
                document.getElementById('estado').value = data.uf || '';
            } else {
                limpaCamposEndereco();
                alert('CEP não encontrado!');
            }
        })
        .catch(() => {
            limpaCamposEndereco();
            alert('Erro ao buscar CEP!');
        })
        .finally(() => {
            // Esconde spinner e reabilita campos
            document.getElementById('cep-spinner').style.display = 'none';
            setCamposEnderecoDisabled(false);
        });
});

function limpaCamposEndereco() {
    document.getElementById('rua').value = '';
    document.getElementById('bairro').value = '';
    document.getElementById('cidade').value = '';
    document.getElementById('estado').value = '';
}

// Função para mostrar/ocultar a data de aposentadoria
function toggleAposentadoria() {
    const cb = document.getElementById('aposentado');
    const group = document.getElementById('data-aposentadoria-group');
    const input = document.getElementById('data_aposentadoria');
    if (cb.checked) {
        group.style.display = '';
        input.required = true;
    } else {
        group.style.display = 'none';
        input.value = '';
        input.required = false;
    }
}

function validaCPF(cpf) {
    cpf = cpf.replace(/[^\d]+/g, '');
    if (cpf.length !== 11 || !!cpf.match(/(\d)\1{10}/)) return false;
    let soma = 0;
    for (let i = 1; i <= 9; i++) soma += parseInt(cpf[i-1]) * (11 - i);
    let resto = (soma * 10) % 11;
    if (resto === 10 || resto === 11) resto = 0;
    if (resto !== parseInt(cpf[9])) return false;
    soma = 0;
    for (let i = 1; i <= 10; i++) soma += parseInt(cpf[i-1]) * (12 - i);
    resto = (soma * 10) % 11;
    if (resto === 10 || resto === 11) resto = 0;
    if (resto !== parseInt(cpf[10])) return false;
    return true;
}

var cpfField = document.getElementById('cpf');

cpfField.addEventListener('blur', function() {
    if (this.value.trim() === "") {
        this.classList.remove('is-invalid');
        return;
    }
    if (!validaCPF(this.value)) {
        this.classList.add('is-invalid');
    } else {
        this.classList.remove('is-invalid');
    }
});

// Máscara dinâmica para CPF (formato: 999.999.999-99)
document.getElementById('cpf').addEventListener('input', function(e) {
    let v = this.value.replace(/\D/g, '').slice(0, 11); // apenas números, máximo 11
    if (v.length > 9)
        v = v.replace(/^(\d{3})(\d{3})(\d{3})(\d{0,2})/, "$1.$2.$3-$4");
    else if (v.length > 6)
        v = v.replace(/^(\d{3})(\d{3})(\d{0,3})/, "$1.$2.$3");
    else if (v.length > 3)
        v = v.replace(/^(\d{3})(\d{0,3})/, "$1.$2");
    this.value = v;
});

// Evento ao carregar a página
document.addEventListener('DOMContentLoaded', function() {
    toggleAposentadoria();
    document.getElementById('aposentado').addEventListener('change', toggleAposentadoria);
      bindPhonesOnce();
});

// Utils usadas no render após salvar dependente
function escapeHtml(str) {
  if (str == null) return '';
  return String(str)
    .replace(/&/g,'&amp;')
    .replace(/</g,'&lt;')
    .replace(/>/g,'&gt;')
    .replace(/"/g,'&quot;')
    .replace(/'/g,'&#39;');
}

function formatarData(iso) {
  // aceita YYYY-MM-DD ou YYYY-MM-DDTHH:mm:ss
  if (!iso) return '';
  const m = String(iso).match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (!m) return escapeHtml(iso);
  return `${m[3]}/${m[2]}/${m[1]}`;
}

// Toast Bootstrap 5
function showToast(message, type = 'success', delayMs = 4000) {
  try {
    const container = document.getElementById('toast-container') || (function(){
      const c = document.createElement('div');
      c.id = 'toast-container';
      c.className = 'toast-container position-fixed top-0 end-0 p-3';
      c.style.zIndex = '1080';
      document.body.appendChild(c);
      return c;
    })();

    const bgMap = {
      success: 'text-bg-success',
      danger: 'text-bg-danger',
      warning: 'text-bg-warning',
      info: 'text-bg-info',
      primary: 'text-bg-primary',
      secondary: 'text-bg-secondary',
      light: 'text-bg-light',
      dark: 'text-bg-dark'
    };
    const klass = bgMap[type] || bgMap.success;

    const wrapper = document.createElement('div');
    wrapper.className = `toast align-items-center ${klass} border-0`;
    wrapper.setAttribute('role', 'alert');
    wrapper.setAttribute('aria-live', 'assertive');
    wrapper.setAttribute('aria-atomic', 'true');

    wrapper.innerHTML = `
      <div class="d-flex">
        <div class="toast-body">${escapeHtml(message)}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fechar"></button>
      </div>
    `;

    container.appendChild(wrapper);

    if (window.bootstrap && bootstrap.Toast) {
      const toast = new bootstrap.Toast(wrapper, { delay: delayMs, autohide: true });
      toast.show();
      wrapper.addEventListener('hidden.bs.toast', () => wrapper.remove());
    } else {
      alert(message);
      wrapper.remove();
    }
  } catch (e) {
    alert(message);
  }
}

function mascaraCPF(input) {
    let v = input.value.replace(/\D/g, '');
    if (v.length > 11) v = v.slice(0, 11);
    v = v.replace(/(\d{3})(\d)/, "$1.$2");
    v = v.replace(/(\d{3})(\d)/, "$1.$2");
    v = v.replace(/(\d{3})(\d{1,2})$/, "$1-$2");
    input.value = v;
}

</script>


<script>

// Mapa de parentescos para uso no JS
const DEP_PARENTESCOS = (function(){
  const m = {};
  <?php foreach ($parentescos as $p): ?>
    m["<?= (int)$p['id'] ?>"] = "<?= htmlspecialchars($p['nome']) ?>";
  <?php endforeach; ?>
  return m;
})();

// ===== Zoom da foto por clique =====
document.addEventListener('click', function(e){
  const img = e.target.closest('img.dep-photo'); if (!img) return;
  const modalImg = document.getElementById('depPhotoModalImg'); modalImg.src = img.src;
  bootstrap.Modal.getOrCreateInstance(document.getElementById('depPhotoModal')).show();
});

// ===== Dependentes: Cards =====
function depAddCard(){
  const container = document.getElementById('dep-cards');
  const tpl = document.getElementById('tpl-dep-edit-card');
  const node = tpl.content.querySelector('.col').cloneNode(true);
  container.prepend(node);
  document.getElementById('btn-add-dependente').disabled = true;
}

function depEnterEditCard(btn) {
  const col = btn.closest('.col') || btn.closest('[class*="col-"]');
  const card = btn.closest('.dep-card');
  if (!card) return;

  // 1) Snapshot do estado original
  const snap = snapshotFromReadCard(card);
  if (col) setSnapshot(col, snap);

  // 2) Template de edição
  const tpl = document.getElementById('tpl-dep-edit-card');
  if (!tpl || !tpl.content) { console.error('Template #tpl-dep-edit-card não encontrado.'); return; }
  const tcol = tpl.content.querySelector('.col');
  if (!tcol) { console.error('Template sem .col.'); return; }
  const node = tcol.cloneNode(true);

  // 3) Preenche APENAS a partir do snapshot
  const id = snap.id ? String(snap.id) : '';
  const fotoAtual = snap.foto || '';
  const nome = snap.nome || '';
  const dataISO = snap.data_nascimento || '';
  const documento = snap.documento || '';
  const parentescoId = snap.parentesco || '';

  const body = node.querySelector('.card-body');
  const leftCol = body?.querySelector('.dep-left');   // coluna esquerda (foto + docs)
  const rightCol = body?.querySelector('.dep-right'); // coluna direita (campos)

  // FOTO: remover placeholder e injetar miniatura; garantir hiddens
  if (leftCol) {
    // Remove apenas o placeholder "Sem foto" deste bloco
    const semFoto = Array.from(leftCol.querySelectorAll('.text-secondary'))
      .find(el => /sem foto/i.test((el.textContent || '')));
    if (semFoto) semFoto.remove();

    if (fotoAtual) {
      const img = document.createElement('img');
      img.className = 'img-thumbnail dep-photo mb-2';
      img.alt = 'Foto';
      // Ajuste o caminho conforme a localização desta página
      img.src = (fotoAtual.startsWith('dep_') || /\.(png|jpe?g|webp|gif)$/i.test(fotoAtual))
        ? `images/dependentes/${escapeHtml(fotoAtual)}`
        : escapeHtml(fotoAtual);
      leftCol.insertBefore(img, leftCol.firstChild);
    }

    // hidden foto_atual
    let hFoto = leftCol.querySelector('input[name="dependentes[foto_atual][]"]');
    if (!hFoto) { hFoto = document.createElement('input'); hFoto.type = 'hidden'; hFoto.name = 'dependentes[foto_atual][]'; leftCol.appendChild(hFoto); }
    hFoto.value = fotoAtual;

    // hidden id (CRÍTICO)
    let hId = leftCol.querySelector('input[name="dependentes[id][]"]');
    if (!hId) { hId = document.createElement('input'); hId.type = 'hidden'; hId.name = 'dependentes[id][]'; leftCol.appendChild(hId); }
    hId.value = id;
  }

  // CAMPOS (coluna direita)
  if (rightCol) {
    const nomeEl = rightCol.querySelector('input[name="dependentes[nome][]"]');
    if (nomeEl) nomeEl.value = nome;

    const dt = rightCol.querySelector('input[name="dependentes[data_nascimento][]"]');
    if (dt) dt.value = dataISO;

    const cpf = rightCol.querySelector('input[name="dependentes[documento][]"]');
    if (cpf) cpf.value = documento;

    const sel = rightCol.querySelector('select[name="dependentes[parentesco][]"]');
    if (sel && parentescoId) sel.value = String(parentescoId);

    // Regras quando homologado (bloqueios de campos)
    const isHomologado = /homologado/i.test(snap.status_html || '');
    if (isHomologado) {
      if (dt) dt.readOnly = true;
      if (cpf) cpf.readOnly = true;
      if (sel) sel.disabled = true;
      const statusHint = node.querySelector('[data-status]');
      if (statusHint) statusHint.textContent = 'Alguns dados não podem ser alterados após homologação.';
    }

    // DOCUMENTOS: usar wrapper específico, sem afetar a foto
    const docsWrap = leftCol?.querySelector('#dep-docs-wrapper');
    if (docsWrap) {
      if (/homologado/i.test(snap.status_html || '')) {
        docsWrap.classList.add('d-none');
        // Limpar input (opcional)
        const inputDocs = docsWrap.querySelector('input[type="file"][name="dependentes[documentacao][]"]');
        try { if (inputDocs) inputDocs.value = ''; } catch(_) {}
      } else {
        docsWrap.classList.remove('d-none');
      }
    }
  }

  // 4) Replace do .col e copiar snapshot para o novo .col
  if (col) {
    col.replaceWith(node);
    // Copiar snapshot e depId para o NOVO .col (node)
    try {
      node.dataset.depSnapshot = JSON.stringify(snap);
      node.dataset.depId = snap.id || '';
    } catch(_) {}
  } else {
    // Fallback: substitui apenas o card atual
    card.closest('.card')?.replaceWith(node.firstElementChild);
  }
}



// Prévia da foto ao escolher arquivo
document.addEventListener('change', function(e){
  const fileInput = e.target.closest('input[type="file"][name="dependentes[foto][]"]'); if (!fileInput) return;
  const file = fileInput.files?.[0]; if (!file) return;
  if (!/^image\//.test(file.type)) { showToast('Selecione uma imagem válida.','danger'); return; }
  if (file.size > 5*1024*1024) { showToast('A imagem deve ter no máximo 5 MB.','danger'); return; }
  const card = fileInput.closest('.dep-card'); if (!card) return;
  const reader = new FileReader();
  reader.onload = (ev)=>{
    let img = card.querySelector('img.dep-photo');
    const box = fileInput.parentElement;
    if (!img) {
      const sem = box.querySelector('.text-secondary'); if (sem) sem.remove();
      img = document.createElement('img'); img.className='img-thumbnail dep-photo'; img.alt='Prévia da foto';
      box.insertBefore(img, fileInput);
    }
    img.src = ev.target.result;
  };
  reader.readAsDataURL(file);
});

function renderReadCard(data){
  const col = document.createElement('div');
  col.className = 'col';
  col.dataset.depId = data.id || '';

  const parNome = DEP_PARENTESCOS[String(data.parentesco||'')] || '';
  const fotoHTML = data.foto_url
    ? `<img src="${escapeHtml(data.foto_url)}" class="img-thumbnail dep-photo mb-2" alt="Foto">`
    : `<span class="text-secondary mb-2 d-block">Sem foto</span>`;

  col.innerHTML = `
    <div class="card dep-card h-100">
      <div class="card-body d-flex gap-3 align-items-start">
        <div class="text-center" style="min-width:160px;">
          ${fotoHTML}
          <input type="hidden" name="dependentes[foto_atual][]" value="${escapeHtml(data.foto || '')}">
          ${data.id ? `<input type="hidden" name="dependentes[id][]" value="${escapeHtml(String(data.id))}">` : ''}
          <div class="mt-1" data-docs-slot>
            <span class="text-muted small">Verificando documentos...</span>
          </div>
        </div>
        <div class="flex-grow-1">
          <h6 class="mb-1" data-field="nome">${escapeHtml(data.nome || '')}</h6>
          <div class="text-muted small" data-field="nascimento">
            Nascimento: ${data.data_nascimento ? escapeHtml(formatarData(data.data_nascimento)) : ''}
          </div>
          <div class="text-muted small" data-field="cpf">
            CPF: ${escapeHtml(data.documento || '')}
          </div>
          <div class="text-muted small" data-field="parentesco">
            Parentesco: ${escapeHtml(parNome)}
          </div>
          <div class="mt-2">${data.status_html || '<span class="badge bg-warning text-dark">Pendente</span>'}</div>
        </div>
        <div class="d-flex flex-column gap-2">
          <button type="button" class="btn btn-outline-primary btn-sm" title="Editar" >
            <i class="bi bi-pencil"></i>
          </button>
          <button type="button" class="btn btn-outline-danger btn-sm" title="Excluir">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>
      </div>
    </div>`;

  // Liga eventos sem inline
  const [btnEdit, btnDel] = col.querySelectorAll('.d-flex.flex-column.gap-2 > button');
  if (btnEdit) btnEdit.addEventListener('click', () => depEnterEditCard(btnEdit));
  if (btnDel)  btnDel.addEventListener('click',  () => depConfirmDeleteCard(btnDel));

  // Preenche o slot de documentos assim que o card for montado
  queueMicrotask(() => {
    if (data.id) preencherDocsSlot(col, data.id);
  });

  return col;
}



function depCancelCard(btn) {
  const editCard = btn.closest('.dep-card');
  const parentCard = editCard?.closest('.card');
  let col = editCard?.closest('.col') || editCard?.closest('[class*="col-"]');

  let depId = editCard?.querySelector('input[name="dependentes[id][]"]')?.value || '';
  depId = depId ? String(depId) : '';

  let snap = col ? getSnapshot(col) : null;

  // Se é novo (sem id), remover card
  if (!depId) {
    if (col) col.remove();
    else parentCard?.remove();
    const addBtn = document.getElementById('btn-add-dependente'); if (addBtn) addBtn.disabled = false;
    return;
  }

  // Tenta achar o .col original pelo data-dep-id, caso tenha se perdido
  if (!snap && depId) {
    const container = document.getElementById('dep-cards') || document.querySelector('#dep-cards');
    if (container) {
      const guess = container.querySelector(`.col[data-dep-id="${CSS.escape(depId)}"]`);
      if (guess) { col = guess; snap = getSnapshot(col); }
    }
  }

  if (!snap) {
    // Fallback mínimo se snapshot não foi encontrado
    const fallback = {
      id: Number(depId),
      foto: editCard.querySelector('input[name="dependentes[foto_atual][]"]')?.value || '',
      foto_url: '',
      nome: editCard.querySelector('input[name="dependentes[nome][]"]')?.value || '',
      data_nascimento: editCard.querySelector('input[name="dependentes[data_nascimento][]"]')?.value || '',
      documento: editCard.querySelector('input[name="dependentes[documento][]"]')?.value || '',
      parentesco: editCard.querySelector('select[name="dependentes[parentesco][]"]')?.value || '',
      status_html: '<span class="badge bg-warning text-dark">Pendente</span>'
    };
    const readCol = renderReadCard(fallback);
    if (col) col.replaceWith(readCol);
    else parentCard?.replaceWith(readCol.firstElementChild);
    return;
  }

  const readCol = renderReadCard(snap);
  readCol.dataset.depSnapshot = JSON.stringify(snap);
  if (col) col.replaceWith(readCol);
  else parentCard?.replaceWith(readCol.firstElementChild);
}


function showDepSavingOverlay(show=true) {
  const ov = document.getElementById('dep-saving-overlay');
  if (!ov) return;
  ov.classList.toggle('d-none', !show);
}


function depSaveCard(btn){
  const col = btn.closest('.col');
  const card = btn.closest('.dep-card');
  if (!card || !col) return;

  const inputs = card.querySelectorAll('input, select');
  let valido = true;

  // Validação
  inputs.forEach(inp => {
    inp.classList.remove('is-invalid');
    if (inp.hasAttribute('required')) {
      if (inp.type === 'file') {
        if (!inp.files || inp.files.length === 0) { valido = false; inp.classList.add('is-invalid'); }
      } else {
        if (!String(inp.value || '').trim()) { valido = false; inp.classList.add('is-invalid'); }
      }
    }
    if (inp.classList.contains('cpf') && typeof validaCPF === 'function') {
      const v = String(inp.value || '').trim();
      if (v && !validaCPF(v)) { valido = false; inp.classList.add('is-invalid'); }
    }
  });
  if (!valido) { showToast('Verifique os campos obrigatórios/CPF.','danger'); return; }

  const fd = new FormData();
  const socioId = document.querySelector('input[name="id"]')?.value || '';
  fd.append('socio_id', socioId);

  // Campos não-arquivo (inclui hidden id/foto_atual)
  inputs.forEach(inp => {
    if (inp.type !== 'file' && inp.name) {
      fd.append(inp.name, inp.value);
    }
  });

  // FOTO — aceitar tanto name="foto" quanto "dependentes[foto][]"
  const fotoInputs = [
    ...card.querySelectorAll('input[type="file"][name="foto"]'),
    ...card.querySelectorAll('input[type="file"][name="dependentes[foto][]"]')
  ];
  for (const f of fotoInputs) {
    if (f.files && f.files[0]) {
      fd.append(f.name || 'foto', f.files[0]); // preserva o name
      break; // uma foto
    }
  }

  // DOCUMENTOS — aceitar "dependentes[documentacao][]" e "documentacao[]"
  const docsInputs = [
    ...card.querySelectorAll('input[type="file"][name="dependentes[documentacao][]"]'),
    ...card.querySelectorAll('input[type="file"][name="documentacao[]"]')
  ];
  for (const di of docsInputs) {
    if (di.files && di.files.length) {
      for (const file of di.files) {
        fd.append(di.name, file); // preserva o name
      }
    }
  }

  // CSRF, se existir
  const csrf = document.querySelector('input[name="csrf_token"]')?.value || '';
  if (csrf) fd.append('csrf_token', csrf);

  // Preserva o status existente (se houver badge no card em leitura anterior no snapshot)
  const prevBadgeHtml = col.dataset?.depSnapshot ? (JSON.parse(col.dataset.depSnapshot || '{}').status_html || '') : '';
  const fallbackStatusHtml = prevBadgeHtml || '<span class="badge bg-warning text-dark">Pendente</span>';


  
const dependentesTab = document.getElementById('tab-dependentes');
if (dependentesTab) 
    dependentesTab.style.pointerEvents = 'none';
showDepSavingOverlay(true);
btn.disabled = true;

  fetch('modules/ajax_save_dependente.php', { method:'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      if (!data || !data.success) throw new Error(data?.message || 'Falha ao salvar dependente.');
      showToast(data.message || 'Dependente salvo.','success');

      const dataSnap = {
        id: data.dependente_id,
        foto: data.foto || '',
        foto_url: data.foto_url || '',
        nome: data.nome || '',
        data_nascimento: data.data_nascimento || '',
        documento: data.documento || '',
        parentesco: data.parentesco || '',
        status_html: data.status_html || fallbackStatusHtml
      };

      const readCol = renderReadCard(dataSnap);
      // mantém snapshot para cancelamentos/edições futuras
      if (readCol) readCol.dataset.depSnapshot = JSON.stringify(dataSnap);
      col.replaceWith(readCol);

      const addBtn = document.getElementById('btn-add-dependente');
      if (addBtn) addBtn.disabled = false;
    })
    .catch(err => {
      console.error('[dep] save error', err);
      showToast(err.message || 'Erro ao salvar dependente.','danger');
    })
    .finally(() => { 
      btn.disabled = false;
      if (dependentesTab) dependentesTab.style.pointerEvents = '';
        showDepSavingOverlay(false);
    });
}


function depConfirmDeleteCard(btn){
  const col = btn.closest('.col'); if (!col) return;
  col.setAttribute('data-pending-delete','1');
  const modalEl = document.getElementById('confirmDeleteDepModal');
  const confirmBtn = document.getElementById('btn-confirm-delete-dep');
  const newConfirmBtn = confirmBtn.cloneNode(true);
  confirmBtn.parentNode.replaceChild(newConfirmBtn, confirmBtn);
  newConfirmBtn.addEventListener('click', function(){ depDeleteCard(col); });
  bootstrap.Modal.getOrCreateInstance(modalEl).show();
}

function depDeleteCard(ctx){
  const col = ctx.closest?.('.col') || ctx; if (!col) { showToast('Contexto inválido.','danger'); return; }
  const id = col.dataset?.depId || col.querySelector('input[name="dependentes[id][]"]')?.value || '';
  if (!id) { showToast('ID inválido.','danger'); return; }
  const fd = new FormData(); fd.append('id', id);
  const csrf = document.querySelector('input[name="csrf_token"]')?.value||''; if (csrf) fd.append('csrf_token', csrf);

  const modalEl = document.getElementById('confirmDeleteDepModal');
  const confirmBtn = modalEl?.querySelector('#btn-confirm-delete-dep'); if (confirmBtn) confirmBtn.disabled = true;

  fetch('modules/ajax_delete_dependente.php', { method:'POST', body: fd })
    .then(r=>r.json()).then(data=>{
      if (!data || !data.success) throw new Error(data?.message || 'Falha ao excluir.');
      showToast('Dependente excluído.','success');
      if (modalEl) bootstrap.Modal.getOrCreateInstance(modalEl).hide();
      col.remove();
      const addBtn = document.getElementById('btn-add-dependente'); if (addBtn) addBtn.disabled = false;
    }).catch(err=>{
      console.error('[dep] delete error', err); showToast(err.message || 'Erro ao excluir.','danger');
    }).finally(()=>{ if (confirmBtn) confirmBtn.disabled = false; col.removeAttribute('data-pending-delete'); });
}

// ===== Telefones =====
let phonesBound = false;
function bindPhonesOnce(){
  if (phonesBound) return; phonesBound = true;
  const tbody = document.getElementById('phones-tbody');
  if (!tbody) { phonesBound = false; return; } // se a aba ainda não foi renderizada

  tbody.addEventListener('click', function(e){
    const btnSave = e.target.closest('.btn-save-phone');
    const btnCancel = e.target.closest('.btn-cancel-phone');
    const btnDel = e.target.closest('.btn-del-phone');
    if (btnSave) { e.preventDefault(); savePhoneRow(btnSave.closest('tr')); }
    if (btnCancel) { e.preventDefault(); cancelPhoneRow(btnCancel.closest('tr')); }
    if (btnDel) { e.preventDefault(); deletePhoneRow(btnDel.closest('tr')); }
  });
}


document.addEventListener('shown.bs.tab', function(ev){
  if (ev.target?.id === 'telefone-tab') bindPhonesOnce();
});


function addPhoneField(){
  const tbody = document.getElementById('phones-tbody'); const tpl = document.getElementById('tpl-phone-row');
  const tr = tpl.content.querySelector('tr').cloneNode(true);
  tbody.prepend(tr);
  // máscara opcional
}

function cancelPhoneRow(tr){ if (!tr) return; tr.remove(); }

function savePhoneRow(tr){
  if (!tr) return;
  const numero = tr.querySelector('input[name="numero"]')?.value?.trim() || '';
  const tipo = tr.querySelector('select[name="tipo"]')?.value || '';
  if (!numero || !tipo) { showToast('Informe número e tipo.','danger'); return; }

  const fd = new FormData();
  fd.append('socio_id', document.querySelector('input[name="id"]').value);
  fd.append('numero', numero);
  fd.append('tipo', tipo);
  const csrf = document.querySelector('input[name="csrf_token"]')?.value||''; if (csrf) fd.append('csrf_token', csrf);

  const btn = tr.querySelector('.btn-save-phone'); if (btn) btn.disabled = true;

  fetch('modules/salvar_telefone.php', { method:'POST', body: fd })
    .then(r=>r.json()).then(data=>{
      if (!data || !data.ok) throw new Error(data?.message || 'Falha ao salvar telefone.');
      showToast(data.message || 'Telefone salvo.','success');
      // Render leitura
      const read = document.createElement('tr');
      read.dataset.id = data.data?.id || '';
      read.innerHTML = `
        <td>${escapeHtml(data.data?.numero || numero)}</td>
        <td>${escapeHtml((data.data?.tipo || tipo).charAt(0).toUpperCase() + (data.data?.tipo || tipo).slice(1))}</td>
        <td><button type="button" class="btn btn-outline-danger btn-sm btn-del-phone">Excluir</button></td>`;
      tr.replaceWith(read);
    }).catch(err=>{
      console.error('[fone] save error', err); showToast(err.message || 'Erro ao salvar telefone.','danger');
    }).finally(()=>{ if (btn) btn.disabled = false; });
}

function deletePhoneRow(tr){
  if (!tr) return;
  const id = tr.dataset.id || '';
  if (!id) { showToast('ID inválido.','danger'); return; }
  const fd = new FormData(); fd.append('id', id);
  const csrf = document.querySelector('input[name="csrf_token"]')?.value||''; if (csrf) fd.append('csrf_token', csrf);

  fetch('modules/excluir_telefone.php', { method:'POST', body: fd })
    .then(r=>r.json()).then(data=>{
      if (!data || !data.ok) throw new Error(data?.message || 'Falha ao excluir telefone.');
      showToast('Telefone excluído.','success'); tr.remove();
    }).catch(err=>{
      console.error('[fone] del error', err); showToast(err.message || 'Erro ao excluir telefone.','danger');
    });
}

// Prevenir Enter submeter form na linha de edição de telefone
document.getElementById('telefone')?.addEventListener('keydown', function(e){
  if (e.key === 'Enter' && e.target.closest('.phone-edit-row')) e.preventDefault();
});
</script>

<script>
// Utils

function getPlainStatusFromColById(dependenteId) {
  const col = document.querySelector(`.col[data-dep-id="${CSS.escape(String(dependenteId))}"]`);
  const txt = (col?.querySelector('.badge')?.textContent || '').trim().toLowerCase();
  if (txt.includes('homologado')) return 'homologado';
  if (txt.includes('reprovado')) return 'reprovado';
  return 'pendente';
}

// Slot com botão "Ver documentos"
function preencherDocsSlot(colEl, dependenteId) {
  const slot = colEl.querySelector('[data-docs-slot]');
  if (!slot || !dependenteId) return;

  // Ajuste o caminho conforme este arquivo (se necessário, use 'modules/listar_docs_dependente.php')
  fetch('modules/listar_docs_dependente.php?dependente_id=' + encodeURIComponent(dependenteId))
    .then(r => r.json())
    .then(j => {
      if (!j.success) { slot.innerHTML = '<span class="text-danger small">Erro ao verificar documentos</span>'; return; }
      if (!j.docs || !j.docs.length) { slot.innerHTML = '<span class="text-muted small">Sem documento</span>'; return; }
      const plainStatus = getPlainStatusFromColById(dependenteId);
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'btn btn-outline-primary btn-sm';
      btn.textContent = 'Ver documentos';
      btn.addEventListener('click', () => verDocsDependente(Number(dependenteId), plainStatus));
      slot.replaceChildren(btn);
    })
    .catch(() => { slot.innerHTML = '<span class="text-danger small">Falha ao verificar documentos</span>'; });
}

// Abre modal e lista documentos; mostra upload se pendente (opcional)
function verDocsDependente(dependenteId, statusOpt) {
  const list = document.getElementById('docsDepList');
  const wrapper = document.getElementById('docsUploadWrapper');
  const depIdInput = document.getElementById('uploadDepId');
  const msg = document.getElementById('docsUploadMsg');

  if (list) list.innerHTML = '<div class="text-muted">Carregando...</div>';
  if (msg) msg.textContent = '';
  if (depIdInput) depIdInput.value = String(dependenteId || '');

  // Mostra upload apenas se quiser permitir upload pela diretoria
  const status = (statusOpt || '').toLowerCase() || getPlainStatusFromColById(dependenteId);
  if (wrapper) wrapper.classList.toggle('d-none', status !== 'pendente');

  // Ajuste o caminho conforme este arquivo
  fetch('modules/listar_docs_dependente.php?dependente_id=' + encodeURIComponent(dependenteId))
    .then(r=>r.json())
    .then(j=>{
      if (!j.success) { list.innerHTML = '<div class="text-danger">Erro: '+(j.message||'Falha ao listar documentos')+'</div>'; return; }
      if (!j.docs || !j.docs.length) { list.innerHTML = '<div class="text-muted">Nenhum documento anexado.</div>'; return; }
      list.innerHTML = '';
      j.docs.forEach(d => {
        const col = document.createElement('div');
        col.className = 'col-md-6';
        if (d.preview) {
          col.innerHTML = `
            <div class="border rounded p-2">
              <div class="small text-muted mb-1">${escapeHtml(d.nome)}</div>
              <img src="${d.preview}" class="img-fluid rounded border" alt="Documento">
              <div class="mt-2">
                <a href="${d.url}" target="_blank" class="btn btn-sm btn-outline-primary">Abrir</a>
              </div>
            </div>`;
        } else {
          col.innerHTML = `
            <div class="border rounded p-2">
              <div class="small text-muted mb-1">${escapeHtml(d.nome)}</div>
              <div class="mb-2">Arquivo ${d.ext ? d.ext.toUpperCase() : ''}</div>
              <a href="${d.url}" target="_blank" class="btn btn-sm btn-outline-primary">Abrir</a>
            </div>`;
        }
        list.appendChild(col);
      });
    })
    .catch(()=>{ list.innerHTML = '<div class="text-danger">Falha ao carregar documentos.</div>'; });

  const m = new bootstrap.Modal(document.getElementById('modalDocsDep'));
  m.show();
}

// Upload incremental (opcional para diretoria)
document.addEventListener('DOMContentLoaded', () => {
  const btn = document.getElementById('btnUploadDocs');
  if (btn) {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      enviarDocsDependenteDiretoria();
    });
  }
  const f = document.getElementById('formUploadDocs');
  if (f) {
    f.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); }
    });
  }

  // Inicializa slots na aba de dependentes
  document.querySelectorAll('#tab-dependentes .col[data-dep-id]').forEach(col => {
    const id = col.dataset.depId;
    if (id) preencherDocsSlot(col, id);
  });
});

// Ajuste o caminho conforme a localização deste arquivo (se necessário, 'modules/upload_docs_dependente.php')
function enviarDocsDependenteDiretoria() {
  const depIdInput = document.getElementById('uploadDepId');
  const fileInput  = document.getElementById('novosDocs');
  const msg        = document.getElementById('docsUploadMsg');
  const btn        = document.getElementById('btnUploadDocs');

  const depId = depIdInput?.value?.trim();
  const files = fileInput?.files;

  if (!depId) { if (msg) { msg.textContent = 'ID do dependente inválido.'; msg.className = 'text-danger small'; } return; }
  if (!files || !files.length) { if (msg) { msg.textContent = 'Selecione ao menos um arquivo.'; msg.className = 'text-danger small'; } return; }

  if (btn) btn.disabled = true;
  if (msg) { msg.textContent = 'Enviando...'; msg.className = 'text-muted small'; }

  const fd = new FormData();
  fd.append('dependente_id', depId);
  for (const f of files) fd.append('documentos[]', f);

  fetch('upload_docs_dependente.php', { method: 'POST', body: fd })
    .then(r => {
      const ct = r.headers.get('content-type') || '';
      if (!ct.includes('application/json')) throw new Error('Resposta não é JSON.');
      return r.json();
    })
    .then(j => {
      if (!j.success) { if (msg) { msg.textContent = j.message || 'Falha ao enviar.'; msg.className = 'text-danger small'; } return; }
      if (msg) { msg.textContent = 'Documentos enviados com sucesso.'; msg.className = 'text-success small'; }
      if (fileInput) fileInput.value = '';
      verDocsDependente(depId);
    })
    .catch((e) => { if (msg) { msg.textContent = 'Erro no envio: ' + (e?.message || 'comunicação'); msg.className = 'text-danger small'; } })
    .finally(() => { if (btn) btn.disabled = false; });
}


// ————— utilitários —————

function getFieldText(card, field) {
  const el = card.querySelector(`[data-field="${field}"]`);
  return (el?.textContent || '').trim();
}
function extractValueFromLabeled(text) {
  return String(text).replace(/^.*?:\s*/,'').trim();
}

// Constrói snapshot imutável a partir do card de leitura
function snapshotFromReadCard(cardEl) {
  const id = cardEl.querySelector('input[name="dependentes[id][]"]')?.value
      || cardEl.closest('.col')?.dataset?.depId
      || '';
  const foto = cardEl.querySelector('input[name="dependentes[foto_atual][]"]')?.value || '';
// tenta capturar a URL atual já apontada no <img>, se existir
  let foto_url = '';
  const img = cardEl.querySelector('img.dep-photo');
  if (img && img.getAttribute('src')) {
    foto_url = img.getAttribute('src');
  }
  const nome = (getFieldText(cardEl,'nome') || cardEl.querySelector('h6')?.textContent || '').trim();
  const nascTxt = extractValueFromLabeled(getFieldText(cardEl,'nascimento'));
  const documento = extractValueFromLabeled(getFieldText(cardEl,'cpf'));
  const parNome = extractValueFromLabeled(getFieldText(cardEl,'parentesco'));

  // dd/mm/yyyy -> yyyy-mm-dd
  let dataISO = '';
  const m = nascTxt.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
  if (m) dataISO = `${m[3]}-${m[2].padStart(2,'0')}-${m[1].padStart(2,'0')}`;

  // Mapear nome -> id via DEP_PARENTESCOS (obj global com id->nome)
  const parentescoId = Object.keys(DEP_PARENTESCOS || {}).find(k => DEP_PARENTESCOS[k] === parNome) || '';

  const statusHtml = cardEl.querySelector('.badge')?.outerHTML
    || '<span class="badge bg-warning text-dark">Pendente</span>';

  return {
    id: id ? Number(id) : null,
    foto: foto || '',
    foto_url, // URL é decidida no render
    nome,
    data_nascimento: dataISO,
    documento,
    parentesco: parentescoId,
    status_html: statusHtml
  };
}

function setSnapshot(colEl, data) {
  try { colEl.dataset.depSnapshot = JSON.stringify(data); } catch(_) {}
}
function getSnapshot(colEl) {
  try { return JSON.parse(colEl.dataset.depSnapshot || 'null'); } catch(_) { return null; }
}

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('#dep-cards .col').forEach(col => {
    const card = col.querySelector('.dep-card');
    if (card) {
      const snap = snapshotFromReadCard(card);
      setSnapshot(col, snap);
    }
  });
});

</script>

<?php require_once 'includes/footer.php'; ?>