<?php
// modules/veiculo/calendario_veiculo.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$conn = db_connect();
$csrf_token = csrf_token_generate();

$ano = isset($_GET['ano']) ? max(1970, (int)$_GET['ano']) : (int)date('Y');
$mes = isset($_GET['mes']) ? max(1, min(12, (int)$_GET['mes'])) : (int)date('m');

$meses = [1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro'];

function diasNoMes($ano, $mes){ return (int)cal_days_in_month(CAL_GREGORIAN, $mes, $ano); }
function primeiroDiaSemana($ano, $mes){ return (int)date('w', strtotime("$ano-$mes-01")); }

$primeiroSemana = primeiroDiaSemana($ano, $mes); // 0=Dom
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
  <title>Agenda do Veículo (Assistência Social)</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <style>
    .calendar { max-width: 900px; margin: 0 auto; }
    .day { border: 1px solid #e5e5e5; min-height: 110px; padding: 6px; position: relative;
           display:flex; flex-direction:column; align-items:flex-start; gap:.25rem; }
    .day-number { font-weight: 600; }
    .muted { color: #999; }
    .badge-load { display: inline-block; padding:.25rem .5rem; border-radius: .35rem; font-size: .75rem; }
    .load-low { background:#d4edda; color:#155724; }     /* 0-2 */
    .load-mid { background:#fff3cd; color:#856404; }     /* 3-4 */
    .load-high { background:#f8d7da; color:#721c24; }    /* 5+ */
    .saida { font-size: .8rem; color:#555; }
    .info-wrap { width:100%; }
    .info-wrap .badge-load { margin-right:.25rem; }
    @media (min-width: 992px) {
      .info-wrap .saida { display:block; margin-top:.15rem; }
    }
    .bg-passed { background:#f0f0f0; color:#6c757d; pointer-events:none; opacity:.9; }
    .btn-icon { display:inline-flex; align-items:center; gap:.25rem; }

    @media (max-width: 576px) {
      .calendar .row > .col { padding: 2px; }
      .day { min-height: 90px; padding: 6px; }
      .btn-sm { padding: .25rem .5rem; font-size:.78rem; }
      .btn-text { display:none; }
    }
    @media (min-width: 577px) {
      .btn-icon .bi { display:none; }
      .btn-text { display:inline; }
    }
  </style>
  <link rel="stylesheet" href="../../css/mobile.css">
</head>
<body class="bg-light">
<div class="container py-4">
  <h3 class="mb-3 text-center">Agenda do Veículo — <?= htmlspecialchars($meses[$mes]) ?> / <?= $ano ?></h3>

  <div class="d-flex justify-content-center gap-2 mb-3">
    <a class="btn btn-outline-secondary <?= ($ano_mes_exibido <= $ano_mes_atual)?'disabled':'' ?>"
       href="<?= ($ano_mes_exibido <= $ano_mes_atual)?'#':('?ano='.$prevAno.'&mes='.$prevMes) ?>">&laquo; Anterior</a>
    <a class="btn btn-outline-secondary" href="?ano=<?= (int)date('Y') ?>&mes=<?= (int)date('m') ?>">Hoje</a>
    <a class="btn btn-outline-secondary" href="?ano=<?= $nextAno ?>&mes=<?= $nextMes ?>">Próximo &raquo;</a>
  </div>

  <input type="hidden" id="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

  <div class="calendar">
    <div class="row fw-bold text-center">
      <div class="col">Dom</div><div class="col">Seg</div><div class="col">Ter</div><div class="col">Qua</div>
      <div class="col">Qui</div><div class="col">Sex</div><div class="col">Sáb</div>
    </div>
    <?php
      $dia = 1;
      for ($sem=0; $sem<6; $sem++):
    ?>
    <div class="row">
      <?php for ($dow=0; $dow<7; $dow++):
        $isEmpty = ($sem==0 && $dow < $primeiroSemana) || ($dia > $totalDias);
        $dataStr = !$isEmpty ? sprintf('%04d-%02d-%02d',$ano,$mes,$dia) : '';
        $isPastDay = !$isEmpty && ($ano_mes_exibido === $ano_mes_atual) && ($dataStr < $hojeStr);
      ?>
      <div class="col day <?= $isPastDay ? 'bg-passed' : '' ?>">
        <?php if ($isEmpty): ?>
          <span class="muted">-</span>
        <?php elseif ($isPastDay): ?>
          <div class="day-number"><?= $dia ?></div>
          <small class="text-muted">Passado</small>
        <?php else: ?>
          <div class="day-number"><?= $dia ?></div>
          <div class="info-wrap">
            <div class="info-<?= $dataStr ?>"><span class="badge-load load-low">Carregando...</span></div>
          </div>
          <button class="btn btn-sm btn-primary w-100 btn-icon btn-solicitar" onclick="abrirSolicitacao('<?= $dataStr ?>')">
             <i class="bi bi-plus-circle"></i> <span class="btn-text">Solicitar</span> 
          </button>
        <?php endif; ?>
      </div>
      <?php if (!$isEmpty) $dia++; endfor; ?>
    </div>
    <?php endfor; ?>
  </div>
</div>

<!-- Modal solicitação -->
<div class="modal fade" id="solModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="form-solicitacao">
      <div class="modal-header">
        <h5 class="modal-title">Solicitar Vaga no Veículo</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
        <div class="mb-2">
          <label class="form-label">Data</label>
          <span class="form-control" name="data_viagem_span" id="data_viagem_span"></span>
          <input type="hidden" class="form-control" name="data_viagem" id="data_viagem" readonly>
        </div>

        <!-- Verificação do sócio -->
        <div class="mb-2">
          <label class="form-label">Matrícula/CPF do Sócio</label>
          <div class="input-group">
            <input type="text" class="form-control" id="ident_socio" placeholder="Digite matrícula ou CPF">
            <button class="btn btn-outline-secondary" type="button" id="btn-enviar-codigo">Enviar código</button>
          </div>
          <div class="mt-2 d-none" id="bloco-codigo">
            <div class="input-group">
              <input type="text" class="form-control" id="codigo_recebido" placeholder="Código recebido por e-mail">
              <button class="btn btn-outline-primary" type="button" id="btn-verificar-codigo">Verificar</button>
            </div>
            <div class="form-text" id="status-verificacao"></div>
          </div>
        </div>

        <!-- Campos da solicitação: escondidos até validar -->
        <div id="solicitacao-campos" class="d-none">
          <div class="mb-2">
            <label class="form-label">Quem vai?</label>
            <select class="form-select" name="tipo_pessoa" id="tipo_pessoa" required>
              <option value="socio">Sócio (eu)</option>
              <option value="dependente">Dependente</option>
            </select>
          </div>
          <div class="mb-2 d-none" id="bloco-dependente">
            <label class="form-label">Selecione o dependente</label>
            <select class="form-select" name="dependente_id" id="dependente_id"></select>
            <div class="form-text">Se o dependente não aparecer, atualize os dados na área do sócio.</div>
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
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Fechar</button>
        <button class="btn btn-primary" type="submit" id="btn-submit" disabled>Enviar solicitação</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const csrf = document.getElementById('csrf_token').value;
const modalEl = document.getElementById('solModal');
const solModal = new bootstrap.Modal(modalEl);
const formSol = document.getElementById('form-solicitacao');
const identInput = document.getElementById('ident_socio');
const blocoCodigo = document.getElementById('bloco-codigo');
const btnEnviarCodigo = document.getElementById('btn-enviar-codigo');
const btnVerificarCodigo = document.getElementById('btn-verificar-codigo');
const codigoInput = document.getElementById('codigo_recebido');
const statusVer = document.getElementById('status-verificacao');
const campos = document.getElementById('solicitacao-campos');
const btnSubmit = document.getElementById('btn-submit');

const tipoPessoa = document.getElementById('tipo_pessoa');
const blocoDep = document.getElementById('bloco-dependente');
const depSelect = document.getElementById('dependente_id');

function paraBR(iso) {
  // espera "YYYY-MM-DD"
  if (!/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '';
  const [y, m, d] = iso.split('-');
  return `${d}/${m}/${y}`;
}

function abrirSolicitacao(dataStr){
  document.getElementById('data_viagem').value = dataStr;
  document.getElementById('data_viagem_span').innerHTML = paraBR(dataStr);
  
  statusVer.textContent = '';
  blocoCodigo.classList.add('d-none');
  campos.classList.add('d-none');
  btnSubmit.setAttribute('disabled','disabled');
  identInput.removeAttribute('readonly');
  btnEnviarCodigo.removeAttribute('disabled');
  solModal.show();
}



async function carregarAgregado(ano, mes){
  const url = new URL('/gestao_socios/modules/veiculo/listar_agregado.php', window.location.origin);
  url.searchParams.set('ano', ano);
  url.searchParams.set('mes', mes);
  const r = await fetch(url, { credentials:'same-origin' });
  const j = await r.json();
  if (!j.ok) return;

  const dados = j.data || [];
  const map = {};
  dados.forEach(it => { map[it.data_viagem] = it; });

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
      if (btn) btn.classList.toggle('d-none', tot >= 6); // oculta quando lotado
      let cls = 'load-low';              // 0-2
      if (tot >= 5) cls = 'load-high';   // 5+
      else if (tot >= 3) cls = 'load-mid'; // 3-4
      const saida = it.saida_prevista ? ` <span class="saida">Saída ~ ${it.saida_prevista}</span>` : '';
      cont.innerHTML = `<span class="badge-load ${cls}">${tot} ${tot===1?'pessoa':'pessoas'}</span>${saida}`;
    }
  }
}

async function carregarDependentes(){
  const r = await fetch('/gestao_socios/modules/veiculo/listar_dependentes.php', { credentials:'same-origin' });
  const j = await r.json();
  depSelect.innerHTML = '';
  if (j.ok && Array.isArray(j.data) && j.data.length) {
    j.data.forEach(d => {
      const o = document.createElement('option');
      o.value = d.id;
      o.textContent = `${d.nome}${d.parentesco ? ' ('+d.parentesco+')' : ''}`;
      depSelect.appendChild(o);
    });
  } else {
    const o = document.createElement('option');
    o.value = '';
    o.textContent = 'Sem dependentes cadastrados';
    depSelect.appendChild(o);
  }
}

btnEnviarCodigo.addEventListener('click', async () => {
  const ident = identInput.value.trim();
  if (!ident) { alert('Informe a matrícula/CPF.'); return; }
  const form = new FormData();
  form.append('matricula', ident);
  form.append('csrf_token', csrf);
  const r = await fetch('/gestao_socios/modules/veiculo/enviar_codigo.php', {
    method:'POST', body:form, credentials:'same-origin'
  });
  const j = await r.json();
  if (j.ok) {
    statusVer.textContent = 'Código enviado. Verifique seu e-mail.';
    blocoCodigo.classList.remove('d-none');
    identInput.setAttribute('readonly','readonly');
    btnEnviarCodigo.setAttribute('disabled','disabled');
    btnSubmit.setAttribute('disabled','disabled');
  } else {
    statusVer.textContent = j.message || 'Falha ao enviar código.';
  }
});

btnVerificarCodigo.addEventListener('click', async () => {
  const cod = codigoInput.value.trim();
  const ident = identInput.value.trim();
  if (!cod) { alert('Informe o código recebido.'); return; }
  const form = new FormData();
  form.append('codigo', cod);
  form.append('csrf_token', csrf);
  form.append('matricula', ident);
  const r = await fetch('/gestao_socios/modules/veiculo/verificar_codigo.php', {
    method:'POST', body:form, credentials:'same-origin'
  });
  const j = await r.json();
  if (j.ok) {
    statusVer.textContent = 'Sócio verificado.';
    // Revela campos e habilita submit
    campos.classList.remove('d-none');
    btnSubmit.removeAttribute('disabled');
    // Carrega dependentes
    await carregarDependentes();
  } else {
    statusVer.textContent = j.message || 'CSRF inválido ou código incorreto.';
  }
});

// Mostrar/ocultar bloco de dependente
tipoPessoa.addEventListener('change', () => {
  if (tipoPessoa.value === 'dependente') blocoDep.classList.remove('d-none');
  else blocoDep.classList.add('d-none');
});

formSol.addEventListener('submit', async (e) => {
  e.preventDefault();
  // validações rápidas no front
  if (campos.classList.contains('d-none')) { alert('Valide o sócio antes de enviar.'); return; }
  if (tipoPessoa.value === 'dependente' && (!depSelect.value || depSelect.value==='')) {
    alert('Selecione o dependente.'); return;
  }
  if (!document.getElementById('telefone_contato').value.trim()) {
    alert('Informe o telefone de contato.'); return;
  }

  const fd = new FormData(formSol);
  fd.append('ident', identInput.value.trim());
  fd.append('tipo_pessoa', tipoPessoa.value);
  if (tipoPessoa.value === 'dependente') fd.append('dependente_id', depSelect.value||'');
  fd.append('telefone_contato', document.getElementById('telefone_contato').value.trim());

  const r = await fetch('/gestao_socios/modules/veiculo/salvar_solicitacao_veiculo.php', {
    method:'POST', body:fd, credentials:'same-origin'
  });
  const j = await r.json();
  alert(j.message || (j.ok?'Solicitação registrada':'Erro'));
  btnSubmit.setAttribute('disabled','disabled');
  identInput.removeAttribute('readonly');
  btnEnviarCodigo.removeAttribute('disabled');
    
  if (j.ok) {
    solModal.hide();
    carregarAgregado(<?= $ano ?>, <?= $mes ?>);
  }
});

// inicialização
carregarAgregado(<?= $ano ?>, <?= $mes ?>);
</script>
</body>
</html>
