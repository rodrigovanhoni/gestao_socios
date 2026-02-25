<?php
// modules/ veiculo/admin_veiculo_lista_mes.php
require_once __DIR__ . '/../../includes/db.php';
if (session_status()===PHP_SESSION_NONE) session_start();
// if (($_SESSION['tipo_usuario'] ?? '') !== 'diretor') { http_response_code(403); exit('Acesso negado'); }

$conn = db_connect();

$meses = [1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro'];
$ano = isset($_GET['ano']) ? max(1970,(int)$_GET['ano']) : (int)date('Y');
$mes = isset($_GET['mes']) ? max(1,min(12,(int)$_GET['mes'])) : (int)date('m');

function diasNoMes($ano,$mes){ return (int)cal_days_in_month(CAL_GREGORIAN,$mes,$ano); }
function primeiroDiaSemana($ano,$mes){ return (int)date('w', strtotime(sprintf('%04d-%02d-01',$ano,$mes))); } // 0=Dom .. 6=Sáb

// Agregado de passageiros e saída prevista (pendente+aprovada)
$stmt = $conn->prepare("
  SELECT av.data_viagem,
         IFNULL(SUM(1 + av.numero_acompanhantes),0) AS total_pessoas,
         DATE_FORMAT(SUBTIME(MIN(av.hora_consulta), '02:00:00'), '%H:%i') AS saida_prevista
  FROM agenda_veiculo av
  WHERE YEAR(av.data_viagem)=? AND MONTH(av.data_viagem)=?
    AND av.status IN ('pendente','aprovada')
  GROUP BY av.data_viagem
  ORDER BY av.data_viagem ASC
");
$stmt->bind_param('ii',$ano,$mes);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$agg = [];
foreach($rows as $r){ $agg[$r['data_viagem']] = $r; }

// Feriados no mês
$fer = [];
$stmtF = $conn->prepare("SELECT data, descricao FROM feriados WHERE YEAR(data)=? AND MONTH(data)=?");
$stmtF->bind_param('ii',$ano,$mes);
$stmtF->execute();
$resF = $stmtF->get_result();
while($f = $resF->fetch_assoc()){ $fer[$f['data']] = $f['descricao']; }

// Bloqueios no mês
$bloq = [];
$stmtB = $conn->prepare("SELECT data, motivo FROM veiculo_bloqueios WHERE YEAR(data)=? AND MONTH(data)=?");
$stmtB->bind_param('ii',$ano,$mes);
$stmtB->execute();
$resB = $stmtB->get_result();
while($b = $resB->fetch_assoc()){ $bloq[$b['data']] = $b['motivo']; }

// Navegação
$cur = DateTime::createFromFormat('Y-m-d', sprintf('%04d-%02d-01',$ano,$mes));
$prev = (clone $cur)->modify('-1 month'); $next = (clone $cur)->modify('+1 month');
$anoPrev = (int)$prev->format('Y'); $mesPrev = (int)$prev->format('m');
$anoNext = (int)$next->format('Y'); $mesNext = (int)$next->format('m');

$primeiro = primeiroDiaSemana($ano,$mes);
$totalDias = diasNoMes($ano,$mes);
$ym = sprintf('%04d-%02d',$ano,$mes);
$today = date('Y-m-d');
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <title>Agenda do Veículo - Mês</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
    .badge-small { font-size:.7rem; }
    .today { outline: 2px solid #0d6efd; outline-offset: -2px; }
    @media (max-width: 576px) { .cal-grid { grid-auto-rows: 96px; } .cal-weekdays div { font-size:.8rem; } }
  </style>
</head>
<body class="bg-light">
<div class="container my-4">
  <div class="cal-wrap">
    <div class="cal-head">
      <div class="d-flex align-items-center gap-2">
        <a class="btn btn-outline-secondary btn-sm" href="index.php?route=veiculo/admin_veiculo_lista_mes&ano=<?= $anoPrev ?>&mes=<?= $mesPrev ?>">
          <i class="bi bi-chevron-left"></i> Anterior
        </a>
        <a class="btn btn-outline-secondary btn-sm" href="index.php?route=veiculo/admin_veiculo_lista_mes&ano=<?= date('Y') ?>&mes=<?= date('m') ?>">
          Hoje
        </a>
        <a class="btn btn-outline-secondary btn-sm" href="index.php?route=veiculo/admin_veiculo_lista_mes&ano=<?= $anoNext ?>&mes=<?= $mesNext ?>">
          Próximo <i class="bi bi-chevron-right"></i>
        </a>
      </div>
      <h5 class="cal-title mb-0">
        <?= htmlspecialchars($meses[$mes] ?? $mes) ?> de <?= (int)$ano ?>
      </h5>
      <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="index.php?route=veiculo/admin_veiculo">Voltar à lista</a>
      </div>
      <div></div>
    </div>

    <div class="cal-weekdays">
      <div>Dom</div><div>Seg</div><div>Ter</div><div>Qua</div><div>Qui</div><div>Sex</div><div>Sáb</div>
    </div>

    <div class="cal-grid">
      <?php for ($i=0; $i<$primeiro; $i++): ?>
        <div class="cal-cell">
          <div class="cal-daynum">&nbsp;</div>
          <div class="cal-body"></div>
        </div>
      <?php endfor; ?>

      <?php for ($dia=1; $dia <= $totalDias; $dia++):
        $data = sprintf('%s-%02d', $ym, $dia);
        $isToday = ($data === $today);
        $dow = (int)date('w', strtotime($data)); // 0=Dom .. 6=Sáb
        $cap = $agg[$data]['total_pessoas'] ?? 0;
        $saida = $agg[$data]['saida_prevista'] ?? '';
        $isFeriado = isset($fer[$data]);
        $isBloq = isset($bloq[$data]);
        $podeReservar = ($dow!==0 && $dow!==6) && !$isFeriado && !$isBloq && ($cap < 6) && ($data >= $today);
      ?>
        <div class="cal-cell<?= $isToday?' today':'' ?>" data-date="<?= htmlspecialchars($data) ?>">
          <div class="cal-daynum d-flex align-items-center justify-content-between">
            <span><?= $dia ?></span>
            <span class="d-flex gap-1">
              <?php if ($dow===0 || $dow===6): ?>
                <span class="badge text-bg-secondary badge-small">Fim de semana</span>
              <?php endif; ?>
              <?php if ($isFeriado): ?>
                <span class="badge text-bg-warning badge-small" title="<?= htmlspecialchars($fer[$data]) ?>">Feriado</span>
              <?php endif; ?>
              <?php if ($isBloq): ?>
                <span class="badge text-bg-danger badge-small" title="<?= htmlspecialchars($bloq[$data]) ?>">Bloqueado</span>
              <?php endif; ?>
            </span>
          </div>
          <div class="cal-body">
            <div class="small">Total: <?= (int)$cap ?>/6</div>
            <?php if ($saida): ?>
              <div class="text-muted small">Saída: <?= htmlspecialchars($saida) ?></div>
            <?php endif; ?>
            <div class="mt-1 d-flex flex-wrap gap-2">
              <?php if ((int)$cap > 0): ?>
                <a class="btn btn-link btn-sm p-0" href="index.php?route=veiculo/admin_veiculo_lista_dia&data=<?= htmlspecialchars($data) ?>">Ver dia</a>
              <?php endif; ?>
              <?php if ($podeReservar): ?>
                <button type="button" class="btn btn-sm btn-outline-primary js-new-veiculo" data-date="<?= htmlspecialchars($data) ?>" data-usados="<?= (int)$cap ?>">Reservar</button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endfor; ?>

      <?php
      $used = $primeiro + $totalDias;
      $tail = (7 - ($used % 7)) % 7;
      for ($i=0; $i<$tail; $i++): ?>
        <div class="cal-cell">
          <div class="cal-daynum">&nbsp;</div>
          <div class="cal-body"></div>
        </div>
      <?php endfor; ?>
    </div>
  </div>
</div>

<!-- Modal Reservar Veículo -->
<div class="modal fade" id="veicModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Reservar Veículo</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <form id="veicForm">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Data da viagem</label>
              <input type="date" class="form-control" name="data_viagem" id="veic-data" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Hora da consulta</label>
              <input type="time" class="form-control" name="hora_consulta" id="veic-hora" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Status</label>
              <select class="form-select" name="status" id="veic-status" required>
                <option value="pendente">Pendente</option>
                <option value="aprovada">Aprovada</option>
                <option value="negada">Negada</option>
                <option value="cancelada">Cancelada</option>
              </select>
            </div>

            <div class="col-md-6 position-relative">
              <label class="form-label">Sócio</label>
              <input type="hidden" name="socio_id" id="veic-socio-id">
              <input type="text" class="form-control" id="veic-socio-busca" placeholder="Nome/CPF/Matrícula" autocomplete="off">
              <div id="veic-socio-lista" class="list-group position-absolute d-none" style="z-index:1080; max-height:220px; overflow:auto; width:100%"></div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Tipo de passageiro</label>
              <select class="form-select" name="passageiro_tipo" id="veic-tipo" required>
                <option value="">Escolha</option>
                <option value="socio">Sócio</option>
                <option value="dependente">Dependente</option>
              </select>
            </div>

            <div class="col-md-12 d-none" id="grp-dependente">
              <label class="form-label">Dependente</label>
              <select class="form-select" name="dependente_id" id="veic-dependente"></select>
            </div>

            <div class="col-md-6">
              <label class="form-label">Destino</label>
              <input type="text" class="form-control" name="destino" id="veic-destino" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Telefone contato</label>
              <input type="text" class="form-control" name="telefone_contato" id="veic-tel">
            </div>
            <div class="col-md-3">
              <label class="form-label">Acompanhantes</label>
              <input type="number" class="form-control" name="numero_acompanhantes" id="veic-acomp" min="0" value="0">
              <div class="form-text">Vagas totais do dia: 6 (conta o passageiro principal).</div>
            </div>

            <div class="col-md-6">
              <label class="form-label">Motivo da viagem</label>
              <input type="text" class="form-control" name="motivo_viagem" id="veic-motivo">
            </div>
            <div class="col-12">
              <label class="form-label">Observações</label>
              <textarea class="form-control" name="observacoes" id="veic-obs" rows="2"></textarea>
            </div>

          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
        <button type="button" class="btn btn-primary" id="veic-btn-salvar">Salvar</button>
      </div>
    </div>
  </div>
</div>

<script>
function showToast(msg,type='info'){ console.log('['+type+'] '+msg); }

// Abrir modal em “Reservar”
document.addEventListener('click', function(e){
  const btn = e.target.closest('.js-new-veiculo');
  if (!btn) return;
  e.preventDefault();
  prepararModalCriacaoVeiculo(btn.dataset.date, btn.dataset.usados || 0);
});

function prepararModalCriacaoVeiculo(date, usados){
  const f = document.getElementById('veicForm');
  f.reset();
  f.dataset.mode='create';
  document.getElementById('veic-data').value = date;
  document.getElementById('veic-status').value = 'pendente';
  document.getElementById('veic-tipo').value = '';
  document.getElementById('veic-socio-id').value = '';
  document.getElementById('veic-socio-busca').value = '';
  document.getElementById('veic-destino').value = '';
  document.getElementById('veic-tel').value = '';
  document.getElementById('veic-motivo').value = '';
  document.getElementById('veic-obs').value = '';
  const grp = document.getElementById('grp-dependente');
  const sel = document.getElementById('veic-dependente');
  grp.classList.add('d-none'); sel.innerHTML = '';

  const capUsados = parseInt(usados,10) || 0;
  const maxA = Math.max(0, 6 - capUsados - 1);
  const acompEl = document.getElementById('veic-acomp');
  acompEl.min = 0; acompEl.max = maxA; acompEl.value = 0;

  bootstrap.Modal.getOrCreateInstance(document.getElementById('veicModal')).show();
}

// Tipo → carregar dependentes
document.getElementById('veic-tipo').addEventListener('change', function(){
  const tipo = this.value;
  const socioId = document.getElementById('veic-socio-id').value;
  const grp = document.getElementById('grp-dependente');
  const sel = document.getElementById('veic-dependente');

  if (tipo==='dependente') {
    grp.classList.remove('d-none');
    if (!socioId) {
      sel.innerHTML = '<option value="">Selecione o sócio primeiro</option>';
      return;
    }
    fetch(`modules/veiculo/listar_dependentes_por_socio.php?socio_id=${encodeURIComponent(socioId)}`)
      .then(r=>r.json()).then(json=>{
        sel.innerHTML = '<option value="">Selecione...</option>';
        (json.data||[]).forEach(d=>{
          const o=document.createElement('option'); o.value=d.id; o.textContent = d.nome + (d.parentesco?` (${d.parentesco})`: '');
          sel.appendChild(o);
        });
      }).catch(()=> sel.innerHTML = '<option value="">Erro ao carregar</option>');
  } else {
    grp.classList.add('d-none'); sel.innerHTML = '';
  }
});

// Autocomplete sócio (leve)
(function(){
  const inp = document.getElementById('veic-socio-busca');
  const box = document.getElementById('veic-socio-lista');
  const hid = document.getElementById('veic-socio-id');
  let tm=null;

  function clearList(){ box.innerHTML=''; box.classList.add('d-none'); }
  function showList(){ box.classList.remove('d-none'); }

  inp.addEventListener('input', function(){
    hid.value='';
    if (tm) clearTimeout(tm);
    const q = this.value.trim();
    if (q.length<2) { clearList(); return; }
    tm=setTimeout(()=>{
      // Reutilize seu endpoint de busca de sócios (ajuste a rota conforme seu projeto)
      fetch(`modules/veiculo/admin_socios_busca.php?q=${encodeURIComponent(q)}`)
        .then(r=>r.json()).then(json=>{
          if (!json || !json.ok || !json.items?.length) { clearList(); return; }
          box.innerHTML = json.items.map(it=>`
            <button type="button" class="list-group-item list-group-item-action" data-id="${it.id}" data-label="${(it.nome||'')+' — '+(it.cpf||'')+' — '+(it.matricula||'')}">${(it.nome||'')} — ${(it.cpf||'')} — ${(it.matricula||'')}</button>
          `).join('');
          showList();
        }).catch(()=> clearList());
    },250);
  });

  box.addEventListener('click', function(e){
    const btn = e.target.closest('button[data-id]');
    if (!btn) return;
    hid.value = btn.dataset.id;
    inp.value = btn.dataset.label;
    clearList();
    // Se tipo=dependente, recarrega dependentes
    const tipo = document.getElementById('veic-tipo').value;
    if (tipo==='dependente') {
      const sel = document.getElementById('veic-dependente');
      fetch(`modules/veiculo/listar_dependentes_por_socio.php?socio_id=${encodeURIComponent(hid.value)}`)
        .then(r=>r.json()).then(json=>{
          sel.innerHTML = '<option value="">Selecione...</option>';
          (json.data||[]).forEach(d=>{
            const o=document.createElement('option'); o.value=d.id; o.textContent = d.nome + (d.parentesco?` (${d.parentesco})`: '');
            sel.appendChild(o);
          });
          document.getElementById('grp-dependente').classList.remove('d-none');
        }).catch(()=>{
          document.getElementById('grp-dependente').classList.remove('d-none');
          sel.innerHTML = '<option value="">Erro ao carregar</option>';
        });
    }
  });

  document.addEventListener('click', function(e){
    if (!box.contains(e.target) && e.target!==inp) clearList();
  });
})();

// Salvar
document.getElementById('veic-btn-salvar').addEventListener('click', function(){
  const f = document.getElementById('veicForm');
  const fd = new FormData(f);

  const tipo = (fd.get('passageiro_tipo')||'').toLowerCase();
  const socio = fd.get('socio_id')||'';
  if (!tipo) { showToast('Escolha o tipo de passageiro.','warning'); return; }
  if (!socio) { showToast('Selecione o sócio.','warning'); return; }
  if (tipo==='dependente' && !fd.get('dependente_id')) { showToast('Selecione o dependente.','warning'); return; }

  fetch('modules/veiculo/admin_veiculo_criar.php', { method:'POST', body: fd })
    .then(r=>r.json()).then(json=>{
      if (!json || !json.ok) throw new Error(json?.message || 'Falha ao salvar.');
      showToast(json.message || 'Agendamento criado.','success');
      atualizarCelulaVeiculo(f.querySelector('#veic-data').value, json.agg);
      bootstrap.Modal.getOrCreateInstance(document.getElementById('veicModal')).hide();
    }).catch(err=>{
      console.error(err);
      showToast(err.message || 'Erro ao salvar.','danger');
    });
});

// Atualiza célula após criar
function atualizarCelulaVeiculo(dateStr, agg){
  const cell = document.querySelector(`.cal-grid .cal-cell[data-date="${CSS.escape(dateStr)}"]`);
  if (!cell) return;
  const body = cell.querySelector('.cal-body'); if (!body) return;
  const total = parseInt(agg?.total_pessoas||0,10);
  const saida = agg?.saida_prevista || '';
  const capRest = Math.max(0, 6 - total);

  const linkVerDia = total > 0
    ? `<a class="btn btn-link btn-sm p-0" href="index.php?route=veiculo/admin_veiculo_lista_dia&data=${encodeURIComponent(dateStr)}">Ver dia</a>`
    : ``;

  const btnReservar = capRest>0
    ? `<button type="button" class="btn btn-sm btn-outline-primary js-new-veiculo" data-date="${dateStr}" data-usados="${total}">Reservar</button>`
    : ``;

  body.innerHTML = `
    <div class="small">Total: ${total}/6</div>
    ${saida? `<div class="text-muted small">Saída: ${saida}</div>`:''}
    <div class="mt-1 d-flex flex-wrap gap-2">
      ${linkVerDia}
      ${btnReservar}
    </div>
  `;
}

</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</body>
</html>
