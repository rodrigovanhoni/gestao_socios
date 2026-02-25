<?php
// edit_socio.php — Painel do Diretor, unificado com UX do form_edicao_socio (sócio)
// Diretor pode editar todos os dados (sem travas por homologação no front)

require_once 'includes/db.php';
require_once 'includes/header.php';

$conn = db_connect();

// Carrega sócio por ID (ajuste de entrada conforme sua rota)
$socio_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($socio_id <= 0) { echo 'ID inválido.'; exit; }

// Busca dados principais
$stmt = $conn->prepare("SELECT * FROM socios WHERE id = ?");
$stmt->bind_param("i", $socio_id);
$stmt->execute();
$res = $stmt->get_result();
if (!$res->num_rows) { echo 'Sócio não encontrado.'; exit; }
$socio = $res->fetch_assoc();

// Endereço
$stmte = $conn->prepare("SELECT * FROM enderecos WHERE socio_id = ?");
$stmte->bind_param("i", $socio['id']);
$stmte->execute();
$endereco = $stmte->get_result()->fetch_assoc() ?: [];

// Telefones
$stmtt = $conn->prepare("SELECT id, numero, tipo FROM telefones WHERE socio_id = ?");
$stmtt->bind_param("i", $socio['id']);
$stmtt->execute();
$telefones = $stmtt->get_result()->fetch_all(MYSQLI_ASSOC);

// Dependentes
$stmtd = $conn->prepare("SELECT id, nome, data_nascimento, documento, parentesco, foto, status, motivo_rejeicao FROM dependentes WHERE socio_id = ? ORDER BY id DESC");
$stmtd->bind_param("i", $socio['id']);
$stmtd->execute();
$dependentes = $stmtd->get_result()->fetch_all(MYSQLI_ASSOC);

// Parentescos
$stmp = $conn->prepare("SELECT id, nome FROM parentescos ORDER BY nome");
$stmp->execute();
$parentescos = $stmp->get_result()->fetch_all(MYSQLI_ASSOC);

// Helpers
function par_nome($parentescos, $id) {
  foreach ($parentescos as $p) if ((int)$p['id'] === (int)$id) return $p['nome'];
  return '';
}

$_SESSION['csrf_token'] = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(16));
?>
<link rel="stylesheet" href="../css/mobile2.css">

<form method="POST" action="process_update_socio.php" enctype="multipart/form-data" class="p-4 border rounded bg-light" id="form-socio" novalidate>
  <input type="hidden" name="id" value="<?=htmlspecialchars($socio['id'])?>">
  <input type="hidden" name="cpf" value="<?=htmlspecialchars($socio['cpf'])?>">
  <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['csrf_token'])?>">

  <div id="save-fixed-header" class="mb-3">
    <button type="submit" class="btn btn-success w-100">Salvar Alterações</button>
  </div>

  <ul class="nav nav-tabs" id="myTab" role="tablist">
    <li class="nav-item"><button class="nav-link active" id="socio-tab" data-bs-toggle="tab" data-bs-target="#socio" type="button" role="tab">Dados do Sócio</button></li>
    <li class="nav-item"><button class="nav-link" id="endereco-tab" data-bs-toggle="tab" data-bs-target="#endereco" type="button" role="tab">Endereço</button></li>
    <li class="nav-item"><button class="nav-link" id="dependentes-tab" data-bs-toggle="tab" data-bs-target="#dependentes" type="button" role="tab">Dependentes</button></li>
    <li class="nav-item"><button class="nav-link" id="telefone-tab" data-bs-toggle="tab" data-bs-target="#telefone" type="button" role="tab">Telefones</button></li>
    <li class="nav-item"><button class="nav-link" id="veiculo-tab" data-bs-toggle="tab" data-bs-target="#veiculo" type="button" role="tab">Veículo</button></li>
    <li class="nav-item"><button class="nav-link" id="chacara-tab" data-bs-toggle="tab" data-bs-target="#chacara" type="button" role="tab">Chácara</button></li>
  </ul>

  <div class="tab-content mt-3" id="myTabContent">
    <!-- Aba: Dados do Sócio (mantenha seu conteúdo atual para o diretor) -->
    <div class="tab-pane fade show active" id="socio" role="tabpanel" aria-labelledby="socio-tab">
      <?php /* ... campos existentes do diretor ... */ ?>
    </div>

    <!-- Aba: Endereço -->
    <div class="tab-pane fade" id="endereco" role="tabpanel" aria-labelledby="endereco-tab">
      <?php /* ... campos endereço do diretor ... */ ?>
    </div>

    <!-- Aba: Dependentes (Cards) -->
    <div class="tab-pane fade" id="dependentes" role="tabpanel" aria-labelledby="dependentes-tab">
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
                </div>
                <div class="flex-grow-1">
                  <h6 class="mb-1"><?= htmlspecialchars($dependente['nome']) ?></h6>
                  <div class="text-muted small">Nascimento: <?= !empty($dependente['data_nascimento']) ? date('d/m/Y', strtotime($dependente['data_nascimento'])) : '' ?></div>
                  <div class="text-muted small">CPF: <?= htmlspecialchars($dependente['documento']) ?></div>
                  <div class="text-muted small">Parentesco: <?= htmlspecialchars(par_nome($parentescos, $dependente['parentesco'] ?? null)) ?></div>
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

      <!-- Template de Card em edição -->
      <template id="tpl-dep-edit-card">
        <div class="col">
          <div class="card dep-card h-100">
            <div class="card-body d-flex gap-3 align-items-start">
              <div>
                <span class="text-secondary">Sem foto</span>
                <input type="file" name="dependentes[foto][]" class="form-control mt-2">
                <input type="hidden" name="dependentes[foto_atual][]" value="">
                <input type="hidden" name="dependentes[id][]" value="">
              </div>
              <div class="flex-grow-1">
                <div class="mb-2">
                  <label class="form-label mb-1">Nome</label>
                  <input type="text" name="dependentes[nome][]" class="form-control js-dep-nome" required>
                </div>
                <div class="mb-2">
                  <label class="form-label mb-1">Data de Nascimento</label>
                  <input type="date" name="dependentes[data_nascimento][]" class="form-control js-dep-data" required>
                </div>
                <div class="mb-2">
                  <label class="form-label mb-1">CPF</label>
                  <input type="text" name="dependentes[documento][]" class="form-control cpf js-dep-cpf" required
                         pattern="\d{3}\.\d{3}\.\d{3}-\d{2}" placeholder="000.000.000-00">
                  <div class="invalid-feedback">CPF inválido.</div>
                </div>
                <div class="mb-2">
                  <label class="form-label mb-1">Parentesco</label>
                  <select name="dependentes[parentesco][]" class="form-select js-dep-parentesco" required>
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

    <!-- Aba: Telefones -->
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

    <!-- Aba: Veículo -->
    <div class="tab-pane fade" id="veiculo" role="tabpanel" aria-labelledby="veiculo-tab">
      <?php /* ... seção veículo ... */ ?>
    </div>

    <!-- Aba: Chácara -->
    <div class="tab-pane fade" id="chacara" role="tabpanel" aria-labelledby="chacara-tab">
      <?php /* ... seção chácara ... */ ?>
    </div>
  </div>
</form>

<script>
// ===== Utilidades =====
const DEP_PARENTESCOS = (function(){
  const m = {};
  <?php foreach ($parentescos as $p): ?>
    m["<?= (int)$p['id'] ?>"] = "<?= htmlspecialchars($p['nome']) ?>";
  <?php endforeach; return m; ?>
})();
function formatarData(iso) { if (!iso) return ''; const [y,m,d]=iso.split('-'); return d?`${d}/${m}/${y}`:iso; }
function escapeHtml(s=''){return String(s).replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;').replaceAll("'",'&#039;');}
function validaCPF(cpf){const limpo=(cpf||'').replace(/\D/g,''); return limpo.length===11;}
function showToast(msg,t='info'){console.log(`[${t}] ${msg}`);}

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

function depEnterEditCard(btn){
  const col = btn.closest('.col'); const card = btn.closest('.dep-card'); if (!card||!col) return;
  const id = card.querySelector('input[name="dependentes[id][]"]')?.value || '';
  const fotoAtual = card.querySelector('input[name="dependentes[foto_atual][]"]')?.value || '';
  const nome = card.querySelector('h6')?.textContent?.trim() || '';
  const info = card.querySelectorAll('.text-muted.small');
  const nascTxt = (info[0]?.textContent || '').replace('Nascimento:','').trim();
  const documento = (info[1]?.textContent || '').replace('CPF:','').trim();
  const parNome = (info[2]?.textContent || '').replace('Parentesco:','').trim();
  const parentescoId = Object.keys(DEP_PARENTESCOS).find(k => DEP_PARENTESCOS[k]===parNome) || '';

  let dataISO=''; if (nascTxt.includes('/')){ const [d,m,y]=nascTxt.split('/').map(s=>s.trim()); if(d&&m&&y) dataISO=`${y}-${m.padStart(2,'0')}-${d.padStart(2,'0')}`; }

  const tpl = document.getElementById('tpl-dep-edit-card');
  const node = tpl.content.querySelector('.col').cloneNode(true);

  // Foto e hiddens
  const cardBody = node.querySelector('.card-body');
  const photoBlock = cardBody?.children?.[0];
  if (fotoAtual) {
    photoBlock.innerHTML = `
      <img src="../images/dependentes/${escapeHtml(fotoAtual)}" class="img-thumbnail dep-photo" alt="Foto">
      <input type="file" name="dependentes[foto][]" class="form-control mt-2">
      <input type="hidden" name="dependentes[foto_atual][]" value="${escapeHtml(fotoAtual)}">
      <input type="hidden" name="dependentes[id][]" value="${escapeHtml(id)}">
    `;
  } else {
    const h1 = document.createElement('input'); h1.type='hidden'; h1.name='dependentes[foto_atual][]'; h1.value='';
    const h2 = document.createElement('input'); h2.type='hidden'; h2.name='dependentes[id][]'; h2.value=id;
    photoBlock.appendChild(h1); photoBlock.appendChild(h2);
  }

  // Campos
  const nomeEl = node.querySelector('.js-dep-nome'); if (nomeEl) nomeEl.value = nome;
  const dt = node.querySelector('.js-dep-data'); if (dt) dt.value = dataISO || '';
  const cpf = node.querySelector('.js-dep-cpf'); if (cpf) cpf.value = documento || '';
  const sel = node.querySelector('.js-dep-parentesco'); if (sel && parentescoId) sel.value = String(parentescoId);

  col.replaceWith(node);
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
  const col = document.createElement('div'); col.className='col'; col.dataset.depId = data.id || '';
  const parNome = DEP_PARENTESCOS[String(data.parentesco||'')] || '';
  const fotoHTML = data.foto_url ? `<img src="../${escapeHtml(data.foto_url)}" class="img-thumbnail dep-photo" alt="Foto">` : `<span class="text-secondary">Sem foto</span>`;
  col.innerHTML = `
    <div class="card dep-card h-100">
      <div class="card-body d-flex gap-3 align-items-start">
        <div>
          ${fotoHTML}
          <input type="hidden" name="dependentes[foto_atual][]" value="${escapeHtml(data.foto || '')}">
          ${data.id ? `<input type="hidden" name="dependentes[id][]" value="${escapeHtml(String(data.id))}">` : ''}
        </div>
        <div class="flex-grow-1">
          <h6 class="mb-1">${escapeHtml(data.nome || '')}</h6>
          <div class="text-muted small">Nascimento: ${data.data_nascimento ? escapeHtml(formatarData(data.data_nascimento)) : ''}</div>
          <div class="text-muted small">CPF: ${escapeHtml(data.documento || '')}</div>
          <div class="text-muted small">Parentesco: ${escapeHtml(parNome)}</div>
          <div class="mt-2">${data.status_html || '<span class="badge bg-warning text-dark">Pendente</span>'}</div>
        </div>
        <div class="d-flex flex-column gap-2">
          <button type="button" class="btn btn-outline-primary btn-sm" title="Editar" onclick="depEnterEditCard(this)"><i class="bi bi-pencil"></i></button>
          <button type="button" class="btn btn-outline-danger btn-sm" title="Excluir" onclick="depConfirmDeleteCard(this)"><i class="bi bi-x-lg"></i></button>
        </div>
      </div>
    </div>`;
  return col;
}

function depCancelCard(btn){
  const col = btn.closest('.col'); const card = btn.closest('.dep-card'); if (!col||!card) return;
  const idHidden = card.querySelector('input[name="dependentes[id][]"]');
  const isNovo = !idHidden || !idHidden.value;
  if (isNovo) {
    col.remove();
    const addBtn = document.getElementById('btn-add-dependente'); if (addBtn) addBtn.disabled = false;
    return;
  }
  const id = idHidden.value || '';
  const fotoAtual = card.querySelector('input[name="dependentes[foto_atual][]"]')?.value || '';
  const nome = card.querySelector('input[name="dependentes[nome][]"]')?.value || '';
  const dataISO = card.querySelector('input[name="dependentes[data_nascimento][]"]')?.value || '';
  const documento = card.querySelector('input[name="dependentes[documento][]"]')?.value || '';
  const parentesco = card.querySelector('select[name="dependentes[parentesco][]"]')?.value || '';
  const foto_url = fotoAtual ? `../images/dependentes/${fotoAtual}` : '';

  const readCol = renderReadCard({
    id, foto: fotoAtual, foto_url,
    nome, data_nascimento: dataISO, documento, parentesco,
    status_html: '<span class="badge bg-warning text-dark">Pendente</span>'
  });
  col.replaceWith(readCol);
  const addBtn = document.getElementById('btn-add-dependente'); if (addBtn) addBtn.disabled = false;
}

function depSaveCard(btn){
  const col = btn.closest('.col'); const card = btn.closest('.dep-card'); if (!card||!col) return;
  const inputs = card.querySelectorAll('input, select');
  let valido = true;
  inputs.forEach(inp=>{
    if (inp.hasAttribute('required') && !String(inp.value||'').trim()) valido=false;
    if (inp.classList.contains('cpf') && !validaCPF(inp.value)) valido=false;
  });
  if (!valido) { showToast('Verifique os campos obrigatórios/CPF.','danger'); return; }

  const fd = new FormData();
  fd.append('socio_id', document.querySelector('input[name="id"]').value);
  inputs.forEach(inp=>{
    if (inp.type === 'file') { if (inp.files[0]) fd.append('dependentes[foto][]', inp.files[0]); }
    else if (inp.name) { fd.append(inp.name, inp.value); }
  });
  const csrf = document.querySelector('input[name="csrf_token"]')?.value||''; if (csrf) fd.append('csrf_token', csrf);

  btn.disabled = true;
  fetch('ajax_save_dependente.php', { method:'POST', body: fd })
   .then(r=>r.json()).then(data=>{
     if (!data || !data.success) throw new Error(data?.message || 'Falha ao salvar dependente.');
     showToast(data.message || 'Dependente salvo.','success');
     const readCol = renderReadCard({
       id: data.dependente_id, foto: data.foto || '', foto_url: data.foto_url || '',
       nome: data.nome || '', data_nascimento: data.data_nascimento || '',
       documento: data.documento || '', parentesco: data.parentesco || '',
       status_html: '<span class="badge bg-warning text-dark">Pendente</span>'
     });
     col.replaceWith(readCol);
     const addBtn = document.getElementById('btn-add-dependente'); if (addBtn) addBtn.disabled = false;
   }).catch(err=>{
     console.error('[dep] save error', err); showToast(err.message || 'Erro ao salvar dependente.','danger');
   }).finally(()=>{ btn.disabled = false; });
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

  fetch('ajax_delete_dependente.php', { method:'POST', body: fd })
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
  const tbody = document.getElementById('phones-tbody'); if (!tbody) return;

  tbody.addEventListener('click', function(e){
    const btnSave = e.target.closest('.btn-save-phone');
    const btnCancel = e.target.closest('.btn-cancel-phone');
    const btnDel = e.target.closest('.btn-del-phone');

    if (btnSave) { e.preventDefault(); savePhoneRow(btnSave.closest('tr')); }
    else if (btnCancel) { e.preventDefault(); cancelPhoneRow(btnCancel.closest('tr')); }
    else if (btnDel) { e.preventDefault(); deletePhoneRow(btnDel.closest('tr')); }
  });
}

document.addEventListener('DOMContentLoaded', bindPhonesOnce);
document.addEventListener('shown.bs.tab', function(ev){ if (ev.target?.id==='telefone-tab') bindPhonesOnce(); });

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

  fetch('salvar_telefone.php', { method:'POST', body: fd })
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

  fetch('excluir_telefone.php', { method:'POST', body: fd })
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
