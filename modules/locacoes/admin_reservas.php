<?php

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Proteção: somente diretores
if (($_SESSION['tipo_usuario'] ?? '') !== 'diretor') {
  http_response_code(403);
  exit('Acesso negado');
}

$conn = db_connect();
$csrf_token = csrf_token_generate();

// Filtros iniciais (apenas título; a listagem vem por AJAX)
$ano = isset($_GET['ano']) && $_GET['ano']!=='' ? intval($_GET['ano']) : null;
$mes = isset($_GET['mes']) && $_GET['mes']!=='' ? intval($_GET['mes']) : null;
$status = isset($_GET['status']) ? trim($_GET['status']) : '';
$tipo   = isset($_GET['tipo'])   ? trim($_GET['tipo'])   : '';
$q      = isset($_GET['q'])      ? trim($_GET['q'])      : '';

$meses = [1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro'];

$tituloMes = $mes ? ($meses[$mes] ?? $mes) : 'Todos';
$tituloAno = $ano ? $ano : 'Todos';

echo '<!-- DEBUG: Dropdown existe? -->';
?>
<script>
    console.log('DEBUG: Bootstrap disponível?', typeof bootstrap !== 'undefined');
    console.log('DEBUG: Dropdown toggle encontrado?', document.querySelector('.dropdown-toggle'));
</script>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<style>
    .status-badge { font-weight: 600; }
    .status-pendente  { background:#fff3cd; color:#856404; }
    .status-aprovada  { background:#d4edda; color:#155724; }
    .status-negada    { background:#e2e3e5; color:#383d41; }
    .status-cancelada { background:#f8d7da; color:#721c24; }
    .table-fixed { table-layout: fixed; }
    .w-110 { width:110px; }
    .col-nome { max-width: 260px; }
    .tip { position: absolute; background: #000; color: #fff; padding: 6px 8px;
           border-radius: 4px; font-size: 12px; white-space: nowrap; z-index: 1000; opacity: .9; }
    .table td, .table th { word-wrap: break-word; white-space: normal; font-size: .92rem; }
    .actions { display: grid; grid-auto-rows: minmax(32px, auto); gap: .35rem; justify-content: end; }
    @media (min-width: 992px) { .actions { grid-auto-flow: column; grid-auto-columns: 1fr; } }
    #export-wrap { position: relative; display: inline-block; }
    #export-overlay { position: absolute; inset: 0; cursor: not-allowed; }
  </style>

<div class="container py-4">
  <h3 class="mb-3">Administração de Reservas da Chácara</h3>

  <form class="row g-2 align-items-end mb-3" id="filtros" onsubmit="return false;">
    
    <div class="col-auto">
      <label class="form-label">Ano</label>
      <?php $anoAtual = (int)date('Y'); ?>
      <select name="ano" class="form-select">
        <option value="">Todos</option>
        <?php for($a=$anoAtual-3;$a<=$anoAtual+3;$a++): ?>
          <option value="<?= $a ?>" <?= ($ano && $a===$ano)?'selected':'' ?>><?= $a ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="col-auto">
      <label class="form-label">Mês</label>
      <select name="mes" class="form-select">
        <option value="">Todos</option>
        <?php for($m=1;$m<=12;$m++): ?>
          <option value="<?= $m ?>" <?= ($mes && $m===$mes)?'selected':'' ?>><?= $meses[$m] ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="col-auto">
      <label class="form-label">Status</label>
      <select name="status" class="form-select">
        <option value="">Todos</option>
        <option value="pendente"  <?= $status==='pendente'?'selected':'' ?>>Pendente</option>
        <option value="aprovada"  <?= $status==='aprovada'?'selected':'' ?>>Aprovada</option>
        <option value="negada"    <?= $status==='negada'?'selected':'' ?>>Negada</option>
        <option value="cancelada" <?= $status==='cancelada'?'selected':'' ?>>Cancelada</option>
      </select>
    </div>
    <div class="col-auto">
      <label class="form-label">Tipo</label>
      <select name="tipo" class="form-select">
        <option value="">Todos</option>
        <option value="socio"   <?= $tipo==='socio'?'selected':'' ?>>Sócio</option>
        <option value="externo" <?= $tipo==='externo'?'selected':'' ?>>Externo</option>
      </select>
    </div>
    <div class="col-auto">
      <label class="form-label">Busca</label>
      <input type="text" name="q" class="form-control" value="<?= htmlspecialchars($q) ?>" placeholder="Nome, matrícula...">
    </div>
    <div class="col-auto d-flex align-items-end">
      <div>
        <button type="button" class="btn btn-outline-secondary me-2" id="btn-limpar">Limpar</button>
        <span id="export-wrap">
          <a class="btn btn-outline-primary disabled" id="btn-exportar" href="#" tabindex="-1" aria-disabled="true">Exportar CSV</a>
          <span id="export-overlay" class="d-none"></span>
        </span>
      <a class="btn btn-outline-secondary" id="btn-visao-mensal" href="index.php?route=locacoes/admin_reservas_lista_mes&?ano=<?= (int)date('Y') ?>&mes=<?= (int)date('m') ?>" title="Visão mensal"><i class="bi bi-calendar3"></i></a>
    </div>
    </div>
  </form>

  <input type="hidden" id="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

  <div class="table-responsive">
    <table class="table table-striped align-middle table-fixed">
      <thead class="table-light">
        <tr>
          <th class="w-110">Data</th>
          <th>Status</th>
          <th>Tipo</th>
          <th>Nome</th>
          <th>Sócio</th>
          <th>Criado em</th>
          <th class="text-end">Ações</th>
        </tr>
      </thead>
      <tbody>
        <tr><td colspan="7" class="text-center text-muted">Carregando...</td></tr>
      </tbody>
    </table>
  </div>
</div>


<script>
const filtros = document.getElementById('filtros');
const tbody = document.querySelector('table tbody');
const csrf = document.getElementById('csrf_token').value;

const fMes = filtros.querySelector('select[name="mes"]');
const fAno = filtros.querySelector('select[name="ano"]');
const fStatus = filtros.querySelector('select[name="status"]');
const fTipo = filtros.querySelector('select[name="tipo"]');
const fQ = filtros.querySelector('input[name="q"]');
const btnLimpar = document.getElementById('btn-limpar');
const btnExportar = document.getElementById('btn-exportar');
//const exportHint = document.getElementById('export-hint');
const exportWrap = document.getElementById('export-wrap');
const exportOverlay = document.getElementById('export-overlay');

// Tooltip leve
let tipEl = null;
function showTipNear(el, text) {
  hideTip();
  tipEl = document.createElement('div');
  tipEl.className = 'tip';
  tipEl.textContent = text;
  document.body.appendChild(tipEl);
  const rect = el.getBoundingClientRect();
  const top = rect.top + window.scrollY - tipEl.offsetHeight - 8;
  const left = rect.left + window.scrollX + (rect.width - tipEl.offsetWidth)/2;
  tipEl.style.top = top + 'px';
  tipEl.style.left = left + 'px';
}
function hideTip() { if (tipEl) { tipEl.remove(); tipEl = null; } }

function updateExportLink(){
  const hasMesAno = (fMes.value !== '' && fAno.value !== '');
  btnExportar.classList.toggle('disabled', !hasMesAno);
  btnExportar.setAttribute('aria-disabled', String(!hasMesAno));
  btnExportar.tabIndex = hasMesAno ? 0 : -1;
  if (hasMesAno) {
    const url = new URL('/gestao_socios/modules/locacoes/admin_reservas_export_csv.php', window.location.origin);
    url.searchParams.set('ano', fAno.value);
    url.searchParams.set('mes', fMes.value);
    btnExportar.href = url.toString();
    exportOverlay.classList.add('d-none'); // libera clique
    //exportHint.classList.add('d-none');
  } else {
    btnExportar.href = '#';
    exportOverlay.classList.remove('d-none'); // captura eventos
    //exportHint.classList.remove('d-none');
  }
}

exportWrap.addEventListener('mouseenter', () => {
  const hasMesAno = (fMes.value !== '' && fAno.value !== '');
  if (!hasMesAno) showTipNear(exportWrap, 'Selecione Mês e Ano para exportar');
});
exportWrap.addEventListener('mouseleave', hideTip);
exportOverlay.addEventListener('click', (e) => {
  e.preventDefault();
  hideTip();
  alert('Para exportar, selecione Mês e Ano.');
});

function renderRows(lista){
  const map = {
    'pendente':  { label:'Pendente',  cls:'status-pendente' },
    'aprovada':  { label:'Aprovada',  cls:'status-aprovada' },
    'negada':    { label:'Negada',    cls:'status-negada' },
    'cancelada': { label:'Cancelada', cls:'status-cancelada' }
  };
  tbody.innerHTML = '';
  if (!lista || lista.length === 0) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Sem reservas</td></tr>';
    return;
  }
  const rows = lista.map(r => {
    const info = map[r.status] || { label: (r.status||'Pendente'), cls: 'status-pendente' };
    const tipoLabel = (r.tipo_locatario === 'socio') ? 'Sócio' : 'Externo';
    const socioInfo = r.socio_id ? ('#'+r.socio_id+' '+(r.socio_nome||'')) : '-';
    const dt = new Date(r.data_reserva.replace(/-/g,'/'));
    const dataDisp = String(dt.getDate()).padStart(2,'0') + '/' + String(dt.getMonth()+1).padStart(2,'0') + '/' + dt.getFullYear();
    const dir = (r.diretor_username || '').replace(/</g,'&lt;');
    const motivo = (r.motivo_cancelamento || '').replace(/</g,'&lt;');

    let sub = '';
    if (r.status === 'aprovada') {
      if (dir) sub = `<div class="small text-muted mt-1">por ${dir}</div>`;
    } else if (r.status === 'negada' || r.status === 'cancelada') {
      if (dir || motivo) {
        const motTxt = motivo ? ` — Motivo: ${motivo}` : '';
        sub = `<div class="small text-muted mt-1">por ${dir}${motTxt}</div>`;
      }
    }

    let actions = '';
    if (r.status === 'pendente') {
      actions += `<button class="btn btn-success btn-sm" onclick="alterarStatus(${r.id},'aprovada')">Aprovar</button>`;
      actions += `<button class="btn btn-secondary btn-sm" onclick="alterarStatus(${r.id},'negada')">Negar</button>`;
      actions += `<button class="btn btn-danger btn-sm" onclick="alterarStatus(${r.id},'cancelada')">Cancelar</button>`;
    } else if (r.status === 'aprovada') {
      actions += `<button class="btn btn-danger btn-sm" onclick="alterarStatus(${r.id},'cancelada')">Cancelar</button>`;
    } else if (r.status === 'negada') {
      actions += `<button class="btn btn-success btn-sm" onclick="alterarStatus(${r.id},'aprovada')">Aprovar</button>`;
      actions += `<button class="btn btn-danger btn-sm" onclick="alterarStatus(${r.id},'cancelada')">Cancelar</button>`;
    } else if (r.status === 'cancelada') {
      actions += `<span>(reserva cancelada<br>não altera)</span>`;
    }

    return `
      <tr data-id="${r.id}">
        <td>${dataDisp}</td>
        <td>
          <span class="badge status-badge ${info.cls}">${info.label}</span>
          ${sub}
        </td>
        <td>${tipoLabel}</td>
        <td class="col-nome text-truncate" title="${(r.nome_locatario||'').replace(/"/g,'&quot;')}">${(r.nome_locatario||'').replace(/</g,'&lt;')}</td>
        <td class="col-nome text-truncate">${(socioInfo||'').replace(/</g,'&lt;')}</td>
        <td>${(r.criado_em||r.created_at||'').replace(/</g,'&lt;')}</td>
        <td class="text-end"><div class="actions">${actions}</div></td>
      </tr>
    `;
  }).join('');
  tbody.innerHTML = rows;
}

let debounceTimer = null;
function fetchList(){
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(async () => {
    const url = new URL('/gestao_socios/modules/locacoes/admin_reservas_listar.php', window.location.origin);
    if (fAno.value) url.searchParams.set('ano', fAno.value);
    if (fMes.value) url.searchParams.set('mes', fMes.value);
    if (fStatus.value) url.searchParams.set('status', fStatus.value);
    if (fTipo.value) url.searchParams.set('tipo', fTipo.value);
    if (fQ.value.trim() !== '') url.searchParams.set('q', fQ.value.trim());
    updateExportLink();
    const r = await fetch(url, { credentials: 'same-origin' });
    const j = await r.json();
    if (j.ok) renderRows(j.data);
    else alert(j.msg || 'Erro ao carregar');
  }, 250);
}

// Eventos
[fMes, fAno, fStatus, fTipo].forEach(el => el.addEventListener('change', fetchList));
fQ.addEventListener('input', () => {
  if (fQ.value.trim() !== '') { fMes.value = ''; fAno.value = ''; }
  fetchList();
});
btnLimpar.addEventListener('click', () => {
  fMes.value = ''; fAno.value = ''; fStatus.value = ''; fTipo.value = ''; fQ.value = '';
  fetchList();
});

// Inicializa
updateExportLink();
fetchList();

async function alterarStatus(id, novoStatus){
  let motivo = '';
  if (novoStatus === 'negada' || novoStatus === 'cancelada') {
    motivo = prompt('Informe o motivo ('+novoStatus+'):');
    if (motivo === null) return;
    motivo = motivo.trim();
    if (motivo.length < 3) { alert('Motivo muito curto.'); return; }
  }
  if (!confirm('Confirmar alteração para "'+novoStatus+'"?')) return;

  const form = new FormData();
  form.append('id', id);
  form.append('status', novoStatus);
  form.append('csrf_token', csrf);
  if (motivo) form.append('motivo', motivo);

  const r = await fetch('/gestao_socios/modules/locacoes/alterar_status.php', {
    method:'POST',
    body: form,
    credentials: 'same-origin'
  });
  const j = await r.json();
  alert(j.message || j.msg || (j.success?'OK':'Erro'));
  if (j.success) fetchList();
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- ✅ SEU script de re-inicialização (agora vai funcionar) -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    var dropdowns = document.querySelectorAll('.dropdown-toggle');
    dropdowns.forEach(function(toggle) {
        var dropdown = new bootstrap.Dropdown(toggle);
    });
});
</script>
