<?php
// admin_reservas_lista_mes.php — Visão mensal reservas da chácara (1 reserva por dia)
require_once __DIR__ . '/../../includes/db.php';
$conn = db_connect();

// Proteção (opcional): somente diretores
if (session_status() === PHP_SESSION_NONE) session_start();
// if (($_SESSION['tipo_usuario'] ?? '') !== 'diretor') { http_response_code(403); exit('Acesso negado'); }

$meses = [1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro'];

$ano = isset($_GET['ano']) ? max(1970, (int)$_GET['ano']) : (int)date('Y');
$mes = isset($_GET['mes']) ? max(1, min(12, (int)$_GET['mes'])) : (int)date('m');
$status = isset($_GET['status']) && $_GET['status'] !== '' ? strtolower(trim($_GET['status'])) : '';

function diasNoMes($ano,$mes){ return (int)cal_days_in_month(CAL_GREGORIAN,$mes,$ano); }
function primeiroDiaSemana($ano,$mes){ return (int)date('w', strtotime(sprintf('%04d-%02d-01',$ano,$mes))); } // 0 Dom .. 6 Sáb

$cur = DateTime::createFromFormat('Y-m-d', sprintf('%04d-%02d-01',$ano,$mes));
$prev = (clone $cur)->modify('-1 month');
$next = (clone $cur)->modify('+1 month');

$anoPrev = (int)$prev->format('Y'); $mesPrev = (int)$prev->format('m');
$anoNext = (int)$next->format('Y'); $mesNext = (int)$next->format('m');

$inicio = sprintf('%04d-%02d-01', $ano, $mes);
$fim    = sprintf('%04d-%02d-%02d', $ano, $mes, diasNoMes($ano,$mes));
$params = [$inicio, $fim];
$types  = 'ss';

$sql = "SELECT r.id, r.data_reserva, r.status, r.tipo_locatario, r.nome_locatario, r.socio_id, r.observacoes, r.tipo_reserva, r.created_at
        FROM reservas_chacara r
        WHERE r.data_reserva BETWEEN ? AND ?";

if ($status !== '') {
  $sql .= " AND r.status = ?";
  $params[] = $status; $types .= 's';
}
$sql .= " ORDER BY r.data_reserva ASC";

$stmt = $conn->prepare($sql);
if (!$stmt) { die('Falha ao preparar consulta.'); }
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
$rows = $res->fetch_all(MYSQLI_ASSOC);

// Index por data_reserva
$agg = [];
foreach ($rows as $r) {
  $agg[$r['data_reserva']] = $r;
}

$mapStatus = [
  'pendente'  => ['label'=>'Pendente','cls'=>'bg-warning text-dark'],
  'aprovada'  => ['label'=>'Aprovada','cls'=>'bg-success'],
  'negada'    => ['label'=>'Negada','cls'=>'bg-danger'],
  'cancelada' => ['label'=>'Cancelada','cls'=>'bg-secondary'],
];

function nomeExibicao(array $r): string {
  $tipo = strtolower($r['tipo_locatario'] ?? '');
  $nome = trim($r['nome_locatario'] ?? '');
  if ($tipo === 'dependente') {
    $obs = (string)($r['observacoes'] ?? '');
    if (preg_match('/\(Reserva p\/ dependente:\s*(.*?)\)/i', $obs, $m)) {
      $dep = trim($m[1]);
      if ($dep !== '') return $dep;
    }
  }
  return $nome !== '' ? $nome : '—';
}
function tipoLabel(array $r): string {
  $t = strtolower($r['tipo_locatario'] ?? '');
  if ($t === 'socio') return 'Sócio';
  if ($t === 'dependente') return 'Dependente';
  if ($t === 'parente') return 'Parente';
  if ($t === 'externo') return 'Externo';
  return ucfirst($t);
}

$primeiro = primeiroDiaSemana($ano,$mes);
$totalDias = diasNoMes($ano,$mes);
$ym = sprintf('%04d-%02d',$ano,$mes);
$today = date('Y-m-d');
$hoje  = $today;
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <title>Reservas da Chácara - Visão Mensal</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    .cal-wrap { background:#fff; border:1px solid #dee2e6; border-radius:.5rem; }
    .cal-head { padding:.75rem; display:flex; align-items:center; justify-content:space-between; gap:.5rem; }
    .cal-title { font-weight:600; margin:0; }
    .cal-weekdays, .cal-grid { display:grid; grid-template-columns: repeat(7,1fr); }
    .cal-weekdays { padding:.5rem .75rem 0 .75rem; }
    .cal-weekdays div { text-align:center; font-weight:600; font-size:.9rem; }
    .cal-grid { grid-auto-rows: 120px; border-top:1px solid #dee2e6; border-left:1px solid #dee2e6; }
    .cal-cell { border-right:1px solid #dee2e6; border-bottom:1px solid #dee2e6; padding:.5rem; display:flex; flex-direction:column; min-width:0; position:relative; }
    .cal-daynum { font-weight:600; line-height:1; margin-bottom:.25rem; }
    .cal-body { overflow:hidden; display:flex; flex-direction:column; gap:.25rem; }
    .res-pill { display:flex; flex-direction:column; gap:2px; font-size:.85rem; }
    .res-pill .badge { align-self:flex-start; }
    .is-empty .cal-body { opacity:.6; }
    .today { outline: 2px solid #0d6efd; outline-offset: -2px; }
    .list-group.position-absolute { background: #fff; width: 100%; }
    @media (max-width: 576px) {
      .cal-grid { grid-auto-rows: 96px; }
      .cal-weekdays div { font-size:.8rem; }
      .res-pill { font-size:.8rem; }
    }
  </style>
</head>
<body class="bg-light">
<div class="container my-4">
  <div class="cal-wrap">
    <div class="cal-head">
      <div class="d-flex align-items-center gap-2">
        <a class="btn btn-outline-secondary btn-sm" href="index.php?route=locacoes/admin_reservas_lista_mes&ano=<?= $anoPrev ?>&mes=<?= $mesPrev ?>&status=<?= htmlspecialchars($status) ?>">
          <i class="bi bi-chevron-left"></i> Anterior
        </a>
        <a class="btn btn-outline-secondary btn-sm" href="index.php?route=locacoes/admin_reservas_lista_mes&ano=<?= date('Y') ?>&mes=<?= date('m') ?>&status=<?= htmlspecialchars($status) ?>">
          Hoje
        </a>
        <a class="btn btn-outline-secondary btn-sm" href="index.php?route=locacoes/admin_reservas_lista_mes&ano=<?= $anoNext ?>&mes=<?= $mesNext ?>&status=<?= htmlspecialchars($status) ?>">
          Próximo <i class="bi bi-chevron-right"></i>
        </a>
      </div>

      <h5 class="cal-title mb-0">
        <?= htmlspecialchars($meses[$mes] ?? $mes) ?> de <?= (int)$ano ?>
      </h5>

      <form method="get" class="cal-controls d-flex align-items-center gap-2">
        <input type="hidden" name="ano" value="<?= (int)$ano ?>">
        <input type="hidden" name="mes" value="<?= (int)$mes ?>">
        <a class="btn btn-outline-secondary" href="index.php?route=locacoes/admin_reservas">Voltar à lista</a>
      </form>
    </div>

    <div class="cal-weekdays">
      <div>Dom</div><div>Seg</div><div>Ter</div><div>Qua</div><div>Qui</div><div>Sex</div><div>Sáb</div>
    </div>

    <div class="cal-grid">
      <?php for ($i=0; $i<$primeiro; $i++): ?>
        <div class="cal-cell is-empty">
          <div class="cal-daynum">&nbsp;</div>
          <div class="cal-body"></div>
        </div>
      <?php endfor; ?>

      <?php for ($dia=1; $dia <= $totalDias; $dia++):
        $data = sprintf('%s-%02d', $ym, $dia);
        $isToday = ($data === $today);
        $r = $agg[$data] ?? null;
        $cls = 'cal-cell'.($isToday?' today':'');
      ?>
        <div class="<?= $cls ?>" data-date="<?= htmlspecialchars($data) ?>">
          <div class="cal-daynum"><?= $dia ?></div>
          <div class="cal-body">
            <?php if ($r):
              $st = strtolower($r['status'] ?? '');
              $meta = $mapStatus[$st] ?? ['label'=>ucfirst($st),'cls'=>'bg-secondary'];
              $nome = nomeExibicao($r);
              $tipo = tipoLabel($r);
            ?>
              <div class="res-pill">
                <span class="badge <?= $meta['cls'] ?>"><?= htmlspecialchars($meta['label']) ?></span>
                <div class="text-truncate" title="<?= htmlspecialchars($nome) ?>"><?= htmlspecialchars($nome) ?></div>
                <div class="text-muted small"><?= htmlspecialchars($tipo) ?></div>
                <div>
                  <button type="button" class="btn btn-link btn-sm p-0 js-open-reserva" data-id="<?= (int)$r['id'] ?>" data-date="<?= htmlspecialchars($data) ?>">detalhes</button>
                  <button type="button" class="btn btn-link btn-sm p-0 js-edit-reserva" data-id="<?= (int)$r['id'] ?>">editar</button>
                </div>
              </div>
            <?php else: ?>
              <?php if ($data >= $hoje): ?>
                <div class="d-grid gap-1">
                  <div class="text-muted small">Livre</div>
                  <button type="button" class="btn btn-sm btn-outline-primary js-new-reserva" data-date="<?= htmlspecialchars($data) ?>">Reservar</button>
                </div>
              <?php else: ?>
                <div class="text-muted small">Livre</div>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      <?php endfor; ?>

      <?php
      $celulasUsadas = $primeiro + $totalDias;
      $rest = (7 - ($celulasUsadas % 7)) % 7;
      for ($i=0; $i<$rest; $i++): ?>
        <div class="cal-cell is-empty">
          <div class="cal-daynum">&nbsp;</div>
          <div class="cal-body"></div>
        </div>
      <?php endfor; ?>
    </div>
  </div>
</div>

<!-- Toasts anchor -->
<div class="position-fixed" id="toasts-fixed-root" style="z-index:1080; inset:auto 0 0 auto;"></div>

<!-- Modal Edição/Criação -->
<div class="modal fade" id="reservaEditModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Reserva da Chácara</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <form id="reservaEditForm">
          <input type="hidden" name="id" id="res-id">
          <div class="row g-3">

            <div class="col-md-4">
              <label class="form-label">Data da reserva</label>
              <input type="date" class="form-control" name="data_reserva" id="res-data" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Status</label>
              <select class="form-select" name="status" id="res-status" required>
                <option value="pendente">Pendente</option>
                <option value="aprovada">Aprovada</option>
                <option value="negada">Negada</option>
                <option value="cancelada">Cancelada</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Tipo de reserva</label>
              <input type="text" class="form-control" name="tipo_reserva" id="res-tipo-reserva" placeholder="padrao">
            </div>

            <div class="col-md-4">
              <label class="form-label">Tipo de locatário</label>
              <select class="form-select" name="tipo_locatario" id="res-tipo" required>
                <option value="" selected>Escolha</option>
                <option value="socio">Sócio</option>
                <option value="dependente">Dependente</option>
                <option value="parente">Parente</option>
                <option value="externo">Externo</option>
              </select>
            </div>
            

            <div class="col-md-8 position-relative">
              <label class="form-label">Sócio (autocomplete)</label>
              <input type="hidden" name="socio_id" id="res-socio-id">
              <input type="text" class="form-control" id="res-socio-busca" placeholder="Nome/CPF/Matrícula">
              <div id="res-socio-lista" class="list-group position-absolute d-none" style="max-height:220px; overflow:auto;"></div>
              <div class="form-text">Opcional. Use para vincular a um sócio.</div>
            </div>
            <div class="col-md-8" id="divdep"></div>
            <div class="col-md-8">
              <label class="form-label">Nome locatário</label>
              <input type="text" class="form-control" name="nome_locatario" id="res-nome" required>
            </div>

            <div class="col-md-4">
              <label class="form-label">Contato</label>
              <input type="text" class="form-control" name="contato" id="res-contato">
            </div>

            <div class="col-md-4">
              <label class="form-label">Valor total</label>
              <input type="text" class="form-control" name="valor_total" id="res-total" inputmode="decimal">
            </div>
            <div class="col-md-4">
              <label class="form-label">Valor pago</label>
              <input type="text" class="form-control" name="valor_pago" id="res-pago" inputmode="decimal">
            </div>
            <div class="col-md-4">
              <label class="form-label">A pagar</label>
              <input type="text" class="form-control" name="valor_a_pagar" id="res-restante" inputmode="decimal">
            </div>

            <div class="col-md-4">
              <label class="form-label">Desconto</label>
              <input type="text" class="form-control" name="desconto" id="res-desconto" inputmode="decimal">
            </div>
            <div class="col-md-8">
              <label class="form-label">Motivo do desconto</label>
              <input type="text" class="form-control" name="motivo_desconto" id="res-motivo-desc">
            </div>

            <div class="col-12">
              <label class="form-label">Observações</label>
              <textarea class="form-control" name="observacoes" id="res-obs" rows="3"></textarea>
            </div>

            <div class="col-12 d-none" id="grp-cancelamento">
              <label class="form-label">Motivo do cancelamento</label>
              <textarea class="form-control" name="motivo_cancelamento" id="res-motivo-cancel" rows="2"></textarea>
            </div>

          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
        <button type="button" class="btn btn-primary" id="res-btn-salvar">Salvar</button>
      </div>
    </div>
  </div>
</div>

<script>
function escapeHtml(s=''){
  return String(s).replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;').replaceAll("'",'&#039;');
}

const CAL_STATUS_MAP = {
  pendente:  { label: 'Pendente',  cls: 'bg-warning text-dark' },
  aprovada:  { label: 'Aprovada',  cls: 'bg-success' },
  negada:    { label: 'Negada',    cls: 'bg-danger' },
  cancelada: { label: 'Cancelada', cls: 'bg-secondary' }
};

function findCellByDate(dateStr) {
  return document.querySelector(`.cal-grid .cal-cell[data-date="${CSS.escape(dateStr)}"]`);
}

function renderConteudoCelula(cellEl, dateStr, payload) {
  const body = cellEl?.querySelector('.cal-body'); if (!body) return;
  body.innerHTML = '';
  if (!payload || !payload.status) {
    // Livre; se data futura, mostra botão Reservar
    if (dateStr >= '<?= $hoje ?>') {
      body.innerHTML = `
        <div class="d-grid gap-1">
          <div class="text-muted small">Livre</div>
          <button type="button" class="btn btn-sm btn-outline-primary js-new-reserva" data-date="${escapeHtml(dateStr)}">Reservar</button>
        </div>`;
    } else {
      body.innerHTML = `<div class="text-muted small">Livre</div>`;
    }
    return;
  }
  const meta = CAL_STATUS_MAP[payload.status] || { label: payload.status, cls: 'bg-secondary' };
  const nome = payload.nome_exibicao || payload.nome_locatario || '';
  const tipo = (payload.tipo_locatario || '').replace(/^./, m => m.toUpperCase());

  body.innerHTML = `
    <div class="res-pill">
      <span class="badge ${meta.cls}">${meta.label}</span>
      <div class="text-truncate" title="${escapeHtml(nome)}">${escapeHtml(nome)}</div>
      <div class="text-muted small">${escapeHtml(tipo)}</div>
      <div>
        <button type="button" class="btn btn-link btn-sm p-0 js-open-reserva" data-date="${escapeHtml(dateStr)}">detalhes</button>
        ${payload.id ? `<button type="button" class="btn btn-link btn-sm p-0 js-edit-reserva" data-id="${escapeHtml(String(payload.id))}">editar</button>` : ''}
      </div>
    </div>`;
}

function atualizarCelulaCalendario(oldDate, newDate, payload) {
  if (oldDate && oldDate !== newDate) {
    const oldCell = findCellByDate(oldDate);
    if (oldCell) renderConteudoCelula(oldCell, oldDate, null);
  }
  if (newDate) {
    const newCell = findCellByDate(newDate);
    if (newCell) renderConteudoCelula(newCell, newDate, payload);
  }
}

let lastReservaToastEl = null;
function showReservaToastAt(d, anchorEl) {
  if (lastReservaToastEl) {
    try { bootstrap.Toast.getOrCreateInstance(lastReservaToastEl).hide(); } catch(e){}
    lastReservaToastEl.remove(); lastReservaToastEl = null;
  }
  const el = document.createElement('div');
  el.className = 'toast align-items-start show position-absolute';
  el.style.position = 'absolute';
  el.style.zIndex = 1080;
  el.role = 'alert';
  el.ariaLive = 'assertive';
  el.ariaAtomic = 'true';

  const linhas = [
    `<strong>Status:</strong> ${escapeHtml(d.status_label || d.status || '')}`,
    `<strong>Tipo:</strong> ${escapeHtml(d.tipo_label || d.tipo_locatario || '')}`,
    `<strong>Nome Locatário:</strong> ${escapeHtml(d.nome_locatario || '')}`,
    d.nome_socio ? `<strong>Nome do Sócio:</strong> ${escapeHtml(d.nome_socio)}` : '',
    d.contato ? `<strong>Contato:</strong> ${escapeHtml(d.contato)}` : '',
    `<strong>Tipo de reserva:</strong> ${escapeHtml(d.tipo_reserva || '')}`,
    `<strong>Data:</strong> ${escapeHtml(d.data_reserva || '')}`,
    (d.valor_total!==undefined) ? `<strong>Valores:</strong> Total ${escapeHtml(String(d.valor_total))} | Pago ${escapeHtml(String(d.valor_pago))} | Restante ${escapeHtml(String(d.valor_a_pagar))}` : '',
    d.observacoes ? `<strong>Obs:</strong> ${escapeHtml(d.observacoes)}` : '',
    (d.status === 'cancelada' && d.motivo_cancelamento) ? `<strong>Motivo cancelamento:</strong> ${escapeHtml(d.motivo_cancelamento)}` : ''
  ].filter(Boolean).join('<br>');

  el.innerHTML = `
    <div class="toast-header">
      <i class="bi bi-house-door me-2 text-primary"></i>
      <strong class="me-auto">Reserva da Chácara</strong>
      <small>${escapeHtml(d.criado_em || '')}</small>
      <button type="button" class="btn-close ms-2 mb-1" data-bs-dismiss="toast" aria-label="Fechar"></button>
    </div>
    <div class="toast-body">${linhas}
      
    </div>
  `;

  document.body.appendChild(el);
  const rect = anchorEl.getBoundingClientRect();
  const top = window.scrollY + rect.top + rect.height + 8;
  const left = window.scrollX + rect.left;
  el.style.top = `${top}px`;
  el.style.left = `${left}px`;

  const t = new bootstrap.Toast(el, { delay: 10000 });
  t.show();
  lastReservaToastEl = el;
  el.addEventListener('hidden.bs.toast', ()=> { if (lastReservaToastEl === el) lastReservaToastEl = null; el.remove(); });
}

// Abertura do toast de detalhes
document.addEventListener('click', function(e){
  const btn = e.target.closest('.js-open-reserva');
  if (!btn) return;
  e.preventDefault();

  const openModalEl = document.querySelector('.modal.show');
  if (openModalEl) {
    const inst = bootstrap.Modal.getInstance(openModalEl) || bootstrap.Modal.getOrCreateInstance(openModalEl);
    inst.hide();
  }

  const id = btn.dataset.id;
  const date = btn.dataset.date;
  const url = id
    ? `modules/locacoes/admin_reserva_detalhe.php?id=${encodeURIComponent(id)}`
    : `modules/locacoes/admin_reserva_detalhe.php?data=${encodeURIComponent(date)}`;

  fetch(url).then(r=>r.json()).then(json=>{
    if (!json || !json.ok) throw new Error(json?.message || 'Falha ao carregar detalhes.');
    showReservaToastAt(json.data, btn);
  }).catch(err=>{
    console.error(err);
    showToast('Não foi possível carregar detalhes da reserva.','danger');
  });
});

// Abrir modal para editar
function abrirModalEdicaoReserva(id){
  fetch(`modules/locacoes/admin_reserva_editar_dados.php?id=${encodeURIComponent(id)}`)
    .then(r=>r.json()).then(json=>{
      if (!json || !json.ok) throw new Error(json?.message || 'Falha ao carregar reserva.');
      preencherFormReserva(json.data);
      const m = bootstrap.Modal.getOrCreateInstance(document.getElementById('reservaEditModal'));
      m.show();
    }).catch(err=>{
      console.error(err);
      showToast('Não foi possível carregar reserva.','danger');
    });
}

document.addEventListener('click', function(e){
  const btn = e.target.closest('.js-edit-reserva');
  if (!btn) return;
  e.preventDefault();
  abrirModalEdicaoReserva(btn.dataset.id);
});

// Abrir modal para criar
document.addEventListener('click', function(e){
  const btn = e.target.closest('.js-new-reserva');
  if (!btn) return;
  e.preventDefault();
  prepararModalCriacaoReserva(btn.dataset.date);
});

function preencherFormReserva(d){
  const f = document.getElementById('reservaEditForm');
  f.reset();
  f.dataset.mode = 'update';

  f.querySelector('#res-id').value = d.id || '';
  const dataEl = f.querySelector('#res-data');
  dataEl.value = d.data_reserva || '';
  dataEl.dataset.originalDate = d.data_reserva || '';

  f.querySelector('#res-status').value = d.status || 'pendente';
  f.querySelector('#res-tipo-reserva').value = d.tipo_reserva || '';
  f.querySelector('#res-tipo').value = d.tipo_locatario || 'socio';
  f.querySelector('#res-nome').value = d.nome_locatario || '';
  f.querySelector('#res-contato').value = d.contato || '';
  f.querySelector('#res-total').value = d.valor_total || '';
  f.querySelector('#res-pago').value = d.valor_pago || '';
  f.querySelector('#res-restante').value = d.valor_a_pagar || '';
  f.querySelector('#res-desconto').value = d.desconto || '';
  f.querySelector('#res-motivo-desc').value = d.motivo_desconto || '';
  f.querySelector('#res-obs').value = d.observacoes || '';
  f.querySelector('#res-socio-id').value = d.socio_id || '';
  document.getElementById('res-socio-busca').value = d.nome_socio || '';

  document.getElementById('grp-cancelamento').classList.toggle('d-none', (d.status !== 'cancelada'));
  document.getElementById('res-motivo-cancel').value = d.motivo_cancelamento || '';
}

function prepararModalCriacaoReserva(date){
  const f = document.getElementById('reservaEditForm');
  f.reset();
  f.dataset.mode = 'create';
  f.querySelector('#res-id').value = '';

  const dataEl = f.querySelector('#res-data');
  dataEl.value = date;
  dataEl.dataset.originalDate = date;

  f.querySelector('#res-status').value = 'pendente';
  f.querySelector('#res-tipo-reserva').value = 'padrao';
  f.querySelector('#res-tipo').value = '';
  f.querySelector('#res-nome').value = '';
  f.querySelector('#res-contato').value = '';
  f.querySelector('#res-total').value = '';
  f.querySelector('#res-pago').value = '';
  f.querySelector('#res-restante').value = '';
  f.querySelector('#res-desconto').value = '';
  f.querySelector('#res-motivo-desc').value = '';
  f.querySelector('#res-obs').value = '';
  f.querySelector('#res-socio-id').value = '';
  document.getElementById('res-socio-busca').value = '';
  document.getElementById('grp-cancelamento').classList.add('d-none');
  document.getElementById('res-motivo-cancel').value = '';

  bootstrap.Modal.getOrCreateInstance(document.getElementById('reservaEditModal')).show();
}

document.getElementById('res-status').addEventListener('change', function(){
  document.getElementById('grp-cancelamento').classList.toggle('d-none', (this.value !== 'cancelada'));
});

// Submit (create/update) — handler único com trava
let resSalvarBusy = false;
document.getElementById('res-btn-salvar').addEventListener('click', function(){
  if (resSalvarBusy) return;
  resSalvarBusy = true;
  const btn = this; btn.disabled = true;

  const f = document.getElementById('reservaEditForm');
  const mode = f.dataset.mode || (f.querySelector('#res-id').value ? 'update' : 'create');
  const dataEl = f.querySelector('#res-data');
  const oldDate = dataEl.dataset.originalDate || '';
  const fd = new FormData(f);
  const newDate = fd.get('data_reserva') || '';

  const url = (mode === 'create')
    ? 'modules/locacoes/admin_reservas_criar.php'
    : 'modules/locacoes/admin_reservas_salvar.php';

  fetch(url, { method:'POST', body: fd })
    .then(r=>r.json()).then(json=>{
      if (!json || !json.ok) throw new Error(json?.message || 'Falha ao salvar.');
      showToast(json.message || (mode==='create'?'Reserva criada.':'Reserva salva.'), 'success');

      atualizarCelulaCalendario(oldDate, newDate, {
        id: json.id || f.querySelector('#res-id').value || null,
        status: (fd.get('status')||'').toLowerCase(),
        tipo_locatario: (fd.get('tipo_locatario')||'').toLowerCase(),
        nome_locatario: fd.get('nome_locatario') || ''
      });

      dataEl.dataset.originalDate = newDate;

      if (mode === 'create' && json.id) {
        f.querySelector('#res-id').value = json.id;
        f.dataset.mode = 'update';
      }

      bootstrap.Modal.getOrCreateInstance(document.getElementById('reservaEditModal')).hide();
    }).catch(err=>{
      console.error(err);
      showToast(err.message || 'Erro ao salvar.','danger');
    }).finally(()=>{
      resSalvarBusy = false; btn.disabled = false;
    });
});

// Autocomplete Sócio
(function(){
  const inp = document.getElementById('res-socio-busca');
  const box = document.getElementById('res-socio-lista');
  const hid = document.getElementById('res-socio-id');
  let tm = null;

  function clearList(){ box.innerHTML=''; box.classList.add('d-none'); }
  function showList(){ box.classList.remove('d-none'); }

  inp.addEventListener('input', function(){
    hid.value = '';
    if (tm) clearTimeout(tm);
    const q = this.value.trim();
    if (q.length < 2) { clearList(); return; }
    tm = setTimeout(()=>{
      fetch(`modules/locacoes/admin_socios_busca.php?q=${encodeURIComponent(q)}`)
        .then(r=>r.json()).then(json=>{
          if (!json || !json.ok || !json.items?.length) { clearList(); return; }
          box.innerHTML = json.items.map(it=>`
            <button type="button" class="list-group-item list-group-item-action" data-id="${it.id}" data-label="${escapeHtml(it.label)}">${escapeHtml(it.label)}</button>
          `).join('');
          showList();
        }).catch(()=> clearList());
    }, 250);
  });

  box.addEventListener('click', function(e){
    const btn = e.target.closest('button[data-id]');
    if (!btn) return;
    hid.value = btn.dataset.id;
    inp.value = btn.dataset.label;
    handleTipoChange();
    clearList();
  });

  document.addEventListener('click', function(e){
    if (!box.contains(e.target) && e.target !== inp) clearList();
  });
})();

// Utilitário simples de toast global (se já tiver um, use-o)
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
</script>



<script>

const tipoSel = document.getElementById('res-tipo');
const nomeInp = document.getElementById('res-nome');
const socioIdHid = document.getElementById('res-socio-id');
const socioBusca = document.getElementById('res-socio-busca');

const grpDep = document.createElement('div'); // container para dependentes
grpDep.className = 'col-md-12 d-none';
grpDep.innerHTML = `
  <label class="form-label">Dependente</label>
  <select class="form-select" id="res-dependente" name="dependente"></select>
  <div class="form-text">Escolha o dependente do sócio.</div>
`;
document.querySelector('#divdep').appendChild(grpDep);

tipoSel.addEventListener('change', handleTipoChange);
socioBusca.addEventListener('change', maybeReloadDependentes); // ao confirmar um sócio

function handleTipoChange() {
  const tipo = (tipoSel.value || '').toLowerCase();
  const hasSocio = !!(socioIdHid.value);
  // Reset dependente UI
  grpDep.classList.add('d-none');
  document.getElementById('res-dependente').innerHTML = '';

  if (tipo === 'socio') {
    // Nome = nome do sócio
    if (hasSocio) nomeInp.value = socioBusca.value.split(' — ')[0] || socioBusca.value || nomeInp.value;
    nomeInp.readOnly = true;
  } else if (tipo === 'dependente') {
    nomeInp.readOnly = true; // virá do select de dependentes
    if (hasSocio) {
      carregarDependentes(socioIdHid.value);
    } else {
      grpDep.classList.remove('d-none');
      document.getElementById('res-dependente').innerHTML = '<option value="">Selecione o sócio primeiro</option>';
    }
  } else if (tipo === 'parente') {
    // Requer socio_id, nome livre
    nomeInp.readOnly = false;
  } else { // externo
    // Sem socio_id obrigatório, nome livre
    nomeInp.readOnly = false;
  }
}

function maybeReloadDependentes() {
  if ((tipoSel.value || '').toLowerCase() === 'dependente' && socioIdHid.value) {
    carregarDependentes(socioIdHid.value);
  } else if ((tipoSel.value || '').toLowerCase() === 'socio' && socioIdHid.value) {
    nomeInp.value = socioBusca.value.split(' — ')[0] || socioBusca.value || nomeInp.value;
  }
}

function carregarDependentes(socioId) {
  fetch(`modules/locacoes/ajax_dependentes_por_socio.php?socio_id=${encodeURIComponent(socioId)}`)
    .then(r=>r.json()).then(json=>{
      //sel.onchange = null;
      const sel = document.getElementById('res-dependente');
      sel.innerHTML = '<option value="">Selecione...</option>';
      (json.data||[]).forEach(dep=>{
        const opt = document.createElement('option');
        opt.value = dep.id;
        opt.textContent = dep.nome + (dep.parentesco ? ` (${dep.parentesco})` : '');
        sel.appendChild(opt);
      });
      grpDep.classList.remove('d-none');
      sel.addEventListener('change', ()=>{
        const opt = sel.selectedOptions[0];
        const puro = (opt?.text || '').replace(/\s*\([^)]*\)\s*$/, '').trim();
        nomeInp.value = puro;
      });
    }).catch(()=> {
      grpDep.classList.remove('d-none');
      document.getElementById('res-dependente').innerHTML = '<option value="">Não foi possível carregar dependentes</option>';
    });
}


//SEGUNDA PARTE
function precoPorTipoEAno(tipo, ano) {
  const t = (tipo||'').toLowerCase();
  if (t === 'socio' || t === 'dependente') return (ano==2025?600:500);
  if (t === 'parente') return (ano==2025?2000:2500);
  return (ano==2025?54000:5000); // externo
}

const dataEl = document.getElementById('res-data');
const tipoEl = document.getElementById('res-tipo');
const totalEl = document.getElementById('res-total');
const pagoEl = document.getElementById('res-pago');
const restEl = document.getElementById('res-restante');
const descEl = document.getElementById('res-desconto');

function recalcPreco() {
  const d = dataEl.value;
  const ano = d && d.length>=4 ? parseInt(d.slice(0,4),10) : (new Date()).getFullYear();
  const tipo = tipoEl.value;
  const preco = precoPorTipoEAno(tipo, ano);
  if (!isFinite(preco)) return;
  // Preenche total se vazio ou se estiver em criação
  if ((document.getElementById('reservaEditForm').dataset.mode || 'create') === 'create' || !totalEl.value) {
    totalEl.value = String(preco).replace('.', ',');
  }
  recalcRestante();
}

function recalcRestante() {
  const toNum = s => parseFloat(String(s).replace('.','').replace(',','.')) || 0;
  const total = toNum(totalEl.value);
  const pago  = toNum(pagoEl.value);
  const desc  = toNum(descEl.value);
  const rest  = Math.max(0, total - pago - desc);
  restEl.value = rest.toFixed(2).replace('.', ',');
}

dataEl.addEventListener('change', recalcPreco);
tipoEl.addEventListener('change', recalcPreco);
totalEl.addEventListener('input', recalcRestante);
pagoEl.addEventListener('input', recalcRestante);
descEl.addEventListener('input', recalcRestante);



</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
