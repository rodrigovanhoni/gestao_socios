<?php
$endereco = $endereco ?? [];
$telefones = $telefones ?? [];
$dependentes = $dependentes ?? [];
$parentescos = $parentescos ?? [];


// Helpers do backend para mapear parentescos no front
function par_nome($parentescos, $id) {
  foreach ($parentescos as $p) if ((int)$p['id'] === (int)$id) return $p['nome'];
  return '';
}
?>
<link rel="stylesheet" href="../css/mobile2.css">



<form method="POST" action="processa_edicao_socio.php" enctype="multipart/form-data" class="p-4 border rounded bg-light" id="form-socio" novalidate>
  <input type="hidden" name="id" value="<?=htmlspecialchars($socio['id'])?>">
  <input type="hidden" name="cpf" value="<?=htmlspecialchars($socio['cpf'])?>">

  <div id="save-fixed-header" class="mb-3">
    <button type="submit" class="btn btn-success w-100">Salvar Alterações</button>
  </div>

  <ul class="nav nav-tabs" id="myTab" role="tablist">
    <li class="nav-item"><button class="nav-link active" id="socio-tab" data-bs-toggle="tab" data-bs-target="#socio" type="button" role="tab">Dados do Sócio</button></li>
    <li class="nav-item"><button class="nav-link" id="endereco-tab" data-bs-toggle="tab" data-bs-target="#endereco" type="button" role="tab">Endereço</button></li>
    <li class="nav-item"><button class="nav-link" id="dependentes-tab" data-bs-toggle="tab" data-bs-target="#dependentes" type="button" role="tab">Dependentes</button></li>
    <li class="nav-item"><button class="nav-link" id="telefone-tab" data-bs-toggle="tab" data-bs-target="#telefone" type="button" role="tab">Telefones</button></li>
    <!-- DEIXAR DESABILITADO
      <li class="nav-item"><button class="nav-link" id="veiculo-tab" data-bs-toggle="tab" data-bs-target="#veiculo" type="button" role="tab">Veículo</button></li>-->
    <!-- DEIXAR DESABILITADO
        <li class="nav-item">  <button class="nav-link" id="chacara-tab" data-bs-toggle="tab" data-bs-target="#chacara" type="button" role="tab">Chácara</button></li>-->

  </ul>

  <div class="tab-content mt-4" id="myTabContent">
    <!-- Aba Sócio -->
    <div class="tab-pane fade show active" id="socio" role="tabpanel">
      <div class="mb-3">
        <label for="nome" class="form-label">Nome</label>
        <input type="text" id="nome" name="nome" class="form-control" value="<?=htmlspecialchars($socio['nome'])?>" disabled>
      </div>
      <div class="mb-3">
        <label for="email_pessoal" class="form-label">E-mail Pessoal</label>
        <input type="email" id="email_pessoal" name="email_pessoal" class="form-control" value="<?=htmlspecialchars($socio['email_pessoal'])?>">
      </div>
      <div class="mb-3">
        <label for="foto" class="form-label">Foto</label>
        <input type="file" id="foto" name="foto" class="form-control">
        <?php if (!empty($socio['foto'])): ?>
          <img src="../images/<?=htmlspecialchars($socio['foto'])?>" alt="Foto do Sócio" class="img-thumbnail mt-2" style="max-width: 150px;" id="foto-preview">
        <?php endif; ?>
      </div>
      <button type="button" class="btn btn-primary" onclick="goToTab('endereco')">Próximo</button>
    </div>

    <!-- Aba Endereço -->
    <div class="tab-pane fade" id="endereco" role="tabpanel">
      <div class="mb-3">
        <label for="cep" class="form-label">CEP</label>
        <input type="text" id="cep" name="cep" class="form-control" value="<?=htmlspecialchars($endereco['cep'] ?? '')?>" required oninput="mascaraCEP(this)" maxlength="9">
      </div>
      <div class="mb-3">
        <label for="rua" class="form-label">Rua</label>
        <input type="text" id="rua" name="rua" class="form-control" value="<?=htmlspecialchars($endereco['rua'] ?? '')?>" required>
      </div>
      <div class="mb-3">
        <label for="numero" class="form-label">Número</label>
        <input type="text" id="numero" name="numero" class="form-control" value="<?=htmlspecialchars($endereco['numero'] ?? '')?>" required>
      </div>
      <div class="mb-3">
        <label for="bairro" class="form-label">Bairro</label>
        <input type="text" id="bairro" name="bairro" class="form-control" value="<?=htmlspecialchars($endereco['bairro'] ?? '')?>" required>
      </div>
      <div class="mb-3">
        <label for="cidade" class="form-label">Cidade</label>
        <input type="text" id="cidade" name="cidade" class="form-control" value="<?=htmlspecialchars($endereco['cidade'] ?? '')?>" required>
      </div>
      <div class="mb-3">
        <label for="estado" class="form-label">Estado</label>
        <select id="estado" name="estado" class="form-select" required>
          <?php
          $estados = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
          foreach ($estados as $uf) {
            $selected = ($endereco['estado'] ?? '') == $uf ? 'selected' : '';
            echo "<option value=\"$uf\" $selected>$uf</option>";
          }
          ?>
        </select>
      </div>
      <div class="mb-3">
        <label for="complemento" class="form-label">Complemento</label>
        <input type="text" id="complemento" name="complemento" class="form-control" value="<?=htmlspecialchars($endereco['complemento'] ?? '')?>">
      </div>
      <button type="button" class="btn btn-secondary" onclick="goToTab('socio')">Anterior</button>
      <button type="button" class="btn btn-primary" onclick="goToTab('dependentes')">Próximo</button>
    </div>

    <!-- Aba Dependentes -->
      <div class="tab-pane fade" id="dependentes" role="tabpanel" style="position: relative;">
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
              $foto_url = $foto ? "../images/dependentes/" . htmlspecialchars($foto) : '';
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
                  <?php
                      // Verifica se há documentos para este dependente
                      $docsDir = "../images/dependentes/docs/" . (int)$dependente['id'];
                      $temDocs = false;
                      if (is_dir($docsDir)) {
                        foreach (scandir($docsDir) as $f) {
                          if ($f !== '.' && $f !== '..') { $temDocs = true; break; }
                        }
                      }
                    ?>

                    <?php if ($temDocs): ?>
                      <button type="button"
                              class="btn btn-outline-primary btn-sm mt-1"
                              onclick="verDocsDependente(<?= (int)$dependente['id']?>, '<?= (string)$dependente['status'] ?>')">
                        Ver documentos
                      </button>
                    <?php else: ?>
                      <div class="text-muted small mt-1">Sem documento</div>
                    <?php endif; ?>
                  
                  </div>
                  <div class="flex-grow-1">
                    <h6 class="mb-1" data-field="nome"><?= htmlspecialchars($dependente['nome']) ?></h6>
                    <div class="text-muted small" data-field="nascimento">Nascimento:
                      <?= !empty($dependente['data_nascimento']) ? date('d/m/Y', strtotime($dependente['data_nascimento'])) : '' ?>
                    </div>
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

      
      
      <!-- Template de Card em edição (novo ou existente) -->
<template id="tpl-dep-edit-card">
  <div class="col">
    <div class="card dep-card h-100">
      <div class="card-body d-flex gap-3 align-items-start">
        <div style="min-width: 180px;">
          <div class="text-secondary small">Foto do dependente</div>
          <span class="text-secondary d-block">Sem foto</span>
          <input type="file" name="dependentes[foto][]" class="form-control mt-2" accept="image/*" required>
          <input type="hidden" name="dependentes[foto_atual][]" value="">
          <input type="hidden" name="dependentes[id][]" value="">
          <input type="hidden" name="dependentes[teste][]" value="123">
          
          <div class="text-secondary small mt-3">Documentos comprobatórios</div>
          <input type="file" name="dependentes[documentacao][]" class="form-control mt-1" multiple accept=".pdf,image/*" required>
          <small class="text-muted d-block">Anexe ao menos um (ex.: certidão de nascimento).</small>
        </div>

        <div class="flex-grow-1">
          <div class="mb-2">
            <label class="form-label mb-1">Nome</label>
            <input type="text" name="dependentes[nome][]" class="form-control" required>
          </div>
          <div class="mb-2">
            <label class="form-label mb-1">Data de Nascimento</label>
            <input type="date" name="dependentes[data_nascimento][]" class="form-control">
          </div>
          <div class="mb-2">
            <label class="form-label mb-1">CPF</label>
            <input type="text" name="dependentes[documento][]" class="form-control cpf" 
                   pattern="\d{3}\.\d{3}\.\d{3}-\d{2}" placeholder="000.000.000-00">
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
        
        <div class="d-flex flex-column gap-2">
          <button type="button" class="btn btn-primary" onclick="depSaveCard(this)">
            <i class="bi bi-floppy"></i>
          </button>
          <button type="button" class="btn btn-outline-secondary btn-sm" onclick="depCancelCard(this)">
            <i class="bi bi-arrow-counterclockwise"></i>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

                    

<div class="modal fade" id="confirmDeleteDepModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title">Confirmar exclusão</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        Tem certeza que deseja excluir este dependente? Esta ação não pode ser desfeita.
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-danger" id="btn-confirm-delete-dep">Excluir</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modalDocsDep" tabindex="-1" aria-labelledby="modalDocsDepLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalDocsDepLabel">Documentos do dependente</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>

      <div class="modal-body">
        <!-- Primeiro: pré-visualização/lista -->
        <div id="docsDepList" class="row g-3"></div>

        <!-- Separador opcional -->
        <hr class="my-3">

        <!-- Depois: upload de novos documentos (mostrado apenas se pendente) -->
        <div id="docsUploadWrapper" class="mb-3 d-none">
          <form id="formUploadDocs">
            <div class="row g-2 align-items-end">
              <div class="col-md-8">
                <label class="form-label small mb-1">Anexar novos documentos</label>
                <input type="file" id="novosDocs" name="documentos[]" class="form-control" multiple accept=".pdf,image/*">
                <div class="form-text">PDF, JPG, PNG, WEBP, GIF. Máx. 5MB por arquivo.</div>
              </div>
              <div class="col-md-4">
                <button type="button" class="btn btn-primary w-100" id="btnUploadDocs">Enviar</button>
              </div>
            </div>
            <input type="hidden" name="dependente_id" id="uploadDepId" value="">
          </form>
          <div id="docsUploadMsg" class="small mt-2"></div>
        </div>
      </div>
    </div>
  </div>
</div>



      <button type="button" class="btn btn-secondary" onclick="goToTab('endereco')">Anterior</button>
      <button type="button" class="btn btn-primary" onclick="goToTab('telefone')">Próximo</button>
    </div>



   <!-- Aba Telefones -->
<div class="tab-pane fade" id="telefone" role="tabpanel">
  <div id="phone-fields">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h6 class="mb-0">Telefones para Contato</h6>
      <button type="button" class="btn btn-success" onclick="addPhoneField()">
        <i class="bi bi-plus-lg"></i> Adicionar Telefone
      </button>
    </div>

    <div class="table-responsive">
      <table class="table table-sm align-middle" id="phones-table">
        <thead class="table-light">
          <tr>
            <th style="width:55%">Número</th>
            <th style="width:25%">Tipo</th>
            <th style="width:20%" class="text-end">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($telefones as $tel): ?>
            <tr data-id="<?= (int)$tel['id'] ?>">
              <td><?= htmlspecialchars($tel['numero']) ?></td>
              <td><?= htmlspecialchars(ucfirst($tel['tipo'])) ?></td>
              <td class="text-end">
                <button type="button" class="btn btn-outline-danger btn-sm"
                        title="Excluir"
                        onclick="deletePhoneRow(this.closest('tr'), <?= (int)$tel['id'] ?>)">
                  <i class="bi bi-x-lg" style="font-size:1.1rem;"></i>
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>


      <table class="d-none">
      <tbody>
        <tr id="tpl-phone-row">
          <td>
            <input type="text" name="numtel" class="form-control tel-mask"
                   maxlength="15"
                   pattern="\(\d{2}\)\s?\d{4,5}-\d{4}"
                   placeholder="(99) 99999-9999" required>
          </td>
          <td>
            <select name="tiptel" class="form-select" required>
              <option value="residencial">Residencial</option>
              <option value="celular">Celular</option>
              <option value="comercial">Comercial</option>
            </select>
          </td>
          <td class="text-end">
            <div class="btn-group">
              <button type="button" class="btn btn-primary btn-save-phone" >Salvar</button>
              <button type="button" class="btn btn-outline-secondary btn-cancel-phone">Cancelar</button>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
    </div>

    
  </div>

  <div class="d-flex justify-content-between mt-3">
    <button type="button" class="btn btn-secondary" onclick="goToTab('dependentes')">Anterior</button>
    <!-- DEIXAR DESABILITADO ENQUANTO AS ABAS VEICULO E CHACARA FICAM DESABBILITADAS
      <button type="button" class="btn btn-primary" onclick="goToTab('veiculo')">Próximo</button>
          -->
  </div>
</div>


    <!-- Aba Veículo (calendário em CSS Grid 7 colunas) -->
    <div class="tab-pane fade" id="veiculo" role="tabpanel">
      <div class="mb-3">
        <h5 class="mb-3">Solicitar vaga no veículo</h5>

        <div id="cal-panel">
          <div id="cal-head" class="d-flex justify-content-between align-items-center">
            <div id="cal-month"><span id="veic-mes-rotulo"><?= htmlspecialchars($meses[$mes]) ?> <?= $ano ?></span></div>
            <div class="d-flex gap-2">
              <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-cal-prev">Anterior</button>
              <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-cal-today">Hoje</button>
              <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-cal-next">Próximo</button>
            </div>
          </div>

          <div id="cal-weekdays">
            <div>Dom</div><div>Seg</div><div>Ter</div><div>Qua</div><div>Qui</div><div>Sex</div><div>Sáb</div>
          </div>

          <?php
            // Variáveis de calendário (mantendo suas funções auxiliares se houverem)
            $ano = isset($_GET['ano']) ? max(1970,(int)$_GET['ano']) : (int)date('Y');
            $mes = isset($_GET['mes']) ? max(1,min(12,(int)$_GET['mes'])) : (int)date('n');
            $primeiroSemana = (int)date('w', strtotime("$ano-$mes-01"));
            $totalDias = (int)cal_days_in_month(CAL_GREGORIAN, $mes, $ano);
            $ano_mes_atual = date('Y-m');
            $ano_mes_exibido = sprintf('%04d-%02d', $ano, $mes);
            $hojeStr = date('Y-m-d');
          ?>

          <div id="veic-calendar-grid">
            <div id="cal-grid">
              <?php
            // 1) Placeholders antes do dia 1 (para alinhar o primeiro dia na coluna correta)
            for ($i = 0; $i < $primeiroSemana; $i++): ?>
              <div class="cal-cell is-empty">
                <div class="cal-daynum"></div>
                <div class="cal-body"></div>
              </div>
            <?php endfor; ?>

              <?php for ($dia=1; $dia<=$totalDias; $dia++):
                  $dataStr = sprintf('%04d-%02d-%02d', $ano, $mes, $dia);
                  $isPastDay = ($ano_mes_exibido === $ano_mes_atual) && ($dataStr < $hojeStr);
                  $dow = (int)date('w', strtotime($dataStr)); // 0=Dom,6=Sáb
                  $isWeekend = ($dow === 0 || $dow === 6);
                  $isHoliday = in_array($dataStr, $feriados, true);
              ?>
                <div class="cal-cell">
                  <div class="cal-daynum"><?= $dia ?></div>
                  <div class="cal-body">
                    <?php if ($isPastDay || $isWeekend || $isHoliday): ?>
                      <span class="cal-item text-muted"></span>
                    <?php else: ?>
                      <span class="info-<?= $dataStr ?>"><span class="badge text-bg-light">Carregando...</span></span>
                          <button class="btn btn-sm btn-primary w-100 mt-1" type="button"
                              data-veic-data="<?= $dataStr ?>"
                              onclick="veicAbrir('<?= $dataStr ?>')">Solicitar</button>
                  <?php endif; ?>
                  </div>
                </div>
              <?php endfor; ?>

              <?php
                // Placeholders finais para completar múltiplo de 7
                $cellsEmissao = $primeiroSemana + $totalDias;
                $resto = $cellsEmissao % 7;
                if ($resto !== 0) {
                  for ($i=0; $i< (7 - $resto); $i++): ?>
                    <div class="cal-cell is-empty"><div class="cal-daynum"></div><div class="cal-body"></div></div>
              <?php
                  endfor;
                }
              ?>
            </div>
          </div>
        </div>

        <input type="hidden" id="veic_csrf" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
      </div>
      <button type="button" class="btn btn-secondary" onclick="goToTab('telefone')">Anterior</button>
      <button type="button" class="btn btn-primary" onclick="goToTab('chacara')">Próximo</button>
    </div>

    <!-- Aba Chacara -->
    <div class="tab-pane fade" id="chacara" role="tabpanel">
      <div class="mb-3">
        <h5 class="mb-3">Reservar Chácara</h5>

        <div id="ch-panel">
          <div id="ch-head" class="d-flex justify-content-between align-items-center">
            <div id="ch-month">
              <span id="ch-mes-rotulo"><?= htmlspecialchars($meses[$mes]) ?> <?= $ano ?></span>
            </div>
            <div class="d-flex gap-2">
              <button type="button" class="btn btn-outline-secondary btn-sm" id="ch-prev">Anterior</button>
              <button type="button" class="btn btn-outline-secondary btn-sm" id="ch-today">Hoje</button>
              <button type="button" class="btn btn-outline-secondary btn-sm" id="ch-next">Próximo</button>
            </div>
          </div>

          <div id="ch-weekdays" class="d-none d-sm-grid"
              style="display:grid;grid-template-columns:repeat(7,1fr);margin:.5rem .75rem;">
            <div>Dom</div><div>Seg</div><div>Ter</div><div>Qua</div><div>Qui</div><div>Sex</div><div>Sáb</div>
          </div>

          <?php
            $ano_ch = (int)date('Y'); $mes_ch = (int)date('n');
            $primeiroSemana_ch = (int)date('w', strtotime("$ano_ch-$mes_ch-01"));
            $totalDias_ch = (int)cal_days_in_month(CAL_GREGORIAN, $mes_ch, $ano_ch);
            $ano_mes_atual_ch = date('Y-m');
            $ano_mes_exibido_ch = sprintf('%04d-%02d', $ano_ch, $mes_ch);
            $hojeStr_ch = date('Y-m-d');
          ?>

          <div id="ch-calendar-grid">
            <div id="ch-grid" style="display:grid;grid-template-columns:repeat(7,1fr);grid-auto-rows:var(--cal-row-h,120px);border-top:1px solid #dee2e6;border-left:1px solid #dee2e6;">
              <?php for ($i=0; $i<$primeiroSemana_ch; $i++): ?>
                <div class="cal-cell is-empty"><div class="cal-daynum"></div><div class="cal-body"></div></div>
              <?php endfor; ?>

              <?php for ($dia=1; $dia<=$totalDias_ch; $dia++):
                  $dataStr = sprintf('%04d-%02d-%02d', $ano_ch, $mes_ch, $dia);
                  $isPast = ($ano_mes_exibido_ch === $ano_mes_atual_ch) && ($dataStr < $hojeStr_ch);
              ?>
                <div class="cal-cell">
                  <div class="cal-daynum"><?= $dia ?></div>
                  <div class="cal-body">
                    <?php if ($isPast): ?>
                      <span class="cal-item text-muted"></span>
                    <?php else: ?>
                      <span class="ch-info-<?= $dataStr ?>"><span class="badge text-bg-light">Carregando...</span></span>
                      <button class="btn btn-sm btn-primary w-100 mt-1" type="button"
                              data-ch-data="<?= $dataStr ?>" onclick="chAbrir('<?= $dataStr ?>')">Reservar</button>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endfor; ?>

              <?php $cells = $primeiroSemana_ch + $totalDias_ch; $rest = $cells % 7; if ($rest) {
                for ($i=0; $i<7-$rest; $i++): ?>
                  <div class="cal-cell is-empty"><div class="cal-daynum"></div><div class="cal-body"></div></div>
              <?php endfor; } ?>
            </div>
          </div>
        </div>

        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
      </div>
      <button type="button" class="btn btn-secondary" onclick="goToTab('veiculo')">Anterior</button>
    </div>

  </div>
</form>

<!-- Modal veículo (DENTRO do pane) -->
  <div class="modal fade" id="veicSocioModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content" id="veicSocioContent">
            <form id="veicSocioForm">
                <div class="modal-header">
                <h5 class="modal-title">Solicitar Veículo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <div class="mb-2">
                    <label class="form-label">Data</label>
                    <input type="text" class="form-control" id="veic_data_disp" readonly>
                    <input type="hidden" class="form-control" name="data_viagem" id="veic_data" readonly>
                </div>
                <div class="mb-2">
                    <label class="form-label">Quem vai?</label>
                    <select class="form-select" name="tipo_pessoa" id="veic_tipo_pessoa" required>
                    <option value="socio">Sócio (titular)</option>
                    <option value="dependente">Dependente</option>
                    </select>
                </div>
                <div class="mb-2 d-none" id="veic_bloco_dep">
                    <label class="form-label">Dependente</label>
                    <select class="form-select" name="dependente_id" id="veic_dependente_id"></select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Telefone de contato</label>
                    <input type="text" class="form-control" name="telefone_contato" id="veic_tel" placeholder="(41) 9 9999-9999" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Hora da consulta (Curitiba/Região)</label>
                    <input type="time" class="form-control" name="hora_consulta" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Acompanhantes</label>
                    <select class="form-select" name="numero_acompanhantes" required>
                    <option value="0">0 (apenas o passageiro)</option>
                    <option value="1">1 (+1 acompanhante)</option>
                    </select>
                    <div class="form-text">Capacidade alvo: 5 pessoas; 2 últimos lugares desconfortáveis.</div>
                </div>
                <div class="mb-2">
                    <label class="form-label">Destino</label>
                    <input type="text" class="form-control" name="destino" maxlength="120" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Observações (opcional)</label>
                    <textarea class="form-control" name="observacoes" rows="2" maxlength="255"></textarea>
                </div>
                </div>
                <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Fechar</button>
                <button class="btn btn-primary" type="submit">Enviar solicitação</button>
                </div>
            </form>
            </div>
        </div>
   </div>

                <!-- Chacar-->
                 
<div class="modal fade" id="chModal" tabindex="-1" aria-labelledby="chModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form id="chForm" class="modal-content" autocomplete="off">
      <div class="modal-header">
        <h5 class="modal-title" id="chModalLabel">Reservar Chácara</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>

      <div class="modal-body">
        <!-- Data da reserva -->
        <div class="mb-3">
          <label class="form-label">Data</label>
          <input type="text" class="form-control" id="ch_data_visu" disabled>
          <input type="hidden" name="data_reserva">
        </div>

        <!-- Tipo de locatário: socio | dependente | parente -->
        <div class="mb-3">
          <label class="form-label">Quem vai?</label>
          <select name="tipo_locatario" class="form-select" required>
            <option value="socio">Sócio (titular)</option>
            <option value="dependente">Dependente (homologado)</option>
            <option value="parente">Parente/Convidado</option>
          </select>
        </div>

        <!-- Dependente (mostrado quando tipo_locatario = dependente) -->
        <div class="mb-3 d-none">
          <label class="form-label">Selecione o dependente</label>
          <select name="dependente_id" class="form-select">
            <?php if (!empty($dependentes)): foreach ($dependentes as $dep):
              if (($dep['status'] ?? '') !== 'homologado') continue; ?>
              <option value="<?= (int)$dep['id'] ?>"><?= htmlspecialchars($dep['nome'] ?? '') ?></option>
            <?php endforeach; endif; ?>
          </select>
        </div>

        <!-- Parente (mostrado quando tipo_locatario = parente) -->
        <div class="mb-3 d-none">
          <label class="form-label">Nome do parente/convidado</label>
          <input type="text" name="nome_parente" class="form-control" maxlength="255" placeholder="Nome do locatário">
        </div>

        <!-- Contato (telefone) -->
        <div class="mb-3">
          <label class="form-label">Telefone de contato</label>
          <input type="text" name="contato" class="form-control tel-mask" maxlength="50" 
            placeholder="(99) 99999-9999" maxlength="15" pattern="\(?\d{2}\)?\s?\d{4,5}-\d{4}" required>
        </div>

        <!-- Tipo de reserva (enum) -->
        <div class="mb-3">
          <label class="form-label">Tipo de reserva</label>
          <select name="tipo_reserva" class="form-select">
            <option value="padrao">Padrão</option>
            <option value="Casamento">Casamento</option>
            <option value="Casamento Filho(a)">Casamento Filho(a)</option>
            <option value="Casamento Neto(a)">Casamento Neto(a)</option>
            <option value="Aniversário Sócio(a)">Aniversário Sócio(a)</option>
            <option value="Aniversário Cônjuge">Aniversário Cônjuge</option>
            <option value="Aniversário Filho(a)">Aniversário Filho(a)</option>
            <option value="Aniversário Neto(a)">Aniversário Neto(a)</option>
            <option value="Festa de Empresa">Festa de Empresa</option>
            <option value="Festa do Sindicato">Festa do Sindicato</option>
            <option value="Festa de Parente">Festa de Parente</option>
            <option value="Outros (especificar)">Outros</option>
          </select>
        </div>

        <!-- Responsável exibido na reserva -->
        <div class="mb-3">
          <label class="form-label">Responsável pela reserva</label>
          <input type="text" name="responsavel_reserva" class="form-control" maxlength="255" value="<?= htmlspecialchars($socio['nome'] ?? '') ?>">
        </div>

        <!-- Observações -->
        <div class="mb-3">
          <label class="form-label">Observações</label>
          <textarea name="observacoes" class="form-control" rows="3" placeholder="Observações úteis (horário, convidados, etc.)"></textarea>
        </div>
        <!-- CSRF -->
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary">Enviar reserva</button>
      </div>
    </form>
  </div>
</div>


<!-- Modal para zoom da foto -->
<div class="modal fade" id="depPhotoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down modal-lg">
    <div class="modal-content">
      <div class="modal-body p-0">
        <img id="depPhotoModalImg" src="" alt="Foto do dependente" style="width:100%;height:auto;display:block;">
      </div>
    </div>
  </div>
</div>

<!-- Toast de sucesso -->
<div class="position-fixed top-0 end-0 p-3" style="z-index: 9999">
  <div id="toast-dependente" class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body">Dependente salvo com sucesso!</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
  </div>
</div>


<div id="dep-saving-overlay" class="position-absolute top-0 start-0 w-100 h-100 d-none" style="background: rgba(255,255,255,0.7); z-index: 1055; display:flex; align-items:center; justify-content:center;"> <div class="text-center"> <div class="spinner-border text-primary" role="status" aria-hidden="true"></div> <div class="mt-2 text-primary">Salvando dependente...</div> </div> </div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
console.log('[init] form_edicao_socio carregado.');



// ====== LOGGING ======
function logDep(tag, obj) {
  try { console.log(`[dep] ${tag}`, obj); } catch(e) {}
}

// ====== DATA-FIELD HELPERS ======
function getFieldText(card, field) {
  const el = card.querySelector(`[data-field="${field}"]`);
  return (el?.textContent || '').trim();
}
function extractValueFromLabeled(text) {
  return String(text).replace(/^.*?:\s*/,'').trim();
}

// ====== SNAPSHOT HELPERS ======
function snapshotFromReadCard(cardEl) {
  logDep('snapshotFromReadCard:start', cardEl);

  const id = cardEl.querySelector('input[name="dependentes[id][]"]')?.value || '';
  const foto = cardEl.querySelector('input[name="dependentes[foto_atual][]"]')?.value || '';

  const nome = (getFieldText(cardEl,'nome') || cardEl.querySelector('h6')?.textContent || '').trim();
  const nascTxt = extractValueFromLabeled(getFieldText(cardEl,'nascimento'));
  const documento = extractValueFromLabeled(getFieldText(cardEl,'cpf'));
  const parNome = extractValueFromLabeled(getFieldText(cardEl,'parentesco'));

  let dataISO = '';
  const m = nascTxt.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
  if (m) dataISO = `${m[3]}-${m[2].padStart(2,'0')}-${m[1].padStart(2,'0')}`;

  const parentescoId = Object.keys(DEP_PARENTESCOS).find(k => DEP_PARENTESCOS[k] === parNome) || '';

  const statusHtml = cardEl.querySelector('.badge')?.outerHTML
    || '<span class="badge bg-warning text-dark">Pendente</span>';

  const snap = {
    id: id ? Number(id) : null,
    foto: foto || '',
    foto_url: '',
    nome,
    data_nascimento: dataISO,
    documento,
    parentesco: parentescoId,
    status_html: statusHtml
  };
  logDep('snapshotFromReadCard:result', snap);
  return snap;
}

document.addEventListener('DOMContentLoaded', () => {
  const btn = document.getElementById('btnUploadDocs');
  if (btn) {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      enviarDocsDependente(); // chama a função de upload
    });
  }
  // Evita Enter dentro do form do modal
  const f = document.getElementById('formUploadDocs');
  if (f) {
    f.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); }
    });
  }
});



function setSnapshot(colEl, data) {
  try {
    colEl.dataset.depSnapshot = JSON.stringify(data);
    logDep('setSnapshot', { colEl, data });
  } catch(e) {
    logDep('setSnapshot:error', e);
  }
}
function getSnapshot(colEl) {
  try {
    const raw = colEl?.dataset?.depSnapshot || 'null';
    const snap = JSON.parse(raw);
    logDep('getSnapshot', { colEl, raw, snap });
    return snap;
  } catch(e) {
    logDep('getSnapshot:error', e);
    return null;
  }
}

// CEP e utilitários (inalterados, com logs mínimos)
function mascaraCEP(input) {
  let v = input.value.replace(/\D/g, '').slice(0,8);
  if (v.length > 5) input.value = v.slice(0,5) + '-' + v.slice(5);
  else input.value = v;
}
document.getElementById('cep')?.addEventListener('blur', function() {
  console.log('[cep] blur', this.value);
  let cep = this.value.replace(/\D/g, '');
  if (cep.length !== 8) return;
  this.classList.add('is-loading');
  fetch('https://viacep.com.br/ws/' + cep + '/json/')
    .then(r => r.json())
    .then(data => {
      console.log('[cep] resposta', data);
      if (data.erro) {
        showToast('CEP não encontrado!', 'danger');
        limpaCamposEndereco();
      } else {
        document.getElementById('rua').value = data.logradouro || '';
        document.getElementById('bairro').value = data.bairro || '';
        document.getElementById('cidade').value = data.localidade || '';
        document.getElementById('estado').value = data.uf || '';
      }
    })
    .catch((e) => { console.error('[cep] erro', e); showToast('Erro ao buscar CEP!', 'danger'); limpaCamposEndereco(); })
    .finally(() => { this.classList.remove('is-loading'); });
});
function limpaCamposEndereco() {
  document.getElementById('rua').value = '';
  document.getElementById('bairro').value = '';
  document.getElementById('cidade').value = '';
  document.getElementById('estado').value = '';
}
document.getElementById('cep')?.addEventListener('paste', function(e) {
  setTimeout(() => mascaraCEP(this), 0);
});

// Abas
function goToTab(tabId) {
  console.log('[tabs] goToTab', tabId);
  const btn = document.querySelector(`#${tabId}-tab`);
  if (btn && window.bootstrap) new bootstrap.Tab(btn).show();
  const url = new URL(window.location);
  url.searchParams.set('tab', tabId);
  history.replaceState(null, '', url);
}

// Máscaras/validações
function mascaraTelefone(input) {
  let v = input.value.replace(/\D/g, '');
  if (v.length > 11) v = v.slice(0,11);
  if (v.length > 10) v = v.replace(/^(\d{2})(\d{5})(\d{4}).*/, '($1) $2-$3');
  else if (v.length > 6) v = v.replace(/^(\d{2})(\d{4})(\d{0,4}).*/, '($1) $2-$3');
  else if (v.length > 2) v = v.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
  else v = v.replace(/^(\d*)/, '($1');
  input.value = v;
}
function validaCPF(cpf) {
  cpf = cpf.replace(/[^\d]+/g, '');
  if (cpf.length !== 11 || /^(\d)\1{10}$/.test(cpf)) return false;
  let soma = 0;
  for (let i = 1; i <= 9; i++) soma += parseInt(cpf[i-1]) * (11 - i);
  let resto = (soma * 10) % 11; if (resto === 10 || resto === 11) resto = 0;
  if (resto !== parseInt(cpf[9])) return false;
  soma = 0;
  for (let i = 1; i <= 10; i++) soma += parseInt(cpf[i-1]) * (12 - i);
  resto = (soma * 10) % 11; if (resto === 10 || resto === 11) resto = 0;
  return resto === parseInt(cpf[10]);
}
function mascaraCPF(input) {
  let v = input.value.replace(/\D/g, '');
  if (v.length > 11) v = v.slice(0, 11);
  v = v.replace(/(\d{3})(\d)/, "$1.$2");
  v = v.replace(/(\d{3})(\d)/, "$1.$2");
  v = v.replace(/(\d{3})(\d{1,2})$/, "$1-$2");
  input.value = v;
}
document.addEventListener('blur', function(e) {
  if (e.target.classList.contains('cpf')) {
    if (!validaCPF(e.target.value)) e.target.classList.add('is-invalid');
    else e.target.classList.remove('is-invalid');
  }
}, true);
document.addEventListener('input', function(e) {
  if (e.target.classList.contains('cpf')) {
    mascaraCPF(e.target); e.target.classList.remove('is-invalid');
  }
  if (e.target.classList.contains('tel-mask')) mascaraTelefone(e.target);
});


function showToast(mensagem, tipo = 'success') {
  var toastEl = document.getElementById('toast-dependente');
  if (toastEl) {
    toastEl.className = 'toast align-items-center text-bg-' + tipo + ' border-0';
    toastEl.querySelector('.toast-body').innerText = mensagem;
    var toast = new bootstrap.Toast(toastEl);
    toast.show();
  }
}
function escapeHtml(text) {
  var map = {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'};
  return String(text ?? '').replace(/[&<>"']/g, m => map[m]);
}
function formatarData(dateStr) {
  if (!dateStr) return '';
  const d = String(dateStr).split('-');
  if (d.length !== 3) return dateStr;
  return `${d[2]}/${d[1]}/${d[0]}`;
}

function addPhoneField() {
  const tbody = document.querySelector('#phones-table tbody');
  const tpl = document.getElementById('tpl-phone-row');
  if (!tbody || !tpl) return;

  // Clonar um <tr>, não criar <div>
  const tr = tpl.cloneNode(true);
  tr.id = '';

  // Máscara e binds
  const inp = tr.querySelector('input[name="numero"]');
  if (inp) {
    inp.addEventListener('input', () => {
      let v = inp.value.replace(/\D/g,'').slice(0,11);
      if (v.length >= 11) inp.value = `(${v.slice(0,2)}) ${v.slice(2,7)}-${v.slice(7,11)}`;
      else if (v.length >= 7) inp.value = `(${v.slice(0,2)}) ${v.slice(2,6)}-${v.slice(6)}`;
      else if (v.length > 2) inp.value = `(${v.slice(0,2)}) ${v.slice(2)}`;
      else if (v.length > 0) inp.value = `(${v}`;
    });
    setTimeout(()=>inp.focus(),0);
  }

  /*const btnSave = tr.querySelector('.btn-save-phone');
  if (btnSave) btnSave.onclick = () => savePhoneRow(tr);

  const btnCancel = tr.querySelector('.btn-cancel-phone');
  if (btnCancel) btnCancel.onclick = () => tr.remove();*/

  tbody.appendChild(tr);
}



</script>

<script>
// Lazy init da aba Veículo + logs
let veicIniciado = false;

document.addEventListener('DOMContentLoaded', () => {
  console.log('[veic] DOMContentLoaded');
  const params = new URLSearchParams(location.search);
  const tabId = params.get('tab');
  console.log('[veic] query tab=', tabId);
  if (tabId) {
    const btn = document.querySelector(`[data-bs-target="#${CSS.escape(tabId)}"]`);
    if (btn && window.bootstrap) new bootstrap.Tab(btn).show();
  }

  const tbody = document.querySelector('#phones-table tbody');
  if (!tbody) return;

  tbody.addEventListener('click', function(e){
   const btnSave = e.target.closest('.btn-save-phone');
    const btnCancel = e.target.closest('.btn-cancel-phone');
    if (btnSave) {
      e.preventDefault();
      e.stopPropagation();
      savePhoneRow(btnSave.closest('tr'));
    } else if (btnCancel) {
      e.preventDefault();
      e.stopPropagation();
      cancelPhoneRow(btnCancel.closest('tr'));
    }
  });

  tbody.addEventListener('click', function(ev){
    const btnCancel = ev.target.closest('.btn-cancel-phone');
    if (!btnCancel) return;
    const tr = btnCancel.closest('tr');
    if (tr) tr.remove();
  });
});

document.querySelector('[data-bs-target="#veiculo"]')?.addEventListener('shown.bs.tab', () => {
  console.log('[veic] shown.bs.tab');
  initAbaVeiculo();
});

// Escopa o listener do modal: garante que é o modal certo e busca o form dentro dele
// Ao abrir o modal, vincula o submit apenas ao form interno
document.addEventListener('shown.bs.modal', (ev) => {
  const modalEl = ev.target;
  if (!modalEl || modalEl.id !== 'veicSocioModal') return;
  const formInside = modalEl.querySelector('#veicSocioForm');
  if (formInside && !formInside.dataset.bound) {
    formInside.addEventListener('submit', onVeicSubmit, { capture: true });
    formInside.dataset.bound = '1';
  }
});

function initAbaVeiculo() {
  if (veicIniciado) { console.log('[veic] já iniciado'); return; }
  const rootPane = document.getElementById('veiculo');
  const tipoSel   = document.getElementById('veic_tipo_pessoa');
  const blocoDep  = document.getElementById('veic_bloco_dep');
  const depSelect = document.getElementById('veic_dependente_id');
  const modalEl   = document.getElementById('veicSocioModal');

  console.log('[veic] init check', {rootPane:!!rootPane, tipoSel:!!tipoSel, blocoDep:!!blocoDep, depSelect:!!depSelect, modalEl:!!modalEl});

  if (!rootPane || !tipoSel || !blocoDep || !depSelect || !modalEl) {
    console.warn('[veic] elementos essenciais ausentes, abortando init.');
    return;
  }
  veicIniciado = true;

  tipoSel.addEventListener('change', async (e) => {
    console.log('[veic] tipo change', e.target.value);
    if (e.target.value === 'dependente') {
      blocoDep.classList.remove('d-none');
      await veicLoadDependentes();
    } else {
      blocoDep.classList.add('d-none');
    }
  });

  console.log('[veic] carregando agregado do mês', <?= json_encode((int)$ano) ?>, <?= json_encode((int)$mes) ?>);
  veicLoadAgregado(<?= (int)$ano ?>, <?= (int)$mes ?>);
}

function veicAbrir(dataStr){
  const data = document.getElementById('veic_data');
  const dataDisp = document.getElementById('veic_data_disp');
  const tipo = document.getElementById('veic_tipo_pessoa');
  const bloco = document.getElementById('veic_bloco_dep');
  const depSel = document.getElementById('veic_dependente_id');
  if (data) data.value = dataStr;
  if (dataDisp) dataDisp.value = dataStr.split('-').reverse().join('/');
  if (tipo) tipo.value = 'socio';
  if (bloco) bloco.classList.add('d-none');
  if (depSel) depSel.innerHTML = '';
  const modalEl = document.getElementById('veicSocioModal');
  if (modalEl) new bootstrap.Modal(modalEl).show();
}


async function veicLoadAgregado(ano, mes){
  try {
    console.log('[veic] fetch agregado', {ano, mes});
    const r = await fetch(`/gestao_socios/modules/veiculo/listar_agregado.php?ano=${encodeURIComponent(ano)}&mes=${encodeURIComponent(mes)}`, { credentials:'same-origin' });
    const ct = r.headers.get('content-type')||'';
    console.log('[veic] agregado CT=', ct, 'status=', r.status);
    if (!ct.includes('application/json')) {
      const txt = await r.text();
      console.error('[veic] não JSON', txt.slice(0,300));
      return;
    }
    const j = await r.json();
    console.log('[veic] agregado json', j);
    if (!j || !j.ok) { console.warn('[veic] agregado retornou ok=false', j); return; }

    const map = {}; (j.data||[]).forEach(it => map[it.data_viagem]=it);

    const totalDias = new Date(ano, mes, 0).getDate();
    const anoMesAtual = '<?= date('Y-m') ?>';
    const anoMesExib = `${String(ano).padStart(4,'0')}-${String(mes).padStart(2,'0')}`;
    const hoje = '<?= date('Y-m-d') ?>';

    let preenchidos = 0;
    for (let d=1; d<=totalDias; d++){
      const ds = `${ano}-${String(mes).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
      const cont = document.querySelector(`.info-${ds}`);
      if (!cont) continue;

      // Não altera dias passados do mês atual
      if (anoMesExib === anoMesAtual && ds < hoje) continue;

      const it = map[ds];

      // Localiza célula e botão de forma robusta
      const cell = cont.closest('.col');
      let btn = null;
      if (cell) {
        // 1) Por data-veic-data
        btn = cell.querySelector(`button[data-veic-data="${ds}"]`);
        // 2) Irmão logo após o placeholder
        if (!btn) {
          const maybeNext = cont.nextElementSibling;
          if (maybeNext && maybeNext.tagName === 'BUTTON') btn = maybeNext;
        }
        // 3) Qualquer botão padrão na célula
        if (!btn) btn = cell.querySelector('button.btn.btn-sm.btn-primary');
      }

      let icon = '<i class="bi bi-people v-ok"></i>';
      // Sem reservas
      if (!it) {
        // Desktop
        const desktopHTML = `<span class="veic-desktop"><span class="badge text-bg-success">0 pessoas</span></span>`;
        
        // Mobile (ícone + número) + ícone ação (não lotado)
        const mobileAction = `<button type="button" class="veic-mini-act" data-veic-act="${ds}" aria-label="Solicitar"><i class="bi bi-plus-circle"></i></button>`;
        const mobileHTML = `
  <span class="veic-mini">
    <span class="veic-mini-line veic-mini-top">
      ${icon}<span class="v-num">0</span>
    </span>
    ${mobileAction ? `<span class="veic-mini-line veic-mini-bottom">${mobileAction}</span>` : ''}
  </span>
`;

        cont.innerHTML = `${desktopHTML}${mobileHTML}`;

        if (btn) {
          btn.classList.remove('d-none');
          const lot = cell ? cell.querySelector('.veic-lotado-label') : null;
          if (lot) lot.remove();
        }
        preenchidos++;
        continue;
      }

      // Com reservas
      const tot = parseInt(it.total_pessoas||0,10);

      // Classes e ícone por capacidade
      let cls = 'text-bg-success';
      if (tot >= 5) cls = 'text-bg-warning';
      if (tot >= 6) cls = 'text-bg-danger';

      
      if (tot >= 5) icon = '<i class="bi bi-exclamation-circle v-aten"></i>';
      if (tot >= 6) icon = '<i class="bi bi-x-circle v-lotado"></i>';

      // Desktop: mantém “X pessoas” + saída (se houver)
      const saida = it.saida_prevista ? ` <span class="small text-muted">Saída ~ ${it.saida_prevista}</span>` : '';
      const desktopHTML = `<span class="veic-desktop"><span class="badge ${cls}">${tot} ${tot===1?'pessoa':'pessoas'}</span>${saida}</span>`;

      // Mobile: ícone + número (sem “pessoas”) + ícone ação se não lotado
      const mobileAction = (tot >= 6) ? '' : `<button type="button" class="veic-mini-act" data-veic-act="${ds}" aria-label="Solicitar"><i class="bi bi-plus-circle"></i></button>`;
      const mobileHTML = `
  <span class="veic-mini">
    <span class="veic-mini-line veic-mini-top">
      ${icon}<span class="v-num">${tot}</span>
    </span>
    ${mobileAction ? `<span class="veic-mini-line veic-mini-bottom">${mobileAction}</span>` : ''}
  </span>
`;
      // Render unificado
      cont.innerHTML = `${desktopHTML}${mobileHTML}`;

      // Oculta botão quando lotado; badge “Lotado” extra só para desktop (CSS oculta no mobile)
      if (btn) {
        if (tot >= 6) {
          btn.classList.add('d-none');
          if (cell && !cell.querySelector('.veic-lotado-label')) {
            const lot = document.createElement('span');
            lot.className = 'veic-lotado-label badge text-bg-danger w-100 mt-1';
            lot.textContent = 'Lotado';
            cell.appendChild(lot);
          }
        } else {
          btn.classList.remove('d-none');
          if (cell) {
            const lot = cell.querySelector('.veic-lotado-label');
            if (lot) lot.remove();
          }
        }
      }

      preenchidos++;
    }

    // Liga os ícones de ação do mobile no container atual
    const container = document.getElementById('veic-calendar-grid') || document;
    container.querySelectorAll('button.veic-mini-act').forEach(el=>{
      el.onclick = () => {
        const ds2 = el.getAttribute('data-veic-act');
        if (ds2) veicAbrir(ds2);
      };
    });

    console.log('[veic] preenchidos:', preenchidos, 'de', totalDias);
  } catch (e) {
    console.error('[veic] erro agregado', e);
  }
}




async function veicLoadDependentes(){
  try {
    console.log('[veic] fetch dependentes');
    const r = await fetch('/gestao_socios/modules/veiculo/listar_dependentes.php', { credentials:'same-origin' });
    const j = await r.json();
    console.log('[veic] dependentes', j);
    const sel = document.getElementById('veic_dependente_id');
    if (!sel) return;
    sel.innerHTML = '';
    if (j.ok && Array.isArray(j.data) && j.data.length) {
      j.data.forEach(d=>{
        const o = document.createElement('option');
        o.value = d.id;
        o.textContent = `${d.nome}${d.parentesco ? ' ('+d.parentesco+')':''}`;
        sel.appendChild(o);
      });
    } else {
      const o = document.createElement('option');
      o.value = '';
      o.textContent = 'Sem dependentes homologados';
      sel.appendChild(o);
    }
  } catch (e) {
    console.error('[veic] erro dependentes', e);
  }
}


  function enviarDocsDependente() {
  const depIdInput = document.getElementById('uploadDepId');
  const fileInput  = document.getElementById('novosDocs');
  const msg        = document.getElementById('docsUploadMsg');
  const btn        = document.getElementById('btnUploadDocs');

  const depId = depIdInput?.value?.trim();
  const files = fileInput?.files;

  if (!depId) {
    if (msg) { msg.textContent = 'ID do dependente inválido.'; msg.className = 'text-danger small'; }
    return;
  }
  if (!files || !files.length) {
    if (msg) { msg.textContent = 'Selecione ao menos um arquivo.'; msg.className = 'text-danger small'; }
    return;
  }

  if (btn) btn.disabled = true;
  if (msg) { msg.textContent = 'Enviando...'; msg.className = 'text-muted small'; }

  const fd = new FormData();
  fd.append('dependente_id', depId);
  for (const f of files) fd.append('documentos[]', f);

  // Ajuste o caminho conforme o que já funciona nesta página (sem "modules/" se sua listagem está assim)
  fetch('upload_docs_dependente.php', { method: 'POST', body: fd })
    .then(r => {
      const ct = r.headers.get('content-type') || '';
      if (!ct.includes('application/json')) throw new Error('Resposta não é JSON.');
      return r.json();
    })
    .then(j => {
      if (!j.success) {
        if (msg) { msg.textContent = j.message || 'Falha ao enviar.'; msg.className = 'text-danger small'; }
        return;
      }
      if (msg) { msg.textContent = 'Documentos enviados com sucesso.'; msg.className = 'text-success small'; }
      if (fileInput) fileInput.value = '';
      verDocsDependente(depId); // recarrega lista no modal
    })
    .catch((e) => {
      if (msg) { msg.textContent = 'Erro no envio: ' + (e?.message || 'comunicação'); msg.className = 'text-danger small'; }
    })
    .finally(() => {
      if (btn) btn.disabled = false;
    });
}

async function onVeicSubmit(e){
  e.preventDefault();
  e.stopPropagation();
  const form = e.currentTarget;
  const fd = new FormData(form);
  try {
    const r = await fetch('/gestao_socios/modules/veiculo/salvar_solicitacao_veiculo.php', {
      method:'POST', body: fd, credentials:'same-origin'
    });
    const ct = r.headers.get('content-type')||'';
    if (!ct.includes('application/json')) {
      const txt = await r.text();
      console.error('[veic] submit não JSON', txt.slice(0,300));
      showToast('Erro ao enviar a solicitação.', 'danger');
      return;
    }
    const j = await r.json();
    console.log('[veic] submit resposta', j);

    if (j.ok) {
      const modalEl = document.getElementById('veicSocioModal');
      if (modalEl) {
        const instance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        instance.hide();
      }
      showToast(j.message || 'Solicitação registrada com sucesso!', 'success');

      // Atualiza o mês visível (usar veicAnoVar/veicMesVar)
      try { veicLoadAgregado(veicAnoVar, veicMesVar); }
      catch(err) { console.error('[veic] veicLoadAgregado pós-salvar falhou', err); }

      // Limpeza do formulário do modal
      form.reset();
            // Fallback de limpeza do backdrop/classe do body
      setTimeout(() => {
        document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
        document.body.classList.remove('modal-open');
        document.body.style.removeProperty('padding-right');
      }, 150);
      const blocoDep = document.getElementById('veic_bloco_dep');
      if (blocoDep) blocoDep.classList.add('d-none');
    } else {
      showToast(j.message || 'Não foi possível registrar a solicitação.', 'danger');
    }

  } catch (err) {
    console.error('[veic] erro submit', err);
    showToast('Falha de rede. Tente novamente.', 'danger');
  }
}

 // Renderiza linha “visual” (leitura) com botão excluir
  function renderPhoneReadRow(tr, phone) {
    const tbody = document.querySelector('#phones-table tbody');
    tr.innerHTML = '';
    
    const tdNum = document.createElement('td');
    tdNum.textContent = phone.numero;

    const tdTipo = document.createElement('td');
    tdTipo.textContent = phone.tipo.charAt(0).toUpperCase() + phone.tipo.slice(1);

    const tdAcoes = document.createElement('td');
    tdAcoes.className = 'text-end';
    const btnDel = document.createElement('button');
    btnDel.type = 'button';
    btnDel.className = 'btn btn-outline-danger btn-sm';
    btnDel.title = 'Excluir';
    btnDel.innerHTML = '<i class="bi bi-x-lg" style="font-size:1.1rem;"></i>';
    btnDel.onclick = () => deletePhoneRow(tr, phone.id);

    tdAcoes.appendChild(btnDel);

    tr.appendChild(tdNum);
    tr.appendChild(tdTipo);
    tr.appendChild(tdAcoes);
    tbody.appendChild(tr);
  }

// Salvar via AJAX
  async function savePhoneRow(tr) {
    try {
      const input = tr.querySelector('input[name="numtel"]');
      const tipo  = tr.querySelector('select[name="tiptel"]');
      if (!input || !tipo) return;

      const numero = input.value.trim();
      const tipoVal= tipo.value;

      if (!numero) throw new Error('Informe o telefone');
      if (!tipoVal) throw new Error('Informe o tipo');

      // Payload
      const fd = new FormData();
      //fd.append('csrf_token', getCsrf());
      fd.append('numero', numero);
      fd.append('tipo', tipoVal);
      fd.append('socio_id', document.querySelector('input[name="id"]').value);

      // Se quiser, já trate edição (id) no futuro:
      // const id = tr.dataset.id || ''; if (id) fd.append('id', id);

      const r = await fetch('/gestao_socios/modules/salvar_telefone.php', {
        method: 'POST',
        credentials: 'same-origin',
        body: fd
      });
      const j = await r.json();
      if (!j || !j.ok) throw new Error(j?.message || 'Falha ao salvar');

      if (window.showToast) showToast(j.message || 'Telefone salvo.', 'success');

      // Troca linha para modo visual com botão excluir
      renderPhoneReadRow(tr, {
        id: j.data?.id || '',
        numero: j.data?.numero || numero,
        tipo: j.data?.tipo || tipoVal
      });

    } catch (e) {
      console.error('[tel] save failed', e);
      if (window.showToast) showToast(e.message || 'Erro ao salvar telefone.', 'danger');
    }
  }

    // Excluir via AJAX
  async function deletePhoneRow(tr, id) {
    if (!id) { tr.remove(); return; }
    try {
      const fd = new FormData();
      
      fd.append('id', id);

      const r = await fetch('/gestao_socios/modules/excluir_telefone.php', {
        method: 'POST',
        credentials: 'same-origin',
        body: fd
      });
      const j = await r.json();
      if (!j || !j.ok) throw new Error(j?.message || 'Falha ao excluir');

      if (window.showToast) showToast(j.message || 'Telefone excluído.', 'success');
      tr.remove();
    } catch (e) {
      console.error('[tel] delete failed', e);
      if (window.showToast) showToast(e.message || 'Erro ao excluir telefone.', 'danger');
    }
  }
</script>

<script>
// 1) Estado do calendário deve vir ANTES de qualquer uso
var veicAnoVar = <?= (int)date('Y') ?>;
var veicMesVar = <?= (int)date('n') ?>;
console.log('[veic] estado inicial ano/mes', veicAnoVar, veicMesVar);

// 2) Função para buscar o fragmento
async function veicFetchGrid(ano, mes){
  try {
    console.log('[veic] fetch grid', {ano, mes});
    const r = await fetch(`/gestao_socios/modules/veiculo/fragmento_calendario.php?ano=${encodeURIComponent(ano)}&mes=${encodeURIComponent(mes)}`, { credentials:'same-origin' });
    const ct = r.headers.get('content-type')||'';
    console.log('[veic] grid CT=', ct, 'status=', r.status);
    if (!ct.includes('text/html')) {
      const txt = await r.text();
      console.error('[veic] grid não HTML', ct, txt.slice(0,300));
      return null;
    }
    return await r.text();
  } catch (e) {
    console.error('[veic] erro fetch grid', e);
    return null;
  }
}

// 3) Rebind de botões dos dias após injeção
function veicBindDayButtons(container){
  try {
    const btns = container.querySelectorAll('button[data-veic-data]');
    console.log('[veic] rebind day buttons:', btns.length);
    btns.forEach(btn=>{
      btn.addEventListener('click', () => veicAbrir(btn.getAttribute('data-veic-data')));
    });
  } catch (e) {
    console.error('[veic] bind day buttons falhou', e);
  }
}

function enableCellTap(container){
  const isMobile = window.matchMedia && window.matchMedia('(max-width: 576px)').matches;
  if (!isMobile) return;
  container.querySelectorAll('.row > .col').forEach(col=>{
    const btn = col.querySelector('button[data-veic-data]');
    const dayLabel = col.querySelector('.fw-semibold');
    if (btn && dayLabel) {
      dayLabel.style.cursor = 'pointer';
      dayLabel.addEventListener('click', () => {
        const ds = btn.getAttribute('data-veic-data');
        if (ds) veicAbrir(ds);
      }, { passive: true });
    }
  });
}


// 4) Troca de mês sem reload
async function veicChangeMonth(to){
  try {
    console.log('[veic] change month acionado:', to);

    if (to === 'today') {
      const now = new Date();
      veicAnoVar = now.getFullYear();
      veicMesVar = now.getMonth() + 1;
    } else if (to === 'prev') {
      const anoMesAtual = '<?= date('Y-m') ?>';
      const anoMesExib = `${String(veicAnoVar).padStart(4,'0')}-${String(veicMesVar).padStart(2,'0')}`;
      if (anoMesExib <= anoMesAtual) {
        console.warn('[veic] prev bloqueado', {anoMesExib, anoMesAtual});
        return;
      }
      veicMesVar -= 1;
      if (veicMesVar <= 0) { veicMesVar = 12; veicAnoVar -= 1; }
    } else if (to === 'next') {
      veicMesVar += 1;
      if (veicMesVar > 12) { veicMesVar = 1; veicAnoVar += 1; }
    } else {
      console.warn('[veic] parâmetro inválido', to);
      return;
    }

    const container = document.getElementById('cal-grid');
    if (!container) { console.error('[veic] container do grid não encontrado'); return; }

    container.innerHTML = '<div class="text-center py-3"><span class="spinner-border spinner-border-sm"></span> Carregando calendário...</div>';

    const html = await veicFetchGrid(veicAnoVar, veicMesVar);
    if (!html) { showToast('Erro ao carregar calendário', 'danger'); return; }

    document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
document.body.classList.remove('modal-open');
document.body.style.removeProperty('padding-right');

    container.innerHTML = html;
    veicBindDayButtons(container);  
    enableCellTap(container);
    veicLoadAgregado(veicAnoVar, veicMesVar);

    // Atualiza rótulo
    const rot = document.getElementById('veic-mes-rotulo');
    if (rot) {
      const nomes = ['','Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
      rot.textContent = `${nomes[veicMesVar]} / ${veicAnoVar}`;
    } else {
      console.warn('[veic] rótulo do mês não encontrado');
    }

    // Reanexa handlers dos dias
    veicBindDayButtons(container);

    // Placeholder count
    const infos = container.querySelectorAll('[class^="info-"], [class*=" info-"]');
    console.log('[veic] placeholders detectados (pós-injeção):', infos.length);

    // Preenche agregado do mês visível
    if (typeof veicLoadAgregado === 'function') {
      console.log('[veic] chamando veicLoadAgregado pós-fragmento', {ano: veicAnoVar, mes: veicMesVar});
      try { veicLoadAgregado(veicAnoVar, veicMesVar); }
      catch(err) { console.error('[veic] veicLoadAgregado pós-fragmento falhou', err); }
    } else {
      console.error('[veic] veicLoadAgregado não está definido');
    }

    // Mantém tab
    try {
      const url = new URL(location.href);
      url.searchParams.set('tab','veiculo');
      history.replaceState(null, '', url);
    } catch(e) {
      console.error('[veic] replaceState falhou', e);
    }
  } catch (e) {
    console.error('[veic] veicChangeMonth erro inesperado', e);
  }
}

// 5) Liga os botões (faça isso após a aba veiculo aparecer também)
document.getElementById('btn-cal-prev')?.addEventListener('click', () => veicChangeMonth('prev'));
document.getElementById('btn-cal-today')?.addEventListener('click', () => veicChangeMonth('today'));
document.getElementById('btn-cal-next')?.addEventListener('click', () => veicChangeMonth('next'));


//chacara
// Estado atual do calendário da chácara
let chAnoVar = new Date().getFullYear();
let chMesVar = new Date().getMonth() + 1; // 1..12

// Pega o token CSRF do hidden da página (mesmo usado no veículo)
function chGetCsrf() {
  const el = document.querySelector('input[name="csrf_token"]');
  return el ? el.value : '';
}

// Atualiza rótulo do mês no cabeçalho
function chUpdateMonthLabel(ano, mes) {
  const nomes = ['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
  const lab = document.getElementById('ch-mes-rotulo');
  if (lab) lab.textContent = `${nomes[mes-1]} ${ano}`;
}

async function chChangeMonth(ano, mes) {
  try {
    chAnoVar = ano; chMesVar = mes;
    chUpdateMonthLabel(ano, mes);

    // Limpa qualquer backdrop órfão (caso estivesse aberto um modal)
    document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('padding-right');

    const url = `/gestao_socios/modules/locacoes/fragmento_chacara.php?ano=${encodeURIComponent(ano)}&mes=${encodeURIComponent(mes)}`;
    const r = await fetch(url, { credentials: 'same-origin' });
    const html = await r.text();

    const grid = document.querySelector('#ch-grid');
    if (!grid) return;
    grid.innerHTML = html;

    // Bind dos botões Reservar da grade e status do mês
    chBindDayButtons(grid);
    await chLoadStatus(ano, mes);
  } catch (e) {
    console.error('[ch] changeMonth failed', e);
  }
}

function chBindDayButtons(container) {
  const btns = container.querySelectorAll('button[data-ch-data]');
  btns.forEach(btn => {
    btn.addEventListener('click', () => chAbrir(btn.getAttribute('data-ch-data')));
  });
}

async function chLoadStatus(ano, mes) {
  try {
    const r = await fetch(`/gestao_socios/modules/locacoes/listar_status.php?ano=${encodeURIComponent(ano)}&mes=${encodeURIComponent(mes)}`, { credentials: 'same-origin' });
    const j = await r.json();
    if (!j || !j.ok) return;

    const map = {}; (j.data || []).forEach(it => { map[it.data_reserva] = (it.status || '').toLowerCase(); });

    const totalDias = new Date(ano, mes, 0).getDate();
    for (let d = 1; d <= totalDias; d++) {
      const ds = `${ano}-${String(mes).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
      const cont = document.querySelector(`.ch-info-${ds}`);
      if (!cont) continue;

      const st = map[ds] || '';
      let badge = `<span class="badge text-bg-success">Livre</span>`;
      if (st === 'pendente') badge = `<span class="badge text-bg-warning text-dark">Pendente</span>`;
      if (st === 'aprovada') badge = `<span class="badge text-bg-danger">Reservada</span>`;

      cont.innerHTML = badge;

      // Desktop: se reservada, esconde botão
      const btn = cont.closest('.cal-body')?.querySelector('button[data-ch-data]');
      if (btn) btn.classList.toggle('d-none', st === 'aprovada');

      // Mobile: versão “mini” com ícone + ação (só quando livre/pendente)
      const isBooked = (st === 'aprovada');
      const mobileMini = `
        <span class="ch-mini">
          <span class="ch-mini-line">
            ${isBooked ? '<i class="bi bi-x-circle text-danger"></i>' : '<i class="bi bi-house-check text-success"></i>'}
          </span>
          ${isBooked ? '' : `<button type="button" class="ch-mini-act" data-ch-act="${ds}" aria-label="Reservar"><i class="bi bi-plus-circle"></i></button>`}
        </span>`;
      // Acrescenta sem remover o badge
      cont.insertAdjacentHTML('beforeend', mobileMini);
    }

    // Liga os botões mobile “+”
    document.querySelectorAll('button.ch-mini-act').forEach(el => {
      el.onclick = () => {
        const ds = el.getAttribute('data-ch-act');
        if (ds) chAbrir(ds);
      };
    });
  } catch (e) {
    console.error('[ch] loadStatus failed', e);
  }
}

function chInitNav() {
  const btnPrev = document.getElementById('ch-prev');
  const btnNext = document.getElementById('ch-next');
  const btnToday = document.getElementById('ch-today');
  if (btnPrev) btnPrev.onclick = () => {
    let a = chAnoVar, m = chMesVar - 1; if (m < 1) { m = 12; a--; } chChangeMonth(a, m);
  };
  if (btnNext) btnNext.onclick = () => {
    let a = chAnoVar, m = chMesVar + 1; if (m > 12) { m = 1; a++; } chChangeMonth(a, m);
  };
  if (btnToday) btnToday.onclick = () => {
    const d = new Date(); chChangeMonth(d.getFullYear(), d.getMonth() + 1);
  };
}

function chAbrir(dataStr) {
  try {
    // Preenche data + CSRF
    const form = document.getElementById('chForm');
    if (!form) return;
    form.reset();
    form.querySelector('input[name="data_reserva"]').value = dataStr;
    form.querySelector('input[id="ch_data_visu"]').value =  dataStr.split('-').reverse().join('/');

    const csrf = chGetCsrf();
    const csrfField = form.querySelector('input[name="csrf_token"]');
    if (csrfField) csrfField.value = csrf;

    // Exibir/ocultar campos conforme tipo
    const tipoSel = form.querySelector('select[name="tipo_locatario"]');
    const depSel  = form.querySelector('select[name="dependente_id"]');
    const parInp  = form.querySelector('input[name="nome_parente"]');

    function syncTipo() {
      const v = (tipoSel?.value || 'socio');
      if (depSel) depSel.closest('.mb-3')?.classList.toggle('d-none', v !== 'dependente');
      if (parInp) parInp.closest('.mb-3')?.classList.toggle('d-none', v !== 'parente');
    }
    if (tipoSel) {
      if (!tipoSel.dataset.bound) {
        tipoSel.addEventListener('change', syncTipo);
        tipoSel.dataset.bound = '1';
      }
      syncTipo();
    }

    // Abre modal
    const el = document.getElementById('chModal');
    if (!el) return;
    const inst = bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el, { backdrop: true, keyboard: true });
    inst.show();

    // Bind submit uma única vez
    if (!form.dataset.bound) {
      form.addEventListener('submit', chSubmit, { capture: true });
      form.dataset.bound = '1';
    }
  } catch (e) {
    console.error('[ch] abrir failed', e);
  }
}

async function chSubmit(e) {
  e.preventDefault();
  const form = e.currentTarget;
  const btn = form.querySelector('button[type="submit"]');
  try {
    if (btn) { btn.disabled = true; btn.dataset.txt = btn.textContent; btn.textContent = 'Enviando...'; }
    const fd = new FormData(form);

    const r = await fetch('/gestao_socios/modules/locacoes/salvar_reserva.php', {
      method: 'POST',
      credentials: 'same-origin',
      body: fd
    });
    const ct = r.headers.get('content-type')||'';
    if (!ct.includes('application/json')) {
      const txt = await r.text();
      throw new Error(txt.slice(0,300) || 'Resposta inválida');
    }
    const j = await r.json();
    if (!j.ok) throw new Error(j.message || 'Falha ao reservar');

    // Sucesso: fecha modal pela API
    const el = document.getElementById('chModal');
    if (el) {
      const inst = bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
      inst.hide();
    }

    // Limpeza de backdrop e body (caso tenha overlay pendente)
    setTimeout(() => {
      document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
      document.body.classList.remove('modal-open');
      document.body.style.removeProperty('padding-right');
    }, 150);

    // Feedback + recarregar status do mês
    if (window.showToast) showToast(j.message || 'Reserva registrada.', 'success');
    await chLoadStatus(chAnoVar, chMesVar);
  } catch (e2) {
    console.error('[ch] submit failed', e2);
    if (window.showToast) showToast(e2.message || 'Erro ao reservar.', 'danger');
  } finally {
    if (btn) { btn.disabled = false; btn.textContent = btn.dataset.txt || 'Enviar'; }
  }
}

document.addEventListener('DOMContentLoaded', () => {
  // Inicializa nav e primeira carga
  chInitNav();
  const d = new Date();
  chChangeMonth(d.getFullYear(), d.getMonth() + 1);
});

</script>

<script>
// Utilitário: fecha modal pela API (se existir) e aplica fallback
function closeModalSafely(modalId) {
  try {
    const el = document.getElementById(modalId);
    if (el) {
      const inst = bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
      inst.hide();
    }
  } catch (e) {
    console.warn('[modal] hide via API falhou', modalId, e);
  } finally {
    // Fallback após a animação
    setTimeout(() => {
      document.querySelectorAll('.modal-backdrop').forEach(n => n.remove());
      document.body.classList.remove('modal-open');
      document.body.style.removeProperty('padding-right');
    }, 150);
  }
}

// Limpa backdrops e body antes/depois de trocar mês do veículo
async function veicChangeMonthSafe(ano, mes) {
  // pré-limpeza defensiva
  document.querySelectorAll('.modal-backdrop').forEach(n => n.remove());
  document.body.classList.remove('modal-open');
  document.body.style.removeProperty('padding-right');

  await veicChangeMonth(ano, mes);

  // pós-limpeza defensiva (se algo ficou)
  setTimeout(() => {
    document.querySelectorAll('.modal-backdrop').forEach(n => n.remove());
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('padding-right');
  }, 50);
}

// Bind idempotente do modal do veículo
(function initVeicModalGuards() {
  const modalEl = document.getElementById('veicSocioModal');
  if (!modalEl) return;

  // 1) Ao abrir, zera algum resquício anterior
  modalEl.addEventListener('show.bs.modal', () => {
    // remove qualquer backdrop pendente antes de abrir novamente
    document.querySelectorAll('.modal-backdrop').forEach(n => n.remove());
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('padding-right');
  }, { once: false });

  // 2) Ao clicar no 'X' ou no botão 'Fechar', usar API e fallback
  const btnClose = modalEl.querySelector('.btn-close');
  const btnFechar = modalEl.querySelector('[data-veic-fechar]');
  if (btnClose && !btnClose.dataset.bound) {
    btnClose.addEventListener('click', (ev) => {
      ev.preventDefault();
      closeModalSafely('veicSocioModal');
    });
    btnClose.dataset.bound = '1';
  }
  if (btnFechar && !btnFechar.dataset.bound) {
    btnFechar.addEventListener('click', (ev) => {
      ev.preventDefault();
      closeModalSafely('veicSocioModal');
    });
    btnFechar.dataset.bound = '1';
  }

  // 3) Evento hide: garantir limpeza, mesmo quando fechado por ESC
  modalEl.addEventListener('hidden.bs.modal', () => {
    setTimeout(() => {
      document.querySelectorAll('.modal-backdrop').forEach(n => n.remove());
      document.body.classList.remove('modal-open');
      document.body.style.removeProperty('padding-right');
    }, 50);
  });

  // 4) Submit de sucesso já deve chamar closeModalSafely('veicSocioModal') no seu handler;
  // reforço: se houver um botão submit com id, forçamos um listener único
  const form = modalEl.querySelector('form#veicSocioForm');
  if (form && !form.dataset.boundSubmit) {
    form.addEventListener('submit', async (e) => {
      // seu fluxo existente fará fetch e, no sucesso:
      // closeModalSafely('veicSocioModal'); veicLoadAgregado(veicAnoVar, veicMesVar);
      // não replicamos aqui para evitar conflito com seu handler
    }, { capture: true });
    form.dataset.boundSubmit = '1';
  }
})();

// Ajuste dos botões de navegação do calendário do veículo para usar a versão segura
(function wireVeicNavSafe() {
  const prev = document.getElementById('btn-cal-prev');
  const next = document.getElementById('btn-cal-next');
  const today = document.getElementById('btn-cal-today');
  if (prev && !prev.dataset.bound) {
    prev.addEventListener('click', () => {
      let a = veicAnoVar, m = veicMesVar - 1; if (m < 1) { m = 12; a--; }
      veicChangeMonthSafe(a, m);
    });
    prev.dataset.bound = '1';
  }
  if (next && !next.dataset.bound) {
    next.addEventListener('click', () => {
      let a = veicAnoVar, m = veicMesVar + 1; if (m > 12) { m = 1; a++; }
      veicChangeMonthSafe(a, m);
    });
    next.dataset.bound = '1';
  }
  if (today && !today.dataset.bound) {
    today.addEventListener('click', () => {
      const d = new Date(); veicChangeMonthSafe(d.getFullYear(), d.getMonth() + 1);
    });
    today.dataset.bound = '1';
  }
})();

// Se seu fluxo abre o modal pelo ícone “+” em mobile, garanta que o close padrão (X/Fechar) também usa a API
// e que, no sucesso do envio, você chama:
//   closeModalSafely('veicSocioModal');
//   veicLoadAgregado(veicAnoVar, veicMesVar);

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


// Zoom da foto por clique
document.addEventListener('click', function(e) {
  const img = e.target.closest('img.dep-photo');
  if (!img) return;
  const modalImg = document.getElementById('depPhotoModalImg');
  modalImg.src = img.src;
  const modal = new bootstrap.Modal(document.getElementById('depPhotoModal'));
  modal.show();
});

// Entrar em modo edição no card existente
function depEnterEditCard(btn) {
  const col = btn.closest('.col') || btn.closest('[class*="col-"]');
  const card = btn.closest('.dep-card');
  logDep('depEnterEditCard:start', { col, card, btn });

  if (!card) { logDep('depEnterEditCard:fail', 'card not found'); return; }

  // Snapshot do estado original
  const snap = snapshotFromReadCard(card);
  if (col) setSnapshot(col, snap);

  // Template
  const tpl = document.getElementById('tpl-dep-edit-card');
  if (!tpl || !tpl.content) { logDep('depEnterEditCard:fail', '#tpl-dep-edit-card not found'); return; }
  const colTpl = tpl.content.querySelector('.col');
  if (!colTpl) { logDep('depEnterEditCard:fail', 'template missing .col'); return; }
  const node = colTpl.cloneNode(true);

  // Preenche via snapshot
  const id = snap.id ? String(snap.id) : '';
  const fotoAtual = snap.foto || '';
  const nome = snap.nome || '';
  const dataISO = snap.data_nascimento || '';
  const documento = snap.documento || '';
  const parentescoId = snap.parentesco || '';

  const cardBody = node.querySelector('.card-body');
  const photoBlock = cardBody?.children?.[0];

  if (fotoAtual && photoBlock) {
    photoBlock.innerHTML = `
      <img src="../images/dependentes/${escapeHtml(fotoAtual)}" class="img-thumbnail dep-photo" alt="Foto">
      <input type="file" name="dependentes[foto][]" class="form-control mt-2" accept="image/*">
      <input type="hidden" name="dependentes[foto_atual][]" value="${escapeHtml(fotoAtual)}">
      <input type="hidden" name="dependentes[id][]" value="${escapeHtml(id)}">
    `;
  } else if (photoBlock) {
    if (!photoBlock.querySelector('input[name="dependentes[foto_atual][]"]')) {
      const h1 = document.createElement('input');
      h1.type = 'hidden'; h1.name = 'dependentes[foto_atual][]'; h1.value = '';
      photoBlock.appendChild(h1);
    }
    if (!photoBlock.querySelector('input[name="dependentes[id][]"]')) {
      const h2 = document.createElement('input');
      h2.type = 'hidden'; h2.name = 'dependentes[id][]'; h2.value = id;
      photoBlock.appendChild(h2);
    }
  }

  node.querySelector('input[name="dependentes[nome][]"]')?.setAttribute('value', nome);
  const dt = node.querySelector('input[name="dependentes[data_nascimento][]"]');
  if (dt) dt.value = dataISO || '';
  const cpf = node.querySelector('input[name="dependentes[documento][]"]');
  if (cpf) cpf.value = documento || '';
  const sel = node.querySelector('select[name="dependentes[parentesco][]"]');
  if (sel && parentescoId) sel.value = String(parentescoId);

  const isHomologado = /homologado/i.test(snap.status_html || '');
  if (isHomologado) {
    if (dt) dt.readOnly = true;
    if (cpf) cpf.readOnly = true;
    if (sel) sel.disabled = true;
    const statusHint = node.querySelector('[data-status]');
    if (statusHint) statusHint.textContent = 'Alguns dados não podem ser alterados após homologação.';
  }

  // Substitui no DOM
  if (col) {
  // Substitui
  col.replaceWith(node);

  // Após replace, recupere o novo .col (irmão da antiga posição)
  const newCol = (function() {
    // node é a .col clonada
    return node; // já é a .col do template
  })();

  // Copia o dataset do snapshot para o novo .col
  if (newCol) {
    try {
      newCol.dataset.depSnapshot = JSON.stringify(snap);
      newCol.dataset.depId = snap.id || ''; // mantém ajuda para localizar por id
      logDep('depEnterEditCard:copiedSnapshotToNewCol', { newCol, snap });
    } catch (e) {
      logDep('depEnterEditCard:copySnapshotError', e);
    }
  }

  logDep('depEnterEditCard:done', { replaced: true, withCol: true });
} else {
  // fallback: troca só o card
  card.closest('.card')?.replaceWith(node.firstElementChild);
  logDep('depEnterEditCard:done', { replaced: true, withCol: false });
}

}


function depCancelCard(btn) {
  const editCard = btn.closest('.dep-card');
  const parentCard = editCard?.closest('.card');
  let col = editCard?.closest('.col') || editCard?.closest('[class*="col-"]');
  logDep('depCancelCard:start', { editCard, col });

  let depId = editCard?.querySelector('input[name="dependentes[id][]"]')?.value || '';
  depId = depId ? String(depId) : '';
  

  // Tenta ler snapshot do col encontrado
  let snap = col ? getSnapshot(col) : null;

  // Se não há ID (novo dependente) e não há snapshot, remova o card
  if (!depId) {
    logDep('depCancelCard:newNoId', null);
    if (col) col.remove();
    else parentCard?.remove();
    // Opcional: reabilitar botão "Adicionar Dependente"
    const addBtn = document.getElementById('btn-add-dependente');
    if (addBtn) addBtn.disabled = false;
    return;
  }

  // Se não tem col ou snapshot, tente localizar pelo data-dep-id
  if (!snap) {
    const container = document.getElementById('dep-cards') || document.querySelector('#dep-cards');
    if (container && depId) {
      const guess = container.querySelector(`.col[data-dep-id="${CSS.escape(depId)}"]`);
      if (guess) {
        col = guess;
        snap = getSnapshot(col);
        logDep('depCancelCard:foundColById', { depId, col, snap });
      }
    }
  }

  // Se ainda não houver snapshot, fallback mínimo (inputs)
  if (!snap) {
    logDep('depCancelCard:fallbackInputs', { reason: 'snapshot not found' });
    const fallback = {
      id: depId ? Number(depId) : null,
      foto: editCard.querySelector('input[name="dependentes[foto_atual][]"]')?.value || '',
      foto_url: '',
      nome: editCard.querySelector('input[name="dependentes[nome][]"]')?.value || '',
      data_nascimento: editCard.querySelector('input[name="dependentes[data_nascimento][]"]')?.value || '',
      documento: editCard.querySelector('input[name="dependentes[documento][]"]')?.value || '',
      parentesco: editCard.querySelector('select[name="dependentes[parentesco][]"]')?.value || '',
      status_html: data.status_html 
        || prevSnap.status_html 
        || '<span class="badge bg-warning text-dark">Pendente</span>'
    };
    const readCol = renderReadCard(fallback);
    if (col) {
      col.replaceWith(readCol);
    } else {
      parentCard?.replaceWith(readCol.firstElementChild);
    }
    return;
  }

  // Render a partir do snapshot real
  const readCol = renderReadCard(snap);
  readCol.dataset.depSnapshot = JSON.stringify(snap);
  if (col) {
    col.replaceWith(readCol);
  } else {
    parentCard?.replaceWith(readCol.firstElementChild);
  }
  logDep('depCancelCard:done', { restoredFromSnapshot: true, depId: snap.id });
}

function initDepSnapshots() {
  const container = document.getElementById('dep-cards') || document.querySelector('#dep-cards');
  if (!container) return;
  container.querySelectorAll('.col').forEach(col => {
    const card = col.querySelector('.dep-card');
    if (!card) return;
    const snap = snapshotFromReadCard(card);
    setSnapshot(col, snap);
  });
  logDep('initDepSnapshots:ok', null);
}

// Chamar no DOMContentLoaded ou após montar os cards
document.addEventListener('DOMContentLoaded', initDepSnapshots);


function depAddCard() {
  const container = document.getElementById('dep-cards');
  const tpl = document.getElementById('tpl-dep-edit-card');
  const node = tpl.content.firstElementChild.cloneNode(true);
  container.prepend(node);
  document.getElementById('btn-add-dependente').disabled = true;
}

function depSaveCard(btn) {
  const col = btn.closest('.col');
  const card = btn.closest('.dep-card');
  const inputs = card.querySelectorAll('input, select');
  const formData = new FormData();
  let valido = true;
  //const linha = btn.closest('tr');

  inputs.forEach((input) => {
    if (input.hasAttribute('required') && !String(input.value || '').trim()) 
        valido = false;
    if (input.classList.contains('cpf') && !validaCPF(input.value)) 
        valido = false;
  });

  if (!valido) { showToast('Verifique os campos obrigatórios/CPF.', 'danger'); return; }

  formData.append('socio_id', document.querySelector('input[name="id"]').value);
 
  // Coleta campos não-arquivo
  inputs.forEach(function(input) {
    if (input.type !== 'file' && input.name) {
      formData.append(input.name, input.value);
    }
  });

  // Foto: compatível com seu back atual (campo 'foto' simples) e também com dependentes[foto][]
  const fotoInputs = [
    ...card.querySelectorAll('input[type="file"][name="foto"]'),
    ...card.querySelectorAll('input[type="file"][name="dependentes[foto][]"]')
  ];
  for (const f of fotoInputs) {
    if (f.files && f.files[0]) {
      // Quando é dependentes[foto][], manter o mesmo name; quando é 'foto', usar 'foto'
      formData.append(f.name || 'foto', f.files[0]);
      break; // apenas uma foto por dependente
    }
  }

  // Documentos: suporta 'dependentes[documentos][]' e 'documentos[]'
  const docsInputs = [
    ...card.querySelectorAll('input[type="file"][name="dependentes[documentacao][]"]'),
    ...card.querySelectorAll('input[type="file"][name="documentacao[]"]')
  ];
  for (const di of docsInputs) {
    if (di.files && di.files.length) {
      for (const file of di.files) {
        // Se o input já é dependentes[documentos][], mantém o name; se for documentos[], envia como documentos[]
        formData.append(di.name, file);
      }
    }
  }

  btn.disabled = true;

const dependentesTab = document.getElementById('dependentes');
if (dependentesTab) 
    dependentesTab.style.pointerEvents = 'none';
showDepSavingOverlay(true);


  fetch('ajax_save_dependente.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if (!data || !data.success) throw new Error(data?.message || 'Falha ao salvar dependente.');
      showToast(data.message || 'Dependente salvo.', 'success');
      const readCol = renderReadCard({
        id: data.dependente_id,
        foto: data.foto || '',
        foto_url: data.foto_url || '',
        nome: data.nome || '',
        data_nascimento: data.data_nascimento || '',
        documento: data.documento || '',
        parentesco: data.parentesco || '',
        status_html: '<span class="badge bg-warning text-dark">Pendente</span>'
      });
      col.replaceWith(readCol);
      const addBtn = document.getElementById('btn-add-dependente');
      if (addBtn) addBtn.disabled = false;
    })
    .catch(err => {
      console.error('[dep] save error', err);
      showToast(err.message || 'Erro ao salvar dependente.', 'danger');
    })
    .finally(() => { 
      
      btn.disabled = false; 
      if (dependentesTab) dependentesTab.style.pointerEvents = '';
        showDepSavingOverlay(false);  

    });
}

function depDeleteCard(btn) {
  // Aceita qualquer elemento dentro do card (inclusive vindo do modal)
  const col = btn.closest?.('.col') || document.querySelector('#dep-cards .col[data-pending-delete="1"]');
  if (!col) { showToast('Contexto inválido.', 'danger'); return; }

  const id = col.dataset?.depId || col.querySelector('input[name="dependentes[id][]"]')?.value || '';
  if (!id) { showToast('ID inválido.', 'danger'); return; }

  // Se o fluxo vier do modal, desabilita botão confirmar para evitar duplo clique
  const confirmModal = document.getElementById('confirmDeleteDepModal');
  const confirmBtn = confirmModal ? confirmModal.querySelector('#btn-confirm-delete-dep') : null;
  if (confirmBtn) confirmBtn.disabled = true;

  const fd = new FormData();
  fd.append('id', id);
  

  fetch('ajax_delete_dependente.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      if (!data || !data.success) throw new Error(data?.message || 'Falha ao excluir.');
      showToast('Dependente excluído.', 'success');

      // Fecha modal se aberto
      if (confirmModal) {
        const inst = bootstrap.Modal.getOrCreateInstance(confirmModal);
        inst.hide();
      }

      // Remove o card
      col.remove();

      // Reabilita o botão adicionar
      const addBtn = document.getElementById('btn-add-dependente');
      if (addBtn) addBtn.disabled = false;
    })
    .catch(err => {
      console.error('[dep] delete error', err);
      showToast(err.message || 'Erro ao excluir.', 'danger');
    })
    .finally(() => {
      if (confirmBtn) confirmBtn.disabled = false;
      // Limpa marcação de pending-delete, se for usada
      if (col && col.hasAttribute('data-pending-delete')) col.removeAttribute('data-pending-delete');
    });
}

function statusFromHtml(html) {
  const tmp = document.createElement('div');
  tmp.innerHTML = html || '';
  const txt = (tmp.textContent || '').trim().toLowerCase();
  if (txt.includes('homologado')) return 'homologado';
  if (txt.includes('reprovado')) return 'reprovado';
  return 'pendente';
}

function renderReadCard(data) {
  const col = document.createElement('div');
  col.className = 'col';
  col.dataset.depId = data.id || '';

  const parNome = DEP_PARENTESCOS[String(data.parentesco || '')] || '';

  const fotoPath = data.foto_url
    ? (data.foto_url.startsWith('../') ? data.foto_url : `../${data.foto_url}`)
    : (data.foto ? `../images/dependentes/${data.foto}` : '');

  const fotoHTML = fotoPath
    ? `<img src="${escapeHtml(fotoPath)}" class="img-thumbnail dep-photo mb-2" alt="Foto">`
    : `<div class="text-secondary mb-2">Sem foto</div>`;

  col.innerHTML = `
    <div class="card dep-card h-100">
      <div class="card-body d-flex gap-3 align-items-start">
        <div class="text-center" style="min-width: 160px;">
          ${fotoHTML}
          <input type="hidden" name="dependentes[foto_atual][]" value="${escapeHtml(data.foto || '')}">
          ${data.id ? `<input type="hidden" name="dependentes[id][]" value="${escapeHtml(String(data.id))}">` : ''}
          <div class="mt-1" data-docs-slot><span class="text-muted small">Verificando documentos...</span></div>
        </div>

        <div class="flex-grow-1">
          <h6 class="mb-1" data-field="nome">${escapeHtml(data.nome || '')}</h6>
          <div class="text-muted small" data-field="nascimento">Nascimento: ${data.data_nascimento ? escapeHtml(formatarData(data.data_nascimento)) : ''}</div>
          <div class="text-muted small" data-field="cpf">CPF: ${escapeHtml(data.documento || '')}</div>
          <div class="text-muted small" data-field="parentesco">Parentesco: ${escapeHtml(parNome)}</div>
          <div class="mt-2">${data.status_html || '<span class="badge bg-warning text-dark">Pendente</span>'}</div>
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
  `;

  // Ver docs assíncrono (ajuste o caminho correto para esta página)
  const plain = statusFromHtml(data.status_html);
  queueMicrotask(() => preencherDocsSlot(col, data.id, plain));
  return col;
}

function showDepSavingOverlay(show=true) {
  const ov = document.getElementById('dep-saving-overlay');
  if (!ov) return;
  ov.classList.toggle('d-none', !show);
}

function preencherDocsSlot(colEl, dependenteId, dependenteStatus) {
  const slot = colEl.querySelector('[data-docs-slot]');
  if (!slot || !dependenteId) return;
  // Ajuste o caminho conforme esta página
  fetch('listar_docs_dependente.php?dependente_id=' + encodeURIComponent(dependenteId))
    .then(r => r.json())
    .then(j => {
      if (!j.success) { slot.innerHTML = '<span class="text-danger small">Erro ao verificar documentos</span>'; return; }
      if (!j.docs || !j.docs.length) { slot.innerHTML = '<span class="text-muted small">Sem documento</span>'; return; }
      const statusArg = `'${String(dependenteStatus || '').replace(/'/g,"\\'")}'`;
      slot.innerHTML = `
        <button type="button" class="btn btn-outline-primary btn-sm"
                onclick="verDocsDependente(${Number(dependenteId)}, ${statusArg})">
          Ver documentos
        </button>`;
    })
    .catch(() => { slot.innerHTML = '<span class="text-danger small">Falha ao verificar documentos</span>'; });
}


// Abre modal e liga a confirmação
function depConfirmDeleteCard(btn) {
  const col = btn.closest('.col');
  if (!col) return;

  // guarda referência do card que será excluído
  const modalEl = document.getElementById('confirmDeleteDepModal');
  const confirmBtn = document.getElementById('btn-confirm-delete-dep');

  // Remove listeners anteriores para evitar múltiplas execuções
  const newConfirmBtn = confirmBtn.cloneNode(true);
  confirmBtn.parentNode.replaceChild(newConfirmBtn, confirmBtn);

  // Ao confirmar, executa a exclusão e fecha o modal
  newConfirmBtn.addEventListener('click', function() {
    // Reaproveita a função existente
    const fakeBtn = col.querySelector('.btn.btn-outline-danger'); // qualquer btn do card serve para achar o contexto
    depDeleteCard(fakeBtn);
    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
  });

  bootstrap.Modal.getOrCreateInstance(modalEl).show();
}

</script>

<script>
// Prévia da foto no card de edição (novo ou existente)
document.addEventListener('change', function(e) {
  const fileInput = e.target.closest('input[type="file"][name="dependentes[foto][]"]');
  if (!fileInput) return;

  const file = fileInput.files && fileInput.files[0];
  if (!file) return;

  // Validações básicas opcionais (tipo e tamanho)
  const okType = /^image\//.test(file.type);
  const okSize = file.size <= 5 * 1024 * 1024; // 5MB
  if (!okType) { showToast('Selecione uma imagem válida.', 'danger'); return; }
  if (!okSize) { showToast('A imagem deve ter no máximo 5 MB.', 'danger'); return; }

  const card = fileInput.closest('.dep-card');
  if (!card) return;

  const reader = new FileReader();
  reader.onload = function(evt) {
    const url = evt.target.result;
    // Procura uma imagem existente (prévia) nesse bloco visual da foto
    let img = card.querySelector('img.dep-photo');
    if (!img) {
      // Se ainda não existe img (mostrava "Sem foto"), cria uma
      // O input file e os hiddens costumam estar no primeiro bloco do card
      const imgContainer = fileInput.parentElement || card.querySelector('.card-body > div:first-child');
      if (!imgContainer) return;
      // Remove texto "Sem foto" se houver
      const semFoto = imgContainer.querySelector('.text-secondary');
      if (semFoto) semFoto.remove();
      img = document.createElement('img');
      img.className = 'img-thumbnail dep-photo';
      img.alt = 'Prévia da foto';
      // Insere a imagem antes do input file para manter layout
      imgContainer.insertBefore(img, fileInput);
    }
    img.src = url;
  };
  reader.readAsDataURL(file);
});

document.addEventListener('change', function(e){
  const input = e.target.closest('input[type="file"][name="foto"]');
  if (!input) return;

  const file = input.files && input.files[0];
  if (!file) return;

  const okType = /^image\//.test(file.type);
  const okSize = file.size <= 5 * 1024 * 1024; // 5MB
  if (!okType) { showToast('Selecione uma imagem válida.', 'danger'); return; }
  if (!okSize) { showToast('A imagem deve ter no máximo 5 MB.', 'danger'); return; }

  const reader = new FileReader();
  reader.onload = function(evt){
    const url = evt.target.result;
    const img = document.getElementById('foto-preview'); // coloque id no <img>
    if (img) img.src = url;
  };
  reader.readAsDataURL(file);
});

function getStatusFromBadgeByDepId(dependenteId) {
  const col = document.querySelector(`.col[data-dep-id="${CSS.escape(String(dependenteId))}"]`);
  if (!col) return 'pendente';
  const badgeTxt = (col.querySelector('.badge')?.textContent || '').trim().toLowerCase();
  if (badgeTxt.includes('homologado')) return 'homologado';
  if (badgeTxt.includes('reprovado')) return 'reprovado';
  return 'pendente';
}

function verDocsDependente(dependenteId, statusOpt) {
  const list = document.getElementById('docsDepList');
  const wrapper = document.getElementById('docsUploadWrapper');
  const depIdInput = document.getElementById('uploadDepId');
  const msg = document.getElementById('docsUploadMsg');

  list.innerHTML = '<div class="text-muted">Carregando...</div>';
  msg.textContent = '';
  depIdInput.value = String(dependenteId || '');

  // Determina status
  const status = statusOpt || getStatusFromBadgeByDepId(dependenteId);
  // Exibe formulário de upload apenas se pendente
  if (status === 'pendente') wrapper.classList.remove('d-none');
  else wrapper.classList.add('d-none');

  fetch('listar_docs_dependente.php?dependente_id=' + encodeURIComponent(dependenteId))
    .then(r=>r.json())
    .then(j=>{
      if (!j.success) {
        list.innerHTML = '<div class="text-danger">Erro: '+(j.message||'Falha ao listar documentos')+'</div>';
        return;
      }
      if (!j.docs || !j.docs.length) {
        list.innerHTML = '<div class="text-muted">Nenhum documento anexado.</div>';
        return;
      }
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
    .catch(()=>{
      list.innerHTML = '<div class="text-danger">Falha ao carregar documentos.</div>';
    });

  const m = new bootstrap.Modal(document.getElementById('modalDocsDep'));
  m.show();
}



function getCardColFromBtn(btn) {
  return btn.closest('.col');
}



document.querySelectorAll('#dep-cards .col').forEach(col => {
  const card = col.querySelector('.dep-card');
  if (!card) return;
  const snap = snapshotFromReadCard(card);
  setSnapshot(col, snap);
});

</script>
