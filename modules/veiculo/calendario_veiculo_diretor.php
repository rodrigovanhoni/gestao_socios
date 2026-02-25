<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (($_SESSION['tipo_usuario'] ?? '') !== 'diretor') { http_response_code(403); exit('Acesso negado'); }

$conn = db_connect();
$csrf_token = csrf_token_generate();

$ano = isset($_GET['ano']) ? max(1970, (int)$_GET['ano']) : (int)date('Y');
$mes = isset($_GET['mes']) ? max(1, min(12, (int)$_GET['mes'])) : (int)date('m');

$meses = [1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro'];
function diasNoMes($ano, $mes){ return (int)cal_days_in_month(CAL_GREGORIAN, $mes, $ano); }
function primeiroDiaSemana($ano, $mes){ return (int)date('w', strtotime("$ano-$mes-01")); }

$primeiroSemana = primeiroDiaSemana($ano, $mes);
$totalDias = diasNoMes($ano, $mes);
$ano_mes_atual = date('Y-m');
$ano_mes_exibido = sprintf('%04d-%02d', $ano, $mes);
$hojeStr = date('Y-m-d');

$prevAno = ($mes-1 <= 0) ? $ano-1 : $ano;
$prevMes = ($mes-1 <= 0) ? 12 : $mes-1;
$nextAno = ($mes+1 > 12) ? $ano+1 : $ano;
$nextMes = ($mes+1 > 12) ? 1 : $mes+1;
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <title>Agenda do Veículo — Diretoria</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .calendar { max-width: 900px; margin: 0 auto; }
    .day { border: 1px solid #e5e5e5; min-height: 110px; padding: 6px; display:flex; flex-direction:column; gap:.25rem; }
    .day-number { font-weight: 600; }
    .badge-load { display: inline-block; padding:.25rem .5rem; border-radius: .35rem; font-size: .75rem; }
    .load-low { background:#d4edda; color:#155724; }
    .load-mid { background:#fff3cd; color:#856404; }
    .load-high { background:#f8d7da; color:#721c24; }
    .saida { font-size:.8rem; color:#555; }
    .info-wrap { width:100%; }
    .info-wrap .badge-load { margin-right:.25rem; }
    @media (min-width: 992px) { .info-wrap .saida { display:block; margin-top:.15rem; } }
    .btn-icon { display:inline-flex; align-items:center; gap:.25rem; }
    @media (max-width: 576px) { .btn-text { display:none; } .day { min-height: 90px; } }
  </style>
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Agenda do Veículo — Diretoria — <?= htmlspecialchars($meses[$mes]) ?> / <?= $ano ?></h3>
    <a class="btn btn-outline-secondary" href="index.php?route=veiculo/admin_veiculo">Voltar ao Admin</a>
  </div>

  <div class="d-flex justify-content-center gap-2 mb-3">
    <a class="btn btn-outline-secondary <?= ($ano_mes_exibido <= $ano_mes_atual)?'disabled':'' ?>"
       href="<?= ($ano_mes_exibido <= $ano_mes_atual)?'#':('index.php?route=veiculo/calendario_veiculo_diretor&ano='.$prevAno.'&mes='.$prevMes) ?>">&laquo; Anterior</a>
    <a class="btn btn-outline-secondary" href="index.php?route=veiculo/calendario_veiculo_diretor&ano=<?= (int)date('Y') ?>&mes=<?= (int)date('m') ?>">Hoje</a>
    <a class="btn btn-outline-secondary" href="index.php?route=veiculo/calendario_veiculo_diretor&ano=<?= $nextAno ?>&mes=<?= $nextMes ?>">Próximo &raquo;</a>
  </div>

  <input type="hidden" id="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

  <div class="calendar">
    <div class="row fw-bold text-center">
      <div class="col">Dom</div><div class="col">Seg</div><div class="col">Ter</div><div class="col">Qua</div>
      <div class="col">Qui</div><div class="col">Sex</div><div class="col">Sáb</div>
    </div>
    <?php $dia=1; for($sem=0;$sem<6;$sem++): ?>
    <div class="row">
      <?php for($dow=0;$dow<7;$dow++):
        $isEmpty = ($sem==0 && $dow<$primeiroSemana) || ($dia>$totalDias);
        $dataStr = !$isEmpty ? sprintf('%04d-%02d-%02d', $ano, $mes, $dia) : '';
        $isPastDay = !$isEmpty && ($ano_mes_exibido === $ano_mes_atual) && ($dataStr < $hojeStr);
      ?>
      <div class="col day">
        <?php if ($isEmpty): ?>
          <span class="text-muted">-</span>
        <?php elseif ($isPastDay): ?>
          <div class="day-number"><?= $dia ?></div>
          <small class="text-muted">Passado</small>
        <?php else: ?>
          <div class="day-number"><?= $dia ?></div>
          <div class="info-wrap">
            <div class="info-<?= $dataStr ?>"><span class="badge-load load-low">Carregando...</span></div>
          </div>
          <button class="btn btn-sm btn-primary w-100 btn-icon btn-solicitar" onclick="abrirSolicitacao('<?= $dataStr ?>')">
            <span class="bi bi-plus-circle"></span> <span class="btn-text">Solicitar</span>
          </button>
        <?php endif; ?>
      </div>
      <?php if (!$isEmpty) $dia++; endfor; ?>
    </div>
    <?php endfor; ?>
  </div>
</div>

<!-- Modal diretoria -->
<div class="modal fade" id="solModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="form-solicitacao">
      <div class="modal-header">
        <h5 class="modal-title">Reserva pela Diretoria</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
        <div class="mb-2">
          <label class="form-label">Data</label>
          <input type="text" class="form-control" id="data_viagem_disp" readonly>
          <input type="hidden" class="form-control" name="data_viagem" id="data_viagem" readonly>
        </div>
        <div class="mb-2">
          <label class="form-label">Sócio</label>
          <div class="input-group">
            <input type="text" id="busca_socio" class="form-control" placeholder="Nome, matrícula ou CPF">
            <button class="btn btn-outline-secondary" type="button" id="btn-buscar-socio">Buscar</button>
          </div>
          <select id="select_socio" class="form-select mt-2">
            <option value="">Selecione o sócio...</option>
          </select>
          <div class="form-text">Selecione o titular da viagem; dependentes aparecem abaixo.</div>
        </div>
        <div class="mb-2">
          <label class="form-label">Quem vai?</label>
          <select class="form-select" name="tipo_pessoa" id="tipo_pessoa" required>
            <option value="socio">Sócio (titular)</option>
            <option value="dependente">Dependente</option>
          </select>
        </div>
        <div class="mb-2 d-none" id="bloco-dependente">
          <label class="form-label">Dependente</label>
          <select class="form-select" name="dependente_id" id="dependente_id"></select>
          <div class="form-text">Apenas dependentes homologados do sócio selecionado.</div>
        </div>
        <div class="mb-2">
          <label class="form-label">Telefone de contato</label>
          <input type="text" class="form-control" name="telefone_contato" id="telefone_contato" placeholder="(41) 9 9999-9999" required>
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
          <div class="form-text">Capacidade alvo: 5 pessoas no total. Os 2 últimos lugares são desconfortáveis.</div>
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
        <button class="btn btn-primary" type="submit" id="btn-submit">Reservar</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const csrf = document.getElementById('csrf_token').value;
const solModal = new bootstrap.Modal(document.getElementById('solModal'));
const formSol = document.getElementById('form-solicitacao');
const tipoPessoa = document.getElementById('tipo_pessoa');
const blocoDep = document.getElementById('bloco-dependente');
const depSelect = document.getElementById('dependente_id');
const selectSocio = document.getElementById('select_socio');
const buscaSocio = document.getElementById('busca_socio');

function abrirSolicitacao(dataStr){
  document.getElementById('data_viagem').value = dataStr;
  document.getElementById('data_viagem_disp').value = dataStr.split('-').reverse().join('/');
  // reset
  formSol.reset();
  document.getElementById('data_viagem').value = dataStr;
  document.getElementById('data_viagem_disp').value = dataStr.split('-').reverse().join('/');
  blocoDep.classList.add('d-none');
  depSelect.innerHTML = '';
  solModal.show();
}

async function carregarAgregado(ano, mes){
  /*const url = new URL('index.php', window.location.origin);
  url.searchParams.set('route','veiculo/listar_agregado');
  url.searchParams.set('ano', ano);
  url.searchParams.set('mes', mes);*/
  const r = await fetch("listar_agregado.php?ano", { credentials:'same-origin' });
  const j = await r.json();
  if (!j.ok) return;

  const dados = j.data || [];
  const map = {}; dados.forEach(it => { map[it.data_viagem] = it; });

  const totalDias = <?= (int)$totalDias ?>;
  const anoMesAtual = '<?= $ano_mes_atual ?>';
  const anoMesExib = '<?= $ano_mes_exibido ?>';
  const hoje = '<?= $hojeStr ?>';

  for (let d=1; d<=totalDias; d++){
    const ds = `${ano}-${String(mes).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
    if (anoMesExib === anoMesAtual && ds < hoje) continue;
    const cont = document.querySelector(`.info-${ds}`);
    const dayCol = cont ? cont.closest('.day') : null;
    if (!cont) continue;
    const it = map[ds];
    if (!it) {
      cont.innerHTML = '<span class="badge-load load-low">0 pessoas</span>';
    } else {
      const tot = parseInt(it.total_pessoas||0,10);
      const btn = dayCol ? dayCol.querySelector('.btn-solicitar') : null;
      if (btn) btn.classList.toggle('d-none', tot >= 6);
      let cls = 'load-low'; if (tot>=5) cls='load-high'; else if (tot>=3) cls='load-mid';
      const saida = it.saida_prevista ? ` <span class="saida">Saída ~ ${it.saida_prevista}</span>` : '';
      cont.innerHTML = `<span class="badge-load ${cls}">${tot} ${tot===1?'pessoa':'pessoas'}</span>${saida}`;
    }
  }
}

tipoPessoa.addEventListener('change', () => {
  if (tipoPessoa.value === 'dependente') blocoDep.classList.remove('d-none');
  else blocoDep.classList.add('d-none');
});

document.getElementById('btn-buscar-socio').addEventListener('click', async () => {
  const q = buscaSocio.value.trim();
  const url = new URL('index.php', window.location.origin);
  url.searchParams.set('route','veiculo/buscar_socios');
  if (q) url.searchParams.set('q', q);
  const r = await fetch(url, { credentials:'same-origin' });
  const j = await r.json();
  selectSocio.innerHTML = '<option value="">Selecione o sócio...</option>';
  if (j.ok && Array.isArray(j.data)) {
    j.data.forEach(s => {
      const opt = document.createElement('option');
      opt.value = s.id;
      opt.textContent = `${s.nome} — ${s.matricula} — ${s.cpf}`;
      selectSocio.appendChild(opt);
    });
  }
});

// Carrega dependentes homologados ao escolher sócio
selectSocio.addEventListener('change', async () => {
  depSelect.innerHTML = '';
  blocoDep.classList.add('d-none');
  if (!selectSocio.value) return;
  const url = new URL('index.php', window.location.origin);
  url.searchParams.set('route','veiculo/listar_dependentes_por_socio');
  url.searchParams.set('socio_id', selectSocio.value);
  const r = await fetch(url, { credentials:'same-origin' });
  const j = await r.json();
  if (j.ok && Array.isArray(j.data) && j.data.length) {
    j.data.forEach(d => {
      const o = document.createElement('option');
      o.value = d.id;
      o.textContent = `${d.nome}${d.parentesco ? ' ('+d.parentesco+')':''}`;
      depSelect.appendChild(o);
    });
  } else {
    const o = document.createElement('option');
    o.value = '';
    o.textContent = 'Sem dependentes homologados';
    depSelect.appendChild(o);
  }
});

formSol.addEventListener('submit', async (e) => {
  e.preventDefault();
  if (!selectSocio.value) { alert('Selecione o sócio.'); return; }
  if (tipoPessoa.value==='dependente' && (!depSelect.value || depSelect.value==='')) { alert('Selecione o dependente.'); return; }

  const fd = new FormData(formSol);
  fd.append('socio_id_escolhido', selectSocio.value);

  const url = new URL('index.php', window.location.origin);
  url.searchParams.set('route','veiculo/salvar_solicitacao_veiculo_diretor');

  const r = await fetch(url, { method:'POST', body: fd, credentials:'same-origin' });
  const j = await r.json();
  alert(j.message || (j.ok?'Solicitação registrada':'Erro'));
  if (j.ok) { solModal.hide(); carregarAgregado(<?= $ano ?>, <?= $mes ?>); }
});

// init
carregarAgregado(<?= $ano ?>, <?= $mes ?>);
</script>
</body>
</html>
